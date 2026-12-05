<?php

class Employee extends Model
{
    protected $db;
    private static $officeBranchSchemaChecked = false;

    public function __construct($db = null)
    {
        parent::__construct($db);
        $this->ensureOfficeBranchSchema();
    }

    public function ensureOfficeBranchSchema()
    {
        if (self::$officeBranchSchemaChecked || !$this->db) {
            return;
        }
        self::$officeBranchSchemaChecked = true;

        try {
            // 1. Ensure office_branches table exists and has default branches
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `office_branches` (
                  `id` int NOT NULL AUTO_INCREMENT,
                  `name` varchar(255) NOT NULL,
                  `status` enum('active','inactive') DEFAULT 'active',
                  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
            $obCntRes = $this->db->query("SELECT COUNT(*) AS cnt FROM `office_branches`");
            if ($obCntRes && ($obCntRow = $obCntRes->fetch_assoc()) && (int)$obCntRow['cnt'] === 0) {
                $this->db->query("
                    INSERT INTO `office_branches` (`id`, `name`, `status`) VALUES
                    (1, 'Corporate Gulshan Office', 'active'),
                    (2, 'Ashulia Site Office', 'active'),
                    (3, 'Ati Site Office 2', 'active'),
                    (4, 'Shaymoli Zonal Office', 'active')
                ");
            }

            // 2. Ensure required columns on employees
            $empCols = [];
            $colRes = $this->db->query("SHOW COLUMNS FROM `employees`");
            if ($colRes) {
                while ($cRow = $colRes->fetch_assoc()) {
                    $empCols[$cRow['Field']] = true;
                }
            }

            $isBranchColNew = !isset($empCols['office_branch_id']);
            $isMealColNew   = !isset($empCols['is_meal_deduction']);

            if (!empty($empCols)) {
                $requiredEmpCols = [
                    'employee_id'         => "VARCHAR(100) NULL DEFAULT NULL",
                    'full_name'           => "VARCHAR(150) NULL DEFAULT NULL",
                    'gross_salary'        => "DECIMAL(15,2) NOT NULL DEFAULT 0.00",
                    'basic_salary'        => "DECIMAL(15,2) NOT NULL DEFAULT 0.00",
                    'per_meal_amount'     => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
                    'is_meal_deduction'   => "TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Subject to meal deduction, 0 = No deduction'",
                    'per_meal_percentage' => "DECIMAL(5,2) NOT NULL DEFAULT 100.00 COMMENT 'Percentage of standard meal amount employee pays'",
                    'username'            => "VARCHAR(100) NULL DEFAULT NULL",
                    'email'               => "VARCHAR(150) NULL DEFAULT NULL",
                    'father_name'         => "VARCHAR(150) NULL DEFAULT NULL",
                    'phone'               => "VARCHAR(50) NULL DEFAULT NULL",
                    'emergency_contact'   => "VARCHAR(50) NULL DEFAULT NULL",
                    'qualification'       => "VARCHAR(255) NULL DEFAULT NULL",
                    'experience'          => "VARCHAR(255) NULL DEFAULT NULL",
                    'address'             => "TEXT NULL DEFAULT NULL",
                    'pass_num'            => "VARCHAR(100) NULL DEFAULT NULL",
                    'nid'                 => "VARCHAR(100) NULL DEFAULT NULL",
                    'department_id'       => "INT NULL DEFAULT 0",
                    'designation_id'      => "INT NULL DEFAULT 0",
                    'dob'                 => "DATE NULL DEFAULT NULL",
                    'joining_date'        => "DATE NULL DEFAULT NULL",
                    'resign_date'         => "DATE NULL DEFAULT NULL",
                    'account_holder_name' => "VARCHAR(150) NULL DEFAULT NULL",
                    'account_number'      => "VARCHAR(100) NULL DEFAULT NULL",
                    'bank_name'           => "VARCHAR(150) NULL DEFAULT NULL",
                    'branch_name'         => "VARCHAR(150) NULL DEFAULT NULL",
                    'social_media1'       => "VARCHAR(255) NULL DEFAULT NULL",
                    'social_media2'       => "VARCHAR(255) NULL DEFAULT NULL",
                    'social_media3'       => "VARCHAR(255) NULL DEFAULT NULL",
                    'photo'               => "VARCHAR(255) NULL DEFAULT NULL",
                    'make_user'           => "TINYINT(1) NOT NULL DEFAULT 0",
                    'user_id'             => "INT NULL DEFAULT NULL",
                    'password'            => "VARCHAR(255) NULL DEFAULT NULL",
                    'created_by'          => "INT NULL DEFAULT NULL",
                    'employee_type'       => "VARCHAR(50) NULL DEFAULT 'full_time'",
                    'employee_status'     => "VARCHAR(50) NULL DEFAULT 'active'",
                    'workplace'           => "VARCHAR(150) NULL DEFAULT NULL",
                    'office_branch_id'    => "INT NULL DEFAULT 2",
                    'responsibilities'    => "TEXT NULL DEFAULT NULL",
                    'team_id'             => "INT NULL DEFAULT 0",
                    'is_team_leader'      => "TINYINT(1) NOT NULL DEFAULT 0",
                    'is_sales_co_leader'  => "TINYINT(1) NOT NULL DEFAULT 0",
                    'is_dept_head'        => "TINYINT(1) NOT NULL DEFAULT 0",
                    'reporting_user_id'   => "INT NULL DEFAULT NULL",
                    'deleted_at'          => "DATETIME NULL DEFAULT NULL",
                ];
                foreach ($requiredEmpCols as $colName => $colDef) {
                    if (!isset($empCols[$colName])) {
                        $this->db->query("ALTER TABLE `employees` ADD COLUMN `{$colName}` {$colDef}");
                    }
                }

                // Normalize any legacy zero-dates ('0000-00-00') to NULL safely (MySQL 8.0 NO_ZERO_DATE compatible)
                try {
                    $this->db->query("UPDATE `employees` SET `joining_date` = NULL WHERE CAST(`joining_date` AS CHAR) = '0000-00-00'");
                    $this->db->query("UPDATE `employees` SET `resign_date` = NULL WHERE CAST(`resign_date` AS CHAR) = '0000-00-00'");
                } catch (\Throwable $zde) {
                    // Ignore if read-only or not needed
                }
            }

            // Ensure employee_salary_items & employee_leave_balances tables exist
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `employee_salary_items` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `employee_id` int NOT NULL,
                    `payslip_item_id` int NOT NULL,
                    `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
                    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_emp_id` (`employee_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `employee_leave_balances` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `employee_id` int NOT NULL,
                    `leave_type_id` int NOT NULL,
                    `remaining_days` int NOT NULL DEFAULT 0,
                    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_emp_leave` (`employee_id`, `leave_type_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `leave_types` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `name` varchar(100) NOT NULL,
                    `total_days` int NOT NULL DEFAULT 0,
                    `is_paid` tinyint(1) NOT NULL DEFAULT 1,
                    `status` varchar(20) DEFAULT 'active',
                    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            // 3. Synchronize office_branch_id ONLY when newly added or NULL/0 (never overwrite existing live branch assignments)
            if ($isBranchColNew) {
                $this->db->query("UPDATE `employees` SET `office_branch_id` = 1 WHERE `workplace` LIKE '%Corporate%' OR `workplace` LIKE '%Gulshan%'");
                $this->db->query("UPDATE `employees` SET `office_branch_id` = 3 WHERE `workplace` LIKE '%Ati%'");
                $this->db->query("UPDATE `employees` SET `office_branch_id` = 4 WHERE `workplace` LIKE '%Zonal%' OR `workplace` LIKE '%Shaymoli%' OR `workplace` LIKE '%Shyamoli%'");
            }
            $this->db->query("UPDATE `employees` SET `office_branch_id` = 2 WHERE `office_branch_id` IS NULL OR `office_branch_id` = 0");

            // 4. Initialize is_meal_deduction ONLY on fresh schema migration or when 0 active employees are enabled
            if ($isMealColNew) {
                $this->db->query("UPDATE `employees` SET `is_meal_deduction` = 1 WHERE `per_meal_amount` > 0");
                $this->db->query("UPDATE `employees` SET `per_meal_percentage` = 50.00 WHERE `per_meal_amount` = 60");
            }

            $mealCntRes = $this->db->query("
                SELECT 
                    SUM(CASE WHEN `is_meal_deduction` = 1 THEN 1 ELSE 0 END) AS meal_cnt,
                    COUNT(*) AS total_active
                FROM `employees`
                WHERE `employee_status` = 'active' AND `deleted_at` IS NULL
            ");
            if ($mealCntRes && ($mRow = $mealCntRes->fetch_assoc())) {
                $mealCnt = (int)($mRow['meal_cnt'] ?? 0);
                $totalActive = (int)($mRow['total_active'] ?? 0);
                if ($totalActive > 0 && $mealCnt === 0) {
                    $this->db->query("UPDATE `employees` SET `is_meal_deduction` = 1 WHERE `employee_status` = 'active' AND `deleted_at` IS NULL");
                }
            }
        } catch (\Throwable $e) {
            error_log("Employee::ensureOfficeBranchSchema error: " . $e->getMessage());
        }
    }

    public function getPaginated($limit, $offset, $search = '', $department_id = '', $team_id = '', $workplace = '', $status_filter = '', $selected_month = '')
    {
        $this->ensureOfficeBranchSchema();
        $targetMonth = (!empty($selected_month) && preg_match('/^\d{4}-\d{2}$/', $selected_month)) ? $selected_month : date('Y-m');
        $startOfMonth = date('Y-m-01', strtotime($targetMonth . '-01'));
        $endOfMonth = date('Y-m-t', strtotime($targetMonth . '-01'));

        $sql = "SELECT e.*, 
                   desg.name AS designation_name, 
                   dept.name AS department_name ,
                   t.name AS team_name,
                   ob.name AS office_branch_name
            FROM employees AS e
            LEFT JOIN designations AS desg ON e.designation_id = desg.id
            LEFT JOIN departments AS dept ON e.department_id = dept.id
            LEFT JOIN teams AS t ON e.team_id = t.id
            LEFT JOIN office_branches AS ob ON ob.id = e.office_branch_id
            WHERE 1";

        $params = [];
        $types = "";

        if ($search) {
            $sql .= " AND (e.full_name LIKE ? 
                    OR e.phone LIKE ? 
                    OR e.email LIKE ? 
                    OR e.username LIKE ?
                    OR e.employee_id LIKE ?)";

            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $types .= "sssss";
        }

        if ($department_id) {
            $sql .= " AND e.department_id = ?";
            $params[] = (int) $department_id;
            $types .= "i";
        }

        if ($team_id) {
            $sql .= " AND e.team_id = ?";
            $params[] = (int) $team_id;
            $types .= "i";
        }

        if ($workplace) {
            $sql .= " AND e.workplace = ?";
            $params[] = $workplace;
            $types .= "s";
        }

        if ($status_filter === 'active') {
            $sql .= " AND LOWER(IFNULL(e.employee_status, '')) = 'active'";
        } elseif ($status_filter === 'inactive') {
            $sql .= " AND LOWER(IFNULL(e.employee_status, '')) IN ('inactive', 'terminated')";
        } elseif ($status_filter === 'recent_join') {
            $sql .= " AND e.joining_date >= ? AND e.joining_date <= ?";
            $params[] = $startOfMonth;
            $params[] = $endOfMonth;
            $types .= "ss";
        } elseif ($status_filter === 'recent_resign') {
            $sql .= " AND e.resign_date >= ? AND e.resign_date <= ?";
            $params[] = $startOfMonth;
            $params[] = $endOfMonth;
            $types .= "ss";
        }

        $sql .= " ORDER BY e.id DESC LIMIT ? OFFSET ?";
        $params[] = (int) $limit;
        $params[] = (int) $offset;
        $types .= "ii";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getAll()
    {
        $sql = $this->db->prepare("
        SELECT 
            e.id, 
            e.full_name, 
            e.photo, 
            e.employee_id,  
            e.joining_date,
            e.resign_date,
            e.email,
            desg.name AS designation_name,
            desg.id As designation_id, 
            dept.id AS department_id,
            dept.name AS department_name
        FROM employees AS e
        LEFT JOIN designations AS desg ON e.designation_id = desg.id
        LEFT JOIN departments AS dept ON e.department_id = dept.id
    ");

        if (!$sql->execute()) {
            return [];
        }

        $result = $sql->get_result();
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getActiveEmployees($departmentId = null)
    {
        $sql = "
            SELECT 
                e.id, 
                e.full_name, 
                e.photo, 
                e.employee_id,  
                e.joining_date,
                e.email,
                desg.name AS designation_name,
                desg.id AS designation_id, 
                dept.id AS department_id,
                dept.name AS department_name
            FROM employees AS e
            LEFT JOIN designations AS desg ON e.designation_id = desg.id
            LEFT JOIN departments AS dept ON e.department_id = dept.id
            WHERE (LOWER(IFNULL(e.employee_status, 'active')) = 'active')
              AND e.deleted_at IS NULL
              AND e.resign_date IS NULL
        ";
        if ($departmentId) {
            $sql .= " AND e.department_id = " . (int)$departmentId;
        }
        $sql .= " ORDER BY dept.name ASC, e.employee_id ASC, e.full_name ASC";

        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getTotalCount()
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM employees");
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return (int) $result['total'];
    }

    /**
     * Get count of active employees (used by Super Admin Home Dashboard).
     */
    public function getActiveCount()
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM employees WHERE LOWER(IFNULL(employee_status, '')) = 'active'");
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Get count of active employees joined/created within a standard period.
     */
    public function getActiveCountByPeriod($period)
    {
        if (empty($period) || $period === 'all_time') {
            return $this->getActiveCount();
        }

        switch ($period) {
            case 'daily':
                $where = "DATE(created_at) = CURDATE()";
                break;
            case 'weekly':
                $start = date('Y-m-d', strtotime('monday this week'));
                $end = date('Y-m-d', strtotime('sunday this week'));
                $where = "DATE(created_at) BETWEEN '{$start}' AND '{$end}'";
                break;
            case 'monthly':
                $start = date('Y-m-01');
                $end = date('Y-m-t');
                $where = "DATE(created_at) BETWEEN '{$start}' AND '{$end}'";
                break;
            case 'yearly':
                $start = date('Y-01-01');
                $end = date('Y-12-31');
                $where = "DATE(created_at) BETWEEN '{$start}' AND '{$end}'";
                break;
            case 'custom':
                $fromDate = $_GET['from_date'] ?? '1970-01-01';
                $toDate = $_GET['to_date'] ?? '2099-12-31';
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
                    return $this->getActiveCount();
                }
                $where = "DATE(created_at) >= '$fromDate' AND DATE(created_at) <= '$toDate'";
                break;
            default:
                return $this->getActiveCount();
        }

        $sql = "SELECT COUNT(*) AS total FROM employees WHERE LOWER(IFNULL(employee_status, '')) = 'active' AND $where";
        $result = $this->db->query($sql);
        return (int) ($result ? ($result->fetch_assoc()['total'] ?? 0) : 0);
    }

    public function getTotalCountByPeriod($period)
    {
        switch ($period) {
            case 'daily':
                $where = "DATE(created_at) = CURDATE()";
                break;
            case 'weekly':
                $where = "created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case 'monthly':
                $where = "created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'yearly':
                $where = "created_at >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
                break;
            case 'custom':
                $fromDate = $_GET['from_date'] ?? '1970-01-01';
                $toDate = $_GET['to_date'] ?? '2099-12-31';
                $where = "DATE(created_at) >= '$fromDate' AND DATE(created_at) <= '$toDate'";
                break;
            default:
                return $this->getTotalCount();
        }

        $sql = "SELECT COUNT(*) AS total FROM employees WHERE $where";
        $result = $this->db->query($sql);
        return (int) $result->fetch_assoc()['total'];
    }


    public function countAll($search = '', $department_id = '', $team_id = '', $workplace = '', $status_filter = '', $selected_month = '')
    {
        $targetMonth = (!empty($selected_month) && preg_match('/^\d{4}-\d{2}$/', $selected_month)) ? $selected_month : date('Y-m');
        $startOfMonth = date('Y-m-01', strtotime($targetMonth . '-01'));
        $endOfMonth = date('Y-m-t', strtotime($targetMonth . '-01'));

        $sql = "SELECT COUNT(*) as total FROM employees WHERE 1";
        $params = [];
        $types = "";

        if ($search) {
            $sql .= " AND (full_name LIKE ? OR phone LIKE ? OR email LIKE ? OR username LIKE ? OR employee_id LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $types .= "sssss";
        }

        if ($department_id) {
            $sql .= " AND department_id = ?";
            $params[] = (int) $department_id;
            $types .= "i";
        }

        if ($team_id) {
            $sql .= " AND team_id = ?";
            $params[] = (int) $team_id;
            $types .= "i";
        }

        if ($workplace) {
            $sql .= " AND workplace = ?";
            $params[] = $workplace;
            $types .= "s";
        }

        if ($status_filter === 'active') {
            $sql .= " AND LOWER(IFNULL(employee_status, '')) = 'active'";
        } elseif ($status_filter === 'inactive') {
            $sql .= " AND LOWER(IFNULL(employee_status, '')) IN ('inactive', 'terminated')";
        } elseif ($status_filter === 'recent_join') {
            $sql .= " AND joining_date >= ? AND joining_date <= ?";
            $params[] = $startOfMonth;
            $params[] = $endOfMonth;
            $types .= "ss";
        } elseif ($status_filter === 'recent_resign') {
            $sql .= " AND resign_date >= ? AND resign_date <= ?";
            $params[] = $startOfMonth;
            $params[] = $endOfMonth;
            $types .= "ss";
        }

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0;
        }
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $result = $res ? $res->fetch_assoc() : null;
        return (int) ($result['total'] ?? 0);
    }

    public function getStatsCounts($search = '', $department_id = '', $team_id = '', $workplace = '', $selected_month = '')
    {
        $targetMonth = (!empty($selected_month) && preg_match('/^\d{4}-\d{2}$/', $selected_month)) ? $selected_month : date('Y-m');
        $startOfMonth = date('Y-m-01', strtotime($targetMonth . '-01'));
        $endOfMonth = date('Y-m-t', strtotime($targetMonth . '-01'));

        $startEsc = $this->db->real_escape_string($startOfMonth);
        $endEsc = $this->db->real_escape_string($endOfMonth);

        $sql = "SELECT 
                    COUNT(*) AS total,
                    SUM(CASE WHEN LOWER(IFNULL(e.employee_status, '')) = 'active' THEN 1 ELSE 0 END) AS active_count,
                    SUM(CASE WHEN LOWER(IFNULL(e.employee_status, '')) IN ('inactive', 'terminated') THEN 1 ELSE 0 END) AS inactive_count,
                    SUM(CASE WHEN e.joining_date >= '{$startEsc}' AND e.joining_date <= '{$endEsc}' THEN 1 ELSE 0 END) AS recent_join_count,
                    SUM(CASE WHEN e.resign_date >= '{$startEsc}' AND e.resign_date <= '{$endEsc}' THEN 1 ELSE 0 END) AS recent_resign_count
                FROM employees AS e
                WHERE 1";

        $params = [];
        $types = "";

        if ($search) {
            $sql .= " AND (e.full_name LIKE ? 
                    OR e.phone LIKE ? 
                    OR e.email LIKE ? 
                    OR e.username LIKE ?
                    OR e.employee_id LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $types .= "sssss";
        }

        if ($department_id) {
            $sql .= " AND e.department_id = ?";
            $params[] = (int) $department_id;
            $types .= "i";
        }

        if ($team_id) {
            $sql .= " AND e.team_id = ?";
            $params[] = (int) $team_id;
            $types .= "i";
        }

        if ($workplace) {
            $sql .= " AND e.workplace = ?";
            $params[] = $workplace;
            $types .= "s";
        }

        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $resObj = $stmt->get_result();
                $res = $resObj ? $resObj->fetch_assoc() : null;
            } else {
                error_log("Employee::getStatsCounts prepare error: " . $this->db->error);
                $res = null;
            }
        } else {
            $resObj = $this->db->query($sql);
            if (!$resObj) {
                error_log("Employee::getStatsCounts query error: " . $this->db->error);
            }
            $res = $resObj ? $resObj->fetch_assoc() : null;
        }

        if (!$res) {
            // Defensive fallback in case of database engine syntax differences
            $fallbackRes = $this->db->query("SELECT COUNT(*) AS total FROM employees");
            $totalCount = $fallbackRes ? (int)($fallbackRes->fetch_assoc()['total'] ?? 0) : 0;
            return [
                'total' => $totalCount,
                'active' => $totalCount,
                'inactive' => 0,
                'recent_join' => 0,
                'recent_resign' => 0,
            ];
        }

        return [
            'total' => (int) ($res['total'] ?? 0),
            'active' => (int) ($res['active_count'] ?? 0),
            'inactive' => (int) ($res['inactive_count'] ?? 0),
            'recent_join' => (int) ($res['recent_join_count'] ?? 0),
            'recent_resign' => (int) ($res['recent_resign_count'] ?? 0),
        ];
    }

    public function getUniqueWorkplaces()
    {
        $sql = "SELECT DISTINCT workplace FROM employees WHERE workplace IS NOT NULL AND workplace != '' ORDER BY workplace ASC";
        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }
    public function create($data, $photoInputName = '')
    {
        $this->ensureOfficeBranchSchema();
        $photo = '';

        if (!empty($_FILES[$photoInputName]['name'])) {
            $photo = uploadImage($photoInputName, 'employees', 'fixed', 300, 300);
        }

        $stmt = $this->db->prepare("
        INSERT INTO employees (
            employee_id, full_name, gross_salary, basic_salary, per_meal_amount, is_meal_deduction, per_meal_percentage, username, email,
            father_name, phone, emergency_contact, qualification,
            experience, address, pass_num, nid,
            department_id, designation_id, dob, joining_date, resign_date,
            account_holder_name, account_number, bank_name, branch_name,
            social_media1, social_media2, social_media3,
            photo, make_user, password, created_by,
            employee_type, employee_status, workplace, office_branch_id, responsibilities, team_id, is_team_leader, is_sales_co_leader,
            is_dept_head, reporting_user_id
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

        if (!$stmt) {
            throw new \Exception("Employee create prepare failed: " . $this->db->error);
        }

        $dob = !empty($data['dob']) ? $data['dob'] : null;
        $joining_date = !empty($data['joining_date']) ? $data['joining_date'] : null;
        $resign_date = !empty($data['resign_date']) ? $data['resign_date'] : null;

        $password = !empty($data['password'])
            ? password_hash($data['password'], PASSWORD_DEFAULT)
            : '';

        $isMealDeduction = isset($data['is_meal_deduction']) ? (int)$data['is_meal_deduction'] : 0;
        $perMealPercentage = (isset($data['per_meal_percentage']) && $data['per_meal_percentage'] !== '') ? (float)$data['per_meal_percentage'] : 100.00;

        $is_dept_head = (int) ($data['is_dept_head'] ?? 0);
        $reporting_user_id = ($is_dept_head == 1) ? null : (!empty($data['reporting_user_id']) ? (int) $data['reporting_user_id'] : null);
        $workplace = !empty($data['workplace']) ? $data['workplace'] : null;
        $office_branch_id = !empty($data['office_branch_id']) ? (int) $data['office_branch_id'] : 2;
        $is_team_leader = (int) ($data['is_team_leader'] ?? 0);

        $stmt->bind_param(
            "ssdddidssssssssssiisssssssssssisisssisiiiii",
            $data['employee_id'],
            $data['full_name'],
            $data['gross_salary'],
            $data['basic_salary'],
            $data['per_meal_amount'],
            $isMealDeduction,
            $perMealPercentage,
            $data['username'],
            $data['email'],
            $data['father_name'],
            $data['phone'],
            $data['emergency_contact'],
            $data['qualification'],
            $data['experience'],
            $data['address'],
            $data['pass_num'],
            $data['nid'],
            $data['department_id'],
            $data['designation_id'],
            $dob,
            $joining_date,
            $resign_date,
            $data['account_holder_name'],
            $data['account_number'],
            $data['bank_name'],
            $data['branch_name'],
            $data['social_media1'],
            $data['social_media2'],
            $data['social_media3'],
            $photo,
            $data['make_user'],
            $password,
            $data['created_by'],
            $data['employee_type'],
            $data['employee_status'],
            $workplace,
            $office_branch_id,
            $data['responsibilities'],
            $data['team_id'],
            $is_team_leader,
            $data['is_sales_co_leader'],
            $is_dept_head,
            $reporting_user_id
        );

        if (!$stmt->execute()) {
            die("Employee Create Failed: " . $stmt->error);
        }

        $id = $this->db->insert_id;

        return $id;
    }



    public function getAllWithDesignation()
    {
        $stmt = $this->db->prepare("
        SELECT 
            e.id,
            e.full_name,
            e.email,
            e.gross_salary,
            e.basic_salary,
            e.per_meal_amount,
            e.employee_id,
            e.joining_date,
            e.designation_id,         
            d.name AS designation
        FROM employees e
        LEFT JOIN designations d ON e.designation_id = d.id
        ORDER BY e.full_name ASC
    ");

        if (!$stmt) {
            die("Prepare failed: " . $this->db->error);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $data;
    }

    //employee id find for edit
    public function find($id)
    {
        $this->ensureOfficeBranchSchema();
        $stmt = $this->db->prepare("SELECT 
    e.*,
    COALESCE(u.id, u_by_emp.id) as user_id,
    COALESCE(u.role_id, u_by_emp.role_id) as role_id, 
    COALESCE(u.secondary_role_id, u_by_emp.secondary_role_id) as secondary_role_id,
    desg.name AS designation_name, 
    dept.name AS department_name,
    t.name AS team_name,
    ob.name AS office_branch_name,
    rb.full_name AS reporting_boss_name
FROM employees AS e
LEFT JOIN designations AS desg ON e.designation_id = desg.id
LEFT JOIN departments AS dept ON e.department_id = dept.id
LEFT JOIN teams AS t ON e.team_id = t.id
LEFT JOIN office_branches AS ob ON ob.id = e.office_branch_id
LEFT JOIN users AS u ON u.id = e.user_id
LEFT JOIN users AS u_by_emp ON (u_by_emp.employee_id = e.id AND e.user_id IS NULL)
LEFT JOIN users AS rb ON rb.id = e.reporting_user_id
WHERE e.id = ?
");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function update($id, $data, $photoInputName = null)
    {
        $this->ensureOfficeBranchSchema();
        // 1 Get old employee
        $oldEmployee = $this->find($id);
        if (!$oldEmployee) {
            return false;
        }

        $oldPhoto = $oldEmployee['photo'] ?? '';

        // 2 Upload new photo (if any)
        $newPhoto = null;
        if ($photoInputName && !empty($_FILES[$photoInputName]['name'])) {
            $newPhoto = uploadImage($photoInputName, 'employees', 'fixed', 300, 300);
        }

        // 3 Decide final photo
        $finalPhoto = $newPhoto ?: $oldPhoto;

        // 4 Delete old photo if new uploaded
        if (
            $newPhoto &&
            !empty($oldPhoto) &&
            file_exists(dirname(__DIR__, 2) . "/public/uploads/employees/" . $oldPhoto)
        ) {
            unlink(dirname(__DIR__, 2) . "/public/uploads/employees/" . $oldPhoto);
        }

        // 5 Update query (WITH employee_id)
        $sql = "UPDATE employees SET
        employee_id = ?,
        full_name = ?, 
        gross_salary = ?,
        basic_salary = ?, 
        per_meal_amount = ?,
        is_meal_deduction = ?,
        per_meal_percentage = ?,
        username = ?, 
        email = ?, 
        father_name = ?, 
        phone = ?, 
        emergency_contact = ?,
        qualification = ?, 
        experience = ?, 
        address = ?, 
        pass_num = ?, 
        department_id = ?, 
        designation_id = ?, 
        dob = ?, 
        joining_date = ?,
        resign_date = ?,
        account_holder_name = ?, 
        account_number = ?, 
        bank_name = ?, 
        branch_name = ?, 
        social_media1 = ?, 
        social_media2 = ?, 
        social_media3 = ?, 
        photo = ?,
        make_user = ?,
        password = ?,
        created_by = ?,
        employee_type = ?,
        employee_status = ?,
        workplace = ?,
        office_branch_id = ?,
        responsibilities = ?,
        team_id = ?,
        is_team_leader = ?,
        is_sales_co_leader = ?,
        is_dept_head = ?,
        reporting_user_id = ?
    WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            error_log("Employee update prepare failed: " . $this->db->error);
            return false;
        }

        $isMealDeduction = isset($data['is_meal_deduction']) ? (int)$data['is_meal_deduction'] : 0;
        $perMealPercentage = (isset($data['per_meal_percentage']) && $data['per_meal_percentage'] !== '') ? (float)$data['per_meal_percentage'] : 100.00;

        $is_dept_head = (int) ($data['is_dept_head'] ?? 0);
        $reporting_user_id = ($is_dept_head == 1) ? null : (!empty($data['reporting_user_id']) ? (int) $data['reporting_user_id'] : null);
        $workplace = !empty($data['workplace']) ? $data['workplace'] : null;
        $office_branch_id = !empty($data['office_branch_id']) ? (int) $data['office_branch_id'] : 2;
        $is_team_leader = (int) ($data['is_team_leader'] ?? 0);

        $stmt->bind_param(
            "ssdddidsssssssssiisssssssssssisisssisiiiiii",
            $data['employee_id'],         // s  1
            $data['full_name'],           // s  2
            $data['gross_salary'],        // d  3
            $data['basic_salary'],        // d  4
            $data['per_meal_amount'],     // d  5
            $isMealDeduction,             // i  6
            $perMealPercentage,           // d  7
            $data['username'],            // s  8
            $data['email'],               // s  9
            $data['father_name'],         // s  10
            $data['phone'],               // s  11
            $data['emergency_contact'],   // s  12
            $data['qualification'],       // s  13
            $data['experience'],          // s  14
            $data['address'],             // s  15
            $data['pass_num'],            // s  16
            $data['department_id'],       // i  17
            $data['designation_id'],      // i  18
            $data['dob'],                 // s  19
            $data['joining_date'],        // s  20
            $data['resign_date'],         // s  21
            $data['account_holder_name'], // s  22
            $data['account_number'],      // s  23
            $data['bank_name'],           // s  24
            $data['branch_name'],         // s  25
            $data['social_media1'],       // s  26
            $data['social_media2'],       // s  27
            $data['social_media3'],       // s  28
            $finalPhoto,                  // s  29
            $data['make_user'],           // s  30
            $data['password'],            // s  31
            $data['created_by'],          // i  32
            $data['employee_type'],       // s  33
            $data['employee_status'],     // s  34
            $workplace,                   // s  35
            $office_branch_id,            // i  36
            $data['responsibilities'],    // s  37
            $data['team_id'],             // i  38
            $is_team_leader,              // i  39
            $data['is_sales_co_leader'],  // i  40
            $is_dept_head,                // i  41
            $reporting_user_id,           // i  42
            $id                           // i  43
        );


        if (!$stmt->execute()) {
            die("EMPLOYEE UPDATE FAILED<br>" .
                "ERROR: " . $stmt->error . "<br>" .
                "ERRNO: " . $stmt->errno);
        }
        return true;
    }


    public function delete($id)
    {
        foreach (['payslips', 'tasks', 'employees'] as $table) {

            if ($table == 'employees') {
                $sql = "DELETE FROM employees WHERE id = ?";
            } elseif ($table == 'tasks') {
                $sql = "DELETE FROM tasks WHERE user_id = ?"; // 
            } else {
                $sql = "DELETE FROM payslips WHERE employee_id = ?";
            }

            $stmt = $this->db->prepare($sql);

            if (!$stmt) {
                error_log("Prepare failed for table $table: " . $this->db->error);
                return false;
            }

            $stmt->bind_param("i", $id);

            if (!$stmt->execute()) {
                error_log("Delete failed in $table: " . $stmt->error);
                return false;
            }

            $stmt->close();
        }

        return true;
    }

    public function taskNotification()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $loggedUserId = $_SESSION['user']['id'] ?? null;
        if (!$loggedUserId)
            return [];

        //  Get employee ID
        $stmt = $this->db->prepare("SELECT id FROM employees WHERE user_id = ? LIMIT 1");
        $stmt->bind_param("i", $loggedUserId);

        $stmt->execute();
        $emp = $stmt->get_result()->fetch_assoc();
        if (!$emp)
            return [];

        $employeeId = (int) $emp['id'];

        //  Fetch notifications ONLY for incomplete tasks
        $stmt = $this->db->prepare("
        SELECT n.*, u.full_name AS assigned_by_name, t.progress, t.status
        FROM notifications n
        LEFT JOIN tasks t ON n.task_id = t.id
        LEFT JOIN users u ON n.assigned_by = u.id
        WHERE n.user_id = ?
          AND n.is_read = 0
          AND (t.status IS NULL OR t.status != 'completed')
        ORDER BY n.created_at DESC
    ");
        $stmt->bind_param("i", $employeeId);
        $stmt->execute();
        $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        return $notifications;
    }



    public function getDepartmentWiseEmp()
    {
        $stmt = $this->db->prepare("SELECT d.id,d.name AS dept_name,
        COUNT(e.id) AS total_employee
    FROM departments d
    LEFT JOIN designations desg ON desg.department_id = d.id
    LEFT JOIN employees e ON e.designation_id = desg.id
    GROUP BY d.id
    ORDER BY d.name ASC
    ");

        if (!$stmt) {
            return [];
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }


    public function birthdayNotification()
    {
        $stmt = $this->db->prepare(" SELECT e.id, e.full_name, e.dob, d.name AS designation_name, dep.name as dept_name
        FROM employees e
        LEFT JOIN designations d ON e.designation_id = d.id
        LEFT JOIN departments dep ON e.department_id = dep.id
        WHERE DATE_FORMAT(dob, '%m-%d') = DATE_FORMAT(CURDATE(), '%m-%d')
    ");
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT e.*, d.name as department_name, des.name as designation_name
                                    FROM employees e
                                    LEFT JOIN departments d ON e.department_id = d.id
                                    LEFT JOIN designations des ON e.designation_id = des.id
                                    WHERE e.id = ? AND e.deleted_at IS NULL");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    //     public function getAllForExport()
    // {
    //     $sql = "SELECT e.employee_id, e.full_name, e.email, e.phone,
    //                    dept.name AS department_name, desg.name AS designation_name,
    //                    e.joining_date, e.gross_salary
    //             FROM employees AS e
    //             LEFT JOIN departments AS dept ON e.department_id = dept.id
    //             LEFT JOIN designations AS desg ON e.designation_id = desg.id
    //             ORDER BY e.id DESC";

    //     $result = $this->db->query($sql);
    //     return $result->fetch_all(MYSQLI_ASSOC);
    // }
    public function getAllForExport($search = '', $department_id = '', $team_id = '', $workplace = '')
    {
        $sql = "SELECT e.*, 
                   dept.name AS department_name, 
                   desg.name AS designation_name
            FROM employees AS e
            LEFT JOIN departments AS dept ON e.department_id = dept.id
            LEFT JOIN designations AS desg ON e.designation_id = desg.id
            WHERE 1";

        $params = [];
        $types = "";

        if ($search) {
            $sql .= " AND (e.full_name LIKE ? 
                    OR e.phone LIKE ? 
                    OR e.email LIKE ? 
                    OR e.username LIKE ?
                    OR e.employee_id LIKE ?)";

            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $types .= "sssss";
        }

        if ($department_id) {
            $sql .= " AND e.department_id = ?";
            $params[] = $department_id;
            $types .= "i";
        }

        if ($team_id) {
            $sql .= " AND e.team_id = ?";
            $params[] = $team_id;
            $types .= "i";
        }

        if ($workplace) {
            $sql .= " AND e.workplace = ?";
            $params[] = $workplace;
            $types .= "s";
        }

        $sql .= " ORDER BY e.id DESC";

        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        } else {
            $result = $this->db->query($sql);
            return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        }
    }

    public function getSearchSuggestions($q)
    {
        $sql = "SELECT id, full_name, username, employee_id 
                FROM employees 
                WHERE full_name LIKE ? OR username LIKE ? OR employee_id LIKE ? 
                ORDER BY full_name ASC 
                LIMIT 15";
        $stmt = $this->db->prepare($sql);
        $likeQ = "%$q%";
        $stmt->bind_param("sss", $likeQ, $likeQ, $likeQ);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Get active employees for Meal Tracker filtered by branch and is_meal_deduction = 1
     * Also includes visiting employees from OTHER branches who have consumed/assigned meals at this branch in this project.
     */
    public function getActiveMealEmployeesByBranch($branchId, $projectId = null)
    {
        $this->ensureOfficeBranchSchema();

        $branchId = (int)$branchId;
        $projectClause = "";
        $visitingClause = "";
        if ($projectId) {
            $pId = (int)$projectId;
            $projectClause = " OR e.id IN (SELECT DISTINCT mr.employee_id FROM meal_records mr WHERE mr.meal_project_id = {$pId})";
            $visitingClause = " OR e.id IN (
                SELECT DISTINCT mr2.employee_id
                FROM meal_records mr2
                WHERE mr2.meal_project_id = {$pId}
                  AND mr2.office_branch_id = {$branchId}
                  AND (mr2.is_consumed = 1 OR mr2.is_branch_overridden = 1)
            )";
        }

        $sql = "SELECT e.id, e.employee_id, e.full_name, e.department_id, e.designation_id, 
                       e.per_meal_amount, e.is_meal_deduction, e.per_meal_percentage,
                       e.office_branch_id,
                       COALESCE(hb.name, CONCAT('Office #', e.office_branch_id)) AS home_branch_name,
                       CASE WHEN COALESCE(e.office_branch_id, 0) <> ? THEN 1 ELSE 0 END AS is_visiting,
                       d.name AS department_name, des.name AS designation_name
                FROM employees e
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN designations des ON e.designation_id = des.id
                LEFT JOIN office_branches hb ON e.office_branch_id = hb.id
                WHERE e.employee_status = 'active'
                  AND e.deleted_at IS NULL
                  AND (
                      (e.office_branch_id = ? AND (e.is_meal_deduction = 1 {$projectClause}))
                      {$visitingClause}
                  )
                ORDER BY is_visiting ASC, CAST(e.employee_id AS UNSIGNED) ASC, e.employee_id ASC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("ii", $branchId, $branchId);
        $stmt->execute();
        $res = $stmt->get_result();
        $employees = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        return $employees;
    }

    /**
     * Get today's meal context for a specific employee
     * Checks enrollment, attendance, 12:00 PM cutoff, and opt-out status
     */
    public function getTodayMealContext($employeeId, $date = null)
    {
        $oldTz = date_default_timezone_get();
        date_default_timezone_set('Asia/Dhaka');

        $employeeId = (int)$employeeId;
        $date = $date ? trim($date) : date('Y-m-d');
        $isBefore11 = (date('H:i') < '11:00');
        $isBefore12 = $isBefore11;

        // 1. Employee meal enrollment
        $empSql = "SELECT id, full_name, employee_id, is_meal_deduction, per_meal_percentage, office_branch_id FROM employees WHERE id = ? LIMIT 1";
        $stmt = $this->db->prepare($empSql);
        if (!$stmt) {
            date_default_timezone_set($oldTz);
            return null;
        }
        $stmt->bind_param("i", $employeeId);
        $stmt->execute();
        $res = $stmt->get_result();
        $employee = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$employee) {
            date_default_timezone_set($oldTz);
            return null;
        }

        $isEnrolled = ((int)($employee['is_meal_deduction'] ?? 0) === 1);

        // 2. Opt-out status for today
        $optSql = "SELECT status, opt_out_time FROM employee_meal_opt_outs WHERE employee_id = ? AND opt_out_date = ? LIMIT 1";
        $optStmt = $this->db->prepare($optSql);
        $isOptedOut = false;
        $optOutTime = null;
        $optStatus = null;
        if ($optStmt) {
            $optStmt->bind_param("is", $employeeId, $date);
            $optStmt->execute();
            $optRes = $optStmt->get_result();
            if ($optRes && $row = $optRes->fetch_assoc()) {
                $optStatus = $row['status'];
                $isOptedOut = ($optStatus === 'opt_out');
                $optOutTime = $row['opt_out_time'];
            }
            $optStmt->close();
        }

        // 3. Attendance for today (check emp_attendances AND Tipsoi-synced attendances)
        $attSql = "
            SELECT today_status, punch_in_time 
            FROM emp_attendances 
            WHERE employee_id = ? AND attendance_date = ? AND deleted_at IS NULL 
            LIMIT 1
        ";
        $attStmt = $this->db->prepare($attSql);
        $isPresent = false;
        $todayStatus = 'Absent';
        if ($attStmt) {
            $attStmt->bind_param("is", $employeeId, $date);
            $attStmt->execute();
            $attRes = $attStmt->get_result();
            if ($attRes && $arow = $attRes->fetch_assoc()) {
                $todayStatus = $arow['today_status'] ?? 'Absent';
                $isPresent = in_array($todayStatus, ['Present', 'Late', 'Half-Day']);
            }
            $attStmt->close();
        }

        if (!$isPresent) {
            $localAttCheck = $this->db->query("SHOW TABLES LIKE 'attendances'");
            if ($localAttCheck && $localAttCheck->num_rows > 0) {
                $empCode = trim((string)($employee['employee_id'] ?? ''));
                $localAttStmt = $this->db->prepare("
                    SELECT is_present, is_late, first_logged_time
                    FROM attendances
                    WHERE attendance_date = ?
                      AND (employee_id = ? OR (? <> '' AND LOWER(TRIM(office_id)) = LOWER(TRIM(?))))
                    LIMIT 1
                ");
                if ($localAttStmt) {
                    $localAttStmt->bind_param("siss", $date, $employeeId, $empCode, $empCode);
                    $localAttStmt->execute();
                    $localAttRes = $localAttStmt->get_result();
                    if ($localAttRes && $lar = $localAttRes->fetch_assoc()) {
                        $firstLog = trim((string)($lar['first_logged_time'] ?? '-'));
                        $isTipsoiPresent = ((int)($lar['is_present'] ?? 0) === 1)
                            || ((int)($lar['is_late'] ?? 0) === 1)
                            || ($firstLog !== '' && $firstLog !== '-');
                        if ($isTipsoiPresent) {
                            $isPresent = true;
                            $todayStatus = ((int)($lar['is_late'] ?? 0) === 1) ? 'Late' : 'Present';
                        }
                    }
                    $localAttStmt->close();
                }
            }
        }

        // 4. Effective meal count for today:
        if ($isOptedOut) {
            $mealActive = false;
        } else if ($optStatus === 'opt_in') {
            $mealActive = true;
        } else {
            $mealActive = ($isEnrolled && ($isPresent || $isBefore11));
        }

        // Auto-sync meal record for today ONLY if enrolled AND present/explicitly opted (never wipe active meals to 0 from page load)
        if ($isEnrolled && ($isPresent || $isOptedOut || $optStatus === 'opt_in')) {
            try {
                require_once __DIR__ . '/MealRecord.php';
                $mealModel = new MealRecord($this->db);
                $mealModel->syncSingleAttendanceRecord($employeeId, $date, $todayStatus);
            } catch (\Throwable $mErr) {
                // Silent catch
            }
        }

        // Check if today's meal_records row has an overridden branch
        $homeBranchId = (int)($employee['office_branch_id'] ?? 1);
        $todayBranchId = $homeBranchId;
        $isBranchOverridden = false;
        try {
            require_once __DIR__ . '/MealRecord.php';
            $mrModel = new MealRecord($this->db);
            $todayRec = $mrModel->getEmployeeMealRecordForDate($employeeId, $date);
            if ($todayRec && !empty($todayRec['office_branch_id'])) {
                $todayBranchId = (int)$todayRec['office_branch_id'];
                $isBranchOverridden = ((int)($todayRec['is_branch_overridden'] ?? 0) === 1) || ($todayBranchId !== $homeBranchId);
            }
        } catch (\Throwable $brErr) {
            // Silent catch
        }

        date_default_timezone_set($oldTz);

        return [
            'employee_id' => $employeeId,
            'office_id' => $employee['employee_id'],
            'full_name' => $employee['full_name'],
            'branch_id' => $todayBranchId,
            'home_branch_id' => $homeBranchId,
            'is_branch_overridden' => $isBranchOverridden,
            'is_enrolled' => $isEnrolled,
            'is_opted_out' => $isOptedOut,
            'opt_out_time' => $optOutTime,
            'is_present' => $isPresent,
            'today_status' => $todayStatus,
            'is_before_11' => $isBefore11,
            'is_before_12' => $isBefore12,
            'meal_active' => $mealActive,
            'date' => $date
        ];
    }

    /**
     * Get dynamic mapping of department_id to assigned teams
     */
    public function getDepartmentTeamsMapping(): array
    {
        $sql = "
            SELECT DISTINCT e.department_id, e.team_id, t.name AS team_name
            FROM employees e
            JOIN teams t ON e.team_id = t.id
            WHERE e.department_id IS NOT NULL 
              AND e.team_id IS NOT NULL 
              AND e.team_id > 0
            ORDER BY t.name ASC
        ";
        $res = $this->db->query($sql);
        $mapping = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $deptId = (int)$row['department_id'];
                $mapping[$deptId][] = [
                    'id' => (int)$row['team_id'],
                    'name' => $row['team_name']
                ];
            }
        }
        return $mapping;
    }
}


