-- Who the support came from (a donor or organization): a list kept in Settings, and a source on each support record.
-- Records made before this have no source. Back up first, then run once, before using the matching version of the code:
--   mysql -u root -p furqan < database/migrations/003_support_sources.sql
-- Running it twice stops at the first statement and changes nothing.

SET NAMES utf8mb4;

CREATE TABLE `support_sources` (
  `id`   INT          NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `beneficiary_supports`
  ADD COLUMN `source_id` INT DEFAULT NULL AFTER `reason_id`,
  ADD KEY `fk_bs_source` (`source_id`),
  ADD CONSTRAINT `fk_bs_source` FOREIGN KEY (`source_id`)
    REFERENCES `support_sources` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
