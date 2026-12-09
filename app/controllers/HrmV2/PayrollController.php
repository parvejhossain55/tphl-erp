<?php

namespace HrmV2;

class PayrollController extends BaseHrmV2Controller
{
    public function index(): void
    {
        $this->requirePerm(['HRM V2: Payroll Manage', 'HRM V2: Payroll Approve', 'HRM V2: Payroll Disburse']);
        $projectId = (int) ($_GET['project_id'] ?? 0);

        $projects = $this->fetchAll("
            SELECT pp.*,
                   COUNT(p.id) AS slip_count,
                   COALESCE(SUM(p.total_earning),0) AS gross_sum,
                   COALESCE(SUM(p.total_deduction),0) AS ded_sum,
                   COALESCE(SUM(p.net_salary),0) AS net_sum
            FROM payroll_projects pp
            LEFT JOIN payslips p ON p.payroll_project_id = pp.id
            GROUP BY pp.id
            ORDER BY pp.id DESC
        ");

        if ($projectId <= 0 && !empty($projects)) {
            $projectId = (int) $projects[0]['id'];
        }

        $payslips = $projectId > 0 ? $this->fetchAll("
            SELECT p.*, e.full_name, e.employee_id AS emp_code, COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name
            FROM payslips p
            INNER JOIN employees e ON e.id = p.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            WHERE p.payroll_project_id = ?
            ORDER BY e.full_name ASC
            LIMIT 400
        ", 'i', [$projectId]) : [];

        $this->renderV2('payroll/index', [
            'page_title'   => 'HRM V2 - Confidential Payroll & Payslip Records',
            'projects'     => $projects,
            'projectId'    => $projectId,
            'payslips'     => $payslips,
            'canManage'    => \hrmV2Can('HRM V2: Payroll Manage'),
            'canApprove'   => \hrmV2Can('HRM V2: Payroll Approve'),
            'canDisburse'  => \hrmV2Can('HRM V2: Payroll Disburse'),
        ]);
    }

    public function saveProject(): void
    {
        $this->requirePerm('HRM V2: Payroll Manage');
        $name  = trim($_POST['name'] ?? '');
        $sDate = $this->sanitizeDate($_POST['start_date'] ?? null, date('Y-m-01'));
        $eDate = $this->sanitizeDate($_POST['end_date'] ?? null, date('Y-m-t'));
        $cycle = trim($_POST['cycle_type'] ?? 'monthly');
        $days  = max(1, (int) ((strtotime($eDate) - strtotime($sDate)) / 86400) + 1);

        if ($name === '') {
            $this->flash('error', 'Payroll batch name is required.');
            $this->redirect('hrm-v2/payroll');
        }
        $this->execute(
            "INSERT INTO payroll_projects (name, date, is_custom_date, start_date, end_date, cycle_type, total_cycle_days, status, created_at, updated_at) VALUES (?,?,1,?,?,?,?,'Draft',NOW(),NOW())",
            'sssssi',
            [$name, $sDate, $sDate, $eDate, $cycle, $days]
        );
        $this->flash('success', 'Payroll batch created.');
        $this->redirect('hrm-v2/payroll');
    }

    /**
     * Per-Stage Role-Guarded Payroll Approval & Disbursement:
     * Stage 1: HR Verify (HRM V2: Payroll Manage)
     * Stage 2: Management Approve (HRM V2: Payroll Approve)
     * Stage 3: Accounts Head Verify & Disburse (HRM V2: Payroll Disburse)
     */
    public function stageAction(): void
    {
        $payslipId = (int) ($_POST['payslip_id'] ?? 0);
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $stage     = trim($_POST['stage'] ?? '');
        $decision  = ($_POST['decision'] ?? 'Approved') === 'Rejected' ? 'Rejected' : 'Approved';
        $note      = trim($_POST['note'] ?? '');
        $uid       = (int) $this->currentUser['user_id'];
        $uName     = $this->currentUser['full_name'];

        if ($payslipId <= 0) {
            $this->flash('error', 'Invalid payslip selected.');
            $this->redirect('hrm-v2/payroll?project_id=' . $projectId);
        }

        if ($stage === 'hr') {
            $this->requirePerm('HRM V2: Payroll Manage');
            $this->execute("UPDATE payslips SET hr_status=?, submitted_by=?, submitted_at=NOW(), payslip_status=?, updated_at=NOW() WHERE id=?", 'sisi', [$decision, $uid, $decision === 'Approved' ? 'HR Verified' : 'Rejected', $payslipId]);
        } elseif ($stage === 'management') {
            $this->requirePerm('HRM V2: Payroll Approve');
            $this->execute("UPDATE payslips SET mgmt_status=?, approved_by=?, approved_at=NOW(), payslip_status=?, updated_at=NOW() WHERE id=?", 'sisi', [$decision, $uid, $decision === 'Approved' ? 'Mgmt Approved' : 'Rejected', $payslipId]);
        } elseif ($stage === 'accounts') {
            $this->requirePerm('HRM V2: Payroll Disburse');
            $this->execute("UPDATE payslips SET accounts_head_status=?, accounts_head_by=?, accounts_head_at=NOW(), accounts_head_note=?, updated_at=NOW() WHERE id=?", 'sisi', [$decision, $uid, $note, $payslipId]);
        } elseif ($stage === 'disburse') {
            $this->requirePerm('HRM V2: Payroll Disburse');
            $this->execute("UPDATE payslips SET payment_status='Paid', payslip_status='Disbursed', disbursed_by=?, disbursed_at=NOW(), updated_at=NOW() WHERE id=?", 'ii', [$uid, $payslipId]);
        } else {
            $this->flash('error', 'Invalid payroll stage.');
            $this->redirect('hrm-v2/payroll?project_id=' . $projectId);
        }

        $this->flash('success', "Payslip #{$payslipId} updated ({$stage}: {$decision}) by {$uName}.");
        $this->redirect('hrm-v2/payroll?project_id=' . $projectId);
    }

    public function viewPayslip($id): void
    {
        $id = (int) $id;
        $slip = $this->fetchOne("
            SELECT p.*, e.full_name, e.employee_id AS emp_code, e.smart_employee_code, e.bank_name, e.account_number,
                   COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name, pp.name AS batch_name
            FROM payslips p
            INNER JOIN employees e ON e.id = p.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            LEFT JOIN payroll_projects pp ON pp.id = p.payroll_project_id
            WHERE p.id = ? LIMIT 1
        ", 'i', [$id]);

        if (!$slip) {
            $this->flash('error', 'Payslip not found.');
            $this->redirect('hrm-v2/my-payslips');
        }

        // Strict Anti-IDOR: Either it's the logged-in employee's own payslip OR user has Payroll/Confidential Salary access
        $isOwner = ((int) $slip['employee_id'] === (int) $this->currentUser['employee_id']);
        if (!$isOwner && !\hrmV2Can(['HRM V2: Payroll Manage', 'HRM V2: Payroll Approve', 'HRM V2: Payroll Disburse', 'HRM V2: Salary Confidential View'])) {
            $this->flash('error', 'Access denied: you may only view your own payslips.');
            $this->redirect('hrm-v2/my-payslips');
        }

        $details = $this->fetchAll("
            SELECT pd.*, pi.name AS item_name, pi.type AS item_type
            FROM payslip_details pd
            LEFT JOIN payslip_items pi ON pi.id = pd.payslip_item_id
            WHERE pd.payslip_id = ?
        ", 'i', [$id]);

        $this->renderV2('payroll/payslip_print', [
            'page_title' => 'HRM V2 - Official Payslip #' . $id,
            'slip'       => $slip,
            'details'    => $details,
        ]);
    }

    public function myPayslips(): void
    {
        $this->requirePerm('HRM V2: My Payslips');
        $empId = (int) $this->currentUser['employee_id'];
        $slips = $empId > 0 ? $this->fetchAll("
            SELECT p.*, pp.name AS batch_name
            FROM payslips p
            LEFT JOIN payroll_projects pp ON pp.id = p.payroll_project_id
            WHERE p.employee_id = ?
            ORDER BY p.id DESC
            LIMIT 60
        ", 'i', [$empId]) : [];

        $this->renderV2('payroll/my_payslips', [
            'page_title' => 'HRM V2 - My Payslips',
            'slips'      => $slips,
        ]);
    }

    public function advanceSalary(): void
    {
        $this->requirePerm(['HRM V2: Advance Salary Manage', 'HRM V2: Self Service']);
        $canManage = \hrmV2Can('HRM V2: Advance Salary Manage');
        $empId = (int) $this->currentUser['employee_id'];

        $myAdvances = $empId > 0 ? $this->fetchAll("SELECT * FROM advance_salaries WHERE employee_id = ? ORDER BY id DESC", 'i', [$empId]) : [];
        $allAdvances = $canManage ? $this->fetchAll("
            SELECT a.*, e.full_name, e.employee_id AS emp_code, COALESCE(d.name,'') AS dept_name
            FROM advance_salaries a
            INNER JOIN employees e ON e.id = a.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            ORDER BY a.id DESC LIMIT 150
        ") : [];

        $this->renderV2('payroll/advance_salary', [
            'page_title'  => 'HRM V2 - Advance Salary (Self-Service & Management)',
            'canManage'   => $canManage,
            'myAdvances'  => $myAdvances,
            'allAdvances' => $allAdvances,
        ]);
    }

    public function applyAdvance(): void
    {
        $this->requirePerm(['HRM V2: Self Service', 'HRM V2: Advance Salary Manage']);
        $empId = (int) $this->currentUser['employee_id']; // Strict Anti-IDOR!
        $uid   = (int) $this->currentUser['user_id'];
        if ($empId <= 0) {
            $this->flash('error', 'No employee profile linked to your account.');
            $this->redirect('hrm-v2/advance-salary');
        }
        $amount = (float) ($_POST['amount'] ?? 0);
        $months = max(1, min(24, (int) ($_POST['deduction_months'] ?? 1)));
        $startM = trim($_POST['deduction_start_month'] ?? date('Y-m'));
        $reason = trim($_POST['reason'] ?? '');

        if ($amount <= 0 || $reason === '') {
            $this->flash('error', 'Valid amount and reason are required.');
            $this->redirect('hrm-v2/advance-salary');
        }
        $installment = round($amount / $months, 2);
        $this->execute(
            "INSERT INTO advance_salaries (employee_id, request_date, amount, paid_back_amount, installment_amount, remaining_balance, reason, deduction_start_month, deduction_months, status, hr_status, mgmt_status, created_by, created_at, updated_at) VALUES (?,CURDATE(),?,0,?,?,?,?,?,'Pending','Pending','Pending',?,NOW(),NOW())",
            'idddssii',
            [$empId, $amount, $installment, $amount, $reason, $startM, $months, $uid]
        );
        $this->flash('success', 'Advance salary request submitted for approval.');
        $this->redirect('hrm-v2/advance-salary');
    }

    public function advanceAction(): void
    {
        $this->requirePerm('HRM V2: Advance Salary Manage');
        $id       = (int) ($_POST['id'] ?? 0);
        $stage    = trim($_POST['stage'] ?? 'hr');
        $decision = ($_POST['decision'] ?? 'Approved') === 'Rejected' ? 'Rejected' : 'Approved';
        $uid      = (int) $this->currentUser['user_id'];
        $uName    = $this->currentUser['full_name'];

        if ($stage === 'hr') {
            $st = $decision === 'Rejected' ? 'Rejected' : 'Pending';
            $this->execute("UPDATE advance_salaries SET hr_status=?, hr_by=?, hr_name_snapshot=?, hr_at=NOW(), status=?, updated_at=NOW() WHERE id=?", 'sissi', [$decision, $uid, $uName, $st, $id]);
        } elseif ($stage === 'mgmt') {
            $this->execute("UPDATE advance_salaries SET mgmt_status=?, mgmt_by=?, mgmt_name_snapshot=?, mgmt_at=NOW(), status=?, approved_date=IF(?= 'Approved', CURDATE(), NULL), updated_at=NOW() WHERE id=?", 'sisssi', [$decision, $uid, $uName, $decision, $decision, $id]);
        } elseif ($stage === 'disburse') {
            $this->execute("UPDATE advance_salaries SET status='Disbursed', disbursed_by=?, disbursed_name_snapshot=?, disbursed_at=NOW(), updated_at=NOW() WHERE id=?", 'isi', [$uid, $uName, $id]);
        }
        $this->flash('success', "Advance salary #{$id} updated ({$stage}: {$decision}) by {$uName}.");
        $this->redirect('hrm-v2/advance-salary');
    }

    private function mealService(): HrmV2MealService
    {
        require_once __DIR__ . '/../../services/HrmV2MealService.php';
        return new HrmV2MealService($this->db);
    }

    public function meals(): void
    {
        $this->requirePerm(['HRM V2: Meal Manage', 'HRM V2: Self Service']);
        $canManage = \hrmV2Can('HRM V2: Meal Manage');
        if (!$canManage) {
            // Non-HR/Admin users automatically see their clean My Meal Service console
            $this->myMeals();
            return;
        }

        $svc = $this->mealService();
        $activeCycle = $svc->getCurrentCycle();
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $activeCycle['start_date']);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $activeCycle['end_date']);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        $branchId   = (int) ($_GET['office_branch_id'] ?? 0);
        $rawTab     = (string) ($_GET['tab'] ?? 'tracker');
        $tab        = in_array($rawTab, ['tracker', 'active_report', 'guests', 'switch_logs'], true) ? $rawTab : 'tracker';
        $reportDate = $this->sanitizeDate($_GET['report_date'] ?? null, date('Y-m-d'));

        $data         = $svc->getWorkplaceData($fromDate, $toDate, $branchId);
        $projId       = (int) ($data['project']['id'] ?? 0);
        $activeReport = $tab === 'active_report' ? $svc->getActiveMealReport($projId, $reportDate) : null;
        $switchLogs   = $tab === 'switch_logs'   ? $svc->getBranchSwitchLogs($projId, null, 200) : [];

        $this->renderV2('payroll/meals', [
            'page_title'       => 'HRM V2 - Office Meal Workplace & Tracker',
            'canManage'        => true,
            'tab'              => $tab,
            'fromDate'         => $fromDate,
            'toDate'           => $toDate,
            'reportDate'       => $reportDate,
            'selectedBranchId' => $branchId,
            'activeCycle'      => $activeCycle,
            'availableCycles'  => $svc->getAvailableCycles(6, 1),
            'workplace'        => $data,
            'activeReport'     => $activeReport,
            'switchLogs'       => $switchLogs,
        ]);
    }

    public function myMeals(): void
    {
        $this->requirePerm(['HRM V2: Self Service', 'HRM V2: Meal Manage']);
        $svc = $this->mealService();
        $activeCycle = $svc->getCurrentCycle();
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $activeCycle['start_date']);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $activeCycle['end_date']);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $empId   = (int) $this->currentUser['employee_id'];
        $history = $svc->getMyMealHistory($empId, $fromDate, $toDate);

        $this->renderV2('payroll/my_meals', [
            'page_title'      => 'HRM V2 - My Subsidized Meal Service',
            'canManage'       => \hrmV2Can('HRM V2: Meal Manage'),
            'fromDate'        => $fromDate,
            'toDate'          => $toDate,
            'activeCycle'     => $activeCycle,
            'availableCycles' => $svc->getAvailableCycles(6, 1),
            'history'         => $history,
        ]);
    }

    public function toggleAllTimeMeal(): void
    {
        $this->requirePerm(['HRM V2: Self Service', 'HRM V2: Meal Manage']);
        $canManage = \hrmV2Can('HRM V2: Meal Manage');
        $isAjax    = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        // Anti-IDOR: only HR/Admin can toggle another employee's meal service
        $targetEmpId = $canManage && !empty($_POST['employee_id'])
            ? (int) $_POST['employee_id']
            : (int) $this->currentUser['employee_id'];

        if ($targetEmpId <= 0) {
            if ($isAjax) $this->json(['success' => false, 'message' => 'No employee profile linked.'], 422);
            $this->flash('error', 'No employee profile linked.');
            $this->redirect('hrm-v2/my-meals');
        }

        $action = isset($_POST['action']) ? trim((string) $_POST['action']) : null;
        $newOn  = $this->mealService()->toggleAllTimeMeal($targetEmpId, $action);

        if ($isAjax) {
            $this->json([
                'success'           => true,
                'employee_id'       => $targetEmpId,
                'is_meal_deduction' => $newOn,
                'message'           => $newOn ? 'Subsidized Meal Service turned ON.' : 'Subsidized Meal Service turned OFF.',
            ]);
        }

        $this->flash('success', $newOn ? 'Your Office Subsidized Meal Service is now ON.' : 'Your Office Subsidized Meal Service is now OFF.');
        $back = trim((string) ($_POST['redirect_to'] ?? 'hrm-v2/my-meals'));
        $this->redirect(str_starts_with($back, 'hrm-v2/') ? $back : 'hrm-v2/my-meals');
    }

    public function toggleDailyMeal(): void
    {
        $this->requirePerm(['HRM V2: Self Service', 'HRM V2: Meal Manage']);
        $canManage = \hrmV2Can('HRM V2: Meal Manage');
        $targetEmpId = $canManage && !empty($_POST['employee_id'])
            ? (int) $_POST['employee_id']
            : (int) $this->currentUser['employee_id'];

        if ($targetEmpId <= 0) {
            $this->flash('error', 'No employee profile linked.');
            $this->redirect('hrm-v2/my-meals');
        }

        $date   = $this->sanitizeDate($_POST['opt_out_date'] ?? ($_POST['date'] ?? null), date('Y-m-d'));
        $action = isset($_POST['action']) ? trim((string) $_POST['action']) : null;
        $reason = trim((string) ($_POST['reason'] ?? ''));

        $res = $this->mealService()->toggleDailyMeal($targetEmpId, $date, $action, $reason, $canManage && !empty($_POST['hr_override']));
        $this->flash($res['success'] ? 'success' : 'error', $res['message']);

        $back = trim((string) ($_POST['redirect_to'] ?? 'hrm-v2/my-meals'));
        $this->redirect(str_starts_with($back, 'hrm-v2/') ? $back : 'hrm-v2/my-meals');
    }

    public function toggleMealOptOut(): void
    {
        $_POST['action'] = 'opt_out';
        $this->toggleDailyMeal();
    }

    /**
     * Employee Self-Service or HR/Admin Daily Meal Office Branch Switch / Visiting Transfer
     * Logs directly into shared `meal_branch_switch_logs` & updates `meal_records.office_branch_id` + `is_branch_overridden = 1`!
     */
    public function switchMealBranch(): void
    {
        $this->requirePerm(['HRM V2: Self Service', 'HRM V2: Meal Manage']);
        $canManage = \hrmV2Can('HRM V2: Meal Manage');
        $isAdminTransfer = $canManage && !empty($_POST['admin_transfer']);

        $empId = $isAdminTransfer && !empty($_POST['employee_id'])
            ? (int) $_POST['employee_id']
            : (int) $this->currentUser['employee_id'];
        $targetBranchId = (int) ($_POST['branch_id'] ?? 0);
        $dateStr = $this->sanitizeDate($_POST['meal_date'] ?? null, date('Y-m-d'));
        $note    = trim((string) ($_POST['note'] ?? ''));
        $projId  = (int) ($_POST['meal_project_id'] ?? 0) ?: null;
        $isConsumed = isset($_POST['is_consumed']) ? ((int) $_POST['is_consumed'] === 1 ? 1 : 0) : null;
        $back = trim((string) ($_POST['redirect_to'] ?? ($isAdminTransfer ? 'hrm-v2/meals?tab=active_report&report_date=' . urlencode($dateStr) : 'hrm-v2/my-meals')));
        if (!str_starts_with($back, 'hrm-v2/')) {
            $back = 'hrm-v2/my-meals';
        }

        if ($empId <= 0 || $targetBranchId <= 0) {
            $this->flash('error', 'Please select a valid employee and office branch.');
            $this->redirect($back);
        }

        // Cutoff check for non-HR/Admin employee self-service switching today's lunch office
        if (!$canManage && $dateStr === date('Y-m-d') && (int) date('H') >= 11) {
            $this->flash('error', "Today's meal cutoff time (11:00 AM) has passed. Office branch cannot be changed after 11:00 AM.");
            $this->redirect($back);
        }

        $res = $this->mealService()->switchMealBranch($empId, $dateStr, $targetBranchId, $isConsumed, $projId, [
            'user_id'   => (int) $this->currentUser['user_id'],
            'user_name' => (string) ($this->currentUser['full_name'] ?? 'User'),
            'source'    => $isAdminTransfer ? 'admin_transfer' : 'employee_self',
            'note'      => $note !== '' ? $note : null,
        ]);

        if (!empty($res['success'])) {
            $bName = $res['branch_name'] ?? 'selected office';
            $msg = $isAdminTransfer
                ? (($res['employee_name'] ?? 'Employee') . "'s meal on {$dateStr} transferred to {$bName} (Active Meal Report updated).")
                : (!empty($res['is_visiting'])
                    ? "Today's lunch office switched to {$bName} (Visiting). Active Meal Report updated."
                    : "Today's lunch office restored to your Home Branch ({$bName}).");
            $this->flash('success', $msg);
        } else {
            $this->flash('error', $res['message'] ?? 'Could not switch meal office branch.');
        }
        $this->redirect($back);
    }

    public function updateMealCell(): void
    {
        $this->requirePerm('HRM V2: Meal Manage');
        $empId      = (int) ($_POST['employee_id'] ?? 0);
        $date       = $this->sanitizeDate($_POST['date'] ?? null, date('Y-m-d'));
        $isConsumed = !empty($_POST['is_consumed']) && $_POST['is_consumed'] !== '0' && $_POST['is_consumed'] !== 'false';
        $projId     = (int) ($_POST['meal_project_id'] ?? 0);

        if ($empId <= 0) {
            $this->json(['success' => false, 'message' => 'Invalid employee ID.'], 422);
        }

        $remarks = $isConsumed ? 'Updated by HR (Office Meal Tracker)' : 'Skipped by HR (Office Meal Tracker)';
        $ok = $this->mealService()->upsertMealRecord($empId, $date, $isConsumed, true, $remarks, $projId > 0 ? $projId : null);

        $this->json([
            'success'     => $ok,
            'employee_id' => $empId,
            'date'        => $date,
            'is_consumed' => $isConsumed,
        ]);
    }

    public function syncMealsFromAttendance(): void
    {
        $this->requirePerm('HRM V2: Meal Manage');
        $svc = $this->mealService();
        $cur = $svc->getCurrentCycle();
        $fromDate = $this->sanitizeDate($_POST['from_date'] ?? null, $cur['start_date']);
        $toDate   = $this->sanitizeDate($_POST['to_date'] ?? null, $cur['end_date']);
        $branchId = (int) ($_POST['office_branch_id'] ?? 0);
        $uid      = (int) $this->currentUser['user_id'];

        $res = $svc->syncAttendanceWithMeals($fromDate, $toDate, $branchId > 0 ? $branchId : null, $uid);
        $this->flash(
            'success',
            "Attendance -> Meal Sync complete ({$fromDate} to {$toDate}): {$res['synced']} meal(s) auto-counted from Present/Late attendance, {$res['skipped_opt_out']} opt-out(s) respected."
        );
        $qs = 'from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . ($branchId > 0 ? '&office_branch_id=' . $branchId : '');
        $this->redirect('hrm-v2/meals?' . $qs);
    }

    public function exportMealsCsv(): void
    {
        $this->requirePerm(['HRM V2: Meal Manage', 'HRM V2: Self Service']);
        $svc = $this->mealService();
        $cur = $svc->getCurrentCycle();
        $fromDate = $this->sanitizeDate($_GET['from_date'] ?? null, $cur['start_date']);
        $toDate   = $this->sanitizeDate($_GET['to_date'] ?? null, $cur['end_date']);
        $mode     = trim((string) ($_GET['mode'] ?? 'my'));

        header('Content-Type: text/csv; charset=utf-8');
        if ($mode === 'workplace' && \hrmV2Can('HRM V2: Meal Manage')) {
            $branchId = (int) ($_GET['office_branch_id'] ?? 0);
            $wp = $svc->getWorkplaceData($fromDate, $toDate, $branchId);
            header('Content-Disposition: attachment; filename="office_meal_workplace_' . $fromDate . '_to_' . $toDate . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Employee ID', 'Employee Name', 'Department', 'Branch', 'Meal Service', 'Rate (BDT)', 'Total Meals', 'Total Deduction (BDT)']);
            foreach ($wp['employees'] as $e) {
                $eid = (int) $e['id'];
                $cnt = (int) ($wp['consumed_totals'][$eid] ?? 0);
                $r   = $e['rate_info'];
                fputcsv($out, [
                    $e['employee_id'] ?: ('#' . $eid),
                    $e['full_name'],
                    $e['dept_name'],
                    $e['branch_name'],
                    $r['enrolled'] ? 'ON' : 'OFF',
                    number_format($r['effective_rate'], 2, '.', ''),
                    $cnt,
                    number_format($cnt * $r['effective_rate'], 2, '.', ''),
                ]);
            }
            fclose($out);
            exit;
        }

        $empId = (int) $this->currentUser['employee_id'];
        $hist  = $svc->getMyMealHistory($empId, $fromDate, $toDate);
        header('Content-Disposition: attachment; filename="my_meal_history_' . $fromDate . '_to_' . $toDate . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Branch', 'Attendance Status', 'Meal Status', 'Source / Remarks', 'Last Updated', 'Charge (BDT)']);
        foreach ($hist['records'] as $r) {
            fputcsv($out, [
                $r['meal_date'],
                $r['branch_name'],
                $r['att_status'],
                $r['is_consumed'] ? 'Meal Taken' : ($r['is_opted_out'] ? 'Opted Out' : 'Skipped'),
                $r['remarks'],
                $r['updated_at'] ?: '-',
                number_format((float) $r['charge'], 2, '.', ''),
            ]);
        }
        fclose($out);
        exit;
    }

    public function saveGuestMeal(): void
    {
        $this->requirePerm('HRM V2: Meal Manage');
        $projId   = (int) ($_POST['meal_project_id'] ?? 0) ?: null;
        $branchId = (int) ($_POST['office_branch_id'] ?? 0) ?: null;
        $date     = $this->sanitizeDate($_POST['meal_date'] ?? null, date('Y-m-d'));
        $count    = max(1, (int) ($_POST['guest_count'] ?? 1));
        $remarks  = trim($_POST['remarks'] ?? '');

        $this->execute(
            "INSERT INTO meal_guest_records (meal_project_id, office_branch_id, meal_date, guest_count, remarks, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())",
            'iisis',
            [$projId, $branchId, $date, $count, $remarks]
        );
        $this->flash('success', "Logged {$count} guest meal(s) for {$date} (Active Meal Report updated).");
        $back = trim((string) ($_POST['redirect_to'] ?? 'hrm-v2/meals?tab=guests'));
        $this->redirect(str_starts_with($back, 'hrm-v2/') ? $back : 'hrm-v2/meals?tab=guests');
    }
}
