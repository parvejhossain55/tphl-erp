<?php
$empName   = $empProfile['full_name'] ?? $me['full_name'];
$empCode   = !empty($empProfile['smart_employee_code']) ? $empProfile['smart_employee_code'] : (!empty($empProfile['employee_id']) ? $empProfile['employee_id'] : ('#' . $empId));
$deptName  = $empProfile['dept_name'] ?? 'General';
$desigName = $empProfile['desig_name'] ?? 'Staff';
$shiftName = $empProfile['shift_name'] ?? 'Regular';
$shiftStart= !empty($empProfile['shift_start']) ? date('h:i A', strtotime($empProfile['shift_start'])) : '09:30 AM';
$shiftGrace= (int) ($empProfile['shift_grace'] ?? 15);
$bossName  = $empProfile['boss_name'] ?? 'Not Assigned';
$nextPunchType  = $hasPunchedInToday ? 'CHECK_OUT' : 'CHECK_IN';
$nextPunchLabel = $hasPunchedInToday ? 'Mobile GPS Punch Out' : 'Mobile GPS Punch In';

$v2Title = 'My Personal Attendance, Mobile GPS Punch & Leave Hub — ' . $empName;
$v2Subtitle = '';
$v2Badge = 'Shift: ' . $shiftName . ' (' . $shiftStart . ' + ' . $shiftGrace . 'm grace)';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<style>
.v2-ss-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
    height: 100%;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
}
.v2-ss-pill-btn {
    border: 1px solid #d1e7dd;
    background: #f8fafc;
    color: #1e293b;
    border-radius: 9px;
    padding: 9px 12px;
    font-size: 12.5px;
    font-weight: 600;
    width: 100%;
    text-align: center;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.v2-ss-pill-btn:hover {
    background: #0f6b43;
    color: #fff;
    border-color: #0f6b43;
}
.v2-ss-pill-btn.primary-action {
    background: #0f6b43;
    color: #fff;
    border-color: #0f6b43;
}
.v2-ss-pill-btn.primary-action:hover {
    background: #0b5334;
}
.v2-site-chip {
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #334155;
    border-radius: 8px;
    padding: 5px 11px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.v2-site-chip.active {
    background: #ecfdf5;
    border-color: #0f6b43;
    color: #0f6b43;
}
.v2-media-drop {
    border: 1.5px dashed #cbd5e1;
    border-radius: 10px;
    padding: 14px 10px;
    text-align: center;
    cursor: pointer;
    background: #f8fafc;
    transition: border-color 0.2s;
}
.v2-media-drop:hover {
    border-color: #0f6b43;
    background: #f0fdf4;
}
/* Combined Tipsoi + TPHL-ERP V2 Real-Time Analytics Cards */
.v2-analytics-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px 18px;
    height: 100%;
    box-shadow: 0 3px 12px rgba(15, 107, 67, 0.05);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.v2-donut-box {
    position: relative;
    width: 98px;
    height: 98px;
    flex-shrink: 0;
}
.v2-donut-box svg {
    width: 98px;
    height: 98px;
    transform: rotate(-90deg);
}
.v2-donut-track {
    fill: none;
    stroke: #e2e8f0;
    stroke-width: 9;
}
.v2-donut-fill {
    fill: none;
    stroke-width: 9;
    stroke-linecap: round;
    transition: stroke-dashoffset 0.55s ease;
}
.v2-donut-center {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    line-height: 1.1;
}
.v2-donut-val {
    font-size: 20px;
    font-weight: 800;
    color: #0f172a;
}
.v2-donut-sub {
    font-size: 10.5px;
    color: #64748b;
    margin-top: 2px;
}
.v2-stat-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12.5px;
    padding: 3px 0;
}
.v2-stat-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 7px;
    flex-shrink: 0;
}
.v2-period-pills {
    display: inline-flex;
    background: #f1f5f9;
    border-radius: 999px;
    padding: 2px;
    gap: 2px;
}
.v2-period-pill {
    border: 0;
    background: transparent;
    color: #475569;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.2s;
}
.v2-period-pill.active {
    background: #0f6b43;
    color: #fff;
}
.v2-today-punch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 12px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    text-decoration: none;
    color: #0f172a;
    font-weight: 600;
    font-size: 12.5px;
    cursor: pointer;
    width: 100%;
    transition: all 0.2s;
}
.v2-today-punch-row:hover {
    background: #ecfdf5;
    border-color: #0f6b43;
    color: #0f6b43;
}
.v2-pulse-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #0f6b43;
    box-shadow: 0 0 0 4px rgba(15, 107, 67, 0.16);
    flex-shrink: 0;
}
.v2-leave-mini-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.v2-leave-mini-card {
    flex: 1 1 110px;
    min-width: 108px;
    padding: 8px 10px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
}
.v2-leave-mini-bar {
    height: 4px;
    border-radius: 4px;
    background: #e2e8f0;
    overflow: hidden;
    margin-top: 6px;
}
.v2-leave-mini-bar > span {
    display: block;
    height: 100%;
    background: #0f6b43;
    border-radius: 4px;
}
@media (max-width: 767.98px) {
    .v2-analytics-card, .v2-ss-card {
        padding: 14px;
    }
    .v2-ss-pill-btn {
        min-height: 42px;
        font-size: 12.5px;
    }
    .v2-today-punch-row {
        min-height: 44px;
    }
    .v2-leave-mini-strip {
        flex-wrap: nowrap;
        overflow-x: auto;
        scrollbar-width: none;
        padding-bottom: 2px;
    }
    .v2-leave-mini-card {
        flex: 0 0 132px;
    }
}
</style>

<?php
$mA = $monthAnalytics ?? [
    'on_time' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'off' => 0,
    'present_days' => 0, 'working_days' => 0, 'attendance_pct' => 0,
    'worked_mins' => 0, 'base_worked_mins' => 0, 'expected_mins' => 0, 'expected_hours' => 0,
    'work_pct' => 0, 'work_ring_pct' => 0, 'avg_mins_per_day' => 0, 'target_mins_per_day' => 540, 'today_live_in_ts' => 0,
];
$rA = $rangeAnalytics ?? $mA;
$tS = $todaySummary ?? [
    'date_label' => date('D, d M Y'), 'workplace' => 'The Premium Homes Ltd',
    'has_in' => false, 'has_out' => false, 'in_time' => null, 'out_time' => null,
    'in_ts' => 0, 'is_live' => false, 'worked_mins' => 0, 'expected_mins' => 540,
    'status' => 'Not Punched', 'late_by' => '',
];
$monthLblText  = $monthLabel ?? date('F Y');
$rangeLblText  = hrmV2Date($fromDate) . ' → ' . hrmV2Date($toDate);
$initPeriodKey = !empty($isCustomDateSearch) ? 'range' : 'month';
$initA         = ($initPeriodKey === 'range') ? $rA : $mA;
$initLblText   = ($initPeriodKey === 'range') ? $rangeLblText : $monthLblText;
$donutCirc = 2 * M_PI * 40; // r=40 => ~251.33
$attOffset = $donutCirc * (1 - (min(100, (int) $initA['attendance_pct']) / 100));
$wrkOffset = $donutCirc * (1 - (min(100, (int) $initA['work_ring_pct']) / 100));
$mWorkedH  = (int) floor($initA['worked_mins'] / 60);
$mWorkedM  = $initA['worked_mins'] % 60;
$mAvgH     = (int) floor($initA['avg_mins_per_day'] / 60);
$mAvgM     = $initA['avg_mins_per_day'] % 60;
$tWorkedH  = (int) floor($tS['worked_mins'] / 60);
$tWorkedM  = $tS['worked_mins'] % 60;
$tPct      = $tS['expected_mins'] > 0 ? min(100, (int) round(($tS['worked_mins'] / $tS['expected_mins']) * 100)) : 0;
$tStatusCls = match ($tS['status']) {
    'On time'  => 'bg-success-subtle text-success border border-success-subtle',
    'Late'     => 'bg-warning-subtle text-dark border border-warning',
    'On Leave' => 'bg-info-subtle text-dark border border-info-subtle',
    'Off Day', 'Holiday' => 'bg-secondary-subtle text-secondary border',
    default    => 'bg-light text-muted border',
};
?>

<div class="app__slide-wrapper">
    <!-- COMBINED TIPSOI + TPHL-ERP REAL-TIME ATTENDANCE & 9H WORK HOURS ANALYTICS ROW -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div class="small fw-bold text-dark">
            <i class="fa-solid fa-chart-pie text-success me-1"></i>Real-Time Attendance &amp; Work Hours Overview
            <span class="text-muted fw-normal ms-1" id="v2AnalyticsPeriodSubtitle">(<?= hrmV2E($initLblText) ?> &bull; 9h / working day)</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="<?= $base_url ?>/hrm-v2/self-service" class="d-flex flex-wrap align-items-center gap-1">
                <input type="hidden" name="tab" value="<?= hrmV2E($activeTab) ?>">
                <input type="date" name="from_date" class="form-control form-control-sm py-0 px-2" style="width:128px;height:28px;font-size:11.5px;" value="<?= hrmV2E($fromDate) ?>" title="From Date">
                <span class="text-muted" style="font-size:11px;">to</span>
                <input type="date" name="to_date" class="form-control form-control-sm py-0 px-2" style="width:128px;height:28px;font-size:11.5px;" value="<?= hrmV2E($toDate) ?>" title="To Date">
                <button type="submit" class="btn btn-sm text-white py-0 px-2" style="background:#0f6b43;height:28px;font-size:11.5px;">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                </button>
            </form>
            <div class="v2-period-pills" role="group" aria-label="Analytics Period">
                <button type="button" class="v2-period-pill <?= $initPeriodKey === 'month' ? 'active' : '' ?>" id="v2BtnPeriodMonth" onclick="v2SwitchAnalyticsPeriod('month')"><?= hrmV2E($monthLblText) ?></button>
                <button type="button" class="v2-period-pill <?= $initPeriodKey === 'range' ? 'active' : '' ?>" id="v2BtnPeriodRange" onclick="v2SwitchAnalyticsPeriod('range')">Searched Range</button>
            </div>
        </div>
    </div>

    <div class="row  mb-3">
        <!-- Analytics Card 1: My Attendance Donut (Tipsoi-style + TPHL Emerald Theme) -->
        <div class="col-12 col-md-6 col-lg-4">
            <div class="v2-analytics-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark" style="font-size:14px;">My Attendance</span>
                    <span class="text-muted small" id="v2AttCardPeriod"><?= hrmV2E($initLblText) ?></span>
                </div>
                <div class="d-flex align-items-center gap-3 my-1">
                    <div class="v2-donut-box">
                        <svg viewBox="0 0 98 98">
                            <circle class="v2-donut-track" cx="49" cy="49" r="40"></circle>
                            <circle class="v2-donut-fill" id="v2AttDonutArc" cx="49" cy="49" r="40"
                                    stroke="#0f6b43"
                                    stroke-dasharray="<?= number_format($donutCirc, 2, '.', '') ?>"
                                    stroke-dashoffset="<?= number_format($attOffset, 2, '.', '') ?>"></circle>
                        </svg>
                        <div class="v2-donut-center">
                            <span class="v2-donut-val" id="v2AttPresentVal"><?= (int) $initA['present_days'] ?></span>
                            <span class="v2-donut-sub" id="v2AttWorkingSub">of <?= (int) $initA['working_days'] ?> days</span>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <div class="v2-stat-row">
                            <span class="text-muted"><span class="v2-stat-dot" style="background:#0f6b43;"></span>On time</span>
                            <strong class="text-dark" id="v2AttOnTime"><?= (int) $initA['on_time'] ?></strong>
                        </div>
                        <div class="v2-stat-row">
                            <span class="text-muted"><span class="v2-stat-dot" style="background:#d97706;"></span>Late</span>
                            <strong class="text-dark" id="v2AttLate"><?= (int) $initA['late'] ?></strong>
                        </div>
                        <div class="v2-stat-row">
                            <span class="text-muted"><span class="v2-stat-dot" style="background:#dc2626;"></span>Absent</span>
                            <strong class="text-dark" id="v2AttAbsent"><?= (int) $initA['absent'] ?></strong>
                        </div>
                        <div class="v2-stat-row">
                            <span class="text-muted"><span class="v2-stat-dot" style="background:#7bb7b3;"></span>On leave</span>
                            <strong class="text-dark" id="v2AttLeave"><?= (int) $initA['leave'] ?></strong>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top text-muted" style="font-size:11px;">
                    <span>Off / Holiday: <strong class="text-dark" id="v2AttOff"><?= (int) $initA['off'] ?>d</strong></span>
                    <span>Attendance Rate: <strong class="text-success" id="v2AttRate"><?= (int) $initA['attendance_pct'] ?>%</strong></span>
                </div>
            </div>
        </div>

        <!-- Analytics Card 2: Work Hours Donut (9h Expected / Working Day, Real-Time Live Ticking) -->
        <div class="col-12 col-md-6 col-lg-4">
            <div class="v2-analytics-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark" style="font-size:14px;">Work Hours</span>
                    <span class="badge rounded-pill" style="background:#ecfdf5;color:#0f6b43;border:1px solid #bbf7d0;font-size:10.5px;">9h / working day</span>
                </div>
                <div class="d-flex align-items-center gap-3 my-1">
                    <div class="v2-donut-box">
                        <svg viewBox="0 0 98 98">
                            <circle class="v2-donut-track" cx="49" cy="49" r="40"></circle>
                            <circle class="v2-donut-fill" id="v2WorkDonutArc" cx="49" cy="49" r="40"
                                    stroke="#0f6b43"
                                    stroke-dasharray="<?= number_format($donutCirc, 2, '.', '') ?>"
                                    stroke-dashoffset="<?= number_format($wrkOffset, 2, '.', '') ?>"></circle>
                        </svg>
                        <div class="v2-donut-center">
                            <span class="v2-donut-val" id="v2WorkPctVal"><?= (int) $initA['work_pct'] ?>%</span>
                            <span class="v2-donut-sub">of expected</span>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <div class="v2-stat-row">
                            <span class="text-muted"><span class="v2-stat-dot" style="background:#0f6b43;"></span>Hours worked</span>
                            <strong class="text-dark" id="v2WorkWorkedVal"><?= $mWorkedH ?>h<?= $mWorkedM > 0 ? ' ' . $mWorkedM . 'm' : '' ?></strong>
                        </div>
                        <div class="v2-stat-row">
                            <span class="text-muted"><span class="v2-stat-dot" style="background:#7bb7b3;"></span>Expected hours</span>
                            <strong class="text-dark" id="v2WorkExpectedVal"><?= (int) $initA['expected_hours'] ?>h</strong>
                        </div>
                        <div class="mt-2 px-2 py-1 rounded bg-light border d-flex justify-content-between align-items-center" style="font-size:11px;">
                            <span class="text-muted" id="v2WorkDeltaLabel"><?= $initA['worked_mins'] >= $initA['expected_mins'] ? 'Surplus' : 'Remaining' ?></span>
                            <?php
                            $diffM = abs($initA['expected_mins'] - $initA['worked_mins']);
                            $diffH = (int) floor($diffM / 60);
                            $diffR = $diffM % 60;
                            ?>
                            <strong class="<?= $initA['worked_mins'] >= $initA['expected_mins'] ? 'text-success' : 'text-dark' ?>" id="v2WorkDeltaVal">
                                <?= ($initA['worked_mins'] >= $initA['expected_mins'] ? '+' : '') . $diffH . 'h ' . $diffR . 'm' ?>
                            </strong>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top text-muted" style="font-size:11px;">
                    <span>Avg / Day: <strong class="text-dark" id="v2WorkAvgVal"><?= $mAvgH ?>h <?= $mAvgM ?>m</strong></span>
                    <span id="v2WorkLiveBadge">
                        <?php if ($initA['today_live_in_ts'] > 0): ?>
                            <span class="text-success fw-semibold"><i class="fa-solid fa-circle me-1" style="font-size:6px;vertical-align:middle;"></i>Live Updating</span>
                        <?php else: ?>
                            <span>Target: 9h 00m/day</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Analytics Card 3: Today Live Duty & Quick Punch Card (Tipsoi "Today" Card) -->
        <div class="col-12 col-lg-4">
            <div class="v2-analytics-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <span class="fw-bold text-dark" style="font-size:14px;">Today</span>
                        <span class="text-muted small ms-1">&bull; <?= hrmV2E($tS['date_label']) ?></span>
                    </div>
                    <span class="badge rounded-pill <?= $tStatusCls ?>" style="font-size:11px;">
                        <?= $tS['status'] === 'On time' ? '<i class="fa-solid fa-check me-1"></i>' : '' ?><?= hrmV2E($tS['status']) ?>
                    </span>
                </div>

                <div class="d-flex align-items-center justify-content-between gap-2 py-1">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="v2-pulse-dot" style="<?= !$tS['has_in'] ? 'background:#94a3b8;box-shadow:none;' : '' ?>"></span>
                        <div class="min-w-0">
                            <div class="fw-bold text-dark small text-truncate" title="<?= hrmV2E($tS['workplace']) ?>"><?= hrmV2E($tS['workplace']) ?></div>
                            <div class="text-muted" style="font-size:11.5px;">
                                <?php if ($tS['has_in']): ?>
                                    In: <strong class="text-success"><?= hrmV2E($tS['in_time']) ?></strong>
                                    <?php if ($tS['has_out']): ?>
                                        &bull; Out: <strong class="text-danger"><?= hrmV2E($tS['out_time']) ?></strong>
                                    <?php else: ?>
                                        &bull; <span class="text-success fw-semibold">On Duty</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    No punch recorded yet today
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <?php if ($tS['is_live']): ?>
                            <div class="fw-bold text-success small v2-live-work-timer" id="v2TodayLiveTimer" data-in-ts="<?= (int) $tS['in_ts'] ?>"><?= $tWorkedH ?>h <?= $tWorkedM ?>m</div>
                            <div class="text-muted" style="font-size:10px;">of 9h 00m</div>
                        <?php elseif ($tS['worked_mins'] > 0): ?>
                            <div class="fw-bold text-dark small"><?= $tWorkedH ?>h <?= $tWorkedM ?>m</div>
                            <div class="text-muted" style="font-size:10px;">of 9h 00m</div>
                        <?php else: ?>
                            <div class="fw-bold text-muted small">0h 0m</div>
                            <div class="text-muted" style="font-size:10px;"><?= $tS['expected_mins'] > 0 ? 'of 9h 00m' : 'Off Day' ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($tS['expected_mins'] > 0): ?>
                    <div class="my-2">
                        <div class="progress" style="height:6px;background:#e2e8f0;border-radius:99px;">
                            <div class="progress-bar" id="v2TodayProgressBar" style="width:<?= $tPct ?>%;background:#0f6b43;border-radius:99px;"></div>
                        </div>
                    </div>
                <?php endif; ?>

                <button type="button" class="v2-today-punch-row mt-1" onclick="openMobilePunchModal('<?= $nextPunchType ?>')">
                    <span class="d-inline-flex align-items-center gap-2">
                        <span class="rounded d-inline-flex align-items-center justify-content-center" style="width:28px;height:28px;background:#ecfdf5;color:#0f6b43;">
                            <i class="fa-solid <?= $hasPunchedInToday ? 'fa-right-from-bracket' : 'fa-location-dot' ?>"></i>
                        </span>
                        <span><?= $hasPunchedInToday ? 'Punch Out (Mobile GPS)' : 'Punch In (Mobile GPS)' ?></span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- TOP 3-CARD SUMMARY ROW (Existing TPHL-ERP-V2 Layout Preserved 100%) -->
    <div class="row  mb-3">
        <!-- Card 1: Employee Identity, Shift & 1st Approver -->
        <div class="col-lg-4">
            <div class="v2-ss-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:40px;height:40px;background:#0f6b43;font-size:15px;">
                            <?= hrmV2E(strtoupper(substr($empName, 0, 1))) ?>
                        </div>
                        <div>
                            <div class="fw-bold text-dark small"><?= hrmV2E($empName) ?></div>
                            <div class="text-muted" style="font-size:11px;">ID: <?= hrmV2E($empCode) ?> &bull; <?= hrmV2E($deptName) ?> (<?= hrmV2E($desigName) ?>)</div>
                        </div>
                    </div>
                    <span class="badge rounded-pill" style="background:#0f6b43;color:#fff;font-size:10.5px;"><?= hrmV2E($weeklyOff) ?> OFF</span>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="p-2 rounded bg-light border">
                            <div class="text-muted" style="font-size:10px;font-weight:700;">SHIFT &amp; POLICY</div>
                            <div class="fw-bold text-dark small"><?= hrmV2E($shiftName) ?> (<?= hrmV2E($shiftStart) ?>)</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded bg-light border">
                            <div class="text-muted" style="font-size:10px;font-weight:700;">1ST APPROVER (BOSS)</div>
                            <div class="fw-bold text-dark small text-truncate" title="<?= hrmV2E($bossName) ?>"><?= hrmV2E($bossName) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Quick Self-Service Actions -->
        <div class="col-lg-4">
            <div class="v2-ss-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small text-dark">Quick Self-Service Actions</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10.5px;">&bull; Device + Mobile Synced</span>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-6">
                        <button type="button" class="v2-ss-pill-btn primary-action" onclick="openMobilePunchModal('<?= $nextPunchType ?>')">
                            <i class="fa-solid fa-location-dot"></i> <?= hrmV2E($nextPunchLabel) ?>
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="v2-ss-pill-btn" data-bs-toggle="modal" data-bs-target="#ssManualModal">
                            <i class="fa-solid fa-file-pen"></i> Manual Entry
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="v2-ss-pill-btn" data-bs-toggle="modal" data-bs-target="#ssLateModal">
                            <i class="fa-regular fa-clock"></i> Apply Late
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="v2-ss-pill-btn" data-bs-toggle="modal" data-bs-target="#ssLeaveModal">
                            <i class="fa-regular fa-calendar-plus"></i> Apply Leave
                        </button>
                    </div>
                </div>
            </div>
        </div>



        <!-- Card 3: Leave Balances & Simulate Device Punch -->
        <div class="col-lg-4">
            <div class="v2-ss-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small text-dark">Leave Balances (<?= date('Y') ?>)</span>
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/self-service/simulate-device" class="d-inline">
                        <button type="submit" class="btn btn-xs btn-outline-success py-1 px-2 rounded-pill fw-semibold" style="font-size:11px;">
                            <i class="fa-solid fa-fingerprint me-1"></i>Simulate Device Punch (<?= $hasPunchedInToday ? 'OUT' : 'IN' ?>)
                        </button>
                    </form>
                </div>
                <?php if (empty($myBalances)): ?>
                    <div class="text-muted small py-2">No leave balance records initialized yet.</div>
                <?php else: ?>
                    <div class="v2-leave-mini-strip mt-2">
                        <?php foreach ($myBalances as $b):
                            $remD   = (float) ($b['remaining_days'] ?? 0);
                            $usedD  = (float) ($b['used_days'] ?? 0);
                            $allocD = max(0.0, (float) ($b['allocated_days'] ?? ($b['total_days'] ?? ($remD + $usedD))));
                            $barPct = $allocD > 0 ? min(100, max(0, (int) round(($remD / $allocD) * 100))) : 0;
                        ?>
                            <div class="v2-leave-mini-card">
                                <div class="text-muted text-truncate" style="font-size:11px;" title="<?= hrmV2E($b['leave_type_name']) ?>"><?= hrmV2E($b['leave_type_name']) ?></div>
                                <div class="mt-1 d-flex align-items-baseline justify-content-between gap-1">
                                    <div>
                                        <strong class="text-dark" style="font-size:14px;"><?= number_format($remD, 1) ?></strong>
                                        <span class="text-muted" style="font-size:10px;">left</span>
                                    </div>
                                    <span class="text-muted" style="font-size:9.5px;"><?= number_format($usedD, 1) ?>/<?= number_format($allocD, 0) ?> used</span>
                                </div>
                                <div class="v2-leave-mini-bar"><span style="width:<?= $barPct ?>%;"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- OFFICE SUBSIDIZED LUNCH SERVICE BANNER -->
    <div class="card border-0 shadow-sm mb-3" style="border-left:4px solid #0f6b43 !important;">
        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;background:#ecfdf5;color:#0f6b43;">
                    <i class="fa-solid fa-utensils"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <strong class="small text-dark">Office Subsidized Lunch Service</strong>
                        <?php if ($mealInfo['is_enrolled']): ?>
                            <span class="badge bg-success-subtle text-success">Service Active (ON)</span>
                            <?= $mealInfo['today_opt_out']
                                ? '<span class="badge bg-warning text-dark">Opted Out Today</span>'
                                : '<span class="badge bg-success">Opted In (Lunch Active)</span>' ?>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary">Not Enrolled</span>
                        <?php endif; ?>
                    </div>
                    <div class="text-muted" style="font-size:11.5px;">
                        Subsidized rate TK. <?= number_format($mealInfo['rate_per_meal'], 2) ?> / meal &bull; Auto-synced from attendance &bull; Daily cutoff: 11:00 AM
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="px-3 py-1 rounded bg-light border text-center">
                    <div class="text-muted" style="font-size:10px;font-weight:700;">THIS MONTH</div>
                    <div class="fw-bold small text-success"><?= (int) $mealInfo['monthly_count'] ?> Meals (TK. <?= number_format($mealInfo['monthly_total'], 2) ?>)</div>
                </div>
                <a href="<?= $base_url ?>/hrm-v2/my-meals" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fa-solid fa-clock-rotate-left me-1"></i>My Meal History
                </a>
            </div>
        </div>
    </div>

    
    <!-- 5-TAB UNIFIED WORKSPACE -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 px-3">
            <ul class="nav nav-pills flex-nowrap overflow-auto gap-1" style="scrollbar-width:none;">
                <?php
                $ssTabs = [
                    'overview' => ['label' => 'Daily Attendance & Unified Punch Log', 'icon' => 'fa-solid fa-fingerprint'],
                    'reports'  => ['label' => 'My Report & Work Hours Timeline',      'icon' => 'fa-solid fa-chart-column'],
                    'pendings' => ['label' => 'Pendings & 2-Step Approvals (' . $pendingCount . ')', 'icon' => 'fa-regular fa-clock'],
                    'history'  => ['label' => 'Leave, Late & Manual History',         'icon' => 'fa-solid fa-clock-rotate-left'],
                    'payslips' => ['label' => 'My Payslips',                          'icon' => 'fa-solid fa-wallet'],
                ];
                foreach ($ssTabs as $k => $tInfo):
                    $act = $activeTab === $k;
                    $tUrl = $base_url . '/hrm-v2/self-service?tab=' . $k . '&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate);
                ?>
                    <li class="nav-item">
                        <a href="<?= hrmV2E($tUrl) ?>" class="nav-link py-1 px-3 small text-nowrap <?= $act ? 'active text-white' : 'text-dark bg-light' ?>" style="<?= $act ? 'background:#0f6b43;' : '' ?>">
                            <i class="<?= $tInfo['icon'] ?> me-1"></i><?= hrmV2E($tInfo['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="card-body">
            <?php if ($activeTab === 'overview'): ?>
                <!-- Date Range + Export Toolbar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <form method="GET" action="<?= $base_url ?>/hrm-v2/self-service" class="d-flex flex-wrap align-items-center gap-2">
                        <input type="hidden" name="tab" value="overview">
                        <input type="date" name="from_date" class="form-control form-control-sm" style="width:145px;" value="<?= hrmV2E($fromDate) ?>">
                        <span class="small text-muted">to</span>
                        <input type="date" name="to_date" class="form-control form-control-sm" style="width:145px;" value="<?= hrmV2E($toDate) ?>">
                        <button type="submit" class="btn btn-sm text-white px-3" style="background:#0f6b43;">Search</button>
                        <a href="<?= $base_url ?>/hrm-v2/self-service/export-csv?from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-download me-1"></i>Export CSV
                        </a>
                    </form>
                    <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Auto-search any value in row..." oninput="hrmV2FilterTable(this,'ssUnifiedTbl')">
                </div>

                <!-- Live Unified Punch Stream Table -->
                <div class="fw-bold small text-dark mb-2">Live Unified Punch Stream (Biometric Device Machine + Mobile GPS Touch History)</div>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-hover align-middle mb-0 small" id="ssUnifiedTbl">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Employee &amp; Dept</th>
                                <th>Shift Group</th>
                                <th>First In &amp; Source</th>
                                <th>Last Out</th>
                                <th>Working Hours</th>
                                <th>Status &amp; Late Duration</th>
                                <th class="text-end">Quick Action &amp; Evidence</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($myDailyAtt)): ?>
                                <tr><td colspan="8" class="text-center text-muted py-4">No attendance records in this date range. Click <strong>Mobile GPS Punch In</strong> or <strong>Simulate Device Punch</strong> above to record today!</td></tr>
                            <?php else: foreach ($myDailyAtt as $da): ?>
                                <?php
                                $st = !empty($da['is_holiday']) ? 'Holiday' : (!empty($da['is_offday']) ? 'Off Day' : (!empty($da['is_leave']) ? 'Leave' : (!empty($da['is_late']) ? 'Late' : (!empty($da['is_present']) ? 'Present' : 'Absent'))));
                                $dayLogs = $punchesByDate[$da['attendance_date']] ?? [];
                                $firstLog = !empty($dayLogs) ? end($dayLogs) : null;
                                $rawLateBy = trim((string) ($da['late_by'] ?? ''));
                                $lateHuman = '';
                                if ($rawLateBy !== '' && $rawLateBy !== '-' && strpos($rawLateBy, ':') !== false) {
                                    [$lh, $lm] = array_map('intval', explode(':', $rawLateBy, 2));
                                    if ($lh > 0 || $lm > 0) {
                                        $lateHuman = ($lh > 0 ? "{$lh}h " : '') . "{$lm}m late";
                                    }
                                }
                                $lateReq = ($myLateByDate ?? [])[$da['attendance_date']] ?? null;
                                $lateReqSt = strtolower((string) ($lateReq['approval_status'] ?? ''));
                                $lateSupSt = strtolower((string) ($lateReq['supervisor_status'] ?? ''));
                                $isLateApprovedRow = strtolower((string) ($da['late_approval_status'] ?? '')) === 'approved' || $lateReqSt === 'approved';
                                ?>
                                <tr>
                                    <td class="text-nowrap fw-semibold">
                                        <?= hrmV2Date($da['attendance_date']) ?>
                                        <div class="text-muted fw-normal" style="font-size:10.5px;"><?= date('l', strtotime($da['attendance_date'])) ?></div>
                                    </td>
                                    <td><div class="fw-semibold"><?= hrmV2E($da['employee_name']) ?></div><div class="text-muted" style="font-size:11px;"><?= hrmV2E($da['department_name']) ?></div></td>
                                    <td>
                                        <div><?= hrmV2E($da['shift_group_name'] ?: $shiftName) ?></div>
                                        <div class="text-muted" style="font-size:10.5px;">Start <?= hrmV2E(substr((string) ($da['shift_start_time'] ?: $shiftStart), 0, 5)) ?> (+10m grace)</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold <?= $st === 'Late' ? 'text-danger' : 'text-success' ?>"><?= hrmV2E($da['first_logged_time'] ?: '—') ?></div>
                                        <?php if ($firstLog): ?>
                                            <div class="text-muted" style="font-size:11px;">
                                                <span class="badge bg-light text-dark border"><?= hrmV2E($firstLog['source']) ?></span>
                                                <?= hrmV2E($firstLog['client_site_name'] ?: $firstLog['location_label']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold text-danger"><?= hrmV2E($da['last_logged_time'] ?: '—') ?></td>
                                    <td class="text-nowrap">
                                        <?php
                                        $rawTot  = trim((string) ($da['total_hour'] ?? ''));
                                        $rawInT  = trim((string) ($da['first_logged_time'] ?? ''));
                                        $rawOutT = trim((string) ($da['last_logged_time'] ?? ''));
                                        $hasIn   = ($rawInT !== '' && $rawInT !== '-' && $rawInT !== '--');
                                        $hasOut  = ($rawOutT !== '' && $rawOutT !== '-' && $rawOutT !== '--');
                                        $isTodayRow = ($da['attendance_date'] === date('Y-m-d'));
                                        if ($isTodayRow && $hasIn && !$hasOut) {
                                            $inEpoch = $firstLog ? strtotime((string) $firstLog['punch_time']) : strtotime($da['attendance_date'] . ' ' . $rawInT);
                                            $elSec   = $inEpoch ? max(0, time() - $inEpoch) : 0;
                                            $elH     = (int) floor($elSec / 3600);
                                            $elM     = (int) floor(($elSec % 3600) / 60);
                                            echo '<span class="fw-bold text-success v2-live-work-timer" data-in-ts="' . (int) $inEpoch . '">' . $elH . 'h ' . $elM . 'm</span>';
                                            echo '<div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;"><i class="fa-solid fa-circle me-1" style="font-size:6px;vertical-align:middle;"></i>On Duty (Live) &bull; 9h target</span></div>';
                                        } elseif ($rawTot !== '' && $rawTot !== '-') {
                                            echo '<span class="fw-bold text-dark">' . hrmV2E($rawTot) . '</span>';
                                            if (!in_array($st, ['Off Day', 'Holiday', 'Leave'], true)) {
                                                echo '<div class="text-muted" style="font-size:10px;">Expected: 9h 00m</div>';
                                            }
                                        } elseif ($hasIn && !$hasOut) {
                                            echo '<span class="text-muted small">Missing Out</span>';
                                        } else {
                                            echo '<span class="text-muted">—</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?= hrmV2StatusBadge($st) ?>
                                        <?php if ($lateHuman !== '' && ($st === 'Late' || $isLateApprovedRow)): ?>
                                            <div class="<?= $isLateApprovedRow ? 'text-success' : 'text-danger' ?> fw-semibold mt-1" style="font-size:11px;">
                                                <i class="fa-regular fa-clock me-1"></i><?= hrmV2E($lateHuman) ?><?= $isLateApprovedRow ? ' (Waived)' : '' ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-wrap">
                                            <?php if ($st === 'Late' && (!$lateReq || $lateReqSt === 'rejected')): ?>
                                                <button type="button"
                                                        class="btn btn-xs btn-warning text-dark fw-semibold py-0 px-2"
                                                        style="font-size:11px;"
                                                        onclick="v2OpenApplyLateForDate('<?= hrmV2E($da['attendance_date']) ?>', '<?= hrmV2E($da['first_logged_time'] ?: '') ?>', '<?= hrmV2E($lateHuman) ?>')">
                                                    <i class="fa-regular fa-clock me-1"></i>Apply Late
                                                </button>
                                            <?php elseif ($lateReq): ?>
                                                <?php if ($lateReqSt === 'approved'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;">Late Approved</span>
                                                <?php elseif ($lateReqSt === 'rejected'): ?>
                                                    <span class="badge bg-danger-subtle text-danger border" style="font-size:10px;">Late Rejected</span>
                                                <?php elseif ($lateSupSt === 'approved'): ?>
                                                    <span class="badge bg-info-subtle text-dark border" style="font-size:10px;">1st Approved → Pending HR</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-dark border" style="font-size:10px;">Pending 1st Approver</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if ($firstLog && !empty($firstLog['latitude']) && !empty($firstLog['longitude'])): ?>
                                                <a href="https://maps.google.com/?q=<?= urlencode($firstLog['latitude'] . ',' . $firstLog['longitude']) ?>" target="_blank" class="v2-icon-btn v2-icon-map" title="<?= hrmV2E($firstLog['gps_plus_code'] ?: 'Open Live Map') ?>"><i class="fa-solid fa-location-dot"></i></a>
                                            <?php endif; ?>
                                            <?php if ($firstLog && !empty($firstLog['photo_path'])): ?>
                                                <a href="<?= $base_url ?>/<?= hrmV2E($firstLog['photo_path']) ?>" target="_blank" class="v2-icon-btn v2-icon-cam" title="View Camera Photo"><i class="fa-solid fa-camera"></i></a>
                                            <?php endif; ?>
                                            <?php if ($firstLog && !empty($firstLog['voice_note_path'])): ?>
                                                <a href="<?= $base_url ?>/<?= hrmV2E($firstLog['voice_note_path']) ?>" target="_blank" class="v2-icon-btn v2-icon-mic" title="Play Voice Note"><i class="fa-solid fa-microphone"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Detailed Raw Mobile GPS / Biometric Punch Log Cards -->
                <?php if (!empty($myPunches)): ?>
                    <div class="fw-bold small text-dark mb-2">Detailed Punch Evidence Log (GPS Coordinates, Photos &amp; Voice Memos)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0 small">
                            <thead class="table-light"><tr><th>Time</th><th>Type &amp; Source</th><th>Office / Client Site &amp; GPS Plus Code</th><th>Photo</th><th>Voice Note</th><th>Remarks</th></tr></thead>
                            <tbody>
                                <?php foreach ($myPunches as $pl): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= hrmV2DateTime($pl['punch_time']) ?></td>
                                        <td><span class="badge bg-info text-dark"><?= hrmV2E($pl['punch_type']) ?></span> <span class="badge bg-light text-dark border"><?= hrmV2E($pl['source']) ?></span></td>
                                        <td>
                                            <div class="fw-semibold"><?= hrmV2E($pl['client_site_name'] ?: ($pl['branch_name'] ?: $pl['location_label'])) ?></div>
                                            <?php if (!empty($pl['gps_plus_code'])): ?>
                                                <div class="text-muted" style="font-size:11px;"><code><?= hrmV2E($pl['gps_plus_code']) ?></code></div>
                                            <?php endif; ?>
                                            <?php if (!empty($pl['latitude']) && !empty($pl['longitude'])): ?>
                                                <a href="https://maps.google.com/?q=<?= urlencode($pl['latitude'] . ',' . $pl['longitude']) ?>" target="_blank" class="small text-success text-decoration-none"><i class="fa-solid fa-map-location-dot me-1"></i>View on Google Maps</a>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($pl['photo_path'])): ?>
                                                <a href="<?= $base_url ?>/<?= hrmV2E($pl['photo_path']) ?>" target="_blank">
                                                    <img src="<?= $base_url ?>/<?= hrmV2E($pl['photo_path']) ?>" style="width:42px;height:42px;object-fit:cover;border-radius:6px;border:1px solid #198754;">
                                                </a>
                                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($pl['voice_note_path'])): ?>
                                                <audio controls src="<?= $base_url ?>/<?= hrmV2E($pl['voice_note_path']) ?>" style="height:28px;max-width:170px;"></audio>
                                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                        </td>
                                        <td><?= hrmV2E($pl['remarks'] ?: '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            <?php elseif ($activeTab === 'reports'): ?>
                <?php
                $totalWorkMins     = 0;
                $totalExpectedMins = 0;
                $timelineRows      = [];
                foreach ($myDailyAtt as $da) {
                    $rawTot  = trim((string) ($da['total_hour'] ?? ''));
                    $rawInT  = trim((string) ($da['first_logged_time'] ?? ''));
                    $rawOutT = trim((string) ($da['last_logged_time'] ?? ''));
                    $hasIn   = ($rawInT !== '' && $rawInT !== '-' && $rawInT !== '--');
                    $hasOut  = ($rawOutT !== '' && $rawOutT !== '-' && $rawOutT !== '--');
                    $dayLogs = $punchesByDate[$da['attendance_date']] ?? [];
                    $firstLg = !empty($dayLogs) ? end($dayLogs) : null;
                    $stLbl   = !empty($da['is_holiday']) ? 'Holiday' : (!empty($da['is_offday']) ? 'Off Day' : (!empty($da['is_leave']) ? 'Leave' : (!empty($da['is_late']) ? 'Late' : (!empty($da['is_present']) ? 'Present' : 'Absent'))));
                    $expMins = in_array($stLbl, ['Off Day', 'Holiday', 'Leave'], true) ? 0 : 540; // 9h = 540m per working day

                    $mins    = 0;
                    $isLive  = false;
                    $inEp    = 0;
                    if ($da['attendance_date'] === date('Y-m-d') && $hasIn && !$hasOut) {
                        $inEp   = $firstLg ? (int) strtotime((string) $firstLg['punch_time']) : (int) strtotime($da['attendance_date'] . ' ' . $rawInT);
                        $mins   = $inEp ? (int) floor(max(0, time() - $inEp) / 60) : 0;
                        $isLive = true;
                    } elseif (preg_match('/(\d+)\s*h\s*(\d+)\s*m/i', $rawTot, $m)) {
                        $mins = ((int) $m[1] * 60) + (int) $m[2];
                    } elseif ($hasIn && $hasOut) {
                        $t1 = strtotime($da['attendance_date'] . ' ' . $rawInT);
                        $t2 = strtotime($da['attendance_date'] . ' ' . $rawOutT);
                        if ($t1 && $t2 && $t2 >= $t1) {
                            $mins = (int) floor(($t2 - $t1) / 60);
                        }
                    }

                    $totalWorkMins     += $mins;
                    $totalExpectedMins += $expMins;

                    $varText = '—';
                    $varCls  = 'text-muted';
                    if ($isLive) {
                        $remM    = max(0, $expMins - $mins);
                        $varText = $mins >= $expMins ? ('+' . floor(($mins - $expMins) / 60) . 'h ' . (($mins - $expMins) % 60) . 'm') : (floor($remM / 60) . 'h ' . ($remM % 60) . 'm left');
                        $varCls  = $mins >= $expMins ? 'text-success fw-semibold' : 'text-info fw-semibold';
                    } elseif ($expMins > 0 && $mins > 0) {
                        $diff = $mins - $expMins;
                        $absD = abs($diff);
                        $sign = $diff >= 0 ? '+' : '-';
                        $varText = $sign . ($absD >= 60 ? (floor($absD / 60) . 'h ' . ($absD % 60) . 'm') : ($absD . 'm'));
                        $varCls  = $diff >= 0 ? 'text-success fw-semibold' : 'text-danger fw-semibold';
                    } elseif ($expMins > 0 && $stLbl === 'Absent') {
                        $varText = '-9h 00m';
                        $varCls  = 'text-danger fw-semibold';
                    }

                    $timelineRows[] = [
                        'date'     => $da['attendance_date'],
                        'day_name' => date('D', strtotime($da['attendance_date'])),
                        'in'       => $hasIn ? $rawInT : '—',
                        'out'      => $hasOut ? $rawOutT : ($isLive ? 'On Duty' : '—'),
                        'exp_mins' => $expMins,
                        'exp_lbl'  => $expMins > 0 ? '9h 00m' : ('0h (' . $stLbl . ')'),
                        'mins'     => $mins,
                        'label'    => $mins > 0 ? (floor($mins / 60) . 'h ' . ($mins % 60) . 'm') : '—',
                        'var_text' => $varText,
                        'var_cls'  => $varCls,
                        'pct'      => $expMins > 0 ? min(100, (int) round(($mins / $expMins) * 100)) : ($mins > 0 ? 100 : 0),
                        'is_live'  => $isLive,
                        'in_ep'    => $inEp,
                        'status'   => $stLbl,
                    ];
                }
                $totWorkH = (int) floor($totalWorkMins / 60);
                $totWorkM = $totalWorkMins % 60;
                $totExpH  = (int) floor($totalExpectedMins / 60);
                $totAchPct = $totalExpectedMins > 0 ? (int) round(($totalWorkMins / $totalExpectedMins) * 100) : 0;
                ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <form method="GET" action="<?= $base_url ?>/hrm-v2/self-service" class="d-flex flex-wrap align-items-center gap-2">
                        <input type="hidden" name="tab" value="reports">
                        <input type="date" name="from_date" class="form-control form-control-sm" style="width:145px;" value="<?= hrmV2E($fromDate) ?>">
                        <span class="small text-muted">to</span>
                        <input type="date" name="to_date" class="form-control form-control-sm" style="width:145px;" value="<?= hrmV2E($toDate) ?>">
                        <button type="submit" class="btn btn-sm text-white px-3" style="background:#0f6b43;">Filter Report</button>
                    </form>
                    <input type="text" class="form-control form-control-sm" style="max-width:240px;" placeholder="Search date or status..." oninput="hrmV2FilterTable(this,'ssWorkTimelineTbl')">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6 col-md"><div class="p-2 p-md-3 rounded border bg-light text-center"><div class="small text-muted">Present</div><h5 class="fw-bold text-success mb-0"><?= (int) $reportStats['present'] ?></h5></div></div>
                    <div class="col-6 col-md"><div class="p-2 p-md-3 rounded border bg-light text-center"><div class="small text-muted">Late</div><h5 class="fw-bold text-warning mb-0"><?= (int) $reportStats['late'] ?></h5></div></div>
                    <div class="col-6 col-md"><div class="p-2 p-md-3 rounded border bg-light text-center"><div class="small text-muted">Absent</div><h5 class="fw-bold text-danger mb-0"><?= (int) $reportStats['absent'] ?></h5></div></div>
                    <div class="col-6 col-md"><div class="p-2 p-md-3 rounded border bg-light text-center"><div class="small text-muted">Leave / Off</div><h5 class="fw-bold text-secondary mb-0"><?= (int) $reportStats['leave'] ?> / <?= (int) $reportStats['off'] ?></h5></div></div>
                    <div class="col-6 col-md"><div class="p-2 p-md-3 rounded border bg-light text-center"><div class="small text-muted">Expected (9h/d)</div><h5 class="fw-bold text-dark mb-0"><?= $totExpH ?>h 00m</h5></div></div>
                    <div class="col-6 col-md"><div class="p-2 p-md-3 rounded border bg-success-subtle text-center"><div class="small text-success fw-semibold">Worked (<?= $totAchPct ?>%)</div><h5 class="fw-bold text-success mb-0"><?= $totWorkH ?>h <?= $totWorkM ?>m</h5></div></div>
                </div>
                <div class="fw-bold small text-dark mb-2">Date-Wise Work Hours vs Expected 9h Target (<?= hrmV2Date($fromDate) ?> → <?= hrmV2Date($toDate) ?>)</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small" id="ssWorkTimelineTbl">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>First In</th>
                                <th>Last Out</th>
                                <th>Expected / Day</th>
                                <th>Worked Hours</th>
                                <th>Variance (+/-)</th>
                                <th style="min-width:160px;">9h Daily Progress</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($timelineRows)): ?>
                                <tr><td colspan="8" class="text-center text-muted py-4">No attendance records in this date range.</td></tr>
                            <?php else: foreach ($timelineRows as $tr): ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap">
                                        <?= hrmV2Date($tr['date']) ?>
                                        <span class="text-muted fw-normal ms-1" style="font-size:10.5px;"><?= hrmV2E($tr['day_name']) ?></span>
                                    </td>
                                    <td class="text-success fw-semibold"><?= hrmV2E($tr['in']) ?></td>
                                    <td class="<?= $tr['is_live'] ? 'text-success' : 'text-danger' ?> fw-semibold"><?= hrmV2E($tr['out']) ?></td>
                                    <td class="text-muted fw-semibold text-nowrap"><?= hrmV2E($tr['exp_lbl']) ?></td>
                                    <td class="fw-bold text-nowrap">
                                        <?php if ($tr['is_live']): ?>
                                            <span class="text-success v2-live-work-timer" data-in-ts="<?= (int) $tr['in_ep'] ?>"><?= hrmV2E($tr['label']) ?></span>
                                            <span class="badge bg-success-subtle text-success ms-1" style="font-size:10px;">Live</span>
                                        <?php else: ?>
                                            <?= hrmV2E($tr['label']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap <?= $tr['var_cls'] ?>"><?= hrmV2E($tr['var_text']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height:8px;background:#e2e8f0;">
                                                <div class="progress-bar <?= $tr['pct'] >= 95 ? 'bg-success' : ($tr['pct'] >= 50 ? 'bg-info' : 'bg-warning') ?>"
                                                     <?= $tr['is_live'] ? 'data-live-bar-in-ts="' . (int) $tr['in_ep'] . '"' : '' ?>
                                                     style="width:<?= (int) $tr['pct'] ?>%;<?= $tr['pct'] >= 95 ? 'background:#0f6b43 !important;' : '' ?>"></div>
                                            </div>
                                            <span class="text-muted" style="font-size:10.5px;min-width:32px;"><?= (int) $tr['pct'] ?>%</span>
                                        </div>
                                    </td>
                                    <td><?= hrmV2StatusBadge($tr['status']) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($activeTab === 'pendings'): ?>
                <?php
                $step1Total = count($bossLeaves) + count($bossLates) + count($bossManuals);
                $hrLeaves   = $hrLeaves ?? [];
                $hrLates    = $hrLates ?? [];
                $hrManuals  = $hrManuals ?? [];
                $step2Total = count($hrLeaves) + count($hrLates) + count($hrManuals);
                $redirPend  = 'hrm-v2/self-service?tab=pendings&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate);
                ?>
                <!-- STEP 1: Line Manager / Dept Head Approvals -->
                <div class="mb-4">
                    <h6 class="fw-bold small mb-2 text-dark">
                        <span class="badge bg-primary me-1">Step 1</span>Line Manager / Department Head Approval Queue (<?= $step1Total ?>)
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle small mb-0">
                            <thead class="table-light"><tr><th>Type</th><th>Applicant</th><th>Date / Period</th><th>Reason</th><th class="text-end">Step-1 Action (Approve → Send to HR)</th></tr></thead>
                            <tbody>
                                <?php if ($step1Total === 0): ?><tr><td colspan="5" class="text-center text-muted py-3">No Step-1 team approvals waiting on you right now.</td></tr><?php endif; ?>
                                <?php foreach ($bossLeaves as $bl): ?>
                                    <tr>
                                        <td><span class="badge bg-primary-subtle text-primary">Leave</span></td>
                                        <td class="fw-semibold"><?= hrmV2E($bl['full_name']) ?></td>
                                        <td><?= hrmV2Date($bl['start_date']) ?> → <?= hrmV2Date($bl['end_date']) ?> (<?= hrmV2E($bl['leave_type_name']) ?>)</td>
                                        <td>
                                            <?= hrmV2E($bl['reason']) ?>
                                            <?php if (!empty($bl['attachment_path'])): ?>
                                                <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($bl['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/leave-action" class="d-inline-flex gap-1 align-items-center">
                                                <input type="hidden" name="id" value="<?= (int) $bl['id'] ?>">
                                                <input type="hidden" name="stage" value="supervisor">
                                                <input type="hidden" name="redirect_to" value="<?= hrmV2E($redirPend) ?>">
                                                <input type="text" name="remarks" class="form-control form-control-sm py-0" style="width:120px;font-size:11px;" placeholder="Remarks...">
                                                <button name="decision" value="Approved" class="btn btn-xs btn-success py-0 px-2">Approve</button>
                                                <button name="decision" value="Rejected" class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php foreach ($bossLates as $bla): ?>
                                    <tr>
                                        <td><span class="badge bg-warning text-dark">Late Excuse</span></td>
                                        <td class="fw-semibold"><?= hrmV2E($bla['full_name']) ?></td>
                                        <td><?= hrmV2Date($bla['attendance_date']) ?> <span class="text-muted">(<?= hrmV2E($bla['reason_type']) ?>)</span></td>
                                        <td>
                                            <?= hrmV2E($bla['reason_description']) ?>
                                            <?php if (!empty($bla['attachment_path'])): ?>
                                                <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($bla['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/late-action" class="d-inline-flex gap-1 align-items-center">
                                                <input type="hidden" name="id" value="<?= (int) $bla['id'] ?>">
                                                <input type="hidden" name="stage" value="supervisor">
                                                <input type="hidden" name="redirect_to" value="<?= hrmV2E($redirPend) ?>">
                                                <input type="text" name="remarks" class="form-control form-control-sm py-0" style="width:120px;font-size:11px;" placeholder="Remarks...">
                                                <button name="decision" value="Approved" class="btn btn-xs btn-success py-0 px-2">Approve</button>
                                                <button name="decision" value="Rejected" class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php foreach ($bossManuals as $bm): ?>
                                    <tr>
                                        <td><span class="badge bg-info text-dark">Manual Punch</span></td>
                                        <td class="fw-semibold"><?= hrmV2E($bm['full_name']) ?></td>
                                        <td><?= hrmV2Date($bm['attendance_date']) ?> (<?= hrmV2E($bm['requested_in_time']) ?> - <?= hrmV2E($bm['requested_out_time']) ?>)</td>
                                        <td>
                                            <?= hrmV2E($bm['reason']) ?>
                                            <?php if (!empty($bm['attachment_path'])): ?>
                                                <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($bm['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/manual-action" class="d-inline-flex gap-1 align-items-center">
                                                <input type="hidden" name="id" value="<?= (int) $bm['id'] ?>">
                                                <input type="hidden" name="stage" value="supervisor">
                                                <input type="hidden" name="redirect_to" value="<?= hrmV2E($redirPend) ?>">
                                                <input type="text" name="remarks" class="form-control form-control-sm py-0" style="width:120px;font-size:11px;" placeholder="Remarks...">
                                                <button name="decision" value="Approved" class="btn btn-xs btn-success py-0 px-2">Approve</button>
                                                <button name="decision" value="Rejected" class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- STEP 2: HR Final Approval Queue (Visible to HR / Admin) -->
                <?php if (!empty($canHrApprove)): ?>
                    <div class="mb-3 pt-3 border-top">
                        <h6 class="fw-bold small mb-2 text-success">
                            <span class="badge bg-success me-1">Step 2</span>HR Final Approval Queue — Step-1 Cleared Requests (<?= $step2Total ?>)
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle small mb-0">
                                <thead class="table-light"><tr><th>Type</th><th>Applicant</th><th>Date / Period</th><th>Step-1 Approval Trail</th><th class="text-end">Step-2 HR Final Action</th></tr></thead>
                                <tbody>
                                    <?php if ($step2Total === 0): ?><tr><td colspan="5" class="text-center text-muted py-3">No Step-2 HR final approvals pending right now.</td></tr><?php endif; ?>
                                    <?php foreach ($hrLeaves as $hl): ?>
                                        <tr>
                                            <td><span class="badge bg-primary-subtle text-primary">Leave</span></td>
                                            <td class="fw-semibold"><?= hrmV2E($hl['full_name']) ?></td>
                                            <td>
                                                <?= hrmV2Date($hl['start_date']) ?> → <?= hrmV2Date($hl['end_date']) ?> (<?= hrmV2E($hl['leave_type_name']) ?>)
                                                <?php if (!empty($hl['attachment_path'])): ?>
                                                    <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($hl['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= hrmV2RenderApprovalTrail([['stage' => 'Step 1 Supervisor', 'status' => $hl['supervisor_status'] ?: 'N/A', 'actor' => $hl['supervisor_name_snapshot'] ?? '', 'acted_at' => $hl['supervisor_approved_at'] ?? null]], 'hrl_' . $hl['id']) ?></td>
                                            <td class="text-end text-nowrap">
                                                <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/leave-action" class="d-inline-flex gap-1 align-items-center">
                                                    <input type="hidden" name="id" value="<?= (int) $hl['id'] ?>">
                                                    <input type="hidden" name="stage" value="hr">
                                                    <input type="hidden" name="redirect_to" value="<?= hrmV2E($redirPend) ?>">
                                                    <input type="text" name="remarks" class="form-control form-control-sm py-0" style="width:120px;font-size:11px;" placeholder="HR note...">
                                                    <button name="decision" value="Approved" class="btn btn-xs btn-success py-0 px-2">HR Approve</button>
                                                    <button name="decision" value="Rejected" class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php foreach ($hrLates as $hla): ?>
                                        <tr>
                                            <td><span class="badge bg-warning text-dark">Late Excuse</span></td>
                                            <td class="fw-semibold"><?= hrmV2E($hla['full_name']) ?></td>
                                            <td>
                                                <?= hrmV2Date($hla['attendance_date']) ?> — <?= hrmV2E($hla['reason_description'] ?: $hla['reason_type']) ?>
                                                <?php if (!empty($hla['attachment_path'])): ?>
                                                    <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($hla['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= hrmV2RenderApprovalTrail([['stage' => 'Step 1 Supervisor', 'status' => $hla['supervisor_status'] ?: 'N/A', 'actor' => $hla['supervisor_name_snapshot'] ?? '', 'acted_at' => $hla['supervisor_approved_at'] ?? null]], 'hrla_' . $hla['id']) ?></td>
                                            <td class="text-end text-nowrap">
                                                <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/late-action" class="d-inline-flex gap-1 align-items-center">
                                                    <input type="hidden" name="id" value="<?= (int) $hla['id'] ?>">
                                                    <input type="hidden" name="stage" value="hr">
                                                    <input type="hidden" name="redirect_to" value="<?= hrmV2E($redirPend) ?>">
                                                    <input type="text" name="remarks" class="form-control form-control-sm py-0" style="width:120px;font-size:11px;" placeholder="HR note...">
                                                    <button name="decision" value="Approved" class="btn btn-xs btn-success py-0 px-2">HR Approve</button>
                                                    <button name="decision" value="Rejected" class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php foreach ($hrManuals as $hm): ?>
                                        <tr>
                                            <td><span class="badge bg-info text-dark">Manual Punch</span></td>
                                            <td class="fw-semibold"><?= hrmV2E($hm['full_name']) ?></td>
                                            <td>
                                                <?= hrmV2Date($hm['attendance_date']) ?> (<?= hrmV2E($hm['requested_in_time']) ?> - <?= hrmV2E($hm['requested_out_time']) ?>)
                                                <?php if (!empty($hm['attachment_path'])): ?>
                                                    <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($hm['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= hrmV2RenderApprovalTrail([['stage' => 'Step 1 Supervisor', 'status' => $hm['supervisor_status'] ?: 'N/A', 'actor' => $hm['supervisor_name_snapshot'] ?? '', 'acted_at' => $hm['supervisor_at'] ?? null]], 'hrm_' . $hm['id']) ?></td>
                                            <td class="text-end text-nowrap">
                                                <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/manual-action" class="d-inline-flex gap-1 align-items-center">
                                                    <input type="hidden" name="id" value="<?= (int) $hm['id'] ?>">
                                                    <input type="hidden" name="stage" value="hr">
                                                    <input type="hidden" name="redirect_to" value="<?= hrmV2E($redirPend) ?>">
                                                    <input type="text" name="remarks" class="form-control form-control-sm py-0" style="width:120px;font-size:11px;" placeholder="HR note...">
                                                    <button name="decision" value="Approved" class="btn btn-xs btn-success py-0 px-2">HR Approve</button>
                                                    <button name="decision" value="Rejected" class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

            <?php elseif ($activeTab === 'history'): ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-bold small text-dark">My Complete Leave, Late &amp; Manual Request History (<?= count($myLeaves) ?> Leaves, <?= count($myLates) ?> Lates, <?= count($myManuals) ?> Manual)</span>
                    <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search type, date, approver, status..." oninput="hrmV2FilterTable(this,'ssHistoryTbl')">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small" id="ssHistoryTbl">
                        <thead class="table-light"><tr><th>Category</th><th>Date / Period &amp; Days</th><th>Reason</th><th>Status</th><th>Approval Audit Trail (Who Approved)</th></tr></thead>
                        <tbody>
                            <?php foreach ($myLeaves as $l):
                                $lHref = !empty($l['attachment_path'])
                                    ? (preg_match('#^https?://#i', (string) $l['attachment_path']) ? $l['attachment_path'] : ($base_url . '/' . ltrim((string) $l['attachment_path'], '/')))
                                    : '';
                                $lDays = rtrim(rtrim(number_format((float) ($l['requested_days'] ?? 1), 2), '0'), '.');
                            ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary">Leave</span>
                                        <strong><?= hrmV2E($l['leave_type_name']) ?></strong>
                                        <?php if (($l['day_type'] ?? 'full') === 'half'): ?>
                                            <span class="badge bg-light text-dark border ms-1" style="font-size:10px;">Half Day</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?= hrmV2Date($l['start_date']) ?><?= ($l['end_date'] && $l['end_date'] !== $l['start_date']) ? (' → ' . hrmV2Date($l['end_date'])) : '' ?>
                                        <div class="text-muted" style="font-size:10.5px;"><?= hrmV2E($lDays) ?> day(s)</div>
                                    </td>
                                    <td>
                                        <?= hrmV2E($l['reason'] ?: '—') ?>
                                        <?php if ($lHref !== ''): ?>
                                            <div><a href="<?= hrmV2E($lHref) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= hrmV2StatusBadge($l['approval_status'] ?: 'Pending') ?></td>
                                    <td><?= hrmV2RenderApprovalTrail([
                                        ['stage' => '1st Approver', 'status' => $l['supervisor_status'], 'actor' => $l['supervisor_name_snapshot'] ?? '', 'acted_at' => $l['supervisor_approved_at'] ?? null, 'remarks' => $l['supervisor_remarks'] ?? ''],
                                        ['stage' => '2nd Approver (HR)', 'status' => $l['hr_status'], 'actor' => $l['hr_name_snapshot'] ?? '', 'acted_at' => $l['hr_approved_at'] ?? null, 'remarks' => $l['hr_remarks'] ?? ''],
                                    ], 'hl_' . $l['id']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($myLates as $la): ?>
                                <tr>
                                    <td><span class="badge bg-warning text-dark">Late Excuse</span></td>
                                    <td><?= hrmV2Date($la['attendance_date']) ?></td>
                                    <td>
                                        <?= hrmV2E($la['reason_description'] ?: $la['reason_type']) ?>
                                        <?php if (!empty($la['attachment_path'])): ?>
                                            <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($la['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= hrmV2StatusBadge($la['approval_status'] ?: 'Pending') ?></td>
                                    <td><?= hrmV2RenderApprovalTrail([
                                        ['stage' => 'Supervisor', 'status' => $la['supervisor_status'], 'actor' => $la['supervisor_name_snapshot'] ?? '', 'acted_at' => $la['supervisor_approved_at'] ?? null],
                                        ['stage' => 'HR Final', 'status' => $la['hr_status'], 'actor' => $la['hr_name_snapshot'] ?? '', 'acted_at' => $la['hr_approved_at'] ?? null],
                                    ], 'hla_' . $la['id']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($myManuals as $m): ?>
                                <tr>
                                    <td><span class="badge bg-info text-dark">Manual Punch</span></td>
                                    <td><?= hrmV2Date($m['attendance_date']) ?> (<?= hrmV2E($m['requested_in_time']) ?> - <?= hrmV2E($m['requested_out_time']) ?>)</td>
                                    <td>
                                        <?= hrmV2E($m['reason']) ?>
                                        <?php if (!empty($m['attachment_path'])): ?>
                                            <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($m['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= hrmV2StatusBadge($m['final_status']) ?></td>
                                    <td><?= hrmV2RenderApprovalTrail([
                                        ['stage' => 'Supervisor', 'status' => $m['supervisor_status'], 'actor' => $m['supervisor_name_snapshot'] ?? '', 'acted_at' => $m['supervisor_at'] ?? null],
                                        ['stage' => 'HR Final', 'status' => $m['hr_status'], 'actor' => $m['hr_name_snapshot'] ?? '', 'acted_at' => $m['hr_at'] ?? null],
                                    ], 'hm_' . $m['id']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($myLeaves) && empty($myLates) && empty($myManuals)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No leave, late, or manual requests submitted yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($activeTab === 'payslips'): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead class="table-light"><tr><th>Batch / Month</th><th class="text-end">Total Earnings</th><th class="text-end">Deductions</th><th class="text-end">Net Salary</th><th>Status</th><th class="text-end">Print</th></tr></thead>
                        <tbody>
                            <?php if (empty($myPayslips)): ?><tr><td colspan="6" class="text-center text-muted py-4">No payslips available yet.</td></tr><?php endif; ?>
                            <?php foreach ($myPayslips as $ps): ?>
                                <tr>
                                    <td class="fw-semibold"><?= hrmV2E($ps['batch_name'] ?: $ps['payslip_month']) ?></td>
                                    <td class="text-end"><?= hrmV2Money($ps['total_earning'], true) ?></td>
                                    <td class="text-end text-danger"><?= hrmV2Money($ps['total_deduction'], true) ?></td>
                                    <td class="text-end fw-bold text-success"><?= hrmV2Money($ps['net_salary'], true) ?></td>
                                    <td><?= hrmV2StatusBadge($ps['payment_status'] ?: 'Generated') ?></td>
                                    <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/payroll/payslip/<?= (int) $ps['id'] ?>" class="btn btn-xs btn-outline-success py-0 px-2"><i class="fa-solid fa-print me-1"></i>View / Print</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 1: FULL MOBILE GPS TOUCH PUNCH (Camera + Voice + Live GPS + Offices) -->
<!-- ========================================================================= -->
<div class="modal fade" id="ssMobilePunchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" action="<?= $base_url ?>/hrm-v2/self-service/gps-punch" enctype="multipart/form-data" class="modal-content" id="v2MobilePunchForm">
            <div class="modal-header py-2" style="background:#0f6b43;color:#fff;">
                <div>
                    <h6 class="modal-title mb-0"><i class="fa-solid fa-location-dot me-2"></i><span id="mpModalTitle">Mobile GPS Touch Punch</span></h6>
                    <div style="font-size:11px;opacity:0.85;">Live GPS Satellite Fix + Camera Selfie + Voice Memo + Office / Other Site Selection</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="v2StopCamera();v2StopVoice();"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" name="latitude" id="mp_lat">
                <input type="hidden" name="longitude" id="mp_lng">
                <input type="hidden" name="gps_plus_code" id="mp_plus_code">
                <input type="hidden" name="office_branch_id" id="mp_branch_id" value="">
                <input type="hidden" name="photo_data" id="mp_photo_data">
                <input type="hidden" name="voice_data" id="mp_voice_data">

                <!-- Punch Type Toggle -->
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <select name="punch_type" id="mp_punch_type" class="form-select form-select-sm fw-bold" data-no-search="1">
                            <option value="CHECK_IN">CHECK IN (Arrival)</option>
                            <option value="CHECK_OUT">CHECK OUT (Departure)</option>
                        </select>
                    </div>
                    <div class="col-6 text-end">
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="v2RequestLiveGps()">
                            <i class="fa-solid fa-crosshairs me-1"></i>Refresh Live GPS
                        </button>
                    </div>
                </div>

                <!-- Live GPS Status Card -->
                <div class="p-2 px-3 rounded border mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:#f0fdf4;border-color:#b7e4c7 !important;">
                    <div class="small">
                        <div class="fw-bold text-success"><i class="fa-solid fa-satellite-dish me-1"></i>Live GPS Satellite Location</div>
                        <div id="mpGpsDisplay" class="text-dark fw-semibold" style="font-size:12px;">Detecting live GPS coordinates...</div>
                    </div>
                    <a href="#" id="mpMapLink" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2 d-none">
                        <i class="fa-solid fa-map-location-dot me-1"></i>Open Map
                    </a>
                </div>

                <!-- Live Camera Stream Box (Hidden until Open Camera clicked) -->
                <div id="mpCameraLiveWrap" class="mb-3 p-2 border rounded bg-dark text-center d-none">
                    <video id="mpVideo" autoplay playsinline style="width:100%;max-height:260px;border-radius:8px;background:#000;"></video>
                    <canvas id="mpCanvas" class="d-none"></canvas>
                    <div class="mt-2 d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-sm btn-success px-4 fw-bold" onclick="v2CaptureSnapshot()"><i class="fa-solid fa-camera me-1"></i>Capture Photo</button>
                        <button type="button" class="btn btn-sm btn-outline-light" onclick="v2StopCamera()">Cancel Camera</button>
                    </div>
                </div>

                <!-- Camera & Voice Action Cards Side-by-Side -->
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <input type="file" name="photo_file" id="mpPhotoFileInput" accept="image/*" capture="user" class="d-none" onchange="v2HandlePhotoFile(this)">
                        <div id="mpPhotoEmpty" class="v2-media-drop" onclick="v2StartCamera()">
                            <i class="fa-solid fa-camera text-success fs-5 mb-1"></i>
                            <div class="fw-bold small text-dark">Open Live Camera</div>
                            <div class="text-muted" style="font-size:11px;">Snap selfie / site verification photo</div>
                        </div>
                        <div id="mpPhotoPreviewBox" class="p-2 rounded border d-none align-items-center justify-content-between" style="background:#ecfdf5;border-color:#198754 !important;">
                            <div class="d-flex align-items-center gap-2">
                                <img id="mpPhotoImg" src="" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #0f6b43;">
                                <div class="small"><div class="fw-bold text-success">Photo Attached</div><div class="text-muted" style="font-size:10.5px;">Ready for upload</div></div>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="v2RemovePhoto()">Retake</button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div id="mpVoiceEmpty" class="v2-media-drop" onclick="v2StartVoice()">
                            <i class="fa-solid fa-microphone text-success fs-5 mb-1"></i>
                            <div class="fw-bold small text-dark">Record Voice Note</div>
                            <div class="text-muted" style="font-size:11px;">Optional audio memo for site visit</div>
                        </div>
                        <div id="mpVoiceRecording" class="p-2 rounded border d-none text-center" style="background:#fef2f2;border-color:#dc3545 !important;">
                            <div class="fw-bold small text-danger mb-1"><i class="fa-solid fa-circle fa-fade me-1"></i>Recording: <span id="mpVoiceTimer">00:00</span></div>
                            <button type="button" class="btn btn-xs btn-danger py-0 px-3" onclick="v2StopVoice()">Stop &amp; Save</button>
                        </div>
                        <div id="mpVoicePreview" class="p-2 rounded border d-none" style="background:#f8fafc;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-bold text-success"><i class="fa-solid fa-check-circle me-1"></i>Voice Recorded</span>
                                <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="v2RemoveVoice()">Delete</button>
                            </div>
                            <audio id="mpVoiceAudio" controls style="width:100%;height:28px;"></audio>
                        </div>
                    </div>
                </div>

                <!-- Quick Office / Branch / Other Office Picker Chips -->
                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-bold mb-0">Quick Office / Site Location Select:</label>
                        <span class="text-muted" style="font-size:10.5px;">Choose company office or "Other Office / Field Visit"</span>
                    </div>
                    <div class="d-flex flex-wrap gap-1" id="mpOfficeChips">
                        <?php foreach ($branches as $br): ?>
                            <button type="button" class="v2-site-chip"
                                    onclick="v2SelectSiteChip(this, <?= (int) $br['id'] ?>, <?= hrmV2E(json_encode($br['name'])) ?>)">
                                <i class="fa-solid fa-building text-success"></i><?= hrmV2E($br['name']) ?>
                            </button>
                        <?php endforeach; ?>
                        <button type="button" class="v2-site-chip" onclick="v2SelectSiteChip(this, 0, 'Other Office / Client Site Visit')">
                            <i class="fa-solid fa-briefcase text-primary"></i>Other Office / Field Visit
                        </button>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold mb-1">Office / Client / Site Name *</label>
                    <input type="text" name="client_site_name" id="mp_site_name" class="form-control form-control-sm" required placeholder="e.g. Corporate Gulshan Office or Client Site Name">
                </div>

                <div class="mb-0">
                    <label class="form-label small fw-bold mb-1">Remarks (Optional)</label>
                    <textarea name="remarks" rows="2" class="form-control form-control-sm" placeholder="Add meeting notes, site visit purpose, or arrival details..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="v2StopCamera();v2StopVoice();">Cancel</button>
                <button type="submit" class="btn btn-sm text-white px-4 fw-bold" style="background:#0f6b43;">
                    <i class="fa-solid fa-paper-plane me-1"></i>Submit Mobile GPS Punch
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: Manual Entry -->
<div class="modal fade" id="ssManualModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= $base_url ?>/hrm-v2/self-service/manual-apply" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header py-2" style="background:#0f6b43;color:#fff;">
                <h6 class="modal-title mb-0"><i class="fa-solid fa-file-pen me-2"></i>Manual Attendance Entry</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Entry Type</label><select name="request_type" class="form-select form-select-sm" data-no-search="1"><option>Manual</option><option>Missed Punch</option><option>Field Visit</option></select></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Attendance Date *</label><input type="date" name="attendance_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Entry Time</label><input type="time" name="requested_in_time" class="form-control form-control-sm" value="09:30"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Exit Time</label><input type="time" name="requested_out_time" class="form-control form-control-sm" value="18:30"></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Reason *</label><textarea name="reason" rows="2" class="form-control form-control-sm" required placeholder="Forgot biometric punch / Client visit..."></textarea></div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Supporting Attachment (Optional — Image / PDF, Max 5MB)</label>
                    <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm text-white" style="background:#0f6b43;">Submit Manual Entry</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: Apply Late Excuse -->
<div class="modal fade" id="ssLateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= $base_url ?>/hrm-v2/self-service/late-apply" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header py-2" style="background:#0f6b43;color:#fff;">
                <h6 class="modal-title mb-0"><i class="fa-regular fa-clock me-2"></i>Apply for Late Excuse</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="late_modal_info" class="alert alert-warning py-1 px-2 small mb-2 d-none"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Attendance Date *</label><input type="date" name="attendance_date" id="late_modal_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Reason Category</label><select name="reason_type" class="form-select form-select-sm" data-no-search="1"><option>Traffic / Commute</option><option>Official Client Visit</option><option>Medical / Emergency</option><option>Other</option></select></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Explanation *</label><textarea name="reason_description" rows="2" class="form-control form-control-sm" required placeholder="Explain reason for late arrival (routes to Step 1: Line Manager -> Step 2: HR)..."></textarea></div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Supporting Attachment (Optional — Image / PDF, Max 5MB)</label>
                    <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm text-white" style="background:#0f6b43;">Submit Late Request</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 4: Apply Leave -->
<div class="modal fade" id="ssLeaveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= $base_url ?>/hrm-v2/self-service/leave-apply" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header py-2" style="background:#0f6b43;color:#fff;">
                <h6 class="modal-title mb-0"><i class="fa-regular fa-calendar-plus me-2"></i>Apply for Leave</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Leave Type *</label>
                    <?php
                    $myBalByType = [];
                    foreach ($myBalances as $mb) {
                        $myBalByType[(int) $mb['leave_type_id']] = (float) ($mb['remaining_days'] ?? 0);
                    }
                    ?>
                    <select name="leave_type_id" class="form-select form-select-sm" required>
                        <?php foreach ($leaveTypes as $lt): ?>
                            <?php
                            $ltId = (int) $lt['id'];
                            $balTxt = isset($myBalByType[$ltId])
                                ? ('Remaining: ' . rtrim(rtrim(number_format($myBalByType[$ltId], 1), '0'), '.') . 'd')
                                : ((int) $lt['total_days'] > 0 ? ('Policy: ' . (int) $lt['total_days'] . 'd') : 'Unpaid / As Approved');
                            ?>
                            <option value="<?= $ltId ?>"><?= hrmV2E($lt['name']) ?> (<?= hrmV2E($balTxt) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Start Date *</label><input type="date" name="start_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">End Date *</label><input type="date" name="end_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Day Type</label><select name="day_type" class="form-select form-select-sm" data-no-search="1"><option value="full">Full Day</option><option value="half">Half Day</option></select></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Half-Day Slot</label><select name="half_day_slot" class="form-select form-select-sm" data-no-search="1"><option>First Half</option><option>Second Half</option></select></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Reason *</label><textarea name="reason" rows="2" class="form-control form-control-sm" required placeholder="Mention leave reason..."></textarea></div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Medical / Supporting Document (Optional — Image / PDF, Max 5MB)</label>
                    <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm text-white" style="background:#0f6b43;">Submit Leave Request</button>
            </div>
        </form>
    </div>
</div>

<script>
let v2CameraStream = null;
let v2VoiceRecorder = null;
let v2VoiceChunks = [];
let v2VoiceTimerInt = null;
let v2VoiceSeconds = 0;

function v2ComputePlusCode(lat, lng) {
    if (!lat || !lng) return 'Location Unknown';
    const A = '23456789CFGHJMPQRVWX';
    let la = Math.min(90, Math.max(-90, Number(lat))) + 90;
    let lo = Math.min(180, Math.max(-180, Number(lng))) + 180;
    let code = '', laR = 20.0, loR = 20.0;
    for (let i = 0; i < 4; i++) {
        const d1 = Math.floor(la / laR); la -= d1 * laR; laR /= 20.0;
        const d2 = Math.floor(lo / loR); lo -= d2 * loR; loR /= 20.0;
        code += A[d1] + A[d2];
        if (i === 3) code += '+';
    }
    code += A[Math.min(19, Math.floor(la / laR))] + A[Math.min(19, Math.floor(lo / loR))];
    return code.slice(4) + ' Dhaka';
}

function openMobilePunchModal(defaultType) {
    document.getElementById('mp_punch_type').value = defaultType || 'CHECK_IN';
    document.getElementById('mpModalTitle').textContent = defaultType === 'CHECK_OUT' ? 'Mobile GPS Touch Punch Out' : 'Mobile GPS Touch Punch In';
    const modal = new bootstrap.Modal(document.getElementById('ssMobilePunchModal'));
    modal.show();
    v2RequestLiveGps();
}

function v2RequestLiveGps() {
    const disp = document.getElementById('mpGpsDisplay');
    const mapLink = document.getElementById('mpMapLink');
    if (!navigator.geolocation) {
        disp.textContent = 'Geolocation not supported by this browser.';
        return;
    }
    disp.textContent = 'Acquiring high-accuracy GPS satellite fix...';
    navigator.geolocation.getCurrentPosition(function(pos) {
        const lat = Number(pos.coords.latitude.toFixed(6));
        const lng = Number(pos.coords.longitude.toFixed(6));
        const acc = Math.round(pos.coords.accuracy || 10);
        const plus = v2ComputePlusCode(lat, lng);
        const label = plus + ' (' + lat + ', ' + lng + ' · ±' + acc + 'm)';
        document.getElementById('mp_lat').value = lat;
        document.getElementById('mp_lng').value = lng;
        document.getElementById('mp_plus_code').value = label;
        disp.textContent = label;
        mapLink.href = 'https://maps.google.com/?q=' + lat + ',' + lng;
        mapLink.classList.remove('d-none');
    }, function() {
        disp.textContent = 'GPS permission denied or unavailable. Select your Office / Site below to proceed.';
    }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
}

function v2SelectSiteChip(btn, branchId, siteName) {
    document.querySelectorAll('#mpOfficeChips .v2-site-chip').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('mp_branch_id').value = branchId > 0 ? branchId : '';
    const inp = document.getElementById('mp_site_name');
    if (branchId === 0) {
        inp.value = '';
        inp.placeholder = 'Type Other Office / Client Site Name...';
        inp.focus();
    } else {
        inp.value = siteName;
    }
}

async function v2StartCamera() {
    v2RequestLiveGps();
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        document.getElementById('mpPhotoFileInput').click();
        return;
    }
    try {
        v2CameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } } });
        document.getElementById('mpCameraLiveWrap').classList.remove('d-none');
        document.getElementById('mpVideo').srcObject = v2CameraStream;
    } catch (e) {
        document.getElementById('mpPhotoFileInput').click();
    }
}

function v2StopCamera() {
    if (v2CameraStream) {
        v2CameraStream.getTracks().forEach(t => t.stop());
        v2CameraStream = null;
    }
    document.getElementById('mpCameraLiveWrap').classList.add('d-none');
}

function v2CaptureSnapshot() {
    const video = document.getElementById('mpVideo');
    const canvas = document.getElementById('mpCanvas');
    canvas.width = video.videoWidth || 640;
    canvas.height = video.videoHeight || 480;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    const dataUrl = canvas.toDataURL('image/jpeg', 0.82);
    v2SetCapturedPhoto(dataUrl);
    v2StopCamera();
}

function v2HandlePhotoFile(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(ev) { v2SetCapturedPhoto(ev.target.result); };
    reader.readAsDataURL(input.files[0]);
}

function v2SetCapturedPhoto(dataUrl) {
    document.getElementById('mp_photo_data').value = dataUrl;
    document.getElementById('mpPhotoImg').src = dataUrl;
    document.getElementById('mpPhotoEmpty').classList.add('d-none');
    const box = document.getElementById('mpPhotoPreviewBox');
    box.classList.remove('d-none');
    box.classList.add('d-flex');
}

function v2RemovePhoto() {
    document.getElementById('mp_photo_data').value = '';
    document.getElementById('mpPhotoFileInput').value = '';
    const box = document.getElementById('mpPhotoPreviewBox');
    box.classList.add('d-none');
    box.classList.remove('d-flex');
    document.getElementById('mpPhotoEmpty').classList.remove('d-none');
}

async function v2StartVoice() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        alert('Microphone access not supported by this browser.');
        return;
    }
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        v2VoiceChunks = [];
        v2VoiceRecorder = new MediaRecorder(stream);
        v2VoiceRecorder.ondataavailable = e => { if (e.data.size > 0) v2VoiceChunks.push(e.data); };
        v2VoiceRecorder.onstop = () => {
            const blob = new Blob(v2VoiceChunks, { type: 'audio/webm' });
            document.getElementById('mpVoiceAudio').src = URL.createObjectURL(blob);
            const reader = new FileReader();
            reader.onloadend = () => { document.getElementById('mp_voice_data').value = reader.result; };
            reader.readAsDataURL(blob);
            stream.getTracks().forEach(t => t.stop());
            document.getElementById('mpVoiceRecording').classList.add('d-none');
            document.getElementById('mpVoicePreview').classList.remove('d-none');
        };
        v2VoiceRecorder.start();
        v2VoiceSeconds = 0;
        document.getElementById('mpVoiceTimer').textContent = '00:00';
        document.getElementById('mpVoiceEmpty').classList.add('d-none');
        document.getElementById('mpVoiceRecording').classList.remove('d-none');
        v2VoiceTimerInt = setInterval(() => {
            v2VoiceSeconds++;
            const m = String(Math.floor(v2VoiceSeconds / 60)).padStart(2, '0');
            const s = String(v2VoiceSeconds % 60).padStart(2, '0');
            document.getElementById('mpVoiceTimer').textContent = m + ':' + s;
        }, 1000);
    } catch (e) {
        alert('Microphone permission denied or unavailable.');
    }
}

function v2StopVoice() {
    if (v2VoiceTimerInt) { clearInterval(v2VoiceTimerInt); v2VoiceTimerInt = null; }
    if (v2VoiceRecorder && v2VoiceRecorder.state !== 'inactive') {
        v2VoiceRecorder.stop();
    }
}

function v2RemoveVoice() {
    document.getElementById('mp_voice_data').value = '';
    document.getElementById('mpVoiceAudio').src = '';
    document.getElementById('mpVoicePreview').classList.add('d-none');
    document.getElementById('mpVoiceEmpty').classList.remove('d-none');
}

function v2OpenApplyLateForDate(dateStr, inTime, lateHuman) {
    const dtEl = document.getElementById('late_modal_date');
    const infoEl = document.getElementById('late_modal_info');
    if (dtEl && dateStr) dtEl.value = dateStr;
    if (infoEl) {
        if (inTime || lateHuman) {
            infoEl.innerHTML = '<i class="fa-regular fa-clock me-1"></i>Date: <strong>' + dateStr + '</strong>' + (inTime ? ' &bull; Check-In: <strong>' + inTime + '</strong>' : '') + (lateHuman ? ' &bull; <span class="text-danger fw-bold">' + lateHuman + '</span>' : '');
            infoEl.classList.remove('d-none');
        } else {
            infoEl.classList.add('d-none');
        }
    }
    const el = document.getElementById('ssLateModal');
    if (el && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(el).show();
    }
}

// Real-Time Attendance & 9h/day Work Hours Analytics Switcher + Live Ticker
const v2AnalyticsData = {
    month: Object.assign(<?= json_encode($mA, JSON_UNESCAPED_UNICODE) ?>, { label: <?= json_encode($monthLblText, JSON_UNESCAPED_UNICODE) ?> }),
    range: Object.assign(<?= json_encode($rA, JSON_UNESCAPED_UNICODE) ?>, { label: <?= json_encode($rangeLblText, JSON_UNESCAPED_UNICODE) ?> })
};
let v2ActivePeriodKey = <?= json_encode($initPeriodKey) ?>;
const V2_DONUT_CIRC = <?= number_format($donutCirc, 4, '.', '') ?>;

function v2FmtHm(totalMins) {
    const m = Math.max(0, Math.floor(totalMins));
    const h = Math.floor(m / 60);
    const r = m % 60;
    return h + 'h ' + r + 'm';
}

function v2RenderAnalyticsCards() {
    const d = v2AnalyticsData[v2ActivePeriodKey] || v2AnalyticsData.month;
    const nowSec = Math.floor(Date.now() / 1000);
    let workedMins = d.worked_mins || 0;
    if (d.today_live_in_ts && d.today_live_in_ts > 0 && nowSec >= d.today_live_in_ts) {
        const liveMins = Math.floor((nowSec - d.today_live_in_ts) / 60);
        workedMins = (d.base_worked_mins || 0) + liveMins;
    }
    const expMins = d.expected_mins || 0;
    const workPct = expMins > 0 ? Math.round((workedMins / expMins) * 100) : 0;
    const workRingPct = Math.min(100, workPct);
    const attPct = Math.min(100, d.attendance_pct || 0);

    const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    setTxt('v2AnalyticsPeriodSubtitle', '(' + d.label + ' • 9h / working day)');
    setTxt('v2AttCardPeriod', d.label);
    setTxt('v2AttPresentVal', d.present_days);
    setTxt('v2AttWorkingSub', 'of ' + d.working_days + ' days');
    setTxt('v2AttOnTime', d.on_time);
    setTxt('v2AttLate', d.late);
    setTxt('v2AttAbsent', d.absent);
    setTxt('v2AttLeave', d.leave);
    setTxt('v2AttOff', (d.off || 0) + 'd');
    setTxt('v2AttRate', attPct + '%');

    const attArc = document.getElementById('v2AttDonutArc');
    if (attArc) attArc.setAttribute('stroke-dashoffset', (V2_DONUT_CIRC * (1 - attPct / 100)).toFixed(2));

    setTxt('v2WorkPctVal', workPct + '%');
    setTxt('v2WorkWorkedVal', v2FmtHm(workedMins));
    setTxt('v2WorkExpectedVal', (d.expected_hours || 0) + 'h');
    const diffM = Math.abs(expMins - workedMins);
    const isSurplus = workedMins >= expMins;
    setTxt('v2WorkDeltaLabel', isSurplus ? 'Surplus' : 'Remaining');
    const deltaEl = document.getElementById('v2WorkDeltaVal');
    if (deltaEl) {
        deltaEl.textContent = (isSurplus ? '+' : '') + v2FmtHm(diffM);
        deltaEl.className = isSurplus ? 'text-success' : 'text-dark';
    }
    setTxt('v2WorkAvgVal', v2FmtHm(d.avg_mins_per_day || 0));

    const liveBadge = document.getElementById('v2WorkLiveBadge');
    if (liveBadge) {
        liveBadge.innerHTML = (d.today_live_in_ts && d.today_live_in_ts > 0)
            ? '<span class="text-success fw-semibold"><i class="fa-solid fa-circle me-1" style="font-size:6px;vertical-align:middle;"></i>Live Updating</span>'
            : '<span>Target: 9h 00m/day</span>';
    }

    const wrkArc = document.getElementById('v2WorkDonutArc');
    if (wrkArc) wrkArc.setAttribute('stroke-dashoffset', (V2_DONUT_CIRC * (1 - workRingPct / 100)).toFixed(2));
}

function v2SwitchAnalyticsPeriod(key) {
    v2ActivePeriodKey = (key === 'range') ? 'range' : 'month';
    const bM = document.getElementById('v2BtnPeriodMonth');
    const bR = document.getElementById('v2BtnPeriodRange');
    if (bM) bM.classList.toggle('active', v2ActivePeriodKey === 'month');
    if (bR) bR.classList.toggle('active', v2ActivePeriodKey === 'range');
    v2RenderAnalyticsCards();
}

// Live Working Hours ticker for active On-Duty (Checked-In today, not yet Checked-Out) rows, Today bar & Work Hours Donut
function v2TickLiveWorkTimers() {
    const nowSec = Math.floor(Date.now() / 1000);
    document.querySelectorAll('.v2-live-work-timer[data-in-ts]').forEach(el => {
        const inTs = parseInt(el.getAttribute('data-in-ts') || '0', 10);
        if (inTs > 0 && nowSec >= inTs) {
            const diff = nowSec - inTs;
            const h = Math.floor(diff / 3600);
            const m = Math.floor((diff % 3600) / 60);
            el.textContent = h + 'h ' + m + 'm';
            if (el.id === 'v2TodayLiveTimer') {
                const bar = document.getElementById('v2TodayProgressBar');
                if (bar) {
                    const pct = Math.min(100, Math.round(((diff / 60) / 540) * 100));
                    bar.style.width = pct + '%';
                }
            }
        }
    });
    document.querySelectorAll('[data-live-bar-in-ts]').forEach(bar => {
        const inTs = parseInt(bar.getAttribute('data-live-bar-in-ts') || '0', 10);
        if (inTs > 0 && nowSec >= inTs) {
            const pct = Math.min(100, Math.round((((nowSec - inTs) / 60) / 540) * 100));
            bar.style.width = pct + '%';
        }
    });
    v2RenderAnalyticsCards();
}
v2TickLiveWorkTimers();
setInterval(v2TickLiveWorkTimers, 30000);
</script>
