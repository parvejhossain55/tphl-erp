<!doctype html>
<html class="no-js" lang="zxx">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title><?php echo $page_title ?></title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-style-mode" content="1">
    <!-- Place favicon.ico in the root directory -->
    <link rel="shortcut icon" type="image/x-icon" href="<?= $GLOBALS['base_url'] ?>/assets/images/logo/tphl_logo.png">

    <!-- CSS here -->
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/vendor/animate.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/apexcharts.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/jquery-jvectormap-2.0.5.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/swiper-bundle.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/vendor/magnific-popup.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/vendor/icomoon.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/vendor/fontawesome-pro.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/vendor/rating.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/vendor/dropzone.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/dropify.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/vendor/spacing.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/datatables.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/buttons.bootstrap5.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/jquery.dataTables.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/select2.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/jquery.timepicker.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/tagify.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/flatpickr.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/jquery-ui.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/fullcalendar.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/ion.rangeSlider.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/simplebar.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/waves.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/plugins/nano.min.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/main.css?v=1.0.2">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/employee-dashboard.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/holiday-calender.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/hr-report.css">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/requisition.css?v=1.0.1">
    <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/responsive-custom.css?v=1.0.4">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Source+Sans+3:wght@400;500;600&display=swap" media="print" onload="this.media='all'" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.14.0-beta3/css/bootstrap-select.min.css" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.14.0-beta3/css/bootstrap-select.min.css">
    </noscript>
    <?php
    $chartJsRoute = strtolower(trim((string) ($current_route ?? $GLOBALS['route'] ?? ''), '/'));
    $needsSyncChartJs = (
        strpos($chartJsRoute, 'ced-dashboard') === 0
        || strpos($chartJsRoute, 'digital-marketing') !== false
        || strpos($chartJsRoute, 'management-task-overview') !== false
        || strpos($chartJsRoute, 'whatsapp') !== false
    );
    ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"<?= $needsSyncChartJs ? '' : ' defer' ?>></script>
    <?php if (!empty($GLOBALS['hrm_v2_glass_page'])):
        $glassCssVersion = '2.2.1';
        $glassModule = (string) ($GLOBALS['hrm_v2_glass_module'] ?? 'hrm');
        if (!in_array($glassModule, ['hrm', 'crm', 'ced', 'shared'], true)) {
            $glassModule = 'hrm';
        }
    ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
        <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/glass/core.css?v=<?= $glassCssVersion ?>">
        <link rel="stylesheet" href="<?= $GLOBALS['base_url'] ?>/assets/css/glass/<?= $glassModule ?>.css?v=<?= $glassCssVersion ?>">
        <script>
            (function() {
                try {
                    var m = localStorage.getItem('tphl_hrm_v2_glass_mode') || 'airy';
                    if (m !== 'airy' && m !== 'deep' && m !== 'dark') m = 'airy';
                    document.documentElement.setAttribute('data-v2-glass', m);
                } catch (e) {
                    document.documentElement.setAttribute('data-v2-glass', 'airy');
                }
            })();
        </script>
    <?php endif; ?>
    <script>
        (function() {
            function hidePreloaderFast() {
                var p = document.getElementById('preloader');
                if (p) p.style.display = 'none';
            }
            window.__v2HideSkeleton = function() {
                hidePreloaderFast();
                var sk = document.getElementById('v2GlobalSkeleton');
                var bar = document.getElementById('v2NavProgress');
                if (bar) bar.classList.remove('is-active');
                if (sk && !sk.classList.contains('is-hidden')) {
                    sk.classList.remove('is-nav-only');
                    sk.classList.add('is-hidden');
                    setTimeout(function() {
                        if (sk.classList.contains('is-hidden')) sk.style.display = 'none';
                    }, 220);
                }
            };
            window.__v2ShowNavSkeleton = function() {
                var sk = document.getElementById('v2GlobalSkeleton');
                var bar = document.getElementById('v2NavProgress');
                if (bar) bar.classList.add('is-active');
                if (sk) {
                    sk.style.display = '';
                    sk.classList.add('is-nav-only');
                    sk.classList.remove('is-hidden');
                }
            };
            if (document.readyState !== 'loading') {
                window.__v2HideSkeleton();
            } else {
                document.addEventListener('DOMContentLoaded', window.__v2HideSkeleton, { once: true });
            }
            window.addEventListener('load', window.__v2HideSkeleton, { once: true });
            window.addEventListener('pageshow', window.__v2HideSkeleton);
            setTimeout(window.__v2HideSkeleton, 2200);
        })();
    </script>

    <!-- Critical Inline CSS for Global Spatial Glass Skeleton (0ms first-frame paint, zero empty wallpaper flash!) -->
    <style>
        #v2NavProgress {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0%;
            z-index: 100001;
            background: linear-gradient(90deg, #0F6B43 0%, #2EC486 55%, #7BB7B3 100%);
            box-shadow: 0 0 12px rgba(46, 196, 134, 0.72);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease, width 0.35s ease;
        }
        #v2NavProgress.is-active {
            opacity: 1;
            width: 82%;
            transition: width 2.2s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.12s ease;
        }

        #v2GlobalSkeleton {
            position: fixed;
            inset: 0;
            z-index: 9998;
            display: flex;
            gap: 14px;
            padding: 12px 18px 18px 12px;
            pointer-events: none;
            opacity: 1;
            transition: opacity 0.2s ease;
            box-sizing: border-box;
            overflow: hidden;
        }
        #v2GlobalSkeleton.is-hidden {
            opacity: 0 !important;
            pointer-events: none !important;
        }
        /* During route-click wait: keep real sidebar & topbar visible, skeletonize ONLY main content area */
        #v2GlobalSkeleton.is-nav-only {
            padding: 96px 18px 18px 274px;
        }
        #v2GlobalSkeleton.is-nav-only .v2-sk-sidebar,
        #v2GlobalSkeleton.is-nav-only .v2-sk-topbar {
            display: none !important;
        }

        /* Default / Non-Glass Page Palette */
        #v2GlobalSkeleton {
            --sk-panel: rgba(248, 250, 252, 0.96);
            --sk-border: rgba(15, 23, 42, 0.08);
            --sk-bone: rgba(15, 107, 67, 0.10);
            --sk-shine: rgba(255, 255, 255, 0.72);
            --sk-shadow: 0 12px 30px -10px rgba(11, 59, 46, 0.12);
            background: rgba(241, 245, 249, 0.84);
        }
        /* Airy Light & Deep Light Spatial Crystal Glass Palette */
        html[data-v2-glass="airy"] #v2GlobalSkeleton,
        html[data-v2-glass="deep"] #v2GlobalSkeleton {
            --sk-panel: linear-gradient(135deg, rgba(255, 255, 255, 0.56) 0%, rgba(236, 249, 244, 0.36) 55%, rgba(255, 255, 255, 0.48) 100%);
            --sk-border: rgba(255, 255, 255, 0.86);
            --sk-bone: rgba(11, 59, 46, 0.11);
            --sk-shine: rgba(255, 255, 255, 0.78);
            --sk-shadow: 0 18px 40px -12px rgba(11, 59, 46, 0.18), inset 0 1.5px 1.5px rgba(255, 255, 255, 0.92);
            background: transparent;
        }
        /* Dark Glass Spatial Crystal Palette */
        html[data-v2-glass="dark"] #v2GlobalSkeleton {
            --sk-panel: linear-gradient(145deg, rgba(255, 255, 255, 0.08) 0%, rgba(8, 20, 15, 0.54) 52%, rgba(5, 14, 10, 0.66) 100%);
            --sk-border: rgba(255, 255, 255, 0.20);
            --sk-bone: rgba(123, 183, 179, 0.16);
            --sk-shine: rgba(123, 183, 179, 0.30);
            --sk-shadow: 0 20px 44px -14px rgba(0, 0, 0, 0.58), inset 0 1px 0 rgba(255, 255, 255, 0.26);
            background: transparent;
        }

        .v2-sk-glass {
            background: var(--sk-panel);
            border: 1px solid var(--sk-border);
            box-shadow: var(--sk-shadow);
            backdrop-filter: blur(18px) saturate(165%);
            -webkit-backdrop-filter: blur(18px) saturate(165%);
        }
        .v2-sk-bone {
            position: relative;
            overflow: hidden;
            background: var(--sk-bone);
            border-radius: 10px;
        }
        .v2-sk-bone::after {
            content: '';
            position: absolute;
            inset: 0;
            transform: translateX(-100%);
            background: linear-gradient(90deg, transparent 0%, var(--sk-shine) 50%, transparent 100%);
            animation: v2SkShimmer 1.25s ease-in-out infinite;
        }
        @keyframes v2SkShimmer {
            100% { transform: translateX(100%); }
        }

        .v2-sk-sidebar {
            width: 248px;
            flex-shrink: 0;
            border-radius: 22px;
            padding: 18px 14px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .v2-sk-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .v2-sk-topbar {
            height: 68px;
            border-radius: 18px;
            padding: 0 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-shrink: 0;
        }
        .v2-sk-tabs {
            height: 48px;
            border-radius: 16px;
            padding: 0 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .v2-sk-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            flex-shrink: 0;
        }
        .v2-sk-kpi {
            height: 106px;
            border-radius: 18px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .v2-sk-filter {
            height: 64px;
            border-radius: 16px;
            padding: 12px 16px;
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
            align-items: center;
            flex-shrink: 0;
        }
        .v2-sk-table {
            flex: 1;
            border-radius: 18px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-height: 220px;
        }
        .v2-sk-row {
            display: grid;
            grid-template-columns: 0.5fr 1.6fr 1.6fr 1.2fr 1.1fr 1fr;
            gap: 12px;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid var(--sk-bone);
        }

        @media (max-width: 1199.98px) {
            #v2GlobalSkeleton { padding: 10px; }
            #v2GlobalSkeleton.is-nav-only { padding: 84px 10px 16px 10px; }
            .v2-sk-sidebar { display: none !important; }
            .v2-sk-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .v2-sk-filter { grid-template-columns: repeat(2, minmax(0, 1fr)); height: auto; }
        }
        @media (max-width: 640px) {
            .v2-sk-kpis { gap: 10px; }
            .v2-sk-kpi { height: 86px; padding: 12px; }
            .v2-sk-row { grid-template-columns: 1fr 1fr; }
            .v2-sk-row > :nth-child(n+3) { display: none; }
        }
        @media print {
            #v2GlobalSkeleton, #v2NavProgress { display: none !important; }
        }
    </style>

</head>

<body class="body-area<?= !empty($GLOBALS['hrm_v2_glass_page']) ? ' hrm-v2-glass' : '' ?>">
    <?php if (!empty($GLOBALS['hrm_v2_glass_page'])): ?>
        <div class="v2-glass-wallpaper" aria-hidden="true"></div>
        <div class="v2-glass-veil" aria-hidden="true"></div>
    <?php endif; ?>

    <!-- Global Spatial Glass Skeleton View (shown smoothly while page streams / transitions) -->
    <div id="v2NavProgress" aria-hidden="true"></div>
    <div id="v2GlobalSkeleton" aria-hidden="true">
        <div class="v2-sk-sidebar v2-sk-glass">
            <div class="v2-sk-bone" style="height: 36px; width: 78%; margin-bottom: 10px;"></div>
            <div class="v2-sk-bone" style="height: 12px; width: 42%;"></div>
            <div class="v2-sk-bone" style="height: 36px; width: 100%; border-radius: 12px;"></div>
            <div class="v2-sk-bone" style="height: 36px; width: 92%; border-radius: 12px;"></div>
            <div class="v2-sk-bone" style="height: 36px; width: 96%; border-radius: 12px;"></div>
            <div class="v2-sk-bone" style="height: 36px; width: 88%; border-radius: 12px;"></div>
            <div class="v2-sk-bone" style="height: 36px; width: 94%; border-radius: 12px;"></div>
            <div class="v2-sk-bone" style="height: 36px; width: 84%; border-radius: 12px;"></div>
            <div class="v2-sk-bone" style="height: 12px; width: 46%; margin-top: 8px;"></div>
            <div class="v2-sk-bone" style="height: 34px; width: 90%; border-radius: 12px;"></div>
            <div class="v2-sk-bone" style="height: 34px; width: 86%; border-radius: 12px;"></div>
        </div>
        <div class="v2-sk-main">
            <div class="v2-sk-topbar v2-sk-glass">
                <div class="v2-sk-bone" style="height: 24px; width: 220px;"></div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <div class="v2-sk-bone" style="height: 32px; width: 210px; border-radius: 999px;"></div>
                    <div class="v2-sk-bone" style="height: 36px; width: 36px; border-radius: 50%;"></div>
                </div>
            </div>
            <div class="v2-sk-tabs v2-sk-glass">
                <div class="v2-sk-bone" style="height: 28px; width: 120px; border-radius: 999px;"></div>
                <div class="v2-sk-bone" style="height: 28px; width: 110px; border-radius: 999px;"></div>
                <div class="v2-sk-bone" style="height: 28px; width: 115px; border-radius: 999px;"></div>
                <div class="v2-sk-bone" style="height: 28px; width: 105px; border-radius: 999px;"></div>
            </div>
            <div class="v2-sk-kpis">
                <div class="v2-sk-kpi v2-sk-glass">
                    <div class="v2-sk-bone" style="height: 12px; width: 52%;"></div>
                    <div class="v2-sk-bone" style="height: 28px; width: 38%;"></div>
                    <div class="v2-sk-bone" style="height: 10px; width: 68%;"></div>
                </div>
                <div class="v2-sk-kpi v2-sk-glass">
                    <div class="v2-sk-bone" style="height: 12px; width: 48%;"></div>
                    <div class="v2-sk-bone" style="height: 28px; width: 42%;"></div>
                    <div class="v2-sk-bone" style="height: 10px; width: 62%;"></div>
                </div>
                <div class="v2-sk-kpi v2-sk-glass">
                    <div class="v2-sk-bone" style="height: 12px; width: 56%;"></div>
                    <div class="v2-sk-bone" style="height: 28px; width: 34%;"></div>
                    <div class="v2-sk-bone" style="height: 10px; width: 64%;"></div>
                </div>
                <div class="v2-sk-kpi v2-sk-glass">
                    <div class="v2-sk-bone" style="height: 12px; width: 50%;"></div>
                    <div class="v2-sk-bone" style="height: 28px; width: 40%;"></div>
                    <div class="v2-sk-bone" style="height: 10px; width: 58%;"></div>
                </div>
            </div>
            <div class="v2-sk-filter v2-sk-glass">
                <div class="v2-sk-bone" style="height: 34px;"></div>
                <div class="v2-sk-bone" style="height: 34px;"></div>
                <div class="v2-sk-bone" style="height: 34px;"></div>
                <div class="v2-sk-bone" style="height: 34px;"></div>
                <div class="v2-sk-bone" style="height: 34px;"></div>
            </div>
            <div class="v2-sk-table v2-sk-glass">
                <div class="v2-sk-bone" style="height: 34px; width: 100%; border-radius: 10px;"></div>
                <div class="v2-sk-row"><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:22px;border-radius:999px;"></div><div class="v2-sk-bone" style="height:24px;"></div></div>
                <div class="v2-sk-row"><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:22px;border-radius:999px;"></div><div class="v2-sk-bone" style="height:24px;"></div></div>
                <div class="v2-sk-row"><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:22px;border-radius:999px;"></div><div class="v2-sk-bone" style="height:24px;"></div></div>
                <div class="v2-sk-row"><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:22px;border-radius:999px;"></div><div class="v2-sk-bone" style="height:24px;"></div></div>
                <div class="v2-sk-row" style="border-bottom:none;"><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:16px;"></div><div class="v2-sk-bone" style="height:22px;border-radius:999px;"></div><div class="v2-sk-bone" style="height:24px;"></div></div>
            </div>
        </div>
    </div>

    <style>
        .wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 280px;
            gap: 2.5rem;
        }

        .scene {
            position: relative;
            width: 120px;
            height: 120px;
        }

        /* Orbit dots */
        .orbit {
            position: absolute;
            inset: 0;
            animation: spin 4s linear infinite;
        }

        .orbit-1 {
            animation: spin 3s linear infinite;
        }

        .orbit-2 {
            animation: spin 5s linear infinite reverse;
        }

        .dot {
            position: absolute;
            top: 0;
            left: 50%;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            transform: translateX(-50%);
            background: #006837;
        }

        .orbit-2 .dot {
            width: 5px;
            height: 5px;
            background: #006837;
            opacity: 0.4;
        }

        .orbit-2 .dot:nth-child(2) {
            top: auto;
            bottom: 0;
        }

        .orbit-1 .dot:nth-child(2) {
            top: auto;
            bottom: 0;
        }

        .orbit-1 .dot:nth-child(3) {
            top: 50%;
            left: 0;
            transform: translateY(-50%);
        }

        .orbit-1 .dot:nth-child(4) {
            top: 50%;
            left: auto;
            right: 0;
            transform: translateY(-50%);
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* House in center */
        .house-wrap {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: floatY 3s ease-in-out infinite;
        }

        @keyframes floatY {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-7px);
            }
        }

        .house-svg path {
            fill: none;
            stroke: #006837;
            stroke-width: 3.5;
            stroke-linejoin: miter;
            stroke-linecap: butt;
        }

        /* Shadow beneath house */
        #preloader .shadow {
            width: 52px;
            height: 8px;
            border-radius: 50%;
            background: #006837;
            opacity: 0.15;
            margin: 0 auto;
            animation: shadowScale 3s ease-in-out infinite;
        }

        @keyframes shadowScale {

            0%,
            100% {
                transform: scaleX(1);
                opacity: 0.18;
            }

            50% {
                transform: scaleX(0.55);
                opacity: 0.07;
            }
        }

        /* Typewriter text */
        .txt-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }

        .typewriter {
            font-size: 14px;
            color: var(--color-text-secondary);
            letter-spacing: 0.05em;
            overflow: hidden;
            border-right: 2px solid #006837;
            white-space: nowrap;
            width: 0;
            animation: type 2s steps(14, end) 0.3s infinite alternate,
                blink 0.7s step-end infinite;
        }

        @keyframes type {
            from {
                width: 0;
            }

            to {
                width: 7.5em;
            }
        }

        @keyframes blink {
            50% {
                border-color: transparent;
            }
        }

        /* Global mobile responsive table fix */
        @media (max-width: 768px) {

            .table-responsive .table th,
            .table-responsive .table td {
                white-space: nowrap !important;
            }
        }

        /* Sidebar horizontal scroll and badge fix */
        .app-sidebar {
            overflow: hidden !important;
            height: 100vh !important;
        }

        .main-sidebar,
        #sidebar-scroll {
            height: 100% !important;
            max-height: 100vh !important;
            position: relative !important;
            overflow-x: hidden !important;
            max-width: 100%;
            margin-top: 0 !important;
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
        }

        #sidebar-scroll .simplebar-content,
        .main-menu-container,
        ul.main-menu {
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
            min-height: auto !important;
        }

        .sidebar-right {
            display: none !important;
        }

        .app-sidebar .slide {
            max-width: 100%;
            box-sizing: border-box;
        }

        .app-sidebar .sidebar__menu-item {
            display: flex !important;
            align-items: center;
            padding-right: 15px !important;
            width: 100%;
            box-sizing: border-box;
        }

        .app-sidebar .sidebar__menu-label {
            flex: 1;
            white-space: normal !important;
            word-break: break-word;
            padding-right: 5px;
        }

        .app-sidebar .badge {
            flex-shrink: 0;
            position: static !important;
            margin-left: auto;
        }

        .app-sidebar .slide-right {
            flex-shrink: 0;
            position: static !important;
            margin-left: 5px;
        }
    </style>

    <div class="preloader" id="preloader" style="display: none !important;">
        <div class="wrap">

            <div class="scene">
                <!-- outer ring of 4 dots -->
                <div class="orbit orbit-1">
                    <div class="dot"></div>
                    <div class="dot"></div>
                    <div class="dot"></div>
                    <div class="dot"></div>
                </div>
                <!-- inner ring of 2 dots -->
                <div class="orbit orbit-2">
                    <div class="dot"></div>
                    <div class="dot"></div>
                </div>

                <!-- floating house -->
                <div class="house-wrap">
                    <svg class="house-svg" width="62" height="56" viewBox="0 0 100 90" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10,85 L10,50 L50,15 L90,50 L90,85 L10,85 Z" />
                        <path d="M50,15 L50,85" />
                        <path d="M31,32 L31,85 M69,32 L69,85" />
                        <path d="M31,32 L50,51 L69,32" />
                        <path d="M10,50 L31,31 L50,50 L69,31 L90,50" />
                        <path d="M10,70 L31,51 L50,70 L69,51 L90,70" />
                    </svg>
                </div>
            </div>

            <div class="shadow"></div>

            <div class="txt-wrap">
                <div class="typewriter">Loading...</div>
            </div>

        </div>
    </div>

    <!-- Preloader start -->
    <!-- Dashboard area start -->
    <div class="page__full-wrapper">

        <?php

        $base_url = '/TPHL-ERP'; //'/tphl_project/public'
        require __DIR__ . '/sidebar.php'; ?>
        <!-- App header area start -->
        <div class="page__body-wrapper">
            <div class="app__header__area">
                <div class="app__header-inner">
                    <div class="app__header-left">
                        <div class="">
                            <a id="sidebar__active" class="app__header-toggle" href="javascript:void(0)">
                                <div class="bar-icon-2">
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                </div>
                            </a>
                        </div>

                        <h2 class="header__title">
                            Hello <?= isset($_SESSION['user']['full_name']) ? $_SESSION['user']['full_name'] : 'Admin' ?>
                            <span><img src="<?= $GLOBALS['base_url'] ?>/assets/images/shape/hand.png" alt="image"></span>
                        </h2>

                    </div>

                    <div class="app__header-right">

                        <div class="app__header-action">
                            <ul>
                                <?php if (!empty($GLOBALS['hrm_v2_glass_page'])): ?>
                                    <li class="d-flex align-items-center">
                                        <div class="v2-glass-switcher" role="group" aria-label="Glass Theme Mode">
                                            <button type="button" class="v2-glass-mode-btn" data-glass-btn="airy" onclick="window.hrmV2SetGlassMode('airy')" title="Airy Daylight Light Glass (Spatial V2)">
                                                <i class="fa-solid fa-sun"></i><span>Airy Light</span>
                                            </button>
                                            <button type="button" class="v2-glass-mode-btn" data-glass-btn="deep" onclick="window.hrmV2SetGlassMode('deep')" title="Deep Architectural Backdrop Light Glass">
                                                <i class="fa-solid fa-gem"></i><span>Deep Light</span>
                                            </button>
                                            <button type="button" class="v2-glass-mode-btn" data-glass-btn="dark" onclick="window.hrmV2SetGlassMode('dark')" title="Luminous Spatial Dark Glass">
                                                <i class="fa-solid fa-moon"></i><span>Dark Glass</span>
                                            </button>
                                        </div>
                                        <script>
                                            window.hrmV2SetGlassMode = function(mode) {
                                                if (mode !== 'airy' && mode !== 'deep' && mode !== 'dark') mode = 'airy';
                                                document.documentElement.setAttribute('data-v2-glass', mode);
                                                try {
                                                    localStorage.setItem('tphl_hrm_v2_glass_mode', mode);
                                                } catch (e) {}
                                                document.querySelectorAll('.v2-glass-mode-btn[data-glass-btn]').forEach(function(b) {
                                                    b.classList.toggle('active', b.getAttribute('data-glass-btn') === mode);
                                                });
                                            };
                                            window.hrmV2SetGlassMode(document.documentElement.getAttribute('data-v2-glass') || 'airy');
                                        </script>
                                    </li>
                                <?php endif; ?>
                                <li>
                                    <div class="nav-item p-relative">

                                        <div class="lang__dropdown">
                                            <ul>
                                                <li>
                                                    <a class="lang__item" href="#">
                                                        <div class="lang__icon">
                                                            <svg width="20" height="15" viewBox="0 0 20 15" fill="none"
                                                                xmlns="http://www.w3.org/2000/svg">
                                                                <g clip-path="url(#clip0_647_364)">
                                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                                        d="M0 0H28.5003V1.15386H0V0ZM0 2.30771H28.5003V3.46157H0V2.30771ZM0 4.61543H28.5003V5.76929H0V4.61543ZM0 6.92314H28.5003V8.077H0V6.92314ZM0 9.23086H28.5003V10.3847H0V9.23086ZM0 11.5386H28.5003V12.6924H0V11.5386ZM0 13.8463H28.5003V15.0001H0V13.8463Z"
                                                                        fill="#BD3D44" />
                                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                                        d="M0 1.15381H28.5003V2.30767H0V1.15381ZM0 3.46152H28.5003V4.61538H0V3.46152ZM0 5.76924H28.5003V6.9231H0V5.76924ZM0 8.07695H28.5003V9.23081H0V8.07695ZM0 10.3847H28.5003V11.5385H0V10.3847ZM0 12.6924H28.5003V13.8462H0V12.6924Z"
                                                                        fill="white" />
                                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                                        d="M0 0H11.4V8.07686H0V0Z" fill="#192F5D" />
                                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                                        d="M0.950137 0.345703L1.05385 0.664922H1.38953L1.11795 0.862236L1.22169 1.18146L0.950107 0.98417L0.678584 1.18146L0.782295 0.862236L0.510742 0.664922H0.846396L0.950137 0.345703ZM2.85013 0.345703L2.95387 0.664922H3.28955L3.01797 0.862236L3.12171 1.18146L2.85013 0.98417L2.5786 1.18146L2.68231 0.862236L2.41076 0.664922H2.74642L2.85013 0.345703ZM4.75021 0.345703L4.85392 0.664922H5.1896L4.91802 0.862236L5.02176 1.18146L4.75021 0.98417L4.47865 1.18146L4.58236 0.862236L4.31081 0.664922H4.64649L4.75021 0.345703ZM6.65017 0.345703L6.75388 0.664922H7.08953L6.81798 0.862236L6.92169 1.18146L6.65017 0.98417L6.37858 1.18146L6.48232 0.862236L6.21074 0.664922H6.54643L6.65017 0.345703ZM8.55021 0.345703L8.65393 0.664922H8.98961L8.71803 0.862236L8.82177 1.18146L8.55019 0.98417L8.27866 1.18146L8.38237 0.862236L8.11082 0.664922H8.44647L8.55021 0.345703ZM10.4503 0.345703L10.554 0.664922H10.8897L10.6181 0.862236L10.7218 1.18146L10.4503 0.98417L10.1787 1.18146L10.2825 0.862236L10.0109 0.664922H10.3466L10.4503 0.345703ZM1.90018 1.15342L2.00389 1.47264H2.33957L2.06799 1.66992L2.17176 1.98917L1.90018 1.79188L1.62862 1.98917L1.73233 1.66992L1.46078 1.47264H1.79646L1.90018 1.15342ZM3.80014 1.15342L3.90385 1.47264H4.2395L3.96795 1.66992L4.07166 1.98917L3.80014 1.79188L3.52855 1.98917L3.63229 1.66992L3.36071 1.47264H3.6964L3.80014 1.15342ZM5.70019 1.15342L5.8039 1.47264H6.13958L5.868 1.66992L5.97174 1.98917L5.70016 1.79188L5.42863 1.98917L5.53234 1.66992L5.26079 1.47264H5.59645L5.70019 1.15342ZM7.60023 1.15342L7.70395 1.47264H8.03963L7.76805 1.66992L7.87179 1.98917L7.60023 1.79188L7.32865 1.98917L7.43245 1.66992L7.16087 1.47264H7.49655L7.60023 1.15342ZM9.5002 1.15342L9.60391 1.47264H9.93956L9.66801 1.66992L9.77172 1.98917L9.5002 1.79188L9.22861 1.98917L9.33235 1.66992L9.06077 1.47264H9.39646L9.5002 1.15342ZM0.950137 1.9611L1.05385 2.28032H1.38953L1.11795 2.47764L1.22169 2.79686L0.950107 2.59957L0.678584 2.79686L0.782295 2.47764L0.510742 2.28032H0.846396L0.950137 1.9611ZM2.85013 1.9611L2.95387 2.28032H3.28955L3.01797 2.47764L3.12171 2.79686L2.85013 2.59957L2.5786 2.79686L2.68231 2.47764L2.41076 2.28032H2.74642L2.85013 1.9611ZM4.75021 1.9611L4.85392 2.28032H5.1896L4.91802 2.47764L5.02176 2.79686L4.75021 2.59957L4.47865 2.79686L4.58236 2.47764L4.31081 2.28032H4.64649L4.75021 1.9611ZM6.65017 1.9611L6.75388 2.28032H7.08953L6.81798 2.47764L6.92169 2.79686L6.65017 2.59957L6.37858 2.79686L6.48232 2.47764L6.21074 2.28032H6.54643L6.65017 1.9611ZM8.55021 1.9611L8.65393 2.28032H8.98961L8.71803 2.47764L8.82177 2.79686L8.55019 2.59957L8.27866 2.79686L8.38237 2.47764L8.11082 2.28032H8.44647L8.55021 1.9611ZM10.4503 1.9611L10.554 2.28032H10.8897L10.6181 2.47764L10.7218 2.79686L10.4503 2.59957L10.1787 2.79686L10.2825 2.47764L10.0109 2.28032H10.3466L10.4503 1.9611ZM1.90018 2.76879L2.00389 3.08804H2.33957L2.06799 3.28532L2.17176 3.60457L1.90018 3.40729L1.62862 3.60457L1.73233 3.28532L1.46078 3.08804H1.79646L1.90018 2.76879ZM3.80014 2.76879L3.90385 3.08804H4.2395L3.96795 3.28532L4.07166 3.60457L3.80014 3.40729L3.52855 3.60457L3.63229 3.28532L3.36071 3.08804H3.6964L3.80014 2.76879ZM5.70019 2.76879L5.8039 3.08804H6.13958L5.868 3.28532L5.97174 3.60457L5.70016 3.40729L5.42863 3.60457L5.53234 3.28532L5.26079 3.08804H5.59645L5.70019 2.76879ZM7.60023 2.76879L7.70395 3.08804H8.03963L7.76805 3.28532L7.87179 3.60457L7.60023 3.40729L7.32865 3.60457L7.43242 3.28532L7.16084 3.08804H7.49652L7.60023 2.76879ZM9.5002 2.76879L9.60391 3.08804H9.93956L9.66801 3.28532L9.77172 3.60457L9.5002 3.40729L9.22861 3.60457L9.33235 3.28532L9.06077 3.08804H9.39646L9.5002 2.76879ZM0.950137 3.5765L1.05385 3.89572H1.38953L1.11795 4.09304L1.22169 4.41226L0.950107 4.21497L0.678584 4.41226L0.782295 4.09304L0.510742 3.89572H0.846396L0.950137 3.5765ZM2.85013 3.5765L2.95387 3.89572H3.28955L3.01797 4.09304L3.12171 4.41226L2.85013 4.21497L2.5786 4.41226L2.68231 4.09304L2.41076 3.89572H2.74642L2.85013 3.5765ZM4.75021 3.5765L4.85392 3.89572H5.1896L4.91802 4.09304L5.02176 4.41226L4.75021 4.21497L4.47865 4.41226L4.58236 4.09304L4.31081 3.89572H4.64649L4.75021 3.5765ZM6.65017 3.5765L6.75388 3.89572H7.08953L6.81798 4.09304L6.92169 4.41226L6.65017 4.21497L6.37858 4.41226L6.48232 4.09304L6.21074 3.89572H6.54643L6.65017 3.5765ZM8.55021 3.5765L8.65393 3.89572H8.98961L8.71803 4.09304L8.82177 4.41226L8.55019 4.21497L8.27866 4.41226L8.38237 4.09304L8.11082 3.89572H8.44647L8.55021 3.5765ZM10.4503 3.5765L10.554 3.89572H10.8897L10.6181 4.09304L10.7218 4.41226L10.4503 4.21497L10.1787 4.41226L10.2825 4.09304L10.0109 3.89572H10.3466L10.4503 3.5765ZM1.90018 4.38419L2.00389 4.70344H2.33957L2.06799 4.90072L2.17176 5.21997L1.90018 5.02269L1.62862 5.21997L1.73233 4.90072L1.46078 4.70344H1.79646L1.90018 4.38419ZM3.80014 4.38419L3.90385 4.70344H4.2395L3.96795 4.90072L4.07166 5.21997L3.80014 5.02269L3.52855 5.21997L3.63229 4.90072L3.36071 4.70344H3.6964L3.80014 4.38419ZM5.70019 4.38419L5.8039 4.70344H6.13958L5.868 4.90072L5.97174 5.21997L5.70016 5.02269L5.42863 5.21997L5.53234 4.90072L5.26079 4.70344H5.59645L5.70019 4.38419ZM7.60023 4.38419L7.70395 4.70344H8.03963L7.76805 4.90072L7.87179 5.21997L7.60023 5.02269L7.32865 5.21997L7.43242 4.90072L7.16084 4.70344H7.49652L7.60023 4.38419ZM9.5002 4.38419L9.60391 4.70344H9.93956L9.66801 4.90072L9.77172 5.21997L9.5002 5.02269L9.22861 5.21997L9.33235 4.90072L9.06077 4.70344H9.39646L9.5002 4.38419ZM0.950137 5.1919L1.05385 5.51112H1.38953L1.11795 5.70844L1.22169 6.02766L0.950107 5.83037L0.678584 6.02766L0.782295 5.70844L0.510742 5.51112H0.846396L0.950137 5.1919ZM2.85013 5.1919L2.95387 5.51112H3.28955L3.01797 5.70844L3.12171 6.02766L2.85013 5.83037L2.5786 6.02766L2.68231 5.70844L2.41076 5.51112H2.74642L2.85013 5.1919ZM4.75021 5.1919L4.85392 5.51112H5.1896L4.91802 5.70844L5.02176 6.02766L4.75021 5.83037L4.47865 6.02766L4.58236 5.70844L4.31081 5.51112H4.64649L4.75021 5.1919ZM6.65017 5.1919L6.75388 5.51112H7.08953L6.81798 5.70844L6.92169 6.02766L6.65017 5.83037L6.37858 6.02766L6.48232 5.70844L6.21074 5.51112H6.54643L6.65017 5.1919ZM8.55021 5.1919L8.65393 5.51112H8.98961L8.71803 5.70844L8.82177 6.02766L8.55019 5.83037L8.27866 6.02766L8.38237 5.70844L8.11082 5.51112H8.44647L8.55021 5.1919ZM10.4503 5.1919L10.554 5.51112H10.8897L10.6181 5.70844L10.7218 6.02766L10.4503 5.83037L10.1787 6.02766L10.2825 5.70844L10.0109 5.51112H10.3466L10.4503 5.1919ZM1.90018 5.99959L2.00389 6.31884H2.33957L2.06799 6.51612L2.17176 6.83537L1.90018 6.63809L1.62862 6.83537L1.73233 6.51612L1.46078 6.31884H1.79646L1.90018 5.99959ZM3.80014 5.99959L3.90385 6.31884H4.2395L3.96795 6.51612L4.07166 6.83537L3.80014 6.63809L3.52855 6.83537L3.63229 6.51612L3.36071 6.31884H3.6964L3.80014 5.99959ZM5.70019 5.99959L5.8039 6.31884H6.13958L5.868 6.51612L5.97174 6.83537L5.70016 6.63809L5.42863 6.83537L5.53234 6.51612L5.26079 6.31884H5.59645L5.70019 5.99959ZM7.60023 5.99959L7.70395 6.31884H8.03963L7.76805 6.51612L7.87179 6.83537L7.60023 6.63809L7.32865 6.83537L7.43242 6.51612L7.16084 6.31884H7.49652L7.60023 5.99959ZM9.5002 5.99959L9.60391 6.31884H9.93956L9.66801 6.51612L9.77172 6.83537L9.5002 6.63809L9.22861 6.83537L9.33235 6.51612L9.06077 6.31884H9.39646L9.5002 5.99959ZM0.950137 6.8073L1.05385 7.12652H1.38953L1.11795 7.32384L1.22169 7.64306L0.950107 7.44577L0.678584 7.64306L0.782295 7.32384L0.510742 7.12652H0.846396L0.950137 6.8073ZM2.85013 6.8073L2.95387 7.12652H3.28955L3.01797 7.32384L3.12171 7.64306L2.85013 7.44577L2.5786 7.64306L2.68231 7.32384L2.41076 7.12652H2.74642L2.85013 6.8073ZM4.75021 6.8073L4.85392 7.12652H5.1896L4.91802 7.32384L5.02176 7.64306L4.75021 7.44577L4.47865 7.64306L4.58236 7.32384L4.31081 7.12652H4.64649L4.75021 6.8073ZM6.65017 6.8073L6.75388 7.12652H7.08953L6.81798 7.32384L6.92169 7.64306L6.65017 7.44577L6.37858 7.64306L6.48232 7.32384L6.21074 7.12652H6.54643L6.65017 6.8073ZM8.55021 6.8073L8.65393 7.12652H8.98961L8.71803 7.32384L8.82177 7.64306L8.55019 7.44577L8.27866 7.64306L8.38237 7.32384L8.11082 7.12652H8.44647L8.55021 6.8073ZM10.4503 6.8073L10.554 7.12652H10.8897L10.6181 7.32384L10.7218 7.64306L10.4503 7.44577L10.1787 7.64306L10.2825 7.32384L10.0109 7.12652H10.3466L10.4503 6.8073Z"
                                                                        fill="white" />
                                                                </g>
                                                                <defs>
                                                                    <clipPath id="clip0_647_364">
                                                                        <rect width="20" height="15" fill="white" />
                                                                    </clipPath>
                                                                </defs>
                                                            </svg>
                                                        </div>
                                                        <div class="lang__country">
                                                            <span>English</span>
                                                        </div>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="lang__item" href="#">
                                                        <div class="lang__icon">
                                                            <svg width="20" height="15" viewBox="0 0 20 15" fill="none"
                                                                xmlns="http://www.w3.org/2000/svg">
                                                                <g clip-path="url(#clip0_650_408)">
                                                                    <path d="M0 0H20V5H0V0Z" fill="#00732F" />
                                                                    <path d="M0 5H20V10H0V5Z" fill="white" />
                                                                    <path d="M0 10H20V15H0V10Z" fill="black" />
                                                                    <path d="M0 0H6.875V15H0V0Z" fill="#FF0000" />
                                                                </g>
                                                                <defs>
                                                                    <clipPath id="clip0_650_408">
                                                                        <rect width="20" height="15" fill="white" />
                                                                    </clipPath>
                                                                </defs>
                                                            </svg>
                                                        </div>
                                                        <div class="lang__country">
                                                            <span>لعربية</span>
                                                        </div>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="lang__item" href="#">
                                                        <div class="lang__icon">
                                                            <svg width="20" height="15" viewBox="0 0 20 15" fill="none"
                                                                xmlns="http://www.w3.org/2000/svg">
                                                                <g clip-path="url(#clip0_650_394)">
                                                                    <path d="M0 0H20V15H0V0Z" fill="#DE2910" />
                                                                    <path
                                                                        d="M2.4269 5.5725L3.74988 1.5L5.07287 5.5725L1.60791 3.0525H5.89186L2.4269 5.5725Z"
                                                                        fill="#FFDE00" />
                                                                    <path
                                                                        d="M8.25704 1.56588L6.86593 1.88534L7.8037 0.809307L7.67681 2.23181L6.94284 1.00688L8.25704 1.56588Z"
                                                                        fill="#FFDE00" />
                                                                    <path
                                                                        d="M9.66184 3.3445L8.25572 3.09942L9.53741 2.47132L8.86876 3.73327L8.66731 2.31955L9.66184 3.3445Z"
                                                                        fill="#FFDE00" />
                                                                    <path
                                                                        d="M9.46176 5.84138L8.27787 5.04411L9.70428 4.99338L8.57909 5.87289L8.97174 4.49993L9.46176 5.84138Z"
                                                                        fill="#FFDE00" />
                                                                    <path
                                                                        d="M7.69664 7.47561L6.91253 6.28295L8.24786 6.78708L6.87029 7.16375L7.76274 6.04899L7.69664 7.47561Z"
                                                                        fill="#FFDE00" />
                                                                </g>
                                                                <defs>
                                                                    <clipPath id="clip0_650_394">
                                                                        <rect width="20" height="15" fill="white" />
                                                                    </clipPath>
                                                                </defs>
                                                            </svg>
                                                        </div>
                                                        <div class="lang__country">
                                                            <span>简体中文</span>
                                                        </div>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="lang__item" href="#">
                                                        <div class="lang__icon">
                                                            <svg width="20" height="15" viewBox="0 0 20 15" fill="none"
                                                                xmlns="http://www.w3.org/2000/svg">
                                                                <g clip-path="url(#clip0_651_428)">
                                                                    <path d="M0 10H20V15.0001H0V10Z" fill="#FFCE00" />
                                                                    <path d="M0 0H20V5H0V0Z" fill="black" />
                                                                    <path d="M0 5H20V10H0V5Z" fill="#DD0000" />
                                                                </g>
                                                                <defs>
                                                                    <clipPath id="clip0_651_428">
                                                                        <rect width="20" height="15" fill="white" />
                                                                    </clipPath>
                                                                </defs>
                                                            </svg>
                                                        </div>
                                                        <div class="lang__country">
                                                            <span>Deutsch</span>
                                                        </div>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="lang__item" href="#">
                                                        <div class="lang__icon">
                                                            <svg width="20" height="15" viewBox="0 0 20 15" fill="none"
                                                                xmlns="http://www.w3.org/2000/svg">
                                                                <g clip-path="url(#clip0_651_427)">
                                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                                        d="M0 0H20V15H0V0Z" fill="white" />
                                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                                        d="M0 0H6.66678V15H0V0Z" fill="#00267F" />
                                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                                        d="M13.333 0H19.9998V15H13.333V0Z"
                                                                        fill="#F31830" />
                                                                </g>
                                                                <defs>
                                                                    <clipPath id="clip0_651_427">
                                                                        <rect width="20" height="15" fill="white" />
                                                                    </clipPath>
                                                                </defs>
                                                            </svg>
                                                        </div>
                                                        <div class="lang__country">
                                                            <span>Français</span>
                                                        </div>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </li>
                                <li>
                                    <a href="#!" onclick="javascript:toggleFullScreen()">
                                        <div class="nav-item">
                                            <div class="notification__icon">
                                                <svg width="22" height="22" viewBox="0 0 22 22" fill="none"
                                                    xmlns="http://www.w3.org/2000/svg">
                                                    <path
                                                        d="M7.47106 21.549C7.09156 21.549 6.78356 21.2417 6.78356 20.8615V14.7984H0.6875C0.308 14.7984 0 14.4911 0 14.1109C0 13.7308 0.308 13.4234 0.6875 13.4234H7.47106C7.85056 13.4234 8.15856 13.7308 8.15856 14.1109V20.8615C8.15856 21.2417 7.85056 21.549 7.47106 21.549V21.549ZM14.5289 21.5318C14.1494 21.5318 13.8414 21.2245 13.8414 20.8443V14.0601C13.8414 13.6799 14.1494 13.3726 14.5289 13.3726H21.2795C21.659 13.3726 21.967 13.6799 21.967 14.0601C21.967 14.4403 21.659 14.7476 21.2795 14.7476H15.2164V20.8443C15.2164 21.2245 14.9084 21.5318 14.5289 21.5318V21.5318ZM7.47106 8.17644H0.7205C0.341 8.17644 0.033 7.86912 0.033 7.48894C0.033 7.10875 0.341 6.80144 0.7205 6.80144H6.78356V0.704688C6.78356 0.3245 7.09156 0.0171875 7.47106 0.0171875C7.85056 0.0171875 8.15856 0.3245 8.15856 0.704688V7.48894C8.15856 7.86844 7.85056 8.17644 7.47106 8.17644ZM21.3125 8.12556H14.5289C14.1494 8.12556 13.8414 7.81825 13.8414 7.43806V0.6875C13.8414 0.307312 14.1494 0 14.5289 0C14.9084 0 15.2164 0.307312 15.2164 0.6875V6.75056H21.3125C21.692 6.75056 22 7.05788 22 7.43806C22 7.81825 21.692 8.12556 21.3125 8.12556Z"
                                                        fill="#7A7A7A" />
                                                </svg>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <div class="nav-item p-relative d-none">
                                        <a id="emaildropdown" href="#">
                                            <div class="notification__icon">
                                                <svg width="22" height="16" viewBox="0 0 22 16" fill="none"
                                                    xmlns="http://www.w3.org/2000/svg">
                                                    <path
                                                        d="M20.0001 0H1.99998C0.895427 0 0 0.895428 0 2.00003V14.0001C0 15.1046 0.895427 16 1.99998 16H20C21.1046 16 22 15.1046 22 14.0001V2.00003C22 0.895428 21.1046 0 20.0001 0ZM1.99998 1.00001H20C20.1143 1.00074 20.2276 1.02103 20.335 1.06L11.68 9.71504C11.3083 10.0892 10.7036 10.0912 10.3295 9.71946C10.328 9.718 10.3265 9.7165 10.325 9.71504L1.665 1.06C1.77242 1.02103 1.88573 1.0007 1.99998 1.00001ZM1.00001 14V2.00003C0.9949 1.9418 0.9949 1.88324 1.00001 1.82502L7.19002 8.00002L1.00001 14.175C0.9949 14.1168 0.9949 14.0582 1.00001 14ZM20.0001 15H1.99998C1.88573 14.9993 1.77242 14.979 1.665 14.94L7.89999 8.70506L9.61501 10.4201C10.3771 11.185 11.6149 11.1873 12.3798 10.4253C12.3816 10.4236 12.3833 10.4218 12.385 10.4201L14.1 8.70506L20.335 14.94C20.2276 14.979 20.1143 14.9993 20.0001 15ZM21 14.175L14.81 8.00002L21 1.82502C21.0051 1.88324 21.0051 1.9418 21 2.00003V14.0001C21.0051 14.0582 21.0051 14.1168 21 14.175Z"
                                                        fill="#7A7A7A" />
                                                </svg>
                                            </div>
                                        </a>
                                        <div class="email__dropdown">
                                            <div class="notification__card card__scroll">
                                                <div class="notification__header">
                                                    <div class="notification__inner">
                                                        <h5>Email Notifications</h5>
                                                        <span>(8)</span>
                                                    </div>
                                                </div>
                                                <div class="notification__item">
                                                    <div class="notification__thumb">
                                                        <a href="employee-profile.html"><img
                                                                src="assets/images/avatar/avatar1.png"
                                                                alt="image not found"></a>
                                                    </div>
                                                    <div class="notification__content">
                                                        <p><a href="email-read.html">HRM: New policy updates
                                                                available.</a></p>
                                                        <div class="notification__time">
                                                            <span>1h ago</span>
                                                            <span class="status">HRM</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="notification__item">
                                                    <div class="notification__thumb">
                                                        <a href="employee-profile.html"><img
                                                                src="assets/images/avatar/avatar2.png"
                                                                alt="image not found"></a>
                                                    </div>
                                                    <div class="notification__content">
                                                        <p><a href="email-read.html">CRM: Monthly performance
                                                                report.</a></p>
                                                        <div class="notification__time">
                                                            <span>2h ago</span>
                                                            <span class="status">CRM</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="notification__item">
                                                    <div class="notification__thumb">
                                                        <a href="employee-profile.html"><img
                                                                src="assets/images/avatar/avatar3.png"
                                                                alt="image not found"></a>
                                                    </div>
                                                    <div class="notification__content">
                                                        <p><a href="email-read.html">HRM: Team meeting at 3 PM.</a></p>
                                                        <div class="notification__time">
                                                            <span>3h ago</span>
                                                            <span class="status">HRM</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="notification__item">
                                                    <div class="notification__thumb">
                                                        <a href="employee-profile.html"><img
                                                                src="assets/images/avatar/avatar4.png"
                                                                alt="image not found"></a>
                                                    </div>
                                                    <div class="notification__content">
                                                        <p><a href="email-read.html">CRM: New client inquiry from ABC
                                                                Corp.</a></p>
                                                        <div class="notification__time">
                                                            <span>4h ago</span>
                                                            <span class="status">CRM</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="notification__item">
                                                    <div class="notification__thumb">
                                                        <a href="employee-profile.html"><img
                                                                src="assets/images/avatar/avatar5.png"
                                                                alt="image not found"></a>
                                                    </div>
                                                    <div class="notification__content">
                                                        <p><a href="email-read.html">HRM: Annual leave request
                                                                approved.</a></p>
                                                        <div class="notification__time">
                                                            <span>5h ago</span>
                                                            <span class="status">HRM</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="notification__item">
                                                    <div class="notification__thumb">
                                                        <a href="employee-profile.html"><img
                                                                src="assets/images/avatar/avatar6.png"
                                                                alt="image not found"></a>
                                                    </div>
                                                    <div class="notification__content">
                                                        <p><a href="email-read.html">CRM: Follow-up required for DEF
                                                                Ltd.</a></p>
                                                        <div class="notification__time">
                                                            <span>6h ago</span>
                                                            <span class="status">CRM</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="notification__item">
                                                    <div class="notification__thumb">
                                                        <a href="employee-profile.html"><img
                                                                src="assets/images/avatar/avatar7.png"
                                                                alt="image not found"></a>
                                                    </div>
                                                    <div class="notification__content">
                                                        <p><a href="email-read.html">HRM: Training session reminder.</a>
                                                        </p>
                                                        <div class="notification__time">
                                                            <span>7h ago</span>
                                                            <span class="status">HRM</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="notification__item">
                                                    <div class="notification__thumb">
                                                        <a href="employee-profile.html"><img
                                                                src="assets/images/avatar/avatar8.png"
                                                                alt="image not found"></a>
                                                    </div>
                                                    <div class="notification__content">
                                                        <p><a href="email-read.html">CRM: Client feedback received.</a>
                                                        </p>
                                                        <div class="notification__time">
                                                            <span>8h ago</span>
                                                            <span class="status">CRM</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                                <?php
                                $tbUserId = (int)($_SESSION['user']['id'] ?? 0);
                                if ($tbUserId > 0):
                                ?>
                                    <?php
                                    $topbarUnreadNotifCount = 0;
                                    $notifDbConn = null;
                                    if (isset($db) && is_object($db)) {
                                        $notifDbConn = $db;
                                    } elseif (class_exists('Database')) {
                                        try {
                                            $notifDbConn = Database::getInstance()->getConnection();
                                        } catch (\Throwable $e) {
                                            $notifDbConn = null;
                                        }
                                    }
                                    if ($notifDbConn) {
                                        $nRes = @$notifDbConn->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id = {$tbUserId} AND is_read = 0");
                                        if ($nRes) {
                                            $topbarUnreadNotifCount = (int)($nRes->fetch_assoc()['c'] ?? 0);
                                        }
                                    }
                                    ?>
                                    <li id="topbarNotificationItem" class="d-inline-block position-relative">
                                        <div class="nav-item p-relative">
                                            <a id="topbarNotificationLink" href="<?= $GLOBALS['base_url'] ?>/notifications" title="Notifications" aria-label="Notifications" class="position-relative d-inline-flex align-items-center justify-content-center" style="padding: 6px 8px; text-decoration: none;">
                                                <div class="notification__icon position-relative d-inline-flex align-items-center">
                                                    <i class="fa-regular fa-bell" style="font-size: 20px; color: #475569;"></i>
                                                    <span id="topbarNotificationBadge" class="badge bg-danger rounded-pill position-absolute" style="top: -6px; right: -8px; font-size: 10px; padding: 2px 5px; font-weight: 700; <?= $topbarUnreadNotifCount > 0 ? '' : 'display: none;' ?>"><?= $topbarUnreadNotifCount ?></span>
                                                </div>
                                            </a>
                                        </div>
                                    </li>
                                <?php endif; ?>
                                <?php
                                $tbRoleId = (int)($_SESSION['user']['role_id'] ?? 0);
                                $tbSecRoleId = (int)($_SESSION['user']['secondary_role_id'] ?? 0);
                                $tbPriRoleId = (int)($_SESSION['user']['primary_role_id'] ?? 0);
                                $tbRoleName = strtolower(trim((string)($_SESSION['user']['role_name'] ?? '')));
                                $tbMgmtRoles = [1, 3, 33, 34, 35, 38];
                                $tbIsManagement = in_array($tbRoleId, $tbMgmtRoles, true)
                                    || in_array($tbSecRoleId, $tbMgmtRoles, true)
                                    || in_array($tbPriRoleId, $tbMgmtRoles, true)
                                    || strpos($tbRoleName, 'management') !== false;
                                if (!$tbIsManagement):
                                ?>
                                <!-- Dedicated Pending Approvals & Tasks Pill (shown only for non-management approvers) -->
                                <li id="topbarApprovalTaskItem" class="d-inline-block position-relative" style="display: none !important;">
                                    <div class="nav-item p-relative">
                                        <a id="topbarApprovalTaskBtn" href="javascript:void(0)" onclick="openApprovalReminderManually(); return false;" title="Pending Approvals & Tasks" aria-label="Pending Approvals & Tasks" class="d-inline-flex align-items-center" style="gap: 6px; padding: 5px 11px; border-radius: 999px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #006837; font-size: 12.5px; font-weight: 600; line-height: 1.2; text-decoration: none;">
                                            <i class="fa-solid fa-clipboard-check" style="font-size: 14px;"></i>
                                            <span class="d-none d-sm-inline">Approvals</span>
                                            <span id="topbarPendingApprovalBadge" class="badge bg-danger rounded-pill" style="font-size: 10px; display: none; padding: 2px 6px; font-weight: 700;">0</span>
                                        </a>
                                    </div>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="nav-item p-relative">
                            <a id="userportfolio" href="#">
                                <div class="user__portfolio">
                                    <div class="user__portfolio-thumb">


                                        <img src="<?= getLoggedInUserImage() ?>" alt="img not found">
                                    </div>

                                    <div class="user__content">
                                        <h5><?= isset($_SESSION['user']['full_name']) ? $_SESSION['user']['full_name'] : 'Admin' ?></h5>
                                        <span>online</span>
                                    </div>
                                </div>
                            </a>
                            <div class="user__dropdown">
                                <ul>
                                    <li>
                                        <a href="<?= $GLOBALS['base_url'] ?>/my-profile"><svg width="16" height="16"
                                                viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <g clip-path="url(#clip0_643_344)">
                                                    <path
                                                        d="M13.6569 10.3431C12.7855 9.47181 11.7484 8.82678 10.6168 8.43631C11.8288 7.60159 12.625 6.20463 12.625 4.625C12.625 2.07478 10.5502 0 8 0C5.44978 0 3.375 2.07478 3.375 4.625C3.375 6.20463 4.17122 7.60159 5.38319 8.43631C4.25162 8.82678 3.2145 9.47181 2.34316 10.3431C0.832156 11.8542 0 13.8631 0 16H1.25C1.25 12.278 4.27803 9.25 8 9.25C11.722 9.25 14.75 12.278 14.75 16H16C16 13.8631 15.1678 11.8542 13.6569 10.3431ZM8 8C6.13903 8 4.625 6.486 4.625 4.625C4.625 2.764 6.13903 1.25 8 1.25C9.86097 1.25 11.375 2.764 11.375 4.625C11.375 6.486 9.86097 8 8 8Z"
                                                        fill="#7A7A7A" />
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_643_344">
                                                        <rect width="16" height="16" fill="white" />
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                            Profile</a>
                                    </li>
                                 
                                    <?php
                                    $tbCanSeeCreateUser = (class_exists('AuthMiddleware') && AuthMiddleware::isStrictUser())
                                        ? AuthMiddleware::canAccessUrl('/create-user')
                                        : (in_array((int)($_SESSION['user']['role_id'] ?? 0), [1, 3, 5], true) || in_array((int)($_SESSION['user']['secondary_role_id'] ?? 0), [1, 3], true) || (function_exists('hasPermission') && hasPermission(['role & permission', 'User Manage', 'Add User'])));
                                    if ($tbCanSeeCreateUser): ?>
                                    <li>
                                        <a href="<?= $GLOBALS['base_url'] ?>/create-user"><svg width="18" height="18" viewBox="0 0 18 18"
                                                fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M12.9224 9.03197C12.5765 8.86754 12.2235 8.7259 11.8644 8.60724C13.0275 7.73424 13.7812 6.34413 13.7812 4.78125C13.7812 2.14488 11.6364 0 8.99999 0C6.36359 0 4.21874 2.14488 4.21874 4.78125C4.21874 6.34585 4.97418 7.73734 6.13943 8.61016C5.07181 8.96165 4.07003 9.50858 3.19323 10.2298C1.58546 11.5522 0.4676 13.3969 0.0456193 15.4239C-0.0866386 16.059 0.0718107 16.7114 0.480256 17.2136C0.886698 17.7134 1.48938 18 2.13373 18H10.793C11.1813 18 11.4961 17.6852 11.4961 17.2969C11.4961 16.9086 11.1813 16.5938 10.793 16.5938H2.13373C1.83356 16.5938 1.65247 16.4262 1.57126 16.3264C1.43102 16.1539 1.37674 15.9295 1.42234 15.7105C2.15201 12.2056 5.24351 9.64527 8.8136 9.55892C8.87544 9.56131 8.93756 9.56251 8.99999 9.56251C9.06303 9.56251 9.12578 9.56128 9.18822 9.55885C10.2823 9.58452 11.3345 9.8342 12.3187 10.3021C12.6694 10.4687 13.0888 10.3196 13.2556 9.96885C13.4223 9.61813 13.2731 9.19868 12.9224 9.03197ZM9.17149 8.15193C9.11443 8.15091 9.05726 8.15039 8.99999 8.15039C8.94325 8.15039 8.88651 8.15095 8.82984 8.152C7.04759 8.06309 5.62499 6.58519 5.62499 4.78125C5.62499 2.92026 7.139 1.40625 8.99999 1.40625C10.861 1.40625 12.375 2.92026 12.375 4.78125C12.375 6.58474 10.9531 8.06236 9.17149 8.15193Z"
                                                    fill="#7A7A7A" />
                                                <path
                                                    d="M17.2969 13.957H15.3633V12.0234C15.3633 11.6351 15.0485 11.3203 14.6602 11.3203C14.2718 11.3203 13.957 11.6351 13.957 12.0234V13.957H12.0234C11.6351 13.957 11.3203 14.2718 11.3203 14.6602C11.3203 15.0485 11.6351 15.3633 12.0234 15.3633H13.957V17.2969C13.957 17.6852 14.2718 18 14.6602 18C15.0485 18 15.3633 17.6852 15.3633 17.2969V15.3633H17.2969C17.6852 15.3633 18 15.0485 18 14.6602C18 14.2718 17.6852 13.957 17.2969 13.957Z"
                                                    fill="#7A7A7A" />
                                            </svg>
                                            add acount
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                    <?php if (isset($_SESSION['user']['secondary_role_id']) && !empty($_SESSION['user']['secondary_role_id'])): ?>
                                        <li>
                                            <a href="<?= $GLOBALS['base_url'] ?>/switch-role">
                                                <i class="fa-regular fa-user" style="font-size: 16px; margin-right: 8px; color: #7A7A7A;"></i>
                                                Switch Role
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    <li>

                                        <a href="<?= $GLOBALS['base_url']  ?>/logout"><svg width="18" height="18" viewBox="0 0 18 18"
                                                fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <g clip-path="url(#clip0_643_343)">
                                                    <path
                                                        d="M17.4368 8.43771H10.312C10.0015 8.43771 9.74951 8.18572 9.74951 7.87523C9.74951 7.56474 10.0015 7.31274 10.312 7.31274H17.4368C17.7473 7.31274 17.9993 7.56474 17.9993 7.87523C17.9993 8.18572 17.7473 8.43771 17.4368 8.43771Z"
                                                        fill="#7A7A7A" />
                                                    <path
                                                        d="M14.6244 11.2502C14.4803 11.2502 14.3364 11.1954 14.2268 11.0852C14.0071 10.8654 14.0071 10.5091 14.2268 10.2894L16.6418 7.87457L14.2268 5.45958C14.0071 5.23986 14.0071 4.88364 14.2268 4.66392C14.4467 4.44406 14.8029 4.44406 15.0226 4.66392L17.835 7.47633C18.0547 7.69605 18.0547 8.05227 17.835 8.27199L15.0226 11.0844C14.9123 11.1954 14.7684 11.2502 14.6244 11.2502Z"
                                                        fill="#7A7A7A" />
                                                    <path
                                                        d="M5.99986 18.0002C5.83932 18.0002 5.68703 17.9776 5.53488 17.9304L1.02142 16.4267C0.407305 16.2122 0 15.64 0 15.0003V1.50073C0 0.673487 0.672754 0.000732422 1.5 0.000732422C1.66039 0.000732422 1.81269 0.0232537 1.96498 0.0704934L6.4783 1.5742C7.09255 1.7887 7.49972 2.36093 7.49972 3.00059V16.5002C7.49972 17.3274 6.8271 18.0002 5.99986 18.0002ZM1.5 1.1257C1.29374 1.1257 1.12496 1.29447 1.12496 1.50073V15.0003C1.12496 15.16 1.23222 15.3085 1.3852 15.3617L5.8775 16.8587C5.90977 16.8692 5.95179 16.8752 5.99986 16.8752C6.20612 16.8752 6.37475 16.7064 6.37475 16.5002V3.00059C6.37475 2.84088 6.2675 2.69244 6.11452 2.63915L1.62222 1.14218C1.58995 1.13174 1.54793 1.1257 1.5 1.1257Z"
                                                        fill="#7A7A7A" />
                                                    <path
                                                        d="M11.4371 6.00035C11.1266 6.00035 10.8746 5.74836 10.8746 5.43786V2.06297C10.8746 1.54622 10.454 1.12545 9.93722 1.12545H1.49998C1.18949 1.12545 0.9375 0.873462 0.9375 0.562971C0.9375 0.252479 1.18949 0.000488281 1.49998 0.000488281H9.93722C11.075 0.000488281 11.9996 0.925234 11.9996 2.06297V5.43786C11.9996 5.74836 11.7476 6.00035 11.4371 6.00035Z"
                                                        fill="#7A7A7A" />
                                                    <path
                                                        d="M9.93699 15.7501H6.93699C6.6265 15.7501 6.37451 15.4981 6.37451 15.1876C6.37451 14.8771 6.6265 14.6251 6.93699 14.6251H9.93699C10.4537 14.6251 10.8744 14.2044 10.8744 13.6876V10.3127C10.8744 10.0022 11.1264 9.75024 11.4369 9.75024C11.7473 9.75024 11.9993 10.0022 11.9993 10.3127V13.6876C11.9993 14.8254 11.0747 15.7501 9.93699 15.7501Z"
                                                        fill="#7A7A7A" />
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_643_343">
                                                        <rect width="18" height="18" fill="white" />
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                            Log Out</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- <pre>
                <php print_r($_SESSION) ?>
            </pre> -->

            <div class="body__overlay"></div>
            <!-- App header area end -->