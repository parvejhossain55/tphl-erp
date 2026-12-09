<?php

namespace HrmV2;

class AttendanceController extends BaseHrmV2Controller
{
    /**
     * Build shared aggregate, employee-wise, and department-wise real-time analytics (9h/working day).
     */
    public static function buildTopAttendanceRollups(array $rows, string $today, int $targetMinsPerDay = 540): array
    {
        $agg = [
            'present' => 0, 'on_time' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'off' => 0,
            'working' => 0, 'worked_mins' => 0, 'expected_mins' => 0,
            'completed_worked_mins' => 0, 'completed_present' => 0,
            'live_on_duty_count' => 0, 'unique_staff' => 0,
        ];
        $empMap  = [];
        $deptMap = [];
        $staffSeen = [];
        $nowTs = time();

        foreach ($rows as $r) {
            $empKey  = !empty($r['employee_id']) ? ('E' . (int) $r['employee_id']) : ('O' . trim((string) ($r['office_id'] ?? $r['employee_name'])));
            $empId   = (int) ($r['employee_id'] ?? 0);
            $empName = trim((string) ($r['employee_name'] ?? 'Unknown')) ?: 'Unknown';
            $empCode = trim((string) ($r['office_id'] ?? ($empId > 0 ? '#' . $empId : '')));
            $deptNm  = trim((string) ($r['department_name'] ?? 'Unassigned')) ?: 'Unassigned';
            $desigNm = trim((string) ($r['designation_name'] ?? ''));
            $dDate   = (string) ($r['attendance_date'] ?? '');

            $staffSeen[$empKey] = true;

            if (!isset($empMap[$empKey])) {
                $empMap[$empKey] = [
                    'employee_id' => $empId,
                    'office_id'   => $empCode,
                    'full_name'   => $empName,
                    'dept_name'   => $deptNm,
                    'desig_name'  => $desigNm,
                    'present'     => 0, 'on_time' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'off' => 0,
                    'working'     => 0, 'worked_mins' => 0, 'expected_mins' => 0, 'live_today' => false,
                ];
            }
            if (!isset($deptMap[$deptNm])) {
                $deptMap[$deptNm] = [
                    'dept_name'   => $deptNm,
                    'staff_set'   => [],
                    'present'     => 0, 'on_time' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'off' => 0,
                    'working'     => 0, 'worked_mins' => 0, 'expected_mins' => 0,
                ];
            }
            $deptMap[$deptNm]['staff_set'][$empKey] = true;

            $isHol  = !empty($r['is_holiday']);
            $isOff  = !empty($r['is_offday']);
            $isLv   = !empty($r['is_leave']);
            $isLate = !empty($r['is_late']);
            $isPres = !empty($r['is_present']);

            $expDayMins = 0;
            if ($isHol || $isOff) {
                $agg['off']++;
                $empMap[$empKey]['off']++;
                $deptMap[$deptNm]['off']++;
            } elseif ($isLv) {
                $agg['leave']++;
                $empMap[$empKey]['leave']++;
                $deptMap[$deptNm]['leave']++;
            } elseif ($isPres) {
                $expDayMins = $targetMinsPerDay;
                $agg['present']++; $agg['working']++;
                $empMap[$empKey]['present']++; $empMap[$empKey]['working']++;
                $deptMap[$deptNm]['present']++; $deptMap[$deptNm]['working']++;
                if ($isLate) {
                    $agg['late']++;
                    $empMap[$empKey]['late']++;
                    $deptMap[$deptNm]['late']++;
                } else {
                    $agg['on_time']++;
                    $empMap[$empKey]['on_time']++;
                    $deptMap[$deptNm]['on_time']++;
                }
            } else {
                $expDayMins = $targetMinsPerDay;
                $agg['absent']++; $agg['working']++;
                $empMap[$empKey]['absent']++; $empMap[$empKey]['working']++;
                $deptMap[$deptNm]['absent']++; $deptMap[$deptNm]['working']++;
            }

            $rawTot  = trim((string) ($r['total_hour'] ?? ''));
            $rawInT  = trim((string) ($r['first_logged_time'] ?? ''));
            $rawOutT = trim((string) ($r['last_logged_time'] ?? ''));
            $hasIn   = ($rawInT !== '' && $rawInT !== '-' && $rawInT !== '--');
            $hasOut  = ($rawOutT !== '' && $rawOutT !== '-' && $rawOutT !== '--');

            $dayMins = 0;
            $isLive  = ($dDate === $today && $hasIn && !$hasOut);
            if ($isLive) {
                $inEp = strtotime($dDate . ' ' . $rawInT);
                if ($inEp && $inEp <= $nowTs) {
                    $dayMins = (int) floor(($nowTs - $inEp) / 60);
                    $agg['live_on_duty_count']++;
                    $empMap[$empKey]['live_today'] = true;
                }
            } elseif (preg_match('/(\d+)\s*h\s*(\d+)\s*m/i', $rawTot, $m)) {
                $dayMins = ((int) $m[1] * 60) + (int) $m[2];
            } elseif ($hasIn && $hasOut) {
                $t1 = strtotime($dDate . ' ' . $rawInT);
                $t2 = strtotime($dDate . ' ' . $rawOutT);
                if ($t1 && $t2 && $t2 >= $t1) {
                    $dayMins = (int) floor(($t2 - $t1) / 60);
                }
            }

            $agg['worked_mins']   += $dayMins;
            $agg['expected_mins'] += $expDayMins;
            $empMap[$empKey]['worked_mins']   += $dayMins;
            $empMap[$empKey]['expected_mins'] += $expDayMins;
            $deptMap[$deptNm]['worked_mins']   += $dayMins;
            $deptMap[$deptNm]['expected_mins'] += $expDayMins;

            if (!$isLive && $isPres && $dayMins > 0) {
                $agg['completed_worked_mins'] += $dayMins;
                $agg['completed_present']++;
            }
        }

        $agg['unique_staff']   = count($staffSeen);
        $agg['expected_hours'] = (int) round($agg['expected_mins'] / 60);
        $agg['attendance_pct'] = $agg['working'] > 0 ? min(100, (int) round(($agg['present'] / $agg['working']) * 100)) : 0;
        $agg['work_pct']       = $agg['expected_mins'] > 0 ? (int) round(($agg['worked_mins'] / $agg['expected_mins']) * 100) : 0;
        $agg['work_ring_pct']  = min(100, $agg['work_pct']);
        $agg['avg_mins_per_day'] = $agg['completed_present'] > 0
            ? (int) round($agg['completed_worked_mins'] / $agg['completed_present'])
            : ($agg['present'] > 0 ? (int) round($agg['worked_mins'] / $agg['present']) : 0);

        $empRows = [];
        foreach ($empMap as $er) {
            $er['attendance_pct'] = $er['working'] > 0 ? min(100, (int) round(($er['present'] / $er['working']) * 100)) : 0;
            $er['work_pct']       = $er['expected_mins'] > 0 ? (int) round(($er['worked_mins'] / $er['expected_mins']) * 100) : 0;
            $empRows[] = $er;
        }
        usort($empRows, fn($a, $b) => strcasecmp($a['full_name'], $b['full_name']));

        $deptRows = [];
        foreach ($deptMap as $dr) {
            $dr['staff_count']    = count($dr['staff_set']);
            unset($dr['staff_set']);
            $dr['attendance_pct'] = $dr['working'] > 0 ? min(100, (int) round(($dr['present'] / $dr['working']) * 100)) : 0;
            $dr['work_pct']       = $dr['expected_mins'] > 0 ? (int) round(($dr['worked_mins'] / $dr['expected_mins']) * 100) : 0;
            $deptRows[] = $dr;
        }
        usort($deptRows, fn($a, $b) => ($b['present'] <=> $a['present']) ?: strcasecmp($a['dept_name'], $b['dept_name']));

        return [
            'analytics'  => $agg,
            'employees'  => $empRows,
            'departments'=> $deptRows,
        ];
    }

    public function index(): void
    {
        $this->requirePerm(['HRM V2: Attendance Manage', 'HRM V2: Biometric Devices', 'HRM V2: Leave & Late Approve']);
        $allowed = ['daily', 'devices', 'leaves', 'lates', 'manuals', 'balances'];
        $rawTab = (string) ($_GET['tab'] ?? 'daily');
        $tab = in_array($rawTab, $allowed, true) ? $rawTab : 'daily';

        $today = date('Y-m-d');
        require_once __DIR__ . '/../../services/HrmV2MealService.php';
        $mealCycle = (new HrmV2MealService($this->db))->getCurrentCycle();
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $mealCycle['start_date']);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $today);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        $filterEmpId   = (int) ($_GET['employee_id'] ?? 0);
        $filterDeptNm  = trim((string) ($_GET['department_name'] ?? ''));
        $filterStatus  = trim((string) ($_GET['status'] ?? ''));
        $allowedStatus = ['', 'present', 'on_time', 'late', 'absent', 'leave', 'off'];
        if (!in_array($filterStatus, $allowedStatus, true)) {
            $filterStatus = '';
        }

        $attConds  = ["a.attendance_date BETWEEN ? AND ?"];
        $attTypes  = 'ss';
        $attParams = [$fromDate, $toDate];
        $selectedEmpProfile = null;
        if ($filterEmpId > 0) {
            $selectedEmpProfile = $this->fetchOne("
                SELECT e.id, e.full_name, e.employee_id, e.smart_employee_code,
                       COALESCE(d.name, 'Unassigned') AS dept_name,
                       COALESCE(dg.name, 'Staff') AS desig_name
                FROM employees e
                LEFT JOIN departments d ON d.id = e.department_id
                LEFT JOIN designations dg ON dg.id = e.designation_id
                WHERE e.id = ? LIMIT 1
            ", 'i', [$filterEmpId]);
            $fCode = trim((string) ($selectedEmpProfile['employee_id'] ?? ''));
            $attConds[]  = "(a.employee_id = ? OR (? != '' AND a.office_id = ?))";
            $attTypes   .= 'iss';
            $attParams[] = $filterEmpId;
            $attParams[] = $fCode;
            $attParams[] = $fCode;
        }
        if ($filterDeptNm !== '') {
            $attConds[]  = "a.department_name = ?";
            $attTypes   .= 's';
            $attParams[] = $filterDeptNm;
        }
        if ($filterStatus === 'present') {
            $attConds[] = "a.is_present = 1";
        } elseif ($filterStatus === 'on_time') {
            $attConds[] = "a.is_present = 1 AND a.is_late = 0";
        } elseif ($filterStatus === 'late') {
            $attConds[] = "a.is_late = 1";
        } elseif ($filterStatus === 'absent') {
            $attConds[] = "a.is_present = 0 AND a.is_leave = 0 AND a.is_offday = 0 AND a.is_holiday = 0";
        } elseif ($filterStatus === 'leave') {
            $attConds[] = "a.is_leave = 1";
        } elseif ($filterStatus === 'off') {
            $attConds[] = "(a.is_offday = 1 OR a.is_holiday = 1)";
        }
        $attWhere = implode(' AND ', $attConds);

        $dailyRows = $this->fetchAll("
            SELECT a.id, a.employee_id, a.office_id, a.attendance_date, a.employee_name, a.department_name, a.designation_name,
                   a.first_logged_time, a.last_logged_time, a.total_hour,
                   a.is_present, a.is_late, a.late_by, a.late_approval_status,
                   a.is_absent, a.is_leave, a.is_half_day, a.is_offday, a.is_holiday
            FROM attendances a
            WHERE {$attWhere}
            ORDER BY a.attendance_date DESC, a.employee_name ASC
            LIMIT 5000
        ", $attTypes, $attParams);

        $rollups = self::buildTopAttendanceRollups($dailyRows, $today, 540);
        $attDepts = $this->fetchAll("SELECT DISTINCT name FROM departments ORDER BY name ASC");

        require_once __DIR__ . '/../../services/HrmV2MealService.php';
        $mealCycle = (new HrmV2MealService($this->db))->getCurrentCycle();

        $punchLogs = $this->fetchAll("
            SELECT p.*, e.full_name, d.device_name
            FROM hrm_attendance_punch_logs p
            INNER JOIN employees e ON e.id = p.employee_id
            LEFT JOIN hrm_biometric_devices d ON d.id = p.device_id
            ORDER BY p.id DESC LIMIT 60
        ");

        $devices = $this->fetchAll("
            SELECT d.*, b.name AS branch_name
            FROM hrm_biometric_devices d
            LEFT JOIN office_branches b ON b.id = d.office_branch_id
            ORDER BY d.id DESC
        ");

        $leaves = $this->fetchAll("
            SELECT l.*, e.full_name, e.employee_id AS emp_code, lt.name AS leave_type_name
            FROM employee_leaves l
            INNER JOIN employees e ON e.id = l.employee_id
            LEFT JOIN leave_types lt ON lt.id = l.leave_type_id
            WHERE l.cancelled_at IS NULL
            ORDER BY l.start_date DESC, l.id DESC LIMIT 500
        ");

        $lates = $this->fetchAll("
            SELECT la.*, e.full_name, e.employee_id AS emp_code
            FROM emp_late_approvals la
            INNER JOIN employees e ON e.id = la.employee_id
            WHERE la.cancelled_at IS NULL
            ORDER BY la.id DESC LIMIT 100
        ");

        $manuals = $this->fetchAll("
            SELECT m.*, e.full_name, e.employee_id AS emp_code
            FROM hrm_manual_attendance_requests m
            INNER JOIN employees e ON e.id = m.employee_id
            ORDER BY m.id DESC LIMIT 100
        ");

        $balances = $this->fetchAll("
            SELECT b.*, e.full_name, e.employee_id AS emp_code, e.joining_date, lt.name AS leave_type_name, lt.total_days, lt.is_paid
            FROM employee_leave_balances b
            INNER JOIN employees e ON e.id = b.employee_id
            INNER JOIN leave_types lt ON lt.id = b.leave_type_id AND lt.is_active = 1
            WHERE e.deleted_at IS NULL
            ORDER BY e.full_name ASC, lt.id ASC
            LIMIT 1500
        ");

        $branches   = $this->fetchAll("SELECT id, name FROM office_branches ORDER BY name ASC");
        $employees  = $this->fetchAll("SELECT id, full_name, employee_id, smart_employee_code, joining_date FROM employees WHERE deleted_at IS NULL ORDER BY full_name ASC");
        $leaveTypes = $this->fetchAll("SELECT id, name, total_days, is_paid FROM leave_types WHERE is_active = 1 ORDER BY id ASC");

        $this->renderV2('attendance/index', [
            'page_title'         => 'HRM V2 - Attendance, Biometric Devices & Leave Hub',
            'tab'                => $tab,
            'fromDate'           => $fromDate,
            'toDate'             => $toDate,
            'filterEmpId'        => $filterEmpId,
            'filterDeptNm'       => $filterDeptNm,
            'filterStatus'       => $filterStatus,
            'selectedEmpProfile' => $selectedEmpProfile,
            'topAnalytics'       => $rollups['analytics'],
            'empSummaryRows'     => $rollups['employees'],
            'deptSummaryRows'    => $rollups['departments'],
            'mealCycle'          => $mealCycle,
            'attDepts'           => $attDepts,
            'dailyRows'          => $dailyRows,
            'punchLogs'          => $punchLogs,
            'devices'            => $devices,
            'leaves'             => $leaves,
            'lates'              => $lates,
            'manuals'            => $manuals,
            'balances'           => $balances,
            'branches'           => $branches,
            'employees'          => $employees,
            'leaveTypes'         => $leaveTypes,
        ]);
    }

    /**
     * Export filtered Master Attendance Report as CSV (Date + Department + Employee + Status).
     */
    public function exportMasterCsv(): void
    {
        $this->requirePerm(['HRM V2: Attendance Manage', 'HRM V2: Leave & Late Approve']);
        $today = date('Y-m-d');
        require_once __DIR__ . '/../../services/HrmV2MealService.php';
        $mealCycle = (new HrmV2MealService($this->db))->getCurrentCycle();
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $mealCycle['start_date']);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $today);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        $filterEmpId  = (int) ($_GET['employee_id'] ?? 0);
        $filterDeptNm = trim((string) ($_GET['department_name'] ?? ''));
        $filterStatus = trim((string) ($_GET['status'] ?? ''));

        $attConds  = ["a.attendance_date BETWEEN ? AND ?"];
        $attTypes  = 'ss';
        $attParams = [$fromDate, $toDate];
        if ($filterEmpId > 0) {
            $fEmp = $this->fetchOne("SELECT employee_id FROM employees WHERE id = ? LIMIT 1", 'i', [$filterEmpId]);
            $fCode = trim((string) ($fEmp['employee_id'] ?? ''));
            $attConds[]  = "(a.employee_id = ? OR (? != '' AND a.office_id = ?))";
            $attTypes   .= 'iss';
            $attParams[] = $filterEmpId;
            $attParams[] = $fCode;
            $attParams[] = $fCode;
        }
        if ($filterDeptNm !== '') {
            $attConds[]  = "a.department_name = ?";
            $attTypes   .= 's';
            $attParams[] = $filterDeptNm;
        }
        if ($filterStatus === 'present') $attConds[] = "a.is_present = 1";
        elseif ($filterStatus === 'on_time') $attConds[] = "a.is_present = 1 AND a.is_late = 0";
        elseif ($filterStatus === 'late') $attConds[] = "a.is_late = 1";
        elseif ($filterStatus === 'absent') $attConds[] = "a.is_present = 0 AND a.is_leave = 0 AND a.is_offday = 0 AND a.is_holiday = 0";
        elseif ($filterStatus === 'leave') $attConds[] = "a.is_leave = 1";
        elseif ($filterStatus === 'off') $attConds[] = "(a.is_offday = 1 OR a.is_holiday = 1)";

        $attWhere = implode(' AND ', $attConds);
        $rows = $this->fetchAll("
            SELECT a.attendance_date, a.office_id, a.employee_name, a.department_name, a.designation_name,
                   a.first_logged_time, a.last_logged_time, a.total_hour,
                   a.is_present, a.is_late, a.late_by, a.is_absent, a.is_leave, a.is_half_day, a.is_offday, a.is_holiday
            FROM attendances a
            WHERE {$attWhere}
            ORDER BY a.attendance_date DESC, a.employee_name ASC
            LIMIT 5000
        ", $attTypes, $attParams);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="tphl_attendance_report_' . $fromDate . '_to_' . $toDate . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Office ID', 'Employee Name', 'Department', 'Designation', 'First In', 'Last Out', 'Expected (9h/day)', 'Worked Hours', 'Status', 'Late By']);
        foreach ($rows as $r) {
            $st = !empty($r['is_holiday']) ? 'Holiday'
                : (!empty($r['is_offday']) ? 'Off Day'
                : (!empty($r['is_leave']) ? 'Leave'
                : (!empty($r['is_half_day']) ? 'Half Day'
                : (!empty($r['is_late']) ? 'Late'
                : (!empty($r['is_present']) ? 'Present' : 'Absent')))));
            $exp = in_array($st, ['Off Day', 'Holiday', 'Leave'], true) ? '0h 00m' : '9h 00m';
            fputcsv($out, [
                $r['attendance_date'], $r['office_id'], $r['employee_name'], $r['department_name'], $r['designation_name'],
                $r['first_logged_time'] ?: '-', $r['last_logged_time'] ?: '-', $exp, $r['total_hour'] ?: '-', $st, $r['late_by'] ?: '',
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * In-House Daily Roster Processor (100% Tipsoi-Free):
     * Processes all active employees for selected From -> To range using shifts, weekly offs, holidays, leaves & local punches.
     */
    public function processRoster(): void
    {
        $this->requirePerm('HRM V2: Attendance Manage');
        $today = date('Y-m-d');
        $from  = $this->sanitizeDate($_POST['from_date'] ?? null, $today);
        $to    = $this->sanitizeDate($_POST['to_date'] ?? null, $from);

        $engine = new \HrmV2AttendanceEngine($this->db);
        $res = $engine->processDateRange($from, $to);

        $this->flash('success', "In-house attendance roster processed for {$res['days']} day(s) ({$res['records']} employee records updated).");
        $this->redirect('hrm-v2/attendance?tab=daily&from_date=' . urlencode($from) . '&to_date=' . urlencode($to));
    }

    /**
     * HR Direct Manual Attendance Entry / Override (100% In-House)
     */
    public function hrManualEntry(): void
    {
        $this->requirePerm('HRM V2: Attendance Manage');
        $empId   = (int) ($_POST['employee_id'] ?? 0);
        $date    = $this->sanitizeDate($_POST['attendance_date'] ?? null, date('Y-m-d'));
        $status  = trim($_POST['status'] ?? 'Auto');
        $inTime  = trim($_POST['in_time'] ?? '');
        $outTime = trim($_POST['out_time'] ?? '');
        $remarks = trim($_POST['remarks'] ?? 'Recorded by ' . $this->currentUser['full_name']);

        if ($empId <= 0) {
            $this->flash('error', 'Please select an employee.');
            $this->redirect('hrm-v2/attendance?tab=daily&from_date=' . urlencode($date) . '&to_date=' . urlencode($date));
        }

        $engine = new \HrmV2AttendanceEngine($this->db);
        $engine->recordManualAttendance($empId, $date, $status, $inTime ?: null, $outTime ?: null, $remarks);

        $this->flash('success', 'In-house attendance recorded and recalculated for ' . $date . '.');
        $this->redirect('hrm-v2/attendance?tab=daily&from_date=' . urlencode($date) . '&to_date=' . urlencode($date));
    }

    public function saveDevice(): void
    {
        $this->requirePerm('HRM V2: Biometric Devices');
        $name   = trim($_POST['device_name'] ?? '');
        $serial = trim($_POST['serial_number'] ?? '');
        $type   = trim($_POST['device_type'] ?? 'ZKTeco');
        $ip     = trim($_POST['ip_address'] ?? '');
        $port   = max(1, (int) ($_POST['port'] ?? 4370));
        $brId   = (int) ($_POST['office_branch_id'] ?? 0) ?: null;
        $token  = bin2hex(random_bytes(16));
        $uid    = (int) $this->currentUser['user_id'];

        if ($name === '' || $serial === '') {
            $this->flash('error', 'Device name and serial number are required.');
            $this->redirect('hrm-v2/attendance?tab=devices');
        }
        $ok = $this->execute(
            "INSERT INTO hrm_biometric_devices (device_name, serial_number, device_type, ip_address, port, office_branch_id, push_token, status, created_by) VALUES (?,?,?,?,?,?,?,'Active',?)",
            'ssssiisi',
            [$name, $serial, $type, $ip, $port, $brId, $token, $uid]
        );
        $this->flash($ok ? 'success' : 'error', $ok ? 'Biometric device registered.' : 'Duplicate serial number or save failed.');
        $this->redirect('hrm-v2/attendance?tab=devices');
    }

    public function deleteDevice(): void
    {
        $this->requirePerm('HRM V2: Biometric Devices');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->execute("DELETE FROM hrm_biometric_devices WHERE id = ?", 'i', [$id]);
            $this->flash('success', 'Biometric device removed.');
        }
        $this->redirect('hrm-v2/attendance?tab=devices');
    }

    private function resolveFirstApproverUserId(int $empId): ?int
    {
        if ($empId <= 0) return null;
        $step1 = $this->fetchOne("SELECT approver_user_id FROM hrm_employee_approvers WHERE employee_id = ? AND step_order = 1 AND is_active = 1 LIMIT 1", 'i', [$empId]);
        if (!empty($step1['approver_user_id'])) {
            return (int) $step1['approver_user_id'];
        }
        $emp = $this->fetchOne("SELECT reporting_user_id, dept_head_user_id FROM employees WHERE id = ? LIMIT 1", 'i', [$empId]);
        $rep = (int) ($emp['reporting_user_id'] ?? 0);
        if ($rep > 0) return $rep;
        $dh = (int) ($emp['dept_head_user_id'] ?? 0);
        return $dh > 0 ? $dh : null;
    }

    private function canActOnApprovalStage(string $stage, int $applicantEmpId, ?int $reqReportingUid): bool
    {
        $isHr = \hrmV2IsSuperAdmin() || \hrmV2Can(['HRM V2: Leave & Late Approve', 'HRM V2: HR Approval Hub', 'HRM V2: Attendance Manage']);
        if ($isHr) return true;
        if ($stage !== 'supervisor') return false;

        $uid = (int) $this->currentUser['user_id'];
        $myEmpId = (int) $this->currentUser['employee_id'];
        if ($uid <= 0 || ($myEmpId > 0 && $myEmpId === $applicantEmpId)) return false;

        if ($reqReportingUid && $reqReportingUid === $uid) return true;
        $emp = $this->fetchOne("SELECT reporting_user_id, dept_head_user_id FROM employees WHERE id = ? LIMIT 1", 'i', [$applicantEmpId]);
        if ($emp && ((int) ($emp['reporting_user_id'] ?? 0) === $uid || (int) ($emp['dept_head_user_id'] ?? 0) === $uid)) {
            return true;
        }
        $chain = $this->fetchOne("SELECT id FROM hrm_employee_approvers WHERE employee_id = ? AND approver_user_id = ? AND is_active = 1 LIMIT 1", 'ii', [$applicantEmpId, $uid]);
        return (bool) $chain;
    }

    private function safeApprovalRedirect(string $defaultRoute): void
    {
        $back = trim((string) ($_POST['redirect_to'] ?? ''));
        if ($back !== '' && str_starts_with($back, 'hrm-v2/')) {
            $this->redirect($back);
        }
        $this->redirect($defaultRoute);
    }

    public function handleLeaveAction(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $stage = ($_POST['stage'] ?? 'hr') === 'supervisor' ? 'supervisor' : 'hr';
        $decision = ($_POST['decision'] ?? 'Approved') === 'Rejected' ? 'Rejected' : 'Approved';
        $remarks = trim($_POST['remarks'] ?? '');
        $uid = (int) $this->currentUser['user_id'];
        $uName = $this->currentUser['full_name'];

        $row = $this->fetchOne("SELECT * FROM employee_leaves WHERE id = ? LIMIT 1", 'i', [$id]);
        if (!$row) {
            $this->flash('error', 'Leave request not found.');
            $this->safeApprovalRedirect('hrm-v2/attendance?tab=leaves');
        }
        if (!$this->canActOnApprovalStage($stage, (int) $row['employee_id'], !empty($row['reporting_user_id']) ? (int) $row['reporting_user_id'] : null)) {
            $this->flash('error', 'Access denied: you are not authorized to act on this approval step.');
            $this->safeApprovalRedirect('hrm-v2/self-service?tab=pendings');
        }

        if ($stage === 'supervisor') {
            $final = $decision === 'Rejected' ? 'Rejected' : 'Pending';
            $this->execute(
                "UPDATE employee_leaves SET supervisor_status=?, supervisor_by=?, supervisor_name_snapshot=?, supervisor_approved_at=NOW(), supervisor_remarks=?, approval_status=?, updated_at=NOW() WHERE id=?",
                'sisssi',
                [$decision, $uid, $uName, $remarks, $final, $id]
            );
        } else {
            $approvedDays = $decision === 'Approved' ? (float) ($row['requested_days'] ?? 1) : 0;
            $this->execute(
                "UPDATE employee_leaves SET hr_status=?, hr_approved_by=?, hr_name_snapshot=?, hr_approved_at=NOW(), hr_remarks=?, approval_status=?, approved_days=?, updated_at=NOW() WHERE id=?",
                'sisssdi',
                [$decision, $uid, $uName, $remarks, $decision, $approvedDays, $id]
            );
            if ($decision === 'Approved') {
                $this->execute(
                    "UPDATE employee_leave_balances SET remaining_days = GREATEST(0, remaining_days - ?), used_days = COALESCE(used_days,0) + ?, updated_at = NOW() WHERE employee_id = ? AND leave_type_id = ?",
                    'ddii',
                    [$approvedDays, $approvedDays, (int) $row['employee_id'], (int) $row['leave_type_id']]
                );
                // Auto-sync approved leave days into in-house attendances table
                $engine = new \HrmV2AttendanceEngine($this->db);
                $sTs = strtotime((string) $row['start_date']);
                $eTs = strtotime((string) ($row['end_date'] ?: $row['start_date']));
                if ($sTs && $eTs) {
                    for ($t = $sTs; $t <= $eTs; $t += 86400) {
                        $engine->recalculateForEmployeeDate((int) $row['employee_id'], date('Y-m-d', $t));
                    }
                }
            }
        }
        $stepLbl = $stage === 'supervisor' ? 'Step 1 (Line Manager)' : 'Step 2 (HR Final)';
        $this->flash('success', "Leave request {$decision} at {$stepLbl} by {$uName}.");
        $this->safeApprovalRedirect('hrm-v2/attendance?tab=leaves');
    }

    public function handleLateAction(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $stage = ($_POST['stage'] ?? 'hr') === 'supervisor' ? 'supervisor' : 'hr';
        $decision = ($_POST['decision'] ?? 'Approved') === 'Rejected' ? 'Rejected' : 'Approved';
        $remarks = trim($_POST['remarks'] ?? '');
        $uid = (int) $this->currentUser['user_id'];
        $uName = $this->currentUser['full_name'];

        $lateRow = $this->fetchOne("SELECT * FROM emp_late_approvals WHERE id = ? LIMIT 1", 'i', [$id]);
        if (!$lateRow) {
            $this->flash('error', 'Late excuse request not found.');
            $this->safeApprovalRedirect('hrm-v2/attendance?tab=lates');
        }
        if (!$this->canActOnApprovalStage($stage, (int) $lateRow['employee_id'], !empty($lateRow['reporting_user_id']) ? (int) $lateRow['reporting_user_id'] : null)) {
            $this->flash('error', 'Access denied: you are not authorized to act on this approval step.');
            $this->safeApprovalRedirect('hrm-v2/self-service?tab=pendings');
        }

        if ($stage === 'supervisor') {
            $final = $decision === 'Rejected' ? 'Rejected' : 'Pending';
            $this->execute(
                "UPDATE emp_late_approvals SET supervisor_status=?, supervisor_by=?, supervisor_name_snapshot=?, supervisor_approved_at=NOW(), supervisor_remarks=?, approval_status=?, updated_at=NOW() WHERE id=?",
                'sisssi',
                [$decision, $uid, $uName, $remarks, $final, $id]
            );
        } else {
            $this->execute(
                "UPDATE emp_late_approvals SET hr_status=?, hr_approved_by=?, hr_name_snapshot=?, hr_approved_at=NOW(), hr_remarks=?, approval_status=?, updated_at=NOW() WHERE id=?",
                'sisssi',
                [$decision, $uid, $uName, $remarks, $decision, $id]
            );
            if (!empty($lateRow['attendance_date'])) {
                (new \HrmV2AttendanceEngine($this->db))->recalculateForEmployeeDate((int) $lateRow['employee_id'], $lateRow['attendance_date']);
            }
        }
        $stepLbl = $stage === 'supervisor' ? 'Step 1 (Line Manager)' : 'Step 2 (HR Final)';
        $this->flash('success', "Late excuse request {$decision} at {$stepLbl} by {$uName}.");
        $this->safeApprovalRedirect('hrm-v2/attendance?tab=lates');
    }

    public function handleManualRequest(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $stage = ($_POST['stage'] ?? 'hr') === 'supervisor' ? 'supervisor' : 'hr';
        $decision = ($_POST['decision'] ?? 'Approved') === 'Rejected' ? 'Rejected' : 'Approved';
        $remarks = trim($_POST['remarks'] ?? '');
        $uid = (int) $this->currentUser['user_id'];
        $uName = $this->currentUser['full_name'];

        $mRow = $this->fetchOne("SELECT * FROM hrm_manual_attendance_requests WHERE id = ? LIMIT 1", 'i', [$id]);
        if (!$mRow) {
            $this->flash('error', 'Manual attendance request not found.');
            $this->safeApprovalRedirect('hrm-v2/attendance?tab=manuals');
        }
        if (!$this->canActOnApprovalStage($stage, (int) $mRow['employee_id'], !empty($mRow['reporting_user_id']) ? (int) $mRow['reporting_user_id'] : null)) {
            $this->flash('error', 'Access denied: you are not authorized to act on this approval step.');
            $this->safeApprovalRedirect('hrm-v2/self-service?tab=pendings');
        }

        if ($stage === 'supervisor') {
            $final = $decision === 'Rejected' ? 'Rejected' : 'Pending';
            $this->execute(
                "UPDATE hrm_manual_attendance_requests SET supervisor_status=?, supervisor_by=?, supervisor_name_snapshot=?, supervisor_at=NOW(), supervisor_remarks=?, final_status=? WHERE id=?",
                'sisssi',
                [$decision, $uid, $uName, $remarks, $final, $id]
            );
        } else {
            $this->execute(
                "UPDATE hrm_manual_attendance_requests SET hr_status=?, hr_by=?, hr_name_snapshot=?, hr_at=NOW(), hr_remarks=?, final_status=? WHERE id=?",
                'sisssi',
                [$decision, $uid, $uName, $remarks, $decision, $id]
            );
            if ($decision === 'Approved' && !empty($mRow['attendance_date'])) {
                (new \HrmV2AttendanceEngine($this->db))->recordManualAttendance(
                    (int) $mRow['employee_id'],
                    $mRow['attendance_date'],
                    'Auto',
                    $mRow['requested_in_time'] ?: null,
                    $mRow['requested_out_time'] ?: null,
                    'Approved Manual Correction: ' . ($mRow['reason'] ?? '')
                );
            }
        }
        $stepLbl = $stage === 'supervisor' ? 'Step 1 (Line Manager)' : 'Step 2 (HR Final)';
        $this->flash('success', "Manual attendance request {$decision} at {$stepLbl} by {$uName}.");
        $this->safeApprovalRedirect('hrm-v2/attendance?tab=manuals');
    }

    /**
     * Compute pro-rata leave days for an employee based on their joining_date in $year.
     * - Joined before $year -> full 12/12 months (100% of total_days)
     * - Joined during $year -> round(total_days * remaining_months / 12) where remaining_months = (12 - joinMonth + 1)
     */
    private function computeProRataDays(float $annualDays, ?string $joiningDate, int $year): float
    {
        if ($annualDays <= 0) return 0.0;
        if (empty($joiningDate) || $joiningDate === '0000-00-00') return $annualDays;
        $ts = strtotime($joiningDate);
        if (!$ts) return $annualDays;
        $joinYear = (int) date('Y', $ts);
        if ($joinYear < $year) return $annualDays;
        if ($joinYear > $year) return 0.0;
        $joinMonth = (int) date('n', $ts); // 1..12
        $remMonths = max(1, 13 - $joinMonth); // Jan=12, Jul=6, Dec=1
        return (float) round(($annualDays * $remMonths) / 12);
    }

    public function initBalances(): void
    {
        $this->requirePerm(['HRM V2: Leave & Late Approve', 'HRM V2: Attendance Manage', 'HRM V2: Employee Manage']);
        $year    = (int) ($_POST['leave_year'] ?? date('Y'));
        $proRata = !isset($_POST['pro_rata']) || !empty($_POST['pro_rata']);
        $emps    = $this->fetchAll("SELECT id, joining_date FROM employees WHERE deleted_at IS NULL");
        $types   = $this->fetchAll("SELECT id, total_days, is_paid FROM leave_types WHERE is_active = 1");
        $created = 0;
        foreach ($emps as $e) {
            foreach ($types as $t) {
                $exists = $this->fetchOne("SELECT id FROM employee_leave_balances WHERE employee_id = ? AND leave_type_id = ? LIMIT 1", 'ii', [(int) $e['id'], (int) $t['id']]);
                if (!$exists) {
                    $base = (float) ($t['total_days'] ?? 0);
                    // Paid annual leaves (Sick/Casual) pro-rate for mid-year joiners; Unpaid LWP cap stays full
                    $d = ($proRata && (int) ($t['is_paid'] ?? 1) === 1)
                        ? $this->computeProRataDays($base, $e['joining_date'] ?? null, $year)
                        : $base;
                    $this->execute(
                        "INSERT INTO employee_leave_balances (employee_id, leave_type_id, leave_year, allocated_days, used_days, remaining_days, created_at, updated_at) VALUES (?,?,?,?,0,?,NOW(),NOW())",
                        'iiidd',
                        [(int) $e['id'], (int) $t['id'], $year, $d, $d]
                    );
                    $created++;
                }
            }
        }
        $modeLbl = $proRata ? 'with mid-year Joining Date Pro-Rata' : 'with full annual quota';
        $this->flash('success', "Initialized {$created} missing leave balance rows for {$year} ({$modeLbl}).");
        $this->redirect('hrm-v2/attendance?tab=balances');
    }

    /**
     * HR Head / HR Executive custom leave quota editor (single row or full employee quota)
     */
    public function saveEmployeeBalance(): void
    {
        $this->requirePerm(['HRM V2: Leave & Late Approve', 'HRM V2: Attendance Manage', 'HRM V2: Employee Manage']);
        $empId = (int) ($_POST['employee_id'] ?? 0);
        $year  = (int) ($_POST['leave_year'] ?? date('Y'));
        $back  = trim((string) ($_POST['redirect_to'] ?? 'hrm-v2/attendance?tab=balances'));
        if (!str_starts_with($back, 'hrm-v2/')) {
            $back = 'hrm-v2/attendance?tab=balances';
        }

        if ($empId <= 0) {
            $this->flash('error', 'Please select an employee.');
            $this->redirect($back);
        }

        $updated = 0;

        // Mode A: Multi-type quota array balances[leave_type_id][allocated_days / used_days]
        if (!empty($_POST['balances']) && is_array($_POST['balances'])) {
            foreach ($_POST['balances'] as $ltId => $vals) {
                $ltId = (int) $ltId;
                if ($ltId <= 0 || !is_array($vals)) continue;
                $alloc = max(0.0, (float) ($vals['allocated_days'] ?? 0));
                $used  = max(0.0, (float) ($vals['used_days'] ?? 0));
                $rem   = isset($vals['remaining_days']) && $vals['remaining_days'] !== ''
                    ? max(0.0, (float) $vals['remaining_days'])
                    : max(0.0, $alloc - $used);

                $ex = $this->fetchOne("SELECT id FROM employee_leave_balances WHERE employee_id = ? AND leave_type_id = ? LIMIT 1", 'ii', [$empId, $ltId]);
                if ($ex) {
                    $this->execute(
                        "UPDATE employee_leave_balances SET leave_year=?, allocated_days=?, used_days=?, remaining_days=?, updated_at=NOW() WHERE id=?",
                        'idddi',
                        [$year, $alloc, $used, $rem, (int) $ex['id']]
                    );
                } else {
                    $this->execute(
                        "INSERT INTO employee_leave_balances (employee_id, leave_type_id, leave_year, allocated_days, used_days, remaining_days, created_at, updated_at) VALUES (?,?,?,?,?,?,NOW(),NOW())",
                        'iiiddd',
                        [$empId, $ltId, $year, $alloc, $used, $rem]
                    );
                }
                $updated++;
            }
        } elseif (!empty($_POST['leave_type_id'])) {
            // Mode B: Single balance row quick edit
            $ltId  = (int) $_POST['leave_type_id'];
            $alloc = max(0.0, (float) ($_POST['allocated_days'] ?? 0));
            $used  = max(0.0, (float) ($_POST['used_days'] ?? 0));
            $rem   = max(0.0, $alloc - $used);

            $ex = $this->fetchOne("SELECT id FROM employee_leave_balances WHERE employee_id = ? AND leave_type_id = ? LIMIT 1", 'ii', [$empId, $ltId]);
            if ($ex) {
                $this->execute(
                    "UPDATE employee_leave_balances SET leave_year=?, allocated_days=?, used_days=?, remaining_days=?, updated_at=NOW() WHERE id=?",
                    'idddi',
                    [$year, $alloc, $used, $rem, (int) $ex['id']]
                );
            } else {
                $this->execute(
                    "INSERT INTO employee_leave_balances (employee_id, leave_type_id, leave_year, allocated_days, used_days, remaining_days, created_at, updated_at) VALUES (?,?,?,?,?,?,NOW(),NOW())",
                    'iiiddd',
                    [$empId, $ltId, $year, $alloc, $used, $rem]
                );
            }
            $updated++;
        }

        $empRow = $this->fetchOne("SELECT full_name FROM employees WHERE id = ? LIMIT 1", 'i', [$empId]);
        $empNm  = $empRow['full_name'] ?? ('Employee #' . $empId);
        $this->flash('success', "Leave quota updated for {$empNm} ({$updated} leave type(s) saved for {$year}).");
        $this->redirect($back);
    }

    /**
     * Save decoded camera photo or voice memo safely onto disk (never store base64 in DB)
     */
    private function saveDataUrlMedia(?string $dataUrl, string $prefix, array $allowedMimes, int $maxBytes): ?string
    {
        $raw = trim((string) ($dataUrl ?? ''));
        if ($raw === '' || strpos($raw, 'data:') !== 0 || strpos($raw, ';base64,') === false) {
            return null;
        }
        [$meta, $b64] = explode(';base64,', $raw, 2);
        $mime = strtolower(substr($meta, 5));
        // Strip codecs suffix e.g. audio/webm;codecs=opus -> audio/webm
        if (strpos($mime, ';') !== false) {
            $mime = trim(explode(';', $mime, 2)[0]);
        }
        if (!isset($allowedMimes[$mime])) {
            return null;
        }
        $bin = base64_decode($b64, true);
        if ($bin === false || strlen($bin) === 0 || strlen($bin) > $maxBytes) {
            return null;
        }
        $dir = dirname(__DIR__, 3) . '/public/uploads/hrm_v2_punches';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $ext = $allowedMimes[$mime];
        $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (@file_put_contents($dir . '/' . $filename, $bin) === false) {
            return null;
        }
        return 'public/uploads/hrm_v2_punches/' . $filename;
    }

    /**
     * Haversine distance in meters between two GPS points
     */
    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $R = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
           + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Compute real-time Attendance & 9h/working-day Work Hours analytics for a set of attendance rows.
     */
    private function computeAttendanceAnalytics(array $rows, array $punchesByDate, string $today, int $targetMinsPerDay = 540): array
    {
        $onTime = 0;
        $late = 0;
        $absent = 0;
        $leave = 0;
        $off = 0;
        $workingDays = 0;
        $presentDays = 0;
        $workedMins = 0;
        $completedWorkedMins = 0;
        $completedPresentDays = 0;
        $todayLiveInTs = 0;

        foreach ($rows as $da) {
            $dDate   = (string) ($da['attendance_date'] ?? '');
            $isHol   = !empty($da['is_holiday']);
            $isOff   = !empty($da['is_offday']);
            $isLv    = !empty($da['is_leave']);
            $isLate  = !empty($da['is_late']);
            $isPres  = !empty($da['is_present']);

            if ($isHol || $isOff) {
                $off++;
            } elseif ($isLv) {
                $leave++;
                $workingDays++;
            } elseif ($isPres) {
                $presentDays++;
                $workingDays++;
                if ($isLate) {
                    $late++;
                } else {
                    $onTime++;
                }
            } else {
                $absent++;
                $workingDays++;
            }

            $rawTot  = trim((string) ($da['total_hour'] ?? ''));
            $rawInT  = trim((string) ($da['first_logged_time'] ?? ''));
            $rawOutT = trim((string) ($da['last_logged_time'] ?? ''));
            $hasIn   = ($rawInT !== '' && $rawInT !== '-' && $rawInT !== '--');
            $hasOut  = ($rawOutT !== '' && $rawOutT !== '-' && $rawOutT !== '--');
            $dayLogs = $punchesByDate[$dDate] ?? [];
            $firstLg = !empty($dayLogs) ? end($dayLogs) : null;

            $dayMins = 0;
            $isTodayLive = ($dDate === $today && $hasIn && !$hasOut);

            if ($isTodayLive) {
                $inEp = $firstLg ? strtotime((string) $firstLg['punch_time']) : strtotime($dDate . ' ' . $rawInT);
                if ($inEp && $inEp <= time()) {
                    $dayMins = (int) floor((time() - $inEp) / 60);
                    $todayLiveInTs = (int) $inEp;
                }
            } elseif (preg_match('/(\d+)\s*h\s*(\d+)\s*m/i', $rawTot, $m)) {
                $dayMins = ((int) $m[1] * 60) + (int) $m[2];
            } elseif ($hasIn && $hasOut) {
                $t1 = strtotime($dDate . ' ' . $rawInT);
                $t2 = strtotime($dDate . ' ' . $rawOutT);
                if ($t1 && $t2 && $t2 >= $t1) {
                    $dayMins = (int) floor(($t2 - $t1) / 60);
                }
            }

            $workedMins += $dayMins;
            if (!$isTodayLive) {
                $completedWorkedMins += $dayMins;
                if ($isPres && $dayMins > 0) {
                    $completedPresentDays++;
                }
            }
        }

        // Expected working hours: 9h (540m) per working day (excluding Off Days, Holidays, and Approved Leave days)
        $expectedDays = max(0, $workingDays - $leave);
        $expectedMins = $expectedDays * $targetMinsPerDay;
        $attDenom     = max(0, $workingDays - $leave);
        $attPct       = $attDenom > 0 ? (int) round(($presentDays / $attDenom) * 100) : 0;
        $workPct      = $expectedMins > 0 ? (int) round(($workedMins / $expectedMins) * 100) : 0;
        $avgMins      = $completedPresentDays > 0 ? (int) round($completedWorkedMins / $completedPresentDays) : ($presentDays > 0 ? (int) round($workedMins / $presentDays) : 0);

        return [
            'on_time'               => $onTime,
            'late'                  => $late,
            'absent'                => $absent,
            'leave'                 => $leave,
            'off'                   => $off,
            'present_days'          => $presentDays,
            'working_days'          => $attDenom,
            'total_days'            => count($rows),
            'attendance_pct'        => min(100, $attPct),
            'worked_mins'           => $workedMins,
            'base_worked_mins'      => $completedWorkedMins,
            'expected_mins'         => $expectedMins,
            'expected_hours'        => (int) round($expectedMins / 60),
            'work_pct'              => $workPct,
            'work_ring_pct'         => min(100, $workPct),
            'avg_mins_per_day'      => $avgMins,
            'target_mins_per_day'   => $targetMinsPerDay,
            'today_live_in_ts'      => $todayLiveInTs,
        ];
    }

    /**
     * Employee Self-Service Hub — Full TPHL-ERP-V2 Parity (Camera, Live GPS, Voice Note, Offices, Lunch Banner & 5 Tabs)
     * Strict Anti-IDOR: always bound to logged-in session user's employee profile.
     */
    public function selfService(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        $uid   = (int) $this->currentUser['user_id'];
        $today = date('Y-m-d');

        // Default to active TPHL 26th -> 25th billing cycle start so current cycle data up to today always shows immediately
        require_once __DIR__ . '/../../services/HrmV2MealService.php';
        $mealSvc   = new HrmV2MealService($this->db);
        $mealCycle = $mealSvc->getCurrentCycle();

        $isCustomDateSearch = isset($_GET['from_date']) || isset($_GET['to_date']);
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $mealCycle['start_date']);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $today);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        $rawTab = (string) ($_GET['tab'] ?? 'overview');
        $activeTab = in_array($rawTab, ['overview', 'reports', 'pendings', 'history', 'payslips'], true) ? $rawTab : 'overview';

        $empProfile = $empId > 0 ? $this->fetchOne("
            SELECT e.*, COALESCE(d.name,'Unassigned') AS dept_name, COALESCE(dg.name,'Staff') AS desig_name,
                   COALESCE(s.name,'Regular') AS shift_name, COALESCE(s.start_time,'09:30:00') AS shift_start,
                   COALESCE(s.grace_minutes,10) AS shift_grace, COALESCE(s.default_weekly_off,'Friday') AS shift_off,
                   COALESCE(b.name, e.office_branch, 'Head Office') AS branch_name,
                   u1.full_name AS boss_name
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            LEFT JOIN shifts s ON s.id = e.shift_id
            LEFT JOIN office_branches b ON b.id = e.office_branch_id
            LEFT JOIN users u1 ON u1.id = COALESCE(e.dept_head_user_id, e.reporting_user_id)
            WHERE e.id = ? LIMIT 1
        ", 'i', [$empId]) : null;

        $weeklyOff = $empProfile['shift_off'] ?? 'Friday';
        if ($empId > 0) {
            $wo = $this->fetchOne("SELECT day_off_name FROM emp_weekly_day_off WHERE employee_id = ? ORDER BY id DESC LIMIT 1", 'i', [$empId]);
            if (!empty($wo['day_off_name'])) $weeklyOff = $wo['day_off_name'];
            $app1 = $this->fetchOne("SELECT approver_name_snapshot FROM hrm_employee_approvers WHERE employee_id = ? AND step_order = 1 AND is_active = 1 LIMIT 1", 'i', [$empId]);
            if (!empty($app1['approver_name_snapshot']) && $empProfile) {
                $empProfile['boss_name'] = $app1['approver_name_snapshot'];
            }
        }

        $branches   = $this->fetchAll("SELECT id, name, address, latitude, longitude, geofence_radius_m, require_geofence FROM office_branches ORDER BY id ASC");
        $leaveTypes = $this->fetchAll("SELECT * FROM leave_types WHERE is_active = 1 ORDER BY id ASC");
        $myBalances = $empId > 0 ? $this->fetchAll("SELECT b.*, lt.name AS leave_type_name, lt.total_days FROM employee_leave_balances b INNER JOIN leave_types lt ON lt.id = b.leave_type_id AND lt.is_active = 1 WHERE b.employee_id = ? ORDER BY (b.leave_year IS NOT NULL) DESC, b.leave_type_id ASC", 'i', [$empId]) : [];

        // Today punch state (determines IN vs OUT button)
        $todayPunches = $empId > 0 ? $this->fetchAll("SELECT * FROM hrm_attendance_punch_logs WHERE employee_id = ? AND punch_date = ? ORDER BY punch_time ASC", 'is', [$empId, $today]) : [];
        $hasPunchedInToday = count($todayPunches) > 0;

        // Subsidized Lunch Service Banner info (100% synced with HrmV2MealService active 26th->25th cycle)
        $mealHist  = $mealSvc->getMyMealHistory($empId, $mealCycle['start_date'], $mealCycle['end_date']);
        $mealInfo  = [
            'is_enrolled'   => !empty($mealHist['rate_info']['enrolled']),
            'today_opt_out' => !empty($mealHist['today_status']['is_opted_out']),
            'monthly_count' => (int) ($mealHist['total_consumed'] ?? 0),
            'rate_per_meal' => (float) ($mealHist['rate_info']['effective_rate'] ?? 60.00),
            'monthly_total' => (float) ($mealHist['total_amount'] ?? 0.00),
            'cycle_label'   => $mealCycle['label'],
        ];

        // Tab 1: Unified Daily Attendance & Punch Logs (matches by employee_id OR office_id fallback so zero historical/synced rows are ever missed!)
        $empOfficeCode = trim((string) ($empProfile['employee_id'] ?? ''));
        $myDailyAtt = $empId > 0 ? $this->fetchAll("
            SELECT * FROM attendances
            WHERE (employee_id = ? OR (? != '' AND office_id = ?))
              AND attendance_date BETWEEN ? AND ?
            ORDER BY attendance_date DESC LIMIT 366
        ", 'issss', [$empId, $empOfficeCode, $empOfficeCode, $fromDate, $toDate]) : [];

        $myPunches = $empId > 0 ? $this->fetchAll("
            SELECT p.*, b.name AS branch_name
            FROM hrm_attendance_punch_logs p
            LEFT JOIN office_branches b ON b.id = p.office_branch_id
            WHERE p.employee_id = ? AND p.punch_date BETWEEN ? AND ?
            ORDER BY p.punch_time DESC LIMIT 500
        ", 'iss', [$empId, $fromDate, $toDate]) : [];

        // Index latest punch metadata by date so Daily Attendance table can show GPS/Photo/Voice inline
        $punchesByDate = [];
        foreach ($myPunches as $pl) {
            $punchesByDate[$pl['punch_date']][] = $pl;
        }

        // Tab 2: Report stats + Real-time Attendance & 9h/day Work Hours Analytics (Current Month + Selected Filter Range)
        $reportStats = ['present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'off' => 0];
        foreach ($myDailyAtt as $da) {
            if (!empty($da['is_holiday']) || !empty($da['is_offday'])) $reportStats['off']++;
            elseif (!empty($da['is_leave'])) $reportStats['leave']++;
            elseif (!empty($da['is_late'])) { $reportStats['present']++; $reportStats['late']++; }
            elseif (!empty($da['is_present'])) $reportStats['present']++;
            else $reportStats['absent']++;
        }

        // Active Company Monthly Cycle (26th -> 25th up to today)
        $monthStart = $mealCycle['start_date'];
        $monthEnd   = min($today, $mealCycle['end_date']);
        $monthAttRows = $empId > 0 ? $this->fetchAll("
            SELECT * FROM attendances
            WHERE (employee_id = ? OR (? != '' AND office_id = ?))
              AND attendance_date BETWEEN ? AND ?
            ORDER BY attendance_date DESC LIMIT 35
        ", 'issss', [$empId, $empOfficeCode, $empOfficeCode, $monthStart, $monthEnd]) : [];

        $monthAnalytics = $this->computeAttendanceAnalytics($monthAttRows, $punchesByDate, $today, 540);
        $rangeAnalytics = $this->computeAttendanceAnalytics($myDailyAtt, $punchesByDate, $today, 540);

        // Today's Live Duty Summary (works for both Tipsoi-synced rows and Mobile GPS/Biometric punches)
        $todayAttRow = null;
        foreach ($monthAttRows as $mr) {
            if (($mr['attendance_date'] ?? '') === $today) {
                $todayAttRow = $mr;
                break;
            }
        }
        $tRawIn  = trim((string) ($todayAttRow['first_logged_time'] ?? ''));
        $tRawOut = trim((string) ($todayAttRow['last_logged_time'] ?? ''));
        $tHasIn  = ($tRawIn !== '' && $tRawIn !== '-' && $tRawIn !== '--');
        $tHasOut = ($tRawOut !== '' && $tRawOut !== '-' && $tRawOut !== '--');
        if ($tHasIn) {
            $hasPunchedInToday = true;
        }
        $todayFirstLog = !empty($todayPunches) ? $todayPunches[0] : null;
        $tInTs = 0;
        if ($tHasIn) {
            $tInTs = $todayFirstLog ? (int) strtotime((string) $todayFirstLog['punch_time']) : (int) strtotime($today . ' ' . $tRawIn);
        } elseif ($todayFirstLog) {
            $tInTs  = (int) strtotime((string) $todayFirstLog['punch_time']);
            $tRawIn = date('h:i A', $tInTs);
            $tHasIn = true;
        }
        $tWorkedMins = 0;
        $tIsLive = ($tHasIn && !$tHasOut && $tInTs > 0);
        if ($tIsLive) {
            $tWorkedMins = (int) floor(max(0, time() - $tInTs) / 60);
        } elseif ($todayAttRow && preg_match('/(\d+)\s*h\s*(\d+)\s*m/i', (string) ($todayAttRow['total_hour'] ?? ''), $tm)) {
            $tWorkedMins = ((int) $tm[1] * 60) + (int) $tm[2];
        } elseif ($tHasIn && $tHasOut && $tInTs > 0) {
            $tOutTs = (int) strtotime($today . ' ' . $tRawOut);
            if ($tOutTs >= $tInTs) {
                $tWorkedMins = (int) floor(($tOutTs - $tInTs) / 60);
            }
        }
        $tStatus = 'Not Punched';
        if ($todayAttRow) {
            if (!empty($todayAttRow['is_holiday'])) $tStatus = 'Holiday';
            elseif (!empty($todayAttRow['is_offday'])) $tStatus = 'Off Day';
            elseif (!empty($todayAttRow['is_leave'])) $tStatus = 'On Leave';
            elseif (!empty($todayAttRow['is_late'])) $tStatus = 'Late';
            elseif (!empty($todayAttRow['is_present']) || $tHasIn) $tStatus = 'On time';
        } elseif ($tHasIn) {
            $tStatus = 'On time';
        } elseif (strtolower(date('l')) === strtolower($weeklyOff)) {
            $tStatus = 'Off Day';
        }
        // Dynamic workplace label: use live Mobile GPS punch site/branch if punched today via app,
        // otherwise ALWAYS use the employee's real assigned ERP Office Branch (office_branch_id -> office_branches.name).
        $todayOfficeLabel = '';
        if ($todayFirstLog) {
            if (!empty($todayFirstLog['client_site_name'])) {
                $todayOfficeLabel = trim((string) $todayFirstLog['client_site_name']);
            } elseif (!empty($todayFirstLog['office_branch_id'])) {
                foreach ($branches as $brItem) {
                    if ((int) $brItem['id'] === (int) $todayFirstLog['office_branch_id']) {
                        $todayOfficeLabel = trim((string) $brItem['name']);
                        break;
                    }
                }
            }
        }
        if ($todayOfficeLabel === '') {
            $todayOfficeLabel = trim((string) ($empProfile['branch_name'] ?? '')) ?: 'The Premium Homes Ltd';
        }

        $todaySummary = [
            'date_label'    => date('D, d M Y'),
            'workplace'     => $todayOfficeLabel,
            'has_in'        => $tHasIn,
            'has_out'       => $tHasOut,
            'in_time'       => $tHasIn ? $tRawIn : null,
            'out_time'      => $tHasOut ? $tRawOut : null,
            'in_ts'         => $tInTs,
            'is_live'       => $tIsLive,
            'worked_mins'   => $tWorkedMins,
            'expected_mins' => in_array($tStatus, ['Off Day', 'Holiday', 'On Leave'], true) ? 0 : 540,
            'status'        => $tStatus,
            'late_by'       => trim((string) ($todayAttRow['late_by'] ?? '')),
        ];

        // Tab 3 & 4: My Submitted Requests + Team Approvals Waiting on Me (Step 1 Boss + Step 2 HR)
        $myLeaves   = $empId > 0 ? $this->fetchAll("SELECT l.*, lt.name AS leave_type_name FROM employee_leaves l LEFT JOIN leave_types lt ON lt.id = l.leave_type_id WHERE l.employee_id = ? ORDER BY l.start_date DESC, l.id DESC LIMIT 200", 'i', [$empId]) : [];
        $myLates    = $empId > 0 ? $this->fetchAll("SELECT * FROM emp_late_approvals WHERE employee_id = ? ORDER BY id DESC LIMIT 40", 'i', [$empId]) : [];
        $myManuals  = $empId > 0 ? $this->fetchAll("SELECT * FROM hrm_manual_attendance_requests WHERE employee_id = ? ORDER BY id DESC LIMIT 40", 'i', [$empId]) : [];

        // Index employee's own late excuses by date so Daily Attendance table can show inline Apply Late button or live status
        $myLateByDate = [];
        foreach ($myLates as $ml) {
            $dKey = substr((string) ($ml['attendance_date'] ?? ''), 0, 10);
            if ($dKey !== '' && !isset($myLateByDate[$dKey])) {
                $myLateByDate[$dKey] = $ml;
            }
        }

        // Step-1 Line Manager / Dept Head / Chain Approver pending queue
        $bossLeaves = $uid > 0 ? $this->fetchAll("
            SELECT l.*, e.full_name, lt.name AS leave_type_name
            FROM employee_leaves l
            INNER JOIN employees e ON e.id = l.employee_id
            LEFT JOIN leave_types lt ON lt.id = l.leave_type_id
            WHERE l.employee_id != ?
              AND LOWER(COALESCE(l.supervisor_status,'pending')) = 'pending'
              AND LOWER(COALESCE(l.approval_status,'pending')) = 'pending'
              AND l.cancelled_at IS NULL
              AND (l.reporting_user_id = ? OR e.reporting_user_id = ? OR e.dept_head_user_id = ?
                   OR EXISTS (SELECT 1 FROM hrm_employee_approvers a WHERE a.employee_id = e.id AND a.approver_user_id = ? AND a.is_active = 1))
            ORDER BY l.id DESC LIMIT 30
        ", 'iiiii', [$empId, $uid, $uid, $uid, $uid]) : [];

        $bossLates = $uid > 0 ? $this->fetchAll("
            SELECT la.*, e.full_name
            FROM emp_late_approvals la
            INNER JOIN employees e ON e.id = la.employee_id
            WHERE la.employee_id != ?
              AND LOWER(COALESCE(la.supervisor_status,'pending')) = 'pending'
              AND LOWER(COALESCE(la.approval_status,'pending')) = 'pending'
              AND la.cancelled_at IS NULL
              AND (la.reporting_user_id = ? OR e.reporting_user_id = ? OR e.dept_head_user_id = ?
                   OR EXISTS (SELECT 1 FROM hrm_employee_approvers a WHERE a.employee_id = e.id AND a.approver_user_id = ? AND a.is_active = 1))
            ORDER BY la.id DESC LIMIT 30
        ", 'iiiii', [$empId, $uid, $uid, $uid, $uid]) : [];

        $bossManuals = $uid > 0 ? $this->fetchAll("
            SELECT m.*, e.full_name
            FROM hrm_manual_attendance_requests m
            INNER JOIN employees e ON e.id = m.employee_id
            WHERE m.employee_id != ?
              AND LOWER(COALESCE(m.supervisor_status,'pending')) = 'pending'
              AND LOWER(COALESCE(m.final_status,'pending')) = 'pending'
              AND (m.reporting_user_id = ? OR e.reporting_user_id = ? OR e.dept_head_user_id = ?
                   OR EXISTS (SELECT 1 FROM hrm_employee_approvers a WHERE a.employee_id = e.id AND a.approver_user_id = ? AND a.is_active = 1))
            ORDER BY m.id DESC LIMIT 30
        ", 'iiiii', [$empId, $uid, $uid, $uid, $uid]) : [];

        // Step-2 HR Final Approval Queue (for HR / Admin users)
        $canHrApprove = \hrmV2IsSuperAdmin() || \hrmV2Can(['HRM V2: Leave & Late Approve', 'HRM V2: HR Approval Hub']);
        $hrLeaves = $canHrApprove ? $this->fetchAll("
            SELECT l.*, e.full_name, lt.name AS leave_type_name
            FROM employee_leaves l
            INNER JOIN employees e ON e.id = l.employee_id
            LEFT JOIN leave_types lt ON lt.id = l.leave_type_id
            WHERE LOWER(COALESCE(l.hr_status,'pending')) = 'pending'
              AND LOWER(COALESCE(l.approval_status,'pending')) = 'pending'
              AND l.cancelled_at IS NULL
              AND (LOWER(COALESCE(l.supervisor_status,'')) IN ('approved','n/a') OR COALESCE(l.reporting_user_id, 0) = 0)
            ORDER BY l.id DESC LIMIT 30
        ") : [];
        $hrLates = $canHrApprove ? $this->fetchAll("
            SELECT la.*, e.full_name
            FROM emp_late_approvals la
            INNER JOIN employees e ON e.id = la.employee_id
            WHERE LOWER(COALESCE(la.hr_status,'pending')) = 'pending'
              AND LOWER(COALESCE(la.approval_status,'pending')) = 'pending'
              AND la.cancelled_at IS NULL
              AND (LOWER(COALESCE(la.supervisor_status,'')) IN ('approved','n/a') OR COALESCE(la.reporting_user_id, 0) = 0)
            ORDER BY la.id DESC LIMIT 30
        ") : [];
        $hrManuals = $canHrApprove ? $this->fetchAll("
            SELECT m.*, e.full_name
            FROM hrm_manual_attendance_requests m
            INNER JOIN employees e ON e.id = m.employee_id
            WHERE LOWER(COALESCE(m.hr_status,'pending')) = 'pending'
              AND LOWER(COALESCE(m.final_status,'pending')) = 'pending'
              AND (LOWER(COALESCE(m.supervisor_status,'')) IN ('approved','n/a') OR COALESCE(m.reporting_user_id, 0) = 0)
            ORDER BY m.id DESC LIMIT 30
        ") : [];

        $pendingCount = count($bossLeaves) + count($bossLates) + count($bossManuals) + count($hrLeaves) + count($hrLates) + count($hrManuals);

        // Tab 5: My Payslips
        $myPayslips = $empId > 0 ? $this->fetchAll("SELECT p.*, pp.name AS batch_name FROM payslips p LEFT JOIN payroll_projects pp ON pp.id=p.payroll_project_id WHERE p.employee_id = ? ORDER BY p.id DESC LIMIT 36", 'i', [$empId]) : [];

        $this->renderV2('attendance/self_service', [
            'page_title'        => 'HRM V2 - My Personal Attendance, Mobile GPS Punch & Leave Hub',
            'empId'             => $empId,
            'empProfile'        => $empProfile,
            'weeklyOff'         => $weeklyOff,
            'branches'          => $branches,
            'leaveTypes'        => $leaveTypes,
            'myBalances'        => $myBalances,
            'hasPunchedInToday' => $hasPunchedInToday,
            'todayPunches'      => $todayPunches,
            'mealInfo'          => $mealInfo,
            'activeTab'         => $activeTab,
            'fromDate'          => $fromDate,
            'toDate'            => $toDate,
            'myDailyAtt'        => $myDailyAtt,
            'myPunches'         => $myPunches,
            'punchesByDate'     => $punchesByDate,
            'myLateByDate'      => $myLateByDate,
            'reportStats'       => $reportStats,
            'monthAnalytics'    => $monthAnalytics,
            'rangeAnalytics'    => $rangeAnalytics,
            'todaySummary'      => $todaySummary,
            'monthLabel'        => $mealCycle['label'],
            'isCustomDateSearch'=> $isCustomDateSearch,
            'myLeaves'          => $myLeaves,
            'myLates'           => $myLates,
            'myManuals'         => $myManuals,
            'bossLeaves'        => $bossLeaves,
            'bossLates'         => $bossLates,
            'bossManuals'       => $bossManuals,
            'canHrApprove'      => $canHrApprove,
            'hrLeaves'          => $hrLeaves,
            'hrLates'           => $hrLates,
            'hrManuals'         => $hrManuals,
            'pendingCount'      => $pendingCount,
            'myPayslips'        => $myPayslips,
        ]);
    }

    public function storeGpsPunch(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        if ($empId <= 0) {
            $this->flash('error', 'No employee profile linked to your user account.');
            $this->redirect('hrm-v2/self-service');
        }
        $type     = ($_POST['punch_type'] ?? 'CHECK_IN') === 'CHECK_OUT' ? 'CHECK_OUT' : 'CHECK_IN';
        $lat      = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
        $lng      = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
        $plusCode = trim($_POST['gps_plus_code'] ?? '');
        $branchId = (int) ($_POST['office_branch_id'] ?? 0) ?: null;
        $siteName = trim($_POST['client_site_name'] ?? '');
        $loc      = $siteName !== '' ? $siteName : trim($_POST['location_label'] ?? 'Mobile GPS Punch');
        $rem      = trim($_POST['remarks'] ?? '');
        $now      = date('Y-m-d H:i:s');
        $today    = date('Y-m-d');

        // Geofence verification if an Office Branch with enforce flag is selected
        $isGeofenceValid = 1;
        if ($branchId && $lat !== null && $lng !== null) {
            $br = $this->fetchOne("SELECT name, latitude, longitude, geofence_radius_m, require_geofence FROM office_branches WHERE id = ? LIMIT 1", 'i', [$branchId]);
            if ($br && !empty($br['latitude']) && !empty($br['longitude'])) {
                $dist = $this->haversineMeters($lat, $lng, (float) $br['latitude'], (float) $br['longitude']);
                $maxR = max(50, (int) ($br['geofence_radius_m'] ?? 200));
                if ($dist > $maxR) {
                    $isGeofenceValid = 0;
                    if (!empty($br['require_geofence'])) {
                        $this->flash('error', 'Outside geofence for ' . $br['name'] . ' (' . round($dist) . 'm away, allowed ' . $maxR . 'm). Select "Other Office / Field Visit" if off-site.');
                        $this->redirect('hrm-v2/self-service');
                    }
                }
            }
        }

        // Save camera selfie photo to disk (either base64 snapshot or file upload)
        $photoPath = $this->saveDataUrlMedia($_POST['photo_data'] ?? null, 'selfie_emp' . $empId, [
            'image/jpeg' => 'jpg',
            'image/jpg'  => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ], 5 * 1024 * 1024);

        if (!$photoPath && !empty($_FILES['photo_file']['name']) && ($_FILES['photo_file']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['photo_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && (int) $_FILES['photo_file']['size'] <= 5 * 1024 * 1024) {
                $dir = dirname(__DIR__, 3) . '/public/uploads/hrm_v2_punches';
                if (!is_dir($dir)) @mkdir($dir, 0775, true);
                $fn = 'selfie_emp' . $empId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (@move_uploaded_file($_FILES['photo_file']['tmp_name'], $dir . '/' . $fn)) {
                    $photoPath = 'public/uploads/hrm_v2_punches/' . $fn;
                }
            }
        }

        // Save voice note to disk (optional)
        $voicePath = $this->saveDataUrlMedia($_POST['voice_data'] ?? null, 'voice_emp' . $empId, [
            'audio/webm' => 'webm',
            'audio/ogg'  => 'ogg',
            'audio/mp4'  => 'm4a',
            'audio/mpeg' => 'mp3',
            'audio/wav'  => 'wav',
        ], 4 * 1024 * 1024);

        $this->execute(
            "INSERT INTO hrm_attendance_punch_logs (employee_id, office_branch_id, punch_time, punch_date, punch_type, source, latitude, longitude, gps_plus_code, client_site_name, location_label, photo_path, voice_note_path, is_geofence_valid, remarks) VALUES (?,?,?,?,?,'MOBILE_GPS',?,?,?,?,?,?,?,?,?)",
            'iisssddsssssis',
            [$empId, $branchId, $now, $today, $type, $lat, $lng, $plusCode, $siteName ?: $loc, $loc, $photoPath, $voicePath, $isGeofenceValid, $rem]
        );

        // Immediately sync into in-house attendances so Dashboards & Reports update live!
        (new \HrmV2AttendanceEngine($this->db))->recalculateForEmployeeDate($empId, $today);

        $this->flash('success', 'Mobile GPS ' . str_replace('_', ' ', $type) . ' recorded at ' . date('h:i A') . ' (' . $loc . ').');
        $this->redirect('hrm-v2/self-service');
    }

    /**
     * Simulate In-House Biometric Device Punch (IN / OUT) for quick self-service verification
     */
    public function simulateDevicePunch(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        if ($empId <= 0) {
            $this->flash('error', 'No employee profile linked to your user account.');
            $this->redirect('hrm-v2/self-service');
        }
        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');
        $cnt   = (int) (($this->fetchOne("SELECT COUNT(*) c FROM hrm_attendance_punch_logs WHERE employee_id = ? AND punch_date = ?", 'is', [$empId, $today])['c']) ?? 0);
        $type  = $cnt > 0 ? 'CHECK_OUT' : 'CHECK_IN';
        $brId  = (int) ($this->currentUser['employee']['office_branch_id'] ?? 0) ?: null;
        $label = 'Head Office Biometric Device';

        $this->execute(
            "INSERT INTO hrm_attendance_punch_logs (employee_id, office_branch_id, punch_time, punch_date, punch_type, source, client_site_name, location_label, is_geofence_valid, remarks) VALUES (?,?,?,?,?,'BIOMETRIC_DEVICE',?,?,1,'Simulated Device Punch')",
            'iisssss',
            [$empId, $brId, $now, $today, $type, $label, $label]
        );
        (new \HrmV2AttendanceEngine($this->db))->recalculateForEmployeeDate($empId, $today);

        $this->flash('success', 'Device Punch (' . str_replace('_', ' ', $type) . ') recorded at ' . date('h:i A') . '.');
        $this->redirect('hrm-v2/self-service');
    }

    public function exportSelfCsv(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        $from  = $this->sanitizeDate($_GET['from_date'] ?? null, date('Y-m-01'));
        $to    = $this->sanitizeDate($_GET['to_date'] ?? null, date('Y-m-d'));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="my_attendance_' . $from . '_to_' . $to . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Employee', 'Department', 'Shift', 'First In', 'Last Out', 'Working Hours', 'Status']);
        if ($empId > 0) {
            $rows = $this->fetchAll("SELECT attendance_date, employee_name, department_name, shift_group_name, first_logged_time, last_logged_time, total_hour, is_present, is_late, is_absent, is_leave, is_offday, is_holiday FROM attendances WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? ORDER BY attendance_date DESC", 'iss', [$empId, $from, $to]);
            foreach ($rows as $r) {
                $st = !empty($r['is_holiday']) ? 'Holiday' : (!empty($r['is_offday']) ? 'Off Day' : (!empty($r['is_leave']) ? 'Leave' : (!empty($r['is_late']) ? 'Late' : (!empty($r['is_present']) ? 'Present' : 'Absent'))));
                fputcsv($out, [$r['attendance_date'], $r['employee_name'], $r['department_name'], $r['shift_group_name'], $r['first_logged_time'], $r['last_logged_time'], $r['total_hour'], $st]);
            }
        }
        fclose($out);
        exit;
    }

    private function uploadRequestAttachment(string $fieldName, string $prefix): ?string
    {
        if (empty($_FILES[$fieldName]['name']) || ($_FILES[$fieldName]['error'] ?? 1) !== UPLOAD_ERR_OK) {
            return null;
        }
        $size = (int) ($_FILES[$fieldName]['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo((string) $_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }
        $dir = __DIR__ . '/../../../public/uploads/hrm_v2_requests';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $fileName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (@move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dir . '/' . $fileName)) {
            return 'public/uploads/hrm_v2_requests/' . $fileName;
        }
        return null;
    }

    public function applyLeave(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        if ($empId <= 0) { $this->flash('error', 'No linked employee profile.'); $this->redirect('hrm-v2/self-service'); }

        $ltId   = (int) ($_POST['leave_type_id'] ?? 0);
        $sDate  = $this->sanitizeDate($_POST['start_date'] ?? null, date('Y-m-d'));
        $eDate  = $this->sanitizeDate($_POST['end_date'] ?? null, $sDate);
        $dType  = ($_POST['day_type'] ?? 'full') === 'half' ? 'half' : 'full';
        $slot   = $dType === 'half' ? trim($_POST['half_day_slot'] ?? 'First Half') : null;
        $reason = trim($_POST['reason'] ?? '');
        if ($ltId <= 0 || $reason === '') {
            $this->flash('error', 'Leave type and reason are required.');
            $this->redirect('hrm-v2/self-service');
        }
        $days    = $dType === 'half' ? 0.5 : max(1, (int) ((strtotime($eDate) - strtotime($sDate)) / 86400) + 1);
        $repUid  = $this->resolveFirstApproverUserId($empId);
        $supInit = $repUid ? 'Pending' : 'N/A';
        $attPath = $this->uploadRequestAttachment('attachment', 'leave_emp' . $empId);

        $this->execute(
            "INSERT INTO employee_leaves (employee_id, reporting_user_id, leave_type_id, start_date, end_date, requested_days, approved_days, day_type, half_day_slot, approval_status, supervisor_status, hr_status, reason, attachment_path, created_at, updated_at) VALUES (?,?,?,?,?,?,0,?,?,'Pending',?,'Pending',?,?,NOW(),NOW())",
            'iiissdsssss',
            [$empId, $repUid, $ltId, $sDate, $eDate, $days, $dType, $slot, $supInit, $reason, $attPath]
        );
        $this->flash('success', 'Leave application submitted for 2-step approval (Step 1: Line Manager -> Step 2: HR).');
        $this->redirect('hrm-v2/self-service?tab=history');
    }

    public function applyLate(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        if ($empId <= 0) { $this->flash('error', 'No linked employee profile.'); $this->redirect('hrm-v2/self-service'); }

        $date    = $this->sanitizeDate($_POST['attendance_date'] ?? null, date('Y-m-d'));
        $rType   = trim($_POST['reason_type'] ?? 'Traffic / Commute');
        $desc    = trim($_POST['reason_description'] ?? '');
        $repUid  = $this->resolveFirstApproverUserId($empId);
        $supInit = $repUid ? 'Pending' : 'N/A';
        $attPath = $this->uploadRequestAttachment('attachment', 'late_emp' . $empId);

        $this->execute(
            "INSERT INTO emp_late_approvals (employee_id, attendance_date, reason_type, reason_description, attachment_path, reporting_user_id, supervisor_status, hr_status, approval_status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,'Pending','Pending',NOW(),NOW())",
            'issssis',
            [$empId, $date, $rType, $desc, $attPath, $repUid, $supInit]
        );
        $this->flash('success', 'Late excuse request submitted for 2-step approval (Step 1: Line Manager -> Step 2: HR).');
        $this->redirect('hrm-v2/self-service');
    }

    public function applyManual(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        if ($empId <= 0) { $this->flash('error', 'No linked employee profile.'); $this->redirect('hrm-v2/self-service'); }

        $date    = $this->sanitizeDate($_POST['attendance_date'] ?? null, date('Y-m-d'));
        $inT     = trim($_POST['requested_in_time'] ?? '09:30');
        $outT    = trim($_POST['requested_out_time'] ?? '18:30');
        $rType   = trim($_POST['request_type'] ?? 'Missed Punch');
        $reason  = trim($_POST['reason'] ?? '');
        $repUid  = $this->resolveFirstApproverUserId($empId);
        $supInit = $repUid ? 'Pending' : 'N/A';
        $attPath = $this->uploadRequestAttachment('attachment', 'manual_emp' . $empId);

        $this->execute(
            "INSERT INTO hrm_manual_attendance_requests (employee_id, attendance_date, requested_in_time, requested_out_time, request_type, reason, attachment_path, reporting_user_id, supervisor_status) VALUES (?,?,?,?,?,?,?,?,?)",
            'issssssis',
            [$empId, $date, $inT, $outT, $rType, $reason, $attPath, $repUid, $supInit]
        );
        $this->flash('success', 'Manual attendance correction submitted for 2-step approval (Step 1: Line Manager -> Step 2: HR).');
        $this->redirect('hrm-v2/self-service?tab=history');
    }

    /**
     * Public API endpoint for ZKTeco / Biometric Hardware Push (authenticated via device push_token)
     */
    public function biometricPushApi(): void
    {
        $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $serial = trim($payload['serial_number'] ?? '');
        $token  = trim($payload['push_token'] ?? ($_SERVER['HTTP_X_DEVICE_TOKEN'] ?? ''));
        $empCode = trim($payload['employee_code'] ?? '');
        $punchTime = trim($payload['punch_time'] ?? date('Y-m-d H:i:s'));

        $dev = $this->fetchOne("SELECT id FROM hrm_biometric_devices WHERE serial_number = ? AND push_token = ? AND status = 'Active' LIMIT 1", 'ss', [$serial, $token]);
        if (!$dev) {
            $this->json(['success' => false, 'message' => 'Unauthorized biometric device credentials.'], 401);
        }
        $emp = $this->fetchOne("SELECT id FROM employees WHERE (employee_id = ? OR smart_employee_code = ?) AND deleted_at IS NULL LIMIT 1", 'ss', [$empCode, $empCode]);
        if (!$emp) {
            $this->json(['success' => false, 'message' => 'Employee code not matched.'], 404);
        }
        $pDate = date('Y-m-d', strtotime($punchTime));
        $this->execute("INSERT INTO hrm_attendance_punch_logs (employee_id, device_id, punch_time, punch_date, punch_type, source) VALUES (?,?,?,?,'BIOMETRIC','HARDWARE_PUSH')", 'iiss', [(int) $emp['id'], (int) $dev['id'], $punchTime, $pDate]);
        $this->execute("UPDATE hrm_biometric_devices SET last_sync_at = NOW() WHERE id = ?", 'i', [(int) $dev['id']]);
        (new \HrmV2AttendanceEngine($this->db))->recalculateForEmployeeDate((int) $emp['id'], $pDate);
        $this->json(['success' => true, 'message' => 'Punch logged & attendance updated.']);
    }
}
