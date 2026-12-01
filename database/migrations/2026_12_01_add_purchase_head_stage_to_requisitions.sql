-- Migration: Add unified Purchase Head (Role 17) approval stage columns to requisition tables
-- Tables: fund_requisitions, project_other_costs, con_labor_requisitions, land_fund_requisitions, operational_fund_requests
-- Compatible with MySQL 8.0+ and MariaDB 10.x; idempotent & backward-compatible (existing rows default to 'not_required').

DROP PROCEDURE IF EXISTS `sp_ph_add_col_if_missing`;

DELIMITER $$

CREATE PROCEDURE `sp_ph_add_col_if_missing`(
    IN p_table VARCHAR(64),
    IN p_col VARCHAR(64),
    IN p_def VARCHAR(255)
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
    ) AND NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DELIMITER ;

-- 1. fund_requisitions
CALL `sp_ph_add_col_if_missing`('fund_requisitions', 'purchase_head_status', "ENUM('not_required','pending','approved','rejected') NOT NULL DEFAULT 'not_required'");
CALL `sp_ph_add_col_if_missing`('fund_requisitions', 'purchase_head_by', 'INT(11) NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('fund_requisitions', 'purchase_head_at', 'DATETIME NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('fund_requisitions', 'purchase_head_note', 'TEXT NULL DEFAULT NULL');

-- 2. project_other_costs
CALL `sp_ph_add_col_if_missing`('project_other_costs', 'purchase_head_status', "ENUM('not_required','pending','approved','rejected') NOT NULL DEFAULT 'not_required'");
CALL `sp_ph_add_col_if_missing`('project_other_costs', 'purchase_head_by', 'INT(11) NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('project_other_costs', 'purchase_head_at', 'DATETIME NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('project_other_costs', 'purchase_head_note', 'TEXT NULL DEFAULT NULL');

-- 3. con_labor_requisitions
CALL `sp_ph_add_col_if_missing`('con_labor_requisitions', 'purchase_head_status', "ENUM('not_required','pending','approved','rejected') NOT NULL DEFAULT 'not_required'");
CALL `sp_ph_add_col_if_missing`('con_labor_requisitions', 'purchase_head_by', 'INT(11) NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('con_labor_requisitions', 'purchase_head_at', 'DATETIME NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('con_labor_requisitions', 'purchase_head_note', 'TEXT NULL DEFAULT NULL');

-- 4. land_fund_requisitions
CALL `sp_ph_add_col_if_missing`('land_fund_requisitions', 'purchase_head_status', "ENUM('not_required','pending','approved','rejected') NOT NULL DEFAULT 'not_required'");
CALL `sp_ph_add_col_if_missing`('land_fund_requisitions', 'purchase_head_by', 'INT(11) NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('land_fund_requisitions', 'purchase_head_at', 'DATETIME NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('land_fund_requisitions', 'purchase_head_note', 'TEXT NULL DEFAULT NULL');

-- 5. operational_fund_requests
CALL `sp_ph_add_col_if_missing`('operational_fund_requests', 'purchase_head_status', "ENUM('not_required','pending','approved','rejected') NOT NULL DEFAULT 'not_required'");
CALL `sp_ph_add_col_if_missing`('operational_fund_requests', 'purchase_head_by', 'INT(11) NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('operational_fund_requests', 'purchase_head_at', 'DATETIME NULL DEFAULT NULL');
CALL `sp_ph_add_col_if_missing`('operational_fund_requests', 'purchase_head_note', 'TEXT NULL DEFAULT NULL');

DROP PROCEDURE IF EXISTS `sp_ph_add_col_if_missing`;
