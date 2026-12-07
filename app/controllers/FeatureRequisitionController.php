<?php

class FeatureRequisitionController extends Controller
{
    protected $db;
    protected FeatureRequisition $model;

    private const ALLOWED_UPLOAD_EXTS = [
        'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif',
        'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'ppt', 'pptx', 'zip'
    ];
    private const MAX_FILE_BYTES = 10485760; // 10 MB per file
    private const MAX_FILES_PER_REQ = 10;

    public function __construct($db)
    {
        $this->db = $db;
        $this->model = new FeatureRequisition($this->db);
    }

    // =========================================================================
    // Session / Security Helpers
    // =========================================================================

    private function requireAuth(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $uid = (int)($_SESSION['user']['id'] ?? 0);
        if ($uid <= 0) {
            header('Location: ' . ($GLOBALS['base_url'] ?? '') . '/admin-login');
            exit;
        }
        return $this->model->getUserContext($uid, $_SESSION['user'] ?? null);
    }

    private function getCsrfToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['fr_csrf_token'])) {
            $_SESSION['fr_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['fr_csrf_token'];
    }

    private function issueSubmitToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $tok = bin2hex(random_bytes(16));
        if (!isset($_SESSION['fr_submit_tokens']) || !is_array($_SESSION['fr_submit_tokens'])) {
            $_SESSION['fr_submit_tokens'] = [];
        }
        // Keep last 15 tokens bounded
        if (count($_SESSION['fr_submit_tokens']) > 15) {
            $_SESSION['fr_submit_tokens'] = array_slice($_SESSION['fr_submit_tokens'], -15, null, true);
        }
        $_SESSION['fr_submit_tokens'][$tok] = time();
        return $tok;
    }

    private function consumeSubmitToken(string $tok): bool
    {
        if ($tok === '' || empty($_SESSION['fr_submit_tokens'][$tok])) {
            return false;
        }
        unset($_SESSION['fr_submit_tokens'][$tok]);
        return true;
    }

    private function isAjaxRequest(): bool
    {
        return (
            (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
            || !empty($_POST['ajax'])
            || !empty($_GET['ajax'])
        );
    }

    private function requirePostAndCsrf(string $fallbackRedirect = '/feature-requisitions'): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->respondError('Invalid HTTP method.', $fallbackRedirect, 405);
        }
        $token = (string)($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = $this->getCsrfToken();
        if ($token === '' || !hash_equals($expected, $token)) {
            $this->respondError('Security token mismatch. Please refresh the page and try again.', $fallbackRedirect, 403);
        }
    }

    private function respondSuccess(string $message, string $redirectPath, array $extra = []): void
    {
        if ($this->isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode(array_merge(['status' => 'success', 'message' => $message], $extra));
            exit;
        }
        if (function_exists('setSuccess')) {
            setSuccess($message);
        } else {
            $_SESSION['flash_success'] = $message;
        }
        header('Location: ' . ($GLOBALS['base_url'] ?? '') . $redirectPath);
        exit;
    }

    private function respondError(string $message, string $redirectPath, int $httpCode = 400): void
    {
        if ($this->isAjaxRequest()) {
            http_response_code($httpCode);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $message]);
            exit;
        }
        if (function_exists('setError')) {
            setError($message);
        } else {
            $_SESSION['flash_error'] = $message;
        }
        header('Location: ' . ($GLOBALS['base_url'] ?? '') . $redirectPath);
        exit;
    }

    private function notify(array $recipientIds, int $actorId, string $actionType, string $message, int $reqId): void
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $recipientIds), fn($v) => $v > 0 && $v !== $actorId)));
        if (empty($clean)) {
            return;
        }
        try {
            if (!class_exists('Notification')) {
                require_once dirname(__DIR__) . '/models/Notification.php';
            }
            Notification::dispatch(
                $this->db,
                $clean,
                $actorId,
                $actionType,
                $message,
                null, // MUST remain null so Notification links to target_url instead of task_id
                '/feature-requisitions/' . $reqId,
                'feature_requisition',
                true
            );
        } catch (\Throwable $e) {
            error_log('[FeatureRequisition Notification] ' . $e->getMessage());
        }
    }

    // =========================================================================
    // Dashboard & CSV Export
    // =========================================================================

    public function index(): void
    {
        $ctx = $this->requireAuth();
        $allowedTabs = ['needs_action', 'my_requests', 'my_department', 'it_queue', 'all'];
        $requestedTab = trim((string)($_GET['tab'] ?? ''));

        $filters = [
            'q'             => trim((string)($_GET['q'] ?? '')),
            'status'        => trim((string)($_GET['status'] ?? '')),
            'priority'      => trim((string)($_GET['priority'] ?? '')),
            'target_module' => trim((string)($_GET['target_module'] ?? '')),
            'department_id' => (int)($_GET['department_id'] ?? 0),
            'date_from'     => trim((string)($_GET['date_from'] ?? '')),
            'date_to'       => trim((string)($_GET['date_to'] ?? '')),
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));

        // Default tab: Needs My Action if user has pending items, else All / My Requests
        $defaultTab = 'needs_action';
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : $defaultTab;

        $dash = $this->model->getDashboardData($ctx, $activeTab, $filters, $page, 20, false);

        // If no tab explicitly requested and needs_action is empty, show 'all' cleanly
        if ($requestedTab === '' && $dash['tab_counts']['needs_action'] === 0 && $dash['tab_counts']['all'] > 0) {
            $activeTab = 'all';
            $dash = $this->model->getDashboardData($ctx, $activeTab, $filters, $page, 20, false);
        }

        $departments = $this->model->getAllDepartments();
        $isPartial   = !empty($_GET['partial']);

        $this->view('feature-requisitions/index', [
            'current_route'  => 'feature-requisitions',
            'page_title'     => 'Feature Requisitions',
            'ctx'            => $ctx,
            'activeTab'      => $activeTab,
            'filters'        => $filters,
            'dash'           => $dash,
            'departments'    => $departments,
            'csrfToken'      => $this->getCsrfToken(),
            'itDeptIds'      => $this->model->getItDepartmentIds(),
            'isPartial'      => $isPartial,
            'liveBadgeCount' => (int)($dash['tab_counts']['needs_action'] ?? 0),
        ], !$isPartial);
    }

    public function exportCsv(): void
    {
        $ctx = $this->requireAuth();
        $allowedTabs = ['needs_action', 'my_requests', 'my_department', 'it_queue', 'all'];
        $activeTab = in_array($_GET['tab'] ?? '', $allowedTabs, true) ? (string)$_GET['tab'] : 'all';
        $filters = [
            'q'             => trim((string)($_GET['q'] ?? '')),
            'status'        => trim((string)($_GET['status'] ?? '')),
            'priority'      => trim((string)($_GET['priority'] ?? '')),
            'target_module' => trim((string)($_GET['target_module'] ?? '')),
            'department_id' => (int)($_GET['department_id'] ?? 0),
            'date_from'     => trim((string)($_GET['date_from'] ?? '')),
            'date_to'       => trim((string)($_GET['date_to'] ?? '')),
        ];

        $dash = $this->model->getDashboardData($ctx, $activeTab, $filters, 1, 2000, true);
        $filename = 'feature_requisitions_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Excel
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'Code', 'Title', 'Target Module', 'Type', 'Priority', 'Status',
            'Requester', 'Department', 'Desired Date', 'IT Complexity', 'IT Target Date',
            'IT Assignees', 'Linked Task V2', 'Task Progress %', 'UAT Signed Off At', 'Created At'
        ]);

        foreach ($dash['items'] as $row) {
            fputcsv($out, [
                $row['req_code'],
                $row['title'],
                $row['target_module'],
                FeatureRequisition::REQUEST_TYPES[$row['request_type']] ?? $row['request_type'],
                ucfirst((string)$row['priority']),
                $this->model->statusLabel((string)$row['status']),
                $row['requester_name'] ?? '',
                $row['department_name'] ?? '',
                $row['desired_date'] ?? '',
                !empty($row['it_complexity']) ? (FeatureRequisition::COMPLEXITY_SHORT[$row['it_complexity']] ?? $row['it_complexity']) : '',
                $row['it_target_date'] ?? '',
                $row['it_assignees_names'] ?? '',
                !empty($row['linked_task_id']) ? ('T-' . $row['linked_task_id']) : '',
                !empty($row['linked_task_id']) ? ((int)($row['task_v2_progress'] ?? 0) . '%') : '',
                $row['uat_signed_off_at'] ?? '',
                $row['created_at'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    // =========================================================================
    // Create & Store (Intake Form)
    // =========================================================================

    public function create(): void
    {
        $ctx = $this->requireAuth();

        $this->view('feature-requisitions/create', [
            'current_route' => 'feature-requisitions',
            'page_title'    => 'New Feature Requisition',
            'ctx'           => $ctx,
            'departments'   => $this->model->getAllDepartments(),
            'activeUsers'   => $this->model->getAllActiveUsers(),
            'csrfToken'     => $this->getCsrfToken(),
            'submitToken'   => $this->issueSubmitToken(),
        ]);
    }

    public function store(): void
    {
        $ctx = $this->requireAuth();
        $this->requirePostAndCsrf('/feature-requisitions/create');

        // Double-submit guard
        $submitTok = (string)($_POST['_submit_token'] ?? '');
        if (!$this->consumeSubmitToken($submitTok)) {
            $this->respondError('Duplicate or expired submission detected. Please review your existing requests before retrying.', '/feature-requisitions');
        }

        $title            = trim((string)($_POST['title'] ?? ''));
        $targetModule     = trim((string)($_POST['target_module'] ?? ''));
        $painPoint        = trim((string)($_POST['current_pain_point'] ?? ''));
        $proposedSolution = trim((string)($_POST['proposed_solution'] ?? ''));
        $expectedBenefit  = trim((string)($_POST['expected_benefit'] ?? ''));

        if ($title === '' || $targetModule === '' || $painPoint === '' || $proposedSolution === '') {
            $this->respondError('Please fill in all required metadata and business case fields.', '/feature-requisitions/create');
        }

        // Optional initial stakeholders
        $stakeholders = [];
        $shUsers  = (array)($_POST['stakeholder_user_ids'] ?? []);
        $shRoles  = (array)($_POST['stakeholder_roles'] ?? []);
        $shStages = (array)($_POST['stakeholder_stages'] ?? []);
        foreach ($shUsers as $idx => $sUid) {
            $sUidInt = (int)$sUid;
            if ($sUidInt > 0) {
                $stakeholders[] = [
                    'user_id'   => $sUidInt,
                    'role_type' => ($shRoles[$idx] ?? '') === 'reviewer' ? 'reviewer' : 'approver',
                    'stage'     => ($shStages[$idx] ?? '') === 'cross_dept' ? 'cross_dept' : 'management',
                ];
            }
        }

        $submitNow = (($_POST['submit_action'] ?? 'submit') !== 'draft');

        $result = $this->model->create([
            'title'                => $title,
            'target_module'        => $targetModule,
            'request_type'         => $_POST['request_type'] ?? 'new_feature',
            'priority'             => $_POST['priority'] ?? 'medium',
            'current_pain_point'   => $painPoint,
            'proposed_solution'    => $proposedSolution,
            'expected_benefit'     => $expectedBenefit,
            'affected_departments' => $_POST['affected_departments'] ?? [],
            'desired_date'         => $_POST['desired_date'] ?? null,
        ], $stakeholders, $ctx, $submitNow);

        if (!$result['ok']) {
            $this->respondError($result['message'] ?? 'Failed to save requisition.', '/feature-requisitions/create');
        }

        $reqId = (int)$result['id'];
        $reqCode = (string)$result['req_code'];

        // Handle multi-file supporting attachments
        if (!empty($_FILES['attachments']['name'][0])) {
            $this->processFileUploads($reqId, $reqCode, 'attachments', (int)$ctx['user_id'], 'submission');
        }

        if ($submitNow) {
            $actorName = $ctx['full_name'];
            if (!empty($result['notify_approvers'])) {
                $actType = ($result['status'] === 'pending_it_review') ? 'fr_approved_for_it' : 'fr_submitted';
                $msg = ($result['status'] === 'pending_it_review')
                    ? "{$actorName} submitted {$reqCode} ({$title}) — ready for IT Review & Assignment."
                    : "{$actorName} submitted Feature Requisition {$reqCode} ({$title}) awaiting your approval.";
                $this->notify($result['notify_approvers'], (int)$ctx['user_id'], $actType, $msg, $reqId);
            }
            if (!empty($result['notify_reviewers'])) {
                $this->notify(
                    $result['notify_reviewers'],
                    (int)$ctx['user_id'],
                    'fr_reviewer_added',
                    "{$actorName} added you as a Reviewer on {$reqCode}: {$title}.",
                    $reqId
                );
            }
            $this->respondSuccess("Feature Requisition {$reqCode} submitted successfully!", '/feature-requisitions/' . $reqId);
        }

        $this->respondSuccess("Feature Requisition {$reqCode} saved as Draft.", '/feature-requisitions/' . $reqId);
    }

    // =========================================================================
    // Detail View
    // =========================================================================

    public function show($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $req = $this->model->findById($reqId);
        if (!$req) {
            $this->respondError('Feature Requisition not found.', '/feature-requisitions', 404);
        }

        $reviewers   = $this->model->getReviewers($reqId);
        $assignments = $this->model->getAssignments($reqId);
        if (!$this->model->canView($req, $ctx, $reviewers, $assignments)) {
            $this->respondError('You do not have permission to view this requisition.', '/feature-requisitions', 403);
        }

        $attachments = $this->model->getAttachments($reqId);
        $logs        = $this->model->getLogs($reqId);

        $permissions = [
            'can_edit_fields'        => $this->model->canEditFields($req, $ctx, $reviewers),
            'can_manage_stakeholders'=> $this->model->canManageStakeholders($req, $ctx),
            'actionable_approver'    => $this->model->getActionableApproverRow($req, $ctx, $reviewers),
            'actionable_reviewer'    => $this->model->getActionableReviewerRow($req, $ctx, $reviewers),
            'can_submit_draft'       => ($req['status'] === 'draft' && ((int)$req['requester_user_id'] === $ctx['user_id'] || $ctx['is_super_admin'])),
            'can_resubmit'           => ($req['status'] === 'changes_requested' && ((int)$req['requester_user_id'] === $ctx['user_id'] || $ctx['is_super_admin'])),
            'can_cancel'             => $this->model->canCancel($req, $ctx),
            'can_it_triage'          => ($ctx['can_it_triage'] && in_array($req['status'], ['pending_it_review', 'it_assigned', 'in_development'], true)),
            'can_create_task'        => (($ctx['can_it_triage'] || $this->model->isAssignedItTeamLead($ctx, $assignments))
                                        && in_array($req['status'], ['pending_it_review', 'it_assigned', 'in_development'], true)
                                        && (empty($req['linked_task_id']) || empty($req['task_v2_id']))),
            'is_it_team_lead'        => $this->model->isAssignedItTeamLead($ctx, $assignments),
            'is_it_assignee'         => $this->model->isAssignedItMember($ctx, $assignments),
            'can_move_in_dev'        => (($ctx['can_it_triage'] || $this->model->isAssignedItTeamLead($ctx, $assignments)) && $req['status'] === 'it_assigned'),
            'can_move_in_uat'        => (($ctx['can_it_triage'] || $this->model->isAssignedItTeamLead($ctx, $assignments)) && $req['status'] === 'in_development'),
            'can_put_on_hold'        => ($ctx['can_it_triage'] && in_array($req['status'], ['pending_it_review', 'it_assigned', 'in_development'], true)),
            'can_resume_hold'        => ($ctx['can_it_triage'] && $req['status'] === 'on_hold'),
            'can_it_reject'          => ($ctx['can_it_triage'] && in_array($req['status'], ['pending_it_review', 'it_assigned'], true)),
            'can_confirm_uat'        => $this->model->canConfirmUat($req, $ctx),
            'can_report_uat_gap'     => $this->model->canReportUatGap($req, $ctx),
            'can_close_deployed'     => $this->model->canCloseDeployed($req, $ctx),
        ];

        $affectedDeptMap = $this->model->resolveDepartmentNames($req['affected_departments'] ?? null);
        $allDepts = $this->model->getAllDepartments();
        $deptLookup = [];
        foreach ($allDepts as $d) {
            $deptLookup[(int)$d['id']] = $d['name'];
        }

        // Parse My Work checklist summary if linked task exists
        $taskChecklistSummary = null;
        if (!empty($req['task_v2_id']) && !empty($req['task_v2_checklist_data'])) {
            $cl = json_decode((string)$req['task_v2_checklist_data'], true);
            if (is_array($cl) && count($cl) > 0) {
                $done = 0;
                foreach ($cl as $c) {
                    if (!empty($c['completed'])) $done++;
                }
                $taskChecklistSummary = ['done' => $done, 'total' => count($cl)];
            }
        }

        $isPartial      = !empty($_GET['partial']);
        $liveBadgeCount = $this->model->getActionableBadgeCount($ctx['user_id'], $_SESSION['user'] ?? null);
        $allActiveUsers = $this->model->getAllActiveUsers();
        $mentionUsers   = [];
        foreach ($allActiveUsers as $au) {
            $mentionUsers[] = [
                'id'    => (int)$au['id'],
                'name'  => (string)$au['full_name'],
                'role'  => (string)($au['designation_name'] ?? ''),
                'photo' => $au['photo_url'] ?? null,
            ];
        }

        $this->view('feature-requisitions/show', [
            'current_route'        => 'feature-requisitions',
            'page_title'           => $req['req_code'] . ' — ' . $req['title'],
            'ctx'                  => $ctx,
            'req'                  => $req,
            'reviewers'            => $reviewers,
            'assignments'          => $assignments,
            'attachments'          => $attachments,
            'logs'                 => $logs,
            'permissions'          => $permissions,
            'affectedDeptMap'      => $affectedDeptMap,
            'departments'          => $allDepts,
            'deptLookup'           => $deptLookup,
            'activeUsers'          => ($permissions['can_manage_stakeholders'] ? $allActiveUsers : []),
            'mentionUsers'         => $mentionUsers,
            'itStaff'              => ($permissions['can_it_triage'] ? $this->model->getItStaffList() : []),
            'taskChecklistSummary' => $taskChecklistSummary,
            'csrfToken'            => $this->getCsrfToken(),
            'isPartial'            => $isPartial,
            'liveBadgeCount'       => $liveBadgeCount,
        ], !$isPartial);
    }

    // =========================================================================
    // Phase 2 Actions: Submit, Approve/Reject/Changes, Resubmit, Review, Edit, Stakeholders, Comment
    // =========================================================================

    public function submitDraft($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $res = $this->model->submitDraft($reqId, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $actorName = $ctx['full_name'];
        if (!empty($res['notify_approvers'])) {
            $actType = ($res['status'] === 'pending_it_review') ? 'fr_approved_for_it' : 'fr_submitted';
            $msg = ($res['status'] === 'pending_it_review')
                ? "{$actorName} submitted {$req['req_code']} ({$req['title']}) — ready for IT Review & Assignment."
                : "{$actorName} submitted {$req['req_code']} ({$req['title']}) awaiting your approval.";
            $this->notify($res['notify_approvers'], $ctx['user_id'], $actType, $msg, $reqId);
        }
        if (!empty($res['notify_reviewers'])) {
            $this->notify($res['notify_reviewers'], $ctx['user_id'], 'fr_reviewer_added', "{$actorName} requested your review on {$req['req_code']}: {$req['title']}.", $reqId);
        }

        $this->respondSuccess('Requisition submitted and routed to ' . $this->model->statusLabel($res['status']) . '.', '/feature-requisitions/' . $reqId);
    }

    public function approvalAction($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $decision = trim((string)($_POST['decision'] ?? ''));
        $note     = trim((string)($_POST['note'] ?? ''));

        $res = $this->model->processApprovalDecision($reqId, $decision, $note, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $actorName = $ctx['full_name'];
        $code = $req['req_code'];
        $title = $req['title'];

        if ($decision === 'rejected') {
            $this->notify($res['notify_users'], $ctx['user_id'], 'fr_rejected', "{$actorName} rejected {$code} ({$title}). Reason: {$note}", $reqId);
            $this->respondSuccess('Requisition rejected and logged.', '/feature-requisitions/' . $reqId);
        }
        if ($decision === 'changes_requested') {
            $this->notify($res['notify_users'], $ctx['user_id'], 'fr_changes_requested', "{$actorName} requested changes on {$code} ({$title}): {$note}", $reqId);
            $this->respondSuccess('Changes requested — returned to creator for revision.', '/feature-requisitions/' . $reqId);
        }

        // Approved
        if ($res['new_status'] === 'pending_it_review') {
            $this->notify($res['notify_users'], $ctx['user_id'], 'fr_approved_for_it', "{$code} ({$title}) passed all approvals and is ready for IT Review & Assignment.", $reqId);
            $this->notify([(int)$req['requester_user_id']], $ctx['user_id'], 'fr_approved', "Your feature requisition {$code} ({$title}) is approved and sent to IT & Development.", $reqId);
        } else {
            $this->notify($res['notify_users'], $ctx['user_id'], 'fr_approved', "{$actorName} approved {$code} ({$title}) — now awaiting your approval ({$this->model->statusLabel($res['new_status'])}).", $reqId);
            $this->notify([(int)$req['requester_user_id']], $ctx['user_id'], 'fr_approved', "{$actorName} approved {$code} ({$title}). Current stage: {$this->model->statusLabel($res['new_status'])}.", $reqId);
        }

        $this->respondSuccess('Approval recorded successfully.', '/feature-requisitions/' . $reqId);
    }

    public function resubmit($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $note = trim((string)($_POST['note'] ?? ''));
        $res = $this->model->resubmitAfterChanges($reqId, $note, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $this->notify(
            $res['notify_users'],
            $ctx['user_id'],
            'fr_submitted',
            "{$ctx['full_name']} revised and resubmitted {$req['req_code']} ({$req['title']}) for your review.",
            $reqId
        );
        $this->respondSuccess('Requisition resubmitted to ' . $this->model->statusLabel($res['new_status']) . '.', '/feature-requisitions/' . $reqId);
    }

    public function markReviewed($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $note = trim((string)($_POST['note'] ?? ''));
        $res = $this->model->markReviewed($reqId, $note, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $this->notify($res['notify_users'], $ctx['user_id'], 'fr_reviewed', "{$ctx['full_name']} marked {$req['req_code']} ({$req['title']}) as Reviewed.", $reqId);
        $this->respondSuccess('Marked as Reviewed.', '/feature-requisitions/' . $reqId);
    }

    public function editFields($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $res = $this->model->updateFieldsWithDiff($reqId, $_POST, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }
        if (empty($res['changed'])) {
            $this->respondSuccess('No field changes were made.', '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $changedLabels = array_map(fn($k) => FeatureRequisition::EDITABLE_FIELDS[$k] ?? $k, array_keys($res['diff']));
        $this->notify(
            $res['notify_users'],
            $ctx['user_id'],
            'fr_edited',
            "{$ctx['full_name']} updated {$req['req_code']} (" . implode(', ', $changedLabels) . ').',
            $reqId
        );
        $this->respondSuccess('Requisition updated and field diff logged.', '/feature-requisitions/' . $reqId);
    }

    public function addStakeholder($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $stage        = trim((string)($_POST['stage'] ?? 'management'));
        $roleType     = trim((string)($_POST['role_type'] ?? 'approver'));

        $res = $this->model->addStakeholder($reqId, $targetUserId, $stage, $roleType, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $roleLabel = ($res['role_type'] === 'approver') ? 'Approver' : 'Reviewer';
        $this->notify(
            [$res['notify_user_id']],
            $ctx['user_id'],
            'fr_reviewer_added',
            "{$ctx['full_name']} added you as {$roleLabel} on {$req['req_code']}: {$req['title']}.",
            $reqId
        );
        $this->respondSuccess("Stakeholder added as {$roleLabel}.", '/feature-requisitions/' . $reqId);
    }

    public function removeStakeholder($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $rowId = (int)($_POST['reviewer_row_id'] ?? 0);
        $res = $this->model->removeStakeholder($reqId, $rowId, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }
        $this->respondSuccess('Stakeholder removed.', '/feature-requisitions/' . $reqId);
    }

    public function addComment($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $req = $this->model->findById($reqId);
        if (!$req || !$this->model->canView($req, $ctx)) {
            $this->respondError('Unauthorized to comment on this requisition.', '/feature-requisitions', 403);
        }

        $comment = trim((string)($_POST['comment'] ?? ''));

        // Handle optional comment file attachment(s)
        $uploadedFiles = [];
        if (!empty($_FILES['comment_attachments']['name'][0])) {
            $uploadedFiles = $this->processFileUploadsDetailed($reqId, $req['req_code'], 'comment_attachments', $ctx['user_id'], 'comment');
        }

        // Resolve @mentioned users from explicit IDs + fallback text matching
        $rawMentionIds = $_POST['mentioned_user_ids'] ?? '';
        if (is_string($rawMentionIds)) {
            $decoded = json_decode($rawMentionIds, true);
            $rawMentionIds = is_array($decoded) ? $decoded : explode(',', $rawMentionIds);
        }
        $explicitIds = array_values(array_unique(array_filter(array_map('intval', (array)$rawMentionIds), fn($v) => $v > 0)));

        $mentions = [];
        if (!empty($explicitIds) || strpos($comment, '@') !== false) {
            foreach ($this->model->getAllActiveUsers() as $au) {
                $auId = (int)$au['id'];
                $auName = trim((string)$au['full_name']);
                if ($auName === '') continue;
                if (in_array($auId, $explicitIds, true) || ($comment !== '' && stripos($comment, '@' . $auName) !== false)) {
                    $mentions[$auId] = ['id' => $auId, 'name' => $auName];
                }
            }
        }

        $meta = [];
        if (!empty($mentions)) {
            $meta['mentions'] = array_values($mentions);
        }
        if (!empty($uploadedFiles)) {
            $meta['attachments'] = $uploadedFiles;
        }

        $res = $this->model->addComment($reqId, $comment, $ctx, $meta);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $snippet = $comment !== ''
            ? mb_substr($comment, 0, 120, 'UTF-8')
            : ('Attached ' . count($uploadedFiles) . ' file(s)');

        $mentionedIds = $res['mentioned_ids'] ?? [];
        if (!empty($mentionedIds)) {
            $this->notify($mentionedIds, $ctx['user_id'], 'fr_comment', "{$ctx['full_name']} mentioned you in a comment on {$req['req_code']}: {$snippet}", $reqId);
        }
        $otherRecipients = array_values(array_diff($res['notify_users'] ?? [], $mentionedIds));
        if (!empty($otherRecipients)) {
            $this->notify($otherRecipients, $ctx['user_id'], 'fr_comment', "{$ctx['full_name']} commented on {$req['req_code']}: {$snippet}", $reqId);
        }

        $this->respondSuccess('Comment posted.', '/feature-requisitions/' . $reqId);
    }

    // =========================================================================
    // Attachments: Upload & Authenticated RBAC-Protected Download
    // =========================================================================

    public function uploadAttachment($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $req = $this->model->findById($reqId);
        if (!$req || !$this->model->canView($req, $ctx)) {
            $this->respondError('Unauthorized.', '/feature-requisitions', 403);
        }
        if (in_array($req['status'], ['closed', 'rejected', 'cancelled'], true)) {
            $this->respondError('Cannot upload files to a closed/rejected/cancelled requisition.', '/feature-requisitions/' . $reqId);
        }

        $stageLabel = preg_replace('/[^a-zA-Z0-9_\- ]/', '', trim((string)($_POST['stage_label'] ?? $req['status']))) ?: 'general';
        $count = $this->processFileUploads($reqId, $req['req_code'], 'attachments', $ctx['user_id'], $stageLabel);
        if ($count <= 0) {
            $this->respondError('No valid files uploaded. Allowed: PDF, images, Office docs, CSV, TXT, ZIP (max 10 MB).', '/feature-requisitions/' . $reqId);
        }

        $this->model->addLog($reqId, $ctx['user_id'], 'attachment_uploaded', "Uploaded {$count} attachment(s).");
        $this->respondSuccess("{$count} attachment(s) uploaded successfully.", '/feature-requisitions/' . $reqId);
    }

    public function downloadAttachment($attachmentId): void
    {
        $ctx = $this->requireAuth();
        $att = $this->model->findAttachment((int)$attachmentId);
        if (!$att) {
            http_response_code(404);
            die('Attachment not found.');
        }

        $req = $this->model->findById((int)$att['requisition_id']);
        if (!$req || !$this->model->canView($req, $ctx)) {
            http_response_code(403);
            die('Access denied.');
        }

        $root = dirname(__DIR__, 2);
        $rel = ltrim(str_replace(['..', '\\'], ['', '/'], (string)$att['file_path']), '/');
        if (strpos($rel, 'public/uploads/feature_requisitions/') !== 0) {
            http_response_code(403);
            die('Invalid file path.');
        }
        $fullPath = $root . '/' . $rel;
        if (!is_file($fullPath) || !is_readable($fullPath)) {
            http_response_code(404);
            die('File missing on disk.');
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = $att['file_type'] ?: 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            $detected = finfo_file($fi, $fullPath);
            finfo_close($fi);
            if ($detected) {
                $mime = $detected;
            }
        }
        $inlineExts = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp'];
        $forceDownload = !empty($_GET['download']) || !in_array($ext, $inlineExts, true);
        $safeName = preg_replace('/[^a-zA-Z0-9._\-\s()]/', '_', (string)$att['file_name']);

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($fullPath));
        header('Content-Disposition: ' . ($forceDownload ? 'attachment' : 'inline') . '; filename="' . $safeName . '"');
        readfile($fullPath);
        exit;
    }

    private function processFileUploads(int $reqId, string $reqCode, string $inputName, int $uploadedBy, string $stageLabel): int
    {
        return count($this->processFileUploadsDetailed($reqId, $reqCode, $inputName, $uploadedBy, $stageLabel));
    }

    private function processFileUploadsDetailed(int $reqId, string $reqCode, string $inputName, int $uploadedBy, string $stageLabel): array
    {
        if (empty($_FILES[$inputName]) || empty($_FILES[$inputName]['name'])) {
            return [];
        }
        $files = $_FILES[$inputName];
        $isMulti = is_array($files['name']);
        $count = $isMulti ? min(count($files['name']), self::MAX_FILES_PER_REQ) : 1;

        $safeCode = preg_replace('/[^A-Za-z0-9_\-]/', '', $reqCode) ?: ('REQ_' . $reqId);
        $relDir = 'public/uploads/feature_requisitions/' . $safeCode . '/';
        $absDir = dirname(__DIR__, 2) . '/' . $relDir;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0755, true);
        }

        $saved = [];
        for ($i = 0; $i < $count; $i++) {
            $err  = $isMulti ? ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) : ($files['error'] ?? UPLOAD_ERR_NO_FILE);
            $name = $isMulti ? ($files['name'][$i] ?? '') : ($files['name'] ?? '');
            $tmp  = $isMulti ? ($files['tmp_name'][$i] ?? '') : ($files['tmp_name'] ?? '');
            $size = (int)($isMulti ? ($files['size'][$i] ?? 0) : ($files['size'] ?? 0));

            if ($err !== UPLOAD_ERR_OK || $name === '' || !is_uploaded_file($tmp)) {
                continue;
            }
            if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_UPLOAD_EXTS, true)) {
                continue;
            }

            $mime = 'application/octet-stream';
            if (function_exists('finfo_open')) {
                $fi = finfo_open(FILEINFO_MIME_TYPE);
                $m = finfo_file($fi, $tmp);
                finfo_close($fi);
                if ($m) $mime = $m;
            }
            // Reject disguised PHP/HTML/SVG executables
            if (preg_match('/(php|html|javascript|svg|x-msdownload|x-sh)/i', $mime)) {
                continue;
            }

            $diskName = date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
            $dest = $absDir . $diskName;
            if (@move_uploaded_file($tmp, $dest)) {
                $origBase = basename($name);
                $attId = $this->model->addAttachment(
                    $reqId,
                    $origBase,
                    $relDir . $diskName,
                    $mime,
                    $size,
                    $uploadedBy,
                    $stageLabel
                );
                if ($attId > 0) {
                    $saved[] = [
                        'id'        => $attId,
                        'file_name' => $origBase,
                        'file_type' => $mime,
                        'file_size' => $size,
                    ];
                }
            }
        }
        return $saved;
    }

    // =========================================================================
    // Phase 3 Actions: IT Triage, Team Assignment & One-Click Master Task V2 (My Work)
    // =========================================================================

    public function saveItTriage($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $assignmentsInput = [];
        $aUsers    = (array)($_POST['assign_user_ids'] ?? []);
        $aRoles    = (array)($_POST['assign_roles'] ?? []);
        $aStatuses = (array)($_POST['assign_statuses'] ?? []);
        $aNotes    = (array)($_POST['assign_notes'] ?? []);
        foreach ($aUsers as $i => $au) {
            $auInt = (int)$au;
            if ($auInt > 0) {
                $assignmentsInput[] = [
                    'assigned_user_id' => $auInt,
                    'assignment_role'  => $aRoles[$i] ?? 'developer',
                    'status'           => $aStatuses[$i] ?? 'assigned',
                    'note'             => $aNotes[$i] ?? '',
                ];
            }
        }

        $res = $this->model->saveItTriage($reqId, [
            'it_complexity'  => $_POST['it_complexity'] ?? null,
            'it_target_date' => $_POST['it_target_date'] ?? null,
            'it_remarks'     => $_POST['it_remarks'] ?? '',
        ], $assignmentsInput, $ctx);

        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }
        if (empty($res['changed'])) {
            $this->respondSuccess($res['message'] ?? 'No changes detected in IT Review & Assignment.', '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $autoTaskMsg = '';
        if (!empty($assignmentsInput) && (empty($req['linked_task_id']) || empty($req['task_v2_id']))) {
            $taskRes = $this->model->createLinkedMasterTask($reqId, $ctx);
            if (!empty($taskRes['ok'])) {
                $this->dispatchMyWorkTaskNotifications($taskRes, $ctx);
                $autoTaskMsg = " My Work Task T-{$taskRes['task_id']} auto-created!";
            }
        } elseif (!empty($req['task_v2_id'])) {
            $autoTaskMsg = " Linked My Work Task T-{$req['task_v2_id']} synced.";
        }

        if (!empty($res['notify_assignees'])) {
            $this->notify(
                $res['notify_assignees'],
                $ctx['user_id'],
                'fr_it_assigned',
                "{$ctx['full_name']} assigned you to Feature Requisition {$req['req_code']}: {$req['title']}.",
                $reqId
            );
        }
        if (!empty($res['notify_requester'])) {
            $this->notify(
                [$res['notify_requester']],
                $ctx['user_id'],
                'fr_it_assigned',
                "IT & Development reviewed your requisition {$req['req_code']} ({$req['title']}) — Complexity: " . (!empty($req['it_complexity']) ? (FeatureRequisition::COMPLEXITY_SHORT[$req['it_complexity']] ?? $req['it_complexity']) : 'TBD') . ($req['it_target_date'] ? ", Target: {$req['it_target_date']}" : '') . '.',
                $reqId
            );
        }

        $this->respondSuccess('IT Review & Assignment saved.' . $autoTaskMsg, '/feature-requisitions/' . $reqId);
    }

    public function updateAssignmentStatus($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $status = trim((string)($_POST['assignment_status'] ?? ''));

        $res = $this->model->updateAssignmentStatus($reqId, $assignmentId, $status, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }
        $this->respondSuccess('Assignment progress updated.', '/feature-requisitions/' . $reqId);
    }

    public function createLinkedTask($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $res = $this->model->createLinkedMasterTask($reqId, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $this->dispatchMyWorkTaskNotifications($res, $ctx);
        $this->respondSuccess("My Work Task T-{$res['task_id']} created and linked!", '/feature-requisitions/' . $reqId);
    }

    private function dispatchMyWorkTaskNotifications(array $taskRes, array $ctx): void
    {
        $taskId = (int)($taskRes['task_id'] ?? 0);
        if ($taskId <= 0) {
            return;
        }
        $taskTitle = (string)($taskRes['task_title'] ?? '');
        $actorId = (int)$ctx['user_id'];
        $actorName = (string)$ctx['full_name'];

        try {
            if (!class_exists('Notification')) {
                require_once dirname(__DIR__) . '/models/Notification.php';
            }
            if (!empty($taskRes['primary_user_id']) && (int)$taskRes['primary_user_id'] !== $actorId) {
                Notification::dispatch($this->db, (int)$taskRes['primary_user_id'], $actorId, 'task_assigned', "{$actorName} assigned My Work Task T-{$taskId} to you: {$taskTitle}", $taskId, '/my-work-dashboard?task_id=' . $taskId, 'task', true);
            }
            if (!empty($taskRes['collaborator_ids'])) {
                Notification::dispatch($this->db, $taskRes['collaborator_ids'], $actorId, 'collaborator_added', "{$actorName} added you as collaborator on My Work Task T-{$taskId}: {$taskTitle}", $taskId, '/my-work-dashboard?task_id=' . $taskId, 'task', true);
            }
            if (!empty($taskRes['reviewer_ids'])) {
                Notification::dispatch($this->db, $taskRes['reviewer_ids'], $actorId, 'task_mentioned', "{$actorName} added you as QA/Reviewer on My Work Task T-{$taskId}: {$taskTitle}", $taskId, '/my-work-dashboard?task_id=' . $taskId, 'task', true);
            }
        } catch (\Throwable $e) {
            error_log('[FeatureRequisition TaskV2 Notification] ' . $e->getMessage());
        }
    }

    // =========================================================================
    // Phase 4 Actions: Delivery Status Transitions, HOD UAT Sign-Off, Gap Loopback & Settings
    // =========================================================================

    public function changeStatus($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $targetStatus = trim((string)($_POST['target_status'] ?? ''));
        $note         = trim((string)($_POST['note'] ?? ''));

        $res = $this->model->changeDeliveryStatus($reqId, $targetStatus, $note, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $newStatus = $res['new_status'];
        if ($newStatus === 'in_uat') {
            $this->notify(
                $res['notify_users'],
                $ctx['user_id'],
                'fr_uat_ready',
                "{$req['req_code']} ({$req['title']}) is ready for UAT! Department HOD may now verify and confirm UAT sign-off.",
                $reqId
            );
        } elseif ($newStatus === 'rejected') {
            $this->notify($res['notify_users'], $ctx['user_id'], 'fr_rejected', "IT rejected {$req['req_code']} ({$req['title']}). Reason: {$note}", $reqId);
        } else {
            $this->notify($res['notify_users'], $ctx['user_id'], 'fr_status_changed', "{$req['req_code']} ({$req['title']}) status updated to {$this->model->statusLabel($newStatus)}.", $reqId);
        }

        $this->respondSuccess('Status updated to ' . $this->model->statusLabel($newStatus) . '.', '/feature-requisitions/' . $reqId);
    }

    public function confirmUat($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $note = trim((string)($_POST['note'] ?? ''));
        $res = $this->model->confirmUatSignOff($reqId, $note, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $this->notify(
            $res['notify_users'],
            $ctx['user_id'],
            'fr_uat_signed_off',
            "{$ctx['full_name']} (Dept HOD) confirmed UAT Sign-Off for {$req['req_code']} ({$req['title']}) — Marked as Deployed!",
            $reqId
        );
        $this->respondSuccess('UAT Sign-Off confirmed! Requisition marked as Deployed.', '/feature-requisitions/' . $reqId);
    }

    public function reportUatGap($id): void
    {
        $ctx = $this->requireAuth();
        $reqId = (int)$id;
        $this->requirePostAndCsrf('/feature-requisitions/' . $reqId);

        $gapNote = trim((string)($_POST['gap_note'] ?? ''));
        $res = $this->model->reportUatGap($reqId, $gapNote, $ctx);
        if (!$res['ok']) {
            $this->respondError($res['message'], '/feature-requisitions/' . $reqId);
        }

        $req = $this->model->findById($reqId);
        $this->notify(
            $res['notify_users'],
            $ctx['user_id'],
            'fr_uat_gap',
            "{$ctx['full_name']} reported a UAT gap on {$req['req_code']} ({$req['title']}) and returned it to In Development: {$gapNote}",
            $reqId
        );
        $this->respondSuccess('UAT gap logged and returned to IT Development.', '/feature-requisitions/' . $reqId);
    }

    public function saveSettings(): void
    {
        $ctx = $this->requireAuth();
        $this->requirePostAndCsrf('/feature-requisitions');

        if (!$ctx['can_it_triage'] && !$ctx['is_management']) {
            $this->respondError('Only IT HOD or Management can update module settings.', '/feature-requisitions', 403);
        }

        $deptIds = (array)($_POST['it_department_ids'] ?? []);
        if (!$this->model->updateItDepartmentIds($deptIds, $ctx['user_id'])) {
            $this->respondError('Please select at least one valid IT & Development department.', '/feature-requisitions');
        }
        $this->respondSuccess('IT & Development department configuration updated.', '/feature-requisitions');
    }
}
