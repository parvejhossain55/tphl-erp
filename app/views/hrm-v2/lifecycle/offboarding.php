<?php
$v2Title = 'Offboarding, Clearance Checklist & Final Settlement';
$v2Subtitle = 'Initiate resignations/separations, track multi-department asset & dues clearance with timestamps, print confidential settlement, and deactivate employee.';
$v2Badge = count($cases) . ' Cases';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="row  mb-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 fw-bold small"><i class="fa-solid fa-door-open text-danger me-1"></i>Initiate Offboarding Case</div>
                <div class="card-body">
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/offboarding/save">
                        <div class="mb-2"><label class="form-label small fw-semibold">Employee *</label><select name="employee_id" class="form-select form-select-sm" required><option value="">Select Employee...</option><?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= hrmV2E($e['full_name']) ?> (<?= hrmV2E($e['employee_id']) ?>)</option><?php endforeach; ?></select></div>
                        <div class="mb-2"><label class="form-label small fw-semibold">Separation Type</label><select name="separation_type" class="form-select form-select-sm"><option>Resignation</option><option>Termination</option><option>Contract End</option><option>Retirement</option></select></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small fw-semibold">Notice Date</label><input type="date" name="notice_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                            <div class="col-6"><label class="form-label small fw-semibold">Last Working Day</label><input type="date" name="last_working_day" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
                        </div>
                        <?php if ($canViewSalary): ?>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Gross Due (TK.)</label><input type="number" step="0.01" name="settlement_gross_due" class="form-control form-control-sm" value="0"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Deductions (TK.)</label><input type="number" step="0.01" name="settlement_deductions" class="form-control form-control-sm" value="0"></div>
                            </div>
                        <?php endif; ?>
                        <div class="mb-3"><label class="form-label small fw-semibold">Reason</label><textarea name="reason" rows="2" class="form-control form-control-sm"></textarea></div>
                        <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Create Case &amp; Checklist</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-2 fw-bold small">Offboarding Cases</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead class="table-light"><tr><th>Employee</th><th>Type / LWD</th><th>Clearance</th><th>Settlement Net</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            <?php if (empty($cases)): ?><tr><td colspan="6" class="text-center text-muted py-4">No offboarding cases initiated yet.</td></tr><?php endif; ?>
                            <?php foreach ($cases as $c): ?>
                                <tr class="<?= (int) $c['id'] === $selectedId ? 'table-success' : '' ?>">
                                    <td class="fw-semibold"><?= hrmV2E($c['full_name']) ?><div class="text-muted" style="font-size:11px;"><?= hrmV2E($c['dept_name']) ?></div></td>
                                    <td><?= hrmV2E($c['separation_type']) ?><div class="text-muted"><?= hrmV2Date($c['last_working_day']) ?></div></td>
                                    <td><?= hrmV2StatusBadge($c['clearance_status']) ?></td>
                                    <td class="fw-semibold"><?= hrmV2Money($c['settlement_net_payable'], $canViewSalary) ?></td>
                                    <td><?= hrmV2StatusBadge($c['final_status']) ?></td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= $base_url ?>/hrm-v2/offboarding?id=<?= (int) $c['id'] ?>" class="btn btn-xs btn-outline-primary py-0 px-2">Checklist</a>
                                        <?php if ($canViewSalary): ?>
                                            <a href="<?= $base_url ?>/hrm-v2/offboarding/settlement/<?= (int) $c['id'] ?>" class="btn btn-xs btn-outline-success py-0 px-2">Settlement</a>
                                        <?php endif; ?>
                                        <?php if ($c['final_status'] !== 'Completed'): ?>
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/offboarding/action" class="d-inline" onsubmit="return confirm('Mark employee Resigned & deactivate profile?')"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="stage" value="deactivate"><button class="btn btn-xs btn-danger py-0 px-2">Finalize Exit</button></form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if (!empty($clearances)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Departmental Clearance Checklist (Case #<?= (int) $selectedId ?>)</div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light"><tr><th>Department</th><th>Checklist Item</th><th>Status</th><th>Cleared By</th><th class="text-end">Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($clearances as $cl): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($cl['department_label']) ?></td>
                                        <td><?= hrmV2E($cl['item_title']) ?></td>
                                        <td><?= hrmV2StatusBadge($cl['status']) ?></td>
                                        <td class="small text-muted"><?= hrmV2E($cl['cleared_name_snapshot'] ?: '—') ?> <?= !empty($cl['cleared_at']) ? '<br>' . hrmV2DateTime($cl['cleared_at']) : '' ?></td>
                                        <td class="text-end">
                                            <?php if ($cl['status'] !== 'Cleared'): ?>
                                                <form method="POST" action="<?= $base_url ?>/hrm-v2/offboarding/clearance" class="d-inline">
                                                    <input type="hidden" name="clearance_id" value="<?= (int) $cl['id'] ?>">
                                                    <input type="hidden" name="offboarding_id" value="<?= (int) $selectedId ?>">
                                                    <input type="hidden" name="status" value="Cleared">
                                                    <button class="btn btn-xs btn-success py-0 px-2">Mark Cleared</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
