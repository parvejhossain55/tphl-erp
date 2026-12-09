<?php

namespace HrmV2;

class LifecycleController extends BaseHrmV2Controller
{
    public function appraisals(): void
    {
        $this->requirePerm('HRM V2: Increment & Promotion');

        $criteria = $this->fetchAll("SELECT * FROM hrm_evaluation_criteria WHERE is_active = 1 ORDER BY sort_order ASC");
        $appraisals = $this->fetchAll("
            SELECT ip.*, e.full_name, e.employee_id AS emp_code,
                   COALESCE(d.name,'') AS dept_name,
                   COALESCE(dg1.name,'') AS current_desig,
                   COALESCE(dg2.name,'') AS proposed_desig
            FROM hrm_increment_promotions ip
            INNER JOIN employees e ON e.id = ip.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg1 ON dg1.id = ip.current_designation_id
            LEFT JOIN designations dg2 ON dg2.id = ip.proposed_designation_id
            ORDER BY ip.id DESC LIMIT 100
        ");

        $this->renderV2('lifecycle/appraisals', [
            'page_title'   => 'HRM V2 - Increment & Promotion Appraisals',
            'criteria'     => $criteria,
            'appraisals'   => $appraisals,
            'employees'    => $this->fetchAll("SELECT id, full_name, employee_id, designation_id, gross_salary FROM employees WHERE deleted_at IS NULL ORDER BY full_name ASC"),
            'designations' => $this->fetchAll("SELECT id, name FROM designations ORDER BY name ASC"),
        ]);
    }

    public function saveAppraisal(): void
    {
        $this->requirePerm('HRM V2: Increment & Promotion');
        $empId  = (int) ($_POST['employee_id'] ?? 0);
        $cycle  = trim($_POST['review_cycle'] ?? ('Annual ' . date('Y')));
        $aType  = trim($_POST['action_type'] ?? 'Increment');
        $pDesig = (int) ($_POST['proposed_designation_id'] ?? 0) ?: null;
        $incAmt = \hrmV2CanViewSalary() ? (float) ($_POST['increment_amount'] ?? 0) : 0;
        $effDt  = $this->sanitizeDate($_POST['effective_date'] ?? null, date('Y-m-01', strtotime('+1 month')));
        $just   = trim($_POST['justification'] ?? '');
        $uid    = (int) $this->currentUser['user_id'];
        $uName  = $this->currentUser['full_name'];

        $emp = $this->fetchOne("SELECT id, designation_id, gross_salary FROM employees WHERE id = ? LIMIT 1", 'i', [$empId]);
        if (!$emp) {
            $this->flash('error', 'Please select a valid employee.');
            $this->redirect('hrm-v2/appraisals');
        }
        $curGross = (float) ($emp['gross_salary'] ?? 0);
        $propGross = $curGross + $incAmt;
        $curDesig = (int) ($emp['designation_id'] ?? 0) ?: null;

        $scores = $_POST['scores'] ?? [];
        $totalScore = 0;
        foreach ($scores as $sc) {
            $totalScore += (float) $sc;
        }
        $maxRow = $this->fetchOne("SELECT COALESCE(SUM(max_score),60) AS ms FROM hrm_evaluation_criteria WHERE is_active = 1");
        $maxPossible = (float) ($maxRow['ms'] ?? 60);

        $this->execute(
            "INSERT INTO hrm_increment_promotions (employee_id, review_cycle, action_type, current_designation_id, proposed_designation_id, current_gross_salary, increment_amount, proposed_gross_salary, effective_date, total_score, max_possible_score, justification, supervisor_status, supervisor_by, supervisor_name_snapshot, supervisor_at, final_status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'Approved',?,?,NOW(),'Pending',?)",
            'issiidddsddsisii',
            [$empId, $cycle, $aType, $curDesig, $pDesig ?: $curDesig, $curGross, $incAmt, $propGross, $effDt, $totalScore, $maxPossible, $just, $uid, $uName, $uid]
        );
        $appId = (int) $this->db->insert_id;

        foreach ($scores as $cid => $sc) {
            $cidInt = (int) $cid;
            $scVal = (float) $sc;
            $this->execute("INSERT INTO hrm_increment_promotion_scores (appraisal_id, criteria_id, score) VALUES (?,?,?)", 'iid', [$appId, $cidInt, $scVal]);
        }
        $this->execute("INSERT INTO hrm_increment_promotion_logs (appraisal_id, stage, action, actor_user_id, actor_name_snapshot, remarks, acted_at) VALUES (?,'Supervisor','Submitted',?,?,?,NOW())", 'iiss', [$appId, $uid, $uName, $just]);

        $this->flash('success', 'Appraisal & increment proposal submitted.');
        $this->redirect('hrm-v2/appraisals');
    }

    public function appraisalAction(): void
    {
        $this->requirePerm('HRM V2: Increment & Promotion');
        $id       = (int) ($_POST['id'] ?? 0);
        $stage    = trim($_POST['stage'] ?? 'hr'); // hr | mgmt | apply
        $decision = ($_POST['decision'] ?? 'Approved') === 'Rejected' ? 'Rejected' : 'Approved';
        $uid      = (int) $this->currentUser['user_id'];
        $uName    = $this->currentUser['full_name'];

        $row = $this->fetchOne("SELECT * FROM hrm_increment_promotions WHERE id = ? LIMIT 1", 'i', [$id]);
        if (!$row) { $this->redirect('hrm-v2/appraisals'); }

        if ($stage === 'hr') {
            $fSt = $decision === 'Rejected' ? 'Rejected' : 'Pending';
            $this->execute("UPDATE hrm_increment_promotions SET hr_status=?, hr_by=?, hr_name_snapshot=?, hr_at=NOW(), final_status=? WHERE id=?", 'sissi', [$decision, $uid, $uName, $fSt, $id]);
        } elseif ($stage === 'mgmt') {
            $this->execute("UPDATE hrm_increment_promotions SET mgmt_status=?, mgmt_by=?, mgmt_name_snapshot=?, mgmt_at=NOW(), final_status=? WHERE id=?", 'sissi', [$decision, $uid, $uName, $decision, $id]);
        } elseif ($stage === 'apply' && $row['final_status'] === 'Approved' && (int) $row['applied_to_profile'] === 0) {
            $newGross = (float) $row['proposed_gross_salary'];
            $newBasic = round($newGross * 0.60, 2);
            $newDesig = (int) ($row['proposed_designation_id'] ?: $row['current_designation_id']);
            $this->execute("UPDATE employees SET gross_salary=?, basic_salary=?, designation_id=?, updated_at=NOW() WHERE id=?", 'ddii', [$newGross, $newBasic, $newDesig, (int) $row['employee_id']]);
            $this->execute("UPDATE hrm_increment_promotions SET applied_to_profile=1, applied_at=NOW(), final_status='Completed' WHERE id=?", 'i', [$id]);
        }
        $this->execute("INSERT INTO hrm_increment_promotion_logs (appraisal_id, stage, action, actor_user_id, actor_name_snapshot, acted_at) VALUES (?,?,?,?,?,NOW())", 'issis', [$id, strtoupper($stage), $decision, $uid, $uName]);

        $this->flash('success', "Appraisal #{$id} updated ({$stage}) by {$uName}.");
        $this->redirect('hrm-v2/appraisals');
    }

    public function saveCriteria(): void
    {
        $this->requirePerm('HRM V2: Increment & Promotion');
        $title = trim($_POST['title'] ?? '');
        $cat   = trim($_POST['category'] ?? 'Performance');
        $max   = max(5, (int) ($_POST['max_score'] ?? 10));
        if ($title !== '') {
            $this->execute("INSERT INTO hrm_evaluation_criteria (title, category, max_score, is_active, sort_order) VALUES (?,?,?,1,99)", 'ssi', [$title, $cat, $max]);
            $this->flash('success', 'Appraisal criterion added.');
        }
        $this->redirect('hrm-v2/appraisals');
    }

    public function offboarding(): void
    {
        $this->requirePerm('HRM V2: Offboarding & Clearance');
        $selectedId = (int) ($_GET['id'] ?? 0);

        $cases = $this->fetchAll("
            SELECT o.*, e.full_name, e.employee_id AS emp_code, COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name
            FROM hrm_offboardings o
            INNER JOIN employees e ON e.id = o.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            ORDER BY o.id DESC LIMIT 100
        ");

        if ($selectedId <= 0 && !empty($cases)) {
            $selectedId = (int) $cases[0]['id'];
        }
        $clearances = $selectedId > 0 ? $this->fetchAll("SELECT * FROM hrm_offboarding_clearances WHERE offboarding_id = ? ORDER BY id ASC", 'i', [$selectedId]) : [];
        $questions  = $this->fetchAll("SELECT * FROM hrm_exit_interview_questions WHERE is_active = 1 ORDER BY sort_order ASC");

        $this->renderV2('lifecycle/offboarding', [
            'page_title' => 'HRM V2 - Offboarding, Clearance & Final Settlement',
            'cases'      => $cases,
            'selectedId' => $selectedId,
            'clearances' => $clearances,
            'questions'  => $questions,
            'employees'  => $this->fetchAll("SELECT id, full_name, employee_id, gross_salary FROM employees WHERE deleted_at IS NULL ORDER BY full_name ASC"),
        ]);
    }

    public function saveOffboarding(): void
    {
        $this->requirePerm('HRM V2: Offboarding & Clearance');
        $empId  = (int) ($_POST['employee_id'] ?? 0);
        $sType  = trim($_POST['separation_type'] ?? 'Resignation');
        $nDate  = $this->sanitizeDate($_POST['notice_date'] ?? null, date('Y-m-d'));
        $lwd    = $this->sanitizeDate($_POST['last_working_day'] ?? null, date('Y-m-d', strtotime('+30 days')));
        $reason = trim($_POST['reason'] ?? '');
        $due    = \hrmV2CanViewSalary() ? (float) ($_POST['settlement_gross_due'] ?? 0) : 0;
        $ded    = \hrmV2CanViewSalary() ? (float) ($_POST['settlement_deductions'] ?? 0) : 0;
        $net    = max(0, $due - $ded);
        $uid    = (int) $this->currentUser['user_id'];
        $uName  = $this->currentUser['full_name'];

        if ($empId <= 0) {
            $this->flash('error', 'Please select an employee.');
            $this->redirect('hrm-v2/offboarding');
        }

        $this->execute(
            "INSERT INTO hrm_offboardings (employee_id, separation_type, notice_date, last_working_day, reason, settlement_gross_due, settlement_deductions, settlement_net_payable, final_status, created_by) VALUES (?,?,?,?,?,?,?,?,'Initiated',?)",
            'issssdddi',
            [$empId, $sType, $nDate, $lwd, $reason, $due, $ded, $net, $uid]
        );
        $offId = (int) $this->db->insert_id;

        // Auto-instantiate checklist items from templates
        $tpls = $this->fetchAll("SELECT * FROM hrm_offboarding_checklist_templates WHERE is_active = 1 ORDER BY sort_order ASC");
        foreach ($tpls as $t) {
            $this->execute(
                "INSERT INTO hrm_offboarding_clearances (offboarding_id, department_label, item_title, status) VALUES (?,?,?,'Pending')",
                'iss',
                [$offId, $t['department_label'], $t['item_title']]
            );
        }
        $this->execute("INSERT INTO hrm_offboarding_logs (offboarding_id, stage, action, actor_user_id, actor_name_snapshot, remarks, acted_at) VALUES (?,'Initiated','Created',?,?,?,NOW())", 'iiss', [$offId, $uid, $uName, $reason]);

        $this->flash('success', 'Offboarding case initiated with departmental clearance checklist.');
        $this->redirect('hrm-v2/offboarding?id=' . $offId);
    }

    public function updateClearance(): void
    {
        $this->requirePerm('HRM V2: Offboarding & Clearance');
        $cid   = (int) ($_POST['clearance_id'] ?? 0);
        $offId = (int) ($_POST['offboarding_id'] ?? 0);
        $stat  = ($_POST['status'] ?? 'Cleared') === 'Cleared' ? 'Cleared' : 'Pending';
        $dues  = (float) ($_POST['dues_amount'] ?? 0);
        $rem   = trim($_POST['remarks'] ?? '');
        $uid   = (int) $this->currentUser['user_id'];
        $uName = $this->currentUser['full_name'];

        $this->execute("UPDATE hrm_offboarding_clearances SET status=?, dues_amount=?, cleared_by=?, cleared_name_snapshot=?, cleared_at=NOW(), remarks=? WHERE id=?", 'sdissi', [$stat, $dues, $uid, $uName, $rem, $cid]);

        $pending = (int) (($this->fetchOne("SELECT COUNT(*) c FROM hrm_offboarding_clearances WHERE offboarding_id = ? AND status != 'Cleared'", 'i', [$offId])['c']) ?? 1);
        if ($pending === 0) {
            $this->execute("UPDATE hrm_offboardings SET clearance_status = 'Cleared' WHERE id = ?", 'i', [$offId]);
        }
        $this->flash('success', 'Clearance item updated by ' . $uName . '.');
        $this->redirect('hrm-v2/offboarding?id=' . $offId);
    }

    public function offboardingAction(): void
    {
        $this->requirePerm('HRM V2: Offboarding & Clearance');
        $id    = (int) ($_POST['id'] ?? 0);
        $stage = trim($_POST['stage'] ?? 'hr'); // hr | mgmt | deactivate
        $uid   = (int) $this->currentUser['user_id'];
        $uName = $this->currentUser['full_name'];

        $row = $this->fetchOne("SELECT * FROM hrm_offboardings WHERE id = ? LIMIT 1", 'i', [$id]);
        if (!$row) { $this->redirect('hrm-v2/offboarding'); }

        if ($stage === 'hr') {
            $this->execute("UPDATE hrm_offboardings SET hr_status='Approved', hr_by=?, hr_name_snapshot=?, hr_at=NOW() WHERE id=?", 'isi', [$uid, $uName, $id]);
        } elseif ($stage === 'mgmt') {
            $this->execute("UPDATE hrm_offboardings SET mgmt_status='Approved', mgmt_by=?, mgmt_name_snapshot=?, mgmt_at=NOW(), final_status='Approved' WHERE id=?", 'isi', [$uid, $uName, $id]);
        } elseif ($stage === 'deactivate') {
            $this->execute("UPDATE employees SET employee_status='Resigned', resign_date=?, updated_at=NOW() WHERE id=?", 'si', [$row['last_working_day'], (int) $row['employee_id']]);
            $this->execute("UPDATE hrm_offboardings SET final_status='Completed', deactivated_at=NOW() WHERE id=?", 'i', [$id]);
        }
        $this->execute("INSERT INTO hrm_offboarding_logs (offboarding_id, stage, action, actor_user_id, actor_name_snapshot, acted_at) VALUES (?,?,'Approved',?,?,NOW())", 'isis', [$id, strtoupper($stage), $uid, $uName]);

        $this->flash('success', "Offboarding #{$id} updated ({$stage}) by {$uName}.");
        $this->redirect('hrm-v2/offboarding?id=' . $id);
    }

    public function printSettlement($id): void
    {
        $this->requirePerm('HRM V2: Offboarding & Clearance');
        if (!\hrmV2CanViewSalary()) {
            $this->flash('error', 'Final settlement printout requires Confidential Salary permission.');
            $this->redirect('hrm-v2/offboarding');
        }
        $case = $this->fetchOne("
            SELECT o.*, e.full_name, e.employee_id AS emp_code, e.smart_employee_code, e.joining_date, e.gross_salary,
                   COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name
            FROM hrm_offboardings o
            INNER JOIN employees e ON e.id = o.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN designations dg ON dg.id = e.designation_id
            WHERE o.id = ? LIMIT 1
        ", 'i', [(int) $id]);
        if (!$case) { $this->redirect('hrm-v2/offboarding'); }
        $clearances = $this->fetchAll("SELECT * FROM hrm_offboarding_clearances WHERE offboarding_id = ?", 'i', [(int) $id]);

        $this->renderV2('lifecycle/settlement_print', [
            'page_title' => 'Final Settlement Sheet #' . $id,
            'case'       => $case,
            'clearances' => $clearances,
        ]);
    }
}
