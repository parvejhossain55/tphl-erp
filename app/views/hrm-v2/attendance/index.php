<?php
$v2Title = 'Attendance, Biometric Devices & 2-Tier Leave Hub';
$v2Subtitle = 'Unified daily attendance records, in-house biometric devices (ADMS Push API), leave/late/manual approvals with audit trails, and leave balances.';
$v2Tabs = [
    ['key' => 'daily',    'label' => 'Daily Attendance',   'url' => $base_url . '/hrm-v2/attendance?tab=daily',    'icon' => 'fa-solid fa-calendar-check', 'active' => $tab === 'daily',    'count' => count($dailyRows)],
    ['key' => 'devices',  'label' => 'Biometric Devices',  'url' => $base_url . '/hrm-v2/attendance?tab=devices',  'icon' => 'fa-solid fa-fingerprint',    'active' => $tab === 'devices',  'count' => count($devices)],
    ['key' => 'leaves',   'label' => 'Leave Approvals',    'url' => $base_url . '/hrm-v2/attendance?tab=leaves',   'icon' => 'fa-solid fa-plane-departure','active' => $tab === 'leaves',   'count' => count($leaves)],
    ['key' => 'lates',    'label' => 'Late Excuses',       'url' => $base_url . '/hrm-v2/attendance?tab=lates',    'icon' => 'fa-solid fa-clock-rotate-left','active' => $tab === 'lates',  'count' => count($lates)],
    ['key' => 'manuals',  'label' => 'Manual Corrections', 'url' => $base_url . '/hrm-v2/attendance?tab=manuals',  'icon' => 'fa-solid fa-pen-ruler',      'active' => $tab === 'manuals',  'count' => count($manuals)],
    ['key' => 'balances', 'label' => 'Leave Balances',     'url' => $base_url . '/hrm-v2/attendance?tab=balances', 'icon' => 'fa-solid fa-scale-balanced', 'active' => $tab === 'balances', 'count' => count($balances)],
];
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <?php if ($tab === 'daily'): ?>
        <?php
        $todayStr      = date('Y-m-d');
        $cycleS        = $mealCycle['start_date'] ?? date('Y-m-26', strtotime('-1 month'));
        $prevCycleE    = date('Y-m-d', strtotime($cycleS . ' -1 day'));
        $prevCycleS    = date('Y-m-26', strtotime($prevCycleE . ' -1 month'));
        $baseKeep      = '&employee_id=' . (int) ($filterEmpId ?? 0) . '&department_name=' . urlencode((string) ($filterDeptNm ?? '')) . '&status=' . urlencode((string) ($filterStatus ?? ''));

        $topRangeLabel = ($fromDate === $toDate) ? hrmV2Date($fromDate) : (hrmV2Date($fromDate) . ' → ' . hrmV2Date($toDate));
        $topScopeLabel = !empty($selectedEmpProfile)
            ? $selectedEmpProfile['full_name']
            : (($filterDeptNm ?? '') !== '' ? $filterDeptNm : 'All Departments');
        $topCard3Mode  = !empty($selectedEmpProfile) ? 'employee' : 'departments';
        $topSelectedEmp = $selectedEmpProfile ?? null;
        $topCard3Items = [];
        foreach (($deptSummaryRows ?? []) as $dr) {
            $topCard3Items[] = [
                'label'   => $dr['dept_name'],
                'present' => (int) $dr['present'],
                'working' => (int) $dr['working'],
                'pct'     => (int) $dr['attendance_pct'],
                'url'     => $base_url . '/hrm-v2/attendance?tab=daily&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . '&department_name=' . urlencode($dr['dept_name']),
            ];
        }
        $exportUrl = $base_url . '/hrm-v2/attendance/export-csv?from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . $baseKeep;
        ?>

        <!-- TOP 3 REAL-TIME ANALYTICS DONUT CARDS (Shared Tipsoi + TPHL Emerald Partial) -->
        <?php require __DIR__ . '/../_partials/attendance_analytics_cards.php'; ?>

        <!-- Filter + Quick Presets + In-House Roster Processor -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <span class="small fw-semibold text-muted me-1"><i class="fa-regular fa-calendar me-1"></i>Quick Range:</span>
                        <a href="<?= $base_url ?>/hrm-v2/attendance?tab=daily&from_date=<?= $cycleS ?>&to_date=<?= $todayStr . $baseKeep ?>" class="v2-preset-btn <?= ($fromDate === $cycleS && $toDate === $todayStr) ? 'active' : '' ?>">Active Cycle (26th→Today)</a>
                        <a href="<?= $base_url ?>/hrm-v2/attendance?tab=daily&from_date=<?= $todayStr ?>&to_date=<?= $todayStr . $baseKeep ?>" class="v2-preset-btn <?= ($fromDate === $todayStr && $toDate === $todayStr) ? 'active' : '' ?>">Today</a>
                        <a href="<?= $base_url ?>/hrm-v2/attendance?tab=daily&from_date=<?= $prevCycleS ?>&to_date=<?= $prevCycleE . $baseKeep ?>" class="v2-preset-btn <?= ($fromDate === $prevCycleS && $toDate === $prevCycleE) ? 'active' : '' ?>">Last Cycle (26th→25th)</a>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="<?= hrmV2E($exportUrl) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size:11.5px;">
                            <i class="fa-solid fa-file-csv me-1"></i>Export CSV
                        </a>
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/process-roster" class="d-inline">
                            <input type="hidden" name="from_date" value="<?= hrmV2E($fromDate) ?>">
                            <input type="hidden" name="to_date" value="<?= hrmV2E($toDate) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-success fw-semibold py-1 px-2" style="font-size:11.5px;" title="Calculate Present, Late, Absent, Leave, Weekly Off & Holiday purely from in-house punches & rules">
                                <i class="fa-solid fa-gears me-1"></i>Process In-House Roster
                            </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-dark py-1 px-2" style="font-size:11.5px;" data-bs-toggle="collapse" data-bs-target="#hrManualAttCollapse">
                            <i class="fa-solid fa-plus me-1"></i>Manual Entry
                        </button>
                    </div>
                </div>

                <form method="GET" action="<?= $base_url ?>/hrm-v2/attendance" class="row g-2 align-items-end">
                    <input type="hidden" name="tab" value="daily">
                    <div class="col-md-2 col-6"><label class="form-label small fw-semibold mb-1">From Date</label><input type="date" name="from_date" class="form-control form-control-sm" value="<?= hrmV2E($fromDate) ?>"></div>
                    <div class="col-md-2 col-6"><label class="form-label small fw-semibold mb-1">To Date</label><input type="date" name="to_date" class="form-control form-control-sm" value="<?= hrmV2E($toDate) ?>"></div>
                    <div class="col-md-2 col-6">
                        <label class="form-label small fw-semibold mb-1">Department</label>
                        <select name="department_name" class="form-select form-select-sm">
                            <option value="">All Departments</option>
                            <?php foreach (($attDepts ?? []) as $ad): ?>
                                <option value="<?= hrmV2E($ad['name']) ?>" <?= ($filterDeptNm ?? '') === $ad['name'] ? 'selected' : '' ?>><?= hrmV2E($ad['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label small fw-semibold mb-1">Employee</label>
                        <select name="employee_id" class="form-select form-select-sm">
                            <option value="0">All Employees</option>
                            <?php foreach ($employees as $empOpt): ?>
                                <option value="<?= (int) $empOpt['id'] ?>" <?= (int) ($filterEmpId ?? 0) === (int) $empOpt['id'] ? 'selected' : '' ?>>
                                    <?= hrmV2E($empOpt['full_name']) ?> (<?= hrmV2E($empOpt['employee_id'] ?: ('#' . $empOpt['id'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-6">
                        <label class="form-label small fw-semibold mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <?php
                            $stOpts = ['' => 'All Statuses', 'present' => 'Present (All)', 'on_time' => 'On Time', 'late' => 'Late', 'absent' => 'Absent', 'leave' => 'On Leave', 'off' => 'Off / Holiday'];
                            foreach ($stOpts as $sk => $sl):
                            ?>
                                <option value="<?= $sk ?>" <?= ($filterStatus ?? '') === $sk ? 'selected' : '' ?>><?= $sl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-1 col-6"><button class="btn btn-sm text-white w-100" style="background:#0f6b43;"><i class="fa-solid fa-magnifying-glass me-1"></i>Go</button></div>
                </form>

                <!-- Collapsible HR In-House Manual Attendance Entry Form -->
                <div class="collapse mt-3 pt-3 border-top" id="hrManualAttCollapse">
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/hr-manual-entry" class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Employee *</label>
                            <select name="employee_id" class="form-select form-select-sm" required>
                                <option value="">Select Employee...</option>
                                <?php foreach ($employees as $empOpt): ?>
                                    <option value="<?= (int) $empOpt['id'] ?>"><?= hrmV2E($empOpt['full_name']) ?> (<?= hrmV2E($empOpt['smart_employee_code'] ?: $empOpt['employee_id']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2"><label class="form-label small fw-semibold mb-1">Date *</label><input type="date" name="attendance_date" class="form-control form-control-sm" value="<?= hrmV2E($toDate) ?>" required></div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="Auto">Auto (by Shift/Time)</option>
                                <option value="Present">Present</option>
                                <option value="Late">Late</option>
                                <option value="Absent">Absent</option>
                                <option value="Leave">Leave</option>
                                <option value="Off Day">Off Day</option>
                                <option value="Holiday">Holiday</option>
                            </select>
                        </div>
                        <div class="col-md-1"><label class="form-label small fw-semibold mb-1">In</label><input type="time" name="in_time" class="form-control form-control-sm" value="09:30"></div>
                        <div class="col-md-1"><label class="form-label small fw-semibold mb-1">Out</label><input type="time" name="out_time" class="form-control form-control-sm" value="18:30"></div>
                        <div class="col-md-2"><label class="form-label small fw-semibold mb-1">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm" placeholder="Optional note..."></div>
                        <div class="col-md-1"><button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Save</button></div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 3-VIEW MASTER ATTENDANCE REPORT WORKSPACE (Daily Logs | Employee-Wise Summary | Department-Wise Summary) -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <ul class="nav nav-pills flex-nowrap overflow-auto gap-1 mb-0" style="scrollbar-width:none;" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active py-1 px-3 small text-nowrap" data-bs-toggle="tab" data-bs-target="#paneMasterDaily" style="font-size:12px;">
                            <i class="fa-solid fa-list-check me-1"></i>Daily Attendance (<?= count($dailyRows) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 px-3 small text-nowrap" data-bs-toggle="tab" data-bs-target="#paneMasterEmpSummary" style="font-size:12px;">
                            <i class="fa-solid fa-user-clock me-1"></i>Employee-Wise Report (<?= count($empSummaryRows ?? []) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 px-3 small text-nowrap" data-bs-toggle="tab" data-bs-target="#paneMasterDeptSummary" style="font-size:12px;">
                            <i class="fa-solid fa-building-user me-1"></i>Department-Wise Report (<?= count($deptSummaryRows ?? []) ?>)
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content">
                <!-- Sub-Tab 1: Daily Attendance Records -->
                <div class="tab-pane fade show active" id="paneMasterDaily">
                    <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="small fw-semibold text-dark">Date-Wise Attendance &amp; 9h Work Hours Log (<?= count($dailyRows) ?> records)</span>
                        <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search employee, ID, dept, date, status..." oninput="hrmV2FilterTable(this,'attDailyTbl')">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 small" id="attDailyTbl">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Employee</th>
                                    <th>Department</th>
                                    <th>First In</th>
                                    <th>Last Out</th>
                                    <th>Expected</th>
                                    <th>Worked Hours</th>
                                    <th style="min-width:120px;">9h Progress</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dailyRows)): ?>
                                    <tr><td colspan="9" class="text-center text-muted py-4">No attendance records match the selected filter.</td></tr>
                                <?php else: foreach ($dailyRows as $r): ?>
                                    <?php
                                    $st = !empty($r['is_holiday']) ? 'Holiday'
                                        : (!empty($r['is_offday']) ? 'Off Day'
                                        : (!empty($r['is_leave']) ? 'Leave'
                                        : (!empty($r['is_half_day']) ? 'Half Day'
                                        : (!empty($r['is_late']) ? 'Late'
                                        : (!empty($r['is_present']) ? 'Present' : 'Absent')))));
                                    $rawIn  = trim((string) ($r['first_logged_time'] ?? ''));
                                    $rawOut = trim((string) ($r['last_logged_time'] ?? ''));
                                    $rawTot = trim((string) ($r['total_hour'] ?? ''));
                                    $hasIn  = ($rawIn !== '' && $rawIn !== '-' && $rawIn !== '--');
                                    $hasOut = ($rawOut !== '' && $rawOut !== '-' && $rawOut !== '--');
                                    $expM   = in_array($st, ['Off Day', 'Holiday', 'Leave'], true) ? 0 : 540;
                                    $isLive = ($r['attendance_date'] === $todayStr && $hasIn && !$hasOut);
                                    $inEp   = $isLive ? (int) strtotime($r['attendance_date'] . ' ' . $rawIn) : 0;
                                    $mins   = 0;
                                    if ($isLive && $inEp > 0) {
                                        $mins = (int) floor(max(0, time() - $inEp) / 60);
                                    } elseif (preg_match('/(\d+)\s*h\s*(\d+)\s*m/i', $rawTot, $m)) {
                                        $mins = ((int) $m[1] * 60) + (int) $m[2];
                                    } elseif ($hasIn && $hasOut) {
                                        $t1 = strtotime($r['attendance_date'] . ' ' . $rawIn);
                                        $t2 = strtotime($r['attendance_date'] . ' ' . $rawOut);
                                        if ($t1 && $t2 && $t2 >= $t1) $mins = (int) floor(($t2 - $t1) / 60);
                                    }
                                    $pct = $expM > 0 ? min(100, (int) round(($mins / $expM) * 100)) : ($mins > 0 ? 100 : 0);
                                    ?>
                                    <tr>
                                        <td class="text-nowrap fw-semibold">
                                            <?= hrmV2Date($r['attendance_date']) ?>
                                            <div class="text-muted fw-normal" style="font-size:10px;"><?= date('D', strtotime($r['attendance_date'])) ?></div>
                                        </td>
                                        <td>
                                            <?php if (!empty($r['employee_id'])): ?>
                                                <a href="<?= $base_url ?>/hrm-v2/attendance?tab=daily&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>&employee_id=<?= (int) $r['employee_id'] ?>" class="fw-semibold text-dark text-decoration-none" title="Filter this employee">
                                                    <?= hrmV2E($r['employee_name']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="fw-semibold"><?= hrmV2E($r['employee_name']) ?></span>
                                            <?php endif; ?>
                                            <div class="text-muted" style="font-size:10.5px;">ID: <?= hrmV2E($r['office_id'] ?: '—') ?></div>
                                        </td>
                                        <td class="text-muted"><?= hrmV2E($r['department_name'] ?: '—') ?></td>
                                        <td class="fw-semibold <?= $st === 'Late' ? 'text-danger' : 'text-success' ?> text-nowrap"><?= hrmV2E($hasIn ? $rawIn : '—') ?></td>
                                        <td class="fw-semibold <?= $isLive ? 'text-success' : 'text-danger' ?> text-nowrap"><?= hrmV2E($hasOut ? $rawOut : ($isLive ? 'On Duty' : '—')) ?></td>
                                        <td class="text-muted text-nowrap"><?= $expM > 0 ? '9h 00m' : '0h' ?></td>
                                        <td class="fw-bold text-nowrap">
                                            <?php if ($isLive && $inEp > 0): ?>
                                                <span class="text-success v2-top-live-timer" data-in-ts="<?= $inEp ?>"><?= floor($mins / 60) ?>h <?= $mins % 60 ?>m</span>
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
                                        <td class="text-nowrap">
                                            <?= hrmV2StatusBadge($st) ?>
                                            <?php if ($st === 'Late' && !empty($r['late_by']) && $r['late_by'] !== '-'): ?>
                                                <span class="text-danger ms-1" style="font-size:10.5px;">(<?= hrmV2E($r['late_by']) ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Sub-Tab 2: Employee-Wise Rollup Summary Report -->
                <div class="tab-pane fade" id="paneMasterEmpSummary">
                    <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="small fw-semibold text-dark">Employee-Wise Full Summary (<?= hrmV2E($topRangeLabel) ?> &bull; 9h / working day)</span>
                        <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search employee, ID, department..." oninput="hrmV2FilterTable(this,'attEmpRollupTbl')">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 small" id="attEmpRollupTbl">
                            <thead class="table-light">
                                <tr>
                                    <th>Employee</th>
                                    <th>Department</th>
                                    <th class="text-center">On Time</th>
                                    <th class="text-center">Late</th>
                                    <th class="text-center">Absent</th>
                                    <th class="text-center">Leave</th>
                                    <th class="text-center">Off/Hol</th>
                                    <th>Expected (9h/d)</th>
                                    <th>Worked</th>
                                    <th style="min-width:130px;">9h Target %</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($empSummaryRows)): ?>
                                    <tr><td colspan="11" class="text-center text-muted py-4">No employee records in this date range.</td></tr>
                                <?php else: foreach ($empSummaryRows as $er): ?>
                                    <?php
                                    $ewH = (int) floor($er['worked_mins'] / 60);
                                    $ewM = $er['worked_mins'] % 60;
                                    $eeH = (int) round($er['expected_mins'] / 60);
                                    $epc = (int) $er['work_pct'];
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= hrmV2E($er['full_name']) ?></div>
                                            <div class="text-muted" style="font-size:10.5px;">ID: <?= hrmV2E($er['office_id']) ?><?= $er['desig_name'] ? ' &bull; ' . hrmV2E($er['desig_name']) : '' ?></div>
                                        </td>
                                        <td class="text-muted"><?= hrmV2E($er['dept_name']) ?></td>
                                        <td class="text-center fw-bold text-success"><?= (int) $er['on_time'] ?></td>
                                        <td class="text-center fw-bold text-warning"><?= (int) $er['late'] ?></td>
                                        <td class="text-center fw-bold text-danger"><?= (int) $er['absent'] ?></td>
                                        <td class="text-center fw-bold text-info"><?= (int) $er['leave'] ?></td>
                                        <td class="text-center text-muted"><?= (int) $er['off'] ?></td>
                                        <td class="text-muted fw-semibold text-nowrap"><?= $eeH ?>h 00m</td>
                                        <td class="fw-bold text-dark text-nowrap">
                                            <?= $ewH ?>h <?= $ewM ?>m
                                            <?php if (!empty($er['live_today'])): ?><span class="badge bg-success-subtle text-success ms-1" style="font-size:9.5px;">Live</span><?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <div class="progress flex-grow-1" style="height:6px;background:#e2e8f0;">
                                                    <div class="progress-bar" style="width:<?= min(100, $epc) ?>%;background:<?= $epc >= 90 ? '#0f6b43' : ($epc >= 60 ? '#7bb7b3' : '#d97706') ?>;"></div>
                                                </div>
                                                <span class="fw-semibold text-dark" style="font-size:10.5px;min-width:34px;"><?= $epc ?>%</span>
                                            </div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <?php if ((int) $er['employee_id'] > 0): ?>
                                                <a href="<?= $base_url ?>/hrm-v2/attendance?tab=daily&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>&employee_id=<?= (int) $er['employee_id'] ?>" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:11px;">
                                                    View Dates
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Sub-Tab 3: Department-Wise Summary Report -->
                <div class="tab-pane fade" id="paneMasterDeptSummary">
                    <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="small fw-semibold text-dark">Department-Wise Full Summary (<?= hrmV2E($topRangeLabel) ?>)</span>
                        <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search department..." oninput="hrmV2FilterTable(this,'attDeptRollupTbl')">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 small" id="attDeptRollupTbl">
                            <thead class="table-light">
                                <tr>
                                    <th>Department</th>
                                    <th class="text-center">Staff</th>
                                    <th class="text-center">On Time</th>
                                    <th class="text-center">Late</th>
                                    <th class="text-center">Absent</th>
                                    <th class="text-center">Leave</th>
                                    <th>Expected (9h/d)</th>
                                    <th>Worked</th>
                                    <th style="min-width:130px;">Attendance %</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($deptSummaryRows)): ?>
                                    <tr><td colspan="10" class="text-center text-muted py-4">No department records in this date range.</td></tr>
                                <?php else: foreach ($deptSummaryRows as $dr): ?>
                                    <?php
                                    $dwH = (int) floor($dr['worked_mins'] / 60);
                                    $dwM = $dr['worked_mins'] % 60;
                                    $deH = (int) round($dr['expected_mins'] / 60);
                                    $dap = (int) $dr['attendance_pct'];
                                    ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= hrmV2E($dr['dept_name']) ?></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $dr['staff_count'] ?></span></td>
                                        <td class="text-center fw-bold text-success"><?= (int) $dr['on_time'] ?></td>
                                        <td class="text-center fw-bold text-warning"><?= (int) $dr['late'] ?></td>
                                        <td class="text-center fw-bold text-danger"><?= (int) $dr['absent'] ?></td>
                                        <td class="text-center fw-bold text-info"><?= (int) $dr['leave'] ?></td>
                                        <td class="text-muted fw-semibold text-nowrap"><?= number_format($deH) ?>h</td>
                                        <td class="fw-bold text-dark text-nowrap"><?= number_format($dwH) ?>h <?= $dwM ?>m <span class="text-muted fw-normal">(<?= (int) $dr['work_pct'] ?>%)</span></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <div class="progress flex-grow-1" style="height:6px;background:#e2e8f0;">
                                                    <div class="progress-bar" style="width:<?= min(100, $dap) ?>%;background:<?= $dap >= 80 ? '#0f6b43' : '#7bb7b3' ?>;"></div>
                                                </div>
                                                <span class="fw-semibold text-success" style="font-size:10.5px;min-width:34px;"><?= $dap ?>%</span>
                                            </div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="<?= $base_url ?>/hrm-v2/attendance?tab=daily&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>&department_name=<?= urlencode($dr['dept_name']) ?>" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:11px;">
                                                Filter Dept
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <script>
        (function () {
            function tickMasterLive() {
                const nowSec = Math.floor(Date.now() / 1000);
                document.querySelectorAll('.v2-top-live-timer[data-in-ts]').forEach(el => {
                    const inTs = parseInt(el.getAttribute('data-in-ts') || '0', 10);
                    if (inTs > 0 && nowSec >= inTs) {
                        const diff = nowSec - inTs;
                        el.textContent = Math.floor(diff / 3600) + 'h ' + Math.floor((diff % 3600) / 60) + 'm';
                    }
                });
            }
            if (document.querySelector('.v2-top-live-timer')) {
                tickMasterLive();
                setInterval(tickMasterLive, 30000);
            }
        })();
        </script>
        <?php if (!empty($punchLogs)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 fw-bold small">Recent GPS &amp; Biometric Push Logs (V2 Engine)</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <thead class="table-light"><tr><th>Time</th><th>Employee</th><th>Type</th><th>Source / Device</th><th>Location</th></tr></thead>
                        <tbody>
                            <?php foreach ($punchLogs as $pl): ?>
                                <tr>
                                    <td><?= hrmV2DateTime($pl['punch_time']) ?></td>
                                    <td class="fw-semibold"><?= hrmV2E($pl['full_name']) ?></td>
                                    <td><span class="badge bg-info text-dark"><?= hrmV2E($pl['punch_type']) ?></span></td>
                                    <td><?= hrmV2E($pl['device_name'] ?: $pl['source']) ?></td>
                                    <td><?= hrmV2E($pl['location_label'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'devices'): ?>
        <div class="row ">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Register Biometric Hardware Device</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/device/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Device Name *</label><input type="text" name="device_name" class="form-control form-control-sm" required placeholder="HQ Main Entrance ZKTeco"></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Serial Number *</label><input type="text" name="serial_number" class="form-control form-control-sm" required placeholder="ZK-2026-001"></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Device Type</label><select name="device_type" class="form-select form-select-sm"><option>ZKTeco</option><option>Hikvision</option><option>Tipsoi</option><option>Suprema</option></select></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Branch</label><select name="office_branch_id" class="form-select form-select-sm"><option value="">— Any —</option><?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>"><?= hrmV2E($b['name']) ?></option><?php endforeach; ?></select></div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-8"><label class="form-label small fw-semibold">IP Address</label><input type="text" name="ip_address" class="form-control form-control-sm" placeholder="192.168.1.201"></div>
                                <div class="col-4"><label class="form-label small fw-semibold">Port</label><input type="number" name="port" class="form-control form-control-sm" value="4370"></div>
                            </div>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Register Device</button>
                        </form>
                        <div class="alert alert-light border mt-3 mb-0 small">
                            <strong>Push Endpoint:</strong><br>
                            <code>POST <?= hrmV2E($base_url) ?>/api/hrm-v2/biometric/push</code><br>
                            JSON: <code>{"serial_number","push_token","employee_code","punch_time"}</code>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Registered Biometric Devices</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead class="table-light"><tr><th>Device</th><th>Serial / IP</th><th>Branch</th><th>Push Token</th><th>Last Sync</th><th></th></tr></thead>
                            <tbody>
                                <?php if (empty($devices)): ?><tr><td colspan="6" class="text-center text-muted py-4">No biometric devices registered yet.</td></tr><?php endif; ?>
                                <?php foreach ($devices as $d): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($d['device_name']) ?> <span class="badge bg-light text-dark border"><?= hrmV2E($d['device_type']) ?></span></td>
                                        <td><?= hrmV2E($d['serial_number']) ?><div class="text-muted"><?= hrmV2E($d['ip_address']) ?>:<?= (int) $d['port'] ?></div></td>
                                        <td><?= hrmV2E($d['branch_name'] ?: '—') ?></td>
                                        <td><code class="small"><?= hrmV2E($d['push_token']) ?></code></td>
                                        <td><?= hrmV2DateTime($d['last_sync_at']) ?></td>
                                        <td>
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/device/delete" onsubmit="return confirm('Delete device?')">
                                                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn btn-xs btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'leaves'): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                <span class="fw-bold small">2-Tier Leave Approval Queue</span>
                <input type="text" class="form-control form-control-sm" style="max-width:250px;" placeholder="Search..." oninput="hrmV2FilterTable(this,'leaveTbl')">
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0" id="leaveTbl">
                    <thead class="table-light"><tr><th>Employee</th><th>Type &amp; Period</th><th>Reason</th><th>Status</th><th>Approval Trail</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($leaves)): ?><tr><td colspan="6" class="text-center text-muted py-4">No leave applications found.</td></tr><?php endif; ?>
                        <?php foreach ($leaves as $l): ?>
                            <tr>
                                <td class="fw-semibold small"><?= hrmV2E($l['full_name']) ?></td>
                                <td class="small"><?= hrmV2E($l['leave_type_name']) ?> (<?= hrmV2E($l['requested_days']) ?>d)<div class="text-muted"><?= hrmV2Date($l['start_date']) ?> → <?= hrmV2Date($l['end_date']) ?></div></td>
                                <td class="small">
                                    <?= hrmV2E($l['reason'] ?: '—') ?>
                                    <?php if (!empty($l['attachment_path'])):
                                        $lAttHref = preg_match('#^https?://#i', (string) $l['attachment_path']) ? $l['attachment_path'] : ($base_url . '/' . ltrim((string) $l['attachment_path'], '/'));
                                    ?>
                                        <div><a href="<?= hrmV2E($lAttHref) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= hrmV2StatusBadge($l['approval_status'] ?: 'Pending') ?></td>
                                <td><?= hrmV2RenderApprovalTrail([
                                    ['stage' => 'Supervisor', 'status' => $l['supervisor_status'], 'actor' => $l['supervisor_name_snapshot'] ?? '', 'acted_at' => $l['supervisor_approved_at'] ?? null, 'remarks' => $l['supervisor_remarks'] ?? ''],
                                    ['stage' => 'HR Final', 'status' => $l['hr_status'], 'actor' => $l['hr_name_snapshot'] ?? '', 'acted_at' => $l['hr_approved_at'] ?? null, 'remarks' => $l['hr_remarks'] ?? ''],
                                ], 'lv_' . $l['id']) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if (strtolower($l['approval_status'] ?? 'pending') === 'pending'): ?>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/leave-action" class="d-inline">
                                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Approved">
                                            <button class="btn btn-xs btn-success py-0 px-2">Approve</button>
                                        </form>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/leave-action" class="d-inline">
                                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Rejected">
                                            <button class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'lates'): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 fw-bold small">Late Excuse Approval Queue</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Employee</th><th>Date</th><th>Reason</th><th>Status</th><th>Approval Trail</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($lates)): ?><tr><td colspan="6" class="text-center text-muted py-4">No late excuse requests found.</td></tr><?php endif; ?>
                        <?php foreach ($lates as $la): ?>
                            <tr>
                                <td class="fw-semibold small"><?= hrmV2E($la['full_name']) ?></td>
                                <td class="small"><?= hrmV2Date($la['attendance_date']) ?></td>
                                <td class="small">
                                    <?= hrmV2E($la['reason_type']) ?>: <?= hrmV2E($la['reason_description']) ?>
                                    <?php if (!empty($la['attachment_path'])): ?>
                                        <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($la['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= hrmV2StatusBadge($la['approval_status'] ?: 'Pending') ?></td>
                                <td><?= hrmV2RenderApprovalTrail([
                                    ['stage' => 'Supervisor', 'status' => $la['supervisor_status'], 'actor' => $la['supervisor_name_snapshot'] ?? '', 'acted_at' => $la['supervisor_approved_at'] ?? null],
                                    ['stage' => 'HR Final', 'status' => $la['hr_status'], 'actor' => $la['hr_name_snapshot'] ?? '', 'acted_at' => $la['hr_approved_at'] ?? null],
                                ], 'la_' . $la['id']) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if (strtolower($la['approval_status'] ?? 'pending') === 'pending'): ?>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/late-action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $la['id'] ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-success py-0 px-2">Approve</button></form>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/late-action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $la['id'] ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Rejected"><button class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button></form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'manuals'): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 fw-bold small">Manual Attendance Correction Requests</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Employee</th><th>Date &amp; Times</th><th>Reason</th><th>Status</th><th>Approval Trail</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($manuals)): ?><tr><td colspan="6" class="text-center text-muted py-4">No manual correction requests found.</td></tr><?php endif; ?>
                        <?php foreach ($manuals as $m): ?>
                            <tr>
                                <td class="fw-semibold small"><?= hrmV2E($m['full_name']) ?></td>
                                <td class="small"><?= hrmV2Date($m['attendance_date']) ?><div class="text-muted"><?= hrmV2E($m['requested_in_time']) ?> – <?= hrmV2E($m['requested_out_time']) ?></div></td>
                                <td class="small">
                                    <?= hrmV2E($m['reason']) ?>
                                    <?php if (!empty($m['attachment_path'])): ?>
                                        <div><a href="<?= $base_url . '/' . hrmV2E(ltrim($m['attachment_path'], '/')) ?>" target="_blank" class="badge bg-light text-success border border-success text-decoration-none mt-1"><i class="fa-solid fa-paperclip me-1"></i>View Attachment</a></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= hrmV2StatusBadge($m['final_status']) ?></td>
                                <td><?= hrmV2RenderApprovalTrail([
                                    ['stage' => 'Supervisor', 'status' => $m['supervisor_status'], 'actor' => $m['supervisor_name_snapshot'] ?? '', 'acted_at' => $m['supervisor_at'] ?? null],
                                    ['stage' => 'HR Final', 'status' => $m['hr_status'], 'actor' => $m['hr_name_snapshot'] ?? '', 'acted_at' => $m['hr_at'] ?? null],
                                ], 'mn_' . $m['id']) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($m['final_status'] === 'Pending'): ?>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/manual-action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-success py-0 px-2">Approve</button></form>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/manual-action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Rejected"><button class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button></form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'balances'): ?>
        <?php
        $ltList = $leaveTypes ?? [];
        $curYr  = (int) date('Y');
        // Map existing balances by empId -> leaveTypeId for instant JS preload
        $balJsonMap = [];
        foreach ($balances as $b) {
            $balJsonMap[(int) $b['employee_id']][(int) $b['leave_type_id']] = [
                'alloc' => (float) ($b['allocated_days'] ?? $b['total_days'] ?? 0),
                'used'  => (float) ($b['used_days'] ?? 0),
                'rem'   => (float) ($b['remaining_days'] ?? 0),
            ];
        }
        ?>
        <!-- HR Head / HR Executive Custom Leave Quota & Mid-Year Pro-Rata Editor -->
        <div class="card border-0 shadow-sm mb-3" style="border-left:4px solid #0f6b43 !important;">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-bold small text-success"><i class="fa-solid fa-sliders me-1"></i>Set / Edit Individual Employee Leave Quota (Mid-Year Pro-Rata or Custom)</span>
                    <div class="text-muted" style="font-size:11px;">Select any employee to auto-calculate pro-rata leave days based on their Joining Date, or manually adjust any Leave Type's Allocated / Used days.</div>
                </div>
                <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/balance-init" class="d-inline">
                    <input type="hidden" name="leave_year" value="<?= $curYr ?>">
                    <input type="hidden" name="pro_rata" value="1">
                    <button class="btn btn-sm btn-outline-success fw-semibold" title="Initialize missing leave rows for all employees with mid-year pro-rata">
                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Sync Missing <?= $curYr ?> (Pro-Rata)
                    </button>
                </form>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/balance-save" id="v2QuotaForm">
                    <input type="hidden" name="redirect_to" value="hrm-v2/attendance?tab=balances">
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold mb-1">Select Employee *</label>
                            <select name="employee_id" id="v2QuotaEmp" class="form-select form-select-sm" required onchange="v2LoadEmpQuota()">
                                <option value="">— Select Employee —</option>
                                <?php foreach ($employees as $em): ?>
                                    <option value="<?= (int) $em['id'] ?>" data-join="<?= hrmV2E($em['joining_date'] ?? '') ?>">
                                        <?= hrmV2E($em['full_name']) ?> (<?= hrmV2E($em['employee_id'] ?: ('#' . $em['id'])) ?>)<?= !empty($em['joining_date']) && $em['joining_date'] !== '0000-00-00' ? ' — Joined: ' . date('d M Y', strtotime($em['joining_date'])) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">Leave Year</label>
                            <input type="number" name="leave_year" id="v2QuotaYear" class="form-control form-control-sm" value="<?= $curYr ?>" min="2020" max="2035">
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-sm btn-warning text-dark w-100 fw-semibold" onclick="v2CalcProRata()">
                                <i class="fa-solid fa-calculator me-1"></i>Auto Pro-Rata (Joining Date)
                            </button>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;">
                                <i class="fa-solid fa-check me-1"></i>Save Quota
                            </button>
                        </div>
                    </div>

                    <div id="v2ProRataNote" class="alert alert-info py-1 px-2 small mb-2 d-none"></div>

                    <div class="row g-2">
                        <?php foreach ($ltList as $lt): $ltId = (int) $lt['id']; ?>
                            <div class="col-md-4 col-lg">
                                <div class="p-2 rounded border bg-light h-100">
                                    <div class="fw-bold small text-dark mb-1"><?= hrmV2E($lt['name']) ?></div>
                                    <div class="text-muted mb-2" style="font-size:10.5px;">Full Year Policy: <?= (int) $lt['total_days'] ?>d</div>
                                    <div class="row g-1">
                                        <div class="col-6">
                                            <label class="form-label mb-0 text-muted" style="font-size:10px;">Allocated</label>
                                            <input type="number" step="0.5" min="0"
                                                   name="balances[<?= $ltId ?>][allocated_days]"
                                                   id="q_alloc_<?= $ltId ?>"
                                                   data-lt-id="<?= $ltId ?>"
                                                   data-annual="<?= (int) $lt['total_days'] ?>"
                                                   data-paid="<?= (int) ($lt['is_paid'] ?? 1) ?>"
                                                   class="form-control form-control-sm v2-q-alloc"
                                                   value="<?= (int) $lt['total_days'] ?>"
                                                   oninput="v2RecalcRem(<?= $ltId ?>)">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label mb-0 text-muted" style="font-size:10px;">Used</label>
                                            <input type="number" step="0.5" min="0"
                                                   name="balances[<?= $ltId ?>][used_days]"
                                                   id="q_used_<?= $ltId ?>"
                                                   class="form-control form-control-sm"
                                                   value="0"
                                                   oninput="v2RecalcRem(<?= $ltId ?>)">
                                        </div>
                                    </div>
                                    <div class="small mt-1 text-success fw-bold">Remaining: <span id="q_rem_<?= $ltId ?>"><?= (int) $lt['total_days'] ?></span>d</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Employee Leave Balances Master Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold small">Employee Leave Balances (<?= count($balances) ?> rows shown)</span>
                <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search employee, ID, leave type..." oninput="hrmV2FilterTable(this,'balTbl')">
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small" id="balTbl">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Joining Date</th>
                            <th>Leave Type</th>
                            <th class="text-center">Allocated</th>
                            <th class="text-center">Used</th>
                            <th class="text-center">Remaining</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($balances as $b): ?>
                            <tr>
                                <td class="fw-semibold"><?= hrmV2E($b['full_name']) ?> <span class="text-muted">(<?= hrmV2E($b['emp_code']) ?>)</span></td>
                                <td class="text-muted text-nowrap"><?= !empty($b['joining_date']) && $b['joining_date'] !== '0000-00-00' ? hrmV2Date($b['joining_date']) : '—' ?></td>
                                <td><?= hrmV2E($b['leave_type_name']) ?></td>
                                <td class="text-center"><?= hrmV2E($b['allocated_days'] ?? $b['total_days']) ?></td>
                                <td class="text-center"><?= hrmV2E($b['used_days'] ?? 0) ?></td>
                                <td class="text-center fw-bold text-success"><?= hrmV2E($b['remaining_days']) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-xs btn-outline-success py-0 px-2"
                                            onclick="v2PickEmpForQuota(<?= (int) $b['employee_id'] ?>)">
                                        <i class="fa-solid fa-pen me-1"></i>Edit Quota
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <script>
        const v2BalMap = <?= json_encode($balJsonMap) ?>;
        function v2RecalcRem(ltId) {
            const a = parseFloat(document.getElementById('q_alloc_' + ltId)?.value || '0') || 0;
            const u = parseFloat(document.getElementById('q_used_' + ltId)?.value || '0') || 0;
            const el = document.getElementById('q_rem_' + ltId);
            if (el) el.textContent = Math.max(0, a - u).toFixed(1).replace(/\.0$/, '');
        }
        function v2LoadEmpQuota() {
            const sel = document.getElementById('v2QuotaEmp');
            const eid = sel ? sel.value : '';
            const map = (eid && v2BalMap[eid]) ? v2BalMap[eid] : null;
            document.querySelectorAll('.v2-q-alloc').forEach(inp => {
                const ltId = inp.getAttribute('data-lt-id');
                const annual = parseFloat(inp.getAttribute('data-annual') || '0');
                const uInp = document.getElementById('q_used_' + ltId);
                if (map && map[ltId]) {
                    inp.value = map[ltId].alloc;
                    if (uInp) uInp.value = map[ltId].used;
                } else {
                    inp.value = annual;
                    if (uInp) uInp.value = 0;
                }
                v2RecalcRem(ltId);
            });
            const note = document.getElementById('v2ProRataNote');
            if (note) note.classList.add('d-none');
        }
        function v2PickEmpForQuota(empId) {
            const sel = document.getElementById('v2QuotaEmp');
            if (sel) {
                sel.value = String(empId);
                if (window.jQuery && jQuery(sel).data('select2')) {
                    jQuery(sel).trigger('change');
                } else {
                    v2LoadEmpQuota();
                }
                sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
        function v2CalcProRata() {
            const sel = document.getElementById('v2QuotaEmp');
            if (!sel || !sel.value) { alert('Please select an employee first.'); return; }
            const opt = sel.options[sel.selectedIndex];
            const joinDate = opt ? (opt.getAttribute('data-join') || '') : '';
            const yr = parseInt(document.getElementById('v2QuotaYear')?.value || '<?= $curYr ?>', 10);
            let remMonths = 12;
            let msg = 'Joined prior to ' + yr + ' (or no joining date) — Full 12/12 months (100%) annual quota applied.';
            if (joinDate && /^\d{4}-\d{2}-\d{2}$/.test(joinDate)) {
                const parts = joinDate.split('-').map(Number);
                if (parts[0] === yr) {
                    remMonths = Math.max(1, 13 - parts[1]);
                    msg = 'Joined on ' + joinDate + ' → ' + remMonths + ' of 12 months remaining in ' + yr + ' (' + Math.round((remMonths / 12) * 100) + '% Pro-Rata applied). You can still fine-tune any field before saving.';
                } else if (parts[0] > yr) {
                    remMonths = 0;
                    msg = 'Joining date (' + joinDate + ') is after ' + yr + ' — Pro-Rata = 0 days.';
                }
            }
            document.querySelectorAll('.v2-q-alloc').forEach(inp => {
                const ltId = inp.getAttribute('data-lt-id');
                const annual = parseFloat(inp.getAttribute('data-annual') || '0');
                const paid = inp.getAttribute('data-paid') === '1';
                inp.value = (paid && annual > 0) ? Math.round((annual * remMonths) / 12) : 0;
                v2RecalcRem(ltId);
            });
            const note = document.getElementById('v2ProRataNote');
            if (note) {
                note.innerHTML = '<i class="fa-solid fa-calculator me-1"></i>' + msg;
                note.classList.remove('d-none');
            }
        }
        </script>
    <?php endif; ?>
</div>
