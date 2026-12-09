<?php
$v2Title = 'Official Letters, Templates & Digital HR Signatures';
$v2Subtitle = 'Generate employment certificates, confirmation letters, warning/experience letters, manage reusable templates, and configure HR digital signatories.';
$v2Tabs = [
    ['key' => 'letters',    'label' => 'Issued Letters',     'url' => $base_url . '/hrm-v2/letters?tab=letters',    'icon' => 'fa-solid fa-file-lines',     'active' => $tab === 'letters',    'count' => count($letters)],
    ['key' => 'templates',  'label' => 'Letter Templates',   'url' => $base_url . '/hrm-v2/letters?tab=templates',  'icon' => 'fa-solid fa-layer-group',    'active' => $tab === 'templates',  'count' => count($templates)],
    ['key' => 'signatures', 'label' => 'Digital Signatures', 'url' => $base_url . '/hrm-v2/letters?tab=signatures', 'icon' => 'fa-solid fa-file-signature', 'active' => $tab === 'signatures', 'count' => count($signatures)],
];
require __DIR__ . '/../_partials/header_tabs.php';
?>
<div class="app__slide-wrapper">
    <?php if ($tab === 'letters'): ?>
        <div class="row ">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Issue New Official Letter</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/letters/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Employee *</label><select name="employee_id" class="form-select form-select-sm" required><option value="">Select Employee...</option><?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= hrmV2E($e['full_name']) ?> (<?= hrmV2E($e['employee_id']) ?>)</option><?php endforeach; ?></select></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Letter Type</label><select name="letter_type" class="form-select form-select-sm"><option>Employment Certificate</option><option>Salary Certificate</option><option>Confirmation Letter</option><option>Promotion Letter</option><option>Experience Certificate</option><option>Warning / Show Cause</option></select></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Subject *</label><input type="text" name="subject" class="form-control form-control-sm" required placeholder="To Whom It May Concern"></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Letter Body *</label><textarea name="body" rows="5" class="form-control form-control-sm" required placeholder="This is to certify that..."></textarea></div>
                            <div class="row g-2 mb-3">
                                <div class="col-6"><label class="form-label small fw-semibold">Signatory Name</label><input type="text" name="signatory_name" class="form-control form-control-sm" value="Head of Human Resources"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Signatory Title</label><input type="text" name="signatory_title" class="form-control form-control-sm" value="Human Resources Division"></div>
                            </div>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Generate &amp; Issue Letter</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small">Issued Official Letters</span>
                        <input type="text" class="form-control form-control-sm" style="max-width:220px;" placeholder="Search..." oninput="hrmV2FilterTable(this,'letTbl')">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 small" id="letTbl">
                            <thead class="table-light"><tr><th>Ref #</th><th>Employee</th><th>Type</th><th>Date</th><th class="text-end">Print</th></tr></thead>
                            <tbody>
                                <?php if (empty($letters)): ?><tr><td colspan="5" class="text-center text-muted py-4">No letters issued yet.</td></tr><?php endif; ?>
                                <?php foreach ($letters as $l): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= hrmV2E($l['ref_number'] ?: ('LTR-' . $l['id'])) ?></td>
                                        <td><?= hrmV2E($l['full_name']) ?></td>
                                        <td><?= hrmV2E($l['letter_type']) ?></td>
                                        <td><?= hrmV2Date($l['letter_date']) ?></td>
                                        <td class="text-end"><a href="<?= $base_url ?>/hrm-v2/letters/print/<?= (int) $l['id'] ?>" class="btn btn-xs btn-outline-success py-0 px-2"><i class="fa-solid fa-print me-1"></i>Print</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'templates'): ?>
        <div class="row ">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Add Letter Template</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/letters/template/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Template Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Type</label><input type="text" name="type" class="form-control form-control-sm" value="Employment Certificate"></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Default Subject</label><input type="text" name="subject" class="form-control form-control-sm"></div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Template Body *</label><textarea name="body" rows="5" class="form-control form-control-sm" required></textarea></div>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Save Template</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Saved Templates</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 small">
                            <thead class="table-light"><tr><th>Name</th><th>Type</th><th>Subject</th></tr></thead>
                            <tbody>
                                <?php if (empty($templates)): ?><tr><td colspan="3" class="text-center text-muted py-4">No templates saved yet.</td></tr><?php endif; ?>
                                <?php foreach ($templates as $t): ?><tr><td class="fw-semibold"><?= hrmV2E($t['name']) ?></td><td><?= hrmV2E($t['type']) ?></td><td><?= hrmV2E($t['subject']) ?></td></tr><?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'signatures'): ?>
        <div class="row ">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Add Digital HR Signatory</div>
                    <div class="card-body">
                        <form method="POST" action="<?= $base_url ?>/hrm-v2/letters/signature/save">
                            <div class="mb-2"><label class="form-label small fw-semibold">Signatory Name *</label><input type="text" name="signatory_name" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Designation / Title</label><input type="text" name="signatory_title" class="form-control form-control-sm" placeholder="Head of Human Resources"></div>
                            <div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="is_default" value="1" id="sigDef"><label class="form-check-label small" for="sigDef">Set as Default Signatory</label></div>
                            <button class="btn btn-sm text-white w-100" style="background:#0f6b43;">Save Signatory</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-2 fw-bold small">Configured HR Signatories</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 small">
                            <thead class="table-light"><tr><th>Name</th><th>Title</th><th>Default</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php if (empty($signatures)): ?><tr><td colspan="4" class="text-center text-muted py-4">No signatories added yet.</td></tr><?php endif; ?>
                                <?php foreach ($signatures as $s): ?><tr><td class="fw-semibold"><?= hrmV2E($s['signatory_name']) ?></td><td><?= hrmV2E($s['signatory_title']) ?></td><td><?= !empty($s['is_default']) ? '<span class="badge bg-success">Default</span>' : '—' ?></td><td><?= hrmV2StatusBadge($s['status'] ?? 'Active') ?></td></tr><?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
