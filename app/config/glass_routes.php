<?php
/**
 * TPHL-ERP — Route-Based Opt-In Crystal Spatial Glassmorphism & Module CSS Registry
 *
 * Each Glass-enabled route maps to exactly ONE module stylesheet bucket:
 *   - 'hrm'    -> loads glass/core.css + glass/hrm.css
 *   - 'crm'    -> loads glass/core.css + glass/crm.css
 *   - 'ced'    -> loads glass/core.css + glass/ced.css
 *   - 'shared' -> loads glass/core.css + glass/shared.css
 *
 * Opening an HRM page NEVER downloads CRM/CED CSS, and opening a CED page NEVER
 * downloads HRM or CRM CSS. Unconverted modules (Accounts, Construction) remain
 * untouched until explicitly added here.
 *
 * NOTE: Standalone print / PDF export routes (print-letter, pdf-letter,
 * print-payslip, *-pdf, booking-invoice, payment-booking-invoice,
 * ced-collection-statement-print, client-emi-schedule-print, payment-invoice,
 * client-statement, client-datewise-statement, discount-statement,
 * public-receipt, download-receipt, verify-receipt) are intentionally excluded
 * so printable documents remain pure white paper.
 */

$modules = [
    // =========================================================================
    // 1. HRM, ATTENDANCE, LEAVE, TIPSOI, PAYROLL, MEAL TRACKER, ATS & USERS
    // =========================================================================
    'hrm' => [
        'prefixes' => [
            // HRM V2 Suite
            'hrm-v2/',

            // Phase 2: HR Core Parameterized Routes
            'edit-employee/',
            'employee-profile/',
            'edit-letter-template/',
            'view-letter/',
            'edit-letter/',

            // Phase 3: Attendance Parameterized Routes
            'show-attendance/',
            'edit-attendance/',

            // Phase 4: Payslip Detail Parameterized Routes
            'show-payslip/',

            // Phase 5: User Management Parameterized Routes
            'edit-user/',
            'show-user/',
            'user-profile/',
        ],
        'exact' => [
            // Phase 2: HR Core Dashboard, Employees, Profile & Masters
            'hrm-dashboard',
            'employee-lists',
            'create-employee',
            'my-profile',
            'departments',
            'designations',
            'holiday-lists',
            'shift-lists',
            'day-off',
            'hrm-day-off-lists',
            'generate-letter',
            'letter-templates',
            'create-letter-template',

            // Phase 3: Attendance, Leave, Tipsoi Data / Reports & Self-Service
            'hrm-external-employees',
            'hrm-create-tipsoi-employee',
            'hrm-attendance-dashboard',
            'hrm-leave-history',
            'hrm-leave-balances',
            'hrm-monthly-lwp',
            'hrm-tipsoi-requests',
            'tipsoi-email-logs',
            'tipsoi-monthly-report',
            'tipsoi-daily-report',
            'tipsoi-department-report',
            'tipsoi-pending-requests',
            'attendance-test',
            'my-attendance-test',
            'my-employees-test',
            'leave-management-test',
            'my-leaves-test',
            'attendance-list',
            'create-attendance',
            'mobile-punch',
            'leave-types',
            'leave-lists',
            'create-employee-leave',
            'create-self-leave-request',
            'daily-attendance-report',
            'daily-late-report',
            'leave-report',
            'absent-report',
            'mobile-punch-report',
            'job-card-report',
            'hrm-daily-report',
            'hrm-monthly-report',
            'dept-wise-report',
            'department-kpi',
            'employee-dashboard',
            'my-attendance',
            'my-leaves',
            'my-tipsoi-info',

            // Phase 4: Payroll, Payslip & Meal Tracker
            'payroll-workspace',
            'payroll-salary-hold',
            'payroll-attendance-report',
            'payroll-joining-list',
            'payroll-resign-list',
            'payroll-reports',
            'payroll-detailed-summary',
            'payroll-summary-report',
            'payroll-salary-report',
            'payroll-liquidity-report',
            'payslip-items',
            'payslip-lists',
            'create-payslip',
            'import-payslips',
            'auto-generate-payslip',
            'advance-salary',
            'meal-tracker',
            'meal-tracker-history',
            'my-meal-tracker',

            // Phase 5: ATS (Recruitment) & Users
            'ats-dashboard',
            'ats-jobs',
            'ats-tracker',
            'ats-dropdown-settings',
            'ats-trash',
            'ats-activity-logs',
            'create-user',
            'user-lists',
            'user-activity-log',
        ],
    ],

    // =========================================================================
    // 2. SALES / CRM, INCENTIVES, PERFORMANCE, DIGITAL MARKETING & WHATSAPP
    // =========================================================================
    'crm' => [
        'prefixes' => [
            // CRM Phase 1: Sales Dashboards & Team Setup
            'set-sales-target/',

            // CRM Phase 2: Leads, Follow-Up & Onboarding
            'edit-lead/',
            'view-lead/',
            'follow-up-leads/',
            'edit-onboard-client/',

            // CRM Phase 3: Bookings, Payments, Refunds & Property Inventory
            // (payment-booking-invoice/ & booking-invoice/ strictly excluded!)
            'booking-leads/',
            'payments-booking/',
            'client-refund-create/',
            'client-refund/',
            'edit-project/',
            'project-details/',
            'edit-project-category/',
            'edit-project-progress/',
            'edit-flat/',
            'flat-details/',
            'view-amenity/',
            'edit-amenity/',

            // CRM Phase 5: Digital Marketing Forms
            'forms/',
        ],
        'exact' => [
            // CRM Phase 1: Sales Dashboards & Team Setup
            'sales-dashboard',
            'sales-team-head-dashboard',
            'team-dashboard',
            'team-overview-dashboard',
            'my-dashboard',
            'sales-executive-teams',
            'sales-team-view',
            'teams',
            'team-manager-history',
            'assign-manager-teams',

            // CRM Phase 2: Leads, Customers, Onboarding & Follow-Up
            'lead-lists',
            'create-lead',
            'leads-import-csv',
            'bulk-leads-import-csv',
            'today-leads',
            'my-all-assigned-leads',
            'my-onboarding-projects',
            'today-follow-up',
            'upcoming-follow-up',
            'customer-lists',
            'create-customer',
            'contact-lists',
            'onboarding-clients',
            'onboard-access-client-lists',
            'create-onboard-client',
            'onboard-client-bulk-upload',
            'onboard-client-bulk-preview',

            // CRM Phase 3: Bookings, Payments, Refunds & Property/Flat Inventory
            // (booking-invoice & payment-booking-invoice strictly excluded!)
            'booking-leads',
            'bulk-bookings-import-csv',
            'bulk-payments-import-csv',
            'bulk-payments-validate-csv',
            'client-refunds',
            'team-refunds',
            'project-lists',
            'create-project',
            'bulk-projects-import-csv',
            'project-category-lists',
            'create-project-category',
            'project-progress-lists',
            'create-project-progress',
            'flat-lists',
            'create-flat',
            'inventory-lists',
            'bulk-flats-import-csv',
            'bulk-suite-import-csv',
            'bulk-shops-import-csv',
            'leadsource-lists',
            'edit-leadsource',
            'location-lists',
            'amenities',
            'create-amenity',
            'unit-lists',
            'community-lists',

            // CRM Phase 4: Incentives, Sales KPI, Performance & Activity Reports
            'my-incentives',
            'my-team-incentives',
            'incentive-management',
            'incentive-config',
            'sales-report',
            'sales-team-performance',
            'sales-performance',
            'sales-performance/gap-details',
            'team-followup-comparison',
            'sales-activity-report',
            'sales-activity-team-performance',

            // CRM Phase 5: Digital Marketing, Lead Automation & WhatsApp Marketing
            'digital-marketing-dashboard',
            'digital-marketing-executive-dashboard',
            'campaign-leads',
            'brochure-leads',
            'forms',
            'digital-marketing-upload-report',
            'team-lead-report',
            'all-platform-leads',
            'lead-automation-upload',
            'lead-automation/team-project-setup',
            'lead-investment-report',
            'land-investment-report',
            'whatsapp-dashboard',
            'contacts-whatsapp',
            'report-campaign',
            'campaign-contacts',
        ],
    ],

    // =========================================================================
    // 3. CED (CLIENT EXPERIENCE DEPARTMENT) — DASHBOARD, REPORTS, COLLECTIONS,
    //    DUE TRACKING, FOLLOW-UPS, PROJECTS/EMI, NOTICES, POLLS & BROADCAST
    //    (Print / PDF / Receipt routes strictly excluded!)
    // =========================================================================
    'ced' => [
        'prefixes' => [
            'clients-cash-in-history-view/',
            'ced-add-transaction-form/',
            'client-emi-tracking/',
        ],
        'exact' => [
            // CED Dashboard, Team/Central Reports & Project Analytics
            'ced-dashboard',
            'ced-report',
            'ced-central-report',
            'ced-project-dashboard',

            // CED Collections, Cash In, Due Tracking, EMI & Follow-Ups
            'ced-collection-statement',
            'clients-cashin-view',
            'clients-cash-in-history-view',
            'ced-payment-tracking',
            'ced-add-transaction-form',
            'client-wise-due-tracking',
            'client-due-tracking',
            'client-emi-tracking',
            'today-follow-ups',
            'today-followups',
            'upcoming-follow-ups',
            'upcoming-followups',

            // CED Client Engagement (Notices, Polling Agent & Broadcast)
            'ced-project-notices',
            'ced-project-polls',
            'ced-client-broadcast',

            // CED Projects History, Project EMI, CED Assignments & Bank Registry
            'ced-projects-history',
            'my-projects-history',
            'manage-project-emi',
            'manage-projects-for-ced',
            'company-bank-accounts',
        ],
    ],

    // =========================================================================
    // 4. SHARED / CROSS-DEPARTMENT WORKSPACE (MY WORK, TASKS, APPROVALS,
    //    TODO, NOTIFICATIONS, FEATURE REQUISITIONS, PROCUREMENT, SITE MANAGE)
    // =========================================================================
    'shared' => [
        'prefixes' => [
            // Tasks & Performance Parameterized Routes
            'show-task/',
            'edit-task/',
            'team-performance/member/',
            'team-performance-v2/member/',

            // Requisitions, Procurement & Feature Requisitions
            'view-requisition/',
            'office-procurement/order/',
            'office-procurement/cst/',
            'office-procurement/vendors/',
            'asset-extra-purchases/view/',
            'project-other-costs/review/',
            'fund-requisitions/view/',
            'feature-requisitions/',

            // Shared Utility Modules
            'edit-camera/',
        ],
        'exact' => [
            // Tasks, Task Performance & My Work
            'task-dashboard',
            'task-lists',
            'create-task',
            'my-created-tasks',
            'team-performance',
            'team-performance-v2',
            'management-task-overview',
            'management-task-overview-v2',
            'task-sheets',
            'all-employee-tasks',
            'my-work',
            'my-work-dashboard',

            // Site Manage, Requisitions, Procurement, Feature Requisitions & Notifications
            'site-settings',
            'flat-purchase-rules',
            'requisition-lists',
            'create-requisition',
            'office-procurement/orders',
            'office-procurement/vendors',
            'asset-extra-purchases',
            'project-other-costs',
            'project-other-costs/create',
            'fund-requisitions',
            'feature-requisitions',
            'notifications',

            // Approvals, Cameras, Todo & Email Station
            'all-approval-requests',
            'my-approval-history',
            'approval-requests',
            'camera-lists',
            'create-camera',
            'todo',
            'email-station',
            'create-email-template',
            'create-email-alert',
        ],
    ],
];

return [
    'modules'  => $modules,
    'prefixes' => array_merge(
        $modules['hrm']['prefixes'],
        $modules['crm']['prefixes'],
        $modules['ced']['prefixes'],
        $modules['shared']['prefixes']
    ),
    'exact'    => array_merge(
        $modules['hrm']['exact'],
        $modules['crm']['exact'],
        $modules['ced']['exact'],
        $modules['shared']['exact']
    ),
];
