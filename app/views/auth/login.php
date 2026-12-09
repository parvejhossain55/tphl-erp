<?php
$baseUrl = rtrim((string) ($GLOBALS['base_url'] ?? ''), '/');
$loginMessage = !empty($message) ? (string) $message : '';

// Dynamic Company Logo from Site Settings (matches sidebar Light / Dark mode logic)
$settingsLightLogoFile = function_exists('getSetting') ? trim((string) getSetting('white_logo')) : '';
$settingsDarkLogoFile  = function_exists('getSetting') ? trim((string) getSetting('dark_logo')) : '';

$loginLightLogoUrl = ($settingsLightLogoFile !== '' && function_exists('getImage'))
    ? getImage('settings', $settingsLightLogoFile)
    : ($baseUrl . '/assets/images/logo/tphl_logo.png');

$loginDarkLogoUrl = ($settingsDarkLogoFile !== '' && function_exists('getImage'))
    ? getImage('settings', $settingsDarkLogoFile)
    : ($baseUrl . '/assets/images/logo/logo_white.png');
?>
<!doctype html>
<html lang="en" data-v2-glass="airy">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Sign In — The Premium Homes Ltd. ERP</title>
    <meta name="description" content="The Premium Homes Ltd. — Enterprise Resource Planning Unified Portal">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/x-icon" href="<?= $baseUrl ?>/assets/images/logo/tphl_logo.png">

    <!-- Fonts & Icons (Lightweight — Zero Unused ERP Plugin Bloat) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/vendor/fontawesome-pro.css">

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('tphl_hrm_v2_glass_mode') || 'airy';
                if (saved !== 'airy' && saved !== 'deep' && saved !== 'dark') saved = 'airy';
                document.documentElement.setAttribute('data-v2-glass', saved);
            } catch (e) {
                document.documentElement.setAttribute('data-v2-glass', 'airy');
            }
        })();
    </script>

    <style>
        /* =====================================================================
           TPHL-ERP — CRYSTAL SPATIAL GLASSMORPHISM LOGIN PAGE (V2 PARITY)
           3 Synced Modes: Airy Light | Deep Light | Dark Glass
           Strict 2-Color Brand Palette: #0F6B43 (Deep Emerald) + #7BB7B3 (Sage)
           ===================================================================== */
        *, *::before, *::after {
            box-sizing: border-box;
        }

        :root,
        html[data-v2-glass="airy"] {
            --lg-wallpaper: url('<?= $baseUrl ?>/assets/images/hrm-v2/bg-building-light.webp');
            --lg-wallpaper-filter: saturate(1.12) brightness(1.06);
            --lg-veil: linear-gradient(135deg, rgba(162, 206, 202, 0.42) 0%, rgba(196, 224, 220, 0.32) 50%, rgba(130, 184, 178, 0.42) 100%);
            --lg-card-bg: rgba(255, 255, 255, 0.64);
            --lg-sub-bg: rgba(255, 255, 255, 0.52);
            --lg-input-bg: rgba(255, 255, 255, 0.80);
            --lg-border: rgba(255, 255, 255, 0.72);
            --lg-border-top: rgba(255, 255, 255, 0.96);
            --lg-border-subtle: rgba(15, 107, 67, 0.22);
            --lg-shadow: 0 24px 60px rgba(7, 36, 26, 0.18), 0 4px 16px rgba(7, 36, 26, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.95);
            --lg-text: #061812;
            --lg-text-sec: #18362C;
            --lg-text-muted: #2F5045;
            --lg-accent: #0F6B43;
            --lg-accent-bright: #12805F;
            --lg-pill-bg: rgba(15, 107, 67, 0.13);
            --lg-pill-text: #045C32;
            --lg-pill-border: rgba(15, 107, 67, 0.28);
            --lg-switcher-bg: rgba(255, 255, 255, 0.66);
            --lg-footer-text: #08241B;
            --lg-alert-bg: rgba(220, 38, 38, 0.13);
            --lg-alert-border: rgba(220, 38, 38, 0.36);
            --lg-alert-text: #991B1B;
        }

        html[data-v2-glass="deep"] {
            --lg-wallpaper: url('<?= $baseUrl ?>/assets/images/hrm-v2/bg-building-dark.webp');
            --lg-wallpaper-filter: saturate(1.18) brightness(0.95);
            --lg-veil: linear-gradient(135deg, rgba(15, 107, 67, 0.44) 0%, rgba(11, 56, 42, 0.56) 50%, rgba(123, 183, 179, 0.30) 100%);
            --lg-card-bg: rgba(255, 255, 255, 0.68);
            --lg-sub-bg: rgba(255, 255, 255, 0.54);
            --lg-input-bg: rgba(255, 255, 255, 0.84);
            --lg-border: rgba(255, 255, 255, 0.72);
            --lg-border-top: rgba(255, 255, 255, 0.96);
            --lg-border-subtle: rgba(15, 107, 67, 0.24);
            --lg-shadow: 0 26px 64px rgba(2, 20, 14, 0.38), 0 4px 16px rgba(2, 20, 14, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.94);
            --lg-text: #061812;
            --lg-text-sec: #18362C;
            --lg-text-muted: #2F5045;
            --lg-accent: #0F6B43;
            --lg-accent-bright: #12805F;
            --lg-pill-bg: rgba(15, 107, 67, 0.14);
            --lg-pill-text: #045C32;
            --lg-pill-border: rgba(15, 107, 67, 0.30);
            --lg-switcher-bg: rgba(255, 255, 255, 0.72);
            --lg-footer-text: rgba(240, 253, 244, 0.92);
            --lg-alert-bg: rgba(220, 38, 38, 0.14);
            --lg-alert-border: rgba(220, 38, 38, 0.36);
            --lg-alert-text: #991B1B;
        }

        html[data-v2-glass="dark"] {
            --lg-wallpaper: url('<?= $baseUrl ?>/assets/images/hrm-v2/bg-building-dark.webp');
            --lg-wallpaper-filter: saturate(1.10) brightness(0.62);
            --lg-veil: linear-gradient(135deg, rgba(4, 22, 16, 0.76) 0%, rgba(6, 30, 24, 0.70) 50%, rgba(10, 42, 34, 0.74) 100%);
            --lg-card-bg: rgba(11, 28, 23, 0.64);
            --lg-sub-bg: rgba(255, 255, 255, 0.06);
            --lg-input-bg: rgba(5, 17, 14, 0.54);
            --lg-border: rgba(123, 183, 179, 0.24);
            --lg-border-top: rgba(255, 255, 255, 0.22);
            --lg-border-subtle: rgba(123, 183, 179, 0.26);
            --lg-shadow: 0 28px 68px rgba(0, 0, 0, 0.56), inset 0 1px 0 rgba(255, 255, 255, 0.14);
            --lg-text: #F2FBF7;
            --lg-text-sec: #CBE2DA;
            --lg-text-muted: #9AC0B4;
            --lg-accent: #2EC486;
            --lg-accent-bright: #34D399;
            --lg-pill-bg: rgba(46, 196, 134, 0.16);
            --lg-pill-text: #6EE7B7;
            --lg-pill-border: rgba(46, 196, 134, 0.34);
            --lg-switcher-bg: rgba(11, 28, 23, 0.68);
            --lg-footer-text: rgba(215, 238, 230, 0.84);
            --lg-alert-bg: rgba(239, 68, 68, 0.18);
            --lg-alert-border: rgba(248, 113, 113, 0.42);
            --lg-alert-text: #FECACA;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--lg-text);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* Ambient Architectural Wallpaper + Translucent Veil */
        .lg-wallpaper {
            position: fixed;
            inset: 0;
            z-index: 0;
            background-image: var(--lg-wallpaper);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            filter: var(--lg-wallpaper-filter);
            transform: scale(1.02);
            transition: background-image 0.45s ease, filter 0.45s ease;
        }

        .lg-veil {
            position: fixed;
            inset: 0;
            z-index: 1;
            background: var(--lg-veil);
            transition: background 0.45s ease;
        }

        /* Full Viewport Shell */
        .lg-shell {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 16px 22px 18px;
        }

        /* Minimalist Top Bar (3-Mode Glass Switcher synced with ERP) */
        .lg-topbar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
        }

        .lg-switcher {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 4px;
            border-radius: 999px;
            background: var(--lg-switcher-bg);
            backdrop-filter: blur(18px) saturate(180%);
            -webkit-backdrop-filter: blur(18px) saturate(180%);
            border: 1px solid var(--lg-border);
            box-shadow: 0 8px 24px rgba(4, 24, 18, 0.14);
        }

        .lg-mode-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            background: transparent;
            color: var(--lg-text-sec);
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .lg-mode-btn:hover {
            background: rgba(15, 107, 67, 0.12);
            color: var(--lg-text);
        }

        .lg-mode-btn.active {
            background: linear-gradient(135deg, #0f6b43 0%, #12805f 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(15, 107, 67, 0.34);
        }

        /* Centered Floating Crystal Login Card */
        .lg-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 14px 0;
        }

        .lg-card {
            width: 100%;
            max-width: 438px;
            padding: 28px 30px 24px;
            border-radius: 24px;
            background: var(--lg-card-bg);
            backdrop-filter: blur(26px) saturate(190%);
            -webkit-backdrop-filter: blur(26px) saturate(190%);
            border: 1px solid var(--lg-border);
            border-top-color: var(--lg-border-top);
            border-left-color: var(--lg-border-top);
            box-shadow: var(--lg-shadow);
            animation: lgFadeUp 0.42s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes lgFadeUp {
            from {
                opacity: 0;
                transform: translateY(14px) scale(0.99);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Logo & Portal Heading */
        .lg-brand-head {
            text-align: center;
            margin-bottom: 20px;
        }

        .lg-logo-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .lg-logo {
            height: 44px;
            width: auto;
            max-width: 225px;
            object-fit: contain;
            display: block;
        }

        .lg-logo-white {
            display: none;
        }

        html[data-v2-glass="dark"] .lg-logo-dark {
            display: none;
        }

        html[data-v2-glass="dark"] .lg-logo-white {
            display: block;
        }

        .lg-title {
            margin: 0 0 4px;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(1.28rem, 2vw, 1.48rem);
            font-weight: 800;
            letter-spacing: -0.025em;
            color: var(--lg-text);
            line-height: 1.2;
        }

        .lg-subtitle {
            margin: 0;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--lg-text-muted);
        }

        /* Error Alert */
        .lg-alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-bottom: 16px;
            padding: 10px 13px;
            border-radius: 12px;
            background: var(--lg-alert-bg);
            border: 1px solid var(--lg-alert-border);
            color: var(--lg-alert-text);
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.45;
        }

        .lg-alert i {
            margin-top: 2px;
            flex-shrink: 0;
        }

        /* Form Fields */
        .lg-form {
            display: grid;
            gap: 14px;
        }

        .lg-label {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--lg-text-sec);
        }

        .lg-label i {
            color: var(--lg-accent);
            font-size: 12px;
        }

        .lg-input-wrap {
            position: relative;
        }

        .lg-input {
            width: 100%;
            height: 44px;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1px solid var(--lg-border-subtle);
            background: var(--lg-input-bg);
            color: var(--lg-text);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 500;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .lg-input.has-toggle {
            padding-right: 44px;
        }

        .lg-input::placeholder {
            color: var(--lg-text-muted);
            opacity: 0.72;
        }

        .lg-input:focus {
            border-color: var(--lg-accent);
            box-shadow: 0 0 0 3.5px rgba(15, 107, 67, 0.20);
        }

        .lg-pass-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border: none;
            border-radius: 9px;
            background: transparent;
            color: var(--lg-text-muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .lg-pass-toggle:hover {
            background: rgba(15, 107, 67, 0.12);
            color: var(--lg-text);
        }

        /* Options Row */
        .lg-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12.5px;
            margin-top: -2px;
        }

        .lg-remember {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            color: var(--lg-text-sec);
            font-weight: 500;
            user-select: none;
        }

        .lg-remember input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: #0f6b43;
            cursor: pointer;
        }

        .lg-link {
            color: var(--lg-accent);
            font-weight: 600;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }

        .lg-link:hover {
            text-decoration: underline;
            opacity: 0.88;
        }

        /* V2 Signature Security Sub-Card */
        .lg-security-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 12px;
            border-radius: 12px;
            background: var(--lg-sub-bg);
            border: 1px solid var(--lg-border);
        }

        .lg-security-left {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--lg-text-sec);
        }

        .lg-security-left i {
            color: var(--lg-accent);
            font-size: 13px;
        }

        .lg-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            background: var(--lg-pill-bg);
            color: var(--lg-pill-text);
            border: 1px solid var(--lg-pill-border);
            white-space: nowrap;
        }

        /* Luminous Deep Emerald Submit Button */
        .lg-submit {
            width: 100%;
            min-height: 46px;
            padding: 11px 18px;
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 13px;
            background: linear-gradient(135deg, #0f6b43 0%, #12805f 100%);
            color: #ffffff;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.01em;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            box-shadow: 0 10px 26px rgba(15, 107, 67, 0.36), inset 0 1px 0 rgba(255, 255, 255, 0.25);
            transition: transform 0.16s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .lg-submit:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 14px 32px rgba(15, 107, 67, 0.44), inset 0 1px 0 rgba(255, 255, 255, 0.32);
            filter: brightness(1.04);
        }

        .lg-submit:active:not(:disabled) {
            transform: translateY(0);
        }

        .lg-submit:disabled {
            opacity: 0.78;
            cursor: wait;
        }

        /* Card Help Row & Page Footer */
        .lg-help {
            margin: 16px 0 0;
            padding-top: 14px;
            border-top: 1px solid var(--lg-border);
            text-align: center;
            font-size: 12px;
            color: var(--lg-text-muted);
        }

        .lg-footer {
            text-align: center;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--lg-footer-text);
            letter-spacing: 0.01em;
            text-shadow: 0 1px 6px rgba(0, 0, 0, 0.12);
        }

        /* Laptop 1366x768 Compact Ergonomics */
        @media (max-height: 780px) and (min-width: 768px) {
            .lg-shell {
                padding: 12px 20px 12px;
            }
            .lg-card {
                padding: 22px 26px 20px;
            }
            .lg-brand-head {
                margin-bottom: 14px;
            }
            .lg-logo {
                height: 38px;
            }
            .lg-form {
                gap: 11px;
            }
            .lg-input {
                height: 41px;
            }
            .lg-submit {
                min-height: 43px;
            }
            .lg-help {
                margin-top: 12px;
                padding-top: 10px;
            }
        }

        /* Native-App Mobile View (<= 575.98px) */
        @media (max-width: 575.98px) {
            .lg-shell {
                padding: 14px 14px 16px;
            }
            .lg-mode-btn span {
                display: none;
            }
            .lg-mode-btn {
                padding: 7px 11px;
                font-size: 13px;
                min-height: 34px;
            }
            .lg-card {
                padding: 22px 18px 20px;
                border-radius: 20px;
            }
            .lg-logo {
                height: 38px;
            }
            .lg-input {
                height: 46px;
                font-size: 15px;
            }
            .lg-submit {
                min-height: 48px;
                font-size: 14.5px;
            }
            .lg-security-box {
                flex-wrap: wrap;
                justify-content: center;
                text-align: center;
            }
        }
    </style>
</head>

<body>
    <div class="lg-wallpaper" aria-hidden="true"></div>
    <div class="lg-veil" aria-hidden="true"></div>

    <div class="lg-shell">
        <!-- Minimalist Top Bar: 3-Mode Glass Switcher -->
        <header class="lg-topbar">
            <div class="lg-switcher" role="group" aria-label="Glass Theme Mode">
                <button type="button" class="lg-mode-btn" data-glass-btn="airy" onclick="window.tphlLoginSetMode('airy')" title="Airy Light Glass">
                    <i class="fa-solid fa-sun-bright"></i><span>Airy Light</span>
                </button>
                <button type="button" class="lg-mode-btn" data-glass-btn="deep" onclick="window.tphlLoginSetMode('deep')" title="Deep Light Glass">
                    <i class="fa-solid fa-gem"></i><span>Deep Light</span>
                </button>
                <button type="button" class="lg-mode-btn" data-glass-btn="dark" onclick="window.tphlLoginSetMode('dark')" title="Dark Glass">
                    <i class="fa-solid fa-moon"></i><span>Dark Glass</span>
                </button>
            </div>
        </header>

        <!-- Centered Crystal Glass Login Card -->
        <main class="lg-main">
            <section class="lg-card" aria-label="Sign in to The Premium Homes Ltd. ERP">
                <div class="lg-brand-head">
                    <div class="lg-logo-wrap">
                        <img class="lg-logo lg-logo-dark" src="<?= htmlspecialchars($loginLightLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="The Premium Homes Ltd.">
                        <img class="lg-logo lg-logo-white" src="<?= htmlspecialchars($loginDarkLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="The Premium Homes Ltd.">
                    </div>
                    <h1 class="lg-title">The Premium Homes ERP</h1>
                    <p class="lg-subtitle">Enterprise Resource Planning &bull; Unified Portal</p>
                </div>

                <?php if ($loginMessage !== ''): ?>
                    <div class="lg-alert" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($loginMessage, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= $baseUrl ?>/admin-login" class="lg-form" id="tphlLoginForm">
                    <div>
                        <label class="lg-label" for="nameEmail">
                            <i class="fa-solid fa-envelope"></i>
                            <span>Official Email Address</span>
                        </label>
                        <div class="lg-input-wrap">
                            <input
                                class="lg-input"
                                name="email"
                                id="nameEmail"
                                type="email"
                                placeholder="name@dpremiumhomes.com"
                                autocomplete="email"
                                required
                            >
                        </div>
                    </div>

                    <div>
                        <label class="lg-label" for="passwordInput">
                            <i class="fa-solid fa-lock"></i>
                            <span>Password</span>
                        </label>
                        <div class="lg-input-wrap">
                            <input
                                class="lg-input has-toggle"
                                type="password"
                                name="password"
                                id="passwordInput"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button
                                class="lg-pass-toggle"
                                type="button"
                                id="loginPasswordToggle"
                                aria-label="Show password"
                                title="Show password"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="lg-options">
                        <label class="lg-remember" for="remember-me">
                            <input type="checkbox" id="remember-me">
                            <span>Remember me</span>
                        </label>
                        <a class="lg-link" href="mailto:tech@dpremiumhomes.com?subject=ERP%20Password%20Reset%20Request">Forgot password?</a>
                    </div>

                    <div class="lg-security-box">
                        <div class="lg-security-left">
                            <i class="fa-solid fa-shield-check"></i>
                            <span>Single Sign-On Security</span>
                        </div>
                        <span class="lg-pill">Encrypted Session Auth</span>
                    </div>

                    <button class="lg-submit" type="submit" id="loginSubmitBtn">
                        <span>Sign In to TPHL ERP</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>

                <p class="lg-help">
                    Need assistance? <a class="lg-link" href="mailto:tech@dpremiumhomes.com">Contact IT Support</a>
                </p>
            </section>
        </main>

        <footer class="lg-footer">
            &copy; <?= date('Y') ?> The Premium Homes Ltd. &bull; One Team &bull; One System
        </footer>
    </div>

    <script>
        (function () {
            window.tphlLoginSetMode = function (mode) {
                if (mode !== 'airy' && mode !== 'deep' && mode !== 'dark') mode = 'airy';
                document.documentElement.setAttribute('data-v2-glass', mode);
                try { localStorage.setItem('tphl_hrm_v2_glass_mode', mode); } catch (e) {}
                document.querySelectorAll('.lg-mode-btn[data-glass-btn]').forEach(function (btn) {
                    btn.classList.toggle('active', btn.getAttribute('data-glass-btn') === mode);
                });
            };

            var activeMode = document.documentElement.getAttribute('data-v2-glass') || 'airy';
            window.tphlLoginSetMode(activeMode);

            var passwordInput = document.getElementById('passwordInput');
            var passwordToggle = document.getElementById('loginPasswordToggle');
            if (passwordInput && passwordToggle) {
                passwordToggle.addEventListener('click', function (e) {
                    e.preventDefault();
                    var isHidden = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
                    passwordToggle.innerHTML = isHidden
                        ? '<i class="fa-regular fa-eye-slash"></i>'
                        : '<i class="fa-regular fa-eye"></i>';
                    passwordToggle.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                    passwordToggle.setAttribute('title', isHidden ? 'Hide password' : 'Show password');
                });
            }

            var form = document.getElementById('tphlLoginForm');
            var submitBtn = document.getElementById('loginSubmitBtn');
            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Authenticating...</span>';
                });
            }
        }());
    </script>
</body>

</html>
