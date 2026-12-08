<?php
/**
 * TPHL-ERP — Modular In-Page Hub Tab Bar Registry (Zero Logic Change)
 *
 * Groups related sub-pages under a single clean Sidebar Hub so users see a compact
 * sidebar (7–8 main hubs) and switch between related pages via a 1-click Frosted
 * Crystal Glass Tab Bar at the top of the page.
 *
 * All existing routes, controllers, queries, bookmarks, and permissions remain 100% intact.
 */
return [
    // =========================================================================
    // HRM HUB 1: Employees & HR Setup
    // =========================================================================
    'hrm_employees' => [
        'label' => 'Employees & Setup',
        'icon'  => 'fa-solid fa-users',
        'guard' => 'hr_manage',
        'tabs'  => [
            [
                'label'    => 'Employees',
                'route'    => 'employee-lists',
                'icon'     => 'fa-solid fa-users',
                'matches'  => ['employee-lists'],
                'prefixes' => ['edit-employee/', 'employee-profile/'],
            ],
            [
                'label'   => 'Add Employee',
                'route'   => 'create-employee',
                'icon'    => 'fa-solid fa-user-plus',
                'matches' => ['create-employee'],
            ],
            [
                'label'   => 'Departments',
                'route'   => 'departments',
                'icon'    => 'fa-solid fa-building',
                'guard'   => 'not_management',
                'matches' => ['departments'],
            ],
            [
                'label'   => 'Designations',
                'route'   => 'designations',
                'icon'    => 'fa-solid fa-id-badge',
                'guard'   => 'not_management',
                'matches' => ['designations'],
            ],
            [
                'label'        => 'Holidays',
                'route'        => 'holiday-lists',
                'icon'         => 'fa-solid fa-umbrella-beach',
                'guard'        => 'not_management',
                'matches'      => ['holiday-lists'],
                'exclude_tab'  => 'tipsoi',
            ],
            [
                'label'    => 'Official Letters',
                'route'    => 'generate-letter',
                'icon'     => 'fa-solid fa-file-signature',
                'guard'    => 'not_management',
                'matches'  => ['generate-letter'],
                'prefixes' => ['view-letter/', 'edit-letter/'],
            ],
            [
                'label'    => 'Letter Templates',
                'route'    => 'letter-templates',
                'icon'     => 'fa-solid fa-file-lines',
                'guard'    => 'not_management',
                'matches'  => ['letter-templates', 'create-letter-template'],
                'prefixes' => ['edit-letter-template/'],
            ],
        ],
    ],

    // =========================================================================
    // HRM HUB 2: ATS (Recruitment)
    // =========================================================================
    'hrm_ats' => [
        'label' => 'ATS (Recruitment)',
        'icon'  => 'fa-solid fa-address-book',
        'guard' => 'hr_manage',
        'tabs'  => [
            [
                'label'   => 'Dashboard',
                'route'   => 'ats-dashboard',
                'icon'    => 'fa-solid fa-chart-pie',
                'matches' => ['ats-dashboard'],
            ],
            [
                'label'   => 'Job Postings',
                'route'   => 'ats-jobs',
                'icon'    => 'fa-solid fa-briefcase',
                'matches' => ['ats-jobs'],
            ],
            [
                'label'   => 'Candidate Tracker',
                'route'   => 'ats-tracker',
                'icon'    => 'fa-solid fa-user-check',
                'matches' => ['ats-tracker'],
            ],
            [
                'label'   => 'Dropdown Settings',
                'route'   => 'ats-dropdown-settings',
                'icon'    => 'fa-solid fa-sliders',
                'matches' => ['ats-dropdown-settings'],
            ],
            [
                'label'   => 'Activity Log',
                'route'   => 'ats-activity-logs',
                'icon'    => 'fa-solid fa-clock-rotate-left',
                'matches' => ['ats-activity-logs'],
            ],
            [
                'label'   => 'Trash',
                'route'   => 'ats-trash',
                'icon'    => 'fa-solid fa-trash-can',
                'matches' => ['ats-trash'],
            ],
        ],
    ],

    // =========================================================================
    // HRM HUB 3A: Tipsoi Attendance (5 tabs — fits 100% on 1366px laptop!)
    // =========================================================================
    'hrm_attendance' => [
        'label' => 'Tipsoi Attendance',
        'icon'  => 'fa-solid fa-fingerprint',
        'guard' => 'hr_manage',
        'tabs'  => [
            [
                'label'   => 'Tipsoi Attendance',
                'route'   => 'hrm-attendance-dashboard',
                'icon'    => 'fa-solid fa-fingerprint',
                'matches' => ['hrm-attendance-dashboard'],
            ],
            [
                'label'   => 'Tipsoi Employees',
                'route'   => 'hrm-external-employees',
                'icon'    => 'fa-solid fa-users-line',
                'matches' => ['hrm-external-employees'],
            ],
            [
                'label'   => 'Create Tipsoi Emp',
                'route'   => 'hrm-create-tipsoi-employee',
                'icon'    => 'fa-solid fa-user-plus',
                'matches' => ['hrm-create-tipsoi-employee'],
            ],
            [
                'label'       => 'Tipsoi Holidays',
                'route'       => 'holiday-lists?tab=tipsoi',
                'icon'        => 'fa-solid fa-umbrella-beach',
                'matches'     => ['holiday-lists'],
                'require_tab' => 'tipsoi',
            ],
            [
                'label'   => 'Day Off Lists',
                'route'   => 'hrm-day-off-lists',
                'icon'    => 'fa-solid fa-calendar-day',
                'matches' => ['hrm-day-off-lists', 'day-off'],
            ],
        ],
    ],

    // =========================================================================
    // HRM HUB 3B: Leave & Requests (5 tabs — fits 100% on 1366px laptop!)
    // =========================================================================
    'hrm_leaves' => [
        'label' => 'Leave & Requests',
        'icon'  => 'fa-solid fa-calendar-check',
        'guard' => 'hr_manage',
        'tabs'  => [
            [
                'label'   => 'Leave History',
                'route'   => 'hrm-leave-history',
                'icon'    => 'fa-solid fa-calendar-check',
                'matches' => ['hrm-leave-history'],
            ],
            [
                'label'   => 'Leave Balances',
                'route'   => 'hrm-leave-balances',
                'icon'    => 'fa-solid fa-scale-balanced',
                'matches' => ['hrm-leave-balances'],
            ],
            [
                'label'   => 'Monthly LWP',
                'route'   => 'hrm-monthly-lwp',
                'icon'    => 'fa-solid fa-calendar-minus',
                'matches' => ['hrm-monthly-lwp'],
            ],
            [
                'label'   => 'Pending Requests',
                'route'   => 'hrm-tipsoi-requests',
                'icon'    => 'fa-solid fa-hourglass-half',
                'matches' => ['hrm-tipsoi-requests'],
            ],
            [
                'label'   => 'Email Logs',
                'route'   => 'tipsoi-email-logs',
                'icon'    => 'fa-solid fa-envelope-open-text',
                'matches' => ['tipsoi-email-logs'],
            ],
        ],
    ],

    // =========================================================================
    // HRM HUB 4: Tipsoi Reports
    // =========================================================================
    'hrm_reports' => [
        'label' => 'Tipsoi Reports',
        'icon'  => 'fa-solid fa-chart-column',
        'guard' => 'hrm_reports',
        'tabs'  => [
            [
                'label'   => 'Daily Report',
                'route'   => 'tipsoi-daily-report',
                'icon'    => 'fa-solid fa-calendar-day',
                'matches' => ['tipsoi-daily-report'],
            ],
            [
                'label'   => 'Monthly Report',
                'route'   => 'tipsoi-monthly-report',
                'icon'    => 'fa-solid fa-calendar-days',
                'matches' => ['tipsoi-monthly-report'],
            ],
            [
                'label'   => 'Department Report',
                'route'   => 'tipsoi-department-report',
                'icon'    => 'fa-solid fa-building-user',
                'matches' => ['tipsoi-department-report'],
            ],
        ],
    ],

    // =========================================================================
    // HRM HUB 5A: Payroll & Reports (6 tabs — fits 100% on 1366px laptop!)
    // =========================================================================
    'hrm_payroll' => [
        'label' => 'Payroll & Reports',
        'icon'  => 'fa-solid fa-calculator',
        'guard' => 'payroll_manage',
        'tabs'  => [
            [
                'label'   => 'Payroll Workplace',
                'route'   => 'payroll-workspace',
                'icon'    => 'fa-solid fa-calculator',
                'matches' => ['payroll-workspace'],
            ],
            [
                'label'   => 'Salary Hold',
                'route'   => 'payroll-salary-hold',
                'icon'    => 'fa-solid fa-circle-pause',
                'matches' => ['payroll-salary-hold'],
            ],
            [
                'label'   => 'Attendance Sync',
                'route'   => 'payroll-attendance-report',
                'icon'    => 'fa-solid fa-clock',
                'matches' => ['payroll-attendance-report'],
            ],
            [
                'label'   => 'Joining List',
                'route'   => 'payroll-joining-list',
                'icon'    => 'fa-solid fa-user-check',
                'matches' => ['payroll-joining-list'],
            ],
            [
                'label'   => 'Resign List',
                'route'   => 'payroll-resign-list',
                'icon'    => 'fa-solid fa-user-minus',
                'matches' => ['payroll-resign-list'],
            ],
            [
                'label'   => 'Payroll Reports',
                'route'   => 'payroll-reports',
                'icon'    => 'fa-solid fa-chart-column',
                'matches' => [
                    'payroll-reports',
                    'payroll-detailed-summary',
                    'payroll-summary-report',
                    'payroll-salary-report',
                    'payroll-liquidity-report',
                ],
            ],
        ],
    ],

    // =========================================================================
    // HRM HUB 5B: Payslips & Advance (4 tabs — fits 100% on 1366px laptop!)
    // =========================================================================
    'hrm_payslips' => [
        'label' => 'Payslips & Advance',
        'icon'  => 'fa-solid fa-file-invoice-dollar',
        'guard' => 'payroll_manage',
        'tabs'  => [
            [
                'label'    => 'Payslip Lists',
                'route'    => 'payslip-lists',
                'icon'     => 'fa-solid fa-file-invoice-dollar',
                'matches'  => ['payslip-lists', 'create-payslip', 'import-payslips'],
                'prefixes' => ['show-payslip/'],
            ],
            [
                'label'   => 'Auto Generate',
                'route'   => 'auto-generate-payslip',
                'icon'    => 'fa-solid fa-wand-magic-sparkles',
                'matches' => ['auto-generate-payslip'],
            ],
            [
                'label'   => 'Payslip Items',
                'route'   => 'payslip-items',
                'icon'    => 'fa-solid fa-list-ul',
                'matches' => ['payslip-items'],
            ],
            [
                'label'   => 'Advance Salary',
                'route'   => 'advance-salary',
                'icon'    => 'fa-solid fa-hand-holding-dollar',
                'matches' => ['advance-salary'],
            ],
        ],
    ],

    // =========================================================================
    // HRM HUB 6: User Management
    // =========================================================================
    'hrm_users' => [
        'label' => 'User Manage',
        'icon'  => 'fa-solid fa-users-gear',
        'guard' => 'user_manage',
        'tabs'  => [
            [
                'label'    => 'User List',
                'route'    => 'user-lists',
                'icon'     => 'fa-solid fa-users-gear',
                'matches'  => ['user-lists'],
                'prefixes' => ['edit-user/', 'show-user/'],
            ],
            [
                'label'   => 'Add User',
                'route'   => 'create-user',
                'icon'    => 'fa-solid fa-user-plus',
                'matches' => ['create-user'],
            ],
            [
                'label'   => 'Activity Log',
                'route'   => 'user-activity-log',
                'icon'    => 'fa-solid fa-user-clock',
                'guard'   => 'admin_management',
                'matches' => ['user-activity-log'],
            ],
        ],
    ],

    // =========================================================================
    // SHARED HUB 1: Meal Tracker (Workspace, History & My Meal)
    // =========================================================================
    'meal_management' => [
        'label' => 'Meal Tracker',
        'icon'  => 'fa-solid fa-utensils',
        'guard' => 'meal_tracker',
        'tabs'  => [
            [
                'label'   => 'Meal Workspace',
                'route'   => 'meal-tracker',
                'icon'    => 'fa-solid fa-utensils',
                'matches' => ['meal-tracker'],
            ],
            [
                'label'   => 'Meal History',
                'route'   => 'meal-tracker-history',
                'icon'    => 'fa-solid fa-clock-rotate-left',
                'matches' => ['meal-tracker-history'],
            ],
            [
                'label'   => 'My Meal Tracker',
                'route'   => 'my-meal-tracker',
                'icon'    => 'fa-solid fa-bowl-food',
                'guard'   => 'meal_enrolled',
                'matches' => ['my-meal-tracker'],
            ],
        ],
    ],

    // =========================================================================
    // SHARED HUB 2: Site Manage (Settings & Flat Purchase Rules)
    // =========================================================================
    'site_manage' => [
        'label' => 'Site Manage',
        'icon'  => 'fa-solid fa-gear',
        'guard' => 'site_manage',
        'tabs'  => [
            [
                'label'   => 'Setting Manage',
                'route'   => 'site-settings',
                'icon'    => 'fa-solid fa-sliders',
                'matches' => ['site-settings', 'home-footer-setting'],
            ],
            [
                'label'   => 'Flat Purchase Rules',
                'route'   => 'flat-purchase-rules',
                'icon'    => 'fa-solid fa-file-contract',
                'matches' => ['flat-purchase-rules'],
            ],
        ],
    ],

    // =========================================================================
    // SHARED HUB 3: Task Manage (Management Overview, Team Performance & My Work)
    // =========================================================================
    'task_manage' => [
        'label' => 'Task Manage',
        'icon'  => 'fa-solid fa-clipboard-list',
        'tabs'  => [
            [
                'label'   => 'Management Overview',
                'route'   => 'management-task-overview-v2',
                'icon'    => 'fa-solid fa-chart-pie',
                'guard'   => 'task_mgmt_overview',
                'matches' => ['management-task-overview-v2', 'management-task-overview'],
            ],
            [
                'label'    => 'Team Performance',
                'route'    => 'team-performance-v2',
                'icon'     => 'fa-solid fa-users-viewfinder',
                'guard'    => 'task_team_perf',
                'matches'  => ['team-performance-v2', 'team-performance'],
                'prefixes' => ['team-performance/member/', 'team-performance-v2/member/'],
            ],
            [
                'label'   => 'My Work',
                'route'   => 'my-work-dashboard',
                'icon'    => 'fa-solid fa-list-check',
                'guard'   => 'task_my_work',
                'matches' => ['my-work-dashboard', 'my-work', 'my-work-add', 'my-work-list', 'my-work-created', 'my-work-sheets'],
            ],
        ],
    ],

    // =========================================================================
    // SHARED HUB 4: Office Procurement (Requests, Orders & Vendors)
    // =========================================================================
    'office_procurement' => [
        'label' => 'Office Procurement',
        'icon'  => 'fa-solid fa-cart-shopping',
        'tabs'  => [
            [
                'label'    => 'Procurement Requests',
                'route'    => 'asset-extra-purchases',
                'icon'     => 'fa-solid fa-cart-shopping',
                'matches'  => ['asset-extra-purchases'],
                'prefixes' => ['asset-extra-purchases/view/'],
            ],
            [
                'label'    => 'Procurement Orders',
                'route'    => 'office-procurement/orders',
                'icon'     => 'fa-solid fa-file-invoice-dollar',
                'guard'    => 'office_procurement_admin',
                'matches'  => ['office-procurement/orders'],
                'prefixes' => ['office-procurement/order/', 'office-procurement/cst/'],
            ],
            [
                'label'    => 'Procurement Vendors',
                'route'    => 'office-procurement/vendors',
                'icon'     => 'fa-solid fa-store',
                'guard'    => 'office_procurement_admin',
                'matches'  => ['office-procurement/vendors'],
                'prefixes' => ['office-procurement/vendors/'],
            ],
        ],
    ],
];
