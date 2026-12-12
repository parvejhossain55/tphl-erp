<?php
/**
 * Con_LandPurchaseReport Model
 *
 * Comprehensive read-only reporting model covering the full Land-to-Purchase lifecycle:
 *   Land Acquisition Deal (Project, Landowner, Receiver, Broker, POA, Area, Rate, Valuation)
 *   -> Land Fund Requisition (Requester, Type, Purpose, Requested Amount)
 *   -> 4-Stage Approval Chain (Head of Purchase -> Operation Head -> Accounts Head -> Management)
 *   -> Accounts Disbursement & Journal Posting (Paid Amount, Disburser, Method, Txn/Cheque, Journal #)
 *   -> Post-Payment Purchase Execution (Bayana Agreement/Advance, Deed Registration, Sub-Registry Office, Mutation)
 *
 * Summary Land Valuation, Area, and Remaining Land Due deduplicate by DISTINCT Land Acquisition ID
 * so multi-requisition land deals are never double-counted.
 */
class Con_LandPurchaseReport extends Model
{
    public function __construct($db = null)
    {
        parent::__construct($db);
        $this->db = $db ?? ($GLOBALS['db'] ?? null);
        $this->ensurePermissionExists();
    }

    /**
     * Ensure "Land Central Report" permission exists in permissions table.
     * Seeds default role_permissions ONLY when creating the permission for the very first time,
     * so subsequent changes made via /role-permissions are permanently respected.
     */
    public function ensurePermissionExists(): void
    {
        static $checked = false;
        if ($checked || !$this->db) {
            return;
        }
        $checked = true;

        try {
            $chk = @$this->db->query("SELECT id FROM permissions WHERE LOWER(TRIM(name)) = LOWER('Land Central Report') LIMIT 1");
            if ($chk && $chk->num_rows === 0) {
                @$this->db->query("INSERT INTO permissions (name, status, created_at) VALUES ('Land Central Report', 1, NOW())");
                $permId = (int)$this->db->insert_id;
                if ($permId > 0) {
                    @$this->db->query("
                        INSERT INTO role_permissions (role_id, permission_id, created_at)
                        SELECT r.id, {$permId}, NOW()
                        FROM roles r
                        WHERE r.id IN (1, 3, 14, 33, 34, 35, 38)
                          AND NOT EXISTS (
                              SELECT 1 FROM role_permissions rp
                              WHERE rp.role_id = r.id AND rp.permission_id = {$permId}
                          )
                    ");
                    $pcChk = @$this->db->query("SHOW TABLES LIKE 'permission_controllers'");
                    if ($pcChk && $pcChk->num_rows > 0) {
                        $ctrlEsc = $this->db->real_escape_string('Phase2\\LandPurchaseReportController');
                        @$this->db->query("INSERT IGNORE INTO permission_controllers (permission_id, controller_name) VALUES ({$permId}, '{$ctrlEsc}')");
                    }
                    if (class_exists('AuthMiddleware')) {
                        AuthMiddleware::bumpGlobalVersion();
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('[Con_LandPurchaseReport::ensurePermissionExists] ' . $e->getMessage());
        }
    }

    /**
     * Check whether optional columns exist on land_fund_requisitions for cross-environment safety.
     */
    private function hasColumn(string $table, string $column): bool
    {
        static $cache = [];
        $key = $table . '.' . $column;
        if (!isset($cache[$key])) {
            $tEsc = $this->db->real_escape_string($table);
            $cEsc = $this->db->real_escape_string($column);
            $res  = @$this->db->query("SHOW COLUMNS FROM `{$tEsc}` LIKE '{$cEsc}'");
            $cache[$key] = ($res && $res->num_rows > 0);
        }
        return $cache[$key];
    }

    /**
     * Build shared FROM + JOINs + WHERE SQL fragment.
     * Base is land_acquisitions LEFT JOIN land_fund_requisitions so deals with 0, 1, or N requisitions all appear.
     */
    private function buildFromAndWhere(array $filters = []): string
    {
        $hasPhCols   = $this->hasColumn('land_fund_requisitions', 'purchase_head_status');
        $hasCostPurp = $this->hasColumn('land_fund_requisitions', 'cost_purpose');
        $hasCoaCol   = $this->hasColumn('land_fund_requisitions', 'account_id');
        $hasBulkAcq  = $this->hasColumn('land_acquisitions', 'is_bulk_import');

        $phJoinSql  = $hasPhCols ? "LEFT JOIN users u_ph ON u_ph.id = lfr.purchase_head_by" : "";
        $coaJoinSql = $hasCoaCol ? "LEFT JOIN chart_of_accounts coa ON coa.id = lfr.account_id" : "";

        $joins = "
            FROM land_acquisitions la
            LEFT JOIN land_fund_requisitions lfr ON lfr.land_acquisition_id = la.id
            LEFT JOIN projects p ON p.id = la.project_id
            LEFT JOIN users u_deal ON u_deal.id = la.created_by
            LEFT JOIN users u_req ON u_req.id = lfr.requested_by
            LEFT JOIN roles r_req ON r_req.id = u_req.role_id
            {$phJoinSql}
            LEFT JOIN users u_mg ON u_mg.id = lfr.mgmt_by
            LEFT JOIN users u_ac ON u_ac.id = lfr.accounts_by
            {$coaJoinSql}
            LEFT JOIN (
                SELECT ar1.*
                FROM approval_requests ar1
                INNER JOIN (
                    SELECT source_id, MAX(id) AS max_id
                    FROM approval_requests
                    WHERE source_table IN ('land_fund_requisitions', 'con_land_requisitions')
                    GROUP BY source_id
                ) ar_max ON ar_max.max_id = ar1.id
            ) ar ON ar.source_id = lfr.id
            LEFT JOIN users u_op ON u_op.id = ar.op_head_by
            LEFT JOIN users u_ah ON u_ah.id = ar.accounts_head_by
            LEFT JOIN (
                SELECT source_ref_id,
                       MAX(id) AS journal_id,
                       SUBSTRING_INDEX(GROUP_CONCAT(journal_number ORDER BY id DESC SEPARATOR ', '), ', ', 1) AS journal_number
                FROM journals
                WHERE source_module = 'land_requisition'
                GROUP BY source_ref_id
            ) jrn ON jrn.source_ref_id = lfr.id
            LEFT JOIN (
                SELECT land_acquisition_id,
                       COUNT(*) AS deal_req_count,
                       COALESCE(SUM(CASE WHEN accounts_status = 'Paid' AND requisition_type IN ('Bayana', 'Registration') THEN requested_amount ELSE 0 END), 0) AS deal_paid_land,
                       COALESCE(SUM(CASE WHEN accounts_status = 'Paid' AND requisition_type IN ('Extra Cost', 'Other') THEN requested_amount ELSE 0 END), 0) AS deal_paid_extra,
                       COALESCE(SUM(CASE WHEN accounts_status = 'Paid' THEN requested_amount ELSE 0 END), 0) AS deal_total_paid,
                       COALESCE(SUM(CASE WHEN accounts_status = 'Pending' AND mgmt_status != 'Rejected' THEN requested_amount ELSE 0 END), 0) AS deal_pending_amount
                FROM land_fund_requisitions
                GROUP BY land_acquisition_id
            ) deal_fin ON deal_fin.land_acquisition_id = la.id
            LEFT JOIN (
                SELECT land_acquisition_id,
                       COUNT(*) AS bayana_count,
                       COALESCE(SUM(payment_amount), 0) AS bayana_logged_amount,
                       MIN(payment_date) AS first_bayana_date,
                       MAX(payment_date) AS last_bayana_date,
                       MAX(NULLIF(TRIM(bayana_document_link), '')) AS bayana_doc_link,
                       GROUP_CONCAT(NULLIF(TRIM(transaction_no), '') ORDER BY payment_date DESC SEPARATOR ', ') AS bayana_txns
                FROM land_bayana_payments
                GROUP BY land_acquisition_id
            ) bay_agg ON bay_agg.land_acquisition_id = la.id
            LEFT JOIN (
                SELECT lr1.land_acquisition_id,
                       agg.reg_count,
                       agg.total_reg_cost,
                       lr1.registration_no,
                       lr1.registration_date,
                       lr1.sub_registry_office,
                       lr1.mutation_status,
                       lr1.mutation_date,
                       lr1.deed_document_link,
                       lr1.remarks AS reg_remarks
                FROM land_registrations lr1
                INNER JOIN (
                    SELECT land_acquisition_id,
                           MAX(id) AS max_id,
                           COUNT(*) AS reg_count,
                           COALESCE(SUM(registration_cost), 0) AS total_reg_cost
                    FROM land_registrations
                    GROUP BY land_acquisition_id
                ) agg ON agg.max_id = lr1.id
            ) reg_agg ON reg_agg.land_acquisition_id = la.id
        ";

        $where = ["1=1"];

        // 1. Entry Source filter (Live ERP vs CSV Uploaded Backlog)
        if (!empty($filters['entry_source'])) {
            $bulkExpr = $hasBulkAcq
                ? "(COALESCE(la.is_bulk_import, 0) = 1 OR COALESCE(lfr.is_bulk_import, 0) = 1 OR COALESCE(lfr.mgmt_note, '') LIKE '%bulk import%' OR COALESCE(lfr.accounts_note, '') LIKE '%bulk import%')"
                : "(COALESCE(lfr.mgmt_note, '') LIKE '%bulk import%' OR COALESCE(lfr.accounts_note, '') LIKE '%bulk import%')";
            if ($filters['entry_source'] === 'csv') {
                $where[] = $bulkExpr;
            } elseif ($filters['entry_source'] === 'erp') {
                $where[] = "NOT {$bulkExpr}";
            }
        }

        // 2. Project filter
        if (!empty($filters['project_id'])) {
            if ($filters['project_id'] === 'tentative') {
                $where[] = "(la.project_id IS NULL OR la.project_id = 0)";
            } else {
                $pid = (int)$filters['project_id'];
                if ($pid > 0) {
                    $where[] = "la.project_id = {$pid}";
                }
            }
        }

        // 2. Specific Land Deal / Landowner filter
        if (!empty($filters['land_acquisition_id'])) {
            $laId = (int)$filters['land_acquisition_id'];
            if ($laId > 0) {
                $where[] = "la.id = {$laId}";
            }
        }

        // 3. Requisition Type filter
        if (!empty($filters['requisition_type'])) {
            $allowedTypes = ['Bayana', 'Registration', 'Extra Cost', 'Other'];
            if (in_array($filters['requisition_type'], $allowedTypes, true)) {
                $rtEsc   = $this->db->real_escape_string($filters['requisition_type']);
                $where[] = "lfr.requisition_type = '{$rtEsc}'";
            }
        }

        // 4. Payment / Approval Status filter
        if (!empty($filters['payment_status'])) {
            switch ($filters['payment_status']) {
                case 'paid':
                    $where[] = "lfr.accounts_status = 'Paid'";
                    break;
                case 'pending_accounts':
                    $where[] = "(lfr.mgmt_status = 'Approved' AND lfr.accounts_status = 'Pending')";
                    break;
                case 'pending_approval':
                    $where[] = "(lfr.id IS NOT NULL AND lfr.mgmt_status = 'Pending' AND lfr.accounts_status = 'Pending')";
                    break;
                case 'rejected':
                    $where[] = "(lfr.mgmt_status = 'Rejected' OR lfr.accounts_status = 'Rejected')";
                    break;
                case 'no_requisition':
                    $where[] = "lfr.id IS NULL";
                    break;
            }
        }

        // 5. Post-Payment Purchase / Execution Status filter
        $isRegisteredCond = "(la.status = 'registered' OR la.registration_status = 'complete' OR COALESCE(reg_agg.reg_count, 0) > 0)";
        $isBayanaCond     = "(la.status = 'bayana' OR la.bayana_status = 'complete' OR COALESCE(bay_agg.bayana_count, 0) > 0)";

        if (!empty($filters['purchase_status'])) {
            switch ($filters['purchase_status']) {
                case 'registered':
                    $where[] = $isRegisteredCond;
                    break;
                case 'bayana_only':
                    $where[] = "({$isBayanaCond} AND NOT {$isRegisteredCond} AND la.status != 'cancelled')";
                    break;
                case 'paid_pending_deed':
                    $where[] = "(lfr.accounts_status = 'Paid' AND NOT {$isRegisteredCond} AND la.status != 'cancelled')";
                    break;
                case 'selected_only':
                    $where[] = "(NOT {$isRegisteredCond} AND NOT {$isBayanaCond} AND la.status = 'selected')";
                    break;
                case 'mutation_completed':
                    $where[] = "({$isRegisteredCond} AND LOWER(TRIM(COALESCE(reg_agg.mutation_status, ''))) = 'completed')";
                    break;
                case 'mutation_pending':
                    $where[] = "({$isRegisteredCond} AND LOWER(TRIM(COALESCE(reg_agg.mutation_status, 'pending'))) != 'completed')";
                    break;
                case 'cancelled':
                    $where[] = "la.status = 'cancelled'";
                    break;
            }
        }

        // 6. Date Basis + Date Range filter
        $dateType = $filters['date_type'] ?? 'req_date';
        switch ($dateType) {
            case 'payment_date':
                $dateCol = "DATE(lfr.accounts_paid_at)";
                break;
            case 'reg_date':
                $dateCol = "DATE(COALESCE(reg_agg.registration_date, la.registration_complete_date))";
                break;
            case 'bayana_date':
                $dateCol = "DATE(COALESCE(bay_agg.last_bayana_date, la.bayana_complete_date))";
                break;
            case 'deal_date':
                $dateCol = "DATE(la.created_at)";
                break;
            case 'req_date':
            default:
                $dateCol = "DATE(COALESCE(lfr.created_at, la.created_at))";
                break;
        }

        if (!empty($filters['start_date'])) {
            $sd      = $this->db->real_escape_string($filters['start_date']);
            $where[] = "{$dateCol} >= '{$sd}'";
        }
        if (!empty($filters['end_date'])) {
            $ed      = $this->db->real_escape_string($filters['end_date']);
            $where[] = "{$dateCol} <= '{$ed}'";
        }

        // 7. Keyword Search
        if (!empty($filters['search'])) {
            $s    = $this->db->real_escape_string(trim($filters['search']));
            $costSearchSql = $hasCostPurp ? "OR lfr.cost_purpose LIKE '%{$s}%'" : "";
            $phSearchSql   = $hasPhCols ? "OR u_ph.full_name LIKE '%{$s}%'" : "";
            $numId = preg_replace('/\D+/', '', $filters['search']);
            $idCond = ($numId !== '') ? "OR lfr.id = " . (int)$numId . " OR la.id = " . (int)$numId : "";

            $where[] = "(
                p.name LIKE '%{$s}%'
                OR la.land_project_name LIKE '%{$s}%'
                OR la.land_owner_name LIKE '%{$s}%'
                OR la.land_owner_phone LIKE '%{$s}%'
                OR la.land_receiver_name LIKE '%{$s}%'
                OR la.media_broker_info LIKE '%{$s}%'
                OR la.power_of_attorney LIKE '%{$s}%'
                OR la.location LIKE '%{$s}%'
                OR lfr.purpose LIKE '%{$s}%'
                {$costSearchSql}
                OR lfr.transaction_no LIKE '%{$s}%'
                OR jrn.journal_number LIKE '%{$s}%'
                OR reg_agg.registration_no LIKE '%{$s}%'
                OR reg_agg.sub_registry_office LIKE '%{$s}%'
                OR u_req.full_name LIKE '%{$s}%'
                {$phSearchSql}
                OR u_op.full_name LIKE '%{$s}%'
                OR u_ah.full_name LIKE '%{$s}%'
                OR u_mg.full_name LIKE '%{$s}%'
                OR u_ac.full_name LIKE '%{$s}%'
                {$idCond}
            )";
        }

        return $joins . " WHERE " . implode(" AND ", $where);
    }

    /**
     * Count total matching report rows for pagination.
     */
    public function countReport(array $filters = []): int
    {
        $fromWhere = $this->buildFromAndWhere($filters);
        $sql       = "SELECT COUNT(*) AS cnt {$fromWhere}";
        $res       = $this->db->query($sql);
        if (!$res) {
            error_log('[Con_LandPurchaseReport::countReport] ' . $this->db->error);
            return 0;
        }
        $row = $res->fetch_assoc();
        return (int)($row['cnt'] ?? 0);
    }

    /**
     * Fetch enriched Land Purchase Report rows.
     */
    public function getReport(array $filters = [], ?int $limit = null, int $offset = 0): array
    {
        $fromWhere   = $this->buildFromAndWhere($filters);
        $hasPhCols   = $this->hasColumn('land_fund_requisitions', 'purchase_head_status');
        $hasCostPurp = $this->hasColumn('land_fund_requisitions', 'cost_purpose');
        $hasCoaCol   = $this->hasColumn('land_fund_requisitions', 'account_id');
        $hasBulkAcq  = $this->hasColumn('land_acquisitions', 'is_bulk_import');
        $hasBulkReq  = $this->hasColumn('land_fund_requisitions', 'is_bulk_import');

        $phSelect = $hasPhCols
            ? "lfr.purchase_head_status, lfr.purchase_head_by, lfr.purchase_head_at, lfr.purchase_head_note, u_ph.full_name AS ph_approver_name,"
            : "'not_required' AS purchase_head_status, NULL AS purchase_head_by, NULL AS purchase_head_at, NULL AS purchase_head_note, NULL AS ph_approver_name,";

        $costPurpSelect = $hasCostPurp ? "lfr.cost_purpose," : "NULL AS cost_purpose,";
        $coaSelect      = $hasCoaCol
            ? "lfr.account_id, coa.account_code AS coa_code, coa.account_name AS coa_name,"
            : "NULL AS account_id, NULL AS coa_code, NULL AS coa_name,";

        $bulkAcqSelect = $hasBulkAcq ? "COALESCE(la.is_bulk_import, 0) AS deal_is_bulk," : "0 AS deal_is_bulk,";
        $bulkReqSelect = $hasBulkReq ? "COALESCE(lfr.is_bulk_import, 0) AS req_is_bulk," : "0 AS req_is_bulk,";
        $orderBulkSql  = $hasBulkAcq ? "COALESCE(la.is_bulk_import, 0) ASC," : "";

        $limitSql = '';
        if ($limit !== null && $limit > 0) {
            $limitSql = ' LIMIT ' . (int)$limit . ' OFFSET ' . max(0, (int)$offset);
        }

        $sql = "
            SELECT
                la.id AS la_id,
                la.project_id,
                p.name AS linked_project_name,
                p.project_status,
                la.land_project_name,
                COALESCE(NULLIF(TRIM(p.name), ''), NULLIF(TRIM(la.land_project_name), ''), 'Tentative Land Deal') AS effective_project_name,
                la.land_owner_name,
                la.land_owner_phone,
                la.land_receiver_name,
                la.media_broker_info,
                la.power_of_attorney,
                la.total_area,
                la.area_unit,
                la.price_per_unit,
                la.total_amount AS land_valuation,
                la.location,
                la.status AS deal_status,
                la.remarks AS deal_remarks,
                la.bayana_status,
                la.bayana_complete_date,
                la.registration_status,
                la.registration_complete_date,
                la.created_at AS deal_created_at,
                u_deal.full_name AS deal_created_by_name,
                {$bulkAcqSelect}

                lfr.id AS req_id,
                lfr.requisition_type,
                {$costPurpSelect}
                lfr.requested_amount,
                lfr.purpose AS req_purpose,
                lfr.req_attachment_path,
                lfr.requested_by,
                u_req.full_name AS requester_name,
                r_req.name AS requester_role,
                lfr.created_at AS req_created_at,
                {$bulkReqSelect}

                {$phSelect}
                ar.id AS approval_request_id,
                ar.approve_role AS ar_approve_role,
                ar.status AS ar_status,
                ar.op_head_status,
                ar.op_head_by,
                ar.op_head_at,
                ar.op_head_note,
                u_op.full_name AS op_approver_name,
                ar.accounts_head_status,
                ar.accounts_head_by,
                ar.accounts_head_at,
                ar.accounts_head_note,
                u_ah.full_name AS ah_approver_name,

                lfr.mgmt_status,
                lfr.mgmt_by,
                lfr.mgmt_approved_at,
                lfr.mgmt_note,
                u_mg.full_name AS mgmt_approver_name,

                lfr.accounts_status,
                lfr.accounts_by,
                lfr.accounts_paid_at,
                lfr.accounts_note,
                lfr.payment_method,
                lfr.transaction_no,
                lfr.attachment_path AS payment_receipt_path,
                u_ac.full_name AS paid_by_name,
                {$coaSelect}
                jrn.journal_id,
                jrn.journal_number,

                COALESCE(deal_fin.deal_req_count, 0) AS deal_req_count,
                COALESCE(deal_fin.deal_paid_land, 0) AS deal_paid_land,
                COALESCE(deal_fin.deal_paid_extra, 0) AS deal_paid_extra,
                COALESCE(deal_fin.deal_total_paid, 0) AS deal_total_paid,
                COALESCE(deal_fin.deal_pending_amount, 0) AS deal_pending_amount,
                GREATEST(0, COALESCE(la.total_amount, 0) - COALESCE(deal_fin.deal_paid_land, 0)) AS deal_remaining_due,

                COALESCE(bay_agg.bayana_count, 0) AS bayana_count,
                COALESCE(bay_agg.bayana_logged_amount, 0) AS bayana_logged_amount,
                COALESCE(bay_agg.last_bayana_date, la.bayana_complete_date) AS effective_bayana_date,
                bay_agg.bayana_doc_link,
                bay_agg.bayana_txns,

                COALESCE(reg_agg.reg_count, 0) AS reg_count,
                COALESCE(reg_agg.total_reg_cost, 0) AS registration_cost,
                reg_agg.registration_no,
                COALESCE(reg_agg.registration_date, la.registration_complete_date) AS effective_reg_date,
                reg_agg.sub_registry_office,
                reg_agg.mutation_status,
                reg_agg.mutation_date,
                reg_agg.deed_document_link,
                reg_agg.reg_remarks
            {$fromWhere}
            ORDER BY {$orderBulkSql} la.id DESC, COALESCE(lfr.id, 0) DESC
            {$limitSql}
        ";

        $res = $this->db->query($sql);
        if (!$res) {
            error_log('[Con_LandPurchaseReport::getReport] ' . $this->db->error);
            return [];
        }

        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $this->enrichRow($row);
        }
        return $rows;
    }

    /**
     * Enrich a raw SQL row with clean computed status badges & approval summaries for Web, Print & Excel.
     */
    private function enrichRow(array $row): array
    {
        $dealStatus = strtolower(trim($row['deal_status'] ?? 'selected'));
        $bayStatus  = strtolower(trim($row['bayana_status'] ?? 'pending'));
        $regStatus  = strtolower(trim($row['registration_status'] ?? 'pending'));
        $bayCount   = (int)($row['bayana_count'] ?? 0);
        $regCount   = (int)($row['reg_count'] ?? 0);

        $isRegistered = ($dealStatus === 'registered' || $regStatus === 'complete' || $regCount > 0);
        $isBayanaDone = ($isRegistered || $dealStatus === 'bayana' || $bayStatus === 'complete' || $bayCount > 0);
        $hasReq       = !empty($row['req_id']);
        $isReqPaid    = ($hasReq && ($row['accounts_status'] ?? '') === 'Paid');
        $isRejected   = ($hasReq && (($row['mgmt_status'] ?? '') === 'Rejected' || ($row['accounts_status'] ?? '') === 'Rejected'));

        $row['is_registered']  = $isRegistered;
        $row['is_bayana_done'] = $isBayanaDone;
        $row['is_req_paid']    = $isReqPaid;
        $row['paid_amount']    = $isReqPaid ? (float)($row['requested_amount'] ?? 0) : 0.0;

        // Post-Payment Purchase Execution Status ("after paid purchase kora hoyeche ki na")
        if ($dealStatus === 'cancelled') {
            $row['purchase_exec_key']   = 'cancelled';
            $row['purchase_exec_label'] = 'Deal Cancelled';
            $row['purchase_exec_badge'] = 'danger';
        } elseif ($isRegistered) {
            $row['purchase_exec_key']   = 'registered';
            $row['purchase_exec_label'] = 'Purchased & Deed Registered';
            $row['purchase_exec_badge'] = 'success';
        } elseif ($isBayanaDone) {
            $row['purchase_exec_key']   = 'bayana_completed';
            $row['purchase_exec_label'] = 'Bayana Completed (Deed Pending)';
            $row['purchase_exec_badge'] = 'info';
        } elseif ($isReqPaid) {
            $row['purchase_exec_key']   = 'paid_execution_pending';
            $row['purchase_exec_label'] = 'Paid — Purchase Doc Pending';
            $row['purchase_exec_badge'] = 'warning';
        } else {
            $row['purchase_exec_key']   = 'in_pipeline';
            $row['purchase_exec_label'] = 'Selected (Awaiting Payment)';
            $row['purchase_exec_badge'] = 'secondary';
        }

        // Normalize 4-Stage Approval Chain entries & CSV Backlog detection
        $isBulk = !empty($row['req_is_bulk'])
            || !empty($row['deal_is_bulk'])
            || stripos((string)($row['mgmt_note'] ?? ''), 'bulk import') !== false
            || stripos((string)($row['accounts_note'] ?? ''), 'bulk import') !== false;

        $row['is_csv_backlog']     = $isBulk;
        $row['entry_source_key']   = $isBulk ? 'csv' : 'erp';
        $row['entry_source_label'] = $isBulk ? 'CSV Uploaded (Backlog)' : 'ERP Entry';
        $row['entry_source_short'] = $isBulk ? 'CSV Backlog' : 'ERP Entry';

        $phSt = strtolower(trim($row['purchase_head_status'] ?? 'not_required'));
        $opSt = strtolower(trim($row['op_head_status'] ?? 'pending'));
        $ahSt = strtolower(trim($row['accounts_head_status'] ?? 'pending'));
        $mgSt = trim($row['mgmt_status'] ?? 'Pending');

        $row['approval_chain'] = [
            'purchase_head' => [
                'stage'  => 'Purchase Head',
                'status' => !$hasReq ? 'n/a' : ($phSt === 'not_required' ? ($isBulk ? 'historical' : 'not_required') : $phSt),
                'by'     => $row['ph_approver_name'] ?? null,
                'at'     => $row['purchase_head_at'] ?? null,
                'note'   => $row['purchase_head_note'] ?? null,
            ],
            'op_head' => [
                'stage'  => 'Operation Head',
                'status' => !$hasReq ? 'n/a' : ($opSt === 'approved' ? 'approved' : ($opSt === 'rejected' ? 'rejected' : ($isBulk && $mgSt === 'Approved' ? 'historical' : ($mgSt === 'Approved' ? 'bypassed' : 'pending')))),
                'by'     => $row['op_approver_name'] ?? null,
                'at'     => $row['op_head_at'] ?? null,
                'note'   => $row['op_head_note'] ?? null,
            ],
            'accounts_head' => [
                'stage'  => 'Accounts Head',
                'status' => !$hasReq ? 'n/a' : ($ahSt === 'approved' ? 'approved' : ($ahSt === 'rejected' ? 'rejected' : ($isBulk && $isReqPaid ? 'historical' : ($isReqPaid ? 'approved' : 'pending')))),
                'by'     => $row['ah_approver_name'] ?? null,
                'at'     => $row['accounts_head_at'] ?? null,
                'note'   => $row['accounts_head_note'] ?? null,
            ],
            'management' => [
                'stage'  => 'Management',
                'status' => !$hasReq ? 'n/a' : strtolower($mgSt),
                'by'     => $row['mgmt_approver_name'] ?? null,
                'at'     => $row['mgmt_approved_at'] ?? null,
                'note'   => $row['mgmt_note'] ?? null,
            ],
        ];

        // Determine current pending stage label if not yet paid
        if (!$hasReq) {
            $row['workflow_stage_label'] = 'No Requisition Yet';
            $row['workflow_stage_badge'] = 'secondary';
        } elseif ($isRejected) {
            $row['workflow_stage_label'] = 'Rejected';
            $row['workflow_stage_badge'] = 'danger';
        } elseif ($isReqPaid) {
            $row['workflow_stage_label'] = $isBulk ? 'Paid (Backlog CSV)' : 'Disbursed & Paid';
            $row['workflow_stage_badge'] = 'success';
        } elseif ($mgSt === 'Approved') {
            if ($ahSt !== 'approved' && !empty($row['approval_request_id'])) {
                $row['workflow_stage_label'] = 'Pending Accounts Head';
                $row['workflow_stage_badge'] = 'warning';
            } else {
                $row['workflow_stage_label'] = 'Ready for Accounts Payout';
                $row['workflow_stage_badge'] = 'info';
            }
        } elseif ($phSt === 'pending') {
            $row['workflow_stage_label'] = 'Pending Purchase Head';
            $row['workflow_stage_badge'] = 'warning';
        } elseif ($opSt !== 'approved') {
            $row['workflow_stage_label'] = 'Pending Operation Head';
            $row['workflow_stage_badge'] = 'warning';
        } elseif ($ahSt !== 'approved') {
            $row['workflow_stage_label'] = 'Pending Accounts Head';
            $row['workflow_stage_badge'] = 'primary';
        } else {
            $row['workflow_stage_label'] = 'Pending Management';
            $row['workflow_stage_badge'] = 'warning';
        }

        return $row;
    }

    /**
     * Compute deduplicated summary KPIs from a set of enriched rows (or all matching rows).
     */
    public function computeSummaryFromRows(array $rows): array
    {
        $summary = [
            'total_rows'              => count($rows),
            'erp_rows_count'          => 0,
            'csv_rows_count'          => 0,
            'total_deals'             => 0,
            'erp_deals_count'         => 0,
            'csv_deals_count'         => 0,
            'registered_deals'        => 0,
            'bayana_only_deals'       => 0,
            'selected_only_deals'     => 0,
            'cancelled_deals'         => 0,
            'mutation_done_deals'     => 0,
            'total_land_valuation'    => 0.0,
            'total_remaining_due'     => 0.0,
            'total_requisitions'      => 0,
            'paid_requisitions'       => 0,
            'pending_requisitions'    => 0,
            'rejected_requisitions'   => 0,
            'total_requested_amount'  => 0.0,
            'total_paid_amount'       => 0.0,
            'total_paid_land_price'   => 0.0,
            'total_paid_extra_cost'   => 0.0,
            'total_pending_pipeline'  => 0.0,
            'paid_pending_deed_count' => 0,
            'area_by_unit'            => [],
        ];

        $seenDeals = [];
        foreach ($rows as $r) {
            if (!empty($r['is_csv_backlog'])) {
                $summary['csv_rows_count']++;
            } else {
                $summary['erp_rows_count']++;
            }

            $laId = (int)($r['la_id'] ?? 0);
            if ($laId > 0 && !isset($seenDeals[$laId])) {
                $seenDeals[$laId] = true;
                $summary['total_deals']++;
                if (!empty($r['is_csv_backlog'])) {
                    $summary['csv_deals_count']++;
                } else {
                    $summary['erp_deals_count']++;
                }

                $dealStatus = strtolower(trim($r['deal_status'] ?? 'selected'));
                if ($dealStatus === 'cancelled') {
                    $summary['cancelled_deals']++;
                } else {
                    $summary['total_land_valuation'] += (float)($r['land_valuation'] ?? 0);
                    $summary['total_remaining_due']  += (float)($r['deal_remaining_due'] ?? 0);

                    if (!empty($r['is_registered'])) {
                        $summary['registered_deals']++;
                        if (strtolower(trim($r['mutation_status'] ?? '')) === 'completed') {
                            $summary['mutation_done_deals']++;
                        }
                    } elseif (!empty($r['is_bayana_done'])) {
                        $summary['bayana_only_deals']++;
                    } else {
                        $summary['selected_only_deals']++;
                    }

                    $unit = ucfirst(strtolower(trim($r['area_unit'] ?? 'decimal')));
                    $area = (float)($r['total_area'] ?? 0);
                    if ($area > 0) {
                        $summary['area_by_unit'][$unit] = ($summary['area_by_unit'][$unit] ?? 0.0) + $area;
                    }
                }
            }

            if (!empty($r['req_id'])) {
                $summary['total_requisitions']++;
                $reqAmt  = (float)($r['requested_amount'] ?? 0);
                $reqType = $r['requisition_type'] ?? 'Other';
                $mgSt    = $r['mgmt_status'] ?? 'Pending';
                $acSt    = $r['accounts_status'] ?? 'Pending';

                if ($mgSt === 'Rejected' || $acSt === 'Rejected') {
                    $summary['rejected_requisitions']++;
                } elseif ($acSt === 'Paid') {
                    $summary['paid_requisitions']++;
                    $summary['total_requested_amount'] += $reqAmt;
                    $summary['total_paid_amount']      += $reqAmt;
                    if (in_array($reqType, ['Bayana', 'Registration'], true)) {
                        $summary['total_paid_land_price'] += $reqAmt;
                    } else {
                        $summary['total_paid_extra_cost'] += $reqAmt;
                    }
                    if (empty($r['is_registered']) && strtolower(trim($r['deal_status'] ?? '')) !== 'cancelled') {
                        $summary['paid_pending_deed_count']++;
                    }
                } else {
                    $summary['pending_requisitions']++;
                    $summary['total_requested_amount'] += $reqAmt;
                    $summary['total_pending_pipeline'] += $reqAmt;
                }
            }
        }

        return $summary;
    }

    /**
     * Get summary KPIs for all rows matching current filters.
     */
    public function getSummaryStats(array $filters = []): array
    {
        $allMatching = $this->getReport($filters, null, 0);
        return $this->computeSummaryFromRows($allMatching);
    }

    /**
     * Projects list for filter dropdown (only projects linked to land deals + active planning projects).
     */
    public function getProjectsList(): array
    {
        $sql = "
            SELECT DISTINCT p.id, p.name, p.project_status
            FROM projects p
            INNER JOIN land_acquisitions la ON la.project_id = p.id
            WHERE p.deleted_at IS NULL
            ORDER BY p.name ASC
        ";
        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Land Deals / Landowners list for filter dropdown.
     */
    public function getLandDealsList(?string $projectId = null): array
    {
        $where = "1=1";
        if ($projectId === 'tentative') {
            $where = "(la.project_id IS NULL OR la.project_id = 0)";
        } elseif (!empty($projectId) && (int)$projectId > 0) {
            $where = "la.project_id = " . (int)$projectId;
        }

        $sql = "
            SELECT la.id,
                   la.land_owner_name,
                   COALESCE(NULLIF(TRIM(p.name), ''), NULLIF(TRIM(la.land_project_name), ''), 'Tentative Land Deal') AS effective_project_name,
                   la.total_area,
                   la.area_unit,
                   la.status
            FROM land_acquisitions la
            LEFT JOIN projects p ON p.id = la.project_id
            WHERE {$where}
            ORDER BY effective_project_name ASC, la.id DESC
        ";
        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getProjectNameById(string $projectId): ?string
    {
        if ($projectId === 'tentative') {
            return 'Tentative / Unlinked Land Deals';
        }
        $pid = (int)$projectId;
        if ($pid <= 0) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT name FROM projects WHERE id = ? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row['name'] ?? null;
    }

    public function getDealLabelById(int $laId): ?string
    {
        if ($laId <= 0) return null;
        $stmt = $this->db->prepare("
            SELECT la.land_owner_name,
                   COALESCE(NULLIF(TRIM(p.name), ''), NULLIF(TRIM(la.land_project_name), ''), 'Tentative Deal') AS proj_name
            FROM land_acquisitions la
            LEFT JOIN projects p ON p.id = la.project_id
            WHERE la.id = ? LIMIT 1
        ");
        if (!$stmt) return null;
        $stmt->bind_param('i', $laId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? ($row['proj_name'] . ' — ' . $row['land_owner_name']) : null;
    }

    /**
     * Full 360-degree Land Deal breakdown for the drill-down modal:
     * Deal profile + All Requisitions with 4-stage approvals & vouchers + Bayana logs + Registration/Deed record.
     */
    public function getDealFullBreakdown(int $laId): array
    {
        $stmt = $this->db->prepare("
            SELECT la.*,
                   p.name AS linked_project_name,
                   p.project_status,
                   COALESCE(NULLIF(TRIM(p.name), ''), NULLIF(TRIM(la.land_project_name), ''), 'Tentative Land Deal') AS effective_project_name,
                   u.full_name AS creator_name
            FROM land_acquisitions la
            LEFT JOIN projects p ON p.id = la.project_id
            LEFT JOIN users u ON u.id = la.created_by
            WHERE la.id = ?
            LIMIT 1
        ");
        if (!$stmt) {
            return ['deal' => null, 'requisitions' => [], 'bayanas' => [], 'registrations' => []];
        }
        $stmt->bind_param('i', $laId);
        $stmt->execute();
        $deal = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$deal) {
            return ['deal' => null, 'requisitions' => [], 'bayanas' => [], 'registrations' => []];
        }

        // Requisitions for this deal using the same enriched report query
        $reqRows = $this->getReport(['land_acquisition_id' => (string)$laId], null, 0);
        $requisitions = [];
        foreach ($reqRows as $rr) {
            if (!empty($rr['req_id'])) {
                $requisitions[] = $rr;
            }
        }

        // Manual Bayana execution logs
        $bayanas = [];
        $resBay = $this->db->query("
            SELECT lb.*, u.full_name AS creator_name
            FROM land_bayana_payments lb
            LEFT JOIN users u ON u.id = lb.created_by
            WHERE lb.land_acquisition_id = {$laId}
            ORDER BY lb.payment_date ASC, lb.id ASC
        ");
        if ($resBay) {
            $bayanas = $resBay->fetch_all(MYSQLI_ASSOC);
        }

        // Deed Registration & Mutation logs
        $registrations = [];
        $resReg = $this->db->query("
            SELECT lr.*, u.full_name AS creator_name
            FROM land_registrations lr
            LEFT JOIN users u ON u.id = lr.created_by
            WHERE lr.land_acquisition_id = {$laId}
            ORDER BY lr.registration_date ASC, lr.id ASC
        ");
        if ($resReg) {
            $registrations = $resReg->fetch_all(MYSQLI_ASSOC);
        }

        return [
            'deal'          => $deal,
            'requisitions'  => $requisitions,
            'bayanas'       => $bayanas,
            'registrations' => $registrations,
        ];
    }

    // =========================================================================
    // CROSS-MODULE REQUISITION & DISBURSEMENT ENGINE (LAND MANAGER PRIMARY/SECONDARY)
    // =========================================================================

    /**
     * Metadata definitions for non-land expense & procurement modules.
     */
    public function getCrossModuleCatalog(): array
    {
        return [
            'fund_requisitions' => [
                'key'            => 'fund_requisitions',
                'name'           => 'General Fund Requisition',
                'short_name'     => 'Fund Requisition',
                'prefix'         => 'FR-#',
                'icon'           => 'fa-hand-holding-dollar',
                'color'          => 'primary',
                'voucher_module' => 'fund_requisitions',
                'always_card'    => true,
            ],
            'project_other_costs' => [
                'key'            => 'project_other_costs',
                'name'           => 'Project Other Costs',
                'short_name'     => 'Project Other Cost',
                'prefix'         => 'POC-#',
                'icon'           => 'fa-building-circle-exclamation',
                'color'          => 'info',
                'voucher_module' => 'project_other_costs',
                'always_card'    => true,
            ],
            'project_extra_assets' => [
                'key'            => 'project_extra_assets',
                'name'           => 'Office Procurement / Extra Assets',
                'short_name'     => 'Office Procurement',
                'prefix'         => 'PEA-#',
                'icon'           => 'fa-boxes-stacked',
                'color'          => 'warning',
                'voucher_module' => 'project_extra_assets',
                'always_card'    => true,
            ],
            'cashout_requests' => [
                'key'            => 'cashout_requests',
                'name'           => 'Cashout Requests',
                'short_name'     => 'Cashout Request',
                'prefix'         => 'CO-#',
                'icon'           => 'fa-money-bill-transfer',
                'color'          => 'success',
                'voucher_module' => 'cashout',
                'always_card'    => false,
            ],
            'operational_fund_requests' => [
                'key'            => 'operational_fund_requests',
                'name'           => 'Operational Fund Requests',
                'short_name'     => 'Operational Fund',
                'prefix'         => 'OFR-#',
                'icon'           => 'fa-helmet-safety',
                'color'          => 'secondary',
                'voucher_module' => 'operational_fund_requests',
                'always_card'    => false,
            ],
            'expense_adjustments' => [
                'key'            => 'expense_adjustments',
                'name'           => 'Expense Adjustments',
                'short_name'     => 'Expense Adjustment',
                'prefix'         => 'EA-#',
                'icon'           => 'fa-scale-unbalanced',
                'color'          => 'dark',
                'voucher_module' => 'expense_adjustment',
                'always_card'    => false,
            ],
        ];
    }

    /**
     * Check if a table exists in the active database.
     */
    private function hasTable(string $table): bool
    {
        static $tblCache = [];
        if (!isset($tblCache[$table])) {
            $tEsc = $this->db->real_escape_string($table);
            $res  = @$this->db->query("SHOW TABLES LIKE '{$tEsc}'");
            $tblCache[$table] = ($res && $res->num_rows > 0);
        }
        return $tblCache[$table];
    }

    /**
     * Return all ERP users whose Primary Role OR Secondary Role is Land Manager (Role ID 14).
     */
    public function getLandManagerUsers(): array
    {
        $hasPriCol = $this->hasColumn('users', 'primary_role_id');
        $hasSecCol = $this->hasColumn('users', 'secondary_role_id');

        $priSelect = $hasPriCol ? "u.primary_role_id," : "NULL AS primary_role_id,";
        $secSelect = $hasSecCol ? "u.secondary_role_id," : "NULL AS secondary_role_id,";

        $conds = ["u.role_id = 14"];
        if ($hasPriCol) $conds[] = "u.primary_role_id = 14";
        if ($hasSecCol) $conds[] = "u.secondary_role_id = 14";
        $whereRole = implode(' OR ', $conds);

        $secJoin = $hasSecCol ? "LEFT JOIN roles r_sec ON r_sec.id = u.secondary_role_id" : "";
        $secName = $hasSecCol ? "r_sec.name AS secondary_role_name," : "NULL AS secondary_role_name,";

        $sql = "
            SELECT u.id,
                   u.full_name,
                   u.role_id,
                   {$priSelect}
                   {$secSelect}
                   r_main.name AS primary_role_name,
                   {$secName}
                   e.employee_id AS emp_code,
                   d.name AS department_name,
                   desig.name AS designation_name
            FROM users u
            LEFT JOIN roles r_main ON r_main.id = u.role_id
            {$secJoin}
            LEFT JOIN employees e ON e.user_id = u.id AND e.deleted_at IS NULL
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations desig ON desig.id = e.designation_id
            WHERE ({$whereRole})
            ORDER BY (CASE WHEN u.role_id = 14 THEN 0 ELSE 1 END) ASC, u.full_name ASC
        ";

        $res = $this->db->query($sql);
        if (!$res) {
            error_log('[Con_LandPurchaseReport::getLandManagerUsers] ' . $this->db->error);
            return [];
        }

        $users = [];
        while ($row = $res->fetch_assoc()) {
            $isPrimary = ((int)($row['role_id'] ?? 0) === 14) || ((int)($row['primary_role_id'] ?? 0) === 14);
            $row['is_primary_land_manager'] = $isPrimary;
            $row['land_role_badge']         = $isPrimary ? 'Primary: Land Manager' : 'Secondary: Land Manager';
            $users[(int)$row['id']]         = $row;
        }
        return $users;
    }

    /**
     *Projects referenced by cross-module requisitions of Land Manager users (for cross-module filter dropdown).
     */
    public function getCrossModuleProjectsList(): array
    {
        $lmUsers = $this->getLandManagerUsers();
        if (empty($lmUsers)) {
            return [];
        }
        $idsCsv = implode(',', array_map('intval', array_keys($lmUsers)));

        $parts = [
            "SELECT project_id FROM fund_requisitions WHERE requested_by IN ({$idsCsv}) AND project_id IS NOT NULL AND project_id > 0",
            "SELECT project_id FROM project_other_costs WHERE created_by_id IN ({$idsCsv}) AND project_id IS NOT NULL AND project_id > 0",
            "SELECT project_id FROM project_extra_assets WHERE requested_by IN ({$idsCsv}) AND project_id IS NOT NULL AND project_id > 0",
        ];
        if ($this->hasTable('cashout_requests')) {
            $parts[] = "SELECT project_id FROM cashout_requests WHERE requested_by IN ({$idsCsv}) AND project_id IS NOT NULL AND project_id > 0";
        }
        if ($this->hasTable('operational_fund_requests')) {
            $parts[] = "SELECT project_id FROM operational_fund_requests WHERE (requester_id IN ({$idsCsv}) OR created_by IN ({$idsCsv})) AND project_id IS NOT NULL AND project_id > 0";
        }
        if ($this->hasTable('expense_adjustments')) {
            $parts[] = "SELECT project_id FROM expense_adjustments WHERE user_id IN ({$idsCsv}) AND project_id IS NOT NULL AND project_id > 0";
        }

        $unionSql = implode(' UNION ', $parts);
        $sql = "
            SELECT p.id, p.name
            FROM projects p
            INNER JOIN ({$unionSql}) pids ON pids.project_id = p.id
            ORDER BY p.name ASC
        ";
        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Resolve user ID -> full_name map in one fast query for approval & payment attribution.
     */
    private function resolveUsersMap(array $userIds): array
    {
        $clean = [];
        foreach ($userIds as $uid) {
            $id = (int)$uid;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        if (empty($clean)) {
            return [];
        }
        $csv = implode(',', $clean);
        $res = $this->db->query("
            SELECT u.id, u.full_name, r.name AS role_name
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE u.id IN ({$csv})
        ");
        $map = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $map[(int)$r['id']] = $r;
            }
        }
        return $map;
    }

    /**
     * Fetch ALL cross-module requisitions submitted by Primary or Secondary Land Manager users,
     * enriched with step-by-step approval chain, exact timestamps, COA account, and journal voucher numbers.
     *
     * Note: Module summary cards are computed BEFORE applying the `xm_module` filter (or across allother filters
     * except `xm_module`) so every module card remains visible with accurate counts/amounts while clicking cards!
     */
    public function getCrossModuleDataset(array $xmFilters = []): array
    {
        $catalog = $this->getCrossModuleCatalog();
        $lmUsers = $this->getLandManagerUsers();

        $emptySummary = $this->buildEmptyCrossModuleCards($catalog);
        if (empty($lmUsers)) {
            return [
                'cards'      => $emptySummary['cards'],
                'grand'      => $emptySummary['grand'],
                'all_rows'   => [],
                'lm_users'   => [],
            ];
        }

        $lmIdsCsv = implode(',', array_map('intval', array_keys($lmUsers)));
        $rawItems = [];
        $userIdsToLookup = array_keys($lmUsers);

        // -----------------------------------------------------------------
        // 1. GENERAL & PETTY CASH FUND REQUISITIONS (fund_requisitions)
        // -----------------------------------------------------------------
        if ($this->hasTable('fund_requisitions')) {
            $hasFrPh   = $this->hasColumn('fund_requisitions', 'purchase_head_status');
            $hasFrCoa  = $this->hasColumn('fund_requisitions', 'account_id');
            $hasFrBr   = $this->hasColumn('fund_requisitions', 'office_branch_id');
            $frPhSel   = $hasFrPh ? "fr.purchase_head_status, fr.purchase_head_by, fr.purchase_head_at, fr.purchase_head_note," : "'not_required' AS purchase_head_status, NULL AS purchase_head_by, NULL AS purchase_head_at, NULL AS purchase_head_note,";
            $frCoaSel  = $hasFrCoa ? "fr.account_id, coa.account_code AS coa_code, coa.account_name AS coa_name," : "NULL AS account_id, NULL AS coa_code, NULL AS coa_name,";
            $frCoaJoin = $hasFrCoa ? "LEFT JOIN chart_of_accounts coa ON coa.id = fr.account_id" : "";
            $frBrSel   = $hasFrBr ? "ob.name AS branch_name," : "NULL AS branch_name,";
            $frBrJoin  = $hasFrBr ? "LEFT JOIN office_branches ob ON ob.id = fr.office_branch_id" : "";

            $sqlFr = "
                SELECT fr.id,
                       fr.requested_by,
                       fr.department_id,
                       d.name AS dept_name,
                       fr.project_id,
                       p.name AS project_name,
                       {$frBrSel}
                       fr.requisition_type,
                       fr.category,
                       fr.location,
                       fr.amount,
                       fr.approved_amount,
                       fr.paid_amount,
                       fr.purpose,
                       fr.receipt_path,
                       fr.payment_attachment_path,
                       fr.is_dept_approval_required,
                       fr.dept_head_status,
                       fr.dept_head_approved_by,
                       fr.dept_head_approved_at,
                       fr.dept_head_approval_note,
                       {$frPhSel}
                       fr.qc_approved_by,
                       fr.qc_approved_at,
                       fr.qc_approval_note,
                       fr.qc_approved_amount,
                       fr.approved_by,
                       fr.approved_at,
                       fr.approval_note,
                       fr.status,
                       fr.accounts_note,
                       fr.paid_by,
                       fr.paid_at,
                       fr.payment_method,
                       fr.created_at,
                       {$frCoaSel}
                       ar.op_head_status,
                       ar.op_head_by,
                       ar.op_head_at,
                       ar.op_head_note,
                       ar.accounts_head_status,
                       ar.accounts_head_by,
                       ar.accounts_head_at,
                       ar.accounts_head_note,
                       ar.qc_status AS ar_qc_status,
                       ar.qc_by AS ar_qc_by,
                       ar.qc_at AS ar_qc_at,
                       ar.qc_note AS ar_qc_note,
                       ar.rejection_reason AS ar_rejection_reason,
                       jrn.journal_number
                FROM fund_requisitions fr
                LEFT JOIN departments d ON d.id = fr.department_id
                LEFT JOIN projects p ON p.id = fr.project_id
                {$frBrJoin}
                {$frCoaJoin}
                LEFT JOIN (
                    SELECT ar1.*
                    FROM approval_requests ar1
                    INNER JOIN (
                        SELECT source_id, MAX(id) AS max_id
                        FROM approval_requests
                        WHERE source_table = 'fund_requisitions'
                        GROUP BY source_id
                    ) arm ON arm.max_id = ar1.id
                ) ar ON ar.source_id = fr.id
                LEFT JOIN (
                    SELECT source_ref_id,
                           SUBSTRING_INDEX(GROUP_CONCAT(journal_number ORDER BY id DESC SEPARATOR ', '), ', ', 1) AS journal_number
                    FROM journals
                    WHERE source_module = 'fund_requisition'
                    GROUP BY source_ref_id
                ) jrn ON jrn.source_ref_id = fr.id
                WHERE fr.requested_by IN ({$lmIdsCsv})
                ORDER BY fr.id DESC
            ";

            $resFr = $this->db->query($sqlFr);
            if ($resFr) {
                while ($r = $resFr->fetch_assoc()) {
                    foreach (['dept_head_approved_by', 'purchase_head_by', 'qc_approved_by', 'ar_qc_by', 'op_head_by', 'accounts_head_by', 'approved_by', 'paid_by'] as $uk) {
                        if (!empty($r[$uk])) $userIdsToLookup[] = (int)$r[$uk];
                    }
                    $rawItems[] = ['_mod' => 'fund_requisitions', 'raw' => $r];
                }
            }
        }

        // -----------------------------------------------------------------
        // 2. PROJECT OTHER COSTS (project_other_costs)
        // -----------------------------------------------------------------
        if ($this->hasTable('project_other_costs')) {
            $hasPocCoa  = $this->hasColumn('project_other_costs', 'account_id');
            $hasPocPh   = $this->hasColumn('project_other_costs', 'purchase_head_status');
            $hasPocOp   = $this->hasColumn('project_other_costs', 'op_head_status');
            $hasPocAh   = $this->hasColumn('project_other_costs', 'accounts_head_status');
            $hasPocDh   = $this->hasColumn('project_other_costs', 'dept_head_status');

            $pocCoaSel  = $hasPocCoa ? "poc.account_id, coa.account_code AS coa_code, coa.account_name AS coa_name," : "NULL AS account_id, NULL AS coa_code, NULL AS coa_name,";
            $pocCoaJoin = $hasPocCoa ? "LEFT JOIN chart_of_accounts coa ON coa.id = poc.account_id" : "";
            $pocPhSel   = $hasPocPh ? "poc.purchase_head_status, poc.purchase_head_by, poc.purchase_head_at, poc.purchase_head_note," : "'not_required' AS purchase_head_status, NULL AS purchase_head_by, NULL AS purchase_head_at, NULL AS purchase_head_note,";
            $pocOpSel   = $hasPocOp ? "poc.op_head_status, poc.op_head_by, poc.op_head_at, poc.op_head_note," : "'pending' AS op_head_status, NULL AS op_head_by, NULL AS op_head_at, NULL AS op_head_note,";
            $pocAhSel   = $hasPocAh ? "poc.accounts_head_status, poc.accounts_head_by, poc.accounts_head_at, poc.accounts_head_note," : "'pending' AS accounts_head_status, NULL AS accounts_head_by, NULL AS accounts_head_at, NULL AS accounts_head_note,";
            $pocDhSel   = $hasPocDh ? "poc.dept_head_status, poc.dept_head_approved_by, poc.dept_head_approved_at, poc.dept_head_approval_note," : "'not_required' AS dept_head_status, NULL AS dept_head_approved_by, NULL AS dept_head_approved_at, NULL AS dept_head_approval_note,";

            $sqlPoc = "
                SELECT poc.id,
                       poc.created_by_id AS requested_by,
                       poc.project_id,
                       p.name AS project_name,
                       poc.rcost_type,
                       poc.purpose,
                       poc.request_amount,
                       poc.approved_amount,
                       poc.payment_amount,
                       poc.status,
                       poc.created_at,
                       poc.creator_attachment,
                       poc.attachment AS payment_attachment,
                       {$pocDhSel}
                       {$pocPhSel}
                       {$pocOpSel}
                       {$pocAhSel}
                       poc.qc_audit_approved_id,
                       poc.qc_audit_approved_at,
                       poc.qc_audit_note,
                       poc.management_apporved_by_id,
                       poc.management_apporved_at,
                       poc.management_apporved_note,
                       poc.payment_by_id,
                       poc.payment_at,
                       {$pocCoaSel}
                       jrn.journal_number
                FROM project_other_costs poc
                LEFT JOIN projects p ON p.id = poc.project_id
                {$pocCoaJoin}
                LEFT JOIN (
                    SELECT source_ref_id,
                           SUBSTRING_INDEX(GROUP_CONCAT(journal_number ORDER BY id DESC SEPARATOR ', '), ', ', 1) AS journal_number
                    FROM journals
                    WHERE source_module = 'project_other_cost'
                    GROUP BY source_ref_id
                ) jrn ON jrn.source_ref_id = poc.id
                WHERE poc.created_by_id IN ({$lmIdsCsv})
                ORDER BY poc.id DESC
            ";

            $resPoc = $this->db->query($sqlPoc);
            if ($resPoc) {
                while ($r = $resPoc->fetch_assoc()) {
                    foreach (['dept_head_approved_by', 'purchase_head_by', 'op_head_by', 'accounts_head_by', 'qc_audit_approved_id', 'management_apporved_by_id', 'payment_by_id'] as $uk) {
                        if (!empty($r[$uk])) $userIdsToLookup[] = (int)$r[$uk];
                    }
                    $rawItems[] = ['_mod' => 'project_other_costs', 'raw' => $r];
                }
            }
        }

        // -----------------------------------------------------------------
        // 3. OFFICE PROCUREMENT / PROJECT EXTRA ASSETS (project_extra_assets)
        // -----------------------------------------------------------------
        if ($this->hasTable('project_extra_assets')) {
            $hasPeaCoa  = $this->hasColumn('project_extra_assets', 'account_id');
            $hasPeaBr   = $this->hasColumn('project_extra_assets', 'office_branch_id');
            $peaCoaSel  = $hasPeaCoa ? "pea.account_id, coa.account_code AS coa_code, coa.account_name AS coa_name," : "NULL AS account_id, NULL AS coa_code, NULL AS coa_name,";
            $peaCoaJoin = $hasPeaCoa ? "LEFT JOIN chart_of_accounts coa ON coa.id = pea.account_id" : "";
            $peaBrSel   = $hasPeaBr ? "ob.name AS branch_name," : "NULL AS branch_name,";
            $peaBrJoin  = $hasPeaBr ? "LEFT JOIN office_branches ob ON ob.id = pea.office_branch_id" : "";

            $sqlPea = "
                SELECT pea.*,
                       d.name AS dept_name,
                       p.name AS project_name,
                       {$peaBrSel}
                       {$peaCoaSel}
                       jrn.journal_number
                FROM project_extra_assets pea
                LEFT JOIN departments d ON d.id = pea.department_id
                LEFT JOIN projects p ON p.id = pea.project_id
                {$peaBrJoin}
                {$peaCoaJoin}
                LEFT JOIN (
                    SELECT source_ref_id,
                           SUBSTRING_INDEX(GROUP_CONCAT(journal_number ORDER BY id DESC SEPARATOR ', '), ', ', 1) AS journal_number
                    FROM journals
                    WHERE source_module IN ('asset_procurement', 'office_procurement', 'office_assets')
                    GROUP BY source_ref_id
                ) jrn ON jrn.source_ref_id = pea.id
                WHERE pea.requested_by IN ({$lmIdsCsv})
                ORDER BY pea.id DESC
            ";

            $resPea = $this->db->query($sqlPea);
            if ($resPea) {
                while ($r = $resPea->fetch_assoc()) {
                    foreach (['assigned_to', 'dept_head_by', 'it_head_by', 'purchase_head_by', 'operations_by', 'qc_audit_by', 'mgmt_by', 'paid_by'] as $uk) {
                        if (!empty($r[$uk])) $userIdsToLookup[] = (int)$r[$uk];
                    }
                    $rawItems[] = ['_mod' => 'project_extra_assets', 'raw' => $r];
                }
            }
        }

        // -----------------------------------------------------------------
        // 4. CASHOUT REQUESTS (cashout_requests — dynamic future-proof)
        // -----------------------------------------------------------------
        if ($this->hasTable('cashout_requests')) {
            $sqlCo = "
                SELECT co.*, p.name AS project_name
                FROM cashout_requests co
                LEFT JOIN projects p ON p.id = co.project_id
                WHERE co.requested_by IN ({$lmIdsCsv})
                ORDER BY co.id DESC
            ";
            $resCo = @$this->db->query($sqlCo);
            if ($resCo) {
                while ($r = $resCo->fetch_assoc()) {
                    foreach (['qc_approved_by_id', 'approved_by', 'rejected_by'] as $uk) {
                        if (!empty($r[$uk])) $userIdsToLookup[] = (int)$r[$uk];
                    }
                    $rawItems[] = ['_mod' => 'cashout_requests', 'raw' => $r];
                }
            }
        }

        // -----------------------------------------------------------------
        // 5. OPERATIONAL FUND REQUESTS (operational_fund_requests)
        // -----------------------------------------------------------------
        if ($this->hasTable('operational_fund_requests')) {
            $sqlOfr = "
                SELECT ofr.*, p.name AS project_name
                FROM operational_fund_requests ofr
                LEFT JOIN projects p ON p.id = ofr.project_id
                WHERE ofr.requester_id IN ({$lmIdsCsv}) OR ofr.created_by IN ({$lmIdsCsv})
                ORDER BY ofr.id DESC
            ";
            $resOfr = @$this->db->query($sqlOfr);
            if ($resOfr) {
                while ($r = $resOfr->fetch_assoc()) {
                    foreach (['purchase_head_by', 'approved_by', 'requester_id', 'created_by'] as $uk) {
                        if (!empty($r[$uk])) $userIdsToLookup[] = (int)$r[$uk];
                    }
                    $rawItems[] = ['_mod' => 'operational_fund_requests', 'raw' => $r];
                }
            }
        }

        // -----------------------------------------------------------------
        // 6. EXPENSE ADJUSTMENTS (expense_adjustments)
        // -----------------------------------------------------------------
        if ($this->hasTable('expense_adjustments')) {
            $sqlEa = "
                SELECT ea.*, p.name AS project_name
                FROM expense_adjustments ea
                LEFT JOIN projects p ON p.id = ea.project_id
                WHERE ea.user_id IN ({$lmIdsCsv})
                ORDER BY ea.id DESC
            ";
            $resEa = @$this->db->query($sqlEa);
            if ($resEa) {
                while ($r = $resEa->fetch_assoc()) {
                    foreach (['qc_approved_by', 'approved_by'] as $uk) {
                        if (!empty($r[$uk])) $userIdsToLookup[] = (int)$r[$uk];
                    }
                    $rawItems[] = ['_mod' => 'expense_adjustments', 'raw' => $r];
                }
            }
        }

        $usersMap = $this->resolveUsersMap($userIdsToLookup);

        // Normalize every record into a uniform cross-module schema
        $normalizedAll = [];
        foreach ($rawItems as $entry) {
            $norm = $this->normalizeCrossModuleRow($entry['_mod'], $entry['raw'], $catalog, $lmUsers, $usersMap);
            if ($norm !== null) {
                $normalizedAll[] = $norm;
            }
        }

        // Sort newest requisition timestamp first (with tie-breaker by record ID DESC)
        usort($normalizedAll, static function (array $a, array $b): int {
            $ta = strtotime((string)($a['created_at'] ?? '')) ?: 0;
            $tb = strtotime((string)($b['created_at'] ?? '')) ?: 0;
            if ($tb !== $ta) {
                return $tb <=> $ta;
            }
            return ((int)$b['record_id']) <=> ((int)$a['record_id']);
        });

        // Step A: Apply NON-module filters (requester, project, status, date range, search)
        // so module cards update dynamically with user/date/status filters while keeping all module cards visible!
        $preModuleFiltered = [];
        foreach ($normalizedAll as $row) {
            if ($this->matchesCrossModuleFilters($row, $xmFilters, false)) {
                $preModuleFiltered[] = $row;
            }
        }

        $cardAgg = $this->aggregateCrossModuleCards($preModuleFiltered, $catalog);

        // Step B: Apply selected module filter (xm_module) for the final table rows
        $finalRows = [];
        foreach ($preModuleFiltered as $row) {
            if ($this->matchesCrossModuleFilters($row, $xmFilters, true)) {
                $finalRows[] = $row;
            }
        }

        return [
            'cards'    => $cardAgg['cards'],
            'grand'    => $cardAgg['grand'],
            'all_rows' => $finalRows,
            'lm_users' => array_values($lmUsers),
        ];
    }

    /**
     * Initialize empty card & grand structures.
     */
    private function buildEmptyCrossModuleCards(array $catalog): array
    {
        $makeBucket = static function (array $meta = []): array {
            return array_merge($meta, [
                'total_count'             => 0,
                'active_count'            => 0,
                'paid_count'              => 0,
                'approved_unpaid_count'   => 0,
                'pending_count'           => 0,
                'rejected_count'          => 0,
                'gross_requested_amount'  => 0.0,
                'active_requested_amount' => 0.0,
                'approved_unpaid_amount'  => 0.0,
                'pending_amount'          => 0.0,
                'rejected_amount'         => 0.0,
                'paid_amount'             => 0.0,
            ]);
        };

        $cards = [];
        foreach ($catalog as $k => $meta) {
            if (!empty($meta['always_card'])) {
                $cards[$k] = $makeBucket($meta);
            }
        }

        return [
            'cards' => $cards,
            'grand' => $makeBucket([
                'key'        => '',
                'name'       => 'All Other Modules Combined',
                'short_name' => 'All Modules',
            ]),
        ];
    }

    /**
     * Aggregate clean, reconciled financial totals per module card and across all modules.
     */
    private function aggregateCrossModuleCards(array $rows, array $catalog): array
    {
        $base  = $this->buildEmptyCrossModuleCards($catalog);
        $cards = $base['cards'];
        $grand = $base['grand'];

        foreach ($rows as $r) {
            $mKey = $r['module_key'];
            if (!isset($cards[$mKey]) && isset($catalog[$mKey])) {
                $cards[$mKey] = array_merge($catalog[$mKey], [
                    'total_count'             => 0,
                    'active_count'            => 0,
                    'paid_count'              => 0,
                    'approved_unpaid_count'   => 0,
                    'pending_count'           => 0,
                    'rejected_count'          => 0,
                    'gross_requested_amount'  => 0.0,
                    'active_requested_amount' => 0.0,
                    'approved_unpaid_amount'  => 0.0,
                    'pending_amount'          => 0.0,
                    'rejected_amount'         => 0.0,
                    'paid_amount'             => 0.0,
                ]);
            }

            $reqAmt  = (float)$r['requested_amount'];
            $appAmt  = (float)$r['approved_amount'];
            $paidAmt = (float)$r['paid_amount'];
            $nStatus = $r['norm_status'];

            foreach (['grand', 'card'] as $target) {
                $b = ($target === 'grand') ? $grand : $cards[$mKey];

                $b['total_count']++;
                $b['gross_requested_amount'] += $reqAmt;

                if ($nStatus === 'rejected') {
                    $b['rejected_count']++;
                    $b['rejected_amount'] += $reqAmt;
                } else {
                    $b['active_count']++;
                    $b['active_requested_amount'] += $reqAmt;

                    if ($nStatus === 'paid' || $nStatus === 'partially_paid') {
                        $b['paid_count']++;
                        $b['paid_amount'] += $paidAmt;
                        // If partially paid and remaining approved balance is still open
                        $remAfterPartial = ($nStatus === 'partially_paid' && $appAmt > $paidAmt) ? ($appAmt - $paidAmt) : 0.0;
                        if ($remAfterPartial > 0) {
                            $b['approved_unpaid_amount'] += $remAfterPartial;
                        }
                    } elseif ($nStatus === 'approved_unpaid') {
                        $b['approved_unpaid_count']++;
                        $b['approved_unpaid_amount'] += ($appAmt > 0 ? $appAmt : $reqAmt);
                    } else {
                        $b['pending_count']++;
                        $b['pending_amount'] += $reqAmt;
                    }
                }

                if ($target === 'grand') {
                    $grand = $b;
                } else {
                    $cards[$mKey] = $b;
                }
            }
        }

        return [
            'cards' => $cards,
            'grand' => $grand,
        ];
    }

    /**
     * Filter predicate for normalized cross-module rows.
     */
    private function matchesCrossModuleFilters(array $row, array $xmFilters, bool $checkModule): bool
    {
        if ($checkModule && !empty($xmFilters['xm_module'])) {
            if ($row['module_key'] !== $xmFilters['xm_module']) {
                return false;
            }
        }

        if (!empty($xmFilters['xm_user_id'])) {
            if ((int)$row['requester_id'] !== (int)$xmFilters['xm_user_id']) {
                return false;
            }
        }

        if (!empty($xmFilters['xm_project_id'])) {
            if ($xmFilters['xm_project_id'] === 'none') {
                if (!empty($row['project_id'])) {
                    return false;
                }
            } elseif ((int)$row['project_id'] !== (int)$xmFilters['xm_project_id']) {
                return false;
            }
        }

        if (!empty($xmFilters['xm_status'])) {
            $st = $xmFilters['xm_status'];
            if ($st === 'paid') {
                if (!in_array($row['norm_status'], ['paid', 'partially_paid'], true)) return false;
            } elseif ($st === 'partially_paid') {
                if ($row['norm_status'] !== 'partially_paid') return false;
            } elseif ($st === 'approved_unpaid') {
                if ($row['norm_status'] !== 'approved_unpaid') return false;
            } elseif ($st === 'pending') {
                if ($row['norm_status'] !== 'pending') return false;
            } elseif ($st === 'rejected') {
                if ($row['norm_status'] !== 'rejected') return false;
            }
        }

        $dateBasis = $xmFilters['xm_date_type'] ?? 'req_date';
        $targetDt  = ($dateBasis === 'paid_date') ? ($row['paid_at'] ?? '') : ($row['created_at'] ?? '');
        $targetDay = (!empty($targetDt) && strpos($targetDt, '0000-00-00') === false) ? substr($targetDt, 0, 10) : '';

        if (!empty($xmFilters['xm_start_date'])) {
            if ($targetDay === '' || $targetDay < $xmFilters['xm_start_date']) {
                return false;
            }
        }
        if (!empty($xmFilters['xm_end_date'])) {
            if ($targetDay === '' || $targetDay > $xmFilters['xm_end_date']) {
                return false;
            }
        }

        if (!empty($xmFilters['xm_search'])) {
            $needle = mb_strtolower(trim((string)$xmFilters['xm_search']));
            $haystack = mb_strtolower(implode(' | ', [
                $row['ref_code'] ?? '',
                (string)($row['record_id'] ?? ''),
                $row['module_name'] ?? '',
                $row['requester_name'] ?? '',
                $row['requester_emp_code'] ?? '',
                $row['project_name'] ?? '',
                $row['dept_name'] ?? '',
                $row['branch_name'] ?? '',
                $row['category_label'] ?? '',
                $row['purpose'] ?? '',
                $row['status_label'] ?? '',
                $row['paid_by_name'] ?? '',
                $row['payment_method'] ?? '',
                $row['journal_number'] ?? '',
                $row['coa_code'] ?? '',
                $row['coa_name'] ?? '',
            ]));
            if (mb_strpos($haystack, $needle) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Normalize a raw module record into a uniform structure with complete approval chain & disbursement details.
     */
    private function normalizeCrossModuleRow(
        string $modKey,
        array $r,
        array $catalog,
        array $lmUsers,
        array $usersMap
    ): ?array {
        if (!isset($catalog[$modKey])) {
            return null;
        }
        $meta = $catalog[$modKey];

        $uName = static function ($uid) use ($usersMap): ?string {
            $id = (int)($uid ?? 0);
            return ($id > 0 && isset($usersMap[$id])) ? $usersMap[$id]['full_name'] : null;
        };
        $cleanDt = static function ($dt): ?string {
            $s = trim((string)($dt ?? ''));
            if ($s === '' || strpos($s, '0000-00-00') !== false) {
                return null;
            }
            return $s;
        };

        $recId         = (int)($r['id'] ?? 0);
        $requesterId   = (int)($r['requested_by'] ?? ($r['requester_id'] ?? ($r['user_id'] ?? ($r['created_by'] ?? 0))));
        $lmProfile     = $lmUsers[$requesterId] ?? null;
        $requesterName = $lmProfile['full_name'] ?? ($uName($requesterId) ?? 'Unknown User');

        $norm = [
            'uid_key'                  => $modKey . ':' . $recId,
            'module_key'               => $modKey,
            'module_name'              => $meta['name'],
            'module_short_name'        => $meta['short_name'],
            'module_icon'              => $meta['icon'],
            'module_color'             => $meta['color'],
            'voucher_module'           => $meta['voucher_module'],
            'record_id'                => $recId,
            'ref_code'                 => $meta['prefix'] . $recId,
            'requester_id'             => $requesterId,
            'requester_name'           => $requesterName,
            'requester_emp_code'       => $lmProfile['emp_code'] ?? null,
            'requester_designation'    => $lmProfile['designation_name'] ?? null,
            'requester_dept'           => $lmProfile['department_name'] ?? null,
            'requester_primary_role'   => $lmProfile['primary_role_name'] ?? null,
            'requester_secondary_role' => $lmProfile['secondary_role_name'] ?? null,
            'is_primary_land_manager'  => !empty($lmProfile['is_primary_land_manager']),
            'land_role_badge'          => $lmProfile['land_role_badge'] ?? 'Land Manager',
            'project_id'               => !empty($r['project_id']) ? (int)$r['project_id'] : null,
            'project_name'             => !empty($r['project_name']) ? trim((string)$r['project_name']) : null,
            'dept_name'                => !empty($r['dept_name']) ? trim((string)$r['dept_name']) : ($lmProfile['department_name'] ?? null),
            'branch_name'              => !empty($r['branch_name']) ? trim((string)$r['branch_name']) : null,
            'category_label'           => '',
            'purpose'                  => '',
            'extra_note'               => null,
            'created_at'               => $cleanDt($r['created_at'] ?? null),
            'requested_amount'         => 0.0,
            'approved_amount'          => 0.0,
            'paid_amount'              => 0.0,
            'raw_status'               => '',
            'norm_status'              => 'pending',
            'status_label'             => 'Pending',
            'status_badge'             => 'warning',
            'is_paid'                  => false,
            'paid_by_name'             => null,
            'paid_at'                  => null,
            'payment_method'           => null,
            'coa_code'                 => $r['coa_code'] ?? null,
            'coa_name'                 => $r['coa_name'] ?? null,
            'journal_number'           => $r['journal_number'] ?? null,
            'payment_note'             => null,
            'req_attachment'           => null,
            'payment_attachment'       => null,
            'approval_stages'          => [],
        ];

        // -----------------------------------------------------------------
        // Module-specific field mapping, exact amounts & approval stages
        // -----------------------------------------------------------------
        if ($modKey === 'fund_requisitions') {
            $rawSt  = strtolower(trim((string)($r['status'] ?? 'pending')));
            $reqAmt = (float)($r['amount'] ?? 0);
            $rType  = ucfirst(strtolower(trim((string)($r['requisition_type'] ?? 'general'))));
            $cat    = trim((string)($r['category'] ?? 'Other Expense'));

            $norm['category_label']     = ($cat !== '' ? $cat : 'General') . ' (' . $rType . ')';
            $norm['purpose']            = trim((string)($r['purpose'] ?? ''));
            $norm['requested_amount']   = $reqAmt;
            $norm['raw_status']         = $rawSt;
            $norm['req_attachment']     = $r['receipt_path'] ?? null;
            $norm['payment_attachment'] = $r['payment_attachment_path'] ?? null;
            $norm['payment_method']     = !empty($r['payment_method']) ? $r['payment_method'] : null;
            $norm['payment_note']       = $r['accounts_note'] ?? null;
            $norm['paid_by_name']       = $uName($r['paid_by'] ?? null);
            $norm['paid_at']            = $cleanDt($r['paid_at'] ?? null);

            if (!empty($r['location']) && empty($norm['branch_name'])) {
                $norm['branch_name'] = trim((string)$r['location']);
            }

            if ($rawSt === 'paid') {
                $paidVal = (float)($r['paid_amount'] ?? 0);
                $appVal  = (float)($r['approved_amount'] ?? 0);
                $effPaid = $paidVal > 0 ? $paidVal : ($appVal > 0 ? $appVal : $reqAmt);
                $norm['approved_amount'] = $appVal > 0 ? $appVal : $effPaid;
                $norm['paid_amount']     = $effPaid;
                $norm['norm_status']     = 'paid';
                $norm['status_label']    = 'Disbursed & Paid';
                $norm['status_badge']    = 'success';
                $norm['is_paid']         = true;
            } elseif ($rawSt === 'partially_paid') {
                $paidVal = (float)($r['paid_amount'] ?? 0);
                $appVal  = (float)($r['approved_amount'] ?? 0);
                $norm['approved_amount'] = $appVal > 0 ? $appVal : $reqAmt;
                $norm['paid_amount']     = $paidVal;
                $norm['norm_status']     = 'partially_paid';
                $norm['status_label']    = 'Partially Paid';
                $norm['status_badge']    = 'info';
                $norm['is_paid']         = true;
            } elseif ($rawSt === 'approved') {
                $appVal = (float)($r['approved_amount'] ?? 0);
                $norm['approved_amount'] = $appVal > 0 ? $appVal : $reqAmt;
                $norm['norm_status']     = 'approved_unpaid';
                $norm['status_label']    = 'Approved (Awaiting Payout)';
                $norm['status_badge']    = 'primary';
            } elseif ($rawSt === 'rejected') {
                $norm['norm_status']  = 'rejected';
                $norm['status_label'] = 'Rejected';
                $norm['status_badge'] = 'danger';
            } elseif ($rawSt === 'pending_qc') {
                $norm['norm_status']  = 'pending';
                $norm['status_label'] = 'Pending QC Audit';
                $norm['status_badge'] = 'warning';
            } else {
                $norm['norm_status']  = 'pending';
                $norm['status_label'] = 'Pending Approval';
                $norm['status_badge'] = 'warning';
            }

            // Build Approval Chain Stages
            $stages = [];
            $dhReq  = (int)($r['is_dept_approval_required'] ?? 0) === 1;
            $dhSt   = strtolower(trim((string)($r['dept_head_status'] ?? '')));
            if ($dhReq || !empty($r['dept_head_approved_by']) || in_array($dhSt, ['approved', 'rejected'], true)) {
                $stages[] = [
                    'stage'  => 'Dept Head',
                    'status' => $dhSt !== '' ? $dhSt : 'pending',
                    'by'     => $uName($r['dept_head_approved_by'] ?? null),
                    'at'     => $cleanDt($r['dept_head_approved_at'] ?? null),
                    'note'   => $r['dept_head_approval_note'] ?? null,
                ];
            }

            $phSt = strtolower(trim((string)($r['purchase_head_status'] ?? 'not_required')));
            if ($phSt !== 'not_required' && $phSt !== '') {
                $stages[] = [
                    'stage'  => 'Purchase Head',
                    'status' => $phSt,
                    'by'     => $uName($r['purchase_head_by'] ?? null),
                    'at'     => $cleanDt($r['purchase_head_at'] ?? null),
                    'note'   => $r['purchase_head_note'] ?? null,
                ];
            }

            $qcUid = !empty($r['qc_approved_by']) ? $r['qc_approved_by'] : ($r['ar_qc_by'] ?? null);
            $qcAt  = $cleanDt($r['qc_approved_at'] ?? ($r['ar_qc_at'] ?? null));
            $qcNt  = $r['qc_approval_note'] ?: ($r['ar_qc_note'] ?? null);
            $arQc  = strtolower(trim((string)($r['ar_qc_status'] ?? '')));
            $qcSt  = $qcUid ? ($arQc === 'rejected' ? 'rejected' : 'approved') : ($arQc !== '' ? $arQc : (in_array($rawSt, ['approved', 'paid', 'partially_paid'], true) ? 'bypassed' : 'pending'));
            $stages[] = [
                'stage'  => 'QC Audit',
                'status' => $qcSt,
                'by'     => $uName($qcUid),
                'at'     => $qcAt,
                'note'   => $qcNt,
            ];

            if (!empty($r['op_head_by']) || in_array(strtolower((string)($r['op_head_status'] ?? '')), ['approved', 'rejected'], true)) {
                $stages[] = [
                    'stage'  => 'Operation Head',
                    'status' => strtolower((string)$r['op_head_status']),
                    'by'     => $uName($r['op_head_by'] ?? null),
                    'at'     => $cleanDt($r['op_head_at'] ?? null),
                    'note'   => $r['op_head_note'] ?? null,
                ];
            }
            if (!empty($r['accounts_head_by']) || in_array(strtolower((string)($r['accounts_head_status'] ?? '')), ['approved', 'rejected'], true)) {
                $stages[] = [
                    'stage'  => 'Accounts Head',
                    'status' => strtolower((string)$r['accounts_head_status']),
                    'by'     => $uName($r['accounts_head_by'] ?? null),
                    'at'     => $cleanDt($r['accounts_head_at'] ?? null),
                    'note'   => $r['accounts_head_note'] ?? null,
                ];
            }

            $mgSt = in_array($rawSt, ['approved', 'paid', 'partially_paid'], true)
                ? 'approved'
                : ($rawSt === 'rejected' && !empty($r['approved_by']) ? 'rejected' : ($rawSt === 'rejected' ? 'rejected' : 'pending'));
            $stages[] = [
                'stage'  => 'Management',
                'status' => $mgSt,
                'by'     => $uName($r['approved_by'] ?? null),
                'at'     => $cleanDt($r['approved_at'] ?? null),
                'note'   => $r['approval_note'] ?: ($r['ar_rejection_reason'] ?? null),
            ];

            $norm['approval_stages'] = $stages;

        } elseif ($modKey === 'project_other_costs') {
            $rawSt  = strtolower(trim((string)($r['status'] ?? 'pending')));
            $reqAmt = (float)($r['request_amount'] ?? 0);
            $cType  = ucwords(str_replace('_', ' ', trim((string)($r['rcost_type'] ?? 'others'))));

            $norm['category_label']     = $cType;
            $norm['purpose']            = trim((string)($r['purpose'] ?? ''));
            $norm['requested_amount']   = $reqAmt;
            $norm['raw_status']         = $rawSt;
            $norm['req_attachment']     = $r['creator_attachment'] ?? null;
            $norm['payment_attachment'] = $r['payment_attachment'] ?? null;
            $norm['paid_by_name']       = $uName($r['payment_by_id'] ?? null);
            $norm['paid_at']            = $cleanDt($r['payment_at'] ?? null);
            $norm['payment_method']     = !empty($r['coa_name']) ? $r['coa_name'] : ($rawSt === 'paid' ? 'Accounts Ledger' : null);

            if ($rawSt === 'paid') {
                $payVal  = (float)($r['payment_amount'] ?? 0);
                $appVal  = (float)($r['approved_amount'] ?? 0);
                $effPaid = $payVal > 0 ? $payVal : ($appVal > 0 ? $appVal : $reqAmt);
                $norm['approved_amount'] = $appVal > 0 ? $appVal : $effPaid;
                $norm['paid_amount']     = $effPaid;
                $norm['norm_status']     = 'paid';
                $norm['status_label']    = 'Disbursed & Paid';
                $norm['status_badge']    = 'success';
                $norm['is_paid']         = true;
            } elseif (in_array($rawSt, ['management_approved', 'approved'], true)) {
                $appVal = (float)($r['approved_amount'] ?? 0);
                $norm['approved_amount'] = $appVal > 0 ? $appVal : $reqAmt;
                $norm['norm_status']     = 'approved_unpaid';
                $norm['status_label']    = 'Mgmt Approved (Unpaid)';
                $norm['status_badge']    = 'primary';
            } elseif ($rawSt === 'qc_approved') {
                $appVal = (float)($r['approved_amount'] ?? 0);
                $norm['approved_amount'] = $appVal > 0 ? $appVal : $reqAmt;
                $norm['norm_status']     = 'pending';
                $norm['status_label']    = 'QC Approved (Pending Mgmt)';
                $norm['status_badge']    = 'info';
            } elseif ($rawSt === 'rejected') {
                $norm['norm_status']  = 'rejected';
                $norm['status_label'] = 'Rejected';
                $norm['status_badge'] = 'danger';
            } else {
                $norm['norm_status']  = 'pending';
                $norm['status_label'] = 'Pending Approval';
                $norm['status_badge'] = 'warning';
            }

            $stages = [];
            $dhSt = strtolower(trim((string)($r['dept_head_status'] ?? 'not_required')));
            if ($dhSt !== 'not_required' && ($dhSt !== '' && (!empty($r['dept_head_approved_by']) || $dhSt !== 'pending'))) {
                $stages[] = [
                    'stage'  => 'Dept Head',
                    'status' => $dhSt,
                    'by'     => $uName($r['dept_head_approved_by'] ?? null),
                    'at'     => $cleanDt($r['dept_head_approved_at'] ?? null),
                    'note'   => $r['dept_head_approval_note'] ?? null,
                ];
            }
            $phSt = strtolower(trim((string)($r['purchase_head_status'] ?? 'not_required')));
            if ($phSt !== 'not_required' && $phSt !== '') {
                $stages[] = [
                    'stage'  => 'Purchase Head',
                    'status' => $phSt,
                    'by'     => $uName($r['purchase_head_by'] ?? null),
                    'at'     => $cleanDt($r['purchase_head_at'] ?? null),
                    'note'   => $r['purchase_head_note'] ?? null,
                ];
            }
            if (!empty($r['op_head_by']) || in_array(strtolower((string)($r['op_head_status'] ?? '')), ['approved', 'rejected'], true)) {
                $stages[] = [
                    'stage'  => 'Operation Head',
                    'status' => strtolower((string)$r['op_head_status']),
                    'by'     => $uName($r['op_head_by'] ?? null),
                    'at'     => $cleanDt($r['op_head_at'] ?? null),
                    'note'   => $r['op_head_note'] ?? null,
                ];
            }

            $qcBy = !empty($r['qc_audit_approved_id']) ? (int)$r['qc_audit_approved_id'] : 0;
            $qcSt = $qcBy > 0 ? ($rawSt === 'rejected' && empty($r['management_apporved_by_id']) ? 'rejected' : 'approved') : (in_array($rawSt, ['qc_approved', 'management_approved', 'approved', 'paid'], true) ? 'approved' : 'pending');
            $stages[] = [
                'stage'  => 'QC Audit',
                'status' => $qcSt,
                'by'     => $uName($qcBy),
                'at'     => $cleanDt($r['qc_audit_approved_at'] ?? null),
                'note'   => $r['qc_audit_note'] ?? null,
            ];

            if (!empty($r['accounts_head_by']) || in_array(strtolower((string)($r['accounts_head_status'] ?? '')), ['approved', 'rejected'], true)) {
                $stages[] = [
                    'stage'  => 'Accounts Head',
                    'status' => strtolower((string)$r['accounts_head_status']),
                    'by'     => $uName($r['accounts_head_by'] ?? null),
                    'at'     => $cleanDt($r['accounts_head_at'] ?? null),
                    'note'   => $r['accounts_head_note'] ?? null,
                ];
            }

            $mgBy = !empty($r['management_apporved_by_id']) ? (int)$r['management_apporved_by_id'] : 0;
            $mgSt = in_array($rawSt, ['management_approved', 'approved', 'paid'], true) ? 'approved' : ($rawSt === 'rejected' && $mgBy > 0 ? 'rejected' : 'pending');
            $stages[] = [
                'stage'  => 'Management',
                'status' => $mgSt,
                'by'     => $uName($mgBy),
                'at'     => $cleanDt($r['management_apporved_at'] ?? null),
                'note'   => $r['management_apporved_note'] ?? null,
            ];

            $norm['approval_stages'] = $stages;

        } elseif ($modKey === 'project_extra_assets') {
            $overallSt = strtolower(trim((string)($r['overall_status'] ?? 'pending')));
            $paySt     = strtolower(trim((string)($r['payment_status'] ?? 'unpaid')));
            $reqAmt    = (float)($r['total_price'] ?? 0);
            $itemName  = trim((string)($r['item_name'] ?? ''));
            if ($itemName === '0') $itemName = '';
            $qty       = (int)($r['quantity'] ?? 1);
            $rType     = trim((string)($r['request_type'] ?? 'Purchase'));

            $norm['category_label']     = $rType . ($itemName !== '' ? ' — ' . $itemName : '') . ' (Qty: ' . $qty . ')';
            $norm['purpose']            = trim((string)($r['justification'] ?? ''));
            $norm['requested_amount']   = $reqAmt;
            $norm['raw_status']         = $overallSt;
            $norm['req_attachment']     = $r['attachment'] ?? null;
            $norm['payment_attachment'] = $r['payment_attachment'] ?? null;
            $norm['paid_by_name']       = $uName($r['paid_by'] ?? null);
            $norm['paid_at']            = $cleanDt($r['paid_at'] ?? null);
            $norm['payment_method']     = !empty($r['payment_method']) ? $r['payment_method'] : null;
            $norm['payment_note']       = $r['purchase_note'] ?? null;

            if (empty($norm['branch_name']) && !empty($r['asset_location'])) {
                $norm['branch_name'] = trim((string)$r['asset_location']);
            }
            if (!empty($r['assigned_to'])) {
                $assName = $uName($r['assigned_to']);
                if ($assName) {
                    $norm['extra_note'] = 'Assigned To: ' . $assName;
                }
            }
            if ($reqAmt <= 0 && $overallSt !== 'rejected') {
                $norm['extra_note'] = trim(($norm['extra_note'] ? $norm['extra_note'] . ' | ' : '') . 'Vendor Price Quote Pending');
            }

            $isPaid = ($paySt === 'paid' || $overallSt === 'paid');
            $isRej  = ($overallSt === 'rejected'
                || strtolower((string)($r['dept_head_status'] ?? '')) === 'rejected'
                || strtolower((string)($r['purchase_head_status'] ?? '')) === 'rejected'
                || strtolower((string)($r['qc_audit_status'] ?? '')) === 'rejected'
                || strtolower((string)($r['operations_status'] ?? '')) === 'rejected'
                || strtolower((string)($r['mgmt_status'] ?? '')) === 'rejected');

            if ($isPaid) {
                $paidVal = (float)($r['paid_amount'] ?? 0);
                $effPaid = $paidVal > 0 ? $paidVal : $reqAmt;
                $norm['approved_amount'] = $effPaid;
                $norm['paid_amount']     = $effPaid;
                $norm['norm_status']     = 'paid';
                $norm['status_label']    = 'Disbursed & Paid';
                $norm['status_badge']    = 'success';
                $norm['is_paid']         = true;
            } elseif ($isRej) {
                $norm['norm_status']  = 'rejected';
                $norm['status_label'] = 'Rejected';
                $norm['status_badge'] = 'danger';
            } elseif (strtolower((string)($r['mgmt_status'] ?? '')) === 'approved') {
                $norm['approved_amount'] = $reqAmt;
                $norm['norm_status']     = 'approved_unpaid';
                $norm['status_label']    = 'Approved (Awaiting Payout)';
                $norm['status_badge']    = 'primary';
            } else {
                $norm['norm_status']  = 'pending';
                $norm['status_label'] = 'In Review / Pending';
                $norm['status_badge'] = 'warning';
            }

            $stages = [
                [
                    'stage'  => 'Dept Head',
                    'status' => strtolower((string)($r['dept_head_status'] ?? 'pending')),
                    'by'     => $uName($r['dept_head_by'] ?? null),
                    'at'     => $cleanDt($r['dept_head_at'] ?? null),
                    'note'   => $r['dept_head_note'] ?? null,
                ],
            ];
            $itSt = strtolower((string)($r['it_head_status'] ?? 'not_required'));
            if ($itSt !== 'not_required' && $itSt !== '') {
                $stages[] = [
                    'stage'  => 'IT Head',
                    'status' => $itSt,
                    'by'     => $uName($r['it_head_by'] ?? null),
                    'at'     => $cleanDt($r['it_head_at'] ?? null),
                    'note'   => $r['it_head_note'] ?? null,
                ];
            }
            $stages[] = [
                'stage'  => 'Purchase Head',
                'status' => strtolower((string)($r['purchase_head_status'] ?? 'pending')),
                'by'     => $uName($r['purchase_head_by'] ?? null),
                'at'     => $cleanDt($r['purchase_head_at'] ?? null),
                'note'   => $r['purchase_head_note'] ?? null,
            ];
            $stages[] = [
                'stage'  => 'Operations',
                'status' => strtolower((string)($r['operations_status'] ?? 'pending')),
                'by'     => $uName($r['operations_by'] ?? null),
                'at'     => $cleanDt($r['operations_at'] ?? null),
                'note'   => $r['operations_note'] ?? null,
            ];
            $stages[] = [
                'stage'  => 'QC Audit',
                'status' => strtolower((string)($r['qc_audit_status'] ?? 'pending')),
                'by'     => $uName($r['qc_audit_by'] ?? null),
                'at'     => $cleanDt($r['qc_audit_at'] ?? null),
                'note'   => $r['qc_audit_note'] ?? null,
            ];
            $stages[] = [
                'stage'  => 'Management',
                'status' => strtolower((string)($r['mgmt_status'] ?? 'pending')),
                'by'     => $uName($r['mgmt_by'] ?? null),
                'at'     => $cleanDt($r['mgmt_at'] ?? null),
                'note'   => $r['mgmt_note'] ?? null,
            ];

            $norm['approval_stages'] = $stages;

        } else {
            // Generic handler for future modules (cashout_requests, operational_fund_requests, expense_adjustments)
            $rawSt  = strtolower(trim((string)($r['status'] ?? 'pending')));
            $reqAmt = (float)($r['amount'] ?? 0);
            $appVal = (float)($r['approved_amount'] ?? 0);
            $dueVal = (float)($r['due_amount'] ?? 0);

            $norm['category_label']   = $meta['short_name'];
            $norm['purpose']          = trim((string)($r['purpose'] ?? ($r['description'] ?? ($r['title'] ?? ''))));
            $norm['requested_amount'] = $reqAmt;
            $norm['raw_status']       = $rawSt;
            $norm['payment_method']   = $r['payment_method'] ?? null;

            if (in_array($rawSt, ['paid', 'disbursed', 'completed', 'settled'], true)) {
                $effPaid = ($appVal > 0 ? max(0, $appVal - $dueVal) : $reqAmt);
                $norm['approved_amount'] = $appVal > 0 ? $appVal : $reqAmt;
                $norm['paid_amount']     = $effPaid > 0 ? $effPaid : $reqAmt;
                $norm['norm_status']     = 'paid';
                $norm['status_label']    = 'Disbursed & Paid';
                $norm['status_badge']    = 'success';
                $norm['is_paid']         = true;
                $norm['paid_at']         = $cleanDt($r['updated_at'] ?? null);
            } elseif ($rawSt === 'rejected') {
                $norm['norm_status']  = 'rejected';
                $norm['status_label'] = 'Rejected';
                $norm['status_badge'] = 'danger';
            } elseif ($rawSt === 'approved') {
                $norm['approved_amount'] = $appVal > 0 ? $appVal : $reqAmt;
                $norm['norm_status']     = 'approved_unpaid';
                $norm['status_label']    = 'Approved (Unpaid)';
                $norm['status_badge']    = 'primary';
            } else {
                $norm['norm_status']  = 'pending';
                $norm['status_label'] = ucfirst(str_replace('_', ' ', $rawSt));
                $norm['status_badge'] = 'warning';
            }

            $norm['approval_stages'] = [
                [
                    'stage'  => 'Management',
                    'status' => in_array($rawSt, ['approved', 'paid', 'disbursed', 'completed', 'settled'], true) ? 'approved' : ($rawSt === 'rejected' ? 'rejected' : 'pending'),
                    'by'     => $uName($r['approved_by'] ?? null),
                    'at'     => $cleanDt($r['approved_at'] ?? null),
                    'note'   => $r['approval_note'] ?? ($r['management_note'] ?? null),
                ],
            ];
        }

        return $norm;
    }

    /**
     * Fetch a single cross-module requisition record by module key & ID for the 360° Timeline Modal.
     */
    public function getCrossModuleRecordDetail(string $moduleKey, int $recordId): ?array
    {
        if ($recordId <= 0) {
            return null;
        }
        $dataset = $this->getCrossModuleDataset(['xm_module' => $moduleKey]);
        foreach ($dataset['all_rows'] as $row) {
            if ((int)$row['record_id'] === $recordId && $row['module_key'] === $moduleKey) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Catalog for Combined All-History View (Land Requisition + All Other Expense Modules).
     */
    public function getCombinedModuleCatalog(): array
    {
        $landMeta = [
            'land_fund_requisitions' => [
                'key'            => 'land_fund_requisitions',
                'name'           => 'Land Acquisition / Requisition',
                'short_name'     => 'Land Requisition',
                'prefix'         => 'LFR-',
                'icon'           => 'fa-map-location-dot',
                'color'          => 'success',
                'voucher_module' => 'land_requisition',
                'always_card'    => true,
            ],
        ];
        return array_merge($landMeta, $this->getCrossModuleCatalog());
    }

    /**
     * Combined Unified All-History Dataset:
     * Merges ALL Land Acquisition Payment/Requisition History (land_fund_requisitions)
     * AND ALL Other Expense Module Requisitions by Land Manager (Primary & Secondary Role 14)
     * into ONE single chronological master register for unified viewing, filtering, printing & Excel export.
     */
    public function getCombinedAllHistoryDataset(array $cbFilters = []): array
    {
        $catalog  = $this->getCombinedModuleCatalog();
        $lmUsers  = $this->getLandManagerUsers();

        // 1. Get all other expense module rows (unfiltered first so we can apply unified cbFilters cleanly)
        $xmBase   = $this->getCrossModuleDataset([]);
        $combined = $xmBase['all_rows'];

        // 2. Get all Land Acquisition / Fund Requisition rows and normalize to the exact same schema
        $landRows = $this->getReport([], null, 0);
        foreach ($landRows as $lr) {
            if (empty($lr['req_id'])) {
                continue;
            }

            $reqId      = (int)$lr['req_id'];
            $reqById    = (int)($lr['requested_by'] ?? 0);
            $lmProfile  = $lmUsers[$reqById] ?? null;
            $isCsv      = !empty($lr['is_csv_backlog']);
            $reqAmt     = (float)($lr['requested_amount'] ?? 0);
            $isPaid     = !empty($lr['is_req_paid']);
            $mgSt       = trim((string)($lr['mgmt_status'] ?? 'Pending'));
            $acSt       = trim((string)($lr['accounts_status'] ?? 'Pending'));
            $isRejected = ($mgSt === 'Rejected' || $acSt === 'Rejected');

            if ($isRejected) {
                $normSt = 'rejected';
            } elseif ($isPaid) {
                $normSt = 'paid';
            } elseif ($mgSt === 'Approved') {
                $normSt = 'approved_unpaid';
            } else {
                $normSt = 'pending';
            }

            $chain  = $lr['approval_chain'] ?? [];
            $stages = [];
            if ($isCsv) {
                $stages[] = [
                    'stage'  => 'Backlog CSV',
                    'status' => 'approved',
                    'by'     => 'Historical Pre-ERP',
                    'at'     => null,
                    'note'   => 'CSV Uploaded Backlog Record',
                ];
            } else {
                foreach (['purchase_head', 'op_head', 'accounts_head', 'management'] as $sk) {
                    if (!empty($chain[$sk])) {
                        $stages[] = $chain[$sk];
                    }
                }
            }

            $purposeParts = [];
            $ownerStr = trim((string)($lr['land_owner_name'] ?? ''));
            if ($ownerStr !== '') {
                $purposeParts[] = 'Landowner: ' . preg_replace('/\s+/', ' ', $ownerStr);
            }
            $areaVal = (float)($lr['total_area'] ?? 0);
            if ($areaVal > 0) {
                $purposeParts[] = number_format($areaVal, 2) . ' ' . ucfirst((string)($lr['area_unit'] ?? 'decimal'));
            }
            $reqPurp = preg_replace('/\s+/', ' ', trim((string)($lr['req_purpose'] ?? '')));
            if ($reqPurp !== '') {
                $purposeParts[] = $reqPurp;
            }
            $deedExtra = [];
            if (!empty($lr['purchase_exec_label'])) {
                $deedExtra[] = $lr['purchase_exec_label'];
            }
            if (!empty($lr['registration_no'])) {
                $deedExtra[] = 'Deed: ' . preg_replace('/\s+/', ' ', trim((string)$lr['registration_no']));
            }

            $catLabel = ($lr['requisition_type'] ?? 'Land')
                . (!empty($lr['cost_purpose']) ? ' [' . $lr['cost_purpose'] . ']' : '')
                . ($isCsv ? ' · CSV Backlog' : ' · Live ERP');

            $paidAtRaw = (string)($lr['accounts_paid_at'] ?? '');
            $paidAt    = ($paidAtRaw !== '' && strpos($paidAtRaw, '0000-00-00') === false) ? $paidAtRaw : null;

            $combined[] = [
                'uid_key'                  => 'land_fund_requisitions:' . $reqId,
                'module_key'               => 'land_fund_requisitions',
                'module_name'              => 'Land Acquisition / Requisition',
                'module_short_name'        => 'Land Requisition',
                'module_icon'              => 'fa-map-location-dot',
                'module_color'             => 'success',
                'voucher_module'           => 'land_requisition',
                'record_id'                => $reqId,
                'la_id'                    => (int)($lr['la_id'] ?? 0),
                'ref_code'                 => 'LFR-' . $reqId,
                'is_csv_backlog'           => $isCsv,
                'requester_id'             => $reqById,
                'requester_name'           => $lr['requester_name'] ?: ($lmProfile['full_name'] ?? 'Land Dept'),
                'requester_emp_code'       => $lmProfile['emp_code'] ?? null,
                'requester_designation'    => $lmProfile['designation_name'] ?? null,
                'requester_dept'           => $lmProfile['department_name'] ?? 'Legal & Land',
                'requester_primary_role'   => $lmProfile['primary_role_name'] ?? ($lr['requester_role'] ?? 'Land Manager'),
                'requester_secondary_role' => $lmProfile['secondary_role_name'] ?? null,
                'is_primary_land_manager'  => $lmProfile ? !empty($lmProfile['is_primary_land_manager']) : true,
                'land_role_badge'          => $lmProfile['land_role_badge'] ?? 'Primary: Land Manager',
                'project_id'               => !empty($lr['project_id']) ? (int)$lr['project_id'] : null,
                'project_name'             => $lr['effective_project_name'] ?? 'Tentative Land Deal',
                'dept_name'                => 'Legal & Land',
                'branch_name'              => !empty($lr['location']) ? trim((string)$lr['location']) : null,
                'category_label'           => $catLabel,
                'purpose'                  => implode(' | ', $purposeParts),
                'extra_note'               => !empty($deedExtra) ? implode(' · ', $deedExtra) : null,
                'created_at'               => $lr['req_created_at'] ?? ($lr['deal_created_at'] ?? null),
                'requested_amount'         => $reqAmt,
                'approved_amount'          => ($isPaid || $mgSt === 'Approved') ? $reqAmt : 0.0,
                'paid_amount'              => $isPaid ? $reqAmt : 0.0,
                'raw_status'               => strtolower($acSt),
                'norm_status'              => $normSt,
                'status_label'             => $lr['workflow_stage_label'] ?? 'Pending',
                'status_badge'             => $lr['workflow_stage_badge'] ?? 'warning',
                'is_paid'                  => $isPaid,
                'paid_by_name'             => $isPaid ? ($isCsv ? 'Backlog CSV Record' : ($lr['paid_by_name'] ?: 'Accounts')) : null,
                'paid_at'                  => $paidAt,
                'payment_method'           => !empty($lr['payment_method']) ? $lr['payment_method'] : null,
                'transaction_no'           => !empty($lr['transaction_no']) ? $lr['transaction_no'] : null,
                'coa_code'                 => $lr['coa_code'] ?? null,
                'coa_name'                 => $lr['coa_name'] ?? null,
                'journal_number'           => $lr['journal_number'] ?? null,
                'payment_note'             => $lr['accounts_note'] ?? null,
                'req_attachment'           => $lr['req_attachment_path'] ?? null,
                'payment_attachment'       => $lr['payment_receipt_path'] ?? null,
                'approval_stages'          => $stages,
            ];
        }

        // Sort newest date/time first
        usort($combined, static function (array $a, array $b): int {
            $ta = strtotime((string)($a['created_at'] ?? '')) ?: 0;
            $tb = strtotime((string)($b['created_at'] ?? '')) ?: 0;
            if ($tb !== $ta) {
                return $tb <=> $ta;
            }
            return ((int)$b['record_id']) <=> ((int)$a['record_id']);
        });

        // Map cbFilters -> xmFilters format for shared filter matcher
        $mappedFilters = [
            'xm_module'     => $cbFilters['cb_module'] ?? '',
            'xm_user_id'    => $cbFilters['cb_user_id'] ?? '',
            'xm_project_id' => $cbFilters['cb_project_id'] ?? '',
            'xm_status'     => $cbFilters['cb_status'] ?? '',
            'xm_date_type'  => $cbFilters['cb_date_type'] ?? 'req_date',
            'xm_start_date' => $cbFilters['cb_start_date'] ?? '',
            'xm_end_date'   => $cbFilters['cb_end_date'] ?? '',
            'xm_search'     => $cbFilters['cb_search'] ?? '',
        ];

        $preModRows = [];
        foreach ($combined as $row) {
            if ($this->matchesCrossModuleFilters($row, $mappedFilters, false)) {
                $preModRows[] = $row;
            }
        }

        $agg = $this->aggregateCrossModuleCards($preModRows, $catalog);

        $finalRows = [];
        foreach ($preModRows as $row) {
            $modFilter = $mappedFilters['xm_module'];
            if ($modFilter === 'all_other') {
                if ($row['module_key'] === 'land_fund_requisitions') {
                    continue;
                }
            } elseif ($modFilter !== '' && $row['module_key'] !== $modFilter) {
                continue;
            }
            $finalRows[] = $row;
        }

        return [
            'catalog'  => $catalog,
            'cards'    => $agg['cards'],
            'grand'    => $agg['grand'],
            'all_rows' => $finalRows,
            'lm_users' => array_values($lmUsers),
        ];
    }
}
