<?php
namespace Phase2;

use AuthMiddleware;
use Con_LandPurchaseReport;
use Controller;

class LandPurchaseReportController extends Controller
{
    protected $db;
    protected $reportModel;

    public function __construct($db)
    {
        $this->db          = $db;
        $this->reportModel = new Con_LandPurchaseReport($db);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user'])) {
            header('Location: ' . ($GLOBALS['base_url'] ?? '') . '/login');
            exit;
        }
    }

    /**
     * Strict Permission Guard:
     * ONLY users whose active role has been granted the "Land Central Report" permission
     * (plus Role 1 root admin) may access this report, print view, Excel export, or AJAX details.
     */
    private function checkAccess(bool $isJson = false): void
    {
        $roleId  = (int)($_SESSION['user']['role_id'] ?? 0);
        $allowed = hasPermission('Land Central Report')
            || (class_exists('AuthMiddleware') && AuthMiddleware::hasDynamicControllerAccess('Phase2\\LandPurchaseReportController'))
            || $roleId === 1;

        if (!$allowed) {
            if ($isJson) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized access. Land Central Report permission is required.']);
                exit;
            }
            setError('You do not have permission to access this report (Land Central Report permission required).');
            $fallback = function_exists('getRoleDashboardRoute') ? getRoleDashboardRoute() : 'home';
            header('Location: ' . ($GLOBALS['base_url'] ?? '') . '/' . ltrim($fallback, '/'));
            exit;
        }
    }

    /**
     * Normalize GET filters.
     */
    private function extractFilters(): array
    {
        $dateType = trim($_GET['date_type'] ?? 'req_date');
        if (!in_array($dateType, ['req_date', 'payment_date', 'reg_date', 'bayana_date', 'deal_date'], true)) {
            $dateType = 'req_date';
        }

        $normalizeDate = static function ($raw): string {
            $raw = trim((string)$raw);
            if ($raw === '') return '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                return $raw;
            }
            $ts = strtotime($raw);
            return $ts ? date('Y-m-d', $ts) : '';
        };

        return [
            'entry_source'        => trim($_GET['entry_source'] ?? ''),
            'project_id'          => trim($_GET['project_id'] ?? ''),
            'land_acquisition_id' => trim($_GET['land_acquisition_id'] ?? ''),
            'requisition_type'    => trim($_GET['requisition_type'] ?? ''),
            'payment_status'      => trim($_GET['payment_status'] ?? ''),
            'purchase_status'     => trim($_GET['purchase_status'] ?? ''),
            'date_type'           => $dateType,
            'start_date'          => $normalizeDate($_GET['start_date'] ?? ''),
            'end_date'            => $normalizeDate($_GET['end_date'] ?? ''),
            'search'              => trim($_GET['search'] ?? ''),
        ];
    }

    /**
     * Normalize Cross-Module GET filters (xm_*).
     */
    private function extractCrossModuleFilters(): array
    {
        $catalog = $this->reportModel->getCrossModuleCatalog();
        $mod     = trim((string)($_GET['xm_module'] ?? ''));
        if ($mod !== '' && !isset($catalog[$mod])) {
            $mod = '';
        }

        $status = trim((string)($_GET['xm_status'] ?? ''));
        if (!in_array($status, ['', 'paid', 'partially_paid', 'approved_unpaid', 'pending', 'rejected'], true)) {
            $status = '';
        }

        $dateType = trim((string)($_GET['xm_date_type'] ?? 'req_date'));
        if (!in_array($dateType, ['req_date', 'paid_date'], true)) {
            $dateType = 'req_date';
        }

        $normalizeDate = static function ($raw): string {
            $raw = trim((string)$raw);
            if ($raw === '') return '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                return $raw;
            }
            $ts = strtotime($raw);
            return $ts ? date('Y-m-d', $ts) : '';
        };

        return [
            'xm_module'     => $mod,
            'xm_user_id'    => trim((string)($_GET['xm_user_id'] ?? '')),
            'xm_project_id' => trim((string)($_GET['xm_project_id'] ?? '')),
            'xm_status'     => $status,
            'xm_date_type'  => $dateType,
            'xm_start_date' => $normalizeDate($_GET['xm_start_date'] ?? ''),
            'xm_end_date'   => $normalizeDate($_GET['xm_end_date'] ?? ''),
            'xm_search'     => trim((string)($_GET['xm_search'] ?? '')),
        ];
    }

    /**
     * Compute clean totals for a slice/list of normalized cross-module rows.
     */
    private function summarizeCrossModuleRows(array $rows): array
    {
        $tot = [
            'total_count'             => 0,
            'active_count'            => 0,
            'paid_count'              => 0,
            'approved_unpaid_count'   => 0,
            'pending_count'           => 0,
            'rejected_count'          => 0,
            'gross_requested_amount'  => 0.0,
            'active_requested_amount' => 0.0,
            'approved_amount'         => 0.0,
            'approved_unpaid_amount'  => 0.0,
            'pending_amount'          => 0.0,
            'rejected_amount'         => 0.0,
            'paid_amount'             => 0.0,
        ];

        foreach ($rows as $r) {
            $reqAmt  = (float)($r['requested_amount'] ?? 0);
            $appAmt  = (float)($r['approved_amount'] ?? 0);
            $paidAmt = (float)($r['paid_amount'] ?? 0);
            $st      = $r['norm_status'] ?? 'pending';

            $tot['total_count']++;
            $tot['gross_requested_amount'] += $reqAmt;

            if ($st === 'rejected') {
                $tot['rejected_count']++;
                $tot['rejected_amount'] += $reqAmt;
            } else {
                $tot['active_count']++;
                $tot['active_requested_amount'] += $reqAmt;
                $tot['approved_amount']         += $appAmt;

                if ($st === 'paid' || $st === 'partially_paid') {
                    $tot['paid_count']++;
                    $tot['paid_amount'] += $paidAmt;
                    if ($st === 'partially_paid' && $appAmt > $paidAmt) {
                        $tot['approved_unpaid_amount'] += ($appAmt - $paidAmt);
                    }
                } elseif ($st === 'approved_unpaid') {
                    $tot['approved_unpaid_count']++;
                    $tot['approved_unpaid_amount'] += ($appAmt > 0 ? $appAmt : $reqAmt);
                } else {
                    $tot['pending_count']++;
                    $tot['pending_amount'] += $reqAmt;
                }
            }
        }
        return $tot;
    }

    /**
     * Consistent pagination resolver for Web & Print views.
     */
    private function resolvePagination(int $totalRecords, string $perPageParam = 'per_page', string $pageParam = 'page'): array
    {
        $rawPerPage     = strtolower(trim((string)($_GET[$perPageParam] ?? '50')));
        $allowedNumeric = [10, 25, 50, 100, 250, 500];

        if ($rawPerPage === 'all') {
            $perPage  = 'all';
            $limitArg = null;
        } else {
            $perPageInt = (int)$rawPerPage;
            if (!in_array($perPageInt, $allowedNumeric, true)) {
                $perPage  = 50;
                $limitArg = 50;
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
            $currentPage = max(1, min((int)($_GET[$pageParam] ?? 1), $totalPages));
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
     * Normalize Combined All-History GET filters (cb_*).
     */
    private function extractCombinedFilters(): array
    {
        $catalog = $this->reportModel->getCombinedModuleCatalog();
        $mod     = trim((string)($_GET['cb_module'] ?? ''));
        if ($mod !== '' && $mod !== 'all_other' && !isset($catalog[$mod])) {
            $mod = '';
        }

        $status = trim((string)($_GET['cb_status'] ?? ''));
        if (!in_array($status, ['', 'paid', 'partially_paid', 'approved_unpaid', 'pending', 'rejected'], true)) {
            $status = '';
        }

        $dateType = trim((string)($_GET['cb_date_type'] ?? 'req_date'));
        if (!in_array($dateType, ['req_date', 'paid_date'], true)) {
            $dateType = 'req_date';
        }

        $normalizeDate = static function ($raw): string {
            $raw = trim((string)$raw);
            if ($raw === '') return '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                return $raw;
            }
            $ts = strtotime($raw);
            return $ts ? date('Y-m-d', $ts) : '';
        };

        return [
            'cb_module'     => $mod,
            'cb_user_id'    => trim((string)($_GET['cb_user_id'] ?? '')),
            'cb_project_id' => trim((string)($_GET['cb_project_id'] ?? '')),
            'cb_status'     => $status,
            'cb_date_type'  => $dateType,
            'cb_start_date' => $normalizeDate($_GET['cb_start_date'] ?? ''),
            'cb_end_date'   => $normalizeDate($_GET['cb_end_date'] ?? ''),
            'cb_search'     => trim((string)($_GET['cb_search'] ?? '')),
        ];
    }

    /**
     * Main Land Central Report Page
     * Route: con-land-purchase-report
     */
    public function index()
    {
        $this->checkAccess(false);

        $viewMode = trim((string)($_GET['view_mode'] ?? 'split'));
        if (!in_array($viewMode, ['split', 'combined'], true)) {
            $viewMode = 'split';
        }

        $filters      = $this->extractFilters();
        $totalRecords = $this->reportModel->countReport($filters);
        $pag          = $this->resolvePagination($totalRecords, 'per_page', 'page');

        $rows         = $this->reportModel->getReport($filters, $pag['limitArg'], $pag['offset']);
        $summary      = $this->reportModel->getSummaryStats($filters);
        $projectsList = $this->reportModel->getProjectsList();
        $dealsList    = $this->reportModel->getLandDealsList($filters['project_id'] ?: null);

        $pagination = [
            'currentPage'  => $pag['currentPage'],
            'perPage'      => $pag['perPage'],
            'totalRecords' => $totalRecords,
            'totalPages'   => $pag['totalPages'],
            'offset'       => $pag['offset'],
            'startRecord'  => $totalRecords > 0 ? ($pag['offset'] + 1) : 0,
            'endRecord'    => min($pag['offset'] + count($rows), $totalRecords),
        ];

        // Cross-Module Requisitions by Land Manager (Primary & Secondary Role 14)
        $xmFilters        = $this->extractCrossModuleFilters();
        $xmCatalog        = $this->reportModel->getCrossModuleCatalog();
        $xmDataset        = $this->reportModel->getCrossModuleDataset($xmFilters);
        $xmAllMatching    = $xmDataset['all_rows'];
        $xmTotalRecords   = count($xmAllMatching);
        $xmPag            = $this->resolvePagination($xmTotalRecords, 'xm_per_page', 'xm_page');
        $xmRows           = ($xmPag['limitArg'] === null)
            ? $xmAllMatching
            : array_slice($xmAllMatching, $xmPag['offset'], $xmPag['limitArg']);
        $xmFilteredTotals = $this->summarizeCrossModuleRows($xmAllMatching);
        $xmProjectsList   = $this->reportModel->getCrossModuleProjectsList();

        $xmPagination = [
            'currentPage'  => $xmPag['currentPage'],
            'perPage'      => $xmPag['perPage'],
            'totalRecords' => $xmTotalRecords,
            'totalPages'   => $xmPag['totalPages'],
            'offset'       => $xmPag['offset'],
            'startRecord'  => $xmTotalRecords > 0 ? ($xmPag['offset'] + 1) : 0,
            'endRecord'    => min($xmPag['offset'] + count($xmRows), $xmTotalRecords),
        ];

        // Combined All-History View (Land Acquisitions Payment History + Other Expense Request History)
        $cbFilters        = $this->extractCombinedFilters();
        $cbDataset        = $this->reportModel->getCombinedAllHistoryDataset($cbFilters);
        $cbAllMatching    = $cbDataset['all_rows'];
        $cbTotalRecords   = count($cbAllMatching);
        $cbPag            = $this->resolvePagination($cbTotalRecords, 'cb_per_page', 'cb_page');
        $cbRows           = ($cbPag['limitArg'] === null)
            ? $cbAllMatching
            : array_slice($cbAllMatching, $cbPag['offset'], $cbPag['limitArg']);
        $cbFilteredTotals = $this->summarizeCrossModuleRows($cbAllMatching);
        $cbPagination     = [
            'currentPage'  => $cbPag['currentPage'],
            'perPage'      => $cbPag['perPage'],
            'totalRecords' => $cbTotalRecords,
            'totalPages'   => $cbPag['totalPages'],
            'offset'       => $cbPag['offset'],
            'startRecord'  => $cbTotalRecords > 0 ? ($cbPag['offset'] + 1) : 0,
            'endRecord'    => min($cbPag['offset'] + count($cbRows), $cbTotalRecords),
        ];

        // Merge projects for Combined dropdown (Land projects + Cross-Module projects)
        $cbProjectsMap = [];
        foreach (array_merge($projectsList, $xmProjectsList) as $pr) {
            $cbProjectsMap[(int)$pr['id']] = $pr;
        }
        uasort($cbProjectsMap, static fn($a, $b) => strcasecmp((string)$a['name'], (string)$b['name']));

        return $this->view('phase2/land_report/land-purchase-report', [
            'current_route'    => 'con-land-purchase-report',
            'current_page'     => 'con-land-purchase-report',
            'page_title'       => 'Land Central Report',
            'viewMode'         => $viewMode,
            'rows'             => $rows,
            'summary'          => $summary,
            'filters'          => $filters,
            'pagination'       => $pagination,
            'projectsList'     => $projectsList,
            'dealsList'        => $dealsList,
            'xmCatalog'        => $xmCatalog,
            'xmCards'          => $xmDataset['cards'],
            'xmGrand'          => $xmDataset['grand'],
            'xmRows'           => $xmRows,
            'xmFilteredTotals' => $xmFilteredTotals,
            'xmFilters'        => $xmFilters,
            'xmPagination'     => $xmPagination,
            'xmUsersList'      => $xmDataset['lm_users'],
            'xmProjectsList'   => $xmProjectsList,
            'cbCatalog'        => $cbDataset['catalog'],
            'cbCards'          => $cbDataset['cards'],
            'cbGrand'          => $cbDataset['grand'],
            'cbRows'           => $cbRows,
            'cbFilteredTotals' => $cbFilteredTotals,
            'cbFilters'        => $cbFilters,
            'cbPagination'     => $cbPagination,
            'cbProjectsList'   => array_values($cbProjectsMap),
        ]);
    }

    /**
     * AJAX 360-degree Land Deal, Requisition Approvals, Payment & Deed Registration Breakdown
     * Route: con-land-purchase-report/deal-details/(\d+)
     */
    public function dealDetails($laId)
    {
        $this->checkAccess(true);

        header('Content-Type: application/json; charset=utf-8');
        $laId = (int)$laId;
        if ($laId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid Land Acquisition ID.']);
            exit;
        }

        $breakdown = $this->reportModel->getDealFullBreakdown($laId);
        if (empty($breakdown['deal'])) {
            echo json_encode(['success' => false, 'message' => 'Land Acquisition deal not found.']);
            exit;
        }

        echo json_encode([
            'success'       => true,
            'deal'          => $breakdown['deal'],
            'requisitions'  => $breakdown['requisitions'],
            'bayanas'       => $breakdown['bayanas'],
            'registrations' => $breakdown['registrations'],
        ]);
        exit;
    }

    /**
     * AJAX 360-degree Cross-Module Requisition, Approval & Disbursement Timeline Detail
     * Route: con-land-purchase-report/cross-module-detail?module=...&id=...
     */
    public function crossModuleDetail()
    {
        $this->checkAccess(true);

        header('Content-Type: application/json; charset=utf-8');
        $modKey   = trim((string)($_GET['module'] ?? ''));
        $recordId = (int)($_GET['id'] ?? 0);
        $catalog  = $this->reportModel->getCrossModuleCatalog();

        if ($recordId <= 0 || !isset($catalog[$modKey])) {
            echo json_encode(['success' => false, 'message' => 'Invalid module or requisition ID.']);
            exit;
        }

        $record = $this->reportModel->getCrossModuleRecordDetail($modKey, $recordId);
        if (!$record) {
            echo json_encode(['success' => false, 'message' => 'Requisition record not found for Land Manager role.']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'record'  => $record,
        ]);
        exit;
    }

    /**
     * Standalone Corporate A4 Landscape Print View (pure white paper, respects filters & pagination)
     * Route: con-land-purchase-report/print
     */
    public function printReport()
    {
        $this->checkAccess(false);

        $printSection = trim((string)($_GET['section'] ?? 'all'));
        if (!in_array($printSection, ['all', 'core_land', 'cross_module', 'combined'], true)) {
            $printSection = 'all';
        }

        $filters        = $this->extractFilters();
        $totalRecords   = $this->reportModel->countReport($filters);
        $pag            = $this->resolvePagination($totalRecords, 'per_page', 'page');
        $rows           = $this->reportModel->getReport($filters, $pag['limitArg'], $pag['offset']);
        $printedSummary = $this->reportModel->computeSummaryFromRows($rows);

        $selectedProjectName = !empty($filters['project_id'])
            ? $this->reportModel->getProjectNameById($filters['project_id'])
            : null;
        $selectedDealLabel = !empty($filters['land_acquisition_id'])
            ? $this->reportModel->getDealLabelById((int)$filters['land_acquisition_id'])
            : null;

        // Cross-Module data for print view
        $xmFilters        = $this->extractCrossModuleFilters();
        $xmCatalog        = $this->reportModel->getCrossModuleCatalog();
        $xmDataset        = $this->reportModel->getCrossModuleDataset($xmFilters);
        $xmAllMatching    = $xmDataset['all_rows'];
        $xmTotalRecords   = count($xmAllMatching);
        $xmPag            = $this->resolvePagination($xmTotalRecords, 'xm_per_page', 'xm_page');
        $xmRows           = ($printSection === 'cross_module' && !isset($_GET['xm_per_page']))
            ? $xmAllMatching
            : (($xmPag['limitArg'] === null) ? $xmAllMatching : array_slice($xmAllMatching, $xmPag['offset'], $xmPag['limitArg']));
        $xmPrintedTotals  = $this->summarizeCrossModuleRows($xmRows);

        // Combined All-History data for unified print view (section=combined)
        $cbFilters       = $this->extractCombinedFilters();
        $cbDataset       = $this->reportModel->getCombinedAllHistoryDataset($cbFilters);
        $cbAllMatching   = $cbDataset['all_rows'];
        $cbTotalRecords  = count($cbAllMatching);
        $cbPag           = $this->resolvePagination($cbTotalRecords, 'cb_per_page', 'cb_page');
        $cbRows          = (!isset($_GET['cb_per_page']) || strtolower((string)$_GET['cb_per_page']) === 'all')
            ? $cbAllMatching
            : array_slice($cbAllMatching, $cbPag['offset'], $cbPag['limitArg']);
        $cbPrintedTotals = $this->summarizeCrossModuleRows($cbRows);

        $printedBy = $_SESSION['user']['full_name'] ?? ($_SESSION['user']['name'] ?? 'System User');
        $base_url  = $GLOBALS['base_url'] ?? '';

        $viewData = [
            'base_url'             => $base_url,
            'page_title'           => 'Land Central Report',
            'printSection'         => $printSection,
            'rows'                 => $rows,
            'summary'              => $printedSummary,
            'filters'              => $filters,
            'selectedProjectName'  => $selectedProjectName,
            'selectedDealLabel'    => $selectedDealLabel,
            'printedBy'            => $printedBy,
            'startOffset'          => $pag['offset'],
            'totalMatchingRecords' => $totalRecords,
            'perPage'              => $pag['perPage'],
            'currentPage'          => $pag['currentPage'],
            'xmCatalog'            => $xmCatalog,
            'xmCards'              => $xmDataset['cards'],
            'xmGrand'              => $xmDataset['grand'],
            'xmRows'               => $xmRows,
            'xmPrintedTotals'      => $xmPrintedTotals,
            'xmFilters'            => $xmFilters,
            'xmStartOffset'        => ($printSection === 'cross_module' && !isset($_GET['xm_per_page'])) ? 0 : $xmPag['offset'],
            'xmTotalMatching'      => $xmTotalRecords,
            'cbCatalog'            => $cbDataset['catalog'],
            'cbCards'              => $cbDataset['cards'],
            'cbGrand'              => $cbDataset['grand'],
            'cbRows'               => $cbRows,
            'cbPrintedTotals'      => $cbPrintedTotals,
            'cbFilters'            => $cbFilters,
            'cbStartOffset'        => (!isset($_GET['cb_per_page']) || strtolower((string)$_GET['cb_per_page']) === 'all') ? 0 : $cbPag['offset'],
            'cbTotalMatching'      => $cbTotalRecords,
        ];

        extract($viewData);
        include dirname(dirname(__DIR__)) . '/views/phase2/land_report/land-purchase-report-print.php';
        exit;
    }

    /**
     * Excel (.xls) Export of Cross-Module Requisitions by Land Manager (Primary & Secondary Role)
     * Route: con-land-purchase-report/cross-module-export
     */
    public function exportCrossModule()
    {
        $this->checkAccess(false);

        $xmFilters = $this->extractCrossModuleFilters();
        $xmDataset = $this->reportModel->getCrossModuleDataset($xmFilters);
        $xmCards   = $xmDataset['cards'];
        $xmGrand   = $xmDataset['grand'];
        $xmRows    = $xmDataset['all_rows'];
        $xmTotals  = $this->summarizeCrossModuleRows($xmRows);

        $filename = 'Land_Central_Cross_Module_Report_' . date('Y-m-d_His') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $fmtStages = static function (array $stages): string {
            if (empty($stages)) return '—';
            $parts = [];
            foreach ($stages as $st) {
                $s = strtolower((string)($st['status'] ?? 'pending'));
                if ($s === 'not_required' || $s === 'n/a') continue;
                $lbl  = ($s === 'bypassed') ? 'Mgmt Override' : ucfirst(str_replace('_', ' ', $s));
                $who  = !empty($st['by']) ? ' (' . $st['by'] . ')' : '';
                $when = !empty($st['at']) ? ' [' . date('d M Y h:i A', strtotime($st['at'])) . ']' : '';
                $parts[] = ($st['stage'] ?? 'Stage') . ': ' . $lbl . $who . $when;
            }
            return !empty($parts) ? implode(' | ', $parts) : '—';
        };

        echo "\xEF\xBB\xBF";
        echo '<table border="1" style="border-collapse:collapse; font-family:Arial,sans-serif; font-size:11.5px; margin-bottom:16px;">';
        echo '<tr><th colspan="8" style="background:#0f172a; color:#ffffff; font-size:14px; padding:10px; text-align:left;">TPHL ERP — Land Central Report: Cross-Module Requisitions &amp; Disbursements (Primary &amp; Secondary Land Manager Roles) — Generated ' . date('d M Y h:i A') . '</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;">
                <th>Module Name</th>
                <th>Total Requisitions</th>
                <th>Gross Requested (BDT)</th>
                <th>Active (Non-Rejected) Req (BDT)</th>
                <th>Total Paid / Disbursed (BDT)</th>
                <th>Approved — Unpaid (BDT)</th>
                <th>Pending Approval (BDT)</th>
                <th>Rejected (BDT)</th>
              </tr>';
        foreach ($xmCards as $c) {
            echo '<tr>';
            echo '<td style="font-weight:bold;">' . htmlspecialchars($c['name']) . '</td>';
            echo '<td style="text-align:center;">' . (int)$c['total_count'] . ' (Paid: ' . (int)$c['paid_count'] . ')</td>';
            echo '<td style="text-align:right;">' . number_format((float)$c['gross_requested_amount'], 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$c['active_requested_amount'], 2) . '</td>';
            echo '<td style="text-align:right; font-weight:bold; color:#15803d;">' . number_format((float)$c['paid_amount'], 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$c['approved_unpaid_amount'], 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$c['pending_amount'], 2) . '</td>';
            echo '<td style="text-align:right; color:#b91c1c;">' . number_format((float)$c['rejected_amount'], 2) . ' (' . (int)$c['rejected_count'] . ')</td>';
            echo '</tr>';
        }
        echo '<tr style="background:#f1f5f9; font-weight:bold;">';
        echo '<td>ALL OTHER MODULES COMBINED</td>';
        echo '<td style="text-align:center;">' . (int)$xmGrand['total_count'] . ' (Paid: ' . (int)$xmGrand['paid_count'] . ')</td>';
        echo '<td style="text-align:right;">' . number_format((float)$xmGrand['gross_requested_amount'], 2) . '</td>';
        echo '<td style="text-align:right;">' . number_format((float)$xmGrand['active_requested_amount'], 2) . '</td>';
        echo '<td style="text-align:right; color:#15803d;">' . number_format((float)$xmGrand['paid_amount'], 2) . '</td>';
        echo '<td style="text-align:right;">' . number_format((float)$xmGrand['approved_unpaid_amount'], 2) . '</td>';
        echo '<td style="text-align:right;">' . number_format((float)$xmGrand['pending_amount'], 2) . '</td>';
        echo '<td style="text-align:right; color:#b91c1c;">' . number_format((float)$xmGrand['rejected_amount'], 2) . ' (' . (int)$xmGrand['rejected_count'] . ')</td>';
        echo '</tr>';
        echo '</table><br>';

        echo '<table border="1" style="border-collapse:collapse; font-family:Arial,sans-serif; font-size:11.5px;">';
        echo '<tr style="background:#1e293b; color:#ffffff; font-weight:bold;">
                <th>SL</th>
                <th>Module</th>
                <th>Req No</th>
                <th>Requested By</th>
                <th>Land Manager Role Type</th>
                <th>Requisition Date &amp; Time</th>
                <th>Project / Branch / Dept</th>
                <th>Category / Item</th>
                <th>Purpose / Justification</th>
                <th>Approval Chain (Who &amp; When)</th>
                <th>Requested Amount (BDT)</th>
                <th>Approved Amount (BDT)</th>
                <th>Paid Amount (BDT)</th>
                <th>Current Status</th>
                <th>Disbursed By</th>
                <th>Disbursed Date &amp; Time</th>
                <th>Payment Method / Account / Journal</th>
              </tr>';

        $sl = 1;
        foreach ($xmRows as $r) {
            $reqWhen  = !empty($r['created_at']) ? date('d M Y, h:i A', strtotime($r['created_at'])) : '—';
            $paidWhen = !empty($r['paid_at']) ? date('d M Y, h:i A', strtotime($r['paid_at'])) : '—';
            $projLoc  = array_filter([$r['project_name'] ?? null, $r['branch_name'] ?? null, $r['dept_name'] ?? null]);
            $payRefs  = [];
            if (!empty($r['payment_method'])) $payRefs[] = 'Method: ' . $r['payment_method'];
            if (!empty($r['coa_code']) || !empty($r['coa_name'])) {
                $payRefs[] = 'Account: ' . trim(($r['coa_code'] ? '[' . $r['coa_code'] . '] ' : '') . ($r['coa_name'] ?? ''));
            }
            if (!empty($r['journal_number'])) $payRefs[] = 'Voucher: ' . $r['journal_number'];

            echo '<tr>';
            echo '<td>' . $sl++ . '</td>';
            echo '<td style="font-weight:bold;">' . htmlspecialchars($r['module_name']) . '</td>';
            echo '<td style="font-weight:bold;">' . htmlspecialchars($r['ref_code']) . '</td>';
            echo '<td>' . htmlspecialchars($r['requester_name'] . (!empty($r['requester_emp_code']) ? ' (' . $r['requester_emp_code'] . ')' : '')) . '</td>';
            echo '<td>' . htmlspecialchars($r['land_role_badge']) . '</td>';
            echo '<td>' . htmlspecialchars($reqWhen) . '</td>';
            echo '<td>' . htmlspecialchars(!empty($projLoc) ? implode(' | ', $projLoc) : '—') . '</td>';
            echo '<td>' . htmlspecialchars($r['category_label'] ?: '—') . '</td>';
            echo '<td>' . htmlspecialchars(preg_replace('/\s+/', ' ', trim((string)$r['purpose'])) ?: '—') . '</td>';
            echo '<td>' . htmlspecialchars($fmtStages($r['approval_stages'] ?? [])) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$r['requested_amount'], 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$r['approved_amount'], 2) . '</td>';
            echo '<td style="text-align:right; font-weight:bold;">' . number_format((float)$r['paid_amount'], 2) . '</td>';
            echo '<td>' . htmlspecialchars($r['status_label']) . '</td>';
            echo '<td>' . htmlspecialchars($r['paid_by_name'] ?: ($r['is_paid'] ? 'Accounts' : '—')) . '</td>';
            echo '<td>' . htmlspecialchars($paidWhen) . '</td>';
            echo '<td>' . htmlspecialchars(!empty($payRefs) ? implode(' | ', $payRefs) : '—') . '</td>';
            echo '</tr>';
        }

        echo '<tr style="background:#f1f5f9; font-weight:bold;">
                <td colspan="10" style="text-align:right;">FILTERED TOTALS (' . (int)$xmTotals['total_count'] . ' Records | Active: ' . (int)$xmTotals['active_count'] . ' | Paid: ' . (int)$xmTotals['paid_count'] . ' | Rejected: ' . (int)$xmTotals['rejected_count'] . '):</td>
                <td style="text-align:right;">Gross: ' . number_format((float)$xmTotals['gross_requested_amount'], 2) . '<br>Active: ' . number_format((float)$xmTotals['active_requested_amount'], 2) . '</td>
                <td style="text-align:right;">' . number_format((float)$xmTotals['approved_amount'], 2) . '</td>
                <td style="text-align:right; color:#15803d;">' . number_format((float)$xmTotals['paid_amount'], 2) . '</td>
                <td colspan="4">Approved Unpaid: ' . number_format((float)$xmTotals['approved_unpaid_amount'], 2) . ' | Pending: ' . number_format((float)$xmTotals['pending_amount'], 2) . ' | Rejected: ' . number_format((float)$xmTotals['rejected_amount'], 2) . '</td>
              </tr>';
        echo '</table>';
        exit;
    }

    /**
     * Excel (.xls) Export of Combined All History (Land Acquisition Payment History + Other Expense Modules)
     * Route: con-land-purchase-report/combined-export
     */
    public function exportCombined()
    {
        $this->checkAccess(false);

        $cbFilters = $this->extractCombinedFilters();
        $cbDataset = $this->reportModel->getCombinedAllHistoryDataset($cbFilters);
        $cbCards   = $cbDataset['cards'];
        $cbGrand   = $cbDataset['grand'];
        $cbRows    = $cbDataset['all_rows'];
        $cbTotals  = $this->summarizeCrossModuleRows($cbRows);

        $filename = 'Land_Central_Combined_All_History_' . date('Y-m-d_His') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $fmtStages = static function (array $stages): string {
            if (empty($stages)) return '—';
            $parts = [];
            foreach ($stages as $st) {
                $s = strtolower((string)($st['status'] ?? 'pending'));
                if ($s === 'not_required' || $s === 'n/a') continue;
                $lbl  = ($s === 'bypassed') ? 'Mgmt Override' : ucfirst(str_replace('_', ' ', $s));
                $who  = !empty($st['by']) ? ' (' . $st['by'] . ')' : '';
                $when = !empty($st['at']) ? ' [' . date('d M Y h:i A', strtotime($st['at'])) . ']' : '';
                $parts[] = ($st['stage'] ?? 'Stage') . ': ' . $lbl . $who . $when;
            }
            return !empty($parts) ? implode(' | ', $parts) : '—';
        };

        echo "\xEF\xBB\xBF";
        echo '<table border="1" style="border-collapse:collapse; font-family:Arial,sans-serif; font-size:11.5px; margin-bottom:16px;">';
        echo '<tr><th colspan="8" style="background:#0f172a; color:#ffffff; font-size:14px; padding:10px; text-align:left;">TPHL ERP — Land Central Report: Combined All History (Land Acquisition Payments + Other Expense Modules) — Generated ' . date('d M Y h:i A') . '</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;">
                <th>Module Name</th>
                <th>Total Records</th>
                <th>Gross Requested (BDT)</th>
                <th>Valid / Active Req (BDT)</th>
                <th>Total Paid / Disbursed (BDT)</th>
                <th>Approved — Unpaid (BDT)</th>
                <th>Pending Approval (BDT)</th>
                <th>Rejected (BDT)</th>
              </tr>';
        foreach ($cbCards as $c) {
            echo '<tr>';
            echo '<td style="font-weight:bold;">' . htmlspecialchars($c['name']) . '</td>';
            echo '<td style="text-align:center;">' . (int)$c['total_count'] . ' (Paid: ' . (int)$c['paid_count'] . ')</td>';
            echo '<td style="text-align:right;">' . number_format((float)$c['gross_requested_amount'], 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$c['active_requested_amount'], 2) . '</td>';
            echo '<td style="text-align:right; font-weight:bold; color:#15803d;">' . number_format((float)$c['paid_amount'], 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$c['approved_unpaid_amount'], 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$c['pending_amount'], 2) . '</td>';
            echo '<td style="text-align:right; color:#b91c1c;">' . number_format((float)$c['rejected_amount'], 2) . ' (' . (int)$c['rejected_count'] . ')</td>';
            echo '</tr>';
        }
        echo '<tr style="background:#f1f5f9; font-weight:bold;">';
        echo '<td>GRAND TOTAL (LAND + ALL OTHER MODULES)</td>';
        echo '<td style="text-align:center;">' . (int)$cbGrand['total_count'] . ' (Paid: ' . (int)$cbGrand['paid_count'] . ')</td>';
        echo '<td style="text-align:right;">' . number_format((float)$cbGrand['gross_requested_amount'], 2) . '</td>';
        echo '<td style="text-align:right;">' . number_format((float)$cbGrand['active_requested_amount'], 2) . '</td>';
        echo '<td style="text-align:right; color:#15803d;">' . number_format((float)$cbGrand['paid_amount'], 2) . '</td>';
        echo '<td style="text-align:right;">' . number_format((float)$cbGrand['approved_unpaid_amount'], 2) . '</td>';
        echo '<td style="text-align:right;">' . number_format((float)$cbGrand['pending_amount'], 2) . '</td>';
        echo '<td style="text-align:right; color:#b91c1c;">' . number_format((float)$cbGrand['rejected_amount'], 2) . ' (' . (int)$cbGrand['rejected_count'] . ')</td>';
        echo '</tr>';
        echo '</table><br>';

        echo '<table border="1" style="border-collapse:collapse; font-family:Arial,sans-serif; font-size:11.5px;">';
        echo '<tr style="background:#1e293b; color:#ffffff; font-weight:bold;">
                <th>SL</th>
                <th>Module</th>
                <th>Req No</th>
                <th>Requested By</th>
                <th>Role Type</th>
                <th>Requisition Date &amp; Time</th>
                <th>Project / Location / Dept</th>
                <th>Category / Landowner / Item</th>
                <th>Purpose / Deed Details</th>
                <th>Approval Chain</th>
                <th>Requested (BDT)</th>
                <th>Approved (BDT)</th>
                <th>Paid (BDT)</th>
                <th>Status</th>
                <th>Disbursed By</th>
                <th>Disbursed Date &amp; Time</th>
                <th>Payment Method / Ref / Voucher</th>
              </tr>';

        $sl = 1;
        foreach ($cbRows as $r) {
            $reqWhen  = !empty($r['created_at']) ? date('d M Y, h:i A', strtotime($r['created_at'])) : '—';
            $paidWhen = !empty($r['paid_at']) ? date('d M Y, h:i A', strtotime($r['paid_at'])) : '—';
            $projLoc  = array_filter([$r['project_name'] ?? null, $r['branch_name'] ?? null, $r['dept_name'] ?? null]);
            $payRefs  = [];
            if (!empty($r['payment_method'])) $payRefs[] = 'Method: ' . $r['payment_method'];
            if (!empty($r['transaction_no'])) $payRefs[] = 'Ref: ' . preg_replace('/\s+/', ', ', trim((string)$r['transaction_no']));
            if (!empty($r['coa_code']) || !empty($r['coa_name'])) {
                $payRefs[] = 'A/C: ' . trim(($r['coa_code'] ? '[' . $r['coa_code'] . '] ' : '') . ($r['coa_name'] ?? ''));
            }
            if (!empty($r['journal_number'])) $payRefs[] = 'Voucher: ' . $r['journal_number'];

            $purpFull = preg_replace('/\s+/', ' ', trim((string)$r['purpose']));
            if (!empty($r['extra_note'])) {
                $purpFull .= ($purpFull !== '' ? ' | ' : '') . $r['extra_note'];
            }

            echo '<tr>';
            echo '<td>' . $sl++ . '</td>';
            echo '<td style="font-weight:bold;">' . htmlspecialchars($r['module_name']) . '</td>';
            echo '<td style="font-weight:bold;">' . htmlspecialchars($r['ref_code']) . '</td>';
            echo '<td>' . htmlspecialchars($r['requester_name']) . '</td>';
            echo '<td>' . htmlspecialchars($r['land_role_badge']) . '</td>';
            echo '<td>' . htmlspecialchars($reqWhen) . '</td>';
            echo '<td>' . htmlspecialchars(!empty($projLoc) ? implode(' | ', $projLoc) : '—') . '</td>';
            echo '<td>' . htmlspecialchars($r['category_label'] ?: '—') . '</td>';
            echo '<td>' . htmlspecialchars($purpFull ?: '—') . '</td>';
            echo '<td>' . htmlspecialchars($fmtStages($r['approval_stages'] ?? [])) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$r['requested_amount'], 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)$r['approved_amount'], 2) . '</td>';
            echo '<td style="text-align:right; font-weight:bold;">' . number_format((float)$r['paid_amount'], 2) . '</td>';
            echo '<td>' . htmlspecialchars($r['status_label']) . '</td>';
            echo '<td>' . htmlspecialchars($r['paid_by_name'] ?: ($r['is_paid'] ? 'Accounts' : '—')) . '</td>';
            echo '<td>' . htmlspecialchars($paidWhen) . '</td>';
            echo '<td>' . htmlspecialchars(!empty($payRefs) ? implode(' | ', $payRefs) : '—') . '</td>';
            echo '</tr>';
        }

        echo '<tr style="background:#f1f5f9; font-weight:bold;">
                <td colspan="10" style="text-align:right;">FILTERED COMBINED TOTALS (' . (int)$cbTotals['total_count'] . ' Records | Paid: ' . (int)$cbTotals['paid_count'] . ' | Rejected: ' . (int)$cbTotals['rejected_count'] . '):</td>
                <td style="text-align:right;">Gross: ' . number_format((float)$cbTotals['gross_requested_amount'], 2) . '<br>Valid: ' . number_format((float)$cbTotals['active_requested_amount'], 2) . '</td>
                <td style="text-align:right;">' . number_format((float)$cbTotals['approved_amount'], 2) . '</td>
                <td style="text-align:right; color:#15803d;">' . number_format((float)$cbTotals['paid_amount'], 2) . '</td>
                <td colspan="4">Approved Unpaid: ' . number_format((float)$cbTotals['approved_unpaid_amount'], 2) . ' | Pending: ' . number_format((float)$cbTotals['pending_amount'], 2) . ' | Rejected: ' . number_format((float)$cbTotals['rejected_amount'], 2) . '</td>
              </tr>';
        echo '</table>';
        exit;
    }

    /**
     * Excel (.xls) Export of all filtered Land Purchase Report rows
     * Route: con-land-purchase-report/export
     */
    public function export()
    {
        $this->checkAccess(false);

        $filters = $this->extractFilters();
        $rows    = $this->reportModel->getReport($filters, null, 0);
        $summary = $this->reportModel->computeSummaryFromRows($rows);

        $filename = 'Land_Purchase_Report_' . date('Y-m-d_His') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $fmtStage = static function (array $s): string {
            $st = strtolower($s['status'] ?? 'n/a');
            if ($st === 'n/a') return '—';
            if ($st === 'not_required') return 'Not Required';
            if ($st === 'historical') return 'Historical (CSV)';
            if ($st === 'bypassed') return 'Mgmt Override';
            $lbl  = ucfirst($st);
            $who  = !empty($s['by']) ? ' (' . $s['by'] . ')' : '';
            $when = (!empty($s['at']) && strpos($s['at'], '0000-00-00') === false) ? ' [' . date('d M Y', strtotime($s['at'])) . ']' : '';
            return $lbl . $who . $when;
        };

        echo "\xEF\xBB\xBF";
        echo '<table border="1" style="border-collapse:collapse; font-family:Arial,sans-serif; font-size:11.5px;">';
        echo '<tr><th colspan="25" style="background:#0f172a; color:#ffffff; font-size:14px; padding:10px; text-align:left;">TPHL ERP — Land Purchase Report (Land Details, Requisitions, Approvals, Disbursements &amp; Post-Payment Purchase Status) — Generated ' . date('d M Y h:i A') . '</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;">
                <th>SL</th>
                <th>Data Source</th>
                <th>Project Name</th>
                <th>Location</th>
                <th>Landowner Name &amp; Phone</th>
                <th>Company Receiver / Broker</th>
                <th>Land Area</th>
                <th>Rate / Unit (BDT)</th>
                <th>Agreed Land Valuation (BDT)</th>
                <th>Req No &amp; Date</th>
                <th>Req Type &amp; Purpose</th>
                <th>Requested / Uploaded By</th>
                <th>Requested Amount (BDT)</th>
                <th>1st Approval (Purchase Head)</th>
                <th>2nd Approval (Operation Head)</th>
                <th>3rd Approval (Accounts Head)</th>
                <th>Final Approval (Management)</th>
                <th>Paid Status</th>
                <th>Paid Amount (BDT)</th>
                <th>Paid By &amp; Date</th>
                <th>Payment Method / Txn / Journal</th>
                <th>Deal Remaining Due (BDT)</th>
                <th>Post-Payment Purchase Status</th>
                <th>Bayana Execution</th>
                <th>Deed Registration &amp; Mutation</th>
              </tr>';

        $sl = 1;
        foreach ($rows as $r) {
            $isCsvBacklog = !empty($r['is_csv_backlog']);
            $sourceTxt    = $isCsvBacklog ? 'Backlog (CSV Uploaded)' : 'Live ERP Entry';
            $ownerTxt     = ($r['land_owner_name'] ?? '—') . (!empty($r['land_owner_phone']) ? ' (' . $r['land_owner_phone'] . ')' : '');
            $recParts = [];
            if (!empty($r['land_receiver_name'])) $recParts[] = 'Receiver: ' . $r['land_receiver_name'];
            if (!empty($r['media_broker_info']))  $recParts[] = 'Broker: ' . $r['media_broker_info'];
            $recTxt = !empty($recParts) ? implode(' | ', $recParts) : '—';

            $areaTxt = number_format((float)($r['total_area'] ?? 0), 2) . ' ' . ucfirst($r['area_unit'] ?? 'decimal');
            $hasReq  = !empty($r['req_id']);
            $reqNoTxt = $hasReq
                ? ('LFR-' . (int)$r['req_id'] . (!empty($r['req_created_at']) ? ($isCsvBacklog ? ' (Imported: ' : ' (') . date('d M Y', strtotime($r['req_created_at'])) . ')' : ''))
                : 'No Requisition';
            $reqTypeTxt = $hasReq
                ? (($r['requisition_type'] ?? '—') . (!empty($r['cost_purpose']) ? ' [' . $r['cost_purpose'] . ']' : '') . (!empty($r['req_purpose']) ? ' — ' . preg_replace('/\s+/', ' ', trim($r['req_purpose'])) : ''))
                : '—';
            $reqByTxt = $hasReq
                ? (($isCsvBacklog ? 'Uploaded by: ' : '') . ($r['requester_name'] ?? '—') . (!$isCsvBacklog && !empty($r['requester_role']) ? ' (' . $r['requester_role'] . ')' : ''))
                : '—';

            $chain = $r['approval_chain'] ?? [];
            $paidDateStr = (!empty($r['accounts_paid_at']) && strpos($r['accounts_paid_at'], '0000-00-00') === false)
                ? date('d M Y', strtotime($r['accounts_paid_at']))
                : '';
            if (!empty($r['is_req_paid'])) {
                $paidByTxt = $isCsvBacklog
                    ? ('Backlog CSV Record' . ($paidDateStr ? ' (Paid: ' . $paidDateStr . ')' : ''))
                    : (($r['paid_by_name'] ?: 'Accounts') . ($paidDateStr ? ' (' . $paidDateStr . ')' : ''));
            } else {
                $paidByTxt = '—';
            }

            $payRefParts = [];
            if (!empty($r['payment_method'])) $payRefParts[] = $r['payment_method'];
            if (!empty($r['transaction_no'])) $payRefParts[] = 'Ref: ' . preg_replace('/\s+/', ' ', trim($r['transaction_no']));
            if (!empty($r['journal_number'])) $payRefParts[] = 'JRN: ' . $r['journal_number'];
            $payRefTxt = !empty($payRefParts) ? implode(' | ', $payRefParts) : '—';

            $bayTxt = !empty($r['is_bayana_done'])
                ? ('Completed' . (!empty($r['effective_bayana_date']) ? ' (' . date('d M Y', strtotime($r['effective_bayana_date'])) . ')' : '') . ((float)($r['bayana_logged_amount'] ?? 0) > 0 ? ' — BDT ' . number_format((float)$r['bayana_logged_amount'], 2) : ''))
                : 'Pending';

            if (!empty($r['is_registered'])) {
                $deedNo  = !empty($r['registration_no']) ? preg_replace('/\s+/', ' ', trim($r['registration_no'])) : 'Registered';
                $regDate = !empty($r['effective_reg_date']) ? ' (' . date('d M Y', strtotime($r['effective_reg_date'])) . ')' : '';
                $office  = !empty($r['sub_registry_office']) ? ' @ ' . $r['sub_registry_office'] : '';
                $mut     = ' | Mutation: ' . ($r['mutation_status'] ?: 'Pending');
                $regTxt  = $deedNo . $regDate . $office . $mut;
            } else {
                $regTxt = 'Pending';
            }

            $phColTxt = $isCsvBacklog ? 'Backlog (CSV Uploaded)' : $fmtStage($chain['purchase_head'] ?? []);
            $opColTxt = $isCsvBacklog ? 'Backlog (CSV Uploaded)' : $fmtStage($chain['op_head'] ?? []);
            $ahColTxt = $isCsvBacklog ? 'Backlog (CSV Uploaded)' : $fmtStage($chain['accounts_head'] ?? []);
            $mgColTxt = $isCsvBacklog ? 'Backlog (CSV Uploaded)' : $fmtStage($chain['management'] ?? []);

            echo '<tr>';
            echo '<td>' . $sl++ . '</td>';
            echo '<td style="font-weight:bold;">' . htmlspecialchars($sourceTxt) . '</td>';
            echo '<td>' . htmlspecialchars($r['effective_project_name'] ?? '—') . '</td>';
            echo '<td>' . htmlspecialchars($r['location'] ?: '—') . '</td>';
            echo '<td>' . htmlspecialchars($ownerTxt) . '</td>';
            echo '<td>' . htmlspecialchars($recTxt) . '</td>';
            echo '<td>' . htmlspecialchars($areaTxt) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)($r['price_per_unit'] ?? 0), 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)($r['land_valuation'] ?? 0), 2) . '</td>';
            echo '<td>' . htmlspecialchars($reqNoTxt) . '</td>';
            echo '<td>' . htmlspecialchars($reqTypeTxt) . '</td>';
            echo '<td>' . htmlspecialchars($reqByTxt) . '</td>';
            echo '<td style="text-align:right;">' . ($hasReq ? number_format((float)($r['requested_amount'] ?? 0), 2) : '0.00') . '</td>';
            echo '<td>' . htmlspecialchars($phColTxt) . '</td>';
            echo '<td>' . htmlspecialchars($opColTxt) . '</td>';
            echo '<td>' . htmlspecialchars($ahColTxt) . '</td>';
            echo '<td>' . htmlspecialchars($mgColTxt) . '</td>';
            echo '<td>' . htmlspecialchars($r['workflow_stage_label'] ?? '—') . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)($r['paid_amount'] ?? 0), 2) . '</td>';
            echo '<td>' . htmlspecialchars($paidByTxt) . '</td>';
            echo '<td>' . htmlspecialchars($payRefTxt) . '</td>';
            echo '<td style="text-align:right;">' . number_format((float)($r['deal_remaining_due'] ?? 0), 2) . '</td>';
            echo '<td>' . htmlspecialchars($r['purchase_exec_label'] ?? '—') . '</td>';
            echo '<td>' . htmlspecialchars($bayTxt) . '</td>';
            echo '<td>' . htmlspecialchars($regTxt) . '</td>';
            echo '</tr>';
        }

        echo '<tr style="background:#f1f5f9; font-weight:bold;">
                <td colspan="8" style="text-align:right;">DEDUPLICATED PORTFOLIO &amp; REQUISITION TOTALS (' . number_format($summary['total_deals']) . ' Land Deals [ERP: ' . number_format($summary['erp_deals_count']) . ', CSV Backlog: ' . number_format($summary['csv_deals_count']) . '] / ' . number_format($summary['total_requisitions']) . ' Requisitions)</td>
                <td style="text-align:right;">' . number_format($summary['total_land_valuation'], 2) . '</td>
                <td colspan="3" style="text-align:right;">Total Requisitioned:</td>
                <td style="text-align:right;">' . number_format($summary['total_requested_amount'], 2) . '</td>
                <td colspan="5" style="text-align:right;">Total Paid (' . number_format($summary['paid_requisitions']) . ' Paid):</td>
                <td style="text-align:right;">' . number_format($summary['total_paid_amount'], 2) . '</td>
                <td colspan="2" style="text-align:right;">Remaining Land Due:</td>
                <td style="text-align:right;">' . number_format($summary['total_remaining_due'], 2) . '</td>
                <td colspan="3">Registered: ' . number_format($summary['registered_deals']) . ' | Bayana: ' . number_format($summary['bayana_only_deals']) . ' | Selected: ' . number_format($summary['selected_only_deals']) . '</td>
              </tr>';
        echo '</table>';
        exit;
    }
}
