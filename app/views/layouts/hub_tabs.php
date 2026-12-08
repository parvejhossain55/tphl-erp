<?php
/**
 * TPHL-ERP — Shared Frosted Crystal Glass Hub Tab Bar Partial
 * Automatically renders a compact, permission-aware horizontal tab strip
 * at the top of any page belonging to a configured Module Hub.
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

$hubQueryTab = strtolower(trim((string) ($_GET['tab'] ?? '')));
$hubRoleId = (int) ($_SESSION['user']['role_id'] ?? 0);
$hubRoleName = strtolower(trim((string) ($_SESSION['user']['role_name'] ?? '')));
$hubIsManagement = in_array($hubRoleId, [1, 3, 33, 34, 35, 38], true)
    || strpos($hubRoleName, 'chief officer') !== false
    || strpos($hubRoleName, 'director') !== false;

$hubCheckGuard = static function (?string $guard) use ($hubRoleId, $hubRoleName, $hubIsManagement): bool {
    if ($guard === null || $guard === '') {
        return true;
    }
    $hasPerm = static function ($p): bool {
        return function_exists('hasPermission') ? (bool) hasPermission($p) : false;
    };
    switch ($guard) {
        case 'hr_manage':
            return $hasPerm('Hr Manage') && $hubRoleId !== 9;
        case 'hrm_reports':
            return $hasPerm('HRM Management') || in_array($hubRoleId, [1, 3, 4, 33, 34, 35, 38], true);
        case 'payroll_manage':
            return $hasPerm('Payroll Manage') && !in_array($hubRoleId, [9, 33], true);
        case 'user_manage':
            return $hasPerm('User Manage') && $hubRoleId !== 9;
        case 'not_management':
            return !$hubIsManagement;
        case 'admin_management':
            return in_array($hubRoleId, [1, 3, 33, 34, 35, 38], true);
        case 'meal_tracker':
            return in_array($hubRoleId, [1, 3, 4, 20, 32, 33, 34, 35], true)
                || ($hubRoleId !== 43 && strpos($hubRoleName, 'admin') !== false)
                || strpos($hubRoleName, 'operation') !== false
                || strpos($hubRoleName, 'hr') !== false
                || $hasPerm(['Hr Manage', 'HRM Management', 'Operation manage', 'Meal Management']);
        case 'meal_enrolled':
            return !empty($_SESSION['user']['is_meal_deduction'])
                || !empty($_SESSION['user']['has_meal_history'])
                || strpos($hubRoleName, 'cluster head') !== false;
        case 'site_manage':
            return $hasPerm('others') || $hasPerm('Hr Manage');
        case 'task_mgmt_overview':
            return $hasPerm('Management Task Overview');
        case 'task_team_perf':
            return $hasPerm('Team Performance');
        case 'task_my_work':
            return $hasPerm('Task Manage');
        case 'office_procurement_admin':
            return !in_array($hubRoleId, [9, 33], true);
        default:
            return true;
    }
};

$hubTabMatches = static function (array $tab, string $route, string $queryTab): bool {
    if (!empty($tab['require_tab']) && $queryTab !== strtolower((string) $tab['require_tab'])) {
        return false;
    }
    if (!empty($tab['exclude_tab']) && $queryTab === strtolower((string) $tab['exclude_tab'])) {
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
        if ($hubTabMatches($tabDef, $hubRoute, $hubQueryTab)) {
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
        <?php foreach ($visibleTabs as $vTab): ?>
            <a href="<?= htmlspecialchars($hubBaseUrl . '/' . ltrim($vTab['route'], '/')) ?>"
               class="v2-hub-tab<?= !empty($vTab['_is_active']) ? ' is-active' : '' ?>"
               <?= !empty($vTab['_is_active']) ? 'aria-current="page"' : '' ?>>
                <?php if (!empty($vTab['icon'])): ?>
                    <i class="<?= htmlspecialchars($vTab['icon']) ?>"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($vTab['label']) ?></span>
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
