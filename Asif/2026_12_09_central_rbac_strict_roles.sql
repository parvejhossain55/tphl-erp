-- ============================================================================
-- Central Role & Permission Management (Strict RBAC Support)
-- Date: 2026-12-09
-- Safe, Non-Destructive, Idempotent Migration
-- ============================================================================

-- 1. Add strict RBAC flag to roles
--    0 = existing legacy roles (unchanged behavior)
--    1 = strict permission-only enforcement (default for newly created roles)
ALTER TABLE `roles`
    ADD COLUMN IF NOT EXISTS `is_strict_rbac` TINYINT(1) NOT NULL DEFAULT 0
        COMMENT '1 = enforce assigned permissions only; 0 = legacy hybrid mode';

-- 2. Map permissions (including newly created ones from Admin Panel) to controllers
CREATE TABLE IF NOT EXISTS `permission_controllers` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `permission_id` INT NOT NULL COMMENT 'References permissions.id',
    `controller_name` VARCHAR(150) NOT NULL COMMENT 'Controller class name from app/routes/*.php',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_permission_controller` (`permission_id`, `controller_name`),
    KEY `idx_pc_permission_id` (`permission_id`),
    KEY `idx_pc_controller_name` (`controller_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
