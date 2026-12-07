<?php
$baseUrl = $GLOBALS['base_url'] ?? '';
?>

<style>
    .fr-form-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 22px; margin-bottom: 18px; }
    .fr-section-title { font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 14px; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px; }
    #frCreateForm .row.g-3 { gap: 0; }
    #frCreateForm .btn-outline-danger { color: #dc2626; border-color: #dc2626; }
    #frCreateForm .btn-outline-danger:hover { background-color: #dc2626; border-color: #dc2626; color: #fff; }
    #frCreateForm .text-danger { color: #dc2626 !important; }
</style>

<div class="py-3 px-2">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions') ?>" class="text-decoration-none small text-muted">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Feature Requisitions
            </a>
            <h4 class="fw-bold mb-0 mt-1 text-dark"><i class="fa-solid fa-wand-magic-sparkles text-success me-2"></i>New Feature Requisition</h4>
        </div>
    </div>

    <form id="frCreateForm" method="POST" action="<?= htmlspecialchars($baseUrl . '/feature-requisitions/store') ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="_submit_token" value="<?= htmlspecialchars($submitToken) ?>">
        <input type="hidden" name="submit_action" id="frSubmitAction" value="submit">

        <!-- Section 1: Core Metadata -->
        <div class="fr-form-card">
            <div class="fr-section-title">
                <i class="fa-solid fa-sliders text-success"></i> 1. Core Feature Metadata
            </div>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Feature Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" maxlength="255" required placeholder="e.g., Automated Monthly Commission Reconciliation Report">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Target ERP Module <span class="text-danger">*</span></label>
                    <select name="target_module" class="form-select" required>
                        <option value="">Select Target Module...</option>
                        <?php foreach (FeatureRequisition::TARGET_MODULES as $mod): ?>
                            <option value="<?= htmlspecialchars($mod) ?>"><?= htmlspecialchars($mod) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Request Type <span class="text-danger">*</span></label>
                    <select name="request_type" class="form-select" required>
                        <?php foreach (FeatureRequisition::REQUEST_TYPES as $rk => $rl): ?>
                            <option value="<?= htmlspecialchars($rk) ?>"><?= htmlspecialchars($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Priority <span class="text-danger">*</span></label>
                    <select name="priority" class="form-select" required>
                        <?php foreach (FeatureRequisition::PRIORITIES as $pk => $pl): ?>
                            <option value="<?= htmlspecialchars($pk) ?>" <?= $pk === 'medium' ? 'selected' : '' ?>><?= htmlspecialchars($pl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Desired Delivery Date</label>
                    <input type="date" name="desired_date" class="form-control" min="<?= date('Y-m-d') ?>">
                </div>
            </div>
        </div>

        <!-- Section 2: Business Case -->
        <div class="fr-form-card">
            <div class="fr-section-title">
                <i class="fa-solid fa-briefcase text-success"></i> 2. Business Case &amp; Requirements
            </div>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small">Current Pain Point / Bottleneck <span class="text-danger">*</span></label>
                    <textarea name="current_pain_point" class="form-control" rows="3" required placeholder="Describe the current manual process, error-prone steps, or operational delay..."></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Proposed Solution / Expected Workflow <span class="text-danger">*</span></label>
                    <textarea name="proposed_solution" class="form-control" rows="4" required placeholder="Describe the expected screens, fields, automation rules, approvals, or report columns..."></textarea>
                </div>
            </div>
        </div>

        <!-- Section 3: Supporting Evidence & Optional Stakeholders -->
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="fr-form-card h-100">
                    <div class="fr-section-title">
                        <i class="fa-solid fa-paperclip text-success"></i> 3. Supporting Attachments
                    </div>
                    <label class="form-label small text-muted">Upload wireframes, screenshots, Excel templates, or process docs (PDF, Images, Office, CSV, ZIP — max 10 MB each).</label>
                    <input type="file" name="attachments[]" class="form-control" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.gif,.doc,.docx,.xls,.xlsx,.csv,.txt,.ppt,.pptx,.zip">
                </div>
            </div>
            <div class="col-lg-7">
                <div class="fr-form-card h-100">
                    <div class="fr-section-title justify-content-between">
                        <span><i class="fa-solid fa-users-gear text-success me-1"></i> 4. Optional Higher Management / Cross-Dept Stakeholders</span>
                        <button type="button" class="btn btn-sm btn-outline-success" id="btnAddStakeholderRow">
                            <i class="fa-solid fa-plus me-1"></i> Add Person
                        </button>
                    </div>
                    <div id="frStakeholderRows" class="d-flex flex-column gap-2"></div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="d-flex flex-wrap justify-content-start gap-2 mt-3">
            <button type="submit" id="btnSubmitReq" class="btn btn-success px-4 fw-bold" onclick="document.getElementById('frSubmitAction').value='submit';">
                <i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval
            </button>
            <button type="submit" class="btn btn-outline-dark px-4" onclick="document.getElementById('frSubmitAction').value='draft';">
                <i class="fa-regular fa-floppy-disk me-1"></i> Save as Draft
            </button>
            <a href="<?= htmlspecialchars($baseUrl . '/feature-requisitions') ?>" class="btn btn-outline-secondary px-4">Cancel</a>
        </div>
    </form>
</div>

<template id="frStakeholderRowTpl">
    <div class="row g-2 align-items-center fr-sh-row border rounded-2 p-2 bg-light">
        <div class="col-md-5">
            <select name="stakeholder_user_ids[]" class="form-select form-select-sm fr-sh-user" required>
                <option value="">Select Employee / Management...</option>
                <?php foreach ($activeUsers as $u): ?>
                    <?php if ((int)$u['id'] === (int)$ctx['user_id']) continue; ?>
                    <option value="<?= (int)$u['id'] ?>">
                        <?= htmlspecialchars($u['full_name']) ?><?= !empty($u['designation_name']) ? ' (' . htmlspecialchars($u['designation_name']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="stakeholder_stages[]" class="form-select form-select-sm">
                <option value="management">Higher Management</option>
                <option value="cross_dept">Cross-Department</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="stakeholder_roles[]" class="form-select form-select-sm">
                <option value="approver">Approver</option>
                <option value="reviewer">Reviewer</option>
            </select>
        </div>
        <div class="col-md-1 text-end">
            <button type="button" class="btn btn-sm btn-outline-danger fr-remove-sh" title="Remove"><i class="fa-solid fa-xmark"></i></button>
        </div>
    </div>
</template>

<?php
$page_script = <<<'JS'
$(function() {
    const container = document.getElementById('frStakeholderRows');
    const tpl = document.getElementById('frStakeholderRowTpl');

    $('#btnAddStakeholderRow').on('click', function() {
        const clone = tpl.content.cloneNode(true);
        container.appendChild(clone);
        const addedSelect = $(container).find('.fr-sh-user').last();
        if ($.fn.select2) {
            addedSelect.select2({ placeholder: 'Select person...', width: '100%' });
        }
    });

    $('#frStakeholderRows').on('click', '.fr-remove-sh', function(e) {
        e.preventDefault();
        const row = $(this).closest('.fr-sh-row');
        const sel = row.find('.fr-sh-user');
        if (sel.length && sel.hasClass('select2-hidden-accessible') && $.fn.select2) {
            sel.select2('destroy');
        }
        row.remove();
    });

    // Double-submit UX guard
    $('#frCreateForm').on('submit', function() {
        $(this).find('button[type="submit"]').prop('disabled', true);
    });
});
JS;
?>
