<?php
$baseUrl = $GLOBALS['base_url'] ?? '';
$reqId   = (int)$req['id'];
$status  = (string)$req['status'];
$stMeta  = FeatureRequisition::STATUS_META[$status] ?? ['label' => $status, 'step' => 1];
$curStep = (int)($stMeta['step'] ?? 1);

$stageLabels = [
    'reporting_boss' => 'Reporting Boss',
    'dept_head'      => 'Department HOD',
    'management'     => 'Higher Management',
    'cross_dept'     => 'Cross-Department',
];

$revStatusBadge = static function (string $s): array {
    return match ($s) {
        'approved'          => ['Approved',          'bg-success-subtle text-success border border-success-subtle'],
        'reviewed'          => ['Reviewed',          'bg-info-subtle text-info-emphasis border border-info-subtle'],
        'changes_requested' => ['Changes Requested', 'bg-danger-subtle text-danger border border-danger-subtle'],
        'rejected'          => ['Rejected',          'bg-danger text-white'],
        default             => ['Pending',           'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
    };
};

$prioColors = [
    'critical' => 'background:#fee2e2;color:#b91c1c;border:1px solid #fca5a5;',
    'high'     => 'background:#ffedd5;color:#c2410c;border:1px solid #fdba74;',
    'medium'   => 'background:#fef9c3;color:#854d0e;border:1px solid #fde047;',
    'low'      => 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;',
];

$formatBytes = static function (int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
};

$formatDiffValue = static function (string $field, string $val) use ($deptLookup): string {
    if ($val === '') return '(empty)';
    if ($field === 'request_type') return FeatureRequisition::REQUEST_TYPES[$val] ?? $val;
    if ($field === 'priority') return ucfirst($val);
    if ($field === 'affected_departments') {
        $ids = array_filter(array_map('intval', explode(',', $val)));
        $names = array_map(fn($id) => $deptLookup[$id] ?? ('Dept #' . $id), $ids);
        return !empty($names) ? implode(', ', $names) : '(none)';
    }
    return $val;
};

$approversList = array_values(array_filter($reviewers, fn($r) => $r['role_type'] === 'approver'));
$advisoryList  = array_values(array_filter($reviewers, fn($r) => $r['role_type'] === 'reviewer'));

$showItSection = in_array($status, ['pending_it_review', 'it_assigned', 'in_development', 'in_uat', 'deployed', 'closed', 'on_hold'], true)
    || !empty($req['it_complexity'])
    || !empty($assignments)
    || !empty($req['linked_task_id']);

$steps = [
    1 => ['title' => 'Intake',       'icon' => 'fa-file-pen'],
    2 => ['title' => 'Approvals',    'icon' => 'fa-user-check'],
    3 => ['title' => 'IT Review & Assignment', 'icon' => 'fa-sliders'],
    4 => ['title' => 'Development',  'icon' => 'fa-code'],
    5 => ['title' => 'HOD UAT',      'icon' => 'fa-vial-circle-check'],
    6 => ['title' => 'Deployed',     'icon' => 'fa-rocket'],
];
?>

<style>
    .fr-detail-wrap { padding: 14px 8px 36px; }
    #frDetailRoot .row.g-3 { gap: 0; }
    .fr-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px; margin-bottom: 16px; }
    .fr-box-title { font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 14px; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .fr-stepper { display: grid; grid-template-columns: repeat(6, 1fr); gap: 8px; }
    .fr-step { text-align: center; position: relative; padding: 10px 6px; border-radius: 10px; border: 1px solid #e2e8f0; background: #f8fafc; }
    .fr-step.is-done { background: #f0fdf4; border-color: #86efac; color: #166534; }
    .fr-step.is-active { background: #006837; border-color: #006837; color: #fff; box-shadow: 0 4px 12px rgba(0,104,55,.22); }
    .fr-step-ico { font-size: 15px; margin-bottom: 4px; }
    .fr-step-lbl { font-size: 11.5px; font-weight: 700; }
    .fr-case-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; height: 100%; display: flex; flex-direction: column; }
    .fr-case-card-pain { border-top: 3px solid #f59e0b; background: linear-gradient(180deg, #fffdf7 0%, #ffffff 42px); }
    .fr-case-card-solution { border-top: 3px solid #006837; background: linear-gradient(180deg, #f6fef9 0%, #ffffff 42px); }
    .fr-case-head { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; padding-bottom: 10px; margin-bottom: 10px; border-bottom: 1px solid #f1f5f9; }
    .fr-case-ico { width: 26px; height: 26px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0; }
    .fr-case-body { position: relative; white-space: pre-wrap; overflow-wrap: anywhere; word-break: break-word; font-size: 13.5px; line-height: 1.65; color: #1e293b; flex-grow: 1; }
    .fr-case-body.is-clamped { max-height: 220px; overflow: hidden; }
    .fr-case-body.is-clamped::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 48px; background: linear-gradient(to bottom, rgba(255,255,255,0), rgba(255,255,255,0.96)); pointer-events: none; }
    .fr-case-toggle { display: none; margin-top: 8px; padding: 0; border: 0; background: transparent; color: #006837; font-size: 12px; font-weight: 600; cursor: pointer; align-self: flex-start; }
    .fr-case-toggle:hover { text-decoration: underline; }
    .fr-diff-table { font-size: 12px; width: 100%; margin-top: 8px; border-collapse: collapse; }
    .fr-diff-table th, .fr-diff-table td { border: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: top; }
    .fr-diff-old { background: #fef2f2; color: #991b1b; }
    .fr-diff-new { background: #f0fdf4; color: #166534; }
    .fr-composer { position: relative; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 12px; transition: border-color .15s ease, box-shadow .15s ease; }
    .fr-composer:focus-within { background: #fff; border-color: #006837; box-shadow: 0 0 0 3px rgba(0, 104, 55, 0.1); }
    .fr-composer textarea { border: 0 !important; box-shadow: none !important; background: transparent !important; padding: 2px 0 8px !important; resize: vertical; }
    .fr-mention-popup { position: absolute; left: 0; right: 0; bottom: calc(100% + 6px); background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14); max-height: 240px; overflow-y: auto; z-index: 1050; display: none; }
    .fr-mention-popup.show { display: block; }
    .fr-mention-item { display: flex; align-items: center; gap: 10px; padding: 8px 12px; cursor: pointer; font-size: 12.5px; transition: background .12s ease; }
    .fr-mention-item:hover, .fr-mention-item.selected { background: #ecfdf5; }
    .fr-mention-avatar { width: 26px; height: 26px; border-radius: 50%; object-fit: cover; flex-shrink: 0; background: #ecfdf5; color: #006837; border: 1px solid #a7f3d0; font-size: 10px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
    .fr-mention-tag { color: #006837; font-weight: 600; background: #dcfce7; padding: 1px 6px; border-radius: 5px; display: inline-block; }
    .fr-cmt-files-bar { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
    .fr-cmt-file-chip { display: inline-flex; align-items: center; gap: 6px; padding: 3px 9px; background: #fff; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 11.5px; color: #334155; }
    .fr-cmt-file-chip button { border: 0; background: transparent; color: #dc2626; padding: 0; line-height: 1; cursor: pointer; }
    .fr-cmt-atts { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .fr-cmt-att-img { display: inline-block; line-height: 0; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; background: #fff; transition: transform .15s ease; }
    .fr-cmt-att-img:hover { transform: scale(1.02); }
    .fr-cmt-att-img img { max-height: 120px; max-width: 220px; object-fit: cover; display: block; }
    .fr-cmt-att-doc { display: inline-flex; align-items: center; gap: 7px; padding: 5px 10px; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; color: #0f172a; text-decoration: none; }
    .fr-cmt-att-doc:hover { border-color: #006837; color: #006837; }
    .fr-tl-filters { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .fr-tl-chip { border: 1px solid #e2e8f0; background: #fff; color: #475569; border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all .15s ease; }
    .fr-tl-chip:hover { border-color: #006837; color: #006837; }
    .fr-tl-chip.active { background: #006837; color: #fff; border-color: #006837; }
    .fr-timeline { position: relative; padding-left: 18px; }
    .fr-timeline-item { border-left: 2px solid #e2e8f0; padding-left: 28px; padding-bottom: 18px; position: relative; }
    .fr-timeline-item:last-child { border-left-color: transparent; padding-bottom: 2px; }
    .fr-tl-avatar-wrap { position: absolute; left: -18px; top: 0; width: 34px; height: 34px; }
    .fr-tl-avatar { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; box-shadow: 0 1px 4px rgba(15, 23, 42, 0.14); background: #ecfdf5; color: #006837; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
    .fr-tl-action-pin { position: absolute; right: -3px; bottom: -2px; width: 16px; height: 16px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 8.5px; border: 1.5px solid #fff; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.15); }
    .fr-tl-badge { display: inline-block; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px; margin-left: 6px; }
    .fr-tl-bubble { margin-top: 6px; padding: 8px 12px; border-radius: 4px 10px 10px 4px; font-size: 13px; line-height: 1.5; white-space: normal; border: 1px solid #e2e8f0; background: #f8fafc; color: #0f172a; }
    .fr-tl-comment-text { white-space: pre-wrap; overflow-wrap: anywhere; }
    .fr-tl-bubble-comment { background: #eff6ff; border-color: #bfdbfe; border-left: 3px solid #2563eb; }
    .fr-tl-bubble-danger { background: #fef2f2; border-color: #fecaca; border-left: 3px solid #dc2626; color: #7f1d1d; white-space: pre-wrap; }
    .fr-tl-sys-text { margin-top: 4px; font-size: 12.5px; color: #475569; white-space: pre-wrap; line-height: 1.45; }
    .fr-mywork-card { background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); border: 1px solid #cbd5e1; border-left: 4px solid #006837; border-radius: 12px; padding: 16px 18px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04); }
    .fr-mw-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid #e2e8f0; }
    .fr-mw-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 10px 0 14px; }
    .fr-mw-chip { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12px; color: #475569; margin-right: 4px; }
    .fr-mw-chip i { color: #006837; font-size: 11.5px; }
    .fr-mw-chip strong { color: #0f172a; font-weight: 600; }
    .fr-mw-status { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 600; }
    .fr-mw-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
    .fr-mw-progress-wrap { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; }
    .fr-mw-track { height: 9px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
    .fr-mw-fill { height: 100%; background: linear-gradient(90deg, #006837, #16a34a); border-radius: 999px; transition: width .3s ease; }
    .fr-assign-card { border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #fff; margin-bottom: 16px; }
    .fr-assign-table { width: 100%; margin: 0; border-collapse: collapse; font-size: 13px; }
    .fr-assign-table thead th { background: #f8fafc; color: #64748b; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; padding: 10px 14px; border-bottom: 1px solid #e2e8f0; }
    .fr-assign-table tbody td { padding: 11px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .fr-assign-table tbody tr:last-child td { border-bottom: 0; }
    .fr-assign-table tbody tr:hover td { background: #f8fafc; }
    .fr-avatar-mini { width: 32px; height: 32px; border-radius: 50%; background: #ecfdf5; color: #006837; border: 1px solid #a7f3d0; display: inline-flex; align-items: center; justify-content: center; font-size: 11.5px; font-weight: 700; flex-shrink: 0; }
    .fr-role-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
    .fr-prog-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
    .fr-uat-box { background: linear-gradient(180deg, #faf5ff 0%, #ffffff 100%); border: 1px solid #e9d5ff; border-left: 4px solid #7c3aed; border-radius: 14px; padding: 18px 20px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(124, 58, 237, 0.06); }
    .fr-uat-ico { width: 36px; height: 36px; border-radius: 10px; background: #f3e8ff; color: #7c3aed; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
    .fr-uat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; height: 100%; display: flex; flex-direction: column; }
    .fr-uat-card textarea.form-control { border-radius: 8px !important; border-color: #cbd5e1; }
    .fr-uat-card-approve { border-top: 3px solid #16a34a; }
    .fr-uat-card-gap { border-top: 3px solid #dc2626; }
    .fr-approval-box { background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 68px); border: 1px solid #bbf7d0; border-left: 4px solid #006837; border-radius: 14px; padding: 18px 20px; margin-bottom: 16px; box-shadow: 0 3px 12px rgba(0, 104, 55, 0.07); }
    .fr-approval-ico { width: 38px; height: 38px; border-radius: 10px; background: #dcfce7; color: #006837; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
    .fr-approval-stage { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #006837; color: #fff; letter-spacing: .2px; }
    .fr-approval-note { background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 12px; font-size: 13px; transition: border-color .15s ease, box-shadow .15s ease; }
    .fr-approval-note:focus { border-color: #006837; box-shadow: 0 0 0 3px rgba(0, 104, 55, 0.12); outline: none; }
    .fr-btn-approve { background: #006837; border: 1px solid #006837; color: #fff; font-weight: 600; border-radius: 8px; padding: 7px 16px; font-size: 13px; transition: all .15s ease; }
    .fr-btn-approve:hover { background: #00522b; border-color: #00522b; color: #fff; }
    .fr-btn-changes { background: #fffbeb; border: 1px solid #f59e0b; color: #92400e; font-weight: 600; border-radius: 8px; padding: 7px 15px; font-size: 13px; transition: all .15s ease; }
    .fr-btn-changes:hover { background: #fef3c7; border-color: #d97706; color: #78350f; }
    .fr-btn-reject { background: #dc2626; border: 1px solid #dc2626; color: #fff; font-weight: 600; border-radius: 8px; padding: 7px 15px; font-size: 13px; transition: all .15s ease; }
    .fr-btn-reject:hover { background: #b91c1c; border-color: #b91c1c; color: #fff; }
    .fr-review-box { background: linear-gradient(180deg, #eff6ff 0%, #ffffff 64px); border: 1px solid #bfdbfe; border-left: 4px solid #2563eb; border-radius: 14px; padding: 16px 20px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(37, 99, 235, 0.06); }
    .fr-review-ico { width: 36px; height: 36px; border-radius: 10px; background: #dbeafe; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0; }
    #frDetailRoot .btn-danger { background-color: #dc2626; border-color: #dc2626; color: #fff; }
    #frDetailRoot .btn-danger:hover { background-color: #b91c1c; border-color: #b91c1c; color: #fff; }
    #frDetailRoot .btn-outline-danger { color: #dc2626; border-color: #dc2626; }
    #frDetailRoot .btn-outline-danger:hover { background-color: #dc2626; border-color: #dc2626; color: #fff; }
    #frDetailRoot .text-danger { color: #dc2626 !important; }
    #frDetailRoot .bg-danger { background-color: #dc2626 !important; }
    .fr-banner { border-radius: 10px; padding: 12px 16px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; font-size: 13px; line-height: 1.45; }
    .fr-banner-ico { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px; }
    .fr-banner-danger { background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626; color: #7f1d1d; }
    .fr-banner-danger .fr-banner-ico { background: #fee2e2; color: #dc2626; }
    .fr-banner-warning { background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #d97706; color: #78350f; }
    .fr-banner-warning .fr-banner-ico { background: #fef3c7; color: #d97706; }
    .fr-banner-secondary { background: #f8fafc; border: 1px solid #cbd5e1; border-left: 4px solid #64748b; color: #334155; }
    .fr-banner-secondary .fr-banner-ico { background: #e2e8f0; color: #475569; }
    .fr-banner-success { background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; color: #14532d; }
    .fr-banner-success .fr-banner-ico { background: #dcfce7; color: #16a34a; }
    .fr-att-btn { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none !important; font-size: 12.5px; line-height: 1; border: 1px solid #e2e8f0; transition: all .15s ease; }
    .fr-att-btn-view { color: #2563eb; background: #eff6ff; border-color: #dbeafe; }
    .fr-att-btn-view:hover { background: #2563eb; color: #fff; border-color: #2563eb; }
    .fr-att-btn-dl { color: #006837; background: #f0fdf4; border-color: #bbf7d0; }
    .fr-att-btn-dl:hover { background: #006837; color: #fff; border-color: #006837; }
    .fr-hdr-pill { display: inline-flex; align-items: center; gap: 6px; height: 26px; padding: 0 11px; border-radius: 999px; font-size: 11.5px; font-weight: 600; line-height: 1; white-space: nowrap; border: 1px solid transparent; }
    .fr-hdr-code { background: #f1f5f9; color: #0f172a; border-color: #cbd5e1; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 700; letter-spacing: .2px; }
    .fr-hdr-status { background: #1e293b; color: #fff; border-color: #1e293b; }
    .fr-hdr-status-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
    .fr-hdr-complexity { background: #eef2ff; color: #4338ca; border-color: #c7d2fe; }
    .fr-it-stat { background: #fff; border: 1px solid #e2e8f0; border-radius: 11px; padding: 11px 13px; display: flex; align-items: center; gap: 11px; height: 100%; }
    .fr-it-stat-ico { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
    .fr-it-stat-lbl { font-size: 10.5px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: .35px; line-height: 1.2; }
    .fr-it-stat-val { font-size: 13.5px; font-weight: 700; color: #0f172a; margin-top: 2px; line-height: 1.25; }
    .fr-chain { position: relative; padding-left: 32px; }
    .fr-chain::before { content: ''; position: absolute; left: 11px; top: 14px; bottom: 14px; width: 2px; background: #e2e8f0; }
    .fr-chain-item { position: relative; margin-bottom: 10px; }
    .fr-chain-item:last-child { margin-bottom: 0; }
    .fr-chain-node { position: absolute; left: -32px; top: 12px; width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 10px; border: 2px solid #fff; box-shadow: 0 1px 4px rgba(15,23,42,0.1); }
    .fr-chain-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; }
    .fr-chain-card:hover { border-color: #cbd5e1; }
    .fr-chain-pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 600; white-space: nowrap; }
    .fr-loading { opacity: 0.55; pointer-events: none; transition: opacity .15s ease; }
    @media (max-width: 768px) { .fr-stepper { grid-template-columns: repeat(3, 1fr); } }
    @media print {
        .app-sidebar, .app-header, .fr-no-print { display: none !important; }
        .fr-detail-wrap { padding: 0; }
    }
</style>

<div id="frDetailRoot" class="fr-detail-wrap" data-req-id="<?= $reqId ?>" data-fr-badge="<?= (int)($liveBadgeCount ?? 0) ?>">
<div class="fr-detail-inner">
    <!-- Top Header -->
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
        <div>
            <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions') ?>" class="text-decoration-none small text-muted fr-no-print">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Feature Requisitions
            </a>
            <?php
            $hdrDotColor = match ($status) {
                'deployed', 'closed'                  => '#4ade80',
                'in_development', 'it_assigned'       => '#60a5fa',
                'in_uat'                              => '#c084fc',
                'rejected', 'changes_requested'       => '#f87171',
                'pending_boss', 'pending_hod', 'pending_management', 'pending_it_review', 'on_hold' => '#fbbf24',
                default                               => '#94a3b8',
            };
            ?>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <span class="fr-hdr-pill fr-hdr-code"><?= htmlspecialchars($req['req_code']) ?></span>
                <span class="fr-hdr-pill fr-hdr-status">
                    <span class="fr-hdr-status-dot" style="background: <?= $hdrDotColor ?>;"></span>
                    <?= htmlspecialchars($stMeta['label']) ?>
                </span>
                <span class="fr-hdr-pill" style="<?= $prioColors[$req['priority']] ?? '' ?>">
                    <?= htmlspecialchars(ucfirst($req['priority'])) ?> Priority
                </span>
                <?php if (!empty($req['it_complexity'])): ?>
                    <span class="fr-hdr-pill fr-hdr-complexity">
                        Complexity: <?= htmlspecialchars(FeatureRequisition::COMPLEXITY_SHORT[$req['it_complexity']] ?? $req['it_complexity']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <h4 class="fw-bold text-dark mt-2 mb-0"><?= htmlspecialchars($req['title']) ?></h4>
            <div class="text-muted small mt-1">
                <i class="fa-solid fa-cube me-1"></i><?= htmlspecialchars($req['target_module']) ?>
                &nbsp;·&nbsp; <?= htmlspecialchars(FeatureRequisition::REQUEST_TYPES[$req['request_type']] ?? $req['request_type']) ?>
                &nbsp;·&nbsp; Submitted by <strong><?= htmlspecialchars($req['requester_name'] ?? 'Unknown') ?></strong> (<?= htmlspecialchars($req['department_name'] ?? 'General') ?>)
                &nbsp;·&nbsp; <?= date('d M Y, h:i A', strtotime($req['created_at'])) ?>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 fr-no-print">
            <?php if (!empty($permissions['can_edit_fields'])): ?>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#frInlineEditModal">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit Fields
                </button>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <!-- Lifecycle Stepper -->
    <div class="fr-box py-3">
        <div class="fr-stepper">
            <?php foreach ($steps as $sNum => $sInfo): ?>
                <?php
                $cls = '';
                if ($curStep > 0) {
                    if ($curStep > $sNum || ($status === 'closed' && $sNum === 6)) {
                        $cls = 'is-done';
                    } elseif ($curStep === $sNum) {
                        $cls = 'is-active';
                    }
                }
                ?>
                <div class="fr-step <?= $cls ?>">
                    <div class="fr-step-ico"><i class="fa-solid <?= $sInfo['icon'] ?>"></i></div>
                    <div class="fr-step-lbl"><?= $sInfo['title'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($status === 'changes_requested'): ?>
            <?php if (!empty($permissions['can_resubmit'])): ?>
                <div class="fr-banner fr-banner-danger mt-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fr-banner-ico"><i class="fa-solid fa-triangle-exclamation"></i></span>
                        <div>
                            <div class="fw-bold">Changes Requested</div>
                            <div style="font-size:12.5px;opacity:.9;">Please review the feedback below, update fields via <strong>Edit Fields</strong>, and resubmit.</div>
                        </div>
                    </div>
                    <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/resubmit') ?>" class="d-flex flex-wrap align-items-center gap-2 fr-no-print">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="text" name="note" class="form-control form-control-sm bg-white" placeholder="Optional revision note..." style="width:220px;border-color:#fca5a5;">
                        <?php if (!empty($permissions['can_edit_fields'])): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger bg-white fw-semibold" data-bs-toggle="modal" data-bs-target="#frInlineEditModal">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Fields
                            </button>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-sm btn-danger fw-bold px-3"><i class="fa-solid fa-rotate-right me-1"></i> Resubmit</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="fr-banner fr-banner-warning mt-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fr-banner-ico"><i class="fa-solid fa-clock-rotate-left"></i></span>
                        <div><strong>Changes Requested:</strong> Returned to <strong><?= htmlspecialchars($req['requester_name'] ?? 'Requester') ?></strong> for revision. Waiting for resubmission.</div>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($status === 'on_hold'): ?>
            <div class="fr-banner fr-banner-secondary mt-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="fr-banner-ico"><i class="fa-solid fa-pause"></i></span>
                    <div><strong>On Hold:</strong> Paused from <strong><?= htmlspecialchars($req['previous_status'] ? (FeatureRequisition::STATUS_META[$req['previous_status']]['label'] ?? $req['previous_status']) : 'IT Queue') ?></strong>.</div>
                </div>
            </div>
        <?php elseif ($status === 'rejected'): ?>
            <div class="fr-banner fr-banner-danger mt-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="fr-banner-ico"><i class="fa-solid fa-ban"></i></span>
                    <div><strong>Rejected:</strong> This requisition was terminated. See Activity Timeline below for the logged reason.</div>
                </div>
            </div>
        <?php elseif ($status === 'cancelled'): ?>
            <div class="fr-banner fr-banner-secondary mt-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="fr-banner-ico"><i class="fa-solid fa-xmark"></i></span>
                    <div><strong>Cancelled:</strong> Withdrawn by creator.</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Contextual Primary Action Banners -->
    <?php if (!empty($permissions['can_submit_draft'])): ?>
        <div class="fr-banner fr-banner-warning mb-3 fr-no-print">
            <div class="d-flex align-items-center gap-2">
                <span class="fr-banner-ico"><i class="fa-regular fa-file-lines"></i></span>
                <div><strong>Draft Mode:</strong> This requisition has not entered the approval pipeline yet.</div>
            </div>
            <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/submit') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                <button type="submit" class="btn btn-sm btn-success fw-bold px-3"><i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval</button>
            </form>
        </div>
    <?php endif; ?>

    <?php if (!empty($permissions['actionable_approver'])): ?>
        <div class="fr-approval-box fr-no-print">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom" style="border-color:#dcfce7 !important;">
                <div class="d-flex align-items-center" style="gap:12px;">
                    <span class="fr-approval-ico"><i class="fa-solid fa-gavel"></i></span>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-bold text-dark" style="font-size:14.5px;">Your Approval is Required</span>
                            <span class="fr-approval-stage">
                                <i class="fa-solid fa-user-check" style="font-size:10px;"></i>
                                <?= htmlspecialchars($stageLabels[$permissions['actionable_approver']['stage']] ?? $permissions['actionable_approver']['stage']) ?>
                            </span>
                        </div>
                        <div class="text-muted" style="font-size:12px;">Review the business case below, then approve, request revisions, or reject.</div>
                    </div>
                </div>
            </div>
            <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/approve') ?>" id="frApprovalForm">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="decision" id="frApprovalDecision" value="approved">
                <div class="mb-2">
                    <textarea name="note" id="frApprovalNote" class="form-control fr-approval-note" rows="2" placeholder="Add approval remarks (optional) or reason for changes / rejection..."></textarea>
                    <div class="text-muted mt-1" style="font-size:11.5px;">
                        <i class="fa-regular fa-circle-info me-1"></i>Note is optional for <strong>Approve</strong>; required for <strong>Request Changes</strong> or <strong>Reject</strong>.
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn fr-btn-approve" onclick="document.getElementById('frApprovalDecision').value='approved';">
                            <i class="fa-solid fa-check me-1"></i> Approve
                        </button>
                        <button type="submit" class="btn fr-btn-changes" onclick="document.getElementById('frApprovalDecision').value='changes_requested';">
                            <i class="fa-solid fa-pen-ruler me-1"></i> Request Changes
                        </button>
                    </div>
                    <button type="submit" class="btn fr-btn-reject" onclick="document.getElementById('frApprovalDecision').value='rejected';">
                        <i class="fa-solid fa-xmark me-1"></i> Reject
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php if (!empty($permissions['actionable_reviewer'])): ?>
        <div class="fr-review-box fr-no-print">
            <div class="d-flex align-items-center mb-3" style="gap:10px;">
                <span class="fr-review-ico"><i class="fa-solid fa-eye"></i></span>
                <div>
                    <div class="fw-bold text-dark" style="font-size:14px;">Review Requested</div>
                    <div class="text-muted" style="font-size:12px;">Leave an optional feedback note and mark this proposal as reviewed.</div>
                </div>
            </div>
            <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/mark-reviewed') ?>" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="text" name="note" class="form-control form-control-sm flex-grow-1" placeholder="Optional feedback / review note...">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">
                    <i class="fa-solid fa-check-double me-1"></i> Mark as Reviewed
                </button>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($status === 'in_uat' && (!empty($permissions['can_confirm_uat']) || !empty($permissions['can_report_uat_gap']))): ?>
        <?php
        $showConfirmUat = !empty($permissions['can_confirm_uat']);
        $showReportGap  = !empty($permissions['can_report_uat_gap']);
        $uatColClass    = ($showConfirmUat && $showReportGap) ? 'col-md-6' : 'col-12';
        ?>
        <div class="fr-uat-box fr-no-print">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom" style="border-color:#ede9fe !important;">
                <div class="d-flex align-items-center" style="gap:10px;">
                    <span class="fr-uat-ico"><i class="fa-solid fa-vial-circle-check"></i></span>
                    <div>
                        <div class="fw-bold" style="color:#581c87;font-size:14.5px;">User Acceptance Testing (UAT) Verification</div>
                        <div class="text-muted" style="font-size:12.5px;">
                            <?php if ($showConfirmUat): ?>
                                Review the delivered build and either confirm HOD UAT Sign-Off to mark as <strong>Deployed</strong>, or report a gap to return it to IT.
                            <?php else: ?>
                                Build is ready for testing. <strong>Department HOD</strong> confirms final UAT Sign-Off — if you spot any issue, report a gap below.
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <span class="badge rounded-pill" style="background:#f3e8ff;color:#6b21a8;font-size:11.5px;padding:6px 12px;">
                    <i class="fa-regular fa-clock me-1"></i>Awaiting HOD Sign-Off
                </span>
            </div>

            <div class="row g-3">
                <?php if ($showConfirmUat): ?>
                    <div class="<?= $uatColClass ?>">
                        <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/uat-confirm') ?>" class="fr-uat-card fr-uat-card-approve">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="form-label small fw-bold text-success mb-0">
                                    <i class="fa-solid fa-circle-check me-1"></i>Confirm HOD UAT Sign-Off
                                </label>
                                <span class="badge bg-success-subtle text-success" style="font-size:10.5px;">Marks Deployed</span>
                            </div>
                            <textarea name="note" class="form-control form-control-sm mb-3" rows="2" placeholder="Optional verification note (staging/production tested)..."></textarea>
                            <div class="mt-auto">
                                <button type="submit" class="btn btn-sm btn-success fw-bold px-3 <?= $showReportGap ? 'w-100' : '' ?>">
                                    <i class="fa-solid fa-check-double me-1"></i> Confirm UAT Sign-Off → Mark Deployed
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if ($showReportGap): ?>
                    <div class="<?= $uatColClass ?>">
                        <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/uat-gap') ?>" class="fr-uat-card fr-uat-card-gap">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="form-label small fw-bold text-danger mb-0">
                                    <i class="fa-solid fa-bug me-1"></i>Report UAT Gap / Defect
                                </label>
                                <span class="badge bg-danger-subtle text-danger" style="font-size:10.5px;">Returns to IT Dev</span>
                            </div>
                            <textarea name="gap_note" class="form-control form-control-sm mb-3" rows="2" required placeholder="Describe what failed or is missing during UAT (mandatory)..."></textarea>
                            <div class="mt-auto d-flex justify-content-end">
                                <button type="submit" class="btn btn-sm btn-danger fw-semibold px-3 <?= $showConfirmUat ? 'w-100' : '' ?>">
                                    <i class="fa-solid fa-rotate-left me-1"></i> Report Gap → Return to Development
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($status === 'deployed'): ?>
        <div class="fr-banner fr-banner-success mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="fr-banner-ico"><i class="fa-solid fa-rocket"></i></span>
                <div>
                    <strong>Deployed!</strong> UAT Signed Off by <strong><?= htmlspecialchars($req['uat_signed_off_name'] ?? 'Department HOD') ?></strong><?= !empty($req['uat_signed_off_at']) ? ' on ' . date('d M Y, h:i A', strtotime($req['uat_signed_off_at'])) : '' ?>.
                </div>
            </div>
            <?php if (!empty($permissions['can_close_deployed'])): ?>
                <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/status') ?>" class="fr-no-print">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="target_status" value="closed">
                    <button type="submit" class="btn btn-sm btn-dark fw-semibold px-3"><i class="fa-solid fa-box-archive me-1"></i> Close &amp; Archive</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Main 2-Column Workspace -->
    <div class="row g-3">
        <!-- LEFT COLUMN -->
        <div class="col-lg-8">
            <!-- Business Case -->
            <div class="fr-box">
                <div class="fr-box-title">
                    <span><i class="fa-solid fa-briefcase text-success me-2"></i>Business Case &amp; Requirements</span>
                    <?php if (!empty($req['desired_date'])): ?>
                        <span class="badge bg-light text-dark border fw-normal">Desired Delivery: <?= date('d M Y', strtotime($req['desired_date'])) ?></span>
                    <?php endif; ?>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="fr-case-card fr-case-card-pain">
                            <div class="fr-case-head" style="color:#92400e;">
                                <span class="fr-case-ico" style="background:#fef3c7;color:#d97706;"><i class="fa-solid fa-triangle-exclamation"></i></span>
                                <span>Current Pain Point / Bottleneck</span>
                            </div>
                            <div class="fr-case-body"><?= htmlspecialchars($req['current_pain_point']) ?></div>
                            <button type="button" class="fr-case-toggle fr-no-print">Show more <i class="fa-solid fa-chevron-down ms-1"></i></button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="fr-case-card fr-case-card-solution">
                            <div class="fr-case-head" style="color:#065f46;">
                                <span class="fr-case-ico" style="background:#dcfce7;color:#006837;"><i class="fa-solid fa-lightbulb"></i></span>
                                <span>Proposed Solution / Expected Workflow</span>
                            </div>
                            <div class="fr-case-body"><?= htmlspecialchars($req['proposed_solution']) ?></div>
                            <button type="button" class="fr-case-toggle fr-no-print">Show more <i class="fa-solid fa-chevron-down ms-1"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- IT Triage, Team Assignment & 1:1 My Work Master Task V2 Panel -->
            <?php if ($showItSection): ?>
                <div class="fr-box">
                    <div class="fr-box-title">
                        <span><i class="fa-solid fa-laptop-code text-primary me-2"></i>IT Review &amp; Assignment</span>
                        <div class="d-flex flex-wrap gap-1 fr-no-print">
                            <?php if (!empty($permissions['can_move_in_dev'])): ?>
                                <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/status') ?>" class="d-inline">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <input type="hidden" name="target_status" value="in_development">
                                    <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-play me-1"></i> Start Dev</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!empty($permissions['can_move_in_uat'])): ?>
                                <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/status') ?>" class="d-inline">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <input type="hidden" name="target_status" value="in_uat">
                                    <button type="submit" class="btn btn-sm fw-semibold text-white" style="background:#7c3aed;"><i class="fa-solid fa-vial me-1"></i> Send to HOD UAT</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!empty($permissions['can_resume_hold'])): ?>
                                <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/status') ?>" class="d-inline">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <input type="hidden" name="target_status" value="resume">
                                    <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-play me-1"></i> Resume</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- IT Scoping Summary -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <div class="fr-it-stat">
                                <span class="fr-it-stat-ico" style="background:#eef2ff;color:#4338ca;"><i class="fa-solid fa-layer-group"></i></span>
                                <div style="min-width:0;">
                                    <div class="fr-it-stat-lbl">Complexity</div>
                                    <div class="fr-it-stat-val text-truncate"><?= !empty($req['it_complexity']) ? htmlspecialchars(FeatureRequisition::COMPLEXITIES[$req['it_complexity']] ?? $req['it_complexity']) : 'Not Scoped Yet' ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="fr-it-stat">
                                <span class="fr-it-stat-ico" style="background:#ecfdf5;color:#006837;"><i class="fa-regular fa-calendar-check"></i></span>
                                <div style="min-width:0;">
                                    <div class="fr-it-stat-lbl">Target Date</div>
                                    <div class="fr-it-stat-val"><?= !empty($req['it_target_date']) ? date('d M Y', strtotime($req['it_target_date'])) : '—' ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="fr-it-stat">
                                <span class="fr-it-stat-ico" style="background:#f3e8ff;color:#7e22ce;"><i class="fa-solid fa-users-gear"></i></span>
                                <div style="min-width:0;">
                                    <div class="fr-it-stat-lbl">Assigned IT Staff</div>
                                    <div class="fr-it-stat-val"><?= count($assignments) ?> Member<?= count($assignments) === 1 ? '' : 's' ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 1:1 Master Task V2 (My Work) Live Sync Card -->
                    <?php if (!empty($req['task_v2_id'])): ?>
                        <div class="fr-mywork-card mb-3">
                            <?php
                            $tId   = (int)$req['task_v2_id'];
                            $tProg = max(0, min(100, (int)($req['task_v2_progress'] ?? 0)));
                            $tStat = (string)($req['task_v2_status'] ?? 'pending');
                            $tAppr = (string)($req['task_v2_approval_status'] ?? 'none');
                            if ($tStat === 'completed') {
                                $tLabel = 'Completed'; $tBg = '#dcfce7'; $tClr = '#166534'; $tDot = '#16a34a';
                            } elseif ($tAppr === 'pending_approval') {
                                $tLabel = 'Pending Approval'; $tBg = '#e0f2fe'; $tClr = '#075985'; $tDot = '#0284c7';
                            } elseif ($tStat === 'in_progress') {
                                $tLabel = 'In Progress'; $tBg = '#e0e7ff'; $tClr = '#3730a3'; $tDot = '#4f46e5';
                            } else {
                                $tLabel = 'To Do'; $tBg = '#fef3c7'; $tClr = '#92400e'; $tDot = '#d97706';
                            }
                            ?>
                            <div class="fr-mw-head">
                                <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                                    <span class="badge bg-success fw-bold px-2 py-1" style="font-size:11.5px;">
                                        <i class="fa-solid fa-link me-1"></i>My Work · T-<?= $tId ?>
                                    </span>
                                    <span class="fr-mw-status" style="background:<?= $tBg ?>;color:<?= $tClr ?>;">
                                        <span class="fr-mw-dot" style="background:<?= $tDot ?>;"></span><?= htmlspecialchars($tLabel) ?>
                                    </span>
                                </div>
                                <a href="<?= htmlspecialchars($baseUrl . '/my-work-dashboard?task_id=' . $tId) ?>" class="btn btn-sm btn-outline-success fw-semibold px-3 fr-no-print">
                                    Open in My Work <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                                </a>
                            </div>

                            <div class="fw-bold text-dark" style="font-size:14px;"><?= htmlspecialchars($req['task_v2_title'] ?? '') ?></div>

                            <div class="fr-mw-meta">
                                <span class="fr-mw-chip">
                                    <i class="fa-solid fa-user-check"></i>
                                    <span>Assignee:</span>
                                    <strong><?= htmlspecialchars($req['task_v2_assignee_name'] ?? '—') ?></strong>
                                </span>
                                <?php if (!empty($req['task_v2_deadline'])): ?>
                                    <span class="fr-mw-chip">
                                        <i class="fa-regular fa-calendar"></i>
                                        <span>Deadline:</span>
                                        <strong><?= date('d M Y', strtotime($req['task_v2_deadline'])) ?></strong>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($taskChecklistSummary)): ?>
                                    <span class="fr-mw-chip">
                                        <i class="fa-solid fa-list-check"></i>
                                        <span>Checklist:</span>
                                        <strong><?= $taskChecklistSummary['done'] ?> / <?= $taskChecklistSummary['total'] ?></strong>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="fr-mw-progress-wrap">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="small fw-semibold text-muted">Task Progress</span>
                                    <span class="badge rounded-pill <?= $tProg >= 100 ? 'bg-success' : 'bg-light text-dark border' ?>" style="font-size:11px;"><?= $tProg ?>%</span>
                                </div>
                                <div class="fr-mw-track">
                                    <div class="fr-mw-fill" style="width: <?= $tProg ?>%;"></div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Assigned IT Staff Table -->
                    <?php if (!empty($assignments)): ?>
                        <?php
                        $itRoleStyles = [
                            'developer'   => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'icon' => 'fa-code'],
                            'ui_ux'       => ['bg' => '#faf5ff', 'color' => '#7e22ce', 'icon' => 'fa-palette'],
                            'qa_reviewer' => ['bg' => '#fffbeb', 'color' => '#b45309', 'icon' => 'fa-vial-circle-check'],
                            'reviewer'    => ['bg' => '#f0fdfa', 'color' => '#0f766e', 'icon' => 'fa-magnifying-glass-chart'],
                            'team_lead'   => ['bg' => '#ecfdf5', 'color' => '#047857', 'icon' => 'fa-user-tie'],
                        ];
                        ?>
                        <div class="fr-assign-card">
                            <div class="table-responsive">
                                <table class="fr-assign-table">
                                    <thead>
                                        <tr>
                                            <th>IT Member</th>
                                            <th>Role</th>
                                            <th>Note</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assignments as $as): ?>
                                            <?php
                                            $aName = trim((string)($as['assignee_name'] ?? 'IT Staff'));
                                            $parts = preg_split('/\s+/', $aName);
                                            $initials = strtoupper(substr($parts[0] ?? 'I', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
                                            $rStyle = $itRoleStyles[$as['assignment_role']] ?? ['bg' => '#f1f5f9', 'color' => '#475569', 'icon' => 'fa-user'];
                                            $aNoteText = trim((string)($as['note'] ?? ''));
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center" style="gap:10px;">
                                                        <span class="fr-avatar-mini"><?= htmlspecialchars($initials) ?></span>
                                                        <div>
                                                            <div class="fw-semibold text-dark" style="line-height:1.25;"><?= htmlspecialchars($aName) ?></div>
                                                            <?php if (!empty($as['assignee_designation'])): ?>
                                                                <div class="text-muted" style="font-size:11.5px;"><?= htmlspecialchars($as['assignee_designation']) ?></div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="fr-role-pill" style="background:<?= $rStyle['bg'] ?>;color:<?= $rStyle['color'] ?>;">
                                                        <i class="fa-solid <?= $rStyle['icon'] ?>" style="font-size:10.5px;"></i>
                                                        <?= htmlspecialchars(FeatureRequisition::ASSIGNMENT_ROLES[$as['assignment_role']] ?? ucwords(str_replace('_', ' ', (string)$as['assignment_role']))) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($aNoteText !== ''): ?>
                                                        <span class="text-dark" style="font-size:12.5px;"><?= htmlspecialchars($aNoteText) ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted fst-italic" style="font-size:12px;">—</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- IT HOD Triage & Assignment Editor -->
                    <?php if ($status === 'on_hold' && !empty($ctx['can_it_triage'])): ?>
                        <div class="fr-banner fr-banner-secondary fr-no-print">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fr-banner-ico"><i class="fa-solid fa-lock"></i></span>
                                <div>Assignment &amp; scoping is paused while <strong>On Hold</strong>. Click <strong>Resume</strong> above to edit or assign IT staff.</div>
                            </div>
                        </div>
                    <?php elseif (!empty($permissions['can_it_triage'])): ?>
                        <div class="border rounded-3 p-3 bg-light fr-no-print">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small fw-bold text-dark"><i class="fa-solid fa-wrench text-primary me-1"></i> IT Review &amp; Assignment Panel</span>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-sm py-0" id="btnAddItAssignRow">
                                    <i class="fa-solid fa-user-plus me-1"></i> Add IT Member
                                </button>
                            </div>
                            <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/it-triage') ?>">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Complexity</label>
                                        <select name="it_complexity" class="form-select form-select-sm">
                                            <option value="">Select Complexity...</option>
                                            <?php foreach (FeatureRequisition::COMPLEXITIES as $ck => $cl): ?>
                                                <option value="<?= $ck ?>" <?= ($req['it_complexity'] ?? '') === $ck ? 'selected' : '' ?>><?= htmlspecialchars($cl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Committed Target Date</label>
                                        <input type="date" name="it_target_date" value="<?= htmlspecialchars($req['it_target_date'] ?? '') ?>" class="form-control form-control-sm">
                                    </div>
                                </div>

                                <div id="frItAssignRows" class="d-flex flex-column gap-2 mb-2">
                                    <?php foreach ($assignments as $as): ?>
                                        <div class="row g-1 align-items-center fr-assign-row bg-white p-2 border rounded-2">
                                            <div class="col-md-4">
                                                <select name="assign_user_ids[]" class="form-select form-select-sm" required>
                                                    <option value="">Select IT Member...</option>
                                                    <?php foreach ($itStaff as $staff): ?>
                                                        <option value="<?= (int)$staff['id'] ?>" <?= (int)$staff['id'] === (int)$as['assigned_user_id'] ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($staff['full_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <select name="assign_roles[]" class="form-select form-select-sm">
                                                    <?php foreach (FeatureRequisition::ASSIGNMENT_ROLES as $rk => $rl): ?>
                                                        <option value="<?= $rk ?>" <?= $as['assignment_role'] === $rk ? 'selected' : '' ?>><?= htmlspecialchars($rl) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <input type="hidden" name="assign_statuses[]" value="<?= htmlspecialchars($as['status']) ?>">
                                                <input type="text" name="assign_notes[]" value="<?= htmlspecialchars($as['note'] ?? '') ?>" class="form-control form-control-sm" placeholder="Instructions...">
                                            </div>
                                            <div class="col-md-1 text-end">
                                                <button type="button" class="btn btn-sm btn-outline-danger fr-remove-assign"><i class="fa-solid fa-xmark"></i></button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Assignment
                                    </button>
                                    <div class="d-flex gap-2">
                                        <?php if (!empty($permissions['can_put_on_hold'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#frHoldModal">
                                                <i class="fa-solid fa-pause me-1"></i> Put On Hold
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!empty($permissions['can_it_reject'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#frItRejectModal">
                                                <i class="fa-solid fa-ban me-1"></i> Reject (Unfeasible)
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Activity, Comments & Immutable Revision Diff Timeline -->
            <?php
            $logMetaMap = [
                'created'             => ['label' => 'Created',             'icon' => 'fa-plus',             'bg' => '#f1f5f9', 'color' => '#334155', 'cat' => 'system'],
                'submitted'           => ['label' => 'Submitted',           'icon' => 'fa-paper-plane',      'bg' => '#ecfdf5', 'color' => '#047857', 'cat' => 'approvals'],
                'approved'            => ['label' => 'Approved',            'icon' => 'fa-check',            'bg' => '#dcfce7', 'color' => '#15803d', 'cat' => 'approvals'],
                'reviewed'            => ['label' => 'Reviewed',            'icon' => 'fa-eye',              'bg' => '#e0f2fe', 'color' => '#0369a1', 'cat' => 'approvals'],
                'changes_requested'   => ['label' => 'Changes Requested',   'icon' => 'fa-pen-ruler',        'bg' => '#fee2e2', 'color' => '#b91c1c', 'cat' => 'approvals'],
                'rejected'            => ['label' => 'Rejected',            'icon' => 'fa-ban',              'bg' => '#fee2e2', 'color' => '#b91c1c', 'cat' => 'approvals'],
                'cancelled'           => ['label' => 'Cancelled',           'icon' => 'fa-xmark',            'bg' => '#f1f5f9', 'color' => '#475569', 'cat' => 'system'],
                'edited'              => ['label' => 'Fields Edited',       'icon' => 'fa-pen-to-square',    'bg' => '#eff6ff', 'color' => '#1d4ed8', 'cat' => 'edits'],
                'comment'             => ['label' => 'Comment',             'icon' => 'fa-comment-dots',     'bg' => '#eff6ff', 'color' => '#1d4ed8', 'cat' => 'comments'],
                'reviewer_added'      => ['label' => 'Stakeholder Added',   'icon' => 'fa-user-plus',        'bg' => '#f0fdfa', 'color' => '#0f766e', 'cat' => 'approvals'],
                'reviewer_removed'    => ['label' => 'Stakeholder Removed', 'icon' => 'fa-user-minus',       'bg' => '#f1f5f9', 'color' => '#475569', 'cat' => 'approvals'],
                'it_assigned'         => ['label' => 'IT Team Assigned',    'icon' => 'fa-users-gear',       'bg' => '#f3e8ff', 'color' => '#6b21a8', 'cat' => 'it'],
                'task_linked'         => ['label' => 'My Work Linked',      'icon' => 'fa-link',             'bg' => '#ede9fe', 'color' => '#5b21b6', 'cat' => 'it'],
                'status_changed'      => ['label' => 'Status Updated',      'icon' => 'fa-arrows-rotate',    'bg' => '#f1f5f9', 'color' => '#334155', 'cat' => 'system'],
                'uat_signed_off'      => ['label' => 'HOD UAT Signed Off',  'icon' => 'fa-rocket',           'bg' => '#dcfce7', 'color' => '#15803d', 'cat' => 'it'],
                'uat_gap_reported'    => ['label' => 'UAT Gap Reported',    'icon' => 'fa-bug',              'bg' => '#fee2e2', 'color' => '#b91c1c', 'cat' => 'it'],
                'attachment_uploaded' => ['label' => 'Attachment',          'icon' => 'fa-paperclip',        'bg' => '#f1f5f9', 'color' => '#334155', 'cat' => 'system'],
            ];
            $prettifyLogText = static function (string $txt): string {
                $txt = preg_replace('/^UAT Gap Reported\s*\(returned to In Development\):\s*/i', '', $txt);
                $txt = preg_replace('/\s*\|\s*Remarks:.*$/s', '', $txt);
                $txt = preg_replace('/^(Uploaded \d+ attachment\(s\))\s*(?:\[[^\]]+\]|\([^)]+\))\.?$/i', '$1.', $txt);
                $txt = preg_replace_callback('/\bComplexity:\s*(S|M|L|XL)\b/', static function ($m) {
                    return 'Complexity: ' . (FeatureRequisition::COMPLEXITY_SHORT[$m[1]] ?? $m[1]);
                }, $txt);
                $txt = preg_replace_callback('/\bTarget:\s*(\d{4}-\d{2}-\d{2})\b/', static function ($m) {
                    $ts = strtotime($m[1]);
                    return $ts ? ('Target: ' . date('d M Y', $ts)) : $m[0];
                }, $txt);
                return trim(strtr($txt, [
                    'My Work Master Task'     => 'My Work Task',
                    '(approver — management)' => '(Approver · Higher Management)',
                    '(reviewer — management)' => '(Reviewer · Higher Management)',
                    '(approver — cross_dept)' => '(Approver · Cross-Department)',
                    '(reviewer — cross_dept)' => '(Reviewer · Cross-Department)',
                    '(management)'            => '(Higher Management)',
                    '(cross dept)'            => '(Cross-Department)',
                    'reporting_boss'          => 'Reporting Boss',
                    'dept_head'               => 'Department HOD',
                    'cross_dept'              => 'Cross-Department',
                    '[pending_boss]'          => '[Pending Boss]',
                    '[pending_hod]'           => '[Pending HOD]',
                    '[pending_management]'    => '[Pending Management]',
                    '[pending_it_review]'     => '[Pending IT Review]',
                    '[it_assigned]'           => '[IT Team Assigned]',
                    '[in_development]'        => '[In Development]',
                    '[in_uat]'                => '[In UAT]',
                    '[changes_requested]'     => '[Changes Requested]',
                ]));
            };
            // Filter out legacy redundant auto-transition & empty-assignment noise rows
            $displayLogs = array_values(array_filter($logs, static function (array $lg): bool {
                $aType = (string)($lg['action_type'] ?? '');
                $c = trim((string)($lg['comment'] ?? ''));
                if ($aType === 'it_assigned' && str_contains($c, '0 IT member(s) assigned')) {
                    return false;
                }
                if ($aType !== 'status_changed') {
                    return true;
                }
                if (str_starts_with($c, 'Advanced from ')
                    || $c === 'Status moved to IT Assigned.'
                    || $c === 'Status moved to IT Team Assigned.'
                    || $c === 'Moved to In Development upon Master Task creation.'
                ) {
                    return false;
                }
                return true;
            }));
            $tlCounts = ['all' => count($displayLogs), 'comments' => 0];
            foreach ($displayLogs as $lgCnt) {
                if ((string)$lgCnt['action_type'] === 'comment') $tlCounts['comments']++;
            }
            $avatarPalette = [
                ['bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0'],
                ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe'],
                ['bg' => '#f5f3ff', 'color' => '#6d28d9', 'border' => '#ddd6fe'],
                ['bg' => '#fffbeb', 'color' => '#b45309', 'border' => '#fde68a'],
                ['bg' => '#f0fdfa', 'color' => '#0f766e', 'border' => '#99f6e4'],
                ['bg' => '#fdf2f8', 'color' => '#be185d', 'border' => '#fbcfe8'],
            ];
            ?>
            <div class="fr-box">
                <div class="fr-box-title">
                    <span><i class="fa-solid fa-clock-rotate-left text-success me-2"></i>Activity, Comments &amp; Revision History</span>
                    <span class="badge bg-light text-dark border"><?= count($displayLogs) ?> events</span>
                </div>

                <!-- Modern Comment Composer (with @Mentions & File Attachments) -->
                <form id="frCommentForm" method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/comment') ?>" enctype="multipart/form-data" class="mb-3 fr-no-print">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="mentioned_user_ids" id="frMentionedIds" value="[]">
                    <div class="fr-composer">
                        <div class="fr-mention-popup" id="frMentionPopup"></div>
                        <textarea name="comment" id="frCommentTextarea" class="form-control form-control-sm" rows="2" placeholder="Write a comment or type @ to mention a teammate..." autocomplete="off"></textarea>
                        <div id="frCommentFilePreview" class="fr-cmt-files-bar" style="display:none;"></div>
                        <input type="file" name="comment_attachments[]" id="frCommentFileInput" class="d-none" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.gif,.doc,.docx,.xls,.xlsx,.csv,.txt,.ppt,.pptx,.zip">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                            <button type="button" id="btnFrAttachComment" class="btn btn-sm btn-light border text-dark py-1 px-2" style="font-size:12px;" title="Attach file(s) to comment">
                                <i class="fa-solid fa-paperclip text-success me-1"></i>Attach File
                            </button>
                            <button type="submit" class="btn btn-success btn-sm fw-semibold px-3"><i class="fa-solid fa-paper-plane me-1"></i> Post Comment</button>
                        </div>
                    </div>
                </form>

                <!-- Quick Filter Chips (No-Reload) -->
                <div class="fr-tl-filters fr-no-print">
                    <button type="button" class="fr-tl-chip active" data-tl-filter="all">All (<?= $tlCounts['all'] ?>)</button>
                    <button type="button" class="fr-tl-chip" data-tl-filter="comments">Comments (<?= $tlCounts['comments'] ?>)</button>
                </div>

                <!-- Timeline -->
                <?php
                $renderMentionsHtml = static function (string $text, array $mentionsList = []): string {
                    $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
                    if (!empty($mentionsList)) {
                        $names = array_filter(array_map(fn($m) => trim((string)($m['name'] ?? '')), $mentionsList));
                        usort($names, fn($a, $b) => strlen($b) <=> strlen($a));
                        if (!empty($names)) {
                            $alts = implode('|', array_map(fn($n) => preg_quote(htmlspecialchars($n, ENT_QUOTES, 'UTF-8'), '/'), $names));
                            $escaped = preg_replace('/@(' . $alts . ')(?=[.,!?]|$|\s)/i', '<span class="fr-mention-tag">@$1</span>', $escaped);
                        }
                    }
                    return $escaped;
                };
                ?>
                <div class="fr-timeline" id="frTimelineList">
                    <?php foreach ($displayLogs as $lg): ?>
                        <?php
                        $act = (string)$lg['action_type'];
                        $payloadArr = !empty($lg['changes_json']) ? json_decode((string)$lg['changes_json'], true) : null;
                        $lm = $logMetaMap[$act] ?? ['label' => ucwords(str_replace('_', ' ', $act)), 'icon' => 'fa-circle-info', 'bg' => '#f1f5f9', 'color' => '#475569', 'cat' => 'system'];
                        $isCommentBubble = ($act === 'comment');
                        $isDangerBubble  = in_array($act, ['changes_requested', 'rejected', 'uat_gap_reported'], true);
                        $cleanComment    = !empty($lg['comment']) ? $prettifyLogText((string)$lg['comment']) : '';
                        $actorName       = trim((string)($lg['actor_name'] ?? 'System'));
                        $actorParts      = preg_split('/\s+/', $actorName);
                        $actorInitials   = strtoupper(substr($actorParts[0] ?? 'S', 0, 1) . (isset($actorParts[1]) ? substr($actorParts[1], 0, 1) : ''));
                        $actorPhoto      = $lg['actor_photo'] ?? null;
                        $avColor         = $avatarPalette[((int)($lg['actor_user_id'] ?? 0) ?: crc32($actorName)) % count($avatarPalette)];
                        $commentMentions = ($isCommentBubble && is_array($payloadArr) && !empty($payloadArr['mentions'])) ? $payloadArr['mentions'] : [];
                        $commentAtts     = ($isCommentBubble && is_array($payloadArr) && !empty($payloadArr['attachments'])) ? $payloadArr['attachments'] : [];
                        ?>
                        <div class="fr-timeline-item" data-tl-cat="<?= htmlspecialchars($lm['cat']) ?>">
                            <div class="fr-tl-avatar-wrap" title="<?= htmlspecialchars($actorName) ?>">
                                <?php if (!empty($actorPhoto)): ?>
                                    <img src="<?= htmlspecialchars($actorPhoto) ?>" alt="<?= htmlspecialchars($actorName) ?>" class="fr-tl-avatar">
                                <?php else: ?>
                                    <span class="fr-tl-avatar" style="background: <?= $avColor['bg'] ?>; color: <?= $avColor['color'] ?>; border-color: <?= $avColor['border'] ?>;"><?= htmlspecialchars($actorInitials) ?></span>
                                <?php endif; ?>
                                <span class="fr-tl-action-pin" style="background: <?= $lm['bg'] ?>; color: <?= $lm['color'] ?>;">
                                    <i class="fa-solid <?= $lm['icon'] ?>"></i>
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-wrap align-items-center" style="font-size:13px;">
                                    <strong class="text-dark"><?= htmlspecialchars($actorName) ?></strong>
                                    <span class="fr-tl-badge" style="background: <?= $lm['bg'] ?>; color: <?= $lm['color'] ?>;">
                                        <?= htmlspecialchars($lm['label']) ?>
                                    </span>
                                </div>
                                <span class="text-muted" style="font-size:11.5px;">
                                    <i class="fa-regular fa-clock me-1"></i><?= date('d M Y, h:i A', strtotime($lg['created_at'])) ?>
                                </span>
                            </div>

                            <?php if ($cleanComment !== '' || !empty($commentAtts)): ?>
                                <?php if ($isCommentBubble): ?>
                                    <div class="fr-tl-bubble fr-tl-bubble-comment">
                                        <?php if ($cleanComment !== ''): ?>
                                            <div class="fr-tl-comment-text"><?= $renderMentionsHtml($cleanComment, $commentMentions) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($commentAtts)): ?>
                                            <div class="fr-cmt-atts">
                                                <?php foreach ($commentAtts as $ca): ?>
                                                    <?php
                                                    $caId   = (int)($ca['id'] ?? 0);
                                                    $caName = (string)($ca['file_name'] ?? 'File');
                                                    $caMime = (string)($ca['file_type'] ?? '');
                                                    $caSize = (int)($ca['file_size'] ?? 0);
                                                    $caUrl  = $baseUrl . '/feature-requisitions/attachment/' . $caId;
                                                    $isImg  = str_starts_with($caMime, 'image/') || preg_match('/\.(png|jpe?g|gif|webp)$/i', $caName);
                                                    ?>
                                                    <?php if ($isImg): ?>
                                                        <a href="<?= htmlspecialchars($caUrl) ?>" target="_blank" class="fr-cmt-att-img" title="<?= htmlspecialchars($caName) ?>">
                                                            <img src="<?= htmlspecialchars($caUrl) ?>" alt="<?= htmlspecialchars($caName) ?>">
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="<?= htmlspecialchars($caUrl) ?>" target="_blank" class="fr-cmt-att-doc">
                                                            <i class="fa-regular fa-file-lines text-primary"></i>
                                                            <span><?= htmlspecialchars($caName) ?></span>
                                                            <span class="text-muted" style="font-size:11px;">(<?= $formatBytes($caSize) ?>)</span>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($isDangerBubble): ?>
                                    <div class="fr-tl-bubble fr-tl-bubble-danger"><?= htmlspecialchars($cleanComment) ?></div>
                                <?php else: ?>
                                    <div class="fr-tl-sys-text"><?= htmlspecialchars($cleanComment) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($act === 'edited' && is_array($payloadArr) && !empty($payloadArr)): ?>
                                <table class="fr-diff-table">
                                    <thead>
                                        <tr class="table-light">
                                            <th style="width:22%;">Field</th>
                                            <th style="width:39%;">Before</th>
                                            <th style="width:39%;">After</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($payloadArr as $dField => $dVals): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= htmlspecialchars(FeatureRequisition::EDITABLE_FIELDS[$dField] ?? $dField) ?></td>
                                                <td class="fr-diff-old"><?= nl2br(htmlspecialchars($formatDiffValue($dField, (string)($dVals['old'] ?? '')))) ?></td>
                                                <td class="fr-diff-new"><?= nl2br(htmlspecialchars($formatDiffValue($dField, (string)($dVals['new'] ?? '')))) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDEBAR COLUMN -->
        <div class="col-lg-4">
            <!-- Approval & Review Chain -->
            <div class="fr-box">
                <div class="fr-box-title">
                    <span><i class="fa-solid fa-diagram-project text-success me-1"></i> Approval &amp; Review Chain</span>
                    <?php if (!empty($permissions['can_manage_stakeholders'])): ?>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 fr-no-print" data-bs-toggle="modal" data-bs-target="#frStakeholderModal">
                            <i class="fa-solid fa-user-plus me-1"></i> Manage
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Approvers -->
                <?php
                $chainMeta = static function (string $st): array {
                    return match ($st) {
                        'approved'          => ['label' => 'Approved',          'icon' => 'fa-check',     'bg' => '#dcfce7', 'color' => '#15803d', 'border' => '#bbf7d0'],
                        'reviewed'          => ['label' => 'Reviewed',          'icon' => 'fa-eye',       'bg' => '#e0f2fe', 'color' => '#0369a1', 'border' => '#bae6fd'],
                        'changes_requested' => ['label' => 'Changes Requested', 'icon' => 'fa-pen-ruler', 'bg' => '#fee2e2', 'color' => '#b91c1c', 'border' => '#fecaca'],
                        'rejected'          => ['label' => 'Rejected',          'icon' => 'fa-xmark',     'bg' => '#fee2e2', 'color' => '#b91c1c', 'border' => '#fecaca'],
                        default             => ['label' => 'Pending',           'icon' => 'fa-clock',     'bg' => '#fef3c7', 'color' => '#b45309', 'border' => '#fde68a'],
                    };
                };
                ?>
                <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.35px;">Approvers</div>
                <?php if (empty($approversList)): ?>
                    <div class="small text-muted fst-italic">Auto-bypassed directly to IT &amp; Development.</div>
                <?php else: ?>
                    <div class="fr-chain">
                        <?php foreach ($approversList as $ap): ?>
                            <?php $cm = $chainMeta((string)$ap['status']); ?>
                            <div class="fr-chain-item">
                                <span class="fr-chain-node" style="background: <?= $cm['bg'] ?>; color: <?= $cm['color'] ?>;">
                                    <i class="fa-solid <?= $cm['icon'] ?>"></i>
                                </span>
                                <div class="fr-chain-card">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div style="min-width:0;">
                                            <div class="fw-semibold small text-dark text-truncate"><?= htmlspecialchars($ap['user_name'] ?? 'User') ?></div>
                                            <div class="text-muted" style="font-size:11px;">
                                                <?= htmlspecialchars($stageLabels[$ap['stage']] ?? $ap['stage']) ?><?= $ap['added_by'] !== null ? ' · Invited' : '' ?>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <span class="fr-chain-pill" style="background: <?= $cm['bg'] ?>; color: <?= $cm['color'] ?>; border: 1px solid <?= $cm['border'] ?>;"><?= $cm['label'] ?></span>
                                            <?php if (!empty($permissions['can_manage_stakeholders']) && $ap['status'] === 'pending' && ($ap['added_by'] !== null || !empty($ctx['is_super_admin']))): ?>
                                                <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/stakeholders/remove') ?>" class="fr-no-print">
                                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                                                    <input type="hidden" name="reviewer_row_id" value="<?= (int)$ap['id'] ?>">
                                                    <button type="submit" class="btn btn-xs btn-link text-danger p-0 ms-1" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if (!empty($ap['note'])): ?>
                                        <div class="mt-1 small fst-italic text-dark">"<?= htmlspecialchars($ap['note']) ?>"</div>
                                    <?php endif; ?>
                                    <?php if (!empty($ap['acted_at'])): ?>
                                        <div class="text-muted mt-1" style="font-size:10.5px;">
                                            <i class="fa-regular fa-clock me-1"></i><?= date('d M Y, h:i A', strtotime($ap['acted_at'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Reviewers (only shown when advisory reviewers exist) -->
                <?php if (!empty($advisoryList)): ?>
                    <div class="small fw-bold text-uppercase text-muted mt-3 mb-2" style="font-size:11px;letter-spacing:.35px;">Reviewers</div>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($advisoryList as $rv): ?>
                            <?php $cm = $chainMeta((string)$rv['status']); ?>
                            <div class="fr-chain-card">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div style="min-width:0;">
                                        <div class="fw-semibold small text-dark text-truncate"><?= htmlspecialchars($rv['user_name'] ?? 'User') ?></div>
                                        <div class="text-muted" style="font-size:11px;"><?= htmlspecialchars($stageLabels[$rv['stage']] ?? $rv['stage']) ?> · Comments Only</div>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                        <span class="fr-chain-pill" style="background: <?= $cm['bg'] ?>; color: <?= $cm['color'] ?>; border: 1px solid <?= $cm['border'] ?>;"><?= $cm['label'] ?></span>
                                        <?php if (!empty($permissions['can_manage_stakeholders']) && $rv['status'] === 'pending'): ?>
                                            <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/stakeholders/remove') ?>" class="fr-no-print">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                                                <input type="hidden" name="reviewer_row_id" value="<?= (int)$rv['id'] ?>">
                                                <button type="submit" class="btn btn-xs btn-link text-danger p-0 ms-1" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (!empty($rv['note'])): ?>
                                    <div class="mt-1 small fst-italic text-dark">"<?= htmlspecialchars($rv['note']) ?>"</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Record Summary Card -->
            <div class="fr-box">
                <div class="fr-box-title"><span><i class="fa-solid fa-circle-info text-success me-1"></i> Record Details</span></div>
                <table class="table table-sm table-borderless small mb-0">
                    <tr><td class="text-muted">Code</td><td class="fw-bold text-end"><?= htmlspecialchars($req['req_code']) ?></td></tr>
                    <tr><td class="text-muted">Requester</td><td class="fw-semibold text-end"><?= htmlspecialchars($req['requester_name'] ?? '—') ?></td></tr>
                    <tr><td class="text-muted">Department</td><td class="text-end"><?= htmlspecialchars($req['department_name'] ?? '—') ?></td></tr>
                    <tr><td class="text-muted">Created</td><td class="text-end"><?= date('d M Y', strtotime($req['created_at'])) ?></td></tr>
                    <tr><td class="text-muted">Last Updated</td><td class="text-end"><?= date('d M Y, h:i A', strtotime($req['updated_at'])) ?></td></tr>
                    <?php if (!empty($req['uat_signed_off_at'])): ?>
                        <tr><td class="text-muted">HOD UAT Sign-Off</td><td class="text-success fw-semibold text-end"><?= htmlspecialchars($req['uat_signed_off_name'] ?? '') ?><br><?= date('d M Y', strtotime($req['uat_signed_off_at'])) ?></td></tr>
                    <?php endif; ?>
                </table>

                <?php if (!empty($permissions['can_cancel'])): ?>
                    <hr class="my-2">
                    <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/status') ?>" data-confirm="Withdraw and cancel this feature requisition?" class="fr-no-print">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="target_status" value="cancelled">
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="fa-solid fa-trash-can me-1"></i> Withdraw / Cancel Request</button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Supporting Attachments -->
            <div class="fr-box">
                <div class="fr-box-title">
                    <span><i class="fa-solid fa-paperclip text-success me-1"></i> Supporting Attachments (<?= count($attachments) ?>)</span>
                </div>
                <?php if (!empty($attachments)): ?>
                    <div class="list-group list-group-flush mb-3">
                        <?php foreach ($attachments as $att): ?>
                            <div class="list-group-item px-0 py-2 d-flex align-items-start justify-content-between gap-2">
                                <div class="flex-grow-1" style="min-width:0;">
                                    <div class="d-flex align-items-center gap-1" style="min-width:0;">
                                        <i class="fa-regular fa-file-lines text-primary flex-shrink-0"></i>
                                        <span class="fw-semibold small text-dark text-truncate" title="<?= htmlspecialchars($att['file_name']) ?>">
                                            <?= htmlspecialchars($att['file_name']) ?>
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1 text-muted" style="font-size:11px;">
                                        <span><?= $formatBytes((int)$att['file_size']) ?></span>
                                        <span>· <?= htmlspecialchars($att['uploader_name'] ?? 'User') ?></span>
                                    </div>
                                    <div class="text-muted" style="font-size:10.5px;">
                                        <?= date('d M Y, h:i A', strtotime($att['created_at'])) ?>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0 fr-no-print">
                                    <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions/attachment/' . (int)$att['id']) ?>" target="_blank" class="fr-att-btn fr-att-btn-view" title="View"><i class="fa-regular fa-eye"></i></a>
                                    <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions/attachment/' . (int)$att['id'] . '?download=1') ?>" class="fr-att-btn fr-att-btn-dl" title="Download"><i class="fa-solid fa-download"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="small text-muted mb-2">No attachments uploaded yet.</p>
                <?php endif; ?>

                <?php if (!in_array($status, ['closed', 'rejected', 'cancelled'], true)): ?>
                    <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/upload') ?>" enctype="multipart/form-data" class="d-flex flex-column gap-2 fr-no-print">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="stage_label" value="<?= htmlspecialchars($status) ?>">
                        <input type="file" name="attachments[]" class="form-control form-control-sm" multiple required accept=".pdf,.png,.jpg,.jpeg,.webp,.gif,.doc,.docx,.xls,.xlsx,.csv,.txt,.ppt,.pptx,.zip">
                        <button type="submit" class="btn btn-sm btn-outline-success w-100"><i class="fa-solid fa-upload me-1"></i> Upload</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Template for adding IT Assignment Row -->
<?php if (!empty($permissions['can_it_triage'])): ?>
<template id="frItAssignRowTpl">
    <div class="row g-1 align-items-center fr-assign-row bg-white p-2 border rounded-2">
        <div class="col-md-4">
            <select name="assign_user_ids[]" class="form-select form-select-sm" required>
                <option value="">Select IT Member...</option>
                <?php foreach ($itStaff as $staff): ?>
                    <option value="<?= (int)$staff['id'] ?>"><?= htmlspecialchars($staff['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="assign_roles[]" class="form-select form-select-sm">
                <?php foreach (FeatureRequisition::ASSIGNMENT_ROLES as $rk => $rl): ?>
                    <option value="<?= $rk ?>"><?= htmlspecialchars($rl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <input type="hidden" name="assign_statuses[]" value="assigned">
            <input type="text" name="assign_notes[]" class="form-control form-control-sm" placeholder="Instructions...">
        </div>
        <div class="col-md-1 text-end">
            <button type="button" class="btn btn-sm btn-outline-danger fr-remove-assign"><i class="fa-solid fa-xmark"></i></button>
        </div>
    </div>
</template>
<?php endif; ?>

<!-- Inline Edit Modal (Approvers, HOD, IT HOD, Creator only — never Advisory Reviewers) -->
<?php if (!empty($permissions['can_edit_fields'])): ?>
<div class="modal fade" id="frInlineEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/edit-fields') ?>" class="modal-content">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Requisition Fields (Diff Logged)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small mb-3">
                    <div><i class="fa-solid fa-clock-rotate-left me-1"></i> Every modified field is automatically recorded with exact Before/After values in the Activity Timeline.</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Feature Title</label>
                        <input type="text" name="title" value="<?= htmlspecialchars($req['title']) ?>" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Target ERP Module</label>
                        <select name="target_module" class="form-select form-select-sm" required>
                            <?php foreach (FeatureRequisition::TARGET_MODULES as $tm): ?>
                                <option value="<?= htmlspecialchars($tm) ?>" <?= $req['target_module'] === $tm ? 'selected' : '' ?>><?= htmlspecialchars($tm) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Request Type</label>
                        <select name="request_type" class="form-select form-select-sm">
                            <?php foreach (FeatureRequisition::REQUEST_TYPES as $rk => $rl): ?>
                                <option value="<?= $rk ?>" <?= $req['request_type'] === $rk ? 'selected' : '' ?>><?= htmlspecialchars($rl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Priority</label>
                        <select name="priority" class="form-select form-select-sm">
                            <?php foreach (FeatureRequisition::PRIORITIES as $pk => $pl): ?>
                                <option value="<?= $pk ?>" <?= $req['priority'] === $pk ? 'selected' : '' ?>><?= htmlspecialchars($pl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Desired Delivery Date</label>
                        <input type="date" name="desired_date" value="<?= htmlspecialchars($req['desired_date'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Current Pain Point</label>
                        <textarea name="current_pain_point" class="form-control form-control-sm" rows="3" required><?= htmlspecialchars($req['current_pain_point']) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Proposed Solution</label>
                        <textarea name="proposed_solution" class="form-control form-control-sm" rows="4" required><?= htmlspecialchars($req['proposed_solution']) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Revision Note (Optional)</label>
                        <input type="text" name="edit_note" class="form-control form-control-sm" placeholder="Briefly explain why these fields were refined...">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fa-solid fa-save me-1"></i> Save &amp; Log Revision</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Manage Approvers & Reviewers Modal -->
<?php if (!empty($permissions['can_manage_stakeholders'])): ?>
<div class="modal fade" id="frStakeholderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/stakeholders/add') ?>" class="modal-content">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-user-plus text-success me-2"></i>Add Approver or Reviewer</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Select Employee / Management <span class="text-danger">*</span></label>
                    <select name="user_id" id="frModalStakeholderSelect" class="form-select" required>
                        <option value="">Choose person...</option>
                        <?php foreach ($activeUsers as $u): ?>
                            <?php if ((int)$u['id'] === (int)$req['requester_user_id']) continue; ?>
                            <option value="<?= (int)$u['id'] ?>">
                                <?= htmlspecialchars($u['full_name']) ?><?= !empty($u['designation_name']) ? ' (' . htmlspecialchars($u['designation_name']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Stage</label>
                    <select name="stage" class="form-select form-select-sm">
                        <option value="management">Higher Management</option>
                        <option value="cross_dept">Cross-Department</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Participation Capacity</label>
                    <select name="role_type" class="form-select form-select-sm">
                        <option value="approver">Approver</option>
                        <option value="reviewer">Reviewer</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-sm btn-success fw-semibold">Add Stakeholder</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- IT Put On Hold Modal -->
<?php if (!empty($permissions['can_put_on_hold'])): ?>
<div class="modal fade" id="frHoldModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/status') ?>" class="modal-content">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="target_status" value="on_hold">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Put Requisition On Hold</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Reason for Hold <span class="text-danger">*</span></label>
                <textarea name="note" class="form-control form-control-sm" rows="3" required placeholder="Explain dependency, sprint capacity, or waiting factor..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-secondary fw-semibold">Confirm Hold</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- IT Reject Modal -->
<?php if (!empty($permissions['can_it_reject'])): ?>
<div class="modal fade" id="frItRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/' . $reqId . '/status') ?>" class="modal-content">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="target_status" value="rejected">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-danger">Reject Requisition (Technically Unfeasible)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Mandatory Rejection Reason <span class="text-danger">*</span></label>
                <textarea name="note" class="form-control form-control-sm" rows="3" required placeholder="Provide clear technical justification for rejecting this requisition..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-danger fw-semibold">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
</div><!-- /#frDetailRoot -->

<?php if (empty($isPartial)): ?>
<?php
$mentionUsersJson = json_encode($mentionUsers ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$page_script = "window.__frMentionUsers = {$mentionUsersJson};\n" . <<<'JS'
$(function() {
    const root = document.getElementById('frDetailRoot');
    if (!root) return;

    const mentionUsers = Array.isArray(window.__frMentionUsers) ? window.__frMentionUsers : [];
    let mentionState = { active: false, startPos: -1, matches: [], selectedIdx: 0 };
    let selectedMentionIds = new Set();
    let commentSelectedFiles = [];

    function escHtml(s) {
        return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function getInitials(name) {
        const parts = String(name || 'U').trim().split(/\s+/);
        return ((parts[0] ? parts[0][0] : 'U') + (parts[1] ? parts[1][0] : '')).toUpperCase();
    }

    function hideMentionPopup() {
        mentionState.active = false;
        const pop = root.querySelector('#frMentionPopup');
        if (pop) { pop.classList.remove('show'); pop.innerHTML = ''; }
    }

    function renderMentionPopup() {
        const pop = root.querySelector('#frMentionPopup');
        if (!pop || !mentionState.matches.length) { hideMentionPopup(); return; }
        pop.innerHTML = mentionState.matches.map(function(u, idx) {
            const avatar = u.photo
                ? '<img src="' + escHtml(u.photo) + '" class="fr-mention-avatar" alt="">'
                : '<span class="fr-mention-avatar">' + escHtml(getInitials(u.name)) + '</span>';
            return '<div class="fr-mention-item' + (idx === mentionState.selectedIdx ? ' selected' : '') + '" data-m-idx="' + idx + '">' +
                avatar +
                '<span class="fw-semibold text-dark">' + escHtml(u.name) + '</span>' +
                '<span class="text-muted ms-auto" style="font-size:11px;">' + escHtml(u.role || '') + '</span>' +
            '</div>';
        }).join('');
        pop.classList.add('show');
    }

    function pickMention(idx) {
        const ta = root.querySelector('#frCommentTextarea');
        const u = mentionState.matches[idx];
        if (!ta || !u) return;
        const val = ta.value;
        const caret = ta.selectionStart || val.length;
        const before = val.slice(0, mentionState.startPos);
        const after = val.slice(caret);
        const inserted = '@' + u.name + ' ';
        ta.value = before + inserted + after;
        const newPos = before.length + inserted.length;
        ta.setSelectionRange(newPos, newPos);
        ta.focus();
        selectedMentionIds.add(u.id);
        const hidden = root.querySelector('#frMentionedIds');
        if (hidden) hidden.value = JSON.stringify(Array.from(selectedMentionIds));
        hideMentionPopup();
    }

    function syncCommentFileInput() {
        const inp = root.querySelector('#frCommentFileInput');
        const bar = root.querySelector('#frCommentFilePreview');
        if (inp && typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            commentSelectedFiles.forEach(f => dt.items.add(f));
            inp.files = dt.files;
        }
        if (!bar) return;
        if (!commentSelectedFiles.length) {
            bar.style.display = 'none';
            bar.innerHTML = '';
            return;
        }
        bar.style.display = 'flex';
        bar.innerHTML = commentSelectedFiles.map(function(f, idx) {
            const kb = f.size >= 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB';
            return '<span class="fr-cmt-file-chip"><i class="fa-regular fa-file text-success"></i>' +
                '<span>' + escHtml(f.name) + ' <small class="text-muted">(' + kb + ')</small></span>' +
                '<button type="button" class="fr-remove-cmt-file" data-f-idx="' + idx + '" title="Remove">&times;</button></span>';
        }).join('');
    }

    // Comment @mention typing & keyboard navigation (delegated on #frDetailRoot)
    $(root).on('input', '#frCommentTextarea', function() {
        const val = this.value;
        const caret = this.selectionStart || 0;
        const textBefore = val.slice(0, caret);
        const match = textBefore.match(/(^|\s)@([^\s@]{0,30})$/);
        if (!match) { hideMentionPopup(); return; }
        const query = match[2].toLowerCase();
        mentionState.startPos = textBefore.lastIndexOf('@');
        mentionState.matches = mentionUsers.filter(u => u.name.toLowerCase().indexOf(query) !== -1).slice(0, 8);
        mentionState.selectedIdx = 0;
        mentionState.active = mentionState.matches.length > 0;
        renderMentionPopup();
    });

    $(root).on('keydown', '#frCommentTextarea', function(e) {
        if (!mentionState.active) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            mentionState.selectedIdx = (mentionState.selectedIdx + 1) % mentionState.matches.length;
            renderMentionPopup();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            mentionState.selectedIdx = (mentionState.selectedIdx - 1 + mentionState.matches.length) % mentionState.matches.length;
            renderMentionPopup();
        } else if (e.key === 'Enter' || e.key === 'Tab') {
            e.preventDefault();
            pickMention(mentionState.selectedIdx);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            hideMentionPopup();
        }
    });

    $(root).on('mousedown', '.fr-mention-item', function(e) {
        e.preventDefault();
        pickMention(parseInt($(this).attr('data-m-idx') || '0', 10));
    });

    $(root).on('click', '#btnFrAttachComment', function() {
        const inp = root.querySelector('#frCommentFileInput');
        if (inp) inp.click();
    });

    $(root).on('change', '#frCommentFileInput', function() {
        const files = Array.from(this.files || []);
        files.forEach(function(f) {
            if (commentSelectedFiles.length < 10) commentSelectedFiles.push(f);
        });
        syncCommentFileInput();
    });

    $(root).on('click', '.fr-remove-cmt-file', function() {
        const idx = parseInt($(this).attr('data-f-idx') || '-1', 10);
        if (idx >= 0) {
            commentSelectedFiles.splice(idx, 1);
            syncCommentFileInput();
        }
    });

    $(root).on('click', function(e) {
        if (!e.target.closest('.fr-composer')) hideMentionPopup();
    });

    function syncSidebarBadge(count) {
        const badge = document.getElementById('frSidebarBadge');
        if (!badge) return;
        const c = parseInt(count || 0, 10);
        badge.textContent = c;
        badge.style.display = c > 0 ? '' : 'none';
    }

    function showToast(icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: 4500, timerProgressBar: true, backdrop: false });
        } else {
            alert(title);
        }
    }

    function closeAllModals() {
        root.querySelectorAll('.modal.show').forEach(function(m) {
            if (typeof bootstrap !== 'undefined') {
                const inst = bootstrap.Modal.getInstance(m);
                if (inst) { inst.hide(); inst.dispose(); }
            }
            m.classList.remove('show');
            m.style.display = 'none';
        });
        document.querySelectorAll('.modal-backdrop').forEach(function(b) { b.remove(); });
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    }

    async function refreshDetailView() {
        const urlObj = new URL(window.location.href);
        urlObj.searchParams.set('partial', '1');
        root.classList.add('fr-loading');
        try {
            const resp = await fetch(urlObj.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!resp.ok) throw new Error('Refresh failed');
            const html = await resp.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newRoot = doc.getElementById('frDetailRoot');
            if (!newRoot) {
                window.location.reload();
                return;
            }
            closeAllModals();
            root.innerHTML = newRoot.innerHTML;
            selectedMentionIds = new Set();
            commentSelectedFiles = [];
            hideMentionPopup();
            initCaseExpanders();
            const badgeCnt = newRoot.getAttribute('data-fr-badge');
            if (badgeCnt !== null) syncSidebarBadge(badgeCnt);
        } catch (err) {
            window.location.reload();
        } finally {
            root.classList.remove('fr-loading');
        }
    }

    function initCaseExpanders() {
        root.querySelectorAll('.fr-case-card').forEach(function(card) {
            const body = card.querySelector('.fr-case-body');
            const btn  = card.querySelector('.fr-case-toggle');
            if (!body || !btn) return;
            body.classList.remove('is-clamped');
            if (body.scrollHeight > 235) {
                body.classList.add('is-clamped');
                btn.style.display = 'inline-flex';
                btn.innerHTML = 'Show more <i class="fa-solid fa-chevron-down ms-1"></i>';
            } else {
                btn.style.display = 'none';
            }
        });
    }
    initCaseExpanders();

    $(root).on('click', '.fr-case-toggle', function() {
        const card = $(this).closest('.fr-case-card');
        const body = card.find('.fr-case-body');
        const isClamped = body.hasClass('is-clamped');
        body.toggleClass('is-clamped', !isClamped);
        $(this).html(isClamped
            ? 'Show less <i class="fa-solid fa-chevron-up ms-1"></i>'
            : 'Show more <i class="fa-solid fa-chevron-down ms-1"></i>');
    });

    // Instant timeline filter chips (delegated on #frDetailRoot)
    $(root).on('click', '.fr-tl-chip', function() {
        const filter = $(this).data('tl-filter');
        $(root).find('.fr-tl-chip').removeClass('active');
        $(this).addClass('active');
        $(root).find('#frTimelineList .fr-timeline-item').each(function() {
            const cat = $(this).data('tl-cat');
            $(this).toggle(filter === 'all' || cat === filter);
        });
    });

    // IT Assignment dynamic row builder (delegated on #frDetailRoot so it survives partial swaps)
    $(root).on('click', '#btnAddItAssignRow', function() {
        const assignWrap = root.querySelector('#frItAssignRows');
        const assignTpl  = root.querySelector('#frItAssignRowTpl');
        if (!assignWrap || !assignTpl) return;
        assignWrap.appendChild(assignTpl.content.cloneNode(true));
    });

    $(root).on('click', '.fr-remove-assign', function(e) {
        e.preventDefault();
        $(this).closest('.fr-assign-row').remove();
    });

    // Auto-submit IT assignment status dropdown without full page reload
    $(root).on('change', '.fr-auto-submit-select', function() {
        const form = this.form;
        if (!form) return;
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            $(form).trigger('submit');
        }
    });

    // Select2 inside Stakeholder modal
    $(root).on('shown.bs.modal', '#frStakeholderModal', function() {
        const sel = $('#frModalStakeholderSelect');
        if ($.fn.select2 && sel.length && !sel.hasClass('select2-hidden-accessible')) {
            sel.select2({
                dropdownParent: $('#frStakeholderModal'),
                width: '100%',
                placeholder: 'Search employee...'
            });
        }
    });

    // Universal No-Reload AJAX handler for ALL POST action forms inside #frDetailRoot
    $(root).on('submit', 'form[method="POST"], form[method="post"]', async function(e) {
        e.preventDefault();
        const form = this;

        // Comment empty check (require text or at least 1 file)
        if (form.id === 'frCommentForm') {
            const cText = (form.querySelector('#frCommentTextarea')?.value || '').trim();
            const cFiles = form.querySelector('#frCommentFileInput')?.files?.length || 0;
            if (cText === '' && cFiles === 0) {
                showToast('warning', 'Please write a comment or attach a file.');
                return;
            }
        }

        // Approval note guard & Reject confirmation
        let confirmMsg = form.getAttribute('data-confirm');
        if (form.id === 'frApprovalForm') {
            const dec = $('#frApprovalDecision').val();
            const note = ($('#frApprovalNote').val() || '').trim();
            if ((dec === 'changes_requested' || dec === 'rejected') && note === '') {
                showToast('warning', 'Please enter a reason/note when requesting changes or rejecting.');
                $('#frApprovalNote').focus();
                return;
            }
            if (dec === 'rejected') {
                confirmMsg = 'Are you sure you want to reject this feature requisition?';
            }
        }

        // Optional confirmation prompt (e.g. Cancel Request / Reject)
        if (confirmMsg) {
            if (typeof Swal !== 'undefined') {
                const ans = await Swal.fire({
                    title: 'Confirm Action',
                    text: confirmMsg,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Yes, proceed',
                    cancelButtonText: 'Cancel'
                });
                if (!ans.isConfirmed) return;
            } else if (!window.confirm(confirmMsg)) {
                return;
            }
        }

        const btns = $(form).find('button[type="submit"], input[type="submit"]');
        btns.prop('disabled', true);

        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const data = await resp.json();
            if (data && data.status === 'success') {
                closeAllModals();
                showToast('success', data.message || 'Updated successfully.');
                await refreshDetailView();
            } else {
                showToast('error', (data && data.message) ? data.message : 'Action could not be completed.');
                btns.prop('disabled', false);
            }
        } catch (err) {
            showToast('error', 'Network error occurred. Please try again.');
            btns.prop('disabled', false);
        }
    });
});
JS;
?>
<?php endif; ?>
