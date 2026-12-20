-- Family links by id, units for support types, archiving instead of deleting, and a change history.
-- BACK UP FIRST. This moves `child_in_kottab` into the new `beneficiary_children` table and drops the old column.
-- Run once, together with the matching version of the code:
--   mysql -u root -p furqan < database/migrations/002_data_flow.sql
-- Running it twice stops at the first statement and changes nothing.

SET NAMES utf8mb4;

CREATE TABLE `beneficiary_children` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `parent_id`  INT          NOT NULL,
  `child_id`   INT          DEFAULT NULL,
  `child_name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_child` (`parent_id`, `child_id`),
  KEY `fk_bc_child` (`child_id`),
  CONSTRAINT `fk_bc_parent` FOREIGN KEY (`parent_id`)
    REFERENCES `beneficiaries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bc_child` FOREIGN KEY (`child_id`)
    REFERENCES `beneficiaries` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Same match the app used until now: the child's name equals another person's full name.
-- Names that match nobody are kept as text.
INSERT INTO `beneficiary_children` (`parent_id`, `child_id`, `child_name`)
SELECT p.`id`, c.`id`, p.`child_in_kottab`
FROM `beneficiaries` p
LEFT JOIN `beneficiaries` c ON c.`full_name` = p.`child_in_kottab` AND c.`id` <> p.`id`
WHERE TRIM(p.`child_in_kottab`) <> '';

CREATE TABLE `activity_log` (
  `id`             INT         NOT NULL AUTO_INCREMENT,
  `user_id`        INT         DEFAULT NULL,
  `username`       VARCHAR(50) NOT NULL,
  `action`         VARCHAR(40) NOT NULL,
  `beneficiary_id` INT         NOT NULL,
  `details`        TEXT        DEFAULT NULL,
  `created_at`     TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_log_user` (`user_id`),
  KEY `fk_log_beneficiary` (`beneficiary_id`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_log_beneficiary` FOREIGN KEY (`beneficiary_id`)
    REFERENCES `beneficiaries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `supports` ADD COLUMN `unit` VARCHAR(50) DEFAULT NULL AFTER `name`;

ALTER TABLE `beneficiary_supports` ADD COLUMN `deleted_at` DATETIME DEFAULT NULL;

-- Two different people may share a name, so it is no longer unique
ALTER TABLE `beneficiaries`
  DROP INDEX `full_name`,
  ADD KEY `full_name` (`full_name`),
  DROP COLUMN `child_in_kottab`,
  ADD COLUMN `deleted_at` DATETIME DEFAULT NULL;
