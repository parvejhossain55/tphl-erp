<?php
/**
 * TPHL-ERP (V1) — HRM V2 Non-Breaking Additive Database Migration & RBAC Seeder
 * Safe to run multiple times (idempotent). Never drops or alters existing columns.
 */
mysqli_report(MYSQLI_REPORT_OFF);

$root = dirname(__DIR__, 2);
$config = require $root . '/app/config/config.php';
$db = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
if ($db->connect_error) {
    fwrite(STDERR, "DB connection failed: " . $db->connect_error . "\n");
    exit(1);
}
$db->set_charset('utf8mb4');
$dbName = $config['db_name'];

function hrmV2AddColumn(mysqli $db, string $dbName, string $table, string $column, string $definition): void
{
    $stmt = $db->prepare(
        "SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $stmt->bind_param('sss', $dbName, $table, $column);
    $stmt->execute();
    $cnt = (int) ($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
    $stmt->close();

    if ($cnt === 0) {
        $sql = "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}";
        if ($db->query($sql)) {
            echo "[+] Added {$table}.{$column}\n";
        } else {
            echo "[!] Failed {$table}.{$column}: {$db->error}\n";
        }
    }
}

echo "=== 1. Adding Non-Breaking Columns to Existing V1 Tables ===\n";

$columnMap = [
    'employees' => [
        'sub_department_id'   => 'INT NULL',
        'leave_policy_id'     => 'INT NULL',
        'dept_head_user_id'   => 'INT NULL',
        'hr_approver_user_id' => 'INT NULL',
        'smart_employee_code' => 'VARCHAR(32) NULL',
    ],
    'office_branches' => [
        'branch_code'       => 'VARCHAR(20) NULL',
        'address'           => 'VARCHAR(255) NULL',
        'latitude'          => 'DECIMAL(10,7) NULL',
        'longitude'         => 'DECIMAL(10,7) NULL',
        'geofence_radius_m' => 'INT NOT NULL DEFAULT 200',
        'require_geofence'  => 'TINYINT(1) NOT NULL DEFAULT 0',
        'biometric_ip'      => 'VARCHAR(64) NULL',
    ],
    'departments' => [
        'parent_id' => 'INT NULL',
        'dept_code' => 'VARCHAR(20) NULL',
    ],
    'designations' => [
        'status' => "VARCHAR(20) NOT NULL DEFAULT 'Active'",
    ],
    'shifts' => [
        'default_weekly_off' => "VARCHAR(30) NOT NULL DEFAULT 'Friday'",
    ],
    'leave_types' => [
        'code'                => 'VARCHAR(20) NULL',
        'carry_forward'       => 'TINYINT(1) NOT NULL DEFAULT 0',
        'max_carry_days'      => 'INT NOT NULL DEFAULT 0',
        'allow_half_day'      => 'TINYINT(1) NOT NULL DEFAULT 1',
        'requires_attachment' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'min_service_days'    => 'INT NOT NULL DEFAULT 0',
        'applicable_gender'   => "VARCHAR(20) NOT NULL DEFAULT 'All'",
        'is_duty_leave'       => 'TINYINT(1) NOT NULL DEFAULT 0',
    ],
    'leave_policies' => [
        'lwp_max_days' => 'INT NOT NULL DEFAULT 30',
    ],
    'employee_leaves' => [
        'day_type'                 => "VARCHAR(20) NOT NULL DEFAULT 'full'",
        'half_day_slot'            => 'VARCHAR(20) NULL',
        'attachment_path'          => 'VARCHAR(255) NULL',
        'supervisor_by'            => 'INT NULL',
        'supervisor_name_snapshot' => 'VARCHAR(150) NULL',
        'hr_name_snapshot'         => 'VARCHAR(150) NULL',
    ],
    'employee_leave_balances' => [
        'leave_year'     => 'INT NULL',
        'allocated_days' => 'DECIMAL(6,2) NULL',
        'used_days'      => 'DECIMAL(6,2) NOT NULL DEFAULT 0.00',
    ],
    'emp_late_approvals' => [
        'supervisor_by'            => 'INT NULL',
        'supervisor_name_snapshot' => 'VARCHAR(150) NULL',
        'hr_name_snapshot'         => 'VARCHAR(150) NULL',
    ],
    'payroll_projects' => [
        'cycle_type'            => "VARCHAR(30) NOT NULL DEFAULT 'monthly'",
        'total_cycle_days'      => 'INT NOT NULL DEFAULT 30',
        'status'                => "VARCHAR(30) NOT NULL DEFAULT 'Draft'",
        'total_disbursed_gross' => 'DECIMAL(14,2) NOT NULL DEFAULT 0.00',
        'total_disbursed_net'   => 'DECIMAL(14,2) NOT NULL DEFAULT 0.00',
        'locked_at'             => 'DATETIME NULL',
        'meta_data'             => 'LONGTEXT NULL',
    ],
    'payslips' => [
        'payslip_no'     => 'VARCHAR(50) NULL',
        'payslip_status' => "VARCHAR(30) NOT NULL DEFAULT 'Draft'",
        'generated_by'   => 'INT NULL',
        'generated_at'   => 'DATETIME NULL',
        'submitted_by'   => 'INT NULL',
        'submitted_at'   => 'DATETIME NULL',
        'meta_data'      => 'LONGTEXT NULL',
    ],
    'advance_salaries' => [
        'installment_amount'      => 'DECIMAL(12,2) NULL',
        'remaining_balance'       => 'DECIMAL(12,2) NULL',
        'hr_status'               => "VARCHAR(20) NOT NULL DEFAULT 'Pending'",
        'hr_by'                   => 'INT NULL',
        'hr_name_snapshot'        => 'VARCHAR(150) NULL',
        'hr_at'                   => 'DATETIME NULL',
        'mgmt_status'             => "VARCHAR(20) NOT NULL DEFAULT 'Pending'",
        'mgmt_by'                 => 'INT NULL',
        'mgmt_name_snapshot'      => 'VARCHAR(150) NULL',
        'mgmt_at'                 => 'DATETIME NULL',
        'disbursed_by'            => 'INT NULL',
        'disbursed_name_snapshot' => 'VARCHAR(150) NULL',
        'disbursed_at'            => 'DATETIME NULL',
        'remarks'                 => 'TEXT NULL',
    ],
    'ats_candidates' => [
        'requisition_id'  => 'INT NULL',
        'stage'           => "VARCHAR(50) NOT NULL DEFAULT 'Applied'",
        'rating'          => 'TINYINT NULL',
        'offer_letter_id' => 'INT NULL',
    ],
    'manpower_requisitions' => [
        'converted_job_id'       => 'INT NULL',
        'approver_name_snapshot' => 'VARCHAR(150) NULL',
    ],
];

foreach ($columnMap as $table => $cols) {
    foreach ($cols as $col => $def) {
        hrmV2AddColumn($db, $dbName, $table, $col, $def);
    }
}

echo "\n=== 2. Creating Brand-New HRM V2 Tables ===\n";

$tables = [
    "CREATE TABLE IF NOT EXISTS `hrm_biometric_devices` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `device_name` VARCHAR(120) NOT NULL,
        `serial_number` VARCHAR(80) NOT NULL UNIQUE,
        `device_type` VARCHAR(40) NOT NULL DEFAULT 'ZKTeco',
        `ip_address` VARCHAR(64) NULL,
        `port` INT NOT NULL DEFAULT 4370,
        `office_branch_id` INT NULL,
        `push_token` VARCHAR(120) NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
        `last_sync_at` DATETIME NULL,
        `created_by` INT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_attendance_punch_logs` (
        `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
        `employee_id` INT NOT NULL,
        `device_id` INT NULL,
        `punch_time` DATETIME NOT NULL,
        `punch_date` DATE NOT NULL,
        `punch_type` VARCHAR(20) NOT NULL DEFAULT 'CHECK_IN',
        `source` VARCHAR(30) NOT NULL DEFAULT 'GPS_WEB',
        `latitude` DECIMAL(10,7) NULL,
        `longitude` DECIMAL(10,7) NULL,
        `location_label` VARCHAR(255) NULL,
        `is_geofence_valid` TINYINT(1) NOT NULL DEFAULT 1,
        `remarks` VARCHAR(255) NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_emp_date` (`employee_id`, `punch_date`),
        INDEX `idx_punch_date` (`punch_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_manual_attendance_requests` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `employee_id` INT NOT NULL,
        `attendance_date` DATE NOT NULL,
        `requested_in_time` TIME NULL,
        `requested_out_time` TIME NULL,
        `request_type` VARCHAR(40) NOT NULL DEFAULT 'Missed Punch',
        `reason` TEXT NOT NULL,
        `reporting_user_id` INT NULL,
        `supervisor_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `supervisor_by` INT NULL,
        `supervisor_name_snapshot` VARCHAR(150) NULL,
        `supervisor_at` DATETIME NULL,
        `supervisor_remarks` VARCHAR(255) NULL,
        `hr_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `hr_by` INT NULL,
        `hr_name_snapshot` VARCHAR(150) NULL,
        `hr_at` DATETIME NULL,
        `hr_remarks` VARCHAR(255) NULL,
        `final_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_emp_date` (`employee_id`, `attendance_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_employee_approvers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `employee_id` INT NOT NULL,
        `step_order` TINYINT NOT NULL DEFAULT 1,
        `approver_role_label` VARCHAR(60) NOT NULL DEFAULT 'Department Head',
        `approver_user_id` INT NOT NULL,
        `approver_name_snapshot` VARCHAR(150) NULL,
        `module_scope` VARCHAR(40) NOT NULL DEFAULT 'ALL',
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_emp_step` (`employee_id`, `step_order`),
        INDEX `idx_approver` (`approver_user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_upcoming_joinings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `candidate_id` INT NULL,
        `full_name` VARCHAR(150) NOT NULL,
        `phone` VARCHAR(40) NULL,
        `email` VARCHAR(150) NULL,
        `department_id` INT NULL,
        `designation_id` INT NULL,
        `office_branch_id` INT NULL,
        `shift_id` INT NULL,
        `expected_joining_date` DATE NOT NULL,
        `offered_gross_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `employment_type` VARCHAR(40) NOT NULL DEFAULT 'Permanent',
        `status` VARCHAR(30) NOT NULL DEFAULT 'Pending Offer',
        `converted_employee_id` INT NULL,
        `remarks` TEXT NULL,
        `created_by` INT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_offer_letters` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `joining_id` INT NOT NULL,
        `ref_number` VARCHAR(60) NOT NULL,
        `offer_date` DATE NOT NULL,
        `joining_date` DATE NOT NULL,
        `subject` VARCHAR(200) NOT NULL,
        `body_html` LONGTEXT NOT NULL,
        `offered_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `signatory_name` VARCHAR(120) NULL,
        `signatory_title` VARCHAR(120) NULL,
        `status` VARCHAR(30) NOT NULL DEFAULT 'Draft',
        `created_by` INT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_joining` (`joining_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_evaluation_criteria` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(150) NOT NULL,
        `category` VARCHAR(60) NOT NULL DEFAULT 'Performance',
        `max_score` INT NOT NULL DEFAULT 10,
        `weight_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `sort_order` INT NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_increment_promotions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `employee_id` INT NOT NULL,
        `review_cycle` VARCHAR(60) NOT NULL,
        `action_type` VARCHAR(40) NOT NULL DEFAULT 'Increment',
        `current_designation_id` INT NULL,
        `proposed_designation_id` INT NULL,
        `current_gross_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `increment_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `proposed_gross_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `effective_date` DATE NOT NULL,
        `total_score` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
        `max_possible_score` DECIMAL(6,2) NOT NULL DEFAULT 60.00,
        `justification` TEXT NULL,
        `supervisor_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `supervisor_by` INT NULL,
        `supervisor_name_snapshot` VARCHAR(150) NULL,
        `supervisor_at` DATETIME NULL,
        `hr_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `hr_by` INT NULL,
        `hr_name_snapshot` VARCHAR(150) NULL,
        `hr_at` DATETIME NULL,
        `mgmt_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `mgmt_by` INT NULL,
        `mgmt_name_snapshot` VARCHAR(150) NULL,
        `mgmt_at` DATETIME NULL,
        `final_status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
        `applied_to_profile` TINYINT(1) NOT NULL DEFAULT 0,
        `applied_at` DATETIME NULL,
        `created_by` INT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_emp` (`employee_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_increment_promotion_scores` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `appraisal_id` INT NOT NULL,
        `criteria_id` INT NOT NULL,
        `score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        `remarks` VARCHAR(255) NULL,
        INDEX `idx_appraisal` (`appraisal_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_increment_promotion_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `appraisal_id` INT NOT NULL,
        `stage` VARCHAR(40) NOT NULL,
        `action` VARCHAR(30) NOT NULL,
        `actor_user_id` INT NULL,
        `actor_name_snapshot` VARCHAR(150) NULL,
        `remarks` TEXT NULL,
        `acted_at` DATETIME NOT NULL,
        INDEX `idx_appraisal` (`appraisal_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_offboardings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `employee_id` INT NOT NULL,
        `separation_type` VARCHAR(40) NOT NULL DEFAULT 'Resignation',
        `notice_date` DATE NOT NULL,
        `last_working_day` DATE NOT NULL,
        `reason` TEXT NULL,
        `hr_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `hr_by` INT NULL,
        `hr_name_snapshot` VARCHAR(150) NULL,
        `hr_at` DATETIME NULL,
        `mgmt_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `mgmt_by` INT NULL,
        `mgmt_name_snapshot` VARCHAR(150) NULL,
        `mgmt_at` DATETIME NULL,
        `clearance_status` VARCHAR(30) NOT NULL DEFAULT 'In Progress',
        `settlement_gross_due` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `settlement_deductions` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `settlement_net_payable` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `settlement_notes` TEXT NULL,
        `final_status` VARCHAR(30) NOT NULL DEFAULT 'Initiated',
        `deactivated_at` DATETIME NULL,
        `created_by` INT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_emp` (`employee_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_offboarding_checklist_templates` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `department_label` VARCHAR(80) NOT NULL,
        `item_title` VARCHAR(160) NOT NULL,
        `is_mandatory` TINYINT(1) NOT NULL DEFAULT 1,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `sort_order` INT NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_offboarding_clearances` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `offboarding_id` INT NOT NULL,
        `department_label` VARCHAR(80) NOT NULL,
        `item_title` VARCHAR(160) NOT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `dues_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `cleared_by` INT NULL,
        `cleared_name_snapshot` VARCHAR(150) NULL,
        `cleared_at` DATETIME NULL,
        `remarks` VARCHAR(255) NULL,
        INDEX `idx_offboarding` (`offboarding_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_exit_interview_questions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `question_text` VARCHAR(255) NOT NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `sort_order` INT NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_offboarding_exit_answers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `offboarding_id` INT NOT NULL,
        `question_id` INT NOT NULL,
        `answer_text` TEXT NULL,
        `rating` TINYINT NULL,
        INDEX `idx_offboarding` (`offboarding_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_offboarding_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `offboarding_id` INT NOT NULL,
        `stage` VARCHAR(40) NOT NULL,
        `action` VARCHAR(40) NOT NULL,
        `actor_user_id` INT NULL,
        `actor_name_snapshot` VARCHAR(150) NULL,
        `remarks` TEXT NULL,
        `acted_at` DATETIME NOT NULL,
        INDEX `idx_offboarding` (`offboarding_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_helpdesk_tickets` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `ticket_no` VARCHAR(40) NOT NULL UNIQUE,
        `employee_id` INT NOT NULL,
        `user_id` INT NOT NULL,
        `category` VARCHAR(60) NOT NULL DEFAULT 'General HR',
        `priority` VARCHAR(20) NOT NULL DEFAULT 'Normal',
        `subject` VARCHAR(200) NOT NULL,
        `description` TEXT NOT NULL,
        `status` VARCHAR(30) NOT NULL DEFAULT 'Open',
        `assigned_to` INT NULL,
        `assigned_name_snapshot` VARCHAR(150) NULL,
        `resolved_by` INT NULL,
        `resolved_name_snapshot` VARCHAR(150) NULL,
        `resolved_at` DATETIME NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_emp` (`employee_id`),
        INDEX `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_helpdesk_messages` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `ticket_id` INT NOT NULL,
        `sender_user_id` INT NOT NULL,
        `sender_name_snapshot` VARCHAR(150) NULL,
        `is_hr_reply` TINYINT(1) NOT NULL DEFAULT 0,
        `message` TEXT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_ticket` (`ticket_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_helpdesk_feedbacks` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `ticket_id` INT NOT NULL UNIQUE,
        `employee_id` INT NOT NULL,
        `rating` TINYINT NOT NULL,
        `comment` TEXT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_employee_id_sequences` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `prefix_key` VARCHAR(32) NOT NULL UNIQUE,
        `last_sequence` INT NOT NULL DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `hrm_employee_id_audit_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `employee_id` INT NOT NULL,
        `generated_code` VARCHAR(32) NOT NULL,
        `branch_code` VARCHAR(10) NULL,
        `dept_code` VARCHAR(10) NULL,
        `joining_year` VARCHAR(4) NULL,
        `created_by` INT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

foreach ($tables as $sql) {
    if (!$db->query($sql)) {
        echo "[!] Table error: {$db->error}\n";
    }
}
echo "[+] All 21 HRM V2 tables verified/created.\n";

echo "\n=== 3. Seeding Default Appraisal Criteria, Clearance Templates & Exit Questions ===\n";

$cnt = (int) $db->query("SELECT COUNT(*) c FROM hrm_evaluation_criteria")->fetch_assoc()['c'];
if ($cnt === 0) {
    $criteria = [
        ['Job Knowledge & Technical Quality', 'Core', 10, 20, 1],
        ['Target Achievement & Output Delivery', 'Performance', 10, 25, 2],
        ['Attendance, Punctuality & Discipline', 'Discipline', 10, 15, 3],
        ['Teamwork & Cross-Department Collaboration', 'Behavior', 10, 15, 4],
        ['Initiative, Ownership & Problem Solving', 'Leadership', 10, 15, 5],
        ['Communication & Client / Stakeholder Focus', 'Communication', 10, 10, 6],
    ];
    $stmt = $db->prepare("INSERT INTO hrm_evaluation_criteria (title, category, max_score, weight_percent, is_active, sort_order) VALUES (?, ?, ?, ?, 1, ?)");
    foreach ($criteria as $row) {
        $stmt->bind_param('ssidi', $row[0], $row[1], $row[2], $row[3], $row[4]);
        $stmt->execute();
    }
    $stmt->close();
    echo "[+] Seeded 6 default evaluation criteria.\n";
}

$cnt = (int) $db->query("SELECT COUNT(*) c FROM hrm_offboarding_checklist_templates")->fetch_assoc()['c'];
if ($cnt === 0) {
    $templates = [
        ['IT & Systems', 'Laptop, Email Account, ERP & Biometric Access Revocation', 1, 1],
        ['Department Head', 'Work Handover, Project Files & Client Transition Sign-Off', 1, 2],
        ['Accounts & Finance', 'Advance Salary, IOU, Petty Cash & Dues Verification', 1, 3],
        ['Admin & Operations', 'Office Keys, Access Card, SIM Card & Company Assets Return', 1, 4],
        ['Human Resources', 'ID Card Return, Exit Interview & Service Letter Confirmation', 1, 5],
    ];
    $stmt = $db->prepare("INSERT INTO hrm_offboarding_checklist_templates (department_label, item_title, is_mandatory, is_active, sort_order) VALUES (?, ?, ?, 1, ?)");
    foreach ($templates as $row) {
        $stmt->bind_param('ssii', $row[0], $row[1], $row[2], $row[3]);
        $stmt->execute();
    }
    $stmt->close();
    echo "[+] Seeded 5 default offboarding clearance templates.\n";
}

$cnt = (int) $db->query("SELECT COUNT(*) c FROM hrm_exit_interview_questions")->fetch_assoc()['c'];
if ($cnt === 0) {
    $questions = [
        ['What was the primary reason for leaving the organization?', 1],
        ['How satisfied were you with your role, workload, and career growth?', 2],
        ['How would you rate support and communication from your supervisor?', 3],
        ['Were compensation, benefits, and workplace facilities fair and clear?', 4],
        ['What improvements would you suggest for the company or your department?', 5],
    ];
    $stmt = $db->prepare("INSERT INTO hrm_exit_interview_questions (question_text, is_active, sort_order) VALUES (?, 1, ?)");
    foreach ($questions as $row) {
        $stmt->bind_param('si', $row[0], $row[1]);
        $stmt->execute();
    }
    $stmt->close();
    echo "[+] Seeded 5 default exit interview questions.\n";
}

echo "\n=== 4. Seeding HR Intern Role & Granular HRM V2 Permissions in Existing V1 RBAC ===\n";

$res = $db->query("SELECT id FROM roles WHERE LOWER(TRIM(name)) = 'hr intern' LIMIT 1");
if ($res && $res->num_rows > 0) {
    $hrInternRoleId = (int) $res->fetch_assoc()['id'];
    echo "[=] Role 'HR Intern' already exists (ID={$hrInternRoleId}).\n";
} else {
    $db->query("INSERT INTO roles (name, created_by, created_at, updated_at) VALUES ('HR Intern', 1, NOW(), NOW())");
    $hrInternRoleId = (int) $db->insert_id;
    echo "[+] Created Role 'HR Intern' (ID={$hrInternRoleId}).\n";
}

$hrmV2Permissions = [
    'HRM V2: HR Dashboard',
    'HRM V2: HR Intern Dashboard',
    'HRM V2: My Team Attendance',
    'HRM V2: Masters Manage',
    'HRM V2: Employee View',
    'HRM V2: Employee Manage',
    'HRM V2: Salary Confidential View',
    'HRM V2: Attendance Manage',
    'HRM V2: Biometric Devices',
    'HRM V2: Leave & Late Approve',
    'HRM V2: Self Service',
    'HRM V2: Payroll Manage',
    'HRM V2: Payroll Approve',
    'HRM V2: Payroll Disburse',
    'HRM V2: My Payslips',
    'HRM V2: Advance Salary Manage',
    'HRM V2: Meal Manage',
    'HRM V2: Manpower Requisition',
    'HRM V2: ATS Manage',
    'HRM V2: Upcoming Joining & Offer',
    'HRM V2: Increment & Promotion',
    'HRM V2: Offboarding & Clearance',
    'HRM V2: Letters & Signatures',
    'HRM V2: Help Desk Admin',
    'HRM V2: Help Desk Employee',
    'HRM V2: HR Approval Hub',
    'HRM V2: Executive Reports',
];

$permIds = [];
foreach ($hrmV2Permissions as $pName) {
    $stmt = $db->prepare("SELECT id FROM permissions WHERE LOWER(TRIM(name)) = LOWER(?) LIMIT 1");
    $stmt->bind_param('s', $pName);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $permIds[$pName] = (int) $row['id'];
    } else {
        $ins = $db->prepare("INSERT INTO permissions (name, status, created_by, created_at, updated_at) VALUES (?, 1, 1, NOW(), NOW())");
        $ins->bind_param('s', $pName);
        $ins->execute();
        $permIds[$pName] = (int) $ins->insert_id;
        $ins->close();
        echo "[+] Seeded permission: {$pName} (ID={$permIds[$pName]})\n";
    }
}

$grantRolePerms = function (int $roleId, array $names) use ($db, $permIds) {
    foreach ($names as $name) {
        if (!isset($permIds[$name])) continue;
        $pid = $permIds[$name];
        $chk = $db->prepare("SELECT id FROM role_permissions WHERE role_id = ? AND permission_id = ? LIMIT 1");
        $chk->bind_param('ii', $roleId, $pid);
        $chk->execute();
        $exists = $chk->get_result()->num_rows > 0;
        $chk->close();
        if (!$exists) {
            $ins = $db->prepare("INSERT INTO role_permissions (role_id, permission_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
            $ins->bind_param('ii', $roleId, $pid);
            $ins->execute();
            $ins->close();
        }
    }
};

// 1 = Admin, 3 = super Admin -> All permissions
foreach ([1, 3] as $rid) {
    $grantRolePerms($rid, $hrmV2Permissions);
}

// 4 = HR (HR Head) -> Full HR + Confidential Salary + Payroll Manage
$grantRolePerms(4, array_values(array_diff($hrmV2Permissions, ['HRM V2: Payroll Disburse'])));

// 41 = HR Executive -> Operational HR (NO Confidential Salary, NO Payroll Approve/Disburse)
$grantRolePerms(41, [
    'HRM V2: HR Dashboard',
    'HRM V2: My Team Attendance',
    'HRM V2: Masters Manage',
    'HRM V2: Employee View',
    'HRM V2: Employee Manage',
    'HRM V2: Attendance Manage',
    'HRM V2: Biometric Devices',
    'HRM V2: Leave & Late Approve',
    'HRM V2: Self Service',
    'HRM V2: My Payslips',
    'HRM V2: Meal Manage',
    'HRM V2: Manpower Requisition',
    'HRM V2: ATS Manage',
    'HRM V2: Upcoming Joining & Offer',
    'HRM V2: Letters & Signatures',
    'HRM V2: Help Desk Admin',
    'HRM V2: Help Desk Employee',
    'HRM V2: HR Approval Hub',
]);

// HR Intern -> Dedicated Intern Dashboard + Non-Salary Support Only
$grantRolePerms($hrInternRoleId, [
    'HRM V2: HR Intern Dashboard',
    'HRM V2: Employee View',
    'HRM V2: Self Service',
    'HRM V2: My Payslips',
    'HRM V2: ATS Manage',
    'HRM V2: Upcoming Joining & Offer',
    'HRM V2: Help Desk Employee',
]);

// Management (33=Chief Officer, 35=SEAL CEO, 38=Board of Director)
foreach ([33, 35, 38] as $rid) {
    $grantRolePerms($rid, [
        'HRM V2: HR Dashboard',
        'HRM V2: My Team Attendance',
        'HRM V2: Employee View',
        'HRM V2: Salary Confidential View',
        'HRM V2: Payroll Manage',
        'HRM V2: Payroll Approve',
        'HRM V2: Advance Salary Manage',
        'HRM V2: Manpower Requisition',
        'HRM V2: Increment & Promotion',
        'HRM V2: Offboarding & Clearance',
        'HRM V2: HR Approval Hub',
        'HRM V2: Executive Reports',
        'HRM V2: Self Service',
        'HRM V2: My Payslips',
        'HRM V2: Help Desk Employee',
    ]);
}

// Accounts (30=Accounts Head, 6=Accounts, 36=Accounts Executive)
foreach ([30, 6] as $rid) {
    $grantRolePerms($rid, [
        'HRM V2: Payroll Manage',
        'HRM V2: Payroll Disburse',
        'HRM V2: Advance Salary Manage',
        'HRM V2: Self Service',
        'HRM V2: My Payslips',
        'HRM V2: Help Desk Employee',
    ]);
}

// Department Heads & Team Leaders
foreach ([5, 9, 10, 17, 20, 22, 24, 30, 39, 40] as $rid) {
    $grantRolePerms($rid, [
        'HRM V2: My Team Attendance',
        'HRM V2: Manpower Requisition',
        'HRM V2: Increment & Promotion',
        'HRM V2: HR Approval Hub',
        'HRM V2: Self Service',
        'HRM V2: My Payslips',
        'HRM V2: Help Desk Employee',
    ]);
}

// Every active role gets core employee self-service + My Payslips + Help Desk Employee
$allRolesRes = $db->query("SELECT id FROM roles");
while ($r = $allRolesRes->fetch_assoc()) {
    $grantRolePerms((int) $r['id'], [
        'HRM V2: Self Service',
        'HRM V2: My Payslips',
        'HRM V2: Help Desk Employee',
    ]);
}

echo "\n=== HRM V2 Foundation Migration & RBAC Seeding Complete! ===\n";
