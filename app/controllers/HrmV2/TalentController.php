<?php

namespace HrmV2;

class TalentController extends BaseHrmV2Controller
{
    public function index(): void
    {
        $this->requirePerm(['HRM V2: Manpower Requisition', 'HRM V2: ATS Manage', 'HRM V2: Upcoming Joining & Offer']);
        $allowed = ['requisitions', 'jobs', 'candidates', 'joinings', 'offers'];
        $rawTab = (string) ($_GET['tab'] ?? 'candidates');
        $tab = in_array($rawTab, $allowed, true) ? $rawTab : 'candidates';

        // Ensure ats_job_postings exists gracefully (some V1 installs may not have run ATS jobs SQL)
        $hasJobsTable = (bool) $this->fetchOne("SHOW TABLES LIKE 'ats_job_postings'");
        $jobs = $hasJobsTable ? $this->fetchAll("SELECT * FROM ats_job_postings ORDER BY id DESC LIMIT 100") : [];

        $requisitions = $this->fetchAll("
            SELECT r.*, COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name, u.full_name AS requester_name
            FROM manpower_requisitions r
            LEFT JOIN departments d ON d.id = r.department_id
            LEFT JOIN designations dg ON dg.id = r.designation_id
            LEFT JOIN users u ON u.id = r.created_by
            ORDER BY r.id DESC LIMIT 100
        ");

        $candidates = $this->fetchAll("
            SELECT id, job_id, name, phone, email, position, department, source, stage, invitation_status, interview_date, expected_salary, hired, joining_date
            FROM ats_candidates
            WHERE deleted_at IS NULL
            ORDER BY id DESC LIMIT 250
        ");

        $joinings = $this->fetchAll("
            SELECT j.*, COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name, COALESCE(b.name,'') AS branch_name
            FROM hrm_upcoming_joinings j
            LEFT JOIN departments d ON d.id = j.department_id
            LEFT JOIN designations dg ON dg.id = j.designation_id
            LEFT JOIN office_branches b ON b.id = j.office_branch_id
            ORDER BY j.id DESC LIMIT 100
        ");

        $offers = $this->fetchAll("
            SELECT o.*, j.full_name, j.phone, j.email
            FROM hrm_offer_letters o
            INNER JOIN hrm_upcoming_joinings j ON j.id = o.joining_id
            ORDER BY o.id DESC LIMIT 100
        ");

        $this->renderV2('recruitment/index', [
            'page_title'   => 'HRM V2 - Manpower, ATS Recruitment, Joining & Offer Letters',
            'tab'          => $tab,
            'hasJobsTable' => $hasJobsTable,
            'requisitions' => $requisitions,
            'jobs'         => $jobs,
            'candidates'   => $candidates,
            'joinings'     => $joinings,
            'offers'       => $offers,
            'departments'  => $this->fetchAll("SELECT id, name FROM departments ORDER BY name ASC"),
            'designations' => $this->fetchAll("SELECT id, name FROM designations ORDER BY name ASC"),
            'branches'     => $this->fetchAll("SELECT id, name FROM office_branches ORDER BY name ASC"),
            'shifts'       => $this->fetchAll("SELECT id, name FROM shifts ORDER BY name ASC"),
        ]);
    }

    public function saveRequisition(): void
    {
        $this->requirePerm('HRM V2: Manpower Requisition');
        $uid     = (int) $this->currentUser['user_id'];
        $deptId  = (int) ($_POST['department_id'] ?? 0) ?: null;
        $desigId = (int) ($_POST['designation_id'] ?? 0) ?: null;
        $title   = trim($_POST['job_title'] ?? '');
        $vac     = max(1, (int) ($_POST['no_of_vacancies'] ?? 1));
        $exp     = trim($_POST['job_experience'] ?? '');
        $fillBy  = $this->sanitizeDate($_POST['to_be_filled_before'] ?? null, date('Y-m-d', strtotime('+30 days')));
        $reqType = trim($_POST['requirement_type'] ?? 'New Position');
        $reason  = trim($_POST['reason'] ?? '');
        $jd      = trim($_POST['job_description'] ?? '');

        if ($title === '') {
            $this->flash('error', 'Job title is required.');
            $this->redirect('hrm-v2/recruitment?tab=requisitions');
        }
        $this->execute(
            "INSERT INTO manpower_requisitions (created_by, department_id, designation_id, job_title, no_of_vacancies, job_experience, to_be_filled_before, requirement_type, reason, job_description, status, hr_status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,'Pending','Pending',NOW(),NOW())",
            'iiisisssss',
            [$uid, $deptId, $desigId, $title, $vac, $exp, $fillBy, $reqType, $reason, $jd]
        );
        $this->flash('success', 'Manpower requisition submitted.');
        $this->redirect('hrm-v2/recruitment?tab=requisitions');
    }

    public function requisitionAction(): void
    {
        $this->requirePerm(['HRM V2: Manpower Requisition', 'HRM V2: HR Approval Hub']);
        $id       = (int) ($_POST['id'] ?? 0);
        $decision = ($_POST['decision'] ?? 'Approved') === 'Rejected' ? 'Rejected' : 'Approved';
        $uid      = (int) $this->currentUser['user_id'];
        $uName    = $this->currentUser['full_name'];

        $this->execute(
            "UPDATE manpower_requisitions SET status=?, approved_by=?, approver_name_snapshot=?, approved_at=NOW(), hr_status=?, hr_updated_by=?, hr_updated_at=NOW(), updated_at=NOW() WHERE id=?",
            'sissii',
            [$decision, $uid, $uName, $decision, $uid, $id]
        );
        $this->flash('success', "Manpower requisition #{$id} marked {$decision} by {$uName}.");
        $this->redirect('hrm-v2/recruitment?tab=requisitions');
    }

    public function saveJob(): void
    {
        $this->requirePerm('HRM V2: ATS Manage');
        $hasJobsTable = (bool) $this->fetchOne("SHOW TABLES LIKE 'ats_job_postings'");
        if (!$hasJobsTable) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `ats_job_postings` (`id` INT AUTO_INCREMENT PRIMARY KEY, `title` VARCHAR(200) NOT NULL, `department_id` INT NULL, `department_name` VARCHAR(120) NULL, `employment_type` VARCHAR(40) DEFAULT 'Full-Time', `location` VARCHAR(150) DEFAULT 'Dhaka', `vacancies` INT DEFAULT 1, `deadline` DATE NULL, `description` TEXT NULL, `status` VARCHAR(30) DEFAULT 'Published', `created_by` INT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
        }
        $title = trim($_POST['title'] ?? '');
        $deptId = (int) ($_POST['department_id'] ?? 0) ?: null;
        $dRow = $deptId ? $this->fetchOne("SELECT name FROM departments WHERE id = ? LIMIT 1", 'i', [$deptId]) : null;
        $dName = $dRow['name'] ?? '';
        $empType = trim($_POST['employment_type'] ?? 'Full-Time');
        $loc = trim($_POST['location'] ?? 'Dhaka Head Office');
        $vac = max(1, (int) ($_POST['vacancies'] ?? 1));
        $deadline = $this->sanitizeDate($_POST['deadline'] ?? null, date('Y-m-d', strtotime('+21 days')));
        $desc = trim($_POST['description'] ?? '');
        $uid = (int) $this->currentUser['user_id'];

        if ($title === '') {
            $this->flash('error', 'Job circular title is required.');
            $this->redirect('hrm-v2/recruitment?tab=jobs');
        }
        $this->execute(
            "INSERT INTO ats_job_postings (title, department_id, department_name, employment_type, location, vacancies, deadline, description, status, created_by) VALUES (?,?,?,?,?,?,?,?,'Published',?)",
            'sisssissi',
            [$title, $deptId, $dName, $empType, $loc, $vac, $deadline, $desc, $uid]
        );
        $this->flash('success', 'Job circular published.');
        $this->redirect('hrm-v2/recruitment?tab=jobs');
    }

    public function saveCandidate(): void
    {
        $this->requirePerm('HRM V2: ATS Manage');
        $name   = trim($_POST['name'] ?? '');
        $phone  = trim($_POST['phone'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $pos    = trim($_POST['position'] ?? '');
        $dept   = trim($_POST['department'] ?? '');
        $source = trim($_POST['source'] ?? 'Direct');
        $stage  = trim($_POST['stage'] ?? 'Applied');
        $expSal = trim($_POST['expected_salary'] ?? '');
        $uid    = (int) $this->currentUser['user_id'];

        if ($name === '') {
            $this->flash('error', 'Candidate name is required.');
            $this->redirect('hrm-v2/recruitment?tab=candidates');
        }
        $this->execute(
            "INSERT INTO ats_candidates (name, phone, email, position, department, source, stage, expected_salary, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())",
            'ssssssssi',
            [$name, $phone, $email, $pos, $dept, $source, $stage, $expSal, $uid]
        );
        $this->flash('success', 'Candidate added to ATS pipeline.');
        $this->redirect('hrm-v2/recruitment?tab=candidates');
    }

    public function saveJoining(): void
    {
        $this->requirePerm('HRM V2: Upcoming Joining & Offer');
        $name   = trim($_POST['full_name'] ?? '');
        $phone  = trim($_POST['phone'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $deptId = (int) ($_POST['department_id'] ?? 0) ?: null;
        $desigId= (int) ($_POST['designation_id'] ?? 0) ?: null;
        $brId   = (int) ($_POST['office_branch_id'] ?? 0) ?: null;
        $shId   = (int) ($_POST['shift_id'] ?? 0) ?: null;
        $jDate  = $this->sanitizeDate($_POST['expected_joining_date'] ?? null, date('Y-m-d', strtotime('+7 days')));
        $salary = \hrmV2CanViewSalary() ? (float) ($_POST['offered_gross_salary'] ?? 0) : 0;
        $type   = trim($_POST['employment_type'] ?? 'Permanent');
        $uid    = (int) $this->currentUser['user_id'];

        if ($name === '') {
            $this->flash('error', 'Full name is required.');
            $this->redirect('hrm-v2/recruitment?tab=joinings');
        }
        $this->execute(
            "INSERT INTO hrm_upcoming_joinings (full_name, phone, email, department_id, designation_id, office_branch_id, shift_id, expected_joining_date, offered_gross_salary, employment_type, status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,'Pending Offer',?)",
            'sssiiiisdsi',
            [$name, $phone, $email, $deptId, $desigId, $brId, $shId, $jDate, $salary, $type, $uid]
        );
        $this->flash('success', 'Upcoming joining record created.');
        $this->redirect('hrm-v2/recruitment?tab=joinings');
    }

    public function saveOfferLetter(): void
    {
        $this->requirePerm('HRM V2: Upcoming Joining & Offer');
        $joiningId = (int) ($_POST['joining_id'] ?? 0);
        $j = $this->fetchOne("SELECT j.*, COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name FROM hrm_upcoming_joinings j LEFT JOIN departments d ON d.id=j.department_id LEFT JOIN designations dg ON dg.id=j.designation_id WHERE j.id = ? LIMIT 1", 'i', [$joiningId]);
        if (!$j) {
            $this->flash('error', 'Upcoming joining record not found.');
            $this->redirect('hrm-v2/recruitment?tab=offers');
        }
        $ref   = 'TPHL/HR/OFFER/' . date('Y') . '/' . str_pad((string) rand(100, 999), 3, '0', STR_PAD_LEFT);
        $subj  = 'Official Offer of Employment — ' . ($j['desig_name'] ?: 'Team Member');
        $sal   = (float) $j['offered_gross_salary'];
        $sigN  = trim($_POST['signatory_name'] ?? 'Head of Human Resources');
        $sigT  = trim($_POST['signatory_title'] ?? 'Human Resources Department');
        $body  = "Dear {$j['full_name']},\n\nWe are pleased to offer you the position of " . ($j['desig_name'] ?: 'Executive')
               . " in the " . ($j['dept_name'] ?: 'Operations') . " Department at The Premium Homes Ltd.\n\n"
               . "Your expected date of joining is " . \hrmV2Date($j['expected_joining_date']) . ".\n"
               . ($sal > 0 ? "Your consolidated monthly gross compensation will be TK. " . number_format($sal, 2) . ".\n\n" : "\n")
               . "Please confirm your acceptance by signing and returning a copy of this letter.\n\nWarm regards,\n{$sigN}\n{$sigT}";
        $uid   = (int) $this->currentUser['user_id'];

        $this->execute(
            "INSERT INTO hrm_offer_letters (joining_id, ref_number, offer_date, joining_date, subject, body_html, offered_salary, signatory_name, signatory_title, status, created_by) VALUES (?,?,CURDATE(),?,?,?,?,?,?,'Offer Sent',?)",
            'issssdssi',
            [$joiningId, $ref, $j['expected_joining_date'], $subj, $body, $sal, $sigN, $sigT, $uid]
        );
        $this->execute("UPDATE hrm_upcoming_joinings SET status = 'Offer Sent' WHERE id = ?", 'i', [$joiningId]);
        $this->flash('success', 'Automated Offer Letter generated (' . $ref . ').');
        $this->redirect('hrm-v2/recruitment?tab=offers');
    }

    public function printOfferLetter($id): void
    {
        $this->requirePerm('HRM V2: Upcoming Joining & Offer');
        $offer = $this->fetchOne("SELECT o.*, j.full_name, j.phone, j.email, COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name FROM hrm_offer_letters o INNER JOIN hrm_upcoming_joinings j ON j.id=o.joining_id LEFT JOIN departments d ON d.id=j.department_id LEFT JOIN designations dg ON dg.id=j.designation_id WHERE o.id = ? LIMIT 1", 'i', [(int) $id]);
        if (!$offer) {
            $this->flash('error', 'Offer letter not found.');
            $this->redirect('hrm-v2/recruitment?tab=offers');
        }
        $this->renderV2('recruitment/offer_print', [
            'page_title' => 'Offer Letter ' . $offer['ref_number'],
            'offer'      => $offer,
        ]);
    }

    public function onboardJoining($id): void
    {
        $this->requirePerm('HRM V2: Employee Manage');
        $j = $this->fetchOne("SELECT * FROM hrm_upcoming_joinings WHERE id = ? LIMIT 1", 'i', [(int) $id]);
        if (!$j || !empty($j['converted_employee_id'])) {
            $this->flash('error', 'Joining record not found or already onboarded.');
            $this->redirect('hrm-v2/recruitment?tab=joinings');
        }
        $smart = \hrmV2GenerateSmartEmployeeCode($this->db, (int) ($j['office_branch_id'] ?: 1), (int) ($j['department_id'] ?: 1), $j['expected_joining_date'], true);
        $uid   = (int) $this->currentUser['user_id'];
        $gross = (float) $j['offered_gross_salary'];
        $basic = round($gross * 0.60, 2);
        $usernameSafe = 'emp_' . $smart;
        $passHash     = password_hash($smart, PASSWORD_BCRYPT);
        $phoneSafe    = !empty($j['phone']) ? $j['phone'] : '00000000000';
        $emailSafe    = !empty($j['email']) ? $j['email'] : ('emp.' . $smart . '@dpremiumhomes.local');
        $deptSafe     = !empty($j['department_id']) ? (int) $j['department_id'] : 1;

        $this->execute(
            "INSERT INTO employees (full_name, employee_id, smart_employee_code, username, password, phone, email, address, department_id, designation_id, office_branch_id, shift_id, joining_date, employee_type, employee_status, gross_salary, basic_salary, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,'Dhaka',?,?,?,?,?,?,'Active',?,?,?,NOW(),NOW())",
            'sssssssiiiissddi',
            [$j['full_name'], $smart, $smart, $usernameSafe, $passHash, $phoneSafe, $emailSafe, $deptSafe, $j['designation_id'], $j['office_branch_id'], $j['shift_id'], $j['expected_joining_date'], $j['employment_type'], $gross, $basic, $uid]
        );
        $empId = (int) $this->db->insert_id;
        $this->execute("UPDATE hrm_upcoming_joinings SET status='Joined', converted_employee_id=? WHERE id=?", 'ii', [$empId, (int) $j['id']]);
        $this->flash('success', $j['full_name'] . ' onboarded into Employee Directory with Smart ID ' . $smart . '!');
        $this->redirect('hrm-v2/employees/view/' . $empId);
    }
}
