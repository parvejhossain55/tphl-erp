<?php
$v2Title = 'Advance Salary — Self-Service & Approval Queue';
$v2Subtitle = 'Apply for salary advance with installment schedule; HR, Management, and Accounts approve and disburse with full audit trail.';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="row  mb-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 fw-bold small"><i class="fa-solid fa-hand-holding-dollar text-success me-1"></i>Apply for Advance Salary (Self)</div>
                <div class="card-body">
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/advance-salary/apply">
                        <div class="mb-2"><label class="form-label small fw-semibold">Requested Amount (TK.) *</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required min="100"></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small fw-semibold">Installment Months</label><input type="number" name="deduction_months" class="form-control form-control-sm" value="3" min="1" max="24"></div>
                            <div class="col-6"><label class="form-label small fw-semibold">Start Month</label><input type="month" name="deduction_start_month" class="form-control form-control-sm" value="<?= date('Y-m') ?>"></div>
                        </div>
                        <div class="mb-3"><label class="form-label small fw-semibold">Reason *</label><textarea name="reason" rows="2" class="form-control form-control-sm" required placeholder="Medical, family emergency, housing..."></textarea></div>
                        <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Submit Request</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 fw-bold small">My Advance Salary Requests</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead class="table-light"><tr><th>Date</th><th class="text-end">Amount</th><th>Installments</th><th>Reason</th><th>Status</th><th>Audit Trail</th></tr></thead>
                        <tbody>
                            <?php if (empty($myAdvances)): ?><tr><td colspan="6" class="text-center text-muted py-4">No advance salary requests yet.</td></tr><?php endif; ?>
                            <?php foreach ($myAdvances as $a): ?>
                                <tr>
                                    <td><?= hrmV2Date($a['request_date']) ?></td>
                                    <td class="text-end fw-semibold"><?= hrmV2Money($a['amount'], true) ?></td>
                                    <td><?= (int) $a['deduction_months'] ?> mo (<?= hrmV2Money($a['installment_amount'] ?: ($a['amount'] / max(1, (int) $a['deduction_months'])), true) ?>/mo)</td>
                                    <td><?= hrmV2E($a['reason']) ?></td>
                                    <td><?= hrmV2StatusBadge($a['status'] ?: 'Pending') ?></td>
                                    <td><?= hrmV2RenderApprovalTrail([
                                        ['stage' => 'HR', 'status' => $a['hr_status'], 'actor' => $a['hr_name_snapshot'] ?? '', 'acted_at' => $a['hr_at'] ?? null],
                                        ['stage' => 'Management', 'status' => $a['mgmt_status'], 'actor' => $a['mgmt_name_snapshot'] ?? '', 'acted_at' => $a['mgmt_at'] ?? null],
                                        ['stage' => 'Disbursed', 'status' => 'Paid', 'actor' => $a['disbursed_name_snapshot'] ?? '', 'acted_at' => $a['disbursed_at'] ?? null],
                                    ], 'ma_' . $a['id']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php if ($canManage): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                <span class="fw-bold small">All Employee Advance Salary Requests (Admin / HR / Accounts Queue)</span>
                <input type="text" class="form-control form-control-sm" style="max-width:250px;" placeholder="Search..." oninput="hrmV2FilterTable(this,'allAdvTbl')">
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small" id="allAdvTbl">
                    <thead class="table-light"><tr><th>Employee</th><th class="text-end">Amount</th><th>Reason</th><th>Status</th><th>Approval Trail</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($allAdvances as $a): ?>
                            <tr>
                                <td class="fw-semibold"><?= hrmV2E($a['full_name']) ?><div class="text-muted" style="font-size:11px;"><?= hrmV2E($a['dept_name']) ?></div></td>
                                <td class="text-end fw-semibold"><?= hrmV2Money($a['amount'], true) ?></td>
                                <td><?= hrmV2E($a['reason']) ?></td>
                                <td><?= hrmV2StatusBadge($a['status'] ?: 'Pending') ?></td>
                                <td><?= hrmV2RenderApprovalTrail([
                                    ['stage' => 'HR', 'status' => $a['hr_status'], 'actor' => $a['hr_name_snapshot'] ?? '', 'acted_at' => $a['hr_at'] ?? null],
                                    ['stage' => 'Management', 'status' => $a['mgmt_status'], 'actor' => $a['mgmt_name_snapshot'] ?? '', 'acted_at' => $a['mgmt_at'] ?? null],
                                    ['stage' => 'Disbursed', 'status' => 'Paid', 'actor' => $a['disbursed_name_snapshot'] ?? '', 'acted_at' => $a['disbursed_at'] ?? null],
                                ], 'aa_' . $a['id']) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if (strtolower($a['hr_status'] ?? 'pending') === 'pending'): ?>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/advance-salary/action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-outline-success py-0 px-2">HR OK</button></form>
                                    <?php endif; ?>
                                    <?php if (strtolower($a['mgmt_status'] ?? 'pending') === 'pending'): ?>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/advance-salary/action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="stage" value="mgmt"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-success py-0 px-2">Approve</button></form>
                                    <?php endif; ?>
                                    <?php if (strtolower($a['status'] ?? '') !== 'disbursed'): ?>
                                        <form method="POST" action="<?= $base_url ?>/hrm-v2/advance-salary/action" class="d-inline"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="stage" value="disburse"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-dark py-0 px-2">Disburse</button></form>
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
