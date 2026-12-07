-- =============================================================================
-- TPHL-ERP (V1) — HRM V2 FULL PRODUCTION DEPLOYMENT SQL
-- Target DB: Existing V1 database (e.g. tphl_db)
-- Compatibility: MySQL 5.7 / 8.0 & MariaDB 10.x
-- Safety: 100% Additive & Idempotent (Zero Data Loss, safe to re-run anytime)
--
-- VPS Terminal Usage:
--   mysql -u YOUR_DB_USER -p YOUR_DB_NAME < database/migrations/2026_12_06_hrm_v2_full_live_deploy.sql
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- HELPER PROCEDURE: Safely add columns only if they do not already exist
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS `hrm_v2_add_col_if_missing`;
DELIMITER $$
CREATE PROCEDURE `hrm_v2_add_col_if_missing`(
    IN p_table VARCHAR(128),
    IN p_column VARCHAR(128),
    IN p_definition TEXT
)
BEGIN
    DECLARE v_tbl_exists INT DEFAULT 0;
    DECLARE v_col_exists INT DEFAULT 0;

    SELECT COUNT(*) INTO v_tbl_exists
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table;

    IF v_tbl_exists > 0 THEN
        SELECT COUNT(*) INTO v_col_exists
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column;

        IF v_col_exists = 0 THEN
            SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
            PREPARE stmt FROM @ddl;
            EXECUTE stmt;
            DEALLOCATE PREPARE stmt;
        END IF;
    END IF;
END$$
DELIMITER ;

-- =============================================================================
-- SECTION 1: ADDITIVE NON-BREAKING COLUMNS ON EXISTING V1 TABLES
-- =============================================================================

-- 1.1 employees
CALL hrm_v2_add_col_if_missing('employees', 'sub_department_id',   'INT NULL');
CALL hrm_v2_add_col_if_missing('employees', 'leave_policy_id',     'INT NULL');
CALL hrm_v2_add_col_if_missing('employees', 'dept_head_user_id',   'INT NULL');
CALL hrm_v2_add_col_if_missing('employees', 'hr_approver_user_id', 'INT NULL');
CALL hrm_v2_add_col_if_missing('employees', 'smart_employee_code', 'VARCHAR(32) NULL');

-- 1.2 office_branches (geofence & biometric IP)
CALL hrm_v2_add_col_if_missing('office_branches', 'branch_code',       'VARCHAR(20) NULL');
CALL hrm_v2_add_col_if_missing('office_branches', 'address',           'VARCHAR(255) NULL');
CALL hrm_v2_add_col_if_missing('office_branches', 'latitude',          'DECIMAL(10,7) NULL');
CALL hrm_v2_add_col_if_missing('office_branches', 'longitude',         'DECIMAL(10,7) NULL');
CALL hrm_v2_add_col_if_missing('office_branches', 'geofence_radius_m', 'INT NOT NULL DEFAULT 200');
CALL hrm_v2_add_col_if_missing('office_branches', 'require_geofence',  'TINYINT(1) NOT NULL DEFAULT 0');
CALL hrm_v2_add_col_if_missing('office_branches', 'biometric_ip',      'VARCHAR(64) NULL');

-- 1.3 departments, designations, shifts
CALL hrm_v2_add_col_if_missing('departments',  'parent_id',          'INT NULL');
CALL hrm_v2_add_col_if_missing('departments',  'dept_code',          'VARCHAR(20) NULL');
CALL hrm_v2_add_col_if_missing('designations', 'status',             "VARCHAR(20) NOT NULL DEFAULT 'Active'");
CALL hrm_v2_add_col_if_missing('shifts',       'default_weekly_off', "VARCHAR(30) NOT NULL DEFAULT 'Friday'");

-- 1.4 leave_types & leave_policies
CALL hrm_v2_add_col_if_missing('leave_types', 'code',                'VARCHAR(20) NULL');
CALL hrm_v2_add_col_if_missing('leave_types', 'carry_forward',       'TINYINT(1) NOT NULL DEFAULT 0');
CALL hrm_v2_add_col_if_missing('leave_types', 'max_carry_days',      'INT NOT NULL DEFAULT 0');
CALL hrm_v2_add_col_if_missing('leave_types', 'allow_half_day',      'TINYINT(1) NOT NULL DEFAULT 1');
CALL hrm_v2_add_col_if_missing('leave_types', 'requires_attachment', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL hrm_v2_add_col_if_missing('leave_types', 'min_service_days',    'INT NOT NULL DEFAULT 0');
CALL hrm_v2_add_col_if_missing('leave_types', 'applicable_gender',   "VARCHAR(20) NOT NULL DEFAULT 'All'");
CALL hrm_v2_add_col_if_missing('leave_types', 'is_duty_leave',       'TINYINT(1) NOT NULL DEFAULT 0');
CALL hrm_v2_add_col_if_missing('leave_policies', 'lwp_max_days',     'INT NOT NULL DEFAULT 30');

-- 1.5 employee_leaves, employee_leave_balances & emp_late_approvals
CALL hrm_v2_add_col_if_missing('employee_leaves', 'day_type',                 "VARCHAR(20) NOT NULL DEFAULT 'full'");
CALL hrm_v2_add_col_if_missing('employee_leaves', 'half_day_slot',            'VARCHAR(20) NULL');
CALL hrm_v2_add_col_if_missing('employee_leaves', 'attachment_path',          'VARCHAR(255) NULL');
CALL hrm_v2_add_col_if_missing('employee_leaves', 'supervisor_by',            'INT NULL');
CALL hrm_v2_add_col_if_missing('employee_leaves', 'supervisor_name_snapshot', 'VARCHAR(150) NULL');
CALL hrm_v2_add_col_if_missing('employee_leaves', 'hr_name_snapshot',         'VARCHAR(150) NULL');

CALL hrm_v2_add_col_if_missing('employee_leave_balances', 'leave_year',     'INT NULL');
CALL hrm_v2_add_col_if_missing('employee_leave_balances', 'allocated_days', 'DECIMAL(6,2) NULL');
CALL hrm_v2_add_col_if_missing('employee_leave_balances', 'used_days',      'DECIMAL(6,2) NOT NULL DEFAULT 0.00');

CALL hrm_v2_add_col_if_missing('emp_late_approvals', 'attachment_path',          'VARCHAR(255) NULL');
CALL hrm_v2_add_col_if_missing('emp_late_approvals', 'supervisor_by',            'INT NULL');
CALL hrm_v2_add_col_if_missing('emp_late_approvals', 'supervisor_name_snapshot', 'VARCHAR(150) NULL');
CALL hrm_v2_add_col_if_missing('emp_late_approvals', 'hr_name_snapshot',         'VARCHAR(150) NULL');

-- 1.6 payroll_projects, payslips, advance_salaries & meal_records
CALL hrm_v2_add_col_if_missing('payroll_projects', 'cycle_type',            "VARCHAR(30) NOT NULL DEFAULT 'monthly'");
CALL hrm_v2_add_col_if_missing('payroll_projects', 'total_cycle_days',      'INT NOT NULL DEFAULT 30');
CALL hrm_v2_add_col_if_missing('payroll_projects', 'status',                "VARCHAR(30) NOT NULL DEFAULT 'Draft'");
CALL hrm_v2_add_col_if_missing('payroll_projects', 'total_disbursed_gross', 'DECIMAL(14,2) NOT NULL DEFAULT 0.00');
CALL hrm_v2_add_col_if_missing('payroll_projects', 'total_disbursed_net',   'DECIMAL(14,2) NOT NULL DEFAULT 0.00');
CALL hrm_v2_add_col_if_missing('payroll_projects', 'locked_at',             'DATETIME NULL');
CALL hrm_v2_add_col_if_missing('payroll_projects', 'meta_data',             'LONGTEXT NULL');

CALL hrm_v2_add_col_if_missing('payslips', 'payslip_no',     'VARCHAR(50) NULL');
CALL hrm_v2_add_col_if_missing('payslips', 'payslip_status', "VARCHAR(30) NOT NULL DEFAULT 'Draft'");
CALL hrm_v2_add_col_if_missing('payslips', 'generated_by',   'INT NULL');
CALL hrm_v2_add_col_if_missing('payslips', 'generated_at',   'DATETIME NULL');
CALL hrm_v2_add_col_if_missing('payslips', 'submitted_by',   'INT NULL');
CALL hrm_v2_add_col_if_missing('payslips', 'submitted_at',   'DATETIME NULL');
CALL hrm_v2_add_col_if_missing('payslips', 'meta_data',      'LONGTEXT NULL');

CALL hrm_v2_add_col_if_missing('advance_salaries', 'installment_amount',      'DECIMAL(12,2) NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'remaining_balance',       'DECIMAL(12,2) NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'hr_status',               "VARCHAR(20) NOT NULL DEFAULT 'Pending'");
CALL hrm_v2_add_col_if_missing('advance_salaries', 'hr_by',                   'INT NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'hr_name_snapshot',        'VARCHAR(150) NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'hr_at',                   'DATETIME NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'mgmt_status',             "VARCHAR(20) NOT NULL DEFAULT 'Pending'");
CALL hrm_v2_add_col_if_missing('advance_salaries', 'mgmt_by',                 'INT NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'mgmt_name_snapshot',      'VARCHAR(150) NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'mgmt_at',                 'DATETIME NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'disbursed_by',            'INT NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'disbursed_name_snapshot', 'VARCHAR(150) NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'disbursed_at',            'DATETIME NULL');
CALL hrm_v2_add_col_if_missing('advance_salaries', 'remarks',                 'TEXT NULL');

CALL hrm_v2_add_col_if_missing('meal_records', 'remarks', 'VARCHAR(255) NULL');

-- 1.7 ats_candidates & manpower_requisitions
CALL hrm_v2_add_col_if_missing('ats_candidates', 'requisition_id',  'INT NULL');
CALL hrm_v2_add_col_if_missing('ats_candidates', 'stage',           "VARCHAR(50) NOT NULL DEFAULT 'Applied'");
CALL hrm_v2_add_col_if_missing('ats_candidates', 'rating',          'TINYINT NULL');
CALL hrm_v2_add_col_if_missing('ats_candidates', 'offer_letter_id', 'INT NULL');

CALL hrm_v2_add_col_if_missing('manpower_requisitions', 'converted_job_id',       'INT NULL');
CALL hrm_v2_add_col_if_missing('manpower_requisitions', 'approver_name_snapshot', 'VARCHAR(150) NULL');

-- =============================================================================
-- SECTION 2: 21 NEW HRM V2 TABLES (WITH ALL MOBILE GPS, HELPDESK & ATTACHMENT COLS)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `hrm_biometric_devices` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_attendance_punch_logs` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NOT NULL,
    `device_id` INT NULL,
    `office_branch_id` INT NULL,
    `punch_time` DATETIME NOT NULL,
    `punch_date` DATE NOT NULL,
    `punch_type` VARCHAR(20) NOT NULL DEFAULT 'CHECK_IN',
    `source` VARCHAR(30) NOT NULL DEFAULT 'MOBILE_GPS',
    `latitude` DECIMAL(10,7) NULL,
    `longitude` DECIMAL(10,7) NULL,
    `gps_plus_code` VARCHAR(120) NULL,
    `client_site_name` VARCHAR(200) NULL,
    `location_label` VARCHAR(255) NULL,
    `photo_path` VARCHAR(255) NULL,
    `voice_note_path` VARCHAR(255) NULL,
    `is_geofence_valid` TINYINT(1) NOT NULL DEFAULT 1,
    `remarks` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_emp_date` (`employee_id`, `punch_date`),
    INDEX `idx_punch_date` (`punch_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ensure extra Mobile GPS columns exist if table was already created earlier
CALL hrm_v2_add_col_if_missing('hrm_attendance_punch_logs', 'office_branch_id', 'INT NULL AFTER `device_id`');
CALL hrm_v2_add_col_if_missing('hrm_attendance_punch_logs', 'gps_plus_code',    'VARCHAR(120) NULL AFTER `longitude`');
CALL hrm_v2_add_col_if_missing('hrm_attendance_punch_logs', 'client_site_name', 'VARCHAR(200) NULL AFTER `gps_plus_code`');
CALL hrm_v2_add_col_if_missing('hrm_attendance_punch_logs', 'photo_path',       'VARCHAR(255) NULL AFTER `location_label`');
CALL hrm_v2_add_col_if_missing('hrm_attendance_punch_logs', 'voice_note_path',  'VARCHAR(255) NULL AFTER `photo_path`');

CREATE TABLE IF NOT EXISTS `hrm_manual_attendance_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NOT NULL,
    `attendance_date` DATE NOT NULL,
    `requested_in_time` TIME NULL,
    `requested_out_time` TIME NULL,
    `request_type` VARCHAR(40) NOT NULL DEFAULT 'Missed Punch',
    `reason` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CALL hrm_v2_add_col_if_missing('hrm_manual_attendance_requests', 'attachment_path', 'VARCHAR(255) NULL AFTER `reason`');

CREATE TABLE IF NOT EXISTS `hrm_employee_approvers` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_upcoming_joinings` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_offer_letters` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_evaluation_criteria` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `category` VARCHAR(60) NOT NULL DEFAULT 'Performance',
    `max_score` INT NOT NULL DEFAULT 10,
    `weight_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_increment_promotions` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_increment_promotion_scores` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `appraisal_id` INT NOT NULL,
    `criteria_id` INT NOT NULL,
    `score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `remarks` VARCHAR(255) NULL,
    INDEX `idx_appraisal` (`appraisal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_increment_promotion_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `appraisal_id` INT NOT NULL,
    `stage` VARCHAR(40) NOT NULL,
    `action` VARCHAR(30) NOT NULL,
    `actor_user_id` INT NULL,
    `actor_name_snapshot` VARCHAR(150) NULL,
    `remarks` TEXT NULL,
    `acted_at` DATETIME NOT NULL,
    INDEX `idx_appraisal` (`appraisal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_offboardings` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_offboarding_checklist_templates` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `department_label` VARCHAR(80) NOT NULL,
    `item_title` VARCHAR(160) NOT NULL,
    `is_mandatory` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_offboarding_clearances` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_exit_interview_questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `question_text` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_offboarding_exit_answers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `offboarding_id` INT NOT NULL,
    `question_id` INT NOT NULL,
    `answer_text` TEXT NULL,
    `rating` TINYINT NULL,
    INDEX `idx_offboarding` (`offboarding_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_offboarding_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `offboarding_id` INT NOT NULL,
    `stage` VARCHAR(40) NOT NULL,
    `action` VARCHAR(40) NOT NULL,
    `actor_user_id` INT NULL,
    `actor_name_snapshot` VARCHAR(150) NULL,
    `remarks` TEXT NULL,
    `acted_at` DATETIME NOT NULL,
    INDEX `idx_offboarding` (`offboarding_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_helpdesk_tickets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_no` VARCHAR(40) NOT NULL UNIQUE,
    `employee_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `category` VARCHAR(60) NOT NULL DEFAULT 'General HR',
    `priority` VARCHAR(20) NOT NULL DEFAULT 'Normal',
    `subject` VARCHAR(200) NOT NULL,
    `description` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Submitted',
    `assigned_to` INT NULL,
    `assigned_name_snapshot` VARCHAR(150) NULL,
    `resolved_by` INT NULL,
    `resolved_name_snapshot` VARCHAR(150) NULL,
    `resolved_at` DATETIME NULL,
    `closed_at` DATETIME NULL,
    `last_reply_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_emp` (`employee_id`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CALL hrm_v2_add_col_if_missing('hrm_helpdesk_tickets', 'attachment_path', 'VARCHAR(255) NULL AFTER `description`');
CALL hrm_v2_add_col_if_missing('hrm_helpdesk_tickets', 'closed_at',       'DATETIME NULL AFTER `resolved_at`');
CALL hrm_v2_add_col_if_missing('hrm_helpdesk_tickets', 'last_reply_at',   'DATETIME NULL AFTER `closed_at`');

CREATE TABLE IF NOT EXISTS `hrm_helpdesk_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL,
    `sender_user_id` INT NOT NULL,
    `sender_name_snapshot` VARCHAR(150) NULL,
    `sender_role_snapshot` VARCHAR(60) NULL,
    `is_hr_reply` TINYINT(1) NOT NULL DEFAULT 0,
    `message` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_ticket` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CALL hrm_v2_add_col_if_missing('hrm_helpdesk_messages', 'sender_role_snapshot', 'VARCHAR(60) NULL AFTER `sender_name_snapshot`');
CALL hrm_v2_add_col_if_missing('hrm_helpdesk_messages', 'attachment_path',      'VARCHAR(255) NULL AFTER `message`');

CREATE TABLE IF NOT EXISTS `hrm_helpdesk_feedbacks` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL UNIQUE,
    `employee_id` INT NOT NULL,
    `rating` TINYINT NOT NULL,
    `satisfaction_level` VARCHAR(30) NOT NULL DEFAULT 'satisfied',
    `comment` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CALL hrm_v2_add_col_if_missing('hrm_helpdesk_feedbacks', 'satisfaction_level', "VARCHAR(30) NOT NULL DEFAULT 'satisfied' AFTER `rating`");

CREATE TABLE IF NOT EXISTS `hrm_employee_id_sequences` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `prefix_key` VARCHAR(32) NOT NULL UNIQUE,
    `last_sequence` INT NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrm_employee_id_audit_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NOT NULL,
    `generated_code` VARCHAR(32) NOT NULL,
    `branch_code` VARCHAR(10) NULL,
    `dept_code` VARCHAR(10) NULL,
    `joining_year` VARCHAR(4) NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================================================
-- SECTION 3: DEFAULT SEEDS (ONLY INSERT IF TABLE IS EMPTY)
-- =============================================================================

INSERT INTO `hrm_evaluation_criteria` (`title`, `category`, `max_score`, `weight_percent`, `is_active`, `sort_order`)
SELECT * FROM (
    SELECT 'Job Knowledge & Technical Quality' AS title, 'Core' AS category, 10 AS max_score, 20.00 AS weight_percent, 1 AS is_active, 1 AS sort_order
    UNION ALL SELECT 'Target Achievement & Output Delivery', 'Performance', 10, 25.00, 1, 2
    UNION ALL SELECT 'Attendance, Punctuality & Discipline', 'Discipline', 10, 15.00, 1, 3
    UNION ALL SELECT 'Teamwork & Cross-Department Collaboration', 'Behavior', 10, 15.00, 1, 4
    UNION ALL SELECT 'Initiative, Ownership & Problem Solving', 'Leadership', 10, 15.00, 1, 5
    UNION ALL SELECT 'Communication & Client / Stakeholder Focus', 'Communication', 10, 10.00, 1, 6
) AS seed_c
WHERE NOT EXISTS (SELECT 1 FROM `hrm_evaluation_criteria` LIMIT 1);

INSERT INTO `hrm_offboarding_checklist_templates` (`department_label`, `item_title`, `is_mandatory`, `is_active`, `sort_order`)
SELECT * FROM (
    SELECT 'IT & Systems' AS department_label, 'Laptop, Email Account, ERP & Biometric Access Revocation' AS item_title, 1 AS is_mandatory, 1 AS is_active, 1 AS sort_order
    UNION ALL SELECT 'Department Head', 'Work Handover, Project Files & Client Transition Sign-Off', 1, 1, 2
    UNION ALL SELECT 'Accounts & Finance', 'Advance Salary, IOU, Petty Cash & Dues Verification', 1, 1, 3
    UNION ALL SELECT 'Admin & Operations', 'Office Keys, Access Card, SIM Card & Company Assets Return', 1, 1, 4
    UNION ALL SELECT 'Human Resources', 'ID Card Return, Exit Interview & Service Letter Confirmation', 1, 1, 5
) AS seed_t
WHERE NOT EXISTS (SELECT 1 FROM `hrm_offboarding_checklist_templates` LIMIT 1);

INSERT INTO `hrm_exit_interview_questions` (`question_text`, `is_active`, `sort_order`)
SELECT * FROM (
    SELECT 'What was the primary reason for leaving the organization?' AS question_text, 1 AS is_active, 1 AS sort_order
    UNION ALL SELECT 'How satisfied were you with your role, workload, and career growth?', 1, 2
    UNION ALL SELECT 'How would you rate support and communication from your supervisor?', 1, 3
    UNION ALL SELECT 'Were compensation, benefits, and workplace facilities fair and clear?', 1, 4
    UNION ALL SELECT 'What improvements would you suggest for the company or your department?', 1, 5
) AS seed_q
WHERE NOT EXISTS (SELECT 1 FROM `hrm_exit_interview_questions` LIMIT 1);

-- =============================================================================
-- SECTION 4: V1 RBAC ROLE ('HR Intern') + 27 GRANULAR 'HRM V2:*' PERMISSIONS
-- =============================================================================

INSERT INTO `roles` (`name`, `created_by`, `created_at`, `updated_at`)
SELECT 'HR Intern', 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE LOWER(TRIM(`name`)) = 'hr intern');

INSERT INTO `permissions` (`name`, `status`, `created_by`, `created_at`, `updated_at`)
SELECT p.name, 1, 1, NOW(), NOW()
FROM (
    SELECT 'HRM V2: HR Dashboard' AS name
    UNION ALL SELECT 'HRM V2: HR Intern Dashboard'
    UNION ALL SELECT 'HRM V2: My Team Attendance'
    UNION ALL SELECT 'HRM V2: Masters Manage'
    UNION ALL SELECT 'HRM V2: Employee View'
    UNION ALL SELECT 'HRM V2: Employee Manage'
    UNION ALL SELECT 'HRM V2: Salary Confidential View'
    UNION ALL SELECT 'HRM V2: Attendance Manage'
    UNION ALL SELECT 'HRM V2: Biometric Devices'
    UNION ALL SELECT 'HRM V2: Leave & Late Approve'
    UNION ALL SELECT 'HRM V2: Self Service'
    UNION ALL SELECT 'HRM V2: Payroll Manage'
    UNION ALL SELECT 'HRM V2: Payroll Approve'
    UNION ALL SELECT 'HRM V2: Payroll Disburse'
    UNION ALL SELECT 'HRM V2: My Payslips'
    UNION ALL SELECT 'HRM V2: Advance Salary Manage'
    UNION ALL SELECT 'HRM V2: Meal Manage'
    UNION ALL SELECT 'HRM V2: Manpower Requisition'
    UNION ALL SELECT 'HRM V2: ATS Manage'
    UNION ALL SELECT 'HRM V2: Upcoming Joining & Offer'
    UNION ALL SELECT 'HRM V2: Increment & Promotion'
    UNION ALL SELECT 'HRM V2: Offboarding & Clearance'
    UNION ALL SELECT 'HRM V2: Letters & Signatures'
    UNION ALL SELECT 'HRM V2: Help Desk Admin'
    UNION ALL SELECT 'HRM V2: Help Desk Employee'
    UNION ALL SELECT 'HRM V2: HR Approval Hub'
    UNION ALL SELECT 'HRM V2: Executive Reports'
) AS p
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` ex WHERE LOWER(TRIM(ex.`name`)) = LOWER(p.name)
);

-- 4.1 Admin (1) & Super Admin (3) -> All 27 HRM V2 permissions
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT r.id, p.id, NOW(), NOW()
FROM `roles` r
JOIN `permissions` p ON p.`name` LIKE 'HRM V2:%'
WHERE r.id IN (1, 3)
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);

-- 4.2 HR Head (4) -> All HRM V2 permissions except Payroll Disburse
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT r.id, p.id, NOW(), NOW()
FROM `roles` r
JOIN `permissions` p ON p.`name` LIKE 'HRM V2:%' AND p.`name` != 'HRM V2: Payroll Disburse'
WHERE r.id = 4
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);

-- 4.3 HR Executive (41) -> Operational HR (NO Confidential Salary / NO Payroll Approve / NO Payroll Disburse)
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT r.id, p.id, NOW(), NOW()
FROM `roles` r
JOIN `permissions` p ON p.`name` IN (
    'HRM V2: HR Dashboard', 'HRM V2: My Team Attendance', 'HRM V2: Masters Manage',
    'HRM V2: Employee View', 'HRM V2: Employee Manage', 'HRM V2: Attendance Manage',
    'HRM V2: Biometric Devices', 'HRM V2: Leave & Late Approve', 'HRM V2: Self Service',
    'HRM V2: My Payslips', 'HRM V2: Meal Manage', 'HRM V2: Manpower Requisition',
    'HRM V2: ATS Manage', 'HRM V2: Upcoming Joining & Offer', 'HRM V2: Letters & Signatures',
    'HRM V2: Help Desk Admin', 'HRM V2: Help Desk Employee', 'HRM V2: HR Approval Hub'
)
WHERE r.id = 41
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);

-- 4.4 HR Intern (matched dynamically by name) -> Non-salary support only
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT r.id, p.id, NOW(), NOW()
FROM `roles` r
JOIN `permissions` p ON p.`name` IN (
    'HRM V2: HR Intern Dashboard', 'HRM V2: Employee View', 'HRM V2: Self Service',
    'HRM V2: My Payslips', 'HRM V2: ATS Manage', 'HRM V2: Upcoming Joining & Offer',
    'HRM V2: Help Desk Employee'
)
WHERE LOWER(TRIM(r.`name`)) = 'hr intern'
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);

-- 4.5 Management (33=Chief Officer, 35=SEAL CEO, 38=Board of Director)
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT r.id, p.id, NOW(), NOW()
FROM `roles` r
JOIN `permissions` p ON p.`name` IN (
    'HRM V2: HR Dashboard', 'HRM V2: My Team Attendance', 'HRM V2: Employee View',
    'HRM V2: Salary Confidential View', 'HRM V2: Payroll Manage', 'HRM V2: Payroll Approve',
    'HRM V2: Advance Salary Manage', 'HRM V2: Manpower Requisition',
    'HRM V2: Increment & Promotion', 'HRM V2: Offboarding & Clearance',
    'HRM V2: HR Approval Hub', 'HRM V2: Executive Reports',
    'HRM V2: Self Service', 'HRM V2: My Payslips', 'HRM V2: Help Desk Employee'
)
WHERE r.id IN (33, 35, 38)
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);

-- 4.6 Accounts (30=Accounts Head, 6=Accounts)
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT r.id, p.id, NOW(), NOW()
FROM `roles` r
JOIN `permissions` p ON p.`name` IN (
    'HRM V2: Payroll Manage', 'HRM V2: Payroll Disburse', 'HRM V2: Advance Salary Manage',
    'HRM V2: Self Service', 'HRM V2: My Payslips', 'HRM V2: Help Desk Employee'
)
WHERE r.id IN (30, 6)
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);

-- 4.7 Department Heads & Team Leaders
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT r.id, p.id, NOW(), NOW()
FROM `roles` r
JOIN `permissions` p ON p.`name` IN (
    'HRM V2: My Team Attendance', 'HRM V2: Manpower Requisition',
    'HRM V2: Increment & Promotion', 'HRM V2: HR Approval Hub',
    'HRM V2: Self Service', 'HRM V2: My Payslips', 'HRM V2: Help Desk Employee'
)
WHERE r.id IN (5, 9, 10, 17, 20, 22, 24, 30, 39, 40)
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);

-- 4.8 Every active role gets core Employee Self-Service + My Payslips + Help Desk Employee
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`, `updated_at`)
SELECT r.id, p.id, NOW(), NOW()
FROM `roles` r
JOIN `permissions` p ON p.`name` IN (
    'HRM V2: Self Service', 'HRM V2: My Payslips', 'HRM V2: Help Desk Employee'
)
WHERE NOT EXISTS (SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);

-- 4.9 Normalize any legacy Help Desk 'Open' status to 6-stage 'Submitted'
UPDATE `hrm_helpdesk_tickets` SET `status` = 'Submitted' WHERE LOWER(`status`) = 'open';

-- 4.10 Backfill any historical attendances rows where employee_id is NULL/0 using matching office_id
UPDATE `attendances` a
INNER JOIN `employees` e ON e.`employee_id` = a.`office_id` AND e.`deleted_at` IS NULL
SET a.`employee_id` = e.`id`
WHERE (a.`employee_id` IS NULL OR a.`employee_id` = 0)
  AND a.`office_id` IS NOT NULL AND a.`office_id` != '';

-- 4.11 Support fractional half-day (0.5) leave balances/requests and idempotent Tipsoi historical leave sync
ALTER TABLE `employee_leave_balances` MODIFY COLUMN `remaining_days` DECIMAL(6,2) NOT NULL DEFAULT 0.00;
ALTER TABLE `employee_leaves` MODIFY COLUMN `requested_days` DECIMAL(6,2) NOT NULL DEFAULT 0.00;
ALTER TABLE `employee_leaves` MODIFY COLUMN `approved_days` DECIMAL(6,2) DEFAULT 0.00;
CALL `hrm_v2_add_col_if_missing`('employee_leaves', 'tipsoi_leave_id', 'BIGINT UNSIGNED NULL AFTER `id`');
SET @uq_tipsoi_lv := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_leaves' AND INDEX_NAME = 'uq_emp_leaves_tipsoi_id'
);
SET @uq_tipsoi_sql := IF(@uq_tipsoi_lv = 0,
    'ALTER TABLE `employee_leaves` ADD UNIQUE KEY `uq_emp_leaves_tipsoi_id` (`tipsoi_leave_id`)',
    'SELECT 1'
);
PREPARE stmt_uq_lv FROM @uq_tipsoi_sql;
EXECUTE stmt_uq_lv;
DEALLOCATE PREPARE stmt_uq_lv;

-- 4.12 Align standard full-year Leave Type quotas & codes with company policy (Sick=14, Casual=10, Duty=0, LWP=60)
UPDATE `leave_types` SET `total_days` = 14, `code` = 'SL',  `is_paid` = 1, `is_duty_leave` = 0, `updated_at` = NOW() WHERE LOWER(`name`) = 'sick leave';
UPDATE `leave_types` SET `total_days` = 10, `code` = 'CL',  `is_paid` = 1, `is_duty_leave` = 0, `updated_at` = NOW() WHERE LOWER(`name`) = 'casual leave';
UPDATE `leave_types` SET `total_days` = 0,  `code` = 'DL',  `is_paid` = 1, `is_duty_leave` = 1, `updated_at` = NOW() WHERE LOWER(`name`) = 'duty leave';
UPDATE `leave_types` SET `total_days` = 60, `code` = 'LWP', `is_paid` = 0, `is_duty_leave` = 0, `updated_at` = NOW() WHERE LOWER(`name`) LIKE '%without pay%' OR LOWER(`name`) LIKE '%lwp%';
UPDATE `leave_types` SET `is_active` = 0, `updated_at` = NOW() WHERE LOWER(`name`) = 'medical leave' AND (`code` IS NULL OR `code` = '');

-- Cleanup temporary helper procedure
DROP PROCEDURE IF EXISTS `hrm_v2_add_col_if_missing`;

SET FOREIGN_KEY_CHECKS = 1;

SELECT 'HRM V2 FULL DEPLOYMENT SQL COMPLETED SUCCESSFULLY!' AS status_message;
