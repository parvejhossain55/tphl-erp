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
?>
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Audit Red-Flag &amp; Exception Monitor
            </h4>
            <p class="text-muted small mb-0">
                Real-time risk monitoring: Unsettled Advances, Trashed Payments, Force-Verifications, Waivers &amp; Audit Savings —
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= htmlspecialchars($filters['period_label'] ?? '') ?></span>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $base ?>/audit-red-flags/export?<?= htmlspecialchars($qs) ?>" class="btn btn-danger btn-sm">
                <i class="fa-solid fa-file-excel me-1"></i>Export Red-Flag Report (.xls)
            </a>
        </div>
    </div>

    <!-- Period Filter -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="<?= $base ?>/audit-red-flags" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Period</label>
                    <select name="period" class="form-select form-select-sm">
                        <option value="today" <?= ($filters['period'] ?? '') === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="this_week" <?= ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' ?>>This Week</option>
                        <option value="last_week" <?= ($filters['period'] ?? '') === 'last_week' ? 'selected' : '' ?>>Last Week</option>
                        <option value="this_month" <?= ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' ?>>This Month</option>
                        <option value="last_month" <?= ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                        <option value="custom" <?= ($filters['period'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom</option>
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
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fa-solid fa-filter me-1"></i>Refresh</button>
                </div>
            </form>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-warning">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">UNSETTLED ADVANCES</div>
                    <div class="fs-4 fw-bold text-warning">৳<?= number_format((float)($s['unsettled_amount'] ?? 0), 2) ?></div>
                    <div class="small text-muted"><?= (int)($s['unsettled_count'] ?? 0) ?> open paid requisitions</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-danger">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">TRASHED PAYMENTS</div>
                    <div class="fs-4 fw-bold text-danger">৳<?= number_format((float)($s['trashed_amount'] ?? 0), 2) ?></div>
                    <div class="small text-muted"><?= (int)($s['trashed_count'] ?? 0) ?> deleted | <?= (int)($s['force_verify_cnt'] ?? 0) ?> force-verified</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-info">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">WAIVERS &amp; DISCOUNTS</div>
                    <div class="fs-4 fw-bold text-info">৳<?= number_format((float)($s['waiver_amount'] ?? 0), 2) ?></div>
                    <div class="small text-muted"><?= (int)($s['waiver_count'] ?? 0) ?> payment entries</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-success">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">AUDIT COST SAVINGS</div>
                    <div class="fs-4 fw-bold text-success">৳<?= number_format((float)($s['savings_amount'] ?? 0), 2) ?></div>
                    <div class="small text-muted"><?= (int)($s['savings_count'] ?? 0) ?> bills reduced by QC</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#rfUnsettled">Unsettled Advances <span class="badge bg-warning text-dark"><?= (int)($s['unsettled_count'] ?? 0) ?></span></button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#rfTrashed">Trashed Payments <span class="badge bg-danger"><?= (int)($s['trashed_count'] ?? 0) ?></span></button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#rfForce">Force-Verified <span class="badge bg-dark"><?= (int)($s['force_verify_cnt'] ?? 0) ?></span></button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#rfWaivers">Waivers &amp; Discounts <span class="badge bg-info"><?= (int)($s['waiver_count'] ?? 0) ?></span></button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#rfSavings">Audit Savings <span class="badge bg-success"><?= (int)($s['savings_count'] ?? 0) ?></span></button></li>
    </ul>

    <div class="tab-content card border-0 shadow-sm">
        <div class="tab-pane fade show active p-0" id="rfUnsettled">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Ref</th><th>Department</th><th>Requester</th><th>Type / Category</th><th>Paid Date</th><th class="text-center">Days Open</th><th class="text-end">Paid Amount</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['unsettled_advances'])): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">All paid fund requisitions are settled.</td></tr>
                        <?php else: foreach ($data['unsettled_advances'] as $u): ?>
                            <tr>
                                <td class="fw-semibold">FR-<?= (int)$u['id'] ?></td>
                                <td><?= htmlspecialchars($u['department_name']) ?></td>
                                <td><?= htmlspecialchars($u['requester_name']) ?></td>
                                <td class="small"><?= strtoupper(htmlspecialchars($u['requisition_type'])) ?> — <?= htmlspecialchars($u['category']) ?></td>
                                <td class="small"><?= htmlspecialchars(substr((string)$u['paid_at'], 0, 10)) ?></td>
                                <td class="text-center"><span class="badge <?= (int)$u['days_open'] > 14 ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= (int)$u['days_open'] ?> days</span></td>
                                <td class="text-end fw-bold">৳<?= number_format((float)($u['paid_amount'] ?: $u['amount']), 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-0" id="rfTrashed">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Pay ID</th><th>Project</th><th>Client</th><th>Payment Date</th><th>Trashed At</th><th>Trashed By</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['trashed_payments'])): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No trashed payments in this period.</td></tr>
                        <?php else: foreach ($data['trashed_payments'] as $t): ?>
                            <tr>
                                <td class="fw-semibold">#<?= (int)$t['id'] ?></td>
                                <td><?= htmlspecialchars($t['project_name']) ?></td>
                                <td><?= htmlspecialchars($t['client_name']) ?></td>
                                <td class="small"><?= htmlspecialchars($t['payment_date']) ?></td>
                                <td class="small"><?= htmlspecialchars((string)$t['trashed_at']) ?></td>
                                <td><?= htmlspecialchars($t['trashed_by_name']) ?></td>
                                <td class="text-end fw-bold text-danger">৳<?= number_format((float)$t['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-0" id="rfForce">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Pay ID</th><th>Project</th><th>Client</th><th>Verified By</th><th>Force Verify Note</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['force_verified'])): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No force-verified payments in this period.</td></tr>
                        <?php else: foreach ($data['force_verified'] as $f): ?>
                            <tr>
                                <td class="fw-semibold">#<?= (int)$f['id'] ?></td>
                                <td><?= htmlspecialchars($f['project_name']) ?></td>
                                <td><?= htmlspecialchars($f['client_name']) ?></td>
                                <td><?= htmlspecialchars($f['verified_by_name']) ?></td>
                                <td class="small text-danger"><?= htmlspecialchars($f['force_verify_note']) ?></td>
                                <td class="text-end fw-bold">৳<?= number_format((float)$f['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-0" id="rfWaivers">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Pay ID</th><th>Project</th><th>Client</th><th class="text-end">Bulk Discount</th><th class="text-end">Penalty Waived</th><th>Status</th><th>Approved By</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['waivers'])): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No waivers or discounts in this period.</td></tr>
                        <?php else: foreach ($data['waivers'] as $w): ?>
                            <tr>
                                <td class="fw-semibold">#<?= (int)$w['id'] ?></td>
                                <td><?= htmlspecialchars($w['project_name']) ?></td>
                                <td><?= htmlspecialchars($w['client_name']) ?></td>
                                <td class="text-end">৳<?= number_format((float)$w['bulk_emi_discount'], 2) ?></td>
                                <td class="text-end text-danger fw-semibold">৳<?= number_format((float)$w['penalty_waived'], 2) ?></td>
                                <td><span class="badge bg-secondary-subtle text-dark"><?= strtoupper(htmlspecialchars($w['waiver_status'] ?? 'NONE')) ?></span></td>
                                <td class="small"><?= htmlspecialchars($w['approved_by_name']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-0" id="rfSavings">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Module</th><th>Ref No</th><th>Audit Date</th><th class="text-end">Requested</th><th class="text-end">QC Approved</th><th class="text-end text-success">Saved</th><th>Audited By</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['audit_savings'])): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No QC amount reductions recorded in this period.</td></tr>
                        <?php else: foreach ($data['audit_savings'] as $sv): ?>
                            <tr>
                                <td><span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($sv['module_name']) ?></span></td>
                                <td class="fw-semibold"><?= htmlspecialchars($sv['ref_no']) ?></td>
                                <td class="small"><?= htmlspecialchars($sv['audit_date']) ?></td>
                                <td class="text-end">৳<?= number_format((float)$sv['requested_amount'], 2) ?></td>
                                <td class="text-end">৳<?= number_format((float)$sv['qc_approved_amount'], 2) ?></td>
                                <td class="text-end fw-bold text-success">৳<?= number_format((float)$sv['saved_amount'], 2) ?></td>
                                <td class="small"><?= htmlspecialchars($sv['audited_by']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
