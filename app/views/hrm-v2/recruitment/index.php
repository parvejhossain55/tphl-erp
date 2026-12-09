<?php
$v2Title = 'Recruitment Suite — Manpower, ATS, Upcoming Joining & Offer Letters';
$v2Subtitle = 'End-to-end hiring pipeline with automated Offer Letters and 1-click Smart-ID onboarding.';
$v2Tabs = [
    ['key' => 'requisitions', 'label' => 'Manpower Requisitions', 'url' => $base_url . '/hrm-v2/recruitment?tab=requisitions', 'icon' => 'fa-solid fa-people-arrows', 'active' => $tab === 'requisitions', 'count' => count($requisitions)],
    ['key' => 'jobs',         'label' => 'Job Circulars',         'url' => $base_url . '/hrm-v2/recruitment?tab=jobs',         'icon' => 'fa-solid fa-bullhorn',      'active' => $tab === 'jobs',         'count' => count($jobs)],
    ['key' => 'candidates',   'label' => 'ATS Candidates',        'url' => $base_url . '/hrm-v2/recruitment?tab=candidates',   'icon' => 'fa-solid fa-user-tie',      'active' => $tab === 'candidates',   'count' => count($candidates)],
    ['key' => 'joinings',     'label' => 'Upcoming Joinings',     'url' => $base_url . '/hrm-v2/recruitment?tab=joinings',     'icon' => 'fa-solid fa-user-check',    'active' => $tab === 'joinings',     'count' => count($joinings)],
    ['key' => 'offers',       'label' => 'Offer Letters',         'url' => $base_url . '/hrm-v2/recruitment?tab=offers',       'icon' => 'fa-solid fa-envelope-open-text','active' => $tab === 'offers',   'count' => count($offers)],
];
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <?php if ($tab === 'requisitions'): ?>
        <div class="row ">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">New Manpower Requisition</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/recruitment/req/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Job Title *</label><input type="text" name="job_title" class="form-control form-control-sm" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Department</label><select name="department_id" class="form-select form-select-sm"><option value="">—</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= hrmV2E($d['name']) ?></option><?php endforeach; ?></select></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Vacancies</label><input type="number" name="no_of_vacancies" class="form-control form-control-sm" value="1" min="1"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Type</label><select name="requirement_type" class="form-select form-select-sm"><option>New Position</option><option>Replacement</option></select></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Target Date</label><input type="date" name="to_be_filled_before" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
                            </div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Experience</label><input type="text" name="job_experience" class="form-control form-control-sm" placeholder="2-4 years"></div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Justification / JD</label><textarea name="reason" rows="2" class="form-control form-control-sm"></textarea></div>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Submit Requisition</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Manpower Requisitions</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead class="table-light"><tr><th>Job Title</th><th>Dept</th><th>Vac</th><th>Target</th><th>Status</th><th>Audit</th><th class="text-end">Action</th></tr></thead>
                            <tbody>
                                <?php if (empty($requisitions)): ?><tr><td colspan="7" class="text-center text-muted py-4">No manpower requisitions yet.</td></tr><?php endif; ?>
                                <?php foreach ($requisitions as $r): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($r['job_title']) ?><div class="text-muted" style="font-size:11px;"><?= hrmV2E($r['requirement_type']) ?></div></td>
                                        <td><?= hrmV2E($r['dept_name']) ?></td>
                                        <td><?= (int) $r['no_of_vacancies'] ?></td>
                                        <td><?= hrmV2Date($r['to_be_filled_before']) ?></td>
                                        <td><?= hrmV2StatusBadge($r['status'] ?: 'Pending') ?></td>
                                        <td><?= hrmV2RenderApprovalTrail([['stage' => 'Approval', 'status' => $r['status'], 'actor' => $r['approver_name_snapshot'] ?? '', 'acted_at' => $r['approved_at'] ?? null]], 'rq_' . $r['id']) ?></td>
                                        <td class="text-end text-nowrap">
                                            <?php if (strtolower($r['status'] ?? 'pending') === 'pending'): ?>
                                                <form method="POST" action="<?= $base_url ?>/hrm-v2/recruitment/req/action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-success py-0 px-2">Approve</button></form>
                                                <form method="POST" action="<?= $base_url ?>/hrm-v2/recruitment/req/action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="Rejected"><button class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button></form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'jobs'): ?>
        <div class="row ">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Publish ATS Job Circular</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/recruitment/job/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Job Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Department</label><select name="department_id" class="form-select form-select-sm"><option value="">—</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= hrmV2E($d['name']) ?></option><?php endforeach; ?></select></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Vacancies</label><input type="number" name="vacancies" class="form-control form-control-sm" value="1" min="1"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Type</label><select name="employment_type" class="form-select form-select-sm"><option>Full-Time</option><option>Contractual</option><option>Internship</option></select></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Deadline</label><input type="date" name="deadline" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+21 days')) ?>"></div>
                            </div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Location</label><input type="text" name="location" class="form-control form-control-sm" value="Dhaka Head Office"></div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Job Description</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Publish Circular</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Job Circulars (<?= count($jobs) ?>)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead class="table-light"><tr><th>Title</th><th>Department</th><th>Type</th><th>Location</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php if (empty($jobs)): ?><tr><td colspan="5" class="text-center text-muted py-4">No job circulars published yet.</td></tr><?php endif; ?>
                                <?php foreach ($jobs as $j): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($j['title']) ?></td>
                                        <td><?= hrmV2E($j['department_name'] ?? '—') ?></td>
                                        <td><?= hrmV2E($j['employment_type'] ?? 'Full-Time') ?></td>
                                        <td><?= hrmV2E($j['location'] ?? '—') ?></td>
                                        <td><?= hrmV2StatusBadge($j['status'] ?? 'Published') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'candidates'): ?>
        <div class="row ">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Add ATS Candidate</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/recruitment/candidate/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Candidate Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Position</label><input type="text" name="position" class="form-control form-control-sm"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Department</label><input type="text" name="department" class="form-control form-control-sm"></div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6"><label class="form-label small fw-semibold">Source</label><select name="source" class="form-select form-select-sm"><option>BDJobs</option><option>LinkedIn</option><option>Referral</option><option>Direct</option></select></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Stage</label><select name="stage" class="form-select form-select-sm"><option>Applied</option><option>Shortlisted</option><option>Interview</option><option>Offered</option><option>Hired</option></select></div>
                            </div>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Add Candidate</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small">ATS Candidates Pool (Showing latest <?= count($candidates) ?>)</span>
                        <input type="text" class="form-control form-control-sm" style="max-width:250px;" placeholder="Search candidate, phone, position..." oninput="hrmV2FilterTable(this,'atsCandTbl')">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 small" id="atsCandTbl">
                            <thead class="table-light"><tr><th>Candidate</th><th>Position / Dept</th><th>Source</th><th>Interview</th><th>Stage</th></tr></thead>
                            <tbody>
                                <?php foreach ($candidates as $c): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($c['name']) ?><div class="text-muted" style="font-size:11px;"><?= hrmV2E($c['phone']) ?></div></td>
                                        <td><?= hrmV2E($c['position']) ?><div class="text-muted" style="font-size:11px;"><?= hrmV2E($c['department']) ?></div></td>
                                        <td><?= hrmV2E($c['source'] ?: '—') ?></td>
                                        <td><?= hrmV2Date($c['interview_date']) ?></td>
                                        <td><?= hrmV2StatusBadge($c['stage'] ?: ($c['invitation_status'] ?: 'Applied')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'joinings'): ?>
        <div class="row ">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Schedule Upcoming Joining</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/recruitment/joining/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control form-control-sm" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Department</label><select name="department_id" class="form-select form-select-sm"><option value="">—</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= hrmV2E($d['name']) ?></option><?php endforeach; ?></select></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Designation</label><select name="designation_id" class="form-select form-select-sm"><option value="">—</option><?php foreach ($designations as $dg): ?><option value="<?= (int) $dg['id'] ?>"><?= hrmV2E($dg['name']) ?></option><?php endforeach; ?></select></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Branch</label><select name="office_branch_id" class="form-select form-select-sm"><option value="">—</option><?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>"><?= hrmV2E($b['name']) ?></option><?php endforeach; ?></select></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Joining Date</label><input type="date" name="expected_joining_date" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></div>
                            </div>
                            <?php if ($canViewSalary): ?>
                                <div class="mb-3"><label class="form-label small fw-semibold">Offered Gross Salary (TK.)</label><input type="number" step="0.01" name="offered_gross_salary" class="form-control form-control-sm" value="0"></div>
                            <?php endif; ?>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Add to Joining Queue</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Upcoming Joinings &amp; 1-Click Onboarding</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light"><tr><th>Candidate</th><th>Dept / Role</th><th>Joining Date</th><th>Offered Salary</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                <?php if (empty($joinings)): ?><tr><td colspan="6" class="text-center text-muted py-4">No upcoming joinings yet.</td></tr><?php endif; ?>
                                <?php foreach ($joinings as $j): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($j['full_name']) ?><div class="text-muted" style="font-size:11px;"><?= hrmV2E($j['phone']) ?></div></td>
                                        <td><?= hrmV2E($j['dept_name']) ?> / <?= hrmV2E($j['desig_name']) ?></td>
                                        <td><?= hrmV2Date($j['expected_joining_date']) ?></td>
                                        <td><?= hrmV2Money($j['offered_gross_salary'], $canViewSalary) ?></td>
                                        <td><?= hrmV2StatusBadge($j['status']) ?></td>
                                        <td class="text-end text-nowrap">
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/recruitment/offer/save" class="d-inline"><input type="hidden" name="joining_id" value="<?= (int) $j['id'] ?>"><button class="btn btn-xs btn-outline-primary py-0 px-2">Generate Offer</button></form>
                                            <?php if (empty($j['converted_employee_id'])): ?>
                                                <a href="<?= $base_url ?>/hrm-v2/recruitment/onboard/<?= (int) $j['id'] ?>" class="btn btn-xs btn-success py-0 px-2" onclick="return confirm('Convert to full Employee with Smart 10-Digit ID?')">Onboard Now</a>
                                            <?php else: ?>
                                                <a href="<?= $base_url ?>/hrm-v2/employees/view/<?= (int) $j['converted_employee_id'] ?>" class="btn btn-xs btn-outline-secondary py-0 px-2">Profile</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'offers'): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 fw-bold small">Generated Offer Letters</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light"><tr><th>Ref #</th><th>Candidate</th><th>Joining Date</th><th>Offered Salary</th><th>Status</th><th class="text-end">Print</th></tr></thead>
                    <tbody>
                        <?php if (empty($offers)): ?><tr><td colspan="6" class="text-center text-muted py-4">No offer letters generated yet. Create an Upcoming Joining first and click "Generate Offer".</td></tr><?php endif; ?>
                        <?php foreach ($offers as $o): ?>
                            <tr>
                                <td class="fw-semibold"><?= hrmV2E($o['ref_number']) ?></td>
                                <td><?= hrmV2E($o['full_name']) ?></td>
                                <td><?= hrmV2Date($o['joining_date']) ?></td>
                                <td><?= hrmV2Money($o['offered_salary'], $canViewSalary) ?></td>
                                <td><?= hrmV2StatusBadge($o['status']) ?></td>
                                <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/recruitment/offer/<?= (int) $o['id'] ?>" class="btn btn-xs btn-outline-success py-0 px-2"><i class="fa-solid fa-print me-1"></i>Print Letter</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
