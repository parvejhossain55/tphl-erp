<?php

class CentralStatementV2 extends Model
{
    protected $db;
    private array $tableExistsCache = [];
    private array $validBranchCache = [];
    private ?string $baseCollation = null;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Detect the exact collation of core table `projects.name` so optional UNION ALL
     * branches never fail with "Illegal mix of collations for operation 'UNION'" on live MySQL 8 / MariaDB.
     */
    private function getBaseCollation(): string
    {
        if ($this->baseCollation !== null) {
            return $this->baseCollation;
        }
        $col = 'utf8mb4_unicode_ci';
        $res = @$this->db->query("SHOW FULL COLUMNS FROM projects LIKE 'name'");
        if ($res && ($row = $res->fetch_assoc()) && !empty($row['Collation'])) {
            $candidate = $row['Collation'];
            if (preg_match('/^[a-z0-9_]+$/i', $candidate)) {
                $col = $candidate;
            }
        }
        $this->baseCollation = $col;
        return $col;
    }

    /**
     * Wrap a string SQL expression to match the base UNION collation safely.
     */
    private function colExpr(string $expr): string
    {
        $col = $this->getBaseCollation();
        $charset = explode('_', $col)[0] ?: 'utf8mb4';
        return "CONVERT(($expr) USING {$charset}) COLLATE {$col}";
    }

    /**
     * Safely check whether a table exists in the current database (cached per request)
     */
    private function tableExists(string $table): bool
    {
        if (array_key_exists($table, $this->tableExistsCache)) {
            return $this->tableExistsCache[$table];
        }
        $safe = $this->db->real_escape_string($table);
        $res = @$this->db->query("SHOW TABLES LIKE '$safe'");
        $exists = ($res && $res->num_rows > 0);
        $this->tableExistsCache[$table] = $exists;
        return $exists;
    }

    /**
     * Validate an optional UNION branch (columns + collations) with LIMIT 0 before appending.
     * Guarantees no optional module can ever break the core Central Accounts V2 query.
     */
    private function isSqlBranchValid(string $key, string $branchSql): bool
    {
        if (array_key_exists($key, $this->validBranchCache)) {
            return $this->validBranchCache[$key];
        }
        $res = @$this->db->query("SELECT * FROM ($branchSql) _v2_probe LIMIT 0");
        $ok = ($res !== false);
        if (!$ok) {
            error_log("[CentralStatementV2] Skipped branch '{$key}': " . $this->db->error);
        }
        $this->validBranchCache[$key] = $ok;
        return $ok;
    }

    /**
     * Get active projects list
     */
    public function getProjects(): array
    {
        $rows = [];
        $res = $this->db->query("SELECT id, name FROM projects WHERE deleted_at IS NULL ORDER BY name ASC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    /**
     * Get active office branches list
     */
    public function getBranches(): array
    {
        $rows = [];
        $res = $this->db->query("SELECT id, name FROM office_branches WHERE status = 'active' ORDER BY id ASC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    /**
     * Earliest and latest transaction dates across verified collections & paid cashouts
     */
    public function getDateBounds(): array
    {
        $minDate = date('Y-m-01');
        $maxDate = date('Y-m-d');

        $q = "
            SELECT MIN(d) AS min_d, MAX(d) AS max_d FROM (
                SELECT MIN(DATE(payment_date)) AS d FROM lead_payments WHERE is_trashed = 0 AND verification_status = 'verified' AND payment_status IN ('paid', 'partially_paid') AND COALESCE(is_emi_discount, 0) = 0
                UNION ALL
                SELECT MAX(DATE(payment_date)) AS d FROM lead_payments WHERE is_trashed = 0 AND verification_status = 'verified' AND payment_status IN ('paid', 'partially_paid') AND COALESCE(is_emi_discount, 0) = 0
                UNION ALL
                SELECT MIN(DATE(transaction_date)) AS d FROM management_cashin WHERE payment_status = 'paid'
                UNION ALL
                SELECT MAX(DATE(transaction_date)) AS d FROM management_cashin WHERE payment_status = 'paid'
                UNION ALL
                SELECT MIN(DATE(transaction_date)) AS d FROM con_financial_transactions WHERE ref_type IN ('vendor_payment', 'contractor_bill', 'operational_fund')
                UNION ALL
                SELECT MAX(DATE(transaction_date)) AS d FROM con_financial_transactions WHERE ref_type IN ('vendor_payment', 'contractor_bill', 'operational_fund')
                UNION ALL
                SELECT MIN(DATE(cp.payment_date)) AS d FROM cashout_payments cp LEFT JOIN cashout_requests cr ON cp.cashout_request_id = cr.id WHERE cr.status IN ('approved', 'partially_paid', 'fully_paid')
                UNION ALL
                SELECT MAX(DATE(cp.payment_date)) AS d FROM cashout_payments cp LEFT JOIN cashout_requests cr ON cp.cashout_request_id = cr.id WHERE cr.status IN ('approved', 'partially_paid', 'fully_paid')
                UNION ALL
                SELECT MIN(DATE(COALESCE(disbursed_at, payslip_month, updated_at))) AS d FROM payslips WHERE status = 'paid'
                UNION ALL
                SELECT MAX(DATE(COALESCE(disbursed_at, payslip_month, updated_at))) AS d FROM payslips WHERE status = 'paid'
                UNION ALL
                SELECT MIN(DATE(COALESCE(paid_at, updated_at))) AS d FROM fund_requisitions WHERE status IN ('paid', 'partially_paid')
                UNION ALL
                SELECT MAX(DATE(COALESCE(paid_at, updated_at))) AS d FROM fund_requisitions WHERE status IN ('paid', 'partially_paid')
                UNION ALL
                SELECT MIN(DATE(accounts_paid_at)) AS d FROM land_fund_requisitions WHERE mgmt_status = 'Approved' AND accounts_status = 'Paid'
                UNION ALL
                SELECT MAX(DATE(accounts_paid_at)) AS d FROM land_fund_requisitions WHERE mgmt_status = 'Approved' AND accounts_status = 'Paid'
                UNION ALL
                SELECT MIN(DATE(COALESCE(paid_at, updated_at))) AS d FROM project_extra_assets WHERE (payment_status = 'paid' OR overall_status = 'paid')
                UNION ALL
                SELECT MAX(DATE(COALESCE(paid_at, updated_at))) AS d FROM project_extra_assets WHERE (payment_status = 'paid' OR overall_status = 'paid')
                UNION ALL
                SELECT MIN(DATE(transaction_date)) AS d FROM management_cashout WHERE payment_status = 'paid'
                UNION ALL
                SELECT MAX(DATE(transaction_date)) AS d FROM management_cashout WHERE payment_status = 'paid'
                UNION ALL
                SELECT MIN(DATE(atx.payment_date)) AS d FROM adjustment_transactions atx INNER JOIN expense_adjustments ea ON atx.adjustment_id = ea.id WHERE ea.status IN ('approved', 'partially_paid', 'fully_paid')
                UNION ALL
                SELECT MAX(DATE(atx.payment_date)) AS d FROM adjustment_transactions atx INNER JOIN expense_adjustments ea ON atx.adjustment_id = ea.id WHERE ea.status IN ('approved', 'partially_paid', 'fully_paid')
        ";
        if ($this->tableExists('project_other_costs')) {
            $q .= "
                UNION ALL
                SELECT MIN(DATE(COALESCE(payment_at, updated_at))) AS d FROM project_other_costs WHERE status = 'paid'
                UNION ALL
                SELECT MAX(DATE(COALESCE(payment_at, updated_at))) AS d FROM project_other_costs WHERE status = 'paid'
            ";
        }
        if ($this->tableExists('con_labor_payment_logs')) {
            $q .= "
                UNION ALL
                SELECT MIN(DATE(COALESCE(payment_date, created_at))) AS d FROM con_labor_payment_logs WHERE amount > 0
                UNION ALL
                SELECT MAX(DATE(COALESCE(payment_date, created_at))) AS d FROM con_labor_payment_logs WHERE amount > 0
            ";
        } elseif ($this->tableExists('con_labor_requisitions')) {
            $q .= "
                UNION ALL
                SELECT MIN(DATE(COALESCE(payment_date, labor_disbursed_at, updated_at))) AS d FROM con_labor_requisitions WHERE status IN ('paid', 'partially_paid', 'labor_disbursed')
                UNION ALL
                SELECT MAX(DATE(COALESCE(payment_date, labor_disbursed_at, updated_at))) AS d FROM con_labor_requisitions WHERE status IN ('paid', 'partially_paid', 'labor_disbursed')
            ";
        }
        if ($this->tableExists('advance_salaries')) {
            $q .= "
                UNION ALL
                SELECT MIN(DATE(COALESCE(approved_date, updated_at))) AS d FROM advance_salaries WHERE status IN ('paid', 'deducted')
                UNION ALL
                SELECT MAX(DATE(COALESCE(approved_date, updated_at))) AS d FROM advance_salaries WHERE status IN ('paid', 'deducted')
            ";
        }
        if ($this->tableExists('project_incentive_payments')) {
            $q .= "
                UNION ALL
                SELECT MIN(DATE(COALESCE(payment_date, created_at))) AS d FROM project_incentive_payments
                UNION ALL
                SELECT MAX(DATE(COALESCE(payment_date, created_at))) AS d FROM project_incentive_payments
            ";
        }
        if ($this->tableExists('client_refund_requests')) {
            $q .= "
                UNION ALL
                SELECT MIN(DATE(COALESCE(refunded_at, updated_at, created_at))) AS d FROM client_refund_requests WHERE status = 'refunded'
                UNION ALL
                SELECT MAX(DATE(COALESCE(refunded_at, updated_at, created_at))) AS d FROM client_refund_requests WHERE status = 'refunded'
            ";
        }
        if ($this->tableExists('land_bayana_payments')) {
            $q .= "
                UNION ALL
                SELECT MIN(DATE(COALESCE(payment_date, created_at))) AS d FROM land_bayana_payments WHERE payment_amount > 0
                UNION ALL
                SELECT MAX(DATE(COALESCE(payment_date, created_at))) AS d FROM land_bayana_payments WHERE payment_amount > 0
            ";
        }
        if ($this->tableExists('office_procurement_orders')) {
            $q .= "
                UNION ALL
                SELECT MIN(DATE(COALESCE(order_date, updated_at, created_at))) AS d FROM office_procurement_orders WHERE status IN ('paid', 'completed')
                UNION ALL
                SELECT MAX(DATE(COALESCE(order_date, updated_at, created_at))) AS d FROM office_procurement_orders WHERE status IN ('paid', 'completed')
            ";
        }
        $q .= "
            ) t WHERE d IS NOT NULL AND d >= '2020-01-01'
        ";
        $res = $this->db->query($q);
        if ($res && ($row = $res->fetch_assoc())) {
            if (!empty($row['min_d'])) $minDate = $row['min_d'];
            if (!empty($row['max_d'])) $maxDate = $row['max_d'];
        }
        return [$minDate, $maxDate];
    }

    /**
     * Category metadata for filters & display
     */
    public function getCategoriesMeta(): array
    {
        return [
            'booking_money' => ['label' => 'Booking Money', 'type' => 'cash_in'],
            'emi' => ['label' => 'EMI', 'type' => 'cash_in'],
            'registration' => ['label' => 'Registration Fee', 'type' => 'cash_in'],
            'development_charge' => ['label' => 'Development Charge', 'type' => 'cash_in'],
            'land_share' => ['label' => 'Land Share', 'type' => 'cash_in'],
            'shop_service_charge' => ['label' => 'Shop Service Charge', 'type' => 'cash_in'],
            'other_receipts' => ['label' => 'Other Receipts', 'type' => 'cash_in'],
            'management_cashin' => ['label' => 'Management Cash In', 'type' => 'cash_in'],
            'expense_adjustment_cashin' => ['label' => 'Expense Adjustment (Return)', 'type' => 'cash_in'],
            'vendor_payment' => ['label' => 'Vendor Payments', 'type' => 'cash_out'],
            'contractor_bill' => ['label' => 'Contractor Bills', 'type' => 'cash_out'],
            'office_procurement_assets' => ['label' => 'Procurement & Assets', 'type' => 'cash_out'],
            'fund_requisitions' => ['label' => 'Fund Requisitions', 'type' => 'cash_out'],
            'land_fund_requisitions' => ['label' => 'Land Fund Requisitions', 'type' => 'cash_out'],
            'payroll' => ['label' => 'Payroll & Salary', 'type' => 'cash_out'],
            'operational_fund' => ['label' => 'Operational Fund', 'type' => 'cash_out'],
            'cashout' => ['label' => 'Cashout & Utilities', 'type' => 'cash_out'],
            'management_cashout' => ['label' => 'Management Cash Out', 'type' => 'cash_out'],
            'expense_adjustment' => ['label' => 'Expense Adjustments', 'type' => 'cash_out'],
            'project_other_cost' => ['label' => 'Project Other Costs', 'type' => 'cash_out'],
            'labor_requisition' => ['label' => 'SE Labor Bills', 'type' => 'cash_out'],
            'advance_salary' => ['label' => 'Advance Salaries', 'type' => 'cash_out'],
            'sales_incentive' => ['label' => 'Sales Incentives', 'type' => 'cash_out'],
            'client_refund' => ['label' => 'Client Refunds', 'type' => 'cash_out'],
            'land_bayana' => ['label' => 'Land Bayana Payments', 'type' => 'cash_out'],
        ];
    }

    /**
     * Normalize payment_method into 'cash' or 'bank'
     */
    private function normalizePaymentModeSql(string $col): string
    {
        return "CASE WHEN LOWER(COALESCE($col, 'cash')) = 'cash' THEN 'cash' ELSE 'bank' END";
    }

    /**
     * Build unified SQL UNION query of all verified Cash-In and paid Cash-Out transactions
     * within [$startDate, $endDate] with normalized columns:
     * txn_date, flow_type ('cash_in'|'cash_out'), category_key, category_label,
     * project_id (0 = General), project_name, branch_id (0 = General), branch_name,
     * payment_mode ('cash'|'bank'), amount, party_name, reference_no, source_table, source_id
     */
    private function buildNormalizedEventsSql(string $startDate, string $endDate): string
    {
        $s = $this->db->real_escape_string($startDate);
        $e = $this->db->real_escape_string($endDate);

        $sql = "
            /* 1. Client Collections (lead_payments - verified only) */
            SELECT
                DATE(lp.payment_date) AS txn_date,
                'cash_in' AS flow_type,
                CASE
                    WHEN lp.payment_type = 'booking_money' THEN 'booking_money'
                    WHEN lp.payment_type = 'emi' OR lp.payment_type = 'emi_due_settlement' THEN 'emi'
                    WHEN lp.payment_type = 'registration' THEN 'registration'
                    WHEN lp.payment_type = 'development_charge' THEN 'development_charge'
                    WHEN lp.payment_type = 'land_share' THEN 'land_share'
                    WHEN lp.payment_type = 'shop_service_charge' THEN 'shop_service_charge'
                    ELSE 'other_receipts'
                END AS category_key,
                CASE
                    WHEN lp.payment_type = 'booking_money' THEN 'Booking Money'
                    WHEN lp.payment_type = 'emi' OR lp.payment_type = 'emi_due_settlement' THEN 'EMI'
                    WHEN lp.payment_type = 'registration' THEN 'Registration Fee'
                    WHEN lp.payment_type = 'development_charge' THEN 'Development Charge'
                    WHEN lp.payment_type = 'land_share' THEN 'Land Share'
                    WHEN lp.payment_type = 'shop_service_charge' THEN 'Shop Service Charge'
                    ELSE 'Other Receipts'
                END AS category_label,
                COALESCE(lb.project_id, 0) AS project_id,
                COALESCE(p.name, 'General') AS project_name,
                COALESCE(lp.office_branch_id, emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('lp.payment_method')} AS payment_mode,
                CAST(lp.amount AS DECIMAL(16,2)) AS amount,
                COALESCE(l.full_name, 'Client') AS party_name,
                COALESCE(NULLIF(lp.transaction_ref, ''), NULLIF(lp.cheque_no, ''), CONCAT('RCPT-', lp.id)) AS reference_no,
                'lead_payments' AS source_table,
                lp.id AS source_id
            FROM lead_payments lp
            LEFT JOIN lead_bookings lb ON lp.booking_id = lb.id
            LEFT JOIN leads l ON lb.lead_id = l.id
            LEFT JOIN projects p ON lb.project_id = p.id
            LEFT JOIN users u ON lp.created_by = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON COALESCE(lp.office_branch_id, emp.office_branch_id) = ob.id
            WHERE lp.is_trashed = 0
              AND lp.verification_status = 'verified'
              AND lp.payment_status IN ('paid', 'partially_paid')
              AND COALESCE(lp.is_emi_discount, 0) = 0
              AND DATE(lp.payment_date) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 2. Management Cash In */
            SELECT
                DATE(mc.transaction_date) AS txn_date,
                'cash_in' AS flow_type,
                'management_cashin' AS category_key,
                'Management Cash In' AS category_label,
                0 AS project_id,
                'General' AS project_name,
                COALESCE(emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('mc.payment_method')} AS payment_mode,
                CAST(mc.amount AS DECIMAL(16,2)) AS amount,
                COALESCE(mc.person_name, mc.source, 'Management') AS party_name,
                COALESCE(NULLIF(mc.transaction_ref, ''), CONCAT('MGMT-IN-', mc.id)) AS reference_no,
                'management_cashin' AS source_table,
                mc.id AS source_id
            FROM management_cashin mc
            LEFT JOIN users u ON mc.created_by = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
            WHERE mc.payment_status = 'paid'
              AND DATE(mc.transaction_date) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 3. Construction Financial Transactions (Vendor Payments, Contractor Bills, Operational Fund) */
            SELECT
                DATE(cft.transaction_date) AS txn_date,
                'cash_out' AS flow_type,
                CASE
                    WHEN cft.ref_type = 'vendor_payment' THEN 'vendor_payment'
                    WHEN cft.ref_type = 'contractor_bill' THEN 'contractor_bill'
                    ELSE 'operational_fund'
                END AS category_key,
                CASE
                    WHEN cft.ref_type = 'vendor_payment' THEN 'Vendor Payments'
                    WHEN cft.ref_type = 'contractor_bill' THEN 'Contractor Bills'
                    ELSE 'Operational Fund'
                END AS category_label,
                COALESCE(cft.project_id, 0) AS project_id,
                COALESCE(p.name, 'General') AS project_name,
                COALESCE(cft.office_branch_id, emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('cft.payment_method')} AS payment_mode,
                CAST(cft.amount_paid AS DECIMAL(16,2)) AS amount,
                COALESCE(NULLIF(v.company_name, ''), v.name, c.name, 'Vendor / Contractor') AS party_name,
                COALESCE(NULLIF(cft.reference_number, ''), CONCAT('CFT-', cft.id)) AS reference_no,
                'con_financial_transactions' AS source_table,
                cft.id AS source_id
            FROM con_financial_transactions cft
            LEFT JOIN vendor_payment_requests vpr ON cft.ref_type = 'vendor_payment' AND cft.ref_id = vpr.id
            LEFT JOIN vendors v ON vpr.vendor_id = v.id
            LEFT JOIN contractor_bill_requests cbr ON cft.ref_type = 'contractor_bill' AND cft.ref_id = cbr.id
            LEFT JOIN contractors c ON cbr.target_id = c.id
            LEFT JOIN projects p ON cft.project_id = p.id
            LEFT JOIN users u ON COALESCE(cft.processed_by, cft.created_by) = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON COALESCE(cft.office_branch_id, emp.office_branch_id) = ob.id
            WHERE cft.ref_type IN ('vendor_payment', 'contractor_bill', 'operational_fund')
              AND DATE(cft.transaction_date) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 4. Cashout Payments */
            SELECT
                DATE(cp.payment_date) AS txn_date,
                'cash_out' AS flow_type,
                'cashout' AS category_key,
                'Cashout & Utilities' AS category_label,
                COALESCE(NULLIF(cr.project_id, 0), NULLIF(cp.project_id, 0), 0) AS project_id,
                COALESCE(p.name, 'General') AS project_name,
                COALESCE(cp.office_branch_id, cr.office_branch_id, emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('cp.payment_method')} AS payment_mode,
                CAST(cp.amount AS DECIMAL(16,2)) AS amount,
                COALESCE(NULLIF(cp.purpose_paid_to, ''), cr.purpose_paid_to, 'Cashout') AS party_name,
                COALESCE(NULLIF(cp.transaction_ref, ''), CONCAT('CO-', cp.id)) AS reference_no,
                'cashout_payments' AS source_table,
                cp.id AS source_id
            FROM cashout_payments cp
            LEFT JOIN cashout_requests cr ON cp.cashout_request_id = cr.id
            LEFT JOIN projects p ON COALESCE(NULLIF(cr.project_id, 0), NULLIF(cp.project_id, 0)) = p.id
            LEFT JOIN users u ON COALESCE(cp.created_by, cr.requested_by) = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON COALESCE(cp.office_branch_id, cr.office_branch_id, emp.office_branch_id) = ob.id
            WHERE cr.status IN ('approved', 'partially_paid', 'fully_paid')
              AND DATE(cp.payment_date) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 5. Payroll / Payslips (General / Head Office) */
            SELECT
                DATE(COALESCE(ps.disbursed_at, ps.payslip_month, ps.updated_at)) AS txn_date,
                'cash_out' AS flow_type,
                'payroll' AS category_key,
                'Payroll & Salary' AS category_label,
                0 AS project_id,
                'General' AS project_name,
                COALESCE(ps.office_branch_id, emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('ps.payment_method')} AS payment_mode,
                CAST(ps.net_salary AS DECIMAL(16,2)) AS amount,
                COALESCE(emp.full_name, 'Employee') AS party_name,
                CONCAT('PAY-', ps.id) AS reference_no,
                'payslips' AS source_table,
                ps.id AS source_id
            FROM payslips ps
            LEFT JOIN employees emp ON ps.employee_id = emp.id
            LEFT JOIN office_branches ob ON COALESCE(ps.office_branch_id, emp.office_branch_id) = ob.id
            WHERE ps.status = 'paid'
              AND DATE(COALESCE(ps.disbursed_at, ps.payslip_month, ps.updated_at)) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 6. Fund Requisitions */
            SELECT
                DATE(COALESCE(fr.paid_at, fr.updated_at)) AS txn_date,
                'cash_out' AS flow_type,
                'fund_requisitions' AS category_key,
                'Fund Requisitions' AS category_label,
                COALESCE(fr.project_id, 0) AS project_id,
                COALESCE(p.name, 'General') AS project_name,
                COALESCE(fr.office_branch_id, emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('fr.payment_method')} AS payment_mode,
                CAST(COALESCE(NULLIF(fr.paid_amount, 0), NULLIF(fr.approved_amount, 0), fr.amount) AS DECIMAL(16,2)) AS amount,
                COALESCE(emp.full_name, fr.category, 'Fund Requisition') AS party_name,
                CONCAT('FR-', fr.id) AS reference_no,
                'fund_requisitions' AS source_table,
                fr.id AS source_id
            FROM fund_requisitions fr
            LEFT JOIN projects p ON fr.project_id = p.id
            LEFT JOIN users u ON fr.requested_by = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON COALESCE(fr.office_branch_id, emp.office_branch_id) = ob.id
            WHERE fr.status IN ('paid', 'partially_paid')
              AND DATE(COALESCE(fr.paid_at, fr.updated_at)) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 7. Land Fund Requisitions */
            SELECT
                DATE(lfr.accounts_paid_at) AS txn_date,
                'cash_out' AS flow_type,
                'land_fund_requisitions' AS category_key,
                'Land Fund Requisitions' AS category_label,
                COALESCE(la.project_id, 0) AS project_id,
                COALESCE(p.name, 'General') AS project_name,
                COALESCE(lfr.office_branch_id, emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('lfr.payment_method')} AS payment_mode,
                CAST(lfr.requested_amount AS DECIMAL(16,2)) AS amount,
                COALESCE(lfr.cost_purpose, lfr.requisition_type, 'Land Fund') AS party_name,
                COALESCE(NULLIF(lfr.transaction_no, ''), CONCAT('LFR-', lfr.id)) AS reference_no,
                'land_fund_requisitions' AS source_table,
                lfr.id AS source_id
            FROM land_fund_requisitions lfr
            LEFT JOIN land_acquisitions la ON lfr.land_acquisition_id = la.id
            LEFT JOIN projects p ON la.project_id = p.id
            LEFT JOIN users u ON lfr.requested_by = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON COALESCE(lfr.office_branch_id, emp.office_branch_id) = ob.id
            WHERE lfr.mgmt_status = 'Approved'
              AND lfr.accounts_status = 'Paid'
              AND DATE(lfr.accounts_paid_at) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 8. Office Procurement & Assets (net of return_amount if purchased) */
            SELECT
                DATE(COALESCE(pea.paid_at, pea.updated_at)) AS txn_date,
                'cash_out' AS flow_type,
                'office_procurement_assets' AS category_key,
                'Procurement & Assets' AS category_label,
                COALESCE(pea.project_id, 0) AS project_id,
                COALESCE(p.name, 'General') AS project_name,
                COALESCE(pea.office_branch_id, emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('pea.payment_method')} AS payment_mode,
                CAST(GREATEST(0, COALESCE(NULLIF(pea.paid_amount, 0), pea.total_price, 0) - CASE WHEN pea.overall_status = 'purchased' THEN COALESCE(pea.return_amount, 0) ELSE 0 END) AS DECIMAL(16,2)) AS amount,
                COALESCE(NULLIF(pea.vendor_name, ''), pea.item_name, 'Procurement') AS party_name,
                COALESCE(NULLIF(pea.invoice_no, ''), CONCAT('PEA-', pea.id)) AS reference_no,
                'project_extra_assets' AS source_table,
                pea.id AS source_id
            FROM project_extra_assets pea
            LEFT JOIN projects p ON pea.project_id = p.id
            LEFT JOIN users u ON pea.requested_by = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON COALESCE(pea.office_branch_id, emp.office_branch_id) = ob.id
            WHERE (pea.payment_status = 'paid' OR pea.overall_status = 'paid')
              AND DATE(COALESCE(pea.paid_at, pea.updated_at)) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 9. Management Cash Out */
            SELECT
                DATE(mo.transaction_date) AS txn_date,
                'cash_out' AS flow_type,
                'management_cashout' AS category_key,
                'Management Cash Out' AS category_label,
                0 AS project_id,
                'General' AS project_name,
                COALESCE(emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('mo.payment_method')} AS payment_mode,
                CAST(mo.amount AS DECIMAL(16,2)) AS amount,
                COALESCE(mo.paid_to, mo.person_name, 'Management') AS party_name,
                COALESCE(NULLIF(mo.transaction_ref, ''), CONCAT('MGMT-OUT-', mo.id)) AS reference_no,
                'management_cashout' AS source_table,
                mo.id AS source_id
            FROM management_cashout mo
            LEFT JOIN users u ON mo.created_by = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
            WHERE mo.payment_status = 'paid'
              AND DATE(mo.transaction_date) BETWEEN '$s' AND '$e'

            UNION ALL

            /* 10. Expense Adjustments (Return = Cash In, Extra = Cash Out) */
            SELECT
                DATE(atx.payment_date) AS txn_date,
                CASE WHEN atx.transaction_type = 'cashin' THEN 'cash_in' ELSE 'cash_out' END AS flow_type,
                CASE WHEN atx.transaction_type = 'cashin' THEN 'expense_adjustment_cashin' ELSE 'expense_adjustment' END AS category_key,
                CASE WHEN atx.transaction_type = 'cashin' THEN 'Expense Adjustment (Return)' ELSE 'Expense Adjustments' END AS category_label,
                COALESCE(ea.project_id, 0) AS project_id,
                COALESCE(p.name, 'General') AS project_name,
                COALESCE(emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('atx.payment_method')} AS payment_mode,
                CAST(atx.amount AS DECIMAL(16,2)) AS amount,
                COALESCE(NULLIF(ea.title, ''), 'Expense Adjustment') AS party_name,
                COALESCE(NULLIF(atx.transaction_ref, ''), CONCAT('ADJ-', atx.id)) AS reference_no,
                'adjustment_transactions' AS source_table,
                atx.id AS source_id
            FROM adjustment_transactions atx
            INNER JOIN expense_adjustments ea ON atx.adjustment_id = ea.id
            LEFT JOIN projects p ON ea.project_id = p.id
            LEFT JOIN users u ON COALESCE(atx.created_by, ea.user_id) = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
            WHERE ea.status IN ('approved', 'partially_paid', 'fully_paid')
              AND DATE(atx.payment_date) BETWEEN '$s' AND '$e'
        ";

        // 11. Project Other Costs (paid)
        if ($this->tableExists('project_other_costs')) {
            $b11 = "
                SELECT
                    DATE(COALESCE(poc.payment_at, poc.updated_at)) AS txn_date,
                    {$this->colExpr("'cash_out'")} AS flow_type,
                    {$this->colExpr("'project_other_cost'")} AS category_key,
                    {$this->colExpr("'Project Other Costs'")} AS category_label,
                    COALESCE(poc.project_id, 0) AS project_id,
                    {$this->colExpr("COALESCE(p.name, 'General')")} AS project_name,
                    COALESCE(emp.office_branch_id, 0) AS branch_id,
                    {$this->colExpr("COALESCE(ob.name, 'General')")} AS branch_name,
                    {$this->colExpr("'cash'")} AS payment_mode,
                    CAST(COALESCE(NULLIF(poc.payment_amount, 0), NULLIF(poc.approved_amount, 0), poc.request_amount, 0) AS DECIMAL(16,2)) AS amount,
                    {$this->colExpr("COALESCE(NULLIF(TRIM(u.full_name), ''), NULLIF(TRIM(poc.rcost_type), ''), 'Project Other Cost')")} AS party_name,
                    {$this->colExpr("CONCAT('POC-', poc.id)")} AS reference_no,
                    {$this->colExpr("'project_other_costs'")} AS source_table,
                    poc.id AS source_id
                FROM project_other_costs poc
                LEFT JOIN projects p ON poc.project_id = p.id
                LEFT JOIN users u ON poc.created_by_id = u.id
                LEFT JOIN employees emp ON u.employee_id = emp.id
                LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
                WHERE poc.status = 'paid'
                  AND COALESCE(NULLIF(poc.payment_amount, 0), NULLIF(poc.approved_amount, 0), poc.request_amount, 0) > 0
                  AND DATE(COALESCE(poc.payment_at, poc.updated_at)) BETWEEN '$s' AND '$e'
            ";
            if ($this->isSqlBranchValid('project_other_costs', $sql . "\n UNION ALL \n" . $b11)) {
                $sql .= "\n UNION ALL \n" . $b11;
            }
        }

        // 12. SE Labor Bills — prefer con_labor_payment_logs (per-installment dates, matches CentralPaymentReport 1:1)
        if ($this->tableExists('con_labor_payment_logs') && $this->tableExists('con_labor_requisitions')) {
            $b12 = "
                SELECT
                    DATE(COALESCE(cpl.payment_date, cpl.created_at)) AS txn_date,
                    {$this->colExpr("'cash_out'")} AS flow_type,
                    {$this->colExpr("'labor_requisition'")} AS category_key,
                    {$this->colExpr("'SE Labor Bills'")} AS category_label,
                    COALESCE(clr.project_id, 0) AS project_id,
                    {$this->colExpr("COALESCE(p.name, 'General')")} AS project_name,
                    COALESCE(emp.office_branch_id, 0) AS branch_id,
                    {$this->colExpr("COALESCE(ob.name, 'General')")} AS branch_name,
                    {$this->colExpr($this->normalizePaymentModeSql('cpl.payment_method'))} AS payment_mode,
                    CAST(cpl.amount AS DECIMAL(16,2)) AS amount,
                    {$this->colExpr("COALESCE(NULLIF(TRIM(u.full_name), ''), NULLIF(TRIM(emp.full_name), ''), NULLIF(TRIM(clr.labor_type), ''), 'SE Labor Bill')")} AS party_name,
                    {$this->colExpr("CONCAT('LAB-', clr.id)")} AS reference_no,
                    {$this->colExpr("'con_labor_payment_logs'")} AS source_table,
                    cpl.id AS source_id
                FROM con_labor_payment_logs cpl
                INNER JOIN con_labor_requisitions clr ON clr.id = cpl.requisition_id
                LEFT JOIN projects p ON clr.project_id = p.id
                LEFT JOIN users u ON clr.requested_by = u.id
                LEFT JOIN employees emp ON u.employee_id = emp.id
                LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
                WHERE cpl.amount > 0
                  AND DATE(COALESCE(cpl.payment_date, cpl.created_at)) BETWEEN '$s' AND '$e'
            ";
            if ($this->isSqlBranchValid('con_labor_payment_logs', $sql . "\n UNION ALL \n" . $b12)) {
                $sql .= "\n UNION ALL \n" . $b12;
            }
        } elseif ($this->tableExists('con_labor_requisitions')) {
            $b12 = "
                SELECT
                    DATE(COALESCE(clr.payment_date, clr.labor_disbursed_at, clr.updated_at)) AS txn_date,
                    {$this->colExpr("'cash_out'")} AS flow_type,
                    {$this->colExpr("'labor_requisition'")} AS category_key,
                    {$this->colExpr("'SE Labor Bills'")} AS category_label,
                    COALESCE(clr.project_id, 0) AS project_id,
                    {$this->colExpr("COALESCE(p.name, 'General')")} AS project_name,
                    COALESCE(emp.office_branch_id, 0) AS branch_id,
                    {$this->colExpr("COALESCE(ob.name, 'General')")} AS branch_name,
                    {$this->colExpr($this->normalizePaymentModeSql('clr.payment_method'))} AS payment_mode,
                    CAST(COALESCE(NULLIF(clr.total_paid, 0), NULLIF(clr.paid_amount, 0), clr.approved_amount) AS DECIMAL(16,2)) AS amount,
                    {$this->colExpr("COALESCE(NULLIF(TRIM(u.full_name), ''), NULLIF(TRIM(emp.full_name), ''), NULLIF(TRIM(clr.labor_type), ''), 'SE Labor Bill')")} AS party_name,
                    {$this->colExpr("CONCAT('LAB-', clr.id)")} AS reference_no,
                    {$this->colExpr("'con_labor_requisitions'")} AS source_table,
                    clr.id AS source_id
                FROM con_labor_requisitions clr
                LEFT JOIN projects p ON clr.project_id = p.id
                LEFT JOIN users u ON clr.requested_by = u.id
                LEFT JOIN employees emp ON u.employee_id = emp.id
                LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
                WHERE clr.status IN ('paid', 'partially_paid', 'labor_disbursed')
                  AND DATE(COALESCE(clr.payment_date, clr.labor_disbursed_at, clr.updated_at)) BETWEEN '$s' AND '$e'
            ";
            if ($this->isSqlBranchValid('con_labor_requisitions', $sql . "\n UNION ALL \n" . $b12)) {
                $sql .= "\n UNION ALL \n" . $b12;
            }
        }

        // 13. Advance Salaries (paid / deducted — payslips only pay reduced net_salary)
        if ($this->tableExists('advance_salaries')) {
            $b13 = "
                SELECT
                    DATE(COALESCE(ads.approved_date, ads.updated_at)) AS txn_date,
                    {$this->colExpr("'cash_out'")} AS flow_type,
                    {$this->colExpr("'advance_salary'")} AS category_key,
                    {$this->colExpr("'Advance Salaries'")} AS category_label,
                    0 AS project_id,
                    {$this->colExpr("'General'")} AS project_name,
                    COALESCE(emp.office_branch_id, 0) AS branch_id,
                    {$this->colExpr("COALESCE(ob.name, 'General')")} AS branch_name,
                    {$this->colExpr("'bank'")} AS payment_mode,
                    CAST(ads.amount AS DECIMAL(16,2)) AS amount,
                    {$this->colExpr("COALESCE(emp.full_name, 'Employee')")} AS party_name,
                    {$this->colExpr("CONCAT('ADV-', ads.id)")} AS reference_no,
                    {$this->colExpr("'advance_salaries'")} AS source_table,
                    ads.id AS source_id
                FROM advance_salaries ads
                LEFT JOIN employees emp ON ads.employee_id = emp.id
                LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
                WHERE ads.status IN ('paid', 'deducted')
                  AND DATE(COALESCE(ads.approved_date, ads.updated_at)) BETWEEN '$s' AND '$e'
            ";
            if ($this->isSqlBranchValid('advance_salaries', $sql . "\n UNION ALL \n" . $b13)) {
                $sql .= "\n UNION ALL \n" . $b13;
            }
        }

        // 14. Sales Incentives (disbursed payments)
        if ($this->tableExists('project_incentive_payments')) {
            $b14 = "
                SELECT
                    DATE(COALESCE(pip.payment_date, pip.created_at)) AS txn_date,
                    {$this->colExpr("'cash_out'")} AS flow_type,
                    {$this->colExpr("'sales_incentive'")} AS category_key,
                    {$this->colExpr("'Sales Incentives'")} AS category_label,
                    0 AS project_id,
                    {$this->colExpr("'General'")} AS project_name,
                    COALESCE(emp.office_branch_id, 0) AS branch_id,
                    {$this->colExpr("COALESCE(ob.name, 'General')")} AS branch_name,
                    {$this->colExpr($this->normalizePaymentModeSql('pip.payment_method'))} AS payment_mode,
                    CAST(pip.payment_amount AS DECIMAL(16,2)) AS amount,
                    {$this->colExpr("COALESCE(u.full_name, emp.full_name, 'Sales Executive')")} AS party_name,
                    {$this->colExpr("COALESCE(NULLIF(pip.transaction_ref, ''), CONCAT('INC-', pip.id))")} AS reference_no,
                    {$this->colExpr("'project_incentive_payments'")} AS source_table,
                    pip.id AS source_id
                FROM project_incentive_payments pip
                LEFT JOIN users u ON pip.user_id = u.id
                LEFT JOIN employees emp ON u.employee_id = emp.id
                LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
                WHERE DATE(COALESCE(pip.payment_date, pip.created_at)) BETWEEN '$s' AND '$e'
            ";
            if ($this->isSqlBranchValid('project_incentive_payments', $sql . "\n UNION ALL \n" . $b14)) {
                $sql .= "\n UNION ALL \n" . $b14;
            }
        }

        // 15. Client Refunds (refunded directly without an already-counted cashout_payments row)
        if ($this->tableExists('client_refund_requests')) {
            $b15 = "
                SELECT
                    DATE(COALESCE(crr.refunded_at, crr.updated_at, crr.created_at)) AS txn_date,
                    {$this->colExpr("'cash_out'")} AS flow_type,
                    {$this->colExpr("'client_refund'")} AS category_key,
                    {$this->colExpr("'Client Refunds'")} AS category_label,
                    COALESCE(NULLIF(crr.project_id, 0), NULLIF(lb.project_id, 0), 0) AS project_id,
                    {$this->colExpr("COALESCE(p.name, 'General')")} AS project_name,
                    COALESCE(emp.office_branch_id, 0) AS branch_id,
                    {$this->colExpr("COALESCE(ob.name, 'General')")} AS branch_name,
                    {$this->colExpr($this->normalizePaymentModeSql('crr.preferred_payment_method'))} AS payment_mode,
                    CAST(crr.refund_amount AS DECIMAL(16,2)) AS amount,
                    {$this->colExpr("COALESCE(NULLIF(l.full_name, ''), NULLIF(crr.client_bank_account_name, ''), 'Client Refund')")} AS party_name,
                    {$this->colExpr("CONCAT('REF-', crr.id)")} AS reference_no,
                    {$this->colExpr("'client_refund_requests'")} AS source_table,
                    crr.id AS source_id
                FROM client_refund_requests crr
                LEFT JOIN lead_bookings lb ON crr.booking_id = lb.id
                LEFT JOIN leads l ON COALESCE(crr.lead_id, lb.lead_id) = l.id
                LEFT JOIN projects p ON COALESCE(NULLIF(crr.project_id, 0), NULLIF(lb.project_id, 0)) = p.id
                LEFT JOIN users u ON COALESCE(crr.approved_by, crr.requested_by) = u.id
                LEFT JOIN employees emp ON u.employee_id = emp.id
                LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
                WHERE crr.status = 'refunded'
                  AND crr.refund_amount > 0
                  AND (
                      crr.cashout_request_id IS NULL
                      OR crr.cashout_request_id = 0
                      OR NOT EXISTS (
                          SELECT 1 FROM cashout_payments cp_chk
                          WHERE cp_chk.cashout_request_id = crr.cashout_request_id
                      )
                  )
                  AND DATE(COALESCE(crr.refunded_at, crr.updated_at, crr.created_at)) BETWEEN '$s' AND '$e'
            ";
            if ($this->isSqlBranchValid('client_refund_requests', $sql . "\n UNION ALL \n" . $b15)) {
                $sql .= "\n UNION ALL \n" . $b15;
            }
        }

        // 16. Land Bayana Payments
        if ($this->tableExists('land_bayana_payments')) {
            $b16 = "
                SELECT
                    DATE(COALESCE(lbp.payment_date, lbp.created_at)) AS txn_date,
                    {$this->colExpr("'cash_out'")} AS flow_type,
                    {$this->colExpr("'land_bayana'")} AS category_key,
                    {$this->colExpr("'Land Bayana Payments'")} AS category_label,
                    COALESCE(la.project_id, 0) AS project_id,
                    {$this->colExpr("COALESCE(p.name, 'General')")} AS project_name,
                    COALESCE(emp.office_branch_id, 0) AS branch_id,
                    {$this->colExpr("COALESCE(ob.name, 'General')")} AS branch_name,
                    {$this->colExpr($this->normalizePaymentModeSql('lbp.payment_method'))} AS payment_mode,
                    CAST(lbp.payment_amount AS DECIMAL(16,2)) AS amount,
                    {$this->colExpr("COALESCE(NULLIF(p.name, ''), 'Land Bayana')")} AS party_name,
                    {$this->colExpr("COALESCE(NULLIF(TRIM(SUBSTRING_INDEX(lbp.transaction_no, '\n', 1)), ''), CONCAT('BAYANA-', lbp.id))")} AS reference_no,
                    {$this->colExpr("'land_bayana_payments'")} AS source_table,
                    lbp.id AS source_id
                FROM land_bayana_payments lbp
                LEFT JOIN land_acquisitions la ON lbp.land_acquisition_id = la.id
                LEFT JOIN projects p ON la.project_id = p.id
                LEFT JOIN users u ON lbp.created_by = u.id
                LEFT JOIN employees emp ON u.employee_id = emp.id
                LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
                WHERE lbp.payment_amount > 0
                  AND DATE(COALESCE(lbp.payment_date, lbp.created_at)) BETWEEN '$s' AND '$e'
            ";
            if ($this->isSqlBranchValid('land_bayana_payments', $sql . "\n UNION ALL \n" . $b16)) {
                $sql .= "\n UNION ALL \n" . $b16;
            }
        }

        // 17. Office Procurement Orders (standalone paid orders not already counted in project_extra_assets)
        if ($this->tableExists('office_procurement_orders')) {
            $b17 = "
                SELECT
                    DATE(COALESCE(opo.order_date, opo.updated_at, opo.created_at)) AS txn_date,
                    {$this->colExpr("'cash_out'")} AS flow_type,
                    {$this->colExpr("'office_procurement_assets'")} AS category_key,
                    {$this->colExpr("'Procurement & Assets'")} AS category_label,
                    0 AS project_id,
                    {$this->colExpr("'General'")} AS project_name,
                    COALESCE(emp.office_branch_id, 0) AS branch_id,
                    {$this->colExpr("COALESCE(ob.name, 'General')")} AS branch_name,
                    {$this->colExpr("'bank'")} AS payment_mode,
                    CAST(opo.total_amount AS DECIMAL(16,2)) AS amount,
                    {$this->colExpr("COALESCE(NULLIF(opo.item_name, ''), 'Office Procurement Order')")} AS party_name,
                    {$this->colExpr("COALESCE(NULLIF(opo.opo_number, ''), CONCAT('OPO-', opo.id))")} AS reference_no,
                    {$this->colExpr("'office_procurement_orders'")} AS source_table,
                    opo.id AS source_id
                FROM office_procurement_orders opo
                LEFT JOIN users u ON opo.created_by = u.id
                LEFT JOIN employees emp ON u.employee_id = emp.id
                LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id
                WHERE opo.status IN ('paid', 'completed')
                  AND opo.total_amount > 0
                  AND (
                      opo.extra_purchase_id IS NULL
                      OR opo.extra_purchase_id = 0
                      OR NOT EXISTS (
                          SELECT 1 FROM project_extra_assets pea_chk
                          WHERE pea_chk.id = opo.extra_purchase_id
                            AND (pea_chk.payment_status = 'paid' OR pea_chk.overall_status = 'paid')
                      )
                  )
                  AND DATE(COALESCE(opo.order_date, opo.updated_at, opo.created_at)) BETWEEN '$s' AND '$e'
            ";
            if ($this->isSqlBranchValid('office_procurement_orders', $sql . "\n UNION ALL \n" . $b17)) {
                $sql .= "\n UNION ALL \n" . $b17;
            }
        }

        return $sql;
    }

    /**
     * Build SQL WHERE clause from normalized filters
     */
    private function buildWhereClause(array $filters): string
    {
        $conds = ["1=1"];

        if (!empty($filters['branch_id'])) {
            if ($filters['branch_id'] === 'general') {
                $conds[] = "branch_id = 0";
            } elseif (is_numeric($filters['branch_id'])) {
                $conds[] = "branch_id = " . (int)$filters['branch_id'];
            }
        }

        $projectIds = [];
        if (!empty($filters['project_ids']) && is_array($filters['project_ids'])) {
            foreach ($filters['project_ids'] as $pid) {
                if ($pid === 'general' || $pid === 0 || $pid === '0') {
                    $projectIds[] = 0;
                } elseif (is_numeric($pid) && (int)$pid > 0) {
                    $projectIds[] = (int)$pid;
                }
            }
        } elseif (!empty($filters['project_id'])) {
            if ($filters['project_id'] === 'general') {
                $projectIds[] = 0;
            } elseif (is_numeric($filters['project_id'])) {
                $projectIds[] = (int)$filters['project_id'];
            }
        }
        $projectIds = array_values(array_unique($projectIds));
        if (!empty($projectIds)) {
            $conds[] = "project_id IN (" . implode(',', $projectIds) . ")";
        }

        if (!empty($filters['transaction_type']) && in_array($filters['transaction_type'], ['cash_in', 'cash_out'], true)) {
            $tt = $this->db->real_escape_string($filters['transaction_type']);
            $conds[] = "flow_type = '$tt'";
        }

        $categories = [];
        if (!empty($filters['categories']) && is_array($filters['categories'])) {
            foreach ($filters['categories'] as $c) {
                if ($c !== '' && $c !== 'all') {
                    $categories[] = "'" . $this->db->real_escape_string($c) . "'";
                }
            }
        } elseif (!empty($filters['category']) && $filters['category'] !== 'all') {
            $categories[] = "'" . $this->db->real_escape_string($filters['category']) . "'";
        }
        $categories = array_values(array_unique($categories));
        if (!empty($categories)) {
            $conds[] = "category_key IN (" . implode(',', $categories) . ")";
        }

        if (!empty($filters['payment_mode']) && in_array($filters['payment_mode'], ['cash', 'bank'], true)) {
            $pm = $this->db->real_escape_string($filters['payment_mode']);
            $conds[] = "payment_mode = '$pm'";
        }

        return implode(' AND ', $conds);
    }

    /**
     * Compute Opening Balance before $startDate (split by total, bank, cash)
     */
    public function getOpeningBalances(string $startDate, array $filters): array
    {
        $prevDate = date('Y-m-d', strtotime($startDate . ' -1 day'));
        if ($prevDate < '1970-01-01') {
            return ['total' => 0.0, 'bank' => 0.0, 'cash' => 0.0];
        }

        $unionSql = $this->buildNormalizedEventsSql('1970-01-01', $prevDate);
        $whereSql = $this->buildWhereClause($filters);

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN flow_type = 'cash_in' THEN amount ELSE -amount END), 0) AS total_bal,
                COALESCE(SUM(CASE WHEN payment_mode = 'bank' THEN (CASE WHEN flow_type = 'cash_in' THEN amount ELSE -amount END) ELSE 0 END), 0) AS bank_bal,
                COALESCE(SUM(CASE WHEN payment_mode = 'cash' THEN (CASE WHEN flow_type = 'cash_in' THEN amount ELSE -amount END) ELSE 0 END), 0) AS cash_bal
            FROM ($unionSql) evt
            WHERE $whereSql
        ";
        $res = $this->db->query($sql);
        $row = $res ? $res->fetch_assoc() : null;
        return [
            'total' => (float)($row['total_bal'] ?? 0),
            'bank' => (float)($row['bank_bal'] ?? 0),
            'cash' => (float)($row['cash_bal'] ?? 0),
        ];
    }

    /**
     * Get Overview KPIs, Chart series, and Interval Table
     */
    public function getOverviewData(string $startDate, string $endDate, array $filters, string $intervalMode = 'auto'): array
    {
        $opening = $this->getOpeningBalances($startDate, $filters);
        $unionSql = $this->buildNormalizedEventsSql($startDate, $endDate);
        $whereSql = $this->buildWhereClause($filters);

        $daysCount = max(1, (int)round((strtotime($endDate) - strtotime($startDate)) / 86400) + 1);
        $useMonthly = ($intervalMode === 'monthly') || ($intervalMode === 'auto' && $daysCount > 45);
        $groupExpr = $useMonthly ? "DATE_FORMAT(txn_date, '%Y-%m')" : "txn_date";

        // Summary KPIs
        $sumSql = "
            SELECT
                COALESCE(SUM(CASE WHEN flow_type = 'cash_in' THEN amount ELSE 0 END), 0) AS cash_in,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_in' AND project_id > 0 THEN amount ELSE 0 END), 0) AS project_cash_in,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_in' AND project_id = 0 THEN amount ELSE 0 END), 0) AS general_cash_in,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_out' THEN amount ELSE 0 END), 0) AS cash_out,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_out' AND project_id > 0 THEN amount ELSE 0 END), 0) AS project_cash_out,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_out' AND project_id = 0 THEN amount ELSE 0 END), 0) AS general_cash_out,
                COALESCE(SUM(CASE WHEN payment_mode = 'bank' THEN (CASE WHEN flow_type = 'cash_in' THEN amount ELSE -amount END) ELSE 0 END), 0) AS bank_net,
                COALESCE(SUM(CASE WHEN payment_mode = 'cash' THEN (CASE WHEN flow_type = 'cash_in' THEN amount ELSE -amount END) ELSE 0 END), 0) AS cash_net,
                COUNT(*) AS txn_count
            FROM ($unionSql) evt
            WHERE $whereSql
        ";
        $sumRes = $this->db->query($sumSql);
        $sumRow = $sumRes ? $sumRes->fetch_assoc() : [];

        $cashIn = (float)($sumRow['cash_in'] ?? 0);
        $cashOut = (float)($sumRow['cash_out'] ?? 0);
        $netMovement = $cashIn - $cashOut;

        // Interval rows
        $intSql = "
            SELECT
                $groupExpr AS period_key,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_in' THEN amount ELSE 0 END), 0) AS cash_in,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_out' THEN amount ELSE 0 END), 0) AS cash_out,
                COUNT(*) AS txn_count
            FROM ($unionSql) evt
            WHERE $whereSql
            GROUP BY $groupExpr
            ORDER BY period_key ASC
        ";
        $intRes = $this->db->query($intSql);
        $intervals = [];
        $running = $opening['total'];
        if ($intRes) {
            while ($r = $intRes->fetch_assoc()) {
                $in = (float)$r['cash_in'];
                $out = (float)$r['cash_out'];
                $net = $in - $out;
                $openRow = $running;
                $running += $net;
                $key = $r['period_key'];
                if ($useMonthly) {
                    $label = date('M Y', strtotime($key . '-01'));
                    $rowStart = $key . '-01';
                    $rowEnd = date('Y-m-t', strtotime($rowStart));
                } else {
                    $label = date('d M Y', strtotime($key));
                    $rowStart = $key;
                    $rowEnd = $key;
                }
                $intervals[] = [
                    'key' => $key,
                    'label' => $label,
                    'start_date' => max($startDate, $rowStart),
                    'end_date' => min($endDate, $rowEnd),
                    'opening' => $openRow,
                    'cash_in' => $in,
                    'cash_out' => $out,
                    'net' => $net,
                    'closing' => $running,
                    'txn_count' => (int)$r['txn_count'],
                ];
            }
        }

        return [
            'summary' => [
                'opening_balance' => $opening['total'],
                'opening_bank' => $opening['bank'],
                'opening_cash' => $opening['cash'],
                'cash_in' => $cashIn,
                'project_cash_in' => (float)($sumRow['project_cash_in'] ?? 0),
                'general_cash_in' => (float)($sumRow['general_cash_in'] ?? 0),
                'cash_out' => $cashOut,
                'project_cash_out' => (float)($sumRow['project_cash_out'] ?? 0),
                'general_cash_out' => (float)($sumRow['general_cash_out'] ?? 0),
                'net_movement' => $netMovement,
                'closing_balance' => $opening['total'] + $netMovement,
                'closing_bank' => $opening['bank'] + (float)($sumRow['bank_net'] ?? 0),
                'closing_cash' => $opening['cash'] + (float)($sumRow['cash_net'] ?? 0),
                'txn_count' => (int)($sumRow['txn_count'] ?? 0),
            ],
            'interval_type' => $useMonthly ? 'monthly' : 'daily',
            'intervals' => $intervals,
        ];
    }

    /**
     * Tab 2: Branch Performance
     */
    public function getBranchPerformance(string $startDate, string $endDate, array $filters): array
    {
        $unionSql = $this->buildNormalizedEventsSql($startDate, $endDate);
        // Remove branch filter inside Branch Performance comparison unless explicitly desired, or apply all other filters
        $f = $filters;
        $f['branch_id'] = null;
        $whereSql = $this->buildWhereClause($f);

        $sql = "
            SELECT
                branch_id,
                branch_name,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_in' THEN amount ELSE 0 END), 0) AS collections,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_out' THEN amount ELSE 0 END), 0) AS direct_cost,
                COUNT(*) AS txn_count
            FROM ($unionSql) evt
            WHERE $whereSql
            GROUP BY branch_id, branch_name
            ORDER BY collections DESC, direct_cost DESC
        ";
        $res = $this->db->query($sql);
        $rows = [];
        $totals = ['collections' => 0.0, 'direct_cost' => 0.0, 'net' => 0.0, 'txn_count' => 0];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $col = (float)$r['collections'];
                $cost = (float)$r['direct_cost'];
                $net = $col - $cost;
                $rows[] = [
                    'branch_id' => (int)$r['branch_id'],
                    'branch_name' => $r['branch_name'] ?: 'General',
                    'collections' => $col,
                    'direct_cost' => $cost,
                    'net' => $net,
                    'txn_count' => (int)$r['txn_count'],
                ];
                $totals['collections'] += $col;
                $totals['direct_cost'] += $cost;
                $totals['net'] += $net;
                $totals['txn_count'] += (int)$r['txn_count'];
            }
        }
        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Tab 3: Project & Category Accordion Breakdown
     */
    public function getProjectCategoryBreakdown(string $startDate, string $endDate, array $filters): array
    {
        $unionSql = $this->buildNormalizedEventsSql($startDate, $endDate);
        $whereSql = $this->buildWhereClause($filters);

        $sql = "
            SELECT
                project_id,
                project_name,
                flow_type,
                category_key,
                category_label,
                COUNT(*) AS txn_count,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_in' THEN amount ELSE 0 END), 0) AS cash_in,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_out' THEN amount ELSE 0 END), 0) AS cash_out
            FROM ($unionSql) evt
            WHERE $whereSql
            GROUP BY project_id, project_name, flow_type, category_key, category_label
            ORDER BY (CASE WHEN project_id = 0 THEN 1 ELSE 0 END), project_name ASC, flow_type ASC, SUM(amount) DESC
        ";
        $res = $this->db->query($sql);
        $projects = [];
        $totals = ['txn_count' => 0, 'cash_in' => 0.0, 'cash_out' => 0.0, 'net' => 0.0, 'project_count' => 0];

        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $pid = (int)$r['project_id'];
                if (!isset($projects[$pid])) {
                    $projects[$pid] = [
                        'project_id' => $pid,
                        'project_name' => $r['project_name'] ?: 'General',
                        'txn_count' => 0,
                        'cash_in' => 0.0,
                        'cash_out' => 0.0,
                        'net' => 0.0,
                        'categories' => [],
                    ];
                }
                $in = (float)$r['cash_in'];
                $out = (float)$r['cash_out'];
                $cnt = (int)$r['txn_count'];
                $projects[$pid]['txn_count'] += $cnt;
                $projects[$pid]['cash_in'] += $in;
                $projects[$pid]['cash_out'] += $out;
                $projects[$pid]['net'] += ($in - $out);
                $projects[$pid]['categories'][] = [
                    'category_key' => $r['category_key'],
                    'category_label' => $r['category_label'],
                    'flow_type' => $r['flow_type'],
                    'txn_count' => $cnt,
                    'cash_in' => $in,
                    'cash_out' => $out,
                    'net' => $in - $out,
                ];

                $totals['txn_count'] += $cnt;
                $totals['cash_in'] += $in;
                $totals['cash_out'] += $out;
                $totals['net'] += ($in - $out);
            }
        }
        $totals['project_count'] = count($projects);
        return ['projects' => array_values($projects), 'totals' => $totals];
    }

    /**
     * Tab 4: EMI vs Project Cost & Receivables/Payables
     */
    public function getEmiVsProjectCost(string $startDate, string $endDate, array $filters, string $scope = 'emi', bool $isAllTime = false): array
    {
        $unionSql = $this->buildNormalizedEventsSql($startDate, $endDate);
        $f = $filters;
        $f['transaction_type'] = null;
        $f['category'] = null;
        $f['categories'] = [];
        $whereSql = $this->buildWhereClause($f);

        $inCond = ($scope === 'all_project')
            ? "flow_type = 'cash_in'"
            : "category_key = 'emi'";

        $sql = "
            SELECT
                project_id,
                project_name,
                COALESCE(SUM(CASE WHEN $inCond THEN amount ELSE 0 END), 0) AS collected,
                COALESCE(SUM(CASE WHEN flow_type = 'cash_out' THEN amount ELSE 0 END), 0) AS cost_paid
            FROM ($unionSql) evt
            WHERE $whereSql AND project_id > 0
            GROUP BY project_id, project_name
            ORDER BY collected DESC, cost_paid DESC
        ";
        $res = $this->db->query($sql);

        $s = $this->db->real_escape_string($startDate);
        $e = $this->db->real_escape_string($endDate);
        $emiDateCond = $isAllTime ? "" : " AND DATE(es.due_date) BETWEEN '$s' AND '$e'";
        $billDateCond = $isAllTime ? "" : " AND DATE(created_at) BETWEEN '$s' AND '$e'";

        // Overdue EMI per project (scoped to selected date range unless all_time)
        $overdueMap = [];
        $ovRes = $this->db->query("
            SELECT COALESCE(lb.project_id, 0) AS pid, COUNT(*) AS cnt, COALESCE(SUM(es.emi_amount), 0) AS amt
            FROM emi_schedules es
            INNER JOIN lead_bookings lb ON es.lead_booking_id = lb.id
            WHERE es.status = 'pending' AND es.due_date < CURDATE() $emiDateCond
            GROUP BY lb.project_id
        ");
        if ($ovRes) {
            while ($r = $ovRes->fetch_assoc()) {
                $overdueMap[(int)$r['pid']] = ['count' => (int)$r['cnt'], 'amount' => (float)$r['amt']];
            }
        }

        // Unpaid approved bills per project (scoped to selected date range unless all_time)
        $unpaidMap = [];
        $upRes = $this->db->query("
            SELECT pid, SUM(due_amt) AS amt FROM (
                SELECT COALESCE(project_id, 0) AS pid, COALESCE(due_amount, 0) AS due_amt
                FROM vendor_payment_requests WHERE status IN ('Approved', 'Partially_Paid') $billDateCond
                UNION ALL
                SELECT COALESCE(project_id, 0) AS pid, COALESCE(due_amount, 0) AS due_amt
                FROM contractor_bill_requests WHERE status IN ('approved', 'partially_paid') $billDateCond
                UNION ALL
                SELECT COALESCE(project_id, 0) AS pid, COALESCE(due_amount, 0) AS due_amt
                FROM cashout_requests WHERE status IN ('approved', 'partially_paid') $billDateCond
            ) u GROUP BY pid
        ");
        if ($upRes) {
            while ($r = $upRes->fetch_assoc()) {
                $unpaidMap[(int)$r['pid']] = (float)$r['amt'];
            }
        }

        $rowsByPid = [];
        $totals = ['collected' => 0.0, 'cost_paid' => 0.0, 'surplus' => 0.0, 'overdue_emi' => 0.0, 'unpaid_bills' => 0.0];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $pid = (int)$r['project_id'];
                $col = (float)$r['collected'];
                $cost = (float)$r['cost_paid'];
                $cov = $cost > 0 ? round(($col / $cost) * 100, 1) : null;
                $surplus = $col - $cost;
                $ov = $overdueMap[$pid]['amount'] ?? 0.0;
                $up = $unpaidMap[$pid] ?? 0.0;

                $rowsByPid[$pid] = [
                    'project_id' => $pid,
                    'project_name' => $r['project_name'],
                    'collected' => $col,
                    'cost_paid' => $cost,
                    'coverage_pct' => $cov,
                    'surplus' => $surplus,
                    'overdue_emi' => $ov,
                    'unpaid_bills' => $up,
                ];
            }
        }

        // Determine active project filter (if any) so we only add non-transacting projects that match the filter
        $allowedPids = [];
        if (!empty($filters['project_ids']) && is_array($filters['project_ids'])) {
            foreach ($filters['project_ids'] as $p) {
                if ($p === 'general' || $p === 0 || $p === '0') {
                    $allowedPids[] = 0;
                } elseif (is_numeric($p) && (int)$p > 0) {
                    $allowedPids[] = (int)$p;
                }
            }
        } elseif (!empty($filters['project_id'])) {
            if ($filters['project_id'] === 'general') {
                $allowedPids[] = 0;
            } elseif (is_numeric($filters['project_id'])) {
                $allowedPids[] = (int)$filters['project_id'];
            }
        }

        // Include projects that have overdue EMI or unpaid bills even if they had no Cash In/Out in the date range
        $extraPids = array_diff(array_unique(array_merge(array_keys($overdueMap), array_keys($unpaidMap))), array_keys($rowsByPid));
        if (!empty($extraPids)) {
            $projectNames = [0 => 'General'];
            $nonZeroExtra = array_values(array_filter($extraPids, fn($id) => $id > 0));
            if (!empty($nonZeroExtra)) {
                $pRes = $this->db->query("SELECT id, name FROM projects WHERE id IN (" . implode(',', array_map('intval', $nonZeroExtra)) . ")");
                if ($pRes) {
                    while ($pr = $pRes->fetch_assoc()) {
                        $projectNames[(int)$pr['id']] = $pr['name'];
                    }
                }
            }
            foreach ($extraPids as $pid) {
                if (!empty($allowedPids) && !in_array($pid, $allowedPids, true)) {
                    continue;
                }
                $ov = $overdueMap[$pid]['amount'] ?? 0.0;
                $up = $unpaidMap[$pid] ?? 0.0;
                if ($ov <= 0 && $up <= 0) {
                    continue;
                }
                $rowsByPid[$pid] = [
                    'project_id' => $pid,
                    'project_name' => $projectNames[$pid] ?? ('Project #' . $pid),
                    'collected' => 0.0,
                    'cost_paid' => 0.0,
                    'coverage_pct' => null,
                    'surplus' => 0.0,
                    'overdue_emi' => $ov,
                    'unpaid_bills' => $up,
                ];
            }
        }

        $rows = array_values($rowsByPid);
        foreach ($rows as $row) {
            $totals['collected'] += $row['collected'];
            $totals['cost_paid'] += $row['cost_paid'];
            $totals['surplus'] += $row['surplus'];
            $totals['overdue_emi'] += $row['overdue_emi'];
            $totals['unpaid_bills'] += $row['unpaid_bills'];
        }
        $totals['coverage_pct'] = $totals['cost_paid'] > 0 ? round(($totals['collected'] / $totals['cost_paid']) * 100, 1) : null;

        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Normalized SQL for Pending Verification client receipts (lead_payments)
     */
    private function buildPendingVerificationSql(?string $startDate = null, ?string $endDate = null): string
    {
        $dateCond = '';
        if (!empty($startDate) && !empty($endDate)) {
            $s = $this->db->real_escape_string($startDate);
            $e = $this->db->real_escape_string($endDate);
            $dateCond = " AND DATE(lp.payment_date) BETWEEN '$s' AND '$e'";
        }

        return "
            SELECT
                DATE(lp.payment_date) AS txn_date,
                'cash_in' AS flow_type,
                CASE
                    WHEN lp.payment_type = 'booking_money' THEN 'booking_money'
                    WHEN lp.payment_type = 'emi' OR lp.payment_type = 'emi_due_settlement' THEN 'emi'
                    WHEN lp.payment_type = 'registration' THEN 'registration'
                    WHEN lp.payment_type = 'development_charge' THEN 'development_charge'
                    WHEN lp.payment_type = 'land_share' THEN 'land_share'
                    WHEN lp.payment_type = 'shop_service_charge' THEN 'shop_service_charge'
                    ELSE 'other_receipts'
                END AS category_key,
                CASE
                    WHEN lp.payment_type = 'booking_money' THEN 'Booking Money'
                    WHEN lp.payment_type = 'emi' OR lp.payment_type = 'emi_due_settlement' THEN 'EMI'
                    WHEN lp.payment_type = 'registration' THEN 'Registration Fee'
                    WHEN lp.payment_type = 'development_charge' THEN 'Development Charge'
                    WHEN lp.payment_type = 'land_share' THEN 'Land Share'
                    WHEN lp.payment_type = 'shop_service_charge' THEN 'Shop Service Charge'
                    ELSE 'Other Receipts'
                END AS category_label,
                COALESCE(lb.project_id, 0) AS project_id,
                COALESCE(p.name, 'General') AS project_name,
                COALESCE(lp.office_branch_id, emp.office_branch_id, 0) AS branch_id,
                COALESCE(ob.name, 'General') AS branch_name,
                {$this->normalizePaymentModeSql('lp.payment_method')} AS payment_mode,
                CAST(lp.amount AS DECIMAL(16,2)) AS amount,
                COALESCE(l.full_name, 'Client') AS party_name,
                COALESCE(NULLIF(lp.transaction_ref, ''), NULLIF(lp.cheque_no, ''), CONCAT('RCPT-', lp.id)) AS reference_no,
                'lead_payments' AS source_table,
                lp.id AS source_id,
                COALESCE(lp.booking_id, 0) AS booking_id
            FROM lead_payments lp
            LEFT JOIN lead_bookings lb ON lp.booking_id = lb.id
            LEFT JOIN leads l ON lb.lead_id = l.id
            LEFT JOIN projects p ON lb.project_id = p.id
            LEFT JOIN users u ON lp.created_by = u.id
            LEFT JOIN employees emp ON u.employee_id = emp.id
            LEFT JOIN office_branches ob ON COALESCE(lp.office_branch_id, emp.office_branch_id) = ob.id
            WHERE lp.is_trashed = 0
              AND lp.verification_status = 'pending'
              $dateCond
        ";
    }

    /**
     * Real-time Executive Alerts: Pending Verification Receipts, Approved Unpaid Payables & Overdue EMI
     * Filtered by selected date range (when provided) and active filters (project, branch, etc.)
     */
    public function getExecutiveAlerts(?string $startDate = null, ?string $endDate = null, array $filters = []): array
    {
        $hasRange = (!empty($startDate) && !empty($endDate));
        $s = $hasRange ? $this->db->real_escape_string($startDate) : null;
        $e = $hasRange ? $this->db->real_escape_string($endDate) : null;

        // Extract selected project IDs for payables & overdue EMI scoping
        $allowedPids = [];
        if (!empty($filters['project_ids']) && is_array($filters['project_ids'])) {
            foreach ($filters['project_ids'] as $p) {
                if ($p === 'general' || $p === 0 || $p === '0') {
                    $allowedPids[] = 0;
                } elseif (is_numeric($p) && (int)$p > 0) {
                    $allowedPids[] = (int)$p;
                }
            }
        } elseif (!empty($filters['project_id'])) {
            if ($filters['project_id'] === 'general') {
                $allowedPids[] = 0;
            } elseif (is_numeric($filters['project_id'])) {
                $allowedPids[] = (int)$filters['project_id'];
            }
        }
        $allowedPids = array_values(array_unique($allowedPids));
        $projInSql = !empty($allowedPids) ? implode(',', $allowedPids) : '';

        // 1. Pending Verification (uses exact same normalized query + filters as drawer)
        $pendingVerify = ['count' => 0, 'amount' => 0.0];
        $pvSql = $this->buildPendingVerificationSql($startDate, $endDate);
        $pvWhere = $this->buildWhereClause($filters);
        $res1 = $this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS amt FROM ($pvSql) evt WHERE $pvWhere");
        if ($res1 && ($r = $res1->fetch_assoc())) {
            $pendingVerify = ['count' => (int)$r['cnt'], 'amount' => (float)$r['amt']];
        }

        // 2. Unpaid Approved Bills (scoped by date range & project filter)
        $billDateCond = $hasRange ? " AND DATE(created_at) BETWEEN '$s' AND '$e'" : "";
        $billProjCond = $projInSql !== '' ? " AND COALESCE(project_id, 0) IN ($projInSql)" : "";

        $unpaidBills = ['count' => 0, 'amount' => 0.0, 'vendor' => 0.0, 'contractor' => 0.0, 'cashout' => 0.0];
        $res2 = $this->db->query("
            SELECT
                (SELECT COUNT(*) FROM vendor_payment_requests WHERE status IN ('Approved', 'Partially_Paid') $billDateCond $billProjCond) +
                (SELECT COUNT(*) FROM contractor_bill_requests WHERE status IN ('approved', 'partially_paid') $billDateCond $billProjCond) +
                (SELECT COUNT(*) FROM cashout_requests WHERE status IN ('approved', 'partially_paid') $billDateCond $billProjCond) AS cnt,
                (SELECT COALESCE(SUM(due_amount), 0) FROM vendor_payment_requests WHERE status IN ('Approved', 'Partially_Paid') $billDateCond $billProjCond) AS v_amt,
                (SELECT COALESCE(SUM(due_amount), 0) FROM contractor_bill_requests WHERE status IN ('approved', 'partially_paid') $billDateCond $billProjCond) AS c_amt,
                (SELECT COALESCE(SUM(due_amount), 0) FROM cashout_requests WHERE status IN ('approved', 'partially_paid') $billDateCond $billProjCond) AS co_amt
        ");
        if ($res2 && ($r = $res2->fetch_assoc())) {
            $v = (float)$r['v_amt'];
            $c = (float)$r['c_amt'];
            $co = (float)$r['co_amt'];
            $unpaidBills = [
                'count' => (int)$r['cnt'],
                'amount' => $v + $c + $co,
                'vendor' => $v,
                'contractor' => $c,
                'cashout' => $co,
            ];
        }

        // 3. Overdue EMI (scoped by date range & project filter)
        $emiDateCond = $hasRange ? " AND DATE(es.due_date) BETWEEN '$s' AND '$e'" : "";
        $emiProjCond = $projInSql !== '' ? " AND COALESCE(lb.project_id, 0) IN ($projInSql)" : "";
        $overdueEmi = ['count' => 0, 'amount' => 0.0];
        $res3 = $this->db->query("
            SELECT COUNT(*) AS cnt, COALESCE(SUM(es.emi_amount), 0) AS amt
            FROM emi_schedules es
            INNER JOIN lead_bookings lb ON es.lead_booking_id = lb.id
            WHERE es.status = 'pending' AND es.due_date < CURDATE() $emiDateCond $emiProjCond
        ");
        if ($res3 && ($r = $res3->fetch_assoc())) {
            $overdueEmi = ['count' => (int)$r['cnt'], 'amount' => (float)$r['amt']];
        }

        // 4. Bills In Approval Pipeline (Submitted / Verified / Pending — not yet final approved)
        $pendingApproval = ['count' => 0, 'amount' => 0.0, 'vendor' => 0.0, 'contractor' => 0.0, 'cashout' => 0.0];
        $r4v = @$this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(net_payable), 0) AS amt FROM vendor_payment_requests WHERE status = 'Submitted' $billDateCond $billProjCond");
        if ($r4v && ($rv = $r4v->fetch_assoc())) {
            $pendingApproval['count'] += (int)$rv['cnt'];
            $pendingApproval['vendor'] = (float)$rv['amt'];
        }
        $r4c = @$this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(bill_amount), 0) AS amt FROM contractor_bill_requests WHERE status IN ('submitted', 'verified') $billDateCond $billProjCond");
        if ($r4c && ($rc = $r4c->fetch_assoc())) {
            $pendingApproval['count'] += (int)$rc['cnt'];
            $pendingApproval['contractor'] = (float)$rc['amt'];
        }
        $r4co = @$this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(request_amount), 0) AS amt FROM cashout_requests WHERE status = 'pending' $billDateCond $billProjCond");
        if ($r4co && ($rco = $r4co->fetch_assoc())) {
            $pendingApproval['count'] += (int)$rco['cnt'];
            $pendingApproval['cashout'] = (float)$rco['amt'];
        }
        $pendingApproval['amount'] = $pendingApproval['vendor'] + $pendingApproval['contractor'] + $pendingApproval['cashout'];

        return [
            'pending_verification' => $pendingVerify,
            'unpaid_payables' => $unpaidBills,
            'overdue_emi' => $overdueEmi,
            'pending_approval_bills' => $pendingApproval,
        ];
    }

    /**
     * Drill-down itemized Pending Verification transactions for Slide-Over Drawer
     */
    public function getPendingVerificationTransactions(?string $startDate, ?string $endDate, array $filters, int $limit = 500): array
    {
        $pvSql = $this->buildPendingVerificationSql($startDate, $endDate);
        $whereSql = $this->buildWhereClause($filters);
        $limit = max(1, min(5000, $limit));

        // Exact purpose/category breakdown & totals across ALL matching pending rows
        $summarySql = "
            SELECT
                flow_type,
                category_key,
                category_label,
                COUNT(*) AS txn_count,
                COALESCE(SUM(amount), 0) AS total_amount,
                COALESCE(SUM(CASE WHEN payment_mode = 'bank' THEN amount ELSE 0 END), 0) AS bank_amount,
                COALESCE(SUM(CASE WHEN payment_mode = 'cash' THEN amount ELSE 0 END), 0) AS cash_amount
            FROM ($pvSql) evt
            WHERE $whereSql
            GROUP BY flow_type, category_key, category_label
            ORDER BY total_amount DESC
        ";
        $purposeBreakdown = [];
        $totalIn = 0.0;
        $totalBank = 0.0;
        $totalCash = 0.0;
        $totalCount = 0;
        $sumRes = $this->db->query($summarySql);
        if ($sumRes) {
            while ($sr = $sumRes->fetch_assoc()) {
                $amt = (float)$sr['total_amount'];
                $cnt = (int)$sr['txn_count'];
                $bAmt = (float)$sr['bank_amount'];
                $cAmt = (float)$sr['cash_amount'];
                $totalIn += $amt;
                $totalBank += $bAmt;
                $totalCash += $cAmt;
                $totalCount += $cnt;
                $purposeBreakdown[] = [
                    'flow_type' => $sr['flow_type'],
                    'category_key' => $sr['category_key'],
                    'category_label' => $sr['category_label'],
                    'txn_count' => $cnt,
                    'total_amount' => $amt,
                    'bank_amount' => $bAmt,
                    'cash_amount' => $cAmt,
                ];
            }
        }

        $sql = "
            SELECT *
            FROM ($pvSql) evt
            WHERE $whereSql
            ORDER BY txn_date DESC, source_id DESC
            LIMIT $limit
        ";
        $res = $this->db->query($sql);
        $rows = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return [
            'rows' => $rows,
            'purpose_breakdown' => $purposeBreakdown,
            'total_in' => round($totalIn, 2),
            'total_out' => 0.0,
            'net_total' => round($totalIn, 2),
            'total_bank' => round($totalBank, 2),
            'total_cash' => round($totalCash, 2),
            'total_count' => $totalCount,
            'shown_count' => count($rows),
            'count' => count($rows),
        ];
    }

    /**
     * Drill-down itemized transactions for Slide-Over Drawer & CSV Export
     */
    public function getDrilldownTransactions(string $startDate, string $endDate, array $filters, int $limit = 250): array
    {
        $unionSql = $this->buildNormalizedEventsSql($startDate, $endDate);
        $whereSql = $this->buildWhereClause($filters);
        $limit = max(1, min(5000, $limit));

        // Exact purpose/category breakdown & grand totals across ALL matching rows (not truncated by LIMIT)
        $summarySql = "
            SELECT
                flow_type,
                category_key,
                category_label,
                COUNT(*) AS txn_count,
                COALESCE(SUM(amount), 0) AS total_amount,
                COALESCE(SUM(CASE WHEN payment_mode = 'bank' THEN amount ELSE 0 END), 0) AS bank_amount,
                COALESCE(SUM(CASE WHEN payment_mode = 'cash' THEN amount ELSE 0 END), 0) AS cash_amount
            FROM ($unionSql) evt
            WHERE $whereSql
            GROUP BY flow_type, category_key, category_label
            ORDER BY flow_type ASC, total_amount DESC
        ";
        $purposeBreakdown = [];
        $totalIn = 0.0;
        $totalOut = 0.0;
        $totalBank = 0.0;
        $totalCash = 0.0;
        $totalCount = 0;
        $sumRes = $this->db->query($summarySql);
        if ($sumRes) {
            while ($sr = $sumRes->fetch_assoc()) {
                $amt = (float)$sr['total_amount'];
                $cnt = (int)$sr['txn_count'];
                $bAmt = (float)$sr['bank_amount'];
                $cAmt = (float)$sr['cash_amount'];
                if ($sr['flow_type'] === 'cash_in') {
                    $totalIn += $amt;
                    $totalBank += $bAmt;
                    $totalCash += $cAmt;
                } else {
                    $totalOut += $amt;
                    $totalBank -= $bAmt;
                    $totalCash -= $cAmt;
                }
                $totalCount += $cnt;
                $purposeBreakdown[] = [
                    'flow_type' => $sr['flow_type'],
                    'category_key' => $sr['category_key'],
                    'category_label' => $sr['category_label'],
                    'txn_count' => $cnt,
                    'total_amount' => $amt,
                    'bank_amount' => $bAmt,
                    'cash_amount' => $cAmt,
                ];
            }
        }

        $sql = "
            SELECT *
            FROM ($unionSql) evt
            WHERE $whereSql
            ORDER BY txn_date DESC, source_id DESC
            LIMIT $limit
        ";
        $res = $this->db->query($sql);
        $rows = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return [
            'rows' => $rows,
            'purpose_breakdown' => $purposeBreakdown,
            'total_in' => round($totalIn, 2),
            'total_out' => round($totalOut, 2),
            'net_total' => round($totalIn - $totalOut, 2),
            'total_bank' => round($totalBank, 2),
            'total_cash' => round($totalCash, 2),
            'total_count' => $totalCount,
            'shown_count' => count($rows),
            'count' => count($rows),
        ];
    }
}
