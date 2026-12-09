<?php

class AuditReportModel
{
    protected $db;
    private array $tableCache = [];
    private array $columnCache = [];

    public const PERMISSIONS = [
        'Audit Collection Report',
        'Audit Dept Cashout Report',
        'Audit Red-Flag Monitor',
        'Audit Executive Pack Export',
        'Audit Read-Only Financials',
    ];

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Auto-seed the 5 granular Audit Reporting permissions into the permissions table
     * so Admin can assign them to any role from /role-permissions immediately.
     */
    public function ensurePermissionsExist(): void
    {
        static $checked = false;
        if ($checked || !$this->db) {
            return;
        }
        $checked = true;

        try {
            foreach (self::PERMISSIONS as $permName) {
                $esc = $this->db->real_escape_string($permName);
                $chk = @$this->db->query("SELECT id FROM permissions WHERE LOWER(TRIM(name)) = LOWER('{$esc}') LIMIT 1");
                if ($chk && $chk->num_rows === 0) {
                    @$this->db->query("INSERT INTO permissions (name, status, created_at) VALUES ('{$esc}', 1, NOW())");
                }
            }
        } catch (\Throwable $e) {
            error_log('[AuditReportModel::ensurePermissionsExist] ' . $e->getMessage());
        }
    }

    private function tableExists(string $table): bool
    {
        if (!isset($this->tableCache[$table])) {
            $esc = $this->db->real_escape_string($table);
            $res = @$this->db->query("SHOW TABLES LIKE '{$esc}'");
            $this->tableCache[$table] = ($res && $res->num_rows > 0);
        }
        return $this->tableCache[$table];
    }

    private function columnExists(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (!isset($this->columnCache[$key])) {
            if (!$this->tableExists($table)) {
                $this->columnCache[$key] = false;
            } else {
                $t = $this->db->real_escape_string($table);
                $c = $this->db->real_escape_string($column);
                $res = @$this->db->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
                $this->columnCache[$key] = ($res && $res->num_rows > 0);
            }
        }
        return $this->columnCache[$key];
    }

    private function queryAll(string $sql): array
    {
        $res = @$this->db->query($sql);
        if (!$res) {
            error_log('[AuditReportModel] SQL Error: ' . $this->db->error);
            return [];
        }
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    private function queryOne(string $sql): array
    {
        $res = @$this->db->query($sql);
        if (!$res) {
            error_log('[AuditReportModel] SQL Error: ' . $this->db->error);
            return [];
        }
        return $res->fetch_assoc() ?: [];
    }

    public function getFilterOptions(): array
    {
        $departments = $this->tableExists('departments')
            ? $this->queryAll("SELECT id, name FROM departments WHERE status = 1 ORDER BY name ASC")
            : [];

        $projects = $this->tableExists('projects')
            ? $this->queryAll("SELECT id, name FROM projects WHERE deleted_at IS NULL ORDER BY name ASC")
            : [];

        $branches = $this->tableExists('office_branches')
            ? $this->queryAll("SELECT id, name FROM office_branches WHERE status = 'active' ORDER BY id ASC")
            : [];

        return [
            'departments' => $departments,
            'projects'    => $projects,
            'branches'    => $branches,
            'streams'     => $this->getCashoutStreamsList(),
        ];
    }

    public function getCashoutStreamsList(): array
    {
        return [
            'fund_requisition'    => 'Dept Fund Req & Petty Cash',
            'cashout'             => 'General Cashouts',
            'vendor_payment'      => 'Vendor Payments (PO)',
            'contractor_bill'     => 'Contractor Bills',
            'labor_payment'       => 'Site Labor Payments',
            'project_other_cost'  => 'Project Other Costs',
            'office_procurement'  => 'Office Procurement / Assets',
            'client_refund'       => 'Client Refunds',
            'land_payment'        => 'Land Acquisition Payments',
            'management_cashout'  => 'Management Cashout',
            'operational_fund'    => 'Operational Funds',
            'payroll_salary'      => 'Payroll / Salaries',
            'project_incentive'   => 'Project Incentives',
        ];
    }

    /**
     * Resolve quick period presets (today, this_week, last_week, this_month, last_month, custom)
     */
    public static function resolvePeriod(array $input): array
    {
        $period = trim($input['period'] ?? 'this_month');
        $customStart = trim($input['start_date'] ?? '');
        $customEnd   = trim($input['end_date'] ?? '');

        switch ($period) {
            case 'today':
                $start = date('Y-m-d');
                $end   = date('Y-m-d');
                $label = 'Today (' . date('d M Y') . ')';
                break;
            case 'this_week':
                // Bangladesh business week: Saturday to Friday (or Monday to today)
                $start = date('Y-m-d', strtotime('monday this week'));
                $end   = date('Y-m-d');
                $label = 'This Week (' . date('d M', strtotime($start)) . ' – ' . date('d M Y', strtotime($end)) . ')';
                break;
            case 'last_week':
                $start = date('Y-m-d', strtotime('monday last week'));
                $end   = date('Y-m-d', strtotime('sunday last week'));
                $label = 'Last Week (' . date('d M', strtotime($start)) . ' – ' . date('d M Y', strtotime($end)) . ')';
                break;
            case 'last_month':
                $start = date('Y-m-01', strtotime('first day of last month'));
                $end   = date('Y-m-t', strtotime('last day of last month'));
                $label = date('F Y', strtotime($start));
                break;
            case 'custom':
                $start = $customStart ? date('Y-m-d', strtotime($customStart)) : date('Y-m-01');
                $end   = $customEnd ? date('Y-m-d', strtotime($customEnd)) : date('Y-m-d');
                if ($start > $end) {
                    [$start, $end] = [$end, $start];
                }
                $label = date('d M Y', strtotime($start)) . ' – ' . date('d M Y', strtotime($end));
                break;
            case 'this_month':
            default:
                $period = 'this_month';
                $start  = date('Y-m-01');
                $end    = date('Y-m-t');
                $label  = date('F Y');
                break;
        }

        return [
            'period'     => $period,
            'start_date' => $start,
            'end_date'   => $end,
            'label'      => $label,
        ];
    }

    // =========================================================================
    // 1. DEPARTMENT-WISE & PROJECT-WISE CASHOUT AUDIT REPORT
    // =========================================================================

    public function getDeptCashoutReport(array $filters): array
    {
        $start      = $this->db->real_escape_string($filters['start_date']);
        $end        = $this->db->real_escape_string($filters['end_date']);
        $deptId     = (int)($filters['department_id'] ?? 0);
        $projectId  = (int)($filters['project_id'] ?? 0);
        $branchId   = (int)($filters['branch_id'] ?? 0);
        $streamKey  = trim($filters['stream'] ?? '');
        $methodKey  = strtolower(trim($filters['payment_method'] ?? ''));

        $allRows = [];
        $streams = $this->getCashoutStreamsList();

        $shouldRun = function (string $key) use ($streamKey): bool {
            return $streamKey === '' || $streamKey === $key;
        };

        $hasBranches = $this->tableExists('office_branches');
        $branchSelect = $hasBranches ? "COALESCE(ob.name, 'Unassigned')" : "'Unassigned'";
        $branchJoin   = $hasBranches ? "LEFT JOIN office_branches ob ON emp.office_branch_id = ob.id" : "";
        $branchIdExpr = $hasBranches ? "COALESCE(emp.office_branch_id, 0)" : "0";

        // 1) Dept Fund Requisitions & Petty Cash
        if ($shouldRun('fund_requisition') && $this->tableExists('fund_requisitions')) {
            $sql = "
                SELECT
                    'fund_requisition' AS stream_key,
                    'Dept Fund Req & Petty Cash' AS stream_label,
                    CONCAT('FR-', fr.id) AS ref_no,
                    fr.id AS ref_id,
                    DATE(COALESCE(fr.paid_at, fr.updated_at, fr.created_at)) AS txn_date,
                    COALESCE(fr.department_id, emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Unassigned') AS department_name,
                    COALESCE(fr.project_id, 0) AS project_id,
                    COALESCE(p.name, 'Head Office / General') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'System') AS requester_name,
                    CONCAT(UPPER(fr.requisition_type), ' — ', fr.category, ': ', LEFT(fr.purpose, 120)) AS description,
                    COALESCE(fr.payment_method, 'cash') AS payment_method,
                    CAST(fr.amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(COALESCE(NULLIF(fr.paid_amount, 0), fr.approved_amount, fr.amount) AS DECIMAL(15,2)) AS paid_amount,
                    fr.status AS status,
                    CASE WHEN fr.qc_approved_by IS NOT NULL THEN 1 ELSE 0 END AS qc_audited
                FROM fund_requisitions fr
                LEFT JOIN users u ON u.id = fr.requested_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = COALESCE(fr.department_id, emp.department_id)
                LEFT JOIN projects p ON p.id = fr.project_id
                {$branchJoin}
                WHERE fr.status IN ('paid', 'partially_paid')
                  AND DATE(COALESCE(fr.paid_at, fr.updated_at, fr.created_at)) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 2) General Cashouts (cashout_payments + cashout_requests)
        if ($shouldRun('cashout') && $this->tableExists('cashout_payments') && $this->tableExists('cashout_requests')) {
            $sql = "
                SELECT
                    'cashout' AS stream_key,
                    'General Cashouts' AS stream_label,
                    CONCAT('CO-', COALESCE(cr.id, cp.id)) AS ref_no,
                    COALESCE(cr.id, cp.id) AS ref_id,
                    DATE(cp.payment_date) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Unassigned') AS department_name,
                    COALESCE(CAST(NULLIF(cp.project_id, '') AS UNSIGNED), 0) AS project_id,
                    COALESCE(p.name, NULLIF(cp.office, ''), 'Head Office / General') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'System') AS requester_name,
                    COALESCE(cp.purpose_paid_to, cr.purpose_paid_to, 'General Cashout') AS description,
                    COALESCE(cp.payment_method, 'cash') AS payment_method,
                    CAST(COALESCE(cr.amount, cp.amount) AS DECIMAL(15,2)) AS requested_amount,
                    CAST(cp.amount AS DECIMAL(15,2)) AS paid_amount,
                    COALESCE(cr.status, 'paid') AS status,
                    CASE WHEN cr.qc_approved_by_id IS NOT NULL THEN 1 ELSE 0 END AS qc_audited
                FROM cashout_payments cp
                LEFT JOIN cashout_requests cr ON cr.id = cp.cashout_request_id
                LEFT JOIN users u ON u.id = COALESCE(cr.requested_by, cp.created_by)
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = CAST(NULLIF(cp.project_id, '') AS UNSIGNED)
                {$branchJoin}
                WHERE cp.amount > 0
                  AND (cr.id IS NULL OR cr.status IN ('approved', 'partially_paid', 'fully_paid'))
                  AND DATE(cp.payment_date) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 3) Vendor Payments (con_financial_transactions + vendor_payment_requests)
        if ($shouldRun('vendor_payment') && $this->tableExists('con_financial_transactions') && $this->tableExists('vendor_payment_requests')) {
            $sql = "
                SELECT
                    'vendor_payment' AS stream_key,
                    'Vendor Payments (PO)' AS stream_label,
                    CONCAT('VPR-', vpr.id) AS ref_no,
                    vpr.id AS ref_id,
                    DATE(cft.transaction_date) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Purchase & Procurement') AS department_name,
                    COALESCE(vpr.project_id, cft.project_id, 0) AS project_id,
                    COALESCE(p.name, 'General Project') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'System') AS requester_name,
                    CONCAT('Vendor: ', COALESCE(v.name, 'N/A'), ' | Inv: ', COALESCE(vpr.invoice_number, 'N/A')) AS description,
                    COALESCE(cft.payment_method, 'bank') AS payment_method,
                    CAST(vpr.invoice_amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(cft.amount_paid AS DECIMAL(15,2)) AS paid_amount,
                    vpr.status AS status,
                    CASE WHEN vpr.qc_approved_by_id IS NOT NULL THEN 1 ELSE 0 END AS qc_audited
                FROM con_financial_transactions cft
                INNER JOIN vendor_payment_requests vpr ON vpr.id = cft.ref_id
                LEFT JOIN vendors v ON v.id = vpr.vendor_id
                LEFT JOIN users u ON u.id = vpr.created_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = COALESCE(vpr.project_id, cft.project_id)
                {$branchJoin}
                WHERE cft.ref_type = 'vendor_payment'
                  AND cft.amount_paid > 0
                  AND DATE(cft.transaction_date) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 4) Contractor Bills (con_financial_transactions + contractor_bill_requests)
        if ($shouldRun('contractor_bill') && $this->tableExists('con_financial_transactions') && $this->tableExists('contractor_bill_requests')) {
            $sql = "
                SELECT
                    'contractor_bill' AS stream_key,
                    'Contractor Bills' AS stream_label,
                    CONCAT('CBR-', cbr.id) AS ref_no,
                    cbr.id AS ref_id,
                    DATE(cft.transaction_date) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Construction') AS department_name,
                    COALESCE(cbr.project_id, cft.project_id, 0) AS project_id,
                    COALESCE(p.name, 'General Project') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'System') AS requester_name,
                    CONCAT(COALESCE(con.name, 'Contractor'), ' — ', LEFT(cbr.work_description, 100)) AS description,
                    COALESCE(cft.payment_method, 'cash') AS payment_method,
                    CAST(cbr.bill_amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(cft.amount_paid AS DECIMAL(15,2)) AS paid_amount,
                    cbr.status AS status,
                    CASE WHEN cbr.qc_approved_by_id IS NOT NULL THEN 1 ELSE 0 END AS qc_audited
                FROM con_financial_transactions cft
                INNER JOIN contractor_bill_requests cbr ON cbr.id = cft.ref_id
                LEFT JOIN contractors con ON con.id = cbr.operator_id
                LEFT JOIN users u ON u.id = cbr.created_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = COALESCE(cbr.project_id, cft.project_id)
                {$branchJoin}
                WHERE cft.ref_type = 'contractor_bill'
                  AND cft.amount_paid > 0
                  AND DATE(cft.transaction_date) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 5) Site Labor Payments (con_labor_payment_logs + con_labor_requisitions)
        if ($shouldRun('labor_payment') && $this->tableExists('con_labor_payment_logs') && $this->tableExists('con_labor_requisitions')) {
            $sql = "
                SELECT
                    'labor_payment' AS stream_key,
                    'Site Labor Payments' AS stream_label,
                    COALESCE(clr.requisition_no, CONCAT('LR-', clr.id)) AS ref_no,
                    clr.id AS ref_id,
                    DATE(COALESCE(cpl.payment_date, cpl.created_at)) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Construction') AS department_name,
                    COALESCE(clr.project_id, 0) AS project_id,
                    COALESCE(p.name, 'General Project') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'System') AS requester_name,
                    CONCAT(clr.labor_type, ' (', clr.labor_count, 'x', clr.working_days, 'd) — ', LEFT(clr.purpose, 90)) AS description,
                    COALESCE(cpl.payment_method, clr.payment_method, 'cash') AS payment_method,
                    CAST(clr.total_amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(cpl.amount AS DECIMAL(15,2)) AS paid_amount,
                    clr.status AS status,
                    CASE WHEN clr.qc_approved_by IS NOT NULL THEN 1 ELSE 0 END AS qc_audited
                FROM con_labor_payment_logs cpl
                INNER JOIN con_labor_requisitions clr ON clr.id = cpl.requisition_id
                LEFT JOIN users u ON u.id = clr.requested_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = clr.project_id
                {$branchJoin}
                WHERE cpl.amount > 0
                  AND DATE(COALESCE(cpl.payment_date, cpl.created_at)) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 6) Project Other Costs
        if ($shouldRun('project_other_cost') && $this->tableExists('project_other_costs')) {
            $sql = "
                SELECT
                    'project_other_cost' AS stream_key,
                    'Project Other Costs' AS stream_label,
                    CONCAT('POC-', poc.id) AS ref_no,
                    poc.id AS ref_id,
                    DATE(COALESCE(poc.payment_at, poc.updated_at, poc.created_at)) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Operations') AS department_name,
                    COALESCE(poc.project_id, 0) AS project_id,
                    COALESCE(p.name, 'General Project') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'System') AS requester_name,
                    CONCAT(poc.rcost_type, ' — ', LEFT(poc.purpose, 100)) AS description,
                    'cash' AS payment_method,
                    CAST(poc.request_amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(COALESCE(poc.payment_amount, poc.approved_amount, poc.request_amount) AS DECIMAL(15,2)) AS paid_amount,
                    poc.status AS status,
                    CASE WHEN poc.qc_audit_approved_id IS NOT NULL THEN 1 ELSE 0 END AS qc_audited
                FROM project_other_costs poc
                LEFT JOIN users u ON u.id = poc.created_by_id
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = poc.project_id
                {$branchJoin}
                WHERE poc.status = 'paid'
                  AND DATE(COALESCE(poc.payment_at, poc.updated_at, poc.created_at)) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 7) Office Procurement / Assets (project_extra_assets)
        if ($shouldRun('office_procurement') && $this->tableExists('project_extra_assets')) {
            $hasPaidAt = $this->columnExists('project_extra_assets', 'paid_at');
            $hasPaidAmt = $this->columnExists('project_extra_assets', 'paid_amount');
            $hasQcStatus = $this->columnExists('project_extra_assets', 'qc_audit_status');
            $dateExpr = $hasPaidAt ? "DATE(COALESCE(pea.paid_at, pea.updated_at, pea.created_at))" : "DATE(COALESCE(pea.updated_at, pea.created_at))";
            $amtExpr  = $hasPaidAmt ? "COALESCE(NULLIF(pea.paid_amount, 0), pea.estimated_cost, 0)" : "COALESCE(pea.estimated_cost, 0)";
            $qcExpr   = $hasQcStatus ? "CASE WHEN pea.qc_audit_status = 'approved' THEN 1 ELSE 0 END" : "0";
            $sql = "
                SELECT
                    'office_procurement' AS stream_key,
                    'Office Procurement / Assets' AS stream_label,
                    CONCAT('ASSET-', pea.id) AS ref_no,
                    pea.id AS ref_id,
                    {$dateExpr} AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Admin & Operations') AS department_name,
                    COALESCE(pea.project_id, 0) AS project_id,
                    COALESCE(p.name, 'Head Office') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'System') AS requester_name,
                    COALESCE(pea.item_name, 'Office Asset / Procurement') AS description,
                    'cash' AS payment_method,
                    CAST(COALESCE(pea.estimated_cost, 0) AS DECIMAL(15,2)) AS requested_amount,
                    CAST({$amtExpr} AS DECIMAL(15,2)) AS paid_amount,
                    COALESCE(pea.payment_status, 'paid') AS status,
                    {$qcExpr} AS qc_audited
                FROM project_extra_assets pea
                LEFT JOIN users u ON u.id = pea.requested_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = pea.project_id
                {$branchJoin}
                WHERE (pea.payment_status = 'paid' OR pea.overall_status = 'paid'" . ($hasPaidAmt ? " OR pea.paid_amount > 0" : "") . ")
                  AND {$dateExpr} BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 8) Client Refunds
        if ($shouldRun('client_refund') && $this->tableExists('client_refund_requests')) {
            $sql = "
                SELECT
                    'client_refund' AS stream_key,
                    'Client Refunds' AS stream_label,
                    CONCAT('REF-', crr.id) AS ref_no,
                    crr.id AS ref_id,
                    DATE(COALESCE(crr.refunded_at, crr.updated_at, crr.created_at)) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Accounts & Finance') AS department_name,
                    COALESCE(crr.project_id, 0) AS project_id,
                    COALESCE(p.name, 'General Project') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'Accounts') AS requester_name,
                    CONCAT('Client Refund (Booking #', crr.booking_id, ') — ', COALESCE(LEFT(crr.reason, 90), 'Refund')) AS description,
                    'bank' AS payment_method,
                    CAST(crr.refund_amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(crr.refund_amount AS DECIMAL(15,2)) AS paid_amount,
                    crr.status AS status,
                    0 AS qc_audited
                FROM client_refund_requests crr
                LEFT JOIN users u ON u.id = crr.requested_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = crr.project_id
                {$branchJoin}
                WHERE crr.status = 'refunded'
                  AND DATE(COALESCE(crr.refunded_at, crr.updated_at, crr.created_at)) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 9) Land Acquisition Payments (land_fund_requisitions)
        if ($shouldRun('land_payment') && $this->tableExists('land_fund_requisitions')) {
            $sql = "
                SELECT
                    'land_payment' AS stream_key,
                    'Land Acquisition Payments' AS stream_label,
                    CONCAT('LFR-', lfr.id) AS ref_no,
                    lfr.id AS ref_id,
                    DATE(COALESCE(lfr.accounts_paid_at, lfr.updated_at, lfr.created_at)) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Land Department') AS department_name,
                    COALESCE(la.project_id, 0) AS project_id,
                    COALESCE(p.name, 'Land Acquisition') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'Land Team') AS requester_name,
                    COALESCE(lfr.purpose, 'Land Fund Requisition') AS description,
                    COALESCE(lfr.payment_method, 'bank') AS payment_method,
                    CAST(lfr.amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(COALESCE(NULLIF(lfr.paid_amount, 0), lfr.amount) AS DECIMAL(15,2)) AS paid_amount,
                    lfr.accounts_status AS status,
                    0 AS qc_audited
                FROM land_fund_requisitions lfr
                LEFT JOIN land_acquisitions la ON la.id = lfr.land_acquisition_id
                LEFT JOIN users u ON u.id = lfr.requested_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = la.project_id
                {$branchJoin}
                WHERE lfr.accounts_status = 'Paid'
                  AND DATE(COALESCE(lfr.accounts_paid_at, lfr.updated_at, lfr.created_at)) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 10) Management Cashout
        if ($shouldRun('management_cashout') && $this->tableExists('management_cashout')) {
            $sql = "
                SELECT
                    'management_cashout' AS stream_key,
                    'Management Cashout' AS stream_label,
                    CONCAT('MCO-', mco.id) AS ref_no,
                    mco.id AS ref_id,
                    DATE(mco.transaction_date) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Top Management') AS department_name,
                    0 AS project_id,
                    'Management / Corporate' AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(mco.person_name, u.full_name, mco.role_name) AS requester_name,
                    CONCAT('Paid to: ', mco.paid_to, IF(mco.description IS NOT NULL AND mco.description != '', CONCAT(' — ', LEFT(mco.description, 80)), '')) AS description,
                    COALESCE(mco.payment_method, 'cash') AS payment_method,
                    CAST(mco.amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(mco.amount AS DECIMAL(15,2)) AS paid_amount,
                    mco.payment_status AS status,
                    0 AS qc_audited
                FROM management_cashout mco
                LEFT JOIN users u ON u.id = mco.created_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                {$branchJoin}
                WHERE mco.payment_status = 'paid'
                  AND DATE(mco.transaction_date) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 11) Operational Funds (con_financial_transactions)
        if ($shouldRun('operational_fund') && $this->tableExists('con_financial_transactions')) {
            $sql = "
                SELECT
                    'operational_fund' AS stream_key,
                    'Operational Funds' AS stream_label,
                    CONCAT('OPF-', cft.ref_id) AS ref_no,
                    cft.ref_id AS ref_id,
                    DATE(cft.transaction_date) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Operations') AS department_name,
                    COALESCE(cft.project_id, 0) AS project_id,
                    COALESCE(p.name, 'General Project') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'Operations') AS requester_name,
                    COALESCE(cft.notes, 'Operational Fund Disbursement') AS description,
                    COALESCE(cft.payment_method, 'cash') AS payment_method,
                    CAST(cft.amount_paid AS DECIMAL(15,2)) AS requested_amount,
                    CAST(cft.amount_paid AS DECIMAL(15,2)) AS paid_amount,
                    'paid' AS status,
                    0 AS qc_audited
                FROM con_financial_transactions cft
                LEFT JOIN users u ON u.id = cft.created_by
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = cft.project_id
                {$branchJoin}
                WHERE cft.ref_type = 'operational_fund'
                  AND cft.amount_paid > 0
                  AND DATE(cft.transaction_date) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 12) Payroll / Salaries (payslips)
        if ($shouldRun('payroll_salary') && $this->tableExists('payslips')) {
            $hasDisbAt = $this->columnExists('payslips', 'disbursed_at');
            $dateExpr = $hasDisbAt ? "DATE(COALESCE(ps.disbursed_at, ps.updated_at))" : "DATE(ps.updated_at)";
            $amtCol   = $this->columnExists('payslips', 'net_payable') ? 'ps.net_payable' : 'ps.net_salary';
            $sql = "
                SELECT
                    'payroll_salary' AS stream_key,
                    'Payroll / Salaries' AS stream_label,
                    CONCAT('SAL-', ps.id) AS ref_no,
                    ps.id AS ref_id,
                    {$dateExpr} AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'HR & Payroll') AS department_name,
                    0 AS project_id,
                    'Corporate Payroll' AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(emp.full_name, 'Employee') AS requester_name,
                    CONCAT('Salary Payslip (', COALESCE(ps.payslip_month, ''), ')') AS description,
                    'bank' AS payment_method,
                    CAST(COALESCE({$amtCol}, 0) AS DECIMAL(15,2)) AS requested_amount,
                    CAST(COALESCE({$amtCol}, 0) AS DECIMAL(15,2)) AS paid_amount,
                    ps.status AS status,
                    0 AS qc_audited
                FROM payslips ps
                LEFT JOIN employees emp ON emp.id = ps.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                {$branchJoin}
                WHERE ps.status = 'paid'
                  AND {$dateExpr} BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // 13) Project Incentives
        if ($shouldRun('project_incentive') && $this->tableExists('project_incentive_payments')) {
            $sql = "
                SELECT
                    'project_incentive' AS stream_key,
                    'Project Incentives' AS stream_label,
                    CONCAT('INC-', pip.id) AS ref_no,
                    pip.id AS ref_id,
                    DATE(COALESCE(pip.payment_date, pip.created_at)) AS txn_date,
                    COALESCE(emp.department_id, 0) AS department_id,
                    COALESCE(d.name, 'Sales & Marketing') AS department_name,
                    COALESCE(pip.project_id, 0) AS project_id,
                    COALESCE(p.name, 'Sales Project') AS project_name,
                    {$branchIdExpr} AS branch_id,
                    {$branchSelect} AS branch_name,
                    COALESCE(u.full_name, 'Sales') AS requester_name,
                    'Project Sales Incentive Disbursement' AS description,
                    COALESCE(pip.payment_method, 'bank') AS payment_method,
                    CAST(pip.amount AS DECIMAL(15,2)) AS requested_amount,
                    CAST(pip.amount AS DECIMAL(15,2)) AS paid_amount,
                    'paid' AS status,
                    0 AS qc_audited
                FROM project_incentive_payments pip
                LEFT JOIN users u ON u.id = pip.user_id
                LEFT JOIN employees emp ON emp.id = u.employee_id
                LEFT JOIN departments d ON d.id = emp.department_id
                LEFT JOIN projects p ON p.id = pip.project_id
                {$branchJoin}
                WHERE pip.amount > 0
                  AND DATE(COALESCE(pip.payment_date, pip.created_at)) BETWEEN '{$start}' AND '{$end}'
            ";
            $allRows = array_merge($allRows, $this->queryAll($sql));
        }

        // Apply post-filters accurately across all unified rows
        $filtered = array_values(array_filter($allRows, function ($r) use ($deptId, $projectId, $branchId, $methodKey) {
            if ($deptId > 0 && (int)$r['department_id'] !== $deptId) {
                return false;
            }
            if ($projectId > 0 && (int)$r['project_id'] !== $projectId) {
                return false;
            }
            if ($branchId > 0 && (int)$r['branch_id'] !== $branchId) {
                return false;
            }
            if ($methodKey !== '' && strtolower(trim($r['payment_method'] ?? '')) !== $methodKey) {
                return false;
            }
            return true;
        }));

        // Sort newest date first
        usort($filtered, function ($a, $b) {
            return strcmp($b['txn_date'] ?? '', $a['txn_date'] ?? '');
        });

        // Aggregate breakdowns
        $totalPaid = 0.0;
        $totalRequested = 0.0;
        $auditedCount = 0;
        $byDept = [];
        $byStream = [];
        $byProject = [];

        foreach ($filtered as $row) {
            $paid = (float)$row['paid_amount'];
            $req  = (float)$row['requested_amount'];
            $totalPaid += $paid;
            $totalRequested += $req;
            if (!empty($row['qc_audited'])) {
                $auditedCount++;
            }

            $dKey = $row['department_name'] ?: 'Unassigned';
            if (!isset($byDept[$dKey])) {
                $byDept[$dKey] = ['department_id' => (int)$row['department_id'], 'department_name' => $dKey, 'count' => 0, 'total_paid' => 0.0, 'total_requested' => 0.0];
            }
            $byDept[$dKey]['count']++;
            $byDept[$dKey]['total_paid'] += $paid;
            $byDept[$dKey]['total_requested'] += $req;

            $sKey = $row['stream_key'];
            if (!isset($byStream[$sKey])) {
                $byStream[$sKey] = ['stream_key' => $sKey, 'stream_label' => $row['stream_label'], 'count' => 0, 'total_paid' => 0.0];
            }
            $byStream[$sKey]['count']++;
            $byStream[$sKey]['total_paid'] += $paid;

            $pKey = $row['project_name'] ?: 'Head Office / General';
            if (!isset($byProject[$pKey])) {
                $byProject[$pKey] = ['project_name' => $pKey, 'count' => 0, 'total_paid' => 0.0];
            }
            $byProject[$pKey]['count']++;
            $byProject[$pKey]['total_paid'] += $paid;
        }

        usort($byDept, fn($a, $b) => $b['total_paid'] <=> $a['total_paid']);
        usort($byStream, fn($a, $b) => $b['total_paid'] <=> $a['total_paid']);
        usort($byProject, fn($a, $b) => $b['total_paid'] <=> $a['total_paid']);

        return [
            'summary' => [
                'total_paid'      => $totalPaid,
                'total_requested' => $totalRequested,
                'total_count'     => count($filtered),
                'audited_count'   => $auditedCount,
                'dept_count'      => count($byDept),
                'top_department'  => $byDept[0]['department_name'] ?? 'N/A',
                'top_dept_amount' => $byDept[0]['total_paid'] ?? 0.0,
                'top_stream'      => $byStream[0]['stream_label'] ?? 'N/A',
            ],
            'by_department' => $byDept,
            'by_stream'     => $byStream,
            'by_project'    => $byProject,
            'rows'          => $filtered,
        ];
    }

    // =========================================================================
    // 2. CED VS ACCOUNTS COLLECTION RECONCILIATION REPORT
    // =========================================================================

    public function getCollectionReconciliation(array $filters): array
    {
        $start        = $this->db->real_escape_string($filters['start_date']);
        $end          = $this->db->real_escape_string($filters['end_date']);
        $projectId    = (int)($filters['project_id'] ?? 0);
        $sourceFilter = trim($filters['source'] ?? '');
        $methodFilter = strtolower(trim($filters['payment_method'] ?? ''));
        $statusFilter = trim($filters['verification_status'] ?? '');

        $hasEmiDisc = $this->columnExists('lead_payments', 'is_emi_discount');
        $emiDiscCond = $hasEmiDisc ? "AND COALESCE(lp.is_emi_discount, 0) = 0" : "";

        $whereExtra = "";
        if ($projectId > 0) {
            $whereExtra .= " AND lb.project_id = {$projectId}";
        }
        if ($methodFilter !== '') {
            $m = $this->db->real_escape_string($methodFilter);
            $whereExtra .= " AND LOWER(lp.payment_method) = '{$m}'";
        }

        $sql = "
            SELECT
                lp.id,
                lp.booking_id,
                lp.payment_date,
                lp.payment_type,
                lp.amount,
                COALESCE(lp.bulk_emi_discount, 0) AS bulk_emi_discount,
                COALESCE(lp.penalty_waived, 0) AS penalty_waived,
                COALESCE(lp.waiver_status, 'none') AS waiver_status,
                lp.payment_method,
                lp.payment_status,
                lp.verification_status,
                lp.handover_status,
                lp.is_trashed,
                lp.force_verify_note,
                lp.transaction_ref,
                lp.cheque_no,
                lp.bank_name,
                COALESCE(p.name, 'Unassigned Project') AS project_name,
                COALESCE(l.full_name, 'Client') AS client_name,
                COALESCE(u.full_name, 'System') AS entered_by_name,
                COALESCE(r.name, '') AS entered_by_role,
                COALESCE(d.name, '') AS entered_by_dept,
                COALESCE(uv.full_name, '') AS verified_by_name,
                lp.verified_at,
                CASE
                    WHEN LOWER(COALESCE(r.name, '')) LIKE '%ced%' OR LOWER(COALESCE(d.name, '')) LIKE '%ced%' OR LOWER(COALESCE(d.name, '')) LIKE '%customer%' THEN 'CED'
                    WHEN LOWER(COALESCE(r.name, '')) LIKE '%account%' OR LOWER(COALESCE(d.name, '')) LIKE '%account%' THEN 'Accounts'
                    ELSE 'Sales / Other'
                END AS collection_source
            FROM lead_payments lp
            LEFT JOIN lead_bookings lb ON lb.id = lp.booking_id
            LEFT JOIN leads l ON l.id = lb.lead_id
            LEFT JOIN projects p ON p.id = lb.project_id
            LEFT JOIN users u ON u.id = lp.created_by
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN employees emp ON emp.id = u.employee_id
            LEFT JOIN departments d ON d.id = emp.department_id
            LEFT JOIN users uv ON uv.id = lp.verified_by
            WHERE DATE(lp.payment_date) BETWEEN '{$start}' AND '{$end}'
              {$emiDiscCond}
              {$whereExtra}
            ORDER BY lp.payment_date DESC, lp.id DESC
        ";

        $rawRows = $this->tableExists('lead_payments') ? $this->queryAll($sql) : [];

        // Management Cash-In
        $mgmtCashIn = 0.0;
        $mgmtCount  = 0;
        if ($this->tableExists('management_cashin') && $projectId === 0 && ($sourceFilter === '' || $sourceFilter === 'Management')) {
            $mWhere = $methodFilter !== '' ? " AND LOWER(payment_method) = '" . $this->db->real_escape_string($methodFilter) . "'" : "";
            $mRow = $this->queryOne("
                SELECT COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total
                FROM management_cashin
                WHERE payment_status = 'paid'
                  AND DATE(transaction_date) BETWEEN '{$start}' AND '{$end}'
                  {$mWhere}
            ");
            $mgmtCashIn = (float)($mRow['total'] ?? 0);
            $mgmtCount  = (int)($mRow['cnt'] ?? 0);
        }

        // Filter by source / verification_status for table while computing full reconciliation KPIs
        $kpis = [
            'verified_total'       => 0.0,
            'verified_count'       => 0,
            'pending_total'        => 0.0,
            'pending_count'        => 0,
            'handover_pending_amt' => 0.0,
            'handover_pending_cnt' => 0,
            'rejected_total'       => 0.0,
            'rejected_count'       => 0,
            'trashed_total'        => 0.0,
            'trashed_count'        => 0,
            'discounts_waivers'    => 0.0,
            'ced_entered_total'    => 0.0,
            'ced_verified_total'   => 0.0,
            'accounts_total'       => 0.0,
            'mgmt_cashin_total'    => $mgmtCashIn,
            'mgmt_cashin_count'    => $mgmtCount,
            'net_verified_cashin'  => 0.0,
        ];

        $bySource  = [];
        $byProject = [];
        $byMethod  = [];
        $tableRows = [];

        foreach ($rawRows as $row) {
            $amt       = (float)$row['amount'];
            $src       = $row['collection_source'];
            $isTrashed = (int)$row['is_trashed'] === 1;
            $vStatus   = $row['verification_status'] ?? 'pending';
            $hStatus   = $row['handover_status'] ?? null;

            if ($sourceFilter !== '' && $src !== $sourceFilter) {
                continue;
            }

            if ($isTrashed) {
                $kpis['trashed_total'] += $amt;
                $kpis['trashed_count']++;
            } else {
                $kpis['discounts_waivers'] += (float)$row['bulk_emi_discount'] + (float)$row['penalty_waived'];

                if (!isset($bySource[$src])) {
                    $bySource[$src] = [
                        'source'         => $src,
                        'total_entered'  => 0.0,
                        'verified_amt'   => 0.0,
                        'pending_amt'    => 0.0,
                        'rejected_amt'   => 0.0,
                        'count'          => 0,
                    ];
                }
                $bySource[$src]['count']++;
                $bySource[$src]['total_entered'] += $amt;

                if ($src === 'CED') {
                    $kpis['ced_entered_total'] += $amt;
                }

                if ($vStatus === 'verified' && in_array($row['payment_status'], ['paid', 'partially_paid'], true)) {
                    $kpis['verified_total'] += $amt;
                    $kpis['verified_count']++;
                    $bySource[$src]['verified_amt'] += $amt;
                    if ($src === 'CED') {
                        $kpis['ced_verified_total'] += $amt;
                    } elseif ($src === 'Accounts') {
                        $kpis['accounts_total'] += $amt;
                    }

                    $pName = $row['project_name'];
                    if (!isset($byProject[$pName])) {
                        $byProject[$pName] = ['project_name' => $pName, 'verified_amt' => 0.0, 'pending_amt' => 0.0, 'count' => 0];
                    }
                    $byProject[$pName]['verified_amt'] += $amt;
                    $byProject[$pName]['count']++;

                    $mKey = strtoupper($row['payment_method'] ?: 'CASH');
                    if (!isset($byMethod[$mKey])) {
                        $byMethod[$mKey] = ['method' => $mKey, 'total' => 0.0, 'count' => 0];
                    }
                    $byMethod[$mKey]['total'] += $amt;
                    $byMethod[$mKey]['count']++;
                } elseif ($vStatus === 'pending') {
                    $kpis['pending_total'] += $amt;
                    $kpis['pending_count']++;
                    $bySource[$src]['pending_amt'] += $amt;

                    $pName = $row['project_name'];
                    if (!isset($byProject[$pName])) {
                        $byProject[$pName] = ['project_name' => $pName, 'verified_amt' => 0.0, 'pending_amt' => 0.0, 'count' => 0];
                    }
                    $byProject[$pName]['pending_amt'] += $amt;
                    $byProject[$pName]['count']++;
                } elseif ($vStatus === 'rejected') {
                    $kpis['rejected_total'] += $amt;
                    $kpis['rejected_count']++;
                    $bySource[$src]['rejected_amt'] += $amt;
                }

                if ($hStatus === 'pending') {
                    $kpis['handover_pending_amt'] += $amt;
                    $kpis['handover_pending_cnt']++;
                }
            }

            // Status filter for drill-down table
            if ($statusFilter === 'trashed' && !$isTrashed) {
                continue;
            }
            if ($statusFilter !== '' && $statusFilter !== 'trashed' && ($isTrashed || $vStatus !== $statusFilter)) {
                continue;
            }
            $tableRows[] = $row;
        }

        $kpis['net_verified_cashin'] = $kpis['verified_total'] + $mgmtCashIn;

        usort($byProject, fn($a, $b) => $b['verified_amt'] <=> $a['verified_amt']);
        usort($byMethod, fn($a, $b) => $b['total'] <=> $a['total']);

        return [
            'kpis'       => $kpis,
            'by_source'  => array_values($bySource),
            'by_project' => $byProject,
            'by_method'  => $byMethod,
            'rows'       => $tableRows,
        ];
    }

    // =========================================================================
    // 3. REAL-TIME AUDIT RED-FLAG & EXCEPTION MONITOR
    // =========================================================================

    public function getRedFlags(array $filters): array
    {
        $start = $this->db->real_escape_string($filters['start_date']);
        $end   = $this->db->real_escape_string($filters['end_date']);

        // 1) Trashed / Deleted Payments
        $trashedPayments = $this->tableExists('lead_payments') ? $this->queryAll("
            SELECT lp.id, lp.booking_id, lp.payment_date, lp.payment_type, lp.amount, lp.payment_method,
                   lp.trashed_at, COALESCE(ut.full_name, 'Unknown') AS trashed_by_name,
                   COALESCE(p.name, 'N/A') AS project_name, COALESCE(l.full_name, 'Client') AS client_name
            FROM lead_payments lp
            LEFT JOIN lead_bookings lb ON lb.id = lp.booking_id
            LEFT JOIN leads l ON l.id = lb.lead_id
            LEFT JOIN projects p ON p.id = lb.project_id
            LEFT JOIN users ut ON ut.id = lp.trashed_by
            WHERE lp.is_trashed = 1
              AND DATE(COALESCE(lp.trashed_at, lp.payment_date)) BETWEEN '{$start}' AND '{$end}'
            ORDER BY COALESCE(lp.trashed_at, lp.payment_date) DESC
            LIMIT 100
        ") : [];

        // 2) Force-Verified Payments
        $forceVerified = $this->tableExists('lead_payments') ? $this->queryAll("
            SELECT lp.id, lp.booking_id, lp.payment_date, lp.amount, lp.payment_method,
                   lp.force_verify_note, lp.verified_at,
                   COALESCE(uv.full_name, 'Unknown') AS verified_by_name,
                   COALESCE(p.name, 'N/A') AS project_name, COALESCE(l.full_name, 'Client') AS client_name
            FROM lead_payments lp
            LEFT JOIN lead_bookings lb ON lb.id = lp.booking_id
            LEFT JOIN leads l ON l.id = lb.lead_id
            LEFT JOIN projects p ON p.id = lb.project_id
            LEFT JOIN users uv ON uv.id = lp.verified_by
            WHERE lp.is_trashed = 0
              AND lp.force_verify_note IS NOT NULL AND TRIM(lp.force_verify_note) != ''
              AND DATE(COALESCE(lp.verified_at, lp.payment_date)) BETWEEN '{$start}' AND '{$end}'
            ORDER BY lp.verified_at DESC
            LIMIT 100
        ") : [];

        // 3) Discounts & Penalty Waivers
        $waivers = $this->tableExists('lead_payments') ? $this->queryAll("
            SELECT lp.id, lp.booking_id, lp.payment_date, lp.amount,
                   COALESCE(lp.bulk_emi_discount, 0) AS bulk_emi_discount,
                   COALESCE(lp.penalty_waived, 0) AS penalty_waived,
                   lp.waiver_status, lp.waiver_reason,
                   COALESCE(ua.full_name, 'Pending') AS approved_by_name,
                   COALESCE(p.name, 'N/A') AS project_name, COALESCE(l.full_name, 'Client') AS client_name
            FROM lead_payments lp
            LEFT JOIN lead_bookings lb ON lb.id = lp.booking_id
            LEFT JOIN leads l ON l.id = lb.lead_id
            LEFT JOIN projects p ON p.id = lb.project_id
            LEFT JOIN users ua ON ua.id = lp.waiver_approved_by
            WHERE lp.is_trashed = 0
              AND (COALESCE(lp.penalty_waived, 0) > 0 OR COALESCE(lp.bulk_emi_discount, 0) > 0)
              AND DATE(lp.payment_date) BETWEEN '{$start}' AND '{$end}'
            ORDER BY lp.payment_date DESC
            LIMIT 100
        ") : [];

        // 4) Unsettled Paid Fund Requisitions / Petty Cash Advances (Open > 7 days or in period)
        $unsettledAdvances = $this->tableExists('fund_requisitions') ? $this->queryAll("
            SELECT fr.id, fr.requisition_type, fr.category, fr.amount, fr.paid_amount,
                   fr.purpose, fr.paid_at, fr.settlement_status,
                   DATEDIFF(CURDATE(), DATE(COALESCE(fr.paid_at, fr.updated_at))) AS days_open,
                   COALESCE(d.name, 'Unassigned') AS department_name,
                   COALESCE(u.full_name, 'Employee') AS requester_name
            FROM fund_requisitions fr
            LEFT JOIN users u ON u.id = fr.requested_by
            LEFT JOIN employees emp ON emp.id = u.employee_id
            LEFT JOIN departments d ON d.id = COALESCE(fr.department_id, emp.department_id)
            WHERE fr.status IN ('paid', 'partially_paid')
              AND fr.settlement_status = 'pending'
            ORDER BY days_open DESC
            LIMIT 100
        ") : [];

        // 5) Audit Savings (Bills/Requisitions where QC Approved Amount < Requested Amount)
        $auditSavings = [];
        if ($this->tableExists('vendor_payment_requests')) {
            $auditSavings = array_merge($auditSavings, $this->queryAll("
                SELECT 'Vendor Payment' AS module_name, CONCAT('VPR-', vpr.id) AS ref_no,
                       DATE(vpr.qc_approved_at) AS audit_date,
                       CAST(vpr.invoice_amount AS DECIMAL(15,2)) AS requested_amount,
                       CAST(vpr.qc_approved_amount AS DECIMAL(15,2)) AS qc_approved_amount,
                       CAST(vpr.invoice_amount - vpr.qc_approved_amount AS DECIMAL(15,2)) AS saved_amount,
                       COALESCE(vpr.qc_note, '') AS qc_note,
                       COALESCE(uq.full_name, 'QC Audit') AS audited_by
                FROM vendor_payment_requests vpr
                LEFT JOIN users uq ON uq.id = vpr.qc_approved_by_id
                WHERE vpr.qc_approved_by_id IS NOT NULL
                  AND vpr.qc_approved_amount IS NOT NULL
                  AND vpr.invoice_amount > vpr.qc_approved_amount
                  AND DATE(vpr.qc_approved_at) BETWEEN '{$start}' AND '{$end}'
            "));
        }
        if ($this->tableExists('fund_requisitions')) {
            $auditSavings = array_merge($auditSavings, $this->queryAll("
                SELECT 'Fund Requisition' AS module_name, CONCAT('FR-', fr.id) AS ref_no,
                       DATE(fr.qc_approved_at) AS audit_date,
                       CAST(fr.amount AS DECIMAL(15,2)) AS requested_amount,
                       CAST(fr.qc_approved_amount AS DECIMAL(15,2)) AS qc_approved_amount,
                       CAST(fr.amount - fr.qc_approved_amount AS DECIMAL(15,2)) AS saved_amount,
                       COALESCE(fr.qc_approval_note, '') AS qc_note,
                       COALESCE(uq.full_name, 'QC Audit') AS audited_by
                FROM fund_requisitions fr
                LEFT JOIN users uq ON uq.id = fr.qc_approved_by
                WHERE fr.qc_approved_by IS NOT NULL
                  AND fr.qc_approved_amount IS NOT NULL
                  AND fr.amount > fr.qc_approved_amount
                  AND DATE(fr.qc_approved_at) BETWEEN '{$start}' AND '{$end}'
            "));
        }
        if ($this->tableExists('con_labor_requisitions')) {
            $auditSavings = array_merge($auditSavings, $this->queryAll("
                SELECT 'Labor Bill' AS module_name, COALESCE(clr.requisition_no, CONCAT('LR-', clr.id)) AS ref_no,
                       DATE(clr.qc_approved_at) AS audit_date,
                       CAST(clr.total_amount AS DECIMAL(15,2)) AS requested_amount,
                       CAST(clr.qc_approved_amount AS DECIMAL(15,2)) AS qc_approved_amount,
                       CAST(clr.total_amount - clr.qc_approved_amount AS DECIMAL(15,2)) AS saved_amount,
                       COALESCE(clr.qc_note, '') AS qc_note,
                       COALESCE(uq.full_name, 'QC Audit') AS audited_by
                FROM con_labor_requisitions clr
                LEFT JOIN users uq ON uq.id = clr.qc_approved_by
                WHERE clr.qc_approved_by IS NOT NULL
                  AND clr.qc_approved_amount IS NOT NULL
                  AND clr.total_amount > clr.qc_approved_amount
                  AND DATE(clr.qc_approved_at) BETWEEN '{$start}' AND '{$end}'
            "));
        }
        usort($auditSavings, fn($a, $b) => strcmp($b['audit_date'] ?? '', $a['audit_date'] ?? ''));

        $totalTrashedAmt   = array_sum(array_map(fn($r) => (float)$r['amount'], $trashedPayments));
        $totalWaiverAmt    = array_sum(array_map(fn($r) => (float)$r['bulk_emi_discount'] + (float)$r['penalty_waived'], $waivers));
        $totalUnsettledAmt = array_sum(array_map(fn($r) => (float)($r['paid_amount'] ?: $r['amount']), $unsettledAdvances));
        $totalSavedAmt     = array_sum(array_map(fn($r) => (float)$r['saved_amount'], $auditSavings));

        return [
            'summary' => [
                'trashed_count'     => count($trashedPayments),
                'trashed_amount'    => $totalTrashedAmt,
                'force_verify_cnt'  => count($forceVerified),
                'waiver_count'      => count($waivers),
                'waiver_amount'     => $totalWaiverAmt,
                'unsettled_count'   => count($unsettledAdvances),
                'unsettled_amount'  => $totalUnsettledAmt,
                'savings_count'     => count($auditSavings),
                'savings_amount'    => $totalSavedAmt,
            ],
            'trashed_payments'   => $trashedPayments,
            'force_verified'     => $forceVerified,
            'waivers'            => $waivers,
            'unsettled_advances' => $unsettledAdvances,
            'audit_savings'      => $auditSavings,
        ];
    }

    // =========================================================================
    // 4. WEEKLY / MONTHLY EXECUTIVE AUDIT PACK
    // =========================================================================

    public function getExecutiveAuditPack(array $filters): array
    {
        $collection = $this->getCollectionReconciliation($filters);
        $cashout    = $this->getDeptCashoutReport($filters);
        $redFlags   = $this->getRedFlags($filters);

        $start = $this->db->real_escape_string($filters['start_date']);
        $end   = $this->db->real_escape_string($filters['end_date']);

        // Audit Throughput across all QC-audited modules in period
        $throughput = [];
        $modules = [
            ['Vendor Payments', 'vendor_payment_requests', 'qc_approved_by_id', 'qc_approved_at'],
            ['Contractor Bills', 'contractor_bill_requests', 'qc_approved_by_id', 'qc_approved_at'],
            ['Fund Requisitions', 'fund_requisitions', 'qc_approved_by', 'qc_approved_at'],
            ['General Cashouts', 'cashout_requests', 'qc_approved_by_id', 'qc_approved_at'],
            ['Labor Requisitions', 'con_labor_requisitions', 'qc_approved_by', 'qc_approved_at'],
            ['Project Other Costs', 'project_other_costs', 'qc_audit_approved_id', 'qc_audit_approved_at'],
            ['Purchase Orders', 'purchase_orders', 'qc_approved_by_id', 'qc_approved_at'],
        ];

        $totalAudited = 0;
        foreach ($modules as [$label, $tbl, $byCol, $atCol]) {
            if ($this->tableExists($tbl) && $this->columnExists($tbl, $byCol) && $this->columnExists($tbl, $atCol)) {
                $r = $this->queryOne("
                    SELECT COUNT(*) AS cnt
                    FROM `{$tbl}`
                    WHERE `{$byCol}` IS NOT NULL
                      AND DATE(`{$atCol}`) BETWEEN '{$start}' AND '{$end}'
                ");
                $cnt = (int)($r['cnt'] ?? 0);
                $totalAudited += $cnt;
                $throughput[] = ['module' => $label, 'audited_count' => $cnt];
            }
        }

        $netFlow = $collection['kpis']['net_verified_cashin'] - $cashout['summary']['total_paid'];

        return [
            'collection'    => $collection,
            'cashout'       => $cashout,
            'red_flags'     => $redFlags,
            'throughput'    => $throughput,
            'total_audited' => $totalAudited,
            'net_cashflow'  => $netFlow,
        ];
    }
}
