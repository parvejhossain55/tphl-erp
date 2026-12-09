<?php
/**
 * TPHL-ERP — Shared Frosted Crystal Glass Hub Tab Bar Partial
 * Automatically renders a compact, permission-aware horizontal tab strip
 * at the top of any page belonging to a configured Module Hub.
 * Supports HRM, Sales/CRM, Digital Marketing, WhatsApp, Approvals & Shared Hubs
 * with exact role/permission parity and live counter badges.
 * Zero changes required to individual view files or controller logic.
 */
if (empty($GLOBALS['hrm_v2_glass_page'])) {
    return;
}

$hubCfgFile = dirname(__DIR__, 2) . '/config/hub_tabs.php';
if (!is_file($hubCfgFile)) {
    return;
}

$hubRoute = trim((string) ($current_route ?? ''), '/');
if ($hubRoute === '' && !empty($_GET['url'])) {
    $hubRoute = trim((string) $_GET['url'], '/');
}
if ($hubRoute === '' && !empty($_SERVER['REQUEST_URI'])) {
    $reqPath = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $basePath = (string) parse_url((string) ($GLOBALS['base_url'] ?? ''), PHP_URL_PATH);
    if ($basePath !== '' && stripos($reqPath, $basePath) === 0) {
        $reqPath = substr($reqPath, strlen($basePath));
    }
    $hubRoute = trim($reqPath, '/');
}
$hubRoute = strtolower($hubRoute);
if ($hubRoute === '') {
    return;
}

$hubQueryTab    = strtolower(trim((string) ($_GET['tab'] ?? '')));
$hubQueryFilter = strtolower(trim((string) ($_GET['filter'] ?? '')));
$hubRoleId      = (int) ($_SESSION['user']['role_id'] ?? 0);
$hubSecRoleId   = (int) ($_SESSION['user']['secondary_role_id'] ?? 0);
$hubPriRoleId   = (int) ($_SESSION['user']['primary_role_id'] ?? 0);
$hubUserId      = (int) ($_SESSION['user']['id'] ?? 0);
$hubRoleName    = strtolower(trim((string) ($_SESSION['user']['role_name'] ?? '')));

// Exact Sales / Management role flags matching sidebar.php 1-to-1 (zero loopholes)
$hubIsSalesManager = function_exists('isSalesManager') && isSalesManager();
$hubIsHeadOfSales  = ($hubRoleId === 9 || $hubSecRoleId === 9) && !$hubIsSalesManager;
$hubIsPureSalesLeadership = ($hubIsSalesManager || $hubIsHeadOfSales)
    && !in_array($hubRoleId, [1, 3, 20, 32, 33, 34, 35], true);
$hubMgmtIds = $hubIsSalesManager ? [1, 3, 33, 34, 35] : [1, 3, 33, 34, 35, 38];
$hubIsManagementExact = !$hubIsPureSalesLeadership && (
    in_array($hubRoleId, $hubMgmtIds, true)
    || in_array($hubSecRoleId, $hubMgmtIds, true)
    || in_array($hubPriRoleId, $hubMgmtIds, true)
    || $hubUserId === 94
);
$hubIsManagement = $hubIsManagementExact
    || (!$hubIsPureSalesLeadership && (
        strpos($hubRoleName, 'chief officer') !== false
        || strpos($hubRoleName, 'director') !== false
    ));

$hubHasPerm = static function ($p): bool {
    return function_exists('hasPermission') ? (bool) hasPermission($p) : false;
};

// Sales / CRM / DM / WhatsApp exact permission blocks (1-to-1 parity with sidebar.php)
$hubHasSalesBlock = $hubHasPerm('sales & business')
    || $hubIsSalesManager
    || in_array($hubRoleId, [1, 3, 6, 7, 9, 15, 20, 22, 30, 32, 33, 34, 35, 38, 39], true)
    || in_array($hubSecRoleId, [1, 3, 6, 7, 9, 15, 20, 22, 30, 32, 33, 34, 35, 38, 39], true);

$hubHasSalesCore = $hubHasSalesBlock && (
    $hubHasPerm('sales & business')
    || $hubIsSalesManager
    || in_array($hubRoleId, [1, 3, 9, 20, 32, 33, 34, 35, 38], true)
    || in_array($hubSecRoleId, [1, 3, 9, 20, 32, 33, 34, 35, 38], true)
);

$hubHasSalesIncentiveBlock = $hubHasSalesBlock && (
    $hubHasPerm('sales & business')
    || in_array($hubRoleId, [1, 2, 3, 5, 6, 8, 9, 15, 20, 30, 32, 33, 34, 35, 36, 38], true)
    || in_array($hubSecRoleId, [1, 2, 3, 5, 6, 8, 9, 15, 20, 30, 32, 33, 34, 35, 36, 38], true)
    || $hubIsManagementExact
);

$hubIsSalesExecBlock = ($hubHasPerm('add Lead') || $hubRoleId === 8)
    && !in_array($hubRoleId, [5, 9], true)
    && !$hubIsSalesManager;

$hubHasViewLeadBlock = !$hubIsPureSalesLeadership && $hubHasPerm('view lead');

$hubIsDmHead = !$hubIsPureSalesLeadership
    && ($hubHasPerm('Digital Marketing Panel') || $hubRoleId === 10 || $hubSecRoleId === 10);

$hubIsDmExec = !$hubIsPureSalesLeadership
    && ($hubHasPerm('Upload CSV') || $hubRoleId === 11 || $hubSecRoleId === 11);

$hubIsDmMgmt = !$hubIsPureSalesLeadership
    && ($hubIsManagementExact || in_array($hubRoleId, [1, 3, 33, 34, 35, 38], true))
    && !$hubHasPerm('Digital Marketing Panel')
    && $hubRoleId !== 10
    && $hubSecRoleId !== 10;

$hubIsTeamLeader   = !empty($_SESSION['user']['is_team_leader']);
$hubIsCoLeader     = function_exists('isSalesCoLeader') && isSalesCoLeader();

// Exact CED (Client Experience Department) role flags matching sidebar.php 1-to-1
$hubIsCedClientComm = (function_exists('isCreditRecovery') && isCreditRecovery())
    && !in_array($hubRoleId, [1, 3, 7, 33, 34, 35, 38, 39], true)
    && (strpos($hubRoleName, 'experience') === false);
$hubCanViewCed = ($hubHasPerm('CED Manage')
    || in_array($hubRoleId, [1, 3, 7, 33, 34, 35, 37, 38, 39], true)
    || $hubIsCedClientComm)
    && ($hubRoleId !== 9);
$hubIsCedHeadOrAdmin = in_array($hubRoleId, [1, 3, 33, 38, 39], true)
    || (function_exists('isHeadOfClientExperience') && isHeadOfClientExperience());

$hubCheckGuard = static function (?string $guard) use (
    $hubRoleId,
    $hubSecRoleId,
    $hubRoleName,
    $hubIsManagement,
    $hubIsManagementExact,
    $hubIsSalesManager,
    $hubIsHeadOfSales,
    $hubIsPureSalesLeadership,
    $hubHasPerm,
    $hubHasSalesBlock,
    $hubHasSalesCore,
    $hubHasSalesIncentiveBlock,
    $hubIsSalesExecBlock,
    $hubHasViewLeadBlock,
    $hubIsDmHead,
    $hubIsDmExec,
    $hubIsDmMgmt,
    $hubIsTeamLeader,
    $hubIsCoLeader,
    $hubIsCedClientComm,
    $hubCanViewCed,
    $hubIsCedHeadOrAdmin
): bool {
    if ($guard === null || $guard === '') {
        return true;
    }
    switch ($guard) {
        // --- HRM & Shared Guards ---
        case 'hr_manage':
            return $hubHasPerm('Hr Manage') && $hubRoleId !== 9;
        case 'hrm_reports':
            return $hubHasPerm('HRM Management') || in_array($hubRoleId, [1, 3, 4, 33, 34, 35, 38], true);
        case 'payroll_manage':
            return $hubHasPerm('Payroll Manage') && !in_array($hubRoleId, [9, 33], true);
        case 'user_manage':
            return $hubHasPerm('User Manage') && $hubRoleId !== 9;
        case 'not_management':
            return !$hubIsManagement;
        case 'admin_management':
            return in_array($hubRoleId, [1, 3, 33, 34, 35, 38], true);
        case 'meal_tracker':
            return in_array($hubRoleId, [1, 3, 4, 20, 32, 33, 34, 35], true)
                || ($hubRoleId !== 43 && strpos($hubRoleName, 'admin') !== false)
                || strpos($hubRoleName, 'operation') !== false
                || strpos($hubRoleName, 'hr') !== false
                || $hubHasPerm(['Hr Manage', 'HRM Management', 'Operation manage', 'Meal Management']);
        case 'meal_enrolled':
            return !empty($_SESSION['user']['is_meal_deduction'])
                || !empty($_SESSION['user']['has_meal_history'])
                || strpos($hubRoleName, 'cluster head') !== false;
        case 'site_manage':
            return $hubHasPerm('others') || $hubHasPerm('Hr Manage');
        case 'task_mgmt_overview':
            return $hubHasPerm('Management Task Overview');
        case 'task_team_perf':
            return $hubHasPerm('Team Performance');
        case 'task_my_work':
            return $hubHasPerm('Task Manage');
        case 'office_procurement_admin':
            return !in_array($hubRoleId, [9, 33], true);
        case 'approvals_hub':
            return $hubIsManagementExact || $hubIsHeadOfSales || in_array($hubRoleId, [6, 30, 20, 24, 25, 13, 17], true);

        // --- Sales & Analytics Guards ---
        case 'sales_core':
            return $hubHasSalesCore;
        case 'sales_exec_only':
            return $hubIsSalesExecBlock && !$hubIsManagementExact;
        case 'sales_team_overview':
            return $hubHasSalesCore
                || ($hubIsSalesExecBlock && !$hubIsManagementExact && ($hubIsTeamLeader || $hubIsCoLeader));
        case 'sales_intelligence':
            return $hubHasSalesCore && (
                $hubHasPerm('Sales Intelligence')
                || (class_exists('SalesPerformanceController') && SalesPerformanceController::canAccess())
            );
        case 'sales_followup_cmp':
            return $hubHasSalesCore
                && class_exists('TeamFollowUpComparisonController')
                && TeamFollowUpComparisonController::canAccess();
        case 'sales_activity':
            return $hubHasSalesCore && (
                $hubHasPerm('sales & business')
                || in_array($hubRoleId, [1, 2, 3, 5, 9, 15, 33, 34, 35], true)
            );
        case 'sales_view_lead':
            return $hubHasViewLeadBlock;

        // --- Leads, Follow-Ups, Onboarding & Refunds Guards ---
        case 'sales_lead_list':
            return $hubHasSalesCore
                || ($hubIsSalesExecBlock && $hubIsCoLeader)
                || $hubHasViewLeadBlock
                || $hubIsDmExec;
        case 'sales_assigned_leads':
            return ($hubHasSalesCore && !$hubIsManagementExact) || $hubIsSalesExecBlock;
        case 'sales_add_lead':
            return ($hubHasSalesCore && !$hubIsManagementExact && $hubRoleId !== 9)
                || $hubIsSalesExecBlock
                || $hubIsDmExec;
        case 'sales_lead_manage_add':
            // Add Lead inside Team/Company Lead Manage (Managers, Team Leaders, Cluster Head, DM Exec)
            return ($hubHasSalesCore && !$hubIsManagementExact && $hubRoleId !== 9)
                || $hubIsDmExec;
        case 'sales_my_leads_add':
            // Add Lead inside Individual My Leads & Follow-Ups (Sales Executives who do not have Lead Manage)
            return $hubIsSalesExecBlock && !$hubHasSalesCore && !$hubIsDmExec;
        case 'sales_my_onboarding':
            return ($hubHasSalesCore && !$hubIsManagementExact) || $hubIsSalesExecBlock;
        case 'sales_all_onboarding':
            return ($hubHasSalesCore && !$hubIsManagementExact) || $hubIsDmExec;
        case 'sales_team_refunds':
            return $hubHasSalesCore && in_array($hubRoleId, [5, 8], true);
        case 'sales_client_refunds':
            return ($hubHasSalesCore && !in_array($hubRoleId, [5, 8], true))
                || ($hubHasViewLeadBlock && $hubRoleId !== 9);

        // --- Incentives & Teams Guards ---
        case 'sales_my_incentive':
            return ($hubHasSalesIncentiveBlock && !$hubIsManagementExact && (
                in_array($hubRoleId, [5, 8, 15], true)
                || in_array($hubSecRoleId, [5, 8, 15], true)
                || $hubIsTeamLeader
            )) || $hubIsSalesExecBlock;
        case 'sales_team_target':
            return ($hubHasSalesIncentiveBlock && !$hubIsManagementExact
                && (in_array($hubRoleId, [5, 8, 15], true) || in_array($hubSecRoleId, [5, 8, 15], true) || $hubIsTeamLeader)
                && ($hubIsTeamLeader || in_array($hubRoleId, [5, 15], true) || in_array($hubSecRoleId, [5, 15], true)))
                || ($hubHasSalesIncentiveBlock && in_array(9, [$hubRoleId, $hubSecRoleId], true))
                || ($hubIsSalesExecBlock && $hubIsTeamLeader);
        case 'sales_incentive_mgmt':
            return $hubHasSalesIncentiveBlock && (
                in_array($hubRoleId, [1, 3, 6, 9, 20, 30, 32, 33, 34, 35, 36, 38], true)
                || in_array($hubSecRoleId, [1, 3, 6, 9, 20, 30, 32, 33, 34, 35, 36, 38], true)
                || $hubIsManagementExact
            );
        case 'sales_teams_manage':
            return $hubHasSalesIncentiveBlock && !$hubIsSalesManager && (
                $hubHasPerm('Sales Team')
                || in_array($hubRoleId, [1, 3, 9, 38], true)
                || $hubSecRoleId === 9
            );

        // --- Projects, Property Setup & Flats / Stock Guards ---
        case 'sales_project_list':
            return $hubHasSalesBlock || ($hubHasViewLeadBlock && $hubRoleId !== 9);
        case 'sales_add_project':
            return $hubHasSalesBlock && !$hubIsManagementExact;
        case 'sales_project_manage':
            return $hubHasSalesBlock;
        case 'sales_property_setup':
            return $hubHasSalesBlock && !$hubIsManagementExact && $hubRoleId !== 9;
        case 'sales_inventory':
            return $hubHasSalesIncentiveBlock || $hubHasViewLeadBlock;
        case 'sales_flat_list':
            return ($hubHasSalesBlock && !$hubIsPureSalesLeadership && (
                $hubHasPerm('sales & business')
                || in_array($hubRoleId, [1, 2, 3, 5, 6, 7, 9, 15, 30, 33, 34, 35, 36, 39], true)
            )) || $hubHasViewLeadBlock;
        case 'sales_add_flat':
            return $hubHasSalesBlock && !$hubIsPureSalesLeadership && (
                $hubHasPerm('sales & business')
                || in_array($hubRoleId, [1, 2, 3, 5, 6, 7, 9, 15, 30, 33, 34, 35, 36, 39], true)
            ) && !$hubIsManagementExact && !in_array($hubRoleId, [6, 7, 30, 36, 39], true);

        // --- Digital Marketing & WhatsApp Guards ---
        case 'dm_any':
            return $hubIsDmHead || $hubIsDmExec || $hubIsDmMgmt;
        case 'dm_head':
            return $hubIsDmHead;
        case 'dm_exec':
            return $hubIsDmExec;
        case 'dm_automation':
            return ($hubIsDmHead && $hubRoleId !== 11 && $hubSecRoleId !== 11) || $hubIsDmMgmt;
        case 'whatsapp_panel':
            return $hubHasPerm('whatsapp panel') && !$hubIsManagementExact && $hubRoleId !== 9;

        // --- CED (Client Experience Department) Guards ---
        case 'ced_client_comm':
            return $hubCanViewCed && $hubIsCedClientComm;
        case 'ced_standard':
            return $hubCanViewCed && !$hubIsCedClientComm;
        case 'ced_head_or_admin':
            return $hubCanViewCed && !$hubIsCedClientComm && $hubIsCedHeadOrAdmin;

        default:
            return true;
    }
};

$hubTabMatches = static function (array $tab, string $route, string $queryTab, string $queryFilter): bool {
    if (!empty($tab['require_tab']) && $queryTab !== strtolower((string) $tab['require_tab'])) {
        return false;
    }
    if (!empty($tab['exclude_tab']) && $queryTab === strtolower((string) $tab['exclude_tab'])) {
        return false;
    }
    if (!empty($tab['require_filter']) && $queryFilter !== strtolower((string) $tab['require_filter'])) {
        return false;
    }
    if (!empty($tab['exclude_filter']) && $queryFilter === strtolower((string) $tab['exclude_filter'])) {
        return false;
    }
    foreach ($tab['matches'] ?? [] as $m) {
        if ($route === strtolower((string) $m)) {
            return true;
        }
    }
    foreach ($tab['prefixes'] ?? [] as $p) {
        $p = strtolower((string) $p);
        if ($p !== '' && strpos($route, $p) === 0) {
            return true;
        }
    }
    return false;
};

$allHubs = require $hubCfgFile;
$activeHub = null;
$activeTabIndex = -1;

foreach ($allHubs as $hubKey => $hubDef) {
    if (!$hubCheckGuard($hubDef['guard'] ?? null)) {
        continue;
    }
    foreach ($hubDef['tabs'] ?? [] as $idx => $tabDef) {
        if (!$hubCheckGuard($tabDef['guard'] ?? null)) {
            continue;
        }
        if ($hubTabMatches($tabDef, $hubRoute, $hubQueryTab, $hubQueryFilter)) {
            $activeHub = $hubDef;
            $activeTabIndex = $idx;
            break 2;
        }
    }
}

if (!$activeHub) {
    return;
}

$visibleTabs = [];
foreach ($activeHub['tabs'] as $idx => $tabDef) {
    if (!$hubCheckGuard($tabDef['guard'] ?? null)) {
        continue;
    }
    $tabDef['_is_active'] = ($idx === $activeTabIndex);
    $visibleTabs[] = $tabDef;
}

if (count($visibleTabs) < 2) {
    return;
}

$hubBaseUrl = rtrim((string) ($GLOBALS['base_url'] ?? ''), '/');
$hubBadges  = is_array($GLOBALS['v2_hub_badges'] ?? null) ? $GLOBALS['v2_hub_badges'] : [];
?>
<nav class="v2-hub-bar d-print-none" aria-label="<?= htmlspecialchars($activeHub['label']) ?> Navigation">
    <div class="v2-hub-bar-brand">
        <i class="<?= htmlspecialchars($activeHub['icon'] ?? 'fa-solid fa-layer-group') ?>"></i>
        <span><?= htmlspecialchars($activeHub['label']) ?></span>
    </div>
    <button type="button" class="v2-hub-scroll-btn v2-hub-scroll-prev d-none" id="v2HubScrollPrev" aria-label="Scroll tabs left" title="Scroll left">
        <i class="fa-solid fa-chevron-left"></i>
    </button>
    <div class="v2-hub-tabs-scroll" id="v2HubTabsScroll">
        <?php foreach ($visibleTabs as $vTab):
            $hasBadgeKey = !empty($vTab['badge']);
            $badgeCount  = $hasBadgeKey ? (int) ($hubBadges[$vTab['badge']] ?? 0) : 0;
            $showBadge   = $hasBadgeKey && ($badgeCount > 0 || !empty($vTab['badge_show_zero']));
            $badgeStyle  = preg_replace('/[^a-z]/', '', strtolower((string) ($vTab['badge_style'] ?? 'primary')));
            if ($badgeCount === 0) {
                $badgeStyle = 'muted';
            }
        ?>
            <a href="<?= htmlspecialchars($hubBaseUrl . '/' . ltrim($vTab['route'], '/')) ?>"
               class="v2-hub-tab<?= !empty($vTab['_is_active']) ? ' is-active' : '' ?>"
               <?= !empty($vTab['_is_active']) ? 'aria-current="page"' : '' ?>>
                <?php if (!empty($vTab['icon'])): ?>
                    <i class="<?= htmlspecialchars($vTab['icon']) ?>"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($vTab['label']) ?></span>
                <?php if ($showBadge): ?>
                    <span class="v2-hub-badge v2-hub-badge-<?= $badgeStyle ?: 'primary' ?>"><?= $badgeCount ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
    <button type="button" class="v2-hub-scroll-btn v2-hub-scroll-next d-none" id="v2HubScrollNext" aria-label="Scroll tabs right" title="Scroll right">
        <i class="fa-solid fa-chevron-right"></i>
    </button>
</nav>
<script>
(function () {
    var scroller = document.getElementById('v2HubTabsScroll');
    var prevBtn = document.getElementById('v2HubScrollPrev');
    var nextBtn = document.getElementById('v2HubScrollNext');
    if (!scroller) return;

    function syncArrows() {
        var maxScroll = scroller.scrollWidth - scroller.clientWidth;
        var hasOverflow = maxScroll > 4;
        if (prevBtn) prevBtn.classList.toggle('d-none', !hasOverflow || scroller.scrollLeft <= 2);
        if (nextBtn) nextBtn.classList.toggle('d-none', !hasOverflow || scroller.scrollLeft >= maxScroll - 2);
    }

    var active = scroller.querySelector('.v2-hub-tab.is-active');
    if (active && typeof active.scrollIntoView === 'function') {
        active.scrollIntoView({ behavior: 'auto', inline: 'center', block: 'nearest' });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            scroller.scrollBy({ left: -240, behavior: 'smooth' });
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            scroller.scrollBy({ left: 240, behavior: 'smooth' });
        });
    }
    scroller.addEventListener('wheel', function (e) {
        if (scroller.scrollWidth > scroller.clientWidth + 4 && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
            e.preventDefault();
            scroller.scrollLeft += e.deltaY;
        }
    }, { passive: false });
    scroller.addEventListener('scroll', syncArrows, { passive: true });
    window.addEventListener('resize', syncArrows);
    syncArrows();
})();
</script>
