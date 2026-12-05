<?php

class MealRecord extends Model
{
    protected $db;
    protected $lastError = null;
    private static $tablesChecked = false;

    public function __construct($db = null)
    {
        $this->db = $db ?: db();
        parent::__construct($this->db);
        $this->ensureTablesExist();
    }

    public function getLastError()
    {
        return $this->lastError;
    }

    /**
     * Auto-create meal module tables if they do not exist
     */
    public function ensureTablesExist()
    {
        if (self::$tablesChecked) {
            return;
        }

        try {
            // 1. employee_meal_opt_outs
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `employee_meal_opt_outs` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `employee_id` INT UNSIGNED NOT NULL,
                  `opt_out_date` DATE NOT NULL,
                  `status` ENUM('opt_out', 'opt_in') NOT NULL DEFAULT 'opt_out',
                  `opt_out_time` DATETIME NOT NULL,
                  `reason` VARCHAR(255) NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  UNIQUE KEY `uniq_emp_opt_date` (`employee_id`, `opt_out_date`),
                  KEY `idx_opt_date` (`opt_out_date`),
                  KEY `idx_emp_status` (`employee_id`, `status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // 2. meal_projects
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `meal_projects` (
                  `id` int(11) NOT NULL AUTO_INCREMENT,
                  `payroll_project_id` int(11) DEFAULT NULL,
                  `name` varchar(150) NOT NULL,
                  `from_date` date NOT NULL,
                  `to_date` date NOT NULL,
                  `standard_meal_amount` decimal(10,2) NOT NULL DEFAULT 120.00,
                  `status` enum('open','locked','settled') NOT NULL DEFAULT 'open',
                  `created_by` int(11) DEFAULT NULL,
                  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_payroll_project` (`payroll_project_id`),
                  KEY `idx_dates` (`from_date`, `to_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // 3. meal_records
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `meal_records` (
                  `id` bigint(20) NOT NULL AUTO_INCREMENT,
                  `meal_project_id` int(11) NOT NULL,
                  `office_branch_id` int(11) NOT NULL,
                  `employee_id` int(10) unsigned NOT NULL,
                  `meal_date` date NOT NULL,
                  `is_consumed` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Meal consumed, 0 = No meal',
                  `is_manual` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Manually set by Admin in Workplace, 0 = Auto sync',
                  `is_branch_overridden` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Daily meal branch switched by employee or admin',
                  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `unique_project_emp_date` (`meal_project_id`, `employee_id`, `meal_date`),
                  KEY `idx_project_branch` (`meal_project_id`, `office_branch_id`),
                  KEY `idx_emp_date` (`employee_id`, `meal_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // Ensure is_manual column exists in existing meal_records table
            $colCheck = $this->db->query("SHOW COLUMNS FROM `meal_records` LIKE 'is_manual'");
            if ($colCheck && $colCheck->num_rows === 0) {
                $this->db->query("ALTER TABLE `meal_records` ADD COLUMN `is_manual` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_consumed`");
            }

            // Ensure is_branch_overridden column exists in existing meal_records table
            $branchOvrCheck = $this->db->query("SHOW COLUMNS FROM `meal_records` LIKE 'is_branch_overridden'");
            if ($branchOvrCheck && $branchOvrCheck->num_rows === 0) {
                $this->db->query("ALTER TABLE `meal_records` ADD COLUMN `is_branch_overridden` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Daily meal branch switched by employee or admin' AFTER `is_manual`");
            }

            // 4. meal_guest_records
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `meal_guest_records` (
                  `id` int(11) NOT NULL AUTO_INCREMENT,
                  `meal_project_id` int(11) NOT NULL,
                  `office_branch_id` int(11) NOT NULL,
                  `meal_date` date NOT NULL,
                  `guest_count` int(11) NOT NULL DEFAULT 0,
                  `remarks` varchar(255) DEFAULT NULL,
                  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `unique_project_branch_date` (`meal_project_id`, `office_branch_id`, `meal_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // 5. meal_branch_switch_logs (Audit trail of who switched which employee's daily meal branch & when)
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `meal_branch_switch_logs` (
                  `id` bigint(20) NOT NULL AUTO_INCREMENT,
                  `meal_project_id` int(11) NOT NULL,
                  `employee_id` int(10) unsigned NOT NULL,
                  `meal_date` date NOT NULL,
                  `from_branch_id` int(11) DEFAULT NULL,
                  `to_branch_id` int(11) NOT NULL,
                  `is_consumed` tinyint(1) NOT NULL DEFAULT 1,
                  `switched_by_user_id` int(11) DEFAULT NULL,
                  `switched_by_name` varchar(150) DEFAULT NULL,
                  `switch_source` enum('employee_self','admin_transfer','grid_save') NOT NULL DEFAULT 'employee_self',
                  `note` varchar(255) DEFAULT NULL,
                  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_proj_date` (`meal_project_id`, `meal_date`),
                  KEY `idx_emp_date` (`employee_id`, `meal_date`),
                  KEY `idx_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            self::$tablesChecked = true;
        } catch (\Throwable $te) {
            error_log("MealRecord ensureTablesExist error: " . $te->getMessage());
        }
    }

    /**
     * Get all daily meal consumption records for a specific project & branch
     * Returns: [ employee_id => [ '2026-08-26' => 1, '2026-08-27' => 0, ... ] ]
     */
    public function getRecordsByProjectAndBranch($projectId, $branchId)
    {
        $projectId = (int)$projectId;
        $branchId = (int)$branchId;

        $sql = "
            SELECT mr.employee_id, mr.meal_date, mr.is_consumed
            FROM meal_records mr
            INNER JOIN employees e ON mr.employee_id = e.id
            WHERE mr.meal_project_id = ?
              AND COALESCE(NULLIF(mr.office_branch_id, 0), NULLIF(e.office_branch_id, 0), 1) = ?
        ";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("ii", $projectId, $branchId);
        $stmt->execute();
        $res = $stmt->get_result();

        $records = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $empId = (int)$row['employee_id'];
                $date = $row['meal_date'];
                $records[$empId][$date] = (int)$row['is_consumed'];
            }
        }
        $stmt->close();
        return $records;
    }

    /**
     * Get all daily meal records across ALL branches for a set of employees in a project.
     * Used by Meal Tracker Workspace to distinguish meals taken in another branch vs current branch.
     * Returns: [ empId => [ 'YYYY-MM-DD' => [ 'is_consumed' => 1|0, 'office_branch_id' => int, 'branch_name' => string, 'is_manual' => int, 'is_branch_overridden' => int ] ] ]
     */
    public function getAllRecordsByProjectForEmployees($projectId, array $employeeIds)
    {
        $this->ensureTablesExist();
        $projectId = (int)$projectId;
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $employeeIds), static function ($id) {
            return $id > 0;
        })));

        if ($projectId <= 0 || empty($cleanIds)) {
            return [];
        }

        $inClause = implode(',', $cleanIds);
        $sql = "
            SELECT mr.employee_id, mr.meal_date, mr.is_consumed, mr.is_manual, mr.is_branch_overridden,
                   COALESCE(NULLIF(mr.office_branch_id, 0), NULLIF(e.office_branch_id, 0), 1) AS effective_branch_id,
                   COALESCE(ob.name, CONCAT('Office #', COALESCE(NULLIF(mr.office_branch_id, 0), NULLIF(e.office_branch_id, 0), 1))) AS branch_name
            FROM meal_records mr
            INNER JOIN employees e ON mr.employee_id = e.id
            LEFT JOIN office_branches ob ON ob.id = COALESCE(NULLIF(mr.office_branch_id, 0), NULLIF(e.office_branch_id, 0), 1)
            WHERE mr.meal_project_id = {$projectId}
              AND mr.employee_id IN ({$inClause})
        ";

        $res = $this->db->query($sql);
        $map = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $empId = (int)$row['employee_id'];
                $date = $row['meal_date'];
                $map[$empId][$date] = [
                    'is_consumed' => (int)$row['is_consumed'],
                    'office_branch_id' => (int)$row['effective_branch_id'],
                    'branch_name' => $row['branch_name'],
                    'is_manual' => (int)($row['is_manual'] ?? 0),
                    'is_branch_overridden' => (int)($row['is_branch_overridden'] ?? 0)
                ];
            }
        }
        return $map;
    }

    /**
     * Get a single employee's meal record for a specific date (across the covering project)
     */
    public function getEmployeeMealRecordForDate($employeeId, $date)
    {
        $this->ensureTablesExist();
        $employeeId = (int)$employeeId;
        $date = trim((string)$date);
        if ($employeeId <= 0 || $date === '') {
            return null;
        }

        $sql = "
            SELECT mr.id, mr.meal_project_id, mr.office_branch_id, mr.is_consumed, mr.is_manual, mr.is_branch_overridden,
                   ob.name AS branch_name
            FROM meal_records mr
            LEFT JOIN office_branches ob ON ob.id = mr.office_branch_id
            WHERE mr.employee_id = ? AND mr.meal_date = ?
            ORDER BY mr.id DESC
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("is", $employeeId, $date);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }

    /**
     * Switch / assign a single day's meal branch for an employee (Employee self-switch before 11 AM or Admin transfer).
     * Never changes employees.office_branch_id (home branch); updates only that day's meal_records row
     * and writes an audit record to meal_branch_switch_logs.
     */
    public function switchDailyMealBranch($employeeId, $date, $targetBranchId, $isConsumed = null, $projectId = null, array $auditMeta = [])
    {
        $this->ensureTablesExist();
        $this->lastError = null;

        $employeeId = (int)$employeeId;
        $targetBranchId = (int)$targetBranchId;
        $date = trim((string)$date);

        if ($employeeId <= 0 || $targetBranchId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->lastError = 'Valid employee, date, and target office branch are required.';
            return ['success' => false, 'message' => $this->lastError];
        }

        // Validate target branch exists & active
        $bStmt = $this->db->prepare("SELECT id, name FROM office_branches WHERE id = ? AND status = 'active' LIMIT 1");
        if (!$bStmt) {
            $this->lastError = 'Failed to validate office branch.';
            return ['success' => false, 'message' => $this->lastError];
        }
        $bStmt->bind_param("i", $targetBranchId);
        $bStmt->execute();
        $bRow = $bStmt->get_result()->fetch_assoc();
        $bStmt->close();
        if (!$bRow) {
            $this->lastError = 'Selected office branch was not found or is inactive.';
            return ['success' => false, 'message' => $this->lastError];
        }
        $targetBranchName = $bRow['name'];

        // Fetch employee home branch & enrollment
        $eStmt = $this->db->prepare("SELECT id, full_name, office_branch_id, is_meal_deduction FROM employees WHERE id = ? AND deleted_at IS NULL LIMIT 1");
        if (!$eStmt) {
            $this->lastError = 'Failed to fetch employee record.';
            return ['success' => false, 'message' => $this->lastError];
        }
        $eStmt->bind_param("i", $employeeId);
        $eStmt->execute();
        $emp = $eStmt->get_result()->fetch_assoc();
        $eStmt->close();
        if (!$emp) {
            $this->lastError = 'Employee not found.';
            return ['success' => false, 'message' => $this->lastError];
        }

        $homeBranchId = (int)($emp['office_branch_id'] ?? 0);
        $isBranchOverridden = ($homeBranchId > 0 && $targetBranchId !== $homeBranchId) ? 1 : 0;

        // Resolve meal project covering $date
        $projId = $projectId ? (int)$projectId : 0;
        if ($projId <= 0) {
            $pStmt = $this->db->prepare("SELECT id FROM meal_projects WHERE ? BETWEEN from_date AND to_date ORDER BY id DESC LIMIT 1");
            if ($pStmt) {
                $pStmt->bind_param("s", $date);
                $pStmt->execute();
                $pRow = $pStmt->get_result()->fetch_assoc();
                $pStmt->close();
                if ($pRow) {
                    $projId = (int)$pRow['id'];
                }
            }
        }
        if ($projId <= 0) {
            require_once __DIR__ . '/MealProject.php';
            $mpModel = new MealProject($this->db);
            $autoProj = $mpModel->getOrCreateCycleForDate($date, false);
            if ($autoProj && !empty($autoProj['id'])) {
                $projId = (int)$autoProj['id'];
            }
        }
        if ($projId <= 0) {
            $this->lastError = 'No meal project found for the selected date.';
            return ['success' => false, 'message' => $this->lastError];
        }

        // Determine is_consumed, is_manual, and previous branch for audit logging
        $existingRec = null;
        $exStmt = $this->db->prepare("SELECT office_branch_id, is_consumed, is_manual FROM meal_records WHERE meal_project_id = ? AND employee_id = ? AND meal_date = ? LIMIT 1");
        if ($exStmt) {
            $exStmt->bind_param("iis", $projId, $employeeId, $date);
            $exStmt->execute();
            $existingRec = $exStmt->get_result()->fetch_assoc();
            $exStmt->close();
        }
        $fromBranchId = (!empty($existingRec['office_branch_id'])) ? (int)$existingRec['office_branch_id'] : ($homeBranchId > 0 ? $homeBranchId : null);

        if ($isConsumed !== null) {
            // Explicit Admin / HR action
            $consumedVal = ((int)$isConsumed === 1) ? 1 : 0;
            $isManualVal = 1;
        } else {
            // Employee self-switch for today
            $optStatus = $this->getEmployeeOptStatus($employeeId, $date);
            $isEnrolled = ((int)($emp['is_meal_deduction'] ?? 0) === 1);
            if (!$isEnrolled || $optStatus === 'opt_out') {
                $consumedVal = 0;
                $isManualVal = 1;
            } elseif ($isBranchOverridden === 1) {
                // Visiting another branch: count meal as ON at the visited branch even if Tipsoi punch isn't synced there
                $consumedVal = 1;
                $isManualVal = 1;
            } else {
                // Switched back to Home Branch: keep consumed = 1 if already 1, else allow attendance sync
                $consumedVal = ($existingRec !== null) ? (int)$existingRec['is_consumed'] : 1;
                $isManualVal = 0;
            }
        }

        $upsertSql = "
            INSERT INTO meal_records (meal_project_id, office_branch_id, employee_id, meal_date, is_consumed, is_manual, is_branch_overridden, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                office_branch_id = VALUES(office_branch_id),
                is_consumed = VALUES(is_consumed),
                is_manual = VALUES(is_manual),
                is_branch_overridden = VALUES(is_branch_overridden),
                updated_at = NOW()
        ";
        $uStmt = $this->db->prepare($upsertSql);
        if (!$uStmt) {
            $this->lastError = 'Failed to prepare daily meal branch update: ' . $this->db->error;
            return ['success' => false, 'message' => $this->lastError];
        }

        $uStmt->bind_param("iiisiii", $projId, $targetBranchId, $employeeId, $date, $consumedVal, $isManualVal, $isBranchOverridden);
        $ok = $uStmt->execute();
        if (!$ok) {
            $this->lastError = 'Failed to save daily meal branch: ' . $uStmt->error;
            $uStmt->close();
            return ['success' => false, 'message' => $this->lastError];
        }
        $uStmt->close();

        // Write audit log entry to meal_branch_switch_logs
        $switchedByUserId = isset($auditMeta['user_id'])
            ? (int)$auditMeta['user_id']
            : (isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null);
        $switchedByName = trim((string)($auditMeta['user_name'] ?? ($_SESSION['user']['full_name'] ?? ($_SESSION['user']['name'] ?? ($emp['full_name'] ?? 'System')))));
        $switchSource = in_array(($auditMeta['source'] ?? ''), ['employee_self', 'admin_transfer', 'grid_save'], true)
            ? $auditMeta['source']
            : ($isConsumed !== null ? 'admin_transfer' : 'employee_self');
        $note = isset($auditMeta['note']) ? trim((string)$auditMeta['note']) : null;

        $logStmt = $this->db->prepare("
            INSERT INTO meal_branch_switch_logs
                (meal_project_id, employee_id, meal_date, from_branch_id, to_branch_id, is_consumed, switched_by_user_id, switched_by_name, switch_source, note, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        if ($logStmt) {
            $logStmt->bind_param(
                "iisiiiisss",
                $projId,
                $employeeId,
                $date,
                $fromBranchId,
                $targetBranchId,
                $consumedVal,
                $switchedByUserId,
                $switchedByName,
                $switchSource,
                $note
            );
            $logStmt->execute();
            $logStmt->close();
        }

        // Sync linked payroll payslips so total deduction stays accurate
        $this->syncLinkedPayrollPayslips($projId);

        return [
            'success' => true,
            'project_id' => $projId,
            'employee_id' => $employeeId,
            'employee_name' => $emp['full_name'] ?? '',
            'date' => $date,
            'from_branch_id' => $fromBranchId,
            'branch_id' => $targetBranchId,
            'branch_name' => $targetBranchName,
            'home_branch_id' => $homeBranchId,
            'is_visiting' => ($isBranchOverridden === 1),
            'is_consumed' => $consumedVal
        ];
    }

    /**
     * Fetch audit trail of daily meal branch switches for a project (optionally filtered by date)
     */
    public function getBranchSwitchLogs($projectId, $date = null, $limit = 200)
    {
        $this->ensureTablesExist();
        $projectId = (int)$projectId;
        $limit = max(1, min(500, (int)$limit));
        if ($projectId <= 0) {
            return [];
        }

        $where = "l.meal_project_id = ?";
        $types = "i";
        $params = [$projectId];

        if (!empty($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $where .= " AND l.meal_date = ?";
            $types .= "s";
            $params[] = $date;
        }

        $sql = "
            SELECT l.id, l.meal_project_id, l.employee_id, l.meal_date,
                   l.from_branch_id, l.to_branch_id, l.is_consumed,
                   l.switched_by_user_id, l.switched_by_name, l.switch_source, l.note, l.created_at,
                   e.employee_id AS emp_code, e.full_name AS employee_name,
                   COALESCE(fb.name, CONCAT('Office #', COALESCE(l.from_branch_id, 0))) AS from_branch_name,
                   COALESCE(tb.name, CONCAT('Office #', l.to_branch_id)) AS to_branch_name,
                   COALESCE(hb.name, CONCAT('Office #', COALESCE(e.office_branch_id, 0))) AS home_branch_name
            FROM meal_branch_switch_logs l
            INNER JOIN employees e ON e.id = l.employee_id
            LEFT JOIN office_branches fb ON fb.id = l.from_branch_id
            LEFT JOIN office_branches tb ON tb.id = l.to_branch_id
            LEFT JOIN office_branches hb ON hb.id = e.office_branch_id
            WHERE {$where}
            ORDER BY l.created_at DESC, l.id DESC
            LIMIT {$limit}
        ";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    /**
     * Check if project has any consumed meal records (is_consumed = 1)
     */
    public function hasConsumedRecords($projectId)
    {
        $projectId = (int)$projectId;
        $sql = "SELECT id FROM meal_records WHERE meal_project_id = ? AND is_consumed = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $projectId);
        $stmt->execute();
        $res = $stmt->get_result();
        $has = ($res && $res->num_rows > 0);
        $stmt->close();
        return $has;
    }

    /**
     * Check if project has any meal records for a specific date
     */
    public function hasRecordsForDate($projectId, $date)
    {
        $projectId = (int)$projectId;
        $sql = "SELECT id FROM meal_records WHERE meal_project_id = ? AND meal_date = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("is", $projectId, $date);
        $stmt->execute();
        $res = $stmt->get_result();
        $has = ($res && $res->num_rows > 0);
        $stmt->close();
        return $has;
    }

    /**
     * Get guest meals for a specific project & branch
     * Returns: [ '2026-08-26' => 2, '2026-08-27' => 1, ... ]
     */
    public function getGuestRecordsByProjectAndBranch($projectId, $branchId)
    {
        $projectId = (int)$projectId;
        $branchId = (int)$branchId;

        $sql = "
            SELECT meal_date, guest_count
            FROM meal_guest_records
            WHERE meal_project_id = ? AND office_branch_id = ?
        ";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("ii", $projectId, $branchId);
        $stmt->execute();
        $res = $stmt->get_result();

        $guestRecords = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $guestRecords[$row['meal_date']] = (int)$row['guest_count'];
            }
        }
        $stmt->close();
        return $guestRecords;
    }

    /**
     * Bulk upsert daily meal records for a branch
     * $items = [ [ 'employee_id' => 12, 'meal_date' => '2026-08-26', 'is_consumed' => 1 ], ... ]
     */
    public function bulkUpsertRecords($projectId, $branchId, array $items)
    {
        $this->ensureTablesExist();

        if (empty($items)) {
            return true;
        }

        $projectId = (int)$projectId;
        $branchId = (int)$branchId;
        $todayDhaka = (new \DateTime('now', new \DateTimeZone('Asia/Dhaka')))->format('Y-m-d');

        // Pre-fetch home office_branch_id for all employees in this batch to mark branch overrides accurately
        $empHomeBranches = [];
        $empIds = array_values(array_unique(array_filter(array_map(static function ($it) {
            return (int)($it['employee_id'] ?? 0);
        }, $items), static function ($id) {
            return $id > 0;
        })));
        if (!empty($empIds)) {
            $inIds = implode(',', $empIds);
            $hbRes = $this->db->query("SELECT id, office_branch_id FROM employees WHERE id IN ({$inIds})");
            if ($hbRes) {
                while ($hbRow = $hbRes->fetch_assoc()) {
                    $empHomeBranches[(int)$hbRow['id']] = (int)($hbRow['office_branch_id'] ?? 0);
                }
            }
        }

        $stmt = $this->db->prepare("
            INSERT INTO meal_records (meal_project_id, office_branch_id, employee_id, meal_date, is_consumed, is_manual, is_branch_overridden, updated_at)
            VALUES (?, ?, ?, ?, ?, 1, ?, NOW())
            ON DUPLICATE KEY UPDATE
            is_consumed = VALUES(is_consumed),
            is_manual = 1,
            office_branch_id = VALUES(office_branch_id),
            is_branch_overridden = VALUES(is_branch_overridden),
            updated_at = NOW()
        ");

        if (!$stmt) {
            return false;
        }

        foreach ($items as $item) {
            $empId = (int)($item['employee_id'] ?? 0);
            $mealDate = (string)($item['meal_date'] ?? '');
            if ($empId <= 0 || $mealDate === '' || $mealDate > $todayDhaka) {
                continue;
            }
            $isConsumed = (int)$item['is_consumed'];
            $homeBranchId = $empHomeBranches[$empId] ?? 0;
            $isBranchOverridden = ($homeBranchId > 0 && $homeBranchId !== $branchId) ? 1 : 0;

            $stmt->bind_param("iiisii", $projectId, $branchId, $empId, $mealDate, $isConsumed, $isBranchOverridden);
            $stmt->execute();
        }

        $stmt->close();
        return true;
    }

    /**
     * Bulk upsert guest records for a branch
     * $guestItems = [ '2026-08-26' => 2, '2026-08-27' => 0, ... ]
     */
    public function bulkUpsertGuestRecords($projectId, $branchId, array $guestItems)
    {
        if (empty($guestItems)) {
            return true;
        }

        $projectId = (int)$projectId;
        $branchId = (int)$branchId;

        $stmt = $this->db->prepare("
            INSERT INTO meal_guest_records (meal_project_id, office_branch_id, meal_date, guest_count)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            guest_count = VALUES(guest_count)
        ");

        if (!$stmt) {
            return false;
        }

        foreach ($guestItems as $date => $count) {
            $guestCount = max(0, (int)$count);
            $stmt->bind_param("iisi", $projectId, $branchId, $date, $guestCount);
            $stmt->execute();
        }

        $stmt->close();
        return true;
    }

    /**
     * Get aggregated total meal count for each employee in a date range or project
     * Used by Payroll Workspace to auto-populate Meal Count & Subsidized Lunch!
     * Returns: [ employee_id => total_meals_consumed ]
     */
    public function getEmployeeMealCounts($projectId = null, $startDate = null, $endDate = null)
    {
        $params = [];
        $types = "";
        $where = "WHERE is_consumed = 1";

        if ($projectId) {
            $where .= " AND meal_project_id = ?";
            $params[] = (int)$projectId;
            $types .= "i";
        } elseif ($startDate && $endDate) {
            $where .= " AND meal_date BETWEEN ? AND ?";
            $params[] = $startDate;
            $params[] = $endDate;
            $types .= "ss";
        }

        $sql = "
            SELECT employee_id, COUNT(*) AS total_meals
            FROM meal_records
            $where
            GROUP BY employee_id
        ";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $res = $stmt->get_result();

        $summary = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $summary[(int)$row['employee_id']] = (int)$row['total_meals'];
            }
        }
        $stmt->close();
        return $summary;
    }

    /**
     * Get branch-wise summary for History report
     */
    public function getBranchWiseSummary($projectId)
    {
        $projectId = (int)$projectId;

        // Employee meals per branch
        $empSql = "
            SELECT r.office_branch_id, ob.name as branch_name, COUNT(*) as employee_meals
            FROM meal_records r
            LEFT JOIN office_branches ob ON r.office_branch_id = ob.id
            WHERE r.meal_project_id = ? AND r.is_consumed = 1
            GROUP BY r.office_branch_id
        ";
        $stmt = $this->db->prepare($empSql);
        $branches = [];
        if ($stmt) {
            $stmt->bind_param("i", $projectId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $bId = (int)$row['office_branch_id'];
                    $branches[$bId] = [
                        'branch_id' => $bId,
                        'branch_name' => $row['branch_name'] ?? 'Unknown Branch',
                        'employee_meals' => (int)$row['employee_meals'],
                        'guest_meals' => 0
                    ];
                }
            }
            $stmt->close();
        }

        // Guest meals per branch
        $guestSql = "
            SELECT g.office_branch_id, ob.name as branch_name, SUM(g.guest_count) as total_guests
            FROM meal_guest_records g
            LEFT JOIN office_branches ob ON g.office_branch_id = ob.id
            WHERE g.meal_project_id = ?
            GROUP BY g.office_branch_id
        ";
        $gStmt = $this->db->prepare($guestSql);
        if ($gStmt) {
            $gStmt->bind_param("i", $projectId);
            $gStmt->execute();
            $gRes = $gStmt->get_result();
            if ($gRes) {
                while ($row = $gRes->fetch_assoc()) {
                    $bId = (int)$row['office_branch_id'];
                    if (isset($branches[$bId])) {
                        $branches[$bId]['guest_meals'] = (int)$row['total_guests'];
                    } else {
                        $branches[$bId] = [
                            'branch_id' => $bId,
                            'branch_name' => !empty($row['branch_name']) ? $row['branch_name'] : ('Branch #' . $bId),
                            'employee_meals' => 0,
                            'guest_meals' => (int)$row['total_guests']
                        ];
                    }
                }
            }
            $gStmt->close();
        }

        return $branches;
    }

    /**
     * Save employee daily meal opt-out / opt-in status
     * @param int $employeeId
     * @param string $date Y-m-d
     * @param string $status 'opt_out' or 'opt_in'
     * @param string|null $reason
     * @return bool
     */
    public function saveDailyOptOut($employeeId, $date, $status = 'opt_out', $reason = null)
    {
        $this->ensureTablesExist();
        $this->lastError = null;

        $employeeId = (int)$employeeId;
        $date = trim($date);
        $status = in_array($status, ['opt_out', 'opt_in']) ? $status : 'opt_out';
        $now = date('Y-m-d H:i:s');

        $sql = "
            INSERT INTO employee_meal_opt_outs (employee_id, opt_out_date, status, opt_out_time, reason, updated_at)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                opt_out_time = VALUES(opt_out_time),
                reason = VALUES(reason),
                updated_at = VALUES(updated_at)
        ";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $this->lastError = "Prepare failed for employee_meal_opt_outs: " . $this->db->error;
            error_log($this->lastError);
            return false;
        }

        $stmt->bind_param("isssss", $employeeId, $date, $status, $now, $reason, $now);
        $success = $stmt->execute();
        if (!$success) {
            $this->lastError = "Execute failed for employee_meal_opt_outs: " . $stmt->error;
            error_log($this->lastError);
        }
        $stmt->close();

        if ($success) {
            $consumed = ($status === 'opt_out') ? 0 : 1;

            // Find or provision meal project covering this date
            $projId = null;
            $pStmt = $this->db->prepare("SELECT id FROM meal_projects WHERE ? BETWEEN from_date AND to_date ORDER BY id DESC LIMIT 1");
            if ($pStmt) {
                $pStmt->bind_param("s", $date);
                $pStmt->execute();
                $pRes = $pStmt->get_result();
                if ($pRes && $pRow = $pRes->fetch_assoc()) {
                    $projId = (int)$pRow['id'];
                }
                $pStmt->close();
            }

            if (!$projId) {
                // Auto-provision standard 26th-to-25th meal project if none exists
                require_once __DIR__ . '/MealProject.php';
                $mpModel = new MealProject($this->db);
                $autoProj = $mpModel->getOrCreateCycleForDate($date, false);
                if ($autoProj) {
                    $projId = (int)$autoProj['id'];
                }
            }

            // Get employee's office branch ID
            $branchId = 1;
            $bRes = $this->db->query("SELECT office_branch_id FROM employees WHERE id = {$employeeId} LIMIT 1");
            if ($bRes && $bRow = $bRes->fetch_assoc()) {
                $branchId = (int)($bRow['office_branch_id'] ?? 1);
            }

            // UPSERT into meal_records so that a record is GUARANTEED to exist in Meal Tracker
            if ($projId) {
                $upsertSql = "
                    INSERT INTO meal_records (meal_project_id, employee_id, office_branch_id, meal_date, is_consumed, updated_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE
                        is_consumed = VALUES(is_consumed),
                        office_branch_id = IF(is_branch_overridden = 1, office_branch_id, VALUES(office_branch_id)),
                        updated_at = NOW()
                ";
                $uStmt = $this->db->prepare($upsertSql);
                if ($uStmt) {
                    $uStmt->bind_param("iiisi", $projId, $employeeId, $branchId, $date, $consumed);
                    $uStmt->execute();
                    $uStmt->close();
                }
            }
        }

        return $success;
    }

    /**
     * Get all opt-outs within a date range
     * Returns: [ employee_id => [ 'YYYY-MM-DD' => 'opt_out', ... ] ]
     */
    public function getOptOutsByDateRange($fromDate, $toDate)
    {
        $this->ensureTablesExist();
        $sql = "
            SELECT employee_id, opt_out_date, status
            FROM employee_meal_opt_outs
            WHERE opt_out_date BETWEEN ? AND ?
        ";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("ss", $fromDate, $toDate);
        $stmt->execute();
        $res = $stmt->get_result();

        $map = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $empId = (int)$row['employee_id'];
                $d = $row['opt_out_date'];
                if (!isset($map[$empId])) {
                    $map[$empId] = [];
                }
                $map[$empId][$d] = $row['status'];
            }
        }
        $stmt->close();
        return $map;
    }

    /**
     * Get a specific employee's opt status for a specific date
     * Returns 'opt_out', 'opt_in', or null
     */
    public function getEmployeeOptStatus($employeeId, $date)
    {
        $this->ensureTablesExist();
        $employeeId = (int)$employeeId;
        $sql = "SELECT status FROM employee_meal_opt_outs WHERE employee_id = ? AND opt_out_date = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;

        $stmt->bind_param("is", $employeeId, $date);
        $stmt->execute();
        $res = $stmt->get_result();
        $status = null;
        if ($res && $row = $res->fetch_assoc()) {
            $status = $row['status'];
        }
        $stmt->close();
        return $status;
    }

    /**
     * Check if a specific employee is opted out on a specific date
     */
    public function isEmployeeOptedOut($employeeId, $date)
    {
        $this->ensureTablesExist();
        $employeeId = (int)$employeeId;
        $sql = "SELECT status FROM employee_meal_opt_outs WHERE employee_id = ? AND opt_out_date = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;

        $stmt->bind_param("is", $employeeId, $date);
        $stmt->execute();
        $res = $stmt->get_result();
        $status = false;
        if ($res && $row = $res->fetch_assoc()) {
            $status = ($row['status'] === 'opt_out');
        }
        $stmt->close();
        return $status;
    }

    /**
     * Sync attendance records from emp_attendances (including manual entries) with meal_records
     * Employees with is_meal_deduction = 1:
     * - If Present/Late in attendance and NOT opted out -> is_consumed = 1
     * - If Opted out before 12 PM -> is_consumed = 0
     * - If Absent/no record -> is_consumed = 0
     */
    public function syncAttendanceWithMealRecords($projectId, $branchId = null, $forceSync = false, $overrideManualToday = false)
    {
        $oldTz = date_default_timezone_get();
        date_default_timezone_set('Asia/Dhaka');

        $projectId = (int)$projectId;
        $projSql = "SELECT from_date, to_date FROM meal_projects WHERE id = ? LIMIT 1";
        $pStmt = $this->db->prepare($projSql);
        if (!$pStmt) {
            date_default_timezone_set($oldTz);
            return ['success' => false, 'message' => 'Project not found'];
        }

        $pStmt->bind_param("i", $projectId);
        $pStmt->execute();
        $pRes = $pStmt->get_result();
        $project = $pRes ? $pRes->fetch_assoc() : null;
        $pStmt->close();

        if (!$project) {
            date_default_timezone_set($oldTz);
            return ['success' => false, 'message' => 'Project date range not defined.'];
        }

        $fromDate = $project['from_date'];
        $toDate = $project['to_date'];
        $todayStr = date('Y-m-d');
        $effectiveToDate = ($toDate > $todayStr) ? $todayStr : $toDate;

        if ($effectiveToDate < $fromDate) {
            date_default_timezone_set($oldTz);
            return ['success' => true, 'synced' => 0, 'message' => 'Project cycle has not started yet.'];
        }

        // 1. Fetch all opt-outs in range (up to today)
        $optOutsMap = $this->getOptOutsByDateRange($fromDate, $effectiveToDate);

        // 2. Fetch all active employees with is_meal_deduction = 1
        $empSql = "
            SELECT id, employee_id, full_name, office_branch_id 
            FROM employees 
            WHERE employee_status = 'active' AND is_meal_deduction = 1 AND deleted_at IS NULL
        ";
        if ($branchId) {
            $bInt = (int)$branchId;
            $empSql .= " AND (office_branch_id = {$bInt} OR id IN (SELECT DISTINCT employee_id FROM meal_records WHERE meal_project_id = {$projectId} AND office_branch_id = {$bInt}))";
        }
        $empRes = $this->db->query($empSql);
        $employees = [];
        if ($empRes) {
            while ($e = $empRes->fetch_assoc()) {
                $employees[] = $e;
            }
        }

        if (empty($employees)) {
            date_default_timezone_set($oldTz);
            return ['success' => true, 'synced' => 0, 'message' => 'No active meal employees found.'];
        }

        // 3. Ensure Tipsoi attendance is synced into local `attendances` table up to today
        $tipsoiSyncError = null;
        try {
            $apiServicePath = dirname(__DIR__) . '/services/ExternalApiService.php';
            if (file_exists($apiServicePath)) {
                require_once $apiServicePath;
                $apiService = new ExternalApiService($this->db);
                $syncRes = $apiService->syncAndGetAttendanceFromDb($fromDate, $effectiveToDate, (bool)$forceSync);
                if (empty($syncRes['success'])) {
                    $tipsoiSyncError = $syncRes['message'] ?? 'Tipsoi sync failed.';
                }
            }
        } catch (\Throwable $te) {
            $tipsoiSyncError = $te->getMessage();
            error_log("MealRecord sync Tipsoi syncAndGetAttendanceFromDb error: " . $te->getMessage());
        }

        // 3a. Fetch all attendance records (Present / Late / Half-Day) from local `emp_attendances` (including manual entries)
        $attSql = "
            SELECT employee_id, attendance_date, today_status
            FROM emp_attendances
            WHERE attendance_date BETWEEN ? AND ? 
              AND today_status IN ('Present', 'Late', 'Half-Day')
              AND deleted_at IS NULL
        ";
        $attStmt = $this->db->prepare($attSql);
        $attendanceMap = [];
        if ($attStmt) {
            $attStmt->bind_param("ss", $fromDate, $effectiveToDate);
            $attStmt->execute();
            $attRes = $attStmt->get_result();
            if ($attRes) {
                while ($ar = $attRes->fetch_assoc()) {
                    $eId = (int)$ar['employee_id'];
                    $d = $ar['attendance_date'];
                    $attendanceMap[$eId][$d] = true;
                }
            }
            $attStmt->close();
        }

        // 3b. Fetch from local ERP `attendances` table (synced Tipsoi daily logs)
        $empLookup = [];
        foreach ($employees as $emp) {
            $eIdNorm = strtolower(trim($emp['employee_id'] ?? ''));
            $eNameNorm = strtolower(trim($emp['full_name'] ?? ''));
            if ($eIdNorm !== '') {
                $empLookup['id_' . $eIdNorm] = (int)$emp['id'];
                if (ctype_digit($eIdNorm)) {
                    $empLookup['id_' . (int)$eIdNorm] = (int)$emp['id'];
                }
            }
            if ($eNameNorm !== '') {
                $empLookup['name_' . $eNameNorm] = (int)$emp['id'];
            }
        }

        $localAttCheck = $this->db->query("SHOW TABLES LIKE 'attendances'");
        if ($localAttCheck && $localAttCheck->num_rows > 0) {
            $localAttStmt = $this->db->prepare("
                SELECT employee_id, office_id, employee_name, attendance_date, is_present, is_late, first_logged_time
                FROM attendances
                WHERE attendance_date BETWEEN ? AND ?
            ");
            if ($localAttStmt) {
                $localAttStmt->bind_param("ss", $fromDate, $effectiveToDate);
                $localAttStmt->execute();
                $localAttRes = $localAttStmt->get_result();
                if ($localAttRes) {
                    while ($lar = $localAttRes->fetch_assoc()) {
                        $d = $lar['attendance_date'] ?? '';
                        if (!$d || $d > $todayStr) {
                            continue;
                        }
                        $firstLog = trim((string)($lar['first_logged_time'] ?? '-'));
                        $isPres = ((int)($lar['is_present'] ?? 0) === 1)
                            || ((int)($lar['is_late'] ?? 0) === 1)
                            || ($firstLog !== '' && $firstLog !== '-');
                        if (!$isPres) {
                            continue;
                        }
                        $matchedEmpDbId = !empty($lar['employee_id']) ? (int)$lar['employee_id'] : null;
                        if (!$matchedEmpDbId) {
                            $oid = strtolower(trim((string)($lar['office_id'] ?? '')));
                            $ename = strtolower(trim((string)($lar['employee_name'] ?? '')));
                            $matchedEmpDbId = $empLookup['id_' . $oid] ?? ($empLookup['name_' . $ename] ?? null);
                        }
                        if ($matchedEmpDbId) {
                            $attendanceMap[$matchedEmpDbId][$d] = true;
                        }
                    }
                }
                $localAttStmt->close();
            }
        }

        // 4. Generate dates in period up to today (do not pre-create future dates)
        $start = new DateTime($fromDate);
        $end = new DateTime($effectiveToDate);
        $end->modify('+1 day');
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);

        $syncedCount = 0;
        $presentTickedCount = 0;
        $upsertSql = "
            INSERT INTO meal_records (meal_project_id, employee_id, office_branch_id, meal_date, is_consumed, is_manual, is_branch_overridden, updated_at)
            VALUES (?, ?, ?, ?, ?, 0, 0, NOW())
            ON DUPLICATE KEY UPDATE
                office_branch_id = IF(is_branch_overridden = 1 OR meal_date < ?, office_branch_id, VALUES(office_branch_id)),
                is_consumed = IF(is_branch_overridden = 1 OR (is_manual = 1" . ($overrideManualToday ? " AND meal_date <> ?" : "") . "), is_consumed, VALUES(is_consumed)),
                is_manual = IF(is_branch_overridden = 1 OR (is_manual = 1" . ($overrideManualToday ? " AND meal_date <> ?" : "") . "), is_manual, 0),
                updated_at = IF(is_branch_overridden = 1 OR (is_manual = 1" . ($overrideManualToday ? " AND meal_date <> ?" : "") . "), updated_at, NOW())
        ";
        $uStmt = $this->db->prepare($upsertSql);
        if (!$uStmt) {
            date_default_timezone_set($oldTz);
            return ['success' => false, 'message' => 'Failed to prepare upsert query.'];
        }

        $this->db->begin_transaction();
        try {
            foreach ($employees as $emp) {
                $eId = (int)$emp['id'];
                $bId = (int)($emp['office_branch_id'] ?? 1);

                foreach ($period as $dt) {
                    $d = $dt->format('Y-m-d');
                    $optStatus = $optOutsMap[$eId][$d] ?? null;
                    $isPresent = isset($attendanceMap[$eId][$d]);

                    if ($d > $todayStr) {
                        $isConsumed = 0;
                    } else if ($optStatus === 'opt_out') {
                        $isConsumed = 0;
                    } else if ($optStatus === 'opt_in') {
                        $isConsumed = 1;
                    } else {
                        // Attendance logic: Present AND NOT opted-out => 1; otherwise => 0
                        $isConsumed = $isPresent ? 1 : 0;
                    }

                    if ($isConsumed === 1) {
                        $presentTickedCount++;
                    }

                    if ($overrideManualToday) {
                        $uStmt->bind_param("iiisissss", $projectId, $eId, $bId, $d, $isConsumed, $todayStr, $todayStr, $todayStr, $todayStr);
                    } else {
                        $uStmt->bind_param("iiisis", $projectId, $eId, $bId, $d, $isConsumed, $todayStr);
                    }
                    $uStmt->execute();
                    $syncedCount++;
                }
            }
            $this->db->commit();
        } catch (\Throwable $txErr) {
            $this->db->rollback();
            $uStmt->close();
            date_default_timezone_set($oldTz);
            return ['success' => false, 'message' => 'Database error during meal sync: ' . $txErr->getMessage()];
        }
        $uStmt->close();
        date_default_timezone_set($oldTz);

        $msg = "Successfully synced {$syncedCount} meal records ({$presentTickedCount} meals ticked from attendance).";
        if ($presentTickedCount === 0 && !empty($tipsoiSyncError)) {
            $msg .= " Note: Tipsoi sync reported: {$tipsoiSyncError}";
        }

        return [
            'success' => true,
            'synced' => $syncedCount,
            'ticked' => $presentTickedCount,
            'message' => $msg
        ];
    }

    /**
     * Synchronize a single employee attendance event with meal records
     * Called whenever manual attendance is created/updated or punched
     */
    public function syncSingleAttendanceRecord($employeeId, $attendanceDate, $todayStatus)
    {
        $employeeId = (int)$employeeId;
        if ($employeeId <= 0 || empty($attendanceDate)) return false;

        // Check if employee has is_meal_deduction = 1
        $eRes = $this->db->query("SELECT is_meal_deduction, office_branch_id FROM employees WHERE id = {$employeeId} AND deleted_at IS NULL LIMIT 1");
        if (!$eRes || !($eRow = $eRes->fetch_assoc())) {
            return false;
        }

        if ((int)($eRow['is_meal_deduction'] ?? 0) !== 1) {
            return false;
        }

        $branchId = (int)($eRow['office_branch_id'] ?? 1);

        // Find active or covering meal project
        $pStmt = $this->db->prepare("SELECT id FROM meal_projects WHERE ? BETWEEN from_date AND to_date ORDER BY id DESC LIMIT 1");
        if (!$pStmt) return false;
        $pStmt->bind_param("s", $attendanceDate);
        $pStmt->execute();
        $pRes = $pStmt->get_result();
        $project = $pRes ? $pRes->fetch_assoc() : null;
        $pStmt->close();

        if (!$project) {
            // Auto-provision standard 26th-to-25th meal project if none exists
            require_once __DIR__ . '/MealProject.php';
            $mpModel = new MealProject($this->db);
            $autoProj = $mpModel->getOrCreateCycleForDate($attendanceDate, false);
            if ($autoProj) {
                $project = $autoProj;
            }
        }

        if (!$project) {
            return false;
        }

        $projectId = (int)$project['id'];
        $optStatus = $this->getEmployeeOptStatus($employeeId, $attendanceDate);
        $isPresent = in_array($todayStatus, ['Present', 'Late', 'Half-Day']);

        if ($optStatus === 'opt_out') {
            $isConsumed = 0;
        } else if ($optStatus === 'opt_in') {
            $isConsumed = 1;
        } else {
            $isConsumed = $isPresent ? 1 : 0;
        }

        $upsertSql = "
            INSERT INTO meal_records (meal_project_id, employee_id, office_branch_id, meal_date, is_consumed, is_manual, is_branch_overridden, updated_at)
            VALUES (?, ?, ?, ?, ?, 0, 0, NOW())
            ON DUPLICATE KEY UPDATE
                office_branch_id = IF(is_branch_overridden = 1, office_branch_id, VALUES(office_branch_id)),
                is_consumed = IF(is_manual = 1 OR is_branch_overridden = 1, is_consumed, VALUES(is_consumed)),
                is_manual = is_manual,
                updated_at = IF(is_manual = 1 OR is_branch_overridden = 1, updated_at, NOW())
        ";
        $uStmt = $this->db->prepare($upsertSql);
        if ($uStmt) {
            $uStmt->bind_param("iiisi", $projectId, $employeeId, $branchId, $attendanceDate, $isConsumed);
            $uStmt->execute();
            $uStmt->close();
            return true;
        }
        return false;
    }

    /**
     * Get all daily meal records for a single employee in a specific project
     * Returns: [ '2026-08-26' => [ 'is_consumed' => 1, 'updated_at' => '2026-09-12 18:30:00' ], ... ]
     */
    public function getEmployeeDetailedRecords($employeeId, $projectId)
    {
        $employeeId = (int)$employeeId;
        $projectId = (int)$projectId;

        $sql = "
            SELECT mr.meal_date, mr.is_consumed, mr.updated_at, mr.office_branch_id, mr.is_branch_overridden, mr.is_manual,
                   ob.name AS branch_name
            FROM meal_records mr
            LEFT JOIN office_branches ob ON ob.id = mr.office_branch_id
            WHERE mr.employee_id = ? AND mr.meal_project_id = ?
            ORDER BY mr.meal_date ASC
        ";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];

        $stmt->bind_param("ii", $employeeId, $projectId);
        $stmt->execute();
        $res = $stmt->get_result();

        $records = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $records[$row['meal_date']] = [
                    'is_consumed' => (int)$row['is_consumed'],
                    'updated_at' => $row['updated_at'],
                    'office_branch_id' => (int)($row['office_branch_id'] ?? 0),
                    'branch_name' => $row['branch_name'] ?? null,
                    'is_branch_overridden' => (int)($row['is_branch_overridden'] ?? 0),
                    'is_manual' => (int)($row['is_manual'] ?? 0)
                ];
            }
        }
        $stmt->close();
        return $records;
    }

    /**
     * Get opt-out records for a single employee in a date range
     */
    public function getEmployeeOptOutsInRange($employeeId, $fromDate, $toDate)
    {
        $employeeId = (int)$employeeId;
        $fromDate = trim($fromDate);
        $toDate = trim($toDate);

        $sql = "
            SELECT opt_out_date, status, opt_out_time
            FROM employee_meal_opt_outs
            WHERE employee_id = ? AND opt_out_date BETWEEN ? AND ?
        ";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];

        $stmt->bind_param("iss", $employeeId, $fromDate, $toDate);
        $stmt->execute();
        $res = $stmt->get_result();

        $optOuts = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $optOuts[$row['opt_out_date']] = $row;
            }
        }
        $stmt->close();
        return $optOuts;
    }

    /**
     * Get attendance records for a single employee in a date range
     */
    public function getEmployeeAttendancesInRange($employeeId, $fromDate, $toDate)
    {
        $employeeId = (int)$employeeId;
        $fromDate = trim($fromDate);
        $toDate = trim($toDate);

        $sql = "
            SELECT attendance_date, today_status, punch_in_time, punch_out_time
            FROM emp_attendances
            WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? AND deleted_at IS NULL
        ";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];

        $stmt->bind_param("iss", $employeeId, $fromDate, $toDate);
        $stmt->execute();
        $res = $stmt->get_result();

        $attendances = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $attendances[$row['attendance_date']] = $row;
            }
        }
        $stmt->close();
        return $attendances;
    }

    /**
     * Synchronize a single employee's consumed meal count in `meal_records` when edited from Payroll Workplace.
     * Ensures `COUNT(*) WHERE is_consumed = 1` in `meal_records` (and the Meal Tracker grid) matches $targetCount.
     */
    public function syncEmployeeMealCountFromPayroll(int $mealProjectId, int $employeeId, int $targetCount): bool
    {
        $this->ensureTablesExist();
        $mealProjectId = (int)$mealProjectId;
        $employeeId    = (int)$employeeId;
        $targetCount   = max(0, (int)round($targetCount));

        if ($mealProjectId <= 0 || $employeeId <= 0) {
            return false;
        }

        // Fetch meal project date range
        $mpRes = $this->db->query("SELECT id, from_date, to_date FROM meal_projects WHERE id = {$mealProjectId} LIMIT 1");
        if (!$mpRes || !($mpRow = $mpRes->fetch_assoc())) {
            return false;
        }
        $fromDate = trim((string)($mpRow['from_date'] ?? ''));
        $toDate   = trim((string)($mpRow['to_date'] ?? ''));
        if (empty($fromDate) || empty($toDate)) {
            return false;
        }

        // Fetch employee branch and ensure is_meal_deduction = 1 if targetCount > 0
        $empRes = $this->db->query("SELECT office_branch_id, is_meal_deduction FROM employees WHERE id = {$employeeId} LIMIT 1");
        $empRow = $empRes ? $empRes->fetch_assoc() : null;
        $branchId = !empty($empRow['office_branch_id']) ? (int)$empRow['office_branch_id'] : 2;
        if ($targetCount > 0 && $empRow && (int)($empRow['is_meal_deduction'] ?? 0) === 0) {
            $this->db->query("UPDATE employees SET is_meal_deduction = 1 WHERE id = {$employeeId}");
        }

        // Build ordered list of all dates in the meal project cycle
        $allDates = [];
        try {
            $start = new DateTime($fromDate);
            $end   = new DateTime($toDate);
            $end->modify('+1 day');
            $period = new DatePeriod($start, new DateInterval('P1D'), $end);
            foreach ($period as $dt) {
                $allDates[] = $dt->format('Y-m-d');
            }
        } catch (\Throwable $e) {
            return false;
        }

        if (empty($allDates)) {
            return false;
        }

        $targetCount = min(count($allDates), $targetCount);

        // Fetch existing meal_records for this employee in this project
        $existingMap = [];
        $currentConsumed = 0;
        $rRes = $this->db->query("SELECT meal_date, is_consumed FROM meal_records WHERE meal_project_id = {$mealProjectId} AND employee_id = {$employeeId} ORDER BY meal_date ASC");
        if ($rRes) {
            while ($r = $rRes->fetch_assoc()) {
                $d = $r['meal_date'];
                $c = (int)$r['is_consumed'];
                $existingMap[$d] = $c;
                if ($c === 1) {
                    $currentConsumed++;
                }
            }
        }

        // If already matching, nothing to do
        if ($currentConsumed === $targetCount) {
            return true;
        }

        $consumedDates   = [];
        $unconsumedDates = [];
        foreach ($allDates as $d) {
            if (isset($existingMap[$d]) && $existingMap[$d] === 1) {
                $consumedDates[] = $d;
            } else {
                $unconsumedDates[] = $d;
            }
        }

        $finalState = array_fill_keys($allDates, 0);

        if (count($consumedDates) >= $targetCount) {
            // Keep the earliest $targetCount consumed dates
            for ($i = 0; $i < $targetCount; $i++) {
                $finalState[$consumedDates[$i]] = 1;
            }
        } else {
            // Keep all existing consumed dates, and add ($targetCount - count($consumedDates)) more dates
            foreach ($consumedDates as $cd) {
                $finalState[$cd] = 1;
            }
            $needed = $targetCount - count($consumedDates);

            // Prefer weekdays (Sun-Thu) up to today first, then remaining weekdays, then weekends (Fri/Sat)
            $todayStr = date('Y-m-d');
            $weekdaysPast   = [];
            $weekdaysFuture = [];
            $weekends       = [];
            foreach ($unconsumedDates as $ud) {
                $dayName = date('D', strtotime($ud));
                if (in_array($dayName, ['Fri', 'Sat'], true)) {
                    $weekends[] = $ud;
                } elseif ($ud <= $todayStr) {
                    $weekdaysPast[] = $ud;
                } else {
                    $weekdaysFuture[] = $ud;
                }
            }
            $candidates = array_merge($weekdaysPast, $weekdaysFuture, $weekends);
            for ($i = 0; $i < $needed && $i < count($candidates); $i++) {
                $finalState[$candidates[$i]] = 1;
            }
        }

        $stmt = $this->db->prepare("
            INSERT INTO meal_records (meal_project_id, office_branch_id, employee_id, meal_date, is_consumed, is_manual, updated_at)
            VALUES (?, ?, ?, ?, ?, 1, NOW())
            ON DUPLICATE KEY UPDATE
                is_consumed = VALUES(is_consumed),
                office_branch_id = IF(is_branch_overridden = 1, office_branch_id, VALUES(office_branch_id)),
                is_manual = 1,
                updated_at = NOW()
        ");
        if (!$stmt) {
            return false;
        }

        foreach ($finalState as $mealDate => $isConsumed) {
            $cVal = (int)$isConsumed;
            $stmt->bind_param("iiisi", $mealProjectId, $branchId, $employeeId, $mealDate, $cVal);
            $stmt->execute();
        }
        $stmt->close();

        return true;
    }

    /**
     * Synchronize linked Payroll Project `payslips` (`meal_count`, `subsidized_lunch`, `total_deduction`, `net_salary`, `bank_amount`, `cash_amount`)
     * whenever records or standard rates are updated in Meal Tracker Workspace.
     */
    public function syncLinkedPayrollPayslips(int $mealProjectId): void
    {
        $this->ensureTablesExist();
        $mealProjectId = (int)$mealProjectId;
        if ($mealProjectId <= 0) {
            return;
        }

        $mpRes = $this->db->query("SELECT id, standard_meal_amount, from_date, to_date, payroll_project_id FROM meal_projects WHERE id = {$mealProjectId} LIMIT 1");
        if (!$mpRes || !($mp = $mpRes->fetch_assoc())) {
            return;
        }

        $standardMealRate = ((float)($mp['standard_meal_amount'] ?? 0) > 0) ? (float)$mp['standard_meal_amount'] : 120.00;
        $fromDate = trim((string)($mp['from_date'] ?? ''));
        $toDate   = trim((string)($mp['to_date'] ?? ''));

        // Find all matching payroll_project_ids
        $payrollProjIds = [];
        if (!empty($mp['payroll_project_id'])) {
            $payrollProjIds[] = (int)$mp['payroll_project_id'];
        }
        if (!empty($fromDate) && !empty($toDate)) {
            $escF = $this->db->real_escape_string($fromDate);
            $escT = $this->db->real_escape_string($toDate);
            $monthlyDateMatchSql = '';
            if (substr($fromDate, 8, 2) === '26' && substr($toDate, 8, 2) === '25') {
                // Standard 26th–25th payroll cycle belongs to the ending month (e.g. Sep 26 – Oct 25 => YYYY-10)
                $escMonth = $this->db->real_escape_string(substr($toDate, 0, 7));
                $monthlyDateMatchSql = " OR (is_custom_date = 0 AND date = '{$escMonth}')";
            } elseif (substr($fromDate, 8, 2) === '01' && substr($fromDate, 0, 7) === substr($toDate, 0, 7)) {
                // Legacy 1st–end-of-month range
                $escMonth = $this->db->real_escape_string(substr($fromDate, 0, 7));
                $monthlyDateMatchSql = " OR (is_custom_date = 0 AND date = '{$escMonth}')";
            }
            $ppRes = $this->db->query("
                SELECT id FROM payroll_projects
                WHERE (start_date = '{$escF}' AND end_date = '{$escT}'){$monthlyDateMatchSql}
            ");
            if ($ppRes) {
                while ($pp = $ppRes->fetch_assoc()) {
                    $pid = (int)$pp['id'];
                    if ($pid > 0 && !in_array($pid, $payrollProjIds, true)) {
                        $payrollProjIds[] = $pid;
                    }
                }
            }
        }

        if (empty($payrollProjIds)) {
            return;
        }

        $mealCounts = $this->getEmployeeMealCounts($mealProjectId);
        $inSql = implode(',', array_map('intval', $payrollProjIds));

        $pRes = $this->db->query("
            SELECT p.*, e.per_meal_percentage, e.per_meal_amount, e.account_number
            FROM payslips p
            LEFT JOIN employees e ON p.employee_id = e.id
            WHERE p.payroll_project_id IN ({$inSql}) AND p.status != 'paid'
        ");
        if (!$pRes) {
            return;
        }

        // Lookup Subsidized Lunch item id in payslip_items
        $lunchItemId = 0;
        $liRes = $this->db->query("SELECT id FROM payslip_items WHERE LOWER(name) LIKE '%lunch%' OR LOWER(name) LIKE '%meal%' LIMIT 1");
        if ($liRes && $liRow = $liRes->fetch_assoc()) {
            $lunchItemId = (int)$liRow['id'];
        }

        while ($row = $pRes->fetch_assoc()) {
            $payslipId = (int)$row['id'];
            $empId     = (int)$row['employee_id'];
            $mealPct   = (isset($row['per_meal_percentage']) && $row['per_meal_percentage'] !== '' && (float)$row['per_meal_percentage'] >= 0) ? (float)$row['per_meal_percentage'] : 100.00;
            if ($mealPct == 100.00 && !empty($row['per_meal_amount']) && (float)$row['per_meal_amount'] > 0 && (float)$row['per_meal_amount'] != $standardMealRate) {
                $effectiveMealRate = (float)$row['per_meal_amount'];
            } else {
                $effectiveMealRate = max(0, round($standardMealRate * ($mealPct / 100), 2));
            }

            $newMealCount = isset($mealCounts[$empId]) ? (float)$mealCounts[$empId] : 0.00;
            $newSubLunch  = round($newMealCount * $effectiveMealRate, 2);

            $oldMealCount = (float)($row['meal_count'] ?? 0);
            $oldSubLunch  = (float)($row['subsidized_lunch'] ?? 0);

            if (abs($oldMealCount - $newMealCount) > 0.009 || abs($oldSubLunch - $newSubLunch) > 0.009) {
                $advanceSalary    = (float)($row['advance_salary'] ?? 0);
                $unpaidAbsentAmt  = (float)($row['unpaid_absent_amount'] ?? 0);
                $arrearsDeduction = (float)($row['arrears_deduction'] ?? 0);
                $othersDeduction  = (float)($row['others_deduction'] ?? 0);
                $tax              = (float)($row['tax'] ?? 0);
                $totalEarning     = (float)($row['total_earning'] ?? 0);

                $newTotalDed  = round($advanceSalary + $newSubLunch + $unpaidAbsentAmt + $arrearsDeduction + $othersDeduction + $tax, 2);
                $newNetSalary = max(0, round($totalEarning - $newTotalDed, 2));

                $hasBank = !empty(trim((string)($row['account_number'] ?? '')));
                $oldBank = (float)($row['bank_amount'] ?? 0);
                $oldCash = (float)($row['cash_amount'] ?? 0);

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
                    "UPDATE payslips SET meal_count = %.2f, subsidized_lunch = %.2f, total_deduction = %.2f, net_salary = %.2f, bank_amount = %.2f, cash_amount = %.2f, updated_at = NOW() WHERE id = %d",
                    $newMealCount,
                    $newSubLunch,
                    $newTotalDed,
                    $newNetSalary,
                    $newBank,
                    $newCash,
                    $payslipId
                ));

                if ($lunchItemId > 0) {
                    $this->db->query("DELETE FROM payslip_details WHERE payslip_id = {$payslipId} AND payslip_item_id = {$lunchItemId}");
                    if ($newSubLunch > 0) {
                        $this->db->query(sprintf(
                            "INSERT INTO payslip_details (payslip_id, payslip_item_id, amount) VALUES (%d, %d, %.2f)",
                            $payslipId,
                            $lunchItemId,
                            $newSubLunch
                        ));
                    }
                }
            }
        }
    }
}

