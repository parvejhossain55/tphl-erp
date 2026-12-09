<?php
$base    = $GLOBALS['base_url'];
$filters = $filters ?? [];
$data    = $data ?? [];
$options = $options ?? [];

$kpis     = $data['kpis'] ?? [];
$bySource = $data['by_source'] ?? [];
$byMethod = $data['by_method'] ?? [];
$rows     = $data['rows'] ?? [];

$qs = http_build_query([
    'period'              => $filters['period'] ?? 'this_month',
    'start_date'          => $filters['start_date'] ?? '',
    'end_date'            => $filters['end_date'] ?? '',
    'project_id'          => $filters['project_id'] ?? 0,
    'source'              => $filters['source'] ?? '',
    'payment_method'      => $filters['payment_method'] ?? '',
    'verification_status' => $filters['verification_status'] ?? '',
]);
require __DIR__ . '/_audit_styles.php';
?>
<div class="audit-wrap">
    <!-- Header -->
    <div class="audit-header">
        <div class="audit-title-group">
            <div class="audit-title-icon"><i class="fa-solid fa-scale-balanced"></i></div>
            <div>
                <h4 class="audit-title">CED vs Accounts Collection Reconciliation</h4>
                <div class="audit-subtitle">
                    Real-time audit of client &amp; management collections, verification gaps, pending handovers &amp; waivers
                    <span class="audit-period-pill"><i class="fa-regular fa-calendar"></i><?= htmlspecialchars($filters['period_label'] ?? '') ?></span>
                </div>
            </div>
        </div>
        <div class="audit-actions">
            <a href="<?= $base ?>/audit-collection-report/print?<?= htmlspecialchars($qs) ?>" target="_blank" class="audit-btn audit-btn-outline">
                <i class="fa-solid fa-print"></i>Print / PDF
            </a>
            <a href="<?= $base ?>/audit-collection-report/export?<?= htmlspecialchars($qs) ?>" class="audit-btn audit-btn-primary">
                <i class="fa-solid fa-file-excel"></i>Export Excel (.xls)
            </a>
        </div>
    </div>

    <!-- Compact Filter Bar -->
    <div class="audit-filter-card">
        <form method="GET" action="<?= $base ?>/audit-collection-report" class="audit-filter-grid">
            <div class="audit-field">
                <label>Quick Period</label>
                <select name="period" id="colPeriodSelect" onchange="toggleColCustomDates()">
                    <option value="today" <?= ($filters['period'] ?? '') === 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="this_week" <?= ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' ?>>This Week</option>
                    <option value="last_week" <?= ($filters['period'] ?? '') === 'last_week' ? 'selected' : '' ?>>Last Week</option>
                    <option value="this_month" <?= ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' ?>>This Month</option>
                    <option value="last_month" <?= ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                    <option value="custom" <?= ($filters['period'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom Range</option>
                </select>
            </div>
            <div class="audit-field col-date-field">
                <label>Start Date</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
            </div>
            <div class="audit-field col-date-field">
                <label>End Date</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
            </div>
            <div class="audit-field">
                <label>Project</label>
                <select name="project_id">
                    <option value="0">All Projects</option>
                    <?php foreach ($options['projects'] ?? [] as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= (int)($filters['project_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="audit-field">
                <label>Source</label>
                <select name="source">
                    <option value="">All Sources</option>
                    <?php foreach (['CED', 'Accounts', 'Sales / Other'] as $src): ?>
                        <option value="<?= $src ?>" <?= ($filters['source'] ?? '') === $src ? 'selected' : '' ?>><?= $src ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="audit-field">
                <label>Verification</label>
                <select name="verification_status">
                    <option value="">All Statuses</option>
                    <option value="verified" <?= ($filters['verification_status'] ?? '') === 'verified' ? 'selected' : '' ?>>Verified</option>
                    <option value="pending" <?= ($filters['verification_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
                    <option value="rejected" <?= ($filters['verification_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    <option value="trashed" <?= ($filters['verification_status'] ?? '') === 'trashed' ? 'selected' : '' ?>>Trashed / Deleted</option>
                </select>
            </div>
            <div class="audit-field">
                <label>Method</label>
                <select name="payment_method">
                    <option value="">All Methods</option>
                    <?php foreach (['cash' => 'Cash', 'bank' => 'Bank', 'cheque' => 'Cheque', 'online' => 'Online'] as $mk => $ml): ?>
                        <option value="<?= $mk ?>" <?= strtolower($filters['payment_method'] ?? '') === $mk ? 'selected' : '' ?>><?= $ml ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="audit-filter-btns">
                <button type="submit" class="audit-btn audit-btn-primary" style="flex:1;"><i class="fa-solid fa-filter"></i>Apply</button>
                <a href="<?= $base ?>/audit-collection-report" class="audit-btn audit-btn-outline" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- 4 KPI Cards — Guaranteed Single Row -->
    <div class="audit-kpi-grid">
        <div class="audit-kpi-card green">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Net Verified Cash-In</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-circle-check"></i></span>
            </div>
            <div class="audit-kpi-val text-green">৳<?= number_format((float)($kpis['net_verified_cashin'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub">Client: ৳<?= number_format((float)($kpis['verified_total'] ?? 0), 0) ?> + Mgmt: ৳<?= number_format((float)($kpis['mgmt_cashin_total'] ?? 0), 0) ?></div>
        </div>
        <div class="audit-kpi-card amber">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Pending Verification</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-hourglass-half"></i></span>
            </div>
            <div class="audit-kpi-val text-amber">৳<?= number_format((float)($kpis['pending_total'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub"><?= (int)($kpis['pending_count'] ?? 0) ?> unverified · Handover: <?= (int)($kpis['handover_pending_cnt'] ?? 0) ?></div>
        </div>
        <div class="audit-kpi-card red">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Rejected &amp; Trashed</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-ban"></i></span>
            </div>
            <div class="audit-kpi-val text-red">৳<?= number_format((float)(($kpis['rejected_total'] ?? 0) + ($kpis['trashed_total'] ?? 0)), 2) ?></div>
            <div class="audit-kpi-sub">Rejected: <?= (int)($kpis['rejected_count'] ?? 0) ?> · Trashed: <?= (int)($kpis['trashed_count'] ?? 0) ?></div>
        </div>
        <div class="audit-kpi-card cyan">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Discounts &amp; Waivers</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-tags"></i></span>
            </div>
            <div class="audit-kpi-val text-cyan">৳<?= number_format((float)($kpis['discounts_waivers'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub">Bulk EMI discounts + penalty waivers</div>
        </div>
    </div>

    <!-- Balanced 60/40 Split Matrix -->
    <div class="audit-split-grid ratio-60-40">
        <div class="audit-panel">
            <div class="audit-panel-hdr">
                <h5 class="audit-panel-title"><i class="fa-solid fa-code-compare text-success"></i> Source Reconciliation Matrix (CED vs Accounts vs Sales)</h5>
            </div>
            <div class="audit-table-wrap">
                <table class="audit-table">
                    <thead>
                        <tr><th>Source</th><th class="audit-ctr">Entries</th><th class="audit-num">Total Entered</th><th class="audit-num">Verified</th><th class="audit-num">Pending</th><th class="audit-num">Rejected</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bySource)): ?>
                            <tr><td colspan="6" class="audit-ctr" style="padding:22px; color:#64748b;">No collection entries in this period.</td></tr>
                        <?php else: foreach ($bySource as $s): ?>
                            <tr>
                                <td style="font-weight:700;"><?= htmlspecialchars($s['source']) ?></td>
                                <td class="audit-ctr"><span class="audit-pill slate"><?= (int)$s['count'] ?></span></td>
                                <td class="audit-num" style="font-weight:600;">৳<?= number_format((float)$s['total_entered'], 2) ?></td>
                                <td class="audit-num" style="color:#15803d; font-weight:700;">৳<?= number_format((float)$s['verified_amt'], 2) ?></td>
                                <td class="audit-num" style="color:#b45309; font-weight:600;">৳<?= number_format((float)$s['pending_amt'], 2) ?></td>
                                <td class="audit-num" style="color:#dc2626;">৳<?= number_format((float)$s['rejected_amt'], 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="audit-panel">
            <div class="audit-panel-hdr">
                <h5 class="audit-panel-title"><i class="fa-solid fa-wallet text-primary"></i> Verified Collection by Method</h5>
            </div>
            <div class="audit-table-wrap">
                <table class="audit-table">
                    <thead><tr><th>Payment Method</th><th class="audit-ctr">Count</th><th class="audit-num">Verified Amount</th></tr></thead>
                    <tbody>
                        <?php if (empty($byMethod)): ?>
                            <tr><td colspan="3" class="audit-ctr" style="padding:22px; color:#64748b;">No verified payments.</td></tr>
                        <?php else: foreach ($byMethod as $m): ?>
                            <tr>
                                <td style="font-weight:600;"><?= htmlspecialchars($m['method']) ?></td>
                                <td class="audit-ctr"><span class="audit-pill slate"><?= (int)$m['count'] ?></span></td>
                                <td class="audit-num" style="font-weight:700;">৳<?= number_format((float)$m['total'], 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Detailed Collection Audit Trail -->
    <div class="audit-panel">
        <div class="audit-panel-hdr">
            <h5 class="audit-panel-title"><i class="fa-solid fa-list-check text-secondary"></i> Collection Audit Trail <span class="audit-pill slate"><?= count($rows) ?></span></h5>
            <input type="text" id="colSearchInput" class="audit-search" placeholder="Search client, project, ref...">
        </div>
        <div class="audit-table-wrap">
            <table class="audit-table" id="colAuditTable">
                <thead>
                    <tr>
                        <th>Date</th><th>Pay ID</th><th>Source</th><th>Project</th><th>Client</th><th>Type</th><th>Method</th><th class="audit-num">Amount</th><th>Status</th><th>Entered By</th><th>Verified By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="11" class="audit-ctr" style="padding:24px; color:#64748b;">No collection records found.</td></tr>
                    <?php else: foreach (array_slice($rows, 0, 500) as $r):
                        $isTrashed = (int)$r['is_trashed'] === 1;
                        $vs = $r['verification_status'] ?? 'pending';
                        $pill = $isTrashed ? 'dark' : ($vs === 'verified' ? 'green' : ($vs === 'rejected' ? 'red' : 'amber'));
                        $label = $isTrashed ? 'TRASHED' : strtoupper($vs);
                    ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= htmlspecialchars($r['payment_date'] ?? '') ?></td>
                            <td style="font-weight:600;">#<?= (int)$r['id'] ?></td>
                            <td><span class="audit-pill blue"><?= htmlspecialchars($r['collection_source'] ?? '') ?></span></td>
                            <td><?= htmlspecialchars($r['project_name'] ?? '') ?></td>
                            <td style="font-weight:600;"><?= htmlspecialchars($r['client_name'] ?? '') ?></td>
                            <td><?= htmlspecialchars($r['payment_type'] ?? '') ?></td>
                            <td style="text-transform:uppercase; font-size:11.5px;"><?= htmlspecialchars($r['payment_method'] ?? '') ?></td>
                            <td class="audit-num" style="font-weight:700;">৳<?= number_format((float)$r['amount'], 2) ?></td>
                            <td><span class="audit-pill <?= $pill ?>"><?= $label ?></span></td>
                            <td><?= htmlspecialchars($r['entered_by_name'] ?? '') ?></td>
                            <td style="color:#64748b;"><?= htmlspecialchars($r['verified_by_name'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($rows) > 500): ?>
            <div style="padding:8px 14px; background:#f8fafc; text-align:center; font-size:12px; color:#64748b; border-top:1px solid #e2e8f0;">
                Showing first 500 of <?= count($rows) ?> rows. Use <strong>Export Excel</strong> to download the complete dataset.
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
function toggleColCustomDates() {
    var sel = document.getElementById('colPeriodSelect');
    if (!sel) return;
    var sInp = document.querySelector('input[name="start_date"]');
    var eInp = document.querySelector('input[name="end_date"]');
    var today = new Date();
    var fmt = function(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    };
    if (sel.value === 'today') {
        sInp.value = fmt(today); eInp.value = fmt(today);
    } else if (sel.value === 'this_week') {
        var mon = new Date(today); mon.setDate(today.getDate() - ((today.getDay() + 6) % 7));
        sInp.value = fmt(mon); eInp.value = fmt(today);
    } else if (sel.value === 'last_week') {
        var mon = new Date(today); mon.setDate(today.getDate() - ((today.getDay() + 6) % 7) - 7);
        var sun = new Date(mon); sun.setDate(mon.getDate() + 6);
        sInp.value = fmt(mon); eInp.value = fmt(sun);
    } else if (sel.value === 'this_month') {
        sInp.value = fmt(new Date(today.getFullYear(), today.getMonth(), 1));
        eInp.value = fmt(new Date(today.getFullYear(), today.getMonth() + 1, 0));
    } else if (sel.value === 'last_month') {
        sInp.value = fmt(new Date(today.getFullYear(), today.getMonth() - 1, 1));
        eInp.value = fmt(new Date(today.getFullYear(), today.getMonth(), 0));
    }
}
document.querySelectorAll('.col-date-field input').forEach(function(inp) {
    inp.addEventListener('change', function() {
        var sel = document.getElementById('colPeriodSelect');
        if (sel) sel.value = 'custom';
    });
});
document.getElementById('colSearchInput')?.addEventListener('input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('#colAuditTable tbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
    });
});
</script>
