<?php
/**
 * TPHL-ERP (V1) — HRM V2 Routes Registry
 * All HRM V2 routes live cleanly under /hrm-v2/* without touching any V1 routes.
 */
return [
    // 1. Dashboards & Executive Reports
    'hrm-v2/dashboard'                 => ['controller' => 'HrmV2\DashboardController', 'method' => 'index'],
    'hrm-v2/hr-intern-dashboard'       => ['controller' => 'HrmV2\DashboardController', 'method' => 'internDashboard'],
    'hrm-v2/employee-dashboard'        => ['controller' => 'HrmV2\DashboardController', 'method' => 'employeeDashboard'],
    'hrm-v2/api/dashboard-attendance'  => ['controller' => 'HrmV2\DashboardController', 'method' => 'attendanceDataApi'],
    'hrm-v2/executive-reports'         => ['controller' => 'HrmV2\DashboardController', 'method' => 'executiveReports'],

    // 2. Department Head / Team Leader — My Team Attendance Report
    'hrm-v2/my-team-attendance'        => ['controller' => 'HrmV2\TeamAttendanceController', 'method' => 'index'],
    'hrm-v2/my-team-attendance/export' => ['controller' => 'HrmV2\TeamAttendanceController', 'method' => 'exportCsv'],

    // 3. Organization & Policy Masters (Tabbed)
    'hrm-v2/masters'                   => ['controller' => 'HrmV2\MasterController', 'method' => 'index'],
    'hrm-v2/masters/save'              => ['controller' => 'HrmV2\MasterController', 'method' => 'save'],
    'hrm-v2/masters/delete'            => ['controller' => 'HrmV2\MasterController', 'method' => 'delete'],

    // 4. Full Employee System (Directory, Smart 10-Digit ID, Approver Chain, Create/Edit/Profile)
    'hrm-v2/employees'                 => ['controller' => 'HrmV2\EmployeeController', 'method' => 'index'],
    'hrm-v2/employees/create'          => ['controller' => 'HrmV2\EmployeeController', 'method' => 'form'],
    'hrm-v2/employees/edit/(\d+)'      => ['controller' => 'HrmV2\EmployeeController', 'method' => 'form'],
    'hrm-v2/employees/view/(\d+)'      => ['controller' => 'HrmV2\EmployeeController', 'method' => 'show'],
    'hrm-v2/employees/save'            => ['controller' => 'HrmV2\EmployeeController', 'method' => 'save'],
    'hrm-v2/employees/approvers/save'  => ['controller' => 'HrmV2\EmployeeController', 'method' => 'saveApprovers'],
    'hrm-v2/employees/preview-id'      => ['controller' => 'HrmV2\EmployeeController', 'method' => 'previewSmartId'],
    'hrm-v2/my-profile'                => ['controller' => 'HrmV2\EmployeeController', 'method' => 'myProfile'],
    'hrm-v2/my-profile/update'         => ['controller' => 'HrmV2\EmployeeController', 'method' => 'updateMyProfile'],
    'hrm-v2/my-profile/update-photo'   => ['controller' => 'HrmV2\EmployeeController', 'method' => 'updateMyPhoto'],
    'hrm-v2/my-profile/password'       => ['controller' => 'HrmV2\EmployeeController', 'method' => 'updateMyPassword'],
    'hrm-v2/my-work'                   => ['controller' => 'MyWorkController', 'method' => 'hrmV2Index'],

    // 5. Biometric Devices, Attendance Master, Leaves & Self-Service
    'hrm-v2/attendance'                => ['controller' => 'HrmV2\AttendanceController', 'method' => 'index'],
    'hrm-v2/attendance/export-csv'     => ['controller' => 'HrmV2\AttendanceController', 'method' => 'exportMasterCsv'],
    'hrm-v2/attendance/process-roster' => ['controller' => 'HrmV2\AttendanceController', 'method' => 'processRoster'],
    'hrm-v2/attendance/hr-manual-entry'=> ['controller' => 'HrmV2\AttendanceController', 'method' => 'hrManualEntry'],
    'hrm-v2/attendance/device/save'    => ['controller' => 'HrmV2\AttendanceController', 'method' => 'saveDevice'],
    'hrm-v2/attendance/device/delete'  => ['controller' => 'HrmV2\AttendanceController', 'method' => 'deleteDevice'],
    'hrm-v2/attendance/manual-action'  => ['controller' => 'HrmV2\AttendanceController', 'method' => 'handleManualRequest'],
    'hrm-v2/attendance/leave-action'   => ['controller' => 'HrmV2\AttendanceController', 'method' => 'handleLeaveAction'],
    'hrm-v2/attendance/late-action'    => ['controller' => 'HrmV2\AttendanceController', 'method' => 'handleLateAction'],
    'hrm-v2/attendance/balance-init'   => ['controller' => 'HrmV2\AttendanceController', 'method' => 'initBalances'],
    'hrm-v2/attendance/balance-save'   => ['controller' => 'HrmV2\AttendanceController', 'method' => 'saveEmployeeBalance'],
    'hrm-v2/self-service'                 => ['controller' => 'HrmV2\AttendanceController', 'method' => 'selfService'],
    'hrm-v2/self-service/gps-punch'       => ['controller' => 'HrmV2\AttendanceController', 'method' => 'storeGpsPunch'],
    'hrm-v2/self-service/simulate-device' => ['controller' => 'HrmV2\AttendanceController', 'method' => 'simulateDevicePunch'],
    'hrm-v2/self-service/export-csv'      => ['controller' => 'HrmV2\AttendanceController', 'method' => 'exportSelfCsv'],
    'hrm-v2/self-service/leave-apply'     => ['controller' => 'HrmV2\AttendanceController', 'method' => 'applyLeave'],
    'hrm-v2/self-service/late-apply'   => ['controller' => 'HrmV2\AttendanceController', 'method' => 'applyLate'],
    'hrm-v2/self-service/manual-apply' => ['controller' => 'HrmV2\AttendanceController', 'method' => 'applyManual'],
    'api/hrm-v2/biometric/push'        => ['controller' => 'HrmV2\AttendanceController', 'method' => 'biometricPushApi'],

    // 6. Payroll Workplace, My Payslips, Advance Salary & Meal Management
    'hrm-v2/payroll'                      => ['controller' => 'PayrollController', 'method' => 'hrmV2Workspace'],
    'hrm-v2/payroll/sync-db-attendance'   => ['controller' => 'PayrollController', 'method' => 'apiSyncProjectAttendanceFromLocalDb'],
    'hrm-v2/payroll/records'              => ['controller' => 'HrmV2\PayrollController', 'method' => 'index'],
    'hrm-v2/payroll/project/save'         => ['controller' => 'HrmV2\PayrollController', 'method' => 'saveProject'],
    'hrm-v2/payroll/stage-action'      => ['controller' => 'HrmV2\PayrollController', 'method' => 'stageAction'],
    'hrm-v2/payroll/payslip/(\d+)'     => ['controller' => 'HrmV2\PayrollController', 'method' => 'viewPayslip'],
    'hrm-v2/my-payslips'               => ['controller' => 'HrmV2\PayrollController', 'method' => 'myPayslips'],
    'hrm-v2/advance-salary'            => ['controller' => 'HrmV2\PayrollController', 'method' => 'advanceSalary'],
    'hrm-v2/advance-salary/apply'      => ['controller' => 'HrmV2\PayrollController', 'method' => 'applyAdvance'],
    'hrm-v2/advance-salary/action'     => ['controller' => 'HrmV2\PayrollController', 'method' => 'advanceAction'],
    'hrm-v2/meals'                     => ['controller' => 'HrmV2\PayrollController', 'method' => 'meals'],
    'hrm-v2/my-meals'                  => ['controller' => 'HrmV2\PayrollController', 'method' => 'myMeals'],
    'hrm-v2/meals/opt-out'             => ['controller' => 'HrmV2\PayrollController', 'method' => 'toggleMealOptOut'],
    'hrm-v2/meals/toggle-all-time'     => ['controller' => 'HrmV2\PayrollController', 'method' => 'toggleAllTimeMeal'],
    'hrm-v2/meals/toggle-daily'        => ['controller' => 'HrmV2\PayrollController', 'method' => 'toggleDailyMeal'],
    'hrm-v2/meals/switch-branch'       => ['controller' => 'HrmV2\PayrollController', 'method' => 'switchMealBranch'],
    'hrm-v2/meals/update-cell'         => ['controller' => 'HrmV2\PayrollController', 'method' => 'updateMealCell'],
    'hrm-v2/meals/sync-attendance'     => ['controller' => 'HrmV2\PayrollController', 'method' => 'syncMealsFromAttendance'],
    'hrm-v2/meals/export-csv'          => ['controller' => 'HrmV2\PayrollController', 'method' => 'exportMealsCsv'],
    'hrm-v2/meals/guest/save'          => ['controller' => 'HrmV2\PayrollController', 'method' => 'saveGuestMeal'],

    // 7. Talent Lifecycle: Manpower Requisition, ATS, Upcoming Joining & Offer Letters
    'hrm-v2/recruitment'               => ['controller' => 'HrmV2\TalentController', 'method' => 'index'],
    'hrm-v2/recruitment/req/save'      => ['controller' => 'HrmV2\TalentController', 'method' => 'saveRequisition'],
    'hrm-v2/recruitment/req/action'    => ['controller' => 'HrmV2\TalentController', 'method' => 'requisitionAction'],
    'hrm-v2/recruitment/job/save'      => ['controller' => 'HrmV2\TalentController', 'method' => 'saveJob'],
    'hrm-v2/recruitment/candidate/save'=> ['controller' => 'HrmV2\TalentController', 'method' => 'saveCandidate'],
    'hrm-v2/recruitment/joining/save'  => ['controller' => 'HrmV2\TalentController', 'method' => 'saveJoining'],
    'hrm-v2/recruitment/offer/save'    => ['controller' => 'HrmV2\TalentController', 'method' => 'saveOfferLetter'],
    'hrm-v2/recruitment/offer/(\d+)'   => ['controller' => 'HrmV2\TalentController', 'method' => 'printOfferLetter'],
    'hrm-v2/recruitment/onboard/(\d+)' => ['controller' => 'HrmV2\TalentController', 'method' => 'onboardJoining'],

    // 8. Increment & Promotion Appraisal System
    'hrm-v2/appraisals'                => ['controller' => 'HrmV2\LifecycleController', 'method' => 'appraisals'],
    'hrm-v2/appraisals/save'           => ['controller' => 'HrmV2\LifecycleController', 'method' => 'saveAppraisal'],
    'hrm-v2/appraisals/action'         => ['controller' => 'HrmV2\LifecycleController', 'method' => 'appraisalAction'],
    'hrm-v2/appraisals/criteria/save'  => ['controller' => 'HrmV2\LifecycleController', 'method' => 'saveCriteria'],

    // 9. Offboarding, Clearance Checklist, Exit Interview & Final Settlement
    'hrm-v2/offboarding'               => ['controller' => 'HrmV2\LifecycleController', 'method' => 'offboarding'],
    'hrm-v2/offboarding/save'          => ['controller' => 'HrmV2\LifecycleController', 'method' => 'saveOffboarding'],
    'hrm-v2/offboarding/clearance'     => ['controller' => 'HrmV2\LifecycleController', 'method' => 'updateClearance'],
    'hrm-v2/offboarding/action'        => ['controller' => 'HrmV2\LifecycleController', 'method' => 'offboardingAction'],
    'hrm-v2/offboarding/settlement/(\d+)' => ['controller' => 'HrmV2\LifecycleController', 'method' => 'printSettlement'],

    // 10. Official Letters & Digital HR Signatures
    'hrm-v2/letters'                   => ['controller' => 'HrmV2\SupportController', 'method' => 'letters'],
    'hrm-v2/letters/save'              => ['controller' => 'HrmV2\SupportController', 'method' => 'saveLetter'],
    'hrm-v2/letters/template/save'     => ['controller' => 'HrmV2\SupportController', 'method' => 'saveTemplate'],
    'hrm-v2/letters/signature/save'    => ['controller' => 'HrmV2\SupportController', 'method' => 'saveSignature'],
    'hrm-v2/letters/print/(\d+)'       => ['controller' => 'HrmV2\SupportController', 'method' => 'printLetter'],

    // 11. HR Help Desk (Ticketing + 5-Star Feedback) & Centralized HR Approval Hub
    'hrm-v2/helpdesk'                  => ['controller' => 'HrmV2\SupportController', 'method' => 'helpdesk'],
    'hrm-v2/helpdesk/create'           => ['controller' => 'HrmV2\SupportController', 'method' => 'createTicket'],
    'hrm-v2/helpdesk/reply'            => ['controller' => 'HrmV2\SupportController', 'method' => 'replyTicket'],
    'hrm-v2/helpdesk/status'           => ['controller' => 'HrmV2\SupportController', 'method' => 'updateTicketStatus'],
    'hrm-v2/helpdesk/feedback'         => ['controller' => 'HrmV2\SupportController', 'method' => 'submitFeedback'],
    'hrm-v2/approvals'                 => ['controller' => 'HrmV2\SupportController', 'method' => 'approvalHub'],
];
