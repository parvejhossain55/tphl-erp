<?php

namespace HrmV2;

class EmployeeController extends BaseHrmV2Controller
{
    public function index(): void
    {
        $this->requirePerm(['HRM V2: Employee View', 'HRM V2: Employee Manage']);

        $search = trim($_GET['q'] ?? '');
        $deptId = (int) ($_GET['department_id'] ?? 0);
        $statusFilter = strtolower(trim($_GET['status_filter'] ?? ($_GET['status'] ?? '')));
        $allowedFilters = ['active', 'inactive', 'recent_join', 'recent_resign'];
        if (!in_array($statusFilter, $allowedFilters, true)) {
            $statusFilter = '';
        }

        $monthFilter = trim($_GET['month'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
            $monthFilter = '';
        }
        $displayMonth = $monthFilter !== '' ? $monthFilter : date('Y-m');
        $startOfMonth = date('Y-m-01', strtotime($displayMonth . '-01'));
        $endOfMonth   = date('Y-m-t', strtotime($displayMonth . '-01'));

        $baseConds = ["1=1"];
        $baseTypes = '';
        $baseParams = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $baseConds[] = "(e.full_name LIKE ? OR e.employee_id LIKE ? OR e.smart_employee_code LIKE ? OR e.phone LIKE ? OR e.email LIKE ?)";
            $baseTypes .= 'sssss';
            array_push($baseParams, $like, $like, $like, $like, $like);
        }
        if ($deptId > 0) {
            $baseConds[] = "e.department_id = ?";
            $baseTypes .= 'i';
            $baseParams[] = $deptId;
        }
        $baseWhere = implode(' AND ', $baseConds);

        $statsRow = $this->fetchOne("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN LOWER(IFNULL(e.employee_status, '')) = 'active' THEN 1 ELSE 0 END) AS active_cnt,
                SUM(CASE WHEN LOWER(IFNULL(e.employee_status, '')) IN ('inactive', 'terminated') THEN 1 ELSE 0 END) AS inactive_cnt,
                SUM(CASE WHEN e.joining_date >= ? AND e.joining_date <= ? THEN 1 ELSE 0 END) AS recent_join_cnt,
                SUM(CASE WHEN e.resign_date >= ? AND e.resign_date <= ? THEN 1 ELSE 0 END) AS recent_resign_cnt
            FROM employees e
            WHERE {$baseWhere}
        ", 'ssss' . $baseTypes, array_merge([$startOfMonth, $endOfMonth, $startOfMonth, $endOfMonth], $baseParams)) ?: [];

        $stats = [
            'total'         => (int) ($statsRow['total'] ?? 0),
            'active'        => (int) ($statsRow['active_cnt'] ?? 0),
            'inactive'      => (int) ($statsRow['inactive_cnt'] ?? 0),
            'recent_join'   => (int) ($statsRow['recent_join_cnt'] ?? 0),
            'recent_resign' => (int) ($statsRow['recent_resign_cnt'] ?? 0),
        ];

        $conds = $baseConds;
        $types = $baseTypes;
        $params = $baseParams;

        if ($statusFilter === 'active') {
            $conds[] = "LOWER(IFNULL(e.employee_status, '')) = 'active'";
        } elseif ($statusFilter === 'inactive') {
            $conds[] = "LOWER(IFNULL(e.employee_status, '')) IN ('inactive', 'terminated')";
        } elseif ($statusFilter === 'recent_join') {
            $conds[] = "e.joining_date >= ? AND e.joining_date <= ?";
            $types .= 'ss';
            array_push($params, $startOfMonth, $endOfMonth);
        } elseif ($statusFilter === 'recent_resign') {
            $conds[] = "e.resign_date >= ? AND e.resign_date <= ?";
            $types .= 'ss';
            array_push($params, $startOfMonth, $endOfMonth);
        }

        $where = implode(' AND ', $conds);
        $employees = $this->fetchAll("
            SELECT e.id, e.full_name, e.employee_id, e.smart_employee_code, e.phone, e.email,
                   e.joining_date, e.resign_date, e.employee_status, e.employee_type, e.is_dept_head, e.is_team_leader,
                   e.gross_salary, e.nid, e.account_number, e.photo,
                   COALESCE(d.name, 'Unassigned') AS dept_name,
                   COALESCE(dg.name, '') AS desig_name,
                   COALESCE(b.name, e.office_branch, '') AS branch_name,
                   COALESCE(s.name, '') AS shift_name,
                   lu.id AS linked_user_id,
                   lu.email AS login_email,
                   lu.user_name AS login_username,
                   r1.name AS login_role_name,
                   (SELECT COUNT(*) FROM hrm_employee_approvers a WHERE a.employee_id = e.id AND a.is_active = 1) AS approver_steps
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            LEFT JOIN office_branches b ON b.id = e.office_branch_id
            LEFT JOIN shifts s ON s.id = e.shift_id
            LEFT JOIN users lu ON lu.id = COALESCE(
                NULLIF(e.user_id, 0),
                (SELECT u2.id FROM users u2 WHERE u2.employee_id = e.id ORDER BY u2.id DESC LIMIT 1),
                (SELECT u3.id FROM users u3 WHERE e.email IS NOT NULL AND e.email != '' AND u3.email = e.email ORDER BY u3.id DESC LIMIT 1)
            )
            LEFT JOIN roles r1 ON r1.id = lu.role_id
            WHERE {$where}
            ORDER BY e.id DESC
        ", $types, $params);

        $departments = $this->fetchAll("SELECT id, name FROM departments ORDER BY name ASC");

        $this->renderV2('employees/index', [
            'page_title'   => 'HRM V2 - Employee Directory & Smart ID',
            'employees'    => $employees,
            'departments'  => $departments,
            'search'       => $search,
            'deptId'       => $deptId,
            'statusFilter' => $statusFilter,
            'monthFilter'  => $monthFilter,
            'displayMonth' => $displayMonth,
            'stats'        => $stats,
            'canManage'    => \hrmV2Can('HRM V2: Employee Manage'),
        ]);
    }

    public function form($id = 0): void
    {
        $this->requirePerm('HRM V2: Employee Manage');
        $id = (int) $id;
        $employee = null;
        $linkedUser = null;
        $approvers = [];
        $empSalaryMap = [];

        if ($id > 0) {
            $employee = $this->fetchOne("SELECT * FROM employees WHERE id = ? LIMIT 1", 'i', [$id]);
            if (!$employee) {
                $this->flash('error', 'Employee not found.');
                $this->redirect('hrm-v2/employees');
            }
            $approvers = $this->fetchAll("SELECT * FROM hrm_employee_approvers WHERE employee_id = ? AND is_active = 1 ORDER BY step_order ASC", 'i', [$id]);
            if (!empty($employee['user_id'])) {
                $linkedUser = $this->fetchOne("SELECT id, user_name, email, role_id, secondary_role_id, primary_role_id, team_id, (password IS NOT NULL AND password != '') AS has_password FROM users WHERE id = ? LIMIT 1", 'i', [(int) $employee['user_id']]);
            }
            if (!$linkedUser) {
                $linkedUser = $this->fetchOne("SELECT id, user_name, email, role_id, secondary_role_id, primary_role_id, team_id, (password IS NOT NULL AND password != '') AS has_password FROM users WHERE employee_id = ? ORDER BY id DESC LIMIT 1", 'i', [$id]);
            }
            if (!$linkedUser && !empty($employee['email'])) {
                $linkedUser = $this->fetchOne("SELECT id, user_name, email, role_id, secondary_role_id, primary_role_id, team_id, (password IS NOT NULL AND password != '') AS has_password FROM users WHERE email = ? ORDER BY id DESC LIMIT 1", 's', [$employee['email']]);
            }
            $salRows = $this->fetchAll("SELECT payslip_item_id, amount FROM employee_salary_items WHERE employee_id = ?", 'i', [$id]);
            foreach ($salRows as $sr) {
                $empSalaryMap[(int) $sr['payslip_item_id']] = $sr['amount'];
            }
        }

        $this->renderV2('employees/form', [
            'page_title'   => $id > 0 ? 'HRM V2 - Edit Employee' : 'HRM V2 - Onboard New Employee',
            'employee'     => $employee,
            'linkedUser'   => $linkedUser,
            'approvers'    => $approvers,
            'empSalaryMap' => $empSalaryMap,
            'branches'     => $this->fetchAll("SELECT id, name, branch_code FROM office_branches ORDER BY name ASC"),
            'departments'  => $this->fetchAll("SELECT id, name, dept_code, parent_id FROM departments ORDER BY name ASC"),
            'designations' => $this->fetchAll("SELECT dg.id, dg.name, dg.department_id, COALESCE(d.name,'General') AS dept_name FROM designations dg LEFT JOIN departments d ON d.id = dg.department_id ORDER BY dg.name ASC"),
            'teams'        => $this->fetchAll("SELECT id, name FROM teams ORDER BY name ASC"),
            'roles'        => $this->fetchAll("SELECT id, name FROM roles ORDER BY name ASC"),
            'shifts'       => $this->fetchAll("SELECT id, name, start_time, end_time FROM shifts ORDER BY name ASC"),
            'policies'     => $this->fetchAll("SELECT id, policy_name, applicable_year FROM leave_policies ORDER BY id DESC"),
            'payslipItems' => $this->fetchAll("SELECT id, name, type, percentage FROM payslip_items ORDER BY id ASC"),
            'users'        => $this->fetchAll("SELECT id, full_name, user_name FROM users ORDER BY full_name ASC"),
        ]);
    }

    public function show($id): void
    {
        $this->requirePerm(['HRM V2: Employee View', 'HRM V2: Employee Manage']);
        $id = (int) $id;
        $emp = $this->fetchOne("
            SELECT e.*, COALESCE(d.name,'Unassigned') AS dept_name, COALESCE(dg.name,'') AS desig_name,
                   COALESCE(b.name, e.office_branch, '') AS branch_name, COALESCE(s.name,'') AS shift_name,
                   COALESCE(t.name,'') AS team_name,
                   u1.full_name AS reporting_name, u2.full_name AS dept_head_name, u3.full_name AS hr_approver_name,
                   lu.id AS linked_user_id, lu.email AS login_email, lu.user_name AS login_username,
                   (lu.password IS NOT NULL AND lu.password != '') AS login_has_password,
                   r1.name AS primary_role_name, r2.name AS secondary_role_name
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            LEFT JOIN office_branches b ON b.id = e.office_branch_id
            LEFT JOIN shifts s ON s.id = e.shift_id
            LEFT JOIN teams t ON t.id = e.team_id
            LEFT JOIN users u1 ON u1.id = e.reporting_user_id
            LEFT JOIN users u2 ON u2.id = e.dept_head_user_id
            LEFT JOIN users u3 ON u3.id = e.hr_approver_user_id
            LEFT JOIN users lu ON lu.id = COALESCE(
                NULLIF(e.user_id, 0),
                (SELECT u_m.id FROM users u_m WHERE u_m.employee_id = e.id ORDER BY u_m.id DESC LIMIT 1),
                (SELECT u_e.id FROM users u_e WHERE e.email IS NOT NULL AND e.email != '' AND u_e.email = e.email ORDER BY u_e.id DESC LIMIT 1)
            )
            LEFT JOIN roles r1 ON r1.id = lu.role_id
            LEFT JOIN roles r2 ON r2.id = lu.secondary_role_id
            WHERE e.id = ? LIMIT 1
        ", 'i', [$id]);
        if (!$emp) {
            $this->flash('error', 'Employee record not found.');
            $this->redirect('hrm-v2/employees');
        }

        $fields = ['full_name', 'phone', 'email', 'nid', 'department_id', 'designation_id', 'office_branch_id', 'shift_id', 'joining_date', 'address', 'account_number', 'father_name', 'dob'];
        $filled = 0;
        foreach ($fields as $f) {
            if (!empty($emp[$f]) && $emp[$f] !== '0000-00-00') $filled++;
        }
        $completion = (int) round(($filled / count($fields)) * 100);

        $approvers  = $this->fetchAll("SELECT * FROM hrm_employee_approvers WHERE employee_id = ? AND is_active = 1 ORDER BY step_order ASC", 'i', [$id]);
        $balances   = $this->fetchAll("SELECT b.*, lt.name AS leave_type_name, lt.total_days, lt.is_paid FROM employee_leave_balances b INNER JOIN leave_types lt ON lt.id = b.leave_type_id AND lt.is_active = 1 WHERE b.employee_id = ? ORDER BY (b.leave_year IS NOT NULL) DESC, lt.id ASC", 'i', [$id]);
        $leaveTypes = $this->fetchAll("SELECT id, name, total_days, is_paid FROM leave_types WHERE is_active = 1 ORDER BY id ASC");
        $empCodeStr = trim((string) ($emp['employee_id'] ?? ''));
        $recentAtt  = $this->fetchAll("
            SELECT attendance_date, first_logged_time, last_logged_time, total_hour, late_by,
                   is_present, is_late, is_absent, is_leave, is_half_day, is_offday, is_holiday
            FROM attendances
            WHERE employee_id = ? OR (? != '' AND office_id = ?)
            ORDER BY attendance_date DESC LIMIT 45
        ", 'iss', [$id, $empCodeStr, $empCodeStr]);
        $users      = $this->fetchAll("SELECT id, full_name, user_name FROM users ORDER BY full_name ASC");

        $this->renderV2('employees/show', [
            'page_title' => 'HRM V2 - Employee Profile: ' . $emp['full_name'],
            'emp'        => $emp,
            'completion' => $completion,
            'approvers'  => $approvers,
            'balances'   => $balances,
            'leaveTypes' => $leaveTypes,
            'recentAtt'  => $recentAtt,
            'users'      => $users,
            'canManage'  => \hrmV2Can('HRM V2: Employee Manage'),
        ]);
    }

    public function previewSmartId(): void
    {
        $this->requirePerm(['HRM V2: Employee Manage', 'HRM V2: Employee View']);
        $branchId = (int) ($_GET['branch_id'] ?? 1);
        $deptId   = (int) ($_GET['department_id'] ?? 1);
        $joinDate = $this->sanitizeDate($_GET['joining_date'] ?? null, date('Y-m-d'));
        $code = \hrmV2GenerateSmartEmployeeCode($this->db, $branchId, $deptId, $joinDate, false);
        $this->json(['success' => true, 'code' => $code]);
    }

    private function optionalDate(?string $val): ?string
    {
        $v = trim((string) ($val ?? ''));
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    public function save(): void
    {
        $this->requirePerm('HRM V2: Employee Manage');

        $id          = (int) ($_POST['id'] ?? 0);
        $empCode     = trim($_POST['employee_id'] ?? '');
        $smartCode   = trim($_POST['smart_employee_code'] ?? '');
        $fullName    = trim($_POST['full_name'] ?? '');
        $fatherName  = trim($_POST['father_name'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $emergPhone  = trim($_POST['emergency_contact'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $dob         = $this->optionalDate($_POST['dob'] ?? null);
        $nid         = trim($_POST['nid'] ?? '');
        $passNum     = trim($_POST['pass_num'] ?? '');
        $qual        = trim($_POST['qualification'] ?? '');
        $exp         = trim($_POST['experience'] ?? '');
        $address     = trim($_POST['address'] ?? '');
        $social1     = trim($_POST['social_media1'] ?? '');
        $social2     = trim($_POST['social_media2'] ?? '');
        $social3     = trim($_POST['social_media3'] ?? '');

        $deptId      = (int) ($_POST['department_id'] ?? 0) ?: 1;
        $subDeptId   = (int) ($_POST['sub_department_id'] ?? 0) ?: null;
        $desigId     = (int) ($_POST['designation_id'] ?? 0) ?: null;
        $teamId      = (int) ($_POST['team_id'] ?? 0);
        $branchId    = (int) ($_POST['office_branch_id'] ?? 0) ?: null;
        $workplace   = trim($_POST['workplace'] ?? '');
        $shiftId     = (int) ($_POST['shift_id'] ?? 0) ?: null;
        $policyId    = (int) ($_POST['leave_policy_id'] ?? 0) ?: null;
        $joinDate    = $this->sanitizeDate($_POST['joining_date'] ?? null, date('Y-m-d'));
        $resignDate  = $this->optionalDate($_POST['resign_date'] ?? null);
        $empType     = trim($_POST['employee_type'] ?? 'Permanent');
        $empStatus   = $resignDate ? 'resigned' : trim($_POST['employee_status'] ?? 'Active');
        $respText    = trim($_POST['responsibilities'] ?? '');

        $isDeptHd    = !empty($_POST['is_dept_head']) ? 1 : 0;
        $isTeamLd    = !empty($_POST['is_team_leader']) ? 1 : 0;
        $isCoLead    = !empty($_POST['is_sales_co_leader']) ? 1 : 0;
        $repUid      = (int) ($_POST['reporting_user_id'] ?? 0) ?: null;
        $dhUid       = (int) ($_POST['dept_head_user_id'] ?? 0) ?: null;
        $hrAppUid    = (int) ($_POST['hr_approver_user_id'] ?? 0) ?: null;

        $bankName    = trim($_POST['bank_name'] ?? '');
        $bankBranch  = trim($_POST['branch_name'] ?? '');
        $accNum      = trim($_POST['account_number'] ?? '');
        $accHolder   = trim($_POST['account_holder_name'] ?? '');

        $isMealDed   = isset($_POST['is_meal_deduction']) ? (int) $_POST['is_meal_deduction'] : 0;
        $perMealAmt  = isset($_POST['per_meal_amount']) && is_numeric($_POST['per_meal_amount']) ? (float) $_POST['per_meal_amount'] : 120.00;
        $perMealPct  = isset($_POST['per_meal_percentage']) && is_numeric($_POST['per_meal_percentage']) ? (float) $_POST['per_meal_percentage'] : 100.00;
        $salesTarget = isset($_POST['sales_target_amount']) && is_numeric($_POST['sales_target_amount']) ? (float) $_POST['sales_target_amount'] : 0.00;

        $canSal      = \hrmV2CanViewSalary();
        $gross       = $canSal ? (float) ($_POST['gross_salary'] ?? 0) : null;
        $basic       = $canSal ? ((float) ($_POST['basic_salary'] ?? 0) > 0 ? (float) $_POST['basic_salary'] : ($gross > 0 ? round($gross * 0.50, 2) : 0)) : null;

        // ERP Login User & Role settings
        $makeUser     = !empty($_POST['make_user']) ? 1 : 0;
        $loginEmailIn = trim($_POST['login_email'] ?? '');
        $usernameIn   = trim($_POST['username'] ?? '');
        $plainPass    = trim($_POST['password'] ?? '');
        $roleId       = (int) ($_POST['role_id'] ?? 2) ?: 2;
        $secRoleId    = (int) ($_POST['secondary_role_id'] ?? 0) ?: null;
        $uid          = (int) $this->currentUser['user_id'];

        if ($fullName === '') {
            $this->flash('error', 'Employee full name is required.');
            $this->redirect($id > 0 ? 'hrm-v2/employees/edit/' . $id : 'hrm-v2/employees/create');
        }

        // Duplicate check for employee_id
        if ($empCode !== '') {
            $dup = $this->fetchOne("SELECT id FROM employees WHERE employee_id = ? AND id != ? LIMIT 1", 'si', [$empCode, $id]);
            if ($dup) {
                $this->flash('error', 'Employee ID "' . $empCode . '" already belongs to another employee.');
                $this->redirect($id > 0 ? 'hrm-v2/employees/edit/' . $id : 'hrm-v2/employees/create');
            }
        }

        // Optional Photo Upload (using V1's existing uploadImage helper)
        $uploadedPhoto = null;
        if (!empty($_FILES['photo']['name']) && ($_FILES['photo']['error'] ?? 1) === UPLOAD_ERR_OK && function_exists('uploadImage')) {
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && (int) $_FILES['photo']['size'] <= 5 * 1024 * 1024) {
                $resPhoto = uploadImage('photo', 'employees');
                if (is_string($resPhoto) && $resPhoto !== '') {
                    $uploadedPhoto = $resPhoto;
                }
            }
        }

        if ($id > 0) {
            $prevRow = $this->fetchOne("SELECT * FROM employees WHERE id = ? LIMIT 1", 'i', [$id]);
            $finalEmpCode = $empCode !== '' ? $empCode : ($prevRow['employee_id'] ?? (string) $id);
            $finalSmart   = $smartCode !== '' ? $smartCode : null;
            if (!empty($_POST['generate_smart_id'])) {
                $finalSmart = \hrmV2GenerateSmartEmployeeCode($this->db, (int) ($branchId ?: 1), $deptId, $joinDate, true);
            }
            $usernameSafe = $usernameIn !== '' ? $usernameIn : ($prevRow['username'] ?: ('emp_' . $finalEmpCode));
            $emailSafe    = $email !== '' ? $email : ($prevRow['email'] ?: ('emp.' . $finalEmpCode . '@dpremiumhomes.local'));
            $phoneSafe    = $phone !== '' ? $phone : ($prevRow['phone'] ?: '00000000000');
            $addrSafe     = $address !== '' ? $address : ($prevRow['address'] ?: 'Dhaka');
            $photoToSave  = $uploadedPhoto ?? ($prevRow['photo'] ?? null);

            $sql = "UPDATE employees SET
                        employee_id=?, smart_employee_code=?, username=?, full_name=?, father_name=?,
                        phone=?, emergency_contact=?, email=?, dob=?, nid=?, pass_num=?,
                        qualification=?, experience=?, address=?, social_media1=?, social_media2=?, social_media3=?,
                        department_id=?, sub_department_id=?, designation_id=?, team_id=?, office_branch_id=?, workplace=?,
                        shift_id=?, leave_policy_id=?, joining_date=?, resign_date=?, employee_type=?, employee_status=?, responsibilities=?,
                        is_dept_head=?, is_team_leader=?, is_sales_co_leader=?, reporting_user_id=?, dept_head_user_id=?, hr_approver_user_id=?,
                        bank_name=?, branch_name=?, account_number=?, account_holder_name=?,
                        is_meal_deduction=?, per_meal_amount=?, per_meal_percentage=?, sales_target_amount=?,
                        make_user=?, photo=?, updated_at=NOW()
                    WHERE id=?";
            $this->execute($sql, 'sssssssssssssssssiiiiisiisssssiiiiiissssidddisi', [
                $finalEmpCode, $finalSmart, $usernameSafe, $fullName, $fatherName,
                $phoneSafe, $emergPhone, $emailSafe, $dob, $nid, $passNum,
                $qual, $exp, $addrSafe, $social1, $social2, $social3,
                $deptId, $subDeptId, $desigId, $teamId, $branchId, $workplace,
                $shiftId, $policyId, $joinDate, $resignDate, $empType, $empStatus, $respText,
                $isDeptHd, $isTeamLd, $isCoLead, $repUid, $dhUid, $hrAppUid,
                $bankName, $bankBranch, $accNum, $accHolder,
                $isMealDed, $perMealAmt, $perMealPct, $salesTarget,
                $makeUser, $photoToSave, $id
            ]);

            if ($plainPass !== '') {
                $hash = password_hash($plainPass, PASSWORD_BCRYPT);
                $this->execute("UPDATE employees SET password=? WHERE id=?", 'si', [$hash, $id]);
            }
            if ($canSal && $gross !== null) {
                $this->execute("UPDATE employees SET gross_salary=?, basic_salary=? WHERE id=?", 'ddi', [$gross, $basic, $id]);
            }
            if ($finalSmart !== null && $finalSmart !== ($prevRow['smart_employee_code'] ?? null)) {
                $yr = date('Y', strtotime($joinDate));
                $bStr = (string) ($branchId ?: 1);
                $dStr = (string) $deptId;
                $this->execute("INSERT INTO hrm_employee_id_audit_logs (employee_id, generated_code, branch_code, dept_code, joining_year, created_by) VALUES (?,?,?,?,?,?)", 'issssi', [$id, $finalSmart, $bStr, $dStr, $yr, $uid]);
            }
            $empDbId = $id;
        } else {
            $smart = $smartCode !== '' ? $smartCode : \hrmV2GenerateSmartEmployeeCode($this->db, (int) ($branchId ?: 1), $deptId, $joinDate, true);
            $finalEmpCode = $empCode !== '' ? $empCode : $smart;
            $usernameSafe = $usernameIn !== '' ? $usernameIn : ('emp_' . $finalEmpCode);
            $emailSafe    = $email !== '' ? $email : ('emp.' . $finalEmpCode . '@dpremiumhomes.local');
            $phoneSafe    = $phone !== '' ? $phone : '00000000000';
            $addrSafe     = $address !== '' ? $address : 'Dhaka';
            $passHash     = password_hash($plainPass !== '' ? $plainPass : '12345678', PASSWORD_BCRYPT);
            $gVal         = $gross ?? 0.00;
            $bVal         = $basic ?? 0.00;

            $sql = "INSERT INTO employees (
                        employee_id, smart_employee_code, username, password, full_name, father_name,
                        phone, emergency_contact, email, dob, nid, pass_num,
                        qualification, experience, address, social_media1, social_media2, social_media3,
                        department_id, sub_department_id, designation_id, team_id, office_branch_id, workplace,
                        shift_id, leave_policy_id, joining_date, resign_date, employee_type, employee_status, responsibilities,
                        is_dept_head, is_team_leader, is_sales_co_leader, reporting_user_id, dept_head_user_id, hr_approver_user_id,
                        gross_salary, basic_salary, bank_name, branch_name, account_number, account_holder_name,
                        is_meal_deduction, per_meal_amount, per_meal_percentage, sales_target_amount,
                        make_user, photo, created_by, created_at, updated_at
                    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())";
            $ok = $this->execute($sql, 'ssssssssssssssssssiiiiisiisssssiiiiiiddssssidddisi', [
                $finalEmpCode, $smart, $usernameSafe, $passHash, $fullName, $fatherName,
                $phoneSafe, $emergPhone, $emailSafe, $dob, $nid, $passNum,
                $qual, $exp, $addrSafe, $social1, $social2, $social3,
                $deptId, $subDeptId, $desigId, $teamId, $branchId, $workplace,
                $shiftId, $policyId, $joinDate, $resignDate, $empType, $empStatus, $respText,
                $isDeptHd, $isTeamLd, $isCoLead, $repUid, $dhUid, $hrAppUid,
                $gVal, $bVal, $bankName, $bankBranch, $accNum, $accHolder,
                $isMealDed, $perMealAmt, $perMealPct, $salesTarget,
                $makeUser, $uploadedPhoto, $uid
            ]);
            $empDbId = (int) $this->db->insert_id;

            if (!$ok || $empDbId <= 0) {
                $this->flash('error', 'Failed to create employee (check duplicate email/username/employee ID).');
                $this->redirect('hrm-v2/employees/create');
            }

            // Audit Smart ID
            $yr = date('Y', strtotime($joinDate));
            $bStr = (string) ($branchId ?: 1);
            $dStr = (string) $deptId;
            $this->execute("INSERT INTO hrm_employee_id_audit_logs (employee_id, generated_code, branch_code, dept_code, joining_year, created_by) VALUES (?,?,?,?,?,?)", 'issssi', [$empDbId, $smart, $bStr, $dStr, $yr, $uid]);

            // Auto-initialize leave balances for new employee (Pro-Rated automatically if joining mid-year!)
            $lTypes = $this->fetchAll("SELECT id, total_days, is_paid FROM leave_types WHERE is_active = 1");
            $curYr  = (int) date('Y');
            $jTs    = strtotime($joinDate);
            $jYr    = $jTs ? (int) date('Y', $jTs) : $curYr;
            $jMo    = $jTs ? (int) date('n', $jTs) : 1;
            $remMo  = ($jYr === $curYr) ? max(1, 13 - $jMo) : ($jYr < $curYr ? 12 : 0);
            foreach ($lTypes as $lt) {
                $base = ((int) $lt['is_paid'] === 1) ? (float) $lt['total_days'] : 0.0;
                $rem  = $base > 0 ? (float) round(($base * $remMo) / 12) : 0.0;
                $this->execute(
                    "INSERT INTO employee_leave_balances (employee_id, leave_type_id, leave_year, allocated_days, used_days, remaining_days, created_at, updated_at) VALUES (?,?,?,?,0,?,NOW(),NOW())",
                    'iiidd',
                    [$empDbId, (int) $lt['id'], $curYr, $rem, $rem]
                );
            }
        }

        // Save Salary Items Breakdown (if authorized and submitted)
        if ($canSal && !empty($_POST['salary_items']) && is_array($_POST['salary_items'])) {
            $this->execute("DELETE FROM employee_salary_items WHERE employee_id = ?", 'i', [$empDbId]);
            foreach ($_POST['salary_items'] as $itemId => $amount) {
                if ($amount !== '' && is_numeric($amount) && (float) $amount >= 0) {
                    $this->execute(
                        "INSERT INTO employee_salary_items (employee_id, payslip_item_id, amount, created_at, updated_at) VALUES (?,?,?,NOW(),NOW())",
                        'iid',
                        [$empDbId, (int) $itemId, (float) $amount]
                    );
                }
            }
        }

        // Sync Multi-Step Approver Chain from Dept Head & HR Approver selections
        if ($dhUid || $hrAppUid) {
            $this->execute("UPDATE hrm_employee_approvers SET is_active = 0 WHERE employee_id = ?", 'i', [$empDbId]);
            foreach ([[1, 'Step 1: Department Head / Supervisor', $dhUid], [2, 'Step 2: HR Approver', $hrAppUid]] as [$ord, $lbl, $appUid]) {
                if ($appUid) {
                    $u = $this->fetchOne("SELECT full_name FROM users WHERE id = ? LIMIT 1", 'i', [$appUid]);
                    $this->execute(
                        "INSERT INTO hrm_employee_approvers (employee_id, step_order, approver_role_label, approver_user_id, approver_name_snapshot, module_scope, is_active) VALUES (?,?,?,?,?,'ALL',1)",
                        'iisis',
                        [$empDbId, $ord, $lbl, $appUid, $u['full_name'] ?? 'Approver']
                    );
                }
            }
        }

        // Create or Update Linked ERP Login User + Role / Secondary Role
        if ($makeUser === 1) {
            $empFresh = $this->fetchOne("SELECT user_id, username, email, phone, address, nid, photo FROM employees WHERE id = ? LIMIT 1", 'i', [$empDbId]);
            $existingUser = null;
            if (!empty($empFresh['user_id'])) {
                $existingUser = $this->fetchOne("SELECT id FROM users WHERE id = ? LIMIT 1", 'i', [(int) $empFresh['user_id']]);
            }
            if (!$existingUser) {
                $existingUser = $this->fetchOne("SELECT id FROM users WHERE employee_id = ? ORDER BY id DESC LIMIT 1", 'i', [$empDbId]);
            }
            if (!$existingUser && ($loginEmailIn !== '' || !empty($empFresh['email']))) {
                $lookupEm = $loginEmailIn !== '' ? $loginEmailIn : $empFresh['email'];
                $existingUser = $this->fetchOne("SELECT id FROM users WHERE email = ? ORDER BY id DESC LIMIT 1", 's', [$lookupEm]);
            }

            $uName   = $usernameIn !== '' ? $usernameIn : ($empFresh['username'] ?? ('emp_' . $empDbId));
            $uEmail  = $loginEmailIn !== '' ? $loginEmailIn : ($email !== '' ? $email : ($empFresh['email'] ?? ('emp.' . $empDbId . '@dpremiumhomes.local')));
            $uPhone  = $phone !== '' ? $phone : ($empFresh['phone'] ?? '00000000000');
            $uAddr   = $address !== '' ? $address : ($empFresh['address'] ?? 'Dhaka');
            $uNid    = substr($nid !== '' ? $nid : ($empFresh['nid'] ?? ''), 0, 20);
            $uPhoto  = $uploadedPhoto ?? ($empFresh['photo'] ?? null);

            if ($existingUser) {
                $linkedUid = (int) $existingUser['id'];
                $this->execute(
                    "UPDATE users SET full_name=?, user_name=?, phone=?, email=?, designation_id=?, address=?, nid=?, role_id=?, primary_role_id=?, secondary_role_id=?, team_id=?, photo=?, employee_id=?, updated_at=NOW() WHERE id=?",
                    'ssssissiiiisii',
                    [$fullName, $uName, $uPhone, $uEmail, $desigId, $uAddr, $uNid, $roleId, $roleId, $secRoleId, $teamId, $uPhoto, $empDbId, $linkedUid]
                );
                if ($plainPass !== '') {
                    $uHash = password_hash($plainPass, PASSWORD_BCRYPT);
                    $this->execute("UPDATE users SET password=? WHERE id=?", 'si', [$uHash, $linkedUid]);
                }
                $this->execute("UPDATE employees SET user_id=?, make_user=1 WHERE id=?", 'ii', [$linkedUid, $empDbId]);
            } else {
                $uHash = password_hash($plainPass !== '' ? $plainPass : '12345678', PASSWORD_BCRYPT);
                $okU = $this->execute(
                    "INSERT INTO users (employee_id, full_name, user_name, phone, email, designation_id, address, nid, role_id, primary_role_id, secondary_role_id, password, photo, team_id, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())",
                    'issssissiiissii',
                    [$empDbId, $fullName, $uName, $uPhone, $uEmail, $desigId, $uAddr, $uNid, $roleId, $roleId, $secRoleId, $uHash, $uPhoto, $teamId, $uid]
                );
                if ($okU && $this->db->insert_id > 0) {
                    $newUid = (int) $this->db->insert_id;
                    $this->execute("UPDATE employees SET user_id=?, make_user=1 WHERE id=?", 'ii', [$newUid, $empDbId]);
                }
            }
        }

        $this->flash('success', $id > 0 ? 'Employee profile, IDs, and user role updated successfully.' : 'Employee onboarded successfully with login account & leave balances.');
        $this->redirect('hrm-v2/employees/view/' . $empDbId);
    }

    public function saveApprovers(): void
    {
        $this->requirePerm('HRM V2: Employee Manage');
        $empId = (int) ($_POST['employee_id'] ?? 0);
        $step1 = (int) ($_POST['step1_user_id'] ?? 0);
        $step2 = (int) ($_POST['step2_user_id'] ?? 0);
        if ($empId <= 0) {
            $this->flash('error', 'Invalid employee.');
            $this->redirect('hrm-v2/employees');
        }

        $this->execute("UPDATE hrm_employee_approvers SET is_active = 0 WHERE employee_id = ?", 'i', [$empId]);
        $steps = [
            [1, 'Step 1: Department Head / Supervisor', $step1],
            [2, 'Step 2: HR Approver', $step2],
        ];
        foreach ($steps as [$order, $label, $uid]) {
            if ($uid > 0) {
                $u = $this->fetchOne("SELECT full_name FROM users WHERE id = ? LIMIT 1", 'i', [$uid]);
                $uName = $u['full_name'] ?? 'Approver';
                $this->execute(
                    "INSERT INTO hrm_employee_approvers (employee_id, step_order, approver_role_label, approver_user_id, approver_name_snapshot, module_scope, is_active) VALUES (?,?,?,?,?,'ALL',1)",
                    'iisis',
                    [$empId, $order, $label, $uid, $uName]
                );
            }
        }
        $this->execute("UPDATE employees SET dept_head_user_id = ?, hr_approver_user_id = ? WHERE id = ?", 'iii', [$step1 ?: null, $step2 ?: null, $empId]);
        $this->flash('success', 'Multi-step employee approver chain updated.');
        $this->redirect('hrm-v2/employees/view/' . $empId);
    }

    /**
     * Self-Service My Profile (360° View + Safe Personal Profile Update & Password Change)
     * Strict Anti-IDOR: ALWAYS bound to logged-in session user's own employee & user record.
     */
    public function myProfile(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        $uid   = (int) $this->currentUser['user_id'];

        $emp = $empId > 0 ? $this->fetchOne("
            SELECT e.*, COALESCE(d.name,'Unassigned') AS dept_name, COALESCE(dg.name,'Staff') AS desig_name,
                   COALESCE(b.name, e.office_branch, 'Head Office') AS office_branch_label,
                   COALESCE(s.name,'Regular') AS shift_name,
                   COALESCE(s.start_time,'09:30:00') AS shift_start,
                   COALESCE(s.default_weekly_off,'Friday') AS shift_off,
                   COALESCE(t.name,'') AS team_name,
                   u1.full_name AS reporting_name, u2.full_name AS dept_head_name, u3.full_name AS hr_approver_name,
                   lu.id AS linked_user_id, lu.email AS login_email, lu.user_name AS login_username,
                   r1.name AS primary_role_name, r2.name AS secondary_role_name
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            LEFT JOIN office_branches b ON b.id = e.office_branch_id
            LEFT JOIN shifts s ON s.id = e.shift_id
            LEFT JOIN teams t ON t.id = e.team_id
            LEFT JOIN users u1 ON u1.id = e.reporting_user_id
            LEFT JOIN users u2 ON u2.id = e.dept_head_user_id
            LEFT JOIN users u3 ON u3.id = e.hr_approver_user_id
            LEFT JOIN users lu ON lu.id = ?
            LEFT JOIN roles r1 ON r1.id = lu.role_id
            LEFT JOIN roles r2 ON r2.id = lu.secondary_role_id
            WHERE e.id = ? LIMIT 1
        ", 'ii', [$uid, $empId]) : null;

        if (!$emp) {
            $uRow = $uid > 0 ? $this->fetchOne("
                SELECT u.id AS linked_user_id, u.full_name, u.email AS login_email, u.user_name AS login_username,
                       u.phone, u.address, u.nid, u.photo, r1.name AS primary_role_name, r2.name AS secondary_role_name
                FROM users u
                LEFT JOIN roles r1 ON r1.id = u.role_id
                LEFT JOIN roles r2 ON r2.id = u.secondary_role_id
                WHERE u.id = ? LIMIT 1
            ", 'i', [$uid]) : null;
            if (!$uRow) {
                $this->flash('error', 'No profile found for your account.');
                $this->redirect('hrm-v2/self-service');
            }
            $emp = array_merge([
                'id' => 0, 'employee_id' => '', 'smart_employee_code' => '', 'email' => $uRow['login_email'],
                'dept_name' => 'Unassigned', 'desig_name' => $uRow['primary_role_name'] ?: 'User',
                'office_branch_label' => 'Head Office', 'shift_name' => 'Regular', 'shift_start' => '09:30:00',
                'shift_off' => 'Friday', 'joining_date' => null, 'employee_status' => 'Active',
                'father_name' => '', 'dob' => '', 'emergency_contact' => '', 'qualification' => '',
                'experience' => '', 'pass_num' => '', 'bank_name' => '', 'branch_name' => '',
                'account_holder_name' => '', 'account_number' => '',
                'social_media1' => '', 'social_media2' => '', 'social_media3' => '',
            ], $uRow);
        }

        $weeklyOff = $emp['shift_off'] ?? 'Friday';
        if ($empId > 0) {
            $wo = $this->fetchOne("SELECT day_off_name FROM emp_weekly_day_off WHERE employee_id = ? ORDER BY id DESC LIMIT 1", 'i', [$empId]);
            if (!empty($wo['day_off_name'])) $weeklyOff = $wo['day_off_name'];
        }

        // Safe avatar file check (never render a broken image icon if file is absent locally)
        $photoFilename = trim((string) ($emp['photo'] ?? ''));
        $photoUrl      = '';
        if ($photoFilename !== '') {
            $rootDir = dirname(__DIR__, 3);
            $candidates = [
                $rootDir . '/public/uploads/employees/' . $photoFilename => ($GLOBALS['base_url'] ?? '') . '/uploads/employees/' . rawurlencode($photoFilename),
                $rootDir . '/uploads/employees/' . $photoFilename        => ($GLOBALS['base_url'] ?? '') . '/uploads/employees/' . rawurlencode($photoFilename),
            ];
            foreach ($candidates as $diskPath => $webPath) {
                if (is_file($diskPath)) {
                    $photoUrl = $webPath;
                    break;
                }
            }
            if ($photoUrl === '' && preg_match('#^https?://#i', $photoFilename)) {
                $photoUrl = $photoFilename;
            }
        }

        // Exact V1 11-item completion checklist
        $completionFields = [
            'photo'             => ['label' => 'Employee Photo',    'filled' => $photoFilename !== ''],
            'phone'             => ['label' => 'Contact Number',    'filled' => !empty($emp['phone']) && $emp['phone'] !== 'N/A'],
            'emergency_contact' => ['label' => 'Emergency Number',  'filled' => !empty($emp['emergency_contact']) && $emp['emergency_contact'] !== 'N/A'],
            'father_name'       => ['label' => "Father's Name",     'filled' => !empty($emp['father_name']) && $emp['father_name'] !== 'N/A'],
            'dob'               => ['label' => 'Date of Birth',     'filled' => !empty($emp['dob']) && $emp['dob'] !== '0000-00-00'],
            'qualification'     => ['label' => 'Qualification',     'filled' => !empty($emp['qualification']) && $emp['qualification'] !== 'N/A'],
            'address'           => ['label' => 'Address',           'filled' => !empty($emp['address']) && $emp['address'] !== 'N/A'],
            'social_media1'     => ['label' => 'Social Media Link', 'filled' => !empty($emp['social_media1']) && $emp['social_media1'] !== 'N/A'],
            'nid'               => ['label' => 'NID Number',        'filled' => !empty($emp['nid']) && $emp['nid'] !== 'N/A'],
            'experience'        => ['label' => 'Experience',        'filled' => !empty($emp['experience']) && $emp['experience'] !== 'N/A'],
            'responsibilities'  => ['label' => 'Responsibilities',  'filled' => !empty($emp['responsibilities']) && $emp['responsibilities'] !== 'N/A'],
        ];
        $totalCompletionFields = count($completionFields);
        $completedCount = 0;
        foreach ($completionFields as $cf) {
            if ($cf['filled']) $completedCount++;
        }
        $completion = $totalCompletionFields > 0 ? (int) round(($completedCount / $totalCompletionFields) * 100) : 0;

        // Years of service
        $yearsOfService = '';
        if (!empty($emp['joining_date']) && $emp['joining_date'] !== '0000-00-00') {
            try {
                $diff = (new \DateTime((string) $emp['joining_date']))->diff(new \DateTime());
                $yearsOfService = $diff->y > 0
                    ? $diff->y . ' Year' . ($diff->y > 1 ? 's' : '') . ' ' . $diff->m . ' Mo.'
                    : $diff->m . ' Month' . ($diff->m !== 1 ? 's' : '');
            } catch (\Throwable $e) {
                $yearsOfService = '';
            }
        }

        // Year-to-date stats (combined V2 attendances + tasks + leaves)
        $yearStart = date('Y') . '-01-01';
        $yearEnd   = date('Y') . '-12-31';
        $empCodeStr = trim((string) ($emp['employee_id'] ?? ''));

        $attendancePct = 0;
        if ($empId > 0) {
            $attStat = $this->fetchOne("
                SELECT COUNT(*) AS total_days,
                       SUM(CASE WHEN is_present = 1 OR is_late = 1 OR is_half_day = 1 THEN 1 ELSE 0 END) AS present_days
                FROM attendances
                WHERE (employee_id = ? OR (? != '' AND office_id = ?))
                  AND attendance_date BETWEEN ? AND ?
                  AND is_offday = 0 AND is_holiday = 0
            ", 'issss', [$empId, $empCodeStr, $empCodeStr, $yearStart, $yearEnd]);
            $tDays = (int) ($attStat['total_days'] ?? 0);
            $pDays = (int) ($attStat['present_days'] ?? 0);
            $attendancePct = $tDays > 0 ? (int) round(($pDays / $tDays) * 100) : 0;
        }

        $taskPct = 0;
        if ($uid > 0) {
            $tStat = $this->fetchOne("SELECT COUNT(*) AS total_tasks, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks FROM tasks WHERE user_id = ?", 'i', [$uid]);
            $tAll  = (int) ($tStat['total_tasks'] ?? 0);
            $tDone = (int) ($tStat['completed_tasks'] ?? 0);
            $taskPct = $tAll > 0 ? (int) round(($tDone / $tAll) * 100) : 0;
        }

        $approvers = $empId > 0 ? $this->fetchAll("SELECT * FROM hrm_employee_approvers WHERE employee_id = ? AND is_active = 1 ORDER BY step_order ASC", 'i', [$empId]) : [];
        $balances  = $empId > 0 ? $this->fetchAll("SELECT b.*, lt.name AS leave_type_name, lt.total_days FROM employee_leave_balances b INNER JOIN leave_types lt ON lt.id = b.leave_type_id AND lt.is_active = 1 WHERE b.employee_id = ? ORDER BY (b.leave_year IS NOT NULL) DESC, lt.id ASC", 'i', [$empId]) : [];

        // Deduplicate balances by leave_type_id & compute leave utilization %
        $uniqueBalances = [];
        $usedSum = 0.0;
        $allocSum = 0.0;
        foreach ($balances as $b) {
            $tid = (int) ($b['leave_type_id'] ?? 0);
            if (!isset($uniqueBalances[$tid])) {
                $uniqueBalances[$tid] = $b;
                $alloc = (float) ($b['total_days'] ?? 0);
                $rem   = (float) ($b['remaining_days'] ?? 0);
                if ($alloc > 0) {
                    $allocSum += $alloc;
                    $usedSum  += max(0, $alloc - $rem);
                }
            }
        }
        $balances = array_values($uniqueBalances);
        $leavePct = $allocSum > 0 ? min(100, (int) round(($usedSum / $allocSum) * 100)) : 0;

        // Recent activity (leaves + tasks)
        $recentLeaves = $empId > 0 ? $this->fetchAll("
            SELECT 'leave' AS activity_type, el.created_at AS activity_date, lt.name AS title, el.approval_status AS status
            FROM employee_leaves el
            INNER JOIN leave_types lt ON lt.id = el.leave_type_id
            WHERE el.employee_id = ?
            ORDER BY el.created_at DESC LIMIT 5
        ", 'i', [$empId]) : [];
        $recentTasks = $uid > 0 ? $this->fetchAll("
            SELECT 'task' AS activity_type, updated_at AS activity_date, title, status
            FROM tasks WHERE user_id = ?
            ORDER BY updated_at DESC LIMIT 5
        ", 'i', [$uid]) : [];
        $recentActivity = array_merge($recentLeaves, $recentTasks);
        usort($recentActivity, static fn($a, $b) => strtotime((string) ($b['activity_date'] ?? '')) - strtotime((string) ($a['activity_date'] ?? '')));
        $recentActivity = array_slice($recentActivity, 0, 5);

        $officeBranches = $this->fetchAll("SELECT id, name FROM office_branches WHERE status = 'active' ORDER BY id ASC");

        $this->renderV2('employees/my_profile', [
            'page_title'            => 'HRM V2 - My Profile: ' . ($emp['full_name'] ?? 'Profile'),
            'emp'                   => $emp,
            'empId'                 => $empId,
            'photoUrl'              => $photoUrl,
            'weeklyOff'             => $weeklyOff,
            'yearsOfService'        => $yearsOfService,
            'completion'            => $completion,
            'completionFields'      => $completionFields,
            'completedCount'        => $completedCount,
            'totalCompletionFields' => $totalCompletionFields,
            'attendancePct'         => $attendancePct,
            'taskPct'               => $taskPct,
            'leavePct'              => $leavePct,
            'recentActivity'        => $recentActivity,
            'officeBranches'        => $officeBranches,
            'approvers'             => $approvers,
            'balances'              => $balances,
        ]);
    }

    /**
     * Save self-editable personal/job/office-branch/bank fields via Tab-Wise Modal (Strict Anti-IDOR).
     * Supports both AJAX JSON and standard form POST.
     */
    public function updateMyProfile(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId  = (int) $this->currentUser['employee_id'];
        $uid    = (int) $this->currentUser['user_id'];
        $isAjax = (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest')
            || (strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);

        $prev = $empId > 0 ? $this->fetchOne("SELECT full_name, office_branch_id, office_branch FROM employees WHERE id = ? LIMIT 1", 'i', [$empId]) : null;

        $fullName   = trim((string) ($_POST['full_name'] ?? ($prev['full_name'] ?? $this->currentUser['full_name'] ?? '')));
        $fatherName = trim((string) ($_POST['father_name'] ?? ''));
        $dob        = $this->optionalDate($_POST['dob'] ?? null);
        $phone      = trim((string) ($_POST['phone'] ?? ''));
        $emergency  = trim((string) ($_POST['emergency_contact'] ?? ''));
        $address    = trim((string) ($_POST['address'] ?? ''));
        $qual       = trim((string) ($_POST['qualification'] ?? ''));
        $exp        = trim((string) ($_POST['experience'] ?? ''));
        $respText   = trim((string) ($_POST['responsibilities'] ?? ''));
        $nid        = trim((string) ($_POST['nid'] ?? ''));
        $passNum    = trim((string) ($_POST['pass_num'] ?? ''));
        $bankName   = trim((string) ($_POST['bank_name'] ?? ''));
        $bankBranch = trim((string) ($_POST['branch_name'] ?? ''));
        $accHolder  = trim((string) ($_POST['account_holder_name'] ?? ''));
        $accNum     = trim((string) ($_POST['account_number'] ?? ''));
        $sm1        = trim((string) ($_POST['social_media1'] ?? ''));

        // Optional Office Branch update (only updates if user selected a valid active branch)
        $branchId   = !empty($prev['office_branch_id']) ? (int) $prev['office_branch_id'] : null;
        $branchName = (string) ($prev['office_branch'] ?? '');
        $postedBranchId = isset($_POST['office_branch_id']) && $_POST['office_branch_id'] !== '' ? (int) $_POST['office_branch_id'] : 0;
        if ($postedBranchId > 0) {
            $bRow = $this->fetchOne("SELECT id, name FROM office_branches WHERE id = ? AND status = 'active' LIMIT 1", 'i', [$postedBranchId]);
            if ($bRow) {
                $branchId   = (int) $bRow['id'];
                $branchName = (string) $bRow['name'];
            }
        }

        if ($fullName === '') {
            if ($isAjax) {
                $this->json(['success' => false, 'message' => 'Full name cannot be empty.']);
            }
            $this->flash('error', 'Full name cannot be empty.');
            $this->redirect('hrm-v2/my-profile');
        }

        if ($empId > 0) {
            $this->execute("
                UPDATE employees SET
                    full_name = ?, father_name = ?, dob = ?, phone = ?, emergency_contact = ?,
                    address = ?, qualification = ?, experience = ?, responsibilities = ?,
                    office_branch_id = ?, office_branch = ?,
                    nid = ?, pass_num = ?,
                    bank_name = ?, branch_name = ?, account_holder_name = ?, account_number = ?,
                    social_media1 = ?, updated_at = NOW()
                WHERE id = ?
            ", 'sssssssssissssssssi', [
                $fullName, $fatherName, $dob, $phone, $emergency,
                $address, $qual, $exp, $respText,
                $branchId, $branchName,
                $nid, $passNum,
                $bankName, $bankBranch, $accHolder, $accNum,
                $sm1, $empId,
            ]);
        }

        if ($uid > 0) {
            $this->execute(
                "UPDATE users SET full_name = ?, phone = ?, address = ?, nid = ?, updated_at = NOW() WHERE id = ?",
                'ssssi',
                [$fullName, $phone, $address, $nid, $uid]
            );
            $_SESSION['user']['full_name'] = $fullName;
        }

        if ($isAjax) {
            $this->json(['success' => true, 'message' => 'Profile information updated successfully!']);
        }
        $this->flash('success', 'Your profile details have been updated successfully.');
        $this->redirect('hrm-v2/my-profile');
    }

    /**
     * Instant AJAX Profile Photo Upload (Strict Anti-IDOR + MIME & 5MB validation).
     */
    public function updateMyPhoto(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $empId = (int) $this->currentUser['employee_id'];
        $uid   = (int) $this->currentUser['user_id'];

        if (empty($_FILES['photo']['name']) || (int) ($_FILES['photo']['error'] ?? 1) !== UPLOAD_ERR_OK) {
            $this->json(['success' => false, 'message' => 'Please select a valid image file.']);
        }
        $ext  = strtolower(pathinfo((string) $_FILES['photo']['name'], PATHINFO_EXTENSION));
        $size = (int) ($_FILES['photo']['size'] ?? 0);
        $tmp  = (string) ($_FILES['photo']['tmp_name'] ?? '');
        $mime = ($tmp !== '' && function_exists('mime_content_type')) ? (string) @mime_content_type($tmp) : '';
        $okMime = ($mime === '' || in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) || !$okMime || $size <= 0 || $size > 5242880) {
            $this->json(['success' => false, 'message' => 'Invalid photo format. Allowed: JPG, PNG, WEBP up to 5MB.']);
        }
        if (!function_exists('uploadImage')) {
            $this->json(['success' => false, 'message' => 'Upload helper is unavailable.']);
        }
        $saved = uploadImage('photo', 'employees');
        if (!is_string($saved) || $saved === '') {
            $this->json(['success' => false, 'message' => 'Could not save uploaded image.']);
        }

        if ($empId > 0) {
            $this->execute("UPDATE employees SET photo = ?, updated_at = NOW() WHERE id = ?", 'si', [$saved, $empId]);
        }
        if ($uid > 0) {
            $this->execute("UPDATE users SET photo = ?, updated_at = NOW() WHERE id = ?", 'si', [$saved, $uid]);
            $_SESSION['user']['photo'] = $saved;
        }
        $photoUrl = ($GLOBALS['base_url'] ?? '') . '/uploads/employees/' . rawurlencode($saved);
        $this->json(['success' => true, 'photo_url' => $photoUrl, 'message' => 'Profile photo updated successfully!']);
    }

    /**
     * Self-Service Password Update (supports AJAX JSON + form POST).
     */
    public function updateMyPassword(): void
    {
        $this->requirePerm('HRM V2: Self Service');
        $uid       = (int) $this->currentUser['user_id'];
        $currentPw = (string) ($_POST['current_password'] ?? '');
        $newPw     = (string) ($_POST['new_password'] ?? '');
        $confirmPw = (string) ($_POST['confirm_password'] ?? '');
        $isAjax    = (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest')
            || (strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);

        $fail = function (string $msg) use ($isAjax): void {
            if ($isAjax) $this->json(['success' => false, 'message' => $msg]);
            $this->flash('error', $msg);
            $this->redirect('hrm-v2/my-profile');
        };

        if ($uid <= 0) $fail('Unable to verify your login account.');
        if (strlen($newPw) < 6) $fail('New password must be at least 6 characters long.');
        if ($newPw !== $confirmPw) $fail('New password and confirmation do not match.');

        $uRow = $this->fetchOne("SELECT password FROM users WHERE id = ? LIMIT 1", 'i', [$uid]);
        $storedHash = (string) ($uRow['password'] ?? '');
        if ($storedHash !== '' && !password_verify($currentPw, $storedHash) && $currentPw !== $storedHash) {
            $fail('Current password is incorrect.');
        }

        $newHash = password_hash($newPw, PASSWORD_BCRYPT);
        $this->execute("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?", 'si', [$newHash, $uid]);

        if ($isAjax) {
            $this->json(['success' => true, 'message' => 'Your ERP login password has been changed successfully!']);
        }
        $this->flash('success', 'Your ERP login password has been changed successfully.');
        $this->redirect('hrm-v2/my-profile');
    }
}
