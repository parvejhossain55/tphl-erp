<?php
$v2Title = $emp['full_name'] . ' — 360° Employee Profile';
$v2Subtitle = ($emp['desig_name'] ?: 'Employee') . ' • ' . $emp['dept_name'] . ' • ' . ($emp['branch_name'] ?: 'Head Office');
$v2Badge = 'Profile Completion: ' . $completion . '%';
$v2ActionsHtml = ($canManage ? '<a href="' . $base_url . '/hrm-v2/employees/edit/' . (int) $emp['id'] . '" class="btn btn-sm text-white" style="background:#0f6b43;"><i class="fa-solid fa-pen me-1"></i>Edit Profile</a>' : '')
    . '<a href="' . $base_url . '/hrm-v2/employees" class="btn btn-sm btn-outline-secondary">Directory</a>';
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="row ">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <?php
                    $profPhoto = !empty($emp['photo']) && function_exists('getImage') ? (getImage('employees', $emp['photo']) ?: '') : '';
                    $profInit  = strtoupper(substr(trim((string) ($emp['full_name'] ?: 'E')), 0, 1));
                    ?>
                    <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                        <?php if ($profPhoto !== ''): ?>
                            <img src="<?= hrmV2E($profPhoto) ?>" alt="<?= hrmV2E($emp['full_name']) ?>"
                                 class="rounded-circle border flex-shrink-0" style="width:56px;height:56px;object-fit:cover;"
                                 onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
                            <div class="rounded-circle text-white fw-bold align-items-center justify-content-center flex-shrink-0"
                                 style="display:none;width:56px;height:56px;font-size:20px;background:#0f6b43;"><?= hrmV2E($profInit) ?></div>
                        <?php else: ?>
                            <div class="rounded-circle text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width:56px;height:56px;font-size:20px;background:#0f6b43;"><?= hrmV2E($profInit) ?></div>
                        <?php endif; ?>
                        <div>
                            <div class="fw-bold text-dark"><?= hrmV2E($emp['full_name']) ?></div>
                            <div class="small text-muted"><?= hrmV2E($emp['desig_name'] ?: 'Employee') ?></div>
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                <span class="badge bg-light text-dark border">Prev ID: <?= hrmV2E($emp['employee_id'] ?: ('#' . $emp['id'])) ?></span>
                                <?php if (!empty($emp['smart_employee_code'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Smart ID: <?= hrmV2E($emp['smart_employee_code']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold">Profile Completion</span>
                        <span class="badge bg-success"><?= (int) $completion ?>%</span>
                    </div>
                    <div class="progress mb-3" style="height:6px;"><div class="progress-bar bg-success" style="width:<?= (int) $completion ?>%"></div></div>
                    <table class="table table-sm mb-0 small">
                        <tr><td class="text-muted">Previous / Existing Employee ID</td><td class="fw-bold text-dark"><?= hrmV2E($emp['employee_id'] ?: ('#' . $emp['id'])) ?></td></tr>
                        <tr><td class="text-muted">New / Smart 10-Digit ID</td><td class="fw-bold text-success"><?= hrmV2E($emp['smart_employee_code'] ?: 'Not Assigned') ?></td></tr>
                        <tr>
                            <td class="text-muted">ERP Login Account</td>
                            <td>
                                <?php if (!empty($emp['linked_user_id'])): ?>
                                    <div class="fw-semibold text-success">
                                        <i class="fa-solid fa-circle-check me-1"></i><?= hrmV2E($emp['login_email'] ?: 'No Email') ?>
                                    </div>
                                    <div class="text-muted" style="font-size:11px;">
                                        User #<?= (int) $emp['linked_user_id'] ?> &bull; Username: <strong><?= hrmV2E($emp['login_username'] ?: '—') ?></strong>
                                    </div>
                                    <div class="mt-1">
                                        <span class="badge bg-light text-dark border"><?= hrmV2E($emp['primary_role_name'] ?: 'User') ?></span>
                                        <?php if (!empty($emp['secondary_role_name'])): ?>
                                            <span class="badge bg-info-subtle text-dark">+<?= hrmV2E($emp['secondary_role_name']) ?></span>
                                        <?php endif; ?>
                                        <span class="badge bg-secondary-subtle text-secondary ms-1">
                                            <i class="fa-solid fa-lock me-1"></i><?= !empty($emp['login_has_password']) ? 'Password Set (Encrypted)' : 'No Password' ?>
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted"><i class="fa-solid fa-user-slash me-1"></i>No ERP Login Account</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><td class="text-muted">Status</td><td><?= hrmV2StatusBadge($emp['employee_status'] ?: 'Active') ?></td></tr>
                        <tr><td class="text-muted">Joining Date</td><td><?= hrmV2Date($emp['joining_date']) ?></td></tr>
                        <tr><td class="text-muted">Father Name</td><td><?= hrmV2E($emp['father_name'] ?: '—') ?></td></tr>
                        <tr><td class="text-muted">Date of Birth</td><td><?= hrmV2Date($emp['dob'] ?? null) ?></td></tr>
                        <tr><td class="text-muted">Phone / Emergency</td><td><?= hrmV2E($emp['phone'] ?: '—') ?><?= !empty($emp['emergency_contact']) ? ' / ' . hrmV2E($emp['emergency_contact']) : '' ?></td></tr>
                        <tr><td class="text-muted">Email</td><td><?= hrmV2E($emp['email'] ?: '—') ?></td></tr>
                        <tr><td class="text-muted">NID / Passport</td><td><?= hrmV2E($emp['nid'] ?: '—') ?><?= !empty($emp['pass_num']) ? ' / ' . hrmV2E($emp['pass_num']) : '' ?></td></tr>
                        <tr><td class="text-muted">Team / Shift</td><td><?= hrmV2E($emp['team_name'] ?: '—') ?> &bull; <?= hrmV2E($emp['shift_name'] ?: 'Default') ?></td></tr>
                        <tr><td class="text-muted">Meal Service</td><td><?= !empty($emp['is_meal_deduction']) ? '<span class="badge bg-success-subtle text-success">Enabled (TK. ' . number_format((float) ($emp['per_meal_amount'] ?? 120), 2) . ')</span>' : '<span class="text-muted">Disabled</span>' ?></td></tr>
                        <tr><td class="text-muted">Gross Salary</td><td class="fw-bold"><?= hrmV2Money($emp['gross_salary'], $canViewSalary) ?></td></tr>
                        <tr><td class="text-muted">Basic Salary</td><td><?= hrmV2Money($emp['basic_salary'], $canViewSalary) ?></td></tr>
                        <tr><td class="text-muted">Bank / Account</td><td><?= hrmV2E($emp['bank_name'] ?: '—') ?><?= !empty($emp['account_number']) ? ' (' . hrmV2E($emp['account_number']) . ')' : '' ?></td></tr>
                        <tr><td class="text-muted">Reporting To</td><td><?= hrmV2E($emp['reporting_name'] ?: '—') ?></td></tr>
                        <tr><td class="text-muted">Dept Head</td><td><?= hrmV2E($emp['dept_head_name'] ?: '—') ?></td></tr>
                    </table>
                </div>
            </div>

            <!-- Multi-Step Configurable Approver Chain -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 fw-bold small"><i class="fa-solid fa-route text-success me-1"></i>Multi-Step Approver Chain</div>
                <div class="card-body">
                    <?php if (!empty($approvers)): ?>
                        <ul class="list-group list-group-flush mb-3 small">
                            <?php foreach ($approvers as $a): ?>
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span><?= hrmV2E($a['approver_role_label']) ?></span>
                                    <strong><?= hrmV2E($a['approver_name_snapshot']) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="small text-muted mb-3">No custom approver steps configured yet.</p>
                    <?php endif; ?>
                    <?php if ($canManage): ?>
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/employees/approvers/save">
                            <input type="hidden" name="employee_id" value="<?= (int) $emp['id'] ?>">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Step 1: Department Head / Supervisor</label>
                                <select name="step1_user_id" class="form-select form-select-sm">
                                    <option value="0">— Select User —</option>
                                    <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($emp['dept_head_user_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= hrmV2E($u['full_name']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Step 2: HR Approver</label>
                                <select name="step2_user_id" class="form-select form-select-sm">
                                    <option value="0">— Select User —</option>
                                    <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($emp['hr_approver_user_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= hrmV2E($u['full_name']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-sm text-white w-100" style="background:#0f6b43;">Save Approver Chain</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-bold small"><i class="fa-regular fa-calendar-check text-success me-1"></i>Leave Balances (<?= date('Y') ?>)</span>
                    <?php if ($canManage): ?>
                        <button type="button" class="btn btn-xs btn-outline-success py-0 px-2" data-bs-toggle="collapse" data-bs-target="#empQuotaEditor">
                            <i class="fa-solid fa-sliders me-1"></i>Edit / Pro-Rata Quota
                        </button>
                    <?php endif; ?>
                </div>
                <?php if ($canManage): ?>
                    <?php
                    $empBalByLt = [];
                    foreach ($balances as $b) {
                        $empBalByLt[(int) $b['leave_type_id']] = $b;
                    }
                    $jDateStr = (!empty($emp['joining_date']) && $emp['joining_date'] !== '0000-00-00') ? $emp['joining_date'] : '';
                    ?>
                    <div class="collapse border-bottom bg-light" id="empQuotaEditor">
                        <div class="card-body py-3">
                            <form method="POST" action="<?= $base_url ?>/hrm-v2/attendance/balance-save">
                                <input type="hidden" name="employee_id" value="<?= (int) $emp['id'] ?>">
                                <input type="hidden" name="leave_year" value="<?= date('Y') ?>">
                                <input type="hidden" name="redirect_to" value="hrm-v2/employees/show/<?= (int) $emp['id'] ?>">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div class="small text-muted">
                                        Joining Date: <strong><?= $jDateStr ? hrmV2Date($jDateStr) : 'Not set' ?></strong> — Set custom leave days or click Auto Pro-Rata.
                                    </div>
                                    <button type="button" class="btn btn-xs btn-warning text-dark fw-semibold py-0 px-2" onclick="empProfileProRata('<?= hrmV2E($jDateStr) ?>', <?= (int) date('Y') ?>)">
                                        <i class="fa-solid fa-calculator me-1"></i>Auto Pro-Rata
                                    </button>
                                </div>
                                <div class="row g-2 mb-2">
                                    <?php foreach (($leaveTypes ?? []) as $lt):
                                        $ltId = (int) $lt['id'];
                                        $exB  = $empBalByLt[$ltId] ?? null;
                                        $al   = $exB ? (float) ($exB['allocated_days'] ?? $exB['remaining_days'] ?? 0) : (float) $lt['total_days'];
                                        $us   = $exB ? (float) ($exB['used_days'] ?? 0) : 0;
                                    ?>
                                        <div class="col-md-4 col-6">
                                            <div class="p-2 bg-white rounded border small">
                                                <div class="fw-semibold text-dark mb-1"><?= hrmV2E($lt['name']) ?></div>
                                                <div class="row g-1">
                                                    <div class="col-6">
                                                        <label class="text-muted mb-0" style="font-size:10px;">Allocated</label>
                                                        <input type="number" step="0.5" min="0" name="balances[<?= $ltId ?>][allocated_days]"
                                                               class="form-control form-control-sm emp-pr-alloc"
                                                               data-annual="<?= (int) $lt['total_days'] ?>"
                                                               data-paid="<?= (int) ($lt['is_paid'] ?? 1) ?>"
                                                               value="<?= $al ?>">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="text-muted mb-0" style="font-size:10px;">Used</label>
                                                        <input type="number" step="0.5" min="0" name="balances[<?= $ltId ?>][used_days]" class="form-control form-control-sm" value="<?= $us ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="submit" class="btn btn-sm text-white px-3 fw-semibold" style="background:#0f6b43;">Save Employee Leave Quota</button>
                            </form>
                            <script>
                            function empProfileProRata(joinDate, yr) {
                                let rem = 12;
                                if (joinDate && /^\d{4}-\d{2}-\d{2}$/.test(joinDate)) {
                                    const p = joinDate.split('-').map(Number);
                                    if (p[0] === yr) rem = Math.max(1, 13 - p[1]);
                                    else if (p[0] > yr) rem = 0;
                                }
                                document.querySelectorAll('.emp-pr-alloc').forEach(inp => {
                                    const ann = parseFloat(inp.getAttribute('data-annual') || '0');
                                    const paid = inp.getAttribute('data-paid') === '1';
                                    inp.value = (paid && ann > 0) ? Math.round((ann * rem) / 12) : 0;
                                });
                            }
                            </script>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <thead class="table-light"><tr><th>Leave Type</th><th>Allocated</th><th>Used</th><th>Remaining</th></tr></thead>
                        <tbody>
                            <?php if (empty($balances)): ?><tr><td colspan="4" class="text-center text-muted py-3">No leave balance records found.</td></tr><?php endif; ?>
                            <?php foreach ($balances as $b): ?>
                                <tr>
                                    <td class="fw-semibold"><?= hrmV2E($b['leave_type_name']) ?></td>
                                    <td><?= hrmV2E($b['allocated_days'] ?? $b['remaining_days']) ?></td>
                                    <td><?= hrmV2E($b['used_days'] ?? '0') ?></td>
                                    <td class="fw-bold text-success"><?= hrmV2E($b['remaining_days']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-bold small">Recent Attendance Logs (Last <?= count($recentAtt) ?> Records)</span>
                    <a href="<?= $base_url ?>/hrm-v2/attendance?tab=daily&employee_id=<?= (int) $emp['id'] ?>&from_date=<?= date('Y-m-01', strtotime('-1 month')) ?>&to_date=<?= date('Y-m-d') ?>" class="btn btn-xs btn-outline-success py-0 px-2">Full History</a>
                </div>
                <div class="table-responsive" style="max-height:420px;overflow:auto;">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead class="table-light"><tr><th>Date</th><th>In Time</th><th>Out Time</th><th>Hours</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (empty($recentAtt)): ?><tr><td colspan="5" class="text-center text-muted py-3">No recent attendance records.</td></tr><?php endif; ?>
                            <?php foreach ($recentAtt as $a): ?>
                                <?php
                                $st = !empty($a['is_holiday']) ? 'Holiday'
                                    : (!empty($a['is_offday']) ? 'Off Day'
                                    : (!empty($a['is_leave']) ? 'Leave'
                                    : (!empty($a['is_half_day']) ? 'Half Day'
                                    : (!empty($a['is_late']) ? 'Late'
                                    : (!empty($a['is_present']) ? 'Present' : 'Absent')))));
                                ?>
                                <tr>
                                    <td class="text-nowrap"><?= hrmV2Date($a['attendance_date']) ?></td>
                                    <td><?= hrmV2E($a['first_logged_time'] ?: '—') ?></td>
                                    <td><?= hrmV2E($a['last_logged_time'] ?: '—') ?></td>
                                    <td><?= hrmV2E($a['total_hour'] ?: '—') ?></td>
                                    <td>
                                        <?= hrmV2StatusBadge($st) ?>
                                        <?php if ($st === 'Late' && !empty($a['late_by']) && $a['late_by'] !== '-'): ?>
                                            <span class="text-danger ms-1" style="font-size:10.5px;">(<?= hrmV2E($a['late_by']) ?>)</span>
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
