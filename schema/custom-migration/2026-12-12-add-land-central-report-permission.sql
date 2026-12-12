-- Migration: Add "Land Central Report" permission and seed default roles (Land Manager & Management)
-- Safe & idempotent for Local, Staging, and Live servers

-- 1. If an earlier draft permission "Land Purchase Report" exists, rename it cleanly to "Land Central Report"
UPDATE `permissions`
SET `name` = 'Land Central Report'
WHERE LOWER(TRIM(`name`)) = LOWER('Land Purchase Report')
  AND NOT EXISTS (
      SELECT 1 FROM (SELECT `id` FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Land Central Report')) AS existing_perm
  );

-- 2. Create the "Land Central Report" permission if it does not already exist
INSERT INTO `permissions` (`name`, `status`, `created_at`)
SELECT 'Land Central Report', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Land Central Report')
);

-- 3. Assign "Land Central Report" by default to Land Manager (14) and Management roles (1, 3, 33, 34, 35, 38)
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`)
SELECT r.id, p.id, NOW()
FROM `roles` r
CROSS JOIN `permissions` p
WHERE LOWER(TRIM(p.name)) = LOWER('Land Central Report')
  AND r.id IN (1, 3, 14, 33, 34, 35, 38)
  AND NOT EXISTS (
      SELECT 1 FROM `role_permissions` rp
      WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );
