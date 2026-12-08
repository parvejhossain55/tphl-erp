

<?php
// Controller থেকে পাঠানো variable
$current_route = !empty($current_route) ? $current_route : ($data['current_route'] ?? ($current_page ?? ''));

if (!function_exists('isActive')) {
    function isActive($pages, $current_route)
    {
        if (is_array($pages)) {
            foreach ($pages as $page) {
                if ($current_route === $page || ($page !== '' && strpos($current_route, $page) === 0)) {
                    return 'active';
                }
            }
            return '';
        }
        return ($current_route === $pages || ($pages !== '' && strpos($current_route, $pages) === 0)) ? 'active' : '';
    }
}

if (!function_exists('isMenuOpen')) {
    function isMenuOpen($pages, $current_route)
    {
        if (is_array($pages)) {
            return in_array($current_route, $pages, true);
        }
        return ($current_route === $pages);
    }
}
if (!function_exists('isMenuOpenAlways')) {
    function isMenuOpenAlways($pages, $current_route) {
        // submenu always display block
        return true;
    }
}


if (!isset($page_title)) $page_title = "Blank";

// Phase 0: Route-Based Opt-In Spatial Glassmorphism (Zero-Breakage Rollout)
if (empty($GLOBALS['hrm_v2_glass_page'])) {
    $glassCfgFile = dirname(__DIR__, 2) . '/config/glass_routes.php';
    if (is_file($glassCfgFile)) {
        $glassCfg = require $glassCfgFile;
        $resolvedGlassRoute = trim((string) $current_route, '/');
        if ($resolvedGlassRoute === '' && !empty($_GET['url'])) {
            $resolvedGlassRoute = trim((string) $_GET['url'], '/');
        }
        if ($resolvedGlassRoute === '' && !empty($_SERVER['REQUEST_URI'])) {
            $reqPath = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            $basePath = (string) parse_url((string) ($GLOBALS['base_url'] ?? ''), PHP_URL_PATH);
            if ($basePath !== '' && stripos($reqPath, $basePath) === 0) {
                $reqPath = substr($reqPath, strlen($basePath));
            }
            $resolvedGlassRoute = trim($reqPath, '/');
        }
        $resolvedGlassRoute = strtolower($resolvedGlassRoute);
        $glassExact = $glassCfg['exact'] ?? [];
        $glassPrefixes = $glassCfg['prefixes'] ?? [];
        if ($resolvedGlassRoute !== '' && in_array($resolvedGlassRoute, $glassExact, true)) {
            $GLOBALS['hrm_v2_glass_page'] = true;
        } else {
            foreach ($glassPrefixes as $gPrefix) {
                if ($gPrefix !== '' && strpos($resolvedGlassRoute, $gPrefix) === 0) {
                    $GLOBALS['hrm_v2_glass_page'] = true;
                    break;
                }
            }
        }
    }
}

require __DIR__ . "/header.php";

if (!empty($show_breadcrumb) && $show_breadcrumb === true) {
    require __DIR__ . "/breadcrumb-area.php";
}
?>

<?php
// Fetch site settings for global use if not already fetched
global $db;
if (!isset($siteSettings) && isset($db)) {
    $siteSettings = $db->query("SELECT * FROM site_settings LIMIT 1")->fetch_assoc();
}
// Include Universal Print Pad
require __DIR__ . "/print-pad.php";
?>

<div class="app__slide-wrapper">
    <?php require __DIR__ . '/hub_tabs.php'; ?>
    <?= $content ?>
</div>

<?php require __DIR__ . "/footer.php"; ?>

<?php if (!empty($page_script)): ?>
    <script>
        <?= $page_script ?>
    </script>
<?php endif; ?>

<?php ?>
<script>
 // Ensure base_url is globally available (avoids conflict with const base_url in view scripts)
 window.base_url = window.base_url || "<?= $GLOBALS['base_url'] ?>"; 
</script>