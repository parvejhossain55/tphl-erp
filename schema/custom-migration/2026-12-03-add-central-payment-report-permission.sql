-- Migration: Add "Central Payment Report" permission
-- Safe & idempotent for Local, Staging, and Live servers

INSERT INTO `permissions` (`name`, `status`, `created_at`)
SELECT 'Central Payment Report', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Central Payment Report')
);
