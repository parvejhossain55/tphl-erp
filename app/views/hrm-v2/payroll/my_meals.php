<?php
$emp        = $history['employee'] ?? null;
$rateInfo   = $history['rate_info'] ?? ['enrolled' => false, 'base_rate' => 120, 'percentage' => 50, 'effective_rate' => 0];
$records    = $history['records'] ?? [];
$todaySt    = $history['today_status'] ?? ['date' => date('Y-m-d'), 'date_label' => date('d M, Y'), 'is_opted_out' => false, 'is_consumed' => false, 'can_toggle_today' => false];
$branches   = $history['branches'] ?? [];
$isEnrolled = !empty($rateInfo['enrolled']);
$totMeals   = (int) ($history['total_consumed'] ?? 0);
$totAmt     = (float) ($history['total_amount'] ?? 0);
$totSubSaved= (float) ($history['total_subsidy_saved'] ?? 0);
$lastUpd    = $history['last_updated'] ?? null;
$homeBrId   = (int) ($todaySt['home_branch_id'] ?? 1);
$homeBrName = (string) ($todaySt['home_branch_name'] ?? 'Head Office');
$todayBrId  = (int) ($todaySt['today_branch_id'] ?? $homeBrId);
$todayBrName= (string) ($todaySt['today_branch_name'] ?? $homeBrName);
$isTodayVis = !empty($todaySt['is_today_visiting']);
$canSwitchToday = $canManage || !empty($todaySt['can_toggle_today']);

$v2Title = 'My Subsidized Meal Service & History';
$v2Subtitle = $emp
    ? ($emp['full_name'] . ' (ID: ' . ($emp['employee_id'] ?: ('#' . $emp['id'])) . ') • Synced live with Attendance Report & Office Meal Tracker.')
    : 'Track your daily office subsidized meals, ON/OFF service toggle, and billing cycle deductions.';
$v2Badge = $isEnrolled ? 'Meal Service: ON' : 'Meal Service: OFF';

$v2ActionsHtml = '';
if ($canManage) {
    $v2ActionsHtml .= '<a href="' . $base_url . '/hrm-v2/meals" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-table-cells me-1"></i>Office Meal Workplace</a>';
}
$v2ActionsHtml .= '<a href="' . $base_url . '/hrm-v2/meals/export-csv?mode=my&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . '" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-file-csv me-1"></i>Export CSV</a>';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <?php if (!$emp): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="fa-solid fa-user-slash fs-2 mb-2 d-block"></i>
                No employee profile is linked to your login account yet. Please contact HR to link your Employee ID.
            </div>
        </div>
    <?php else: ?>
        <!-- Top Service ON/OFF & Today Cutoff Control Bar -->
        <div class="card border-0 shadow-sm mb-3" style="border-left:4px solid #0f6b43 !important;">
            <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(15,107,67,0.12);color:#0f6b43;">
                        <i class="fa-solid fa-utensils fs-5"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark">Office Subsidized Lunch Service</span>
                            <?php if ($isEnrolled): ?>
                                <span class="badge" style="background:#0f6b43;color:#fff;"><i class="fa-solid fa-circle-check me-1"></i>Service Active (ON)</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Service Inactive (OFF)</span>
                            <?php endif; ?>
                            <?php if ($lastUpd): ?>
                                <span class="badge bg-light text-muted border"><i class="fa-regular fa-clock me-1"></i>Updated: <?= hrmV2DateTime($lastUpd) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-muted mt-1">
                            Subsidized rate: <strong>TK. <?= number_format((float) $rateInfo['effective_rate'], 2) ?> / meal</strong>
                            (<?= number_format((float) $rateInfo['percentage'], 0) ?>% of TK. <?= number_format((float) $rateInfo['base_rate'], 2) ?>)
                            &bull; Auto-counted when Present/Late in Attendance &bull; Daily cutoff: <strong>11:00 AM</strong>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <!-- Meal ON/OFF + Today's Visiting Office Branch Modal Button -->
                    <button type="button" class="btn btn-sm text-white fw-semibold" style="background:#0f6b43;" data-bs-toggle="modal" data-bs-target="#v2MyMealManageModal">
                        <i class="fa-solid fa-sliders me-1"></i>Meal ON/OFF &amp; Office Branch
                    </button>

                    <!-- Skip Today / Opt In Today (Before 11 AM) -->
                    <?php if ($isEnrolled && !empty($todaySt['can_toggle_today'])): ?>
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/meals/toggle-daily" class="d-inline">
                            <input type="hidden" name="redirect_to" value="hrm-v2/my-meals">
                            <input type="hidden" name="date" value="<?= hrmV2E($todaySt['date']) ?>">
                            <input type="hidden" name="action" value="<?= !empty($todaySt['is_opted_out']) ? 'opt_in' : 'opt_out' ?>">
                            <button type="submit" class="btn btn-sm <?= !empty($todaySt['is_opted_out']) ? 'text-white' : 'btn-warning text-dark' ?> fw-semibold" style="<?= !empty($todaySt['is_opted_out']) ? 'background:#0f6b43;' : '' ?>">
                                <i class="fa-solid <?= !empty($todaySt['is_opted_out']) ? 'fa-check' : 'fa-ban' ?> me-1"></i>
                                <?= !empty($todaySt['is_opted_out']) ? 'Opt In Today (' . $todaySt['date_label'] . ')' : 'Skip Today (' . $todaySt['date_label'] . ')' ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- Schedule Future Opt-Out Modal Trigger -->
                    <?php if ($isEnrolled): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" data-bs-toggle="collapse" data-bs-target="#scheduleOptOutCollapse">
                            <i class="fa-regular fa-calendar-xmark me-1"></i>Schedule Opt-Out
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Collapsible Future Date Opt-Out Scheduler -->
            <div class="collapse border-top bg-light" id="scheduleOptOutCollapse">
                <div class="card-body py-3">
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/meals/toggle-daily" class="row g-2 align-items-end">
                        <input type="hidden" name="redirect_to" value="hrm-v2/my-meals">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Date * (Today before 11 AM or future)</label>
                            <input type="date" name="date" class="form-control form-control-sm"
                                   min="<?= (int) date('H') >= 11 ? date('Y-m-d', strtotime('+1 day')) : date('Y-m-d') ?>"
                                   value="<?= (int) date('H') >= 11 ? date('Y-m-d', strtotime('+1 day')) : date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Action *</label>
                            <select name="action" class="form-select form-select-sm">
                                <option value="opt_out">Opt Out (Skip Lunch)</option>
                                <option value="opt_in">Opt In (Take Lunch)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Reason</label>
                            <input type="text" name="reason" class="form-control form-control-sm" placeholder="Outside site visit / Fasting / Leave">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 4 KPI Summary Cards (Exact TPHL-ERP-V2 HrmMyMealHistoryPage Parity) -->
        <div class="row g-2 mb-3">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small fw-bold text-uppercase text-muted">Meals Consumed</div>
                        <div class="fs-4 fw-bold text-success mt-1"><?= $totMeals ?> Meals</div>
                        <div class="text-muted" style="font-size:11.5px;"><?= hrmV2Date($fromDate) ?> → <?= hrmV2Date($toDate) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small fw-bold text-uppercase text-muted">Subsidized Rate</div>
                        <div class="fs-4 fw-bold text-dark mt-1">TK. <?= number_format((float) $rateInfo['effective_rate'], 2) ?></div>
                        <div class="text-muted" style="font-size:11.5px;"><?= number_format((float) $rateInfo['percentage'], 0) ?>% of TK. <?= number_format((float) $rateInfo['base_rate'], 2) ?> / meal</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small fw-bold text-uppercase text-muted">Cycle Deduction</div>
                        <div class="fs-4 fw-bold text-success mt-1">TK. <?= number_format($totAmt, 2) ?></div>
                        <div class="text-muted" style="font-size:11.5px;"><?= $totMeals ?> meals &times; TK. <?= number_format((float) $rateInfo['effective_rate'], 2) ?> &bull; Subsidy saved: TK. <?= number_format($totSubSaved, 2) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small fw-bold text-uppercase text-muted">Today (<?= hrmV2E($todaySt['date_label']) ?>)</div>
                        <div class="mt-2">
                            <?php if (!$isEnrolled): ?>
                                <span class="badge bg-danger px-2 py-1"><i class="fa-solid fa-circle-xmark me-1"></i>Meal Service OFF</span>
                            <?php elseif (!empty($todaySt['is_opted_out'])): ?>
                                <span class="badge bg-warning text-dark px-2 py-1">Opted Out Today</span>
                            <?php elseif (!empty($todaySt['is_consumed'])): ?>
                                <span class="badge bg-success px-2 py-1"><i class="fa-solid fa-check me-1"></i>Meal Counted Today</span>
                            <?php else: ?>
                                <span class="badge bg-info-subtle text-dark border px-2 py-1">Awaiting Punch-In</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted mt-1" style="font-size:11.5px;">
                            Office: <strong class="text-dark"><?= hrmV2E($todayBrName) ?></strong>
                            <?php if ($isTodayVis): ?>
                                <span class="badge bg-warning text-dark ms-1" style="font-size:9.5px;">Visiting</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cycle / Date Filter & Live Search -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-2">
                <form method="GET" action="<?= $base_url ?>/hrm-v2/my-meals" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Billing Cycle (26th → 25th)</label>
                        <select class="form-select form-select-sm" onchange="applyMyMealCycle(this)">
                            <option value="">Custom Date Range</option>
                            <?php foreach ($availableCycles as $cyc): ?>
                                <option value="<?= hrmV2E($cyc['start_date'] . '|' . $cyc['end_date']) ?>"
                                    <?= ($fromDate === $cyc['start_date'] && $toDate === $cyc['end_date']) ? 'selected' : '' ?>>
                                    <?= hrmV2E($cyc['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">From Date</label>
                        <input type="date" name="from_date" id="myMealFrom" class="form-control form-control-sm" value="<?= hrmV2E($fromDate) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">To Date</label>
                        <input type="date" name="to_date" id="myMealTo" class="form-control form-control-sm" value="<?= hrmV2E($toDate) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;">
                            <i class="fa-solid fa-rotate me-1"></i>Apply Dates
                        </button>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Live Search Table</label>
                        <input type="text" class="form-control form-control-sm" placeholder="Search date, status, remarks..." oninput="hrmV2FilterTable(this,'myMealHistTbl')">
                    </div>
                </form>
            </div>
        </div>

        <!-- Daily Meal & Attendance Ledger Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                <span class="fw-bold small"><i class="fa-solid fa-list-check text-success me-1"></i>My Daily Meal &amp; Attendance Sync Ledger (<?= count($records) ?> days)</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    Total: <?= $totMeals ?> Meals &bull; TK. <?= number_format($totAmt, 2) ?>
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small" id="myMealHistTbl">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Branch</th>
                            <th class="text-center">Attendance Status</th>
                            <th class="text-center">Meal Status</th>
                            <th>Source / Remarks</th>
                            <th>Last Updated</th>
                            <th class="text-end">Charge (BDT)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($records)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No meal records found for the selected period.</td></tr>
                        <?php else: foreach ($records as $r): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= hrmV2Date($r['meal_date']) ?> <span class="text-muted fw-normal">(<?= date('D', strtotime($r['meal_date'])) ?>)</span></td>
                                <td>
                                    <?= hrmV2E($r['branch_name']) ?>
                                    <?php if (!empty($r['is_visiting'])): ?>
                                        <span class="badge bg-warning text-dark ms-1" style="font-size:10px;">Visiting</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= hrmV2StatusBadge($r['att_status']) ?>
                                    <?php if (!empty($r['in_time'])): ?>
                                        <div class="text-muted" style="font-size:10px;">In: <?= date('h:i A', strtotime($r['in_time'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($r['is_consumed'])): ?>
                                        <span class="badge" style="background:#0f6b43;color:#fff;"><i class="fa-solid fa-utensils me-1"></i>Meal Taken</span>
                                    <?php elseif (!empty($r['is_opted_out'])): ?>
                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-ban me-1"></i>Opted Out</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold"><i class="fa-solid fa-circle-xmark me-1"></i>Skipped</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?= hrmV2E($r['remarks']) ?></td>
                                <td class="text-muted text-nowrap" style="font-size:11px;"><?= !empty($r['updated_at']) ? hrmV2DateTime($r['updated_at']) : '—' ?></td>
                                <td class="text-end fw-bold <?= !empty($r['is_consumed']) ? 'text-success' : 'text-muted' ?>">
                                    TK. <?= number_format((float) $r['charge'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                    <?php if (!empty($records)): ?>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3">Cycle Total (<?= hrmV2Date($fromDate) ?> → <?= hrmV2Date($toDate) ?>)</th>
                                <th class="text-center text-success"><?= $totMeals ?> Meals</th>
                                <th colspan="2"></th>
                                <th class="text-end text-success">TK. <?= number_format($totAmt, 2) ?></th>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        <!-- MODAL: Manage Meal Service ON/OFF & Today's Lunch Office / Visiting Branch -->
        <div class="modal fade" id="v2MyMealManageModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
                    <div class="modal-header py-3" style="background:#0f6b43;color:#fff;">
                        <div>
                            <h6 class="modal-title mb-0 fw-bold"><i class="fa-solid fa-utensils me-2"></i>All-Time Meal Service &amp; Office Branch</h6>
                            <div style="font-size:11px;opacity:0.85;">Toggle Meal ON/OFF or switch today's lunch office (Visiting Branch)</div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3">
                        <!-- Current Status Card -->
                        <div class="p-3 rounded-3 mb-3 border" style="background:<?= $isEnrolled ? '#f0fdf4' : '#fef2f2' ?>;border-color:<?= $isEnrolled ? '#bbf7d0' : '#fecaca' ?> !important;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small text-muted">Current Meal Service</div>
                                    <div class="fw-bold <?= $isEnrolled ? 'text-success' : 'text-danger' ?>">
                                        <?= $isEnrolled ? 'Meal Service is ON (Active)' : 'Meal Service is OFF (Disabled)' ?>
                                    </div>
                                </div>
                                <form method="POST" action="<?= $base_url ?>/hrm-v2/meals/toggle-all-time">
                                    <input type="hidden" name="redirect_to" value="hrm-v2/my-meals">
                                    <input type="hidden" name="action" value="<?= $isEnrolled ? 'disable' : 'enable' ?>">
                                    <button type="submit" class="btn btn-sm <?= $isEnrolled ? 'btn-outline-danger' : 'text-white' ?> fw-semibold" style="<?= !$isEnrolled ? 'background:#0f6b43;' : '' ?>">
                                        <i class="fa-solid <?= $isEnrolled ? 'fa-power-off' : 'fa-check' ?> me-1"></i>
                                        <?= $isEnrolled ? 'Turn OFF' : 'Turn ON' ?>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Today's Lunch Office / Visiting Branch Switcher -->
                        <?php if ($isEnrolled && !empty($branches)): ?>
                            <div class="p-3 rounded-3 border mb-2" style="background:#f0fdfa;border-color:#99f6e4 !important;">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">
                                    <span class="fw-bold small text-success"><i class="fa-solid fa-building-user me-1"></i>Today's Lunch Office (<?= date('d M, Y') ?>)</span>
                                    <?php if ($isTodayVis): ?>
                                        <span class="badge bg-warning text-dark">Visiting (Home: <?= hrmV2E($homeBrName) ?>)</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Home Branch</span>
                                    <?php endif; ?>
                                </div>
                                <form method="POST" action="<?= $base_url ?>/hrm-v2/meals/switch-branch">
                                    <input type="hidden" name="meal_date" value="<?= date('Y-m-d') ?>">
                                    <input type="hidden" name="redirect_to" value="hrm-v2/my-meals">
                                    <div class="mb-2">
                                        <select name="branch_id" class="form-select form-select-sm fw-semibold" <?= !$canSwitchToday ? 'disabled' : '' ?>>
                                            <?php foreach ($branches as $br): $bid = (int) $br['id']; ?>
                                                <option value="<?= $bid ?>" <?= $bid === $todayBrId ? 'selected' : '' ?>>
                                                    <?= hrmV2E($br['name']) ?><?= $bid === $homeBrId ? ' (Home)' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <input type="text" name="note" class="form-control form-control-sm" placeholder="Optional note (e.g. Working at Gulshan office today)" <?= !$canSwitchToday ? 'disabled' : '' ?>>
                                    </div>
                                    <?php if ($canSwitchToday): ?>
                                        <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;">
                                            <i class="fa-solid fa-right-left me-1"></i>Update Today's Lunch Office
                                        </button>
                                    <?php else: ?>
                                        <div class="alert alert-warning py-1 px-2 small mb-0">
                                            <i class="fa-regular fa-clock me-1"></i>11:00 AM daily cutoff has passed. Contact HR if you need an office branch transfer today.
                                        </div>
                                    <?php endif; ?>
                                </form>
                                <div class="text-muted mt-2" style="font-size:11px;">
                                    Switching updates your meal office &amp; syncs live with the <strong>Office Active Meal Report</strong> and <strong>Branch Switch History</strong>.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script>
function applyMyMealCycle(sel) {
    if (!sel.value) return;
    const parts = sel.value.split('|');
    if (parts.length === 2) {
        document.getElementById('myMealFrom').value = parts[0];
        document.getElementById('myMealTo').value = parts[1];
        sel.form.submit();
    }
}
</script>
