-- Migration: Add optional approval_note column to tasks table
-- Date: 2026-11-30
-- Purpose: Store optional note entered by Reviewer when submitting a task for approval,
--          kept separate from tasks.remarks so existing Blocked / Review Feedback logic is unaffected.

ALTER TABLE `tasks`
  ADD COLUMN `approval_note` TEXT NULL DEFAULT NULL AFTER `approval_status`;
