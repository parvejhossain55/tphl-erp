-- Phase 1: Add `director_admin` role and Pre-Management approval stage columns on `approval_requests`
-- Idempotent migration (safe to run multiple times)

INSERT INTO roles (id, name)
SELECT 42, 'director_admin'
WHERE NOT EXISTS (
    SELECT 1 FROM roles WHERE id = 42 OR LOWER(TRIM(name)) = 'director_admin'
);

INSERT INTO roles (name)
SELECT 'director_admin'
WHERE NOT EXISTS (
    SELECT 1 FROM roles WHERE LOWER(TRIM(name)) = 'director_admin'
);

INSERT INTO role_permissions (role_id, permission_id)
SELECT da.id, rp.permission_id
FROM role_permissions rp
CROSS JOIN roles da
WHERE rp.role_id = 3
  AND LOWER(TRIM(da.name)) = 'director_admin'
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions existing
      WHERE existing.role_id = da.id AND existing.permission_id = rp.permission_id
  );

SET @dbName = DATABASE();

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @dbName AND TABLE_NAME = 'approval_requests' AND COLUMN_NAME = 'director_admin_status') = 0,
    "ALTER TABLE `approval_requests` ADD COLUMN `director_admin_status` VARCHAR(20) NOT NULL DEFAULT 'pending' AFTER `accounts_head_note`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @dbName AND TABLE_NAME = 'approval_requests' AND COLUMN_NAME = 'director_admin_by') = 0,
    "ALTER TABLE `approval_requests` ADD COLUMN `director_admin_by` INT UNSIGNED NULL DEFAULT NULL AFTER `director_admin_status`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @dbName AND TABLE_NAME = 'approval_requests' AND COLUMN_NAME = 'director_admin_at') = 0,
    "ALTER TABLE `approval_requests` ADD COLUMN `director_admin_at` DATETIME NULL DEFAULT NULL AFTER `director_admin_by`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @dbName AND TABLE_NAME = 'approval_requests' AND COLUMN_NAME = 'director_admin_note') = 0,
    "ALTER TABLE `approval_requests` ADD COLUMN `director_admin_note` TEXT NULL DEFAULT NULL AFTER `director_admin_at`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
