<?php
$baseUrl = $GLOBALS['base_url'] ?? '';
$fmtDur = function (int $secs): string {
    if ($secs <= 0) return '0m 0s';
    $h = intdiv($secs, 3600);
    $m = intdiv($secs % 3600, 60);
    $s = $secs % 60;
    if ($h > 0) {
        return $h . 'h ' . $m . 'm' . ($s > 0 ? ' ' . $s . 's' : '');
    }
    return $m . 'm ' . $s . 's';
};

$fmtDurShort = function (int $secs): string {
    if ($secs <= 0) return '—';
    $h = intdiv($secs, 3600);
    $m = intdiv($secs % 3600, 60);
    $s = $secs % 60;
    if ($h > 0) return "{$h}h {$m}m";
    if ($m > 0) return "{$m}m " . ($s > 0 ? "{$s}s" : '');
    return "{$s}s";
};

$displayDate = date('D, d M Y', strtotime($date));
?>

<style>
.dad-page {
    max-width: 1140px;
    margin: 0 auto;
    padding-bottom: 2.5rem;
}
.dad-topbar {
    position: sticky;
    top: 0;
    z-index: 20;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(8px);
    border: 1px solid #e3ebe6;
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 14px;
    box-shadow: 0 4px 14px rgba(13, 59, 38, 0.06);
}
.dad-back-btn {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: 1px solid #d5e6dc;
    background: #eef7f2;
    color: #0d5c37;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    flex-shrink: 0;
    transition: background 0.15s ease;
}
.dad-back-btn:hover {
    background: #dceee4;
    color: #094429;
}
.dad-hero {
    background: linear-gradient(135deg, #0b4f2f 0%, #0f6d40 55%, #168550 100%);
    color: #ffffff;
    border-radius: 16px;
    padding: 18px 20px;
    margin-bottom: 14px;
    box-shadow: 0 8px 24px rgba(11, 79, 47, 0.18);
}
.dad-hero-time {
    font-size: clamp(1.65rem, 4.5vw, 2.35rem);
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.15;
}
.dad-hero-chip {
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.22);
    border-radius: 10px;
    padding: 6px 11px;
    font-size: 12px;
    color: #f3fbf7;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.dad-kpi-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 16px;
}
@media (max-width: 991.98px) {
    .dad-kpi-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 479.98px) {
    .dad-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
}
.dad-kpi-card {
    background: #ffffff;
    border: 1px solid #e4ebe7;
    border-radius: 12px;
    padding: 12px 10px;
    text-align: center;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.025);
}
.dad-kpi-label {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
    margin-bottom: 4px;
}
.dad-kpi-val {
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.15;
}
.dad-kpi-sub {
    font-size: 10.5px;
    color: #64748b;
    margin-top: 3px;
}
.dad-section-card {
    background: #ffffff;
    border: 1px solid #e4ebe7;
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 14px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.025);
}
.dad-section-title {
    font-size: 14px;
    font-weight: 700;
    color: #132a1e;
    display: flex;
    align-items: center;
    gap: 8px;
}
.dad-cat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 12px;
}
.dad-cat-card {
    border: 1px solid #e4ebe7;
    border-radius: 12px;
    padding: 14px;
    background: #fbfdfc;
}
.dad-cat-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
}
.dad-progress {
    height: 6px;
    border-radius: 99px;
    background: #e9f0ec;
    overflow: hidden;
}
.dad-progress-bar {
    height: 100%;
    border-radius: 99px;
}
.dad-type-row {
    padding: 10px 0;
    border-bottom: 1px dashed #e6ede9;
}
.dad-type-row:last-child {
    border-bottom: 0;
}
.dad-tabs-scroll {
    display: flex;
    gap: 8px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    padding-bottom: 4px;
    scrollbar-width: none;
}
.dad-tabs-scroll::-webkit-scrollbar {
    display: none;
}
.dad-tab-pill {
    white-space: nowrap;
    border: 1px solid #d7e3dc;
    background: #f5f9f7;
    color: #2f4338;
    border-radius: 10px;
    padding: 8px 14px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.dad-tab-pill.active {
    background: #0d6b3d;
    border-color: #0d6b3d;
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(13, 107, 61, 0.22);
}
.dad-filter-chip {
    white-space: nowrap;
    border: 1px solid #dce5e0;
    background: #ffffff;
    color: #475569;
    border-radius: 99px;
    padding: 4px 12px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
}
.dad-filter-chip.active {
    background: #e8f5ee;
    border-color: #6bc295;
    color: #0b6e41;
}
/* Mobile Activity Cards */
.dad-mobile-card {
    border: 1px solid #e3ebe6;
    border-radius: 12px;
    padding: 12px 14px;
    background: #ffffff;
    margin-bottom: 10px;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
}
.dad-phone-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 9px;
    border-radius: 99px;
    background: #eef7f2;
    color: #0b6e41;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
}
.dad-phone-btn:hover {
    background: #dceee4;
    color: #084e2e;
}
.dad-note-box {
    background: #f8faf9;
    border-left: 3px solid #0d6b3d;
    border-radius: 6px;
    padding: 8px 10px;
    font-size: 12.5px;
    color: #1e293b;
    white-space: pre-wrap;
    word-break: break-word;
}
@media (max-width: 767.98px) {
    .dad-desktop-table { display: none !important; }
    .dad-mobile-list { display: block !important; }
    .dad-section-card { padding: 13px; }
    .dad-hero { padding: 15px; }
}
@media (min-width: 768px) {
    .dad-desktop-table { display: block !important; }
    .dad-mobile-list { display: none !important; }
}
</style>

<div class="main-content app-content">
    <div class="container-fluid pt-3">
        <div class="dad-page">

            <!-- Sticky App-Style Top Bar -->
            <div class="dad-topbar d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="dad-back-btn" title="Back to Daily Report">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <div class="min-w-0">
                        <h5 class="mb-0 fw-bold text-dark text-truncate" style="font-size: 15.5px;">
                            <?= htmlspecialchars($member['member_name'] ?? 'Member Activity') ?>
                        </h5>
                        <div class="text-muted text-truncate" style="font-size: 11.5px;">
                            <?php if ($member): ?>
                                <?= htmlspecialchars($member['level_designation'] ?? '') ?>
                                <?php if (!empty($member['team_name'])): ?> • <?= htmlspecialchars($member['team_name']) ?><?php endif; ?>
                                <?php if (!empty($member['branch_name'])): ?> • <?= htmlspecialchars($member['branch_name']) ?><?php endif; ?>
                            <?php else: ?>
                                Daily Activity Details
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Date Picker Form -->
                <form method="GET" action="<?= $baseUrl ?>/sales-activity-daily-details" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="user_id" value="<?= (int)$targetUserId ?>">
                    <?php if (!empty($selectedTeamId)): ?>
                        <input type="hidden" name="team_id" value="<?= (int)$selectedTeamId ?>">
                    <?php endif; ?>
                    <?php if (!empty($salesManagerId)): ?>
                        <input type="hidden" name="sales_manager_id" value="<?= (int)$salesManagerId ?>">
                    <?php endif; ?>
                    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>"
                           class="form-control form-control-sm"
                           style="max-width: 148px; border-radius: 9px; font-weight: 600;"
                           onchange="this.form.submit()">
                </form>
            </div>

            <?php if (!$member): ?>
                <div class="dad-section-card text-center py-5">
                    <i class="fa-regular fa-calendar-xmark fa-2x text-muted mb-2"></i>
                    <h6 class="fw-bold text-dark mb-1">No Activity Data Found</h6>
                    <p class="text-muted small mb-3">No daily activity record was found for this member on <?= htmlspecialchars($displayDate) ?> within your access scope.</p>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-success px-3">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Daily Report
                    </a>
                </div>
            <?php else: ?>
                <?php
                $totalSecs        = (int)($member['total_time_spent_seconds'] ?? 0);
                $callTalkSecs     = (int)($member['talk_time_seconds'] ?? 0);
                $cardBreakdown    = $member['card_breakdown'] ?? [];
                $typeBreakdown    = $member['type_breakdown'] ?? [];
                $followUps        = $member['daily_follow_ups'] ?? [];
                $visits           = $member['daily_visits'] ?? [];
                $presentations    = $member['daily_presentations'] ?? [];
                $soldUnits        = $member['sold_units_details'] ?? [];
                $selfVisits       = (int)($member['self_visits_count'] ?? 0);
                $collabVisits     = (int)($member['collab_visits_count'] ?? 0);
                $selfCond         = (int)($member['self_visits_conducted'] ?? 0);
                $collabCond       = (int)($member['collab_visits_conducted'] ?? 0);
                $totalVisitsAll   = $selfVisits + $collabVisits;
                ?>

                <!-- Hero Total Time Spent Card -->
                <div class="dad-hero">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <div class="text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.06em; color: #bfe8d2;">
                                <i class="fa-regular fa-clock me-1"></i> Total Time Spent • <?= htmlspecialchars($displayDate) ?>
                            </div>
                            <div class="dad-hero-time mt-1"><?= htmlspecialchars($fmtDur($totalSecs)) ?></div>
                            <div class="small mt-1" style="color: #d6f1e2;">
                                Across <?= count($followUps) ?> follow-up <?= count($followUps) === 1 ? 'activity' : 'activities' ?> (all types combined)
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="dad-hero-chip">
                                <i class="fa-solid fa-phone-volume"></i>
                                Connected Calls: <strong><?= (int)($member['connected_calls'] ?? 0) ?></strong> (<?= htmlspecialchars($fmtDurShort($callTalkSecs)) ?>)
                            </span>
                            <span class="dad-hero-chip">
                                <i class="fa-solid fa-person-walking"></i>
                                Self Visit: <strong><?= $selfVisits ?></strong>
                            </span>
                            <span class="dad-hero-chip">
                                <i class="fa-solid fa-people-group"></i>
                                Collaboration Visit: <strong><?= $collabVisits ?></strong>
                            </span>
                            <?php if ((int)($member['online_pres_conducted'] ?? 0) > 0): ?>
                                <span class="dad-hero-chip">
                                    <i class="fa-solid fa-display"></i>
                                    Online Pres Conducted: <strong><?= (int)$member['online_pres_conducted'] ?></strong>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Compact KPI Grid -->
                <div class="dad-kpi-grid">
                    <div class="dad-kpi-card">
                        <div class="dad-kpi-label">Assigned</div>
                        <div class="dad-kpi-val text-primary"><?= (int)($member['assigned_leads'] ?? 0) ?></div>
                    </div>
                    <div class="dad-kpi-card">
                        <div class="dad-kpi-label">Follow-Ups</div>
                        <div class="dad-kpi-val text-dark"><?= (int)($member['total_follow_up'] ?? 0) ?></div>
                        <div class="dad-kpi-sub"><?= count($followUps) ?> total entries</div>
                    </div>
                    <div class="dad-kpi-card">
                        <div class="dad-kpi-label">Contacted</div>
                        <div class="dad-kpi-val text-success"><?= (int)($member['total_contacted'] ?? 0) ?></div>
                    </div>
                    <div class="dad-kpi-card">
                        <div class="dad-kpi-label">Not Contacted</div>
                        <div class="dad-kpi-val text-danger"><?= (int)($member['total_not_contacted'] ?? 0) ?></div>
                    </div>
                    <div class="dad-kpi-card">
                        <div class="dad-kpi-label">Site Visits</div>
                        <div class="dad-kpi-val text-info"><?= $totalVisitsAll ?></div>
                        <div class="dad-kpi-sub">Self: <?= $selfVisits ?> · Collab: <?= $collabVisits ?></div>
                    </div>
                    <div class="dad-kpi-card">
                        <div class="dad-kpi-label">Units Sold</div>
                        <div class="dad-kpi-val text-warning"><?= (int)($member['units_sold'] ?? 0) ?></div>
                    </div>
                </div>

                <!-- Section 1: Follow-Up Card Type Breakdown (Only categories with activity) -->
                <?php if (!empty($cardBreakdown)): ?>
                    <div class="dad-section-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="dad-section-title">
                                <i class="fa-solid fa-layer-group text-success"></i>
                                Activity Breakdown by Follow-Up Card Type
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                <?= count($cardBreakdown) ?> Active <?= count($cardBreakdown) === 1 ? 'Category' : 'Categories' ?>
                            </span>
                        </div>
                        <div class="dad-cat-grid">
                            <?php
                            $catStyles = [
                                'call' => ['icon' => 'fa-phone', 'bg' => '#e8f5ee', 'color' => '#0b6e41', 'bar' => '#0d8a50'],
                                'site_visit' => ['icon' => 'fa-location-dot', 'bg' => '#e6f4fb', 'color' => '#0284c7', 'bar' => '#0ea5e9'],
                                'online_presentation' => ['icon' => 'fa-laptop', 'bg' => '#f1ecfe', 'color' => '#6d28d9', 'bar' => '#7c3aed'],
                                'other' => ['icon' => 'fa-comments', 'bg' => '#fef3e6', 'color' => '#c2410c', 'bar' => '#ea580c'],
                            ];
                            foreach ($cardBreakdown as $cb):
                                $ck = $cb['key'];
                                $st = $catStyles[$ck] ?? $catStyles['other'];
                                $cbSecs = (int)($cb['time_spent_seconds'] ?? 0);
                                $pct = $totalSecs > 0 ? round(($cbSecs / $totalSecs) * 100) : 0;
                            ?>
                                <div class="dad-cat-card">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="dad-cat-icon" style="background: <?= $st['bg'] ?>; color: <?= $st['color'] ?>;">
                                                <i class="fa-solid <?= $st['icon'] ?>"></i>
                                            </span>
                                            <div>
                                                <div class="fw-bold text-dark" style="font-size: 13.5px;"><?= htmlspecialchars($cb['title']) ?></div>
                                                <div class="text-muted" style="font-size: 11px;"><?= (int)$cb['count'] ?> <?= (int)$cb['count'] === 1 ? 'activity' : 'activities' ?></div>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-bold" style="color: <?= $st['color'] ?>; font-size: 14px;"><?= htmlspecialchars($fmtDur($cbSecs)) ?></div>
                                            <div class="text-muted" style="font-size: 10.5px;"><?= $pct ?>% of time</div>
                                        </div>
                                    </div>
                                    <div class="dad-progress mb-2">
                                        <div class="dad-progress-bar" style="width: <?= max($pct, $cbSecs > 0 ? 4 : 0) ?>%; background: <?= $st['bar'] ?>;"></div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1" style="font-size: 11px;">
                                        <?php if ($ck === 'call'): ?>
                                            <span class="badge bg-success-subtle text-success">Connected: <?= (int)$cb['connected'] ?></span>
                                            <span class="badge bg-secondary-subtle text-secondary">Not Connected: <?= (int)$cb['not_connected'] ?></span>
                                        <?php elseif ($ck === 'site_visit'): ?>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">Self Visit: <?= (int)$cb['self_visits'] ?></span>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Collab Visit: <?= (int)$cb['collab_visits'] ?></span>
                                            <span class="badge bg-success-subtle text-success">Conducted: <?= (int)$cb['conducted'] ?></span>
                                            <?php if ((int)$cb['scheduled'] > 0): ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis">Scheduled: <?= (int)$cb['scheduled'] ?></span>
                                            <?php endif; ?>
                                            <?php if ((int)$cb['cancelled'] > 0): ?>
                                                <span class="badge bg-danger-subtle text-danger">Cancel/No-show: <?= (int)$cb['cancelled'] ?></span>
                                            <?php endif; ?>
                                        <?php elseif ($ck === 'online_presentation'): ?>
                                            <span class="badge bg-success-subtle text-success">Conducted: <?= (int)$cb['conducted'] ?></span>
                                            <?php if ((int)$cb['scheduled'] > 0): ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis">Scheduled: <?= (int)$cb['scheduled'] ?></span>
                                            <?php endif; ?>
                                            <?php if ((int)$cb['declined'] > 0): ?>
                                                <span class="badge bg-danger-subtle text-danger">Declined: <?= (int)$cb['declined'] ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark border">Channel Activities: <?= (int)$cb['count'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Section 2: Detailed Time Spent Breakdown by Specific Topic / Follow-Up Type -->
                <?php if (!empty($typeBreakdown)): ?>
                    <div class="dad-section-card">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="dad-section-title">
                                <i class="fa-solid fa-stopwatch text-primary"></i>
                                Time Spent Breakdown by Follow-Up Type
                            </div>
                            <span class="fw-bold text-success" style="font-size: 13px;">
                                Total: <?= htmlspecialchars($fmtDur($totalSecs)) ?>
                            </span>
                        </div>
                        <?php foreach ($typeBreakdown as $tb):
                            $tbSecs = (int)($tb['time_spent_seconds'] ?? 0);
                            $tbPct = $totalSecs > 0 ? round(($tbSecs / $totalSecs) * 100) : 0;
                            $barColor = ($catStyles[$tb['category']]['bar'] ?? '#0d6b3d');
                        ?>
                            <div class="dad-type-row">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="fw-semibold text-dark text-truncate" style="font-size: 13px;">
                                            <?= htmlspecialchars($tb['type']) ?>
                                        </span>
                                        <span class="badge bg-light text-secondary border" style="font-size: 10.5px;">
                                            <?= (int)$tb['count'] ?> <?= (int)$tb['count'] === 1 ? 'entry' : 'entries' ?>
                                        </span>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <span class="fw-bold text-dark" style="font-size: 13px;"><?= htmlspecialchars($fmtDur($tbSecs)) ?></span>
                                        <span class="text-muted ms-1" style="font-size: 11px;">(<?= $tbPct ?>%)</span>
                                    </div>
                                </div>
                                <div class="dad-progress">
                                    <div class="dad-progress-bar" style="width: <?= max($tbPct, $tbSecs > 0 ? 3 : 0) ?>%; background: <?= $barColor ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Section 3: Tabbed Activity Log (Mobile Cards + Desktop Tables) -->
                <div class="dad-section-card">
                    <div class="dad-tabs-scroll mb-3" role="tablist">
                        <button type="button" class="dad-tab-pill active" data-dad-tab="tab-followups">
                            <i class="fa-solid fa-list-check"></i>
                            Follow-Ups (<?= count($followUps) ?>)
                        </button>
                        <button type="button" class="dad-tab-pill" data-dad-tab="tab-visits">
                            <i class="fa-solid fa-location-dot"></i>
                            Site Visits (<?= count($visits) ?>)
                        </button>
                        <?php if (!empty($presentations)): ?>
                            <button type="button" class="dad-tab-pill" data-dad-tab="tab-presentations">
                                <i class="fa-solid fa-laptop"></i>
                                Online Pres (<?= count($presentations) ?>)
                            </button>
                        <?php endif; ?>
                        <button type="button" class="dad-tab-pill" data-dad-tab="tab-sold">
                            <i class="fa-solid fa-house-chimney"></i>
                            Units Sold (<?= count($soldUnits) ?>)
                        </button>
                    </div>

                    <!-- TAB 1: Follow-ups -->
                    <div class="dad-tab-pane" id="tab-followups">
                        <?php if (!empty($followUps)): ?>
                            <!-- Quick Category Filter Chips -->
                            <div class="dad-tabs-scroll mb-3">
                                <button type="button" class="dad-filter-chip active" data-fu-filter="all">All (<?= count($followUps) ?>)</button>
                                <?php foreach ($cardBreakdown as $cb): ?>
                                    <button type="button" class="dad-filter-chip" data-fu-filter="<?= htmlspecialchars($cb['key']) ?>">
                                        <?= htmlspecialchars($cb['title']) ?> (<?= (int)$cb['count'] ?>)
                                    </button>
                                <?php endforeach; ?>
                            </div>

                            <!-- Mobile Card List -->
                            <div class="dad-mobile-list">
                                <?php foreach ($followUps as $f):
                                    $fSecs = (int)($f['time_spent_seconds'] ?? 0);
                                    $fCat = $f['card_category'] ?? 'other';
                                    $cleanPhone = preg_replace('/[^0-9+]/', '', (string)($f['lead_phone'] ?? ''));
                                ?>
                                    <div class="dad-mobile-card dad-fu-item" data-cat="<?= htmlspecialchars($fCat) ?>">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark" style="font-size: 14px;"><?= htmlspecialchars($f['lead_name'] ?? '-') ?></div>
                                                <div class="text-muted" style="font-size: 11.5px;">
                                                    <i class="fa-regular fa-clock me-1"></i><?= htmlspecialchars($f['created_time'] ?? '-') ?>
                                                    <?php if (!empty($f['project_name']) && $f['project_name'] !== '-'): ?>
                                                        • <span class="text-primary fw-semibold"><?= htmlspecialchars($f['project_name']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php if ($fSecs > 0): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0" style="font-size: 11.5px;">
                                                    <i class="fa-solid fa-stopwatch me-1"></i><?= htmlspecialchars($fmtDurShort($fSecs)) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-1 my-2">
                                            <?php if ($cleanPhone !== ''): ?>
                                                <a href="tel:<?= htmlspecialchars($cleanPhone) ?>" class="dad-phone-btn">
                                                    <i class="fa-solid fa-phone"></i><?= htmlspecialchars($f['lead_phone']) ?>
                                                </a>
                                            <?php endif; ?>
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($f['follow_up_type'] ?? '-') ?></span>
                                            <span class="badge <?= !empty($f['is_contacted']) ? 'bg-success' : 'bg-danger' ?>">
                                                <?= !empty($f['is_contacted']) ? 'Contacted' : 'Not Contacted' ?>
                                            </span>
                                            <span class="badge bg-secondary-subtle text-dark"><?= htmlspecialchars($f['lead_status'] ?? 'Pending') ?></span>
                                            <?php if (!empty($f['call_outcome'])): ?>
                                                <span class="badge <?= $f['call_outcome'] === 'Connected' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>">
                                                    <?= htmlspecialchars($f['call_outcome']) ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($f['visit_type']) || !empty($f['visit_status'])): ?>
                                                <span class="badge bg-info-subtle text-info">
                                                    <?= htmlspecialchars(implode(' · ', array_filter([$f['visit_code'] ?? null, $f['visit_type'] ?? null, $f['visit_status'] ?? null]))) ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($f['presentation_status'])): ?>
                                                <span class="badge bg-primary-subtle text-primary">
                                                    <?= htmlspecialchars($f['presentation_status'] . (!empty($f['presentation_platform']) ? ' · ' . $f['presentation_platform'] : '')) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!empty($f['discussion_note']) && $f['discussion_note'] !== '-'): ?>
                                            <div class="dad-note-box mb-2"><?= htmlspecialchars($f['discussion_note']) ?></div>
                                        <?php endif; ?>

                                        <?php if ((!empty($f['next_action']) && $f['next_action'] !== '-') || (!empty($f['next_follow_up_date']) && $f['next_follow_up_date'] !== '-')): ?>
                                            <div class="text-muted" style="font-size: 11.5px;">
                                                <i class="fa-solid fa-forward-step me-1 text-success"></i>
                                                Next: <strong><?= htmlspecialchars($f['next_action'] ?? '-') ?></strong>
                                                <?php if (!empty($f['next_follow_up_date']) && $f['next_follow_up_date'] !== '-'): ?>
                                                    on <?= htmlspecialchars($f['next_follow_up_date']) ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Desktop Table -->
                            <div class="dad-desktop-table table-responsive rounded border">
                                <table class="table table-hover table-striped align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Time</th>
                                            <th>Lead &amp; Phone</th>
                                            <th>Project</th>
                                            <th>Type &amp; Details</th>
                                            <th class="text-center">Time Spent</th>
                                            <th class="text-center">Contacted?</th>
                                            <th>Status</th>
                                            <th>Discussion / Notes</th>
                                            <th>Next Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($followUps as $f):
                                            $fSecs = (int)($f['time_spent_seconds'] ?? 0);
                                            $fCat = $f['card_category'] ?? 'other';
                                        ?>
                                            <tr class="dad-fu-item" data-cat="<?= htmlspecialchars($fCat) ?>">
                                                <td class="text-muted fw-semibold text-nowrap"><?= htmlspecialchars($f['created_time'] ?? '-') ?></td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($f['lead_name'] ?? '-') ?></div>
                                                    <div class="text-muted fs-11"><?= htmlspecialchars($f['lead_phone'] ?? '-') ?></div>
                                                </td>
                                                <td><span class="badge bg-primary-transparent text-primary"><?= htmlspecialchars($f['project_name'] ?? '-') ?></span></td>
                                                <td>
                                                    <div class="fw-semibold"><?= htmlspecialchars($f['follow_up_type'] ?? '-') ?></div>
                                                    <?php if (!empty($f['call_outcome'])): ?>
                                                        <span class="badge <?= $f['call_outcome'] === 'Connected' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> mt-1">
                                                            <?= htmlspecialchars($f['call_outcome']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($f['visit_type']) || !empty($f['visit_status'])): ?>
                                                        <span class="badge bg-info-subtle text-info mt-1">
                                                            <?= htmlspecialchars(implode(' · ', array_filter([$f['visit_code'] ?? null, $f['visit_type'] ?? null, $f['visit_status'] ?? null]))) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($f['presentation_status'])): ?>
                                                        <span class="badge bg-primary-subtle text-primary mt-1">
                                                            <?= htmlspecialchars($f['presentation_status'] . (!empty($f['presentation_platform']) ? ' (' . $f['presentation_platform'] . ')' : '')) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center text-nowrap">
                                                    <?php if ($fSecs > 0): ?>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <?= htmlspecialchars($fmtDurShort($fSecs)) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge <?= !empty($f['is_contacted']) ? 'bg-success' : 'bg-danger' ?>">
                                                        <?= !empty($f['is_contacted']) ? 'Contacted' : 'Not Contacted' ?>
                                                    </span>
                                                </td>
                                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($f['lead_status'] ?? 'Pending') ?></span></td>
                                                <td class="text-wrap" style="max-width: 240px;"><?= htmlspecialchars($f['discussion_note'] ?? '-') ?></td>
                                                <td class="text-nowrap">
                                                    <?= htmlspecialchars($f['next_action'] ?? '-') ?>
                                                    <?php if (!empty($f['next_follow_up_date']) && $f['next_follow_up_date'] !== '-'): ?>
                                                        <br><small class="text-muted"><?= htmlspecialchars($f['next_follow_up_date']) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4 small">No follow-ups recorded on <?= htmlspecialchars($displayDate) ?>.</div>
                        <?php endif; ?>
                    </div>

                    <!-- TAB 2: Site Visits -->
                    <div class="dad-tab-pane d-none" id="tab-visits">
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-2">
                                <i class="fa-solid fa-person-walking me-1"></i> Self Visits: <strong><?= $selfVisits ?></strong> (Conducted: <?= $selfCond ?>)
                            </span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                                <i class="fa-solid fa-people-group me-1"></i> Collaboration Visits: <strong><?= $collabVisits ?></strong> (Conducted: <?= $collabCond ?>)
                            </span>
                        </div>

                        <?php if (!empty($visits)): ?>
                            <div class="dad-mobile-list">
                                <?php foreach ($visits as $v):
                                    $vSecs = (int)($v['time_spent_seconds'] ?? 0);
                                ?>
                                    <div class="dad-mobile-card">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($v['lead_name'] ?? '-') ?></div>
                                                <div class="text-primary fw-semibold" style="font-size: 12px;"><?= htmlspecialchars($v['project_name'] ?? '-') ?></div>
                                            </div>
                                            <span class="badge <?= htmlspecialchars($v['visit_badge'] ?? 'bg-info') ?>"><?= htmlspecialchars($v['visit_status'] ?? 'Visit') ?></span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 my-2">
                                            <?php if (!empty($v['visit_code'])): ?>
                                                <span class="badge bg-dark-subtle text-dark"><?= htmlspecialchars($v['visit_code']) ?></span>
                                            <?php endif; ?>
                                            <span class="badge <?= strcasecmp($v['visit_type'] ?? '', 'Collaboration Visit') === 0 ? 'bg-primary-subtle text-primary' : 'bg-info-subtle text-info' ?>">
                                                <?= htmlspecialchars($v['visit_type'] ?? 'Self Visit') ?>
                                            </span>
                                            <?php if ($vSecs > 0): ?>
                                                <span class="badge bg-success-subtle text-success"><i class="fa-solid fa-stopwatch me-1"></i><?= htmlspecialchars($fmtDurShort($vSecs)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($v['visit_owner_name']) || !empty($v['visit_conducted_by_name'])): ?>
                                            <div class="text-muted mb-2" style="font-size: 11.5px;">
                                                <?php if (!empty($v['visit_owner_name'])): ?>Owner: <strong><?= htmlspecialchars($v['visit_owner_name']) ?></strong><?php endif; ?>
                                                <?php if (!empty($v['visit_conducted_by_name'])): ?> • Conducted by: <strong><?= htmlspecialchars($v['visit_conducted_by_name']) ?></strong><?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($v['notes']) && $v['notes'] !== '-'): ?>
                                            <div class="dad-note-box"><?= htmlspecialchars($v['notes']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="dad-desktop-table table-responsive rounded border">
                                <table class="table table-hover table-striped align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Lead &amp; Phone</th>
                                            <th>Project</th>
                                            <th>Visit Type &amp; Code</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-center">Time Spent</th>
                                            <th>Owner / Conducted By</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($visits as $v):
                                            $vSecs = (int)($v['time_spent_seconds'] ?? 0);
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($v['lead_name'] ?? '-') ?></div>
                                                    <div class="text-muted fs-11"><?= htmlspecialchars($v['lead_phone'] ?? '-') ?></div>
                                                </td>
                                                <td class="fw-semibold text-primary"><?= htmlspecialchars($v['project_name'] ?? '-') ?></td>
                                                <td>
                                                    <span class="badge <?= strcasecmp($v['visit_type'] ?? '', 'Collaboration Visit') === 0 ? 'bg-primary-subtle text-primary' : 'bg-info-subtle text-info' ?>">
                                                        <?= htmlspecialchars($v['visit_type'] ?? 'Self Visit') ?>
                                                    </span>
                                                    <?php if (!empty($v['visit_code'])): ?>
                                                        <div class="fs-11 text-muted mt-1"><?= htmlspecialchars($v['visit_code']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge <?= htmlspecialchars($v['visit_badge'] ?? 'bg-info') ?>"><?= htmlspecialchars($v['visit_status'] ?? '-') ?></span>
                                                </td>
                                                <td class="text-center text-nowrap">
                                                    <?= $vSecs > 0 ? '<span class="badge bg-success-subtle text-success">' . htmlspecialchars($fmtDurShort($vSecs)) . '</span>' : '<span class="text-muted">—</span>' ?>
                                                </td>
                                                <td class="fs-11">
                                                    <?= htmlspecialchars($v['visit_owner_name'] ?? '-') ?>
                                                    <?php if (!empty($v['visit_conducted_by_name']) && $v['visit_conducted_by_name'] !== ($v['visit_owner_name'] ?? '')): ?>
                                                        <br><span class="text-muted">By: <?= htmlspecialchars($v['visit_conducted_by_name']) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-wrap" style="max-width: 240px;"><?= htmlspecialchars($v['notes'] ?? '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4 small">No site visits recorded on <?= htmlspecialchars($displayDate) ?>.</div>
                        <?php endif; ?>
                    </div>

                    <!-- TAB 3: Online Presentations -->
                    <?php if (!empty($presentations)): ?>
                        <div class="dad-tab-pane d-none" id="tab-presentations">
                            <div class="dad-mobile-list">
                                <?php foreach ($presentations as $pr):
                                    $prSecs = (int)($pr['time_spent_seconds'] ?? 0);
                                ?>
                                    <div class="dad-mobile-card">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($pr['lead_name'] ?? '-') ?></div>
                                                <div class="text-muted" style="font-size: 11.5px;"><?= htmlspecialchars($pr['created_time'] ?? '-') ?> • <?= htmlspecialchars($pr['project_name'] ?? '-') ?></div>
                                            </div>
                                            <span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($pr['presentation_status'] ?? 'Pending') ?></span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 my-2">
                                            <?php if (!empty($pr['presentation_platform']) && $pr['presentation_platform'] !== '-'): ?>
                                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($pr['presentation_platform']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($pr['presentation_feedback']) && $pr['presentation_feedback'] !== '-'): ?>
                                                <span class="badge bg-info-subtle text-info">Feedback: <?= htmlspecialchars($pr['presentation_feedback']) ?></span>
                                            <?php endif; ?>
                                            <?php if ($prSecs > 0): ?>
                                                <span class="badge bg-success-subtle text-success"><i class="fa-solid fa-stopwatch me-1"></i><?= htmlspecialchars($fmtDurShort($prSecs)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($pr['notes']) && $pr['notes'] !== '-'): ?>
                                            <div class="dad-note-box"><?= htmlspecialchars($pr['notes']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="dad-desktop-table table-responsive rounded border">
                                <table class="table table-hover table-striped align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Time</th>
                                            <th>Lead &amp; Phone</th>
                                            <th>Project</th>
                                            <th>Status</th>
                                            <th>Platform</th>
                                            <th>Feedback</th>
                                            <th class="text-center">Time Spent</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($presentations as $pr):
                                            $prSecs = (int)($pr['time_spent_seconds'] ?? 0);
                                        ?>
                                            <tr>
                                                <td class="text-muted text-nowrap"><?= htmlspecialchars($pr['created_time'] ?? '-') ?></td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($pr['lead_name'] ?? '-') ?></div>
                                                    <div class="text-muted fs-11"><?= htmlspecialchars($pr['lead_phone'] ?? '-') ?></div>
                                                </td>
                                                <td><?= htmlspecialchars($pr['project_name'] ?? '-') ?></td>
                                                <td><span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($pr['presentation_status'] ?? 'Pending') ?></span></td>
                                                <td><?= htmlspecialchars($pr['presentation_platform'] ?? '-') ?></td>
                                                <td><?= htmlspecialchars($pr['presentation_feedback'] ?? '-') ?></td>
                                                <td class="text-center text-nowrap">
                                                    <?= $prSecs > 0 ? '<span class="badge bg-success-subtle text-success">' . htmlspecialchars($fmtDurShort($prSecs)) . '</span>' : '<span class="text-muted">—</span>' ?>
                                                </td>
                                                <td class="text-wrap" style="max-width: 240px;"><?= htmlspecialchars($pr['notes'] ?? '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- TAB 4: Units Sold -->
                    <div class="dad-tab-pane d-none" id="tab-sold">
                        <?php if (!empty($soldUnits)): ?>
                            <div class="dad-mobile-list">
                                <?php foreach ($soldUnits as $s): ?>
                                    <div class="dad-mobile-card">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div>
                                                <div class="fw-bold text-primary"><?= htmlspecialchars($s['project_name'] ?? '-') ?></div>
                                                <div class="text-dark fw-semibold" style="font-size: 13px;"><?= htmlspecialchars($s['client_name'] ?? '-') ?></div>
                                            </div>
                                            <span class="badge bg-success-subtle text-success"><?= htmlspecialchars($s['booking_status'] ?? 'Booked') ?></span>
                                        </div>
                                        <div class="text-muted mb-2" style="font-size: 12px;">
                                            Unit: <strong><?= htmlspecialchars($s['unit_label'] ?? '-') ?></strong> • <?= htmlspecialchars($s['sqft'] ?? '-') ?> sqft • <?= htmlspecialchars($s['booking_date'] ?? '-') ?>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="font-size: 12.5px;">
                                            <span class="text-muted">Effective Vol:</span>
                                            <span class="fw-bold text-success">Tk <?= number_format((float)($s['effective_volume'] ?? ($s['collected_amount'] ?? 0))) ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="dad-desktop-table table-responsive rounded border">
                                <table class="table table-hover table-striped align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Project</th>
                                            <th>Unit</th>
                                            <th class="text-center">Sqft</th>
                                            <th>Client</th>
                                            <th class="text-end">Agreement Value</th>
                                            <th class="text-end">Effective Volume</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($soldUnits as $s): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($s['booking_date'] ?? '-') ?></td>
                                                <td class="fw-bold text-primary"><?= htmlspecialchars($s['project_name'] ?? '-') ?></td>
                                                <td><?= htmlspecialchars($s['unit_label'] ?? '-') ?></td>
                                                <td class="text-center"><?= htmlspecialchars($s['sqft'] ?? '-') ?></td>
                                                <td>
                                                    <div class="fw-semibold"><?= htmlspecialchars($s['client_name'] ?? '-') ?></div>
                                                    <div class="text-muted fs-11"><?= htmlspecialchars($s['client_phone'] ?? '-') ?></div>
                                                </td>
                                                <td class="text-end">Tk <?= number_format((float)($s['agreement_value'] ?? 0)) ?></td>
                                                <td class="text-end fw-bold text-success">Tk <?= number_format((float)($s['effective_volume'] ?? ($s['collected_amount'] ?? 0))) ?></td>
                                                <td class="text-center"><span class="badge bg-success-subtle text-success"><?= htmlspecialchars($s['booking_status'] ?? 'Booked') ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4 small">No units sold on <?= htmlspecialchars($displayDate) ?>.</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Tab switching
    document.querySelectorAll('.dad-tab-pill').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-dad-tab');
            document.querySelectorAll('.dad-tab-pill').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            document.querySelectorAll('.dad-tab-pane').forEach(p => p.classList.add('d-none'));
            const pane = document.getElementById(targetId);
            if (pane) pane.classList.remove('d-none');
        });
    });

    // Follow-up category filter chips
    document.querySelectorAll('.dad-filter-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            const filter = this.getAttribute('data-fu-filter');
            document.querySelectorAll('.dad-filter-chip').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            document.querySelectorAll('.dad-fu-item').forEach(function (el) {
                const cat = el.getAttribute('data-cat');
                if (filter === 'all' || cat === filter) {
                    el.style.display = '';
                } else {
                    el.style.display = 'none';
                }
            });
        });
    });
});
</script>
