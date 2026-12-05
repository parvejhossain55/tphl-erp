-- Migration: Create dedicated `office_procurement_vendors` table for Office Procurement / Assets (CST & OPO)
-- Safe & idempotent for Local, Staging, and Live servers

CREATE TABLE IF NOT EXISTS `office_procurement_vendors` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_name` VARCHAR(255) NOT NULL,
    `contact_person` VARCHAR(150) NULL DEFAULT NULL,
    `phone` VARCHAR(50) NULL DEFAULT NULL,
    `email` VARCHAR(150) NULL DEFAULT NULL,
    `category` VARCHAR(120) NULL DEFAULT NULL,
    `address` TEXT NULL DEFAULT NULL,
    `payment_info` TEXT NULL DEFAULT NULL,
    `notes` TEXT NULL DEFAULT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `legacy_vendor_id` INT(11) NULL DEFAULT NULL,
    `created_by` INT(11) NULL DEFAULT NULL,
    `updated_by` INT(11) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_opv_status` (`status`),
    KEY `idx_opv_company` (`company_name`(191)),
    KEY `idx_opv_phone` (`phone`),
    KEY `idx_opv_legacy` (`legacy_vendor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
