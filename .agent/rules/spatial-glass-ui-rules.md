# TPHL-ERP — Master Crystal Spatial Glassmorphism UI/UX & Anti-Regression Rules

Every AI agent and developer converting existing pages or building new pages in `TPHL-ERP` MUST strictly follow these standards so previously resolved UI, contrast, layering, spacing, and responsiveness issues NEVER recur.

---

## 1. Zero-Breakage Opt-In Rollout Architecture
1. **Route-Based Modular Activation (`app/config/glass_routes.php`):**
   - Enable converted pages exclusively via `app/config/glass_routes.php` under `modules` (`hrm`, `crm`, or `shared`), resolved automatically in `app/views/layouts/master.php` (`$current_route` -> `$_GET['url']` -> case-insensitive `REQUEST_URI` fallback).
   - **Modular Scoped Glass CSS (`public/assets/css/glass/`):**
     - `glass/core.css` — Global 3-mode tokens, backdrop, sidebar, topbar, base cards/inputs/tables/modals, DataTables, plugins, alerts, Deep Light guard, hub tabs, filled outline buttons & print safety (loaded on ALL Glass routes).
     - `glass/hrm.css` — HRM, Employee Directory, Attendance, Tipsoi, Leave, Payroll, Meal Tracker, ATS & Employee Self-Service styles (loaded ONLY on `hrm` routes).
     - `glass/crm.css` — Sales Dashboards, Leads, Bookings, Inventory, Incentives, Sales Performance, Follow-Up Comparison, Digital Marketing & WhatsApp styles (loaded ONLY on `crm` routes).
     - `glass/shared.css` — My Work, Tasks/Ledger, Task Performance, Notifications, Approvals, Todo & Feature Requisitions styles (loaded ONLY on `shared` routes).
     - Never add new styles to the deprecated compatibility bridge `public/assets/css/hrm-v2-glass.css`.
   - **Never remove legacy CSS** (`main.css`, `style.css`, `bootstrap.min.css`) while unconverted modules (`Accounts`, `CED`, `Construction`) still depend on them.
   - **Exclude Print & PDF Routes:** Never add standalone print/PDF routes (`print-*`, `*-pdf`, `booking-invoice`, `payment-booking-invoice`) to `glass_routes.php` so printable documents stay pure white paper.
2. **Zero Logic Changes During UI Migration:**
   - Do not alter controller queries, permissions, form actions, or business logic when upgrading a page's UI.
3. **Mandatory Cache Busting:**
   - After EVERY edit to any stylesheet under `public/assets/css/glass/`, bump `$glassCssVersion` in `app/views/layouts/header.php` and verify modified PHP files with `php -l`.

---

## 2. 3-Mode Spatial Glass & Strict 2-Color TPHL Brand Standard
1. **Synced 3-Mode Theme Switcher:**
   - Every Glass page and `/login` MUST support all 3 modes (`Airy Light` = `airy`, `Deep Light` = `deep`, `Dark Glass` = `dark`) persisted via `localStorage` key `tphl_hrm_v2_glass_mode` (`html[data-v2-glass]`).
2. **Strict 2-Color Brand Palette (Zero Rainbow Clutter):**
   - **Primary (TPHL Deep Emerald):** `#0f6b43` (Light/Deep) / `#34D399` (Dark highlight)
   - **Secondary (Soft Sage Teal):** `#0f766e` (Light/Deep) / `#7bb7b3` (Dark)
   - Use **Red** (`#dc2626` / `#f87171`) ONLY for destructive/absent/skipped/off/error states, and **Amber** (`#b45309` / `#fbbf24`) ONLY for late/pending/warning states. Never mix bright Bootstrap blue, cyan, or purple across cards and primary buttons.
3. **Dynamic Company Logos:**
   - Always load company logos dynamically from `site_settings` (`white_logo` for Airy/Deep Light, `dark_logo` for Dark Glass). Never hardcode template placeholder SVGs.
4. **Simple English & Currency Standard:**
   - Use clear Simple English in UI labels and `TK.` / `BDT` for currency formatting (avoid Bengali Unicode Taka symbol in new UI components).

---

## 3. Contrast & Theme-Safety Guardrails (All 3 Modes)
1. **Deep Light Backdrop vs Frosted Cards (Zero Dark Text on Dark Emerald Wall!):**
   - Headings, subtitles, eyebrows, and breadcrumbs sitting **directly over the dark emerald wallpaper** (`.pagetitle`, `.page-header-breadcrumb:not(.report-header-card)`, `.page-title-box`, `.sd-title` / `.sd-subtitle`, `.sp-head`, `.lir-page-title`, `.dash-title`, and top-level heading rows outside cards) MUST render crisp Pure White (`#FFFFFF` / `rgba(236, 253, 245, 0.94)`) with subtle readability shadow (`0 2px 12px rgba(0, 18, 12, 0.45)`).
   - Outline & light buttons sitting directly on the Deep Light wallpaper (e.g., `Definitions`, `Back`) MUST use frosted white glass pills (`rgba(255, 255, 255, 0.88)`) with dark emerald text (`#064E2E`).
   - Frosted white header cards (`.report-header-card`, `.card`, `.card__wrapper`) MUST ALWAYS be protected so text **inside** frosted white cards stays crisp dark ink (`#061812` primary, `#122B23` secondary, `#1E3A30` muted — never faint `#94a3b8` or white-on-white), with Deep Light card opacity rich enough (`0.70–0.82`) that dark building textures never wash out small KPI captions.
2. **Never Leave Alerts Transparent:**
   - All `.alert` boxes MUST render as frosted glass cards (`rgba(255, 255, 255, 0.84)` Light/Deep; `rgba(11, 29, 23, 0.86)` Dark) with a 4px semantic left border so text never blends into the architectural background.
3. **No Inline `!important` Color/White Traps:**
   - Avoid inline `style="background-color: #ffffff"` or `style="color: #198754 !important;"` on headings, KPI numbers, or cards.
   - For shared partials with inline `#id` `<style>` blocks (e.g., `app/views/layouts/management_approval_notice.php`), add a dedicated `body.hrm-v2-glass #<id>` override block inside that partial so it renders authentic Crystal Glass without specificity conflicts.
4. **Tables, Card Bodies & DataTables in Dark & Light Glass:**
   - Always keep `.card-body` `background: transparent !important;`.
   - Override Bootstrap 5's table variables and `> tbody > tr > *` ONLY — **NEVER** apply `background-color: transparent !important` to `> :not(caption) > * > *` (that wipes out sticky `thead th` backgrounds and causes row-over-header overlap!).
   - All `thead th` and sticky table headers MUST have **97%–98% opaque frosted surfaces** (`rgba(232, 245, 240, 0.98)` Light/Deep; `rgba(10, 29, 23, 0.98)` Dark).
   - Horizontally sticky first-column cells (`td[style*="position: sticky"]`) MUST also keep a 98%-opaque frosted surface.
   - Any JS that injects sticky `.dataTables_scrollHead` CSS at runtime MUST check `document.body.classList.contains('hrm-v2-glass')` and never force `#fff !important`.
   - Style native `<select> option` in Dark Glass (`#0c221b` bg, `#F2FBF7` text).
5. **ApexCharts / SVG Charts & Action Buttons:**
   - Always ensure `.apexcharts-datalabel-value`, `.apexcharts-datalabel-label`, axis labels, and tooltips adapt cleanly in Dark Glass (`#FFFFFF` / `#CBE2DA`).
   - Action buttons (`View`, `Edit`, `Delete`, `.btn-outline-theme-border`, `#topbarApprovalTaskBtn`) MUST always have explicit high-contrast fills, borders, and text in all 3 modes.
6. **Topbar Single-Row Alignment:**
   - Keep `.app__header-action ul`, `ul > li`, and `.notification__icon` on a strict single horizontal centerline (`display: inline-flex; align-items: center; line-height: 1`).

---

## 4. Strict Global Z-Index & Sticky Layering Hierarchy
Never allow content cards, filter bars, dropdowns, or sticky table headers to climb above the fixed floating topbar or block modals:

| Layer | Selector | Required `z-index` |
|---|---|---|
| Normal Cards & Grids | `#employeeGridView`, tables | `1` |
| Sticky Table Headers | `thead.sticky-top`, `.attendance-scrollable thead th`, `.dataTables_scrollHead` | `12`–`15` |
| Filter Cards with Dropdowns | `form .card__wrapper`, `.card:has(.dropdown-menu)`, `:focus-within` | `40` (`overflow: visible`) |
| In-Page Autocomplete Menus | `#employeeSuggestions` | `500` |
| Floating Topbar | `.app__header__area` | `1035` |
| Mobile Sidebar Backdrop | `.app__offcanvas-overlay` | `1038` |
| Floating Sidebar | `.app-sidebar` | `1040` |
| Bootstrap Modals | `.modal-backdrop` / `.modal` | `1050` / `1055` |
| SweetAlert2 | `.swal2-container` | `1000005` |

- **Critical Rules:**
  - **Never** set `z-index` on `.app__slide-wrapper` (views often place Bootstrap `.modal` elements inside `.app__slide-wrapper`; trapping its stacking context would put modals behind `.modal-backdrop` and `.app__header__area`).
  - **Never** put `overflow: hidden` on `.dataTables_scroll` when `.dataTables_scrollHead` uses `position: sticky` (Chromium turns `overflow: hidden` into the sticky scroll container and creates a blank gap equal to `top: 88px` at the top of the table). Keep `.dataTables_scroll` `overflow: visible !important` and round `.dataTables_scrollHead` / `.dataTables_scrollFoot` individually.

---

## 5. Form, Grid, Typography & Sidebar Spacing Standards
1. **Override Manez `main.css` Broken Gutters:**
   - Legacy `main.css` sets `.g-3 { gap: 3px; }` which breaks Bootstrap 12-column grids and jams inputs/cards together. Always enforce `gap: 0` with proper `--bs-gutter-x/y` (`0.65rem` on `.g-1`, `0.8rem` on `.g-2`, `1rem` on `.g-3`), `margin-top: 12px` between consecutive form `.row` blocks, `10px`/`14px` on `.gap-2`/`.gap-3`, and `14px` on horizontal card carousels (`#deptChartsContainer`, `.scroll-container`).
2. **Seamless `.input-group` Capsules:**
   - First/middle/last children inside `.input-group` MUST join flush (rounded outer corners only, `0` inner radius) while separate adjacent `.input-group` fields keep clear column gutters.
3. **Standardized Page Header Scale & Margin:**
   - Page titles (`.pagetitle`, `.page-header-breadcrumb`) MUST use `font-size: clamp(1.12rem, 1.45vw, 1.32rem)`, `font-weight: 800`, and `margin-bottom: 16px` (`12px` on mobile) — never giant 32px+ headings colliding with the card below.
4. **Sidebar Alignment & Submenu Indentation:**
   - Keep `overflow-x: hidden` on `.simplebar-content-wrapper` and `width: calc(100% - 16px)` on `.sidebar__menu-item` so icons never clip.
   - Right-indent `.sidebar-menu.child1` (`margin-left: 22px`) and `.child2/.child3` (`margin-left: 14px`) with a subtle vertical guide border, and position the `::before` dash cleanly inside the pill (`inset-inline-start: 9px`).

---

## 6. Multi-Device Responsiveness (PC, Laptop `1366×768`, Tablet & Mobile)
1. **Zero Horizontal Wobble / Shift on Mobile (`<= 767.98px`):**
   - Lock `html`, `body`, `.page__full-wrapper`, `.page__body-wrapper`, and `.app__slide-wrapper` with `overflow-x: hidden / clip` and `overscroll-behavior-x: none`.
   - Keep symmetric `12px` outer page padding with `.row { margin: 0 -6px; }` and `.row > [class*="col"] { padding: 0 6px; }` so cards align symmetrically with zero horizontal overflow.
2. **Native-App Mobile Topbar & Controls:**
   - Center `.app__header__area` cleanly (`left: 10px; right: 10px; width: calc(100% - 20px)`), hide desktop-only Fullscreen and empty language items on mobile, and keep `38px–44px` minimum touch targets.
   - Modals adapt to bottom sheets (`max-height: 90dvh`), filter pill bars scroll horizontally (`overflow-x: auto; flex-nowrap`), and DataTables search/length stack full-width cleanly.

---

## 7. Mandatory Pre-Delivery Checklist for Every New Module / Page
Before marking any UI migration batch done:
1. Scan target views for `<style>`, `bg-white`, `linear-gradient`, `#fff`, `z-index`, `sticky`, and DataTables `scrollX`.
2. Register only UI routes in `app/config/glass_routes.php` under the right module (`hrm`, `crm`, `shared`, or a new module file when migrating Accounts/CED/Construction) — never Print/PDF routes.
3. Place new module styles inside `public/assets/css/glass/<module>.css` (or `glass/core.css` only for truly global design tokens/components) and bump `$glassCssVersion` in `app/views/layouts/header.php`.
4. Run `php -l` on every modified PHP file (0 syntax errors).
5. Verify **Airy Light**, **Deep Light**, **Dark Glass**, Laptop (`1366×768`), and Mobile (`375px`) layouts.
