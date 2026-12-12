<?php
$page_title = "CED Collection Statement";
$page = 'CED';
$show_breadcrumb = true;

$base_url = $base_url ?? ($GLOBALS['base_url'] ?? '');

$filters           = $filters ?? [];
$summary           = $summary ?? [];
$collector_summary = $collector_summary ?? ['rows' => [], 'grand' => []];
$type_summary      = $type_summary ?? ['rows' => [], 'grand' => []];
$transactions      = $transactions ?? [];
$collectors_list   = $collectors_list ?? [];
$projects_list     = $projects_list ?? [];
$pagination    = $pagination ?? ['current_page' => 1, 'total_pages' => 1, 'total_records' => 0, 'limit' => 50, 'is_all' => false];
$curLimit      = $pagination['limit_param'] ?? ($pagination['limit'] ?? 50);
$isAllRows     = !empty($pagination['is_all']) || $curLimit === 'all' || (int)$curLimit >= 10000;

$curPeriodType = $filters['period_type'] ?? 'monthly';
$curYear       = $filters['year'] ?? (int)date('Y');
$curMonth      = $filters['month'] ?? date('m');
$curStartDate  = $filters['start_date'] ?? '';
$curEndDate    = $filters['end_date'] ?? '';
$curCollector  = $filters['collector_id'] ?? '';
$curTeamScope  = $filters['team_scope'] ?? 'ced_only';
$curProject    = $filters['project_id'] ?? '';
$curMethod     = $filters['payment_method'] ?? '';
$curType       = $filters['payment_type'] ?? '';
$curVer        = $filters['verification_status'] ?? '';
$curSearch     = $filters['search'] ?? '';

$curViewMode   = $view_mode ?? 'collectors';
if (!in_array($curViewMode, ['collectors', 'transactions', 'type_summary', 'all'], true)) {
    $curViewMode = 'collectors';
}

// Build query params for print and export links (always preserve active view_mode and limit)
$queryParams = $_GET;
$queryParams['view_mode'] = $curViewMode;
if (isset($_GET['limit'])) {
    $queryParams['limit'] = $_GET['limit'];
}
$printUrl     = $base_url . '/ced-collection-statement-print?' . http_build_query($queryParams);
$exportUrl    = $base_url . '/ced-collection-statement-export?' . http_build_query($queryParams);

$printColUrl  = $base_url . '/ced-collection-statement-print?' . http_build_query(array_merge($queryParams, ['print_mode' => 'collectors']));
$printTrxUrl  = $base_url . '/ced-collection-statement-print?' . http_build_query(array_merge($queryParams, ['print_mode' => 'transactions']));
$printTypeUrl = $base_url . '/ced-collection-statement-print?' . http_build_query(array_merge($queryParams, ['print_mode' => 'type_summary']));

$exportColUrl = $base_url . '/ced-collection-statement-export?' . http_build_query(array_merge($queryParams, ['export_mode' => 'collectors']));
$exportTrxUrl = $base_url . '/ced-collection-statement-export?' . http_build_query(array_merge($queryParams, ['export_mode' => 'transactions']));
?>

<link rel="stylesheet" href="<?= $base_url ?>/public/assets/css/collection-statement.css?v=2.1">

<style>
/* =========================================================================
   Collection Statement Custom Table & Dark Mode Enhancements
   ========================================================================= */
.cs-table-card {
    background-color: #ffffff;
    transition: background-color 0.2s ease, border-color 0.2s ease;
}
.cs-card-header,
.cs-card-footer {
    background-color: #ffffff;
    border-color: #e2e8f0;
}

/* Light Mode Column Highlighting */
th.col-land-share { background-color: #ecfeff !important; }
td.col-land-share { background-color: #f0fdfa; }

th.col-dev-charge { background-color: #fffbeb !important; }
td.col-dev-charge { background-color: #fffdf5; }

th.col-emi { background-color: #f0fdf4 !important; }
td.col-emi { background-color: #f7fee7; }

th.col-settlement { background-color: #f0fdf4 !important; }
td.col-settlement { background-color: #f0fdf4; }

th.col-booking { background-color: #faf5ff !important; }
td.col-booking { background-color: #faf5ff; }

th.col-penalty { background-color: #fff1f2 !important; }
td.col-penalty { background-color: #fff5f5; }

th.col-total { background-color: #f8fafc !important; }
td.col-total { background-color: #f8fafc; }

.cs-tfoot-row {
    background-color: #f8fafc;
    border-top: 2px solid #cbd5e1;
    color: #1e293b;
}
.cs-grand-label {
    color: #1e293b;
}
.cs-total-badge {
    background-color: rgba(99, 102, 241, 0.12) !important;
}

/* Additional KPI icon accents for Land Share, Penalty, Shop Service & Others */
.ced-stat-icon.c-land    { background: rgba(6, 182, 212, 0.12);   color: #0891b2; }
.ced-stat-icon.c-penalty { background: rgba(220, 38, 38, 0.12);   color: #dc2626; }
.ced-stat-icon.c-shop    { background: rgba(234, 88, 12, 0.12);   color: #ea580c; }
.ced-stat-icon.c-other   { background: rgba(100, 116, 139, 0.12); color: #475569; }

/* =========================================================
   DARK MODE OVERRIDES (Compatible with bd-theme-dark & BS dark)
   ========================================================= */
:root[bd-theme="bd-theme-dark"] .cs-table-card,
[bd-theme="bd-theme-dark"] .cs-table-card,
[data-bs-theme="dark"] .cs-table-card,
[data-theme="dark"] .cs-table-card,
body.dark-mode .cs-table-card,
body.dark-only .cs-table-card,
body.dark .cs-table-card,
html.dark .cs-table-card {
    background-color: #16202e !important;
    border-color: #243042 !important;
}

:root[bd-theme="bd-theme-dark"] .cs-card-header,
[bd-theme="bd-theme-dark"] .cs-card-header,
[data-bs-theme="dark"] .cs-card-header,
[data-theme="dark"] .cs-card-header,
body.dark-mode .cs-card-header,
body.dark .cs-card-header,
html.dark .cs-card-header,
:root[bd-theme="bd-theme-dark"] .cs-card-footer,
[bd-theme="bd-theme-dark"] .cs-card-footer,
[data-bs-theme="dark"] .cs-card-footer,
[data-theme="dark"] .cs-card-footer,
body.dark-mode .cs-card-footer,
body.dark .cs-card-footer,
html.dark .cs-card-footer {
    background-color: #1a2436 !important;
    border-color: #243042 !important;
    color: #f1f5f9 !important;
}

/* Dark Mode Table Base */
:root[bd-theme="bd-theme-dark"] .table-ced,
[bd-theme="bd-theme-dark"] .table-ced,
[data-bs-theme="dark"] .table-ced,
[data-theme="dark"] .table-ced,
body.dark-mode .table-ced,
body.dark .table-ced,
html.dark .table-ced {
    --bs-table-bg: transparent;
    --bs-table-color: #cbd5e1;
    --bs-table-border-color: #243042;
    background-color: transparent !important;
    border-color: #243042 !important;
    color: #cbd5e1 !important;
}

/* Headers in Dark Mode */
:root[bd-theme="bd-theme-dark"] .table-ced thead th,
[bd-theme="bd-theme-dark"] .table-ced thead th,
[data-bs-theme="dark"] .table-ced thead th,
[data-theme="dark"] .table-ced thead th,
body.dark-mode .table-ced thead th,
body.dark .table-ced thead th,
html.dark .table-ced thead th {
    background-color: #121927 !important;
    color: #cbd5e1 !important;
    border-bottom: 2px solid #243042 !important;
    border-top: none !important;
}

/* Rows and Cells in Dark Mode */
:root[bd-theme="bd-theme-dark"] .table-ced tbody tr,
[bd-theme="bd-theme-dark"] .table-ced tbody tr,
[data-bs-theme="dark"] .table-ced tbody tr,
[data-theme="dark"] .table-ced tbody tr,
body.dark-mode .table-ced tbody tr,
body.dark .table-ced tbody tr,
html.dark .table-ced tbody tr {
    background-color: transparent !important;
    color: #cbd5e1 !important;
}

:root[bd-theme="bd-theme-dark"] .table-ced tbody td,
[bd-theme="bd-theme-dark"] .table-ced tbody td,
[data-bs-theme="dark"] .table-ced tbody td,
[data-theme="dark"] .table-ced tbody td,
body.dark-mode .table-ced tbody td,
body.dark .table-ced tbody td,
html.dark .table-ced tbody td {
    background-color: transparent;
    border-color: #243042 !important;
    color: #cbd5e1;
}

/* Row Hover */
:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover,
body.dark-mode .table-ced.table-hover tbody tr:hover,
body.dark .table-ced.table-hover tbody tr:hover,
html.dark .table-ced.table-hover tbody tr:hover {
    background-color: rgba(255, 255, 255, 0.04) !important;
}

:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover > td,
body.dark-mode .table-ced.table-hover tbody tr:hover > td,
body.dark .table-ced.table-hover tbody tr:hover > td,
html.dark .table-ced.table-hover tbody tr:hover > td {
    background-color: rgba(255, 255, 255, 0.04) !important;
}

/* Columns Dark Mode Colors */
/* Land Share */
:root[bd-theme="bd-theme-dark"] th.col-land-share,
[bd-theme="bd-theme-dark"] th.col-land-share,
[data-bs-theme="dark"] th.col-land-share,
[data-theme="dark"] th.col-land-share,
body.dark-mode th.col-land-share,
body.dark th.col-land-share,
html.dark th.col-land-share {
    background-color: rgba(6, 182, 212, 0.14) !important;
    color: #67e8f9 !important;
    border-bottom: 2px solid rgba(6, 182, 212, 0.35) !important;
}
:root[bd-theme="bd-theme-dark"] td.col-land-share,
[bd-theme="bd-theme-dark"] td.col-land-share,
[data-bs-theme="dark"] td.col-land-share,
[data-theme="dark"] td.col-land-share,
body.dark-mode td.col-land-share,
body.dark td.col-land-share,
html.dark td.col-land-share {
    background-color: rgba(6, 182, 212, 0.06) !important;
    color: #22d3ee !important;
}
:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-land-share,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-land-share,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover > td.col-land-share,
body.dark-mode .table-ced.table-hover tbody tr:hover > td.col-land-share,
body.dark .table-ced.table-hover tbody tr:hover > td.col-land-share,
html.dark .table-ced.table-hover tbody tr:hover > td.col-land-share {
    background-color: rgba(6, 182, 212, 0.13) !important;
}

/* Dev Charge */
:root[bd-theme="bd-theme-dark"] th.col-dev-charge,
[bd-theme="bd-theme-dark"] th.col-dev-charge,
[data-bs-theme="dark"] th.col-dev-charge,
[data-theme="dark"] th.col-dev-charge,
body.dark-mode th.col-dev-charge,
body.dark th.col-dev-charge,
html.dark th.col-dev-charge {
    background-color: rgba(245, 158, 11, 0.14) !important;
    color: #fcd34d !important;
    border-bottom: 2px solid rgba(245, 158, 11, 0.35) !important;
}
:root[bd-theme="bd-theme-dark"] td.col-dev-charge,
[bd-theme="bd-theme-dark"] td.col-dev-charge,
[data-bs-theme="dark"] td.col-dev-charge,
[data-theme="dark"] td.col-dev-charge,
body.dark-mode td.col-dev-charge,
body.dark td.col-dev-charge,
html.dark td.col-dev-charge {
    background-color: rgba(245, 158, 11, 0.06) !important;
    color: #fbbf24 !important;
}
:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-dev-charge,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-dev-charge,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover > td.col-dev-charge,
body.dark-mode .table-ced.table-hover tbody tr:hover > td.col-dev-charge,
body.dark .table-ced.table-hover tbody tr:hover > td.col-dev-charge,
html.dark .table-ced.table-hover tbody tr:hover > td.col-dev-charge {
    background-color: rgba(245, 158, 11, 0.13) !important;
}

/* Regular EMI */
:root[bd-theme="bd-theme-dark"] th.col-emi,
[bd-theme="bd-theme-dark"] th.col-emi,
[data-bs-theme="dark"] th.col-emi,
[data-theme="dark"] th.col-emi,
body.dark-mode th.col-emi,
body.dark th.col-emi,
html.dark th.col-emi {
    background-color: rgba(34, 197, 94, 0.14) !important;
    color: #86efac !important;
    border-bottom: 2px solid rgba(34, 197, 94, 0.35) !important;
}
:root[bd-theme="bd-theme-dark"] td.col-emi,
[bd-theme="bd-theme-dark"] td.col-emi,
[data-bs-theme="dark"] td.col-emi,
[data-theme="dark"] td.col-emi,
body.dark-mode td.col-emi,
body.dark td.col-emi,
html.dark td.col-emi {
    background-color: rgba(34, 197, 94, 0.06) !important;
    color: #4ade80 !important;
}
:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-emi,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-emi,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover > td.col-emi,
body.dark-mode .table-ced.table-hover tbody tr:hover > td.col-emi,
body.dark .table-ced.table-hover tbody tr:hover > td.col-emi,
html.dark .table-ced.table-hover tbody tr:hover > td.col-emi {
    background-color: rgba(34, 197, 94, 0.13) !important;
}

/* Due Settled */
:root[bd-theme="bd-theme-dark"] th.col-settlement,
[bd-theme="bd-theme-dark"] th.col-settlement,
[data-bs-theme="dark"] th.col-settlement,
[data-theme="dark"] th.col-settlement,
body.dark-mode th.col-settlement,
body.dark th.col-settlement,
html.dark th.col-settlement {
    background-color: rgba(14, 165, 233, 0.14) !important;
    color: #7dd3fc !important;
    border-bottom: 2px solid rgba(14, 165, 233, 0.35) !important;
}
:root[bd-theme="bd-theme-dark"] td.col-settlement,
[bd-theme="bd-theme-dark"] td.col-settlement,
[data-bs-theme="dark"] td.col-settlement,
[data-theme="dark"] td.col-settlement,
body.dark-mode td.col-settlement,
body.dark td.col-settlement,
html.dark td.col-settlement {
    background-color: rgba(14, 165, 233, 0.06) !important;
    color: #38bdf8 !important;
}
:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-settlement,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-settlement,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover > td.col-settlement,
body.dark-mode .table-ced.table-hover tbody tr:hover > td.col-settlement,
body.dark .table-ced.table-hover tbody tr:hover > td.col-settlement,
html.dark .table-ced.table-hover tbody tr:hover > td.col-settlement {
    background-color: rgba(14, 165, 233, 0.13) !important;
}

/* Booking / Registration */
:root[bd-theme="bd-theme-dark"] th.col-booking,
[bd-theme="bd-theme-dark"] th.col-booking,
[data-bs-theme="dark"] th.col-booking,
[data-theme="dark"] th.col-booking,
body.dark-mode th.col-booking,
body.dark th.col-booking,
html.dark th.col-booking {
    background-color: rgba(147, 51, 234, 0.14) !important;
    color: #c084fc !important;
    border-bottom: 2px solid rgba(147, 51, 234, 0.35) !important;
}
:root[bd-theme="bd-theme-dark"] td.col-booking,
[bd-theme="bd-theme-dark"] td.col-booking,
[data-bs-theme="dark"] td.col-booking,
[data-theme="dark"] td.col-booking,
body.dark-mode td.col-booking,
body.dark td.col-booking,
html.dark td.col-booking {
    background-color: rgba(147, 51, 234, 0.06) !important;
    color: #c084fc !important;
}
:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-booking,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-booking,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover > td.col-booking,
body.dark-mode .table-ced.table-hover tbody tr:hover > td.col-booking,
body.dark .table-ced.table-hover tbody tr:hover > td.col-booking,
html.dark .table-ced.table-hover tbody tr:hover > td.col-booking {
    background-color: rgba(147, 51, 234, 0.13) !important;
}

/* Penalty */
:root[bd-theme="bd-theme-dark"] th.col-penalty,
[bd-theme="bd-theme-dark"] th.col-penalty,
[data-bs-theme="dark"] th.col-penalty,
[data-theme="dark"] th.col-penalty,
body.dark-mode th.col-penalty,
body.dark th.col-penalty,
html.dark th.col-penalty {
    background-color: rgba(244, 63, 94, 0.14) !important;
    color: #fda4af !important;
    border-bottom: 2px solid rgba(244, 63, 94, 0.35) !important;
}
:root[bd-theme="bd-theme-dark"] td.col-penalty,
[bd-theme="bd-theme-dark"] td.col-penalty,
[data-bs-theme="dark"] td.col-penalty,
[data-theme="dark"] td.col-penalty,
body.dark-mode td.col-penalty,
body.dark td.col-penalty,
html.dark td.col-penalty {
    background-color: rgba(244, 63, 94, 0.06) !important;
    color: #fb7185 !important;
}
:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-penalty,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-penalty,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover > td.col-penalty,
body.dark-mode .table-ced.table-hover tbody tr:hover > td.col-penalty,
body.dark .table-ced.table-hover tbody tr:hover > td.col-penalty,
html.dark .table-ced.table-hover tbody tr:hover > td.col-penalty {
    background-color: rgba(244, 63, 94, 0.13) !important;
}

/* Total Amount */
:root[bd-theme="bd-theme-dark"] th.col-total,
[bd-theme="bd-theme-dark"] th.col-total,
[data-bs-theme="dark"] th.col-total,
[data-theme="dark"] th.col-total,
body.dark-mode th.col-total,
body.dark th.col-total,
html.dark th.col-total {
    background-color: rgba(99, 102, 241, 0.18) !important;
    color: #a5b4fc !important;
    border-bottom: 2px solid rgba(99, 102, 241, 0.4) !important;
}
:root[bd-theme="bd-theme-dark"] td.col-total,
[bd-theme="bd-theme-dark"] td.col-total,
[data-bs-theme="dark"] td.col-total,
[data-theme="dark"] td.col-total,
body.dark-mode td.col-total,
body.dark td.col-total,
html.dark td.col-total {
    background-color: rgba(99, 102, 241, 0.10) !important;
    color: #ffffff !important;
}
:root[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-total,
[bd-theme="bd-theme-dark"] .table-ced.table-hover tbody tr:hover > td.col-total,
[data-bs-theme="dark"] .table-ced.table-hover tbody tr:hover > td.col-total,
body.dark-mode .table-ced.table-hover tbody tr:hover > td.col-total,
body.dark .table-ced.table-hover tbody tr:hover > td.col-total,
html.dark .table-ced.table-hover tbody tr:hover > td.col-total {
    background-color: rgba(99, 102, 241, 0.20) !important;
}

/* Footers in Dark Mode */
:root[bd-theme="bd-theme-dark"] .cs-tfoot-row,
[bd-theme="bd-theme-dark"] .cs-tfoot-row,
[data-bs-theme="dark"] .cs-tfoot-row,
[data-theme="dark"] .cs-tfoot-row,
body.dark-mode .cs-tfoot-row,
body.dark .cs-tfoot-row,
html.dark .cs-tfoot-row {
    background-color: #121927 !important;
    border-top: 2px solid #334155 !important;
    color: #f1f5f9 !important;
}
:root[bd-theme="bd-theme-dark"] .cs-grand-label,
[bd-theme="bd-theme-dark"] .cs-grand-label,
[data-bs-theme="dark"] .cs-grand-label,
[data-theme="dark"] .cs-grand-label,
body.dark-mode .cs-grand-label,
body.dark .cs-grand-label,
html.dark .cs-grand-label {
    color: #f1f5f9 !important;
}
:root[bd-theme="bd-theme-dark"] .cs-total-badge,
[bd-theme="bd-theme-dark"] .cs-total-badge,
[data-bs-theme="dark"] .cs-total-badge,
[data-theme="dark"] .cs-total-badge,
body.dark-mode .cs-total-badge,
body.dark .cs-total-badge,
html.dark .cs-total-badge {
    background-color: rgba(99, 102, 241, 0.25) !important;
    color: #a5b4fc !important;
}

/* Dark Mode Typography & Badges in Tables */
:root[bd-theme="bd-theme-dark"] .table-ced .text-dark,
[bd-theme="bd-theme-dark"] .table-ced .text-dark,
[data-bs-theme="dark"] .table-ced .text-dark,
[data-theme="dark"] .table-ced .text-dark,
body.dark-mode .table-ced .text-dark,
body.dark .table-ced .text-dark,
html.dark .table-ced .text-dark,
:root[bd-theme="bd-theme-dark"] .cs-card-header .text-dark,
[bd-theme="bd-theme-dark"] .cs-card-header .text-dark,
[data-bs-theme="dark"] .cs-card-header .text-dark,
[data-theme="dark"] .cs-card-header .text-dark,
body.dark-mode .cs-card-header .text-dark,
body.dark .cs-card-header .text-dark,
html.dark .cs-card-header .text-dark {
    color: #f1f5f9 !important;
}

:root[bd-theme="bd-theme-dark"] .table-ced .badge.bg-light,
[bd-theme="bd-theme-dark"] .table-ced .badge.bg-light,
[data-bs-theme="dark"] .table-ced .badge.bg-light,
[data-theme="dark"] .table-ced .badge.bg-light,
body.dark-mode .table-ced .badge.bg-light,
body.dark .table-ced .badge.bg-light,
html.dark .table-ced .badge.bg-light {
    background-color: #243042 !important;
    color: #cbd5e1 !important;
    border-color: #334155 !important;
}

:root[bd-theme="bd-theme-dark"] .cs-table-search-box .input-group-text,
[bd-theme="bd-theme-dark"] .cs-table-search-box .input-group-text,
[data-bs-theme="dark"] .cs-table-search-box .input-group-text,
body.dark-mode .cs-table-search-box .input-group-text,
body.dark .cs-table-search-box .input-group-text,
html.dark .cs-table-search-box .input-group-text {
    background-color: #121927 !important;
    border-color: #243042 !important;
    color: #94a3b8 !important;
}

:root[bd-theme="bd-theme-dark"] .cs-table-search-box .form-control,
[bd-theme="bd-theme-dark"] .cs-table-search-box .form-control,
[data-bs-theme="dark"] .cs-table-search-box .form-control,
body.dark-mode .cs-table-search-box .form-control,
body.dark .cs-table-search-box .form-control,
html.dark .cs-table-search-box .form-control {
    background-color: #0d131f !important;
    border-color: #243042 !important;
    color: #f1f5f9 !important;
}

/* Rows Per Page Box */
.cs-rows-box {
    background-color: #f8fafc;
    border-color: #cbd5e1;
}

:root[bd-theme="bd-theme-dark"] .cs-rows-box,
[bd-theme="bd-theme-dark"] .cs-rows-box,
[data-bs-theme="dark"] .cs-rows-box,
[data-theme="dark"] .cs-rows-box,
body.dark-mode .cs-rows-box,
body.dark .cs-rows-box,
html.dark .cs-rows-box {
    background-color: #121927 !important;
    border-color: #243042 !important;
    color: #cbd5e1 !important;
}

:root[bd-theme="bd-theme-dark"] .cs-rows-box select,
[bd-theme="bd-theme-dark"] .cs-rows-box select,
[data-bs-theme="dark"] .cs-rows-box select,
body.dark-mode .cs-rows-box select,
body.dark .cs-rows-box select,
html.dark .cs-rows-box select {
    color: #f1f5f9 !important;
    background-color: #121927 !important;
}
/* Matrix Sub-tabs Styling */
.cs-matrix-tabs .nav-link {
    color: #64748b;
    border: none;
    border-bottom: 2.5px solid transparent;
    padding: 0.55rem 1rem;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.2s ease;
    border-radius: 0;
    background: transparent;
}
.cs-matrix-tabs .nav-link:hover {
    color: #0f172a;
    border-bottom-color: #cbd5e1;
}
.cs-matrix-tabs .nav-link.active {
    color: #2563eb !important;
    border-bottom: 2.5px solid #2563eb !important;
    background: transparent !important;
}

:root[bd-theme="bd-theme-dark"] .cs-matrix-tabs .nav-link,
[data-bs-theme="dark"] .cs-matrix-tabs .nav-link,
body.dark-mode .cs-matrix-tabs .nav-link,
html.dark .cs-matrix-tabs .nav-link {
    color: #94a3b8;
}
:root[bd-theme="bd-theme-dark"] .cs-matrix-tabs .nav-link:hover,
[data-bs-theme="dark"] .cs-matrix-tabs .nav-link:hover,
body.dark-mode .cs-matrix-tabs .nav-link:hover,
html.dark .cs-matrix-tabs .nav-link:hover {
    color: #f1f5f9;
    border-bottom-color: #475569;
}
:root[bd-theme="bd-theme-dark"] .cs-matrix-tabs .nav-link.active,
[data-bs-theme="dark"] .cs-matrix-tabs .nav-link.active,
body.dark-mode .cs-matrix-tabs .nav-link.active,
html.dark .cs-matrix-tabs .nav-link.active {
    color: #60a5fa !important;
    border-bottom-color: #60a5fa !important;
}

/* Sticky Table Header for Executive Collection Matrix */
#section-collectors .table-responsive {
    max-height: 70vh;
    overflow-y: auto;
}
#section-collectors .table-ced {
    border-collapse: separate;
    border-spacing: 0;
}
#section-collectors .table-ced thead th {
    position: sticky;
    top: 0;
    z-index: 5;
    background-color: #f8fafc;
    box-shadow: inset 0 -2px 0 #cbd5e1;
}
:root[bd-theme="bd-theme-dark"] #section-collectors .table-ced thead th,
[bd-theme="bd-theme-dark"] #section-collectors .table-ced thead th,
[data-bs-theme="dark"] #section-collectors .table-ced thead th,
[data-theme="dark"] #section-collectors .table-ced thead th,
body.dark-mode #section-collectors .table-ced thead th,
body.dark #section-collectors .table-ced thead th,
html.dark #section-collectors .table-ced thead th {
    background-color: #121927 !important;
    box-shadow: inset 0 -2px 0 #243042;
}
:root[bd-theme="bd-theme-dark"] #section-collectors thead th.col-land-share,
[bd-theme="bd-theme-dark"] #section-collectors thead th.col-land-share,
[data-bs-theme="dark"] #section-collectors thead th.col-land-share,
[data-theme="dark"] #section-collectors thead th.col-land-share,
body.dark-mode #section-collectors thead th.col-land-share,
body.dark #section-collectors thead th.col-land-share,
html.dark #section-collectors thead th.col-land-share {
    background-image: linear-gradient(rgba(6, 182, 212, 0.14), rgba(6, 182, 212, 0.14));
}
:root[bd-theme="bd-theme-dark"] #section-collectors thead th.col-dev-charge,
[bd-theme="bd-theme-dark"] #section-collectors thead th.col-dev-charge,
[data-bs-theme="dark"] #section-collectors thead th.col-dev-charge,
[data-theme="dark"] #section-collectors thead th.col-dev-charge,
body.dark-mode #section-collectors thead th.col-dev-charge,
body.dark #section-collectors thead th.col-dev-charge,
html.dark #section-collectors thead th.col-dev-charge {
    background-image: linear-gradient(rgba(245, 158, 11, 0.14), rgba(245, 158, 11, 0.14));
}
:root[bd-theme="bd-theme-dark"] #section-collectors thead th.col-emi,
[bd-theme="bd-theme-dark"] #section-collectors thead th.col-emi,
[data-bs-theme="dark"] #section-collectors thead th.col-emi,
[data-theme="dark"] #section-collectors thead th.col-emi,
body.dark-mode #section-collectors thead th.col-emi,
body.dark #section-collectors thead th.col-emi,
html.dark #section-collectors thead th.col-emi {
    background-image: linear-gradient(rgba(34, 197, 94, 0.14), rgba(34, 197, 94, 0.14));
}
:root[bd-theme="bd-theme-dark"] #section-collectors thead th.col-settlement,
[bd-theme="bd-theme-dark"] #section-collectors thead th.col-settlement,
[data-bs-theme="dark"] #section-collectors thead th.col-settlement,
[data-theme="dark"] #section-collectors thead th.col-settlement,
body.dark-mode #section-collectors thead th.col-settlement,
body.dark #section-collectors thead th.col-settlement,
html.dark #section-collectors thead th.col-settlement {
    background-image: linear-gradient(rgba(14, 165, 233, 0.14), rgba(14, 165, 233, 0.14));
}
:root[bd-theme="bd-theme-dark"] #section-collectors thead th.col-booking,
[bd-theme="bd-theme-dark"] #section-collectors thead th.col-booking,
[data-bs-theme="dark"] #section-collectors thead th.col-booking,
[data-theme="dark"] #section-collectors thead th.col-booking,
body.dark-mode #section-collectors thead th.col-booking,
body.dark #section-collectors thead th.col-booking,
html.dark #section-collectors thead th.col-booking {
    background-image: linear-gradient(rgba(147, 51, 234, 0.14), rgba(147, 51, 234, 0.14));
}
:root[bd-theme="bd-theme-dark"] #section-collectors thead th.col-penalty,
[bd-theme="bd-theme-dark"] #section-collectors thead th.col-penalty,
[data-bs-theme="dark"] #section-collectors thead th.col-penalty,
[data-theme="dark"] #section-collectors thead th.col-penalty,
body.dark-mode #section-collectors thead th.col-penalty,
body.dark #section-collectors thead th.col-penalty,
html.dark #section-collectors thead th.col-penalty {
    background-image: linear-gradient(rgba(244, 63, 94, 0.14), rgba(244, 63, 94, 0.14));
}
:root[bd-theme="bd-theme-dark"] #section-collectors thead th.col-total,
[bd-theme="bd-theme-dark"] #section-collectors thead th.col-total,
[data-bs-theme="dark"] #section-collectors thead th.col-total,
[data-theme="dark"] #section-collectors thead th.col-total,
body.dark-mode #section-collectors thead th.col-total,
body.dark #section-collectors thead th.col-total,
html.dark #section-collectors thead th.col-total {
    background-image: linear-gradient(rgba(99, 102, 241, 0.18), rgba(99, 102, 241, 0.18));
}

/* KPI Card Formula Info Icon & Breakdown Popover */
.cs-info-btn {
    width: auto !important;
    min-width: 0 !important;
    height: auto !important;
    padding: 0 2px !important;
    margin: 0 !important;
    border: 0 !important;
    background: transparent !important;
    color: #94a3b8;
    font-size: 11px;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: color 0.15s ease, transform 0.15s ease;
}
.cs-info-btn:hover,
.cs-info-btn:focus-visible,
.cs-info-btn.is-open {
    color: #2563eb;
    outline: none;
    transform: scale(1.1);
}
.cs-breakdown-popover {
    --bs-popover-max-width: 310px;
    width: 295px;
    font-size: 11.5px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
    z-index: 1080;
}
.cs-breakdown-popover .popover-header {
    font-size: 11.5px;
    font-weight: 700;
    padding: 7px 10px;
    background-color: #f8fafc;
    color: #0f172a;
    border-bottom: 1px solid #e2e8f0;
    border-top-left-radius: 9px;
    border-top-right-radius: 9px;
}
.cs-breakdown-popover .popover-body {
    padding: 8px 10px;
    color: #334155;
}
.cs-pop-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 10px;
    padding: 2px 0;
    line-height: 1.35;
}
.cs-pop-row.cs-pop-zero {
    opacity: 0.52;
}
.cs-pop-lbl {
    font-weight: 500;
}
.cs-pop-val {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-weight: 600;
    white-space: nowrap;
    color: #0f172a;
}
.cs-pop-cnt {
    font-size: 10px;
    color: #64748b;
    font-weight: 500;
}
.cs-pop-total {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 10px;
    margin-top: 6px;
    padding-top: 6px;
    border-top: 1.5px dashed #cbd5e1;
    font-weight: 700;
    color: #0f172a;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.cs-pop-note {
    margin-top: 6px;
    padding-top: 5px;
    border-top: 1px solid #f1f5f9;
    font-size: 10px;
    color: #64748b;
    line-height: 1.35;
}

/* Dark Mode for Info Button & Popover */
:root[bd-theme="bd-theme-dark"] .cs-info-btn,
[bd-theme="bd-theme-dark"] .cs-info-btn,
[data-bs-theme="dark"] .cs-info-btn,
[data-theme="dark"] .cs-info-btn,
body.dark-mode .cs-info-btn,
body.dark .cs-info-btn,
html.dark .cs-info-btn {
    color: #64748b;
}
:root[bd-theme="bd-theme-dark"] .cs-info-btn:hover,
[bd-theme="bd-theme-dark"] .cs-info-btn:hover,
[data-bs-theme="dark"] .cs-info-btn:hover,
[data-theme="dark"] .cs-info-btn:hover,
body.dark-mode .cs-info-btn:hover,
body.dark .cs-info-btn:hover,
html.dark .cs-info-btn:hover,
:root[bd-theme="bd-theme-dark"] .cs-info-btn.is-open,
[bd-theme="bd-theme-dark"] .cs-info-btn.is-open,
[data-bs-theme="dark"] .cs-info-btn.is-open,
[data-theme="dark"] .cs-info-btn.is-open,
body.dark-mode .cs-info-btn.is-open,
body.dark .cs-info-btn.is-open,
html.dark .cs-info-btn.is-open {
    color: #60a5fa;
}
:root[bd-theme="bd-theme-dark"] .cs-breakdown-popover,
[bd-theme="bd-theme-dark"] .cs-breakdown-popover,
[data-bs-theme="dark"] .cs-breakdown-popover,
[data-theme="dark"] .cs-breakdown-popover,
body.dark-mode .cs-breakdown-popover,
body.dark .cs-breakdown-popover,
html.dark .cs-breakdown-popover {
    --bs-popover-bg: #16202e;
    --bs-popover-border-color: #334155;
    background-color: #16202e;
    border-color: #334155;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45);
}
:root[bd-theme="bd-theme-dark"] .cs-breakdown-popover .popover-header,
[bd-theme="bd-theme-dark"] .cs-breakdown-popover .popover-header,
[data-bs-theme="dark"] .cs-breakdown-popover .popover-header,
[data-theme="dark"] .cs-breakdown-popover .popover-header,
body.dark-mode .cs-breakdown-popover .popover-header,
body.dark .cs-breakdown-popover .popover-header,
html.dark .cs-breakdown-popover .popover-header {
    background-color: #121927;
    color: #f1f5f9;
    border-bottom-color: #243042;
}
:root[bd-theme="bd-theme-dark"] .cs-breakdown-popover .popover-body,
[bd-theme="bd-theme-dark"] .cs-breakdown-popover .popover-body,
[data-bs-theme="dark"] .cs-breakdown-popover .popover-body,
[data-theme="dark"] .cs-breakdown-popover .popover-body,
body.dark-mode .cs-breakdown-popover .popover-body,
body.dark .cs-breakdown-popover .popover-body,
html.dark .cs-breakdown-popover .popover-body {
    color: #cbd5e1;
}
:root[bd-theme="bd-theme-dark"] .cs-breakdown-popover .cs-pop-val,
[bd-theme="bd-theme-dark"] .cs-breakdown-popover .cs-pop-val,
[data-bs-theme="dark"] .cs-breakdown-popover .cs-pop-val,
[data-theme="dark"] .cs-breakdown-popover .cs-pop-val,
body.dark-mode .cs-breakdown-popover .cs-pop-val,
body.dark .cs-breakdown-popover .cs-pop-val,
html.dark .cs-breakdown-popover .cs-pop-val,
:root[bd-theme="bd-theme-dark"] .cs-breakdown-popover .cs-pop-total,
[bd-theme="bd-theme-dark"] .cs-breakdown-popover .cs-pop-total,
[data-bs-theme="dark"] .cs-breakdown-popover .cs-pop-total,
[data-theme="dark"] .cs-breakdown-popover .cs-pop-total,
body.dark-mode .cs-breakdown-popover .cs-pop-total,
body.dark .cs-breakdown-popover .cs-pop-total,
html.dark .cs-breakdown-popover .cs-pop-total {
    color: #f8fafc;
    border-top-color: #334155;
}
:root[bd-theme="bd-theme-dark"] .cs-breakdown-popover .cs-pop-cnt,
[bd-theme="bd-theme-dark"] .cs-breakdown-popover .cs-pop-cnt,
[data-bs-theme="dark"] .cs-breakdown-popover .cs-pop-cnt,
[data-theme="dark"] .cs-breakdown-popover .cs-pop-cnt,
body.dark-mode .cs-breakdown-popover .cs-pop-cnt,
body.dark .cs-breakdown-popover .cs-pop-cnt,
html.dark .cs-breakdown-popover .cs-pop-cnt,
:root[bd-theme="bd-theme-dark"] .cs-breakdown-popover .cs-pop-note,
[bd-theme="bd-theme-dark"] .cs-breakdown-popover .cs-pop-note,
[data-bs-theme="dark"] .cs-breakdown-popover .cs-pop-note,
[data-theme="dark"] .cs-breakdown-popover .cs-pop-note,
body.dark-mode .cs-breakdown-popover .cs-pop-note,
body.dark .cs-breakdown-popover .cs-pop-note,
html.dark .cs-breakdown-popover .cs-pop-note {
    color: #94a3b8;
    border-top-color: #243042;
}
</style>

<div class="row">
    <!-- Header Section -->
    <div class="col-12 mb-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary text-white p-2 rounded-2">
                                <i class="fa-solid fa-hand-holding-dollar fs-16"></i>
                            </span>
                            <div>
                                <h4 class="mb-0 fw-bold text-dark">Client Experience Collection Statement</h4>
                                <small class="text-muted">
                                    Track Executive-wise Development Charges, Monthly EMIs, Settlements &amp; Inflow Register &bull; <strong class="text-primary"><?= htmlspecialchars($date_info['label'] ?? '') ?></strong>
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="cs-header-btns ms-md-auto">
                        <!-- Print Dropdown -->
                        <div class="dropdown cs-dropdown-wrapper">
                            <button class="btn btn-sm btn-outline-primary dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-print"></i> <span>Print Reports</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-2" style="min-width: 250px;">
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= $printColUrl ?>" target="_blank">
                                        <i class="fa-solid fa-users-gear text-primary"></i>
                                        <div>
                                            <div class="fw-bold fs-12 text-dark">Executive Collection Matrix</div>
                                            <small class="text-muted extra-small">Print Executive-wise summary sheet</small>
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= $printTrxUrl ?>" target="_blank">
                                        <i class="fa-solid fa-table-list text-success"></i>
                                        <div>
                                            <div class="fw-bold fs-12 text-dark">Detailed Inflow Register</div>
                                            <small class="text-muted extra-small">Print filtered transactions</small>
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= $printTypeUrl ?>" target="_blank">
                                        <i class="fa-solid fa-chart-pie text-info"></i>
                                        <div>
                                            <div class="fw-bold fs-12 text-dark">Payment Head Breakdown</div>
                                            <small class="text-muted extra-small">Print payment purpose summary</small>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Export Dropdown -->
                        <div class="dropdown cs-dropdown-wrapper">
                            <button class="btn btn-sm btn-outline-success dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-file-csv"></i> <span>Export CSV</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-2" style="min-width: 250px;">
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= $exportColUrl ?>">
                                        <i class="fa-solid fa-users text-success"></i>
                                        <div>
                                            <div class="fw-bold fs-12 text-dark">Export Executive Summary</div>
                                            <small class="text-muted extra-small">Collector-wise Dev Charge &amp; EMI Matrix</small>
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= $exportTrxUrl ?>">
                                        <i class="fa-solid fa-list-check text-primary"></i>
                                        <div>
                                            <div class="fw-bold fs-12 text-dark">Export Detailed Transactions</div>
                                            <small class="text-muted extra-small">All filtered individual entries</small>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Quick Navigation to CED Dashboard -->
                        <a href="<?= $base_url ?>/ced-dashboard" class="btn btn-sm btn-outline-secondary shadow-sm">
                            <i class="fa-solid fa-gauge-high"></i> <span>CED Dashboard</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="col-12 mb-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-3">
                <form method="GET" action="<?= $base_url ?>/ced-collection-statement" id="cedFilterForm">
                    <input type="hidden" name="view_mode" id="viewModeInput" value="<?= htmlspecialchars($curViewMode) ?>">

                    <div class="row g-2 align-items-end">
                        <!-- Period Type -->
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Period Type</label>
                            <select name="period_type" id="periodTypeSelect" class="form-select form-select-sm" onchange="togglePeriodFields()">
                                <option value="monthly" <?= $curPeriodType === 'monthly' ? 'selected' : '' ?>>Monthly Breakdown</option>
                                <option value="today" <?= in_array($curPeriodType, ['today', 'daily']) ? 'selected' : '' ?>>Today</option>
                                <option value="this_week" <?= in_array($curPeriodType, ['this_week', 'weekly']) ? 'selected' : '' ?>>This Week</option>
                                <option value="yearly" <?= $curPeriodType === 'yearly' ? 'selected' : '' ?>>Full Year</option>
                                <option value="custom" <?= $curPeriodType === 'custom' ? 'selected' : '' ?>>Custom Date Range</option>
                                <option value="all_time" <?= $curPeriodType === 'all_time' ? 'selected' : '' ?>>All Time</option>
                            </select>
                        </div>

                        <!-- Year Filter -->
                        <div class="col-xl-1 col-lg-2 col-md-3 col-sm-6 period-year-field" style="<?= !in_array($curPeriodType, ['monthly', 'yearly'], true) ? 'display:none;' : '' ?>">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Year</label>
                            <select name="year" class="form-select form-select-sm">
                                <?php
                                $cYear = (int)date('Y');
                                for ($y = $cYear + 1; $y >= 2020; $y--):
                                ?>
                                    <option value="<?= $y ?>" <?= (int)$curYear === $y ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <!-- Month Filter -->
                        <div class="col-xl-2 col-lg-2 col-md-3 col-sm-6 period-month-field" style="<?= $curPeriodType !== 'monthly' ? 'display:none;' : '' ?>">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Month</label>
                            <select name="month" class="form-select form-select-sm">
                                <option value="all" <?= $curMonth === 'all' ? 'selected' : '' ?>>All Months</option>
                                <?php for ($m = 1; $m <= 12; $m++):
                                    $mVal = sprintf('%02d', $m);
                                    $mName = date('F', mktime(0, 0, 0, $m, 1));
                                ?>
                                    <option value="<?= $mVal ?>" <?= $curMonth === $mVal ? 'selected' : '' ?>><?= $mName ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <!-- Custom Start Date -->
                        <div class="col-xl-2 col-lg-2 col-md-3 col-sm-6 period-custom-field" style="<?= $curPeriodType !== 'custom' ? 'display:none;' : '' ?>">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Start Date</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($curStartDate) ?>">
                        </div>

                        <!-- Custom End Date -->
                        <div class="col-xl-2 col-lg-2 col-md-3 col-sm-6 period-custom-field" style="<?= $curPeriodType !== 'custom' ? 'display:none;' : '' ?>">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">End Date</label>
                            <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($curEndDate) ?>">
                        </div>

                        <!-- Team Scope Toggle -->
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Department Scope</label>
                            <select name="team_scope" id="teamScopeSelect" class="form-select form-select-sm" onchange="onTeamScopeChange(this.value)">
                                <option value="ced_only" <?= $curTeamScope === 'ced_only' ? 'selected' : '' ?>>CED Team Only (Default)</option>
                                <option value="ced_mgmt" <?= $curTeamScope === 'ced_mgmt' ? 'selected' : '' ?>>CED &amp; Management</option>
                                <option value="all" <?= $curTeamScope === 'all' ? 'selected' : '' ?>>All Creators / Staff</option>
                            </select>
                        </div>

                        <!-- Specific Executive / Collector Filter -->
                        <!-- Specific Executive / Collector Filter (Searchable Select2 with Emp ID) -->
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Collector / Executive</label>
                            <select name="collector_id" id="collectorSelect" class="form-select form-select-sm select2" data-placeholder="All Executives">
                                <option value="">All Executives</option>
                                <?php foreach ($collectors_list as $col): ?>
                                    <?php 
                                    $empCode = !empty($col['emp_code']) ? ' [ID: ' . $col['emp_code'] . ']' : '';
                                    $role = !empty($col['role_name']) ? ' (' . $col['role_name'] . ')' : '';
                                    $colLabel = $col['full_name'] . $empCode . $role;
                                    ?>
                                    <option value="<?= $col['user_id'] ?>" <?= (int)$curCollector === (int)$col['user_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($colLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Project Filter (Searchable Select2) -->
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Project</label>
                            <select name="project_id" id="projectSelect" class="form-select form-select-sm select2" data-placeholder="All Projects">
                                <option value="">All Projects</option>
                                <?php foreach ($projects_list as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= (int)$curProject === (int)$p['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Payment Purpose / Type Filter -->
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Payment Purpose</label>
                            <select name="payment_type" class="form-select form-select-sm">
                                <option value="">All Payment Types</option>
                                <option value="development_charge" <?= $curType === 'development_charge' ? 'selected' : '' ?>>Development Charge</option>
                                <option value="emi" <?= $curType === 'emi' ? 'selected' : '' ?>>Monthly EMI</option>
                                <option value="advance_emi" <?= $curType === 'advance_emi' ? 'selected' : '' ?>>Advance EMI</option>
                                <option value="emi_settlement" <?= $curType === 'emi_settlement' ? 'selected' : '' ?>>EMI Due Settlement</option>
                                <option value="booking_money" <?= $curType === 'booking_money' ? 'selected' : '' ?>>Booking Money (Rare)</option>
                                <option value="registration" <?= $curType === 'registration' ? 'selected' : '' ?>>Registration Money (Rare)</option>
                                <option value="land_share" <?= $curType === 'land_share' ? 'selected' : '' ?>>Land Share</option>
                                <option value="penalty_settlement" <?= $curType === 'penalty_settlement' ? 'selected' : '' ?>>Penalty Settlement</option>
                                <option value="shop_service_charge" <?= $curType === 'shop_service_charge' ? 'selected' : '' ?>>Shop Service Charge</option>
                                <option value="others" <?= $curType === 'others' ? 'selected' : '' ?>>Others</option>
                            </select>
                        </div>

                        <!-- Payment Method Filter -->
                        <div class="col-xl-1 col-lg-2 col-md-3 col-sm-6">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Method</label>
                            <select name="payment_method" class="form-select form-select-sm">
                                <option value="">All</option>
                                <option value="cash" <?= $curMethod === 'cash' ? 'selected' : '' ?>>Cash</option>
                                <option value="bank" <?= $curMethod === 'bank' ? 'selected' : '' ?>>Bank</option>
                                <option value="cheque" <?= $curMethod === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                                <option value="online" <?= $curMethod === 'online' ? 'selected' : '' ?>>Online</option>
                            </select>
                        </div>

                        <!-- Verification Status Filter -->
                        <div class="col-xl-2 col-lg-2 col-md-3 col-sm-6">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Verification</label>
                            <select name="verification_status" class="form-select form-select-sm">
                                <option value="">All Valid (Excl. Rejected)</option>
                                <option value="verified" <?= $curVer === 'verified' ? 'selected' : '' ?>>Verified Only</option>
                                <option value="pending" <?= $curVer === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
                                <option value="rejected" <?= $curVer === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>

                        <!-- Search Input -->
                        <div class="col-xl-3 col-lg-3 col-md-4 col-sm-6">
                            <label class="form-label extra-small fw-bold text-muted mb-1 text-uppercase" style="font-size: 11px;">Search Register</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="fa-solid fa-magnifying-glass"></i></span>
                                <input type="text" name="search" class="form-control form-control-sm border-start-0" placeholder="Client name, phone, flat, ref..." value="<?= htmlspecialchars($curSearch) ?>">
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 d-flex align-items-center gap-1">
                            <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold d-flex align-items-center justify-content-center gap-1 shadow-sm" style="height: 33px;">
                                <i class="fa-solid fa-filter"></i> <span>Apply Filter</span>
                            </button>
                            <a href="<?= $base_url ?>/ced-collection-statement" class="btn btn-sm btn-outline-secondary d-flex align-items-center justify-content-center" style="height: 33px;" title="Reset Filters">
                                <i class="fa-solid fa-rotate-right"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (!empty($collector_history_notice)): ?>
    <div class="col-12 mb-3">
        <div class="alert alert-info border-info d-flex align-items-center justify-content-between p-3 rounded-3 shadow-sm flex-wrap gap-3" role="alert" style="background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 100%); border-left: 5px solid #2563eb !important;">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 44px; height: 44px; font-size: 20px;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div>
                    <h6 class="mb-1 text-primary fw-bold" style="font-size: 15px;">
                        No Collections Recorded in <?= htmlspecialchars($date_info['label'] ?? $date_info['period_label'] ?? 'Selected Period') ?> for <?= htmlspecialchars($collector_history_notice['collector_name']) ?>
                    </h6>
                    <div class="text-dark small">
                        This executive has <strong><?= number_format($collector_history_notice['total_life_trx']) ?> collections</strong> totaling <strong>৳<?= number_format($collector_history_notice['total_life_amount'], 2) ?></strong> recorded in the system. Their most recent collections were in <strong><?= htmlspecialchars($collector_history_notice['latest_month_name']) ?></strong> (last payment date: <?= date('d M, Y', strtotime($collector_history_notice['latest_payment_date'])) ?>).
                    </div>
                </div>
            </div>
            <?php $histModeParam = !empty($filters['collector_mode']) ? '&collector_mode=' . urlencode($filters['collector_mode']) : ''; ?>
            <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
                <a href="<?= $base_url ?>/ced-collection-statement?view_mode=collectors&period_type=monthly&year=<?= $collector_history_notice['latest_year'] ?>&month=<?= $collector_history_notice['latest_month'] ?>&team_scope=<?= htmlspecialchars($curTeamScope) ?>&collector_id=<?= $collector_history_notice['collector_id'] ?><?= $histModeParam ?>" class="btn btn-sm btn-primary fw-semibold px-3 shadow-sm text-nowrap">
                    <i class="fa-solid fa-calendar-check me-1"></i>Switch to <?= htmlspecialchars($collector_history_notice['latest_month_name']) ?>
                </a>
                <a href="<?= $base_url ?>/ced-collection-statement?view_mode=collectors&period_type=all_time&team_scope=<?= htmlspecialchars($curTeamScope) ?>&collector_id=<?= $collector_history_notice['collector_id'] ?><?= $histModeParam ?>" class="btn btn-sm btn-outline-primary fw-semibold px-3 shadow-sm text-nowrap">
                    <i class="fa-solid fa-infinity me-1"></i>View All Time (<?= number_format($collector_history_notice['total_life_trx']) ?> Trx)
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- 9 KPI Summary Cards (Row 1: 5 cards, Row 2: 4 cards) -->
    <?php
        $landShareMergedAmount = ($summary['land_share_amount'] ?? 0) + ($summary['booking_amount'] ?? 0) + ($summary['registration_amount'] ?? 0);
        $landShareMergedCount  = ($summary['land_share_count'] ?? 0) + ($summary['booking_count'] ?? 0) + ($summary['registration_count'] ?? 0);
        $bankDigitalAmount     = ($summary['bank_amount'] ?? 0) + ($summary['cheque_amount'] ?? 0) + ($summary['online_amount'] ?? 0);
        $bankDigitalCount      = ($summary['bank_count'] ?? 0) + ($summary['cheque_count'] ?? 0) + ($summary['online_count'] ?? 0);
        $tRows                 = $type_summary['rows'] ?? [];

        $buildCardInfoHtml = function (array $items, string $totalLabel, float $totalAmt, int $totalCnt, string $note = ''): string {
            $html = '<div class="cs-pop-body">';
            foreach ($items as $it) {
                $amt = (float)($it['amount'] ?? 0);
                $cnt = isset($it['count']) ? (int)$it['count'] : null;
                $muted = ($amt == 0.0 && ($cnt === null || $cnt === 0)) ? ' cs-pop-zero' : '';
                $cntBadge = ($cnt !== null) ? ' <span class="cs-pop-cnt">(' . number_format($cnt) . ')</span>' : '';
                $html .= '<div class="cs-pop-row' . $muted . '">'
                       . '<span class="cs-pop-lbl">' . htmlspecialchars($it['label']) . $cntBadge . '</span>'
                       . '<span class="cs-pop-val">৳' . number_format($amt, 2) . '</span>'
                       . '</div>';
            }
            $html .= '<div class="cs-pop-total">'
                   . '<span>= ' . htmlspecialchars($totalLabel) . ' <span class="cs-pop-cnt">(' . number_format($totalCnt) . ' Trx)</span></span>'
                   . '<span>৳' . number_format($totalAmt, 2) . '</span>'
                   . '</div>';
            if ($note !== '') {
                $html .= '<div class="cs-pop-note">' . htmlspecialchars($note) . '</div>';
            }
            $html .= '</div>';
            return $html;
        };

        $renderInfoIcon = function (string $title, string $html): string {
            return '<button type="button" class="cs-info-btn" data-cs-popover="1" data-bs-placement="bottom" data-bs-html="true" data-bs-custom-class="cs-breakdown-popover" data-bs-title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '" data-bs-content="' . htmlspecialchars($html, ENT_QUOTES, 'UTF-8') . '" aria-label="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '"><i class="fa-solid fa-circle-info"></i></button>';
        };

        $methodBreakdownForType = function (string $key) use ($tRows): array {
            $r = $tRows[$key] ?? [];
            return [
                ['label' => 'Bank Transfer', 'amount' => $r['bank_amount'] ?? 0],
                ['label' => 'Cash',          'amount' => $r['cash_amount'] ?? 0],
                ['label' => 'Cheque',        'amount' => $r['cheque_amount'] ?? 0],
                ['label' => 'Online / MFS',  'amount' => $r['online_amount'] ?? 0],
            ];
        };

        $knownHeadKeys = ['land_share', 'booking_money', 'registration', 'development_charge', 'emi', 'advance_emi', 'emi_due_settlement', 'penalty_settlement', 'shop_service_charge'];
        $otherPopItems = [];
        $otherCashAmt  = 0.0;
        foreach ($tRows as $tk => $tr) {
            if (!in_array($tk, $knownHeadKeys, true)) {
                $otherPopItems[] = ['label' => $tr['label'] ?? ucwords(str_replace('_', ' ', $tk)), 'amount' => $tr['total_amount'] ?? 0, 'count' => $tr['count'] ?? 0];
                $otherCashAmt += (float)($tr['cash_amount'] ?? 0);
            }
        }
        if (empty($otherPopItems)) {
            $otherPopItems[] = ['label' => 'Other Payment Types', 'amount' => 0, 'count' => 0];
        }

        $totalNote = 'Method: Cash ৳' . number_format($summary['cash_amount'] ?? 0, 0)
            . ' + Bank/Digital ৳' . number_format($bankDigitalAmount, 0)
            . ' | Verified: ৳' . number_format($summary['verified_amount'] ?? 0, 0)
            . ' • Pending: ৳' . number_format($summary['pending_amount'] ?? 0, 0);
        if (!empty($summary['total_sold_value'])) {
            $totalNote .= ' | Net Sold: ' . ($summary['total_sold_value_formatted'] ?? '') . ' (' . number_format($summary['total_sold_units'] ?? 0) . ' active units)';
        }

        $popTotalHtml = $buildCardInfoHtml([
            ['label' => 'Land Share (incl. Book & Reg)', 'amount' => $landShareMergedAmount,                     'count' => $landShareMergedCount],
            ['label' => 'Dev Charge',                    'amount' => $summary['dev_charge_amount'] ?? 0,         'count' => $summary['dev_charge_count'] ?? 0],
            ['label' => 'Regular EMI (& Settlements)',   'amount' => $summary['emi_amount'] ?? 0,                'count' => $summary['emi_count'] ?? 0],
            ['label' => 'Advance EMI',                   'amount' => $summary['advance_emi_amount'] ?? 0,        'count' => $summary['advance_emi_count'] ?? 0],
            ['label' => 'Penalty',                       'amount' => $summary['penalty_amount'] ?? 0,            'count' => $summary['penalty_count'] ?? 0],
            ['label' => 'Shop Service',                  'amount' => $summary['shop_service_charge_amount'] ?? 0,'count' => $summary['shop_service_charge_count'] ?? 0],
            ['label' => 'Other Collections',             'amount' => $summary['other_amount'] ?? 0,              'count' => $summary['other_count'] ?? 0],
        ], 'Total', (float)($summary['total_amount'] ?? 0), (int)($summary['total_count'] ?? 0), $totalNote);

        $popLandHtml = $buildCardInfoHtml([
            ['label' => 'Land Share',    'amount' => $summary['land_share_amount'] ?? 0,   'count' => $summary['land_share_count'] ?? 0],
            ['label' => 'Booking Money', 'amount' => $summary['booking_amount'] ?? 0,      'count' => $summary['booking_count'] ?? 0],
            ['label' => 'Registration',  'amount' => $summary['registration_amount'] ?? 0, 'count' => $summary['registration_count'] ?? 0],
        ], 'Land Share Total', (float)$landShareMergedAmount, (int)$landShareMergedCount, 'Merges Land Share, Booking Money & Registration heads.');

        $popDevHtml = $buildCardInfoHtml(
            $methodBreakdownForType('development_charge'),
            'Dev Charge',
            (float)($summary['dev_charge_amount'] ?? 0),
            (int)($summary['dev_charge_count'] ?? 0),
            'Sum of all valid Development Charge vouchers by payment method.'
        );

        $popEmiHtml = $buildCardInfoHtml([
            ['label' => 'Monthly EMI',        'amount' => $tRows['emi']['total_amount'] ?? 0,                'count' => $tRows['emi']['count'] ?? 0],
            ['label' => 'EMI Due Settlement', 'amount' => $tRows['emi_due_settlement']['total_amount'] ?? 0, 'count' => $tRows['emi_due_settlement']['count'] ?? 0],
            ['label' => 'Advance EMI',        'amount' => $summary['advance_emi_amount'] ?? 0,               'count' => $summary['advance_emi_count'] ?? 0],
        ], 'Total EMI', (float)($summary['total_emi_amount'] ?? 0), (int)($summary['total_emi_count'] ?? 0), 'Reg = Monthly EMI + Due Settlement; Adv = inactive schedule installments.');

        $popPenaltyHtml = $buildCardInfoHtml(
            $methodBreakdownForType('penalty_settlement'),
            'Penalty',
            (float)($summary['penalty_amount'] ?? 0),
            (int)($summary['penalty_count'] ?? 0),
            'Sum of all valid Penalty Settlement vouchers by payment method.'
        );

        $popShopHtml = $buildCardInfoHtml(
            $methodBreakdownForType('shop_service_charge'),
            'Shop Service',
            (float)($summary['shop_service_charge_amount'] ?? 0),
            (int)($summary['shop_service_charge_count'] ?? 0),
            'Sum of all valid Shop Service Charge vouchers by payment method.'
        );

        $popOtherHtml = $buildCardInfoHtml(
            $otherPopItems,
            'Other Collections',
            (float)($summary['other_amount'] ?? 0),
            (int)($summary['other_count'] ?? 0),
            'Collections outside Land Share, Dev Charge, EMI, Penalty & Shop Service.'
        );

        $cashLandAmt = (float)($tRows['land_share']['cash_amount'] ?? 0) + (float)($tRows['booking_money']['cash_amount'] ?? 0) + (float)($tRows['registration']['cash_amount'] ?? 0);
        $cashEmiAmt  = (float)($tRows['emi']['cash_amount'] ?? 0) + (float)($tRows['emi_due_settlement']['cash_amount'] ?? 0) + (float)($tRows['advance_emi']['cash_amount'] ?? 0);
        $popCashHtml = $buildCardInfoHtml([
            ['label' => 'Land Share (incl. Book & Reg)', 'amount' => $cashLandAmt],
            ['label' => 'Dev Charge',                    'amount' => $tRows['development_charge']['cash_amount'] ?? 0],
            ['label' => 'Regular & Advance EMI',         'amount' => $cashEmiAmt],
            ['label' => 'Penalty',                       'amount' => $tRows['penalty_settlement']['cash_amount'] ?? 0],
            ['label' => 'Shop Service',                  'amount' => $tRows['shop_service_charge']['cash_amount'] ?? 0],
            ['label' => 'Other Collections',             'amount' => $otherCashAmt],
        ], 'Cash Collected', (float)($summary['cash_amount'] ?? 0), (int)($summary['cash_count'] ?? 0), 'Breakdown of cash-method inflows across payment heads.');

        $popBankDigitalHtml = $buildCardInfoHtml([
            ['label' => 'Bank Transfer / Deposit', 'amount' => $summary['bank_amount'] ?? 0,   'count' => $summary['bank_count'] ?? 0],
            ['label' => 'Cheque',                  'amount' => $summary['cheque_amount'] ?? 0, 'count' => $summary['cheque_count'] ?? 0],
            ['label' => 'Online / MFS',            'amount' => $summary['online_amount'] ?? 0, 'count' => $summary['online_count'] ?? 0],
        ], 'Bank / Digital', (float)$bankDigitalAmount, (int)$bankDigitalCount, 'Combines Bank, Cheque & Online / MFS inflows (all non-cash methods).');
    ?>
    <div class="col-12 mb-3">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5 g-2 mb-2">
            <!-- 1. Total Collection -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-total">
                            <i class="fa-solid fa-vault"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="d-flex align-items-center gap-1 text-muted extra-small text-uppercase fw-bold" style="font-size: 10px;">
                                    <span>Total</span>
                                    <?= $renderInfoIcon('Total Collection Breakdown', $popTotalHtml) ?>
                                </div>
                                <?php if (!empty($summary['total_sold_value'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle py-0 px-1" style="font-size: 9px; font-weight: 700;" title="Realized Collection: <?= $summary['collection_rate'] ?>% of Sold Value"><?= $summary['collection_rate'] ?>%</span>
                                <?php endif; ?>
                            </div>
                            <div class="fw-bold text-dark fs-14 text-truncate" title="Collected: ৳<?= number_format($summary['total_amount'] ?? 0, 2) ?><?php if (!empty($summary['total_sold_value'])): ?> | Sold: <?= $summary['total_sold_value_formatted'] ?> | Due: <?= $summary['pending_due_formatted'] ?><?php endif; ?>">
                                ৳<?= number_format($summary['total_amount'] ?? 0, 2) ?>
                            </div>
                            <div class="d-flex align-items-center justify-content-between text-muted extra-small" style="font-size: 10px; line-height: 1.2;">
                                <span class="text-truncate"><?= number_format($summary['total_count'] ?? 0) ?> Trx</span>
                                <?php if (!empty($summary['total_sold_value'])): ?>
                                    <span class="text-truncate fw-semibold text-secondary ms-1" title="Total Sold: ৳<?= number_format($summary['total_sold_value'], 2) ?> (<?= number_format($summary['total_sold_units'] ?? 0) ?> units)">
                                        Sold: <strong class="text-dark"><?= $summary['total_sold_value_formatted'] ?></strong>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Land Share (Includes Booking Money & Registration) -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-land">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="text-muted extra-small text-uppercase fw-bold text-truncate" style="font-size: 10px; color: #0891b2 !important;">Land Share</div>
                                <?= $renderInfoIcon('Land Share Breakdown', $popLandHtml) ?>
                            </div>
                            <div class="fw-bold text-dark fs-14 text-truncate" title="Total: ৳<?= number_format($landShareMergedAmount, 2) ?> | Land Share: ৳<?= number_format($summary['land_share_amount'] ?? 0, 2) ?> | Booking: ৳<?= number_format($summary['booking_amount'] ?? 0, 2) ?> | Reg: ৳<?= number_format($summary['registration_amount'] ?? 0, 2) ?>">
                                ৳<?= number_format($landShareMergedAmount, 2) ?>
                            </div>
                            <small class="text-muted extra-small d-block" style="font-size: 10px;">
                                <?= number_format($landShareMergedCount) ?> Collections
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Development Charge -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-dev">
                            <i class="fa-solid fa-trowel-bricks"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="text-muted extra-small text-uppercase fw-bold text-warning text-truncate" style="font-size: 10px;">Dev Charge</div>
                                <?= $renderInfoIcon('Dev Charge Breakdown', $popDevHtml) ?>
                            </div>
                            <div class="fw-bold text-dark fs-14 text-truncate" title="৳<?= number_format($summary['dev_charge_amount'] ?? 0, 2) ?>">
                                ৳<?= number_format($summary['dev_charge_amount'] ?? 0, 2) ?>
                            </div>
                            <small class="text-muted extra-small d-block" style="font-size: 10px;">
                                <?= number_format($summary['dev_charge_count'] ?? 0) ?> Collections
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Monthly EMI & Settlements -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-emi">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="text-muted extra-small text-uppercase fw-bold text-success text-truncate" style="font-size: 10px;">Regular &amp; Advance EMI</div>
                                <?= $renderInfoIcon('EMI Collection Breakdown', $popEmiHtml) ?>
                            </div>
                            <div class="fw-bold text-dark fs-14 text-truncate" title="৳<?= number_format($summary['total_emi_amount'] ?? 0, 2) ?>">
                                ৳<?= number_format($summary['total_emi_amount'] ?? 0, 2) ?>
                            </div>
                            <small class="text-muted extra-small d-block text-truncate" style="font-size: 10px;" title="Regular: ৳<?= number_format($summary['emi_amount'] ?? 0, 2) ?> | Advance: ৳<?= number_format($summary['advance_emi_amount'] ?? 0, 2) ?>">
                                Reg: ৳<?= number_format($summary['emi_amount'] ?? 0, 0) ?> &bull; Adv: ৳<?= number_format($summary['advance_emi_amount'] ?? 0, 0) ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Penalty Settlement -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-penalty">
                            <i class="fa-solid fa-gavel"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="text-muted extra-small text-uppercase fw-bold text-danger text-truncate" style="font-size: 10px;">Penalty</div>
                                <?= $renderInfoIcon('Penalty Breakdown', $popPenaltyHtml) ?>
                            </div>
                            <div class="fw-bold text-dark fs-14 text-truncate" title="৳<?= number_format($summary['penalty_amount'] ?? 0, 2) ?>">
                                ৳<?= number_format($summary['penalty_amount'] ?? 0, 2) ?>
                            </div>
                            <small class="text-muted extra-small d-block" style="font-size: 10px;">
                                <?= number_format($summary['penalty_count'] ?? 0) ?> Settlements
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-2">
            <!-- 6. Shop Service Charge -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-shop">
                            <i class="fa-solid fa-store"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="text-muted extra-small text-uppercase fw-bold text-truncate" style="font-size: 10px; color: #ea580c !important;">Shop Service</div>
                                <?= $renderInfoIcon('Shop Service Breakdown', $popShopHtml) ?>
                            </div>
                            <div class="fw-bold text-dark fs-14 text-truncate" title="৳<?= number_format($summary['shop_service_charge_amount'] ?? 0, 2) ?>">
                                ৳<?= number_format($summary['shop_service_charge_amount'] ?? 0, 2) ?>
                            </div>
                            <small class="text-muted extra-small d-block" style="font-size: 10px;">
                                <?= number_format($summary['shop_service_charge_count'] ?? 0) ?> Collections
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. Other Collections -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-other">
                            <i class="fa-solid fa-circle-dollar-to-slot"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="text-muted extra-small text-uppercase fw-bold text-truncate" style="font-size: 10px;">Other Collections</div>
                                <?= $renderInfoIcon('Other Collections Breakdown', $popOtherHtml) ?>
                            </div>
                            <div class="fw-bold text-dark fs-14 text-truncate" title="৳<?= number_format($summary['other_amount'] ?? 0, 2) ?>">
                                ৳<?= number_format($summary['other_amount'] ?? 0, 2) ?>
                            </div>
                            <small class="text-muted extra-small d-block" style="font-size: 10px;">
                                <?= number_format($summary['other_count'] ?? 0) ?> Entries
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 8. Cash In Hand -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-cash">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="text-muted extra-small text-uppercase fw-bold text-truncate" style="font-size: 10px;">Cash Collected</div>
                                <?= $renderInfoIcon('Cash Collection Breakdown', $popCashHtml) ?>
                            </div>
                            <div class="fw-bold text-success fs-14 text-truncate" title="৳<?= number_format($summary['cash_amount'] ?? 0, 2) ?>">
                                ৳<?= number_format($summary['cash_amount'] ?? 0, 2) ?>
                            </div>
                            <small class="text-muted extra-small d-block" style="font-size: 10px;">
                                <?= number_format($summary['cash_count'] ?? 0) ?> Cash Entries
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 9. Bank & Digital Inflow -->
            <div class="col">
                <div class="ced-stat-card h-100">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ced-stat-icon c-bank">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-center justify-content-between gap-1">
                                <div class="text-muted extra-small text-uppercase fw-bold text-truncate" style="font-size: 10px;">Bank / Digital</div>
                                <?= $renderInfoIcon('Bank / Digital Breakdown', $popBankDigitalHtml) ?>
                            </div>
                            <div class="fw-bold text-primary fs-14 text-truncate" title="৳<?= number_format($bankDigitalAmount, 2) ?>">
                                ৳<?= number_format($bankDigitalAmount, 2) ?>
                            </div>
                            <small class="text-muted extra-small d-block" style="font-size: 10px;">
                                <?= number_format($bankDigitalCount) ?> Transfers / Chq
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- View Mode Switcher -->
    <div class="col-12 mb-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small fw-bold text-uppercase d-none d-md-inline" style="font-size: 11px;">
                        <i class="fa-solid fa-sliders text-primary me-1"></i> Statement View:
                    </span>
                    <div class="btn-group btn-group-sm p-1 bg-light rounded-2 border" role="group">
                        <button type="button" class="btn btn-sm ced-mode-btn <?= $curViewMode === 'collectors' ? 'btn-primary shadow-sm active' : 'btn-light text-secondary' ?>" data-mode="collectors" onclick="switchView('collectors')">
                            <i class="fa-solid fa-users-gear me-1"></i> Executive Matrix
                        </button>
                        <button type="button" class="btn btn-sm ced-mode-btn <?= $curViewMode === 'transactions' ? 'btn-primary shadow-sm active' : 'btn-light text-secondary' ?>" data-mode="transactions" onclick="switchView('transactions')">
                            <i class="fa-solid fa-list-check me-1"></i> Detailed Register
                        </button>
                        <button type="button" class="btn btn-sm ced-mode-btn <?= $curViewMode === 'type_summary' ? 'btn-primary shadow-sm active' : 'btn-light text-secondary' ?>" data-mode="type_summary" onclick="switchView('type_summary')">
                            <i class="fa-solid fa-chart-pie me-1"></i> Payment Heads
                        </button>
                        <button type="button" class="btn btn-sm ced-mode-btn <?= $curViewMode === 'all' ? 'btn-primary shadow-sm active' : 'btn-light text-secondary' ?>" data-mode="all" onclick="switchView('all')">
                            <i class="fa-solid fa-table-cells-large me-1"></i> Full Report (All)
                        </button>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="<?= $curViewMode === 'transactions' ? $printTrxUrl : ($curViewMode === 'type_summary' ? $printTypeUrl : $printColUrl) ?>" target="_blank" class="btn btn-sm btn-light border text-dark d-flex align-items-center gap-1 shadow-xs" title="Print Statement" id="statementPrintBtn">
                        <i class="fa-solid fa-print text-primary"></i> <span class="d-none d-sm-inline"><?= $curViewMode === 'transactions' ? 'Print Register' : ($curViewMode === 'type_summary' ? 'Print Heads' : 'Print View') ?></span>
                    </a>
                    <a href="<?= $curViewMode === 'transactions' ? $exportTrxUrl : $exportColUrl ?>" class="btn btn-sm btn-light border text-dark d-flex align-items-center gap-1 shadow-xs" title="Export Statement CSV" id="statementExportBtn">
                        <i class="fa-solid fa-file-csv text-success"></i> <span class="d-none d-sm-inline"><?= $curViewMode === 'transactions' ? 'Export Register' : ($curViewMode === 'type_summary' ? 'Export Heads' : 'Export Matrix') ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. Executive / Collector Collection Matrix (DEFAULT VIEW) -->
    <div class="col-12 mb-4" id="section-collectors" style="<?= in_array($curViewMode, ['transactions', 'type_summary'], true) ? 'display:none;' : '' ?>">
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden cs-table-card">
            <div class="card-header cs-card-header py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-1 fw-bold text-dark d-flex align-items-center gap-2">
                        <span class="badge bg-primary text-white p-2 rounded-2"><i class="fa-solid fa-users-gear"></i></span>
                        <span>Executive Collection Performance &amp; Project Assignment Matrix</span>
                    </h5>
                    <div class="text-muted small">
                        Track collections by CED Assigned Officer Portfolio, Project-wise Inflows &amp; Software Voucher Creators
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm cs-table-search-box">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" id="collectorTableSearch" onkeyup="filterCollectorTable()" class="form-control border-start-0" placeholder="Filter executive or project...">
                    </div>
                    <a href="<?= $exportColUrl ?>" class="btn btn-sm btn-outline-success d-flex align-items-center gap-1 shadow-sm">
                        <i class="fa-solid fa-file-excel"></i> <span>Export Matrix</span>
                    </a>
                </div>
            </div>

            <!-- Sub-tab Pills for CED Portfolio, Project Breakdown & Voucher Creators -->
            <div class="px-3 pt-2 pb-0 bg-light-subtle border-bottom">
                <ul class="nav nav-tabs cs-matrix-tabs border-bottom-0" id="matrixSubTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-portfolio-btn" data-bs-toggle="tab" data-bs-target="#tab-portfolio-pane" type="button" role="tab" aria-controls="tab-portfolio-pane" aria-selected="true">
                            <i class="fa-solid fa-user-check me-1 text-primary"></i> CED Executive Portfolio (<?= count($collector_summary['portfolio_rows'] ?? []) ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-projects-btn" data-bs-toggle="tab" data-bs-target="#tab-projects-pane" type="button" role="tab" aria-controls="tab-projects-pane" aria-selected="false">
                            <i class="fa-solid fa-city me-1 text-info"></i> Project-wise Inflows &amp; Assignments (<?= count($collector_summary['project_rows'] ?? []) ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-creators-btn" data-bs-toggle="tab" data-bs-target="#tab-creators-pane" type="button" role="tab" aria-controls="tab-creators-pane" aria-selected="false">
                            <i class="fa-solid fa-keyboard me-1 text-success"></i> Software Voucher Creators (<?= count($collector_summary['creator_rows'] ?? []) ?>)
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="matrixSubTabContent">
                <!-- =========================================================================
                     SUB-VIEW 1: CED Executive Portfolio Matrix (Default View)
                     ========================================================================= -->
                <div class="tab-pane fade show active" id="tab-portfolio-pane" role="tabpanel" aria-labelledby="tab-portfolio-btn">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-ced mb-0" id="collectorTable">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">#</th>
                                    <th style="min-width: 220px;">Executive / Officer Name</th>
                                    <th style="min-width: 260px;">Assigned Project Portfolio</th>
                                    <th class="text-center" style="width: 90px;">Total Trx</th>
                                    <th class="text-end col-land-share" style="min-width: 130px;">Land Share (BDT)</th>
                                    <th class="text-end col-dev-charge" style="min-width: 130px;">Dev Charge (BDT)</th>
                                    <th class="text-end col-emi" style="min-width: 130px;">Regular EMI (BDT)</th>
                                    <th class="text-end col-settlement" style="min-width: 130px;">Advance EMI (BDT)</th>
                                    <th class="text-end col-booking" style="min-width: 120px;">Booking/Reg (BDT)</th>
                                    <th class="text-end col-penalty" style="min-width: 120px;">Penalty (BDT)</th>
                                    <th class="text-end col-shop" style="min-width: 120px;">Shop Service</th>
                                    <th class="text-end col-other" style="min-width: 120px;">Other (BDT)</th>
                                    <th class="text-end col-total" style="min-width: 140px;">Total Collected (BDT)</th>
                                    <th style="min-width: 140px;">% Share</th>
                                    <th class="text-center" style="width: 85px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $portfolioList = $collector_summary['portfolio_rows'] ?? $collector_summary['rows'] ?? [];
                                if (empty($portfolioList)): 
                                ?>
                                    <tr>
                                        <td colspan="15" class="text-center py-5 text-muted">
                                            <i class="fa-solid fa-users-slash fa-2x mb-2 text-secondary opacity-50"></i>
                                            <div>No portfolio collection records found for the selected period &amp; filters.</div>
                                        </td>
                                    </tr>
                                <?php else:
                                    $pSl = 1;
                                    $grandTotal = $collector_summary['grand']['total_amount'] ?? 0;
                                    foreach ($portfolioList as $row):
                                        $colFilterUrl = '?' . http_build_query(array_merge($queryParams, [
                                            'collector_id'   => $row['created_by'],
                                            'collector_mode' => 'portfolio',
                                            'view_mode'      => 'transactions',
                                            'page'           => 1
                                        ])) . '#section-transactions';
                                        $initials = strtoupper(substr($row['collector_name'], 0, 2));
                                ?>
                                    <tr class="collector-row">
                                        <td class="text-center text-muted fw-bold"><?= $pSl++ ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="collector-avatar">
                                                    <?= htmlspecialchars($initials) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark collector-name-cell">
                                                        <?= htmlspecialchars($row['collector_name']) ?>
                                                        <?php if (!empty($row['is_ced_member'])): ?>
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle badge-ced ms-1">CED</span>
                                                        <?php elseif (!empty($row['is_management'])): ?>
                                                            <span class="badge bg-warning-subtle text-dark border border-warning-subtle ms-1" style="font-size: 10px;">Management</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <small class="text-muted extra-small">
                                                        <?= htmlspecialchars($row['collector_role']) ?>
                                                        <?= !empty($row['emp_code']) ? ' &bull; ID: ' . htmlspecialchars($row['emp_code']) : '' ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <!-- Assigned Project Portfolio & Voucher Creator Info -->
                                        <td>
                                            <?php if (!empty($row['assigned_projects'])): ?>
                                                <div class="d-flex flex-wrap gap-1 mb-1">
                                                    <?php foreach ($row['assigned_projects'] as $prj): ?>
                                                        <a href="?<?= http_build_query(array_merge($queryParams, ['project_id' => $prj['id'], 'view_mode' => 'transactions', 'page' => 1])) ?>#section-transactions" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none py-1 px-1.5" title="View all inflows for <?= htmlspecialchars($prj['name']) ?>">
                                                            <i class="fa-solid fa-building me-1"></i><?= htmlspecialchars($prj['name']) ?>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border py-1 px-1.5 extra-small">
                                                    <?= ($row['created_by'] === 0) ? 'Company Unassigned Projects' : 'No Assigned Projects' ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($row['creators_list']) && $row['creators_list'] !== 'N/A'): ?>
                                                <div class="extra-small text-muted mt-1" style="font-size: 10px;">
                                                    <i class="fa-solid fa-keyboard text-secondary me-1"></i>Vouchers created in software by: <strong class="text-dark"><?= htmlspecialchars($row['creators_list']) ?></strong>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center font-monospace">
                                            <span class="badge bg-light text-dark border px-2 py-1"><?= number_format($row['total_count']) ?></span>
                                        </td>
                                        <!-- Land Share -->
                                        <td class="text-end font-monospace text-info fw-semibold col-land-share" style="color: #0891b2;">
                                            <?php if (($row['land_share_amount'] ?? 0) > 0): ?>
                                                <div>৳<?= number_format($row['land_share_amount'], 2) ?></div>
                                                <small class="text-muted extra-small">(<?= $row['land_share_count'] ?? 0 ?> Trx)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Dev Charge -->
                                        <td class="text-end font-monospace text-warning fw-semibold col-dev-charge">
                                            <?php if ($row['dev_charge_amount'] > 0): ?>
                                                <div>৳<?= number_format($row['dev_charge_amount'], 2) ?></div>
                                                <small class="text-muted extra-small">(<?= $row['dev_charge_count'] ?> Trx)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Regular EMI -->
                                        <td class="text-end font-monospace text-success fw-semibold col-emi">
                                            <?php if ($row['emi_amount'] > 0): ?>
                                                <div>৳<?= number_format($row['emi_amount'], 2) ?></div>
                                                <small class="text-muted extra-small">(<?= $row['emi_count'] ?> Trx)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Advance EMI -->
                                        <td class="text-end font-monospace text-info fw-semibold col-settlement">
                                            <?php if (($row['advance_emi_amount'] ?? 0) > 0): ?>
                                                <div>৳<?= number_format($row['advance_emi_amount'], 2) ?></div>
                                                <small class="text-muted extra-small">(<?= $row['advance_emi_count'] ?? 0 ?> Trx)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Booking & Reg (Rare) -->
                                        <td class="text-end font-monospace col-booking">
                                            <?php 
                                             $bookRegAmt = $row['booking_amount'] + $row['registration_amount'];
                                            $bookRegCnt = $row['booking_count'] + $row['registration_count'];
                                            if ($bookRegAmt > 0): 
                                            ?>
                                                <div class="text-purple fw-semibold" style="color: #9333ea;">৳<?= number_format($bookRegAmt, 2) ?></div>
                                                <small class="text-muted extra-small">(<?= $bookRegCnt ?> Trx)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Penalty -->
                                        <td class="text-end font-monospace text-danger fw-semibold col-penalty">
                                            <?php if (($row['penalty_amount'] ?? 0) > 0): ?>
                                                <div>৳<?= number_format($row['penalty_amount'], 2) ?></div>
                                                <small class="text-muted extra-small">(<?= $row['penalty_count'] ?? 0 ?> Trx)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Shop Service -->
                                        <td class="text-end font-monospace text-secondary fw-semibold col-shop">
                                            <?php if (($row['shop_service_charge_amount'] ?? 0) > 0): ?>
                                                <div>৳<?= number_format($row['shop_service_charge_amount'], 2) ?></div>
                                                <small class="text-muted extra-small">(<?= $row['shop_service_charge_count'] ?? 0 ?> Trx)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Other -->
                                        <td class="text-end font-monospace text-secondary fw-semibold col-other">
                                            <?php if (($row['other_amount'] ?? 0) > 0): ?>
                                                <div>৳<?= number_format($row['other_amount'], 2) ?></div>
                                                <small class="text-muted extra-small">(<?= $row['other_count'] ?? 0 ?> Trx)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Total Amount -->
                                        <td class="text-end font-monospace fw-bold fs-13 col-total">
                                            ৳<?= number_format($row['total_amount'], 2) ?>
                                        </td>
                                        <!-- % Share Progress Bar -->
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 6px;">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= min(100, $row['percentage']) ?>%"></div>
                                                </div>
                                                <span class="small font-monospace text-muted" style="width: 44px; font-size: 11px;"><?= number_format($row['percentage'], 1) ?>%</span>
                                            </div>
                                        </td>
                                        <!-- Action -->
                                        <td class="text-center">
                                            <a href="<?= $colFilterUrl ?>" class="btn btn-xs btn-outline-primary py-1 px-2 rounded-2" style="font-size: 11px;" title="View all transactions for this executive/portfolio">
                                                <i class="fa-solid fa-list me-1"></i> Register
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                            <?php if (!empty($portfolioList)): 
                                $g = $collector_summary['grand'];
                            ?>
                                <tfoot class="cs-tfoot">
                                    <tr class="fw-bold cs-tfoot-row" style="font-size: 13.5px;">
                                        <td class="text-center text-muted"><?= count($portfolioList) ?></td>
                                        <td class="text-uppercase cs-grand-label" colspan="2">
                                            <i class="fa-solid fa-calculator text-primary me-1"></i> GRAND TOTAL:
                                        </td>
                                        <td class="text-center font-monospace">
                                            <span class="badge bg-dark text-white px-2 py-1"><?= number_format($g['total_count']) ?></span>
                                        </td>
                                        <td class="text-end font-monospace text-info col-land-share" style="color: #0891b2;">
                                            ৳<?= number_format($g['land_share_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-warning col-dev-charge">
                                            ৳<?= number_format($g['dev_charge_amount'], 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-success col-emi">
                                            ৳<?= number_format($g['emi_amount'], 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-info col-settlement">
                                            ৳<?= number_format($g['advance_emi_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-purple col-booking" style="color: #9333ea;">
                                            ৳<?= number_format($g['booking_amount'] + $g['registration_amount'], 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-danger col-penalty">
                                            ৳<?= number_format($g['penalty_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary col-shop">
                                            ৳<?= number_format($g['shop_service_charge_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary col-other">
                                            ৳<?= number_format($g['other_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-primary fs-14 col-total cs-total-badge">
                                            ৳<?= number_format($g['total_amount'], 2) ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">100.0%</span>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= $printColUrl ?>" target="_blank" class="btn btn-xs btn-primary py-1 px-2" style="font-size: 11px;">
                                                <i class="fa-solid fa-print"></i> Print
                                            </a>
                                        </td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <!-- =========================================================================
                     SUB-VIEW 2: Project-wise Inflows & Assignments Breakdown
                     ========================================================================= -->
                <div class="tab-pane fade" id="tab-projects-pane" role="tabpanel" aria-labelledby="tab-projects-btn">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-ced mb-0" id="projectMatrixTable">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">#</th>
                                    <th style="min-width: 220px;">Project Name</th>
                                    <th style="min-width: 200px;">Assigned CED Executive</th>
                                    <th class="text-center" style="width: 90px;">Inflow Trx</th>
                                    <th class="text-end col-land-share" style="min-width: 130px;">Land Share (BDT)</th>
                                    <th class="text-end col-dev-charge" style="min-width: 130px;">Dev Charge (BDT)</th>
                                    <th class="text-end col-emi" style="min-width: 130px;">Regular EMI (BDT)</th>
                                    <th class="text-end col-settlement" style="min-width: 130px;">Advance EMI (BDT)</th>
                                    <th class="text-end col-booking" style="min-width: 120px;">Booking/Reg (BDT)</th>
                                    <th class="text-end col-penalty" style="min-width: 120px;">Penalty (BDT)</th>
                                    <th class="text-end col-shop" style="min-width: 120px;">Shop Service</th>
                                    <th class="text-end col-other" style="min-width: 120px;">Other (BDT)</th>
                                    <th class="text-end col-total" style="min-width: 140px;">Total (BDT)</th>
                                    <th style="min-width: 200px;">Voucher Entered In Software By</th>
                                    <th class="text-center" style="width: 85px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $projectRows = $collector_summary['project_rows'] ?? [];
                                if (empty($projectRows)): 
                                ?>
                                    <tr>
                                        <td colspan="15" class="text-center py-5 text-muted">
                                            <i class="fa-solid fa-city fa-2x mb-2 text-secondary opacity-50"></i>
                                            <div>No project inflows recorded for this period.</div>
                                        </td>
                                    </tr>
                                <?php else:
                                    $pjSl = 1;
                                    $prjTotalTrx = 0;
                                    $prjTotalAmt = 0;
                                    $prjLandAmt  = 0;
                                    $prjDevAmt   = 0;
                                    $prjEmiAmt   = 0;
                                    $prjAdvAmt   = 0;
                                    $prjBookRegAmt = 0;
                                    $prjPenAmt   = 0;
                                    $prjShopAmt = 0;
                                    $prjOtherAmt = 0;
                                    foreach ($projectRows as $pr):
                                        $prBookReg = ($pr['booking_amount'] ?? 0) + ($pr['registration_amount'] ?? 0);
                                        $prjTotalTrx   += $pr['total_count'];
                                        $prjTotalAmt   += $pr['total_amount'];
                                        $prjLandAmt    += ($pr['land_share_amount'] ?? 0);
                                        $prjDevAmt     += $pr['dev_charge_amount'];
                                        $prjEmiAmt     += $pr['emi_amount'];
                                        $prjAdvAmt     += ($pr['advance_emi_amount'] ?? 0);
                                        $prjBookRegAmt += $prBookReg;
                                        $prjPenAmt     += ($pr['penalty_amount'] ?? 0);
                                        $prjShopAmt   += ($pr['shop_service_charge_amount'] ?? 0);
                                        $prjOtherAmt   += ($pr['other_amount'] ?? 0);

                                        $prjFilterUrl = '?' . http_build_query(array_merge($queryParams, [
                                            'project_id' => $pr['project_id'],
                                            'view_mode'  => 'transactions',
                                            'page'       => 1
                                        ])) . '#section-transactions';
                                ?>
                                    <tr class="project-matrix-row">
                                        <td class="text-center text-muted fw-bold"><?= $pjSl++ ?></td>
                                        <td>
                                            <div class="fw-bold text-dark project-name-cell">
                                                <i class="fa-solid fa-building text-primary me-1"></i><?= htmlspecialchars($pr['project_name']) ?>
                                            </div>
                                            <small class="text-muted font-monospace">Project ID: #<?= $pr['project_id'] ?></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($pr['ced_officer_id'])): ?>
                                                <div class="d-flex align-items-center gap-1">
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1 px-2">
                                                        <i class="fa-solid fa-user-check me-1"></i><?= htmlspecialchars($pr['ced_officer_name']) ?>
                                                    </span>
                                                </div>
                                                <small class="text-muted extra-small d-block mt-0.5">
                                                    <?= htmlspecialchars($pr['ced_officer_role']) ?>
                                                    <?= !empty($pr['ced_emp_code']) ? ' &bull; ID: ' . htmlspecialchars($pr['ced_emp_code']) : '' ?>
                                                </small>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-muted border border-secondary-subtle py-1 px-2">
                                                    <i class="fa-solid fa-circle-question me-1"></i>Unassigned
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center font-monospace">
                                            <span class="badge bg-light text-dark border px-2 py-1"><?= number_format($pr['total_count']) ?></span>
                                        </td>
                                        <td class="text-end font-monospace text-info fw-semibold col-land-share" style="color: #0891b2;">
                                            <?= ($pr['land_share_amount'] ?? 0) > 0 ? '৳' . number_format($pr['land_share_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-warning fw-semibold col-dev-charge">
                                            <?= $pr['dev_charge_amount'] > 0 ? '৳' . number_format($pr['dev_charge_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-success fw-semibold col-emi">
                                            <?= $pr['emi_amount'] > 0 ? '৳' . number_format($pr['emi_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-info fw-semibold col-settlement">
                                            <?= ($pr['advance_emi_amount'] ?? 0) > 0 ? '৳' . number_format($pr['advance_emi_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace col-booking">
                                            <?= $prBookReg > 0 ? '<span class="text-purple fw-semibold" style="color: #9333ea;">৳' . number_format($prBookReg, 2) . '</span>' : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-danger fw-semibold col-penalty">
                                            <?= ($pr['penalty_amount'] ?? 0) > 0 ? '৳' . number_format($pr['penalty_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary fw-semibold col-shop">
                                            <?= ($pr['shop_service_charge_amount'] ?? 0) > 0 ? '৳' . number_format($pr['shop_service_charge_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary fw-semibold col-other">
                                            <?= ($pr['other_amount'] ?? 0) > 0 ? '৳' . number_format($pr['other_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace fw-bold fs-13 col-total">
                                            ৳<?= number_format($pr['total_amount'], 2) ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border px-2 py-1 text-wrap" style="max-width: 250px;">
                                                <i class="fa-solid fa-pen-to-square text-secondary me-1"></i><?= htmlspecialchars($pr['creators_list'] ?: 'N/A') ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= $prjFilterUrl ?>" class="btn btn-xs btn-outline-primary py-1 px-2 rounded-2" style="font-size: 11px;" title="View all transactions for this project">
                                                <i class="fa-solid fa-list me-1"></i> Register
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                            <?php if (!empty($projectRows)): ?>
                                <tfoot class="cs-tfoot">
                                    <tr class="fw-bold cs-tfoot-row" style="font-size: 13.5px;">
                                        <td class="text-center text-muted"><?= count($projectRows) ?></td>
                                        <td class="text-uppercase cs-grand-label" colspan="2">
                                            <i class="fa-solid fa-calculator text-primary me-1"></i> TOTAL PROJECT INFLOWS:
                                        </td>
                                        <td class="text-center font-monospace">
                                            <span class="badge bg-dark text-white px-2 py-1"><?= number_format($prjTotalTrx) ?></span>
                                        </td>
                                        <td class="text-end font-monospace text-info col-land-share" style="color: #0891b2;">
                                            ৳<?= number_format($prjLandAmt, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-warning col-dev-charge">
                                            ৳<?= number_format($prjDevAmt, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-success col-emi">
                                            ৳<?= number_format($prjEmiAmt, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-info col-settlement">
                                            ৳<?= number_format($prjAdvAmt, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-purple col-booking" style="color: #9333ea;">
                                            ৳<?= number_format($prjBookRegAmt, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-danger col-penalty">
                                            ৳<?= number_format($prjPenAmt, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary col-shop">
                                            ৳<?= number_format($prjShopAmt, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary col-other">
                                            ৳<?= number_format($prjOtherAmt, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-primary fs-14 col-total cs-total-badge">
                                            ৳<?= number_format($prjTotalAmt, 2) ?>
                                        </td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <!-- =========================================================================
                     SUB-VIEW 3: Software Voucher Creators (lp.created_by)
                     ========================================================================= -->
                <div class="tab-pane fade" id="tab-creators-pane" role="tabpanel" aria-labelledby="tab-creators-btn">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-ced mb-0" id="creatorMatrixTable">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;">#</th>
                                    <th style="min-width: 220px;">Staff Member (Software Creator)</th>
                                    <th style="min-width: 170px;">Role &amp; Department</th>
                                    <th class="text-center" style="width: 90px;">Total Trx</th>
                                    <th class="text-end col-land-share" style="min-width: 130px;">Land Share (BDT)</th>
                                    <th class="text-end col-dev-charge" style="min-width: 130px;">Dev Charge (BDT)</th>
                                    <th class="text-end col-emi" style="min-width: 130px;">Regular EMI (BDT)</th>
                                    <th class="text-end col-settlement" style="min-width: 130px;">Advance EMI (BDT)</th>
                                    <th class="text-end col-booking" style="min-width: 120px;">Booking/Reg (BDT)</th>
                                    <th class="text-end col-penalty" style="min-width: 120px;">Penalty (BDT)</th>
                                    <th class="text-end col-shop" style="min-width: 120px;">Shop Service</th>
                                    <th class="text-end col-other" style="min-width: 120px;">Other (BDT)</th>
                                    <th class="text-end col-total" style="min-width: 140px;">Total Collected (BDT)</th>
                                    <th style="min-width: 140px;">% Share</th>
                                    <th class="text-center" style="width: 85px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $creatorList = $collector_summary['creator_rows'] ?? [];
                                if (empty($creatorList)): 
                                ?>
                                    <tr>
                                        <td colspan="15" class="text-center py-5 text-muted">
                                            <i class="fa-solid fa-keyboard fa-2x mb-2 text-secondary opacity-50"></i>
                                            <div>No voucher creators found for this period.</div>
                                        </td>
                                    </tr>
                                <?php else:
                                    $crSl = 1;
                                    foreach ($creatorList as $crow):
                                        $crFilterUrl = '?' . http_build_query(array_merge($queryParams, [
                                            'collector_id'   => $crow['created_by'],
                                            'collector_mode' => 'creator',
                                            'view_mode'      => 'transactions',
                                            'page'           => 1
                                        ])) . '#section-transactions';
                                        $crInitials = strtoupper(substr($crow['collector_name'], 0, 2));
                                ?>
                                    <tr class="creator-matrix-row">
                                        <td class="text-center text-muted fw-bold"><?= $crSl++ ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="collector-avatar">
                                                    <?= htmlspecialchars($crInitials) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark creator-name-cell">
                                                        <?= htmlspecialchars($crow['collector_name']) ?>
                                                        <?php if (!empty($crow['is_ced_member'])): ?>
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle badge-ced ms-1">CED</span>
                                                        <?php elseif (!empty($crow['is_management'])): ?>
                                                            <span class="badge bg-warning-subtle text-dark border border-warning-subtle ms-1" style="font-size: 10px;">Management</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <small class="text-muted extra-small">
                                                        <?= !empty($crow['emp_code']) ? 'ID: ' . htmlspecialchars($crow['emp_code']) : '' ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark small"><?= htmlspecialchars($crow['collector_role']) ?></div>
                                            <small class="text-muted extra-small"><?= htmlspecialchars($crow['dept_name'] ?? 'N/A') ?></small>
                                        </td>
                                        <td class="text-center font-monospace">
                                            <span class="badge bg-light text-dark border px-2 py-1"><?= number_format($crow['total_count']) ?></span>
                                        </td>
                                        <td class="text-end font-monospace text-info fw-semibold col-land-share" style="color: #0891b2;">
                                            <?= ($crow['land_share_amount'] ?? 0) > 0 ? '৳' . number_format($crow['land_share_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-warning fw-semibold col-dev-charge">
                                            <?= $crow['dev_charge_amount'] > 0 ? '৳' . number_format($crow['dev_charge_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-success fw-semibold col-emi">
                                            <?= $crow['emi_amount'] > 0 ? '৳' . number_format($crow['emi_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-info fw-semibold col-settlement">
                                            <?= ($crow['advance_emi_amount'] ?? 0) > 0 ? '৳' . number_format($crow['advance_emi_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace col-booking">
                                            <?php 
                                            $cBookReg = $crow['booking_amount'] + $crow['registration_amount'];
                                            echo $cBookReg > 0 ? '<span class="text-purple fw-semibold" style="color: #9333ea;">৳' . number_format($cBookReg, 2) . '</span>' : '<span class="text-muted">-</span>';
                                            ?>
                                        </td>
                                        <td class="text-end font-monospace text-danger fw-semibold col-penalty">
                                            <?= ($crow['penalty_amount'] ?? 0) > 0 ? '৳' . number_format($crow['penalty_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary fw-semibold col-shop">
                                            <?= ($crow['shop_service_charge_amount'] ?? 0) > 0 ? '৳' . number_format($crow['shop_service_charge_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary fw-semibold col-other">
                                            <?= ($crow['other_amount'] ?? 0) > 0 ? '৳' . number_format($crow['other_amount'], 2) : '<span class="text-muted">-</span>' ?>
                                        </td>
                                        <td class="text-end font-monospace fw-bold fs-13 col-total">
                                            ৳<?= number_format($crow['total_amount'], 2) ?>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 6px;">
                                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?= min(100, $crow['percentage']) ?>%"></div>
                                                </div>
                                                <span class="small font-monospace text-muted" style="width: 44px; font-size: 11px;"><?= number_format($crow['percentage'], 1) ?>%</span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= $crFilterUrl ?>" class="btn btn-xs btn-outline-primary py-1 px-2 rounded-2" style="font-size: 11px;" title="View all records entered by this staff">
                                                <i class="fa-solid fa-list me-1"></i> Register
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                            <?php if (!empty($creatorList)): 
                                $cg = $collector_summary['grand'];
                            ?>
                                <tfoot class="cs-tfoot">
                                    <tr class="fw-bold cs-tfoot-row" style="font-size: 13.5px;">
                                        <td class="text-center text-muted"><?= count($creatorList) ?></td>
                                        <td class="text-uppercase cs-grand-label" colspan="2">
                                            <i class="fa-solid fa-calculator text-primary me-1"></i> TOTAL ENTERED IN ERP:
                                        </td>
                                        <td class="text-center font-monospace">
                                            <span class="badge bg-dark text-white px-2 py-1"><?= number_format($cg['total_count']) ?></span>
                                        </td>
                                        <td class="text-end font-monospace text-info col-land-share" style="color: #0891b2;">
                                            ৳<?= number_format($cg['land_share_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-warning col-dev-charge">
                                            ৳<?= number_format($cg['dev_charge_amount'], 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-success col-emi">
                                            ৳<?= number_format($cg['emi_amount'], 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-info col-settlement">
                                            ৳<?= number_format($cg['advance_emi_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-purple col-booking" style="color: #9333ea;">
                                            ৳<?= number_format($cg['booking_amount'] + $cg['registration_amount'], 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-danger col-penalty">
                                            ৳<?= number_format($cg['penalty_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary col-shop">
                                            ৳<?= number_format($cg['shop_service_charge_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-secondary col-other">
                                            ৳<?= number_format($cg['other_amount'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-end font-monospace text-primary fs-14 col-total cs-total-badge">
                                            ৳<?= number_format($cg['total_amount'], 2) ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">100.0%</span>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= $printColUrl ?>" target="_blank" class="btn btn-xs btn-primary py-1 px-2" style="font-size: 11px;">
                                                <i class="fa-solid fa-print"></i> Print
                                            </a>
                                        </td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Detailed Collection Records Register -->
    <div class="col-12 mb-4" id="section-transactions" style="<?= in_array($curViewMode, ['collectors', 'type_summary'], true) ? 'display:none;' : '' ?>">
        <div class="card border-0 shadow-sm rounded-3 cs-table-card">
            <div class="card-header cs-card-header py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                        <span class="badge bg-success text-white p-2 rounded-2"><i class="fa-solid fa-list-check"></i></span>
                        <span>Detailed Collection Records Register</span>
                    </h5>
                    <div class="text-muted small">
                        <?php if (!empty($isAllRows)): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle me-1"><i class="fa-solid fa-list-check"></i> All Rows View</span>
                            Showing <strong>all <?= number_format($pagination['total_records']) ?></strong> records
                        <?php else: ?>
                            Showing <?= count($transactions) ?> of <?= number_format($pagination['total_records']) ?> records &bull; Page <?= $pagination['current_page'] ?> of <?= $pagination['total_pages'] ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <!-- Rows Per Page Selector -->
                    <div class="d-flex align-items-center gap-1 border rounded px-2 py-1 cs-rows-box">
                        <label class="form-label mb-0 extra-small fw-bold text-muted text-nowrap" style="font-size: 11px;">
                            <i class="fa-solid fa-table-list text-primary me-1"></i>Rows:
                        </label>
                        <select class="form-select form-select-sm border-0 bg-transparent py-0 ps-1 pe-4" style="width: auto; height: 24px; font-size: 11.5px; font-weight: 600;" onchange="changeTrxLimit(this.value)" title="Change rows per page">
                            <option value="25" <?= ($curLimit == 25) ? 'selected' : '' ?>>25 Rows</option>
                            <option value="50" <?= ($curLimit == 50 && empty($isAllRows)) ? 'selected' : '' ?>>50 Rows</option>
                            <option value="100" <?= ($curLimit == 100) ? 'selected' : '' ?>>100 Rows</option>
                            <option value="250" <?= ($curLimit == 250) ? 'selected' : '' ?>>250 Rows</option>
                            <option value="500" <?= ($curLimit == 500) ? 'selected' : '' ?>>500 Rows</option>
                            <option value="all" <?= !empty($isAllRows) ? 'selected' : '' ?>>All Rows (<?= number_format($pagination['total_records']) ?>)</option>
                        </select>
                    </div>

                    <a href="<?= $printTrxUrl ?>" target="_blank" class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1 shadow-sm">
                        <i class="fa-solid fa-print"></i> <span>Print Register</span>
                    </a>
                    <a href="<?= $exportTrxUrl ?>" class="btn btn-sm btn-outline-success d-flex align-items-center gap-1 shadow-sm">
                        <i class="fa-solid fa-file-excel"></i> <span>Export Register CSV</span>
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle table-ced mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 45px;">#</th>
                            <th style="min-width: 95px;">Payment Date</th>
                            <th style="min-width: 170px;">Client / Depositor</th>
                            <th style="min-width: 175px;">Project &amp; Unit</th>
                            <th style="min-width: 130px;">Payment Purpose</th>
                            <th style="min-width: 100px;">Method</th>
                            <th style="min-width: 175px;">Banking Details</th>
                            <th style="min-width: 130px;">Voucher / Ref</th>
                            <th class="text-end" style="min-width: 130px;">Amount (BDT)</th>
                            <th style="min-width: 160px;">Voucher Creator (Created By)</th>
                            <th class="text-center" style="min-width: 110px;">Verification</th>
                            <th class="text-center" style="width: 70px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="12" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>
                                    <div class="fw-semibold">No collection transactions found matching the selected filters.</div>
                                    <small>Try selecting a different date range or resetting filters.</small>
                                </td>
                            </tr>
                        <?php else:
                            $sl = (($pagination['current_page'] - 1) * $pagination['limit']) + 1;
                            $pageTotal = 0;
                            foreach ($transactions as $t):
                                $amt = (float)($t['amount'] ?? 0);
                                $pageTotal += $amt;
                                $pInfo = $t['purpose_info'] ?? \CedCollectionStatementController::formatPaymentPurpose($t);
                        ?>
                            <tr>
                                <td class="text-center text-muted fw-bold"><?= $sl++ ?></td>
                                <td class="font-monospace text-nowrap">
                                    <?= date('d M, Y', strtotime($t['payment_date'])) ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($t['client_name'] ?? 'N/A') ?></div>
                                    <small class="text-muted font-monospace"><?= htmlspecialchars($t['client_phone'] ?? '') ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($t['project_name'] ?? 'N/A') ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($t['flat_name'] ?? 'N/A') ?></small>
                                    <div class="mt-1">
                                        <?php if (!empty($t['ced_assigned_user_id'])): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-0.5 px-1.5" style="font-size: 9.5px;" title="Assigned CED Executive">
                                                <i class="fa-solid fa-user-check me-1"></i>Assigned: <?= htmlspecialchars($t['ced_assigned_name']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-muted border border-secondary-subtle py-0.5 px-1.5" style="font-size: 9.5px;">
                                                <i class="fa-solid fa-circle-question me-1"></i>Unassigned
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= $pInfo['badge_class'] ?> px-2 py-1" title="<?= htmlspecialchars($pInfo['full_label'] ?? $pInfo['label']) ?>">
                                        <i class="<?= $pInfo['icon'] ?? 'fa-solid fa-tag' ?> me-1" style="font-size: 10px;"></i><?= htmlspecialchars($pInfo['label']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1 text-uppercase">
                                        <?= htmlspecialchars($t['payment_method'] ?? 'cash') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $hasCompanyBank = !empty($t['company_bank_name']);
                                    $hasClientBank  = !empty($t['bank_name']);
                                    $hasCheque      = !empty($t['cheque_no']);
                                    $method         = strtolower($t['payment_method'] ?? 'cash');
                                    ?>
                                    <?php if ($hasCompanyBank): ?>
                                        <div class="text-nowrap" title="Company Deposit Bank: <?= htmlspecialchars($t['company_bank_name'] . (!empty($t['company_account_name']) ? ' - ' . $t['company_account_name'] : '')) ?>">
                                            <span class="text-muted extra-small text-uppercase fw-bold" style="font-size: 9.5px; letter-spacing: 0.3px;">To:</span>
                                            <strong class="text-dark small"><i class="fa-solid fa-building-columns text-primary me-1" style="font-size: 10px;"></i><?= htmlspecialchars($t['company_bank_name']) ?></strong>
                                            <?php if (!empty($t['company_account_number'])): ?>
                                                <span class="font-monospace text-primary fw-semibold" style="font-size: 11px;">(A/C: <?= htmlspecialchars($t['company_account_number']) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($hasClientBank): ?>
                                        <div class="text-nowrap text-muted extra-small" title="Client Sender Bank: <?= htmlspecialchars($t['bank_name'] . (!empty($t['bank_account_no']) ? ' (' . $t['bank_account_no'] . ')' : '')) ?>">
                                            <span class="text-muted text-uppercase fw-semibold" style="font-size: 9.5px;">From:</span>
                                            <span class="text-secondary"><?= htmlspecialchars($t['bank_name']) ?></span>
                                            <?php if (!empty($t['bank_account_no']) && !in_array(strtolower(trim($t['bank_account_no'])), ['n/a', '0', '00', 'none', 'null'], true)): ?>
                                                <span class="font-monospace text-muted">(A/C: <?= htmlspecialchars($t['bank_account_no']) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($hasCheque): ?>
                                        <div class="extra-small text-muted font-monospace">
                                            <i class="fa-solid fa-money-check text-warning me-1" style="font-size: 10px;"></i>Chq: <strong class="text-dark"><?= htmlspecialchars($t['cheque_no']) ?></strong>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!$hasCompanyBank && !$hasClientBank && !$hasCheque): ?>
                                        <span class="text-muted extra-small"><?= $method === 'cash' ? 'Cash Inflow' : '-' ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="font-monospace small">
                                    <?= htmlspecialchars($t['transaction_ref'] ?? '-') ?>
                                </td>
                                <td class="text-end font-monospace fw-bold text-dark fs-13">
                                    ৳<?= number_format($amt, 2) ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small">
                                        <i class="fa-solid fa-pen-to-square text-secondary me-1"></i><?= htmlspecialchars($t['collector_name']) ?>
                                    </div>
                                    <small class="text-muted extra-small">
                                        Voucher Creator &bull; <?= htmlspecialchars($t['collector_role']) ?>
                                    </small>
                                </td>
                                <td class="text-center">
                                    <?php if (($t['verification_status'] ?? '') === 'verified'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle badge-ced">
                                            <i class="fa-solid fa-check me-1"></i> Verified
                                        </span>
                                        <?php if (!empty($t['verifier_name'])): ?>
                                            <div class="extra-small text-muted mt-1" style="font-size: 10px;" title="Verified on <?= !empty($t['verified_at']) ? date('d M, Y h:i A', strtotime($t['verified_at'])) : '' ?>">
                                                <i class="fa-solid fa-user-check text-success me-1"></i><?= htmlspecialchars($t['verifier_name']) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif (($t['verification_status'] ?? '') === 'rejected'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle badge-ced">
                                            <i class="fa-solid fa-xmark me-1"></i> Rejected
                                        </span>
                                        <?php if (!empty($t['verifier_name'])): ?>
                                            <div class="extra-small text-muted mt-1" style="font-size: 10px;">
                                                <?= htmlspecialchars($t['verifier_name']) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle badge-ced">
                                            <i class="fa-solid fa-clock me-1"></i> Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= $base_url ?>/payment-invoice/<?= $t['id'] ?>" target="_blank" class="btn btn-xs btn-outline-secondary py-1 px-2 rounded-2" style="font-size: 11px;" title="View Money Receipt">
                                        <i class="fa-solid fa-receipt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                    <?php if (!empty($transactions)): ?>
                        <tfoot class="cs-tfoot">
                            <tr class="fw-bold cs-tfoot-row" style="border-top: 2px solid #cbd5e1;">
                                <td colspan="8" class="text-end text-uppercase cs-grand-label">Page Subtotal:</td>
                                <td class="text-end font-monospace text-primary fs-14 col-total cs-total-badge">
                                    ৳<?= number_format($pageTotal, 2) ?>
                                </td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <!-- Pagination & Records Footer -->
            <div class="card-footer cs-card-footer border-top py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="text-muted small">
                        <?php if (!empty($isAllRows)): ?>
                            <i class="fa-solid fa-circle-check text-success me-1"></i> Showing <strong>all <?= number_format($pagination['total_records']) ?></strong> records (Full View)
                        <?php else: ?>
                            Showing <strong><?= count($transactions) ?></strong> of <strong><?= number_format($pagination['total_records']) ?></strong> records &bull; Page <strong><?= $pagination['current_page'] ?></strong> of <strong><?= $pagination['total_pages'] ?></strong>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex align-items-center gap-1">
                        <span class="text-muted extra-small">Rows:</span>
                        <select class="form-select form-select-sm py-0 ps-1 pe-4" style="width: auto; height: 28px; font-size: 11.5px;" onchange="changeTrxLimit(this.value)">
                            <option value="25" <?= ($curLimit == 25) ? 'selected' : '' ?>>25</option>
                            <option value="50" <?= ($curLimit == 50 && empty($isAllRows)) ? 'selected' : '' ?>>50</option>
                            <option value="100" <?= ($curLimit == 100) ? 'selected' : '' ?>>100</option>
                            <option value="250" <?= ($curLimit == 250) ? 'selected' : '' ?>>250</option>
                            <option value="500" <?= ($curLimit == 500) ? 'selected' : '' ?>>500</option>
                            <option value="all" <?= !empty($isAllRows) ? 'selected' : '' ?>>All (<?= number_format($pagination['total_records']) ?>)</option>
                        </select>
                    </div>
                </div>

                <?php if (empty($isAllRows) && $pagination['total_pages'] > 1): ?>
                    <nav aria-label="Transaction pagination">
                        <ul class="pagination pagination-sm mb-0">
                            <?php 
                            $cPage = $pagination['current_page'];
                            $tPages = $pagination['total_pages'];
                            $pageRange = range(max(1, $cPage - 2), min($tPages, $cPage + 2));
                            $targetViewMode = ($curViewMode === 'all') ? 'all' : 'transactions';
                            ?>
                            <li class="page-item <?= $cPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($queryParams, ['page' => 1, 'view_mode' => $targetViewMode])) ?>#section-transactions" title="First Page">&laquo;</a>
                            </li>
                            <li class="page-item <?= $cPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($queryParams, ['page' => max(1, $cPage - 1), 'view_mode' => $targetViewMode])) ?>#section-transactions" title="Previous Page">&lsaquo;</a>
                            </li>
                            <?php foreach ($pageRange as $pNum): ?>
                                <li class="page-item <?= $pNum === $cPage ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($queryParams, ['page' => $pNum, 'view_mode' => $targetViewMode])) ?>#section-transactions"><?= $pNum ?></a>
                                </li>
                            <?php endforeach; ?>
                            <li class="page-item <?= $cPage >= $tPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($queryParams, ['page' => min($tPages, $cPage + 1), 'view_mode' => $targetViewMode])) ?>#section-transactions" title="Next Page">&rsaquo;</a>
                            </li>
                            <li class="page-item <?= $cPage >= $tPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($queryParams, ['page' => $tPages, 'view_mode' => $targetViewMode])) ?>#section-transactions" title="Last Page">&raquo;</a>
                            </li>
                        </ul>
                    </nav>
                <?php elseif (!empty($isAllRows)): ?>
                    <div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="fa-solid fa-list-check me-1"></i> All <?= number_format($pagination['total_records']) ?> Rows Displayed
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 3. Payment Head / Purpose Matrix -->
    <div class="col-12 mb-4" id="section-type-summary" style="<?= in_array($curViewMode, ['collectors', 'transactions'], true) ? 'display:none;' : '' ?>">
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden cs-table-card">
            <div class="card-header cs-card-header py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-1 fw-bold text-dark d-flex align-items-center gap-2">
                        <span class="badge bg-info text-white p-2 rounded-2"><i class="fa-solid fa-chart-pie"></i></span>
                        <span>Payment Head / Purpose Breakdown Matrix</span>
                    </h5>
                    <div class="text-muted small">
                        Inflow distribution across Development Charges, EMIs, Booking Money, Registration &amp; Other Heads
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <a href="?<?= http_build_query(array_merge($queryParams, ['view_mode' => 'transactions', 'limit' => 'all'])) ?>#section-transactions" class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1 shadow-sm" title="View all collection records in Detailed Register">
                        <i class="fa-solid fa-table-list"></i> <span>View All Records Register</span>
                    </a>
                    <a href="<?= $printTypeUrl ?>" target="_blank" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 shadow-sm">
                        <i class="fa-solid fa-print"></i> <span>Print Heads</span>
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle table-ced mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 45px;">#</th>
                            <th style="min-width: 200px;">Payment Purpose / Head</th>
                            <th class="text-center" style="width: 100px;">Trx Count</th>
                            <th class="text-end" style="min-width: 130px;">Cash Inflow (BDT)</th>
                            <th class="text-end" style="min-width: 130px;">Bank Inflow (BDT)</th>
                            <th class="text-end" style="min-width: 130px;">Cheque Inflow (BDT)</th>
                            <th class="text-end" style="min-width: 130px;">Online Inflow (BDT)</th>
                            <th class="text-end col-total" style="min-width: 150px;">Total Amount (BDT)</th>
                            <th style="min-width: 160px;">% Share</th>
                            <th class="text-center" style="width: 90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($type_summary['rows'])): ?>
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">No data available for payment heads.</td>
                            </tr>
                        <?php else:
                            $tSl = 1;
                            foreach ($type_summary['rows'] as $tRow):
                        ?>
                            <tr>
                                <td class="text-center text-muted fw-bold"><?= $tSl++ ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($tRow['label']) ?></div>
                                </td>
                                <td class="text-center font-monospace">
                                    <span class="badge bg-light text-dark border px-2 py-1"><?= number_format($tRow['count']) ?></span>
                                </td>
                                <td class="text-end font-monospace">৳<?= number_format($tRow['cash_amount'], 2) ?></td>
                                <td class="text-end font-monospace">৳<?= number_format($tRow['bank_amount'], 2) ?></td>
                                <td class="text-end font-monospace">৳<?= number_format($tRow['cheque_amount'], 2) ?></td>
                                <td class="text-end font-monospace">৳<?= number_format($tRow['online_amount'], 2) ?></td>
                                <td class="text-end font-monospace fw-bold fs-13 col-total">
                                    ৳<?= number_format($tRow['total_amount'], 2) ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-info" role="progressbar" style="width: <?= min(100, $tRow['percentage']) ?>%"></div>
                                        </div>
                                        <span class="small font-monospace text-muted" style="width: 44px; font-size: 11px;"><?= number_format($tRow['percentage'], 1) ?>%</span>
                                    </div>
                                </td>
                                <!-- Action -->
                                <td class="text-center">
                                    <?php 
                                    $typeMap = [
                                        'development_charge'  => 'development_charge',
                                        'emi'                 => 'emi',
                                        'advance_emi'         => 'advance_emi',
                                        'emi_due_settlement'  => 'emi_settlement',
                                        'booking_money'       => 'booking_money',
                                        'registration'        => 'registration',
                                        'land_share'          => 'land_share',
                                        'penalty_settlement'  => 'penalty_settlement',
                                        'shop_service_charge' => 'shop_service_charge',
                                        'others'              => 'others'
                                    ];
                                    $filterTypeKey = $typeMap[$tRow['ptype']] ?? $tRow['ptype'];
                                    $headFilterUrl = '?' . http_build_query(array_merge($queryParams, [
                                        'payment_type' => $filterTypeKey,
                                        'view_mode'    => 'transactions',
                                        'page'         => 1
                                    ])) . '#section-transactions';
                                    ?>
                                    <a href="<?= $headFilterUrl ?>" class="btn btn-xs btn-outline-primary py-1 px-2 rounded-2" style="font-size: 11px;" title="View all <?= htmlspecialchars($tRow['label']) ?> records">
                                        <i class="fa-solid fa-list me-1"></i> Register
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                    <?php if (!empty($type_summary['rows'])): 
                        $tg = $type_summary['grand'];
                    ?>
                        <tfoot class="cs-tfoot">
                            <tr class="fw-bold cs-tfoot-row" style="border-top: 2px solid #cbd5e1;">
                                <td colspan="2" class="text-uppercase cs-grand-label">Total:</td>
                                <td class="text-center font-monospace"><span class="badge bg-dark text-white px-2 py-1"><?= number_format($tg['count']) ?></span></td>
                                <td class="text-end font-monospace">৳<?= number_format($tg['cash_amount'], 2) ?></td>
                                <td class="text-end font-monospace">৳<?= number_format($tg['bank_amount'], 2) ?></td>
                                <td class="text-end font-monospace">৳<?= number_format($tg['cheque_amount'], 2) ?></td>
                                <td class="text-end font-monospace">৳<?= number_format($tg['online_amount'], 2) ?></td>
                                <td class="text-end font-monospace text-primary fs-14 col-total cs-total-badge">৳<?= number_format($tg['total_amount'], 2) ?></td>
                                <td><span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">100.0%</span></td>
                                <td class="text-center">
                                    <a href="?<?= http_build_query(array_merge($queryParams, ['view_mode' => 'transactions', 'payment_type' => '', 'page' => 1])) ?>#section-transactions" class="btn btn-xs btn-primary py-1 px-2" style="font-size: 11px;" title="View all records">
                                        <i class="fa-solid fa-list"></i> All Rows
                                    </a>
                                </td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function togglePeriodFields() {
    var pType = document.getElementById('periodTypeSelect').value;
    var customFields = document.querySelectorAll('.period-custom-field');
    var yearFields = document.querySelectorAll('.period-year-field');
    var monthFields = document.querySelectorAll('.period-month-field');

    if (pType === 'custom') {
        customFields.forEach(function(el) { el.style.display = 'block'; });
        yearFields.forEach(function(el) { el.style.display = 'none'; });
        monthFields.forEach(function(el) { el.style.display = 'none'; });
    } else if (pType === 'monthly') {
        customFields.forEach(function(el) { el.style.display = 'none'; });
        yearFields.forEach(function(el) { el.style.display = 'block'; });
        monthFields.forEach(function(el) { el.style.display = 'block'; });
    } else if (pType === 'yearly') {
        customFields.forEach(function(el) { el.style.display = 'none'; });
        yearFields.forEach(function(el) { el.style.display = 'block'; });
        monthFields.forEach(function(el) { el.style.display = 'none'; });
    } else {
        customFields.forEach(function(el) { el.style.display = 'none'; });
        yearFields.forEach(function(el) { el.style.display = 'none'; });
        monthFields.forEach(function(el) { el.style.display = 'none'; });
    }
    syncFilterUrl();
}

function syncFilterUrl() {
    try {
        var form = document.getElementById('cedFilterForm');
        if (!form || !window.history || !window.history.replaceState) return;
        var url = new URL(window.location.href);
        var params = new URLSearchParams();
        var fd = new FormData(form);
        fd.forEach(function(val, key) {
            params.set(key, val);
        });
        // Preserve pagination limit if currently in URL
        if (url.searchParams.has('limit')) {
            params.set('limit', url.searchParams.get('limit'));
        }
        url.search = params.toString();
        window.history.replaceState({}, '', url.toString());
    } catch (e) {}
}

function switchView(mode, updateUrl) {
    if (typeof updateUrl === 'undefined') {
        updateUrl = true;
    }
    if (!mode) {
        mode = 'collectors';
    }

    var viewInput = document.getElementById('viewModeInput');
    if (viewInput) {
        viewInput.value = mode;
    }

    var secCollectors = document.getElementById('section-collectors');
    var secTrx = document.getElementById('section-transactions');
    var secType = document.getElementById('section-type-summary');

    if (mode === 'collectors') {
        if (secCollectors) secCollectors.style.display = 'block';
        if (secTrx) secTrx.style.display = 'none';
        if (secType) secType.style.display = 'none';
    } else if (mode === 'transactions') {
        if (secCollectors) secCollectors.style.display = 'none';
        if (secTrx) secTrx.style.display = 'block';
        if (secType) secType.style.display = 'none';
    } else if (mode === 'type_summary') {
        if (secCollectors) secCollectors.style.display = 'none';
        if (secTrx) secTrx.style.display = 'none';
        if (secType) secType.style.display = 'block';
    } else {
        // all
        if (secCollectors) secCollectors.style.display = 'block';
        if (secTrx) secTrx.style.display = 'block';
        if (secType) secType.style.display = 'block';
    }

    // Update active button state reliably using data-mode attribute
    document.querySelectorAll('.ced-mode-btn').forEach(function(btn) {
        var btnMode = btn.getAttribute('data-mode');
        if (btnMode === mode) {
            btn.classList.add('btn-primary', 'shadow-sm', 'active');
            btn.classList.remove('btn-light', 'text-secondary');
        } else {
            btn.classList.remove('btn-primary', 'shadow-sm', 'active');
            btn.classList.add('btn-light', 'text-secondary');
        }
    });

    // Update browser URL query parameter without reload
    if (updateUrl && window.history && window.history.replaceState) {
        try {
            var url = new URL(window.location.href);
            url.searchParams.set('view_mode', mode);
            // If switching to collectors or type_summary, clean up any transaction page parameter
            if (mode === 'collectors' || mode === 'type_summary') {
                url.searchParams.delete('page');
            }
            window.history.replaceState({ view_mode: mode }, '', url.toString());
        } catch (e) {
            console.error('Failed to update URL state', e);
        }
    }

    // Update all pagination links in Detailed Register to keep current view_mode
    var pagLinks = document.querySelectorAll('#section-transactions .pagination .page-link');
    pagLinks.forEach(function(link) {
        try {
            var href = link.getAttribute('href');
            if (href && href.startsWith('?')) {
                var dummyUrl = new URL(window.location.origin + window.location.pathname + href);
                dummyUrl.searchParams.set('view_mode', (mode === 'all' ? 'all' : 'transactions'));
                link.setAttribute('href', dummyUrl.search + '#section-transactions');
            }
        } catch(e) {}
    });

    // Update statement header print/export buttons
    var printBtn = document.getElementById('statementPrintBtn');
    var exportBtn = document.getElementById('statementExportBtn');
    if (printBtn && exportBtn) {
        var printUrls = {
            'collectors': <?= json_encode($printColUrl) ?>,
            'transactions': <?= json_encode($printTrxUrl) ?>,
            'type_summary': <?= json_encode($printTypeUrl) ?>,
            'all': <?= json_encode($printUrl) ?>
        };
        var exportUrls = {
            'collectors': <?= json_encode($exportColUrl) ?>,
            'transactions': <?= json_encode($exportTrxUrl) ?>,
            'type_summary': <?= json_encode($exportColUrl) ?>,
            'all': <?= json_encode($exportUrl) ?>
        };
        var printTexts = {
            'collectors': 'Print View',
            'transactions': 'Print Register',
            'type_summary': 'Print Heads',
            'all': 'Print All'
        };
        var exportTexts = {
            'collectors': 'Export Matrix',
            'transactions': 'Export Register',
            'type_summary': 'Export Heads',
            'all': 'Export All'
        };

        if (printUrls[mode]) printBtn.href = printUrls[mode];
        if (exportUrls[mode]) exportBtn.href = exportUrls[mode];
        if (printBtn.querySelector('span') && printTexts[mode]) {
            printBtn.querySelector('span').innerText = printTexts[mode];
        }
        if (exportBtn.querySelector('span') && exportTexts[mode]) {
            exportBtn.querySelector('span').innerText = exportTexts[mode];
        }
    }
}

window.collectorsByScope = <?= json_encode($collectors_by_scope ?? []) ?>;
window.collectorProjectsMap = <?= json_encode($collector_projects_map ?? []) ?>;
window.allProjectsList = <?= json_encode($projects_list ?? []) ?>;

function syncProjectSelectForCollector(collectorId, preserveCurrent) {
    var projectEl = document.getElementById('projectSelect');
    if (!projectEl) return;

    var curProjectVal = (typeof jQuery !== 'undefined') ? (jQuery(projectEl).val() || '') : projectEl.value;
    var uid = parseInt(collectorId, 10) || 0;
    var assignedIds = (uid > 0 && window.collectorProjectsMap && window.collectorProjectsMap[uid])
        ? window.collectorProjectsMap[uid].map(function(id) { return parseInt(id, 10); })
        : [];

    var projectsToShow = (assignedIds.length > 0)
        ? (window.allProjectsList || []).filter(function(p) { return assignedIds.indexOf(parseInt(p.id, 10)) !== -1; })
        : (window.allProjectsList || []);

    var defaultLabel = (assignedIds.length > 0)
        ? ('All Assigned Projects (' + projectsToShow.length + ')')
        : 'All Projects';

    var html = '<option value="">' + defaultLabel + '</option>';
    for (var i = 0; i < projectsToShow.length; i++) {
        var p = projectsToShow[i];
        html += '<option value="' + p.id + '">' + escapeHtml(p.name) + '</option>';
    }
    projectEl.innerHTML = html;

    var targetVal = '';
    if (preserveCurrent && curProjectVal) {
        var curInt = parseInt(curProjectVal, 10);
        var exists = projectsToShow.some(function(p) { return parseInt(p.id, 10) === curInt; });
        if (exists) {
            targetVal = String(curProjectVal);
        }
    } else if (projectsToShow.length === 1 && assignedIds.length > 0) {
        targetVal = String(projectsToShow[0].id);
    }

    projectEl.value = targetVal;
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 === 'function') {
        jQuery(projectEl).val(targetVal).trigger('change.select2');
    }
}

function escapeHtml(text) {
    if (!text) return '';
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
}

function onTeamScopeChange(scope) {
    var select = document.getElementById('collectorSelect');
    if (!select) return;
    
    var curVal = (typeof jQuery !== 'undefined') ? jQuery(select).val() : select.value;
    var list = (window.collectorsByScope && window.collectorsByScope[scope]) ? window.collectorsByScope[scope] : [];
    
    var placeholderText = (scope === 'ced_only') ? 'All CED Executives (' + list.length + ')' : 
                          ((scope === 'ced_mgmt') ? 'CED & Management (' + list.length + ')' : 'All Staff (' + list.length + ')');
    
    var html = '<option value="">' + placeholderText + '</option>';
    var valExists = false;
    for (var i = 0; i < list.length; i++) {
        var col = list[i];
        var empCode = col.emp_code ? ' [ID: ' + col.emp_code + ']' : '';
        var role = col.role_name ? ' (' + col.role_name + ')' : '';
        var isSelected = (curVal && parseInt(curVal, 10) === parseInt(col.user_id, 10));
        if (isSelected) valExists = true;
        html += '<option value="' + col.user_id + '"' + (isSelected ? ' selected' : '') + '>' + 
                escapeHtml(col.full_name + empCode + role) + '</option>';
    }
    select.innerHTML = html;
    if (!valExists) {
        select.value = '';
        syncProjectSelectForCollector('', false);
    }
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 === 'function') {
        jQuery(select).trigger('change.select2');
    }
    syncFilterUrl();
}

function filterCollectorTable() {
    var input = document.getElementById('collectorTableSearch');
    var filter = input.value.toLowerCase().trim();

    // 1. Portfolio rows
    var pRows = document.querySelectorAll('#collectorTable tbody tr.collector-row');
    pRows.forEach(function(row) {
        var text = row.innerText.toLowerCase();
        row.style.display = (text.indexOf(filter) > -1) ? '' : 'none';
    });

    // 2. Project rows
    var prRows = document.querySelectorAll('#projectMatrixTable tbody tr.project-matrix-row');
    prRows.forEach(function(row) {
        var text = row.innerText.toLowerCase();
        row.style.display = (text.indexOf(filter) > -1) ? '' : 'none';
    });

    // 3. Creator rows
    var crRows = document.querySelectorAll('#creatorMatrixTable tbody tr.creator-matrix-row');
    crRows.forEach(function(row) {
        var text = row.innerText.toLowerCase();
        row.style.display = (text.indexOf(filter) > -1) ? '' : 'none';
    });
}

function changeTrxLimit(val) {
    try {
        var url = new URL(window.location.href);
        url.searchParams.set('limit', val);
        url.searchParams.set('page', '1');
        var curMode = document.getElementById('viewModeInput') ? document.getElementById('viewModeInput').value : 'transactions';
        url.searchParams.set('view_mode', (curMode === 'all' ? 'all' : 'transactions'));
        url.hash = 'section-transactions';
        window.location.href = url.toString();
    } catch(e) {
        window.location.href = '?limit=' + encodeURIComponent(val) + '&view_mode=transactions&page=1#section-transactions';
    }
}

(function() {
    function initModuleScripts() {
        if (typeof jQuery === 'undefined' || typeof bootstrap === 'undefined') {
            setTimeout(initModuleScripts, 50);
            return;
        }

        // On page load, auto-detect view mode from URL params or URL hash
        try {
            var urlParams = new URLSearchParams(window.location.search);
            var paramViewMode = urlParams.get('view_mode');
            var paramPage = parseInt(urlParams.get('page'), 10);
            var hash = window.location.hash;

            if (paramViewMode && ['collectors', 'transactions', 'type_summary', 'all'].indexOf(paramViewMode) !== -1) {
                switchView(paramViewMode, false);
            } else if (paramPage && paramPage > 1) {
                switchView('transactions', false);
            } else if (hash === '#section-transactions') {
                switchView('transactions', false);
            } else if (hash === '#section-type-summary') {
                switchView('type_summary', false);
            } else if (hash === '#section-collectors') {
                switchView('collectors', false);
            }
        } catch(e) {}

        jQuery(function($) {
            // Initialize Select2 on Collector and Project dropdowns
            if (typeof $.fn.select2 === 'function') {
                $('#collectorSelect, #projectSelect').each(function() {
                    var $el = $(this);
                    if ($el.hasClass('select2-hidden-accessible')) {
                        return;
                    }
                    var placeholder = $el.data('placeholder') || 'Select option';
                    $el.select2({
                        width: '100%',
                        placeholder: placeholder,
                        allowClear: true
                    });
                });
            }

            // Auto-sync Project dropdown when Collector/Executive changes
            $('#collectorSelect').on('change', function() {
                syncProjectSelectForCollector($(this).val(), false);
                syncFilterUrl();
            });
            if ($('#collectorSelect').val()) {
                syncProjectSelectForCollector($('#collectorSelect').val(), true);
            }

            // Live-sync browser URL query params whenever any filter changes (request fires on Apply Filter)
            $('#cedFilterForm').on('change', 'select, input[type="date"]', function() {
                syncFilterUrl();
            });
            $('#cedFilterForm').on('input', 'input[name="search"]', function() {
                syncFilterUrl();
            });
            $('#projectSelect').on('change', function() {
                syncFilterUrl();
            });

            // Initialize any popovers or tooltips safely
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function(el) {
                return new bootstrap.Tooltip(el);
            });

            var popoverTriggers = [].slice.call(document.querySelectorAll('.cs-info-btn[data-cs-popover="1"]'));
            var activePopEl = null;

            function hideAllInfoPopovers(exceptEl) {
                popoverTriggers.forEach(function(el) {
                    if (el === exceptEl) return;
                    var inst = bootstrap.Popover.getInstance(el);
                    if (inst) inst.hide();
                    el.classList.remove('is-open');
                });
                if (!exceptEl) activePopEl = null;
            }

            popoverTriggers.forEach(function(el) {
                var pop = new bootstrap.Popover(el, {
                    container: 'body',
                    html: true,
                    sanitize: false,
                    trigger: 'manual'
                });
                el.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (activePopEl === el) {
                        pop.hide();
                        el.classList.remove('is-open');
                        activePopEl = null;
                    } else {
                        hideAllInfoPopovers(el);
                        pop.show();
                        el.classList.add('is-open');
                        activePopEl = el;
                    }
                });
                el.addEventListener('hidden.bs.popover', function() {
                    el.classList.remove('is-open');
                    if (activePopEl === el) activePopEl = null;
                });
            });

            if (popoverTriggers.length) {
                document.addEventListener('click', function(e) {
                    if (!activePopEl) return;
                    if (e.target.closest('.cs-info-btn') || e.target.closest('.cs-breakdown-popover')) {
                        return;
                    }
                    hideAllInfoPopovers(null);
                }, true);
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && activePopEl) {
                        hideAllInfoPopovers(null);
                    }
                });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initModuleScripts);
    } else {
        initModuleScripts();
    }
})();
</script>
