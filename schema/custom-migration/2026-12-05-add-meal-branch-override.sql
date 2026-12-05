-- 1. Add daily meal branch override flag to meal_records
SET @col_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'meal_records'
      AND COLUMN_NAME = 'is_branch_overridden'
);

SET @ddl := IF(
    @col_exists = 0,
    "ALTER TABLE `meal_records` ADD COLUMN `is_branch_overridden` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = Daily meal branch switched by employee or admin' AFTER `is_manual`",
    "SELECT 'Column is_branch_overridden already exists in meal_records' AS info"
);

PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Create audit log table to track every daily meal branch switch (who, when, from branch -> to branch)
CREATE TABLE IF NOT EXISTS `meal_branch_switch_logs` (
    `id` BIGINT(20) NOT NULL AUTO_INCREMENT,
    `meal_project_id` INT(11) NOT NULL,
    `employee_id` INT(10) UNSIGNED NOT NULL,
    `meal_date` DATE NOT NULL,
    `from_branch_id` INT(11) NULL DEFAULT NULL,
    `to_branch_id` INT(11) NOT NULL,
    `is_consumed` TINYINT(1) NOT NULL DEFAULT 1,
    `switched_by_user_id` INT(11) NULL DEFAULT NULL,
    `switched_by_name` VARCHAR(150) NULL DEFAULT NULL,
    `switch_source` ENUM('employee_self', 'admin_transfer', 'grid_save') NOT NULL DEFAULT 'employee_self',
    `note` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_proj_date` (`meal_project_id`, `meal_date`),
    KEY `idx_emp_date` (`employee_id`, `meal_date`),
    KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
