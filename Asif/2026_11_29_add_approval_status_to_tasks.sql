-- Migration: Add explicit approval_status column to tasks table
-- Date: 2026-11-29
-- Purpose: Maintain reliable 2-stage Review (Reviewer/SQA) -> Approval (Dept Head) workflow
--          without altering tasks.status ENUM or affecting existing KPI/business logic.

ALTER TABLE `tasks`
  ADD COLUMN `approval_status` ENUM('none', 'in_review', 'pending_approval', 'changes_requested', 'approved')
    NOT NULL DEFAULT 'none' AFTER `approver_id`,
  ADD INDEX `idx_tasks_approval_status` (`approval_status`);

-- Sync currently in-flight tasks waiting for approval (e.g. T-1158 at progress 90)
UPDATE `tasks`
SET `approval_status` = 'pending_approval'
WHERE `status` = 'in_progress' AND `progress` = 90 AND `approver_id` IS NOT NULL;
