<?php
$v2Title = 'Official Payslip #' . (int) $slip['id'];
$v2Subtitle = $slip['full_name'] . ' • ' . ($slip['batch_name'] ?: $slip['payslip_month']);
$v2ActionsHtml = '<button class="btn btn-sm text-white" style="background:#0f6b43;" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print Official Payslip</button>'
    . '<a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary">Back</a>';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="card border-0 shadow-sm mx-auto" style="max-width:820px;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div>
                    <h4 class="fw-bold mb-0" style="color:#0f6b43;">THE PREMIUM HOMES LTD.</h4>
                    <div class="small text-muted">Official Employee Salary Payslip</div>
                </div>
                <div class="text-end small">
                    <div class="fw-bold">Slip #: <?= hrmV2E($slip['payslip_no'] ?: ('PS-' . $slip['id'])) ?></div>
                    <div>Batch: <?= hrmV2E($slip['batch_name'] ?: $slip['payslip_month']) ?></div>
                    <div>Status: <?= hrmV2StatusBadge($slip['payment_status'] ?: ($slip['payslip_status'] ?: 'Generated')) ?></div>
                </div>
            </div>
            <div class="row g-2 mb-3 small bg-light p-3 rounded">
                <div class="col-md-6"><strong>Employee:</strong> <?= hrmV2E($slip['full_name']) ?></div>
                <div class="col-md-6"><strong>Employee ID:</strong> <?= hrmV2E($slip['smart_employee_code'] ?: $slip['emp_code']) ?></div>
                <div class="col-md-6"><strong>Department:</strong> <?= hrmV2E($slip['dept_name']) ?></div>
                <div class="col-md-6"><strong>Designation:</strong> <?= hrmV2E($slip['desig_name']) ?></div>
                <div class="col-md-6"><strong>Bank:</strong> <?= hrmV2E($slip['bank_name'] ?: '—') ?></div>
                <div class="col-md-6"><strong>Account No:</strong> <?= hrmV2E($slip['account_number'] ?: '—') ?></div>
            </div>

            <div class="row  mb-3">
                <div class="col-md-6">
                    <table class="table table-sm table-bordered small mb-0">
                        <thead class="table-light"><tr><th colspan="2">Earnings</th></tr></thead>
                        <tbody>
                            <tr><td>Total Earnings</td><td class="text-end fw-semibold"><?= hrmV2Money($slip['total_earning'], true) ?></td></tr>
                            <?php if (!empty($slip['house_rent_allowance'])): ?><tr><td>House Rent Allowance</td><td class="text-end"><?= hrmV2Money($slip['house_rent_allowance'], true) ?></td></tr><?php endif; ?>
                            <?php if (!empty($slip['medical_allowance'])): ?><tr><td>Medical Allowance</td><td class="text-end"><?= hrmV2Money($slip['medical_allowance'], true) ?></td></tr><?php endif; ?>
                            <?php if (!empty($slip['conveyance_allowance'])): ?><tr><td>Conveyance Allowance</td><td class="text-end"><?= hrmV2Money($slip['conveyance_allowance'], true) ?></td></tr><?php endif; ?>
                            <?php if (!empty($slip['punctuality_bonus'])): ?><tr><td>Punctuality Bonus</td><td class="text-end"><?= hrmV2Money($slip['punctuality_bonus'], true) ?></td></tr><?php endif; ?>
                            <?php if (!empty($slip['overtime'])): ?><tr><td>Overtime</td><td class="text-end"><?= hrmV2Money($slip['overtime'], true) ?></td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-bordered small mb-0">
                        <thead class="table-light"><tr><th colspan="2">Deductions</th></tr></thead>
                        <tbody>
                            <tr><td>Total Deductions</td><td class="text-end fw-semibold text-danger"><?= hrmV2Money($slip['total_deduction'], true) ?></td></tr>
                            <?php if (!empty($slip['advance_salary'])): ?><tr><td>Advance Salary</td><td class="text-end"><?= hrmV2Money($slip['advance_salary'], true) ?></td></tr><?php endif; ?>
                            <?php if (!empty($slip['subsidized_lunch'])): ?><tr><td>Meal Deduction (<?= (int) $slip['meal_count'] ?>)</td><td class="text-end"><?= hrmV2Money($slip['subsidized_lunch'], true) ?></td></tr><?php endif; ?>
                            <?php if (!empty($slip['unpaid_absent_amount'])): ?><tr><td>Unpaid Absent</td><td class="text-end"><?= hrmV2Money($slip['unpaid_absent_amount'], true) ?></td></tr><?php endif; ?>
                            <?php if (!empty($slip['tax'])): ?><tr><td>Income Tax</td><td class="text-end"><?= hrmV2Money($slip['tax'], true) ?></td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="alert alert-success d-flex justify-content-between align-items-center mb-0">
                <strong class="fs-6">NET PAYABLE SALARY</strong>
                <strong class="fs-4"><?= hrmV2Money($slip['net_salary'], true) ?></strong>
            </div>
        </div>
    </div>
</div>
