<?php
$page_title = "Role & Permission";
$page = 'Role & Permission';
$show_breadcrumb = true;

$permById = [];
foreach ($permissions as $p) {
    $permById[(int) $p['id']] = $p;
}
?>

<!-- TOP ACTION BAR -->
<div class="row mb-4 align-items-center">
    <div class="col-lg-8">
        <p class="text-muted mb-0 small">
            <strong>Strict</strong> roles can only access routes covered by their assigned active permissions (any other route returns <code>403 Unauthorized</code>).
            <strong>Legacy</strong> roles retain existing hybrid rules.
        </p>
    </div>
    <div class="col-lg-4 text-end">
        <a href="<?= $GLOBALS['base_url'] ?>/permissions" class="btn btn-outline-secondary me-2">Manage Permissions</a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNewRole">Add Role</button>
    </div>
</div>

<!-- ROLE & PERMISSION TABLE -->
<div class="table-responsive">
    <table class="table table-bordered perm-table align-middle">
        <thead>
            <tr>
                <th class="thead-secondary text-light th_1" width="25%">Role</th>
                <th class="text-light">Permissions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($roles as $role): ?>
                <?php
                $roleId = (int) $role['role_id'];
                $isStrict = !empty($role['is_strict_rbac']);
                $rolePermIds = array_values(array_map('intval', $role['permissions'] ?? []));
                ?>
                <tr>
                    <td class="perm-module td_1">
                        <div class="d-flex flex-column gap-1">
                            <span class="fw-semibold"><?= htmlspecialchars($role["role_name"], ENT_QUOTES, 'UTF-8') ?></span>
                            <div>
                                <?php if ($roleId === 1): ?>
                                    <span class="badge bg-dark">Super Admin</span>
                                <?php elseif ($isStrict): ?>
                                    <span class="badge bg-success" title="Blocks all routes outside assigned permissions">Strict RBAC</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary" title="Existing legacy hybrid rules">Legacy</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>

                    <td class="perm-checkbox">
                        <?php if (!empty($rolePermIds)): ?>
                            <?php foreach ($rolePermIds as $perm_id): ?>
                                <?php
                                $permRow = $permById[$perm_id] ?? null;
                                if (!$permRow) {
                                    continue;
                                }
                                $isInactive = isset($permRow['status']) && (int) $permRow['status'] !== 1;
                                ?>
                                <label class="mb-2">
                                    <span class="<?= $isInactive ? 'opacity-50 text-decoration-line-through' : '' ?>">
                                        <?= htmlspecialchars($permRow['name'], ENT_QUOTES, 'UTF-8') ?>
                                        <?= $isInactive ? ' (Inactive)' : '' ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="text-muted">No Permissions</span>
                        <?php endif; ?>

                        <button type="button"
                            class="btn btn-primary permission-btn ms-2 edit-role-trigger"
                            data-bs-toggle="modal"
                            data-bs-target="#editRoleModal"
                            data-id="<?= $roleId ?>"
                            data-name="<?= htmlspecialchars($role['role_name'], ENT_QUOTES, 'UTF-8') ?>"
                            data-strict="<?= $isStrict ? '1' : '0' ?>"
                            data-permissions="<?= htmlspecialchars(json_encode($rolePermIds), ENT_QUOTES, 'UTF-8') ?>">
                            Edit
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- SINGLE SHARED EDIT ROLE MODAL -->
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Role: <span id="editRoleTitle"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="<?= $GLOBALS['base_url'] ?>/update-role" method="POST">
                    <input type="hidden" name="id" id="editRoleId">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="editRoleName">Role Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editRoleName" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <input type="hidden" name="is_strict_rbac" value="0">
                        <label class="strict-toggle-card is-inactive p-3 rounded mb-0" id="editStrictBox" for="editRoleStrict">
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <span class="strict-toggle-title fw-semibold">Enforce Strict Permissions Only</span>
                                    <span class="badge strict-status-badge bg-secondary" id="editStrictBadge">Inactive (Legacy)</span>
                                </div>
                                <span class="strict-switch flex-shrink-0">
                                    <input class="strict-switch-input" type="checkbox" name="is_strict_rbac" value="1" id="editRoleStrict">
                                    <span class="strict-switch-track"></span>
                                </span>
                            </div>
                            <small class="text-muted d-block mt-2" id="editStrictHelp">
                                Strict mode is OFF — this role uses legacy hybrid permission rules instead of strict route blocking.
                            </small>
                        </label>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <label class="form-label fw-semibold mb-0">
                                Permissions (<span id="editPermCount">0</span> selected)
                            </label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary perm-select-all" data-target="#editPermList">Select Visible</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary perm-clear-all" data-target="#editPermList">Clear All</button>
                            </div>
                        </div>
                        <input type="text" class="form-control form-control-sm mb-2 perm-search-input" data-target="#editPermList" placeholder="Search permissions...">
                        <div class="perm-checkbox-box border rounded p-2" id="editPermList">
                            <div class="row g-2">
                                <?php foreach ($permissions as $perm): ?>
                                    <?php $inactive = isset($perm['status']) && (int) $perm['status'] !== 1; ?>
                                    <div class="col-md-6 perm-item" data-search="<?= htmlspecialchars(strtolower($perm['name']), ENT_QUOTES, 'UTF-8') ?>">
                                        <label class="form-check d-flex align-items-center gap-2 p-1 rounded perm-check-label mb-0">
                                            <input type="checkbox" class="form-check-input mt-0 edit-role-perm-cb" name="permissions[]" value="<?= (int) $perm['id'] ?>">
                                            <span class="small <?= $inactive ? 'text-muted text-decoration-line-through' : '' ?>">
                                                <?= htmlspecialchars($perm['name'], ENT_QUOTES, 'UTF-8') ?>
                                                <?= $inactive ? ' (Inactive)' : '' ?>
                                            </span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-3">
                        <button type="submit" class="btn btn-success px-4">Update Role</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ADD NEW ROLE MODAL -->
<div class="modal fade" id="addNewRole" tabindex="-1" aria-labelledby="addNewRoleLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addNewRoleLabel">Add New Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="<?= $GLOBALS['base_url'] ?>/store-role" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="addRoleName">Role Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addRoleName" name="name" placeholder="New Role Name" required>
                    </div>

                    <div class="mb-3">
                        <input type="hidden" name="is_strict_rbac" value="0">
                        <label class="strict-toggle-card is-active p-3 rounded mb-0" id="addStrictBox" for="addRoleStrict">
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <span class="strict-toggle-title fw-semibold">Enforce Strict Permissions Only (Recommended)</span>
                                    <span class="badge strict-status-badge bg-success" id="addStrictBadge">Active</span>
                                </div>
                                <span class="strict-switch flex-shrink-0">
                                    <input class="strict-switch-input" type="checkbox" name="is_strict_rbac" value="1" id="addRoleStrict" checked>
                                    <span class="strict-switch-track"></span>
                                </span>
                            </div>
                            <small class="text-muted d-block mt-2" id="addStrictHelp">
                                Users with this role will ONLY be able to access routes covered by the permissions selected below (other routes return <code>403 Unauthorized</code>).
                            </small>
                        </label>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <label class="form-label fw-semibold mb-0">
                                Permissions (<span id="addPermCount">0</span> selected)
                            </label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary perm-select-all" data-target="#addPermList">Select Visible</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary perm-clear-all" data-target="#addPermList">Clear All</button>
                            </div>
                        </div>
                        <input type="text" class="form-control form-control-sm mb-2 perm-search-input" data-target="#addPermList" placeholder="Search permissions...">
                        <div class="perm-checkbox-box border rounded p-2" id="addPermList">
                            <div class="row g-2">
                                <?php foreach ($permissions as $permission): ?>
                                    <?php $inactive = isset($permission['status']) && (int) $permission['status'] !== 1; ?>
                                    <div class="col-md-6 perm-item" data-search="<?= htmlspecialchars(strtolower($permission['name']), ENT_QUOTES, 'UTF-8') ?>">
                                        <label class="form-check d-flex align-items-center gap-2 p-1 rounded perm-check-label mb-0">
                                            <input type="checkbox" class="form-check-input mt-0 add-role-perm-cb" name="permissions[]" value="<?= (int) $permission['id'] ?>">
                                            <span class="small <?= $inactive ? 'text-muted text-decoration-line-through' : '' ?>">
                                                <?= htmlspecialchars($permission['name'], ENT_QUOTES, 'UTF-8') ?>
                                                <?= $inactive ? ' (Inactive)' : '' ?>
                                            </span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="submit__btn text-center">
                        <button type="submit" class="btn btn-primary px-4">Create Role</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    .perm-checkbox-box {
        max-height: 290px;
        overflow-y: auto;
        background: #fff;
    }
    .perm-check-label {
        cursor: pointer;
    }
    .perm-check-label:hover {
        background: #f1f5f9;
    }
    .strict-toggle-card {
        display: block;
        cursor: pointer;
        border: 1.5px solid #dee2e6;
        background-color: #f8fafc;
        transition: background-color 0.2s ease, border-color 0.2s ease;
        user-select: none;
    }
    .strict-toggle-card:hover:not(.is-disabled) {
        border-color: #adb5bd;
    }
    .strict-toggle-card.is-active {
        background-color: #f0fdf4;
        border-color: #86efac;
    }
    .strict-toggle-card.is-active:hover {
        border-color: #198754;
    }
    .strict-toggle-card.is-active .strict-toggle-title {
        color: #14532d;
    }
    .strict-toggle-card.is-inactive .strict-toggle-title {
        color: #495057;
    }
    .strict-toggle-card.is-disabled {
        cursor: not-allowed;
        background-color: #f1f5f9;
        border-color: #cbd5e1;
        opacity: 0.85;
    }
    .strict-toggle-card.is-disabled .strict-toggle-title {
        color: #64748b;
    }
    .strict-status-badge {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.3em 0.65em;
        border-radius: 999px;
        letter-spacing: 0.01em;
    }
    .strict-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        width: 46px;
        height: 24px;
    }
    .strict-switch-input {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
        margin: 0;
    }
    .strict-switch-track {
        position: relative;
        display: block;
        width: 46px;
        height: 24px;
        border-radius: 999px;
        background-color: #cbd5e1;
        transition: background-color 0.2s ease, box-shadow 0.2s ease;
    }
    .strict-switch-track::after {
        content: "";
        position: absolute;
        top: 3px;
        left: 3px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background-color: #fff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
        transition: transform 0.2s ease;
    }
    .strict-switch-input:checked + .strict-switch-track {
        background-color: #198754;
    }
    .strict-switch-input:checked + .strict-switch-track::after {
        transform: translateX(22px);
    }
    .strict-switch-input:focus-visible + .strict-switch-track {
        box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.28);
    }
    .strict-switch-input:disabled + .strict-switch-track {
        background-color: #cbd5e1;
        opacity: 0.65;
    }
</style>

<script>
document.addEventListener("DOMContentLoaded", function () {
    function updateCount(containerSelector, countSelector) {
        const container = document.querySelector(containerSelector);
        const counter = document.querySelector(countSelector);
        if (!container || !counter) return;
        counter.textContent = container.querySelectorAll('input[type="checkbox"]:checked').length;
    }

    document.querySelectorAll('.perm-search-input').forEach(function (input) {
        input.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            const container = document.querySelector(this.dataset.target);
            if (!container) return;
            container.querySelectorAll('.perm-item').forEach(function (item) {
                const hay = item.dataset.search || '';
                item.style.display = (q === '' || hay.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    });

    document.querySelectorAll('.perm-select-all').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const container = document.querySelector(this.dataset.target);
            if (!container) return;
            container.querySelectorAll('.perm-item').forEach(function (item) {
                if (item.style.display !== 'none') {
                    const cb = item.querySelector('input[type="checkbox"]');
                    if (cb) cb.checked = true;
                }
            });
            updateCount('#addPermList', '#addPermCount');
            updateCount('#editPermList', '#editPermCount');
        });
    });

    document.querySelectorAll('.perm-clear-all').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const container = document.querySelector(this.dataset.target);
            if (!container) return;
            container.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
                cb.checked = false;
            });
            updateCount('#addPermList', '#addPermCount');
            updateCount('#editPermList', '#editPermCount');
        });
    });

    document.querySelectorAll('.add-role-perm-cb').forEach(function (cb) {
        cb.addEventListener('change', function () { updateCount('#addPermList', '#addPermCount'); });
    });
    document.querySelectorAll('.edit-role-perm-cb').forEach(function (cb) {
        cb.addEventListener('change', function () { updateCount('#editPermList', '#editPermCount'); });
    });

    function syncStrictToggle(checkbox, box, badge, help, onHelpHtml) {
        if (!checkbox || !box || !badge || !help) return;
        box.classList.remove('is-active', 'is-inactive', 'is-disabled');

        if (checkbox.disabled) {
            box.classList.add('is-disabled');
            badge.className = 'badge strict-status-badge bg-dark';
            badge.textContent = 'Full Access';
            help.textContent = 'Super Admin always retains full system access.';
        } else if (checkbox.checked) {
            box.classList.add('is-active');
            badge.className = 'badge strict-status-badge bg-success';
            badge.textContent = 'Active';
            help.innerHTML = onHelpHtml;
        } else {
            box.classList.add('is-inactive');
            badge.className = 'badge strict-status-badge bg-secondary';
            badge.textContent = 'Inactive (Legacy)';
            help.textContent = 'Strict mode is OFF — this role uses legacy hybrid permission rules instead of strict route blocking.';
        }
    }

    const addStrictCb = document.getElementById('addRoleStrict');
    const addStrictBox = document.getElementById('addStrictBox');
    const addStrictBadge = document.getElementById('addStrictBadge');
    const addStrictHelp = document.getElementById('addStrictHelp');
    const addOnHelpHtml = 'Users with this role will ONLY be able to access routes covered by the permissions selected below (other routes return <code>403 Unauthorized</code>).';

    if (addStrictCb) {
        const updateAddStrict = function () {
            syncStrictToggle(addStrictCb, addStrictBox, addStrictBadge, addStrictHelp, addOnHelpHtml);
        };
        addStrictCb.addEventListener('change', updateAddStrict);
        updateAddStrict();
    }

    const editStrictCb = document.getElementById('editRoleStrict');
    const editStrictBox = document.getElementById('editStrictBox');
    const editStrictBadge = document.getElementById('editStrictBadge');
    const editStrictHelp = document.getElementById('editStrictHelp');
    const editOnHelpHtml = 'Strict mode is ON — users with this role will receive <code>403 Unauthorized</code> on any route outside the checked permissions below.';

    if (editStrictCb) {
        editStrictCb.addEventListener('change', function () {
            syncStrictToggle(editStrictCb, editStrictBox, editStrictBadge, editStrictHelp, editOnHelpHtml);
        });
    }

    const editModal = document.getElementById('editRoleModal');
    if (editModal) {
        editModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;

            const roleId = parseInt(btn.getAttribute('data-id') || '0', 10);
            const roleName = btn.getAttribute('data-name') || '';
            const isStrict = btn.getAttribute('data-strict') === '1';
            let permIds = [];
            try {
                permIds = JSON.parse(btn.getAttribute('data-permissions') || '[]').map(Number);
            } catch (e) {
                permIds = [];
            }

            document.getElementById('editRoleId').value = roleId;
            document.getElementById('editRoleName').value = roleName;
            document.getElementById('editRoleTitle').textContent = roleName;

            if (editStrictCb) {
                if (roleId === 1) {
                    editStrictCb.checked = false;
                    editStrictCb.disabled = true;
                } else {
                    editStrictCb.disabled = false;
                    editStrictCb.checked = isStrict;
                }
                syncStrictToggle(editStrictCb, editStrictBox, editStrictBadge, editStrictHelp, editOnHelpHtml);
            }

            // Reset search filter
            const searchInput = editModal.querySelector('.perm-search-input');
            if (searchInput) {
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
            }

            // Check assigned permissions
            editModal.querySelectorAll('.edit-role-perm-cb').forEach(function (cb) {
                cb.checked = permIds.indexOf(parseInt(cb.value, 10)) !== -1;
            });

            updateCount('#editPermList', '#editPermCount');
        });
    }
});
</script>
