<?php

class PayrollController extends Controller
{
    protected $db;
    protected $employeeModel;
    protected $payslipItemModel;
    protected $paymentModel;
    protected $bankModel;
    private static $payrollSchemaChecked = false;
    private bool $hrmV2Mode = false;

    public function __construct($db)
    {
        $this->db = $db;
        $this->employeeModel = new Employee($this->db);
        $this->payslipItemModel = new PayslipItem($this->db);
        $this->paymentModel = new Payslip($this->db);
        $this->bankModel = new CompanyBankAccount($this->db);
        $this->ensurePayrollSchema();
    }

    public function ensurePayrollSchema()
    {
        if (self::$payrollSchemaChecked || !$this->db) {
            return;
        }
        self::$payrollSchemaChecked = true;

        try {
            // Ensure employee office branch, service dates & meal columns exist directly on employees
            if ($this->employeeModel && method_exists($this->employeeModel, 'ensureOfficeBranchSchema')) {
                $this->employeeModel->ensureOfficeBranchSchema();
            }
            $empColMap = [];
            $empColRes = $this->db->query("SHOW COLUMNS FROM `employees`");
            if ($empColRes) {
                while ($ecr = $empColRes->fetch_assoc()) {
                    $empColMap[$ecr['Field']] = true;
                }
            }
            if (!empty($empColMap)) {
                $reqEmpPayrollCols = [
                    'joining_date'        => "DATE NULL DEFAULT NULL",
                    'resign_date'         => "DATE NULL DEFAULT NULL",
                    'deleted_at'          => "DATETIME NULL DEFAULT NULL",
                    'employee_status'     => "VARCHAR(50) NULL DEFAULT 'active'",
                    'per_meal_amount'     => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
                    'is_meal_deduction'   => "TINYINT(1) NOT NULL DEFAULT 1",
                    'per_meal_percentage' => "DECIMAL(5,2) NOT NULL DEFAULT 100.00",
                    'office_branch_id'    => "INT NULL DEFAULT 2",
                ];
                foreach ($reqEmpPayrollCols as $ecName => $ecDef) {
                    if (!isset($empColMap[$ecName])) {
                        $this->db->query("ALTER TABLE `employees` ADD COLUMN `{$ecName}` {$ecDef}");
                    }
                }
            }

            // Ensure Meal Tracker tables (meal_projects, meal_records, etc.) exist
            if (!class_exists('MealRecord')) {
                $mealRecordFile = __DIR__ . '/../models/MealRecord.php';
                if (file_exists($mealRecordFile)) {
                    require_once $mealRecordFile;
                }
            }
            if (class_exists('MealRecord')) {
                new MealRecord($this->db);
            }

            // Ensure payroll_projects table and columns exist
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `payroll_projects` (
                  `id` int NOT NULL AUTO_INCREMENT,
                  `name` varchar(255) NOT NULL,
                  `date` varchar(50) NOT NULL,
                  `is_custom_date` tinyint(1) DEFAULT '0',
                  `start_date` date DEFAULT NULL,
                  `end_date` date DEFAULT NULL,
                  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
            $ppCols = [];
            $ppRes = $this->db->query("SHOW COLUMNS FROM `payroll_projects`");
            if ($ppRes) {
                while ($r = $ppRes->fetch_assoc()) {
                    $ppCols[$r['Field']] = true;
                }
            }
            if (!empty($ppCols)) {
                $reqPpCols = [
                    'date'           => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'is_custom_date' => "TINYINT(1) DEFAULT 0",
                    'start_date'     => "DATE DEFAULT NULL",
                    'end_date'       => "DATE DEFAULT NULL",
                ];
                foreach ($reqPpCols as $cName => $cDef) {
                    if (!isset($ppCols[$cName])) {
                        $this->db->query("ALTER TABLE `payroll_projects` ADD COLUMN `{$cName}` {$cDef}");
                    }
                }
            }

            // Ensure attendance_monthly_update table and columns exist
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `attendance_monthly_update` (
                  `id` int NOT NULL AUTO_INCREMENT,
                  `employee_id` int NOT NULL,
                  `payroll_project_id` int NOT NULL,
                  `working_days` int DEFAULT '0',
                  `present` int DEFAULT '0',
                  `absent` int DEFAULT '0',
                  `leave_days` int DEFAULT '0',
                  `dayoff` int DEFAULT '0',
                  `late` int DEFAULT '0',
                  `approved_lates` int DEFAULT '0',
                  `final_late` int DEFAULT '0',
                  `deduction` decimal(10,2) DEFAULT '0.00',
                  `late_unpaid_absent_days` decimal(10,2) DEFAULT '0.00',
                  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                  `update_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uk_employee_project` (`employee_id`,`payroll_project_id`),
                  KEY `fk_att_monthly_proj` (`payroll_project_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
            $amuCols = [];
            $amuRes = $this->db->query("SHOW COLUMNS FROM `attendance_monthly_update`");
            if ($amuRes) {
                while ($r = $amuRes->fetch_assoc()) {
                    $amuCols[$r['Field']] = true;
                }
            }
            if (!empty($amuCols)) {
                $reqAmuCols = [
                    'payroll_project_id'      => "INT NOT NULL DEFAULT 0",
                    'working_days'            => "INT DEFAULT 0",
                    'present'                 => "INT DEFAULT 0",
                    'absent'                  => "INT DEFAULT 0",
                    'leave_days'              => "INT DEFAULT 0",
                    'dayoff'                  => "INT DEFAULT 0",
                    'late'                    => "INT DEFAULT 0",
                    'approved_lates'          => "INT DEFAULT 0",
                    'final_late'              => "INT DEFAULT 0",
                    'deduction'               => "DECIMAL(10,2) DEFAULT 0.00",
                    'late_unpaid_absent_days' => "DECIMAL(10,2) DEFAULT 0.00",
                    'update_at'               => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
                ];
                foreach ($reqAmuCols as $cName => $cDef) {
                    if (!isset($amuCols[$cName])) {
                        $this->db->query("ALTER TABLE `attendance_monthly_update` ADD COLUMN `{$cName}` {$cDef}");
                    }
                }
            }

            // Ensure all required columns exist on payslips table
            $existingCols = [];
            $statusType = '';
            $colRes = $this->db->query("SHOW COLUMNS FROM `payslips`");
            if ($colRes) {
                while ($cRow = $colRes->fetch_assoc()) {
                    $existingCols[$cRow['Field']] = true;
                    if ($cRow['Field'] === 'status') {
                        $statusType = strtolower((string)($cRow['Type'] ?? ''));
                    }
                }
            }
            if (!empty($existingCols)) {
                if ($statusType !== '' && strpos($statusType, 'enum') !== false && (strpos($statusType, 'draft') === false || strpos($statusType, 'on_hold') === false)) {
                    $this->db->query("ALTER TABLE `payslips` MODIFY COLUMN `status` ENUM('pending','approved','paid','reject','unpaid','draft','on_hold') NOT NULL DEFAULT 'pending'");
                }
                $requiredPayslipCols = [
                    'payroll_project_id'      => 'INT NULL DEFAULT NULL',
                    'designation_id'          => 'INT UNSIGNED NULL DEFAULT NULL',
                    'payslip_month'           => 'DATE NULL DEFAULT NULL',
                    'total_earning'           => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'total_deduction'         => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'net_salary'              => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'company_bank_id'         => 'INT NULL DEFAULT NULL',
                    'status'                  => "VARCHAR(50) NOT NULL DEFAULT 'pending'",
                    'payment_method'          => "VARCHAR(50) NOT NULL DEFAULT 'bank'",
                    'attendance_remarks'      => 'TEXT NULL DEFAULT NULL',
                    'salary_hold'             => 'VARCHAR(50) NULL DEFAULT NULL',
                    'upload_by'               => "VARCHAR(50) NOT NULL DEFAULT 'manual'",
                    'created_by'              => 'INT NULL DEFAULT NULL',
                    'created_at'              => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'updated_at'              => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                    'payment_status'          => "VARCHAR(50) NULL DEFAULT 'unpaid'",
                    'hr_status'               => "VARCHAR(50) NULL DEFAULT 'pending'",
                    'mgmt_status'             => "VARCHAR(50) NULL DEFAULT 'pending'",
                    'approved_by'             => 'INT NULL DEFAULT NULL',
                    'approved_at'             => 'DATETIME NULL DEFAULT NULL',
                    'accounts_head_status'    => "VARCHAR(20) NULL DEFAULT 'pending'",
                    'accounts_head_by'        => 'INT NULL DEFAULT NULL',
                    'accounts_head_at'        => 'DATETIME NULL DEFAULT NULL',
                    'accounts_head_note'      => 'TEXT NULL DEFAULT NULL',
                    'bank_account_id'         => 'INT NULL DEFAULT NULL',
                    'disbursed_by'            => 'INT NULL DEFAULT NULL',
                    'disbursed_at'            => 'DATETIME NULL DEFAULT NULL',
                    'journal_voucher_id'      => 'INT NULL DEFAULT NULL',
                    'bank_amount'             => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'cash_amount'             => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'late_unpaid_absent_days' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                    'remarks'                 => 'VARCHAR(255) NULL DEFAULT NULL',
                    'email_sent_at'           => 'DATETIME NULL DEFAULT NULL',
                    'email_sent_by'           => 'INT NULL DEFAULT NULL',
                    'is_excluded'             => 'TINYINT(1) NOT NULL DEFAULT 0',
                    'recreation_allowance'    => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'conveyance_allowance'    => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'medical_allowance'       => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'house_rent_allowance'    => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'special_allowance'       => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'advance_salary'          => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'meal_count'              => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                    'subsidized_lunch'        => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'unpaid_absent_amount'    => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'arrears_deduction'       => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'others_deduction'        => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'punctuality_bonus'       => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'overtime'                => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'arrears_earning'         => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'duty_allowance'          => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'tax'                     => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
                    'effective_days'          => 'DECIMAL(10,2) NULL DEFAULT NULL',
                    'cycle_days'              => 'INT NULL DEFAULT NULL',
                ];
                foreach ($requiredPayslipCols as $colName => $colDef) {
                    if (!isset($existingCols[$colName])) {
                        $this->db->query("ALTER TABLE `payslips` ADD COLUMN `{$colName}` {$colDef}");
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("PayrollController::ensurePayrollSchema error: " . $e->getMessage());
        }
    }

    /**
     * Standard 26th-of-previous-month to 25th-of-selected-month payroll cycle range.
     */
    public function getPayrollCycleDates(int $year, int $month): array
    {
        if ($year < 2000) {
            $year = (int) date('Y');
        }
        if ($month < 1 || $month > 12) {
            $month = (int) date('m');
        }
        $prevMonth = $month - 1;
        $prevYear  = $year;
        if ($prevMonth <= 0) {
            $prevMonth = 12;
            $prevYear  = $year - 1;
        }
        $start = sprintf('%04d-%02d-26', $prevYear, $prevMonth);
        $end   = sprintf('%04d-%02d-25', $year, $month);
        $days  = max(1, (int) (new \DateTime($start))->diff(new \DateTime($end))->days + 1);

        return [
            'start' => $start,
            'end'   => $end,
            'days'  => $days,
        ];
    }

    /**
     * Resolve canonical start_date, end_date, and total cycle days for a payroll_projects record.
     */
    public function resolveProjectCycleRange(array $proj): array
    {
        $rawStart = trim((string) ($proj['start_date'] ?? ''));
        $rawEnd   = trim((string) ($proj['end_date'] ?? ''));
        $validCustom = !empty($proj['is_custom_date'])
            && $rawStart !== '' && $rawStart !== '0000-00-00' && preg_match('/^\d{4}-\d{2}-\d{2}/', $rawStart)
            && $rawEnd !== '' && $rawEnd !== '0000-00-00' && preg_match('/^\d{4}-\d{2}-\d{2}/', $rawEnd);

        if ($validCustom) {
            $start = substr($rawStart, 0, 10);
            $end   = substr($rawEnd, 0, 10);
            $d1    = new \DateTime($start);
            $d2    = new \DateTime($end);
            if ($d1 > $d2) {
                [$d1, $d2, $start, $end] = [$d2, $d1, $end, $start];
            }
            $days = max(1, (int) $d1->diff($d2)->days + 1);
            return [
                'start'       => $start,
                'end'         => $end,
                'days'        => $days,
                'is_custom'   => true,
                'filter_type' => 'custom',
                'year'        => (int) substr($end, 0, 4),
                'month'       => substr($end, 5, 2),
            ];
        }

        $dateVal = trim((string) ($proj['date'] ?? ''));
        $parts   = explode('-', $dateVal);
        $year    = (isset($parts[0]) && (int) $parts[0] >= 2000) ? (int) $parts[0] : (int) date('Y');
        $month   = (isset($parts[1]) && (int) $parts[1] >= 1 && (int) $parts[1] <= 12) ? (int) $parts[1] : (int) date('m');
        $cycle   = $this->getPayrollCycleDates($year, $month);

        return [
            'start'       => $cycle['start'],
            'end'         => $cycle['end'],
            'days'        => $cycle['days'],
            'is_custom'   => false,
            'filter_type' => 'monthly',
            'year'        => $year,
            'month'       => sprintf('%02d', $month),
        ];
    }

    /**
     * Calculate active service days within [cycleStart, cycleEnd] (inclusive of joining_date and resign_date).
     */
    public function computeServiceDays(string $cycleStart, string $cycleEnd, ?string $joiningDate, ?string $resignDate): int
    {
        $cStart = new \DateTime(substr(trim($cycleStart), 0, 10));
        $cEnd   = new \DateTime(substr(trim($cycleEnd), 0, 10));
        if ($cStart > $cEnd) {
            return 0;
        }
        $cycleTotalDays = max(1, (int) $cStart->diff($cEnd)->days + 1);

        $jStr = trim((string) ($joiningDate ?? ''));
        $rStr = trim((string) ($resignDate ?? ''));

        $effStart = $cStart;
        if ($jStr !== '' && $jStr !== '0000-00-00' && preg_match('/^\d{4}-\d{2}-\d{2}/', $jStr)) {
            $jDt = new \DateTime(substr($jStr, 0, 10));
            if ($jDt > $effStart) {
                $effStart = $jDt;
            }
        }

        $effEnd = $cEnd;
        if ($rStr !== '' && $rStr !== '0000-00-00' && preg_match('/^\d{4}-\d{2}-\d{2}/', $rStr)) {
            $rDt = new \DateTime(substr($rStr, 0, 10));
            if ($rDt < $effEnd) {
                $effEnd = $rDt;
            }
        }

        if ($effStart > $effEnd) {
            return 0;
        }

        $days = (int) $effStart->diff($effEnd)->days + 1;
        return min($cycleTotalDays, max(0, $days));
    }

    public function index()
    {
        // Current month/year
        $currentYear = date('Y');
        $currentMonth = date('m');

        // GET param use, fallback to current month/year
        $selectedYear = isset($_GET['year']) && $_GET['year'] !== '' ? $_GET['year'] : $currentYear;
        $selectedMonth = isset($_GET['month']) && $_GET['month'] !== '' ? $_GET['month'] : $currentMonth;
        $selectedStatus = isset($_GET['status']) ? $_GET['status'] : '';
        $selectedProjectId = isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int) $_GET['project_id'] : null;

        // Fetch payroll projects
        $projectRes = $this->db->query('SELECT * FROM payroll_projects ORDER BY id DESC');
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        // If project selected, auto-sync year and month if not explicitly overridden
        if ($selectedProjectId) {
            $projQuery = $this->db->query('SELECT * FROM payroll_projects WHERE id = ' . $selectedProjectId);
            if ($projQuery && $projData = $projQuery->fetch_assoc()) {
                if (empty($_GET['year']) || empty($_GET['month'])) {
                    if (!empty($projData['is_custom_date']) && (!empty($projData['end_date']) || !empty($projData['start_date']))) {
                        $refProjDate = (!empty($projData['end_date']) && $projData['end_date'] !== '0000-00-00')
                            ? $projData['end_date']
                            : $projData['start_date'];
                        $selectedYear = date('Y', strtotime($refProjDate));
                        $selectedMonth = date('m', strtotime($refProjDate));
                    } elseif (!empty($projData['date'])) {
                        $parts = explode('-', $projData['date']);
                        if (count($parts) >= 2) {
                            $selectedYear = $parts[0];
                            $selectedMonth = $parts[1];
                        }
                    }
                }
            }
        }

        // Fetch payslips with status and project filter
        $payslips = $this->paymentModel->getAllWithEmployeeFiltered($selectedYear, $selectedMonth, $selectedStatus, $selectedProjectId);

        $totalEmployees = $this->employeeModel->getTotalCount();
        $paidCount = $this->paymentModel->getPaidCount($selectedYear, $selectedMonth, $selectedProjectId);
        $paidSalarySum = $this->paymentModel->getPaidSalarySum($selectedYear, $selectedMonth, $selectedProjectId);
        $unpaidSalarySum = $this->paymentModel->getUnpaidSalarySum($selectedYear, $selectedMonth, $selectedProjectId);

        if ($selectedProjectId) {
            $pendingCount = $this->paymentModel->getPendingCount($selectedYear, $selectedMonth, $selectedProjectId);
        } else {
            $pendingCount = $totalEmployees - $paidCount;
        }

        $companyBanks = $this->bankModel->getAll();

        // Fetch all local employee IDs, names, departments, and designations for Tipsoi matching
        $localQuery = $this->db->query('
            SELECT e.employee_id, e.full_name, dept.name AS department_name, desg.name AS designation_name 
            FROM employees AS e
            LEFT JOIN departments AS dept ON e.department_id = dept.id
            LEFT JOIN designations AS desg ON e.designation_id = desg.id
        ');
        $allLocalEmployees = [];
        if ($localQuery) {
            while ($row = $localQuery->fetch_assoc()) {
                $allLocalEmployees[] = [
                    'employee_id' => trim($row['employee_id'] ?? ''),
                    'full_name' => trim($row['full_name'] ?? ''),
                    'department_name' => trim($row['department_name'] ?? 'N/A'),
                    'designation_name' => trim($row['designation_name'] ?? 'N/A')
                ];
            }
        }

        // Fetch draft salary certificates (only shown when All Projects is selected / no specific project)
        $draftPayslips = [];
        if (empty($selectedProjectId)) {
            $draftPayslips = $this->paymentModel->getDraftSalaryCertificates($selectedYear, $selectedMonth);
        }

        $this->view('payrolls/payslips/payslip-lists', [
            'current_route' => 'payslip-lists',
            'page_title' => 'Payroll Lists',
            'payslips' => $payslips,
            'draftPayslips' => $draftPayslips,
            'totalEmployees' => $totalEmployees,
            'paidCount' => $paidCount,
            'pendingCount' => $pendingCount,
            'paidSalarySum' => $paidSalarySum,
            'unpaidSalarySum' => $unpaidSalarySum,
            'companyBanks' => $companyBanks,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'selectedStatus' => $selectedStatus,
            'payroll_projects' => $payroll_projects,
            'selectedProjectId' => $selectedProjectId,
            'allLocalEmployees' => $allLocalEmployees,
        ]);
    }

    public function create()
    {
        $selectedYear = isset($_GET['year']) && $_GET['year'] !== '' ? (int) $_GET['year'] : (int) date('Y');
        $selectedMonth = isset($_GET['month']) && $_GET['month'] !== '' ? (int) $_GET['month'] : (int) date('m');
        $defaultPaydate = sprintf('%04d-%02d-01', $selectedYear, $selectedMonth);

        $employees = $this->employeeModel->getAllWithDesignation();
        $items = $this->payslipItemModel->getAll();

        $salaryItemsByEmployee = [];
        $salaryItemsQuery = $this->db->query('SELECT employee_id, payslip_item_id, amount FROM employee_salary_items');
        if ($salaryItemsQuery) {
            while ($salaryItem = $salaryItemsQuery->fetch_assoc()) {
                $salaryItemsByEmployee[(int) $salaryItem['employee_id']][(int) $salaryItem['payslip_item_id']] = (float) $salaryItem['amount'];
            }
        }

        foreach ($employees as &$employee) {
            $employee['salary_items'] = $salaryItemsByEmployee[(int) $employee['id']] ?? [];
        }
        unset($employee);

        if (!class_exists('AdvanceSalary')) {
            require_once __DIR__ . '/../models/AdvanceSalary.php';
        }
        $advanceSalaryModel = new AdvanceSalary($this->db);
        $currentMonthStr = sprintf('%04d-%02d', $selectedYear, $selectedMonth);
        foreach ($employees as &$emp) {
            $emp['advance_salary'] = $advanceSalaryModel->getMonthlyDeductionAmount($emp['id'], $currentMonthStr);
        }
        unset($emp);

        $this->view('payrolls/payslips/create-payslip', [
            'current_route' => 'create-payslip',
            'page_title' => 'Create Payslip',
            'employees' => $employees,
            'items' => $items,
            'defaultPaydate' => $defaultPaydate,
            'hasExplicitDate' => (isset($_GET['year']) && $_GET['year'] !== '') || (isset($_GET['month']) && $_GET['month'] !== ''),
            'preselectedEmployeeId' => isset($_GET['employee_id']) ? (int) $_GET['employee_id'] : null,
            'coaList' => getCOAExpenseList($this->db)
        ]);
    }

    public function store()
    {
        if (empty($_POST['payslip_payload'])) {
            die('Invalid Payslip Data');
        }

        $payload = json_decode($_POST['payslip_payload'], true);

        $payslipModel = new Payslip($this->db);
        $detailsModel = new PayslipDetail($this->db);
        $approvalModel = new ApprovalRequest($this->db);

        $isDraft = (!empty($payload['is_draft']) && $payload['is_draft'] == 1) ||
            (!empty($_POST['is_draft']) && $_POST['is_draft'] == 1) ||
            (!empty($_POST['submit_action']) && $_POST['submit_action'] === 'draft');

        $status = 'pending';
        if (!empty($_POST['submit_action']) && $_POST['submit_action'] === 'on_hold') {
            $status = 'on_hold';
        } elseif ($isDraft) {
            $status = 'draft';
        }

        $paydate = !empty($payload['paydate']) ? $payload['paydate'] : (!empty($_POST['paydate']) ? $_POST['paydate'] : date('Y-m-d'));
        $payslipMonth = date('Y-m-01', strtotime($paydate));

        $payslipId = $payslipModel->create([
            'employee_id' => $payload['employee_id'],
            'payroll_project_id' => null,  // Standalone salary certificate / manual payslip - independent of projects
            'designation_id' => $payload['designation_id'],
            'payslip_month' => $payslipMonth,
            'total_earning' => $payload['total_earning'],
            'total_deduction' => $payload['total_deduction'],
            'net_salary' => $payload['net_salary'],
            'status' => $status,
            'upload_by' => 'manual',
            'created_by' => $_SESSION['user']['id'],
            'account_id' => !empty($_POST['account_id']) ? (int) $_POST['account_id'] : null,
        ]);

        foreach ($payload['earnings'] as $itemId => $amount) {
            if ($amount > 0) {
                $detailsModel->create($payslipId, $itemId, $amount);
            }
        }

        foreach ($payload['deductions'] as $itemId => $amount) {
            if ($amount > 0) {
                $detailsModel->create($payslipId, $itemId, $amount);

                // Track Advance Salary deduction
                $stmtItem = $this->db->prepare('SELECT name FROM payslip_items WHERE id = ?');
                $stmtItem->bind_param('i', $itemId);
                $stmtItem->execute();
                $itemRow = $stmtItem->get_result()->fetch_assoc();
                $stmtItem->close();

                if ($itemRow && strtolower(trim($itemRow['name'])) === 'advance salary') {
                    if (!class_exists('AdvanceSalary')) {
                        require_once __DIR__ . '/../models/AdvanceSalary.php';
                    }
                    $advanceSalaryModel = new AdvanceSalary($this->db);
                    $advanceRequests = $advanceSalaryModel->getPaidAdvancesByEmployee($payload['employee_id']);
                    $remainingDeduction = (float) $amount;
                    foreach ($advanceRequests as $advReq) {
                        if ($remainingDeduction <= 0)
                            break;
                        $advAmount = (float) $advReq['amount'];
                        $paidBack = (float) ($advReq['paid_back_amount'] ?? 0);
                        $canDeduct = $advAmount - $paidBack;

                        if ($canDeduct > 0) {
                            $toDeduct = min($remainingDeduction, $canDeduct);
                            $advanceSalaryModel->addDeduction($advReq['id'], $toDeduct, $payslipId);
                            $remainingDeduction -= $toDeduct;
                        }
                    }
                }
            }
        }

        // CREATE APPROVAL REQUEST ONLY IF NOT DRAFT OR ON_HOLD
        if ($status !== 'draft' && $status !== 'on_hold') {
            $approvalModel->create([
                'department' => 'HR',
                'request_type' => 'salary',
                'title' => 'Salary Approval',
                'source_table' => 'payslips',
                'source_id' => $payslipId,
                'request_amount' => $payload['net_salary'],
                'requested_by' => $_SESSION['user']['id'],
                'approve_role' => 'management',
                'meta_data' => json_encode([
                    'employee_id' => $payload['employee_id'],
                    'month' => date('d F Y')
                ])
            ]);
        }

        echo "<script>
        localStorage.removeItem('payslip_data');
        window.location.href = '{$GLOBALS['base_url']}/payslip-lists';
    </script>";
    }

    public function delete($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $payslipId = (int) $id;
        if ($payslipId) {
            $this->paymentModel->delete($payslipId);
            $_SESSION['success'] = 'Payslip deleted successfully.';
        }

        header('Location: ' . $GLOBALS['base_url'] . '/payslip-lists');
        exit;
    }

    public function updatePay()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $currRoleId = (int) ($_SESSION['user']['role_id'] ?? 0);
        $secRoleId  = (int) ($_SESSION['user']['secondary_role_id'] ?? 0);
        $roleNameLc = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        $canDisburse = in_array($currRoleId, [1, 3, 6, 30, 33, 34, 35, 36, 38], true)
            || in_array($secRoleId, [1, 3, 6, 30, 33, 34, 35, 36, 38], true)
            || strpos($roleNameLc, 'account') !== false
            || strpos($roleNameLc, 'management') !== false
            || strpos($roleNameLc, 'admin') !== false
            || (function_exists('hasPermission') && hasPermission('accounts manage'));
        if (!$canDisburse) {
            $_SESSION['error'] = 'Only Accounts or Management can disburse payroll payments.';
            header('Location: ' . $GLOBALS['base_url'] . '/payslip-lists');
            exit;
        }
        $payslipId = $_POST['payslip_id'] ?? null;
        $paymentMethod = $_POST['payment_method'] ?? null;
        $companyBankId = $_POST['company_bank_id'] ?? null;

        if (!$payslipId || !$paymentMethod) {
            $_SESSION['error'] = 'Payslip ID or payment method missing.';
            header('Location: ' . $GLOBALS['base_url'] . '/payslip-lists');
            exit;
        }

        $companyBankId = $companyBankId ?: null;  // nullable

        // Mandatory Management & Accounts Head Approval Guard
        if (!class_exists('ApprovalRequest')) {
            require_once __DIR__ . '/../models/ApprovalRequest.php';
        }
        $ahCheck = ApprovalRequest::getAccountsHeadApprovalInfo($this->db, 'payslips', (int) $payslipId);
        $pRow = $this->db->query('SELECT status, salary_hold FROM payslips WHERE id = ' . (int) $payslipId . ' LIMIT 1');
        $pData = $pRow ? $pRow->fetch_assoc() : null;
        if ($pData && strtolower(trim((string) ($pData['salary_hold'] ?? ''))) === 'hold') {
            $_SESSION['error'] = 'Payment cannot be disbursed because this employee is currently on Salary Hold.';
            header('Location: ' . $GLOBALS['base_url'] . '/payslip-lists');
            exit;
        }
        $pStatus = $pData ? strtolower($pData['status'] ?? 'pending') : 'pending';
        $isMgmtPending = empty($ahCheck['is_mgmt_approved']) && !in_array($pStatus, ['approved', 'paid'], true);
        $isAhPending = !empty($ahCheck['has_request']) && empty($ahCheck['is_accounts_head_approved']);

        if ($isMgmtPending || $isAhPending) {
            if ($isMgmtPending && $isAhPending) {
                $_SESSION['error'] = 'Payment cannot be disbursed. Both Management and Accounts Head approvals are pending.';
            } elseif ($isMgmtPending) {
                $_SESSION['error'] = 'Payment cannot be disbursed. Management approval is pending.';
            } else {
                $_SESSION['error'] = 'Payment cannot be disbursed. Accounts Head approval is pending.';
            }
            header('Location: ' . $GLOBALS['base_url'] . '/payslip-lists');
            exit;
        }

        $success = $this->paymentModel->payPayslip($payslipId, $paymentMethod, $companyBankId);

        if ($success) {
            $_SESSION['success'] = 'Payslip paid successfully.';
        } else {
            $_SESSION['error'] = 'Failed to update payslip. Please try again.';
        }

        header('Location: ' . $GLOBALS['base_url'] . '/payslip-lists');
        exit;
    }

    public function show($id)
    {
        $payslip = $this->paymentModel->getByIdWithItems($id);

        $this->view('payrolls/payslips/show-payslip', [
            'current_route' => 'show-payslip',
            'page_title' => 'Payslip Details',
            'payslip' => $payslip
        ], false);
    }

    public function dueEmployeePayslip()
    {
        header('Content-Type: application/json');

        $month = $_GET['month'] ?? null;
        if (!$month) {
            echo json_encode([]);
            exit;
        }

        $dueEmployees = $this->paymentModel->getDueEmployeePayslip($month);
        echo json_encode($dueEmployees);
        exit;
    }

    public function showImportForm()
    {
        $this->view('payrolls/payslips/import-payslips', [
            'current_route' => 'payslip-lists',
            'page_title' => 'Import Payslips'
        ]);
    }

    public function importCSV()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Please select a valid CSV file.';
            header('Location: ' . $GLOBALS['base_url'] . '/import-payslips');
            exit;
        }

        $file = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($file, 'r')) !== FALSE) {
            $header = fgetcsv($handle, 1000, ',');
            if (!$header) {
                $_SESSION['error'] = 'Empty CSV file.';
                header('Location: ' . $GLOBALS['base_url'] . '/import-payslips');
                exit;
            }

            // Clean header column names (trim and remove BOM)
            $header = array_map(function ($col) {
                return trim(preg_replace('/[\x00-\x1F\x7F\xA0]/u', '', $col));
            }, $header);

            // Required standard columns
            $required = ['employee_email', 'payslip_month', 'payment_method', 'company_bank_name', 'total_earning', 'total_deduction', 'net_salary'];

            // Validate headers
            foreach ($required as $req) {
                if (!in_array($req, $header)) {
                    $_SESSION['error'] = 'Missing required column in CSV: ' . $req;
                    header('Location: ' . $GLOBALS['base_url'] . '/import-payslips');
                    exit;
                }
            }

            // Find dynamic item columns
            $dynamicCols = [];
            foreach ($header as $idx => $colName) {
                if (!in_array($colName, $required)) {
                    if (preg_match('/^(.*?)\s*\((earning|deduction)\)$/i', $colName, $matches)) {
                        $itemName = trim($matches[1]);
                        $itemType = strtolower($matches[2]);
                        $dynamicCols[$idx] = [
                            'name' => $itemName,
                            'type' => $itemType
                        ];
                    } else {
                        $dynamicCols[$idx] = [
                            'name' => $colName,
                            'type' => 'earning'
                        ];
                    }
                }
            }

            // Begin DB Transaction
            $this->db->begin_transaction();

            $payslipModel = new Payslip($this->db);
            $detailsModel = new PayslipDetail($this->db);

            // Pre-process payslip items to get/create their ids
            $itemIds = [];
            foreach ($dynamicCols as $idx => $info) {
                $stmt = $this->db->prepare('SELECT id FROM payslip_items WHERE name = ? LIMIT 1');
                $stmt->bind_param('s', $info['name']);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($res) {
                    $itemIds[$idx] = $res['id'];
                } else {
                    $stmtCreate = $this->db->prepare('INSERT INTO payslip_items (name, type, created_by, created_at) VALUES (?, ?, ?, NOW())');
                    $createdBy = $_SESSION['user']['id'] ?? 1;
                    $stmtCreate->bind_param('ssi', $info['name'], $info['type'], $createdBy);
                    $stmtCreate->execute();
                    $itemIds[$idx] = $this->db->insert_id;
                    $stmtCreate->close();
                }
            }

            $rowNum = 1;
            $errors = [];

            while (($row = fgetcsv($handle, 1000, ',')) !== FALSE) {
                $rowNum++;

                if (empty(array_filter($row))) {
                    continue;
                }

                // Map row to header
                $data = [];
                foreach ($header as $i => $col) {
                    $val = isset($row[$i]) ? trim($row[$i]) : '';
                    // Clean value from hidden characters/BOM
                    $val = preg_replace('/[\x00-\x1F\x7F\xA0]/u', '', $val);
                    $data[$col] = $val;
                }

                $email = $data['employee_email'];
                $month = $data['payslip_month'];
                $paymentMethod = strtolower($data['payment_method']);
                $companyBankName = $data['company_bank_name'];
                $totalEarning = (float) $data['total_earning'];
                $totalDeduction = (float) $data['total_deduction'];
                $netSalary = (float) $data['net_salary'];

                // Parse and format payslip_month to YYYY-MM-01
                $monthCleaned = trim($month);
                if (preg_match('/^(\d{1,2})[-\/](\d{4})$/', $monthCleaned, $matches)) {
                    $monthCleaned = $matches[2] . '-' . str_pad($matches[1], 2, '0', STR_PAD_LEFT) . '-01';
                } else {
                    $monthCleaned = str_replace('/', '-', $monthCleaned);
                }

                $time = strtotime($monthCleaned);
                if ($time) {
                    $formattedMonth = date('Y-m-01', $time);
                } else {
                    $errors[] = "Row {$rowNum}: Invalid date format for payslip_month: '{$month}'. Please use YYYY-MM-DD (e.g. 2026-06-01).";
                    continue;
                }

                // 1. Match Employee by email in employees table
                $stmt = $this->db->prepare('SELECT id, designation_id FROM employees WHERE email = ? LIMIT 1');
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $emp = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$emp) {
                    $errors[] = "Row {$rowNum}: Employee not found with email '{$email}'.";
                    continue;
                }

                // 2. Match Bank if payment method is bank
                $companyBankId = null;
                if ($paymentMethod === 'bank') {
                    if (empty($companyBankName)) {
                        $errors[] = "Row {$rowNum}: Company bank name is required when payment method is 'bank'.";
                        continue;
                    }

                    $bankSearch = '%' . $companyBankName . '%';
                    $stmt = $this->db->prepare("SELECT id FROM company_bank_accounts WHERE bank_name LIKE ? AND status = 'active' LIMIT 1");
                    $stmt->bind_param('s', $bankSearch);
                    $stmt->execute();
                    $bank = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if (!$bank) {
                        $errors[] = "Row {$rowNum}: Active company bank account not found matching name '{$companyBankName}'.";
                        continue;
                    }
                    $companyBankId = $bank['id'];
                }

                if (!empty($errors)) {
                    continue;
                }

                // 3. Create Payslip (status 'paid')
                $payslipData = [
                    'employee_id' => $emp['id'],
                    'designation_id' => $emp['designation_id'],
                    'payslip_month' => $formattedMonth,
                    'total_earning' => $totalEarning,
                    'total_deduction' => $totalDeduction,
                    'net_salary' => $netSalary,
                    'status' => 'paid',
                    'payment_method' => $paymentMethod,
                    'company_bank_id' => $companyBankId,
                    'upload_by' => 'csv',
                    'created_by' => $_SESSION['user']['id'] ?? 1,
                ];

                try {
                    $payslipId = $payslipModel->create($payslipData);

                    // 4. Save payslip details
                    foreach ($dynamicCols as $idx => $info) {
                        $amount = isset($row[$idx]) ? (float) $row[$idx] : 0.0;
                        if ($amount > 0) {
                            $itemId = $itemIds[$idx];
                            $detailsModel->create($payslipId, $itemId, $amount);
                        }
                    }
                } catch (\Throwable $th) {
                    $errors[] = "Row {$rowNum}: Database insertion failed. Reason: " . $th->getMessage();
                }
            }

            fclose($handle);

            if (!empty($errors)) {
                $this->db->rollback();
                $_SESSION['error'] = implode('<br>', $errors);
                header('Location: ' . $GLOBALS['base_url'] . '/import-payslips');
                exit;
            } else {
                $this->db->commit();
                $_SESSION['success'] = 'All payslips imported and paid successfully!';
                header('Location: ' . $GLOBALS['base_url'] . '/payslip-lists');
                exit;
            }
        } else {
            $_SESSION['error'] = 'Failed to open CSV file.';
            header('Location: ' . $GLOBALS['base_url'] . '/import-payslips');
            exit;
        }
    }

    public function downloadSampleCSV()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=sample_payslips.csv');

        $output = fopen('php://output', 'w');

        // Load active payslip items to include them as headers
        $items = $this->payslipItemModel->getAll();

        $headers = [
            'employee_email',
            'payslip_month',
            'payment_method',
            'company_bank_name',
            'total_earning',
            'total_deduction',
            'net_salary'
        ];

        foreach ($items as $item) {
            $headers[] = $item['name'] . ' (' . $item['type'] . ')';
        }

        fputcsv($output, $headers);

        // Add a sample row
        $sampleRow = [
            'fahim@gmail.com',
            date('Y-m-01'),
            'bank',
            'City Bank',
            '25000.00',
            '1000.00',
            '24000.00'
        ];

        // Fill dynamic columns with sample values matching headers
        foreach ($items as $item) {
            if ($item['type'] === 'earning') {
                $sampleRow[] = '25000.00';
            } else {
                $sampleRow[] = '1000.00';
            }
        }

        fputcsv($output, $sampleRow);
        fclose($output);
        exit;
    }

    public function showAutoGenerateForm()
    {
        $departmentModel = new Department($this->db);
        $departments = $departmentModel->getAll();

        $projectRes = $this->db->query('SELECT * FROM payroll_projects ORDER BY id DESC');
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        $items = $this->payslipItemModel->getAll();
        $selected_project_id = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;

        $this->view('payrolls/payslips/auto-create-payslip', [
            'current_route' => 'auto-generate-payslip',
            'page_title' => 'Auto Generate Payslips',
            'departments' => $departments,
            'payroll_projects' => $payroll_projects,
            'selected_project_id' => $selected_project_id,
            'items' => $items
        ]);
    }

    public function getDepartmentAttendance()
    {
        header('Content-Type: application/json');

        $departmentId = isset($_GET['department_id']) ? (int) $_GET['department_id'] : 0;
        $projectId = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;
        $monthStr = isset($_GET['month']) ? trim($_GET['month']) : '';  // e.g. "2026-07"

        if (!$projectId) {
            echo json_encode(['success' => false, 'message' => 'Payroll Project is required.']);
            exit;
        }

        if (!$monthStr) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters. Monthly parameter is required.']);
            exit;
        }

        // Check if Payroll Workplace data has been saved for this project
        $hasSavedWorkspace = false;
        $psCheck = $this->db->query("SELECT COUNT(*) as cnt FROM payslips WHERE payroll_project_id = $projectId");
        if ($psCheck && ($row = $psCheck->fetch_assoc()) && $row['cnt'] > 0) {
            $hasSavedWorkspace = true;
        }

        if (!$hasSavedWorkspace) {
            echo json_encode([
                'success' => false,
                'message' => 'No saved workspace data found for this Payroll Project. Please review and click "Save Changes" in Payroll Workplace first before generating payslips.'
            ]);
            exit;
        }

        // Resolve canonical project cycle (26th-25th for monthly, start_date-end_date for custom)
        $projRes = $this->db->query("SELECT * FROM payroll_projects WHERE id = $projectId LIMIT 1");
        $projRow = ($projRes && $projRes->num_rows > 0) ? $projRes->fetch_assoc() : ['date' => $monthStr];
        $cycleInfo = $this->resolveProjectCycleRange($projRow);
        $cycleStart = $cycleInfo['start'];
        $cycleEnd   = $cycleInfo['end'];
        $cycleDays  = (int) $cycleInfo['days'];

        // Resolve linked meal project standard rate (matches Payroll Workplace logic)
        $standardMealRate = 120.00;
        $mpRes = $this->db->query("SELECT standard_meal_amount FROM meal_projects WHERE payroll_project_id = $projectId ORDER BY id DESC LIMIT 1");
        if ($mpRes && ($mpRow = $mpRes->fetch_assoc()) && (float) $mpRow['standard_meal_amount'] > 0) {
            $standardMealRate = (float) $mpRow['standard_meal_amount'];
        } else {
            $escStart = $this->db->real_escape_string($cycleStart);
            $escEnd   = $this->db->real_escape_string($cycleEnd);
            $mpRes2 = $this->db->query("SELECT standard_meal_amount FROM meal_projects WHERE from_date = '{$escStart}' AND to_date = '{$escEnd}' ORDER BY id DESC LIMIT 1");
            if ($mpRes2 && ($mpRow2 = $mpRes2->fetch_assoc()) && (float) $mpRow2['standard_meal_amount'] > 0) {
                $standardMealRate = (float) $mpRow2['standard_meal_amount'];
            }
        }

        // 1. Fetch only employees that were saved in the workspace and NOT deselected (is_excluded = 0)
        $sql = "
            SELECT e.id, e.full_name, e.employee_id, e.email, e.gross_salary, e.basic_salary, e.designation_id,
                   e.workplace, e.joining_date, e.resign_date, e.deleted_at, e.per_meal_amount, e.is_meal_deduction, e.per_meal_percentage, e.account_number, e.bank_name, e.account_holder_name,
                   IF(e.account_number IS NOT NULL AND TRIM(e.account_number) != '', 'bank', 'cash') AS payment_method,
                   desg.name AS designation_name,
                   dept.name AS department_name,
                   p.id AS saved_payslip_id,
                   p.status AS saved_status,
                   p.is_excluded,
                   p.recreation_allowance,
                   p.conveyance_allowance,
                   p.medical_allowance,
                   p.house_rent_allowance,
                   COALESCE(p.special_allowance, 0) AS special_allowance,
                   p.advance_salary,
                   p.meal_count,
                   p.subsidized_lunch,
                   p.late_unpaid_absent_days,
                   p.unpaid_absent_amount,
                   p.arrears_deduction,
                   p.others_deduction,
                   p.punctuality_bonus,
                   p.overtime,
                   p.arrears_earning,
                   p.duty_allowance,
                   p.tax,
                   p.effective_days AS saved_effective_days,
                   p.cycle_days AS saved_cycle_days,
                   p.bank_amount,
                   p.cash_amount,
                   p.salary_hold,
                   p.net_salary,
                   p.total_earning,
                   p.total_deduction,
                   p.remarks,
                   p.attendance_remarks
            FROM payslips p
            JOIN employees e ON p.employee_id = e.id
            LEFT JOIN designations desg ON e.designation_id = desg.id
            LEFT JOIN departments dept ON e.department_id = dept.id
            WHERE p.payroll_project_id = $projectId
              AND e.deleted_at IS NULL
              AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
        ";
        if ($departmentId > 0) {
            $sql .= " AND e.department_id = $departmentId";
        }
        $sql .= ' ORDER BY e.employee_id ASC';

        $res = $this->db->query($sql);
        $employees = [];
        if ($res) {
            while ($emp = $res->fetch_assoc()) {
                $employees[] = $emp;
            }
        }

        if (empty($employees)) {
            echo json_encode([
                'success' => false,
                'message' => 'All employees in this project were either deselected in the workspace or belong to other departments.'
            ]);
            exit;
        }

        $allPayslipItems = $this->payslipItemModel->getAll();

        // 2. Fetch saved itemized payslip_details for each employee
        foreach ($employees as &$emp) {
            $emp['configured_items'] = [];
            $payslipId = (int) ($emp['saved_payslip_id'] ?? 0);
            if ($payslipId > 0) {
                $detRes = $this->db->query("SELECT payslip_item_id, amount FROM payslip_details WHERE payslip_id = $payslipId");
                if ($detRes) {
                    while ($dRow = $detRes->fetch_assoc()) {
                        $emp['configured_items'][$dRow['payslip_item_id']] = (float) $dRow['amount'];
                    }
                }
            }

            $resignRaw = (!empty($emp['resign_date']) && $emp['resign_date'] !== '0000-00-00')
                ? substr(trim($emp['resign_date']), 0, 10)
                : (!empty($emp['deleted_at']) ? substr(trim($emp['deleted_at']), 0, 10) : '');
            $serviceDays = $this->computeServiceDays($cycleStart, $cycleEnd, $emp['joining_date'] ?? null, $resignRaw ?: null);
            $unpaidDays = (float) ($emp['late_unpaid_absent_days'] ?? 0);

            // Compute effective meal rate using the same percentage logic as Payroll Workplace
            $mealPct = (isset($emp['per_meal_percentage']) && $emp['per_meal_percentage'] !== '' && (float) $emp['per_meal_percentage'] >= 0)
                ? (float) $emp['per_meal_percentage']
                : 100.00;
            if ($mealPct == 100.00 && !empty($emp['per_meal_amount']) && (float) $emp['per_meal_amount'] > 0 && (float) $emp['per_meal_amount'] != $standardMealRate) {
                $effectiveMealRate = (float) $emp['per_meal_amount'];
            } else {
                $effectiveMealRate = max(0, round($standardMealRate * ($mealPct / 100), 2));
            }
            $emp['effective_meal_rate'] = $effectiveMealRate;
            $emp['per_meal_amount'] = $effectiveMealRate;

            // Sync attendance, cycle, and effective days fields from workspace saved data
            $emp['matched_in_tipsoi'] = true;
            $emp['resignation_date'] = $resignRaw;
            $emp['cycle_days'] = $cycleDays;
            $emp['service_days'] = $serviceDays;
            $emp['absent_days'] = $unpaidDays;
            $emp['late_unpaid_absent_days'] = $unpaidDays;
            $emp['effective_days'] = max(0, round($serviceDays - $unpaidDays, 2));
            $emp['tipsoi_present'] = (float) ($emp['meal_count'] ?? 0);
            $emp['absent_deduction'] = (float) ($emp['unpaid_absent_amount'] ?? 0);
        }
        unset($emp);

        echo json_encode([
            'success' => true,
            'cycle_days' => $cycleDays,
            'cycle_start' => $cycleStart,
            'cycle_end' => $cycleEnd,
            'employees' => $employees,
            'payslip_items' => $allPayslipItems
        ]);
        exit;
    }

    public function storeBulkPayslips()
    {
        header('Content-Type: application/json');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $input = file_get_contents('php://input');
        $payload = json_decode($input, true);

        if (empty($payload) || empty($payload['employees']) || empty($payload['payslip_month']) || empty($payload['payroll_project_id'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid payslip data. Payroll Project is required.']);
            exit;
        }

        $payslipMonth = $payload['payslip_month'] . '-01';  // Format as YYYY-MM-01
        $payslipDate = !empty($payload['payslip_date']) ? $payload['payslip_date'] : date('Y-m-d');
        $payrollProjectId = (int) $payload['payroll_project_id'];
        $generatedBy = $_SESSION['user']['id'] ?? 1;

        $projRes = $this->db->query("SELECT * FROM payroll_projects WHERE id = $payrollProjectId LIMIT 1");
        $projRow = ($projRes && $projRes->num_rows > 0) ? $projRes->fetch_assoc() : ['date' => $payload['payslip_month']];
        $projCycle = $this->resolveProjectCycleRange($projRow);
        $defaultCycleDays = (int) $projCycle['days'];

        $detailsModel = new PayslipDetail($this->db);
        $approvalModel = new ApprovalRequest($this->db);
        if (!class_exists('AdvanceSalary')) {
            require_once __DIR__ . '/../models/AdvanceSalary.php';
        }
        $advanceSalaryModel = new AdvanceSalary($this->db);

        // Begin Transaction
        $this->db->begin_transaction();

        $generatedCount = 0;
        $skippedCount = 0;
        $skippedNames = [];

        try {
            // Ensure Special Allowance payslip_item exists for itemized payslip_details
            $specialItemId = 0;
            $spItemRes = $this->db->query("SELECT id FROM payslip_items WHERE LOWER(TRIM(name)) = 'special allowance' AND type = 'earning' LIMIT 1");
            if ($spItemRes && $spRow = $spItemRes->fetch_assoc()) {
                $specialItemId = (int) $spRow['id'];
            } else {
                $stmtSpCreate = $this->db->prepare("INSERT INTO payslip_items (name, type, created_by, created_at) VALUES ('Special Allowance', 'earning', ?, NOW())");
                if ($stmtSpCreate) {
                    $stmtSpCreate->bind_param('i', $generatedBy);
                    $stmtSpCreate->execute();
                    $specialItemId = (int) $this->db->insert_id;
                    $stmtSpCreate->close();
                }
            }

            foreach ($payload['employees'] as $empData) {
                // Check if employee has a payslip for this project
                $stmtCheck = $this->db->prepare("
                    SELECT id, status, COALESCE(special_allowance, 0) AS special_allowance FROM payslips WHERE employee_id = ? AND payroll_project_id = ? ORDER BY id DESC LIMIT 1
                ");
                if (!$stmtCheck) {
                    throw new \Exception('Prepare check failed: ' . $this->db->error);
                }
                $stmtCheck->bind_param('ii', $empData['employee_id'], $payrollProjectId);
                $stmtCheck->execute();
                $exists = $stmtCheck->get_result()->fetch_assoc();
                $stmtCheck->close();

                // If already marked as paid, skip it so we don't accidentally overwrite a disbursed payslip
                if ($exists && $exists['status'] === 'paid') {
                    $skippedCount++;
                    $skippedNames[] = $empData['employee_name'] . ' (Already Paid)';
                    continue;
                }

                $employeeId = (int) $empData['employee_id'];
                $designationId = (int) ($empData['designation_id'] ?? 0);
                $totalEarning = (float) ($empData['total_earning'] ?? 0);
                $totalDeduction = (float) ($empData['total_deduction'] ?? 0);
                $netSalary = (float) ($empData['net_salary'] ?? 0);
                $salaryHoldString = trim((string) ($empData['salary_hold'] ?? ''));
                $bankAmount = (float) ($empData['bank_amount'] ?? 0);
                $cashAmount = (float) ($empData['cash_amount'] ?? 0);
                $lateUnpaidAbsentDays = (float) ($empData['late_unpaid_absent_days'] ?? $empData['absent_days'] ?? 0);
                $unpaidAbsentAmount = (float) ($empData['unpaid_absent_amount'] ?? 0);
                $recreationAllowance = (float) ($empData['recreation_allowance'] ?? 0);
                $conveyanceAllowance = (float) ($empData['conveyance_allowance'] ?? 0);
                $medicalAllowance = (float) ($empData['medical_allowance'] ?? 0);
                $houseRentAllowance = (float) ($empData['house_rent_allowance'] ?? 0);
                $specialAllowance = isset($empData['special_allowance']) ? (float) $empData['special_allowance'] : (float) ($exists['special_allowance'] ?? 0);
                $advanceSalary = (float) ($empData['advance_salary'] ?? 0);
                $mealCount = (float) ($empData['meal_count'] ?? 0);
                $subsidizedLunch = (float) ($empData['subsidized_lunch'] ?? 0);
                $arrearsDeduction = (float) ($empData['arrears_deduction'] ?? 0);
                $othersDeduction = (float) ($empData['others_deduction'] ?? 0);
                $punctualityBonus = (float) ($empData['punctuality_bonus'] ?? 0);
                $overtime = (float) ($empData['overtime'] ?? 0);
                $arrearsEarning = (float) ($empData['arrears_earning'] ?? 0);
                $dutyAllowance = (float) ($empData['duty_allowance'] ?? 0);
                $tax = (float) ($empData['tax'] ?? 0);
                $cycleDays = !empty($empData['cycle_days']) ? (int) $empData['cycle_days'] : $defaultCycleDays;
                $effectiveDays = isset($empData['effective_days']) ? (float) $empData['effective_days'] : max(0, round($cycleDays - $lateUnpaidAbsentDays, 2));
                $remarks = trim((string) ($empData['remarks'] ?? ''));
                $attRemarks = trim((string) ($empData['attendance_remarks'] ?? ''));

                if ($exists) {
                    $payslipId = (int) $exists['id'];
                    $stmtUp = $this->db->prepare("
                        UPDATE payslips SET
                            status = 'pending',
                            is_excluded = 0,
                            designation_id = ?,
                            payslip_month = ?,
                            total_earning = ?,
                            total_deduction = ?,
                            net_salary = ?,
                            salary_hold = ?,
                            bank_amount = ?,
                            cash_amount = ?,
                            late_unpaid_absent_days = ?,
                            remarks = ?,
                            attendance_remarks = ?,
                            recreation_allowance = ?,
                            conveyance_allowance = ?,
                            medical_allowance = ?,
                            house_rent_allowance = ?,
                            special_allowance = ?,
                            advance_salary = ?,
                            meal_count = ?,
                            subsidized_lunch = ?,
                            unpaid_absent_amount = ?,
                            arrears_deduction = ?,
                            others_deduction = ?,
                            punctuality_bonus = ?,
                            overtime = ?,
                            arrears_earning = ?,
                            duty_allowance = ?,
                            tax = ?,
                            effective_days = ?,
                            cycle_days = ?,
                            created_by = ?
                        WHERE id = ?
                    ");
                    if (!$stmtUp) {
                        throw new Exception('Prepare update failed: ' . $this->db->error);
                    }
                    $stmtUp->bind_param(
                        'isdddsdddssdddddddddddddddddiii',
                        $designationId,
                        $payslipMonth,
                        $totalEarning,
                        $totalDeduction,
                        $netSalary,
                        $salaryHoldString,
                        $bankAmount,
                        $cashAmount,
                        $lateUnpaidAbsentDays,
                        $remarks,
                        $attRemarks,
                        $recreationAllowance,
                        $conveyanceAllowance,
                        $medicalAllowance,
                        $houseRentAllowance,
                        $specialAllowance,
                        $advanceSalary,
                        $mealCount,
                        $subsidizedLunch,
                        $unpaidAbsentAmount,
                        $arrearsDeduction,
                        $othersDeduction,
                        $punctualityBonus,
                        $overtime,
                        $arrearsEarning,
                        $dutyAllowance,
                        $tax,
                        $effectiveDays,
                        $cycleDays,
                        $generatedBy,
                        $payslipId
                    );
                    $stmtUp->execute();
                    $stmtUp->close();
                } else {
                    $stmtIns = $this->db->prepare("
                        INSERT INTO payslips (
                            employee_id, payroll_project_id, designation_id, payslip_month,
                            status, is_excluded, upload_by, created_by,
                            total_earning, total_deduction, net_salary,
                            salary_hold, bank_amount, cash_amount, late_unpaid_absent_days,
                            remarks, attendance_remarks,
                            recreation_allowance, conveyance_allowance, medical_allowance, house_rent_allowance, special_allowance,
                            advance_salary, meal_count, subsidized_lunch, unpaid_absent_amount,
                            arrears_deduction, others_deduction,
                            punctuality_bonus, overtime, arrears_earning, duty_allowance,
                            tax, effective_days, cycle_days
                        ) VALUES (
                            ?, ?, ?, ?,
                            'pending', 0, 'manual', ?,
                            ?, ?, ?,
                            ?, ?, ?, ?,
                            ?, ?,
                            ?, ?, ?, ?, ?,
                            ?, ?, ?, ?,
                            ?, ?,
                            ?, ?, ?, ?,
                            ?, ?, ?
                        )
                    ");
                    if (!$stmtIns) {
                        throw new Exception('Prepare insert failed: ' . $this->db->error);
                    }
                    $stmtIns->bind_param(
                        'iiisidddsdddssdddddddddddddddddi',
                        $employeeId,
                        $payrollProjectId,
                        $designationId,
                        $payslipMonth,
                        $generatedBy,
                        $totalEarning,
                        $totalDeduction,
                        $netSalary,
                        $salaryHoldString,
                        $bankAmount,
                        $cashAmount,
                        $lateUnpaidAbsentDays,
                        $remarks,
                        $attRemarks,
                        $recreationAllowance,
                        $conveyanceAllowance,
                        $medicalAllowance,
                        $houseRentAllowance,
                        $specialAllowance,
                        $advanceSalary,
                        $mealCount,
                        $subsidizedLunch,
                        $unpaidAbsentAmount,
                        $arrearsDeduction,
                        $othersDeduction,
                        $punctualityBonus,
                        $overtime,
                        $arrearsEarning,
                        $dutyAllowance,
                        $tax,
                        $effectiveDays,
                        $cycleDays
                    );
                    $stmtIns->execute();
                    $payslipId = $stmtIns->insert_id;
                    $stmtIns->close();
                }

                if (!$payslipId) {
                    throw new Exception('Failed to persist payslip for ' . $empData['employee_name'] . '. DB Error: ' . $this->db->error);
                }

                // 2. Refresh payslip_details
                $this->db->query("DELETE FROM payslip_details WHERE payslip_id = $payslipId");
                $savedSpecialDetail = false;
                if (!empty($empData['earnings'])) {
                    foreach ($empData['earnings'] as $itemId => $amount) {
                        $amt = (float) $amount;
                        if ($amt > 0) {
                            $detailsModel->create($payslipId, (int) $itemId, $amt);
                            if ((int) $itemId === $specialItemId) {
                                $savedSpecialDetail = true;
                            }
                        }
                    }
                }
                if ($specialAllowance > 0 && $specialItemId > 0 && !$savedSpecialDetail) {
                    $detailsModel->create($payslipId, $specialItemId, $specialAllowance);
                }
                if (!empty($empData['deductions'])) {
                    foreach ($empData['deductions'] as $itemId => $amount) {
                        $amt = (float) $amount;
                        if ($amt > 0) {
                            $detailsModel->create($payslipId, (int) $itemId, $amt);
                        }
                    }
                }

                // 3. Handle Advance Salary deduction
                if ($advanceSalary > 0) {
                    $chkAdv = $this->db->query("SELECT id FROM advance_salaries WHERE deducted_payslip_id = $payslipId");
                    if (!$chkAdv || $chkAdv->num_rows == 0) {
                        $advanceRequests = $advanceSalaryModel->getPaidAdvancesByEmployee($employeeId);
                        $remainingDeduction = $advanceSalary;
                        foreach ($advanceRequests as $advReq) {
                            if ($remainingDeduction <= 0)
                                break;
                            $advAmount = (float) $advReq['amount'];
                            $paidBack = (float) ($advReq['paid_back_amount'] ?? 0);
                            $canDeduct = $advAmount - $paidBack;

                            if ($canDeduct > 0) {
                                $toDeduct = min($remainingDeduction, $canDeduct);
                                $advanceSalaryModel->addDeduction($advReq['id'], $toDeduct, $payslipId);
                                $remainingDeduction -= $toDeduct;
                            }
                        }
                    }
                }

                // 4. Create or Update Approval Request
                $chkAppr = $this->db->query("SELECT id FROM approval_requests WHERE source_table = 'payslips' AND source_id = $payslipId LIMIT 1");
                if ($chkAppr && $rowAppr = $chkAppr->fetch_assoc()) {
                    $apprId = (int) $rowAppr['id'];
                    $stmtApprUp = $this->db->prepare("UPDATE approval_requests SET status = 'pending', request_amount = ?, meta_data = ? WHERE id = ?");
                    if (!$stmtApprUp) {
                        throw new \Exception('ApprovalRequest update prepare failed: ' . $this->db->error);
                    }
                    $metaData = json_encode([
                        'employee_id' => $employeeId,
                        'employee_name' => $empData['employee_name'],
                        'net_salary' => $netSalary,
                        'month' => $payslipMonth
                    ]);
                    $stmtApprUp->bind_param('dsi', $netSalary, $metaData, $apprId);
                    $stmtApprUp->execute();
                    $stmtApprUp->close();
                } else {
                    $approvalModel->create([
                        'department' => 'HR',
                        'request_type' => 'salary',
                        'title' => 'Salary Approval',
                        'source_table' => 'payslips',
                        'source_id' => $payslipId,
                        'requested_days' => 0,
                        'requested_by' => $generatedBy,
                        'approve_role' => 'management',
                        'meta_data' => json_encode([
                            'employee_id' => $employeeId,
                            'employee_name' => $empData['employee_name'],
                            'net_salary' => $netSalary,
                            'month' => $payslipMonth
                        ]),
                        'request_amount' => $netSalary
                    ]);
                }

                $generatedCount++;
            }

            // Commit Transaction
            $this->db->commit();

            if (ob_get_length()) {
                ob_clean();
            }

            if ($generatedCount === 0 && $skippedCount > 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No payslips were generated. Selected employees already have finalized/paid payslips: ' . implode(', ', $skippedNames)
                ]);
            } else {
                $msg = "Generated $generatedCount payslips successfully and submitted for approval.";
                if ($skippedCount > 0) {
                    $msg .= " Skipped $skippedCount employees who were already paid: " . implode(', ', $skippedNames);
                }
                echo json_encode(['success' => true, 'message' => $msg]);
            }
            exit;
        } catch (\Throwable $e) {
            $this->db->rollback();
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode(['success' => false, 'message' => 'Failed to generate payslips: ' . $e->getMessage()]);
            exit;
        }
    }

    public function disburseBatch()
    {
        ob_start();
        header('Content-Type: application/json');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $currRoleId = (int) ($_SESSION['user']['role_id'] ?? 0);
        $secRoleId  = (int) ($_SESSION['user']['secondary_role_id'] ?? 0);
        $roleNameLc = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        $canDisburse = in_array($currRoleId, [1, 3, 6, 30, 33, 34, 35, 36, 38], true)
            || in_array($secRoleId, [1, 3, 6, 30, 33, 34, 35, 36, 38], true)
            || strpos($roleNameLc, 'account') !== false
            || strpos($roleNameLc, 'management') !== false
            || strpos($roleNameLc, 'admin') !== false
            || (function_exists('hasPermission') && hasPermission('accounts manage'));
        if (!$canDisburse) {
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode(['success' => false, 'message' => 'Only Accounts or Management can disburse payroll payments.']);
            exit;
        }

        $input = file_get_contents('php://input');
        $payload = json_decode($input, true);

        if (empty($payload) || empty($payload['payslip_ids']) || !is_array($payload['payslip_ids'])) {
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode(['success' => false, 'message' => 'No payslips selected for disbursement.']);
            exit;
        }

        $bankAccountId = (int) ($payload['bank_account_id'] ?? 0);
        $payslipIds = array_values(array_filter(array_map('intval', $payload['payslip_ids']), function ($id) {
            return $id > 0;
        }));
        $userId = (int) ($_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? 1));

        if (empty($payslipIds)) {
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode(['success' => false, 'message' => 'Invalid payslips selected.']);
            exit;
        }

        // Mandatory Salary Hold + Management & Accounts Head Approval Guard
        $idListStr = implode(',', $payslipIds);
        $checkAppr = $this->db->query("
            SELECT p.id, p.status AS payslip_status, p.salary_hold,
                   ar.id AS ar_id, ar.status AS mgmt_status, ar.accounts_head_status
            FROM payslips p
            LEFT JOIN approval_requests ar 
                ON ar.source_table = 'payslips' AND ar.source_id = p.id
            WHERE p.id IN ($idListStr)
        ");
        $pendingMgmt = false;
        $pendingAh = false;
        $heldCount = 0;
        if ($checkAppr) {
            while ($row = $checkAppr->fetch_assoc()) {
                if (strtolower(trim((string) ($row['salary_hold'] ?? ''))) === 'hold') {
                    $heldCount++;
                }
                $mStatus = strtolower($row['mgmt_status'] ?? $row['payslip_status'] ?? 'pending');
                $pStatus = strtolower($row['payslip_status'] ?? 'pending');
                if (!in_array($mStatus, ['approved', 'paid'], true) && !in_array($pStatus, ['approved', 'paid'], true)) {
                    $pendingMgmt = true;
                }
                if (!empty($row['ar_id']) && strtolower($row['accounts_head_status'] ?? 'pending') !== 'approved') {
                    $pendingAh = true;
                }
            }
        }
        if ($heldCount > 0) {
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode([
                'success' => false,
                'message' => "Payment cannot be disbursed. {$heldCount} selected payslip(s) are currently on Salary Hold."
            ]);
            exit;
        }
        if ($pendingMgmt || $pendingAh) {
            if ($pendingMgmt && $pendingAh) {
                $errMsg = 'Payment cannot be disbursed. Both Management and Accounts Head approvals are pending.';
            } elseif ($pendingMgmt) {
                $errMsg = 'Payment cannot be disbursed. Management approval is pending.';
            } else {
                $errMsg = 'Payment cannot be disbursed. Accounts Head approval is pending.';
            }
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode([
                'success' => false,
                'message' => $errMsg
            ]);
            exit;
        }

        // Self-healing schema check for chart_of_accounts, journals, and journal_details BEFORE transaction
        try {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `chart_of_accounts` (
                    `id` int unsigned NOT NULL AUTO_INCREMENT,
                    `parent_id` int DEFAULT NULL,
                    `project_id` int DEFAULT NULL,
                    `account_code` varchar(50) NOT NULL,
                    `account_name` varchar(255) NOT NULL,
                    `account_type` varchar(50) NOT NULL DEFAULT 'Expense',
                    `level` varchar(50) NOT NULL DEFAULT 'ledger',
                    `root_type` varchar(50) NOT NULL DEFAULT 'expense',
                    `status` varchar(50) DEFAULT 'active',
                    `is_system_account` tinyint(1) DEFAULT 0,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `account_code` (`account_code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
            $this->db->query("INSERT IGNORE INTO `chart_of_accounts` (`account_code`, `account_name`, `account_type`, `level`, `root_type`, `status`, `is_system_account`) VALUES
                ('580003', 'Salaries & Wages', 'Expense', 'ledger', 'expense', 'active', 1),
                ('114400', 'Cash at Bank', 'Asset', 'ledger', 'asset', 'active', 1),
                ('114100-03', 'Head Office Cash in Hand', 'Asset', 'ledger', 'asset', 'active', 1)
            ");

            $this->db->query("
                CREATE TABLE IF NOT EXISTS `journals` (
                    `id` int unsigned NOT NULL AUTO_INCREMENT,
                    `journal_number` varchar(50) NOT NULL,
                    `date` date NOT NULL,
                    `voucher_type` varchar(50) DEFAULT 'General',
                    `project_id` int DEFAULT NULL,
                    `office` varchar(100) DEFAULT NULL,
                    `narration` text,
                    `total_debit` decimal(15,2) DEFAULT 0.00,
                    `total_credit` decimal(15,2) DEFAULT 0.00,
                    `status` varchar(50) DEFAULT 'approved',
                    `created_by` int DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    `source_module` varchar(50) DEFAULT NULL,
                    `source_ref_id` int DEFAULT NULL,
                    `entry_type` varchar(50) DEFAULT 'disbursement',
                    `approval_status` varchar(50) DEFAULT 'approved',
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $jCols = [];
            $jStatusType = '';
            $jColRes = $this->db->query("SHOW COLUMNS FROM `journals`");
            if ($jColRes) {
                while ($r = $jColRes->fetch_assoc()) {
                    $jCols[$r['Field']] = true;
                    if ($r['Field'] === 'status') {
                        $jStatusType = strtolower((string) ($r['Type'] ?? ''));
                    }
                }
            }
            if (!empty($jCols)) {
                if ($jStatusType !== '' && strpos($jStatusType, 'enum') !== false && strpos($jStatusType, 'posted') === false) {
                    $this->db->query("ALTER TABLE `journals` MODIFY COLUMN `status` VARCHAR(50) DEFAULT 'approved'");
                }
                $reqJCols = [
                    'voucher_type'    => "VARCHAR(50) DEFAULT 'General'",
                    'project_id'      => "INT DEFAULT NULL",
                    'office'          => "VARCHAR(100) DEFAULT NULL",
                    'narration'       => "TEXT NULL",
                    'total_debit'     => "DECIMAL(15,2) DEFAULT 0.00",
                    'total_credit'    => "DECIMAL(15,2) DEFAULT 0.00",
                    'status'          => "VARCHAR(50) DEFAULT 'approved'",
                    'created_by'      => "INT DEFAULT NULL",
                    'created_at'      => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP",
                    'updated_at'      => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
                    'source_module'   => "VARCHAR(50) DEFAULT NULL",
                    'source_ref_id'   => "INT DEFAULT NULL",
                    'entry_type'      => "VARCHAR(50) DEFAULT 'disbursement'",
                    'approval_status' => "VARCHAR(50) DEFAULT 'approved'",
                ];
                foreach ($reqJCols as $cName => $cDef) {
                    if (!isset($jCols[$cName])) {
                        $this->db->query("ALTER TABLE `journals` ADD COLUMN `{$cName}` {$cDef}");
                    }
                }
            }

            $this->db->query("
                CREATE TABLE IF NOT EXISTS `journal_details` (
                    `id` int unsigned NOT NULL AUTO_INCREMENT,
                    `journal_id` int unsigned NOT NULL,
                    `account_id` int unsigned NOT NULL,
                    `debit` decimal(15,2) DEFAULT 0.00,
                    `credit` decimal(15,2) DEFAULT 0.00,
                    `project_id` int DEFAULT NULL,
                    `reference_id` int DEFAULT NULL,
                    `reference_type` varchar(50) DEFAULT NULL,
                    `narration` text,
                    `party_type` varchar(50) DEFAULT NULL,
                    `party_id` int DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `journal_id` (`journal_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $jdCols = [];
            $jdColRes = $this->db->query("SHOW COLUMNS FROM `journal_details`");
            if ($jdColRes) {
                while ($r = $jdColRes->fetch_assoc()) {
                    $jdCols[$r['Field']] = true;
                }
            }
            if (!empty($jdCols)) {
                $reqJdCols = [
                    'debit'          => "DECIMAL(15,2) DEFAULT 0.00",
                    'credit'         => "DECIMAL(15,2) DEFAULT 0.00",
                    'project_id'     => "INT DEFAULT NULL",
                    'reference_id'   => "INT DEFAULT NULL",
                    'reference_type' => "VARCHAR(50) DEFAULT NULL",
                    'narration'      => "TEXT NULL",
                    'party_type'     => "VARCHAR(50) DEFAULT NULL",
                    'party_id'       => "INT DEFAULT NULL",
                ];
                foreach ($reqJdCols as $cName => $cDef) {
                    if (!isset($jdCols[$cName])) {
                        $this->db->query("ALTER TABLE `journal_details` ADD COLUMN `{$cName}` {$cDef}");
                    }
                }
            }
        } catch (\Throwable $schemaErr) {
            error_log("disburseBatch schema check warning: " . $schemaErr->getMessage());
        }

        $this->db->begin_transaction();

        try {
            // Fetch payslips to disburse
            $placeholders = implode(',', array_fill(0, count($payslipIds), '?'));
            $stmt = $this->db->prepare("
                SELECT p.*, e.full_name as employee_name
                FROM payslips p
                LEFT JOIN employees e ON p.employee_id = e.id
                WHERE p.id IN ($placeholders) AND p.status != 'paid'
            ");
            if (!$stmt) {
                throw new \Exception('Failed to query payslips: ' . $this->db->error);
            }
            $types = str_repeat('i', count($payslipIds));
            $stmt->bind_param($types, ...$payslipIds);
            $stmt->execute();
            $payslipsToPay = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            if (empty($payslipsToPay)) {
                $this->db->rollback();
                if (ob_get_length()) {
                    ob_clean();
                }
                echo json_encode(['success' => false, 'message' => 'Selected payslips are already paid or invalid.']);
                exit;
            }

            // Determine fallback valid COA ID so FK on journal_details never fails
            $defaultCoaId = 1;
            $anyCoaRes = $this->db->query("SELECT id FROM chart_of_accounts ORDER BY id ASC LIMIT 1");
            if ($anyCoaRes && ($anyCoaRow = $anyCoaRes->fetch_assoc())) {
                $defaultCoaId = (int) $anyCoaRow['id'];
            }

            // Fetch dynamic COA IDs for Salaries & Wages and Bank/Cash
            $salaryCoaId = $defaultCoaId;
            $stmtCoa1 = $this->db->prepare("SELECT id FROM chart_of_accounts WHERE account_code = '580003' LIMIT 1");
            if ($stmtCoa1) {
                $stmtCoa1->execute();
                $salaryCoaRow = $stmtCoa1->get_result()->fetch_assoc();
                if ($salaryCoaRow) {
                    $salaryCoaId = (int) $salaryCoaRow['id'];
                }
                $stmtCoa1->close();
            }

            $bankCoaId = $defaultCoaId;
            $stmtCoa2 = $this->db->prepare("SELECT id FROM chart_of_accounts WHERE account_code = '114400' LIMIT 1");
            if ($stmtCoa2) {
                $stmtCoa2->execute();
                $bankCoaRow = $stmtCoa2->get_result()->fetch_assoc();
                if ($bankCoaRow) {
                    $bankCoaId = (int) $bankCoaRow['id'];
                }
                $stmtCoa2->close();
            }

            $cashCoaId = $bankCoaId;
            $stmtCoa3 = $this->db->prepare("SELECT id FROM chart_of_accounts WHERE account_code = '114100-03' LIMIT 1");
            if ($stmtCoa3) {
                $stmtCoa3->execute();
                $cashCoaRow = $stmtCoa3->get_result()->fetch_assoc();
                if ($cashCoaRow) {
                    $cashCoaId = (int) $cashCoaRow['id'];
                }
                $stmtCoa3->close();
            }

            // Get bank details or default cash
            $bankName = 'Head Office Cash Account';
            $payCoaId = $cashCoaId;
            $paymentMethodVal = 'cash';
            $companyBankIdVal = null;
            if ($bankAccountId > 0) {
                $paymentMethodVal = 'bank';
                $companyBankIdVal = $bankAccountId;
                $stmtBank = $this->db->prepare('SELECT bank_name, account_name, account_number FROM company_bank_accounts WHERE id = ?');
                if ($stmtBank) {
                    $stmtBank->bind_param('i', $bankAccountId);
                    $stmtBank->execute();
                    $bankRes = $stmtBank->get_result()->fetch_assoc();
                    $stmtBank->close();
                    if ($bankRes) {
                        $bankName = $bankRes['bank_name'] . ' (' . $bankRes['account_number'] . ')';
                        $payCoaId = $bankCoaId;
                    }
                }
            }

            // Calculate total net salary sum & determine month
            $totalAmount = 0;
            $monthText = date('F Y');
            $sampleDate = date('Y-m-d');
            foreach ($payslipsToPay as $p) {
                $totalAmount += (float) $p['net_salary'];
                if (!empty($p['payslip_month'])) {
                    $monthText = date('F Y', strtotime($p['payslip_month']));
                    $sampleDate = date('Y-m-t', strtotime($p['payslip_month']));
                }
            }

            // 1. Create 1 Batch Journal Entry in 'journals'
            $journalNum = 'JRN-PAYROLL-' . date('Ym', strtotime($sampleDate)) . '-' . rand(100, 999);
            $narration = "Payroll Disbursement for $monthText via $bankName (Count: " . count($payslipsToPay) . ' payslips)';

            $stmtJ = $this->db->prepare("
                INSERT INTO journals 
                (journal_number, date, voucher_type, narration, total_debit, total_credit, status, created_by, created_at, source_module, source_ref_id, entry_type, approval_status)
                VALUES (?, ?, ?, ?, ?, ?, 'approved', ?, NOW(), 'payroll', 0, 'disbursement', 'approved')
            ");
            if (!$stmtJ) {
                throw new \Exception('Failed to prepare journal header: ' . $this->db->error);
            }
            $voucherType = 'Payment Voucher';
            $stmtJ->bind_param('ssssddi', $journalNum, $sampleDate, $voucherType, $narration, $totalAmount, $totalAmount, $userId);
            if (!$stmtJ->execute()) {
                throw new \Exception('Failed to insert journal header: ' . $stmtJ->error);
            }
            $journalId = (int) $stmtJ->insert_id;
            $stmtJ->close();

            // 2. Insert Debit & Credit details in 'journal_details'
            if ($journalId > 0) {
                // Debit: Salaries & Wages (580003)
                $stmtD1 = $this->db->prepare('
                    INSERT INTO journal_details (journal_id, account_id, debit, credit, narration)
                    VALUES (?, ?, ?, 0.00, ?)
                ');
                if ($stmtD1) {
                    $narrDebit = "Salaries & Wages Expense for $monthText";
                    $stmtD1->bind_param('iids', $journalId, $salaryCoaId, $totalAmount, $narrDebit);
                    $stmtD1->execute();
                    $stmtD1->close();
                }

                // Credit: Cash at Bank (114400) or Head Office Cash (114100-03)
                $stmtD2 = $this->db->prepare('
                    INSERT INTO journal_details (journal_id, account_id, debit, credit, narration)
                    VALUES (?, ?, 0.00, ?, ?)
                ');
                if ($stmtD2) {
                    $narrCredit = "Disbursed via $bankName for $monthText Payroll";
                    $stmtD2->bind_param('iids', $journalId, $payCoaId, $totalAmount, $narrCredit);
                    $stmtD2->execute();
                    $stmtD2->close();
                }
            }

            // 3. Update payslips status to PAID & link journal_voucher_id
            $stmtUpd = $this->db->prepare("
                UPDATE payslips 
                SET status = 'paid',
                    payment_status = 'paid',
                    payment_method = ?,
                    company_bank_id = ?,
                    bank_account_id = ?,
                    disbursed_by = ?,
                    disbursed_at = NOW(),
                    journal_voucher_id = ?
                WHERE id = ?
            ");
            if (!$stmtUpd) {
                throw new \Exception('Failed to prepare payslip status update: ' . $this->db->error);
            }
            foreach ($payslipsToPay as $p) {
                $pid = (int) $p['id'];
                $stmtUpd->bind_param('siiiii', $paymentMethodVal, $companyBankIdVal, $bankAccountId, $userId, $journalId, $pid);
                if (!$stmtUpd->execute()) {
                    throw new \Exception('Failed to update payslip #' . $pid . ': ' . $stmtUpd->error);
                }
            }
            $stmtUpd->close();

            $this->db->commit();

            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode([
                'success' => true,
                'message' => 'Successfully disbursed ' . count($payslipsToPay) . ' payslips (Total: ৳' . number_format($totalAmount, 2) . ') and posted Journal Entry (' . $journalNum . ').',
                'journal_number' => $journalNum,
                'disbursed_count' => count($payslipsToPay),
                'total_amount' => $totalAmount
            ]);
            exit;
        } catch (\Throwable $e) {
            $this->db->rollback();
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode(['success' => false, 'message' => 'Disbursement failed: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Send payslip email to an individual employee
     */
    public function sendSinglePayslipEmail()
    {
        ob_start();
        header('Content-Type: application/json');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        try {
            $input = file_get_contents('php://input');
            $payload = json_decode($input, true);
            $payslipId = (int) ($payload['payslip_id'] ?? ($_POST['payslip_id'] ?? 0));

            if ($payslipId <= 0) {
                if (ob_get_length()) {
                    ob_clean();
                }
                echo json_encode(['success' => false, 'message' => 'Invalid payslip ID provided.']);
                exit;
            }

            $userId = (int) ($_SESSION['user']['id'] ?? 1);
            require_once __DIR__ . '/../services/PayrollMailService.php';
            $mailService = new PayrollMailService($this->db);
            $result = $mailService->sendPayslipEmail($payslipId, $userId);

            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode($result);
            exit;
        } catch (\Throwable $e) {
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode(['success' => false, 'message' => 'Email error: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Send payslip emails in bulk to selected employees
     */
    public function sendBulkPayslipEmail()
    {
        ob_start();
        header('Content-Type: application/json');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        try {
            $input = file_get_contents('php://input');
            $payload = json_decode($input, true);
            $payslipIds = $payload['payslip_ids'] ?? [];

            if (empty($payslipIds) || !is_array($payslipIds)) {
                if (ob_get_length()) {
                    ob_clean();
                }
                echo json_encode(['success' => false, 'message' => 'No payslips selected for sending email.']);
                exit;
            }

            $payslipIds = array_filter(array_map('intval', $payslipIds));
            if (empty($payslipIds)) {
                if (ob_get_length()) {
                    ob_clean();
                }
                echo json_encode(['success' => false, 'message' => 'Invalid payslip IDs selected.']);
                exit;
            }

            $userId = (int) ($_SESSION['user']['id'] ?? 1);
            require_once __DIR__ . '/../services/PayrollMailService.php';
            $mailService = new PayrollMailService($this->db);

            $sentCount = 0;
            $skippedCount = 0;
            $failedCount = 0;
            $details = [];

            foreach ($payslipIds as $id) {
                $res = $mailService->sendPayslipEmail($id, $userId);
                if ($res['success']) {
                    $sentCount++;
                } else {
                    if (stripos($res['message'], 'no valid email') !== false) {
                        $skippedCount++;
                    } else {
                        $failedCount++;
                    }
                    $details[] = $res['message'];
                }
            }

            $summaryMsg = "Successfully emailed {$sentCount} payslip(s).";
            if ($skippedCount > 0) {
                $summaryMsg .= " {$skippedCount} skipped due to missing email.";
            }
            if ($failedCount > 0) {
                $summaryMsg .= " {$failedCount} failed to deliver.";
            }

            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode([
                'success' => $sentCount > 0,
                'message' => $summaryMsg,
                'sent_count' => $sentCount,
                'skipped_count' => $skippedCount,
                'failed_count' => $failedCount,
                'errors' => $details
            ]);
            exit;
        } catch (\Throwable $e) {
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode(['success' => false, 'message' => 'Bulk email error: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Bulk delete payslips
     */
    public function bulkDelete()
    {
        header('Content-Type: application/json');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $input = file_get_contents('php://input');
        $payload = json_decode($input, true);
        $payslipIds = $payload['payslip_ids'] ?? [];

        if (empty($payslipIds) || !is_array($payslipIds)) {
            echo json_encode(['success' => false, 'message' => 'No payslips selected for deletion.']);
            exit;
        }

        $payslipIds = array_filter(array_map('intval', $payslipIds));
        if (empty($payslipIds)) {
            echo json_encode(['success' => false, 'message' => 'Invalid payslip selection.']);
            exit;
        }

        $deletedCount = 0;
        $this->db->begin_transaction();
        try {
            foreach ($payslipIds as $id) {
                // Do not delete paid payslips
                $chk = $this->db->query("SELECT status FROM payslips WHERE id = $id LIMIT 1");
                if ($chk && $row = $chk->fetch_assoc()) {
                    if ($row['status'] === 'paid') {
                        continue;
                    }
                }
                $this->paymentModel->delete($id);
                $deletedCount++;
            }
            $this->db->commit();

            echo json_encode([
                'success' => true,
                'message' => "Successfully deleted {$deletedCount} payslip(s)."
            ]);
            exit;
        } catch (\Throwable $e) {
            $this->db->rollback();
            echo json_encode(['success' => false, 'message' => 'Bulk deletion failed: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * HRM V2 Suite Entry Point: Renders 100% identical Payroll Workplace inside HRM V2 Crystal Glass UI,
     * reading attendance STRICTLY from local ERP `attendances` table (ZERO Tipsoi API calls).
     */
    public function hrmV2Workspace()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $v2Helper = __DIR__ . '/../helpers/hrm_v2_helper.php';
        if (file_exists($v2Helper)) {
            require_once $v2Helper;
        }
        if (function_exists('hrmV2Can') && !hrmV2Can(['HRM V2: Payroll Manage', 'HRM V2: Payroll Approve', 'HRM V2: Payroll Disburse'])) {
            if (function_exists('setError')) {
                setError('Access denied: Payroll Workplace permission required.');
            }
            header('Location: ' . ($GLOBALS['base_url'] ?? '') . '/hrm-v2/self-service');
            exit;
        }
        $this->hrmV2Mode = true;
        $GLOBALS['hrm_v2_glass_page'] = true;
        return $this->workspace();
    }

    /**
     * HRM V2 Pure Local-DB Attendance Sync for a Payroll Project (ZERO Tipsoi API calls).
     * Reads strictly from local `attendances` table and persists into `attendance_monthly_update`.
     */
    public function apiSyncProjectAttendanceFromLocalDb()
    {
        header('Content-Type: application/json');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $v2Helper = __DIR__ . '/../helpers/hrm_v2_helper.php';
        if (file_exists($v2Helper)) {
            require_once $v2Helper;
        }
        $isAuthorized = (function_exists('hrmV2Can') && hrmV2Can(['HRM V2: Payroll Manage', 'HRM V2: Payroll Approve', 'HRM V2: Payroll Disburse']))
            || in_array((int) ($_SESSION['user']['role_id'] ?? 0), [1, 3, 4, 20, 30, 33, 35], true);
        if (!$isAuthorized) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
            exit;
        }

        $projectId = (int) ($_POST['project_id'] ?? ($_GET['project_id'] ?? 0));
        if ($projectId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Valid Payroll Project ID is required.']);
            exit;
        }

        $pStmt = $this->db->prepare("SELECT * FROM payroll_projects WHERE id = ? LIMIT 1");
        $pStmt->bind_param('i', $projectId);
        $pStmt->execute();
        $proj = $pStmt->get_result()->fetch_assoc();
        $pStmt->close();
        if (!$proj) {
            echo json_encode(['success' => false, 'message' => 'Payroll project not found.']);
            exit;
        }

        $range = $this->resolveProjectCycleRange($proj);
        $startDate = $range['start'];
        $endDate   = $range['end'];

        // Aggregate strictly from local `attendances` table
        $attByEmp = [];
        $attByOff = [];
        $q = $this->db->prepare("
            SELECT employee_id, office_id,
                   SUM(CASE WHEN is_present = 1 THEN 1 ELSE 0 END) AS p_cnt,
                   SUM(CASE WHEN is_absent = 1 THEN 1 ELSE 0 END) AS a_cnt,
                   SUM(CASE WHEN is_leave = 1 THEN 1 ELSE 0 END) AS lv_cnt,
                   SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END) AS lt_cnt
            FROM attendances
            WHERE attendance_date BETWEEN ? AND ?
            GROUP BY employee_id, office_id
        ");
        if ($q) {
            $q->bind_param('ss', $startDate, $endDate);
            $q->execute();
            $rs = $q->get_result();
            while ($r = $rs->fetch_assoc()) {
                $eid = (int) ($r['employee_id'] ?? 0);
                $oid = strtolower(trim((string) ($r['office_id'] ?? '')));
                $bucket = [
                    'p'  => (float) ($r['p_cnt'] ?? 0),
                    'a'  => (float) ($r['a_cnt'] ?? 0),
                    'lv' => (float) ($r['lv_cnt'] ?? 0),
                    'lt' => (int) ($r['lt_cnt'] ?? 0),
                ];
                if ($eid > 0) {
                    if (!isset($attByEmp[$eid])) $attByEmp[$eid] = ['p' => 0, 'a' => 0, 'lv' => 0, 'lt' => 0];
                    $attByEmp[$eid]['p']  += $bucket['p'];
                    $attByEmp[$eid]['a']  += $bucket['a'];
                    $attByEmp[$eid]['lv'] += $bucket['lv'];
                    $attByEmp[$eid]['lt'] += $bucket['lt'];
                }
                if ($oid !== '') {
                    if (!isset($attByOff[$oid])) $attByOff[$oid] = ['p' => 0, 'a' => 0, 'lv' => 0, 'lt' => 0];
                    $attByOff[$oid]['p']  += $bucket['p'];
                    $attByOff[$oid]['a']  += $bucket['a'];
                    $attByOff[$oid]['lv'] += $bucket['lv'];
                    $attByOff[$oid]['lt'] += $bucket['lt'];
                }
            }
            $q->close();
        }

        $syncedCount = 0;
        $empsRes = $this->db->query("SELECT id, employee_id FROM employees WHERE deleted_at IS NULL");
        $updStmt = $this->db->prepare("
            INSERT INTO attendance_monthly_update
                (payroll_project_id, employee_id, tipsoi_present, tipsoi_absent, tipsoi_leave, tipsoi_late, final_late, deduction, late_unpaid_absent_days, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                tipsoi_present = VALUES(tipsoi_present),
                tipsoi_absent  = VALUES(tipsoi_absent),
                tipsoi_leave   = VALUES(tipsoi_leave),
                tipsoi_late    = VALUES(tipsoi_late),
                final_late     = VALUES(final_late),
                deduction      = VALUES(deduction),
                late_unpaid_absent_days = VALUES(late_unpaid_absent_days),
                updated_at     = NOW()
        ");
        if ($empsRes && $updStmt) {
            while ($e = $empsRes->fetch_assoc()) {
                $eid = (int) $e['id'];
                $oid = strtolower(trim((string) ($e['employee_id'] ?? '')));
                $m = $attByEmp[$eid] ?? ($oid !== '' ? ($attByOff[$oid] ?? null) : null);
                if (!$m) continue;
                $ded = (float) floor($m['lt'] / 3);
                $unpaid = round($m['a'] + $ded, 2);
                $updStmt->bind_param('iidddiidd', $projectId, $eid, $m['p'], $m['a'], $m['lv'], $m['lt'], $m['lt'], $ded, $unpaid);
                if ($updStmt->execute()) {
                    $syncedCount++;
                }
            }
            $updStmt->close();
        }

        echo json_encode([
            'success' => true,
            'message' => "Synced attendance for {$syncedCount} employees strictly from local ERP database ({$startDate} to {$endDate}).",
            'count'   => $syncedCount,
        ]);
        exit;
    }

    public function workspace()
    {
        // Current month/year
        $currentYear = date('Y');
        $currentMonth = date('m');

        // GET param use, fallback to current month/year
        $selectedYear = isset($_GET['year']) && $_GET['year'] !== 'undefined' && $_GET['year'] !== '' ? $_GET['year'] : $currentYear;
        $selectedMonth = isset($_GET['month']) && $_GET['month'] !== 'undefined' && $_GET['month'] !== '' ? str_pad($_GET['month'], 2, '0', STR_PAD_LEFT) : $currentMonth;
        $selectedProject = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== 'undefined' ? $_GET['payroll_project_id'] : '';

        // If custom date range supplied in GET, initialize them upfront
        $targetStartDate = (!empty($_GET['from_date']) && $_GET['from_date'] !== 'undefined') ? $_GET['from_date'] : '';
        $targetEndDate = (!empty($_GET['to_date']) && $_GET['to_date'] !== 'undefined') ? $_GET['to_date'] : '';
        $filterType = (isset($_GET['filter_type']) && $_GET['filter_type'] === 'custom') || (!empty($targetStartDate) && !empty($targetEndDate)) ? 'custom' : 'monthly';

        // If project selected, fetch project date to ensure year/month/effective dates are synchronized with the project
        $selectedProjectData = null;
        if ($selectedProject) {
            $projQuery = $this->db->query('SELECT * FROM payroll_projects WHERE id = ' . (int) $selectedProject);
            if ($projQuery && $projData = $projQuery->fetch_assoc()) {
                $selectedProjectData = $projData;
                $resolved = $this->resolveProjectCycleRange($projData);
                $filterType = $resolved['filter_type'];
                $targetStartDate = $resolved['start'];
                $targetEndDate = $resolved['end'];
                $selectedYear = sprintf('%04d', (int) $resolved['year']);
                $selectedMonth = sprintf('%02d', (int) $resolved['month']);
            }
        }

        // Ensure `special_allowance` column exists on `payslips` table
        $colChk = $this->db->query("SHOW COLUMNS FROM payslips LIKE 'special_allowance'");
        if ($colChk && $colChk->num_rows === 0) {
            $this->db->query("ALTER TABLE payslips ADD COLUMN special_allowance DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER house_rent_allowance");
        }

        // If no Payroll Project is selected, do NOT auto-select a saved project:
        // show unedited attendance data from the ERP `attendances` table for the chosen Month/Custom Range.
        if (empty($selectedProject)) {
            $selectedMealPid = isset($_GET['meal_project_id']) && $_GET['meal_project_id'] !== '' && $_GET['meal_project_id'] !== 'undefined' ? (int) $_GET['meal_project_id'] : 0;
            if ($selectedMealPid > 0) {
                $mpChk = $this->db->query('SELECT from_date, to_date FROM meal_projects WHERE id = ' . $selectedMealPid);
                if ($mpChk && $mpR = $mpChk->fetch_assoc()) {
                    if (empty($targetStartDate) && !empty($mpR['from_date']) && !empty($mpR['to_date'])) {
                        $targetStartDate = $mpR['from_date'];
                        $targetEndDate   = $mpR['to_date'];
                        $filterType      = 'custom';
                    }
                }
            }
        }

        if (empty($selectedYear)) {
            $selectedYear = $currentYear;
        }
        if (empty($selectedMonth)) {
            $selectedMonth = $currentMonth;
        }
        if (empty($targetStartDate) || empty($targetEndDate)) {
            $cRange = $this->getPayrollCycleDates((int) $selectedYear, (int) $selectedMonth);
            $targetStartDate = $cRange['start'];
            $targetEndDate = $cRange['end'];
        }

        // Fetch dynamic payslip items
        $items = $this->payslipItemModel->getAll();  // returns id, name, type etc.

        $projectRes = $this->db->query('SELECT * FROM payroll_projects ORDER BY id DESC');
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        $escapedTargetStart = $this->db->real_escape_string($targetStartDate);
        $escapedTargetEnd = $this->db->real_escape_string($targetEndDate);

        // Only link saved project/override records when a Payroll Project is explicitly selected
        $matchingProjIds = [];
        if (!empty($selectedProject)) {
            $matchingProjIds[] = (int) $selectedProject;
            $rangeProjId = $this->resolvePayrollProjectForRange($targetStartDate, $targetEndDate, false);
            if ($rangeProjId > 0 && !in_array($rangeProjId, $matchingProjIds, true)) {
                $matchingProjIds[] = $rangeProjId;
            }
        }
        $matchingProjInSql = !empty($matchingProjIds) ? implode(',', array_map('intval', $matchingProjIds)) : '0';

        // Build an exhaustive query joining payslips, employees, departments, designations
        $query = '
        SELECT p.*, e.id as real_emp_id_fk,
               e.full_name, e.employee_id as emp_id, e.email, e.workplace, 
               e.joining_date, e.resign_date, e.account_holder_name, e.account_number, e.bank_name,
               e.gross_salary as emp_gross, e.basic_salary as emp_basic,
               e.deleted_at, e.designation_id as emp_designation_id,
               e.per_meal_amount, e.is_meal_deduction, e.per_meal_percentage,
               dept.name as department_name, desg.name as designation_name,
               p.late_unpaid_absent_days as saved_late_unpaid_absent_days,
               p.unpaid_absent_amount as saved_unpaid_absent_amount,
               override_att.tipsoi_present, override_att.tipsoi_absent, override_att.tipsoi_leave, override_att.tipsoi_late,
               override_att.late_unpaid_absent_days as att_late_unpaid_absent_days,
               override_att.deduction as att_deduction,
               override_att.final_late as att_final_late,
               override_att.update_at as att_updated_at
        FROM employees e
        LEFT JOIN departments dept ON e.department_id = dept.id
        LEFT JOIN designations desg ON e.designation_id = desg.id
        LEFT JOIN payslips p ON e.id = p.employee_id 
            ' . ($selectedProject ? ' AND p.payroll_project_id = ' . (int) $selectedProject : ' AND p.payroll_project_id = 0') . '
        LEFT JOIN (
            SELECT amu.employee_id, amu.present as tipsoi_present, amu.absent as tipsoi_absent, amu.leave_days as tipsoi_leave, amu.late as tipsoi_late, amu.deduction, amu.final_late, amu.late_unpaid_absent_days, amu.update_at
            FROM attendance_monthly_update amu
            INNER JOIN (
                SELECT employee_id, MAX(id) as max_id
                FROM attendance_monthly_update
                WHERE payroll_project_id IN (' . $matchingProjInSql . ')
                GROUP BY employee_id
            ) latest_amu ON amu.id = latest_amu.max_id
        ) override_att ON e.id = override_att.employee_id
        WHERE e.deleted_at IS NULL
          AND (
              p.id IS NOT NULL 
              OR (
                  (LOWER(TRIM(COALESCE(e.employee_status, \'\'))) = \'active\' OR (e.resign_date IS NOT NULL AND CAST(e.resign_date AS CHAR) != \'0000-00-00\' AND e.resign_date >= \'' . $escapedTargetStart . '\'))
                  AND (e.joining_date IS NULL OR CAST(e.joining_date AS CHAR) = \'0000-00-00\' OR e.joining_date <= \'' . $escapedTargetEnd . '\')
                  AND (e.resign_date IS NULL OR CAST(e.resign_date AS CHAR) = \'0000-00-00\' OR e.resign_date >= \'' . $escapedTargetStart . '\')
              )
          )
        ORDER BY e.employee_id ASC 
    ';

        // Fetch all meal projects (newest first)
        $meal_projects = [];
        $mProjRes = $this->db->query('SELECT id, name, standard_meal_amount, from_date, to_date, payroll_project_id FROM meal_projects ORDER BY id DESC, from_date DESC');
        if ($mProjRes) {
            while ($mp = $mProjRes->fetch_assoc()) {
                $meal_projects[] = $mp;
            }
        }

        // Determine active/selected meal project automatically by project link or date range
        $selectedMealProjectId = isset($_GET['meal_project_id']) && $_GET['meal_project_id'] !== '' && $_GET['meal_project_id'] !== 'undefined' ? (int) $_GET['meal_project_id'] : 0;
        $activeMealProject = null;

        // Priority 1: Check if any meal project is explicitly linked to selected payroll_project_id
        if ($selectedProject) {
            foreach ($meal_projects as $mp) {
                if (!empty($mp['payroll_project_id']) && (int) $mp['payroll_project_id'] === (int) $selectedProject) {
                    $activeMealProject = $mp;
                    $selectedMealProjectId = (int) $mp['id'];
                    break;
                }
            }
        }

        // Priority 2: Exact timeframe match with targetStartDate and targetEndDate
        if (!$activeMealProject && !empty($targetStartDate) && !empty($targetEndDate)) {
            foreach ($meal_projects as $mp) {
                if ($mp['from_date'] === $targetStartDate && $mp['to_date'] === $targetEndDate) {
                    $activeMealProject = $mp;
                    $selectedMealProjectId = (int) $mp['id'];
                    break;
                }
            }
        }

        // Priority 3: Smart auto-detect based on timeframe overlap (e.g. Sep 26 - Oct 25)
        if (!$activeMealProject && !empty($targetStartDate) && !empty($targetEndDate)) {
            foreach ($meal_projects as $mp) {
                if ($mp['from_date'] <= $targetEndDate && $mp['to_date'] >= $targetStartDate) {
                    $activeMealProject = $mp;
                    $selectedMealProjectId = (int) $mp['id'];
                    break;
                }
            }
        }

        // Priority 4: If explicit GET param was passed
        if (!$activeMealProject && $selectedMealProjectId > 0) {
            foreach ($meal_projects as $mp) {
                if ((int) $mp['id'] === $selectedMealProjectId) {
                    $activeMealProject = $mp;
                    break;
                }
            }
        }

        // Priority 5: Auto-provision matching Meal Project if not found for target dates
        if (!$activeMealProject && !empty($targetStartDate) && !empty($targetEndDate)) {
            require_once dirname(__DIR__) . '/models/MealProject.php';
            $mProjModel = new MealProject($this->db);
            $projName = !empty($selectedProjectData['name']) ? $selectedProjectData['name'] : null;
            $activeMealProject = $mProjModel->getOrCreateCycleForRange($targetStartDate, $targetEndDate, $projName, $selectedProject, true);
            if ($activeMealProject) {
                $selectedMealProjectId = (int)$activeMealProject['id'];
                $meal_projects = $mProjModel->getAll();
            }
        }

        // Fallback: only if no specific date range was requested, pick the latest meal project if exists
        if (!$activeMealProject && empty($targetStartDate) && empty($targetEndDate) && !empty($meal_projects)) {
            $activeMealProject = $meal_projects[0];
            $selectedMealProjectId = (int) $activeMealProject['id'];
        }

        // Auto-save the link in DB if not yet set
        if ($selectedProject && !empty($activeMealProject['id']) && empty($activeMealProject['payroll_project_id'])) {
            $matchedMid = (int) $activeMealProject['id'];
            $this->db->query("UPDATE meal_projects SET payroll_project_id = " . (int)$selectedProject . " WHERE id = $matchedMid");
        }

        // Pre-fetch tracked meal counts from meal_records for this active meal project
        $mealCountsByEmp = [];
        if ($activeMealProject) {
            $mPid = (int) $activeMealProject['id'];
            if (!class_exists('MealRecord')) {
                $mrPath = dirname(__DIR__) . '/models/MealRecord.php';
                if (file_exists($mrPath)) {
                    require_once $mrPath;
                }
            }
            if (class_exists('MealRecord')) {
                $mrModel = new MealRecord($this->db);
                if (!$mrModel->hasConsumedRecords($mPid)) {
                    $mrModel->syncAttendanceWithMealRecords($mPid);
                }
            }
            $mealStmt = $this->db->prepare('
                SELECT employee_id, COUNT(*) as meal_count 
                FROM meal_records 
                WHERE meal_project_id = ? AND is_consumed = 1 
                GROUP BY employee_id
            ');
            if ($mealStmt) {
                $mealStmt->bind_param('i', $mPid);
                $mealStmt->execute();
                $mealRes = $mealStmt->get_result();
                if ($mealRes) {
                    while ($mRow = $mealRes->fetch_assoc()) {
                        $mealCountsByEmp[(int) $mRow['employee_id']] = (int) $mRow['meal_count'];
                    }
                }
                $mealStmt->close();
            }
        }

        $res = false;
        try {
            $res = $this->db->query($query);
        } catch (\Throwable $pqe) {
            error_log('PayrollController::workspace primary query exception: ' . $pqe->getMessage());
            $res = false;
        }
        if (!$res) {
            error_log('PayrollController::workspace primary query error: ' . $this->db->error);
            $fallbackQuery = "
                SELECT e.id as real_emp_id_fk, NULL as id,
                       e.full_name, e.employee_id as emp_id, e.email, e.workplace,
                       e.joining_date, e.resign_date, e.account_holder_name, e.account_number, e.bank_name,
                       e.gross_salary as emp_gross, e.basic_salary as emp_basic,
                       e.deleted_at, e.per_meal_amount, e.is_meal_deduction, e.per_meal_percentage,
                       dept.name as department_name, desg.name as designation_name,
                       NULL as saved_late_unpaid_absent_days, NULL as saved_unpaid_absent_amount,
                       NULL as tipsoi_present, NULL as tipsoi_absent, NULL as tipsoi_leave, NULL as tipsoi_late,
                       NULL as att_late_unpaid_absent_days, NULL as att_deduction, NULL as att_final_late, NULL as att_updated_at
                FROM employees e
                LEFT JOIN departments dept ON e.department_id = dept.id
                LEFT JOIN designations desg ON e.designation_id = desg.id
                WHERE e.deleted_at IS NULL
                  AND (LOWER(TRIM(COALESCE(e.employee_status, ''))) = 'active' OR (e.resign_date IS NOT NULL AND CAST(e.resign_date AS CHAR) != '0000-00-00' AND e.resign_date >= '$escapedTargetStart'))
                  AND (e.joining_date IS NULL OR CAST(e.joining_date AS CHAR) = '0000-00-00' OR e.joining_date <= '$escapedTargetEnd')
                ORDER BY e.employee_id ASC
            ";
            try {
                $res = $this->db->query($fallbackQuery);
            } catch (\Throwable $fqe) {
                error_log('PayrollController::workspace fallback query exception: ' . $fqe->getMessage());
                $res = false;
            }
            if (!$res) {
                $minimalFallbackQuery = "
                    SELECT e.id as real_emp_id_fk, NULL as id,
                           e.full_name, e.employee_id as emp_id, e.email, e.workplace,
                           e.joining_date, NULL as resign_date, e.account_holder_name, e.account_number, e.bank_name,
                           e.gross_salary as emp_gross, e.basic_salary as emp_basic,
                           NULL as deleted_at, 0 as per_meal_amount, 1 as is_meal_deduction, 100 as per_meal_percentage,
                           dept.name as department_name, desg.name as designation_name,
                           NULL as saved_late_unpaid_absent_days, NULL as saved_unpaid_absent_amount,
                           NULL as tipsoi_present, NULL as tipsoi_absent, NULL as tipsoi_leave, NULL as tipsoi_late,
                           NULL as att_late_unpaid_absent_days, NULL as att_deduction, NULL as att_final_late, NULL as att_updated_at
                    FROM employees e
                    LEFT JOIN departments dept ON e.department_id = dept.id
                    LEFT JOIN designations desg ON e.designation_id = desg.id
                    WHERE LOWER(TRIM(COALESCE(e.employee_status, ''))) = 'active'
                    ORDER BY e.employee_id ASC
                ";
                try {
                    $res = $this->db->query($minimalFallbackQuery);
                } catch (\Throwable $mfqe) {
                    error_log('PayrollController::workspace minimal fallback query exception: ' . $mfqe->getMessage());
                }
            }
        }
        $payslips = [];
        if ($res) {
            // Pre-fetch employee_salary_items for initial fallback
            $configuredItems = [];
            $esQuery = $this->db->query('SELECT employee_id, payslip_item_id, amount FROM employee_salary_items');
            if ($esQuery) {
                while ($esRow = $esQuery->fetch_assoc()) {
                    $configuredItems[$esRow['employee_id']][$esRow['payslip_item_id']] = (float) $esRow['amount'];
                }
            }

            if (!class_exists('AdvanceSalary')) {
                require_once __DIR__ . '/../models/AdvanceSalary.php';
            }
            $advanceSalaryModel = new AdvanceSalary($this->db);
            $advanceSalaryItemId = null;
            $lunchItemId = null;
            $absentItemId = null;
            foreach ($items as $i) {
                $iNameLc = strtolower(trim($i['name'] ?? ''));
                $iTypeLc = strtolower(trim($i['type'] ?? ''));
                if ($iNameLc === 'advance salary') {
                    $advanceSalaryItemId = (int) $i['id'];
                } elseif ($iTypeLc === 'deduction' && ($lunchItemId === null) && (strpos($iNameLc, 'lunch') !== false || strpos($iNameLc, 'meal') !== false)) {
                    $lunchItemId = (int) $i['id'];
                } elseif ($iTypeLc === 'deduction' && ($absentItemId === null) && (strpos($iNameLc, 'absent') !== false || strpos($iNameLc, 'lwp') !== false)) {
                    $absentItemId = (int) $i['id'];
                }
            }
            $monthStr = $selectedYear && $selectedMonth ? $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) : date('Y-m');

            // Batch pre-fetch all payslip_details in ONE single query (High performance: avoids 200+ N+1 queries)
            $allPayslipDetails = [];
            if ($selectedProject) {
                $pdRes = $this->db->query("
                    SELECT pd.payslip_id, pd.payslip_item_id, pd.amount 
                    FROM payslip_details pd
                    JOIN payslips p ON pd.payslip_id = p.id
                    WHERE p.payroll_project_id = " . (int)$selectedProject
                );
                if ($pdRes) {
                    while ($pdRow = $pdRes->fetch_assoc()) {
                        $allPayslipDetails[(int)$pdRow['payslip_id']][(int)$pdRow['payslip_item_id']] = (float)$pdRow['amount'];
                    }
                }
            }

            // Pre-fetch ERP `attendances` table summary for the active date range ($targetStartDate to $targetEndDate)
            // In HRM V2 mode, ALWAYS read strictly from local `attendances` DB table (ZERO Tipsoi API calls!)
            $erpAttByEmpId = [];
            $erpAttByOfficeId = [];
            if (!empty($targetStartDate) && !empty($targetEndDate)) {
                if ($this->hrmV2Mode) {
                    try {
                        $locStmt = $this->db->prepare("
                            SELECT employee_id, office_id,
                                   SUM(CASE WHEN is_present = 1 THEN 1 ELSE 0 END) AS p_cnt,
                                   SUM(CASE WHEN is_absent = 1 THEN 1 ELSE 0 END) AS a_cnt,
                                   SUM(CASE WHEN is_leave = 1 THEN 1 ELSE 0 END) AS lv_cnt,
                                   SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END) AS lt_cnt
                            FROM attendances
                            WHERE attendance_date BETWEEN ? AND ?
                            GROUP BY employee_id, office_id
                        ");
                        if ($locStmt) {
                            $locStmt->bind_param('ss', $targetStartDate, $targetEndDate);
                            $locStmt->execute();
                            $locRs = $locStmt->get_result();
                            while ($lr = $locRs->fetch_assoc()) {
                                $pCnt  = (float) ($lr['p_cnt'] ?? 0);
                                $aCnt  = (float) ($lr['a_cnt'] ?? 0);
                                $lvCnt = (float) ($lr['lv_cnt'] ?? 0);
                                $ltCnt = (int) ($lr['lt_cnt'] ?? 0);
                                $dedDays = floor($ltCnt / 3);
                                $totalUnpaidDays = round($aCnt + $dedDays, 2);
                                $entry = [
                                    'present' => $pCnt,
                                    'absent'  => $aCnt,
                                    'leave'   => $lvCnt,
                                    'late'    => $ltCnt,
                                    'deduction' => $dedDays,
                                    'late_unpaid_absent_days' => $totalUnpaidDays,
                                ];
                                $eid = (int) ($lr['employee_id'] ?? 0);
                                if ($eid > 0) {
                                    $erpAttByEmpId[$eid] = $entry;
                                }
                                $offId = strtolower(trim((string) ($lr['office_id'] ?? '')));
                                if ($offId !== '') {
                                    $erpAttByOfficeId[$offId] = $entry;
                                    if (ctype_digit($offId)) {
                                        $erpAttByOfficeId[(string) ((int) $offId)] = $entry;
                                    }
                                }
                            }
                            $locStmt->close();
                        }
                    } catch (\Throwable $e) {
                        // Non-fatal fallback
                    }
                } else {
                    try {
                        if (!class_exists('ExternalApiService')) {
                            require_once __DIR__ . '/../services/ExternalApiService.php';
                        }
                        $attApiService = new ExternalApiService($this->db);
                        $attSyncRes = $attApiService->syncAndGetAttendanceFromDb($targetStartDate, $targetEndDate, false);
                        if (!empty($attSyncRes['success']) && !empty($attSyncRes['data']) && is_array($attSyncRes['data'])) {
                            foreach ($attSyncRes['data'] as $attEmp) {
                                $summ = $attEmp['summary'] ?? [];
                                $pCnt = (float) ($summ['totalPresent'] ?? 0);
                                $aCnt = (float) ($summ['totalAbsent'] ?? 0);
                                $lvCnt = (float) ($summ['totalLeave'] ?? 0);
                                $ltCnt = (int) ($summ['totalLateEntry'] ?? 0);
                                $dedDays = floor($ltCnt / 3);
                                $totalUnpaidDays = round($aCnt + $dedDays, 2);

                                $entry = [
                                    'present' => $pCnt,
                                    'absent' => $aCnt,
                                    'leave' => $lvCnt,
                                    'late' => $ltCnt,
                                    'deduction' => $dedDays,
                                    'late_unpaid_absent_days' => $totalUnpaidDays
                                ];

                                if (!empty($attEmp['erpEmployeeId'])) {
                                    $erpAttByEmpId[(int) $attEmp['erpEmployeeId']] = $entry;
                                }
                                $offId = strtolower(trim((string) ($attEmp['employeeOfficeId'] ?? '')));
                                if ($offId !== '') {
                                    $erpAttByOfficeId[$offId] = $entry;
                                    if (ctype_digit($offId)) {
                                        $erpAttByOfficeId[(string) ((int) $offId)] = $entry;
                                    }
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        // Non-fatal fallback
                    }
                }
            }

            $payslipMonthDate = sprintf('%04d-%02d-01', (int) $selectedYear, (int) $selectedMonth);
            $cycleStartDt = new \DateTime($targetStartDate);
            $cycleEndDt   = new \DateTime($targetEndDate);
            $cycleTotalDays = max(1, (int) $cycleStartDt->diff($cycleEndDt)->days + 1);
            $standardMealRate = isset($activeMealProject['standard_meal_amount']) && $activeMealProject['standard_meal_amount'] > 0
                ? (float) $activeMealProject['standard_meal_amount']
                : 120.00;

            while ($row = $res->fetch_assoc()) {
                $pid = (int) $row['id'];
                $empId = (int) $row['real_emp_id_fk'];
                $empOfficeKey = strtolower(trim((string) ($row['emp_id'] ?? '')));
                $erpAtt = $erpAttByEmpId[$empId]
                    ?? ($erpAttByOfficeId[$empOfficeKey] ?? (ctype_digit($empOfficeKey) ? ($erpAttByOfficeId[(string) ((int) $empOfficeKey)] ?? null) : null));

                if ($erpAtt) {
                    if ($row['tipsoi_present'] === null) {
                        $row['tipsoi_present'] = $erpAtt['present'];
                    }
                    if ($row['tipsoi_absent'] === null) {
                        $row['tipsoi_absent'] = $erpAtt['absent'];
                    }
                    if ($row['tipsoi_leave'] === null) {
                        $row['tipsoi_leave'] = $erpAtt['leave'];
                    }
                    if ($row['tipsoi_late'] === null) {
                        $row['tipsoi_late'] = $erpAtt['late'];
                    }
                    $row['erp_att_late_unpaid_absent_days'] = $erpAtt['late_unpaid_absent_days'];
                }

                $mealPct = (isset($row['per_meal_percentage']) && $row['per_meal_percentage'] !== '' && (float) $row['per_meal_percentage'] >= 0) ? (float) $row['per_meal_percentage'] : 100.00;
                if ($mealPct == 100.00 && !empty($row['per_meal_amount']) && (float) $row['per_meal_amount'] > 0 && (float) $row['per_meal_amount'] != $standardMealRate) {
                    $effectiveMealRate = (float) $row['per_meal_amount'];
                } else {
                    $effectiveMealRate = max(0, round($standardMealRate * ($mealPct / 100), 2));
                }

                $resignClean = (!empty($row['resign_date']) && $row['resign_date'] !== '0000-00-00')
                    ? substr(trim((string) $row['resign_date']), 0, 10)
                    : ((!empty($row['deleted_at']) && $row['deleted_at'] !== '0000-00-00') ? substr(trim((string) $row['deleted_at']), 0, 10) : null);
                $serviceDays = $this->computeServiceDays($targetStartDate, $targetEndDate, $row['joining_date'] ?? null, $resignClean);
                $gross = (float) ($row['emp_gross'] ?? 0);
                $daily = $cycleTotalDays > 0 ? ($gross / $cycleTotalDays) : 0.0;
                $serviceGross = ($serviceDays < $cycleTotalDays && $daily > 0) ? round($serviceDays * $daily, 2) : $gross;
                $row['service_days'] = $serviceDays;
                $row['resolved_resign_date'] = $resignClean;

                $details = [];
                if ($pid > 0) {
                    $details = $allPayslipDetails[$pid] ?? [];
                    // Keep Meal Count, Subsidized Lunch, Cycle Days & Effective Days synchronized on draft project rows
                    if (!empty($selectedProject) && ($row['status'] ?? 'draft') !== 'paid') {
                        $liveMealCount = (!empty($activeMealProject) && isset($mealCountsByEmp[$empId]))
                            ? (float) $mealCountsByEmp[$empId]
                            : (float) ($row['meal_count'] ?? 0);
                        $liveSubLunch  = !empty($activeMealProject)
                            ? round($liveMealCount * $effectiveMealRate, 2)
                            : (float) ($row['subsidized_lunch'] ?? 0);
                        $savedMealCnt  = (float) ($row['meal_count'] ?? 0);
                        $savedSubLunch = (float) ($row['subsidized_lunch'] ?? 0);
                        $savedCycleDays = (int) ($row['cycle_days'] ?? 0);
                        $savedUnpaidDays = (float) ($row['late_unpaid_absent_days'] ?? 0);
                        $liveEffDays   = max(0, round($serviceDays - $savedUnpaidDays, 2));
                        $savedEffDays  = isset($row['effective_days']) && $row['effective_days'] !== null ? (float) $row['effective_days'] : -1.0;

                        $extraEarn = (float) ($row['special_allowance'] ?? 0)
                                   + (float) ($row['arrears_earning'] ?? 0)
                                   + (float) ($row['duty_allowance'] ?? 0)
                                   + (float) ($row['punctuality_bonus'] ?? 0)
                                   + (float) ($row['overtime'] ?? 0);
                        $liveTotEarn = round($serviceGross + $extraEarn, 2);
                        $savedTotEarn = (float) ($row['total_earning'] ?? 0);

                        $cycleMismatch = ($savedCycleDays !== $cycleTotalDays);
                        $effMismatch   = (abs($savedEffDays - $liveEffDays) > 0.009);
                        $earnMismatch  = (abs($savedTotEarn - $liveTotEarn) > 0.009);
                        $mealMismatch  = !empty($activeMealProject) && (abs($savedMealCnt - $liveMealCount) > 0.009 || abs($savedSubLunch - $liveSubLunch) > 0.009);

                        if ($cycleMismatch || $effMismatch || $earnMismatch || $mealMismatch) {
                            $advSal    = (float) ($row['advance_salary'] ?? 0);
                            $unpaidAmt = $cycleMismatch
                                ? round($savedUnpaidDays * $daily, 2)
                                : (float) ($row['unpaid_absent_amount'] ?? 0);
                            $arrDed    = (float) ($row['arrears_deduction'] ?? 0);
                            $othDed    = (float) ($row['others_deduction'] ?? 0);
                            $taxAmt    = (float) ($row['tax'] ?? 0);
                            $newTotalDed  = round($advSal + $liveSubLunch + $unpaidAmt + $arrDed + $othDed + $taxAmt, 2);
                            $newNetSalary = max(0, round($liveTotEarn - $newTotalDed, 2));

                            $hasBank = !empty(trim((string) ($row['account_number'] ?? '')));
                            $oldBank = (float) ($row['bank_amount'] ?? 0);
                            $oldCash = (float) ($row['cash_amount'] ?? 0);
                            if ($hasBank) {
                                if ($oldBank > 0 && $oldCash > 0) {
                                    $newBank = min($newNetSalary, $oldBank);
                                    $newCash = max(0, round($newNetSalary - $newBank, 2));
                                } elseif ($oldCash > 0 && $oldBank <= 0) {
                                    $newBank = 0.00;
                                    $newCash = $newNetSalary;
                                } else {
                                    $newBank = $newNetSalary;
                                    $newCash = 0.00;
                                }
                            } else {
                                $newBank = 0.00;
                                $newCash = $newNetSalary;
                            }

                            $this->db->query(sprintf(
                                "UPDATE payslips SET meal_count = %.2f, subsidized_lunch = %.2f, unpaid_absent_amount = %.2f, total_earning = %.2f, total_deduction = %.2f, net_salary = %.2f, bank_amount = %.2f, cash_amount = %.2f, effective_days = %.2f, cycle_days = %d WHERE id = %d",
                                $liveMealCount,
                                $liveSubLunch,
                                $unpaidAmt,
                                $liveTotEarn,
                                $newTotalDed,
                                $newNetSalary,
                                $newBank,
                                $newCash,
                                $liveEffDays,
                                $cycleTotalDays,
                                $pid
                            ));
                            if ($lunchItemId) {
                                $this->db->query(sprintf("DELETE FROM payslip_details WHERE payslip_id = %d AND payslip_item_id = %d", $pid, $lunchItemId));
                                if ($liveSubLunch > 0) {
                                    $this->db->query(sprintf("INSERT INTO payslip_details (payslip_id, payslip_item_id, amount) VALUES (%d, %d, %.2f)", $pid, $lunchItemId, $liveSubLunch));
                                    $details[$lunchItemId] = $liveSubLunch;
                                } else {
                                    unset($details[$lunchItemId]);
                                }
                            }
                            if ($absentItemId) {
                                $this->db->query(sprintf("DELETE FROM payslip_details WHERE payslip_id = %d AND payslip_item_id = %d", $pid, $absentItemId));
                                if ($unpaidAmt > 0) {
                                    $this->db->query(sprintf("INSERT INTO payslip_details (payslip_id, payslip_item_id, amount) VALUES (%d, %d, %.2f)", $pid, $absentItemId, $unpaidAmt));
                                    $details[$absentItemId] = $unpaidAmt;
                                } else {
                                    unset($details[$absentItemId]);
                                }
                            }
                            $row['meal_count']                 = $liveMealCount;
                            $row['subsidized_lunch']           = $liveSubLunch;
                            $row['unpaid_absent_amount']       = $unpaidAmt;
                            $row['saved_unpaid_absent_amount'] = $unpaidAmt;
                            $row['total_earning']              = $liveTotEarn;
                            $row['total_deduction']            = $newTotalDed;
                            $row['net_salary']                 = $newNetSalary;
                            $row['bank_amount']                = $newBank;
                            $row['cash_amount']                = $newCash;
                            $row['effective_days']             = $liveEffDays;
                            $row['cycle_days']                 = $cycleTotalDays;
                        }
                    }
                } else {
                    // Fallback to configured defaults if payslip is not yet saved
                    if (isset($configuredItems[$empId])) {
                        $details = $configuredItems[$empId];
                    }

                    $monthlyAdvance = 0.00;
                    if ($advanceSalaryItemId) {
                        $monthlyAdvance = (float) $advanceSalaryModel->getMonthlyDeductionAmount($empId, $monthStr);
                        if ($monthlyAdvance > 0) {
                            $details[$advanceSalaryItemId] = $monthlyAdvance;
                        }
                    }

                    // When a Payroll Project IS selected, automatically snapshot Attendance + Meal Tracker data into `payslips`
                    // so the project immediately persists its initial data in `payslips` and subsequent edits update `payslips`.
                    if (!empty($selectedProject)) {
                        $projIdInt = (int) $selectedProject;
                        $desgId = !empty($row['emp_designation_id']) ? (int) $row['emp_designation_id'] : null;
                        $basic = (float) ($row['emp_basic'] ?? 0);
                        if ($gross > 0 && ($basic <= 0 || abs(($basic * 2.0) - $gross) > 1.0)) {
                            $basic = round($gross * 0.50, 2);
                        }

                        $recAllow  = round($basic * 0.10, 2);
                        $convAllow = round($basic * 0.10, 2);
                        $medAllow  = round($basic * 0.30, 2);
                        $hrAllow   = round($basic * 0.50, 2);

                        if (isset($row['att_late_unpaid_absent_days']) && $row['att_late_unpaid_absent_days'] !== null) {
                            $unpaidDays = (float) $row['att_late_unpaid_absent_days'];
                        } elseif (isset($row['erp_att_late_unpaid_absent_days'])) {
                            $unpaidDays = (float) $row['erp_att_late_unpaid_absent_days'];
                        } else {
                            $unpaidDays = (float) ($row['tipsoi_absent'] ?? 0);
                        }
                        $unpaidAmt  = round($unpaidDays * $daily, 2);
                        $empEffDays = max(0, round($serviceDays - $unpaidDays, 2));

                        $initMealCount = isset($mealCountsByEmp[$empId]) ? (float) $mealCountsByEmp[$empId] : 0.00;
                        $initSubLunch  = round($initMealCount * $effectiveMealRate, 2);

                        $initTotalEarning   = $serviceGross;
                        $initTotalDeduction = round($monthlyAdvance + $initSubLunch + $unpaidAmt, 2);
                        $initNetSalary      = max(0, round($initTotalEarning - $initTotalDeduction, 2));

                        $hasBank   = !empty(trim((string) ($row['account_number'] ?? '')));
                        $payMethod = $hasBank ? 'bank' : 'cash';
                        $initBank  = $hasBank ? $initNetSalary : 0.00;
                        $initCash  = $hasBank ? 0.00 : $initNetSalary;
                        $initStat  = 'draft';
                        $emptyStr  = '';
                        $zeroVal   = 0.00;
                        $zeroInt   = 0;

                        $initStmt = $this->db->prepare('INSERT INTO payslips (employee_id, payroll_project_id, designation_id, payment_method, payslip_month, status, total_earning, total_deduction, net_salary, salary_hold, bank_amount, cash_amount, late_unpaid_absent_days, remarks, attendance_remarks, is_excluded, recreation_allowance, conveyance_allowance, medical_allowance, house_rent_allowance, special_allowance, advance_salary, meal_count, subsidized_lunch, unpaid_absent_amount, arrears_deduction, others_deduction, punctuality_bonus, overtime, arrears_earning, duty_allowance, tax, effective_days, cycle_days) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        if ($initStmt) {
                            $initStmt->bind_param(
                                'iiisssdddsdddssidddddddddddddddddi',
                                $empId,
                                $projIdInt,
                                $desgId,
                                $payMethod,
                                $payslipMonthDate,
                                $initStat,
                                $initTotalEarning,
                                $initTotalDeduction,
                                $initNetSalary,
                                $emptyStr,
                                $initBank,
                                $initCash,
                                $unpaidDays,
                                $emptyStr,
                                $emptyStr,
                                $zeroInt,
                                $recAllow,
                                $convAllow,
                                $medAllow,
                                $hrAllow,
                                $zeroVal,
                                $monthlyAdvance,
                                $initMealCount,
                                $initSubLunch,
                                $unpaidAmt,
                                $zeroVal,
                                $zeroVal,
                                $zeroVal,
                                $zeroVal,
                                $zeroVal,
                                $zeroVal,
                                $zeroVal,
                                $empEffDays,
                                $cycleTotalDays
                            );
                            if ($initStmt->execute()) {
                                $newPid = (int) $initStmt->insert_id;
                                $row['id']                            = $newPid;
                                $row['payroll_project_id']            = $projIdInt;
                                $row['payment_method']                = $payMethod;
                                $row['payslip_month']                 = $payslipMonthDate;
                                $row['status']                        = $initStat;
                                $row['total_earning']                 = $initTotalEarning;
                                $row['total_deduction']               = $initTotalDeduction;
                                $row['net_salary']                    = $initNetSalary;
                                $row['bank_amount']                   = $initBank;
                                $row['cash_amount']                   = $initCash;
                                $row['late_unpaid_absent_days']       = $unpaidDays;
                                $row['saved_late_unpaid_absent_days'] = $unpaidDays;
                                $row['unpaid_absent_amount']          = $unpaidAmt;
                                $row['saved_unpaid_absent_amount']    = $unpaidAmt;
                                $row['recreation_allowance']          = $recAllow;
                                $row['conveyance_allowance']          = $convAllow;
                                $row['medical_allowance']             = $medAllow;
                                $row['house_rent_allowance']          = $hrAllow;
                                $row['special_allowance']             = 0.00;
                                $row['advance_salary']                = $monthlyAdvance;
                                $row['meal_count']                    = $initMealCount;
                                $row['subsidized_lunch']              = $initSubLunch;
                                $row['effective_days']                = $empEffDays;
                                $row['cycle_days']                    = $cycleTotalDays;
                                $row['is_excluded']                   = 0;
                            }
                            $initStmt->close();
                        }
                    }
                }

                $row['dynamic_details'] = $details;
                $payslips[] = $row;
            }
        }

        // Check for active employees without a valid joining_date so project creation can warn/block (MySQL 8.0 NO_ZERO_DATE safe)
        $missingJoiningDateEmployees = [];
        try {
            $missingJoinRes = $this->db->query("
                SELECT e.id, e.employee_id, e.full_name, d.name as department_name, desg.name as designation_name
                FROM employees e
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN designations desg ON e.designation_id = desg.id
                WHERE e.employee_status = 'active'
                  AND e.deleted_at IS NULL
                  AND (e.joining_date IS NULL OR TRIM(CAST(e.joining_date AS CHAR)) = '' OR CAST(e.joining_date AS CHAR) = '0000-00-00')
                ORDER BY e.employee_id ASC
            ");
            if ($missingJoinRes) {
                while ($mjRow = $missingJoinRes->fetch_assoc()) {
                    $missingJoiningDateEmployees[] = $mjRow;
                }
            }
        } catch (\Throwable $mje) {
            error_log('PayrollController::workspace missingJoinRes warning: ' . $mje->getMessage());
        }

        $this->view('payrolls/payslips/workspace', [
            'current_route' => $this->hrmV2Mode ? 'hrm-v2/payroll' : 'payroll-workspace',
            'page_title' => $this->hrmV2Mode ? 'HRM V2 - Payroll Workplace' : 'Payroll Workplace',
            'isHrmV2Mode' => $this->hrmV2Mode,
            'payslips' => $payslips,
            'items' => $items,
            'selectedProject' => $selectedProject,
            'filterType' => $filterType,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'payroll_projects' => $payroll_projects,
            'meal_projects' => $meal_projects,
            'activeMealProject' => $activeMealProject,
            'selectedMealProjectId' => $selectedMealProjectId,
            'mealCountsByEmp' => $mealCountsByEmp,
            'selectedFromDate' => $targetStartDate,
            'selectedToDate' => $targetEndDate,
            'cycleTotalDays' => $cycleTotalDays ?? max(1, (int) (new \DateTime($targetStartDate))->diff(new \DateTime($targetEndDate))->days + 1),
            'missingJoiningDateEmployees' => $missingJoiningDateEmployees
        ]);
    }

    public function storePayrollProject()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Release session lock early so concurrent requests or tabs are never blocked
        session_write_close();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Block project creation if any active employee has no joining_date set (MySQL 8.0 NO_ZERO_DATE safe)
            $missingJoinCheck = false;
            try {
                $missingJoinCheck = $this->db->query("
                    SELECT employee_id, full_name
                    FROM employees
                    WHERE employee_status = 'active'
                      AND deleted_at IS NULL
                      AND (joining_date IS NULL OR TRIM(CAST(joining_date AS CHAR)) = '' OR CAST(joining_date AS CHAR) = '0000-00-00')
                    ORDER BY employee_id ASC
                ");
            } catch (\Throwable $mjce) {
                error_log('PayrollController::storePayrollProject missingJoinCheck warning: ' . $mjce->getMessage());
            }
            if ($missingJoinCheck && $missingJoinCheck->num_rows > 0) {
                $missingNames = [];
                while ($mRow = $missingJoinCheck->fetch_assoc()) {
                    $missingNames[] = $mRow['full_name'] . ' (ID: ' . ($mRow['employee_id'] ?: 'N/A') . ')';
                }
                $listStr = addslashes(implode(', ', array_slice($missingNames, 0, 5)));
                if (count($missingNames) > 5) {
                    $listStr .= ' and ' . (count($missingNames) - 5) . ' more';
                }
                echo "<script>alert('Cannot create Payroll Project! Following active employee(s) do not have a Joining Date set: {$listStr}. Please set their Joining Date first.'); window.location.href='{$GLOBALS['base_url']}/payroll-workspace';</script>";
                exit;
            }

            $rawName = isset($_POST['name']) ? trim($_POST['name']) : '';
            $name = $this->db->real_escape_string($rawName);
            $project_type = isset($_POST['project_type']) ? $_POST['project_type'] : 'monthly';
            $rawDate = isset($_POST['date']) ? trim($_POST['date']) : '';
            $rawStart = isset($_POST['start_date']) ? trim($_POST['start_date']) : '';
            $rawEnd = isset($_POST['end_date']) ? trim($_POST['end_date']) : '';

            $is_custom = ($project_type === 'custom') ? 1 : 0;

            if (empty($rawName)) {
                echo "<script>alert('Project name is required.'); window.location.href='{$GLOBALS['base_url']}/payroll-workspace';</script>";
                exit;
            }
            if ($is_custom && (empty($rawStart) || empty($rawEnd))) {
                echo "<script>alert('Start date and end date are required for custom projects.'); window.location.href='{$GLOBALS['base_url']}/payroll-workspace';</script>";
                exit;
            }
            if (!$is_custom && empty($rawDate)) {
                echo "<script>alert('Project date is required for monthly projects.'); window.location.href='{$GLOBALS['base_url']}/payroll-workspace';</script>";
                exit;
            }

            if ($is_custom) {
                // For custom projects (e.g. 26th Oct to 25th Nov), derive canonical month from end_date (closing month)
                $rawDate = date('Y-m', strtotime($rawEnd ?: $rawStart));
            } else {
                // For monthly projects, persist the 26th-to-25th cycle dates explicitly in start_date & end_date
                $mParts = explode('-', $rawDate);
                if (count($mParts) >= 2) {
                    $cRange = $this->getPayrollCycleDates((int) $mParts[0], (int) $mParts[1]);
                    $rawStart = $cRange['start'];
                    $rawEnd   = $cRange['end'];
                }
            }

            $date = $this->db->real_escape_string($rawDate);
            $start_date = $this->db->real_escape_string($rawStart);
            $end_date = $this->db->real_escape_string($rawEnd);

            $stmt = $this->db->prepare('INSERT INTO payroll_projects (name, date, is_custom_date, start_date, end_date) VALUES (?, ?, ?, ?, ?)');

            if (!$stmt) {
                echo "<script>alert('Database error: Failed to prepare statement.'); window.location.href='{$GLOBALS['base_url']}/payroll-workspace';</script>";
                exit;
            }

            $stmt->bind_param('ssiss', $rawName, $rawDate, $is_custom, $rawStart, $rawEnd);

            if ($stmt->execute()) {
                $newProjId = $stmt->insert_id;
                $stmt->close();

                // Auto-link or auto-create matching Meal Project based on date range
                $meal_project_id = !empty($_POST['meal_project_id']) ? (int) $_POST['meal_project_id'] : 0;
                $checkStart = $rawStart;
                $checkEnd   = $rawEnd;

                try {
                    if ($newProjId > 0 && !empty($checkStart) && !empty($checkEnd)) {
                        require_once dirname(__DIR__) . '/models/MealProject.php';
                        $mProjModel = new MealProject($this->db);
                        $autoMeal = $mProjModel->getOrCreateCycleForRange($checkStart, $checkEnd, $rawName, $newProjId, true);
                        if ($autoMeal) {
                            $meal_project_id = (int)$autoMeal['id'];
                        }
                    }

                    if ($meal_project_id > 0 && $newProjId > 0) {
                        $this->db->query("UPDATE meal_projects SET payroll_project_id = $newProjId WHERE id = $meal_project_id");
                    }

                    // Sync project attendance using local DB cache first ($forceRefresh = false) so creation never hangs
                    if ($newProjId > 0) {
                        $this->syncProjectAttendanceFromTipsoi($newProjId, false);
                    }
                } catch (\Throwable $syncErr) {
                    error_log("storePayrollProject auto-sync warning: " . $syncErr->getMessage());
                }

                if (!headers_sent()) {
                    header("Location: {$GLOBALS['base_url']}/payroll-workspace?payroll_project_id={$newProjId}");
                    exit;
                }
                echo "<script>window.location.href='{$GLOBALS['base_url']}/payroll-workspace?payroll_project_id={$newProjId}';</script>";
                exit;
            } else {
                $stmt->close();
                echo "<script>alert('Failed to create project.'); window.location.href='{$GLOBALS['base_url']}/payroll-workspace';</script>";
                exit;
            }
        }
    }

    /**
     * Delete Payroll Project and cleanly cascade-delete all its associated records across related tables
     * Accessible by Management / Admin / HR roles
     */
    public function deletePayrollProject()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        $isManagement = in_array($roleId, [1, 3, 4, 20, 30, 33, 35]) 
                     || strpos($roleName, 'admin') !== false 
                     || strpos($roleName, 'management') !== false 
                     || strpos($roleName, 'hr') !== false;

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
                  || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)
                  || (isset($_POST['is_ajax']) && $_POST['is_ajax'] == '1');

        if (!$isManagement) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Unauthorized: Only Management or Admin can delete Payroll Projects.']);
                exit;
            }
            if (function_exists('setError')) setError('Unauthorized action: Only Management or Admin can delete Payroll Projects.');
            header("Location: {$GLOBALS['base_url']}/payroll-workspace");
            exit;
        }

        $projectId = (int)($_POST['project_id'] ?? ($_GET['id'] ?? 0));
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
                echo json_encode(['success' => false, 'message' => 'Valid Payroll Project ID is required.']);
                exit;
            }
            if (function_exists('setError')) setError('Valid Payroll Project ID is required.');
            header("Location: {$GLOBALS['base_url']}/payroll-workspace");
            exit;
        }

        $pRes = $this->db->query("SELECT id, name FROM payroll_projects WHERE id = {$projectId} LIMIT 1");
        if (!$pRes || !($project = $pRes->fetch_assoc())) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Payroll project not found.']);
                exit;
            }
            if (function_exists('setError')) setError('Payroll project not found.');
            header("Location: {$GLOBALS['base_url']}/payroll-workspace");
            exit;
        }

        $projectName = $project['name'];

        $this->db->begin_transaction();
        try {
            // 1. Unlink advance deductions so advance salaries are preserved
            $this->db->query("
                UPDATE advance_salaries 
                SET deducted_payslip_id = NULL 
                WHERE deducted_payslip_id IN (
                    SELECT id FROM payslips WHERE payroll_project_id = {$projectId}
                )
            ");

            // 2. Delete payslip details
            $this->db->query("
                DELETE pd FROM payslip_details pd 
                INNER JOIN payslips p ON pd.payslip_id = p.id 
                WHERE p.payroll_project_id = {$projectId}
            ");

            // 3. Delete payslips
            $this->db->query("DELETE FROM payslips WHERE payroll_project_id = {$projectId}");

            // 4. Delete attendance monthly overrides
            $this->db->query("DELETE FROM attendance_monthly_update WHERE payroll_project_id = {$projectId}");

            // 5. Unlink meal projects (preserving meal tracker records)
            $this->db->query("UPDATE meal_projects SET payroll_project_id = NULL WHERE payroll_project_id = {$projectId}");

            // 6. Delete payroll project
            $this->db->query("DELETE FROM payroll_projects WHERE id = {$projectId}");

            $this->db->commit();

            $msg = "Payroll Project '{$projectName}' and all related data (payslips, calculations, attendance records) have been successfully deleted.";
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => $msg]);
                exit;
            }
            if (function_exists('setSuccess')) setSuccess($msg);
            header("Location: {$GLOBALS['base_url']}/payroll-workspace");
            exit;
        } catch (\Throwable $e) {
            $this->db->rollback();
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Error deleting payroll project: ' . $e->getMessage()]);
                exit;
            }
            if (function_exists('setError')) setError('Error deleting payroll project: ' . $e->getMessage());
            header("Location: {$GLOBALS['base_url']}/payroll-workspace");
            exit;
        }
    }

        public function salaryHold()
    {
        return $this->salaryHoldPage();
    }

    public function exportSalaryHoldPDF()
    {
        $currentYear = date('Y');
        $currentMonth = date('m');

        $selectedProject = !empty($_GET['payroll_project_id']) ? (int) $_GET['payroll_project_id'] : (!empty($_GET['project_id']) ? (int) $_GET['project_id'] : 0);
        $selectedYear = (!empty($_GET['year'])) ? (int) $_GET['year'] : (int) $currentYear;
        $selectedMonth = (!empty($_GET['month'])) ? (int) $_GET['month'] : (int) $currentMonth;

        $projectName = '';
        if ($selectedProject > 0) {
            $pStmt = $this->db->prepare('SELECT name, date FROM payroll_projects WHERE id = ?');
            $pStmt->bind_param('i', $selectedProject);
            $pStmt->execute();
            $pRes = $pStmt->get_result();
            if ($pRow = $pRes->fetch_assoc()) {
                $projectName = $pRow['name'];
                if (empty($_GET['year']) || empty($_GET['month'])) {
                    if (!empty($pRow['date'])) {
                        $pDateParts = explode('-', $pRow['date']);
                        if (count($pDateParts) >= 2) {
                            $selectedYear = (int) $pDateParts[0];
                            $selectedMonth = (int) $pDateParts[1];
                        }
                    }
                }
            }
            $pStmt->close();
        }

        if ($selectedProject > 0) {
            $stmt = $this->db->prepare("
                SELECT p.id, p.payslip_month, p.net_salary, p.total_earning, p.salary_hold, p.remarks,
                       e.full_name, e.employee_id as emp_id, e.gross_salary,
                       dept.name as department_name, desg.name as designation_name
                FROM payslips p
                JOIN employees e ON p.employee_id = e.id
                LEFT JOIN departments dept ON e.department_id = dept.id
                LEFT JOIN designations desg ON e.designation_id = desg.id
                WHERE p.payroll_project_id = ?
                  AND LOWER(TRIM(p.salary_hold)) = 'hold'
                ORDER BY e.employee_id ASC
            ");
            $stmt->bind_param('i', $selectedProject);
        } else {
            $stmt = $this->db->prepare("
                SELECT p.id, p.payslip_month, p.net_salary, p.total_earning, p.salary_hold, p.remarks,
                       e.full_name, e.employee_id as emp_id, e.gross_salary,
                       dept.name as department_name, desg.name as designation_name
                FROM payslips p
                JOIN employees e ON p.employee_id = e.id
                LEFT JOIN departments dept ON e.department_id = dept.id
                LEFT JOIN designations desg ON e.designation_id = desg.id
                WHERE YEAR(p.payslip_month) = ?
                  AND MONTH(p.payslip_month) = ?
                  AND LOWER(TRIM(p.salary_hold)) = 'hold'
                ORDER BY e.employee_id ASC
            ");
            $stmt->bind_param('ii', $selectedYear, $selectedMonth);
        }

        $stmt->execute();
        $res = $stmt->get_result();
        $holds = [];
        $totalHeldAmount = 0.0;
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $heldAmt = floatval($row['net_salary'] > 0 ? $row['net_salary'] : ($row['gross_salary'] ?? 0));
                $row['effective_amount'] = $heldAmt;
                $totalHeldAmount += $heldAmt;
                $holds[] = $row;
            }
        }
        $stmt->close();

        $pdf = new \TCPDF('L', 'mm', 'A4');
        $pdf->SetCreator('TPHL ERP');
        $pdf->SetAuthor('HR Department');
        $pdf->SetTitle('Salary Hold Report');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();

        $pdf->SetFont('helvetica', '', 9);

        $monthName = date('F', mktime(0, 0, 0, $selectedMonth, 1));
        $projectLabel = !empty($projectName) ? 'Project: ' . htmlspecialchars($projectName) . ' | ' : '';

        $html = '
        <div style="text-align:center;">
            <h1 style="color:#078134; margin:0; font-size:22px;">The Premium Homes Ltd</h1>
            <h3 style="color:#28B463; margin:3px 0; font-size:15px;">Salary Hold Report</h3>
            <p style="font-size:11px; color:#555; margin:2px 0;">' . $projectLabel . 'Period: ' . $monthName . ' ' . $selectedYear . '</p>
            <p style="font-size:11px; margin:2px 0;"><b>Total Employees on Hold:</b> ' . count($holds) . ' &nbsp;&nbsp;|&nbsp;&nbsp; <b>Total Held Amount:</b> ৳ ' . number_format($totalHeldAmount, 2) . '</p>
        </div>
        <br><br>
        <table border="1" cellpadding="6" cellspacing="0" width="100%">
            <thead>
                <tr style="background-color:#078134; color:#ffffff; text-align:center; font-weight:bold; font-size:10px;">
                    <th width="6%">SL</th>
                    <th width="12%">Employee ID</th>
                    <th width="24%">Name</th>
                    <th width="18%">Department</th>
                    <th width="18%">Designation</th>
                    <th width="12%">Held Amount (৳)</th>
                    <th width="10%">Remarks</th>
                </tr>
            </thead>
            <tbody>';

        $sl = 1;
        if (empty($holds)) {
            $html .= '<tr><td colspan="7" style="text-align:center; padding:15px;"><b>No salary holds found for this period.</b></td></tr>';
        } else {
            foreach ($holds as $hold) {
                $html .= '<tr style="font-size:9px;">
                    <td width="6%" style="text-align:center;">' . $sl++ . '</td>
                    <td width="12%" style="text-align:center;">' . htmlspecialchars($hold['emp_id'] ?? '') . '</td>
                    <td width="24%"><b>' . htmlspecialchars($hold['full_name'] ?? '') . '</b></td>
                    <td width="18%">' . htmlspecialchars($hold['department_name'] ?? '-') . '</td>
                    <td width="18%">' . htmlspecialchars($hold['designation_name'] ?? '-') . '</td>
                    <td width="12%" style="text-align:right; color:#c0392b; font-weight:bold;">৳ ' . number_format($hold['effective_amount'] ?? 0, 2) . '</td>
                    <td width="10%" style="text-align:center;">' . htmlspecialchars($hold['remarks'] ?? '-') . '</td>
                </tr>';
            }
            $html .= '<tr style="background-color:#f2f4f4; font-weight:bold; font-size:10px;">
                <td colspan="5" style="text-align:right;">Total Held Amount:</td>
                <td style="text-align:right; color:#c0392b;">৳ ' . number_format($totalHeldAmount, 2) . '</td>
                <td></td>
            </tr>';
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');

        if (ob_get_length()) {
            ob_end_clean();
        }
        $filename = 'Salary_Hold_Report_' . (!empty($projectName) ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $projectName) . '_' : '') . $monthName . '_' . $selectedYear . '.pdf';
        $pdf->Output($filename, 'D');
        exit;
    }

    public function exportWorkspacePDF()
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $currentYear = date('Y');
        $currentMonth = date('m');

        $selectedYear = (!empty($_GET['year'])) ? $_GET['year'] : $currentYear;
        $selectedMonth = (!empty($_GET['month'])) ? $_GET['month'] : $currentMonth;

        $payrollProjectId = (int)($_POST['payroll_project_id'] ?? $_GET['payroll_project_id'] ?? 0);
        $projectName = trim($_POST['project_name'] ?? '');

        if (empty($projectName) && $payrollProjectId > 0) {
            $pQuery = $this->db->query("SELECT name, date FROM payroll_projects WHERE id = $payrollProjectId LIMIT 1");
            if ($pQuery && $pRow = $pQuery->fetch_assoc()) {
                $projectName = $pRow['name'];
                if (empty($_GET['year']) && !empty($pRow['date'])) {
                    $dp = explode('-', $pRow['date']);
                    if (count($dp) >= 2) {
                        $selectedYear = $dp[0];
                        $selectedMonth = $dp[1];
                    }
                }
            }
        }

        $monthName = date('F', mktime(0, 0, 0, (int)$selectedMonth, 1));

        // Setup PDF Generator
        $pdf = new \TCPDF('L', 'mm', 'A2', true, 'UTF-8', false);
        $pdf->SetCreator('TPHL ERP');
        $pdf->SetAuthor('Admin');
        $pdf->SetTitle('Payroll Workplace Report');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(8, 8, 8);
        $pdf->SetAutoPageBreak(TRUE, 10);
        $pdf->setFontSubsetting(false); // Subsetting disabled drastically reduces memory consumption & boosts speed
        $pdf->AddPage();
        $pdf->SetFont('helvetica', '', 6.5);

        // Check if custom POST data is set from the client-side
        if (!empty($_POST['table_data']) && !empty($_POST['table_headers'])) {
            $tableData = json_decode($_POST['table_data'], true) ?: [];
            $tableHeaders = json_decode($_POST['table_headers'], true) ?: [];
            $tableFooters = !empty($_POST['table_footers']) ? (json_decode($_POST['table_footers'], true) ?: []) : [];

            // Filter out redundant/cluttered columns in PDF so the sheet has clean breathing room
            $skipCols = ['email', 'id check', 'amount'];
            $keepIndices = [];
            foreach ($tableHeaders as $idx => $th) {
                $thClean = strtolower(trim($th));
                if (!in_array($thClean, $skipCols, true)) {
                    $keepIndices[] = $idx;
                }
            }

            // Calculate Executive Summary KPIs from tableData
            $kpiGross = 0.0;
            $kpiAdditions = 0.0;
            $kpiDeductions = 0.0;
            $kpiNetPayable = 0.0;
            $kpiBank = 0.0;
            $kpiCash = 0.0;

            foreach ($tableData as $row) {
                foreach ($tableHeaders as $cIdx => $hName) {
                    $hLow = strtolower(trim($hName));
                    $rawVal = (string)($row[$cIdx] ?? '0');
                    $numVal = (float)str_replace([',', '৳', 'TK', ' '], '', $rawVal);
                    if ($hLow === 'gross') $kpiGross += $numVal;
                    elseif ($hLow === 'total payable' || $hLow === 'net payable') $kpiNetPayable += $numVal;
                    elseif ($hLow === 'bank') $kpiBank += $numVal;
                    elseif ($hLow === 'cash') $kpiCash += $numVal;
                    elseif (in_array($hLow, ['absent amount', 'late deduction', 'half day deduction', 'other deduction', 'advance salary', 'ait/tax'], true)) {
                        $kpiDeductions += $numVal;
                    } elseif (in_array($hLow, ['overtime', 'arrear', 'car allowance', 'ta/da', 'eid bonus', 'boishakhi bonus', 'other bonus', 'salary adjustment'], true)) {
                        $kpiAdditions += $numVal;
                    }
                }
            }

            // Assign smart proportional widths (summing to 100%) and section groups for kept columns
            $rawWeights = [];
            $colGroups = [];
            $totalWeight = 0.0;

            foreach ($keepIndices as $idx) {
                $thLow = strtolower(trim($tableHeaders[$idx] ?? ''));
                $w = 2.4;
                $grp = 'NET & BANK PAYOUT';

                if ($thLow === 'sl') { $w = 1.3; $grp = 'EMPLOYEE INFO'; }
                elseif ($thLow === 'id') { $w = 1.9; $grp = 'EMPLOYEE INFO'; }
                elseif ($thLow === 'name') { $w = 5.4; $grp = 'EMPLOYEE INFO'; }
                elseif ($thLow === 'department') { $w = 4.2; $grp = 'EMPLOYEE INFO'; }
                elseif ($thLow === 'designation') { $w = 4.2; $grp = 'EMPLOYEE INFO'; }
                elseif ($thLow === 'workplace') { $w = 3.0; $grp = 'EMPLOYEE INFO'; }
                elseif (in_array($thLow, ['basic', 'house rent', 'medical', 'conveyance', 'gross', 'daily salary'], true)) {
                    $w = ($thLow === 'gross') ? 2.8 : 2.3;
                    $grp = 'SALARY & ALLOWANCES';
                } elseif (in_array($thLow, ['days', 'absent days', 'absent amount', 'late days', 'late deduction', 'half day', 'half day deduction', 'other deduction', 'advance salary', 'ait/tax'], true)) {
                    $w = (strpos($thLow, 'days') !== false || $thLow === 'half day') ? 1.7 : 2.3;
                    $grp = 'ATTENDANCE & DEDUCTIONS';
                } elseif (in_array($thLow, ['overtime', 'arrear', 'car allowance', 'ta/da', 'eid bonus', 'boishakhi bonus', 'other bonus', 'salary adjustment'], true)) {
                    $w = 2.2;
                    $grp = 'BONUSES & ADDITIONS';
                } elseif (in_array($thLow, ['joining date', 'tenure', 'salary cycle'], true)) {
                    $w = ($thLow === 'tenure') ? 3.2 : 2.5;
                    $grp = 'SERVICE & CYCLE';
                } elseif ($thLow === 'account name') {
                    $w = 4.6; $grp = 'NET & BANK PAYOUT';
                } elseif ($thLow === 'account no') {
                    $w = 4.2; $grp = 'NET & BANK PAYOUT';
                } elseif (strpos($thLow, 'remarks') !== false) {
                    $w = 3.8; $grp = 'NET & BANK PAYOUT';
                } elseif (in_array($thLow, ['total payable', 'bank', 'cash'], true)) {
                    $w = 2.8; $grp = 'NET & BANK PAYOUT';
                } elseif ($thLow === 'hold') {
                    $w = 1.9; $grp = 'NET & BANK PAYOUT';
                }

                $rawWeights[$idx] = $w;
                $colGroups[$idx] = $grp;
                $totalWeight += $w;
            }

            $colWidthsPct = [];
            $runningPct = 0.0;
            $lastKeepPos = count($keepIndices) - 1;
            foreach ($keepIndices as $pos => $idx) {
                if ($pos === $lastKeepPos) {
                    $colWidthsPct[$idx] = round(100.0 - $runningPct, 2);
                } else {
                    $pct = round(($rawWeights[$idx] / ($totalWeight ?: 1)) * 100.0, 2);
                    $colWidthsPct[$idx] = $pct;
                    $runningPct += $pct;
                }
            }

            // Build contiguous group spans for top band header
            $groupBands = [];
            foreach ($keepIndices as $idx) {
                $gName = $colGroups[$idx];
                $wPct = $colWidthsPct[$idx];
                $lastIdx = count($groupBands) - 1;
                if ($lastIdx >= 0 && $groupBands[$lastIdx]['name'] === $gName) {
                    $groupBands[$lastIdx]['colspan']++;
                    $groupBands[$lastIdx]['width'] += $wPct;
                } else {
                    $groupBands[] = ['name' => $gName, 'colspan' => 1, 'width' => $wPct];
                }
            }

            $groupColors = [
                'EMPLOYEE INFO'           => ['bg' => '#1e293b', 'th' => '#334155'],
                'SALARY & ALLOWANCES'     => ['bg' => '#065f46', 'th' => '#047857'],
                'ATTENDANCE & DEDUCTIONS' => ['bg' => '#991b1b', 'th' => '#b91c1c'],
                'BONUSES & ADDITIONS'     => ['bg' => '#1e40af', 'th' => '#1d4ed8'],
                'SERVICE & CYCLE'         => ['bg' => '#3730a3', 'th' => '#4338ca'],
                'NET & BANK PAYOUT'       => ['bg' => '#0f5132', 'th' => '#146c43'],
            ];

            $projectTitleStr = !empty($projectName) ? htmlspecialchars($projectName) : 'All Employees';
            $periodStr = htmlspecialchars($monthName . ' ' . $selectedYear);

            $html = '
            <table width="100%" cellpadding="4" cellspacing="0" border="0" style="margin-bottom: 4px;">
                <tr>
                    <td width="55%" style="background-color: #0f5132; color: #ffffff; padding: 8px 12px;">
                        <span style="font-size: 15px; font-weight: bold; letter-spacing: 0.5px;">THE PREMIUM HOMES LTD</span><br>
                        <span style="font-size: 9.5px; color: #d1e7dd;">PAYROLL WORKPLACE MASTER SHEET &bull; ' . strtoupper($projectTitleStr) . ' (' . strtoupper($periodStr) . ')</span>
                    </td>
                    <td width="45%" style="background-color: #146c43; color: #ffffff; text-align: right; padding: 8px 12px; font-size: 8.5px;">
                        <b>Payroll Period:</b> ' . $periodStr . ' &nbsp;|&nbsp; <b>Total Staff:</b> ' . count($tableData) . '<br>
                        <span style="color: #d1e7dd; font-size: 7.5px;">Generated on: ' . date('d M Y, h:i A') . '</span>
                    </td>
                </tr>
            </table>
            <table width="100%" cellpadding="4" cellspacing="2" border="0" style="margin-bottom: 6px;">
                <tr>
                    <td width="14%" style="background-color: #f8fafc; border: 1px solid #cbd5e1; text-align: center;">
                        <span style="font-size: 7px; color: #64748b; font-weight: bold;">EMPLOYEES</span><br>
                        <span style="font-size: 10px; color: #0f172a; font-weight: bold;">' . count($tableData) . ' Staff</span>
                    </td>
                    <td width="17%" style="background-color: #f0fdf4; border: 1px solid #bbf7d0; text-align: center;">
                        <span style="font-size: 7px; color: #166534; font-weight: bold;">TOTAL GROSS SALARY</span><br>
                        <span style="font-size: 10px; color: #15803d; font-weight: bold;">TK ' . number_format($kpiGross, 2) . '</span>
                    </td>
                    <td width="16%" style="background-color: #eff6ff; border: 1px solid #bfdbfe; text-align: center;">
                        <span style="font-size: 7px; color: #1e40af; font-weight: bold;">TOTAL ADDITIONS</span><br>
                        <span style="font-size: 10px; color: #1d4ed8; font-weight: bold;">+ TK ' . number_format($kpiAdditions, 2) . '</span>
                    </td>
                    <td width="16%" style="background-color: #fef2f2; border: 1px solid #fecaca; text-align: center;">
                        <span style="font-size: 7px; color: #991b1b; font-weight: bold;">TOTAL DEDUCTIONS</span><br>
                        <span style="font-size: 10px; color: #dc2626; font-weight: bold;">- TK ' . number_format($kpiDeductions, 2) . '</span>
                    </td>
                    <td width="19%" style="background-color: #ecfdf5; border: 1px solid #6ee7b7; text-align: center;">
                        <span style="font-size: 7px; color: #065f46; font-weight: bold;">NET PAYABLE SALARY</span><br>
                        <span style="font-size: 10.5px; color: #047857; font-weight: bold;">TK ' . number_format($kpiNetPayable, 2) . '</span>
                    </td>
                    <td width="18%" style="background-color: #f8fafc; border: 1px solid #cbd5e1; text-align: center;">
                        <span style="font-size: 7px; color: #334155; font-weight: bold;">BANK vs CASH SPLIT</span><br>
                        <span style="font-size: 8.5px; color: #0f172a; font-weight: bold;">Bank: ' . number_format($kpiBank, 0) . ' | Cash: ' . number_format($kpiCash, 0) . '</span>
                    </td>
                </tr>
            </table>
            <table border="1" cellpadding="2.5" cellspacing="0" width="100%" style="font-size: 6.5px; border-collapse: collapse; border-color: #cbd5e1;">
                <thead>
                    <tr style="color: #ffffff; text-align: center; font-weight: bold; font-size: 6.5px;">';

            foreach ($groupBands as $gb) {
                $gBg = $groupColors[$gb['name']]['bg'] ?? '#0f5132';
                $html .= '<th colspan="' . $gb['colspan'] . '" width="' . round($gb['width'], 2) . '%" style="background-color: ' . $gBg . '; color: #ffffff; text-align: center; font-weight: bold;">' . htmlspecialchars($gb['name']) . '</th>';
            }
            $html .= '</tr><tr style="color: #ffffff; text-align: center; font-weight: bold; font-size: 6.2px;">';

            foreach ($keepIndices as $idx) {
                $th = $tableHeaders[$idx] ?? '';
                $wPct = $colWidthsPct[$idx];
                $gName = $colGroups[$idx];
                $thBg = $groupColors[$gName]['th'] ?? '#146c43';
                $html .= '<th width="' . $wPct . '%" style="background-color: ' . $thBg . '; color: #ffffff; text-align: center;">' . htmlspecialchars($th) . '</th>';
            }
            $html .= '</tr></thead><tbody>';

            if (empty($tableData)) {
                $html .= '<tr><td colspan="' . count($keepIndices) . '" style="text-align: center; padding: 12px;"><b>No employees found for this period.</b></td></tr>';
            } else {
                foreach ($tableData as $rIdx => $row) {
                    $rowBg = ($rIdx % 2 === 1) ? '#f8fafc' : '#ffffff';
                    $html .= '<tr style="background-color: ' . $rowBg . ';">';
                    foreach ($keepIndices as $colIdx) {
                        $cell = $row[$colIdx] ?? '';
                        $th = $tableHeaders[$colIdx] ?? '';
                        $thLower = strtolower(trim($th));
                        $wPct = $colWidthsPct[$colIdx];
                        $align = 'center';
                        $cellStyle = 'color: #1e293b;';
                        $displayVal = trim((string)$cell);

                        if (strpos($thLower, 'name') !== false || strpos($thLower, 'department') !== false || strpos($thLower, 'designation') !== false || strpos($thLower, 'workplace') !== false || strpos($thLower, 'remarks') !== false) {
                            $align = 'left';
                            if ($thLower === 'name') {
                                $cellStyle = 'color: #0f172a; font-weight: bold;';
                            }
                        } elseif (in_array($thLower, ['basic', 'house rent', 'medical', 'conveyance', 'gross', 'daily salary', 'absent amount', 'late deduction', 'half day deduction', 'other deduction', 'advance salary', 'ait/tax', 'overtime', 'arrear', 'car allowance', 'ta/da', 'eid bonus', 'boishakhi bonus', 'other bonus', 'salary adjustment', 'total payable', 'bank', 'cash'], true)) {
                            $align = 'right';
                            $cleanNum = (float)str_replace([',', '৳', 'TK', ' '], '', $displayVal);
                            if (abs($cleanNum) < 0.005) {
                                $displayVal = '-';
                                $cellStyle = 'color: #94a3b8;';
                            } else {
                                $displayVal = number_format($cleanNum, 2);
                                if ($thLower === 'gross') {
                                    $cellStyle = 'background-color: #f0fdf4; color: #166534; font-weight: bold;';
                                } elseif ($thLower === 'total payable') {
                                    $cellStyle = 'background-color: #d1fae5; color: #065f46; font-weight: bold;';
                                } elseif ($thLower === 'bank') {
                                    $cellStyle = 'background-color: #eff6ff; color: #1e40af; font-weight: bold;';
                                } elseif ($thLower === 'cash') {
                                    $cellStyle = 'background-color: #fffbeb; color: #92400e; font-weight: bold;';
                                } elseif (in_array($thLower, ['absent amount', 'late deduction', 'half day deduction', 'other deduction', 'advance salary', 'ait/tax'], true)) {
                                    $cellStyle = 'color: #dc2626; font-weight: bold;';
                                }
                            }
                        } elseif ($thLower === 'hold') {
                            if (strtoupper($displayVal) === 'HOLD') {
                                $cellStyle = 'background-color: #fee2e2; color: #991b1b; font-weight: bold;';
                            } else {
                                $cellStyle = 'color: #15803d;';
                            }
                        }

                        $html .= '<td width="' . $wPct . '%" style="text-align: ' . $align . '; ' . $cellStyle . '">' . htmlspecialchars($displayVal) . '</td>';
                    }
                    $html .= '</tr>';
                }
            }
            $html .= '</tbody>';

            if (!empty($tableFooters) && count($tableFooters) === count($tableHeaders)) {
                $html .= '<tfoot><tr style="background-color: #e2e8f0; color: #0f172a; font-weight: bold; font-size: 6.5px;">';
                foreach ($keepIndices as $colIdx) {
                    $fcell = $tableFooters[$colIdx] ?? '';
                    $th = $tableHeaders[$colIdx] ?? '';
                    $thLower = strtolower(trim($th));
                    $wPct = $colWidthsPct[$colIdx];
                    $align = 'center';
                    $displayFoot = trim((string)$fcell);

                    if (strpos($thLower, 'name') !== false || strpos($thLower, 'department') !== false || strpos($thLower, 'designation') !== false) {
                        $align = 'left';
                    } elseif (in_array($thLower, ['basic', 'house rent', 'medical', 'conveyance', 'gross', 'daily salary', 'absent amount', 'late deduction', 'half day deduction', 'other deduction', 'advance salary', 'ait/tax', 'overtime', 'arrear', 'car allowance', 'ta/da', 'eid bonus', 'boishakhi bonus', 'other bonus', 'salary adjustment', 'total payable', 'bank', 'cash'], true)) {
                        $align = 'right';
                        $cleanFootNum = (float)str_replace([',', '৳', 'TK', ' '], '', $displayFoot);
                        $displayFoot = number_format($cleanFootNum, 2);
                    }
                    $html .= '<td width="' . $wPct . '%" style="text-align: ' . $align . '; background-color: #d1e7dd; color: #0f5132;">' . htmlspecialchars($displayFoot) . '</td>';
                }
                $html .= '</tr></tfoot>';
            }

            $html .= '</table>';

            $pdf->writeHTML($html, true, false, true, false, '');
            if (ob_get_length()) {
                ob_end_clean();
            }
            $pdfFilename = 'Payroll_Workspace_Report_' . (!empty($projectName) ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $projectName) . '_' : '') . $monthName . '_' . $selectedYear . '.pdf';
            $pdf->Output($pdfFilename, 'I');
            exit;
        }

        // ORIGINAL LOGIC FALLBACK
        $items = $this->payslipItemModel->getAll();

        $pdfRange = $this->getPayrollCycleDates((int) $selectedYear, (int) $selectedMonth);
        if ($payrollProjectId > 0) {
            $pRangeRes = $this->db->query("SELECT * FROM payroll_projects WHERE id = $payrollProjectId LIMIT 1");
            if ($pRangeRes && $pRangeRow = $pRangeRes->fetch_assoc()) {
                $pdfRange = $this->resolveProjectCycleRange($pRangeRow);
            }
        }
        $pdfStartDate = $pdfRange['start'];
        $pdfEndDate   = $pdfRange['end'];
        $pdfCycleDays = max(1, (int) ($pdfRange['days'] ?? 30));
        $escapedTargetStart = $this->db->real_escape_string($pdfStartDate);
        $escapedTargetEnd   = $this->db->real_escape_string($pdfEndDate);

        $query = "
            SELECT p.*, 
                   e.full_name, e.employee_id as emp_id, e.email, e.workplace, 
                   e.joining_date, e.resign_date, e.account_holder_name, e.account_number, e.bank_name,
                   e.gross_salary as emp_gross, e.basic_salary as emp_basic,
                   e.deleted_at,
                   e.per_meal_amount,
                   dept.name as department_name, desg.name as designation_name
            FROM payslips p
            LEFT JOIN employees e ON p.employee_id = e.id
            LEFT JOIN departments dept ON e.department_id = dept.id
            LEFT JOIN designations desg ON e.designation_id = desg.id
            WHERE e.deleted_at IS NULL " . ($payrollProjectId > 0 ? " AND p.payroll_project_id = $payrollProjectId" : " AND YEAR(p.payslip_month) = '$selectedYear' AND MONTH(p.payslip_month) = '$selectedMonth'") . "
            ORDER BY e.employee_id ASC
        ";

        $res = false;
        try {
            $res = $this->db->query($query);
        } catch (\Throwable $pqe) {
            error_log('PayrollController::workspace primary query exception: ' . $pqe->getMessage());
            $res = false;
        }
        if (!$res) {
            error_log('PayrollController::workspace primary query error: ' . $this->db->error);
            $fallbackQuery = "
                SELECT e.id as real_emp_id_fk, NULL as id,
                       e.full_name, e.employee_id as emp_id, e.email, e.workplace,
                       e.joining_date, e.resign_date, e.account_holder_name, e.account_number, e.bank_name,
                       e.gross_salary as emp_gross, e.basic_salary as emp_basic,
                       e.deleted_at, e.per_meal_amount, e.is_meal_deduction, e.per_meal_percentage,
                       dept.name as department_name, desg.name as designation_name,
                       NULL as saved_late_unpaid_absent_days, NULL as saved_unpaid_absent_amount,
                       NULL as tipsoi_present, NULL as tipsoi_absent, NULL as tipsoi_leave, NULL as tipsoi_late,
                       NULL as att_late_unpaid_absent_days, NULL as att_deduction, NULL as att_final_late, NULL as att_updated_at
                FROM employees e
                LEFT JOIN departments dept ON e.department_id = dept.id
                LEFT JOIN designations desg ON e.designation_id = desg.id
                WHERE e.deleted_at IS NULL
                  AND (LOWER(TRIM(COALESCE(e.employee_status, ''))) = 'active' OR (e.resign_date IS NOT NULL AND CAST(e.resign_date AS CHAR) != '0000-00-00' AND e.resign_date >= '$escapedTargetStart'))
                  AND (e.joining_date IS NULL OR CAST(e.joining_date AS CHAR) = '0000-00-00' OR e.joining_date <= '$escapedTargetEnd')
                ORDER BY e.employee_id ASC
            ";
            try {
                $res = $this->db->query($fallbackQuery);
            } catch (\Throwable $fqe) {
                error_log('PayrollController::workspace fallback query exception: ' . $fqe->getMessage());
                $res = false;
            }
            if (!$res) {
                $minimalFallbackQuery = "
                    SELECT e.id as real_emp_id_fk, NULL as id,
                           e.full_name, e.employee_id as emp_id, e.email, e.workplace,
                           e.joining_date, NULL as resign_date, e.account_holder_name, e.account_number, e.bank_name,
                           e.gross_salary as emp_gross, e.basic_salary as emp_basic,
                           NULL as deleted_at, 0 as per_meal_amount, 1 as is_meal_deduction, 100 as per_meal_percentage,
                           dept.name as department_name, desg.name as designation_name,
                           NULL as saved_late_unpaid_absent_days, NULL as saved_unpaid_absent_amount,
                           NULL as tipsoi_present, NULL as tipsoi_absent, NULL as tipsoi_leave, NULL as tipsoi_late,
                           NULL as att_late_unpaid_absent_days, NULL as att_deduction, NULL as att_final_late, NULL as att_updated_at
                    FROM employees e
                    LEFT JOIN departments dept ON e.department_id = dept.id
                    LEFT JOIN designations desg ON e.designation_id = desg.id
                    WHERE LOWER(TRIM(COALESCE(e.employee_status, ''))) = 'active'
                    ORDER BY e.employee_id ASC
                ";
                try {
                    $res = $this->db->query($minimalFallbackQuery);
                } catch (\Throwable $mfqe) {
                    error_log('PayrollController::workspace minimal fallback query exception: ' . $mfqe->getMessage());
                }
            }
        }
        $payslips = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $pid = (int) $row['id'];
                $detQuery = "SELECT payslip_item_id, amount FROM payslip_details WHERE payslip_id = $pid";
                $detRes = $this->db->query($detQuery);
                $details = [];
                if ($detRes) {
                    while ($drow = $detRes->fetch_assoc()) {
                        $details[$drow['payslip_item_id']] = (float) $drow['amount'];
                    }
                }
                $row['dynamic_details'] = $details;
                $payslips[] = $row;
            }
        }

        $projectTitleStr = !empty($projectName) ? ' &mdash; ' . htmlspecialchars($projectName) : '';
        $html = '
        <div style="text-align:center;">
            <h1 style="color:#078134;">The Premium Homes Ltd</h1>
            <h3 style="color:#28B463;">Payroll Workplace Report' . $projectTitleStr . ' (' . htmlspecialchars($monthName . ' ' . $selectedYear) . ')</h3>
            <p style="font-size:14px;"><b>Total Employees: </b> ' . count($payslips) . '</p>
        </div>
        <br>
        <table border="1" cellpadding="3" width="100%">
            <thead>
                <tr style="background-color:#078134; color:#ffffff; text-align:center; font-weight:bold;">
                    <th>SL</th>
                    <th>Department</th>
                    <th>Name</th>
                    <th>ID</th>
                    <th>Workplace</th>
                    <th>Designation</th>
                    <th>Basic Salary</th>';

        foreach ($items as $item) {
            if ($item['type'] === 'earning') {
                $html .= '<th>' . htmlspecialchars($item['name']) . '</th>';
            }
        }

        $html .= '
                    <th>Gross</th>
                    <th>Daily Salary</th>
                    <th>Advance Salary</th>
                    <th>Meal Count</th>
                    <th>Sub Lunch</th>
                    <th>L/U/A (Days)</th>
                    <th>L/U/A (Amt)</th>';

        foreach ($items as $item) {
            if ($item['type'] === 'deduction') {
                $lname = strtolower($item['name']);
                if (strpos($lname, 'advance') === false && strpos($lname, 'lunch') === false && strpos($lname, 'absent') === false) {
                    $html .= '<th>' . htmlspecialchars($item['name']) . '</th>';
                }
            }
        }

        $html .= '
                    <th>Punctuality Bonus</th>
                    <th>Overtime</th>
                    <th>Arrear</th>
                    <th>Other Allow</th>
                    <th>Joining Date</th>
                    <th>Resign Date</th>
                    <th>Eff. Days</th>
                    <th>Net Salary</th>
                    <th>Tax</th>
                    <th>Net Payable</th>
                    <th>Bank</th>
                    <th>Cash</th>
                    <th>A/C Name</th>
                    <th>A/C No</th>
                    <th>Amount</th>
                    <th>ID Check</th>
                </tr>
            </thead>
            <tbody>';

        $sl = 1;
        if (empty($payslips)) {
            $html .= '<tr><td colspan="30" style="text-align:center;"><b>No payslips found for this period.</b></td></tr>';
        }
        foreach ($payslips as $p) {
            $gross = (float) $p['emp_gross'];
            $basic = (float) $p['emp_basic'];
            $rowCycleDays = !empty($p['cycle_days']) ? (int) $p['cycle_days'] : $pdfCycleDays;
            $daily = $rowCycleDays > 0 ? ($gross / $rowCycleDays) : 0;
            $netSalary = (float) $p['net_salary'];
            $paymentMethod = strtolower($p['payment_method']);
            $bank = ($paymentMethod == 'bank' || $paymentMethod == 'bank transfer') ? $netSalary : 0;
            $cash = ($paymentMethod == 'cash') ? $netSalary : 0;

            $advanceSalary = 0;
            $mealCount = 0;
            $subsidizeLunch = 0;
            $unpaidAbsents = 0;
            $punctBonus = 0;
            $overtime = 0;
            $arrear = 0;
            $tax = 0;
            $otherAllow = 0;

            foreach ($items as $i) {
                $amt = isset($p['dynamic_details'][$i['id']]) ? (float) $p['dynamic_details'][$i['id']] : 0;
                $lname = strtolower($i['name']);
                if (strpos($lname, 'advance') !== false) {
                    $advanceSalary += $amt;
                }
                if (strpos($lname, 'lunch') !== false || strpos($lname, 'meal') !== false) {
                    $subsidizeLunch += $amt;
                    $perMeal = (float) ($p['per_meal_amount'] ?? 0);
                    if ($perMeal > 0 && $amt > 0) {
                        $mealCount = $amt / $perMeal;
                    }
                }
                if (strpos($lname, 'lwp') !== false || strpos($lname, 'absent') !== false) {
                    $unpaidAbsents += $amt;
                }
                if (strpos($lname, 'punctuality') !== false) {
                    $punctBonus += $amt;
                }
                if (strpos($lname, 'overtime') !== false) {
                    $overtime += $amt;
                }
                if (strpos($lname, 'arrear') !== false) {
                    $arrear += $amt;
                }
                if (strpos($lname, 'tax') !== false) {
                    $tax += $amt;
                }
                if (strpos($lname, 'duty') !== false || strpos($lname, 'food') !== false || strpos($lname, 'car') !== false) {
                    $otherAllow += $amt;
                }
            }

            $html .= '<tr style="text-align:center;">
                <td>' . $sl++ . '</td>
                <td>' . htmlspecialchars($p['department_name'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($p['full_name']) . '</td>
                <td>' . htmlspecialchars($p['emp_id']) . '</td>
                <td>' . htmlspecialchars($p['workplace'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($p['designation_name'] ?? 'N/A') . '</td>
                <td>' . number_format($basic, 2) . '</td>';

            foreach ($items as $item) {
                if ($item['type'] === 'earning') {
                    $val = 0;
                    $nameStr = strtolower($item['name']);
                    if (strpos($nameStr, 'recreation') !== false) {
                        $val = round($basic * 0.1, 2);
                    } elseif (strpos($nameStr, 'conveyance') !== false) {
                        $val = round($basic * 0.1, 2);
                    } elseif (strpos($nameStr, 'medical') !== false) {
                        $val = round($basic * 0.3, 2);
                    } elseif (strpos($nameStr, 'house rent') !== false) {
                        $val = round($basic * 0.5, 2);
                    } else {
                        $val = $p['dynamic_details'][$item['id']] ?? 0;
                    }
                    $html .= '<td>' . number_format($val, 2) . '</td>';
                }
            }

            $lwpDaysVal = isset($p['late_unpaid_absent_days']) ? (float) $p['late_unpaid_absent_days'] : ($daily > 0 ? round($unpaidAbsents / $daily, 2) : 0);
            if ($unpaidAbsents <= 0 && !empty($p['unpaid_absent_amount'])) {
                $unpaidAbsents = (float) $p['unpaid_absent_amount'];
            }

            $html .= '
                <td>' . number_format($gross, 2) . '</td>
                <td>' . number_format($daily, 2) . '</td>
                <td>' . number_format($advanceSalary, 2) . '</td>
                <td>' . $mealCount . '</td>
                <td>' . number_format($subsidizeLunch, 2) . '</td>
                <td>' . (floor($lwpDaysVal) == $lwpDaysVal ? (int) $lwpDaysVal : number_format($lwpDaysVal, 2)) . '</td>
                <td>' . number_format($unpaidAbsents, 2) . '</td>';

            foreach ($items as $item) {
                if ($item['type'] === 'deduction') {
                    $lname = strtolower($item['name']);
                    if (strpos($lname, 'advance') === false && strpos($lname, 'lunch') === false && strpos($lname, 'absent') === false) {
                        $html .= '<td>' . number_format($p['dynamic_details'][$item['id']] ?? 0, 2) . '</td>';
                    }
                }
            }

            $joinRaw = (!empty($p['joining_date']) && $p['joining_date'] !== '0000-00-00') ? $p['joining_date'] : null;
            $resignRaw = (!empty($p['resign_date']) && $p['resign_date'] !== '0000-00-00')
                ? $p['resign_date']
                : ((!empty($p['deleted_at']) && $p['deleted_at'] !== '0000-00-00') ? substr($p['deleted_at'], 0, 10) : null);
            $joinDate = $joinRaw ? date('d-M-y', strtotime($joinRaw)) : '';
            $resignDate = $resignRaw ? date('d-M-y', strtotime($resignRaw)) : '';

            $serviceDaysRow = $this->computeServiceDays($pdfStartDate, $pdfEndDate, $joinRaw, $resignRaw);
            $effDaysRow = (isset($p['effective_days']) && $p['effective_days'] !== null)
                ? (float) $p['effective_days']
                : max(0, round($serviceDaysRow - $lwpDaysVal, 2));
            $effDaysDisp = (floor($effDaysRow) == $effDaysRow) ? (int) $effDaysRow : number_format($effDaysRow, 2);

            $html .= '
                <td>' . ($punctBonus > 0 ? number_format($punctBonus, 2) : '0.00') . '</td>
                <td>' . ($overtime > 0 ? number_format($overtime, 2) : '0.00') . '</td>
                <td>' . ($arrear > 0 ? number_format($arrear, 2) : '0.00') . '</td>
                <td>' . ($otherAllow > 0 ? number_format($otherAllow, 2) : '0.00') . '</td>
                <td>' . ($joinDate ?: '&nbsp;') . '</td>
                <td>' . ($resignDate ?: '&nbsp;') . '</td>
                <td>' . $effDaysDisp . '</td>
                <td>' . number_format($netSalary, 2) . '</td>
                <td>' . number_format($tax, 2) . '</td>
                <td>' . number_format($netSalary, 2) . '</td>
                <td>' . number_format($bank, 2) . '</td>
                <td>' . number_format($cash, 2) . '</td>
                <td>' . (!empty($p['account_holder_name']) ? htmlspecialchars($p['account_holder_name']) : '&nbsp;') . '</td>
                <td>' . (!empty($p['account_number']) ? htmlspecialchars($p['account_number']) : '&nbsp;') . '</td>
                <td>' . number_format($bank, 2) . '</td>
                <td>&nbsp;</td>
            </tr>';
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');

        if (ob_get_length()) {
            ob_end_clean();
        }
        $filename = 'Payroll_Workspace_Report_' . (!empty($projectName) ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $projectName) . '_' : '') . $monthName . '_' . $selectedYear . '.pdf';
        $pdf->Output($filename, 'I');
        exit;
    }

    public function editPayrollProject($id)
    {
        $id = (int) $id;
        $projectRes = $this->db->query("SELECT * FROM payroll_projects WHERE id = $id");
        $project = $projectRes->fetch_assoc();

        if (!$project) {
            echo 'Project not found.';
            exit;
        }

        $this->view('payrolls/payslips/edit-payroll-project', [
            'current_route' => 'payroll-project-list',
            'page_title' => 'Edit Payroll Project',
            'project' => $project
        ]);
    }

    public function saveWorkspacePayslips()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid method.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || empty($input['project_id']) || empty($input['rows'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid data payload.']);
            exit;
        }

        $projectId = (int) $input['project_id'];
        $year = (int) ($input['year'] ?? 0);
        $month = (int) ($input['month'] ?? 0);

        // Strict priority: resolve canonical timeframe from payroll_projects
        $projStartDate = '';
        $projEndDate   = '';
        $projCycleDays = (int) ($input['cycle_days'] ?? 0);
        if ($projectId > 0) {
            $projRes = $this->db->query('SELECT date, is_custom_date, start_date, end_date FROM payroll_projects WHERE id = ' . $projectId);
            if ($projRes && $pRow = $projRes->fetch_assoc()) {
                $resolvedRange = $this->resolveProjectCycleRange($pRow);
                $projStartDate = $resolvedRange['start'];
                $projEndDate   = $resolvedRange['end'];
                $projCycleDays = (int) $resolvedRange['days'];
                $year          = (int) $resolvedRange['year'];
                $month         = (int) $resolvedRange['month'];
            }
        }
        if ($year < 2000)
            $year = (int) date('Y');
        if ($month < 1 || $month > 12)
            $month = (int) date('m');
        if (empty($projStartDate) || empty($projEndDate)) {
            $fallbackRange = $this->getPayrollCycleDates($year, $month);
            $projStartDate = $fallbackRange['start'];
            $projEndDate   = $fallbackRange['end'];
            $projCycleDays = (int) $fallbackRange['days'];
        }
        if ($projCycleDays <= 0) {
            $projCycleDays = max(1, (int) (new \DateTime($projStartDate))->diff(new \DateTime($projEndDate))->days + 1);
        }

        $payslipMonth = sprintf('%04d-%02d-01', $year, $month);

        // Resolve linked Meal Project for two-way Meal Count synchronization
        $linkedMealProjectId = 0;
        if ($projectId > 0) {
            $mpRes = $this->db->query("SELECT id FROM meal_projects WHERE payroll_project_id = {$projectId} ORDER BY id DESC LIMIT 1");
            if ($mpRes && $mpRow = $mpRes->fetch_assoc()) {
                $linkedMealProjectId = (int) $mpRow['id'];
            } elseif (!empty($projStartDate) && !empty($projEndDate)) {
                $escS = $this->db->real_escape_string($projStartDate);
                $escE = $this->db->real_escape_string($projEndDate);
                $mpRes2 = $this->db->query("SELECT id FROM meal_projects WHERE (from_date = '{$escS}' AND to_date = '{$escE}') OR (from_date <= '{$escE}' AND to_date >= '{$escS}') ORDER BY (from_date = '{$escS}' AND to_date = '{$escE}') DESC, id DESC LIMIT 1");
                if ($mpRes2 && $mpRow2 = $mpRes2->fetch_assoc()) {
                    $linkedMealProjectId = (int) $mpRow2['id'];
                }
            }
        }
        $mealRecordSyncModel = null;
        $existingMealCounts  = [];
        if ($linkedMealProjectId > 0) {
            if (!class_exists('MealRecord')) {
                $mrFile = dirname(__DIR__) . '/models/MealRecord.php';
                if (file_exists($mrFile)) {
                    require_once $mrFile;
                }
            }
            if (class_exists('MealRecord')) {
                $mealRecordSyncModel = new MealRecord($this->db);
                $existingMealCounts  = $mealRecordSyncModel->getEmployeeMealCounts($linkedMealProjectId);
            }
        }

        // Ensure `special_allowance` column exists on `payslips` table
        $colChk = $this->db->query("SHOW COLUMNS FROM payslips LIKE 'special_allowance'");
        if ($colChk && $colChk->num_rows === 0) {
            $this->db->query("ALTER TABLE payslips ADD COLUMN special_allowance DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER house_rent_allowance");
        }

        // Pre-fetch employee designation & tenure dates mapping
        $empDesgMap = [];
        $empDateMap = [];
        $edRes = $this->db->query('SELECT id, designation_id, joining_date, resign_date, deleted_at FROM employees');
        if ($edRes) {
            while ($ed = $edRes->fetch_assoc()) {
                $eidInt = (int) $ed['id'];
                $empDesgMap[$eidInt] = !empty($ed['designation_id']) ? (int) $ed['designation_id'] : null;
                $rClean = (!empty($ed['resign_date']) && $ed['resign_date'] !== '0000-00-00')
                    ? substr(trim((string) $ed['resign_date']), 0, 10)
                    : ((!empty($ed['deleted_at']) && $ed['deleted_at'] !== '0000-00-00') ? substr(trim((string) $ed['deleted_at']), 0, 10) : null);
                $empDateMap[$eidInt] = [
                    'joining_date' => $ed['joining_date'] ?? null,
                    'resign_date'  => $rClean
                ];
            }
        }

        $this->db->begin_transaction();
        try {
            foreach ($input['rows'] as $row) {
                $payslipId = (int) ($row['payslip_id'] ?? 0);
                $employeeId = (int) $row['employee_id'];
                $designationId = $empDesgMap[$employeeId] ?? null;
                $netSalary = (float) $row['net_salary'];
                $totalEarning = (float) $row['total_earning'];
                $totalDeduction = (float) $row['total_deduction'];
                $salaryHoldString = trim((string) ($row['salary_hold'] ?? ''));
                $bankAmount = (float) ($row['bank_amount'] ?? 0);
                $cashAmount = (float) ($row['cash_amount'] ?? 0);
                $paymentMethod = ($cashAmount > 0 && $bankAmount <= 0) ? 'cash' : 'bank';
                $lateUnpaidAbsentDays = (float) ($row['late_unpaid_absent_days'] ?? 0);
                $empDates = $empDateMap[$employeeId] ?? ['joining_date' => null, 'resign_date' => null];
                $empSrvDays = $this->computeServiceDays($projStartDate, $projEndDate, $empDates['joining_date'], $empDates['resign_date']);
                $effectiveDays = isset($row['effective_days']) && $row['effective_days'] !== ''
                    ? max(0, (float) $row['effective_days'])
                    : max(0, round($empSrvDays - $lateUnpaidAbsentDays, 2));
                $rowCycleDays = !empty($row['cycle_days']) ? (int) $row['cycle_days'] : $projCycleDays;
                $remarks = trim((string) ($row['remarks'] ?? ''));
                $attRemarks = trim((string) ($row['attendance_remarks'] ?? ''));
                $isExcluded = isset($row['is_excluded']) ? (int) $row['is_excluded'] : 0;
                $details = $row['details'] ?? [];

                $recreation_allowance = (float) ($row['recreation_allowance'] ?? 0);
                $conveyance_allowance = (float) ($row['conveyance_allowance'] ?? 0);
                $medical_allowance = (float) ($row['medical_allowance'] ?? 0);
                $house_rent_allowance = (float) ($row['house_rent_allowance'] ?? 0);
                $special_allowance = (float) ($row['special_allowance'] ?? 0);
                $advance_salary = (float) ($row['advance_salary'] ?? 0);
                $meal_count = (float) ($row['meal_count'] ?? 0);
                $subsidized_lunch = (float) ($row['subsidized_lunch'] ?? 0);
                $unpaid_absent_amount = (float) ($row['unpaid_absent_amount'] ?? 0);
                $arrears_deduction = (float) ($row['arrears_deduction'] ?? 0);
                $others_deduction = (float) ($row['others_deduction'] ?? 0);
                $punctuality_bonus = (float) ($row['punctuality_bonus'] ?? 0);
                $overtime = (float) ($row['overtime'] ?? 0);
                $arrears_earning = (float) ($row['arrears_earning'] ?? 0);
                $duty_allowance = (float) ($row['duty_allowance'] ?? 0);
                $tax = (float) ($row['tax'] ?? 0);

                $existingStatus = 'draft';
                $checkStmt = $this->db->prepare('SELECT id, status FROM payslips WHERE employee_id=? AND payroll_project_id=?');
                if ($checkStmt) {
                    $checkStmt->bind_param('ii', $employeeId, $projectId);
                    $checkStmt->execute();
                    $checkRes = $checkStmt->get_result();
                    if ($checkRow = $checkRes->fetch_assoc()) {
                        $payslipId = (int) $checkRow['id'];
                        $existingStatus = $checkRow['status'] ?? 'draft';
                    }
                    $checkStmt->close();
                }

                // If already paid, retain 'paid', otherwise preserve or set as 'draft' until officially generated
                $saveStatus = ($existingStatus === 'paid') ? 'paid' : 'draft';

                if ($payslipId > 0) {
                    $stmt = $this->db->prepare('UPDATE payslips SET designation_id=?, payment_method=?, payslip_month=?, status=?, total_earning=?, total_deduction=?, net_salary=?, salary_hold=?, bank_amount=?, cash_amount=?, late_unpaid_absent_days=?, remarks=?, attendance_remarks=?, is_excluded=?, recreation_allowance=?, conveyance_allowance=?, medical_allowance=?, house_rent_allowance=?, special_allowance=?, advance_salary=?, meal_count=?, subsidized_lunch=?, unpaid_absent_amount=?, arrears_deduction=?, others_deduction=?, punctuality_bonus=?, overtime=?, arrears_earning=?, duty_allowance=?, tax=?, effective_days=?, cycle_days=?, updated_at=NOW() WHERE id=?');
                    if ($stmt) {
                        $stmt->bind_param('isssdddsdddssidddddddddddddddddii', $designationId, $paymentMethod, $payslipMonth, $saveStatus, $totalEarning, $totalDeduction, $netSalary, $salaryHoldString, $bankAmount, $cashAmount, $lateUnpaidAbsentDays, $remarks, $attRemarks, $isExcluded, $recreation_allowance, $conveyance_allowance, $medical_allowance, $house_rent_allowance, $special_allowance, $advance_salary, $meal_count, $subsidized_lunch, $unpaid_absent_amount, $arrears_deduction, $others_deduction, $punctuality_bonus, $overtime, $arrears_earning, $duty_allowance, $tax, $effectiveDays, $rowCycleDays, $payslipId);
                        $stmt->execute();
                        $stmt->close();
                    } else {
                        throw new Exception('Payslips update failed: ' . $this->db->error);
                    }
                } else {
                    $stmt = $this->db->prepare('INSERT INTO payslips (employee_id, payroll_project_id, designation_id, payment_method, payslip_month, status, total_earning, total_deduction, net_salary, salary_hold, bank_amount, cash_amount, late_unpaid_absent_days, remarks, attendance_remarks, is_excluded, recreation_allowance, conveyance_allowance, medical_allowance, house_rent_allowance, special_allowance, advance_salary, meal_count, subsidized_lunch, unpaid_absent_amount, arrears_deduction, others_deduction, punctuality_bonus, overtime, arrears_earning, duty_allowance, tax, effective_days, cycle_days) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    if ($stmt) {
                        $stmt->bind_param('iiisssdddsdddssidddddddddddddddddi', $employeeId, $projectId, $designationId, $paymentMethod, $payslipMonth, $saveStatus, $totalEarning, $totalDeduction, $netSalary, $salaryHoldString, $bankAmount, $cashAmount, $lateUnpaidAbsentDays, $remarks, $attRemarks, $isExcluded, $recreation_allowance, $conveyance_allowance, $medical_allowance, $house_rent_allowance, $special_allowance, $advance_salary, $meal_count, $subsidized_lunch, $unpaid_absent_amount, $arrears_deduction, $others_deduction, $punctuality_bonus, $overtime, $arrears_earning, $duty_allowance, $tax, $effectiveDays, $rowCycleDays);
                        $stmt->execute();
                        $payslipId = $stmt->insert_id;
                        $stmt->close();
                    } else {
                        throw new Exception('Payslips insert failed: ' . $this->db->error);
                    }
                }

                if ($payslipId > 0) {
                    $targetMealCntInt = max(0, (int) round($meal_count));
                    $prevMealCntInt   = (int) ($existingMealCounts[$employeeId] ?? 0);
                    if ($mealRecordSyncModel && $linkedMealProjectId > 0 && $employeeId > 0 && $targetMealCntInt !== $prevMealCntInt) {
                        $mealRecordSyncModel->syncEmployeeMealCountFromPayroll($linkedMealProjectId, $employeeId, $targetMealCntInt);
                        $existingMealCounts[$employeeId] = $targetMealCntInt;
                    }
                    $this->db->query("DELETE FROM payslip_details WHERE payslip_id = $payslipId");

                    // Build full item map if $details was empty
                    $resolvedDetails = !empty($details) ? $details : [];
                    if (empty($resolvedDetails)) {
                        if (!isset($itemLookupMap)) {
                            $itemLookupMap = [];
                            $itemRes = $this->db->query('SELECT id, name, type FROM payslip_items');
                            if ($itemRes) {
                                while ($it = $itemRes->fetch_assoc()) {
                                    $lname = strtolower(trim($it['name']));
                                    if (strpos($lname, 'house rent') !== false)
                                        $itemLookupMap['house_rent'] = (int) $it['id'];
                                    elseif (strpos($lname, 'medical') !== false)
                                        $itemLookupMap['medical'] = (int) $it['id'];
                                    elseif (strpos($lname, 'conveyance') !== false)
                                        $itemLookupMap['conveyance'] = (int) $it['id'];
                                    elseif (strpos($lname, 'recreation') !== false)
                                        $itemLookupMap['recreation'] = (int) $it['id'];
                                    elseif (strpos($lname, 'special') !== false)
                                        $itemLookupMap['special_allowance'] = (int) $it['id'];
                                    elseif (strpos($lname, 'advance') !== false)
                                        $itemLookupMap['advance'] = (int) $it['id'];
                                    elseif (strpos($lname, 'lunch') !== false || strpos($lname, 'meal') !== false)
                                        $itemLookupMap['lunch'] = (int) $it['id'];
                                    elseif (strpos($lname, 'absent') !== false || strpos($lname, 'lwp') !== false)
                                        $itemLookupMap['absent'] = (int) $it['id'];
                                    elseif (strpos($lname, 'punctuality') !== false)
                                        $itemLookupMap['punctuality'] = (int) $it['id'];
                                    elseif (strpos($lname, 'overtime') !== false)
                                        $itemLookupMap['overtime'] = (int) $it['id'];
                                    elseif (strpos($lname, 'arrear') !== false && $it['type'] === 'earning')
                                        $itemLookupMap['arrear_earning'] = (int) $it['id'];
                                    elseif (strpos($lname, 'arrear') !== false && $it['type'] === 'deduction')
                                        $itemLookupMap['arrear_deduction'] = (int) $it['id'];
                                    elseif (strpos($lname, 'duty') !== false || strpos($lname, 'food') !== false || strpos($lname, 'car') !== false)
                                        $itemLookupMap['duty'] = (int) $it['id'];
                                    elseif (strpos($lname, 'other') !== false && $it['type'] === 'deduction')
                                        $itemLookupMap['other_deduct'] = (int) $it['id'];
                                    elseif (strpos($lname, 'tax') !== false)
                                        $itemLookupMap['tax'] = (int) $it['id'];
                                }
                            }
                            if (!isset($itemLookupMap['special_allowance'])) {
                                $chkS = $this->db->query("SELECT id FROM payslip_items WHERE LOWER(name) LIKE '%special%' LIMIT 1");
                                if ($chkS && $cs = $chkS->fetch_assoc()) {
                                    $itemLookupMap['special_allowance'] = (int) $cs['id'];
                                } else {
                                    $this->db->query("INSERT INTO payslip_items (name, type, created_at) VALUES ('Special Allowance', 'earning', NOW())");
                                    $itemLookupMap['special_allowance'] = (int) $this->db->insert_id;
                                }
                            }
                            if (!isset($itemLookupMap['lunch'])) {
                                $chk = $this->db->query("SELECT id FROM payslip_items WHERE LOWER(name) LIKE '%lunch%' OR LOWER(name) LIKE '%meal%' LIMIT 1");
                                if ($chk && $cr = $chk->fetch_assoc()) {
                                    $itemLookupMap['lunch'] = (int) $cr['id'];
                                } else {
                                    $this->db->query("INSERT INTO payslip_items (name, type, created_at) VALUES ('Subsidized Lunch', 'deduction', NOW())");
                                    $itemLookupMap['lunch'] = (int) $this->db->insert_id;
                                }
                            }
                            if (!isset($itemLookupMap['absent'])) {
                                $chkA = $this->db->query("SELECT id FROM payslip_items WHERE LOWER(name) LIKE '%absent%' OR LOWER(name) LIKE '%lwp%' LIMIT 1");
                                if ($chkA && $ca = $chkA->fetch_assoc()) {
                                    $itemLookupMap['absent'] = (int) $ca['id'];
                                }
                            }
                        }

                        if ($house_rent_allowance > 0 && isset($itemLookupMap['house_rent']))
                            $resolvedDetails[$itemLookupMap['house_rent']] = $house_rent_allowance;
                        if ($medical_allowance > 0 && isset($itemLookupMap['medical']))
                            $resolvedDetails[$itemLookupMap['medical']] = $medical_allowance;
                        if ($conveyance_allowance > 0 && isset($itemLookupMap['conveyance']))
                            $resolvedDetails[$itemLookupMap['conveyance']] = $conveyance_allowance;
                        if ($recreation_allowance > 0 && isset($itemLookupMap['recreation']))
                            $resolvedDetails[$itemLookupMap['recreation']] = $recreation_allowance;
                        if ($special_allowance > 0 && isset($itemLookupMap['special_allowance']))
                            $resolvedDetails[$itemLookupMap['special_allowance']] = $special_allowance;
                        if ($advance_salary > 0 && isset($itemLookupMap['advance']))
                            $resolvedDetails[$itemLookupMap['advance']] = $advance_salary;
                        if ($subsidized_lunch > 0 && isset($itemLookupMap['lunch']))
                            $resolvedDetails[$itemLookupMap['lunch']] = $subsidized_lunch;
                        if ($unpaid_absent_amount > 0 && isset($itemLookupMap['absent']))
                            $resolvedDetails[$itemLookupMap['absent']] = $unpaid_absent_amount;
                        if ($punctuality_bonus > 0 && isset($itemLookupMap['punctuality']))
                            $resolvedDetails[$itemLookupMap['punctuality']] = $punctuality_bonus;
                        if ($overtime > 0 && isset($itemLookupMap['overtime']))
                            $resolvedDetails[$itemLookupMap['overtime']] = $overtime;
                        if ($arrears_earning > 0 && isset($itemLookupMap['arrear_earning']))
                            $resolvedDetails[$itemLookupMap['arrear_earning']] = $arrears_earning;
                        if ($arrears_deduction > 0 && isset($itemLookupMap['arrear_deduction']))
                            $resolvedDetails[$itemLookupMap['arrear_deduction']] = $arrears_deduction;
                        if ($duty_allowance > 0 && isset($itemLookupMap['duty']))
                            $resolvedDetails[$itemLookupMap['duty']] = $duty_allowance;
                        if ($others_deduction > 0 && isset($itemLookupMap['other_deduct']))
                            $resolvedDetails[$itemLookupMap['other_deduct']] = $others_deduction;
                        if ($tax > 0 && isset($itemLookupMap['tax']))
                            $resolvedDetails[$itemLookupMap['tax']] = $tax;
                    }

                    $detStmt = $this->db->prepare('INSERT INTO payslip_details (payslip_id, payslip_item_id, amount) VALUES (?, ?, ?)');
                    if ($detStmt) {
                        foreach ($resolvedDetails as $itemId => $amt) {
                            $amt = (float) $amt;
                            if ($amt > 0) {
                                $iId = (int) $itemId;
                                $detStmt->bind_param('iid', $payslipId, $iId, $amt);
                                $detStmt->execute();
                            }
                        }
                        $detStmt->close();
                    } else {
                        throw new Exception('Payslip details insert failed: ' . $this->db->error);
                    }
                }
            }
            $this->db->commit();
            echo json_encode(['success' => true, 'message' => 'Successfully saved payslips.']);
        } catch (Exception $e) {
            $this->db->rollback();
            echo json_encode(['success' => false, 'message' => 'Operation failed: ' . $e->getMessage()]);
        }
        exit;
    }

    public function attendanceReport()
    {
        $projectRes = $this->db->query('SELECT * FROM payroll_projects ORDER BY id DESC');
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        $selectedProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : (isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int) $_GET['project_id'] : null);

        // Smart auto-match if date range was passed in GET but project_id was omitted
        if (!$selectedProjectId && !empty($_GET['from_date']) && !empty($_GET['to_date']) && !empty($payroll_projects)) {
            $gFrom = trim($_GET['from_date']);
            $gTo = trim($_GET['to_date']);
            foreach ($payroll_projects as $p) {
                if (!empty($p['start_date']) && !empty($p['end_date']) && $p['start_date'] === $gFrom && $p['end_date'] === $gTo) {
                    $selectedProjectId = (int)$p['id'];
                    break;
                }
            }
        }

        $this->view('payrolls/payslips/attendance-report', [
            'current_route' => 'payroll-attendance-report',
            'page_title' => 'Payroll Attendance Report',
            'payroll_projects' => $payroll_projects,
            'selected_project_id' => $selectedProjectId
        ]);
    }

    /**
     * Resolve or optionally auto-create a payroll_project_id matching the given date range.
     */
    private function resolvePayrollProjectForRange(string $fromDate, string $toDate, bool $createIfMissing = false): int
    {
        $fromDate = trim($fromDate);
        $toDate = trim($toDate);
        if (empty($fromDate) || empty($toDate)) {
            return 0;
        }

        $escFrom = $this->db->real_escape_string($fromDate);
        $escTo = $this->db->real_escape_string($toDate);

        // 1. Exact start_date & end_date match
        $res = $this->db->query("SELECT id FROM payroll_projects WHERE start_date = '$escFrom' AND end_date = '$escTo' ORDER BY id DESC LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            return (int) $row['id'];
        }

        // 2. If 26th-to-25th monthly cycle OR full calendar month, match monthly project by date = 'YYYY-MM'
        $endY = (int) date('Y', strtotime($toDate));
        $endM = (int) date('n', strtotime($toDate));
        $expectedCycle = $this->getPayrollCycleDates($endY, $endM);
        $isStandardCycle = ($fromDate === $expectedCycle['start'] && $toDate === $expectedCycle['end']);

        $monthStart = date('Y-m-01', strtotime($fromDate));
        $monthEnd = date('Y-m-t', strtotime($fromDate));
        $isFullMonth = ($fromDate === $monthStart && $toDate === $monthEnd);

        $monthCode = $isStandardCycle
            ? sprintf('%04d-%02d', $endY, $endM)
            : date('Y-m', strtotime($fromDate));

        if ($isStandardCycle || $isFullMonth) {
            $escMonth = $this->db->real_escape_string($monthCode);
            $mRes = $this->db->query("SELECT id FROM payroll_projects WHERE (is_custom_date = 0 OR is_custom_date IS NULL) AND date = '$escMonth' ORDER BY id DESC LIMIT 1");
            if ($mRes && $mRow = $mRes->fetch_assoc()) {
                return (int) $mRow['id'];
            }
        }

        // 3. Optionally auto-create if saving attendance modifications without a pre-existing project
        if ($createIfMissing) {
            $isCustom = $isStandardCycle ? 0 : 1;
            $projName = $isStandardCycle
                ? ('Salary - ' . date('F Y', strtotime($monthCode . '-01')))
                : ('Attendance (' . date('d M Y', strtotime($fromDate)) . ' - ' . date('d M Y', strtotime($toDate)) . ')');
            $stmt = $this->db->prepare('INSERT INTO payroll_projects (name, date, is_custom_date, start_date, end_date) VALUES (?, ?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('ssiss', $projName, $monthCode, $isCustom, $fromDate, $toDate);
                if ($stmt->execute()) {
                    $newId = (int) $stmt->insert_id;
                    $stmt->close();
                    return $newId;
                }
                $stmt->close();
            }
        }

        return 0;
    }

    public function getAttendanceOverrides()
    {
        $project_id = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;
        if ($project_id <= 0 && !empty($_GET['from_date']) && !empty($_GET['to_date'])) {
            $project_id = $this->resolvePayrollProjectForRange((string) $_GET['from_date'], (string) $_GET['to_date'], false);
        }
        if ($project_id <= 0) {
            echo json_encode(['success' => true, 'project_id' => 0, 'data' => []]);
            exit;
        }

        $query = "SELECT * FROM attendance_monthly_update WHERE payroll_project_id = $project_id";
        $res = $this->db->query($query);

        $data = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                // Front-end expects it mapped by employee_id !
                $data[$row['employee_id']] = $row;
            }
        }

        echo json_encode(['success' => true, 'project_id' => $project_id, 'data' => $data]);
        exit;
    }

    public function saveAttendanceModifications()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || empty($input['rows'])) {
            echo json_encode(['success' => false, 'message' => 'No payload received.']);
            exit;
        }

        $projectId = (int) ($input['project_id'] ?? 0);
        $fromDate = trim((string) ($input['from_date'] ?? ''));
        $toDate = trim((string) ($input['to_date'] ?? ''));
        if ($projectId <= 0 && !empty($fromDate) && !empty($toDate)) {
            $projectId = $this->resolvePayrollProjectForRange($fromDate, $toDate, true);
        }
        if (!$projectId) {
            echo json_encode(['success' => false, 'message' => 'Could not resolve period for saving attendance records.']);
            exit;
        }

        $targetMonth = $input['target_month'] ?? date('Y-m-d');

        $this->db->begin_transaction();
        try {
            $successCount = 0;

            $stmt = $this->db->prepare('
                INSERT INTO attendance_monthly_update 
                (employee_id, payroll_project_id, working_days, present, absent, leave_days, dayoff, late, approved_lates, final_late, deduction, late_unpaid_absent_days) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                working_days = VALUES(working_days),
                present = VALUES(present),
                absent = VALUES(absent),
                leave_days = VALUES(leave_days),
                dayoff = VALUES(dayoff),
                late = VALUES(late),
                approved_lates = VALUES(approved_lates),
                final_late = VALUES(final_late),
                deduction = VALUES(deduction),
                late_unpaid_absent_days = VALUES(late_unpaid_absent_days),
                update_at = NOW()
            ');

            if (!$stmt) {
                throw new Exception('SQL Prepare failed: ' . $this->db->error);
            }

            foreach ($input['rows'] as $row) {
                $empId = (int) $row['employee_id'];
                $working_days = (float) ($row['working_days'] ?? 0);
                $present = (float) ($row['present'] ?? 0);
                $absent = (float) ($row['absent'] ?? 0);
                $leave = (float) ($row['leave'] ?? 0);
                $dayoff = (float) ($row['dayoff'] ?? 0);
                $late = (float) ($row['late'] ?? 0);
                $approved_lates = (float) ($row['approved_lates'] ?? 0);
                $final_late = (float) ($row['final_late'] ?? 0);
                $deduction = (float) ($row['deduction'] ?? 0);
                $late_unpaid_absent_days = (float) ($row['late_unpaid_absent_days'] ?? 0);

                $stmt->bind_param(
                    'iidddddddddd',
                    $empId,
                    $projectId,
                    $working_days,
                    $present,
                    $absent,
                    $leave,
                    $dayoff,
                    $late,
                    $approved_lates,
                    $final_late,
                    $deduction,
                    $late_unpaid_absent_days
                );

                if ($stmt->execute()) {
                    $successCount++;
                }
            }
            $stmt->close();
            $this->db->commit();

            echo json_encode([
                'success' => true,
                'project_id' => $projectId,
                'message' => "Successfully saved $successCount attendance records."
            ]);
        } catch (Exception $e) {
            $this->db->rollback();
            echo json_encode(['success' => false, 'message' => 'Operation failed: ' . $e->getMessage()]);
        }
        exit;
    }

    /**
     * Server-side Tipsoi Attendance Aggregation & DB Sync for a Payroll Project
     */
    public function syncProjectAttendanceFromTipsoi($projectId, $forceRefresh = true)
    {
        $projectId = (int)$projectId;
        if ($projectId <= 0) return false;

        $pRes = $this->db->query("SELECT * FROM payroll_projects WHERE id = {$projectId} LIMIT 1");
        if (!$pRes || !($proj = $pRes->fetch_assoc())) {
            return false;
        }

        $resolved = $this->resolveProjectCycleRange($proj);
        $fromDateStr = $resolved['start'];
        $toDateStr   = $resolved['end'];

        if (empty($fromDateStr) || empty($toDateStr)) {
            return false;
        }

        if (!class_exists('ExternalApiService')) {
            require_once dirname(__DIR__) . '/services/ExternalApiService.php';
        }
        $extApi = new ExternalApiService($this->db);
        $syncRes = $extApi->syncAndGetAttendanceFromDb($fromDateStr, $toDateStr, (bool)$forceRefresh);
        if (empty($syncRes['success']) || empty($syncRes['data'])) {
            return 0;
        }

        return count($syncRes['data']);
    }

    /**
     * AJAX endpoint: Trigger background Tipsoi attendance sync for a project
     */
    public function apiSyncProjectAttendance()
    {
        header('Content-Type: application/json');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userRoleId = (int)($_SESSION['user']['role_id'] ?? 0);
        $userRoleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
        $isAuthorized = in_array($userRoleId, [1, 3, 4, 20, 30, 33, 35])
                     || strpos($userRoleName, 'admin') !== false
                     || strpos($userRoleName, 'management') !== false
                     || strpos($userRoleName, 'hr') !== false;

        if (!$isAuthorized) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
            exit;
        }

        $projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : (isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0);
        if (!$projectId) {
            echo json_encode(['success' => false, 'message' => 'Valid Payroll Project ID is required.']);
            exit;
        }

        $count = $this->syncProjectAttendanceFromTipsoi($projectId);
        if ($count !== false) {
            echo json_encode([
                'success' => true,
                'message' => "Successfully synced and saved attendance for {$count} employees from Tipsoi!",
                'count' => $count
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to sync attendance from Tipsoi. Check Tipsoi connection or credentials.'
            ]);
        }
        exit;
    }

    public function exportAttendancePDF()
    {
        // Require Tipsoi External API logic if not already loaded
        if (!class_exists('ExternalApiService')) {
            require_once __DIR__ . '/../services/ExternalApiService.php';
        }
        $apiService = new ExternalApiService($this->db);

        $fromDateStr = $_GET['from_date'] ?? date('Y-m-d');
        $toDateStr = $_GET['to_date'] ?? date('Y-m-d');

        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : (isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int) $_GET['project_id'] : null);
        if (empty($payrollProjectId) && !empty($fromDateStr) && !empty($toDateStr)) {
            $payrollProjectId = $this->resolvePayrollProjectForRange($fromDateStr, $toDateStr, false) ?: null;
        }

        $projectName = '';
        if ($payrollProjectId) {
            $pStmt = $this->db->prepare('SELECT name, date, is_custom_date, start_date, end_date FROM payroll_projects WHERE id = ?');
            $pStmt->bind_param('i', $payrollProjectId);
            $pStmt->execute();
            $pRes = $pStmt->get_result();
            if ($pRow = $pRes->fetch_assoc()) {
                $projectName = $pRow['name'];
                if (empty($_GET['from_date']) || empty($_GET['to_date'])) {
                    $resolvedRange = $this->resolveProjectCycleRange($pRow);
                    $fromDateStr = $resolvedRange['start'];
                    $toDateStr   = $resolvedRange['end'];
                }
            }
            $pStmt->close();
        }

        // Fetch DB Overrides from attendance_monthly_update if project is selected
        $dbOverrides = [];
        if ($payrollProjectId) {
            $oRes = $this->db->query("SELECT * FROM attendance_monthly_update WHERE payroll_project_id = $payrollProjectId");
            if ($oRes) {
                while ($oRow = $oRes->fetch_assoc()) {
                    $dbOverrides[$oRow['employee_id']] = $oRow;
                }
            }
        }

        // Sync any new Tipsoi data into ERP `attendances` table and read strictly from `attendances` table
        $tipsoiAttendance = null;
        $tipsoiSuccess = false;
        $rangeCalendarDays = max(1, (int) round((strtotime($toDateStr) - strtotime($fromDateStr)) / 86400) + 1);
        try {
            $syncRes = $apiService->syncAndGetAttendanceFromDb($fromDateStr, $toDateStr, false);
            if (!empty($syncRes['success']) && isset($syncRes['data']) && is_array($syncRes['data'])) {
                $tipsoiAttendance = $syncRes['data'];
                $tipsoiSuccess = true;
                $fromDateStr = $syncRes['from_date'] ?? $fromDateStr;
                $toDateStr = $syncRes['to_date'] ?? $toDateStr;
                $rangeCalendarDays = (int) ($syncRes['total_period_days'] ?? $rangeCalendarDays);
            }
        } catch (\Throwable $e) {
            $tipsoiSuccess = false;
        }

        // Fetch local ERP employees
        $escapedToDate = $this->db->real_escape_string($toDateStr);
        $escapedFromDate = $this->db->real_escape_string($fromDateStr);

        $localSql = "SELECT e.id, e.employee_id, e.email, e.full_name, e.joining_date, e.resign_date, e.workplace, e.department_id,
                            d.name as department, des.name as designation 
                     FROM employees e 
                     LEFT JOIN departments d ON e.department_id = d.id 
                     LEFT JOIN designations des ON e.designation_id = des.id 
                     WHERE e.deleted_at IS NULL
                       AND (LOWER(TRIM(COALESCE(e.employee_status, ''))) = 'active' OR (e.resign_date IS NOT NULL AND CAST(e.resign_date AS CHAR) != '0000-00-00' AND e.resign_date >= '$escapedFromDate'))
                       AND (e.joining_date IS NULL OR CAST(e.joining_date AS CHAR) = '0000-00-00' OR e.joining_date <= '$escapedToDate')
                       AND (e.resign_date IS NULL OR CAST(e.resign_date AS CHAR) = '0000-00-00' OR e.resign_date >= '$escapedFromDate')
                     ORDER BY CAST(e.employee_id AS UNSIGNED) ASC, e.employee_id ASC";
        $localQuery = $this->db->query($localSql);
        $localEmployees = [];
        if ($localQuery) {
            while ($row = $localQuery->fetch_assoc()) {
                $localEmployees[] = $row;
            }
        }

        // Fetch Custom Holidays for the date range
        require_once dirname(__DIR__) . '/models/Holiday.php';
        $holidayModel = new Holiday($this->db);
        $customHolidays = $holidayModel->getHolidayMapForRange($fromDateStr, $toDateStr);

        // Helpers
        $normalizeId = function ($id) {
            $str = trim((string) ($id ?? ''));
            return preg_match('/^\d+$/', $str) ? (string) (int) $str : $str;
        };

        $parseTimeToMinutes = function ($timeStr) {
            if (empty($timeStr) || trim($timeStr) === '' || trim($timeStr) === '-')
                return null;
            if (preg_match('/^(\d+):(\d+)\s*(AM|PM)$/i', trim($timeStr), $m)) {
                $h = (int) $m[1];
                $min = (int) $m[2];
                $ampm = strtoupper($m[3]);
                if ($ampm === 'PM' && $h !== 12)
                    $h += 12;
                elseif ($ampm === 'AM' && $h === 12)
                    $h = 0;
                return $h * 60 + $min;
            }
            return null;
        };

        // Aggregate Data
        $aggregatedData = [];
        $index = 1;

        foreach ($localEmployees as $localMatch) {
            $leIdNorm = $normalizeId($localMatch['employee_id']);
            $leNameNorm = strtolower(trim($localMatch['full_name'] ?? ''));

            // Match Tipsoi record
            $emp = null;
            if ($tipsoiSuccess && !empty($tipsoiAttendance)) {
                foreach ($tipsoiAttendance as $tEmp) {
                    $tOfficeId = $normalizeId($tEmp['employeeOfficeId'] ?? $tEmp['employeeId'] ?? '');
                    $tName = strtolower(trim($tEmp['employeeName'] ?? ''));
                    if (($tOfficeId !== '' && $tOfficeId === $leIdNorm) || ($tName !== '' && $tName === $leNameNorm)) {
                        $emp = $tEmp;
                        break;
                    }
                }
            }

            $summ = $emp['summary'] ?? [];
            $attMap = $emp['attendance'] ?? [];

            $approvedLates = 0;
            foreach ($attMap as $ts => $dayAtt) {
                $lateStatus = strtolower(trim((string) ($dayAtt['lateApprovalStatus'] ?? '')));
                if ($lateStatus === 'accepted' || $lateStatus === 'approved') {
                    $approvedLates++;
                }
            }

            if ($approvedLates === 0 && !empty($summ['totalApprovedLateApplication'])) {
                $approvedLates = (int) round(((int) $summ['totalApprovedLateApplication']) / 2);
            }

            $present = isset($summ['totalPresent']) ? (int) $summ['totalPresent'] : 0;
            $absent = isset($summ['totalAbsent']) ? (int) $summ['totalAbsent'] : 0;
            $leave = isset($summ['totalLeave']) ? (float) $summ['totalLeave'] : 0.0;
            $dayOff = isset($summ['totalWeeklyOffdays']) ? (int) $summ['totalWeeklyOffdays'] : 0;
            if (!empty($summ['totalHolidays'])) {
                $dayOff += (int) $summ['totalHolidays'];
            }

            // Align Custom Holidays (Global, Department-wise, or Employee-wise)
            $empRowId = (int) ($localMatch['id'] ?? 0);
            $empDeptId = (int) ($localMatch['department_id'] ?? 0);

            foreach ($attMap as $ts => &$dayAttRef) {
                $rawDate = $dayAttRef['date'] ?? ($dayAttRef['attendanceDate'] ?? null);
                $dayDate = null;
                if (!empty($rawDate)) {
                    $s = trim((string)$rawDate);
                    if (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})/', $s, $m)) {
                        $dayDate = sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
                    } elseif (preg_match('/^(\d{4})[.\/-](\d{1,2})[.\/-](\d{1,2})/', $s, $m)) {
                        $dayDate = sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
                    }
                }
                if (!$dayDate && is_numeric($ts) && $ts > 0) {
                    $sec = $ts > 9999999999 ? (int)($ts / 1000) : (int)$ts;
                    $dt = new DateTime("@$sec");
                    $dt->setTimezone(new DateTimeZone('Asia/Dhaka'));
                    $dayDate = $dt->format('Y-m-d');
                }

                if (!$dayDate) continue;

                $customTitle = $customHolidays['employee'][$empRowId][$dayDate]
                    ?? ($customHolidays['department'][$empDeptId][$dayDate]
                    ?? ($customHolidays['global'][$dayDate] ?? null));

                if ($customTitle) {
                    $dayAttRef['isCustomHoliday'] = 1;
                    $isOff = !empty($dayAttRef['isOffday']) || !empty($dayAttRef['isHoliday']);
                    $isPres = !empty($dayAttRef['isPresent']) || (!empty($dayAttRef['firstLoggedTime']) && trim($dayAttRef['firstLoggedTime']) !== '-');
                    $isLeave = !empty($dayAttRef['isLeave']);

                    if (!$isOff) {
                        if (!$isPres && !$isLeave) {
                            $dayAttRef['isHoliday'] = 1;
                            $absent = max(0, $absent - 1);
                            $dayOff += 1;
                        } elseif ($isPres) {
                            $dayAttRef['isHolidayPresent'] = 1;
                        }
                    }
                }
            }
            unset($dayAttRef);

            $totalPeriodDays = count($attMap) > 0 ? min($rangeCalendarDays, count($attMap)) : $rangeCalendarDays;
            $workingDays = max(0, $totalPeriodDays - $dayOff);

            if (!$emp || empty($emp['summary'])) {
                $workingDays = 0;
                $present = 0;
                $absent = 0;
                $leave = 0;
                $dayOff = 0;
                foreach ($attMap as $ts => $dayAtt) {
                    $workingDays++;
                    if (!empty($dayAtt['isLeave'])) {
                        $leave += !empty($dayAtt['isHalfDay']) ? 0.5 : 1;
                    } elseif (!empty($dayAtt['isPresent'])) {
                        $present++;
                    } elseif (!empty($dayAtt['isOffday']) || !empty($dayAtt['isHoliday'])) {
                        $dayOff++;
                        $workingDays--;
                    } else {
                        $absent++;
                    }
                }
            }

            if (($present + $absent + $leave) > $workingDays) {
                $workingDays = min($totalPeriodDays, (int) round($present + $absent + $leave));
                $dayOff = max(0, $totalPeriodDays - $workingDays);
            }

            $finalLate = isset($summ['totalLateEntry']) ? (int) $summ['totalLateEntry'] : 0;
            $late = $approvedLates + $finalLate;

            $deduction = floor($finalLate / 3);
            $lateUnpaidAbsentDays = round($absent + $deduction, 2);

            // Apply DB Overrides from attendance_monthly_update if present
            $empPk = (int) $localMatch['id'];
            if (isset($dbOverrides[$empPk])) {
                $ov = $dbOverrides[$empPk];
                $workingDays = isset($ov['working_days']) ? (float) $ov['working_days'] : $workingDays;
                $present = isset($ov['present']) ? (float) $ov['present'] : $present;
                $absent = isset($ov['absent']) ? (float) $ov['absent'] : $absent;
                $leave = isset($ov['leave_days']) ? (float) $ov['leave_days'] : $leave;
                $dayOff = isset($ov['dayoff']) ? (float) $ov['dayoff'] : $dayOff;
                $late = isset($ov['late']) ? (float) $ov['late'] : $late;
                $approvedLates = isset($ov['approved_lates']) ? (float) $ov['approved_lates'] : $approvedLates;
                $finalLate = isset($ov['final_late']) ? (float) $ov['final_late'] : $finalLate;
                $deduction = isset($ov['deduction']) ? (float) $ov['deduction'] : $deduction;
                $lateUnpaidAbsentDays = isset($ov['late_unpaid_absent_days']) ? (float) $ov['late_unpaid_absent_days'] : $lateUnpaidAbsentDays;
            }

            // Apply Attendance Status Filter
            $statusFilter = isset($_GET['attendance_status']) ? trim($_GET['attendance_status']) : 'all';
            if ($statusFilter === 'late') {
                if (!($late > 0 || $approvedLates > 0 || $finalLate > 0)) {
                    continue;
                }
            } elseif ($statusFilter === 'present') {
                if (!($present > 0 && $absent == 0 && $late == 0 && $approvedLates == 0 && $finalLate == 0)) {
                    continue;
                }
            } elseif ($statusFilter === 'absent') {
                if (!($absent > 0)) {
                    continue;
                }
            } elseif ($statusFilter === 'leave') {
                if (!($leave > 0)) {
                    continue;
                }
            } elseif ($statusFilter === 'deduction') {
                if (!($deduction > 0 || $lateUnpaidAbsentDays > 0)) {
                    continue;
                }
            }

            $idCheck = $emp ? 'OK' : ($tipsoiSuccess ? 'Tipsoi Missing' : 'Offline');
            $nameCheck = $emp ? 'OK' : ($tipsoiSuccess ? 'Tipsoi Missing' : 'Offline');

            $aggregatedData[] = [
                'sl' => $index++,
                'name' => $localMatch['full_name'] ?? ($emp['employeeName'] ?? '-'),
                'id' => $localMatch['employee_id'] ?? ($emp['employeeOfficeId'] ?? '-'),
                'designation' => $localMatch['designation'] ?? ($emp['designationName'] ?? '-'),
                'department' => $localMatch['department'] ?? ($emp['departmentName'] ?? '-'),
                'workplace' => $localMatch['workplace'] ?? ($emp['workplaceName'] ?? '-'),
                'empType' => 'Regular',
                'workingDays' => $workingDays,
                'present' => $present,
                'absent' => $absent,
                'leave' => $leave,
                'dayOff' => $dayOff,
                'late' => $late,
                'approvedLates' => $approvedLates,
                'finalLate' => $finalLate,
                'deduction' => $deduction,
                'lateUnpaidAbsentDays' => $lateUnpaidAbsentDays,
                'joiningDate' => !empty($localMatch['joining_date']) ? $localMatch['joining_date'] : '-',
                'resignDate' => !empty($localMatch['resign_date']) ? $localMatch['resign_date'] : '-',
                'idCheck' => $idCheck,
                'nameCheck' => $nameCheck
            ];
        }

        // Generate TCPDF (Landscape A2 for 23 columns)
        $pdf = new \TCPDF('L', PDF_UNIT, 'A2', true, 'UTF-8', false);
        $pdf->SetCreator('HRM System');
        $pdf->SetTitle("Payroll Attendance Report - $fromDateStr to $toDateStr");

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();

        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->SetFillColor(7, 129, 52);  // Theme Green header
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(0, 15, 'The Premium Homes Ltd.', 0, 1, 'C', true);

        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetFillColor(255, 255, 255);  // Reset
        $pdf->SetTextColor(0, 0, 0);
        $projectTitleStr = !empty($projectName) ? 'Project: ' . htmlspecialchars($projectName) . ' | ' : '';
        $statusLabels = [
            'late' => 'Late',
            'present' => 'Present',
            'absent' => 'Absent',
            'leave' => 'On Leave',
            'deduction' => 'Has Deduction'
        ];
        $statusTitleStr = (!empty($statusFilter) && isset($statusLabels[$statusFilter])) ? ' | Status: ' . $statusLabels[$statusFilter] : '';
        $pdf->Cell(0, 10, 'Payroll Attendance Report: ' . $projectTitleStr . date('F d, Y', strtotime($fromDateStr)) . ' to ' . date('F d, Y', strtotime($toDateStr)) . $statusTitleStr, 0, 1, 'C', true);
        $pdf->Ln();  // no space before headings

        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetFillColor(7, 129, 52);  // table header color
        $pdf->SetTextColor(255, 255, 255);

        // A2 landscape width is ~574mm left after 20mm margins.
        $widths = [
            10,  // SL
            45,  // Name
            18,  // ID
            40,  // Designation
            35,  // Department
            35,  // Workplace
            25,  // Type
            18,  // Work Days
            16,  // Present
            16,  // Absent
            15,  // Leave
            18,  // Day Off
            12,  // Late
            20,  // App Lates
            20,  // Final Late
            20,  // Deduct
            22,  // Unpaid
            22,  // Join Date
            22,  // Resign Date
            20,  // Effect Date
            35,  // Remarks
            20,  // ID Check
            25  // Name Check
        ];

        $headers = [
            'SL',
            'Employee Name',
            'ID',
            'Designation',
            'Department',
            'Workplace',
            'Type',
            'Work Days',
            'Present',
            'Absent',
            'Leave',
            'Day Off',
            'Late',
            'App Lates',
            'Final Late',
            'Deduct',
            'Unpaid',
            'Join Date',
            'Resign Date',
            'Effect Date',
            'Remarks',
            'ID Check',
            'Name Check'
        ];

        // Draw Headers
        foreach ($headers as $index => $h) {
            $pdf->Cell($widths[$index], 10, $h, 1, 0, 'C', true);
        }
        $pdf->Ln();

        $pdf->SetFont('helvetica', '', 9);
        $fill = false;
        foreach ($aggregatedData as $row) {
            if ($fill)
                $pdf->SetFillColor(245, 245, 245);
            else
                $pdf->SetFillColor(255, 255, 255);

            $pdf->Cell($widths[0], 8, $row['sl'], 1, 0, 'C', $fill);
            $pdf->Cell($widths[1], 8, mb_substr($row['name'], 0, 23), 1, 0, 'L', $fill);
            $pdf->Cell($widths[2], 8, $row['id'], 1, 0, 'C', $fill);
            $pdf->Cell($widths[3], 8, mb_substr($row['designation'], 0, 23), 1, 0, 'L', $fill);
            $pdf->Cell($widths[4], 8, mb_substr($row['department'], 0, 18), 1, 0, 'L', $fill);
            $pdf->Cell($widths[5], 8, mb_substr($row['workplace'], 0, 18), 1, 0, 'L', $fill);
            $pdf->Cell($widths[6], 8, $row['empType'], 1, 0, 'C', $fill);
            $pdf->Cell($widths[7], 8, $row['workingDays'], 1, 0, 'C', $fill);

            $pdf->SetTextColor(0, 128, 0);
            $pdf->Cell($widths[8], 8, $row['present'], 1, 0, 'C', $fill);
            $pdf->SetTextColor(0, 0, 0);

            $pdf->SetTextColor(255, 0, 0);
            $pdf->Cell($widths[9], 8, $row['absent'], 1, 0, 'C', $fill);
            $pdf->SetTextColor(0, 0, 0);

            $pdf->Cell($widths[10], 8, $row['leave'], 1, 0, 'C', $fill);
            $pdf->Cell($widths[11], 8, $row['dayOff'], 1, 0, 'C', $fill);

            $pdf->SetTextColor(255, 140, 0);
            $pdf->Cell($widths[12], 8, $row['late'], 1, 0, 'C', $fill);
            $pdf->SetTextColor(0, 0, 0);

            $pdf->Cell($widths[13], 8, (string) $row['approvedLates'], 1, 0, 'C', $fill);
            $pdf->Cell($widths[14], 8, (string) $row['finalLate'], 1, 0, 'C', $fill);
            $pdf->Cell($widths[15], 8, number_format((float) $row['deduction'], 2), 1, 0, 'R', $fill);
            $pdf->Cell($widths[16], 8, (string) $row['lateUnpaidAbsentDays'], 1, 0, 'C', $fill);

            $pdf->Cell($widths[17], 8, $row['joiningDate'], 1, 0, 'C', $fill);  // Join Date
            $pdf->Cell($widths[18], 8, $row['resignDate'], 1, 0, 'C', $fill);  // Resign Date
            $pdf->Cell($widths[19], 8, '-', 1, 0, 'C', $fill);  // Effect Date
            $pdf->Cell($widths[20], 8, '-', 1, 0, 'C', $fill);  // Remarks

            if ($row['idCheck'] === 'OK')
                $pdf->SetTextColor(0, 128, 0);
            else
                $pdf->SetTextColor(255, 0, 0);
            $pdf->Cell($widths[21], 8, $row['idCheck'], 1, 0, 'C', $fill);

            if ($row['nameCheck'] === 'OK')
                $pdf->SetTextColor(0, 128, 0);
            else
                $pdf->SetTextColor(255, 0, 0);
            $pdf->Cell($widths[22], 8, $row['nameCheck'], 1, 0, 'C', $fill);
            $pdf->SetTextColor(0, 0, 0);

            $pdf->Ln();

            $fill = !$fill;
        }

        $cleanProjectName = !empty($projectName) ? preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($projectName)) . '_' : '';
        $pdf->Output("payroll_attendance_{$cleanProjectName}{$fromDateStr}_to_{$toDateStr}.pdf", 'I');
    }

    public function joiningList()
    {
        $currentYear = date('Y');
        $currentMonth = date('m');
        $defaultCycle = $this->getPayrollCycleDates((int) $currentYear, (int) $currentMonth);
        $defaultFrom = $defaultCycle['start'];
        $defaultTo = $defaultCycle['end'];

        $filterType = $_GET['filter_type'] ?? 'monthly';
        $fromDate = $defaultFrom;
        $toDate = $defaultTo;

        // Fetch payroll projects
        $projectRes = $this->db->query('SELECT * FROM payroll_projects ORDER BY id DESC');
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : null;

        // Auto-synchronize dates from selected project (project dates take authoritative precedence)
        $resolvedFromProject = false;
        if ($payrollProjectId) {
            foreach ($payroll_projects as $prj) {
                if ((int) $prj['id'] === $payrollProjectId) {
                    $resolved = $this->resolveProjectCycleRange($prj);
                    $filterType = $resolved['filter_type'];
                    $fromDate = $resolved['start'];
                    $toDate = $resolved['end'];
                    $currentYear = (string) $resolved['year'];
                    $currentMonth = (string) $resolved['month'];
                    $_GET['year'] = $currentYear;
                    $_GET['month'] = $currentMonth;
                    $resolvedFromProject = true;
                    break;
                }
            }
        }

        if (!$resolvedFromProject) {
            if ($filterType === 'monthly') {
                $m = (int) ($_GET['month'] ?? $currentMonth);
                $y = (int) ($_GET['year'] ?? $currentYear);
                $cycle = $this->getPayrollCycleDates($y, $m);
                $fromDate = $cycle['start'];
                $toDate = $cycle['end'];
            } elseif ($filterType === 'custom') {
                $fromDate = !empty($_GET['from_date']) ? $_GET['from_date'] : $fromDate;
                $toDate = !empty($_GET['to_date']) ? $_GET['to_date'] : $toDate;
            }
        }

        $localSql = 'SELECT e.id as real_emp_id_fk, e.employee_id, e.full_name, desg.name AS designation, dept.name AS department,
                            e.workplace, e.joining_date, e.gross_salary, e.basic_salary
                     FROM employees e
                     LEFT JOIN designations desg ON e.designation_id = desg.id
                     LEFT JOIN departments dept ON e.department_id = dept.id
                     WHERE e.joining_date >= ? AND e.joining_date <= ?
                     ORDER BY e.joining_date ASC';

        $stmt = $this->db->prepare($localSql);
        $stmt->bind_param('ss', $fromDate, $toDate);
        $stmt->execute();
        $res = $stmt->get_result();

        $localEmployees = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $localEmployees[] = $row;
            }
        }
        $stmt->close();

        $projectEmployeeIds = [];
        $hasProjectRecords = false;
        if ($payrollProjectId) {
            $projQ = $this->db->query("SELECT employee_id FROM payslips WHERE payroll_project_id = $payrollProjectId UNION SELECT employee_id FROM attendance_monthly_update WHERE payroll_project_id = $payrollProjectId");
            if ($projQ && $projQ->num_rows > 0) {
                $hasProjectRecords = true;
                while ($pr = $projQ->fetch_assoc()) {
                    $projectEmployeeIds[$pr['employee_id']] = true;
                }
            }
        }

        $employees = [];
        foreach ($localEmployees as $localMatch) {
            $employees[] = [
                'employee_id' => $localMatch['employee_id'],
                'full_name' => $localMatch['full_name'] ?? '-',
                'department' => $localMatch['department'] ?? '-',
                'designation' => $localMatch['designation'] ?? '-',
                'workplace' => $localMatch['workplace'] ?? '-',
                'joining_date' => $localMatch['joining_date'],
                'gross_salary' => $localMatch['gross_salary'] ?? 0,
                'basic_salary' => $localMatch['basic_salary'] ?? 0,
            ];
        }

        $page_title = 'Payroll Joining List';
        $current_route = 'payroll-joining-list';

        $this->view('payrolls/payslips/joining-list', [
            'page_title' => $page_title,
            'current_route' => $current_route,
            'payroll_projects' => $payroll_projects,
            'employees' => $employees,
            'filter_type' => $filterType,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'selected_month' => $_GET['month'] ?? $currentMonth,
            'selected_year' => $_GET['year'] ?? $currentYear,
            'payroll_project_id' => $payrollProjectId
        ]);
    }

    public function exportJoiningListPDF()
    {
        $currentYear = date('Y');
        $currentMonth = date('m');
        $defaultCycle = $this->getPayrollCycleDates((int) $currentYear, (int) $currentMonth);
        $defaultFrom = $defaultCycle['start'];
        $defaultTo = $defaultCycle['end'];

        $filterType = $_GET['filter_type'] ?? 'monthly';
        $fromDate = $defaultFrom;
        $toDate = $defaultTo;

        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : null;

        $projectName = '';
        $resolvedFromProject = false;
        if ($payrollProjectId) {
            $pStmt = $this->db->prepare('SELECT name, date, is_custom_date, start_date, end_date FROM payroll_projects WHERE id = ?');
            $pStmt->bind_param('i', $payrollProjectId);
            $pStmt->execute();
            $pRes = $pStmt->get_result();
            if ($pRow = $pRes->fetch_assoc()) {
                $projectName = $pRow['name'];
                $resolved = $this->resolveProjectCycleRange($pRow);
                $filterType = $resolved['filter_type'];
                $fromDate = $resolved['start'];
                $toDate = $resolved['end'];
                $_GET['year'] = (string) $resolved['year'];
                $_GET['month'] = (string) $resolved['month'];
                $resolvedFromProject = true;
            }
            $pStmt->close();
        }

        if (!$resolvedFromProject) {
            if ($filterType === 'monthly') {
                $m = (int) ($_GET['month'] ?? $currentMonth);
                $y = (int) ($_GET['year'] ?? $currentYear);
                $cycle = $this->getPayrollCycleDates($y, $m);
                $fromDate = $cycle['start'];
                $toDate = $cycle['end'];
            } elseif ($filterType === 'custom') {
                $fromDate = !empty($_GET['from_date']) ? $_GET['from_date'] : $fromDate;
                $toDate = !empty($_GET['to_date']) ? $_GET['to_date'] : $toDate;
            }
        }

        $localSql = 'SELECT e.id as real_emp_id_fk, e.employee_id, e.full_name, desg.name AS designation, dept.name AS department,
                            e.workplace, e.joining_date, e.gross_salary, e.basic_salary
                     FROM employees e
                     LEFT JOIN designations desg ON e.designation_id = desg.id
                     LEFT JOIN departments dept ON e.department_id = dept.id
                     WHERE e.joining_date >= ? AND e.joining_date <= ?
                     ORDER BY e.joining_date ASC';

        $stmt = $this->db->prepare($localSql);
        $stmt->bind_param('ss', $fromDate, $toDate);
        $stmt->execute();
        $res = $stmt->get_result();

        $localEmployees = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $localEmployees[] = $row;
            }
        }
        $stmt->close();

        $projectEmployeeIds = [];
        $hasProjectRecords = false;
        if ($payrollProjectId) {
            $projQ = $this->db->query("SELECT employee_id FROM payslips WHERE payroll_project_id = $payrollProjectId UNION SELECT employee_id FROM attendance_monthly_update WHERE payroll_project_id = $payrollProjectId");
            if ($projQ && $projQ->num_rows > 0) {
                $hasProjectRecords = true;
                while ($pr = $projQ->fetch_assoc()) {
                    $projectEmployeeIds[$pr['employee_id']] = true;
                }
            }
        }

        $employees = [];
        foreach ($localEmployees as $localMatch) {
            $employees[] = [
                'employee_id' => $localMatch['employee_id'],
                'full_name' => $localMatch['full_name'] ?? '-',
                'department' => $localMatch['department'] ?? '-',
                'designation' => $localMatch['designation'] ?? '-',
                'workplace' => $localMatch['workplace'] ?? '-',
                'joining_date' => $localMatch['joining_date'],
                'gross_salary' => $localMatch['gross_salary'] ?? 0,
                'basic_salary' => $localMatch['basic_salary'] ?? 0,
            ];
        }

        $pdf = new \TCPDF('L', 'mm', 'A4');
        $pdf->SetCreator('TPHL ERP');
        $pdf->SetAuthor('Admin');
        $pdf->SetTitle('Joining List Report');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();

        $pdf->SetFont('helvetica', '', 9);

        $projectHeader = !empty($projectName) ? 'Project: ' . htmlspecialchars($projectName) . ' | ' : '';

        $html = '
        <div style="text-align:center;">
            <h1 style="color:#078134; margin:0; font-size:22px;">The Premium Homes Ltd</h1>
            <h3 style="color:#28B463; margin:3px 0; font-size:15px;">Joining List Report</h3>
            <p style="font-size:11px; color:#555; margin:2px 0;">' . $projectHeader . 'Date Range: ' . date('F d, Y', strtotime($fromDate)) . ' to ' . date('F d, Y', strtotime($toDate)) . '</p>
            <p style="font-size:11px; margin:2px 0;"><b>Total Records: </b> ' . count($employees) . '</p>
        </div>
        <br><br>
        <table border="1" cellpadding="5" cellspacing="0" width="100%">
            <thead>
                <tr style="background-color:#078134; color:#ffffff; font-weight:bold; font-size:10px;">
                    <th width="5%" style="text-align:center;">SL</th>
                    <th width="10%" style="text-align:center;">ID</th>
                    <th width="18%" style="text-align:left;">Name</th>
                    <th width="22%" style="text-align:left;">Department - Designation</th>
                    <th width="15%" style="text-align:center;">Workplace</th>
                    <th width="10%" style="text-align:center;">Joining Date</th>
                    <th width="10%" style="text-align:right;">Gross Salary</th>
                    <th width="10%" style="text-align:right;">Basic Salary</th>
                </tr>
            </thead>
            <tbody>';

        $sl = 1;
        if (empty($employees)) {
            $html .= '<tr><td colspan="8" style="text-align:center; padding:15px;"><b>No joined employees found for this period.</b></td></tr>';
        } else {
            foreach ($employees as $row) {
                $deptDesig = ($row['department'] ?? '-') . ' - ' . ($row['designation'] ?? '-');
                $html .= '<tr style="font-size:9px;">
                            <td width="5%" style="text-align:center;">' . $sl++ . '</td>
                            <td width="10%" style="text-align:center;">' . htmlspecialchars($row['employee_id']) . '</td>
                            <td width="18%" style="text-align:left;"><b>' . htmlspecialchars($row['full_name']) . '</b></td>
                            <td width="22%" style="text-align:left;">' . htmlspecialchars($deptDesig) . '</td>
                            <td width="15%" style="text-align:center;">' . htmlspecialchars($row['workplace'] ?? '-') . '</td>
                            <td width="10%" style="text-align:center;">' . htmlspecialchars($row['joining_date']) . '</td>
                            <td width="10%" style="text-align:right;">৳ ' . htmlspecialchars(number_format($row['gross_salary'] ?? 0, 2)) . '</td>
                            <td width="10%" style="text-align:right;">৳ ' . htmlspecialchars(number_format($row['basic_salary'] ?? 0, 2)) . '</td>
                          </tr>';
            }
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');

        if (ob_get_length()) {
            ob_end_clean();
        }
        $filename = 'Joining_List_Report_' . (!empty($projectName) ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $projectName) . '_' : '') . $fromDate . '_to_' . $toDate . '.pdf';
        $pdf->Output($filename, 'D');
        exit;
    }

    public function resignList()
    {
        $currentYear = date('Y');
        $currentMonth = date('m');
        $defaultCycle = $this->getPayrollCycleDates((int) $currentYear, (int) $currentMonth);
        $defaultFrom = $defaultCycle['start'];
        $defaultTo = $defaultCycle['end'];

        $filterType = $_GET['filter_type'] ?? 'monthly';
        $fromDate = $defaultFrom;
        $toDate = $defaultTo;

        // Fetch payroll projects
        $projectRes = $this->db->query('SELECT * FROM payroll_projects ORDER BY id DESC');
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : null;

        // Auto-synchronize dates from selected project
        $resolvedFromProject = false;
        if ($payrollProjectId) {
            foreach ($payroll_projects as $prj) {
                if ((int) $prj['id'] === $payrollProjectId) {
                    $resolved = $this->resolveProjectCycleRange($prj);
                    $filterType = $resolved['filter_type'];
                    $fromDate = $resolved['start'];
                    $toDate = $resolved['end'];
                    $currentYear = (string) $resolved['year'];
                    $currentMonth = (string) $resolved['month'];
                    $_GET['year'] = $currentYear;
                    $_GET['month'] = $currentMonth;
                    $resolvedFromProject = true;
                    break;
                }
            }
        }

        if (!$resolvedFromProject) {
            if ($filterType === 'monthly') {
                $m = (int) ($_GET['month'] ?? $currentMonth);
                $y = (int) ($_GET['year'] ?? $currentYear);
                $cycle = $this->getPayrollCycleDates($y, $m);
                $fromDate = $cycle['start'];
                $toDate = $cycle['end'];
            } elseif ($filterType === 'custom') {
                $fromDate = !empty($_GET['from_date']) ? $_GET['from_date'] : $defaultFrom;
                $toDate = !empty($_GET['to_date']) ? $_GET['to_date'] : $defaultTo;
            }
        }

        $sql = 'SELECT e.id as real_emp_id_fk, e.employee_id, e.full_name, desg.name AS designation, dept.name AS department,
                       e.workplace, e.resign_date, e.employee_status, e.gross_salary
                FROM employees e 
                LEFT JOIN designations desg ON e.designation_id = desg.id
                LEFT JOIN departments dept ON e.department_id = dept.id
                WHERE e.resign_date >= ? AND e.resign_date <= ?
                ORDER BY e.resign_date ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ss', $fromDate, $toDate);
        $stmt->execute();
        $res = $stmt->get_result();

        $localEmployees = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $localEmployees[] = $row;
            }
        }
        $stmt->close();

        // Project filter logic
        $projectEmployeeIds = [];
        $hasProjectRecords = false;
        if ($payrollProjectId) {
            $projQ = $this->db->query("SELECT employee_id FROM payslips WHERE payroll_project_id = $payrollProjectId UNION SELECT employee_id FROM attendance_monthly_update WHERE payroll_project_id = $payrollProjectId");
            if ($projQ && $projQ->num_rows > 0) {
                $hasProjectRecords = true;
                while ($pr = $projQ->fetch_assoc()) {
                    $projectEmployeeIds[$pr['employee_id']] = true;
                }
            }
        }

        $employees = [];
        foreach ($localEmployees as $row) {
            if ($payrollProjectId && $hasProjectRecords && !isset($projectEmployeeIds[$row['real_emp_id_fk']])) {
                continue;
            }
            $employees[] = $row;
        }

        $page_title = 'Resign List';
        $current_route = 'payroll-resign-list';

        $this->view('payrolls/payslips/resign-list', [
            'page_title' => $page_title,
            'current_route' => $current_route,
            'payroll_projects' => $payroll_projects,
            'employees' => $employees,
            'filter_type' => $filterType,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'selected_month' => $_GET['month'] ?? $currentMonth,
            'selected_year' => $_GET['year'] ?? $currentYear,
            'payroll_project_id' => $payrollProjectId
        ]);
    }

    public function exportResignListPDF()
    {
        $currentYear = date('Y');
        $currentMonth = date('m');
        $defaultCycle = $this->getPayrollCycleDates((int) $currentYear, (int) $currentMonth);
        $defaultFrom = $defaultCycle['start'];
        $defaultTo = $defaultCycle['end'];

        $filterType = $_GET['filter_type'] ?? 'monthly';
        $fromDate = $defaultFrom;
        $toDate = $defaultTo;

        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : null;

        $projectName = '';
        $resolvedFromProject = false;
        if ($payrollProjectId) {
            $pStmt = $this->db->prepare('SELECT name, date, is_custom_date, start_date, end_date FROM payroll_projects WHERE id = ?');
            $pStmt->bind_param('i', $payrollProjectId);
            $pStmt->execute();
            $pRes = $pStmt->get_result();
            if ($pRow = $pRes->fetch_assoc()) {
                $projectName = $pRow['name'];
                $resolved = $this->resolveProjectCycleRange($pRow);
                $filterType = $resolved['filter_type'];
                $fromDate = $resolved['start'];
                $toDate = $resolved['end'];
                $_GET['year'] = (string) $resolved['year'];
                $_GET['month'] = (string) $resolved['month'];
                $resolvedFromProject = true;
            }
            $pStmt->close();
        }

        if (!$resolvedFromProject) {
            if ($filterType === 'monthly') {
                $m = (int) ($_GET['month'] ?? $currentMonth);
                $y = (int) ($_GET['year'] ?? $currentYear);
                $cycle = $this->getPayrollCycleDates($y, $m);
                $fromDate = $cycle['start'];
                $toDate = $cycle['end'];
            } elseif ($filterType === 'custom') {
                $fromDate = !empty($_GET['from_date']) ? $_GET['from_date'] : $defaultFrom;
                $toDate = !empty($_GET['to_date']) ? $_GET['to_date'] : $defaultTo;
            }
        }

        $sql = 'SELECT e.id as real_emp_id_fk, e.employee_id, e.full_name, desg.name AS designation, dept.name AS department,
                       e.workplace, e.resign_date, e.employee_status, e.gross_salary
                FROM employees e 
                LEFT JOIN designations desg ON e.designation_id = desg.id
                LEFT JOIN departments dept ON e.department_id = dept.id
                WHERE e.resign_date >= ? AND e.resign_date <= ?
                ORDER BY e.resign_date ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ss', $fromDate, $toDate);
        $stmt->execute();
        $res = $stmt->get_result();

        $localEmployees = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $localEmployees[] = $row;
            }
        }
        $stmt->close();

        $projectEmployeeIds = [];
        $hasProjectRecords = false;
        if ($payrollProjectId) {
            $projQ = $this->db->query("SELECT employee_id FROM payslips WHERE payroll_project_id = $payrollProjectId UNION SELECT employee_id FROM attendance_monthly_update WHERE payroll_project_id = $payrollProjectId");
            if ($projQ && $projQ->num_rows > 0) {
                $hasProjectRecords = true;
                while ($pr = $projQ->fetch_assoc()) {
                    $projectEmployeeIds[$pr['employee_id']] = true;
                }
            }
        }

        $employees = [];
        foreach ($localEmployees as $row) {
            if ($payrollProjectId && $hasProjectRecords && !isset($projectEmployeeIds[$row['real_emp_id_fk']])) {
                continue;
            }
            $employees[] = $row;
        }

        $pdf = new \TCPDF('L', 'mm', 'A4');
        $pdf->SetCreator('TPHL ERP');
        $pdf->SetAuthor('Admin');
        $pdf->SetTitle('Resign List Report');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();

        $pdf->SetFont('helvetica', '', 9);

        $projectHeader = !empty($projectName) ? 'Project: ' . htmlspecialchars($projectName) . ' | ' : '';

        $html = '
        <div style="text-align:center;">
            <h1 style="color:#078134; margin:0; font-size:22px;">The Premium Homes Ltd</h1>
            <h3 style="color:#28B463; margin:3px 0; font-size:15px;">Resign List Report</h3>
            <p style="font-size:11px; color:#555; margin:2px 0;">' . $projectHeader . 'Date Range: ' . date('F d, Y', strtotime($fromDate)) . ' to ' . date('F d, Y', strtotime($toDate)) . '</p>
            <p style="font-size:11px; margin:2px 0;"><b>Total Records: </b> ' . count($employees) . '</p>
        </div>
        <br><br>
        <table border="1" cellpadding="5" cellspacing="0" width="100%">
            <thead>
                <tr style="background-color:#078134; color:#ffffff; font-weight:bold; font-size:10px;">
                    <th width="5%" style="text-align:center;">SL</th>
                    <th width="10%" style="text-align:center;">ID</th>
                    <th width="18%" style="text-align:left;">Name</th>
                    <th width="25%" style="text-align:left;">Department - Designation</th>
                    <th width="12%" style="text-align:center;">Workplace</th>
                    <th width="12%" style="text-align:center;">Last Working Day</th>
                    <th width="8%" style="text-align:center;">Status</th>
                    <th width="10%" style="text-align:center;">Salary</th>
                </tr>
            </thead>
            <tbody>';

        $sl = 1;
        if (empty($employees)) {
            $html .= '<tr><td colspan="8" style="text-align:center; padding:15px;"><b>No resigned employees found for this period.</b></td></tr>';
        } else {
            foreach ($employees as $row) {
                $deptDesig = ($row['department'] ?? '-') . ' - ' . ($row['designation'] ?? '-');
                $statusText = ucfirst($row['employee_status'] ?? '-');
                if (strtolower($row['employee_status'] ?? '') === 'resigned') {
                    $statusText = 'Resigned';
                }
                $html .= '<tr style="font-size:9px;">
                            <td width="5%" style="text-align:center;">' . $sl++ . '</td>
                            <td width="10%" style="text-align:center;">' . htmlspecialchars($row['employee_id']) . '</td>
                            <td width="18%" style="text-align:left;"><b>' . htmlspecialchars($row['full_name']) . '</b></td>
                            <td width="25%" style="text-align:left;">' . htmlspecialchars($deptDesig) . '</td>
                            <td width="12%" style="text-align:center;">' . htmlspecialchars($row['workplace'] ?? '-') . '</td>
                            <td width="12%" style="text-align:center;">' . htmlspecialchars($row['resign_date'] ?? '-') . '</td>
                            <td width="8%" style="text-align:center;">' . htmlspecialchars($statusText) . '</td>
                            <td width="10%" style="text-align:right;">৳ ' . htmlspecialchars(number_format($row['gross_salary'] ?? 0, 2)) . '</td>
                          </tr>';
            }
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');

        if (ob_get_length()) {
            ob_end_clean();
        }
        $filename = 'Resign_List_Report_' . (!empty($projectName) ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $projectName) . '_' : '') . $fromDate . '_to_' . $toDate . '.pdf';
        $pdf->Output($filename, 'D');
        exit;
    }

    public function payrollReports()
    {
        $validTabs = ['detailed-summary', 'summary-report', 'salary-report', 'liquidity-management'];
        $activeTab = $_GET['tab'] ?? 'detailed-summary';
        if (!in_array($activeTab, $validTabs, true)) {
            $activeTab = 'detailed-summary';
        }

        $chkSpec = $this->db->query("SHOW COLUMNS FROM payslips LIKE 'special_allowance'");
        if ($chkSpec && $chkSpec->num_rows === 0) {
            $this->db->query('ALTER TABLE payslips ADD COLUMN special_allowance DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER house_rent_allowance');
        }

        // Projects ordered DESC for single-project selectors
        $projectRes = $this->db->query('SELECT * FROM payroll_projects ORDER BY id DESC');
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        // Projects ordered ASC for From/To range in Summary Report
        $projectAscRes = $this->db->query("SELECT * FROM payroll_projects ORDER BY COALESCE(NULLIF(date, ''), start_date, '1970-01-01') ASC, id ASC");
        $payroll_projects_asc = [];
        if ($projectAscRes) {
            while ($pRow = $projectAscRes->fetch_assoc()) {
                $payroll_projects_asc[] = $pRow;
            }
        }

        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== ''
            ? (int) $_GET['payroll_project_id']
            : (isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int) $_GET['project_id'] : null);

        if (!$payrollProjectId && !empty($payroll_projects)) {
            $payrollProjectId = (int) $payroll_projects[0]['id'];
        }

        $selectedProject = null;
        if ($payrollProjectId) {
            foreach ($payroll_projects as $p) {
                if ((int) $p['id'] === $payrollProjectId) {
                    $selectedProject = $p;
                    break;
                }
            }
        }

        // 1. Detailed Summary Data
        $departmentsData = [];
        if ($payrollProjectId) {
            $sqlDetailed = "
                SELECT p.id, p.net_salary, COALESCE(p.special_allowance, 0) as special_allowance,
                       e.full_name, e.employee_id as emp_id,
                       COALESCE(dept.name, 'Unassigned') as department_name, 
                       desg.name as designation_name
                FROM payslips p
                LEFT JOIN employees e ON p.employee_id = e.id
                LEFT JOIN departments dept ON e.department_id = dept.id
                LEFT JOIN designations desg ON e.designation_id = desg.id
                WHERE p.payroll_project_id = ? 
                  AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
                ORDER BY dept.name ASC, e.employee_id ASC
            ";
            $stmtDet = $this->db->prepare($sqlDetailed);
            if ($stmtDet) {
                $stmtDet->bind_param('i', $payrollProjectId);
                $stmtDet->execute();
                $resDet = $stmtDet->get_result();
                if ($resDet) {
                    while ($row = $resDet->fetch_assoc()) {
                        $dept = $row['department_name'];
                        if (!isset($departmentsData[$dept])) {
                            $departmentsData[$dept] = [
                                'employees' => [],
                                'total_payable' => 0,
                                'total_special_allowance' => 0
                            ];
                        }
                        $departmentsData[$dept]['employees'][] = $row;
                        $departmentsData[$dept]['total_payable'] += (float) $row['net_salary'];
                        $departmentsData[$dept]['total_special_allowance'] += (float) ($row['special_allowance'] ?? 0);
                    }
                }
                $stmtDet->close();
            }
        }

        // 2. Payroll Summary Report Data
        $fromProjectId = isset($_GET['from_project_id']) && $_GET['from_project_id'] !== '' ? (int) $_GET['from_project_id'] : $payrollProjectId;
        $toProjectId = isset($_GET['to_project_id']) && $_GET['to_project_id'] !== '' ? (int) $_GET['to_project_id'] : $payrollProjectId;

        $targetProjects = [];
        if ($fromProjectId && $toProjectId && !empty($payroll_projects_asc)) {
            $projectIds = array_map('intval', array_column($payroll_projects_asc, 'id'));
            $fromIndex = array_search($fromProjectId, $projectIds);
            $toIndex = array_search($toProjectId, $projectIds);

            if ($fromIndex !== false && $toIndex !== false) {
                $startIndex = min($fromIndex, $toIndex);
                $endIndex = max($fromIndex, $toIndex);
                $targetProjects = array_slice($payroll_projects_asc, $startIndex, $endIndex - $startIndex + 1);
            }
        }

        $summaryData = [
            'No of employees' => [],
            'Special Allowance (BDT)' => [],
            'Net Salary (BDT)' => [],
            'Tax Deducted(BDT)' => [],
            'Net Payable(BDT)' => [],
            'Salary via Bank(BDT)' => [],
            'Salary via Cash(BDT)' => []
        ];

        foreach ($targetProjects as $proj) {
            $pid = $proj['id'];
            foreach (array_keys($summaryData) as $key) {
                $summaryData[$key][$pid] = 0;
            }
        }

        if (!empty($targetProjects)) {
            $targetProjectIds = array_map('intval', array_column($targetProjects, 'id'));
            $inClause = implode(',', $targetProjectIds);

            $sqlSum = "
                SELECT p.id, p.payroll_project_id, p.net_salary, p.payment_method, p.employee_id,
                       COALESCE(p.special_allowance, 0) as special_allowance,
                       COALESCE(p.tax, 0) as tax_deducted,
                       COALESCE(p.bank_amount, 0) as bank_amount,
                       COALESCE(p.cash_amount, 0) as cash_amount
                FROM payslips p
                WHERE p.payroll_project_id IN ($inClause)
                  AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
            ";
            $resSum = $this->db->query($sqlSum);
            if ($resSum) {
                while ($row = $resSum->fetch_assoc()) {
                    $pid = (int) $row['payroll_project_id'];
                    if (!isset($summaryData['No of employees'][$pid])) {
                        continue;
                    }
                    $netSalary = (float) $row['net_salary'];
                    $specialAllowance = (float) ($row['special_allowance'] ?? 0);
                    $taxDeducted = (float) $row['tax_deducted'];
                    $bankAmount = (float) $row['bank_amount'];
                    $cashAmount = (float) $row['cash_amount'];

                    $summaryData['No of employees'][$pid] += 1;
                    $summaryData['Special Allowance (BDT)'][$pid] += $specialAllowance;
                    $summaryData['Net Salary (BDT)'][$pid] += ($netSalary + $taxDeducted);
                    $summaryData['Tax Deducted(BDT)'][$pid] += $taxDeducted;
                    $summaryData['Net Payable(BDT)'][$pid] += $netSalary;

                    if ($bankAmount > 0 || $cashAmount > 0) {
                        $summaryData['Salary via Bank(BDT)'][$pid] += $bankAmount;
                        $summaryData['Salary via Cash(BDT)'][$pid] += $cashAmount;
                    } else {
                        $method = strtolower($row['payment_method'] ?? '');
                        if ($method === 'bank' || $method === 'bank transfer') {
                            $summaryData['Salary via Bank(BDT)'][$pid] += $netSalary;
                        } elseif ($method === 'cash') {
                            $summaryData['Salary via Cash(BDT)'][$pid] += $netSalary;
                        }
                    }
                }
            }
        }

        // 3. Salary Report Data
        $reportType = $_GET['report_type'] ?? 'department';
        $salaryData = [];
        if ($payrollProjectId) {
            if ($reportType === 'department') {
                $sqlSal = "SELECT 
                            d.name AS dept_name, 
                            COUNT(p.id) AS no_of_emp,
                            SUM(COALESCE(p.special_allowance, 0)) AS special_allowance,
                            SUM(p.net_salary) AS total_amount
                        FROM payslips p
                        JOIN employees e ON p.employee_id = e.id
                        JOIN departments d ON e.department_id = d.id
                        WHERE p.payroll_project_id = ? 
                          AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
                        GROUP BY d.id
                        ORDER BY d.name ASC";
            } else {
                $sqlSal = "SELECT 
                            IFNULL(ob.name, 'Unassigned') AS office_name, 
                            COUNT(p.id) AS no_of_emp,
                            SUM(COALESCE(p.special_allowance, 0)) AS special_allowance,
                            SUM(p.net_salary) AS total_amount,
                            SUM(CASE 
                                WHEN (p.bank_amount > 0 OR p.cash_amount > 0) THEN COALESCE(p.bank_amount, 0)
                                WHEN LOWER(COALESCE(p.payment_method, '')) LIKE '%bank%' THEN p.net_salary
                                ELSE 0 
                            END) AS bank_amount,
                            SUM(CASE 
                                WHEN (p.bank_amount > 0 OR p.cash_amount > 0) THEN COALESCE(p.cash_amount, 0)
                                WHEN LOWER(COALESCE(p.payment_method, '')) LIKE '%cash%' THEN p.net_salary
                                ELSE 0 
                            END) AS cash_amount
                        FROM payslips p
                        JOIN employees e ON p.employee_id = e.id
                        LEFT JOIN office_branches ob ON e.office_branch_id = ob.id
                        WHERE p.payroll_project_id = ? 
                          AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
                        GROUP BY ob.id
                        ORDER BY office_name ASC";
            }
            $stmtSal = $this->db->prepare($sqlSal);
            if ($stmtSal) {
                $stmtSal->bind_param('i', $payrollProjectId);
                $stmtSal->execute();
                $resSal = $stmtSal->get_result();
                if ($resSal) {
                    while ($row = $resSal->fetch_assoc()) {
                        $salaryData[] = $row;
                    }
                }
                $stmtSal->close();
            }
        }

        // 4. Liquidity Management Data
        $liquidity = $this->getLiquidityData($payrollProjectId);

        $this->view('payrolls/payslips/payroll-reports', [
            'page_title' => 'Payroll Reports',
            'current_route' => 'payroll-reports',
            'active_tab' => $activeTab,
            'payroll_projects' => $payroll_projects,
            'payroll_projects_asc' => $payroll_projects_asc,
            'payroll_project_id' => $payrollProjectId,
            'selectedProject' => $selectedProject,
            'departmentsData' => $departmentsData,
            'from_project_id' => $fromProjectId,
            'to_project_id' => $toProjectId,
            'targetProjects' => $targetProjects,
            'summaryData' => $summaryData,
            'reportType' => $reportType,
            'salaryData' => $salaryData,
            'totalRequirement' => $liquidity['totalRequirement'],
            'totalBankRequirement' => $liquidity['totalBankRequirement'],
            'totalCashRequirement' => $liquidity['totalCashRequirement'],
            'bankEmployees' => $liquidity['bankEmployees'],
            'cashEmployees' => $liquidity['cashEmployees'],
        ]);
    }

    public function detailedSummary()
    {
        $_GET['tab'] = 'detailed-summary';
        return $this->payrollReports();
    }

    public function exportDetailedSummaryPDF()
    {
        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : null;

        if (!$payrollProjectId) {
            echo 'Payroll Project is required.';
            exit;
        }

        $projName = '';
        $projDate = '';
        $q = $this->db->query("SELECT name, date FROM payroll_projects WHERE id = $payrollProjectId");
        if ($q && $r = $q->fetch_assoc()) {
            $projName = $r['name'];
            $projDate = $r['date'] ?? '';
        }

        $chkSpec = $this->db->query("SHOW COLUMNS FROM payslips LIKE 'special_allowance'");
        if ($chkSpec && $chkSpec->num_rows === 0) {
            $this->db->query('ALTER TABLE payslips ADD COLUMN special_allowance DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER house_rent_allowance');
        }

        $sql = "
            SELECT p.id, p.net_salary, COALESCE(p.special_allowance, 0) as special_allowance,
                   e.full_name, e.employee_id as emp_id,
                   COALESCE(dept.name, 'Unassigned') as department_name, 
                   desg.name as designation_name
            FROM payslips p
            LEFT JOIN employees e ON p.employee_id = e.id
            LEFT JOIN departments dept ON e.department_id = dept.id
            LEFT JOIN designations desg ON e.designation_id = desg.id
            WHERE p.payroll_project_id = ? 
              AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
            ORDER BY dept.name ASC, e.employee_id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $payrollProjectId);
        $stmt->execute();
        $res = $stmt->get_result();

        $departmentsData = [];
        $totalEmp = 0;
        $grandTotalSpecial = 0;
        $grandTotalPayable = 0;
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $dept = $row['department_name'];
                if (!isset($departmentsData[$dept])) {
                    $departmentsData[$dept] = [
                        'employees' => [],
                        'total_payable' => 0,
                        'total_special_allowance' => 0
                    ];
                }
                $departmentsData[$dept]['employees'][] = $row;
                $departmentsData[$dept]['total_payable'] += (float) $row['net_salary'];
                $departmentsData[$dept]['total_special_allowance'] += (float) ($row['special_allowance'] ?? 0);
                $grandTotalSpecial += (float) ($row['special_allowance'] ?? 0);
                $grandTotalPayable += (float) $row['net_salary'];
                $totalEmp++;
            }
        }

        $pdf = new \TCPDF('P', 'mm', 'A4');
        $pdf->SetCreator('TPHL ERP');
        $pdf->SetAuthor('Admin');
        $pdf->SetTitle('Detailed Summary Report');
        $pdf->SetMargins(10, 15, 10);
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();

        $pdf->SetFont('helvetica', '', 9);

        $html = '
        <div style="text-align:center;">
            <h1 style="color:#078134;">The Premium Homes Ltd</h1>
            <h3 style="color:#28B463;">Detailed Summary Report </h3>
            <p>Project: ' . htmlspecialchars($projName) . ($projDate ? ' (' . htmlspecialchars($projDate) . ')' : '') . '</p>
            <p><b>Total Employees: </b> ' . $totalEmp . '</p>
        </div>
        <br>
        <table border="1" cellpadding="5" width="100%">
            <thead>
                <tr style="background-color:#078134; color:#ffffff; font-weight:bold;">
                    <th width="13%" style="text-align:center;">Department</th>
                    <th width="5%" style="text-align:center;">SL</th>
                    <th width="20%" style="text-align:left;">Employee Name</th>
                    <th width="9%" style="text-align:center;">ID</th>
                    <th width="13%" style="text-align:left;">Designation</th>
                    <th width="12%" style="text-align:right;">Special Allowance</th>
                    <th width="14%" style="text-align:right;">Net Payable</th>
                    <th width="14%" style="text-align:right;">Total Payable</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($departmentsData as $deptName => $deptInfo) {
            $empCount = count($deptInfo['employees']);
            $totalPay = number_format($deptInfo['total_payable'], 2);
            $sl = 1;

            foreach ($deptInfo['employees'] as $index => $emp) {
                $html .= '<tr>';

                if ($index === 0) {
                    $html .= '<td width="13%" rowspan="' . $empCount . '" style="text-align:center; vertical-align:middle;">' . htmlspecialchars($deptName) . '</td>';
                }

                $html .= '<td width="5%" style="text-align:center;">' . $sl++ . '</td>';
                $html .= '<td width="20%" style="text-align:left;">' . htmlspecialchars($emp['full_name'] ?? '') . '</td>';
                $html .= '<td width="9%" style="text-align:center;">' . htmlspecialchars($emp['emp_id'] ?? '') . '</td>';
                $html .= '<td width="13%" style="text-align:left;">' . htmlspecialchars($emp['designation_name'] ?? '-') . '</td>';
                $html .= '<td width="12%" style="text-align:right;">' . number_format($emp['special_allowance'] ?? 0, 2) . '</td>';
                $html .= '<td width="14%" style="text-align:right;">' . number_format($emp['net_salary'] ?? 0, 2) . '</td>';

                if ($index === 0) {
                    $html .= '<td width="14%" rowspan="' . $empCount . '" style="text-align:right; vertical-align:middle; font-weight:bold;">' . $totalPay . '</td>';
                }

                $html .= '</tr>';
            }
        }

        if ($totalEmp > 0) {
            $html .= '<tr style="background-color:#f8f9fa; font-weight:bold;">
                        <td colspan="5" width="60%" style="text-align:right;">Grand Total (' . $totalEmp . ' Employees):</td>
                        <td width="12%" style="text-align:right;">' . number_format($grandTotalSpecial, 2) . '</td>
                        <td width="14%" style="text-align:right;">' . number_format($grandTotalPayable, 2) . '</td>
                        <td width="14%" style="text-align:right;">' . number_format($grandTotalPayable, 2) . '</td>
                      </tr>';
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output('Detailed_Summary_Report_' . preg_replace('/[^a-zA-Z0-9]/', '_', $projName) . '.pdf', 'I');
        exit;
    }

    public function summaryReport()
    {
        $_GET['tab'] = 'summary-report';
        return $this->payrollReports();
    }

    public function exportSummaryReportPDF()
    {
        $fromProjectId = isset($_GET['from_project_id']) && $_GET['from_project_id'] !== '' ? (int) $_GET['from_project_id'] : null;
        $toProjectId = isset($_GET['to_project_id']) && $_GET['to_project_id'] !== '' ? (int) $_GET['to_project_id'] : null;

        if (!$fromProjectId || !$toProjectId) {
            echo 'Both From and To Payroll Projects are required for PDF export.';
            exit;
        }

        $projectRes = $this->db->query("SELECT * FROM payroll_projects ORDER BY COALESCE(NULLIF(date, ''), start_date, '1970-01-01') ASC, id ASC");
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        $targetProjects = [];
        $projectIds = array_map('intval', array_column($payroll_projects, 'id'));
        $fromIndex = array_search($fromProjectId, $projectIds);
        $toIndex = array_search($toProjectId, $projectIds);

        if ($fromIndex !== false && $toIndex !== false) {
            $startIndex = min($fromIndex, $toIndex);
            $endIndex = max($fromIndex, $toIndex);
            $targetProjects = array_slice($payroll_projects, $startIndex, $endIndex - $startIndex + 1);
        }

        $data = [
            'No of employees' => [],
            'Special Allowance (BDT)' => [],
            'Net Salary (BDT)' => [],
            'Tax Deducted(BDT)' => [],
            'Net Payable(BDT)' => [],
            'Salary via Bank(BDT)' => [],
            'Salary via Cash(BDT)' => []
        ];

        // Pre-fill structure
        foreach ($targetProjects as $proj) {
            $pid = $proj['id'];
            foreach (array_keys($data) as $key) {
                $data[$key][$pid] = 0;
            }
        }

        if (!empty($targetProjects)) {
            $targetProjectIds = array_map('intval', array_column($targetProjects, 'id'));
            $inClause = implode(',', $targetProjectIds);

            $sql = "
                SELECT p.id, p.payroll_project_id, p.net_salary, p.payment_method, p.employee_id,
                       COALESCE(p.special_allowance, 0) as special_allowance,
                       COALESCE(p.tax, 0) as tax_deducted,
                       COALESCE(p.bank_amount, 0) as bank_amount,
                       COALESCE(p.cash_amount, 0) as cash_amount
                FROM payslips p
                WHERE p.payroll_project_id IN ($inClause)
                  AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
            ";

            $res = $this->db->query($sql);

            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $pid = (int) $row['payroll_project_id'];

                    if (!isset($data['No of employees'][$pid]))
                        continue;

                    $netSalary = (float) $row['net_salary'];
                    $specialAllowance = (float) ($row['special_allowance'] ?? 0);
                    $taxDeducted = (float) $row['tax_deducted'];
                    $bankAmount = (float) $row['bank_amount'];
                    $cashAmount = (float) $row['cash_amount'];

                    $data['No of employees'][$pid] += 1;
                    $data['Special Allowance (BDT)'][$pid] += $specialAllowance;
                    $data['Net Salary (BDT)'][$pid] += ($netSalary + $taxDeducted);
                    $data['Tax Deducted(BDT)'][$pid] += $taxDeducted;
                    $data['Net Payable(BDT)'][$pid] += $netSalary;

                    if ($bankAmount > 0 || $cashAmount > 0) {
                        $data['Salary via Bank(BDT)'][$pid] += $bankAmount;
                        $data['Salary via Cash(BDT)'][$pid] += $cashAmount;
                    } else {
                        $method = strtolower($row['payment_method'] ?? '');
                        if ($method === 'bank' || $method === 'bank transfer') {
                            $data['Salary via Bank(BDT)'][$pid] += $netSalary;
                        } elseif ($method === 'cash') {
                            $data['Salary via Cash(BDT)'][$pid] += $netSalary;
                        }
                    }
                }
            }
        }

        $pdf = new \TCPDF('L', 'mm', 'A4');
        $pdf->SetCreator('TPHL ERP');
        $pdf->SetAuthor('Admin');
        $pdf->SetTitle('Payroll Summary Report');
        $pdf->SetMargins(10, 15, 10);
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();

        $pdf->SetFont('helvetica', '', 9);

        $rangeSubtitle = '';
        if (!empty($targetProjects)) {
            $firstProj = $targetProjects[0];
            $lastProj = end($targetProjects);
            $rangeSubtitle = '<p style="font-size:11px; color:#555; margin:2px 0;">Range: ' . htmlspecialchars($firstProj['name']) . ' (' . htmlspecialchars($firstProj['date'] ?? '') . ') to ' . htmlspecialchars($lastProj['name']) . ' (' . htmlspecialchars($lastProj['date'] ?? '') . ')</p>';
        }

        $html = '
        <div style="text-align:center;">
            <h1 style="color:#078134; margin:0; font-size:22px;">The Premium Homes Ltd</h1>
            <h3 style="color:#28B463; margin:3px 0; font-size:15px;">Payroll Summary Report</h3>
            ' . $rangeSubtitle . '
        </div>
        <br>
        <table border="1" cellpadding="5" width="100%">
            <thead>
                <tr style="background-color:#078134; color:#ffffff; font-weight:bold; text-align:center;">
                    <th width="30%">Particulars</th>';

        foreach ($targetProjects as $proj) {
            $title = $proj['name'] . '<br><small>(' . ($proj['date'] ?? '') . ')</small>';
            $html .= '<th width="15%">' . $title . '</th>';
        }

        $html .= '  <th width="12%">Growth in (%)<br>Before Last</th>
                    <th width="12%">Growth in (%)<br>Last</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($data as $key => $monthlyValues) {
            $html .= '<tr style="text-align:center;">
                <td style="text-align:left; font-weight:bold;">' . htmlspecialchars($key) . '</td>';

            foreach ($targetProjects as $proj) {
                $pid = $proj['id'];
                $val = isset($monthlyValues[$pid]) ? $monthlyValues[$pid] : 0;
                $html .= '<td>' . (($key === 'No of employees') ? (int) $val : number_format($val, 2)) . '</td>';
            }

            $count = count($targetProjects);
            $valLast = 0;
            $valSecondLast = 0;
            $valThirdLast = 0;

            if ($count >= 1)
                $valLast = $monthlyValues[$targetProjects[$count - 1]['id']] ?? 0;
            if ($count >= 2)
                $valSecondLast = $monthlyValues[$targetProjects[$count - 2]['id']] ?? 0;
            if ($count >= 3)
                $valThirdLast = $monthlyValues[$targetProjects[$count - 3]['id']] ?? 0;

            $growthLast = 0;
            if ($valSecondLast != 0) {
                $growthLast = ($valLast - $valSecondLast) / $valSecondLast * 100;
            }

            $growthSecondLast = 0;
            if ($valThirdLast != 0) {
                $growthSecondLast = ($valSecondLast - $valThirdLast) / $valThirdLast * 100;
            }

            $formatG = function ($val) {
                $str = number_format($val, 2) . '%';
                if ($val > 0)
                    return '<span style="color:green;">+' . $str . '</span>';
                if ($val < 0)
                    return '<span style="color:red;">' . $str . '</span>';
                return '<span style="color:gray;">' . $str . '</span>';
            };

            $html .= '<td>' . $formatG($growthSecondLast) . '</td>
                      <td>' . $formatG($growthLast) . '</td>
            </tr>';
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output('Payroll_Summary_Report_' . time() . '.pdf', 'I');
        exit;
    }

    public function salaryReport()
    {
        $_GET['tab'] = 'salary-report';
        return $this->payrollReports();
    }

    public function exportSalaryReportPDF()
    {
        $reportType = $_GET['report_type'] ?? 'department';
        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : null;

        if (!$payrollProjectId) {
            echo 'Payroll Project is required for PDF export.';
            exit;
        }

        $chkSpec = $this->db->query("SHOW COLUMNS FROM payslips LIKE 'special_allowance'");
        if ($chkSpec && $chkSpec->num_rows === 0) {
            $this->db->query('ALTER TABLE payslips ADD COLUMN special_allowance DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER house_rent_allowance');
        }

        $projName = 'None';
        $projDate = '';
        $projRes = $this->db->query("SELECT name, date FROM payroll_projects WHERE id = $payrollProjectId");
        if ($projRes && $pRow = $projRes->fetch_assoc()) {
            $projName = $pRow['name'];
            $projDate = $pRow['date'];
        }

        $data = [];
        if ($reportType === 'department') {
            $sql = "SELECT 
                        d.name AS dept_name, 
                        COUNT(p.id) AS no_of_emp,
                        SUM(COALESCE(p.special_allowance, 0)) AS special_allowance,
                        SUM(p.net_salary) AS total_amount
                    FROM payslips p
                    JOIN employees e ON p.employee_id = e.id
                    JOIN departments d ON e.department_id = d.id
                    WHERE p.payroll_project_id = ? 
                      AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
                    GROUP BY d.id
                    ORDER BY d.name ASC";
            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $payrollProjectId);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res) {
                    while ($row = $res->fetch_assoc()) {
                        $data[] = $row;
                    }
                }
                $stmt->close();
            }
        } else {
            $sql = "SELECT 
                        IFNULL(ob.name, 'Unassigned') AS office_name, 
                        COUNT(p.id) AS no_of_emp,
                        SUM(COALESCE(p.special_allowance, 0)) AS special_allowance,
                        SUM(p.net_salary) AS total_amount,
                        SUM(CASE 
                            WHEN (p.bank_amount > 0 OR p.cash_amount > 0) THEN COALESCE(p.bank_amount, 0)
                            WHEN LOWER(COALESCE(p.payment_method, '')) LIKE '%bank%' THEN p.net_salary
                            ELSE 0 
                        END) AS bank_amount,
                        SUM(CASE 
                            WHEN (p.bank_amount > 0 OR p.cash_amount > 0) THEN COALESCE(p.cash_amount, 0)
                            WHEN LOWER(COALESCE(p.payment_method, '')) LIKE '%cash%' THEN p.net_salary
                            ELSE 0 
                        END) AS cash_amount
                    FROM payslips p
                    JOIN employees e ON p.employee_id = e.id
                    LEFT JOIN office_branches ob ON e.office_branch_id = ob.id
                    WHERE p.payroll_project_id = ? 
                      AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
                    GROUP BY ob.id
                    ORDER BY office_name ASC";
            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $payrollProjectId);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res) {
                    while ($row = $res->fetch_assoc()) {
                        $data[] = $row;
                    }
                }
                $stmt->close();
            }
        }

        $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        $pdf->SetCreator('TPHL-ERP');
        $pdf->SetAuthor('TPHL-ERP');
        $pdf->SetTitle('Salary Report - ' . ucfirst($reportType) . ' Wise');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage('L');
        $pdf->SetFont('helvetica', '', 10);

        $html = '<h2 style="text-align:center;">Salary Report (' . ucfirst($reportType) . ' Wise)</h2>';
        $html .= '<h4 style="text-align:center;">Payroll Project: ' . htmlspecialchars($projName) . ' (' . htmlspecialchars($projDate ?? '') . ')</h4><br>';

        $totalEmpCount = 0;
        $grandTotalSpecial = 0;
        $grandTotalAmount = 0;
        $grandTotalBank = 0;
        $grandTotalCash = 0;

        $html .= '<table border="1" cellpadding="5" cellspacing="0">';
        if ($reportType === 'department') {
            $html .= '<thead>
                        <tr style="background-color:#078134; color:#ffffff; font-weight:bold;">
                            <th width="10%" style="text-align:center;">SL</th>
                            <th width="35%" style="text-align:left;">Department Name</th>
                            <th width="15%" style="text-align:center;">No of Employees</th>
                            <th width="20%" style="text-align:right;">Special Allowance</th>
                            <th width="20%" style="text-align:right;">Amount</th>
                        </tr>
                      </thead><tbody>';
            $sl = 1;
            foreach ($data as $row) {
                $totalEmpCount += (int) ($row['no_of_emp'] ?? 0);
                $grandTotalSpecial += (float) ($row['special_allowance'] ?? 0);
                $grandTotalAmount += (float) ($row['total_amount'] ?? 0);
                $html .= '<tr>
                            <td width="10%" style="text-align:center;">' . $sl++ . '</td>
                            <td width="35%" style="text-align:left;">' . htmlspecialchars($row['dept_name']) . '</td>
                            <td width="15%" style="text-align:center;">' . $row['no_of_emp'] . '</td>
                            <td width="20%" style="text-align:right;">' . number_format($row['special_allowance'] ?? 0, 2) . '</td>
                            <td width="20%" style="text-align:right;">' . number_format($row['total_amount'], 2) . '</td>
                          </tr>';
            }
            if (!empty($data)) {
                $html .= '<tr style="background-color:#f8f9fa; font-weight:bold;">
                            <td colspan="2" width="45%" style="text-align:right;">Grand Total:</td>
                            <td width="15%" style="text-align:center;">' . $totalEmpCount . '</td>
                            <td width="20%" style="text-align:right;">' . number_format($grandTotalSpecial, 2) . '</td>
                            <td width="20%" style="text-align:right;">' . number_format($grandTotalAmount, 2) . '</td>
                          </tr>';
            }
        } else {
            $html .= '<thead>
                        <tr style="background-color:#078134; color:#ffffff; font-weight:bold;">
                            <th width="25%" style="text-align:left;">Office Name</th>
                            <th width="15%" style="text-align:center;">No of Employees</th>
                            <th width="15%" style="text-align:right;">Special Allowance</th>
                            <th width="15%" style="text-align:right;">Total</th>
                            <th width="15%" style="text-align:right;">Bank</th>
                            <th width="15%" style="text-align:right;">Cash</th>
                        </tr>
                      </thead><tbody>';
            foreach ($data as $row) {
                $totalEmpCount += (int) ($row['no_of_emp'] ?? 0);
                $grandTotalSpecial += (float) ($row['special_allowance'] ?? 0);
                $grandTotalAmount += (float) ($row['total_amount'] ?? 0);
                $grandTotalBank += (float) ($row['bank_amount'] ?? 0);
                $grandTotalCash += (float) ($row['cash_amount'] ?? 0);
                $html .= '<tr>
                            <td width="25%" style="text-align:left;">' . htmlspecialchars($row['office_name']) . '</td>
                            <td width="15%" style="text-align:center;">' . $row['no_of_emp'] . '</td>
                            <td width="15%" style="text-align:right;">' . number_format($row['special_allowance'] ?? 0, 2) . '</td>
                            <td width="15%" style="text-align:right;">' . number_format($row['total_amount'], 2) . '</td>
                            <td width="15%" style="text-align:right;">' . number_format($row['bank_amount'], 2) . '</td>
                            <td width="15%" style="text-align:right;">' . number_format($row['cash_amount'], 2) . '</td>
                          </tr>';
            }
            if (!empty($data)) {
                $html .= '<tr style="background-color:#f8f9fa; font-weight:bold;">
                            <td width="25%" style="text-align:right;">Grand Total:</td>
                            <td width="15%" style="text-align:center;">' . $totalEmpCount . '</td>
                            <td width="15%" style="text-align:right;">' . number_format($grandTotalSpecial, 2) . '</td>
                            <td width="15%" style="text-align:right;">' . number_format($grandTotalAmount, 2) . '</td>
                            <td width="15%" style="text-align:right;">' . number_format($grandTotalBank, 2) . '</td>
                            <td width="15%" style="text-align:right;">' . number_format($grandTotalCash, 2) . '</td>
                          </tr>';
            }
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output('Salary_Report_' . ucfirst($reportType) . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $projName) . '.pdf', 'I');
        exit;
    }

    public function exportSalaryReportCSV()
    {
        $reportType = $_GET['report_type'] ?? 'department';
        $payrollProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== '' ? (int) $_GET['payroll_project_id'] : null;

        if (!$payrollProjectId) {
            echo 'Payroll Project is required for CSV export.';
            exit;
        }

        $chkSpec = $this->db->query("SHOW COLUMNS FROM payslips LIKE 'special_allowance'");
        if ($chkSpec && $chkSpec->num_rows === 0) {
            $this->db->query('ALTER TABLE payslips ADD COLUMN special_allowance DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER house_rent_allowance');
        }

        $projName = 'None';
        $projRes = $this->db->query("SELECT name FROM payroll_projects WHERE id = $payrollProjectId");
        if ($projRes && $pRow = $projRes->fetch_assoc()) {
            $projName = $pRow['name'];
        }

        $data = [];
        if ($reportType === 'department') {
            $sql = "SELECT 
                        d.name AS dept_name, 
                        COUNT(p.id) AS no_of_emp,
                        SUM(COALESCE(p.special_allowance, 0)) AS special_allowance,
                        SUM(p.net_salary) AS total_amount
                    FROM payslips p
                    JOIN employees e ON p.employee_id = e.id
                    JOIN departments d ON e.department_id = d.id
                    WHERE p.payroll_project_id = ? 
                      AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
                    GROUP BY d.id
                    ORDER BY d.name ASC";
            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $payrollProjectId);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res) {
                    while ($row = $res->fetch_assoc()) {
                        $data[] = $row;
                    }
                }
                $stmt->close();
            }
        } else {
            $sql = "SELECT 
                        IFNULL(ob.name, 'Unassigned') AS office_name, 
                        COUNT(p.id) AS no_of_emp,
                        SUM(COALESCE(p.special_allowance, 0)) AS special_allowance,
                        SUM(p.net_salary) AS total_amount,
                        SUM(CASE 
                            WHEN (p.bank_amount > 0 OR p.cash_amount > 0) THEN COALESCE(p.bank_amount, 0)
                            WHEN LOWER(COALESCE(p.payment_method, '')) LIKE '%bank%' THEN p.net_salary
                            ELSE 0 
                        END) AS bank_amount,
                        SUM(CASE 
                            WHEN (p.bank_amount > 0 OR p.cash_amount > 0) THEN COALESCE(p.cash_amount, 0)
                            WHEN LOWER(COALESCE(p.payment_method, '')) LIKE '%cash%' THEN p.net_salary
                            ELSE 0 
                        END) AS cash_amount
                    FROM payslips p
                    JOIN employees e ON p.employee_id = e.id
                    LEFT JOIN office_branches ob ON e.office_branch_id = ob.id
                    WHERE p.payroll_project_id = ? 
                      AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
                    GROUP BY ob.id
                    ORDER BY office_name ASC";
            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $payrollProjectId);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res) {
                    while ($row = $res->fetch_assoc()) {
                        $data[] = $row;
                    }
                }
                $stmt->close();
            }
        }

        $filename = 'Salary_Report_' . ucfirst($reportType) . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $projName) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        $output = fopen('php://output', 'w');

        if ($reportType === 'department') {
            fputcsv($output, ['Serial', 'Department Name', 'No of Employees', 'Special Allowance', 'Amount']);
            $sl = 1;
            foreach ($data as $row) {
                fputcsv($output, [
                    $sl++,
                    $row['dept_name'],
                    $row['no_of_emp'],
                    number_format($row['special_allowance'] ?? 0, 2, '.', ''),
                    number_format($row['total_amount'], 2, '.', '')
                ]);
            }
        } else {
            fputcsv($output, ['Office Name', 'No of Employees', 'Special Allowance', 'Total', 'Bank', 'Cash']);
            foreach ($data as $row) {
                fputcsv($output, [
                    $row['office_name'],
                    $row['no_of_emp'],
                    number_format($row['special_allowance'] ?? 0, 2, '.', ''),
                    number_format($row['total_amount'], 2, '.', ''),
                    number_format($row['bank_amount'], 2, '.', ''),
                    number_format($row['cash_amount'], 2, '.', '')
                ]);
            }
        }
        fclose($output);
        exit;
    }

    public function salaryHoldPage()
    {
        $currentYear = date('Y');
        $currentMonth = date('m');

        $selectedYear = isset($_GET['year']) ? $_GET['year'] : $currentYear;
        $selectedMonth = isset($_GET['month']) ? $_GET['month'] : $currentMonth;
        $selectedProject = isset($_GET['payroll_project_id']) ? $_GET['payroll_project_id'] : (isset($_GET['project_id']) ? $_GET['project_id'] : '');

        // Fetch payroll projects
        $projectRes = $this->db->query('SELECT * FROM payroll_projects ORDER BY id DESC');
        $payroll_projects = [];
        if ($projectRes) {
            while ($pRow = $projectRes->fetch_assoc()) {
                $payroll_projects[] = $pRow;
            }
        }

        // Default to first project if not specified
        if (empty($selectedProject) && !empty($payroll_projects)) {
            $selectedProject = $payroll_projects[0]['id'];
        }

        // Auto-sync year & month from selected project if not explicitly set in $_GET
        if (!empty($selectedProject)) {
            foreach ($payroll_projects as $prj) {
                if ($prj['id'] == $selectedProject) {
                    if (empty($_GET['year']) || empty($_GET['month'])) {
                        $prjDateStr = !empty($prj['date']) ? $prj['date'] : ($prj['start_date'] ?? '');
                        if (!empty($prjDateStr)) {
                            $dateParts = explode('-', $prjDateStr);
                            if (count($dateParts) >= 2) {
                                $selectedYear = $dateParts[0];
                                $selectedMonth = $dateParts[1];
                            }
                        }
                    }
                    break;
                }
            }
        }

        // Fetch all active employees (for the select dropdown)
        $empRes = $this->db->query("SELECT id, employee_id, full_name, phone FROM employees WHERE employee_status = 'active' ORDER BY employee_id ASC");
        $employeesList = [];
        if ($empRes) {
            while ($eRow = $empRes->fetch_assoc()) {
                $employeesList[] = $eRow;
            }
        }

        $holds = [];
        if ($selectedProject) {
            $stmt = $this->db->prepare("
                SELECT p.id as payslip_id, p.net_salary, p.total_earning, p.salary_hold, p.remarks,
                       e.employee_id, e.full_name, e.gross_salary, dept.name as department_name, desg.name as designation_name
                FROM payslips p
                JOIN employees e ON p.employee_id = e.id
                LEFT JOIN departments dept ON e.department_id = dept.id
                LEFT JOIN designations desg ON e.designation_id = desg.id
                WHERE p.payroll_project_id = ? 
                  AND LOWER(TRIM(p.salary_hold)) = 'hold'
                ORDER BY e.employee_id ASC
            ");
            $projIdInt = (int) $selectedProject;
            $stmt->bind_param('i', $projIdInt);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res) {
                while ($h = $res->fetch_assoc()) {
                    $h['effective_amount'] = floatval($h['net_salary'] > 0 ? $h['net_salary'] : ($h['gross_salary'] ?? 0));
                    $holds[] = $h;
                }
            }
            $stmt->close();
        }

        $this->view('payrolls/payslips/salary_hold', [
            'current_route' => 'payroll-salary-hold',
            'page_title' => 'Salary Hold Management',
            'payroll_projects' => $payroll_projects,
            'employeesList' => $employeesList,
            'holds' => $holds,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'selectedProject' => $selectedProject
        ]);
    }

    public function salaryHoldSave()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || empty($input['project_id']) || empty($input['year']) || empty($input['month']) || empty($input['employee_id'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid or missing data.']);
            return;
        }

        $projectId = (int) $input['project_id'];
        $year = (int) $input['year'];
        $month = (int) $input['month'];
        $employeeId = (int) $input['employee_id'];
        $payslipMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-01';

        // Check if payslip already exists
        $checkStmt = $this->db->prepare('SELECT id FROM payslips WHERE employee_id = ? AND payroll_project_id = ? AND YEAR(payslip_month) = ? AND MONTH(payslip_month) = ?');
        $checkStmt->bind_param('iiii', $employeeId, $projectId, $year, $month);
        $checkStmt->execute();
        $res = $checkStmt->get_result();

        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $payslipId = $row['id'];
            $updateStmt = $this->db->prepare("UPDATE payslips SET salary_hold = 'Hold' WHERE id = ?");
            $updateStmt->bind_param('i', $payslipId);
            $updateStmt->execute();
            $updateStmt->close();
        } else {
            $grossSalary = 0.0;
            $eStmt = $this->db->prepare('SELECT gross_salary FROM employees WHERE id = ?');
            $eStmt->bind_param('i', $employeeId);
            $eStmt->execute();
            $eRes = $eStmt->get_result();
            if ($eRow = $eRes->fetch_assoc()) {
                $grossSalary = floatval($eRow['gross_salary'] ?? 0);
            }
            $eStmt->close();

            $draftStatus = 'draft';
            $insertStmt = $this->db->prepare("INSERT INTO payslips (employee_id, payroll_project_id, payslip_month, salary_hold, net_salary, total_earning, status) VALUES (?, ?, ?, 'Hold', ?, ?, ?)");
            $insertStmt->bind_param('iisdds', $employeeId, $projectId, $payslipMonth, $grossSalary, $grossSalary, $draftStatus);
            $insertStmt->execute();
            $insertStmt->close();
        }
        $checkStmt->close();

        echo json_encode(['success' => true, 'message' => 'Employee salary marked on Hold successfully.']);
    }

    public function salaryHoldRemove()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || empty($input['payslip_id'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid or missing payslip ID.']);
            return;
        }

        $payslipId = (int) $input['payslip_id'];
        $updateStmt = $this->db->prepare("UPDATE payslips SET salary_hold = '' WHERE id = ?");
        $updateStmt->bind_param('i', $payslipId);
        if ($updateStmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Salary Hold removed.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove Salary Hold.']);
        }
        $updateStmt->close();
    }

    private function getLiquidityData($payrollProjectId)
    {
        $totalRequirement = 0.0;
        $totalBankRequirement = 0.0;
        $totalCashRequirement = 0.0;
        $bankEmployees = [];
        $cashEmployees = [];

        if ($payrollProjectId) {
            $sql = "
                SELECT p.id as payslip_id, p.net_salary, p.payment_method, p.bank_amount, p.cash_amount,
                       e.id as emp_id_pk, e.employee_id, e.full_name, 
                       e.bank_name, e.account_number, e.account_holder_name,
                       COALESCE(dept.name, 'Unassigned') as department_name,
                       COALESCE(desg.name, 'N/A') as designation_name
                FROM payslips p
                JOIN employees e ON p.employee_id = e.id
                LEFT JOIN departments dept ON e.department_id = dept.id
                LEFT JOIN designations desg ON e.designation_id = desg.id
                WHERE p.payroll_project_id = ?
                  AND (p.is_excluded = 0 OR p.is_excluded IS NULL)
                ORDER BY dept.name ASC, e.employee_id ASC
            ";
            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $payrollProjectId);
                $stmt->execute();
                $res = $stmt->get_result();

                if ($res) {
                    while ($row = $res->fetch_assoc()) {
                        $netSalary = (float) $row['net_salary'];
                        $bankAmount = (float) ($row['bank_amount'] ?? 0);
                        $cashAmount = (float) ($row['cash_amount'] ?? 0);
                        $method = strtolower(trim($row['payment_method'] ?? ''));

                        $totalRequirement += $netSalary;

                        if ($bankAmount > 0 && $cashAmount > 0) {
                            $totalBankRequirement += $bankAmount;
                            $bankRow = $row;
                            $bankRow['payment_type'] = 'Bank';
                            $bankRow['disbursement_amount'] = $bankAmount;
                            $bankEmployees[] = $bankRow;

                            $totalCashRequirement += $cashAmount;
                            $cashRow = $row;
                            $cashRow['payment_type'] = 'Cash';
                            $cashRow['disbursement_amount'] = $cashAmount;
                            $cashEmployees[] = $cashRow;
                        } elseif ($bankAmount > 0) {
                            $totalBankRequirement += $netSalary;
                            $bankRow = $row;
                            $bankRow['payment_type'] = 'Bank';
                            $bankRow['disbursement_amount'] = $netSalary;
                            $bankEmployees[] = $bankRow;
                        } elseif ($cashAmount > 0) {
                            $totalCashRequirement += $netSalary;
                            $cashRow = $row;
                            $cashRow['payment_type'] = 'Cash';
                            $cashRow['disbursement_amount'] = $netSalary;
                            $cashEmployees[] = $cashRow;
                        } else {
                            if ($method === 'cash') {
                                $totalCashRequirement += $netSalary;
                                $row['payment_type'] = 'Cash';
                                $row['disbursement_amount'] = $netSalary;
                                $cashEmployees[] = $row;
                            } else {
                                $totalBankRequirement += $netSalary;
                                $row['payment_type'] = 'Bank';
                                $row['disbursement_amount'] = $netSalary;
                                $bankEmployees[] = $row;
                            }
                        }
                    }
                }
                $stmt->close();
            }
        }

        return [
            'totalRequirement' => $totalRequirement,
            'totalBankRequirement' => $totalBankRequirement,
            'totalCashRequirement' => $totalCashRequirement,
            'bankEmployees' => $bankEmployees,
            'cashEmployees' => $cashEmployees,
        ];
    }

    public function liquidityReport()
    {
        $_GET['tab'] = 'liquidity-management';
        return $this->payrollReports();
    }

    public function exportLiquidityReportPDF()
    {
        $selectedProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== ''
            ? (int) $_GET['payroll_project_id']
            : (isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int) $_GET['project_id'] : null);

        if (!$selectedProjectId) {
            echo 'Payroll Project is required for PDF export.';
            exit;
        }

        $projName = 'Payroll Project';
        $projDate = '';
        $projRes = $this->db->query("SELECT name, date, start_date, end_date FROM payroll_projects WHERE id = $selectedProjectId");
        if ($projRes && $pRow = $projRes->fetch_assoc()) {
            $projName = $pRow['name'];
            $projDate = !empty($pRow['date']) ? $pRow['date'] : ($pRow['start_date'] ?? '');
        }

        $data = $this->getLiquidityData($selectedProjectId);

        $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator('TPHL-ERP');
        $pdf->SetAuthor('TPHL-ERP');
        $pdf->SetTitle('Liquidity Management Report - ' . $projName);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage('L');
        $pdf->SetFont('helvetica', '', 9);

        $html = '<div style="text-align:center;">';
        $html .= '<h2 style="margin-bottom:4px; color:#1a1a1a;">Liquidity Management Report</h2>';
        $html .= '<h4 style="margin-top:0; color:#555555;">Project: ' . htmlspecialchars($projName) . ($projDate ? ' (' . htmlspecialchars($projDate) . ')' : '') . '</h4>';
        $html .= '</div><br>';

        // 3 Summary Cards
        $html .= '<table cellpadding="8" cellspacing="4" style="width:100%; margin-bottom:15px;">
            <tr>
                <td style="background-color:#e8f5e9; border:1px solid #c8e6c9; border-radius:4px; text-align:center;">
                    <span style="font-size:10px; color:#2e7d32; font-weight:bold;">TOTAL PAYROLL REQUIREMENT</span><br>
                    <span style="font-size:15px; font-weight:bold; color:#1b5e20;">BDT ' . number_format($data['totalRequirement'], 2) . '</span>
                </td>
                <td style="background-color:#e3f2fd; border:1px solid #bbdefb; border-radius:4px; text-align:center;">
                    <span style="font-size:10px; color:#1565c0; font-weight:bold;">BANK TRANSFER REQUIREMENT</span><br>
                    <span style="font-size:15px; font-weight:bold; color:#0d47a1;">BDT ' . number_format($data['totalBankRequirement'], 2) . '</span><br>
                    <span style="font-size:9px; color:#555;">(' . count($data['bankEmployees']) . ' Employees)</span>
                </td>
                <td style="background-color:#fff3e0; border:1px solid #ffe0b2; border-radius:4px; text-align:center;">
                    <span style="font-size:10px; color:#e65100; font-weight:bold;">CASH IN HAND REQUIREMENT</span><br>
                    <span style="font-size:15px; font-weight:bold; color:#bf360c;">BDT ' . number_format($data['totalCashRequirement'], 2) . '</span><br>
                    <span style="font-size:9px; color:#555;">(' . count($data['cashEmployees']) . ' Employees)</span>
                </td>
            </tr>
        </table><br>';

        // Table 1: Bank Transfer List
        $html .= '<h3 style="color:#0d47a1; margin-bottom:6px;">1. Bank Transfer Disbursement List</h3>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse:collapse; width:100%; font-size:9px;">
            <thead>
                <tr style="background-color:#0d47a1; color:#ffffff; font-weight:bold;">
                    <th width="5%" style="text-align:center;">SL</th>
                    <th width="12%" style="text-align:center;">Employee ID</th>
                    <th width="20%">Employee Name</th>
                    <th width="15%">Department</th>
                    <th width="10%" style="text-align:center;">Payment Type</th>
                    <th width="15%">Bank Name</th>
                    <th width="13%">Account Number</th>
                    <th width="10%" style="text-align:right;">Amount (BDT)</th>
                </tr>
            </thead>
            <tbody>';

        if (empty($data['bankEmployees'])) {
            $html .= '<tr><td colspan="8" style="text-align:center; padding:10px; color:#777;">No bank disbursement records found.</td></tr>';
        } else {
            $sl = 1;
            foreach ($data['bankEmployees'] as $bEmp) {
                $html .= '<tr>
                    <td style="text-align:center;">' . $sl++ . '</td>
                    <td style="text-align:center; font-weight:bold;">' . htmlspecialchars($bEmp['employee_id']) . '</td>
                    <td>' . htmlspecialchars($bEmp['full_name']) . '</td>
                    <td>' . htmlspecialchars($bEmp['department_name']) . '</td>
                    <td style="text-align:center;">' . htmlspecialchars($bEmp['payment_type'] ?? 'Bank') . '</td>
                    <td>' . htmlspecialchars($bEmp['bank_name'] ?: 'N/A') . '</td>
                    <td>' . htmlspecialchars($bEmp['account_number'] ?: 'N/A') . '</td>
                    <td style="text-align:right; font-weight:bold;">' . number_format($bEmp['disbursement_amount'], 2) . '</td>
                </tr>';
            }
        }

        $html .= '</tbody>
            <tfoot>
                <tr style="background-color:#e3f2fd; font-weight:bold;">
                    <td colspan="7" style="text-align:right;">Total Bank Transfer:</td>
                    <td style="text-align:right; color:#0d47a1;">' . number_format($data['totalBankRequirement'], 2) . '</td>
                </tr>
            </tfoot>
        </table><br><br>';

        // Table 2: Cash in Hand List
        $html .= '<h3 style="color:#bf360c; margin-bottom:6px;">2. Cash in Hand Disbursement List</h3>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse:collapse; width:100%; font-size:9px;">
            <thead>
                <tr style="background-color:#bf360c; color:#ffffff; font-weight:bold;">
                    <th width="6%" style="text-align:center;">SL</th>
                    <th width="16%" style="text-align:center;">Employee ID</th>
                    <th width="30%">Employee Name</th>
                    <th width="24%">Department</th>
                    <th width="12%" style="text-align:center;">Payment Type</th>
                    <th width="12%" style="text-align:right;">Amount (BDT)</th>
                </tr>
            </thead>
            <tbody>';

        if (empty($data['cashEmployees'])) {
            $html .= '<tr><td colspan="6" style="text-align:center; padding:10px; color:#777;">No cash disbursement records found.</td></tr>';
        } else {
            $sl = 1;
            foreach ($data['cashEmployees'] as $cEmp) {
                $html .= '<tr>
                    <td style="text-align:center;">' . $sl++ . '</td>
                    <td style="text-align:center; font-weight:bold;">' . htmlspecialchars($cEmp['employee_id']) . '</td>
                    <td>' . htmlspecialchars($cEmp['full_name']) . '</td>
                    <td>' . htmlspecialchars($cEmp['department_name']) . '</td>
                    <td style="text-align:center;">' . htmlspecialchars($cEmp['payment_type'] ?? 'Cash') . '</td>
                    <td style="text-align:right; font-weight:bold;">' . number_format($cEmp['disbursement_amount'], 2) . '</td>
                </tr>';
            }
        }

        $html .= '</tbody>
            <tfoot>
                <tr style="background-color:#fff3e0; font-weight:bold;">
                    <td colspan="5" style="text-align:right;">Total Cash in Hand:</td>
                    <td style="text-align:right; color:#bf360c;">' . number_format($data['totalCashRequirement'], 2) . '</td>
                </tr>
            </tfoot>
        </table>';

        $pdf->writeHTML($html, true, false, true, false, '');
        $cleanProj = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($projName));
        $pdf->Output("Liquidity_Management_Report_{$cleanProj}.pdf", 'I');
        exit;
    }

    public function exportLiquidityReportCSV()
    {
        $selectedProjectId = isset($_GET['payroll_project_id']) && $_GET['payroll_project_id'] !== ''
            ? (int) $_GET['payroll_project_id']
            : (isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int) $_GET['project_id'] : null);

        if (!$selectedProjectId) {
            echo 'Payroll Project is required for CSV export.';
            exit;
        }

        $projName = 'Payroll Project';
        $projRes = $this->db->query("SELECT name, date, start_date, end_date FROM payroll_projects WHERE id = $selectedProjectId");
        if ($projRes && $pRow = $projRes->fetch_assoc()) {
            $projName = $pRow['name'];
        }

        $data = $this->getLiquidityData($selectedProjectId);

        $cleanProj = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($projName));
        $filename = "Liquidity_Management_Report_{$cleanProj}_" . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Excel compatibility
        fwrite($out, "\u{FEFF}");

        // Header Title
        fputcsv($out, ['LIQUIDITY MANAGEMENT REPORT']);
        fputcsv($out, ['Project Name', $projName]);
        fputcsv($out, ['Generated At', date('Y-m-d H:i:s')]);
        fputcsv($out, []);

        // KPI Summary Block
        fputcsv($out, ['--- LIQUIDITY SUMMARY ---']);
        fputcsv($out, ['Metric', 'Amount (BDT)', 'Employee Count']);
        fputcsv($out, ['Total Payroll Requirement', number_format($data['totalRequirement'], 2, '.', ''), count($data['bankEmployees']) + count($data['cashEmployees'])]);
        fputcsv($out, ['Bank Transfer Requirement', number_format($data['totalBankRequirement'], 2, '.', ''), count($data['bankEmployees'])]);
        fputcsv($out, ['Cash in Hand Requirement', number_format($data['totalCashRequirement'], 2, '.', ''), count($data['cashEmployees'])]);
        fputcsv($out, []);

        // Bank Transfer List
        fputcsv($out, ['--- 1. BANK TRANSFER DISBURSEMENT LIST ---']);
        fputcsv($out, ['SL', 'Employee ID', 'Employee Name', 'Department', 'Payment Type', 'Bank Name', 'Account Number', 'Amount (BDT)']);
        $sl = 1;
        foreach ($data['bankEmployees'] as $bEmp) {
            fputcsv($out, [
                $sl++,
                $bEmp['employee_id'],
                $bEmp['full_name'],
                $bEmp['department_name'],
                $bEmp['payment_type'] ?? 'Bank',
                $bEmp['bank_name'] ?: 'N/A',
                $bEmp['account_number'] ? "'" . $bEmp['account_number'] : 'N/A',
                number_format($bEmp['disbursement_amount'], 2, '.', '')
            ]);
        }
        fputcsv($out, ['', '', '', '', '', '', 'Total Bank Transfer', number_format($data['totalBankRequirement'], 2, '.', '')]);
        fputcsv($out, []);

        // Cash in Hand List
        fputcsv($out, ['--- 2. CASH IN HAND DISBURSEMENT LIST ---']);
        fputcsv($out, ['SL', 'Employee ID', 'Employee Name', 'Department', 'Payment Type', 'Amount (BDT)']);
        $sl = 1;
        foreach ($data['cashEmployees'] as $cEmp) {
            fputcsv($out, [
                $sl++,
                $cEmp['employee_id'],
                $cEmp['full_name'],
                $cEmp['department_name'],
                $cEmp['payment_type'] ?? 'Cash',
                number_format($cEmp['disbursement_amount'], 2, '.', '')
            ]);
        }
        fputcsv($out, ['', '', '', '', 'Total Cash in Hand', number_format($data['totalCashRequirement'], 2, '.', '')]);

        fclose($out);
        exit;
    }
}
