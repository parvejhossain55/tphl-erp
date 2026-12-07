-- ==============================================================================
-- ADD WHATSAPP (WACLOUD) CHANNEL TO CED CLIENT BROADCAST TABLES
-- Date: 2026-12-07
-- Description:
--   1. Expand `ced_broadcast_campaigns.channel` to VARCHAR(50) to support
--      single & multi-channel combinations (sms, email, whatsapp, etc.)
--   2. Add `whatsapp_message`, `whatsapp_sent_count`, `whatsapp_failed_count`
--      columns to `ced_broadcast_campaigns`
--   3. Add 'whatsapp' option to `ced_broadcast_logs.channel` ENUM
-- ==============================================================================

ALTER TABLE `ced_broadcast_campaigns`
    MODIFY COLUMN `channel` VARCHAR(50) NOT NULL DEFAULT 'sms',
    ADD COLUMN `whatsapp_message` TEXT DEFAULT NULL AFTER `sms_message`,
    ADD COLUMN `whatsapp_instance_id` VARCHAR(100) DEFAULT NULL AFTER `whatsapp_message`,
    ADD COLUMN `whatsapp_sent_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `email_failed_count`,
    ADD COLUMN `whatsapp_failed_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `whatsapp_sent_count`;

ALTER TABLE `ced_broadcast_logs`
    MODIFY COLUMN `channel` ENUM('sms', 'email', 'whatsapp') NOT NULL;
