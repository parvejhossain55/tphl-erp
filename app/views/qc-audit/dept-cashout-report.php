<?php
$base    = $GLOBALS['base_url'];
$filters = $filters ?? [];
$data    = $data ?? [];
$options = $options ?? [];

$summary  = $data['summary'] ?? [];
$byDept   = $data['by_department'] ?? [];
$byStream = $data['by_stream'] ?? [];
$rows     = $data['rows'] ?? [];
$grand    = max(1, (float)($summary['total_paid'] ?? 0));

$qs = http_build_query([
    'period'         => $filters['period'] ?? 'this_month',
    'start_date'     => $filters['start_date'] ?? '',
    'end_date'       => $filters['end_date'] ?? '',
    'department_id'  => $filters['department_id'] ?? 0,
    'project_id'     => $filters['project_id'] ?? 0,
    'branch_id'      => $filters['branch_id'] ?? 0,
    'stream'         => $filters['stream'] ?? '',
    'payment_method' => $filters['payment_method'] ?? '',
]);
require __DIR__ . '/_audit_styles.php';
?>
<div class="audit-wrap">
    <!-- Header -->
    <div class="audit-header">
        <div class="audit-title-group">
            <div class="audit-title-icon info"><i class="fa-solid fa-building-columns"></i></div>
            <div>
                <h4 class="audit-title">Department-Wise Cashout Audit Report</h4>
                <div class="audit-subtitle">
                    Unified real-time cashout across all departments, projects &amp; payment streams
                    <span class="audit-period-pill"><i class="fa-regular fa-calendar"></i><?= htmlspecialchars($filters['period_label'] ?? '') ?></span>
                </div>
            </div>
        </div>
        <div class="audit-actions">
            <a href="<?= $base ?>/audit-dept-cashout/print?<?= htmlspecialchars($qs) ?>" target="_blank" class="audit-btn audit-btn-outline">
                <i class="fa-solid fa-print"></i>Print / PDF
            </a>
            <a href="<?= $base ?>/audit-dept-cashout/export?<?= htmlspecialchars($qs) ?>" class="audit-btn audit-btn-primary">
                <i class="fa-solid fa-file-excel"></i>Export Excel (.xls)
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="audit-filter-card">
        <form method="GET" action="<?= $base ?>/audit-dept-cashout" class="audit-filter-grid">
            <div class="audit-field">
                <label>Quick Period</label>
                <select name="period" id="auditPeriodSelect" onchange="toggleAuditCustomDates()">
                    <option value="today" <?= ($filters['period'] ?? '') === 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="this_week" <?= ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' ?>>This Week</option>
                    <option value="last_week" <?= ($filters['period'] ?? '') === 'last_week' ? 'selected' : '' ?>>Last Week</option>
                    <option value="this_month" <?= ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' ?>>This Month</option>
                    <option value="last_month" <?= ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                    <option value="custom" <?= ($filters['period'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom Range</option>
                </select>
            </div>
            <div class="audit-field custom-date-field">
                <label>Start Date</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
            </div>
            <div class="audit-field custom-date-field">
                <label>End Date</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
            </div>
            <div class="audit-field">
                <label>Department</label>
                <select name="department_id">
                    <option value="0">All Departments</option>
                    <?php foreach ($options['departments'] ?? [] as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= (int)($filters['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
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
                <label>Cashout Stream</label>
                <select name="stream">
                    <option value="">All Streams</option>
                    <?php foreach ($options['streams'] ?? [] as $k => $lbl): ?>
                        <option value="<?= htmlspecialchars($k) ?>" <?= ($filters['stream'] ?? '') === $k ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="audit-field">
                <label>Branch</label>
                <select name="branch_id">
                    <option value="0">All Branches</option>
                    <?php foreach ($options['branches'] ?? [] as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)($filters['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option>
                    <?php endforeach; ?>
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
                <a href="<?= $base ?>/audit-dept-cashout" class="audit-btn audit-btn-outline" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- 4 KPI Cards — Guaranteed Single Row -->
    <div class="audit-kpi-grid">
        <div class="audit-kpi-card red">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Total Paid Cashout</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-money-bill-transfer"></i></span>
            </div>
            <div class="audit-kpi-val text-red">৳<?= number_format((float)($summary['total_paid'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub"><?= number_format((int)($summary['total_count'] ?? 0)) ?> transactions</div>
        </div>
        <div class="audit-kpi-card blue">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Top Spending Dept</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-building-user"></i></span>
            </div>
            <div class="audit-kpi-val"><?= htmlspecialchars($summary['top_department'] ?? 'N/A') ?></div>
            <div class="audit-kpi-sub" style="color:#1d4ed8; font-weight:600;">৳<?= number_format((float)($summary['top_dept_amount'] ?? 0), 2) ?></div>
        </div>
        <div class="audit-kpi-card amber">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Largest Cost Stream</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-layer-group"></i></span>
            </div>
            <div class="audit-kpi-val"><?= htmlspecialchars($summary['top_stream'] ?? 'N/A') ?></div>
            <div class="audit-kpi-sub"><?= (int)($summary['dept_count'] ?? 0) ?> active departments</div>
        </div>
        <div class="audit-kpi-card green">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">QC Audited Txns</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-check-double"></i></span>
            </div>
            <div class="audit-kpi-val text-green"><?= number_format((int)($summary['audited_count'] ?? 0)) ?></div>
            <div class="audit-kpi-sub">of <?= number_format((int)($summary['total_count'] ?? 0)) ?> total paid items</div>
        </div>
    </div>

    <!-- Balanced 2-Column Breakdowns -->
    <div class="audit-split-grid">
        <div class="audit-panel">
            <div class="audit-panel-hdr">
                <h5 class="audit-panel-title"><i class="fa-solid fa-sitemap text-primary"></i> Department-Wise Breakdown</h5>
                <span class="audit-pill slate"><?= count($byDept) ?> Depts</span>
            </div>
            <div class="audit-table-wrap scroll-y">
                <table class="audit-table">
                    <thead><tr><th>Department</th><th class="audit-ctr">Txns</th><th class="audit-num">Paid (BDT)</th><th class="audit-num">Share</th></tr></thead>
                    <tbody>
                        <?php if (empty($byDept)): ?>
                            <tr><td colspan="4" class="audit-ctr" style="padding:22px; color:#64748b;">No cashout records in this period.</td></tr>
                        <?php else: foreach ($byDept as $d): ?>
                            <tr>
                                <td style="font-weight:600;"><?= htmlspecialchars($d['department_name']) ?></td>
                                <td class="audit-ctr"><span class="audit-pill slate"><?= (int)$d['count'] ?></span></td>
                                <td class="audit-num" style="font-weight:700;">৳<?= number_format((float)$d['total_paid'], 2) ?></td>
                                <td class="audit-num" style="color:#64748b;"><?= number_format(($d['total_paid'] / $grand) * 100, 1) ?>%</td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="audit-panel">
            <div class="audit-panel-hdr">
                <h5 class="audit-panel-title"><i class="fa-solid fa-layer-group text-warning"></i> Stream / Category Breakdown</h5>
                <span class="audit-pill slate"><?= count($byStream) ?> Streams</span>
            </div>
            <div class="audit-table-wrap scroll-y">
                <table class="audit-table">
                    <thead><tr><th>Cashout Stream</th><th class="audit-ctr">Txns</th><th class="audit-num">Paid (BDT)</th><th class="audit-num">Share</th></tr></thead>
                    <tbody>
                        <?php if (empty($byStream)): ?>
                            <tr><td colspan="4" class="audit-ctr" style="padding:22px; color:#64748b;">No data found.</td></tr>
                        <?php else: foreach ($byStream as $s): ?>
                            <tr>
                                <td style="font-weight:600;"><?= htmlspecialchars($s['stream_label']) ?></td>
                                <td class="audit-ctr"><span class="audit-pill slate"><?= (int)$s['count'] ?></span></td>
                                <td class="audit-num" style="font-weight:700;">৳<?= number_format((float)$s['total_paid'], 2) ?></td>
                                <td class="audit-num" style="color:#64748b;"><?= number_format(($s['total_paid'] / $grand) * 100, 1) ?>%</td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Detailed Cashout Ledger -->
    <div class="audit-panel">
        <div class="audit-panel-hdr">
            <h5 class="audit-panel-title"><i class="fa-solid fa-table-list text-secondary"></i> Detailed Cashout Audit Ledger <span class="audit-pill slate"><?= count($rows) ?></span></h5>
            <input type="text" id="cashoutSearchInput" class="audit-search" placeholder="Search ref, dept, project, requester...">
        </div>
        <div class="audit-table-wrap">
            <table class="audit-table" id="deptCashoutTable">
                <thead>
                    <tr>
                        <th>Date</th><th>Ref</th><th>Stream</th><th>Department</th><th>Project</th><th>Requester</th><th>Description</th><th>Method</th><th class="audit-num">Paid (BDT)</th><th class="audit-ctr">QC</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="10" class="audit-ctr" style="padding:24px; color:#64748b;">No transactions match the selected filters.</td></tr>
                    <?php else: foreach (array_slice($rows, 0, 500) as $r): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= htmlspecialchars($r['txn_date'] ?? '') ?></td>
                            <td style="font-weight:600; white-space:nowrap;"><?= htmlspecialchars($r['ref_no'] ?? '') ?></td>
                            <td><span class="audit-pill slate"><?= htmlspecialchars($r['stream_label'] ?? '') ?></span></td>
                            <td style="font-weight:600;"><?= htmlspecialchars($r['department_name'] ?? '') ?></td>
                            <td><?= htmlspecialchars($r['project_name'] ?? '') ?></td>
                            <td><?= htmlspecialchars($r['requester_name'] ?? '') ?></td>
                            <td style="color:#475569; max-width:260px;"><?= htmlspecialchars($r['description'] ?? '') ?></td>
                            <td style="text-transform:uppercase; font-size:11.5px;"><?= htmlspecialchars($r['payment_method'] ?? '') ?></td>
                            <td class="audit-num" style="font-weight:700;">৳<?= number_format((float)$r['paid_amount'], 2) ?></td>
                            <td class="audit-ctr">
                                <?php if (!empty($r['qc_audited'])): ?>
                                    <span class="audit-pill green"><i class="fa-solid fa-check"></i></span>
                                <?php else: ?>
                                    <span style="color:#94a3b8;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($rows) > 500): ?>
            <div style="padding:8px 14px; background:#f8fafc; text-align:center; font-size:12px; color:#64748b; border-top:1px solid #e2e8f0;">
                Showing first 500 of <?= count($rows) ?> transactions. Use <strong>Export Excel</strong> to download all <?= count($rows) ?> rows.
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
function toggleAuditCustomDates() {
    var sel = document.getElementById('auditPeriodSelect');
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
document.querySelectorAll('.custom-date-field input').forEach(function(inp) {
    inp.addEventListener('change', function() {
        var sel = document.getElementById('auditPeriodSelect');
        if (sel) sel.value = 'custom';
    });
});
document.getElementById('cashoutSearchInput')?.addEventListener('input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('#deptCashoutTable tbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
    });
});
</script>
