<?php

namespace HrmV2;

class MasterController extends BaseHrmV2Controller
{
    public const WEEKDAYS = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    public function index(): void
    {
        $this->requirePerm('HRM V2: Masters Manage');
        $allowedTabs = ['branches', 'departments', 'designations', 'shifts', 'holidays', 'leave_types', 'leave_policies', 'weekly_offs'];
        $tab = $_GET['tab'] ?? 'branches';
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'branches';
        }

        $data = [
            'page_title'     => 'HRM V2 - Organization & Policy Masters',
            'tab'            => $tab,
            'weekdays'       => self::WEEKDAYS,
            'branches'       => $this->fetchAll("SELECT * FROM office_branches ORDER BY id DESC"),
            'departments'    => $this->fetchAll("SELECT d.*, p.name AS parent_name FROM departments d LEFT JOIN departments p ON p.id = d.parent_id ORDER BY d.name ASC"),
            'designations'   => $this->fetchAll("SELECT dg.*, d.name AS dept_name FROM designations dg LEFT JOIN departments d ON d.id = dg.department_id ORDER BY dg.name ASC"),
            'shifts'         => $this->fetchAll("SELECT * FROM shifts ORDER BY id DESC"),
            'holidays'       => $this->fetchAll("SELECT h.*, d.name AS dept_name FROM holidays h LEFT JOIN departments d ON d.id = h.department_id ORDER BY h.start_date DESC"),
            'leaveTypes'     => $this->fetchAll("SELECT * FROM leave_types ORDER BY id ASC"),
            'leavePolicies'  => $this->fetchAll("SELECT * FROM leave_policies ORDER BY id DESC"),
            'weeklyOffs'     => $this->fetchAll("SELECT w.*, e.full_name, e.employee_id AS emp_code, d.name AS dept_name FROM emp_weekly_day_off w INNER JOIN employees e ON e.id = w.employee_id LEFT JOIN departments d ON d.id = e.department_id ORDER BY w.id DESC"),
            'employees'      => $this->fetchAll("SELECT id, full_name, employee_id FROM employees WHERE deleted_at IS NULL ORDER BY full_name ASC"),
        ];

        $this->renderV2('masters/index', $data);
    }

    public function save(): void
    {
        $this->requirePerm('HRM V2: Masters Manage');
        $entity = $_POST['entity'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        $uid = (int) $this->currentUser['user_id'];

        switch ($entity) {
            case 'branch':
                $name = trim($_POST['name'] ?? '');
                $code = trim($_POST['branch_code'] ?? '');
                $addr = trim($_POST['address'] ?? '');
                $lat  = $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
                $lng  = $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
                $rad  = max(50, (int) ($_POST['geofence_radius_m'] ?? 200));
                $reqG = !empty($_POST['require_geofence']) ? 1 : 0;
                $bio  = trim($_POST['biometric_ip'] ?? '');
                $stat = trim($_POST['status'] ?? 'Active');
                if ($name === '') { $this->flash('error', 'Branch name is required.'); $this->redirect('hrm-v2/masters?tab=branches'); }
                if ($id > 0) {
                    $this->execute("UPDATE office_branches SET name=?, branch_code=?, address=?, latitude=?, longitude=?, geofence_radius_m=?, require_geofence=?, biometric_ip=?, status=?, updated_at=NOW() WHERE id=?", 'sssddiissi', [$name, $code, $addr, $lat, $lng, $rad, $reqG, $bio, $stat, $id]);
                } else {
                    $this->execute("INSERT INTO office_branches (name, branch_code, address, latitude, longitude, geofence_radius_m, require_geofence, biometric_ip, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())", 'sssddiiss', [$name, $code, $addr, $lat, $lng, $rad, $reqG, $bio, $stat]);
                }
                $this->flash('success', 'Office branch saved successfully.');
                $this->redirect('hrm-v2/masters?tab=branches');

            case 'department':
                $name = trim($_POST['name'] ?? '');
                $code = trim($_POST['dept_code'] ?? '');
                $parent = (int) ($_POST['parent_id'] ?? 0) ?: null;
                $stat = trim($_POST['status'] ?? 'Active');
                if ($name === '') { $this->flash('error', 'Department name is required.'); $this->redirect('hrm-v2/masters?tab=departments'); }
                if ($id > 0) {
                    $this->execute("UPDATE departments SET name=?, dept_code=?, parent_id=?, status=?, updated_at=NOW() WHERE id=?", 'ssisi', [$name, $code, $parent, $stat, $id]);
                } else {
                    $this->execute("INSERT INTO departments (name, dept_code, parent_id, status, created_by, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())", 'ssisi', [$name, $code, $parent, $stat, $uid]);
                }
                $this->flash('success', 'Department saved successfully.');
                $this->redirect('hrm-v2/masters?tab=departments');

            case 'designation':
                $name = trim($_POST['name'] ?? '');
                $deptId = (int) ($_POST['department_id'] ?? 0) ?: null;
                $stat = trim($_POST['status'] ?? 'Active');
                if ($name === '') { $this->flash('error', 'Designation name is required.'); $this->redirect('hrm-v2/masters?tab=designations'); }
                if ($id > 0) {
                    $this->execute("UPDATE designations SET name=?, department_id=?, status=?, updated_at=NOW() WHERE id=?", 'sisi', [$name, $deptId, $stat, $id]);
                } else {
                    $this->execute("INSERT INTO designations (name, department_id, status, created_by, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())", 'sisi', [$name, $deptId, $stat, $uid]);
                }
                $this->flash('success', 'Designation saved successfully.');
                $this->redirect('hrm-v2/masters?tab=designations');

            case 'shift':
                $name = trim($_POST['name'] ?? '');
                $start = trim($_POST['start_time'] ?? '09:30:00');
                $end = trim($_POST['end_time'] ?? '18:30:00');
                $grace = max(0, (int) ($_POST['grace_minutes'] ?? 15));
                $half = trim($_POST['half_day_threshold_time'] ?? '13:30:00');
                $minH = (float) ($_POST['min_working_hours'] ?? 8);
                $off = in_array($_POST['default_weekly_off'] ?? 'Friday', self::WEEKDAYS, true) ? $_POST['default_weekly_off'] : 'Friday';
                $stat = trim($_POST['status'] ?? 'Active');
                if ($name === '') { $this->flash('error', 'Shift name is required.'); $this->redirect('hrm-v2/masters?tab=shifts'); }
                if ($id > 0) {
                    $this->execute("UPDATE shifts SET name=?, start_time=?, end_time=?, grace_minutes=?, half_day_threshold_time=?, min_working_hours=?, default_weekly_off=?, status=?, updated_at=NOW() WHERE id=?", 'sssisdssi', [$name, $start, $end, $grace, $half, $minH, $off, $stat, $id]);
                } else {
                    $this->execute("INSERT INTO shifts (name, start_time, end_time, grace_minutes, half_day_threshold_time, min_working_hours, default_weekly_off, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())", 'sssisdss', [$name, $start, $end, $grace, $half, $minH, $off, $stat]);
                }
                $this->flash('success', 'Shift saved successfully.');
                $this->redirect('hrm-v2/masters?tab=shifts');

            case 'holiday':
                $title = trim($_POST['title'] ?? '');
                $sDate = $this->sanitizeDate($_POST['start_date'] ?? null, date('Y-m-d'));
                $eDate = $this->sanitizeDate($_POST['end_date'] ?? null, $sDate);
                $applies = trim($_POST['applies_to'] ?? 'All');
                $deptId = (int) ($_POST['department_id'] ?? 0) ?: null;
                if ($title === '') { $this->flash('error', 'Holiday title is required.'); $this->redirect('hrm-v2/masters?tab=holidays'); }
                if ($id > 0) {
                    $this->execute("UPDATE holidays SET title=?, start_date=?, end_date=?, applies_to=?, department_id=?, updated_at=NOW() WHERE id=?", 'ssssii', [$title, $sDate, $eDate, $applies, $deptId, $id]);
                } else {
                    $this->execute("INSERT INTO holidays (title, start_date, end_date, applies_to, department_id, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())", 'ssssi', [$title, $sDate, $eDate, $applies, $deptId]);
                }
                $this->flash('success', 'Holiday saved successfully.');
                $this->redirect('hrm-v2/masters?tab=holidays');

            case 'leave_type':
                $name = trim($_POST['name'] ?? '');
                $code = strtoupper(trim($_POST['code'] ?? ''));
                $days = max(0, (int) ($_POST['total_days'] ?? 0));
                $paid = !empty($_POST['is_paid']) ? 1 : 0;
                $cf   = !empty($_POST['carry_forward']) ? 1 : 0;
                $mcf  = max(0, (int) ($_POST['max_carry_days'] ?? 0));
                $half = !empty($_POST['allow_half_day']) ? 1 : 0;
                $att  = !empty($_POST['requires_attachment']) ? 1 : 0;
                $minS = max(0, (int) ($_POST['min_service_days'] ?? 0));
                $gen  = trim($_POST['applicable_gender'] ?? 'All');
                $duty = !empty($_POST['is_duty_leave']) ? 1 : 0;
                $act  = !empty($_POST['is_active']) ? 1 : 0;
                if ($name === '') { $this->flash('error', 'Leave type name is required.'); $this->redirect('hrm-v2/masters?tab=leave_types'); }
                if ($id > 0) {
                    $this->execute("UPDATE leave_types SET name=?, code=?, total_days=?, is_paid=?, carry_forward=?, max_carry_days=?, allow_half_day=?, requires_attachment=?, min_service_days=?, applicable_gender=?, is_duty_leave=?, is_active=?, updated_at=NOW() WHERE id=?", 'ssiiiiiiisiii', [$name, $code, $days, $paid, $cf, $mcf, $half, $att, $minS, $gen, $duty, $act, $id]);
                } else {
                    $this->execute("INSERT INTO leave_types (name, code, total_days, is_paid, carry_forward, max_carry_days, allow_half_day, requires_attachment, min_service_days, applicable_gender, is_duty_leave, is_active, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())", 'ssiiiiiiisiii', [$name, $code, $days, $paid, $cf, $mcf, $half, $att, $minS, $gen, $duty, $act, $uid]);
                }
                $this->flash('success', 'Leave type rules saved successfully.');
                $this->redirect('hrm-v2/masters?tab=leave_types');

            case 'leave_type_toggle':
                if ($id > 0) {
                    $newAct = !empty($_POST['is_active']) ? 1 : 0;
                    $this->execute("UPDATE leave_types SET is_active = ?, updated_at = NOW() WHERE id = ?", 'ii', [$newAct, $id]);
                    $this->flash('success', $newAct ? 'Leave type activated.' : 'Leave type deactivated (hidden from balances & leave forms).');
                }
                $this->redirect('hrm-v2/masters?tab=leave_types');

            case 'leave_policy':
                $name = trim($_POST['policy_name'] ?? '');
                $yr   = (int) ($_POST['applicable_year'] ?? date('Y'));
                $sick = max(0, (int) ($_POST['sick_leave_days'] ?? 14));
                $cas  = max(0, (int) ($_POST['casual_leave_days'] ?? 10));
                $lwp  = max(0, (int) ($_POST['lwp_max_days'] ?? 30));
                $desc = trim($_POST['description'] ?? '');
                if ($name === '') { $this->flash('error', 'Policy name is required.'); $this->redirect('hrm-v2/masters?tab=leave_policies'); }
                if ($id > 0) {
                    $this->execute("UPDATE leave_policies SET policy_name=?, applicable_year=?, sick_leave_days=?, casual_leave_days=?, lwp_max_days=?, description=?, updated_at=NOW() WHERE id=?", 'siiiisi', [$name, $yr, $sick, $cas, $lwp, $desc, $id]);
                } else {
                    $this->execute("INSERT INTO leave_policies (policy_name, applicable_year, sick_leave_days, casual_leave_days, lwp_max_days, description, is_active, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,1,?,NOW(),NOW())", 'siiiisi', [$name, $yr, $sick, $cas, $lwp, $desc, $uid]);
                }
                $this->flash('success', 'Leave policy saved successfully.');
                $this->redirect('hrm-v2/masters?tab=leave_policies');

            case 'weekly_off':
                $empId = (int) ($_POST['employee_id'] ?? 0);
                $day = trim($_POST['day_off_name'] ?? 'Friday');
                if ($empId <= 0 || !in_array($day, self::WEEKDAYS, true)) {
                    $this->flash('error', 'Please select a valid employee and weekly off day (Saturday to Friday).');
                    $this->redirect('hrm-v2/masters?tab=weekly_offs');
                }
                $existing = $this->fetchOne("SELECT id FROM emp_weekly_day_off WHERE employee_id = ? LIMIT 1", 'i', [$empId]);
                if ($existing) {
                    $this->execute("UPDATE emp_weekly_day_off SET day_off_name = ?, updated_at = NOW() WHERE id = ?", 'si', [$day, (int) $existing['id']]);
                } else {
                    $this->execute("INSERT INTO emp_weekly_day_off (employee_id, day_off_name, created_at, updated_at) VALUES (?, ?, NOW(), NOW())", 'is', [$empId, $day]);
                }
                $this->flash('success', 'Employee weekly off updated to ' . $day . '.');
                $this->redirect('hrm-v2/masters?tab=weekly_offs');
        }

        $this->redirect('hrm-v2/masters');
    }

    public function delete(): void
    {
        $this->requirePerm('HRM V2: Masters Manage');
        $entity = $_POST['entity'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $entity === 'leave_type') {
            $usedCnt = (int) ($this->fetchOne("SELECT COUNT(*) c FROM employee_leaves WHERE leave_type_id = ?", 'i', [$id])['c'] ?? 0);
            if ($usedCnt > 0) {
                $this->flash('error', "Cannot delete: {$usedCnt} historical leave record(s) use this leave type. Use Deactivate instead.");
                $this->redirect('hrm-v2/masters?tab=leave_types');
            }
            $this->execute("DELETE FROM employee_leave_balances WHERE leave_type_id = ?", 'i', [$id]);
            $this->execute("DELETE FROM leave_types WHERE id = ?", 'i', [$id]);
            $this->flash('success', 'Unused leave type and its empty balance rows deleted successfully.');
            $this->redirect('hrm-v2/masters?tab=leave_types');
        }
        $tableMap = [
            'holiday'      => ['table' => 'holidays', 'tab' => 'holidays'],
            'weekly_off'   => ['table' => 'emp_weekly_day_off', 'tab' => 'weekly_offs'],
            'leave_policy' => ['table' => 'leave_policies', 'tab' => 'leave_policies'],
        ];
        if ($id > 0 && isset($tableMap[$entity])) {
            $t = $tableMap[$entity]['table'];
            $this->execute("DELETE FROM `{$t}` WHERE id = ?", 'i', [$id]);
            $this->flash('success', 'Record deleted successfully.');
            $this->redirect('hrm-v2/masters?tab=' . $tableMap[$entity]['tab']);
        }
        $this->flash('error', 'Delete is restricted for protected master records.');
        $this->redirect('hrm-v2/masters');
    }
}
