-- Optional lookup values from the 2026-04-26 dump. No personal data.
-- Usage: mysql -u root -p furqan < database/seed.sql

SET NAMES utf8mb4;

INSERT IGNORE INTO `support_reason` (`id`, `name`) VALUES
  (3, 'أحباب المسجد'),
  (6, 'فقير'),
  (8, 'أستاذ كتاب'),
  (9, 'طالب كتاب');

INSERT IGNORE INTO `supports` (`id`, `name`, `description`) VALUES
  (1, 'حفاضات', ''),
  (3, 'مال', '');
