<?php
$page_title = "Permissions Management";
$page = 'Permissions';
$addPage = true;
$show_breadcrumb = true;

$controllerGroups = $controllerGroups ?? [];
$builtInMap = $builtInMap ?? [];
?>
<div class="d-flex justify-content-between align-items-center my-4 flex-wrap gap-2">
    <p class="text-muted mb-0 small">
        Create permissions and bind them to one or more Controllers. Any Strict Role assigned this permission will automatically get access to those controllers.
    </p>
    <div class="d-flex gap-2">
        <a href="<?= $GLOBALS['base_url'] ?>/role-permissions" class="btn btn-outline-secondary">Role &amp; Permissions</a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNewPermission">Add Permission</button>
    </div>
</div>

<div class="row">
    <div class="col-xxl-12">
        <div class="card__wrapper">
            <div class="table__wrapper table-responsive">
                <table class="table mb-20 multiple_tables">
                    <thead>
                        <tr class="table__title table__sort">
                            <th class="no-sort sorting"><input type="checkbox" id="selectall"></th>
                            <th>S/L</th>
                            <th>Permission Name</th>
                            <th>Mapped Controllers</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody class="table__body">
                        <?php foreach ($permissions as $index => $permission): ?>
                            <?php
                            $permControllers = $permission['controllers'] ?? [];
                            $builtInCtrls = $builtInMap[strtolower(trim((string) ($permission['name'] ?? '')))] ?? [];
                            ?>
                            <tr>
                                <td><input type="checkbox" class="selectedId" name="selectedId[]" value="<?= (int) $permission['id'] ?>"></td>
                                <td>#<?= $index + 1 ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($permission['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1 align-items-center">
                                        <?php if (!empty($builtInCtrls)): ?>
                                            <span class="badge ctrl-tooltip-trigger ctrl-badge-builtin"
                                                tabindex="0"
                                                role="button"
                                                data-tt-title="Built-in Controllers"
                                                data-tt-subtitle="Auto-mapped in route_permissions.php"
                                                data-tt-theme="builtin"
                                                data-tt-items="<?= htmlspecialchars(json_encode(array_values($builtInCtrls)), ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="fa-regular fa-circle-info me-1"></i>Built-in: <?= count($builtInCtrls) ?> controller<?= count($builtInCtrls) > 1 ? 's' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php foreach (array_slice($permControllers, 0, 4) as $ctrlName): ?>
                                            <span class="badge bg-primary"><?= htmlspecialchars($ctrlName, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($permControllers) > 4): ?>
                                            <span class="badge ctrl-tooltip-trigger ctrl-badge-more"
                                                tabindex="0"
                                                role="button"
                                                data-tt-title="Mapped Controllers"
                                                data-tt-subtitle="Manually mapped to this permission"
                                                data-tt-theme="custom"
                                                data-tt-items="<?= htmlspecialchars(json_encode(array_values($permControllers)), ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="fa-regular fa-layer-group me-1"></i>+<?= count($permControllers) - 4 ?> more
                                            </span>
                                        <?php endif; ?>
                                        <?php if (empty($builtInCtrls) && empty($permControllers)): ?>
                                            <span class="text-muted small">Not mapped yet</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ((int) $permission['status'] === 1): ?>
                                        <span class="bd-badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="bd-badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center justify-content-start gap-10">
                                        <button type="button" class="table__icon edit"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editPermission"
                                            data-id="<?= (int) $permission['id'] ?>"
                                            data-name="<?= htmlspecialchars($permission['name'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-status="<?= (int) $permission['status'] ?>"
                                            data-controllers="<?= htmlspecialchars(json_encode(array_values($permControllers)), ENT_QUOTES, 'UTF-8') ?>"
                                            data-builtin="<?= htmlspecialchars(json_encode(array_values($builtInCtrls)), ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="fa-sharp fa-light fa-pen"></i>
                                        </button>

                                        <button type="button" class="removeBtnCust table__icon delete"
                                            data-id="<?= (int) $permission['id'] ?>"
                                            data-name="<?= htmlspecialchars($permission['name'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-action="delete-permission">
                                            <i class="fa-regular fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add New Permission Modal -->
<div id="addNewPermission" class="modal custom-modal fade" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Permission</h5>
                <button type="button" class="bd-btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fa-solid fa-xmark-large"></i>
                </button>
            </div>
            <div class="modal-body">
                <form action="<?= $GLOBALS['base_url'] ?>/store-permission" method="POST">
                    <div class="row gy-10">
                        <div class="col-lg-8">
                            <div class="from__input-box">
                                <div class="form__input-title">
                                    <label for="name">Permission Name<span>*</span></label>
                                </div>
                                <div class="form__input">
                                    <input class="form-control" name="name" id="name" type="text" placeholder="e.g. Refund Manage, Task Viewer" required>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form__input-box">
                                <div class="form__input-title">
                                    <label for="status">Status <span>*</span></label>
                                </div>
                                <div class="form__input">
                                    <select class="form-control" name="status" id="status" required>
                                        <option value="1" selected>Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-12 mt-2">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <label class="fw-semibold mb-0">
                                    Allowed Controllers / Modules (<span id="addCtrlCount">0</span> selected)
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-secondary ctrl-clear-all" data-target="#addCtrlList">Clear All</button>
                            </div>
                            <input type="text" class="form-control form-control-sm mb-2 ctrl-search-input" data-target="#addCtrlList" placeholder="Search controller (e.g. Voucher, Lead, Payroll, Task)...">
                            <div class="ctrl-checkbox-box border rounded p-2" id="addCtrlList">
                                <?php foreach ($controllerGroups as $groupLabel => $ctrls): ?>
                                    <div class="ctrl-group mb-2">
                                        <div class="d-flex justify-content-between align-items-center bg-light px-2 py-1 rounded mb-1">
                                            <strong class="small text-primary"><?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?> (<?= count($ctrls) ?>)</strong>
                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none ctrl-group-toggle">Toggle Group</button>
                                        </div>
                                        <div class="row g-1 px-1">
                                            <?php foreach ($ctrls as $ctrl): ?>
                                                <div class="col-md-6 ctrl-item" data-search="<?= htmlspecialchars(strtolower($ctrl . ' ' . $groupLabel), ENT_QUOTES, 'UTF-8') ?>">
                                                    <label class="form-check d-flex align-items-center gap-2 p-1 rounded ctrl-check-label mb-0">
                                                        <input type="checkbox" class="form-check-input mt-0 add-ctrl-cb" name="controllers[]" value="<?= htmlspecialchars($ctrl, ENT_QUOTES, 'UTF-8') ?>">
                                                        <span class="small text-break"><?= htmlspecialchars($ctrl, ENT_QUOTES, 'UTF-8') ?></span>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted d-block mt-1">
                                Select which controllers this permission should allow access to. Any route handled by a selected controller will be unlocked for roles with this permission.
                            </small>
                        </div>
                    </div>

                    <div class="submit__btn text-center mb-20 mt-3">
                        <button class="btn btn-primary px-4" type="submit">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Permission Modal -->
<div id="editPermission" class="modal custom-modal fade" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Permission</h5>
                <button type="button" class="bd-btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="fa-solid fa-xmark-large"></i>
                </button>
            </div>

            <div class="modal-body">
                <form id="editPermissionForm" action="<?= $GLOBALS['base_url'] ?>/update-permission" method="POST">
                    <input type="hidden" name="id" id="editPermissionId">

                    <div class="row gy-10">
                        <div class="col-lg-8">
                            <div class="from__input-box">
                                <div class="form__input-title">
                                    <label for="edit_permission">Permission Name <span>*</span></label>
                                </div>
                                <div class="form__input">
                                    <input class="form-control" name="name" id="edit_permission" type="text" required>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form__input-title">
                                <label>Status</label>
                            </div>
                            <div class="radio d-flex align-items-center gap-20 mt-2">
                                <div class="form-check">
                                    <input name="status" class="form-check-input" type="radio" value="1" id="editStatusActive">
                                    <label class="form-check-label" for="editStatusActive">Active</label>
                                </div>
                                <div class="form-check">
                                    <input name="status" class="form-check-input" type="radio" value="0" id="editStatusInactive">
                                    <label class="form-check-label" for="editStatusInactive">Inactive</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-12 mt-2">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <label class="fw-semibold mb-0">
                                    Allowed Controllers / Modules <span class="text-muted fw-normal" id="editCtrlCountSummary">(0 selected)</span>
                                </label>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="editActiveOnlyBtn" data-active-only="0">Active Only</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary ctrl-clear-all" id="editClearBtn" data-target="#editCtrlList">Clear All</button>
                                </div>
                            </div>
                            <input type="text" class="form-control form-control-sm mb-2 ctrl-search-input" data-target="#editCtrlList" placeholder="Search controller (e.g. Voucher, Lead, Payroll, Task)...">
                            <div class="ctrl-checkbox-box border rounded p-2" id="editCtrlList">
                                <?php foreach ($controllerGroups as $groupLabel => $ctrls): ?>
                                    <div class="ctrl-group mb-2">
                                        <div class="d-flex justify-content-between align-items-center bg-light px-2 py-1 rounded mb-1">
                                            <div class="d-flex align-items-center gap-2">
                                                <strong class="small text-primary"><?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?> (<?= count($ctrls) ?>)</strong>
                                                <span class="badge ctrl-group-active-badge d-none"></span>
                                            </div>
                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none ctrl-group-toggle">Toggle Group</button>
                                        </div>
                                        <div class="row g-1 px-1">
                                            <?php foreach ($ctrls as $ctrl): ?>
                                                <div class="col-md-6 ctrl-item" data-search="<?= htmlspecialchars(strtolower($ctrl . ' ' . $groupLabel), ENT_QUOTES, 'UTF-8') ?>">
                                                    <label class="form-check d-flex align-items-center gap-2 p-1 rounded ctrl-check-label mb-0">
                                                        <input type="checkbox" class="form-check-input mt-0 edit-ctrl-cb" name="controllers[]" value="<?= htmlspecialchars($ctrl, ENT_QUOTES, 'UTF-8') ?>">
                                                        <span class="small text-break flex-grow-1"><?= htmlspecialchars($ctrl, ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="ctrl-item-builtin-tag d-none">Built-in</span>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted d-block mt-1">
                                Built-in controllers (marked in blue) are auto-allowed by <code>route_permissions.php</code> and stay locked; check any extra controllers below to grant additional access.
                            </small>
                        </div>
                    </div>

                    <div class="submit__btn text-center mt-3">
                        <button type="submit" class="btn btn-primary px-4">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    .ctrl-checkbox-box {
        max-height: 290px;
        overflow-y: auto;
        background: #fff;
    }
    .ctrl-check-label {
        cursor: pointer;
    }
    .ctrl-check-label:hover {
        background: #f1f5f9;
    }
    .ctrl-check-label.is-builtin {
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        cursor: default;
    }
    .ctrl-check-label.is-builtin:hover {
        background: #e0f2fe;
    }
    .ctrl-check-label.is-builtin .form-check-input:disabled {
        opacity: 0.9;
        background-color: #0284c7;
        border-color: #0284c7;
        cursor: not-allowed;
    }
    .ctrl-item-builtin-tag {
        font-size: 0.66rem;
        font-weight: 600;
        padding: 0.14em 0.5em;
        border-radius: 999px;
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .ctrl-group-active-badge {
        font-size: 0.67rem;
        font-weight: 600;
        padding: 0.2em 0.55em;
        border-radius: 999px;
        background: #e0f2fe;
        color: #0369a1;
    }
    .ctrl-tooltip-trigger {
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        font-weight: 600;
        padding: 0.42em 0.72em;
        border-radius: 6px;
        transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
    }
    .ctrl-badge-builtin {
        background-color: #e0f2fe !important;
        color: #0369a1 !important;
        border: 1px solid #bae6fd;
    }
    .ctrl-badge-builtin:hover,
    .ctrl-badge-builtin:focus-visible {
        background-color: #bae6fd !important;
        border-color: #7dd3fc;
        color: #0c4a6e !important;
        outline: none;
    }
    .ctrl-badge-more {
        background-color: #f1f5f9 !important;
        color: #334155 !important;
        border: 1px solid #cbd5e1;
    }
    .ctrl-badge-more:hover,
    .ctrl-badge-more:focus-visible {
        background-color: #e2e8f0 !important;
        border-color: #94a3b8;
        color: #0f172a !important;
        outline: none;
    }
    .ctrl-popover {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1085;
        width: min(350px, calc(100vw - 24px));
        background: #0f172a;
        color: #e2e8f0;
        border: 1px solid rgba(148, 163, 184, 0.22);
        border-radius: 10px;
        box-shadow: 0 16px 36px -6px rgba(15, 23, 42, 0.48), 0 4px 12px -2px rgba(15, 23, 42, 0.28);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: translateY(4px);
        transition: opacity 0.16s ease, transform 0.16s ease, visibility 0.16s ease;
    }
    .ctrl-popover.is-bottom {
        transform: translateY(-4px);
    }
    .ctrl-popover.is-visible {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transform: translateY(0);
    }
    .ctrl-popover-arrow {
        position: absolute;
        width: 10px;
        height: 10px;
        background: #0f172a;
        transform: translateX(-50%) rotate(45deg);
    }
    .ctrl-popover.is-top .ctrl-popover-arrow {
        bottom: -6px;
        border-right: 1px solid rgba(148, 163, 184, 0.22);
        border-bottom: 1px solid rgba(148, 163, 184, 0.22);
    }
    .ctrl-popover.is-bottom .ctrl-popover-arrow {
        top: -6px;
        border-left: 1px solid rgba(148, 163, 184, 0.22);
        border-top: 1px solid rgba(148, 163, 184, 0.22);
    }
    .ctrl-popover-header {
        padding: 10px 12px 8px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.16);
    }
    .ctrl-popover-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .ctrl-popover-title {
        font-size: 0.8rem;
        font-weight: 600;
        color: #f8fafc;
        letter-spacing: 0.01em;
    }
    .ctrl-popover-count {
        font-size: 0.7rem;
        font-weight: 600;
        padding: 0.15rem 0.5rem;
        border-radius: 999px;
        line-height: 1.3;
    }
    .ctrl-popover[data-theme="builtin"] .ctrl-popover-count {
        background: rgba(56, 189, 248, 0.18);
        color: #38bdf8;
    }
    .ctrl-popover[data-theme="custom"] .ctrl-popover-count {
        background: rgba(129, 140, 248, 0.22);
        color: #a5b4fc;
    }
    .ctrl-popover-subtitle {
        font-size: 0.7rem;
        color: #94a3b8;
        margin-top: 2px;
    }
    .ctrl-popover-body {
        max-height: 240px;
        overflow-y: auto;
        padding: 6px 8px 8px;
        scrollbar-width: thin;
        scrollbar-color: #475569 transparent;
    }
    .ctrl-popover-body::-webkit-scrollbar {
        width: 5px;
    }
    .ctrl-popover-body::-webkit-scrollbar-thumb {
        background: #475569;
        border-radius: 999px;
    }
    .ctrl-popover-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .ctrl-popover-item {
        display: flex;
        align-items: baseline;
        gap: 8px;
        padding: 4px 7px;
        border-radius: 6px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.74rem;
        line-height: 1.35;
        word-break: break-word;
        transition: background-color 0.12s ease;
    }
    .ctrl-popover-item:hover {
        background: rgba(255, 255, 255, 0.06);
    }
    .ctrl-popover-idx {
        color: #64748b;
        font-size: 0.67rem;
        min-width: 18px;
        text-align: right;
        flex-shrink: 0;
        user-select: none;
    }
    .ctrl-popover-ns {
        color: #94a3b8;
    }
    .ctrl-popover-name {
        color: #f1f5f9;
    }
</style>

<script>
const base_url = "<?= $GLOBALS['base_url'] ?>";

document.addEventListener("DOMContentLoaded", function () {
    let currentEditBuiltInTotal = 0;

    function updateAddCtrlCount() {
        const container = document.querySelector('#addCtrlList');
        const counter = document.querySelector('#addCtrlCount');
        if (!container || !counter) return;
        counter.textContent = container.querySelectorAll('input[type="checkbox"]:checked').length;
    }

    function updateEditCtrlCount() {
        const container = document.querySelector('#editCtrlList');
        const summary = document.querySelector('#editCtrlCountSummary');
        const activeBtn = document.querySelector('#editActiveOnlyBtn');
        const clearBtn = document.querySelector('#editClearBtn');
        if (!container || !summary) return;

        const builtInChecked = container.querySelectorAll('.edit-ctrl-cb[data-builtin="1"]:checked').length;
        const builtInDisplay = Math.max(currentEditBuiltInTotal, builtInChecked);
        const extraChecked = container.querySelectorAll('.edit-ctrl-cb:not([data-builtin="1"]):checked').length;
        const totalActive = builtInDisplay + extraChecked;

        if (builtInDisplay > 0) {
            summary.textContent = '(' + builtInDisplay + ' built-in · ' + extraChecked + ' extra)';
        } else {
            summary.textContent = '(' + extraChecked + ' selected)';
        }

        if (activeBtn) {
            const isOn = activeBtn.getAttribute('data-active-only') === '1';
            activeBtn.textContent = isOn ? 'Show All' : ('Active Only (' + totalActive + ')');
        }
        if (clearBtn) {
            clearBtn.textContent = builtInDisplay > 0 ? 'Clear Extra' : 'Clear All';
        }

        container.querySelectorAll('.ctrl-group').forEach(function (group) {
            const badge = group.querySelector('.ctrl-group-active-badge');
            if (!badge) return;
            const groupActive = group.querySelectorAll('.edit-ctrl-cb:checked').length;
            if (groupActive > 0) {
                badge.textContent = groupActive + ' active';
                badge.classList.remove('d-none');
            } else {
                badge.textContent = '';
                badge.classList.add('d-none');
            }
        });
    }

    function applyCtrlFilter(targetSelector) {
        const container = document.querySelector(targetSelector);
        if (!container) return;
        const searchInput = document.querySelector('.ctrl-search-input[data-target="' + targetSelector + '"]');
        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const activeBtn = (targetSelector === '#editCtrlList') ? document.getElementById('editActiveOnlyBtn') : null;
        const activeOnly = activeBtn ? (activeBtn.getAttribute('data-active-only') === '1') : false;

        container.querySelectorAll('.ctrl-group').forEach(function (group) {
            let anyVisible = false;
            group.querySelectorAll('.ctrl-item').forEach(function (item) {
                const hay = item.dataset.search || '';
                const cb = item.querySelector('input[type="checkbox"]');
                const matchesQuery = (q === '' || hay.indexOf(q) !== -1);
                const matchesActive = (!activeOnly || (cb && cb.checked));
                const show = matchesQuery && matchesActive;
                item.style.display = show ? '' : 'none';
                if (show) anyVisible = true;
            });
            group.style.display = anyVisible ? '' : 'none';
        });
    }

    document.querySelectorAll('.ctrl-search-input').forEach(function (input) {
        input.addEventListener('input', function () {
            applyCtrlFilter(this.dataset.target);
        });
    });

    const editActiveOnlyBtn = document.getElementById('editActiveOnlyBtn');
    if (editActiveOnlyBtn) {
        editActiveOnlyBtn.addEventListener('click', function () {
            const next = this.getAttribute('data-active-only') === '1' ? '0' : '1';
            this.setAttribute('data-active-only', next);
            this.classList.toggle('btn-primary', next === '1');
            this.classList.toggle('btn-outline-primary', next !== '1');
            applyCtrlFilter('#editCtrlList');
            updateEditCtrlCount();
        });
    }

    document.querySelectorAll('.ctrl-group-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const group = this.closest('.ctrl-group');
            if (!group) return;
            const visibleCbs = [];
            group.querySelectorAll('.ctrl-item').forEach(function (item) {
                if (item.style.display !== 'none') {
                    const cb = item.querySelector('input[type="checkbox"]');
                    if (cb && !cb.disabled) visibleCbs.push(cb);
                }
            });
            const allChecked = visibleCbs.length > 0 && visibleCbs.every(cb => cb.checked);
            visibleCbs.forEach(cb => { cb.checked = !allChecked; });
            updateAddCtrlCount();
            updateEditCtrlCount();
        });
    });

    document.querySelectorAll('.ctrl-clear-all').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const container = document.querySelector(this.dataset.target);
            if (!container) return;
            container.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
                if (!cb.disabled) cb.checked = false;
            });
            updateAddCtrlCount();
            updateEditCtrlCount();
            if (this.dataset.target === '#editCtrlList') {
                applyCtrlFilter('#editCtrlList');
            }
        });
    });

    document.querySelectorAll('.add-ctrl-cb').forEach(function (cb) {
        cb.addEventListener('change', updateAddCtrlCount);
    });
    document.querySelectorAll('.edit-ctrl-cb').forEach(function (cb) {
        cb.addEventListener('change', updateEditCtrlCount);
    });

    const modal = document.getElementById('editPermission');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) return;

            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            const status = button.getAttribute('data-status');
            let controllers = [];
            let builtInControllers = [];
            try {
                controllers = JSON.parse(button.getAttribute('data-controllers') || '[]');
            } catch (e) {
                controllers = [];
            }
            try {
                builtInControllers = JSON.parse(button.getAttribute('data-builtin') || '[]');
            } catch (e) {
                builtInControllers = [];
            }

            currentEditBuiltInTotal = Array.isArray(builtInControllers) ? builtInControllers.length : 0;

            document.getElementById('editPermissionId').value = id;
            document.getElementById('edit_permission').value = name;

            if (status === "1") {
                document.getElementById('editStatusActive').checked = true;
            } else {
                document.getElementById('editStatusInactive').checked = true;
            }

            const searchInput = modal.querySelector('.ctrl-search-input');
            if (searchInput) {
                searchInput.value = '';
            }
            if (editActiveOnlyBtn) {
                editActiveOnlyBtn.setAttribute('data-active-only', '0');
                editActiveOnlyBtn.classList.remove('btn-primary');
                editActiveOnlyBtn.classList.add('btn-outline-primary');
            }

            modal.querySelectorAll('.edit-ctrl-cb').forEach(function (cb) {
                const label = cb.closest('.ctrl-check-label');
                const tag = label ? label.querySelector('.ctrl-item-builtin-tag') : null;
                const isBuiltIn = builtInControllers.indexOf(cb.value) !== -1;

                if (isBuiltIn) {
                    cb.checked = true;
                    cb.disabled = true;
                    cb.dataset.builtin = '1';
                    if (label) label.classList.add('is-builtin');
                    if (tag) tag.classList.remove('d-none');
                } else {
                    cb.disabled = false;
                    cb.dataset.builtin = '0';
                    cb.checked = controllers.indexOf(cb.value) !== -1;
                    if (label) label.classList.remove('is-builtin');
                    if (tag) tag.classList.add('d-none');
                }
            });

            applyCtrlFilter('#editCtrlList');
            updateEditCtrlCount();
        });
    }

    // Floating controller list tooltip/popover (supports DataTables pagination & .table-responsive without clipping)
    const popover = document.createElement('div');
    popover.id = 'ctrlPopoverCard';
    popover.className = 'ctrl-popover';
    popover.setAttribute('role', 'tooltip');
    popover.setAttribute('aria-hidden', 'true');
    popover.innerHTML =
        '<div class="ctrl-popover-arrow"></div>' +
        '<div class="ctrl-popover-header">' +
            '<div class="ctrl-popover-heading">' +
                '<span class="ctrl-popover-title"></span>' +
                '<span class="ctrl-popover-count"></span>' +
            '</div>' +
            '<div class="ctrl-popover-subtitle"></div>' +
        '</div>' +
        '<div class="ctrl-popover-body"><ul class="ctrl-popover-list"></ul></div>';
    document.body.appendChild(popover);

    const ttArrow = popover.querySelector('.ctrl-popover-arrow');
    const ttTitle = popover.querySelector('.ctrl-popover-title');
    const ttCount = popover.querySelector('.ctrl-popover-count');
    const ttSubtitle = popover.querySelector('.ctrl-popover-subtitle');
    const ttBody = popover.querySelector('.ctrl-popover-body');
    const ttList = popover.querySelector('.ctrl-popover-list');

    let activeTrigger = null;
    let isPinned = false;
    let hideTimer = null;

    function clearHideTimer() {
        if (hideTimer) {
            clearTimeout(hideTimer);
            hideTimer = null;
        }
    }

    function positionPopover(trigger) {
        if (!trigger) return;
        const rect = trigger.getBoundingClientRect();
        const gap = 10;
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const cardW = popover.offsetWidth;
        const cardH = popover.offsetHeight;

        const spaceAbove = rect.top - gap;
        const spaceBelow = vh - rect.bottom - gap;
        const placeTop = spaceAbove >= cardH || spaceAbove >= spaceBelow;

        popover.classList.toggle('is-top', placeTop);
        popover.classList.toggle('is-bottom', !placeTop);

        let top = placeTop ? (rect.top - cardH - gap) : (rect.bottom + gap);
        top = Math.max(8, Math.min(top, vh - cardH - 8));

        const triggerCenter = rect.left + rect.width / 2;
        let left = triggerCenter - cardW / 2;
        left = Math.max(12, Math.min(left, vw - cardW - 12));

        const arrowLeft = Math.max(18, Math.min(triggerCenter - left, cardW - 18));

        popover.style.top = top + 'px';
        popover.style.left = left + 'px';
        ttArrow.style.left = arrowLeft + 'px';
    }

    function showPopover(trigger) {
        clearHideTimer();
        let items = [];
        try {
            items = JSON.parse(trigger.getAttribute('data-tt-items') || '[]');
        } catch (e) {
            items = [];
        }
        if (!Array.isArray(items) || items.length === 0) return;

        activeTrigger = trigger;
        popover.setAttribute('data-theme', trigger.getAttribute('data-tt-theme') || 'builtin');
        ttTitle.textContent = trigger.getAttribute('data-tt-title') || 'Controllers';
        ttSubtitle.textContent = trigger.getAttribute('data-tt-subtitle') || '';
        ttCount.textContent = items.length + (items.length === 1 ? ' item' : ' items');

        ttList.textContent = '';
        items.forEach(function (ctrl, idx) {
            const li = document.createElement('li');
            li.className = 'ctrl-popover-item';

            const num = document.createElement('span');
            num.className = 'ctrl-popover-idx';
            num.textContent = String(idx + 1).padStart(2, '0');
            li.appendChild(num);

            const textWrap = document.createElement('span');
            const str = String(ctrl);
            const slashPos = str.lastIndexOf('\\');
            if (slashPos !== -1) {
                const ns = document.createElement('span');
                ns.className = 'ctrl-popover-ns';
                ns.textContent = str.slice(0, slashPos + 1);
                const cls = document.createElement('span');
                cls.className = 'ctrl-popover-name';
                cls.textContent = str.slice(slashPos + 1);
                textWrap.appendChild(ns);
                textWrap.appendChild(cls);
            } else {
                const cls = document.createElement('span');
                cls.className = 'ctrl-popover-name';
                cls.textContent = str;
                textWrap.appendChild(cls);
            }

            li.appendChild(textWrap);
            ttList.appendChild(li);
        });

        ttBody.scrollTop = 0;
        positionPopover(trigger);
        popover.classList.add('is-visible');
        popover.setAttribute('aria-hidden', 'false');
    }

    function hidePopover(immediate) {
        clearHideTimer();
        const doHide = function () {
            popover.classList.remove('is-visible');
            popover.setAttribute('aria-hidden', 'true');
            activeTrigger = null;
            isPinned = false;
        };
        if (immediate) {
            doHide();
        } else {
            hideTimer = setTimeout(doHide, 140);
        }
    }

    document.addEventListener('mouseover', function (e) {
        const trigger = e.target.closest('.ctrl-tooltip-trigger');
        if (!trigger) return;
        if (trigger !== activeTrigger) {
            isPinned = false;
            showPopover(trigger);
        } else {
            clearHideTimer();
        }
    });

    document.addEventListener('mouseout', function (e) {
        const trigger = e.target.closest('.ctrl-tooltip-trigger');
        if (!trigger || isPinned) return;
        if (trigger.contains(e.relatedTarget)) return;
        if (e.relatedTarget && popover.contains(e.relatedTarget)) return;
        hidePopover(false);
    });

    popover.addEventListener('mouseenter', clearHideTimer);
    popover.addEventListener('mouseleave', function (e) {
        if (isPinned) return;
        if (activeTrigger && activeTrigger.contains(e.relatedTarget)) return;
        hidePopover(false);
    });

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.ctrl-tooltip-trigger');
        if (trigger) {
            e.preventDefault();
            if (isPinned && activeTrigger === trigger) {
                hidePopover(true);
            } else {
                isPinned = true;
                showPopover(trigger);
            }
            return;
        }
        if (activeTrigger && !popover.contains(e.target)) {
            hidePopover(true);
        }
    });

    document.addEventListener('focusin', function (e) {
        const trigger = e.target.closest('.ctrl-tooltip-trigger');
        if (trigger) {
            showPopover(trigger);
        }
    });

    document.addEventListener('focusout', function (e) {
        const trigger = e.target.closest('.ctrl-tooltip-trigger');
        if (trigger && !isPinned) {
            hidePopover(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && activeTrigger) {
            hidePopover(true);
        }
    });

    window.addEventListener('scroll', function (e) {
        if (!activeTrigger) return;
        if (e.target && popover.contains(e.target)) return;
        if (!activeTrigger.isConnected) {
            hidePopover(true);
            return;
        }
        const rect = activeTrigger.getBoundingClientRect();
        if (rect.bottom < 0 || rect.top > window.innerHeight) {
            hidePopover(true);
            return;
        }
        positionPopover(activeTrigger);
    }, true);

    window.addEventListener('resize', function () {
        if (activeTrigger) positionPopover(activeTrigger);
    });
});
</script>
