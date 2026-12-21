-- Donations: what each donor gave, and contact details for donors.
-- Donors are the sources kept in Settings, so support records already linked to a source stay linked.
-- Run after 004_roles.sql. Back up first, then run once, before using the matching version of the code:
--   mysql -u root -p furqan < database/migrations/005_donations.sql
-- Running it twice stops at the first statement and changes nothing.

SET NAMES utf8mb4;

-- Each gift received from a donor
CREATE TABLE `donations` (
  `id`             INT           NOT NULL AUTO_INCREMENT,
  `source_id`      INT           NOT NULL, -- the donor
  `support_id`     INT           NOT NULL, -- what was given, e.g. money; its unit applies to the amount
  `amount`         DECIMAL(10,2) NOT NULL,
  `date_received`  DATE          NOT NULL,
  `beneficiary_id` INT           DEFAULT NULL, -- set when the donor asked for it to go to one person
  `notes`          TEXT          DEFAULT NULL,
  `created_by`     INT           DEFAULT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by`     INT           DEFAULT NULL,
  `updated_at`     DATETIME      DEFAULT NULL,
  `deleted_at`     DATETIME      DEFAULT NULL, -- set when deleted; it can be restored
  PRIMARY KEY (`id`),
  KEY `fk_don_source` (`source_id`),
  KEY `fk_don_support` (`support_id`),
  KEY `fk_don_beneficiary` (`beneficiary_id`),
  KEY `date_received` (`date_received`),
  CONSTRAINT `fk_don_source` FOREIGN KEY (`source_id`)
    REFERENCES `support_sources` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_don_support` FOREIGN KEY (`support_id`)
    REFERENCES `supports` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_don_beneficiary` FOREIGN KEY (`beneficiary_id`)
    REFERENCES `beneficiaries` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_don_created_by` FOREIGN KEY (`created_by`)
    REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_don_updated_by` FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- How to reach a donor
ALTER TABLE `support_sources`
  ADD COLUMN `phone` VARCHAR(50) DEFAULT NULL AFTER `name`,
  ADD COLUMN `notes` TEXT        DEFAULT NULL AFTER `phone`;

-- Managers can see and record donations; viewers can see them
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (2, 'view_donations'), (2, 'record_donations'),
  (5, 'view_donations');
