<?php
$v2Title = 'Confidential Payroll & Payslip Workplace';
$v2Subtitle = 'Strict multi-stage role-guarded payroll workflow: HR Verify → Management Approve → Accounts Head Verify → Disburse.';
$v2Badge = count($payslips) . ' Payslips in Selected Batch';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="row  mb-3">
        <!-- Payroll Batches List -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 fw-bold small">Payroll Projects / Monthly Batches (<?= count($projects) ?>)</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead class="table-light"><tr><th>Batch Name</th><th>Period</th><th class="text-center">Slips</th><th class="text-end">Total Net</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($projects as $pr): ?>
                                <tr class="<?= (int) $pr['id'] === $projectId ? 'table-success' : '' ?>">
                                    <td class="fw-semibold"><?= hrmV2E($pr['name']) ?></td>
                                    <td class="text-nowrap"><?= hrmV2Date($pr['start_date'] ?: $pr['date']) ?> → <?= hrmV2Date($pr['end_date']) ?></td>
                                    <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $pr['slip_count'] ?></span></td>
                                    <td class="text-end fw-semibold"><?= hrmV2Money($pr['net_sum'], $canViewSalary || $canDisburse) ?></td>
                                    <td><?= hrmV2StatusBadge($pr['status'] ?: 'Active') ?></td>
                                    <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/payroll?project_id=<?= (int) $pr['id'] ?>" class="btn btn-xs btn-outline-success py-0 px-2">Open</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- New Payroll Batch -->
        <div class="col-lg-4">
            <?php if ($canManage): ?>
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-2 fw-bold small">Create New Payroll Batch</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/payroll/project/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Batch Title *</label><input type="text" name="name" class="form-control form-control-sm" required placeholder="December 2026 Payroll"></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">From Date</label><input type="date" name="start_date" class="form-control form-control-sm" value="<?= date('Y-m-01') ?>"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">To Date</label><input type="date" name="end_date" class="form-control form-control-sm" value="<?= date('Y-m-t') ?>"></div>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Cycle Type</label><select name="cycle_type" class="form-select form-select-sm"><option value="monthly">Monthly</option><option value="custom">Custom Cycle</option></select></div>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Create Payroll Batch</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Payslips Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold small">Batch Payslips &amp; Multi-Stage Approvals</span>
            <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search employee, dept, status..." oninput="hrmV2FilterTable(this,'payrollSlipsTbl')">
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small" id="payrollSlipsTbl">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th class="text-end">Gross</th>
                        <th class="text-end">Deduction</th>
                        <th class="text-end">Net Payable</th>
                        <th>HR / Mgmt / Accounts</th>
                        <th>Payment</th>
                        <th class="text-end">Stage Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payslips)): ?><tr><td colspan="7" class="text-center text-muted py-4">No payslips in this batch yet.</td></tr><?php endif; ?>
                    <?php foreach ($payslips as $p): ?>
                        <tr>
                            <td><div class="fw-semibold"><?= hrmV2E($p['full_name']) ?></div><div class="text-muted" style="font-size:11px;"><?= hrmV2E($p['dept_name']) ?> &bull; <?= hrmV2E($p['emp_code']) ?></div></td>
                            <td class="text-end"><?= hrmV2Money($p['total_earning'], $canViewSalary || $canDisburse) ?></td>
                            <td class="text-end text-danger"><?= hrmV2Money($p['total_deduction'], $canViewSalary || $canDisburse) ?></td>
                            <td class="text-end fw-bold text-success"><?= hrmV2Money($p['net_salary'], $canViewSalary || $canDisburse) ?></td>
                            <td class="text-nowrap">
                                <span class="badge bg-light text-dark border">HR: <?= hrmV2E($p['hr_status'] ?: 'Pending') ?></span>
                                <span class="badge bg-light text-dark border">Mgmt: <?= hrmV2E($p['mgmt_status'] ?: 'Pending') ?></span>
                                <span class="badge bg-light text-dark border">Acc: <?= hrmV2E($p['accounts_head_status'] ?: 'Pending') ?></span>
                            </td>
                            <td><?= hrmV2StatusBadge($p['payment_status'] ?: ($p['payslip_status'] ?: 'Unpaid')) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= $base_url ?>/hrm-v2/payroll/payslip/<?= (int) $p['id'] ?>" class="btn btn-xs btn-outline-primary py-0 px-2" title="View / Print"><i class="fa-solid fa-print"></i></a>
                                <?php if ($canManage && strtolower($p['hr_status'] ?? '') !== 'approved'): ?>
                                    <form method="POST" action="<?= $base_url ?>/hrm-v2/payroll/stage-action" class="d-inline"><input type="hidden" name="payslip_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="project_id" value="<?= $projectId ?>"><input type="hidden" name="stage" value="hr"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-outline-success py-0 px-2">HR Verify</button></form>
                                <?php endif; ?>
                                <?php if ($canApprove && strtolower($p['mgmt_status'] ?? '') !== 'approved'): ?>
                                    <form method="POST" action="<?= $base_url ?>/hrm-v2/payroll/stage-action" class="d-inline"><input type="hidden" name="payslip_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="project_id" value="<?= $projectId ?>"><input type="hidden" name="stage" value="management"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-success py-0 px-2">Mgmt Approve</button></form>
                                <?php endif; ?>
                                <?php if ($canDisburse && strtolower($p['payment_status'] ?? '') !== 'paid'): ?>
                                    <form method="POST" action="<?= $base_url ?>/hrm-v2/payroll/stage-action" class="d-inline"><input type="hidden" name="payslip_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="project_id" value="<?= $projectId ?>"><input type="hidden" name="stage" value="disburse"><input type="hidden" name="decision" value="Approved"><button class="btn btn-xs btn-dark py-0 px-2">Disburse</button></form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
