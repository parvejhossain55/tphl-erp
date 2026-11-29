-- Migration: Enhance lead_follow_ups for Call Outcomes & Talk Time, Site Visits (Self/Collaboration), and Online Presentations
-- Compatible with both MySQL 8.0+ and MariaDB 10.x; idempotent & backward-compatible.

ALTER TABLE `lead_follow_ups`
    MODIFY COLUMN `follow_up_type` VARCHAR(100) NULL DEFAULT NULL;

DROP PROCEDURE IF EXISTS `sp_lfu_add_col_if_missing`;
DROP PROCEDURE IF EXISTS `sp_lfu_add_idx_if_missing`;

DELIMITER $$

CREATE PROCEDURE `sp_lfu_add_col_if_missing`(
    IN p_col VARCHAR(64),
    IN p_def VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'lead_follow_ups'
          AND COLUMN_NAME = p_col
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `lead_follow_ups` ADD COLUMN `', p_col, '` ', p_def);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

CREATE PROCEDURE `sp_lfu_add_idx_if_missing`(
    IN p_idx VARCHAR(64),
    IN p_col VARCHAR(64)
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'lead_follow_ups'
          AND INDEX_NAME = p_idx
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `lead_follow_ups` ADD INDEX `', p_idx, '` (`', p_col, '`)');
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DELIMITER ;

CALL `sp_lfu_add_col_if_missing`('call_outcome', 'VARCHAR(50) NULL DEFAULT NULL AFTER `follow_up_type`');
CALL `sp_lfu_add_col_if_missing`('talk_time_seconds', 'INT UNSIGNED NULL DEFAULT NULL AFTER `call_outcome`');
CALL `sp_lfu_add_col_if_missing`('visit_code', 'VARCHAR(20) NULL DEFAULT NULL AFTER `talk_time_seconds`');
CALL `sp_lfu_add_col_if_missing`('visit_type', 'VARCHAR(50) NULL DEFAULT NULL AFTER `visit_code`');
CALL `sp_lfu_add_col_if_missing`('visit_status', 'VARCHAR(50) NULL DEFAULT NULL AFTER `visit_type`');
CALL `sp_lfu_add_col_if_missing`('visit_owner_id', 'INT NULL DEFAULT NULL AFTER `visit_status`');
CALL `sp_lfu_add_col_if_missing`('visit_conducted_by_id', 'INT NULL DEFAULT NULL AFTER `visit_owner_id`');
CALL `sp_lfu_add_col_if_missing`('scheduled_visit_at', 'DATETIME NULL DEFAULT NULL AFTER `visit_conducted_by_id`');
CALL `sp_lfu_add_col_if_missing`('actual_visit_at', 'DATETIME NULL DEFAULT NULL AFTER `scheduled_visit_at`');
CALL `sp_lfu_add_col_if_missing`('presentation_offered', 'VARCHAR(10) NULL DEFAULT NULL AFTER `actual_visit_at`');
CALL `sp_lfu_add_col_if_missing`('presentation_offer_response', 'VARCHAR(50) NULL DEFAULT NULL AFTER `presentation_offered`');
CALL `sp_lfu_add_col_if_missing`('presentation_status', 'VARCHAR(50) NULL DEFAULT NULL AFTER `presentation_offer_response`');
CALL `sp_lfu_add_col_if_missing`('presentation_platform', 'VARCHAR(100) NULL DEFAULT NULL AFTER `presentation_status`');
CALL `sp_lfu_add_col_if_missing`('presentation_feedback', 'VARCHAR(50) NULL DEFAULT NULL AFTER `presentation_platform`');

CALL `sp_lfu_add_idx_if_missing`('idx_lfu_visit_code', 'visit_code');
CALL `sp_lfu_add_idx_if_missing`('idx_lfu_visit_owner', 'visit_owner_id');
CALL `sp_lfu_add_idx_if_missing`('idx_lfu_visit_conducted', 'visit_conducted_by_id');
CALL `sp_lfu_add_idx_if_missing`('idx_lfu_call_outcome', 'call_outcome');
CALL `sp_lfu_add_idx_if_missing`('idx_lfu_visit_status', 'visit_status');
CALL `sp_lfu_add_idx_if_missing`('idx_lfu_pres_status', 'presentation_status');

DROP PROCEDURE IF EXISTS `sp_lfu_add_col_if_missing`;
DROP PROCEDURE IF EXISTS `sp_lfu_add_idx_if_missing`;
