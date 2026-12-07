<?php
$v2Title = 'My Official Payslips';
$v2Subtitle = 'Your personal salary statements and printable payslips (strictly restricted to your own employee record).';
$v2Badge = count($slips) . ' Payslips';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold small">My Payslip History</span>
            <input type="text" class="form-control form-control-sm" style="max-width:250px;" placeholder="Search month or batch..." oninput="hrmV2FilterTable(this,'mySlipsTbl')">
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small" id="mySlipsTbl">
                <thead class="table-light"><tr><th>Batch / Month</th><th class="text-end">Total Earnings</th><th class="text-end">Deductions</th><th class="text-end">Net Salary</th><th>Status</th><th class="text-end">Statement</th></tr></thead>
                <tbody>
                    <?php if (empty($slips)): ?><tr><td colspan="6" class="text-center text-muted py-4">No payslips found for your profile yet.</td></tr><?php endif; ?>
                    <?php foreach ($slips as $s): ?>
                        <tr>
                            <td class="fw-semibold"><?= hrmV2E($s['batch_name'] ?: $s['payslip_month']) ?></td>
                            <td class="text-end"><?= hrmV2Money($s['total_earning'], true) ?></td>
                            <td class="text-end text-danger"><?= hrmV2Money($s['total_deduction'], true) ?></td>
                            <td class="text-end fw-bold text-success"><?= hrmV2Money($s['net_salary'], true) ?></td>
                            <td><?= hrmV2StatusBadge($s['payment_status'] ?: 'Generated') ?></td>
                            <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/payroll/payslip/<?= (int) $s['id'] ?>" class="btn btn-xs btn-outline-success py-0 px-2"><i class="fa-solid fa-print me-1"></i>View / Print</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
