<?php
namespace Phase2;

use Controller;
use Con_VendorPaymentRequest;
use Con_Vendor;
use Con_PurchaseOrder;
use Con_FinancialTransaction;
use ApprovalRequest;
use Project;
use AccountMailService;

require_once __DIR__ . '/../../views/accounts/AccountMailService.php';

class Con_VendorPaymentRequestController extends Controller
{
    protected $db;
    protected $model;
    protected $vendorModel;
    protected $projectModel;
    protected $poModel;
    protected $txnModel;
    protected $approvalModel;
    protected $mailService;
    protected $userRole;
    protected $userId;

    public function __construct($db)
    {
        $this->db            = $db;
        $this->model         = new Con_VendorPaymentRequest($db);
        $this->vendorModel   = new Con_Vendor($db);
        $this->projectModel  = new Project($db);
        $this->poModel       = new Con_PurchaseOrder($db);
        $this->txnModel      = new Con_FinancialTransaction($db);
        $this->approvalModel = new ApprovalRequest($db);
        $this->mailService   = new AccountMailService($db);

        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->userId   = $_SESSION['user']['id'] ?? null;
        $this->userRole = isset($_SESSION['user']['role_id']) ? (int)$_SESSION['user']['role_id'] : null;
    }

    // =========================================================================
    // ROLE HELPERS
    // =========================================================================

    /** Roles 1 (Admin), 3 (Super Admin), 38 (DCEO/Directors), 20 (Operation Head/Site Operator), 32 (Admin Operation) can approve */
    private function canApprove()
    {
        $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        if (in_array($this->userRole, [33, 34, 35], true) || in_array($roleName, ['chief officer', 'management viewer', 'seal ceo', 'director_admin'], true)) {
            return false;
        }
        return (
            in_array($this->userRole, [1, 3, 20, 32, 38]) 
            || strpos($roleName, 'admin') !== false 
            || strpos($roleName, 'management') !== false
            || strpos($roleName, 'director') !== false
            || strpos($roleName, 'dceo') !== false
            || strpos($roleName, 'operation') !== false
            || strpos($roleName, 'operator') !== false
        );
    }
    
    /** Roles that can do Purchase Team Leader Review (Role 31) */
    private function canReviewTeamLeader()
    {
        $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        if (in_array($roleId, [33, 34, 35], true) || in_array($roleName, ['chief officer', 'management viewer', 'seal ceo', 'director_admin'], true)) {
            return false;
        }
        return (
            in_array($roleId, [31, 17, 1, 3, 38], true)
            || strpos($roleName, 'purchase team leader') !== false
            || strpos($roleName, 'senior purchase') !== false
            || $this->canApprovePurchaseHead()
        );
    }

    /** Roles that can do Purchase Head Approval (Role 17 only + Management 1, 3, 38) */
    private function canApprovePurchaseHead()
    {
        $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        if (in_array($roleId, [33, 34, 35], true) || in_array($roleName, ['chief officer', 'management viewer', 'seal ceo', 'director_admin'], true)) {
            return false;
        }
        $secRoleId = (int)($_SESSION['user']['secondary_role_id'] ?? 0);
        $priRoleId = (int)($_SESSION['user']['primary_role_id'] ?? 0);
        return (
            in_array($roleId, [17, 1, 3, 38], true) || in_array(17, [$secRoleId, $priRoleId], true)
            || strpos($roleName, 'purchase head') !== false
            || strpos($roleName, 'head of purchase') !== false
            || strpos($roleName, 'director') !== false
            || strpos($roleName, 'dceo') !== false
        );
    }

    /** Roles that can do QC Approval */
    private function canApproveQC()
    {
        $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        if (in_array($roleId, [33, 34, 35], true) || in_array($roleName, ['chief officer', 'management viewer', 'seal ceo', 'director_admin'], true)) {
            return false;
        }
        return (
            $roleId === 24
            || strpos($roleName, 'qc') !== false 
            || strpos($roleName, 'quality controller') !== false 
            || hasPermission('QC & Internal Audit') 
            || hasPermission('QC Dashboard') 
            || $this->canApprove()
        );
    }

    /** Helper to get assigned project IDs for a user */
    private function getAssignedProjectIds(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT id FROM projects
            WHERE deleted_at IS NULL
              AND (site_engineer_id   = ?
                OR pm_id              = ?
                OR operation_head_id  = ?
                OR qc_id              = ?
                OR struct_engineer_id = ?
                OR draftsman_id       = ?
                OR landman_id         = ?
                OR architect_id       = ?
                OR estimator_id       = ?
                OR operator_id        = ?
                OR purchase_user_id   = ?)
        ");
        if ($stmt) {
            $stmt->bind_param('iiiiiiiiiii', $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $ids = [];
            while ($row = $result->fetch_assoc()) {
                $ids[] = (int)$row['id'];
            }
            return $ids;
        }
        return [];
    }

    /** Roles 1, 3, 6 (Accounts) can process payments */
    private function canProcessPayment()
    {
        $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        if (in_array($this->userRole, [33, 34, 35], true) || in_array($roleName, ['chief officer', 'management viewer', 'seal ceo', 'director_admin'], true)) {
            return false;
        }
        return (
            in_array($this->userRole, [1, 3, 6, 30]) 
            || strpos($roleName, 'admin') !== false 
            || strpos($roleName, 'management') !== false 
            || strpos($roleName, 'accounts') !== false
        );
    }

    // =========================================================================
    // LIST — role-based filtering
    // =========================================================================

    public function index()
    {
        // Roles 1 (Admin), 3 (Super Admin), 6 (Accounts), 22 (PM Head), 17 (Purchase Head) see ALL requests
        // Other roles only see their own requests OR requests for projects they are assigned to
        $roleName = strtolower($_SESSION['user']['role_name'] ?? '');
        $isPrivileged = (
            in_array($this->userRole, [1, 3, 33, 34, 35, 6, 22, 17, 23, 31])
            || strpos($roleName, 'admin') !== false
            || strpos($roleName, 'management') !== false
            || strpos($roleName, 'accounts') !== false
            || strpos($roleName, 'pm head') !== false
            || strpos($roleName, 'purchase head') !== false
            || strpos($roleName, 'purchase team leader') !== false
            || strpos($roleName, 'operation head') !== false
            || strpos($roleName, 'senior purchase executive') !== false
            || strpos($roleName, 'purchase executive') !== false
        );

        $filterUserId = null;
        $assignedProjectIds = [];
        $qcApprovedCheck = $this->canApproveQC();
        if (!$isPrivileged && !$qcApprovedCheck) {
            $filterUserId = $this->userId;
            $assignedProjectIds = $this->getAssignedProjectIds($this->userId);
        }

        // Handle debug output if requested
        if (isset($_GET['debug'])) {
            echo "<h2>Debug Mode</h2>";
            echo "<pre>";
            echo "Session User details:\n";
            print_r($_SESSION['user'] ?? 'No user in session');
            echo "\nUser Role ID: " . var_export($this->userRole, true) . "\n";
            echo "User ID: " . var_export($this->userId, true) . "\n";
            echo "Is Privileged: " . var_export($isPrivileged, true) . "\n";
            echo "Can Approve QC: " . var_export($qcApprovedCheck, true) . "\n";
            echo "Filter User ID: " . var_export($filterUserId, true) . "\n";
            echo "Assigned Project IDs: " . var_export($assignedProjectIds, true) . "\n";
            
            // Build the query to display it
            $sql = "SELECT pr.*,
                           v.name       AS vendor_name,
                           p.name       AS project_name,
                           po.id        AS po_number,
                           u.full_name  AS created_by_name,
                           ab.full_name AS approved_by_name,
                           ab_r.name    AS approved_by_role,
                           pb.full_name AS payment_by_name,
                           COALESCE(txn_sum.total_paid, 0) AS already_paid
                    FROM vendor_payment_requests pr
                    LEFT JOIN vendors v          ON v.id  = pr.vendor_id
                    LEFT JOIN projects p         ON p.id  = pr.project_id
                    LEFT JOIN purchase_orders po ON po.id = pr.purchase_order_id
                    LEFT JOIN users u            ON u.id  = pr.created_by
                    LEFT JOIN users ab           ON ab.id = pr.approved_by
                    LEFT JOIN roles ab_r         ON ab_r.id = ab.role_id
                    LEFT JOIN (
                        SELECT t1.ref_id, t1.processed_by
                        FROM con_financial_transactions t1
                        INNER JOIN (
                            SELECT MAX(id) AS max_id
                            FROM con_financial_transactions
                            WHERE ref_type = 'vendor_payment'
                            GROUP BY ref_id
                        ) t2 ON t1.id = t2.max_id
                    ) latest_txn ON latest_txn.ref_id = pr.id
                    LEFT JOIN users pb ON pb.id = latest_txn.processed_by
                    LEFT JOIN (
                        SELECT ref_id, SUM(amount_paid) AS total_paid
                        FROM con_financial_transactions
                        WHERE ref_type = 'vendor_payment'
                        GROUP BY ref_id
                    ) txn_sum ON txn_sum.ref_id = pr.id";

            $whereClauses = [];
            if ($filterUserId !== null) {
                $userCond = "pr.created_by = " . (int)$filterUserId;
                if (!empty($assignedProjectIds)) {
                    $idList = implode(',', array_map('intval', $assignedProjectIds));
                    $whereClauses[] = "($userCond OR pr.project_id IN ($idList))";
                } else {
                    $whereClauses[] = $userCond;
                }
            }

            if (!empty($whereClauses)) {
                $sql .= " WHERE " . implode(" AND ", $whereClauses);
            }
            $sql .= " ORDER BY pr.id DESC";

            echo "\nExecuting SQL Query:\n" . $sql . "\n";
            $res = $this->db->query($sql);
            if (!$res) {
                echo "\nMySQL Error: " . $this->db->error . "\n";
            } else {
                echo "\nQuery Succeeded! Rows returned: " . $res->num_rows . "\n";
                print_r($res->fetch_all(MYSQLI_ASSOC));
            }

            // Dump model details
            try {
                $reflector = new \ReflectionClass('Con_VendorPaymentRequest');
                echo "\nModel Class Source File: " . $reflector->getFileName() . "\n";
            } catch (\Throwable $e) {
                echo "\nReflection Error: " . $e->getMessage() . "\n";
            }

            echo "\nCalling \$this->model->getAll() directly:\n";
            try {
                $modelRes = $this->model->getAll($filterUserId, $assignedProjectIds);
                echo "Returned rows count: " . count($modelRes) . "\n";
                print_r($modelRes);
            } catch (\Throwable $e) {
                echo "Error calling getAll(): " . $e->getMessage() . "\n";
            }
            
            echo "</pre>";
            exit;
        }

        $filters = [
            'project_id'  => $_GET['project_id'] ?? '',
            'vendor_id'   => $_GET['vendor_id'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
            'status'      => $_GET['status'] ?? '',
            'search'      => trim($_GET['search'] ?? '')
        ];

        // Server-side pagination parameters (loads ONLY current page from MySQL)
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int)($_GET['per_page'] ?? 25);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 25;
        }
        $currentPage  = max(1, (int)($_GET['page'] ?? 1));
        $totalRecords = $this->model->countAll($filterUserId, $assignedProjectIds, $filters);
        $totalPages   = max(1, (int)ceil($totalRecords / $perPage));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $perPage;

        $requests = $this->model->getAll($filterUserId, $assignedProjectIds, $filters, $perPage, $offset);

        $pagination = [
            'currentPage'  => $currentPage,
            'perPage'      => $perPage,
            'totalRecords' => $totalRecords,
            'totalPages'   => $totalPages,
            'offset'       => $offset,
            'startRecord'  => $totalRecords > 0 ? ($offset + 1) : 0,
            'endRecord'    => min($offset + count($requests), $totalRecords),
        ];

        // AJAX partial response for instant live search & page switching (no full page reload)
        if (!empty($_GET['ajax']) && $_GET['ajax'] == '1') {
            if (ob_get_length()) ob_clean();
            $base_url = $GLOBALS['base_url'];
            $canProcessPayment = $this->canProcessPayment();

            ob_start();
            include dirname(dirname(__DIR__)) . '/views/phase2/vendor-payment-requests/partials/payment-rows.php';
            $rowsHtml = ob_get_clean();

            ob_start();
            include dirname(dirname(__DIR__)) . '/views/phase2/vendor-payment-requests/partials/payment-pagination.php';
            $paginationHtml = ob_get_clean();

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success'         => true,
                'rows_html'       => $rowsHtml,
                'pagination_html' => $paginationHtml,
                'total_records'   => $totalRecords,
                'current_page'    => $currentPage,
                'total_pages'     => $totalPages,
            ]);
            exit;
        }

        $filterCounts = $this->model->getFilterCounts($filterUserId, $assignedProjectIds);
        $materialCategories = $this->model->getMaterialCategories();

        $projectsList = [];
        $resProj = $this->db->query("SELECT id, name FROM projects WHERE deleted_at IS NULL ORDER BY name ASC");
        if ($resProj && $resProj->num_rows > 0) {
            while ($row = $resProj->fetch_assoc()) {
                $projectsList[] = $row;
            }
        } else {
            $projectsList = $this->projectModel->getAll();
        }

        $vendorsList = [];
        $resVend = $this->db->query("SELECT id, COALESCE(NULLIF(TRIM(company_name), ''), name) AS name, company_name FROM vendors ORDER BY name ASC");
        if ($resVend && $resVend->num_rows > 0) {
            while ($row = $resVend->fetch_assoc()) {
                $vendorsList[] = $row;
            }
        } else {
            $vendorsList = $this->vendorModel->getAll();
        }

        $this->view('phase2/vendor-payment-requests/payment-lists', [
            'current_route'       => 'con-vendor-payment-requests',
            'page_title'          => 'Vendor Payment Requests',
            'requests'            => $requests,
            'pagination'          => $pagination,
            'userRole'            => $this->userRole,
            'canProcessPayment'   => $this->canProcessPayment(),
            'canApprove'          => $this->canApprove(),
            'filters'             => $filters,
            'filterCounts'        => $filterCounts,
            'projectsList'        => $projectsList,
            'vendorsList'         => $vendorsList,
            'materialCategories'  => $materialCategories,
        ]);
    }

    // =========================================================================
    // CREATE
    // =========================================================================

    public function create()
    {
        // Filter projects to only those assigned to the current user
        // (as site engineer, operation head, PM, or admin/super-admin)
        $userId = (int)$this->userId;
        $roleId = (int)$this->userRole;

        // Payment create — show under construction projects
        $projectStmt = $this->db->query("SELECT id, name FROM projects WHERE deleted_at IS NULL AND under_construction = 1 ORDER BY name");
        $projects = ($projectStmt instanceof \mysqli_result)
            ? $projectStmt->fetch_all(MYSQLI_ASSOC)
            : [];

        $vendors      = $this->vendorModel->getAll();
        $paymentTypes = ['Advance', 'Partial', 'Final'];

        $coaList = getCOAExpenseList($this->db);
        $this->view('phase2/vendor-payment-requests/create-payment', [
            'current_route' => 'con-vendor-payment-requests',
            'page_title'    => 'Create Payment Request',
            'projects'      => $projects,
            'vendors'       => $vendors,
            'payment_types' => $paymentTypes,
            'all_pos'       => [],
            'coaList' => $coaList,
        ]);

    }

    // =========================================================================
    // STORE — auto-create approval_request
    // =========================================================================

    public function store()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $userId      = (int)($_SESSION['user']['id'] ?? 0);
        $vendorId    = (int)($_POST['vendor_id'] ?? 0);
        $paymentType = $_POST['payment_type'] ?? 'Final';
        $invoiceAmt  = (float)($_POST['invoice_amount'] ?? 0);
        // purchase_order_id is NOT NULL in DB — use 0 if not selected
        $poId        = (int)($_POST['purchase_order_id'] ?? 0);

        // Advance: no penalty deduction, net = invoice amount
        if ($paymentType === 'Advance') {
            $penaltyDeducted = 0.00;
            $netPayable      = $invoiceAmt;
        } else {
            $penaltyDeducted = $this->model->getPendingPenaltySum($vendorId);
            $netPayable      = max(0, $invoiceAmt - $penaltyDeducted);
        }

        $rawInvoiceNum = trim($_POST['invoice_number'] ?? '');
        if (empty($rawInvoiceNum) && $poId > 0) {
            $rawInvoiceNum = 'INV-PO-' . $poId;
        }

        $data = [
            'project_id'        => (int)($_POST['project_id'] ?? 0),
            'vendor_id'         => $vendorId,
            'purchase_order_id' => $poId,          // int (0 = no PO)
            'payment_type'      => $paymentType,
            'invoice_number'    => !empty($rawInvoiceNum) ? $rawInvoiceNum : null,
            'invoice_amount'    => $invoiceAmt,
            'penalty_deducted'  => $penaltyDeducted,
            'net_payable'       => $netPayable,
            'delivery_verified' => ($paymentType === 'Advance') ? 0 : (int)($_POST['delivery_verified'] ?? 0),
            'created_by'        => $userId,
            'creator_role_id'   => (int)$this->userRole,
            'account_id'        => !empty($_POST['account_id']) ? (int)$_POST['account_id'] : null,
        ];

        // Handle optional payment_attachment file upload
        if (!empty($_FILES['payment_attachment']['name'])) {
            $uploadResult = $this->handleFileUpload($_FILES['payment_attachment']);
            if ($uploadResult['success']) {
                $data['payment_attachment'] = $uploadResult['file_path'];
            } else {
                setError($uploadResult['message']);
                header("Location: {$GLOBALS['base_url']}/con-vendor-payment-create");
                exit;
            }
        }

        if (!$data['project_id'] || !$data['vendor_id'] || $data['invoice_amount'] <= 0) {
            setError('Project, Vendor, and a valid Amount are required.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-create");
            exit;
        }

        $id = $this->model->create($data);
        if ($id) {
            // Fetch project and vendor names for approval title
            $project = $this->db->query("SELECT name FROM projects WHERE id = " . (int)$data['project_id'])->fetch_assoc();
            $vendor  = $this->db->query("SELECT COALESCE(NULLIF(TRIM(company_name), ''), name) AS name FROM vendors WHERE id = " . (int)$vendorId)->fetch_assoc();

            // Self-Creation Auto-Skip: ONLY if submitted by Purchase Head (Role 17 primary/secondary), skip directly to QC; else 'purchase_head'
            $secRoleVpr = (int)($_SESSION['user']['secondary_role_id'] ?? 0);
            $priRoleVpr = (int)($_SESSION['user']['primary_role_id'] ?? 0);
            $isCreatorPHVpr = in_array(17, [(int)$this->userRole, $secRoleVpr, $priRoleVpr], true);
            $approveRole = $isCreatorPHVpr ? 'qc' : 'purchase_head';

            // Now create the approval_request for management immediately
            $this->approvalModel->create([
                'department'     => 'construction',
                'request_type'   => 'vendor_payment',
                'title'          => 'Vendor Payment — ' . ($vendor['name'] ?? '') . ' | ' . ($project['name'] ?? ''),
                'source_table'   => 'vendor_payment_requests',
                'source_id'      => $id,
                'requested_days' => 0,
                'requested_by'   => $userId,
                'approve_role'   => $approveRole,
                'meta_data'      => null,
                'request_amount' => $netPayable,
            ]);

            // Send email notification to Management + Accounts
            try {
                $this->mailService->sendVendorPaymentOnSubmission([
                    'invoice_amount' => $invoiceAmt,
                    'net_payable'    => $netPayable,
                    'payment_type'   => $paymentType,
                    'vendor_name'    => $vendor['name'] ?? '',
                    'project_name'   => $project['name'] ?? '',
                    'project_id'     => $data['project_id'],
                    'created_by'     => $userId,
                ]);
            } catch (\Exception $e) {
                error_log("Vendor Payment email (submission) failed: " . $e->getMessage());
            }

            $msg = ($paymentType === 'Advance')
                ? "Advance Payment Request created. Amount: ৳ " . number_format($invoiceAmt, 2)
                : "Payment Request created. Penalty deducted: ৳ " . number_format($penaltyDeducted, 2);
            setSuccess($msg);
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        } else {
            setError('Failed to create payment request.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-create");
        }
        exit;
    }

    // =========================================================================
    // SHOW — Enhanced single-page experience (like fund requests)
    // =========================================================================

    public function show($id)
    {
        $request = $this->model->find($id);
        if (!$request) {
            setError('Payment request not found.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-requests");
            exit;
        }

        // Fetch penalties linked to this request
        $penalties = [];
        $pStmt = $this->db->prepare("SELECT * FROM vendor_penalties WHERE payment_request_id = ?");
        if ($pStmt) {
            $pStmt->bind_param('i', $id);
            $pStmt->execute();
            $res = $pStmt->get_result();
            if ($res) {
                $penalties = $res->fetch_all(MYSQLI_ASSOC);
            }
        }

        // If Final/Partial: calculate total advance already paid for this PO
        $advancePaid = 0.00;
        if (!empty($request['purchase_order_id']) && $request['payment_type'] !== 'Advance') {
            $advancePaid = $this->model->getTotalAdvancePaid($request['purchase_order_id']);
        }

        // Fetch all payments for the same PO (for history)
        $poPayments = [];
        if (!empty($request['purchase_order_id'])) {
            $poPayments = $this->model->getByPurchaseOrder($request['purchase_order_id']);
        }

        // Get payment history (con_financial_transactions)
        $payments   = $this->txnModel->getByRef('vendor_payment', $id);
        $totalPaid  = $this->txnModel->getTotalPaidForSource('vendor_payment', $id);
        $payableAmt = (float)($request['approved_amount'] ?? $request['net_payable'] ?? 0);
        $dueAmount  = max(0, $payableAmt - $totalPaid);

        // Get linked approval_request for sync check
        $approvalReq = $this->getApprovalRequest($id);

        // Get banks for payment modal dropdown
        $resBanks = $this->db->query("SELECT id, bank_name, CONCAT(account_name, IF(account_number != '', CONCAT(' (', account_number, ')'), '')) as branch_name FROM company_bank_accounts WHERE status = 'active' ORDER BY is_default DESC, bank_name ASC");
        $banks = $resBanks ? $resBanks->fetch_all(MYSQLI_ASSOC) : [];

        // Fetch extra documents/notes added post-approval
        $this->model->ensureDocumentsTable();
        $documents = [];
        $stmtDoc = $this->db->prepare("SELECT d.*, u.full_name as uploaded_by_name FROM vendor_payment_request_documents d LEFT JOIN users u ON u.id = d.uploaded_by WHERE d.vendor_payment_request_id = ? ORDER BY d.id ASC");
        if ($stmtDoc) {
            $stmtDoc->bind_param('i', $id);
            $stmtDoc->execute();
            $documents = $stmtDoc->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtDoc->close();
        }

        // Fetch PO related stock for QC verification
        $poStocks = [];
        if (!empty($request['purchase_order_id']) && !empty($request['project_id'])) {
            $stmtStock = $this->db->prepare("
                SELECT poi.material_id, m.name AS material_name, m.unit, poi.quantity AS po_qty,
                       COALESCE((SELECT SUM(s.current_quantity) FROM con_stocks s JOIN con_warehouses w ON w.id = s.warehouse_id WHERE s.material_id = poi.material_id AND w.project_id = ?), 0) AS current_stock
                FROM purchase_order_items poi
                JOIN con_materials m ON m.id = poi.material_id
                WHERE poi.purchase_order_id = ?
            ");
            if ($stmtStock) {
                $stmtStock->bind_param('ii', $request['project_id'], $request['purchase_order_id']);
                $stmtStock->execute();
                $poStocks = $stmtStock->get_result()->fetch_all(MYSQLI_ASSOC);
            }
        }

        // Fetch linked expense adjustments (Settlements)
        $adjustments = [];
        $stmtAdj = $this->db->prepare("
            SELECT ea.*, u.full_name as requester_name 
            FROM expense_adjustments ea 
            JOIN users u ON ea.user_id = u.id 
            WHERE ea.cashout_request_id = ? AND ea.parent_type = 'vendor'
            ORDER BY ea.id DESC
        ");
        if ($stmtAdj) {
            $stmtAdj->bind_param('i', $id);
            $stmtAdj->execute();
            $adjustments = $stmtAdj->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        // Fetch material receiving logs (GRNs) against PO
        $materialLogs = [];
        if (!empty($request['purchase_order_id']) && (int)$request['purchase_order_id'] > 0) {
            $stmtMat = $this->db->prepare("
                SELECT mr.*, u.full_name as received_by_name, w.name as warehouse_name
                FROM material_receiving mr
                LEFT JOIN users u ON u.id = mr.received_by
                LEFT JOIN con_warehouses w ON w.id = mr.warehouse_id
                WHERE mr.purchase_order_id = ?
                ORDER BY mr.id DESC
            ");
            if ($stmtMat) {
                $stmtMat->bind_param('i', $request['purchase_order_id']);
                $stmtMat->execute();
                $resMat = $stmtMat->get_result();
                if ($resMat) {
                    $materialLogs = $resMat->fetch_all(MYSQLI_ASSOC);
                }
            }
        }

        // Fetch Selected Vendor Full Details
        $selectedVendor = null;
        if (!empty($request['vendor_id'])) {
            $vStmt = $this->db->prepare("SELECT id, name, phone, email, address, company_name FROM vendors WHERE id = ?");
            if ($vStmt) {
                $vStmt->bind_param('i', $request['vendor_id']);
                $vStmt->execute();
                $selectedVendor = $vStmt->get_result()->fetch_assoc();
            }
        }

        // Fetch CST & Quotation data linked via PO -> PR
        $cstInfo        = null;
        $cstMatrix      = null;
        $cstQuotations  = [];
        $prAttachment   = null;
        $poDetails      = null;

        if (!empty($request['purchase_order_id'])) {
            $poId = (int)$request['purchase_order_id'];
            $poStmt = $this->db->prepare("SELECT * FROM purchase_orders WHERE id = ?");
            if ($poStmt) {
                $poStmt->bind_param('i', $poId);
                $poStmt->execute();
                $poDetails = $poStmt->get_result()->fetch_assoc();
            }

            if ($poDetails && !empty($poDetails['request_id'])) {
                $prId = (int)$poDetails['request_id'];

                // 1. Fetch PR Details & Attachment
                $prDetails = null;
                $prStmt = $this->db->prepare("
                    SELECT pr.*, u.full_name AS requester_name, p.name AS pr_project_name 
                    FROM purchase_requests pr 
                    LEFT JOIN users u ON u.id = pr.created_by 
                    LEFT JOIN projects p ON p.id = pr.project_id 
                    WHERE pr.id = ?
                ");
                if ($prStmt) {
                    $prStmt->bind_param('i', $prId);
                    $prStmt->execute();
                    $prDetails = $prStmt->get_result()->fetch_assoc();
                    $prAttachment = $prDetails['attachment'] ?? null;
                }

                // 2. Fetch CST Comparison Header
                $cstStmt = $this->db->prepare("
                    SELECT qc.*, u.full_name AS prepared_by_name 
                    FROM quotation_comparisons qc 
                    LEFT JOIN users u ON u.id = qc.prepared_by 
                    WHERE qc.request_id = ?
                    LIMIT 1
                ");
                if ($cstStmt) {
                    $cstStmt->bind_param('i', $prId);
                    $cstStmt->execute();
                    $cstInfo = $cstStmt->get_result()->fetch_assoc();
                }

                // 3. Fetch all Quotations for this PR with full vendor info & attachments
                $qStmt = $this->db->prepare("
                    SELECT q.*, 
                           v.name AS vendor_name, 
                           v.phone AS vendor_phone, 
                           v.email AS vendor_email, 
                           v.address AS vendor_address, 
                           v.company_name AS vendor_company_name,
                           u.full_name AS quoted_by_name,
                           (SELECT SUM(qi.quantity * qi.unit_price) FROM quotation_items qi WHERE qi.quotation_id = q.id) AS total_quoted_amount
                    FROM quotations q 
                    LEFT JOIN vendors v ON v.id = q.vendor_id 
                    LEFT JOIN users u ON u.id = q.created_by
                    WHERE q.request_id = ?
                    ORDER BY q.id ASC
                ");
                if ($qStmt) {
                    $qStmt->bind_param('i', $prId);
                    $qStmt->execute();
                    $cstQuotations = $qStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                }

                // 4. Fetch CST Matrix
                try {
                    require_once dirname(dirname(__DIR__)) . '/models/Con_Quotation.php';
                    $quotModel = new \Con_Quotation($this->db);
                    $cstMatrix = $quotModel->buildComparison($prId);
                } catch (\Throwable $e) {
                    error_log("Error building CST comparison matrix for VPR {$id}: " . $e->getMessage());
                }
            }
        }

        $this->view('phase2/vendor-payment-requests/show-payment', [
            'current_route'     => 'con-vendor-payment-requests',
            'page_title'        => 'Payment Request Details',
            'request'           => $request,
            'penalties'         => $penalties,
            'advance_paid'      => $advancePaid,
            'po_payments'       => $poPayments,
            'payments'          => $payments,
            'total_paid'        => $totalPaid,
            'due_amount'        => $dueAmount,
            'payable_amount'    => $payableAmt,
            'approval_request'       => $approvalReq,
            'canApprove'             => $this->canApprove(),
            'canApproveQC'           => $this->canApproveQC(),
            'canApprovePurchaseHead' => $this->canApprovePurchaseHead(),
            'canReviewTeamLeader'    => $this->canReviewTeamLeader(),
            'canProcessPayment'      => $this->canProcessPayment(),
            'userRole'          => $this->userRole,
            'banks'             => $banks,
            'documents'         => $documents,
            'poStocks'          => $poStocks,
            'adjustments'       => $adjustments,
            'material_logs'     => $materialLogs,
            'selectedVendor'    => $selectedVendor,
            'cstInfo'           => $cstInfo,
            'cstMatrix'         => $cstMatrix,
            'cstQuotations'     => $cstQuotations,
            'prAttachment'      => $prAttachment,
            'poDetails'         => $poDetails,
            'prDetails'         => $prDetails,
            'latestRevision'    => (function() use ($id) {
                require_once __DIR__ . '/../../services/RequisitionRevisionService.php';
                return (new \RequisitionRevisionService($this->db))->getLatestActiveOrResubmitted('vendor_payment_requests', (int)$id);
            })(),
        ]);
    }

    // =========================================================================
    // ADD DOCUMENT & NOTE (POST-APPROVAL FLEXIBILITY)
    // =========================================================================

    public function addDocument($id)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $userId = (int)($_SESSION['user']['id'] ?? 0);
        $note = trim($_POST['note'] ?? '');

        // Upload file if present
        $documentPath = null;
        if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = $this->handleFileUpload($_FILES['document']);
            if ($uploadResult['success']) {
                $documentPath = $uploadResult['file_path'];
            } else {
                setError($uploadResult['message']);
                header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                exit;
            }
        }

        if (empty($note) && empty($documentPath)) {
            setError('Please provide a note or a document.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $this->model->ensureDocumentsTable();

        $stmt = $this->db->prepare(
            "INSERT INTO vendor_payment_request_documents (vendor_payment_request_id, document_path, note, uploaded_by, created_at) VALUES (?, ?, ?, ?, NOW())"
        );
        if ($stmt) {
            $stmt->bind_param('issi', $id, $documentPath, $note, $userId);
            if ($stmt->execute()) {
                setSuccess('Document/Note added successfully.');
            } else {
                setError('Failed to add document: ' . $stmt->error);
            }
            $stmt->close();
        } else {
            setError('Failed to save document. Database error: ' . $this->db->error);
        }

        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    // =========================================================================
    // PURCHASE TEAM LEADER REVIEW (Role 31 Optional Step)
    // =========================================================================

    public function reviewTeamLeader($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if (!$this->canReviewTeamLeader()) {
            setError('You are not authorized to review as Purchase Team Leader.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $request = $this->model->find($id);
        if (!$request || $request['status'] !== 'Submitted') {
            setError('Invalid request status for Team Leader review.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $note = trim($_POST['tl_note'] ?? '');
        if ($this->model->reviewPurchaseTeamLeader($id, $this->userId, $note)) {
            $tlNoteFull = "Reviewed & Forwarded by Purchase Team Leader. " . ($note ? "Note: {$note}" : "");
            $stmtAr = $this->db->prepare(
                "UPDATE approval_requests
                 SET approve_role = 'purchase_head',
                     status = 'pending',
                     approval_note = ?
                 WHERE source_table = 'vendor_payment_requests' AND source_id = ? AND status = 'pending'"
            );
            if ($stmtAr) {
                $stmtAr->bind_param('si', $tlNoteFull, $id);
                $stmtAr->execute();
                $stmtAr->close();
            }
            setSuccess('Vendor Payment Request reviewed and forwarded to Head of Purchase (Role 17).');
        } else {
            setError('Failed to record Team Leader review.');
        }

        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    // =========================================================================
    // HEAD OF PURCHASE APPROVE / REJECT (Role 17 Mandatory Step)
    // =========================================================================

    public function approvePurchaseHead($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if (!$this->canApprovePurchaseHead()) {
            setError('You are not authorized to perform Head of Purchase approval.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $request = $this->model->find($id);
        if (!$request || $request['status'] !== 'Submitted') {
            setError('Invalid request status for Head of Purchase approval.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $note = trim($_POST['ph_note'] ?? '');
        if ($this->model->approvePurchaseHead($id, $this->userId, $note)) {
            $phNoteFull = "Approved by Head of Purchase. " . ($note ? "Note: {$note}" : "");
            $stmtAr = $this->db->prepare(
                "UPDATE approval_requests
                 SET approve_role = 'qc',
                     status = 'pending',
                     approved_by = ?,
                     approved_at = NOW(),
                     approval_note = ?
                 WHERE source_table = 'vendor_payment_requests' AND source_id = ?"
            );
            if ($stmtAr) {
                $stmtAr->bind_param('isi', $this->userId, $phNoteFull, $id);
                $stmtAr->execute();
                $stmtAr->close();
            }
            require_once __DIR__ . '/../../services/RequisitionRevisionService.php';
            (new \RequisitionRevisionService($this->db))->markResolved('vendor_payment_requests', (int)$id);
            setSuccess('Vendor Payment Request approved by Head of Purchase. Forwarded to QC & Internal Audit.');
        } else {
            setError('Failed to approve as Head of Purchase.');
        }

        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    public function rejectPurchaseHead($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if (!$this->canApprovePurchaseHead()) {
            setError('You are not authorized to perform Head of Purchase rejection.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $request = $this->model->find($id);
        if (!$request || $request['status'] !== 'Submitted') {
            setError('Invalid request status for Head of Purchase rejection.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $note = trim($_POST['ph_note'] ?? 'Rejected by Head of Purchase');
        if ($this->model->rejectPurchaseHead($id, $this->userId, $note)) {
            $this->syncApprovalRequest($id, 'rejected', null, $note);
            setSuccess('Vendor Payment Request rejected by Head of Purchase.');
        } else {
            setError('Failed to reject payment request.');
        }

        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    // =========================================================================
    // APPROVE — Multi-Tier: Purchase Head -> QC -> Op Head -> Accounts Head -> Management (>10K)
    // =========================================================================

    public function approve($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $request = $this->model->find($id);
        if (!$request) {
            setError('Payment request not found.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['Approved'])) {
            setError('Invalid status.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if ($status === 'Approved') {
            if (!$this->canApprove()) {
                setError('You are not authorized to approve payment requests.');
                header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                exit;
            }
            if (!in_array($request['status'], ['Submitted', 'QC Approved', 'Approved', 'Partially_Paid'])) {
                setError('Payment request status is invalid for approval.');
                header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                exit;
            }

            $inputAmount = (float)($_POST['approved_amount'] ?? 0);
            $approvedAmtSoFar = (float)($request['approved_amount'] ?? 0);
            $netPayable = (float)($request['net_payable'] ?? 0);
            $qcApprovedAmount = (isset($request['qc_approved_amount']) && (float)$request['qc_approved_amount'] > 0)
                ? (float)$request['qc_approved_amount']
                : $netPayable;
            $unapprovedAmt = max(0, $netPayable - $approvedAmtSoFar);

            if ($inputAmount <= 0) {
                $inputAmount = ($request['status'] === 'Approved' || $request['status'] === 'Partially_Paid')
                    ? $unapprovedAmt
                    : $qcApprovedAmount;
            }

            if ($request['status'] === 'Approved' || $request['status'] === 'Partially_Paid') {
                $additionalApproved = $inputAmount;
                if ($additionalApproved > $unapprovedAmt + 0.01) {
                    $additionalApproved = $unapprovedAmt;
                }
                $approvedAmount = $approvedAmtSoFar + $additionalApproved;
            } else {
                $approvedAmount = $inputAmount;
                if ($approvedAmount > $netPayable + 0.01) {
                    $approvedAmount = $netPayable;
                }
            }

            $mgtNote = trim($_POST['approval_note'] ?? '');
            $roleNameLower = strtolower($_SESSION['user']['role_name'] ?? '');
            $isOpHeadUser = (in_array((int)$this->userRole, [20, 32], true) || strpos($roleNameLower, 'operation head') !== false || strpos($roleNameLower, 'admin & operation') !== false);
            $isMgmtUser = ($roleNameLower !== 'director_admin') && (in_array((int)$this->userRole, [1, 3, 38], true) || strpos($roleNameLower, 'director') !== false || strpos($roleNameLower, 'dceo') !== false || strpos($roleNameLower, 'management') !== false) && !in_array((int)$this->userRole, [33, 34, 35], true);

            // Fetch approval request record
            $arCheck = $this->db->query("SELECT id, op_head_status, accounts_head_status FROM approval_requests WHERE source_table = 'vendor_payment_requests' AND source_id = {$id} ORDER BY id DESC LIMIT 1");
            $arRow = $arCheck ? $arCheck->fetch_assoc() : null;
            $opHeadStatus = strtolower($arRow['op_head_status'] ?? 'pending');
            $ahStatus = strtolower($arRow['accounts_head_status'] ?? 'pending');

            // Operation Head (Role 20/32) approval applies to BOTH <= 10K and > 10K after QC approval
            if ($isOpHeadUser && !$isMgmtUser) {
                if ($request['status'] !== 'QC Approved') {
                    setError('Sequential Approval Required: Operation Head can only approve after QC & Internal Audit has verified and approved this bill.');
                    header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                    exit;
                }

                $arId = (int)($arRow['id'] ?? 0);
                $escNote = $this->db->real_escape_string($mgtNote ?: 'Verified and approved by Admin & Operation Head');
                if (!class_exists('ApprovalRequest')) {
                    require_once __DIR__ . '/../../models/ApprovalRequest.php';
                }
                $approvalModel = new \ApprovalRequest($this->db);
                if ($arId > 0) {
                    $approvalModel->approveOperationHead($arId, $this->userId, $escNote);
                } else {
                    $this->db->query("UPDATE approval_requests SET op_head_status = 'approved', op_head_by = {$this->userId}, op_head_at = NOW(), op_head_note = '{$escNote}', approve_role = 'accounts_head' WHERE source_table = 'vendor_payment_requests' AND source_id = {$id}");
                }
                setSuccess("Payment request verified & approved by Admin & Operation Head (Role 20). Forwarded to Accounts Head (Role 30) for payment verification.");
                header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                exit;
            }

            // Management Single-Stage Approval (approve ONLY current pending stage)
            $approveMode = $_POST['approve_mode'] ?? 'override';
            if ($isMgmtUser && $approveMode === 'single') {
                $escSingleNote = $this->db->real_escape_string($mgtNote ?: 'Approved by Management');
                if (empty($request['purchase_head_approved_by_id']) && in_array($request['status'], ['Pending', 'Submitted'])) {
                    $this->model->approvePurchaseHead($id, $this->userId, ($mgtNote ?: 'Approved') . ' (On behalf of Purchase Head)');
                    $this->db->query("UPDATE approval_requests SET approve_role = 'qc', status = 'pending', approval_note = '{$escSingleNote} (On behalf of Purchase Head)' WHERE source_table = 'vendor_payment_requests' AND source_id = {$id}");
                    setSuccess('Purchase Head stage approved by Management. Forwarded to QC & Internal Audit.');
                    header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                    exit;
                } elseif (empty($request['qc_approved_by_id']) && $request['status'] !== 'QC Approved') {
                    $this->db->query("UPDATE vendor_payment_requests SET status = 'QC Approved', qc_approved_by_id = {$this->userId}, qc_approved_at = NOW(), qc_verified = 1, qc_approved_amount = {$approvedAmount}, qc_note = '{$escSingleNote} (On behalf of QC)' WHERE id = {$id}");
                    $this->db->query("UPDATE approval_requests SET approve_role = 'operations', status = 'pending', request_amount = {$approvedAmount}, approval_note = '{$escSingleNote} (On behalf of QC)' WHERE source_table = 'vendor_payment_requests' AND source_id = {$id}");
                    setSuccess('QC & Audit stage approved by Management. Forwarded to Head of Operation.');
                    header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                    exit;
                } elseif ($request['status'] === 'QC Approved' && $opHeadStatus !== 'approved') {
                    $this->db->query("UPDATE approval_requests SET op_head_status = 'approved', op_head_by = {$this->userId}, op_head_at = NOW(), op_head_note = '{$escSingleNote} (On behalf of Operation Head)', approve_role = 'accounts_head' WHERE source_table = 'vendor_payment_requests' AND source_id = {$id}");
                    setSuccess('Operation Head stage approved by Management. Forwarded to Accounts Head.');
                    header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                    exit;
                } elseif ($request['status'] === 'QC Approved' && $opHeadStatus === 'approved' && $ahStatus !== 'approved') {
                    $this->db->query("UPDATE approval_requests SET accounts_head_status = 'approved', accounts_head_by = {$this->userId}, accounts_head_at = NOW(), accounts_head_note = '{$escSingleNote} (On behalf of Accounts Head)', approve_role = 'management' WHERE source_table = 'vendor_payment_requests' AND source_id = {$id}");
                    setSuccess('Accounts Head stage approved by Management. Ready for Final Management Approval.');
                    header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                    exit;
                }
            }

            if ($this->model->approve($id, $this->userId, $approvedAmount)) {
                require_once __DIR__ . '/../../services/RequisitionRevisionService.php';
                (new \RequisitionRevisionService($this->db))->markResolved('vendor_payment_requests', (int)$id);
                $escMgtNote = $this->db->real_escape_string($mgtNote ?: 'Approved by Management');

                // Update management note AND auto-populate any bypassed earlier stages if Management (1, 3) approved directly
                if ($isMgmtUser) {
                    $this->db->query("
                        UPDATE vendor_payment_requests
                        SET management_note = '{$escMgtNote}',
                            purchase_head_approved_by_id = COALESCE(purchase_head_approved_by_id, {$this->userId}),
                            purchase_head_approved_at = COALESCE(purchase_head_approved_at, NOW()),
                            purchase_head_note = COALESCE(purchase_head_note, '{$escMgtNote} (Management Override)'),
                            qc_approved_by_id = COALESCE(qc_approved_by_id, {$this->userId}),
                            qc_approved_at = COALESCE(qc_approved_at, NOW()),
                            qc_verified = 1,
                            qc_approved_amount = COALESCE(NULLIF(qc_approved_amount, 0), {$approvedAmount}),
                            qc_note = COALESCE(qc_note, '{$escMgtNote} (Management Override)')
                        WHERE id = {$id}
                    ");

                    // Also attribute bypassed Operation Head & Accounts Head steps to this Management user so responsibility is recorded and disbursement is ready
                    $this->db->query("
                        UPDATE approval_requests
                        SET status = 'approved',
                            approve_role = 'accounts',
                            approved_amount = {$approvedAmount},
                            approved_by = {$this->userId},
                            approved_at = NOW(),
                            approval_note = '{$escMgtNote}',
                            op_head_status = 'approved',
                            op_head_by = COALESCE(op_head_by, {$this->userId}),
                            op_head_at = COALESCE(op_head_at, NOW()),
                            op_head_note = COALESCE(op_head_note, '{$escMgtNote} (Management Override)'),
                            accounts_head_status = 'approved',
                            accounts_head_by = COALESCE(accounts_head_by, {$this->userId}),
                            accounts_head_at = COALESCE(accounts_head_at, NOW()),
                            accounts_head_note = COALESCE(accounts_head_note, '{$escMgtNote} (Management Override)')
                        WHERE source_table = 'vendor_payment_requests' AND source_id = {$id}
                    ");
                } else {
                    $stmt = $this->db->prepare("UPDATE vendor_payment_requests SET management_note = ? WHERE id = ?");
                    $stmt->bind_param('si', $mgtNote, $id);
                    $stmt->execute();

                    // Sync approval_requests table (moves to accounts for payout)
                    $this->syncApprovalRequest($id, 'approved', $approvedAmount);
                    $nextRoleVp = ($ahStatus === 'approved') ? 'accounts' : 'accounts_head';
                    $this->db->query("UPDATE approval_requests SET op_head_status = 'approved', approve_role = '{$nextRoleVp}' WHERE source_table = 'vendor_payment_requests' AND source_id = {$id}");
                }

                // AUTO-GENERATE ACCRUAL JOURNAL
                try {
                    require_once __DIR__ . '/../../services/JournalIntegrationService.php';
                    $journalService = new \Services\JournalIntegrationService($this->db);
                    $journalService->generateVendorAccrual($id, $this->userId);
                } catch (\Exception $e) {
                    error_log("Failed to auto-generate vendor accrual journal: " . $e->getMessage());
                }

                // Notify the next pending approval stage. Submitted means QC just approved.
                try {
                    $updatedRequest = $this->model->find($id);
                    if ($updatedRequest) {
                        // Fetch vendor name for the email
                        $vendor = $this->db->query("SELECT COALESCE(NULLIF(TRIM(company_name), ''), name) AS name FROM vendors WHERE id = " . (int)($request['vendor_id'] ?? 0))->fetch_assoc();
                        $project = $this->db->query("SELECT name FROM projects WHERE id = " . (int)($request['project_id'] ?? 0))->fetch_assoc();
                        $updatedRequest['vendor_name']  = $vendor['name'] ?? '';
                        $updatedRequest['project_name'] = $project['name'] ?? '';

                        if ($request['status'] === 'Submitted') {
                            $this->mailService->sendVendorPaymentToApprovalRoles(
                                $updatedRequest,
                                [1, 3, 33],
                                'Management'
                            );
                        } else {
                            $this->mailService->sendVendorPaymentOnApproval(
                                $updatedRequest,
                                'approved',
                                $this->userId
                            );
                        }
                    }
                } catch (\Exception $e) {
                    error_log("Vendor Payment email (approval) failed: " . $e->getMessage());
                }

                setSuccess('Payment Request Approved with amount ৳' . number_format($approvedAmount, 2));
            } else {
                setError('Failed to approve or request already processed.');
            }
        }
        
        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    // =========================================================================
    // QC AUDIT APPROVE
    // =========================================================================

    public function approveQC($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if (!$this->canApproveQC()) {
            setError('You are not authorized to perform QC approval.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $request = $this->model->find($id);
        if (!$request || $request['status'] !== 'Submitted') {
            setError('Invalid request status for QC approval.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $isMgmtUser = in_array((int)$this->userRole, [1, 3], true);
        if (empty($request['purchase_head_approved_by_id']) && !$isMgmtUser) {
            setError('Sequential Approval Required: Head of Purchase (Role 17) must approve this Vendor Payment Request before QC & Internal Audit can approve.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $qcNote = trim($_POST['qc_note'] ?? '');
        $netPayable = (float)($request['net_payable'] ?? 0);

        $qcApprovedAmount = isset($_POST['qc_approved_amount']) && is_numeric($_POST['qc_approved_amount'])
            ? (float)$_POST['qc_approved_amount']
            : $netPayable;

        if ($qcApprovedAmount <= 0) {
            setError('QC approved amount must be greater than 0.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if ($qcApprovedAmount > $netPayable + 0.01) {
            setError('QC approved amount cannot exceed the net payable amount (৳ ' . number_format($netPayable, 2) . ').');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        // If Management overrides Purchase Head during QC approval, attribute Purchase Head step to Management
        if (empty($request['purchase_head_approved_by_id']) && $isMgmtUser) {
            $this->model->approvePurchaseHead($id, $this->userId, ($qcNote ?: 'Approved') . ' (Management Override)');
        }

        if ($this->model->approveQC($id, $this->userId, $qcNote, $qcApprovedAmount)) {
            // Forward linked approval_request to Operation Head ('operations')
            $qcNoteFull = "Audited & Approved by QC. " . ($qcNote ? "Note: {$qcNote}" : "");
            $stmtAr = $this->db->prepare(
                "UPDATE approval_requests 
                 SET approve_role = 'operations', 
                     status = 'pending',
                     request_amount = ?,
                     approved_by = ?,
                     approved_at = NOW(),
                     approval_note = ?
                 WHERE source_table = 'vendor_payment_requests' AND source_id = ?"
            );
            if ($stmtAr) {
                $stmtAr->bind_param('disi', $qcApprovedAmount, $this->userId, $qcNoteFull, $id);
                $stmtAr->execute();
                if ($stmtAr->affected_rows === 0) {
                    $checkAr = $this->db->query("SELECT id FROM approval_requests WHERE source_table = 'vendor_payment_requests' AND source_id = " . (int)$id)->fetch_assoc();
                    if (!$checkAr) {
                        $vendor = $this->db->query("SELECT COALESCE(NULLIF(TRIM(company_name), ''), name) AS name FROM vendors WHERE id = " . (int)($request['vendor_id'] ?? 0))->fetch_assoc();
                        $project = $this->db->query("SELECT name FROM projects WHERE id = " . (int)($request['project_id'] ?? 0))->fetch_assoc();
                        $this->approvalModel->create([
                            'department'     => 'construction',
                            'request_type'   => 'vendor_payment',
                            'title'          => 'Vendor Payment — ' . ($vendor['name'] ?? '') . ' | ' . ($project['name'] ?? ''),
                            'source_table'   => 'vendor_payment_requests',
                            'source_id'      => $id,
                            'requested_days' => 0,
                            'requested_by'   => $request['created_by'] ?? $this->userId,
                            'approve_role'   => 'operations',
                            'meta_data'      => null,
                            'request_amount' => $qcApprovedAmount,
                        ]);
                    }
                }
                $stmtAr->close();
            }

            // Notify Management & Operation Head roles [1, 3, 20, 32, 33]
            try {
                $updatedRequest = $this->model->find($id);
                if ($updatedRequest) {
                    $vendor = $this->db->query("SELECT COALESCE(NULLIF(TRIM(company_name), ''), name) AS name FROM vendors WHERE id = " . (int)($request['vendor_id'] ?? 0))->fetch_assoc();
                    $project = $this->db->query("SELECT name FROM projects WHERE id = " . (int)($request['project_id'] ?? 0))->fetch_assoc();
                    $updatedRequest['vendor_name']  = $vendor['name'] ?? '';
                    $updatedRequest['project_name'] = $project['name'] ?? '';

                    $this->mailService->sendVendorPaymentToApprovalRoles(
                        $updatedRequest,
                        [1, 3, 20, 32, 33],
                        'Operation Head & Management'
                    );
                }
            } catch (\Exception $e) {
                error_log("Vendor Payment QC approval email failed: " . $e->getMessage());
            }

            require_once __DIR__ . '/../../services/RequisitionRevisionService.php';
            (new \RequisitionRevisionService($this->db))->markResolved('vendor_payment_requests', (int)$id);
            setSuccess('Payment Request successfully audited and approved by QC with amount ৳ ' . number_format($qcApprovedAmount, 2) . '. Forwarded to Head of Operation (Role 20) for next approval.');
        } else {
            setError('Failed to QC approve payment request.');
        }

        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    // =========================================================================
    // QC AUDIT REJECT
    // =========================================================================

    public function rejectQC($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if (!$this->canApproveQC()) {
            setError('You are not authorized to perform QC rejection.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $request = $this->model->find($id);
        if (!$request || !in_array($request['status'], ['Submitted', 'QC Approved'])) {
            setError('Invalid request status for QC rejection.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $totalPaid = $this->txnModel->getTotalPaidForSource('vendor_payment', $id);
        if ($totalPaid > 0) {
            setError('Cannot reject a payment request where disbursements have already been made.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $qcNote = trim($_POST['qc_note'] ?? '');

        if ($this->model->rejectQC($id, $this->userId, $qcNote)) {
            $this->syncApprovalRequest($id, 'rejected');
            setSuccess('Payment Request rejected during QC audit.');
        } else {
            setError('Failed to reject payment request.');
        }

        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    // =========================================================================
    // REJECT (MANAGEMENT)
    // =========================================================================

    public function reject($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }
        
        $request = $this->model->find($id);
        if (!$request) {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $totalPaid = $this->txnModel->getTotalPaidForSource('vendor_payment', $id);
        if ($totalPaid > 0) {
            setError('Cannot reject a payment request where disbursements have already been made.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if (!in_array($request['status'], ['Submitted', 'QC Approved', 'Approved'])) {
            setError('Payment request cannot be rejected in its current status.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if (!$this->canApprove()) {
            setError('You are not authorized to reject as Management.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $note = trim($_POST['approval_note'] ?? '');
        if (empty($note)) {
            $note = 'Rejected';
        }

        if ($this->model->reject($id, $this->userId, $note)) {
            $stmt = $this->db->prepare("UPDATE vendor_payment_requests SET management_note = ? WHERE id = ?");
            $stmt->bind_param('si', $note, $id);
            $stmt->execute();

            // Sync approval_requests table
            $this->syncApprovalRequest($id, 'rejected', null, $note);
            setSuccess('Payment Request Rejected.');
        } else {
            setError('Failed to reject request.');
        }
        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    // =========================================================================
    // ADD PAYMENT — Accounts (roles 1,3,6), creates con_financial_transaction
    // =========================================================================

    public function addPayment($id)
    {
        if (!$this->canProcessPayment()) {
            setError('You are not authorized to process payments.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $request = $this->model->find($id);
        if (!$request || !in_array($request['status'], ['Approved', 'Partially_Paid'])) {
            setError('Payment request is not in a payable status.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        // STRICT GUARD: Must be approved by Accounts Head (Role 30 - Md. Mamunoor Rashid) before payment disbursement
        require_once __DIR__ . '/../../models/ApprovalRequest.php';
        $ahCheck = \ApprovalRequest::getAccountsHeadApprovalInfo($this->db, 'vendor_payment_requests', $id);
        if ($ahCheck['has_request'] && !$ahCheck['is_accounts_head_approved']) {
            setError('Payment cannot be processed! Accounts Head approval (Md. Mamunoor Rashid [1309]) is required before payment disbursement.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        // Handle file upload (mandatory)
        $proofPaths = [];
        if (!empty($_FILES['disbursement_proof']['name'][0])) {
            foreach ($_FILES['disbursement_proof']['tmp_name'] as $idx => $tmpName) {
                if ($_FILES['disbursement_proof']['error'][$idx] !== UPLOAD_ERR_OK) continue;
                $file = [
                    'name'     => $_FILES['disbursement_proof']['name'][$idx],
                    'tmp_name' => $tmpName,
                    'size'     => $_FILES['disbursement_proof']['size'][$idx],
                    'error'    => $_FILES['disbursement_proof']['error'][$idx],
                ];
                $res = $this->handleFileUpload($file);
                if ($res['success']) {
                    $proofPaths[] = $res['file_path'];
                } else {
                    setError($res['message']);
                    header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
                    exit;
                }
            }
        }

        if (empty($proofPaths)) {
            setError('Disbursement proof is required. Please upload at least one file.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $amount = (float)($_POST['amount'] ?? 0);
        if ($amount <= 0) {
            setError('Payment amount must be greater than zero.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        // Validate against remaining due
        $totalPaidSoFar = $this->txnModel->getTotalPaidForSource('vendor_payment', $id);
        $payableAmt     = (float)($request['approved_amount'] ?? $request['net_payable']);
        $remainingDue   = max(0, $payableAmt - $totalPaidSoFar);

        if ($amount > $remainingDue + 0.01) {
            setError("Payment amount (৳" . number_format($amount, 2) . ") exceeds remaining due (৳" . number_format($remainingDue, 2) . ").");
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        // Determine payment type
        $paymentType = ($amount < $remainingDue - 0.01) ? 'Partial' : 'Full';

        $data = [
            'ref_type'           => 'vendor_payment',
            'ref_id'             => (int)$id,
            'project_id'         => (int)($request['project_id'] ?? 0),
            'amount'             => $amount,
            'payment_type'       => $paymentType,
            'payment_method'     => $_POST['payment_method'] ?? 'Cash',
            'payment_date'       => $_POST['payment_date'] ?? date('Y-m-d'),
            'reference_no'       => trim($_POST['reference_no'] ?? ''),
            'notes'              => trim($_POST['notes'] ?? ''),
            'disbursement_proof' => json_encode($proofPaths),
            'processed_by'       => $this->userId,
        ];

        $txnId = $this->txnModel->create($data);

        if ($txnId) {
            // AUTO POSTING VENDOR PAYMENT DISBURSEMENT JOURNAL
            try {
                require_once __DIR__ . '/../../services/JournalIntegrationService.php';
                $journalService = new \Services\JournalIntegrationService($this->db);
                $journalService->generateDisbursementJournal($txnId, $this->userId);
            } catch (\Exception $e) {
                error_log("Failed to generate vendor payment disbursement journal: " . $e->getMessage());
            }

            setSuccess('Payment of ৳' . number_format($amount, 2) . ' recorded successfully! Transaction #' . $txnId);
        } else {
            setError('Failed to process payment.');
        }

        header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
        exit;
    }

    // =========================================================================
    // API: AJAX FETCH PENALTY
    // =========================================================================

    public function ajaxGetPenalty()
    {
        header('Content-Type: application/json');
        $vendorId = (int)($_GET['vendor_id'] ?? 0);
        $penalty  = $this->model->getPendingPenaltySum($vendorId);
        echo json_encode(['success' => true, 'penalty' => $penalty]);
        exit;
    }

    // =========================================================================
    // API: AJAX FETCH ADVANCE SUMMARY FOR A PO
    // =========================================================================

    public function ajaxGetAdvanceSummary()
    {
        header('Content-Type: application/json');

        $poId     = (int)($_GET['po_id'] ?? 0);
        $vendorId = (int)($_GET['vendor_id'] ?? 0);

        $advancePaid = $poId     ? $this->model->getTotalAdvancePaid($poId) : 0;
        $penalty     = $vendorId ? $this->model->getPendingPenaltySum($vendorId) : 0;

        echo json_encode([
            'success'      => true,
            'advance_paid' => $advancePaid,
            'penalty'      => $penalty,
        ]);
        exit;
    }

    // =========================================================================
    // API: AJAX — Net Receivable for a Vendor (project optional)
    // GET: ?vendor_id=N&project_id=N
    // Returns accepted_qty × unit_price MINUS returned qty — already paid
    // =========================================================================

    public function ajaxGetVendorReceivable()
    {
        header('Content-Type: application/json');

        $vendorId  = (int)($_GET['vendor_id']  ?? 0);
        $projectId = (int)($_GET['project_id'] ?? 0);

        if (!$vendorId) {
            echo json_encode(['success' => false, 'receivable' => 0, 'penalty' => 0]);
            exit;
        }

        // Net received amount (accepted_qty - returned_qty) × unit_price
        $sql = "
            SELECT
                COALESCE(SUM(
                    (mri.received_quantity - GREATEST(COALESCE(mri.return_quantity, 0), COALESCE(ret.return_qty, 0))) * poi.unit_price
                ), 0) AS net_receivable
            FROM material_receiving_items mri
            JOIN material_receiving mr    ON mr.id = mri.receiving_id
            JOIN purchase_order_items poi ON poi.id = mri.purchase_order_item_id
            JOIN purchase_orders po       ON po.id  = mr.purchase_order_id
            JOIN purchase_requests pr     ON pr.id  = po.request_id
            LEFT JOIN (
                SELECT material_item_id, SUM(return_qty) AS return_qty
                FROM material_return_items mret
                JOIN material_returns mrets ON mrets.id = mret.return_id
                WHERE mrets.status IN ('returned','sent')
                GROUP BY material_item_id
            ) ret ON ret.material_item_id = mri.id
            WHERE poi.selected_vendor_id = ?
              AND mri.status IN ('Accepted','Partially Accepted')
        ";

        $params = [$vendorId];
        $types  = 'i';

        if ($projectId) {
            $sql    .= " AND pr.project_id = ?";
            $params[] = $projectId;
            $types   .= 'i';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $netReceivable = (float)$stmt->get_result()->fetch_assoc()['net_receivable'];

        // Total already paid to this vendor (approved payments only)
        $paidSql = "
            SELECT COALESCE(SUM(vpr.net_payable_amount), 0) AS total_paid
            FROM vendor_payment_requests vpr
            JOIN purchase_orders po   ON po.id = vpr.purchase_order_id
            JOIN purchase_requests pr ON pr.id = po.request_id
            WHERE vpr.vendor_id = ?
              AND vpr.status IN ('Approved','Paid','Partially_Paid','Fully_Paid')
        ";
        $paidParams = [$vendorId];
        $paidTypes  = 'i';
        if ($projectId) {
            $paidSql    .= " AND pr.project_id = ?";
            $paidParams[] = $projectId;
            $paidTypes   .= 'i';
        }
        $paidStmt = $this->db->prepare($paidSql);
        $paidStmt->bind_param($paidTypes, ...$paidParams);
        $paidStmt->execute();
        $totalPaid = (float)$paidStmt->get_result()->fetch_assoc()['total_paid'];

        $dueAmount = max(0, $netReceivable - $totalPaid);
        $penalty   = $this->model->getPendingPenaltySum($vendorId);

        echo json_encode([
            'success'        => true,
            'net_receivable' => round($netReceivable, 2),
            'total_paid'     => round($totalPaid,     2),
            'due_amount'     => round($dueAmount,     2),
            'penalty'        => round($penalty,       2),
        ]);
        exit;
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    /** Get the linked approval_request for this vendor payment request */
    private function getApprovalRequest($requestId)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM approval_requests
             WHERE source_table = 'vendor_payment_requests' AND source_id = ?
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /** Sync approval_requests status when approving/rejecting from this page */
    private function syncApprovalRequest($requestId, $newStatus, $approvedAmount = null, $note = null)
    {
        $arStatus = ($newStatus === 'approved') ? 'approved' : 'rejected';
        $arRow = $this->getApprovalRequest($requestId);
        $isAhApproved = (!empty($arRow['accounts_head_status']) && strtolower($arRow['accounts_head_status']) === 'approved');
        $approveRole = ($newStatus === 'approved') ? ($isAhApproved ? 'accounts' : 'accounts_head') : 'rejected';

        $isOpHeadUser = (in_array((int)$this->userRole, [20, 32], true) || strpos(strtolower($_SESSION['user']['role_name'] ?? ''), 'operation head') !== false || strpos(strtolower($_SESSION['user']['role_name'] ?? ''), 'admin & operation') !== false);

        if ($newStatus === 'rejected') {
            $escNote = $this->db->real_escape_string($note ?: 'Rejected');
            $opHeadClause = $isOpHeadUser ? ", op_head_status = 'rejected', op_head_by = {$this->userId}, op_head_at = NOW(), op_head_note = '{$escNote}'" : "";
            
            $this->db->query("
                UPDATE approval_requests
                SET status = 'rejected',
                    approve_role = 'rejected',
                    approved_by = {$this->userId},
                    approved_at = NOW(),
                    approval_note = '{$escNote}'
                    {$opHeadClause}
                WHERE source_table = 'vendor_payment_requests' AND source_id = {$requestId}
            ");
        } else {
            $stmt = $this->db->prepare(
                "UPDATE approval_requests
                 SET status = ?, 
                     approve_role = ?,
                     approved_amount = COALESCE(?, approved_amount, request_amount),
                     approved_by = ?, 
                     approved_at = NOW()
                 WHERE source_table = 'vendor_payment_requests' AND source_id = ?"
            );
            if ($stmt) {
                $stmt->bind_param('ssdii', $arStatus, $approveRole, $approvedAmount, $this->userId, $requestId);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    /** File upload handler */
    private function handleFileUpload($file)
    {
        $allowedTypes = ['doc', 'docx', 'pdf', 'jpg', 'jpeg', 'png'];
        $maxSize      = 5 * 1024 * 1024;

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($fileExt, $allowedTypes)) {
            return ['success' => false, 'message' => "File '{$file['name']}': only DOC, DOCX, PDF, JPG, PNG allowed."];
        }

        if ($file['size'] > $maxSize) {
            return ['success' => false, 'message' => "File '{$file['name']}' exceeds 5MB limit."];
        }

        $newFileName = 'con_vendor_payment_' . time() . '_' . uniqid() . '.' . $fileExt;
        $uploadPath  = 'uploads/construction-payments/' . $newFileName;
        $fullPath    = __DIR__ . '/../../../public/' . $uploadPath;

        $dir = dirname($fullPath);
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }

        if (move_uploaded_file($file['tmp_name'], $fullPath)) {
            return ['success' => true, 'file_path' => $uploadPath];
        }

        return ['success' => false, 'message' => "Failed to upload '{$file['name']}'."];
    }

    // =========================================================================
    // AJAX — POs for a vendor (+project), with financial summary
    // GET: ?vendor_id=N&project_id=N
    // Returns JSON array of PO rows with received/due/advance info
    // =========================================================================

    public function ajaxGetPOsByVendor()
    {
        header('Content-Type: application/json');

        $vendorId  = (int)($_GET['vendor_id']  ?? 0);
        $projectId = (int)($_GET['project_id'] ?? 0);

        if (!$vendorId) {
            echo json_encode([]);
            exit;
        }

        // ── Step 1: Find all PO IDs that have at least one item from this vendor ─────
        if ($projectId) {
            $stmt = $this->db->prepare("
                SELECT DISTINCT po.id
                FROM purchase_orders po
                JOIN purchase_requests pr ON pr.id = po.request_id
                JOIN purchase_order_items poi ON poi.purchase_order_id = po.id
                WHERE poi.selected_vendor_id = ?
                  AND pr.project_id = ?
                ORDER BY po.id DESC
            ");
            $stmt->bind_param('ii', $vendorId, $projectId);
        } else {
            $stmt = $this->db->prepare("
                SELECT DISTINCT po.id
                FROM purchase_orders po
                JOIN purchase_order_items poi ON poi.purchase_order_id = po.id
                WHERE poi.selected_vendor_id = ?
                ORDER BY po.id DESC
            ");
            $stmt->bind_param('i', $vendorId);
        }

        if (!$stmt->execute()) {
            echo json_encode(['error' => 'Query failed: ' . $stmt->error]);
            exit;
        }

        $poIds = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id');

        if (empty($poIds)) {
            echo json_encode([]);
            exit;
        }

        // ── Step 2: For each PO, fetch header + financial summary ─────────────────
        $result = [];
        foreach ($poIds as $poId) {
            // PO header info
            $hStmt = $this->db->prepare("
                SELECT po.id, po.status, po.created_at,
                       pr.project_id,
                       p.name AS project_name
                FROM purchase_orders po
                JOIN purchase_requests pr ON pr.id = po.request_id
                LEFT JOIN projects p ON p.id = pr.project_id
                WHERE po.id = ?
            ");
            $hStmt->bind_param('i', $poId);
            $hStmt->execute();
            $po = $hStmt->get_result()->fetch_assoc();
            if (!$po) continue;

            // Total order value (all items, not just this vendor)
            $vStmt = $this->db->prepare("
                SELECT COALESCE(SUM(quantity * unit_price), 0) AS total_order_value
                FROM purchase_order_items
                WHERE purchase_order_id = ?
            ");
            $vStmt->bind_param('i', $poId);
            $vStmt->execute();
            $totalValue = (float)$vStmt->get_result()->fetch_assoc()['total_order_value'];

            // Received amount (QC accepted items only)
            $rStmt = $this->db->prepare("
                SELECT COALESCE(SUM(mri.received_quantity * poi.unit_price), 0) AS received_amount
                FROM material_receiving_items mri
                JOIN material_receiving mr ON mr.id = mri.receiving_id
                JOIN purchase_order_items poi ON poi.id = mri.purchase_order_item_id
                WHERE mr.purchase_order_id = ?
                  AND mr.overall_status IN ('Accepted','Partially Accepted')
                  AND mri.status IN ('Accepted','Partially Accepted')
            ");
            $rStmt->bind_param('i', $poId);
            $rStmt->execute();
            $receivedAmount = (float)$rStmt->get_result()->fetch_assoc()['received_amount'];

            // Advance already paid for this PO
            $advancePaid = $this->model->getTotalAdvancePaid($poId);
            $due         = max(0, $receivedAmount - $advancePaid);

            $result[] = [
                'id'                => (int)$po['id'],
                'label'             => 'PO-' . $po['id'] . ' | ' . ($po['project_name'] ?? 'N/A') . ' | ' . $po['status'],
                'project_name'      => $po['project_name'] ?? '',
                'status'            => $po['status'] ?? '',
                'total_order_value' => round($totalValue,    2),
                'received_amount'   => round($receivedAmount, 2),
                'advance_paid'      => round($advancePaid,    2),
                'due_amount'        => round($due,            2),
            ];
        }

        echo json_encode($result);
        exit;
    }

    // =========================================================================
    // AJAX — POs by Project (project select করলেই load হবে, vendor optional)
    // GET: /con-ajax-po-by-project?project_id=N
    // Returns: [{id, label, project_name, status, total_order_value,
    //            received_amount, advance_paid, due_amount,
    //            payments:[{id, payment_type, invoice_amount, net_payable_amount, status, created_at}]}]
    // =========================================================================

    public function ajaxGetPOsByProject()
    {
        header('Content-Type: application/json');
        $projectId = (int)($_GET['project_id'] ?? 0);

        if (!$projectId) {
            echo json_encode([]);
            exit;
        }

        // Get all POs for this project
        $stmt = $this->db->prepare("
            SELECT DISTINCT po.id
            FROM purchase_orders po
            JOIN purchase_requests pr ON pr.id = po.request_id
            WHERE pr.project_id = ?
            ORDER BY po.id DESC");
        $stmt->bind_param('i', $projectId);
        $stmt->execute();
        $poIds = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id');

        if (empty($poIds)) {
            echo json_encode([]);
            exit;
        }

        $months = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        $result = [];

        foreach ($poIds as $poId) {
            // PO header + vendor details
            $hStmt = $this->db->prepare("
                SELECT po.id, po.status, po.created_at,
                       pr.project_id, p.name AS project_name,
                       v.id AS vendor_id,
                       COALESCE(v.name, 'N/A') AS vendor_name,
                       COALESCE(v.address, '') AS vendor_address,
                       COALESCE(v.company_name, '') AS vendor_company
                FROM purchase_orders po
                JOIN purchase_requests pr ON pr.id = po.request_id
                LEFT JOIN projects p ON p.id = pr.project_id
                LEFT JOIN purchase_order_items poi ON poi.purchase_order_id = po.id
                LEFT JOIN vendors v ON v.id = poi.selected_vendor_id
                WHERE po.id = ?
                LIMIT 1");
            $hStmt->bind_param('i', $poId);
            $hStmt->execute();
            $po = $hStmt->get_result()->fetch_assoc();
            if (!$po) continue;

            // Total PO value
            $vStmt = $this->db->prepare("
                SELECT COALESCE(SUM(quantity * unit_price), 0) AS total
                FROM purchase_order_items WHERE purchase_order_id = ?");
            $vStmt->bind_param('i', $poId);
            $vStmt->execute();
            $totalValue = (float)$vStmt->get_result()->fetch_assoc()['total'];

            // Received amount (accepted qty × unit_price) MINUS returned qty
            $rStmt = $this->db->prepare("
                SELECT
                    COALESCE(SUM(
                        (mri.received_quantity - GREATEST(COALESCE(mri.return_quantity, 0), COALESCE(ret.return_qty, 0))) * poi.unit_price
                    ), 0) AS received_amount
                FROM material_receiving_items mri
                JOIN material_receiving mr   ON mr.id = mri.receiving_id
                JOIN purchase_order_items poi ON poi.id = mri.purchase_order_item_id
                LEFT JOIN (
                    SELECT material_item_id, SUM(return_qty) AS return_qty
                    FROM material_return_items mret
                    JOIN material_returns mrets ON mrets.id = mret.return_id
                    WHERE mrets.status IN ('returned','sent')
                    GROUP BY material_item_id
                ) ret ON ret.material_item_id = mri.id
                WHERE mr.purchase_order_id = ?
                  AND mr.overall_status IN ('QC Approved','Accepted','Fully Received','Partially Received','Partially Accepted','Completed')
                  AND mri.status IN ('Accepted','Partially Accepted')
            ");
            $rStmt->bind_param('i', $poId);
            $rStmt->execute();
            $receivedAmount = (float)$rStmt->get_result()->fetch_assoc()['received_amount'];

            // Previous payments for this PO
            $pStmt = $this->db->prepare("
                SELECT vpr.id, vpr.payment_type, vpr.invoice_amount,
                       vpr.net_payable_amount, vpr.status, vpr.created_at,
                       v.name AS vendor_name, v.company_name
                FROM vendor_payment_requests vpr
                LEFT JOIN vendors v ON v.id = vpr.vendor_id
                WHERE vpr.purchase_order_id = ?
                ORDER BY vpr.id DESC");
            $pStmt->bind_param('i', $poId);
            $pStmt->execute();
            $payments = $pStmt->get_result()->fetch_all(MYSQLI_ASSOC);

            // Total paid (Approved/Paid statuses)
            $totalPaid = 0;
            foreach ($payments as $pay) {
                if (in_array($pay['status'], ['Approved','Paid','Partially_Paid','Fully_Paid'])) {
                    $totalPaid += (float)$pay['net_payable_amount'];
                }
            }
            $due = max(0, $totalValue - $totalPaid);

            // PO date formatted
            $poDate = !empty($po['created_at'])
                ? date('d M Y', strtotime($po['created_at'])) : '';

            $result[] = [
                'id'                => (int)$po['id'],
                'label'             => 'PO-' . $po['id'] . ' | ' . ($po['project_name'] ?? 'N/A')
                                       . ' | ৳' . number_format($totalValue, 0)
                                       . ' | ' . ($po['status'] ?? ''),
                'project_name'      => $po['project_name'] ?? '',
                'status'            => $po['status'] ?? '',
                'po_date'           => $poDate,
                'total_order_value' => round($totalValue,      2),
                'received_amount'   => round($receivedAmount,  2),
                'total_paid'        => round($totalPaid,       2),
                'due_amount'        => round($due,             2),
                'payments'          => $payments,
                'vendor_id'         => (int)($po['vendor_id'] ?? 0),
                'vendor_name'       => $po['vendor_name'] ?? 'N/A',
                'vendor_company'    => $po['vendor_company'] ?? '',
                'vendor_address'    => $po['vendor_address'] ?? '',
            ];
        }

        echo json_encode($result);
        exit;
    }

    /**
     * Update Vendor Payment Request — Creator or Admin ONLY before 1st approval
     */
    public function update($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/" . (int)$id);
            exit;
        }

        $id      = (int)$id;
        $isAdmin = in_array($this->userRole, [1, 3], true);

        $req = $this->model->find($id);
        if (!$req) {
            setError('Vendor payment request not found.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-requests");
            exit;
        }

        $isOwner = ((int)($req['created_by'] ?? 0) === (int)$this->userId);
        if (!$isOwner && !$isAdmin) {
            setError('Only the creator or Admin can edit this vendor payment request.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        require_once __DIR__ . '/../../services/RequisitionRevisionService.php';
        $revSvc  = new \RequisitionRevisionService($this->db);
        $openRev = $revSvc->getOpenRevision('vendor_payment_requests', $id);

        $tlApprovedByOther = !empty($req['purchase_team_leader_by_id'])
            && (int)$req['purchase_team_leader_by_id'] !== (int)($req['created_by'] ?? 0);
        $hasAnyApproval = !in_array($req['status'] ?? '', ['Draft', 'Submitted'], true)
            || $tlApprovedByOther
            || !empty($req['purchase_head_approved_by_id'])
            || !empty($req['qc_approved_by_id'])
            || !empty($req['approved_by']);

        if ($hasAnyApproval && empty($openRev) && empty($revSvc->getRejectionStatus('vendor_payment_requests', $id)['is_rejected'])) {
            setError('This vendor payment request has already been approved at one or more stages and can no longer be edited.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $paymentType   = trim($_POST['payment_type'] ?? ($req['payment_type'] ?? 'Final'));
        if (!in_array($paymentType, ['Advance', 'Partial', 'Final'], true)) {
            $paymentType = $req['payment_type'] ?? 'Final';
        }
        $invoiceNumber = trim($_POST['invoice_number'] ?? '');
        $invoiceAmount = (float)($_POST['invoice_amount'] ?? 0);

        if ($invoiceAmount <= 0) {
            setError('Please enter a valid invoice amount greater than 0.');
            header("Location: {$GLOBALS['base_url']}/con-vendor-payment-show/{$id}");
            exit;
        }

        $penaltyAmt = ($paymentType === 'Advance') ? 0.00 : (float)($req['penalty_amount'] ?? 0);
        $netPayable = ($paymentType === 'Advance') ? $invoiceAmount : max(0, $invoiceAmount - $penaltyAmt);
        $invNumVal  = ($invoiceNumber !== '') ? $invoiceNumber : null;

        $stmt = $this->db->prepare("
            UPDATE vendor_payment_requests
            SET payment_type = ?, invoice_number = ?, invoice_amount = ?, penalty_amount = ?, net_payable_amount = ?, net_payable = ?, due_amount = ?, updated_at = NOW()
            WHERE id = ?
        ");
        if ($stmt) {
            $stmt->bind_param('ssdddddi', $paymentType, $invNumVal, $invoiceAmount, $penaltyAmt, $netPayable, $netPayable, $netPayable, $id);
            if ($stmt->execute()) {
                $stmt->close();
                $stmtAr = $this->db->prepare("UPDATE approval_requests SET request_amount = ?, updated_at = NOW() WHERE source_table = 'vendor_payment_requests' AND source_id = ?");
                if ($stmtAr) {
                    $stmtAr->bind_param('di', $netPayable, $id);
                    $stmtAr->execute();
                    $stmtAr->close();
                }
                $vprEditSum = \RequisitionRevisionService::buildChangeSummary([
                    'Invoice Amount' => [$req['invoice_amount'] ?? 0, $invoiceAmount],
                    'Payment Type'   => [$req['payment_type'] ?? '', $paymentType],
                    'Invoice No'     => [$req['invoice_number'] ?? '', $invoiceNumber],
                ]);
                $revSvc->logEdit('vendor_payment_requests', $id, $vprEditSum);
                if (!empty($openRev)) {
                    $revSvc->markResubmitted('vendor_payment_requests', $id, $invoiceAmount, trim($_POST['resubmitted_note'] ?? ''));
                    setSuccess("Vendor Payment Request #{$id} updated & resubmitted directly to {$openRev['return_stage_label']}.");
                } else {
                    setSuccess("Vendor Payment Request #{$id} updated successfully.");
                }
            } else {
                $stmt->close();
                setError('Failed to update vendor payment request.');
            }
        } else {
            setError('Database error while updating vendor payment request.');
        }

        $redirectTo = (($_POST['redirect_to'] ?? '') === 'index')
            ? "{$GLOBALS['base_url']}/con-vendor-payment-requests"
            : "{$GLOBALS['base_url']}/con-vendor-payment-show/{$id}";
        header("Location: {$redirectTo}");
        exit;
    }
}
