<?php
$base    = $GLOBALS['base_url'];
$filters = $filters ?? [];
$pack    = $pack ?? [];

$ck = $pack['collection']['kpis'] ?? [];
$cs = $pack['cashout']['summary'] ?? [];
$rf = $pack['red_flags']['summary'] ?? [];
$byDept = $pack['cashout']['by_department'] ?? [];
$bySrc  = $pack['collection']['by_source'] ?? [];
$throughput = $pack['throughput'] ?? [];
$netFlow = (float)($pack['net_cashflow'] ?? 0);

$qs = http_build_query([
    'period'     => $filters['period'] ?? 'this_month',
    'start_date' => $filters['start_date'] ?? '',
    'end_date'   => $filters['end_date'] ?? '',
]);
?>
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-file-shield text-primary me-2"></i>Weekly / Monthly Executive Audit Pack
            </h4>
            <p class="text-muted small mb-0">
                One-click consolidated audit report combining Collections, Dept-Wise Cashout, Throughput &amp; Red Flags —
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= htmlspecialchars($filters['period_label'] ?? '') ?></span>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $base ?>/audit-executive-pack/print?<?= htmlspecialchars($qs) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-print me-1"></i>Print A4 Executive PDF
            </a>
            <a href="<?= $base ?>/audit-executive-pack/export?<?= htmlspecialchars($qs) ?>" class="btn btn-success btn-sm">
                <i class="fa-solid fa-file-excel me-1"></i>Download Excel Pack (.xls)
            </a>
        </div>
    </div>

    <!-- Period Filter -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="<?= $base ?>/audit-executive-pack" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Report Cycle</label>
                    <select name="period" class="form-select form-select-sm">
                        <option value="today" <?= ($filters['period'] ?? '') === 'today' ? 'selected' : '' ?>>Daily (Today)</option>
                        <option value="this_week" <?= ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' ?>>Weekly (This Week)</option>
                        <option value="last_week" <?= ($filters['period'] ?? '') === 'last_week' ? 'selected' : '' ?>>Weekly (Last Week)</option>
                        <option value="this_month" <?= ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' ?>>Monthly (This Month)</option>
                        <option value="last_month" <?= ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Monthly (Last Month)</option>
                        <option value="custom" <?= ($filters['period'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom Date Range</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fa-solid fa-arrows-rotate me-1"></i>Generate Pack</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Executive Summary Cards -->
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-success">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">VERIFIED CASH-IN</div>
                    <div class="fs-4 fw-bold text-success">৳<?= number_format((float)($ck['net_verified_cashin'] ?? 0), 2) ?></div>
                    <div class="small text-muted">Pending verify: ৳<?= number_format((float)($ck['pending_total'] ?? 0), 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-danger">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">TOTAL CASH-OUT</div>
                    <div class="fs-4 fw-bold text-danger">৳<?= number_format((float)($cs['total_paid'] ?? 0), 2) ?></div>
                    <div class="small text-muted"><?= (int)($cs['total_count'] ?? 0) ?> paid disbursements</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 <?= $netFlow >= 0 ? 'border-primary' : 'border-warning' ?>">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">NET CASH FLOW</div>
                    <div class="fs-4 fw-bold <?= $netFlow >= 0 ? 'text-primary' : 'text-danger' ?>">৳<?= number_format($netFlow, 2) ?></div>
                    <div class="small text-muted">Cash-In minus Cash-Out</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-info">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">AUDIT SAVINGS &amp; VOLUME</div>
                    <div class="fs-4 fw-bold text-success">৳<?= number_format((float)($rf['savings_amount'] ?? 0), 2) ?></div>
                    <div class="small text-muted"><?= (int)($pack['total_audited'] ?? 0) ?> items audited in period</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Dept Cashout Summary -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-2">Department-Wise Cashout Summary</div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Department</th><th class="text-center">Txns</th><th class="text-end">Paid (BDT)</th></tr></thead>
                        <tbody>
                            <?php if (empty($byDept)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-3">No cashout records.</td></tr>
                            <?php else: foreach (array_slice($byDept, 0, 12) as $d): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($d['department_name']) ?></td>
                                    <td class="text-center"><?= (int)$d['count'] ?></td>
                                    <td class="text-end fw-bold">৳<?= number_format((float)$d['total_paid'], 2) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Collection & Audit Throughput -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold py-2">Collection Source Reconciliation</div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Source</th><th class="text-end">Verified</th><th class="text-end">Pending</th><th class="text-end">Rejected</th></tr></thead>
                        <tbody>
                            <?php if (empty($bySrc)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No collection records.</td></tr>
                            <?php else: foreach ($bySrc as $s): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($s['source']) ?></td>
                                    <td class="text-end text-success fw-bold">৳<?= number_format((float)$s['verified_amt'], 2) ?></td>
                                    <td class="text-end text-warning">৳<?= number_format((float)$s['pending_amt'], 2) ?></td>
                                    <td class="text-end text-danger">৳<?= number_format((float)$s['rejected_amt'], 2) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-2">QC &amp; Internal Audit Throughput</div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Module</th><th class="text-end">Audited Count</th></tr></thead>
                        <tbody>
                            <?php foreach ($throughput as $t): ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['module']) ?></td>
                                    <td class="text-end fw-bold"><?= (int)$t['audited_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
