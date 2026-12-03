<?php
/**
 * Con_PurchaseToPaymentReport Model
 *
 * Read-only reporting model covering the full Purchase-to-Payment lifecycle
 * for all Approved Purchase Orders (both With CST and Without CST / CSV Imported):
 *   Purchase Request (PR) -> Vendor CST -> Approved Purchase Order (PO)
 *   -> Multiple Vendor Payment Requests (VPRs) -> Financial Disbursements (Paid)
 *
 * Uses existing ERP formulas:
 * - Approved POs: status IN ('Approved', 'Partially Received', 'Fully Received')
 * - PO Amount: SUM(purchase_order_items.quantity * unit_price)
 * - Total Paid per PO: SUM(con_financial_transactions.amount_paid) across all non-rejected VPRs
 * - Remaining Due: GREATEST(0, po_amount - total_paid_amount)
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
     * Build shared FROM + JOINs + WHERE SQL fragment.
     * Aggregates purchase_order_items and vendor_payment_requests + con_financial_transactions
     * in separate derived tables so multiple PO items / VPRs / payments never double-count.
     */
    private function buildFromAndWhere(array $filters = []): string
    {
        $joins = "
            FROM purchase_orders po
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
                SELECT v.purchase_order_id,
                       MAX(v.project_id) AS fallback_project_id,
                       COUNT(DISTINCT v.id) AS vpr_count,
                       GROUP_CONCAT(DISTINCT v.id ORDER BY v.id ASC SEPARATOR ',') AS vpr_ids,
                       GROUP_CONCAT(DISTINCT NULLIF(TRIM(v.invoice_number), '') ORDER BY v.id ASC SEPARATOR ', ') AS invoice_numbers,
                       COALESCE(SUM(COALESCE(v.net_payable, v.net_payable_amount, 0)), 0) AS total_vpr_payable,
                       COALESCE(SUM(COALESCE(v.approved_amount, 0)), 0) AS total_vpr_approved,
                       COALESCE(SUM(COALESCE(cft_v.vpr_paid, 0)), 0) AS total_paid_amount,
                       MAX(cft_v.last_paid_date) AS last_payment_date,
                       SUM(CASE WHEN COALESCE(cft_v.vpr_paid, 0) > 0 THEN 1 ELSE 0 END) AS paid_vpr_count,
                       GROUP_CONCAT(
                           DISTINCT CASE
                               WHEN COALESCE(cft_v.vpr_paid, 0) > 0
                               THEN COALESCE(NULLIF(TRIM(vv.company_name), ''), vv.name)
                               ELSE NULL
                           END
                           ORDER BY COALESCE(NULLIF(TRIM(vv.company_name), ''), vv.name) ASC
                           SEPARATOR ', '
                       ) AS paid_vendor_names,
                       GROUP_CONCAT(
                           DISTINCT COALESCE(NULLIF(TRIM(vv.company_name), ''), vv.name)
                           ORDER BY COALESCE(NULLIF(TRIM(vv.company_name), ''), vv.name) ASC
                           SEPARATOR ', '
                       ) AS vpr_vendor_names
                FROM vendor_payment_requests v
                LEFT JOIN vendors vv ON vv.id = v.vendor_id
                LEFT JOIN (
                    SELECT ref_id,
                           SUM(amount_paid) AS vpr_paid,
                           MAX(transaction_date) AS last_paid_date
                    FROM con_financial_transactions
                    WHERE ref_type = 'vendor_payment'
                    GROUP BY ref_id
                ) cft_v ON cft_v.ref_id = v.id
                WHERE v.status != 'Rejected'
                GROUP BY v.purchase_order_id
            ) vpr_agg ON vpr_agg.purchase_order_id = po.id
            LEFT JOIN projects p ON p.id = COALESCE(pr.project_id, vpr_agg.fallback_project_id)
            LEFT JOIN vendors po_v ON po_v.id = po.vendor_id
        ";

        // Strictly Approved Purchase Orders that have received payment (exclude unpaid / zero-paid POs)
        $where = [
            "po.status IN ('Approved', 'Partially Received', 'Fully Received')",
            "COALESCE(vpr_agg.total_paid_amount, 0) > 0"
        ];

        // 1. Project filter
        if (!empty($filters['project_id']) && is_numeric($filters['project_id'])) {
            $projId = (int)$filters['project_id'];
            $where[] = "COALESCE(pr.project_id, vpr_agg.fallback_project_id) = {$projId}";
        }

        // 2. Vendor filter (matches PO vendor OR any vendor paid/requested under this PO)
        if (!empty($filters['vendor_id']) && is_numeric($filters['vendor_id'])) {
            $vndId = (int)$filters['vendor_id'];
            $where[] = "(po.vendor_id = {$vndId} OR EXISTS (
                SELECT 1 FROM vendor_payment_requests v_vf
                WHERE v_vf.purchase_order_id = po.id
                  AND v_vf.vendor_id = {$vndId}
                  AND v_vf.status != 'Rejected'
            ))";
        }

        // 3. CST record filter (All / With CST / Without CST)
        $cstFilter = trim($filters['cst_status'] ?? '');
        if ($cstFilter === 'with_cst') {
            $where[] = "cst.cst_id IS NOT NULL";
        } elseif ($cstFilter === 'without_cst') {
            $where[] = "cst.cst_id IS NULL";
        }

        // 4. Payment status filter (Fully Paid vs Partially Paid only; unpaid POs are excluded)
        $payFilter = trim($filters['payment_status'] ?? '');
        if ($payFilter === 'fully_paid') {
            $where[] = "(COALESCE(vpr_agg.total_paid_amount, 0) >= COALESCE(po_items.po_amount, 0) - 0.01)";
        } elseif ($payFilter === 'partially_paid') {
            $where[] = "(COALESCE(vpr_agg.total_paid_amount, 0) < COALESCE(po_items.po_amount, 0) - 0.01)";
        }

        // 5. Date Range filter (supports PO Date, Last Payment Date, or PR Date)
        $dateType = trim($filters['date_type'] ?? 'po_date');
        if ($dateType === 'payment_date') {
            $dateExpr = "DATE(vpr_agg.last_payment_date)";
        } elseif ($dateType === 'pr_date') {
            $dateExpr = "DATE(pr.created_at)";
        } else {
            $dateExpr = "DATE(COALESCE(po.order_date, po.created_at))";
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
            $idCond  = $cleanId !== '' ? " OR po.id = " . (int)$cleanId . " OR pr.id = " . (int)$cleanId . " OR cst.cst_id = " . (int)$cleanId : "";

            $where[] = "(
                CONCAT('PO-', po.id) LIKE '%{$kw}%'
                OR CONCAT('PR-', pr.id) LIKE '%{$kw}%'
                OR CONCAT('CST-', cst.cst_id) LIKE '%{$kw}%'
                {$idCond}
                OR p.name LIKE '%{$kw}%'
                OR pr_u.full_name LIKE '%{$kw}%'
                OR po_v.name LIKE '%{$kw}%'
                OR po_v.company_name LIKE '%{$kw}%'
                OR vpr_agg.paid_vendor_names LIKE '%{$kw}%'
                OR vpr_agg.vpr_vendor_names LIKE '%{$kw}%'
                OR vpr_agg.invoice_numbers LIKE '%{$kw}%'
            )";
        }

        return $joins . " WHERE " . implode(" AND ", $where);
    }

    /**
     * Get aggregated KPI metrics across ALL filtered approved POs.
     */
    public function getSummaryStats(array $filters = []): array
    {
        $fromAndWhere = $this->buildFromAndWhere($filters);

        $sql = "
            SELECT
                COUNT(po.id) AS total_pos,
                SUM(CASE WHEN cst.cst_id IS NOT NULL THEN 1 ELSE 0 END) AS with_cst_count,
                SUM(CASE WHEN cst.cst_id IS NULL THEN 1 ELSE 0 END) AS without_cst_count,
                COALESCE(SUM(COALESCE(po_items.po_amount, 0)), 0) AS total_po_amount,
                COALESCE(SUM(COALESCE(vpr_agg.total_vpr_payable, 0)), 0) AS total_vpr_payable,
                COALESCE(SUM(COALESCE(vpr_agg.total_paid_amount, 0)), 0) AS total_paid_amount,
                COALESCE(SUM(GREATEST(0, COALESCE(po_items.po_amount, 0) - COALESCE(vpr_agg.total_paid_amount, 0))), 0) AS total_due_amount,
                COALESCE(SUM(COALESCE(vpr_agg.vpr_count, 0)), 0) AS total_vpr_count,
                SUM(CASE WHEN COALESCE(vpr_agg.total_paid_amount, 0) > 0 AND COALESCE(vpr_agg.total_paid_amount, 0) >= COALESCE(po_items.po_amount, 0) - 0.01 THEN 1 ELSE 0 END) AS fully_paid_pos,
                SUM(CASE WHEN COALESCE(vpr_agg.total_paid_amount, 0) > 0 AND COALESCE(vpr_agg.total_paid_amount, 0) < COALESCE(po_items.po_amount, 0) - 0.01 THEN 1 ELSE 0 END) AS partially_paid_pos,
                SUM(CASE WHEN COALESCE(vpr_agg.total_paid_amount, 0) <= 0 THEN 1 ELSE 0 END) AS unpaid_pos
            {$fromAndWhere}
        ";

        $res = $this->db->query($sql);
        $row = $res ? $res->fetch_assoc() : null;

        return [
            'total_pos'          => (int)($row['total_pos'] ?? 0),
            'with_cst_count'     => (int)($row['with_cst_count'] ?? 0),
            'without_cst_count'  => (int)($row['without_cst_count'] ?? 0),
            'total_po_amount'    => (float)($row['total_po_amount'] ?? 0),
            'total_vpr_payable'  => (float)($row['total_vpr_payable'] ?? 0),
            'total_paid_amount'  => (float)($row['total_paid_amount'] ?? 0),
            'total_due_amount'   => (float)($row['total_due_amount'] ?? 0),
            'total_vpr_count'    => (int)($row['total_vpr_count'] ?? 0),
            'fully_paid_pos'     => (int)($row['fully_paid_pos'] ?? 0),
            'partially_paid_pos' => (int)($row['partially_paid_pos'] ?? 0),
            'unpaid_pos'         => (int)($row['unpaid_pos'] ?? 0),
        ];
    }

    /**
     * Count total filtered approved POs (for pagination).
     */
    public function countReport(array $filters = []): int
    {
        $fromAndWhere = $this->buildFromAndWhere($filters);
        $sql = "SELECT COUNT(po.id) AS total {$fromAndWhere}";
        $res = $this->db->query($sql);
        if ($res && ($row = $res->fetch_assoc())) {
            return (int)$row['total'];
        }
        return 0;
    }

    /**
     * Fetch paginated (or full for export when $limit === null) Purchase-to-Payment rows.
     */
    public function getReport(array $filters = [], ?int $limit = 25, int $offset = 0): array
    {
        $fromAndWhere = $this->buildFromAndWhere($filters);

        $sql = "
            SELECT
                po.id AS po_id,
                po.request_id AS pr_id,
                po.status AS po_status,
                COALESCE(po.order_date, DATE(po.created_at)) AS po_date,
                po.created_at AS po_created_at,
                po.upload_from AS po_upload_from,
                COALESCE(pr.project_id, vpr_agg.fallback_project_id) AS project_id,
                p.name AS project_name,
                pr.created_at AS pr_date,
                pr.status AS pr_status,
                pr_u.full_name AS pr_created_by_name,
                cst.cst_id,
                cst.cst_date,
                COALESCE(NULLIF(TRIM(po_v.company_name), ''), po_v.name) AS po_vendor_name,
                COALESCE(po_items.po_amount, 0) AS po_amount,
                COALESCE(po_items.item_count, 0) AS item_count,
                COALESCE(vpr_agg.vpr_count, 0) AS vpr_count,
                vpr_agg.vpr_ids,
                vpr_agg.invoice_numbers,
                COALESCE(vpr_agg.total_vpr_payable, 0) AS total_vpr_payable,
                COALESCE(vpr_agg.total_vpr_approved, 0) AS total_vpr_approved,
                COALESCE(vpr_agg.total_paid_amount, 0) AS total_paid_amount,
                GREATEST(0, COALESCE(po_items.po_amount, 0) - COALESCE(vpr_agg.total_paid_amount, 0)) AS remaining_due,
                vpr_agg.last_payment_date,
                COALESCE(vpr_agg.paid_vpr_count, 0) AS paid_vpr_count,
                vpr_agg.paid_vendor_names,
                vpr_agg.vpr_vendor_names
            {$fromAndWhere}
            ORDER BY vpr_agg.last_payment_date DESC, po.id DESC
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
     * Get detailed VPRs and disbursement transactions for a single Purchase Order (for modal drill-down).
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
