<?php
$v2Title = 'Organization & Policy Masters';
$v2Subtitle = 'Manage branches (with GPS geofence), departments & sub-departments, designations, shifts (all 7 weekdays), holidays, leave types, policies, and employee weekly offs.';
$v2Tabs = [
    ['key' => 'branches',       'label' => 'Branches & Geofence', 'url' => $base_url . '/hrm-v2/masters?tab=branches',       'icon' => 'fa-solid fa-building',      'active' => $tab === 'branches',       'count' => count($branches)],
    ['key' => 'departments',    'label' => 'Departments',         'url' => $base_url . '/hrm-v2/masters?tab=departments',    'icon' => 'fa-solid fa-sitemap',       'active' => $tab === 'departments',    'count' => count($departments)],
    ['key' => 'designations',   'label' => 'Designations',        'url' => $base_url . '/hrm-v2/masters?tab=designations',   'icon' => 'fa-solid fa-id-badge',      'active' => $tab === 'designations',   'count' => count($designations)],
    ['key' => 'shifts',         'label' => 'Shifts (7-Day Off)',  'url' => $base_url . '/hrm-v2/masters?tab=shifts',         'icon' => 'fa-solid fa-clock',         'active' => $tab === 'shifts',         'count' => count($shifts)],
    ['key' => 'holidays',       'label' => 'Holidays',            'url' => $base_url . '/hrm-v2/masters?tab=holidays',       'icon' => 'fa-solid fa-calendar-day',  'active' => $tab === 'holidays',       'count' => count($holidays)],
    ['key' => 'leave_types',    'label' => 'Leave Types (Rules)', 'url' => $base_url . '/hrm-v2/masters?tab=leave_types',    'icon' => 'fa-solid fa-list-check',    'active' => $tab === 'leave_types',    'count' => count($leaveTypes)],
    ['key' => 'leave_policies', 'label' => 'Leave Policies',      'url' => $base_url . '/hrm-v2/masters?tab=leave_policies', 'icon' => 'fa-solid fa-shield-halved', 'active' => $tab === 'leave_policies', 'count' => count($leavePolicies)],
    ['key' => 'weekly_offs',    'label' => 'Employee Weekly Off', 'url' => $base_url . '/hrm-v2/masters?tab=weekly_offs',    'icon' => 'fa-solid fa-calendar-week', 'active' => $tab === 'weekly_offs',    'count' => count($weeklyOffs)],
];
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <div class="row ">
        <!-- Left: Quick Create/Edit Form -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="fa-solid fa-plus-circle text-success me-1"></i>
                    <span id="masterFormTitle">Add / Update <?= ucwords(str_replace('_', ' ', $tab)) ?></span>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/masters/save" id="masterForm">
                        <input type="hidden" name="id" id="m_id" value="0">
                        <?php if ($tab === 'branches'): ?>
                            <input type="hidden" name="entity" value="branch">
                            <div class="mb-2"><label class="form-label small fw-semibold">Branch Name *</label><input type="text" name="name" id="m_name" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Branch Code (2-4 chars)</label><input type="text" name="branch_code" id="m_branch_code" class="form-control form-control-sm" placeholder="HQ"></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Address</label><input type="text" name="address" id="m_address" class="form-control form-control-sm"></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Latitude</label><input type="text" name="latitude" id="m_lat" class="form-control form-control-sm" placeholder="23.8103"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Longitude</label><input type="text" name="longitude" id="m_lng" class="form-control form-control-sm" placeholder="90.4125"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Geofence Radius (m)</label><input type="number" name="geofence_radius_m" id="m_rad" class="form-control form-control-sm" value="200"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Biometric IP</label><input type="text" name="biometric_ip" id="m_bio" class="form-control form-control-sm"></div>
                            </div>
                            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="require_geofence" id="m_reqg" value="1"><label class="form-check-label small" for="m_reqg">Require GPS Geofence for Mobile Punch</label></div>

                        <?php elseif ($tab === 'departments'): ?>
                            <input type="hidden" name="entity" value="department">
                            <div class="mb-2"><label class="form-label small fw-semibold">Department Name *</label><input type="text" name="name" id="m_name" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Department Code</label><input type="text" name="dept_code" id="m_dept_code" class="form-control form-control-sm" placeholder="HRM"></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Parent Department (Optional)</label>
                                <select name="parent_id" id="m_parent_id" class="form-select form-select-sm">
                                    <option value="">— Top Level —</option>
                                    <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= hrmV2E($d['name']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>

                        <?php elseif ($tab === 'designations'): ?>
                            <input type="hidden" name="entity" value="designation">
                            <div class="mb-2"><label class="form-label small fw-semibold">Designation Name *</label><input type="text" name="name" id="m_name" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Department</label>
                                <select name="department_id" id="m_dept_id" class="form-select form-select-sm">
                                    <option value="">— Any —</option>
                                    <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= hrmV2E($d['name']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>

                        <?php elseif ($tab === 'shifts'): ?>
                            <input type="hidden" name="entity" value="shift">
                            <div class="mb-2"><label class="form-label small fw-semibold">Shift Name *</label><input type="text" name="name" id="m_name" class="form-control form-control-sm" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Start Time</label><input type="time" name="start_time" id="m_start" class="form-control form-control-sm" value="09:30"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">End Time</label><input type="time" name="end_time" id="m_end" class="form-control form-control-sm" value="18:30"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Grace (mins)</label><input type="number" name="grace_minutes" id="m_grace" class="form-control form-control-sm" value="15"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Min Hours</label><input type="number" step="0.5" name="min_working_hours" id="m_minh" class="form-control form-control-sm" value="8"></div>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Default Weekly Off (All 7 Days)</label>
                                <select name="default_weekly_off" id="m_off" class="form-select form-select-sm">
                                    <?php foreach ($weekdays as $wd): ?><option value="<?= $wd ?>" <?= $wd === 'Friday' ? 'selected' : '' ?>><?= $wd ?></option><?php endforeach; ?>
                                </select>
                            </div>

                        <?php elseif ($tab === 'holidays'): ?>
                            <input type="hidden" name="entity" value="holiday">
                            <div class="mb-2"><label class="form-label small fw-semibold">Holiday Title *</label><input type="text" name="title" id="m_name" class="form-control form-control-sm" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Start Date</label><input type="date" name="start_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">End Date</label><input type="date" name="end_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Applies To</label><select name="applies_to" class="form-select form-select-sm"><option value="All">All Employees</option><option value="Department">Specific Department</option></select></div>

                        <?php elseif ($tab === 'leave_types'): ?>
                            <input type="hidden" name="entity" value="leave_type">
                            <div class="row g-2 mb-2">
                                <div class="col-8"><label class="form-label small fw-semibold">Leave Type Name *</label><input type="text" name="name" id="m_name" class="form-control form-control-sm" required></div>
                                <div class="col-4"><label class="form-label small fw-semibold">Code</label><input type="text" name="code" id="lt_code" class="form-control form-control-sm" placeholder="CL"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-4"><label class="form-label small fw-semibold">Days/Yr</label><input type="number" name="total_days" id="lt_total_days" class="form-control form-control-sm" value="14"></div>
                                <div class="col-4"><label class="form-label small fw-semibold">Max Carry</label><input type="number" name="max_carry_days" id="lt_max_carry" class="form-control form-control-sm" value="0"></div>
                                <div class="col-4"><label class="form-label small fw-semibold">Min Svc Days</label><input type="number" name="min_service_days" id="lt_min_svc" class="form-control form-control-sm" value="0"></div>
                            </div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Applicable Gender</label><select name="applicable_gender" id="lt_gender" class="form-select form-select-sm"><option value="All">All</option><option value="Male">Male</option><option value="Female">Female</option></select></div>
                            <div class="d-flex flex-wrap gap-3 mb-3 small">
                                <label><input type="checkbox" name="is_paid" id="lt_is_paid" value="1" checked> Paid</label>
                                <label><input type="checkbox" name="carry_forward" id="lt_carry" value="1"> Carry Forward</label>
                                <label><input type="checkbox" name="allow_half_day" id="lt_half" value="1" checked> Half-Day</label>
                                <label><input type="checkbox" name="requires_attachment" id="lt_att" value="1"> Attachment Req</label>
                                <label><input type="checkbox" name="is_duty_leave" id="lt_duty" value="1"> Duty Leave</label>
                                <label><input type="checkbox" name="is_active" id="lt_active" value="1" checked> Active</label>
                            </div>

                        <?php elseif ($tab === 'leave_policies'): ?>
                            <input type="hidden" name="entity" value="leave_policy">
                            <div class="mb-2"><label class="form-label small fw-semibold">Policy Name *</label><input type="text" name="policy_name" class="form-control form-control-sm" required placeholder="Standard 2026 Policy"></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Year</label><input type="number" name="applicable_year" class="form-control form-control-sm" value="<?= date('Y') ?>"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Sick Days</label><input type="number" name="sick_leave_days" class="form-control form-control-sm" value="14"></div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small fw-semibold">Casual Days</label><input type="number" name="casual_leave_days" class="form-control form-control-sm" value="10"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Max LWP Days</label><input type="number" name="lwp_max_days" class="form-control form-control-sm" value="60"></div>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Description</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>

                        <?php elseif ($tab === 'weekly_offs'): ?>
                            <input type="hidden" name="entity" value="weekly_off">
                            <div class="mb-2"><label class="form-label small fw-semibold">Employee *</label>
                                <select name="employee_id" class="form-select form-select-sm" required>
                                    <option value="">Select Employee...</option>
                                    <?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= hrmV2E($e['full_name']) ?> (<?= hrmV2E($e['employee_id']) ?>)</option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Weekly Off Day (All 7 Days Supported) *</label>
                                <select name="day_off_name" class="form-select form-select-sm" required>
                                    <?php foreach ($weekdays as $wd): ?><option value="<?= $wd ?>"><?= $wd ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-sm text-white w-100" style="background:#0f6b43;">
                            <i class="fa-solid fa-floppy-disk me-1"></i>Save Record
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right: Searchable Data Table -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><?= ucwords(str_replace('_', ' ', $tab)) ?> List</h6>
                    <input type="text" class="form-control form-control-sm" style="max-width:250px;" placeholder="Search records..." oninput="hrmV2FilterTable(this,'masterDataTable')">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" id="masterDataTable">
                        <?php if ($tab === 'branches'): ?>
                            <thead class="table-light"><tr><th>Branch</th><th>Code</th><th>Geofence GPS</th><th>Radius</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($branches as $b): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($b['name']) ?><div class="small text-muted"><?= hrmV2E($b['address'] ?? '') ?></div></td>
                                        <td><?= hrmV2E($b['branch_code'] ?? '—') ?></td>
                                        <td class="small"><?= !empty($b['latitude']) ? hrmV2E($b['latitude']) . ', ' . hrmV2E($b['longitude']) : '<span class="text-muted">Not set</span>' ?></td>
                                        <td class="small"><?= (int) ($b['geofence_radius_m'] ?? 200) ?>m <?= !empty($b['require_geofence']) ? '<span class="badge bg-success-subtle text-success">Enforced</span>' : '' ?></td>
                                        <td><?= hrmV2StatusBadge($b['status'] ?? 'Active') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php elseif ($tab === 'departments'): ?>
                            <thead class="table-light"><tr><th>Department</th><th>Code</th><th>Parent</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($departments as $d): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($d['name']) ?></td>
                                        <td><?= hrmV2E($d['dept_code'] ?? '—') ?></td>
                                        <td class="small text-muted"><?= hrmV2E($d['parent_name'] ?? 'Top Level') ?></td>
                                        <td><?= hrmV2StatusBadge($d['status'] ?? 'Active') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php elseif ($tab === 'designations'): ?>
                            <thead class="table-light"><tr><th>Designation</th><th>Department</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($designations as $dg): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($dg['name']) ?></td>
                                        <td class="small text-muted"><?= hrmV2E($dg['dept_name'] ?? 'General') ?></td>
                                        <td><?= hrmV2StatusBadge($dg['status'] ?? 'Active') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php elseif ($tab === 'shifts'): ?>
                            <thead class="table-light"><tr><th>Shift</th><th>Timing</th><th>Grace</th><th>Weekly Off</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($shifts as $s): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($s['name']) ?></td>
                                        <td class="small"><?= hrmV2E($s['start_time']) ?> – <?= hrmV2E($s['end_time']) ?></td>
                                        <td class="small"><?= (int) $s['grace_minutes'] ?> min</td>
                                        <td><span class="badge bg-info-subtle text-dark"><?= hrmV2E($s['default_weekly_off'] ?? 'Friday') ?></span></td>
                                        <td><?= hrmV2StatusBadge($s['status'] ?? 'Active') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php elseif ($tab === 'holidays'): ?>
                            <thead class="table-light"><tr><th>Title</th><th>Period</th><th>Applies To</th><th class="text-end">Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($holidays as $h): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($h['title']) ?></td>
                                        <td class="small"><?= hrmV2Date($h['start_date']) ?> → <?= hrmV2Date($h['end_date']) ?></td>
                                        <td class="small"><?= hrmV2E($h['applies_to']) ?></td>
                                        <td class="text-end">
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/masters/delete" class="d-inline" onsubmit="return confirm('Delete this holiday?')">
                                                <input type="hidden" name="entity" value="holiday"><input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                                                <button class="btn btn-xs btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php elseif ($tab === 'leave_types'): ?>
                            <thead class="table-light"><tr><th>Leave Type</th><th>Days</th><th>Paid</th><th>Rules</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($leaveTypes as $lt): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($lt['name']) ?> <?= !empty($lt['code']) ? '<span class="badge bg-light text-dark border">' . hrmV2E($lt['code']) . '</span>' : '' ?></td>
                                        <td><?= (int) $lt['total_days'] ?></td>
                                        <td><?= !empty($lt['is_paid']) ? '<span class="badge bg-success">Paid</span>' : '<span class="badge bg-secondary">Unpaid</span>' ?></td>
                                        <td class="small text-muted">
                                            <?= !empty($lt['allow_half_day']) ? 'Half-Day ' : '' ?>
                                            <?= !empty($lt['carry_forward']) ? 'Carry(' . (int) $lt['max_carry_days'] . ') ' : '' ?>
                                            <?= !empty($lt['requires_attachment']) ? 'DocReq ' : '' ?>
                                            <?= !empty($lt['is_duty_leave']) ? 'DutyLeave ' : '' ?>
                                        </td>
                                        <td><?= hrmV2StatusBadge(!empty($lt['is_active']) ? 'Active' : 'Inactive') ?></td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px;"
                                                    onclick='v2EditLeaveType(<?= json_encode($lt, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                <i class="fa-solid fa-pen me-1"></i>Edit
                                            </button>
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/masters/save" class="d-inline">
                                                <input type="hidden" name="entity" value="leave_type_toggle">
                                                <input type="hidden" name="id" value="<?= (int) $lt['id'] ?>">
                                                <input type="hidden" name="is_active" value="<?= !empty($lt['is_active']) ? 0 : 1 ?>">
                                                <button class="btn btn-xs <?= !empty($lt['is_active']) ? 'btn-outline-warning text-dark' : 'btn-outline-success' ?> py-0 px-2" style="font-size:11px;">
                                                    <?= !empty($lt['is_active']) ? 'Deactivate' : 'Activate' ?>
                                                </button>
                                            </form>
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/masters/delete" class="d-inline" onsubmit="return confirm('Delete this leave type and its unused balance rows? (Protected if any leave history exists)')">
                                                <input type="hidden" name="entity" value="leave_type">
                                                <input type="hidden" name="id" value="<?= (int) $lt['id'] ?>">
                                                <button class="btn btn-xs btn-outline-danger py-0 px-2" title="Delete unused leave type"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php elseif ($tab === 'leave_policies'): ?>
                            <thead class="table-light"><tr><th>Policy</th><th>Year</th><th>Sick / Casual / LWP</th><th class="text-end">Action</th></tr></thead>
                            <tbody>
                                <?php if (empty($leavePolicies)): ?><tr><td colspan="4" class="text-center text-muted py-3">No leave policies defined yet.</td></tr><?php endif; ?>
                                <?php foreach ($leavePolicies as $lp): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($lp['policy_name']) ?></td>
                                        <td><?= (int) $lp['applicable_year'] ?></td>
                                        <td class="small"><?= (int) $lp['sick_leave_days'] ?> / <?= (int) $lp['casual_leave_days'] ?> / <?= (int) ($lp['lwp_max_days'] ?? 30) ?></td>
                                        <td class="text-end">
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/masters/delete" class="d-inline" onsubmit="return confirm('Delete this policy?')">
                                                <input type="hidden" name="entity" value="leave_policy"><input type="hidden" name="id" value="<?= (int) $lp['id'] ?>">
                                                <button class="btn btn-xs btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php elseif ($tab === 'weekly_offs'): ?>
                            <thead class="table-light"><tr><th>Employee</th><th>Department</th><th>Weekly Off Day</th><th class="text-end">Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($weeklyOffs as $wo): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($wo['full_name']) ?> <span class="text-muted small">(<?= hrmV2E($wo['emp_code']) ?>)</span></td>
                                        <td class="small"><?= hrmV2E($wo['dept_name'] ?? '') ?></td>
                                        <td><span class="badge bg-info text-dark"><?= hrmV2E($wo['day_off_name']) ?></span></td>
                                        <td class="text-end">
                                            <form method="POST" action="<?= $base_url ?>/hrm-v2/masters/delete" class="d-inline" onsubmit="return confirm('Remove override?')">
                                                <input type="hidden" name="entity" value="weekly_off"><input type="hidden" name="id" value="<?= (int) $wo['id'] ?>">
                                                <button class="btn btn-xs btn-outline-danger py-0 px-2"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function v2EditLeaveType(lt) {
    if (!lt) return;
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = (v === null || v === undefined) ? '' : v; };
    const setChk = (id, v) => { const el = document.getElementById(id); if (el) el.checked = !!parseInt(v || 0, 10); };
    setVal('m_id', lt.id || 0);
    setVal('m_name', lt.name || '');
    setVal('lt_code', lt.code || '');
    setVal('lt_total_days', lt.total_days ?? 0);
    setVal('lt_max_carry', lt.max_carry_days ?? 0);
    setVal('lt_min_svc', lt.min_service_days ?? 0);
    setVal('lt_gender', lt.applicable_gender || 'All');
    setChk('lt_is_paid', lt.is_paid);
    setChk('lt_carry', lt.carry_forward);
    setChk('lt_half', lt.allow_half_day);
    setChk('lt_att', lt.requires_attachment);
    setChk('lt_duty', lt.is_duty_leave);
    setChk('lt_active', lt.is_active);
    const ttl = document.getElementById('masterFormTitle');
    if (ttl) ttl.textContent = 'Edit Leave Type: ' + (lt.name || '');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
