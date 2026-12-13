<?php
$baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
$summary = $summary ?? ['total' => 0, 'active_count' => 0, 'inactive_count' => 0];
$filters = $filters ?? ['search' => '', 'status' => '', 'category' => ''];
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-3 page-header-breadcrumb">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/<?= function_exists('getRoleDashboardRoute') ? ltrim(getRoleDashboardRoute(), '/') : 'dashboard' ?>"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/asset-extra-purchases">Office Procurement</a></li>
                    <li class="breadcrumb-item active">Office Vendors</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">
                <i class="fa-solid fa-store text-primary me-1.5"></i> Office Procurement Vendors
            </h4>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0">
            <button type="button" class="btn btn-success btn-sm fw-semibold shadow-sm" onclick="openOfficeVendorModal('create')">
                <i class="fa-solid fa-plus me-1"></i> Add New Office Vendor
            </button>
            <a href="<?= $baseUrl ?>/office-procurement/orders" class="btn btn-outline-primary btn-sm fw-semibold">
                <i class="fa-solid fa-file-invoice-dollar me-1"></i> Office Orders (OPO)
            </a>
            <a href="<?= $baseUrl ?>/asset-extra-purchases" class="btn btn-outline-secondary btn-sm fw-semibold">
                <i class="fa-solid fa-list-check me-1"></i> Office PR Requests
            </a>
        </div>
    </div>

    <!-- Alerts -->
    <div id="officeVendorLiveAlertSlot"></div>
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i><?= $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-exclamation me-2"></i><?= $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Info Strip -->
    <div class="alert alert-info-transparent border border-info-subtle fs-12 py-2 px-3 mb-3 d-flex align-items-center gap-2">
        <i class="fa-solid fa-circle-info text-info flex-shrink-0"></i>
        <div>
            Dedicated vendor directory for <strong>Office Procurement &amp; Assets (CST / OPO)</strong>. Newly added vendors become <strong>Active immediately</strong> with no multi-step approval or mandatory NID/Trade License upload required.
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row  mb-3">
        <div class="col-sm-4">
            <div class="card custom-card border-0 shadow-sm mb-0 p-3 bg-white" style="border-left:4px solid #2563eb !important;">
                <span class="text-muted fs-11 fw-semibold text-uppercase">Total Office Vendors</span>
                <h4 class="fw-bold text-primary mb-0 mt-1" id="kpiTotalVendors"><?= (int)$summary['total'] ?></h4>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card custom-card border-0 shadow-sm mb-0 p-3 bg-white" style="border-left:4px solid #16a34a !important;">
                <span class="text-muted fs-11 fw-semibold text-uppercase">Active (Available in CST)</span>
                <h4 class="fw-bold text-success mb-0 mt-1" id="kpiActiveVendors"><?= (int)$summary['active_count'] ?></h4>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card custom-card border-0 shadow-sm mb-0 p-3 bg-white" style="border-left:4px solid #6b7280 !important;">
                <span class="text-muted fs-11 fw-semibold text-uppercase">Inactive Vendors</span>
                <h4 class="fw-bold text-secondary mb-0 mt-1" id="kpiInactiveVendors"><?= (int)$summary['inactive_count'] ?></h4>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card custom-card border-0 shadow-sm mb-3">
        <div class="card-body p-3">
            <form method="GET" action="<?= $baseUrl ?>/office-procurement/vendors" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($filters['search'] ?? '') ?>"
                           placeholder="Search vendor name, contact, phone, email, address...">
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        <?php foreach ($categories ?? [] as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= (($filters['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active" <?= (($filters['status'] ?? '') === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= (($filters['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Filter
                    </button>
                    <a href="<?= $baseUrl ?>/office-procurement/vendors" class="btn btn-outline-secondary btn-sm flex-fill">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Vendor List Table -->
    <div class="card custom-card border-0 shadow-sm">
        <div class="card-header bg-light py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0 fw-bold fs-13 text-dark">
                <i class="fa-solid fa-list text-primary me-1.5"></i> Vendor Directory (<?= count($vendors ?? []) ?>)
            </h6>
            <button type="button" class="btn btn-success btn-xs fw-semibold" onclick="openOfficeVendorModal('create')">
                <i class="fa-solid fa-plus me-1"></i> Add Vendor
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 fs-13">
                    <thead class="table-light fs-12">
                        <tr>
                            <th class="ps-3" style="width:55px;">#</th>
                            <th>Vendor / Shop Name</th>
                            <th>Contact Person</th>
                            <th>Phone &amp; Email</th>
                            <th>Category</th>
                            <th class="text-center">OPOs / CSTs</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3" style="width:185px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vendors)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-store-slash fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold mb-1">No Office Procurement Vendors Found</div>
                                    <p class="fs-12 mb-3">Add your first office asset/procurement vendor to use in Multi-Vendor CST and OPOs.</p>
                                    <button type="button" class="btn btn-success btn-sm fw-semibold" onclick="openOfficeVendorModal('create')">
                                        <i class="fa-solid fa-plus me-1"></i> Add New Office Vendor
                                    </button>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($vendors as $idx => $v): ?>
                                <?php
                                $isActive = (($v['status'] ?? 'active') === 'active');
                                $vPayload = [
                                    'id'             => (int)$v['id'],
                                    'company_name'   => $v['company_name'] ?? '',
                                    'contact_person' => $v['contact_person'] ?? '',
                                    'phone'          => $v['phone'] ?? '',
                                    'email'          => $v['email'] ?? '',
                                    'category'       => $v['category'] ?? '',
                                    'address'        => $v['address'] ?? '',
                                    'payment_info'   => $v['payment_info'] ?? '',
                                    'notes'          => $v['notes'] ?? '',
                                    'status'         => $v['status'] ?? 'active',
                                ];
                                ?>
                                <tr data-vendor-row-id="<?= (int)$v['id'] ?>" data-vendor-status="<?= htmlspecialchars($v['status'] ?? 'active') ?>">
                                    <td class="ps-3 text-muted fw-semibold"><?= $idx + 1 ?></td>
                                    <td class="ov-col-company">
                                        <div class="fw-bold text-dark">
                                            <i class="fa-solid fa-store text-warning me-1"></i><?= htmlspecialchars($v['company_name']) ?>
                                        </div>
                                        <?php if (!empty($v['address'])): ?>
                                            <small class="text-muted d-block fs-11"><i class="fa-solid fa-location-dot me-1"></i><?= htmlspecialchars($v['address']) ?></small>
                                        <?php endif; ?>
                                        <?php if (!empty($v['payment_info'])): ?>
                                            <small class="text-info d-block fs-11"><i class="fa-solid fa-wallet me-1"></i><?= htmlspecialchars($v['payment_info']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="ov-col-contact">
                                        <?= !empty($v['contact_person']) ? htmlspecialchars($v['contact_person']) : '<span class="text-muted">—</span>' ?>
                                    </td>
                                    <td class="ov-col-phone-email">
                                        <?php if (!empty($v['phone'])): ?>
                                            <div class="fw-semibold text-dark fs-12"><i class="fa-solid fa-phone text-success me-1 fs-10"></i><?= htmlspecialchars($v['phone']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($v['email'])): ?>
                                            <small class="text-muted fs-11"><i class="fa-solid fa-envelope me-1 fs-10"></i><?= htmlspecialchars($v['email']) ?></small>
                                        <?php endif; ?>
                                        <?php if (empty($v['phone']) && empty($v['email'])): ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="ov-col-category">
                                        <?php if (!empty($v['category'])): ?>
                                            <span class="badge bg-light text-dark border fs-11"><?= htmlspecialchars($v['category']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted fs-12">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-11" title="Generated OPOs">
                                            <?= (int)($v['opo_count'] ?? 0) ?> OPO
                                        </span>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle fs-11" title="CST Quotations">
                                            <?= (int)($v['quotation_count'] ?? 0) ?> CST
                                        </span>
                                        <?php if ((float)($v['total_opo_amount'] ?? 0) > 0): ?>
                                            <div class="text-muted fs-10 mt-1">TK <?= number_format((float)$v['total_opo_amount'], 2) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center ov-col-status">
                                        <?php if ($isActive): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary btn-edit-office-vendor"
                                                    title="Edit Vendor"
                                                    data-vendor="<?= htmlspecialchars(json_encode($vPayload), ENT_QUOTES, 'UTF-8') ?>"
                                                    onclick="openOfficeVendorModal('edit', this)">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <form action="<?= $baseUrl ?>/office-procurement/vendors/toggle-status/<?= (int)$v['id'] ?>" method="POST" class="d-inline">
                                                <button type="submit"
                                                        class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?> ov-toggle-btn"
                                                        title="<?= $isActive ? 'Deactivate Vendor' : 'Activate Vendor' ?>">
                                                    <i class="fa-solid <?= $isActive ? 'fa-ban' : 'fa-circle-check' ?>"></i>
                                                </button>
                                            </form>
                                            <?php if ((int)($v['opo_count'] ?? 0) === 0 && (int)($v['quotation_count'] ?? 0) === 0): ?>
                                                <form action="<?= $baseUrl ?>/office-procurement/vendors/delete/<?= (int)$v['id'] ?>" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Delete office vendor <?= htmlspecialchars(addslashes($v['company_name'])) ?>?');">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Vendor">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Office Procurement Vendor Modal (In-Page AJAX, No Redirect) -->
<div class="modal fade" id="officeVendorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2.5" id="ovModalHeader">
                <h6 class="modal-title fw-bold mb-0" id="ovModalTitle">
                    <i class="fa-solid fa-store me-1.5"></i> Add New Office Procurement Vendor
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="officeVendorModalForm">
                <input type="hidden" name="ajax" value="1">
                <input type="hidden" id="ovModalMode" value="create">
                <input type="hidden" id="ovModalVendorId" value="">
                <div class="modal-body p-4">
                    <div id="ovModalError" class="alert alert-danger py-2 px-3 fs-12 d-none mb-3"></div>
                    <div class="row ">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-13 mb-1">Business / Shop / Vendor Name <span class="text-danger">*</span></label>
                            <input type="text" name="company_name" id="ovCompanyName" class="form-control" required
                                   placeholder="e.g., Star Tech & Engineering Ltd.">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-13 mb-1">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" name="phone" id="ovPhone" class="form-control" required
                                   placeholder="e.g., 01711-000000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-13 mb-1">Contact Person <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                            <input type="text" name="contact_person" id="ovContactPerson" class="form-control"
                                   placeholder="e.g., Md. Karim">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-13 mb-1">Email Address <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                            <input type="email" name="email" id="ovEmail" class="form-control"
                                   placeholder="vendor@example.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-13 mb-1">Vendor Category <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                            <input type="text" name="category" id="ovCategory" class="form-control" list="ovModalCategoriesList"
                                   placeholder="Select or type category (e.g., IT & Electronics)">
                            <datalist id="ovModalCategoriesList">
                                <?php foreach ($categories ?? [] as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-6 d-none" id="ovStatusGroup">
                            <label class="form-label fw-semibold fs-13 mb-1">Status</label>
                            <select name="status" id="ovStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold fs-13 mb-1">Office / Shop Address <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                            <textarea name="address" id="ovAddress" class="form-control" rows="2" placeholder="Shop/office location..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-13 mb-1">Payment Info (Bank / bKash / Nagad) <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                            <textarea name="payment_info" id="ovPaymentInfo" class="form-control" rows="2" placeholder="Bank A/C, Routing, or MFS number..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-13 mb-1">Notes / Remarks <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                            <textarea name="notes" id="ovNotes" class="form-control" rows="2" placeholder="Warranty support, delivery notes..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2.5">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm px-4 fw-bold shadow-sm" id="ovModalSubmitBtn">
                        <i class="fa-solid fa-check me-1"></i> Save Office Vendor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function escapeOvHtml(str) {
    var div = document.createElement('div');
    div.textContent = str == null ? '' : String(str);
    return div.innerHTML;
}

function showOvPageAlert(message, type) {
    var slot = document.getElementById('officeVendorLiveAlertSlot');
    if (!slot) return;
    var icon = type === 'danger' ? 'fa-circle-exclamation' : 'fa-circle-check';
    slot.innerHTML =
        '<div class="alert alert-' + type + ' alert-dismissible fade show shadow-sm">' +
        '<i class="fa-solid ' + icon + ' me-2"></i>' + escapeOvHtml(message) +
        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
        '</div>';
}

function openOfficeVendorModal(mode, btnEl) {
    var form = document.getElementById('officeVendorModalForm');
    if (form) form.reset();

    var errBox = document.getElementById('ovModalError');
    if (errBox) {
        errBox.classList.add('d-none');
        errBox.textContent = '';
    }

    var modeInp = document.getElementById('ovModalMode');
    var idInp = document.getElementById('ovModalVendorId');
    var titleEl = document.getElementById('ovModalTitle');
    var headerEl = document.getElementById('ovModalHeader');
    var statusGrp = document.getElementById('ovStatusGroup');
    var submitBtn = document.getElementById('ovModalSubmitBtn');

    if (mode === 'edit' && btnEl) {
        var data = {};
        try {
            data = JSON.parse(btnEl.getAttribute('data-vendor') || '{}');
        } catch (e) {
            data = {};
        }
        modeInp.value = 'edit';
        idInp.value = data.id || '';
        document.getElementById('ovCompanyName').value = data.company_name || '';
        document.getElementById('ovPhone').value = data.phone || '';
        document.getElementById('ovContactPerson').value = data.contact_person || '';
        document.getElementById('ovEmail').value = data.email || '';
        document.getElementById('ovCategory').value = data.category || '';
        document.getElementById('ovStatus').value = (data.status === 'inactive') ? 'inactive' : 'active';
        document.getElementById('ovAddress').value = data.address || '';
        document.getElementById('ovPaymentInfo').value = data.payment_info || '';
        document.getElementById('ovNotes').value = data.notes || '';

        if (statusGrp) statusGrp.classList.remove('d-none');
        if (headerEl) {
            headerEl.classList.remove('bg-success');
            headerEl.classList.add('bg-primary');
        }
        if (titleEl) titleEl.innerHTML = '<i class="fa-solid fa-pen-to-square me-1.5"></i> Edit Office Procurement Vendor';
        if (submitBtn) submitBtn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Update Office Vendor';
    } else {
        modeInp.value = 'create';
        idInp.value = '';
        document.getElementById('ovStatus').value = 'active';
        if (statusGrp) statusGrp.classList.add('d-none');
        if (headerEl) {
            headerEl.classList.remove('bg-primary');
            headerEl.classList.add('bg-success');
        }
        if (titleEl) titleEl.innerHTML = '<i class="fa-solid fa-store me-1.5"></i> Add New Office Procurement Vendor';
        if (submitBtn) submitBtn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Save Office Vendor';
    }

    var modalEl = document.getElementById('officeVendorModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        setTimeout(function() {
            var inp = document.getElementById('ovCompanyName');
            if (inp) inp.focus();
        }, 250);
    }
}

function updateOfficeVendorRowInDom(v) {
    var tr = document.querySelector('tr[data-vendor-row-id="' + v.id + '"]');
    if (!tr) {
        window.location.reload();
        return;
    }

    var prevStatus = tr.getAttribute('data-vendor-status') || 'active';
    var newStatus = (v.status === 'inactive') ? 'inactive' : 'active';
    tr.setAttribute('data-vendor-status', newStatus);

    // Update Company + Address + Payment Info column
    var compHtml = '<div class="fw-bold text-dark"><i class="fa-solid fa-store text-warning me-1"></i>' + escapeOvHtml(v.company_name || '') + '</div>';
    if (v.address) {
        compHtml += '<small class="text-muted d-block fs-11"><i class="fa-solid fa-location-dot me-1"></i>' + escapeOvHtml(v.address) + '</small>';
    }
    if (v.payment_info) {
        compHtml += '<small class="text-info d-block fs-11"><i class="fa-solid fa-wallet me-1"></i>' + escapeOvHtml(v.payment_info) + '</small>';
    }
    var colComp = tr.querySelector('.ov-col-company');
    if (colComp) colComp.innerHTML = compHtml;

    // Contact Person
    var colContact = tr.querySelector('.ov-col-contact');
    if (colContact) {
        colContact.innerHTML = v.contact_person ? escapeOvHtml(v.contact_person) : '<span class="text-muted">—</span>';
    }

    // Phone & Email
    var peHtml = '';
    if (v.phone) {
        peHtml += '<div class="fw-semibold text-dark fs-12"><i class="fa-solid fa-phone text-success me-1 fs-10"></i>' + escapeOvHtml(v.phone) + '</div>';
    }
    if (v.email) {
        peHtml += '<small class="text-muted fs-11"><i class="fa-solid fa-envelope me-1 fs-10"></i>' + escapeOvHtml(v.email) + '</small>';
    }
    if (!peHtml) peHtml = '<span class="text-muted">—</span>';
    var colPe = tr.querySelector('.ov-col-phone-email');
    if (colPe) colPe.innerHTML = peHtml;

    // Category
    var colCat = tr.querySelector('.ov-col-category');
    if (colCat) {
        colCat.innerHTML = v.category
            ? '<span class="badge bg-light text-dark border fs-11">' + escapeOvHtml(v.category) + '</span>'
            : '<span class="text-muted fs-12">—</span>';
    }

    // Status badge + toggle button
    var isAct = (newStatus === 'active');
    var colStatus = tr.querySelector('.ov-col-status');
    if (colStatus) {
        colStatus.innerHTML = isAct
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Active</span>'
            : '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">Inactive</span>';
    }
    var toggleBtn = tr.querySelector('.ov-toggle-btn');
    if (toggleBtn) {
        toggleBtn.className = 'btn btn-sm ' + (isAct ? 'btn-outline-warning' : 'btn-outline-success') + ' ov-toggle-btn';
        toggleBtn.title = isAct ? 'Deactivate Vendor' : 'Activate Vendor';
        toggleBtn.innerHTML = '<i class="fa-solid ' + (isAct ? 'fa-ban' : 'fa-circle-check') + '"></i>';
    }

    // Update KPI counters if status changed
    if (prevStatus !== newStatus) {
        var actEl = document.getElementById('kpiActiveVendors');
        var inactEl = document.getElementById('kpiInactiveVendors');
        if (actEl && inactEl) {
            var a = parseInt(actEl.textContent, 10) || 0;
            var i = parseInt(inactEl.textContent, 10) || 0;
            if (isAct) {
                actEl.textContent = a + 1;
                inactEl.textContent = Math.max(0, i - 1);
            } else {
                actEl.textContent = Math.max(0, a - 1);
                inactEl.textContent = i + 1;
            }
        }
    }

    // Refresh edit button payload so reopening modal shows latest data
    var editBtn = tr.querySelector('.btn-edit-office-vendor');
    if (editBtn) {
        editBtn.setAttribute('data-vendor', JSON.stringify({
            id: Number(v.id),
            company_name: v.company_name || '',
            contact_person: v.contact_person || '',
            phone: v.phone || '',
            email: v.email || '',
            category: v.category || '',
            address: v.address || '',
            payment_info: v.payment_info || '',
            notes: v.notes || '',
            status: newStatus
        }));
    }

    // Brief highlight animation
    tr.classList.add('table-success');
    setTimeout(function() { tr.classList.remove('table-success'); }, 1500);
}

document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('officeVendorModalForm');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var mode = document.getElementById('ovModalMode').value;
        var vid = document.getElementById('ovModalVendorId').value;
        var errBox = document.getElementById('ovModalError');
        var submitBtn = document.getElementById('ovModalSubmitBtn');
        var originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';

        if (errBox) {
            errBox.classList.add('d-none');
            errBox.textContent = '';
        }
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Saving...';
        }

        var url = (mode === 'edit' && vid)
            ? '<?= $baseUrl ?>/office-procurement/vendors/update/' + encodeURIComponent(vid)
            : '<?= $baseUrl ?>/office-procurement/vendors/store';

        fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form)
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res || !res.success) {
                if (errBox) {
                    errBox.textContent = (res && res.message) ? res.message : 'Failed to save office vendor.';
                    errBox.classList.remove('d-none');
                }
                return;
            }

            var modalEl = document.getElementById('officeVendorModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }

            if (mode === 'edit' && res.vendor) {
                updateOfficeVendorRowInDom(res.vendor);
                showOvPageAlert(res.message || 'Office vendor updated successfully.', 'success');
            } else {
                window.location.reload();
            }
        })
        .catch(function() {
            if (errBox) {
                errBox.textContent = 'Network error while saving vendor. Please try again.';
                errBox.classList.remove('d-none');
            }
        })
        .finally(function() {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            }
        });
    });
});
</script>
