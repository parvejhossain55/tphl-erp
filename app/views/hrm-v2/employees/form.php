<?php
$isEdit = !empty($employee);
$v2Title = $isEdit ? 'Edit Employee: ' . $employee['full_name'] : 'Onboard New Employee (Full HRM V2 Form)';
$v2Subtitle = 'Complete employee onboarding & edit form — Smart 10-Digit ID, ERP login user & role assignment, personal/contact info, org/shift/team/approvers, meal deduction, salary items, and bank details.';
$v2ActionsHtml = '<a href="' . $base_url . '/hrm-v2/employees" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Back to Directory</a>';
require __DIR__ . '/../_partials/header_tabs.php';

$hasLinkedUser = !empty($linkedUser) || !empty($employee['make_user']);
$curRoleId     = (int) ($linkedUser['role_id'] ?? 2);
$curSecRoleId  = (int) ($linkedUser['secondary_role_id'] ?? 0);
$curLoginEmail = $linkedUser['email'] ?? ($employee['email'] ?? '');
$curUsername   = $linkedUser['user_name'] ?? ($employee['username'] ?? '');
$linkedUserId  = (int) ($linkedUser['id'] ?? 0);
$hasPassSet    = !empty($linkedUser['has_password']);
?>
<style>
    .v2-id-panel {
        background: linear-gradient(135deg, #f8fafc 0%, #f0fdf4 100%);
        border: 1px solid #d1e7dd;
        border-radius: 12px;
        padding: 18px 20px;
        margin-bottom: 24px;
    }
    .v2-id-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px 18px;
        height: 100%;
        box-shadow: 0 2px 6px rgba(15, 107, 67, 0.04);
    }
    .v2-id-box.v2-smart-box { border-color: #b7e4c7; }
    .v2-id-icon {
        width: 34px; height: 34px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0;
    }
    .v2-id-input { height: 38px !important; font-size: 14px !important; border-radius: 8px !important; }
    .v2-id-group .v2-id-input { border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important; }
    .v2-id-btn {
        height: 38px; background: #0f6b43; color: #ffffff; border: 1px solid #0f6b43;
        border-top-right-radius: 8px !important; border-bottom-right-radius: 8px !important;
        font-size: 13px; font-weight: 600; padding: 0 14px; white-space: nowrap;
    }
    .v2-id-btn:hover { background: #0b5334; color: #ffffff; }
    .v2-form-section-title {
        font-weight: 700;
        color: #0f6b43;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 8px;
        margin-bottom: 16px;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
</style>

<div class="app__slide-wrapper">
    <form method="POST" action="<?= $base_url ?>/hrm-v2/employees/save" enctype="multipart/form-data" class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <input type="hidden" name="id" value="<?= (int) ($employee['id'] ?? 0) ?>">

            <!-- 0. EMPLOYEE IDENTIFICATION & SMART 10-DIGIT ID -->
            <div class="v2-id-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill px-2 py-1" style="background:#0f6b43;color:#fff;font-size:11px;">
                            <i class="fa-solid fa-id-card-clip me-1"></i>Employee Identification
                        </span>
                        <span class="small text-muted">Both IDs are editable and uniquely validated on save</span>
                    </div>
                    <span class="badge bg-white text-success border border-success-subtle px-2 py-1" style="font-size:11px;">
                        Format: YY + Branch (2) + Dept (2) + Sequence (4)
                    </span>
                </div>

                <div class="row ">
                    <div class="col-md-6">
                        <div class="v2-id-box">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="v2-id-icon" style="background:#eff6ff;color:#2563eb;"><i class="fa-solid fa-id-badge"></i></div>
                                <div>
                                    <label for="f_emp_id" class="form-label mb-0 fw-bold text-dark" style="font-size:13px;">Previous / Existing Employee ID</label>
                                    <div class="text-muted" style="font-size:11px;">Legacy / Tipsoi Attendance ID (Editable)</div>
                                </div>
                            </div>
                            <input type="text" name="employee_id" id="f_emp_id" class="form-control v2-id-input fw-semibold"
                                   value="<?= hrmV2E($employee['employee_id'] ?? '') ?>" placeholder="e.g. 1463">
                            <div class="text-muted mt-2" style="font-size:11px;">
                                <i class="fa-regular fa-circle-info me-1"></i>
                                <?= $isEdit ? 'Existing employee ID shown above.' : 'Leave blank on new staff to auto-sync with the Smart 10-Digit ID.' ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="v2-id-box v2-smart-box">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="v2-id-icon" style="background:#ecfdf5;color:#0f6b43;"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                                <div>
                                    <label for="f_smart_id" class="form-label mb-0 fw-bold" style="font-size:13px;color:#0f6b43;">New / Smart 10-Digit Employee ID</label>
                                    <div class="text-muted" style="font-size:11px;">Auto-Generated Unique Code (Editable)</div>
                                </div>
                            </div>
                            <div class="input-group v2-id-group">
                                <input type="text" name="smart_employee_code" id="f_smart_id" class="form-control v2-id-input fw-bold font-monospace"
                                       style="color:#0f6b43;letter-spacing:0.6px;"
                                       value="<?= hrmV2E($employee['smart_employee_code'] ?? '') ?>" placeholder="e.g. 2601030001">
                                <button type="button" class="btn v2-id-btn" onclick="previewSmartCode()">
                                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Generate / Preview
                                </button>
                            </div>
                            <div class="mt-2">
                                <?php if ($isEdit): ?>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="generate_smart_id" value="1" id="chkRegenSmart">
                                        <label class="form-check-label text-muted" style="font-size:11.5px;" for="chkRegenSmart">Auto-assign next Smart ID on Save</label>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:11px;"><i class="fa-regular fa-circle-check text-success me-1"></i>Leave blank to auto-generate on save.</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 1. PERSONAL, IDENTITY & CONTACT INFORMATION -->
            <div class="v2-form-section-title"><i class="fa-solid fa-user"></i>1. Personal, Identity &amp; Contact Information</div>
            <div class="row  mb-4">
                <div class="col-md-4"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control form-control-sm" required value="<?= hrmV2E($employee['full_name'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Father Name</label><input type="text" name="father_name" class="form-control form-control-sm" value="<?= hrmV2E($employee['father_name'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Date of Birth</label><input type="date" name="dob" class="form-control form-control-sm" value="<?= (!empty($employee['dob']) && $employee['dob'] !== '0000-00-00') ? hrmV2E($employee['dob']) : '' ?>"></div>

                <div class="col-md-4"><label class="form-label small fw-semibold">Contact Number *</label><input type="text" name="phone" class="form-control form-control-sm" required value="<?= hrmV2E($employee['phone'] ?? '') ?>" placeholder="01XXXXXXXXX"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Emergency Contact</label><input type="text" name="emergency_contact" class="form-control form-control-sm" value="<?= hrmV2E($employee['emergency_contact'] ?? '') ?>" placeholder="01XXXXXXXXX"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Email Address *</label><input type="email" name="email" class="form-control form-control-sm" required value="<?= hrmV2E($employee['email'] ?? '') ?>" placeholder="name@dpremiumhomes.com"></div>

                <div class="col-md-3"><label class="form-label small fw-semibold">NID Number</label><input type="text" name="nid" class="form-control form-control-sm" value="<?= hrmV2E($employee['nid'] ?? '') ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Passport Number</label><input type="text" name="pass_num" class="form-control form-control-sm" value="<?= hrmV2E($employee['pass_num'] ?? '') ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Qualification</label><input type="text" name="qualification" class="form-control form-control-sm" value="<?= hrmV2E($employee['qualification'] ?? '') ?>" placeholder="MBA / B.Sc / BBA"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Experience</label><input type="text" name="experience" class="form-control form-control-sm" value="<?= hrmV2E($employee['experience'] ?? '') ?>" placeholder="e.g. 3 Years"></div>

                <div class="col-md-8"><label class="form-label small fw-semibold">Full Address</label><input type="text" name="address" class="form-control form-control-sm" value="<?= hrmV2E($employee['address'] ?? '') ?>" placeholder="House, Road, Area, Dhaka"></div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Employee Photo (JPG/PNG/WebP)</label>
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                </div>

                <div class="col-md-4"><label class="form-label small fw-semibold">Facebook URL</label><input type="text" name="social_media1" class="form-control form-control-sm" value="<?= hrmV2E($employee['social_media1'] ?? '') ?>" placeholder="https://facebook.com/..."></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">LinkedIn URL</label><input type="text" name="social_media2" class="form-control form-control-sm" value="<?= hrmV2E($employee['social_media2'] ?? '') ?>" placeholder="https://linkedin.com/in/..."></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Other Social / Portfolio</label><input type="text" name="social_media3" class="form-control form-control-sm" value="<?= hrmV2E($employee['social_media3'] ?? '') ?>"></div>
            </div>

            <!-- 2. ERP LOGIN USER ACCOUNT & ROLE ASSIGNMENT -->
            <div class="v2-form-section-title"><i class="fa-solid fa-user-shield"></i>2. ERP User Account &amp; RBAC Role Assignment</div>
            <div class="p-3 rounded border bg-light mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <input type="checkbox" name="make_user" value="1" id="chkMakeUser"
                               style="width:18px;height:18px;accent-color:#0f6b43;cursor:pointer;"
                               <?= ($hasLinkedUser || !$isEdit) ? 'checked' : '' ?>
                               onchange="toggleUserSection()">
                        <label class="fw-bold text-dark small mb-0" for="chkMakeUser" style="cursor:pointer;">
                            Create / Sync ERP Login Account &amp; Assign Role (users table)
                        </label>
                    </div>
                    <?php if ($linkedUserId > 0): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="fa-solid fa-circle-check me-1"></i>ERP User Active (ID #<?= $linkedUserId ?>) &bull; Login Email: <?= hrmV2E($curLoginEmail ?: 'Not Set') ?> &bull; Password: <?= $hasPassSet ? 'Encrypted (Set)' : 'Not Set' ?>
                        </span>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                            <i class="fa-solid fa-user-slash me-1"></i>No ERP Login Account Yet (Will create on Save if checked)
                        </span>
                    <?php endif; ?>
                </div>
                <div class="row g-2" id="v2UserAccountFields">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Login Email * <span class="text-muted fw-normal">(Used to Sign In)</span></label>
                        <input type="email" name="login_email" id="f_login_email" class="form-control form-control-sm"
                               value="<?= hrmV2E($curLoginEmail) ?>" placeholder="employee@dpremiumhomes.com"
                               autocomplete="off">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Username *</label>
                        <input type="text" name="username" id="f_username" class="form-control form-control-sm"
                               value="<?= hrmV2E($curUsername) ?>" placeholder="e.g. john.doe"
                               autocomplete="off">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">
                            <?= $linkedUserId > 0 ? 'Reset Password <span class="text-muted fw-normal">(Leave blank to keep)</span>' : 'Initial Password <span class="text-muted fw-normal">(Default: 12345678)</span>' ?>
                        </label>
                        <div class="input-group input-group-sm">
                            <input type="password" name="password" id="f_login_pass" class="form-control form-control-sm"
                                   value=""
                                   placeholder="<?= $linkedUserId > 0 ? 'Encrypted — type to reset' : 'Default: 12345678' ?>"
                                   autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassVisibility()" title="Show / Hide Password">
                                <i class="fa-regular fa-eye" id="f_pass_eye"></i>
                            </button>
                        </div>
                        <div class="text-muted mt-1" style="font-size:10.5px;">
                            <i class="fa-solid fa-lock me-1"></i>Passwords are stored with one-way bcrypt encryption (cannot be viewed in plain text; type a new password to reset).
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Primary Role *</label>
                        <select name="role_id" class="form-select form-select-sm">
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int) $r['id'] ?>" <?= $curRoleId === (int) $r['id'] ? 'selected' : '' ?>><?= hrmV2E($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Secondary Role</label>
                        <select name="secondary_role_id" class="form-select form-select-sm">
                            <option value="0">— None —</option>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int) $r['id'] ?>" <?= $curSecRoleId === (int) $r['id'] ? 'selected' : '' ?>><?= hrmV2E($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 3. ORGANIZATION, SHIFT, TEAM & APPROVER HIERARCHY -->
            <div class="v2-form-section-title"><i class="fa-solid fa-sitemap"></i>3. Organization, Shift, Team &amp; Approver Hierarchy</div>
            <div class="row  mb-4">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Office Branch</label>
                    <select name="office_branch_id" id="f_branch" class="form-select form-select-sm">
                        <option value="">Select Branch</option>
                        <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= (int) ($employee['office_branch_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>><?= hrmV2E($b['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Workplace / Site Label</label>
                    <input type="text" name="workplace" class="form-control form-control-sm" value="<?= hrmV2E($employee['workplace'] ?? '') ?>" placeholder="Corporate Gulshan / Ashulia">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Department *</label>
                    <select name="department_id" id="f_dept" class="form-select form-select-sm" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (int) ($employee['department_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>><?= hrmV2E($d['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Sub-Department (Optional)</label>
                    <select name="sub_department_id" class="form-select form-select-sm">
                        <option value="">— None —</option>
                        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (int) ($employee['sub_department_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>><?= hrmV2E($d['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Designation *</label>
                    <select name="designation_id" class="form-select form-select-sm">
                        <option value="">Select Designation</option>
                        <?php foreach ($designations as $dg): ?><option value="<?= (int) $dg['id'] ?>" <?= (int) ($employee['designation_id'] ?? 0) === (int) $dg['id'] ? 'selected' : '' ?>><?= hrmV2E($dg['name']) ?> (<?= hrmV2E($dg['dept_name']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Sales / Project Team</label>
                    <select name="team_id" class="form-select form-select-sm">
                        <option value="0">— No Team —</option>
                        <?php foreach ($teams as $tm): ?><option value="<?= (int) $tm['id'] ?>" <?= (int) ($employee['team_id'] ?? 0) === (int) $tm['id'] ? 'selected' : '' ?>><?= hrmV2E($tm['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Assigned Shift</label>
                    <select name="shift_id" class="form-select form-select-sm">
                        <option value="">Select Shift</option>
                        <?php foreach ($shifts as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) ($employee['shift_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= hrmV2E($s['name']) ?> (<?= hrmV2E($s['start_time']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Leave Policy</label>
                    <select name="leave_policy_id" class="form-select form-select-sm">
                        <option value="">Default Policy</option>
                        <?php foreach ($policies as $lp): ?><option value="<?= (int) $lp['id'] ?>" <?= (int) ($employee['leave_policy_id'] ?? 0) === (int) $lp['id'] ? 'selected' : '' ?>><?= hrmV2E($lp['policy_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3"><label class="form-label small fw-semibold">Joining Date *</label><input type="date" name="joining_date" id="f_join" class="form-control form-control-sm" value="<?= (!empty($employee['joining_date']) && $employee['joining_date'] !== '0000-00-00') ? hrmV2E($employee['joining_date']) : date('Y-m-d') ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Resign Date (Optional)</label><input type="date" name="resign_date" class="form-control form-control-sm" value="<?= (!empty($employee['resign_date']) && $employee['resign_date'] !== '0000-00-00') ? hrmV2E($employee['resign_date']) : '' ?>"></div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Employment Type</label>
                    <select name="employee_type" class="form-select form-select-sm">
                        <?php foreach (['Permanent', 'Probation', 'Contractual', 'Part-Time', 'Intern'] as $t): ?>
                            <option value="<?= $t ?>" <?= strtolower($employee['employee_type'] ?? 'permanent') === strtolower($t) ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Employee Status</label>
                    <select name="employee_status" class="form-select form-select-sm">
                        <?php foreach (['Active', 'Probation', 'Inactive', 'Resigned', 'Terminated'] as $st): ?>
                            <option value="<?= $st ?>" <?= strtolower($employee['employee_status'] ?? 'active') === strtolower($st) ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Reporting Supervisor (User)</label>
                    <select name="reporting_user_id" class="form-select form-select-sm">
                        <option value="0">— None —</option>
                        <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($employee['reporting_user_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= hrmV2E($u['full_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Step 1 Approver: Department Head</label>
                    <select name="dept_head_user_id" class="form-select form-select-sm">
                        <option value="0">— None —</option>
                        <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($employee['dept_head_user_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= hrmV2E($u['full_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Step 2 Approver: HR Approver</label>
                    <select name="hr_approver_user_id" class="form-select form-select-sm">
                        <option value="0">— None —</option>
                        <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($employee['hr_approver_user_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= hrmV2E($u['full_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-12 d-flex flex-wrap gap-4 pt-1">
                    <label class="small fw-semibold"><input type="checkbox" name="is_dept_head" value="1" <?= !empty($employee['is_dept_head']) ? 'checked' : '' ?>> Is Department Head</label>
                    <label class="small fw-semibold"><input type="checkbox" name="is_team_leader" value="1" <?= !empty($employee['is_team_leader']) ? 'checked' : '' ?>> Is Team Leader</label>
                    <label class="small fw-semibold"><input type="checkbox" name="is_sales_co_leader" value="1" <?= !empty($employee['is_sales_co_leader']) ? 'checked' : '' ?>> Is Sales Co-Leader</label>
                </div>

                <div class="col-md-12">
                    <label class="form-label small fw-semibold">Job Responsibilities / Notes</label>
                    <textarea name="responsibilities" rows="2" class="form-control form-control-sm" placeholder="Key duties, KPIs, or onboarding remarks..."><?= hrmV2E($employee['responsibilities'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- 4. PAYROLL, SALARY ITEMS, MEAL DEDUCTION & BANK DETAILS -->
            <div class="v2-form-section-title">
                <i class="fa-solid fa-money-check-dollar"></i>4. Payroll, Meal Deduction &amp; Bank Details
                <?php if (!$canViewSalary): ?><span class="badge bg-secondary ms-2">Salary Confidential</span><?php endif; ?>
            </div>
            <div class="row  mb-4">
                <?php if ($canViewSalary): ?>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Gross Salary (TK.)</label><input type="number" step="0.01" name="gross_salary" id="f_gross" class="form-control form-control-sm" value="<?= hrmV2E($employee['gross_salary'] ?? '0') ?>" oninput="autoCalcBasic()"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Basic Salary (TK.) <span class="text-muted fw-normal">(50% auto)</span></label><input type="number" step="0.01" name="basic_salary" id="f_basic" class="form-control form-control-sm" value="<?= hrmV2E($employee['basic_salary'] ?? '0') ?>"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Sales Target Amount (TK.)</label><input type="number" step="0.01" name="sales_target_amount" class="form-control form-control-sm" value="<?= hrmV2E($employee['sales_target_amount'] ?? '0') ?>"></div>
                    <div class="col-md-3"></div>
                <?php endif; ?>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Meal Deduction Service</label>
                    <select name="is_meal_deduction" class="form-select form-select-sm">
                        <option value="0" <?= empty($employee['is_meal_deduction']) ? 'selected' : '' ?>>Disabled (Not Enrolled)</option>
                        <option value="1" <?= !empty($employee['is_meal_deduction']) ? 'selected' : '' ?>>Enabled (Enrolled in Office Meal)</option>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Per Meal Amount (TK.)</label><input type="number" step="0.01" name="per_meal_amount" class="form-control form-control-sm" value="<?= hrmV2E($employee['per_meal_amount'] ?? '120.00') ?>"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Per Meal Rate Percentage (%)</label><input type="number" step="0.01" min="0" max="100" name="per_meal_percentage" class="form-control form-control-sm" value="<?= hrmV2E($employee['per_meal_percentage'] ?? '100.00') ?>"></div>

                <div class="col-md-3"><label class="form-label small fw-semibold">Bank Name</label><input type="text" name="bank_name" class="form-control form-control-sm" value="<?= hrmV2E($employee['bank_name'] ?? '') ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Bank Branch Name</label><input type="text" name="branch_name" class="form-control form-control-sm" value="<?= hrmV2E($employee['branch_name'] ?? '') ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Account Number</label><input type="text" name="account_number" class="form-control form-control-sm" value="<?= hrmV2E($employee['account_number'] ?? '') ?>"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Account Holder Name</label><input type="text" name="account_holder_name" class="form-control form-control-sm" value="<?= hrmV2E($employee['account_holder_name'] ?? '') ?>"></div>

                <?php if ($canViewSalary && !empty($payslipItems)): ?>
                    <div class="col-12 mt-2">
                        <div class="p-3 rounded border bg-light">
                            <div class="fw-bold small mb-2 text-dark">Optional Salary Component Overrides (Payslip Items)</div>
                            <div class="row g-2">
                                <?php foreach ($payslipItems as $pi): ?>
                                    <div class="col-md-3 col-6">
                                        <label class="form-label mb-0 text-muted" style="font-size:11px;"><?= hrmV2E($pi['name']) ?> (<?= hrmV2E(ucfirst($pi['type'])) ?>)</label>
                                        <input type="number" step="0.01" name="salary_items[<?= (int) $pi['id'] ?>]"
                                               class="form-control form-control-sm"
                                               value="<?= isset($empSalaryMap[(int) $pi['id']]) ? hrmV2E($empSalaryMap[(int) $pi['id']]) : '' ?>"
                                               placeholder="Auto">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                <a href="<?= $base_url ?>/hrm-v2/employees" class="btn btn-sm btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-sm text-white px-4 fw-semibold" style="background:#0f6b43;">
                    <i class="fa-solid fa-check me-1"></i><?= $isEdit ? 'Update Employee' : 'Save &amp; Onboard Employee' ?>
                </button>
            </div>
        </div>
    </form>
</div>
<script>
function previewSmartCode() {
    const b = document.getElementById('f_branch').value || 1;
    const d = document.getElementById('f_dept').value || 1;
    const j = document.getElementById('f_join').value || '';
    fetch('<?= $base_url ?>/hrm-v2/employees/preview-id?branch_id=' + b + '&department_id=' + d + '&joining_date=' + encodeURIComponent(j))
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const inp = document.getElementById('f_smart_id');
                if (inp) inp.value = res.code;
            }
        });
}
function toggleUserSection() {
    const on = document.getElementById('chkMakeUser').checked;
    const box = document.getElementById('v2UserAccountFields');
    if (box) box.style.opacity = on ? '1' : '0.45';
}
function togglePassVisibility() {
    const inp = document.getElementById('f_login_pass');
    const eye = document.getElementById('f_pass_eye');
    if (!inp) return;
    inp.removeAttribute('readonly');
    if (inp.type === 'password') {
        inp.type = 'text';
        if (eye) eye.className = 'fa-regular fa-eye-slash';
    } else {
        inp.type = 'password';
        if (eye) eye.className = 'fa-regular fa-eye';
    }
}
function autoCalcBasic() {
    const g = parseFloat(document.getElementById('f_gross').value || 0);
    const b = document.getElementById('f_basic');
    if (b && g > 0) b.value = (g * 0.5).toFixed(2);
}
toggleUserSection();
</script>
