<?php

class FeatureRequisition extends Model
{
    protected $db;

    public const MGMT_ROLE_IDS = [1, 3, 33, 34, 35, 38];

    public const TARGET_MODULES = [
        'Sales / CRM',
        'HRM & Payroll',
        'Accounts & Finance',
        'Construction / Phase 2',
        'Client Experience (CED)',
        'Task V2 / My Work',
        'Inventory & Procurement',
        'Reports & Analytics',
        'General / Company-Wide',
        'New Module',
    ];

    public const REQUEST_TYPES = [
        'new_feature' => 'New Feature',
        'enhancement' => 'Enhancement',
        'automation'  => 'Automation',
        'report'      => 'Report / Dashboard',
        'integration' => 'Integration',
    ];

    public const PRIORITIES = [
        'low'      => 'Low',
        'medium'   => 'Medium',
        'high'     => 'High',
        'critical' => 'Critical',
    ];

    public const COMPLEXITIES = [
        'S'  => 'Small (1–2 Days)',
        'M'  => 'Medium (3–5 Days)',
        'L'  => 'Large (1–2 Weeks)',
        'XL' => 'Extra Large (2+ Weeks)',
    ];

    public const COMPLEXITY_SHORT = [
        'S'  => 'Small',
        'M'  => 'Medium',
        'L'  => 'Large',
        'XL' => 'Extra Large',
    ];

    public const ASSIGNMENT_ROLES = [
        'developer'   => 'Developer',
        'ui_ux'       => 'UI / UX',
        'qa_reviewer' => 'QA Reviewer',
        'reviewer'    => 'Technical Reviewer',
    ];

    public const EDITABLE_FIELDS = [
        'title'                => 'Feature Title',
        'target_module'        => 'Target ERP Module',
        'request_type'         => 'Request Type',
        'priority'             => 'Priority',
        'current_pain_point'   => 'Current Pain Point',
        'proposed_solution'    => 'Proposed Solution',
        'expected_benefit'     => 'Expected Benefit',
        'affected_departments' => 'Affected Departments',
        'desired_date'         => 'Desired Delivery Date',
    ];

    public const STATUS_META = [
        'draft'              => ['label' => 'Draft',              'badge' => 'secondary', 'phase' => 'Intake',       'step' => 1],
        'pending_boss'       => ['label' => 'Reporting Boss',     'badge' => 'warning',   'phase' => 'Approval',     'step' => 2],
        'pending_hod'        => ['label' => 'Pending HOD',        'badge' => 'warning',   'phase' => 'Approval',     'step' => 2],
        'pending_management' => ['label' => 'Pending Management', 'badge' => 'info',      'phase' => 'Approval',     'step' => 2],
        'changes_requested'  => ['label' => 'Changes Requested',  'badge' => 'danger',    'phase' => 'Revision',     'step' => 1],
        'pending_it_review'  => ['label' => 'Pending IT Review',  'badge' => 'primary',   'phase' => 'IT Review & Assignment', 'step' => 3],
        'it_assigned'        => ['label' => 'IT Team Assigned',   'badge' => 'primary',   'phase' => 'IT Review & Assignment', 'step' => 3],
        'in_development'     => ['label' => 'In Development',     'badge' => 'indigo',    'phase' => 'Development',  'step' => 4],
        'in_uat'             => ['label' => 'In UAT',             'badge' => 'purple',    'phase' => 'UAT Sign-Off', 'step' => 5],
        'deployed'           => ['label' => 'Deployed',           'badge' => 'success',   'phase' => 'Completed',    'step' => 6],
        'closed'             => ['label' => 'Closed',             'badge' => 'dark',      'phase' => 'Archived',     'step' => 6],
        'on_hold'            => ['label' => 'On Hold',            'badge' => 'secondary', 'phase' => 'Paused',       'step' => 3],
        'rejected'           => ['label' => 'Rejected',           'badge' => 'danger',    'phase' => 'Closed',       'step' => 0],
        'cancelled'          => ['label' => 'Cancelled',          'badge' => 'secondary', 'phase' => 'Closed',       'step' => 0],
    ];

    public const ALLOWED_TRANSITIONS = [
        'draft'              => ['pending_boss', 'pending_hod', 'pending_management', 'pending_it_review', 'cancelled'],
        'pending_boss'       => ['pending_hod', 'pending_management', 'pending_it_review', 'changes_requested', 'rejected', 'cancelled'],
        'pending_hod'        => ['pending_management', 'pending_it_review', 'changes_requested', 'rejected'],
        'pending_management' => ['pending_it_review', 'changes_requested', 'rejected'],
        'changes_requested'  => ['pending_boss', 'pending_hod', 'pending_management', 'pending_it_review', 'cancelled'],
        'pending_it_review'  => ['it_assigned', 'in_development', 'on_hold', 'rejected'],
        'it_assigned'        => ['in_development', 'on_hold', 'rejected'],
        'in_development'     => ['in_uat', 'on_hold'],
        'in_uat'             => ['deployed', 'in_development'],
        'deployed'           => ['closed'],
        'closed'             => [],
        'on_hold'            => ['pending_it_review', 'it_assigned', 'in_development'],
        'rejected'           => [],
        'cancelled'          => [],
    ];

    private static ?array $cachedItDeptIds = null;
    private static ?bool $tablesReadyCache = null;

    public function __construct($db = null)
    {
        parent::__construct($db);
    }

    public function tablesExist(): bool
    {
        if (self::$tablesReadyCache !== null) {
            return self::$tablesReadyCache;
        }
        $res = @$this->db->query("SHOW TABLES LIKE 'feature_requisitions'");
        self::$tablesReadyCache = ($res && $res->num_rows > 0);
        return self::$tablesReadyCache;
    }

    // =========================================================================
    // Settings & Hierarchy Resolution
    // =========================================================================

    public function getItDepartmentIds(): array
    {
        if (self::$cachedItDeptIds !== null) {
            return self::$cachedItDeptIds;
        }
        $ids = [22];
        $res = @$this->db->query("SELECT setting_value FROM feature_requisition_settings WHERE setting_key = 'it_department_ids' LIMIT 1");
        if ($res && ($row = $res->fetch_assoc())) {
            $parsed = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$row['setting_value'])), fn($v) => $v > 0)));
            if (!empty($parsed)) {
                $ids = $parsed;
            }
        }
        self::$cachedItDeptIds = $ids;
        return $ids;
    }

    public function updateItDepartmentIds(array $deptIds, int $actorUserId): bool
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $deptIds), fn($v) => $v > 0)));
        if (empty($clean)) {
            return false;
        }
        $val = implode(',', $clean);
        $stmt = $this->db->prepare("
            INSERT INTO feature_requisition_settings (setting_key, setting_value, description, updated_by)
            VALUES ('it_department_ids', ?, 'Comma-separated department IDs treated as IT & Development for triage and HOD resolution', ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("si", $val, $actorUserId);
        $ok = $stmt->execute();
        $stmt->close();
        if ($ok) {
            self::$cachedItDeptIds = $clean;
        }
        return $ok;
    }

    /**
     * Resolve full HR & Role context for any user (handles dual user<->employee linkage & secondary_role_id).
     */
    public function getUserContext(int $userId, ?array $sessionUser = null): array
    {
        $roleIds = [];
        if ($sessionUser) {
            foreach (['role_id', 'secondary_role_id', 'primary_role_id'] as $rk) {
                $rv = (int)($sessionUser[$rk] ?? 0);
                if ($rv > 0) {
                    $roleIds[$rv] = $rv;
                }
            }
        }

        $uRow = null;
        $stmt = $this->db->prepare("
            SELECT u.id, u.full_name, u.email, u.role_id, u.secondary_role_id, u.primary_role_id, u.employee_id, u.designation_id,
                   e.id AS emp_pk,
                   COALESCE(NULLIF(e.department_id, 0), NULLIF(des.department_id, 0)) AS department_id,
                   e.reporting_user_id, e.is_dept_head, e.employee_status
            FROM users u
            LEFT JOIN employees e ON (e.user_id = u.id OR (u.employee_id IS NOT NULL AND u.employee_id > 0 AND e.id = u.employee_id))
                                  AND e.deleted_at IS NULL
            LEFT JOIN designations des ON des.id = COALESCE(NULLIF(e.designation_id, 0), u.designation_id)
            WHERE u.id = ?
            ORDER BY (e.user_id = u.id) DESC
            LIMIT 1
        ");
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $uRow = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        if ($uRow) {
            foreach (['role_id', 'secondary_role_id', 'primary_role_id'] as $rk) {
                $rv = (int)($uRow[$rk] ?? 0);
                if ($rv > 0) {
                    $roleIds[$rv] = $rv;
                }
            }
        }
        $roleIds = array_values($roleIds);

        $deptId = !empty($uRow['department_id']) && (int)$uRow['department_id'] > 0
            ? (int)$uRow['department_id']
            : (!empty($sessionUser['department_id']) && (int)$sessionUser['department_id'] > 0 ? (int)$sessionUser['department_id'] : null);
        $reportingUserId = !empty($uRow['reporting_user_id']) && (int)$uRow['reporting_user_id'] > 0 ? (int)$uRow['reporting_user_id'] : null;
        $isDeptHead = !empty($uRow['is_dept_head']) && (int)$uRow['is_dept_head'] === 1;

        $itDeptIds = $this->getItDepartmentIds();
        $isItMember = $deptId !== null && in_array($deptId, $itDeptIds, true);
        $isItHod = $isItMember && $isDeptHead;
        $isSuperAdmin = in_array(1, $roleIds, true);
        $isManagement = !empty(array_intersect($roleIds, self::MGMT_ROLE_IDS));

        // Direct reports (users whose employee record reports to this user)
        $directReportUserIds = [];
        $stRep = $this->db->prepare("
            SELECT DISTINCT COALESCE(NULLIF(e.user_id, 0), u.id) AS uid
            FROM employees e
            LEFT JOIN users u ON (u.id = e.user_id OR u.employee_id = e.id)
            WHERE e.reporting_user_id = ?
              AND e.deleted_at IS NULL
              AND (e.employee_status IS NULL OR LOWER(TRIM(e.employee_status)) NOT IN ('resigned','inactive','terminated'))
        ");
        if ($stRep) {
            $stRep->bind_param("i", $userId);
            $stRep->execute();
            $rRes = $stRep->get_result();
            while ($r = $rRes->fetch_assoc()) {
                $uid = (int)($r['uid'] ?? 0);
                if ($uid > 0 && $uid !== $userId) {
                    $directReportUserIds[$uid] = $uid;
                }
            }
            $stRep->close();
        }

        return [
            'user_id'               => $userId,
            'full_name'             => $uRow['full_name'] ?? ($sessionUser['full_name'] ?? 'User'),
            'role_ids'              => $roleIds,
            'is_super_admin'        => $isSuperAdmin,
            'is_management'         => $isManagement,
            'department_id'         => $deptId,
            'reporting_user_id'     => $reportingUserId,
            'is_dept_head'          => $isDeptHead,
            'is_it_member'          => $isItMember,
            'is_it_hod'             => $isItHod,
            'can_it_triage'         => ($isItHod || $isSuperAdmin),
            'it_dept_ids'           => $itDeptIds,
            'direct_report_ids'     => array_values($directReportUserIds),
            'has_direct_reports'    => !empty($directReportUserIds),
        ];
    }

    public function isActiveUser(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare("
            SELECT u.id, e.employee_status, e.deleted_at
            FROM users u
            LEFT JOIN employees e ON (e.user_id = u.id OR (u.employee_id IS NOT NULL AND u.employee_id > 0 AND e.id = u.employee_id))
            WHERE u.id = ?
            LIMIT 1
        ");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return false;
        }
        if (!empty($row['deleted_at'])) {
            return false;
        }
        $st = strtolower(trim((string)($row['employee_status'] ?? '')));
        if (in_array($st, ['resigned', 'inactive', 'terminated'], true)) {
            return false;
        }
        return true;
    }

    public function getDeptHodUserIds(?int $departmentId): array
    {
        if (!$departmentId || $departmentId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare("
            SELECT DISTINCT u.id
            FROM employees e
            INNER JOIN users u ON (u.id = e.user_id OR (u.employee_id IS NOT NULL AND u.employee_id > 0 AND u.employee_id = e.id))
            WHERE e.department_id = ?
              AND e.is_dept_head = 1
              AND e.deleted_at IS NULL
              AND (e.employee_status IS NULL OR LOWER(TRIM(e.employee_status)) NOT IN ('resigned','inactive','terminated'))
            ORDER BY u.id ASC
        ");
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $res = $stmt->get_result();
        $ids = [];
        while ($row = $res->fetch_assoc()) {
            $ids[] = (int)$row['id'];
        }
        $stmt->close();
        return $ids;
    }

    public function getItHodUserIds(): array
    {
        $itDeptIds = $this->getItDepartmentIds();
        $hodIds = [];
        foreach ($itDeptIds as $did) {
            foreach ($this->getDeptHodUserIds($did) as $uid) {
                $hodIds[$uid] = $uid;
            }
        }
        if (!empty($hodIds)) {
            return array_values($hodIds);
        }
        // Fallback: Super Admins if no IT HOD is configured yet
        $res = @$this->db->query("SELECT id FROM users WHERE role_id = 1 ORDER BY id ASC LIMIT 5");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $hodIds[(int)$r['id']] = (int)$r['id'];
            }
        }
        return array_values($hodIds);
    }

    public function getItStaffList(): array
    {
        $itDeptIds = $this->getItDepartmentIds();
        $in = implode(',', array_map('intval', $itDeptIds));
        $sql = "
            SELECT DISTINCT u.id, u.full_name, u.email,
                   COALESCE(des.name, r.name, 'IT Staff') AS designation_name,
                   d.name AS department_name, e.is_dept_head
            FROM users u
            INNER JOIN employees e ON (e.user_id = u.id OR (u.employee_id IS NOT NULL AND u.employee_id > 0 AND e.id = u.employee_id))
            LEFT JOIN designations des ON des.id = COALESCE(NULLIF(e.designation_id, 0), u.designation_id)
            LEFT JOIN departments d ON d.id = e.department_id
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE e.department_id IN ({$in})
              AND e.deleted_at IS NULL
              AND (e.employee_status IS NULL OR LOWER(TRIM(e.employee_status)) NOT IN ('resigned','inactive','terminated'))
            ORDER BY e.is_dept_head DESC, u.full_name ASC
        ";
        $res = @$this->db->query($sql);
        $list = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

        // If IT dept has no matched employees, fallback to all active users so IT HOD isn't blocked
        if (empty($list)) {
            return $this->getAllActiveUsers();
        }
        return $list;
    }

    public function resolveUserPhotoUrl(?string $empPhoto, ?string $userPhoto): ?string
    {
        $base = $GLOBALS['base_url'] ?? '';
        $root = dirname(__DIR__, 2);
        if (!empty($empPhoto) && is_file($root . '/public/uploads/employees/' . $empPhoto)) {
            return $base . '/public/uploads/employees/' . rawurlencode($empPhoto);
        }
        if (!empty($userPhoto) && is_file($root . '/public/uploads/users/' . $userPhoto)) {
            return $base . '/public/uploads/users/' . rawurlencode($userPhoto);
        }
        return null;
    }

    public function getAllActiveUsers(): array
    {
        $sql = "
            SELECT u.id,
                   u.full_name,
                   u.email,
                   u.photo AS user_photo,
                   MAX(e.photo) AS emp_photo,
                   MAX(COALESCE(des.name, r.name, 'Employee')) AS designation_name,
                   MAX(COALESCE(d.name, '')) AS department_name,
                   MAX(COALESCE(e.is_dept_head, 0)) AS is_dept_head
            FROM users u
            LEFT JOIN employees e ON (e.user_id = u.id OR (u.employee_id IS NOT NULL AND u.employee_id > 0 AND e.id = u.employee_id))
                                  AND e.deleted_at IS NULL
            LEFT JOIN designations des ON des.id = COALESCE(NULLIF(e.designation_id, 0), u.designation_id)
            LEFT JOIN departments d ON d.id = COALESCE(NULLIF(e.department_id, 0), NULLIF(des.department_id, 0))
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE (e.id IS NULL OR e.employee_status IS NULL OR LOWER(TRIM(e.employee_status)) NOT IN ('resigned','inactive','terminated'))
            GROUP BY u.id, u.full_name, u.email, u.photo
            ORDER BY u.full_name ASC
        ";
        $res = @$this->db->query($sql);
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        foreach ($rows as &$r) {
            $r['photo_url'] = $this->resolveUserPhotoUrl($r['emp_photo'] ?? null, $r['user_photo'] ?? null);
        }
        unset($r);
        return $rows;
    }

    public function getAllDepartments(): array
    {
        $res = @$this->db->query("SELECT id, name FROM departments ORDER BY name ASC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    // =========================================================================
    // RBAC Permission Checks
    // =========================================================================

    public function canView(array $req, array $ctx, ?array $reviewers = null, ?array $assignments = null): bool
    {
        $uid = (int)$ctx['user_id'];
        if ($uid <= 0) {
            return false;
        }
        if ($ctx['is_management'] || $ctx['can_it_triage']) {
            return true;
        }
        if ((int)$req['requester_user_id'] === $uid) {
            return true;
        }
        if ($ctx['is_dept_head'] && $ctx['department_id'] && (int)$req['department_id'] === (int)$ctx['department_id']) {
            return true;
        }
        if (in_array((int)$req['requester_user_id'], $ctx['direct_report_ids'], true)) {
            return true;
        }

        $reviewers = $reviewers ?? $this->getReviewers((int)$req['id']);
        foreach ($reviewers as $rv) {
            if ((int)$rv['user_id'] === $uid) {
                return true;
            }
        }

        $assignments = $assignments ?? $this->getAssignments((int)$req['id']);
        foreach ($assignments as $as) {
            if ((int)$as['assigned_user_id'] === $uid) {
                return true;
            }
        }
        return false;
    }

    /**
     * Inline edit permissions (Decision #2: Advisory Reviewers are NOT allowed to directly edit fields).
     */
    public function canEditFields(array $req, array $ctx, array $reviewers): bool
    {
        $uid = (int)$ctx['user_id'];
        $status = (string)$req['status'];

        if (in_array($status, ['deployed', 'closed', 'rejected', 'cancelled'], true)) {
            return false;
        }
        if ($ctx['can_it_triage']) {
            return true;
        }
        // Creator can edit in draft or changes_requested
        if ((int)$req['requester_user_id'] === $uid && in_array($status, ['draft', 'changes_requested'], true)) {
            return true;
        }
        // Once development/UAT starts, lock business edits (only IT HOD / Super Admin above can edit)
        if (in_array($status, ['in_development', 'in_uat', 'on_hold'], true)) {
            return false;
        }
        // Dept HOD of requisition's dept during approval
        if ($ctx['is_dept_head'] && $ctx['department_id'] && (int)$req['department_id'] === (int)$ctx['department_id']) {
            return true;
        }
        // Blocking Approvers only (explicitly excluding role_type = 'reviewer')
        foreach ($reviewers as $rv) {
            if ((int)$rv['user_id'] === $uid && $rv['role_type'] === 'approver') {
                return true;
            }
        }
        return false;
    }

    public function canManageStakeholders(array $req, array $ctx): bool
    {
        $uid = (int)$ctx['user_id'];
        if (!in_array($req['status'], ['draft', 'pending_boss', 'pending_hod', 'pending_management', 'changes_requested', 'pending_it_review'], true)) {
            return false;
        }
        if ($ctx['can_it_triage'] || $ctx['is_management']) {
            return true;
        }
        if ((int)$req['requester_user_id'] === $uid) {
            return true;
        }
        if (in_array((int)$req['requester_user_id'], $ctx['direct_report_ids'], true)) {
            return true;
        }
        if ($ctx['is_dept_head'] && $ctx['department_id'] && (int)$req['department_id'] === (int)$ctx['department_id']) {
            return true;
        }
        return false;
    }

    public function getActionableApproverRow(array $req, array $ctx, array $reviewers): ?array
    {
        $uid = (int)$ctx['user_id'];
        $stageMap = [
            'pending_boss'       => ['reporting_boss'],
            'pending_hod'        => ['dept_head'],
            'pending_management' => ['management', 'cross_dept'],
        ];
        $activeStages = $stageMap[$req['status']] ?? [];
        if (empty($activeStages)) {
            return null;
        }
        foreach ($reviewers as $rv) {
            if (
                (int)$rv['user_id'] === $uid
                && $rv['role_type'] === 'approver'
                && $rv['status'] === 'pending'
                && in_array($rv['stage'], $activeStages, true)
            ) {
                return $rv;
            }
        }
        return null;
    }

    public function getActionableReviewerRow(array $req, array $ctx, array $reviewers): ?array
    {
        $uid = (int)$ctx['user_id'];
        if (in_array($req['status'], ['draft', 'closed', 'rejected', 'cancelled'], true)) {
            return null;
        }
        foreach ($reviewers as $rv) {
            if ((int)$rv['user_id'] === $uid && $rv['role_type'] === 'reviewer' && $rv['status'] === 'pending') {
                return $rv;
            }
        }
        return null;
    }

    public function isAssignedItTeamLead(array $ctx, array $assignments): bool
    {
        $uid = (int)$ctx['user_id'];
        foreach ($assignments as $as) {
            if ((int)$as['assigned_user_id'] === $uid && $as['assignment_role'] === 'team_lead') {
                return true;
            }
        }
        return false;
    }

    public function isAssignedItMember(array $ctx, array $assignments): bool
    {
        $uid = (int)$ctx['user_id'];
        foreach ($assignments as $as) {
            if ((int)$as['assigned_user_id'] === $uid) {
                return true;
            }
        }
        return false;
    }

    /**
     * Decision #2 (User confirmed): Dept HOD approves UAT sign-off.
     * Safe fallback if requisition's dept has no active HOD: Management or Requester can confirm.
     */
    public function canConfirmUat(array $req, array $ctx): bool
    {
        if ($req['status'] !== 'in_uat') {
            return false;
        }
        $uid = (int)$ctx['user_id'];
        if ($ctx['is_super_admin']) {
            return true;
        }
        $reqDeptId = !empty($req['department_id']) ? (int)$req['department_id'] : null;
        $deptHods = $this->getDeptHodUserIds($reqDeptId);
        if (!empty($deptHods)) {
            return in_array($uid, $deptHods, true);
        }
        // Fallback when department has no HOD configured
        return $ctx['is_management'] || (int)$req['requester_user_id'] === $uid;
    }

    public function canReportUatGap(array $req, array $ctx): bool
    {
        if ($req['status'] !== 'in_uat') {
            return false;
        }
        $uid = (int)$ctx['user_id'];
        if ($ctx['is_super_admin'] || $ctx['is_management']) {
            return true;
        }
        if ((int)$req['requester_user_id'] === $uid) {
            return true;
        }
        $deptHods = $this->getDeptHodUserIds(!empty($req['department_id']) ? (int)$req['department_id'] : null);
        return in_array($uid, $deptHods, true);
    }

    public function canCloseDeployed(array $req, array $ctx): bool
    {
        if ($req['status'] !== 'deployed') {
            return false;
        }
        if ($ctx['can_it_triage'] || $ctx['is_management']) {
            return true;
        }
        $deptHods = $this->getDeptHodUserIds(!empty($req['department_id']) ? (int)$req['department_id'] : null);
        return in_array((int)$ctx['user_id'], $deptHods, true);
    }

    public function canCancel(array $req, array $ctx): bool
    {
        if (!in_array($req['status'], ['draft', 'pending_boss', 'changes_requested'], true)) {
            return false;
        }
        return ((int)$req['requester_user_id'] === (int)$ctx['user_id']) || $ctx['is_super_admin'];
    }

    public function isValidTransition(string $from, string $to): bool
    {
        return isset(self::ALLOWED_TRANSITIONS[$from]) && in_array($to, self::ALLOWED_TRANSITIONS[$from], true);
    }

    // =========================================================================
    // CRUD & Read Queries
    // =========================================================================

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT fr.*,
                   u_req.full_name AS requester_name,
                   u_req.email AS requester_email,
                   COALESCE(des_req.name, r_req.name, 'Employee') AS requester_designation,
                   d.name AS department_name,
                   u_uat.full_name AS uat_signed_off_name,
                   t.id AS task_v2_id,
                   t.title AS task_v2_title,
                   t.status AS task_v2_status,
                   t.progress AS task_v2_progress,
                   t.approval_status AS task_v2_approval_status,
                   t.deadline AS task_v2_deadline,
                   t.checklist_data AS task_v2_checklist_data,
                   u_ta.full_name AS task_v2_assignee_name
            FROM feature_requisitions fr
            LEFT JOIN users u_req ON u_req.id = fr.requester_user_id
            LEFT JOIN employees e_req ON (e_req.user_id = u_req.id OR (u_req.employee_id IS NOT NULL AND u_req.employee_id > 0 AND e_req.id = u_req.employee_id)) AND e_req.deleted_at IS NULL
            LEFT JOIN designations des_req ON des_req.id = COALESCE(NULLIF(e_req.designation_id, 0), u_req.designation_id)
            LEFT JOIN roles r_req ON r_req.id = u_req.role_id
            LEFT JOIN departments d ON d.id = COALESCE(NULLIF(fr.department_id, 0), NULLIF(e_req.department_id, 0), NULLIF(des_req.department_id, 0))
            LEFT JOIN users u_uat ON u_uat.id = fr.uat_signed_off_by
            LEFT JOIN tasks t ON t.id = fr.linked_task_id
            LEFT JOIN users u_ta ON u_ta.id = t.user_id
            WHERE fr.id = ?
            ORDER BY (e_req.user_id = u_req.id) DESC
            LIMIT 1
        ");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function getReviewers(int $requisitionId): array
    {
        $stmt = $this->db->prepare("
            SELECT rv.*,
                   u.full_name AS user_name,
                   u.email AS user_email,
                   MAX(COALESCE(des.name, r.name, 'Employee')) AS user_designation,
                   MAX(d.name) AS user_department,
                   u_add.full_name AS added_by_name
            FROM feature_requisition_reviewers rv
            LEFT JOIN users u ON u.id = rv.user_id
            LEFT JOIN employees e ON (e.user_id = u.id OR (u.employee_id IS NOT NULL AND u.employee_id > 0 AND e.id = u.employee_id)) AND e.deleted_at IS NULL
            LEFT JOIN designations des ON des.id = COALESCE(NULLIF(e.designation_id, 0), u.designation_id)
            LEFT JOIN departments d ON d.id = COALESCE(NULLIF(e.department_id, 0), NULLIF(des.department_id, 0))
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN users u_add ON u_add.id = rv.added_by
            WHERE rv.requisition_id = ?
            GROUP BY rv.id, rv.requisition_id, rv.user_id, rv.stage, rv.role_type, rv.step_order, rv.status, rv.note, rv.added_by, rv.acted_at, rv.created_at, u.full_name, u.email, u_add.full_name
            ORDER BY FIELD(rv.stage, 'reporting_boss', 'dept_head', 'management', 'cross_dept'), rv.role_type ASC, rv.step_order ASC, rv.id ASC
        ");
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("i", $requisitionId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getAssignments(int $requisitionId): array
    {
        $stmt = $this->db->prepare("
            SELECT a.*,
                   u.full_name AS assignee_name,
                   u.email AS assignee_email,
                   MAX(COALESCE(des.name, r.name, 'IT Member')) AS assignee_designation,
                   u_by.full_name AS assigned_by_name
            FROM feature_requisition_assignments a
            LEFT JOIN users u ON u.id = a.assigned_user_id
            LEFT JOIN employees e ON (e.user_id = u.id OR (u.employee_id IS NOT NULL AND u.employee_id > 0 AND e.id = u.employee_id)) AND e.deleted_at IS NULL
            LEFT JOIN designations des ON des.id = COALESCE(NULLIF(e.designation_id, 0), u.designation_id)
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN users u_by ON u_by.id = a.assigned_by
            WHERE a.requisition_id = ?
            GROUP BY a.id, a.requisition_id, a.assigned_user_id, a.team_id, a.assignment_role, a.status, a.note, a.assigned_by, a.created_at, a.updated_at, u.full_name, u.email, u_by.full_name
            ORDER BY FIELD(a.assignment_role, 'developer', 'ui_ux', 'qa_reviewer', 'reviewer'), a.id ASC
        ");
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("i", $requisitionId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getAttachments(int $requisitionId): array
    {
        $stmt = $this->db->prepare("
            SELECT att.*, u.full_name AS uploader_name
            FROM feature_requisition_attachments att
            LEFT JOIN users u ON u.id = att.uploaded_by
            WHERE att.requisition_id = ?
            ORDER BY att.created_at DESC, att.id DESC
        ");
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("i", $requisitionId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function findAttachment(int $attachmentId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM feature_requisition_attachments WHERE id = ? LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("i", $attachmentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function getLogs(int $requisitionId): array
    {
        $stmt = $this->db->prepare("
            SELECT l.*,
                   u.full_name AS actor_name,
                   u.photo AS actor_user_photo,
                   MAX(e.photo) AS actor_emp_photo
            FROM feature_requisition_logs l
            LEFT JOIN users u ON u.id = l.actor_user_id
            LEFT JOIN employees e ON (e.user_id = u.id OR (u.employee_id IS NOT NULL AND u.employee_id > 0 AND e.id = u.employee_id))
                                  AND e.deleted_at IS NULL
            WHERE l.requisition_id = ?
            GROUP BY l.id, l.requisition_id, l.actor_user_id, l.action_type, l.comment, l.changes_json, l.created_at, u.full_name, u.photo
            ORDER BY l.created_at DESC, l.id DESC
        ");
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("i", $requisitionId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        foreach ($rows as &$row) {
            $row['actor_photo'] = $this->resolveUserPhotoUrl($row['actor_emp_photo'] ?? null, $row['actor_user_photo'] ?? null);
        }
        unset($row);
        return $rows;
    }

    public function addLog(int $requisitionId, int $actorUserId, string $actionType, ?string $comment = null, ?array $changes = null): bool
    {
        $json = !empty($changes) ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null;
        $stmt = $this->db->prepare("
            INSERT INTO feature_requisition_logs (requisition_id, actor_user_id, action_type, comment, changes_json)
            VALUES (?, ?, ?, ?, ?)
        ");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("iisss", $requisitionId, $actorUserId, $actionType, $comment, $json);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function addAttachment(int $requisitionId, string $fileName, string $filePath, string $fileType, int $fileSize, int $uploadedBy, string $stageLabel = 'submission'): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO feature_requisition_attachments (requisition_id, file_name, file_path, file_type, file_size, uploaded_by, stage_label)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param("isssiis", $requisitionId, $fileName, $filePath, $fileType, $fileSize, $uploadedBy, $stageLabel);
        $id = $stmt->execute() ? (int)$stmt->insert_id : 0;
        $stmt->close();
        return $id;
    }

    // =========================================================================
    // Create, Submit & Deterministic Auto-Hierarchy Routing
    // =========================================================================

    public function create(array $data, array $initialStakeholders, array $ctx, bool $submitNow = true): array
    {
        $uid = (int)$ctx['user_id'];
        $deptId = $ctx['department_id'];
        $tempCode = 'FR-TMP-' . $uid . '-' . bin2hex(random_bytes(4));

        $title            = trim((string)($data['title'] ?? ''));
        $targetModule     = trim((string)($data['target_module'] ?? 'General / Company-Wide'));
        $requestType      = array_key_exists($data['request_type'] ?? '', self::REQUEST_TYPES) ? $data['request_type'] : 'new_feature';
        $priority         = array_key_exists($data['priority'] ?? '', self::PRIORITIES) ? $data['priority'] : 'medium';
        $painPoint        = trim((string)($data['current_pain_point'] ?? ''));
        $proposedSolution = trim((string)($data['proposed_solution'] ?? ''));
        $expectedBenefit  = trim((string)($data['expected_benefit'] ?? ''));
        $affectedDepts    = $this->normalizeDeptIdsCsv($data['affected_departments'] ?? []);
        $desiredDate      = !empty($data['desired_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['desired_date']) ? $data['desired_date'] : null;

        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO feature_requisitions (
                    req_code, title, target_module, request_type, priority,
                    current_pain_point, proposed_solution, expected_benefit,
                    affected_departments, desired_date, requester_user_id, department_id, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')
            ");
            if (!$stmt) {
                throw new \RuntimeException('Failed to prepare requisition insert: ' . $this->db->error);
            }
            $stmt->bind_param(
                "ssssssssssii",
                $tempCode, $title, $targetModule, $requestType, $priority,
                $painPoint, $proposedSolution, $expectedBenefit,
                $affectedDepts, $desiredDate, $uid, $deptId
            );
            if (!$stmt->execute()) {
                throw new \RuntimeException('Failed to create requisition: ' . $stmt->error);
            }
            $newId = (int)$stmt->insert_id;
            $stmt->close();

            $reqCode = sprintf('FR-%s-%04d', date('Y'), $newId);
            $stCode = $this->db->prepare("UPDATE feature_requisitions SET req_code = ? WHERE id = ?");
            $stCode->bind_param("si", $reqCode, $newId);
            $stCode->execute();
            $stCode->close();

            $this->addLog($newId, $uid, 'created', $submitNow ? 'Feature requisition created and submitted.' : 'Saved as draft.');

            // Add any pre-selected optional stakeholders (management / cross_dept approvers or reviewers)
            foreach ($initialStakeholders as $sh) {
                $shUid = (int)($sh['user_id'] ?? 0);
                if ($shUid <= 0 || $shUid === $uid) {
                    continue;
                }
                $shStage = in_array($sh['stage'] ?? '', ['management', 'cross_dept'], true) ? $sh['stage'] : 'management';
                $shRole  = ($sh['role_type'] ?? '') === 'reviewer' ? 'reviewer' : 'approver';
                $this->insertReviewerRow($newId, $shUid, $shStage, $shRole, 3, $uid);
            }

            $routing = ['status' => 'draft', 'notify_approvers' => [], 'notify_reviewers' => []];
            if ($submitNow) {
                $routing = $this->routeSubmittedRequisition($newId, $ctx);
            }

            $this->db->commit();
            return [
                'ok'               => true,
                'id'               => $newId,
                'req_code'         => $reqCode,
                'status'           => $routing['status'],
                'notify_approvers' => $routing['notify_approvers'],
                'notify_reviewers' => $routing['notify_reviewers'],
            ];
        } catch (\Throwable $e) {
            $this->db->rollback();
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Submit an existing draft requisition into the auto-resolved approval pipeline.
     */
    public function submitDraft(int $id, array $ctx): array
    {
        $req = $this->findById($id);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        if ($req['status'] !== 'draft') {
            return ['ok' => false, 'message' => 'Only draft requisitions can be submitted.'];
        }
        if ((int)$req['requester_user_id'] !== (int)$ctx['user_id'] && !$ctx['is_super_admin']) {
            return ['ok' => false, 'message' => 'Only the creator can submit this draft.'];
        }

        $this->db->begin_transaction();
        try {
            $creatorCtx = ((int)$req['requester_user_id'] === (int)$ctx['user_id'])
                ? $ctx
                : $this->getUserContext((int)$req['requester_user_id']);
            $routing = $this->routeSubmittedRequisition($id, $creatorCtx);
            $this->addLog($id, (int)$ctx['user_id'], 'submitted', 'Draft submitted for approval (routed to ' . $this->statusLabel($routing['status']) . ').');
            $this->db->commit();
            return array_merge(['ok' => true, 'req_code' => $req['req_code']], $routing);
        } catch (\Throwable $e) {
            $this->db->rollback();
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Deterministic Auto-Hierarchy Routing (Section 3.2 — Sequential Boss -> HOD + Deduplication + HOD Smart Bypass).
     */
    private function routeSubmittedRequisition(int $reqId, array $creatorCtx): array
    {
        $creatorId = (int)$creatorCtx['user_id'];
        $deptId    = $creatorCtx['department_id'];
        $bossId    = $creatorCtx['reporting_user_id'];
        $isCreatorHod = (bool)$creatorCtx['is_dept_head'];

        // Validate boss is active & not self
        if ($bossId === $creatorId || ($bossId && !$this->isActiveUser($bossId))) {
            $bossId = null;
        }

        // Resolve active Dept HOD(s) excluding creator
        $deptHodIds = array_values(array_filter(
            $this->getDeptHodUserIds($deptId),
            fn($hid) => $hid !== $creatorId
        ));

        // Clear any old auto-resolved rows (added_by IS NULL) before computing
        $stDel = $this->db->prepare("DELETE FROM feature_requisition_reviewers WHERE requisition_id = ? AND added_by IS NULL");
        $stDel->bind_param("i", $reqId);
        $stDel->execute();
        $stDel->close();

        $hasBossStage = false;
        $hasHodStage  = false;

        if ($isCreatorHod && !$bossId) {
            // Rule 3: HOD Creator Smart Bypass — skip departmental approvals completely
            $hasBossStage = false;
            $hasHodStage  = false;
        } elseif ($bossId && in_array($bossId, $deptHodIds, true)) {
            // Rule 2: Boss & HOD Deduplication — single entry in dept_head stage
            $this->insertReviewerRow($reqId, $bossId, 'dept_head', 'approver', 1, null);
            $hasHodStage = true;
        } else {
            // Rule 1 (Sequential Boss -> HOD) or Rule 4 (Missing Boss -> HOD)
            if ($bossId) {
                $this->insertReviewerRow($reqId, $bossId, 'reporting_boss', 'approver', 1, null);
                $hasBossStage = true;
            }
            if (!$isCreatorHod && !empty($deptHodIds)) {
                foreach ($deptHodIds as $hid) {
                    $this->insertReviewerRow($reqId, $hid, 'dept_head', 'approver', 2, null);
                }
                $hasHodStage = true;
            }
        }

        // Check existing blocking management / cross_dept approvers & advisory reviewers
        $reviewers = $this->getReviewers($reqId);
        $pendingMgmtApprovers = [];
        $advisoryReviewers = [];
        foreach ($reviewers as $rv) {
            if ($rv['role_type'] === 'approver' && in_array($rv['stage'], ['management', 'cross_dept'], true) && $rv['status'] === 'pending') {
                $pendingMgmtApprovers[] = (int)$rv['user_id'];
            } elseif ($rv['role_type'] === 'reviewer') {
                $advisoryReviewers[] = (int)$rv['user_id'];
            }
        }

        $nextStatus = 'pending_it_review';
        $notifyApprovers = [];

        if ($hasBossStage) {
            $nextStatus = 'pending_boss';
            $notifyApprovers = [$bossId];
        } elseif ($hasHodStage) {
            $nextStatus = 'pending_hod';
            $notifyApprovers = ($bossId && in_array($bossId, $deptHodIds, true)) ? [$bossId] : $deptHodIds;
        } elseif (!empty($pendingMgmtApprovers)) {
            $nextStatus = 'pending_management';
            $notifyApprovers = $pendingMgmtApprovers;
        } else {
            $nextStatus = 'pending_it_review';
            $notifyApprovers = $this->getItHodUserIds();
        }

        $stUp = $this->db->prepare("UPDATE feature_requisitions SET status = ?, previous_status = NULL WHERE id = ?");
        $stUp->bind_param("si", $nextStatus, $reqId);
        $stUp->execute();
        $stUp->close();

        return [
            'status'           => $nextStatus,
            'notify_approvers' => array_values(array_unique($notifyApprovers)),
            'notify_reviewers' => array_values(array_unique($advisoryReviewers)),
        ];
    }

    private function insertReviewerRow(int $reqId, int $userId, string $stage, string $roleType, int $stepOrder, ?int $addedBy): bool
    {
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO feature_requisition_reviewers (requisition_id, user_id, stage, role_type, step_order, status, added_by)
            VALUES (?, ?, ?, ?, ?, 'pending', ?)
        ");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("iissii", $reqId, $userId, $stage, $roleType, $stepOrder, $addedBy);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    // =========================================================================
    // Approval Decisions, Resubmit, Advisory Review & Stakeholder Management
    // =========================================================================

    public function processApprovalDecision(int $reqId, string $decision, string $note, array $ctx): array
    {
        if (!in_array($decision, ['approved', 'changes_requested', 'rejected'], true)) {
            return ['ok' => false, 'message' => 'Invalid approval decision.'];
        }
        $note = trim($note);
        if (in_array($decision, ['changes_requested', 'rejected'], true) && $note === '') {
            return ['ok' => false, 'message' => 'A mandatory reason/note is required when requesting changes or rejecting.'];
        }

        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        $reviewers = $this->getReviewers($reqId);
        $actionRow = $this->getActionableApproverRow($req, $ctx, $reviewers);
        if (!$actionRow) {
            return ['ok' => false, 'message' => 'You do not have a pending approval action in the current stage.'];
        }

        $uid = (int)$ctx['user_id'];
        $oldStatus = (string)$req['status'];
        $newStatus = $oldStatus;
        $notifyUsers = [];
        $notifyAction = 'fr_' . $decision;

        $this->db->begin_transaction();
        try {
            $stRev = $this->db->prepare("
                UPDATE feature_requisition_reviewers
                SET status = ?, note = ?, acted_at = NOW()
                WHERE id = ?
            ");
            $stRev->bind_param("ssi", $decision, $note, $actionRow['id']);
            $stRev->execute();
            $stRev->close();

            if ($decision === 'rejected') {
                $newStatus = 'rejected';
                $st = $this->db->prepare("UPDATE feature_requisitions SET status = 'rejected' WHERE id = ?");
                $st->bind_param("i", $reqId);
                $st->execute();
                $st->close();
                $this->addLog($reqId, $uid, 'rejected', $note);
                $notifyUsers = $this->collectRequesterAndPriorApprovers($req, $reviewers);
            } elseif ($decision === 'changes_requested') {
                $newStatus = 'changes_requested';
                $st = $this->db->prepare("UPDATE feature_requisitions SET status = 'changes_requested', previous_status = ? WHERE id = ?");
                $st->bind_param("si", $oldStatus, $reqId);
                $st->execute();
                $st->close();
                $this->addLog($reqId, $uid, 'changes_requested', $note);
                $notifyUsers = $this->collectRequesterAndPriorApprovers($req, $reviewers);
            } else {
                // Approved — check if current stage still has remaining pending blocking approvers
                $stageNames = [
                    'reporting_boss' => 'Reporting Boss',
                    'dept_head'      => 'Department HOD',
                    'management'     => 'Higher Management',
                    'cross_dept'     => 'Cross-Department',
                ];
                $friendlyStage = $stageNames[$actionRow['stage']] ?? ucwords(str_replace('_', ' ', (string)$actionRow['stage']));
                $refreshedReviewers = $this->getReviewers($reqId);
                $nextStageInfo = $this->computeNextApprovalState($oldStatus, $refreshedReviewers);
                $newStatus = $nextStageInfo['status'];
                $notifyUsers = $nextStageInfo['notify_users'];

                if ($newStatus !== $oldStatus) {
                    if (!$this->isValidTransition($oldStatus, $newStatus)) {
                        throw new \RuntimeException("Invalid state transition: {$oldStatus} -> {$newStatus}");
                    }
                    $st = $this->db->prepare("UPDATE feature_requisitions SET status = ? WHERE id = ?");
                    $st->bind_param("si", $newStatus, $reqId);
                    $st->execute();
                    $st->close();
                    if ($newStatus === 'pending_it_review') {
                        $notifyAction = 'fr_approved_for_it';
                    }
                    $approvalMsg = $note !== ''
                        ? ($note . ' (Forwarded to ' . $this->statusLabel($newStatus) . ')')
                        : ('Approved and forwarded to ' . $this->statusLabel($newStatus) . '.');
                } else {
                    // Still waiting on other parallel approvers in same stage; notify requester of progress
                    $notifyUsers = [(int)$req['requester_user_id']];
                    $approvalMsg = $note !== '' ? $note : ('Approved at ' . $friendlyStage . ' stage.');
                }
                $this->addLog($reqId, $uid, 'approved', $approvalMsg);
            }

            $this->db->commit();
            return [
                'ok'            => true,
                'old_status'    => $oldStatus,
                'new_status'    => $newStatus,
                'notify_users'  => array_values(array_unique(array_filter($notifyUsers))),
                'notify_action' => $notifyAction,
            ];
        } catch (\Throwable $e) {
            $this->db->rollback();
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function computeNextApprovalState(string $currentStatus, array $reviewers): array
    {
        $pendingByStage = [
            'reporting_boss' => [],
            'dept_head'      => [],
            'management'     => [],
            'cross_dept'     => [],
        ];
        foreach ($reviewers as $rv) {
            if ($rv['role_type'] === 'approver' && $rv['status'] === 'pending') {
                $pendingByStage[$rv['stage']][] = (int)$rv['user_id'];
            }
        }

        if ($currentStatus === 'pending_boss') {
            if (!empty($pendingByStage['reporting_boss'])) {
                return ['status' => 'pending_boss', 'notify_users' => []];
            }
            if (!empty($pendingByStage['dept_head'])) {
                return ['status' => 'pending_hod', 'notify_users' => $pendingByStage['dept_head']];
            }
            $mgmt = array_merge($pendingByStage['management'], $pendingByStage['cross_dept']);
            if (!empty($mgmt)) {
                return ['status' => 'pending_management', 'notify_users' => $mgmt];
            }
            return ['status' => 'pending_it_review', 'notify_users' => $this->getItHodUserIds()];
        }

        if ($currentStatus === 'pending_hod') {
            if (!empty($pendingByStage['dept_head'])) {
                return ['status' => 'pending_hod', 'notify_users' => []];
            }
            $mgmt = array_merge($pendingByStage['management'], $pendingByStage['cross_dept']);
            if (!empty($mgmt)) {
                return ['status' => 'pending_management', 'notify_users' => $mgmt];
            }
            return ['status' => 'pending_it_review', 'notify_users' => $this->getItHodUserIds()];
        }

        if ($currentStatus === 'pending_management') {
            $mgmt = array_merge($pendingByStage['management'], $pendingByStage['cross_dept']);
            if (!empty($mgmt)) {
                return ['status' => 'pending_management', 'notify_users' => []];
            }
            return ['status' => 'pending_it_review', 'notify_users' => $this->getItHodUserIds()];
        }

        return ['status' => $currentStatus, 'notify_users' => []];
    }

    private function collectRequesterAndPriorApprovers(array $req, array $reviewers): array
    {
        $ids = [(int)$req['requester_user_id']];
        foreach ($reviewers as $rv) {
            if ($rv['status'] === 'approved') {
                $ids[] = (int)$rv['user_id'];
            }
        }
        return array_values(array_unique($ids));
    }

    public function resubmitAfterChanges(int $reqId, string $note, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        if ($req['status'] !== 'changes_requested') {
            return ['ok' => false, 'message' => 'Requisition is not awaiting revision.'];
        }
        if ((int)$req['requester_user_id'] !== (int)$ctx['user_id'] && !$ctx['is_super_admin']) {
            return ['ok' => false, 'message' => 'Only the creator can resubmit after revisions.'];
        }

        $returnStatus = (string)($req['previous_status'] ?? '');
        if (!in_array($returnStatus, ['pending_boss', 'pending_hod', 'pending_management'], true)) {
            $returnStatus = 'pending_hod';
        }

        $this->db->begin_transaction();
        try {
            // Reset changes_requested reviewer rows back to pending
            $stReset = $this->db->prepare("
                UPDATE feature_requisition_reviewers
                SET status = 'pending', acted_at = NULL
                WHERE requisition_id = ? AND status = 'changes_requested'
            ");
            $stReset->bind_param("i", $reqId);
            $stReset->execute();
            $stReset->close();

            $stUp = $this->db->prepare("UPDATE feature_requisitions SET status = ?, previous_status = NULL WHERE id = ?");
            $stUp->bind_param("si", $returnStatus, $reqId);
            $stUp->execute();
            $stUp->close();

            $msg = trim($note) !== '' ? 'Resubmitted after revision: ' . trim($note) : 'Resubmitted after revision to ' . $this->statusLabel($returnStatus) . '.';
            $this->addLog($reqId, (int)$ctx['user_id'], 'submitted', $msg);

            // Notify active stage pending approvers
            $stageMap = [
                'pending_boss'       => ['reporting_boss'],
                'pending_hod'        => ['dept_head'],
                'pending_management' => ['management', 'cross_dept'],
            ];
            $notifyUsers = [];
            foreach ($this->getReviewers($reqId) as $rv) {
                if ($rv['role_type'] === 'approver' && $rv['status'] === 'pending' && in_array($rv['stage'], $stageMap[$returnStatus], true)) {
                    $notifyUsers[] = (int)$rv['user_id'];
                }
            }

            $this->db->commit();
            return ['ok' => true, 'new_status' => $returnStatus, 'notify_users' => array_values(array_unique($notifyUsers))];
        } catch (\Throwable $e) {
            $this->db->rollback();
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function markReviewed(int $reqId, string $note, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        $reviewers = $this->getReviewers($reqId);
        $revRow = $this->getActionableReviewerRow($req, $ctx, $reviewers);
        if (!$revRow) {
            return ['ok' => false, 'message' => 'You do not have a pending advisory review on this requisition.'];
        }

        $note = trim($note);
        $stmt = $this->db->prepare("UPDATE feature_requisition_reviewers SET status = 'reviewed', note = ?, acted_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $note, $revRow['id']);
        $stmt->execute();
        $stmt->close();

        $this->addLog($reqId, (int)$ctx['user_id'], 'reviewed', $note !== '' ? $note : 'Marked as reviewed (advisory).');
        return ['ok' => true, 'notify_users' => [(int)$req['requester_user_id']]];
    }

    public function addStakeholder(int $reqId, int $targetUserId, string $stage, string $roleType, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        if (!$this->canManageStakeholders($req, $ctx)) {
            return ['ok' => false, 'message' => 'You do not have permission to add approvers or reviewers.'];
        }
        if ($targetUserId <= 0 || !$this->isActiveUser($targetUserId)) {
            return ['ok' => false, 'message' => 'Selected stakeholder is not an active user.'];
        }
        if ($targetUserId === (int)$req['requester_user_id']) {
            return ['ok' => false, 'message' => 'The requester cannot be added as an approver or reviewer on their own requisition.'];
        }

        $stage = in_array($stage, ['management', 'cross_dept'], true) ? $stage : 'management';
        $roleType = ($roleType === 'reviewer') ? 'reviewer' : 'approver';

        // Check duplicate
        $chk = $this->db->prepare("SELECT id FROM feature_requisition_reviewers WHERE requisition_id = ? AND user_id = ? AND stage = ? LIMIT 1");
        $chk->bind_param("iis", $reqId, $targetUserId, $stage);
        $chk->execute();
        $exists = $chk->get_result()->fetch_assoc();
        $chk->close();
        if ($exists) {
            return ['ok' => false, 'message' => 'This user is already assigned in that stage.'];
        }

        $stepOrder = ($stage === 'management') ? 3 : 4;
        $this->insertReviewerRow($reqId, $targetUserId, $stage, $roleType, $stepOrder, (int)$ctx['user_id']);

        // If already in pending_it_review and a blocking approver was added, keep governance clean by pulling back to pending_management
        if ($roleType === 'approver' && $req['status'] === 'pending_it_review') {
            $stPull = $this->db->prepare("UPDATE feature_requisitions SET status = 'pending_management' WHERE id = ?");
            $stPull->bind_param("i", $reqId);
            $stPull->execute();
            $stPull->close();
            $this->addLog($reqId, (int)$ctx['user_id'], 'status_changed', 'Moved to Pending Management due to newly added blocking approver.');
        }

        $uName = $this->getUserName($targetUserId);
        $stageMap = [
            'reporting_boss' => 'Reporting Boss',
            'dept_head'      => 'Department HOD',
            'management'     => 'Higher Management',
            'cross_dept'     => 'Cross-Department',
        ];
        $friendlyStage = $stageMap[$stage] ?? ucwords(str_replace('_', ' ', $stage));
        $this->addLog($reqId, (int)$ctx['user_id'], 'reviewer_added', "Added {$uName} as " . ucfirst($roleType) . " ({$friendlyStage}).");

        return ['ok' => true, 'notify_user_id' => $targetUserId, 'role_type' => $roleType];
    }

    public function removeStakeholder(int $reqId, int $reviewerRowId, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req || !$this->canManageStakeholders($req, $ctx)) {
            return ['ok' => false, 'message' => 'Unauthorized to remove stakeholder.'];
        }

        $st = $this->db->prepare("SELECT * FROM feature_requisition_reviewers WHERE id = ? AND requisition_id = ? LIMIT 1");
        $st->bind_param("ii", $reviewerRowId, $reqId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$row) {
            return ['ok' => false, 'message' => 'Stakeholder entry not found.'];
        }
        if ($row['added_by'] === null && !$ctx['is_super_admin']) {
            return ['ok' => false, 'message' => 'Auto-resolved departmental hierarchy approvers cannot be removed.'];
        }
        if ($row['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Cannot remove a stakeholder who has already acted.'];
        }

        $del = $this->db->prepare("DELETE FROM feature_requisition_reviewers WHERE id = ?");
        $del->bind_param("i", $reviewerRowId);
        $del->execute();
        $del->close();

        $uName = $this->getUserName((int)$row['user_id']);
        $stageMap = [
            'reporting_boss' => 'Reporting Boss',
            'dept_head'      => 'Department HOD',
            'management'     => 'Higher Management',
            'cross_dept'     => 'Cross-Department',
        ];
        $friendlyStage = $stageMap[(string)$row['stage']] ?? ucwords(str_replace('_', ' ', (string)$row['stage']));
        $this->addLog($reqId, (int)$ctx['user_id'], 'reviewer_removed', "Removed {$uName} (" . ucfirst((string)$row['role_type']) . " · {$friendlyStage}).");

        // If we removed the last pending approver in pending_management, advance to pending_it_review
        if ($req['status'] === 'pending_management') {
            $nextInfo = $this->computeNextApprovalState('pending_management', $this->getReviewers($reqId));
            if ($nextInfo['status'] !== 'pending_management') {
                $stUp = $this->db->prepare("UPDATE feature_requisitions SET status = ? WHERE id = ?");
                $stUp->bind_param("si", $nextInfo['status'], $reqId);
                $stUp->execute();
                $stUp->close();
                $this->addLog($reqId, (int)$ctx['user_id'], 'status_changed', 'All remaining approvals satisfied — advanced to Pending IT Review.');
            }
        }

        return ['ok' => true];
    }

    // =========================================================================
    // Inline Editing & Field-Level Immutable Diff Engine
    // =========================================================================

    public function updateFieldsWithDiff(int $reqId, array $input, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        $reviewers = $this->getReviewers($reqId);
        if (!$this->canEditFields($req, $ctx, $reviewers)) {
            return ['ok' => false, 'message' => 'You do not have permission to edit requisition fields (Advisory Reviewers may only comment).'];
        }

        $sanitized = [
            'title'                => trim((string)($input['title'] ?? $req['title'])),
            'target_module'        => trim((string)($input['target_module'] ?? $req['target_module'])),
            'request_type'         => array_key_exists($input['request_type'] ?? '', self::REQUEST_TYPES) ? $input['request_type'] : $req['request_type'],
            'priority'             => array_key_exists($input['priority'] ?? '', self::PRIORITIES) ? $input['priority'] : $req['priority'],
            'current_pain_point'   => trim((string)($input['current_pain_point'] ?? $req['current_pain_point'])),
            'proposed_solution'    => trim((string)($input['proposed_solution'] ?? $req['proposed_solution'])),
            'expected_benefit'     => trim((string)($input['expected_benefit'] ?? $req['expected_benefit'])),
            'affected_departments' => $this->normalizeDeptIdsCsv($input['affected_departments'] ?? $req['affected_departments']),
            'desired_date'         => (!empty($input['desired_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$input['desired_date'])) ? (string)$input['desired_date'] : null,
        ];

        if ($sanitized['title'] === '' || $sanitized['current_pain_point'] === '' || $sanitized['proposed_solution'] === '') {
            return ['ok' => false, 'message' => 'Title, Current Pain Point, and Proposed Solution are required.'];
        }

        // Compute before/after field diff
        $diff = [];
        foreach (array_keys(self::EDITABLE_FIELDS) as $field) {
            $oldVal = (string)($req[$field] ?? '');
            $newVal = (string)($sanitized[$field] ?? '');
            if ($oldVal !== $newVal) {
                $diff[$field] = ['old' => $oldVal, 'new' => $newVal];
            }
        }

        if (empty($diff)) {
            return ['ok' => true, 'changed' => false, 'message' => 'No field changes detected.'];
        }

        $stmt = $this->db->prepare("
            UPDATE feature_requisitions
            SET title = ?, target_module = ?, request_type = ?, priority = ?,
                current_pain_point = ?, proposed_solution = ?, expected_benefit = ?,
                affected_departments = ?, desired_date = ?
            WHERE id = ?
        ");
        $stmt->bind_param(
            "sssssssssi",
            $sanitized['title'], $sanitized['target_module'], $sanitized['request_type'], $sanitized['priority'],
            $sanitized['current_pain_point'], $sanitized['proposed_solution'], $sanitized['expected_benefit'],
            $sanitized['affected_departments'], $sanitized['desired_date'], $reqId
        );
        $stmt->execute();
        $stmt->close();

        $note = trim((string)($input['edit_note'] ?? ''));
        $fieldLabels = array_map(fn($k) => self::EDITABLE_FIELDS[$k] ?? $k, array_keys($diff));
        $logComment = 'Updated fields: ' . implode(', ', $fieldLabels) . ($note !== '' ? ' — ' . $note : '');
        $this->addLog($reqId, (int)$ctx['user_id'], 'edited', $logComment, $diff);

        // Notify requester + active stage participants
        $notifyUsers = $this->collectActiveParticipants($req, $reviewers, $this->getAssignments($reqId));
        return ['ok' => true, 'changed' => true, 'diff' => $diff, 'notify_users' => $notifyUsers];
    }

    public function addComment(int $reqId, string $comment, array $ctx, array $meta = []): array
    {
        $comment = trim($comment);
        $hasAttachments = !empty($meta['attachments']);
        if ($comment === '' && !$hasAttachments) {
            return ['ok' => false, 'message' => 'Please enter a comment or attach a file.'];
        }
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        $reviewers = $this->getReviewers($reqId);
        $assignments = $this->getAssignments($reqId);
        if (!$this->canView($req, $ctx, $reviewers, $assignments)) {
            return ['ok' => false, 'message' => 'Unauthorized to comment on this requisition.'];
        }

        $cleanMeta = [];
        $mentionedIds = [];
        if (!empty($meta['mentions']) && is_array($meta['mentions'])) {
            $cleanMeta['mentions'] = $meta['mentions'];
            foreach ($meta['mentions'] as $m) {
                $mid = (int)($m['id'] ?? 0);
                if ($mid > 0) $mentionedIds[$mid] = $mid;
            }
        }
        if ($hasAttachments) {
            $cleanMeta['attachments'] = $meta['attachments'];
        }

        $this->addLog($reqId, (int)$ctx['user_id'], 'comment', $comment, !empty($cleanMeta) ? $cleanMeta : null);
        $notifyUsers = $this->collectActiveParticipants($req, $reviewers, $assignments);
        return [
            'ok'            => true,
            'notify_users'  => $notifyUsers,
            'mentioned_ids' => array_values($mentionedIds),
        ];
    }

    private function collectActiveParticipants(array $req, array $reviewers, array $assignments): array
    {
        $ids = [(int)$req['requester_user_id']];
        foreach ($reviewers as $rv) {
            $ids[] = (int)$rv['user_id'];
        }
        foreach ($assignments as $as) {
            $ids[] = (int)$as['assigned_user_id'];
        }
        if (in_array($req['status'], ['pending_it_review', 'it_assigned', 'in_development', 'in_uat', 'on_hold'], true)) {
            $ids = array_merge($ids, $this->getItHodUserIds());
        }
        return array_values(array_unique(array_filter($ids)));
    }

    // =========================================================================
    // Phase 3: IT Triage, Team Assignment & 1:1 Master Task V2 (My Work) Sync
    // =========================================================================

    public function saveItTriage(int $reqId, array $triage, array $assignmentsInput, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        if (!$ctx['can_it_triage']) {
            return ['ok' => false, 'message' => 'Only IT & Development HOD can perform IT Review & Assignment.'];
        }
        if ($req['status'] === 'on_hold') {
            return ['ok' => false, 'message' => 'Requisition is currently On Hold. Please resume it before updating IT assignments.'];
        }
        if (!in_array($req['status'], ['pending_it_review', 'it_assigned', 'in_development'], true)) {
            return ['ok' => false, 'message' => 'IT Review & Assignment is only available after approvals are complete.'];
        }

        $complexity = array_key_exists($triage['it_complexity'] ?? '', self::COMPLEXITIES) ? $triage['it_complexity'] : null;
        $targetDate = (!empty($triage['it_target_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$triage['it_target_date'])) ? (string)$triage['it_target_date'] : null;
        $itRemarks  = trim((string)($triage['it_remarks'] ?? ''));

        // Normalize incoming assignments
        $cleanAssigns = [];
        foreach ($assignmentsInput as $row) {
            $aUid = (int)($row['assigned_user_id'] ?? 0);
            $aRole = array_key_exists($row['assignment_role'] ?? '', self::ASSIGNMENT_ROLES) ? $row['assignment_role'] : 'developer';
            $aNote = trim((string)($row['note'] ?? ''));
            $aStatus = in_array($row['status'] ?? '', ['assigned', 'in_progress', 'completed'], true) ? $row['status'] : 'assigned';
            if ($aUid > 0) {
                $key = $aUid . '_' . $aRole;
                $cleanAssigns[$key] = [
                    'assigned_user_id' => $aUid,
                    'assignment_role'  => $aRole,
                    'status'           => $aStatus,
                    'note'             => $aNote,
                ];
            }
        }

        if ($complexity === null && $targetDate === null && $itRemarks === '' && empty($cleanAssigns)) {
            return ['ok' => false, 'message' => 'Please assign at least one IT member or enter scoping details before saving.'];
        }

        // Detect no-op saves to prevent duplicate logs / duplicate notifications on repeated clicks
        $existingAssigns = $this->getAssignments($reqId);
        $existingMap = [];
        foreach ($existingAssigns as $ea) {
            $k = (int)$ea['assigned_user_id'] . '_' . $ea['assignment_role'];
            $existingMap[$k] = [
                'assigned_user_id' => (int)$ea['assigned_user_id'],
                'assignment_role'  => (string)$ea['assignment_role'],
                'status'           => (string)$ea['status'],
                'note'             => trim((string)($ea['note'] ?? '')),
            ];
        }
        ksort($existingMap);
        $incomingSorted = $cleanAssigns;
        ksort($incomingSorted);

        $sameMeta = ((string)($req['it_complexity'] ?? '') === (string)($complexity ?? ''))
            && ((string)($req['it_target_date'] ?? '') === (string)($targetDate ?? ''))
            && (trim((string)($req['it_remarks'] ?? '')) === $itRemarks);
        $sameAssigns = ($existingMap === $incomingSorted);
        $needsAutoTask = (!empty($cleanAssigns) && (empty($req['linked_task_id']) || empty($req['task_v2_id'])));

        if ($sameMeta && $sameAssigns && !$needsAutoTask) {
            return ['ok' => true, 'changed' => false, 'message' => 'No changes detected in IT Review & Assignment.'];
        }

        $this->db->begin_transaction();
        try {
            $oldStatus = (string)$req['status'];
            $newStatus = $oldStatus;

            if ($oldStatus === 'pending_it_review' && (!empty($cleanAssigns) || $complexity !== null)) {
                $newStatus = 'it_assigned';
            }

            $stUp = $this->db->prepare("
                UPDATE feature_requisitions
                SET it_complexity = ?, it_target_date = ?, it_remarks = ?, status = ?
                WHERE id = ?
            ");
            $stUp->bind_param("ssssi", $complexity, $targetDate, $itRemarks, $newStatus, $reqId);
            $stUp->execute();
            $stUp->close();

            $existingUserIds = array_map(fn($r) => (int)$r['assigned_user_id'], $existingAssigns);

            // Replace assignment rows cleanly
            $stDel = $this->db->prepare("DELETE FROM feature_requisition_assignments WHERE requisition_id = ?");
            $stDel->bind_param("i", $reqId);
            $stDel->execute();
            $stDel->close();

            $newAssigneeUserIds = [];
            if (!empty($cleanAssigns)) {
                $stIns = $this->db->prepare("
                    INSERT INTO feature_requisition_assignments (requisition_id, assigned_user_id, assignment_role, status, note, assigned_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $actorId = (int)$ctx['user_id'];
                foreach ($cleanAssigns as $ca) {
                    $stIns->bind_param("iisssi", $reqId, $ca['assigned_user_id'], $ca['assignment_role'], $ca['status'], $ca['note'], $actorId);
                    $stIns->execute();
                    if (!in_array($ca['assigned_user_id'], $existingUserIds, true)) {
                        $newAssigneeUserIds[] = $ca['assigned_user_id'];
                    }
                }
                $stIns->close();
            }

            // If Master Task V2 already exists, sync collaborators & reviewers automatically!
            if (!empty($req['linked_task_id'])) {
                $this->syncAssigneesToLinkedTask((int)$req['linked_task_id'], array_values($cleanAssigns), $targetDate);
            }

            $summaryParts = [];
            if ($complexity) $summaryParts[] = 'Complexity: ' . (self::COMPLEXITY_SHORT[$complexity] ?? $complexity);
            if ($targetDate) $summaryParts[] = 'Target: ' . date('d M Y', strtotime($targetDate));
            $summaryParts[] = count($cleanAssigns) . ' IT member(s) assigned';
            $this->addLog($reqId, (int)$ctx['user_id'], 'it_assigned', 'IT Review & Assignment updated — ' . implode(' | ', $summaryParts));

            $this->db->commit();
            return [
                'ok'               => true,
                'changed'          => true,
                'new_status'       => $newStatus,
                'notify_assignees' => array_values(array_unique($newAssigneeUserIds)),
                'notify_requester' => (int)$req['requester_user_id'],
            ];
        } catch (\Throwable $e) {
            $this->db->rollback();
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function updateAssignmentStatus(int $reqId, int $assignmentId, string $newStatus, array $ctx): array
    {
        if (!in_array($newStatus, ['assigned', 'in_progress', 'completed'], true)) {
            return ['ok' => false, 'message' => 'Invalid assignment status.'];
        }
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        $assignments = $this->getAssignments($reqId);
        $targetRow = null;
        foreach ($assignments as $a) {
            if ((int)$a['id'] === $assignmentId) {
                $targetRow = $a;
                break;
            }
        }
        if (!$targetRow) {
            return ['ok' => false, 'message' => 'Assignment record not found.'];
        }
        $uid = (int)$ctx['user_id'];
        if ((int)$targetRow['assigned_user_id'] !== $uid && !$ctx['can_it_triage'] && !$this->isAssignedItTeamLead($ctx, $assignments)) {
            return ['ok' => false, 'message' => 'Unauthorized to update this assignment.'];
        }

        $st = $this->db->prepare("UPDATE feature_requisition_assignments SET status = ? WHERE id = ?");
        $st->bind_param("si", $newStatus, $assignmentId);
        $st->execute();
        $st->close();

        $this->addLog($reqId, $uid, 'status_changed', "IT assignment ({$targetRow['assignee_name']} — {$targetRow['assignment_role']}) updated to " . ucwords(str_replace('_', ' ', $newStatus)) . '.');
        return ['ok' => true];
    }

    /**
     * One-Click Master Task Creation inside My Work (tasks table) — 1 Requisition = 1 Master Task.
     */
    public function createLinkedMasterTask(int $reqId, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        $assignments = $this->getAssignments($reqId);
        if (!$ctx['can_it_triage'] && !$this->isAssignedItTeamLead($ctx, $assignments)) {
            return ['ok' => false, 'message' => 'Only IT HOD can create the linked My Work Task.'];
        }
        if (!in_array($req['status'], ['pending_it_review', 'it_assigned', 'in_development'], true)) {
            return ['ok' => false, 'message' => 'Linked My Work Task can only be created during active IT Review & Assignment or Development (not while On Hold).'];
        }
        if (!empty($req['linked_task_id']) && !empty($req['task_v2_id'])) {
            return ['ok' => false, 'message' => 'A My Work Task (T-' . (int)$req['linked_task_id'] . ') is already linked to this requisition.'];
        }
        if (empty($assignments)) {
            return ['ok' => false, 'message' => 'Please assign at least one IT team member before creating the My Work Task.'];
        }

        $actorId = (int)$ctx['user_id'];
        [$primaryUserId, $collaboratorIds, $reviewerIds] = $this->partitionItAssigneesForMyWork($assignments, $actorId);

        $itHods = $this->getItHodUserIds();
        $approverId = $ctx['is_it_hod'] ? $actorId : (!empty($itHods) ? $itHods[0] : $actorId);

        // CC Requester + Dept HOD(s) so they have read visibility in My Work taskDetail()
        $ccIds = [(int)$req['requester_user_id']];
        foreach ($this->getDeptHodUserIds(!empty($req['department_id']) ? (int)$req['department_id'] : null) as $hid) {
            $ccIds[] = $hid;
        }
        $ccIds = array_values(array_unique(array_diff(array_filter($ccIds), [$primaryUserId, $actorId])));

        $title = mb_substr("[{$req['req_code']}] {$req['title']}", 0, 250, 'UTF-8');
        $expectedOutput = "Target Module: {$req['target_module']}" . (trim((string)($req['expected_benefit'] ?? '')) !== '' ? "\nExpected Business Benefit: {$req['expected_benefit']}" : '');

        $attachments = $this->getAttachments($reqId);
        $base = $GLOBALS['base_url'] ?? '';
        $reqUrl = $base . '/feature-requisitions/' . $reqId;
        $descParts = [
            "Feature Requisition: {$req['req_code']} ({$reqUrl})",
            "Target Module: {$req['target_module']} | Complexity: " . (!empty($req['it_complexity']) ? (self::COMPLEXITY_SHORT[$req['it_complexity']] ?? $req['it_complexity']) : 'TBD'),
            "Current Pain Point: {$req['current_pain_point']}",
            "Proposed Solution: {$req['proposed_solution']}",
        ];
        if (!empty($req['it_remarks'])) {
            $descParts[] = "IT Technical Remarks: {$req['it_remarks']}";
        }
        if (!empty($attachments)) {
            $attNames = array_map(fn($a) => $a['file_name'], $attachments);
            $descParts[] = "Requisition Attachments (" . count($attNames) . "): " . implode(', ', $attNames);
        }
        $description = implode("\n\n", $descParts);

        // Build My Work checklist_data JSON so developers can tick milestones and drive live progress %
        $checklistData = json_encode([
            ['id' => 1, 'text' => 'Technical scoping & architecture confirmation (' . $req['req_code'] . ')', 'completed' => false],
            ['id' => 2, 'text' => 'Core feature implementation & integration', 'completed' => false],
            ['id' => 3, 'text' => 'Internal QA & code review', 'completed' => false],
            ['id' => 4, 'text' => 'Deploy to staging & hand off for HOD UAT sign-off', 'completed' => false],
        ], JSON_UNESCAPED_UNICODE);

        // Map priority: critical -> urgent for My Work tasks ENUM('low','medium','high','urgent')
        $taskPriority = ($req['priority'] === 'critical') ? 'urgent' : (in_array($req['priority'], ['low', 'medium', 'high'], true) ? $req['priority'] : 'medium');
        $startDate = date('Y-m-d');
        $deadlineDate = $req['it_target_date'] ?: ($req['desired_date'] ?: null);
        $deadline = $deadlineDate ? ($deadlineDate . ' 18:00:00') : null;

        $mentionedJson    = !empty($reviewerIds) ? json_encode($reviewerIds) : null;
        $ccJson           = !empty($ccIds) ? json_encode($ccIds) : null;
        $collaboratorJson = !empty($collaboratorIds) ? json_encode($collaboratorIds) : null;

        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO tasks (
                    title, expected_output, user_id, assigned_by,
                    description, checklist_data, start_date, deadline, priority,
                    status, progress, employee_accept, approval_status,
                    mentioned_user_ids, approver_id, cc_user_ids, collaborator_user_ids,
                    is_recurring, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, 0, 'none', ?, ?, ?, ?, 0, NOW())
            ");
            if (!$stmt) {
                throw new \RuntimeException('Failed to prepare Master Task insert: ' . $this->db->error);
            }
            $stmt->bind_param(
                "ssiissssssiss",
                $title, $expectedOutput, $primaryUserId, $actorId,
                $description, $checklistData, $startDate, $deadline, $taskPriority,
                $mentionedJson, $approverId, $ccJson, $collaboratorJson
            );
            if (!$stmt->execute()) {
                throw new \RuntimeException('Failed to create My Work Master Task: ' . $stmt->error);
            }
            $taskId = (int)$stmt->insert_id;
            $stmt->close();

            // Log system entry in My Work task_activities table (if table exists)
            $stAct = @$this->db->prepare("
                INSERT INTO task_activities (task_id, user_id, type, activity, created_at)
                VALUES (?, ?, 'system', ?, NOW())
            ");
            if ($stAct) {
                $actText = "My Work Task created from Feature Requisition {$req['req_code']}: {$req['title']}";
                $stAct->bind_param("iis", $taskId, $actorId, $actText);
                $stAct->execute();
                $stAct->close();
            }

            // Link task_id on feature_requisitions and advance to in_development if still in triage/assigned
            $newStatus = in_array($req['status'], ['pending_it_review', 'it_assigned'], true) ? 'in_development' : $req['status'];
            $stLink = $this->db->prepare("UPDATE feature_requisitions SET linked_task_id = ?, status = ? WHERE id = ?");
            $stLink->bind_param("isi", $taskId, $newStatus, $reqId);
            $stLink->execute();
            $stLink->close();

            $this->addLog($reqId, $actorId, 'task_linked', "Created and linked My Work Task T-{$taskId}.");

            $this->db->commit();
            return [
                'ok'               => true,
                'task_id'          => $taskId,
                'task_title'       => $title,
                'primary_user_id'  => $primaryUserId,
                'collaborator_ids' => $collaboratorIds,
                'reviewer_ids'     => $reviewerIds,
                'new_status'       => $newStatus,
            ];
        } catch (\Throwable $e) {
            $this->db->rollback();
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function partitionItAssigneesForMyWork(array $assignments, int $fallbackUserId): array
    {
        $primaryUserId = 0;
        foreach (['developer', 'ui_ux', 'qa_reviewer', 'reviewer'] as $rolePriority) {
            foreach ($assignments as $a) {
                if ($a['assignment_role'] === $rolePriority) {
                    $primaryUserId = (int)$a['assigned_user_id'];
                    break 2;
                }
            }
        }
        if ($primaryUserId <= 0) {
            $primaryUserId = $fallbackUserId;
        }

        $collaboratorIds = [];
        $reviewerIds = [];
        foreach ($assignments as $a) {
            $uid = (int)$a['assigned_user_id'];
            if ($uid <= 0 || $uid === $primaryUserId) {
                continue;
            }
            if (in_array($a['assignment_role'], ['qa_reviewer', 'reviewer'], true)) {
                $reviewerIds[$uid] = $uid;
            } else {
                $collaboratorIds[$uid] = $uid;
            }
        }

        return [$primaryUserId, array_values($collaboratorIds), array_values($reviewerIds)];
    }

    private function syncAssigneesToLinkedTask(int $taskId, array $assignments, ?string $targetDate): void
    {
        if ($taskId <= 0 || empty($assignments)) {
            return;
        }
        $stChk = $this->db->prepare("SELECT id, user_id FROM tasks WHERE id = ? LIMIT 1");
        if (!$stChk) {
            return;
        }
        $stChk->bind_param("i", $taskId);
        $stChk->execute();
        $tRow = $stChk->get_result()->fetch_assoc();
        $stChk->close();
        if (!$tRow) {
            return;
        }

        $primaryUserId = (int)$tRow['user_id'];
        $collaboratorIds = [];
        $reviewerIds = [];
        foreach ($assignments as $a) {
            $uid = (int)$a['assigned_user_id'];
            if ($uid <= 0 || $uid === $primaryUserId) {
                continue;
            }
            if (in_array($a['assignment_role'], ['qa_reviewer', 'reviewer'], true)) {
                $reviewerIds[$uid] = $uid;
            } else {
                $collaboratorIds[$uid] = $uid;
            }
        }
        $collabJson = !empty($collaboratorIds) ? json_encode(array_values($collaboratorIds)) : null;
        $revJson = !empty($reviewerIds) ? json_encode(array_values($reviewerIds)) : null;

        if ($targetDate) {
            $deadline = $targetDate . ' 18:00:00';
            $stUp = $this->db->prepare("UPDATE tasks SET collaborator_user_ids = ?, mentioned_user_ids = ?, deadline = ? WHERE id = ?");
            $stUp->bind_param("sssi", $collabJson, $revJson, $deadline, $taskId);
        } else {
            $stUp = $this->db->prepare("UPDATE tasks SET collaborator_user_ids = ?, mentioned_user_ids = ? WHERE id = ?");
            $stUp->bind_param("ssi", $collabJson, $revJson, $taskId);
        }
        $stUp->execute();
        $stUp->close();
    }

    // =========================================================================
    // Phase 4: Lifecycle Transitions, HOD UAT Sign-Off & Gap Loopback
    // =========================================================================

    public function changeDeliveryStatus(int $reqId, string $targetStatus, string $note, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        $assignments = $this->getAssignments($reqId);
        $oldStatus = (string)$req['status'];
        $note = trim($note);
        $uid = (int)$ctx['user_id'];

        // Handle Resume from on_hold
        if ($targetStatus === 'resume') {
            if ($oldStatus !== 'on_hold') {
                return ['ok' => false, 'message' => 'Requisition is not on hold.'];
            }
            if (!$ctx['can_it_triage']) {
                return ['ok' => false, 'message' => 'Only IT HOD can resume an On Hold requisition.'];
            }
            $resumeTo = (string)($req['previous_status'] ?? 'pending_it_review');
            if (!in_array($resumeTo, ['pending_it_review', 'it_assigned', 'in_development'], true)) {
                $resumeTo = 'pending_it_review';
            }
            $st = $this->db->prepare("UPDATE feature_requisitions SET status = ?, previous_status = NULL WHERE id = ?");
            $st->bind_param("si", $resumeTo, $reqId);
            $st->execute();
            $st->close();
            $this->addLog($reqId, $uid, 'status_changed', 'Resumed from On Hold to ' . $this->statusLabel($resumeTo) . ($note !== '' ? " — {$note}" : ''));
            return ['ok' => true, 'new_status' => $resumeTo, 'notify_users' => [(int)$req['requester_user_id']]];
        }

        if (!$this->isValidTransition($oldStatus, $targetStatus)) {
            return ['ok' => false, 'message' => "Invalid status transition from {$oldStatus} to {$targetStatus}."];
        }

        // Strict RBAC per transition
        if ($targetStatus === 'cancelled') {
            if (!$this->canCancel($req, $ctx)) {
                return ['ok' => false, 'message' => 'Only the creator can cancel this requisition before HOD approval.'];
            }
        } elseif ($targetStatus === 'closed') {
            if (!$this->canCloseDeployed($req, $ctx)) {
                return ['ok' => false, 'message' => 'Only IT HOD, Dept HOD, or Management can formally close a deployed requisition.'];
            }
        } elseif ($targetStatus === 'in_uat') {
            if (!$ctx['can_it_triage'] && !$this->isAssignedItTeamLead($ctx, $assignments)) {
                return ['ok' => false, 'message' => 'Only IT HOD can move work to UAT.'];
            }
        } elseif (in_array($targetStatus, ['in_development', 'on_hold', 'rejected'], true)) {
            if (!$ctx['can_it_triage'] && !($targetStatus === 'in_development' && $this->isAssignedItTeamLead($ctx, $assignments))) {
                return ['ok' => false, 'message' => 'Only IT HOD can perform this transition.'];
            }
            if (in_array($targetStatus, ['rejected', 'on_hold'], true) && $note === '') {
                return ['ok' => false, 'message' => 'A mandatory reason/note is required.'];
            }
        } else {
            return ['ok' => false, 'message' => 'Use the dedicated approval/UAT endpoints for this transition.'];
        }

        $prevToStore = ($targetStatus === 'on_hold') ? $oldStatus : null;
        $st = $this->db->prepare("UPDATE feature_requisitions SET status = ?, previous_status = ? WHERE id = ?");
        $st->bind_param("ssi", $targetStatus, $prevToStore, $reqId);
        $st->execute();
        $st->close();

        $actionLog = ($targetStatus === 'rejected') ? 'rejected' : (($targetStatus === 'cancelled') ? 'cancelled' : 'status_changed');
        $logMsg = 'Status changed: ' . $this->statusLabel($oldStatus) . ' → ' . $this->statusLabel($targetStatus) . ($note !== '' ? " — {$note}" : '');
        $this->addLog($reqId, $uid, $actionLog, $logMsg);

        $notifyUsers = [(int)$req['requester_user_id']];
        if ($targetStatus === 'in_uat') {
            $notifyUsers = array_merge($notifyUsers, $this->getDeptHodUserIds(!empty($req['department_id']) ? (int)$req['department_id'] : null));
        } elseif ($targetStatus === 'closed') {
            foreach ($assignments as $a) {
                $notifyUsers[] = (int)$a['assigned_user_id'];
            }
        }

        return [
            'ok'           => true,
            'new_status'   => $targetStatus,
            'notify_users' => array_values(array_unique(array_filter($notifyUsers))),
        ];
    }

    /**
     * HOD UAT Sign-Off (Decision #2: HOD approval confirms UAT -> deployed).
     */
    public function confirmUatSignOff(int $reqId, string $note, array $ctx): array
    {
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        if (!$this->canConfirmUat($req, $ctx)) {
            return ['ok' => false, 'message' => 'Only the Department HOD can confirm UAT sign-off for this requisition.'];
        }

        $uid = (int)$ctx['user_id'];
        $note = trim($note);
        $st = $this->db->prepare("
            UPDATE feature_requisitions
            SET status = 'deployed', uat_signed_off_by = ?, uat_signed_off_at = NOW()
            WHERE id = ?
        ");
        $st->bind_param("ii", $uid, $reqId);
        $st->execute();
        $st->close();

        $this->addLog($reqId, $uid, 'uat_signed_off', 'HOD UAT Sign-Off confirmed — marked as Deployed.' . ($note !== '' ? " Note: {$note}" : ''));

        $notifyUsers = array_merge([(int)$req['requester_user_id']], $this->getItHodUserIds());
        foreach ($this->getAssignments($reqId) as $a) {
            $notifyUsers[] = (int)$a['assigned_user_id'];
        }
        return ['ok' => true, 'new_status' => 'deployed', 'notify_users' => array_values(array_unique(array_filter($notifyUsers)))];
    }

    public function reportUatGap(int $reqId, string $gapNote, array $ctx): array
    {
        $gapNote = trim($gapNote);
        if ($gapNote === '') {
            return ['ok' => false, 'message' => 'Please describe the UAT gap or defect before sending back to IT.'];
        }
        $req = $this->findById($reqId);
        if (!$req) {
            return ['ok' => false, 'message' => 'Requisition not found.'];
        }
        if (!$this->canReportUatGap($req, $ctx)) {
            return ['ok' => false, 'message' => 'Only the Requester or Department HOD can report UAT gaps.'];
        }

        $uid = (int)$ctx['user_id'];
        $st = $this->db->prepare("UPDATE feature_requisitions SET status = 'in_development' WHERE id = ?");
        $st->bind_param("i", $reqId);
        $st->execute();
        $st->close();

        $this->addLog($reqId, $uid, 'uat_gap_reported', $gapNote);

        $notifyUsers = $this->getItHodUserIds();
        foreach ($this->getAssignments($reqId) as $a) {
            $notifyUsers[] = (int)$a['assigned_user_id'];
        }
        $notifyUsers[] = (int)$req['requester_user_id'];
        return ['ok' => true, 'new_status' => 'in_development', 'notify_users' => array_values(array_unique(array_filter($notifyUsers)))];
    }

    // =========================================================================
    // Dashboard Queries, Tabs, KPIs & Sidebar Live Badge
    // =========================================================================

    private function buildVisibilityWhere(array $ctx): array
    {
        if ($ctx['is_management'] || $ctx['can_it_triage']) {
            return ['1=1', '', []];
        }
        $uid = (int)$ctx['user_id'];
        $clauses = [
            "fr.requester_user_id = ?",
            "EXISTS (SELECT 1 FROM feature_requisition_reviewers rv WHERE rv.requisition_id = fr.id AND rv.user_id = ?)",
            "EXISTS (SELECT 1 FROM feature_requisition_assignments asg WHERE asg.requisition_id = fr.id AND asg.assigned_user_id = ?)",
        ];
        $types = 'iii';
        $params = [$uid, $uid, $uid];

        if ($ctx['is_dept_head'] && $ctx['department_id']) {
            $clauses[] = "fr.department_id = ?";
            $types .= 'i';
            $params[] = (int)$ctx['department_id'];
        }
        if (!empty($ctx['direct_report_ids'])) {
            $in = implode(',', array_map('intval', $ctx['direct_report_ids']));
            $clauses[] = "fr.requester_user_id IN ({$in})";
        }
        return ['(' . implode(' OR ', $clauses) . ')', $types, $params];
    }

    private function buildNeedsActionWhere(array $ctx): array
    {
        $uid = (int)$ctx['user_id'];
        $parts = [
            // Blocking approver in the active stage
            "EXISTS (
                SELECT 1 FROM feature_requisition_reviewers rv
                WHERE rv.requisition_id = fr.id
                  AND rv.user_id = ?
                  AND rv.role_type = 'approver'
                  AND rv.status = 'pending'
                  AND (
                      (fr.status = 'pending_boss' AND rv.stage = 'reporting_boss') OR
                      (fr.status = 'pending_hod' AND rv.stage = 'dept_head') OR
                      (fr.status = 'pending_management' AND rv.stage IN ('management', 'cross_dept'))
                  )
            )",
            // Advisory reviewer pending review on active requisition
            "(fr.status NOT IN ('draft','closed','rejected','cancelled') AND EXISTS (
                SELECT 1 FROM feature_requisition_reviewers rv2
                WHERE rv2.requisition_id = fr.id AND rv2.user_id = ? AND rv2.role_type = 'reviewer' AND rv2.status = 'pending'
            ))",
            // Creator needs to revise changes_requested
            "(fr.requester_user_id = ? AND fr.status = 'changes_requested')",
            // IT Assignee working on active assignment
            "(fr.status IN ('it_assigned','in_development') AND EXISTS (
                SELECT 1 FROM feature_requisition_assignments asg
                WHERE asg.requisition_id = fr.id AND asg.assigned_user_id = ? AND asg.status != 'completed'
            ))",
        ];
        $types = 'iiii';
        $params = [$uid, $uid, $uid, $uid];

        // IT HOD triage queue
        if ($ctx['can_it_triage']) {
            $parts[] = "fr.status = 'pending_it_review'";
        }
        // Dept HOD UAT sign-off pending
        if ($ctx['is_dept_head'] && $ctx['department_id']) {
            $parts[] = "(fr.status = 'in_uat' AND fr.department_id = ?)";
            $types .= 'i';
            $params[] = (int)$ctx['department_id'];
        }

        return ['(' . implode(' OR ', $parts) . ')', $types, $params];
    }

    public function getActionableBadgeCount(int $userId, ?array $sessionUser = null): int
    {
        if ($userId <= 0 || !$this->tablesExist()) {
            return 0;
        }
        try {
            $ctx = $this->getUserContext($userId, $sessionUser);
            [$where, $types, $params] = $this->buildNeedsActionWhere($ctx);
            $stmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM feature_requisitions fr WHERE {$where}");
            if (!$stmt) {
                return 0;
            }
            if ($types !== '') {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $cnt = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
            return $cnt;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getDashboardData(array $ctx, string $tab, array $filters = [], int $page = 1, int $perPage = 20, bool $exportAll = false): array
    {
        [$visSql, $visTypes, $visParams] = $this->buildVisibilityWhere($ctx);
        [$actSql, $actTypes, $actParams] = $this->buildNeedsActionWhere($ctx);

        // 1. KPI Summary across visible scope
        $kpis = [
            'total'            => 0,
            'pending_approval' => 0,
            'it_queue'         => 0,
            'in_development'   => 0,
            'in_uat'           => 0,
            'deployed'         => 0,
            'avg_turnaround'   => 0.0,
        ];
        $stKpi = $this->db->prepare("
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(fr.status IN ('pending_boss','pending_hod','pending_management','changes_requested')), 0) AS pending_approval,
                COALESCE(SUM(fr.status IN ('pending_it_review','it_assigned')), 0) AS it_queue,
                COALESCE(SUM(fr.status = 'in_development'), 0) AS in_development,
                COALESCE(SUM(fr.status = 'in_uat'), 0) AS in_uat,
                COALESCE(SUM(fr.status IN ('deployed','closed')), 0) AS deployed,
                ROUND(AVG(CASE WHEN fr.status IN ('deployed','closed') THEN TIMESTAMPDIFF(HOUR, fr.created_at, COALESCE(fr.uat_signed_off_at, fr.updated_at)) / 24.0 END), 1) AS avg_turnaround
            FROM feature_requisitions fr
            WHERE {$visSql} AND fr.status != 'cancelled'
        ");
        if ($stKpi) {
            if ($visTypes !== '') {
                $stKpi->bind_param($visTypes, ...$visParams);
            }
            $stKpi->execute();
            $kRow = $stKpi->get_result()->fetch_assoc();
            $stKpi->close();
            if ($kRow) {
                $kpis = [
                    'total'            => (int)$kRow['total'],
                    'pending_approval' => (int)$kRow['pending_approval'],
                    'it_queue'         => (int)$kRow['it_queue'],
                    'in_development'   => (int)$kRow['in_development'],
                    'in_uat'           => (int)$kRow['in_uat'],
                    'deployed'         => (int)$kRow['deployed'],
                    'avg_turnaround'   => $kRow['avg_turnaround'] !== null ? (float)$kRow['avg_turnaround'] : 0.0,
                ];
            }
        }

        // 2. Tab counts
        $uid = (int)$ctx['user_id'];
        $tabCounts = [
            'needs_action'  => $this->countWhere($actSql, $actTypes, $actParams),
            'my_requests'   => $this->countWhere("fr.requester_user_id = ?", 'i', [$uid]),
            'my_department' => ($ctx['department_id'] ? $this->countWhere("({$visSql}) AND fr.department_id = ?", $visTypes . 'i', array_merge($visParams, [(int)$ctx['department_id']])) : 0),
            'it_queue'      => ($ctx['can_it_triage'] || $ctx['is_it_member'] || $ctx['is_management'])
                ? $this->countWhere("({$visSql}) AND fr.status IN ('pending_it_review','it_assigned','in_development','in_uat','on_hold')", $visTypes, $visParams)
                : 0,
            'all'           => $this->countWhere($visSql, $visTypes, $visParams),
        ];

        // 3. Active tab base condition
        $where = [$visSql];
        $types = $visTypes;
        $params = $visParams;

        if ($tab === 'needs_action') {
            $where[] = $actSql;
            $types  .= $actTypes;
            $params  = array_merge($params, $actParams);
        } elseif ($tab === 'my_requests') {
            $where[] = "fr.requester_user_id = ?";
            $types  .= 'i';
            $params[] = $uid;
        } elseif ($tab === 'my_department' && $ctx['department_id']) {
            $where[] = "fr.department_id = ?";
            $types  .= 'i';
            $params[] = (int)$ctx['department_id'];
        } elseif ($tab === 'it_queue') {
            $where[] = "fr.status IN ('pending_it_review','it_assigned','in_development','in_uat','on_hold')";
        }

        // 4. Filters
        $search = trim((string)($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(fr.req_code LIKE ? OR fr.title LIKE ? OR fr.target_module LIKE ? OR u_req.full_name LIKE ?)";
            $types .= 'ssss';
            array_push($params, $like, $like, $like, $like);
        }
        $statusFilter = trim((string)($filters['status'] ?? ''));
        if ($statusFilter !== '' && isset(self::STATUS_META[$statusFilter])) {
            $where[] = "fr.status = ?";
            $types .= 's';
            $params[] = $statusFilter;
        }
        $priorityFilter = trim((string)($filters['priority'] ?? ''));
        if ($priorityFilter !== '' && isset(self::PRIORITIES[$priorityFilter])) {
            $where[] = "fr.priority = ?";
            $types .= 's';
            $params[] = $priorityFilter;
        }
        $moduleFilter = trim((string)($filters['target_module'] ?? ''));
        if ($moduleFilter !== '') {
            $where[] = "fr.target_module = ?";
            $types .= 's';
            $params[] = $moduleFilter;
        }
        $deptFilter = (int)($filters['department_id'] ?? 0);
        if ($deptFilter > 0) {
            $where[] = "fr.department_id = ?";
            $types .= 'i';
            $params[] = $deptFilter;
        }
        $dateFrom = trim((string)($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = "DATE(fr.created_at) >= ?";
            $types .= 's';
            $params[] = $dateFrom;
        }
        $dateTo = trim((string)($filters['date_to'] ?? ''));
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = "DATE(fr.created_at) <= ?";
            $types .= 's';
            $params[] = $dateTo;
        }

        $whereSql = implode(' AND ', $where);

        // Total matching count
        $stCnt = $this->db->prepare("
            SELECT COUNT(*) AS cnt
            FROM feature_requisitions fr
            LEFT JOIN users u_req ON u_req.id = fr.requester_user_id
            WHERE {$whereSql}
        ");
        $totalFiltered = 0;
        if ($stCnt) {
            if ($types !== '') {
                $stCnt->bind_param($types, ...$params);
            }
            $stCnt->execute();
            $totalFiltered = (int)($stCnt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stCnt->close();
        }

        $page = max(1, $page);
        $perPage = max(5, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        $limitSql = $exportAll ? "LIMIT 2000" : "LIMIT ? OFFSET ?";

        $sql = "
            SELECT fr.*,
                   u_req.full_name AS requester_name,
                   COALESCE(
                       d.name,
                       (SELECT d2.name
                        FROM employees e2
                        LEFT JOIN designations des2 ON des2.id = COALESCE(NULLIF(e2.designation_id, 0), u_req.designation_id)
                        LEFT JOIN departments d2 ON d2.id = COALESCE(NULLIF(e2.department_id, 0), NULLIF(des2.department_id, 0))
                        WHERE (e2.user_id = u_req.id OR (u_req.employee_id IS NOT NULL AND u_req.employee_id > 0 AND e2.id = u_req.employee_id))
                          AND e2.deleted_at IS NULL
                        ORDER BY (e2.user_id = u_req.id) DESC
                        LIMIT 1),
                       d_des.name
                   ) AS department_name,
                   t.status AS task_v2_status,
                   t.progress AS task_v2_progress,
                   (SELECT COUNT(*) FROM feature_requisition_attachments att WHERE att.requisition_id = fr.id) AS attachment_count,
                   (SELECT GROUP_CONCAT(u2.full_name SEPARATOR ', ')
                    FROM feature_requisition_assignments a2
                    JOIN users u2 ON u2.id = a2.assigned_user_id
                    WHERE a2.requisition_id = fr.id) AS it_assignees_names
            FROM feature_requisitions fr
            LEFT JOIN users u_req ON u_req.id = fr.requester_user_id
            LEFT JOIN departments d ON d.id = fr.department_id
            LEFT JOIN designations des_req ON des_req.id = u_req.designation_id
            LEFT JOIN departments d_des ON d_des.id = des_req.department_id
            LEFT JOIN tasks t ON t.id = fr.linked_task_id
            WHERE {$whereSql}
            ORDER BY FIELD(fr.priority, 'critical', 'high', 'medium', 'low'), fr.updated_at DESC, fr.id DESC
            {$limitSql}
        ";
        $stRows = $this->db->prepare($sql);
        $items = [];
        if ($stRows) {
            if ($exportAll) {
                if ($types !== '') {
                    $stRows->bind_param($types, ...$params);
                }
            } else {
                $qTypes = $types . 'ii';
                $qParams = array_merge($params, [$perPage, $offset]);
                $stRows->bind_param($qTypes, ...$qParams);
            }
            $stRows->execute();
            $items = $stRows->get_result()->fetch_all(MYSQLI_ASSOC);
            $stRows->close();
        }

        return [
            'kpis'           => $kpis,
            'tab_counts'     => $tabCounts,
            'items'          => $items,
            'total_filtered' => $totalFiltered,
            'page'           => $page,
            'per_page'       => $perPage,
            'total_pages'    => max(1, (int)ceil($totalFiltered / $perPage)),
        ];
    }

    private function countWhere(string $whereSql, string $types, array $params): int
    {
        $st = $this->db->prepare("SELECT COUNT(*) AS cnt FROM feature_requisitions fr WHERE {$whereSql}");
        if (!$st) {
            return 0;
        }
        if ($types !== '') {
            $st->bind_param($types, ...$params);
        }
        $st->execute();
        $cnt = (int)($st->get_result()->fetch_assoc()['cnt'] ?? 0);
        $st->close();
        return $cnt;
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    public function statusLabel(string $status): string
    {
        return self::STATUS_META[$status]['label'] ?? ucwords(str_replace('_', ' ', $status));
    }

    public function getUserName(int $userId): string
    {
        $st = $this->db->prepare("SELECT full_name FROM users WHERE id = ? LIMIT 1");
        if (!$st) {
            return 'User #' . $userId;
        }
        $st->bind_param("i", $userId);
        $st->execute();
        $name = $st->get_result()->fetch_assoc()['full_name'] ?? ('User #' . $userId);
        $st->close();
        return (string)$name;
    }

    private function normalizeDeptIdsCsv($raw): ?string
    {
        if (is_array($raw)) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $raw), fn($v) => $v > 0)));
            return !empty($ids) ? implode(',', $ids) : null;
        }
        $str = trim((string)$raw);
        if ($str === '') {
            return null;
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $str)), fn($v) => $v > 0)));
        return !empty($ids) ? implode(',', $ids) : null;
    }

    public function resolveDepartmentNames(?string $csvIds): array
    {
        if (!$csvIds) {
            return [];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $csvIds)), fn($v) => $v > 0)));
        if (empty($ids)) {
            return [];
        }
        $in = implode(',', $ids);
        $res = @$this->db->query("SELECT id, name FROM departments WHERE id IN ({$in}) ORDER BY name ASC");
        $names = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $names[(int)$r['id']] = $r['name'];
            }
        }
        return $names;
    }
}
