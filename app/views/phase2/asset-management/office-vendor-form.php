<?php
$baseUrl = $GLOBALS['base_url'] ?? '/TPHL-ERP';
$isEdit  = (($mode ?? 'create') === 'edit' && !empty($vendor));
$v       = $vendor ?? [];
$actionUrl = $isEdit
    ? "{$baseUrl}/office-procurement/vendors/update/" . (int)$v['id']
    : "{$baseUrl}/office-procurement/vendors/store";
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-3 page-header-breadcrumb">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/<?= function_exists('getRoleDashboardRoute') ? ltrim(getRoleDashboardRoute(), '/') : 'dashboard' ?>"><i class="fa-solid fa-house me-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/office-procurement/vendors">Office Vendors</a></li>
                    <li class="breadcrumb-item active"><?= $isEdit ? 'Edit Vendor' : 'Add Vendor' ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">
                <i class="fa-solid <?= $isEdit ? 'fa-pen-to-square' : 'fa-store' ?> text-primary me-1.5"></i>
                <?= $isEdit ? 'Edit Office Procurement Vendor' : 'Add New Office Procurement Vendor' ?>
            </h4>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="<?= $baseUrl ?>/office-procurement/vendors" class="btn btn-outline-secondary btn-sm fw-semibold">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Vendor List
            </a>
        </div>
    </div>

    <!-- Alerts -->
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-exclamation me-2"></i><?= $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card custom-card border-0 shadow-sm">
                <div class="card-header bg-light py-2.5 px-3 border-bottom">
                    <h6 class="card-title mb-0 fw-bold fs-13 text-dark">
                        <i class="fa-solid fa-address-card text-primary me-1.5"></i> Vendor Information
                    </h6>
                </div>
                <div class="card-body p-4">
                    <?php if (!$isEdit): ?>
                        <div class="alert alert-success-transparent border border-success-subtle fs-12 py-2 px-3 mb-4 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-bolt text-success"></i>
                            <div>
                                <strong>Instant Activation:</strong> This vendor will be saved directly to Office Procurement Vendors and immediately available in CST &amp; OPO dropdowns.
                            </div>
                        </div>
                    <?php endif; ?>

                    <form action="<?= $actionUrl ?>" method="POST">
                        <div class="row ">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Business / Shop / Vendor Name <span class="text-danger">*</span></label>
                                <input type="text" name="company_name" class="form-control" required
                                       value="<?= htmlspecialchars($v['company_name'] ?? '') ?>"
                                       placeholder="e.g., Star Tech & Engineering Ltd.">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Phone Number <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control" required
                                       value="<?= htmlspecialchars($v['phone'] ?? '') ?>"
                                       placeholder="e.g., 01711-000000">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Contact Person <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                                <input type="text" name="contact_person" class="form-control"
                                       value="<?= htmlspecialchars($v['contact_person'] ?? '') ?>"
                                       placeholder="e.g., Md. Karim">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Email Address <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                                <input type="email" name="email" class="form-control"
                                       value="<?= htmlspecialchars($v['email'] ?? '') ?>"
                                       placeholder="vendor@example.com">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Vendor Category <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                                <input type="text" name="category" class="form-control" list="officeVendorCategoriesList"
                                       value="<?= htmlspecialchars($v['category'] ?? '') ?>"
                                       placeholder="Select or type category (e.g., IT & Electronics)">
                                <datalist id="officeVendorCategoriesList">
                                    <?php foreach ($categories ?? [] as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat) ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>

                            <?php if ($isEdit): ?>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold fs-13">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" <?= (($v['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= (($v['status'] ?? 'active') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <div class="col-12">
                                <label class="form-label fw-semibold fs-13">Office / Shop Address <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                                <textarea name="address" class="form-control" rows="2" placeholder="Shop/office location..."><?= htmlspecialchars($v['address'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Payment Info (Bank / bKash / Nagad) <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                                <textarea name="payment_info" class="form-control" rows="2" placeholder="Bank A/C, Routing, or MFS number..."><?= htmlspecialchars($v['payment_info'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Notes / Remarks <span class="text-muted fw-normal fs-11">(Optional)</span></label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Warranty support, delivery notes..."><?= htmlspecialchars($v['notes'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                            <a href="<?= $baseUrl ?>/office-procurement/vendors" class="btn btn-outline-secondary px-3">Cancel</a>
                            <button type="submit" class="btn btn-success px-4 fw-bold shadow-sm">
                                <i class="fa-solid fa-check me-1"></i>
                                <?= $isEdit ? 'Update Office Vendor' : 'Save Office Vendor' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
