<?php

require_once __DIR__ . '/../models/ExpenseAnalytics.php';

class ExpenseAnalyticsController extends Controller
{
    protected $db;
    protected $model;

    public function __construct($db)
    {
        $this->db = $db;
        $this->model = new ExpenseAnalytics($this->db);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user']['id'])) {
            header("Location: {$GLOBALS['base_url']}/login");
            exit;
        }

        // Enforce strict Role Permission: Admin (1), Super Admin (3), Accounts (6), Accounts Head (30), Role 20, Role 32, Purchase Head (17)
        // Explicitly exclude Role 33 (Chief Officer)
        $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $allowedRoles = [1, 3, 6, 30, 20, 32, 17];

        $isStrictRbac = class_exists('AuthMiddleware') && AuthMiddleware::isStrictUser();
        $hasRbacAccess = $isStrictRbac
            || (class_exists('AuthMiddleware') && AuthMiddleware::hasDynamicControllerAccess('ExpenseAnalyticsController'));

        if (!$isStrictRbac && in_array($roleId, [33, 34, 35], true)) {
            $_SESSION['flash_error'] = "Access denied: You are not authorized for Expense Analytics.";
            header("Location: {$GLOBALS['base_url']}/home");
            exit;
        }

        if (!$hasRbacAccess && !in_array($roleId, $allowedRoles, true)) {
            $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
            $isAllowedName = (strpos($roleName, 'account') !== false || strpos($roleName, 'purchase team leader') !== false);
            if (!$isAllowedName) {
                $_SESSION['flash_error'] = "Access denied: You do not have permission to view Expense Analytics.";
                header("Location: {$GLOBALS['base_url']}/home");
                exit;
            }
        }
    }

    /**
     * Expense Analytics Dashboard Index
     */
    public function index()
    {
        $projectId = $_GET['project_id'] ?? '';
        $branchId  = $_GET['branch_id'] ?? '';
        $fromDate  = $_GET['from_date'] ?? '';
        $toDate    = $_GET['to_date'] ?? '';
        $moduleKey = $_GET['module'] ?? '';
        $search    = $_GET['search'] ?? '';

        $filters = [
            'project_id' => $projectId,
            'branch_id'  => $branchId,
            'from_date'  => $fromDate,
            'to_date'    => $toDate,
            'module'     => $moduleKey,
            'search'     => $search
        ];

        // 1. Fetch 5-per-row Module Cards data
        $moduleCards = $this->model->getModuleExpenseCards($fromDate, $toDate, $projectId);

        // 2. Project-wise Cost Summary & KPIs
        $projectSummary = $this->model->getProjectCostSummary($projectId, $fromDate, $toDate);

        // 3. Highest Cost Project Highlight & Leaderboard
        $topProjectsData = $this->model->getTopExpenseProjects(5, $fromDate, $toDate);

        // 4. Office Branch Cost Summary (for non-project overhead)
        $officeBranchesList = $this->model->getOfficeBranchesList();
        $branchSummary      = $this->model->getOfficeBranchCostSummary($fromDate, $toDate, $branchId);

        // 5. Dropdown Projects List
        $projectsList = $this->model->getAllProjectsList();

        // 6. ApexCharts Paid vs Due Data
        $chartData = $this->model->getChartPaidVsDueData($fromDate, $toDate, $projectId);

        $this->view("analytics/expense-analytics", [
            "current_route"      => "expense-analytics",
            "page_title"         => "Expense Analytics Dashboard",
            "filters"            => $filters,
            "moduleCards"        => $moduleCards,
            "projectSummary"     => $projectSummary,
            "topProjectsData"    => $topProjectsData,
            "officeBranchesList" => $officeBranchesList,
            "branchSummary"      => $branchSummary,
            "projectsList"       => $projectsList,
            "chartData"          => $chartData
        ]);
    }

    /**
     * Server-side AJAX Data for Detailed Expense Ledger DataTable
     */
    public function getLedgerAjax()
    {
        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');

        $draw   = isset($_REQUEST['draw']) ? (int)$_REQUEST['draw'] : 1;
        $start  = isset($_REQUEST['start']) ? (int)$_REQUEST['start'] : 0;
        $length = isset($_REQUEST['length']) ? (int)$_REQUEST['length'] : 25;
        if ($length < 0) {
            $length = 10000;
        }
        
        $search = $_POST['search']['value'] ?? ($_GET['search'] ?? ($_REQUEST['search']['value'] ?? ''));

        $projectId = $_REQUEST['project_id'] ?? '';
        $branchId  = $_REQUEST['branch_id'] ?? '';
        $fromDate  = $_REQUEST['from_date'] ?? '';
        $toDate    = $_REQUEST['to_date'] ?? '';
        $moduleKey = $_REQUEST['module'] ?? '';

        $filters = [
            'project_id' => $projectId,
            'branch_id'  => $branchId,
            'from_date'  => $fromDate,
            'to_date'    => $toDate,
            'module'     => $moduleKey,
            'search'     => $search
        ];

        $result = $this->model->getExpenseLedgerPaginated($filters, $start, $length, $search);

        $rows = [];
        $sl = $start + 1;

        foreach ($result['data'] as $r) {
            $projName = !empty($r['project_name']) ? $r['project_name'] : 'Without Project / General';
            $isWithoutProj = empty($r['project_name']) || empty($r['project_id']);
            
            $statusStr = strtolower($r['status'] ?? '');
            $statusBadge = 'bg-secondary';
            if (in_array($statusStr, ['approved', 'management_approved', 'qc_approved'])) $statusBadge = 'bg-primary';
            elseif (in_array($statusStr, ['paid', 'fully_paid', 'labor_disbursed'])) $statusBadge = 'bg-success';
            elseif (in_array($statusStr, ['partially_paid'])) $statusBadge = 'bg-info text-dark';
            elseif (in_array($statusStr, ['pending', 'submitted', 'draft', 'pending_dept', 'pending_qc', 'pending_hr', 'pending_accounts', ''])) $statusBadge = 'bg-warning text-dark';
            elseif (in_array($statusStr, ['rejected'])) $statusBadge = 'bg-danger';

            $scopeHtml = '';
            if ($isWithoutProj) {
                $scopeHtml = '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle extra-small d-block mb-1">
                                <i class="fa-solid fa-layer-group me-1"></i> Without Project / General
                              </span>';
                if (!empty($r['branch_name']) && $r['branch_name'] !== 'Unassigned / Central') {
                    $scopeHtml .= '<span class="badge bg-info-subtle text-info border border-info-subtle extra-small fw-semibold d-inline-block">
                                     <i class="fa-solid fa-location-dot me-1"></i> ' . htmlspecialchars($r['branch_name']) . '
                                   </span>';
                }
            } else {
                $scopeHtml = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle extra-small fw-semibold">
                                <i class="fa-solid fa-building me-1"></i> ' . htmlspecialchars($projName) . '
                              </span>';
            }

            $dateFormatted = !empty($r['created_at']) ? date('d-m-Y', strtotime($r['created_at'])) : '-';

            $payeeHtml = '<div class="fw-bold text-dark text-truncate" style="max-width: 180px;" title="' . htmlspecialchars($r['payee_name'] ?? '') . '">'
                       . htmlspecialchars($r['payee_name'] ?? '-') . '</div>'
                       . '<span class="extra-small text-muted">' . htmlspecialchars($r['payee_type'] ?? '-') . '</span>';

            $purposeHtml = '<div class="text-truncate" style="max-width: 220px;" title="' . htmlspecialchars($r['purpose_title'] ?? '') . '">'
                         . htmlspecialchars($r['purpose_title'] ?? '-') . '</div>';

            $reqFormatted = '৳ ' . number_format((float)($r['req_amount'] ?? 0), 2);
            $appFormatted = '৳ ' . number_format((float)($r['approved_amount'] ?? 0), 2);
            $paidFormatted = '<span class="fw-bold text-success">৳ ' . number_format((float)($r['paid_amount'] ?? 0), 2) . '</span>';
            $dueFormatted = '<span class="fw-bold text-danger">৳ ' . number_format((float)($r['due_amount'] ?? 0), 2) . '</span>';

            $statusFormatted = '<span class="badge ' . $statusBadge . ' extra-small rounded-pill">'
                             . htmlspecialchars(ucfirst(str_replace('_', ' ', $r['status'] ?? 'pending')))
                             . '</span>';

            $rows[] = [
                '<span class="text-muted fw-semibold">' . $sl++ . '</span>',
                '<span class="text-nowrap text-muted">' . $dateFormatted . '</span>',
                '<span class="badge bg-light text-dark border extra-small">' . htmlspecialchars($r['module_name'] ?? '') . '</span>',
                $scopeHtml,
                $payeeHtml,
                $purposeHtml,
                '<div class="text-end fw-semibold text-dark text-nowrap">' . $reqFormatted . '</div>',
                '<div class="text-end text-muted text-nowrap">' . $appFormatted . '</div>',
                '<div class="text-end text-nowrap">' . $paidFormatted . '</div>',
                '<div class="text-end text-nowrap">' . $dueFormatted . '</div>',
                '<div class="text-center text-nowrap">' . $statusFormatted . '</div>'
            ];
        }

        echo json_encode([
            "draw"            => $draw,
            "recordsTotal"    => $result['total'],
            "recordsFiltered" => $result['filtered'],
            "data"            => $rows
        ]);
        exit;
    }

    /**
     * Export Statement to Excel (.xlsx)
     */
    public function exportExcel()
    {
        if (ob_get_level()) {
            ob_end_clean();
        }

        $projectId = $_GET['project_id'] ?? '';
        $branchId  = $_GET['branch_id'] ?? '';
        $fromDate  = $_GET['from_date'] ?? '';
        $toDate    = $_GET['to_date'] ?? '';
        $moduleKey = $_GET['module'] ?? '';
        $search    = $_GET['search'] ?? '';

        $filters = [
            'project_id' => $projectId,
            'branch_id'  => $branchId,
            'from_date'  => $fromDate,
            'to_date'    => $toDate,
            'module'     => $moduleKey,
            'search'     => $search
        ];

        $records = $this->model->getExpenseLedgerRecords($filters);
        $projectSummary = $this->model->getProjectCostSummary($projectId, $fromDate, $toDate);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Expense Statement');

        // Company Header
        $sheet->setCellValue('A1', 'THE PREMIUM HOMES LTD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('1E3A8A');

        $sheet->setCellValue('A2', 'EXPENSE ANALYTICS & REQUISITION AUDIT STATEMENT');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('475569');

        $periodText = (!empty($fromDate) || !empty($toDate))
            ? "Period: " . (!empty($fromDate) ? date('d M Y', strtotime($fromDate)) : 'Start') . " to " . (!empty($toDate) ? date('d M Y', strtotime($toDate)) : 'Current')
            : "Period: All Time";

        $projText = "Scope: " . $projectSummary['project_name'];
        if (!empty($moduleKey)) {
            $projText .= " | Module: " . ucwords(str_replace('_', ' ', $moduleKey));
        }
        if (!empty($branchId)) {
            $projText .= " | Branch ID: " . $branchId;
        }

        $sheet->setCellValue('A3', "{$periodText} | {$projText} | Exported on: " . date('d M Y, h:i A'));
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('64748B');

        // Table Headers (Row 5)
        $headers = [
            'A5' => 'SL',
            'B5' => 'Date',
            'C5' => 'Expense Module',
            'D5' => 'Project Scope',
            'E5' => 'Office Branch',
            'F5' => 'Payee / Contractor / Vendor',
            'G5' => 'Payee Type',
            'H5' => 'Purpose / Invoice / Description',
            'I5' => 'Requisition Amount (৳)',
            'J5' => 'Approved Amount (৳)',
            'K5' => 'Paid Amount (৳)',
            'L5' => 'Due Amount (৳)',
            'M5' => 'Status'
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A5:M5')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A5:M5')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
        $sheet->getStyle('A5:M5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Data Rows
        $rowNum = 6;
        $sl = 1;
        $totReq = 0;
        $totApp = 0;
        $totPaid = 0;
        $totDue = 0;

        foreach ($records as $r) {
            $projLabel   = !empty($r['project_name']) ? $r['project_name'] : 'Without Project / General';
            $branchLabel = !empty($r['branch_name']) ? $r['branch_name'] : '-';
            $reqAmt = (float)$r['req_amount'];
            $appAmt = (float)$r['approved_amount'];
            $paidAmt = (float)$r['paid_amount'];
            $dueAmt = (float)$r['due_amount'];

            $totReq += $reqAmt;
            $totApp += $appAmt;
            $totPaid += $paidAmt;
            $totDue += $dueAmt;

            $sheet->setCellValue('A' . $rowNum, $sl++);
            $sheet->setCellValue('B' . $rowNum, !empty($r['created_at']) ? date('d-m-Y', strtotime($r['created_at'])) : '-');
            $sheet->setCellValue('C' . $rowNum, $r['module_name'] ?? '');
            $sheet->setCellValue('D' . $rowNum, $projLabel);
            $sheet->setCellValue('E' . $rowNum, $branchLabel);
            $sheet->setCellValue('F' . $rowNum, $r['payee_name'] ?? '-');
            $sheet->setCellValue('G' . $rowNum, $r['payee_type'] ?? '-');
            $sheet->setCellValue('H' . $rowNum, $r['purpose_title'] ?? '-');
            $sheet->setCellValue('I' . $rowNum, $reqAmt);
            $sheet->setCellValue('J' . $rowNum, $appAmt);
            $sheet->setCellValue('K' . $rowNum, $paidAmt);
            $sheet->setCellValue('L' . $rowNum, $dueAmt);
            $sheet->setCellValue('M' . $rowNum, ucfirst(str_replace('_', ' ', $r['status'] ?? '')));

            // Number formatting
            $sheet->getStyle("I{$rowNum}:L{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

            if ($rowNum % 2 === 0) {
                $sheet->getStyle("A{$rowNum}:M{$rowNum}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $rowNum++;
        }

        // Summary Total Row
        $sheet->setCellValue('A' . $rowNum, 'TOTAL');
        $sheet->mergeCells("A{$rowNum}:H{$rowNum}");
        $sheet->setCellValue('I' . $rowNum, "=SUM(I6:I" . ($rowNum - 1) . ")");
        $sheet->setCellValue('J' . $rowNum, "=SUM(J6:J" . ($rowNum - 1) . ")");
        $sheet->setCellValue('K' . $rowNum, "=SUM(K6:K" . ($rowNum - 1) . ")");
        $sheet->setCellValue('L' . $rowNum, "=SUM(L6:L" . ($rowNum - 1) . ")");
        $sheet->setCellValue('M' . $rowNum, count($records) . ' Records');

        $sheet->getStyle("A{$rowNum}:M{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("A{$rowNum}:M{$rowNum}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle("I{$rowNum}:L{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

        // Auto-fit Column Widths
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Output File Headers
        $filename = "Expense_Statement_" . date('Ymd_His') . ".xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
