<?php
$v2Title = 'My Team Attendance Report';
$v2Subtitle = 'Department Head & Team Leader attendance overview — includes yourself plus all assigned department/team members, 9h work hours analytics, absents, lates, and pending requests.';
$v2Badge = 'Team Size: ' . (int) $totals['members'];
$v2ActionsHtml = '<a href="' . $base_url . '/hrm-v2/my-team-attendance/export?from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . '&department_id=' . (int) $filterDeptId . '" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-file-csv me-1"></i>Export CSV</a>';
require __DIR__ . '/../_partials/header_tabs.php';

$todayStr      = date('Y-m-d');
$cycleS        = $mealCycle['start_date'] ?? date('Y-m-26', strtotime('-1 month'));
$prevCycleE    = date('Y-m-d', strtotime($cycleS . ' -1 day'));
$prevCycleS    = date('Y-m-26', strtotime($prevCycleE . ' -1 month'));
$baseTeamKeep  = '&department_id=' . (int) ($filterDeptId ?? 0) . '&employee_id=' . (int) ($filterEmpId ?? 0);

$topRangeLabel = ($fromDate === $toDate) ? hrmV2Date($fromDate) : (hrmV2Date($fromDate) . ' → ' . hrmV2Date($toDate));
$deptNameSel   = '';
if (!empty($filterDeptId)) {
    foreach (($departments ?? []) as $dOpt) {
        if ((int) $dOpt['id'] === (int) $filterDeptId) { $deptNameSel = $dOpt['name']; break; }
    }
}
$topScopeLabel  = !empty($selectedEmpProfile) ? $selectedEmpProfile['full_name'] : ($deptNameSel !== '' ? $deptNameSel : 'My Team');
$topCard3Mode   = !empty($selectedEmpProfile) ? 'employee' : 'departments';
$topSelectedEmp = $selectedEmpProfile ?? null;
$topClearEmpUrl = $base_url . '/hrm-v2/my-team-attendance?from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . '&department_id=' . (int) ($filterDeptId ?? 0);
$topCard3Items  = [];
foreach (($deptSummaryRows ?? []) as $dr) {
    $topCard3Items[] = [
        'label'   => $dr['dept_name'],
        'present' => (int) $dr['present'],
        'working' => (int) $dr['working'],
        'pct'     => (int) $dr['attendance_pct'],
        'url'     => '',
    ];
}
?>
<div class="app__slide-wrapper">
    <!-- TOP 3 REAL-TIME ANALYTICS DONUT CARDS (Shared Tipsoi + TPHL Emerald Partial) -->
    <?php require __DIR__ . '/../_partials/attendance_analytics_cards.php'; ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="small fw-semibold text-muted me-1"><i class="fa-regular fa-calendar me-1"></i>Quick Range:</span>
                    <a href="<?= $base_url ?>/hrm-v2/my-team-attendance?from_date=<?= $cycleS ?>&to_date=<?= $todayStr . $baseTeamKeep ?>" class="v2-preset-btn <?= ($fromDate === $cycleS && $toDate === $todayStr) ? 'active' : '' ?>">Active Cycle (26th→Today)</a>
                    <a href="<?= $base_url ?>/hrm-v2/my-team-attendance?from_date=<?= $todayStr ?>&to_date=<?= $todayStr . $baseTeamKeep ?>" class="v2-preset-btn <?= ($fromDate === $todayStr && $toDate === $todayStr) ? 'active' : '' ?>">Today</a>
                    <a href="<?= $base_url ?>/hrm-v2/my-team-attendance?from_date=<?= $prevCycleS ?>&to_date=<?= $prevCycleE . $baseTeamKeep ?>" class="v2-preset-btn <?= ($fromDate === $prevCycleS && $toDate === $prevCycleE) ? 'active' : '' ?>">Last Cycle (26th→25th)</a>
                </div>
                <span class="badge bg-warning-subtle text-dark border" style="font-size:11px;">Pending Team Requests: <strong><?= (int) $totals['pending_requests'] ?></strong></span>
            </div>
            <form method="GET" action="<?= $base_url ?>/hrm-v2/my-team-attendance" class="row g-2 align-items-end">
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" name="from_date" class="form-control form-control-sm" value="<?= hrmV2E($fromDate) ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" name="to_date" class="form-control form-control-sm" value="<?= hrmV2E($toDate) ?>">
                </div>
                <?php if ($isHrOrAdmin): ?>
                    <div class="col-md-3 col-6">
                        <label class="form-label small fw-semibold mb-1">Department (HR/Admin)</label>
                        <select name="department_id" class="form-select form-select-sm">
                            <option value="0">My Assigned Team</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int) $d['id'] ?>" <?= $filterDeptId === (int) $d['id'] ? 'selected' : '' ?>><?= hrmV2E($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-3 col-6">
                    <label class="form-label small fw-semibold mb-1">Team Member</label>
                    <select name="employee_id" class="form-select form-select-sm">
                        <option value="0">All Team Members (<?= count($teamMembersList ?? []) ?>)</option>
                        <?php foreach (($teamMembersList ?? []) as $tm): ?>
                            <option value="<?= (int) $tm['id'] ?>" <?= (int) ($filterEmpId ?? 0) === (int) $tm['id'] ? 'selected' : '' ?>>
                                <?= hrmV2E($tm['full_name']) ?> (<?= hrmV2E($tm['employee_id'] ?: ('#' . $tm['id'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm text-white w-100" style="background:#0f6b43;">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Load Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabbed View: Roster Summary | Daily Logs | Team Requests -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabTeamSummary">Team Summary (<?= count($summaryRows) ?>)</button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabTeamDaily">Daily Attendance Logs (<?= count($dailyLogs) ?>)</button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabTeamReqs">Leave, Late &amp; Manual Requests (<?= count($teamRequests['leaves']) + count($teamRequests['lates']) + count($teamRequests['manuals']) ?>)</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tabTeamSummary">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-bold small">Member-Wise Attendance &amp; 9h Work Hours Rollup (<?= hrmV2E($topRangeLabel) ?>)</span>
                    <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search member, ID, dept..." oninput="hrmV2FilterTable(this,'teamSummaryTable')">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small" id="teamSummaryTable">
                        <thead class="table-light">
                            <tr>
                                <th>Employee</th>
                                <th>Department / Role</th>
                                <th class="text-center">On Time</th>
                                <th class="text-center">Late</th>
                                <th class="text-center">Absent</th>
                                <th class="text-center">Leave</th>
                                <th class="text-center">Off/Hol</th>
                                <th>Expected (9h/d)</th>
                                <th>Worked</th>
                                <th style="min-width:120px;">9h Target %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summaryRows as $r): ?>
                                <?php
                                $twH = (int) floor(((int) ($r['worked_mins'] ?? 0)) / 60);
                                $twM = ((int) ($r['worked_mins'] ?? 0)) % 60;
                                $teH = (int) round(((int) ($r['expected_mins'] ?? 0)) / 60);
                                $tpc = (int) ($r['work_pct'] ?? 0);
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold">
                                            <a href="<?= $base_url ?>/hrm-v2/my-team-attendance?from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>&department_id=<?= (int) $filterDeptId ?>&employee_id=<?= (int) $r['id'] ?>" class="text-dark text-decoration-none">
                                                <?= hrmV2E($r['full_name']) ?>
                                            </a>
                                            <?php if ((int) $r['id'] === (int) $me['employee_id']): ?>
                                                <span class="badge bg-success-subtle text-success ms-1">You</span>
                                            <?php endif; ?>
                                            <?php if ((int) $r['is_dept_head'] === 1): ?>
                                                <span class="badge bg-primary-subtle text-primary ms-1">Dept Head</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted"><?= hrmV2E($r['smart_employee_code'] ?: $r['emp_code']) ?></div>
                                    </td>
                                    <td class="small"><?= hrmV2E($r['dept_name']) ?><div class="text-muted"><?= hrmV2E($r['desig_name']) ?></div></td>
                                    <td class="text-center fw-bold text-success"><?= (int) ($r['on_time_days'] ?? $r['present_days']) ?></td>
                                    <td class="text-center fw-bold text-warning"><?= (int) $r['late_days'] ?></td>
                                    <td class="text-center fw-bold text-danger"><?= (int) $r['absent_days'] ?></td>
                                    <td class="text-center fw-bold text-info"><?= (int) $r['leave_days'] ?></td>
                                    <td class="text-center text-muted"><?= (int) $r['off_days'] ?></td>
                                    <td class="text-muted fw-semibold text-nowrap"><?= $teH ?>h 00m</td>
                                    <td class="fw-bold text-dark text-nowrap">
                                        <?= $twH ?>h <?= $twM ?>m
                                        <?php if (!empty($r['live_today'])): ?><span class="badge bg-success-subtle text-success ms-1" style="font-size:9.5px;">Live</span><?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <div class="progress flex-grow-1" style="height:6px;background:#e2e8f0;">
                                                <div class="progress-bar" style="width:<?= min(100, $tpc) ?>%;background:<?= $tpc >= 90 ? '#0f6b43' : ($tpc >= 60 ? '#7bb7b3' : '#d97706') ?>;"></div>
                                            </div>
                                            <span class="fw-semibold text-dark" style="font-size:10.5px;min-width:32px;"><?= $tpc ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tabTeamDaily">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-bold small">Daily Attendance &amp; 9h Work Hours Records</span>
                    <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search date, employee, status..." oninput="hrmV2FilterTable(this,'teamDailyTable')">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small" id="teamDailyTable">
                        <thead class="table-light">
                            <tr><th>Date</th><th>Employee</th><th>First In</th><th>Last Out</th><th>Expected</th><th>Worked Hours</th><th style="min-width:110px;">9h Progress</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dailyLogs as $dl): ?>
                                <?php
                                $st = 'Absent';
                                if (!empty($dl['is_holiday'])) $st = 'Holiday';
                                elseif (!empty($dl['is_offday'])) $st = 'Off Day';
                                elseif (!empty($dl['is_leave'])) $st = 'Leave';
                                elseif (!empty($dl['is_late'])) $st = 'Late';
                                elseif (!empty($dl['is_present'])) $st = 'Present';
                                $rawIn  = trim((string) ($dl['first_logged_time'] ?? ''));
                                $rawOut = trim((string) ($dl['last_logged_time'] ?? ''));
                                $rawTot = trim((string) ($dl['total_hour'] ?? ''));
                                $hasIn  = ($rawIn !== '' && $rawIn !== '-' && $rawIn !== '--');
                                $hasOut = ($rawOut !== '' && $rawOut !== '-' && $rawOut !== '--');
                                $expM   = in_array($st, ['Off Day', 'Holiday', 'Leave'], true) ? 0 : 540;
                                $isLive = ($dl['attendance_date'] === $todayStr && $hasIn && !$hasOut);
                                $inEp   = $isLive ? (int) strtotime($dl['attendance_date'] . ' ' . $rawIn) : 0;
                                $mins   = 0;
                                if ($isLive && $inEp > 0) {
                                    $mins = (int) floor(max(0, time() - $inEp) / 60);
                                } elseif (preg_match('/(\d+)\s*h\s*(\d+)\s*m/i', $rawTot, $m)) {
                                    $mins = ((int) $m[1] * 60) + (int) $m[2];
                                } elseif ($hasIn && $hasOut) {
                                    $t1 = strtotime($dl['attendance_date'] . ' ' . $rawIn);
                                    $t2 = strtotime($dl['attendance_date'] . ' ' . $rawOut);
                                    if ($t1 && $t2 && $t2 >= $t1) $mins = (int) floor(($t2 - $t1) / 60);
                                }
                                $pct = $expM > 0 ? min(100, (int) round(($mins / $expM) * 100)) : ($mins > 0 ? 100 : 0);
                                ?>
                                <tr>
                                    <td class="text-nowrap fw-semibold"><?= hrmV2Date($dl['attendance_date']) ?></td>
                                    <td class="fw-semibold"><?= hrmV2E($dl['full_name']) ?></td>
                                    <td class="fw-semibold <?= $st === 'Late' ? 'text-danger' : 'text-success' ?> text-nowrap"><?= hrmV2E($hasIn ? $rawIn : '—') ?></td>
                                    <td class="fw-semibold <?= $isLive ? 'text-success' : 'text-danger' ?> text-nowrap"><?= hrmV2E($hasOut ? $rawOut : ($isLive ? 'On Duty' : '—')) ?></td>
                                    <td class="text-muted text-nowrap"><?= $expM > 0 ? '9h 00m' : '0h' ?></td>
                                    <td class="fw-bold text-nowrap">
                                        <?php if ($isLive && $inEp > 0): ?>
                                            <span class="text-success v2-team-live-timer" data-in-ts="<?= $inEp ?>"><?= floor($mins / 60) ?>h <?= $mins % 60 ?>m</span>
                                            <span class="badge bg-success-subtle text-success ms-1" style="font-size:9.5px;">Live</span>
                                        <?php elseif ($mins > 0): ?>
                                            <?= floor($mins / 60) ?>h <?= $mins % 60 ?>m
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <div class="progress flex-grow-1" style="height:6px;background:#e2e8f0;">
                                                <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $pct >= 95 ? '#0f6b43' : ($pct >= 50 ? '#7bb7b3' : '#d97706') ?>;"></div>
                                            </div>
                                            <span class="text-muted" style="font-size:10px;min-width:28px;"><?= $pct ?>%</span>
                                        </div>
                                    </td>
                                    <td class="text-nowrap"><?= hrmV2StatusBadge($st) ?> <?php if (!empty($dl['late_by']) && $dl['late_by'] !== '-'): ?><span class="small text-danger ms-1">(<?= hrmV2E($dl['late_by']) ?>)</span><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tabTeamReqs">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-2 fw-bold small">Team Leave Requests (<?= count($teamRequests['leaves']) ?>)</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Employee</th><th>Leave Type</th><th>Period</th><th>Days</th><th>Status</th><th>Approval Trail</th></tr></thead>
                        <tbody>
                            <?php if (empty($teamRequests['leaves'])): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">No leave requests from your team.</td></tr>
                            <?php else: foreach ($teamRequests['leaves'] as $lr): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= hrmV2E($lr['full_name']) ?></td>
                                    <td class="small"><?= hrmV2E($lr['leave_type_name']) ?> (<?= hrmV2E($lr['day_type'] ?? 'full') ?>)</td>
                                    <td class="small"><?= hrmV2Date($lr['start_date']) ?> → <?= hrmV2Date($lr['end_date']) ?></td>
                                    <td class="small"><?= hrmV2E($lr['requested_days']) ?></td>
                                    <td><?= hrmV2StatusBadge($lr['approval_status'] ?: 'Pending') ?></td>
                                    <td><?= hrmV2RenderApprovalTrail([
                                        ['stage' => 'Supervisor', 'status' => $lr['supervisor_status'], 'actor' => $lr['supervisor_name_snapshot'] ?? '', 'acted_at' => $lr['supervisor_approved_at'] ?? null, 'remarks' => $lr['supervisor_remarks'] ?? ''],
                                        ['stage' => 'HR', 'status' => $lr['hr_status'], 'actor' => $lr['hr_name_snapshot'] ?? '', 'acted_at' => $lr['hr_approved_at'] ?? null, 'remarks' => $lr['hr_remarks'] ?? ''],
                                    ], 'lr_' . $lr['id']) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-2 fw-bold small">Team Late Requests (<?= count($teamRequests['lates']) ?>) &amp; Manual Attendance Requests (<?= count($teamRequests['manuals']) ?>)</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Type</th><th>Employee</th><th>Date</th><th>Reason</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($teamRequests['lates'] as $la): ?>
                                <tr>
                                    <td><span class="badge bg-warning text-dark">Late Excuse</span></td>
                                    <td class="fw-semibold small"><?= hrmV2E($la['full_name']) ?></td>
                                    <td class="small"><?= hrmV2Date($la['attendance_date']) ?></td>
                                    <td class="small"><?= hrmV2E($la['reason_description'] ?: $la['reason_type']) ?></td>
                                    <td><?= hrmV2StatusBadge($la['approval_status'] ?: 'Pending') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($teamRequests['manuals'] as $mr): ?>
                                <tr>
                                    <td><span class="badge bg-info text-dark">Manual Punch</span></td>
                                    <td class="fw-semibold small"><?= hrmV2E($mr['full_name']) ?></td>
                                    <td class="small"><?= hrmV2Date($mr['attendance_date']) ?> (<?= hrmV2E($mr['requested_in_time']) ?> - <?= hrmV2E($mr['requested_out_time']) ?>)</td>
                                    <td class="small"><?= hrmV2E($mr['reason']) ?></td>
                                    <td><?= hrmV2StatusBadge($mr['final_status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($teamRequests['lates']) && empty($teamRequests['manuals'])): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No late or manual attendance requests found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    function tickTeamLive() {
        const nowSec = Math.floor(Date.now() / 1000);
        document.querySelectorAll('.v2-team-live-timer[data-in-ts]').forEach(el => {
            const inTs = parseInt(el.getAttribute('data-in-ts') || '0', 10);
            if (inTs > 0 && nowSec >= inTs) {
                const diff = nowSec - inTs;
                el.textContent = Math.floor(diff / 3600) + 'h ' + Math.floor((diff % 3600) / 60) + 'm';
            }
        });
    }
    if (document.querySelector('.v2-team-live-timer')) {
        tickTeamLive();
        setInterval(tickTeamLive, 30000);
    }
})();
</script>
