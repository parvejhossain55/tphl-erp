-- ============================================================================
-- Feature Requisition Module — Local Test Users Seed Script (Idempotent)
-- Date: 2026-12-06
-- Creates 8 dummy test accounts (@test.local) linked in both `users` & `employees`
-- Test Login Password for all 8 accounts: 12345678
-- Does NOT modify or delete any existing records.
-- ============================================================================

START TRANSACTION;

SET @pw_hash = '$2y$10$iiCE.nxWeGnaLUhWTaJjtue.oBxZpDg.pG4aanKOF69CWVaM9Fbe2';

-- Resolve IT department from module settings (default 22)
SET @it_dept_id = COALESCE(
    (SELECT CAST(SUBSTRING_INDEX(setting_value, ',', 1) AS UNSIGNED)
     FROM `feature_requisition_settings`
     WHERE `setting_key` = 'it_department_ids'
     LIMIT 1),
    22
);

-- Pick a non-IT department with no existing active HOD (so FR Test Dept HOD is the sole HOD)
SET @biz_dept_id = COALESCE(
    (SELECT d.id
     FROM `departments` d
     WHERE d.id <> @it_dept_id
       AND NOT EXISTS (
           SELECT 1 FROM `employees` eh
           WHERE eh.department_id = d.id
             AND eh.is_dept_head = 1
             AND eh.deleted_at IS NULL
             AND (eh.employee_status IS NULL OR LOWER(TRIM(eh.employee_status)) NOT IN ('resigned','inactive','terminated'))
       )
     ORDER BY d.id ASC
     LIMIT 1),
    (SELECT id FROM `departments` WHERE id <> @it_dept_id ORDER BY id ASC LIMIT 1)
);

-- Pick another department for Management / Cross-Dept Reviewer
SET @other_dept_id = COALESCE(
    (SELECT id FROM `departments` WHERE id NOT IN (@it_dept_id, @biz_dept_id) ORDER BY id ASC LIMIT 1),
    @biz_dept_id
);

-- Resolve valid designations & roles safely
SET @biz_desig_id   = COALESCE((SELECT id FROM `designations` WHERE department_id = @biz_dept_id ORDER BY id ASC LIMIT 1), (SELECT id FROM `designations` ORDER BY id ASC LIMIT 1), 1);
SET @it_desig_id    = COALESCE((SELECT id FROM `designations` WHERE department_id = @it_dept_id ORDER BY id ASC LIMIT 1), (SELECT id FROM `designations` ORDER BY id ASC LIMIT 1), 1);
SET @other_desig_id = COALESCE((SELECT id FROM `designations` WHERE department_id = @other_dept_id ORDER BY id ASC LIMIT 1), (SELECT id FROM `designations` ORDER BY id ASC LIMIT 1), 1);

SET @emp_role_id  = COALESCE((SELECT id FROM `roles` WHERE id = 2 LIMIT 1), (SELECT id FROM `roles` WHERE id <> 1 ORDER BY id ASC LIMIT 1), 1);
SET @mgmt_role_id = COALESCE((SELECT id FROM `roles` WHERE id IN (3, 33, 34, 35, 38, 1) ORDER BY FIELD(id, 3, 33, 34, 35, 38, 1) LIMIT 1), 1);

-- 1. FR Test Dept HOD (Business Dept, is_dept_head = 1)
INSERT INTO `users` (`full_name`, `user_name`, `phone`, `email`, `designation_id`, `role_id`, `password`)
SELECT 'FR Test Dept HOD', 'fr_depthod', '01099000001', 'fr.depthod@test.local', @biz_desig_id, @emp_role_id, @pw_hash FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'fr.depthod@test.local');
SET @uid_depthod = (SELECT `id` FROM `users` WHERE `email` = 'fr.depthod@test.local' LIMIT 1);

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `designation_id`, `is_dept_head`, `reporting_user_id`, `make_user`, `password`, `employee_status`)
SELECT @uid_depthod, 'FR Test Dept HOD', 'FR-TEST-001', 'fr_depthod', 'fr.depthod@test.local', '01099000001', 'Test Address', @biz_dept_id, @biz_desig_id, 1, NULL, 1, @pw_hash, 'Active' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `employees` WHERE `user_id` = @uid_depthod AND `deleted_at` IS NULL);
SET @eid_depthod = (SELECT `id` FROM `employees` WHERE `user_id` = @uid_depthod AND `deleted_at` IS NULL LIMIT 1);
UPDATE `users` SET `employee_id` = @eid_depthod WHERE `id` = @uid_depthod;

-- 2. FR Test Reporting Boss (Business Dept, is_dept_head = 0, reports to Dept HOD)
INSERT INTO `users` (`full_name`, `user_name`, `phone`, `email`, `designation_id`, `role_id`, `password`)
SELECT 'FR Test Reporting Boss', 'fr_boss', '01099000002', 'fr.boss@test.local', @biz_desig_id, @emp_role_id, @pw_hash FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'fr.boss@test.local');
SET @uid_boss = (SELECT `id` FROM `users` WHERE `email` = 'fr.boss@test.local' LIMIT 1);

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `designation_id`, `is_dept_head`, `reporting_user_id`, `make_user`, `password`, `employee_status`)
SELECT @uid_boss, 'FR Test Reporting Boss', 'FR-TEST-002', 'fr_boss', 'fr.boss@test.local', '01099000002', 'Test Address', @biz_dept_id, @biz_desig_id, 0, @uid_depthod, 1, @pw_hash, 'Active' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `employees` WHERE `user_id` = @uid_boss AND `deleted_at` IS NULL);
SET @eid_boss = (SELECT `id` FROM `employees` WHERE `user_id` = @uid_boss AND `deleted_at` IS NULL LIMIT 1);
UPDATE `users` SET `employee_id` = @eid_boss WHERE `id` = @uid_boss;

-- 3. FR Test Requester (Business Dept, is_dept_head = 0, reports to Reporting Boss)
INSERT INTO `users` (`full_name`, `user_name`, `phone`, `email`, `designation_id`, `role_id`, `password`)
SELECT 'FR Test Requester', 'fr_requester', '01099000003', 'fr.requester@test.local', @biz_desig_id, @emp_role_id, @pw_hash FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'fr.requester@test.local');
SET @uid_requester = (SELECT `id` FROM `users` WHERE `email` = 'fr.requester@test.local' LIMIT 1);

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `designation_id`, `is_dept_head`, `reporting_user_id`, `make_user`, `password`, `employee_status`)
SELECT @uid_requester, 'FR Test Requester', 'FR-TEST-003', 'fr_requester', 'fr.requester@test.local', '01099000003', 'Test Address', @biz_dept_id, @biz_desig_id, 0, @uid_boss, 1, @pw_hash, 'Active' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `employees` WHERE `user_id` = @uid_requester AND `deleted_at` IS NULL);
SET @eid_requester = (SELECT `id` FROM `employees` WHERE `user_id` = @uid_requester AND `deleted_at` IS NULL LIMIT 1);
UPDATE `users` SET `employee_id` = @eid_requester WHERE `id` = @uid_requester;

-- 4. FR Test IT HOD (IT Dept, is_dept_head = 1)
INSERT INTO `users` (`full_name`, `user_name`, `phone`, `email`, `designation_id`, `role_id`, `password`)
SELECT 'FR Test IT HOD', 'fr_ithod', '01099000004', 'fr.ithod@test.local', @it_desig_id, @emp_role_id, @pw_hash FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'fr.ithod@test.local');
SET @uid_ithod = (SELECT `id` FROM `users` WHERE `email` = 'fr.ithod@test.local' LIMIT 1);

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `designation_id`, `is_dept_head`, `reporting_user_id`, `make_user`, `password`, `employee_status`)
SELECT @uid_ithod, 'FR Test IT HOD', 'FR-TEST-004', 'fr_ithod', 'fr.ithod@test.local', '01099000004', 'Test Address', @it_dept_id, @it_desig_id, 1, NULL, 1, @pw_hash, 'Active' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `employees` WHERE `user_id` = @uid_ithod AND `deleted_at` IS NULL);
SET @eid_ithod = (SELECT `id` FROM `employees` WHERE `user_id` = @uid_ithod AND `deleted_at` IS NULL LIMIT 1);
UPDATE `users` SET `employee_id` = @eid_ithod WHERE `id` = @uid_ithod;

-- 5. FR Test IT Lead (IT Dept, is_dept_head = 0, reports to IT HOD)
INSERT INTO `users` (`full_name`, `user_name`, `phone`, `email`, `designation_id`, `role_id`, `password`)
SELECT 'FR Test IT Lead', 'fr_itlead', '01099000005', 'fr.itlead@test.local', @it_desig_id, @emp_role_id, @pw_hash FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'fr.itlead@test.local');
SET @uid_itlead = (SELECT `id` FROM `users` WHERE `email` = 'fr.itlead@test.local' LIMIT 1);

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `designation_id`, `is_dept_head`, `reporting_user_id`, `make_user`, `password`, `employee_status`)
SELECT @uid_itlead, 'FR Test IT Lead', 'FR-TEST-005', 'fr_itlead', 'fr.itlead@test.local', '01099000005', 'Test Address', @it_dept_id, @it_desig_id, 0, @uid_ithod, 1, @pw_hash, 'Active' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `employees` WHERE `user_id` = @uid_itlead AND `deleted_at` IS NULL);
SET @eid_itlead = (SELECT `id` FROM `employees` WHERE `user_id` = @uid_itlead AND `deleted_at` IS NULL LIMIT 1);
UPDATE `users` SET `employee_id` = @eid_itlead WHERE `id` = @uid_itlead;

-- 6. FR Test IT Dev (IT Dept, is_dept_head = 0, reports to IT HOD)
INSERT INTO `users` (`full_name`, `user_name`, `phone`, `email`, `designation_id`, `role_id`, `password`)
SELECT 'FR Test IT Dev', 'fr_itdev', '01099000006', 'fr.itdev@test.local', @it_desig_id, @emp_role_id, @pw_hash FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'fr.itdev@test.local');
SET @uid_itdev = (SELECT `id` FROM `users` WHERE `email` = 'fr.itdev@test.local' LIMIT 1);

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `designation_id`, `is_dept_head`, `reporting_user_id`, `make_user`, `password`, `employee_status`)
SELECT @uid_itdev, 'FR Test IT Dev', 'FR-TEST-006', 'fr_itdev', 'fr.itdev@test.local', '01099000006', 'Test Address', @it_dept_id, @it_desig_id, 0, @uid_ithod, 1, @pw_hash, 'Active' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `employees` WHERE `user_id` = @uid_itdev AND `deleted_at` IS NULL);
SET @eid_itdev = (SELECT `id` FROM `employees` WHERE `user_id` = @uid_itdev AND `deleted_at` IS NULL LIMIT 1);
UPDATE `users` SET `employee_id` = @eid_itdev WHERE `id` = @uid_itdev;

-- 7. FR Test Management (Management Role, Global Visibility & Optional Approver)
INSERT INTO `users` (`full_name`, `user_name`, `phone`, `email`, `designation_id`, `role_id`, `password`)
SELECT 'FR Test Management', 'fr_mgmt', '01099000007', 'fr.mgmt@test.local', @other_desig_id, @mgmt_role_id, @pw_hash FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'fr.mgmt@test.local');
SET @uid_mgmt = (SELECT `id` FROM `users` WHERE `email` = 'fr.mgmt@test.local' LIMIT 1);

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `designation_id`, `is_dept_head`, `reporting_user_id`, `make_user`, `password`, `employee_status`)
SELECT @uid_mgmt, 'FR Test Management', 'FR-TEST-007', 'fr_mgmt', 'fr.mgmt@test.local', '01099000007', 'Test Address', @other_dept_id, @other_desig_id, 0, NULL, 1, @pw_hash, 'Active' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `employees` WHERE `user_id` = @uid_mgmt AND `deleted_at` IS NULL);
SET @eid_mgmt = (SELECT `id` FROM `employees` WHERE `user_id` = @uid_mgmt AND `deleted_at` IS NULL LIMIT 1);
UPDATE `users` SET `employee_id` = @eid_mgmt WHERE `id` = @uid_mgmt;

-- 8. FR Test Reviewer (Cross-Dept Optional Reviewer)
INSERT INTO `users` (`full_name`, `user_name`, `phone`, `email`, `designation_id`, `role_id`, `password`)
SELECT 'FR Test Reviewer', 'fr_reviewer', '01099000008', 'fr.reviewer@test.local', @other_desig_id, @emp_role_id, @pw_hash FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'fr.reviewer@test.local');
SET @uid_reviewer = (SELECT `id` FROM `users` WHERE `email` = 'fr.reviewer@test.local' LIMIT 1);

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `designation_id`, `is_dept_head`, `reporting_user_id`, `make_user`, `password`, `employee_status`)
SELECT @uid_reviewer, 'FR Test Reviewer', 'FR-TEST-008', 'fr_reviewer', 'fr.reviewer@test.local', '01099000008', 'Test Address', @other_dept_id, @other_desig_id, 0, NULL, 1, @pw_hash, 'Active' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `employees` WHERE `user_id` = @uid_reviewer AND `deleted_at` IS NULL);
SET @eid_reviewer = (SELECT `id` FROM `employees` WHERE `user_id` = @uid_reviewer AND `deleted_at` IS NULL LIMIT 1);
UPDATE `users` SET `employee_id` = @eid_reviewer WHERE `id` = @uid_reviewer;

COMMIT;
