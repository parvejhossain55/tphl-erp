<?php
$page = "My Meal Tracker";
$show_breadcrumb = true;
$base_url = $GLOBALS['base_url'] ?? '';
?>

<!-- Custom CSS for My Meal Tracker -->
<style>
.meal-badge-consumed {
    background-color: rgba(16, 185, 129, 0.15) !important;
    color: #059669 !important;
    border: 1px solid rgba(16, 185, 129, 0.3) !important;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.meal-badge-skipped {
    background-color: rgba(239, 68, 68, 0.12) !important;
    color: #dc2626 !important;
    border: 1px solid rgba(239, 68, 68, 0.25) !important;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.meal-badge-scheduled {
    background-color: rgba(107, 114, 128, 0.12) !important;
    color: #6b7280 !important;
    border: 1px solid rgba(107, 114, 128, 0.25) !important;
    font-weight: 500;
    padding: 6px 12px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.meal-today-row {
    background-color: rgba(15, 118, 110, 0.08) !important;
    border-left: 4px solid #0f766e !important;
}
.stat-widget {
    border-radius: 12px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.stat-widget:hover {
    transform: translateY(-2px);
}
.meal-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.meal-stats-grid .stat-widget {
    height: 100%;
    margin-bottom: 0 !important;
}
@media (max-width: 991.98px) {
    .meal-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 575.98px) {
    .meal-stats-grid {
        grid-template-columns: 1fr;
    }
}
@media print {
    body * {
        visibility: hidden;
    }
    #printableMealArea, #printableMealArea * {
        visibility: visible;
    }
    #printableMealArea {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    .no-print {
        display: none !important;
    }
}
</style>

<?php if (empty($is_enrolled) && empty($has_meal_history)): ?>
    <!-- Notice for Unenrolled Employee who NEVER had meal service -->
    <div class="card__wrapper p-5 text-center mb-4">
        <div class="mb-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 72px; height: 72px; background: rgba(245, 158, 11, 0.15); color: #d97706;">
                <i class="fa-solid fa-utensils fs-2"></i>
            </span>
        </div>
        <h4 class="fw-bold mb-2">Meal Deduction Service Not Enabled</h4>
        <p class="text-muted mx-auto" style="max-width: 520px;">
            Your employee profile is currently not enrolled in the company subsidized lunch service (<code>is_meal_deduction = 0</code>). 
            If you would like to join the meal program, please contact HR or Operation management.
        </p>
        <div class="mt-3">
            <a href="<?= $base_url ?>/employee-dashboard" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>
<?php else: ?>

<div id="printableMealArea">
    <!-- Header & Cycle Selector -->
    <div class="card__wrapper p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm"
                     style="width: 54px; height: 54px; background: linear-gradient(135deg, #0f766e, #0d9488); font-size: 24px;">
                    <i class="fa-solid fa-bowl-food"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h4 class="fw-bold mb-0"><?= htmlspecialchars($employee['full_name'] ?? 'My Meal Tracker') ?></h4>
                        <?php if (!empty($is_enrolled)): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                <i class="fa-solid fa-circle-check me-1"></i> Meal Service Active
                            </span>
                        <?php else: ?>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                <i class="fa-solid fa-power-off me-1"></i> Meal Service Inactive (Turned OFF)
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="text-muted small mt-1">
                        <span><strong>ID:</strong> <?= htmlspecialchars($employee['employee_id'] ?? 'N/A') ?></span>
                        <span class="mx-2">•</span>
                        <span><?= htmlspecialchars($employee['designation_name'] ?? 'Designation') ?></span>
                        <span class="mx-2">•</span>
                        <span><?= htmlspecialchars($employee['department_name'] ?? 'Department') ?></span>
                        <span class="mx-2">•</span>
                        <span><?= htmlspecialchars($employee['branch_name'] ?? 'Branch') ?></span>
                    </div>
                </div>
            </div>

            <!-- Cycle Selector & Action Buttons -->
            <div class="d-flex align-items-center gap-2 flex-wrap no-print">
                <form method="GET" action="<?= $base_url ?>/my-meal-tracker" class="d-flex align-items-center gap-2" id="cycleSelectForm">
                    <label class="form-label mb-0 text-muted small fw-semibold text-nowrap">
                        <i class="fa-regular fa-calendar-days me-1"></i> Meal Cycle:
                    </label>
                    <select name="project_id" class="form-select form-select-sm fw-semibold" style="min-width: 260px;" onchange="this.form.submit()">
                        <?php foreach ($mealProjects as $proj): ?>
                            <?php 
                            $isSel = ((int)$proj['id'] === (int)$selectedProjectId); 
                            $dateTxt = (!empty($proj['from_date']) && !empty($proj['to_date']))
                                ? date('d M', strtotime($proj['from_date'])) . ' - ' . date('d M Y', strtotime($proj['to_date']))
                                : '';
                            ?>
                            <option value="<?= (int)$proj['id'] ?>" <?= $isSel ? 'selected' : '' ?>>
                                <?= htmlspecialchars($proj['name']) ?> (<?= $dateTxt ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" onclick="window.print()" title="Print Meal Slip">
                    <i class="fa-solid fa-print me-1"></i> Print
                </button>

                <?php if (!empty($employee)): ?>
                    <?php if (!empty($can_toggle_meal)): ?>
                        <button type="button"
                                id="btnPageToggleMeal"
                                class="btn btn-sm fw-semibold <?= !empty($is_enrolled) ? 'btn-outline-danger' : 'btn-success' ?>"
                                onclick="togglePageMealService(<?= !empty($is_enrolled) ? "'off'" : "'on'" ?>)">
                            <i class="fa-solid <?= !empty($is_enrolled) ? 'fa-power-off' : 'fa-utensils' ?> me-1"></i>
                            <?= !empty($is_enrolled) ? 'Turn Meal OFF' : 'Turn Meal ON' ?>
                        </button>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-2" title="Daily meal ON/OFF cutoff is 11:00 AM">
                            <i class="fa-regular fa-clock me-1"></i> 11:00 AM Cutoff Passed
                        </span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($activeProject)): ?>
            <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap text-muted small">
                    <span class="badge border" style="background: var(--clr-bg-card, transparent); color: inherit; border-color: var(--clr-border-1, #e5e7eb) !important;">
                        <i class="fa-regular fa-clock me-1 text-primary"></i> 
                        Cycle Period: <strong><?= date('d M Y', strtotime($activeProject['from_date'])) ?></strong> to <strong><?= date('d M Y', strtotime($activeProject['to_date'])) ?></strong>
                    </span>
                    <span class="badge border" style="background: var(--clr-bg-card, transparent); color: inherit; border-color: var(--clr-border-1, #e5e7eb) !important;">
                        Standard Meal: <strong>৳<?= number_format($stats['standard_rate'], 2) ?></strong>
                    </span>
                    <span class="badge border" style="background: var(--clr-bg-card, transparent); color: inherit; border-color: var(--clr-border-1, #e5e7eb) !important;">
                        Payable: <strong><?= number_format($stats['percentage'], 0) ?>%</strong> (Company Subsidy: <strong><?= number_format($stats['subsidy_percentage'] ?? 0, 0) ?>%</strong>)
                    </span>
                </div>

                <?php if (!empty($stats['latest_updated'])): ?>
                    <div class="text-muted small">
                        <i class="fa-solid fa-rotate text-success me-1"></i>
                        Last Live Sync: <strong><?= date('d M Y, h:i A', strtotime($stats['latest_updated'])) ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($branchBreakdown) && count($branchBreakdown) > 1): ?>
                <div class="mt-2 d-flex align-items-center gap-2 flex-wrap small">
                    <span class="text-muted fw-semibold"><i class="fa-solid fa-building-circle-check text-primary me-1"></i> Office-wise Count:</span>
                    <?php foreach ($branchBreakdown as $bName => $bCnt): ?>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                            <?= htmlspecialchars($bName) ?>: <strong><?= (int)$bCnt ?></strong>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($is_enrolled) && !empty($branches)): ?>
            <!-- Today's Meal Office Switch Bar -->
            <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2 no-print">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-semibold small" style="color: #0f766e;">
                        <i class="fa-solid fa-building-user me-1"></i> Today's Lunch Office (<?= date('d M Y', strtotime($today)) ?>):
                    </span>
                    <?php if (!empty($isTodayVisiting)): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                            <i class="fa-solid fa-location-dot me-1"></i> Visiting: <?= htmlspecialchars($todayBranchName ?? '') ?> (Home: <?= htmlspecialchars($homeBranchName ?? '') ?>)
                        </span>
                    <?php else: ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="fa-solid fa-house-user me-1"></i> <?= htmlspecialchars($todayBranchName ?? '') ?> (Home)
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($can_toggle_meal)): ?>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <select id="pageTodayMealBranchSelect" class="form-select form-select-sm fw-semibold" style="min-width: 210px;">
                            <?php foreach ($branches as $br): ?>
                                <?php $brId = (int)$br['id']; ?>
                                <option value="<?= $brId ?>" <?= ($brId === (int)($todayBranchId ?? 0)) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($br['name']) ?><?= ($brId === (int)($homeBranchId ?? 0)) ? ' (Home)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" id="btnPageSwitchTodayBranch" class="btn btn-sm fw-semibold text-white" style="background-color: #0f766e; border-color: #0f766e;" onclick="switchPageTodayMealBranch()">
                            <i class="fa-solid fa-right-left me-1"></i> Switch Today's Office
                        </button>
                    </div>
                <?php else: ?>
                    <span class="small text-muted">
                        <i class="fa-regular fa-clock me-1"></i> Office switch locked after 11:00 AM cutoff
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($is_enrolled)): ?>
        <!-- Banner for employees who turned off meal service but have history -->
        <div class="alert alert-warning py-2 px-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2 shadow-sm">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-warning fs-5"></i>
                <div>
                    <strong class="text-dark">Meal Service is currently turned OFF.</strong>
                    <span class="text-muted small ms-1">
                        Meals tracked before your turn-off date remain saved and will be deducted in payroll. Today and future dates will not be counted.
                        <?php if (!empty($can_toggle_meal)): ?>
                            You can re-enable it above before 11:00 AM.
                        <?php else: ?>
                            Cutoff time (11:00 AM) has passed for today; you can re-enable it tomorrow before 11:00 AM or contact HR / Admin.
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <span class="badge bg-secondary-subtle text-danger border border-danger-subtle px-3 py-2 fw-semibold">
                <i class="fa-solid fa-circle-xmark me-1"></i> Service Disabled
            </span>
        </div>
    <?php endif; ?>

    <!-- Summary Stat Cards -->
    <div class="meal-stats-grid mb-4">
        <!-- Card 1: Total Meals Consumed -->
        <div>
            <div class="card__wrapper p-3 stat-widget border-top border-4" style="border-top-color: #10b981 !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Meals Counted</div>
                        <h3 class="fw-bold mb-0 text-success mt-1">
                            <?= (int)$stats['total_consumed'] ?> <small class="fs-6 fw-normal text-muted">/ <?= (int)$stats['total_days'] ?> Days</small>
                        </h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" 
                         style="width: 46px; height: 46px; background: rgba(16, 185, 129, 0.15); color: #10b981; font-size: 20px;">
                        <i class="fa-solid fa-bowl-rice"></i>
                    </div>
                </div>
                <div class="mt-2 small text-muted">
                    <span class="text-danger fw-semibold"><i class="fa-solid fa-ban me-1"></i><?= (int)$stats['total_skipped'] ?></span> OFF days
                </div>
            </div>
        </div>

        <!-- Card 2: Per-Meal Deductible Rate -->
        <div>
            <div class="card__wrapper p-3 stat-widget border-top border-4" style="border-top-color: #0284c7 !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Your Meal Rate</div>
                        <h3 class="fw-bold mb-0 text-primary mt-1">
                            ৳<?= number_format($stats['employee_rate'], 2) ?>
                        </h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" 
                         style="width: 46px; height: 46px; background: rgba(2, 132, 199, 0.15); color: #0284c7; font-size: 20px;">
                        <i class="fa-solid fa-tags"></i>
                    </div>
                </div>
                <div class="mt-2 small text-muted">
                    Standard: ৳<?= number_format($stats['standard_rate'], 2) ?> (<?= number_format($stats['percentage'], 0) ?>%)
                </div>
            </div>
        </div>

        <!-- Card 3: Total Salary Deduction -->
        <div>
            <div class="card__wrapper p-3 stat-widget border-top border-4" style="border-top-color: #ef4444 !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Salary Deduction</div>
                        <h3 class="fw-bold mb-0 text-danger mt-1">
                            ৳<?= number_format($stats['total_deduction'], 2) ?>
                        </h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" 
                         style="width: 46px; height: 46px; background: rgba(239, 68, 68, 0.15); color: #ef4444; font-size: 20px;">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                </div>
                <div class="mt-2 small text-muted">
                    <?= (int)$stats['total_consumed'] ?> meals &times; ৳<?= number_format($stats['employee_rate'], 2) ?> in payroll
                </div>
            </div>
        </div>

        <!-- Card 4: Company Subsidy Provided -->
        <div>
            <div class="card__wrapper p-3 stat-widget border-top border-4" style="border-top-color: #8b5cf6 !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Company Subsidy Saved</div>
                        <h3 class="fw-bold mb-0 text-purple mt-1" style="color: #8b5cf6;">
                            ৳<?= number_format($stats['total_company_subsidy'], 2) ?>
                        </h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" 
                         style="width: 46px; height: 46px; background: rgba(139, 92, 246, 0.15); color: #8b5cf6; font-size: 20px;">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                </div>
                <div class="mt-2 small text-muted">
                    Benefit covered by employer
                </div>
            </div>
        </div>
    </div>

    <!-- Day-by-Day Meal Breakdown -->
    <div class="card__wrapper p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1">
                    <i class="fa-solid fa-calendar-check text-primary me-2"></i> 26 to 25 Daily Meal Breakdown
                </h5>
                <small class="text-muted">Detailed record of each day in the cycle showing whether lunch was counted, opted out, or off.</small>
            </div>

            <!-- Quick Filter Buttons -->
            <div class="d-flex align-items-center gap-2 no-print flex-wrap">
                <div class="btn-group btn-group-sm" role="group" id="filterButtonGroup">
                    <button type="button" class="btn btn-outline-secondary active" onclick="filterTable('all', this)">
                        All (<?= count($dates) ?>)
                    </button>
                    <button type="button" class="btn btn-outline-success" onclick="filterTable('consumed', this)">
                        <i class="fa-solid fa-check me-1"></i> ON (<?= (int)$stats['total_consumed'] ?>)
                    </button>
                    <button type="button" class="btn btn-outline-danger" onclick="filterTable('skipped', this)">
                        <i class="fa-solid fa-xmark me-1"></i> OFF (<?= (int)$stats['total_skipped'] ?>)
                    </button>
                    <?php if ((int)$stats['total_scheduled'] > 0): ?>
                    <button type="button" class="btn btn-outline-secondary" onclick="filterTable('scheduled', this)">
                        <i class="fa-regular fa-clock me-1"></i> Upcoming (<?= (int)$stats['total_scheduled'] ?>)
                    </button>
                    <?php endif; ?>
                </div>

                <div class="input-group input-group-sm" style="width: 200px;">
                    <span class="input-group-text"><i class="fa-solid fa-search"></i></span>
                    <input type="text" id="tableSearch" class="form-control" placeholder="Search date..." onkeyup="searchTable()">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="dailyMealTable">
                <thead style="background: var(--clr-bg-secondary, rgba(0,0,0,0.03)); color: inherit;">
                    <tr class="text-uppercase small fw-bold">
                        <th style="width: 50px;" class="text-center">#</th>
                        <th style="width: 140px;">Date</th>
                        <th style="width: 110px;">Day</th>
                        <th style="width: 160px;">Meal Status</th>
                        <th style="width: 170px;">Meal Office</th>
                        <th style="width: 120px;" class="text-end">Deduction (৳)</th>
                        <th>Attendance Context</th>
                        <th>Opt-Out / Note</th>
                        <th style="width: 160px;" class="text-end">Last Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dates)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-calendar-xmark fs-2 mb-2 d-block"></i>
                                No date records found for this meal project.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $sl = 1;
                        foreach ($dates as $d): 
                            $dtObj = new DateTime($d);
                            $dayName = $dtObj->format('l');
                            $isWeekend = in_array($dayName, ['Friday', 'Saturday']);
                            $isToday = ($d === $today);
                            $isFuture = ($d > $today);

                            $rec = $records[$d] ?? null;
                            $isConsumed = isset($rec['is_consumed']) ? (int)$rec['is_consumed'] : null;
                            $updatedAt = $rec['updated_at'] ?? null;

                            $opt = $optOuts[$d] ?? null;
                            $att = $attendances[$d] ?? null;

                            // Determine status type for filtering
                            $statusType = 'skipped';
                            if ($isConsumed === 1) {
                                $statusType = 'consumed';
                            } elseif ($isFuture && $isConsumed === null) {
                                $statusType = 'scheduled';
                            }
                        ?>
                            <tr class="<?= $isToday ? 'meal-today-row' : '' ?>" data-status-type="<?= $statusType ?>">
                                <td class="text-center text-muted fw-semibold">
                                    <?= $sl++ ?>
                                </td>
                                <td>
                                    <div class="fw-bold d-flex align-items-center gap-2">
                                        <?= date('d M Y', strtotime($d)) ?>
                                        <?php if ($isToday): ?>
                                            <span class="badge bg-primary px-2 py-0" style="font-size: 10px;">TODAY</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($isWeekend): ?>
                                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                                            <?= $dayName ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted fw-semibold"><?= $dayName ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isConsumed === 1): ?>
                                        <span class="meal-badge-consumed">
                                            <i class="fa-solid fa-circle-check text-success"></i> Meal Counted
                                        </span>
                                    <?php elseif ($isConsumed === 0): ?>
                                        <span class="meal-badge-skipped">
                                            <i class="fa-solid fa-circle-xmark text-danger"></i> No Meal
                                        </span>
                                    <?php else: ?>
                                        <?php if ($isFuture): ?>
                                            <span class="meal-badge-scheduled">
                                                <i class="fa-regular fa-clock"></i> Upcoming
                                            </span>
                                        <?php else: ?>
                                            <span class="meal-badge-skipped">
                                                <i class="fa-solid fa-minus"></i> Not Counted
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isConsumed === 1): ?>
                                        <?php
                                        $recBranchId = (int)($rec['office_branch_id'] ?? ($homeBranchId ?? 0));
                                        $recBranchName = !empty($rec['branch_name']) ? $rec['branch_name'] : ($homeBranchName ?? 'Office');
                                        $isRecVisiting = (!empty($homeBranchId) && $recBranchId > 0 && $recBranchId !== (int)$homeBranchId);
                                        ?>
                                        <?php if ($isRecVisiting): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1" title="Visiting meal (Home: <?= htmlspecialchars($homeBranchName ?? '') ?>)">
                                                <i class="fa-solid fa-location-dot me-1"></i><?= htmlspecialchars($recBranchName) ?> <small>(Visiting)</small>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark border px-2 py-1">
                                                <i class="fa-solid fa-building text-muted me-1"></i><?= htmlspecialchars($recBranchName) ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold <?= ($isConsumed === 1) ? 'text-danger' : 'text-muted' ?>">
                                    <?php if ($isConsumed === 1): ?>
                                        ৳<?= number_format($stats['employee_rate'], 2) ?>
                                    <?php else: ?>
                                        ৳0.00
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($att)): ?>
                                        <div class="small">
                                            <span class="badge bg-info-subtle text-info border border-info-subtle me-1">
                                                <?= htmlspecialchars($att['today_status'] ?? 'Recorded') ?>
                                            </span>
                                            <?php if (!empty($att['punch_in_time'])): ?>
                                                <span class="text-muted">In: <?= date('h:i A', strtotime($att['punch_in_time'])) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($opt) && ($opt['status'] ?? '') === 'opt_out'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle small">
                                            <i class="fa-solid fa-hand me-1"></i> Opted out 
                                            <?= !empty($opt['opt_out_time']) ? 'at ' . date('h:i A', strtotime($opt['opt_out_time'])) : '' ?>
                                        </span>
                                    <?php elseif (!empty($opt) && ($opt['status'] ?? '') === 'opt_in'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle small">
                                            <i class="fa-solid fa-check me-1"></i> Opted in 
                                            <?= !empty($opt['opt_out_time']) ? 'at ' . date('h:i A', strtotime($opt['opt_out_time'])) : '' ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end small text-muted">
                                    <?php if (!empty($updatedAt)): ?>
                                        <?= date('d M, h:i A', strtotime($updatedAt)) ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot style="background: var(--clr-bg-secondary, rgba(0,0,0,0.03));">
                    <tr class="fw-bold">
                        <td colspan="4" class="text-end">Total Counted Meals:</td>
                        <td>
                            <span class="badge bg-success px-3 py-2 fs-6">
                                <?= (int)$stats['total_consumed'] ?> Meals
                            </span>
                        </td>
                        <td class="text-end text-danger fs-6">
                            ৳<?= number_format($stats['total_deduction'], 2) ?>
                        </td>
                        <td colspan="3" class="text-muted small">
                            Rate: ৳<?= number_format($stats['employee_rate'], 2) ?> / meal (Payable: <?= number_format($stats['percentage'], 0) ?>%)
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
let currentMealFilter = 'all';

function applyTableFilters() {
    const searchInput = document.getElementById('tableSearch');
    const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
    const table = document.getElementById('dailyMealTable');
    if (!table) return;

    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const rowType = row.getAttribute('data-status-type');
        const matchesType = (currentMealFilter === 'all' || rowType === currentMealFilter);
        const matchesSearch = (!query || row.innerText.toLowerCase().includes(query));
        row.style.display = (matchesType && matchesSearch) ? '' : 'none';
    });
}

function filterTable(type, btnEl) {
    currentMealFilter = type;
    const btnGroup = document.getElementById('filterButtonGroup');
    if (btnGroup) {
        btnGroup.querySelectorAll('button').forEach(btn => btn.classList.remove('active'));
    }
    if (btnEl) {
        btnEl.classList.add('active');
    }
    applyTableFilters();
}

function searchTable() {
    applyTableFilters();
}

function getMealTestQuerySuffix() {
    const sp = new URLSearchParams(window.location.search);
    return (sp.has('test_meal') || sp.has('preview_meal') || sp.has('test_modal')) ? '?test_meal=1' : '';
}

function switchPageTodayMealBranch() {
    const sel = document.getElementById('pageTodayMealBranchSelect');
    const btn = document.getElementById('btnPageSwitchTodayBranch');
    if (!sel || !btn) return;
    const branchId = parseInt(sel.value, 10) || 0;
    if (!branchId) return;

    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Updating...';

    fetch('<?= $base_url ?>/api/employee/switch-today-branch' + getMealTestQuerySuffix(), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ branch_id: branchId })
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.success) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Office Updated',
                    text: data.message || 'Today\'s lunch office updated successfully.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => window.location.reload());
            } else {
                window.location.reload();
            }
        } else {
            alert((data && data.message) ? data.message : 'Failed to switch today\'s office branch.');
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    })
    .catch(() => {
        alert('Network error while switching office branch.');
        btn.disabled = false;
        btn.innerHTML = origHtml;
    });
}

function togglePageMealService(action) {
    const btn = document.getElementById('btnPageToggleMeal');
    if (!btn) return;
    const confirmMsg = (action === 'off')
        ? 'Are you sure you want to turn OFF your meal service from today?'
        : 'Turn ON your meal service from today?';
    if (!confirm(confirmMsg)) return;

    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Updating...';

    fetch('<?= $base_url ?>/api/employee/toggle-all-time-meal' + getMealTestQuerySuffix(), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: action })
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.success) {
            window.location.reload();
        } else {
            alert((data && data.message) ? data.message : 'Failed to update meal service.');
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    })
    .catch(() => {
        alert('Network error while updating meal service.');
        btn.disabled = false;
        btn.innerHTML = origHtml;
    });
}
</script>

<?php endif; ?>
