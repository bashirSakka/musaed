-- Data for the public demo. Every person here is made up.
-- Load into an EMPTY database after schema.sql and seed.sql.
-- Demo sign-in: demo / musaed-demo (use only with DEMO_MODE on, which makes the site read-only).

SET NAMES utf8mb4;

-- Super admin, so every screen can be seen; DEMO_MODE still blocks every change.
INSERT INTO `users` (`username`, `password_hash`, `role_id`) VALUES
  ('demo', '$2y$10$yqpWiD6QyJ3DqCqRK7ih/.YNRVq5v5gH2DbMGziU1fi7Qjd7xWtIi', 1);

INSERT INTO `beneficiaries` (`id`, `reason_id`, `full_name`, `phone`, `notes`, `created_at`) VALUES
  (1, 3, 'أحمد التجريبي', '00-000-001', 'Sample record', '2026-02-10 09:00:00'),
  (2, 6, 'فاطمة النموذجية', '00-000-002', '', '2026-03-10 09:00:00'),
  (3, 9, 'يوسف النموذجي', '00-000-003', 'Sample student', '2026-04-10 09:00:00'),
  (4, 8, 'خالد المثال', '00-000-004', 'Sample teacher', '2026-05-10 09:00:00'),
  (5, 6, 'مريم الافتراضية', '00-000-005', '', '2026-06-10 09:00:00'),
  (6, 6, 'Sample Person One', '00-000-006', 'Made-up record', '2026-07-10 09:00:00'),
  (7, 9, 'Sample Person Two', '00-000-007', '', '2026-08-10 09:00:00'),
  (8, 3, 'Sample Person Three', '00-000-008', '', '2026-09-10 09:00:00'),
  (9, 9, 'Sample Student Three', '00-000-009', '', '2026-01-10 09:00:00'),
  (10, 8, 'Sample Person Four', '00-000-010', '', '2026-02-10 09:00:00'),
  (11, 6, 'Sample Person Five', '00-000-011', 'Made-up record', '2026-03-10 09:00:00'),
  (12, 3, 'Sample Person Six', '00-000-012', '', '2026-04-10 09:00:00');

-- (2 and 8 are parents of 3 and 9)
INSERT INTO `beneficiary_children` (`parent_id`, `child_id`, `child_name`) VALUES
  (2, 3, 'يوسف النموذجي'),
  (8, 9, 'Sample Student Three');

UPDATE `supports` SET `unit` = 'علبة' WHERE `id` = 1;
UPDATE `supports` SET `unit` = '$' WHERE `id` = 3;

INSERT INTO `beneficiary_supports` (`beneficiary_id`, `support_id`, `reason_id`, `amount`, `date_given`) VALUES
  (1, 1, 3, 2, '2025-03-15'),
  (1, 3, 3, 60, '2026-04-15'),
  (2, 3, 6, 70, '2025-05-15'),
  (2, 1, 6, 3, '2026-06-15'),
  (2, 3, 6, 70, '2025-07-15'),
  (3, 1, 9, 2, '2025-07-15'),
  (4, 3, 8, 90, '2025-09-15'),
  (4, 1, 8, 3, '2026-10-15'),
  (5, 1, 6, 2, '2025-11-15'),
  (5, 3, 6, 100, '2026-12-15'),
  (5, 1, 6, 4, '2025-01-15'),
  (6, 3, 6, 110, '2025-01-15'),
  (7, 1, 9, 2, '2025-03-15'),
  (7, 3, 9, 120, '2026-04-15'),
  (8, 3, 3, 130, '2025-05-15'),
  (8, 1, 3, 3, '2026-06-15'),
  (8, 3, 3, 130, '2025-07-15'),
  (9, 1, 9, 2, '2025-07-15'),
  (10, 3, 8, 150, '2025-09-15'),
  (10, 1, 8, 3, '2026-10-15'),
  (11, 1, 6, 2, '2025-11-15'),
  (11, 3, 6, 160, '2026-12-15'),
  (11, 1, 6, 4, '2025-01-15'),
  (12, 3, 3, 170, '2025-01-15');
