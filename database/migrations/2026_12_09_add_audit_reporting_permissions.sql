-- ============================================================================
-- Migration: Add Granular Audit Reporting & Analytics Permissions (RBAC)
-- Safe & idempotent for Local, Staging, and Live servers
-- Date: 2026-12-09
-- ============================================================================

-- 1. Insert the 5 new Audit Reporting permissions if they do not exist
INSERT INTO `permissions` (`name`, `status`, `created_at`)
SELECT 'Audit Collection Report', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Audit Collection Report')
);

INSERT INTO `permissions` (`name`, `status`, `created_at`)
SELECT 'Audit Dept Cashout Report', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Audit Dept Cashout Report')
);

INSERT INTO `permissions` (`name`, `status`, `created_at`)
SELECT 'Audit Red-Flag Monitor', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Audit Red-Flag Monitor')
);

INSERT INTO `permissions` (`name`, `status`, `created_at`)
SELECT 'Audit Executive Pack Export', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Audit Executive Pack Export')
);

INSERT INTO `permissions` (`name`, `status`, `created_at`)
SELECT 'Audit Read-Only Financials', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Audit Read-Only Financials')
);

-- Ensure Central Payment Report permission also exists
INSERT INTO `permissions` (`name`, `status`, `created_at`)
SELECT 'Central Payment Report', 1, NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE LOWER(TRIM(`name`)) = LOWER('Central Payment Report')
);

-- 2. Resolve Role IDs safely (by name with fallback to standard IDs)
SET @role_admin    = 1;
SET @role_director = 3;
SET @role_qc_head  = COALESCE((SELECT `id` FROM `roles` WHERE LOWER(TRIM(`name`)) LIKE '%qc%internal audit%head%' LIMIT 1), 24);
SET @role_qc_exec  = COALESCE((SELECT `id` FROM `roles` WHERE LOWER(TRIM(`name`)) LIKE '%qc%internal audit%executive%' LIMIT 1), 25);

-- 3. Assign all 5 new Audit Reporting permissions + Central Payment Report to Admin, Director, and QC & Internal Audit Head
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.role_id, p.id
FROM (
    SELECT @role_admin AS role_id
    UNION ALL SELECT @role_director
    UNION ALL SELECT @role_qc_head
) r
INNER JOIN `permissions` p ON LOWER(TRIM(p.`name`)) IN (
    'audit collection report',
    'audit dept cashout report',
    'audit red-flag monitor',
    'audit executive pack export',
    'audit read-only financials',
    'central payment report'
)
WHERE r.role_id IS NOT NULL
  AND EXISTS (SELECT 1 FROM `roles` rl WHERE rl.id = r.role_id)
  AND NOT EXISTS (
      SELECT 1 FROM `role_permissions` rp
      WHERE rp.role_id = r.role_id AND rp.permission_id = p.id
  );

-- 4. Assign Audit Collection Report to QC & Internal Audit Executive by default
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT @role_qc_exec, p.id
FROM `permissions` p
WHERE LOWER(TRIM(p.`name`)) = 'audit collection report'
  AND @role_qc_exec IS NOT NULL
  AND EXISTS (SELECT 1 FROM `roles` rl WHERE rl.id = @role_qc_exec)
  AND NOT EXISTS (
      SELECT 1 FROM `role_permissions` rp
      WHERE rp.role_id = @role_qc_exec AND rp.permission_id = p.id
  );
