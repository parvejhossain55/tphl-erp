<?php
/**
 * TPHL-ERP — Route-Based Opt-In Crystal Spatial Glassmorphism Registry
 *
 * Any route listed under `exact` or matching a prefix under `prefixes`
 * automatically activates the TPHL-ERP-V2 Spatial Glass UI (Airy Light,
 * Deep Light, Dark Glass) without affecting unconverted modules.
 *
 * NOTE: Standalone print / PDF export routes (print-letter, pdf-letter,
 * print-payslip, *-pdf) are intentionally excluded so printable documents
 * remain pure white paper.
 */
return [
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

        // Phase 5: Tasks & Users Parameterized Routes
        'show-task/',
        'edit-task/',
        'team-performance/member/',
        'team-performance-v2/member/',
        'edit-user/',
        'show-user/',
        'user-profile/',

        // Phase 5B: Remaining HR-Visible Global & Site Manage Parameterized Routes
        'view-requisition/',
        'office-procurement/order/',
        'office-procurement/cst/',
        'office-procurement/vendors/',
        'asset-extra-purchases/view/',
        'project-other-costs/review/',
        'fund-requisitions/view/',
        'feature-requisitions/',

        // -----------------------------------------------------------------
        // CRM Phase 1: Sales Dashboards & Team Setup Parameterized Routes
        // -----------------------------------------------------------------
        'set-sales-target/',

        // -----------------------------------------------------------------
        // CRM Phase 2: Leads, Follow-Up & Onboarding Parameterized Routes
        // -----------------------------------------------------------------
        'edit-lead/',
        'view-lead/',
        'follow-up-leads/',
        'edit-onboard-client/',

        // -----------------------------------------------------------------
        // CRM Phase 3: Bookings, Payments, Refunds & Property Inventory Routes
        // (payment-booking-invoice/ & booking-invoice/ strictly excluded!)
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // CRM Phase 5: Digital Marketing Forms Parameterized Routes
        // -----------------------------------------------------------------
        'forms/',

        // -----------------------------------------------------------------
        // Combined / Shared Sales & Multi-Department Parameterized Routes
        // -----------------------------------------------------------------
        'edit-camera/',
    ],
    'exact' => [
        // -----------------------------------------------------------------
        // Phase 2: HR Role — Core Dashboard, Employees, Profile & Masters
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // Phase 3: HR Role — Attendance, Leave & Tipsoi Data / Reports
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // Phase 4: HR Role — Payroll, Payslip & Meal Tracker
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // Phase 5: HR Role — ATS (Recruitment), Tasks / My Work & Users
        // -----------------------------------------------------------------
        'ats-dashboard',
        'ats-jobs',
        'ats-tracker',
        'ats-dropdown-settings',
        'ats-trash',
        'ats-activity-logs',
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
        'create-user',
        'user-lists',
        'user-activity-log',

        // -----------------------------------------------------------------
        // Phase 5B: Remaining HR-Visible Site Manage, Requisitions & Global Menus
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // CRM Phase 1: Sales Dashboards & Team Setup
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // CRM Phase 2: Leads, Customers, Onboarding & Follow-Up
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // CRM Phase 3: Bookings, Payments, Refunds & Property/Flat Inventory
        // (booking-invoice & payment-booking-invoice strictly excluded!)
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // CRM Phase 4: Incentives, Sales KPI, Performance & Activity Reports
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // CRM Phase 5: Digital Marketing, Lead Automation & WhatsApp Marketing
        // -----------------------------------------------------------------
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

        // -----------------------------------------------------------------
        // Combined / Shared Modules Visible to Sales & Multi-Department Roles
        // -----------------------------------------------------------------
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
];
