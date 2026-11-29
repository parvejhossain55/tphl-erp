-- Migration: Add approver_id column to tasks table
-- Date: 2026-11-29
-- Purpose: Support explicit Task Approver (default Department Head) separate from Reviewers

ALTER TABLE `tasks`
  ADD COLUMN `approver_id` INT NULL DEFAULT NULL AFTER `mentioned_user_ids`,
  ADD INDEX `idx_tasks_approver_id` (`approver_id`);
