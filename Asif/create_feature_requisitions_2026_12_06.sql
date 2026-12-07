-- ============================================================================
-- Feature Requisition Module (TPHL-ERP) — Initial Schema Migration
-- Date: 2026-12-06
-- Safe, Non-Destructive, Idempotent Migration (CREATE TABLE IF NOT EXISTS)
-- ============================================================================

-- 1. Core Table: feature_requisitions
CREATE TABLE IF NOT EXISTS `feature_requisitions` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `req_code` VARCHAR(30) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `target_module` VARCHAR(100) NOT NULL,
    `request_type` ENUM('new_feature','enhancement','automation','report','integration') NOT NULL DEFAULT 'new_feature',
    `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    `current_pain_point` TEXT NOT NULL,
    `proposed_solution` TEXT NOT NULL,
    `expected_benefit` TEXT NULL DEFAULT NULL,
    `affected_departments` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Comma-separated departments.id values',
    `desired_date` DATE NULL DEFAULT NULL,
    `requester_user_id` INT NOT NULL COMMENT 'users.id of creator',
    `department_id` INT NULL DEFAULT NULL COMMENT 'departments.id at time of submission',
    `status` ENUM(
        'draft',
        'pending_boss',
        'pending_hod',
        'pending_management',
        'changes_requested',
        'pending_it_review',
        'it_assigned',
        'in_development',
        'in_uat',
        'deployed',
        'closed',
        'on_hold',
        'rejected',
        'cancelled'
    ) NOT NULL DEFAULT 'draft',
    `previous_status` VARCHAR(40) NULL DEFAULT NULL COMMENT 'Prior stage for changes_requested resubmit / on_hold resume',
    `it_complexity` ENUM('S','M','L','XL') NULL DEFAULT NULL,
    `it_target_date` DATE NULL DEFAULT NULL,
    `it_remarks` TEXT NULL DEFAULT NULL,
    `linked_task_id` INT NULL DEFAULT NULL COMMENT '1:1 Master Task V2 tasks.id (My Work)',
    `uat_signed_off_by` INT NULL DEFAULT NULL COMMENT 'Dept HOD users.id who confirmed UAT sign-off',
    `uat_signed_off_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_fr_req_code` (`req_code`),
    KEY `idx_fr_status` (`status`),
    KEY `idx_fr_department` (`department_id`),
    KEY `idx_fr_requester` (`requester_user_id`),
    KEY `idx_fr_linked_task` (`linked_task_id`),
    KEY `idx_fr_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Approval & Review Chain: feature_requisition_reviewers
CREATE TABLE IF NOT EXISTS `feature_requisition_reviewers` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `requisition_id` INT NOT NULL,
    `user_id` INT NOT NULL COMMENT 'Assigned Approver or Reviewer users.id',
    `stage` ENUM('reporting_boss','dept_head','management','cross_dept') NOT NULL,
    `role_type` ENUM('approver','reviewer') NOT NULL DEFAULT 'approver',
    `step_order` TINYINT NOT NULL DEFAULT 1,
    `status` ENUM('pending','approved','reviewed','changes_requested','rejected') NOT NULL DEFAULT 'pending',
    `note` TEXT NULL DEFAULT NULL,
    `added_by` INT NULL DEFAULT NULL COMMENT 'NULL if auto-resolved from HR hierarchy',
    `acted_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_fr_rev_req_user_stage` (`requisition_id`, `user_id`, `stage`),
    KEY `idx_fr_rev_user_action` (`user_id`, `role_type`, `status`),
    KEY `idx_fr_rev_req_stage_status` (`requisition_id`, `stage`, `status`),
    CONSTRAINT `fk_fr_reviewers_req`
        FOREIGN KEY (`requisition_id`) REFERENCES `feature_requisitions` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. IT Team Assignments: feature_requisition_assignments
CREATE TABLE IF NOT EXISTS `feature_requisition_assignments` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `requisition_id` INT NOT NULL,
    `assigned_user_id` INT NOT NULL COMMENT 'Assigned IT staff users.id',
    `team_id` INT NULL DEFAULT NULL COMMENT 'Optional teams.id',
    `assignment_role` ENUM('team_lead','developer','qa_reviewer','ui_ux','reviewer') NOT NULL DEFAULT 'developer',
    `status` ENUM('assigned','in_progress','completed') NOT NULL DEFAULT 'assigned',
    `note` TEXT NULL DEFAULT NULL,
    `assigned_by` INT NOT NULL COMMENT 'IT HOD or Team Lead users.id',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_fr_assign_req_user_role` (`requisition_id`, `assigned_user_id`, `assignment_role`),
    KEY `idx_fr_assign_user_status` (`assigned_user_id`, `status`),
    CONSTRAINT `fk_fr_assignments_req`
        FOREIGN KEY (`requisition_id`) REFERENCES `feature_requisitions` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Multi-File Attachments: feature_requisition_attachments
CREATE TABLE IF NOT EXISTS `feature_requisition_attachments` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `requisition_id` INT NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_type` VARCHAR(100) NULL DEFAULT NULL,
    `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
    `uploaded_by` INT NOT NULL,
    `stage_label` VARCHAR(50) NOT NULL DEFAULT 'submission',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_fr_att_req` (`requisition_id`),
    CONSTRAINT `fk_fr_attachments_req`
        FOREIGN KEY (`requisition_id`) REFERENCES `feature_requisitions` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Immutable Activity & Revision Diff Logs: feature_requisition_logs
CREATE TABLE IF NOT EXISTS `feature_requisition_logs` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `requisition_id` INT NOT NULL,
    `actor_user_id` INT NOT NULL,
    `action_type` ENUM(
        'created',
        'submitted',
        'edited',
        'approved',
        'reviewed',
        'changes_requested',
        'rejected',
        'cancelled',
        'reviewer_added',
        'reviewer_removed',
        'it_assigned',
        'task_linked',
        'status_changed',
        'comment',
        'uat_signed_off',
        'uat_gap_reported',
        'attachment_uploaded'
    ) NOT NULL,
    `comment` TEXT NULL DEFAULT NULL,
    `changes_json` LONGTEXT NULL DEFAULT NULL COMMENT 'JSON diff: {"field":{"old":"...","new":"..."}}',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_fr_logs_req_created` (`requisition_id`, `created_at`),
    KEY `idx_fr_logs_actor` (`actor_user_id`),
    CONSTRAINT `fk_fr_logs_req`
        FOREIGN KEY (`requisition_id`) REFERENCES `feature_requisitions` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Configurable Module Settings: feature_requisition_settings
CREATE TABLE IF NOT EXISTS `feature_requisition_settings` (
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` VARCHAR(255) NOT NULL,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `updated_by` INT NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `feature_requisition_settings` (`setting_key`, `setting_value`, `description`)
VALUES (
    'it_department_ids',
    '22',
    'Comma-separated department IDs treated as IT & Development for triage and HOD resolution'
);
