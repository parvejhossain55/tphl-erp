<?php
$pendingHelpdesk = $pendingHelpdesk ?? [];
$totalPending = count($pendingLeaves) + count($pendingLates) + count($pendingManual) + count($pendingAdv) + count($pendingApp) + count($pendingReq) + count($pendingHelpdesk);
$v2Title = 'Centralized HR Approval Hub';
$v2Subtitle = 'Single command queue for all pending Leave, Late, Manual Attendance, Advance Salary, Manpower Requisition, Appraisal, and Open Help Desk tickets.';
$v2Badge = $totalPending . ' Pending Items';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="row g-2 mb-3">
        <div class="col-6 col-md"><div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Leaves</div><h4 class="fw-bold mb-0"><?= count($pendingLeaves) ?></h4></div></div></div>
        <div class="col-6 col-md"><div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Late Excuses</div><h4 class="fw-bold mb-0"><?= count($pendingLates) ?></h4></div></div></div>
        <div class="col-6 col-md"><div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Manual Punch</div><h4 class="fw-bold mb-0"><?= count($pendingManual) ?></h4></div></div></div>
        <div class="col-6 col-md"><div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Advance Salary</div><h4 class="fw-bold mb-0"><?= count($pendingAdv) ?></h4></div></div></div>
        <div class="col-6 col-md"><div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Appraisals</div><h4 class="fw-bold mb-0"><?= count($pendingApp) ?></h4></div></div></div>
        <div class="col-6 col-md"><div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Requisitions</div><h4 class="fw-bold mb-0"><?= count($pendingReq) ?></h4></div></div></div>
        <div class="col-6 col-md"><div class="card border-0 shadow-sm"><div class="card-body py-2"><div class="small text-muted">Help Desk</div><h4 class="fw-bold mb-0 text-success"><?= count($pendingHelpdesk) ?></h4></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold small">Unified Pending HR Queue</span>
            <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search module, employee, reason..." oninput="hrmV2FilterTable(this,'hubTbl')">
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small" id="hubTbl">
                <thead class="table-light"><tr><th>Module</th><th>Employee / Title</th><th>Summary</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    <?php if ($totalPending === 0): ?><tr><td colspan="5" class="text-center text-muted py-5"><i class="fa-solid fa-circle-check text-success fs-4 d-block mb-2"></i>All caught up! Zero pending HR approvals right now.</td></tr><?php endif; ?>
                    <?php foreach ($pendingLeaves as $l): ?>
                        <tr>
                            <td><span class="badge bg-primary-subtle text-primary">Leave</span></td>
                            <td class="fw-semibold"><?= hrmV2E($l['full_name']) ?></td>
                            <td><?= hrmV2E($l['type_name']) ?> (<?= hrmV2E($l['requested_days']) ?>d) &bull; <?= hrmV2Date($l['start_date']) ?> → <?= hrmV2Date($l['end_date']) ?></td>
                            <td><?= hrmV2StatusBadge('Pending') ?></td>
                            <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/attendance?tab=leaves" class="btn btn-xs btn-outline-success py-0 px-2">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($pendingLates as $la): ?>
                        <tr>
                            <td><span class="badge bg-warning text-dark">Late Excuse</span></td>
                            <td class="fw-semibold"><?= hrmV2E($la['full_name']) ?></td>
                            <td><?= hrmV2Date($la['attendance_date']) ?> &bull; <?= hrmV2E($la['reason_type']) ?></td>
                            <td><?= hrmV2StatusBadge('Pending') ?></td>
                            <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/attendance?tab=lates" class="btn btn-xs btn-outline-success py-0 px-2">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($pendingManual as $m): ?>
                        <tr>
                            <td><span class="badge bg-info text-dark">Manual Punch</span></td>
                            <td class="fw-semibold"><?= hrmV2E($m['full_name']) ?></td>
                            <td><?= hrmV2Date($m['attendance_date']) ?> (<?= hrmV2E($m['requested_in_time']) ?> - <?= hrmV2E($m['requested_out_time']) ?>)</td>
                            <td><?= hrmV2StatusBadge('Pending') ?></td>
                            <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/attendance?tab=manuals" class="btn btn-xs btn-outline-success py-0 px-2">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($pendingAdv as $a): ?>
                        <tr>
                            <td><span class="badge bg-secondary">Advance Salary</span></td>
                            <td class="fw-semibold"><?= hrmV2E($a['full_name']) ?></td>
                            <td><?= hrmV2Money($a['amount'], $canViewSalary) ?> &bull; <?= hrmV2E($a['reason']) ?></td>
                            <td><?= hrmV2StatusBadge('Pending') ?></td>
                            <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/advance-salary" class="btn btn-xs btn-outline-success py-0 px-2">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($pendingApp as $ap): ?>
                        <tr>
                            <td><span class="badge bg-success-subtle text-success">Appraisal</span></td>
                            <td class="fw-semibold"><?= hrmV2E($ap['full_name']) ?></td>
                            <td><?= hrmV2E($ap['action_type']) ?> (<?= hrmV2E($ap['review_cycle']) ?>)</td>
                            <td><?= hrmV2StatusBadge('Pending') ?></td>
                            <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/appraisals" class="btn btn-xs btn-outline-success py-0 px-2">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($pendingReq as $rq): ?>
                        <tr>
                            <td><span class="badge bg-dark">Manpower Req</span></td>
                            <td class="fw-semibold"><?= hrmV2E($rq['job_title']) ?></td>
                            <td><?= hrmV2E($rq['dept_name']) ?> &bull; <?= (int) $rq['no_of_vacancies'] ?> vacancies</td>
                            <td><?= hrmV2StatusBadge('Pending') ?></td>
                            <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/recruitment?tab=requisitions" class="btn btn-xs btn-outline-success py-0 px-2">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($pendingHelpdesk as $hd): ?>
                        <tr>
                            <td><span class="badge bg-success text-white">Help Desk</span></td>
                            <td class="fw-semibold"><?= hrmV2E($hd['full_name']) ?> <span class="text-muted">(<?= hrmV2E($hd['ticket_no']) ?>)</span></td>
                            <td><?= hrmV2E($hd['category']) ?> &bull; <?= hrmV2E($hd['subject']) ?> <span class="badge bg-light text-dark border ms-1"><?= hrmV2E($hd['priority']) ?></span></td>
                            <td><?= hrmV2StatusBadge($hd['status']) ?></td>
                            <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/helpdesk?ticket_id=<?= (int) $hd['id'] ?>" class="btn btn-xs btn-outline-success py-0 px-2">Open Ticket</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
