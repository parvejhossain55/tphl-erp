<?php

namespace HrmV2;

class TeamAttendanceController extends BaseHrmV2Controller
{
    private function resolveTeamEmployeeIds(?int $filterDeptId = null): array
    {
        $uid = (int) $this->currentUser['user_id'];
        $myEmp = $this->currentUser['employee'] ?? null;
        $myEmpId = (int) $this->currentUser['employee_id'];
        $isHrOrAdmin = \hrmV2IsSuperAdmin() || \hrmV2Can('HRM V2: Attendance Manage');

        if ($isHrOrAdmin && $filterDeptId && $filterDeptId > 0) {
            $rows = $this->fetchAll("SELECT id FROM employees WHERE deleted_at IS NULL AND department_id = ?", 'i', [$filterDeptId]);
            return array_map(fn($r) => (int) $r['id'], $rows);
        }

        $ids = [];
        if ($myEmpId > 0) {
            $ids[$myEmpId] = true; // Always include the head themselves!
        }

        // 1. Same department if employee is marked is_dept_head = 1
        if ($myEmp && (int) ($myEmp['is_dept_head'] ?? 0) === 1 && !empty($myEmp['department_id'])) {
            $deptId = (int) $myEmp['department_id'];
            $rows = $this->fetchAll("SELECT id FROM employees WHERE deleted_at IS NULL AND department_id = ?", 'i', [$deptId]);
            foreach ($rows as $r) $ids[(int) $r['id']] = true;
        }

        // 2. Direct reports via dept_head_user_id or reporting_user_id
        if ($uid > 0) {
            $rows = $this->fetchAll(
                "SELECT id FROM employees WHERE deleted_at IS NULL AND (dept_head_user_id = ? OR reporting_user_id = ?)",
                'ii',
                [$uid, $uid]
            );
            foreach ($rows as $r) $ids[(int) $r['id']] = true;

            // 3. Multi-step approver chain assignments
            $rows2 = $this->fetchAll(
                "SELECT DISTINCT employee_id AS id FROM hrm_employee_approvers WHERE approver_user_id = ? AND is_active = 1",
                'i',
                [$uid]
            );
            foreach ($rows2 as $r) $ids[(int) $r['id']] = true;
        }

        // 4. Same sales/project team if is_team_leader = 1
        if ($myEmp && (int) ($myEmp['is_team_leader'] ?? 0) === 1 && !empty($myEmp['team_id'])) {
            $teamId = (int) $myEmp['team_id'];
            $rows = $this->fetchAll("SELECT id FROM employees WHERE deleted_at IS NULL AND team_id = ?", 'i', [$teamId]);
            foreach ($rows as $r) $ids[(int) $r['id']] = true;
        }

        // Fallback for HR/Admin viewing with no filter: show own department or top 50
        if (empty($ids) && $isHrOrAdmin) {
            $rows = $this->fetchAll("SELECT id FROM employees WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 50");
            foreach ($rows as $r) $ids[(int) $r['id']] = true;
        }

        return array_keys($ids);
    }

    public function index(): void
    {
        if (!\hrmV2IsDeptOrTeamHead($this->db)) {
            $this->flash('error', 'Access denied: My Team Attendance Report is available for Department Heads, Team Leaders, and HR.');
            $this->redirect('hrm-v2/self-service');
        }

        $today = date('Y-m-d');
        require_once __DIR__ . '/../../services/HrmV2MealService.php';
        $mealCycle = (new HrmV2MealService($this->db))->getCurrentCycle();
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $mealCycle['start_date']);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $today);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $isHrOrAdmin = \hrmV2IsSuperAdmin() || \hrmV2Can('HRM V2: Attendance Manage');
        $filterDeptId = $isHrOrAdmin ? (int) ($_GET['department_id'] ?? 0) : 0;
        $allTeamIds = $this->resolveTeamEmployeeIds($filterDeptId);

        // Fetch team member dropdown list (scoped strictly to authorized team — Anti-IDOR)
        $teamMembersList = [];
        if (!empty($allTeamIds)) {
            $inAll = implode(',', array_fill(0, count($allTeamIds), '?'));
            $tAll  = str_repeat('i', count($allTeamIds));
            $teamMembersList = $this->fetchAll("
                SELECT e.id, e.full_name, e.employee_id, e.smart_employee_code,
                       COALESCE(d.name, 'Unassigned') AS dept_name,
                       COALESCE(dg.name, 'Staff') AS desig_name
                FROM employees e
                LEFT JOIN departments d ON d.id = e.department_id
                LEFT JOIN designations dg ON dg.id = e.designation_id
                WHERE e.id IN ({$inAll}) AND e.deleted_at IS NULL
                ORDER BY e.full_name ASC
            ", $tAll, $allTeamIds);
        }

        $filterEmpId = (int) ($_GET['employee_id'] ?? 0);
        $selectedEmpProfile = null;
        if ($filterEmpId > 0 && in_array($filterEmpId, $allTeamIds, true)) {
            $teamIds = [$filterEmpId];
            foreach ($teamMembersList as $tm) {
                if ((int) $tm['id'] === $filterEmpId) {
                    $selectedEmpProfile = $tm;
                    break;
                }
            }
        } else {
            $filterEmpId = 0;
            $teamIds = $allTeamIds;
        }

        $departments = $isHrOrAdmin ? $this->fetchAll("SELECT id, name FROM departments ORDER BY name") : [];
        require_once __DIR__ . '/../../services/HrmV2MealService.php';
        $mealCycle = (new HrmV2MealService($this->db))->getCurrentCycle();

        $summaryRows = [];
        $dailyLogs = [];
        $teamRequests = ['leaves' => [], 'lates' => [], 'manuals' => []];
        $totals = ['members' => count($teamIds), 'present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'pending_requests' => 0];

        if (!empty($teamIds)) {
            $in = implode(',', array_fill(0, count($teamIds), '?'));
            $iTypes = str_repeat('i', count($teamIds));

            // Member-wise attendance rollup
            $sql = "
                SELECT e.id, e.full_name, e.employee_id AS emp_code, e.smart_employee_code, e.is_dept_head, e.is_team_leader,
                       COALESCE(d.name, 'Unassigned') AS dept_name,
                       COALESCE(dg.name, '') AS desig_name,
                       COALESCE(SUM(CASE WHEN a.is_present = 1 THEN 1 ELSE 0 END), 0) AS present_days,
                       COALESCE(SUM(CASE WHEN a.is_present = 1 AND a.is_late = 0 THEN 1 ELSE 0 END), 0) AS on_time_days,
                       COALESCE(SUM(CASE WHEN a.is_late = 1 THEN 1 ELSE 0 END), 0) AS late_days,
                       COALESCE(SUM(CASE WHEN a.is_absent = 1 THEN 1 ELSE 0 END), 0) AS absent_days,
                       COALESCE(SUM(CASE WHEN a.is_leave = 1 THEN 1 ELSE 0 END), 0) AS leave_days,
                       COALESCE(SUM(CASE WHEN a.is_offday = 1 OR a.is_holiday = 1 THEN 1 ELSE 0 END), 0) AS off_days
                FROM employees e
                LEFT JOIN departments d ON d.id = e.department_id
                LEFT JOIN designations dg ON dg.id = e.designation_id
                LEFT JOIN attendances a ON a.employee_id = e.id AND a.attendance_date BETWEEN ? AND ?
                WHERE e.id IN ({$in}) AND e.deleted_at IS NULL
                GROUP BY e.id, e.full_name, e.employee_id, e.smart_employee_code, e.is_dept_head, e.is_team_leader, d.name, dg.name
                ORDER BY (e.id = ?) DESC, e.full_name ASC
            ";
            $params = array_merge([$fromDate, $toDate], $teamIds, [(int) $this->currentUser['employee_id']]);
            $summaryRows = $this->fetchAll($sql, 'ss' . $iTypes . 'i', $params);

            foreach ($summaryRows as $sr) {
                $totals['present'] += (int) $sr['present_days'];
                $totals['late']    += (int) $sr['late_days'];
                $totals['absent']  += (int) $sr['absent_days'];
                $totals['leave']   += (int) $sr['leave_days'];
            }

            // Daily attendance logs for the team (with employee_id, office_id, department & designation for shared 9h analytics)
            $dailyLogs = $this->fetchAll("
                SELECT a.employee_id, COALESCE(e.employee_id, a.office_id) AS office_id, a.attendance_date,
                       e.full_name AS employee_name, e.full_name,
                       COALESCE(d.name, a.department_name, 'Unassigned') AS department_name,
                       COALESCE(d.name, a.department_name, 'Unassigned') AS dept_name,
                       COALESCE(dg.name, a.designation_name, '') AS designation_name,
                       a.first_logged_time, a.last_logged_time, a.total_hour,
                       a.is_present, a.is_late, a.late_by, a.is_absent, a.is_leave, a.is_half_day, a.is_offday, a.is_holiday
                FROM attendances a
                INNER JOIN employees e ON e.id = a.employee_id
                LEFT JOIN departments d ON d.id = e.department_id
                LEFT JOIN designations dg ON dg.id = e.designation_id
                WHERE a.employee_id IN ({$in}) AND a.attendance_date BETWEEN ? AND ?
                ORDER BY a.attendance_date DESC, e.full_name ASC
                LIMIT 2000
            ", $iTypes . 'ss', array_merge($teamIds, [$fromDate, $toDate]));

            // Team Leave Requests
            $teamRequests['leaves'] = $this->fetchAll("
                SELECT l.*, e.full_name, lt.name AS leave_type_name
                FROM employee_leaves l
                INNER JOIN employees e ON e.id = l.employee_id
                LEFT JOIN leave_types lt ON lt.id = l.leave_type_id
                WHERE l.employee_id IN ({$in}) AND l.cancelled_at IS NULL
                ORDER BY l.id DESC LIMIT 100
            ", $iTypes, $teamIds);

            // Team Late Requests
            $teamRequests['lates'] = $this->fetchAll("
                SELECT la.*, e.full_name
                FROM emp_late_approvals la
                INNER JOIN employees e ON e.id = la.employee_id
                WHERE la.employee_id IN ({$in}) AND la.cancelled_at IS NULL
                ORDER BY la.id DESC LIMIT 100
            ", $iTypes, $teamIds);

            // Team Manual Attendance Requests
            $teamRequests['manuals'] = $this->fetchAll("
                SELECT m.*, e.full_name
                FROM hrm_manual_attendance_requests m
                INNER JOIN employees e ON e.id = m.employee_id
                WHERE m.employee_id IN ({$in})
                ORDER BY m.id DESC LIMIT 100
            ", $iTypes, $teamIds);

            foreach ($teamRequests['leaves'] as $r) {
                if (strtolower($r['approval_status'] ?? 'pending') === 'pending') $totals['pending_requests']++;
            }
            foreach ($teamRequests['lates'] as $r) {
                if (strtolower($r['approval_status'] ?? 'pending') === 'pending') $totals['pending_requests']++;
            }
            foreach ($teamRequests['manuals'] as $r) {
                if (strtolower($r['final_status'] ?? 'pending') === 'pending') $totals['pending_requests']++;
            }
        }

        // Reuse shared 9h/working-day real-time analytics helper from AttendanceController
        require_once __DIR__ . '/AttendanceController.php';
        $rollups = AttendanceController::buildTopAttendanceRollups($dailyLogs, $today, 540);
        $hoursByEmp = [];
        foreach ($rollups['employees'] as $er) {
            if ((int) $er['employee_id'] > 0) {
                $hoursByEmp[(int) $er['employee_id']] = $er;
            }
        }
        foreach ($summaryRows as &$sr) {
            $eid = (int) $sr['id'];
            $eh  = $hoursByEmp[$eid] ?? null;
            $sr['worked_mins']   = $eh ? (int) $eh['worked_mins'] : 0;
            $sr['expected_mins'] = $eh ? (int) $eh['expected_mins'] : 0;
            $sr['work_pct']      = $eh ? (int) $eh['work_pct'] : 0;
            $sr['live_today']    = $eh ? !empty($eh['live_today']) : false;
        }
        unset($sr);

        $this->renderV2('team_attendance/index', [
            'page_title'         => 'HRM V2 - My Team Attendance Report',
            'fromDate'           => $fromDate,
            'toDate'             => $toDate,
            'isHrOrAdmin'        => $isHrOrAdmin,
            'departments'        => $departments,
            'filterDeptId'       => $filterDeptId,
            'filterEmpId'        => $filterEmpId,
            'teamMembersList'    => $teamMembersList,
            'selectedEmpProfile' => $selectedEmpProfile,
            'topAnalytics'       => $rollups['analytics'],
            'deptSummaryRows'    => $rollups['departments'],
            'mealCycle'          => $mealCycle,
            'totals'             => $totals,
            'summaryRows'        => $summaryRows,
            'dailyLogs'          => $dailyLogs,
            'teamRequests'       => $teamRequests,
        ]);
    }

    public function exportCsv(): void
    {
        if (!\hrmV2IsDeptOrTeamHead($this->db)) {
            $this->redirect('hrm-v2/self-service');
        }
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, date('Y-m-01'));
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, date('Y-m-d'));
        $filterDeptId = (\hrmV2IsSuperAdmin() || \hrmV2Can('HRM V2: Attendance Manage')) ? (int) ($_GET['department_id'] ?? 0) : 0;
        $teamIds = $this->resolveTeamEmployeeIds($filterDeptId);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="my_team_attendance_' . $fromDate . '_to_' . $toDate . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Employee Name', 'Employee Code', 'Department', 'Designation', 'Present Days', 'Late Days', 'Absent Days', 'Leave Days', 'Off/Holiday Days']);

        if (!empty($teamIds)) {
            $in = implode(',', array_fill(0, count($teamIds), '?'));
            $iTypes = str_repeat('i', count($teamIds));
            $rows = $this->fetchAll("
                SELECT e.full_name, COALESCE(e.smart_employee_code, e.employee_id) AS code,
                       COALESCE(d.name, '') AS dept, COALESCE(dg.name, '') AS desig,
                       COALESCE(SUM(CASE WHEN a.is_present = 1 THEN 1 ELSE 0 END), 0) AS present_days,
                       COALESCE(SUM(CASE WHEN a.is_late = 1 THEN 1 ELSE 0 END), 0) AS late_days,
                       COALESCE(SUM(CASE WHEN a.is_absent = 1 THEN 1 ELSE 0 END), 0) AS absent_days,
                       COALESCE(SUM(CASE WHEN a.is_leave = 1 THEN 1 ELSE 0 END), 0) AS leave_days,
                       COALESCE(SUM(CASE WHEN a.is_offday = 1 OR a.is_holiday = 1 THEN 1 ELSE 0 END), 0) AS off_days
                FROM employees e
                LEFT JOIN departments d ON d.id = e.department_id
                LEFT JOIN designations dg ON dg.id = e.designation_id
                LEFT JOIN attendances a ON a.employee_id = e.id AND a.attendance_date BETWEEN ? AND ?
                WHERE e.id IN ({$in}) AND e.deleted_at IS NULL
                GROUP BY e.id, e.full_name, code, dept, desig
                ORDER BY e.full_name ASC
            ", 'ss' . $iTypes, array_merge([$fromDate, $toDate], $teamIds));
            foreach ($rows as $r) {
                fputcsv($out, array_values($r));
            }
        }
        fclose($out);
        exit;
    }
}
