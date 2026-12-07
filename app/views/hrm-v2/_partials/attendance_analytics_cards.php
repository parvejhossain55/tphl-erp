<?php
/**
 * Shared Real-Time Attendance & 9h/Day Work Hours Analytics Cards (Tipsoi + TPHL Emerald Theme)
 *
 * Expected variables:
 *   $topAnalytics  array   Aggregate metrics (present, on_time, late, absent, leave, off, working, attendance_pct, worked_mins, expected_mins, expected_hours, work_pct, work_ring_pct, avg_mins_per_day, live_on_duty_count, unique_staff)
 *   $topScopeLabel string  e.g. "All Departments", "IT & Development", "Farzana Akter"
 *   $topRangeLabel string  e.g. "01 Dec, 2026 → 07 Dec, 2026"
 *   $topCard3Mode  string  'departments' | 'employee' | 'team'
 *   $topCard3Items array   Top department breakdown rows OR team quick stats
 *   $topSelectedEmp array|null Optional selected employee profile for Card 3
 *   $topDeptFilterBaseUrl string Base URL for clicking a department bar (optional)
 */
$ta = $topAnalytics ?? [
    'present' => 0, 'on_time' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'off' => 0,
    'working' => 0, 'attendance_pct' => 0, 'worked_mins' => 0, 'expected_mins' => 0,
    'expected_hours' => 0, 'work_pct' => 0, 'work_ring_pct' => 0, 'avg_mins_per_day' => 0,
    'live_on_duty_count' => 0, 'unique_staff' => 0,
];
$circ   = 2 * M_PI * 40;
$attOff = $circ * (1 - (min(100, (int) ($ta['attendance_pct'] ?? 0)) / 100));
$wrkOff = $circ * (1 - (min(100, (int) ($ta['work_ring_pct'] ?? 0)) / 100));
$wH     = (int) floor(($ta['worked_mins'] ?? 0) / 60);
$wM     = (int) (($ta['worked_mins'] ?? 0) % 60);
$avgH   = (int) floor(($ta['avg_mins_per_day'] ?? 0) / 60);
$avgM   = (int) (($ta['avg_mins_per_day'] ?? 0) % 60);
$diffM  = abs((int) ($ta['expected_mins'] ?? 0) - (int) ($ta['worked_mins'] ?? 0));
$diffH  = (int) floor($diffM / 60);
$diffR  = $diffM % 60;
$isSurp = (int) ($ta['worked_mins'] ?? 0) >= (int) ($ta['expected_mins'] ?? 0);
$mode3  = $topCard3Mode ?? 'departments';
$items3 = $topCard3Items ?? [];
?>
<style>
.v2-top-acard {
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
.v2-top-donut {
    position: relative;
    width: 98px;
    height: 98px;
    flex-shrink: 0;
}
.v2-top-donut svg {
    width: 98px;
    height: 98px;
    transform: rotate(-90deg);
}
.v2-top-donut .trk { fill: none; stroke: #e2e8f0; stroke-width: 9; }
.v2-top-donut .fil { fill: none; stroke-width: 9; stroke-linecap: round; transition: stroke-dashoffset 0.55s ease; }
.v2-top-donut-ctr {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    line-height: 1.1;
}
.v2-top-donut-val { font-size: 19px; font-weight: 800; color: #0f172a; }
.v2-top-donut-sub { font-size: 10px; color: #64748b; margin-top: 2px; }
.v2-top-srow {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12.5px;
    padding: 2.5px 0;
}
.v2-top-sdot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 7px;
}
.v2-dept-mini-link {
    display: block;
    text-decoration: none;
    color: inherit;
    padding: 4px 6px;
    border-radius: 8px;
    transition: background 0.15s;
}
.v2-dept-mini-link:hover {
    background: #ecfdf5;
}
.v2-preset-btn {
    border: 1px solid #d1e7dd;
    background: #f8fafc;
    color: #0f6b43;
    border-radius: 999px;
    padding: 2px 10px;
    font-size: 11px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.15s;
}
.v2-preset-btn:hover, .v2-preset-btn.active {
    background: #0f6b43;
    color: #fff;
    border-color: #0f6b43;
}
@media (max-width: 767.98px) {
    .v2-top-acard { padding: 14px; }
}
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div class="small fw-bold text-dark">
        <i class="fa-solid fa-chart-pie text-success me-1"></i>Real-Time Attendance &amp; Work Hours Overview
        <span class="text-muted fw-normal ms-1">(<?= hrmV2E($topScopeLabel ?? 'All') ?> &bull; <?= hrmV2E($topRangeLabel ?? '') ?> &bull; 9h / working day)</span>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-1">
        <span class="badge rounded-pill" style="background:#ecfdf5;color:#0f6b43;border:1px solid #bbf7d0;font-size:11px;">
            <i class="fa-solid fa-users me-1"></i><?= (int) ($ta['unique_staff'] ?? 0) ?> Staff Evaluated
        </span>
        <?php if (!empty($ta['live_on_duty_count'])): ?>
            <span class="badge rounded-pill bg-success text-white" style="font-size:11px;">
                <i class="fa-solid fa-circle me-1" style="font-size:6px;vertical-align:middle;"></i><?= (int) $ta['live_on_duty_count'] ?> On Duty Live
            </span>
        <?php endif; ?>
    </div>
</div>

<div class="row  mb-3">
    <!-- Card 1: Attendance Overview Donut -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="v2-top-acard">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-dark" style="font-size:14px;">Attendance Summary</span>
                <span class="text-muted small text-truncate" style="max-width:165px;" title="<?= hrmV2E($topRangeLabel ?? '') ?>"><?= hrmV2E($topRangeLabel ?? '') ?></span>
            </div>
            <div class="d-flex align-items-center gap-3 my-1">
                <div class="v2-top-donut">
                    <svg viewBox="0 0 98 98">
                        <circle class="trk" cx="49" cy="49" r="40"></circle>
                        <circle class="fil" cx="49" cy="49" r="40" stroke="#0f6b43"
                                stroke-dasharray="<?= number_format($circ, 2, '.', '') ?>"
                                stroke-dashoffset="<?= number_format($attOff, 2, '.', '') ?>"></circle>
                    </svg>
                    <div class="v2-top-donut-ctr">
                        <span class="v2-top-donut-val"><?= number_format((int) ($ta['present'] ?? 0)) ?></span>
                        <span class="v2-top-donut-sub">of <?= number_format((int) ($ta['working'] ?? 0)) ?></span>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="v2-top-srow">
                        <span class="text-muted"><span class="v2-top-sdot" style="background:#0f6b43;"></span>On time</span>
                        <strong class="text-dark"><?= number_format((int) ($ta['on_time'] ?? 0)) ?></strong>
                    </div>
                    <div class="v2-top-srow">
                        <span class="text-muted"><span class="v2-top-sdot" style="background:#d97706;"></span>Late</span>
                        <strong class="text-dark"><?= number_format((int) ($ta['late'] ?? 0)) ?></strong>
                    </div>
                    <div class="v2-top-srow">
                        <span class="text-muted"><span class="v2-top-sdot" style="background:#dc2626;"></span>Absent</span>
                        <strong class="text-dark"><?= number_format((int) ($ta['absent'] ?? 0)) ?></strong>
                    </div>
                    <div class="v2-top-srow">
                        <span class="text-muted"><span class="v2-top-sdot" style="background:#7bb7b3;"></span>On leave</span>
                        <strong class="text-dark"><?= number_format((int) ($ta['leave'] ?? 0)) ?></strong>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top text-muted" style="font-size:11px;">
                <span>Off / Holiday: <strong class="text-dark"><?= number_format((int) ($ta['off'] ?? 0)) ?></strong></span>
                <span>Attendance Rate: <strong class="text-success"><?= (int) ($ta['attendance_pct'] ?? 0) ?>%</strong></span>
            </div>
        </div>
    </div>

    <!-- Card 2: Work Hours Overview Donut (9h / Working Day) -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="v2-top-acard">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-dark" style="font-size:14px;">Work Hours (9h / Day)</span>
                <span class="badge rounded-pill" style="background:#ecfdf5;color:#0f6b43;border:1px solid #bbf7d0;font-size:10.5px;">Expected: 9h/day</span>
            </div>
            <div class="d-flex align-items-center gap-3 my-1">
                <div class="v2-top-donut">
                    <svg viewBox="0 0 98 98">
                        <circle class="trk" cx="49" cy="49" r="40"></circle>
                        <circle class="fil" cx="49" cy="49" r="40" stroke="#0f6b43"
                                stroke-dasharray="<?= number_format($circ, 2, '.', '') ?>"
                                stroke-dashoffset="<?= number_format($wrkOff, 2, '.', '') ?>"></circle>
                    </svg>
                    <div class="v2-top-donut-ctr">
                        <span class="v2-top-donut-val"><?= (int) ($ta['work_pct'] ?? 0) ?>%</span>
                        <span class="v2-top-donut-sub">of expected</span>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="v2-top-srow">
                        <span class="text-muted"><span class="v2-top-sdot" style="background:#0f6b43;"></span>Hours worked</span>
                        <strong class="text-dark"><?= number_format($wH) ?>h <?= $wM ?>m</strong>
                    </div>
                    <div class="v2-top-srow">
                        <span class="text-muted"><span class="v2-top-sdot" style="background:#7bb7b3;"></span>Expected hours</span>
                        <strong class="text-dark"><?= number_format((int) ($ta['expected_hours'] ?? 0)) ?>h</strong>
                    </div>
                    <div class="mt-2 px-2 py-1 rounded bg-light border d-flex justify-content-between align-items-center" style="font-size:11px;">
                        <span class="text-muted"><?= $isSurp ? 'Surplus' : 'Gap / In Progress' ?></span>
                        <strong class="<?= $isSurp ? 'text-success' : 'text-dark' ?>"><?= ($isSurp ? '+' : '') . number_format($diffH) . 'h ' . $diffR . 'm' ?></strong>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top text-muted" style="font-size:11px;">
                <span>Avg / Present Day: <strong class="text-dark"><?= $avgH ?>h <?= $avgM ?>m</strong></span>
                <span><?= !empty($ta['live_on_duty_count']) ? '<span class="text-success fw-semibold"><i class="fa-solid fa-circle me-1" style="font-size:6px;vertical-align:middle;"></i>Live Today Included</span>' : 'Target: 9h 00m/day' ?></span>
            </div>
        </div>
    </div>

    <!-- Card 3: Scope Highlights (Selected Employee Profile OR Top Department Breakdown) -->
    <div class="col-12 col-lg-4">
        <div class="v2-top-acard">
            <?php if ($mode3 === 'employee' && !empty($topSelectedEmp)): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark" style="font-size:14px;">Employee Focus</span>
                    <a href="<?= $base_url ?>/hrm-v2/employees/view/<?= (int) $topSelectedEmp['id'] ?>" class="badge rounded-pill text-decoration-none" style="background:#ecfdf5;color:#0f6b43;border:1px solid #bbf7d0;font-size:10.5px;">
                        360° Profile <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                    </a>
                </div>
                <div class="d-flex align-items-center gap-2 my-1">
                    <div class="rounded-circle text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:42px;height:42px;background:#0f6b43;font-size:16px;">
                        <?= hrmV2E(strtoupper(substr((string) $topSelectedEmp['full_name'], 0, 1))) ?>
                    </div>
                    <div class="min-w-0">
                        <div class="fw-bold text-dark small text-truncate"><?= hrmV2E($topSelectedEmp['full_name']) ?></div>
                        <div class="text-muted text-truncate" style="font-size:11px;">
                            ID: <?= hrmV2E($topSelectedEmp['smart_employee_code'] ?: $topSelectedEmp['employee_id']) ?> &bull; <?= hrmV2E($topSelectedEmp['dept_name'] ?? 'General') ?>
                        </div>
                    </div>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-6">
                        <div class="p-2 rounded bg-light border text-center">
                            <div class="text-muted" style="font-size:10px;font-weight:700;">ON-TIME RATE</div>
                            <?php $otRate = (int) ($ta['present'] ?? 0) > 0 ? (int) round(((int) ($ta['on_time'] ?? 0) / (int) $ta['present']) * 100) : 0; ?>
                            <div class="fw-bold text-success small"><?= $otRate ?>%</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded bg-light border text-center">
                            <div class="text-muted" style="font-size:10px;font-weight:700;">9H TARGET</div>
                            <div class="fw-bold text-dark small"><?= (int) ($ta['work_pct'] ?? 0) ?>%</div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top text-muted" style="font-size:11px;">
                    <span>Designation: <strong class="text-dark"><?= hrmV2E($topSelectedEmp['desig_name'] ?? 'Staff') ?></strong></span>
                    <a href="<?= hrmV2E($topClearEmpUrl ?? ($base_url . '/hrm-v2/attendance?tab=daily&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate))) ?>" class="text-success fw-semibold text-decoration-none">Clear Filter</a>
                </div>
            <?php else: ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark" style="font-size:14px;"><?= $mode3 === 'team' ? 'Team Highlights' : 'Top Departments' ?></span>
                    <span class="text-muted small"><?= count($items3) ?> <?= $mode3 === 'team' ? 'metrics' : 'dept(s)' ?></span>
                </div>
                <div class="my-1">
                    <?php if (empty($items3)): ?>
                        <div class="text-muted small py-3 text-center">No attendance records in this filter.</div>
                    <?php else: foreach (array_slice($items3, 0, 4) as $it): ?>
                        <?php
                        $pct = (int) ($it['pct'] ?? 0);
                        $href = $it['url'] ?? '';
                        ?>
                        <?php if ($href !== ''): ?><a href="<?= hrmV2E($href) ?>" class="v2-dept-mini-link"><?php else: ?><div class="v2-dept-mini-link"><?php endif; ?>
                            <div class="d-flex justify-content-between align-items-center" style="font-size:11.5px;">
                                <span class="fw-semibold text-dark text-truncate" style="max-width:65%;" title="<?= hrmV2E($it['label']) ?>"><?= hrmV2E($it['label']) ?></span>
                                <span class="text-muted text-nowrap">
                                    <strong class="text-success"><?= (int) ($it['present'] ?? 0) ?></strong>/<?= (int) ($it['working'] ?? 0) ?>
                                    <span class="ms-1">(<?= $pct ?>%)</span>
                                </span>
                            </div>
                            <div class="progress mt-1" style="height:5px;background:#e2e8f0;border-radius:99px;">
                                <div class="progress-bar" style="width:<?= min(100, $pct) ?>%;background:<?= $pct >= 80 ? '#0f6b43' : '#7bb7b3' ?>;border-radius:99px;"></div>
                            </div>
                        <?php if ($href !== ''): ?></a><?php else: ?></div><?php endif; ?>
                    <?php endforeach; endif; ?>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top text-muted" style="font-size:11px;">
                    <span>Scope: <strong class="text-dark"><?= hrmV2E($topScopeLabel ?? 'All') ?></strong></span>
                    <span class="text-success fw-semibold"><?= (int) ($ta['present'] ?? 0) ?> Present / <?= (int) ($ta['absent'] ?? 0) ?> Absent</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
