<?php
namespace Phase2;

use Controller;

require_once __DIR__ . '/../../models/OfficeProcurementVendor.php';

class OfficeProcurementVendorController extends Controller
{
    protected $db;
    protected $vendorModel;

    public function __construct($db)
    {
        $this->db          = $db;
        $this->vendorModel = new \OfficeProcurementVendor($db);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
        if (!isset($_SESSION['user'])) {
            $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
            if ($isAjax || !empty($_POST['ajax'])) {
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Session expired. Please login again.']);
                exit;
            }
            header("Location: {$baseUrl}/login");
            exit;
        }
    }

    protected function isAjaxRequest(): bool
    {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || !empty($_POST['ajax'])
            || !empty($_GET['ajax']);
    }

    /**
     * GET /office-procurement/vendors
     */
    public function index()
    {
        $filters = [
            'search'   => trim($_GET['search'] ?? ''),
            'status'   => trim($_GET['status'] ?? ''),
            'category' => trim($_GET['category'] ?? ''),
        ];

        $vendors    = $this->vendorModel->getAll($filters);
        $summary    = $this->vendorModel->getSummaryCounts();
        $categories = $this->vendorModel->getCategories();

        $this->view('phase2/asset-management/office-vendors', [
            'current_route' => 'office-procurement-vendors',
            'page_title'    => 'Office Procurement Vendors',
            'vendors'       => $vendors,
            'summary'       => $summary,
            'categories'    => $categories,
            'filters'       => $filters,
        ]);
    }

    /**
     * GET /office-procurement/vendors/create
     */
    public function create()
    {
        $categories = $this->vendorModel->getCategories();

        $this->view('phase2/asset-management/office-vendor-form', [
            'current_route' => 'office-procurement-vendors',
            'page_title'    => 'Add Office Procurement Vendor',
            'mode'          => 'create',
            'vendor'        => null,
            'categories'    => $categories,
        ]);
    }

    /**
     * POST /office-procurement/vendors/store
     * Supports both standard form POST and AJAX Quick-Add Modal from CST page.
     */
    public function store()
    {
        $isAjax = $this->isAjaxRequest();
        $baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
                exit;
            }
            header("Location: {$baseUrl}/office-procurement/vendors/create");
            exit;
        }

        $companyName   = trim($_POST['company_name'] ?? '');
        $contactPerson = trim($_POST['contact_person'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $category      = trim($_POST['category'] ?? '');
        $address       = trim($_POST['address'] ?? '');
        $paymentInfo   = trim($_POST['payment_info'] ?? '');
        $notes         = trim($_POST['notes'] ?? '');

        $error = null;
        if ($companyName === '') {
            $error = 'Business / Vendor Name is required.';
        } elseif ($phone === '') {
            $error = 'Phone Number is required.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid Email Address.';
        } elseif ($this->vendorModel->existsByCompanyName($companyName)) {
            $error = "An office vendor named \"{$companyName}\" already exists.";
        }

        if ($error !== null) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $error]);
                exit;
            }
            setError($error);
            header("Location: {$baseUrl}/office-procurement/vendors/create");
            exit;
        }

        $vendorId = $this->vendorModel->create([
            'company_name'   => $companyName,
            'contact_person' => $contactPerson,
            'phone'          => $phone,
            'email'          => $email,
            'category'       => $category,
            'address'        => $address,
            'payment_info'   => $paymentInfo,
            'notes'          => $notes,
            'status'         => 'active',
            'created_by'     => (int)($_SESSION['user']['id'] ?? 0) ?: null,
        ]);

        if ($vendorId > 0) {
            $created = $this->vendorModel->find($vendorId);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Office vendor added and ready to use!',
                    'vendor'  => [
                        'id'             => (int)$created['id'],
                        'display_name'   => $created['company_name'],
                        'company_name'   => $created['company_name'],
                        'contact_person' => $created['contact_person'] ?? '',
                        'phone'          => $created['phone'] ?? '',
                        'email'          => $created['email'] ?? '',
                        'category'       => $created['category'] ?? '',
                    ],
                ]);
                exit;
            }
            setSuccess("Office vendor \"{$companyName}\" added successfully and is active immediately!");
            header("Location: {$baseUrl}/office-procurement/vendors");
            exit;
        }

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to save office vendor. Please try again.']);
            exit;
        }
        setError('Failed to save office vendor. Please try again.');
        header("Location: {$baseUrl}/office-procurement/vendors/create");
        exit;
    }

    /**
     * GET /office-procurement/vendors/edit/{id}
     */
    public function edit($id)
    {
        $baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
        $vendor = $this->vendorModel->find((int)$id);
        if (!$vendor) {
            setError('Office vendor not found.');
            header("Location: {$baseUrl}/office-procurement/vendors");
            exit;
        }

        $categories = $this->vendorModel->getCategories();

        $this->view('phase2/asset-management/office-vendor-form', [
            'current_route' => 'office-procurement-vendors',
            'page_title'    => 'Edit Office Procurement Vendor',
            'mode'          => 'edit',
            'vendor'        => $vendor,
            'categories'    => $categories,
        ]);
    }

    /**
     * POST /office-procurement/vendors/update/{id}
     * Supports both AJAX modal updates (no redirect) and standard form POST.
     */
    public function update($id)
    {
        $isAjax = $this->isAjaxRequest();
        $baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
        $id = (int)$id;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
                exit;
            }
            header("Location: {$baseUrl}/office-procurement/vendors");
            exit;
        }

        $vendor = $this->vendorModel->find($id);
        if (!$vendor) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Office vendor not found.']);
                exit;
            }
            setError('Office vendor not found.');
            header("Location: {$baseUrl}/office-procurement/vendors");
            exit;
        }

        $companyName   = trim($_POST['company_name'] ?? '');
        $contactPerson = trim($_POST['contact_person'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $category      = trim($_POST['category'] ?? '');
        $address       = trim($_POST['address'] ?? '');
        $paymentInfo   = trim($_POST['payment_info'] ?? '');
        $notes         = trim($_POST['notes'] ?? '');
        $status        = in_array(($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        $error = null;
        if ($companyName === '') {
            $error = 'Business / Vendor Name is required.';
        } elseif ($phone === '') {
            $error = 'Phone Number is required.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid Email Address.';
        } elseif ($this->vendorModel->existsByCompanyName($companyName, $id)) {
            $error = "Another office vendor named \"{$companyName}\" already exists.";
        }

        if ($error !== null) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $error]);
                exit;
            }
            setError($error);
            header("Location: {$baseUrl}/office-procurement/vendors");
            exit;
        }

        $ok = $this->vendorModel->update($id, [
            'company_name'   => $companyName,
            'contact_person' => $contactPerson,
            'phone'          => $phone,
            'email'          => $email,
            'category'       => $category,
            'address'        => $address,
            'payment_info'   => $paymentInfo,
            'notes'          => $notes,
            'status'         => $status,
            'updated_by'     => (int)($_SESSION['user']['id'] ?? 0) ?: null,
        ]);

        if ($isAjax) {
            header('Content-Type: application/json');
            if ($ok) {
                $updated = $this->vendorModel->find($id);
                echo json_encode([
                    'success' => true,
                    'message' => "Office vendor \"{$companyName}\" updated successfully.",
                    'vendor'  => $updated,
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update office vendor.']);
            }
            exit;
        }

        if ($ok) {
            setSuccess("Office vendor \"{$companyName}\" updated successfully.");
        } else {
            setError('Failed to update office vendor.');
        }
        header("Location: {$baseUrl}/office-procurement/vendors");
        exit;
    }

    /**
     * POST /office-procurement/vendors/toggle-status/{id}
     */
    public function toggleStatus($id)
    {
        $baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
        $userId = (int)($_SESSION['user']['id'] ?? 0) ?: null;
        $newStatus = $this->vendorModel->toggleStatus((int)$id, $userId);
        if ($newStatus !== null) {
            setSuccess('Vendor status changed to ' . ucfirst($newStatus) . '.');
        } else {
            setError('Could not update vendor status.');
        }
        header("Location: {$baseUrl}/office-procurement/vendors");
        exit;
    }

    /**
     * POST /office-procurement/vendors/delete/{id}
     */
    public function delete($id)
    {
        $baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: {$baseUrl}/office-procurement/vendors");
            exit;
        }
        $res = $this->vendorModel->delete((int)$id);
        if (!empty($res['success'])) {
            setSuccess($res['message']);
        } else {
            setError($res['message'] ?? 'Failed to delete vendor.');
        }
        header("Location: {$baseUrl}/office-procurement/vendors");
        exit;
    }
}
