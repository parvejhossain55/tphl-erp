-- Temporarily set Demo Admin (user_id = 436) as IT & Development (dept_id = 22) Dept Head for testing
-- Date: 2026-11-29

UPDATE `employees` SET `is_dept_head` = 0 WHERE `id` = 228;

INSERT INTO `employees` (`user_id`, `full_name`, `employee_id`, `username`, `email`, `phone`, `address`, `department_id`, `is_dept_head`, `password`, `employee_status`)
VALUES (436, 'Demo Admin', 'DEMO-ADMIN', 'demo.admin', 'demo.admin@test.local', '01700000001', 'Demo Address', 22, 1, '$2y$10$O6kJ6ztqpn3EzYfiJs3hxesrp3U40CqtMItsS6hCrgtuuGKYnk1ZO', 'Active');

UPDATE `users` SET `employee_id` = LAST_INSERT_ID() WHERE `id` = 436;
