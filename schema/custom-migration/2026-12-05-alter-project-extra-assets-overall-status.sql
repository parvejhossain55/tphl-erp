-- Migration: Allow 'process_on_purchase' and 'received' in project_extra_assets.overall_status
-- Fixes "Failed to confirm payment receipt." on strict MySQL (Staging/Live) where overall_status was a legacy ENUM.
-- Safe & idempotent for Local, Staging, and Live servers.

ALTER TABLE `project_extra_assets`
MODIFY COLUMN `overall_status` VARCHAR(50) NULL DEFAULT 'pending';
