<?php
$fuAgentList = $teamMembers ?? ($assignedUsers ?? ($allRoleUsers ?? ($transferableUsers ?? [])));
$fuTransferUsers = $transferableUsers ?? $fuAgentList;
$fuCurrentUserId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
$fuCurrentUserRole = (int)($_SESSION['user']['role_id'] ?? 0);
?>
<style>
#createFollowUpModal .modal-dialog {
    max-width: 920px !important;
    width: 94vw !important;
    margin: 1rem auto !important;
}
#createFollowUpModal .fu-modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    background: #f4f6f5;
    font-family: inherit;
    max-height: 92vh !important;
    display: flex;
    flex-direction: column;
}
#createFollowUpModal .fu-modal-header {
    background: #ffffff;
    border-bottom: 1px solid #e6ece8;
    padding: 13px 20px 11px;
    flex-shrink: 0;
}
#createFollowUpModal .fu-modal-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: #132a1e;
    letter-spacing: -0.01em;
}
#createFollowUpModal .fu-modal-subtitle {
    font-size: 12px;
    color: #5f7167;
    margin-top: 2px;
}
#createFollowUpModal .fu-call-chip {
    display: none;
    align-items: center;
    gap: 5px;
    padding: 6px 11px;
    border-radius: 10px;
    background: #e9f6ef;
    border: 1px solid #bfe3cf;
    color: #0b6e41;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}
#createFollowUpModal .fu-call-chip:hover {
    background: #d7eee2;
    color: #084e2e;
}
#createFollowUpModal .fu-close-btn {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: 1px solid #d4e8dc;
    background: #e9f4ee;
    color: #132a1e;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.15s ease;
}
#createFollowUpModal .fu-close-btn:hover {
    background: #d7ecdf;
}
#createFollowUpModal .fu-modal-body {
    background: #f4f6f5;
    padding: 14px 20px 18px;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    flex: 1 1 auto;
}
#createFollowUpModal .fu-lead-banner {
    background: linear-gradient(135deg, #0b3b24 0%, #0f5634 100%);
    color: #ffffff;
    border-radius: 12px;
    padding: 11px 16px;
}
#createFollowUpModal .fu-lead-banner .fu-banner-sub {
    font-size: 11.5px;
    color: #b8d3c5;
}
#createFollowUpModal .fu-lead-banner .fu-banner-status {
    font-size: 12px;
    font-weight: 600;
    color: #ffffff;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 8px;
    padding: 3px 10px;
}
#createFollowUpModal .fu-saved-banner {
    background: #eaf5ef;
    border: 1px solid #bfe3cf;
    color: #0b6e41;
    border-radius: 10px;
    padding: 8px 14px;
    font-size: 12.5px;
    display: none;
}
#createFollowUpModal .fu-section-card {
    background: #ffffff;
    border: 1px solid #e1e8e4;
    border-radius: 12px;
    padding: 14px 16px;
    margin-bottom: 12px;
}
#createFollowUpModal .fu-section-title {
    font-size: 0.94rem;
    font-weight: 700;
    color: #132a1e;
}
#createFollowUpModal .fu-pill-badge {
    font-size: 11.5px;
    font-weight: 600;
    padding: 3px 11px;
    border-radius: 8px;
    background: #eaf5ef;
    color: #0b6e41;
    border: 1px solid #9fd4b8;
}
#createFollowUpModal .fu-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px 16px;
}
#createFollowUpModal .fu-grid-pres-top {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 10px 16px;
}
#createFollowUpModal .fu-grid-pres-mid {
    display: grid;
    grid-template-columns: 1.1fr 1.4fr;
    gap: 10px 16px;
}
#createFollowUpModal .fu-span-2 {
    grid-column: 1 / -1;
}
#createFollowUpModal .form__input-title {
    display: block;
    font-size: 11.5px;
    font-weight: 600;
    color: #2c3e35;
    margin-bottom: 4px;
}
#createFollowUpModal .form-control,
#createFollowUpModal .form-select {
    width: 100%;
    border: 1px solid #d5ddd8;
    border-radius: 9px;
    font-size: 13.5px;
    color: #162920;
    background-color: #ffffff;
    padding: 7px 11px;
    min-height: 38px;
    box-shadow: none;
}
#createFollowUpModal textarea.form-control {
    min-height: 60px;
}
#createFollowUpModal .form-control:focus,
#createFollowUpModal .form-select:focus {
    border-color: #0b6e41;
    box-shadow: 0 0 0 3px rgba(11, 110, 65, 0.12);
}
#createFollowUpModal .fu-pill-btn {
    border: 1px solid #dce3df;
    background: #f8faf9;
    color: #3f4f47;
    border-radius: 9px;
    padding: 7px 13px;
    font-size: 12.5px;
    font-weight: 500;
    cursor: pointer;
    min-height: 36px;
    transition: all 0.15s ease;
}
#createFollowUpModal .fu-pill-btn:hover {
    border-color: #79c49d;
    color: #0b6e41;
    background: #f2faf6;
}
#createFollowUpModal .fu-pill-btn.active {
    background: #e7f5ee;
    color: #0b6e41;
    border-color: #0b6e41;
    font-weight: 700;
}
#createFollowUpModal .fu-talk-box {
    background: #f3f9f6;
    border: 1px solid #d7ebe1;
    border-radius: 10px;
    padding: 12px 14px;
}
#createFollowUpModal .fu-talk-input {
    width: 72px !important;
    min-height: 38px !important;
    padding: 5px 8px !important;
    font-size: 1.05rem !important;
    font-weight: 700 !important;
    color: #0b6e41 !important;
    text-align: center;
}
#createFollowUpModal .fu-modal-footer {
    background: #ffffff;
    border-top: 1px solid #e6ece8;
    padding: 12px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-shrink: 0;
}
#createFollowUpModal .fu-btn-cancel {
    background: #e9f4ee;
    color: #0b6e41;
    border: 1px solid #cfe7d9;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 18px;
}
#createFollowUpModal .fu-btn-cancel:hover {
    background: #dceee4;
}
#createFollowUpModal .fu-btn-save {
    background: #0c6b3d;
    color: #ffffff;
    border: 1px solid #0c6b3d;
    border-radius: 9px;
    font-size: 13.5px;
    font-weight: 600;
    padding: 8px 20px;
}
#createFollowUpModal .fu-btn-save:hover {
    background: #095631;
}
#createFollowUpModal .fu-mobile-history-card {
    border: 1px solid #e2eae5;
    border-radius: 11px;
    padding: 11px 12px;
    background: #ffffff;
    margin-bottom: 9px;
}
#createFollowUpModal .fu-mobile-note-box {
    background: #f8faf9;
    border-left: 3px solid #0d6b3d;
    border-radius: 6px;
    padding: 7px 9px;
    font-size: 12.5px;
    color: #1e293b;
    white-space: pre-wrap;
    word-break: break-word;
}
#createFollowUpModal .fu-desktop-history { display: block; }
#createFollowUpModal .fu-mobile-history { display: none; }

@media (max-width: 767.98px) {
    #createFollowUpModal {
        padding: 0 !important;
    }
    #createFollowUpModal .modal-dialog {
        width: 100vw !important;
        max-width: 100vw !important;
        height: 100dvh !important;
        margin: 0 !important;
    }
    #createFollowUpModal .fu-modal-content {
        height: 100dvh !important;
        max-height: 100dvh !important;
        border-radius: 0 !important;
    }
    #createFollowUpModal .fu-modal-header {
        padding: 10px 14px;
    }
    #createFollowUpModal .fu-modal-title {
        font-size: 1.05rem;
    }
    #createFollowUpModal .fu-modal-body {
        padding: 11px 12px 16px;
    }
    #createFollowUpModal .fu-section-card {
        padding: 12px;
        margin-bottom: 10px;
    }
    #createFollowUpModal .fu-grid-2,
    #createFollowUpModal .fu-grid-pres-top,
    #createFollowUpModal .fu-grid-pres-mid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    #createFollowUpModal .form-control,
    #createFollowUpModal .form-select {
        font-size: 16px;
        min-height: 42px;
        padding: 8px 11px;
    }
    #createFollowUpModal .fu-pill-btn {
        min-height: 40px;
        padding: 8px 13px;
        font-size: 13px;
    }
    #createFollowUpModal .fu-modal-footer {
        padding: 10px 12px;
    }
    #createFollowUpModal .fu-footer-req-note {
        display: none;
    }
    #createFollowUpModal .fu-footer-actions {
        width: 100%;
        display: grid !important;
        grid-template-columns: 1fr 2fr;
        gap: 8px;
    }
    #createFollowUpModal .fu-btn-cancel,
    #createFollowUpModal .fu-btn-save {
        min-height: 42px;
        width: 100%;
    }
    #createFollowUpModal .fu-desktop-history { display: none !important; }
    #createFollowUpModal .fu-mobile-history { display: block !important; }
}
</style>

<div class="modal custom-modal fade" id="createFollowUpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content fu-modal-content shadow-lg">
            <div class="modal-header fu-modal-header d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <h5 class="modal-title fu-modal-title mb-0 text-truncate" id="createFollowUpModalTitle">Create Follow Up</h5>
                    <div class="fu-modal-subtitle text-truncate" id="fuModalSubtitle">Sales CRM</div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="javascript:void(0)" class="fu-call-chip" id="fuModalCallBtn">
                        <i class="fa-solid fa-phone"></i>
                        <span id="fuModalCallText">Call</span>
                    </a>
                    <button type="button" class="fu-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="modal-body fu-modal-body">
                <!-- Lead Context Banner -->
                <div class="fu-lead-banner mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2" id="fuLeadContextBanner">
                    <div>
                        <div class="fw-bold" style="font-size: 14px;" id="fuBannerLeadName">Lead</div>
                        <div class="fu-banner-sub" id="fuBannerLeadCode">Lead ID</div>
                    </div>
                    <div class="small" style="color: #e6f2ec;" id="fuBannerOwner"></div>
                    <div class="small" style="color: #e6f2ec;" id="fuBannerProject"></div>
                    <div class="fu-banner-status" id="fuBannerLeadStatus">Pending</div>
                </div>

                <!-- Saved Confirmation Banner -->
                <div id="fuSavedBanner" class="fu-saved-banner mb-3">
                    <i class="fa-solid fa-check me-2"></i>
                    <strong class="me-1">Follow-up saved</strong>
                    <span id="fuSavedBannerText"></span>
                </div>

                <!-- Edit mode notification banner -->
                <div id="followUpEditModeAlert" class="alert alert-warning py-2 px-3 mb-3 align-items-center justify-content-between" style="display: none; border-radius: 10px;">
                    <div>
                        <i class="fa-solid fa-pen-to-square me-2 text-warning-emphasis"></i>
                        <strong>Editing Follow Up #<span id="followUpEditIdDisplay"></span></strong>
                        <span class="text-muted ms-2 fs-12">(Created by: <span id="followUpEditCreatorDisplay"></span>)</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2" id="cancelFollowUpEditBtn">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel Edit
                    </button>
                </div>

                <form id="createFollowUpForm" action="<?= $GLOBALS['base_url'] ?>/store-follow-up" method="POST">
                    <input type="hidden" name="lead_id" id="createFollowUpLeadId" value="">
                    <input type="hidden" name="id" id="createFollowUpEditId" value="">
                    <input type="hidden" name="is_ajax" value="1">
                    <input type="hidden" name="assigned_with" value="<?= $fuCurrentUserId ?: 1 ?>">
                    <input type="hidden" name="created_by" value="<?= $fuCurrentUserId ?: 1 ?>">
                    <input type="hidden" name="talk_time_seconds" id="fuUnifiedDurationSeconds" value="">

                    <!-- Card 1: Activity details -->
                    <div class="fu-section-card">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fu-section-title">Activity details</span>
                            <span class="fu-pill-badge" id="fuActivityTypeBadge">Select Type</span>
                        </div>
                        <div class="fu-grid-2">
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
                                <input type="date" name="follow_up_date" class="form-control" required>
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
                                        ?>
                                        <option value="<?= $project['id'] ?>" <?= $isRestricted ? 'disabled style="color: red;"' : '' ?>>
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
                    <div class="fu-section-card" id="fuCallDetailsCard" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fu-section-title">Call details</span>
                            <span class="fu-pill-badge" id="fuCallOutcomeBadge">Select Outcome</span>
                        </div>
                        <input type="hidden" name="call_outcome" id="fuCallOutcomeInput" value="">
                        <div class="mb-3">
                            <label class="form__input-title d-block mb-2">Call Outcome <span class="text-danger">*</span></label>
                            <div class="d-flex flex-wrap gap-2" id="fuCallOutcomePills">
                                <button type="button" class="fu-pill-btn" data-val="Connected">Connected</button>
                                <button type="button" class="fu-pill-btn" data-val="No Response">No Response</button>
                                <button type="button" class="fu-pill-btn" data-val="Busy">Busy</button>
                                <button type="button" class="fu-pill-btn" data-val="Wrong Number">Wrong Number</button>
                            </div>
                        </div>
                        <div id="fuTalkTimeWrap" class="fu-talk-box" style="display: none;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="small fw-semibold text-dark mb-1">Talk Time <span class="text-danger">*</span></div>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="number" name="talk_time_min" id="fuTalkMin" class="form-control fu-talk-input" min="0" max="999" placeholder="00">
                                        <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">min</span>
                                        <input type="number" name="talk_time_sec" id="fuTalkSec" class="form-control fu-talk-input" min="0" max="59" placeholder="00">
                                        <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">sec</span>
                                    </div>
                                </div>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2" style="border-radius: 8px; font-weight: 600;">Required</span>
                            </div>
                            <div class="text-muted mt-2" style="font-size: 11px;">Talk Time is mandatory when Call Outcome is Connected.</div>
                        </div>
                        <div id="fuNoTalkTimeHint" class="text-muted small" style="display: none;">
                            This attempt contributes no talk time.
                        </div>
                    </div>

                    <!-- Card 2B: Site visit -->
                    <div class="fu-section-card" id="fuSiteVisitCard" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fu-section-title">Site visit</span>
                            <span class="fu-pill-badge" id="fuVisitCodeBadge">Visit ID Auto</span>
                        </div>
                        <input type="hidden" name="visit_type" id="fuVisitTypeInput" value="Self Visit">
                        <input type="hidden" name="visit_status" id="fuVisitStatusInput" value="Scheduled">
                        <div class="fu-grid-2 mb-2">
                            <div>
                                <label class="form__input-title d-block mb-1">Visit Type</label>
                                <div class="d-flex flex-wrap gap-2" id="fuVisitTypePills">
                                    <button type="button" class="fu-pill-btn active" data-val="Self Visit">Self Visit</button>
                                    <button type="button" class="fu-pill-btn" data-val="Collaboration Visit">Collaboration Visit</button>
                                </div>
                            </div>
                            <div>
                                <label class="form__input-title d-block mb-1">Visit Status</label>
                                <div class="d-flex flex-wrap gap-2" id="fuVisitStatusPills">
                                    <button type="button" class="fu-pill-btn active" data-val="Scheduled">Scheduled</button>
                                    <button type="button" class="fu-pill-btn" data-val="Conducted">Conducted</button>
                                    <button type="button" class="fu-pill-btn" data-val="Cancelled">Cancelled</button>
                                    <button type="button" class="fu-pill-btn" data-val="No-show">No-show</button>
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
                        <div id="fuVisitDurationWrap" class="fu-talk-box mt-2 mb-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="small fw-semibold text-dark mb-1">Visit Time Spent <span class="text-danger" id="fuVisitDurReqStar" style="display:none;">*</span></div>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="number" id="fuVisitDurMin" class="form-control fu-talk-input" min="0" max="999" placeholder="00">
                                        <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">min</span>
                                        <input type="number" id="fuVisitDurSec" class="form-control fu-talk-input" min="0" max="59" placeholder="00">
                                        <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">sec</span>
                                    </div>
                                </div>
                                <span class="badge bg-white text-secondary border px-3 py-2" id="fuVisitDurBadge" style="border-radius: 8px; font-weight: 500;">Optional</span>
                            </div>
                            <div class="text-muted mt-2" id="fuVisitDurHint" style="font-size: 11px;">Optional for Scheduled/Cancelled visits. Required when Conducted.</div>
                        </div>
                        <div class="text-muted" style="font-size: 11px;">
                            The same Visit ID appears for both agents. A self visit uses the same agent in both roles.
                        </div>
                    </div>

                    <!-- Card 2C: Online presentation -->
                    <div class="fu-section-card" id="fuOnlinePresCard" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fu-section-title">Online presentation</span>
                            <span class="fu-pill-badge" id="fuPresStatusBadge">Pending</span>
                        </div>
                        <input type="hidden" name="presentation_offered" id="fuPresOfferedInput" value="">
                        <input type="hidden" name="presentation_offer_response" id="fuPresOfferRespInput" value="">
                        <input type="hidden" name="presentation_status" id="fuPresStatusInput" value="">
                        <input type="hidden" name="presentation_platform" id="fuPresPlatformInput" value="">
                        <input type="hidden" name="presentation_feedback" id="fuPresFeedbackInput" value="">
                        <div class="fu-grid-pres-top mb-2">
                            <div>
                                <label class="form__input-title d-block mb-1">Presentation Offered?</label>
                                <div class="d-flex flex-wrap gap-2" id="fuPresOfferedPills">
                                    <button type="button" class="fu-pill-btn" data-val="Yes">Yes</button>
                                    <button type="button" class="fu-pill-btn" data-val="No">No</button>
                                </div>
                            </div>
                            <div>
                                <label class="form__input-title d-block mb-1">Client Response to Offer</label>
                                <div class="d-flex flex-wrap gap-2" id="fuPresOfferRespPills">
                                    <button type="button" class="fu-pill-btn" data-val="Interested">Interested</button>
                                    <button type="button" class="fu-pill-btn" data-val="Not Interested">Not Interested</button>
                                    <button type="button" class="fu-pill-btn" data-val="No Response">No Response</button>
                                </div>
                            </div>
                        </div>
                        <div class="fu-grid-pres-mid mb-2">
                            <div>
                                <label class="form__input-title d-block mb-1">Presentation Status</label>
                                <div class="d-flex flex-wrap gap-2" id="fuPresStatusPills">
                                    <button type="button" class="fu-pill-btn" data-val="Scheduled">Scheduled</button>
                                    <button type="button" class="fu-pill-btn" data-val="Conducted">Conducted</button>
                                    <button type="button" class="fu-pill-btn" data-val="Declined">Declined</button>
                                </div>
                            </div>
                            <div>
                                <label class="form__input-title d-block mb-1">Presentation Platform</label>
                                <div class="d-flex flex-wrap gap-2" id="fuPresPlatformPills">
                                    <button type="button" class="fu-pill-btn" data-val="Google Meet">Google Meet</button>
                                    <button type="button" class="fu-pill-btn" data-val="WhatsApp Screen Sharing">WhatsApp Screen Sharing</button>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="form__input-title d-block mb-1">Presentation Feedback</label>
                            <div class="d-flex flex-wrap gap-2" id="fuPresFeedbackPills">
                                <button type="button" class="fu-pill-btn" data-val="Interested">Interested</button>
                                <button type="button" class="fu-pill-btn" data-val="Need Time">Need Time</button>
                                <button type="button" class="fu-pill-btn" data-val="Not Interested">Not Interested</button>
                                <button type="button" class="fu-pill-btn" data-val="Not Applicable">Not Applicable</button>
                            </div>
                        </div>
                        <div id="fuPresDurationWrap" class="fu-talk-box mt-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="small fw-semibold text-dark mb-1">Presentation Time Spent <span class="text-danger" id="fuPresDurReqStar" style="display:none;">*</span></div>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="number" id="fuPresDurMin" class="form-control fu-talk-input" min="0" max="999" placeholder="00">
                                        <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">min</span>
                                        <input type="number" id="fuPresDurSec" class="form-control fu-talk-input" min="0" max="59" placeholder="00">
                                        <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">sec</span>
                                    </div>
                                </div>
                                <span class="badge bg-white text-secondary border px-3 py-2" id="fuPresDurBadge" style="border-radius: 8px; font-weight: 500;">Optional</span>
                            </div>
                            <div class="text-muted mt-2" id="fuPresDurHint" style="font-size: 11px;">Optional for Scheduled/Declined presentations. Required when Conducted.</div>
                        </div>
                    </div>

                    <!-- Card 2D: Activity Time Spent (Other Follow-Up Types) -->
                    <div class="fu-section-card" id="fuOtherDurationCard" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fu-section-title">Activity Time Spent</span>
                            <span class="fu-pill-badge" id="fuOtherTypeLabelBadge">Activity</span>
                        </div>
                        <div class="fu-talk-box">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="small fw-semibold text-dark mb-1">Time Spent <span class="text-danger" id="fuOtherDurReqStar">*</span></div>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="number" id="fuOtherDurMin" class="form-control fu-talk-input" min="0" max="999" placeholder="00">
                                        <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">min</span>
                                        <input type="number" id="fuOtherDurSec" class="form-control fu-talk-input" min="0" max="59" placeholder="00">
                                        <span class="fw-bold" style="color: #0b6e41; font-size: 1rem;">sec</span>
                                    </div>
                                </div>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2" id="fuOtherDurBadge" style="border-radius: 8px; font-weight: 600;">Required</span>
                            </div>
                            <div class="text-muted mt-2" id="fuOtherDurHint" style="font-size: 11px;">Enter how much time was spent on this follow-up activity.</div>
                        </div>
                    </div>

                    <!-- Card 3: Discussion & next action -->
                    <div class="fu-section-card">
                        <div class="fu-section-title mb-2">Discussion &amp; next action</div>
                        <div class="fu-grid-2">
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

                <!-- Recent Follow Ups Accordion/Card -->
                <div class="fu-section-card mt-2 mb-0">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fu-section-title"><i class="bi bi-clock-history me-1 text-success"></i> Recent Follow Ups</span>
                        <span class="badge bg-light text-secondary border" id="fuModalHistoryCountBadge">0</span>
                    </div>
                    <!-- Mobile Card List -->
                    <div class="fu-mobile-history" id="fuModalMobileHistoryList">
                        <div class="text-center text-muted py-3 small">Loading history...</div>
                    </div>
                    <!-- Desktop Table -->
                    <div class="fu-desktop-history table-responsive border rounded bg-white" style="max-height: 240px; overflow-y: auto;">
                        <table class="table table-bordered table-striped table-sm mb-0" style="font-size: 0.8rem; white-space: nowrap;">
                            <thead class="bg-light sticky-top" style="z-index: 1; box-shadow: 0 1px 2px rgba(0,0,0,0.08);">
                                <tr>
                                    <th>#</th>
                                    <th>Lead</th>
                                    <th>Project</th>
                                    <th>Flat</th>
                                    <th>Follow Up Date</th>
                                    <th>Follow Up Time</th>
                                    <th>Type &amp; Details</th>
                                    <th>Lead Status</th>
                                    <th>Follow Up Status</th>
                                    <th>Discussion Note</th>
                                    <th>Next Follow Up</th>
                                    <th>Next Action</th>
                                    <th>Follow Up With</th>
                                    <th class="text-center" style="min-width: 95px;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="createModalHistoryBody">
                                <tr>
                                    <td colspan="14" class="text-center text-muted">Loading history...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer fu-modal-footer">
                <small class="text-muted fu-footer-req-note">* Required fields</small>
                <div class="d-flex align-items-center gap-2 fu-footer-actions">
                    <button type="button" class="btn fu-btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="createFollowUpForm" class="btn fu-btn-save" id="saveFollowUpBtn">Save Follow Up</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const currentUserId = <?= $fuCurrentUserId ?>;
    const currentUserRole = <?= $fuCurrentUserRole ?>;
    const baseUrl = "<?= $GLOBALS['base_url'] ?>";
    let modalHistoryData = [];
    let modalHistoryById = {};
    let currentLeadMeta = null;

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
        $(containerSelector).off('click', '.fu-pill-btn').on('click', '.fu-pill-btn', function () {
            const val = $(this).data('val');
            $(containerSelector + ' .fu-pill-btn').removeClass('active');
            $(this).addClass('active');
            $(inputSelector).val(val);
            if (typeof onSelect === 'function') onSelect(val);
        });
    }

    function setPillValue(containerSelector, inputSelector, val) {
        $(inputSelector).val(val || '');
        $(containerSelector + ' .fu-pill-btn').removeClass('active');
        if (val) {
            $(containerSelector + ' .fu-pill-btn').each(function () {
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
            $('#fuVisitDurHint').text('Time Spent is mandatory when Site Visit is Conducted.');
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
            $('#fuPresDurHint').text('Time Spent is mandatory when Online Presentation is Conducted.');
        } else {
            $('#fuPresDurReqStar').hide();
            $('#fuPresDurBadge').removeClass('bg-danger-subtle text-danger border-danger-subtle').addClass('bg-white text-secondary border').text('Optional');
            $('#fuPresDurHint').text('Optional for Scheduled/Declined presentations. Required when Conducted.');
        }
    }

    const NON_CONTACT_TYPES = ['number off', 'wrong number', 'invalid number'];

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
                            option.classList.add('booked-option');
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
        $('#fuSavedBanner').hide();
        $('#createFollowUpModalTitle').text('Create Follow Up');
        $('#saveFollowUpBtn').removeClass('btn-warning text-dark fw-bold').addClass('fu-btn-save').html('Save Follow Up');

        let leadId = $('#createFollowUpLeadId').val();
        $('#createFollowUpForm')[0].reset();
        $('#createFollowUpLeadId').val(leadId);
        $('#createModalReassignTeamDiv, #createModalInterestedLocationDiv, #createModalTransferUserDiv').hide();
        $('#createModalInterestedLocationName').prop('required', false).val('');
        $('#createFollowUpFlatSelect').html('<option value="">Select Flat</option>');
        $('#createFollowUpProjectSelect').val('');
        if ($('#createFollowUpProjectSelect').hasClass('select2-hidden-accessible')) {
            $('#createFollowUpProjectSelect').trigger('change.select2');
        }

        // Default today's date
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        $('#createFollowUpForm input[name="follow_up_date"]').val(`${yyyy}-${mm}-${dd}`);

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

    function renderLeadBanner(leadMeta, leadId) {
        currentLeadMeta = leadMeta || null;
        $('#fuModalSubtitle').text('Sales CRM / Lead LD-' + leadId);
        const callBtn = $('#fuModalCallBtn');
        if (!leadMeta) {
            $('#fuBannerLeadName').text('Lead #' + leadId);
            $('#fuBannerLeadCode').text('Lead ID LD-' + leadId);
            $('#fuBannerOwner, #fuBannerProject').text('');
            $('#fuBannerLeadStatus').text('Pending');
            callBtn.css('display', 'none').attr('href', 'javascript:void(0)');
            return;
        }
        const phoneRaw = String(leadMeta.phone || '').trim();
        const phoneClean = phoneRaw.replace(/[^0-9+]/g, '');
        if (phoneClean) {
            callBtn.attr('href', 'tel:' + phoneClean).css('display', 'inline-flex');
            $('#fuModalCallText').text(window.innerWidth < 576 ? 'Call' : phoneRaw);
        } else {
            callBtn.css('display', 'none').attr('href', 'javascript:void(0)');
        }
        $('#fuBannerLeadName').text(leadMeta.full_name || ('Lead #' + leadId));
        $('#fuBannerLeadCode').text('Lead ID LD-' + leadId + (phoneRaw ? ' • ' + phoneRaw : ''));
        $('#fuBannerOwner').text(leadMeta.assigned_to_name ? ('Assigned to ' + leadMeta.assigned_to_name) : 'Unassigned');
        $('#fuBannerProject').text(leadMeta.project_name || '');
        $('#fuBannerLeadStatus').text(leadMeta.lead_type || 'Pending');

        if (!$('#createFollowUpEditId').val()) {
            if (leadMeta.project_id && !$('#createFollowUpProjectSelect').val()) {
                $('#createFollowUpProjectSelect').val(leadMeta.project_id);
                if ($('#createFollowUpProjectSelect').hasClass('select2-hidden-accessible')) {
                    $('#createFollowUpProjectSelect').trigger('change.select2');
                }
                loadFlatsForProject(leadMeta.project_id, null);
            }
            const defaultOwner = leadMeta.assigned_id || currentUserId;
            if (defaultOwner) {
                $('#fuVisitOwnerSelect').val(defaultOwner);
                if ($('#fuVisitTypeInput').val() === 'Self Visit') {
                    $('#fuVisitConductedBySelect').val(defaultOwner);
                }
            }
        }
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
            extra.push(`<span class="badge bg-light text-dark border" style="font-size:10px;">${escapeHtml(item.call_outcome)}${tt}</span>`);
        }
        if (item.visit_code || item.visit_status) {
            const vc = item.visit_code ? `<strong>${escapeHtml(item.visit_code)}</strong> ` : '';
            const vt = item.visit_type ? `${escapeHtml(item.visit_type)} · ` : '';
            const vs = item.visit_status ? escapeHtml(item.visit_status) : '';
            extra.push(`<span class="badge bg-info-subtle text-dark border border-info-subtle" style="font-size:10px;">${vc}${vt}${vs}</span>`);
        }
        if (item.presentation_status || item.presentation_platform) {
            const ps = [item.presentation_status, item.presentation_platform, item.presentation_feedback].filter(Boolean).join(' · ');
            extra.push(`<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10px;">${escapeHtml(ps)}</span>`);
        }
        if (!durationShown && secs > 0) {
            extra.push(`<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;"><i class="fa-regular fa-clock me-1"></i>${fmtDur(secs)}</span>`);
        }
        return main + (extra.length ? `<div class="mt-1 d-flex flex-wrap gap-1">${extra.join('')}</div>` : '');
    }

    function loadModalHistory(leadId) {
        let tbody = $('#createModalHistoryBody');
        let mobileList = $('#fuModalMobileHistoryList');
        tbody.html('<tr><td colspan="14" class="text-center text-muted">Loading history...</td></tr>');
        mobileList.html('<div class="text-center text-muted py-3 small">Loading history...</div>');
        modalHistoryData = [];
        modalHistoryById = {};

        fetch(`${baseUrl}/get-follow-up-history/${leadId}?with_meta=1`)
            .then(res => res.json())
            .then(resp => {
                const data = Array.isArray(resp) ? resp : (resp.history || []);
                if (!Array.isArray(resp) && resp.lead) {
                    renderLeadBanner(resp.lead, leadId);
                }

                $('#fuModalHistoryCountBadge').text(Array.isArray(data) ? data.length : 0);

                let html = '';
                let mobileHtml = '';
                if (Array.isArray(data) && data.length > 0) {
                    modalHistoryData = data;
                    data.forEach(item => {
                        if (item && item.id !== undefined && item.id !== null) {
                            modalHistoryById[String(item.id)] = item;
                        }
                        const canEdit = (currentUserId && (
                            Number(item.created_by) === Number(currentUserId) ||
                            Number(item.visit_owner_id) === Number(currentUserId) ||
                            Number(item.visit_conducted_by_id) === Number(currentUserId)
                        )) || (currentUserRole === 1);

                        const safeId = Number(item.id) || 0;
                        const viewBtnHtml = `<button type="button" class="btn btn-xs btn-outline-success py-0 px-2 me-1 view-modal-followup-note-btn" data-fuid="${safeId}" onclick="window.__fuModalViewNote(${safeId})" title="View saved note"><i class="fa-solid fa-eye"></i></button>`;
                        let actionHtml = viewBtnHtml + (canEdit
                            ? `<button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 edit-modal-followup-btn" data-fuid="${safeId}" onclick="window.__fuModalEditItem(${safeId})" title="Edit this follow up"><i class="fa-solid fa-pen-to-square me-1"></i> Edit</button>`
                            : `<span class="badge bg-light text-muted border py-1 px-2" title="No edit access"><i class="fa-solid fa-lock me-1"></i> Locked</span>`);

                        let lsBadge = '<span class="text-muted">—</span>';
                        if (item.lead_status) {
                            let lsCls = 'bg-secondary text-white';
                            let extraLoc = '';
                            if (['High Potential', 'High Prospect', 'Hot'].includes(item.lead_status)) lsCls = 'bg-danger text-white';
                            else if (item.lead_status === 'Qualification in Progress') lsCls = 'bg-info text-white';
                            else if (['Potential', 'Prospect', 'Warm'].includes(item.lead_status)) lsCls = 'bg-success text-white';
                            else if (['Visit Scheduled', 'Will Visit'].includes(item.lead_status)) lsCls = 'bg-info text-dark';
                            else if (['Visit Completed', 'Visited'].includes(item.lead_status)) lsCls = 'bg-primary text-white';
                            else if (item.lead_status === 'Interested in Other Location') {
                                lsCls = 'text-white" style="background-color: #8b5cf6 !important;';
                                if (item.interested_location_name) {
                                    extraLoc = `<div class="mt-1"><span class="badge rounded-pill px-1.5 py-0.5" style="font-size:9px; background-color: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe;">${escapeHtml(item.interested_location_name)}</span></div>`;
                                }
                            } else if (item.lead_status === 'No Response') lsCls = 'bg-warning text-dark';
                            else if (['Invalid Lead', 'Irrelevant'].includes(item.lead_status)) lsCls = 'bg-dark text-white';
                            lsBadge = `<span class="badge ${lsCls} px-2 py-1">${escapeHtml(item.lead_status)}</span>${extraLoc}`;
                        }

                        let fuStatusBadge = '<span class="badge bg-warning text-dark">Pending</span>';
                        if (item.status === 'completed') fuStatusBadge = '<span class="badge bg-success text-white">Completed</span>';
                        else if (item.status === 'missed') fuStatusBadge = '<span class="badge bg-danger text-white">Missed</span>';
                        else if (item.status === 'canceled') fuStatusBadge = '<span class="badge bg-secondary text-white">Canceled</span>';

                        const projFlat = [item.project_name, item.flat_name].filter(Boolean).join(' · ');
                        const dateTimeStr = [item.follow_up_date || '', item.follow_up_time ? String(item.follow_up_time).substring(0, 5) : ''].filter(Boolean).join(' ');
                        const nextInfo = [item.next_action || '', (item.next_follow_up_date && item.next_follow_up_date !== '0000-00-00') ? item.next_follow_up_date : ''].filter(Boolean).join(' · ');

                        html += `<tr>
                            <td>${item.id || ''}</td>
                            <td>${escapeHtml(item.lead_name || '')}</td>
                            <td>${escapeHtml(item.project_name || '')}</td>
                            <td>${escapeHtml(item.flat_name || '')}</td>
                            <td>${item.follow_up_date || ''}</td>
                            <td>${item.follow_up_time || ''}</td>
                            <td>${formatTypeDetails(item)}</td>
                            <td>${lsBadge}</td>
                            <td>${fuStatusBadge}</td>
                            <td title="${escapeHtml(item.discussion_note || '')}">${escapeHtml(item.discussion_note || '')}</td>
                            <td>${item.next_follow_up_date || ''}</td>
                            <td>${escapeHtml(item.next_action || '')}</td>
                            <td>${escapeHtml(item.agent_name || '')}</td>
                            <td class="text-center">${actionHtml}</td>
                        </tr>`;

                        mobileHtml += `<div class="fu-mobile-history-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark" style="font-size: 13px;">#${item.id || ''} • ${escapeHtml(dateTimeStr || '—')}</div>
                                    <div class="text-muted text-truncate" style="font-size: 11px;">By ${escapeHtml(item.agent_name || 'Agent')}${projFlat ? ' • ' + escapeHtml(projFlat) : ''}</div>
                                </div>
                                <div class="d-flex align-items-center flex-shrink-0">${actionHtml}</div>
                            </div>
                            <div class="mb-2">${formatTypeDetails(item)}</div>
                            <div class="d-flex flex-wrap gap-1 mb-2">${lsBadge} ${fuStatusBadge}</div>
                            ${item.discussion_note ? `<div class="fu-mobile-note-box mb-1">${escapeHtml(item.discussion_note)}</div>` : ''}
                            ${nextInfo ? `<div class="text-muted" style="font-size: 11px;"><i class="fa-solid fa-forward-step text-success me-1"></i>Next: ${escapeHtml(nextInfo)}</div>` : ''}
                        </div>`;
                    });

                    let badge = $(`.create-followup-btn[data-lead-id="${leadId}"] .action-badge`);
                    if (badge.length > 0) {
                        badge.text(data.length);
                    } else {
                        $(`.create-followup-btn[data-lead-id="${leadId}"]`).append(`<span class="action-badge">${data.length}</span>`);
                    }
                } else {
                    html = '<tr><td colspan="14" class="text-center text-muted">No history found.</td></tr>';
                    mobileHtml = '<div class="text-center text-muted py-3 small">No history found.</div>';
                }
                tbody.html(html);
                mobileList.html(mobileHtml);
                syncNoResponseNextDateRequirement();
            })
            .catch(() => {
                tbody.html('<tr><td colspan="14" class="text-center text-danger">Failed to load history</td></tr>');
                mobileList.html('<div class="text-center text-danger py-3 small">Failed to load history</div>');
            });
    }

    $(document).on('click', '.create-followup-btn', function () {
        let leadId = $(this).attr('data-lead-id');
        if (leadId) $('#createFollowUpLeadId').val(leadId);
    });

    $('#createFollowUpModal').on('show.bs.modal', function (event) {
        let button = event.relatedTarget ? $(event.relatedTarget) : $();
        let leadId = button.attr('data-lead-id') || $('#createFollowUpLeadId').val();
        $('#createFollowUpLeadId').val(leadId);
        resetFormToCreateMode();
        renderLeadBanner(null, leadId);
        loadModalHistory(leadId);
    });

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

    function openModalFollowUpNote(fuid) {
        const item = modalHistoryById[String(fuid)] || modalHistoryData.find(x => Number(x.id) === Number(fuid));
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
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom text-muted" style="font-size: 11px;">
                                <span><strong>By:</strong> ${escapeHtml(agentName)}</span>
                                <span>${escapeHtml(dateStr || '—')}</span>
                            </div>
                            <div class="mb-3">
                                <div class="text-uppercase fw-semibold mb-1" style="font-size: 10.5px; letter-spacing: 0.04em; color: #0b6e41;">Discussion Note</div>
                                <div class="p-3 rounded-3" style="white-space: pre-wrap; font-size: 15px; line-height: 1.55; font-weight: 600; color: #0d3b26; background: #eaf5ef; border: 1.5px solid #9fd4b8;">${escapeHtml(noteText)}</div>
                            </div>
                            ${planText ? `
                            <div class="mb-1">
                                <div class="fw-semibold text-muted mb-1" style="font-size: 11px;">Next Follow Up Plan Notes</div>
                                <div class="p-2 rounded border bg-light text-muted" style="white-space: pre-wrap; font-size: 12px; line-height: 1.45;">${escapeHtml(planText)}</div>
                            </div>` : ''}
                        </div>
                    `,
                    confirmButtonText: 'Close',
                    confirmButtonColor: '#0c6b3d',
                    width: '560px'
                });
                return;
            } catch (err) {
                console.error('Swal error:', err);
            }
        }
        alert(`Follow-up #${item.id} (${agentName})\n\nDiscussion Note:\n${noteText}` + (planText ? `\n\nNext Plan:\n${planText}` : ''));
    }

    function startModalEditFollowUp(fuid) {
        const item = modalHistoryById[String(fuid)] || modalHistoryData.find(x => Number(x.id) === Number(fuid));
        if (!item) return;

        $('#createFollowUpForm').attr('action', `${baseUrl}/update-follow-up`);
        $('#createFollowUpEditId').val(item.id);
        $('#followUpEditIdDisplay').text(item.id);
        $('#followUpEditCreatorDisplay').text(item.agent_name || 'You');
        $('#followUpEditModeAlert').removeClass('d-none').addClass('d-flex').css('display', 'flex');
        $('#createFollowUpModalTitle').text('Update Follow Up #' + item.id);
        $('#saveFollowUpBtn').removeClass('fu-btn-save').addClass('btn-warning text-dark fw-bold').html('Update Follow Up');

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

        // Populate Call details
        setPillValue('#fuCallOutcomePills', '#fuCallOutcomeInput', item.call_outcome || '');
        syncCallOutcomeUI(item.call_outcome || '');
        if (item.call_outcome === 'Connected' && editSecs > 0) {
            $('#fuTalkMin').val(editMin);
            $('#fuTalkSec').val(editSec);
        }

        // Populate Site Visit details
        $('#fuVisitCodeBadge').text(item.visit_code ? ('Visit ID ' + item.visit_code) : 'Visit ID Auto');
        setPillValue('#fuVisitTypePills', '#fuVisitTypeInput', item.visit_type || 'Self Visit');
        setPillValue('#fuVisitStatusPills', '#fuVisitStatusInput', item.visit_status || 'Scheduled');
        syncVisitStatusUI(item.visit_status || 'Scheduled');
        $('#fuVisitOwnerSelect').val(item.visit_owner_id || '');
        $('#fuVisitConductedBySelect').val(item.visit_conducted_by_id || '');
        $('#fuScheduledVisitAt').val(item.scheduled_visit_at ? String(item.scheduled_visit_at).replace(' ', 'T').slice(0, 16) : '');
        $('#fuActualVisitAt').val(item.actual_visit_at ? String(item.actual_visit_at).replace(' ', 'T').slice(0, 16) : '');

        // Populate Online Presentation details
        setPillValue('#fuPresOfferedPills', '#fuPresOfferedInput', item.presentation_offered || '');
        setPillValue('#fuPresOfferRespPills', '#fuPresOfferRespInput', item.presentation_offer_response || '');
        setPillValue('#fuPresStatusPills', '#fuPresStatusInput', item.presentation_status || '');
        syncPresStatusUI(item.presentation_status || '');
        setPillValue('#fuPresPlatformPills', '#fuPresPlatformInput', item.presentation_platform || '');
        setPillValue('#fuPresFeedbackPills', '#fuPresFeedbackInput', item.presentation_feedback || '');

        // Populate duration into the matching non-call card if present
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
        $('#createFollowUpModal .modal-body').animate({ scrollTop: 0 }, 300);
    }

    window.__fuModalViewNote = openModalFollowUpNote;
    window.__fuModalEditItem = startModalEditFollowUp;

    $(document).on('click', '#cancelFollowUpEditBtn', function () {
        resetFormToCreateMode();
    });

    $('#createFollowUpForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let submitBtn = $('#saveFollowUpBtn');
        let isEditMode = Boolean($('#createFollowUpEditId').val());
        let originalHtml = submitBtn.html();
        let leadId = $('#createFollowUpLeadId').val();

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

        // Validate & sync unified activity duration (talk_time_seconds)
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
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('#serverSideLeadTable')) {
                        $('#serverSideLeadTable').DataTable().ajax.reload(null, false);
                    }
                    resetFormToCreateMode();
                    loadModalHistory(leadId);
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
});
</script>
