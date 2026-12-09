<?php
$v2Title = 'Increment & Promotion Appraisal System';
$v2Subtitle = 'KPI criteria evaluation scoring, Supervisor → HR → Management multi-stage approvals, and 1-click salary/designation revision.';
$v2Badge = count($appraisals) . ' Appraisals';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="row ">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-2 fw-bold small"><i class="fa-solid fa-arrow-trend-up text-success me-1"></i>New Increment / Promotion Proposal</div>
                <div class="card-body">
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/appraisals/save">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Employee *</label>
                            <select name="employee_id" class="form-select form-select-sm" required>
                                <option value="">Select Employee...</option>
                                <?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= hrmV2E($e['full_name']) ?> (<?= hrmV2E($e['employee_id']) ?>)</option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small fw-semibold">Review Cycle</label><input type="text" name="review_cycle" class="form-control form-control-sm" value="Annual <?= date('Y') ?>"></div>
                            <div class="col-6"><label class="form-label small fw-semibold">Action Type</label><select name="action_type" class="form-select form-select-sm"><option>Increment</option><option>Promotion</option><option>Increment &amp; Promotion</option></select></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small fw-semibold">Proposed Designation</label><select name="proposed_designation_id" class="form-select form-select-sm"><option value="">Keep Current</option><?php foreach ($designations as $dg): ?><option value="<?= (int) $dg['id'] ?>"><?= hrmV2E($dg['name']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-6"><label class="form-label small fw-semibold">Effective Date</label><input type="date" name="effective_date" class="form-control form-control-sm" value="<?= date('Y-m-01', strtotime('+1 month')) ?>"></div>
                        </div>
                        <?php if ($canViewSalary): ?>
                            <div class="mb-2"><label class="form-label small fw-semibold">Proposed Increment Amount (TK.)</label><input type="number" step="0.01" name="increment_amount" class="form-control form-control-sm" value="0"></div>
                        <?php endif; ?>
                        <div class="border rounded p-2 mb-2 bg-light">
                            <div class="small fw-bold mb-2">Evaluation Criteria Scoring</div>
                            <?php foreach ($criteria as $cr): ?>
                                <div class="d-flex justify-content-between align-items-center mb-1 small">
                                    <span><?= hrmV2E($cr['title']) ?> (Max <?= (int) $cr['max_score'] ?>)</span>
                                    <input type="number" name="scores[<?= (int) $cr['id'] ?>]" min="0" max="<?= (int) $cr['max_score'] ?>" step="0.5" value="<?= (int) ($cr['max_score'] - 2) ?>" class="form-control form-control-sm" style="width:70px;">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mb-3"><label class="form-label small fw-semibold">Justification *</label><textarea name="justification" rows="2" class="form-control form-control-sm" required></textarea></div>
                        <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Submit Proposal</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-bold small">Appraisal &amp; Increment Approval Board</span>
                    <input type="text" class="form-control form-control-sm" style="max-width:220px;" placeholder="Search..." oninput="hrmV2FilterTable(this,'appTbl')">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small" id="appTbl">
                        <thead class="table-light"><tr><th>Employee</th><th>Type / Score</th><th>Increment</th><th>Status</th><th>Audit Trail</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            <?php if (empty($appraisals)): ?><tr><td colspan="6" class="text-center text-muted py-4">No appraisal proposals submitted yet.</td></tr><?php endif; ?>
                            <?php foreach ($appraisals as $a): ?>
                                <tr>
                                    <td class="fw-semibold"><?= hrmV2E($a['full_name']) ?><div class="text-muted" style="font-size:11px;"><?= hrmV2E($a['dept_name']) ?> &bull; <?= hrmV2E($a['review_cycle']) ?></div></td>
                                    <td><?= hrmV2E($a['action_type']) ?><div class="text-success fw-semibold"><?= hrmV2E($a['total_score']) ?> / <?= hrmV2E($a['max_possible_score']) ?></div></td>
                                    <td class="fw-semibold"><?= hrmV2Money($a['increment_amount'], $canViewSalary) ?></td>
                                    <td><?= hrmV2StatusBadge($a['final_status']) ?></td>
                                    <td><?= hrmV2RenderApprovalTrail([
                                        ['stage' => 'Supervisor', 'status' => $a['supervisor_status'], 'actor' => $a['supervisor_name_snapshot'] ?? '', 'acted_at' => $a['supervisor_at'] ?? null],
                                        ['stage' => 'HR Review', 'status' => $a['hr_status'], 'actor' => $a['hr_name_snapshot'] ?? '', 'acted_at' => $a['hr_at'] ?? null],
                                        ['stage' => 'Management', 'status' => $a['mgmt_status'], 'actor' => $a['mgmt_name_snapshot'] ?? '', 'acted_at' => $a['mgmt_at'] ?? null],
                                    ], 'ap_' . $a['id']) ?></td>
                                    <td class="text-end text-nowrap">
                                        <?php if ($a['hr_status'] === 'Pending'): ?>
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/appraisals/action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-outline-success py-0 px-2">HR OK</button></form>
                                        <?php endif; ?>
                                        <?php if ($a['mgmt_status'] === 'Pending'): ?>
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/appraisals/action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="stage" value="mgmt"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-success py-0 px-2">Mgmt Approve</button></form>
                                        <?php endif; ?>
                                        <?php if ($a['final_status'] === 'Approved' && empty($a['applied_to_profile'])): ?>
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/appraisals/action" class="d-inline" onsubmit="return confirm('Apply new salary & designation to employee profile?')"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="stage" value="apply"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-dark py-0 px-2">Apply Now</button></form>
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
</div>
