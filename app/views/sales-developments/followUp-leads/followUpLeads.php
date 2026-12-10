<?php
$baseUrl = $GLOBALS['base_url'] ?? '';
$fuAgentList = $teamMembers ?? ($assignedUsers ?? ($transferableUsers ?? []));
$fuTransferUsers = $transferableUsers ?? $fuAgentList;
$fuCurrentUserId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
$fuCurrentUserRole = (int)($_SESSION['user']['role_id'] ?? 0);
$leadIdInt = (int)($selected_lead_id ?? ($leadMeta['id'] ?? 0));
$leadNameDisplay = $leadMeta['full_name'] ?? ('Lead #' . $leadIdInt);
$leadPhoneRaw = $leadMeta['phone'] ?? '';
$leadPhoneClean = preg_replace('/[^0-9+]/', '', (string)$leadPhoneRaw);
$leadOwnerDisplay = !empty($leadMeta['assigned_to_name']) ? ('Assigned to ' . $leadMeta['assigned_to_name']) : 'Unassigned';
$leadProjectDisplay = $leadMeta['project_name'] ?? '';
$leadStatusDisplay = $leadMeta['lead_type'] ?? 'Pending';
$safeBackUrl = !empty($backUrl) ? $backUrl : ($baseUrl . '/my-assigned-leads');
?>

<style>
.fup-page {
    max-width: 960px;
    margin: 0 auto;
    padding-bottom: 7rem;
}
.fup-topbar {
    position: sticky;
    top: 0;
    z-index: 25;
    background: rgba(255, 255, 255, 0.97);
    backdrop-filter: blur(8px);
    border: 1px solid #e2eae5;
    border-radius: 14px;
    padding: 11px 14px;
    margin-bottom: 12px;
    box-shadow: 0 4px 14px rgba(13, 59, 38, 0.06);
}
.fup-back-btn {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    border: 1px solid #d4e8dc;
    background: #eef7f2;
    color: #0d5c37;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    flex-shrink: 0;
    transition: background 0.15s ease;
}
.fup-back-btn:hover {
    background: #dceee4;
    color: #094429;
}
.fup-call-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 12px;
    border-radius: 10px;
    background: #e9f6ef;
    border: 1px solid #bfe3cf;
    color: #0b6e41;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}
.fup-call-chip:hover {
    background: #d7eee2;
    color: #084e2e;
}
.fup-lead-banner {
    background: linear-gradient(135deg, #0b3b24 0%, #0f5634 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 14px 16px;
    margin-bottom: 12px;
    box-shadow: 0 6px 18px rgba(11, 59, 36, 0.14);
}
.fup-lead-banner .fup-banner-sub {
    font-size: 11.5px;
    color: #b8d9c8;
}
.fup-section-card {
    background: #ffffff;
    border: 1px solid #e1e8e4;
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.025);
}
.fup-section-title {
    font-size: 0.96rem;
    font-weight: 700;
    color: #132a1e;
}
.fup-pill-badge {
    font-size: 11.5px;
    font-weight: 600;
    padding: 3px 11px;
    border-radius: 8px;
    background: #eaf5ef;
    color: #0b6e41;
    border: 1px solid #9fd4b8;
}
.fup-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px 16px;
}
.fup-grid-pres-top {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 12px 16px;
}
.fup-grid-pres-mid {
    display: grid;
    grid-template-columns: 1.1fr 1.4fr;
    gap: 12px 16px;
}
@media (max-width: 767.98px) {
    .fup-grid-2,
    .fup-grid-pres-top,
    .fup-grid-pres-mid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    .fup-section-card {
        padding: 14px;
    }
    .fup-desktop-table { display: none !important; }
    .fup-mobile-list { display: block !important; }
}
@media (min-width: 768px) {
    .fup-desktop-table { display: block !important; }
    .fup-mobile-list { display: none !important; }
}
.fup-page .form__input-title {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #2c3e35;
    margin-bottom: 5px;
}
.fup-page .form-control,
.fup-page .form-select {
    width: 100%;
    border: 1px solid #d5ddd8;
    border-radius: 10px;
    font-size: 14px;
    color: #162920;
    background-color: #ffffff;
    padding: 8px 12px;
    min-height: 42px;
    box-shadow: none;
}
.fup-page textarea.form-control {
    min-height: 70px;
}
.fup-page .form-control:focus,
.fup-page .form-select:focus {
    border-color: #0b6e41;
    box-shadow: 0 0 0 3px rgba(11, 110, 65, 0.12);
}
.fup-pill-btn {
    border: 1px solid #d8e1dc;
    background: #f8faf9;
    color: #3f4f47;
    border-radius: 10px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    min-height: 40px;
    transition: all 0.15s ease;
}
.fup-pill-btn:hover {
    border-color: #79c49d;
    color: #0b6e41;
    background: #f2faf6;
}
.fup-pill-btn.active {
    background: #e7f5ee;
    color: #0b6e41;
    border-color: #0b6e41;
    font-weight: 700;
    box-shadow: 0 2px 6px rgba(11, 110, 65, 0.12);
}
.fup-talk-box {
    background: #f3f9f6;
    border: 1px solid #d7ebe1;
    border-radius: 12px;
    padding: 13px 15px;
}
.fup-talk-input {
    width: 76px !important;
    min-height: 42px !important;
    padding: 6px 8px !important;
    font-size: 1.1rem !important;
    font-weight: 700 !important;
    color: #0b6e41 !important;
    text-align: center;
}
.fup-sticky-footer {
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 30;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(8px);
    border-top: 1px solid #dce6e0;
    padding: 10px 16px;
    box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.06);
}
.fup-sticky-footer-inner {
    max-width: 960px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}
.fup-btn-cancel {
    background: #e9f4ee;
    color: #0b6e41;
    border: 1px solid #cfe7d9;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 600;
    padding: 10px 18px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.fup-btn-save {
    background: #0c6b3d;
    color: #ffffff;
    border: 1px solid #0c6b3d;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    padding: 10px 22px;
    min-height: 42px;
}
.fup-btn-save:hover {
    background: #095631;
    color: #ffffff;
}
@media (max-width: 575.98px) {
    .fup-sticky-footer .fup-req-note { display: none; }
    .fup-sticky-footer-inner { justify-content: stretch; }
    .fup-sticky-footer-actions { width: 100%; display: grid !important; grid-template-columns: 1fr 2fr; gap: 8px; }
}
.fup-history-card {
    border: 1px solid #e2eae5;
    border-radius: 12px;
    padding: 12px 14px;
    background: #ffffff;
    margin-bottom: 10px;
}
.fup-note-box {
    background: #f8faf9;
    border-left: 3px solid #0d6b3d;
    border-radius: 6px;
    padding: 8px 10px;
    font-size: 12.5px;
    color: #1e293b;
    white-space: pre-wrap;
    word-break: break-word;
}
</style>

<div class="main-content app-content">
    <div class="container-fluid pt-3">
        <div class="fup-page">

            <!-- Sticky App-Style Top Bar -->
            <div class="fup-topbar d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <a href="<?= htmlspecialchars($safeBackUrl) ?>" class="fup-back-btn" title="Go Back">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <div class="min-w-0">
                        <h5 class="mb-0 fw-bold text-dark text-truncate" id="fuPageTitle" style="font-size: 16px;">Create Follow Up</h5>
                        <div class="text-muted text-truncate" id="fuModalSubtitle" style="font-size: 11.5px;">
                            Sales CRM / Lead LD-<?= $leadIdInt ?>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <?php if ($leadIdInt > 0): ?>
                        <button type="button"
                            class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1 viewLeadHistoryBtn"
                            data-lead-id="<?= $leadIdInt ?>"
                            title="Lead History"
                            style="border-radius: 10px; padding: 7px 12px; font-size: 12.5px; font-weight: 600; white-space: nowrap;">
                            <i class="bi bi-clock-history"></i>
                            <span class="d-none d-sm-inline">Lead History</span>
                        </button>
                    <?php endif; ?>
                    <?php if ($leadPhoneClean !== ''): ?>
                        <a href="tel:<?= htmlspecialchars($leadPhoneClean) ?>" class="fup-call-chip">
                            <i class="fa-solid fa-phone"></i>
                            <span class="d-none d-sm-inline"><?= htmlspecialchars($leadPhoneRaw) ?></span>
                            <span class="d-inline d-sm-none">Call</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Lead Context Banner -->
            <div class="fup-lead-banner d-flex flex-wrap justify-content-between align-items-center gap-2" id="fuLeadContextBanner">
                <div>
                    <div class="fw-bold" style="font-size: 15.5px;" id="fuBannerLeadName"><?= htmlspecialchars($leadNameDisplay) ?></div>
                    <div class="fup-banner-sub" id="fuBannerLeadCode">
                        Lead ID LD-<?= $leadIdInt ?><?= $leadPhoneRaw ? ' • ' . htmlspecialchars($leadPhoneRaw) : '' ?>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-white bg-opacity-10 border border-white border-opacity-25 text-white fw-normal px-2 py-1" id="fuBannerOwner">
                        <?= htmlspecialchars($leadOwnerDisplay) ?>
                    </span>
                    <?php if ($leadProjectDisplay !== ''): ?>
                        <span class="badge bg-white bg-opacity-10 border border-white border-opacity-25 text-white fw-normal px-2 py-1" id="fuBannerProject">
                            <?= htmlspecialchars($leadProjectDisplay) ?>
                        </span>
                    <?php else: ?>
                        <span class="badge bg-white bg-opacity-10 border border-white border-opacity-25 text-white fw-normal px-2 py-1 d-none" id="fuBannerProject"></span>
                    <?php endif; ?>
                    <span class="badge bg-success border border-white border-opacity-25 px-2 py-1" id="fuBannerLeadStatus">
                        <?= htmlspecialchars($leadStatusDisplay) ?>
                    </span>
                </div>
            </div>

            <!-- Edit Mode Alert Banner -->
            <div id="followUpEditModeAlert" class="alert alert-warning py-2 px-3 mb-3 align-items-center justify-content-between" style="display: none; border-radius: 12px;">
                <div style="font-size: 13px;">
                    <i class="fa-solid fa-pen-to-square me-1 text-warning-emphasis"></i>
                    <strong>Editing Follow Up #<span id="followUpEditIdDisplay"></span></strong>
                    <span class="text-muted ms-1 fs-12">(By: <span id="followUpEditCreatorDisplay"></span>)</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-dark py-1 px-2" id="cancelFollowUpEditBtn">
                    <i class="fa-solid fa-xmark me-1"></i> Cancel Edit
                </button>
            </div>

            <!-- Datalist for Interested Locations -->
            <datalist id="interestedLocationsList">
                <?php foreach (($interestedLocations ?? []) as $loc): ?>
                    <option value="<?= htmlspecialchars($loc) ?>"></option>
                <?php endforeach; ?>
            </datalist>

            <form id="createFollowUpForm" action="<?= $baseUrl ?>/store-follow-up" method="POST">
                <input type="hidden" name="lead_id" id="createFollowUpLeadId" value="<?= $leadIdInt ?>">
                <input type="hidden" name="id" id="createFollowUpEditId" value="">
                <input type="hidden" name="is_ajax" value="1">
                <input type="hidden" name="assigned_with" value="<?= $fuCurrentUserId ?: 1 ?>">
                <input type="hidden" name="created_by" value="<?= $fuCurrentUserId ?: 1 ?>">
                <input type="hidden" name="talk_time_seconds" id="fuUnifiedDurationSeconds" value="">

                <!-- Card 1: Activity details -->
                <div class="fup-section-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fup-section-title">Activity details</span>
                        <span class="fup-pill-badge" id="fuActivityTypeBadge">Select Type</span>
                    </div>
                    <div class="fup-grid-2">
                        <!-- Follow Up Type -->
                        <div>
                            <label class="form__input-title">Follow Up Type</label>
                            <select name="follow_up_type" id="fuFollowUpTypeSelect" class="form-select">
                                <option value="">Select Type</option>
                                <option value="Call">Call</option>
                                <option value="Site Visit">Site Visit</option>
                                <option value="Online Presentation">Online Presentation</option>
                                <optgroup label="Other / Specific Channels">
                                    <option value="Inbound Call">Inbound Call</option>
                                    <option value="Phone Call">Phone Call</option>
                                    <option value="WA Call">WA Call</option>
                                    <option value="Imo Call">Imo Call</option>
                                    <option value="Messenger Call">Messenger Call</option>
                                    <option value="Messenger Conversesion">Messenger Conversesion</option>
                                    <option value="WA Conversesion">WA Conversesion</option>
                                    <option value="WhatsApp Message">WhatsApp Message</option>
                                    <option value="Imo Message">Imo Message</option>
                                    <option value="Phone Massaging">Phone Massaging</option>
                                    <option value="Email">Email</option>
                                    <option value="Number Off">Number Off</option>
                                    <option value="Wrong Number">Wrong Number</option>
                                    <option value="Invalid Number">Invalid Number</option>
                                    <option value="Face To Face">Face To Face</option>
                                    <option value="call">Call (Legacy)</option>
                                    <option value="visit">Visit (Legacy)</option>
                                    <option value="meeting">Meeting (Legacy)</option>
                                    <option value="whatsapp">WhatsApp (Legacy)</option>
                                </optgroup>
                            </select>
                        </div>

                        <!-- Follow Up Date -->
                        <div>
                            <label class="form__input-title">Follow Up Date <span class="text-danger">*</span></label>
                            <input type="date" name="follow_up_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <!-- Follow Up Time -->
                        <div>
                            <label class="form__input-title">Follow Up Time</label>
                            <input type="time" name="follow_up_time" class="form-control">
                        </div>

                        <!-- Follow Up Status -->
                        <div>
                            <label class="form__input-title">Follow Up Status</label>
                            <select name="status" class="form-select">
                                <option value="">Select Status</option>
                                <option value="pending" selected>Pending</option>
                                <option value="completed">Completed</option>
                                <option value="missed">Missed</option>
                                <option value="canceled">Canceled</option>
                            </select>
                        </div>

                        <!-- Project -->
                        <div>
                            <label class="form__input-title">Project</label>
                            <select name="project_id" id="createFollowUpProjectSelect" class="form-select select2-no-scroll" data-placeholder="Select Project">
                                <option value="">Select Project</option>
                                <?php foreach (($projects ?? []) as $project): ?>
                                    <?php
                                    $isRestricted = in_array($project['project_sale_status'] ?? '', ['Sold Out', 'Upcoming'], true);
                                    $statusSuffix = !empty($project['project_sale_status']) ? " ({$project['project_sale_status']})" : '';
                                    $selProj = (!empty($leadMeta['project_id']) && (int)$leadMeta['project_id'] === (int)$project['id']) ? 'selected' : '';
                                    ?>
                                    <option value="<?= (int)$project['id'] ?>" <?= $selProj ?> <?= $isRestricted ? 'disabled style="color: red;"' : '' ?>>
                                        <?= htmlspecialchars($project['name']) ?><?= htmlspecialchars($statusSuffix) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Flat / Unit -->
                        <div>
                            <label class="form__input-title">Flat / Unit</label>
                            <select id="createFollowUpFlatSelect" name="flat_id" class="form-select select2-no-scroll" data-placeholder="Select Flat">
                                <option value="">Select Flat</option>
                            </select>
                        </div>

                        <!-- Lead Status -->
                        <div>
                            <label class="form__input-title">Lead Status</label>
                            <select name="lead_status" id="createModalLeadStatus" class="form-select">
                                <option value="">Select Status</option>
                                <?php
                                $fuStatuses = [
                                    'No Response', 'Pending', 'Qualification in Progress', 'Potential', 'High Potential',
                                    'Visit Scheduled', 'Visit Completed', 'Interested in Other Location', 'Lead Transferred',
                                    'Not Interested', 'Invalid Lead'
                                ];
                                foreach ($fuStatuses as $st): ?>
                                    <option value="<?= htmlspecialchars($st) ?>"><?= htmlspecialchars($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Interested Location Name -->
                        <div id="createModalInterestedLocationDiv" style="display: none;">
                            <label class="form__input-title">Interested Location Name <span class="text-danger">*</span></label>
                            <input type="text" name="interested_location_name" id="createModalInterestedLocationName" class="form-control" list="interestedLocationsList" placeholder="Select or type location name...">
                        </div>

                        <!-- Team Re-assign -->
                        <div id="createModalReassignTeamDiv" style="display: none;">
                            <label class="form__input-title">Re-assigned to (Team)</label>
                            <select name="team_id" id="createModalReassignTeamId" class="form-select">
                                <option value="">Select Team</option>
                                <?php foreach (($teams ?? []) as $team): ?>
                                    <option value="<?= (int)$team['id'] ?>"><?= htmlspecialchars($team['name'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Transfer To User -->
                        <div id="createModalTransferUserDiv" style="display: none;">
                            <label class="form__input-title">Transfer To (User)</label>
                            <select name="transfer_to_user_id" id="createModalTransferUserId" class="form-select select2">
                                <option value="">Search user...</option>
                                <?php foreach ($fuTransferUsers as $u): ?>
                                    <option value="<?= (int)$u['id'] ?>">
                                        <?= htmlspecialchars($u['full_name'] ?? '') ?>
                                        <?php if (!empty($u['employee_id'])): ?>#EMP-<?= (int)$u['employee_id'] ?><?php endif; ?>
                                        <?= !empty($u['role_name']) ? '(' . htmlspecialchars($u['role_name']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Card 2A: Call details -->
                <div class="fup-section-card" id="fuCallDetailsCard" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fup-section-title">Call details</span>
                        <span class="fup-pill-badge" id="fuCallOutcomeBadge">Select Outcome</span>
                    </div>
                    <input type="hidden" name="call_outcome" id="fuCallOutcomeInput" value="">
                    <div class="mb-3">
                        <label class="form__input-title d-block mb-2">Call Outcome <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-2" id="fuCallOutcomePills">
                            <button type="button" class="fup-pill-btn" data-val="Connected">Connected</button>
                            <button type="button" class="fup-pill-btn" data-val="No Response">No Response</button>
                            <button type="button" class="fup-pill-btn" data-val="Busy">Busy</button>
                            <button type="button" class="fup-pill-btn" data-val="Wrong Number">Wrong Number</button>
                        </div>
                    </div>
                    <div id="fuTalkTimeWrap" class="fup-talk-box" style="display: none;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="small fw-semibold text-dark mb-1">Talk Time <span class="text-danger">*</span></div>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" name="talk_time_min" id="fuTalkMin" class="form-control fup-talk-input" min="0" max="999" inputmode="numeric" placeholder="00">
                                    <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">min</span>
                                    <input type="number" name="talk_time_sec" id="fuTalkSec" class="form-control fup-talk-input" min="0" max="59" inputmode="numeric" placeholder="00">
                                    <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">sec</span>
                                </div>
                            </div>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2" style="border-radius: 8px; font-weight: 600;">Required</span>
                        </div>
                        <div class="text-muted mt-2" style="font-size: 11.5px;">Talk Time is mandatory when Call Outcome is Connected.</div>
                    </div>
                    <div id="fuNoTalkTimeHint" class="text-muted small" style="display: none;">
                        This attempt contributes no talk time (duration is optional).
                    </div>
                </div>

                <!-- Card 2B: Site visit -->
                <div class="fup-section-card" id="fuSiteVisitCard" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fup-section-title">Site visit</span>
                        <span class="fup-pill-badge" id="fuVisitCodeBadge">Visit ID Auto</span>
                    </div>
                    <input type="hidden" name="visit_type" id="fuVisitTypeInput" value="Self Visit">
                    <input type="hidden" name="visit_status" id="fuVisitStatusInput" value="Scheduled">
                    <div class="fup-grid-2 mb-3">
                        <div>
                            <label class="form__input-title d-block mb-1">Visit Type</label>
                            <div class="d-flex flex-wrap gap-2" id="fuVisitTypePills">
                                <button type="button" class="fup-pill-btn active" data-val="Self Visit">Self Visit</button>
                                <button type="button" class="fup-pill-btn" data-val="Collaboration Visit">Collaboration Visit</button>
                            </div>
                        </div>
                        <div>
                            <label class="form__input-title d-block mb-1">Visit Status</label>
                            <div class="d-flex flex-wrap gap-2" id="fuVisitStatusPills">
                                <button type="button" class="fup-pill-btn active" data-val="Scheduled">Scheduled</button>
                                <button type="button" class="fup-pill-btn" data-val="Conducted">Conducted</button>
                                <button type="button" class="fup-pill-btn" data-val="Cancelled">Cancelled</button>
                                <button type="button" class="fup-pill-btn" data-val="No-show">No-show</button>
                            </div>
                        </div>
                        <div>
                            <label class="form__input-title">Visit Owner</label>
                            <select name="visit_owner_id" id="fuVisitOwnerSelect" class="form-select">
                                <option value="">Select Visit Owner</option>
                                <?php foreach ($fuTransferUsers as $u): ?>
                                    <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['full_name'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form__input-title">Visit Conducted By</label>
                            <select name="visit_conducted_by_id" id="fuVisitConductedBySelect" class="form-select">
                                <option value="">Select Agent</option>
                                <?php foreach ($fuTransferUsers as $u): ?>
                                    <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['full_name'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form__input-title">Scheduled Visit</label>
                            <input type="datetime-local" name="scheduled_visit_at" id="fuScheduledVisitAt" class="form-control">
                        </div>
                        <div>
                            <label class="form__input-title">Actual Visit</label>
                            <input type="datetime-local" name="actual_visit_at" id="fuActualVisitAt" class="form-control">
                            <div class="text-muted mt-1" id="fuActualVisitHint" style="font-size: 11px;">Recorded when the visit is conducted.</div>
                        </div>
                    </div>
                    <div id="fuVisitDurationWrap" class="fup-talk-box mb-2">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="small fw-semibold text-dark mb-1">Visit Time Spent <span class="text-danger" id="fuVisitDurReqStar" style="display:none;">*</span></div>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" id="fuVisitDurMin" class="form-control fup-talk-input" min="0" max="999" inputmode="numeric" placeholder="00">
                                    <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">min</span>
                                    <input type="number" id="fuVisitDurSec" class="form-control fup-talk-input" min="0" max="59" inputmode="numeric" placeholder="00">
                                    <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">sec</span>
                                </div>
                            </div>
                            <span class="badge bg-white text-secondary border px-3 py-2" id="fuVisitDurBadge" style="border-radius: 8px; font-weight: 500;">Optional</span>
                        </div>
                        <div class="text-muted mt-2" id="fuVisitDurHint" style="font-size: 11.5px;">Optional for Scheduled/Cancelled visits. Required when Conducted.</div>
                    </div>
                    <div class="text-muted" style="font-size: 11px;">
                        The same Visit ID appears for both agents. A self visit uses the same agent in both roles.
                    </div>
                </div>

                <!-- Card 2C: Online presentation -->
                <div class="fup-section-card" id="fuOnlinePresCard" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fup-section-title">Online presentation</span>
                        <span class="fup-pill-badge" id="fuPresStatusBadge">Pending</span>
                    </div>
                    <input type="hidden" name="presentation_offered" id="fuPresOfferedInput" value="">
                    <input type="hidden" name="presentation_offer_response" id="fuPresOfferRespInput" value="">
                    <input type="hidden" name="presentation_status" id="fuPresStatusInput" value="">
                    <input type="hidden" name="presentation_platform" id="fuPresPlatformInput" value="">
                    <input type="hidden" name="presentation_feedback" id="fuPresFeedbackInput" value="">
                    <div class="fup-grid-pres-top mb-3">
                        <div>
                            <label class="form__input-title d-block mb-1">Presentation Offered?</label>
                            <div class="d-flex flex-wrap gap-2" id="fuPresOfferedPills">
                                <button type="button" class="fup-pill-btn" data-val="Yes">Yes</button>
                                <button type="button" class="fup-pill-btn" data-val="No">No</button>
                            </div>
                        </div>
                        <div>
                            <label class="form__input-title d-block mb-1">Client Response to Offer</label>
                            <div class="d-flex flex-wrap gap-2" id="fuPresOfferRespPills">
                                <button type="button" class="fup-pill-btn" data-val="Interested">Interested</button>
                                <button type="button" class="fup-pill-btn" data-val="Not Interested">Not Interested</button>
                                <button type="button" class="fup-pill-btn" data-val="No Response">No Response</button>
                            </div>
                        </div>
                    </div>
                    <div class="fup-grid-pres-mid mb-3">
                        <div>
                            <label class="form__input-title d-block mb-1">Presentation Status</label>
                            <div class="d-flex flex-wrap gap-2" id="fuPresStatusPills">
                                <button type="button" class="fup-pill-btn" data-val="Scheduled">Scheduled</button>
                                <button type="button" class="fup-pill-btn" data-val="Conducted">Conducted</button>
                                <button type="button" class="fup-pill-btn" data-val="Declined">Declined</button>
                            </div>
                        </div>
                        <div>
                            <label class="form__input-title d-block mb-1">Presentation Platform</label>
                            <div class="d-flex flex-wrap gap-2" id="fuPresPlatformPills">
                                <button type="button" class="fup-pill-btn" data-val="Google Meet">Google Meet</button>
                                <button type="button" class="fup-pill-btn" data-val="WhatsApp Screen Sharing">WhatsApp Screen Sharing</button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="form__input-title d-block mb-1">Presentation Feedback</label>
                        <div class="d-flex flex-wrap gap-2" id="fuPresFeedbackPills">
                            <button type="button" class="fup-pill-btn" data-val="Interested">Interested</button>
                            <button type="button" class="fup-pill-btn" data-val="Need Time">Need Time</button>
                            <button type="button" class="fup-pill-btn" data-val="Not Interested">Not Interested</button>
                            <button type="button" class="fup-pill-btn" data-val="Not Applicable">Not Applicable</button>
                        </div>
                    </div>
                    <div id="fuPresDurationWrap" class="fup-talk-box mt-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="small fw-semibold text-dark mb-1">Presentation Time Spent <span class="text-danger" id="fuPresDurReqStar" style="display:none;">*</span></div>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" id="fuPresDurMin" class="form-control fup-talk-input" min="0" max="999" inputmode="numeric" placeholder="00">
                                    <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">min</span>
                                    <input type="number" id="fuPresDurSec" class="form-control fup-talk-input" min="0" max="59" inputmode="numeric" placeholder="00">
                                    <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">sec</span>
                                </div>
                            </div>
                            <span class="badge bg-white text-secondary border px-3 py-2" id="fuPresDurBadge" style="border-radius: 8px; font-weight: 500;">Optional</span>
                        </div>
                        <div class="text-muted mt-2" id="fuPresDurHint" style="font-size: 11.5px;">Optional for Scheduled/Declined presentations. Required when Conducted.</div>
                    </div>
                </div>

                <!-- Card 2D: Activity Time Spent (Other Follow-Up Types) -->
                <div class="fup-section-card" id="fuOtherDurationCard" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fup-section-title">Activity Time Spent</span>
                        <span class="fup-pill-badge" id="fuOtherTypeLabelBadge">Activity</span>
                    </div>
                    <div class="fup-talk-box">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="small fw-semibold text-dark mb-1">Time Spent <span class="text-danger" id="fuOtherDurReqStar">*</span></div>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" id="fuOtherDurMin" class="form-control fup-talk-input" min="0" max="999" inputmode="numeric" placeholder="00">
                                    <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">min</span>
                                    <input type="number" id="fuOtherDurSec" class="form-control fup-talk-input" min="0" max="59" inputmode="numeric" placeholder="00">
                                    <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">sec</span>
                                </div>
                            </div>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2" id="fuOtherDurBadge" style="border-radius: 8px; font-weight: 600;">Required</span>
                        </div>
                        <div class="text-muted mt-2" id="fuOtherDurHint" style="font-size: 11.5px;">Enter how much time was spent on this follow-up activity.</div>
                    </div>
                </div>

                <!-- Card 3: Discussion & next action -->
                <div class="fup-section-card">
                    <div class="fup-section-title mb-3">Discussion &amp; next action</div>
                    <div class="fup-grid-2">
                        <div>
                            <label class="form__input-title">Discussion Note <span class="text-danger">*</span></label>
                            <textarea name="discussion_note" class="form-control" rows="2" required placeholder="Enter discussion details..."></textarea>
                        </div>
                        <div>
                            <label class="form__input-title">Next Follow Up Plan Notes</label>
                            <textarea name="next_follow_up_plan_notes" class="form-control" rows="2" placeholder="Next steps / plan..."></textarea>
                        </div>
                        <div>
                            <label class="form__input-title" id="createModalNextDateLabel">Next Follow Up Date</label>
                            <input type="date" name="next_follow_up_date" id="createModalNextDateInput" class="form-control">
                            <div id="createModalNextDateHint" class="form-text small" style="display:none;"></div>
                        </div>
                        <div>
                            <label class="form__input-title">Next Action</label>
                            <select name="next_action" class="form-select">
                                <option value="">Select Action</option>
                                <option value="site visit">Site Visit</option>
                                <option value="booking">Booking</option>
                                <option value="call_back">Call Back</option>
                                <option value="take_time">Take Time</option>
                            </select>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Recent Follow Ups Section (Mobile Cards + Desktop Table) -->
            <div class="fup-section-card mt-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fup-section-title">
                        <i class="fa-solid fa-clock-history me-1 text-success"></i> Recent Follow Ups
                    </span>
                    <span class="badge bg-light text-secondary border" id="fuHistoryCountBadge">0</span>
                </div>

                <!-- Mobile Card List -->
                <div class="fup-mobile-list" id="fuMobileHistoryList">
                    <div class="text-center text-muted py-3 small">Loading history...</div>
                </div>

                <!-- Desktop Table -->
                <div class="fup-desktop-table table-responsive border rounded bg-white">
                    <table class="table table-bordered table-striped table-sm mb-0" style="font-size: 0.82rem; white-space: nowrap;">
                        <thead class="bg-light">
                            <tr>
                                <th>#</th>
                                <th>Project / Flat</th>
                                <th>Date &amp; Time</th>
                                <th>Type &amp; Details</th>
                                <th>Lead Status</th>
                                <th>Follow Up Status</th>
                                <th>Discussion Note</th>
                                <th>Next Follow Up</th>
                                <th>By</th>
                                <th class="text-center" style="min-width: 100px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="createModalHistoryBody">
                            <tr>
                                <td colspan="10" class="text-center text-muted py-3">Loading history...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Sticky Bottom Action Bar -->
<div class="fup-sticky-footer">
    <div class="fup-sticky-footer-inner">
        <small class="text-muted fup-req-note">* Required fields</small>
        <div class="d-flex align-items-center gap-2 fup-sticky-footer-actions">
            <a href="<?= htmlspecialchars($safeBackUrl) ?>" class="fup-btn-cancel">Back</a>
            <button type="submit" form="createFollowUpForm" class="btn fup-btn-save" id="saveFollowUpBtn">
                Save Follow Up
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const currentUserId = <?= $fuCurrentUserId ?>;
    const currentUserRole = <?= $fuCurrentUserRole ?>;
    const baseUrl = "<?= $baseUrl ?>";
    const leadId = <?= $leadIdInt ?>;
    let modalHistoryData = [];
    let historyById = {};
    let currentLeadMeta = <?= json_encode($leadMeta ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: 'null' ?>;

    const NON_CONTACT_TYPES = ['number off', 'wrong number', 'invalid number'];

    function escapeHtml(text) {
        if (!text) return '';
        return text.toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function bindPillGroup(containerSelector, inputSelector, onSelect) {
        $(containerSelector).off('click', '.fup-pill-btn').on('click', '.fup-pill-btn', function () {
            const val = $(this).data('val');
            $(containerSelector + ' .fup-pill-btn').removeClass('active');
            $(this).addClass('active');
            $(inputSelector).val(val);
            if (typeof onSelect === 'function') onSelect(val);
        });
    }

    function setPillValue(containerSelector, inputSelector, val) {
        $(inputSelector).val(val || '');
        $(containerSelector + ' .fup-pill-btn').removeClass('active');
        if (val) {
            $(containerSelector + ' .fup-pill-btn').each(function () {
                if (String($(this).data('val')) === String(val)) {
                    $(this).addClass('active');
                }
            });
        }
    }

    function syncCallOutcomeUI(outcome) {
        const badge = $('#fuCallOutcomeBadge');
        badge.text(outcome || 'Select Outcome');
        if (outcome === 'Connected') {
            badge.css({ background: '#e6f4ee', color: '#08734d', borderColor: '#b7e1ce' });
            $('#fuTalkTimeWrap').show();
            $('#fuNoTalkTimeHint').hide();
        } else if (outcome) {
            badge.css({ background: '#fef3c7', color: '#92400e', borderColor: '#fde68a' });
            $('#fuTalkTimeWrap').hide();
            $('#fuTalkMin, #fuTalkSec').val('');
            $('#fuNoTalkTimeHint').show();
        } else {
            $('#fuTalkTimeWrap').hide();
            $('#fuNoTalkTimeHint').hide();
        }
    }

    function syncVisitTypeUI(vType) {
        const ownerVal = $('#fuVisitOwnerSelect').val() || (currentLeadMeta && currentLeadMeta.assigned_id) || currentUserId;
        if (!$('#fuVisitOwnerSelect').val() && ownerVal) {
            $('#fuVisitOwnerSelect').val(ownerVal);
        }
        if (vType === 'Self Visit') {
            $('#fuVisitConductedBySelect').val($('#fuVisitOwnerSelect').val()).prop('disabled', false);
        }
    }

    function syncVisitStatusUI(vStatus) {
        if (vStatus === 'Conducted') {
            $('#fuActualVisitAt').prop('readonly', false);
            $('#fuActualVisitHint').text('Actual date & time of visit.');
            if (!$('#fuActualVisitAt').val()) {
                const now = new Date();
                const localIso = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
                $('#fuActualVisitAt').val(localIso);
            }
            $('#fuVisitDurReqStar').show();
            $('#fuVisitDurBadge').removeClass('bg-white text-secondary border').addClass('bg-danger-subtle text-danger border border-danger-subtle').text('Required');
            $('#fuVisitDurHint').text('Visit Time Spent is mandatory when Site Visit is Conducted.');
        } else {
            $('#fuActualVisitAt').val('');
            $('#fuActualVisitHint').text('Recorded when the visit is conducted.');
            $('#fuVisitDurReqStar').hide();
            $('#fuVisitDurBadge').removeClass('bg-danger-subtle text-danger border-danger-subtle').addClass('bg-white text-secondary border').text('Optional');
            $('#fuVisitDurHint').text('Optional for Scheduled/Cancelled visits. Required when Conducted.');
        }
    }

    function syncPresStatusUI(pStatus) {
        $('#fuPresStatusBadge').text(pStatus || 'Pending');
        if (pStatus === 'Conducted') {
            $('#fuPresDurReqStar').show();
            $('#fuPresDurBadge').removeClass('bg-white text-secondary border').addClass('bg-danger-subtle text-danger border border-danger-subtle').text('Required');
            $('#fuPresDurHint').text('Presentation Time Spent is mandatory when Online Presentation is Conducted.');
        } else {
            $('#fuPresDurReqStar').hide();
            $('#fuPresDurBadge').removeClass('bg-danger-subtle text-danger border-danger-subtle').addClass('bg-white text-secondary border').text('Optional');
            $('#fuPresDurHint').text('Optional for Scheduled/Declined presentations. Required when Conducted.');
        }
    }

    function syncActivitySections() {
        const rawType = String($('#fuFollowUpTypeSelect').val() || '').trim();
        const lower = rawType.toLowerCase();
        $('#fuActivityTypeBadge').text(rawType || 'Select Type');

        const isCall = ['call', 'inbound call', 'phone call', 'wa call', 'imo call', 'messenger call'].includes(lower);
        const isVisit = ['site visit', 'visit', 'face to face'].includes(lower);
        const isPres = lower === 'online presentation';
        const isOther = rawType !== '' && !isCall && !isVisit && !isPres;

        $('#fuCallDetailsCard').toggle(isCall);
        $('#fuSiteVisitCard').toggle(isVisit);
        $('#fuOnlinePresCard').toggle(isPres);
        $('#fuOtherDurationCard').toggle(isOther);

        if (isOther) {
            $('#fuOtherTypeLabelBadge').text(rawType);
            const isNonContact = NON_CONTACT_TYPES.includes(lower);
            if (isNonContact) {
                $('#fuOtherDurReqStar').hide();
                $('#fuOtherDurBadge').removeClass('bg-danger-subtle text-danger border-danger-subtle').addClass('bg-white text-secondary border').text('Optional');
                $('#fuOtherDurHint').text('Time Spent is optional for non-contact attempts.');
            } else {
                $('#fuOtherDurReqStar').show();
                $('#fuOtherDurBadge').removeClass('bg-white text-secondary border').addClass('bg-danger-subtle text-danger border border-danger-subtle').text('Required');
                $('#fuOtherDurHint').text(`Time Spent is mandatory for ${rawType}.`);
            }
        }

        if (isVisit && !$('#fuScheduledVisitAt').val()) {
            const d = $('#createFollowUpForm input[name="follow_up_date"]').val();
            const t = $('#createFollowUpForm input[name="follow_up_time"]').val() || '10:00';
            if (d) $('#fuScheduledVisitAt').val(d + 'T' + t.slice(0, 5));
        }
    }

    bindPillGroup('#fuCallOutcomePills', '#fuCallOutcomeInput', syncCallOutcomeUI);
    bindPillGroup('#fuVisitTypePills', '#fuVisitTypeInput', syncVisitTypeUI);
    bindPillGroup('#fuVisitStatusPills', '#fuVisitStatusInput', syncVisitStatusUI);
    bindPillGroup('#fuPresOfferedPills', '#fuPresOfferedInput');
    bindPillGroup('#fuPresOfferRespPills', '#fuPresOfferRespInput');
    bindPillGroup('#fuPresStatusPills', '#fuPresStatusInput', syncPresStatusUI);
    bindPillGroup('#fuPresPlatformPills', '#fuPresPlatformInput');
    bindPillGroup('#fuPresFeedbackPills', '#fuPresFeedbackInput');

    $('#fuFollowUpTypeSelect').on('change', syncActivitySections);
    $('#fuVisitOwnerSelect').on('change', function () {
        if ($('#fuVisitTypeInput').val() === 'Self Visit') {
            $('#fuVisitConductedBySelect').val($(this).val());
        }
    });

    function loadFlatsForProject(projectId, selectedFlatId = null) {
        let flatSel = $('#createFollowUpFlatSelect');
        if (projectId) {
            flatSel.html('<option value="">Loading...</option>');
            fetch(`${baseUrl}/get-flats/${projectId}`)
                .then(res => res.json())
                .then(data => {
                    flatSel.html('<option value="">Select Flat</option>');
                    data.forEach(flat => {
                        const flatId = flat.flat_id ?? flat.id;
                        if (!flatId) return;
                        let option = document.createElement('option');
                        option.value = flatId;
                        if (flat.is_booked == 1 && (!selectedFlatId || flatId != selectedFlatId)) {
                            option.textContent = `${flat.flat_name} | Floor ${flat.floor_no} | ${parseFloat(flat.sqft || 0)} sqft [Booked]`;
                            option.disabled = true;
                        } else {
                            option.textContent = `${flat.flat_name} | Floor ${flat.floor_no} | ${parseFloat(flat.sqft || 0)} sqft`;
                        }
                        if (selectedFlatId && Number(flatId) === Number(selectedFlatId)) {
                            option.selected = true;
                        }
                        flatSel.append(option);
                    });
                    if (selectedFlatId) flatSel.val(selectedFlatId);
                    if (flatSel.hasClass('select2-hidden-accessible')) flatSel.trigger('change.select2');
                })
                .catch(() => flatSel.html('<option value="">Error loading flats</option>'));
        } else {
            flatSel.html('<option value="">Select Flat</option>');
        }
    }

    function syncNoResponseNextDateRequirement() {
        let leadStatus = String($('#createModalLeadStatus').val() || '').trim().toLowerCase();
        let isEditMode = Boolean($('#createFollowUpEditId').val());
        let editId = $('#createFollowUpEditId').val();

        let noResponseCount = 0;
        if (Array.isArray(modalHistoryData)) {
            noResponseCount = modalHistoryData.filter(function (item) {
                if (isEditMode && editId && Number(item.id) === Number(editId)) return false;
                return String(item.lead_status || '').trim().toLowerCase() === 'no response';
            }).length;
        }

        let labelEl = $('#createModalNextDateLabel');
        let inputEl = $('#createModalNextDateInput');
        let hintEl = $('#createModalNextDateHint');

        if (leadStatus === 'no response') {
            if (noResponseCount < 4) {
                let attempt = noResponseCount + 1;
                labelEl.html(`Next Follow Up Date <span class="text-danger fw-bold">*</span> <span class="badge bg-danger text-white ms-1" style="font-size: 10px;">Required (${attempt}/4)</span>`);
                inputEl.prop('required', true);
                hintEl.show().html(`<span class="text-danger fw-semibold" style="font-size:11px;">Next follow-up date is mandatory for "No Response" (Attempt ${attempt} of 4).</span>`);
            } else {
                labelEl.html(`Next Follow Up Date <span class="badge bg-secondary text-white ms-1" style="font-size: 10px;">Optional (${noResponseCount} completed)</span>`);
                inputEl.prop('required', false);
                hintEl.show().html(`<span class="text-muted" style="font-size:11px;">4 "No Response" follow-ups completed. Next date is now optional.</span>`);
            }
        } else {
            labelEl.html('Next Follow Up Date');
            inputEl.prop('required', false);
            hintEl.hide().html('');
        }
    }

    function resetFormToCreateMode() {
        $('#createFollowUpForm').attr('action', `${baseUrl}/store-follow-up`);
        $('#createFollowUpEditId').val('');
        $('#followUpEditModeAlert').hide().removeClass('d-flex').addClass('d-none');
        $('#fuPageTitle').text('Create Follow Up');
        $('#saveFollowUpBtn').removeClass('btn-warning text-dark').addClass('fup-btn-save').html('Save Follow Up');

        $('#createFollowUpForm')[0].reset();
        $('#createFollowUpLeadId').val(leadId);
        $('#createModalReassignTeamDiv, #createModalInterestedLocationDiv, #createModalTransferUserDiv').hide();
        $('#createModalInterestedLocationName').prop('required', false).val('');

        // Default today's date
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        $('#createFollowUpForm input[name="follow_up_date"]').val(`${yyyy}-${mm}-${dd}`);

        if (currentLeadMeta && currentLeadMeta.project_id) {
            $('#createFollowUpProjectSelect').val(currentLeadMeta.project_id);
            if ($('#createFollowUpProjectSelect').hasClass('select2-hidden-accessible')) {
                $('#createFollowUpProjectSelect').trigger('change.select2');
            }
            loadFlatsForProject(currentLeadMeta.project_id, null);
        } else {
            $('#createFollowUpProjectSelect').val('');
            $('#createFollowUpFlatSelect').html('<option value="">Select Flat</option>');
        }

        const defaultOwner = (currentLeadMeta && currentLeadMeta.assigned_id) || currentUserId;
        if (defaultOwner) {
            $('#fuVisitOwnerSelect').val(defaultOwner);
            $('#fuVisitConductedBySelect').val(defaultOwner);
        }

        setPillValue('#fuCallOutcomePills', '#fuCallOutcomeInput', '');
        syncCallOutcomeUI('');
        setPillValue('#fuVisitTypePills', '#fuVisitTypeInput', 'Self Visit');
        setPillValue('#fuVisitStatusPills', '#fuVisitStatusInput', 'Scheduled');
        syncVisitStatusUI('Scheduled');
        $('#fuVisitCodeBadge').text('Visit ID Auto');
        $('#fuActualVisitAt').val('');
        $('#fuScheduledVisitAt').val('');
        setPillValue('#fuPresOfferedPills', '#fuPresOfferedInput', '');
        setPillValue('#fuPresOfferRespPills', '#fuPresOfferRespInput', '');
        setPillValue('#fuPresStatusPills', '#fuPresStatusInput', '');
        syncPresStatusUI('');
        setPillValue('#fuPresPlatformPills', '#fuPresPlatformInput', '');
        setPillValue('#fuPresFeedbackPills', '#fuPresFeedbackInput', '');
        $('#fuTalkMin, #fuTalkSec, #fuVisitDurMin, #fuVisitDurSec, #fuPresDurMin, #fuPresDurSec, #fuOtherDurMin, #fuOtherDurSec, #fuUnifiedDurationSeconds').val('');

        syncActivitySections();
        syncNoResponseNextDateRequirement();
    }

    function formatTypeDetails(item) {
        let main = escapeHtml(item.follow_up_type || '—');
        let extra = [];
        const secs = (item.talk_time_seconds !== null && item.talk_time_seconds !== undefined && Number(item.talk_time_seconds) > 0)
            ? Number(item.talk_time_seconds) : 0;
        const fmtDur = (s) => {
            const h = Math.floor(s / 3600);
            const m = Math.floor((s % 3600) / 60);
            const rem = s % 60;
            if (h > 0) return `${h}h ${String(m).padStart(2, '0')}m`;
            return `${String(m).padStart(2, '0')}m ${String(rem).padStart(2, '0')}s`;
        };
        let durationShown = false;
        if (item.call_outcome) {
            let tt = '';
            if (item.call_outcome === 'Connected' && secs > 0) {
                tt = ` · ${fmtDur(secs)}`;
                durationShown = true;
            }
            extra.push(`<span class="badge bg-light text-dark border" style="font-size:10.5px;">${escapeHtml(item.call_outcome)}${tt}</span>`);
        }
        if (item.visit_code || item.visit_status) {
            const vc = item.visit_code ? `<strong>${escapeHtml(item.visit_code)}</strong> ` : '';
            const vt = item.visit_type ? `${escapeHtml(item.visit_type)} · ` : '';
            const vs = item.visit_status ? escapeHtml(item.visit_status) : '';
            extra.push(`<span class="badge bg-info-subtle text-dark border border-info-subtle" style="font-size:10.5px;">${vc}${vt}${vs}</span>`);
        }
        if (item.presentation_status || item.presentation_platform) {
            const ps = [item.presentation_status, item.presentation_platform, item.presentation_feedback].filter(Boolean).join(' · ');
            extra.push(`<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10.5px;">${escapeHtml(ps)}</span>`);
        }
        if (!durationShown && secs > 0) {
            extra.push(`<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10.5px;"><i class="fa-regular fa-clock me-1"></i>${fmtDur(secs)}</span>`);
        }
        return main + (extra.length ? `<div class="mt-1 d-flex flex-wrap gap-1">${extra.join('')}</div>` : '');
    }

    function loadHistory() {
        if (!leadId) return;
        let tbody = $('#createModalHistoryBody');
        let mList = $('#fuMobileHistoryList');
        tbody.html('<tr><td colspan="10" class="text-center text-muted py-3">Loading history...</td></tr>');
        mList.html('<div class="text-center text-muted py-3 small">Loading history...</div>');

        fetch(`${baseUrl}/get-follow-up-history/${leadId}?with_meta=1`)
            .then(res => res.json())
            .then(resp => {
                const data = Array.isArray(resp) ? resp : (resp.history || []);
                if (!Array.isArray(resp) && resp.lead) {
                    currentLeadMeta = resp.lead;
                    $('#fuBannerLeadStatus').text(resp.lead.lead_type || 'Pending');
                    if (resp.lead.project_name) {
                        $('#fuBannerProject').text(resp.lead.project_name).removeClass('d-none');
                    }
                }
                $('#fuHistoryCountBadge').text(data.length);
                modalHistoryData = data;
                historyById = {};
                data.forEach(function (it) {
                    if (it && it.id !== undefined && it.id !== null) {
                        historyById[String(it.id)] = it;
                    }
                });

                if (!Array.isArray(data) || data.length === 0) {
                    tbody.html('<tr><td colspan="10" class="text-center text-muted py-3">No follow-up history yet.</td></tr>');
                    mList.html('<div class="text-center text-muted py-3 small">No follow-up history yet.</div>');
                    syncNoResponseNextDateRequirement();
                    return;
                }

                let tableHtml = '';
                let mobileHtml = '';

                data.forEach(item => {
                    const canEdit = (currentUserId && (
                        Number(item.created_by) === Number(currentUserId) ||
                        Number(item.visit_owner_id) === Number(currentUserId) ||
                        Number(item.visit_conducted_by_id) === Number(currentUserId)
                    )) || (currentUserRole === 1);

                    const safeId = Number(item.id) || 0;
                    const viewBtn = `<button type="button" class="btn btn-sm btn-outline-success py-1 px-2 view-modal-followup-note-btn" data-fuid="${safeId}" onclick="window.__fuViewNote(${safeId})" title="View note"><i class="fa-solid fa-eye"></i></button>`;
                    const editBtn = canEdit
                        ? `<button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 edit-modal-followup-btn" data-fuid="${safeId}" onclick="window.__fuEditItem(${safeId})"><i class="fa-solid fa-pen-to-square me-1"></i>Edit</button>`
                        : `<span class="badge bg-light text-muted border py-1 px-2"><i class="fa-solid fa-lock me-1"></i>Locked</span>`;

                    let lsBadge = '<span class="text-muted">—</span>';
                    if (item.lead_status) {
                        let lsCls = 'bg-secondary text-white';
                        if (['High Potential', 'High Prospect', 'Hot'].includes(item.lead_status)) lsCls = 'bg-danger text-white';
                        else if (item.lead_status === 'Qualification in Progress') lsCls = 'bg-info text-white';
                        else if (['Potential', 'Prospect', 'Warm'].includes(item.lead_status)) lsCls = 'bg-success text-white';
                        else if (['Visit Scheduled', 'Will Visit'].includes(item.lead_status)) lsCls = 'bg-info text-dark';
                        else if (['Visit Completed', 'Visited'].includes(item.lead_status)) lsCls = 'bg-primary text-white';
                        else if (item.lead_status === 'No Response') lsCls = 'bg-warning text-dark';
                        else if (['Invalid Lead', 'Irrelevant'].includes(item.lead_status)) lsCls = 'bg-dark text-white';
                        lsBadge = `<span class="badge ${lsCls} px-2 py-1">${escapeHtml(item.lead_status)}</span>`;
                    }

                    let fuStatusBadge = '<span class="badge bg-warning text-dark">Pending</span>';
                    if (item.status === 'completed') fuStatusBadge = '<span class="badge bg-success text-white">Completed</span>';
                    else if (item.status === 'missed') fuStatusBadge = '<span class="badge bg-danger text-white">Missed</span>';
                    else if (item.status === 'canceled') fuStatusBadge = '<span class="badge bg-secondary text-white">Canceled</span>';

                    const projFlat = [item.project_name, item.flat_name].filter(Boolean).join(' · ') || '—';
                    const dateTime = [item.follow_up_date, item.follow_up_time ? item.follow_up_time.substring(0, 5) : ''].filter(Boolean).join(' ');
                    const nextInfo = [item.next_action, (item.next_follow_up_date && item.next_follow_up_date !== '0000-00-00') ? item.next_follow_up_date : ''].filter(Boolean).join(' · ') || '—';

                    tableHtml += `<tr>
                        <td>#${item.id}</td>
                        <td>${escapeHtml(projFlat)}</td>
                        <td>${escapeHtml(dateTime)}</td>
                        <td>${formatTypeDetails(item)}</td>
                        <td>${lsBadge}</td>
                        <td>${fuStatusBadge}</td>
                        <td class="text-wrap" style="max-width: 220px;">${escapeHtml(item.discussion_note || '')}</td>
                        <td>${escapeHtml(nextInfo)}</td>
                        <td>${escapeHtml(item.agent_name || '')}</td>
                        <td class="text-center"><div class="d-inline-flex gap-1">${viewBtn}${editBtn}</div></td>
                    </tr>`;

                    mobileHtml += `<div class="fup-history-card">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 13.5px;">#${item.id} • ${escapeHtml(dateTime || '—')}</div>
                                <div class="text-muted" style="font-size: 11.5px;">By ${escapeHtml(item.agent_name || 'Agent')}${projFlat !== '—' ? ' • ' + escapeHtml(projFlat) : ''}</div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">${viewBtn}${editBtn}</div>
                        </div>
                        <div class="mb-2">${formatTypeDetails(item)}</div>
                        <div class="d-flex flex-wrap gap-1 mb-2">${lsBadge} ${fuStatusBadge}</div>
                        ${item.discussion_note ? `<div class="fup-note-box mb-2">${escapeHtml(item.discussion_note)}</div>` : ''}
                        ${nextInfo !== '—' ? `<div class="text-muted" style="font-size: 11.5px;"><i class="fa-solid fa-forward-step text-success me-1"></i>Next: ${escapeHtml(nextInfo)}</div>` : ''}
                    </div>`;
                });

                tbody.html(tableHtml);
                mList.html(mobileHtml);
                syncNoResponseNextDateRequirement();

                // Auto-enter edit mode if ?edit_id=... was passed
                const urlParams = new URLSearchParams(window.location.search);
                const autoEditId = urlParams.get('edit_id');
                if (autoEditId && !window.__fuAutoEditApplied) {
                    window.__fuAutoEditApplied = true;
                    window.__fuEditItem(autoEditId);
                }
            })
            .catch(() => {
                tbody.html('<tr><td colspan="10" class="text-center text-danger py-3">Failed to load history</td></tr>');
                mList.html('<div class="text-center text-danger py-3 small">Failed to load history</div>');
            });
    }

    $('#createFollowUpProjectSelect').on('change', function () {
        loadFlatsForProject($(this).val(), null);
    });

    $('#createModalLeadStatus').on('change', function () {
        syncNoResponseNextDateRequirement();
        if (this.value === 'Interested in Other Location') {
            $('#createModalInterestedLocationDiv').show();
            $('#createModalInterestedLocationName').prop('required', true);
        } else {
            $('#createModalInterestedLocationDiv').hide();
            $('#createModalInterestedLocationName').prop('required', false).val('');
        }
        if (this.value === 'Lead Transferred') {
            $('#createModalReassignTeamDiv, #createModalTransferUserDiv').show();
        } else {
            $('#createModalReassignTeamDiv, #createModalTransferUserDiv').hide();
            $('#createModalTransferUserId').val('');
        }
    });

    function openFollowUpNote(fuid) {
        const item = historyById[String(fuid)] || modalHistoryData.find(x => Number(x.id) === Number(fuid));
        if (!item) return;

        const noteText = (item.discussion_note || '').trim() || 'No discussion note saved.';
        const planText = (item.next_follow_up_plan_notes || '').trim();
        const agentName = item.agent_name || 'Sales Agent';
        const dateStr = [item.follow_up_date || '', item.follow_up_time || ''].filter(Boolean).join(' ');

        if (typeof Swal !== 'undefined') {
            try {
                Swal.fire({
                    title: `<span style="font-size: 16px; font-weight: 700; color: #132a1e;">Follow-up Note #${item.id}</span>`,
                    html: `
                        <div class="text-start">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom text-muted" style="font-size: 11.5px;">
                                <span><strong>By:</strong> ${escapeHtml(agentName)}</span>
                                <span>${escapeHtml(dateStr || '—')}</span>
                            </div>
                            <div class="mb-3">
                                <div class="text-uppercase fw-semibold mb-1" style="font-size: 10.5px; color: #0b6e41;">Discussion Note</div>
                                <div class="p-3 rounded-3" style="white-space: pre-wrap; font-size: 15px; line-height: 1.55; font-weight: 600; color: #0d3b26; background: #eaf5ef; border: 1.5px solid #9fd4b8;">${escapeHtml(noteText)}</div>
                            </div>
                            ${planText ? `
                            <div class="mb-1">
                                <div class="fw-semibold text-muted mb-1" style="font-size: 11px;">Next Follow Up Plan Notes</div>
                                <div class="p-2 rounded border bg-light text-muted" style="white-space: pre-wrap; font-size: 12.5px;">${escapeHtml(planText)}</div>
                            </div>` : ''}
                        </div>
                    `,
                    confirmButtonText: 'Close',
                    confirmButtonColor: '#0c6b3d'
                });
                return;
            } catch (err) {
                console.error('Swal error:', err);
            }
        }
        alert(`Follow-up #${item.id} (${agentName})\n\nDiscussion Note:\n${noteText}` + (planText ? `\n\nNext Plan:\n${planText}` : ''));
    }

    function startEditFollowUp(fuid) {
        const item = historyById[String(fuid)] || modalHistoryData.find(x => Number(x.id) === Number(fuid));
        if (!item) return;

        $('#createFollowUpForm').attr('action', `${baseUrl}/update-follow-up`);
        $('#createFollowUpEditId').val(item.id);
        $('#followUpEditIdDisplay').text(item.id);
        $('#followUpEditCreatorDisplay').text(item.agent_name || 'You');
        $('#followUpEditModeAlert').removeClass('d-none').addClass('d-flex').css('display', 'flex');
        $('#fuPageTitle').text('Update Follow Up #' + item.id);
        $('#saveFollowUpBtn').removeClass('fup-btn-save').addClass('btn-warning text-dark fw-bold').html('Update Follow Up');

        $('#createFollowUpProjectSelect').val(item.project_id || '');
        if ($('#createFollowUpProjectSelect').hasClass('select2-hidden-accessible')) {
            $('#createFollowUpProjectSelect').trigger('change.select2');
        }
        loadFlatsForProject(item.project_id, item.flat_id);

        let fDate = item.follow_up_date ? String(item.follow_up_date).split(' ')[0] : '';
        let fTime = item.follow_up_time ? String(item.follow_up_time).substring(0, 5) : '';
        let nextDate = (item.next_follow_up_date && item.next_follow_up_date !== '0000-00-00') ? String(item.next_follow_up_date).split(' ')[0] : '';

        $('#createFollowUpForm input[name="follow_up_date"]').val(fDate);
        $('#createFollowUpForm input[name="follow_up_time"]').val(fTime);
        $('#fuFollowUpTypeSelect').val(item.follow_up_type || '');
        $('#createModalLeadStatus').val(item.lead_status || '').trigger('change');
        $('#createFollowUpForm select[name="status"]').val(item.status || 'pending');
        $('#createFollowUpForm textarea[name="discussion_note"]').val(item.discussion_note || '');
        $('#createFollowUpForm input[name="next_follow_up_date"]').val(nextDate);
        $('#createFollowUpForm select[name="next_action"]').val(item.next_action || '');
        $('#createFollowUpForm textarea[name="next_follow_up_plan_notes"]').val(item.next_follow_up_plan_notes || '');
        if (item.interested_location_name) {
            $('#createModalInterestedLocationName').val(item.interested_location_name);
        }

        // Clear all duration inputs first
        $('#fuTalkMin, #fuTalkSec, #fuVisitDurMin, #fuVisitDurSec, #fuPresDurMin, #fuPresDurSec, #fuOtherDurMin, #fuOtherDurSec, #fuUnifiedDurationSeconds').val('');

        const editSecs = (item.talk_time_seconds !== null && item.talk_time_seconds !== undefined && Number(item.talk_time_seconds) > 0)
            ? Number(item.talk_time_seconds) : 0;
        const editMin = editSecs > 0 ? Math.floor(editSecs / 60) : '';
        const editSec = editSecs > 0 ? (editSecs % 60) : '';

        setPillValue('#fuCallOutcomePills', '#fuCallOutcomeInput', item.call_outcome || '');
        syncCallOutcomeUI(item.call_outcome || '');
        if (item.call_outcome === 'Connected' && editSecs > 0) {
            $('#fuTalkMin').val(editMin);
            $('#fuTalkSec').val(editSec);
        }

        $('#fuVisitCodeBadge').text(item.visit_code ? ('Visit ID ' + item.visit_code) : 'Visit ID Auto');
        setPillValue('#fuVisitTypePills', '#fuVisitTypeInput', item.visit_type || 'Self Visit');
        setPillValue('#fuVisitStatusPills', '#fuVisitStatusInput', item.visit_status || 'Scheduled');
        syncVisitStatusUI(item.visit_status || 'Scheduled');
        $('#fuVisitOwnerSelect').val(item.visit_owner_id || '');
        $('#fuVisitConductedBySelect').val(item.visit_conducted_by_id || '');
        $('#fuScheduledVisitAt').val(item.scheduled_visit_at ? String(item.scheduled_visit_at).replace(' ', 'T').slice(0, 16) : '');
        $('#fuActualVisitAt').val(item.actual_visit_at ? String(item.actual_visit_at).replace(' ', 'T').slice(0, 16) : '');

        setPillValue('#fuPresOfferedPills', '#fuPresOfferedInput', item.presentation_offered || '');
        setPillValue('#fuPresOfferRespPills', '#fuPresOfferRespInput', item.presentation_offer_response || '');
        setPillValue('#fuPresStatusPills', '#fuPresStatusInput', item.presentation_status || '');
        syncPresStatusUI(item.presentation_status || '');
        setPillValue('#fuPresPlatformPills', '#fuPresPlatformInput', item.presentation_platform || '');
        setPillValue('#fuPresFeedbackPills', '#fuPresFeedbackInput', item.presentation_feedback || '');

        const editTypeLower = String(item.follow_up_type || '').trim().toLowerCase();
        if (editSecs > 0) {
            if (['site visit', 'visit', 'face to face'].includes(editTypeLower)) {
                $('#fuVisitDurMin').val(editMin);
                $('#fuVisitDurSec').val(editSec);
            } else if (editTypeLower === 'online presentation') {
                $('#fuPresDurMin').val(editMin);
                $('#fuPresDurSec').val(editSec);
            } else if (!['call', 'inbound call', 'phone call', 'wa call', 'imo call', 'messenger call'].includes(editTypeLower)) {
                $('#fuOtherDurMin').val(editMin);
                $('#fuOtherDurSec').val(editSec);
            }
        }

        syncActivitySections();
        syncNoResponseNextDateRequirement();

        const scrollTarget = document.getElementById('followUpEditModeAlert') || document.getElementById('fuLeadContextBanner');
        if (scrollTarget && typeof scrollTarget.scrollIntoView === 'function') {
            scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    window.__fuViewNote = openFollowUpNote;
    window.__fuEditItem = startEditFollowUp;

    $('#cancelFollowUpEditBtn').on('click', function () {
        resetFormToCreateMode();
    });

    $('#createFollowUpForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let submitBtn = $('#saveFollowUpBtn');
        let isEditMode = Boolean($('#createFollowUpEditId').val());
        let originalHtml = submitBtn.html();

        let leadStatusVal = String($('#createModalLeadStatus').val() || '').trim().toLowerCase();
        if (leadStatusVal === 'no response') {
            let editIdVal = $('#createFollowUpEditId').val();
            let countNR = Array.isArray(modalHistoryData)
                ? modalHistoryData.filter(item => !(isEditMode && editIdVal && Number(item.id) === Number(editIdVal)) && String(item.lead_status || '').trim().toLowerCase() === 'no response').length
                : 0;
            if (countNR < 4 && !String($('#createModalNextDateInput').val() || '').trim()) {
                let errMsg = `Next Follow Up Date is mandatory for "No Response" (Attempt ${countNR + 1} of 4)!`;
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: 'Date Required', text: errMsg });
                else alert(errMsg);
                $('#createModalNextDateInput').focus();
                return false;
            }
        }

        // Validate & sync unified activity duration
        const rawType = String($('#fuFollowUpTypeSelect').val() || '').trim();
        const typeLower = rawType.toLowerCase();
        const isCallType = ['call', 'inbound call', 'phone call', 'wa call', 'imo call', 'messenger call'].includes(typeLower);
        const isVisitType = ['site visit', 'visit', 'face to face'].includes(typeLower);
        const isPresType = typeLower === 'online presentation';
        const isNonContact = NON_CONTACT_TYPES.includes(typeLower);

        const readMinSec = (minSel, secSel) => {
            const m = Math.max(0, parseInt($(minSel).val(), 10) || 0);
            const s = Math.max(0, Math.min(59, parseInt($(secSel).val(), 10) || 0));
            return (m * 60) + s;
        };

        let totalDurationSecs = 0;
        let durationError = '';
        let focusSelector = '';

        if (isCallType) {
            const outcome = String($('#fuCallOutcomeInput').val() || '').trim();
            if (!outcome) {
                durationError = 'Please select a Call Outcome (Connected, No Response, Busy, or Wrong Number).';
            } else if (outcome === 'Connected') {
                totalDurationSecs = readMinSec('#fuTalkMin', '#fuTalkSec');
                if (totalDurationSecs <= 0) {
                    durationError = 'Talk Time (duration) is required when Call Outcome is Connected.';
                    focusSelector = '#fuTalkMin';
                }
            }
        } else if (isVisitType) {
            const vStatus = String($('#fuVisitStatusInput').val() || '').trim();
            totalDurationSecs = readMinSec('#fuVisitDurMin', '#fuVisitDurSec');
            if (vStatus === 'Conducted' && totalDurationSecs <= 0) {
                durationError = 'Visit Time Spent (duration) is required when Site Visit is Conducted.';
                focusSelector = '#fuVisitDurMin';
            }
        } else if (isPresType) {
            const pStatus = String($('#fuPresStatusInput').val() || '').trim();
            totalDurationSecs = readMinSec('#fuPresDurMin', '#fuPresDurSec');
            if (pStatus === 'Conducted' && totalDurationSecs <= 0) {
                durationError = 'Presentation Time Spent (duration) is required when Online Presentation is Conducted.';
                focusSelector = '#fuPresDurMin';
            }
        } else if (rawType !== '') {
            totalDurationSecs = readMinSec('#fuOtherDurMin', '#fuOtherDurSec');
            if (!isNonContact && totalDurationSecs <= 0) {
                durationError = `Time Spent (duration) is required for ${rawType}.`;
                focusSelector = '#fuOtherDurMin';
            }
        }

        if (durationError) {
            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: 'Time Duration Required', text: durationError });
            else alert(durationError);
            if (focusSelector) $(focusSelector).focus();
            return false;
        }

        $('#fuUnifiedDurationSeconds').val(totalDurationSecs > 0 ? totalDurationSecs : '');

        submitBtn.prop('disabled', true).html(isEditMode ? 'Updating...' : 'Saving...');

        $.ajax({
            url: form.attr('action'),
            method: form.attr('method'),
            data: form.serialize(),
            dataType: 'json',
            success: function (response) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (response.status === 'success') {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Success', text: response.message, toast: true, position: 'top-end', timer: 3000, showConfirmButton: false });
                    }
                    resetFormToCreateMode();
                    loadHistory();
                } else {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Error', text: response.message || 'Something went wrong.' });
                    else alert(response.message || 'Error occurred.');
                }
            },
            error: function (xhr) {
                submitBtn.prop('disabled', false).html(originalHtml);
                let msg = 'Failed to submit form.';
                try {
                    let res = JSON.parse(xhr.responseText);
                    if (res && res.message) msg = res.message;
                } catch (e) {}
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Error', text: msg });
                else alert(msg);
            }
        });
    });

    // Initial setup
    if (currentLeadMeta && currentLeadMeta.project_id) {
        loadFlatsForProject(currentLeadMeta.project_id, null);
    }
    const initOwner = (currentLeadMeta && currentLeadMeta.assigned_id) || currentUserId;
    if (initOwner) {
        $('#fuVisitOwnerSelect').val(initOwner);
        $('#fuVisitConductedBySelect').val(initOwner);
    }
    syncActivitySections();
    loadHistory();
});
</script>
<?php include dirname(__DIR__, 2) . '/components/lead-history-modal.php'; ?>
