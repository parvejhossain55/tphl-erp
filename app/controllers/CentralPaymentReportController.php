<?php

class CentralPaymentReportController extends Controller
{
    protected $db;
    protected $reportModel;

    public function __construct($db)
    {
        $this->db          = $db;
        $this->reportModel = new CentralPaymentReport($db);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Role-wise permission guard for Central Payment Report.
     */
    private function checkAccess(): void
    {
        $roleId  = (int)($_SESSION['user']['role_id'] ?? 0);
        $allowed = (class_exists('AuthMiddleware') && (AuthMiddleware::isStrictUser() || AuthMiddleware::hasDynamicControllerAccess('CentralPaymentReportController')))
            || hasPermission('Central Payment Report')
            || in_array($roleId, [1, 3], true);

        if (!$allowed) {
            setError('You do not have permission to access the Central Payment Report.');
            header('Location: ' . $GLOBALS['base_url'] . '/home');
            exit;
        }
    }

    /**
     * Extract normalized GET filters (default Date Basis = Payment Date).
     */
    private function extractFilters(): array
    {
        $dateType = trim($_GET['date_type'] ?? 'payment_date');
        if (!in_array($dateType, ['payment_date', 'request_date'], true)) {
            $dateType = 'payment_date';
        }

        $normalizeDate = function ($raw): string {
            $raw = trim((string)$raw);
            if ($raw === '') return '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                return $raw;
            }
            $ts = strtotime($raw);
            return $ts ? date('Y-m-d', $ts) : '';
        };

        $selectedModules = $this->reportModel->normalizeSelectedModules([
            'modules' => $_GET['modules'] ?? null,
            'module'  => $_GET['module'] ?? null,
        ]);

        return [
            'modules'        => $selectedModules,
            'project_id'     => trim($_GET['project_id'] ?? ''),
            'vendor_id'      => trim($_GET['vendor_id'] ?? ''),
            'payment_status' => trim($_GET['payment_status'] ?? ''),
            'date_type'      => $dateType,
            'start_date'     => $normalizeDate($_GET['start_date'] ?? ''),
            'end_date'       => $normalizeDate($_GET['end_date'] ?? ''),
            'search'         => trim($_GET['search'] ?? ''),
        ];
    }

    /**
     * Resolve per_page and pagination offset consistently for Web & Print views.
     */
    private function resolvePagination(int $totalRecords): array
    {
        $rawPerPage     = strtolower(trim((string)($_GET['per_page'] ?? '25')));
        $allowedNumeric = [10, 25, 50, 100, 250, 500];

        if ($rawPerPage === 'all') {
            $perPage  = 'all';
            $limitArg = null;
        } else {
            $perPageInt = (int)$rawPerPage;
            if (!in_array($perPageInt, $allowedNumeric, true)) {
                $perPage  = 25;
                $limitArg = 25;
            } else {
                $perPage  = $perPageInt;
                $limitArg = $perPageInt;
            }
        }

        if ($limitArg === null) {
            $totalPages  = 1;
            $currentPage = 1;
            $offset      = 0;
        } else {
            $totalPages  = max(1, (int)ceil($totalRecords / $limitArg));
            $currentPage = max(1, min((int)($_GET['page'] ?? 1), $totalPages));
            $offset      = ($currentPage - 1) * $limitArg;
        }

        return [
            'perPage'     => $perPage,
            'limitArg'    => $limitArg,
            'totalPages'  => $totalPages,
            'currentPage' => $currentPage,
            'offset'      => $offset,
        ];
    }

    /**
     * Main Central Payment Report Page
     * Route: central-payment-report
     */
    public function index()
    {
        $this->checkAccess();

        $filters      = $this->extractFilters();
        $allRows      = $this->reportModel->getAllFilteredRows($filters);
        $totalRecords = count($allRows);
        $summary      = $this->reportModel->computeSummary($allRows);
        $pag          = $this->resolvePagination($totalRecords);

        $rows = ($pag['limitArg'] === null)
            ? $allRows
            : array_slice($allRows, $pag['offset'], $pag['limitArg']);

        $pagination = [
            'currentPage'  => $pag['currentPage'],
            'perPage'      => $pag['perPage'],
            'totalRecords' => $totalRecords,
            'totalPages'   => $pag['totalPages'],
            'offset'       => $pag['offset'],
            'startRecord'  => $totalRecords > 0 ? ($pag['offset'] + 1) : 0,
            'endRecord'    => min($pag['offset'] + count($rows), $totalRecords),
        ];

        return $this->view('reports/central-payment-report', [
            'current_route' => 'central-payment-report',
            'current_page'  => 'central-payment-report',
            'page_title'    => 'Central Payment Report',
            'rows'          => $rows,
            'summary'       => $summary,
            'filters'       => $filters,
            'pagination'    => $pagination,
            'modulesList'   => $this->reportModel->getModulesList(),
            'projectsList'  => $this->reportModel->getProjectsList(),
            'vendorsList'   => $this->reportModel->getVendorsList(),
        ]);
    }

    /**
     * Standalone A4 Landscape Monochrome Print View (respects per_page & page)
     * Route: central-payment-report/print
     */
    public function printReport()
    {
        $this->checkAccess();

        $filters      = $this->extractFilters();
        $allRows      = $this->reportModel->getAllFilteredRows($filters);
        $totalRecords = count($allRows);
        $pag          = $this->resolvePagination($totalRecords);

        $rows = ($pag['limitArg'] === null)
            ? $allRows
            : array_slice($allRows, $pag['offset'], $pag['limitArg']);

        $printedSummary = $this->reportModel->computeSummary($rows);
        $modulesList    = $this->reportModel->getModulesList();

        $selectedModuleKeys   = $filters['modules'] ?? [];
        $selectedModuleLabels = [];
        foreach ($selectedModuleKeys as $mKey) {
            if (isset($modulesList[$mKey])) {
                $selectedModuleLabels[] = $modulesList[$mKey]['label'];
            }
        }
        $selectedModuleLabel = !empty($selectedModuleLabels)
            ? implode(', ', $selectedModuleLabels)
            : null;

        if ($filters['project_id'] === 'none') {
            $selectedProjectName = 'No Project (N/A)';
        } elseif (!empty($filters['project_id']) && is_numeric($filters['project_id'])) {
            $selectedProjectName = $this->reportModel->getProjectNameById((int)$filters['project_id']);
        } else {
            $selectedProjectName = null;
        }

        $selectedVendorName = (!empty($filters['vendor_id']) && is_numeric($filters['vendor_id']))
            ? $this->reportModel->getVendorNameById((int)$filters['vendor_id'])
            : null;

        $printedBy = $_SESSION['user']['full_name'] ?? ($_SESSION['user']['name'] ?? 'System User');
        $base_url  = $GLOBALS['base_url'] ?? '';

        $viewData = [
            'base_url'             => $base_url,
            'page_title'           => 'Central Payment Report',
            'rows'                 => $rows,
            'summary'              => $printedSummary,
            'filters'              => $filters,
            'selectedModuleLabel'  => $selectedModuleLabel,
            'selectedModules'      => $selectedModuleKeys,
            'modulesList'          => $modulesList,
            'selectedProjectName'  => $selectedProjectName,
            'selectedVendorName'   => $selectedVendorName,
            'printedBy'            => $printedBy,
            'startOffset'          => $pag['offset'],
            'totalMatchingRecords' => $totalRecords,
            'perPage'              => $pag['perPage'],
            'currentPage'          => $pag['currentPage'],
        ];

        extract($viewData);
        include dirname(__DIR__) . '/views/reports/central-payment-report-print.php';
        exit;
    }

    /**
     * Excel Export (.xls) of all filtered records
     * Route: central-payment-report/export
     */
    public function export()
    {
        $this->checkAccess();

        $filters     = $this->extractFilters();
        $rows        = $this->reportModel->getAllFilteredRows($filters);
        $summary     = $this->reportModel->computeSummary($rows);
        $modulesList = $this->reportModel->getModulesList();

        $selectedModuleKeys = $filters['modules'] ?? [];
        $selLabels = [];
        foreach ($selectedModuleKeys as $mk) {
            if (isset($modulesList[$mk])) {
                $selLabels[] = $modulesList[$mk]['label'];
            }
        }
        $moduleHeaderTxt = !empty($selLabels) ? implode(', ', $selLabels) : 'All Payment Modules';
        $dateBasisTxt    = (($filters['date_type'] ?? 'payment_date') === 'request_date') ? 'PO/Request Date' : 'Payment Date';
        $dateRangeTxt    = (!empty($filters['start_date']) || !empty($filters['end_date']))
            ? trim(($filters['start_date'] ?: 'Start') . ' to ' . ($filters['end_date'] ?: 'Present'))
            : 'All Dates';

        $filename = 'Central_Payment_Report_' . date('Y-m-d_His') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo "\xEF\xBB\xBF";
        echo '<table border="1" style="border-collapse:collapse; font-family:Arial,sans-serif; font-size:12px;">';
        echo '<tr><th colspan="13" style="background:#1e293b; color:#ffffff; font-size:15px; padding:10px; text-align:left;">Central Payment Report (' . htmlspecialchars($moduleHeaderTxt) . ') — ' . htmlspecialchars($dateBasisTxt . ': ' . $dateRangeTxt) . ' — Generated ' . date('d M Y h:i A') . '</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;">
                <th>SL</th>
                <th>Module</th>
                <th>Project Name</th>
                <th>Request Ref</th>
                <th>Requested By</th>
                <th>Request Date</th>
                <th>PO / OPO No.</th>
                <th>PO / OPO Date</th>
                <th>Vendor / Payee</th>
                <th>PO / Request Amount (BDT)</th>
                <th>Paid Amount (BDT)</th>
                <th>Payment Date</th>
                <th>Payment Status</th>
              </tr>';

        $sl = 1;
        foreach ($rows as $row) {
            $reqDate = !empty($row['request_date']) ? date('d M Y', strtotime($row['request_date'])) : 'N/A';
            $poDate  = !empty($row['po_date']) ? date('d M Y', strtotime($row['po_date'])) : 'N/A';
            $payDate = !empty($row['payment_date']) ? date('d M Y', strtotime($row['payment_date'])) : 'N/A';
            $reqAmt  = (float)($row['po_or_request_amount'] ?? 0);
            $paidAmt = (float)($row['paid_amount'] ?? 0);
            $dueAmt  = (float)($row['remaining_due'] ?? 0);
            $stTxt   = !empty($row['is_fully_paid'])
                ? 'Fully Paid'
                : 'Partially Paid (Due: ' . number_format($dueAmt, 2) . ')';

            echo '<tr>';
            echo '<td>' . $sl++ . '</td>';
            echo '<td>' . htmlspecialchars($row['module_label'] ?? 'N/A') . '</td>';
            echo '<td>' . htmlspecialchars($row['project_name'] ?? 'N/A') . '</td>';
            echo '<td>' . htmlspecialchars($row['request_ref'] ?? 'N/A') . '</td>';
            echo '<td>' . htmlspecialchars($row['requested_by_name'] ?? 'N/A') . '</td>';
            echo '<td>' . $reqDate . '</td>';
            echo '<td>' . htmlspecialchars($row['po_number'] ?? 'N/A') . '</td>';
            echo '<td>' . $poDate . '</td>';
            echo '<td>' . htmlspecialchars($row['payee_name'] ?? 'N/A') . '</td>';
            echo '<td style="text-align:right;">' . number_format($reqAmt, 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format($paidAmt, 2) . '</td>';
            echo '<td>' . $payDate . '</td>';
            echo '<td>' . htmlspecialchars($stTxt) . '</td>';
            echo '</tr>';
        }

        echo '<tr style="background:#f1f5f9; font-weight:bold;">
                <td colspan="9" style="text-align:right;">GRAND TOTAL (' . number_format($summary['total_payments']) . ' Payments / ' . number_format($summary['total_docs']) . ' Records)</td>
                <td style="text-align:right;">' . number_format($summary['total_po_req_amount'], 2) . '</td>
                <td style="text-align:right;">' . number_format($summary['total_paid_amount'], 2) . '</td>
                <td colspan="2">Partial Due Total: ' . number_format($summary['total_due_amount'], 2) . '</td>
              </tr>';

        // Per-module summary breakdown when multiple modules are selected or present
        $breakdownKeys = !empty($selectedModuleKeys) ? $selectedModuleKeys : array_keys($summary['module_stats'] ?? []);
        if (count($breakdownKeys) > 1) {
            echo '<tr><td colspan="13" style="border:none; height:12px;"></td></tr>';
            echo '<tr><th colspan="13" style="background:#334155; color:#ffffff; text-align:left; padding:6px;">Module-wise Summary (' . htmlspecialchars($dateBasisTxt . ': ' . $dateRangeTxt) . ')</th></tr>';
            echo '<tr style="background:#e2e8f0; font-weight:bold;">
                    <th colspan="5">Payment Module</th>
                    <th colspan="2" style="text-align:center;">Payments</th>
                    <th colspan="2" style="text-align:center;">Unique Records</th>
                    <th style="text-align:right;">PO / Req Amount (BDT)</th>
                    <th style="text-align:right;">Total Paid (BDT)</th>
                    <th colspan="2" style="text-align:right;">Remaining Due (BDT)</th>
                  </tr>';
            foreach ($breakdownKeys as $bk) {
                $st = $summary['module_stats'][$bk] ?? [
                    'label'         => $modulesList[$bk]['label'] ?? $bk,
                    'count'         => 0,
                    'docs'          => 0,
                    'po_req_amount' => 0.0,
                    'paid'          => 0.0,
                    'due'           => 0.0,
                ];
                echo '<tr>
                        <td colspan="5">' . htmlspecialchars($st['label']) . '</td>
                        <td colspan="2" style="text-align:center;">' . number_format((int)$st['count']) . '</td>
                        <td colspan="2" style="text-align:center;">' . number_format((int)$st['docs']) . '</td>
                        <td style="text-align:right;">' . number_format((float)$st['po_req_amount'], 2) . '</td>
                        <td style="text-align:right; font-weight:bold;">' . number_format((float)$st['paid'], 2) . '</td>
                        <td colspan="2" style="text-align:right;">' . number_format((float)$st['due'], 2) . '</td>
                      </tr>';
            }
            echo '<tr style="background:#f1f5f9; font-weight:bold;">
                    <td colspan="5" style="text-align:right;">COMBINED TOTAL</td>
                    <td colspan="2" style="text-align:center;">' . number_format($summary['total_payments']) . '</td>
                    <td colspan="2" style="text-align:center;">' . number_format($summary['total_docs']) . '</td>
                    <td style="text-align:right;">' . number_format($summary['total_po_req_amount'], 2) . '</td>
                    <td style="text-align:right;">' . number_format($summary['total_paid_amount'], 2) . '</td>
                    <td colspan="2" style="text-align:right;">' . number_format($summary['total_due_amount'], 2) . '</td>
                  </tr>';
        }
        echo '</table>';
        exit;
    }
}
