<?php
$base_url   = $GLOBALS['base_url'] ?? '';
$page_title = $page_title ?? 'Purchase to Payment Report';
$rows       = $rows ?? [];
$summary    = $summary ?? [];
$filters    = $filters ?? [];
$pagination = $pagination ?? [];

function p2pFmtMoney($val) {
    return '&#2547; ' . number_format((float)$val, 2);
}

function p2pFmtCompact($val) {
    $v = (float)$val;
    if ($v >= 10000000) return '&#2547; ' . number_format($v / 10000000, 2) . ' Cr';
    if ($v >= 100000)   return '&#2547; ' . number_format($v / 100000, 2) . ' L';
    if ($v >= 1000)     return '&#2547; ' . number_format($v / 1000, 2) . ' K';
    return '&#2547; ' . number_format($v, 2);
}

function p2pBuildUrl($base_url, $filters, $overrides = [], $path = '/con-purchase-to-payment-report') {
    $params = array_merge($filters, $overrides);
    $clean  = [];
    foreach ($params as $k => $v) {
        if ($v !== '' && $v !== null) {
            $clean[$k] = $v;
        }
    }
    return $base_url . $path . (!empty($clean) ? '?' . http_build_query($clean) : '');
}

$totalPoAmt   = (float)($summary['total_po_amount'] ?? 0);
$totalPaidAmt = (float)($summary['total_paid_amount'] ?? 0);
$totalDueAmt  = (float)($summary['total_due_amount'] ?? 0);
$paidPct      = $totalPoAmt > 0 ? min(100, round(($totalPaidAmt / $totalPoAmt) * 100, 1)) : 0;

$hasActiveFilters = !empty($filters['project_id'])
    || !empty($filters['vendor_id'])
    || !empty($filters['cst_status'])
    || !empty($filters['payment_status'])
    || !empty($filters['start_date'])
    || !empty($filters['end_date'])
    || !empty($filters['search']);
?>

<style>
.p2p-kpi-card {
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    background: #ffffff;
    overflow: hidden;
    position: relative;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.p2p-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08) !important;
}
.p2p-kpi-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    color: #64748b;
    margin-bottom: 4px;
}
.p2p-kpi-value {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
}
.p2p-kpi-sub {
    font-size: 11.5px;
    color: #64748b;
}
.p2p-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}
.p2p-accent {
    height: 3px;
    width: 100%;
    position: absolute;
    bottom: 0;
    left: 0;
}
.p2p-table th {
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.02em;
    vertical-align: middle;
    white-space: nowrap;
}
.p2p-table thead th {
    background-color: #1e293b !important;
    color: #ffffff !important;
    border-color: #334155 !important;
}
.p2p-table td {
    font-size: 12.5px;
    vertical-align: middle;
}
.p2p-filter-card .select2-container--default .select2-selection--single {
    min-height: 38px;
    height: 38px;
    border: 1px solid #dee2e6;
    border-radius: 6px;
}
.p2p-filter-card .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 36px;
    font-size: 12.5px;
}
.p2p-filter-card .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
}
@media print {
    .no-print,
    .app-sidebar,
    .app-header,
    .breadcrumb,
    #p2pFilterCard,
    #p2pQuickPills,
    #p2pPaginationFooter {
        display: none !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    .table-responsive {
        overflow: visible !important;
    }
    body {
        font-size: 11px !important;
    }
}
</style>

<div class="container-fluid">
    <!-- Page Header & Breadcrumb -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div class="my-auto">
            <h3 class="page-title fw-semibold fs-18 mb-1">
                <i class="bi bi-file-earmark-spreadsheet text-primary me-2"></i><?= htmlspecialchars($page_title) ?>
            </h3>
            <div class="d-flex">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= $base_url ?>/con-dashboard">Dashboard</a></li>
                    <li class="breadcrumb-item">Procurement</li>
                    <li class="breadcrumb-item active">Purchase to Payment Report</li>
                </ol>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0 no-print">
            <a href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, [], '/con-purchase-to-payment-report/export')) ?>"
               class="btn btn-success btn-sm shadow-sm fw-semibold">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
            <a href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['per_page' => ($pagination['perPage'] ?? 'all'), 'page' => ($pagination['currentPage'] ?? 1)], '/con-purchase-to-payment-report/print')) ?>"
               target="_blank"
               class="btn btn-outline-secondary btn-sm shadow-sm fw-semibold">
                <i class="bi bi-printer me-1"></i> Print
            </a>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="row  mb-3">
        <!-- 1. Total Approved POs -->
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card p2p-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="p2p-kpi-label text-uppercase">Paid Purchase Orders</div>
                        <div class="p2p-kpi-value"><?= number_format((int)($summary['total_pos'] ?? 0)) ?></div>
                        <div class="p2p-kpi-sub mt-1">
                            <span class="text-primary fw-semibold">With CST: <?= number_format((int)($summary['with_cst_count'] ?? 0)) ?></span>
                            &middot;
                            <span class="text-secondary fw-semibold">No CST: <?= number_format((int)($summary['without_cst_count'] ?? 0)) ?></span>
                        </div>
                    </div>
                    <div class="p2p-kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-cart-check-fill"></i>
                    </div>
                </div>
                <div class="p2p-accent bg-primary"></div>
            </div>
        </div>

        <!-- 2. Total PO Amount -->
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card p2p-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="p2p-kpi-label text-uppercase">Total PO Amount</div>
                        <div class="p2p-kpi-value text-dark"><?= p2pFmtCompact($totalPoAmt) ?></div>
                        <div class="p2p-kpi-sub mt-1"><?= p2pFmtMoney($totalPoAmt) ?></div>
                    </div>
                    <div class="p2p-kpi-icon bg-info-subtle text-info">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                </div>
                <div class="p2p-accent bg-info"></div>
            </div>
        </div>

        <!-- 3. Total Paid Amount -->
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card p2p-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="p2p-kpi-label text-uppercase">Total Disbursed (Paid)</div>
                        <div class="p2p-kpi-value text-success"><?= p2pFmtCompact($totalPaidAmt) ?></div>
                        <div class="p2p-kpi-sub mt-1">
                            <?= p2pFmtMoney($totalPaidAmt) ?>
                            <span class="badge bg-success-subtle text-success ms-1"><?= $paidPct ?>%</span>
                        </div>
                    </div>
                    <div class="p2p-kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
                <div class="p2p-accent bg-success"></div>
            </div>
        </div>

        <!-- 4. Remaining Due -->
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card p2p-kpi-card shadow-sm h-100">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div class="pe-2">
                        <div class="p2p-kpi-label text-uppercase">Remaining Partial Balance</div>
                        <div class="p2p-kpi-value text-danger"><?= p2pFmtCompact($totalDueAmt) ?></div>
                        <div class="p2p-kpi-sub mt-1">
                            Fully Paid: <strong><?= number_format((int)($summary['fully_paid_pos'] ?? 0)) ?></strong>
                            &middot; Partially Paid: <strong><?= number_format((int)($summary['partially_paid_pos'] ?? 0)) ?></strong>
                        </div>
                    </div>
                    <div class="p2p-kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <div class="p2p-accent bg-danger"></div>
            </div>
        </div>
    </div>

    <!-- Quick Filter Pills -->
    <div id="p2pQuickPills" class="d-flex align-items-center gap-2 mb-3 flex-wrap no-print">
        <a href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['cst_status' => '', 'payment_status' => '', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (empty($filters['cst_status']) && empty($filters['payment_status'])) ? 'btn-primary' : 'btn-outline-secondary' ?>">
            All Paid POs
        </a>
        <a href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['cst_status' => 'with_cst', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['cst_status'] ?? '') === 'with_cst') ? 'btn-info text-white' : 'btn-outline-info' ?>">
            <i class="bi bi-check2-square me-1"></i> With CST Record
        </a>
        <a href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['cst_status' => 'without_cst', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['cst_status'] ?? '') === 'without_cst') ? 'btn-secondary' : 'btn-outline-secondary' ?>">
            <i class="bi bi-file-earmark-minus me-1"></i> Without CST Record
        </a>
        <span class="text-muted mx-1">|</span>
        <a href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['payment_status' => 'fully_paid', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['payment_status'] ?? '') === 'fully_paid') ? 'btn-success' : 'btn-outline-success' ?>">
            <i class="bi bi-check-circle me-1"></i> Fully Paid
        </a>
        <a href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['payment_status' => 'partially_paid', 'page' => 1])) ?>"
           class="btn btn-sm rounded-pill px-3 fw-semibold <?= (($filters['payment_status'] ?? '') === 'partially_paid') ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">
            <i class="bi bi-pie-chart me-1"></i> Partially Paid
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card custom-card shadow-sm border-0 mb-3 bg-white p2p-filter-card no-print" id="p2pFilterCard">
        <div class="card-body p-3">
            <form method="GET" action="<?= $base_url ?>/con-purchase-to-payment-report" id="p2pFilterForm">
                <input type="hidden" name="per_page" id="p2pHiddenPerPage" value="<?= htmlspecialchars((string)($pagination['perPage'] ?? 'all')) ?>">
                <div class="row g-2 align-items-end">
                    <!-- Project -->
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Project
                        </label>
                        <select name="project_id" class="form-select form-select-sm p2p-select2">
                            <option value="">All Projects</option>
                            <?php foreach ($projectsList ?? [] as $proj): ?>
                                <option value="<?= (int)$proj['id'] ?>" <?= ((string)($filters['project_id'] ?? '') === (string)$proj['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($proj['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Vendor -->
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Vendor
                        </label>
                        <select name="vendor_id" class="form-select form-select-sm p2p-select2">
                            <option value="">All Vendors</option>
                            <?php foreach ($vendorsList ?? [] as $vnd): ?>
                                <?php
                                $vComp = trim($vnd['company_name'] ?? '');
                                $vName = trim($vnd['name'] ?? '');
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

                    <!-- CST Status -->
                    <div class="col-xl-2 col-lg-4 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            CST Record
                        </label>
                        <select name="cst_status" class="form-select form-select-sm" style="height: 38px;">
                            <option value="">All (With &amp; Without CST)</option>
                            <option value="with_cst" <?= (($filters['cst_status'] ?? '') === 'with_cst') ? 'selected' : '' ?>>With CST Only</option>
                            <option value="without_cst" <?= (($filters['cst_status'] ?? '') === 'without_cst') ? 'selected' : '' ?>>Without CST Only</option>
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

                    <!-- Date Type -->
                    <div class="col-xl-2 col-lg-4 col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Date Basis
                        </label>
                        <select name="date_type" class="form-select form-select-sm" style="height: 38px;">
                            <option value="po_date" <?= (($filters['date_type'] ?? 'po_date') === 'po_date') ? 'selected' : '' ?>>PO Date</option>
                            <option value="payment_date" <?= (($filters['date_type'] ?? '') === 'payment_date') ? 'selected' : '' ?>>Last Payment Date</option>
                            <option value="pr_date" <?= (($filters['date_type'] ?? '') === 'pr_date') ? 'selected' : '' ?>>PR Date</option>
                        </select>
                    </div>

                    <!-- Start Date -->
                    <div class="col-xl-2 col-l col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            From Date
                        </label>
                        <input type="date" name="start_date" class="form-control form-control-sm" style="height: 38px;"
                               value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
                    </div>

                    <!-- End Date -->
                    <div class="col-xl-2 col-l col-md-6">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            To Date
                        </label>
                        <input type="date" name="end_date" class="form-control form-control-sm" style="height: 38px;"
                               value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
                    </div>

                    <!-- Keyword Search -->
                    <div class="col-xl-5 col-lg-6 col-md-12">
                        <label class="form-label text-uppercase fw-bold text-secondary mb-1" style="font-size: 11px;">
                            Keyword Search
                        </label>
                        <input type="text" name="search" class="form-control form-control-sm" style="height: 38px;"
                               placeholder="Search PO #, PR #, CST #, Project, PR Creator, Vendor, Invoice #..."
                               value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                    </div>

                    <!-- Action Buttons -->
                    <div class="col-xl-3 col-lg-12 col-md-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold flex-grow-1" style="height: 38px;">
                            <i class="bi bi-funnel me-1"></i> Apply Filters
                        </button>
                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= $base_url ?>/con-purchase-to-payment-report"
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

    <!-- Main Report Table Card -->
    <div class="card custom-card shadow-sm border-0">
        <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <div>
                <h6 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-table me-2 text-primary"></i> Paid Purchase Orders — End-to-End Payment Tracking
                </h6>
                <small class="text-muted">
                    Showing only approved Purchase Orders with completed disbursements (both With CST and Without CST), ordered by latest payment date.
                </small>
            </div>
            <div class="d-flex align-items-center gap-2 no-print flex-wrap">
                <label for="p2pPerPageSelect" class="mb-0 small text-muted fw-semibold">Show</label>
                <select id="p2pPerPageSelect" class="form-select form-select-sm" style="width: auto; min-width: 115px;">
                    <?php
                    $curPerPageStr = strtolower((string)($pagination['perPage'] ?? 'all'));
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
                    <a href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['per_page' => 'all', 'page' => 1])) ?>"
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
                <table class="table table-bordered table-hover align-middle mb-0 p2p-table">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center" style="width: 44px;">#</th>
                            <th>Project Name</th>
                            <th>Purchase Request (By &amp; Date)</th>
                            <th>CST Record</th>
                            <th>PO Number &amp; Date</th>
                            <th>Vendor(s) Paid</th>
                            <th class="text-end">PO Amount (&#2547;)</th>
                            <th class="text-end">Total Paid (&#2547;)</th>
                            <th>Last Payment Date</th>
                            <th class="text-center">Payment Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $pagePoTotal   = 0.0;
                        $pagePaidTotal = 0.0;
                        $pageDueTotal  = 0.0;
                        $startOffset   = (int)($pagination['offset'] ?? 0);
                        ?>
                        <?php if (!empty($rows)): ?>
                            <?php foreach ($rows as $idx => $row): ?>
                                <?php
                                $poId          = (int)$row['po_id'];
                                $prId          = !empty($row['pr_id']) ? (int)$row['pr_id'] : 0;
                                $cstId         = !empty($row['cst_id']) ? (int)$row['cst_id'] : 0;
                                $poAmt         = (float)($row['po_amount'] ?? 0);
                                $paidAmt       = (float)($row['total_paid_amount'] ?? 0);
                                $dueAmt        = (float)($row['remaining_due'] ?? 0);
                                $vprCount      = (int)($row['vpr_count'] ?? 0);
                                $paidVprCount  = (int)($row['paid_vpr_count'] ?? 0);
                                $poVendor      = trim($row['po_vendor_name'] ?? '');
                                $paidVendors   = trim($row['paid_vendor_names'] ?? '');
                                $vprVendors    = trim($row['vpr_vendor_names'] ?? '');

                                $pagePoTotal   += $poAmt;
                                $pagePaidTotal += $paidAmt;
                                $pageDueTotal  += $dueAmt;

                                // Payment Status determination (paid POs only)
                                if ($paidAmt >= $poAmt - 0.01) {
                                    $payStatusLabel = 'Fully Paid';
                                    $payStatusClass = 'bg-success';
                                } else {
                                    $payStatusLabel = 'Partially Paid';
                                    $payStatusClass = 'bg-warning text-dark';
                                }

                                // Check if paid vendor differs from PO vendor
                                $vendorDiffers = ($paidVendors !== '' && $poVendor !== '' && strcasecmp($paidVendors, $poVendor) !== 0);
                                ?>
                                <tr>
                                    <td class="text-center fw-semibold text-muted"><?= $startOffset + $idx + 1 ?></td>

                                    <!-- Project Name -->
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($row['project_name'] ?? 'N/A') ?></div>
                                    </td>

                                    <!-- Purchase Request (Who created & Date) -->
                                    <td>
                                        <?php if ($prId > 0): ?>
                                            <a href="<?= $base_url ?>/con-purchase-request/<?= $prId ?>"
                                               class="fw-bold text-primary text-decoration-none">
                                                PR-<?= $prId ?>
                                            </a>
                                            <div class="small text-dark mt-1">
                                                <i class="bi bi-person text-muted me-1"></i><?= htmlspecialchars($row['pr_created_by_name'] ?? 'N/A') ?>
                                            </div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                <i class="bi bi-calendar3 me-1"></i><?= !empty($row['pr_date']) ? date('d M Y', strtotime($row['pr_date'])) : '—' ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- CST Record -->
                                    <td>
                                        <?php if ($cstId > 0): ?>
                                            <a href="<?= $base_url ?>/con-quotation-compare/<?= $prId ?>"
                                               class="badge bg-info-subtle text-info border border-info-subtle text-decoration-none">
                                                <i class="bi bi-check2-circle me-1"></i>CST-<?= $cstId ?>
                                            </a>
                                            <?php if (!empty($row['cst_date'])): ?>
                                                <div class="text-muted mt-1" style="font-size: 11px;">
                                                    <?= date('d M Y', strtotime($row['cst_date'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-light text-secondary border">No CST</span>
                                            <?php if (!empty($row['po_upload_from'])): ?>
                                                <div class="text-muted mt-1" style="font-size: 10.5px;">
                                                    <?= htmlspecialchars($row['po_upload_from']) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>

                                    <!-- PO Number & PO Date -->
                                    <td>
                                        <a href="<?= $base_url ?>/con-purchase-order/<?= $poId ?>"
                                           class="fw-bold text-primary text-decoration-none">
                                            PO-<?= $poId ?>
                                        </a>
                                        <div class="text-muted mt-1" style="font-size: 11px;">
                                            <i class="bi bi-calendar-event me-1"></i><?= !empty($row['po_date']) ? date('d M Y', strtotime($row['po_date'])) : '—' ?>
                                        </div>
                                        <span class="badge bg-light text-dark border mt-1" style="font-size: 10px;">
                                            <?= htmlspecialchars($row['po_status'] ?? 'Approved') ?>
                                        </span>
                                    </td>

                                    <!-- Vendor(s) Paid -->
                                    <td>
                                        <?php if ($paidVendors !== ''): ?>
                                            <div class="fw-semibold text-success">
                                                <i class="bi bi-building-check me-1"></i><?= htmlspecialchars($paidVendors) ?>
                                            </div>
                                            <?php if ($vendorDiffers): ?>
                                                <div class="text-muted mt-1" style="font-size: 10.5px;">
                                                    PO Vendor: <?= htmlspecialchars($poVendor) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="fw-semibold text-dark">
                                                <?= htmlspecialchars($poVendor ?: ($vprVendors ?: '—')) ?>
                                            </div>
                                            <div class="text-muted" style="font-size: 10.5px;">No disbursement yet</div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- PO Amount -->
                                    <td class="text-end fw-bold text-dark text-nowrap">
                                        <?= p2pFmtMoney($poAmt) ?>
                                    </td>

                                    <!-- Total Paid Amount -->
                                    <td class="text-end fw-bold text-nowrap <?= $paidAmt > 0 ? 'text-success' : 'text-muted' ?>">
                                        <?= $paidAmt > 0 ? p2pFmtMoney($paidAmt) : '&#2547; 0.00' ?>
                                        <?php if ($paidAmt > $poAmt + 0.01): ?>
                                            <div class="text-info fw-normal" style="font-size: 10px;" title="Includes approved extra/carrying charges on VPR">
                                                +<?= p2pFmtMoney($paidAmt - $poAmt) ?> extra
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Last Payment Disburse Date -->
                                    <td class="text-nowrap">
                                        <?php if (!empty($row['last_payment_date'])): ?>
                                            <span class="fw-semibold text-dark">
                                                <i class="bi bi-calendar-check text-success me-1"></i><?= date('d M Y', strtotime($row['last_payment_date'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Payment Status (with Due amount shown inline for Partially Paid) -->
                                    <td class="text-center text-nowrap">
                                        <span class="badge <?= $payStatusClass ?>"><?= $payStatusLabel ?></span>
                                        <?php if ($payStatusLabel === 'Partially Paid' && $dueAmt > 0): ?>
                                            <div class="text-danger fw-semibold mt-1" style="font-size: 11px;">
                                                Due: <?= p2pFmtMoney($dueAmt) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                                    No paid purchase orders found matching the selected filters.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($rows)): ?>
                        <tfoot class="table-light fw-bold">
                            <?php if ((int)($pagination['totalPages'] ?? 1) > 1): ?>
                                <tr>
                                    <td colspan="6" class="text-end text-secondary">Page Subtotal (<?= count($rows) ?> POs):</td>
                                    <td class="text-end text-dark text-nowrap"><?= p2pFmtMoney($pagePoTotal) ?></td>
                                    <td class="text-end text-success text-nowrap"><?= p2pFmtMoney($pagePaidTotal) ?></td>
                                    <td colspan="2" class="text-center text-danger small">
                                        <?= $pageDueTotal > 0 ? 'Page Due: ' . p2pFmtMoney($pageDueTotal) : '' ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr class="table-secondary">
                                <td colspan="6" class="text-end text-dark">Grand Total (<?= number_format((int)($summary['total_pos'] ?? 0)) ?> POs):</td>
                                <td class="text-end text-dark text-nowrap"><?= p2pFmtMoney($totalPoAmt) ?></td>
                                <td class="text-end text-success text-nowrap"><?= p2pFmtMoney($totalPaidAmt) ?></td>
                                <td colspan="2" class="text-center text-danger small">
                                    <?= $totalDueAmt > 0 ? 'Partial Due: ' . p2pFmtMoney($totalDueAmt) : 'All Cleared' ?>
                                </td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <!-- Pagination Footer -->
        <div class="card-footer bg-white py-3 border-top no-print" id="p2pPaginationFooter">
            <?php
            $curPage   = (int)($pagination['currentPage'] ?? 1);
            $totPages  = (int)($pagination['totalPages'] ?? 1);
            $totRecs   = (int)($pagination['totalRecords'] ?? 0);
            $startRec  = (int)($pagination['startRecord'] ?? 0);
            $endRec    = (int)($pagination['endRecord'] ?? 0);
            $perPageVal = (string)($pagination['perPage'] ?? 'all');
            ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing <strong><?= number_format($startRec) ?></strong> to <strong><?= number_format($endRec) ?></strong>
                    of <strong><?= number_format($totRecs) ?></strong> paid purchase orders
                </div>
                <?php if ($totPages > 1): ?>
                    <nav aria-label="Report pagination">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $curPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['page' => max(1, $curPage - 1), 'per_page' => $perPageVal])) ?>">
                                    Previous
                                </a>
                            </li>
                            <?php
                            $winStart = max(1, $curPage - 2);
                            $winEnd   = min($totPages, $curPage + 2);
                            if ($winStart > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['page' => 1, 'per_page' => $perPageVal])) ?>">1</a>
                                </li>
                                <?php if ($winStart > 2): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($p = $winStart; $p <= $winEnd; $p++): ?>
                                <li class="page-item <?= $p === $curPage ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['page' => $p, 'per_page' => $perPageVal])) ?>">
                                        <?= $p ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($winEnd < $totPages): ?>
                                <?php if ($winEnd < $totPages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['page' => $totPages, 'per_page' => $perPageVal])) ?>">
                                        <?= $totPages ?>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <li class="page-item <?= $curPage >= $totPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(p2pBuildUrl($base_url, $filters, ['page' => min($totPages, $curPage + 1), 'per_page' => $perPageVal])) ?>">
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

<!-- Drill-Down Modal: VPR & Payment Disbursement Breakdown per PO (Placed at bottom of body per modal conventions) -->
<div class="modal fade custom-modal" id="p2pVprModal" tabindex="-1" aria-labelledby="p2pVprModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="p2pVprModalLabel">
                    <i class="bi bi-wallet2 text-primary me-2"></i>Vendor Payment Requests &amp; Disbursements
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="p2pVprModalBody">
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div>
                    Loading payment breakdown...
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // Immediate vanilla JS handler for Show entries dropdown (works without waiting on jQuery/Bootstrap)
    var perPageEl = document.getElementById('p2pPerPageSelect');
    if (perPageEl) {
        perPageEl.addEventListener('change', function () {
            var val = this.value || 'all';
            var hiddenInp = document.getElementById('p2pHiddenPerPage');
            if (hiddenInp) hiddenInp.value = val;
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('per_page', val);
                url.searchParams.delete('page');
                window.location.href = url.toString();
            } catch (e) {
                var form = document.getElementById('p2pFilterForm');
                if (form) form.submit();
            }
        });
    }

    function initModuleScripts() {
        if (typeof jQuery === 'undefined' || typeof bootstrap === 'undefined') {
            setTimeout(initModuleScripts, 50);
            return;
        }

        jQuery(function ($) {
            var baseUrl = <?= json_encode($base_url) ?>;
            var modalEl = $('#p2pVprModal');

            // Move modal to body to avoid .page__body-wrapper stacking context trap
            if (modalEl.length) {
                modalEl.appendTo('body');
            }

            // Initialize Select2 on filter dropdowns if available
            if ($.fn.select2) {
                $('.p2p-select2').select2({
                    width: '100%',
                    allowClear: true,
                    placeholder: 'Select option'
                });
            }

            function escHtml(str) {
                return String(str == null ? '' : str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function fmtBdt(num) {
                var n = parseFloat(num || 0);
                return '\u09F3 ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function fmtDate(dtStr) {
                if (!dtStr) return '\u2014';
                var d = new Date(dtStr.replace(' ', 'T'));
                if (isNaN(d.getTime())) return escHtml(dtStr);
                return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
            }

            function loadVprDetails(poId) {
                if (!poId) return;
                $('#p2pVprModalLabel').html('<i class="bi bi-wallet2 text-primary me-2"></i>Payment Breakdown \u2014 PO-' + escHtml(poId));
                $('#p2pVprModalBody').html(
                    '<div class="text-center py-4 text-muted">' +
                    '<div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div>' +
                    'Loading payment breakdown...' +
                    '</div>'
                );

                $.ajax({
                    url: baseUrl + '/con-purchase-to-payment-report/vpr-details/' + encodeURIComponent(poId),
                    method: 'GET',
                    dataType: 'json',
                    success: function (res) {
                        if (!res || !res.success || !res.po) {
                            $('#p2pVprModalBody').html('<div class="alert alert-warning mb-0">' + escHtml((res && res.message) || 'No details found.') + '</div>');
                            return;
                        }

                        var po = res.po;
                        var vprs = res.vprs || [];
                        var totalPaid = 0;
                        vprs.forEach(function (v) { totalPaid += parseFloat(v.paid_amount || 0); });
                        var poAmt = parseFloat(po.po_amount || 0);
                        var dueAmt = Math.max(0, poAmt - totalPaid);

                        var html = '';
                        html += '<div class="row g-2 mb-3 p-3 rounded border bg-light">';
                        html += '  <div class="col-md-3"><div class="small text-muted">Project</div><div class="fw-bold">' + escHtml(po.project_name || 'N/A') + '</div></div>';
                        html += '  <div class="col-md-3"><div class="small text-muted">PR Info</div><div class="fw-semibold">' + (po.pr_id ? 'PR-' + escHtml(po.pr_id) + ' (' + escHtml(po.pr_created_by_name || 'N/A') + ')' : '\u2014') + '</div><div class="small text-muted">' + fmtDate(po.pr_date) + '</div></div>';
                        html += '  <div class="col-md-2"><div class="small text-muted">CST Record</div><div class="fw-semibold">' + (po.cst_id ? 'CST-' + escHtml(po.cst_id) : 'No CST') + '</div></div>';
                        html += '  <div class="col-md-4 text-md-end">';
                        html += '    <span class="me-3"><span class="small text-muted">PO Amount:</span> <strong>' + fmtBdt(poAmt) + '</strong></span>';
                        html += '    <span class="me-3"><span class="small text-muted">Paid:</span> <strong class="text-success">' + fmtBdt(totalPaid) + '</strong></span>';
                        html += '    <span><span class="small text-muted">Due:</span> <strong class="text-danger">' + fmtBdt(dueAmt) + '</strong></span>';
                        html += '  </div>';
                        html += '</div>';

                        if (vprs.length === 0) {
                            html += '<div class="alert alert-info mb-0">No active Vendor Payment Requests found for this Purchase Order.</div>';
                        } else {
                            html += '<div class="table-responsive">';
                            html += '<table class="table table-bordered table-sm align-middle mb-0">';
                            html += '  <thead class="table-dark">';
                            html += '    <tr>';
                            html += '      <th>VPR #</th>';
                            html += '      <th>Type</th>';
                            html += '      <th>Vendor</th>';
                            html += '      <th>Invoice #</th>';
                            html += '      <th class="text-end">Net Payable</th>';
                            html += '      <th class="text-end">Approved Amt</th>';
                            html += '      <th class="text-end">Paid Amt</th>';
                            html += '      <th>Status</th>';
                            html += '      <th>Disbursements</th>';
                            html += '    </tr>';
                            html += '  </thead>';
                            html += '  <tbody>';

                            vprs.forEach(function (v) {
                                var txns = v.transactions || [];
                                var txnHtml = '<span class="text-muted small">Not disbursed</span>';
                                if (txns.length > 0) {
                                    txnHtml = txns.map(function (t) {
                                        return '<div class="small border-bottom pb-1 mb-1">' +
                                            '<strong class="text-success">' + fmtBdt(t.amount_paid) + '</strong> ' +
                                            '<span class="badge bg-light text-dark border">' + escHtml(t.payment_method || 'N/A') + '</span> ' +
                                            '<span class="text-muted">' + fmtDate(t.transaction_date) + '</span>' +
                                            (t.reference_number ? '<div class="text-muted" style="font-size:10.5px;">Ref: ' + escHtml(t.reference_number) + '</div>' : '') +
                                            (t.processed_by_name ? '<div class="text-muted" style="font-size:10.5px;">By: ' + escHtml(t.processed_by_name) + '</div>' : '') +
                                            '</div>';
                                    }).join('');
                                }

                                html += '<tr>';
                                html += '  <td><a href="' + baseUrl + '/con-vendor-payment-show/' + encodeURIComponent(v.id) + '" target="_blank" class="fw-bold text-primary">VPR-' + escHtml(v.id) + '</a><div class="text-muted" style="font-size:10.5px;">' + fmtDate(v.created_at) + '</div></td>';
                                html += '  <td><span class="badge bg-secondary">' + escHtml(v.payment_type || 'Final') + '</span></td>';
                                html += '  <td class="fw-semibold">' + escHtml(v.vendor_name || '\u2014') + '</td>';
                                html += '  <td>' + escHtml(v.invoice_number || '\u2014') + '</td>';
                                html += '  <td class="text-end fw-semibold">' + fmtBdt(v.net_payable) + '</td>';
                                html += '  <td class="text-end">' + (parseFloat(v.approved_amount || 0) > 0 ? fmtBdt(v.approved_amount) : '\u2014') + '</td>';
                                html += '  <td class="text-end fw-bold text-success">' + fmtBdt(v.paid_amount) + '</td>';
                                html += '  <td><span class="badge bg-info text-white">' + escHtml((v.status || '').replace(/_/g, ' ')) + '</span></td>';
                                html += '  <td>' + txnHtml + '</td>';
                                html += '</tr>';
                            });

                            html += '  </tbody>';
                            html += '</table>';
                            html += '</div>';
                        }

                        $('#p2pVprModalBody').html(html);
                    },
                    error: function () {
                        $('#p2pVprModalBody').html('<div class="alert alert-danger mb-0">Failed to load payment breakdown. Please try again.</div>');
                    }
                });
            }

            // Dual event binding (show.bs.modal + direct delegated click)
            modalEl.on('show.bs.modal', function (event) {
                var btn = $(event.relatedTarget);
                if (!btn || !btn.length) return;
                loadVprDetails(btn.attr('data-po-id'));
            });

            $(document).on('click', '.btn-p2p-vpr-details', function () {
                var poId = $(this).attr('data-po-id');
                if (poId) {
                    loadVprDetails(poId);
                }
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
