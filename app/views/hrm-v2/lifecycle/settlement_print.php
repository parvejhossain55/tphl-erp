<?php
$v2Title = 'Confidential Final Settlement Sheet #' . (int) $case['id'];
$v2Subtitle = $case['full_name'] . ' • ' . $case['separation_type'];
$v2ActionsHtml = '<button class="btn btn-sm text-white" style="background:#0f6b43;" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print Settlement</button><a href="' . $base_url . '/hrm-v2/offboarding" class="btn btn-sm btn-outline-secondary">Back</a>';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="card border-0 shadow-sm mx-auto" style="max-width:800px;">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-1" style="color:#0f6b43;">THE PREMIUM HOMES LTD. — FULL &amp; FINAL SETTLEMENT</h4>
            <p class="small text-muted border-bottom pb-3">Confidential Separation Settlement Statement</p>
            <div class="row g-2 mb-3 small bg-light p-3 rounded">
                <div class="col-6"><strong>Employee:</strong> <?= hrmV2E($case['full_name']) ?></div>
                <div class="col-6"><strong>ID:</strong> <?= hrmV2E($case['smart_employee_code'] ?: $case['emp_code']) ?></div>
                <div class="col-6"><strong>Department:</strong> <?= hrmV2E($case['dept_name']) ?></div>
                <div class="col-6"><strong>Designation:</strong> <?= hrmV2E($case['desig_name']) ?></div>
                <div class="col-6"><strong>Joining Date:</strong> <?= hrmV2Date($case['joining_date']) ?></div>
                <div class="col-6"><strong>Last Working Day:</strong> <?= hrmV2Date($case['last_working_day']) ?></div>
            </div>
            <table class="table table-sm table-bordered small mb-3">
                <tr><td>Gross Payable Dues (Salary, Leave Encashment, Benefits)</td><td class="text-end fw-semibold"><?= hrmV2Money($case['settlement_gross_due'], true) ?></td></tr>
                <tr><td>Total Recoveries / Deductions (Advance, Assets, Notice)</td><td class="text-end text-danger"><?= hrmV2Money($case['settlement_deductions'], true) ?></td></tr>
                <tr class="table-success"><td><strong>NET FINAL SETTLEMENT PAYABLE</strong></td><td class="text-end fs-5 fw-bold"><?= hrmV2Money($case['settlement_net_payable'], true) ?></td></tr>
            </table>
            <h6 class="fw-bold small">Clearance Sign-Off Summary</h6>
            <table class="table table-sm table-bordered small">
                <thead><tr><th>Department</th><th>Item</th><th>Status</th><th>Cleared By</th></tr></thead>
                <tbody>
                    <?php foreach ($clearances as $cl): ?>
                        <tr><td><?= hrmV2E($cl['department_label']) ?></td><td><?= hrmV2E($cl['item_title']) ?></td><td><?= hrmV2E($cl['status']) ?></td><td><?= hrmV2E($cl['cleared_name_snapshot'] ?: '—') ?> (<?= hrmV2DateTime($cl['cleared_at']) ?>)</td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
