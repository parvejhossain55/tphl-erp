<?php

namespace HrmV2;

class SupportController extends BaseHrmV2Controller
{
    public function letters(): void
    {
        $this->requirePerm('HRM V2: Letters & Signatures');
        $rawTab = (string) ($_GET['tab'] ?? 'letters');
        $tab = in_array($rawTab, ['letters', 'templates', 'signatures'], true) ? $rawTab : 'letters';

        $letters = $this->fetchAll("
            SELECT l.*, e.full_name, e.employee_id AS emp_code, COALESCE(d.name,'') AS dept_name
            FROM letters l
            LEFT JOIN employees e ON e.id = l.employee_id
            LEFT JOIN departments d ON d.id = l.department_id
            ORDER BY l.id DESC LIMIT 100
        ");
        $templates  = $this->fetchAll("SELECT * FROM letter_templates ORDER BY id DESC");
        $signatures = $this->fetchAll("SELECT * FROM hr_signatures ORDER BY id DESC");
        $employees  = $this->fetchAll("SELECT id, full_name, employee_id, department_id, designation_id, gross_salary FROM employees WHERE deleted_at IS NULL ORDER BY full_name ASC");

        $this->renderV2('support/letters', [
            'page_title' => 'HRM V2 - Official Letters, Templates & Digital HR Signatures',
            'tab'        => $tab,
            'letters'    => $letters,
            'templates'  => $templates,
            'signatures' => $signatures,
            'employees'  => $employees,
        ]);
    }

    public function saveLetter(): void
    {
        $this->requirePerm('HRM V2: Letters & Signatures');
        $empId = (int) ($_POST['employee_id'] ?? 0);
        $lType = trim($_POST['letter_type'] ?? 'Employment Certificate');
        $subj  = trim($_POST['subject'] ?? '');
        $body  = trim($_POST['body'] ?? '');
        $sigN  = trim($_POST['signatory_name'] ?? 'Head of Human Resources');
        $sigT  = trim($_POST['signatory_title'] ?? 'Human Resources Department');
        $ref   = 'TPHL/HR/' . date('Y') . '/' . str_pad((string) rand(1000, 9999), 4, '0', STR_PAD_LEFT);

        $emp = $this->fetchOne("SELECT department_id, designation_id, gross_salary, joining_date FROM employees WHERE id = ? LIMIT 1", 'i', [$empId]);
        if (!$emp || $subj === '') {
            $this->flash('error', 'Employee and letter subject are required.');
            $this->redirect('hrm-v2/letters?tab=letters');
        }
        $gross = \hrmV2CanViewSalary() ? (float) ($emp['gross_salary'] ?? 0) : 0;

        $this->execute(
            "INSERT INTO letters (employee_id, department_id, designation_id, letter_type, subject, body, gross_salary, letter_date, ref_number, joining_date, signatory_name, signatory_title, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,CURDATE(),?,?,?,?,'Issued',NOW(),NOW())",
            'iiisssdssss',
            [$empId, $emp['department_id'], $emp['designation_id'], $lType, $subj, $body, $gross, $ref, $emp['joining_date'], $sigN, $sigT]
        );
        $this->flash('success', 'Official letter issued (' . $ref . ').');
        $this->redirect('hrm-v2/letters?tab=letters');
    }

    public function saveTemplate(): void
    {
        $this->requirePerm('HRM V2: Letters & Signatures');
        $name = trim($_POST['name'] ?? '');
        $type = trim($_POST['type'] ?? 'General');
        $subj = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');
        if ($name === '' || $body === '') {
            $this->flash('error', 'Template name and body are required.');
            $this->redirect('hrm-v2/letters?tab=templates');
        }
        $this->execute("INSERT INTO letter_templates (name, type, subject, body, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())", 'ssss', [$name, $type, $subj, $body]);
        $this->flash('success', 'Letter template saved.');
        $this->redirect('hrm-v2/letters?tab=templates');
    }

    public function saveSignature(): void
    {
        $this->requirePerm('HRM V2: Letters & Signatures');
        $name  = trim($_POST['signatory_name'] ?? '');
        $title = trim($_POST['signatory_title'] ?? '');
        $def   = !empty($_POST['is_default']) ? 1 : 0;
        if ($name === '') {
            $this->flash('error', 'Signatory name is required.');
            $this->redirect('hrm-v2/letters?tab=signatures');
        }
        if ($def === 1) {
            $this->execute("UPDATE hr_signatures SET is_default = 0");
        }
        $this->execute("INSERT INTO hr_signatures (signatory_name, signatory_title, is_default, status, created_at, updated_at) VALUES (?,?,?,'Active',NOW(),NOW())", 'ssi', [$name, $title, $def]);
        $this->flash('success', 'Digital HR signatory profile saved.');
        $this->redirect('hrm-v2/letters?tab=signatures');
    }

    public function printLetter($id): void
    {
        $this->requirePerm('HRM V2: Letters & Signatures');
        $letter = $this->fetchOne("SELECT l.*, e.full_name, e.employee_id AS emp_code, COALESCE(d.name,'') AS dept_name, COALESCE(dg.name,'') AS desig_name FROM letters l LEFT JOIN employees e ON e.id=l.employee_id LEFT JOIN departments d ON d.id=l.department_id LEFT JOIN designations dg ON dg.id=l.designation_id WHERE l.id = ? LIMIT 1", 'i', [(int) $id]);
        if (!$letter) { $this->redirect('hrm-v2/letters'); }
        $this->renderV2('support/letter_print', ['page_title' => 'Official Letter ' . $letter['ref_number'], 'letter' => $letter]);
    }

    private const HELPDESK_CATEGORIES = [
        'Payroll & Salary',
        'Leave & Attendance',
        'Official Letter & NOC',
        'IT & Assets',
        'Policy & Benefits',
        'General HR',
        'Personal / Confidential',
        'Others',
    ];

    private const HELPDESK_STATUSES = [
        'Submitted',
        'Assigned',
        'In Progress',
        'Awaiting Employee',
        'Resolved',
        'Closed',
    ];

    private const HELPDESK_PRIORITIES = ['Low', 'Normal', 'High', 'Urgent'];

    private function uploadHelpdeskAttachment(string $fieldName): ?string
    {
        if (empty($_FILES[$fieldName]['name']) || ($_FILES[$fieldName]['error'] ?? 1) !== UPLOAD_ERR_OK) {
            return null;
        }
        $size = (int) ($_FILES[$fieldName]['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo((string) $_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'], true)) {
            return null;
        }
        $dir = __DIR__ . '/../../../public/uploads/hrm_v2_helpdesk';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $fileName = 'hd_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (@move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dir . '/' . $fileName)) {
            return 'public/uploads/hrm_v2_helpdesk/' . $fileName;
        }
        return null;
    }

    public function helpdesk(): void
    {
        $this->requirePerm(['HRM V2: Help Desk Admin', 'HRM V2: Help Desk Employee']);
        $isAdmin    = \hrmV2Can('HRM V2: Help Desk Admin');
        $empId      = (int) $this->currentUser['employee_id'];
        $uid        = (int) $this->currentUser['user_id'];
        $selectedId = (int) ($_GET['ticket_id'] ?? 0);

        $fStatus   = trim((string) ($_GET['status'] ?? 'all'));
        $fCategory = trim((string) ($_GET['category'] ?? 'all'));
        $fPriority = trim((string) ($_GET['priority'] ?? 'all'));

        $where  = [];
        $types  = '';
        $params = [];

        if (!$isAdmin) {
            // Non-admin sees: own tickets OR tickets explicitly assigned to them (safe when empId=0)
            $where[]  = '(t.user_id = ? OR (? > 0 AND t.employee_id = ?) OR t.assigned_to = ?)';
            $types   .= 'iiii';
            $params[] = $uid;
            $params[] = $empId;
            $params[] = $empId;
            $params[] = $uid;
        }
        if ($fStatus !== '' && $fStatus !== 'all') {
            $where[]  = 't.status = ?';
            $types   .= 's';
            $params[] = $fStatus;
        }
        if ($fCategory !== '' && $fCategory !== 'all') {
            $where[]  = 't.category = ?';
            $types   .= 's';
            $params[] = $fCategory;
        }
        if ($fPriority !== '' && $fPriority !== 'all') {
            $where[]  = 't.priority = ?';
            $types   .= 's';
            $params[] = $fPriority;
        }

        $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

        $tickets = $this->fetchAll("
            SELECT t.*,
                   COALESCE(e.full_name, u.full_name, 'Employee') AS full_name,
                   COALESCE(e.employee_id, '') AS emp_code,
                   COALESCE(d.name, 'General') AS dept_name,
                   f.rating AS feedback_rating,
                   f.satisfaction_level AS feedback_satisfaction,
                   f.comment AS feedback_comment,
                   f.created_at AS feedback_submitted_at
            FROM hrm_helpdesk_tickets t
            LEFT JOIN employees e ON e.id = t.employee_id
            LEFT JOIN users u ON u.id = t.user_id
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN hrm_helpdesk_feedbacks f ON f.ticket_id = t.id
            {$whereSql}
            ORDER BY COALESCE(t.last_reply_at, t.created_at) DESC, t.id DESC
            LIMIT 150
        ", $types, $params);

        // Scope-matched 5 KPI Analytics (matches TPHL-ERP-V2 HrmHelpdeskRepository::getAnalytics)
        if ($isAdmin) {
            $kpiRow = $this->fetchOne("
                SELECT COUNT(*) AS total_tickets,
                       SUM(CASE WHEN status IN ('Submitted','Open','Assigned','In Progress','Awaiting Employee') THEN 1 ELSE 0 END) AS open_tickets,
                       SUM(CASE WHEN status IN ('Resolved','Closed') THEN 1 ELSE 0 END) AS resolved_closed_tickets
                FROM hrm_helpdesk_tickets
            ");
            $fbRow = $this->fetchOne("
                SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt,
                       SUM(CASE WHEN LOWER(COALESCE(satisfaction_level,'satisfied')) = 'satisfied' THEN 1 ELSE 0 END) AS sat_cnt
                FROM hrm_helpdesk_feedbacks
            ");
        } else {
            $kpiRow = $this->fetchOne("
                SELECT COUNT(*) AS total_tickets,
                       SUM(CASE WHEN status IN ('Submitted','Open','Assigned','In Progress','Awaiting Employee') THEN 1 ELSE 0 END) AS open_tickets,
                       SUM(CASE WHEN status IN ('Resolved','Closed') THEN 1 ELSE 0 END) AS resolved_closed_tickets
                FROM hrm_helpdesk_tickets
                WHERE user_id = ? OR (? > 0 AND employee_id = ?) OR assigned_to = ?
            ", 'iiii', [$uid, $empId, $empId, $uid]);
            $fbRow = $this->fetchOne("
                SELECT AVG(f.rating) AS avg_r, COUNT(*) AS cnt,
                       SUM(CASE WHEN LOWER(COALESCE(f.satisfaction_level,'satisfied')) = 'satisfied' THEN 1 ELSE 0 END) AS sat_cnt
                FROM hrm_helpdesk_feedbacks f
                INNER JOIN hrm_helpdesk_tickets t ON t.id = f.ticket_id
                WHERE t.user_id = ? OR (? > 0 AND t.employee_id = ?) OR t.assigned_to = ?
            ", 'iiii', [$uid, $empId, $empId, $uid]);
        }

        $ratingCnt = (int) ($fbRow['cnt'] ?? 0);
        $analytics = [
            'total_tickets'           => (int) ($kpiRow['total_tickets'] ?? 0),
            'open_tickets'            => (int) ($kpiRow['open_tickets'] ?? 0),
            'resolved_closed_tickets' => (int) ($kpiRow['resolved_closed_tickets'] ?? 0),
            'avg_rating'              => round((float) ($fbRow['avg_r'] ?? 0), 1),
            'rating_count'            => $ratingCnt,
            'satisfaction_rate'       => $ratingCnt > 0 ? round(((int) ($fbRow['sat_cnt'] ?? 0) / $ratingCnt) * 100) : 0,
        ];

        if ($selectedId <= 0 && !empty($tickets)) {
            $selectedId = (int) $tickets[0]['id'];
        }
        $selectedTicket = null;
        foreach ($tickets as $t) {
            if ((int) $t['id'] === $selectedId) {
                $selectedTicket = $t;
                break;
            }
        }
        $messages = $selectedTicket
            ? $this->fetchAll("SELECT * FROM hrm_helpdesk_messages WHERE ticket_id = ? ORDER BY id ASC", 'i', [$selectedId])
            : [];

        $hrAgents = $isAdmin
            ? $this->fetchAll("SELECT id, full_name, user_name FROM users ORDER BY full_name ASC LIMIT 200")
            : [];

        $this->renderV2('support/helpdesk', [
            'page_title'     => 'HRM V2 - HR Help Desk & 5-Star Feedback',
            'isAdmin'        => $isAdmin,
            'myUserId'       => $uid,
            'myEmpId'        => $empId,
            'tickets'        => $tickets,
            'selectedTicket' => $selectedTicket,
            'messages'       => $messages,
            'analytics'      => $analytics,
            'categories'     => self::HELPDESK_CATEGORIES,
            'statuses'       => self::HELPDESK_STATUSES,
            'priorities'     => self::HELPDESK_PRIORITIES,
            'hrAgents'       => $hrAgents,
            'filters'        => ['status' => $fStatus, 'category' => $fCategory, 'priority' => $fPriority],
            'avgRating'      => $analytics['avg_rating'],
            'ratingCount'    => $analytics['rating_count'],
        ]);
    }

    public function createTicket(): void
    {
        $this->requirePerm(['HRM V2: Help Desk Employee', 'HRM V2: Help Desk Admin']);
        $empId = (int) $this->currentUser['employee_id'];
        $uid   = (int) $this->currentUser['user_id'];
        $uName = (string) ($this->currentUser['full_name'] ?? 'Employee');
        $rName = (string) ($this->currentUser['role_name'] ?? 'Employee');

        $cat  = trim((string) ($_POST['category'] ?? 'General HR'));
        $prio = trim((string) ($_POST['priority'] ?? 'Normal'));
        if (!in_array($prio, self::HELPDESK_PRIORITIES, true)) {
            $prio = 'Normal';
        }
        $subj = trim((string) ($_POST['subject'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));

        if ($subj === '' || $desc === '') {
            $this->flash('error', 'Ticket subject and description are required.');
            $this->redirect('hrm-v2/helpdesk');
        }

        $attPath = $this->uploadHelpdeskAttachment('attachment');
        $seqRow  = $this->fetchOne("SELECT COALESCE(MAX(id), 0) + 1 AS nxt FROM hrm_helpdesk_tickets");
        $tNo     = sprintf('HD-%s-%04d', date('Y'), (int) ($seqRow['nxt'] ?? 1));

        $this->execute(
            "INSERT INTO hrm_helpdesk_tickets (ticket_no, employee_id, user_id, category, priority, subject, description, attachment_path, status, last_reply_at) VALUES (?,?,?,?,?,?,?,?,'Submitted',NOW())",
            'siisssss',
            [$tNo, $empId, $uid, $cat, $prio, $subj, $desc, $attPath]
        );
        $tid = (int) $this->db->insert_id;

        if ($tid > 0) {
            $this->execute(
                "INSERT INTO hrm_helpdesk_messages (ticket_id, sender_user_id, sender_name_snapshot, sender_role_snapshot, is_hr_reply, message, attachment_path) VALUES (?,?,?,?,0,?,?)",
                'iissss',
                [$tid, $uid, $uName, $rName, $desc, $attPath]
            );
        }

        $this->flash('success', "Help Desk ticket {$tNo} submitted successfully.");
        $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
    }

    public function replyTicket(): void
    {
        $this->requirePerm(['HRM V2: Help Desk Employee', 'HRM V2: Help Desk Admin']);
        $tid       = (int) ($_POST['ticket_id'] ?? 0);
        $msg       = trim((string) ($_POST['message'] ?? ''));
        $newStatus = trim((string) ($_POST['status'] ?? ''));
        $isAdmin   = \hrmV2Can('HRM V2: Help Desk Admin');
        $uid       = (int) $this->currentUser['user_id'];
        $empId     = (int) $this->currentUser['employee_id'];
        $uName     = (string) ($this->currentUser['full_name'] ?? 'User');
        $rName     = (string) ($this->currentUser['role_name'] ?? 'User');

        $ticket = $this->fetchOne("SELECT * FROM hrm_helpdesk_tickets WHERE id = ? LIMIT 1", 'i', [$tid]);
        if (!$ticket) {
            $this->flash('error', 'Ticket not found.');
            $this->redirect('hrm-v2/helpdesk');
        }

        $isOwner    = ((int) $ticket['user_id'] === $uid) || ($empId > 0 && (int) $ticket['employee_id'] === $empId);
        $isAssigned = $uid > 0 && (int) ($ticket['assigned_to'] ?? 0) === $uid;
        $isSupport  = $isAdmin || $isAssigned;

        if (!$isSupport && !$isOwner) {
            $this->flash('error', 'Access denied: you can only reply to your own or assigned tickets.');
            $this->redirect('hrm-v2/helpdesk');
        }

        // Closed ticket lock for non-support employees (matches TPHL-ERP-V2)
        if ($ticket['status'] === 'Closed' && !$isSupport) {
            $this->flash('error', 'This ticket is Closed. Please submit a new Help Desk ticket if you need further assistance.');
            $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
        }

        $attPath = $this->uploadHelpdeskAttachment('attachment');
        if ($msg === '' && $attPath === null && $newStatus === '') {
            $this->flash('error', 'Please enter a reply message or attach a file.');
            $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
        }

        if ($msg !== '' || $attPath !== null) {
            $isHrReply = ($isSupport && !$isOwner) ? 1 : 0;
            $bodyText  = $msg !== '' ? $msg : '[Attachment Uploaded]';
            $this->execute(
                "INSERT INTO hrm_helpdesk_messages (ticket_id, sender_user_id, sender_name_snapshot, sender_role_snapshot, is_hr_reply, message, attachment_path) VALUES (?,?,?,?,?,?,?)",
                'iississ',
                [$tid, $uid, $uName, $rName, $isHrReply, $bodyText, $attPath]
            );
        }

        // Auto-transition lifecycle (matches TPHL-ERP-V2 HrmHelpdeskService::replyTicket)
        if ($isSupport) {
            $targetStatus = in_array($newStatus, self::HELPDESK_STATUSES, true)
                ? $newStatus
                : (in_array($ticket['status'], ['Submitted', 'Open', 'Assigned'], true) ? 'In Progress' : $ticket['status']);

            $assignedTo   = !empty($ticket['assigned_to']) ? (int) $ticket['assigned_to'] : $uid;
            $assignedName = !empty($ticket['assigned_name_snapshot']) ? $ticket['assigned_name_snapshot'] : $uName;

            if ($targetStatus === 'Resolved') {
                $this->execute(
                    "UPDATE hrm_helpdesk_tickets SET status=?, assigned_to=?, assigned_name_snapshot=?, resolved_by=?, resolved_name_snapshot=?, resolved_at=NOW(), last_reply_at=NOW() WHERE id=?",
                    'sisisi',
                    [$targetStatus, $assignedTo, $assignedName, $uid, $uName, $tid]
                );
            } elseif ($targetStatus === 'Closed') {
                $this->execute(
                    "UPDATE hrm_helpdesk_tickets SET status=?, assigned_to=?, assigned_name_snapshot=?, resolved_by=COALESCE(resolved_by, ?), resolved_name_snapshot=COALESCE(resolved_name_snapshot, ?), resolved_at=COALESCE(resolved_at, NOW()), closed_at=NOW(), last_reply_at=NOW() WHERE id=?",
                    'sisisi',
                    [$targetStatus, $assignedTo, $assignedName, $uid, $uName, $tid]
                );
            } else {
                $this->execute(
                    "UPDATE hrm_helpdesk_tickets SET status=?, assigned_to=?, assigned_name_snapshot=?, last_reply_at=NOW() WHERE id=?",
                    'sisi',
                    [$targetStatus, $assignedTo, $assignedName, $tid]
                );
            }
        } else {
            // Employee reply when Awaiting Employee -> automatically returns to In Progress
            $nextEmpStatus = ($ticket['status'] === 'Awaiting Employee') ? 'In Progress' : $ticket['status'];
            $this->execute(
                "UPDATE hrm_helpdesk_tickets SET status=?, last_reply_at=NOW() WHERE id=?",
                'si',
                [$nextEmpStatus, $tid]
            );
        }

        $this->flash('success', 'Reply posted and ticket updated.');
        $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
    }

    public function updateTicketStatus(): void
    {
        $this->requirePerm(['HRM V2: Help Desk Admin', 'HRM V2: Help Desk Employee']);
        $tid        = (int) ($_POST['ticket_id'] ?? 0);
        $nextStatus = trim((string) ($_POST['status'] ?? ''));
        $assignUid  = (int) ($_POST['assigned_to'] ?? 0);
        $remarks    = trim((string) ($_POST['remarks'] ?? ''));

        $isAdmin = \hrmV2Can('HRM V2: Help Desk Admin');
        $uid     = (int) $this->currentUser['user_id'];
        $uName   = (string) ($this->currentUser['full_name'] ?? 'HR');
        $rName   = (string) ($this->currentUser['role_name'] ?? 'HR');

        $ticket = $this->fetchOne("SELECT * FROM hrm_helpdesk_tickets WHERE id = ? LIMIT 1", 'i', [$tid]);
        if (!$ticket) {
            $this->flash('error', 'Ticket not found.');
            $this->redirect('hrm-v2/helpdesk');
        }

        $isAssigned = $uid > 0 && (int) ($ticket['assigned_to'] ?? 0) === $uid;
        if (!$isAdmin && !$isAssigned) {
            $this->flash('error', 'Access denied: only HR Admin or the assigned agent can update stage/assignment.');
            $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
        }

        if (!in_array($nextStatus, self::HELPDESK_STATUSES, true)) {
            $nextStatus = $ticket['status'] ?: 'In Progress';
        }

        $assignedTo   = !empty($ticket['assigned_to']) ? (int) $ticket['assigned_to'] : null;
        $assignedName = $ticket['assigned_name_snapshot'] ?? null;

        if ($isAdmin && $assignUid > 0) {
            $agent = $this->fetchOne("SELECT id, full_name FROM users WHERE id = ? LIMIT 1", 'i', [$assignUid]);
            if ($agent) {
                $assignedTo   = (int) $agent['id'];
                $assignedName = (string) $agent['full_name'];
                if ($nextStatus === 'Submitted') {
                    $nextStatus = 'Assigned';
                }
            }
        }

        if ($nextStatus === 'Resolved') {
            $this->execute(
                "UPDATE hrm_helpdesk_tickets SET status=?, assigned_to=?, assigned_name_snapshot=?, resolved_by=?, resolved_name_snapshot=?, resolved_at=NOW(), last_reply_at=NOW() WHERE id=?",
                'sisisi',
                [$nextStatus, $assignedTo, $assignedName, $uid, $uName, $tid]
            );
        } elseif ($nextStatus === 'Closed') {
            $this->execute(
                "UPDATE hrm_helpdesk_tickets SET status=?, assigned_to=?, assigned_name_snapshot=?, resolved_by=COALESCE(resolved_by, ?), resolved_name_snapshot=COALESCE(resolved_name_snapshot, ?), resolved_at=COALESCE(resolved_at, NOW()), closed_at=NOW(), last_reply_at=NOW() WHERE id=?",
                'sisisi',
                [$nextStatus, $assignedTo, $assignedName, $uid, $uName, $tid]
            );
        } else {
            $this->execute(
                "UPDATE hrm_helpdesk_tickets SET status=?, assigned_to=?, assigned_name_snapshot=?, last_reply_at=NOW() WHERE id=?",
                'sisi',
                [$nextStatus, $assignedTo, $assignedName, $tid]
            );
        }

        // Audit trail message inside thread (matches TPHL-ERP-V2)
        $auditNote = "[Stage Updated to {$nextStatus}]";
        if ($assignedName) {
            $auditNote .= " Assigned Agent: {$assignedName}.";
        }
        if ($remarks !== '') {
            $auditNote .= ' Remarks: ' . $remarks;
        }
        $this->execute(
            "INSERT INTO hrm_helpdesk_messages (ticket_id, sender_user_id, sender_name_snapshot, sender_role_snapshot, is_hr_reply, message) VALUES (?,?,?,?,1,?)",
            'iiss' . 's',
            [$tid, $uid, $uName, $rName, $auditNote]
        );

        $this->flash('success', "Ticket updated to {$nextStatus}" . ($assignedName ? " (Assigned: {$assignedName})" : '') . '.');
        $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
    }

    public function submitFeedback(): void
    {
        $this->requirePerm(['HRM V2: Help Desk Employee', 'HRM V2: Help Desk Admin']);
        $tid    = (int) ($_POST['ticket_id'] ?? 0);
        $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $sat    = strtolower(trim((string) ($_POST['satisfaction_level'] ?? 'satisfied')));
        if (!in_array($sat, ['satisfied', 'neutral', 'dissatisfied'], true)) {
            $sat = $rating >= 4 ? 'satisfied' : ($rating === 3 ? 'neutral' : 'dissatisfied');
        }
        $comm  = trim((string) ($_POST['comment'] ?? ''));
        $empId = (int) $this->currentUser['employee_id'];
        $uid   = (int) $this->currentUser['user_id'];

        $ticket = $this->fetchOne(
            "SELECT * FROM hrm_helpdesk_tickets WHERE id = ? AND (user_id = ? OR (? > 0 AND employee_id = ?)) LIMIT 1",
            'iiii',
            [$tid, $uid, $empId, $empId]
        );
        if (!$ticket) {
            $this->flash('error', 'Access Denied: Only the employee who submitted this ticket can submit the 5-star rating.');
            $this->redirect('hrm-v2/helpdesk');
        }
        if (!in_array($ticket['status'], ['Resolved', 'Closed'], true)) {
            $this->flash('error', '5-Star feedback can only be submitted once HR marks the ticket as Resolved or Closed.');
            $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
        }
        $existingFb = $this->fetchOne("SELECT id FROM hrm_helpdesk_feedbacks WHERE ticket_id = ? LIMIT 1", 'i', [$tid]);
        if ($existingFb) {
            $this->flash('error', 'Feedback has already been submitted for this ticket.');
            $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
        }

        $this->execute(
            "INSERT INTO hrm_helpdesk_feedbacks (ticket_id, employee_id, rating, satisfaction_level, comment) VALUES (?,?,?,?,?)",
            'iiiss',
            [$tid, $empId, $rating, $sat, $comm]
        );

        // Auto-close Resolved ticket when employee submits 5-star feedback (matches TPHL-ERP-V2)
        if ($ticket['status'] === 'Resolved') {
            $this->execute("UPDATE hrm_helpdesk_tickets SET status='Closed', closed_at=NOW() WHERE id=?", 'i', [$tid]);
        }

        $this->flash('success', "Thank you! Your {$rating}-star HR feedback has been recorded and ticket marked Closed.");
        $this->redirect('hrm-v2/helpdesk?ticket_id=' . $tid);
    }

    public function approvalHub(): void
    {
        $this->requirePerm('HRM V2: HR Approval Hub');

        $pendingLeaves   = $this->fetchAll("SELECT l.id, l.start_date, l.end_date, l.requested_days, l.reason, l.approval_status, l.supervisor_name_snapshot, l.supervisor_approved_at, e.full_name, lt.name AS type_name FROM employee_leaves l INNER JOIN employees e ON e.id=l.employee_id LEFT JOIN leave_types lt ON lt.id=l.leave_type_id WHERE LOWER(COALESCE(l.approval_status,'pending'))='pending' AND l.cancelled_at IS NULL ORDER BY l.id DESC LIMIT 50");
        $pendingLates    = $this->fetchAll("SELECT la.id, la.attendance_date, la.reason_type, la.reason_description, la.approval_status, e.full_name FROM emp_late_approvals la INNER JOIN employees e ON e.id=la.employee_id WHERE LOWER(COALESCE(la.approval_status,'pending'))='pending' AND la.cancelled_at IS NULL ORDER BY la.id DESC LIMIT 50");
        $pendingManual   = $this->fetchAll("SELECT m.id, m.attendance_date, m.requested_in_time, m.requested_out_time, m.reason, m.final_status, e.full_name FROM hrm_manual_attendance_requests m INNER JOIN employees e ON e.id=m.employee_id WHERE m.final_status='Pending' ORDER BY m.id DESC LIMIT 50");
        $pendingAdv      = $this->fetchAll("SELECT a.id, a.request_date, a.amount, a.reason, a.status, e.full_name FROM advance_salaries a INNER JOIN employees e ON e.id=a.employee_id WHERE LOWER(COALESCE(a.status,'pending'))='pending' ORDER BY a.id DESC LIMIT 50");
        $pendingApp      = $this->fetchAll("SELECT ip.id, ip.review_cycle, ip.action_type, ip.increment_amount, ip.final_status, e.full_name FROM hrm_increment_promotions ip INNER JOIN employees e ON e.id=ip.employee_id WHERE ip.final_status='Pending' ORDER BY ip.id DESC LIMIT 50");
        $pendingReq      = $this->fetchAll("SELECT r.id, r.job_title, r.no_of_vacancies, r.status, COALESCE(d.name,'') AS dept_name FROM manpower_requisitions r LEFT JOIN departments d ON d.id=r.department_id WHERE LOWER(COALESCE(r.status,'pending'))='pending' ORDER BY r.id DESC LIMIT 50");
        $pendingHelpdesk = $this->fetchAll("SELECT t.id, t.ticket_no, t.category, t.priority, t.subject, t.status, COALESCE(e.full_name, u.full_name, 'Employee') AS full_name FROM hrm_helpdesk_tickets t LEFT JOIN employees e ON e.id=t.employee_id LEFT JOIN users u ON u.id=t.user_id WHERE t.status IN ('Submitted','Open','Assigned','In Progress') ORDER BY t.id DESC LIMIT 50");

        $this->renderV2('support/approvals', [
            'page_title'      => 'HRM V2 - Centralized HR Approval Hub',
            'pendingLeaves'   => $pendingLeaves,
            'pendingLates'    => $pendingLates,
            'pendingManual'   => $pendingManual,
            'pendingAdv'      => $pendingAdv,
            'pendingApp'      => $pendingApp,
            'pendingReq'      => $pendingReq,
            'pendingHelpdesk' => $pendingHelpdesk,
        ]);
    }
}
