<?php
$base    = $GLOBALS['base_url'];
$filters = $filters ?? [];
$pack    = $pack ?? [];

$ck         = $pack['collection']['kpis'] ?? [];
$cs         = $pack['cashout']['summary'] ?? [];
$rf         = $pack['red_flags']['summary'] ?? [];
$byDept     = $pack['cashout']['by_department'] ?? [];
$bySrc      = $pack['collection']['by_source'] ?? [];
$throughput = $pack['throughput'] ?? [];
$netFlow    = (float)($pack['net_cashflow'] ?? 0);
$grand      = max(1, (float)($cs['total_paid'] ?? 0));

$qs = http_build_query([
    'period'     => $filters['period'] ?? 'this_month',
    'start_date' => $filters['start_date'] ?? '',
    'end_date'   => $filters['end_date'] ?? '',
]);
require __DIR__ . '/_audit_styles.php';
?>
<div class="audit-wrap">
    <!-- Header -->
    <div class="audit-header">
        <div class="audit-title-group">
            <div class="audit-title-icon"><i class="fa-solid fa-file-shield"></i></div>
            <div>
                <h4 class="audit-title">Weekly / Monthly Executive Audit Pack</h4>
                <div class="audit-subtitle">
                    Consolidated Collections, Dept-Wise Cashout, Throughput &amp; Red Flags
                    <span class="audit-period-pill"><i class="fa-regular fa-calendar"></i><?= htmlspecialchars($filters['period_label'] ?? '') ?></span>
                </div>
            </div>
        </div>
        <div class="audit-actions">
            <a href="<?= $base ?>/audit-executive-pack/print?<?= htmlspecialchars($qs) ?>" target="_blank" class="audit-btn audit-btn-outline">
                <i class="fa-solid fa-print"></i>Print A4 PDF
            </a>
            <a href="<?= $base ?>/audit-executive-pack/export?<?= htmlspecialchars($qs) ?>" class="audit-btn audit-btn-primary">
                <i class="fa-solid fa-file-excel"></i>Download Excel (.xls)
            </a>
        </div>
    </div>

    <!-- Compact Full-Width Filter Bar -->
    <div class="audit-filter-card">
        <form method="GET" action="<?= $base ?>/audit-executive-pack" class="audit-filter-grid cols-4">
            <div class="audit-field">
                <label>Report Cycle</label>
                <select name="period">
                    <option value="today" <?= ($filters['period'] ?? '') === 'today' ? 'selected' : '' ?>>Daily (Today)</option>
                    <option value="this_week" <?= ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' ?>>Weekly (This Week)</option>
                    <option value="last_week" <?= ($filters['period'] ?? '') === 'last_week' ? 'selected' : '' ?>>Weekly (Last Week)</option>
                    <option value="this_month" <?= ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' ?>>Monthly (This Month)</option>
                    <option value="last_month" <?= ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Monthly (Last Month)</option>
                    <option value="custom" <?= ($filters['period'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom Date Range</option>
                </select>
            </div>
            <div class="audit-field">
                <label>Start Date</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
            </div>
            <div class="audit-field">
                <label>End Date</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
            </div>
            <div class="audit-filter-btns">
                <button type="submit" class="audit-btn audit-btn-primary"><i class="fa-solid fa-arrows-rotate"></i>Generate Pack</button>
                <a href="<?= $base ?>/audit-executive-pack" class="audit-btn audit-btn-outline" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- 4 KPI Cards — Guaranteed Single Row -->
    <div class="audit-kpi-grid">
        <div class="audit-kpi-card green">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Verified Cash-In</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-arrow-trend-up"></i></span>
            </div>
            <div class="audit-kpi-val text-green">৳<?= number_format((float)($ck['net_verified_cashin'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub">Pending verify: ৳<?= number_format((float)($ck['pending_total'] ?? 0), 0) ?></div>
        </div>
        <div class="audit-kpi-card red">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Total Cash-Out</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-arrow-trend-down"></i></span>
            </div>
            <div class="audit-kpi-val text-red">৳<?= number_format((float)($cs['total_paid'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub"><?= number_format((int)($cs['total_count'] ?? 0)) ?> paid disbursements</div>
        </div>
        <div class="audit-kpi-card <?= $netFlow >= 0 ? 'blue' : 'amber' ?>">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Net Cash Flow</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-scale-balanced"></i></span>
            </div>
            <div class="audit-kpi-val <?= $netFlow >= 0 ? 'text-blue' : 'text-red' ?>">৳<?= number_format($netFlow, 2) ?></div>
            <div class="audit-kpi-sub">Cash-In minus Cash-Out</div>
        </div>
        <div class="audit-kpi-card cyan">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Audit Savings &amp; Volume</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-shield-check"></i></span>
            </div>
            <div class="audit-kpi-val text-green">৳<?= number_format((float)($rf['savings_amount'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub"><?= number_format((int)($pack['total_audited'] ?? 0)) ?> items audited in period</div>
        </div>
    </div>

    <!-- Balanced 2-Column Content Grid -->
    <div class="audit-split-grid">
        <!-- Left: Department-Wise Cashout Summary -->
        <div class="audit-panel">
            <div class="audit-panel-hdr">
                <h5 class="audit-panel-title"><i class="fa-solid fa-sitemap text-success"></i> Department-Wise Cashout Summary</h5>
                <span class="audit-pill slate"><?= count($byDept) ?> Departments</span>
            </div>
            <div class="audit-table-wrap scroll-y">
                <table class="audit-table">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th class="audit-ctr">Txns</th>
                            <th class="audit-num">Paid (BDT)</th>
                            <th class="audit-num">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($byDept)): ?>
                            <tr><td colspan="4" class="audit-ctr" style="padding:24px; color:#64748b;">No cashout records in this period.</td></tr>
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

        <!-- Right: Collection Reconciliation + Audit Throughput -->
        <div class="audit-stack">
            <div class="audit-panel">
                <div class="audit-panel-hdr">
                    <h5 class="audit-panel-title"><i class="fa-solid fa-code-compare text-primary"></i> Collection Source Reconciliation</h5>
                    <a href="<?= $base ?>/audit-collection-report?<?= htmlspecialchars($qs) ?>" style="font-size:12px; font-weight:600; text-decoration:none; color:#14532d;">Details &rarr;</a>
                </div>
                <div class="audit-table-wrap">
                    <table class="audit-table">
                        <thead>
                            <tr>
                                <th>Source</th>
                                <th class="audit-num">Verified</th>
                                <th class="audit-num">Pending</th>
                                <th class="audit-num">Rejected</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bySrc)): ?>
                                <tr><td colspan="4" class="audit-ctr" style="padding:18px; color:#64748b;">No collection records in this period.</td></tr>
                            <?php else: foreach ($bySrc as $s): ?>
                                <tr>
                                    <td style="font-weight:600;"><?= htmlspecialchars($s['source']) ?></td>
                                    <td class="audit-num" style="color:#15803d; font-weight:700;">৳<?= number_format((float)$s['verified_amt'], 2) ?></td>
                                    <td class="audit-num" style="color:#b45309;">৳<?= number_format((float)$s['pending_amt'], 2) ?></td>
                                    <td class="audit-num" style="color:#dc2626;">৳<?= number_format((float)$s['rejected_amt'], 2) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="audit-panel">
                <div class="audit-panel-hdr">
                    <h5 class="audit-panel-title"><i class="fa-solid fa-list-check text-info"></i> QC &amp; Internal Audit Throughput</h5>
                    <span class="audit-pill green"><?= (int)($pack['total_audited'] ?? 0) ?> Total Audited</span>
                </div>
                <div class="audit-table-wrap">
                    <table class="audit-table">
                        <thead>
                            <tr>
                                <th>Audited Module</th>
                                <th class="audit-num">Items Audited</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($throughput as $t): ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['module']) ?></td>
                                    <td class="audit-num" style="font-weight:700;"><?= (int)$t['audited_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.audit-filter-card input[type="date"]').forEach(function(inp) {
    inp.addEventListener('change', function() {
        var sel = document.querySelector('.audit-filter-card select[name="period"]');
        if (sel) sel.value = 'custom';
    });
});
</script>
