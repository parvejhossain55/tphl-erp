<?php
$base = $GLOBALS['base_url'];
$filters = $filters ?? [];
$data    = $data ?? [];
$options = $options ?? [];

$summary   = $data['summary'] ?? [];
$byDept    = $data['by_department'] ?? [];
$byStream  = $data['by_stream'] ?? [];
$byProject = $data['by_project'] ?? [];
$rows      = $data['rows'] ?? [];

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
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-building-columns text-primary me-2"></i>Department-Wise Cashout Audit Report
            </h4>
            <p class="text-muted small mb-0">
                Real-time unified cashout across all departments, projects &amp; payment streams —
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= htmlspecialchars($filters['period_label'] ?? '') ?></span>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $base ?>/audit-dept-cashout/print?<?= htmlspecialchars($qs) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-print me-1"></i>Print / PDF
            </a>
            <a href="<?= $base ?>/audit-dept-cashout/export?<?= htmlspecialchars($qs) ?>" class="btn btn-success btn-sm">
                <i class="fa-solid fa-file-excel me-1"></i>Export Excel (.xls)
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="<?= $base ?>/audit-dept-cashout" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Quick Period</label>
                    <select name="period" id="auditPeriodSelect" class="form-select form-select-sm" onchange="toggleAuditCustomDates()">
                        <option value="today" <?= ($filters['period'] ?? '') === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="this_week" <?= ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' ?>>This Week</option>
                        <option value="last_week" <?= ($filters['period'] ?? '') === 'last_week' ? 'selected' : '' ?>>Last Week</option>
                        <option value="this_month" <?= ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' ?>>This Month</option>
                        <option value="last_month" <?= ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                        <option value="custom" <?= ($filters['period'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom Range</option>
                    </select>
                </div>
                <div class="col-md-2 custom-date-field">
                    <label class="form-label small fw-semibold">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
                </div>
                <div class="col-md-2 custom-date-field">
                    <label class="form-label small fw-semibold">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Department</label>
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="0">All Departments</option>
                        <?php foreach ($options['departments'] ?? [] as $d): ?>
                            <option value="<?= (int)$d['id'] ?>" <?= (int)($filters['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
                    <label class="form-label small fw-semibold">Cashout Stream</label>
                    <select name="stream" class="form-select form-select-sm">
                        <option value="">All Streams</option>
                        <?php foreach ($options['streams'] ?? [] as $k => $lbl): ?>
                            <option value="<?= htmlspecialchars($k) ?>" <?= ($filters['stream'] ?? '') === $k ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lbl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Branch</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="0">All Branches</option>
                        <?php foreach ($options['branches'] ?? [] as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= (int)($filters['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b['name']) ?>
                            </option>
                        <?php endforeach; ?>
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
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="fa-solid fa-filter me-1"></i>Apply
                    </button>
                    <a href="<?= $base ?>/audit-dept-cashout" class="btn btn-outline-secondary btn-sm" title="Reset">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Total Paid Cashout</div>
                    <div class="fs-4 fw-bold text-danger mt-1">৳<?= number_format((float)($summary['total_paid'] ?? 0), 2) ?></div>
                    <div class="small text-muted"><?= number_format((int)($summary['total_count'] ?? 0)) ?> transactions</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Top Spending Dept</div>
                    <div class="fs-5 fw-bold text-dark mt-1 text-truncate"><?= htmlspecialchars($summary['top_department'] ?? 'N/A') ?></div>
                    <div class="small text-primary fw-semibold">৳<?= number_format((float)($summary['top_dept_amount'] ?? 0), 2) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Largest Cost Stream</div>
                    <div class="fs-5 fw-bold text-dark mt-1 text-truncate"><?= htmlspecialchars($summary['top_stream'] ?? 'N/A') ?></div>
                    <div class="small text-muted"><?= (int)($summary['dept_count'] ?? 0) ?> active departments</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">QC Audited Txns</div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= number_format((int)($summary['audited_count'] ?? 0)) ?></div>
                    <div class="small text-muted">of <?= number_format((int)($summary['total_count'] ?? 0)) ?> total paid items</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Breakdown Tables -->
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 fw-bold">
                    <i class="fa-solid fa-sitemap text-primary me-1"></i> Department-Wise Breakdown
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Department</th>
                                    <th class="text-center">Txns</th>
                                    <th class="text-end">Paid (BDT)</th>
                                    <th class="text-end">Share</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $grand = max(1, (float)($summary['total_paid'] ?? 0)); ?>
                                <?php if (empty($byDept)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">No cashout records in this period.</td></tr>
                                <?php else: foreach ($byDept as $d): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($d['department_name']) ?></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$d['count'] ?></span></td>
                                        <td class="text-end fw-bold">৳<?= number_format((float)$d['total_paid'], 2) ?></td>
                                        <td class="text-end text-muted small"><?= number_format(($d['total_paid'] / $grand) * 100, 1) ?>%</td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 fw-bold">
                    <i class="fa-solid fa-layer-group text-warning me-1"></i> Stream / Category Breakdown
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Cashout Stream</th>
                                    <th class="text-center">Txns</th>
                                    <th class="text-end">Paid (BDT)</th>
                                    <th class="text-end">Share</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($byStream)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">No data found.</td></tr>
                                <?php else: foreach ($byStream as $s): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($s['stream_label']) ?></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$s['count'] ?></span></td>
                                        <td class="text-end fw-bold">৳<?= number_format((float)$s['total_paid'], 2) ?></td>
                                        <td class="text-end text-muted small"><?= number_format(($s['total_paid'] / $grand) * 100, 1) ?>%</td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Ledger -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="fa-solid fa-table-list text-secondary me-1"></i> Detailed Cashout Audit Ledger</span>
            <input type="text" id="cashoutSearchInput" class="form-control form-control-sm" style="max-width:260px;" placeholder="Quick search ref, dept, project...">
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0" id="deptCashoutTable">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Ref</th>
                            <th>Stream</th>
                            <th>Department</th>
                            <th>Project</th>
                            <th>Requester</th>
                            <th>Description</th>
                            <th>Method</th>
                            <th class="text-end">Paid (BDT)</th>
                            <th class="text-center">QC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="10" class="text-center text-muted py-4">No transactions match the selected filters.</td></tr>
                        <?php else: foreach (array_slice($rows, 0, 500) as $r): ?>
                            <tr>
                                <td class="text-nowrap small"><?= htmlspecialchars($r['txn_date'] ?? '') ?></td>
                                <td class="fw-semibold small text-nowrap"><?= htmlspecialchars($r['ref_no'] ?? '') ?></td>
                                <td><span class="badge bg-secondary-subtle text-dark"><?= htmlspecialchars($r['stream_label'] ?? '') ?></span></td>
                                <td class="small fw-semibold"><?= htmlspecialchars($r['department_name'] ?? '') ?></td>
                                <td class="small"><?= htmlspecialchars($r['project_name'] ?? '') ?></td>
                                <td class="small"><?= htmlspecialchars($r['requester_name'] ?? '') ?></td>
                                <td class="small text-muted" style="max-width:240px;"><?= htmlspecialchars($r['description'] ?? '') ?></td>
                                <td class="small text-uppercase"><?= htmlspecialchars($r['payment_method'] ?? '') ?></td>
                                <td class="text-end fw-bold text-nowrap">৳<?= number_format((float)$r['paid_amount'], 2) ?></td>
                                <td class="text-center">
                                    <?php if (!empty($r['qc_audited'])): ?>
                                        <span class="badge bg-success-subtle text-success"><i class="fa-solid fa-check"></i></span>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($rows) > 500): ?>
                <div class="p-2 bg-light text-center small text-muted">
                    Showing first 500 of <?= count($rows) ?> transactions. Use <strong>Export Excel</strong> to download all <?= count($rows) ?> rows.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function toggleAuditCustomDates() {
    var sel = document.getElementById('auditPeriodSelect');
    var isCustom = sel && sel.value === 'custom';
    document.querySelectorAll('.custom-date-field input').forEach(function(inp) {
        inp.readOnly = !isCustom;
        inp.style.backgroundColor = isCustom ? '#fff' : '#f8f9fa';
    });
}
toggleAuditCustomDates();

document.getElementById('cashoutSearchInput')?.addEventListener('input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('#deptCashoutTable tbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
    });
});
</script>
