<?php
$base_url         = $GLOBALS['base_url'] ?? '';
$page_title       = $page_title ?? 'Land Central Report';
$viewMode         = $viewMode ?? 'split';
$rows             = $rows ?? [];
$summary          = $summary ?? [];
$filters          = $filters ?? [];
$pagination       = $pagination ?? [];
$projectsList     = $projectsList ?? [];
$dealsList        = $dealsList ?? [];
$xmCatalog        = $xmCatalog ?? [];
$xmCards          = $xmCards ?? [];
$xmGrand          = $xmGrand ?? [];
$xmRows           = $xmRows ?? [];
$xmFilteredTotals = $xmFilteredTotals ?? [];
$xmFilters        = $xmFilters ?? [];
$xmPagination     = $xmPagination ?? [];
$xmUsersList      = $xmUsersList ?? [];
$xmProjectsList   = $xmProjectsList ?? [];
$cbCatalog        = $cbCatalog ?? [];
$cbCards          = $cbCards ?? [];
$cbGrand          = $cbGrand ?? [];
$cbRows           = $cbRows ?? [];
$cbFilteredTotals = $cbFilteredTotals ?? [];
$cbFilters        = $cbFilters ?? [];
$cbPagination     = $cbPagination ?? [];
$cbProjectsList   = $cbProjectsList ?? [];

$cbQueryState = array_merge(['view_mode' => 'combined'], $cbFilters);
if (!empty($cbPagination['perPage']) && (string)$cbPagination['perPage'] !== '50') {
    $cbQueryState['cb_per_page'] = $cbPagination['perPage'];
}
if (!empty($cbPagination['currentPage']) && (int)$cbPagination['currentPage'] > 1) {
    $cbQueryState['cb_page'] = (int)$cbPagination['currentPage'];
}
$hasActiveCbFilters = !empty($cbFilters['cb_module'])
    || !empty($cbFilters['cb_user_id'])
    || !empty($cbFilters['cb_project_id'])
    || !empty($cbFilters['cb_status'])
    || !empty($cbFilters['cb_start_date'])
    || !empty($cbFilters['cb_end_date'])
    || !empty($cbFilters['cb_search']);

$combinedQueryState = array_merge($filters, $xmFilters);
if (!empty($pagination['perPage']) && (string)$pagination['perPage'] !== '50') {
    $combinedQueryState['per_page'] = $pagination['perPage'];
}
if (!empty($pagination['currentPage']) && (int)$pagination['currentPage'] > 1) {
    $combinedQueryState['page'] = (int)$pagination['currentPage'];
}
if (!empty($xmPagination['perPage']) && (string)$xmPagination['perPage'] !== '50') {
    $combinedQueryState['xm_per_page'] = $xmPagination['perPage'];
}
if (!empty($xmPagination['currentPage']) && (int)$xmPagination['currentPage'] > 1) {
    $combinedQueryState['xm_page'] = (int)$xmPagination['currentPage'];
}

$hasActiveXmFilters = !empty($xmFilters['xm_module'])
    || !empty($xmFilters['xm_user_id'])
    || !empty($xmFilters['xm_project_id'])
    || !empty($xmFilters['xm_status'])
    || !empty($xmFilters['xm_start_date'])
    || !empty($xmFilters['xm_end_date'])
    || !empty($xmFilters['xm_search']);

if (!function_exists('lprFmtMoney')) {
    function lprFmtMoney($val): string {
        return '&#2547; ' . number_format((float)$val, 2);
    }
}

if (!function_exists('lprFmtCompact')) {
    function lprFmtCompact($val): string {
        $v = (float)$val;
        if ($v >= 10000000) return '&#2547; ' . number_format($v / 10000000, 2) . ' Cr';
        if ($v >= 100000)   return '&#2547; ' . number_format($v / 100000, 2) . ' L';
        if ($v >= 1000)     return '&#2547; ' . number_format($v / 1000, 2) . ' K';
        return '&#2547; ' . number_format($v, 2);
    }
}

if (!function_exists('lprBuildUrl')) {
    function lprBuildUrl($base_url, $filters, $overrides = [], $path = '/con-land-purchase-report', $hash = ''): string {
        $params = array_merge($filters, $overrides);
        $clean  = [];
        foreach ($params as $k => $v) {
            if ($v !== '' && $v !== null) {
                $clean[$k] = $v;
            }
        }
        return $base_url . $path . (!empty($clean) ? '?' . http_build_query($clean) : '') . ($hash !== '' ? '#' . ltrim($hash, '#') : '');
    }
}

if (!function_exists('lprExternalHref')) {
    function lprExternalHref($base_url, ?string $link): string {
        $link = trim((string)$link);
        if ($link === '') return '#';
        if (preg_match('#^https?://#i', $link)) return $link;
        return rtrim($base_url, '/') . '/public/' . ltrim($link, '/');
    }
}

$totalValuation = (float)($summary['total_land_valuation'] ?? 0);
$totalReqAmt    = (float)($summary['total_requested_amount'] ?? 0);
$totalPaidAmt   = (float)($summary['total_paid_amount'] ?? 0);
$totalDueAmt    = (float)($summary['total_remaining_due'] ?? 0);
$totalPending   = (float)($summary['total_pending_pipeline'] ?? 0);
$paidPct        = $totalValuation > 0 ? min(100, round(((float)($summary['total_paid_land_price'] ?? 0) / $totalValuation) * 100, 1)) : 0;

$areaParts = [];
foreach (($summary['area_by_unit'] ?? []) as $unit => $areaVal) {
    $areaParts[] = number_format((float)$areaVal, 2) . ' ' . htmlspecialchars($unit);
}
$areaSummaryStr = !empty($areaParts) ? implode(' + ', $areaParts) : '0.00 Decimal';

$hasActiveFilters = !empty($filters['entry_source'])
    || !empty($filters['project_id'])
    || !empty($filters['land_acquisition_id'])
    || !empty($filters['requisition_type'])
    || !empty($filters['payment_status'])
    || !empty($filters['purchase_status'])
    || !empty($filters['start_date'])
    || !empty($filters['end_date'])
    || !empty($filters['search']);
?>

<style>
.lpr-kpi-card {
    border-radius: 12px;
    border: 1px solid rgba(148, 163, 184, 0.25);
    background: var(--clr-bg-card, #ffffff);
    overflow: hidden;
    position: relative;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.lpr-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08) !important;
}
.lpr-kpi-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    color: #64748b;
    margin-bottom: 4px;
    text-transform: uppercase;
}
.lpr-kpi-value {
    font-size: 21px;
    font-weight: 800;
    color: var(--clr-text-primary, #0f172a);
    line-height: 1.2;
}
.lpr-kpi-sub {
    font-size: 11.5px;
    color: #64748b;
}
.lpr-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}
.lpr-accent {
    height: 3px;
    width: 100%;
    position: absolute;
    bottom: 0;
    left: 0;
}
.lpr-table th {
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.02em;
    vertical-align: middle;
    white-space: nowrap;
}
.lpr-table thead th {
    background-color: #1e293b !important;
    color: #ffffff !important;
    border-color: #334155 !important;
}
.lpr-table td {
    font-size: 12px;
    vertical-align: top;
    padding: 10px 10px;
}
.lpr-stage-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    padding: 2px 6px;
    border-radius: 5px;
    background: rgba(241, 245, 249, 0.7);
    margin-bottom: 3px;
    font-size: 10.5px;
    line-height: 1.3;
}
.lpr-stage-row:last-child {
    margin-bottom: 0;
}
.lpr-stage-tag {
    font-weight: 700;
    color: #334155;
    min-width: 42px;
}
.lpr-exec-box {
    border: 1px solid rgba(148, 163, 184, 0.3);
    border-radius: 8px;
    padding: 7px 9px;
    background: rgba(248, 250, 252, 0.65);
    font-size: 11px;
    line-height: 1.4;
}
.lpr-mod-card {
    border-radius: 12px;
    border: 1.5px solid rgba(148, 163, 184, 0.28);
    background: var(--clr-bg-card, #ffffff);
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    text-decoration: none !important;
    color: inherit !important;
    display: block;
    position: relative;
    overflow: hidden;
}
.lpr-mod-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 22px rgba(15, 23, 42, 0.09) !important;
    border-color: #3b82f6;
}
.lpr-mod-card.is-active-mod {
    border: 2px solid #2563eb !important;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14) !important;
}
.lpr-mod-metric-box {
    border-radius: 8px;
    padding: 7px 10px;
    background: rgba(248, 250, 252, 0.9);
    border: 1px solid rgba(203, 213, 225, 0.55);
}
.lpr-mod-paid-box {
    border-radius: 8px;
    padding: 7px 10px;
    background: rgba(220, 252, 231, 0.55);
    border: 1px solid rgba(34, 197, 94, 0.35);
}
.lpr-section-divider {
    border-radius: 12px;
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #ffffff;
    padding: 14px 18px;
}
</style>

<div class="container-fluid">
    <!-- Page Header & Actions -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-3 page-header-breadcrumb">
        <div>
            <h4 class="page-title fw-bold mb-1">
                <i class="fa-solid fa-map-location-dot text-success me-2"></i><?= htmlspecialchars($page_title) ?>
            </h4>
            <p class="text-muted small mb-0">
                Complete Land Details &middot; Requisition Submitted By &middot; Multi-Stage Approvers &middot; Disbursed Payments &middot; Post-Payment Bayana, Deed &amp; Mutation Status
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0 flex-wrap no-print">
            <?php if ($viewMode === 'combined'): ?>
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbFilters, [], '/con-land-purchase-report/combined-export')) ?>"
                   class="btn btn-success btn-sm shadow-sm fw-semibold">
                    <i class="fa-solid fa-file-excel me-1"></i> Export Combined Excel
                </a>
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbFilters, ['section' => 'combined', 'cb_per_page' => 'all'], '/con-land-purchase-report/print')) ?>"
                   target="_blank"
                   class="btn btn-dark btn-sm shadow-sm fw-semibold">
                    <i class="fa-solid fa-print me-1"></i> Print All Combined (<?= (int)($cbPagination['totalRecords'] ?? count($cbRows)) ?>)
                </a>
            <?php else: ?>
                <a href="#crossModuleSection" class="btn btn-primary btn-sm shadow-sm fw-semibold">
                    <i class="fa-solid fa-layer-group me-1"></i> Other Modules Audit (<?= (int)($xmGrand['total_count'] ?? 0) ?>)
                </a>
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, [], '/con-land-purchase-report/export')) ?>"
                   class="btn btn-success btn-sm shadow-sm fw-semibold">
                    <i class="fa-solid fa-file-excel me-1"></i> Export Land Excel
                </a>
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['section' => 'all', 'per_page' => ($pagination['perPage'] ?? 50), 'page' => ($pagination['currentPage'] ?? 1)], '/con-land-purchase-report/print')) ?>"
                   target="_blank"
                   class="btn btn-outline-dark btn-sm shadow-sm fw-semibold">
                    <i class="fa-solid fa-print me-1"></i> Print Central Report
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Top View Mode Switcher: Detailed Split View vs. All Combined History (Land + Other Expenses in One Table) -->
    <div class="card border-0 shadow-sm mb-3 no-print">
        <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['view_mode' => 'split'])) ?>"
                   class="btn btn-sm fw-semibold <?= ($viewMode !== 'combined') ? 'btn-dark' : 'btn-outline-dark' ?>">
                    <i class="fa-solid fa-table-columns me-1"></i>
                    Detailed View (Land Portfolio + Other Modules)
                </a>
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined'])) ?>"
                   class="btn btn-sm fw-semibold <?= ($viewMode === 'combined') ? 'btn-primary shadow-sm' : 'btn-outline-primary' ?>">
                    <i class="fa-solid fa-layer-group me-1"></i>
                    All Combined History (Land Payment + Other Expenses &middot; <?= (int)($cbGrand['total_count'] ?? 0) ?>)
                </a>
            </div>
            <div class="small text-muted">
                <?php if ($viewMode === 'combined'): ?>
                    <i class="fa-solid fa-circle-info text-primary me-1"></i>
                    Showing <strong>Land Acquisition Payment History + Other Expense Request History</strong> together in one table &mdash; ready for single unified print.
                <?php else: ?>
                    <i class="fa-solid fa-circle-info text-success me-1"></i>
                    Switch to <strong>All Combined History</strong> to view &amp; print Land + Other Expense rows together in one master ledger.
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($viewMode === 'combined'): ?>
        <?php
        $activeCbMod = (string)($cbFilters['cb_module'] ?? '');
        $cbColorMap = [
            'primary'   => ['bg' => 'bg-primary-subtle',   'text' => 'text-primary',   'bar' => 'bg-primary'],
            'info'      => ['bg' => 'bg-info-subtle',      'text' => 'text-info',      'bar' => 'bg-info'],
            'warning'   => ['bg' => 'bg-warning-subtle',   'text' => 'text-warning',   'bar' => 'bg-warning'],
            'success'   => ['bg' => 'bg-success-subtle',   'text' => 'text-success',   'bar' => 'bg-success'],
            'secondary' => ['bg' => 'bg-secondary-subtle', 'text' => 'text-secondary', 'bar' => 'bg-secondary'],
            'dark'      => ['bg' => 'bg-dark-subtle',      'text' => 'text-dark',      'bar' => 'bg-dark'],
        ];
        ?>
        <!-- Combined All-History Module Summary Cards (Land Acquisition + All Other Expense Modules) -->
        <div class="row g-3 mb-3">
            <!-- Master Grand Card -->
            <div class="col-xl col-md-6">
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_module' => '', 'cb_page' => 1])) ?>"
                   class="lpr-mod-card shadow-sm h-100 <?= ($activeCbMod === '') ? 'is-active-mod' : '' ?>">
                    <div class="p-3">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <span class="badge bg-dark" style="font-size:9.5px;">ALL COMBINED</span>
                                <div class="fw-bold text-dark mt-1" style="font-size:13.5px;">Land + All Other Modules</div>
                            </div>
                            <div class="lpr-kpi-icon bg-dark-subtle text-dark" style="width:34px;height:34px;font-size:15px;">
                                <i class="fa-solid fa-layer-group"></i>
                            </div>
                        </div>
                        <div class="lpr-mod-metric-box mb-2">
                            <div class="text-muted fw-bold" style="font-size:10px;">TOTAL REQ (<?= (int)($cbGrand['total_count'] ?? 0) ?>)</div>
                            <div class="fw-bold text-dark" style="font-size:14.5px;"><?= lprFmtMoney($cbGrand['gross_requested_amount'] ?? 0) ?></div>
                            <div class="text-muted" style="font-size:10px;">Valid: <strong class="text-primary"><?= lprFmtCompact($cbGrand['active_requested_amount'] ?? 0) ?></strong></div>
                        </div>
                        <div class="lpr-mod-paid-box">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-success fw-bold" style="font-size:10px;">TOTAL PAID</span>
                                <span class="badge bg-success" style="font-size:9px;"><?= (int)($cbGrand['paid_count'] ?? 0) ?></span>
                            </div>
                            <div class="fw-bold text-success" style="font-size:15px;"><?= lprFmtMoney($cbGrand['paid_amount'] ?? 0) ?></div>
                        </div>
                    </div>
                    <div class="lpr-accent bg-dark"></div>
                </a>
            </div>

            <?php foreach ($cbCards as $cKey => $cCard): ?>
                <?php
                $ccStyle = $cbColorMap[$cCard['color'] ?? 'primary'] ?? $cbColorMap['primary'];
                $isActC  = ($activeCbMod === $cKey);
                ?>
                <div class="col-xl col-md-6">
                    <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_module' => $cKey, 'cb_page' => 1])) ?>"
                       class="lpr-mod-card shadow-sm h-100 <?= $isActC ? 'is-active-mod' : '' ?>">
                        <div class="p-3">
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <div class="pe-1">
                                    <span class="badge <?= $ccStyle['bg'] ?> <?= $ccStyle['text'] ?> border" style="font-size:9.5px;">
                                        <?= htmlspecialchars(strtoupper($cCard['short_name'] ?? $cCard['name'])) ?>
                                    </span>
                                    <div class="fw-bold text-dark mt-1" style="font-size:13px;line-height:1.2;">
                                        <?= htmlspecialchars($cCard['name']) ?>
                                    </div>
                                </div>
                                <div class="lpr-kpi-icon <?= $ccStyle['bg'] ?> <?= $ccStyle['text'] ?>" style="width:34px;height:34px;font-size:15px;">
                                    <i class="fa-solid <?= htmlspecialchars($cCard['icon'] ?? 'fa-folder') ?>"></i>
                                </div>
                            </div>
                            <div class="lpr-mod-metric-box mb-2">
                                <div class="text-muted fw-bold" style="font-size:10px;">TOTAL REQ (<?= (int)$cCard['total_count'] ?>)</div>
                                <div class="fw-bold text-dark" style="font-size:14.5px;"><?= lprFmtMoney($cCard['gross_requested_amount']) ?></div>
                                <div class="text-muted" style="font-size:10px;">Valid: <strong class="text-primary"><?= lprFmtCompact($cCard['active_requested_amount']) ?></strong></div>
                            </div>
                            <div class="lpr-mod-paid-box">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-success fw-bold" style="font-size:10px;">TOTAL PAID</span>
                                    <span class="badge bg-success" style="font-size:9px;"><?= (int)$cCard['paid_count'] ?></span>
                                </div>
                                <div class="fw-bold text-success" style="font-size:15px;"><?= lprFmtMoney($cCard['paid_amount']) ?></div>
                            </div>
                        </div>
                        <div class="lpr-accent <?= $ccStyle['bar'] ?>"></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Combined Quick Filter Pills -->
        <div class="d-flex align-items-center gap-2 mb-2 flex-wrap no-print">
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_status' => '', 'cb_page' => 1])) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= empty($cbFilters['cb_status']) ? 'btn-primary' : 'btn-outline-secondary' ?>">
                All Combined (<?= (int)($cbFilteredTotals['total_count'] ?? count($cbRows)) ?>)
            </a>
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_status' => 'paid', 'cb_page' => 1])) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($cbFilters['cb_status'] ?? '') === 'paid') ? 'btn-success' : 'btn-outline-success' ?>">
                <i class="fa-solid fa-circle-check me-1"></i> Paid / Disbursed
            </a>
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_status' => 'approved_unpaid', 'cb_page' => 1])) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($cbFilters['cb_status'] ?? '') === 'approved_unpaid') ? 'btn-primary' : 'btn-outline-primary' ?>">
                <i class="fa-solid fa-wallet me-1"></i> Approved — Unpaid
            </a>
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_status' => 'pending', 'cb_page' => 1])) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($cbFilters['cb_status'] ?? '') === 'pending') ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">
                <i class="fa-solid fa-clock me-1"></i> Pending / In Review
            </a>
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_status' => 'rejected', 'cb_page' => 1])) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($cbFilters['cb_status'] ?? '') === 'rejected') ? 'btn-danger' : 'btn-outline-danger' ?>">
                <i class="fa-solid fa-circle-xmark me-1"></i> Rejected
            </a>
        </div>

        <!-- Combined Filter Bar -->
        <div class="card border-0 shadow-sm mb-3 no-print">
            <div class="card-body p-3">
                <form method="GET" action="<?= $base_url ?>/con-land-purchase-report">
                    <input type="hidden" name="view_mode" value="combined">
                    <div class="row g-2 align-items-end">
                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Module</label>
                            <select name="cb_module" class="form-select form-select-sm">
                                <option value="">All Combined (Land + Other)</option>
                                <option value="all_other" <?= (($cbFilters['cb_module'] ?? '') === 'all_other') ? 'selected' : '' ?>>All Other Modules Only</option>
                                <?php foreach ($cbCatalog as $mKey => $mMeta): ?>
                                    <option value="<?= htmlspecialchars($mKey) ?>" <?= (($cbFilters['cb_module'] ?? '') === $mKey) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($mMeta['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Requested By</label>
                            <select name="cb_user_id" class="form-select form-select-sm">
                                <option value="">All Land Manager Users</option>
                                <?php foreach ($xmUsersList as $lmu): ?>
                                    <option value="<?= (int)$lmu['id'] ?>" <?= ((string)($cbFilters['cb_user_id'] ?? '') === (string)$lmu['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lmu['full_name'] . ($lmu['is_primary_land_manager'] ? ' (Primary)' : ' (Secondary)')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Project</label>
                            <select name="cb_project_id" class="form-select form-select-sm">
                                <option value="">All Projects / Office</option>
                                <option value="none" <?= (($cbFilters['cb_project_id'] ?? '') === 'none') ? 'selected' : '' ?>>-- Office / Unlinked --</option>
                                <?php foreach ($cbProjectsList as $cp): ?>
                                    <option value="<?= (int)$cp['id'] ?>" <?= ((string)($cbFilters['cb_project_id'] ?? '') === (string)$cp['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cp['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Status</label>
                            <select name="cb_status" class="form-select form-select-sm">
                                <option value="">All Statuses</option>
                                <option value="paid" <?= (($cbFilters['cb_status'] ?? '') === 'paid') ? 'selected' : '' ?>>Paid / Disbursed</option>
                                <option value="approved_unpaid" <?= (($cbFilters['cb_status'] ?? '') === 'approved_unpaid') ? 'selected' : '' ?>>Approved (Unpaid)</option>
                                <option value="pending" <?= (($cbFilters['cb_status'] ?? '') === 'pending') ? 'selected' : '' ?>>Pending / In Review</option>
                                <option value="rejected" <?= (($cbFilters['cb_status'] ?? '') === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Date Basis</label>
                            <select name="cb_date_type" class="form-select form-select-sm">
                                <option value="req_date" <?= (($cbFilters['cb_date_type'] ?? 'req_date') === 'req_date') ? 'selected' : '' ?>>Requisition Date</option>
                                <option value="paid_date" <?= (($cbFilters['cb_date_type'] ?? '') === 'paid_date') ? 'selected' : '' ?>>Disbursement Date</option>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">From Date</label>
                            <input type="date" name="cb_start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($cbFilters['cb_start_date'] ?? '') ?>">
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">To Date</label>
                            <input type="date" name="cb_end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($cbFilters['cb_end_date'] ?? '') ?>">
                        </div>

                        <div class="col-xl-5 col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">Search All Combined Records</label>
                            <input type="text" name="cb_search" class="form-control form-control-sm"
                                   placeholder="Search Landowner, Project, Req #, Purpose, Deed, Voucher, Requester..."
                                   value="<?= htmlspecialchars($cbFilters['cb_search'] ?? '') ?>">
                        </div>

                        <div class="col-xl-2 col-md-3">
                            <label class="form-label small fw-bold text-muted mb-1">Rows</label>
                            <select name="cb_per_page" class="form-select form-select-sm">
                                <?php foreach ([25, 50, 100, 250, 'all'] as $cpp): ?>
                                    <option value="<?= $cpp ?>" <?= ((string)($cbPagination['perPage'] ?? 50) === (string)$cpp) ? 'selected' : '' ?>>
                                        <?= $cpp === 'all' ? 'All' : $cpp ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-3 col-md-3 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                <i class="fa-solid fa-magnifying-glass me-1"></i> Apply
                            </button>
                            <?php if ($hasActiveCbFilters): ?>
                                <a href="<?= $base_url ?>/con-land-purchase-report?view_mode=combined" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Unified Combined Master Table (Land Acquisition Payment History + Other Expense Request History) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="fw-bold text-dark" style="font-size:13.5px;">
                    <i class="fa-solid fa-layer-group text-primary me-1"></i>
                    Unified Master History — Land Acquisition Payments &amp; All Other Expense Requisitions
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="small text-muted">
                        Showing <strong><?= (int)($cbPagination['startRecord'] ?? 0) ?>–<?= (int)($cbPagination['endRecord'] ?? 0) ?></strong>
                        of <strong><?= (int)($cbPagination['totalRecords'] ?? 0) ?></strong> records
                    </span>
                    <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbFilters, ['section' => 'combined', 'cb_per_page' => 'all'], '/con-land-purchase-report/print')) ?>"
                       target="_blank"
                       class="btn btn-xs btn-outline-dark py-1 px-2 fw-semibold no-print" style="font-size:11px;">
                        <i class="fa-solid fa-print me-1"></i>Print All Matching (<?= (int)($cbPagination['totalRecords'] ?? 0) ?>)
                    </a>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover lpr-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:42px;">SL</th>
                                <th style="min-width:145px;">Module &amp; Req No</th>
                                <th style="min-width:175px;">Requested By &amp; When</th>
                                <th style="min-width:240px;">Project / Landowner &amp; Purpose</th>
                                <th style="min-width:215px;">Approval Chain (Who &amp; When)</th>
                                <th class="text-end" style="min-width:145px;">Req / App / Paid</th>
                                <th style="min-width:195px;">Disbursement &amp; Voucher</th>
                                <th class="text-center no-print" style="width:60px;">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cbRows)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-folder-open fa-2x mb-2 opacity-50"></i>
                                        <div class="fw-semibold">No combined records matched your filter criteria.</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php
                                $cbSl = (int)($cbPagination['offset'] ?? 0) + 1;
                                $renderCbStage = static function (array $stage): string {
                                    $st = strtolower((string)($stage['status'] ?? 'pending'));
                                    if ($st === 'not_required' || $st === 'n/a') return '';
                                    if ($st === 'approved') {
                                        $cls = 'bg-success-subtle text-success border border-success-subtle';
                                        $txt = 'Approved';
                                    } elseif ($st === 'rejected') {
                                        $cls = 'bg-danger-subtle text-danger border border-danger-subtle';
                                        $txt = 'Rejected';
                                    } elseif ($st === 'bypassed') {
                                        $cls = 'bg-info-subtle text-info border border-info-subtle';
                                        $txt = 'Mgmt Override';
                                    } elseif ($st === 'historical') {
                                        $cls = 'bg-dark text-white';
                                        $txt = 'CSV Backlog';
                                    } else {
                                        $cls = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                                        $txt = 'Pending';
                                    }
                                    $who  = !empty($stage['by']) ? htmlspecialchars($stage['by']) : '';
                                    $when = !empty($stage['at']) && strpos((string)$stage['at'], '0000-00-00') === false ? date('d M y, h:i A', strtotime($stage['at'])) : '';
                                    $rightHtml = '<span class="badge ' . $cls . '" style="font-size:9.5px;">' . $txt . '</span>';
                                    if ($who !== '' || $when !== '') {
                                        $rightHtml = '<div class="text-end">' . $rightHtml
                                            . ($who !== '' ? '<div class="text-dark fw-semibold" style="font-size:10px;">' . $who . '</div>' : '')
                                            . ($when !== '' ? '<div class="text-muted" style="font-size:9.5px;">' . htmlspecialchars($when) . '</div>' : '')
                                            . '</div>';
                                    }
                                    return '<div class="lpr-stage-row">'
                                        . '<span class="lpr-stage-tag" style="min-width:66px;">' . htmlspecialchars($stage['stage'] ?? 'Stage') . '</span>'
                                        . $rightHtml
                                        . '</div>';
                                };
                                ?>
                                <?php foreach ($cbRows as $cr): ?>
                                    <?php
                                    $mCol      = $cbColorMap[$cr['module_color'] ?? 'primary'] ?? $cbColorMap['primary'];
                                    $isPaidRow = !empty($cr['is_paid']);
                                    $isRejRow  = (($cr['norm_status'] ?? '') === 'rejected');
                                    $isLandRow = (($cr['module_key'] ?? '') === 'land_fund_requisitions');
                                    ?>
                                    <tr class="<?= $isRejRow ? 'table-danger bg-opacity-10' : ($isLandRow ? 'bg-success-subtle bg-opacity-10' : '') ?>">
                                        <td class="text-center text-muted fw-semibold"><?= $cbSl++ ?></td>

                                        <!-- Module & Req No -->
                                        <td>
                                            <span class="badge <?= $mCol['bg'] ?> <?= $mCol['text'] ?> border mb-1" style="font-size:10px;">
                                                <i class="fa-solid <?= htmlspecialchars($cr['module_icon'] ?? 'fa-folder') ?> me-1"></i>
                                                <?= htmlspecialchars($cr['module_short_name']) ?>
                                            </span>
                                            <div class="fw-bold text-dark" style="font-size:13px;">
                                                <?= htmlspecialchars($cr['ref_code']) ?>
                                            </div>
                                            <?php if (!empty($cr['is_csv_backlog'])): ?>
                                                <span class="badge bg-dark text-white" style="font-size:9px;"><i class="fa-solid fa-file-csv me-1"></i>CSV Backlog</span>
                                            <?php endif; ?>
                                            <?php if (!empty($cr['category_label'])): ?>
                                                <div class="text-muted mt-1" style="font-size:10.5px;">
                                                    <?= htmlspecialchars($cr['category_label']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Requested By & Exact Date/Time -->
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($cr['requester_name']) ?></div>
                                            <div class="mt-1">
                                                <span class="badge <?= !empty($cr['is_primary_land_manager']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' ?>" style="font-size:9.5px;">
                                                    <?= htmlspecialchars($cr['land_role_badge']) ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($cr['created_at'])): ?>
                                                <div class="text-dark mt-1 pt-1 border-top" style="font-size:10.5px;">
                                                    <i class="fa-regular fa-clock text-primary me-1"></i>
                                                    <strong><?= date('d M Y', strtotime($cr['created_at'])) ?></strong>
                                                    <span class="text-muted"><?= date('h:i A', strtotime($cr['created_at'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Project / Landowner & Purpose -->
                                        <td>
                                            <div class="d-flex flex-wrap gap-1 mb-1">
                                                <?php if (!empty($cr['project_name'])): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10px;">
                                                        <i class="fa-solid fa-building me-1"></i><?= htmlspecialchars($cr['project_name']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($cr['branch_name'])): ?>
                                                    <span class="badge bg-light text-dark border" style="font-size:10px;">
                                                        <i class="fa-solid fa-location-dot me-1"></i><?= htmlspecialchars($cr['branch_name']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($cr['dept_name'])): ?>
                                                    <span class="badge bg-secondary-subtle text-secondary border" style="font-size:10px;">
                                                        <?= htmlspecialchars($cr['dept_name']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-dark" style="font-size:11.5px;line-height:1.4;">
                                                <?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ' ', trim((string)$cr['purpose'])) ?: '—', 0, 180, '...')) ?>
                                            </div>
                                            <?php if (!empty($cr['extra_note'])): ?>
                                                <div class="text-success fw-semibold mt-1" style="font-size:10.5px;">
                                                    <i class="fa-solid fa-circle-check me-1"></i><?= htmlspecialchars(mb_strimwidth($cr['extra_note'], 0, 110, '...')) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Approval Chain -->
                                        <td>
                                            <?php foreach (($cr['approval_stages'] ?? []) as $stObj): ?>
                                                <?= $renderCbStage($stObj) ?>
                                            <?php endforeach; ?>
                                        </td>

                                        <!-- Requested / Approved / Paid -->
                                        <td class="text-end">
                                            <div class="text-muted" style="font-size:10px;">Requested</div>
                                            <div class="fw-bold <?= $isRejRow ? 'text-decoration-line-through text-danger' : 'text-dark' ?>">
                                                <?= lprFmtMoney($cr['requested_amount'] ?? 0) ?>
                                            </div>
                                            <?php if ((float)($cr['approved_amount'] ?? 0) > 0 && !$isRejRow): ?>
                                                <div class="text-muted mt-1" style="font-size:10px;">Approved</div>
                                                <div class="fw-semibold text-primary"><?= lprFmtMoney($cr['approved_amount']) ?></div>
                                            <?php endif; ?>
                                            <div class="text-muted mt-1" style="font-size:10px;">Disbursed (Paid)</div>
                                            <div class="fw-bold <?= $isPaidRow ? 'text-success' : 'text-muted' ?>">
                                                <?= lprFmtMoney($cr['paid_amount'] ?? 0) ?>
                                            </div>
                                        </td>

                                        <!-- Disbursement Details -->
                                        <td>
                                            <div class="mb-1">
                                                <span class="badge bg-<?= htmlspecialchars($cr['status_badge'] ?? 'secondary') ?>" style="font-size:10px;">
                                                    <?= htmlspecialchars($cr['status_label'] ?? 'Pending') ?>
                                                </span>
                                            </div>
                                            <?php if ($isPaidRow): ?>
                                                <div style="font-size:11px;">
                                                    <span class="text-muted">Paid By:</span>
                                                    <strong class="text-dark"><?= htmlspecialchars($cr['paid_by_name'] ?: 'Accounts') ?></strong>
                                                </div>
                                                <?php if (!empty($cr['paid_at'])): ?>
                                                    <div class="text-dark" style="font-size:10.5px;">
                                                        <i class="fa-regular fa-calendar-check text-success me-1"></i>
                                                        <?= date('d M Y, h:i A', strtotime($cr['paid_at'])) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($cr['payment_method'])): ?>
                                                    <div class="text-muted" style="font-size:10.5px;">
                                                        Method: <strong class="text-dark"><?= htmlspecialchars($cr['payment_method']) ?></strong>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($cr['transaction_no'])): ?>
                                                    <div class="text-muted" style="font-size:10px;">
                                                        Ref: <code><?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ', ', trim((string)$cr['transaction_no'])), 0, 34, '...')) ?></code>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($cr['journal_number'])): ?>
                                                    <div class="text-primary fw-semibold" style="font-size:10.5px;">
                                                        Voucher: <?= htmlspecialchars($cr['journal_number']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="mt-1 d-flex flex-wrap gap-1 no-print">
                                                    <a href="<?= $base_url ?>/print-debit-voucher?module=<?= urlencode($cr['voucher_module']) ?>&id=<?= (int)$cr['record_id'] ?>"
                                                       target="_blank"
                                                       class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none" style="font-size:9.5px;">
                                                        <i class="fa-solid fa-file-invoice-dollar me-1"></i>Voucher
                                                    </a>
                                                </div>
                                            <?php elseif ($isRejRow): ?>
                                                <div class="text-danger small">Rejected</div>
                                            <?php else: ?>
                                                <div class="text-muted small">Pending Approval / Payout</div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- 360° Modal Trigger -->
                                        <td class="text-center no-print">
                                            <?php if ($isLandRow && !empty($cr['la_id'])): ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-success btn-lpr-details"
                                                        data-la-id="<?= (int)$cr['la_id'] ?>"
                                                        title="View Land Deal, Approvals &amp; Deed Details">
                                                    <i class="fa-solid fa-eye"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-dark btn-xm-details"
                                                        data-xm-module="<?= htmlspecialchars($cr['module_key']) ?>"
                                                        data-xm-id="<?= (int)$cr['record_id'] ?>"
                                                        title="View Requisition, Approvals &amp; Disbursement Timeline">
                                                    <i class="fa-solid fa-eye"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($cbRows)): ?>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="5" class="text-end">
                                        COMBINED FILTERED TOTALS (<?= number_format((int)($cbFilteredTotals['total_count'] ?? 0)) ?> Records &middot; Paid: <?= number_format((int)($cbFilteredTotals['paid_count'] ?? 0)) ?> &middot; Rejected: <?= number_format((int)($cbFilteredTotals['rejected_count'] ?? 0)) ?>):
                                    </td>
                                    <td class="text-end">
                                        <div class="small text-muted fw-normal">Gross: <?= lprFmtMoney($cbFilteredTotals['gross_requested_amount'] ?? 0) ?></div>
                                        <div class="text-primary">Valid: <?= lprFmtMoney($cbFilteredTotals['active_requested_amount'] ?? 0) ?></div>
                                        <div class="text-success">Paid: <?= lprFmtMoney($cbFilteredTotals['paid_amount'] ?? 0) ?></div>
                                    </td>
                                    <td colspan="2" class="small">
                                        <div><span class="text-primary">Approved Unpaid:</span> <strong><?= lprFmtMoney($cbFilteredTotals['approved_unpaid_amount'] ?? 0) ?></strong></div>
                                        <div><span class="text-warning-emphasis">Pending:</span> <strong><?= lprFmtMoney($cbFilteredTotals['pending_amount'] ?? 0) ?></strong></div>
                                        <div><span class="text-danger">Rejected:</span> <strong><?= lprFmtMoney($cbFilteredTotals['rejected_amount'] ?? 0) ?></strong></div>
                                    </td>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <?php if (($cbPagination['totalPages'] ?? 1) > 1): ?>
                <div class="card-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
                    <div class="small text-muted">
                        Page <strong><?= (int)$cbPagination['currentPage'] ?></strong> of <strong><?= (int)$cbPagination['totalPages'] ?></strong>
                    </div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <?php
                            $cCurr = (int)$cbPagination['currentPage'];
                            $cTot  = (int)$cbPagination['totalPages'];
                            $cPp   = $cbPagination['perPage'] ?? 50;
                            ?>
                            <li class="page-item <?= $cCurr <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_per_page' => $cPp, 'cb_page' => max(1, $cCurr - 1)])) ?>">Prev</a>
                            </li>
                            <?php for ($cp = max(1, $cCurr - 2); $cp <= min($cTot, $cCurr + 2); $cp++): ?>
                                <li class="page-item <?= $cp === $cCurr ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_per_page' => $cPp, 'cb_page' => $cp])) ?>"><?= $cp ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $cCurr >= $cTot ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $cbQueryState, ['view_mode' => 'combined', 'cb_per_page' => $cPp, 'cb_page' => min($cTot, $cCurr + 1)])) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>

    <!-- KPI Summary Cards -->
    <div class="row  mb-3">
        <!-- 1. Land Deals & Post-Payment Purchase Progress -->
        <div class="col-xl-3 col-md-6">
            <div class="card lpr-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="lpr-kpi-label">Land Deals &amp; Purchase Status</div>
                        <div class="lpr-kpi-value">
                            <?= number_format((int)($summary['total_deals'] ?? 0)) ?> <span class="fs-6 fw-semibold text-muted">Deals</span>
                        </div>
                        <div class="lpr-kpi-sub mt-1">
                            Area: <strong><?= $areaSummaryStr ?></strong>
                        </div>
                        <div class="lpr-kpi-sub mt-1">
                            <span class="text-success fw-bold">Reg: <?= (int)($summary['registered_deals'] ?? 0) ?></span> &middot;
                            <span class="text-info fw-bold">Bayana: <?= (int)($summary['bayana_only_deals'] ?? 0) ?></span> &middot;
                            <span class="text-secondary fw-semibold">Selected: <?= (int)($summary['selected_only_deals'] ?? 0) ?></span>
                        </div>
                    </div>
                    <div class="lpr-kpi-icon bg-primary-subtle text-primary">
                        <i class="fa-solid fa-landmark"></i>
                    </div>
                </div>
                <div class="lpr-accent bg-primary"></div>
            </div>
        </div>

        <!-- 2. Agreed Land Valuation -->
        <div class="col-xl-3 col-md-6">
            <div class="card lpr-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="lpr-kpi-label">Agreed Land Valuation</div>
                        <div class="lpr-kpi-value"><?= lprFmtCompact($totalValuation) ?></div>
                        <div class="lpr-kpi-sub mt-1"><?= lprFmtMoney($totalValuation) ?></div>
                        <div class="lpr-kpi-sub mt-1">
                            Requisitioned (<?= (int)($summary['total_requisitions'] ?? 0) ?>): <strong><?= lprFmtCompact($totalReqAmt) ?></strong>
                        </div>
                    </div>
                    <div class="lpr-kpi-icon bg-info-subtle text-info">
                        <i class="fa-solid fa-scale-balanced"></i>
                    </div>
                </div>
                <div class="lpr-accent bg-info"></div>
            </div>
        </div>

        <!-- 3. Total Paid / Disbursed -->
        <div class="col-xl-3 col-md-6">
            <div class="card lpr-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="lpr-kpi-label">Total Paid by Accounts</div>
                        <div class="lpr-kpi-value text-success"><?= lprFmtCompact($totalPaidAmt) ?></div>
                        <div class="lpr-kpi-sub mt-1">
                            <?= lprFmtMoney($totalPaidAmt) ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1"><?= $paidPct ?>%</span>
                        </div>
                        <div class="lpr-kpi-sub mt-1">
                            Land: <strong><?= lprFmtCompact($summary['total_paid_land_price'] ?? 0) ?></strong> &middot;
                            Extra: <strong><?= lprFmtCompact($summary['total_paid_extra_cost'] ?? 0) ?></strong>
                        </div>
                    </div>
                    <div class="lpr-kpi-icon bg-success-subtle text-success">
                        <i class="fa-solid fa-money-check-dollar"></i>
                    </div>
                </div>
                <div class="lpr-accent bg-success"></div>
            </div>
        </div>

        <!-- 4. Remaining Land Due & Approval Pipeline -->
        <div class="col-xl-3 col-md-6">
            <div class="card lpr-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="lpr-kpi-label">Remaining Land Price Due</div>
                        <div class="lpr-kpi-value text-danger"><?= lprFmtCompact($totalDueAmt) ?></div>
                        <div class="lpr-kpi-sub mt-1"><?= lprFmtMoney($totalDueAmt) ?></div>
                        <div class="lpr-kpi-sub mt-1">
                            In Approval/Payout (<?= (int)($summary['pending_requisitions'] ?? 0) ?>): <strong class="text-warning"><?= lprFmtCompact($totalPending) ?></strong>
                        </div>
                    </div>
                    <div class="lpr-kpi-icon bg-danger-subtle text-danger">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>
                <div class="lpr-accent bg-danger"></div>
            </div>
        </div>
    </div>

    <!-- Quick Filter Pills -->
    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap no-print">
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['entry_source' => '', 'payment_status' => '', 'purchase_status' => '', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (empty($filters['entry_source']) && empty($filters['payment_status']) && empty($filters['purchase_status'])) ? 'btn-primary' : 'btn-outline-secondary' ?>">
            All Records (<?= (int)($pagination['totalRecords'] ?? count($rows)) ?>)
        </a>
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['entry_source' => 'erp', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['entry_source'] ?? '') === 'erp') ? 'btn-primary' : 'btn-outline-primary' ?>">
            <i class="fa-solid fa-desktop me-1"></i> Live ERP Entries
        </a>
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['entry_source' => 'csv', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['entry_source'] ?? '') === 'csv') ? 'btn-dark text-white' : 'btn-outline-dark' ?>">
            <i class="fa-solid fa-file-csv me-1"></i> Backlog CSV Uploaded
        </a>
        <span class="text-muted mx-1">|</span>
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['payment_status' => 'paid', 'purchase_status' => '', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['payment_status'] ?? '') === 'paid' && empty($filters['purchase_status'])) ? 'btn-success' : 'btn-outline-success' ?>">
            <i class="fa-solid fa-circle-check me-1"></i> Paid / Disbursed
        </a>
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['payment_status' => 'pending_approval', 'purchase_status' => '', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['payment_status'] ?? '') === 'pending_approval') ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">
            <i class="fa-solid fa-user-check me-1"></i> Pending Approval
        </a>
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['payment_status' => 'pending_accounts', 'purchase_status' => '', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['payment_status'] ?? '') === 'pending_accounts') ? 'btn-info text-white' : 'btn-outline-info' ?>">
            <i class="fa-solid fa-wallet me-1"></i> Ready for Accounts Payout
        </a>
        <span class="text-muted mx-1">|</span>
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['purchase_status' => 'registered', 'payment_status' => '', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['purchase_status'] ?? '') === 'registered') ? 'btn-success' : 'btn-outline-success' ?>">
            <i class="fa-solid fa-file-signature me-1"></i> Purchased &amp; Deed Registered
        </a>
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['purchase_status' => 'bayana_only', 'payment_status' => '', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['purchase_status'] ?? '') === 'bayana_only') ? 'btn-info text-white' : 'btn-outline-info' ?>">
            <i class="fa-solid fa-handshake me-1"></i> Bayana Done (Deed Pending)
        </a>
        <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['purchase_status' => 'paid_pending_deed', 'payment_status' => '', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['purchase_status'] ?? '') === 'paid_pending_deed') ? 'btn-danger' : 'btn-outline-danger' ?>">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> Paid — Deed Pending
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-3 no-print">
        <div class="card-body p-3">
            <form method="GET" action="<?= $base_url ?>/con-land-purchase-report" id="lprFilterForm">
                <?php foreach ($xmFilters as $xmk => $xmv): ?>
                    <?php if ($xmv !== '' && $xmv !== null && !($xmk === 'xm_date_type' && $xmv === 'req_date')): ?>
                        <input type="hidden" name="<?= htmlspecialchars($xmk) ?>" value="<?= htmlspecialchars((string)$xmv) ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class="row g-2 align-items-end">
                    <div class="col-xl-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Data Source</label>
                        <select name="entry_source" class="form-select form-select-sm">
                            <option value="">All Sources (ERP &amp; CSV)</option>
                            <option value="erp" <?= (($filters['entry_source'] ?? '') === 'erp') ? 'selected' : '' ?>>Live ERP Entry</option>
                            <option value="csv" <?= (($filters['entry_source'] ?? '') === 'csv') ? 'selected' : '' ?>>Backlog (CSV Uploaded)</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Project</label>
                        <select name="project_id" class="form-select form-select-sm">
                            <option value="">All Projects</option>
                            <option value="tentative" <?= (($filters['project_id'] ?? '') === 'tentative') ? 'selected' : '' ?>>-- Tentative / Unlinked Deals --</option>
                            <?php foreach ($projectsList as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" <?= ((string)($filters['project_id'] ?? '') === (string)$p['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Land Deal / Landowner</label>
                        <select name="land_acquisition_id" class="form-select form-select-sm">
                            <option value="">All Land Deals &amp; Owners</option>
                            <?php foreach ($dealsList as $dl): ?>
                                <option value="<?= (int)$dl['id'] ?>" <?= ((string)($filters['land_acquisition_id'] ?? '') === (string)$dl['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($dl['effective_project_name'] . ' — ' . $dl['land_owner_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Requisition Type</label>
                        <select name="requisition_type" class="form-select form-select-sm">
                            <option value="">All Types</option>
                            <?php foreach (['Bayana', 'Registration', 'Extra Cost', 'Other'] as $rt): ?>
                                <option value="<?= $rt ?>" <?= (($filters['requisition_type'] ?? '') === $rt) ? 'selected' : '' ?>><?= $rt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Payment / Approval Stage</label>
                        <select name="payment_status" class="form-select form-select-sm">
                            <option value="">All Payment Stages</option>
                            <option value="paid" <?= (($filters['payment_status'] ?? '') === 'paid') ? 'selected' : '' ?>>Paid (Disbursed)</option>
                            <option value="pending_accounts" <?= (($filters['payment_status'] ?? '') === 'pending_accounts') ? 'selected' : '' ?>>Approved — Pending Accounts</option>
                            <option value="pending_approval" <?= (($filters['payment_status'] ?? '') === 'pending_approval') ? 'selected' : '' ?>>Pending Approval Chain</option>
                            <option value="rejected" <?= (($filters['payment_status'] ?? '') === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                            <option value="no_requisition" <?= (($filters['payment_status'] ?? '') === 'no_requisition') ? 'selected' : '' ?>>No Requisition Submitted</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Post-Payment Purchase Status</label>
                        <select name="purchase_status" class="form-select form-select-sm">
                            <option value="">All Purchase States</option>
                            <option value="registered" <?= (($filters['purchase_status'] ?? '') === 'registered') ? 'selected' : '' ?>>Purchased &amp; Deed Registered</option>
                            <option value="bayana_only" <?= (($filters['purchase_status'] ?? '') === 'bayana_only') ? 'selected' : '' ?>>Bayana Completed (Deed Pending)</option>
                            <option value="paid_pending_deed" <?= (($filters['purchase_status'] ?? '') === 'paid_pending_deed') ? 'selected' : '' ?>>Paid — Deed Registration Pending</option>
                            <option value="selected_only" <?= (($filters['purchase_status'] ?? '') === 'selected_only') ? 'selected' : '' ?>>Selected Only (Not Purchased Yet)</option>
                            <option value="mutation_completed" <?= (($filters['purchase_status'] ?? '') === 'mutation_completed') ? 'selected' : '' ?>>Mutation Completed</option>
                            <option value="mutation_pending" <?= (($filters['purchase_status'] ?? '') === 'mutation_pending') ? 'selected' : '' ?>>Registered — Mutation Pending</option>
                            <option value="cancelled" <?= (($filters['purchase_status'] ?? '') === 'cancelled') ? 'selected' : '' ?>>Cancelled Deals</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Date Basis</label>
                        <select name="date_type" class="form-select form-select-sm">
                            <option value="req_date" <?= (($filters['date_type'] ?? 'req_date') === 'req_date') ? 'selected' : '' ?>>Requisition Date</option>
                            <option value="payment_date" <?= (($filters['date_type'] ?? '') === 'payment_date') ? 'selected' : '' ?>>Payment Date</option>
                            <option value="reg_date" <?= (($filters['date_type'] ?? '') === 'reg_date') ? 'selected' : '' ?>>Registration Date</option>
                            <option value="bayana_date" <?= (($filters['date_type'] ?? '') === 'bayana_date') ? 'selected' : '' ?>>Bayana Date</option>
                            <option value="deal_date" <?= (($filters['date_type'] ?? '') === 'deal_date') ? 'selected' : '' ?>>Deal Entry Date</option>
                        </select>
                    </div>

                    <div class="col-xl-2 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">From Date</label>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
                    </div>

                    <div class="col-xl-2 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">To Date</label>
                        <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
                    </div>

                    <div class="col-xl-3 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Search</label>
                        <input type="text" name="search" class="form-control form-control-sm"
                               placeholder="Owner, project, deed #, cheque/txn, requester, approver..."
                               value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                    </div>

                    <div class="col-xl-1 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Rows</label>
                        <select name="per_page" class="form-select form-select-sm">
                            <?php foreach ([25, 50, 100, 250, 'all'] as $pp): ?>
                                <option value="<?= $pp ?>" <?= ((string)($pagination['perPage'] ?? 50) === (string)$pp) ? 'selected' : '' ?>>
                                    <?= $pp === 'all' ? 'All' : $pp ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-xl-2 col-md-4 d-flex gap-1">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                            <i class="fa-solid fa-filter me-1"></i> Apply
                        </button>
                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= $base_url ?>/con-land-purchase-report" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Report Table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="fw-bold text-dark" style="font-size:13.5px;">
                <i class="fa-solid fa-table-list text-primary me-1"></i>
                Land Requisition, Approval, Disbursement &amp; Purchase Register
            </div>
            <div class="small text-muted">
                Showing <strong><?= (int)($pagination['startRecord'] ?? 0) ?>–<?= (int)($pagination['endRecord'] ?? 0) ?></strong>
                of <strong><?= (int)($pagination['totalRecords'] ?? 0) ?></strong> records
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered lpr-table mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:42px;">SL</th>
                            <th class="text-center" style="width:115px;">Data Source</th>
                            <th style="min-width:190px;">Project &amp; Land Details</th>
                            <th style="min-width:170px;">Landowner, Receiver &amp; Broker</th>
                            <th style="min-width:190px;">Requisition &amp; Requested By</th>
                            <th style="min-width:220px;">Approval Chain (কে কে Approve করেছে)</th>
                            <th class="text-end" style="min-width:150px;">Valuation, Req &amp; Paid</th>
                            <th style="min-width:180px;">Payment Disbursement</th>
                            <th style="min-width:225px;">After-Paid Purchase &amp; Deed Status</th>
                            <th class="text-center no-print" style="width:70px;">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="fa-light fa-folder-open fa-2x d-block mb-2"></i>
                                    No Land Purchase records found for the selected criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $sl = (int)($pagination['offset'] ?? 0) + 1;
                            $renderStagePill = static function (string $shortLabel, array $stageData): string {
                                $st   = strtolower($stageData['status'] ?? 'n/a');
                                $who  = trim((string)($stageData['by'] ?? ''));
                                $when = (!empty($stageData['at']) && strpos($stageData['at'], '0000-00-00') === false)
                                    ? date('d M y', strtotime($stageData['at']))
                                    : '';

                                if ($st === 'approved') {
                                    $badge = '<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:9.5px;"><i class="fa-solid fa-check me-1"></i>' . htmlspecialchars($who ?: 'Approved') . ($when ? ' · ' . $when : '') . '</span>';
                                } elseif ($st === 'rejected') {
                                    $badge = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:9.5px;"><i class="fa-solid fa-xmark me-1"></i>' . htmlspecialchars($who ?: 'Rejected') . '</span>';
                                } elseif ($st === 'pending') {
                                    $badge = '<span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size:9.5px;"><i class="fa-regular fa-clock me-1"></i>Pending</span>';
                                } elseif ($st === 'bypassed') {
                                    $badge = '<span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size:9.5px;">Mgmt Override</span>';
                                } elseif ($st === 'historical') {
                                    $badge = '<span class="badge bg-secondary-subtle text-secondary border" style="font-size:9.5px;">' . htmlspecialchars($who ?: 'CSV Historical') . '</span>';
                                } elseif ($st === 'not_required') {
                                    $badge = '<span class="text-muted" style="font-size:10px;">Not Required</span>';
                                } else {
                                    $badge = '<span class="text-muted" style="font-size:10px;">—</span>';
                                }

                                return '<div class="lpr-stage-row"><span class="lpr-stage-tag">' . htmlspecialchars($shortLabel) . '</span><span>' . $badge . '</span></div>';
                            };
                            ?>
                            <?php foreach ($rows as $row): ?>
                                <?php
                                $hasReq       = !empty($row['req_id']);
                                $isLandReq    = in_array($row['requisition_type'] ?? '', ['Bayana', 'Registration'], true);
                                $isCsvBacklog = !empty($row['is_csv_backlog']);
                                $chain        = $row['approval_chain'] ?? [];
                                ?>
                                <tr>
                                    <td class="text-center fw-bold text-muted"><?= $sl++ ?></td>

                                    <!-- 0. Data Source (CSV Backlog vs Live ERP) -->
                                    <td class="text-center">
                                        <?php if ($isCsvBacklog): ?>
                                            <span class="badge bg-dark text-white d-inline-block px-2 py-1" style="font-size:10px;">
                                                <i class="fa-solid fa-file-csv me-1"></i>CSV Uploaded
                                            </span>
                                            <div class="text-muted fw-semibold mt-1" style="font-size:10px;">Backlog Data</div>
                                        <?php else: ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-inline-block px-2 py-1" style="font-size:10px;">
                                                <i class="fa-solid fa-desktop me-1"></i>Live ERP
                                            </span>
                                            <div class="text-muted mt-1" style="font-size:10px;">ERP Workflow</div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 1. Project & Land Details -->
                                    <td>
                                        <div class="d-flex align-items-start justify-content-between gap-1">
                                            <div class="fw-bold text-primary" style="font-size:12.5px;">
                                                <?= htmlspecialchars($row['effective_project_name'] ?? 'Tentative Deal') ?>
                                            </div>
                                            <?php if (!empty($row['project_id'])): ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:9px;">Linked</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size:9px;">Tentative</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($row['location'])): ?>
                                            <div class="text-muted mt-1" style="font-size:11px;">
                                                <i class="fa-solid fa-location-dot text-danger me-1"></i><?= htmlspecialchars($row['location']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="mt-1 pt-1 border-top d-flex flex-wrap gap-1">
                                            <span class="badge bg-light text-dark border" style="font-size:10px;">
                                                <strong><?= number_format((float)($row['total_area'] ?? 0), 2) ?></strong> <?= htmlspecialchars(ucfirst($row['area_unit'] ?? 'decimal')) ?>
                                            </span>
                                            <span class="badge bg-light text-secondary border" style="font-size:10px;">
                                                @ <?= lprFmtCompact($row['price_per_unit'] ?? 0) ?>/<?= htmlspecialchars($row['area_unit'] ?? 'unit') ?>
                                            </span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size:10px;">
                                            Deal #<?= (int)$row['la_id'] ?>
                                        </div>
                                    </td>

                                    <!-- 2. Landowner, Receiver & Broker -->
                                    <td>
                                        <div class="fw-bold text-dark">
                                            <i class="fa-regular fa-user text-primary me-1"></i><?= nl2br(htmlspecialchars($row['land_owner_name'] ?? 'N/A')) ?>
                                        </div>
                                        <?php if (!empty($row['land_owner_phone'])): ?>
                                            <div class="text-muted" style="font-size:11px;">
                                                <i class="fa-solid fa-phone me-1"></i><?= htmlspecialchars($row['land_owner_phone']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($row['land_receiver_name'])): ?>
                                            <div class="mt-1 text-success fw-semibold" style="font-size:11px;">
                                                <i class="fa-solid fa-hand-holding-hand me-1"></i>Receiver: <?= htmlspecialchars($row['land_receiver_name']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($row['media_broker_info'])): ?>
                                            <div class="mt-1 text-secondary" style="font-size:10.5px;">
                                                <i class="fa-solid fa-user-tie me-1"></i>Broker: <?= htmlspecialchars($row['media_broker_info']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($row['power_of_attorney'])): ?>
                                            <div class="mt-1 text-info" style="font-size:10.5px;" title="<?= htmlspecialchars($row['power_of_attorney']) ?>">
                                                <i class="fa-solid fa-scroll me-1"></i>POA: <?= htmlspecialchars(mb_strimwidth($row['power_of_attorney'], 0, 48, '...')) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 3. Requisition & Who Requested -->
                                    <td>
                                        <?php if ($hasReq): ?>
                                            <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                                <span class="fw-bold text-dark">LFR-<?= (int)$row['req_id'] ?></span>
                                                <span class="badge <?= $isLandReq ? 'bg-primary' : 'bg-info text-dark' ?>" style="font-size:10px;">
                                                    <?= htmlspecialchars($row['requisition_type'] ?? 'Other') ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($row['cost_purpose'])): ?>
                                                <div class="mb-1">
                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size:9.5px;">
                                                        <?= htmlspecialchars($row['cost_purpose']) ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <div class="p-1 px-2 rounded bg-light border mb-1" style="font-size:11px;">
                                                <span class="text-muted" style="font-size:10px;"><?= $isCsvBacklog ? 'CSV Uploaded By:' : 'Requested By:' ?></span><br>
                                                <strong class="text-dark"><?= htmlspecialchars($row['requester_name'] ?: 'System User') ?></strong>
                                                <?php if (!$isCsvBacklog && !empty($row['requester_role'])): ?>
                                                    <span class="text-muted" style="font-size:10px;">(<?= htmlspecialchars($row['requester_role']) ?>)</span>
                                                <?php endif; ?>
                                                <?php if (!empty($row['req_created_at'])): ?>
                                                    <div class="text-muted" style="font-size:10px;">
                                                        <i class="fa-regular fa-calendar me-1"></i><?= $isCsvBacklog ? 'Imported: ' : '' ?><?= date('d M Y', strtotime($row['req_created_at'])) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($row['req_purpose'])): ?>
                                                <div class="text-muted" style="font-size:10.5px; max-height:44px; overflow:hidden;" title="<?= htmlspecialchars($row['req_purpose']) ?>">
                                                    <?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ' ', trim($row['req_purpose'])), 0, 85, '...')) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['req_attachment_path'])): ?>
                                                <div class="mt-1">
                                                    <a href="<?= htmlspecialchars(lprExternalHref($base_url, $row['req_attachment_path'])) ?>" target="_blank"
                                                       class="badge bg-secondary-subtle text-dark border text-decoration-none" style="font-size:9.5px;">
                                                        <i class="fa-solid fa-paperclip me-1"></i>Req Doc
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted border">No Requisition Yet</span>
                                            <?php if (!empty($row['deal_created_by_name'])): ?>
                                                <div class="text-muted mt-1" style="font-size:10.5px;">
                                                    Deal Added By: <strong><?= htmlspecialchars($row['deal_created_by_name']) ?></strong>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 4. Multi-Stage Approval Chain -->
                                    <td>
                                        <?php if ($hasReq): ?>
                                            <?php if ($isCsvBacklog): ?>
                                                <div class="p-2 rounded bg-light border text-center">
                                                    <span class="badge bg-dark text-white px-2 py-1" style="font-size:10.5px;">
                                                        <i class="fa-solid fa-file-csv me-1"></i>Backlog (CSV Uploaded)
                                                    </span>
                                                    <div class="text-muted mt-1" style="font-size:10px;">
                                                        Pre-ERP Approved Historical Record
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <?= $renderStagePill('1. PH', $chain['purchase_head'] ?? []) ?>
                                                <?= $renderStagePill('2. Ops', $chain['op_head'] ?? []) ?>
                                                <?= $renderStagePill('3. AH', $chain['accounts_head'] ?? []) ?>
                                                <?= $renderStagePill('4. Mgmt', $chain['management'] ?? []) ?>
                                            <?php endif; ?>
                                            <?php if (!empty($row['coa_code'])): ?>
                                                <div class="text-muted mt-1" style="font-size:10px;">
                                                    COA: <code><?= htmlspecialchars($row['coa_code']) ?></code> <?= htmlspecialchars($row['coa_name'] ?? '') ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 5. Valuation, Requested & Paid Amounts -->
                                    <td class="text-end">
                                        <div class="text-muted" style="font-size:10px;">Land Valuation</div>
                                        <div class="fw-bold text-dark"><?= lprFmtMoney($row['land_valuation'] ?? 0) ?></div>

                                        <?php if ($hasReq): ?>
                                            <div class="text-muted mt-1" style="font-size:10px;">This Requisition</div>
                                            <div class="fw-bold text-primary"><?= lprFmtMoney($row['requested_amount'] ?? 0) ?></div>

                                            <div class="text-muted mt-1" style="font-size:10px;">Disbursed (Paid)</div>
                                            <div class="fw-bold <?= !empty($row['is_req_paid']) ? 'text-success' : 'text-muted' ?>">
                                                <?= lprFmtMoney($row['paid_amount'] ?? 0) ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="mt-1 pt-1 border-top" style="font-size:10px;">
                                            <span class="text-muted">Deal Due:</span>
                                            <strong class="<?= ((float)($row['deal_remaining_due'] ?? 0) > 0) ? 'text-danger' : 'text-success' ?>">
                                                <?= lprFmtCompact($row['deal_remaining_due'] ?? 0) ?>
                                            </strong>
                                        </div>
                                    </td>

                                    <!-- 6. Payment Disbursement Details -->
                                    <td>
                                        <div class="mb-1">
                                            <span class="badge bg-<?= htmlspecialchars($row['workflow_stage_badge'] ?? 'secondary') ?>" style="font-size:10px;">
                                                <?= htmlspecialchars($row['workflow_stage_label'] ?? 'Pending') ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($row['is_req_paid'])): ?>
                                            <?php if ($isCsvBacklog): ?>
                                                <div class="text-muted fw-semibold" style="font-size:10.5px;">
                                                    Source: <span class="text-dark">CSV Backlog Record</span>
                                                </div>
                                            <?php else: ?>
                                                <div style="font-size:11px;">
                                                    <span class="text-muted">Paid By:</span>
                                                    <strong class="text-dark"><?= htmlspecialchars($row['paid_by_name'] ?: 'Accounts') ?></strong>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['accounts_paid_at']) && strpos($row['accounts_paid_at'], '0000-00-00') === false): ?>
                                                <div class="text-muted" style="font-size:10.5px;">
                                                    <i class="fa-regular fa-calendar-check text-success me-1"></i><?= date('d M Y', strtotime($row['accounts_paid_at'])) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="mt-1" style="font-size:10.5px;">
                                                Method: <strong><?= htmlspecialchars($row['payment_method'] ?: 'Bank') ?></strong>
                                                <?php if (!empty($row['transaction_no'])): ?>
                                                    <div class="text-muted">Ref: <code><?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ', ', trim($row['transaction_no'])), 0, 34, '...')) ?></code></div>
                                                <?php endif; ?>
                                                <?php if (!empty($row['journal_number'])): ?>
                                                    <div class="text-primary fw-semibold">Journal: <?= htmlspecialchars($row['journal_number']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mt-1 d-flex flex-wrap gap-1 no-print">
                                                <a href="<?= $base_url ?>/print-debit-voucher?module=land_requisition&id=<?= (int)$row['req_id'] ?>"
                                                   target="_blank"
                                                   class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none" style="font-size:9.5px;">
                                                    <i class="fa-solid fa-file-invoice-dollar me-1"></i>Voucher
                                                </a>
                                                <?php if (!empty($row['payment_receipt_path'])): ?>
                                                    <a href="<?= htmlspecialchars(lprExternalHref($base_url, $row['payment_receipt_path'])) ?>"
                                                       target="_blank"
                                                       class="badge bg-info-subtle text-info border border-info-subtle text-decoration-none" style="font-size:9.5px;">
                                                        <i class="fa-solid fa-receipt me-1"></i>Receipt
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-muted" style="font-size:10.5px;">
                                                Deal Total Paid: <strong><?= lprFmtCompact($row['deal_total_paid'] ?? 0) ?></strong>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 7. Post-Payment Purchase & Deed Registration Status -->
                                    <td>
                                        <div class="mb-1">
                                            <span class="badge bg-<?= htmlspecialchars($row['purchase_exec_badge'] ?? 'secondary') ?>" style="font-size:10px;">
                                                <?php if (!empty($row['is_registered'])): ?>
                                                    <i class="fa-solid fa-file-circle-check me-1"></i>
                                                <?php elseif (!empty($row['is_bayana_done'])): ?>
                                                    <i class="fa-solid fa-handshake me-1"></i>
                                                <?php endif; ?>
                                                <?= htmlspecialchars($row['purchase_exec_label'] ?? 'Selected') ?>
                                            </span>
                                        </div>

                                        <div class="lpr-exec-box">
                                            <!-- Bayana Line -->
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-muted">Bayana:</span>
                                                <?php if (!empty($row['is_bayana_done'])): ?>
                                                    <strong class="text-success">
                                                        Done<?= !empty($row['effective_bayana_date']) ? ' (' . date('d M y', strtotime($row['effective_bayana_date'])) . ')' : '' ?>
                                                    </strong>
                                                <?php else: ?>
                                                    <span class="text-warning fw-semibold">Pending</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ((float)($row['bayana_logged_amount'] ?? 0) > 0): ?>
                                                <div class="text-muted" style="font-size:10px;">
                                                    Logged Bayana (<?= (int)$row['bayana_count'] ?>): <strong><?= lprFmtCompact($row['bayana_logged_amount']) ?></strong>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Deed Registration Line -->
                                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top">
                                                <span class="text-muted">Deed Reg:</span>
                                                <?php if (!empty($row['is_registered'])): ?>
                                                    <strong class="text-success">
                                                        Registered<?= !empty($row['effective_reg_date']) ? ' (' . date('d M y', strtotime($row['effective_reg_date'])) . ')' : '' ?>
                                                    </strong>
                                                <?php else: ?>
                                                    <span class="text-danger fw-semibold">Pending</span>
                                                <?php endif; ?>
                                            </div>

                                            <?php if (!empty($row['is_registered'])): ?>
                                                <?php if (!empty($row['registration_no'])): ?>
                                                    <div class="text-dark fw-semibold mt-1" style="font-size:10.5px;">
                                                        <?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ' ', trim($row['registration_no'])), 0, 48, '...')) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($row['sub_registry_office'])): ?>
                                                    <div class="text-muted" style="font-size:10px;">
                                                        <i class="fa-solid fa-building-columns me-1"></i><?= htmlspecialchars($row['sub_registry_office']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <span class="text-muted" style="font-size:10px;">
                                                        Mutation:
                                                        <strong class="<?= strtolower(trim($row['mutation_status'] ?? '')) === 'completed' ? 'text-success' : 'text-warning' ?>">
                                                            <?= htmlspecialchars($row['mutation_status'] ?: 'Pending') ?>
                                                        </strong>
                                                    </span>
                                                    <?php if (!empty($row['deed_document_link'])): ?>
                                                        <a href="<?= htmlspecialchars(lprExternalHref($base_url, $row['deed_document_link'])) ?>"
                                                           target="_blank"
                                                           class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none no-print"
                                                           style="font-size:9.5px;">
                                                            <i class="fa-solid fa-up-right-from-square me-1"></i>Deed
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- 8. 360° Details Action -->
                                    <td class="text-center no-print">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary btn-lpr-details"
                                                data-la-id="<?= (int)$row['la_id'] ?>"
                                                title="View Full Deal, Approval Notes, Payments &amp; Deed Details">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($rows)): ?>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="6" class="text-end">
                                    FILTERED PORTFOLIO TOTALS (<?= number_format((int)$summary['total_deals']) ?> Distinct Land Deals / <?= number_format((int)$summary['total_requisitions']) ?> Requisitions):
                                </td>
                                <td class="text-end">
                                    <div class="small text-muted fw-normal">Valuation: <?= lprFmtMoney($totalValuation) ?></div>
                                    <div class="text-primary">Req: <?= lprFmtMoney($totalReqAmt) ?></div>
                                    <div class="text-success">Paid: <?= lprFmtMoney($totalPaidAmt) ?></div>
                                </td>
                                <td>
                                    <span class="text-success">Paid Reqs: <?= (int)($summary['paid_requisitions'] ?? 0) ?></span><br>
                                    <span class="text-warning">Pending: <?= (int)($summary['pending_requisitions'] ?? 0) ?></span>
                                </td>
                                <td colspan="2">
                                    <span class="text-danger">Due: <?= lprFmtMoney($totalDueAmt) ?></span><br>
                                    <span class="small text-muted fw-normal">
                                        Registered: <?= (int)$summary['registered_deals'] ?> &middot;
                                        Bayana: <?= (int)$summary['bayana_only_deals'] ?> &middot;
                                        Mutation Done: <?= (int)$summary['mutation_done_deals'] ?>
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- Pagination Footer -->
        <?php if (($pagination['totalPages'] ?? 1) > 1): ?>
            <div class="card-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
                <div class="small text-muted">
                    Page <strong><?= (int)$pagination['currentPage'] ?></strong> of <strong><?= (int)$pagination['totalPages'] ?></strong>
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php
                        $currP = (int)$pagination['currentPage'];
                        $totP  = (int)$pagination['totalPages'];
                        $ppVal = $pagination['perPage'] ?? 50;
                        ?>
                        <li class="page-item <?= $currP <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['per_page' => $ppVal, 'page' => max(1, $currP - 1)])) ?>">Prev</a>
                        </li>
                        <?php for ($p = max(1, $currP - 2); $p <= min($totP, $currP + 2); $p++): ?>
                            <li class="page-item <?= $p === $currP ? 'active' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['per_page' => $ppVal, 'page' => $p])) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $currP >= $totP ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['per_page' => $ppVal, 'page' => min($totP, $currP + 1)])) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- SECTION 2: OTHER MODULE REQUISITIONS & DISBURSEMENTS BY LAND MANAGER ROLE -->
    <!-- ========================================================================= -->
    <div id="crossModuleSection" class="mt-4 pt-2">
        <div class="lpr-section-divider shadow-sm mb-3 d-md-flex align-items-center justify-content-between gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-white">
                    <i class="fa-solid fa-layer-group text-info me-2"></i>Other Module Requisitions &amp; Disbursements — Land Manager Role (Primary &amp; Secondary)
                </h5>
                <div class="small" style="color: rgba(226, 232, 240, 0.88);">
                    Tracks every requisition submitted across other ERP modules by users holding the <strong>Land Manager</strong> role (Primary or Secondary) &middot;
                    Tracked Users: <strong><?= count($xmUsersList) ?></strong> &middot;
                    Click any module card below to filter all records by that module
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 mt-2 mt-md-0 flex-wrap no-print">
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $xmFilters, [], '/con-land-purchase-report/cross-module-export')) ?>"
                   class="btn btn-success btn-sm fw-semibold shadow-sm">
                    <i class="fa-solid fa-file-excel me-1"></i> Export Cross-Module Excel
                </a>
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['section' => 'cross_module', 'xm_per_page' => ($xmPagination['perPage'] ?? 50), 'xm_page' => ($xmPagination['currentPage'] ?? 1)], '/con-land-purchase-report/print')) ?>"
                   target="_blank"
                   class="btn btn-light btn-sm fw-semibold shadow-sm text-dark">
                    <i class="fa-solid fa-print me-1"></i> Print Cross-Module Report
                </a>
            </div>
        </div>

        <!-- Module Summary Cards Grid (Same Card shows Module Name, Total Requisition Amount & Total Paid Amount) -->
        <?php
        $activeXmMod = (string)($xmFilters['xm_module'] ?? '');
        $xmCardColorMap = [
            'primary'   => ['bg' => 'bg-primary-subtle',   'text' => 'text-primary',   'bar' => 'bg-primary'],
            'info'      => ['bg' => 'bg-info-subtle',      'text' => 'text-info',      'bar' => 'bg-info'],
            'warning'   => ['bg' => 'bg-warning-subtle',   'text' => 'text-warning',   'bar' => 'bg-warning'],
            'success'   => ['bg' => 'bg-success-subtle',   'text' => 'text-success',   'bar' => 'bg-success'],
            'secondary' => ['bg' => 'bg-secondary-subtle', 'text' => 'text-secondary', 'bar' => 'bg-secondary'],
            'dark'      => ['bg' => 'bg-dark-subtle',      'text' => 'text-dark',      'bar' => 'bg-dark'],
        ];
        ?>
        <div class="row  mb-3">
            <!-- Master Card: All Other Modules Combined -->
            <div class="col-xl-3 col-md-6">
                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_module' => '', 'xm_page' => 1], '/con-land-purchase-report', 'crossModuleSection')) ?>"
                   class="lpr-mod-card shadow-sm h-100 <?= ($activeXmMod === '') ? 'is-active-mod' : '' ?>">
                    <div class="p-3">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-dark" style="font-size:10px;">ALL OTHER MODULES</span>
                                    <?php if ($activeXmMod === ''): ?>
                                        <span class="badge bg-primary" style="font-size:9.5px;">Active View</span>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-bold text-dark mt-1" style="font-size:14px;">All Modules Combined</div>
                            </div>
                            <div class="lpr-kpi-icon bg-dark-subtle text-dark" style="width:38px;height:38px;font-size:16px;">
                                <i class="fa-solid fa-cubes"></i>
                            </div>
                        </div>

                        <div class="lpr-mod-metric-box mb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted fw-bold" style="font-size:10.5px;text-transform:uppercase;">Total Requisitioned (<?= (int)($xmGrand['total_count'] ?? 0) ?>)</span>
                                <span class="badge bg-light text-dark border" style="font-size:9.5px;">Active: <?= (int)($xmGrand['active_count'] ?? 0) ?></span>
                            </div>
                            <div class="fw-bold text-dark mt-1" style="font-size:16px;"><?= lprFmtMoney($xmGrand['gross_requested_amount'] ?? 0) ?></div>
                            <div class="text-muted" style="font-size:10.5px;">
                                Valid (Non-Rejected): <strong class="text-primary"><?= lprFmtMoney($xmGrand['active_requested_amount'] ?? 0) ?></strong>
                            </div>
                        </div>

                        <div class="lpr-mod-paid-box mb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-success fw-bold" style="font-size:10.5px;text-transform:uppercase;">Total Paid / Disbursed</span>
                                <span class="badge bg-success" style="font-size:9.5px;"><?= (int)($xmGrand['paid_count'] ?? 0) ?> Paid</span>
                            </div>
                            <div class="fw-bold text-success mt-1" style="font-size:16.5px;"><?= lprFmtMoney($xmGrand['paid_amount'] ?? 0) ?></div>
                        </div>

                        <div class="d-flex justify-content-between flex-wrap gap-1 pt-1 border-top" style="font-size:10.5px;">
                            <span class="text-primary">App. Unpaid: <strong><?= lprFmtCompact($xmGrand['approved_unpaid_amount'] ?? 0) ?></strong></span>
                            <span class="text-warning-emphasis">Pend: <strong><?= lprFmtCompact($xmGrand['pending_amount'] ?? 0) ?></strong></span>
                            <span class="text-danger">Rej (<?= (int)($xmGrand['rejected_count'] ?? 0) ?>): <strong><?= lprFmtCompact($xmGrand['rejected_amount'] ?? 0) ?></strong></span>
                        </div>
                    </div>
                    <div class="lpr-accent bg-dark"></div>
                </a>
            </div>

            <!-- Individual Module Cards -->
            <?php foreach ($xmCards as $mKey => $mCard): ?>
                <?php
                $cStyle = $xmCardColorMap[$mCard['color'] ?? 'primary'] ?? $xmCardColorMap['primary'];
                $isActiveCard = ($activeXmMod === $mKey);
                ?>
                <div class="col-xl-3 col-md-6">
                    <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_module' => $mKey, 'xm_page' => 1], '/con-land-purchase-report', 'crossModuleSection')) ?>"
                       class="lpr-mod-card shadow-sm h-100 <?= $isActiveCard ? 'is-active-mod' : '' ?>">
                        <div class="p-3">
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <div class="pe-2">
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="badge <?= $cStyle['bg'] ?> <?= $cStyle['text'] ?> border" style="font-size:10px;">
                                            <?= htmlspecialchars(strtoupper($mCard['short_name'] ?? $mCard['name'])) ?>
                                        </span>
                                        <?php if ($isActiveCard): ?>
                                            <span class="badge bg-primary" style="font-size:9.5px;">Filtered</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="fw-bold text-dark mt-1" style="font-size:13.5px;line-height:1.25;">
                                        <?= htmlspecialchars($mCard['name']) ?>
                                    </div>
                                </div>
                                <div class="lpr-kpi-icon <?= $cStyle['bg'] ?> <?= $cStyle['text'] ?>" style="width:38px;height:38px;font-size:16px;">
                                    <i class="fa-solid <?= htmlspecialchars($mCard['icon'] ?? 'fa-folder') ?>"></i>
                                </div>
                            </div>

                            <div class="lpr-mod-metric-box mb-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted fw-bold" style="font-size:10.5px;text-transform:uppercase;">Total Req (<?= (int)$mCard['total_count'] ?>)</span>
                                    <span class="badge bg-light text-dark border" style="font-size:9.5px;">Active: <?= (int)$mCard['active_count'] ?></span>
                                </div>
                                <div class="fw-bold text-dark mt-1" style="font-size:16px;"><?= lprFmtMoney($mCard['gross_requested_amount']) ?></div>
                                <div class="text-muted" style="font-size:10.5px;">
                                    Valid (Non-Rejected): <strong class="text-primary"><?= lprFmtMoney($mCard['active_requested_amount']) ?></strong>
                                </div>
                            </div>

                            <div class="lpr-mod-paid-box mb-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-success fw-bold" style="font-size:10.5px;text-transform:uppercase;">Total Paid</span>
                                    <span class="badge bg-success" style="font-size:9.5px;"><?= (int)$mCard['paid_count'] ?> Paid</span>
                                </div>
                                <div class="fw-bold text-success mt-1" style="font-size:16.5px;"><?= lprFmtMoney($mCard['paid_amount']) ?></div>
                            </div>

                            <div class="d-flex justify-content-between flex-wrap gap-1 pt-1 border-top" style="font-size:10.5px;">
                                <span class="text-primary">App. Unpaid: <strong><?= lprFmtCompact($mCard['approved_unpaid_amount']) ?></strong></span>
                                <span class="text-warning-emphasis">Pend: <strong><?= lprFmtCompact($mCard['pending_amount']) ?></strong></span>
                                <span class="text-danger">Rej (<?= (int)$mCard['rejected_count'] ?>): <strong><?= lprFmtCompact($mCard['rejected_amount']) ?></strong></span>
                            </div>
                        </div>
                        <div class="lpr-accent <?= $cStyle['bar'] ?>"></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Quick Status Filter Pills for Cross-Module Records -->
        <div class="d-flex align-items-center gap-2 mb-2 flex-wrap no-print">
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_status' => '', 'xm_page' => 1], '/con-land-purchase-report', 'crossModuleSection')) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= empty($xmFilters['xm_status']) ? 'btn-primary' : 'btn-outline-secondary' ?>">
                All Statuses (<?= (int)($xmFilteredTotals['total_count'] ?? count($xmRows)) ?>)
            </a>
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_status' => 'paid', 'xm_page' => 1], '/con-land-purchase-report', 'crossModuleSection')) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($xmFilters['xm_status'] ?? '') === 'paid') ? 'btn-success' : 'btn-outline-success' ?>">
                <i class="fa-solid fa-circle-check me-1"></i> Paid / Disbursed
            </a>
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_status' => 'approved_unpaid', 'xm_page' => 1], '/con-land-purchase-report', 'crossModuleSection')) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($xmFilters['xm_status'] ?? '') === 'approved_unpaid') ? 'btn-primary' : 'btn-outline-primary' ?>">
                <i class="fa-solid fa-wallet me-1"></i> Approved — Unpaid
            </a>
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_status' => 'pending', 'xm_page' => 1], '/con-land-purchase-report', 'crossModuleSection')) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($xmFilters['xm_status'] ?? '') === 'pending') ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">
                <i class="fa-solid fa-clock me-1"></i> Pending / In Review
            </a>
            <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_status' => 'rejected', 'xm_page' => 1], '/con-land-purchase-report', 'crossModuleSection')) ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($xmFilters['xm_status'] ?? '') === 'rejected') ? 'btn-danger' : 'btn-outline-danger' ?>">
                <i class="fa-solid fa-circle-xmark me-1"></i> Rejected
            </a>
        </div>

        <!-- Cross-Module Search & Filter Bar -->
        <div class="card border-0 shadow-sm mb-3 no-print">
            <div class="card-body p-3">
                <form method="GET" action="<?= $base_url ?>/con-land-purchase-report#crossModuleSection" id="xmFilterForm">
                    <!-- Preserve Core Land Filters -->
                    <?php foreach ($filters as $fk => $fv): ?>
                        <?php if ($fv !== '' && $fv !== null && !($fk === 'date_type' && $fv === 'req_date')): ?>
                            <input type="hidden" name="<?= htmlspecialchars($fk) ?>" value="<?= htmlspecialchars((string)$fv) ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (!empty($pagination['perPage']) && (string)$pagination['perPage'] !== '50'): ?>
                        <input type="hidden" name="per_page" value="<?= htmlspecialchars((string)$pagination['perPage']) ?>">
                    <?php endif; ?>

                    <div class="row g-2 align-items-end">
                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Module</label>
                            <select name="xm_module" class="form-select form-select-sm">
                                <option value="">All Other Modules</option>
                                <?php foreach ($xmCatalog as $mKey => $mMeta): ?>
                                    <option value="<?= htmlspecialchars($mKey) ?>" <?= (($xmFilters['xm_module'] ?? '') === $mKey) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($mMeta['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Requested By (Land Mgr)</label>
                            <select name="xm_user_id" class="form-select form-select-sm">
                                <option value="">All Land Manager Users</option>
                                <?php foreach ($xmUsersList as $lmu): ?>
                                    <option value="<?= (int)$lmu['id'] ?>" <?= ((string)($xmFilters['xm_user_id'] ?? '') === (string)$lmu['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lmu['full_name'] . ($lmu['is_primary_land_manager'] ? ' (Primary)' : ' (Secondary)')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Project</label>
                            <select name="xm_project_id" class="form-select form-select-sm">
                                <option value="">All Projects / Office</option>
                                <option value="none" <?= (($xmFilters['xm_project_id'] ?? '') === 'none') ? 'selected' : '' ?>>-- Office / Non-Project --</option>
                                <?php foreach ($xmProjectsList as $xp): ?>
                                    <option value="<?= (int)$xp['id'] ?>" <?= ((string)($xmFilters['xm_project_id'] ?? '') === (string)$xp['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($xp['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Status</label>
                            <select name="xm_status" class="form-select form-select-sm">
                                <option value="">All Statuses</option>
                                <option value="paid" <?= (($xmFilters['xm_status'] ?? '') === 'paid') ? 'selected' : '' ?>>Paid / Disbursed</option>
                                <option value="partially_paid" <?= (($xmFilters['xm_status'] ?? '') === 'partially_paid') ? 'selected' : '' ?>>Partially Paid Only</option>
                                <option value="approved_unpaid" <?= (($xmFilters['xm_status'] ?? '') === 'approved_unpaid') ? 'selected' : '' ?>>Approved (Awaiting Payout)</option>
                                <option value="pending" <?= (($xmFilters['xm_status'] ?? '') === 'pending') ? 'selected' : '' ?>>Pending / In Review</option>
                                <option value="rejected" <?= (($xmFilters['xm_status'] ?? '') === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Date Basis</label>
                            <select name="xm_date_type" class="form-select form-select-sm">
                                <option value="req_date" <?= (($xmFilters['xm_date_type'] ?? 'req_date') === 'req_date') ? 'selected' : '' ?>>Requisition Date</option>
                                <option value="paid_date" <?= (($xmFilters['xm_date_type'] ?? '') === 'paid_date') ? 'selected' : '' ?>>Disbursement Date</option>
                            </select>
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">From Date</label>
                            <input type="date" name="xm_start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($xmFilters['xm_start_date'] ?? '') ?>">
                        </div>

                        <div class="col-xl-2 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">To Date</label>
                            <input type="date" name="xm_end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($xmFilters['xm_end_date'] ?? '') ?>">
                        </div>

                        <div class="col-xl-5 col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">Search All Records</label>
                            <input type="text" name="xm_search" class="form-control form-control-sm"
                                   placeholder="Search by Module, Req #, Requester, Purpose, Project, Voucher, Account..."
                                   value="<?= htmlspecialchars($xmFilters['xm_search'] ?? '') ?>">
                        </div>

                        <div class="col-xl-2 col-md-3">
                            <label class="form-label small fw-bold text-muted mb-1">Rows</label>
                            <select name="xm_per_page" class="form-select form-select-sm">
                                <?php foreach ([25, 50, 100, 250, 'all'] as $xpp): ?>
                                    <option value="<?= $xpp ?>" <?= ((string)($xmPagination['perPage'] ?? 50) === (string)$xpp) ? 'selected' : '' ?>>
                                        <?= $xpp === 'all' ? 'All' : $xpp ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-3 col-md-3 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                <i class="fa-solid fa-magnifying-glass me-1"></i> Search
                            </button>
                            <?php if ($hasActiveXmFilters): ?>
                                <a href="<?= htmlspecialchars(lprBuildUrl($base_url, $filters, ['xm_module' => '', 'xm_user_id' => '', 'xm_project_id' => '', 'xm_status' => '', 'xm_date_type' => '', 'xm_start_date' => '', 'xm_end_date' => '', 'xm_search' => '', 'xm_page' => 1], '/con-land-purchase-report', 'crossModuleSection')) ?>"
                                   class="btn btn-outline-secondary btn-sm w-100">Reset</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Unified Cross-Module All-Records Table -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="fw-bold text-dark" style="font-size:13.5px;">
                    <i class="fa-solid fa-list-check text-primary me-1"></i>
                    All Cross-Module Requisitions, Approvals &amp; Disbursements
                    <?php if ($activeXmMod !== '' && isset($xmCatalog[$activeXmMod])): ?>
                        <span class="badge bg-primary ms-1"><?= htmlspecialchars($xmCatalog[$activeXmMod]['name']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="small text-muted">
                    Showing <strong><?= (int)($xmPagination['startRecord'] ?? 0) ?>–<?= (int)($xmPagination['endRecord'] ?? 0) ?></strong>
                    of <strong><?= (int)($xmPagination['totalRecords'] ?? 0) ?></strong> matching records
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover lpr-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:42px;">SL</th>
                                <th style="min-width:140px;">Module &amp; Req No</th>
                                <th style="min-width:175px;">Requested By &amp; When</th>
                                <th style="min-width:230px;">Project / Dept &amp; Purpose</th>
                                <th style="min-width:215px;">Approval Chain (Who &amp; When)</th>
                                <th class="text-end" style="min-width:145px;">Req / App / Paid</th>
                                <th style="min-width:190px;">Post-Approval Disbursement</th>
                                <th class="text-center no-print" style="width:60px;">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($xmRows)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-folder-open fa-2x mb-2 opacity-50"></i>
                                        <div class="fw-semibold">No cross-module requisitions matched your filter criteria.</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php
                                $xmSl = (int)($xmPagination['offset'] ?? 0) + 1;
                                $renderXmStage = static function (array $stage): string {
                                    $st = strtolower((string)($stage['status'] ?? 'pending'));
                                    if ($st === 'not_required' || $st === 'n/a') {
                                        return '';
                                    }
                                    if ($st === 'approved') {
                                        $cls = 'bg-success-subtle text-success border border-success-subtle';
                                        $txt = 'Approved';
                                    } elseif ($st === 'rejected') {
                                        $cls = 'bg-danger-subtle text-danger border border-danger-subtle';
                                        $txt = 'Rejected';
                                    } elseif ($st === 'bypassed') {
                                        $cls = 'bg-info-subtle text-info border border-info-subtle';
                                        $txt = 'Mgmt Override';
                                    } else {
                                        $cls = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                                        $txt = 'Pending';
                                    }
                                    $who  = !empty($stage['by']) ? htmlspecialchars($stage['by']) : '';
                                    $when = !empty($stage['at']) ? date('d M y, h:i A', strtotime($stage['at'])) : '';
                                    $titleAttr = trim($txt . ($who ? ' by ' . $who : '') . ($when ? ' on ' . $when : '') . (!empty($stage['note']) ? ' — ' . $stage['note'] : ''));
                                    $rightHtml = '<span class="badge ' . $cls . '" style="font-size:9.5px;">' . $txt . '</span>';
                                    if ($who !== '' || $when !== '') {
                                        $rightHtml = '<div class="text-end">' . $rightHtml
                                            . ($who !== '' ? '<div class="text-dark fw-semibold" style="font-size:10px;">' . $who . '</div>' : '')
                                            . ($when !== '' ? '<div class="text-muted" style="font-size:9.5px;">' . htmlspecialchars($when) . '</div>' : '')
                                            . '</div>';
                                    }
                                    return '<div class="lpr-stage-row" title="' . htmlspecialchars($titleAttr) . '">'
                                        . '<span class="lpr-stage-tag" style="min-width:66px;">' . htmlspecialchars($stage['stage'] ?? 'Stage') . '</span>'
                                        . $rightHtml
                                        . '</div>';
                                };
                                ?>
                                <?php foreach ($xmRows as $xr): ?>
                                    <?php
                                    $mCol = $xmCardColorMap[$xr['module_color'] ?? 'primary'] ?? $xmCardColorMap['primary'];
                                    $isPaidRow = !empty($xr['is_paid']);
                                    $isRejRow  = (($xr['norm_status'] ?? '') === 'rejected');
                                    ?>
                                    <tr class="<?= $isRejRow ? 'table-danger bg-opacity-10' : '' ?>">
                                        <td class="text-center text-muted fw-semibold"><?= $xmSl++ ?></td>

                                        <!-- Module & Req No -->
                                        <td>
                                            <span class="badge <?= $mCol['bg'] ?> <?= $mCol['text'] ?> border mb-1" style="font-size:10px;">
                                                <i class="fa-solid <?= htmlspecialchars($xr['module_icon'] ?? 'fa-folder') ?> me-1"></i>
                                                <?= htmlspecialchars($xr['module_short_name']) ?>
                                            </span>
                                            <div class="fw-bold text-dark" style="font-size:13px;">
                                                <?= htmlspecialchars($xr['ref_code']) ?>
                                            </div>
                                            <?php if (!empty($xr['category_label'])): ?>
                                                <div class="text-muted" style="font-size:10.5px;">
                                                    <?= htmlspecialchars($xr['category_label']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Requested By & Exact Date/Time -->
                                        <td>
                                            <div class="fw-bold text-dark">
                                                <?= htmlspecialchars($xr['requester_name']) ?>
                                            </div>
                                            <div class="mt-1">
                                                <span class="badge <?= !empty($xr['is_primary_land_manager']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' ?>" style="font-size:9.5px;">
                                                    <?= htmlspecialchars($xr['land_role_badge']) ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($xr['requester_designation']) || !empty($xr['requester_emp_code'])): ?>
                                                <div class="text-muted mt-1" style="font-size:10.5px;">
                                                    <?= htmlspecialchars(trim(($xr['requester_designation'] ?? '') . (!empty($xr['requester_emp_code']) ? ' (' . $xr['requester_emp_code'] . ')' : ''))) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($xr['created_at'])): ?>
                                                <div class="text-dark mt-1 pt-1 border-top" style="font-size:10.5px;">
                                                    <i class="fa-regular fa-clock text-primary me-1"></i>
                                                    <strong><?= date('d M Y', strtotime($xr['created_at'])) ?></strong>
                                                    <span class="text-muted"><?= date('h:i A', strtotime($xr['created_at'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Project / Dept & Purpose -->
                                        <td>
                                            <div class="d-flex flex-wrap gap-1 mb-1">
                                                <?php if (!empty($xr['project_name'])): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10px;">
                                                        <i class="fa-solid fa-building me-1"></i><?= htmlspecialchars($xr['project_name']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($xr['branch_name'])): ?>
                                                    <span class="badge bg-light text-dark border" style="font-size:10px;">
                                                        <i class="fa-solid fa-location-dot me-1"></i><?= htmlspecialchars($xr['branch_name']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($xr['dept_name'])): ?>
                                                    <span class="badge bg-secondary-subtle text-secondary border" style="font-size:10px;">
                                                        <?= htmlspecialchars($xr['dept_name']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-dark" style="font-size:11.5px;line-height:1.4;">
                                                <?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/', ' ', trim((string)$xr['purpose'])) ?: '—', 0, 175, '...')) ?>
                                            </div>
                                            <?php if (!empty($xr['extra_note'])): ?>
                                                <div class="text-info fw-semibold mt-1" style="font-size:10.5px;">
                                                    <i class="fa-solid fa-circle-info me-1"></i><?= htmlspecialchars($xr['extra_note']) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($xr['req_attachment'])): ?>
                                                <div class="mt-1 no-print">
                                                    <a href="<?= htmlspecialchars(lprExternalHref($base_url, $xr['req_attachment'])) ?>"
                                                       target="_blank"
                                                       class="badge bg-light text-dark border text-decoration-none" style="font-size:9.5px;">
                                                        <i class="fa-solid fa-paperclip me-1"></i>Request Doc
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Approval Chain (Who & When) -->
                                        <td>
                                            <?php foreach (($xr['approval_stages'] ?? []) as $stObj): ?>
                                                <?= $renderXmStage($stObj) ?>
                                            <?php endforeach; ?>
                                        </td>

                                        <!-- Requested / Approved / Paid Amounts -->
                                        <td class="text-end">
                                            <div class="text-muted" style="font-size:10px;">Requested</div>
                                            <div class="fw-bold <?= $isRejRow ? 'text-decoration-line-through text-danger' : 'text-dark' ?>">
                                                <?= lprFmtMoney($xr['requested_amount'] ?? 0) ?>
                                            </div>

                                            <?php if ((float)($xr['approved_amount'] ?? 0) > 0 && !$isRejRow): ?>
                                                <div class="text-muted mt-1" style="font-size:10px;">Approved</div>
                                                <div class="fw-semibold text-primary">
                                                    <?= lprFmtMoney($xr['approved_amount']) ?>
                                                </div>
                                            <?php endif; ?>

                                            <div class="text-muted mt-1" style="font-size:10px;">Disbursed (Paid)</div>
                                            <div class="fw-bold <?= $isPaidRow ? 'text-success' : 'text-muted' ?>">
                                                <?= lprFmtMoney($xr['paid_amount'] ?? 0) ?>
                                            </div>
                                        </td>

                                        <!-- Post-Approval Disbursement Details -->
                                        <td>
                                            <div class="mb-1">
                                                <span class="badge bg-<?= htmlspecialchars($xr['status_badge'] ?? 'secondary') ?>" style="font-size:10px;">
                                                    <?= htmlspecialchars($xr['status_label'] ?? 'Pending') ?>
                                                </span>
                                            </div>
                                            <?php if ($isPaidRow): ?>
                                                <div style="font-size:11px;">
                                                    <span class="text-muted">Paid By:</span>
                                                    <strong class="text-dark"><?= htmlspecialchars($xr['paid_by_name'] ?: 'Accounts') ?></strong>
                                                </div>
                                                <?php if (!empty($xr['paid_at'])): ?>
                                                    <div class="text-dark" style="font-size:10.5px;">
                                                        <i class="fa-regular fa-calendar-check text-success me-1"></i>
                                                        <?= date('d M Y, h:i A', strtotime($xr['paid_at'])) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($xr['payment_method'])): ?>
                                                    <div class="text-muted" style="font-size:10.5px;">
                                                        Method: <strong class="text-dark"><?= htmlspecialchars($xr['payment_method']) ?></strong>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($xr['coa_code']) || !empty($xr['coa_name'])): ?>
                                                    <div class="text-muted" style="font-size:10px;">
                                                        A/C: <?= !empty($xr['coa_code']) ? '<code>' . htmlspecialchars($xr['coa_code']) . '</code> ' : '' ?><?= htmlspecialchars($xr['coa_name'] ?? '') ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($xr['journal_number'])): ?>
                                                    <div class="text-primary fw-semibold" style="font-size:10.5px;">
                                                        Voucher: <?= htmlspecialchars($xr['journal_number']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="mt-1 d-flex flex-wrap gap-1 no-print">
                                                    <a href="<?= $base_url ?>/print-debit-voucher?module=<?= urlencode($xr['voucher_module']) ?>&id=<?= (int)$xr['record_id'] ?>"
                                                       target="_blank"
                                                       class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none" style="font-size:9.5px;">
                                                        <i class="fa-solid fa-file-invoice-dollar me-1"></i>Debit Voucher
                                                    </a>
                                                    <?php if (!empty($xr['payment_attachment'])): ?>
                                                        <a href="<?= htmlspecialchars(lprExternalHref($base_url, $xr['payment_attachment'])) ?>"
                                                           target="_blank"
                                                           class="badge bg-info-subtle text-info border border-info-subtle text-decoration-none" style="font-size:9.5px;">
                                                            <i class="fa-solid fa-receipt me-1"></i>Receipt
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php elseif ($isRejRow): ?>
                                                <div class="text-danger small">Not disbursed (Rejected)</div>
                                            <?php else: ?>
                                                <div class="text-muted small">Awaiting completion of approval / payout</div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- 360° Timeline Detail Modal Trigger -->
                                        <td class="text-center no-print">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-dark btn-xm-details"
                                                    data-xm-module="<?= htmlspecialchars($xr['module_key']) ?>"
                                                    data-xm-id="<?= (int)$xr['record_id'] ?>"
                                                    title="View Full Requisition, Approval Notes &amp; Disbursement Timeline">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($xmRows)): ?>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="5" class="text-end">
                                        FILTERED CROSS-MODULE TOTALS (<?= number_format((int)($xmFilteredTotals['total_count'] ?? 0)) ?> Records &middot; Active: <?= number_format((int)($xmFilteredTotals['active_count'] ?? 0)) ?> &middot; Paid: <?= number_format((int)($xmFilteredTotals['paid_count'] ?? 0)) ?> &middot; Rejected: <?= number_format((int)($xmFilteredTotals['rejected_count'] ?? 0)) ?>):
                                    </td>
                                    <td class="text-end">
                                        <div class="small text-muted fw-normal">Gross: <?= lprFmtMoney($xmFilteredTotals['gross_requested_amount'] ?? 0) ?></div>
                                        <div class="text-primary">Valid: <?= lprFmtMoney($xmFilteredTotals['active_requested_amount'] ?? 0) ?></div>
                                        <div class="text-success">Paid: <?= lprFmtMoney($xmFilteredTotals['paid_amount'] ?? 0) ?></div>
                                    </td>
                                    <td colspan="2" class="small">
                                        <div><span class="text-primary">Approved Unpaid:</span> <strong><?= lprFmtMoney($xmFilteredTotals['approved_unpaid_amount'] ?? 0) ?></strong></div>
                                        <div><span class="text-warning-emphasis">Pending:</span> <strong><?= lprFmtMoney($xmFilteredTotals['pending_amount'] ?? 0) ?></strong></div>
                                        <div><span class="text-danger">Rejected:</span> <strong><?= lprFmtMoney($xmFilteredTotals['rejected_amount'] ?? 0) ?></strong></div>
                                    </td>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Cross-Module Pagination Footer -->
            <?php if (($xmPagination['totalPages'] ?? 1) > 1): ?>
                <div class="card-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
                    <div class="small text-muted">
                        Page <strong><?= (int)$xmPagination['currentPage'] ?></strong> of <strong><?= (int)$xmPagination['totalPages'] ?></strong>
                    </div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <?php
                            $xCurr = (int)$xmPagination['currentPage'];
                            $xTot  = (int)$xmPagination['totalPages'];
                            $xPp   = $xmPagination['perPage'] ?? 50;
                            ?>
                            <li class="page-item <?= $xCurr <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_per_page' => $xPp, 'xm_page' => max(1, $xCurr - 1)], '/con-land-purchase-report', 'crossModuleSection')) ?>">Prev</a>
                            </li>
                            <?php for ($xp = max(1, $xCurr - 2); $xp <= min($xTot, $xCurr + 2); $xp++): ?>
                                <li class="page-item <?= $xp === $xCurr ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_per_page' => $xPp, 'xm_page' => $xp], '/con-land-purchase-report', 'crossModuleSection')) ?>"><?= $xp ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $xCurr >= $xTot ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(lprBuildUrl($base_url, $combinedQueryState, ['xm_per_page' => $xPp, 'xm_page' => min($xTot, $xCurr + 1)], '/con-land-purchase-report', 'crossModuleSection')) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- 360° Cross-Module Requisition, Approval & Disbursement Timeline Modal -->
<div class="modal fade" id="lprCrossModuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title fs-6 fw-bold" id="lprXmModalTitle">
                    <i class="fa-solid fa-layer-group me-2"></i>Requisition, Approval &amp; Disbursement Timeline
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" id="lprXmModalBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div>Loading complete audit timeline...</div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 360° Land Deal, Approvals, Payments & Deed Modal -->
<div class="modal fade" id="lprDealDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title fs-6 fw-bold" id="lprModalTitle">
                    <i class="fa-solid fa-map-location-dot me-2"></i>Land Deal &amp; Purchase Lifecycle Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" id="lprModalBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div>Loading Land Deal &amp; Approval Timeline...</div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = <?= json_encode($base_url) ?>;
    const modalEl = document.getElementById('lprDealDetailsModal');
    const modalBody = document.getElementById('lprModalBody');
    const modalTitle = document.getElementById('lprModalTitle');

    function esc(v) {
        if (v === null || v === undefined || v === '') return '—';
        const d = document.createElement('div');
        d.textContent = String(v);
        return d.innerHTML;
    }

    function fmtMoney(v) {
        const n = parseFloat(v || 0);
        return '৳ ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function extUrl(link) {
        if (!link) return '#';
        const s = String(link).trim();
        if (/^https?:\/\//i.test(s)) return s;
        return baseUrl.replace(/\/$/, '') + '/public/' + s.replace(/^\//, '');
    }

    document.querySelectorAll('.btn-lpr-details').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const laId = this.getAttribute('data-la-id');
            if (!laId || !modalEl) return;

            const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modalTitle.innerHTML = '<i class="fa-solid fa-map-location-dot me-2"></i>Land Deal #' + esc(laId) + ' — Full Lifecycle Breakdown';
            modalBody.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border text-primary mb-2"></div><div>Loading details...</div></div>';
            bsModal.show();

            fetch(baseUrl + '/con-land-purchase-report/deal-details/' + encodeURIComponent(laId), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.deal) {
                    modalBody.innerHTML = '<div class="alert alert-danger mb-0">' + esc((res && res.message) || 'Failed to load details.') + '</div>';
                    return;
                }
                const d = res.deal;
                const reqs = res.requisitions || [];
                const bays = res.bayanas || [];
                const regs = res.registrations || [];

                let html = '';
                // 1. Land Deal Summary Card
                html += '<div class="card border shadow-sm mb-3"><div class="card-body p-3">';
                html += '<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 border-bottom pb-2 mb-2">';
                html += '<div><h6 class="fw-bold text-primary mb-0">' + esc(d.effective_project_name) + '</h6>';
                html += '<div class="small text-muted">Landowner: <strong>' + esc(d.land_owner_name) + '</strong>' + (d.land_owner_phone ? ' (' + esc(d.land_owner_phone) + ')' : '') + '</div></div>';
                html += '<span class="badge bg-dark text-uppercase">Stage: ' + esc(d.status) + '</span></div>';
                html += '<div class="row g-2 small">';
                html += '<div class="col-md-3"><strong>Location:</strong> ' + esc(d.location) + '</div>';
                html += '<div class="col-md-3"><strong>Area &amp; Rate:</strong> ' + esc(d.total_area) + ' ' + esc(d.area_unit) + ' @ ' + fmtMoney(d.price_per_unit) + '</div>';
                html += '<div class="col-md-3"><strong>Agreed Valuation:</strong> <span class="text-primary fw-bold">' + fmtMoney(d.total_amount) + '</span></div>';
                html += '<div class="col-md-3"><strong>Receiver:</strong> ' + esc(d.land_receiver_name) + '</div>';
                html += '<div class="col-md-6"><strong>Media / Broker:</strong> ' + esc(d.media_broker_info) + '</div>';
                html += '<div class="col-md-6"><strong>Power of Attorney (POA):</strong> ' + esc(d.power_of_attorney) + '</div>';
                if (d.remarks) {
                    html += '<div class="col-12"><strong>Remarks:</strong> ' + esc(d.remarks) + '</div>';
                }
                html += '</div></div></div>';

                // 2. Requisitions, Approvals & Disbursement Table
                html += '<h6 class="fw-bold mb-2"><i class="fa-solid fa-file-invoice-dollar text-primary me-1"></i>Requisitions, Approvers &amp; Accounts Disbursements (' + reqs.length + ')</h6>';
                if (reqs.length === 0) {
                    html += '<div class="alert alert-light border small">No fund requisitions submitted for this deal yet.</div>';
                } else {
                    html += '<div class="table-responsive mb-3"><table class="table table-sm table-bordered align-middle small mb-0">';
                    html += '<thead class="table-light"><tr><th>Req #</th><th>Type &amp; Purpose</th><th>Requested By</th><th>Purchase Head</th><th>Operation Head</th><th>Accounts Head</th><th>Management</th><th class="text-end">Amount</th><th>Payment Info</th></tr></thead><tbody>';
                    reqs.forEach(function (rq) {
                        const ch = rq.approval_chain || {};
                        const isBulkRq = !!rq.is_csv_backlog;
                        const cellStage = function (st) {
                            if (!st) return '—';
                            const s = String(st.status || 'n/a');
                            let htmlS = '<span class="fw-semibold text-capitalize">' + esc(s.replace('_', ' ')) + '</span>';
                            if (st.by) htmlS += '<br><span class="text-dark">' + esc(st.by) + '</span>';
                            if (st.at && st.at.indexOf('0000-00-00') === -1) htmlS += '<br><span class="text-muted" style="font-size:10px;">' + esc(st.at) + '</span>';
                            if (st.note) htmlS += '<br><em class="text-muted" style="font-size:10px;">"' + esc(st.note) + '"</em>';
                            return htmlS;
                        };
                        let payCell = '<span class="badge bg-' + esc(rq.workflow_stage_badge || 'secondary') + '">' + esc(rq.workflow_stage_label) + '</span>';
                        if (rq.is_req_paid) {
                            if (isBulkRq) {
                                payCell += '<div class="mt-1 text-muted">Source: <strong>Backlog CSV</strong></div>';
                            } else {
                                payCell += '<div class="mt-1">By: <strong>' + esc(rq.paid_by_name || 'Accounts') + '</strong></div>';
                            }
                            if (rq.payment_method) payCell += '<div>Method: ' + esc(rq.payment_method) + '</div>';
                            if (rq.transaction_no) payCell += '<div>Ref: <code>' + esc(rq.transaction_no) + '</code></div>';
                            if (rq.journal_number) payCell += '<div class="text-primary fw-bold">' + esc(rq.journal_number) + '</div>';
                            payCell += '<div class="mt-1"><a href="' + baseUrl + '/print-debit-voucher?module=land_requisition&id=' + encodeURIComponent(rq.req_id) + '" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:10px;">Debit Voucher</a></div>';
                        }
                        html += '<tr>';
                        html += '<td class="fw-bold">LFR-' + esc(rq.req_id) + (isBulkRq ? '<br><span class="badge bg-dark" style="font-size:9px;">CSV Backlog</span>' : '') + '<br><span class="text-muted" style="font-size:10px;">' + esc(rq.req_created_at) + '</span></td>';
                        html += '<td><strong>' + esc(rq.requisition_type) + '</strong>' + (rq.cost_purpose ? ' (' + esc(rq.cost_purpose) + ')' : '') + '<br><span class="text-muted">' + esc(rq.req_purpose) + '</span></td>';
                        html += '<td>' + (isBulkRq ? '<span class="text-muted" style="font-size:10px;">Uploaded By:</span><br>' : '') + '<strong>' + esc(rq.requester_name) + '</strong>' + (!isBulkRq && rq.requester_role ? '<br><span class="text-muted">' + esc(rq.requester_role) + '</span>' : '') + '</td>';
                        if (isBulkRq) {
                            html += '<td colspan="4" class="text-center bg-light"><span class="badge bg-dark">Backlog (CSV Uploaded)</span><div class="text-muted mt-1" style="font-size:10px;">Pre-ERP Approved Historical Record</div></td>';
                        } else {
                            html += '<td>' + cellStage(ch.purchase_head) + '</td>';
                            html += '<td>' + cellStage(ch.op_head) + '</td>';
                            html += '<td>' + cellStage(ch.accounts_head) + '</td>';
                            html += '<td>' + cellStage(ch.management) + '</td>';
                        }
                        html += '<td class="text-end fw-bold">' + fmtMoney(rq.requested_amount) + '</td>';
                        html += '<td>' + payCell + '</td>';
                        html += '</tr>';
                    });
                    html += '</tbody></table></div>';
                }

                // 3. Post-Payment Execution: Bayana & Deed Registration
                html += '<div class="row ">';
                html += '<div class="col-md-6"><h6 class="fw-bold mb-2"><i class="fa-solid fa-handshake text-info me-1"></i>Bayana Execution Records (' + bays.length + ')</h6>';
                if (bays.length === 0) {
                    html += '<div class="alert alert-light border small mb-0">No separate Bayana execution entries recorded.</div>';
                } else {
                    html += '<table class="table table-sm table-bordered small mb-0"><thead class="table-light"><tr><th>Date</th><th>Amount</th><th>Method &amp; Ref</th><th>Doc</th></tr></thead><tbody>';
                    bays.forEach(function (b) {
                        const docBtn = b.bayana_document_link ? '<a href="' + extUrl(b.bayana_document_link) + '" target="_blank">Open</a>' : '—';
                        html += '<tr><td>' + esc(b.payment_date) + '</td><td class="fw-bold">' + fmtMoney(b.payment_amount) + '</td><td>' + esc(b.payment_method) + (b.transaction_no ? ' (' + esc(b.transaction_no) + ')' : '') + (b.remarks ? '<br><span class="text-muted">' + esc(b.remarks) + '</span>' : '') + '</td><td>' + docBtn + '</td></tr>';
                    });
                    html += '</tbody></table>';
                }
                html += '</div>';

                html += '<div class="col-md-6"><h6 class="fw-bold mb-2"><i class="fa-solid fa-file-signature text-success me-1"></i>Deed Registration &amp; Mutation (' + regs.length + ')</h6>';
                if (regs.length === 0) {
                    html += '<div class="alert alert-light border small mb-0">Deed registration not completed yet.</div>';
                } else {
                    html += '<table class="table table-sm table-bordered small mb-0"><thead class="table-light"><tr><th>Deed No &amp; Date</th><th>Registry Office</th><th>Reg. Cost</th><th>Mutation</th><th>Deed Copy</th></tr></thead><tbody>';
                    regs.forEach(function (rg) {
                        const deedBtn = rg.deed_document_link ? '<a href="' + extUrl(rg.deed_document_link) + '" target="_blank" class="fw-bold text-success">View Deed</a>' : '—';
                        html += '<tr><td class="fw-bold">' + esc(rg.registration_no) + '<br><span class="text-muted">' + esc(rg.registration_date) + '</span></td><td>' + esc(rg.sub_registry_office) + '</td><td>' + fmtMoney(rg.registration_cost) + '</td><td><strong>' + esc(rg.mutation_status) + '</strong>' + (rg.mutation_date ? '<br><span class="text-muted">' + esc(rg.mutation_date) + '</span>' : '') + '</td><td>' + deedBtn + '</td></tr>';
                    });
                    html += '</tbody></table>';
                }
                html += '</div></div>';

                modalBody.innerHTML = html;
            })
            .catch(function () {
                modalBody.innerHTML = '<div class="alert alert-danger mb-0">Network error while loading deal details.</div>';
            });
        });
    });

    // Cross-Module 360° Requisition, Approval & Disbursement Timeline Modal
    const xmModalEl    = document.getElementById('lprCrossModuleModal');
    const xmModalBody  = document.getElementById('lprXmModalBody');
    const xmModalTitle = document.getElementById('lprXmModalTitle');

    function fmtDateTime(dt) {
        if (!dt) return '—';
        const d = new Date(String(dt).replace(' ', 'T'));
        if (isNaN(d.getTime())) return esc(dt);
        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' +
               d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
    }

    document.querySelectorAll('.btn-xm-details').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const modKey = this.getAttribute('data-xm-module');
            const recId  = this.getAttribute('data-xm-id');
            if (!modKey || !recId || !xmModalEl) return;

            const bsModal = bootstrap.Modal.getOrCreateInstance(xmModalEl);
            xmModalTitle.innerHTML = '<i class="fa-solid fa-layer-group me-2"></i>Loading Requisition Timeline...';
            xmModalBody.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border text-primary mb-2"></div><div>Fetching requisition, approvals &amp; disbursement log...</div></div>';
            bsModal.show();

            fetch(baseUrl + '/con-land-purchase-report/cross-module-detail?module=' + encodeURIComponent(modKey) + '&id=' + encodeURIComponent(recId), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.record) {
                    xmModalBody.innerHTML = '<div class="alert alert-danger mb-0">' + esc((res && res.message) || 'Failed to load record details.') + '</div>';
                    return;
                }
                const rec = res.record;
                xmModalTitle.innerHTML = '<i class="fa-solid ' + esc(rec.module_icon || 'fa-layer-group') + ' me-2"></i>' + esc(rec.ref_code) + ' — ' + esc(rec.module_name);

                let html = '';
                // 1. Header Summary Card
                html += '<div class="card border shadow-sm mb-3"><div class="card-body p-3">';
                html += '<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 border-bottom pb-2 mb-2">';
                html += '<div><h6 class="fw-bold text-primary mb-1">' + esc(rec.ref_code) + ' &middot; ' + esc(rec.category_label) + '</h6>';
                html += '<div class="small text-muted">Requested By: <strong class="text-dark">' + esc(rec.requester_name) + '</strong> (' + esc(rec.land_role_badge) + ') on <strong>' + fmtDateTime(rec.created_at) + '</strong></div></div>';
                html += '<span class="badge bg-' + esc(rec.status_badge || 'secondary') + ' px-2 py-1">' + esc(rec.status_label) + '</span></div>';

                html += '<div class="row g-2 small mb-2">';
                html += '<div class="col-md-4"><div class="p-2 rounded bg-light border"><div class="text-muted" style="font-size:10px;">REQUESTED AMOUNT</div><div class="fw-bold fs-6 text-dark">' + fmtMoney(rec.requested_amount) + '</div></div></div>';
                html += '<div class="col-md-4"><div class="p-2 rounded bg-light border"><div class="text-muted" style="font-size:10px;">APPROVED AMOUNT</div><div class="fw-bold fs-6 text-primary">' + fmtMoney(rec.approved_amount) + '</div></div></div>';
                html += '<div class="col-md-4"><div class="p-2 rounded bg-success-subtle border border-success-subtle"><div class="text-success" style="font-size:10px;">DISBURSED / PAID AMOUNT</div><div class="fw-bold fs-6 text-success">' + fmtMoney(rec.paid_amount) + '</div></div></div>';
                html += '</div>';

                html += '<div class="row g-2 small">';
                html += '<div class="col-md-4"><strong>Project:</strong> ' + esc(rec.project_name) + '</div>';
                html += '<div class="col-md-4"><strong>Department:</strong> ' + esc(rec.dept_name) + '</div>';
                html += '<div class="col-md-4"><strong>Branch / Location:</strong> ' + esc(rec.branch_name) + '</div>';
                html += '<div class="col-12 mt-2"><strong>Purpose / Justification:</strong><div class="p-2 mt-1 rounded bg-light border text-dark" style="white-space:pre-wrap;">' + esc(rec.purpose) + '</div></div>';
                if (rec.extra_note) {
                    html += '<div class="col-12 text-info fw-semibold"><i class="fa-solid fa-circle-info me-1"></i>' + esc(rec.extra_note) + '</div>';
                }
                html += '</div></div></div>';

                // 2. Step-by-Step Approval Chain Table
                const stages = rec.approval_stages || [];
                html += '<h6 class="fw-bold mb-2"><i class="fa-solid fa-list-check text-primary me-1"></i>Approval Chain Audit Trail</h6>';
                html += '<div class="table-responsive mb-3"><table class="table table-sm table-bordered align-middle small mb-0">';
                html += '<thead class="table-light"><tr><th>Approval Stage</th><th>Status</th><th>Approved / Actioned By</th><th>Date &amp; Time</th><th>Remarks / Note</th></tr></thead><tbody>';
                stages.forEach(function (st) {
                    const s = String(st.status || 'pending').toLowerCase();
                    if (s === 'not_required' || s === 'n/a') return;
                    let bCls = 'bg-warning text-dark';
                    let sTxt = s.replace('_', ' ');
                    if (s === 'approved') { bCls = 'bg-success'; }
                    else if (s === 'rejected') { bCls = 'bg-danger'; }
                    else if (s === 'bypassed') { bCls = 'bg-info'; sTxt = 'Mgmt Override'; }
                    html += '<tr>';
                    html += '<td class="fw-bold">' + esc(st.stage) + '</td>';
                    html += '<td><span class="badge ' + bCls + ' text-capitalize">' + esc(sTxt) + '</span></td>';
                    html += '<td><strong>' + esc(st.by) + '</strong></td>';
                    html += '<td>' + fmtDateTime(st.at) + '</td>';
                    html += '<td class="text-muted">' + esc(st.note) + '</td>';
                    html += '</tr>';
                });
                html += '</tbody></table></div>';

                // 3. Post-Approval Disbursement & Documents
                html += '<h6 class="fw-bold mb-2"><i class="fa-solid fa-money-check-dollar text-success me-1"></i>Post-Approval Disbursement &amp; Vouchers</h6>';
                html += '<div class="card border shadow-sm"><div class="card-body p-3 small">';
                if (rec.is_paid) {
                    html += '<div class="row g-2">';
                    html += '<div class="col-md-4"><strong>Disbursed By:</strong> ' + esc(rec.paid_by_name || 'Accounts') + '</div>';
                    html += '<div class="col-md-4"><strong>Disbursed Date &amp; Time:</strong> ' + fmtDateTime(rec.paid_at) + '</div>';
                    html += '<div class="col-md-4"><strong>Payment Method:</strong> ' + esc(rec.payment_method) + '</div>';
                    html += '<div class="col-md-6"><strong>Account (COA):</strong> ' + (rec.coa_code ? '<code>' + esc(rec.coa_code) + '</code> ' : '') + esc(rec.coa_name) + '</div>';
                    html += '<div class="col-md-6"><strong>Journal / Payment Voucher:</strong> <span class="text-primary fw-bold">' + esc(rec.journal_number) + '</span></div>';
                    if (rec.payment_note) {
                        html += '<div class="col-12"><strong>Accounts Note:</strong> ' + esc(rec.payment_note) + '</div>';
                    }
                    html += '<div class="col-12 mt-2 d-flex flex-wrap gap-2">';
                    html += '<a href="' + baseUrl + '/print-debit-voucher?module=' + encodeURIComponent(rec.voucher_module) + '&id=' + encodeURIComponent(rec.record_id) + '" target="_blank" class="btn btn-sm btn-primary"><i class="fa-solid fa-file-invoice-dollar me-1"></i>Open Debit Voucher</a>';
                    if (rec.payment_attachment) {
                        html += '<a href="' + extUrl(rec.payment_attachment) + '" target="_blank" class="btn btn-sm btn-outline-info"><i class="fa-solid fa-receipt me-1"></i>Payment Receipt</a>';
                    }
                    if (rec.req_attachment) {
                        html += '<a href="' + extUrl(rec.req_attachment) + '" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-paperclip me-1"></i>Request Attachment</a>';
                    }
                    html += '</div></div>';
                } else {
                    html += '<div class="text-muted">This requisition has not been disbursed yet (Current status: <strong>' + esc(rec.status_label) + '</strong>).</div>';
                    if (rec.req_attachment) {
                        html += '<div class="mt-2"><a href="' + extUrl(rec.req_attachment) + '" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-paperclip me-1"></i>View Request Attachment</a></div>';
                    }
                }
                html += '</div></div>';

                xmModalBody.innerHTML = html;
            })
            .catch(function () {
                xmModalBody.innerHTML = '<div class="alert alert-danger mb-0">Network error while loading requisition timeline.</div>';
            });
        });
    });
});
</script>
