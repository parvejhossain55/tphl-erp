<?php
$base    = $GLOBALS['base_url'];
$filters = $filters ?? [];
$data    = $data ?? [];
$s       = $data['summary'] ?? [];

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
            <div class="audit-title-icon danger"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <div>
                <h4 class="audit-title">Audit Red-Flag &amp; Exception Monitor</h4>
                <div class="audit-subtitle">
                    Real-time risk alerts: Unsettled Advances, Trashed Payments, Force-Verifications, Waivers &amp; Audit Savings
                    <span class="audit-period-pill" style="background:#fef2f2; color:#dc2626; border-color:#fecaca;"><i class="fa-regular fa-calendar"></i><?= htmlspecialchars($filters['period_label'] ?? '') ?></span>
                </div>
            </div>
        </div>
        <div class="audit-actions">
            <a href="<?= $base ?>/audit-red-flags/export?<?= htmlspecialchars($qs) ?>" class="audit-btn audit-btn-danger">
                <i class="fa-solid fa-file-excel"></i>Export Red-Flag Report (.xls)
            </a>
        </div>
    </div>

    <!-- Compact Full-Width Filter Bar -->
    <div class="audit-filter-card">
        <form method="GET" action="<?= $base ?>/audit-red-flags" class="audit-filter-grid cols-4">
            <div class="audit-field">
                <label>Period</label>
                <select name="period">
                    <option value="today" <?= ($filters['period'] ?? '') === 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="this_week" <?= ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' ?>>This Week</option>
                    <option value="last_week" <?= ($filters['period'] ?? '') === 'last_week' ? 'selected' : '' ?>>Last Week</option>
                    <option value="this_month" <?= ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' ?>>This Month</option>
                    <option value="last_month" <?= ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                    <option value="custom" <?= ($filters['period'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom Range</option>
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
                <button type="submit" class="audit-btn audit-btn-primary"><i class="fa-solid fa-filter"></i>Refresh Monitor</button>
                <a href="<?= $base ?>/audit-red-flags" class="audit-btn audit-btn-outline" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- 4 KPI Cards — Guaranteed Single Row -->
    <div class="audit-kpi-grid">
        <div class="audit-kpi-card amber">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Unsettled Advances</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-clock"></i></span>
            </div>
            <div class="audit-kpi-val text-amber">৳<?= number_format((float)($s['unsettled_amount'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub"><?= (int)($s['unsettled_count'] ?? 0) ?> open paid requisitions</div>
        </div>
        <div class="audit-kpi-card red">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Trashed Payments</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-trash-can"></i></span>
            </div>
            <div class="audit-kpi-val text-red">৳<?= number_format((float)($s['trashed_amount'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub"><?= (int)($s['trashed_count'] ?? 0) ?> deleted · <?= (int)($s['force_verify_cnt'] ?? 0) ?> force-verified</div>
        </div>
        <div class="audit-kpi-card cyan">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Waivers &amp; Discounts</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-percent"></i></span>
            </div>
            <div class="audit-kpi-val text-cyan">৳<?= number_format((float)($s['waiver_amount'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub"><?= (int)($s['waiver_count'] ?? 0) ?> payment entries</div>
        </div>
        <div class="audit-kpi-card green">
            <div class="audit-kpi-top">
                <span class="audit-kpi-label">Audit Cost Savings</span>
                <span class="audit-kpi-ico"><i class="fa-solid fa-piggy-bank"></i></span>
            </div>
            <div class="audit-kpi-val text-green">৳<?= number_format((float)($s['savings_amount'] ?? 0), 2) ?></div>
            <div class="audit-kpi-sub"><?= (int)($s['savings_count'] ?? 0) ?> bills reduced by QC</div>
        </div>
    </div>

    <!-- Modern Pill Tabs -->
    <ul class="nav audit-tabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#rfUnsettled">Unsettled Advances <span class="audit-pill amber"><?= (int)($s['unsettled_count'] ?? 0) ?></span></button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rfTrashed">Trashed Payments <span class="audit-pill red"><?= (int)($s['trashed_count'] ?? 0) ?></span></button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rfForce">Force-Verified <span class="audit-pill dark"><?= (int)($s['force_verify_cnt'] ?? 0) ?></span></button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rfWaivers">Waivers &amp; Discounts <span class="audit-pill blue"><?= (int)($s['waiver_count'] ?? 0) ?></span></button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rfSavings">Audit Savings <span class="audit-pill green"><?= (int)($s['savings_count'] ?? 0) ?></span></button></li>
    </ul>

    <div class="tab-content audit-panel">
        <div class="tab-pane fade show active" id="rfUnsettled">
            <div class="audit-table-wrap">
                <table class="audit-table">
                    <thead><tr><th>Ref</th><th>Department</th><th>Requester</th><th>Type / Category</th><th>Paid Date</th><th class="audit-ctr">Days Open</th><th class="audit-num">Paid Amount</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['unsettled_advances'])): ?>
                            <tr><td colspan="7" class="audit-ctr" style="padding:24px; color:#64748b;">All paid fund requisitions are settled.</td></tr>
                        <?php else: foreach ($data['unsettled_advances'] as $u): ?>
                            <tr>
                                <td style="font-weight:600;">FR-<?= (int)$u['id'] ?></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($u['department_name']) ?></td>
                                <td><?= htmlspecialchars($u['requester_name']) ?></td>
                                <td><?= strtoupper(htmlspecialchars($u['requisition_type'])) ?> — <?= htmlspecialchars($u['category']) ?></td>
                                <td style="white-space:nowrap;"><?= htmlspecialchars(substr((string)$u['paid_at'], 0, 10)) ?></td>
                                <td class="audit-ctr"><span class="audit-pill <?= (int)$u['days_open'] > 14 ? 'red' : 'amber' ?>"><?= (int)$u['days_open'] ?> days</span></td>
                                <td class="audit-num" style="font-weight:700;">৳<?= number_format((float)($u['paid_amount'] ?: $u['amount']), 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="rfTrashed">
            <div class="audit-table-wrap">
                <table class="audit-table">
                    <thead><tr><th>Pay ID</th><th>Project</th><th>Client</th><th>Payment Date</th><th>Trashed At</th><th>Trashed By</th><th class="audit-num">Amount</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['trashed_payments'])): ?>
                            <tr><td colspan="7" class="audit-ctr" style="padding:24px; color:#64748b;">No trashed payments in this period.</td></tr>
                        <?php else: foreach ($data['trashed_payments'] as $t): ?>
                            <tr>
                                <td style="font-weight:600;">#<?= (int)$t['id'] ?></td>
                                <td><?= htmlspecialchars($t['project_name']) ?></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($t['client_name']) ?></td>
                                <td><?= htmlspecialchars($t['payment_date']) ?></td>
                                <td><?= htmlspecialchars((string)$t['trashed_at']) ?></td>
                                <td><?= htmlspecialchars($t['trashed_by_name']) ?></td>
                                <td class="audit-num" style="font-weight:700; color:#dc2626;">৳<?= number_format((float)$t['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="rfForce">
            <div class="audit-table-wrap">
                <table class="audit-table">
                    <thead><tr><th>Pay ID</th><th>Project</th><th>Client</th><th>Verified By</th><th>Force Verify Note</th><th class="audit-num">Amount</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['force_verified'])): ?>
                            <tr><td colspan="6" class="audit-ctr" style="padding:24px; color:#64748b;">No force-verified payments in this period.</td></tr>
                        <?php else: foreach ($data['force_verified'] as $f): ?>
                            <tr>
                                <td style="font-weight:600;">#<?= (int)$f['id'] ?></td>
                                <td><?= htmlspecialchars($f['project_name']) ?></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($f['client_name']) ?></td>
                                <td><?= htmlspecialchars($f['verified_by_name']) ?></td>
                                <td style="color:#dc2626;"><?= htmlspecialchars($f['force_verify_note']) ?></td>
                                <td class="audit-num" style="font-weight:700;">৳<?= number_format((float)$f['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="rfWaivers">
            <div class="audit-table-wrap">
                <table class="audit-table">
                    <thead><tr><th>Pay ID</th><th>Project</th><th>Client</th><th class="audit-num">Bulk Discount</th><th class="audit-num">Penalty Waived</th><th>Status</th><th>Approved By</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['waivers'])): ?>
                            <tr><td colspan="7" class="audit-ctr" style="padding:24px; color:#64748b;">No waivers or discounts in this period.</td></tr>
                        <?php else: foreach ($data['waivers'] as $w): ?>
                            <tr>
                                <td style="font-weight:600;">#<?= (int)$w['id'] ?></td>
                                <td><?= htmlspecialchars($w['project_name']) ?></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($w['client_name']) ?></td>
                                <td class="audit-num">৳<?= number_format((float)$w['bulk_emi_discount'], 2) ?></td>
                                <td class="audit-num" style="color:#dc2626; font-weight:600;">৳<?= number_format((float)$w['penalty_waived'], 2) ?></td>
                                <td><span class="audit-pill slate"><?= strtoupper(htmlspecialchars($w['waiver_status'] ?? 'NONE')) ?></span></td>
                                <td><?= htmlspecialchars($w['approved_by_name']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="rfSavings">
            <div class="audit-table-wrap">
                <table class="audit-table">
                    <thead><tr><th>Module</th><th>Ref No</th><th>Audit Date</th><th class="audit-num">Requested</th><th class="audit-num">QC Approved</th><th class="audit-num">Saved</th><th>Audited By</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['audit_savings'])): ?>
                            <tr><td colspan="7" class="audit-ctr" style="padding:24px; color:#64748b;">No QC amount reductions recorded in this period.</td></tr>
                        <?php else: foreach ($data['audit_savings'] as $sv): ?>
                            <tr>
                                <td><span class="audit-pill blue"><?= htmlspecialchars($sv['module_name']) ?></span></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($sv['ref_no']) ?></td>
                                <td><?= htmlspecialchars($sv['audit_date']) ?></td>
                                <td class="audit-num">৳<?= number_format((float)$sv['requested_amount'], 2) ?></td>
                                <td class="audit-num">৳<?= number_format((float)$sv['qc_approved_amount'], 2) ?></td>
                                <td class="audit-num" style="color:#15803d; font-weight:700;">৳<?= number_format((float)$sv['saved_amount'], 2) ?></td>
                                <td><?= htmlspecialchars($sv['audited_by']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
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
