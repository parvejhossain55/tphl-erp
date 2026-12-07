<?php
/**
 * TPHL-ERP (V1) — Dedicated "HRM V2" Sidebar Menu Partial
 * Uses V1's existing RBAC permissions (permissions + role_permissions) and layout styling.
 */
// Temporarily hidden from sidebar menu (set to true when ready to re-enable HRM V2 menu)
$hrmV2SidebarVisible = false;
if (!$hrmV2SidebarVisible) {
    return;
}

if (!function_exists('hrmV2Can')) {
    $v2Helper = dirname(__DIR__, 2) . '/helpers/hrm_v2_helper.php';
    if (file_exists($v2Helper)) {
        require_once $v2Helper;
    }
} 
if (!function_exists('hrmV2Can')) {
    return;
}
$hrmV2RouteList = [
    'hrm-v2/dashboard', 'hrm-v2/hr-intern-dashboard', 'hrm-v2/executive-reports',
    'hrm-v2/my-team-attendance', 'hrm-v2/masters', 'hrm-v2/employees', 'hrm-v2/employees/create',
    'hrm-v2/my-profile', 'hrm-v2/my-work',
    'hrm-v2/attendance', 'hrm-v2/self-service', 'hrm-v2/payroll', 'hrm-v2/my-payslips',
    'hrm-v2/advance-salary', 'hrm-v2/meals', 'hrm-v2/recruitment', 'hrm-v2/appraisals',
    'hrm-v2/offboarding', 'hrm-v2/letters', 'hrm-v2/helpdesk', 'hrm-v2/approvals',
];
$isHrmV2Active = strpos((string) ($current_route ?? ''), 'hrm-v2/') === 0;
$hrmV2Items = [];

// Role-specific Dashboard Menu Visibility inside HRM V2:
// - Management Portal roles (Admin, Super Admin, Chief Officer, Management Viewer, SEAL CEO, Board of Director):
//   HIDE all HRM V2 dashboard menu links (they already use Management Portal).
// - HR Head (role 4) & HR Executive (role 41): Show ONLY HR / HR Executive Dashboard.
// - HR Intern (role 42 / 'hr intern'): Show ONLY HR Intern Dashboard.
// - All other normal employees / dept heads: Show ONLY Employee Dashboard.
$sbRoleId   = (int) ($_SESSION['user']['role_id'] ?? 0);
$sbRoleName = strtolower(trim((string) ($_SESSION['user']['role_name'] ?? '')));
$isMgmtPortalRole = in_array($sbRoleId, [1, 3, 33, 34, 35, 38], true)
    || in_array($sbRoleName, ['admin', 'super admin', 'chief officer', 'management', 'management viewer', 'seal ceo', 'board of director'], true);
$isHrHeadRole = ($sbRoleId === 4 || $sbRoleName === 'hr' || $sbRoleName === 'hr head');
$isHrExecRole = ($sbRoleId === 41 || $sbRoleName === 'hr executive');
$isHrInternRole = ($sbRoleId === 42 || $sbRoleName === 'hr intern');

if (!$isMgmtPortalRole) {
    if ($isHrHeadRole && hrmV2Can('HRM V2: HR Dashboard')) {
        $hrmV2Items[] = ['route' => 'hrm-v2/dashboard', 'label' => 'HR Dashboard', 'icon' => 'fa-solid fa-gauge-high'];
    } elseif ($isHrExecRole && hrmV2Can('HRM V2: HR Dashboard')) {
        $hrmV2Items[] = ['route' => 'hrm-v2/dashboard', 'label' => 'HR Executive Dashboard', 'icon' => 'fa-solid fa-gauge-high'];
    } elseif ($isHrInternRole && hrmV2Can('HRM V2: HR Intern Dashboard')) {
        $hrmV2Items[] = ['route' => 'hrm-v2/hr-intern-dashboard', 'label' => 'HR Intern Dashboard', 'icon' => 'fa-solid fa-user-graduate'];
    } elseif (hrmV2Can('HRM V2: Self Service')) {
        $hrmV2Items[] = ['route' => 'hrm-v2/employee-dashboard', 'label' => 'Employee Dashboard', 'icon' => 'fa-solid fa-house-user'];
    }
}
if (hrmV2IsDeptOrTeamHead($db ?? null)) {
    $hrmV2Items[] = ['route' => 'hrm-v2/my-team-attendance', 'label' => 'My Team Attendance Report', 'icon' => 'fa-solid fa-people-group'];
}
if (hrmV2Can('HRM V2: HR Approval Hub')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/approvals', 'label' => 'HR Approval Hub', 'icon' => 'fa-solid fa-stamp'];
}
if (hrmV2Can('HRM V2: Masters Manage')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/masters', 'label' => 'Org & Policy Masters', 'icon' => 'fa-solid fa-sliders'];
}
if (hrmV2Can(['HRM V2: Employee View', 'HRM V2: Employee Manage'])) {
    $hrmV2Items[] = ['route' => 'hrm-v2/employees', 'label' => 'Employee Directory & ID', 'icon' => 'fa-solid fa-id-card'];
}
if (hrmV2Can(['HRM V2: Attendance Manage', 'HRM V2: Biometric Devices', 'HRM V2: Leave & Late Approve'])) {
    $hrmV2Items[] = ['route' => 'hrm-v2/attendance', 'label' => 'Attendance, Biometric & Leave', 'icon' => 'fa-solid fa-fingerprint'];
}
if (hrmV2Can('HRM V2: Self Service')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/my-profile', 'label' => 'My Profile', 'icon' => 'fa-solid fa-user-circle'];
    if (function_exists('hasPermission') && hasPermission('Task Manage')) {
        $hrmV2Items[] = ['route' => 'hrm-v2/my-work', 'label' => 'My Work', 'icon' => 'fa-solid fa-briefcase', 'badge' => (int) ($myWorkPendingCount ?? 0)];
    }
    $hrmV2Items[] = ['route' => 'hrm-v2/self-service', 'label' => 'My Attendance & Others', 'icon' => 'fa-solid fa-mobile-screen-button'];
} elseif (function_exists('hasPermission') && hasPermission('Task Manage')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/my-work', 'label' => 'My Work', 'icon' => 'fa-solid fa-briefcase', 'badge' => (int) ($myWorkPendingCount ?? 0)];
}
if (hrmV2Can(['HRM V2: Payroll Manage', 'HRM V2: Payroll Approve', 'HRM V2: Payroll Disburse'])) {
    $hrmV2Items[] = ['route' => 'hrm-v2/payroll', 'label' => 'Payroll & Payslip Records', 'icon' => 'fa-solid fa-money-check-dollar'];
}
if (hrmV2Can('HRM V2: My Payslips')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/my-payslips', 'label' => 'My Payslips', 'icon' => 'fa-solid fa-file-invoice-dollar'];
}
if (hrmV2Can(['HRM V2: Advance Salary Manage', 'HRM V2: Self Service'])) {
    $hrmV2Items[] = ['route' => 'hrm-v2/advance-salary', 'label' => 'Advance Salary', 'icon' => 'fa-solid fa-hand-holding-dollar'];
}
if (hrmV2Can('HRM V2: Meal Manage')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/meals', 'label' => 'Office Meal Workplace', 'icon' => 'fa-solid fa-utensils'];
}
if (hrmV2Can(['HRM V2: Self Service', 'HRM V2: Meal Manage'])) {
    $hrmV2Items[] = ['route' => 'hrm-v2/my-meals', 'label' => 'My Meal Service', 'icon' => 'fa-solid fa-bowl-food'];
}
if (hrmV2Can(['HRM V2: Manpower Requisition', 'HRM V2: ATS Manage', 'HRM V2: Upcoming Joining & Offer'])) {
    $hrmV2Items[] = ['route' => 'hrm-v2/recruitment', 'label' => 'Recruitment, ATS & Joining', 'icon' => 'fa-solid fa-briefcase'];
}
if (hrmV2Can('HRM V2: Increment & Promotion')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/appraisals', 'label' => 'Increment & Promotion', 'icon' => 'fa-solid fa-arrow-trend-up'];
}
if (hrmV2Can('HRM V2: Offboarding & Clearance')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/offboarding', 'label' => 'Offboarding & Settlement', 'icon' => 'fa-solid fa-door-open'];
}
if (hrmV2Can('HRM V2: Letters & Signatures')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/letters', 'label' => 'Official Letters & Signatures', 'icon' => 'fa-solid fa-file-signature'];
}
if (hrmV2Can(['HRM V2: Help Desk Admin', 'HRM V2: Help Desk Employee'])) {
    $hrmV2Items[] = ['route' => 'hrm-v2/helpdesk', 'label' => 'HR Help Desk & Feedback', 'icon' => 'fa-solid fa-headset'];
}
if (hrmV2Can('HRM V2: Executive Reports')) {
    $hrmV2Items[] = ['route' => 'hrm-v2/executive-reports', 'label' => 'Executive HR Reports', 'icon' => 'fa-solid fa-chart-pie'];
}
?>
<?php if (!empty($hrmV2Items)): ?>
    <li class="sidebar__menu-category">
        <span class="category-name">HRM V2 Suite</span>
    </li>
    <li class="slide has-sub <?= $isHrmV2Active ? 'open active' : '' ?>">
        <a href="javascript:void(0);"
           class="sidebar__menu-item <?= $isHrmV2Active ? 'menu-open active' : '' ?>">
            <div class="side-menu__icon"><i class="fa-solid fa-layer-group" style="color:#0f6b43;"></i></div>
            <span class="sidebar__menu-label fw-semibold">HRM V2</span>
            <span class="badge rounded-pill ms-auto me-2" style="background:#0f6b43;color:#fff;font-size:10px;">V2</span>
            <i class="fa-regular fa-angle-down side-menu__angle"></i>
        </a>
        <ul class="sidebar-menu child2" style="<?= $isHrmV2Active ? 'display:block;' : 'display:none;' ?>">
            <?php foreach ($hrmV2Items as $item): ?>
                <?php $activeCls = (strpos((string) ($current_route ?? ''), $item['route']) === 0) ? 'active' : ''; ?>
                <li class="slide <?= $activeCls ?>">
                    <a href="<?= $base_url ?>/<?= $item['route'] ?>"
                       class="sidebar__menu-item <?= $activeCls ?>">
                        <i class="<?= $item['icon'] ?> me-2" style="width:16px;text-align:center;"></i>
                        <span><?= hrmV2E($item['label']) ?></span>
                        <?php if (!empty($item['badge']) && (int) $item['badge'] > 0): ?>
                            <span class="badge bg-danger ms-auto rounded-pill" style="font-size:10px;padding:2px 6px;line-height:1.1;"><?= (int) $item['badge'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </li>
<?php endif; ?>
