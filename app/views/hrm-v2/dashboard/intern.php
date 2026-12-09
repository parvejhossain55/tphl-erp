<?php
ob_start();
?>
<!-- HR Intern Support Strip (Non-Salary ATS & Upcoming Joinings Only) -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card custom-card shadow-xs border-top border-4 border-success-custom h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold" style="color:#198754;">Upcoming Joinings Queue (Non-Salary)</h6>
                <a href="<?= $base_url ?>/hrm-v2/recruitment?tab=joinings" class="btn btn-xs btn-outline-success py-0 px-2">Manage</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 fs-12">
                    <thead class="table-light"><tr><th>Candidate</th><th>Dept / Role</th><th>Joining Date</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (empty($upcomingJoinings)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No upcoming joinings scheduled.</td></tr>
                        <?php else: foreach ($upcomingJoinings as $j): ?>
                            <tr>
                                <td class="fw-semibold"><?= hrmV2E($j['full_name']) ?><div class="text-muted" style="font-size:10px;"><?= hrmV2E($j['phone']) ?></div></td>
                                <td><?= hrmV2E($j['dept_name']) ?> / <?= hrmV2E($j['desig_name']) ?></td>
                                <td class="text-nowrap"><?= hrmV2Date($j['expected_joining_date']) ?></td>
                                <td><?= hrmV2StatusBadge($j['status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card custom-card shadow-xs border-top border-4 border-success-custom h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold" style="color:#198754;">Recent ATS Recruitment Candidates</h6>
                <a href="<?= $base_url ?>/hrm-v2/recruitment?tab=candidates" class="btn btn-xs btn-outline-success py-0 px-2">Open ATS</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 fs-12">
                    <thead class="table-light"><tr><th>Candidate</th><th>Position</th><th>Department</th><th>Stage</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentCandidates as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?= hrmV2E($c['name']) ?><div class="text-muted" style="font-size:10px;"><?= hrmV2E($c['phone']) ?></div></td>
                                <td><?= hrmV2E($c['position']) ?></td>
                                <td><?= hrmV2E($c['department']) ?></td>
                                <td><?= hrmV2StatusBadge($c['stage'] ?: ($c['invitation_status'] ?: 'Applied')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php
$extraSectionHtml = ob_get_clean();
require __DIR__ . '/_v1_style_dashboard.php';
