-- Migration: Enhance lead_follow_ups for Call Outcomes & Talk Time, Site Visits (Self/Collaboration), and Online Presentations
-- Safe & backward-compatible: preserves all existing data and columns.

ALTER TABLE `lead_follow_ups`
    MODIFY COLUMN `follow_up_type` VARCHAR(100) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `call_outcome` VARCHAR(50) NULL DEFAULT NULL AFTER `follow_up_type`,
    ADD COLUMN IF NOT EXISTS `talk_time_seconds` INT UNSIGNED NULL DEFAULT NULL AFTER `call_outcome`,
    ADD COLUMN IF NOT EXISTS `visit_code` VARCHAR(20) NULL DEFAULT NULL AFTER `talk_time_seconds`,
    ADD COLUMN IF NOT EXISTS `visit_type` VARCHAR(50) NULL DEFAULT NULL AFTER `visit_code`,
    ADD COLUMN IF NOT EXISTS `visit_status` VARCHAR(50) NULL DEFAULT NULL AFTER `visit_type`,
    ADD COLUMN IF NOT EXISTS `visit_owner_id` INT NULL DEFAULT NULL AFTER `visit_status`,
    ADD COLUMN IF NOT EXISTS `visit_conducted_by_id` INT NULL DEFAULT NULL AFTER `visit_owner_id`,
    ADD COLUMN IF NOT EXISTS `scheduled_visit_at` DATETIME NULL DEFAULT NULL AFTER `visit_conducted_by_id`,
    ADD COLUMN IF NOT EXISTS `actual_visit_at` DATETIME NULL DEFAULT NULL AFTER `scheduled_visit_at`,
    ADD COLUMN IF NOT EXISTS `presentation_offered` VARCHAR(10) NULL DEFAULT NULL AFTER `actual_visit_at`,
    ADD COLUMN IF NOT EXISTS `presentation_offer_response` VARCHAR(50) NULL DEFAULT NULL AFTER `presentation_offered`,
    ADD COLUMN IF NOT EXISTS `presentation_status` VARCHAR(50) NULL DEFAULT NULL AFTER `presentation_offer_response`,
    ADD COLUMN IF NOT EXISTS `presentation_platform` VARCHAR(100) NULL DEFAULT NULL AFTER `presentation_status`,
    ADD COLUMN IF NOT EXISTS `presentation_feedback` VARCHAR(50) NULL DEFAULT NULL AFTER `presentation_platform`;

ALTER TABLE `lead_follow_ups`
    ADD INDEX IF NOT EXISTS `idx_lfu_visit_code` (`visit_code`),
    ADD INDEX IF NOT EXISTS `idx_lfu_visit_owner` (`visit_owner_id`),
    ADD INDEX IF NOT EXISTS `idx_lfu_visit_conducted` (`visit_conducted_by_id`),
    ADD INDEX IF NOT EXISTS `idx_lfu_call_outcome` (`call_outcome`),
    ADD INDEX IF NOT EXISTS `idx_lfu_visit_status` (`visit_status`),
    ADD INDEX IF NOT EXISTS `idx_lfu_pres_status` (`presentation_status`);
