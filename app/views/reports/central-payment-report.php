<?php
$base_url    = $GLOBALS['base_url'] ?? '';
$page_title  = $page_title ?? 'Central Payment Report';
$rows        = $rows ?? [];
$summary     = $summary ?? [];
$filters     = $filters ?? [];
$pagination  = $pagination ?? [];
$modulesList = $modulesList ?? [];

function cprFmtMoney($val) {
    return '&#2547; ' . number_format((float)$val, 2);
}

function cprFmtCompact($val) {
    $v = (float)$val;
    if ($v >= 10000000) return '&#2547; ' . number_format($v / 10000000, 2) . ' Cr';
    if ($v >= 100000)   return '&#2547; ' . number_format($v / 100000, 2) . ' L';
    if ($v >= 1000)     return '&#2547; ' . number_format($v / 1000, 2) . ' K';
    return '&#2547; ' . number_format($v, 2);
}

function cprBuildUrl($base_url, $filters, $overrides = [], $path = '/central-payment-report') {
    $params = array_merge($filters, $overrides);
    $clean  = [];
    foreach ($params as $k => $v) {
        if (is_array($v)) {
            $arr = array_values(array_filter($v, function ($item) {
                return $item !== '' && $item !== null;
            }));
            if (!empty($arr)) {
                $clean[$k] = $arr;
            }
        } elseif ($v !== '' && $v !== null) {
            $clean[$k] = $v;
        }
    }
    return $base_url . $path . (!empty($clean) ? '?' . http_build_query($clean) : '');
}

$selectedModules = array_values(array_filter((array)($filters['modules'] ?? []), function ($v) {
    return is_string($v) && trim($v) !== '';
}));
$totalPoReqAmt = (float)($summary['total_po_req_amount'] ?? 0);
$totalPaidAmt  = (float)($summary['total_paid_amount'] ?? 0);
$totalDueAmt   = (float)($summary['total_due_amount'] ?? 0);
$paidPct       = $totalPoReqAmt > 0 ? min(100, round(($totalPaidAmt / $totalPoReqAmt) * 100, 1)) : 0;
$moduleStats   = $summary['module_stats'] ?? [];

$hasActiveFilters = !empty($selectedModules)
    || !empty($filters['project_id'])
    || !empty($filters['vendor_id'])
    || !empty($filters['payment_status'])
    || !empty($filters['start_date'])
    || !empty($filters['end_date'])
    || !empty($filters['search']);

$dateBasisLabel = (($filters['date_type'] ?? 'payment_date') === 'request_date') ? 'PO / Request Date' : 'Payment Date';
$startRaw = trim($filters['start_date'] ?? '');
$endRaw   = trim($filters['end_date'] ?? '');
if ($startRaw !== '' && $endRaw !== '') {
    $activeDateLabel = date('d M Y', strtotime($startRaw)) . ' to ' . date('d M Y', strtotime($endRaw));
} elseif ($startRaw !== '') {
    $activeDateLabel = 'From ' . date('d M Y', strtotime($startRaw));
} elseif ($endRaw !== '') {
    $activeDateLabel = 'Up to ' . date('d M Y', strtotime($endRaw));
} else {
    $activeDateLabel = 'All Dates';
}
?>

<style>
.cpr-kpi-card {
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    background: #ffffff;
    overflow: hidden;
    position: relative;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.cpr-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08) !important;
}
.cpr-kpi-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    color: #64748b;
    margin-bottom: 4px;
}
.cpr-kpi-value {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
}
.cpr-kpi-sub {
    font-size: 11.5px;
    color: #64748b;
}
.cpr-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}
.cpr-accent {
    height: 3px;
    width: 100%;
    position: absolute;
    bottom: 0;
    left: 0;
}
.cpr-table th {
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.02em;
    vertical-align: middle;
    white-space: nowrap;
}
.cpr-table thead th {
    background-color: #1e293b !important;
    color: #ffffff !important;
    border-color: #334155 !important;
}
.cpr-table td {
    font-size: 12.5px;
    vertical-align: middle;
}
.cpr-filter-card .select2-container--default .select2-selection--single {
    min-height: 38px;
    height: 38px;
    border: 1px solid #dee2e6;
    border-radius: 6px;
}
.cpr-filter-card .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 36px;
    font-size: 12.5px;
}
.cpr-filter-card .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
}
.cpr-filter-card .select2-container--default .select2-selection--multiple {
    min-height: 38px;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 2px 6px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
}
.cpr-filter-card .select2-container--default.select2-container--focus .select2-selection--multiple {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.15);
}
.cpr-filter-card .select2-container--default .select2-selection--multiple .select2-selection__choice {
    background-color: #1e293b;
    border: 1px solid #1e293b;
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 600;
    border-radius: 4px;
    padding: 2px 6px 2px 20px;
    margin-top: 2px;
    margin-bottom: 2px;
}
.cpr-filter-card .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #cbd5e1;
    border-right: 1px solid #475569;
    padding: 0 5px;
}
.cpr-filter-card .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    background-color: #ef4444;
    color: #ffffff;
}
.cpr-filter-card .select2-container--default .select2-search--inline .select2-search__field {
    font-size: 12.5px;
    margin-top: 4px;
}
.cpr-mod-summary-table th {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    background: #f8fafc;
    color: #334155;
    white-space: nowrap;
}
.cpr-mod-summary-table td {
    font-size: 12.5px;
    vertical-align: middle;
}
</style>

<div class="container-fluid">
    <!-- Page Header & Breadcrumb -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div class="my-auto">
            <h3 class="page-title fw-semibold fs-18 mb-1">
                <i class="bi bi-bank2 text-primary me-2"></i><?= htmlspecialchars($page_title) ?>
            </h3>
            <div class="d-flex">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= $base_url ?>/<?= function_exists('getRoleDashboardRoute') ? ltrim(getRoleDashboardRoute(), '/') : 'home' ?>">Dashboard</a></li>
                    <li class="breadcrumb-item active">Central Payment Report</li>
                </ol>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <a href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, [], '/central-payment-report/export')) ?>"
               id="cprExportBtn"
               data-base-path="<?= htmlspecialchars($base_url . '/central-payment-report/export') ?>"
               class="btn btn-success btn-sm shadow-sm fw-semibold">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
            <a href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['per_page' => ($pagination['perPage'] ?? 25), 'page' => ($pagination['currentPage'] ?? 1)], '/central-payment-report/print')) ?>"
               id="cprPrintBtn"
               data-base-path="<?= htmlspecialchars($base_url . '/central-payment-report/print') ?>"
               data-page="<?= (int)($pagination['currentPage'] ?? 1) ?>"
               target="_blank"
               class="btn btn-outline-secondary btn-sm shadow-sm fw-semibold">
                <i class="bi bi-printer me-1"></i> Print
            </a>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="row  mb-3">
        <!-- 1. Total Payments -->
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card cpr-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="cpr-kpi-label text-uppercase">Total Payments</div>
                        <div class="cpr-kpi-value">
                            <?= number_format((int)($summary['total_payments'] ?? 0)) ?>
                        </div>
                        <div class="cpr-kpi-sub mt-1">
                            Across <strong><?= number_format((int)($summary['total_docs'] ?? 0)) ?></strong> POs / Requests
                        </div>
                    </div>
                    <div class="cpr-kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
                <div class="cpr-accent bg-primary"></div>
            </div>
        </div>

        <!-- 2. Total PO / Request Amount -->
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card cpr-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="cpr-kpi-label text-uppercase">Total PO / Request Amt</div>
                        <div class="cpr-kpi-value text-dark"><?= cprFmtCompact($totalPoReqAmt) ?></div>
                        <div class="cpr-kpi-sub mt-1"><?= cprFmtMoney($totalPoReqAmt) ?></div>
                    </div>
                    <div class="cpr-kpi-icon bg-info-subtle text-info">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                </div>
                <div class="cpr-accent bg-info"></div>
            </div>
        </div>

        <!-- 3. Total Paid Amount -->
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card cpr-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="cpr-kpi-label text-uppercase">Total Disbursed (Paid)</div>
                        <div class="cpr-kpi-value text-success"><?= cprFmtCompact($totalPaidAmt) ?></div>
                        <div class="cpr-kpi-sub mt-1">
                            <?= cprFmtMoney($totalPaidAmt) ?>
                            <span class="badge bg-success-subtle text-success ms-1"><?= $paidPct ?>%</span>
                        </div>
                    </div>
                    <div class="cpr-kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
                <div class="cpr-accent bg-success"></div>
            </div>
        </div>

        <!-- 4. Remaining Partial Balance -->
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card cpr-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="cpr-kpi-label text-uppercase">Remaining Partial Balance</div>
                        <div class="cpr-kpi-value text-danger"><?= cprFmtCompact($totalDueAmt) ?></div>
                        <div class="cpr-kpi-sub mt-1">
                            Fully Paid: <strong><?= number_format((int)($summary['fully_paid_docs'] ?? 0)) ?></strong>
                            &middot; Partial: <strong><?= number_format((int)($summary['partially_paid_docs'] ?? 0)) ?></strong>
                        </div>
                    </div>
                    <div class="cpr-kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <div class="cpr-accent bg-danger"></div>
            </div>
        </div>
    </div>

    <!-- Quick Module Filter Pills (Multi-Select Toggle) -->
    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap" id="cprModulePills">
        <?php $pillPerPage = $pagination['perPage'] ?? 25; ?>
        <a href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['modules' => [], 'per_page' => $pillPerPage, 'page' => 1])) ?>"
           data-module=""
           class="btn btn-sm rounded-pill px-3 fw-semibold cpr-module-pill <?= empty($selectedModules) ? 'btn-primary' : 'btn-outline-secondary' ?>">
            All Modules
        </a>
        <?php foreach ($modulesList as $mKey => $mMeta): ?>
            <?php
            $mActive    = in_array($mKey, $selectedModules, true);
            $mCnt       = (int)($moduleStats[$mKey]['count'] ?? 0);
            $showBadge  = empty($selectedModules) || $mActive;
            $badgeClass = $mActive
                ? 'bg-light text-dark'
                : ($mCnt > 0 ? 'bg-secondary text-white' : 'bg-light text-muted border');

            $toggledMods = $mActive
                ? array_values(array_diff($selectedModules, [$mKey]))
                : array_values(array_unique(array_merge($selectedModules, [$mKey])));
            ?>
            <a href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['modules' => $toggledMods, 'per_page' => $pillPerPage, 'page' => 1])) ?>"
               data-module="<?= htmlspecialchars($mKey) ?>"
               title="<?= $mActive ? 'Click to remove from selection' : 'Click to add/filter this module' ?>"
               class="btn btn-sm rounded-pill px-3 fw-semibold cpr-module-pill <?= $mActive ? 'btn-dark text-white' : 'btn-outline-secondary' ?>">
                <?php if ($mActive): ?><i class="bi bi-check2 me-1"></i><?php endif; ?>
                <?= htmlspecialchars($mMeta['short']) ?>
                <?php if ($showBadge): ?>
                    <span class="badge <?= $badgeClass ?> ms-1"><?= number_format($mCnt) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
        <?php if (!empty($selectedModules)): ?>
            <span class="small text-muted ms-1">
                <i class="bi bi-info-circle me-1"></i>Click pills to add/remove multiple modules
            </span>
        <?php endif; ?>
    </div>

    <!-- Filter Card -->
    <div class="card custom-card shadow-sm border-0 mb-3 bg-white cpr-filter-card">
        <div class="card-body p-3">
            <form method="GET" action="<?= $base_url ?>/central-payment-report" id="cprFilterForm">
                <input type="hidden" name="per_page" id="cprHiddenPerPage" value="<?= htmlspecialchars((string)($pagination['perPage'] ?? 25)) ?>">
                <div class="row g-2 align-items-end">
                    <!-- Multi-Select Payment Module Filter -->
                    <div class="col-xl-4 col-lg-6 col-md-12">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1 d-flex justify-content-between align-items-center" style="font-size: 11px;">
                            <span>Payment Module (Multi-Select)</span>
                            <?php if (!empty($selectedModules)): ?>
                                <span class="badge bg-primary-subtle text-primary" style="font-size: 10px;">
                                    <?= count($selectedModules) ?> selected
                                </span>
                            <?php endif; ?>
                        </label>
                        <select name="modules[]" id="cprModuleSelect" class="form-select form-select-sm cpr-select2-multi" multiple="multiple"
                                data-placeholder="All Payment Modules (Search &amp; select multiple)...">
                            <?php foreach ($modulesList as $mKey => $mMeta): ?>
                                <option value="<?= htmlspecialchars($mKey) ?>" <?= in_array($mKey, $selectedModules, true) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($mMeta['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Project Filter -->
                    <div class="col-xl-2 col-lg-3 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Project
                        </label>
                        <select name="project_id" class="form-select form-select-sm cpr-select2">
                            <option value="">All Projects</option>
                            <option value="none" <?= (($filters['project_id'] ?? '') === 'none') ? 'selected' : '' ?>>No Project (N/A)</option>
                            <?php foreach ($projectsList ?? [] as $proj): ?>
                                <option value="<?= (int)$proj['id'] ?>" <?= ((string)($filters['project_id'] ?? '') === (string)$proj['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($proj['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Vendor Filter -->
                    <div class="col-xl-2 col-lg-3 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Vendor (PO / OPO)
                        </label>
                        <select name="vendor_id" class="form-select form-select-sm cpr-select2">
                            <option value="">All Vendors</option>
                            <?php foreach ($vendorsList ?? [] as $vnd): ?>
                                <?php
                                $vComp  = trim($vnd['company_name'] ?? '');
                                $vName  = trim($vnd['name'] ?? '');
                                $vLabel = (!empty($vComp) && !empty($vName) && strcasecmp($vComp, $vName) !== 0)
                                    ? ($vComp . ' (' . $vName . ')')
                                    : (!empty($vComp) ? $vComp : $vName);
                                ?>
                                <option value="<?= (int)$vnd['id'] ?>" <?= ((string)($filters['vendor_id'] ?? '') === (string)$vnd['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($vLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Payment Status -->
                    <div class="col-xl-2 col-lg-4 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Payment Status
                        </label>
                        <select name="payment_status" class="form-select form-select-sm" style="height: 38px;">
                            <option value="">All Paid (Full &amp; Partial)</option>
                            <option value="fully_paid" <?= (($filters['payment_status'] ?? '') === 'fully_paid') ? 'selected' : '' ?>>Fully Paid</option>
                            <option value="partially_paid" <?= (($filters['payment_status'] ?? '') === 'partially_paid') ? 'selected' : '' ?>>Partially Paid</option>
                        </select>
                    </div>

                    <!-- Date Basis -->
                    <div class="col-xl-2 col-lg-4 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Date Basis
                        </label>
                        <select name="date_type" class="form-select form-select-sm" style="height: 38px;">
                            <option value="payment_date" <?= (($filters['date_type'] ?? 'payment_date') === 'payment_date') ? 'selected' : '' ?>>Payment Date</option>
                            <option value="request_date" <?= (($filters['date_type'] ?? '') === 'request_date') ? 'selected' : '' ?>>PO / Request Date</option>
                        </select>
                    </div>

                    <!-- From Date -->
                    <div class="col-xl-2 col-lg-4 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            From Date
                        </label>
                        <input type="date" name="start_date" id="cprStartDate" class="form-control form-control-sm" style="height: 38px;"
                               autocomplete="off"
                               value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
                    </div>

                    <!-- To Date -->
                    <div class="col-xl-2 col-lg-4 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            To Date
                        </label>
                        <input type="date" name="end_date" id="cprEndDate" class="form-control form-control-sm" style="height: 38px;"
                               autocomplete="off"
                               value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
                    </div>

                    <!-- Keyword Search -->
                    <div class="col-xl-5 col-lg-8 col-md-12">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Keyword Search
                        </label>
                        <input type="text" name="search" class="form-control form-control-sm" style="height: 38px;"
                               placeholder="Search PO #, OPO #, Request #, Project, Vendor, Payee, Module..."
                               value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                    </div>

                    <!-- Buttons -->
                    <div class="col-xl-3 col-lg-12 col-md-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold flex-grow-1" style="height: 38px;">
                            <i class="bi bi-funnel me-1"></i> Apply Filters
                        </button>
                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= $base_url ?>/central-payment-report"
                               class="btn btn-outline-danger btn-sm fw-semibold d-flex align-items-center justify-content-center"
                               style="height: 38px;" title="Reset all filters">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Selected Modules & Payment Date Totals Breakdown -->
    <?php
    $showBreakdownCard = !empty($selectedModules) || ($startRaw !== '' || $endRaw !== '');
    $breakdownKeys = !empty($selectedModules) ? $selectedModules : array_keys($moduleStats);
    ?>
    <?php if ($showBreakdownCard && !empty($breakdownKeys)): ?>
        <div class="card custom-card shadow-sm border-0 mb-3 bg-white">
            <div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 13.5px;">
                        <i class="bi bi-pie-chart-fill text-primary me-1"></i>
                        <?= !empty($selectedModules) ? 'Selected Modules Total Summary' : 'Module-wise Payment Summary' ?>
                    </h6>
                    <?php if (!empty($selectedModules)): ?>
                        <span class="badge bg-dark text-white">
                            <?= count($selectedModules) ?> <?= count($selectedModules) === 1 ? 'Module' : 'Modules' ?> Selected
                        </span>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-dark border">All Active Modules</span>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap small">
                    <span class="badge bg-light text-dark border">
                        <i class="bi bi-calendar-range text-primary me-1"></i>
                        <?= htmlspecialchars($dateBasisLabel) ?>: <strong><?= htmlspecialchars($activeDateLabel) ?></strong>
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-bordered mb-0 cpr-mod-summary-table">
                        <thead>
                            <tr>
                                <th class="ps-3">Payment Module</th>
                                <th class="text-center">Payments</th>
                                <th class="text-center">Records (Full / Partial)</th>
                                <th class="text-end">PO / Request Amt (&#2547;)</th>
                                <th class="text-end">Total Paid (&#2547;)</th>
                                <th class="text-end">Share</th>
                                <th class="text-end pe-3">Remaining Due (&#2547;)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($breakdownKeys as $bk): ?>
                                <?php
                                $mMeta = $modulesList[$bk] ?? ['label' => $bk, 'badge' => 'secondary'];
                                $st    = $moduleStats[$bk] ?? [
                                    'label'               => $mMeta['label'],
                                    'count'               => 0,
                                    'docs'                => 0,
                                    'po_req_amount'       => 0.0,
                                    'paid'                => 0.0,
                                    'due'                 => 0.0,
                                    'fully_paid_docs'     => 0,
                                    'partially_paid_docs' => 0,
                                ];
                                $mPaid  = (float)($st['paid'] ?? 0);
                                $mReq   = (float)($st['po_req_amount'] ?? 0);
                                $mDue   = (float)($st['due'] ?? 0);
                                $mShare = $totalPaidAmt > 0 ? round(($mPaid / $totalPaidAmt) * 100, 1) : 0;
                                ?>
                                <tr class="<?= ((int)$st['count'] === 0) ? 'text-muted' : '' ?>">
                                    <td class="ps-3 fw-semibold">
                                        <span class="badge bg-light text-dark border me-1"><?= htmlspecialchars($mMeta['label']) ?></span>
                                    </td>
                                    <td class="text-center fw-semibold"><?= number_format((int)$st['count']) ?></td>
                                    <td class="text-center">
                                        <strong><?= number_format((int)$st['docs']) ?></strong>
                                        <span class="text-muted small ms-1">
                                            (<?= number_format((int)$st['fully_paid_docs']) ?> / <?= number_format((int)$st['partially_paid_docs']) ?>)
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap"><?= cprFmtMoney($mReq) ?></td>
                                    <td class="text-end fw-bold text-success text-nowrap"><?= cprFmtMoney($mPaid) ?></td>
                                    <td class="text-end text-muted text-nowrap" style="width: 75px;"><?= number_format($mShare, 1) ?>%</td>
                                    <td class="text-end pe-3 text-nowrap <?= $mDue > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                        <?= cprFmtMoney($mDue) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td class="ps-3 text-dark">
                                    COMBINED TOTAL (<?= count($breakdownKeys) ?> <?= count($breakdownKeys) === 1 ? 'Module' : 'Modules' ?>)
                                </td>
                                <td class="text-center text-dark"><?= number_format((int)($summary['total_payments'] ?? 0)) ?></td>
                                <td class="text-center text-dark">
                                    <?= number_format((int)($summary['total_docs'] ?? 0)) ?>
                                    <span class="text-muted fw-normal small ms-1">
                                        (<?= number_format((int)($summary['fully_paid_docs'] ?? 0)) ?> / <?= number_format((int)($summary['partially_paid_docs'] ?? 0)) ?>)
                                    </span>
                                </td>
                                <td class="text-end text-dark text-nowrap"><?= cprFmtMoney($totalPoReqAmt) ?></td>
                                <td class="text-end text-success text-nowrap"><?= cprFmtMoney($totalPaidAmt) ?></td>
                                <td class="text-end text-dark text-nowrap">100.0%</td>
                                <td class="text-end pe-3 text-nowrap <?= $totalDueAmt > 0 ? 'text-danger' : 'text-muted' ?>">
                                    <?= cprFmtMoney($totalDueAmt) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Report Table Card -->
    <div class="card custom-card shadow-sm border-0">
        <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <div>
                <h6 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-table me-2 text-primary"></i> Central Payment Disbursement Register (All Modules)
                </h6>
                <small class="text-muted">
                    Unified disbursement report covering PO/OPO-based payments and all other approved payment modules, ordered by payment date.
                </small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <label for="cprPerPageSelect" class="mb-0 small text-muted fw-semibold">Show</label>
                <select id="cprPerPageSelect" class="form-select form-select-sm" style="width: auto; min-width: 115px;">
                    <?php
                    $curPerPageStr = strtolower((string)($pagination['perPage'] ?? '25'));
                    $totCountBadge = (int)($pagination['totalRecords'] ?? 0);
                    $perPageOptions = [
                        '10'  => '10',
                        '25'  => '25',
                        '50'  => '50',
                        '100' => '100',
                        '250' => '250',
                        '500' => '500',
                        'all' => 'All Rows (' . number_format($totCountBadge) . ')',
                    ];
                    foreach ($perPageOptions as $ppVal => $ppLabel):
                    ?>
                        <option value="<?= $ppVal ?>" <?= ($curPerPageStr === (string)$ppVal) ? 'selected' : '' ?>>
                            <?= $ppLabel ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="small text-muted">entries</span>
                <?php if ($curPerPageStr !== 'all'): ?>
                    <a href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['per_page' => 'all', 'page' => 1])) ?>"
                       id="cprShowAllBtn"
                       class="btn btn-sm btn-outline-primary fw-semibold py-1 px-2">
                        <i class="bi bi-list-check me-1"></i> Show All Rows (<?= number_format($totCountBadge) ?>)
                    </a>
                <?php else: ?>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-2 px-2">
                        Showing All <?= number_format($totCountBadge) ?> Rows
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 cpr-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 44px;">#</th>
                            <th>Module</th>
                            <th>Project Name</th>
                            <th>Request Info (By &amp; Date)</th>
                            <th>PO / OPO No. &amp; Date</th>
                            <th>Vendor / Payee</th>
                            <th class="text-end">PO / Request Amt (&#2547;)</th>
                            <th class="text-end">Paid Amount (&#2547;)</th>
                            <th>Payment Date</th>
                            <th class="text-center">Payment Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $pagePoReqTotal = 0.0;
                        $pagePaidTotal  = 0.0;
                        $pageDueTotal   = 0.0;
                        $pageSeenDocs   = [];
                        $startOffset    = (int)($pagination['offset'] ?? 0);
                        ?>
                        <?php if (!empty($rows)): ?>
                            <?php foreach ($rows as $idx => $row): ?>
                                <?php
                                $docKey    = (string)($row['source_doc_key'] ?? '');
                                $reqAmt    = (float)($row['po_or_request_amount'] ?? 0);
                                $paidAmt   = (float)($row['paid_amount'] ?? 0);
                                $dueAmt    = (float)($row['remaining_due'] ?? 0);
                                $isFull    = !empty($row['is_fully_paid']);
                                $mKey      = $row['module_key'] ?? '';
                                $mBadge    = $modulesList[$mKey]['badge'] ?? 'secondary';

                                $pagePaidTotal += $paidAmt;
                                if ($docKey !== '' && !isset($pageSeenDocs[$docKey])) {
                                    $pageSeenDocs[$docKey] = true;
                                    $pagePoReqTotal       += $reqAmt;
                                    $pageDueTotal         += $dueAmt;
                                }
                                ?>
                                <tr>
                                    <td class="text-center fw-semibold text-muted"><?= $startOffset + $idx + 1 ?></td>

                                    <!-- Module -->
                                    <td class="text-nowrap">
                                        <span class="badge bg-light text-dark border fw-semibold" style="font-size: 11px;">
                                            <?= htmlspecialchars($row['module_label'] ?? 'Other') ?>
                                        </span>
                                    </td>

                                    <!-- Project Name -->
                                    <td>
                                        <?php if (($row['project_name'] ?? 'N/A') === 'N/A'): ?>
                                            <span class="text-muted">N/A</span>
                                        <?php else: ?>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($row['project_name']) ?></div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Request Info -->
                                    <td>
                                        <?php if (!empty($row['request_url'])): ?>
                                            <a href="<?= $base_url ?>/<?= htmlspecialchars($row['request_url']) ?>"
                                               class="fw-bold text-primary text-decoration-none">
                                                <?= htmlspecialchars($row['request_ref'] ?? 'N/A') ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="fw-bold text-dark"><?= htmlspecialchars($row['request_ref'] ?? 'N/A') ?></span>
                                        <?php endif; ?>
                                        <div class="small text-dark mt-1">
                                            <i class="bi bi-person text-muted me-1"></i><?= htmlspecialchars($row['requested_by_name'] ?? 'N/A') ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 11px;">
                                            <i class="bi bi-calendar3 me-1"></i><?= !empty($row['request_date']) ? date('d M Y', strtotime($row['request_date'])) : 'N/A' ?>
                                        </div>
                                    </td>

                                    <!-- PO / OPO Number & Date -->
                                    <td>
                                        <?php if (($row['po_number'] ?? 'N/A') !== 'N/A'): ?>
                                            <?php if (!empty($row['po_url'])): ?>
                                                <a href="<?= $base_url ?>/<?= htmlspecialchars($row['po_url']) ?>"
                                                   class="fw-bold text-primary text-decoration-none">
                                                    <?= htmlspecialchars($row['po_number']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="fw-bold text-dark"><?= htmlspecialchars($row['po_number']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($row['po_date'])): ?>
                                                <div class="text-muted mt-1" style="font-size: 11px;">
                                                    <i class="bi bi-calendar-event me-1"></i><?= date('d M Y', strtotime($row['po_date'])) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['po_status'])): ?>
                                                <span class="badge bg-light text-dark border mt-1" style="font-size: 10px;">
                                                    <?= htmlspecialchars($row['po_status']) ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Vendor / Payee -->
                                    <td>
                                        <div class="fw-semibold text-dark">
                                            <?= htmlspecialchars($row['payee_name'] ?? 'N/A') ?>
                                        </div>
                                        <?php if (!empty($row['payee_sub_note'])): ?>
                                            <div class="text-muted" style="font-size: 10.5px;">
                                                <?= htmlspecialchars($row['payee_sub_note']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- PO / Request Amount -->
                                    <td class="text-end fw-bold text-dark text-nowrap">
                                        <?= cprFmtMoney($reqAmt) ?>
                                        <div class="text-muted fw-normal" style="font-size: 10px;">
                                            <?= htmlspecialchars($row['amount_type_label'] ?? 'Request Amt') ?>
                                        </div>
                                    </td>

                                    <!-- Paid Amount -->
                                    <td class="text-end fw-bold text-success text-nowrap">
                                        <?= cprFmtMoney($paidAmt) ?>
                                        <?php if (!empty($row['payment_method'])): ?>
                                            <div class="text-muted fw-normal" style="font-size: 10px;">
                                                <?= htmlspecialchars($row['payment_method']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Payment Date -->
                                    <td class="text-nowrap">
                                        <?php if (!empty($row['payment_date'])): ?>
                                            <span class="fw-semibold text-dark">
                                                <i class="bi bi-calendar-check text-success me-1"></i><?= date('d M Y', strtotime($row['payment_date'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Payment Status -->
                                    <td class="text-center text-nowrap">
                                        <?php if ($isFull): ?>
                                            <span class="badge bg-success">Fully Paid</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Partially Paid</span>
                                            <?php if ($dueAmt > 0): ?>
                                                <div class="text-danger fw-semibold mt-1" style="font-size: 11px;">
                                                    Due: <?= cprFmtMoney($dueAmt) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                                    No payment records found matching the selected filters.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($rows)): ?>
                        <tfoot class="table-light fw-bold">
                            <?php if ((int)($pagination['totalPages'] ?? 1) > 1): ?>
                                <tr>
                                    <td colspan="6" class="text-end text-secondary">Page Subtotal (<?= count($rows) ?> Payments / <?= count($pageSeenDocs) ?> Records):</td>
                                    <td class="text-end text-dark text-nowrap"><?= cprFmtMoney($pagePoReqTotal) ?></td>
                                    <td class="text-end text-success text-nowrap"><?= cprFmtMoney($pagePaidTotal) ?></td>
                                    <td colspan="2" class="text-center text-danger small">
                                        <?= $pageDueTotal > 0 ? 'Page Due: ' . cprFmtMoney($pageDueTotal) : '' ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr class="table-secondary">
                                <td colspan="6" class="text-end text-dark">Grand Total (<?= number_format((int)($summary['total_payments'] ?? 0)) ?> Payments / <?= number_format((int)($summary['total_docs'] ?? 0)) ?> Records):</td>
                                <td class="text-end text-dark text-nowrap"><?= cprFmtMoney($totalPoReqAmt) ?></td>
                                <td class="text-end text-success text-nowrap"><?= cprFmtMoney($totalPaidAmt) ?></td>
                                <td colspan="2" class="text-center text-danger small">
                                    <?= $totalDueAmt > 0 ? 'Partial Due: ' . cprFmtMoney($totalDueAmt) : 'All Cleared' ?>
                                </td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- Pagination Footer -->
        <div class="card-footer bg-white py-3 border-top">
            <?php
            $curPage    = (int)($pagination['currentPage'] ?? 1);
            $totPages   = (int)($pagination['totalPages'] ?? 1);
            $totRecs    = (int)($pagination['totalRecords'] ?? 0);
            $startRec   = (int)($pagination['startRecord'] ?? 0);
            $endRec     = (int)($pagination['endRecord'] ?? 0);
            $perPageVal = (string)($pagination['perPage'] ?? '25');
            ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing <strong><?= number_format($startRec) ?></strong> to <strong><?= number_format($endRec) ?></strong>
                    of <strong><?= number_format($totRecs) ?></strong> payment records
                </div>
                <?php if ($totPages > 1): ?>
                    <nav aria-label="Report pagination">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $curPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['page' => max(1, $curPage - 1), 'per_page' => $perPageVal])) ?>">
                                    Previous
                                </a>
                            </li>
                            <?php
                            $winStart = max(1, $curPage - 2);
                            $winEnd   = min($totPages, $curPage + 2);
                            if ($winStart > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['page' => 1, 'per_page' => $perPageVal])) ?>">1</a>
                                </li>
                                <?php if ($winStart > 2): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($p = $winStart; $p <= $winEnd; $p++): ?>
                                <li class="page-item <?= $p === $curPage ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['page' => $p, 'per_page' => $perPageVal])) ?>">
                                        <?= $p ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($winEnd < $totPages): ?>
                                <?php if ($winEnd < $totPages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['page' => $totPages, 'per_page' => $perPageVal])) ?>">
                                        <?= $totPages ?>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <li class="page-item <?= $curPage >= $totPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(cprBuildUrl($base_url, $filters, ['page' => min($totPages, $curPage + 1), 'per_page' => $perPageVal])) ?>">
                                    Next
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var filterForm = document.getElementById('cprFilterForm');
    var hiddenPerPage = document.getElementById('cprHiddenPerPage');
    var moduleSelect = document.getElementById('cprModuleSelect');

    // Helper: submit the full filter form so selected From Date, To Date, multi-select modules & all inputs are NEVER lost
    function submitWithOverrides(overrides) {
        if (!filterForm) return false;
        if (overrides && overrides.per_page !== undefined && hiddenPerPage) {
            hiddenPerPage.value = overrides.per_page;
        }
        if (overrides && overrides.toggleModule !== undefined && moduleSelect) {
            var target = overrides.toggleModule;
            var opts = moduleSelect.options;
            if (target === '') {
                for (var i = 0; i < opts.length; i++) {
                    opts[i].selected = false;
                }
            } else {
                for (var j = 0; j < opts.length; j++) {
                    if (opts[j].value === target) {
                        opts[j].selected = !opts[j].selected;
                        break;
                    }
                }
            }
            if (typeof jQuery !== 'undefined' && jQuery(moduleSelect).data('select2')) {
                jQuery(moduleSelect).trigger('change');
            }
        }
        filterForm.submit();
        return true;
    }

    // Helper: build live query string from current form inputs for Export / Print
    function buildLiveActionUrl(basePath, extraParams) {
        if (!filterForm) return basePath;
        var fd = new FormData(filterForm);
        var qs = new URLSearchParams();
        fd.forEach(function (val, key) {
            if (val !== '' && val !== null) {
                qs.append(key, val);
            }
        });
        if (extraParams) {
            Object.keys(extraParams).forEach(function (k) {
                if (extraParams[k] !== '' && extraParams[k] !== null && extraParams[k] !== undefined) {
                    qs.set(k, extraParams[k]);
                }
            });
        }
        var qStr = qs.toString();
        return basePath + (qStr ? '?' + qStr : '');
    }

    // Sync Export Excel and Print links with live form values (including unsaved dates/modules)
    var exportBtn = document.getElementById('cprExportBtn');
    if (exportBtn) {
        exportBtn.addEventListener('click', function (e) {
            var basePath = this.getAttribute('data-base-path');
            if (basePath && filterForm) {
                e.preventDefault();
                window.location.href = buildLiveActionUrl(basePath, {});
            }
        });
    }

    var printBtn = document.getElementById('cprPrintBtn');
    if (printBtn) {
        printBtn.addEventListener('click', function (e) {
            var basePath = this.getAttribute('data-base-path');
            if (basePath && filterForm) {
                e.preventDefault();
                var curPage = this.getAttribute('data-page') || '1';
                var url = buildLiveActionUrl(basePath, { page: curPage });
                window.open(url, '_blank');
            }
        });
    }

    // Toggle modules cleanly when clicking Quick Module Pills (preserves dates & all filters)
    var pillContainer = document.getElementById('cprModulePills');
    if (pillContainer) {
        pillContainer.addEventListener('click', function (e) {
            var pill = e.target.closest('.cpr-module-pill');
            if (!pill) return;
            e.preventDefault();
            submitWithOverrides({ toggleModule: pill.getAttribute('data-module') || '' });
        });
    }

    // Preserve selected dates/filters when changing Show entries dropdown
    var perPageEl = document.getElementById('cprPerPageSelect');
    if (perPageEl) {
        perPageEl.addEventListener('change', function () {
            submitWithOverrides({ per_page: this.value || '25' });
        });
    }

    // Preserve selected dates/filters when clicking Show All Rows button
    var showAllBtn = document.getElementById('cprShowAllBtn');
    if (showAllBtn) {
        showAllBtn.addEventListener('click', function (e) {
            e.preventDefault();
            submitWithOverrides({ per_page: 'all' });
        });
    }

    function initModuleScripts() {
        if (typeof jQuery === 'undefined' || typeof bootstrap === 'undefined' || !jQuery.fn || !jQuery.fn.select2) {
            setTimeout(initModuleScripts, 50);
            return;
        }
        jQuery(function ($) {
            $('.cpr-select2').select2({
                width: '100%'
            });
            $('.cpr-select2-multi').select2({
                width: '100%',
                placeholder: function () {
                    return $(this).data('placeholder') || 'All Payment Modules (Select one or more)...';
                },
                allowClear: true,
                closeOnSelect: false
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initModuleScripts);
    } else {
        initModuleScripts();
    }
})();
</script>
