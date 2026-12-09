<?php
$base    = $GLOBALS['base_url'];
$filters = $filters ?? [];
$data    = $data ?? [];
$options = $options ?? [];

$kpis      = $data['kpis'] ?? [];
$bySource  = $data['by_source'] ?? [];
$byProject = $data['by_project'] ?? [];
$byMethod  = $data['by_method'] ?? [];
$rows      = $data['rows'] ?? [];

$qs = http_build_query([
    'period'              => $filters['period'] ?? 'this_month',
    'start_date'          => $filters['start_date'] ?? '',
    'end_date'            => $filters['end_date'] ?? '',
    'project_id'          => $filters['project_id'] ?? 0,
    'source'              => $filters['source'] ?? '',
    'payment_method'      => $filters['payment_method'] ?? '',
    'verification_status' => $filters['verification_status'] ?? '',
]);
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-scale-balanced text-success me-2"></i>CED vs Accounts Collection Reconciliation
            </h4>
            <p class="text-muted small mb-0">
                Real-time audit of client &amp; management collections, verification gaps, pending handovers, discounts &amp; trashed entries —
                <span class="badge bg-success-subtle text-success border border-success-subtle"><?= htmlspecialchars($filters['period_label'] ?? '') ?></span>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $base ?>/audit-collection-report/print?<?= htmlspecialchars($qs) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-print me-1"></i>Print / PDF
            </a>
            <a href="<?= $base ?>/audit-collection-report/export?<?= htmlspecialchars($qs) ?>" class="btn btn-success btn-sm">
                <i class="fa-solid fa-file-excel me-1"></i>Export Excel (.xls)
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="<?= $base ?>/audit-collection-report" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Quick Period</label>
                    <select name="period" id="colPeriodSelect" class="form-select form-select-sm" onchange="toggleColCustomDates()">
                        <option value="today" <?= ($filters['period'] ?? '') === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="this_week" <?= ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' ?>>This Week</option>
                        <option value="last_week" <?= ($filters['period'] ?? '') === 'last_week' ? 'selected' : '' ?>>Last Week</option>
                        <option value="this_month" <?= ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' ?>>This Month</option>
                        <option value="last_month" <?= ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                        <option value="custom" <?= ($filters['period'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom Range</option>
                    </select>
                </div>
                <div class="col-md-2 col-date-field">
                    <label class="form-label small fw-semibold">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
                </div>
                <div class="col-md-2 col-date-field">
                    <label class="form-label small fw-semibold">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Project</label>
                    <select name="project_id" class="form-select form-select-sm">
                        <option value="0">All Projects</option>
                        <?php foreach ($options['projects'] ?? [] as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= (int)($filters['project_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Source</label>
                    <select name="source" class="form-select form-select-sm">
                        <option value="">All Sources</option>
                        <?php foreach (['CED', 'Accounts', 'Sales / Other'] as $src): ?>
                            <option value="<?= $src ?>" <?= ($filters['source'] ?? '') === $src ? 'selected' : '' ?>><?= $src ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Verification Status</label>
                    <select name="verification_status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="verified" <?= ($filters['verification_status'] ?? '') === 'verified' ? 'selected' : '' ?>>Verified</option>
                        <option value="pending" <?= ($filters['verification_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
                        <option value="rejected" <?= ($filters['verification_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="trashed" <?= ($filters['verification_status'] ?? '') === 'trashed' ? 'selected' : '' ?>>Trashed / Deleted</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Method</label>
                    <select name="payment_method" class="form-select form-select-sm">
                        <option value="">All Methods</option>
                        <?php foreach (['cash' => 'Cash', 'bank' => 'Bank', 'cheque' => 'Cheque', 'online' => 'Online'] as $mk => $ml): ?>
                            <option value="<?= $mk ?>" <?= strtolower($filters['payment_method'] ?? '') === $mk ? 'selected' : '' ?>><?= $ml ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-success btn-sm flex-fill"><i class="fa-solid fa-filter me-1"></i>Apply</button>
                    <a href="<?= $base ?>/audit-collection-report" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Net Verified Cash-In</div>
                    <div class="fs-4 fw-bold text-success mt-1">৳<?= number_format((float)($kpis['net_verified_cashin'] ?? 0), 2) ?></div>
                    <div class="small text-muted">Client: ৳<?= number_format((float)($kpis['verified_total'] ?? 0), 0) ?> + Mgmt: ৳<?= number_format((float)($kpis['mgmt_cashin_total'] ?? 0), 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Pending Verification</div>
                    <div class="fs-4 fw-bold text-warning mt-1">৳<?= number_format((float)($kpis['pending_total'] ?? 0), 2) ?></div>
                    <div class="small text-muted"><?= (int)($kpis['pending_count'] ?? 0) ?> unverified | Handover: <?= (int)($kpis['handover_pending_cnt'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Rejected &amp; Trashed</div>
                    <div class="fs-4 fw-bold text-danger mt-1">৳<?= number_format((float)(($kpis['rejected_total'] ?? 0) + ($kpis['trashed_total'] ?? 0)), 2) ?></div>
                    <div class="small text-muted">Rejected: <?= (int)($kpis['rejected_count'] ?? 0) ?> | Trashed: <?= (int)($kpis['trashed_count'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Discounts &amp; Waivers</div>
                    <div class="fs-4 fw-bold text-info mt-1">৳<?= number_format((float)($kpis['discounts_waivers'] ?? 0), 2) ?></div>
                    <div class="small text-muted">Bulk EMI discounts + penalty waivers</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Source & Method Breakdown -->
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 fw-bold">
                    <i class="fa-solid fa-code-compare text-success me-1"></i> Source Reconciliation Matrix (CED vs Accounts vs Sales)
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Source</th>
                                    <th class="text-center">Entries</th>
                                    <th class="text-end">Total Entered</th>
                                    <th class="text-end text-success">Verified</th>
                                    <th class="text-end text-warning">Pending</th>
                                    <th class="text-end text-danger">Rejected</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($bySource)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-3">No collection entries in this period.</td></tr>
                                <?php else: foreach ($bySource as $s): ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($s['source']) ?></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$s['count'] ?></span></td>
                                        <td class="text-end fw-semibold">৳<?= number_format((float)$s['total_entered'], 2) ?></td>
                                        <td class="text-end text-success fw-bold">৳<?= number_format((float)$s['verified_amt'], 2) ?></td>
                                        <td class="text-end text-warning fw-semibold">৳<?= number_format((float)$s['pending_amt'], 2) ?></td>
                                        <td class="text-end text-danger">৳<?= number_format((float)$s['rejected_amt'], 2) ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 fw-bold">
                    <i class="fa-solid fa-wallet text-primary me-1"></i> Verified Collection by Method
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Payment Method</th>
                                <th class="text-center">Count</th>
                                <th class="text-end">Verified Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($byMethod)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-3">No verified payments.</td></tr>
                            <?php else: foreach ($byMethod as $m): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($m['method']) ?></td>
                                    <td class="text-center"><?= (int)$m['count'] ?></td>
                                    <td class="text-end fw-bold">৳<?= number_format((float)$m['total'], 2) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Audit Trail -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="fa-solid fa-list-check text-secondary me-1"></i> Collection Audit Trail</span>
            <input type="text" id="colSearchInput" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search client, project, ref...">
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0" id="colAuditTable">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Pay ID</th>
                            <th>Source</th>
                            <th>Project</th>
                            <th>Client</th>
                            <th>Type</th>
                            <th>Method</th>
                            <th class="text-end">Amount</th>
                            <th>Status</th>
                            <th>Entered By</th>
                            <th>Verified By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="11" class="text-center text-muted py-4">No collection records found.</td></tr>
                        <?php else: foreach (array_slice($rows, 0, 500) as $r):
                            $isTrashed = (int)$r['is_trashed'] === 1;
                            $vs = $r['verification_status'] ?? 'pending';
                            $badge = $isTrashed ? 'bg-dark' : ($vs === 'verified' ? 'bg-success' : ($vs === 'rejected' ? 'bg-danger' : 'bg-warning text-dark'));
                            $label = $isTrashed ? 'TRASHED' : strtoupper($vs);
                        ?>
                            <tr>
                                <td class="small text-nowrap"><?= htmlspecialchars($r['payment_date'] ?? '') ?></td>
                                <td class="small fw-semibold">#<?= (int)$r['id'] ?></td>
                                <td><span class="badge bg-info-subtle text-dark"><?= htmlspecialchars($r['collection_source'] ?? '') ?></span></td>
                                <td class="small"><?= htmlspecialchars($r['project_name'] ?? '') ?></td>
                                <td class="small fw-semibold"><?= htmlspecialchars($r['client_name'] ?? '') ?></td>
                                <td class="small"><?= htmlspecialchars($r['payment_type'] ?? '') ?></td>
                                <td class="small text-uppercase"><?= htmlspecialchars($r['payment_method'] ?? '') ?></td>
                                <td class="text-end fw-bold text-nowrap">৳<?= number_format((float)$r['amount'], 2) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
                                <td class="small"><?= htmlspecialchars($r['entered_by_name'] ?? '') ?></td>
                                <td class="small text-muted"><?= htmlspecialchars($r['verified_by_name'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($rows) > 500): ?>
                <div class="p-2 bg-light text-center small text-muted">
                    Showing first 500 of <?= count($rows) ?> rows. Use <strong>Export Excel</strong> to download the complete dataset.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function toggleColCustomDates() {
    var sel = document.getElementById('colPeriodSelect');
    var isCustom = sel && sel.value === 'custom';
    document.querySelectorAll('.col-date-field input').forEach(function(inp) {
        inp.readOnly = !isCustom;
        inp.style.backgroundColor = isCustom ? '#fff' : '#f8f9fa';
    });
}
toggleColCustomDates();

document.getElementById('colSearchInput')?.addEventListener('input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('#colAuditTable tbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
    });
});
</script>
