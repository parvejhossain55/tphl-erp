<?php
require_once __DIR__ . '/ImageUploader.php';
function uploadImage($input, $module = 'general', $mode = 'original', $width = 300, $height = 300)
{
    return ImageUploader::upload($input, $module, $mode, $width, $height);
}


function getImage($module, $filename)
{
    return ImageUploader::get($module, $filename);
}

/**
 * Return a project image URL with a proper project placeholder fallback.
 * Use this instead of getImage() for project images.
 *
 * @param string|null $filename  Stored filename from projects table
 * @return array ['url' => string, 'missing' => bool]
 */
function getProjectImage($filename)
{
    return ImageUploader::getProject($filename);
}


/**
 * Upload a document/file (PDF, images) without resizing.
 *
 * @param string $input     HTML file input name
 * @param string $module    Folder name inside public/uploads/  (e.g. 'budget_extends')
 * @return string|null      Saved filename on success, null on failure / no file
 */
function uploadFile($input, $module = 'general')
{
    return ImageUploader::uploadFile($input, $module);
}


/**
 * Return a public URL for a file uploaded via uploadFile().
 *
 * @param string $module    Folder name (same as used in uploadFile)
 * @param string|null $filename
 * @return string|null
 */
function getFileUrl($module, $filename)
{
    return ImageUploader::getFileUrl($module, $filename);
}


function paginateLinksSecondary($route, $currentPage, $totalPages)
{
    $currentPage = intval($currentPage);
    $totalPages = intval($totalPages);

    if ($totalPages <= 1)
        return ""; // no need for pagination

    $separator = strpos($route, '?') !== false ? '&' : '?';
    $html = '<nav class="my-4">';
    $html .= '<ul class="pagination pagination-secondary">';

    // Previous Button
    if ($currentPage > 1) {
        $html .= '<li class="page-item">
                    <a class="page-link btn-outline-border" href="' . $route . $separator . 'page=' . ($currentPage - 1) . '">&laquo; Previous</a>
                  </li>';
    } else {
        $html .= '<li class="page-item disabled">
                    <span class="page-link btn-outline-border">« Previous</span>
                  </li>';
    }

    // Page Numbers
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = ($i == $currentPage) ? "active" : "";

        $html .= '<li class="page-item ' . $active . '">
                    <a class="page-link btn-outline-border ' . $active . '" href="' . $route . $separator . 'page=' . $i . '">' . $i . '</a>
                  </li>';
    }

    // Next Button
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item">
                    <a class="page-link btn-outline-border" href="' . $route . $separator . 'page=' . ($currentPage + 1) . '">Next &raquo;</a>
                  </li>';
    } else {
        $html .= '<li class="page-item disabled">
                    <span class="page-link btn-outline-border">Next »</span>
                  </li>';
    }

    $html .= '</ul>';
    $html .= '</nav>';

    return $html;
}



function checkLogin()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Detect AJAX / API request
    $currentRoute = trim((string) ($GLOBALS['route'] ?? ''), '/');
    $isAjax = (
        str_starts_with($currentRoute, 'api/')
        || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (!empty($_POST['ajax']))
        || (!empty($_GET['ajax']))
        || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
    );

    $saveRedirectTarget = function () {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if ($uri !== '' && $uri[0] === '/' && strpos($uri, '//') !== 0 && strpos($uri, "\r") === false && strpos($uri, "\n") === false) {
            $_SESSION['redirect_after_login'] = $uri;
        }
    };

    $maxLifetime = 60 * 60 * 24; // 1 day

    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $maxLifetime) {
        session_unset();
        session_destroy();
        if ($isAjax) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'session_expired', 'message' => 'Session expired. Please login again.']);
            exit;
        }
        session_start();
        $saveRedirectTarget();
        header("Location: " . $GLOBALS['base_url'] . "/admin-login");
        exit;
    }

    $_SESSION['LAST_ACTIVITY'] = time();

    if (!isset($_SESSION['user'])) {
        if ($isAjax) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'unauthenticated', 'message' => 'Please login to continue.']);
            exit;
        }
        $saveRedirectTarget();
        header("Location: " . $GLOBALS['base_url'] . "/admin-login");
        exit;
    }
}


function getRoleDashboardRoute(): string
{
    $role = isset($_SESSION['user']['role_id']) ? (int) $_SESSION['user']['role_id'] : 0;

    if (isClientsCommunicated()) {
        return 'ced-dashboard';
    }

    if (isSalesManager()) {
        return 'sales-dashboard';
    }

    if (isDirectorAdmin()) {
        return 'home';
    }

    switch ($role) {
        case 1: // Super Admin
        case 3: // Admin
        case 33: // Chief Officer
        case 34: // Management Viewer
        case 35: // SEAL CEO / Management Viewer
        case 38: // Board of Director
        case 42: // Director Admin
            return 'home';

        case 0: // General User / Employee
        case 2: // Employee
            return 'employee-dashboard';

        case 5: // Sales manager as sales team leader
            return 'sales-dashboard';

        case 4: // HRM
            return 'hrm-dashboard';

        case 6: // Accounts
        case 30: // Head Accountant
        case 36: // Accounts executive
            return 'accounts-dashboard';

        case 7: // Clients Experiment
        case 37: // Credit Recovery (Clients Communicated)
        case 39: // Head of Client Experience
            return 'ced-dashboard';

        case 8: // sales executive
            return 'my-dashboard';

        case 9: // sales team header
            return 'sales-dashboard';

        case 10: // sales / digital marketing
            return 'digital-marketing-dashboard';

        case 11: // digital marketing executive
            return 'digital-marketing-executive-dashboard';

        case 12: // site Engineer
            return 'con-site-engineer-dashboard';

        case 13: // QC
            return 'qc-dashboard';

        case 14: // land officer
            return 'land-dashboard';

        case 15: // Project Manager
        case 22: // Project Manager Head
            return 'con-dashboard';

        case 16: // Draftsman
            return 'draft-dashboard';

        case 17: // Purchase team lead
            return 'purchase-team-lead-dashboard';

        case 18: // Project architect dashboard
            return 'project-architecture-dashboard';

        case 19: // Estimator
            return 'estimator-dashboard';

        case 20: // Operations Manager
        case 32: // Admin Operation
            return 'operations-dashboard';

        case 21: // structural designer
            return 'project-structural-design-dashboard';

        case 23: // purchase executive
            return 'purchase-executive-dashboard';

        case 24: // qc and internal audit head
            return 'qc-audit-dashboard';

        case 31: // Senior Purchase executive
            return 'sr-executive-dashboard';

        default:
            return 'employee-dashboard';
    }
}

function safeDashboardRoute(string $preferred = 'home'): string
{
    $preferred = ltrim($preferred, '/');
    if (class_exists('AuthMiddleware')) {
        if (AuthMiddleware::canAccessUrl('/' . $preferred)) {
            return $preferred;
        }
        $fallback = ltrim(getRoleDashboardRoute(), '/');
        if (AuthMiddleware::isStrictUser() && !AuthMiddleware::canAccessUrl('/' . $fallback)) {
            return 'employee-dashboard';
        }
        return $fallback;
    }
    return ltrim(getRoleDashboardRoute(), '/');
}

function redirectByRole()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user']['id'])) {
        header("Location: {$GLOBALS['base_url']}/admin-login");
        exit;
    }

    $targetRoute = getRoleDashboardRoute();
    header("Location: {$GLOBALS['base_url']}/{$targetRoute}");
    exit;
}

function checkDashboardAccess(string $route): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['user']['id'])) {
        return;
    }

    $route = trim($route, '/');

    $dashboardRoutes = [
        'home',
        'employee-dashboard',
        'sales-dashboard',
        'sales-team-head-dashboard',
        'team-dashboard',
        'team-overview-dashboard',
        'my-dashboard',
        'hrm-dashboard',
        'accounts-dashboard',
        'dashboard',
        'dashboard/get-statistics',
        'financial-dashboard',
        'ced-dashboard',
        'digital-marketing-dashboard',
        'digital-marketing-executive-dashboard',
        'whatsapp-dashboard',
        'con-dashboard',
        'operations-dashboard',
        'con-site-engineer-dashboard',
        'qc-dashboard',
        'qc-audit-dashboard',
        'land-dashboard',
        'draft-dashboard',
        'purchase-team-lead-dashboard',
        'sr-executive-dashboard',
        'purchase-executive-dashboard',
        'project-architecture-dashboard',
        'estimator-dashboard',
        'project-structural-design-dashboard',
    ];

    if (!in_array($route, $dashboardRoutes, true)) {
        return;
    }

    // Always allow the user's own default role dashboard
    $defaultRoute = getRoleDashboardRoute();
    if ($route === $defaultRoute) {
        return;
    }

    $userId    = (int) ($_SESSION['user']['id'] ?? 0);
    $roleId    = (int) ($_SESSION['user']['role_id'] ?? 0);
    $priRoleId = (int) ($_SESSION['user']['primary_role_id'] ?? 0);
    $secRoleId = (int) ($_SESSION['user']['secondary_role_id'] ?? 0);
    $roleName  = strtolower(trim($_SESSION['user']['role_name'] ?? ''));

    $isSalesMgr = function_exists('isSalesManager') && isSalesManager();
    $mgmtRoles = $isSalesMgr ? [1, 3, 33, 34, 35] : [1, 3, 33, 34, 35, 38, 42];
    $isManagement = !$isSalesMgr && (
        in_array($roleId, $mgmtRoles, true)
        || in_array($priRoleId, $mgmtRoles, true)
        || in_array($secRoleId, $mgmtRoles, true)
        || (function_exists('isDirectorAdmin') && isDirectorAdmin())
        || $userId === 94
    );

    $hasActiveRole = function (array $allowedRoles) use ($roleId): bool {
        return in_array($roleId, $allowedRoles, true);
    };

    $allowed = false;

    switch ($route) {
        case 'home':
            $allowed = $isManagement
                || (hasPermission('role & permission') && $roleId !== 9 && !isClientsCommunicated() && $roleId !== 7);
            break;

        case 'employee-dashboard':
            $allowed = (class_exists('AuthMiddleware') && AuthMiddleware::isStrictUser())
                || (!$isManagement
                    && $roleId !== 9
                    && ($roleId === 0 || $roleId === 2 || hasPermission('Employee Dashboard')));
            break;

        case 'sales-dashboard':
            $allowed = $isManagement
                || $isSalesMgr
                || $hasActiveRole([5, 9, 32])
                || $secRoleId === 9
                || hasPermission('sales & business');
            break;

        case 'sales-team-head-dashboard':
            $allowed = $isManagement
                || $isSalesMgr
                || $hasActiveRole([9, 32])
                || $secRoleId === 9
                || (hasPermission('sales & business') && $roleId === 9);
            break;

        case 'team-dashboard':
        case 'team-overview-dashboard':
            $allowed = $isManagement
                || $isSalesMgr
                || $hasActiveRole([5, 8, 9, 32])
                || $secRoleId === 9
                || hasPermission('sales & business')
                || hasPermission('add Lead')
                || !empty($_SESSION['user']['is_team_leader'])
                || !empty($_SESSION['user']['is_sales_co_leader'])
                || !empty($_SESSION['user']['team_id']);
            break;

        case 'my-dashboard':
            $allowed = $hasActiveRole([5, 8])
                || (hasPermission('add Lead') && $roleId !== 9 && !$isManagement);
            break;

        case 'hrm-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([4])
                || (hasPermission('Hr Manage') && $roleId !== 9)
                || hasPermission('HRM Management');
            break;

        case 'accounts-dashboard':
        case 'dashboard':
        case 'dashboard/get-statistics':
            $allowed = $isManagement
                || $hasActiveRole([6, 30, 36])
                || hasPermission('accounts manage')
                || isAccountsExecutive()
                || strpos($roleName, 'account') !== false;
            break;

        case 'financial-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([6, 30])
                || (hasPermission('accounts manage') && !isAccountsExecutive());
            break;

        case 'ced-dashboard':
            $allowed = isCedUser() && $roleId !== 9;
            break;

        case 'digital-marketing-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([10])
                || $secRoleId === 10
                || hasPermission('Digital Marketing Panel');
            break;

        case 'digital-marketing-executive-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([10, 11])
                || in_array($secRoleId, [10, 11], true)
                || hasPermission('Upload CSV')
                || hasPermission('Digital Marketing Panel');
            break;

        case 'whatsapp-dashboard':
            $allowed = $isManagement
                || in_array($roleId, [1, 3, 38, 42], true)
                || hasPermission('whatsapp panel');
            break;

        case 'con-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([15, 22, 23])
                || hasPermission('Construction Management');
            break;

        case 'operations-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([20, 32])
                || isOperationRole();
            break;

        case 'con-site-engineer-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([12, 15, 22])
                || hasPermission('site engineer dashboard');
            break;

        case 'qc-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([13, 15, 20, 22, 24, 25])
                || hasPermission('QC Dashboard')
                || hasPermission('QC & Internal Audit');
            break;

        case 'qc-audit-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([24, 25])
                || hasPermission('QC & Internal Audit')
                || strpos($roleName, 'qc & internal audit') !== false;
            break;

        case 'land-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([14, 15, 22])
                || (hasPermission('Land Study') && !hasPermission('Soil tests'));
            break;

        case 'draft-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([15, 16, 22])
                || (hasPermission('Project Draft Design') && !hasPermission('Architect Design') && !hasPermission('Material Issue'));
            break;

        case 'purchase-team-lead-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([17, 20, 22, 32])
                || ($roleId !== 31 && hasPermission('Purchase order') && hasPermission('Vendor Manage') && hasPermission('Material Manage'));
            break;

        case 'sr-executive-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([17, 31]);
            break;

        case 'purchase-executive-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([17, 23, 31]);
            break;

        case 'project-architecture-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([15, 18, 22])
                || (hasPermission('Architect Design') && !hasPermission('Material Issue'));
            break;

        case 'estimator-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([15, 19, 22])
                || hasPermission('Estimator dashboard');
            break;

        case 'project-structural-design-dashboard':
            $allowed = $isManagement
                || $hasActiveRole([15, 21, 22])
                || (hasPermission('Project structure design') && !hasPermission('Material Issue'));
            break;
    }

    if (!$allowed) {
        if (class_exists('AuthMiddleware')) {
            $policy = AuthMiddleware::getPolicy();
            AuthMiddleware::logUnauthorized($route, 'checkDashboardAccess', [], 'forbidden_dashboard');
            if (!empty($policy['enforce'])) {
                AuthMiddleware::deny403('Access Denied: You do not have permission to access this dashboard.', $route);
            }
            return;
        }
        redirectByRole();
    }
}





/**
 * Search records dynamically
 * 
 * @param mysqli $db
 * @param string $table Table name
 * @param array $fields Fields to search in (e.g., ['full_name', 'phone', 'email'])
 * @param string $searchTerm Term to search
 * @param array $extraConditions Optional: ['column' => 'value']
 * @return array
 */


function searchRecords($db, $table, $fields, $searchTerm, $extraConditions = [])
{
    $searchTerm = "%{$searchTerm}%";

    $whereParts = [];
    $params = [];
    $types = "";

    // Searchable fields
    foreach ($fields as $field) {
        $whereParts[] = "$field LIKE ?";
        $params[] = $searchTerm;
        $types .= "s";
    }

    // Extra conditions (e.g., role_id filter)
    foreach ($extraConditions as $col => $val) {
        $whereParts[] = "$col = ?";
        $params[] = $val;
        $types .= is_int($val) ? "i" : "s";
    }

    $sql = "SELECT * FROM $table";
    if (!empty($whereParts)) {
        $sql .= " WHERE " . implode(" OR ", $whereParts);
    }

    $stmt = $db->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function db()
{
    static $db = null;

    if ($db === null) {
        // config file theke database info load koro
        $config = require dirname(__DIR__) . "/config/config.php";

        $db = new Database($config);
    }
    return $db->conn; // return mysqli connection
}


function getTodayAssignedCount(int $userId): int
{
    $db = $GLOBALS['db'];
    
    $sql = "
        SELECT COUNT(DISTINCT l.id) AS total
        FROM leads AS l
        WHERE l.assigned_id = ?
          AND l.deleted_at IS NULL
          AND (
                (l.created_at >= CURDATE() AND l.created_at < CURDATE() + INTERVAL 1 DAY)
                OR
                (l.assigned_at IS NOT NULL AND l.assigned_at >= CURDATE() AND l.assigned_at < CURDATE() + INTERVAL 1 DAY)
              )
    ";

    $stmt = $db->prepare($sql);
    if (!$stmt) return 0;
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    return (int) ($row['total'] ?? 0);
}
function getFollowUpCount(int $userId, string $type = 'today'): int
{
    $userId = (int) $userId;
    $db = $GLOBALS['db'];
    if ($type === 'today') {
        // Only today pending
        $sql = "
            SELECT COUNT(*) AS total
            FROM lead_follow_ups f
            LEFT JOIN leads l ON f.lead_id = l.id
            WHERE f.deleted_at IS NULL
              AND (f.assigned_with = ? OR (f.assigned_with IS NULL AND l.assigned_id = ?))
              AND DATE(f.next_follow_up_date) = CURDATE()
              AND (f.status IS NULL OR f.status = 'pending')
        ";
        $stmt = $db->prepare($sql);
        if (!$stmt)
            return 0;
        $stmt->bind_param("ii", $userId, $userId);
    } elseif ($type === 'upcoming') {
        // Next 3 days upcoming
        $sql = "
            SELECT COUNT(*) AS total
            FROM lead_follow_ups f
            LEFT JOIN leads l ON f.lead_id = l.id
            WHERE f.deleted_at IS NULL
              AND (f.assigned_with = ? OR (f.assigned_with IS NULL AND l.assigned_id = ?))
              AND f.next_follow_up_date > CURDATE()
              AND f.next_follow_up_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
        ";
        $stmt = $db->prepare($sql);
        if (!$stmt)
            return 0;
        $stmt->bind_param("ii", $userId, $userId);
    } else {
        return 0;
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    return (int) ($row['total'] ?? 0);
}


function hasPermission($permissionNames)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user']['permissions']) || !is_array($_SESSION['user']['permissions'])) {
        return false;
    }

    if (is_string($permissionNames)) {
        $permissionNames = [$permissionNames];
    }

    $userPermissions = array_map('strtolower', $_SESSION['user']['permissions']);
    $permissionNames = array_map('strtolower', $permissionNames);

    foreach ($permissionNames as $perm) {
        if (in_array($perm, $userPermissions, true)) {
            return true;
        }
    }

    return false;
}

/**
 * Check if the currently logged-in user is a Sales Co-Leader.
 * A co-leader gets lead-list access and can assign leads within their team_id,
 * regardless of role_id. This is set via employees.is_sales_co_leader = 1.
 */
function isSalesCoLeader(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return (int) ($_SESSION['user']['is_sales_co_leader'] ?? 0) === 1;
}

function isDirectorAdmin(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return strtolower(trim((string) ($_SESSION['user']['role_name'] ?? ''))) === 'director_admin';
}

function getActiveDirectorAdminUsers(bool $fresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$fresh) {
        return $cache;
    }
    $db = $GLOBALS['db'] ?? null;
    if (!($db instanceof mysqli) && function_exists('db')) {
        $db = db();
    }
    if (!($db instanceof mysqli)) {
        $cache = [];
        return $cache;
    }
    $users = [];
    $res = @$db->query("
        SELECT DISTINCT u.id, u.full_name, d.name AS designation_name
        FROM users u
        INNER JOIN roles r ON (r.id = u.role_id OR r.id = u.secondary_role_id)
        LEFT JOIN employees e ON (e.user_id = u.id OR e.id = u.employee_id)
        LEFT JOIN designations d ON d.id = COALESCE(e.designation_id, u.designation_id)
        WHERE LOWER(TRIM(r.name)) = 'director_admin'
          AND (e.deleted_at IS NULL OR e.id IS NULL)
        ORDER BY u.id ASC
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $users[] = $row;
        }
    }
    $cache = $users;
    return $cache;
}

function hasActiveDirectorAdminUser(bool $fresh = false): bool
{
    return !empty(getActiveDirectorAdminUsers($fresh));
}

function getDirectorAdminDisplayName(bool $fresh = false): string
{
    $users = getActiveDirectorAdminUsers($fresh);
    if (empty($users)) {
        return 'Director Admin';
    }
    $names = array_values(array_filter(array_map(static function ($u) {
        return trim((string)($u['full_name'] ?? ''));
    }, $users)));
    return !empty($names) ? implode(', ', $names) : 'Director Admin';
}

function getDirectorAdminTimelineInfo(string $sourceTable, int $sourceId): array
{
    $db = $GLOBALS['db'] ?? null;
    if (!($db instanceof mysqli) && function_exists('db')) {
        $db = db();
    }
    $hasActive = hasActiveDirectorAdminUser();
    $designatedName = getDirectorAdminDisplayName();
    if (!($db instanceof mysqli) || $sourceId <= 0) {
        return ['has_row' => false, 'status' => 'pending', 'by_name' => null, 'at' => null, 'note' => null, 'designated_name' => $designatedName, 'has_active_user' => $hasActive];
    }
    $tblEsc = $db->real_escape_string($sourceTable);
    $res = @$db->query("
        SELECT ar.director_admin_status, ar.director_admin_at, ar.director_admin_note, u.full_name AS da_by_name
        FROM approval_requests ar
        LEFT JOIN users u ON u.id = ar.director_admin_by
        WHERE ar.source_table = '{$tblEsc}' AND ar.source_id = {$sourceId}
        ORDER BY ar.id DESC LIMIT 1
    ");
    if ($res && $row = $res->fetch_assoc()) {
        return [
            'has_row'         => true,
            'status'          => strtolower((string)($row['director_admin_status'] ?? 'pending')),
            'by_name'         => $row['da_by_name'] ?? null,
            'at'              => $row['director_admin_at'] ?? null,
            'note'            => $row['director_admin_note'] ?? null,
            'designated_name' => $designatedName,
            'has_active_user' => $hasActive,
        ];
    }
    return ['has_row' => false, 'status' => 'pending', 'by_name' => null, 'at' => null, 'note' => null, 'designated_name' => $designatedName, 'has_active_user' => $hasActive];
}

function isTeamLeader(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return (int) ($_SESSION['user']['is_team_leader'] ?? 0) === 1;
}

/**
 * Resolve the Cluster Head (formerly Sales Manager) role ID dynamically from the roles table.
 * Excludes legacy Role ID 5 (which was renamed to Sales Team Leader).
 */
function getSalesManagerRoleId($db = null): int
{
    static $cachedId = null;
    if ($cachedId !== null) {
        return $cachedId;
    }

    $conn = $db ?? ($GLOBALS['db'] ?? ($GLOBALS['conn'] ?? null));
    if (!$conn instanceof mysqli) {
        return 0;
    }

    $res = @$conn->query("SELECT id FROM roles WHERE LOWER(TRIM(name)) IN ('cluster head', 'sales manager') AND id != 5 ORDER BY (LOWER(TRIM(name)) = 'cluster head') DESC LIMIT 1");
    if ($res && ($row = $res->fetch_assoc())) {
        $cachedId = (int) $row['id'];
        return $cachedId;
    }

    $cachedId = 0;
    return 0;
}

/**
 * Check if the currently logged-in user holds the Cluster Head (formerly Sales Manager) role
 * (multi-team manager between Sales Team Leader and Head of Sales).
 */
function isSalesManager(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['user'])) {
        return false;
    }

    $roleId    = (int) ($_SESSION['user']['role_id'] ?? 0);
    $secRoleId = (int) ($_SESSION['user']['secondary_role_id'] ?? 0);
    $priRoleId = (int) ($_SESSION['user']['primary_role_id'] ?? 0);

    $smRoleId = getSalesManagerRoleId();
    if ($smRoleId > 0 && in_array($smRoleId, [$roleId, $secRoleId, $priRoleId], true)) {
        return true;
    }

    $roleName    = strtolower(trim((string) ($_SESSION['user']['role_name'] ?? '')));
    $secRoleName = strtolower(trim((string) ($_SESSION['user']['secondary_role_name'] ?? '')));

    if ($roleId !== 5 && in_array($roleName, ['cluster head', 'sales manager'], true)) {
        return true;
    }
    if ($secRoleId !== 5 && in_array($secRoleName, ['cluster head', 'sales manager'], true)) {
        return true;
    }

    return false;
}

/**
 * Return active team IDs assigned to a Sales Manager via sales_manager_teams.
 * Safe if the table does not exist yet (returns []).
 */
function getManagedTeamIds($db = null, ?int $userId = null): array
{
    static $tableExists = null;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $targetUserId = $userId ?? (int) ($_SESSION['user']['id'] ?? 0);
    if ($targetUserId <= 0) {
        return [];
    }

    $conn = $db ?? ($GLOBALS['db'] ?? ($GLOBALS['conn'] ?? null));
    if (!$conn instanceof mysqli) {
        return [];
    }

    if ($tableExists === null) {
        $chk = @$conn->query("SHOW TABLES LIKE 'sales_manager_teams'");
        $tableExists = ($chk && $chk->num_rows > 0);
    }
    if (!$tableExists) {
        return [];
    }

    $stmt = $conn->prepare("SELECT team_id FROM sales_manager_teams WHERE manager_user_id = ? AND is_active = 1");
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param("i", $targetUserId);
    $stmt->execute();
    $res = $stmt->get_result();
    $ids = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $tid = (int) ($row['team_id'] ?? 0);
            if ($tid > 0) {
                $ids[] = $tid;
            }
        }
    }
    $stmt->close();

    return array_values(array_unique($ids));
}

/**
 * Return active Sales Managers (Cluster Heads) and their assigned team IDs
 * from sales_manager_teams. Safe if the table does not exist yet (returns []).
 */
function getSalesManagersWithTeams($db = null): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $conn = $db ?? ($GLOBALS['db'] ?? ($GLOBALS['conn'] ?? null));
    if (!$conn instanceof mysqli) {
        return [];
    }

    $chk = @$conn->query("SHOW TABLES LIKE 'sales_manager_teams'");
    if (!$chk || $chk->num_rows === 0) {
        $cached = [];
        return [];
    }

    $sql = "SELECT smt.manager_user_id, smt.team_id, u.full_name
            FROM sales_manager_teams smt
            INNER JOIN users u ON u.id = smt.manager_user_id
            WHERE smt.is_active = 1
            ORDER BY u.full_name, smt.team_id";
    $res = @$conn->query($sql);
    $managers = [];
    while ($res && $row = $res->fetch_assoc()) {
        $mid = (int) ($row['manager_user_id'] ?? 0);
        $tid = (int) ($row['team_id'] ?? 0);
        if ($mid <= 0 || $tid <= 0) {
            continue;
        }
        if (!isset($managers[$mid])) {
            $managers[$mid] = [
                'id' => $mid,
                'name' => trim((string) ($row['full_name'] ?? '')) ?: ('Manager #' . $mid),
                'team_ids' => [],
            ];
        }
        if (!in_array($tid, $managers[$mid]['team_ids'], true)) {
            $managers[$mid]['team_ids'][] = $tid;
        }
    }

    $cached = $managers;
    return $cached;
}

/**
 * Determine the current user's Sales portal filter scope:
 * - is_global: Head of Sales (9) & Management (1, 3, 20, 32, 33, 34, 35, 38) -> all teams, executives, projects
 * - is_manager: New Sales Manager -> only their assigned teams (sales_manager_teams)
 * - is_leader: Sales Team Leader (5) / isTeamLeader() / isSalesCoLeader() -> only their own team_id
 */
function getSalesFilterScope($db = null): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $userId    = (int) ($_SESSION['user']['id'] ?? 0);
    $roleId    = (int) ($_SESSION['user']['role_id'] ?? 0);
    $secRoleId = (int) ($_SESSION['user']['secondary_role_id'] ?? 0);
    $teamId    = (int) ($_SESSION['user']['team_id'] ?? 0);
    $roleName  = strtolower(trim((string) ($_SESSION['user']['role_name'] ?? '')));

    $globalRoles = [1, 3, 9, 20, 32, 33, 34, 35, 38];
    $isSuperGlobal = in_array($roleId, [1, 3, 9, 20, 32, 33, 34, 35], true)
        || in_array($secRoleId, [1, 3, 9, 20, 32, 33, 34, 35], true)
        || str_contains($roleName, 'head of sales')
        || str_contains($roleName, 'sales team head');

    if (!$isSuperGlobal && isSalesManager()) {
        $managedTeamIds = getManagedTeamIds($db, $userId);
        return [
            'is_global'  => false,
            'is_manager' => true,
            'is_leader'  => false,
            'team_ids'   => $managedTeamIds,
        ];
    }

    $isGlobal = $isSuperGlobal
        || in_array($roleId, $globalRoles, true)
        || in_array($secRoleId, $globalRoles, true);

    if ($isGlobal) {
        return [
            'is_global'  => true,
            'is_manager' => false,
            'is_leader'  => false,
            'team_ids'   => null,
        ];
    }

    // Fallback: look up team_id from employees if not in session
    if ($teamId <= 0 && $userId > 0) {
        $conn = $db ?? ($GLOBALS['db'] ?? ($GLOBALS['conn'] ?? null));
        if ($conn instanceof mysqli) {
            $res = @$conn->query("SELECT team_id FROM employees WHERE user_id = {$userId} AND team_id > 0 LIMIT 1");
            if ($res && ($row = $res->fetch_assoc())) {
                $teamId = (int) $row['team_id'];
            }
        }
    }

    $isLeader = ($roleId === 5 || $secRoleId === 5 || isTeamLeader() || isSalesCoLeader());

    return [
        'is_global'  => false,
        'is_manager' => false,
        'is_leader'  => $isLeader,
        'team_ids'   => $teamId > 0 ? [$teamId] : [],
    ];
}

/**
 * Return project IDs assigned to members of the given team(s) via sales_targets.project_ids.
 * Returns null if "all" projects are assigned, or int[] of assigned project IDs.
 */
function getAssignedProjectIdsForTeams($db, array $teamIds): ?array
{
    $teamIds = array_values(array_filter(array_map('intval', $teamIds), fn($id) => $id > 0));
    if (empty($teamIds)) {
        return [];
    }
    $conn = $db ?? ($GLOBALS['db'] ?? ($GLOBALS['conn'] ?? null));
    if (!$conn instanceof mysqli) {
        return [];
    }

    $inTeams = implode(',', $teamIds);
    $sql = "SELECT DISTINCT st.project_ids
            FROM sales_targets st
            INNER JOIN users u ON u.id = st.sales_user_id
            WHERE u.team_id IN ({$inTeams})
              AND st.project_ids IS NOT NULL
              AND st.project_ids != ''";
    $res = @$conn->query($sql);
    if (!$res) {
        return [];
    }

    $projectIds = [];
    while ($row = $res->fetch_assoc()) {
        $decoded = json_decode((string) $row['project_ids'], true);
        if (!is_array($decoded)) {
            continue;
        }
        foreach ($decoded as $val) {
            if (strtolower(trim((string) $val)) === 'all') {
                return null; // All projects allowed
            }
            $pid = (int) $val;
            if ($pid > 0) {
                $projectIds[$pid] = $pid;
            }
        }
    }

    return array_values($projectIds);
}

/**
 * Filter teams, projects, and sales users dropdown lists according to the current user's Sales scope.
 * Returns [$filteredTeams, $filteredProjects, $filteredUsers, $scope].
 */
function filterSalesDropdowns($db, array $teams, array $projects, array $users): array
{
    $scope = getSalesFilterScope($db);
    if ($scope['is_global']) {
        return [$teams, $projects, $users, $scope];
    }

    $allowedTeamIds = $scope['team_ids'] ?? [];

    $filteredTeams = array_values(array_filter($teams, function ($t) use ($allowedTeamIds) {
        return in_array((int) ($t['id'] ?? 0), $allowedTeamIds, true);
    }));

    $filteredUsers = array_values(array_filter($users, function ($u) use ($allowedTeamIds) {
        return in_array((int) ($u['team_id'] ?? 0), $allowedTeamIds, true);
    }));

    $allowedProjectIds = getAssignedProjectIdsForTeams($db, $allowedTeamIds);
    if ($allowedProjectIds === null) {
        $filteredProjects = $projects;
    } else {
        $filteredProjects = array_values(array_filter($projects, function ($p) use ($allowedProjectIds) {
            return in_array((int) ($p['id'] ?? 0), $allowedProjectIds, true);
        }));
    }

    return [$filteredTeams, $filteredProjects, $filteredUsers, $scope];
}


function hasAllPermissions(array $requiredPermissions): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user']['permissions']) || !is_array($_SESSION['user']['permissions'])) {
        return false;
    }

    $userPermissions = array_map('strtolower', $_SESSION['user']['permissions']);

    foreach ($requiredPermissions as $perm) {
        if (!in_array(strtolower((string) $perm), $userPermissions, true)) {
            return false; // missing one → fail
        }
    }
    return true; // has all → pass
}


function isAlreadyHashed($password)
{
    if (strlen($password) === 60 && preg_match('/^\$2[ayb]\$.{56}$/', $password)) {
        return true; // Already hashed
    }
    return false; // Not hashed
}

/**
 * Ensure password is hashed
 * Will hash only if not already hashed
 */
function ensureHashedPassword($password)
{
    if (isAlreadyHashed($password)) {
        return $password; // Return as is if already hashed
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Validate and prepare user data
 */
function prepareUserData($postData, $isFromEmployee = false)
{
    $data = [
        'full_name' => trim($postData['full_name'] ?? ''),
        'user_name' => trim($postData['user_name'] ?? ($postData['username'] ?? '')),
        'phone' => trim($postData['phone'] ?? ''),
        'email' => trim($postData['email'] ?? ''),
        'designation' => trim($postData['designation'] ?? ''),
        'address' => trim($postData['address'] ?? ''),
        'nid' => trim($postData['nid'] ?? ''),
        'role_id' => intval($postData['role_id'] ?? ($isFromEmployee ? 2 : 0)),
        'password' => trim($postData['password'] ?? ''),
        'media_link1' => trim($postData['media_link1'] ?? ($postData['social_media1'] ?? '')),
        'media_link2' => trim($postData['media_link2'] ?? ($postData['social_media2'] ?? '')),
    ];
    return $data;
}

function getUserProfileImage($user)
{
    return ImageUploader::getUserProfile($user);
}



function getLoggedInUserImage()
{
    return ImageUploader::getLoggedInUser();
}

// sweet alert 

function setSuccess($message)
{
    $_SESSION['flash_success'] = $message;
}
function dd($data)
{
    echo "<pre>";
    print_r($data);
    echo "</pre>";
    die;
}
function setError($message)
{
    $_SESSION['flash_error'] = $message;
}

function setErrors(array $errors)
{
    $_SESSION['flash_errors'] = $errors;
}



/**
 * Generate a URL-friendly slug from a name.
 * Automatically ensures uniqueness in the given table & column.
 *
 * @param mysqli $db
 * @param string $name
 * @param string $table
 * @param string $column
 * @param int|null $excludeId
 * @return string
 */

function generateUniqueSlug($db, $name, $table = 'lead_sources', $column = 'slug', $excludeId = null)
{
    $name = trim($name);

    // Split words by space or punctuation (Unicode aware)
    $words = preg_split('/[\s\p{P}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY);

    // Join words with dash
    $slug = implode('-', $words);

    // Lowercase English letters only
    $slug = mb_strtolower($slug, 'UTF-8');
    if (empty($slug)) {
        $slug = 'project-' . time();
    }

    $originalSlug = $slug;
    $i = 1;

    while (slugExists($db, $slug, $table, $column, $excludeId)) {
        $slug = $originalSlug . '-' . $i;
        $i++;
    }

    return $slug;
}



function addCameraWithHls($db, $project_id, $project_name, $camera_name, $rtsp_url, $status = 'active', $hlsBase = __DIR__ . '/hls', $ffmpegPath = 'C:/ffmpeg/bin/ffmpeg.exe')
{
    // 1 Generate slugs
    $project_slug = strtolower(trim(preg_replace('/[^\w]+/', '_', $project_name)));
    $camera_slug = strtolower(trim(preg_replace('/[^\w]+/', '_', $camera_name)));

    // 2 Insert camera into DB WITHOUT hls_path
    $stmt = $db->prepare("INSERT INTO cameras (project_id, camera_name, camera_slug, rtsp_url, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $project_id, $camera_name, $camera_slug, $rtsp_url, $status);
    $stmt->execute();

    // mysqli এর জন্য last inserted ID
    $camera_id = $db->insert_id;

    // 3 Prepare HLS folder
    $projectDir = rtrim($hlsBase, '/') . '/' . $project_slug;
    if (!is_dir($projectDir))
        mkdir($projectDir, 0777, true);

    // 4 HLS file path
    $hlsPath = $projectDir . '/' . $camera_slug . '.m3u8';
    $hlsDbPath = "hls/$project_slug/$camera_slug.m3u8"; // relative path for DB/frontend

    // 5️⃣ Run FFmpeg to generate HLS (background)
    $cmd = "\"$ffmpegPath\" -rtsp_transport tcp -i " . escapeshellarg($rtsp_url) . " "
        . "-c:v copy -c:a aac "
        . "-f hls -hls_time 2 -hls_list_size 6 "
        . "-hls_flags delete_segments+append_list+independent_segments "
        . escapeshellarg($hlsPath) . " > NUL 2>&1 &";

    exec($cmd);

    // 6️⃣ Update DB with HLS path
    $stmt = $db->prepare("UPDATE cameras SET hls_path = ? WHERE id = ?");
    $stmt->bind_param("si", $hlsDbPath, $camera_id);
    $stmt->execute();

    // 7️⃣ Return camera data
    return [
        'id' => $camera_id,
        'project_id' => $project_id,
        'camera_name' => $camera_name,
        'camera_slug' => $camera_slug,
        'rtsp_url' => $rtsp_url,
        'hls_path' => $hlsDbPath,
        'status' => $status
    ];
}



/**
 * Check if slug exists in table.
 *
 * @param mysqli $db
 * @param string $slug
 * @param string $table
 * @param string $column
 * @return bool
 */
function slugExists($db, $slug, $table = 'lead_sources', $column = 'slug', $excludeId = null)
{
    if ($excludeId !== null) {
        $stmt = $db->prepare("SELECT id FROM $table WHERE $column = ? AND id != ?");
        $stmt->bind_param("si", $slug, $excludeId);
    } else {
        $stmt = $db->prepare("SELECT id FROM $table WHERE $column = ?");
        $stmt->bind_param("s", $slug);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result && $result->num_rows > 0;
}


function formatUrl($url)
{
    if (!$url)
        return '#';
    if (!preg_match('~^https?://~i', $url)) {
        return 'https://' . $url;
    }
    return $url;
}



function getSetting($key, $default = null)
{
    static $settings = null;

    if ($settings === null) {
        $db = $GLOBALS['db'];
        $stmt = $db->prepare("SELECT * FROM site_settings ORDER BY id ASC LIMIT 1");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $settings = $result ? $result->fetch_assoc() : [];
        } else {
            $settings = [];
        }
    }

    return $settings[$key] ?? $default;
}



function calculateReadTime($content, $wpm = 180)
{
    return FormatHelper::calculateReadTime($content, $wpm);
}


function getFlatRulesArray()
{
    static $rulesCache = null;

    if ($rulesCache === null) {
        $db = $GLOBALS['db'];
        $rulesCache = [];
        $query = "SELECT rules_description FROM flat_purchase_rules WHERE status = 1 ORDER BY id ASC";
        $result = $db->query($query);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rule = trim($row['rules_description']); // whitespace remove
                if ($rule !== '') { // empty skip
                    $rulesCache[] = $rule;
                }
            }
        }
    }

    return $rulesCache; // array return
}
if (!class_exists('FormatHelper')) {
    require_once __DIR__ . '/FormatHelper.php';
}

if (!function_exists('amountInWords')) {
    function amountInWords($amount)
    {
        return FormatHelper::amountInWords($amount);
    }
}

// truncate text to N characters
function truncateText($text, $limit = 50)
{
    return FormatHelper::truncateText($text, $limit);
}


function formatDate($date)
{
    return FormatHelper::formatDate($date);
}

function normalizeDateYear($date)
{
    if (empty($date)) {
        return $date;
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return $date;
    }
    $year = (int) date('Y', $timestamp);
    if ($year < 100) {
        $month = date('m', $timestamp);
        $day = date('d', $timestamp);
        $correctedYear = 2000 + $year;
        return "$correctedYear-$month-$day";
    }
    return date('Y-m-d', $timestamp);
}

// formant time
function formatPunchTime($time)
{
    return FormatHelper::formatPunchTime($time);
}


// for bd taka decimal format

function format_bdt($number)
{
    return FormatHelper::formatBdt($number);
}

// format sqft (removes .0000; preserves decimals like 1550.50)
function format_sqft($number, $withCommas = false)
{
    return FormatHelper::formatSqft($number, $withCommas);
}

// video url create 
function renderReviewVideo($url, $width = '100%', $height = '315')
{
    if (!$url)
        return '';

    // YouTube
    if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
        $videoId = '';

        if (strpos($url, 'youtu.be') !== false) {
            $videoId = basename($url);
        } else {
            parse_str(parse_url($url, PHP_URL_QUERY), $query);
            $videoId = $query['v'] ?? '';
        }

        if ($videoId) {
            return '<iframe width="' . $width . '" height="' . $height . '" src="https://www.youtube.com/embed/' . $videoId . '" frameborder="0" allowfullscreen></iframe>';
        }
    }

    // Vimeo
    if (strpos($url, 'vimeo.com') !== false) {
        $videoId = (int) basename($url);
        if ($videoId) {
            return '<iframe src="https://player.vimeo.com/video/' . $videoId . '" width="' . $width . '" height="' . $height . '" frameborder="0" allowfullscreen></iframe>';
        }
    }

    // Self-hosted video (mp4)
    $ext = pathinfo($url, PATHINFO_EXTENSION);
    if (in_array(strtolower($ext), ['mp4', 'webm', 'ogg'])) {
        return '<video width="' . $width . '" height="' . $height . '" controls><source src="' . $url . '" type="video/' . $ext . '"></video>';
    }

    return '';
}


/* =========================
   SAFE ESCAPE HELPER
   ========================= */
function esc($value, $default = '')
{
    return htmlspecialchars((string) ($value ?? $default), ENT_QUOTES, 'UTF-8');
}

/* =========================
   APPROVAL CONTEXT RENDERER
   ========================= */
function renderApprovalContext(array $req)
{
    if (empty($req['context'])) {
        return;
    }

    $ctx = $req['context'];
    ?>

    <div class="card__wrapper shadow-sm border-0 mb-3">
        <div class="card-header_title">
            <h6 class="mb-2">Details</h6>
        </div>

        <div class="info-card-body">
            <ul class="list-group list-group-flush">

                <!-- Requested By -->
                <?php if (!empty($ctx['requester'])): ?>
                    <li class="px-0 border-0 border-top py-2">
                        <div class="row g-1">
                            <div class="col-12 col-md-6 mb-1 mb-md-0">
                                <span class="badge bg-primary ms-md-2">Requested By</span>
                            </div>
                            <div class="col-12 col-md-6 text-break">
                                <strong><?= esc($ctx['requester']['user_name'] ?? 'N/A') ?></strong>
                                <div class="small text-muted">
                                    <i class="bi bi-envelope"></i>
                                    <?= esc($ctx['requester']['email']) ?>
                                </div>
                                <small class="fw-semibold">
                                    <?= esc($ctx['requester']['designation']) ?>
                                </small>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>

                <!-- Client -->
                <?php if (!empty($ctx['lead'])): ?>
                    <li class="px-0 border-0 border-top py-2">
                        <div class="row g-1">
                            <div class="col-12 col-md-6 mb-1 mb-md-0">
                                <span class="badge bg-info text-light ms-md-2">Client</span>
                            </div>
                            <div class="col-12 col-md-6">
                                <strong><?= esc($ctx['lead']['full_name']) ?></strong>
                                <div class="small text-muted">
                                    <i class="bi bi-telephone"></i>
                                    <?= esc($ctx['lead']['phone'], 'N/A') ?>
                                </div>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>

                <!-- Project / Flat -->
                <?php if (!empty($ctx['flat'])): ?>
                    <li class="px-0 border-0 border-top py-2">
                        <div class="row g-1">
                            <div class="col-12 col-md-6 mb-1 mb-md-0">
                                <span class="badge bg-success ms-md-2">Project</span>
                            </div>
                            <div class="col-12 col-md-6 text-break">
                                <strong><?= esc($ctx['flat']['project_name'], 'Unknown Project') ?></strong>
                                <div class="small text-muted">
                                    <?= esc($ctx['flat']['location_name']) ?>
                                </div>
                                <div>
                                    <?= esc($ctx['flat']['flat_name']) ?>,
                                    <small class="text-muted">
                                        <?= esc($ctx['flat']['sqft'], 0) ?> sqft
                                    </small>
                                </div>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>

                <!-- Employee -->
                <?php if (!empty($ctx['employee'])): ?>
                    <li class="px-0 border-0 border-top py-2">
                        <div class="row g-1">
                            <div class="col-12 col-md-6 mb-1 mb-md-0">
                                <span class="badge bg-warning text-dark ms-md-2">Employee</span>
                            </div>
                            <div class="col-12 col-md-6">
                                <strong><?= esc($ctx['employee']['user_name'] ?? 'N/A') ?></strong>
                                <div class="small text-muted">
                                    <i class="bi bi-briefcase"></i>
                                    <?= esc($ctx['employee']['designation'], 'N/A') ?>
                                </div>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>

                <!-- Salary -->
                <?php if (!empty($ctx['salary'])): ?>
                    <li class="px-0 border-0 border-top py-2">
                        <div class="row g-1 mb-1">
                            <div class="col-12 col-md-6">
                                <span class="badge bg-secondary ms-md-2">Salary Month</span>
                            </div>
                            <div class="col-12 col-md-6">
                                <strong><?= esc($ctx['salary']['salary_month'], '-') ?></strong>
                            </div>
                        </div>
                        <div class="row g-1">
                            <div class="col-12 col-md-6">
                                <span class="badge bg-secondary ms-md-2">Gross Salary</span>
                            </div>
                            <div class="col-12 col-md-6">
                                <strong class="text-success">
                                    ৳ <?= number_format($ctx['salary']['gross_salary'] ?? 0, 2) ?>
                                </strong>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>

                <!-- Leave -->
                <?php if (!empty($ctx['leave'])): ?>
                    <li class="list-group mt-3 px-0 border-0 border-top mt-2">
                        <div class="row align-items-center my-2">
                            <div class="col-6 col-md-5 col-lg-6">
                                <span class="badge bg-danger ">Leave Type</span>
                            </div>
                            <div class="col-6 col-md-6 col-lg-6">
                                <strong><?= esc($ctx['leave']['leave_type'], 'N/A') ?></strong>
                            </div>
                        </div>

                        <div class="row align-items-center">
                            <div class="col-6 col-md-5 col-lg-6">
                                <span class="badge bg-danger ms-2">Duration</span>
                            </div>
                            <div class="col-6 col-md-6 col-lg-6">
                                <strong><?= esc($ctx['leave']['requested_days'], 0) ?> days</strong>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>

                <!-- Manpower Requisition -->
                <?php if (!empty($ctx['requisition'])): ?>
                    <li class="px-0 border-0 border-top py-2">
                        <div class="row g-1 mb-1">
                            <div class="col-12 col-md-6 mb-1 mb-md-0">
                                <span class="badge bg-primary ms-md-2">Job Title</span>
                            </div>
                            <div class="col-12 col-md-6">
                                <strong><?= esc($ctx['requisition']['job_title'], 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="row g-1 mb-1">
                            <div class="col-12 col-md-6 mb-1 mb-md-0">
                                <span class="badge bg-secondary ms-md-2">Vacancies</span>
                            </div>
                            <div class="col-12 col-md-6">
                                <strong><?= esc($ctx['requisition']['no_of_vacancies'], 0) ?></strong>
                            </div>
                        </div>
                        <?php if (!empty($ctx['requisition']['project_name'])): ?>
                            <div class="row g-1 mb-1">
                                <div class="col-12 col-md-6 mb-1 mb-md-0">
                                    <span class="badge bg-info text-light ms-md-2">Project</span>
                                </div>
                                <div class="col-12 col-md-6">
                                    <strong><?= esc($ctx['requisition']['project_name'], 'N/A') ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="row g-1">
                            <div class="col-12 col-md-6 mb-1 mb-md-0">
                                <span class="badge bg-dark ms-md-2">Department</span>
                            </div>
                            <div class="col-12 col-md-6">
                                <strong><?= esc($ctx['requisition']['department_name'], 'N/A') ?></strong>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>

                <!-- Meta -->
                <?php if (!empty($ctx['meta'])): ?>
                    <?php foreach ($ctx['meta'] as $key => $value): ?>
                        <li class="px-0 border-0 border-top py-2">
                            <div class="row g-1">
                                <div class="col-12 col-md-6 mb-1 mb-md-0">
                                    <span class="badge bg-secondary ms-md-2">
                                        <?= esc(ucfirst(str_replace('_', ' ', $key))) ?>
                                    </span>
                                </div>
                                <div class="col-12 col-md-6">
                                    <strong><?= esc($value, 'N/A') ?></strong>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- Attachment / Document -->
                <?php 
                    $docAttachment = $ctx['attachment'] ?? $req['attachment'] ?? null;
                    if (!empty($docAttachment)): 
                        $docUrl = $GLOBALS['base_url'] . '/' . ltrim($docAttachment, '/');
                        $fileExt = strtolower(pathinfo($docAttachment, PATHINFO_EXTENSION));
                        $isImg = in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                ?>
                    <li class="px-0 border-0 border-top py-2">
                        <div class="row g-1 align-items-center">
                            <div class="col-12 col-md-6 mb-1 mb-md-0">
                                <span class="badge bg-primary ms-md-2">Attachment</span>
                            </div>
                            <div class="col-12 col-md-6">
                                <a href="<?= $docUrl ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1">
                                    <i class="fa-solid fa-paperclip"></i>
                                    <span>View Supporting Document</span>
                                </a>
                                <?php if ($isImg): ?>
                                    <div class="mt-2">
                                        <a href="<?= $docUrl ?>" target="_blank">
                                            <img src="<?= $docUrl ?>" alt="Attachment Preview" style="max-height: 80px; max-width: 140px; object-fit: cover; border-radius: 4px; border: 1px solid #dee2e6;">
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>


    <?php
}


//mail
if (!function_exists('sendMail')) {
    function sendMail($email, $title, $link, $assignedBy)
    {
        require_once __DIR__ . '/../core/MailServiceForPHPMailer.php';
        $mail = new MailService();
        return $mail->sendMail($email, $title, $link, $assignedBy);
    }
}

if (!function_exists('sendTaskMailWithCC')) {
    function sendTaskMailWithCC($email, $title, $link, $assignedBy, $assignedTo, $ccUsers = [], $mentionUsers = [], $taskDetails = [])
    {
        require_once __DIR__ . '/../core/MailServiceForPHPMailer.php';
        $mail = new MailService();
        return $mail->sendTaskMailWithCC($email, $title, $link, $assignedBy, $assignedTo, $ccUsers, $mentionUsers, $taskDetails);
    }
}

if (!function_exists('sendMentionMail')) {
    function sendMentionMail($email, $mentionName, $title, $link, $assignedBy, $assignedTo, $allMentions = [], $allCcs = [], $taskDetails = [])
    {
        require_once __DIR__ . '/../core/MailServiceForPHPMailer.php';
        $mail = new MailService();
        return $mail->sendMentionMail($email, $mentionName, $title, $link, $assignedBy, $assignedTo, $allMentions, $allCcs, $taskDetails);
    }
}

if (!function_exists('sendGenericMail')) {
    function sendGenericMail($email, $subject, $body)
    {
        require_once __DIR__ . '/../core/MailServiceForPHPMailer.php';
        $mail = new MailService();
        return $mail->sendGenericMail($email, $subject, $body);
    }
}

function generateVerificationCode($length = 6)
{
    return str_pad(rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

// upload webp image
function uploadProjectImage($inputName, $quality = 75, $maxWidth = 1000)
{
    return ImageUploader::uploadProject($inputName, $quality, $maxWidth);
}

if (!function_exists('cpFmt')) {
    function cpFmt($n)
    {
        return FormatHelper::cpFmt($n);
    }
}

function checkTipsoiEmployeeMatch($db)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['user']['is_tipsoi_employee'])) {
        return $_SESSION['user']['is_tipsoi_employee'];
    }

    if (empty($_SESSION['user']['id'])) {
        return false;
    }

    $loggedUserId = (int) $_SESSION['user']['id'];
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $loggedUserId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user || empty($user['employee_id'])) {
        $_SESSION['user']['is_tipsoi_employee'] = false;
        return false;
    }

    $empId = (int) $user['employee_id'];
    $stmt = $db->prepare("SELECT * FROM employees WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $empId);
    $stmt->execute();
    $employee = $stmt->get_result()->fetch_assoc();
    if (!$employee || empty($employee['email']) || empty($employee['employee_id'])) {
        $_SESSION['user']['is_tipsoi_employee'] = false;
        return false;
    }

    $localEmail = strtolower(trim($employee['email']));
    $localOfficeId = trim((string) $employee['employee_id']);

    $normalizeIdPhp = function ($id) {
        $str = trim((string) $id);
        return preg_match('/^\d+$/', $str) ? (string) intval($str) : $str;
    };
    $normOfficeId = $normalizeIdPhp($localOfficeId);

    // Call Tipsoi API
    try {
        $apiService = new ExternalApiService($db);
        $token = $apiService->getBearerToken();
        if (!$token) {
            return false;
        }

        $ch = curl_init("https://app.tipsoi.ai/inovace-client/api/v1/employee?order=asc&pageNumber=0&perPage=2000&status=1");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token, 'Accept: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6); // short timeout so it doesn't block the UI
        $res = curl_exec($ch);
        curl_close($ch);

        $empData = json_decode($res, true);
        $externalEmployees = $empData['data'] ?? $empData['employees'] ?? $empData['content'] ?? $empData ?? [];

        foreach ($externalEmployees as $emp) {
            $empEmail = strtolower(trim($emp['email'] ?? ''));
            $empOid = $normalizeIdPhp($emp['employeeOfficeId'] ?? $emp['employeeId'] ?? '');

            if ($empEmail === $localEmail && $empOid === $normOfficeId) {
                $_SESSION['user']['is_tipsoi_employee'] = true;
                $_SESSION['user']['tipsoi_office_id'] = $empOid;
                $_SESSION['user']['tipsoi_id'] = $emp['id'] ?? $emp['employeeId'] ?? null;
                return true;
            }
        }
    } catch (Exception $e) {
        // fail silently
    }

    $_SESSION['user']['is_tipsoi_employee'] = false;
    return false;
}

/**
 * Check if the currently logged-in user is an Accounts Head (Role ID 30)
 */
function isAccountsHead(): bool
{
    return isset($_SESSION['user']['role_id']) && (int) $_SESSION['user']['role_id'] === 30;
}

/**
 * Check if the currently logged-in user is Credit Recovery / Clients Communicated (Role ID 37)
 */
function isCreditRecovery(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
    $secRoleId = (int)($_SESSION['user']['secondary_role_id'] ?? 0);
    $priRoleId = (int)($_SESSION['user']['primary_role_id'] ?? 0);
    $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));

    // Explicitly exclude Client Experience (Role 7, 39)
    if (in_array($roleId, [7, 39], true)
        || in_array($secRoleId, [7, 39], true)
        || in_array($priRoleId, [7, 39], true)
        || strpos($roleName, 'client experience') !== false
        || strpos($roleName, 'head of client experience') !== false
        || strpos($roleName, 'clients experiment') !== false) {
        return false;
    }

    return $roleId === 37 
        || $secRoleId === 37 
        || $priRoleId === 37 
        || strpos($roleName, 'credit recovery') !== false
        || (strpos($roleName, 'recovery') !== false && strpos($roleName, 'client') === false)
        || strpos($roleName, 'clients communicated') !== false 
        || strpos($roleName, 'client communicated') !== false 
        || strpos($roleName, 'client communication') !== false;
}

function isClientsCommunicated(): bool
{
    return isCreditRecovery();
}

/**
 * Check if the currently logged-in user is Head of Client Experience (Role ID 39)
 */
function isHeadOfClientExperience(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
    $secRoleId = (int)($_SESSION['user']['secondary_role_id'] ?? 0);
    $priRoleId = (int)($_SESSION['user']['primary_role_id'] ?? 0);
    $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
    return $roleId === 39 
        || $secRoleId === 39 
        || $priRoleId === 39
        || strpos($roleName, 'head of client experience') !== false;
}

/**
 * Check if the currently logged-in user is Client Experience / Clients Experiment (Role ID 7 or 39)
 */
function isClientExperience(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
    $secRoleId = (int)($_SESSION['user']['secondary_role_id'] ?? 0);
    $priRoleId = (int)($_SESSION['user']['primary_role_id'] ?? 0);
    $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
    return in_array($roleId, [7, 39], true)
        || in_array($secRoleId, [7, 39], true)
        || in_array($priRoleId, [7, 39], true)
        || strpos($roleName, 'client experience') !== false
        || strpos($roleName, 'clients experiment') !== false
        || strpos($roleName, 'head of client experience') !== false;
}

/**
 * Check if user is any CED / Client Experience member
 */
function isCedUser(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
    $secRoleId = (int)($_SESSION['user']['secondary_role_id'] ?? 0);
    $priRoleId = (int)($_SESSION['user']['primary_role_id'] ?? 0);
    return in_array($roleId, [1, 3, 7, 33, 34, 35, 37, 38, 39, 42], true)
        || (function_exists('isDirectorAdmin') && isDirectorAdmin())
        || in_array($secRoleId, [7, 37, 39], true)
        || in_array($priRoleId, [7, 37, 39], true)
        || isCreditRecovery()
        || isClientExperience()
        || (function_exists('hasPermission') && hasPermission("CED Manage"));
}

/**
 * Check if the currently logged-in user is Accounts Executive (Role ID 36 or has Cash In Verify permission)
 */
function isAccountsExecutive(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $roleId = (int)($_SESSION['user']['role_id'] ?? 0);
    $roleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
    return $roleId === 36 || $roleName === 'accounts executive' || hasPermission('Cash In Verify');
}

/**
 * Check if the currently logged-in user is Admin Operation (Role ID 32)
 */
function isAdminOperation(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user']['role_id']) && (int) $_SESSION['user']['role_id'] === 32;
}

/**
 * Check if the currently logged-in user is an Operation role (Role ID 20 or 32)
 */
function isOperationRole(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $roleId = (int) ($_SESSION['user']['role_id'] ?? 0);
    return in_array($roleId, [20, 32], true);
}

/**
 * Check if the current user can approve operational processes.
 * Returns false for Role ID 32 (Admin Operation), true otherwise.
 */
function canApproveProcess(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $roleId = (int) ($_SESSION['user']['role_id'] ?? 0);
    if ($roleId === 32) {
        return false;
    }
    return true;
}

/**
 * Check if an uploaded file exists in public/uploads/{module}/ and return URL and existence status.
 *
 * @param string $module
 * @param string|null $filename
 * @return array ['exists' => bool, 'url' => string, 'filename' => string, 'cleanName' => string]
 */
function getUploadFileDetails($module, $filename): array
{
    if (empty($filename)) {
        return [
            'exists' => false,
            'url' => '',
            'filename' => '',
            'cleanName' => ''
        ];
    }

    $rootPath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
    $module = trim($module, '/\\');
    $cleanName = basename($filename);
    $decodedName = basename(urldecode($filename));

    $candidates = array_unique([
        $cleanName,
        $decodedName,
        rawurlencode($decodedName),
        str_replace(' ', '%20', $cleanName),
        str_replace('%20', ' ', $cleanName),
    ]);

    $baseDirs = [
        $rootPath . "/public/uploads/{$module}/",
        $rootPath . "/uploads/{$module}/",
        $rootPath . "/public/public/uploads/{$module}/",
    ];

    $foundFile = null;
    $foundDirType = null;

    foreach ($baseDirs as $dir) {
        foreach ($candidates as $cand) {
            if (file_exists($dir . $cand)) {
                $foundFile = $cand;
                $foundDirType = $dir;
                break 2;
            }
        }
    }

    $baseUrl = $GLOBALS['base_url'] ?? '';

    if ($foundFile !== null) {
        if (strpos($foundDirType, '/public/public/uploads/') !== false) {
            $prefix = $baseUrl . "/public/public/uploads/{$module}/";
        } elseif (strpos($foundDirType, '/uploads/' . $module) !== false && strpos($foundDirType, '/public/uploads/') === false) {
            $prefix = $baseUrl . "/uploads/{$module}/";
        } else {
            $prefix = $baseUrl . "/public/uploads/{$module}/";
        }

        return [
            'exists' => true,
            'url' => $prefix . rawurlencode(basename(urldecode($foundFile))),
            'filename' => $decodedName,
            'cleanName' => $cleanName
        ];
    }

    return [
        'exists' => false,
        'url' => $baseUrl . "/public/uploads/{$module}/" . rawurlencode($decodedName),
        'filename' => $decodedName,
        'cleanName' => $cleanName
    ];
}

/**
 * Convenience wrapper for Project Other Costs attachments
 */
function getProjectOtherCostFileDetails($filename): array
{
    return getUploadFileDetails('project_other_costs', $filename);
}

/**
 * Return list of all scheduled & operating banks in Bangladesh
 */
function getBangladeshBanks(): array
{
    $banks = [
        // State-owned Commercial Banks
        "Agrani Bank PLC",
        "Bangladesh Development Bank PLC (BDBL)",
        "BASIC Bank Limited",
        "Janata Bank PLC",
        "Rupali Bank PLC",
        "Sonali Bank PLC",

        // Specialized Banks
        "Ansar-VDP Unnayan Bank",
        "Bangladesh Krishi Bank",
        "Grameen Bank",
        "Karmasangsthan Bank",
        "Probashi Kallyan Bank",
        "Rajshahi Krishi Unnayan Bank (RAKUB)",

        // Private Commercial Banks (Conventional)
        "AB Bank PLC",
        "Bank Asia PLC",
        "Bengal Commercial Bank PLC",
        "BRAC Bank PLC",
        "Citizens Bank PLC",
        "City Bank PLC",
        "Community Bank Bangladesh PLC",
        "Dhaka Bank PLC",
        "Dutch-Bangla Bank PLC",
        "Eastern Bank PLC (EBL)",
        "IFIC Bank PLC",
        "Jamuna Bank PLC",
        "Meghna Bank PLC",
        "Mercantile Bank PLC",
        "Midland Bank PLC",
        "Modhumoti Bank PLC",
        "Mutual Trust Bank PLC (MTB)",
        "National Bank Limited",
        "NCC Bank PLC",
        "NRB Bank PLC",
        "NRB Commercial Bank PLC (NRBC Bank)",
        "ONE Bank PLC",
        "Padma Bank PLC",
        "Premier Bank PLC",
        "Prime Bank PLC",
        "Pubali Bank PLC",
        "Shimanto Bank PLC",
        "South Bangla Agriculture & Commerce Bank PLC (SBAC Bank)",
        "Southeast Bank PLC",
        "Standard Bank PLC",
        "Trust Bank Limited",
        "United Commercial Bank PLC (UCB)",
        "Uttara Bank PLC",

        // Private Commercial Banks (Islami Shariah-based)
        "Al-Arafah Islami Bank PLC",
        "EXIM Bank PLC",
        "First Security Islami Bank PLC",
        "Global Islami Bank PLC",
        "ICB Islamic Bank Limited",
        "Islami Bank Bangladesh PLC",
        "Shahjalal Islami Bank PLC",
        "Social Islami Bank PLC (SIBL)",
        "Union Bank PLC",

        // Foreign Commercial Banks
        "Bank Alfalah",
        "Citibank N.A.",
        "Commercial Bank of Ceylon",
        "Habib Bank Limited",
        "HSBC Bangladesh",
        "National Bank of Pakistan",
        "Standard Chartered Bank",
        "State Bank of India",
        "Woori Bank",
    ];

    sort($banks);
    $banks[] = "Other Country / Foreign Bank";
    $banks[] = "Other Bank";
    return $banks;
}

/**
 * Get Chart of Accounts list (Expense type only) for dropdowns.
 */
function getCOAExpenseList($db) {
    $list = [];
    $res = $db->query("
        SELECT c.id, c.account_code, c.account_name, c.account_type, c.parent_id,
               p.account_name as parent_name
        FROM chart_of_accounts c
        LEFT JOIN chart_of_accounts p ON p.id = c.parent_id
        WHERE c.account_type = 'Expense'
        ORDER BY c.account_code ASC
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $list[] = $row;
        }
    }
    return $list;
}

/**
 * Render a searchable COA dropdown for expense modules using Select2.
 * $selected = currently saved account_id
 * $name = field name
 * $uid = unique suffix (not strictly needed for select2 but kept for signature compatibility)
 */
function renderCOADropdown($coaList, $selected = null, $name = 'account_id', $required = false, $uid = 'coa1') {
    $optionsHtml = '';
    foreach ($coaList as $c) {
        $label = $c['account_code'] . ' - ' . $c['account_name'];
        if (!empty($c['parent_name'])) {
            $label .= ' (' . $c['parent_name'] . ')';
        }
        $sel = ((int)$selected === (int)$c['id']) ? 'selected' : '';
        $optionsHtml .= '<option value="' . (int)$c['id'] . '" ' . $sel . '>' . htmlspecialchars($label) . '</option>';
    }

    $reqAttr = $required ? 'required' : '';
    
    $html = <<<HTML
<div class="mb-3">
    <label class="form-label fw-semibold fs-13 mb-1" for="{$name}_{$uid}">
        <i class="fa-solid fa-tag me-1 text-primary" style="font-size:11px;"></i> Accounts Expense Type
    </label>
    <select name="{$name}" id="{$name}_{$uid}" class="form-select select2" {$reqAttr} style="width: 100%;">
        <option value="">-- Select Expense Ledger --</option>
        {$optionsHtml}
    </select>
</div>
HTML;
    return $html;
}
