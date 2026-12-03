<?php
namespace Phase2;

use Controller;
use Con_PurchaseToPaymentReport;

class Con_PurchaseToPaymentReportController extends Controller
{
    protected $db;
    protected $reportModel;

    public function __construct($db)
    {
        $this->db = $db;
        $this->reportModel = new Con_PurchaseToPaymentReport($db);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Check permission for Purchase to Payment Report.
     */
    private function checkAccess(bool $isJson = false): void
    {
        $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $allowed = hasPermission('Purchase to Payment Report') || in_array($roleId, [1, 3], true);

        if (!$allowed) {
            if ($isJson) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
                exit;
            }
            setError('You do not have permission to access the Purchase to Payment Report.');
            header('Location: ' . $GLOBALS['base_url'] . '/con-dashboard');
            exit;
        }
    }

    /**
     * Extract normalized filters from GET request.
     */
    private function extractFilters(): array
    {
        $dateType = trim($_GET['date_type'] ?? 'payment_date');
        if (!in_array($dateType, ['payment_date', 'po_date', 'pr_date'], true)) {
            $dateType = 'payment_date';
        }

        return [
            'project_id'     => trim($_GET['project_id'] ?? ''),
            'vendor_id'      => trim($_GET['vendor_id'] ?? ''),
            'cst_status'     => trim($_GET['cst_status'] ?? ''),
            'payment_status' => trim($_GET['payment_status'] ?? ''),
            'date_type'      => $dateType,
            'start_date'     => trim($_GET['start_date'] ?? ''),
            'end_date'       => trim($_GET['end_date'] ?? ''),
            'search'         => trim($_GET['search'] ?? ''),
        ];
    }

    /**
     * Resolve per_page and pagination offset consistently for both Web View & Print View.
     */
    private function resolvePagination(int $totalRecords): array
    {
        $rawPerPage     = strtolower(trim((string)($_GET['per_page'] ?? 'all')));
        $allowedNumeric = [10, 25, 50, 100, 250, 500];

        if ($rawPerPage === 'all') {
            $perPage  = 'all';
            $limitArg = null;
        } else {
            $perPageInt = (int)$rawPerPage;
            if (!in_array($perPageInt, $allowedNumeric, true)) {
                $perPage  = 'all';
                $limitArg = null;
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
     * Main Report Page
     * Route: con-purchase-to-payment-report
     */
    public function index()
    {
        $this->checkAccess(false);

        $filters      = $this->extractFilters();
        $totalRecords = $this->reportModel->countReport($filters);
        $pag          = $this->resolvePagination($totalRecords);

        $rows         = $this->reportModel->getReport($filters, $pag['limitArg'], $pag['offset']);
        $summary      = $this->reportModel->getSummaryStats($filters);
        $projectsList = $this->reportModel->getProjectsList();
        $vendorsList  = $this->reportModel->getVendorsList();

        $pagination = [
            'currentPage'  => $pag['currentPage'],
            'perPage'      => $pag['perPage'],
            'totalRecords' => $totalRecords,
            'totalPages'   => $pag['totalPages'],
            'offset'       => $pag['offset'],
            'startRecord'  => $totalRecords > 0 ? ($pag['offset'] + 1) : 0,
            'endRecord'    => min($pag['offset'] + count($rows), $totalRecords),
        ];

        return $this->view('phase2/purchase-orders/purchase-to-payment-report', [
            'current_route' => 'con-purchase-to-payment-report',
            'current_page'  => 'con-purchase-to-payment-report',
            'page_title'    => 'Purchase to Payment Report',
            'rows'          => $rows,
            'summary'       => $summary,
            'filters'       => $filters,
            'pagination'    => $pagination,
            'projectsList'  => $projectsList,
            'vendorsList'   => $vendorsList,
        ]);
    }

    /**
     * AJAX endpoint: VPR & Payment Disbursement breakdown for a PO
     * Route: con-purchase-to-payment-report/vpr-details/(\d+)
     */
    public function vprDetails($poId)
    {
        $this->checkAccess(true);

        header('Content-Type: application/json; charset=utf-8');
        $poId = (int)$poId;
        if ($poId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid Purchase Order ID.']);
            exit;
        }

        $details = $this->reportModel->getVprBreakdownByPo($poId);
        if (empty($details['po'])) {
            echo json_encode(['success' => false, 'message' => 'Purchase Order not found.']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'po'      => $details['po'],
            'vprs'    => $details['vprs'],
        ]);
        exit;
    }

    /**
     * Standalone Professional A4 Landscape Print View (respects selected per_page & page, minimal monochrome styling)
     * Route: con-purchase-to-payment-report/print
     */
    public function printReport()
    {
        $this->checkAccess(false);

        $filters      = $this->extractFilters();
        $totalRecords = $this->reportModel->countReport($filters);
        $pag          = $this->resolvePagination($totalRecords);
        $rows         = $this->reportModel->getReport($filters, $pag['limitArg'], $pag['offset']);

        // Calculate exact totals for the rows being printed (deduplicating PO Amount/Due per distinct PO)
        $printedSummary = [
            'total_payments'     => count($rows),
            'total_pos'          => 0,
            'total_po_amount'    => 0.0,
            'total_paid_amount'  => 0.0,
            'total_due_amount'   => 0.0,
            'fully_paid_pos'     => 0,
            'partially_paid_pos' => 0,
        ];
        $seenPoIds = [];
        foreach ($rows as $r) {
            $poId        = (int)($r['po_id'] ?? 0);
            $poAmt       = (float)($r['po_amount'] ?? 0);
            $paidAmt     = (float)($r['paid_amount'] ?? 0);
            $poTotalPaid = (float)($r['po_total_paid'] ?? $paidAmt);
            $dueAmt      = (float)($r['remaining_due'] ?? 0);

            $printedSummary['total_paid_amount'] += $paidAmt;

            if ($poId > 0 && !isset($seenPoIds[$poId])) {
                $seenPoIds[$poId] = true;
                $printedSummary['total_pos']++;
                $printedSummary['total_po_amount']  += $poAmt;
                $printedSummary['total_due_amount'] += $dueAmt;
                if ($poTotalPaid >= $poAmt - 0.01) {
                    $printedSummary['fully_paid_pos']++;
                } else {
                    $printedSummary['partially_paid_pos']++;
                }
            }
        }

        $selectedProjectName = !empty($filters['project_id'])
            ? $this->reportModel->getProjectNameById((int)$filters['project_id'])
            : null;
        $selectedVendorName = !empty($filters['vendor_id'])
            ? $this->reportModel->getVendorNameById((int)$filters['vendor_id'])
            : null;

        $printedBy = $_SESSION['user']['full_name'] ?? ($_SESSION['user']['name'] ?? 'System User');
        $base_url  = $GLOBALS['base_url'] ?? '';

        $viewData = [
            'base_url'             => $base_url,
            'page_title'           => 'Purchase to Payment Report',
            'rows'                 => $rows,
            'summary'              => $printedSummary,
            'filters'              => $filters,
            'selectedProjectName'  => $selectedProjectName,
            'selectedVendorName'   => $selectedVendorName,
            'printedBy'            => $printedBy,
            'startOffset'          => $pag['offset'],
            'totalMatchingRecords' => $totalRecords,
            'perPage'              => $pag['perPage'],
            'currentPage'          => $pag['currentPage'],
        ];

        extract($viewData);
        include dirname(dirname(__DIR__)) . '/views/phase2/purchase-orders/purchase-to-payment-report-print.php';
        exit;
    }

    /**
     * Excel Export (.xls) of all filtered records
     * Route: con-purchase-to-payment-report/export
     */
    public function export()
    {
        $this->checkAccess(false);

        $filters = $this->extractFilters();
        $rows    = $this->reportModel->getReport($filters, null, 0);
        $summary = $this->reportModel->getSummaryStats($filters);

        $filename = 'Purchase_to_Payment_Report_' . date('Y-m-d_His') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo "\xEF\xBB\xBF";
        echo '<table border="1" style="border-collapse:collapse; font-family:Arial,sans-serif; font-size:12px;">';
        echo '<tr><th colspan="14" style="background:#1e293b; color:#ffffff; font-size:15px; padding:10px; text-align:left;">Purchase to Payment Report (Paid Approved Purchase Orders) — Generated ' . date('d M Y h:i A') . '</th></tr>';
        echo '<tr style="background:#e2e8f0; font-weight:bold;">
                <th>SL</th>
                <th>Project Name</th>
                <th>PR Number</th>
                <th>PR Created By</th>
                <th>PR Date</th>
                <th>PO Number</th>
                <th>PO Date</th>
                <th>PO Status</th>
                <th>PO Vendor</th>
                <th>Paid Vendor</th>
                <th>PO Amount (BDT)</th>
                <th>Paid Amount (BDT)</th>
                <th>Payment Date</th>
                <th>Payment Status</th>
              </tr>';

        $sl = 1;
        foreach ($rows as $row) {
            $prDate     = !empty($row['pr_date']) ? date('d M Y', strtotime($row['pr_date'])) : 'N/A';
            $poDate     = !empty($row['po_date']) ? date('d M Y', strtotime($row['po_date'])) : 'N/A';
            $payDateStr = !empty($row['payment_date']) ? date('d M Y', strtotime($row['payment_date'])) : '—';
            $cstLabel   = !empty($row['cst_id'])
                ? 'CST-' . $row['cst_id'] . (!empty($row['cst_date']) ? ' (' . date('d M Y', strtotime($row['cst_date'])) . ')' : '')
                : (!empty($row['po_upload_from']) ? 'No CST (' . $row['po_upload_from'] . ')' : 'No CST');
            $paidVendor  = !empty($row['paid_vendor_name']) ? $row['paid_vendor_name'] : '—';
            $poAmtVal    = (float)($row['po_amount'] ?? 0);
            $paidAmtVal  = (float)($row['paid_amount'] ?? 0);
            $poTotalPaid = (float)($row['po_total_paid'] ?? $paidAmtVal);
            $dueAmtVal   = (float)($row['remaining_due'] ?? 0);
            $payStatusTxt = ($poTotalPaid >= $poAmtVal - 0.01)
                ? 'Fully Paid'
                : 'Partially Paid (Due: ' . number_format($dueAmtVal, 2) . ')';

            echo '<tr>';
            echo '<td>' . $sl++ . '</td>';
            echo '<td>' . htmlspecialchars($row['project_name'] ?? 'N/A') . '</td>';
            echo '<td>' . (!empty($row['pr_id']) ? 'PR-' . $row['pr_id'] : '—') . '</td>';
            echo '<td>' . htmlspecialchars($row['pr_created_by_name'] ?? '—') . '</td>';
            echo '<td>' . $prDate . '</td>';
            echo '<td>PO-' . (int)$row['po_id'] . '</td>';
            echo '<td>' . $poDate . '</td>';
            echo '<td>' . htmlspecialchars($row['po_status'] ?? '—') . '</td>';
            echo '<td>' . htmlspecialchars($row['po_vendor_name'] ?? '—') . '</td>';
            echo '<td>' . htmlspecialchars($paidVendor) . '</td>';
            echo '<td style="text-align:right;">' . number_format($poAmtVal, 2) . '</td>';
            echo '<td style="text-align:right;">' . number_format($paidAmtVal, 2) . '</td>';
            echo '<td>' . $payDateStr . '</td>';
            echo '<td>' . htmlspecialchars($payStatusTxt) . '</td>';
            echo '</tr>';
        }

        echo '<tr style="background:#f1f5f9; font-weight:bold;">
                <td colspan="10" style="text-align:right;">TOTAL (' . number_format($summary['total_payments']) . ' Payments / ' . number_format($summary['total_pos']) . ' POs)</td>
                <td style="text-align:right;">' . number_format($summary['total_po_amount'], 2) . '</td>
                <td style="text-align:right;">' . number_format($summary['total_paid_amount'], 2) . '</td>
                <td colspan="2">Partial Due Total: ' . number_format($summary['total_due_amount'], 2) . '</td>
              </tr>';
        echo '</table>';
        exit;
    }
}
