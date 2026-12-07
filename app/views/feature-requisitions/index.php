<?php
$baseUrl     = $GLOBALS['base_url'] ?? '';
$kpis        = $dash['kpis'] ?? [];
$tabCounts   = $dash['tab_counts'] ?? [];
$items       = $dash['items'] ?? [];
$page        = (int)($dash['page'] ?? 1);
$totalPages  = (int)($dash['total_pages'] ?? 1);
$totalRows   = (int)($dash['total_filtered'] ?? 0);

$statusBadgeStyle = static function (string $status): string {
    return match ($status) {
        'draft'              => 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;',
        'pending_boss',
        'pending_hod'        => 'background:#fef3c7;color:#92400e;border:1px solid #fde68a;',
        'pending_management' => 'background:#e0f2fe;color:#075985;border:1px solid #bae6fd;',
        'changes_requested'  => 'background:#fee2e2;color:#991b1b;border:1px solid #fecaca;',
        'pending_it_review',
        'it_assigned'        => 'background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe;',
        'in_development'     => 'background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe;',
        'in_uat'             => 'background:#f3e8ff;color:#6b21a8;border:1px solid #e9d5ff;',
        'deployed'           => 'background:#dcfce7;color:#166534;border:1px solid #bbf7d0;',
        'closed'             => 'background:#1e293b;color:#f8fafc;border:1px solid #0f172a;',
        'on_hold'            => 'background:#f3f4f6;color:#374151;border:1px solid #d1d5db;',
        'rejected'           => 'background:#fef2f2;color:#b91c1c;border:1px solid #fca5a5;',
        'cancelled'          => 'background:#f8fafc;color:#64748b;border:1px solid #e2e8f0;',
        default              => 'background:#f1f5f9;color:#334155;',
    };
};

$prioBadgeStyle = static function (string $prio): string {
    return match ($prio) {
        'critical' => 'background:#fee2e2;color:#b91c1c;border:1px solid #fca5a5;',
        'high'     => 'background:#ffedd5;color:#c2410c;border:1px solid #fdba74;',
        'medium'   => 'background:#fef9c3;color:#854d0e;border:1px solid #fde047;',
        'low'      => 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;',
        default    => 'background:#f1f5f9;color:#475569;',
    };
};

$buildQuery = static function (array $overrides = []) use ($activeTab, $filters): string {
    $q = array_merge(['tab' => $activeTab], array_filter($filters, fn($v) => $v !== '' && $v !== 0), $overrides);
    return '?' . http_build_query($q);
};
?>

<style>
    .fr-wrap { padding: 16px 8px 32px; }
    .fr-hero {
        background: linear-gradient(135deg, #006837 0%, #065f46 100%);
        color: #fff;
        border-radius: 14px;
        padding: 20px 24px;
        margin-bottom: 18px;
        box-shadow: 0 4px 16px rgba(0, 104, 55, 0.14);
    }
    .fr-kpi-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        height: 100%;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .fr-kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(15,23,42,0.06); }
    .fr-kpi-val { font-size: 24px; font-weight: 700; line-height: 1.15; color: #0f172a; }
    .fr-kpi-lbl { font-size: 11.5px; color: #64748b; text-transform: uppercase; letter-spacing: .4px; font-weight: 600; }
    .fr-tab-pill {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 8px 14px; border-radius: 999px; font-size: 13px; font-weight: 600;
        color: #475569; background: #fff; border: 1px solid #e2e8f0; text-decoration: none;
        transition: all .15s ease;
    }
    .fr-tab-pill:hover { border-color: #006837; color: #006837; }
    .fr-tab-pill.active { background: #006837; color: #fff; border-color: #006837; }
    .fr-tab-pill .badge { font-size: 11px; border-radius: 999px; padding: 3px 7px; }
    .fr-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
    .fr-pill { display: inline-block; font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 999px; white-space: nowrap; }
    .fr-table th { font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 11px 12px; white-space: nowrap; }
    .fr-table td { padding: 12px; vertical-align: middle; font-size: 13px; border-bottom: 1px solid #f1f5f9; }
    .fr-table tr:hover td { background: #f8fafc; }
    .fr-filter-grid { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; }
    .fr-filter-search { flex: 2 1 220px; min-width: 200px; }
    .fr-filter-field { flex: 1 1 135px; min-width: 130px; }
    .fr-filter-actions { flex: 0 0 auto; }
    .fr-filter-grid .form-label { font-size: 11.5px; font-weight: 600; color: #64748b; margin-bottom: 4px; }
    .fr-filter-grid .form-control,
    .fr-filter-grid .form-select { height: 36px; border-radius: 8px !important; border-color: #cbd5e1; font-size: 13px; }
    .fr-filter-grid .form-control:focus,
    .fr-filter-grid .form-select:focus { border-color: #006837; box-shadow: 0 0 0 3px rgba(0, 104, 55, 0.12); }
    .fr-search-wrap { position: relative; }
    .fr-search-wrap > i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 12.5px; pointer-events: none; }
    .fr-search-wrap > input.form-control { padding-left: 34px !important; }
    .fr-reset-btn { height: 36px; border-radius: 8px !important; display: inline-flex; align-items: center; gap: 6px; padding: 0 13px; font-size: 13px; font-weight: 500; white-space: nowrap; }
    .fr-open-btn { height: 30px; padding: 0 11px !important; border-radius: 7px !important; font-size: 12px !important; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
    .fr-comp-pill { display: inline-block; font-size: 10.5px; font-weight: 600; padding: 2px 8px; border-radius: 999px; background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; margin-top: 4px; }
    .fr-hero-btn {
        height: 34px; padding: 0 12px; border-radius: 8px; font-size: 12.5px; font-weight: 600;
        display: inline-flex; align-items: center; gap: 6px; text-decoration: none !important;
        color: #fff !important; background: rgba(255, 255, 255, 0.13); border: 1px solid rgba(255, 255, 255, 0.38);
        transition: all .15s ease; white-space: nowrap;
    }
    .fr-hero-btn:hover { background: rgba(255, 255, 255, 0.24); border-color: #fff; color: #fff !important; }
    .fr-hero-btn-primary {
        height: 34px; padding: 0 14px; border-radius: 8px; font-size: 12.5px; font-weight: 700;
        display: inline-flex; align-items: center; gap: 6px; text-decoration: none !important;
        color: #006837 !important; background: #fff; border: 1px solid #fff;
        transition: all .15s ease; white-space: nowrap;
    }
    .fr-hero-btn-primary:hover { background: #f0fdf4; color: #065f46 !important; }
    .fr-loading { opacity: 0.55; pointer-events: none; transition: opacity .15s ease; }
    #frDashboardRoot .bg-danger { background-color: #dc2626 !important; }
    @media print {
        .app-sidebar, .app-header, .fr-no-print { display: none !important; }
        .fr-hero { background: #fff !important; color: #000 !important; border: 1px solid #ccc; box-shadow: none; }
        .fr-wrap { padding: 0; }
    }
</style>

<div id="frDashboardRoot" class="fr-wrap" data-fr-badge="<?= (int)($liveBadgeCount ?? ($tabCounts['needs_action'] ?? 0)) ?>">
    <!-- Hero Bar -->
    <div class="fr-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-white text-success fw-bold" style="font-size:11px;">TPHL-ERP</span>
            </div>
            <h4 class="mb-0 fw-bold text-white"><i class="fa-solid fa-lightbulb me-2"></i>Feature Requisitions</h4>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 fr-no-print">
            <?php if (!empty($ctx['can_it_triage']) || !empty($ctx['is_management'])): ?>
                <button type="button" class="fr-hero-btn" data-bs-toggle="modal" data-bs-target="#frSettingsModal" title="Configure IT & Development Department IDs">
                    <i class="fa-solid fa-gear"></i> IT Dept Settings
                </button>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions/export-csv' . $buildQuery()) ?>" class="fr-hero-btn">
                <i class="fa-solid fa-file-csv"></i> Export CSV
            </a>
            <button type="button" class="fr-hero-btn" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Print
            </button>
            <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions/create') ?>" class="fr-hero-btn-primary">
                <i class="fa-solid fa-plus"></i> New Feature Requisition
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-2 mb-3">
        <div class="col">
            <div class="fr-kpi-card">
                <div class="fr-kpi-lbl">Total Active</div>
                <div class="fr-kpi-val mt-1"><?= (int)($kpis['total'] ?? 0) ?></div>
                <div class="text-muted" style="font-size:11px;">Within your scope</div>
            </div>
        </div>
        <div class="col">
            <div class="fr-kpi-card" style="border-left: 3px solid #f59e0b;">
                <div class="fr-kpi-lbl">Pending Approval</div>
                <div class="fr-kpi-val mt-1 text-warning"><?= (int)($kpis['pending_approval'] ?? 0) ?></div>
                <div class="text-muted" style="font-size:11px;">Boss / HOD / Mgmt</div>
            </div>
        </div>
        <div class="col">
            <div class="fr-kpi-card" style="border-left: 3px solid #2563eb;">
                <div class="fr-kpi-lbl">IT Queue</div>
                <div class="fr-kpi-val mt-1 text-primary"><?= (int)($kpis['it_queue'] ?? 0) ?></div>
                <div class="text-muted" style="font-size:11px;">Review &amp; Assigned</div>
            </div>
        </div>
        <div class="col">
            <div class="fr-kpi-card" style="border-left: 3px solid #6366f1;">
                <div class="fr-kpi-lbl">In Dev / UAT</div>
                <div class="fr-kpi-val mt-1" style="color:#4f46e5;"><?= (int)($kpis['in_development'] ?? 0) + (int)($kpis['in_uat'] ?? 0) ?></div>
                <div class="text-muted" style="font-size:11px;"><?= (int)($kpis['in_development'] ?? 0) ?> Dev · <?= (int)($kpis['in_uat'] ?? 0) ?> UAT</div>
            </div>
        </div>
        <div class="col">
            <div class="fr-kpi-card" style="border-left: 3px solid #16a34a;">
                <div class="fr-kpi-lbl">Deployed / Closed</div>
                <div class="fr-kpi-val mt-1 text-success"><?= (int)($kpis['deployed'] ?? 0) ?></div>
                <div class="text-muted" style="font-size:11px;">HOD UAT Signed Off</div>
            </div>
        </div>
    </div>

    <!-- Role-Aware Tabs -->
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3 fr-no-print">
        <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions' . $buildQuery(['tab' => 'all', 'page' => 1])) ?>"
           class="fr-tab-pill <?= $activeTab === 'all' ? 'active' : '' ?>">
            <i class="fa-solid fa-layer-group"></i> All Visible
            <span class="badge <?= $activeTab === 'all' ? 'bg-white text-success' : 'bg-light text-dark' ?>">
                <?= (int)($tabCounts['all'] ?? 0) ?>
            </span>
        </a>
        <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions' . $buildQuery(['tab' => 'needs_action', 'page' => 1])) ?>"
           class="fr-tab-pill <?= $activeTab === 'needs_action' ? 'active' : '' ?>">
            <i class="fa-solid fa-bolt"></i> Needs My Action
            <span class="badge <?= $activeTab === 'needs_action' ? 'bg-white text-success' : ((int)($tabCounts['needs_action'] ?? 0) > 0 ? 'bg-danger text-white' : 'bg-light text-muted') ?>">
                <?= (int)($tabCounts['needs_action'] ?? 0) ?>
            </span>
        </a>
        <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions' . $buildQuery(['tab' => 'my_requests', 'page' => 1])) ?>"
           class="fr-tab-pill <?= $activeTab === 'my_requests' ? 'active' : '' ?>">
            <i class="fa-regular fa-paper-plane"></i> My Requests
            <span class="badge <?= $activeTab === 'my_requests' ? 'bg-white text-success' : 'bg-light text-dark' ?>">
                <?= (int)($tabCounts['my_requests'] ?? 0) ?>
            </span>
        </a>
        <?php if (!empty($ctx['department_id'])): ?>
            <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions' . $buildQuery(['tab' => 'my_department', 'page' => 1])) ?>"
               class="fr-tab-pill <?= $activeTab === 'my_department' ? 'active' : '' ?>">
                <i class="fa-solid fa-building-user"></i> My Department
                <span class="badge <?= $activeTab === 'my_department' ? 'bg-white text-success' : 'bg-light text-dark' ?>">
                    <?= (int)($tabCounts['my_department'] ?? 0) ?>
                </span>
            </a>
        <?php endif; ?>
        <?php if (!empty($ctx['can_it_triage']) || !empty($ctx['is_it_member']) || !empty($ctx['is_management'])): ?>
            <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions' . $buildQuery(['tab' => 'it_queue', 'page' => 1])) ?>"
               class="fr-tab-pill <?= $activeTab === 'it_queue' ? 'active' : '' ?>">
                <i class="fa-solid fa-laptop-code"></i> IT Queue
                <span class="badge <?= $activeTab === 'it_queue' ? 'bg-white text-success' : 'bg-primary text-white' ?>">
                    <?= (int)($tabCounts['it_queue'] ?? 0) ?>
                </span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Filter Bar -->
    <div class="fr-card p-3 mb-3 fr-no-print">
        <form id="frFilterForm" method="GET" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions') ?>" class="fr-filter-grid">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
            <div class="fr-filter-search">
                <label class="form-label">Search</label>
                <div class="fr-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="frSearchInput" name="q" value="<?= htmlspecialchars($filters['q'] ?? '') ?>" class="form-control form-control-sm" placeholder="Code (FR-...), title, module, requester...">
                </div>
            </div>
            <div class="fr-filter-field">
                <label class="form-label">Status</label>
                <select name="status" class="form-select form-select-sm fr-filter-select">
                    <option value="">All Statuses</option>
                    <?php foreach (FeatureRequisition::STATUS_META as $sk => $sm): ?>
                        <option value="<?= htmlspecialchars($sk) ?>" <?= ($filters['status'] ?? '') === $sk ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sm['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fr-filter-field">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-select form-select-sm fr-filter-select">
                    <option value="">All Priorities</option>
                    <?php foreach (FeatureRequisition::PRIORITIES as $pk => $pl): ?>
                        <option value="<?= htmlspecialchars($pk) ?>" <?= ($filters['priority'] ?? '') === $pk ? 'selected' : '' ?>>
                            <?= htmlspecialchars($pl) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fr-filter-field">
                <label class="form-label">ERP Module</label>
                <select name="target_module" class="form-select form-select-sm fr-filter-select">
                    <option value="">All Modules</option>
                    <?php foreach (FeatureRequisition::TARGET_MODULES as $tm): ?>
                        <option value="<?= htmlspecialchars($tm) ?>" <?= ($filters['target_module'] ?? '') === $tm ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tm) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!empty($ctx['is_management']) || !empty($ctx['can_it_triage'])): ?>
                <div class="fr-filter-field">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select form-select-sm fr-filter-select">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= (int)$d['id'] ?>" <?= (int)($filters['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="fr-filter-actions">
                <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions?tab=' . urlencode($activeTab)) ?>" class="btn btn-sm btn-outline-secondary fr-reset-btn" title="Clear all filters">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Listing Table -->
    <div class="fr-card">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom bg-light">
            <span class="small fw-semibold text-muted">
                Showing <?= count($items) ?> of <?= $totalRows ?> requisition<?= $totalRows === 1 ? '' : 's' ?>
            </span>
            <span class="small text-muted">Sorted by Priority &amp; Latest Update</span>
        </div>

        <?php if (empty($items)): ?>
            <div class="text-center py-5 px-3">
                <i class="fa-regular fa-folder-open text-muted mb-2" style="font-size: 38px;"></i>
                <h6 class="fw-semibold text-dark mb-1">No feature requisitions found</h6>
                <p class="text-muted small mb-3">No items match this tab or filter criteria.</p>
                <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions/create') ?>" class="btn btn-sm btn-success">
                    <i class="fa-solid fa-plus me-1"></i> Submit a Feature Proposal
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table fr-table mb-0">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Feature &amp; Module</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Requester / Dept</th>
                            <th>IT Execution &amp; My Work</th>
                            <th>Dates</th>
                            <th class="text-end fr-no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $row): ?>
                            <?php
                            $stKey = (string)$row['status'];
                            $stMeta = FeatureRequisition::STATUS_META[$stKey] ?? ['label' => $stKey];
                            $prioKey = (string)$row['priority'];
                            $linkedTaskId = (int)($row['linked_task_id'] ?? 0);
                            $taskProg = (int)($row['task_v2_progress'] ?? 0);
                            ?>
                            <tr>
                                <td class="fw-bold text-nowrap">
                                    <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . (int)$row['id']) ?>" class="text-success text-decoration-none">
                                        <?= htmlspecialchars($row['req_code']) ?>
                                    </a>
                                    <?php if (!empty($row['it_complexity'])): ?>
                                        <div><span class="fr-comp-pill">Complexity: <?= htmlspecialchars(FeatureRequisition::COMPLEXITY_SHORT[$row['it_complexity']] ?? $row['it_complexity']) ?></span></div>
                                    <?php endif; ?>
                                </td>
                                <td style="min-width: 240px;">
                                    <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . (int)$row['id']) ?>" class="fw-semibold text-dark text-decoration-none d-block">
                                        <?= htmlspecialchars($row['title']) ?>
                                    </a>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1 text-muted" style="font-size:11.5px;">
                                        <span><i class="fa-solid fa-cube me-1"></i><?= htmlspecialchars($row['target_module']) ?></span>
                                        <span>· <?= htmlspecialchars(FeatureRequisition::REQUEST_TYPES[$row['request_type']] ?? $row['request_type']) ?></span>
                                        <?php if ((int)($row['attachment_count'] ?? 0) > 0): ?>
                                            <span><i class="fa-solid fa-paperclip me-1"></i><?= (int)$row['attachment_count'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="fr-pill" style="<?= $prioBadgeStyle($prioKey) ?>">
                                        <?= htmlspecialchars(ucfirst($prioKey)) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fr-pill" style="<?= $statusBadgeStyle($stKey) ?>">
                                        <?= htmlspecialchars($stMeta['label']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($row['requester_name'] ?? 'Unknown') ?></div>
                                    <div class="text-muted" style="font-size:11.5px;"><?= htmlspecialchars($row['department_name'] ?? '—') ?></div>
                                </td>
                                <td style="min-width: 155px;">
                                    <?php if ($linkedTaskId > 0): ?>
                                        <div style="max-width: 155px;">
                                            <div class="d-flex align-items-center justify-content-between small mb-1">
                                                <a href="<?= htmlspecialchars($baseUrl . '/my-work-dashboard?task_id=' . $linkedTaskId) ?>" class="fw-semibold text-primary text-decoration-none" title="Open My Work Task">
                                                    <i class="fa-solid fa-link me-1"></i>T-<?= $linkedTaskId ?>
                                                </a>
                                                <span class="text-muted" style="font-size:11px;"><?= $taskProg ?>%</span>
                                            </div>
                                            <div class="progress" style="height: 5px;">
                                                <div class="progress-bar bg-success" style="width: <?= max(0, min(100, $taskProg)) ?>%"></div>
                                            </div>
                                        </div>
                                    <?php elseif (!empty($row['it_assignees_names'])): ?>
                                        <div class="text-dark small text-truncate" style="max-width: 175px;" title="<?= htmlspecialchars($row['it_assignees_names']) ?>">
                                            <i class="fa-solid fa-users text-muted me-1"></i><?= htmlspecialchars($row['it_assignees_names']) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap" style="font-size:11.5px;">
                                    <div class="text-muted">Created: <?= date('d M Y', strtotime($row['created_at'])) ?></div>
                                    <?php if (!empty($row['it_target_date'])): ?>
                                        <div class="text-primary fw-semibold">IT Target: <?= date('d M Y', strtotime($row['it_target_date'])) ?></div>
                                    <?php elseif (!empty($row['desired_date'])): ?>
                                        <div class="text-muted">Desired: <?= date('d M Y', strtotime($row['desired_date'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fr-no-print">
                                    <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . (int)$row['id']) ?>" class="btn btn-sm btn-outline-success fr-open-btn">
                                        Open <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top fr-no-print">
                    <span class="small text-muted">Page <?= $page ?> of <?= $totalPages ?></span>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link fr-page-link" href="<?= htmlspecialchars($baseUrl . '/feature-requisitions' . $buildQuery(['page' => max(1, $page - 1)])) ?>">&laquo; Prev</a>
                        </li>
                        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link fr-page-link" href="<?= htmlspecialchars($baseUrl . '/feature-requisitions' . $buildQuery(['page' => $p])) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link fr-page-link" href="<?= htmlspecialchars($baseUrl . '/feature-requisitions' . $buildQuery(['page' => min($totalPages, $page + 1)])) ?>">Next &raquo;</a>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($isPartial)): ?>
<?php if (!empty($ctx['can_it_triage']) || !empty($ctx['is_management'])): ?>
<!-- Configurable IT Department Settings Modal -->
<div class="modal fade" id="frSettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="frSettingsForm" method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/settings') ?>" class="modal-content">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-gear text-success me-2"></i>IT &amp; Development Department Resolution</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Select one or more departments treated as <strong>IT &amp; Development</strong>. Department Heads (`is_dept_head = 1`) of these departments receive IT Review &amp; Assignment alerts and scoping rights.
                </p>
                <label class="form-label small fw-semibold">IT &amp; Development Department(s)</label>
                <select name="it_department_ids[]" class="form-select" multiple size="7" required>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= in_array((int)$d['id'], $itDeptIds ?? [22], true) ? 'selected' : '' ?>>
                            #<?= (int)$d['id'] ?> — <?= htmlspecialchars($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Hold Ctrl / Cmd to select multiple departments (supports future IT sub-departments).</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-success">Save Configuration</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$page_script = <<<'JS'
$(function() {
    const root = document.getElementById('frDashboardRoot');
    if (!root) return;

    let abortCtrl = null;
    let searchTimer = null;

    function syncSidebarBadge(count) {
        const badge = document.getElementById('frSidebarBadge');
        if (!badge) return;
        const c = parseInt(count || 0, 10);
        badge.textContent = c;
        badge.style.display = c > 0 ? '' : 'none';
    }

    function showToast(icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: 4000, timerProgressBar: true, backdrop: false });
        }
    }

    async function loadDashboard(targetUrl, pushHistory = true, preserveSearchFocus = false) {
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        const urlObj = new URL(targetUrl, window.location.origin);
        const cleanUrl = urlObj.pathname + urlObj.search;
        urlObj.searchParams.set('partial', '1');

        const activeEl = document.activeElement;
        const caretPos = (preserveSearchFocus && activeEl && activeEl.id === 'frSearchInput') ? activeEl.selectionStart : null;

        root.classList.add('fr-loading');
        try {
            const resp = await fetch(urlObj.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal
            });
            if (!resp.ok) throw new Error('Failed to load dashboard');
            const html = await resp.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newRoot = doc.getElementById('frDashboardRoot');
            if (!newRoot) {
                window.location.href = cleanUrl;
                return;
            }
            root.innerHTML = newRoot.innerHTML;
            const badgeCnt = newRoot.getAttribute('data-fr-badge');
            if (badgeCnt !== null) syncSidebarBadge(badgeCnt);
            if (pushHistory) {
                window.history.pushState({ frUrl: cleanUrl }, '', cleanUrl);
            }
            if (preserveSearchFocus) {
                const inp = document.getElementById('frSearchInput');
                if (inp) {
                    inp.focus();
                    if (caretPos !== null) inp.setSelectionRange(caretPos, caretPos);
                }
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                window.location.href = cleanUrl;
            }
        } finally {
            root.classList.remove('fr-loading');
        }
    }

    function buildFilterUrl() {
        const form = document.getElementById('frFilterForm');
        if (!form) return window.location.href;
        const params = new URLSearchParams();
        new FormData(form).forEach(function(val, key) {
            const v = String(val || '').trim();
            if (v !== '') params.set(key, v);
        });
        const qs = params.toString();
        return form.getAttribute('action') + (qs ? '?' + qs : '');
    }

    // Tabs, Reset & Pagination (delegated inside #frDashboardRoot so .app__slide-wrapper stopPropagation never blocks)
    $(root).on('click', '.fr-tab-pill, .fr-reset-btn, .fr-page-link', function(e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey) return;
        const li = $(this).closest('.page-item');
        if (li.length && li.hasClass('disabled')) {
            e.preventDefault();
            return;
        }
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadDashboard(href, true, false);
    });

    // Filter form submit
    $(root).on('submit', '#frFilterForm', function(e) {
        e.preventDefault();
        loadDashboard(buildFilterUrl(), true, false);
    });

    // Instant filter on dropdown change
    $(root).on('change', '.fr-filter-select', function() {
        loadDashboard(buildFilterUrl(), true, false);
    });

    // Debounced live search
    $(root).on('input', '#frSearchInput', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
            loadDashboard(buildFilterUrl(), true, true);
        }, 420);
    });

    // Browser Back/Forward support
    window.addEventListener('popstate', function() {
        if (window.location.pathname.indexOf('/feature-requisitions') !== -1) {
            loadDashboard(window.location.href, false, false);
        }
    });

    // IT Dept Settings modal AJAX submit
    $('#frSettingsForm').on('submit', async function(e) {
        e.preventDefault();
        const form = this;
        const btn = $(form).find('button[type="submit"]');
        btn.prop('disabled', true);
        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const data = await resp.json();
            if (data.status === 'success') {
                const modalEl = document.getElementById('frSettingsModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const inst = bootstrap.Modal.getInstance(modalEl);
                    if (inst) inst.hide();
                }
                showToast('success', data.message || 'Settings saved.');
                loadDashboard(window.location.href, false, false);
            } else {
                showToast('error', data.message || 'Failed to save settings.');
            }
        } catch (err) {
            showToast('error', 'Request failed. Please try again.');
        } finally {
            btn.prop('disabled', false);
        }
    });
});
JS;
?>
<?php endif; ?>
