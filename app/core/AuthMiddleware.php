<?php

/**
 * Centralized Bearer Token (JWT) + Role/Permission Authorization Middleware.
 *
 * Enforces authentication & route-level RBAC before any controller executes:
 *  - Verifies Authorization: Bearer <jwt> header OR HttpOnly erp_auth_token cookie.
 *  - Auto-syncs role/permission changes immediately via app/tmp/rbac_version.json
 *    and kicks out deactivated/resigned/terminated employees.
 *  - Returns HTTP 403 Forbidden (JSON for API/AJAX, 403 view for browser) and logs
 *    unauthorized attempts via native PHP error_log().
 *  - Zero changes to existing $_SESSION['user'] structure or business helpers.
 */
class AuthMiddleware
{
    private static ?array $policyCache = null;
    private static ?array $routesCache = null;

    public static function isStrictUser(): bool
    {
        return !empty($_SESSION['user']['is_strict_rbac']) && ((int) ($_SESSION['user']['role_id'] ?? 0) !== 1);
    }

    public static function getAllRoutes(): array
    {
        if (self::$routesCache === null) {
            $root = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
            $files = [
                $root . '/app/routes/web.php',
                $root . '/app/routes/crm.php',
                $root . '/app/routes/hrm.php',
                $root . '/app/routes/construction.php',
                $root . '/app/routes/accounts.php',
            ];
            $merged = [];
            foreach ($files as $file) {
                if (is_file($file)) {
                    $r = require $file;
                    if (is_array($r)) {
                        $merged = array_merge($merged, $r);
                    }
                }
            }
            self::$routesCache = $merged;
        }
        return self::$routesCache;
    }

    private static function normalizeUrlToRoute(string $href): ?string
    {
        $href = trim($href);
        if (
            $href === ''
            || $href === '#'
            || str_starts_with($href, '#')
            || stripos($href, 'javascript:') === 0
            || stripos($href, 'mailto:') === 0
            || stripos($href, 'tel:') === 0
        ) {
            return null;
        }

        if (preg_match('#^https?://#i', $href)) {
            $parsed = parse_url($href);
            $host = strtolower((string) ($parsed['host'] ?? ''));
            $currHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
            if ($host !== '' && $currHost !== '' && $host !== explode(':', $currHost)[0]) {
                return null;
            }
            $href = (string) ($parsed['path'] ?? '');
        }

        $path = strtok($href, '?#');
        $route = trim((string) $path, '/');

        $baseUrl = trim((string) ($GLOBALS['base_url'] ?? '/TPHL-ERP'), '/');
        if ($baseUrl !== '' && ($route === $baseUrl || str_starts_with($route, $baseUrl . '/'))) {
            $route = ltrim(substr($route, strlen($baseUrl)), '/');
        }

        return trim($route, '/');
    }

    private static function resolveRouteTarget(string $route): ?array
    {
        $routes = self::getAllRoutes();
        if (isset($routes[$route]) && is_array($routes[$route])) {
            return $routes[$route];
        }
        foreach ($routes as $pattern => $routeInfo) {
            if (is_string($pattern) && preg_match("#^$pattern$#", $route)) {
                return is_array($routeInfo) ? $routeInfo : null;
            }
        }
        return null;
    }

    /**
     * Non-exiting mirror of helper.php's checkDashboardAccess() rules so sidebar filtering
     * never displays a dashboard link that checkDashboardAccess() would reject with 403.
     */
    private static function willPassDashboardCheck(string $route): bool
    {
        static $dashboardRoutes = [
            'home', 'employee-dashboard', 'sales-dashboard', 'sales-team-head-dashboard',
            'team-dashboard', 'team-overview-dashboard', 'my-dashboard', 'hrm-dashboard',
            'accounts-dashboard', 'dashboard', 'dashboard/get-statistics', 'financial-dashboard',
            'ced-dashboard', 'digital-marketing-dashboard', 'digital-marketing-executive-dashboard',
            'whatsapp-dashboard', 'con-dashboard', 'operations-dashboard', 'con-site-engineer-dashboard',
            'qc-dashboard', 'qc-audit-dashboard', 'land-dashboard', 'draft-dashboard',
            'purchase-team-lead-dashboard', 'sr-executive-dashboard', 'purchase-executive-dashboard',
            'project-architecture-dashboard', 'estimator-dashboard', 'project-structural-design-dashboard',
        ];

        if (!in_array($route, $dashboardRoutes, true)) {
            return true;
        }

        if (function_exists('getRoleDashboardRoute') && $route === getRoleDashboardRoute()) {
            return true;
        }

        $user      = $_SESSION['user'] ?? [];
        $userId    = (int) ($user['id'] ?? 0);
        $roleId    = (int) ($user['role_id'] ?? 0);
        $priRoleId = (int) ($user['primary_role_id'] ?? 0);
        $secRoleId = (int) ($user['secondary_role_id'] ?? 0);
        $roleName  = strtolower(trim((string) ($user['role_name'] ?? '')));

        $isSalesMgr = function_exists('isSalesManager') && isSalesManager();
        $mgmtRoles  = $isSalesMgr ? [1, 3, 33, 34, 35] : [1, 3, 33, 34, 35, 38, 42];
        $isMgmt     = !$isSalesMgr && (
            in_array($roleId, $mgmtRoles, true)
            || in_array($priRoleId, $mgmtRoles, true)
            || in_array($secRoleId, $mgmtRoles, true)
            || (function_exists('isDirectorAdmin') && isDirectorAdmin())
            || $userId === 94
        );
        $hasPerm = fn($p) => function_exists('hasPermission') && hasPermission($p);
        $hasRole = fn(array $r) => in_array($roleId, $r, true);

        switch ($route) {
            case 'home':
                return $isMgmt || ($hasPerm('role & permission') && $roleId !== 9 && !(function_exists('isClientsCommunicated') && isClientsCommunicated()) && $roleId !== 7);
            case 'employee-dashboard':
                return self::isStrictUser() || (!$isMgmt && $roleId !== 9 && ($roleId === 0 || $roleId === 2 || $hasPerm('Employee Dashboard')));
            case 'sales-dashboard':
                return $isMgmt || $isSalesMgr || $hasRole([5, 9, 32]) || $secRoleId === 9 || $hasPerm('sales & business');
            case 'sales-team-head-dashboard':
                return $isMgmt || $isSalesMgr || $hasRole([9, 32]) || $secRoleId === 9 || ($hasPerm('sales & business') && $roleId === 9);
            case 'team-dashboard':
            case 'team-overview-dashboard':
                return $isMgmt || $isSalesMgr || $hasRole([5, 8, 9, 32]) || $secRoleId === 9 || $hasPerm('sales & business') || $hasPerm('add Lead') || !empty($user['is_team_leader']) || !empty($user['is_sales_co_leader']) || !empty($user['team_id']);
            case 'my-dashboard':
                return $hasRole([5, 8]) || ($hasPerm('add Lead') && $roleId !== 9 && !$isMgmt);
            case 'hrm-dashboard':
                return $isMgmt || $hasRole([4]) || ($hasPerm('Hr Manage') && $roleId !== 9) || $hasPerm('HRM Management');
            case 'accounts-dashboard':
            case 'dashboard':
            case 'dashboard/get-statistics':
                return $isMgmt || $hasRole([6, 30, 36]) || $hasPerm('accounts manage') || (function_exists('isAccountsExecutive') && isAccountsExecutive()) || strpos($roleName, 'account') !== false;
            case 'financial-dashboard':
                return $isMgmt || $hasRole([6, 30]) || ($hasPerm('accounts manage') && !(function_exists('isAccountsExecutive') && isAccountsExecutive()));
            case 'ced-dashboard':
                return (function_exists('isCedUser') && isCedUser()) && $roleId !== 9;
            case 'digital-marketing-dashboard':
                return $isMgmt || $hasRole([10]) || $secRoleId === 10 || $hasPerm('Digital Marketing Panel');
            case 'digital-marketing-executive-dashboard':
                return $isMgmt || $hasRole([10, 11]) || in_array($secRoleId, [10, 11], true) || $hasPerm('Upload CSV') || $hasPerm('Digital Marketing Panel');
            case 'whatsapp-dashboard':
                return in_array($roleId, [1, 3, 38], true) || $hasPerm('whatsapp panel');
            case 'con-dashboard':
                return $isMgmt || $hasRole([15, 22, 23]) || $hasPerm('Construction Management');
            case 'operations-dashboard':
                return $isMgmt || $hasRole([20, 32]) || (function_exists('isOperationRole') && isOperationRole());
            case 'con-site-engineer-dashboard':
                return $isMgmt || $hasRole([12, 15, 22]) || $hasPerm('site engineer dashboard');
            case 'qc-dashboard':
                return $isMgmt || $hasRole([13, 15, 20, 22, 24, 25]) || $hasPerm('QC Dashboard') || $hasPerm('QC & Internal Audit');
            case 'qc-audit-dashboard':
                return $isMgmt || $hasRole([24, 25]) || $hasPerm('QC & Internal Audit') || strpos($roleName, 'qc & internal audit') !== false;
            case 'land-dashboard':
                return $isMgmt || $hasRole([14, 15, 22]) || ($hasPerm('Land Study') && !$hasPerm('Soil tests'));
            case 'draft-dashboard':
                return $isMgmt || $hasRole([15, 16, 22]) || ($hasPerm('Project Draft Design') && !$hasPerm('Architect Design') && !$hasPerm('Material Issue'));
            case 'purchase-team-lead-dashboard':
                return $isMgmt || $hasRole([17, 20, 22, 32]) || ($roleId !== 31 && $hasPerm('Purchase order') && $hasPerm('Vendor Manage') && $hasPerm('Material Manage'));
            case 'sr-executive-dashboard':
                return $isMgmt || $hasRole([17, 31]);
            case 'purchase-executive-dashboard':
                return $isMgmt || $hasRole([17, 23, 31]);
            case 'project-architecture-dashboard':
                return $isMgmt || $hasRole([15, 18, 22]) || ($hasPerm('Architect Design') && !$hasPerm('Material Issue'));
            case 'estimator-dashboard':
                return $isMgmt || $hasRole([15, 19, 22]) || $hasPerm('Estimator dashboard');
            case 'project-structural-design-dashboard':
                return $isMgmt || $hasRole([15, 21, 22]) || ($hasPerm('Project structure design') && !$hasPerm('Material Issue'));
        }
        return false;
    }

    /**
     * Check whether the currently logged-in user can access a given URL/route without hitting 403.
     * Single source of truth shared between UI link visibility and AuthMiddleware enforcement.
     */
    public static function canAccessUrl(string $href): bool
    {
        $route = self::normalizeUrlToRoute($href);
        if ($route === null) {
            return true;
        }
        if (self::isPublicRoute($route)) {
            return true;
        }

        $target = self::resolveRouteTarget($route);
        if ($target === null) {
            return false;
        }

        if (!self::willPassDashboardCheck($route)) {
            return false;
        }

        $controller = (string) ($target['controller'] ?? '');
        $method     = (string) ($target['method'] ?? '');
        if ($controller === '' || $method === '') {
            return false;
        }

        $policy         = self::getPolicy();
        $actionRule     = $policy['action_rules'][$controller . '@' . $method] ?? null;
        $controllerRule = $policy['controller_rules'][$controller] ?? null;

        if (self::isStrictUser()) {
            return self::evaluateStrictRule($controller, $method, $actionRule, $controllerRule);
        }

        if ($actionRule !== null) {
            return self::evaluateRule($actionRule, $policy, $controller);
        }
        if (in_array($controller, $policy['authenticated_common_controllers'] ?? [], true)) {
            return true;
        }
        if ($controllerRule !== null) {
            return self::evaluateRule($controllerRule, $policy, $controller);
        }
        return self::evaluateRule(['roles' => $policy['management_roles'] ?? [1, 3]], $policy, $controller);
    }

    /**
     * Find a clean static GET landing route for a controller (used to auto-surface
     * newly created DB-mapped permissions in the sidebar for strict users).
     */
    private static function findLandingRouteForController(string $controllerName): ?string
    {
        $routes = self::getAllRoutes();
        $bestIndex = null;
        $bestList = null;
        $bestOther = null;

        foreach ($routes as $pattern => $info) {
            if (($info['controller'] ?? '') !== $controllerName) {
                continue;
            }
            if (!is_string($pattern) || $pattern === '' || preg_match('/[()\[\]^$*+?{}|\\\\]/', $pattern)) {
                continue;
            }
            $lowerPattern = strtolower($pattern);
            if (preg_match('#^(api/|store-|update-|delete-|remove-|save-|approve-|reject-|toggle-|ajax|export-|download-|import-|print-|preview-|edit-|create-)#', $lowerPattern)) {
                continue;
            }
            if (preg_match('/(pdf|csv|excel|download|export|print)$/i', $lowerPattern)) {
                continue;
            }
            $method = (string) ($info['method'] ?? '');
            if (preg_match('/^(store|update|delete|destroy|remove|save|approve|reject|submit|toggle|import|export|download|print|preview|ajax|fetch|check|search|get[A-Z])/i', $method)) {
                continue;
            }
            if (!self::canAccessUrl('/' . $pattern)) {
                continue;
            }
            if ($method === 'index') {
                $bestIndex = $pattern;
                break;
            }
            if ($bestList === null && preg_match('/(list|dashboard|overview|report|manage)/i', $method . ' ' . $lowerPattern)) {
                $bestList = $pattern;
            } elseif ($bestOther === null) {
                $bestOther = $pattern;
            }
        }

        return $bestIndex ?? $bestList ?? $bestOther;
    }

    private static function formatControllerLabel(string $controllerName): string
    {
        $short = strpos($controllerName, '\\') !== false
            ? substr($controllerName, strrpos($controllerName, '\\') + 1)
            : $controllerName;
        $short = preg_replace('/Controller$/', '', $short);
        $short = preg_replace('/^Con_/', '', $short);
        $short = str_replace('_', ' ', $short);
        $short = preg_replace('/([a-z])([A-Z])/', '$1 $2', $short);
        return trim($short) ?: $controllerName;
    }

    /**
     * Filter rendered sidebar <ul class="main-menu"> HTML for Strict RBAC users so:
     *  1. Zero unauthorized links appear (and zero visible links ever produce 403).
     *  2. Empty dropdown menus and orphan category headers are cleanly removed.
     *  3. Dynamically mapped permission_controllers not already in the sidebar get a clean link.
     * Legacy roles (is_strict_rbac = 0) bypass this completely.
     */
    public static function filterStrictSidebarHtml(string $menuHtml, string $baseUrl = '', string $currentRoute = ''): string
    {
        if (!self::isStrictUser() || !class_exists('DOMDocument') || trim($menuHtml) === '') {
            return $menuHtml;
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="__rbac_sb_root__">' . $menuHtml . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (!$loaded) {
            return $menuHtml;
        }

        $xpath = new DOMXPath($dom);
        $root = $dom->getElementById('__rbac_sb_root__');
        if (!$root) {
            return $menuHtml;
        }

        $visibleControllers = [];

        // Pass 1: Remove unauthorized <a> links and leaf <li> items with no surviving links
        $anchors = [];
        foreach ($xpath->query('.//a[@href]', $root) as $a) {
            $anchors[] = $a;
        }

        foreach ($anchors as $a) {
            if (!$a->parentNode) {
                continue;
            }
            $href = trim((string) $a->getAttribute('href'));
            $route = self::normalizeUrlToRoute($href);
            if ($route === null) {
                continue;
            }

            if (self::canAccessUrl($href)) {
                $cls = ' ' . $a->getAttribute('class') . ' ';
                if (strpos($cls, ' d-none ') === false) {
                    $target = self::resolveRouteTarget($route);
                    if ($target && !empty($target['controller'])) {
                        $visibleControllers[$target['controller']] = true;
                    }
                }
                continue;
            }

            // Unauthorized link: remove anchor, and if its parent <li> is a leaf with no links left, remove <li>
            $parentLi = null;
            $cursor = $a->parentNode;
            while ($cursor instanceof DOMElement) {
                if (strtolower($cursor->tagName) === 'li') {
                    $parentLi = $cursor;
                    break;
                }
                $cursor = $cursor->parentNode;
            }

            $a->parentNode->removeChild($a);

            if ($parentLi && $parentLi->parentNode) {
                $hasChildUl = $xpath->query('.//ul', $parentLi)->length > 0;
                $hasAnyLink = $xpath->query('.//a[@href]', $parentLi)->length > 0;
                if (!$hasChildUl && !$hasAnyLink) {
                    $parentLi->parentNode->removeChild($parentLi);
                }
            }
        }

        // Pass 2: Prune empty <ul> dropdowns and empty parent <li> elements bottom-up
        for ($pass = 0; $pass < 5; $pass++) {
            $removedAny = false;

            $subUls = [];
            foreach ($xpath->query('.//ul[not(contains(concat(" ", normalize-space(@class), " "), " main-menu "))]', $root) as $ul) {
                $subUls[] = $ul;
            }
            foreach ($subUls as $ul) {
                if (!$ul->parentNode) {
                    continue;
                }
                if ($xpath->query('./li', $ul)->length === 0) {
                    $parent = $ul->parentNode;
                    $parent->removeChild($ul);
                    $removedAny = true;

                    if ($parent instanceof DOMElement && strtolower($parent->tagName) === 'li' && $parent->parentNode) {
                        $hasRealLink = false;
                        foreach ($xpath->query('./a[@href]', $parent) as $directA) {
                            if (self::normalizeUrlToRoute((string) $directA->getAttribute('href')) !== null) {
                                $hasRealLink = true;
                                break;
                            }
                        }
                        if (!$hasRealLink && $xpath->query('.//ul', $parent)->length === 0) {
                            $parent->parentNode->removeChild($parent);
                        }
                    }
                }
            }

            // Also remove any remaining has-sub <li> that has no <ul> and no real link
            $hasSubs = [];
            foreach ($xpath->query('.//li[contains(concat(" ", normalize-space(@class), " "), " has-sub ")]', $root) as $li) {
                $hasSubs[] = $li;
            }
            foreach ($hasSubs as $li) {
                if (!$li->parentNode) {
                    continue;
                }
                if ($xpath->query('.//ul', $li)->length === 0) {
                    $hasRealLink = false;
                    foreach ($xpath->query('.//a[@href]', $li) as $link) {
                        if (self::normalizeUrlToRoute((string) $link->getAttribute('href')) !== null) {
                            $hasRealLink = true;
                            break;
                        }
                    }
                    if (!$hasRealLink) {
                        $li->parentNode->removeChild($li);
                        $removedAny = true;
                    }
                }
            }

            if (!$removedAny) {
                break;
            }
        }

        // Pass 3: Remove orphan category headers (<li class="sidebar__menu-category">)
        $mainMenuList = $xpath->query('.//ul[contains(concat(" ", normalize-space(@class), " "), " main-menu ")]', $root);
        $mainMenu = $mainMenuList->length > 0 ? $mainMenuList->item(0) : null;

        if ($mainMenu instanceof DOMElement) {
            $topLis = [];
            foreach ($xpath->query('./li', $mainMenu) as $li) {
                $topLis[] = $li;
            }

            $isCategory = function (DOMElement $el): bool {
                return strpos(' ' . $el->getAttribute('class') . ' ', ' sidebar__menu-category ') !== false;
            };
            $isLogoutLi = function (DOMElement $el) use ($xpath): bool {
                foreach ($xpath->query('.//a[@href]', $el) as $a) {
                    if (self::normalizeUrlToRoute((string) $a->getAttribute('href')) === 'logout') {
                        return true;
                    }
                }
                return false;
            };

            $count = count($topLis);
            for ($i = 0; $i < $count; $i++) {
                if (!$isCategory($topLis[$i])) {
                    continue;
                }
                $hasValidItem = false;
                for ($j = $i + 1; $j < $count; $j++) {
                    if ($isCategory($topLis[$j])) {
                        break;
                    }
                    if (!$isLogoutLi($topLis[$j])) {
                        $hasValidItem = true;
                        break;
                    }
                }
                if (!$hasValidItem && $topLis[$i]->parentNode) {
                    $topLis[$i]->parentNode->removeChild($topLis[$i]);
                }
            }

            // Pass 4: Auto-surface dynamically mapped permission_controllers not yet linked in sidebar
            $dynamicControllers = $_SESSION['user']['allowed_controllers'] ?? [];
            $extraLinks = [];
            if (is_array($dynamicControllers) && !empty($dynamicControllers)) {
                foreach ($dynamicControllers as $ctrlName) {
                    if (isset($visibleControllers[$ctrlName])) {
                        continue;
                    }
                    $landingRoute = self::findLandingRouteForController($ctrlName);
                    if ($landingRoute !== null) {
                        $extraLinks[] = [
                            'route' => $landingRoute,
                            'label' => self::formatControllerLabel($ctrlName),
                        ];
                        $visibleControllers[$ctrlName] = true;
                    }
                }
            }

            if (!empty($extraLinks)) {
                // Find Logout <li> to insert cleanly right before it
                $logoutNode = null;
                foreach ($xpath->query('./li', $mainMenu) as $li) {
                    if ($li instanceof DOMElement && $isLogoutLi($li)) {
                        $logoutNode = $li;
                        break;
                    }
                }

                $base = rtrim($baseUrl !== '' ? $baseUrl : (string) ($GLOBALS['base_url'] ?? '/TPHL-ERP'), '/');

                $catLi = $dom->createElement('li');
                $catLi->setAttribute('class', 'sidebar__menu-category');
                $catSpan = $dom->createElement('span', 'Assigned Modules');
                $catSpan->setAttribute('class', 'category-name');
                $catLi->appendChild($catSpan);
                $logoutNode ? $mainMenu->insertBefore($catLi, $logoutNode) : $mainMenu->appendChild($catLi);

                foreach ($extraLinks as $item) {
                    $isCurr = ($currentRoute !== '' && ($currentRoute === $item['route'] || str_starts_with($currentRoute, $item['route'] . '/')));
                    $li = $dom->createElement('li');
                    $li->setAttribute('class', 'slide' . ($isCurr ? ' active' : ''));

                    $a = $dom->createElement('a');
                    $a->setAttribute('href', $base . '/' . ltrim($item['route'], '/'));
                    $a->setAttribute('class', 'sidebar__menu-item' . ($isCurr ? ' active' : ''));

                    $iconDiv = $dom->createElement('div');
                    $iconDiv->setAttribute('class', 'side-menu__icon');
                    $iconI = $dom->createElement('i');
                    $iconI->setAttribute('class', 'fa-solid fa-grid-2');
                    $iconDiv->appendChild($iconI);
                    $a->appendChild($iconDiv);

                    $labelSpan = $dom->createElement('span');
                    $labelSpan->setAttribute('class', 'sidebar__menu-label');
                    $labelSpan->appendChild($dom->createTextNode($item['label']));
                    $a->appendChild($labelSpan);

                    $li->appendChild($a);
                    $logoutNode ? $mainMenu->insertBefore($li, $logoutNode) : $mainMenu->appendChild($li);
                }
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        return $out !== '' ? $out : $menuHtml;
    }

    private static function getVersionFilePath(): string
    {
        $root = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        return $root . '/app/tmp/rbac_version.json';
    }

    public static function getPolicy(): array
    {
        if (self::$policyCache === null) {
            $root = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
            self::$policyCache = require $root . '/app/config/route_permissions.php';
        }
        return self::$policyCache;
    }

    public static function isAjaxOrApiRequest(?string $route = null): bool
    {
        $route = trim((string) ($route ?? ($GLOBALS['route'] ?? '')), '/');
        if (str_starts_with($route, 'api/')) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        }
        if (!empty($_POST['ajax']) || !empty($_GET['ajax'])) {
            return true;
        }
        if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
            return true;
        }
        if (JwtToken::extractBearerHeader() !== null) {
            return true;
        }
        return false;
    }

    public static function getClientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }
        return trim((string) $ip);
    }

    /**
     * Check whether a route is explicitly public (no login/token required).
     */
    public static function isPublicRoute(string $route): bool
    {
        $route = trim($route, '/');
        $policy = self::getPolicy();

        if (in_array($route, $policy['public_routes'] ?? [], true)) {
            return true;
        }

        foreach ($policy['public_prefixes'] ?? [] as $prefix) {
            if (str_starts_with($route, $prefix)) {
                return true;
            }
        }

        // Public verified payment receipt link requires an explicit verification token
        if (
            ($route === 'payment-invoice' || str_starts_with($route, 'payment-invoice/'))
            && !empty($_GET['token'])
        ) {
            return true;
        }

        // Public mobile read-only poll endpoints (keep POST /api/polls create protected)
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'GET' && ($route === 'api/polls' || preg_match('#^api/polls/\d+$#', $route))) {
            return true;
        }

        return false;
    }

    /**
     * Read current RBAC version map from app/tmp/rbac_version.json.
     */
    private static function readVersions(): array
    {
        $file = self::getVersionFilePath();
        if (!is_file($file)) {
            return ['global' => 1, 'roles' => [], 'users' => []];
        }
        $raw = @file_get_contents($file);
        if (!$raw) {
            return ['global' => 1, 'roles' => [], 'users' => []];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return ['global' => 1, 'roles' => [], 'users' => []];
        }
        return [
            'global' => (int) ($data['global'] ?? 1),
            'roles'  => is_array($data['roles'] ?? null) ? $data['roles'] : [],
            'users'  => is_array($data['users'] ?? null) ? $data['users'] : [],
        ];
    }

    private static function writeVersions(array $data): void
    {
        $file = self::getVersionFilePath();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($file, json_encode($data, JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    public static function getEffectiveVersion(int $userId, int $roleId): int
    {
        $v = self::readVersions();
        $global = (int) ($v['global'] ?? 1);
        $roleV  = (int) ($v['roles'][(string) $roleId] ?? 0);
        $userV  = (int) ($v['users'][(string) $userId] ?? 0);
        return max(1, $global + $roleV + $userV);
    }

    /**
     * Call whenever a role's permissions change so active sessions/tokens refresh immediately.
     */
    public static function bumpRoleVersion(int $roleId): void
    {
        if ($roleId <= 0) {
            self::bumpGlobalVersion();
            return;
        }
        $v = self::readVersions();
        $key = (string) $roleId;
        $v['roles'][$key] = ((int) ($v['roles'][$key] ?? 0)) + 1;
        self::writeVersions($v);
    }

    /**
     * Call whenever a user's role or status changes.
     */
    public static function bumpUserVersion(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $v = self::readVersions();
        $key = (string) $userId;
        $v['users'][$key] = ((int) ($v['users'][$key] ?? 0)) + 1;
        self::writeVersions($v);
    }

    /**
     * Call when a global permission is updated or deleted.
     */
    public static function bumpGlobalVersion(): void
    {
        $v = self::readVersions();
        $v['global'] = ((int) ($v['global'] ?? 1)) + 1;
        self::writeVersions($v);
    }

    /**
     * Step 1: Authenticate via Bearer JWT header, HttpOnly cookie, or existing active PHP session.
     * Supports stateless Bearer API requests as well as standard browser sessions.
     */
    public static function authenticate(mysqli $db, string $route): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $bearerHeader = JwtToken::extractBearerHeader();
        if ($bearerHeader !== null) {
            $payload = JwtToken::verify($bearerHeader);
            if ($payload === null) {
                self::deny401($route, 'Invalid or expired Bearer token.');
            }

            $userId = (int) $payload['sub'];
            if (empty($_SESSION['user']) || (int) ($_SESSION['user']['id'] ?? 0) !== $userId) {
                if (!self::hydrateSessionFromUserId($db, $userId, (int) ($payload['role_id'] ?? 0))) {
                    self::deny401($route, 'Account not found or inactive.');
                }
            }

            return $payload;
        }

        // Browser / cookie-based request: verify session via existing checkLogin()
        checkLogin();

        $sessionUser = $_SESSION['user'] ?? [];
        $sessionUserId = (int) ($sessionUser['id'] ?? 0);
        $cookieToken = $_COOKIE[JwtToken::COOKIE_NAME] ?? ($_SESSION['auth_token'] ?? null);
        $payload = JwtToken::verify($cookieToken);

        // If valid PHP session exists without a valid token (e.g., pre-existing session before deploy),
        // seamlessly issue a signed Bearer JWT cookie so no active user is disrupted.
        if ($payload === null || (int) $payload['sub'] !== $sessionUserId) {
            $roleId = (int) ($sessionUser['role_id'] ?? 0);
            $pv = self::getEffectiveVersion($sessionUserId, $roleId);
            JwtToken::issueForSessionUser($sessionUser, $pv);
            $payload = [
                'sub'               => $sessionUserId,
                'role_id'           => $roleId,
                'primary_role_id'   => (int) ($sessionUser['primary_role_id'] ?? $roleId),
                'secondary_role_id' => !empty($sessionUser['secondary_role_id']) ? (int) $sessionUser['secondary_role_id'] : null,
                'dept_id'           => !empty($sessionUser['department_id']) ? (int) $sessionUser['department_id'] : null,
                'pv'                => $pv,
            ];
        }

        return $payload;
    }

    private static function fetchRoleStrictFlag(mysqli $db, int $roleId): int
    {
        if ($roleId <= 0) {
            return 0;
        }
        $stmt = @$db->prepare("SELECT COALESCE(is_strict_rbac, 0) AS is_strict_rbac FROM roles WHERE id = ? LIMIT 1");
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param("i", $roleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int) ($row['is_strict_rbac'] ?? 0);
    }

    /**
     * Fetch controller class names mapped to active permissions of a role via permission_controllers.
     */
    public static function fetchRoleDynamicControllers(mysqli $db, int $roleId): array
    {
        if ($roleId <= 0) {
            return [];
        }
        $stmt = @$db->prepare(
            "SELECT DISTINCT pc.controller_name
             FROM permission_controllers pc
             INNER JOIN role_permissions rp ON rp.permission_id = pc.permission_id
             INNER JOIN permissions p ON p.id = pc.permission_id
             WHERE rp.role_id = ? AND p.status = 1"
        );
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("i", $roleId);
        $stmt->execute();
        $res = $stmt->get_result();
        $controllers = [];
        while ($row = $res->fetch_assoc()) {
            if (!empty($row['controller_name'])) {
                $controllers[] = $row['controller_name'];
            }
        }
        $stmt->close();
        return $controllers;
    }

    public static function hasDynamicControllerAccess(string $controllerName): bool
    {
        $allowed = $_SESSION['user']['allowed_controllers'] ?? [];
        return is_array($allowed) && in_array($controllerName, $allowed, true);
    }

    /**
     * Essential actions always permitted for authenticated strict-RBAC users
     * so login landing, own profile, role switching, and layout background pings work cleanly.
     */
    private static function isStrictEssentialAction(string $controllerName, string $methodName): bool
    {
        static $essentialActions = [
            'LoginController@updateActivity'                 => true,
            'SwitchRoleController@switchRole'                => true,
            'EmployeeDashboardController@index'              => true,
            'EmployeeDashboardController@myProfile'          => true,
            'EmployeeDashboardController@updateProfilePhoto' => true,
            'EmployeeDashboardController@updateProfileInfo'  => true,
            'UserController@show'                            => true,
            'UserController@edit'                            => true,
            'UserController@update'                          => true,
            'ApprovalRequestController@getActionableAlerts'  => true,
            'HrmApiController@triggerLoginReminder'          => true,
            'NotificationController@index'                   => true,
            'NotificationController@unreadCount'             => true,
            'NotificationController@markRead'                => true,
            'NotificationController@markAllRead'             => true,
        ];
        return isset($essentialActions[$controllerName . '@' . $methodName]);
    }

    /**
     * Hydrate $_SESSION['user'] for a valid stateless Bearer JWT API request.
     */
    private static function hydrateSessionFromUserId(mysqli $db, int $userId, int $tokenRoleId): bool
    {
        $stmt = @$db->prepare(
            "SELECT u.*, LOWER(r.name) AS role_name, COALESCE(r.is_strict_rbac, 0) AS primary_is_strict,
                    des.name AS designation_name, des.id AS designation_id,
                    dept.name AS department_name, dept.id AS department_id,
                    e.id AS employee_db_id, e.is_team_leader, e.is_sales_co_leader,
                    e.team_id AS emp_team_id, e.employee_status
             FROM users u
             LEFT JOIN roles r ON u.role_id = r.id
             LEFT JOIN designations des ON u.designation_id = des.id
             LEFT JOIN departments dept ON des.department_id = dept.id
             LEFT JOIN employees e ON e.user_id = u.id
             WHERE u.id = ? LIMIT 1"
        );
        if (!$stmt) {
            $stmt = $db->prepare(
                "SELECT u.*, LOWER(r.name) AS role_name, des.name AS designation_name, des.id AS designation_id,
                        dept.name AS department_name, dept.id AS department_id,
                        e.id AS employee_db_id, e.is_team_leader, e.is_sales_co_leader,
                        e.team_id AS emp_team_id, e.employee_status
                 FROM users u
                 LEFT JOIN roles r ON u.role_id = r.id
                 LEFT JOIN designations des ON u.designation_id = des.id
                 LEFT JOIN departments dept ON des.department_id = dept.id
                 LEFT JOIN employees e ON e.user_id = u.id
                 WHERE u.id = ? LIMIT 1"
            );
        }
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            return false;
        }

        $empStatus = strtolower(trim((string) ($user['employee_status'] ?? '')));
        if ($empStatus !== '' && in_array($empStatus, ['inactive', 'resigned', 'terminated'], true)) {
            return false;
        }

        $primaryRoleId   = (int) ($user['role_id'] ?? 0);
        $secondaryRoleId = !empty($user['secondary_role_id']) ? (int) $user['secondary_role_id'] : null;

        // Only honor token's active role if it matches user's actual primary or secondary role in DB
        $activeRoleId = ($tokenRoleId > 0 && ($tokenRoleId === $primaryRoleId || $tokenRoleId === $secondaryRoleId))
            ? $tokenRoleId
            : $primaryRoleId;

        $activeRoleName = strtolower((string) ($user['role_name'] ?? ''));
        $activeIsStrict = (int) ($user['primary_is_strict'] ?? 0);
        if ($activeRoleId !== $primaryRoleId) {
            $rStmt = $db->prepare("SELECT LOWER(name) AS role_name FROM roles WHERE id = ? LIMIT 1");
            if ($rStmt) {
                $rStmt->bind_param("i", $activeRoleId);
                $rStmt->execute();
                $rRow = $rStmt->get_result()->fetch_assoc();
                $rStmt->close();
                if ($rRow && !empty($rRow['role_name'])) {
                    $activeRoleName = $rRow['role_name'];
                }
            }
            $activeIsStrict = self::fetchRoleStrictFlag($db, $activeRoleId);
        }

        $userModel = new User($db);

        $_SESSION['user'] = [
            'id'                  => (int) $user['id'],
            'full_name'           => $user['full_name'] ?? '',
            'user_name'           => $user['user_name'] ?? '',
            'email'               => $user['email'] ?? '',
            'role_id'             => $activeRoleId,
            'primary_role_id'     => $primaryRoleId,
            'secondary_role_id'   => $secondaryRoleId,
            'team_id'             => $user['emp_team_id'] ?? $user['team_id'] ?? null,
            'employee_id'         => $user['employee_id'] ?? null,
            'employee_db_id'      => $user['employee_db_id'] ?? null,
            'role_name'           => $activeRoleName,
            'is_strict_rbac'      => $activeIsStrict,
            'designation_name'    => strtolower((string) ($user['designation_name'] ?? '')),
            'department_name'     => strtolower((string) ($user['department_name'] ?? '')),
            'department_id'       => $user['department_id'] ?? null,
            'designation_id'      => $user['designation_id'] ?? null,
            'is_team_leader'      => (int) ($user['is_team_leader'] ?? 0),
            'is_sales_co_leader'  => (int) ($user['is_sales_co_leader'] ?? 0),
            'permissions'         => $userModel->getPermissionsByRole($activeRoleId),
            'allowed_controllers' => self::fetchRoleDynamicControllers($db, $activeRoleId),
        ];

        return true;
    }

    /**
     * Step 2: Live sync user active status, role changes, and permission updates.
     * Ensures revoked roles/permissions take effect immediately without waiting for logout.
     */
    private static function syncUserAndPermissions(mysqli $db, array $tokenPayload, string $route): void
    {
        if (empty($_SESSION['user']['id'])) {
            return;
        }

        $userId = (int) $_SESSION['user']['id'];
        $activeRoleId = (int) ($_SESSION['user']['role_id'] ?? 0);

        $stmt = @$db->prepare(
            "SELECT u.role_id, u.secondary_role_id, LOWER(r.name) AS primary_role_name,
                    COALESCE(r.is_strict_rbac, 0) AS primary_is_strict, e.employee_status
             FROM users u
             LEFT JOIN roles r ON u.role_id = r.id
             LEFT JOIN employees e ON e.user_id = u.id
             WHERE u.id = ? LIMIT 1"
        );
        if (!$stmt) {
            $stmt = $db->prepare(
                "SELECT u.role_id, u.secondary_role_id, LOWER(r.name) AS primary_role_name, e.employee_status
                 FROM users u
                 LEFT JOIN roles r ON u.role_id = r.id
                 LEFT JOIN employees e ON e.user_id = u.id
                 WHERE u.id = ? LIMIT 1"
            );
        }

        $dbPrimaryRoleId   = $activeRoleId;
        $dbSecondaryRoleId = !empty($_SESSION['user']['secondary_role_id']) ? (int) $_SESSION['user']['secondary_role_id'] : null;
        $dbPrimaryRoleName = (string) ($_SESSION['user']['role_name'] ?? '');
        $dbPrimaryIsStrict = (int) ($_SESSION['user']['is_strict_rbac'] ?? 0);

        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) {
                self::forceLogoutAndDeny($route, 'User account no longer exists.');
            }

            $empStatus = strtolower(trim((string) ($row['employee_status'] ?? '')));
            if ($empStatus !== '' && in_array($empStatus, ['inactive', 'resigned', 'terminated'], true)) {
                self::forceLogoutAndDeny($route, 'Account deactivated (' . $empStatus . ').');
            }

            $dbPrimaryRoleId   = (int) ($row['role_id'] ?? 0);
            $dbSecondaryRoleId = !empty($row['secondary_role_id']) ? (int) $row['secondary_role_id'] : null;
            $dbPrimaryRoleName = (string) ($row['primary_role_name'] ?? '');
            $dbPrimaryIsStrict = (int) ($row['primary_is_strict'] ?? 0);
        }

        $needsRefresh = false;

        // Keep primary & secondary role metadata in sync with DB
        if ((int) ($_SESSION['user']['primary_role_id'] ?? 0) !== $dbPrimaryRoleId) {
            $_SESSION['user']['primary_role_id'] = $dbPrimaryRoleId;
            $needsRefresh = true;
        }
        $sessSecRoleId = !empty($_SESSION['user']['secondary_role_id']) ? (int) $_SESSION['user']['secondary_role_id'] : null;
        if ($sessSecRoleId !== $dbSecondaryRoleId) {
            $_SESSION['user']['secondary_role_id'] = $dbSecondaryRoleId;
            $needsRefresh = true;
        }

        // Preserve role-switch state if active role is still either primary or secondary;
        // otherwise force active role back to DB primary role!
        $validRoles = array_filter([$dbPrimaryRoleId, $dbSecondaryRoleId], fn($r) => $r !== null && $r > 0);
        if (!in_array($activeRoleId, $validRoles, true) && $dbPrimaryRoleId > 0) {
            $activeRoleId = $dbPrimaryRoleId;
            $_SESSION['user']['role_id']   = $dbPrimaryRoleId;
            $_SESSION['user']['role_name'] = $dbPrimaryRoleName;
            $needsRefresh = true;
        }

        // Sync strict RBAC flag for the active role
        $activeIsStrict = ($activeRoleId === $dbPrimaryRoleId)
            ? $dbPrimaryIsStrict
            : self::fetchRoleStrictFlag($db, $activeRoleId);
        if (!isset($_SESSION['user']['is_strict_rbac']) || (int) $_SESSION['user']['is_strict_rbac'] !== $activeIsStrict) {
            $_SESSION['user']['is_strict_rbac'] = $activeIsStrict;
            $needsRefresh = true;
        }

        // Check permission version stamp (bumped when role/permission/user is updated)
        $currentVersion = self::getEffectiveVersion($userId, $activeRoleId);
        $tokenVersion   = (int) ($tokenPayload['pv'] ?? ($_SESSION['rbac_perm_version'] ?? 0));
        if (
            $tokenVersion !== $currentVersion
            || !isset($_SESSION['user']['permissions'])
            || !is_array($_SESSION['user']['permissions'])
            || !isset($_SESSION['user']['allowed_controllers'])
            || !is_array($_SESSION['user']['allowed_controllers'])
        ) {
            $needsRefresh = true;
        }

        if ($needsRefresh) {
            $userModel = new User($db);
            $_SESSION['user']['permissions']         = $userModel->getPermissionsByRole($activeRoleId);
            $_SESSION['user']['allowed_controllers'] = self::fetchRoleDynamicControllers($db, $activeRoleId);

            // Re-sign Bearer JWT cookie with updated role_id & version
            if (JwtToken::extractBearerHeader() === null) {
                JwtToken::issueForSessionUser($_SESSION['user'], $currentVersion);
            } else {
                $_SESSION['rbac_perm_version'] = $currentVersion;
            }
        }
    }

    /**
     * Step 3: Main Middleware Entry Point called from public/index.php before controller execution.
     */
    public static function handle(mysqli $db, string $route, string $controllerName, string $methodName): void
    {
        $route = trim($route, '/');

        if (self::isPublicRoute($route)) {
            return;
        }

        // 1. Authenticate (Bearer JWT or Session)
        $tokenPayload = self::authenticate($db, $route);

        // 2. Live-sync user status, role changes, and permission refresh
        self::syncUserAndPermissions($db, $tokenPayload, $route);

        // 3. Existing dashboard-specific access rules (now returns 403 on unauthorized direct hit)
        if (function_exists('checkDashboardAccess')) {
            checkDashboardAccess($route);
        }

        // 4. Resolve policy rule for Controller@method or Controller
        $policy = self::getPolicy();
        $actionKey = $controllerName . '@' . $methodName;
        $actionRule = $policy['action_rules'][$actionKey] ?? null;
        $controllerRule = $policy['controller_rules'][$controllerName] ?? null;

        // Strict RBAC mode (enabled by default for newly created roles):
        // Enforces ONLY assigned active permissions (DB permission_controllers + policy permissions)
        // and blocks all routes outside those permissions with HTTP 403.
        $isStrictRole = !empty($_SESSION['user']['is_strict_rbac']) && ((int) ($_SESSION['user']['role_id'] ?? 0) !== 1);
        if ($isStrictRole) {
            if (self::evaluateStrictRule($controllerName, $methodName, $actionRule, $controllerRule)) {
                return;
            }

            $logRule = $actionRule ?? $controllerRule ?? [];
            self::logUnauthorized($route, $actionKey, $logRule, 'forbidden_strict_rbac');

            if (!empty($policy['enforce'])) {
                self::deny403(
                    'Unauthorized Access: Your role does not have permission to access this route.',
                    $route
                );
            }
            return;
        }

        // Legacy hybrid mode (is_strict_rbac = 0): existing roles continue working unchanged
        if ($actionRule !== null) {
            $rule = $actionRule;
        } elseif (in_array($controllerName, $policy['authenticated_common_controllers'] ?? [], true)) {
            return;
        } elseif ($controllerRule !== null) {
            $rule = $controllerRule;
        } else {
            // Unmapped controller: log warning; allow only Management/Super Admin when enforcing
            error_log(sprintf(
                '[ERP-SECURITY-UNMAPPED] user_id=%d role_id=%d method=%s route=/%s target=%s',
                (int) ($_SESSION['user']['id'] ?? 0),
                (int) ($_SESSION['user']['role_id'] ?? 0),
                $_SERVER['REQUEST_METHOD'] ?? 'GET',
                $route,
                $actionKey
            ));
            $rule = ['roles' => $policy['management_roles'] ?? [1, 3]];
        }

        if (self::evaluateRule($rule, $policy, $controllerName)) {
            return;
        }

        // Denied: log via native error_log() and block with HTTP 403 (if enforce=true)
        self::logUnauthorized($route, $actionKey, $rule, 'forbidden_route');

        if (!empty($policy['enforce'])) {
            self::deny403(
                'Access Denied: Your role does not have permission to access this feature.',
                $route
            );
        }
    }

    /**
     * Strict RBAC evaluator: ignores hardcoded role_id / management / helper bypasses
     * and permits access ONLY via assigned active permissions (DB mapping or policy permissions).
     */
    public static function evaluateStrictRule(string $controllerName, string $methodName, ?array $actionRule, ?array $controllerRule): bool
    {
        $roleId = (int) ($_SESSION['user']['role_id'] ?? 0);
        if ($roleId === 1) {
            return true;
        }

        if (($actionRule !== null && !empty($actionRule['public'])) || ($controllerRule !== null && !empty($controllerRule['public']))) {
            return true;
        }

        if (($actionRule !== null && !empty($actionRule['super_admin_only'])) || ($controllerRule !== null && !empty($controllerRule['super_admin_only']))) {
            return false;
        }

        if (self::isStrictEssentialAction($controllerName, $methodName)) {
            return true;
        }

        // 1. Dynamic DB permission -> controller mapping (supports newly created permissions)
        if (self::hasDynamicControllerAccess($controllerName)) {
            return true;
        }

        // 2. Existing permission keys defined on the action rule (or parent controller rule if action rule defines none)
        $requiredPerms = [];
        if ($actionRule !== null && !empty($actionRule['permissions']) && is_array($actionRule['permissions'])) {
            $requiredPerms = $actionRule['permissions'];
        } elseif ($controllerRule !== null && !empty($controllerRule['permissions']) && is_array($controllerRule['permissions'])) {
            $requiredPerms = $controllerRule['permissions'];
        }

        if (!empty($requiredPerms) && function_exists('hasPermission') && hasPermission($requiredPerms)) {
            return true;
        }

        return false;
    }

    /**
     * Evaluate whether the currently authenticated user satisfies a policy rule (legacy hybrid mode).
     */
    private static function evaluateRule(array $rule, array $policy, string $controllerName = ''): bool
    {
        if (!empty($rule['public']) || !empty($rule['authenticated'])) {
            return true;
        }

        $user      = $_SESSION['user'] ?? [];
        $userId    = (int) ($user['id'] ?? 0);
        $roleId    = (int) ($user['role_id'] ?? 0);
        $priRoleId = (int) ($user['primary_role_id'] ?? 0);
        $secRoleId = (int) ($user['secondary_role_id'] ?? 0);

        $superAdmins = $policy['super_admin_roles'] ?? [1, 3];

        // Super Admin only endpoints (e.g. live DB migration/restore controllers)
        if (!empty($rule['super_admin_only'])) {
            return in_array($roleId, $superAdmins, true);
        }

        // Active Super Admin (Role 1) always has access
        if ($roleId === 1) {
            return true;
        }

        // Explicit role exclusion (e.g., Role 9 Head of Sales excluded from HRM/Payroll/Role&Permission)
        if (!empty($rule['exclude_roles']) && in_array($roleId, $rule['exclude_roles'], true)) {
            return false;
        }

        // Management roles check (consistent with existing ERP $isManagement logic in helper.php)
        $allowMgmt = $rule['allow_management'] ?? true;
        if ($allowMgmt) {
            $isSalesMgr = function_exists('isSalesManager') && isSalesManager();
            $mgmtRoles  = $policy['management_roles'] ?? [1, 3, 33, 34, 35, 38];
            if ($isSalesMgr) {
                $mgmtRoles = array_values(array_diff($mgmtRoles, [38]));
            }
            $isManagement = !$isSalesMgr && (
                in_array($roleId, $mgmtRoles, true)
                || in_array($priRoleId, $mgmtRoles, true)
                || in_array($secRoleId, $mgmtRoles, true)
                || (function_exists('isDirectorAdmin') && isDirectorAdmin())
                || $userId === 94
            );
            if ($isManagement) {
                return true;
            }
        }

        // Allowed role IDs (matches active role_id or secondary_role_id)
        if (!empty($rule['roles']) && is_array($rule['roles'])) {
            if (in_array($roleId, $rule['roles'], true)) {
                return true;
            }
            if ($secRoleId > 0 && ($rule['check_secondary'] ?? true) && in_array($secRoleId, $rule['roles'], true)) {
                return true;
            }
        }

        // Dynamic DB permission -> controller mapping (works for legacy roles too)
        if ($controllerName !== '' && self::hasDynamicControllerAccess($controllerName)) {
            return true;
        }

        // Allowed existing permissions (checked via hasPermission())
        if (!empty($rule['permissions']) && is_array($rule['permissions'])) {
            if (function_exists('hasPermission') && hasPermission($rule['permissions'])) {
                return true;
            }
        }

        // Allowed helper predicates (isSalesManager, isCedUser, isAccountsExecutive, isOperationRole, etc.)
        if (!empty($rule['helpers']) && is_array($rule['helpers'])) {
            foreach ($rule['helpers'] as $fn) {
                if (is_string($fn) && function_exists($fn) && $fn()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Log unauthorized access attempt using built-in PHP error_log().
     */
    public static function logUnauthorized(string $route, string $target = '', array $rule = [], string $reason = 'forbidden'): void
    {
        $userId   = (int) ($_SESSION['user']['id'] ?? 0);
        $roleId   = (int) ($_SESSION['user']['role_id'] ?? 0);
        $roleName = (string) ($_SESSION['user']['role_name'] ?? 'guest');
        $method   = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $ip       = self::getClientIp();

        $reqPerms = !empty($rule['permissions']) ? implode(',', $rule['permissions']) : '-';
        $reqRoles = !empty($rule['roles']) ? implode(',', $rule['roles']) : (!empty($rule['super_admin_only']) ? '1,3' : '-');

        error_log(sprintf(
            '[ERP-SECURITY-403] reason=%s user_id=%d role_id=%d role="%s" method=%s route="/%s" target="%s" req_roles=[%s] req_perms=[%s] ip=%s',
            $reason,
            $userId,
            $roleId,
            $roleName,
            $method,
            $route,
            $target,
            $reqRoles,
            $reqPerms,
            $ip
        ));
    }

    /**
     * Send proper HTTP 403 Forbidden response (JSON for API/AJAX, 403 error view for web).
     */
    public static function deny403(string $message = 'Access Denied: You do not have permission to access this resource.', ?string $route = null): void
    {
        $route = trim((string) ($route ?? ($GLOBALS['route'] ?? '')), '/');

        http_response_code(403);

        if (self::isAjaxOrApiRequest($route)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'status'  => 403,
                'error'   => 'forbidden',
                'message' => $message,
            ]);
            exit;
        }

        header('Content-Type: text/html; charset=utf-8');
        $deniedRoute   = $route;
        $deniedMessage = $message;
        $root = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $viewFile = $root . '/app/views/errors/403.php';
        if (is_file($viewFile)) {
            require $viewFile;
        } else {
            echo '<h1>403 Forbidden</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        exit;
    }

    /**
     * Send HTTP 401 Unauthorized for invalid/missing Bearer token on API/AJAX calls.
     */
    public static function deny401(string $route, string $message = 'Unauthorized. Valid Bearer token required.'): void
    {
        error_log(sprintf(
            '[ERP-SECURITY-401] method=%s route="/%s" msg="%s" ip=%s',
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            $route,
            $message,
            self::getClientIp()
        ));

        http_response_code(401);
        if (self::isAjaxOrApiRequest($route)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'status'  => 401,
                'error'   => 'unauthorized',
                'message' => $message,
            ]);
            exit;
        }

        $baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
        header('Location: ' . $baseUrl . '/admin-login');
        exit;
    }

    private static function forceLogoutAndDeny(string $route, string $reason): void
    {
        self::logUnauthorized($route, 'session_sync', [], $reason);
        JwtToken::clearCookie();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }
        self::deny401($route, $reason);
    }
}
