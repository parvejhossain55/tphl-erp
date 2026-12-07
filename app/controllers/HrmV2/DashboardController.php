<?php

namespace HrmV2;

class DashboardController extends BaseHrmV2Controller
{
    /**
     * Build common V1-style calendar, holiday, birthday, and employee headcount payload
     * shared by HR Head, HR Executive, and HR Intern dashboards.
     */
    private function buildCommonV1DashboardData(): array
    {
        $defaultDate = date('Y-m-d');
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $defaultDate);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $defaultDate);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $totalEmployees = (int) (($this->fetchOne("SELECT COUNT(*) c FROM employees WHERE deleted_at IS NULL")['c']) ?? 0);

        $birthdays = $this->fetchAll("
            SELECT e.full_name, COALESCE(d.name, 'General') AS dept_name
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            WHERE e.deleted_at IS NULL
              AND e.dob IS NOT NULL AND e.dob != '0000-00-00'
              AND MONTH(e.dob) = MONTH(CURDATE()) AND DAY(e.dob) = DAY(CURDATE())
        ");

        $month = isset($_GET['month']) ? max(1, min(12, (int) $_GET['month'])) : (int) date('n', strtotime($toDate));
        $year  = isset($_GET['year']) ? max(2020, min(2099, (int) $_GET['year'])) : (int) date('Y', strtotime($toDate));

        $startOfMonth = sprintf('%04d-%02d-01', $year, $month);
        $endOfMonth   = date('Y-m-t', strtotime($startOfMonth));

        $allYearHolidays = $this->fetchAll("
            SELECT * FROM holidays
            WHERE YEAR(start_date) = ? OR YEAR(end_date) = ?
            ORDER BY start_date ASC
        ", 'ii', [$year, $year]);
        if (empty($allYearHolidays)) {
            $allYearHolidays = $this->fetchAll("SELECT * FROM holidays ORDER BY start_date ASC LIMIT 30");
        }

        $monthHolidaysRes = $this->fetchAll("
            SELECT * FROM holidays
            WHERE start_date <= ? AND end_date >= ?
            ORDER BY start_date ASC
        ", 'ss', [$endOfMonth, $startOfMonth]);

        $holidaysByDay = [];
        foreach ($monthHolidaysRes as $h) {
            $s = strtotime($h['start_date']);
            $e = strtotime($h['end_date']);
            for ($d = $s; $d <= $e; $d += 86400) {
                if ((int) date('n', $d) === $month && (int) date('Y', $d) === $year) {
                    $holidaysByDay[(int) date('j', $d)][] = $h['title'];
                }
            }
        }

        return [
            'fromDate'        => $fromDate,
            'toDate'          => $toDate,
            'defaultDate'     => $defaultDate,
            'totalEmployees'  => $totalEmployees,
            'birthdays'       => $birthdays,
            'calMonth'        => $month,
            'calYear'         => $year,
            'monthName'       => date('F', strtotime($startOfMonth)),
            'daysInMonth'     => (int) date('t', strtotime($startOfMonth)),
            'firstDayOfWeek'  => (int) date('w', strtotime($startOfMonth)),
            'today'           => date('Y-m-d'),
            'holidaysByDay'   => $holidaysByDay,
            'allYearHolidays' => $allYearHolidays,
            'holidayCount'    => count($allYearHolidays),
        ];
    }

    /**
     * JSON API feeding the V1-style 6 KPI cards, Department Wise Donut Carousel, and Attendance Table
     * Supports BOTH single-day AND custom From Date -> To Date range!
     */
    public function attendanceDataApi(): void
    {
        $this->requirePerm(['HRM V2: HR Dashboard', 'HRM V2: HR Intern Dashboard']);

        $fallback  = date('Y-m-d');
        $fromDate  = $this->sanitizeDate($_GET['from_date'] ?? ($_GET['date'] ?? null), $fallback);
        $toDate    = $this->sanitizeDate($_GET['to_date'] ?? ($_GET['date'] ?? null), $fromDate);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $rawRows = $this->fetchAll("
            SELECT a.id, a.attendance_date, a.employee_id, a.tipsoi_emp_id,
                   COALESCE(e.full_name, a.employee_name, 'Employee') AS emp_name,
                   COALESCE(e.employee_id, a.tipsoi_emp_id, CAST(a.employee_id AS CHAR)) AS emp_code,
                   COALESCE(dg.name, a.designation_name, '') AS designation,
                   COALESCE(d.name, a.department_name, 'Unassigned') AS department,
                   COALESCE(a.shift_group_name, s.name, 'Regular') AS shift_name,
                   COALESCE(a.shift_start_time, s.start_time, '09:30:00') AS shift_start,
                   COALESCE(a.shift_end_time, s.end_time, '18:30:00') AS shift_end,
                   e.photo,
                   a.first_logged_time, a.last_logged_time, a.late_by, a.total_hour,
                   a.is_present, a.is_late, a.is_absent, a.is_leave, a.is_offday, a.is_holiday
            FROM attendances a
            LEFT JOIN employees e ON e.id = a.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            LEFT JOIN shifts s ON s.id = e.shift_id
            WHERE a.attendance_date BETWEEN ? AND ?
            ORDER BY a.attendance_date DESC, emp_name ASC
            LIMIT 1500
        ", 'ss', [$fromDate, $toDate]);

        $presentCount = 0;
        $absentCount  = 0;
        $lateCount    = 0;
        $leaveCount   = 0;
        $uniqueEmps   = [];
        $rows         = [];
        $baseUrl      = $GLOBALS['base_url'] ?? '/TPHL-ERP';

        foreach ($rawRows as $r) {
            $status = 'Absent';
            if (!empty($r['is_holiday'])) {
                $status = 'Govt. Holiday';
            } elseif (!empty($r['is_offday'])) {
                $status = 'Off Day';
            } elseif (!empty($r['is_leave'])) {
                $status = 'Leave';
                $leaveCount++;
            } elseif (!empty($r['is_late'])) {
                $status = 'Late';
                $lateCount++;
                $presentCount++;
            } elseif (!empty($r['is_present'])) {
                $status = 'Present';
                $presentCount++;
            } else {
                $status = 'Absent';
                $absentCount++;
            }

            $uniqueEmps[$r['emp_code'] ?: $r['emp_name']] = true;

            $photoUrl = '';
            if (!empty($r['photo'])) {
                $photoUrl = $baseUrl . '/public/uploads/employees/' . $r['photo'];
            }

            $shiftWindow = '';
            if (!empty($r['shift_start']) && !empty($r['shift_end'])) {
                $st = strtotime($r['shift_start']);
                $et = strtotime($r['shift_end']);
                if ($st && $et) {
                    $shiftWindow = date('h:i A', $st) . ' - ' . date('h:i A', $et);
                }
            }

            $entryFmt = !empty($r['first_logged_time']) && $r['first_logged_time'] !== '-'
                ? (strtotime($r['first_logged_time']) ? date('h:i A', strtotime($r['first_logged_time'])) : $r['first_logged_time'])
                : '-';
            $exitFmt = !empty($r['last_logged_time']) && $r['last_logged_time'] !== '-'
                ? (strtotime($r['last_logged_time']) ? date('h:i A', strtotime($r['last_logged_time'])) : $r['last_logged_time'])
                : '-';

            $rows[] = [
                'date'        => $r['attendance_date'],
                'id'          => $r['emp_code'] ?: (string) $r['employee_id'],
                'name'        => $r['emp_name'],
                'designation' => $r['designation'],
                'department'  => $r['department'],
                'shift_name'  => $r['shift_name'],
                'shift_time'  => $shiftWindow,
                'status'      => $status,
                'entry'       => $entryFmt,
                'exit'        => $exitFmt,
                'late'        => !empty($r['late_by']) ? $r['late_by'] : '-',
                'hours'       => !empty($r['total_hour']) ? $r['total_hour'] : '-',
                'photo'       => $photoUrl,
            ];
        }

        $this->json([
            'success'       => true,
            'fromDate'      => $fromDate,
            'toDate'        => $toDate,
            'syncedCount'   => count($uniqueEmps),
            'totalRows'     => count($rows),
            'presentCount'  => $presentCount,
            'absentCount'   => $absentCount,
            'lateCount'     => $lateCount,
            'leaveCount'    => $leaveCount,
            'rows'          => $rows,
        ]);
    }

    /**
     * HR Head / HR Executive / Management Command Dashboard (exact V1 hrm-dashboard aesthetic + From->To range)
     */
    public function index(): void
    {
        $this->requirePerm('HRM V2: HR Dashboard');
        $common = $this->buildCommonV1DashboardData();

        $roleName = trim((string) ($this->currentUser['role_name'] ?? 'Human Resources'));
        $isHrExec = (strtolower($roleName) === 'hr executive' || (int) $this->currentUser['role_id'] === 41);

        $pendingLeaves = (int) (($this->fetchOne("SELECT COUNT(*) c FROM employee_leaves WHERE LOWER(COALESCE(approval_status,'pending')) = 'pending' AND cancelled_at IS NULL")['c']) ?? 0);
        $pendingLates  = (int) (($this->fetchOne("SELECT COUNT(*) c FROM emp_late_approvals WHERE LOWER(COALESCE(approval_status,'pending')) = 'pending' AND cancelled_at IS NULL")['c']) ?? 0);
        $pendingManual = (int) (($this->fetchOne("SELECT COUNT(*) c FROM hrm_manual_attendance_requests WHERE final_status = 'Pending'")['c']) ?? 0);
        $openTickets   = (int) (($this->fetchOne("SELECT COUNT(*) c FROM hrm_helpdesk_tickets WHERE status IN ('Open','In Progress')")['c']) ?? 0);

        $this->renderV2('dashboard/index', array_merge($common, [
            'page_title'     => $isHrExec ? 'HRM V2 - HR Executive Dashboard' : 'HRM V2 - HR Dashboard',
            'dashHeading'    => $isHrExec ? 'HR Executive Dashboard' : 'HR Dashboard',
            'dashSubHeading' => $roleName . ' • HRM V2 Live Command Center',
            'isInternMode'   => false,
            'pendingLeaves'  => $pendingLeaves,
            'pendingLates'   => $pendingLates,
            'pendingManual'  => $pendingManual,
            'openTickets'    => $openTickets,
        ]));
    }

    /**
     * Dedicated HR Intern Dashboard — exact same V1 hrm-dashboard aesthetic + ATS/Joinings queue, ZERO salary/payroll data
     */
    public function internDashboard(): void
    {
        $this->requirePerm(['HRM V2: HR Intern Dashboard', 'HRM V2: HR Dashboard']);
        $common = $this->buildCommonV1DashboardData();

        $upcomingJoinings = $this->fetchAll("
            SELECT j.id, j.full_name, j.phone, j.expected_joining_date, j.employment_type, j.status,
                   COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name
            FROM hrm_upcoming_joinings j
            LEFT JOIN departments d ON d.id = j.department_id
            LEFT JOIN designations dg ON dg.id = j.designation_id
            ORDER BY j.expected_joining_date ASC
            LIMIT 15
        ");

        $recentCandidates = $this->fetchAll("
            SELECT id, name, phone, position, department, source, stage, interview_date, invitation_status
            FROM ats_candidates
            WHERE deleted_at IS NULL
            ORDER BY id DESC
            LIMIT 15
        ");

        $this->renderV2('dashboard/intern', array_merge($common, [
            'page_title'       => 'HRM V2 - HR Intern Dashboard',
            'dashHeading'      => 'HR Intern Dashboard',
            'dashSubHeading'   => 'Human Resources Intern • Non-Salary Recruitment & Attendance Support',
            'isInternMode'     => true,
            'upcomingJoinings' => $upcomingJoinings,
            'recentCandidates' => $recentCandidates,
        ]));
    }

    /**
     * Employee Dashboard inside HRM V2 — matches V1 emp-dashboard.php design + custom From->To range + Self-Service links
     */
    public function employeeDashboard(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        $uid   = (int) $this->currentUser['user_id'];
        $emp   = $this->currentUser['employee'] ?? ['full_name' => $this->currentUser['full_name']];

        $today = date('Y-m-d');
        require_once __DIR__ . '/../../services/HrmV2MealService.php';
        $mealCycle = (new HrmV2MealService($this->db))->getCurrentCycle();
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $mealCycle['start_date']);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $today);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $stats = ['present_days' => 0, 'late_days' => 0, 'absent_days' => 0, 'leave_days' => 0, 'total_days' => 0];
        $recentAtt = [];
        $leaveBalances = [];
        $totalUsed = 0;
        $totalAllowed = 0;
        $myRequests = [];
        $myTasks = [];
        $taskStats = ['total' => 0, 'done' => 0, 'prog' => 0, 'pend' => 0];

        $empCodeStr = trim((string) ($emp['employee_id'] ?? ''));
        if ($empId > 0) {
            $stats = $this->fetchOne("
                SELECT COUNT(*) AS total_days,
                       COALESCE(SUM(CASE WHEN is_present = 1 THEN 1 ELSE 0 END), 0) AS present_days,
                       COALESCE(SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END), 0) AS late_days,
                       COALESCE(SUM(CASE WHEN is_absent = 1 THEN 1 ELSE 0 END), 0) AS absent_days,
                       COALESCE(SUM(CASE WHEN is_leave = 1 THEN 1 ELSE 0 END), 0) AS leave_days
                FROM attendances
                WHERE (employee_id = ? OR (? != '' AND office_id = ?)) AND attendance_date BETWEEN ? AND ?
            ", 'issss', [$empId, $empCodeStr, $empCodeStr, $fromDate, $toDate]) ?: $stats;

            $recentAtt = $this->fetchAll("
                SELECT attendance_date, first_logged_time, last_logged_time, late_by, total_hour,
                       is_present, is_late, is_absent, is_leave, is_offday, is_holiday
                FROM attendances
                WHERE (employee_id = ? OR (? != '' AND office_id = ?)) AND attendance_date BETWEEN ? AND ?
                ORDER BY attendance_date DESC
                LIMIT 35
            ", 'issss', [$empId, $empCodeStr, $empCodeStr, $fromDate, $toDate]);

            $rawBal = $this->fetchAll("
                SELECT b.remaining_days, b.allocated_days, b.used_days, lt.name, lt.total_days
                FROM employee_leave_balances b
                INNER JOIN leave_types lt ON lt.id = b.leave_type_id AND lt.is_active = 1
                WHERE b.employee_id = ?
                ORDER BY (b.leave_year IS NOT NULL) DESC, lt.id ASC
            ", 'i', [$empId]);
            foreach ($rawBal as $rb) {
                $allowed = (float) ($rb['allocated_days'] ?: $rb['total_days']);
                $rem     = (float) $rb['remaining_days'];
                $used    = isset($rb['used_days']) && (float) $rb['used_days'] > 0 ? (float) $rb['used_days'] : max(0, $allowed - $rem);
                $pct     = $allowed > 0 ? min(100, round(($rem / $allowed) * 100)) : 0;
                $totalUsed += $used;
                $totalAllowed += $allowed;
                $leaveBalances[] = [
                    'name'       => $rb['name'],
                    'total_days' => $allowed,
                    'used'       => $used,
                    'remaining'  => $rem,
                    'pct'        => $pct,
                ];
            }

            $myLeaves = $this->fetchAll("SELECT 'Leave' AS req_type, start_date AS req_date, reason, approval_status AS st FROM employee_leaves WHERE employee_id = ? ORDER BY id DESC LIMIT 5", 'i', [$empId]);
            $myLates  = $this->fetchAll("SELECT 'Late Excuse' AS req_type, attendance_date AS req_date, reason_description AS reason, approval_status AS st FROM emp_late_approvals WHERE employee_id = ? ORDER BY id DESC LIMIT 5", 'i', [$empId]);
            $myManual = $this->fetchAll("SELECT 'Manual Punch' AS req_type, attendance_date AS req_date, reason, final_status AS st FROM hrm_manual_attendance_requests WHERE employee_id = ? ORDER BY id DESC LIMIT 5", 'i', [$empId]);
            $myRequests = array_merge($myLeaves, $myLates, $myManual);
        }

        // Load employee tasks gracefully if tasks table exists
        $hasTasks = (bool) $this->fetchOne("SHOW TABLES LIKE 'tasks'");
        if ($hasTasks && $uid > 0) {
            $cols = $this->fetchAll("SHOW COLUMNS FROM tasks");
            $colNames = array_column($cols, 'Field');
            $assignCol = in_array('assigned_to', $colNames, true) ? 'assigned_to' : (in_array('user_id', $colNames, true) ? 'user_id' : '');
            if ($assignCol !== '') {
                $myTasks = $this->fetchAll("SELECT id, title, description, priority, status, deadline, progress FROM tasks WHERE `{$assignCol}` = ? ORDER BY id DESC LIMIT 12", 'i', [$uid]);
                $taskStats['total'] = count($myTasks);
                foreach ($myTasks as $t) {
                    $st = strtolower((string) ($t['status'] ?? 'pending'));
                    if ($st === 'completed' || $st === 'done') $taskStats['done']++;
                    elseif ($st === 'in_progress') $taskStats['prog']++;
                    else $taskStats['pend']++;
                }
            }
        }

        $workingDenom = max(1, (int) $stats['present_days'] + (int) $stats['absent_days'] + (int) $stats['leave_days']);
        $attendancePct = min(100, round(((int) $stats['present_days'] / $workingDenom) * 100));
        $latePct       = min(100, round(((int) $stats['late_days'] / $workingDenom) * 100));
        $absentPct     = min(100, round(((int) $stats['absent_days'] / $workingDenom) * 100));
        $leavePct      = min(100, round(((int) $stats['leave_days'] / $workingDenom) * 100));
        $taskPct       = $taskStats['total'] > 0 ? round(($taskStats['done'] / $taskStats['total']) * 100) : 0;

        $this->renderV2('dashboard/employee', [
            'page_title'    => 'HRM V2 - Employee Dashboard',
            'employee'      => $emp,
            'fromDate'      => $fromDate,
            'toDate'        => $toDate,
            'stats'         => $stats,
            'attendancePct' => $attendancePct,
            'latePct'       => $latePct,
            'absentPct'     => $absentPct,
            'leavePct'      => $leavePct,
            'leaveBalances' => $leaveBalances,
            'totalUsed'     => $totalUsed,
            'totalAllowed'  => $totalAllowed,
            'recentAtt'     => $recentAtt,
            'myRequests'    => $myRequests,
            'myTasks'       => $myTasks,
            'taskStats'     => $taskStats,
            'taskPct'       => $taskPct,
        ]);
    }

    public function executiveReports(): void
    {
        $this->requirePerm('HRM V2: Executive Reports');

        $today = date('Y-m-d');
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $today);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $today);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $deptReport = $this->fetchAll("
            SELECT COALESCE(d.name, 'Unassigned') AS department_name,
                   COUNT(DISTINCT e.id) AS headcount,
                   COALESCE(SUM(CASE WHEN ? = 1 THEN e.gross_salary ELSE 0 END), 0) AS total_gross_budget
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            WHERE e.deleted_at IS NULL
            GROUP BY d.id, d.name
            ORDER BY headcount DESC
        ", 'i', [\hrmV2CanViewSalary() ? 1 : 0]);

        $mealSummary = $this->fetchOne("
            SELECT COUNT(*) AS total_meals,
                   SUM(CASE WHEN is_consumed = 1 THEN 1 ELSE 0 END) AS consumed_meals
            FROM meal_records
            WHERE meal_date BETWEEN ? AND ?
        ", 'ss', [$fromDate, $toDate]) ?: ['total_meals' => 0, 'consumed_meals' => 0];

        $guestMeals = (int) (($this->fetchOne("
            SELECT COALESCE(SUM(guest_count), 0) AS gc FROM meal_guest_records WHERE meal_date BETWEEN ? AND ?
        ", 'ss', [$fromDate, $toDate])['gc']) ?? 0);

        $payrollRuns = [];
        if (\hrmV2CanViewSalary()) {
            $payrollRuns = $this->fetchAll("
                SELECT pp.id, pp.name, pp.start_date, pp.end_date, pp.status,
                       COUNT(p.id) AS slips,
                       COALESCE(SUM(p.total_earning), 0) AS total_gross,
                       COALESCE(SUM(p.total_deduction), 0) AS total_deduction,
                       COALESCE(SUM(p.net_salary), 0) AS total_net
                FROM payroll_projects pp
                LEFT JOIN payslips p ON p.payroll_project_id = pp.id
                GROUP BY pp.id, pp.name, pp.start_date, pp.end_date, pp.status
                ORDER BY pp.id DESC
                LIMIT 12
            ");
        }

        $this->renderV2('dashboard/executive_reports', [
            'page_title'  => 'HRM V2 - Executive HR Reports',
            'fromDate'    => $fromDate,
            'toDate'      => $toDate,
            'deptReport'  => $deptReport,
            'mealSummary' => $mealSummary,
            'guestMeals'  => $guestMeals,
            'payrollRuns' => $payrollRuns,
        ]);
    }
}
