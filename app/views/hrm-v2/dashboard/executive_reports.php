<?php
$v2Title = 'Executive HR Reports & Analytics';
$v2Subtitle = 'Department workforce distribution, payroll run totals, and meal consumption analytics.';
$v2Badge = hrmV2Date($fromDate) . ' to ' . hrmV2Date($toDate);
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" action="<?= $base_url ?>/hrm-v2/executive-reports" class="row g-2 align-items-end">
                <div class="col-md-3 col-6">
                    <label class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" name="from_date" class="form-control form-control-sm" value="<?= hrmV2E($fromDate) ?>">
                </div>
                <div class="col-md-3 col-6">
                    <label class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" name="to_date" class="form-control form-control-sm" value="<?= hrmV2E($toDate) ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-sm text-white px-3" style="background:#0f6b43;">Apply Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row  mb-3">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="small text-muted">Departments Covered</div><h3 class="fw-bold mb-0"><?= count($deptReport) ?></h3></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="small text-muted">Employee Meals Consumed (Range)</div><h3 class="fw-bold mb-0" style="color:#0f6b43;"><?= (int) $mealSummary['consumed_meals'] ?></h3><div class="small text-muted">Total Logged: <?= (int) $mealSummary['total_meals'] ?></div></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="small text-muted">Guest Meals (Range)</div><h3 class="fw-bold mb-0 text-dark"><?= (int) $guestMeals ?></h3></div></div></div>
    </div>

    <div class="row ">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">Department Headcount & Gross Budget</h6>
                    <input type="text" class="form-control form-control-sm w-50" placeholder="Search..." oninput="hrmV2FilterTable(this,'execDeptTable')">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" id="execDeptTable">
                        <thead class="table-light"><tr><th>Department</th><th class="text-center">Headcount</th><th class="text-end">Monthly Gross Budget</th></tr></thead>
                        <tbody>
                            <?php foreach ($deptReport as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= hrmV2E($row['department_name']) ?></td>
                                    <td class="text-center"><?= (int) $row['headcount'] ?></td>
                                    <td class="text-end"><?= hrmV2Money($row['total_gross_budget'], $canViewSalary) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Payroll Runs Summary</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Payroll Batch</th><th class="text-center">Slips</th><th class="text-end">Total Net</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (!$canViewSalary): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4"><i class="fa-solid fa-lock me-1"></i>Payroll figures require Confidential Salary permission.</td></tr>
                            <?php elseif (empty($payrollRuns)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">No payroll batches found.</td></tr>
                            <?php else: foreach ($payrollRuns as $pr): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= hrmV2E($pr['name']) ?></td>
                                    <td class="text-center"><?= (int) $pr['slips'] ?></td>
                                    <td class="text-end fw-semibold"><?= hrmV2Money($pr['total_net'], true) ?></td>
                                    <td><?= hrmV2StatusBadge($pr['status'] ?: 'Active') ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
