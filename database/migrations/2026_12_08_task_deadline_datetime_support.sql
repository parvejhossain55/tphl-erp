-- Support date + time on task deadlines, deadline extension requests, and synced todo_tasks
-- Safe to run on MySQL / MariaDB

ALTER TABLE tasks
  MODIFY COLUMN deadline DATETIME NULL DEFAULT NULL,
  MODIFY COLUMN pending_extension_deadline DATETIME NULL DEFAULT NULL;

-- Ensure synced todo_tasks table also stores time on due_date (skip if column/table doesn't exist)
ALTER TABLE todo_tasks
  MODIFY COLUMN due_date DATETIME NULL DEFAULT NULL;
