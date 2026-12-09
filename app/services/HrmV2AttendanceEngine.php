<?php

/**
 * TPHL-ERP — HRM V2 100% In-House Attendance Engine (Zero Tipsoi API Dependency)
 *
 * Computes and upserts daily attendance rows into `attendances` purely from local data:
 *  - `hrm_attendance_punch_logs` (Web GPS Punch, In-House Biometric Hardware Push, HR Manual Entry)
 *  - `shifts` (start_time, end_time, grace_minutes, default_weekly_off)
 *  - `emp_weekly_day_off` (per-employee 7-day weekly off override)
 *  - `holidays` (company / department / employee government holidays)
 *  - `employee_leaves` (approved full/half-day leaves)
 *  - `emp_late_approvals` (approved late excuses)
 */
class HrmV2AttendanceEngine
{
    /** @var mysqli */
    private $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    /**
     * Recalculate and upsert a single employee's attendance record for a given YYYY-MM-DD date.
     */
    public function recalculateForEmployeeDate(int $empId, string $date): bool
    {
        if ($empId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $empStmt = $this->db->prepare("
            SELECT e.id, e.full_name, e.employee_id AS emp_code, e.smart_employee_code, e.department_id,
                   e.joining_date, e.workplace,
                   COALESCE(d.name, 'Unassigned') AS dept_name,
                   COALESCE(dg.name, '') AS desig_name,
                   COALESCE(b.name, e.office_branch, '') AS branch_name,
                   COALESCE(s.name, 'Regular') AS shift_name,
                   COALESCE(s.start_time, '09:30:00') AS shift_start,
                   COALESCE(s.end_time, '18:30:00') AS shift_end,
                   COALESCE(s.grace_minutes, 10) AS grace_minutes,
                   COALESCE(s.default_weekly_off, 'Friday') AS shift_weekly_off
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            LEFT JOIN office_branches b ON b.id = e.office_branch_id
            LEFT JOIN shifts s ON s.id = e.shift_id
            WHERE e.id = ? LIMIT 1
        ");
        if (!$empStmt) return false;
        $empStmt->bind_param('i', $empId);
        $empStmt->execute();
        $emp = $empStmt->get_result()->fetch_assoc();
        $empStmt->close();
        if (!$emp) return false;

        $deptId = (int) ($emp['department_id'] ?? 0);
        $dayName = date('l', strtotime($date)); // Saturday .. Friday

        // 1. Check Holiday
        $isHoliday = 0;
        $hStmt = $this->db->prepare("
            SELECT id FROM holidays
            WHERE ? BETWEEN start_date AND end_date
              AND (applies_to = 'All' OR applies_to IS NULL OR (applies_to = 'Department' AND department_id = ?) OR (applies_to = 'Employee' AND employee_id = ?))
            LIMIT 1
        ");
        if ($hStmt) {
            $hStmt->bind_param('sii', $date, $deptId, $empId);
            $hStmt->execute();
            $isHoliday = $hStmt->get_result()->num_rows > 0 ? 1 : 0;
            $hStmt->close();
        }

        // 2. Check Weekly Off (Employee override > Shift default > Friday)
        $weeklyOffDay = $emp['shift_weekly_off'] ?: 'Friday';
        $wStmt = $this->db->prepare("SELECT day_off_name FROM emp_weekly_day_off WHERE employee_id = ? ORDER BY id DESC LIMIT 1");
        if ($wStmt) {
            $wStmt->bind_param('i', $empId);
            $wStmt->execute();
            $wRow = $wStmt->get_result()->fetch_assoc();
            $wStmt->close();
            if (!empty($wRow['day_off_name'])) {
                $weeklyOffDay = $wRow['day_off_name'];
            }
        }
        $isOffday = (strcasecmp($dayName, trim($weeklyOffDay)) === 0) ? 1 : 0;

        // 3. Check Approved Leave
        $isLeave = 0;
        $isHalfDay = 0;
        $lStmt = $this->db->prepare("
            SELECT day_type FROM employee_leaves
            WHERE employee_id = ? AND cancelled_at IS NULL
              AND LOWER(COALESCE(approval_status, '')) = 'approved'
              AND ? BETWEEN start_date AND end_date
            LIMIT 1
        ");
        if ($lStmt) {
            $lStmt->bind_param('is', $empId, $date);
            $lStmt->execute();
            $lRow = $lStmt->get_result()->fetch_assoc();
            $lStmt->close();
            if ($lRow) {
                $isLeave = 1;
                if (strtolower((string) ($lRow['day_type'] ?? 'full')) === 'half') {
                    $isHalfDay = 1;
                }
            }
        }

        // 4. Fetch In-House Punches for this employee + date
        $pStmt = $this->db->prepare("
            SELECT MIN(punch_time) AS first_in, MAX(punch_time) AS last_out, COUNT(*) AS cnt
            FROM hrm_attendance_punch_logs
            WHERE employee_id = ? AND punch_date = ?
        ");
        $firstIn = null;
        $lastOut = null;
        $punchCount = 0;
        if ($pStmt) {
            $pStmt->bind_param('is', $empId, $date);
            $pStmt->execute();
            $pRow = $pStmt->get_result()->fetch_assoc();
            $pStmt->close();
            $punchCount = (int) ($pRow['cnt'] ?? 0);
            if ($punchCount > 0) {
                $firstIn = $pRow['first_in'];
                $lastOut = $punchCount > 1 ? $pRow['last_out'] : null;
            }
        }

        // 5. Check Approved Late Excuse
        $lateApproved = false;
        $laStmt = $this->db->prepare("
            SELECT id FROM emp_late_approvals
            WHERE employee_id = ? AND attendance_date = ? AND cancelled_at IS NULL
              AND LOWER(COALESCE(approval_status, '')) = 'approved'
            LIMIT 1
        ");
        if ($laStmt) {
            $laStmt->bind_param('is', $empId, $date);
            $laStmt->execute();
            $lateApproved = $laStmt->get_result()->num_rows > 0;
            $laStmt->close();
        }

        // Compute final flags & formatted times
        $firstLoggedTime = $firstIn ? date('h:i A', strtotime($firstIn)) : '-';
        $lastLoggedTime  = $lastOut ? date('h:i A', strtotime($lastOut)) : '-';
        $totalHour       = '-';
        $lateBy          = '';
        $isPresent       = 0;
        $isAbsent        = 0;
        $isLate          = 0;
        $lateApprovalSt  = $lateApproved ? 'Approved' : null;

        if ($punchCount > 0) {
            $isPresent = 1;
            $isAbsent  = 0;
            if ($firstIn && $lastOut) {
                $diffSec = max(0, strtotime($lastOut) - strtotime($firstIn));
                $hrs = (int) floor($diffSec / 3600);
                $mins = (int) floor(($diffSec % 3600) / 60);
                $totalHour = "{$hrs}h {$mins}m";
            }

            // Late calculation vs shift_start + grace_minutes
            $shiftStartTs = strtotime($date . ' ' . $emp['shift_start']);
            $graceSec     = max(0, (int) $emp['grace_minutes']) * 60;
            $inTs         = strtotime($firstIn);
            if ($shiftStartTs && $inTs > ($shiftStartTs + $graceSec)) {
                $lateSec = $inTs - $shiftStartTs;
                $lH = str_pad((string) floor($lateSec / 3600), 2, '0', STR_PAD_LEFT);
                $lM = str_pad((string) floor(($lateSec % 3600) / 60), 2, '0', STR_PAD_LEFT);
                $lateBy = "{$lH}:{$lM}";
                $isLate = $lateApproved ? 0 : 1;
            }
        } else {
            // Preservation Guard: if an existing attendance row already has a real punch time or V1 status flags
            // (e.g. synced during transition), NEVER overwrite Present/Leave/Holiday/Off Day with Absent.
            $exStmt = $this->db->prepare("
                SELECT id, first_logged_time, last_logged_time, total_hour,
                       is_present, is_late, late_by, late_approval_status,
                       is_leave, is_half_day, is_offday, is_holiday
                FROM attendances
                WHERE employee_id = ? AND attendance_date = ?
                LIMIT 1
            ");
            $exAtt = null;
            if ($exStmt) {
                $exStmt->bind_param('is', $empId, $date);
                $exStmt->execute();
                $exAtt = $exStmt->get_result()->fetch_assoc();
                $exStmt->close();
            }
            $exIn = trim((string) ($exAtt['first_logged_time'] ?? ''));
            if ($exAtt) {
                $isLeave   = max($isLeave, (int) ($exAtt['is_leave'] ?? 0));
                $isHalfDay = max($isHalfDay, (int) ($exAtt['is_half_day'] ?? 0));
                $isOffday  = max($isOffday, (int) ($exAtt['is_offday'] ?? 0));
                $isHoliday = max($isHoliday, (int) ($exAtt['is_holiday'] ?? 0));
                if (!$lateApproved && strtolower((string) ($exAtt['late_approval_status'] ?? '')) === 'approved') {
                    $lateApproved   = true;
                    $lateApprovalSt = 'Approved';
                }
            }
            if ($exAtt && $exIn !== '' && $exIn !== '-' && $exIn !== '--') {
                $firstLoggedTime = $exIn;
                $lastLoggedTime  = $exAtt['last_logged_time'] ?: '-';
                $totalHour       = $exAtt['total_hour'] ?: '-';
                $lateBy          = (string) ($exAtt['late_by'] ?? '');
                $isPresent       = 1;
                $isAbsent        = 0;
                $isLate          = $lateApproved ? 0 : (int) ($exAtt['is_late'] ?? 0);
            } elseif ($isHoliday === 0 && $isOffday === 0 && $isLeave === 0) {
                $isAbsent = 1;
            }
        }

        return $this->upsertAttendanceRow([
            'employee_id'          => $empId,
            'office_id'            => (string) ($emp['emp_code'] ?: ($emp['smart_employee_code'] ?: ('EMP-' . $empId))),
            'tipsoi_emp_id'        => (string) ($emp['smart_employee_code'] ?: ($emp['emp_code'] ?: ('EMP-' . $empId))),
            'employee_name'        => $emp['full_name'],
            'department_name'      => $emp['dept_name'],
            'designation_name'     => $emp['desig_name'],
            'workplace_name'       => $emp['branch_name'] ?: ($emp['workplace'] ?: 'Head Office'),
            'shift_start_time'     => $emp['shift_start'],
            'shift_end_time'       => $emp['shift_end'],
            'shift_group_name'     => $emp['shift_name'],
            'date_of_join'         => $emp['joining_date'],
            'attendance_date'      => $date,
            'day_timestamp'        => strtotime($date),
            'date_label'           => date('d M, Y', strtotime($date)),
            'first_logged_time'    => $firstLoggedTime,
            'last_logged_time'     => $lastLoggedTime,
            'total_hour'           => $totalHour,
            'is_present'           => $isPresent,
            'is_absent'            => $isAbsent,
            'is_late'              => $isLate,
            'late_by'              => $lateBy,
            'late_approval_status' => $lateApprovalSt,
            'is_leave'             => $isLeave,
            'is_half_day'          => $isHalfDay,
            'is_offday'            => $isOffday,
            'is_holiday'           => $isHoliday,
        ]);
    }

    /**
     * Direct HR Manual Status/Time Override for an employee on a specific date.
     */
    public function recordManualAttendance(int $empId, string $date, string $status, ?string $inTime, ?string $outTime, string $remarks = ''): bool
    {
        if ($empId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        // If Check-In or Check-Out times were supplied, log them in hrm_attendance_punch_logs
        if (!empty($inTime)) {
            $dtIn = $date . ' ' . (strlen($inTime) === 5 ? $inTime . ':00' : $inTime);
            $stmt = $this->db->prepare("INSERT INTO hrm_attendance_punch_logs (employee_id, punch_time, punch_date, punch_type, source, location_label, remarks) VALUES (?,?,?,'CHECK_IN','HR_MANUAL','HR Manual Entry',?)");
            if ($stmt) {
                $stmt->bind_param('isss', $empId, $dtIn, $date, $remarks);
                $stmt->execute();
                $stmt->close();
            }
        }
        if (!empty($outTime)) {
            $dtOut = $date . ' ' . (strlen($outTime) === 5 ? $outTime . ':00' : $outTime);
            $stmt = $this->db->prepare("INSERT INTO hrm_attendance_punch_logs (employee_id, punch_time, punch_date, punch_type, source, location_label, remarks) VALUES (?,?,?,'CHECK_OUT','HR_MANUAL','HR Manual Entry',?)");
            if ($stmt) {
                $stmt->bind_param('isss', $empId, $dtOut, $date, $remarks);
                $stmt->execute();
                $stmt->close();
            }
        }

        // First compute standard row
        $this->recalculateForEmployeeDate($empId, $date);

        // Apply explicit HR status override if requested
        $low = strtolower(trim($status));
        if ($low !== 'auto') {
            $p = ($low === 'present' || $low === 'late') ? 1 : 0;
            $l = ($low === 'late') ? 1 : 0;
            $a = ($low === 'absent') ? 1 : 0;
            $lv = ($low === 'leave') ? 1 : 0;
            $off = ($low === 'off day') ? 1 : 0;
            $hol = ($low === 'holiday') ? 1 : 0;

            $uStmt = $this->db->prepare("UPDATE attendances SET is_present=?, is_late=?, is_absent=?, is_leave=?, is_offday=?, is_holiday=?, synced_at=NOW() WHERE employee_id=? AND attendance_date=?");
            if ($uStmt) {
                $uStmt->bind_param('iiiiiiis', $p, $l, $a, $lv, $off, $hol, $empId, $date);
                $uStmt->execute();
                $uStmt->close();
            }
        }
        return true;
    }

    /**
     * Process complete daily attendance roster for all active employees across a date range (max 31 days per run).
     */
    public function processDateRange(string $fromDate, string $toDate): array
    {
        $start = strtotime($fromDate);
        $end   = strtotime($toDate);
        if (!$start || !$end) {
            return ['days' => 0, 'records' => 0];
        }
        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }
        // Cap at 31 days per click to stay fast
        if (($end - $start) > (30 * 86400)) {
            $end = $start + (30 * 86400);
        }

        $res = $this->db->query("
            SELECT id FROM employees
            WHERE deleted_at IS NULL
              AND LOWER(COALESCE(employee_status, 'active')) IN ('active', 'probation', 'confirmed', '1', '')
        ");
        $empIds = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $empIds[] = (int) $r['id'];
            }
        }

        $days = 0;
        $records = 0;
        for ($ts = $start; $ts <= $end; $ts += 86400) {
            $dStr = date('Y-m-d', $ts);
            $days++;
            foreach ($empIds as $eid) {
                if ($this->recalculateForEmployeeDate($eid, $dStr)) {
                    $records++;
                }
            }
        }
        return ['days' => $days, 'employees' => count($empIds), 'records' => $records];
    }

    private function upsertAttendanceRow(array $d): bool
    {
        $chk = $this->db->prepare("SELECT id FROM attendances WHERE employee_id = ? AND attendance_date = ? LIMIT 1");
        if (!$chk) return false;
        $chk->bind_param('is', $d['employee_id'], $d['attendance_date']);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        $chk->close();

        if ($row) {
            $aid = (int) $row['id'];
            $upd = $this->db->prepare("
                UPDATE attendances SET
                    tipsoi_emp_id=?, employee_name=?, department_name=?, designation_name=?, workplace_name=?,
                    shift_start_time=?, shift_end_time=?, shift_group_name=?,
                    first_logged_time=?, last_logged_time=?, total_hour=?,
                    is_present=?, is_absent=?, is_late=?, late_by=?, late_approval_status=?,
                    is_leave=?, is_half_day=?, is_offday=?, is_holiday=?, synced_at=NOW()
                WHERE id=?
            ");
            if (!$upd) return false;
            $upd->bind_param(
                'sssssssssssiiissiiiii',
                $d['tipsoi_emp_id'], $d['employee_name'], $d['department_name'], $d['designation_name'], $d['workplace_name'],
                $d['shift_start_time'], $d['shift_end_time'], $d['shift_group_name'],
                $d['first_logged_time'], $d['last_logged_time'], $d['total_hour'],
                $d['is_present'], $d['is_absent'], $d['is_late'], $d['late_by'], $d['late_approval_status'],
                $d['is_leave'], $d['is_half_day'], $d['is_offday'], $d['is_holiday'], $aid
            );
            $ok = $upd->execute();
            $upd->close();
            if ($ok && (!empty($d['is_present']) || !empty($d['is_late']))) {
                require_once __DIR__ . '/HrmV2MealService.php';
                (new \HrmV2\HrmV2MealService($this->db))->autoRecordMealOnPunch((int) $d['employee_id'], (string) $d['attendance_date']);
            }
            return $ok;
        }

        $ins = $this->db->prepare("
            INSERT INTO attendances (
                employee_id, office_id, tipsoi_emp_id, employee_name, department_name, designation_name, workplace_name,
                shift_start_time, shift_end_time, shift_group_name, date_of_join,
                attendance_date, day_timestamp, date_label,
                first_logged_time, last_logged_time, total_hour,
                is_present, is_absent, is_late, is_early, late_by, late_approval_status,
                is_leave, is_half_day, is_offday, is_holiday, synced_at
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,?,?,?,?,?,?,NOW())
        ");
        if (!$ins) return false;
        $ins->bind_param(
            'isssssssssssissssiiissiiii',
            $d['employee_id'], $d['office_id'], $d['tipsoi_emp_id'], $d['employee_name'], $d['department_name'], $d['designation_name'], $d['workplace_name'],
            $d['shift_start_time'], $d['shift_end_time'], $d['shift_group_name'], $d['date_of_join'],
            $d['attendance_date'], $d['day_timestamp'], $d['date_label'],
            $d['first_logged_time'], $d['last_logged_time'], $d['total_hour'],
            $d['is_present'], $d['is_absent'], $d['is_late'], $d['late_by'], $d['late_approval_status'],
            $d['is_leave'], $d['is_half_day'], $d['is_offday'], $d['is_holiday']
        );
        $ok = $ins->execute();
        $ins->close();
        if ($ok && (!empty($d['is_present']) || !empty($d['is_late']))) {
            require_once __DIR__ . '/HrmV2MealService.php';
            (new \HrmV2\HrmV2MealService($this->db))->autoRecordMealOnPunch((int) $d['employee_id'], (string) $d['attendance_date']);
        }
        return $ok;
    }
}
