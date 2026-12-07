<?php

namespace HrmV2;

/**
 * HrmV2MealService
 *
 * Full TPHL-ERP-V2 parity Subsidized Office Meal Engine for TPHL-ERP (tphl_db).
 * - 26th to 25th company billing cycle support
 * - Live Attendance -> Meal auto-sync (respecting Meal Service ON/OFF, 11:00 AM daily opt-outs, and manual HR overrides)
 * - Subsidized rate calculation (base * percentage / 100, e.g., 50% of TK. 120 = TK. 60/meal)
 * - Workplace Grid (Employee x Date), Branch Tabs, Guest Meals, and Personal My Meal Service history
 */
class HrmV2MealService
{
    private \mysqli $db;

    public function __construct(\mysqli $db)
    {
        $this->db = $db;
    }

    /**
     * Compute active 26th -> 25th TPHL company billing cycle for a reference date.
     */
    public function getCurrentCycle(?string $refDate = null): array
    {
        $ts = $refDate ? strtotime($refDate) : time();
        if (!$ts) {
            $ts = time();
        }
        $day = (int) date('d', $ts);
        $yr  = (int) date('Y', $ts);
        $mo  = (int) date('m', $ts);

        if ($day >= 26) {
            $startTs = mktime(0, 0, 0, $mo, 26, $yr);
            $endTs   = mktime(0, 0, 0, $mo + 1, 25, $yr);
        } else {
            $startTs = mktime(0, 0, 0, $mo - 1, 26, $yr);
            $endTs   = mktime(0, 0, 0, $mo, 25, $yr);
        }

        return [
            'code'       => date('Y-m', $endTs),
            'label'      => date('F Y', $endTs) . ' (' . date('M d', $startTs) . ' - ' . date('M d', $endTs) . ')',
            'start_date' => date('Y-m-d', $startTs),
            'end_date'   => date('Y-m-d', $endTs),
        ];
    }

    /**
     * Build dropdown of recent & upcoming 26th -> 25th cycles.
     */
    public function getAvailableCycles(int $past = 6, int $future = 1): array
    {
        $cur = $this->getCurrentCycle();
        $baseEndTs = strtotime($cur['end_date']);
        $list = [];
        for ($i = $future; $i >= -$past; $i--) {
            $endTs   = strtotime(($i >= 0 ? "+{$i}" : "{$i}") . ' month', $baseEndTs);
            $startTs = mktime(0, 0, 0, (int) date('m', $endTs) - 1, 26, (int) date('Y', $endTs));
            $list[] = [
                'code'       => date('Y-m', $endTs),
                'label'      => date('F Y', $endTs) . ' (' . date('M d', $startTs) . ' - ' . date('M d', $endTs) . ')',
                'start_date' => date('Y-m-d', $startTs),
                'end_date'   => date('Y-m-d', $endTs),
            ];
        }
        return $list;
    }

    /**
     * Find or create the active meal_projects row covering [startDate .. endDate].
     */
    public function getOrCreateCycleProject(string $startDate, string $endDate, int $createdBy = 1): array
    {
        $stmt = $this->db->prepare("SELECT * FROM meal_projects WHERE from_date = ? AND to_date = ? ORDER BY id DESC LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('ss', $startDate, $endDate);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                return $row;
            }
        }

        // Check overlapping active project first
        $stmt2 = $this->db->prepare("SELECT * FROM meal_projects WHERE from_date <= ? AND to_date >= ? ORDER BY id DESC LIMIT 1");
        if ($stmt2) {
            $stmt2->bind_param('ss', $endDate, $startDate);
            $stmt2->execute();
            $row2 = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();
            if ($row2) {
                return $row2;
            }
        }

        $name = date('F', strtotime($endDate)) . ' Meal (' . date('M d', strtotime($startDate)) . '-' . date('M d', strtotime($endDate)) . ')-' . date('Y', strtotime($endDate));
        $stdAmt = 120.00;
        $ins = $this->db->prepare("INSERT INTO meal_projects (name, standard_meal_amount, from_date, to_date, status, created_by, created_at, updated_at) VALUES (?,?,?,?,'active',?,NOW(),NOW())");
        if ($ins) {
            $ins->bind_param('sdssi', $name, $stdAmt, $startDate, $endDate, $createdBy);
            $ins->execute();
            $newId = (int) $this->db->insert_id;
            $ins->close();
            return [
                'id'                   => $newId,
                'name'                 => $name,
                'standard_meal_amount' => $stdAmt,
                'from_date'            => $startDate,
                'to_date'              => $endDate,
                'status'               => 'active',
            ];
        }

        return ['id' => 1, 'name' => $name, 'standard_meal_amount' => 120.00, 'from_date' => $startDate, 'to_date' => $endDate, 'status' => 'active'];
    }

    /**
     * Compute employee's subsidized meal rate (falls back to project standard 120 and 50%).
     * Always computes the employee's real payable meal rate even if Meal Service is currently OFF,
     * so meals already consumed earlier in the billing cycle still show their exact payroll deduction!
     */
    public function computeRate(array $emp, float $projectStandard = 120.00): array
    {
        $enrolled = !empty($emp['is_meal_deduction']);
        $empAmt   = (float) ($emp['per_meal_amount'] ?? 0);
        $baseRate = $empAmt > 0 ? $empAmt : ($projectStandard > 0 ? $projectStandard : 120.00);
        $pct      = isset($emp['per_meal_percentage']) && (float) $emp['per_meal_percentage'] > 0
            ? (float) $emp['per_meal_percentage']
            : 50.00;
        $effective      = round(($baseRate * $pct) / 100, 2);
        $subsidyPerMeal = round(max(0.0, $baseRate - $effective), 2);

        return [
            'enrolled'         => $enrolled,
            'base_rate'        => $baseRate,
            'percentage'       => $pct,
            'effective_rate'   => $effective,
            'subsidy_per_meal' => $subsidyPerMeal,
        ];
    }

    /**
     * Upsert a single meal_records row safely (handles unique_project_emp_date index).
     */
    public function upsertMealRecord(
        int $empId,
        string $dateStr,
        bool $isConsumed,
        bool $isManual,
        string $remarks,
        ?int $projectId = null,
        ?int $branchId = null
    ): bool {
        if (!$projectId || $projectId <= 0) {
            $cyc  = $this->getCurrentCycle($dateStr);
            $proj = $this->getOrCreateCycleProject($cyc['start_date'], $cyc['end_date']);
            $projectId = (int) $proj['id'];
        }
        if (!$branchId || $branchId <= 0) {
            $bStmt = $this->db->prepare("SELECT office_branch_id FROM employees WHERE id = ? LIMIT 1");
            if ($bStmt) {
                $bStmt->bind_param('i', $empId);
                $bStmt->execute();
                $bRow = $bStmt->get_result()->fetch_assoc();
                $bStmt->close();
                $branchId = (int) ($bRow['office_branch_id'] ?? 1) ?: 1;
            } else {
                $branchId = 1;
            }
        }

        $cInt = $isConsumed ? 1 : 0;
        $mInt = $isManual ? 1 : 0;

        // Check existing row for (employee_id, meal_date)
        $chk = $this->db->prepare("SELECT id FROM meal_records WHERE employee_id = ? AND meal_date = ? ORDER BY id DESC LIMIT 1");
        $existingId = 0;
        if ($chk) {
            $chk->bind_param('is', $empId, $dateStr);
            $chk->execute();
            $row = $chk->get_result()->fetch_assoc();
            $chk->close();
            $existingId = (int) ($row['id'] ?? 0);
        }

        if ($existingId > 0) {
            $upd = $this->db->prepare("UPDATE meal_records SET is_consumed = ?, is_manual = ?, remarks = ?, updated_at = NOW() WHERE id = ?");
            if (!$upd) {
                return false;
            }
            $upd->bind_param('iisi', $cInt, $mInt, $remarks, $existingId);
            $ok = $upd->execute();
            $upd->close();
            return $ok;
        }

        $ins = $this->db->prepare("INSERT INTO meal_records (meal_project_id, office_branch_id, employee_id, meal_date, is_consumed, is_manual, is_branch_overridden, remarks, created_at, updated_at) VALUES (?,?,?,?,?,?,0,?,NOW(),NOW())");
        if (!$ins) {
            return false;
        }
        $ins->bind_param('iiisiis', $projectId, $branchId, $empId, $dateStr, $cInt, $mInt, $remarks);
        $ok = $ins->execute();
        $ins->close();
        return $ok;
    }

    /**
     * Auto-count meal when an enrolled employee punches in (called live by HrmV2AttendanceEngine).
     */
    public function autoRecordMealOnPunch(int $empId, string $dateStr): bool
    {
        if ($empId <= 0) {
            return false;
        }

        $eStmt = $this->db->prepare("SELECT id, is_meal_deduction, office_branch_id FROM employees WHERE id = ? AND deleted_at IS NULL LIMIT 1");
        if (!$eStmt) {
            return false;
        }
        $eStmt->bind_param('i', $empId);
        $eStmt->execute();
        $emp = $eStmt->get_result()->fetch_assoc();
        $eStmt->close();

        if (!$emp || (int) ($emp['is_meal_deduction'] ?? 0) !== 1) {
            return false;
        }

        // Respect daily opt-out
        $oStmt = $this->db->prepare("SELECT status FROM employee_meal_opt_outs WHERE employee_id = ? AND opt_out_date = ? ORDER BY id DESC LIMIT 1");
        if ($oStmt) {
            $oStmt->bind_param('is', $empId, $dateStr);
            $oStmt->execute();
            $oRow = $oStmt->get_result()->fetch_assoc();
            $oStmt->close();
            if ($oRow && strtolower((string) $oRow['status']) === 'opt_out') {
                return false;
            }
        }

        // Never overwrite an explicit HR/employee manual override (ignore legacy V1 blank pre-seeded 0 rows)
        $mStmt = $this->db->prepare("SELECT id, is_manual, is_consumed, remarks FROM meal_records WHERE employee_id = ? AND meal_date = ? ORDER BY id DESC LIMIT 1");
        if ($mStmt) {
            $mStmt->bind_param('is', $empId, $dateStr);
            $mStmt->execute();
            $mRow = $mStmt->get_result()->fetch_assoc();
            $mStmt->close();
            if ($mRow && (int) ($mRow['is_manual'] ?? 0) === 1 && !empty(trim((string) ($mRow['remarks'] ?? '')))) {
                return false;
            }
        }

        return $this->upsertMealRecord(
            $empId,
            $dateStr,
            true,
            false,
            'Auto-counted on attendance punch',
            null,
            (int) ($emp['office_branch_id'] ?? 1) ?: 1
        );
    }

    /**
     * Sync attendances -> meal_records for a date range (matching TPHL-ERP-V2 HrmMealRepository::syncAttendanceWithMeals).
     * - Present/Late enrolled employees without opt_out and without manual override -> is_consumed = 1
     * - Absent/Leave/Off Day enrolled employees without manual override -> is_consumed = 0
     */
    public function syncAttendanceWithMeals(string $startDate, string $endDate, ?int $branchId = null, int $actorUserId = 1): array
    {
        $project = $this->getOrCreateCycleProject($startDate, $endDate, $actorUserId);
        $projId  = (int) $project['id'];

        // 1. Enrolled active employees
        $empSql = "SELECT id, office_branch_id, is_meal_deduction FROM employees WHERE deleted_at IS NULL AND LOWER(COALESCE(employee_status,'active')) IN ('active','probation','confirmed','1','')";
        if ($branchId && $branchId > 0) {
            $empSql .= " AND office_branch_id = " . (int) $branchId;
        }
        $enrolled = [];
        $res = $this->db->query($empSql);
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                if ((int) ($r['is_meal_deduction'] ?? 0) === 1) {
                    $enrolled[(int) $r['id']] = (int) ($r['office_branch_id'] ?? 1) ?: 1;
                }
            }
        }

        // 2. Opt-outs in range
        $optOuts = [];
        $oStmt = $this->db->prepare("SELECT employee_id, opt_out_date FROM employee_meal_opt_outs WHERE opt_out_date BETWEEN ? AND ? AND status = 'opt_out'");
        if ($oStmt) {
            $oStmt->bind_param('ss', $startDate, $endDate);
            $oStmt->execute();
            $rs = $oStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $optOuts[(int) $r['employee_id'] . '|' . $r['opt_out_date']] = true;
            }
            $oStmt->close();
        }

        // 3. Explicit manual overrides (ignore legacy V1 blank pre-seeded 0 rows so attendance sync works cleanly)
        $manualKeys = [];
        $mStmt = $this->db->prepare("SELECT employee_id, meal_date FROM meal_records WHERE meal_date BETWEEN ? AND ? AND is_manual = 1 AND remarks IS NOT NULL AND TRIM(remarks) != ''");
        if ($mStmt) {
            $mStmt->bind_param('ss', $startDate, $endDate);
            $mStmt->execute();
            $rs = $mStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $manualKeys[(int) $r['employee_id'] . '|' . $r['meal_date']] = true;
            }
            $mStmt->close();
        }

        // 4. Present / Late attendances in range
        $aStmt = $this->db->prepare("
            SELECT employee_id, attendance_date, is_present, is_late, first_logged_time
            FROM attendances
            WHERE attendance_date BETWEEN ? AND ?
              AND (is_present = 1 OR is_late = 1 OR (first_logged_time IS NOT NULL AND TRIM(first_logged_time) NOT IN ('', '-', '--')))
        ");
        $synced = 0;
        $skippedOptOut = 0;
        if ($aStmt) {
            $aStmt->bind_param('ss', $startDate, $endDate);
            $aStmt->execute();
            $rs = $aStmt->get_result();
            while ($att = $rs->fetch_assoc()) {
                $eid  = (int) $att['employee_id'];
                $dStr = substr((string) $att['attendance_date'], 0, 10);
                if (!isset($enrolled[$eid])) {
                    continue;
                }
                $key = $eid . '|' . $dStr;
                if (isset($optOuts[$key])) {
                    $skippedOptOut++;
                    continue;
                }
                if (isset($manualKeys[$key])) {
                    continue;
                }
                if ($this->upsertMealRecord($eid, $dStr, true, false, 'Auto-counted on attendance punch', $projId, $enrolled[$eid])) {
                    $synced++;
                }
            }
            $aStmt->close();
        }

        return ['synced' => $synced, 'skipped_opt_out' => $skippedOptOut, 'project_id' => $projId];
    }

    /**
     * Toggle All-Time Subsidized Meal Service ON/OFF for an employee.
     */
    public function toggleAllTimeMeal(int $empId, ?string $action = null): bool
    {
        $stmt = $this->db->prepare("SELECT is_meal_deduction FROM employees WHERE id = ? LIMIT 1");
        $cur = 0;
        if ($stmt) {
            $stmt->bind_param('i', $empId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $cur = (int) ($row['is_meal_deduction'] ?? 0);
        }

        if ($action === 'enable' || $action === 'on' || $action === 'opt_in') {
            $next = 1;
        } elseif ($action === 'disable' || $action === 'off' || $action === 'opt_out') {
            $next = 0;
        } else {
            $next = $cur === 1 ? 0 : 1;
        }

        $upd = $this->db->prepare("UPDATE employees SET is_meal_deduction = ?, updated_at = NOW() WHERE id = ?");
        if ($upd) {
            $upd->bind_param('ii', $next, $empId);
            $upd->execute();
            $upd->close();
        }

        // When turning OFF, clear future meal records (respect 11:00 AM cutoff for today)
        if ($next === 0) {
            $today = date('Y-m-d');
            $op    = ((int) date('H') >= 11) ? '>' : '>=';
            $clr   = $this->db->prepare("UPDATE meal_records SET is_consumed = 0, remarks = 'Meal Service turned OFF', updated_at = NOW() WHERE employee_id = ? AND meal_date {$op} ?");
            if ($clr) {
                $clr->bind_param('is', $empId, $today);
                $clr->execute();
                $clr->close();
            }
        }

        return $next === 1;
    }

    /**
     * Toggle Daily Meal Opt-In / Opt-Out for a specific date (11:00 AM cutoff enforced for self-service today).
     */
    public function toggleDailyMeal(int $empId, string $dateStr, ?string $action = null, string $reason = '', bool $isHrOverride = false): array
    {
        $today = date('Y-m-d');
        if (!$isHrOverride && $dateStr < $today) {
            return ['success' => false, 'message' => 'Past dates cannot be modified from self-service.'];
        }
        if (!$isHrOverride && $dateStr === $today && (int) date('H') >= 11) {
            return ['success' => false, 'message' => 'Daily meal cutoff is 11:00 AM. You can still schedule opt-out for tomorrow or future dates.'];
        }

        $existing = null;
        $chk = $this->db->prepare("SELECT id, status FROM employee_meal_opt_outs WHERE employee_id = ? AND opt_out_date = ? ORDER BY id DESC LIMIT 1");
        if ($chk) {
            $chk->bind_param('is', $empId, $dateStr);
            $chk->execute();
            $existing = $chk->get_result()->fetch_assoc();
            $chk->close();
        }

        $curOptOut = $existing && strtolower((string) $existing['status']) === 'opt_out';
        if ($action === 'opt_out') {
            $newStatus = 'opt_out';
        } elseif ($action === 'opt_in') {
            $newStatus = 'opt_in';
        } else {
            $newStatus = $curOptOut ? 'opt_in' : 'opt_out';
        }

        $reasonClean = trim($reason) !== '' ? trim($reason) : ($newStatus === 'opt_out' ? 'Employee opted out' : 'Employee opted in');

        if ($existing) {
            $u = $this->db->prepare("UPDATE employee_meal_opt_outs SET status = ?, opt_out_time = NOW(), reason = ?, updated_at = NOW() WHERE id = ?");
            if ($u) {
                $u->bind_param('ssi', $newStatus, $reasonClean, $existing['id']);
                $u->execute();
                $u->close();
            }
        } else {
            $i = $this->db->prepare("INSERT INTO employee_meal_opt_outs (employee_id, opt_out_date, status, opt_out_time, reason, created_at, updated_at) VALUES (?,?,?,NOW(),?,NOW(),NOW())");
            if ($i) {
                $i->bind_param('isss', $empId, $dateStr, $newStatus, $reasonClean);
                $i->execute();
                $i->close();
            }
        }

        $isConsumed = ($newStatus === 'opt_in');
        $remark     = $newStatus === 'opt_out' ? ('Employee Opted Out: ' . $reasonClean) : 'Employee Opted In';
        $this->upsertMealRecord($empId, $dateStr, $isConsumed, true, $remark);

        return [
            'success'     => true,
            'status'      => $newStatus,
            'is_consumed' => $isConsumed,
            'message'     => $newStatus === 'opt_out'
                ? 'Meal opted out for ' . date('d M, Y', strtotime($dateStr)) . '.'
                : 'Meal opted in for ' . date('d M, Y', strtotime($dateStr)) . '.',
        ];
    }

    /**
     * Build Employee Self-Service My Meal Service data (exact TPHL-ERP-V2 HrmMyMealHistoryPage parity).
     */
    public function getMyMealHistory(int $empId, string $fromDate, string $toDate): array
    {
        $project = $this->getOrCreateCycleProject($fromDate, $toDate);
        $stdAmt  = (float) ($project['standard_meal_amount'] ?? 120.00);

        $emp = null;
        if ($empId > 0) {
            $eStmt = $this->db->prepare("
                SELECT e.id, e.employee_id, e.full_name, e.is_meal_deduction, e.per_meal_amount, e.per_meal_percentage, e.office_branch_id,
                       COALESCE(d.name,'General') AS dept_name, COALESCE(b.name,'Head Office') AS branch_name
                FROM employees e
                LEFT JOIN departments d ON d.id = e.department_id
                LEFT JOIN office_branches b ON b.id = e.office_branch_id
                WHERE e.id = ? LIMIT 1
            ");
            if ($eStmt) {
                $eStmt->bind_param('i', $empId);
                $eStmt->execute();
                $emp = $eStmt->get_result()->fetch_assoc();
                $eStmt->close();
            }
        }

        if (!$emp) {
            return [
                'employee'      => null,
                'project'       => $project,
                'rate_info'     => ['enrolled' => false, 'base_rate' => 120.00, 'percentage' => 50.00, 'effective_rate' => 0.00],
                'total_consumed'=> 0,
                'total_amount'  => 0.00,
                'records'       => [],
                'opt_outs'      => [],
                'today_status'  => ['date' => date('Y-m-d'), 'date_label' => date('d M, Y'), 'is_opted_out' => false, 'is_consumed' => false, 'can_toggle_today' => false],
                'last_updated'  => null,
            ];
        }

        $rateInfo = $this->computeRate($emp, $stdAmt);
        $today    = date('Y-m-d');
        $homeBranchId   = (int) ($emp['office_branch_id'] ?? 1) ?: 1;
        $homeBranchName = (string) ($emp['branch_name'] ?: 'Head Office');

        // Active branches list for employee self branch-switch modal
        $activeBranches = [];
        $branchNameMap  = [];
        $bRes = $this->db->query("SELECT id, name FROM office_branches WHERE status = 'active' ORDER BY id ASC");
        if ($bRes) {
            while ($br = $bRes->fetch_assoc()) {
                $activeBranches[] = $br;
                $branchNameMap[(int) $br['id']] = $br['name'];
            }
        }
        if (empty($activeBranches)) {
            $bRes2 = $this->db->query("SELECT id, name FROM office_branches ORDER BY id ASC");
            if ($bRes2) {
                while ($br = $bRes2->fetch_assoc()) {
                    $activeBranches[] = $br;
                    $branchNameMap[(int) $br['id']] = $br['name'];
                }
            }
        }

        // Load meal_records in range
        $mealMap = [];
        $lastUpdated = null;
        $mStmt = $this->db->prepare("
            SELECT mr.*, COALESCE(b.name, '') AS branch_name
            FROM meal_records mr
            LEFT JOIN office_branches b ON b.id = mr.office_branch_id
            WHERE mr.employee_id = ? AND mr.meal_date BETWEEN ? AND ?
            ORDER BY mr.meal_date DESC
        ");
        if ($mStmt) {
            $mStmt->bind_param('iss', $empId, $fromDate, $toDate);
            $mStmt->execute();
            $rs = $mStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $d = substr((string) $r['meal_date'], 0, 10);
                $mealMap[$d] = $r;
                if (!empty($r['updated_at']) && ($lastUpdated === null || $r['updated_at'] > $lastUpdated)) {
                    $lastUpdated = $r['updated_at'];
                }
            }
            $mStmt->close();
        }

        // Load attendances in range (match by employee_id OR office_id so synced records always link)
        $attMap = [];
        $empCodeStr = trim((string) ($emp['employee_id'] ?? ''));
        $aStmt = $this->db->prepare("
            SELECT attendance_date, first_logged_time, last_logged_time, is_present, is_late, is_absent, is_leave, is_offday, is_holiday
            FROM attendances
            WHERE (employee_id = ? OR (? != '' AND office_id = ?)) AND attendance_date BETWEEN ? AND ?
        ");
        if ($aStmt) {
            $aStmt->bind_param('issss', $empId, $empCodeStr, $empCodeStr, $fromDate, $toDate);
            $aStmt->execute();
            $rs = $aStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $attMap[substr((string) $r['attendance_date'], 0, 10)] = $r;
            }
            $aStmt->close();
        }

        // Load opt-outs in range (plus upcoming)
        $optMap = [];
        $optList = [];
        $oStmt = $this->db->prepare("SELECT * FROM employee_meal_opt_outs WHERE employee_id = ? AND opt_out_date BETWEEN ? AND ? ORDER BY opt_out_date DESC");
        if ($oStmt) {
            $oStmt->bind_param('iss', $empId, $fromDate, $toDate);
            $oStmt->execute();
            $rs = $oStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $d = substr((string) $r['opt_out_date'], 0, 10);
                $optMap[$d] = $r;
                $optList[]  = $r;
            }
            $oStmt->close();
        }

        // Build clean day-by-day rows up to today (plus any future scheduled opt-out or consumed meal)
        $rows = [];
        $totalConsumed = 0;
        $startTs = strtotime($fromDate);
        $endTs   = strtotime($toDate);
        for ($ts = $endTs; $ts >= $startTs; $ts -= 86400) {
            $dStr = date('Y-m-d', $ts);
            $mRow = $mealMap[$dStr] ?? null;
            $aRow = $attMap[$dStr] ?? null;
            $oRow = $optMap[$dStr] ?? null;

            $isConsumed = $mRow && (int) ($mRow['is_consumed'] ?? 0) === 1;
            $isOptedOut = $oRow && strtolower((string) $oRow['status']) === 'opt_out';

            // Hide unreached future dates unless there is a scheduled opt-out or pre-logged consumed meal
            if ($dStr > $today && !$isOptedOut && !$isConsumed) {
                continue;
            }

            if ($isConsumed) {
                $totalConsumed++;
            }

            // Attendance label (ignore placeholder '-' in first_logged_time)
            $rawIn = trim((string) ($aRow['first_logged_time'] ?? ''));
            $hasRealIn = ($rawIn !== '' && $rawIn !== '-' && $rawIn !== '--');
            $attLabel = 'No Record';
            if ($aRow) {
                if (!empty($aRow['is_late'])) $attLabel = 'Late';
                elseif (!empty($aRow['is_present']) || $hasRealIn) $attLabel = 'Present';
                elseif (!empty($aRow['is_leave'])) $attLabel = 'Leave';
                elseif (!empty($aRow['is_holiday'])) $attLabel = 'Holiday';
                elseif (!empty($aRow['is_offday'])) $attLabel = 'Off Day';
                elseif (!empty($aRow['is_absent'])) $attLabel = 'Absent';
                else $attLabel = 'Off Day';
            }

            $remarks = '';
            if (!empty($mRow['remarks'])) {
                $remarks = (string) $mRow['remarks'];
            } elseif ($isOptedOut) {
                $remarks = 'Opted Out' . (!empty($oRow['reason']) ? ': ' . $oRow['reason'] : '');
            } elseif ($isConsumed) {
                $remarks = !empty($mRow['is_manual']) ? 'Updated by HR (Office Meal Tracker)' : 'Auto-counted on attendance punch';
            } elseif (!$rateInfo['enrolled']) {
                $remarks = 'Meal Service OFF';
            } elseif (in_array($attLabel, ['Off Day', 'Holiday', 'Leave', 'Absent'], true)) {
                $remarks = $attLabel . ' — Not counted';
            } else {
                $remarks = $dStr === $today ? 'Awaiting attendance punch' : 'Skipped / No attendance';
            }

            $rowBranchId   = (int) (($mRow['office_branch_id'] ?? 0) ?: $homeBranchId);
            $rowBranchName = ($mRow['branch_name'] ?? '') ?: ($branchNameMap[$rowBranchId] ?? $homeBranchName);
            $isRowVisiting = ($homeBranchId > 0 && $rowBranchId > 0 && $rowBranchId !== $homeBranchId);

            $rows[] = [
                'meal_date'    => $dStr,
                'branch_id'    => $rowBranchId,
                'branch_name'  => $rowBranchName,
                'is_visiting'  => $isRowVisiting,
                'att_status'   => $attLabel,
                'in_time'      => $hasRealIn ? $rawIn : null,
                'is_consumed'  => $isConsumed,
                'is_opted_out' => $isOptedOut,
                'remarks'      => $remarks,
                'updated_at'   => $mRow['updated_at'] ?? ($oRow['updated_at'] ?? null),
                'charge'       => $isConsumed ? $rateInfo['effective_rate'] : 0.00,
            ];
        }

        // Today status + Today's active meal branch (supports Visiting Branch switch!)
        $todayOpt      = $optMap[$today] ?? null;
        $todayMeal     = $mealMap[$today] ?? null;
        $todayBranchId = (int) (($todayMeal['office_branch_id'] ?? 0) ?: $homeBranchId);
        $todayBranchNm = ($todayMeal['branch_name'] ?? '') ?: ($branchNameMap[$todayBranchId] ?? $homeBranchName);
        $todayStatus   = [
            'date'              => $today,
            'date_label'        => date('d M, Y'),
            'is_opted_out'      => $todayOpt && strtolower((string) $todayOpt['status']) === 'opt_out',
            'is_consumed'       => $todayMeal && (int) ($todayMeal['is_consumed'] ?? 0) === 1,
            'can_toggle_today'  => ((int) date('H') < 11),
            'home_branch_id'    => $homeBranchId,
            'home_branch_name'  => $homeBranchName,
            'today_branch_id'   => $todayBranchId,
            'today_branch_name' => $todayBranchNm,
            'is_today_visiting' => ($homeBranchId > 0 && $todayBranchId > 0 && $todayBranchId !== $homeBranchId),
        ];

        return [
            'employee'            => $emp,
            'project'             => $project,
            'rate_info'           => $rateInfo,
            'total_consumed'      => $totalConsumed,
            'total_amount'        => round($totalConsumed * $rateInfo['effective_rate'], 2),
            'total_subsidy_saved' => round($totalConsumed * ($rateInfo['subsidy_per_meal'] ?? 0.0), 2),
            'records'             => $rows,
            'opt_outs'            => $optList,
            'today_status'        => $todayStatus,
            'branches'            => $activeBranches,
            'last_updated'        => $lastUpdated,
        ];
    }

    /**
     * Build Admin / HR Head / HR Executive Meal Workplace Console data (exact TPHL-ERP-V2 parity).
     */
    public function getWorkplaceData(string $fromDate, string $toDate, int $selectedBranchId = 0): array
    {
        $project = $this->getOrCreateCycleProject($fromDate, $toDate);
        $stdAmt  = (float) ($project['standard_meal_amount'] ?? 120.00);
        $today   = date('Y-m-d');

        // Dates list (capped at 35 days so grid stays fast)
        $dates = [];
        $sTs = strtotime($fromDate);
        $eTs = strtotime($toDate);
        if ($sTs && $eTs) {
            if ($sTs > $eTs) [$sTs, $eTs] = [$eTs, $sTs];
            if (($eTs - $sTs) > 34 * 86400) $eTs = $sTs + 34 * 86400;
            for ($t = $sTs; $t <= $eTs; $t += 86400) {
                $dates[] = date('Y-m-d', $t);
            }
        }

        // Active employees
        $employees = [];
        $eRes = $this->db->query("
            SELECT e.id, e.employee_id, e.full_name, e.office_branch_id, e.department_id,
                   e.is_meal_deduction, e.per_meal_amount, e.per_meal_percentage,
                   COALESCE(d.name,'Unassigned') AS dept_name,
                   COALESCE(b.name,'Head Office') AS branch_name
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN office_branches b ON b.id = e.office_branch_id
            WHERE e.deleted_at IS NULL
              AND LOWER(COALESCE(e.employee_status,'active')) IN ('active','probation','confirmed','1','')
            ORDER BY e.full_name ASC
        ");
        if ($eRes) {
            while ($r = $eRes->fetch_assoc()) {
                $r['rate_info'] = $this->computeRate($r, $stdAmt);
                $employees[] = $r;
            }
        }

        // Meal records map (track actual office_branch_id per cell for Visiting Branch support!)
        $recordsMap = [];
        $recordBranchMap = [];
        $consumedTotals = [];
        $visitingInBranch = []; // [branchId][empId] => true
        $mStmt = $this->db->prepare("SELECT employee_id, meal_date, is_consumed, office_branch_id, is_branch_overridden FROM meal_records WHERE meal_date BETWEEN ? AND ?");
        if ($mStmt) {
            $mStmt->bind_param('ss', $fromDate, $toDate);
            $mStmt->execute();
            $rs = $mStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $eid = (int) $r['employee_id'];
                $d   = substr((string) $r['meal_date'], 0, 10);
                $c   = (int) ($r['is_consumed'] ?? 0) === 1;
                $rb  = (int) ($r['office_branch_id'] ?? 0);
                $recordsMap[$eid][$d] = $c;
                if ($rb > 0) {
                    $recordBranchMap[$eid][$d] = $rb;
                    if ($c || !empty($r['is_branch_overridden'])) {
                        $visitingInBranch[$rb][$eid] = true;
                    }
                }
                if ($c) {
                    $consumedTotals[$eid] = ($consumedTotals[$eid] ?? 0) + 1;
                }
            }
            $mStmt->close();
        }

        // Opt-outs map
        $optOutsMap = [];
        $oStmt = $this->db->prepare("SELECT employee_id, opt_out_date, status FROM employee_meal_opt_outs WHERE opt_out_date BETWEEN ? AND ?");
        if ($oStmt) {
            $oStmt->bind_param('ss', $fromDate, $toDate);
            $oStmt->execute();
            $rs = $oStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $optOutsMap[(int) $r['employee_id']][substr((string) $r['opt_out_date'], 0, 10)] = strtolower((string) $r['status']);
            }
            $oStmt->close();
        }

        // Attendance present map (so HR can visually see attendance dot inside grid)
        $attPresentMap = [];
        $aStmt = $this->db->prepare("SELECT employee_id, attendance_date FROM attendances WHERE attendance_date BETWEEN ? AND ? AND (is_present = 1 OR is_late = 1 OR (first_logged_time IS NOT NULL AND TRIM(first_logged_time) NOT IN ('', '-', '--')))");
        if ($aStmt) {
            $aStmt->bind_param('ss', $fromDate, $toDate);
            $aStmt->execute();
            $rs = $aStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $attPresentMap[(int) $r['employee_id']][substr((string) $r['attendance_date'], 0, 10)] = true;
            }
            $aStmt->close();
        }

        // Branches & per-branch live tab stats
        $branches = [];
        $bRes = $this->db->query("SELECT id, name FROM office_branches ORDER BY name ASC");
        if ($bRes) {
            while ($b = $bRes->fetch_assoc()) {
                $branches[] = $b;
            }
        }

        $branchStats = [];
        $allStats = ['staff' => 0, 'enrolled' => 0, 'today' => 0, 'today_opt_out' => 0, 'meals' => 0, 'amount' => 0.00];
        $scopedStats = ['staff' => 0, 'enrolled' => 0, 'today' => 0, 'today_opt_out' => 0, 'meals' => 0, 'amount' => 0.00];

        foreach ($employees as $emp) {
            $eid = (int) $emp['id'];
            $homeBid = (int) ($emp['office_branch_id'] ?? 0);
            $todayBid = (int) (($recordBranchMap[$eid][$today] ?? 0) ?: $homeBid);
            $cnt = (int) ($consumedTotals[$eid] ?? 0);
            $amt = round($cnt * $emp['rate_info']['effective_rate'], 2);
            $isEnr = $emp['rate_info']['enrolled'];
            $isToday = !empty($recordsMap[$eid][$today]);
            $isTodayOpt = (($optOutsMap[$eid][$today] ?? '') === 'opt_out');

            if (!isset($branchStats[$homeBid])) {
                $branchStats[$homeBid] = ['staff' => 0, 'enrolled' => 0, 'today' => 0, 'today_opt_out' => 0, 'meals' => 0, 'amount' => 0.00];
            }
            if (!isset($branchStats[$todayBid])) {
                $branchStats[$todayBid] = ['staff' => 0, 'enrolled' => 0, 'today' => 0, 'today_opt_out' => 0, 'meals' => 0, 'amount' => 0.00];
            }
            $allStats['staff']++;
            $branchStats[$homeBid]['staff']++;
            if ($isEnr) { $allStats['enrolled']++; $branchStats[$homeBid]['enrolled']++; }
            if ($isToday) { $allStats['today']++; $branchStats[$todayBid]['today']++; }
            if ($isTodayOpt) { $allStats['today_opt_out']++; $branchStats[$homeBid]['today_opt_out']++; }
            $allStats['meals'] += $cnt;
            $allStats['amount'] += $amt;
            $branchStats[$homeBid]['meals'] += $cnt;
            $branchStats[$homeBid]['amount'] += $amt;

            $inScope = ($selectedBranchId === 0)
                || ($homeBid === $selectedBranchId)
                || !empty($visitingInBranch[$selectedBranchId][$eid]);
            if ($inScope) {
                $scopedStats['staff']++;
                if ($isEnr) $scopedStats['enrolled']++;
                if ($isToday && ($selectedBranchId === 0 || $todayBid === $selectedBranchId)) $scopedStats['today']++;
                if ($isTodayOpt) $scopedStats['today_opt_out']++;
                $scopedStats['meals'] += $cnt;
                $scopedStats['amount'] += $amt;
            }
        }

        // Guest meals in range
        $guestMeals = [];
        $gStmt = $this->db->prepare("
            SELECT g.*, COALESCE(b.name,'Head Office') AS branch_name, COALESCE(mp.name,'') AS project_name
            FROM meal_guest_records g
            LEFT JOIN office_branches b ON b.id = g.office_branch_id
            LEFT JOIN meal_projects mp ON mp.id = g.meal_project_id
            WHERE g.meal_date BETWEEN ? AND ?
            ORDER BY g.meal_date DESC, g.id DESC LIMIT 80
        ");
        if ($gStmt) {
            $gStmt->bind_param('ss', $fromDate, $toDate);
            $gStmt->execute();
            $rs = $gStmt->get_result();
            while ($r = $rs->fetch_assoc()) {
                $guestMeals[] = $r;
            }
            $gStmt->close();
        }

        $scopedEmployees = [];
        foreach ($employees as $e) {
            $eid = (int) $e['id'];
            $homeBid = (int) ($e['office_branch_id'] ?? 0);
            if ($selectedBranchId === 0 || $homeBid === $selectedBranchId || !empty($visitingInBranch[$selectedBranchId][$eid])) {
                $e['is_visiting_branch'] = ($selectedBranchId > 0 && $homeBid !== $selectedBranchId);
                $scopedEmployees[] = $e;
            }
        }

        return [
            'project'          => $project,
            'dates'            => $dates,
            'today'            => $today,
            'employees'        => $scopedEmployees,
            'all_employees'    => $employees,
            'records_map'      => $recordsMap,
            'record_branch_map'=> $recordBranchMap,
            'consumed_totals'  => $consumedTotals,
            'opt_outs_map'     => $optOutsMap,
            'att_present_map'  => $attPresentMap,
            'branches'         => $branches,
            'branch_stats'     => $branchStats,
            'all_stats'        => $allStats,
            'summary'          => $scopedStats,
            'guest_meals'      => $guestMeals,
            'projects'         => $this->fetchRecentProjects(),
        ];
    }

    /**
     * Switch / Transfer an employee's daily meal office branch (reuses V1 MealRecord model for 100% shared compatibility!).
     */
    public function switchMealBranch(
        int $empId,
        string $dateStr,
        int $targetBranchId,
        ?int $isConsumed,
        ?int $projectId,
        array $auditMeta
    ): array {
        require_once __DIR__ . '/../models/MealProject.php';
        if (!class_exists('Model')) {
            require_once __DIR__ . '/../core/Model.php';
        }
        require_once __DIR__ . '/../models/MealRecord.php';
        $projModel = new \MealProject($this->db);
        $recModel  = new \MealRecord($this->db);
        if (!$projectId || $projectId <= 0) {
            $p = $projModel->getOrCreateCycleForDate($dateStr);
            $projectId = (int) ($p['id'] ?? 0) ?: null;
        }
        return $recModel->switchDailyMealBranch($empId, $dateStr, $targetBranchId, $isConsumed, $projectId, $auditMeta);
    }

    /**
     * Office-wise Active Meal Report for a specific date (Home + Visiting employees + Guest Meals = Total Orders per branch).
     */
    public function getActiveMealReport(int $projectId, string $dateStr): array
    {
        $branchesMap = [];
        $bRes = $this->db->query("SELECT id, name FROM office_branches ORDER BY id ASC");
        if ($bRes) {
            while ($b = $bRes->fetch_assoc()) {
                $bid = (int) $b['id'];
                $branchesMap[$bid] = [
                    'branch_id'           => $bid,
                    'branch_name'         => $b['name'],
                    'employee_meal_count' => 0,
                    'visiting_count'      => 0,
                    'guest_meal_count'    => 0,
                    'total_meals'         => 0,
                    'employees'           => [],
                    'guests'              => [],
                ];
            }
        }

        // Consumed employee meals grouped by mr.office_branch_id (Visited office first!)
        $sql = "
            SELECT e.id, e.employee_id, e.full_name,
                   COALESCE(NULLIF(mr.office_branch_id, 0), NULLIF(e.office_branch_id, 0), 1) AS branch_id,
                   COALESCE(NULLIF(e.office_branch_id, 0), 1) AS home_branch_id,
                   COALESCE(hb.name, 'Main Office') AS home_branch_name,
                   COALESCE(d.name, '-') AS dept_name,
                   COALESCE(dg.name, '-') AS desig_name,
                   mr.is_branch_overridden, mr.remarks
            FROM meal_records mr
            INNER JOIN employees e ON e.id = mr.employee_id
            LEFT JOIN office_branches hb ON hb.id = e.office_branch_id
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            WHERE mr.meal_date = ?
              AND mr.is_consumed = 1
              AND e.deleted_at IS NULL
            ORDER BY (COALESCE(NULLIF(mr.office_branch_id, 0), NULLIF(e.office_branch_id, 0), 1) <> COALESCE(NULLIF(e.office_branch_id, 0), 1)) ASC,
                     e.full_name ASC
        ";
        $stmt = $this->db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('s', $dateStr);
            $stmt->execute();
            $rs = $stmt->get_result();
            while ($row = $rs->fetch_assoc()) {
                $bid  = (int) $row['branch_id'];
                $hbid = (int) $row['home_branch_id'];
                $isVis = ($hbid > 0 && $hbid !== $bid);
                if (!isset($branchesMap[$bid])) {
                    $branchesMap[$bid] = [
                        'branch_id' => $bid, 'branch_name' => 'Office #' . $bid,
                        'employee_meal_count' => 0, 'visiting_count' => 0, 'guest_meal_count' => 0, 'total_meals' => 0,
                        'employees' => [], 'guests' => [],
                    ];
                }
                $branchesMap[$bid]['employees'][] = [
                    'id'               => (int) $row['id'],
                    'emp_code'         => $row['employee_id'] ?: ('#' . $row['id']),
                    'full_name'        => $row['full_name'],
                    'dept_name'        => $row['dept_name'],
                    'desig_name'       => $row['desig_name'],
                    'is_visiting'      => $isVis,
                    'home_branch_name' => $row['home_branch_name'],
                ];
                $branchesMap[$bid]['employee_meal_count']++;
                if ($isVis) {
                    $branchesMap[$bid]['visiting_count']++;
                }
            }
            $stmt->close();
        }

        // Guest meals per branch on selected date
        $gStmt = $this->db->prepare("SELECT office_branch_id, guest_count, remarks FROM meal_guest_records WHERE meal_date = ?");
        if ($gStmt) {
            $gStmt->bind_param('s', $dateStr);
            $gStmt->execute();
            $rs = $gStmt->get_result();
            while ($g = $rs->fetch_assoc()) {
                $bid = (int) ($g['office_branch_id'] ?? 1) ?: 1;
                $cnt = max(0, (int) ($g['guest_count'] ?? 0));
                if ($cnt <= 0) continue;
                if (!isset($branchesMap[$bid])) {
                    $branchesMap[$bid] = [
                        'branch_id' => $bid, 'branch_name' => 'Office #' . $bid,
                        'employee_meal_count' => 0, 'visiting_count' => 0, 'guest_meal_count' => 0, 'total_meals' => 0,
                        'employees' => [], 'guests' => [],
                    ];
                }
                $branchesMap[$bid]['guest_meal_count'] += $cnt;
                $branchesMap[$bid]['guests'][] = ['count' => $cnt, 'remarks' => $g['remarks'] ?: 'Guest Lunch'];
            }
            $gStmt->close();
        }

        $grandEmp = 0; $grandVis = 0; $grandGuest = 0;
        $list = [];
        foreach ($branchesMap as $b) {
            $b['total_meals'] = $b['employee_meal_count'] + $b['guest_meal_count'];
            $grandEmp   += $b['employee_meal_count'];
            $grandVis   += $b['visiting_count'];
            $grandGuest += $b['guest_meal_count'];
            $list[] = $b;
        }

        return [
            'date'          => $dateStr,
            'grand_emp'     => $grandEmp,
            'grand_visiting'=> $grandVis,
            'grand_guest'   => $grandGuest,
            'grand_total'   => $grandEmp + $grandGuest,
            'branches'      => $list,
        ];
    }

    /**
     * Fetch Branch Switch / Transfer Audit Logs from shared meal_branch_switch_logs table.
     */
    public function getBranchSwitchLogs(int $projectId, ?string $dateStr = null, int $limit = 150): array
    {
        if (!class_exists('Model')) {
            require_once __DIR__ . '/../core/Model.php';
        }
        require_once __DIR__ . '/../models/MealRecord.php';
        $recModel = new \MealRecord($this->db);
        if ($projectId > 0) {
            return $recModel->getBranchSwitchLogs($projectId, $dateStr, $limit);
        }
        return [];
    }

    private function fetchRecentProjects(): array
    {
        $rows = [];
        $res = $this->db->query("SELECT * FROM meal_projects ORDER BY id DESC LIMIT 12");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return $rows;
    }
}
