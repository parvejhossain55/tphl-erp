<?php
$v2Title = 'HR Help Desk & Employee Satisfaction Portal';
$v2Subtitle = $isAdmin
    ? 'Manage all employee HR inquiries, assign agents, track 6-stage resolution lifecycle & 5-star service quality.'
    : 'Submit HR queries, attach files, track 6-stage ticket progress, chat with HR, and rate resolution quality.';
$v2Badge = 'Avg HR Rating: ' . ($ratingCount > 0 ? $avgRating . ' / 5 (' . $ratingCount . ')' : 'No ratings yet');
require __DIR__ . '/../_partials/header_tabs.php';

$hdStages = ['Submitted', 'Assigned', 'In Progress', 'Awaiting Employee', 'Resolved', 'Closed'];
$prioBadge = function (string $p): string {
    $pl = strtolower($p);
    $cls = match ($pl) {
        'urgent' => 'bg-danger text-white',
        'high'   => 'bg-warning text-dark',
        'low'    => 'bg-secondary-subtle text-secondary',
        default  => 'bg-info-subtle text-dark',
    };
    return '<span class="badge ' . $cls . '">' . hrmV2E($p) . '</span>';
};
?>
<div class="app__slide-wrapper">
    <!-- 5 KPI Analytics Cards (TPHL-ERP-V2 Parity) -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="d-flex justify-content-between align-items-center text-muted small fw-semibold">
                        <span>TOTAL TICKETS</span><i class="fa-solid fa-life-ring text-success"></i>
                    </div>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= (int) ($analytics['total_tickets'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="d-flex justify-content-between align-items-center text-muted small fw-semibold">
                        <span>OPEN / IN PROGRESS</span><i class="fa-regular fa-clock text-primary"></i>
                    </div>
                    <div class="fs-4 fw-bold text-primary mt-1"><?= (int) ($analytics['open_tickets'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="d-flex justify-content-between align-items-center text-muted small fw-semibold">
                        <span>RESOLVED &amp; CLOSED</span><i class="fa-solid fa-circle-check text-success"></i>
                    </div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= (int) ($analytics['resolved_closed_tickets'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="d-flex justify-content-between align-items-center text-muted small fw-semibold">
                        <span>AVG 5-STAR RATING</span><i class="fa-solid fa-star text-warning"></i>
                    </div>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= $ratingCount > 0 ? number_format((float) $avgRating, 1) . ' / 5' : '—' ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="d-flex justify-content-between align-items-center text-muted small fw-semibold">
                        <span>SATISFACTION RATE</span><i class="fa-solid fa-face-smile text-success"></i>
                    </div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= $ratingCount > 0 ? (int) ($analytics['satisfaction_rate'] ?? 0) . '%' : '—' ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="<?= $base_url ?>/hrm-v2/helpdesk" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Stage / Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="all">All Stages</option>
                        <?php foreach ($statuses as $st): ?>
                            <option value="<?= hrmV2E($st) ?>" <?= ($filters['status'] ?? 'all') === $st ? 'selected' : '' ?>><?= hrmV2E($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Category</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $ct): ?>
                            <option value="<?= hrmV2E($ct) ?>" <?= ($filters['category'] ?? 'all') === $ct ? 'selected' : '' ?>><?= hrmV2E($ct) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Priority</label>
                    <select name="priority" class="form-select form-select-sm">
                        <option value="all">All Priorities</option>
                        <?php foreach ($priorities as $pr): ?>
                            <option value="<?= hrmV2E($pr) ?>" <?= ($filters['priority'] ?? 'all') === $pr ? 'selected' : '' ?>><?= hrmV2E($pr) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm text-white w-100" style="background:#0f6b43;"><i class="fa-solid fa-filter me-1"></i>Apply</button>
                </div>
                <div class="col-md-2">
                    <a href="<?= $base_url ?>/hrm-v2/helpdesk" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row ">
        <!-- Left: New Ticket Form & Ticket Queue -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-2 fw-bold small d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-plus text-success me-1"></i>Submit New HR Help Desk Ticket</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= $base_url ?>/hrm-v2/helpdesk/create" enctype="multipart/form-data">
                        <div class="row g-2 mb-2">
                            <div class="col-7">
                                <label class="form-label small fw-semibold mb-1">Category *</label>
                                <select name="category" class="form-select form-select-sm">
                                    <?php foreach ($categories as $ct): ?>
                                        <option value="<?= hrmV2E($ct) ?>"><?= hrmV2E($ct) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-5">
                                <label class="form-label small fw-semibold mb-1">Priority *</label>
                                <select name="priority" class="form-select form-select-sm">
                                    <?php foreach ($priorities as $pr): ?>
                                        <option value="<?= hrmV2E($pr) ?>" <?= $pr === 'Normal' ? 'selected' : '' ?>><?= hrmV2E($pr) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Subject *</label>
                            <input type="text" name="subject" class="form-control form-control-sm" placeholder="Short summary of your HR request" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Description *</label>
                            <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Provide complete details so HR can resolve quickly..." required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold mb-1">Attachment (Optional — PDF/JPG/PNG/DOCX, Max 5MB)</label>
                            <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx">
                        </div>
                        <button class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;">
                            <i class="fa-solid fa-paper-plane me-1"></i>Submit Ticket
                        </button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center gap-2">
                    <span class="fw-bold small"><?= $isAdmin ? 'All HR Support Tickets' : 'My & Assigned Tickets' ?> (<?= count($tickets) ?>)</span>
                    <input type="text" id="hdQueueSearch" class="form-control form-control-sm" style="max-width:170px;" placeholder="Live filter..." oninput="filterHdQueue(this.value)">
                </div>
                <div class="list-group list-group-flush small" id="hdQueueList" style="max-height:540px;overflow-y:auto;">
                    <?php if (empty($tickets)): ?>
                        <div class="p-4 text-center text-muted">No support tickets matched your filters.</div>
                    <?php endif; ?>
                    <?php foreach ($tickets as $t): ?>
                        <?php $isSel = $selectedTicket && (int) $selectedTicket['id'] === (int) $t['id']; ?>
                        <a href="<?= $base_url ?>/hrm-v2/helpdesk?ticket_id=<?= (int) $t['id'] ?>&status=<?= urlencode($filters['status']) ?>&category=<?= urlencode($filters['category']) ?>&priority=<?= urlencode($filters['priority']) ?>"
                           class="list-group-item list-group-item-action hd-queue-item <?= $isSel ? 'active' : '' ?>"
                           style="<?= $isSel ? 'background:#0f6b43;border-color:#0f6b43;color:#fff;' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center gap-1">
                                <strong><?= hrmV2E($t['ticket_no']) ?></strong>
                                <span class="badge <?= $isSel ? 'bg-white text-success' : 'bg-light text-dark border' ?>"><?= hrmV2E($t['status']) ?></span>
                            </div>
                            <div class="fw-semibold mt-1"><?= hrmV2E($t['subject']) ?></div>
                            <div class="mt-1 <?= $isSel ? 'text-white-50' : 'text-muted' ?>" style="font-size:11px;">
                                <?= hrmV2E($t['category']) ?> &bull; <?= hrmV2E($t['priority']) ?> &bull; <?= hrmV2E($t['full_name'] ?? 'Me') ?>
                                <?php if (!empty($t['assigned_name_snapshot'])): ?>
                                    &bull; Agent: <?= hrmV2E($t['assigned_name_snapshot']) ?>
                                <?php endif; ?>
                                <?php if (!empty($t['feedback_rating'])): ?>
                                    &bull; <span class="<?= $isSel ? 'text-warning' : 'text-warning fw-bold' ?>">★ <?= (int) $t['feedback_rating'] ?>/5</span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right: Selected Ticket 6-Stage Workspace, Agent Assignment, Threaded Chat & 5-Star Feedback -->
        <div class="col-lg-7">
            <?php if ($selectedTicket): ?>
                <?php
                $tStatus     = (string) ($selectedTicket['status'] ?: 'Submitted');
                $isOwner     = ((int) $selectedTicket['user_id'] === (int) $myUserId) || ((int) $myEmpId > 0 && (int) $selectedTicket['employee_id'] === (int) $myEmpId);
                $isAssigned  = (int) $myUserId > 0 && (int) ($selectedTicket['assigned_to'] ?? 0) === (int) $myUserId;
                $canUpdate   = $isAdmin || $isAssigned;
                $curStageIdx = array_search($tStatus, $hdStages, true);
                if ($curStageIdx === false) { $curStageIdx = 0; }
                $hasFeedback = !empty($selectedTicket['feedback_rating']);
                $canRate     = $isOwner && in_array($tStatus, ['Resolved', 'Closed'], true) && !$hasFeedback;
                $isLocked    = ($tStatus === 'Closed' && !$canUpdate);
                ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h6 class="mb-0 fw-bold text-dark"><?= hrmV2E($selectedTicket['ticket_no']) ?> — <?= hrmV2E($selectedTicket['subject']) ?></h6>
                                <?= $prioBadge($selectedTicket['priority'] ?? 'Normal') ?>
                            </div>
                            <div class="small text-muted mt-1">
                                <?= hrmV2E($selectedTicket['category']) ?>
                                &bull; Raised by: <strong><?= hrmV2E($selectedTicket['full_name'] ?? 'Employee') ?></strong> (<?= hrmV2E($selectedTicket['dept_name'] ?? 'General') ?>)
                                &bull; <?= hrmV2DateTime($selectedTicket['created_at']) ?>
                            </div>
                            <div class="small text-muted mt-1">
                                Assigned Agent: <strong class="text-dark"><?= hrmV2E($selectedTicket['assigned_name_snapshot'] ?: 'Unassigned') ?></strong>
                                <?php if (!empty($selectedTicket['resolved_at'])): ?>
                                    &bull; Resolved: <strong><?= hrmV2DateTime($selectedTicket['resolved_at']) ?></strong> (<?= hrmV2E($selectedTicket['resolved_name_snapshot'] ?: 'HR') ?>)
                                <?php endif; ?>
                                <?php if (!empty($selectedTicket['closed_at'])): ?>
                                    &bull; Closed: <strong><?= hrmV2DateTime($selectedTicket['closed_at']) ?></strong>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?= hrmV2StatusBadge($tStatus) ?>
                    </div>

                    <div class="card-body">
                        <!-- 6-Stage Lifecycle Progress Stepper -->
                        <div class="d-flex flex-wrap gap-1 mb-3 pb-2 border-bottom">
                            <?php foreach ($hdStages as $idx => $stName): ?>
                                <?php
                                $done = $idx < $curStageIdx;
                                $curr = $idx === $curStageIdx;
                                $cls  = $curr ? 'bg-success text-white fw-bold' : ($done ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border');
                                ?>
                                <span class="badge <?= $cls ?> px-2 py-1" style="font-size:10.5px;">
                                    <?= $done ? '<i class="fa-solid fa-check me-1"></i>' : '' ?><?= ($idx + 1) . '. ' . hrmV2E($stName) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>

                        <!-- HR Admin / Assigned Agent Stage & Assignment Panel -->
                        <?php if ($canUpdate): ?>
                            <div class="p-3 rounded border bg-light mb-3">
                                <div class="fw-bold small text-success mb-2">
                                    <i class="fa-solid fa-user-shield me-1"></i>Stage Lifecycle &amp; HR Agent Assignment
                                </div>
                                <form method="POST" action="<?= $base_url ?>/hrm-v2/helpdesk/status" class="row g-2 align-items-end">
                                    <input type="hidden" name="ticket_id" value="<?= (int) $selectedTicket['id'] ?>">
                                    <?php if ($isAdmin): ?>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold mb-1">Assign HR / ERP Agent</label>
                                            <select name="assigned_to" class="form-select form-select-sm">
                                                <option value="0">— Keep / Unassigned —</option>
                                                <?php foreach ($hrAgents as $ag): ?>
                                                    <option value="<?= (int) $ag['id'] ?>" <?= (int) ($selectedTicket['assigned_to'] ?? 0) === (int) $ag['id'] ? 'selected' : '' ?>>
                                                        <?= hrmV2E($ag['full_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    <?php endif; ?>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1">Update Stage</label>
                                        <select name="status" class="form-select form-select-sm">
                                            <?php foreach ($statuses as $st): ?>
                                                <option value="<?= hrmV2E($st) ?>" <?= $tStatus === $st ? 'selected' : '' ?>><?= hrmV2E($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-<?= $isAdmin ? '3' : '6' ?>">
                                        <label class="form-label small fw-semibold mb-1">Audit Remarks (Optional)</label>
                                        <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Reason or update note...">
                                    </div>
                                    <div class="col-md-<?= $isAdmin ? '2' : '3' ?>">
                                        <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;">Update</button>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>

                        <!-- Original Ticket Attachment (if any) -->
                        <?php if (!empty($selectedTicket['attachment_path'])): ?>
                            <div class="mb-3">
                                <a href="<?= $base_url . '/' . hrmV2E(ltrim($selectedTicket['attachment_path'], '/')) ?>" target="_blank" class="btn btn-sm btn-outline-success py-1 px-2">
                                    <i class="fa-solid fa-paperclip me-1"></i>View Ticket Attachment
                                </a>
                            </div>
                        <?php endif; ?>

                        <!-- Threaded Conversation -->
                        <div class="mb-3">
                            <?php if (empty($messages)): ?>
                                <div class="p-3 bg-light rounded mb-2 small">
                                    <div class="fw-bold mb-1">Original Request:</div>
                                    <?= nl2br(hrmV2E($selectedTicket['description'])) ?>
                                </div>
                            <?php else: ?>
                                <?php foreach ($messages as $m): ?>
                                    <div class="p-2 px-3 rounded mb-2 small <?= !empty($m['is_hr_reply']) ? 'bg-success-subtle border-start border-3 border-success' : 'bg-light border' ?>">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?= hrmV2E($m['sender_name_snapshot']) ?></strong>
                                                <?php if (!empty($m['is_hr_reply'])): ?>
                                                    <span class="badge bg-success ms-1">HR / Agent</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-dark border ms-1">Employee</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="text-muted" style="font-size:11px;"><?= hrmV2DateTime($m['created_at']) ?></span>
                                        </div>
                                        <div class="mt-1"><?= nl2br(hrmV2E($m['message'])) ?></div>
                                        <?php if (!empty($m['attachment_path'])): ?>
                                            <div class="mt-2">
                                                <a href="<?= $base_url . '/' . hrmV2E(ltrim($m['attachment_path'], '/')) ?>" target="_blank" class="badge bg-white text-success border border-success text-decoration-none px-2 py-1">
                                                    <i class="fa-solid fa-paperclip me-1"></i>View Attachment
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Reply Box (Locked when Closed for non-support employees) -->
                        <?php if ($isLocked): ?>
                            <div class="alert alert-secondary small py-2 mb-3">
                                <i class="fa-solid fa-lock me-1"></i>This ticket is <strong>Closed</strong>. Please open a new Help Desk ticket if you need further support.
                            </div>
                        <?php else: ?>
                            <form method="POST" action="<?= $base_url ?>/hrm-v2/helpdesk/reply" enctype="multipart/form-data" class="mt-3 pt-3 border-top">
                                <input type="hidden" name="ticket_id" value="<?= (int) $selectedTicket['id'] ?>">
                                <div class="mb-2">
                                    <textarea name="message" rows="2" class="form-control form-control-sm" placeholder="Write a reply..." required></textarea>
                                </div>
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-5">
                                        <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" title="Optional attachment">
                                    </div>
                                    <div class="col-md-4">
                                        <?php if ($canUpdate): ?>
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="">Auto Stage (In Progress)</option>
                                                <option value="In Progress">In Progress</option>
                                                <option value="Awaiting Employee">Awaiting Employee</option>
                                                <option value="Resolved">Mark Resolved</option>
                                                <option value="Closed">Close Ticket</option>
                                            </select>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-3">
                                        <button class="btn btn-sm text-white w-100 fw-semibold" style="background:#0f6b43;">
                                            <i class="fa-solid fa-reply me-1"></i>Send Reply
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>

                        <!-- 5-Star Employee Feedback & Satisfaction Section (TPHL-ERP-V2 Parity) -->
                        <?php if ($hasFeedback): ?>
                            <div class="mt-4 p-3 border border-success-subtle rounded bg-success-subtle small">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-success"><i class="fa-solid fa-star text-warning me-1"></i>Employee 5-Star Feedback Submitted</strong>
                                    <span class="badge bg-success"><?= (int) $selectedTicket['feedback_rating'] ?> / 5 ★ &bull; <?= hrmV2E(ucfirst($selectedTicket['feedback_satisfaction'] ?? 'satisfied')) ?></span>
                                </div>
                                <?php if (!empty($selectedTicket['feedback_comment'])): ?>
                                    <div class="text-dark mt-1">"<?= hrmV2E($selectedTicket['feedback_comment']) ?>"</div>
                                <?php endif; ?>
                                <?php if (!empty($selectedTicket['feedback_submitted_at'])): ?>
                                    <div class="text-muted mt-1" style="font-size:11px;">Rated on <?= hrmV2DateTime($selectedTicket['feedback_submitted_at']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($canRate): ?>
                            <div class="mt-4 p-3 border border-warning rounded bg-light">
                                <div class="fw-bold small mb-2">
                                    <i class="fa-solid fa-star text-warning me-1"></i>Rate HR Resolution Quality (1 to 5 Stars)
                                    <span class="text-muted fw-normal ms-1">(Submitting feedback will automatically close this ticket)</span>
                                </div>
                                <form method="POST" action="<?= $base_url ?>/hrm-v2/helpdesk/feedback" class="row g-2 align-items-end">
                                    <input type="hidden" name="ticket_id" value="<?= (int) $selectedTicket['id'] ?>">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1">Star Rating *</label>
                                        <select name="rating" class="form-select form-select-sm">
                                            <option value="5">★★★★★ (5 - Excellent)</option>
                                            <option value="4">★★★★☆ (4 - Good)</option>
                                            <option value="3">★★★☆☆ (3 - Average)</option>
                                            <option value="2">★★☆☆☆ (2 - Needs Work)</option>
                                            <option value="1">★☆☆☆☆ (1 - Poor)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold mb-1">Satisfaction *</label>
                                        <select name="satisfaction_level" class="form-select form-select-sm">
                                            <option value="satisfied">Satisfied</option>
                                            <option value="neutral">Neutral</option>
                                            <option value="dissatisfied">Dissatisfied</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold mb-1">Feedback Comment</label>
                                        <input type="text" name="comment" class="form-control form-control-sm" placeholder="Optional remarks about HR support...">
                                    </div>
                                    <div class="col-12 text-end mt-2">
                                        <button class="btn btn-sm btn-warning px-4 fw-semibold">
                                            <i class="fa-solid fa-star me-1"></i>Submit 5-Star Rating &amp; Close
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php elseif ($isOwner): ?>
                            <div class="mt-3 p-2 px-3 rounded border bg-light small text-muted">
                                <i class="fa-regular fa-star me-1"></i>5-Star Rating will unlock automatically once HR marks this ticket as <strong>Resolved</strong>.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">Select a ticket from the left or submit a new HR Help Desk ticket.</div></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function filterHdQueue(q) {
    const term = (q || '').trim().toLowerCase();
    document.querySelectorAll('#hdQueueList .hd-queue-item').forEach(el => {
        el.style.display = !term || el.textContent.toLowerCase().includes(term) ? '' : 'none';
    });
}
</script>
