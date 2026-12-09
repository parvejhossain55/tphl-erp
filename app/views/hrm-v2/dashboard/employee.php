<?php
/**
 * HRM V2 — Employee Dashboard (Matches V1 emp-dashboard.php UI + Custom From->To Date Range + Quick HRM V2 Actions)
 */
$hour      = (int) date('H');
$greeting  = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) ($employee['full_name'] ?? $me['full_name'] ?? 'Employee')))[0];
$circumference = 188.5;
$offset = $circumference - ($circumference * ($attendancePct ?? 0) / 100);
?>
<div class="app__slide-wrapper">
    <!-- Greeting & Date Range Filter -->
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
        <div class="section-header mb-0">
            <div class="section-title"><?= $greeting ?>, <?= hrmV2E($firstName) ?></div>
            <div class="section-sub">Your personal HRM V2 summary (<?= hrmV2Date($fromDate) ?> to <?= hrmV2Date($toDate) ?>)</div>
        </div>
        <form method="GET" action="<?= $base_url ?>/hrm-v2/employee-dashboard" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label class="form-label mb-0 text-muted fs-11">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="<?= hrmV2E($fromDate) ?>">
            </div>
            <div>
                <label class="form-label mb-0 text-muted fs-11">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="<?= hrmV2E($toDate) ?>">
            </div>
            <button type="submit" class="btn btn-sm text-white px-3" style="background:#0f6b43;">Apply</button>
        </form>
    </div>

    <!-- Quick HRM V2 Self-Service Actions Strip -->
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="<?= $base_url ?>/hrm-v2/self-service" class="btn btn-sm text-white" style="background:#0f6b43;"><i class="fa-solid fa-fingerprint me-1"></i>GPS Punch &amp; Leave Request</a>
        <a href="<?= $base_url ?>/hrm-v2/my-payslips" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-file-invoice-dollar me-1"></i>My Payslips</a>
        <a href="<?= $base_url ?>/hrm-v2/advance-salary" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-hand-holding-dollar me-1"></i>Advance Salary</a>
        <a href="<?= $base_url ?>/hrm-v2/meals" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-utensils me-1"></i>My Meals / Opt-Out</a>
        <a href="<?= $base_url ?>/hrm-v2/helpdesk" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-headset me-1"></i>HR Help Desk</a>
    </div>

    <!-- 4 ATTENDANCE STAT CARDS (Exact V1 emp-dashboard Style) -->
    <div class="row align-items-stretch mb-4 gy-3">
        <div class="col-xxl-3 col-xl-3 col-6">
            <div class="card__wrapper stat-card h-100">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon"><span class="chip badge-present"><i class="bi bi-arrow-up"></i></span></div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-10">Present Days</h6>
                        <h4 class="card__title text-success mb-0 fw-bold"><?= (int) $stats['present_days'] ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-xl-3 col-6">
            <div class="card__wrapper stat-card h-100">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon"><span class="chip badge-present"><i class="bi bi-clock-history" style="color:var(--accent4)"></i></span></div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-10">Late Arrivals</h6>
                        <span class="chip badge-late"><i class="bi bi-dot"></i> Late · <strong class="ms-1"><?= (int) $stats['late_days'] ?></strong></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-xl-3 col-6">
            <div class="card__wrapper stat-card h-100">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon"><span class="chip badge-present"><i class="bi bi-x-circle-fill" style="color:var(--accent5)"></i></span></div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-10">Absent Days</h6>
                        <span class="chip badge-absent"><?= (int) $stats['absent_days'] ?> days</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-xl-3 col-6">
            <div class="card__wrapper stat-card h-100">
                <div class="d-flex align-items-center gap-sm">
                    <div class="card__icon"><span class="chip badge-present"><i class="bi bi-umbrella-fill" style="color:var(--accent2)"></i></span></div>
                    <div class="card__title-wrap">
                        <h6 class="card__sub-title mb-10">Leave Days Taken</h6>
                        <span class="chip badge-leave"><?= (int) $stats['leave_days'] ?> days</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ATTENDANCE BREAKDOWN RING + LEAVE BALANCE (Exact V1 emp-dashboard Style) -->
    <div class="row mb-4 gy-3">
        <div class="col-lg-7">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="section-title">Attendance Performance</div>
                        <div class="section-sub"><?= hrmV2Date($fromDate) ?> to <?= hrmV2Date($toDate) ?></div>
                    </div>
                    <div class="ring-wrap">
                        <svg width="72" height="72" viewBox="0 0 72 72">
                            <circle cx="36" cy="36" r="30" fill="none" stroke="var(--border)" stroke-width="7" />
                            <circle cx="36" cy="36" r="30" fill="none" stroke="var(--accent3)" stroke-width="7"
                                stroke-dasharray="<?= $circumference ?>"
                                stroke-dashoffset="<?= $offset ?>"
                                stroke-linecap="round" />
                        </svg>
                        <div class="ring-center">
                            <div class="ring-pct" style="color:var(--accent3)"><?= (int) $attendancePct ?>%</div>
                            <div class="ring-lbl">Rate</div>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1"><span style="font-size:.78rem;color:var(--muted)">Present</span><span style="font-size:.78rem;font-weight:600;color:var(--accent3)"><?= (int) $stats['present_days'] ?> days</span></div>
                    <div class="att-bar-wrap"><div class="att-bar" style="width:<?= (int) $attendancePct ?>%;background:var(--accent3)"></div></div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1"><span style="font-size:.78rem;color:var(--muted)">Late</span><span style="font-size:.78rem;font-weight:600;color:var(--accent4)"><?= (int) $stats['late_days'] ?> days</span></div>
                    <div class="att-bar-wrap"><div class="att-bar" style="width:<?= (int) $latePct ?>%;background:var(--accent4)"></div></div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1"><span style="font-size:.78rem;color:var(--muted)">Absent</span><span style="font-size:.78rem;font-weight:600;color:var(--accent5)"><?= (int) $stats['absent_days'] ?> days</span></div>
                    <div class="att-bar-wrap"><div class="att-bar" style="width:<?= (int) $absentPct ?>%;background:var(--accent5)"></div></div>
                </div>
                <div>
                    <div class="d-flex justify-content-between mb-1"><span style="font-size:.78rem;color:var(--muted)">Leave</span><span style="font-size:.78rem;font-weight:600;color:var(--accent2)"><?= (int) $stats['leave_days'] ?> days</span></div>
                    <div class="att-bar-wrap"><div class="att-bar" style="width:<?= (int) $leavePct ?>%;background:var(--accent2)"></div></div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-title mb-0">Leave Balance</div>
                    <a href="<?= $base_url ?>/hrm-v2/self-service" class="small text-success text-decoration-none fw-semibold">+ Apply Leave</a>
                </div>
                <?php
                $accentColors = ['var(--accent3)', 'var(--accent)', 'var(--accent2)', 'var(--accent4)', 'var(--accent5)'];
                if (!empty($leaveBalances)):
                    foreach ($leaveBalances as $idx => $lb):
                        $color = $accentColors[$idx % count($accentColors)];
                ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div>
                                <div style="font-size:.78rem;font-weight:600;"><?= hrmV2E($lb['name']) ?></div>
                                <div style="font-size:.72rem;color:var(--muted)">Used <?= hrmV2E($lb['used']) ?> / Total <?= hrmV2E($lb['total_days']) ?></div>
                            </div>
                            <div class="text-end">
                                <div style="font-size:1.2rem;font-weight:700;color:<?= $color ?>;"><?= hrmV2E($lb['remaining']) ?></div>
                                <div style="font-size:.68rem;color:var(--muted)">remaining</div>
                            </div>
                        </div>
                        <div class="att-bar-wrap"><div class="att-bar" style="width:<?= (int) $lb['pct'] ?>%;background:<?= $color ?>"></div></div>
                    </div>
                <?php endforeach; else: ?>
                    <div class="text-muted small py-3">No leave balances assigned yet.</div>
                <?php endif; ?>

                <div class="mt-3 p-3 rounded-3" style="background:rgba(15,107,67,.07);border:1px solid rgba(15,107,67,.2)">
                    <div style="font-size:.75rem;color:var(--muted)">Total Leave Taken (YTD)</div>
                    <div style="font-size:1.4rem;font-weight:700;color:#0f6b43;">
                        <?= hrmV2E($totalUsed) ?> <span style="font-size:.85rem;font-weight:400;color:var(--muted)">/ <?= hrmV2E($totalAllowed) ?> days</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MY RECENT ATTENDANCE & MY REQUESTS -->
    <div class="row mb-4 gy-3">
        <div class="col-lg-7">
            <div class="stat-card h-100">
                <div class="section-title mb-2">My Daily Attendance Log</div>
                <div class="table-responsive" style="max-height:300px;overflow-y:auto;">
                    <table class="table table-sm table-hover mb-0 fs-12">
                        <thead class="table-light"><tr><th>Date</th><th>In</th><th>Out</th><th>Hours</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (empty($recentAtt)): ?><tr><td colspan="5" class="text-center text-muted py-4">No attendance records in this date range.</td></tr><?php endif; ?>
                            <?php foreach ($recentAtt as $a): ?>
                                <?php $st = !empty($a['is_holiday']) ? 'Holiday' : (!empty($a['is_offday']) ? 'Off Day' : (!empty($a['is_leave']) ? 'Leave' : (!empty($a['is_late']) ? 'Late' : (!empty($a['is_present']) ? 'Present' : 'Absent')))); ?>
                                <tr>
                                    <td class="text-nowrap"><?= hrmV2Date($a['attendance_date']) ?></td>
                                    <td class="text-success fw-semibold"><?= hrmV2E($a['first_logged_time'] ?: '—') ?></td>
                                    <td class="text-danger fw-semibold"><?= hrmV2E($a['last_logged_time'] ?: '—') ?></td>
                                    <td><?= hrmV2E($a['total_hour'] ?: '—') ?></td>
                                    <td><?= hrmV2StatusBadge($st) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="stat-card h-100">
                <div class="section-title mb-2">My Recent HR Requests</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 fs-12">
                        <thead class="table-light"><tr><th>Type</th><th>Date</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (empty($myRequests)): ?><tr><td colspan="3" class="text-center text-muted py-4">No recent leave, late, or manual requests.</td></tr><?php endif; ?>
                            <?php foreach ($myRequests as $mr): ?>
                                <tr>
                                    <td class="fw-semibold"><?= hrmV2E($mr['req_type']) ?></td>
                                    <td><?= hrmV2Date($mr['req_date']) ?></td>
                                    <td><?= hrmV2StatusBadge($mr['st'] ?: 'Pending') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MY TASKS SUMMARY -->
    <div class="row">
        <div class="col-12">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <div class="section-title">My Tasks</div>
                        <div class="section-sub"><?= (int) $taskStats['total'] ?> assigned tasks</div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <span class="chip task-status-done"><?= (int) $taskStats['done'] ?> Done</span>
                        <span class="chip task-status-prog"><?= (int) $taskStats['prog'] ?> In Progress</span>
                        <span class="chip task-status-pend"><?= (int) $taskStats['pend'] ?> Pending</span>
                    </div>
                </div>
                <div class="att-bar-wrap mb-3" style="height:10px;border-radius:8px;">
                    <div class="att-bar" style="width:<?= (int) $taskPct ?>%;background:linear-gradient(90deg,var(--accent3),var(--accent));border-radius:8px;height:100%;"></div>
                </div>
                <?php if (empty($myTasks)): ?>
                    <div class="text-center text-muted small py-2"><i class="bi bi-check2-all me-1"></i>No pending tasks right now.</div>
                <?php else: ?>
                    <div class="row g-2">
                        <?php foreach (array_slice($myTasks, 0, 6) as $t): ?>
                            <div class="col-md-4">
                                <div class="task-card">
                                    <div class="task-title"><?= hrmV2E($t['title']) ?></div>
                                    <div class="small text-muted mt-1"><?= !empty($t['deadline']) ? 'Due: ' . hrmV2Date($t['deadline']) : '' ?> &bull; <?= hrmV2E(ucfirst((string) $t['status'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
