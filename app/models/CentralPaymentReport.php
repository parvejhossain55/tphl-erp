<?php
/**
 * CentralPaymentReport Model
 *
 * Unified all-module disbursement report across TPHL-ERP (1 row per payment made):
 *  1. Vendor Payment (Approved POs via con_financial_transactions) -> PO # & PO Amount
 *  2. Office Procurement (project_extra_assets + office_procurement_orders) -> OPO # (or N/A) & OPO/Request Amount
 *  3. Contractor Bills (con_financial_transactions) -> N/A PO & Request/Bill Amount
 *  4. SE Labor Bills (con_labor_payment_logs) -> N/A PO & Request Amount
 *  5. Project Other Costs (project_other_costs) -> N/A PO & Request Amount
 *  6. Fund Requisitions (fund_requisitions) -> N/A PO & Request Amount
 *  7. Land Fund Requisitions (land_fund_requisitions) -> N/A PO & Request Amount
 *  8. Cashout Requests (cashout_payments) -> N/A PO & Request Amount
 *  9. Client Refunds (client_refund_requests) -> N/A PO & Request Amount
 * 10. Operational Funds (con_financial_transactions) -> N/A PO & Request Amount
 * 11. Advance Salaries (advance_salaries) -> N/A PO & Request Amount
 * 12. Salary / Payslips (payslips) -> N/A PO & Net Salary Amount
 * 13. Sales Incentives (project_incentive_payments) -> N/A PO & Claim Amount
 *
 * Rules:
 * - Only completed/disbursed payments (paid_amount > 0) are included.
 * - Missing PO/OPO displays 'N/A'; missing Project displays 'N/A'.
 * - Default date filter is Payment Date; multi-payment docs produce 1 row per payment.
 * - Summary PO/Request Amount and Remaining Due deduplicate by unique source document to avoid double-counting.
 */
class CentralPaymentReport extends Model
{
    private $tableExistsCache = [];

    public function __construct($db = null)
    {
        parent::__construct($db);
        $this->db = $db ?? ($GLOBALS['db'] ?? null);
        $this->ensurePermissionExists();
    }

    /**
     * Ensure "Central Payment Report" permission exists in permissions table.
     */
    public function ensurePermissionExists(): void
    {
        static $checked = false;
        if ($checked || !$this->db) {
            return;
        }
        $checked = true;

        try {
            $chk = @$this->db->query("SELECT id FROM permissions WHERE LOWER(TRIM(name)) = LOWER('Central Payment Report') LIMIT 1");
            if ($chk && $chk->num_rows === 0) {
                @$this->db->query("INSERT INTO permissions (name, status, created_at) VALUES ('Central Payment Report', 1, NOW())");
            }
        } catch (\Throwable $e) {
            error_log('[CentralPaymentReport::ensurePermissionExists] ' . $e->getMessage());
        }
    }

    /**
     * Safely check whether a table exists in the current database.
     */
    private function tableExists(string $tableName): bool
    {
        if (!isset($this->tableExistsCache[$tableName])) {
            $esc = $this->db->real_escape_string($tableName);
            $res = @$this->db->query("SHOW TABLES LIKE '{$esc}'");
            $this->tableExistsCache[$tableName] = ($res && $res->num_rows > 0);
        }
        return $this->tableExistsCache[$tableName];
    }

    /**
     * Ordered catalog of all supported payment modules.
     */
    public function getModulesList(): array
    {
        return [
            'vendor_payment'        => ['label' => 'Vendor Payment (PO)',       'short' => 'Vendor Payment',       'badge' => 'primary'],
            'office_procurement'    => ['label' => 'Office Procurement (OPO)',  'short' => 'Office Procurement',   'badge' => 'info'],
            'contractor_bill'       => ['label' => 'Contractor Bill',           'short' => 'Contractor Bill',      'badge' => 'warning'],
            'labor_requisition'     => ['label' => 'SE Labor Bill',             'short' => 'SE Labor Bill',        'badge' => 'secondary'],
            'project_other_cost'    => ['label' => 'Project Other Cost',        'short' => 'Project Other Cost',   'badge' => 'dark'],
            'fund_requisition'      => ['label' => 'Fund Requisition',          'short' => 'Fund Requisition',     'badge' => 'success'],
            'land_fund_requisition' => ['label' => 'Land Fund Requisition',     'short' => 'Land Fund',            'badge' => 'primary'],
            'cashout_request'       => ['label' => 'Cashout Request',           'short' => 'Cashout Request',      'badge' => 'danger'],
            'operational_fund'      => ['label' => 'Operational Fund',          'short' => 'Operational Fund',     'badge' => 'info'],
            'sales_incentive'       => ['label' => 'Sales Incentive',           'short' => 'Sales Incentive',      'badge' => 'success'],
        ];
    }

    /**
     * Normalize selected payment modules from either `modules` (array/CSV) or legacy `module` (string/CSV).
     * Returns an array of valid module keys; empty array means "All Modules".
     */
    public function normalizeSelectedModules(array $filters = []): array
    {
        $validKeys = array_keys($this->getModulesList());
        $rawList   = [];

        if (isset($filters['modules'])) {
            if (is_array($filters['modules'])) {
                $rawList = $filters['modules'];
            } elseif (is_string($filters['modules']) && trim($filters['modules']) !== '') {
                $rawList = explode(',', $filters['modules']);
            }
        }

        if (empty($rawList) && isset($filters['module'])) {
            if (is_array($filters['module'])) {
                $rawList = $filters['module'];
            } elseif (is_string($filters['module']) && trim($filters['module']) !== '') {
                $rawList = explode(',', $filters['module']);
            }
        }

        $selected = [];
        foreach ($rawList as $item) {
            $k = trim((string)$item);
            if ($k !== '' && in_array($k, $validKeys, true) && !in_array($k, $selected, true)) {
                $selected[] = $k;
            }
        }

        return $selected;
    }

    /**
     * Fetch and normalize all paid rows matching filters across selected (or all) payment modules.
     */
    public function getAllFilteredRows(array $filters = []): array
    {
        $selectedModules = $this->normalizeSelectedModules($filters);
        $includeModule   = function (string $key) use ($selectedModules): bool {
            return empty($selectedModules) || in_array($key, $selectedModules, true);
        };
        $projectFilter = trim($filters['project_id'] ?? '');
        $vendorId      = (!empty($filters['vendor_id']) && is_numeric($filters['vendor_id'])) ? (int)$filters['vendor_id'] : 0;
        $dateType      = trim($filters['date_type'] ?? 'payment_date');
        $startDate     = trim($filters['start_date'] ?? '');
        $endDate       = trim($filters['end_date'] ?? '');
        $payStatusFlt  = trim($filters['payment_status'] ?? '');
        $searchKw      = trim($filters['search'] ?? '');

        $rows = [];

        $runQuery = function (string $sql): array {
            $res = @$this->db->query($sql);
            return ($res instanceof \mysqli_result) ? $res->fetch_all(MYSQLI_ASSOC) : [];
        };

        $escapeDate = function (string $d): string {
            return $this->db->real_escape_string($d);
        };

        $buildDateCond = function (string $payCol, string $reqCol) use ($dateType, $startDate, $endDate, $escapeDate): string {
            $col = ($dateType === 'request_date') ? $reqCol : $payCol;
            $conds = [];
            if ($startDate !== '') {
                $conds[] = "DATE({$col}) >= '" . $escapeDate($startDate) . "'";
            }
            if ($endDate !== '') {
                $conds[] = "DATE({$col}) <= '" . $escapeDate($endDate) . "'";
            }
            return empty($conds) ? '' : (' AND ' . implode(' AND ', $conds));
        };

        $buildProjectCond = function (?string $projExpr) use ($projectFilter): string {
            if ($projectFilter === '') return '';
            if ($projectFilter === 'none') {
                return $projExpr === null ? '' : " AND ({$projExpr} IS NULL OR {$projExpr} = 0)";
            }
            if (is_numeric($projectFilter)) {
                $pid = (int)$projectFilter;
                return $projExpr === null ? ' AND 1=0' : " AND {$projExpr} = {$pid}";
            }
            return '';
        };

        // ---------------------------------------------------------------------
        // 1. VENDOR PAYMENT (Approved POs — identical logic to Purchase to Payment Report)
        // ---------------------------------------------------------------------
        if ($includeModule('vendor_payment') && $this->tableExists('con_financial_transactions')) {
            $dateCond = $buildDateCond('cft.transaction_date', 'COALESCE(po.order_date, DATE(po.created_at), DATE(pr.created_at))');
            $projCond = $buildProjectCond('COALESCE(pr.project_id, vpr.project_id, cft.project_id)');
            $vndCond  = $vendorId > 0 ? " AND (vpr.vendor_id = {$vendorId} OR po.vendor_id = {$vendorId})" : '';

            $sql = "
                SELECT
                    cft.id AS sort_id,
                    'vendor_payment' AS module_key,
                    'Vendor Payment' AS module_label,
                    CONCAT('vendor_payment:PO-', po.id) AS source_doc_key,
                    COALESCE(pr.project_id, vpr.project_id, cft.project_id) AS project_id,
                    COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                    IF(pr.id IS NOT NULL, CONCAT('PR-', pr.id), CONCAT('VPR-', vpr.id)) AS request_ref,
                    IF(pr.id IS NOT NULL, CONCAT('con-purchase-request/', pr.id), CONCAT('con-vendor-payment-show/', vpr.id)) AS request_url,
                    COALESCE(NULLIF(TRIM(pr_u.full_name), ''), NULLIF(TRIM(vpr_u.full_name), ''), 'N/A') AS requested_by_name,
                    DATE(COALESCE(pr.created_at, vpr.created_at)) AS request_date,
                    CONCAT('PO-', po.id) AS po_number,
                    CONCAT('con-purchase-order/', po.id) AS po_url,
                    COALESCE(po.order_date, DATE(po.created_at)) AS po_date,
                    po.status AS po_status,
                    COALESCE(NULLIF(TRIM(paid_v.company_name), ''), NULLIF(TRIM(paid_v.name), ''), NULLIF(TRIM(po_v.company_name), ''), NULLIF(TRIM(po_v.name), ''), 'N/A') AS payee_name,
                    IF(
                        NULLIF(TRIM(COALESCE(NULLIF(TRIM(po_v.company_name), ''), po_v.name)), '') IS NOT NULL
                        AND LOWER(TRIM(COALESCE(NULLIF(TRIM(paid_v.company_name), ''), paid_v.name, ''))) != LOWER(TRIM(COALESCE(NULLIF(TRIM(po_v.company_name), ''), po_v.name, ''))),
                        CONCAT('PO Vendor: ', COALESCE(NULLIF(TRIM(po_v.company_name), ''), po_v.name)),
                        ''
                    ) AS payee_sub_note,
                    COALESCE(po_items.po_amount, 0) AS po_or_request_amount,
                    'PO Amount' AS amount_type_label,
                    cft.amount_paid AS paid_amount,
                    COALESCE(po_paid.po_total_paid, cft.amount_paid) AS doc_total_paid,
                    DATE(cft.transaction_date) AS payment_date,
                    COALESCE(NULLIF(TRIM(cft.payment_method), ''), 'Cash') AS payment_method
                FROM con_financial_transactions cft
                INNER JOIN vendor_payment_requests vpr
                    ON vpr.id = cft.ref_id
                   AND vpr.status != 'Rejected'
                INNER JOIN purchase_orders po
                    ON po.id = vpr.purchase_order_id
                   AND po.status IN ('Approved', 'Partially Received', 'Fully Received')
                LEFT JOIN purchase_requests pr ON pr.id = po.request_id
                LEFT JOIN users pr_u ON pr_u.id = pr.created_by
                LEFT JOIN users vpr_u ON vpr_u.id = vpr.created_by
                LEFT JOIN (
                    SELECT purchase_order_id, COALESCE(SUM(quantity * unit_price), 0) AS po_amount
                    FROM purchase_order_items
                    GROUP BY purchase_order_id
                ) po_items ON po_items.purchase_order_id = po.id
                LEFT JOIN (
                    SELECT v2.purchase_order_id, COALESCE(SUM(cft2.amount_paid), 0) AS po_total_paid
                    FROM vendor_payment_requests v2
                    INNER JOIN con_financial_transactions cft2
                        ON cft2.ref_type = 'vendor_payment'
                       AND cft2.ref_id = v2.id
                    WHERE v2.status != 'Rejected' AND cft2.amount_paid > 0
                    GROUP BY v2.purchase_order_id
                ) po_paid ON po_paid.purchase_order_id = po.id
                LEFT JOIN projects p ON p.id = COALESCE(pr.project_id, vpr.project_id, cft.project_id)
                LEFT JOIN vendors paid_v ON paid_v.id = vpr.vendor_id
                LEFT JOIN vendors po_v ON po_v.id = po.vendor_id
                WHERE cft.ref_type = 'vendor_payment'
                  AND cft.amount_paid > 0
                  {$dateCond}
                  {$projCond}
                  {$vndCond}
            ";
            $rows = array_merge($rows, $runQuery($sql));
        }

        // ---------------------------------------------------------------------
        // 2. OFFICE PROCUREMENT (project_extra_assets + office_procurement_orders -> OPO)
        // ---------------------------------------------------------------------
        if ($includeModule('office_procurement') && $this->tableExists('project_extra_assets')) {
            $hasOpoTable = $this->tableExists('office_procurement_orders');
            $opoJoin = $hasOpoTable
                ? "LEFT JOIN office_procurement_orders opo ON opo.id = pea.opo_id"
                : "";
            $opoNumExpr   = $hasOpoTable
                ? "COALESCE(NULLIF(TRIM(opo.opo_number), ''), IF(pea.opo_id IS NOT NULL AND pea.opo_id > 0, CONCAT('OPO-', pea.opo_id), 'N/A'))"
                : "IF(pea.opo_id IS NOT NULL AND pea.opo_id > 0, CONCAT('OPO-', pea.opo_id), 'N/A')";
            $opoDateExpr  = $hasOpoTable ? "COALESCE(opo.order_date, DATE(opo.created_at), pea.purchase_date)" : "pea.purchase_date";
            $opoStatExpr  = $hasOpoTable ? "opo.status" : "NULL";
            $opoAmtExpr   = $hasOpoTable ? "COALESCE(NULLIF(opo.total_amount, 0), pea.total_price, 0)" : "COALESCE(pea.total_price, 0)";
            $amtLabelExpr = $hasOpoTable
                ? "IF(pea.opo_id IS NOT NULL AND pea.opo_id > 0, 'OPO Amount', 'Request Amt')"
                : "IF(pea.opo_id IS NOT NULL AND pea.opo_id > 0, 'OPO Amount', 'Request Amt')";
            $vndJoinExpr  = $hasOpoTable ? "COALESCE(opo.vendor_id, pea.vendor_id)" : "pea.vendor_id";

            $dateCond = $buildDateCond('COALESCE(pea.paid_at, pea.updated_at)', "COALESCE({$opoDateExpr}, DATE(pea.created_at))");
            $projCond = $buildProjectCond('pea.project_id');
            $vndCond  = $vendorId > 0 ? " AND {$vndJoinExpr} = {$vendorId}" : '';

            $sql = "
                SELECT
                    pea.id AS sort_id,
                    'office_procurement' AS module_key,
                    'Office Procurement' AS module_label,
                    CONCAT('office_procurement:PEA-', pea.id) AS source_doc_key,
                    pea.project_id,
                    COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                    CONCAT('OFR-ASSET-', pea.id) AS request_ref,
                    'asset-extra-purchases' AS request_url,
                    COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                    DATE(pea.created_at) AS request_date,
                    {$opoNumExpr} AS po_number,
                    'asset-extra-purchases' AS po_url,
                    {$opoDateExpr} AS po_date,
                    {$opoStatExpr} AS po_status,
                    COALESCE(NULLIF(TRIM(v.company_name), ''), NULLIF(TRIM(v.name), ''), NULLIF(TRIM(pea.vendor_name), ''), NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS payee_name,
                    IF(NULLIF(TRIM(pea.item_name), '') IS NOT NULL AND TRIM(pea.item_name) != '0', CONCAT('Item: ', TRIM(pea.item_name)), '') AS payee_sub_note,
                    {$opoAmtExpr} AS po_or_request_amount,
                    {$amtLabelExpr} AS amount_type_label,
                    COALESCE(NULLIF(pea.paid_amount, 0), pea.total_price, 0) AS paid_amount,
                    COALESCE(NULLIF(pea.paid_amount, 0), pea.total_price, 0) AS doc_total_paid,
                    DATE(COALESCE(pea.paid_at, pea.updated_at)) AS payment_date,
                    COALESCE(NULLIF(TRIM(pea.payment_method), ''), 'Cash') AS payment_method
                FROM project_extra_assets pea
                {$opoJoin}
                LEFT JOIN projects p ON p.id = pea.project_id
                LEFT JOIN vendors v ON v.id = {$vndJoinExpr}
                LEFT JOIN users u_req ON u_req.id = pea.requested_by
                WHERE (pea.payment_status = 'paid' OR pea.overall_status = 'paid' OR pea.paid_amount > 0)
                  AND pea.overall_status != 'rejected'
                  AND COALESCE(NULLIF(pea.paid_amount, 0), pea.total_price, 0) > 0
                  {$dateCond}
                  {$projCond}
                  {$vndCond}
            ";
            $rows = array_merge($rows, $runQuery($sql));
        }

        // Non-vendor modules skip cleanly if user specifically filtered by a Vendor ID
        if ($vendorId === 0) {
            // -----------------------------------------------------------------
            // 3. CONTRACTOR BILLS (per payment in con_financial_transactions)
            // -----------------------------------------------------------------
            if ($includeModule('contractor_bill') && $this->tableExists('contractor_bill_requests') && $this->tableExists('con_financial_transactions')) {
                $dateCond = $buildDateCond('cft.transaction_date', 'COALESCE(cbr.bill_date, DATE(cbr.created_at))');
                $projCond = $buildProjectCond('COALESCE(cbr.project_id, cft.project_id)');

                $sql = "
                    SELECT
                        cft.id AS sort_id,
                        'contractor_bill' AS module_key,
                        'Contractor Bill' AS module_label,
                        CONCAT('contractor_bill:CBR-', cbr.id) AS source_doc_key,
                        COALESCE(cbr.project_id, cft.project_id) AS project_id,
                        COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                        CONCAT('CBR-', cbr.id) AS request_ref,
                        CONCAT('con-contractor-bill/', cbr.id) AS request_url,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                        COALESCE(cbr.bill_date, DATE(cbr.created_at)) AS request_date,
                        'N/A' AS po_number,
                        NULL AS po_url,
                        NULL AS po_date,
                        NULL AS po_status,
                        COALESCE(NULLIF(TRIM(con.name), ''), 'N/A') AS payee_name,
                        IF(cbr.work_order_id IS NOT NULL AND cbr.work_order_id > 0, CONCAT('WO-', cbr.work_order_id), COALESCE(cbr.bill_type, '')) AS payee_sub_note,
                        COALESCE(NULLIF(cbr.approved_amount, 0), cbr.bill_amount, 0) AS po_or_request_amount,
                        'Bill Amount' AS amount_type_label,
                        cft.amount_paid AS paid_amount,
                        COALESCE(cbr_paid.total_paid, cft.amount_paid) AS doc_total_paid,
                        DATE(cft.transaction_date) AS payment_date,
                        COALESCE(NULLIF(TRIM(cft.payment_method), ''), 'Cash') AS payment_method
                    FROM con_financial_transactions cft
                    INNER JOIN contractor_bill_requests cbr
                        ON cbr.id = cft.ref_id
                       AND cbr.status != 'rejected'
                    LEFT JOIN (
                        SELECT ref_id, COALESCE(SUM(amount_paid), 0) AS total_paid
                        FROM con_financial_transactions
                        WHERE ref_type = 'contractor_bill' AND amount_paid > 0
                        GROUP BY ref_id
                    ) cbr_paid ON cbr_paid.ref_id = cbr.id
                    LEFT JOIN projects p ON p.id = COALESCE(cbr.project_id, cft.project_id)
                    LEFT JOIN contractors con ON con.id = cbr.operator_id
                    LEFT JOIN users u_req ON u_req.id = cbr.created_by
                    WHERE cft.ref_type = 'contractor_bill'
                      AND cft.amount_paid > 0
                      {$dateCond}
                      {$projCond}
                ";
                $rows = array_merge($rows, $runQuery($sql));
            }

            // -----------------------------------------------------------------
            // 4. SE LABOR BILLS (per payment in con_labor_payment_logs)
            // -----------------------------------------------------------------
            if ($includeModule('labor_requisition') && $this->tableExists('con_labor_requisitions') && $this->tableExists('con_labor_payment_logs')) {
                $dateCond = $buildDateCond('COALESCE(cpl.payment_date, cpl.created_at)', 'COALESCE(clr.requisition_date, DATE(clr.created_at))');
                $projCond = $buildProjectCond('clr.project_id');

                $sql = "
                    SELECT
                        cpl.id AS sort_id,
                        'labor_requisition' AS module_key,
                        'SE Labor Bill' AS module_label,
                        CONCAT('labor_requisition:LBR-', clr.id) AS source_doc_key,
                        clr.project_id,
                        COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                        COALESCE(NULLIF(TRIM(clr.requisition_no), ''), CONCAT('LBR-', clr.id)) AS request_ref,
                        'con-labor-requisitions' AS request_url,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                        COALESCE(clr.requisition_date, DATE(clr.created_at)) AS request_date,
                        'N/A' AS po_number,
                        NULL AS po_url,
                        NULL AS po_date,
                        NULL AS po_status,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'Site Labor') AS payee_name,
                        CONCAT(COALESCE(clr.labor_type, 'Labor'), ' (', COALESCE(clr.labor_count, 0), ' workers)') AS payee_sub_note,
                        COALESCE(clr.total_amount, 0) AS po_or_request_amount,
                        'Request Amt' AS amount_type_label,
                        cpl.amount AS paid_amount,
                        COALESCE(clr_paid.total_paid, cpl.amount) AS doc_total_paid,
                        DATE(COALESCE(cpl.payment_date, cpl.created_at)) AS payment_date,
                        COALESCE(NULLIF(TRIM(cpl.payment_method), ''), 'Cash') AS payment_method
                    FROM con_labor_payment_logs cpl
                    INNER JOIN con_labor_requisitions clr ON clr.id = cpl.requisition_id
                    LEFT JOIN (
                        SELECT requisition_id, COALESCE(SUM(amount), 0) AS total_paid
                        FROM con_labor_payment_logs
                        WHERE amount > 0
                        GROUP BY requisition_id
                    ) clr_paid ON clr_paid.requisition_id = clr.id
                    LEFT JOIN projects p ON p.id = clr.project_id
                    LEFT JOIN users u_req ON u_req.id = clr.requested_by
                    WHERE cpl.amount > 0
                      {$dateCond}
                      {$projCond}
                ";
                $rows = array_merge($rows, $runQuery($sql));
            }

            // -----------------------------------------------------------------
            // 5. PROJECT OTHER COSTS
            // -----------------------------------------------------------------
            if ($includeModule('project_other_cost') && $this->tableExists('project_other_costs')) {
                $dateCond = $buildDateCond('COALESCE(poc.payment_at, poc.updated_at)', 'DATE(poc.created_at)');
                $projCond = $buildProjectCond('poc.project_id');

                $sql = "
                    SELECT
                        poc.id AS sort_id,
                        'project_other_cost' AS module_key,
                        'Project Other Cost' AS module_label,
                        CONCAT('project_other_cost:POC-', poc.id) AS source_doc_key,
                        poc.project_id,
                        COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                        CONCAT('POC-', poc.id) AS request_ref,
                        'project-other-costs' AS request_url,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                        DATE(poc.created_at) AS request_date,
                        'N/A' AS po_number,
                        NULL AS po_url,
                        NULL AS po_date,
                        NULL AS po_status,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS payee_name,
                        COALESCE(NULLIF(TRIM(poc.rcost_type), ''), '') AS payee_sub_note,
                        COALESCE(poc.request_amount, 0) AS po_or_request_amount,
                        'Request Amt' AS amount_type_label,
                        COALESCE(NULLIF(poc.payment_amount, 0), NULLIF(poc.approved_amount, 0), poc.request_amount, 0) AS paid_amount,
                        COALESCE(NULLIF(poc.payment_amount, 0), NULLIF(poc.approved_amount, 0), poc.request_amount, 0) AS doc_total_paid,
                        DATE(COALESCE(poc.payment_at, poc.updated_at)) AS payment_date,
                        'Cash' AS payment_method
                    FROM project_other_costs poc
                    LEFT JOIN projects p ON p.id = poc.project_id
                    LEFT JOIN users u_req ON u_req.id = poc.created_by_id
                    WHERE poc.status = 'paid'
                      AND COALESCE(NULLIF(poc.payment_amount, 0), NULLIF(poc.approved_amount, 0), poc.request_amount, 0) > 0
                      {$dateCond}
                      {$projCond}
                ";
                $rows = array_merge($rows, $runQuery($sql));
            }

            // -----------------------------------------------------------------
            // 6. FUND REQUISITIONS
            // -----------------------------------------------------------------
            if ($includeModule('fund_requisition') && $this->tableExists('fund_requisitions')) {
                $dateCond = $buildDateCond('COALESCE(fr.paid_at, fr.updated_at)', 'DATE(fr.created_at)');
                $projCond = $buildProjectCond('fr.project_id');

                $sql = "
                    SELECT
                        fr.id AS sort_id,
                        'fund_requisition' AS module_key,
                        'Fund Requisition' AS module_label,
                        CONCAT('fund_requisition:FR-', fr.id) AS source_doc_key,
                        fr.project_id,
                        COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                        CONCAT('FR-', fr.id) AS request_ref,
                        CONCAT('fund-requisition/', fr.id) AS request_url,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                        DATE(fr.created_at) AS request_date,
                        'N/A' AS po_number,
                        NULL AS po_url,
                        NULL AS po_date,
                        NULL AS po_status,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS payee_name,
                        COALESCE(NULLIF(TRIM(fr.category), ''), NULLIF(TRIM(fr.requisition_type), ''), '') AS payee_sub_note,
                        COALESCE(fr.amount, 0) AS po_or_request_amount,
                        'Request Amt' AS amount_type_label,
                        COALESCE(NULLIF(fr.paid_amount, 0), fr.amount, 0) AS paid_amount,
                        COALESCE(NULLIF(fr.paid_amount, 0), fr.amount, 0) AS doc_total_paid,
                        DATE(COALESCE(fr.paid_at, fr.updated_at)) AS payment_date,
                        COALESCE(NULLIF(TRIM(fr.payment_method), ''), 'Cash') AS payment_method
                    FROM fund_requisitions fr
                    LEFT JOIN projects p ON p.id = fr.project_id
                    LEFT JOIN users u_req ON u_req.id = fr.requested_by
                    WHERE fr.status IN ('paid', 'partially_paid')
                      AND COALESCE(NULLIF(fr.paid_amount, 0), fr.amount, 0) > 0
                      {$dateCond}
                      {$projCond}
                ";
                $rows = array_merge($rows, $runQuery($sql));
            }

            // -----------------------------------------------------------------
            // 7. LAND FUND REQUISITIONS
            // -----------------------------------------------------------------
            if ($includeModule('land_fund_requisition') && $this->tableExists('land_fund_requisitions')) {
                $dateCond = $buildDateCond('COALESCE(lfr.accounts_paid_at, lfr.updated_at)', 'DATE(lfr.created_at)');
                $projCond = $buildProjectCond('la.project_id');

                $sql = "
                    SELECT
                        lfr.id AS sort_id,
                        'land_fund_requisition' AS module_key,
                        'Land Fund Requisition' AS module_label,
                        CONCAT('land_fund_requisition:LFR-', lfr.id) AS source_doc_key,
                        la.project_id,
                        COALESCE(NULLIF(TRIM(p.name), ''), NULLIF(TRIM(la.land_project_name), ''), 'N/A') AS project_name,
                        CONCAT('LFR-', lfr.id) AS request_ref,
                        'con-land-requisitions' AS request_url,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                        DATE(lfr.created_at) AS request_date,
                        'N/A' AS po_number,
                        NULL AS po_url,
                        NULL AS po_date,
                        NULL AS po_status,
                        COALESCE(NULLIF(TRIM(la.land_receiver_name), ''), NULLIF(TRIM(la.land_owner_name), ''), NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS payee_name,
                        COALESCE(NULLIF(TRIM(lfr.requisition_type), ''), '') AS payee_sub_note,
                        COALESCE(lfr.requested_amount, 0) AS po_or_request_amount,
                        'Request Amt' AS amount_type_label,
                        COALESCE(lfr.requested_amount, 0) AS paid_amount,
                        COALESCE(lfr.requested_amount, 0) AS doc_total_paid,
                        DATE(COALESCE(lfr.accounts_paid_at, lfr.updated_at)) AS payment_date,
                        COALESCE(NULLIF(TRIM(lfr.payment_method), ''), 'Bank Transfer') AS payment_method
                    FROM land_fund_requisitions lfr
                    LEFT JOIN land_acquisitions la ON la.id = lfr.land_acquisition_id
                    LEFT JOIN projects p ON p.id = la.project_id
                    LEFT JOIN users u_req ON u_req.id = lfr.requested_by
                    WHERE lfr.accounts_status = 'Paid'
                      AND COALESCE(lfr.requested_amount, 0) > 0
                      {$dateCond}
                      {$projCond}
                ";
                $rows = array_merge($rows, $runQuery($sql));
            }

            // -----------------------------------------------------------------
            // 8. CASHOUT REQUESTS (per payment in cashout_payments)
            // -----------------------------------------------------------------
            if ($includeModule('cashout_request') && $this->tableExists('cashout_payments')) {
                $dateCond = $buildDateCond('COALESCE(cp.payment_date, cp.created_at)', 'DATE(COALESCE(cr.created_at, cp.created_at))');
                $projCond = $buildProjectCond('cr.project_id');

                $sql = "
                    SELECT
                        cp.id AS sort_id,
                        'cashout_request' AS module_key,
                        'Cashout Request' AS module_label,
                        CONCAT('cashout_request:CO-', COALESCE(cr.id, cp.id)) AS source_doc_key,
                        cr.project_id,
                        COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                        CONCAT('CO-', COALESCE(cr.id, cp.id)) AS request_ref,
                        'cashout-requests' AS request_url,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                        DATE(COALESCE(cr.created_at, cp.created_at)) AS request_date,
                        'N/A' AS po_number,
                        NULL AS po_url,
                        NULL AS po_date,
                        NULL AS po_status,
                        COALESCE(NULLIF(TRIM(cp.purpose_paid_to), ''), NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS payee_name,
                        COALESCE(NULLIF(TRIM(cp.office), ''), '') AS payee_sub_note,
                        COALESCE(cr.amount, cp.amount, 0) AS po_or_request_amount,
                        'Request Amt' AS amount_type_label,
                        cp.amount AS paid_amount,
                        COALESCE(cp_paid.total_paid, cp.amount) AS doc_total_paid,
                        DATE(COALESCE(cp.payment_date, cp.created_at)) AS payment_date,
                        COALESCE(NULLIF(TRIM(cp.payment_method), ''), 'Bank Transfer') AS payment_method
                    FROM cashout_payments cp
                    LEFT JOIN cashout_requests cr ON cr.id = cp.cashout_request_id
                    LEFT JOIN (
                        SELECT cashout_request_id, COALESCE(SUM(amount), 0) AS total_paid
                        FROM cashout_payments
                        WHERE amount > 0
                        GROUP BY cashout_request_id
                    ) cp_paid ON cp_paid.cashout_request_id = cr.id
                    LEFT JOIN projects p ON p.id = cr.project_id
                    LEFT JOIN users u_req ON u_req.id = cr.requested_by
                    WHERE cp.amount > 0
                      {$dateCond}
                      {$projCond}
                ";
                $rows = array_merge($rows, $runQuery($sql));
            }

            // -----------------------------------------------------------------
            // 9. OPERATIONAL FUNDS (con_financial_transactions)
            // -----------------------------------------------------------------
            if ($includeModule('operational_fund') && $this->tableExists('con_financial_transactions') && $this->tableExists('operational_fund_requests')) {
                $dateCond = $buildDateCond('cft.transaction_date', 'DATE(COALESCE(ofr.created_at, cft.created_at))');
                $projCond = $buildProjectCond('COALESCE(ofr.project_id, cft.project_id)');

                $sql = "
                    SELECT
                        cft.id AS sort_id,
                        'operational_fund' AS module_key,
                        'Operational Fund' AS module_label,
                        CONCAT('operational_fund:OFR-', cft.ref_id) AS source_doc_key,
                        COALESCE(ofr.project_id, cft.project_id) AS project_id,
                        COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                        CONCAT('OFR-', cft.ref_id) AS request_ref,
                        'con-transactions' AS request_url,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                        DATE(COALESCE(ofr.created_at, cft.created_at)) AS request_date,
                        'N/A' AS po_number,
                        NULL AS po_url,
                        NULL AS po_date,
                        NULL AS po_status,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS payee_name,
                        COALESCE(NULLIF(TRIM(ofr.purpose), ''), '') AS payee_sub_note,
                        COALESCE(ofr.amount, cft.amount_paid, 0) AS po_or_request_amount,
                        'Request Amt' AS amount_type_label,
                        cft.amount_paid AS paid_amount,
                        COALESCE(ofr_paid.total_paid, cft.amount_paid) AS doc_total_paid,
                        DATE(cft.transaction_date) AS payment_date,
                        COALESCE(NULLIF(TRIM(cft.payment_method), ''), 'Cash') AS payment_method
                    FROM con_financial_transactions cft
                    LEFT JOIN operational_fund_requests ofr ON ofr.id = cft.ref_id
                    LEFT JOIN (
                        SELECT ref_id, COALESCE(SUM(amount_paid), 0) AS total_paid
                        FROM con_financial_transactions
                        WHERE ref_type = 'operational_fund' AND amount_paid > 0
                        GROUP BY ref_id
                    ) ofr_paid ON ofr_paid.ref_id = cft.ref_id
                    LEFT JOIN projects p ON p.id = COALESCE(ofr.project_id, cft.project_id)
                    LEFT JOIN users u_req ON u_req.id = COALESCE(ofr.created_by, cft.created_by)
                    WHERE cft.ref_type = 'operational_fund'
                      AND cft.amount_paid > 0
                      {$dateCond}
                      {$projCond}
                ";
                $rows = array_merge($rows, $runQuery($sql));
            }

            // -----------------------------------------------------------------
            // 10. SALES INCENTIVE PAYMENTS
            // -----------------------------------------------------------------
            if ($includeModule('sales_incentive') && $this->tableExists('project_incentive_payments')) {
                $dateCond = $buildDateCond('COALESCE(pip.payment_date, pip.created_at)', 'DATE(COALESCE(pic.created_at, pip.created_at))');
                $projCond = $buildProjectCond('pic.project_id');

                $sql = "
                    SELECT
                        pip.id AS sort_id,
                        'sales_incentive' AS module_key,
                        'Sales Incentive' AS module_label,
                        CONCAT('sales_incentive:INC-', COALESCE(pip.claim_id, pip.id)) AS source_doc_key,
                        pic.project_id,
                        COALESCE(NULLIF(TRIM(p.name), ''), 'N/A') AS project_name,
                        CONCAT('INC-', COALESCE(pip.claim_id, pip.id)) AS request_ref,
                        'incentive-management' AS request_url,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'N/A') AS requested_by_name,
                        DATE(COALESCE(pic.created_at, pip.created_at)) AS request_date,
                        'N/A' AS po_number,
                        NULL AS po_url,
                        NULL AS po_date,
                        NULL AS po_status,
                        COALESCE(NULLIF(TRIM(u_req.full_name), ''), 'Sales Executive') AS payee_name,
                        'Incentive Claim' AS payee_sub_note,
                        COALESCE(NULLIF(pic.approved_amount, 0), pic.incentive_amount, pip.payment_amount, 0) AS po_or_request_amount,
                        'Claim Amt' AS amount_type_label,
                        pip.payment_amount AS paid_amount,
                        COALESCE(pip_paid.total_paid, pip.payment_amount) AS doc_total_paid,
                        DATE(COALESCE(pip.payment_date, pip.created_at)) AS payment_date,
                        COALESCE(NULLIF(TRIM(pip.payment_method), ''), 'Bank Transfer') AS payment_method
                    FROM project_incentive_payments pip
                    LEFT JOIN project_incentive_claims pic ON pic.id = pip.claim_id
                    LEFT JOIN (
                        SELECT claim_id, COALESCE(SUM(payment_amount), 0) AS total_paid
                        FROM project_incentive_payments
                        WHERE payment_amount > 0
                        GROUP BY claim_id
                    ) pip_paid ON pip_paid.claim_id = pip.claim_id
                    LEFT JOIN projects p ON p.id = pic.project_id
                    LEFT JOIN users u_req ON u_req.id = pip.user_id
                    WHERE pip.payment_amount > 0
                      {$dateCond}
                      {$projCond}
                ";
                $rows = array_merge($rows, $runQuery($sql));
            }
        }

        // Normalize computed fields + apply Payment Status & Keyword Search filters uniformly
        $kwLower = $searchKw !== '' ? mb_strtolower($searchKw) : '';
        $normalized = [];

        foreach ($rows as $row) {
            $reqAmt      = (float)($row['po_or_request_amount'] ?? 0);
            $paidAmt     = (float)($row['paid_amount'] ?? 0);
            $docTotPaid  = (float)($row['doc_total_paid'] ?? $paidAmt);
            $dueAmt      = max(0.0, $reqAmt - $docTotPaid);
            $isFull      = ($docTotPaid >= $reqAmt - 0.01);
            $payStatus   = $isFull ? 'Fully Paid' : 'Partially Paid';

            if ($payStatusFlt === 'fully_paid' && !$isFull) {
                continue;
            }
            if ($payStatusFlt === 'partially_paid' && $isFull) {
                continue;
            }

            $row['project_name']         = (!empty($row['project_name']) && trim($row['project_name']) !== '—') ? trim($row['project_name']) : 'N/A';
            $row['po_number']            = !empty($row['po_number']) ? trim($row['po_number']) : 'N/A';
            $row['po_or_request_amount'] = $reqAmt;
            $row['paid_amount']          = $paidAmt;
            $row['doc_total_paid']       = $docTotPaid;
            $row['remaining_due']        = $dueAmt;
            $row['is_fully_paid']        = $isFull;
            $row['payment_status']       = $payStatus;

            if ($kwLower !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $row['module_label'] ?? '',
                    $row['project_name'] ?? '',
                    $row['request_ref'] ?? '',
                    $row['requested_by_name'] ?? '',
                    $row['po_number'] ?? '',
                    $row['payee_name'] ?? '',
                    $row['payee_sub_note'] ?? '',
                    $row['payment_method'] ?? '',
                    $row['payment_date'] ?? '',
                    (string)$paidAmt,
                    (string)$reqAmt,
                ]));
                if (strpos($haystack, $kwLower) === false) {
                    continue;
                }
            }

            $normalized[] = $row;
        }

        // Sort newest payment date first, then sort_id DESC
        usort($normalized, function ($a, $b) {
            $dA = $a['payment_date'] ?? '1970-01-01';
            $dB = $b['payment_date'] ?? '1970-01-01';
            $cmp = strcmp($dB, $dA);
            if ($cmp !== 0) return $cmp;
            return ((int)($b['sort_id'] ?? 0)) <=> ((int)($a['sort_id'] ?? 0));
        });

        return $normalized;
    }

    /**
     * Compute accurate deduplicated summary stats for any slice or full set of normalized rows.
     */
    public function computeSummary(array $rows): array
    {
        $totalPayments     = count($rows);
        $totalPaid         = 0.0;
        $totalPoReqAmt     = 0.0;
        $totalDue          = 0.0;
        $fullyPaidDocs     = 0;
        $partiallyPaidDocs = 0;
        $seenDocs          = [];
        $seenModuleDocs    = [];
        $moduleStats       = [];
        $modulesCatalog    = $this->getModulesList();

        foreach ($rows as $r) {
            $paidAmt = (float)($r['paid_amount'] ?? 0);
            $reqAmt  = (float)($r['po_or_request_amount'] ?? 0);
            $dueAmt  = (float)($r['remaining_due'] ?? 0);
            $docKey  = (string)($r['source_doc_key'] ?? '');
            $mKey    = (string)($r['module_key'] ?? 'other');
            $mLabel  = (string)($modulesCatalog[$mKey]['label'] ?? ($r['module_label'] ?? $mKey));
            $isFull  = !empty($r['is_fully_paid']);

            $totalPaid += $paidAmt;

            if (!isset($moduleStats[$mKey])) {
                $moduleStats[$mKey] = [
                    'label'               => $mLabel,
                    'short'               => $modulesCatalog[$mKey]['short'] ?? $mLabel,
                    'count'               => 0,
                    'docs'                => 0,
                    'po_req_amount'       => 0.0,
                    'paid'                => 0.0,
                    'due'                 => 0.0,
                    'fully_paid_docs'     => 0,
                    'partially_paid_docs' => 0,
                ];
            }
            $moduleStats[$mKey]['count']++;
            $moduleStats[$mKey]['paid'] += $paidAmt;

            if ($docKey !== '' && !isset($seenModuleDocs[$mKey][$docKey])) {
                $seenModuleDocs[$mKey][$docKey] = true;
                $moduleStats[$mKey]['docs']++;
                $moduleStats[$mKey]['po_req_amount'] += $reqAmt;
                $moduleStats[$mKey]['due']           += $dueAmt;
                if ($isFull) {
                    $moduleStats[$mKey]['fully_paid_docs']++;
                } else {
                    $moduleStats[$mKey]['partially_paid_docs']++;
                }
            }

            if ($docKey !== '' && !isset($seenDocs[$docKey])) {
                $seenDocs[$docKey] = true;
                $totalPoReqAmt += $reqAmt;
                $totalDue      += $dueAmt;
                if ($isFull) {
                    $fullyPaidDocs++;
                } else {
                    $partiallyPaidDocs++;
                }
            }
        }

        // Order module_stats consistently by catalog order
        $orderedModuleStats = [];
        foreach ($modulesCatalog as $k => $meta) {
            if (isset($moduleStats[$k])) {
                $orderedModuleStats[$k] = $moduleStats[$k];
            }
        }
        foreach ($moduleStats as $k => $st) {
            if (!isset($orderedModuleStats[$k])) {
                $orderedModuleStats[$k] = $st;
            }
        }

        return [
            'total_payments'      => $totalPayments,
            'total_docs'          => count($seenDocs),
            'total_po_req_amount' => $totalPoReqAmt,
            'total_paid_amount'   => $totalPaid,
            'total_due_amount'    => $totalDue,
            'fully_paid_docs'     => $fullyPaidDocs,
            'partially_paid_docs' => $partiallyPaidDocs,
            'module_stats'        => $orderedModuleStats,
        ];
    }

    /**
     * Get single project name by ID (for print header).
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
     * Get single vendor display name by ID (for print header).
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
     * Active projects list for filter dropdown.
     */
    public function getProjectsList(): array
    {
        $res = @$this->db->query("SELECT id, name FROM projects WHERE deleted_at IS NULL ORDER BY name ASC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Vendors list for filter dropdown.
     */
    public function getVendorsList(): array
    {
        $res = @$this->db->query("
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
