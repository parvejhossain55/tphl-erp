<?php
/**
 * HRM V2 — My Profile (Exact V1 /my-profile UX & Tab-Wise Edit Modal in TPHL-ERP-V2 Crystal Glass)
 * Features: Circular avatar with inline camera AJAX upload + click-to-zoom modal + safe initials fallback,
 * Profile Completion card with clickable checklist pills, Personal Info, Job Info, Office Branch, Bank Details,
 * 2026 Leave Balances, Year-to-Date Stats, Recent Activity & Tab-Wise Edit Modal.
 */
$base = $GLOBALS['base_url'] ?? '';
$fullName = (string) ($emp['full_name'] ?? 'Employee');
$initials = '';
foreach (preg_split('/\s+/', trim($fullName)) as $w) {
    if ($w !== '') $initials .= strtoupper(substr($w, 0, 1));
    if (strlen($initials) >= 2) break;
}
if ($initials === '') $initials = 'U';
$hasPhoto = !empty($photoUrl);
$pct = (int) ($completion ?? 0);
?>
<div class="app__slide-wrapper">
    <!-- Section Title -->
    <div class="section-header mb-3 d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <div class="section-title">My Profile</div>
            <div class="section-sub">Personal &amp; professional information</div>
        </div>
        <button type="button" class="btn btn-sm text-white rounded-pill px-3 shadow-sm btn-open-profile-edit"
                style="background:linear-gradient(135deg,#0f6b43,#12805f);"
                data-edit-tab="password" data-bs-toggle="modal" data-bs-target="#editProfileModal">
            <i class="fa-solid fa-key me-1"></i> Change Password
        </button>
    </div>

    <div class="row ">
        <!-- ══ 1. PROFILE HERO CARD ══ -->
        <div class="col-12">
            <div class="card__wrapper">
                <div class="d-flex align-items-center gap-4 flex-wrap">
                    <div class="position-relative d-inline-block flex-shrink-0" style="width:94px;height:94px;">
                        <img src="<?= $hasPhoto ? hrmV2E($photoUrl) : '' ?>"
                             id="v2ProfileAvatarImg"
                             alt="<?= hrmV2E($fullName) ?>"
                             title="Click to view full photo"
                             class="<?= $hasPhoto ? '' : 'd-none' ?>"
                             onerror="this.classList.add('d-none');document.getElementById('v2ProfileAvatarFallback').classList.remove('d-none');"
                             style="width:94px;height:94px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,0.92);box-shadow:0 6px 18px rgba(11,59,46,0.18);cursor:pointer;transition:transform 0.2s ease;" />
                        <div id="v2ProfileAvatarFallback"
                             class="<?= $hasPhoto ? 'd-none' : 'd-flex' ?> align-items-center justify-content-center fw-bold text-white"
                             style="width:94px;height:94px;border-radius:50%;background:linear-gradient(135deg,#0f6b43,#12805f);font-size:30px;border:3px solid rgba(255,255,255,0.92);box-shadow:0 6px 18px rgba(11,59,46,0.20);">
                            <?= hrmV2E($initials) ?>
                        </div>
                        <label for="v2ProfilePhotoInput"
                               id="v2BtnChangePhoto"
                               class="position-absolute d-flex align-items-center justify-content-center text-white"
                               title="Change Profile Photo"
                               style="bottom:2px;right:2px;width:32px;height:32px;background:#0f6b43;border-radius:50%;cursor:pointer;border:2px solid #fff;box-shadow:0 3px 10px rgba(0,0,0,0.25);transition:transform 0.2s ease;">
                            <i class="fa-solid fa-camera" id="v2CameraIcon" style="font-size:13px;"></i>
                            <div class="spinner-border spinner-border-sm text-white d-none" id="v2AvatarSpinner" role="status" style="width:14px;height:14px;border-width:2px;"></div>
                        </label>
                        <input type="file" id="v2ProfilePhotoInput" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" />
                    </div>

                    <div class="flex-grow-1" style="min-width:200px;">
                        <div class="profile-name"><?= hrmV2E($fullName) ?></div>
                        <div class="profile-role mt-1" style="color:#0f6b43;font-weight:600;"><?= hrmV2E($emp['desig_name'] ?? 'Staff') ?></div>
                        <div class="d-flex gap-2 mt-2 flex-wrap">
                            <span class="badge rounded-pill px-3 py-1" style="background:rgba(15,107,67,0.14);color:#0f6b43;border:1px solid rgba(15,107,67,0.25);">
                                <i class="bi bi-circle-fill me-1" style="font-size:0.48rem;"></i><?= hrmV2E(ucfirst($emp['employee_status'] ?? 'Active')) ?>
                            </span>
                            <span class="badge rounded-pill px-3 py-1" style="background:rgba(123,183,179,0.22);color:var(--v2-text);border:1px solid rgba(123,183,179,0.45);">
                                <i class="bi bi-building me-1"></i><?= hrmV2E($emp['dept_name'] ?? 'Unassigned') ?>
                            </span>
                            <?php if (!empty($emp['office_branch_label'])): ?>
                                <span class="badge rounded-pill px-3 py-1" style="background:rgba(15,118,110,0.14);color:#0f766e;border:1px solid rgba(15,118,110,0.28);">
                                    <i class="fa-solid fa-building-user me-1"></i><?= hrmV2E($emp['office_branch_label']) ?>
                                </span>
                            <?php endif; ?>
                            <span class="badge rounded-pill px-3 py-1" style="background:rgba(15,107,67,0.10);color:var(--v2-text-sec);border:1px solid var(--v2-divider);">
                                <i class="fa-regular fa-calendar-check me-1"></i><?= hrmV2E($weeklyOff ?? 'Friday') ?> OFF
                            </span>
                        </div>
                    </div>

                    <div class="ms-auto text-md-end">
                        <div class="small text-muted">Employee ID</div>
                        <div class="fw-bold" style="font-size:1.3rem;color:#0f6b43;font-family:var(--v2-font-heading);">
                            #<?= hrmV2E($emp['employee_id'] ?: ($emp['smart_employee_code'] ?: 'N/A')) ?>
                        </div>
                        <?php if (!empty($emp['joining_date']) && $emp['joining_date'] !== '0000-00-00'): ?>
                            <div class="small text-muted mt-1">
                                Joined: <?= date('F d, Y', strtotime($emp['joining_date'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ 2. PROFILE COMPLETION PROGRESS CARD (Exact V1 Clickable Checklist UX) ══ -->
        <div class="col-12">
            <div class="card__wrapper">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:38px;height:38px;border-radius:11px;background:<?= $pct >= 100 ? '#0f6b43' : '#12805f' ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:17px;">
                            <i class="fa-solid <?= $pct >= 100 ? 'fa-circle-check' : 'fa-chart-pie' ?>"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold">Profile Completion</h6>
                            <small class="text-muted"><?= (int) ($completedCount ?? 0) ?> of <?= (int) ($totalCompletionFields ?? 11) ?> required items completed</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge px-3 py-2 rounded-pill fw-bold"
                              style="background:<?= $pct >= 100 ? 'rgba(15,107,67,0.16);color:#0f6b43;' : 'rgba(200,162,74,0.20);color:#92400e;' ?>">
                            <?= $pct ?>% Complete
                        </span>
                        <button type="button"
                                class="btn btn-sm text-white d-inline-flex align-items-center gap-1 rounded-pill px-3 shadow-sm btn-open-profile-edit"
                                style="background:linear-gradient(135deg,#0f6b43,#12805f);"
                                data-edit-tab="personal" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="fa-solid fa-user-pen"></i> <?= $pct >= 100 ? 'Update Info' : 'Complete Profile' ?>
                        </button>
                    </div>
                </div>

                <div class="progress my-2" style="height:9px;border-radius:999px;">
                    <div class="progress-bar" role="progressbar"
                         style="width:<?= $pct ?>%;background:linear-gradient(90deg,#0f6b43,#2ec486);border-radius:999px;"
                         aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>

                <!-- Clickable Checklist Pills (Open Exact Matching Tab in Edit Modal!) -->
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <?php foreach (($completionFields ?? []) as $key => $item): ?>
                        <?php $targetTabKey = in_array($key, ['experience', 'responsibilities'], true) ? 'job' : 'personal'; ?>
                        <?php if ($item['filled']): ?>
                            <span class="badge d-inline-flex align-items-center gap-1 py-1 px-2 rounded-pill btn-open-profile-edit"
                                  style="background:rgba(15,107,67,0.13);color:#0f6b43;border:1px solid rgba(15,107,67,0.28);font-size:0.75rem;font-weight:600;cursor:pointer;"
                                  data-edit-tab="<?= $targetTabKey ?>" data-bs-toggle="modal" data-bs-target="#editProfileModal"
                                  title="Click to edit <?= hrmV2E($item['label']) ?>">
                                <i class="fa-solid fa-check"></i> <?= hrmV2E($item['label']) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge d-inline-flex align-items-center gap-1 py-1 px-2 rounded-pill btn-open-profile-edit"
                                  style="background:rgba(200,162,74,0.18);color:#92400e;border:1px dashed rgba(200,162,74,0.65);font-size:0.75rem;font-weight:600;cursor:pointer;"
                                  data-edit-tab="<?= $targetTabKey ?>" data-bs-toggle="modal" data-bs-target="#editProfileModal"
                                  title="Click to add <?= hrmV2E($item['label']) ?>">
                                <i class="fa-solid fa-plus"></i> Add <?= hrmV2E($item['label']) ?>
                            </span>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <span class="badge d-inline-flex align-items-center gap-1 py-1 px-2 rounded-pill btn-open-profile-edit"
                          style="background:rgba(123,183,179,0.20);color:#0f6b43;border:1px solid rgba(123,183,179,0.50);font-size:0.75rem;font-weight:600;cursor:pointer;"
                          data-edit-tab="branch" data-bs-toggle="modal" data-bs-target="#editProfileModal"
                          title="Optional — Click to update your Office Branch">
                        <i class="fa-solid fa-building-user"></i>
                        <?= !empty($emp['office_branch_label']) ? 'Office Branch: ' . hrmV2E($emp['office_branch_label']) : 'Set Office Branch' ?>
                        <small class="opacity-75">(Optional)</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- ══ 3. PERSONAL INFO CARD ══ -->
        <div class="col-lg-6">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-title mb-0"><i class="bi bi-person-lines-fill me-2 text-success"></i>Personal Info</div>
                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 rounded-pill btn-open-profile-edit"
                            data-edit-tab="personal" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                    </button>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?= hrmV2E($fullName) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Father's Name</div>
                        <div class="info-value"><?= !empty($emp['father_name']) ? hrmV2E($emp['father_name']) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date of Birth</div>
                        <div class="info-value"><?= (!empty($emp['dob']) && $emp['dob'] !== '0000-00-00') ? date('F d, Y', strtotime($emp['dob'])) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Contact Number</div>
                        <div class="info-value"><?= !empty($emp['phone']) ? hrmV2E($emp['phone']) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Emergency Number</div>
                        <div class="info-value"><?= !empty($emp['emergency_contact']) ? hrmV2E($emp['emergency_contact']) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value" style="font-size:12.5px;"><?= hrmV2E($emp['email'] ?: ($emp['login_email'] ?? 'N/A')) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Qualification</div>
                        <div class="info-value"><?= !empty($emp['qualification']) ? hrmV2E($emp['qualification']) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">NID Number</div>
                        <div class="info-value"><?= (!empty($emp['nid']) && $emp['nid'] !== 'N/A') ? hrmV2E($emp['nid']) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                    <?php if (!empty($emp['social_media1'])): ?>
                        <div class="info-item">
                            <div class="info-label">Social Media</div>
                            <div class="info-value">
                                <a href="<?= hrmV2E($emp['social_media1']) ?>" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>View Link
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="info-item" style="grid-column:1 / -1;">
                        <div class="info-label">Present Address</div>
                        <div class="info-value"><?= !empty($emp['address']) ? hrmV2E($emp['address']) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ 4. JOB INFORMATION CARD ══ -->
        <div class="col-lg-6">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-title mb-0"><i class="bi bi-briefcase-fill me-2 text-success"></i>Job Information</div>
                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 rounded-pill btn-open-profile-edit"
                            data-edit-tab="job" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                    </button>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Department</div>
                        <div class="info-value"><?= hrmV2E($emp['dept_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Designation</div>
                        <div class="info-value"><?= hrmV2E($emp['desig_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Employee Type</div>
                        <div class="info-value"><?= hrmV2E(ucfirst($emp['employee_type'] ?? 'Permanent')) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Shift &amp; Weekly Off</div>
                        <div class="info-value"><?= hrmV2E($emp['shift_name'] ?? 'Regular') ?> (<?= hrmV2E($weeklyOff ?? 'Friday') ?>)</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Office Branch</div>
                        <div class="info-value d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                <?= hrmV2E($emp['office_branch_label'] ?? 'Not set') ?>
                            </span>
                            <button type="button" class="btn btn-link p-0 text-success text-decoration-none small fw-semibold btn-open-profile-edit"
                                    data-edit-tab="branch" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                <i class="fa-solid fa-pen-to-square"></i> Change
                            </button>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Reporting Boss</div>
                        <div class="info-value"><?= hrmV2E($emp['reporting_name'] ?: ($emp['dept_head_name'] ?: 'HR Admin')) ?></div>
                    </div>
                    <?php if (!empty($yearsOfService)): ?>
                        <div class="info-item">
                            <div class="info-label">Years of Service</div>
                            <div class="info-value text-success"><?= hrmV2E($yearsOfService) ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="info-item">
                        <div class="info-label">Experience</div>
                        <div class="info-value"><?= (!empty($emp['experience']) && $emp['experience'] !== 'N/A') ? hrmV2E($emp['experience']) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                    <div class="info-item" style="grid-column:1 / -1;">
                        <div class="info-label">Key Responsibilities</div>
                        <div class="info-value" style="font-weight:500;font-size:13px;white-space:pre-line;line-height:1.5;"><?= (!empty($emp['responsibilities']) && $emp['responsibilities'] !== 'N/A') ? nl2br(hrmV2E($emp['responsibilities'])) : '<span class="text-warning small">Not set</span>' ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ 5. BANK DETAILS & 2026 LEAVE BALANCES ══ -->
        <div class="col-lg-6">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-title mb-0"><i class="fa-solid fa-building-columns me-2 text-success"></i>Bank Details</div>
                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 rounded-pill btn-open-profile-edit"
                            data-edit-tab="bank" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                    </button>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Bank Name</div>
                        <div class="info-value"><?= !empty($emp['bank_name']) ? hrmV2E($emp['bank_name']) : '<span class="text-muted small">Not set</span>' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Branch Name</div>
                        <div class="info-value"><?= !empty($emp['branch_name']) ? hrmV2E($emp['branch_name']) : '<span class="text-muted small">Not set</span>' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Account Holder</div>
                        <div class="info-value"><?= !empty($emp['account_holder_name']) ? hrmV2E($emp['account_holder_name']) : hrmV2E($fullName) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Account Number</div>
                        <div class="info-value"><?= !empty($emp['account_number']) ? hrmV2E($emp['account_number']) : '<span class="text-muted small">Not set</span>' ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="stat-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-title mb-0"><i class="fa-solid fa-calendar-days me-2 text-success"></i>Leave Balances (<?= date('Y') ?>)</div>
                    <a href="<?= $base ?>/hrm-v2/self-service" class="btn btn-sm btn-outline-success py-0 px-2 rounded-pill">Apply Leave</a>
                </div>
                <?php if (empty($balances)): ?>
                    <div class="text-muted small">No leave balances assigned yet.</div>
                <?php else: ?>
                    <div class="info-grid">
                        <?php foreach ($balances as $b):
                            $rem   = (float) ($b['remaining_days'] ?? 0);
                            $alloc = (float) ($b['total_days'] ?? 0);
                            $used  = max(0, $alloc - $rem);
                            $bPct  = $alloc > 0 ? min(100, (int) round(($rem / $alloc) * 100)) : 0;
                        ?>
                            <div class="info-item">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="info-label mb-0"><?= hrmV2E($b['leave_type_name']) ?></span>
                                    <span class="fw-bold text-success"><?= rtrim(rtrim(number_format($rem, 1), '0'), '.') ?> left</span>
                                </div>
                                <div class="small text-muted mb-1">Used <?= rtrim(rtrim(number_format($used, 1), '0'), '.') ?> / <?= rtrim(rtrim(number_format($alloc, 1), '0'), '.') ?> days</div>
                                <div class="progress" style="height:5px;">
                                    <div class="progress-bar" style="width:<?= $bPct ?>%;background:#0f6b43;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ══ 6. YEAR-TO-DATE STATS & RECENT ACTIVITY (Exact V1 UX!) ══ -->
        <div class="col-lg-6">
            <div class="stat-card h-100">
                <div class="section-title mb-3"><i class="bi bi-bar-chart-fill me-2 text-success"></i>Year-to-Date Stats</div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small fw-semibold">Overall Attendance</span>
                        <span class="small fw-bold text-success"><?= (int) ($attendancePct ?? 0) ?>%</span>
                    </div>
                    <div class="att-bar-wrap">
                        <div class="att-bar" style="width:<?= (int) ($attendancePct ?? 0) ?>%;background:#0f6b43;"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small fw-semibold">Task Completion Rate</span>
                        <span class="small fw-bold" style="color:#12805f;"><?= (int) ($taskPct ?? 0) ?>%</span>
                    </div>
                    <div class="att-bar-wrap">
                        <div class="att-bar" style="width:<?= (int) ($taskPct ?? 0) ?>%;background:#12805f;"></div>
                    </div>
                </div>
                <div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small fw-semibold">Leave Utilization</span>
                        <span class="small fw-bold" style="color:#7bb7b3;"><?= (int) ($leavePct ?? 0) ?>%</span>
                    </div>
                    <div class="att-bar-wrap">
                        <div class="att-bar" style="width:<?= (int) ($leavePct ?? 0) ?>%;background:#7bb7b3;"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="stat-card h-100">
                <div class="section-title mb-3"><i class="fa-solid fa-clock-rotate-left me-2 text-success"></i>Recent Activity</div>
                <?php if (!empty($recentActivity)): ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($recentActivity as $act):
                            $isLeave = ($act['activity_type'] ?? '') === 'leave';
                            $status  = ucfirst((string) ($act['status'] ?? ''));
                            $dateStr = !empty($act['activity_date']) ? date('M d, Y', strtotime($act['activity_date'])) : '';
                        ?>
                            <div class="info-item d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold small"><?= hrmV2E($act['title'] ?? '') ?></div>
                                    <div class="text-muted" style="font-size:11.5px;"><?= $isLeave ? 'Leave Application' : 'Task' ?> · <?= hrmV2E($dateStr) ?></div>
                                </div>
                                <span class="badge rounded-pill <?= strtolower($status) === 'approved' || strtolower($status) === 'completed' ? 'bg-success-subtle text-success' : 'bg-light text-dark border' ?>">
                                    <?= hrmV2E($status) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted small">No recent activity found.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ══ FULL PROFILE IMAGE ZOOM MODAL ══ -->
<div class="modal fade" id="v2ProfileImageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><?= hrmV2E($fullName) ?></h6>
                    <span class="text-muted small"><?= hrmV2E($emp['desig_name'] ?? '') ?> • <?= hrmV2E($emp['dept_name'] ?? '') ?></span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3">
                <img src="<?= hrmV2E($photoUrl) ?>" id="v2FullProfileImg" alt="Full Profile Photo"
                     class="img-fluid rounded-3" style="max-height:460px;object-fit:contain;" />
            </div>
        </div>
    </div>
</div>

<!-- ══ TAB-WISE COMPLETE / EDIT PROFILE MODAL (Exact V1 UX + Bank & Password Tabs!) ══ -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="editProfileModalLabel">
                        <i class="fa-solid fa-user-pen text-success me-2"></i>Complete / Edit Profile
                    </h5>
                    <small class="text-muted">Update your details tab-by-tab to maintain 100% profile completion.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Tab-Wise Navigation -->
                <ul class="nav nav-tabs mb-3" id="v2EditProfileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold" id="tab-edit-personal-btn" data-bs-toggle="tab" data-bs-target="#tabEditPersonal" type="button" role="tab">
                            <i class="fa-solid fa-user me-1"></i> Personal Info
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="tab-edit-job-btn" data-bs-toggle="tab" data-bs-target="#tabEditJob" type="button" role="tab">
                            <i class="fa-solid fa-briefcase me-1"></i> Job Info
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="tab-edit-branch-btn" data-bs-toggle="tab" data-bs-target="#tabEditBranch" type="button" role="tab">
                            <i class="fa-solid fa-building-user me-1"></i> Office Branch
                            <span class="badge bg-light text-muted border ms-1" style="font-size:9.5px;">Optional</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="tab-edit-bank-btn" data-bs-toggle="tab" data-bs-target="#tabEditBank" type="button" role="tab">
                            <i class="fa-solid fa-building-columns me-1"></i> Bank Details
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="tab-edit-password-btn" data-bs-toggle="tab" data-bs-target="#tabEditPassword" type="button" role="tab">
                            <i class="fa-solid fa-key me-1"></i> Password
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="v2EditProfileTabsContent">
                    <!-- Main Profile Form wrapping Personal, Job, Office Branch & Bank Tabs -->
                    <form id="v2EditProfileForm" method="POST" action="<?= $base ?>/hrm-v2/my-profile/update">
                        <input type="hidden" name="full_name" value="<?= hrmV2E($fullName) ?>">
                    </form>

                    <!-- Tab 1: Personal Info -->
                    <div class="tab-pane fade show active" id="tabEditPersonal" role="tabpanel">
                        <div class="row ">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Father's Name</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="father_name" value="<?= hrmV2E($emp['father_name'] ?? '') ?>" placeholder="Enter father's name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Contact Number</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="phone" value="<?= hrmV2E($emp['phone'] ?? '') ?>" placeholder="017XXXXXXXX">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Emergency Contact Number</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="emergency_contact" value="<?= hrmV2E($emp['emergency_contact'] ?? '') ?>" placeholder="018XXXXXXXX">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Date of Birth</label>
                                <input form="v2EditProfileForm" type="date" class="form-control" name="dob" value="<?= (!empty($emp['dob']) && $emp['dob'] !== '0000-00-00') ? hrmV2E($emp['dob']) : '' ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Qualification / Highest Degree</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="qualification" value="<?= hrmV2E($emp['qualification'] ?? '') ?>" placeholder="e.g. B.Sc in CSE, MBA">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Social Media Link (LinkedIn / Facebook)</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="social_media1" value="<?= hrmV2E($emp['social_media1'] ?? '') ?>" placeholder="https://linkedin.com/in/...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">NID Number</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="nid" value="<?= hrmV2E($emp['nid'] ?? '') ?>" placeholder="Enter NID number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Passport Number</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="pass_num" value="<?= hrmV2E($emp['pass_num'] ?? '') ?>" placeholder="Optional">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Present Address</label>
                                <textarea form="v2EditProfileForm" class="form-control" name="address" rows="2" placeholder="Enter present residential address"><?= hrmV2E($emp['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Job Info -->
                    <div class="tab-pane fade" id="tabEditJob" role="tabpanel">
                        <div class="row ">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Experience</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="experience" value="<?= hrmV2E($emp['experience'] ?? '') ?>" placeholder="e.g. 3 Years in Software Engineering">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Key Job Responsibilities</label>
                                <textarea form="v2EditProfileForm" class="form-control" name="responsibilities" rows="4" placeholder="Enter key job responsibilities..."><?= hrmV2E($emp['responsibilities'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Office Branch (Optional) -->
                    <div class="tab-pane fade" id="tabEditBranch" role="tabpanel">
                        <div class="info-item mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <div class="text-muted small">Current Office Branch</div>
                                <div class="fw-bold fs-6">
                                    <i class="fa-solid fa-building-user text-success me-1"></i>
                                    <?= !empty($emp['office_branch_label']) ? hrmV2E($emp['office_branch_label']) : 'Not assigned yet' ?>
                                </div>
                            </div>
                            <span class="badge bg-light text-muted border">Optional Field</span>
                        </div>
                        <label class="form-label fw-semibold">Select Office Branch</label>
                        <select form="v2EditProfileForm" class="form-select" name="office_branch_id">
                            <option value="">-- Keep Current / Optional --</option>
                            <?php $curBranchId = (int) ($emp['office_branch_id'] ?? 0); ?>
                            <?php foreach (($officeBranches ?? []) as $ob): ?>
                                <option value="<?= (int) $ob['id'] ?>" <?= ((int) $ob['id'] === $curBranchId) ? 'selected' : '' ?>>
                                    <?= hrmV2E($ob['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted d-block mt-2">
                            <i class="fa-solid fa-circle-info text-success me-1"></i>
                            Updating your Office Branch sets your primary home office (also used as your default Meal Office).
                        </small>
                    </div>

                    <!-- Tab 4: Bank Details -->
                    <div class="tab-pane fade" id="tabEditBank" role="tabpanel">
                        <div class="row ">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Bank Name</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="bank_name" value="<?= hrmV2E($emp['bank_name'] ?? '') ?>" placeholder="e.g. City Bank PLC">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Branch Name</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="branch_name" value="<?= hrmV2E($emp['branch_name'] ?? '') ?>" placeholder="e.g. Gulshan Branch">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Account Holder Name</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="account_holder_name" value="<?= hrmV2E($emp['account_holder_name'] ?? $fullName) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Account Number</label>
                                <input form="v2EditProfileForm" type="text" class="form-control" name="account_number" value="<?= hrmV2E($emp['account_number'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Tab 5: Change Password -->
                    <div class="tab-pane fade" id="tabEditPassword" role="tabpanel">
                        <form id="v2PasswordForm" method="POST" action="<?= $base ?>/hrm-v2/my-profile/password">
                            <div class="row ">
                                <div class="col-12">
                                    <label class="form-label fw-semibold">Current Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="current_password" required autocomplete="current-password">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">New Password (min 6 chars) <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="new_password" required minlength="6" autocomplete="new-password">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="confirm_password" required minlength="6" autocomplete="new-password">
                                </div>
                                <div class="col-12">
                                    <button type="submit" id="v2BtnSavePassword" class="btn text-white px-4" style="background:linear-gradient(135deg,#0f6b43,#12805f);">
                                        <i class="fa-solid fa-shield-halved me-1"></i> Update Password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-2 px-4" id="v2ProfileModalFooter">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="v2EditProfileForm" id="v2BtnSaveProfile" class="btn text-white d-inline-flex align-items-center gap-2 px-4"
                        style="background:linear-gradient(135deg,#0f6b43,#12805f);">
                    <span id="v2SaveProfileText">Save Information</span>
                    <div class="spinner-border spinner-border-sm text-white d-none" id="v2SaveProfileSpinner" role="status"></div>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const photoInput    = document.getElementById('v2ProfilePhotoInput');
    const avatarImg     = document.getElementById('v2ProfileAvatarImg');
    const avatarFallback= document.getElementById('v2ProfileAvatarFallback');
    const cameraIcon    = document.getElementById('v2CameraIcon');
    const avatarSpinner = document.getElementById('v2AvatarSpinner');
    const changeBtn     = document.getElementById('v2BtnChangePhoto');

    // Click avatar to zoom full image
    if (avatarImg) {
        avatarImg.addEventListener('click', function () {
            if (!avatarImg.src) return;
            const fullImg = document.getElementById('v2FullProfileImg');
            if (fullImg) fullImg.src = avatarImg.src;
            const modalEl = document.getElementById('v2ProfileImageModal');
            if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        });
    }

    // Instant AJAX photo upload
    if (photoInput) {
        photoInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'File Too Large', text: 'Please select an image smaller than 5MB.' });
                else alert('Please select an image smaller than 5MB.');
                this.value = '';
                return;
            }
            if (cameraIcon) cameraIcon.classList.add('d-none');
            if (avatarSpinner) avatarSpinner.classList.remove('d-none');
            if (changeBtn) changeBtn.style.pointerEvents = 'none';

            const fd = new FormData();
            fd.append('photo', file);
            fetch('<?= $base ?>/hrm-v2/my-profile/update-photo', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                if (cameraIcon) cameraIcon.classList.remove('d-none');
                if (avatarSpinner) avatarSpinner.classList.add('d-none');
                if (changeBtn) changeBtn.style.pointerEvents = 'auto';
                photoInput.value = '';
                if (data.success && data.photo_url) {
                    if (avatarImg) { avatarImg.src = data.photo_url; avatarImg.classList.remove('d-none'); }
                    if (avatarFallback) avatarFallback.classList.add('d-none');
                    const navAvatar = document.querySelector('.user__portfolio-thumb img');
                    if (navAvatar) navAvatar.src = data.photo_url;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Photo updated!', showConfirmButton: false, timer: 2200 });
                    }
                } else {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Upload Failed', text: data.message || 'Could not update photo.' });
                    else alert(data.message || 'Could not update photo.');
                }
            })
            .catch(() => {
                if (cameraIcon) cameraIcon.classList.remove('d-none');
                if (avatarSpinner) avatarSpinner.classList.add('d-none');
                if (changeBtn) changeBtn.style.pointerEvents = 'auto';
                photoInput.value = '';
            });
        });
    }

    // Tab-wise Edit Modal Activation
    const tabMap = {
        personal: 'tab-edit-personal-btn',
        job:      'tab-edit-job-btn',
        branch:   'tab-edit-branch-btn',
        bank:     'tab-edit-bank-btn',
        password: 'tab-edit-password-btn'
    };
    const modalFooter = document.getElementById('v2ProfileModalFooter');
    function syncFooterVisibility(tabId) {
        if (!modalFooter) return;
        modalFooter.style.display = (tabId === 'tab-edit-password-btn') ? 'none' : '';
    }
    document.querySelectorAll('#v2EditProfileTabs button[data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () { syncFooterVisibility(btn.id); });
    });
    document.querySelectorAll('.btn-open-profile-edit').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            const key = this.getAttribute('data-edit-tab') || 'personal';
            const tabBtn = document.getElementById(tabMap[key] || 'tab-edit-personal-btn');
            if (tabBtn) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Tab) bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                else tabBtn.click();
                syncFooterVisibility(tabBtn.id);
            }
        });
    });

    // AJAX Profile Info Save
    const editForm = document.getElementById('v2EditProfileForm');
    if (editForm) {
        editForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn  = document.getElementById('v2BtnSaveProfile');
            const txt  = document.getElementById('v2SaveProfileText');
            const spin = document.getElementById('v2SaveProfileSpinner');
            if (txt) txt.textContent = 'Saving...';
            if (spin) spin.classList.remove('d-none');
            if (btn) btn.disabled = true;

            fetch(editForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new FormData(editForm)
            })
            .then(r => r.json())
            .then(data => {
                if (txt) txt.textContent = 'Save Information';
                if (spin) spin.classList.add('d-none');
                if (btn) btn.disabled = false;
                if (data.success) {
                    const modalEl = document.getElementById('editProfileModal');
                    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        const inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) inst.hide();
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Profile Updated', text: data.message, timer: 1400, showConfirmButton: false })
                            .then(() => window.location.reload());
                    } else {
                        window.location.reload();
                    }
                } else {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Update Failed', text: data.message || 'Could not save.' });
                    else alert(data.message || 'Could not save.');
                }
            })
            .catch(() => {
                if (txt) txt.textContent = 'Save Information';
                if (spin) spin.classList.add('d-none');
                if (btn) btn.disabled = false;
            });
        });
    }

    // AJAX Password Change
    const pwForm = document.getElementById('v2PasswordForm');
    if (pwForm) {
        pwForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = document.getElementById('v2BtnSavePassword');
            if (btn) btn.disabled = true;
            fetch(pwForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new FormData(pwForm)
            })
            .then(r => r.json())
            .then(data => {
                if (btn) btn.disabled = false;
                if (data.success) {
                    pwForm.reset();
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: 'Password Updated', text: data.message, timer: 1600, showConfirmButton: false });
                    else alert(data.message);
                } else {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Failed to update password.' });
                    else alert(data.message || 'Failed to update password.');
                }
            })
            .catch(() => { if (btn) btn.disabled = false; });
        });
    }
});
</script>
