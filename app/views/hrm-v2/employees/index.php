<?php
$v2Title = 'Employee Directory & Smart 10-Digit ID';
$v2Subtitle = '';
$v2Badge = number_format(count($employees)) . ' Showing';
$v2ActionsHtml = $canManage ? '<a href="' . $base_url . '/hrm-v2/employees/create" class="btn btn-sm text-white" style="background:#0f6b43;"><i class="fa-solid fa-user-plus me-1"></i>Add Employee</a>' : '';

$buildV2StatUrl = function (string $target) use ($base_url, $statusFilter) {
    $params = $_GET;
    unset($params['url']);
    if ($target === '' || $statusFilter === $target) {
        unset($params['status_filter'], $params['status']);
    } else {
        $params['status_filter'] = $target;
        unset($params['status']);
    }
    $q = http_build_query(array_filter($params, fn($v) => $v !== '' && $v !== null));
    return $base_url . '/hrm-v2/employees' . ($q ? '?' . $q : '');
};

require __DIR__ . '/../_partials/header_tabs.php';
?>
<style>
.v2-stat-kpi-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 16px 18px;
    border: 1px solid #e2e8f0;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 14px;
    color: inherit;
    position: relative;
    overflow: hidden;
    height: 100%;
}
.v2-stat-kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 22px -6px rgba(0, 0, 0, 0.08);
    color: inherit;
}
.v2-stat-kpi-card.is-active {
    border: 2px solid #0d6efd;
    box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
    background: #f0f7ff;
}
.v2-stat-kpi-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.v2-stat-kpi-content { flex-grow: 1; min-width: 0; }
.v2-stat-kpi-title {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #64748b;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.v2-stat-kpi-val { font-size: 22px; font-weight: 700; color: #1e293b; line-height: 1.15; }
.v2-stat-kpi-sub { font-size: 11px; color: #94a3b8; margin-top: 2px; white-space: nowrap; }
.v2-theme-total .v2-stat-kpi-icon { background: #eff6ff; color: #2563eb; }
.v2-theme-active .v2-stat-kpi-icon { background: #ecfdf5; color: #059669; }
.v2-theme-inactive .v2-stat-kpi-icon { background: #fef2f2; color: #dc2626; }
.v2-theme-join .v2-stat-kpi-icon { background: #f0fdfa; color: #0d9488; }
.v2-theme-resign .v2-stat-kpi-icon { background: #fff1f2; color: #e11d48; }
</style>

<div class="app__slide-wrapper">
    <!-- 5 Interactive KPI Stats Cards (Exact V1 Employee Directory Design) -->
    <div class="row g-2 mb-3">
        <!-- 1. Total Employees -->
        <div class="col-xl col-lg-4 col-md-6 col-sm-6 col-12">
            <a href="<?= hrmV2E($buildV2StatUrl('')) ?>" class="v2-stat-kpi-card v2-theme-total <?= empty($statusFilter) ? 'is-active' : '' ?>" title="View All Employees">
                <div class="v2-stat-kpi-icon"><i class="fa-solid fa-users"></i></div>
                <div class="v2-stat-kpi-content">
                    <div class="v2-stat-kpi-title">Total Employees</div>
                    <div class="v2-stat-kpi-val"><?= number_format($stats['total'] ?? 0) ?></div>
                    <div class="v2-stat-kpi-sub">All workforce</div>
                </div>
            </a>
        </div>

        <!-- 2. Active -->
        <div class="col-xl col-lg-4 col-md-6 col-sm-6 col-12">
            <a href="<?= hrmV2E($buildV2StatUrl('active')) ?>" class="v2-stat-kpi-card v2-theme-active <?= ($statusFilter === 'active') ? 'is-active' : '' ?>" title="Filter Active Employees">
                <div class="v2-stat-kpi-icon"><i class="fa-solid fa-user-check"></i></div>
                <div class="v2-stat-kpi-content">
                    <div class="v2-stat-kpi-title">Active</div>
                    <div class="v2-stat-kpi-val"><?= number_format($stats['active'] ?? 0) ?></div>
                    <div class="v2-stat-kpi-sub">Currently working</div>
                </div>
            </a>
        </div>

        <!-- 3. Inactive -->
        <div class="col-xl col-lg-4 col-md-6 col-sm-6 col-12">
            <a href="<?= hrmV2E($buildV2StatUrl('inactive')) ?>" class="v2-stat-kpi-card v2-theme-inactive <?= ($statusFilter === 'inactive') ? 'is-active' : '' ?>" title="Filter Inactive Employees">
                <div class="v2-stat-kpi-icon"><i class="fa-solid fa-user-xmark"></i></div>
                <div class="v2-stat-kpi-content">
                    <div class="v2-stat-kpi-title">Inactive</div>
                    <div class="v2-stat-kpi-val"><?= number_format($stats['inactive'] ?? 0) ?></div>
                    <div class="v2-stat-kpi-sub">Inactive / Terminated</div>
                </div>
            </a>
        </div>

        <!-- 4. Recent Join -->
        <div class="col-xl col-lg-6 col-md-6 col-sm-6 col-12">
            <a href="<?= hrmV2E($buildV2StatUrl('recent_join')) ?>" class="v2-stat-kpi-card v2-theme-join <?= ($statusFilter === 'recent_join') ? 'is-active' : '' ?>" title="Filter Recent Joins">
                <div class="v2-stat-kpi-icon"><i class="fa-solid fa-user-plus"></i></div>
                <div class="v2-stat-kpi-content">
                    <div class="v2-stat-kpi-title">Recent Join</div>
                    <div class="v2-stat-kpi-val"><?= number_format($stats['recent_join'] ?? 0) ?></div>
                    <div class="v2-stat-kpi-sub"><i class="fa-regular fa-calendar-check me-1"></i><?= date('F Y', strtotime($displayMonth . '-01')) ?></div>
                </div>
            </a>
        </div>

        <!-- 5. Recent Resign -->
        <div class="col-xl col-lg-6 col-md-6 col-sm-6 col-12">
            <a href="<?= hrmV2E($buildV2StatUrl('recent_resign')) ?>" class="v2-stat-kpi-card v2-theme-resign <?= ($statusFilter === 'recent_resign') ? 'is-active' : '' ?>" title="Filter Recent Resignations">
                <div class="v2-stat-kpi-icon"><i class="fa-solid fa-arrow-right-from-bracket"></i></div>
                <div class="v2-stat-kpi-content">
                    <div class="v2-stat-kpi-title">Recent Resign</div>
                    <div class="v2-stat-kpi-val"><?= number_format($stats['recent_resign'] ?? 0) ?></div>
                    <div class="v2-stat-kpi-sub"><i class="fa-regular fa-calendar-xmark me-1"></i><?= date('F Y', strtotime($displayMonth . '-01')) ?></div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" action="<?= $base_url ?>/hrm-v2/employees" class="row g-2 align-items-end">
                <?php if (!empty($statusFilter)): ?>
                    <input type="hidden" name="status_filter" value="<?= hrmV2E($statusFilter) ?>">
                <?php endif; ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Search Name / ID / Phone / Email</label>
                    <input type="text" name="q" class="form-control form-control-sm" value="<?= hrmV2E($search) ?>" placeholder="Search employee...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Department</label>
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="0">All Departments</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= (int) $d['id'] ?>" <?= $deptId === (int) $d['id'] ? 'selected' : '' ?>><?= hrmV2E($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Join / Resign Month</label>
                    <input type="month" name="month" class="form-control form-control-sm" value="<?= hrmV2E($monthFilter) ?>" title="Select month for Recent Join / Resign cards">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm text-white px-3" style="background:#0f6b43;"><i class="fa-solid fa-filter me-1"></i>Filter</button>
                    <a href="<?= $base_url ?>/hrm-v2/employees" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($statusFilter)): ?>
        <div class="alert alert-primary py-2 px-3 d-flex justify-content-between align-items-center mb-3 small">
            <span>
                Showing: <strong><?= hrmV2E(ucwords(str_replace('_', ' ', $statusFilter))) ?></strong>
                &mdash; <strong><?= count($employees) ?></strong> employees found
            </span>
            <a href="<?= hrmV2E($buildV2StatUrl('')) ?>" class="btn btn-xs btn-outline-primary bg-white py-0 px-2">Clear Card Filter</a>
        </div>
    <?php endif; ?>

    <!-- Employee Master Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold small">Employee Master Table</span>
            <input type="text" class="form-control form-control-sm" style="max-width:260px;" placeholder="Instant live table search..." oninput="hrmV2FilterTable(this,'empDirTable')">
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="empDirTable">
                <thead class="table-light">
                    <tr>
                        <th>Employee &amp; Smart ID</th>
                        <th>Department &amp; Role</th>
                        <th>Branch &amp; Shift</th>
                        <th>Contact</th>
                        <th>Joining Date</th>
                        <th>Approvers</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($employees)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No employees matched your filter.</td></tr>
                    <?php else: foreach ($employees as $e): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php
                                    $empPhotoUrl = !empty($e['photo']) && function_exists('getImage') ? (getImage('employees', $e['photo']) ?: '') : '';
                                    $empInitial  = strtoupper(substr(trim((string) ($e['full_name'] ?: 'E')), 0, 1));
                                    ?>
                                    <?php if ($empPhotoUrl !== ''): ?>
                                        <img src="<?= hrmV2E($empPhotoUrl) ?>"
                                             alt="<?= hrmV2E($e['full_name']) ?>"
                                             class="rounded-circle border flex-shrink-0"
                                             style="width:36px;height:36px;object-fit:cover;"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
                                        <div class="rounded-circle text-white fw-bold align-items-center justify-content-center flex-shrink-0"
                                             style="display:none;width:36px;height:36px;font-size:13px;background:#0f6b43;"><?= hrmV2E($empInitial) ?></div>
                                    <?php else: ?>
                                        <div class="rounded-circle text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                             style="width:36px;height:36px;font-size:13px;background:#0f6b43;"><?= hrmV2E($empInitial) ?></div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-semibold text-dark">
                                            <?= hrmV2E($e['full_name']) ?>
                                            <?php if (!empty($e['is_dept_head'])): ?><span class="badge bg-primary-subtle text-primary ms-1">Dept Head</span><?php endif; ?>
                                            <?php if (!empty($e['is_team_leader'])): ?><span class="badge bg-info-subtle text-dark ms-1">Team Lead</span><?php endif; ?>
                                        </div>
                                        <div class="small text-muted">
                                            ID: <?= hrmV2E($e['employee_id'] ?: ('#' . $e['id'])) ?>
                                            <?php if (!empty($e['smart_employee_code'])): ?>
                                                &bull; <span class="text-success fw-semibold"><?= hrmV2E($e['smart_employee_code']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= hrmV2E($e['dept_name']) ?></div>
                                <div class="text-muted"><?= hrmV2E($e['desig_name']) ?></div>
                            </td>
                            <td class="small">
                                <div><?= hrmV2E($e['branch_name'] ?: '—') ?></div>
                                <div class="text-muted"><?= hrmV2E($e['shift_name'] ?: 'Default Shift') ?></div>
                            </td>
                            <td class="small">
                                <div><?= hrmV2E($e['phone'] ?: '—') ?></div>
                                <div class="text-muted"><?= hrmV2E($e['email'] ?: '') ?></div>
                                <?php if (!empty($e['linked_user_id'])): ?>
                                    <div class="mt-1">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;" title="ERP Login Email: <?= hrmV2E($e['login_email'] ?: 'N/A') ?> | Username: <?= hrmV2E($e['login_username'] ?: 'N/A') ?>">
                                            <i class="fa-solid fa-user-check me-1"></i>ERP User (<?= hrmV2E($e['login_role_name'] ?: 'User') ?>)
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-1">
                                        <span class="badge bg-light text-muted border" style="font-size:10px;">
                                            <i class="fa-solid fa-user-slash me-1"></i>No ERP Login
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-nowrap">
                                <div class="fw-semibold text-dark"><?= hrmV2Date($e['joining_date'] ?? null) ?></div>
                                <?php if (!empty($e['resign_date']) && $e['resign_date'] !== '0000-00-00'): ?>
                                    <div class="text-danger" style="font-size:11px;">Resigned: <?= hrmV2Date($e['resign_date']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $e['approver_steps'] ?> steps</span></td>
                            <td><?= hrmV2StatusBadge($e['employee_status'] ?: 'Active') ?></td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                    <a href="<?= $base_url ?>/hrm-v2/employees/view/<?= (int) $e['id'] ?>" class="v2-icon-btn v2-icon-map" title="View 360 Profile"><i class="fa-solid fa-eye"></i></a>
                                    <?php if ($canManage): ?>
                                        <a href="<?= $base_url ?>/hrm-v2/employees/edit/<?= (int) $e['id'] ?>" class="v2-icon-btn v2-icon-cam" title="Edit Employee"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
