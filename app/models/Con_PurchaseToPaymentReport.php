<?php
/**
 * Con_PurchaseToPaymentReport Model
 *
 * Read-only reporting model covering the full Purchase-to-Payment lifecycle
 * at individual Payment Disbursement granularity (1 row per payment made against
 * an Approved Purchase Order — both With CST and Without CST / CSV Imported):
 *   Purchase Request (PR) -> Vendor CST -> Approved Purchase Order (PO)
 *   -> Vendor Payment Request (VPR) -> Financial Disbursement (con_financial_transactions)
 *
 * If a PO has 3 payments on 3 different dates, all 3 payment rows are returned.
 * Summary PO Amount & Due totals deduplicate by DISTINCT PO to prevent double-counting.
 */
class Con_PurchaseToPaymentReport extends Model
{
    public function __construct($db = null)
    {
        parent::__construct($db);
        $this->db = $db ?? ($GLOBALS['db'] ?? null);
        $this->ensurePermissionExists();
    }

    /**
     * Ensure "Purchase to Payment Report" permission exists in permissions table.
     */
    public function ensurePermissionExists()
    {
        static $checked = false;
        if ($checked || !$this->db) {
            return;
        }
        $checked = true;

        try {
            $chk = @$this->db->query("SELECT id FROM permissions WHERE LOWER(TRIM(name)) = LOWER('Purchase to Payment Report') LIMIT 1");
            if ($chk && $chk->num_rows === 0) {
                @$this->db->query("INSERT INTO permissions (name, status, created_at) VALUES ('Purchase to Payment Report', 1, NOW())");
            }
        } catch (\Throwable $e) {
            error_log('[Con_PurchaseToPaymentReport::ensurePermissionExists] ' . $e->getMessage());
        }
    }

    /**
     * Build shared FROM + JOINs + WHERE SQL fragment (1 row per con_financial_transactions payment).
     */
    private function buildFromAndWhere(array $filters = []): string
    {
        $joins = "
            FROM con_financial_transactions cft
            INNER JOIN vendor_payment_requests vpr
                ON vpr.id = cft.ref_id
               AND vpr.status != 'Rejected'
            INNER JOIN purchase_orders po
                ON po.id = vpr.purchase_order_id
               AND po.status IN ('Approved', 'Partially Received', 'Fully Received')
            LEFT JOIN purchase_requests pr ON pr.id = po.request_id
            LEFT JOIN users pr_u ON pr_u.id = pr.created_by
            LEFT JOIN (
                SELECT request_id,
                       MAX(id) AS cst_id,
                       MAX(created_at) AS cst_date
                FROM quotation_comparisons
                GROUP BY request_id
            ) cst ON cst.request_id = po.request_id
            LEFT JOIN (
                SELECT purchase_order_id,
                       COALESCE(SUM(quantity * unit_price), 0) AS po_amount,
                       COUNT(*) AS item_count
                FROM purchase_order_items
                GROUP BY purchase_order_id
            ) po_items ON po_items.purchase_order_id = po.id
            LEFT JOIN (
                SELECT v2.purchase_order_id,
                       COALESCE(SUM(cft2.amount_paid), 0) AS po_total_paid
                FROM vendor_payment_requests v2
                INNER JOIN con_financial_transactions cft2
                    ON cft2.ref_type = 'vendor_payment'
                   AND cft2.ref_id = v2.id
                WHERE v2.status != 'Rejected'
                  AND cft2.amount_paid > 0
                GROUP BY v2.purchase_order_id
            ) po_paid ON po_paid.purchase_order_id = po.id
            LEFT JOIN projects p ON p.id = COALESCE(pr.project_id, vpr.project_id, cft.project_id)
            LEFT JOIN vendors paid_v ON paid_v.id = vpr.vendor_id
            LEFT JOIN vendors po_v ON po_v.id = po.vendor_id
        ";

        // Strictly completed vendor disbursements (> 0) for Approved POs
        $where = [
            "cft.ref_type = 'vendor_payment'",
            "cft.amount_paid > 0"
        ];

        // 1. Project filter
        if (!empty($filters['project_id']) && is_numeric($filters['project_id'])) {
            $projId = (int)$filters['project_id'];
            $where[] = "COALESCE(pr.project_id, vpr.project_id, cft.project_id) = {$projId}";
        }

        // 2. Vendor filter (matches paid vendor on VPR OR PO vendor)
        if (!empty($filters['vendor_id']) && is_numeric($filters['vendor_id'])) {
            $vndId = (int)$filters['vendor_id'];
            $where[] = "(vpr.vendor_id = {$vndId} OR po.vendor_id = {$vndId})";
        }

        // 3. CST record filter (All / With CST / Without CST)
        $cstFilter = trim($filters['cst_status'] ?? '');
        if ($cstFilter === 'with_cst') {
            $where[] = "cst.cst_id IS NOT NULL";
        } elseif ($cstFilter === 'without_cst') {
            $where[] = "cst.cst_id IS NULL";
        }

        // 4. Payment status filter (based on PO's overall paid vs PO amount)
        $payFilter = trim($filters['payment_status'] ?? '');
        if ($payFilter === 'fully_paid') {
            $where[] = "(COALESCE(po_paid.po_total_paid, 0) >= COALESCE(po_items.po_amount, 0) - 0.01)";
        } elseif ($payFilter === 'partially_paid') {
            $where[] = "(COALESCE(po_paid.po_total_paid, 0) < COALESCE(po_items.po_amount, 0) - 0.01)";
        }

        // 5. Date Range filter (Default: Payment Date = cft.transaction_date)
        $dateType = trim($filters['date_type'] ?? 'payment_date');
        if ($dateType === 'po_date') {
            $dateExpr = "DATE(COALESCE(po.order_date, po.created_at))";
        } elseif ($dateType === 'pr_date') {
            $dateExpr = "DATE(pr.created_at)";
        } else {
            $dateExpr = "DATE(cft.transaction_date)";
        }

        if (!empty($filters['start_date'])) {
            $sDate = $this->db->real_escape_string(trim($filters['start_date']));
            $where[] = "{$dateExpr} >= '{$sDate}'";
        }
        if (!empty($filters['end_date'])) {
            $eDate = $this->db->real_escape_string(trim($filters['end_date']));
            $where[] = "{$dateExpr} <= '{$eDate}'";
        }

        // 6. Keyword search filter
        if (!empty($filters['search'])) {
            $rawKw   = trim($filters['search']);
            $kw      = $this->db->real_escape_string($rawKw);
            $cleanId = preg_replace('/[^0-9]/', '', $rawKw);
            $idCond  = $cleanId !== ''
                ? " OR po.id = " . (int)$cleanId . " OR pr.id = " . (int)$cleanId . " OR cst.cst_id = " . (int)$cleanId . " OR vpr.id = " . (int)$cleanId
                : "";

            $where[] = "(
                CONCAT('PO-', po.id) LIKE '%{$kw}%'
                OR CONCAT('PR-', pr.id) LIKE '%{$kw}%'
                OR CONCAT('CST-', cst.cst_id) LIKE '%{$kw}%'
                OR CONCAT('VPR-', vpr.id) LIKE '%{$kw}%'
                {$idCond}
                OR p.name LIKE '%{$kw}%'
                OR pr_u.full_name LIKE '%{$kw}%'
                OR po_v.name LIKE '%{$kw}%'
                OR po_v.company_name LIKE '%{$kw}%'
                OR paid_v.name LIKE '%{$kw}%'
                OR paid_v.company_name LIKE '%{$kw}%'
                OR vpr.invoice_number LIKE '%{$kw}%'
                OR cft.reference_number LIKE '%{$kw}%'
            )";
        }

        return $joins . " WHERE " . implode(" AND ", $where);
    }

    /**
     * Get aggregated KPI metrics across ALL filtered payment rows.
     * PO Amount, Due Amount, and PO Status counts are deduplicated per distinct PO
     * so multi-payment POs never double-count PO totals.
     */
    public function getSummaryStats(array $filters = []): array
    {
        $fromAndWhere = $this->buildFromAndWhere($filters);

        // 1. Payment-level aggregates (total payment rows & total disbursed amount)
        $paySql = "
            SELECT
                COUNT(cft.id) AS total_payments,
                COALESCE(SUM(cft.amount_paid), 0) AS total_paid_amount
            {$fromAndWhere}
        ";
        $payRes = $this->db->query($paySql);
        $payRow = $payRes ? $payRes->fetch_assoc() : null;

        // 2. Distinct PO-level aggregates (prevent double-counting PO amount/due on multi-payment POs)
        $poSql = "
            SELECT
                COUNT(*) AS total_pos,
                SUM(CASE WHEN t.has_cst = 1 THEN 1 ELSE 0 END) AS with_cst_count,
                SUM(CASE WHEN t.has_cst = 0 THEN 1 ELSE 0 END) AS without_cst_count,
                COALESCE(SUM(t.po_amount), 0) AS total_po_amount,
                COALESCE(SUM(t.remaining_due), 0) AS total_due_amount,
                SUM(CASE WHEN t.po_total_paid >= t.po_amount - 0.01 THEN 1 ELSE 0 END) AS fully_paid_pos,
                SUM(CASE WHEN t.po_total_paid < t.po_amount - 0.01 THEN 1 ELSE 0 END) AS partially_paid_pos
            FROM (
                SELECT
                    po.id AS po_id,
                    MAX(CASE WHEN cst.cst_id IS NOT NULL THEN 1 ELSE 0 END) AS has_cst,
                    MAX(COALESCE(po_items.po_amount, 0)) AS po_amount,
                    MAX(COALESCE(po_paid.po_total_paid, 0)) AS po_total_paid,
                    MAX(GREATEST(0, COALESCE(po_items.po_amount, 0) - COALESCE(po_paid.po_total_paid, 0))) AS remaining_due
                {$fromAndWhere}
                GROUP BY po.id
            ) t
        ";
        $poRes = $this->db->query($poSql);
        $poRow = $poRes ? $poRes->fetch_assoc() : null;

        return [
            'total_payments'     => (int)($payRow['total_payments'] ?? 0),
            'total_paid_amount'  => (float)($payRow['total_paid_amount'] ?? 0),
            'total_pos'          => (int)($poRow['total_pos'] ?? 0),
            'with_cst_count'     => (int)($poRow['with_cst_count'] ?? 0),
            'without_cst_count'  => (int)($poRow['without_cst_count'] ?? 0),
            'total_po_amount'    => (float)($poRow['total_po_amount'] ?? 0),
            'total_due_amount'   => (float)($poRow['total_due_amount'] ?? 0),
            'fully_paid_pos'     => (int)($poRow['fully_paid_pos'] ?? 0),
            'partially_paid_pos' => (int)($poRow['partially_paid_pos'] ?? 0),
        ];
    }

    /**
     * Count total filtered payment rows (for pagination).
     */
    public function countReport(array $filters = []): int
    {
        $fromAndWhere = $this->buildFromAndWhere($filters);
        $sql = "SELECT COUNT(cft.id) AS total {$fromAndWhere}";
        $res = $this->db->query($sql);
        if ($res && ($row = $res->fetch_assoc())) {
            return (int)$row['total'];
        }
        return 0;
    }

    /**
     * Fetch paginated (or full when $limit === null) per-payment Purchase-to-Payment rows.
     */
    public function getReport(array $filters = [], ?int $limit = 25, int $offset = 0): array
    {
        $fromAndWhere = $this->buildFromAndWhere($filters);

        $sql = "
            SELECT
                cft.id AS txn_id,
                cft.amount_paid AS paid_amount,
                cft.transaction_date AS payment_date,
                cft.payment_method,
                cft.payment_type AS txn_payment_type,
                cft.reference_number,
                vpr.id AS vpr_id,
                vpr.payment_type AS vpr_payment_type,
                vpr.invoice_number,
                po.id AS po_id,
                po.request_id AS pr_id,
                po.status AS po_status,
                COALESCE(po.order_date, DATE(po.created_at)) AS po_date,
                po.created_at AS po_created_at,
                po.upload_from AS po_upload_from,
                COALESCE(pr.project_id, vpr.project_id, cft.project_id) AS project_id,
                p.name AS project_name,
                pr.created_at AS pr_date,
                pr.status AS pr_status,
                pr_u.full_name AS pr_created_by_name,
                cst.cst_id,
                cst.cst_date,
                COALESCE(NULLIF(TRIM(po_v.company_name), ''), po_v.name) AS po_vendor_name,
                COALESCE(NULLIF(TRIM(paid_v.company_name), ''), paid_v.name) AS paid_vendor_name,
                COALESCE(po_items.po_amount, 0) AS po_amount,
                COALESCE(po_paid.po_total_paid, 0) AS po_total_paid,
                GREATEST(0, COALESCE(po_items.po_amount, 0) - COALESCE(po_paid.po_total_paid, 0)) AS remaining_due
            {$fromAndWhere}
            ORDER BY DATE(cft.transaction_date) DESC, cft.id DESC
        ";

        if ($limit !== null && $limit > 0) {
            $lim = (int)$limit;
            $off = max(0, (int)$offset);
            $sql .= " LIMIT {$lim} OFFSET {$off}";
        }

        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Get detailed VPRs and disbursement transactions for a single Purchase Order.
     */
    public function getVprBreakdownByPo(int $poId): array
    {
        $poStmt = $this->db->prepare("
            SELECT po.id AS po_id,
                   po.request_id AS pr_id,
                   po.status AS po_status,
                   COALESCE(po.order_date, DATE(po.created_at)) AS po_date,
                   po.upload_from,
                   p.name AS project_name,
                   pr.created_at AS pr_date,
                   pr_u.full_name AS pr_created_by_name,
                   COALESCE(NULLIF(TRIM(po_v.company_name), ''), po_v.name) AS po_vendor_name,
                   (SELECT MAX(id) FROM quotation_comparisons WHERE request_id = po.request_id) AS cst_id,
                   (SELECT MAX(created_at) FROM quotation_comparisons WHERE request_id = po.request_id) AS cst_date,
                   (SELECT COALESCE(SUM(quantity * unit_price), 0) FROM purchase_order_items WHERE purchase_order_id = po.id) AS po_amount
            FROM purchase_orders po
            LEFT JOIN purchase_requests pr ON pr.id = po.request_id
            LEFT JOIN users pr_u ON pr_u.id = pr.created_by
            LEFT JOIN projects p ON p.id = pr.project_id
            LEFT JOIN vendors po_v ON po_v.id = po.vendor_id
            WHERE po.id = ?
            LIMIT 1
        ");
        if (!$poStmt) {
            return ['po' => null, 'vprs' => []];
        }
        $poStmt->bind_param('i', $poId);
        $poStmt->execute();
        $poRow = $poStmt->get_result()->fetch_assoc();
        $poStmt->close();

        if (!$poRow) {
            return ['po' => null, 'vprs' => []];
        }

        $vprStmt = $this->db->prepare("
            SELECT vpr.id,
                   vpr.payment_type,
                   vpr.invoice_number,
                   vpr.invoice_amount,
                   vpr.penalty_amount,
                   COALESCE(vpr.net_payable, vpr.net_payable_amount, 0) AS net_payable,
                   COALESCE(vpr.approved_amount, 0) AS approved_amount,
                   vpr.status,
                   vpr.created_at,
                   COALESCE(NULLIF(TRIM(v.company_name), ''), v.name) AS vendor_name,
                   u.full_name AS created_by_name,
                   ab.full_name AS approved_by_name
            FROM vendor_payment_requests vpr
            LEFT JOIN vendors v ON v.id = vpr.vendor_id
            LEFT JOIN users u ON u.id = vpr.created_by
            LEFT JOIN users ab ON ab.id = vpr.approved_by
            WHERE vpr.purchase_order_id = ?
              AND vpr.status != 'Rejected'
            ORDER BY vpr.id ASC
        ");
        $vprStmt->bind_param('i', $poId);
        $vprStmt->execute();
        $vprs = $vprStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $vprStmt->close();

        if (!empty($vprs)) {
            $vprIds = array_map('intval', array_column($vprs, 'id'));
            $idList = implode(',', $vprIds);

            $txnMap = [];
            $txnRes = $this->db->query("
                SELECT cft.id,
                       cft.ref_id,
                       cft.amount_paid,
                       cft.payment_type,
                       cft.payment_method,
                       cft.transaction_date,
                       cft.reference_number,
                       u.full_name AS processed_by_name
                FROM con_financial_transactions cft
                LEFT JOIN users u ON u.id = cft.processed_by
                WHERE cft.ref_type = 'vendor_payment'
                  AND cft.ref_id IN ({$idList})
                ORDER BY cft.transaction_date ASC, cft.id ASC
            ");
            if ($txnRes) {
                while ($t = $txnRes->fetch_assoc()) {
                    $rid = (int)$t['ref_id'];
                    $txnMap[$rid][] = $t;
                }
            }

            foreach ($vprs as &$v) {
                $rid = (int)$v['id'];
                $txns = $txnMap[$rid] ?? [];
                $paid = 0.0;
                $lastDate = null;
                foreach ($txns as $tx) {
                    $paid += (float)($tx['amount_paid'] ?? 0);
                    if (!empty($tx['transaction_date'])) {
                        $lastDate = $tx['transaction_date'];
                    }
                }
                $v['paid_amount']       = $paid;
                $v['last_payment_date'] = $lastDate;
                $v['transactions']      = $txns;
            }
            unset($v);
        }

        return [
            'po'   => $poRow,
            'vprs' => $vprs,
        ];
    }

    /**
     * Get single project name by ID (for print header metadata).
     */
    public function getProjectNameById(int $projectId): ?string
    {
        if ($projectId <= 0) return null;
        $stmt = $this->db->prepare("SELECT name FROM projects WHERE id = ? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $projectId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? ($row['name'] ?? null) : null;
    }

    /**
     * Get single vendor display name by ID (for print header metadata).
     */
    public function getVendorNameById(int $vendorId): ?string
    {
        if ($vendorId <= 0) return null;
        $stmt = $this->db->prepare("SELECT COALESCE(NULLIF(TRIM(company_name), ''), name) AS display_name FROM vendors WHERE id = ? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $vendorId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? ($row['display_name'] ?? null) : null;
    }

    /**
     * Get active projects list for filter dropdown.
     */
    public function getProjectsList(): array
    {
        $res = $this->db->query("SELECT id, name FROM projects WHERE deleted_at IS NULL ORDER BY name ASC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Get vendors list for filter dropdown.
     */
    public function getVendorsList(): array
    {
        $res = $this->db->query("
            SELECT id,
                   COALESCE(NULLIF(TRIM(company_name), ''), name) AS display_name,
                   company_name,
                   name
            FROM vendors
            ORDER BY display_name ASC
        ");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }
}
