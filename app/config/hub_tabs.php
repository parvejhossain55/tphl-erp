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

    // =========================================================================
    // SHARED HUB 5: Approvals (All Approval Requests & My Approval History)
    // =========================================================================
    'approvals_hub' => [
        'label' => 'Approvals',
        'icon'  => 'fa-solid fa-list-check',
        'guard' => 'approvals_hub',
        'tabs'  => [
            [
                'label'       => 'All Approval Requests',
                'route'       => 'all-approval-requests',
                'icon'        => 'fa-solid fa-list-check',
                'badge'       => 'pending_approvals',
                'badge_style' => 'danger',
                'matches'     => ['all-approval-requests'],
            ],
            [
                'label'   => 'My Approval History',
                'route'   => 'my-approval-history',
                'icon'    => 'fa-solid fa-clock-rotate-left',
                'matches' => ['my-approval-history'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 1: Sales Reports (Sales Dashboard & Sales Intelligence stay individual!)
    // =========================================================================
    'sales_reports' => [
        'label' => 'Sales Reports',
        'icon'  => 'fa-solid fa-chart-pie',
        'tabs'  => [
            [
                'label'   => 'Team Overview',
                'route'   => 'team-dashboard',
                'icon'    => 'fa-solid fa-people-roof',
                'guard'   => 'sales_core',
                'matches' => ['team-dashboard', 'team-overview-dashboard'],
            ],
            [
                'label'   => 'Activity Report',
                'route'   => 'sales-activity-report',
                'icon'    => 'fa-solid fa-chart-pie',
                'guard'   => 'sales_activity',
                'matches' => ['sales-activity-report'],
            ],
            [
                'label'   => 'Team Activity',
                'route'   => 'sales-activity-team-performance',
                'icon'    => 'fa-solid fa-users-viewfinder',
                'guard'   => 'sales_activity',
                'matches' => ['sales-activity-team-performance'],
            ],
            [
                'label'   => 'Follow-Up Comparison',
                'route'   => 'team-followup-comparison',
                'icon'    => 'fa-solid fa-code-compare',
                'guard'   => 'sales_followup_cmp',
                'matches' => ['team-followup-comparison'],
            ],
            [
                'label'   => 'Sales Team View',
                'route'   => 'sales-team-view',
                'icon'    => 'fa-solid fa-user-group',
                'guard'   => 'sales_view_lead',
                'matches' => ['sales-team-view'],
            ],
            [
                'label'   => 'Sales Report',
                'route'   => 'sales-report',
                'icon'    => 'fa-solid fa-file-chart-column',
                'guard'   => 'sales_view_lead',
                'matches' => ['sales-report'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 2: Lead Manage (Team / Company-Wide — NOT for everyone!)
    // =========================================================================
    'sales_lead_manage' => [
        'label' => 'Lead Manage',
        'icon'  => 'fa-solid fa-clipboard-list',
        'tabs'  => [
            [
                'label'    => 'Lead List',
                'route'    => 'lead-lists',
                'icon'     => 'fa-solid fa-list-check',
                'guard'    => 'sales_lead_list',
                'matches'  => ['lead-lists', 'leads-import-csv', 'bulk-leads-import-csv', 'booking-leads', 'bulk-bookings-import-csv', 'bulk-payments-import-csv', 'bulk-payments-validate-csv'],
                'prefixes' => ['view-lead/', 'edit-lead/', 'follow-up-leads/', 'booking-leads/', 'payments-booking/'],
            ],
            [
                'label'   => 'Add Lead',
                'route'   => 'create-lead',
                'icon'    => 'fa-solid fa-user-plus',
                'guard'   => 'sales_lead_manage_add',
                'matches' => ['create-lead'],
            ],
            [
                'label'    => 'All Onboarding Clients',
                'route'    => 'onboarding-clients',
                'icon'     => 'fa-solid fa-users-between-lines',
                'guard'    => 'sales_all_onboarding',
                'matches'  => ['onboarding-clients', 'create-onboard-client', 'onboard-client-bulk-upload', 'onboard-client-bulk-preview'],
                'prefixes' => ['edit-onboard-client/'],
            ],
            [
                'label'   => 'Refunds',
                'route'   => 'team-refunds',
                'icon'    => 'fa-solid fa-arrow-rotate-left',
                'guard'   => 'sales_team_refunds',
                'matches' => ['team-refunds'],
            ],
            [
                'label'       => 'Client Refunds',
                'route'       => 'client-refunds',
                'icon'        => 'fa-solid fa-arrow-rotate-left',
                'guard'       => 'sales_client_refunds',
                'badge'       => 'unpaid_refunds',
                'badge_style' => 'danger',
                'matches'     => ['client-refunds'],
                'prefixes'    => ['client-refund/', 'client-refund-create/'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 3: My Leads & Follow-Ups (Individual Daily Workspace + My Onboarding)
    // =========================================================================
    'sales_my_leads' => [
        'label' => 'My Leads & Follow-Ups',
        'icon'  => 'fa-solid fa-user-tag',
        'guard' => 'sales_assigned_leads',
        'tabs'  => [
            [
                'label'          => 'My Assigned Leads',
                'route'          => 'my-all-assigned-leads',
                'icon'           => 'fa-solid fa-user-tag',
                'matches'        => ['my-all-assigned-leads'],
                'exclude_filter' => 'missing_followup',
            ],
            [
                'label'            => 'Today Assigned',
                'route'            => 'today-leads',
                'icon'             => 'fa-solid fa-bolt',
                'badge'            => 'today_assigned',
                'badge_style'      => 'primary',
                'badge_show_zero'  => true,
                'matches'          => ['today-leads'],
            ],
            [
                'label'            => 'Today Follow-Up',
                'route'            => 'today-follow-up',
                'icon'             => 'fa-solid fa-phone-volume',
                'badge'            => 'today_followup',
                'badge_style'      => 'primary',
                'badge_show_zero'  => true,
                'matches'          => ['today-follow-up'],
            ],
            [
                'label'          => 'Missing Follow-Ups',
                'route'          => 'my-all-assigned-leads?filter=missing_followup',
                'icon'           => 'fa-solid fa-triangle-exclamation',
                'matches'        => ['my-all-assigned-leads'],
                'require_filter' => 'missing_followup',
            ],
            [
                'label'            => 'Upcoming Follow-Up',
                'route'            => 'upcoming-follow-up',
                'icon'             => 'fa-solid fa-calendar-clock',
                'badge'            => 'upcoming_followup',
                'badge_style'      => 'warning',
                'badge_show_zero'  => true,
                'matches'          => ['upcoming-follow-up'],
            ],
            [
                'label'   => 'My Onboarding',
                'route'   => 'my-onboarding-projects',
                'icon'    => 'fa-solid fa-building-circle-check',
                'guard'   => 'sales_my_onboarding',
                'matches' => ['my-onboarding-projects'],
            ],
            [
                'label'   => 'Add Lead',
                'route'   => 'create-lead',
                'icon'    => 'fa-solid fa-user-plus',
                'guard'   => 'sales_my_leads_add',
                'matches' => ['create-lead'],
            ],
            [
                'label'   => 'Refunds',
                'route'   => 'team-refunds',
                'icon'    => 'fa-solid fa-arrow-rotate-left',
                'guard'   => 'sales_my_leads_add',
                'matches' => ['team-refunds'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 4: Incentives & Teams
    // =========================================================================
    'sales_incentives' => [
        'label' => 'Incentives & Teams',
        'icon'  => 'fa-solid fa-coins',
        'tabs'  => [
            [
                'label'   => 'My Incentive',
                'route'   => 'my-incentives',
                'icon'    => 'fa-solid fa-hand-holding-dollar',
                'guard'   => 'sales_my_incentive',
                'matches' => ['my-incentives'],
            ],
            [
                'label'   => 'Team Target',
                'route'   => 'my-team-incentives',
                'icon'    => 'fa-solid fa-users',
                'guard'   => 'sales_team_target',
                'matches' => ['my-team-incentives'],
            ],
            [
                'label'       => 'Sales Incentive',
                'route'       => 'incentive-management',
                'icon'        => 'fa-solid fa-coins',
                'guard'       => 'sales_incentive_mgmt',
                'badge'       => 'pending_incentives',
                'badge_style' => 'warning',
                'matches'     => ['incentive-management'],
            ],
            [
                'label'    => 'Incentive Target',
                'route'    => 'sales-executive-teams',
                'icon'     => 'fa-solid fa-bullseye',
                'guard'    => 'sales_incentive_mgmt',
                'matches'  => ['sales-executive-teams'],
                'prefixes' => ['set-sales-target/'],
            ],
            [
                'label'   => 'Settings & Rates',
                'route'   => 'incentive-config',
                'icon'    => 'fa-solid fa-sliders',
                'guard'   => 'sales_incentive_mgmt',
                'matches' => ['incentive-config'],
            ],
            [
                'label'   => 'Sales Teams',
                'route'   => 'teams',
                'icon'    => 'fa-solid fa-users-gear',
                'guard'   => 'sales_teams_manage',
                'matches' => ['teams', 'team-manager-history', 'assign-manager-teams'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 5: Projects & Cameras (Compact 3–4 Tabs)
    // =========================================================================
    'sales_projects' => [
        'label' => 'Projects',
        'icon'  => 'fa-solid fa-building',
        'tabs'  => [
            [
                'label'    => 'Project List',
                'route'    => 'project-lists',
                'icon'     => 'fa-solid fa-building',
                'guard'    => 'sales_project_list',
                'matches'  => ['project-lists', 'bulk-projects-import-csv'],
                'prefixes' => ['edit-project/', 'project-details/'],
            ],
            [
                'label'   => 'Add Project',
                'route'   => 'create-project',
                'icon'    => 'fa-solid fa-plus-circle',
                'guard'   => 'sales_add_project',
                'matches' => ['create-project'],
            ],
            [
                'label'    => 'Project Progress',
                'route'    => 'project-progress-lists',
                'icon'     => 'fa-solid fa-bars-progress',
                'guard'    => 'sales_project_manage',
                'matches'  => ['project-progress-lists', 'create-project-progress'],
                'prefixes' => ['edit-project-progress/'],
            ],
            [
                'label'    => 'Project Cameras',
                'route'    => 'camera-lists',
                'icon'     => 'fa-solid fa-video',
                'guard'    => 'sales_project_manage',
                'matches'  => ['camera-lists', 'create-camera'],
                'prefixes' => ['edit-camera/'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 6: Property Setup (Masters — Non-Management & Non-Role-9 Only)
    // =========================================================================
    'sales_property_setup' => [
        'label' => 'Property Setup',
        'icon'  => 'fa-solid fa-map-location-dot',
        'guard' => 'sales_property_setup',
        'tabs'  => [
            [
                'label'    => 'Categories',
                'route'    => 'project-category-lists',
                'icon'     => 'fa-solid fa-tags',
                'matches'  => ['project-category-lists', 'create-project-category'],
                'prefixes' => ['edit-project-category/'],
            ],
            [
                'label'   => 'Locations',
                'route'   => 'location-lists',
                'icon'    => 'fa-solid fa-location-dot',
                'matches' => ['location-lists'],
            ],
            [
                'label'    => 'Amenities',
                'route'    => 'amenities',
                'icon'     => 'fa-solid fa-sparkles',
                'matches'  => ['amenities', 'create-amenity'],
                'prefixes' => ['view-amenity/', 'edit-amenity/'],
            ],
            [
                'label'   => 'Communities',
                'route'   => 'community-lists',
                'icon'    => 'fa-solid fa-people-group',
                'matches' => ['community-lists'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 7: Flats Manage (Flat List, Add Flat & Flat Stock — Role Gated)
    // =========================================================================
    'sales_flats_stock' => [
        'label' => 'Flats Manage',
        'icon'  => 'fa-solid fa-house',
        'tabs'  => [
            [
                'label'    => 'Flat List',
                'route'    => 'flat-lists',
                'icon'     => 'fa-solid fa-house',
                'guard'    => 'sales_flat_list',
                'matches'  => ['flat-lists', 'bulk-flats-import-csv', 'bulk-suite-import-csv', 'bulk-shops-import-csv'],
                'prefixes' => ['edit-flat/', 'flat-details/'],
            ],
            [
                'label'   => 'Add Flat',
                'route'   => 'create-flat',
                'icon'    => 'fa-solid fa-house-medical',
                'guard'   => 'sales_add_flat',
                'matches' => ['create-flat'],
            ],
            [
                'label'   => 'Flat Stock',
                'route'   => 'inventory-lists',
                'icon'    => 'fa-solid fa-layer-group',
                'guard'   => 'sales_inventory',
                'matches' => ['inventory-lists'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 8: Digital Marketing & Lead Automation
    // =========================================================================
    'digital_marketing' => [
        'label' => 'Digital Marketing',
        'icon'  => 'fa-solid fa-bullhorn',
        'guard' => 'dm_any',
        'tabs'  => [
            [
                'label'   => 'Marketing Dashboard',
                'route'   => 'digital-marketing-dashboard',
                'icon'    => 'fa-solid fa-chart-line',
                'guard'   => 'dm_head',
                'matches' => ['digital-marketing-dashboard'],
            ],
            [
                'label'   => 'Exec Dashboard',
                'route'   => 'digital-marketing-executive-dashboard',
                'icon'    => 'fa-solid fa-gauge-high',
                'guard'   => 'dm_exec',
                'matches' => ['digital-marketing-executive-dashboard'],
            ],
            [
                'label'   => 'All Platform Leads',
                'route'   => 'all-platform-leads',
                'icon'    => 'fa-solid fa-layer-group',
                'guard'   => 'dm_any',
                'matches' => ['all-platform-leads'],
            ],
            [
                'label'   => 'Campaign Leads',
                'route'   => 'campaign-leads',
                'icon'    => 'fa-solid fa-bullhorn',
                'guard'   => 'dm_any',
                'matches' => ['campaign-leads'],
            ],
            [
                'label'   => 'Team Lead Report',
                'route'   => 'team-lead-report',
                'icon'    => 'fa-solid fa-file-waveform',
                'guard'   => 'dm_any',
                'matches' => ['team-lead-report', 'digital-marketing-upload-report'],
            ],
            [
                'label'   => 'Lead Automation',
                'route'   => 'lead-automation-upload',
                'icon'    => 'fa-solid fa-wand-magic-sparkles',
                'guard'   => 'dm_automation',
                'matches' => ['lead-automation-upload', 'lead-automation/team-project-setup'],
            ],
            [
                'label'   => 'Investment Report',
                'route'   => 'lead-investment-report',
                'icon'    => 'fa-solid fa-chart-pie',
                'guard'   => 'dm_automation',
                'matches' => ['lead-investment-report', 'land-investment-report'],
            ],
            [
                'label'   => 'Web Leads',
                'route'   => 'brochure-leads',
                'icon'    => 'fa-solid fa-globe',
                'guard'   => 'dm_exec',
                'matches' => ['brochure-leads'],
            ],
            [
                'label'    => 'TPHL Form Leads',
                'route'    => 'forms',
                'icon'     => 'fa-solid fa-file-lines',
                'guard'    => 'dm_exec',
                'matches'  => ['forms', 'form-responses'],
                'prefixes' => ['forms/'],
            ],
        ],
    ],

    // =========================================================================
    // SALES / CRM HUB 9: WhatsApp System
    // =========================================================================
    'whatsapp_system' => [
        'label' => 'WhatsApp System',
        'icon'  => 'fa-brands fa-whatsapp',
        'guard' => 'whatsapp_panel',
        'tabs'  => [
            [
                'label'   => 'Dashboard',
                'route'   => 'whatsapp-dashboard',
                'icon'    => 'fa-solid fa-chart-line',
                'matches' => ['whatsapp-dashboard'],
            ],
            [
                'label'   => 'Contacts',
                'route'   => 'contacts-whatsapp',
                'icon'    => 'fa-solid fa-address-book',
                'matches' => ['contacts-whatsapp'],
            ],
            [
                'label'   => 'Campaigns',
                'route'   => 'campaign-contacts',
                'icon'    => 'fa-solid fa-bullhorn',
                'matches' => ['campaign-contacts'],
            ],
            [
                'label'   => 'Reports',
                'route'   => 'report-campaign',
                'icon'    => 'fa-solid fa-file-lines',
                'matches' => ['report-campaign'],
            ],
        ],
    ],

    // =========================================================================
    // CED HUB (Cash In View ONLY — Preserves Original Cash In View Grouping;
    // All Other CED Sidebar Menus Remain Separate & Unmerged!)
    // =========================================================================
    'ced_collections' => [
        'label' => 'Cash In View',
        'icon'  => 'fa-solid fa-money-bill-trend-up',
        'guard' => 'ced_standard',
        'tabs'  => [
            [
                'label'   => 'Collection Statement',
                'route'   => 'ced-collection-statement',
                'icon'    => 'fa-solid fa-hand-holding-dollar',
                'matches' => ['ced-collection-statement'],
            ],
            [
                'label'    => 'Clients',
                'route'    => 'clients-cashin-view',
                'icon'     => 'fa-solid fa-users',
                'matches'  => ['clients-cashin-view', 'clients-cash-in-history-view', 'ced-payment-tracking', 'ced-add-transaction-form'],
                'prefixes' => ['clients-cash-in-history-view/', 'ced-add-transaction-form/'],
            ],
            [
                'label'    => 'Due Tracking & Mgt',
                'route'    => 'client-wise-due-tracking',
                'icon'     => 'fa-solid fa-money-bill-trend-up',
                'matches'  => ['client-wise-due-tracking', 'client-due-tracking', 'client-emi-tracking'],
                'prefixes' => ['client-emi-tracking/'],
            ],
            [
                'label'           => 'Today Follow Up',
                'route'           => 'today-follow-ups',
                'icon'            => 'fa-solid fa-calendar-day',
                'matches'         => ['today-follow-ups', 'today-followups'],
                'badge'           => 'ced_today_followup',
                'badge_style'     => 'danger',
                'badge_show_zero' => true,
            ],
            [
                'label'           => 'Upcoming Follow Up',
                'route'           => 'upcoming-follow-ups',
                'icon'            => 'fa-solid fa-calendar-days',
                'matches'         => ['upcoming-follow-ups', 'upcoming-followups'],
                'badge'           => 'ced_upcoming_followup',
                'badge_style'     => 'info',
                'badge_show_zero' => true,
            ],
            [
                'label'       => 'Client Refunds',
                'route'       => 'client-refunds',
                'icon'        => 'fa-solid fa-arrow-rotate-left',
                'matches'     => ['client-refunds'],
                'badge'       => 'unpaid_refunds',
                'badge_style' => 'danger',
            ],
        ],
    ],
];
