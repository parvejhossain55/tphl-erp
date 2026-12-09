<?php
require_once __DIR__ . '/../models/AuditReportModel.php';

class AuditReportController extends Controller
{
    protected $db;
    protected AuditReportModel $model;

    public function __construct($db)
    {
        $this->db = $db;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        checkLogin();

        $this->model = new AuditReportModel($this->db);
        $this->model->ensurePermissionsExist();
    }

    /**
     * Pure Role-Permission guard (no hardcoded department/role lists).
     * Super Admin (Role 1) is the only safety fallback.
     */
    private function requirePermission(string $permissionName): void
    {
        $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
        if (!hasPermission($permissionName) && $roleId !== 1) {
            setError("Access Denied: You need the '{$permissionName}' permission to access this report.");
            header('Location: ' . $GLOBALS['base_url'] . '/home');
            exit;
        }
    }

    private function extractFilters(): array
    {
        $periodData = AuditReportModel::resolvePeriod($_GET);
        return [
            'period'              => $periodData['period'],
            'start_date'          => $periodData['start_date'],
            'end_date'            => $periodData['end_date'],
            'period_label'        => $periodData['label'],
            'department_id'       => (int)($_GET['department_id'] ?? 0),
            'project_id'          => (int)($_GET['project_id'] ?? 0),
            'branch_id'           => (int)($_GET['branch_id'] ?? 0),
            'stream'              => trim($_GET['stream'] ?? ''),
            'payment_method'      => trim($_GET['payment_method'] ?? ''),
            'source'              => trim($_GET['source'] ?? ''),
            'verification_status' => trim($_GET['verification_status'] ?? ''),
        ];
    }

    private function sendExcelHeaders(string $filename): void
    {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for clean Bengali / BDT rendering in Excel
    }

    // =========================================================================
    // 1. DEPARTMENT-WISE & PROJECT-WISE CASHOUT AUDIT REPORT
    // =========================================================================

    public function deptCashout()
    {
        $this->requirePermission('Audit Dept Cashout Report');
        $filters = $this->extractFilters();
        $data    = $this->model->getDeptCashoutReport($filters);
        $options = $this->model->getFilterOptions();

        return $this->view('qc-audit/dept-cashout-report', [
            'current_route' => 'audit-dept-cashout',
            'page_title'    => 'Department-Wise Cashout Audit Report',
            'filters'       => $filters,
            'data'          => $data,
            'options'       => $options,
        ]);
    }

    public function printDeptCashout()
    {
        $this->requirePermission('Audit Dept Cashout Report');
        $filters = $this->extractFilters();
        $data    = $this->model->getDeptCashoutReport($filters);
        $printedBy = $_SESSION['user']['full_name'] ?? 'Audit User';

        include dirname(__DIR__) . '/views/qc-audit/print-dept-cashout.php';
        exit;
    }

    public function exportDeptCashout()
    {
        $this->requirePermission('Audit Dept Cashout Report');
        $filters = $this->extractFilters();
        $data    = $this->model->getDeptCashoutReport($filters);

        $filename = 'Dept_Cashout_Audit_' . $filters['start_date'] . '_to_' . $filters['end_date'] . '.xls';
        $this->sendExcelHeaders($filename);

        echo '<table border="1" cellspacing="0" cellpadding="5" style="border-collapse:collapse; font-family:Calibri,Arial,sans-serif; font-size:11pt;">';
        echo '<tr><th colspan="10" style="background:#0f172a; color:#ffffff; font-size:14pt; text-align:left; padding:8px;">Department-Wise Cashout Audit Report — ' . htmlspecialchars($filters['period_label']) . ' (Generated ' . date('d M Y h:i A') . ')</th></tr>';

        // Summary by Department
        echo '<tr><th colspan="10" style="background:#334155; color:#ffffff; text-align:left;">1. Department-Wise Summary</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Department</th><th>Transactions</th><th>Requested (BDT)</th><th>Paid (BDT)</th><th>% Share</th><th colspan="5"></th></tr>';
        $grand = max(1, (float)$data['summary']['total_paid']);
        foreach ($data['by_department'] as $d) {
            $pct = number_format(($d['total_paid'] / $grand) * 100, 1) . '%';
            echo '<tr>';
            echo '<td>' . htmlspecialchars($d['department_name']) . '</td>';
            echo '<td style="text-align:center;">' . (int)$d['count'] . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$d['total_requested'], 2) . '</td>';
            echo '<td style="text-align:right; font-weight:bold;">' . number_format((float)$d['total_paid'], 2) . '</td>';
            echo '<td style="text-align:right;">' . $pct . '</td>';
            echo '<td colspan="5"></td>';
            echo '</tr>';
        }
        echo '<tr style="background:#f8fafc; font-weight:bold;"><td>GRAND TOTAL</td><td style="text-align:center;">' . (int)$data['summary']['total_count'] . '</td><td style="text-align:right;">' . number_format((float)$data['summary']['total_requested'], 2) . '</td><td style="text-align:right;">' . number_format((float)$data['summary']['total_paid'], 2) . '</td><td style="text-align:right;">100.0%</td><td colspan="5"></td></tr>';

        // Detailed Transactions
        echo '<tr><td colspan="10">&nbsp;</td></tr>';
        echo '<tr><th colspan="10" style="background:#334155; color:#ffffff; text-align:left;">2. Detailed Cashout Ledger</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Date</th><th>Ref No</th><th>Stream</th><th>Department</th><th>Project</th><th>Branch</th><th>Requester</th><th>Description</th><th>Method</th><th>Paid (BDT)</th></tr>';
        foreach ($data['rows'] as $r) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($r['txn_date'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['ref_no'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['stream_label'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['department_name'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['project_name'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['branch_name'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['requester_name'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['description'] ?? '') . '</td>';
            echo '<td>' . strtoupper(htmlspecialchars($r['payment_method'] ?? '')) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$r['paid_amount'], 2) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        exit;
    }

    // =========================================================================
    // 2. CED VS ACCOUNTS COLLECTION RECONCILIATION REPORT
    // =========================================================================

    public function collectionReconciliation()
    {
        $this->requirePermission('Audit Collection Report');
        $filters = $this->extractFilters();
        $data    = $this->model->getCollectionReconciliation($filters);
        $options = $this->model->getFilterOptions();

        return $this->view('qc-audit/collection-reconciliation', [
            'current_route' => 'audit-collection-report',
            'page_title'    => 'CED vs Accounts Collection Reconciliation',
            'filters'       => $filters,
            'data'          => $data,
            'options'       => $options,
        ]);
    }

    public function printCollectionReconciliation()
    {
        $this->requirePermission('Audit Collection Report');
        $filters   = $this->extractFilters();
        $data      = $this->model->getCollectionReconciliation($filters);
        $printedBy = $_SESSION['user']['full_name'] ?? 'Audit User';

        include dirname(__DIR__) . '/views/qc-audit/print-collection-reconciliation.php';
        exit;
    }

    public function exportCollectionReconciliation()
    {
        $this->requirePermission('Audit Collection Report');
        $filters = $this->extractFilters();
        $data    = $this->model->getCollectionReconciliation($filters);

        $filename = 'Collection_Reconciliation_Audit_' . $filters['start_date'] . '_to_' . $filters['end_date'] . '.xls';
        $this->sendExcelHeaders($filename);

        $k = $data['kpis'];
        echo '<table border="1" cellspacing="0" cellpadding="5" style="border-collapse:collapse; font-family:Calibri,Arial,sans-serif; font-size:11pt;">';
        echo '<tr><th colspan="11" style="background:#0f172a; color:#ffffff; font-size:14pt; text-align:left; padding:8px;">CED vs Accounts Collection Reconciliation — ' . htmlspecialchars($filters['period_label']) . ' (Generated ' . date('d M Y h:i A') . ')</th></tr>';

        echo '<tr><th colspan="11" style="background:#334155; color:#ffffff; text-align:left;">1. Reconciliation Summary</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Metric</th><th>Amount (BDT)</th><th>Count</th><th colspan="8">Notes</th></tr>';
        echo '<tr><td>Verified Client Collection</td><td style="text-align:right; font-weight:bold;">' . number_format($k['verified_total'], 2) . '</td><td style="text-align:center;">' . $k['verified_count'] . '</td><td colspan="8">Active verified payments (excludes trashed & EMI discounts)</td></tr>';
        echo '<tr><td>Management Cash-In</td><td style="text-align:right;">' . number_format($k['mgmt_cashin_total'], 2) . '</td><td style="text-align:center;">' . $k['mgmt_cashin_count'] . '</td><td colspan="8">Paid management cash-in</td></tr>';
        echo '<tr style="background:#ecfdf5; font-weight:bold;"><td>NET VERIFIED CASH-IN</td><td style="text-align:right;">' . number_format($k['net_verified_cashin'], 2) . '</td><td style="text-align:center;">' . ($k['verified_count'] + $k['mgmt_cashin_count']) . '</td><td colspan="8">Matches Central Statement V2 Cash-In</td></tr>';
        echo '<tr><td>Pending Verification</td><td style="text-align:right;">' . number_format($k['pending_total'], 2) . '</td><td style="text-align:center;">' . $k['pending_count'] . '</td><td colspan="8">Entered but not yet verified by Accounts</td></tr>';
        echo '<tr><td>Handover Pending</td><td style="text-align:right;">' . number_format($k['handover_pending_amt'], 2) . '</td><td style="text-align:center;">' . $k['handover_pending_cnt'] . '</td><td colspan="8">Awaiting cash/cheque handover approval</td></tr>';
        echo '<tr><td>Rejected Payments</td><td style="text-align:right;">' . number_format($k['rejected_total'], 2) . '</td><td style="text-align:center;">' . $k['rejected_count'] . '</td><td colspan="8">Rejected during verification</td></tr>';
        echo '<tr><td>Trashed / Deleted Payments</td><td style="text-align:right;">' . number_format($k['trashed_total'], 2) . '</td><td style="text-align:center;">' . $k['trashed_count'] . '</td><td colspan="8">Soft-deleted entries (Audit review recommended)</td></tr>';
        echo '<tr><td>Discounts & Penalty Waivers</td><td style="text-align:right;">' . number_format($k['discounts_waivers'], 2) . '</td><td style="text-align:center;">-</td><td colspan="8">Bulk EMI discounts + penalty waivers</td></tr>';

        echo '<tr><td colspan="11">&nbsp;</td></tr>';
        echo '<tr><th colspan="11" style="background:#334155; color:#ffffff; text-align:left;">2. Detailed Collection Audit Trail</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Date</th><th>Pay ID</th><th>Source</th><th>Project</th><th>Client</th><th>Type</th><th>Method</th><th>Amount (BDT)</th><th>Verification</th><th>Entered By</th><th>Verified By</th></tr>';
        foreach ($data['rows'] as $r) {
            $status = ((int)$r['is_trashed'] === 1) ? 'TRASHED' : strtoupper($r['verification_status'] ?? 'PENDING');
            echo '<tr>';
            echo '<td>' . htmlspecialchars($r['payment_date'] ?? '') . '</td>';
            echo '<td>#' . (int)$r['id'] . '</td>';
            echo '<td>' . htmlspecialchars($r['collection_source'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['project_name'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['client_name'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['payment_type'] ?? '') . '</td>';
            echo '<td>' . strtoupper(htmlspecialchars($r['payment_method'] ?? '')) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$r['amount'], 2) . '</td>';
            echo '<td>' . $status . '</td>';
            echo '<td>' . htmlspecialchars($r['entered_by_name'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($r['verified_by_name'] ?? '') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        exit;
    }

    // =========================================================================
    // 3. REAL-TIME AUDIT RED-FLAG & EXCEPTION MONITOR
    // =========================================================================

    public function redFlagMonitor()
    {
        $this->requirePermission('Audit Red-Flag Monitor');
        $filters = $this->extractFilters();
        $data    = $this->model->getRedFlags($filters);

        return $this->view('qc-audit/red-flag-monitor', [
            'current_route' => 'audit-red-flags',
            'page_title'    => 'Audit Red-Flag & Exception Monitor',
            'filters'       => $filters,
            'data'          => $data,
        ]);
    }

    public function exportRedFlags()
    {
        $this->requirePermission('Audit Red-Flag Monitor');
        $filters = $this->extractFilters();
        $data    = $this->model->getRedFlags($filters);

        $filename = 'Audit_Red_Flags_' . $filters['start_date'] . '_to_' . $filters['end_date'] . '.xls';
        $this->sendExcelHeaders($filename);

        echo '<table border="1" cellspacing="0" cellpadding="5" style="border-collapse:collapse; font-family:Calibri,Arial,sans-serif; font-size:11pt;">';
        echo '<tr><th colspan="7" style="background:#7f1d1d; color:#ffffff; font-size:14pt; text-align:left; padding:8px;">Audit Exception & Red-Flag Report — ' . htmlspecialchars($filters['period_label']) . '</th></tr>';

        echo '<tr><th colspan="7" style="background:#334155; color:#ffffff; text-align:left;">1. Unsettled Advances / Petty Cash</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Ref</th><th>Department</th><th>Requester</th><th>Category</th><th>Paid Date</th><th>Days Open</th><th>Paid Amount (BDT)</th></tr>';
        foreach ($data['unsettled_advances'] as $u) {
            echo '<tr><td>FR-' . (int)$u['id'] . '</td><td>' . htmlspecialchars($u['department_name']) . '</td><td>' . htmlspecialchars($u['requester_name']) . '</td><td>' . htmlspecialchars($u['category']) . '</td><td>' . htmlspecialchars(substr((string)$u['paid_at'], 0, 10)) . '</td><td style="text-align:center;">' . (int)$u['days_open'] . '</td><td style="text-align:right;">' . number_format((float)($u['paid_amount'] ?: $u['amount']), 2) . '</td></tr>';
        }

        echo '<tr><td colspan="7">&nbsp;</td></tr>';
        echo '<tr><th colspan="7" style="background:#334155; color:#ffffff; text-align:left;">2. Trashed / Deleted Client Payments</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Pay ID</th><th>Project</th><th>Client</th><th>Payment Date</th><th>Trashed At</th><th>Trashed By</th><th>Amount (BDT)</th></tr>';
        foreach ($data['trashed_payments'] as $t) {
            echo '<tr><td>#' . (int)$t['id'] . '</td><td>' . htmlspecialchars($t['project_name']) . '</td><td>' . htmlspecialchars($t['client_name']) . '</td><td>' . htmlspecialchars($t['payment_date']) . '</td><td>' . htmlspecialchars((string)$t['trashed_at']) . '</td><td>' . htmlspecialchars($t['trashed_by_name']) . '</td><td style="text-align:right;">' . number_format((float)$t['amount'], 2) . '</td></tr>';
        }

        echo '<tr><td colspan="7">&nbsp;</td></tr>';
        echo '<tr><th colspan="7" style="background:#065f46; color:#ffffff; text-align:left;">3. Audit Cost Savings (QC Reduced Bills)</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Module</th><th>Ref No</th><th>Audit Date</th><th>Requested (BDT)</th><th>QC Approved (BDT)</th><th>Saved (BDT)</th><th>Audited By</th></tr>';
        foreach ($data['audit_savings'] as $s) {
            echo '<tr><td>' . htmlspecialchars($s['module_name']) . '</td><td>' . htmlspecialchars($s['ref_no']) . '</td><td>' . htmlspecialchars($s['audit_date']) . '</td><td style="text-align:right;">' . number_format((float)$s['requested_amount'], 2) . '</td><td style="text-align:right;">' . number_format((float)$s['qc_approved_amount'], 2) . '</td><td style="text-align:right; font-weight:bold;">' . number_format((float)$s['saved_amount'], 2) . '</td><td>' . htmlspecialchars($s['audited_by']) . '</td></tr>';
        }
        echo '</table>';
        exit;
    }

    // =========================================================================
    // 4. WEEKLY / MONTHLY EXECUTIVE AUDIT PACK
    // =========================================================================

    public function executivePack()
    {
        $this->requirePermission('Audit Executive Pack Export');
        $filters = $this->extractFilters();
        $pack    = $this->model->getExecutiveAuditPack($filters);

        return $this->view('qc-audit/executive-audit-pack', [
            'current_route' => 'audit-executive-pack',
            'page_title'    => 'Weekly / Monthly Executive Audit Pack',
            'filters'       => $filters,
            'pack'          => $pack,
        ]);
    }

    public function printExecutivePack()
    {
        $this->requirePermission('Audit Executive Pack Export');
        $filters   = $this->extractFilters();
        $pack      = $this->model->getExecutiveAuditPack($filters);
        $printedBy = $_SESSION['user']['full_name'] ?? 'Audit Head';

        include dirname(__DIR__) . '/views/qc-audit/print-executive-pack.php';
        exit;
    }

    public function exportExecutivePack()
    {
        $this->requirePermission('Audit Executive Pack Export');
        $filters = $this->extractFilters();
        $pack    = $this->model->getExecutiveAuditPack($filters);

        $filename = 'Executive_Audit_Pack_' . $filters['start_date'] . '_to_' . $filters['end_date'] . '.xls';
        $this->sendExcelHeaders($filename);

        $ck = $pack['collection']['kpis'];
        $cs = $pack['cashout']['summary'];
        $rf = $pack['red_flags']['summary'];

        echo '<table border="1" cellspacing="0" cellpadding="6" style="border-collapse:collapse; font-family:Calibri,Arial,sans-serif; font-size:11pt;">';
        echo '<tr><th colspan="5" style="background:#0f172a; color:#ffffff; font-size:15pt; text-align:left; padding:10px;">TPHL Executive Internal Audit Pack — ' . htmlspecialchars($filters['period_label']) . ' (Generated ' . date('d M Y h:i A') . ')</th></tr>';

        echo '<tr><th colspan="5" style="background:#1e3a8a; color:#ffffff; text-align:left;">A. Executive Financial Snapshot</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Metric</th><th>Amount (BDT)</th><th>Count</th><th colspan="2">Remark</th></tr>';
        echo '<tr><td>Total Verified Cash-In (CED + Accounts + Mgmt)</td><td style="text-align:right; font-weight:bold;">' . number_format($ck['net_verified_cashin'], 2) . '</td><td style="text-align:center;">' . ($ck['verified_count'] + $ck['mgmt_cashin_count']) . '</td><td colspan="2">Pending Verification: ' . number_format($ck['pending_total'], 2) . '</td></tr>';
        echo '<tr><td>Total Cash-Out (All Departments & Streams)</td><td style="text-align:right; font-weight:bold;">' . number_format($cs['total_paid'], 2) . '</td><td style="text-align:center;">' . $cs['total_count'] . '</td><td colspan="2">Top Dept: ' . htmlspecialchars($cs['top_department']) . '</td></tr>';
        echo '<tr style="background:#f8fafc; font-weight:bold;"><td>Net Cash Flow (In - Out)</td><td style="text-align:right;">' . number_format($pack['net_cashflow'], 2) . '</td><td style="text-align:center;">-</td><td colspan="2">Period net position</td></tr>';
        echo '<tr><td>Audit Cost Savings (QC Reduced Amounts)</td><td style="text-align:right; font-weight:bold; color:#047857;">' . number_format($rf['savings_amount'], 2) . '</td><td style="text-align:center;">' . $rf['savings_count'] . '</td><td colspan="2">Direct savings from QC audit review</td></tr>';
        echo '<tr><td>Open Unsettled Advances / Petty Cash</td><td style="text-align:right; color:#b91c1c;">' . number_format($rf['unsettled_amount'], 2) . '</td><td style="text-align:center;">' . $rf['unsettled_count'] . '</td><td colspan="2">Paid requisitions pending settlement</td></tr>';

        echo '<tr><td colspan="5">&nbsp;</td></tr>';
        echo '<tr><th colspan="5" style="background:#334155; color:#ffffff; text-align:left;">B. Department-Wise Cashout Breakdown</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Department</th><th>Transactions</th><th>Requested (BDT)</th><th>Paid (BDT)</th><th>% Share</th></tr>';
        $grand = max(1, (float)$cs['total_paid']);
        foreach ($pack['cashout']['by_department'] as $d) {
            echo '<tr><td>' . htmlspecialchars($d['department_name']) . '</td><td style="text-align:center;">' . (int)$d['count'] . '</td><td style="text-align:right;">' . number_format((float)$d['total_requested'], 2) . '</td><td style="text-align:right;">' . number_format((float)$d['total_paid'], 2) . '</td><td style="text-align:right;">' . number_format(($d['total_paid'] / $grand) * 100, 1) . '%</td></tr>';
        }

        echo '<tr><td colspan="5">&nbsp;</td></tr>';
        echo '<tr><th colspan="5" style="background:#334155; color:#ffffff; text-align:left;">C. Collection Source Reconciliation (CED vs Accounts)</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th>Source</th><th>Total Entered</th><th>Verified</th><th>Pending</th><th>Rejected</th></tr>';
        foreach ($pack['collection']['by_source'] as $s) {
            echo '<tr><td>' . htmlspecialchars($s['source']) . '</td><td style="text-align:right;">' . number_format((float)$s['total_entered'], 2) . '</td><td style="text-align:right;">' . number_format((float)$s['verified_amt'], 2) . '</td><td style="text-align:right;">' . number_format((float)$s['pending_amt'], 2) . '</td><td style="text-align:right;">' . number_format((float)$s['rejected_amt'], 2) . '</td></tr>';
        }

        echo '<tr><td colspan="5">&nbsp;</td></tr>';
        echo '<tr><th colspan="5" style="background:#334155; color:#ffffff; text-align:left;">D. QC & Internal Audit Throughput</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;"><th colspan="3">Module</th><th colspan="2">Items Audited in Period</th></tr>';
        foreach ($pack['throughput'] as $t) {
            echo '<tr><td colspan="3">' . htmlspecialchars($t['module']) . '</td><td colspan="2" style="text-align:center;">' . (int)$t['audited_count'] . '</td></tr>';
        }
        echo '<tr style="font-weight:bold;"><td colspan="3">TOTAL AUDITED ITEMS</td><td colspan="2" style="text-align:center;">' . (int)$pack['total_audited'] . '</td></tr>';
        echo '</table>';
        exit;
    }
}
