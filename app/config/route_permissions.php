<?php

/**
 * Centralized Route & Controller RBAC Policy Map for TPHL-ERP.
 *
 * Strictly aligned with existing sidebar.php & controller business rules so
 * zero legitimate workflows break while unauthorized direct URL / API hits
 * are blocked with HTTP 403 Forbidden and logged via PHP error_log().
 *
 * Quick Safety Switch:
 *   Set 'enforce' => false to switch to audit-only mode (logs 403s without blocking).
 */

$MGMT_ROLES         = [1, 3, 33, 34, 35, 38, 42];
$SUPER_ADMIN_ROLES  = [1, 3];
$ACCOUNTS_ROLES     = [6, 30, 36];
$SALES_ROLES        = [5, 8, 9];
$CED_ROLES          = [7, 37, 39];
$DM_ROLES           = [10, 11];
$HRM_ROLES          = [4];
$OPS_ROLES          = [20, 32];
$CON_CORE_ROLES     = [12, 15, 22];
$PURCHASE_ROLES     = [17, 23, 31];
$QC_ROLES           = [13, 24, 25];
$DESIGN_ROLES       = [16, 18, 19, 21];
$LAND_ROLES         = [14];

return [
    'enforce' => true,

    'super_admin_roles' => $SUPER_ADMIN_ROLES,
    'management_roles'  => $MGMT_ROLES,

    // =========================================================================
    // 1. VERIFIED PUBLIC ROUTES (no login / bearer token required)
    // =========================================================================
    'public_routes' => [
        '',
        'admin-login',
        'logout',
        'admin-registration',
        'verify-receipt',
        'download-receipt',
        'public-receipt',
        'api/verify-receipt',
        'api/client-payment-info',
        'api/user-payment-info',
        'user-payment-info',
        'client-payment-info',
        'api/project-expenses',
        'api/client-authenticate',
        'api/client-details',
        'api/client-feedback/submit',
        'api/departments',
        'api/jobs',
        'api/jobs/apply',
        'api/v1/leads/repibee',
        'api/leads/repibee',
        'api/polls/vote',
        'api/property-ai-chat',
        'todo/cron',
    ],

    'public_prefixes' => [
        'verify-receipt/',
        'download-receipt/',
        'public-receipt/',
        'api/verify-receipt/',
        'api/polls/project/',
        'api/polls/vote/',
    ],

    // =========================================================================
    // 2. AUTHENTICATED COMMON CONTROLLERS (company-wide / self-service modules
    //    accessible to every logged-in employee; controllers enforce row scope)
    // =========================================================================
    'authenticated_common_controllers' => [
        'SwitchRoleController',
        'NotificationController',
        'TodoListController',
        'TutorialController',
        'MyWorkController',
        'MyApprovalHistoryController',
        'FeatureRequisitionController',
        'RequisitionRevisionController',
        'Ai\\ChatController',
        'ProjectOtherCostController',
        'Phase2\\FundRequisitionController',
        'TaskController',
        'TaskV2Controller',
        'EmployeeTaskController',
        'Phase2\\OfficeProcurementOrderController',
        'Phase2\\OfficeProcurementVendorController',
    ],

    // =========================================================================
    // 3. SPECIFIC CONTROLLER@METHOD OVERRIDES (highest priority after public)
    // =========================================================================
    'action_rules' => [
        // Login / activity heartbeat
        'LoginController@updateActivity' => ['authenticated' => true],

        // Home / universal request detail & approval actions (controller checks approver authority)
        'HomeController@index' => [
            'roles'         => $MGMT_ROLES,
            'permissions'   => ['role & permission'],
            'exclude_roles' => [7, 9],
        ],
        'HomeController@show' => ['authenticated' => true],
        'HomeController@approveFull' => [
            'roles'       => array_merge($MGMT_ROLES, [4, 6, 9, 15, 17, 20, 22, 24, 25, 30, 39, 42]),
            'permissions' => ['role & permission', 'Hr Manage', 'accounts manage', 'Construction Management', 'Operation manage'],
            'helpers'     => ['isDirectorAdmin'],
        ],
        'HomeController@approvePartial' => [
            'roles'       => array_merge($MGMT_ROLES, [4, 6, 9, 15, 17, 20, 22, 24, 25, 30, 39, 42]),
            'permissions' => ['role & permission', 'Hr Manage', 'accounts manage', 'Construction Management', 'Operation manage'],
            'helpers'     => ['isDirectorAdmin'],
        ],
        'HomeController@reject' => [
            'roles'       => array_merge($MGMT_ROLES, [4, 6, 9, 15, 17, 20, 22, 24, 25, 30, 39, 42]),
            'permissions' => ['role & permission', 'Hr Manage', 'accounts manage', 'Construction Management', 'Operation manage'],
            'helpers'     => ['isDirectorAdmin'],
        ],

        // Approval Alerts (loaded globally in layout modal for all logged-in users)
        'ApprovalRequestController@getActionableAlerts' => ['authenticated' => true],
        'ApprovalRequestController@approveDirectorAdmin' => [
            'roles'   => array_merge($MGMT_ROLES, [42]),
            'helpers' => ['isDirectorAdmin'],
        ],
        'ApprovalRequestController@rejectDirectorAdmin' => [
            'roles'   => array_merge($MGMT_ROLES, [42]),
            'helpers' => ['isDirectorAdmin'],
        ],

        // Lead History Timeline AJAX (controller enforces per-lead visibility scope for every role)
        'LeadController@getLeadHistoryAjax' => [
            'authenticated' => true,
            'permissions'   => ['sales & business', 'add Lead', 'view lead', 'Digital Marketing Panel', 'Upload CSV', 'CED Manage'],
        ],

        // UserController: profile view/edit/update enforces self-or-admin inside controller;
        // create/store also allows Role 5 & 'Add User'; list/delete requires User Manage / Admin
        'UserController@show'   => ['authenticated' => true],
        'UserController@edit'   => ['authenticated' => true],
        'UserController@update' => ['authenticated' => true],
        'UserController@create' => [
            'roles'       => array_merge($SUPER_ADMIN_ROLES, [4, 5]),
            'permissions' => ['role & permission', 'User Manage', 'Add User'],
        ],
        'UserController@store' => [
            'roles'       => array_merge($SUPER_ADMIN_ROLES, [4, 5]),
            'permissions' => ['role & permission', 'User Manage', 'Add User'],
        ],

        // EmployeeController: search suggestions used across forms; management routes are HR/Mgmt
        'EmployeeController@searchSuggestions' => ['authenticated' => true],

        // EmployeeDashboardController: self-service vs HR Tipsoi reports
        'EmployeeDashboardController@index'                   => ['authenticated' => true],
        'EmployeeDashboardController@myAttendance'            => ['authenticated' => true],
        'EmployeeDashboardController@myLeaves'                => ['authenticated' => true],
        'EmployeeDashboardController@myProfile'               => ['authenticated' => true],
        'EmployeeDashboardController@updateProfilePhoto'      => ['authenticated' => true],
        'EmployeeDashboardController@updateProfileInfo'       => ['authenticated' => true],
        'EmployeeDashboardController@myTipsoiInfo'            => ['authenticated' => true],
        'EmployeeDashboardController@getTipsoiData'           => ['authenticated' => true],
        'EmployeeDashboardController@getTipsoiHistory'        => ['authenticated' => true],
        'EmployeeDashboardController@getDevices'              => ['authenticated' => true],
        'EmployeeDashboardController@applyManualEntry'        => ['authenticated' => true],
        'EmployeeDashboardController@updateTaskStatus'        => ['authenticated' => true],
        'EmployeeDashboardController@updateTaskProgress'      => ['authenticated' => true],
        'EmployeeDashboardController@tipsoiPendingRequests'   => ['authenticated' => true],
        'EmployeeDashboardController@getTipsoiPendingRequests'=> ['authenticated' => true],
        'EmployeeDashboardController@getMyPendingApprovals'   => ['authenticated' => true],
        'EmployeeDashboardController@tipsoiMonthlyReport'     => ['roles' => array_merge($MGMT_ROLES, $HRM_ROLES), 'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage']],
        'EmployeeDashboardController@tipsoiDailyReport'       => ['roles' => array_merge($MGMT_ROLES, $HRM_ROLES), 'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage']],
        'EmployeeDashboardController@tipsoiDepartmentReport'  => ['roles' => array_merge($MGMT_ROLES, $HRM_ROLES), 'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage']],
        'EmployeeDashboardController@getTipsoiMonthlyData'    => ['roles' => array_merge($MGMT_ROLES, $HRM_ROLES), 'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage']],
        'EmployeeDashboardController@getTipsoiDailyData'      => ['roles' => array_merge($MGMT_ROLES, $HRM_ROLES), 'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage']],
        'EmployeeDashboardController@getTipsoiDepartmentData' => ['roles' => array_merge($MGMT_ROLES, $HRM_ROLES), 'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage']],

        // AttendanceTestController: self & supervisor vs HR admin
        'AttendanceTestController@myAttendanceTest'      => ['authenticated' => true],
        'AttendanceTestController@myTeamAttendance'      => ['authenticated' => true],
        'AttendanceTestController@applyLateApprovalSelf' => ['authenticated' => true],
        'AttendanceTestController@cancelLateApprovalSelf'=> ['authenticated' => true],
        'AttendanceTestController@approveSupervisorLate' => ['authenticated' => true],
        'AttendanceTestController@rejectSupervisorLate'  => ['authenticated' => true],

        // LeaveTestController: self & supervisor vs HR admin
        'LeaveTestController@myLeavesTest'           => ['authenticated' => true, 'permissions' => ['My Leave Request']],
        'LeaveTestController@applyLeaveSelf'         => ['authenticated' => true, 'permissions' => ['My Leave Request']],
        'LeaveTestController@cancelLeaveSelf'        => ['authenticated' => true, 'permissions' => ['My Leave Request']],
        'LeaveTestController@approveSupervisorLeave' => ['authenticated' => true],
        'LeaveTestController@rejectSupervisorLeave'  => ['authenticated' => true],
        'LeaveTestController@getEmployeeBalances'    => ['authenticated' => true, 'permissions' => ['My Leave Request']],

        // LeaveController: self-service leave apply vs HR leave management
        'LeaveController@createSelf'        => ['authenticated' => true, 'permissions' => ['My Leave Request']],
        'LeaveController@remainingDaysSelf' => ['authenticated' => true, 'permissions' => ['My Leave Request']],
        'LeaveController@store'             => ['authenticated' => true, 'permissions' => ['My Leave Request']],

        // EmpAttendanceController: mobile punch is self-service for employees
        'EmpAttendanceController@createMobilePuch'  => ['authenticated' => true],
        'EmpAttendanceController@storeMobilePunch'  => ['authenticated' => true],

        // MealTrackerController: personal meal modal/page is for every logged-in employee
        'MealTrackerController@myMeals'               => ['authenticated' => true],
        'MealTrackerController@getTodayMealStatus'    => ['authenticated' => true],
        'MealTrackerController@toggleTodayMeal'       => ['authenticated' => true],
        'MealTrackerController@toggleAllTimeMeal'     => ['authenticated' => true],
        'MealTrackerController@switchTodayMealBranch' => ['authenticated' => true],

        // HrmApiController: distinguish self-service Tipsoi calls (from my-tipsoi-info & footer)
        // vs HR/Payroll management APIs
        'HrmApiController@triggerLoginReminder'     => ['authenticated' => true],
        'HrmApiController@getLeaveCategories'       => ['authenticated' => true],
        'HrmApiController@applyTipsoiLeave'         => ['authenticated' => true],
        'HrmApiController@cancelTipsoiLeave'        => ['authenticated' => true],
        'HrmApiController@approveTipsoiLeave'       => ['authenticated' => true],
        'HrmApiController@applyTipsoiLateRequest'   => ['authenticated' => true],
        'HrmApiController@getTipsoiLateRequests'    => ['authenticated' => true],
        'HrmApiController@approveTipsoiLateRequest' => ['authenticated' => true],
        'HrmApiController@rejectTipsoiLateRequest'  => ['authenticated' => true],
        'HrmApiController@cancelTipsoiLateRequest'  => ['authenticated' => true],
        'HrmApiController@getTipsoiLateHistory'     => ['authenticated' => true],
        'HrmApiController@getTipsoiLateEntries'     => ['authenticated' => true],
        'HrmApiController@cancelTipsoiManualEntry'  => ['authenticated' => true],
        'HrmApiController@handleTipsoiAction'       => ['authenticated' => true],
        'HrmApiController@connectTipsoiAccount'     => ['authenticated' => true],
        // Called by HRM, Payroll & EmployeeController views (payslip-lists.php, external-employees.php, create-tipsoi-employee.php, attendance-report.php)
        'HrmApiController@getExternalEmployees' => [
            'roles'       => array_merge($MGMT_ROLES, $HRM_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES),
            'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage', 'accounts manage', 'Operation manage'],
            'helpers'     => ['isOperationRole'],
        ],
        'HrmApiController@getTipsoiDropdowns' => [
            'roles'       => array_merge($MGMT_ROLES, $HRM_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES),
            'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage', 'accounts manage', 'Operation manage'],
            'helpers'     => ['isOperationRole'],
        ],
        'HrmApiController@createTipsoiEmployee' => [
            'roles'       => array_merge($MGMT_ROLES, $HRM_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES),
            'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage', 'accounts manage', 'Operation manage'],
            'helpers'     => ['isOperationRole'],
        ],
        'HrmApiController@quickCreateEmployee' => [
            'roles'       => array_merge($MGMT_ROLES, $HRM_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES),
            'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage', 'accounts manage', 'Operation manage'],
            'helpers'     => ['isOperationRole'],
        ],
        'HrmApiController@getAttendanceReport' => [
            'roles'       => array_merge($MGMT_ROLES, $HRM_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage', 'accounts manage'],
        ],
        'HrmApiController@getLeaveHistory' => [
            'roles'       => array_merge($MGMT_ROLES, $HRM_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['Hr Manage', 'HRM Management', 'Payroll Manage', 'accounts manage'],
        ],

        // ErpTrackerController: submission form is accessible to employees/champions; dashboard/session mgmt is Management
        'ErpTrackerController@form'               => ['authenticated' => true],
        'ErpTrackerController@submitForm'         => ['authenticated' => true],
        'ErpTrackerController@viewSubmission'     => ['authenticated' => true],
        'ErpTrackerController@getDepartmentUsers' => ['authenticated' => true],

        // IncentiveController: self-claim & receipt confirmation vs admin/management config
        'IncentiveController@myIncentives'            => ['authenticated' => true],
        'IncentiveController@claimIncentive'          => ['authenticated' => true],
        'IncentiveController@claimTlOverride'         => ['authenticated' => true],
        'IncentiveController@claimAllTlOverrides'     => ['authenticated' => true],
        'IncentiveController@claimDesignatedIncentive'=> ['authenticated' => true],
        'IncentiveController@confirmReceipt'          => ['authenticated' => true],
        'IncentiveController@configSettings'          => ['roles' => array_merge($MGMT_ROLES, [6, 9, 20, 30, 32, 36]), 'permissions' => ['accounts manage', 'sales & business']],
        'IncentiveController@saveSettings'            => ['roles' => array_merge($MGMT_ROLES, [6, 9, 20, 30, 32, 36]), 'permissions' => ['accounts manage', 'sales & business']],
        'IncentiveController@saveSlab'                => ['roles' => array_merge($MGMT_ROLES, [6, 9, 20, 30, 32, 36]), 'permissions' => ['accounts manage', 'sales & business']],
        'IncentiveController@saveHierarchy'           => ['roles' => array_merge($MGMT_ROLES, [6, 9, 20, 30, 32, 36]), 'permissions' => ['accounts manage', 'sales & business']],

        // CashoutRequestController: requester self-service actions (controller enforces own-request scope for non-admins)
        'CashoutRequestController@index' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $QC_ROLES, $HRM_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Construction Management', 'Operation manage', 'Hr Manage', 'CED Manage'],
            'helpers'     => ['isCedUser', 'isAccountsExecutive', 'isOperationRole'],
        ],
        'CashoutRequestController@create' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $QC_ROLES, $HRM_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Construction Management', 'Operation manage', 'Hr Manage', 'CED Manage'],
            'helpers'     => ['isCedUser', 'isAccountsExecutive', 'isOperationRole'],
        ],
        'CashoutRequestController@store' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $QC_ROLES, $HRM_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Construction Management', 'Operation manage', 'Hr Manage', 'CED Manage'],
            'helpers'     => ['isCedUser', 'isAccountsExecutive', 'isOperationRole'],
        ],
        'CashoutRequestController@show' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $QC_ROLES, $HRM_ROLES, $CED_ROLES, $SALES_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Construction Management', 'Operation manage', 'Hr Manage', 'CED Manage', 'sales & business'],
            'helpers'     => ['isCedUser', 'isAccountsExecutive', 'isOperationRole', 'isSalesManager'],
        ],
        'CashoutRequestController@update' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $QC_ROLES, $HRM_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Construction Management', 'Operation manage', 'Hr Manage', 'CED Manage'],
            'helpers'     => ['isCedUser', 'isAccountsExecutive', 'isOperationRole'],
        ],
        'CashoutRequestController@delete' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $QC_ROLES, $HRM_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Construction Management', 'Operation manage', 'Hr Manage', 'CED Manage'],
            'helpers'     => ['isCedUser', 'isAccountsExecutive', 'isOperationRole'],
        ],
        'CashoutRequestController@downloadAttachment' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $QC_ROLES, $HRM_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Construction Management', 'Operation manage', 'Hr Manage', 'CED Manage'],
            'helpers'     => ['isCedUser', 'isAccountsExecutive', 'isOperationRole'],
        ],

        // Read-only company banks dropdown AJAX (used across Sales, Ops, Con, Purchase, QC, Accounts & CED payment modals)
        'SiteManage\\BankAccountController@getCompanyBanksAjax' => ['authenticated' => true],

        // Print Debit Voucher (read-only print view linked from paid cashout, extra-purchases, project-other-costs, etc.)
        'VoucherController@printDebitVoucher' => ['authenticated' => true],

        // ExpenseAdjustmentController: requester settlement/view actions (controller enforces own-record scope for non-approvers;
        // qcApprove/approve/reject/addPayment remain restricted under controller_rules)
        'ExpenseAdjustmentController@index'  => ['authenticated' => true],
        'ExpenseAdjustmentController@create' => ['authenticated' => true],
        'ExpenseAdjustmentController@store'  => ['authenticated' => true],
        'ExpenseAdjustmentController@show'   => ['authenticated' => true],

        // Phase2\AssetManagementController: Office Procurement Requests (asset-extra-purchases) are global for all departments!
        'Phase2\\AssetManagementController@extraPurchases'       => ['authenticated' => true],
        'Phase2\\AssetManagementController@storeExtraPurchase'   => ['authenticated' => true],
        'Phase2\\AssetManagementController@viewExtraPurchase'    => ['authenticated' => true],
        'Phase2\\AssetManagementController@updateExtraPurchase'  => ['authenticated' => true],
        'Phase2\\AssetManagementController@approveExtraPurchase' => ['authenticated' => true],
        'Phase2\\AssetManagementController@confirmPurchased'     => ['authenticated' => true],
        'Phase2\\AssetManagementController@deleteExtraPurchase'  => ['authenticated' => true],

        // CedPollController: public project/vote already in public_routes; admin CRUD is CED + Mgmt
        'CedPollController@getByProject' => ['public' => true],
        'CedPollController@vote'         => ['public' => true],

        // ApiController: internal analytics endpoints MUST require Management/Admin/Dept auth (no longer public!)
        'ApiController@verifyReceipt'      => ['public' => true],
        'ApiController@clientPaymentInfo'  => ['public' => true],
        'ApiController@projectExpenses'    => ['public' => true],
        'ApiController@clientAuthenticate' => ['public' => true],
        'ApiController@clientDetails'      => ['public' => true],
        'ApiController@pendingApprovals'   => ['roles' => array_merge($MGMT_ROLES, [4, 6, 9, 15, 17, 20, 22, 24, 30, 32, 39])],
        'ApiController@financialSummary'   => ['roles' => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES), 'permissions' => ['accounts manage']],
        'ApiController@flatInventorySummary'      => ['roles' => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES), 'permissions' => ['sales & business', 'CED Manage', 'accounts manage']],
        'ApiController@salesExecutivePerformance' => ['roles' => array_merge($MGMT_ROLES, $SALES_ROLES), 'permissions' => ['sales & business', 'Sales Intelligence'], 'helpers' => ['isSalesManager']],
        'ApiController@projectTimelineProgress'   => ['roles' => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES), 'permissions' => ['Construction Management']],
        'ApiController@siteEngineerPerformance'   => ['roles' => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES), 'permissions' => ['Construction Management', 'site engineer dashboard']],
        'ApiController@projectStockLevels'        => ['roles' => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES), 'permissions' => ['Construction Management', 'Material Manage', 'Project Material Report']],

        // AccountClientController: public receipt & verification endpoints + strict CED dashboard
        'AccountClientController@verifyPublicReceipt'      => ['public' => true],
        'AccountClientController@downloadPublicReceiptPdf' => ['public' => true],
        'AccountClientController@CedView'                  => [
            'roles'         => array_merge($MGMT_ROLES, $CED_ROLES),
            'permissions'   => ['CED Manage'],
            'helpers'       => ['isCedUser', 'isCreditRecovery', 'isClientExperience'],
            'exclude_roles' => [9],
        ],

        // Live Migration & Restore Controllers: STRICTLY Super Admin (1, 3) ONLY
        'LiveCoaMigrationController@run'               => ['super_admin_only' => true],
        'LiveCoaMigrationController@updateFrJournals'  => ['super_admin_only' => true],
        'LiveRestoreBookingsController@run'            => ['super_admin_only' => true],

        // Dangerous admin-only import route
        'Phase2\\Con_MaterialReceivingImportController@index'  => ['roles' => [1, 3, 38, 42], 'allow_management' => false],
        'Phase2\\Con_MaterialReceivingImportController@import' => ['roles' => [1, 3, 38, 42], 'allow_management' => false],
    ],

    // =========================================================================
    // 4. CONTROLLER-LEVEL RBAC POLICIES (100% of remaining ERP controllers)
    // =========================================================================
    'controller_rules' => [

        // ---------------------------------------------------------------------
        // A. SYSTEM ADMIN, ROLES, USERS, SETTINGS & TRACKER
        // ---------------------------------------------------------------------
        'RoleController' => [
            'roles'            => array_merge($SUPER_ADMIN_ROLES, [42]),
            'permissions'      => ['role & permission'],
            'exclude_roles'    => [9],
            'allow_management' => false,
        ],
        'RolePermissionController' => [
            'roles'            => array_merge($SUPER_ADMIN_ROLES, [42]),
            'permissions'      => ['role & permission'],
            'exclude_roles'    => [9],
            'allow_management' => false,
        ],
        'UserController' => [
            'roles'         => array_merge($SUPER_ADMIN_ROLES, $HRM_ROLES),
            'permissions'   => ['role & permission', 'User Manage'],
            'exclude_roles' => [9],
        ],
        'UserActivityLogController' => [
            'roles' => $MGMT_ROLES,
        ],
        'SiteManage\\SiteSettingController' => [
            'roles'         => array_merge($SUPER_ADMIN_ROLES, $HRM_ROLES),
            'permissions'   => ['others', 'Hr Manage', 'role & permission'],
            'exclude_roles' => [9],
        ],
        'SiteManage\\FlatPurchaseRuleController' => [
            'roles'         => array_merge($SUPER_ADMIN_ROLES, $HRM_ROLES, $CED_ROLES),
            'permissions'   => ['others', 'Hr Manage', 'CED Manage'],
            'exclude_roles' => [9],
        ],
        'SiteManage\\BankAccountController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $CED_ROLES),
            'permissions' => ['others', 'accounts manage', 'CED Manage'],
            'helpers'     => ['isCedUser', 'isAccountsExecutive'],
        ],
        'ApprovalRequestController' => [
            'roles'       => array_merge($MGMT_ROLES, $QC_ROLES, $HRM_ROLES, [6, 9, 15, 17, 20, 22, 30, 31, 32, 36, 39, 42]),
            'permissions' => ['accounts manage', 'Operation manage', 'role & permission', 'QC & Internal Audit', 'QC Dashboard', 'Hr Manage', 'HRM Management', 'Construction Management', 'CED Manage'],
            'helpers'     => ['isOperationRole', 'isAccountsHead', 'isAccountsExecutive', 'isSalesManager', 'isDirectorAdmin', 'isCedUser'],
        ],
        'EnrollmentApprovalController' => [
            'roles'       => array_merge($MGMT_ROLES, $QC_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES),
            'permissions' => ['Operation manage', 'Vendor Manage', 'Purchase order', 'QC & Internal Audit', 'QC Dashboard', 'Construction Management'],
            'helpers'     => ['isOperationRole'],
        ],
        'ErpTrackerController' => [
            'roles' => $MGMT_ROLES,
        ],
        'LiveCoaMigrationController'    => ['super_admin_only' => true],
        'LiveRestoreBookingsController' => ['super_admin_only' => true],
        'ApiController'                 => ['roles' => $MGMT_ROLES],
        'HomeController'                => ['roles' => $MGMT_ROLES, 'permissions' => ['role & permission'], 'exclude_roles' => [7, 9]],

        // ---------------------------------------------------------------------
        // B. HRM, ATTENDANCE, LEAVE, PAYROLL, MEAL & ATS
        // ---------------------------------------------------------------------
        'HrmDashboardController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'EmployeeController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management', 'Payroll Manage'],
            'exclude_roles' => [9],
        ],
        'DepartmentController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management', 'role & permission'],
            'exclude_roles' => [9],
        ],
        'DesignationController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management', 'role & permission'],
            'exclude_roles' => [9],
        ],
        'ShiftController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'HolidayController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'DayOffController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'Leaves\\LeaveTypeController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'LeaveController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'LeaveTestController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'EmpAttendanceController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'AttendanceTestController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'AttendanceReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'LateReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'LeaveReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'AbsentReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'JobCardReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'MobilePunchReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'HrmDailyReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'HrmMonthlyReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'HrmDepartmentReportController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'LetterTemplateController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'HrmApiController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'AtsController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'AtsJobController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES),
            'permissions'   => ['Hr Manage', 'HRM Management'],
            'exclude_roles' => [9],
        ],
        'ManpowerRequisitionController' => [
            // Sidebar line 4486: Manpower Requisition, Architect Design (18), HRM, Management, Dept Heads
            'roles'       => array_merge($MGMT_ROLES, $HRM_ROLES, [9, 10, 15, 17, 18, 20, 22, 24, 30, 32, 39]),
            'permissions' => ['Manpower Requisition', 'Hr Manage', 'HRM Management', 'Architect Design'],
            'helpers'     => ['isSalesManager', 'isOperationRole'],
        ],
        'PayrollController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES, [6, 30]),
            'permissions'   => ['Payroll Manage', 'accounts manage'],
            'exclude_roles' => [9],
        ],
        'PayslipItemController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES, [6, 30]),
            'permissions'   => ['Payroll Manage'],
            'exclude_roles' => [9, 33],
        ],
        'AdvanceSalaryController' => [
            'roles'         => array_merge($MGMT_ROLES, $HRM_ROLES, $OPS_ROLES, [6, 30]),
            'permissions'   => ['Payroll Manage', 'accounts manage', 'Operation manage'],
            'helpers'       => ['isOperationRole'],
            'exclude_roles' => [9, 33],
        ],
        'MealTrackerController' => [
            'roles'       => array_merge($MGMT_ROLES, $HRM_ROLES, $OPS_ROLES),
            'permissions' => ['Hr Manage', 'HRM Management', 'Operation manage', 'Meal Management'],
            'helpers'     => ['isOperationRole'],
        ],
        'EmployeeDashboardController' => [
            'authenticated' => true,
            'permissions'   => ['Employee Dashboard'],
        ],
        'TaskController' => [
            'authenticated' => true,
            'permissions'   => ['Task Manage', 'Management Task Overview'],
        ],
        'TaskV2Controller' => [
            'authenticated' => true,
            'permissions'   => ['Task Manage', 'Management Task Overview'],
        ],
        'EmployeeTaskController' => [
            'authenticated' => true,
            'permissions'   => ['Task Manage', 'Management Task Overview'],
        ],

        // ---------------------------------------------------------------------
        // C. CRM, SALES, INVENTORY, MARKETING & WHATSAPP
        // ---------------------------------------------------------------------
        'SalesDashboardController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business'],
            'helpers'     => ['isSalesManager', 'isOperationRole'],
        ],
        'SalesHeadDashboardController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'view lead'],
            'helpers'     => ['isSalesManager', 'isOperationRole'],
        ],
        'TeamDashboardController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'add Lead', 'Sales Team', 'Sales team Performance', 'Team Performance', 'view lead'],
            'helpers'     => ['isSalesManager', 'isTeamLeader', 'isSalesCoLeader', 'isOperationRole'],
        ],
        'UserDashboardController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'add Lead', 'view lead'],
            'helpers'     => ['isSalesManager', 'isTeamLeader', 'isSalesCoLeader', 'isOperationRole'],
        ],
        'SalesActivityReportController' => [
            'roles'       => array_merge($MGMT_ROLES, [2, 5, 8, 9, 15, 32]),
            'permissions' => ['sales & business', 'Sales team Performance', 'Team Performance'],
            'helpers'     => ['isSalesManager', 'isTeamLeader', 'isSalesCoLeader'],
        ],
        'SalesPerformanceController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $OPS_ROLES),
            'permissions' => ['Sales Intelligence', 'sales & business', 'Sales team Performance', 'Team Performance'],
            'helpers'     => ['isSalesManager', 'isTeamLeader', 'isSalesCoLeader', 'isOperationRole'],
        ],
        'SalesTeamKpiController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'Sales team Performance', 'Team Performance', 'Sales Intelligence'],
            'helpers'     => ['isSalesManager', 'isTeamLeader', 'isOperationRole'],
        ],
        'TeamFollowUpComparisonController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, [32]),
            'permissions' => ['sales & business', 'Sales Intelligence', 'Sales team Performance'],
            'helpers'     => ['isSalesManager', 'isTeamLeader'],
        ],
        'LeadController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $DM_ROLES, $OPS_ROLES, $CED_ROLES),
            'permissions' => ['sales & business', 'add Lead', 'view lead', 'Digital Marketing Panel', 'Upload CSV', 'CED Manage'],
            'helpers'     => ['isSalesManager', 'isTeamLeader', 'isSalesCoLeader', 'isOperationRole', 'isCedUser', 'isCreditRecovery', 'isClientExperience'],
        ],
        'FollowUpController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES),
            'permissions' => ['sales & business', 'add Lead', 'view lead', 'CED Manage'],
            'helpers'     => ['isSalesManager', 'isCedUser', 'isTeamLeader', 'isSalesCoLeader'],
        ],
        'TeamController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $HRM_ROLES, [20, 32]),
            'permissions' => ['Sales Team', 'sales & business', 'Hr Manage'],
            'helpers'     => ['isSalesManager', 'isTeamLeader'],
        ],
        'IncentiveController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, [15]),
            'permissions' => ['sales & business', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isTeamLeader', 'isSalesCoLeader', 'isAccountsExecutive'],
        ],
        'ProjectController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $DM_ROLES, $QC_ROLES, $DESIGN_ROLES, $LAND_ROLES),
            'permissions' => ['Project Manage', 'sales & business', 'view lead', 'Construction Management', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'ProjectCategoryController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['Project Manage', 'sales & business', 'Construction Management', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'ProjectInventoryController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'view lead', 'Project Manage', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'ProjectProgressController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['Project Manage', 'sales & business', 'Construction Management', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'CameraController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['Project Manage', 'sales & business', 'Construction Management', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'LocationController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'Project Manage', 'CED Manage', 'Construction Management', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'AmenityController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'Project Manage', 'CED Manage', 'Construction Management', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'CommunityController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $DM_ROLES),
            'permissions' => ['sales & business', 'whatsapp panel', 'CED Manage', 'Construction Management', 'accounts manage', 'Digital Marketing Panel'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'ContactController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $DM_ROLES),
            'permissions' => ['sales & business', 'whatsapp panel', 'Digital Marketing Panel'],
        ],
        'UnitController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'Project Manage', 'CED Manage', 'accounts manage'],
        ],
        'FlatController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'view lead', 'Project Manage', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser', 'isAccountsExecutive'],
        ],
        'BookingController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'add Lead', 'view lead', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser', 'isAccountsExecutive'],
        ],
        'PaymentBookingController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES),
            'permissions' => ['sales & business', 'add Lead', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isSalesManager', 'isCedUser', 'isAccountsExecutive'],
        ],
        'OnboardClientController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $DM_ROLES),
            'permissions' => ['sales & business', 'add Lead', 'view lead', 'CED Manage', 'accounts manage', 'Upload CSV'],
            'helpers'     => ['isSalesManager', 'isCedUser'],
        ],
        'CustomerController' => [
            'roles'       => array_merge($MGMT_ROLES, $SALES_ROLES, $CED_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['sales & business', 'CED Manage', 'accounts manage'],
            'helpers'     => ['isCedUser'],
        ],
        'DigitalMarketingController' => [
            'roles'       => array_merge($MGMT_ROLES, $DM_ROLES),
            'permissions' => ['Digital Marketing Panel', 'Upload CSV'],
        ],
        'LeadAutomationController' => [
            'roles'       => array_merge($MGMT_ROLES, $DM_ROLES),
            'permissions' => ['Digital Marketing Panel', 'Upload CSV'],
        ],
        'LeadSourceController' => [
            'roles'       => array_merge($MGMT_ROLES, $DM_ROLES, [9]),
            'permissions' => ['Digital Marketing Panel', 'Upload CSV', 'sales & business'],
        ],
        'LeadInvestmentReportController' => [
            'roles'       => array_merge($MGMT_ROLES, $DM_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['Digital Marketing Panel', 'accounts manage'],
        ],
        'PlatformBudgetController' => [
            'roles'       => array_merge($MGMT_ROLES, $DM_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['Digital Marketing Panel', 'accounts manage'],
        ],
        'WhatsappMarketing\\WhatsappDashboardController' => [
            'roles'       => [1, 3, 38],
            'permissions' => ['whatsapp panel'],
        ],
        'WhatsappMarketing\\WhatsappCampaignController' => [
            'roles'       => [1, 3, 38],
            'permissions' => ['whatsapp panel'],
        ],
        'EmailStationController' => [
            'roles'       => array_merge($MGMT_ROLES, $DM_ROLES, $CED_ROLES, $HRM_ROLES),
            'permissions' => ['Digital Marketing Panel', 'CED Manage', 'Hr Manage', 'whatsapp panel'],
            'helpers'     => ['isCedUser'],
        ],

        // ---------------------------------------------------------------------
        // D. CLIENT EXPERIENCE DEPARTMENT (CED) & CREDIT RECOVERY
        // ---------------------------------------------------------------------
        'CedProjectDashboardController' => [
            'roles'         => array_merge($MGMT_ROLES, $CED_ROLES),
            'permissions'   => ['CED Manage'],
            'helpers'       => ['isCedUser', 'isCreditRecovery', 'isClientExperience'],
            'exclude_roles' => [9],
        ],
        'CedProjectManageController' => [
            'roles'       => array_merge($MGMT_ROLES, $CED_ROLES),
            'permissions' => ['CED Manage'],
            'helpers'     => ['isCedUser', 'isCreditRecovery', 'isClientExperience'],
        ],
        'CedCollectionStatementController' => [
            'roles'       => array_merge($MGMT_ROLES, $CED_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['CED Manage', 'accounts manage'],
            'helpers'     => ['isCedUser', 'isCreditRecovery', 'isClientExperience', 'isAccountsExecutive'],
        ],
        'CedReportController' => [
            'roles'       => array_merge($MGMT_ROLES, $CED_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['CED Manage', 'accounts manage'],
            'helpers'     => ['isCedUser', 'isCreditRecovery', 'isClientExperience'],
        ],
        'CedClientBroadcastController' => [
            'roles'       => array_merge($MGMT_ROLES, $CED_ROLES),
            'permissions' => ['CED Manage'],
            'helpers'     => ['isCedUser', 'isClientExperience'],
        ],
        'CedPollController' => [
            'roles'       => array_merge($MGMT_ROLES, $CED_ROLES),
            'permissions' => ['CED Manage'],
            'helpers'     => ['isCedUser', 'isClientExperience'],
        ],
        'ClientFeedbackController' => [
            'roles'       => array_merge($MGMT_ROLES, $CED_ROLES),
            'permissions' => ['CED Manage'],
            'helpers'     => ['isCedUser'],
        ],
        'ClientRefundController' => [
            // Sidebar lines 1067-1074, 1714, 2576, 3109: Sales, CED, Accounts, Ops, Mgmt, Audit Read-Only
            'roles'       => array_merge($MGMT_ROLES, $CED_ROLES, $ACCOUNTS_ROLES, $SALES_ROLES, $OPS_ROLES),
            'permissions' => ['CED Manage', 'accounts manage', 'sales & business', 'view lead', 'Audit Read-Only Financials'],
            'helpers'     => ['isCedUser', 'isSalesManager', 'isAccountsExecutive', 'isOperationRole'],
        ],

        // ---------------------------------------------------------------------
        // E. ACCOUNTS & FINANCE
        // ---------------------------------------------------------------------
        'DashboardController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'AccountFinancialController' => [
            'roles'       => array_merge($MGMT_ROLES, [6, 30]),
            'permissions' => ['accounts manage'],
        ],
        'ChartOfAccountsController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'VoucherController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'GeneralJournalController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'CentralStatementController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'CentralStatementV2Controller' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage', 'Audit Read-Only Financials'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'CollectionStatementController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'CED Manage'],
            'helpers'     => ['isAccountsExecutive', 'isCedUser'],
        ],
        'CentralPaymentReportController' => [
            // Sidebar line 655: Central Payment Report, Mgmt, Accounts, Ops, QC, Purchase, Head of Sales
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $QC_ROLES, [9, 17]),
            'permissions' => ['Central Payment Report', 'accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'AccountClientController' => [
            // Cash-in, client payment history, due tracking, payment-invoice (shared with CED, Sales, Ops & QC approval views)
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $CED_ROLES, $SALES_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['accounts manage', 'CED Manage', 'Cash In Verify', 'sales & business', 'Operation manage', 'QC & Internal Audit'],
            'helpers'     => ['isAccountsExecutive', 'isCedUser', 'isCreditRecovery', 'isSalesManager', 'isOperationRole'],
        ],
        'AccountShopClientController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $CED_ROLES, $SALES_ROLES, $OPS_ROLES),
            'permissions' => ['accounts manage', 'CED Manage', 'Cash In Verify', 'sales & business', 'Operation manage'],
            'helpers'     => ['isAccountsExecutive', 'isCedUser', 'isSalesManager', 'isOperationRole'],
        ],
        'AccountManagementController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'AccountManagementCashoutController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'AccountManagementCategoryController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['accounts manage'],
            'helpers'     => ['isAccountsExecutive'],
        ],
        'BankRegistryController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'CED Manage'],
            'helpers'     => ['isAccountsExecutive', 'isCedUser'],
        ],
        'CashoutRequestController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $QC_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Operation manage', 'Construction Management'],
        ],
        'ProjectCashoutController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES),
            'permissions' => ['accounts manage', 'Bill & Payments', 'Construction Management'],
        ],
        'ExpenseAdjustmentController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $QC_ROLES, $PURCHASE_ROLES),
            'permissions' => ['accounts manage', 'QC & Internal Audit', 'Operation manage', 'Construction Management'],
        ],
        'ExpenseAnalyticsController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $QC_ROLES, [17]),
            'permissions' => ['accounts manage', 'Central Payment Report'],
        ],
        'ReportsController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $SALES_ROLES, $CED_ROLES),
            'permissions' => ['accounts manage', 'sales & business', 'view lead', 'CED Manage'],
            'helpers'     => ['isAccountsExecutive', 'isCedUser', 'isSalesManager'],
        ],

        // ---------------------------------------------------------------------
        // F. CONSTRUCTION, SITE ENGINEERING, PROCUREMENT, LAND, DESIGN & QC
        // ---------------------------------------------------------------------
        'Phase2\\Con_DashboardController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $PURCHASE_ROLES, $QC_ROLES, $DESIGN_ROLES, $LAND_ROLES),
            'permissions' => ['Construction Management', 'site engineer dashboard', 'QC Dashboard', 'QC & Internal Audit', 'Estimator dashboard', 'Architect Design', 'Project Draft Design', 'Project structure design', 'Land Study', 'Purchase order', 'Vendor Manage', 'Material Manage', 'Material Issue', 'Soil tests', 'Operators & Bills'],
            'helpers'     => ['isOperationRole'],
        ],
        'Phase2\\Con_ProjectOverviewDashboardController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES, $PURCHASE_ROLES),
            'permissions' => ['Construction Management', 'site engineer dashboard', 'Operation manage'],
            'helpers'     => ['isOperationRole'],
        ],
        'Phase2\\Con_CentralOversightController' => [
            'roles'       => array_merge($MGMT_ROLES, [15, 20, 22, 32, 24, 25]),
            'permissions' => ['Construction Management', 'Operation manage', 'QC & Internal Audit'],
            'helpers'     => ['isOperationRole'],
        ],
        'Phase2\\Con_RiskDashboardController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'Operation manage', 'QC & Internal Audit'],
        ],
        'Phase2\\Con_ProjectTimelineController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES, $DESIGN_ROLES),
            'permissions' => ['Construction Management', 'Working Plan', 'site engineer dashboard'],
        ],
        'Phase2\\Con_PhasePlanController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES, $DESIGN_ROLES),
            'permissions' => ['Construction Management', 'Working Plan', 'site engineer dashboard'],
        ],
        'Phase2\\Con_PhaseItemController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES, $DESIGN_ROLES),
            'permissions' => ['Construction Management', 'Working Plan', 'site engineer dashboard'],
        ],
        'Phase2\\Con_PhaseWeeklyProgressController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'site engineer dashboard', 'Working Plan'],
        ],
        'Phase2\\Con_MonthlyTargetController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'Project Target Set', 'site engineer dashboard'],
        ],
        'Phase2\\Con_MonthlyReviewController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'Project Report', 'site engineer dashboard'],
        ],
        'Phase2\\Con_MonthlyWorkReportController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $DESIGN_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'Architect Design', 'Project Draft Design', 'Project structure design'],
        ],
        'Phase2\\Con_ProgressReportController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'Project Report', 'site engineer dashboard'],
        ],
        'Phase2\\Con_WeeklyReportController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'site engineer dashboard', 'QC Dashboard', 'Project Report'],
        ],
        'Phase2\\Con_DPRController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'site engineer dashboard', 'QC Dashboard'],
        ],
        'Phase2\\Con_RecoveryPlanController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'Operation manage'],
        ],
        'Phase2\\Con_BOQController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $PURCHASE_ROLES, $QC_ROLES, [19]),
            'permissions' => ['Construction Management', 'Estimate Budget', 'Estimator dashboard'],
        ],
        'Phase2\\Con_InitialEstimateController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $PURCHASE_ROLES, $QC_ROLES, [19]),
            'permissions' => ['Estimate Budget', 'Estimator dashboard', 'Construction Management'],
        ],
        'Phase2\\Con_BudgetExtendController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES, $QC_ROLES, [19]),
            'permissions' => ['Budget Extend', 'Estimate Budget', 'Construction Management'],
        ],
        'Phase2\\Con_WorkOrderController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES, $QC_ROLES, [19]),
            'permissions' => ['Work Order', 'Construction Management', 'Operation manage'],
        ],
        'Phase2\\Con_WorkTypeController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, [19]),
            'permissions' => ['Construction Management', 'Estimate Budget'],
        ],
        'Phase2\\Con_MaterialController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES, $ACCOUNTS_ROLES, [19]),
            'permissions' => ['Material Manage', 'Project Material Report', 'Estimator dashboard', 'Construction Management', 'Purchase order', 'accounts manage'],
        ],
        'Phase2\\WarehouseController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES, [19]),
            'permissions' => ['Material Manage', 'Material Issue', 'Project Material Report', 'Construction Management'],
        ],
        'Phase2\\Con_MaterialIssueController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Material Issue', 'Material Manage', 'Construction Management', 'site engineer dashboard', 'QC & Internal Audit'],
        ],
        'Phase2\\Con_MaterialReceivingController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Material Issue', 'Material Manage', 'Purchase order', 'QC Dashboard', 'QC & Internal Audit', 'Construction Management'],
        ],
        'Phase2\\Con_MaterialReceivingImportController' => [
            'roles'            => [1, 3, 38, 42],
            'allow_management' => false,
        ],
        'Phase2\\Con_MaterialReturnController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Material Issue', 'Material Manage', 'Construction Management', 'QC & Internal Audit'],
        ],
        'Phase2\\Con_MaterialUsageController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Material Issue', 'Material Manage', 'Construction Management', 'site engineer dashboard'],
        ],
        'Phase2\\Con_WastageController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['Material Issue', 'Material Manage', 'QC Dashboard', 'QC & Internal Audit', 'Bill & Payments', 'Construction Management', 'accounts manage'],
        ],
        'Phase2\\Con_PurchaseRequestController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['Purchase order', 'Material Manage', 'Construction Management', 'site engineer dashboard', 'Operation manage'],
        ],
        'Phase2\\Con_QuotationController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['Purchase order', 'Vendor Manage', 'Operation manage'],
        ],
        'Phase2\\Con_PurchaseOrderController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $QC_ROLES, $ACCOUNTS_ROLES),
            'permissions' => ['Purchase order', 'QC & Internal Audit', 'Operation manage', 'accounts manage'],
        ],
        'Phase2\\Con_PurchaseToPaymentReportController' => [
            'roles'       => array_merge($MGMT_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES, $QC_ROLES),
            'permissions' => ['Purchase to Payment Report', 'Purchase order', 'accounts manage'],
        ],
        'Phase2\\Con_VendorController' => [
            'roles'       => array_merge($MGMT_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES, $QC_ROLES, [15, 22]),
            'permissions' => ['Vendor Manage', 'Purchase order', 'accounts manage', 'Operation manage'],
        ],
        'Phase2\\Con_VendorPaymentRequestController' => [
            'roles'       => array_merge($MGMT_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES, $QC_ROLES, $CON_CORE_ROLES),
            'permissions' => ['Vendor Manage', 'Purchase order', 'accounts manage', 'Bill & Payments', 'QC & Internal Audit', 'Operation manage', 'Construction Management'],
        ],
        'Phase2\\Con_VendorPenaltyController' => [
            'roles'       => array_merge($MGMT_ROLES, $PURCHASE_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES, $QC_ROLES, [15, 22]),
            'permissions' => ['Vendor Manage', 'Purchase order', 'QC & Internal Audit', 'Operation manage'],
        ],
        'Phase2\\Con_ContractorController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $PURCHASE_ROLES, $ACCOUNTS_ROLES, $QC_ROLES),
            'permissions' => ['Operation manage', 'Contractor Bill', 'Operators & Bills', 'Construction Management', 'Work Order', 'Purchase order'],
            'helpers'     => ['isOperationRole'],
        ],
        'Phase2\\Con_ContractorBillController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $PURCHASE_ROLES, $ACCOUNTS_ROLES, $QC_ROLES),
            'permissions' => ['Contractor Bill', 'Operators & Bills', 'QC & Internal Audit', 'Operation manage', 'Construction Management', 'site engineer dashboard', 'accounts manage', 'Purchase order'],
            'helpers'     => ['isOperationRole'],
        ],
        'Phase2\\Con_LaborRequisitionController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES, $QC_ROLES, [17]),
            'permissions' => ['Construction Management', 'site engineer dashboard', 'Operation manage', 'accounts manage', 'QC & Internal Audit'],
        ],
        'Phase2\\Con_FundRequestController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $ACCOUNTS_ROLES, $QC_ROLES),
            'permissions' => ['Construction Management', 'Bill & Payments', 'Operation manage', 'accounts manage', 'site engineer dashboard'],
        ],
        'Phase2\\Con_FinancialTransactionController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $QC_ROLES),
            'permissions' => ['Bill & Payments', 'accounts manage', 'Construction Management'],
        ],
        'Phase2\\Con_FinancialLedgerController' => [
            'roles'       => array_merge($MGMT_ROLES, $ACCOUNTS_ROLES, $OPS_ROLES, $CON_CORE_ROLES, $QC_ROLES),
            'permissions' => ['Bill & Payments', 'accounts manage', 'Construction Management'],
        ],
        'Phase2\\Con_PreConstructionController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $LAND_ROLES, $DESIGN_ROLES, $QC_ROLES),
            'permissions' => ['Land Study', 'Architect Design', 'Project Draft Design', 'Project Drawing', 'Project structure design', 'Soil tests', 'Construction Management'],
        ],
        'Phase2\\LandVisibilityStudyController' => [
            'roles'       => array_merge($MGMT_ROLES, $LAND_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['Land Study', 'Construction Management'],
        ],
        'Phase2\\LandAcquisitionController' => [
            'roles'       => array_merge($MGMT_ROLES, $LAND_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['Land Study', 'Construction Management', 'accounts manage'],
        ],
        'Phase2\\LandRequisitionController' => [
            'roles'       => array_merge($MGMT_ROLES, $LAND_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Land Study', 'Construction Management', 'accounts manage', 'QC & Internal Audit'],
        ],
        'Phase2\\LandReportController' => [
            'roles'       => array_merge($MGMT_ROLES, $LAND_ROLES, $ACCOUNTS_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['Land Study', 'Construction Management', 'accounts manage'],
        ],
        'Phase2\\LandPurchaseReportController' => [
            // Strictly permission-driven (Legacy + Strict RBAC):
            // ONLY roles explicitly granted 'Land Central Report' (plus Role 1 root admin) can access.
            'allow_management' => false,
            'roles'            => [1],
            'permissions'      => ['Land Central Report'],
        ],
        'Phase2\\ArchitectEngineeringController' => [
            'roles'       => array_merge($MGMT_ROLES, [15, 16, 18, 21, 22], $OPS_ROLES),
            'permissions' => ['Architect Design', 'Construction Management'],
        ],
        'Phase2\\DesignTypeController' => [
            'roles'       => array_merge($MGMT_ROLES, $DESIGN_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['Architect Design', 'Project Draft Design', 'Project Drawing', 'Construction Management'],
        ],
        'Phase2\\ProjectDrawingController' => [
            'roles'       => array_merge($MGMT_ROLES, $DESIGN_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Project Draft Design', 'Project Drawing', 'Architect Design', 'Construction Management'],
        ],
        'Phase2\\Con_ProjectLegalSheetController' => [
            'roles'       => array_merge($MGMT_ROLES, $DESIGN_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $LAND_ROLES),
            'permissions' => ['Project Draft Design', 'Project Drawing', 'Construction Management', 'Land Study'],
        ],
        'Phase2\\ProjectStructuralDesignController' => [
            'roles'       => array_merge($MGMT_ROLES, [12, 15, 18, 21, 22], $OPS_ROLES, $QC_ROLES),
            'permissions' => ['Project structure design', 'Construction Management'],
        ],
        'Phase2\\SoilTestController' => [
            'roles'       => array_merge($MGMT_ROLES, $CON_CORE_ROLES, $OPS_ROLES, $QC_ROLES, $DESIGN_ROLES, $LAND_ROLES),
            'permissions' => ['Soil tests', 'Construction Management'],
        ],
        'Phase2\\QCController' => [
            'roles'       => array_merge($MGMT_ROLES, $QC_ROLES, $CON_CORE_ROLES, $OPS_ROLES),
            'permissions' => ['QC Dashboard', 'QC & Internal Audit', 'Construction Management'],
        ],
        'QcAuditController' => [
            'roles'       => array_merge($MGMT_ROLES, $QC_ROLES, $OPS_ROLES),
            'permissions' => ['QC & Internal Audit', 'QC Dashboard'],
        ],
        'AuditReportController' => [
            // Pure permission-driven (Legacy + Strict RBAC compatible):
            // Any role granted one of these permissions gets immediate access;
            // AuditReportController::requirePermission() enforces exact per-report permission.
            'roles'       => [1],
            'permissions' => [
                'Audit Collection Report',
                'Audit Dept Cashout Report',
                'Audit Red-Flag Monitor',
                'Audit Executive Pack Export',
                'Audit Read-Only Financials',
            ],
        ],
        'Phase2\\Con_SecurityOperationsController' => [
            'roles'       => array_merge($MGMT_ROLES, $OPS_ROLES, $CON_CORE_ROLES),
            'permissions' => ['Security Operations', 'Operation manage'],
        ],
        'Phase2\\AssetManagementController' => [
            'roles'       => array_merge($MGMT_ROLES, $OPS_ROLES, $PURCHASE_ROLES, $QC_ROLES, $ACCOUNTS_ROLES, $HRM_ROLES),
            'permissions' => ['Asset Management', 'QC & Internal Audit', 'Operation manage'],
        ],
        'Phase2\\OfficeProcurementOrderController' => [
            'roles'       => array_merge($MGMT_ROLES, $OPS_ROLES, $PURCHASE_ROLES, $ACCOUNTS_ROLES, $QC_ROLES),
            'permissions' => ['Asset Management', 'Purchase order', 'Operation manage', 'accounts manage'],
        ],
        'Phase2\\OfficeProcurementVendorController' => [
            'roles'       => array_merge($MGMT_ROLES, $OPS_ROLES, $PURCHASE_ROLES, $ACCOUNTS_ROLES, $QC_ROLES),
            'permissions' => ['Asset Management', 'Vendor Manage', 'Purchase order', 'Operation manage'],
        ],
    ],
];
