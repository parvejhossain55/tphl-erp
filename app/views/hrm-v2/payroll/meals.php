<?php
$wp          = $workplace ?? [];
$project     = $wp['project'] ?? ['id' => 0, 'name' => 'Active Cycle', 'standard_meal_amount' => 120];
$dates       = $wp['dates'] ?? [];
$today       = $wp['today'] ?? date('Y-m-d');
$employees   = $wp['employees'] ?? [];
$allEmps     = $wp['all_employees'] ?? $employees;
$recordsMap  = $wp['records_map'] ?? [];
$recBrMap    = $wp['record_branch_map'] ?? [];
$totalsMap   = $wp['consumed_totals'] ?? [];
$optOutsMap  = $wp['opt_outs_map'] ?? [];
$attMap      = $wp['att_present_map'] ?? [];
$branches    = $wp['branches'] ?? [];
$branchStats = $wp['branch_stats'] ?? [];
$allStats    = $wp['all_stats'] ?? ['staff' => 0, 'enrolled' => 0, 'today' => 0, 'today_opt_out' => 0, 'meals' => 0, 'amount' => 0];
$summary     = $wp['summary'] ?? $allStats;
$guestMeals  = $wp['guest_meals'] ?? [];
$projects    = $wp['projects'] ?? [];
$reportDate  = $reportDate ?? date('Y-m-d');
$activeReport= $activeReport ?? null;
$switchLogs  = $switchLogs ?? [];

$v2Title = 'Office Meal Workplace & Tracker Console';
$v2Subtitle = 'Attendance-synced office meal matrix, per-employee Meal ON/OFF & Visiting Branch transfers, Active Meal Report, Guest Meals, and Switch History.';
$v2Badge = 'Cycle: ' . ($project['name'] ?? ($fromDate . ' to ' . $toDate));
$v2ActionsHtml = '<a href="' . $base_url . '/hrm-v2/my-meals" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-bowl-food me-1"></i>My Meal Service</a>'
    . '<a href="' . $base_url . '/hrm-v2/meals/export-csv?mode=workplace&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . '&office_branch_id=' . (int) $selectedBranchId . '" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-file-csv me-1"></i>Export CSV</a>';

$qsBase = 'from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . ($selectedBranchId > 0 ? '&office_branch_id=' . (int) $selectedBranchId : '');
$v2Tabs = [
    ['key' => 'tracker',       'label' => 'Meal Tracker Grid',            'icon' => 'fa-solid fa-table-cells',       'count' => count($employees),  'url' => $base_url . '/hrm-v2/meals?tab=tracker&' . $qsBase],
    ['key' => 'active_report', 'label' => 'Active Meal Report',           'icon' => 'fa-solid fa-clipboard-list',    'count' => (int) $allStats['today'], 'url' => $base_url . '/hrm-v2/meals?tab=active_report&report_date=' . urlencode($reportDate) . '&' . $qsBase],
    ['key' => 'guests',        'label' => 'Guest Meals & Branch Transfer','icon' => 'fa-solid fa-people-arrows',     'count' => count($guestMeals), 'url' => $base_url . '/hrm-v2/meals?tab=guests&' . $qsBase],
    ['key' => 'switch_logs',   'label' => 'Branch Switch History',        'icon' => 'fa-solid fa-clock-rotate-left', 'count' => count($switchLogs), 'url' => $base_url . '/hrm-v2/meals?tab=switch_logs&' . $qsBase],
];
$v2ActiveTab = $tab;
require __DIR__ . '/../_partials/header_tabs.php';
?>
<style>
    .v2-meal-grid-wrap { max-height: 620px; overflow: auto; }
    .v2-meal-grid th, .v2-meal-grid td { vertical-align: middle; white-space: nowrap; }
    .v2-meal-sticky-col {
        position: sticky; left: 0; z-index: 3; background: #ffffff !important;
        box-shadow: 2px 0 6px rgba(15, 23, 42, 0.06);
        min-width: 220px;
    }
    .v2-meal-grid thead th { position: sticky; top: 0; z-index: 4; background: #f8fafc !important; }
    .v2-meal-grid thead th.v2-meal-sticky-col { z-index: 6; }
    .v2-meal-cell-btn {
        width: 28px; height: 28px; border-radius: 7px; border: 1px solid #cbd5e1;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 12px; cursor: pointer; background: #ffffff; color: #94a3b8;
        transition: all .12s ease; padding: 0; position: relative;
    }
    .v2-meal-cell-btn.is-on { background: #0f6b43; border-color: #0f6b43; color: #ffffff; }
    .v2-meal-cell-btn.is-optout { background: #fef3c7; border-color: #f59e0b; color: #b45309; }
    .v2-meal-cell-btn:hover { transform: scale(1.06); }
    .v2-att-dot {
        width: 6px; height: 6px; border-radius: 50%; background: #22c55e;
        position: absolute; top: 2px; right: 2px;
    }
    .v2-branch-pill {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px;
        border-radius: 999px; font-size: 12px; font-weight: 600; text-decoration: none;
        border: 1px solid #d1d5db; background: #fff; color: #334155;
    }
    .v2-branch-pill.is-active { background: #0f6b43; border-color: #0f6b43; color: #fff; }
</style>

<div class="app__slide-wrapper">
    <!-- 5 KPI Summary Cards (Scoped to Active Branch Tab) -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted fw-semibold">ENROLLED STAFF</div>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= (int) $summary['enrolled'] ?> <span class="fs-6 text-muted fw-normal">/ <?= (int) $summary['staff'] ?></span></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted fw-semibold">TODAY'S MEALS (<?= date('d M') ?>)</div>
                    <div class="fs-4 fw-bold text-success mt-1" id="kpiTodayMeals"><?= (int) $summary['today'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted fw-semibold">TODAY'S OPT-OUTS</div>
                    <div class="fs-4 fw-bold text-warning mt-1"><?= (int) $summary['today_opt_out'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted fw-semibold">CYCLE TOTAL MEALS</div>
                    <div class="fs-4 fw-bold text-primary mt-1" id="kpiCycleMeals"><?= (int) $summary['meals'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="small text-muted fw-semibold">ESTIMATED DEDUCTION</div>
                    <div class="fs-4 fw-bold text-success mt-1">TK. <?= number_format((float) $summary['amount'], 2) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cycle Filter + Sync Attendance -> Meals Command Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-lg-9">
                    <form method="GET" action="<?= $base_url ?>/hrm-v2/meals" class="row g-2 align-items-end">
                        <input type="hidden" name="tab" value="<?= hrmV2E($tab) ?>">
                        <input type="hidden" name="office_branch_id" value="<?= (int) $selectedBranchId ?>">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Company Billing Cycle (26th → 25th)</label>
                            <select class="form-select form-select-sm" onchange="applyWpCycle(this)">
                                <option value="">Custom Date Range</option>
                                <?php foreach ($availableCycles as $cyc): ?>
                                    <option value="<?= hrmV2E($cyc['start_date'] . '|' . $cyc['end_date']) ?>"
                                        <?= ($fromDate === $cyc['start_date'] && $toDate === $cyc['end_date']) ? 'selected' : '' ?>>
                                        <?= hrmV2E($cyc['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">From Date</label>
                            <input type="date" name="from_date" id="wpFromDate" class="form-control form-control-sm" value="<?= hrmV2E($fromDate) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">To Date</label>
                            <input type="date" name="to_date" id="wpToDate" class="form-control form-control-sm" value="<?= hrmV2E($toDate) ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-outline-success w-100 fw-semibold"><i class="fa-solid fa-filter me-1"></i>Load</button>
                        </div>
                    </form>
                </div>
                <div class="col-lg-3">
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/meals/sync-attendance">
                        <input type="hidden" name="from_date" value="<?= hrmV2E($fromDate) ?>">
                        <input type="hidden" name="to_date" value="<?= hrmV2E($toDate) ?>">
                        <input type="hidden" name="office_branch_id" value="<?= (int) $selectedBranchId ?>">
                        <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;" title="Auto-count meals from Present/Late Attendance (respecting Meal ON/OFF & Opt-Outs)">
                            <i class="fa-solid fa-arrows-rotate me-1"></i>Sync Attendance → Meals
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Office Branch Tabs (TPHL-ERP-V2 Parity) -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="<?= $base_url ?>/hrm-v2/meals?tab=<?= urlencode($tab) ?>&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>&office_branch_id=0"
           class="v2-branch-pill <?= $selectedBranchId === 0 ? 'is-active' : '' ?>">
            <i class="fa-solid fa-building"></i>All Offices
            <span class="badge <?= $selectedBranchId === 0 ? 'bg-white text-success' : 'bg-light text-dark border' ?>"><?= (int) $allStats['today'] ?> today / <?= (int) $allStats['meals'] ?> total</span>
        </a>
        <?php foreach ($branches as $b): ?>
            <?php
            $bid = (int) $b['id'];
            $bs  = $branchStats[$bid] ?? ['staff' => 0, 'today' => 0, 'meals' => 0];
            $act = $selectedBranchId === $bid;
            ?>
            <a href="<?= $base_url ?>/hrm-v2/meals?tab=<?= urlencode($tab) ?>&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>&office_branch_id=<?= $bid ?>"
               class="v2-branch-pill <?= $act ? 'is-active' : '' ?>">
                <?= hrmV2E($b['name']) ?>
                <span class="badge <?= $act ? 'bg-white text-success' : 'bg-light text-dark border' ?>"><?= (int) $bs['today'] ?> / <?= (int) $bs['meals'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'tracker'): ?>
        <!-- Interactive Employee x Date Meal Tracker Grid -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-bold small">Employee × Date Meal Consumption Matrix (<?= count($employees) ?> staff)</span>
                    <span class="text-muted ms-2" style="font-size:11px;">
                        <span class="badge bg-success me-1">✓</span>Meal Taken
                        <span class="badge bg-warning text-dark mx-1">✕</span>Opted Out
                        <span class="d-inline-block rounded-circle bg-success mx-1" style="width:7px;height:7px;"></span>Present in Attendance
                    </span>
                </div>
                <input type="text" class="form-control form-control-sm" style="max-width:250px;" placeholder="Search employee, ID, department..." oninput="hrmV2FilterTable(this,'mealGridTbl')">
            </div>
            <div class="v2-meal-grid-wrap">
                <table class="table table-sm table-bordered table-hover mb-0 small v2-meal-grid" id="mealGridTbl">
                    <thead>
                        <tr>
                            <th class="v2-meal-sticky-col">Employee &amp; Dept</th>
                            <th class="text-center">Meal ON/OFF</th>
                            <th class="text-center">Total</th>
                            <th class="text-end">Deduction</th>
                            <?php foreach ($dates as $d): ?>
                                <?php $isTodayCol = ($d === $today); ?>
                                <th class="text-center px-1" style="min-width:38px;<?= $isTodayCol ? 'background:#dcfce7 !important;color:#0f6b43;' : '' ?>">
                                    <div style="font-size:10px;line-height:1.1;"><?= date('d', strtotime($d)) ?></div>
                                    <div class="text-muted" style="font-size:9px;font-weight:500;"><?= date('D', strtotime($d)) ?></div>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($employees)): ?>
                            <tr><td colspan="<?= 4 + count($dates) ?>" class="text-center text-muted py-4">No active employees found for this office branch.</td></tr>
                        <?php else: foreach ($employees as $emp): ?>
                            <?php
                            $eid   = (int) $emp['id'];
                            $rInfo = $emp['rate_info'];
                            $cnt   = (int) ($totalsMap[$eid] ?? 0);
                            $ded   = round($cnt * $rInfo['effective_rate'], 2);
                            ?>
                            <tr data-emp-id="<?= $eid ?>" data-rate="<?= number_format((float) $rInfo['effective_rate'], 2, '.', '') ?>">
                                <td class="v2-meal-sticky-col">
                                    <div class="fw-semibold text-dark">
                                        <?= hrmV2E($emp['full_name']) ?>
                                        <?php if (!empty($emp['is_visiting_branch'])): ?>
                                            <span class="badge bg-warning text-dark ms-1" style="font-size:9.5px;">Visiting (Home: <?= hrmV2E($emp['branch_name']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-muted" style="font-size:10.5px;">
                                        <?= hrmV2E($emp['employee_id'] ?: ('#' . $eid)) ?> &bull; <?= hrmV2E($emp['dept_name']) ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-xs px-2 py-0 fw-semibold <?= $rInfo['enrolled'] ? 'btn-success' : 'btn-outline-secondary' ?>"
                                            style="font-size:10.5px;"
                                            data-enrolled="<?= $rInfo['enrolled'] ? '1' : '0' ?>"
                                            onclick="toggleEmpAllTimeMeal(this, <?= $eid ?>)">
                                        <?= $rInfo['enrolled'] ? 'ON' : 'OFF' ?>
                                    </button>
                                </td>
                                <td class="text-center fw-bold text-success emp-total-cell"><?= $cnt ?></td>
                                <td class="text-end fw-semibold emp-ded-cell">TK. <?= number_format($ded, 2) ?></td>
                                <?php foreach ($dates as $d):
                                    $isOn  = !empty($recordsMap[$eid][$d]);
                                    $isOpt = (($optOutsMap[$eid][$d] ?? '') === 'opt_out');
                                    $isAtt = !empty($attMap[$eid][$d]);
                                    $cls   = $isOn ? 'is-on' : ($isOpt ? 'is-optout' : '');
                                ?><td class="text-center p-1"<?= $d === $today ? ' style="background:#f0fdf4;"' : '' ?>><button type="button" class="v2-meal-cell-btn <?= $cls ?>" data-c="<?= $isOn ? '1' : '0' ?>" data-e="<?= $eid ?>" data-d="<?= $d ?>"><?= $isAtt ? '<span class="v2-att-dot"></span>' : '' ?><span class="cell-icon"><?= $isOn ? '✓' : ($isOpt ? '✕' : '·') ?></span></button></td><?php endforeach; ?>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php elseif ($tab === 'active_report'): ?>
        <!-- OFFICE-WISE ACTIVE MEAL REPORT (Home + Visiting + Guest Meals = Total Orders per Branch) -->
        <?php $ar = $activeReport ?? ['date' => $reportDate, 'grand_emp' => 0, 'grand_visiting' => 0, 'grand_guest' => 0, 'grand_total' => 0, 'branches' => []]; ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <form method="GET" action="<?= $base_url ?>/hrm-v2/meals" class="d-flex flex-wrap align-items-center gap-2">
                    <input type="hidden" name="tab" value="active_report">
                    <input type="hidden" name="from_date" value="<?= hrmV2E($fromDate) ?>">
                    <input type="hidden" name="to_date" value="<?= hrmV2E($toDate) ?>">
                    <label class="small fw-bold mb-0">Report Date:</label>
                    <input type="date" name="report_date" class="form-control form-control-sm" style="width:155px;" value="<?= hrmV2E($reportDate) ?>">
                    <button type="submit" class="btn btn-sm text-white px-3 fw-semibold" style="background:#0f6b43;">Load Active Report</button>
                </form>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-success px-3 py-2">Grand Total: <?= (int) $ar['grand_total'] ?> Meals (Emp: <?= (int) $ar['grand_emp'] ?> &bull; Visiting: <?= (int) $ar['grand_visiting'] ?> &bull; Guest: <?= (int) $ar['grand_guest'] ?>)</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <?php foreach ($ar['branches'] as $ab): ?>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold text-dark"><i class="fa-solid fa-building text-success me-1"></i><?= hrmV2E($ab['branch_name']) ?></span>
                                <div class="text-muted" style="font-size:11px;">
                                    Staff: <strong><?= (int) $ab['employee_meal_count'] ?></strong>
                                    <?php if ((int) $ab['visiting_count'] > 0): ?>
                                        (<span class="text-warning fw-bold"><?= (int) $ab['visiting_count'] ?> Visiting</span>)
                                    <?php endif; ?>
                                    &bull; Guests: <strong><?= (int) $ab['guest_meal_count'] ?></strong>
                                </div>
                            </div>
                            <span class="badge bg-success fs-6 px-3 py-2"><?= (int) $ab['total_meals'] ?> Meals</span>
                        </div>
                        <div class="table-responsive" style="max-height:320px;overflow:auto;">
                            <table class="table table-sm table-hover mb-0 small">
                                <thead class="table-light"><tr><th>#</th><th>Employee</th><th>Department</th></tr></thead>
                                <tbody>
                                    <?php if (empty($ab['employees']) && empty($ab['guests'])): ?>
                                        <tr><td colspan="3" class="text-center text-muted py-3">No active meals ordered at this office on <?= hrmV2Date($ar['date']) ?>.</td></tr>
                                    <?php else: ?>
                                        <?php $sn = 1; foreach ($ab['employees'] as $ae): ?>
                                            <tr>
                                                <td class="text-muted"><?= $sn++ ?></td>
                                                <td>
                                                    <strong><?= hrmV2E($ae['full_name']) ?></strong> <span class="text-muted">(<?= hrmV2E($ae['emp_code']) ?>)</span>
                                                    <?php if (!empty($ae['is_visiting'])): ?>
                                                        <span class="badge bg-warning text-dark ms-1" style="font-size:10px;">Visiting from <?= hrmV2E($ae['home_branch_name']) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-muted"><?= hrmV2E($ae['dept_name']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php foreach ($ab['guests'] as $ag): ?>
                                            <tr class="table-warning">
                                                <td><i class="fa-solid fa-user-group text-warning"></i></td>
                                                <td><strong>Guest Lunch (<?= (int) $ag['count'] ?>)</strong></td>
                                                <td><?= hrmV2E($ag['remarks']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($tab === 'guests'): ?>
        <!-- Guest Meals + Admin Daily Visiting Branch Transfer -->
        <div class="row g-3">
            <div class="col-lg-5">
                <!-- Admin Daily Visiting Branch Transfer -->
                <div class="card border-0 shadow-sm mb-3" style="border-left:4px solid #f59e0b !important;">
                    <div class="card-header bg-white py-2 fw-bold small"><i class="fa-solid fa-right-left text-warning me-1"></i>Daily Meal Branch Transfer / Visiting Employee</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/meals/switch-branch">
                            <input type="hidden" name="admin_transfer" value="1">
                            <input type="hidden" name="meal_project_id" value="<?= (int) ($project['id'] ?? 0) ?>">
                            <input type="hidden" name="redirect_to" value="hrm-v2/meals?tab=active_report">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Employee *</label>
                                <select name="employee_id" class="form-select form-select-sm" required>
                                    <option value="">— Select Employee —</option>
                                    <?php foreach ($allEmps as $ae): ?>
                                        <option value="<?= (int) $ae['id'] ?>"><?= hrmV2E($ae['full_name']) ?> (<?= hrmV2E($ae['employee_id'] ?: ('#' . $ae['id'])) ?> — Home: <?= hrmV2E($ae['branch_name']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">Date *</label>
                                    <input type="date" name="meal_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">Visiting / Target Branch *</label>
                                    <select name="branch_id" class="form-select form-select-sm" required>
                                        <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>"><?= hrmV2E($b['name']) ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-5">
                                    <label class="form-label small fw-semibold mb-1">Meal Counted?</label>
                                    <select name="is_consumed" class="form-select form-select-sm" data-no-search="1">
                                        <option value="1" selected>Yes (Consumed)</option>
                                        <option value="0">No (Skipped)</option>
                                    </select>
                                </div>
                                <div class="col-7">
                                    <label class="form-label small fw-semibold mb-1">Note</label>
                                    <input type="text" name="note" class="form-control form-control-sm" placeholder="Client meeting / Audit visit">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-warning text-dark w-100 fw-semibold">
                                <i class="fa-solid fa-right-left me-1"></i>Transfer Meal to Visiting Branch
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Log Guest Meal -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white py-2 fw-bold small"><i class="fa-solid fa-user-plus text-success me-1"></i>Log Guest Meal (Updates Visiting / Office Active Report)</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/meals/guest/save">
                            <input type="hidden" name="redirect_to" value="hrm-v2/meals?tab=guests">
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">Meal Project</label>
                                    <select name="meal_project_id" class="form-select form-select-sm">
                                        <?php foreach ($projects as $p): ?>
                                            <option value="<?= (int) $p['id'] ?>" <?= (int) $p['id'] === (int) ($project['id'] ?? 0) ? 'selected' : '' ?>><?= hrmV2E($p['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">Office Branch *</label>
                                    <select name="office_branch_id" class="form-select form-select-sm">
                                        <?php foreach ($branches as $b): ?>
                                            <option value="<?= (int) $b['id'] ?>"><?= hrmV2E($b['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold mb-1">Date</label><input type="date" name="meal_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                                <div class="col-6"><label class="form-label small fw-semibold mb-1">Guest Count *</label><input type="number" name="guest_count" class="form-control form-control-sm" value="1" min="1"></div>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold mb-1">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm" placeholder="Client meeting / Auditor / Vendor"></div>
                            <button class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;">Save Guest Meal</button>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Branch Meal Summary (<?= hrmV2Date($fromDate) ?> → <?= hrmV2Date($toDate) ?>)</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 small">
                            <thead class="table-light"><tr><th>Branch</th><th class="text-center">Enrolled</th><th class="text-center">Today</th><th class="text-center">Cycle Meals</th><th class="text-end">Deduction</th></tr></thead>
                            <tbody>
                                <?php foreach ($branches as $b): $bs = $branchStats[(int) $b['id']] ?? ['enrolled' => 0, 'today' => 0, 'meals' => 0, 'amount' => 0]; ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($b['name']) ?></td>
                                        <td class="text-center"><?= (int) $bs['enrolled'] ?></td>
                                        <td class="text-center text-success fw-bold"><?= (int) $bs['today'] ?></td>
                                        <td class="text-center fw-bold"><?= (int) $bs['meals'] ?></td>
                                        <td class="text-end">TK. <?= number_format((float) $bs['amount'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Guest Meal Ledger (<?= count($guestMeals) ?>)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead class="table-light"><tr><th>Date</th><th>Branch</th><th class="text-center">Guests</th><th>Remarks</th></tr></thead>
                            <tbody>
                                <?php if (empty($guestMeals)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">No guest meals logged in this cycle.</td></tr>
                                <?php else: foreach ($guestMeals as $g): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= hrmV2Date($g['meal_date']) ?></td>
                                        <td><?= hrmV2E($g['branch_name']) ?></td>
                                        <td class="text-center fw-bold text-success"><?= (int) $g['guest_count'] ?></td>
                                        <td><?= hrmV2E($g['remarks'] ?: '—') ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Branch Switch / Visiting History Audit Trail -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                <span class="fw-bold small"><i class="fa-solid fa-clock-rotate-left text-success me-1"></i>Meal Office Branch Switch &amp; Visiting Audit Trail (<?= count($switchLogs) ?>)</span>
                <input type="text" class="form-control form-control-sm" style="max-width:250px;" placeholder="Search employee, branch, actor..." oninput="hrmV2FilterTable(this,'swLogTbl')">
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small" id="swLogTbl">
                    <thead class="table-light">
                        <tr>
                            <th>Meal Date</th>
                            <th>Employee</th>
                            <th>From Branch → To Branch</th>
                            <th>Source</th>
                            <th>Switched By &amp; Time</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($switchLogs)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No branch switch logs recorded in this meal cycle yet.</td></tr>
                        <?php else: foreach ($switchLogs as $sl): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= hrmV2Date($sl['meal_date']) ?></td>
                                <td>
                                    <strong><?= hrmV2E($sl['employee_name']) ?></strong>
                                    <div class="text-muted" style="font-size:10.5px;">ID: <?= hrmV2E($sl['emp_code']) ?> &bull; Home: <?= hrmV2E($sl['home_branch_name']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= hrmV2E($sl['from_branch_name']) ?></span>
                                    <i class="fa-solid fa-arrow-right mx-1 text-success"></i>
                                    <span class="badge bg-warning text-dark"><?= hrmV2E($sl['to_branch_name']) ?></span>
                                </td>
                                <td>
                                    <?php if (($sl['switch_source'] ?? '') === 'admin_transfer'): ?>
                                        <span class="badge bg-primary-subtle text-primary">HR / Admin Transfer</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success">Employee Self Switch</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold"><?= hrmV2E($sl['switched_by_name'] ?: 'System') ?></div>
                                    <div class="text-muted" style="font-size:10.5px;"><?= hrmV2DateTime($sl['created_at']) ?></div>
                                </td>
                                <td><?= hrmV2E($sl['note'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<script>
function applyWpCycle(sel) {
    if (!sel.value) return;
    const p = sel.value.split('|');
    if (p.length === 2) {
        document.getElementById('wpFromDate').value = p[0];
        document.getElementById('wpToDate').value = p[1];
        sel.form.submit();
    }
}

const v2MealProjId = <?= (int) ($project['id'] ?? 0) ?>;
const mealGridTblEl = document.getElementById('mealGridTbl');
if (mealGridTblEl) {
    mealGridTblEl.addEventListener('click', function (ev) {
        const btn = ev.target.closest('.v2-meal-cell-btn');
        if (!btn) return;
        toggleGridCell(btn, btn.getAttribute('data-e'), btn.getAttribute('data-d'), v2MealProjId);
    });
}

function toggleGridCell(btn, empId, dateStr, projId) {
    const cur = btn.getAttribute('data-c') === '1';
    const next = !cur;
    btn.setAttribute('data-c', next ? '1' : '0');
    btn.classList.remove('is-optout');
    btn.classList.toggle('is-on', next);
    const ic = btn.querySelector('.cell-icon');
    if (ic) ic.textContent = next ? '✓' : '·';

    // Update row total & deduction live
    const tr = btn.closest('tr');
    if (tr) {
        const totEl = tr.querySelector('.emp-total-cell');
        const dedEl = tr.querySelector('.emp-ded-cell');
        const rate = parseFloat(tr.getAttribute('data-rate') || '0');
        const prevTot = parseInt(totEl ? totEl.textContent : '0', 10) || 0;
        const newTot = Math.max(0, prevTot + (next ? 1 : -1));
        if (totEl) totEl.textContent = String(newTot);
        if (dedEl) dedEl.textContent = 'TK. ' + (newTot * rate).toFixed(2);
    }

    const fd = new FormData();
    fd.append('employee_id', empId);
    fd.append('date', dateStr);
    fd.append('is_consumed', next ? '1' : '0');
    fd.append('meal_project_id', projId);
    fetch('<?= $base_url ?>/hrm-v2/meals/update-cell', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
    }).catch(console.error);
}

function toggleEmpAllTimeMeal(btn, empId) {
    const cur = btn.getAttribute('data-enrolled') === '1';
    const next = !cur;
    btn.setAttribute('data-enrolled', next ? '1' : '0');
    btn.textContent = next ? 'ON' : 'OFF';
    btn.classList.toggle('btn-success', next);
    btn.classList.toggle('btn-outline-secondary', !next);

    const fd = new FormData();
    fd.append('employee_id', empId);
    fd.append('action', next ? 'enable' : 'disable');
    fetch('<?= $base_url ?>/hrm-v2/meals/toggle-all-time', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
    }).catch(console.error);
}
</script>
