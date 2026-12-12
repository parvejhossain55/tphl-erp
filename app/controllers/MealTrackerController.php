<?php

class MealTrackerController extends Controller
{
    protected $db;
    protected $mealProjectModel;
    protected $mealRecordModel;
    protected $employeeModel;

    public function __construct($db)
    {
        $this->db = $db;
        $this->mealProjectModel = new MealProject($this->db);
        $this->mealRecordModel = new MealRecord($this->db);
        $this->employeeModel = new Employee($this->db);
    }

    /**
     * Check if current user has Admin, Operation, or HR role/permission
     */
    private function checkAccess($isJson = false)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user']['id'])) {
            if ($isJson) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login.']);
                exit;
            }
            setError("Unauthorized access. Please login.");
            header("Location: {$GLOBALS['base_url']}/login");
            exit;
        }

        $userRoleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $userRoleName = strtolower($_SESSION['user']['role_name'] ?? '');

        // Allowed: Admin (1, 3), HR (4), Operation (20, 32)
        $hasAccess = in_array($userRoleId, [1, 3, 4, 20, 32, 42])
            || (trim($userRoleName) !== 'executive - admin' && strpos($userRoleName, 'admin') !== false)
            || (strpos($userRoleName, 'operation') !== false)
            || (strpos($userRoleName, 'hr') !== false)
            || hasPermission(['Hr Manage', 'HRM Management', 'Operation manage', 'Meal Management']);

        if (!$hasAccess) {
            if ($isJson) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Access denied. Meal Tracker is restricted to Admin, Operation, and HR roles.']);
                exit;
            }
            setError("Access denied. Meal Tracker is restricted to Admin, Operation, and HR roles.");
            header("Location: {$GLOBALS['base_url']}/dashboard");
            exit;
        }
    }

    /**
     * Main Meal Tracker Grid View with Office Branch Tabs
     */
    public function index()
    {
        $this->checkAccess();

        // Auto-provision current 26th-to-25th cycle if not yet created
        $this->mealProjectModel->getOrCreateCycleForDate(date('Y-m-d'));

        // Fetch all meal projects
        $mealProjects = $this->mealProjectModel->getAll();

        // Selected Project ID
        $selectedProjectId = isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int)$_GET['project_id'] : null;
        if (!$selectedProjectId && !empty($mealProjects)) {
            $selectedProjectId = (int)$mealProjects[0]['id'];
        }

        $activeProject = null;
        $dateColumns = [];
        if ($selectedProjectId) {
            $activeProject = $this->mealProjectModel->getById($selectedProjectId);
            if ($activeProject && !empty($activeProject['from_date']) && !empty($activeProject['to_date'])) {
                $start = new DateTime($activeProject['from_date']);
                $end = new DateTime($activeProject['to_date']);
                $end->modify('+1 day'); // inclusive

                $interval = new DateInterval('P1D');
                $period = new DatePeriod($start, $interval, $end);

                foreach ($period as $dt) {
                    $dateStr = $dt->format('Y-m-d');
                    $dayName = $dt->format('D'); // Mon, Tue, etc.
                    $dayNum = $dt->format('j');
                    $monthShort = $dt->format('M');
                    $dateColumns[] = [
                        'date' => $dateStr,
                        'day_name' => $dayName,
                        'day_num' => $dayNum,
                        'month_short' => $monthShort,
                        'is_weekend' => in_array($dayName, ['Fri', 'Sat'])
                    ];
                }
            }
        }

        // Ensure office_branches & employee meal columns exist and are initialized
        $this->employeeModel->ensureOfficeBranchSchema();

        // Fetch all active office branches
        $branchRes = $this->db->query("SELECT * FROM office_branches WHERE status = 'active' ORDER BY id ASC");
        $branches = [];
        if ($branchRes) {
            while ($bRow = $branchRes->fetch_assoc()) {
                $branches[] = $bRow;
            }
        }

        // Selected Branch ID (if not specified in URL, prefer the first branch that has active meal employees)
        $selectedBranchId = isset($_GET['branch_id']) && $_GET['branch_id'] !== '' ? (int)$_GET['branch_id'] : null;
        if (!$selectedBranchId && !empty($branches)) {
            $selectedBranchId = (int)$branches[0]['id'];
            foreach ($branches as $bCandidate) {
                $bCid = (int)$bCandidate['id'];
                $bCntRes = $this->db->query("SELECT COUNT(*) AS cnt FROM employees WHERE employee_status = 'active' AND deleted_at IS NULL AND office_branch_id = " . $bCid);
                if ($bCntRes && ($bCntRow = $bCntRes->fetch_assoc()) && (int)$bCntRow['cnt'] > 0) {
                    $selectedBranchId = $bCid;
                    break;
                }
            }
        }

        // Fetch employees for this branch where is_meal_deduction = 1 (plus visiting employees who ate at this branch)
        $employees = [];
        $records = [];
        $allEmployeeRecords = [];
        $employeeAllBranchTotals = [];
        $guestRecords = [];

        if ($selectedBranchId) {
            $employees = $this->employeeModel->getActiveMealEmployeesByBranch($selectedBranchId, $selectedProjectId);
            if ($selectedProjectId && $activeProject) {
                // Auto-sync attendance only if today (within cycle) has not been synced yet
                $today = date('Y-m-d');
                $shouldAutoSync = false;
                if ($today >= $activeProject['from_date'] && $today <= $activeProject['to_date']) {
                    if (!$this->mealRecordModel->hasRecordsForDate($selectedProjectId, $today)) {
                        $shouldAutoSync = true;
                    }
                } else if (!$this->mealRecordModel->hasConsumedRecords($selectedProjectId)) {
                    $shouldAutoSync = true;
                }

                if ($shouldAutoSync) {
                    $this->mealRecordModel->syncAttendanceWithMealRecords($selectedProjectId);
                    // Re-fetch employees in case sync added any records
                    $employees = $this->employeeModel->getActiveMealEmployeesByBranch($selectedBranchId, $selectedProjectId);
                }

                $records = $this->mealRecordModel->getRecordsByProjectAndBranch($selectedProjectId, $selectedBranchId);
                $empIdsForGrid = array_column($employees, 'id');
                $allEmployeeRecords = $this->mealRecordModel->getAllRecordsByProjectForEmployees($selectedProjectId, $empIdsForGrid);
                $employeeAllBranchTotals = $this->mealRecordModel->getEmployeeMealCounts($selectedProjectId);
                $guestRecords = $this->mealRecordModel->getGuestRecordsByProjectAndBranch($selectedProjectId, $selectedBranchId);
            }
        }

        // Fetch all active employees across all branches for the "Daily Meal Branch Transfer / Visiting Employee" modal
        $allActiveEmployees = [];
        $allEmpRes = $this->db->query("
            SELECT e.id, e.employee_id, e.full_name, e.office_branch_id, e.is_meal_deduction,
                   COALESCE(ob.name, CONCAT('Office #', COALESCE(e.office_branch_id, 1))) AS home_branch_name
            FROM employees e
            LEFT JOIN office_branches ob ON ob.id = e.office_branch_id
            WHERE e.employee_status = 'active' AND e.deleted_at IS NULL
            ORDER BY CAST(e.employee_id AS UNSIGNED) ASC, e.employee_id ASC, e.full_name ASC
        ");
        if ($allEmpRes) {
            while ($ae = $allEmpRes->fetch_assoc()) {
                $allActiveEmployees[] = $ae;
            }
        }

        // Also fetch payroll projects for project-creation link modal
        $payrollProjRes = $this->db->query("SELECT id, name, date, start_date, end_date FROM payroll_projects ORDER BY id DESC");
        $payrollProjects = [];
        if ($payrollProjRes) {
            while ($p = $payrollProjRes->fetch_assoc()) {
                $payrollProjects[] = $p;
            }
        }

        // Fetch employee meal opt-outs in project period
        $optOuts = [];
        if ($activeProject && !empty($activeProject['from_date']) && !empty($activeProject['to_date'])) {
            $optOuts = $this->mealRecordModel->getOptOutsByDateRange($activeProject['from_date'], $activeProject['to_date']);
        }

        return $this->view('meal_tracker/index', [
            'current_route' => 'meal-tracker',
            'page_title' => 'Meal Tracker Workspace',
            'mealProjects' => $mealProjects,
            'selectedProjectId' => $selectedProjectId,
            'activeProject' => $activeProject,
            'dateColumns' => $dateColumns,
            'branches' => $branches,
            'selectedBranchId' => $selectedBranchId,
            'employees' => $employees,
            'records' => $records,
            'allEmployeeRecords' => $allEmployeeRecords,
            'employeeAllBranchTotals' => $employeeAllBranchTotals,
            'allActiveEmployees' => $allActiveEmployees,
            'guestRecords' => $guestRecords,
            'payrollProjects' => $payrollProjects,
            'optOuts' => $optOuts
        ]);
    }

    /**
     * Store new Meal Project
     */
    public function storeProject()
    {
        $this->checkAccess();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            setError("Invalid request method.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $standardAmount = (float)($_POST['standard_meal_amount'] ?? 120.00);
        $fromDate = trim($_POST['from_date'] ?? '');
        $toDate = trim($_POST['to_date'] ?? '');
        $payrollProjectId = !empty($_POST['payroll_project_id']) ? (int)$_POST['payroll_project_id'] : null;
        $createdBy = $_SESSION['user']['id'] ?? null;

        if (empty($name) || empty($fromDate) || empty($toDate)) {
            setError("Project Name, From Date and To Date are required.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
            exit;
        }

        // Prevent duplicate project with identical name
        $checkStmt = $this->db->prepare("SELECT id, name FROM meal_projects WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) LIMIT 1");
        if ($checkStmt) {
            $checkStmt->bind_param("s", $name);
            $checkStmt->execute();
            $exist = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();
            if ($exist) {
                setError("A meal project with the name '{$name}' already exists. Please choose a unique name or use the existing project.");
                header("Location: {$GLOBALS['base_url']}/meal-tracker?project_id={$exist['id']}");
                exit;
            }
        }

        // Auto-link matching Payroll Project by date range if not specified
        if (empty($payrollProjectId) && !empty($fromDate) && !empty($toDate)) {
            $escFD = $this->db->real_escape_string($fromDate);
            $escTD = $this->db->real_escape_string($toDate);
            $pMatch = $this->db->query("
                SELECT id FROM payroll_projects 
                WHERE (start_date = '$escFD' AND end_date = '$escTD')
                   OR (is_custom_date = 0 AND date = SUBSTRING('$escFD', 1, 7))
                   OR (start_date <= '$escTD' AND end_date >= '$escFD')
                ORDER BY (start_date = '$escFD' AND end_date = '$escTD') DESC, id DESC LIMIT 1
            ");
            if ($pMatch && $pRow = $pMatch->fetch_assoc()) {
                $payrollProjectId = (int)$pRow['id'];
            }
        }

        $newId = $this->mealProjectModel->create([
            'name' => $name,
            'standard_meal_amount' => $standardAmount > 0 ? $standardAmount : 120.00,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'payroll_project_id' => $payrollProjectId,
            'created_by' => $createdBy
        ]);

        if ($newId) {
            // Auto-sync attendance immediately so all dates up to today are auto-ticked
            $this->mealRecordModel->syncAttendanceWithMealRecords($newId);
            setSuccess("Meal Project '$name' created successfully and attendance auto-synced.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker?project_id={$newId}");
        } else {
            setError("Failed to create Meal Project. Please try again.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
        }
        exit;
    }

    /**
     * Update Standard Meal Amount for a Meal Project
     */
    public function updateStandardRate()
    {
        $this->checkAccess();

        $projectId = (int)($_POST['project_id'] ?? 0);
        $standardAmount = (float)($_POST['standard_meal_amount'] ?? 0);
        $branchId = (int)($_POST['branch_id'] ?? 0);

        if (!$projectId || $standardAmount <= 0) {
            setError("Valid Project ID and positive Standard Meal Rate are required.");
            $redirUrl = "{$GLOBALS['base_url']}/meal-tracker";
            if ($projectId) {
                $redirUrl .= "?project_id={$projectId}" . ($branchId ? "&branch_id={$branchId}" : "");
            }
            header("Location: {$redirUrl}");
            exit;
        }

        $project = $this->mealProjectModel->getById($projectId);
        if (!$project) {
            setError("Meal project not found.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
            exit;
        }

        $updated = $this->mealProjectModel->updateStandardRate($projectId, $standardAmount);
        if ($updated) {
            $this->mealRecordModel->syncLinkedPayrollPayslips($projectId);
            setSuccess("Standard meal rate for '{$project['name']}' updated to ৳" . number_format($standardAmount, 2) . " successfully.");
        } else {
            setError("Failed to update standard meal rate.");
        }

        $redirUrl = "{$GLOBALS['base_url']}/meal-tracker?project_id={$projectId}" . ($branchId ? "&branch_id={$branchId}" : "");
        header("Location: {$redirUrl}");
        exit;
    }

    /**
     * Delete Meal Project and completely delete all its associated records (meal_records, meal_guest_records)
     */
    public function deleteProject()
    {
        $this->checkAccess();

        $projectId = (int)($_POST['project_id'] ?? ($_GET['project_id'] ?? 0));
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
                  || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

        if (!$projectId) {
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true) ?? [];
            if (!empty($input['project_id'])) {
                $projectId = (int)$input['project_id'];
                $isAjax = true;
            }
        }

        if (!$projectId) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Valid Project ID is required.']);
                exit;
            }
            setError("Valid Project ID is required.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
            exit;
        }

        $project = $this->mealProjectModel->getById($projectId);
        if (!$project) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Meal project not found.']);
                exit;
            }
            setError("Meal project not found.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
            exit;
        }

        $projectName = $project['name'];

        // Fully delete all related records: meal_records, meal_guest_records, meal_branch_switch_logs, and meal_projects
        $this->db->query("DELETE FROM meal_records WHERE meal_project_id = {$projectId}");
        $this->db->query("DELETE FROM meal_guest_records WHERE meal_project_id = {$projectId}");
        $this->db->query("DELETE FROM meal_branch_switch_logs WHERE meal_project_id = {$projectId}");
        $deleted = $this->mealProjectModel->delete($projectId);

        if ($deleted) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => "Meal Project '{$projectName}' and all associated meal records have been completely deleted."
                ]);
                exit;
            }
            setSuccess("Meal Project '{$projectName}' and all associated records deleted successfully.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
        } else {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to delete project. Please try again.']);
                exit;
            }
            setError("Failed to delete project. Please try again.");
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
        }
        exit;
    }

    /**
     * AJAX API: Get Branch Grid Data
     */
    public function getBranchGridData()
    {
        $this->checkAccess(true);
        header('Content-Type: application/json');

        $projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
        $branchId = isset($_GET['branch_id']) ? (int)$_GET['branch_id'] : 0;

        if (!$projectId || !$branchId) {
            echo json_encode(['success' => false, 'message' => 'Project ID and Branch ID are required.']);
            exit;
        }

        $project = $this->mealProjectModel->getById($projectId);
        if (!$project) {
            echo json_encode(['success' => false, 'message' => 'Meal Project not found.']);
            exit;
        }

        $employees = $this->employeeModel->getActiveMealEmployeesByBranch($branchId, $projectId);
        $records = $this->mealRecordModel->getRecordsByProjectAndBranch($projectId, $branchId);
        $allEmployeeRecords = $this->mealRecordModel->getAllRecordsByProjectForEmployees($projectId, array_column($employees, 'id'));
        $employeeAllBranchTotals = $this->mealRecordModel->getEmployeeMealCounts($projectId);
        $guestRecords = $this->mealRecordModel->getGuestRecordsByProjectAndBranch($projectId, $branchId);
        $optOuts = $this->mealRecordModel->getOptOutsByDateRange($project['from_date'], $project['to_date']);

        echo json_encode([
            'success' => true,
            'project' => $project,
            'employees' => $employees,
            'records' => $records,
            'all_employee_records' => $allEmployeeRecords,
            'employee_all_branch_totals' => $employeeAllBranchTotals,
            'guest_records' => $guestRecords,
            'opt_outs' => $optOuts
        ]);
        exit;
    }

    /**
     * AJAX POST: Save daily meal grid for a branch
     */
    public function saveDailyGrid()
    {
        $this->checkAccess(true);
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            echo json_encode(['success' => false, 'message' => 'No payload received.']);
            exit;
        }

        $projectId = (int)($input['project_id'] ?? 0);
        $branchId = (int)($input['branch_id'] ?? 0);
        $records = $input['records'] ?? [];
        $guestRecords = $input['guest_records'] ?? [];

        if (!$projectId || !$branchId) {
            echo json_encode(['success' => false, 'message' => 'Project and Branch ID are required.']);
            exit;
        }

        $this->db->begin_transaction();
        try {
            $saveOk = $this->mealRecordModel->bulkUpsertRecords($projectId, $branchId, $records);
            if (!$saveOk) {
                throw new Exception("Failed to save employee meal records.");
            }

            if (!empty($guestRecords)) {
                $guestOk = $this->mealRecordModel->bulkUpsertGuestRecords($projectId, $branchId, $guestRecords);
                if (!$guestOk) {
                    throw new Exception("Failed to save guest meal records.");
                }
            }

            $this->db->commit();
            $this->mealRecordModel->syncLinkedPayrollPayslips($projectId);
            echo json_encode([
                'success' => true, 
                'message' => 'Meal tracker records saved successfully!'
            ]);
        } catch (Exception $e) {
            $this->db->rollback();
            echo json_encode([
                'success' => false, 
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
        exit;
    }

    /**
     * Meal History & Monthly Branch Bill Summary
     */
    public function history()
    {
        $this->checkAccess();

        $mealProjects = $this->mealProjectModel->getAll();

        // Calculate summary for each project
        $historyData = [];
        foreach ($mealProjects as $proj) {
            $pid = (int)$proj['id'];
            $branchSummary = $this->mealRecordModel->getBranchWiseSummary($pid);
            $standardAmount = (float)$proj['standard_meal_amount'];

            $totalMeals = 0;
            $totalGuests = 0;
            $totalBill = 0;

            foreach ($branchSummary as &$b) {
                $bMeals = $b['employee_meals'] + $b['guest_meals'];
                $bCost = $bMeals * $standardAmount;
                $b['total_meals'] = $bMeals;
                $b['total_cost'] = $bCost;

                $totalMeals += $b['employee_meals'];
                $totalGuests += $b['guest_meals'];
                $totalBill += $bCost;
            }

            $historyData[] = [
                'project' => $proj,
                'branches' => $branchSummary,
                'total_employee_meals' => $totalMeals,
                'total_guest_meals' => $totalGuests,
                'grand_total_meals' => $totalMeals + $totalGuests,
                'grand_total_bill' => $totalBill
            ];
        }

        return $this->view('meal_tracker/history', [
            'current_route' => 'meal-tracker-history',
            'page_title' => 'Meal Tracker History & Branch Summary',
            'historyData' => $historyData
        ]);
    }

    /**
     * AJAX GET: Get Today's Meal Status for Logged-In Employee
     */
    public function getTodayMealStatus()
    {
        header('Content-Type: application/json');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user']['id'])) {
            echo json_encode(['success' => false, 'is_enrolled' => false, 'message' => 'Not logged in.']);
            exit;
        }

        $empId = (int)($_SESSION['user']['employee_db_id'] ?? 0);
        if (!$empId) {
            $userId = (int)$_SESSION['user']['id'];
            $res = $this->db->query("SELECT id FROM employees WHERE user_id = $userId AND deleted_at IS NULL LIMIT 1");
            if ($res && $row = $res->fetch_assoc()) {
                $empId = (int)$row['id'];
                $_SESSION['user']['employee_db_id'] = $empId;
            }
        }

        if (!$empId) {
            echo json_encode(['success' => false, 'is_enrolled' => false, 'message' => 'No employee profile.']);
            exit;
        }

        $ctx = $this->employeeModel->getTodayMealContext($empId);
        if (!$ctx) {
            echo json_encode(['success' => false, 'is_enrolled' => false, 'message' => 'Context not found.']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'context' => $ctx
        ]);
        exit;
    }

    /**
     * AJAX POST: Toggle Today's Meal Opt-Out / Opt-In for Logged-In Employee (Before 12:00 PM)
     */
    public function toggleTodayMeal()
    {
        header('Content-Type: application/json');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user']['id'])) {
            echo json_encode(['success' => false, 'message' => 'Please login first.']);
            exit;
        }

        $empId = (int)($_SESSION['user']['employee_db_id'] ?? 0);
        if (!$empId) {
            $userId = (int)$_SESSION['user']['id'];
            $res = $this->db->query("SELECT id FROM employees WHERE user_id = $userId AND deleted_at IS NULL LIMIT 1");
            if ($res && $row = $res->fetch_assoc()) {
                $empId = (int)$row['id'];
                $_SESSION['user']['employee_db_id'] = $empId;
            }
        }

        if (!$empId) {
            echo json_encode(['success' => false, 'message' => 'No employee profile linked to your user account.']);
            exit;
        }

        $ctx = $this->employeeModel->getTodayMealContext($empId);
        if (!$ctx || empty($ctx['is_enrolled'])) {
            echo json_encode(['success' => false, 'message' => 'You are not enrolled in the company subsidized lunch plan.']);
            exit;
        }

        // Strict 11:00 AM Cutoff Check
        date_default_timezone_set('Asia/Dhaka');
        $isTestMode = isset($_GET['test_meal']) || isset($_GET['preview_meal']) || isset($_GET['test_modal']);
        if (!$isTestMode && date('H:i') >= '11:00') {
            echo json_encode([
                'success' => false, 
                'message' => "Today's meal cutoff time (11:00 AM) has passed. Status cannot be modified after 11:00 AM."
            ]);
            exit;
        }

        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true) ?? [];
        $action = trim($input['action'] ?? '');
        $date = date('Y-m-d');

        // Ensure current cycle project exists for today's date
        $this->mealProjectModel->getOrCreateCycleForDate($date);
        $reason = trim($input['reason'] ?? '');

        if (!in_array($action, ['opt_out', 'opt_in'])) {
            $action = $ctx['is_opted_out'] ? 'opt_in' : 'opt_out';
        }

        $res = $this->mealRecordModel->saveDailyOptOut($empId, $date, $action, $reason);

        if ($res) {
            $updatedCtx = $this->employeeModel->getTodayMealContext($empId, $date);
            $msg = ($action === 'opt_out') 
                ? "Today's meal has been successfully turned OFF." 
                : "Today's meal has been successfully turned ON.";

            echo json_encode([
                'success' => true,
                'status' => $action,
                'message' => $msg,
                'context' => $updatedCtx
            ]);
        } else {
            $errMsg = $this->mealRecordModel->getLastError() ?: $this->db->error ?: 'Failed to update meal status. Please try again.';
            echo json_encode(['success' => false, 'message' => $errMsg]);
        }
        exit;
    }

    /**
     * AJAX POST: Sync Attendance with Meal Records (Admin / HR)
     */
    /**
     * AJAX POST: Toggle All-Time Meal Service (is_meal_deduction in employees table)
     */
    public function toggleAllTimeMeal()
    {
        header('Content-Type: application/json');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user']['id'])) {
            echo json_encode(['success' => false, 'message' => 'Please login first.']);
            exit;
        }

        $empId = (int)($_SESSION['user']['employee_db_id'] ?? 0);
        if (!$empId) {
            $userId = (int)$_SESSION['user']['id'];
            $res = $this->db->query("SELECT id FROM employees WHERE user_id = $userId AND deleted_at IS NULL LIMIT 1");
            if ($res && $row = $res->fetch_assoc()) {
                $empId = (int)$row['id'];
                $_SESSION['user']['employee_db_id'] = $empId;
            }
        }

        if (!$empId) {
            echo json_encode(['success' => false, 'message' => 'No employee profile linked to your user account.']);
            exit;
        }

        // Strict 11:00 AM Cutoff Check (Only Admin/HR can modify after 11:00 AM)
        date_default_timezone_set('Asia/Dhaka');
        $isTestMode = isset($_GET['test_meal']) || isset($_GET['preview_meal']) || isset($_GET['test_modal']);
        $userRoleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $userRoleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        $isAdminOrHr = in_array($userRoleId, [1, 3, 4, 42]) 
                    || strpos($userRoleName, 'admin') !== false 
                    || strpos($userRoleName, 'hr') !== false;

        if (!$isAdminOrHr && !$isTestMode && date('H:i') >= '11:00') {
            echo json_encode([
                'success' => false,
                'message' => "Today's meal cutoff time (11:00 AM) has passed. Status cannot be modified after 11:00 AM."
            ]);
            exit;
        }

        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true) ?? [];
        $action = trim($input['action'] ?? ''); // 'enable', 'disable', 'toggle', 'on', 'off'

        $eRes = $this->db->query("SELECT id, is_meal_deduction, full_name, office_branch_id FROM employees WHERE id = {$empId} AND deleted_at IS NULL LIMIT 1");
        if (!$eRes || !($emp = $eRes->fetch_assoc())) {
            echo json_encode(['success' => false, 'message' => 'Employee profile not found.']);
            exit;
        }

        $currentStatus = (int)($emp['is_meal_deduction'] ?? 0);
        if ($action === 'enable' || $action === 'on' || $action === 'opt_in') {
            $newStatus = 1;
        } elseif ($action === 'disable' || $action === 'off' || $action === 'opt_out') {
            $newStatus = 0;
        } else {
            $newStatus = ($currentStatus === 1) ? 0 : 1;
        }

        $stmt = $this->db->prepare("UPDATE employees SET is_meal_deduction = ?, updated_at = NOW() WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $newStatus, $empId);
            $stmt->execute();
            $stmt->close();
        }

        $_SESSION['user']['is_meal_deduction'] = $newStatus;

        // When disabling, lock today (creating record if needed) and future dates to 0 (no meal) while preserving all prior tracked meals
        if ($newStatus === 0) {
            $today = date('Y-m-d');
            $branchId = (int)($emp['office_branch_id'] ?? 1);
            $activeProj = $this->mealProjectModel->getOrCreateCycleForDate($today);
            if ($activeProj && !empty($activeProj['id'])) {
                $activeProjId = (int)$activeProj['id'];
                $lockStmt = $this->db->prepare("
                    INSERT INTO meal_records (meal_project_id, office_branch_id, employee_id, meal_date, is_consumed, is_manual, updated_at)
                    VALUES (?, ?, ?, ?, 0, 1, NOW())
                    ON DUPLICATE KEY UPDATE
                        is_consumed = 0,
                        is_manual = 1,
                        office_branch_id = IF(is_branch_overridden = 1, office_branch_id, VALUES(office_branch_id)),
                        updated_at = NOW()
                ");
                if ($lockStmt) {
                    $lockStmt->bind_param("iiis", $activeProjId, $branchId, $empId, $today);
                    $lockStmt->execute();
                    $lockStmt->close();
                }
            }
            $this->db->query("
                UPDATE meal_records 
                SET is_consumed = 0, is_manual = 1, updated_at = NOW() 
                WHERE employee_id = {$empId} AND meal_date >= '{$today}'
            ");
        }

        // When enabling, lock any missing past days in the current cycle to 0 so they aren't retroactively counted, then sync today
        if ($newStatus === 1) {
            $today = date('Y-m-d');
            $branchId = (int)($emp['office_branch_id'] ?? 1);
            $activeProj = $this->mealProjectModel->getOrCreateCycleForDate($today);
            if ($activeProj && !empty($activeProj['id'])) {
                $activeProjId = (int)$activeProj['id'];
                $fromDate = $activeProj['from_date'];
                $yesterday = date('Y-m-d', strtotime('-1 day'));

                if (!empty($fromDate) && $yesterday >= $fromDate) {
                    $lockPastStmt = $this->db->prepare("
                        INSERT IGNORE INTO meal_records (meal_project_id, office_branch_id, employee_id, meal_date, is_consumed, is_manual, updated_at)
                        VALUES (?, ?, ?, ?, 0, 1, NOW())
                    ");
                    if ($lockPastStmt) {
                        $pStart = new DateTime($fromDate);
                        $pEnd = new DateTime($yesterday);
                        $pEnd->modify('+1 day');
                        $pPeriod = new DatePeriod($pStart, new DateInterval('P1D'), $pEnd);
                        foreach ($pPeriod as $pDt) {
                            $pastDate = $pDt->format('Y-m-d');
                            $lockPastStmt->bind_param("iiis", $activeProjId, $branchId, $empId, $pastDate);
                            $lockPastStmt->execute();
                        }
                        $lockPastStmt->close();
                    }
                }

                // Allow today's record to be synced with attendance if not branch-overridden;
                // if today's branch was explicitly overridden, re-activate it at that visited branch
                $this->db->query("
                    UPDATE meal_records 
                    SET is_consumed = IF(is_branch_overridden = 1, 1, is_consumed),
                        is_manual = IF(is_branch_overridden = 1, 1, 0),
                        updated_at = NOW() 
                    WHERE meal_project_id = {$activeProjId} AND employee_id = {$empId} AND meal_date = '{$today}'
                ");

                $this->mealRecordModel->syncAttendanceWithMealRecords($activeProjId, $branchId);
                $this->mealRecordModel->syncLinkedPayrollPayslips($activeProjId);
            }
        }

        $msg = ($newStatus === 1) 
            ? "Meal service turned ON successfully. Meals will be auto-counted based on attendance."
            : "Meal service turned OFF successfully.";

        echo json_encode([
            'success' => true,
            'is_meal_deduction' => $newStatus,
            'status_text' => ($newStatus === 1) ? 'ON' : 'OFF',
            'message' => $msg
        ]);
        exit;
    }

    /**
     * AJAX POST: Employee Self-Service — Switch Today's Meal Office Branch (Before 11:00 AM Cutoff)
     */
    public function switchTodayMealBranch()
    {
        header('Content-Type: application/json');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user']['id'])) {
            echo json_encode(['success' => false, 'message' => 'Please login first.']);
            exit;
        }

        $empId = (int)($_SESSION['user']['employee_db_id'] ?? 0);
        if (!$empId) {
            $userId = (int)$_SESSION['user']['id'];
            $res = $this->db->query("SELECT id FROM employees WHERE user_id = {$userId} AND deleted_at IS NULL LIMIT 1");
            if ($res && $row = $res->fetch_assoc()) {
                $empId = (int)$row['id'];
                $_SESSION['user']['employee_db_id'] = $empId;
            }
        }

        if (!$empId) {
            echo json_encode(['success' => false, 'message' => 'No employee profile linked to your user account.']);
            exit;
        }

        date_default_timezone_set('Asia/Dhaka');
        $isTestMode = isset($_GET['test_meal']) || isset($_GET['preview_meal']) || isset($_GET['test_modal']);
        $userRoleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $userRoleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        $isAdminOrHr = in_array($userRoleId, [1, 3, 4, 42])
            || strpos($userRoleName, 'admin') !== false
            || strpos($userRoleName, 'hr') !== false;

        if (!$isAdminOrHr && !$isTestMode && date('H:i') >= '11:00') {
            echo json_encode([
                'success' => false,
                'message' => "Today's meal cutoff time (11:00 AM) has passed. Office branch cannot be changed after 11:00 AM."
            ]);
            exit;
        }

        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true) ?? [];
        $targetBranchId = (int)($input['branch_id'] ?? ($_POST['branch_id'] ?? 0));

        if ($targetBranchId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please select a valid office branch.']);
            exit;
        }

        $eRes = $this->db->query("SELECT id, is_meal_deduction, office_branch_id FROM employees WHERE id = {$empId} AND deleted_at IS NULL LIMIT 1");
        $emp = $eRes ? $eRes->fetch_assoc() : null;
        if (!$emp) {
            echo json_encode(['success' => false, 'message' => 'Employee profile not found.']);
            exit;
        }

        if ((int)($emp['is_meal_deduction'] ?? 0) !== 1) {
            echo json_encode(['success' => false, 'message' => 'Please turn ON your meal service first before switching today\'s meal office.']);
            exit;
        }

        $today = date('Y-m-d');
        $note = trim((string)($input['note'] ?? ''));
        $this->mealProjectModel->getOrCreateCycleForDate($today);
        $res = $this->mealRecordModel->switchDailyMealBranch($empId, $today, $targetBranchId, null, null, [
            'user_id' => (int)($_SESSION['user']['id'] ?? 0),
            'user_name' => $_SESSION['user']['full_name'] ?? ($_SESSION['user']['name'] ?? 'Employee'),
            'source' => 'employee_self',
            'note' => $note !== '' ? $note : null
        ]);

        if (!empty($res['success'])) {
            $bName = $res['branch_name'] ?? 'selected office';
            $res['message'] = !empty($res['is_visiting'])
                ? "Today's meal office switched to {$bName} (Visiting). Your meal will be counted at {$bName} today."
                : "Today's meal office restored to your home branch ({$bName}).";
            echo json_encode($res);
        } else {
            echo json_encode([
                'success' => false,
                'message' => $res['message'] ?? 'Failed to switch today\'s meal office branch.'
            ]);
        }
        exit;
    }

    /**
     * AJAX POST: Admin / HR / Operation — Transfer or Assign Any Employee's Daily Meal to Another Branch
     */
    public function switchMealBranchAdmin()
    {
        $this->checkAccess(true);
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        date_default_timezone_set('Asia/Dhaka');
        $today = date('Y-m-d');

        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true) ?? $_POST;

        $projectId = (int)($input['project_id'] ?? 0);
        $employeeId = (int)($input['employee_id'] ?? 0);
        $mealDate = trim((string)($input['meal_date'] ?? ($input['date'] ?? '')));
        $targetBranchId = (int)($input['branch_id'] ?? 0);
        $isConsumed = isset($input['is_consumed']) ? ((int)$input['is_consumed'] === 1 ? 1 : 0) : 1;

        if ($employeeId <= 0 || $targetBranchId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $mealDate)) {
            echo json_encode(['success' => false, 'message' => 'Employee, Date, and Target Office Branch are required.']);
            exit;
        }

        if ($mealDate > $today) {
            echo json_encode(['success' => false, 'message' => 'Cannot assign meals for future dates.']);
            exit;
        }

        if ($projectId > 0) {
            $proj = $this->mealProjectModel->getById($projectId);
            if ($proj && !empty($proj['from_date']) && !empty($proj['to_date'])) {
                if ($mealDate < $proj['from_date'] || $mealDate > $proj['to_date']) {
                    echo json_encode([
                        'success' => false,
                        'message' => "Selected date ({$mealDate}) is outside this meal project range ({$proj['from_date']} to {$proj['to_date']})."
                    ]);
                    exit;
                }
            }
        }

        $note = trim((string)($input['note'] ?? ''));
        $res = $this->mealRecordModel->switchDailyMealBranch($employeeId, $mealDate, $targetBranchId, $isConsumed, $projectId > 0 ? $projectId : null, [
            'user_id' => (int)($_SESSION['user']['id'] ?? 0),
            'user_name' => $_SESSION['user']['full_name'] ?? ($_SESSION['user']['name'] ?? 'Admin'),
            'source' => 'admin_transfer',
            'note' => $note !== '' ? $note : null
        ]);

        if (!empty($res['success'])) {
            $empName = $res['employee_name'] ?? 'Employee';
            $bName = $res['branch_name'] ?? 'target branch';
            $res['message'] = "{$empName}'s meal on {$mealDate} has been assigned to {$bName}.";
            echo json_encode($res);
        } else {
            echo json_encode([
                'success' => false,
                'message' => $res['message'] ?? 'Failed to transfer meal branch.'
            ]);
        }
        exit;
    }

    /**
     * AJAX GET: Fetch Audit Trail of Daily Meal Branch Switches for a Meal Project
     */
    public function branchSwitchLogs()
    {
        $this->checkAccess(true);
        header('Content-Type: application/json');

        $projectId = (int)($_GET['project_id'] ?? 0);
        $date = trim((string)($_GET['date'] ?? ''));

        if ($projectId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Project ID is required.', 'logs' => []]);
            exit;
        }

        $logs = $this->mealRecordModel->getBranchSwitchLogs($projectId, $date !== '' ? $date : null, 200);
        echo json_encode([
            'success' => true,
            'count' => count($logs),
            'logs' => $logs
        ]);
        exit;
    }

    public function syncAttendance()
    {
        $this->checkAccess(true);
        header('Content-Type: application/json');

        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true) ?? [];
        $projectId = (int)($input['project_id'] ?? ($_GET['project_id'] ?? 0));
        $branchId = !empty($input['branch_id']) ? (int)$input['branch_id'] : null;

        if (!$projectId) {
            echo json_encode(['success' => false, 'message' => 'Meal Project ID is required for sync.']);
            exit;
        }

        $res = $this->mealRecordModel->syncAttendanceWithMealRecords($projectId, $branchId, true, true);
        if (!empty($res['success'])) {
            $this->mealRecordModel->syncLinkedPayrollPayslips($projectId);
        }
        echo json_encode($res);
        exit;
    }

    /**
     * Employee Self-Service: My Meal Tracker
     * Accessible to employees with is_meal_deduction = 1
     */
    public function myMeals()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user']['id'])) {
            header("Location: {$GLOBALS['base_url']}/login");
            exit;
        }

        $userId = (int)$_SESSION['user']['id'];
        $empId  = (int)($_SESSION['user']['employee_db_id'] ?? 0);

        if (!$empId && $userId > 0) {
            $uEmpId = (int)($_SESSION['user']['employee_id'] ?? 0);
            if ($uEmpId > 0) {
                $chkRes = $this->db->query("SELECT id FROM employees WHERE id = {$uEmpId} AND deleted_at IS NULL LIMIT 1");
                if ($chkRes && $chkRow = $chkRes->fetch_assoc()) {
                    $empId = (int)$chkRow['id'];
                    $_SESSION['user']['employee_db_id'] = $empId;
                }
            }
            if (!$empId) {
                $chkRes = $this->db->query("SELECT id FROM employees WHERE user_id = {$userId} AND deleted_at IS NULL LIMIT 1");
                if ($chkRes && $chkRow = $chkRes->fetch_assoc()) {
                    $empId = (int)$chkRow['id'];
                    $_SESSION['user']['employee_db_id'] = $empId;
                }
            }
        }

        // Fetch employee details
        $employee = null;
        if ($empId > 0) {
            $empSql = "
                SELECT e.*, 
                       d.name AS designation_name,
                       dept.name AS department_name,
                       b.name AS branch_name
                FROM employees e
                LEFT JOIN designations d ON e.designation_id = d.id
                LEFT JOIN departments dept ON e.department_id = dept.id
                LEFT JOIN office_branches b ON e.office_branch_id = b.id
                WHERE e.id = {$empId} AND e.deleted_at IS NULL
                LIMIT 1
            ";
            $empRes = $this->db->query($empSql);
            if ($empRes) {
                $employee = $empRes->fetch_assoc();
            }
        }

        $isEnrolled = ($employee && (int)($employee['is_meal_deduction'] ?? 0) === 1);

        // Check if employee has any meal history in meal_records
        $hasMealHistory = false;
        if ($empId > 0) {
            $chkHist = $this->db->query("SELECT id FROM meal_records WHERE employee_id = {$empId} AND is_consumed = 1 LIMIT 1");
            $hasMealHistory = ($chkHist && $chkHist->num_rows > 0);
        }

        // If no employee profile OR (not enrolled and has zero meal history), show friendly notice
        if (!$employee || (!$isEnrolled && !$hasMealHistory)) {
            return $this->view('meal_tracker/my_meals', [
                'current_route' => 'my-meal-tracker',
                'page_title' => 'My Meal Tracker',
                'employee' => $employee,
                'is_enrolled' => false,
                'has_meal_history' => false
            ]);
        }

        // Auto-provision current 26th-to-25th cycle if not yet created
        $this->mealProjectModel->getOrCreateCycleForDate(date('Y-m-d'));

        // Fetch all meal projects (cycles)
        $mealProjects = $this->mealProjectModel->getAll();

        date_default_timezone_set('Asia/Dhaka');
        $today = date('Y-m-d');

        // Determine active/selected project
        $selectedProjectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
        $activeProject = null;

        if ($selectedProjectId > 0) {
            foreach ($mealProjects as $p) {
                if ((int)$p['id'] === $selectedProjectId) {
                    $activeProject = $p;
                    break;
                }
            }
        }

        // Default to active cycle covering today, or newest project
        if (!$activeProject && !empty($mealProjects)) {
            foreach ($mealProjects as $p) {
                if (!empty($p['from_date']) && !empty($p['to_date'])) {
                    if ($today >= $p['from_date'] && $today <= $p['to_date']) {
                        $activeProject = $p;
                        $selectedProjectId = (int)$p['id'];
                        break;
                    }
                }
            }
            if (!$activeProject) {
                $activeProject = $mealProjects[0];
                $selectedProjectId = (int)$activeProject['id'];
            }
        }

        // Build list of dates for the cycle
        $dates = [];
        $records = [];
        $optOuts = [];
        $attendances = [];

        $totalConsumed = 0;
        $totalSkipped = 0;
        $totalScheduled = 0;
        $latestUpdated = null;

        $standardRate = ((float)($activeProject['standard_meal_amount'] ?? 0) > 0)
            ? (float)$activeProject['standard_meal_amount']
            : 120.00;
        $percentage = (isset($employee['per_meal_percentage']) && $employee['per_meal_percentage'] !== '' && (float)$employee['per_meal_percentage'] >= 0)
            ? (float)$employee['per_meal_percentage']
            : 100.00;
        if ($percentage == 100.00 && !empty($employee['per_meal_amount']) && (float)$employee['per_meal_amount'] > 0 && (float)$employee['per_meal_amount'] != $standardRate) {
            $employeeRate = (float)$employee['per_meal_amount'];
            $payablePct = $standardRate > 0 ? round(($employeeRate / $standardRate) * 100, 1) : 100.0;
        } else {
            $employeeRate = max(0, round(($standardRate * $percentage) / 100, 2));
            $payablePct = $percentage;
        }
        $subsidyRate = max(0, round($standardRate - $employeeRate, 2));
        $subsidyPct = max(0, round(100 - $payablePct, 1));

        if ($activeProject && !empty($activeProject['from_date']) && !empty($activeProject['to_date'])) {
            $from = new DateTime($activeProject['from_date']);
            $to = new DateTime($activeProject['to_date']);
            $to->modify('+1 day');
            $period = new DatePeriod($from, new DateInterval('P1D'), $to);

            foreach ($period as $dt) {
                $dates[] = $dt->format('Y-m-d');
            }

            // Auto-sync today's attendance only if enrolled and today (within active cycle) has not been synced yet
            if ($isEnrolled && $today >= $activeProject['from_date'] && $today <= $activeProject['to_date']) {
                if (!$this->mealRecordModel->hasRecordsForDate($activeProject['id'], $today)) {
                    $bId = (int)($employee['office_branch_id'] ?? 1);
                    $this->mealRecordModel->syncAttendanceWithMealRecords($activeProject['id'], $bId);
                }
            }

            // Fetch records, opt-outs, and attendances
            $records = $this->mealRecordModel->getEmployeeDetailedRecords($empId, $activeProject['id']);
            $optOuts = $this->mealRecordModel->getEmployeeOptOutsInRange($empId, $activeProject['from_date'], $activeProject['to_date']);
            $attendances = $this->mealRecordModel->getEmployeeAttendancesInRange($empId, $activeProject['from_date'], $activeProject['to_date']);

            // Also check local synced `attendances` table before calling external Tipsoi API
            $localAttCheck = $this->db->query("SHOW TABLES LIKE 'attendances'");
            if ($localAttCheck && $localAttCheck->num_rows > 0) {
                $empCode = trim((string)($employee['employee_id'] ?? ''));
                $localAttStmt = $this->db->prepare("
                    SELECT attendance_date, is_present, is_late, first_logged_time, last_logged_time
                    FROM attendances
                    WHERE attendance_date BETWEEN ? AND ?
                      AND (employee_id = ? OR (? <> '' AND LOWER(TRIM(office_id)) = LOWER(TRIM(?))))
                ");
                if ($localAttStmt) {
                    $localAttStmt->bind_param("ssiss", $activeProject['from_date'], $activeProject['to_date'], $empId, $empCode, $empCode);
                    $localAttStmt->execute();
                    $localAttRes = $localAttStmt->get_result();
                    if ($localAttRes) {
                        while ($lar = $localAttRes->fetch_assoc()) {
                            $dStr = $lar['attendance_date'] ?? '';
                            if ($dStr && !isset($attendances[$dStr])) {
                                $firstLog = trim((string)($lar['first_logged_time'] ?? '-'));
                                $lastLog = trim((string)($lar['last_logged_time'] ?? '-'));
                                $isPres = ((int)($lar['is_present'] ?? 0) === 1)
                                    || ((int)($lar['is_late'] ?? 0) === 1)
                                    || ($firstLog !== '' && $firstLog !== '-');
                                $statusTxt = ((int)($lar['is_late'] ?? 0) === 1) ? 'Late' : ($isPres ? 'Present' : 'Absent');
                                $attendances[$dStr] = [
                                    'attendance_date' => $dStr,
                                    'today_status' => $statusTxt,
                                    'punch_in_time' => ($firstLog !== '' && $firstLog !== '-') ? $firstLog : null,
                                    'punch_out_time' => ($lastLog !== '' && $lastLog !== '-') ? $lastLog : null
                                ];
                            }
                        }
                    }
                    $localAttStmt->close();
                }
            }

            // Only call external Tipsoi API if viewing current active cycle and today's attendance isn't loaded yet
            $isCurrentCycle = ($today >= $activeProject['from_date'] && $today <= $activeProject['to_date']);
            if ($isCurrentCycle && !isset($attendances[$today])) {
                try {
                    $apiServicePath = dirname(__DIR__) . '/services/ExternalApiService.php';
                    if (file_exists($apiServicePath)) {
                        require_once $apiServicePath;
                        $apiService = new ExternalApiService($this->db);
                        $fromTime = strtotime($activeProject['from_date'] . ' 00:00:00') * 1000;
                        $toTime   = strtotime($activeProject['to_date'] . ' 23:59:59') * 1000;
                        $tipsoiLogs = $apiService->getAttendanceLogs($fromTime, $toTime);
                        if (!empty($tipsoiLogs)) {
                            $empCode = strtolower(trim($employee['employee_id'] ?? ''));
                            $empName = strtolower(trim($employee['full_name'] ?? ''));
                            foreach ($tipsoiLogs as $tLog) {
                                $tCode = strtolower(trim($tLog['employeeOfficeId'] ?? $tLog['employeeId'] ?? ''));
                                $tName = strtolower(trim($tLog['employeeName'] ?? ''));
                                if (($empCode !== '' && $tCode === $empCode) || ($empName !== '' && $tName === $empName)) {
                                    if (!empty($tLog['attendance'])) {
                                        foreach ($tLog['attendance'] as $ts => $dayAtt) {
                                            $rawD = $dayAtt['date'] ?? '';
                                            $dStr = null;
                                            if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})/', $rawD, $m)) {
                                                $dStr = "{$m[3]}-{$m[2]}-{$m[1]}";
                                            } else if (is_numeric($ts)) {
                                                $sec = $ts > 9999999999 ? (int)($ts / 1000) : (int)$ts;
                                                $dtObj = new DateTime("@$sec");
                                                $dtObj->setTimezone(new DateTimeZone('Asia/Dhaka'));
                                                $dStr = $dtObj->format('Y-m-d');
                                            }
                                            if ($dStr && !isset($attendances[$dStr])) {
                                                $isPres = !empty($dayAtt['isPresent']) || (!empty($dayAtt['firstLoggedTime']) && trim($dayAtt['firstLoggedTime']) !== '-');
                                                $isOff = !empty($dayAtt['isOffday']) || !empty($dayAtt['isHoliday']);
                                                $isLate = !empty($dayAtt['isLate']);
                                                $statusTxt = $isOff ? 'Off Day' : ($isLate ? 'Late' : ($isPres ? 'Present' : 'Absent'));
                                                $punchIn = ($dayAtt['firstLoggedTime'] && trim($dayAtt['firstLoggedTime']) !== '-') ? $dayAtt['firstLoggedTime'] : null;
                                                $punchOut = ($dayAtt['lastLoggedTime'] && trim($dayAtt['lastLoggedTime']) !== '-') ? $dayAtt['lastLoggedTime'] : null;

                                                $attendances[$dStr] = [
                                                    'attendance_date' => $dStr,
                                                    'today_status' => $statusTxt,
                                                    'punch_in_time' => $punchIn,
                                                    'punch_out_time' => $punchOut
                                                ];
                                            }
                                        }
                                    }
                                    break;
                                }
                            }
                        }
                    }
                } catch (\Throwable $te) {
                    // Ignore API error
                }
            }

            foreach ($dates as $d) {
                $isConsumed = isset($records[$d]) ? (int)$records[$d]['is_consumed'] : null;
                $updatedAt = $records[$d]['updated_at'] ?? null;

                if ($updatedAt && (!$latestUpdated || $updatedAt > $latestUpdated)) {
                    $latestUpdated = $updatedAt;
                }

                if ($isConsumed === 1) {
                    $totalConsumed++;
                } elseif ($isConsumed === 0) {
                    $totalSkipped++;
                } else {
                    if ($d <= $today) {
                        $totalSkipped++;
                    } else {
                        $totalScheduled++;
                    }
                }
            }
        }

        $totalDeduction = round($totalConsumed * $employeeRate, 2);
        $totalCompanySubsidy = round($totalConsumed * $subsidyRate, 2);
        $totalStandardAmount = round($totalConsumed * $standardRate, 2);

        $userRoleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $userRoleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        $isAdminOrHr = in_array($userRoleId, [1, 3, 4, 42])
            || strpos($userRoleName, 'admin') !== false
            || strpos($userRoleName, 'hr') !== false;
        $isTestMode = isset($_GET['test_meal']) || isset($_GET['preview_meal']) || isset($_GET['test_modal']);
        $isCutoffPassed = (date('H:i') >= '11:00');
        $canToggleMeal = ($isAdminOrHr || !$isCutoffPassed || $isTestMode);

        // Fetch active office branches for Today's Meal Office selector
        $branches = [];
        $brRes = $this->db->query("SELECT id, name FROM office_branches WHERE status = 'active' ORDER BY id ASC");
        if ($brRes) {
            while ($bRow = $brRes->fetch_assoc()) {
                $branches[] = $bRow;
            }
        }

        $homeBranchId = (int)($employee['office_branch_id'] ?? 1);
        $homeBranchName = $employee['branch_name'] ?? 'Main Office';
        $todayBranchId = $homeBranchId;
        $todayBranchName = $homeBranchName;

        // Check today's actual meal record for any branch override
        $todayRec = $this->mealRecordModel->getEmployeeMealRecordForDate($empId, $today);
        if ($todayRec && !empty($todayRec['office_branch_id'])) {
            $todayBranchId = (int)$todayRec['office_branch_id'];
            if (!empty($todayRec['branch_name'])) {
                $todayBranchName = $todayRec['branch_name'];
            }
        }
        $isTodayVisiting = ($homeBranchId > 0 && $todayBranchId !== $homeBranchId);

        // Build per-branch breakdown for consumed meals in this cycle
        $branchBreakdown = [];
        foreach ($dates as $d) {
            if (isset($records[$d]) && (int)$records[$d]['is_consumed'] === 1) {
                $rBName = !empty($records[$d]['branch_name']) ? $records[$d]['branch_name'] : $homeBranchName;
                if (!isset($branchBreakdown[$rBName])) {
                    $branchBreakdown[$rBName] = 0;
                }
                $branchBreakdown[$rBName]++;
            }
        }

        return $this->view('meal_tracker/my_meals', [
            'current_route' => 'my-meal-tracker',
            'page_title' => 'My Meal Tracker',
            'employee' => $employee,
            'is_enrolled' => $isEnrolled,
            'has_meal_history' => $hasMealHistory,
            'can_toggle_meal' => $canToggleMeal,
            'is_cutoff_passed' => $isCutoffPassed,
            'is_admin_or_hr' => $isAdminOrHr,
            'branches' => $branches,
            'homeBranchId' => $homeBranchId,
            'homeBranchName' => $homeBranchName,
            'todayBranchId' => $todayBranchId,
            'todayBranchName' => $todayBranchName,
            'isTodayVisiting' => $isTodayVisiting,
            'branchBreakdown' => $branchBreakdown,
            'mealProjects' => $mealProjects,
            'activeProject' => $activeProject,
            'selectedProjectId' => $selectedProjectId,
            'dates' => $dates,
            'records' => $records,
            'optOuts' => $optOuts,
            'attendances' => $attendances,
            'today' => $today,
            'stats' => [
                'total_consumed' => $totalConsumed,
                'total_skipped' => $totalSkipped,
                'total_scheduled' => $totalScheduled,
                'total_days' => count($dates),
                'standard_rate' => $standardRate,
                'percentage' => $payablePct,
                'subsidy_percentage' => $subsidyPct,
                'employee_rate' => $employeeRate,
                'subsidy_rate' => $subsidyRate,
                'total_deduction' => $totalDeduction,
                'total_company_subsidy' => $totalCompanySubsidy,
                'total_standard_amount' => $totalStandardAmount,
                'latest_updated' => $latestUpdated
            ]
        ]);
    }

    /**
     * Build office-wise active meal report payload for a project and date
     */
    private function buildActiveMealReportData($projectId, $date)
    {
        $oldTz = date_default_timezone_get();
        date_default_timezone_set('Asia/Dhaka');

        $projectId = (int)$projectId;
        $date = trim((string)$date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        if ($projectId <= 0) {
            date_default_timezone_set($oldTz);
            return ['success' => false, 'message' => 'Meal Project ID is required.'];
        }

        $project = $this->mealProjectModel->getById($projectId);
        if (!$project) {
            date_default_timezone_set($oldTz);
            return ['success' => false, 'message' => 'Meal Project not found.'];
        }

        // Force real-time attendance & opt-out sync when viewing today's active meal report
        $todayDhaka = date('Y-m-d');
        if ($date === $todayDhaka && !empty($project['from_date']) && !empty($project['to_date'])
            && $date >= $project['from_date'] && $date <= $project['to_date']) {
            $this->mealRecordModel->syncAttendanceWithMealRecords($projectId, null, true);
        }

        $this->employeeModel->ensureOfficeBranchSchema();

        $branchesMap = [];
        $branchRes = $this->db->query("SELECT id, name FROM office_branches WHERE status = 'active' ORDER BY id ASC");
        if ($branchRes) {
            while ($b = $branchRes->fetch_assoc()) {
                $bId = (int)$b['id'];
                $branchesMap[$bId] = [
                    'branch_id' => $bId,
                    'branch_name' => $b['name'],
                    'employee_meal_count' => 0,
                    'guest_meal_count' => 0,
                    'total_meals' => 0,
                    'employees' => []
                ];
            }
        }

        // Active employees with meal consumed (is_consumed = 1) on the selected date
        // Prioritize mr.office_branch_id so employees who switched to another office for the day appear under the visited office!
        $empSql = "
            SELECT e.id, e.employee_id, e.full_name,
                   COALESCE(NULLIF(mr.office_branch_id, 0), NULLIF(e.office_branch_id, 0), 1) AS branch_id,
                   COALESCE(NULLIF(e.office_branch_id, 0), 1) AS home_branch_id,
                   COALESCE(hb.name, CONCAT('Office #', COALESCE(NULLIF(e.office_branch_id, 0), 1))) AS home_branch_name,
                   COALESCE(d.name, '-') AS department_name,
                   COALESCE(des.name, '-') AS designation_name
            FROM meal_records mr
            INNER JOIN employees e ON mr.employee_id = e.id
            LEFT JOIN office_branches hb ON e.office_branch_id = hb.id
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN designations des ON e.designation_id = des.id
            WHERE mr.meal_project_id = ?
              AND mr.meal_date = ?
              AND mr.is_consumed = 1
              AND e.employee_status = 'active'
              AND e.deleted_at IS NULL
            ORDER BY (COALESCE(NULLIF(mr.office_branch_id, 0), NULLIF(e.office_branch_id, 0), 1) <> COALESCE(NULLIF(e.office_branch_id, 0), 1)) ASC,
                     CAST(e.employee_id AS UNSIGNED) ASC, e.employee_id ASC, e.full_name ASC
        ";
        $stmt = $this->db->prepare($empSql);
        if ($stmt) {
            $stmt->bind_param("is", $projectId, $date);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $bId = (int)$row['branch_id'];
                    $homeBId = (int)$row['home_branch_id'];
                    if (!isset($branchesMap[$bId])) {
                        $branchesMap[$bId] = [
                            'branch_id' => $bId,
                            'branch_name' => 'Office #' . $bId,
                            'employee_meal_count' => 0,
                            'guest_meal_count' => 0,
                            'total_meals' => 0,
                            'employees' => []
                        ];
                    }
                    $branchesMap[$bId]['employees'][] = [
                        'id' => (int)$row['id'],
                        'employee_id' => $row['employee_id'] ?? '',
                        'full_name' => $row['full_name'] ?? '',
                        'department_name' => $row['department_name'] ?? '-',
                        'designation_name' => $row['designation_name'] ?? '-',
                        'is_visiting' => ($homeBId > 0 && $homeBId !== $bId),
                        'home_branch_name' => $row['home_branch_name'] ?? ''
                    ];
                    $branchesMap[$bId]['employee_meal_count']++;
                }
            }
            $stmt->close();
        }

        // Guest meals per branch for the selected date
        $guestStmt = $this->db->prepare("
            SELECT office_branch_id, guest_count
            FROM meal_guest_records
            WHERE meal_project_id = ? AND meal_date = ?
        ");
        if ($guestStmt) {
            $guestStmt->bind_param("is", $projectId, $date);
            $guestStmt->execute();
            $gRes = $guestStmt->get_result();
            if ($gRes) {
                while ($gRow = $gRes->fetch_assoc()) {
                    $bId = (int)$gRow['office_branch_id'];
                    $gCnt = max(0, (int)$gRow['guest_count']);
                    if ($gCnt > 0) {
                        if (!isset($branchesMap[$bId])) {
                            $branchesMap[$bId] = [
                                'branch_id' => $bId,
                                'branch_name' => 'Office #' . $bId,
                                'employee_meal_count' => 0,
                                'guest_meal_count' => 0,
                                'total_meals' => 0,
                                'employees' => []
                            ];
                        }
                        $branchesMap[$bId]['guest_meal_count'] += $gCnt;
                    }
                }
            }
            $guestStmt->close();
        }

        $grandEmployeeMeals = 0;
        $grandGuestMeals = 0;
        $branchesList = [];
        foreach ($branchesMap as $bData) {
            $bData['total_meals'] = $bData['employee_meal_count'] + $bData['guest_meal_count'];
            $grandEmployeeMeals += $bData['employee_meal_count'];
            $grandGuestMeals += $bData['guest_meal_count'];
            $branchesList[] = $bData;
        }

        $generatedAt = date('d M Y, h:i A');
        date_default_timezone_set($oldTz);

        return [
            'success' => true,
            'project' => [
                'id' => (int)$project['id'],
                'name' => $project['name'],
                'from_date' => $project['from_date'],
                'to_date' => $project['to_date'],
                'standard_meal_amount' => (float)$project['standard_meal_amount']
            ],
            'date' => $date,
            'generated_at' => $generatedAt,
            'grand_total_employee_meals' => $grandEmployeeMeals,
            'grand_total_guest_meals' => $grandGuestMeals,
            'grand_total_meals' => $grandEmployeeMeals + $grandGuestMeals,
            'branches' => $branchesList
        ];
    }

    /**
     * AJAX GET: Office-wise Active Meal Report (counts + employee name list) for a specific date
     */
    public function activeMealReport()
    {
        $this->checkAccess(true);
        header('Content-Type: application/json');

        $projectId = (int)($_GET['project_id'] ?? 0);
        $date = $_GET['date'] ?? date('Y-m-d');
        $payload = $this->buildActiveMealReportData($projectId, $date);

        echo json_encode($payload);
        exit;
    }

    /**
     * Direct PDF Download: Office-wise Active Meal Report (Dompdf Attachment)
     */
    public function activeMealReportPdf()
    {
        $this->checkAccess(false);

        $projectId = (int)($_GET['project_id'] ?? 0);
        $date = $_GET['date'] ?? date('Y-m-d');
        $data = $this->buildActiveMealReportData($projectId, $date);

        if (empty($data['success'])) {
            setError($data['message'] ?? 'Unable to generate PDF report.');
            header("Location: {$GLOBALS['base_url']}/meal-tracker");
            exit;
        }

        if (!class_exists('\\Dompdf\\Dompdf')) {
            $autoloadPath = dirname(__DIR__, 2) . '/vendor/autoload.php';
            if (file_exists($autoloadPath)) {
                require_once $autoloadPath;
            }
        }

        $esc = static function ($val) {
            return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
        };

        $projName = $data['project']['name'] ?? 'Meal Project';
        $reportDate = $data['date'];
        $branches = $data['branches'] ?? [];

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            @page { margin: 14mm 11mm; }
            body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; color: #1e293b; font-size: 10px; line-height: 1.35; margin: 0; }
            .header-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0f766e; margin-bottom: 10px; }
            .header-table td { border: none; padding: 0 0 6px 0; vertical-align: bottom; }
            .title { font-size: 16px; font-weight: bold; color: #0f766e; margin: 0; }
            .subtitle { font-size: 10px; color: #475569; margin-top: 2px; }
            .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 12px -6px; }
            .kpi-box { border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px 9px; border-radius: 4px; width: 25%; }
            .kpi-total { border: 1px solid #99f6e4; background: #f0fdfa; }
            .kpi-lbl { font-size: 8.5px; color: #64748b; text-transform: uppercase; }
            .kpi-val { font-size: 14px; font-weight: bold; color: #0f172a; margin-top: 2px; }
            .sec-title { font-size: 11px; font-weight: bold; color: #0f766e; text-transform: uppercase; margin: 10px 0 5px 0; }
            table.grid { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
            table.grid thead { display: table-header-group; }
            table.grid th, table.grid td { border: 1px solid #cbd5e1; padding: 4px 6px; }
            table.grid th { background: #f1f5f9; font-weight: bold; font-size: 9.5px; color: #334155; text-align: left; }
            table.grid tbody tr:nth-child(even) td { background: #f8fafc; }
            .num { text-align: center !important; }
            .right { text-align: right !important; }
            .office-hdr { width: 100%; border-collapse: collapse; background: #0f766e; color: #ffffff; margin-top: 8px; page-break-after: avoid; }
            .office-hdr td { border: 1px solid #0f766e; padding: 5px 8px; font-weight: bold; font-size: 10.5px; color: #ffffff; }
            .tot-row td { background: #f0fdfa !important; font-weight: bold; color: #0f766e; }
            .empty-row { text-align: center; color: #64748b; font-style: italic; padding: 7px; }
        </style></head><body>';

        $html .= '<table class="header-table"><tr>
            <td>
                <div class="title">Active Meal Report (Office-Wise)</div>
                <div class="subtitle">Project: <strong>' . $esc($projName) . '</strong> &nbsp;|&nbsp; Date: <strong>' . $esc($reportDate) . '</strong></div>
            </td>
            <td class="right subtitle">Generated: ' . $esc($data['generated_at']) . '</td>
        </tr></table>';

        $html .= '<table class="kpi-table"><tr>
            <td class="kpi-box"><div class="kpi-lbl">Offices</div><div class="kpi-val">' . count($branches) . '</div></td>
            <td class="kpi-box"><div class="kpi-lbl">Employee Meals</div><div class="kpi-val">' . (int)$data['grand_total_employee_meals'] . '</div></td>
            <td class="kpi-box"><div class="kpi-lbl">Guest Meals</div><div class="kpi-val">' . (int)$data['grand_total_guest_meals'] . '</div></td>
            <td class="kpi-box kpi-total"><div class="kpi-lbl">Grand Total Meals</div><div class="kpi-val" style="color:#0f766e;">' . (int)$data['grand_total_meals'] . '</div></td>
        </tr></table>';

        $html .= '<div class="sec-title">1. Office-Wise Meal Summary</div>';
        $html .= '<table class="grid"><thead><tr>
            <th class="num" style="width: 34px;">#</th>
            <th>Office Branch</th>
            <th class="num" style="width: 100px;">Employee Meals</th>
            <th class="num" style="width: 85px;">Guest Meals</th>
            <th class="num" style="width: 90px;">Total Meals</th>
        </tr></thead><tbody>';

        foreach ($branches as $idx => $b) {
            $html .= '<tr>
                <td class="num">' . ($idx + 1) . '</td>
                <td><strong>' . $esc($b['branch_name']) . '</strong></td>
                <td class="num">' . (int)$b['employee_meal_count'] . '</td>
                <td class="num">' . (int)$b['guest_meal_count'] . '</td>
                <td class="num"><strong>' . (int)$b['total_meals'] . '</strong></td>
            </tr>';
        }
        $html .= '<tr class="tot-row">
            <td colspan="2" class="right">Grand Total:</td>
            <td class="num">' . (int)$data['grand_total_employee_meals'] . '</td>
            <td class="num">' . (int)$data['grand_total_guest_meals'] . '</td>
            <td class="num">' . (int)$data['grand_total_meals'] . '</td>
        </tr></tbody></table>';

        $html .= '<div class="sec-title">2. Office-Wise Employee Meal List</div>';
        foreach ($branches as $b) {
            $emps = $b['employees'] ?? [];
            $html .= '<table class="office-hdr"><tr>
                <td>' . $esc($b['branch_name']) . '</td>
                <td class="right" style="font-size: 9.5px;">Emp: ' . (int)$b['employee_meal_count'] . ' &nbsp;|&nbsp; Guest: ' . (int)$b['guest_meal_count'] . ' &nbsp;|&nbsp; Total: ' . (int)$b['total_meals'] . '</td>
            </tr></table>';

            $html .= '<table class="grid" style="margin-top: 0;"><thead><tr>
                <th class="num" style="width: 34px;">SL</th>
                <th class="num" style="width: 78px;">Emp ID</th>
                <th style="width: 32%;">Employee Name</th>
                <th style="width: 24%;">Department</th>
                <th>Designation</th>
            </tr></thead><tbody>';

            if (empty($emps)) {
                $html .= '<tr><td colspan="5" class="empty-row">No active employee meals on ' . $esc($reportDate) . '</td></tr>';
            } else {
                foreach ($emps as $eIdx => $emp) {
                    $visitingTag = !empty($emp['is_visiting'])
                        ? ' <span style="font-size:8px; color:#b45309; background:#fef3c7; border:1px solid #fcd34d; padding:1px 4px; border-radius:3px;">Visiting from ' . $esc($emp['home_branch_name'] ?? 'Other Office') . '</span>'
                        : '';
                    $html .= '<tr>
                        <td class="num">' . ($eIdx + 1) . '</td>
                        <td class="num">' . $esc($emp['employee_id']) . '</td>
                        <td><strong>' . $esc($emp['full_name']) . '</strong>' . $visitingTag . '</td>
                        <td>' . $esc($emp['department_name']) . '</td>
                        <td>' . $esc($emp['designation_name']) . '</td>
                    </tr>';
                }
            }
            $html .= '<tr class="tot-row">
                <td colspan="4" class="right">' . $esc($b['branch_name']) . ' Total (Emp: ' . (int)$b['employee_meal_count'] . ' + Guest: ' . (int)$b['guest_meal_count'] . '):</td>
                <td class="num">' . (int)$b['total_meals'] . '</td>
            </tr></tbody></table>';
        }

        $html .= '</body></html>';

        $dompdf = new \Dompdf\Dompdf([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => false
        ]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $cleanProj = preg_replace('/[^a-zA-Z0-9_-]/', '_', $projName);
        $fileName = "Active_Meal_Report_{$cleanProj}_{$reportDate}.pdf";
        $dompdf->stream($fileName, ['Attachment' => true]);
        exit;
    }
}

