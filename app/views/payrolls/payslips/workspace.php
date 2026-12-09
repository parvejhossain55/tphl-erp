<?php
$page = "Payroll Workplace";
?>
<style>
.swal2-container { z-index: 1000005 !important; }
#workspaceTable thead th:first-child::before,
#workspaceTable thead th:first-child::after,
.dataTables_scrollHead thead th:first-child::before,
.dataTables_scrollHead thead th:first-child::after {
    display: none !important;
    content: none !important;
}
#workspaceTable thead th:first-child,
.dataTables_scrollHead thead th:first-child {
    background-image: none !important;
    padding-left: 10px !important;
    padding-right: 10px !important;
    cursor: default !important;
}
#tipsoiNoticeBanner i {
    position: static !important;
    transform: none !important;
    left: auto !important;
    top: auto !important;
}
</style>
<?php
$show_breadcrumb = true;

$_filterType      = !empty($filterType) ? $filterType : (!empty($_GET['filter_type']) ? $_GET['filter_type'] : 'monthly');
$_selectedYear    = !empty($selectedYear) ? $selectedYear : (!empty($_GET['year']) ? $_GET['year'] : date('Y'));
$_selectedMonth   = !empty($selectedMonth) ? $selectedMonth : (!empty($_GET['month']) ? $_GET['month'] : date('m'));
$_defaultEndDt    = sprintf('%04d-%02d-25', (int)$_selectedYear, (int)$_selectedMonth);
$_prevYr          = ((int)$_selectedMonth === 1) ? ((int)$_selectedYear - 1) : (int)$_selectedYear;
$_prevMo          = ((int)$_selectedMonth === 1) ? 12 : ((int)$_selectedMonth - 1);
$_defaultStartDt  = sprintf('%04d-%02d-26', $_prevYr, $_prevMo);
$_fromDate        = !empty($selectedFromDate) ? $selectedFromDate : (!empty($_GET['from_date']) ? $_GET['from_date'] : $_defaultStartDt);
$_toDate          = !empty($selectedToDate) ? $selectedToDate : (!empty($_GET['to_date']) ? $_GET['to_date'] : $_defaultEndDt);
$_selectedProject = !empty($selectedProject) ? $selectedProject : ($_GET['payroll_project_id'] ?? '');

$currentRoleId = (int)($_SESSION['user']['role_id'] ?? 0);
$currentRoleName = strtolower(trim($_SESSION['user']['role_name'] ?? ''));
$isManagement = in_array($currentRoleId, [1, 3, 4, 20, 30, 33, 35]) 
             || strpos($currentRoleName, 'admin') !== false 
             || strpos($currentRoleName, 'management') !== false 
             || strpos($currentRoleName, 'hr') !== false;

$selectedProjectObj = null;
if (!empty($payroll_projects) && !empty($_selectedProject)) {
    foreach ($payroll_projects as $pObj) {
        if ((int)$pObj['id'] === (int)$_selectedProject) {
            $selectedProjectObj = $pObj;
            break;
        }
    }
}
$selectedProjectName = $selectedProjectObj['name'] ?? '';
?>

<script>
// Global Vanilla JS functions for Payroll Project deletion (defined upfront before buttons render)
window.confirmDeletePayrollProject = function(projId, projName) {
    projId = parseInt(projId, 10);
    if (!projId) return;
    projName = projName || 'this project';

    var manageModalEl = document.getElementById('manageProjectsModal');
    var wasModalOpen = false;
    if (manageModalEl && (manageModalEl.classList.contains('show') || (typeof $ !== 'undefined' && $(manageModalEl).is(':visible')))) {
        wasModalOpen = true;
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var modalInst = bootstrap.Modal.getInstance(manageModalEl);
            if (modalInst) {
                modalInst.hide();
            } else {
                manageModalEl.classList.remove('show');
                manageModalEl.style.display = 'none';
            }
        } else if (typeof $ !== 'undefined') {
            $(manageModalEl).modal('hide');
        } else {
            manageModalEl.classList.remove('show');
            manageModalEl.style.display = 'none';
        }
    }

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Delete Payroll Project?',
            html: 'Are you sure you want to delete <strong>"' + projName + '"</strong>?<br><br>' +
                   '<span class="text-danger fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i> Warning:</span> ' +
                   'All saved workplace calculations, payslips, and attendance overrides linked to this project will be deleted permanently. ' +
                   '<br><small class="text-muted">(Meal Tracker records will remain safe and unlinked.)</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: '<i class="fa-solid fa-trash-can me-1"></i> Yes, Delete Project',
            cancelButtonText: 'Cancel'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.executeDeleteProject(projId);
            } else if (wasModalOpen && manageModalEl) {
                setTimeout(function() {
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        var modalInst = bootstrap.Modal.getOrCreateInstance(manageModalEl);
                        modalInst.show();
                    } else if (typeof $ !== 'undefined') {
                        $(manageModalEl).modal('show');
                    } else {
                        manageModalEl.classList.add('show');
                        manageModalEl.style.display = 'block';
                    }
                }, 200);
            }
        });
    } else {
        if (confirm('Are you sure you want to delete "' + projName + '"?\n\nWarning: All saved workplace calculations, payslips, and attendance overrides linked to this project will be deleted permanently.')) {
            window.executeDeleteProject(projId);
        } else if (wasModalOpen && manageModalEl) {
            if (typeof $ !== 'undefined') $(manageModalEl).modal('show');
        }
    }
};

window.executeDeleteProject = function(projId) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Deleting...',
            text: 'Deleting project and clearing related records...',
            allowOutsideClick: false,
            didOpen: function() {
                Swal.showLoading();
            }
        });
    }

    var baseUrl = '<?= $GLOBALS['base_url'] ?? '' ?>';
    var postUrl = baseUrl ? (baseUrl + '/delete-payroll-project') : '/delete-payroll-project';

    var formData = new FormData();
    formData.append('project_id', projId);
    formData.append('is_ajax', '1');

    fetch(postUrl, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res && res.success) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Deleted!',
                    text: res.message || 'Payroll project deleted successfully.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(function() {
                    window.location.href = baseUrl + '<?= !empty($isHrmV2Mode) ? '/hrm-v2/payroll' : '/payroll-workspace' ?>';
                });
            } else {
                alert(res.message || 'Payroll project deleted successfully.');
                window.location.href = baseUrl + '<?= !empty($isHrmV2Mode) ? '/hrm-v2/payroll' : '/payroll-workspace' ?>';
            }
        } else {
            var errMsg = (res && res.message) || 'Failed to delete payroll project.';
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error', errMsg, 'error');
            } else {
                alert('Error: ' + errMsg);
            }
        }
    })
    .catch(function(err) {
        console.error('Delete project error:', err);
        if (typeof Swal !== 'undefined') {
            Swal.fire('Error', 'Connection failed or server error occurred.', 'error');
        } else {
            alert('Connection failed or server error occurred.');
        }
    });
};
</script>


<!-- Filter Section (Compact Single-Line Bar) -->
<div class="bg-white rounded-3 px-3 py-2 mb-3" style="border: 1px solid #e9ecef; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
    <form method="GET" action="<?= $GLOBALS['base_url'] ?><?= !empty($isHrmV2Mode) ? '/hrm-v2/payroll' : '/payroll-workspace' ?>" class="d-flex align-items-end justify-content-between flex-wrap" style="gap: 10px;" id="workspaceFilterForm">

        <!-- Hidden: carries filter_type on submit -->
        <input type="hidden" name="filter_type" id="filterTypeInput" value="<?= htmlspecialchars($_filterType) ?>">
        <input type="hidden" name="meal_project_id" id="mealProjectInput" value="<?= htmlspecialchars($selectedMealProjectId ?? '') ?>">

        <div class="d-flex align-items-end flex-wrap" style="gap: 10px; flex: 1 1 auto;">
            <!-- Filter Type Toggle -->
            <div style="width: 125px;">
                <label class="form-label fw-semibold text-muted mb-1" style="font-size: 11.5px;">Filter Type</label>
                <select class="form-select form-select-sm text-dark fw-medium" id="filterTypeSelect" style="height: 32px; font-size: 12.5px; border-color: #dee2e6;">
                    <option value="monthly" <?= $_filterType === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                    <option value="custom"  <?= $_filterType === 'custom'  ? 'selected' : '' ?>>Custom Range</option>
                </select>
            </div>

            <!-- Monthly: Year + Month -->
            <div id="monthlyContainer" <?= $_filterType === 'custom' ? 'style="display:none;"' : '' ?>>
                <div class="d-flex align-items-end" style="gap: 6px;">
                    <div style="width: 92px;">
                        <label class="form-label fw-semibold text-muted mb-1" style="font-size: 11.5px;">Year</label>
                        <select class="form-select form-select-sm text-dark fw-medium" name="year" id="year" style="height: 32px; font-size: 12.5px; border-color: #dee2e6;">
                            <?php
                            $startYear = 2020;
                            $endYear   = 2035;
                            for ($y = $startYear; $y <= $endYear; $y++): ?>
                                <option value="<?= $y ?>" <?= $y == $_selectedYear ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div style="width: 125px;">
                        <label class="form-label fw-semibold text-muted mb-1" style="font-size: 11.5px;">Month</label>
                        <select class="form-select form-select-sm text-dark fw-medium" name="month" id="month" style="height: 32px; font-size: 12.5px; border-color: #dee2e6;">
                            <?php
                            for ($m = 1; $m <= 12; $m++):
                                $monthNum  = str_pad($m, 2, "0", STR_PAD_LEFT);
                                $monthName = date('F', mktime(0, 0, 0, $m, 1)); ?>
                                <option value="<?= $monthNum ?>" <?= $monthNum == str_pad($_selectedMonth, 2, "0", STR_PAD_LEFT) ? 'selected' : '' ?>><?= $monthName ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Custom Range: From Date + To Date -->
            <div id="customContainer" <?= $_filterType !== 'custom' ? 'style="display:none;"' : '' ?>>
                <div class="d-flex align-items-end" style="gap: 6px;">
                    <div style="width: 132px;">
                        <label class="form-label fw-semibold text-muted mb-1" style="font-size: 11.5px;">From Date</label>
                        <input type="date" class="form-control form-control-sm text-dark" name="from_date" id="fromDate" value="<?= htmlspecialchars($_fromDate) ?>" style="height: 32px; font-size: 12px; border-color: #dee2e6;">
                    </div>
                    <div style="width: 132px;">
                        <label class="form-label fw-semibold text-muted mb-1" style="font-size: 11.5px;">To Date</label>
                        <input type="date" class="form-control form-control-sm text-dark" name="to_date" id="toDate" value="<?= htmlspecialchars($_toDate) ?>" style="height: 32px; font-size: 12px; border-color: #dee2e6;">
                    </div>
                </div>
            </div>

            <!-- Payroll Project + Actions -->
            <div>
                <label class="form-label fw-semibold text-muted mb-1" for="payrollProject" style="font-size: 11.5px;">Payroll Project</label>
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <select class="form-select form-select-sm text-dark fw-medium" name="payroll_project_id" id="payrollProject" style="width: 175px; height: 32px; font-size: 12.5px; border-color: #dee2e6;">
                        <option value="">Select Payroll Project</option>
                        <?php if (!empty($payroll_projects)): ?>
                            <?php foreach ($payroll_projects as $proj): ?>
                                <option value="<?= htmlspecialchars($proj['id']) ?>"
                                    data-date="<?= htmlspecialchars($proj['date'] ?? '') ?>"
                                    data-iscustom="<?= htmlspecialchars($proj['is_custom_date'] ?? '0') ?>"
                                    data-start="<?= htmlspecialchars($proj['start_date'] ?? '') ?>"
                                    data-end="<?= htmlspecialchars($proj['end_date'] ?? '') ?>"
                                    <?= (!empty($_selectedProject) && (int)$_selectedProject == (int)$proj['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($proj['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold d-inline-flex align-items-center text-nowrap" data-bs-toggle="modal"
                        data-bs-target="#createProjectModal" style="height: 32px; font-size: 12px; padding: 0 9px; gap: 4px;">
                        <i class="fa-solid fa-plus"></i><span>Create</span>
                    </button>
                    <?php if ($isManagement): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold d-inline-flex align-items-center text-nowrap" data-bs-toggle="modal"
                            data-bs-target="#manageProjectsModal" style="height: 32px; font-size: 12px; padding: 0 9px; gap: 4px;" title="Manage & Delete Payroll Projects">
                            <i class="fa-solid fa-folder-tree"></i><span>Manage</span>
                        </button>
                        <?php if (!empty($_selectedProject) && !empty($selectedProjectName)): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger fw-semibold d-inline-flex align-items-center text-nowrap btn-delete-payroll-proj"
                                data-id="<?= (int)$_selectedProject ?>"
                                data-name="<?= htmlspecialchars($selectedProjectName, ENT_QUOTES) ?>"
                                onclick="confirmDeletePayrollProject(<?= (int)$_selectedProject ?>, '<?= htmlspecialchars(addslashes($selectedProjectName), ENT_QUOTES) ?>')"
                                style="height: 32px; font-size: 12px; padding: 0 9px; gap: 4px;" title="Delete this Payroll Project">
                                <i class="fa-regular fa-trash-can"></i><span>Delete</span>
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Linked Meal Tracker (Auto-linked) -->
            <div style="min-width: 190px; max-width: 245px; flex: 1 1 190px;">
                <label class="form-label fw-semibold text-muted mb-1" style="font-size: 11.5px;"><i class="fa-solid fa-utensils me-1 text-primary"></i>Linked Meal Tracker</label>
                <?php if (!empty($activeMealProject)): ?>
                    <div class="rounded px-2.5 d-flex align-items-center justify-content-between"
                         style="height: 32px; padding: 0 10px; font-size: 12px; background-color: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;"
                         title="Auto-linked Meal Project: <?= htmlspecialchars($activeMealProject['name']) ?> (<?= date('d M', strtotime($activeMealProject['from_date'])) ?> - <?= date('d M Y', strtotime($activeMealProject['to_date'])) ?>)">
                        <span class="text-truncate fw-semibold"><i class="fa-solid fa-circle-check me-1"></i><?= htmlspecialchars($activeMealProject['name']) ?></span>
                        <span class="badge bg-success text-white ms-2" style="font-size: 9.5px; padding: 2px 6px;">Linked</span>
                    </div>
                <?php else: ?>
                    <div class="rounded px-2.5 d-flex align-items-center justify-content-between"
                         style="height: 32px; padding: 0 10px; font-size: 12px; background-color: #f8fafc; color: #64748b; border: 1px solid #e2e8f0;"
                         title="No Meal Tracker matched for this cycle">
                        <span class="text-truncate"><i class="fa-solid fa-circle-info me-1"></i>No Meal Tracker</span>
                        <span class="badge bg-secondary text-white ms-2" style="font-size: 9.5px; padding: 2px 6px;">None</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Search & Reset Buttons -->
        <div class="d-flex align-items-center" style="gap: 6px;">
            <button type="submit" class="btn btn-sm btn-primary fw-semibold d-inline-flex align-items-center" style="height: 32px; font-size: 12px; padding: 0 12px; gap: 5px;">
                <i class="fa-solid fa-magnifying-glass"></i><span>Search</span>
            </button>
            <a href="<?= $GLOBALS['base_url'] ?><?= !empty($isHrmV2Mode) ? '/hrm-v2/payroll' : '/payroll-workspace' ?>" class="btn btn-sm btn-outline-secondary fw-semibold d-inline-flex align-items-center" style="height: 32px; font-size: 12px; padding: 0 10px; gap: 5px;">
                <i class="fa-solid fa-rotate-left"></i><span>Reset</span>
            </a>
        </div>

    </form>
</div>

<script>
(function () {
    const filterTypeSelect  = document.getElementById('filterTypeSelect');
    const filterTypeInput   = document.getElementById('filterTypeInput');
    const monthlyContainer  = document.getElementById('monthlyContainer');
    const customContainer   = document.getElementById('customContainer');
    const yearSel           = document.getElementById('year');
    const monthSel          = document.getElementById('month');
    const fromDateInput     = document.getElementById('fromDate');
    const toDateInput       = document.getElementById('toDate');
    const projectSelect     = document.getElementById('payrollProject');

    function applyFilterType(type) {
        filterTypeInput.value = type;
        if (type === 'custom') {
            monthlyContainer.style.display = 'none';
            customContainer.style.display  = '';
            // disable monthly fields so they are not submitted
            if (yearSel)  yearSel.disabled  = true;
            if (monthSel) monthSel.disabled = true;
            // enable custom fields
            if (fromDateInput) fromDateInput.disabled = false;
            if (toDateInput)   toDateInput.disabled   = false;
        } else {
            monthlyContainer.style.display = '';
            customContainer.style.display  = 'none';
            if (yearSel)      yearSel.disabled      = false;
            if (monthSel)     monthSel.disabled      = false;
            if (fromDateInput) fromDateInput.disabled = true;
            if (toDateInput)   toDateInput.disabled   = true;
        }
    }

    // Init on load
    applyFilterType(filterTypeSelect.value);

    filterTypeSelect.addEventListener('change', function () {
        applyFilterType(this.value);
    });

    // Auto-sync Project Date (keep existing behaviour and handle custom projects)
    if (projectSelect) {
        projectSelect.addEventListener('change', function () {
            const selectedOpt = this.options[this.selectedIndex];
            if (selectedOpt && selectedOpt.value) {
                const isCustom = selectedOpt.getAttribute('data-iscustom') === '1';
                
                if (isCustom) {
                    filterTypeSelect.value = 'custom';
                    applyFilterType('custom');
                    const startDateVal = selectedOpt.getAttribute('data-start');
                    if (fromDateInput) fromDateInput.value = startDateVal;
                    if (toDateInput) toDateInput.value = selectedOpt.getAttribute('data-end');
                    if (startDateVal) {
                        const parts = startDateVal.split('-');
                        if (parts.length >= 2) {
                            if (yearSel)  yearSel.value  = parts[0];
                            if (monthSel) monthSel.value = parts[1];
                        }
                    }
                } else {
                    const dateVal = selectedOpt.getAttribute('data-date');
                    if (dateVal) {
                        filterTypeSelect.value = 'monthly';
                        applyFilterType('monthly');
                        const parts = dateVal.split('-');
                        if (parts.length >= 2) {
                            if (yearSel)  yearSel.value  = parts[0];
                            if (monthSel) monthSel.value = parts[1];
                        }
                    }
                }
            }
            setTimeout(() => document.getElementById('workspaceFilterForm').submit(), 50);
        });
    }
})();
</script>

<!-- Create Project Modal -->
<?php $hasMissingJoinDates = !empty($missingJoiningDateEmployees) && is_array($missingJoiningDateEmployees); ?>
<div class="modal fade" id="createProjectModal" tabindex="-1" aria-labelledby="createProjectModalLabel"
    aria-hidden="true">
    <div class="modal-dialog <?= $hasMissingJoinDates ? 'modal-lg' : '' ?>">
        <div class="modal-content">
            <form id="createPayrollProjectForm" action="<?= $GLOBALS['base_url'] ?>/payroll-project-store" method="POST" <?= $hasMissingJoinDates ? 'onsubmit="alert(\'Joining Date ছাড়া নতুন Payroll Project তৈরি করা যাবে না। অনুগ্রহ করে তালিকাভুক্ত এমপ্লয়িদের Joining Date সেট করুন।\'); return false;"' : '' ?>>
                <div class="modal-header">
                    <h5 class="modal-title" id="createProjectModalLabel"><i
                            class="fa-solid fa-folder-plus me-2"></i>Create Payroll Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    <?php if ($hasMissingJoinDates): ?>
                        <div class="rounded-3 p-3 mb-3" style="display: block !important; width: 100%; background-color: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626;">
                            <div class="d-flex align-items-start justify-content-between mb-2" style="gap: 10px;">
                                <div class="d-flex align-items-start" style="gap: 10px; flex: 1 1 auto;">
                                    <i class="fa-solid fa-triangle-exclamation text-danger mt-1" style="font-size: 16px; flex-shrink: 0;"></i>
                                    <div style="flex: 1 1 auto;">
                                        <div class="fw-bold text-danger mb-1" style="font-size: 13.5px; line-height: 1.3;">
                                            Joining Date Missing (<?= count($missingJoiningDateEmployees) ?> Employee<?= count($missingJoiningDateEmployees) > 1 ? 's' : '' ?>)!
                                        </div>
                                        <div class="text-dark" style="font-size: 12px; line-height: 1.45;">
                                            নিচের অ্যাক্টিভ এমপ্লয়িদের প্রোফাইলে <strong>Joining Date</strong> সেট করা নেই (NULL)। ভুল সাইকেলে এমপ্লয়ি চলে আসা রোধ করতে তাদের Joining Date সেট না করা পর্যন্ত নতুন Payroll Project তৈরি করা যাবে না:
                                        </div>
                                    </div>
                                </div>
                                <button type="button" onclick="window.location.reload();" class="btn btn-sm btn-outline-secondary bg-white d-inline-flex align-items-center fw-semibold flex-shrink-0" style="height: 26px; font-size: 11px; padding: 0 8px; gap: 4px;" title="Joining Date সেট করার পর রিফ্রেশ করুন">
                                    <i class="fa-solid fa-arrows-rotate" style="font-size: 10px;"></i><span>Refresh</span>
                                </button>
                            </div>
                            <div class="bg-white rounded border" style="width: 100%; max-height: 185px; overflow-y: auto; border-color: #f1f5f9 !important;">
                                <table class="table table-sm table-hover mb-0 align-middle" style="width: 100%; font-size: 12px;">
                                    <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
                                        <tr>
                                            <th class="ps-3 py-1.5" style="width: 16%; white-space: nowrap;">Emp ID</th>
                                            <th class="py-1.5" style="width: 30%;">Full Name</th>
                                            <th class="py-1.5" style="width: 36%;">Department / Designation</th>
                                            <th class="text-end pe-3 py-1.5" style="width: 18%; white-space: nowrap;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($missingJoiningDateEmployees as $mjEmp): ?>
                                            <tr>
                                                <td class="ps-3 fw-bold text-danger" style="white-space: nowrap;"><?= htmlspecialchars($mjEmp['employee_id'] ?: 'N/A') ?></td>
                                                <td class="fw-semibold text-dark"><?= htmlspecialchars($mjEmp['full_name']) ?></td>
                                                <td class="text-muted" style="font-size: 11.5px;"><?= htmlspecialchars(($mjEmp['department_name'] ?? 'N/A') . ' • ' . ($mjEmp['designation_name'] ?? 'N/A')) ?></td>
                                                <td class="text-end pe-3" style="white-space: nowrap;">
                                                    <a href="<?= $GLOBALS['base_url'] ?>/edit-employee/<?= (int)$mjEmp['id'] ?>?return_url=<?= urlencode($GLOBALS['base_url'] . '/payroll-workspace') ?>" target="_blank"
                                                       onclick="window.__pendingJoinDateFix = true;"
                                                       class="btn btn-sm btn-outline-danger d-inline-flex align-items-center fw-semibold"
                                                       style="height: 24px; font-size: 11px; padding: 0 8px; gap: 4px; white-space: nowrap;">
                                                        <i class="fa-solid fa-user-pen" style="font-size: 10px;"></i><span>Set Date</span>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="form__group mb-3">
                        <label class="form-label" style="font-weight: 600;">Project Name <span
                                class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Enter project name" required <?= $hasMissingJoinDates ? 'disabled' : '' ?>>
                    </div>
                    <div class="form__group mb-3">
                        <label class="form-label" style="font-weight: 600;">Project Type <span
                                class="text-danger">*</span></label>
                        <select name="project_type" id="createProjectType" class="form-select" required <?= $hasMissingJoinDates ? 'disabled' : '' ?>>
                            <option value="monthly">Monthly</option>
                            <option value="custom">Custom Date Range</option>
                        </select>
                    </div>

                    <!-- Monthly -->
                    <div class="form__group mb-3" id="createMonthlyContainer">
                        <label class="form-label" style="font-weight: 600;">Project Month/Year <span
                                class="text-danger">*</span></label>
                        <input type="month" name="date" id="createProjectDate" class="form-control" <?= $hasMissingJoinDates ? 'disabled' : '' ?>>
                    </div>

                    <!-- Custom Range -->
                    <div class="row mb-3" id="createCustomContainer" style="display: none;">
                        <div class="col-6">
                            <label class="form-label" style="font-weight: 600;">Start Date <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" id="createProjectStart" class="form-control" <?= $hasMissingJoinDates ? 'disabled' : '' ?>>
                        </div>
                        <div class="col-6">
                            <label class="form-label" style="font-weight: 600;">End Date <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" id="createProjectEnd" class="form-control" <?= $hasMissingJoinDates ? 'disabled' : '' ?>>
                        </div>
                    </div>

                    <!-- Linked Meal Tracker Cycle Preview -->
                    <div class="p-3 mb-3 rounded border bg-light d-flex align-items-start gap-2" id="createMealCyclePreviewBox">
                        <i class="fa-solid fa-utensils text-success fs-5 mt-1"></i>
                        <div>
                            <div class="fw-bold text-dark small" id="createMealCycleTitle">Linked Meal Cycle: (Calculating...)</div>
                            <div class="text-muted" style="font-size: 12px;" id="createMealCycleDesc">
                                <i class="fa-solid fa-arrows-rotate text-primary me-1"></i> Matching Meal Project will be auto-linked or auto-created in Meal Tracker with live attendance synced.
                            </div>
                        </div>
                    </div>

                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            const hasMissingJoinDates = <?= $hasMissingJoinDates ? 'true' : 'false' ?>;
                            const pForm = document.getElementById('createPayrollProjectForm');
                            const pBtn = document.getElementById('btnSavePayrollProject');
                            const pType = document.getElementById('createProjectType');
                            const mCont = document.getElementById('createMonthlyContainer');
                            const cCont = document.getElementById('createCustomContainer');
                            const pDate = document.getElementById('createProjectDate');
                            const pStart = document.getElementById('createProjectStart');
                            const pEnd = document.getElementById('createProjectEnd');
                            const mTitle = document.getElementById('createMealCycleTitle');
                            const mDesc = document.getElementById('createMealCycleDesc');

                            // If user clicked "Set Date" (opened in new tab) and returns to this tab, auto-reload so updated joining dates take effect immediately
                            if (hasMissingJoinDates) {
                                window.addEventListener('focus', function() {
                                    if (window.__pendingJoinDateFix) {
                                        window.__pendingJoinDateFix = false;
                                        window.location.reload();
                                    }
                                });
                            }

                            // Default to current year-month
                            if (!pDate.value) {
                                const now = new Date();
                                const y = now.getFullYear();
                                const m = String(now.getMonth() + 1).padStart(2, '0');
                                pDate.value = `${y}-${m}`;
                            }

                            function calculateCycleRange(year, month) {
                                let prevM = month - 1;
                                let prevY = year;
                                if (prevM === 0) {
                                    prevM = 12;
                                    prevY = year - 1;
                                }
                                const pad = (n) => String(n).padStart(2, '0');
                                return {
                                    start: `${prevY}-${pad(prevM)}-26`,
                                    end: `${year}-${pad(month)}-25`
                                };
                            }

                            function formatDateDisplay(dStr) {
                                if (!dStr) return '';
                                const d = new Date(dStr);
                                if (isNaN(d.getTime())) return dStr;
                                return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                            }

                            function updateMealCyclePreview() {
                                let start = '', end = '';
                                if (pType.value === 'monthly') {
                                    const val = pDate.value;
                                    if (val) {
                                        const parts = val.split('-');
                                        const cycle = calculateCycleRange(parseInt(parts[0], 10), parseInt(parts[1], 10));
                                        start = cycle.start;
                                        end = cycle.end;
                                    }
                                } else {
                                    start = pStart.value;
                                    end = pEnd.value;
                                }

                                if (start && end) {
                                    mTitle.innerHTML = '<span class="text-success fw-bold"><i class="fa-solid fa-circle-check me-1"></i> Linked Meal Cycle:</span> ' + formatDateDisplay(start) + ' to ' + formatDateDisplay(end);
                                    mDesc.innerHTML = 'Meal Tracker will auto-sync attendance records for <strong class="text-dark">' + start + '</strong> to <strong class="text-dark">' + end + '</strong>.';
                                } else {
                                    mTitle.innerHTML = '<span class="text-warning fw-semibold"><i class="fa-solid fa-calendar-day me-1"></i> Linked Meal Cycle:</span> Select from/to dates';
                                    mDesc.textContent = 'Meal Project will automatically match or be created for the selected date range.';
                                }
                            }

                            pType.addEventListener('change', function() {
                                if(this.value === 'monthly') {
                                    mCont.style.display = 'block';
                                    cCont.style.display = 'none';
                                    pDate.required = !hasMissingJoinDates;
                                    pDate.disabled = hasMissingJoinDates;
                                    pStart.required = false;
                                    pEnd.required = false;
                                } else {
                                    mCont.style.display = 'none';
                                    cCont.style.display = 'flex';
                                    pDate.required = false;
                                    pStart.required = !hasMissingJoinDates;
                                    pEnd.required = !hasMissingJoinDates;
                                    pStart.disabled = hasMissingJoinDates;
                                    pEnd.disabled = hasMissingJoinDates;

                                    // Pre-fill custom start and end from monthly cycle if empty
                                    if (!pStart.value || !pEnd.value) {
                                        const val = pDate.value || '<?= date("Y-m") ?>';
                                        const parts = val.split('-');
                                        const cycle = calculateCycleRange(parseInt(parts[0], 10), parseInt(parts[1], 10));
                                        if (!pStart.value) pStart.value = cycle.start;
                                        if (!pEnd.value) pEnd.value = cycle.end;
                                    }
                                }
                                updateMealCyclePreview();
                            });

                            pDate.addEventListener('change', updateMealCyclePreview);
                            pDate.addEventListener('input', updateMealCyclePreview);
                            pStart.addEventListener('change', updateMealCyclePreview);
                            pStart.addEventListener('input', updateMealCyclePreview);
                            pEnd.addEventListener('change', updateMealCyclePreview);
                            pEnd.addEventListener('input', updateMealCyclePreview);

                            if (pForm && !hasMissingJoinDates) {
                                pForm.addEventListener('submit', function(e) {
                                    if (pForm.dataset.submitting === '1') {
                                        e.preventDefault();
                                        return false;
                                    }
                                    pForm.dataset.submitting = '1';
                                    if (pBtn) {
                                        pBtn.disabled = true;
                                        pBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Saving Project...';
                                    }
                                });
                            }

                            // Initialize
                            pType.dispatchEvent(new Event('change'));
                        });
                    </script>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary border" style="background:#fff; color:#000;"
                        data-bs-dismiss="modal">Close</button>
                    <button type="submit" id="btnSavePayrollProject" class="btn btn-primary"
                        style="background-color: #0f766e; border-color: #0f766e;" <?= $hasMissingJoinDates ? 'disabled title="Please set Joining Date for all active employees first"' : '' ?>>
                        <i class="fa-solid fa-save me-2"></i> Save Project
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($isManagement): ?>
<!-- Manage Payroll Projects Modal -->
<div class="modal fade" id="manageProjectsModal" tabindex="-1" aria-labelledby="manageProjectsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #0f766e, #115e59);">
                <h5 class="modal-title text-white" id="manageProjectsModalLabel">
                    <i class="fa-solid fa-folder-tree me-2"></i>Manage Payroll Projects
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="text-muted small mb-0">List of all payroll projects. Deleting a project will remove all its saved workspace calculations, payslips, and attendance overrides, while unlinking meal tracker records.</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Project Name</th>
                                <th>Type</th>
                                <th>Cycle Date Range</th>
                                <th class="text-center" style="width: 110px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($payroll_projects)): ?>
                                <?php $projSl = 1; foreach ($payroll_projects as $proj): ?>
                                    <?php 
                                    $isCust = !empty($proj['is_custom_date']);
                                    $pStartRaw = (!empty($proj['start_date']) && $proj['start_date'] !== '0000-00-00') ? $proj['start_date'] : '';
                                    $pEndRaw   = (!empty($proj['end_date']) && $proj['end_date'] !== '0000-00-00') ? $proj['end_date'] : '';
                                    if (!$isCust && !empty($proj['date']) && strpos($proj['date'], '-') !== false) {
                                        $dParts = explode('-', $proj['date']);
                                        $pYr = (int)$dParts[0];
                                        $pMo = (int)$dParts[1];
                                        $prvYr = ($pMo === 1) ? ($pYr - 1) : $pYr;
                                        $prvMo = ($pMo === 1) ? 12 : ($pMo - 1);
                                        $cStart = sprintf('%04d-%02d-26', $prvYr, $prvMo);
                                        $cEnd   = sprintf('%04d-%02d-25', $pYr, $pMo);
                                        $cDays  = (int)(new \DateTime($cStart))->diff(new \DateTime($cEnd))->days + 1;
                                        $dateRangeText = date('F Y', strtotime($proj['date'] . '-01')) . ' (' . date('d M Y', strtotime($cStart)) . ' - ' . date('d M Y', strtotime($cEnd)) . ', ' . $cDays . ' days)';
                                    } elseif ($pStartRaw && $pEndRaw) {
                                        $cDays = (int)(new \DateTime($pStartRaw))->diff(new \DateTime($pEndRaw))->days + 1;
                                        $dateRangeText = date('d M Y', strtotime($pStartRaw)) . ' - ' . date('d M Y', strtotime($pEndRaw)) . ' (' . $cDays . ' days)';
                                    } else {
                                        $dateRangeText = 'N/A';
                                    }
                                    ?>
                                    <tr>
                                        <td><?= $projSl++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($proj['name']) ?></strong>
                                            <?php if ((int)$proj['id'] === (int)$_selectedProject): ?>
                                                <span class="badge bg-primary-subtle text-primary ms-1">Active</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($isCust): ?>
                                                <span class="badge bg-info-subtle text-info">Custom Range</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary">Monthly</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted"><?= htmlspecialchars($dateRangeText) ?></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete-payroll-proj"
                                                    data-id="<?= (int)$proj['id'] ?>"
                                                    data-name="<?= htmlspecialchars($proj['name'], ENT_QUOTES) ?>"
                                                    onclick="confirmDeletePayrollProject(<?= (int)$proj['id'] ?>, '<?= htmlspecialchars(addslashes($proj['name']), ENT_QUOTES) ?>')"
                                                    title="Delete this project">
                                                <i class="fa-solid fa-trash-can me-1"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">No payroll projects found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Workspace Table -->
<div class="row">
    <div class="col-xxl-12">

        <div class="card__wrapper border-0">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 border-bottom pb-3" style="gap: 12px;">
                <h6 class="fw-bold text-dark mb-0 d-inline-flex align-items-center" style="font-size: 15px; gap: 7px;">
                    <i class="fa-solid fa-file-invoice-dollar text-primary"></i>
                    <span>Payroll Workplace</span>
                </h6>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold d-inline-flex align-items-center"
                        style="height: 32px; font-size: 12px; padding: 0 11px; gap: 5px;"
                        id="btnSyncTipsoiAttendance" onclick="syncTipsoiAttendance(this)" title="<?= !empty($isHrmV2Mode) ? 'Sync attendance strictly from local ERP database for this cycle' : 'Fetch and sync live attendance from Tipsoi for unsynced employees' ?>">
                        <i class="fa-solid fa-arrows-rotate"></i><span><?= !empty($isHrmV2Mode) ? 'Sync DB Attendance' : 'Sync Tipsoi' ?></span>
                    </button>
                    <button type="button" class="btn btn-sm btn-info fw-semibold d-inline-flex align-items-center text-white shadow-sm"
                        style="height: 32px; font-size: 12px; padding: 0 11px; gap: 5px; background-color: #0f766e; border-color: #0f766e;"
                        onclick="saveWorkspaceData(this)">
                        <i class="fa-solid fa-save"></i><span>Save Data</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-success fw-semibold d-inline-flex align-items-center shadow-sm"
                        style="height: 32px; font-size: 12px; padding: 0 11px; gap: 5px;"
                        onclick="exportFormattedWorkspaceExcel();">
                        <i class="fa-solid fa-file-excel"></i><span>Export Excel</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-danger fw-semibold d-inline-flex align-items-center shadow-sm"
                        style="height: 32px; font-size: 12px; padding: 0 11px; gap: 5px;"
                        onclick="
                        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#workspaceTable')) {
                            $('#workspaceTable').DataTable().button('.buttons-pdf').trigger();
                        } else {
                            alert('Table is loading, please wait a moment.');
                        }
                    ">
                        <i class="fa-solid fa-file-pdf"></i><span>Export PDF</span>
                    </button>
                </div>
            </div>
            


            <!-- Tipsoi Attendance Notice Banner (Non-blocking) -->
            <div class="d-flex align-items-center justify-content-between p-3 mb-3 border-0 shadow-sm d-none" id="tipsoiNoticeBanner" style="border-radius: 10px; background: #e0f2fe; color: #0369a1;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-circle-info fs-5" style="color: #0284c7; flex-shrink: 0;"></i>
                    <span><?= !empty($isHrmV2Mode) ? '<strong>ERP Attendance DB:</strong> Click Sync DB Attendance to update unsynced employees from your local attendance records.' : '<strong>Tipsoi Attendance:</strong> Some employees have not been synced yet from Tipsoi for this project cycle.' ?></span>
                </div>
                <button type="button" class="btn btn-sm btn-success fw-semibold d-inline-flex align-items-center gap-1" onclick="syncTipsoiAttendance(this)">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>Sync Now</span>
                </button>
            </div>

            <div class="table__wrapper" style="overflow: visible;">
                <table id="workspaceTable" class="table no-border-table mb-20">
                    <thead>
                        <tr class="table__title table__sort">
                            <th class="text-center no-sort" data-orderable="false" style="width: 40px;"><input type="checkbox" autocomplete="off" id="selectAllEmployees" class="form-check-input select-all-employees" checked style="cursor:pointer;" title="Select / Unselect All"></th>
                            <th>SL</th>
                            <th>Department</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>ID</th>
                            <th>Workplace</th>
                            <th>Designation</th>
                            <th>Basic Salary</th>

                            <th>Recreation Allowance</th>
                            <th>Conveyance Allowance</th>
                            <th>Medical Allowance</th>
                            <th>House Rent Allowance</th>
                            <th>Special Allowance</th>
                            <th>Gross</th>
                            <th>Daily Salary</th>
                            <th>Advance on Salary</th>
                            <th>Meal Count</th>
                            <th>Subsidized Lunch</th>
                            <th>Late/Unpaid/Absent (Days)</th>
                            <th>Late/Unpaid/Absent (Amount)</th>
                            <th>Salary Hold</th>
                            <th>Arrears</th>
                            <th>Others Deduction</th>

                            <th>Punctuality Bonus</th>
                            <th>Overtime</th>
                            <th>Arrear</th>
                            <th>Duty/Food/Car Allowance</th>
                            <th>Joining Date</th>
                            <th>Resignation Date</th>
                            <th>Actual Effective Days</th>
                            <th>Net Salary</th>
                            <th>Tax</th>
                            <th>Net Payable</th>
                            <th>Bank</th>
                            <th>Cash</th>
                            <th>Salary Remarks</th>
                            <th>Attendance Remarks</th>
                            <th>Account Name</th>
                            <th>Account No</th>
                            <th>Amount</th>
                            <th>ID Check</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $itemMap = [];
                        $itemPercents = [
                            'recreation' => 0.10,
                            'conveyance' => 0.10,
                            'medical' => 0.30,
                            'houserent' => 0.50
                        ];
                        foreach ($items as $x) {
                            $name = strtolower($x['name']);
                            if (strpos($name, 'advance') !== false)
                                $itemMap['advance'] = $x['id'];
                            elseif (strpos($name, 'lunch') !== false || strpos($name, 'meal') !== false)
                                $itemMap['lunch'] = $x['id'];
                            elseif (strpos($name, 'absent') !== false || strpos($name, 'lwp') !== false)
                                $itemMap['absent'] = $x['id'];
                            elseif (strpos($name, 'punctuality') !== false)
                                $itemMap['punctuality'] = $x['id'];
                            elseif (strpos($name, 'overtime') !== false)
                                $itemMap['overtime'] = $x['id'];
                            elseif (strpos($name, 'arrear') !== false && $x['type'] === 'earning')
                                $itemMap['arrear'] = $x['id'];
                            elseif (strpos($name, 'tax') !== false)
                                $itemMap['tax'] = $x['id'];
                            elseif (strpos($name, 'duty') !== false || strpos($name, 'food') !== false || strpos($name, 'car') !== false)
                                $itemMap['duty_allowance'] = $x['id'];
                            elseif (strpos($name, 'other') !== false)
                                $itemMap['other'] = $x['id'];

                            if (strpos($name, 'recreation') !== false) $itemPercents['recreation'] = (float)($x['percentage'] ?? 10) / 100;
                            if (strpos($name, 'conveyance') !== false) $itemPercents['conveyance'] = (float)($x['percentage'] ?? 10) / 100;
                            if (strpos($name, 'medical') !== false) $itemPercents['medical'] = (float)($x['percentage'] ?? 30) / 100;
                            if (strpos($name, 'house rent') !== false) $itemPercents['houserent'] = (float)($x['percentage'] ?? 50) / 100;
                        }

                        $sl = 1;
                        $cycleStartDtObj = new \DateTime($_fromDate);
                        $cycleEndDtObj   = new \DateTime($_toDate);
                        $cycleTotalDays  = max(1, (int) $cycleStartDtObj->diff($cycleEndDtObj)->days + 1);

                        if (!empty($payslips)):
                            foreach ($payslips as $p):
                                $isExisting = !empty($p['id']);
                                $empIdFk = (int)($p['real_emp_id_fk'] ?? $p['id'] ?? 0);
                                $gross = (float) $p['emp_gross'];
                                $rawBasic = (float) $p['emp_basic'];
                                $basic = ($gross > 0 && ($rawBasic <= 0 || abs(($rawBasic * 2.0) - $gross) > 1.0))
                                    ? round($gross * 0.50, 2)
                                    : $rawBasic;
                                $daily = $cycleTotalDays > 0 ? ($gross / $cycleTotalDays) : 0.0;

                                // Resolve clean joining_date & resign_date (Last Working Day, inclusive)
                                $joinDateClean = (!empty($p['joining_date']) && $p['joining_date'] !== '0000-00-00')
                                    ? substr(trim((string)$p['joining_date']), 0, 10)
                                    : '';
                                $resignDateClean = (!empty($p['resign_date']) && $p['resign_date'] !== '0000-00-00')
                                    ? substr(trim((string)$p['resign_date']), 0, 10)
                                    : ((!empty($p['deleted_at']) && $p['deleted_at'] !== '0000-00-00') ? substr(trim((string)$p['deleted_at']), 0, 10) : '');

                                if (isset($p['service_days'])) {
                                    $empServiceDays = (int) $p['service_days'];
                                } else {
                                    $effStartStr = ($joinDateClean !== '' && $joinDateClean > $_fromDate) ? $joinDateClean : $_fromDate;
                                    $effEndStr   = ($resignDateClean !== '' && $resignDateClean < $_toDate) ? $resignDateClean : $_toDate;
                                    if ($effStartStr > $effEndStr) {
                                        $empServiceDays = 0;
                                    } else {
                                        $empServiceDays = (int) (new \DateTime($effStartStr))->diff(new \DateTime($effEndStr))->days + 1;
                                        $empServiceDays = min($cycleTotalDays, max(0, $empServiceDays));
                                    }
                                }

                                $nonWorkingCycleDays = max(0, $cycleTotalDays - $empServiceDays);

                                $serviceGross = ($empServiceDays < $cycleTotalDays && $daily > 0)
                                    ? round($empServiceDays * $daily, 2)
                                    : $gross;

                                // Base salary allowances
                                $recAllow = ($isExisting && isset($p['recreation_allowance'])) ? (float)$p['recreation_allowance'] : round($basic * $itemPercents['recreation'], 2);
                                $convAllow = ($isExisting && isset($p['conveyance_allowance'])) ? (float)$p['conveyance_allowance'] : round($basic * $itemPercents['conveyance'], 2);
                                $medAllow = ($isExisting && isset($p['medical_allowance'])) ? (float)$p['medical_allowance'] : round($basic * $itemPercents['medical'], 2);
                                $hrAllow = ($isExisting && isset($p['house_rent_allowance'])) ? (float)$p['house_rent_allowance'] : round($basic * $itemPercents['houserent'], 2);
                                if ($gross > 0 && abs(($basic + $recAllow + $convAllow + $medAllow + $hrAllow) - $gross) > 1.0) {
                                    $recAllow  = round($basic * 0.10, 2);
                                    $convAllow = round($basic * 0.10, 2);
                                    $medAllow  = round($basic * 0.30, 2);
                                    $hrAllow   = round($basic * 0.50, 2);
                                }

                                // Additional earnings
                                $specialAllow = $isExisting ? (float)($p['special_allowance'] ?? 0) : 0;
                                $punctBonus = $isExisting ? (float)($p['punctuality_bonus'] ?? 0) : 0;
                                $overtime = $isExisting ? (float)($p['overtime'] ?? 0) : 0;
                                $arrearsEarning = $isExisting ? (float)($p['arrears_earning'] ?? 0) : 0;
                                $dutyAllow = $isExisting ? (float)($p['duty_allowance'] ?? 0) : 0;

                                // Attendance deductions
                                $hasAttOverride = isset($p['att_late_unpaid_absent_days']) && $p['att_late_unpaid_absent_days'] !== null;

                                // Determine whether Attendance Report has newer saved data than Workplace draft
                                $attIsNewer = false;
                                if ($hasAttOverride && $isExisting) {
                                    $attTime = !empty($p['att_updated_at']) ? strtotime($p['att_updated_at']) : 0;
                                    $payslipTime = !empty($p['updated_at']) ? strtotime($p['updated_at']) : (!empty($p['created_at']) ? strtotime($p['created_at']) : 0);
                                    if ($attTime >= $payslipTime) {
                                        $attIsNewer = true;
                                    }
                                }

                                if ($isExisting && !$attIsNewer) {
                                    // Workplace has been saved and is authoritative
                                    $unpaidAbsentsDays = (float) ($p['saved_late_unpaid_absent_days'] ?? $p['late_unpaid_absent_days'] ?? 0);
                                    if ($unpaidAbsentsDays <= 0) {
                                        $unpaidAbsentsAmount = 0.00;
                                    } else {
                                        $savedRowCycle = (int) ($p['cycle_days'] ?? 0);
                                        $unpaidAbsentsAmount = ($savedRowCycle === $cycleTotalDays && isset($p['saved_unpaid_absent_amount']) && (float)$p['saved_unpaid_absent_amount'] > 0)
                                            ? (float)$p['saved_unpaid_absent_amount']
                                            : round($unpaidAbsentsDays * $daily, 2);
                                    }
                                } elseif ($hasAttOverride) {
                                    // Authoritative attendance override from /payroll-attendance-report
                                    $unpaidAbsentsDays = (float) $p['att_late_unpaid_absent_days'];
                                    $unpaidAbsentsAmount = round($unpaidAbsentsDays * $daily, 2);
                                } elseif (isset($p['erp_att_late_unpaid_absent_days'])) {
                                    // Automatically populated from ERP `attendances` table (Absent + Late Deduction)
                                    $unpaidAbsentsDays = (float) $p['erp_att_late_unpaid_absent_days'];
                                    $unpaidAbsentsAmount = round($unpaidAbsentsDays * $daily, 2);
                                } else {
                                    // Fallback
                                    $unpaidAbsentsDays = isset($p['tipsoi_absent']) ? (float) $p['tipsoi_absent'] : 0;
                                    $unpaidAbsentsAmount = round($unpaidAbsentsDays * $daily, 2);
                                }

                                // Actual Effective Days = Service Days - Late/Unpaid/Absent Days
                                $empEffectiveDays = max(0, round($empServiceDays - $unpaidAbsentsDays, 2));
                                $empEffectiveDaysDisp = (floor($empEffectiveDays) == $empEffectiveDays)
                                    ? (int) $empEffectiveDays
                                    : number_format($empEffectiveDays, 2, '.', '');

                                // Advance salary
                                $advanceSalary = $isExisting ? (float)($p['advance_salary'] ?? 0) : 0;

                                // Meal tracking and deduction
                                $isMealDeductible = isset($p['is_meal_deduction']) ? (int)$p['is_meal_deduction'] : 1;
                                $mealPct = (isset($p['per_meal_percentage']) && $p['per_meal_percentage'] !== '' && (float)$p['per_meal_percentage'] >= 0) ? (float)$p['per_meal_percentage'] : 100.00;
                                $standardMealRate = isset($activeMealProject['standard_meal_amount']) && $activeMealProject['standard_meal_amount'] > 0 
                                    ? (float)$activeMealProject['standard_meal_amount'] 
                                    : 120.00;
                                if ($mealPct == 100.00 && !empty($p['per_meal_amount']) && (float)$p['per_meal_amount'] > 0 && (float)$p['per_meal_amount'] != $standardMealRate) {
                                    $effectiveMealRate = (float)$p['per_meal_amount'];
                                } else {
                                    $effectiveMealRate = max(0, round($standardMealRate * ($mealPct / 100), 2));
                                }

                                $mealCount = 0;
                                if (!empty($activeMealProject)) {
                                    // Real-time two-way synced with Meal Tracker (meal_records)
                                    $mealCount = isset($mealCountsByEmp[$empIdFk]) ? (float)$mealCountsByEmp[$empIdFk] : 0;
                                } elseif ($isExisting && isset($p['meal_count'])) {
                                    $mealCount = (float)$p['meal_count'];
                                }

                                $subsidizeLunch = ($mealCount > 0)
                                    ? round($mealCount * $effectiveMealRate, 2)
                                    : ($isExisting && empty($activeMealProject) && isset($p['subsidized_lunch']) ? (float)$p['subsidized_lunch'] : 0);

                                // Additional deductions
                                $arrearsDeduction = $isExisting ? (float)($p['arrears_deduction'] ?? 0) : 0;
                                $othersDeduction = $isExisting ? (float)($p['others_deduction'] ?? 0) : 0;
                                $tax = $isExisting ? (float)($p['tax'] ?? 0) : 0;

                                // Net salary calculation (service gross + additions - deductions)
                                $totalEarnings = $serviceGross + $specialAllow + $arrearsEarning + $dutyAllow + $punctBonus + $overtime;
                                $totalDeductions = $advanceSalary + $subsidizeLunch + $unpaidAbsentsAmount + $arrearsDeduction + $othersDeduction + $tax;
                                $netSalary = max(0, round($totalEarnings - $totalDeductions, 2));

                                // Bank / cash allocation
                                $hasBankDetails = !empty(trim($p['account_number'] ?? ''));
                                $savedBank = isset($p['bank_amount']) ? (float)$p['bank_amount'] : 0.0;
                                $savedCash = isset($p['cash_amount']) ? (float)$p['cash_amount'] : 0.0;

                                if ($hasBankDetails) {
                                    if ($isExisting && ($savedBank > 0 || $savedCash > 0)) {
                                        if ($savedBank > 0 && $savedCash > 0) {
                                            $bank = min($netSalary, $savedBank);
                                            $cash = max(0, round($netSalary - $bank, 2));
                                        } elseif ($savedBank > 0) {
                                            $bank = $netSalary;
                                            $cash = 0;
                                        } else {
                                            $bank = 0;
                                            $cash = $netSalary;
                                        }
                                    } else {
                                        $bank = $netSalary;
                                        $cash = 0;
                                    }
                                } else {
                                    $bank = 0;
                                    $cash = $netSalary;
                                }
                                $paymentMethod = $hasBankDetails ? (($cash > 0 && $bank <= 0) ? 'cash' : 'bank') : 'cash';
                                ?>
                                        <tr class="calc-row" data-payslip-id="<?= $p['id'] ?? 0 ?>" data-employee-id="<?= $p['real_emp_id_fk'] ?? $p['id'] ?? 0 ?>" data-employee-office-id="<?= htmlspecialchars($p['emp_id']) ?>" data-employee-name="<?= htmlspecialchars($p['full_name']) ?>" data-has-bank="<?= $hasBankDetails ? '1' : '0' ?>" data-joining-date="<?= htmlspecialchars($joinDateClean) ?>" data-resignation-date="<?= htmlspecialchars($resignDateClean) ?>" data-service-days="<?= $empServiceDays ?>" data-effective-days="<?= $empEffectiveDays ?>" data-cycle-days="<?= $cycleTotalDays ?>" data-non-working-days="<?= $nonWorkingCycleDays ?>" data-has-db="<?= ($hasAttOverride || ($isExisting && !$attIsNewer) || isset($p['tipsoi_present'])) ? 'true' : 'false' ?>">
                                            <?php $excludedState = (isset($p['is_excluded']) && $p['is_excluded'] == 1) ? "" : "checked"; ?>
                                            <td class="text-center"><input type="checkbox" autocomplete="off" class="form-check-input emp-checkbox" <?= $excludedState ?> style="cursor:pointer;"></td>
                                            <td><?= $sl++ ?></td>
                                            <td><?= htmlspecialchars($p['department_name'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($p['full_name']) ?></td>
                                            <td><?= htmlspecialchars($p['email'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($p['emp_id']) ?></td>
                                            <td><?= htmlspecialchars($p['workplace'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($p['designation_name'] ?? 'N/A') ?></td>
                                            <td class="cell-basic text-end text-nowrap" data-val="<?= $basic ?>"><?= number_format($basic, 2) ?></td>

                                            <td class="text-end text-nowrap"><?= number_format($recAllow, 2) ?><input type="hidden" class="in-earning in-basic-allowance in-recreation" value="<?= $recAllow ?>"></td>
                                            <td class="text-end text-nowrap"><?= number_format($convAllow, 2) ?><input type="hidden" class="in-earning in-basic-allowance in-conveyance" value="<?= $convAllow ?>"></td>
                                            <td class="text-end text-nowrap"><?= number_format($medAllow, 2) ?><input type="hidden" class="in-earning in-basic-allowance in-medical" value="<?= $medAllow ?>"></td>
                                            <td class="text-end text-nowrap"><?= number_format($hrAllow, 2) ?><input type="hidden" class="in-earning in-basic-allowance in-houserent" value="<?= $hrAllow ?>"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-earning in-special-allowance" value="<?= round($specialAllow, 2) ?>" style="min-width: 85px;"></td>

                                            <td class="cell-gross fw-bold text-nowrap" data-val="<?= $gross ?>"><?= number_format($gross, 2) ?></td>
                                            <td class="cell-daily text-nowrap" data-val="<?= $daily ?>"><?= number_format($daily, 2) ?>
                                            </td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-deduct in-advance" value="<?= round($advanceSalary, 2) ?>" style="min-width: 80px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-mealcount" data-permeal="<?= $effectiveMealRate ?>" value="<?= $mealCount ?>" style="width: 60px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-deduct in-sublunch" value="<?= round($subsidizeLunch, 2) ?>" style="min-width: 80px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-absent-days" value="<?= $unpaidAbsentsDays ?>" style="width: 60px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-deduct in-unpaid" value="<?= round($unpaidAbsentsAmount, 2) ?>" style="min-width: 80px;"></td>
                                            <?php
                                            $isHold = strtolower(trim($p['salary_hold'] ?? '')) === 'hold';
                                            ?>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm shadow-sm btn-salary-hold <?= $isHold ? 'btn-danger' : 'btn-success' ?>" style="min-width: 80px;">
                                                    <?= $isHold ? 'Hold' : 'Unhold' ?>
                                                </button>
                                                <input type="hidden" class="in-salary-hold-string" value="<?= $isHold ? 'Hold' : '' ?>">
                                            </td>

                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-deduct in-arrears-deduct" value="<?= round($arrearsDeduction, 2) ?>" style="min-width: 80px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-deduct in-others-deduct" value="<?= round($othersDeduction, 2) ?>" style="min-width: 80px;"></td>

                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-earning in-punctuality" value="<?= round($punctBonus, 2) ?>" style="min-width: 80px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-earning in-overtime" value="<?= round($overtime, 2) ?>" style="min-width: 80px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-earning in-arrear" value="<?= round($arrearsEarning, 2) ?>" style="min-width: 80px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-earning in-otherallow" value="<?= round($dutyAllow, 2) ?>" style="min-width: 80px;"></td>
                                            <td><?= $joinDateClean !== '' ? date('d-M-Y', strtotime($joinDateClean)) : '&nbsp;' ?>
                                            </td>
                                            <td><?= $resignDateClean !== '' ? date('d-M-Y', strtotime($resignDateClean)) : '&nbsp;' ?>
                                            </td>
                                            <td class="cell-effective-days text-center" data-service-days="<?= $empServiceDays ?>" data-val="<?= $empEffectiveDays ?>"><?= $empEffectiveDaysDisp ?></td>
                                            <td class="cell-net fw-bold text-primary text-nowrap"
                                                data-payment-method="<?= $paymentMethod ?>">
                                                <?= number_format($netSalary, 2) ?>
                                            </td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-deduct in-tax" value="<?= round($tax, 2) ?>" style="min-width: 80px;"></td>
                                            <td class="cell-netpayable fw-bold text-success text-nowrap">
                                                <?= number_format($netSalary, 2) ?>
                                            </td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-bank" value="<?= round($bank, 2) ?>" style="min-width: 80px;"></td>
                                            <td><input type="number" step="0.01" class="form-control form-control-sm text-end in-cash" value="<?= round($cash, 2) ?>" style="min-width: 80px;"></td>
                                            <td><input type="text" class="form-control form-control-sm in-remarks"
                                                    value="<?= htmlspecialchars($p['remarks'] ?? '') ?>" style="min-width: 120px;"></td>
                                            <td><input type="text" class="form-control form-control-sm in-att-remarks"
                                                    value="<?= htmlspecialchars($p['attendance_remarks'] ?? '') ?>" style="min-width: 120px;"></td>
                                            <td><?= htmlspecialchars($p['account_holder_name'] ?? '&nbsp;') ?></td>
                                            <td><?= htmlspecialchars($p['account_number'] ?? '&nbsp;') ?></td>
                                            <td class="cell-amount text-nowrap"><?= number_format($bank, 2) ?></td>
                                            <td>&nbsp;</td>
                                        </tr>
                                <?php endforeach; endif; ?>
                    </tbody>
                    <tfoot>
    <tr class="fw-bold workspace-footer-row" style="background-color: #e6f2f1; color: #0f766e;">
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td class="text-end ps-3">Totals</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
    </tr>
</tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Floating Scroll to Bottom Anchor -->
<a href="#payroll-bottom-section" 
   class="shadow rounded-circle d-flex align-items-center justify-content-center" 
   style="position: fixed; top: 120px; right: 30px; width: 60px; height: 60px; z-index: 1050; background-color: #fff; border: 3px solid #0f766e; color: #0f766e; text-decoration: none; font-size: 28px;" 
   title="Scroll down">
   <i class="fa-solid fa-arrow-down"></i>
</a>
<!-- Target ID at bottom -->
<div id="payroll-bottom-section"></div>


<script>
    document.addEventListener("DOMContentLoaded", function () {
        // --- Live Calculations ---

        // Generate Footer Headers dynamically to perfectly match the columns
        let footData = '';
        $('#workspaceTable thead th').each(function(i) {
            if (i === 7) {
                footData += '<td class="text-end pe-3">Totals:</td>';
            } else if (i < 8) {
                footData += '<td></td>';
            } else {
                let isIgnore = $(this).text().toLowerCase().includes('date') || $(this).text().toLowerCase().includes('remark') || $(this).text().toLowerCase().includes('account') || $(this).text().toLowerCase().includes('id check') || $(this).text().toLowerCase().includes('salary hold');
                footData += '<td class="text-end ' + (isIgnore ? 'tf-ignore' : '') + '">0.00</td>';
            }
        });
        $('#workspaceTable tfoot tr').html(footData);

        function attachCalculations() {

            document.querySelectorAll('.calc-row').forEach(row => {
                const inputs = row.querySelectorAll('input');

                function recalcRow(e) {
                    const basic = parseFloat(row.querySelector('.cell-basic').dataset.val) || 0;
                    const daily = parseFloat(row.querySelector('.cell-daily').dataset.val) || 0;
                    const rawPerMeal = parseFloat(row.querySelector('.in-mealcount').dataset.permeal);
                    const perMeal = !isNaN(rawPerMeal) ? rawPerMeal : <?= (float)($activeMealProject['standard_meal_amount'] ?? 120) ?>;

                    if (e && e.target.classList.contains('in-mealcount')) {
                        const mealCount = parseFloat(row.querySelector('.in-mealcount').value) || 0;
                        row.querySelector('.in-sublunch').value = (mealCount * perMeal).toFixed(2);
                    } else if (e && e.target.classList.contains('in-sublunch')) {
                        if (perMeal > 0) {
                            const subLunch = parseFloat(row.querySelector('.in-sublunch').value) || 0;
                            row.querySelector('.in-mealcount').value = (subLunch / perMeal).toFixed(2);
                        }
                    }

                    const absentInp = row.querySelector('.in-absent-days');
                    const unpaidInp = row.querySelector('.in-unpaid');

                    if (e && e.target.classList.contains('in-absent-days')) {
                        const absentDays = parseFloat(absentInp.value) || 0;
                        unpaidInp.value = (absentDays * daily).toFixed(2);
                    } else if (e && e.target.classList.contains('in-unpaid')) {
                        const unpaidAmt = parseFloat(unpaidInp.value) || 0;
                        if (unpaidAmt <= 0) {
                            absentInp.value = 0;
                            unpaidInp.value = "0.00";
                        } else if (daily > 0) {
                            absentInp.value = (unpaidAmt / daily).toFixed(2);
                        }
                    } else if (!e) {
                        const absentDays = parseFloat(absentInp.value) || 0;
                        if (absentDays <= 0) {
                            unpaidInp.value = "0.00";
                        }
                    }

                    // Live-update Actual Effective Days = Service Days - Late/Unpaid/Absent Days
                    const totalCycleDays = <?= (int) ($cycleTotalDays ?? 30) ?>;
                    const effDaysCell = row.querySelector('.cell-effective-days');
                    const parsedSrv = effDaysCell && effDaysCell.dataset.serviceDays !== undefined
                        ? parseFloat(effDaysCell.dataset.serviceDays)
                        : parseFloat(row.getAttribute('data-service-days'));
                    const serviceDays = !isNaN(parsedSrv) ? parsedSrv : totalCycleDays;
                    const currentAbsentDays = Math.max(0, parseFloat(absentInp.value) || 0);
                    const actualEffectiveDays = Math.max(0, Math.round((serviceDays - currentAbsentDays) * 100) / 100);
                    if (effDaysCell) {
                        effDaysCell.dataset.val = actualEffectiveDays;
                        effDaysCell.textContent = Number.isInteger(actualEffectiveDays)
                            ? String(actualEffectiveDays)
                            : actualEffectiveDays.toFixed(2);
                    }
                    row.setAttribute('data-effective-days', actualEffectiveDays);

                    // Calculate prorated service gross salary (absent/LWP is deducted once via totalDeduction)
                    let gross = parseFloat(row.querySelector('.cell-gross').dataset.val) || 0;
                    let serviceGross = gross;
                    if (serviceDays < totalCycleDays && daily > 0) {
                        serviceGross = Math.round(serviceDays * daily * 100) / 100;
                    }

                    let totalEarning = serviceGross;
                    row.querySelectorAll('.in-earning').forEach(inp => {
                        if (!inp.classList.contains('in-basic-allowance')) {
                            totalEarning += (parseFloat(inp.value) || 0);
                        }
                    });
                    let totalDeduction = 0;
                    row.querySelectorAll('.in-deduct').forEach(inp => {
                        totalDeduction += (parseFloat(inp.value) || 0);
                    });

                    // Net Salary
                    let netSalary = Math.max(0, Math.round((totalEarning - totalDeduction) * 100) / 100);
                    row.querySelector('.cell-net').textContent = netSalary.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                    const tax = parseFloat(row.querySelector('.in-tax').value) || 0;
                    let netPayable = netSalary;

                    row.querySelector('.cell-netpayable').textContent = netPayable.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                    const payMethod = row.querySelector('.cell-net').dataset.paymentMethod || '';
                    const hasBankAccount = row.getAttribute('data-has-bank') === '1';
                    const empName = row.getAttribute('data-employee-name') || 'This employee';
                    const empOfficeId = row.getAttribute('data-employee-office-id') || '';
                    let bankInput = row.querySelector('.in-bank');
                    let cashInput = row.querySelector('.in-cash');

                    if (!hasBankAccount) {
                        const attemptedBank = parseFloat(bankInput.value) || 0;
                        const attemptedCash = parseFloat(cashInput.value) || 0;
                        const isBankEdit = e && e.target.classList.contains('in-bank') && attemptedBank > 0;
                        const isCashChange = e && e.type === 'change' && e.target.classList.contains('in-cash') && Math.abs(attemptedCash - netPayable) > 0.01;

                        if (isBankEdit || isCashChange) {
                            bankInput.value = 0;
                            cashInput.value = netPayable.toFixed(2);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Bank Account Missing!',
                                    text: `${empName}${empOfficeId ? ' (ID: ' + empOfficeId + ')' : ''}-এর কোনো ব্যাংক অ্যাকাউন্ট নম্বর যুক্ত করা নেই। তাই তার বেতন Bank-এ ভাগ করা যাবে না (সম্পূর্ণ Cash-এ থাকবে)।`,
                                    confirmButtonColor: '#0f766e'
                                });
                            } else {
                                alert(`${empName} has no Bank Account Number configured! Salary must remain in Cash.`);
                            }
                        } else if (!e || !e.target.classList.contains('in-cash')) {
                            bankInput.value = 0;
                            cashInput.value = netPayable.toFixed(2);
                        }
                    } else if (e && e.target.classList.contains('in-bank')) {
                        cashInput.value = (netPayable - (parseFloat(bankInput.value) || 0)).toFixed(2);
                    } else if (e && e.target.classList.contains('in-cash')) {
                        bankInput.value = (netPayable - (parseFloat(cashInput.value) || 0)).toFixed(2);
                    } else {
                        if (payMethod.toLowerCase().includes('bank')) {
                            let cashVal = parseFloat(cashInput.value) || 0;
                            bankInput.value = (netPayable - cashVal).toFixed(2);
                        } else {
                            let bankVal = parseFloat(bankInput.value) || 0;
                            cashInput.value = (netPayable - bankVal).toFixed(2);
                        }
                    }

                    let dispBank = parseFloat(bankInput.value) || 0;
                    row.querySelector('.cell-amount').textContent = dispBank.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    if (e !== null) {
                        debouncedCalculateFooterTotals();
                    }
                }

                inputs.forEach(input => {
                    input.addEventListener('input', recalcRow);
                    input.addEventListener('change', recalcRow);
                });

                // Initial calculation check on row (deferred footer totals)
                recalcRow(null);
            });

            // Single initial calculation of footer totals for all rows
            calculateFooterTotals();
        }

        let footerTotalsDebounceTimer = null;
        function debouncedCalculateFooterTotals() {
            clearTimeout(footerTotalsDebounceTimer);
            footerTotalsDebounceTimer = setTimeout(calculateFooterTotals, 60);
        }

        attachCalculations();
        
    
            // Dynamic Sticky Header Calculation (Glass-Theme Aware)
            setTimeout(function() {
                var isGlassPage = document.body.classList.contains('hrm-v2-glass');
                var nav = document.querySelector('.app__header__area') || document.querySelector('.header') || document.querySelector('.navbar') || document.querySelector('header') || document.getElementById('header');
                var navHeight = nav ? (nav.offsetHeight + (isGlassPage ? 18 : 0)) : (isGlassPage ? 88 : 60);

                var style = document.createElement('style');
                style.innerHTML = isGlassPage ? `
                    .dataTables_scrollHead {
                        position: sticky !important;
                        top: ${navHeight}px !important;
                        z-index: 15 !important;
                    }
                ` : `
                    .dataTables_scrollHead {
                        position: sticky !important;
                        top: ${navHeight}px !important;
                        z-index: 1020 !important;
                        background-color: #fff !important;
                        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
                    }
                    .dataTables_scrollHead table {
                        background-color: #fff !important;
                    }
                    [bd-theme="bd-theme-dark"] .dataTables_scrollHead,
                    [bd-theme="bd-theme-dark"] .dataTables_scrollHead table,
                    [bd-theme="bd-theme-dark"] .dataTables_scrollHeadInner {
                        background-color: #1e293b !important;
                        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.4) !important;
                    }
                `;
                document.head.appendChild(style);
                
                // Force all wrappers to allow sticky inheritance
                var parent = document.querySelector('.dataTables_scrollHead');
                while(parent && parent.tagName !== 'BODY') {
                    if (parent.classList.contains('card-body') || parent.classList.contains('card') || parent.classList.contains('table__wrapper')) {
                        parent.style.overflow = 'visible';
                    }
                    parent = parent.parentElement;
                }
            }, 300);

    function calculateFooterTotals() {
        var nodes = [];
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#workspaceTable')) {
            nodes = $('#workspaceTable').DataTable().rows().nodes();
        } else {
            nodes = document.querySelectorAll('.calc-row');
        }
        
        let colCount = $('#workspaceTable thead th').length;
        let totals = new Array(colCount).fill(0);
        
        $(nodes).each(function() {
            var row = $(this);
            if (!row.find('.emp-checkbox').is(':checked')) return;

            row.find('td').each(function(index) {
                if (index < 7) return; // Skip strings
                
                let val = 0;
                let input = $(this).find('input[type="number"]');
                if (input.length > 0) {
                    val = parseFloat(input.val()) || 0;
                } else if ($(this).hasClass('cell-effective-days')) {
                    val = parseFloat($(this).attr('data-val') || $(this).text().replace(/,/g, '')) || 0;
                } else if ($(this).hasClass('text-center') || $(this).find('button').length > 0 || $(this).text().includes('-') && $(this).text().trim().length > 6) {
                    // Skip dates and buttons (Salary Hold, Joining Date, Resignation Date)
                    val = 0;
                } else {
                    val = parseFloat($(this).text().replace(/,/g, '')) || 0;
                }
                if (!isNaN(val)) {
                    totals[index] += val;
                }
            });
        });

        $('#workspaceTable tfoot').show();
        $('.dataTables_scrollFoot tfoot tr, #workspaceTable tfoot tr').each(function() {
            $(this).find('td').each(function(index) {
            if (index > 7) {
                // Formatting
                let valFormat = totals[index].toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                if (totals[index] === 0 && $('#workspaceTable tbody tr:first td').eq(index).find('input, button, .text-center').length === 0 && $('#workspaceTable tbody tr:first td').eq(index).text().trim() === '') {
                    // Skip empty columns like Remarks
                    $(this).text('');
                } else if ($(this).hasClass('tf-ignore')) {
                    $(this).text('');
                } else {
                    $(this).text(valFormat);
                }
            }
        });
        });
    }


// Removed redundant initial dispatchEvent loop for 10x faster rendering

        // --- Date range from PHP (works for both Monthly 26th-25th and Custom Range modes) ---
        const fromDateStr = "<?= $_fromDate ?>";
        const toDateStr   = "<?= $_toDate ?>";

        // --- Tipsoi Attendance Sync (Fast Server-Side Sync & Direct DB Save) ---
        window.syncTipsoiAttendance = function(btn) {
            var $btn = $(btn);
            var origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Syncing...');

            var projSelect = document.getElementById('payrollProject');
            var projectId = (projSelect && projSelect.value) ? projSelect.value : '';

            if (!projectId) {
                $btn.prop('disabled', false).html(origHtml);
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Warning', 'Please select a payroll project first.', 'warning');
                } else {
                    alert('Please select a payroll project first.');
                }
                return;
            }

            <?php if (!empty($isHrmV2Mode)): ?>
            fetch(`<?= $GLOBALS['base_url'] ?>/hrm-v2/payroll/sync-db-attendance`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: 'project_id=' + encodeURIComponent(projectId)
            })
            .then(r => r.json())
            .then(res => {
                $btn.prop('disabled', false).html(origHtml);
                if (res && res.success) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Sync Complete', text: res.message, showConfirmButton: false, timer: 1500 }).then(() => window.location.reload());
                    } else {
                        alert(res.message);
                        window.location.reload();
                    }
                } else {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Sync Failed', text: (res && res.message) || 'Failed to sync local DB attendance.' });
                    else alert((res && res.message) || 'Failed to sync local DB attendance.');
                }
            })
            .catch(err => {
                $btn.prop('disabled', false).html(origHtml);
                alert('DB attendance sync error: ' + err.message);
            });
            return;
            <?php endif; ?>
            var overrideParams = new URLSearchParams({
                from_date: fromDateStr,
                to_date: toDateStr,
                project_id: (projSelect && projSelect.value) ? projSelect.value : ''
            });
            var overridePromise = fetch(`<?= $GLOBALS['base_url'] ?>/api/payroll/attendance-overrides?` + overrideParams.toString()).then(r => r.json()).catch(() => ({ success: false, data: {} }));
            Promise.all([fetch(`<?= $GLOBALS['base_url'] ?>/api/hrm/attendance?` + params.toString()).then(r => r.json()), overridePromise])
            .then(([res, overrideRes]) => {
                var dbOverrides = (overrideRes && overrideRes.success) ? (overrideRes.data || overrideRes.overrides || {}) : {};
                $btn.prop('disabled', false).html(origHtml);
                if (res.success) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Sync Complete',
                            text: res.message || 'Tipsoi attendance synced and saved successfully!',
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        alert(res.message || 'Tipsoi attendance synced and saved successfully!');
                        window.location.reload();
                    }
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Sync Failed',
                            text: res.message || 'Failed to sync Tipsoi attendance.'
                        });
                    } else {
                        alert(res.message || 'Failed to sync Tipsoi attendance.');
                    }
                }
            })
            .catch(err => {
                $btn.prop('disabled', false).html(origHtml);
                alert('Tipsoi sync error: ' + err.message);
            });
        };
        // Check if attendance is missing and surface banner if needed (non-blocking)
        var allRows = Array.from(document.querySelectorAll('.calc-row'));
        var missingCount = allRows.filter(r => r.getAttribute('data-has-db') === 'false').length;
        if (missingCount > 0) {
            $('#tipsoiNoticeBanner').removeClass('d-none');
        }

        // Dynamically rename 'Save Data' button if data is already saved
        const hasSavedData = Array.from(document.querySelectorAll('.calc-row')).some(row => {
            const pid = parseInt(row.getAttribute('data-payslip-id') || '0', 10);
            return pid > 0;
        });

        const saveBtn = document.querySelector('button[onclick="saveWorkspaceData(this)"]');
        if (saveBtn) {
            if (hasSavedData) {
                saveBtn.innerHTML = '<i class="fa-solid fa-edit me-1"></i> Update Data';
            } else {
                saveBtn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Save Data';
            }
        }

        // --- DataTables with CSV and PDF ---
        if (typeof $ !== 'undefined' && $.fn.DataTable) {
            var table = $('#workspaceTable').DataTable({
                deferRender: false,
                autoWidth: false,
                responsive: false,
                scrollX: true,
                order: [[1, 'asc']],
                columnDefs: [
                    { orderable: false, searchable: false, targets: 0 }
                ],
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                pageLength: 25,
                
                language: {
                    search: "",
                    searchPlaceholder: "Search...",
                    lengthMenu: "_MENU_ entries"
                },
                dom: '<"row align-items-center mb-3"<"col-sm-6 text-start"l><"col-sm-6 text-end"f><"d-none"B>>' +
                    '<"row"<"col-sm-12"tr>>' +
                    '<"row align-items-center mt-3"<"col-sm-6 text-start"i><"col-sm-6 text-end"p>>',
                buttons: [
                    {
                        extend: 'csvHtml5',
                        text: 'CSV',
                        className: 'buttons-csv',
                        title: 'Payroll_Workplace_Export',
                          footer: true,
                          exportOptions: {
                            rows: function ( idx, data, node ) {
                                return $(node).find('.emp-checkbox').is(':checked');
                            },
                            columns: ':not(:first-child)',
                            format: {
                                  body: function (inner, rowidx, colidx, node) {
                                      if ($(node).find('input:not([type="hidden"])').length > 0) {
                                          return $(node).find('input:not([type="hidden"])').val();
                                      } else {
                                          return inner.replace(/(<([^>]+)>)/ig, "").trim();
                                      }
                                  },
                                  footer: function (inner, colidx, node) {
                                      return inner ? inner.toString().replace(/(<([^>]+)>)/ig, "").trim() : "";
                                  }
                              }
                        }
                    },
                    {
                        text: '<i class="fa-solid fa-file-pdf me-1"></i> PDF',
                        className: 'btn btn-danger btn-sm buttons-pdf',
                        action: function (e, dt, node, config) {
                            exportDynamicPDF(table);
                        }
                    }
                ]
            });

            // Extract all rows from DataTable and POST to PDF endpoint
            function exportDynamicPDF(dt) {
                var yearSel = document.getElementById('year');
                var monthSel = document.getElementById('month');
                var year = yearSel ? yearSel.value : '';
                var month = monthSel ? monthSel.value : '';
                var projectSelect = document.getElementById('payrollProject');
                var projectId = projectSelect ? projectSelect.value : '';
                var projectName = '';
                if (projectSelect && projectSelect.selectedIndex >= 0) {
                    var pText = projectSelect.options[projectSelect.selectedIndex].text.trim();
                    if (!pText.toLowerCase().includes('select')) {
                        projectName = pText;
                    }
                    if (!year) {
                        var pDate = projectSelect.options[projectSelect.selectedIndex].getAttribute('data-date');
                        if (pDate) {
                            var dp = pDate.split('-');
                            if (dp.length >= 2) {
                                year = dp[0];
                                month = dp[1];
                            }
                        }
                    }
                }

                var rowData = [];
                var headerData = [];
                var footerData = [];

                // 1. Get header data (skip column 0 checkbox)
                $(dt.table().header()).find('th').each(function (idx) {
                    if (idx === 0) return;
                    headerData.push($(this).text().trim());
                });

                // 2. Get data from all pages
                var dtNodes = dt.rows().nodes();
                var slCounter = 1;

                $(dtNodes).each(function () {
                    var tr = $(this);
                    // Filter out unchecked employees
                    if (tr.find('.emp-checkbox').length > 0 && !tr.find('.emp-checkbox').is(':checked')) {
                        return;
                    }

                    var rowArr = [];
                    tr.find('td').each(function (index) {
                        if (index === 0) return; // Skip checkbox column
                        var cell = $(this);
                        if (index === 1) {
                            rowArr.push(slCounter++);
                            return;
                        }
                        if (cell.find('input[type="hidden"].in-salary-hold-string').length > 0) {
                            rowArr.push(cell.find('input[type="hidden"].in-salary-hold-string').val() || 'Unhold');
                        } else if (cell.find('input:not([type="hidden"])').length > 0) {
                            rowArr.push(cell.find('input:not([type="hidden"])').val());
                        } else {
                            rowArr.push(cell.text().trim());
                        }
                    });
                    rowData.push(rowArr);
                });

                // 3. Get footer totals if available
                var $footTds = $('.dataTables_scrollFoot tfoot tr td');
                if ($footTds.length === 0) {
                    $footTds = $('#workspaceTable tfoot tr td');
                }
                if ($footTds.length > 0) {
                    $footTds.each(function (idx) {
                        if (idx === 0) return; // Skip checkbox column
                        footerData.push($(this).text().trim());
                    });
                }

                var form = document.createElement("form");
                form.method = "POST";
                form.action = '<?= $GLOBALS['base_url'] ?? '/' ?>/payroll-workspace-pdf?year=' + encodeURIComponent(year) + '&month=' + encodeURIComponent(month);
                form.target = "_blank"; // Open PDF in new tab

                function addHidden(name, val) {
                    var inp = document.createElement("input");
                    inp.type = "hidden";
                    inp.name = name;
                    inp.value = val;
                    form.appendChild(inp);
                }

                addHidden("table_data", JSON.stringify(rowData));
                addHidden("table_headers", JSON.stringify(headerData));
                addHidden("table_footers", JSON.stringify(footerData));
                addHidden("project_name", projectName);
                addHidden("payroll_project_id", projectId);

                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
            }

            // Rich, Color-Coded, Visually Grouped Excel (.xls) Export for Payroll Workplace
            window.exportFormattedWorkspaceExcel = function () {
                var yearSel = document.getElementById('year');
                var monthSel = document.getElementById('month');
                var year = yearSel ? yearSel.value : '<?= htmlspecialchars($_selectedYear) ?>';
                var month = monthSel ? monthSel.value : '<?= htmlspecialchars($_selectedMonth) ?>';
                var monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
                var monthLabel = monthNames[(parseInt(month, 10) || 1) - 1] + ' ' + year;

                var projectSelect = document.getElementById('payrollProject');
                var projectName = 'All Employees';
                if (projectSelect && projectSelect.selectedIndex >= 0) {
                    var pText = projectSelect.options[projectSelect.selectedIndex].text.trim();
                    if (pText && !pText.toLowerCase().includes('select')) {
                        projectName = pText;
                    }
                }

                var headers = [];
                $(table.table().header()).find('th').each(function (idx) {
                    if (idx === 0) return;
                    headers.push($(this).text().trim());
                });

                var rows = [];
                var dtNodes = table.rows().nodes();
                var slCounter = 1;

                var sumGross = 0, sumNetPayable = 0, sumBank = 0, sumCash = 0, sumDeductions = 0, sumAdditions = 0;
                var colTotals = new Array(headers.length).fill(0);
                var colIsNumeric = new Array(headers.length).fill(false);

                $(dtNodes).each(function () {
                    var tr = $(this);
                    if (tr.find('.emp-checkbox').length > 0 && !tr.find('.emp-checkbox').is(':checked')) {
                        return;
                    }

                    var rowCells = [];
                    tr.find('td').each(function (index) {
                        if (index === 0) return;
                        var colIdx = index - 1;
                        var hName = (headers[colIdx] || '').toLowerCase();
                        var cell = $(this);
                        var rawVal = '';

                        if (index === 1) {
                            rawVal = String(slCounter++);
                        } else if (cell.find('input[type="hidden"].in-salary-hold-string').length > 0) {
                            rawVal = cell.find('input[type="hidden"].in-salary-hold-string').val() === 'Hold' ? 'Hold' : 'Active';
                        } else if (cell.find('input:not([type="hidden"])').length > 0) {
                            rawVal = cell.find('input:not([type="hidden"])').val();
                        } else {
                            rawVal = cell.clone().children('input').remove().end().text().trim();
                        }

                        var isTextCol = (colIdx <= 6) || hName.includes('date') || hName.includes('remark') || hName.includes('account') || hName.includes('id check') || hName.includes('salary hold');
                        if (!isTextCol) {
                            var numVal = parseFloat(String(rawVal).replace(/,/g, '')) || 0;
                            colTotals[colIdx] += numVal;
                            colIsNumeric[colIdx] = true;

                            if (hName === 'gross') sumGross += numVal;
                            else if (hName === 'net payable') sumNetPayable += numVal;
                            else if (hName === 'bank') sumBank += numVal;
                            else if (hName === 'cash') sumCash += numVal;
                            else if (hName.includes('advance') || hName.includes('lunch') || hName.includes('absent (amount)') || hName.includes('arrears') || hName.includes('others deduction') || hName === 'tax') {
                                sumDeductions += numVal;
                            } else if (hName.includes('special') || hName.includes('punctuality') || hName.includes('overtime') || hName === 'arrear' || hName.includes('duty/food')) {
                                sumAdditions += numVal;
                            }
                            rowCells.push({ val: numVal, type: (hName.includes('days') || hName.includes('meal count')) ? 'qty' : 'num', hName: hName });
                        } else {
                            rowCells.push({ val: rawVal, type: 'text', hName: hName });
                        }
                    });
                    rows.push(rowCells);
                });

                if (rows.length === 0) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('No Rows Selected', 'Please select at least one employee row to export.', 'warning');
                    } else {
                        alert('Please select at least one employee row to export.');
                    }
                    return;
                }

                var esc = function (s) {
                    return String(s === null || s === undefined ? '' : s)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                };
                var fmtMoney = function (n) {
                    return (parseFloat(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                };

                var totalCols = headers.length;
                var nowStr = new Date().toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

                var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
                html += '<head><meta charset="UTF-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Payroll Workplace</x:Name><x:WorksheetOptions><x:DisplayGridlines/><x:FreezePanes/><x:FrozenNoSplit/><x:SplitHorizontal>6</x:SplitHorizontal><x:TopRowBottomPane>6</x:TopRowBottomPane><x:SplitVertical>4</x:SplitVertical><x:LeftColumnRightPane>4</x:LeftColumnRightPane><x:ActivePane>0</x:ActivePane></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
                html += '<style>';
                html += 'body, table { font-family: "Segoe UI", Calibri, Arial, sans-serif; font-size: 10pt; }';
                html += 'table { border-collapse: collapse; }';
                html += 'td, th { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: middle; white-space: nowrap; }';
                html += '.num { mso-number-format:"\\#\\,\\#\\#0\\.00"; text-align: right; }';
                html += '.qty { mso-number-format:"0\\.00"; text-align: center; }';
                html += '.txt { mso-number-format:"\\@"; text-align: left; }';
                html += '.txt-c { mso-number-format:"\\@"; text-align: center; }';
                html += '</style></head><body>';

                html += '<table>';
                // Row 1: Company Title
                html += '<tr><td colspan="' + totalCols + '" style="background:#0f766e; color:#ffffff; font-size:15pt; font-weight:bold; text-align:left; padding:10px 14px; border:none;">THE PREMIUM HOMES LTD &mdash; PAYROLL WORKPLACE SHEET</td></tr>';
                // Row 2: Project & Period Subtitle
                html += '<tr><td colspan="' + totalCols + '" style="background:#f0fdf4; color:#115e59; font-size:10.5pt; font-weight:600; text-align:left; padding:6px 14px; border-bottom:2px solid #0f766e;">Project: ' + esc(projectName) + ' &nbsp;|&nbsp; Period: ' + esc(monthLabel) + ' &nbsp;|&nbsp; Active Staff: ' + rows.length + ' &nbsp;|&nbsp; Exported: ' + esc(nowStr) + '</td></tr>';
                // Row 3: Visual Summary KPI Strip
                html += '<tr>';
                html += '<td colspan="5" style="background:#f8fafc; font-weight:bold; color:#334155; padding:8px 10px;">Employees: <span style="color:#0f172a; font-size:11pt;">' + rows.length + ' Staff</span></td>';
                html += '<td colspan="6" style="background:#f0fdf4; font-weight:bold; color:#166534; padding:8px 10px;">Total Gross: ৳ ' + fmtMoney(sumGross) + '</td>';
                html += '<td colspan="6" style="background:#eff6ff; font-weight:bold; color:#1e40af; padding:8px 10px;">Total Additions: ৳ ' + fmtMoney(sumAdditions) + '</td>';
                html += '<td colspan="7" style="background:#fff1f2; font-weight:bold; color:#9f1239; padding:8px 10px;">Total Deductions: ৳ ' + fmtMoney(sumDeductions) + '</td>';
                html += '<td colspan="6" style="background:#ecfdf5; font-weight:bold; color:#065f46; padding:8px 10px;">Net Payable: ৳ ' + fmtMoney(sumNetPayable) + '</td>';
                html += '<td colspan="' + Math.max(1, totalCols - 30) + '" style="background:#f5f3ff; font-weight:bold; color:#4c1d95; padding:8px 10px;">Bank: ৳ ' + fmtMoney(sumBank) + ' &nbsp;|&nbsp; Cash: ৳ ' + fmtMoney(sumCash) + '</td>';
                html += '</tr>';
                // Row 4: Blank Spacer
                html += '<tr><td colspan="' + totalCols + '" style="border:none; height:6px; padding:0;"></td></tr>';

                // Row 5: Section Group Header Band
                html += '<tr>';
                headers.forEach(function (h) {
                    var hl = h.toLowerCase();
                    var grpBg = '#1e293b', grpLabel = 'EMPLOYEE INFO';
                    if (hl.includes('basic') || hl.includes('recreation') || hl.includes('conveyance') || hl.includes('medical') || hl.includes('house rent') || hl.includes('special') || hl === 'gross' || hl.includes('daily')) {
                        grpBg = '#0f766e'; grpLabel = 'SALARY & ALLOWANCES';
                    } else if (hl.includes('advance') || hl.includes('meal') || hl.includes('lunch') || hl.includes('absent') || hl.includes('hold') || hl.includes('arrears') || hl.includes('others deduction')) {
                        grpBg = '#b45309'; grpLabel = 'ATTENDANCE & DEDUCTIONS';
                    } else if (hl.includes('punctuality') || hl.includes('overtime') || hl === 'arrear' || hl.includes('duty/food')) {
                        grpBg = '#1d4ed8'; grpLabel = 'BONUSES & ADDITIONS';
                    } else if (hl.includes('joining') || hl.includes('resignation') || hl.includes('effective days')) {
                        grpBg = '#475569'; grpLabel = 'SERVICE & CYCLE';
                    } else if (hl.includes('net') || hl === 'tax' || hl === 'bank' || hl === 'cash' || hl.includes('account') || hl === 'amount' || hl.includes('remark') || hl.includes('id check')) {
                        grpBg = '#15803d'; grpLabel = 'NET PAYABLE & DISBURSEMENT';
                    }
                    html += '<th style="background:' + grpBg + '; color:#e2e8f0; font-size:8pt; font-weight:bold; text-align:center; padding:3px 6px; letter-spacing:0.4px;">' + grpLabel + '</th>';
                });
                html += '</tr>';

                // Row 6: Column Headers
                html += '<tr>';
                headers.forEach(function (h) {
                    var hl = h.toLowerCase();
                    var thBg = '#334155';
                    if (hl === 'gross' || hl === 'net salary' || hl === 'net payable') thBg = '#065f46';
                    else if (hl === 'bank' || hl === 'cash' || hl === 'amount') thBg = '#1e3a8a';
                    else if (hl.includes('deduct') || hl.includes('absent') || hl.includes('advance') || hl.includes('lunch') || hl === 'tax') thBg = '#9a3412';
                    html += '<th style="background:' + thBg + '; color:#ffffff; font-size:9.5pt; font-weight:bold; text-align:center; padding:7px 8px;">' + esc(h) + '</th>';
                });
                html += '</tr>';

                // Data Rows
                rows.forEach(function (r, rIdx) {
                    var rowBg = (rIdx % 2 === 0) ? '#ffffff' : '#f8fafc';
                    html += '<tr>';
                    r.forEach(function (cell, cIdx) {
                        var h = cell.hName;
                        var bg = rowBg;
                        var fw = 'normal';
                        var color = '#0f172a';

                        if (h === 'gross') { bg = '#f0fdf4'; fw = 'bold'; color = '#166534'; }
                        else if (h === 'net salary' || h === 'net payable') { bg = '#dcfce7'; fw = 'bold'; color = '#065f46'; }
                        else if (h === 'bank' || h === 'amount') { bg = '#eff6ff'; fw = 'bold'; color = '#1e40af'; }
                        else if (h === 'cash') { bg = '#fefce8'; fw = 'bold'; color = '#854d0e'; }
                        else if (h === 'salary hold' && cell.val === 'Hold') { bg = '#fee2e2'; fw = 'bold'; color = '#b91c1c'; }

                        if (cell.type === 'num') {
                            html += '<td class="num" style="background:' + bg + '; font-weight:' + fw + '; color:' + color + ';">' + fmtMoney(cell.val) + '</td>';
                        } else if (cell.type === 'qty') {
                            html += '<td class="qty" style="background:' + bg + '; font-weight:' + fw + '; color:' + color + ';">' + (parseFloat(cell.val) || 0) + '</td>';
                        } else {
                            var cls = (cIdx === 0 || cIdx === 4 || h.includes('date') || h === 'salary hold') ? 'txt-c' : 'txt';
                            html += '<td class="' + cls + '" style="background:' + bg + '; font-weight:' + (cIdx === 2 ? '600' : fw) + '; color:' + color + ';">' + esc(cell.val) + '</td>';
                        }
                    });
                    html += '</tr>';
                });

                // Grand Total Footer Row
                html += '<tr>';
                headers.forEach(function (h, cIdx) {
                    if (cIdx < 6) {
                        html += '<td style="background:#0f766e; color:#ffffff; font-weight:bold;"></td>';
                    } else if (cIdx === 6) {
                        html += '<td style="background:#0f766e; color:#ffffff; font-weight:bold; text-align:right;">GRAND TOTAL:</td>';
                    } else if (colIsNumeric[cIdx]) {
                        var hl = h.toLowerCase();
                        if (hl.includes('days') || hl.includes('meal count')) {
                            html += '<td class="qty" style="background:#0f766e; color:#ffffff; font-weight:bold;">' + (Math.round(colTotals[cIdx] * 100) / 100) + '</td>';
                        } else {
                            html += '<td class="num" style="background:#0f766e; color:#ffffff; font-weight:bold;">' + fmtMoney(colTotals[cIdx]) + '</td>';
                        }
                    } else {
                        html += '<td style="background:#0f766e; color:#ffffff; font-weight:bold;"></td>';
                    }
                });
                html += '</tr>';
                html += '</table></body></html>';

                var cleanProj = projectName.replace(/[^a-zA-Z0-9_-]/g, '_');
                var fileName = 'Payroll_Workplace_' + cleanProj + '_' + monthLabel.replace(/\s+/g, '_') + '.xls';
                var blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
                var url = URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = fileName;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
            };
            
            // Assign save function to window so the button can access it
            window.saveWorkspaceData = function(btn) {
                var projectId = $('#payrollProject').val();
                if (!projectId) {
                    Swal.fire('Error', 'Please select a Payroll Project before saving.', 'error');
                    return;
                }

                $(btn).prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Saving...');

                var rowData = [];
                var dtNodes = table.rows().nodes();
                var totalCycleDaysPayload = <?= (int) ($cycleTotalDays ?? 30) ?>;

                $(dtNodes).each(function () {
                    var tr = $(this);
                    
                    var isExcluded = tr.find('.emp-checkbox').is(':checked') ? 0 : 1;
                    var payslipIdStr = tr.attr('data-payslip-id');
                    var payslipId = parseInt(payslipIdStr || '0', 10);
                    var employeeId = parseInt(tr.attr('data-employee-id') || '0', 10);
                    
                    var netSalary = parseFloat(tr.find('.cell-net').text().trim().replace(/,/g, '')) || 0;
                    var grossVal = parseFloat(tr.find('.cell-gross').attr('data-val')) || 0;
                    var dailyVal = parseFloat(tr.find('.cell-daily').attr('data-val')) || 0;
                    var parsedSrv = parseFloat(tr.attr('data-service-days'));
                    var serviceDays = !isNaN(parsedSrv) ? parsedSrv : totalCycleDaysPayload;
                    var totalEarningBase = (serviceDays < totalCycleDaysPayload && dailyVal > 0)
                        ? Math.round(serviceDays * dailyVal * 100) / 100
                        : grossVal;
                    var totalEarning = totalEarningBase;
                    var totalDeduction = 0;
                    var salaryHoldString = tr.find('.in-salary-hold-string').val() || '';
                    var bankAmount = parseFloat(tr.find('.in-bank').val()) || 0;
                    var cashAmount = parseFloat(tr.find('.in-cash').val()) || 0;
                    var lateUnpaidAbsentDays = parseFloat(tr.find('.in-absent-days').val()) || 0;
                    var effectiveDaysVal = parseFloat(tr.find('.cell-effective-days').attr('data-val'));
                    if (isNaN(effectiveDaysVal)) {
                        effectiveDaysVal = Math.max(0, Math.round((serviceDays - lateUnpaidAbsentDays) * 100) / 100);
                    }
                    var remarks = tr.find('.in-remarks').val() || '';
                    var attRemarks = tr.find('.in-att-remarks').val() || '';

                    // New fields
                    var recreation_allowance = parseFloat(tr.find('.in-recreation').val()) || 0;
                    var conveyance_allowance = parseFloat(tr.find('.in-conveyance').val()) || 0;
                    var medical_allowance = parseFloat(tr.find('.in-medical').val()) || 0;
                    var house_rent_allowance = parseFloat(tr.find('.in-houserent').val()) || 0;
                    var special_allowance = parseFloat(tr.find('.in-special-allowance').val()) || 0;
                    var advance_salary = parseFloat(tr.find('.in-advance').val()) || 0;
                    var meal_count = parseFloat(tr.find('.in-mealcount').val()) || 0;
                    var subsidized_lunch = parseFloat(tr.find('.in-sublunch').val()) || 0;
                    var unpaid_absent_amount = parseFloat(tr.find('.in-unpaid').val()) || 0;
                    var arrears_deduction = parseFloat(tr.find('.in-arrears-deduct').val()) || 0;
                    var others_deduction = parseFloat(tr.find('.in-others-deduct').val()) || 0;
                    var punctuality_bonus = parseFloat(tr.find('.in-punctuality').val()) || 0;
                    var overtime = parseFloat(tr.find('.in-overtime').val()) || 0;
                    var arrears_earning = parseFloat(tr.find('.in-arrear').val()) || 0;
                    var duty_allowance = parseFloat(tr.find('.in-otherallow').val()) || 0;
                    var tax = parseFloat(tr.find('.in-tax').val()) || 0;
                    
                    var dynamicDetails = {}; // Unused now but kept for compatibility
                    
                    tr.find('.in-earning, .in-deduct').each(function() {
                        var val = parseFloat($(this).val()) || 0;
                        if ($(this).hasClass('in-deduct')) {
                            totalDeduction += val;
                        }
                        if ($(this).hasClass('in-earning') && !$(this).hasClass('in-basic-allowance')) {
                            totalEarning += val;
                        }
                    });

                    rowData.push({
                        payslip_id: payslipId,
                        employee_id: employeeId,
                        net_salary: netSalary,
                        total_earning: totalEarning,
                        total_deduction: totalDeduction,
                        salary_hold: salaryHoldString,
                        bank_amount: bankAmount,
                        cash_amount: cashAmount,
                        late_unpaid_absent_days: lateUnpaidAbsentDays,
                        effective_days: effectiveDaysVal,
                        cycle_days: totalCycleDaysPayload,
                        remarks: remarks,
                        attendance_remarks: attRemarks,
                        is_excluded: isExcluded,
                        details: dynamicDetails,
                        recreation_allowance: recreation_allowance,
                        conveyance_allowance: conveyance_allowance,
                        medical_allowance: medical_allowance,
                        house_rent_allowance: house_rent_allowance,
                        special_allowance: special_allowance,
                        advance_salary: advance_salary,
                        meal_count: meal_count,
                        subsidized_lunch: subsidized_lunch,
                        unpaid_absent_amount: unpaid_absent_amount,
                        arrears_deduction: arrears_deduction,
                        others_deduction: others_deduction,
                        punctuality_bonus: punctuality_bonus,
                        overtime: overtime,
                        arrears_earning: arrears_earning,
                        duty_allowance: duty_allowance,
                        tax: tax
                    });
                });

                if (rowData.length === 0) {
                    Swal.fire('Warning', 'No payslips data to save.', 'warning');
                    $(btn).prop('disabled', false).html(hasSavedData ? '<i class="fa-solid fa-edit me-1"></i> Update Data' : '<i class="fa-solid fa-save me-1"></i> Save Data');
                    return;
                }

                $.ajax({
                    url: '<?= $GLOBALS['base_url'] ?>/save-workspace-payslips',
                    type: 'POST',
                    contentType: 'application/json',
                    dataType: 'json',
                    data: JSON.stringify({
                        project_id: projectId,
                        year: $('select[name="year"]').val() || '',
                        month: $('select[name="month"]').val() || '',
                        cycle_days: totalCycleDaysPayload,
                        rows: rowData
                    }),
                    success: function (res) {
                        try {
                            if (typeof res === 'string') {
                                res = JSON.parse(res);
                            }
                        } catch(e) {}
                        
                        if (res.success) {
                            Swal.fire('Success', res.message, 'success').then(() => {
                                window.location.href = '<?= $GLOBALS['base_url'] ?><?= !empty($isHrmV2Mode) ? '/hrm-v2/payroll' : '/payroll-workspace' ?>?payroll_project_id=' + projectId;
                            });
                        } else {
                            Swal.fire('Error', res.message || 'Operation failed', 'error');
                            $(btn).prop('disabled', false).html(hasSavedData ? '<i class="fa-solid fa-edit me-1"></i> Update Data' : '<i class="fa-solid fa-save me-1"></i> Save Data');
                        }
                    },
                    error: function () {
                        Swal.fire('Error', 'Server connection failed', 'error');
                        $(btn).prop('disabled', false).html(hasSavedData ? '<i class="fa-solid fa-edit me-1"></i> Update Data' : '<i class="fa-solid fa-save me-1"></i> Save Data');
                    }
                });
            };
        }

        // Clean event listeners wrapped inside DOMContentLoaded (safe with footer jQuery)
        $(document).on('click', '.btn-salary-hold', function() {
            var btn = $(this);
            var hiddenInput = btn.siblings('.in-salary-hold-string');
            if (hiddenInput.val() === 'Hold') {
                hiddenInput.val('');
                btn.text('Unhold').removeClass('btn-danger').addClass('btn-success');
            } else {
                hiddenInput.val('Hold');
                btn.text('Hold').removeClass('btn-success').addClass('btn-danger');
            }
        });

        // --- Database-driven Employee Selection ---
        function updateMasterCheckbox() {
            let allChecked = true;
            let totalCount = 0;
            var nodes = [];
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#workspaceTable')) {
                nodes = $('#workspaceTable').DataTable().rows().nodes();
            } else {
                nodes = document.querySelectorAll('.calc-row');
            }
            $(nodes).each(function() {
                var $cb = $(this).find('.emp-checkbox');
                if ($cb.length > 0) {
                    totalCount++;
                    if (!$cb.prop('checked')) {
                        allChecked = false;
                    }
                }
            });
            $('.select-all-employees, #selectAllEmployees').prop('checked', allChecked && totalCount > 0);
        }
        
        setTimeout(function() {
            updateMasterCheckbox();
            calculateFooterTotals();
        }, 200);

        if ($.fn.DataTable) {
            $('#workspaceTable').on('draw.dt', function() {
                updateMasterCheckbox();
                calculateFooterTotals();
            });
        }

        $(document).on('click', '.select-all-employees, #selectAllEmployees', function(e) {
            e.stopPropagation();
        });

        $(document).on('change', '.select-all-employees, #selectAllEmployees', function(e) {
            e.stopPropagation();
            var isChecked = $(this).prop('checked');
            $('.select-all-employees, #selectAllEmployees').prop('checked', isChecked);

            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#workspaceTable')) {
                var dtNodes = $('#workspaceTable').DataTable().rows().nodes();
                $(dtNodes).find('.emp-checkbox').prop('checked', isChecked);
            }
            $('#workspaceTable tbody .emp-checkbox').prop('checked', isChecked);

            calculateFooterTotals();
        });
        
        $(document).on('change', '.emp-checkbox', function() {
            if (!$(this).prop('checked')) {
                $('.select-all-employees, #selectAllEmployees').prop('checked', false);
            } else {
                updateMasterCheckbox();
            }
            calculateFooterTotals();
        });

        // Delegated click listener for delete buttons
        $(document).on('click', '.btn-delete-payroll-proj', function(e) {
            e.preventDefault();
            var id = $(this).attr('data-id') || $(this).data('id');
            var name = $(this).attr('data-name') || $(this).data('name');
            window.confirmDeletePayrollProject(id, name);
        });

    }); // End of DOMContentLoaded
</script>

