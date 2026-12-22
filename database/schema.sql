-- Furqan database schema
-- Source: phpMyAdmin dump of the `furqan` database (MariaDB 10.4, 2026-04-26),
-- rewritten as plain CREATE TABLE statements. Structure and the default admin roles; no beneficiary data.
-- Works on MySQL 8+ and MariaDB 10.4+.
--
-- Usage: create an empty utf8mb4 database (any name), then load this file into it:
--   mysql -u root -p furqan < database/schema.sql
--   mysql -u root -p furqan < database/seed.sql   (optional lookup values)

SET NAMES utf8mb4;

-- Reasons a beneficiary receives support (e.g. poor, kottab teacher, kottab student)
CREATE TABLE IF NOT EXISTS `support_reason` (
  `id`   INT          NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Types of support that can be given (e.g. money, diapers)
CREATE TABLE IF NOT EXISTS `supports` (
  `id`          INT          NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255) NOT NULL,
  `unit`        VARCHAR(50)  DEFAULT NULL, -- what amounts are counted in, e.g. $ or pack
  `default_amount` DECIMAL(10,2) DEFAULT NULL, -- filled in when support of this type is recorded
  `stock`       DECIMAL(10,2) DEFAULT NULL, -- how much is left; NULL when not counted. Donations add, support given takes away.
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Who support comes from (e.g. a donor or an organization). The donors on the Donations page.
CREATE TABLE IF NOT EXISTS `support_sources` (
  `id`    INT          NOT NULL AUTO_INCREMENT,
  `name`  VARCHAR(255) NOT NULL,
  `phone` VARCHAR(50)  DEFAULT NULL,
  `notes` TEXT         DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- People receiving support. Two people may share a name.
-- `deleted_at` is set when someone is archived; the app never deletes the row.
CREATE TABLE IF NOT EXISTS `beneficiaries` (
  `id`              INT          NOT NULL AUTO_INCREMENT,
  `reason_id`       INT          DEFAULT NULL,
  `full_name`       VARCHAR(255) NOT NULL,
  `phone`           VARCHAR(50)  DEFAULT NULL,
  `notes`           TEXT         DEFAULT NULL,
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at`      DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `full_name` (`full_name`),
  KEY `fk_beneficiaries_reason` (`reason_id`),
  CONSTRAINT `fk_beneficiaries_reason` FOREIGN KEY (`reason_id`)
    REFERENCES `support_reason` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- What an admin may do. A role is a list of permissions (see Config/permissions.php).
-- A Super admin role has every permission, including managing admins and roles.
CREATE TABLE IF NOT EXISTS `roles` (
  `id`       INT          NOT NULL AUTO_INCREMENT,
  `name`     VARCHAR(50)  NOT NULL,
  `is_super` TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id`    INT         NOT NULL,
  `permission` VARCHAR(40) NOT NULL,
  PRIMARY KEY (`role_id`, `permission`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- The default roles. The app needs the Super admin role (id 1) to create the first admin.
INSERT IGNORE INTO `roles` (`id`, `name`, `is_super`) VALUES
  (1, 'Super admin', 1),
  (2, 'Manager', 0),
  (3, 'Data entry', 0),
  (4, 'Messenger', 0),
  (5, 'Viewer', 0);

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (2, 'view_people'), (2, 'edit_people'), (2, 'record_support'), (2, 'archive_people'),
  (2, 'view_reports'), (2, 'send_messages'), (2, 'manage_lists'),
  (3, 'view_people'), (3, 'edit_people'), (3, 'record_support'),
  (4, 'view_people'), (4, 'view_reports'), (4, 'send_messages'),
  (5, 'view_people'), (5, 'view_reports');

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (2, 'view_donations'), (2, 'record_donations'),
  (5, 'view_donations');

-- Admin accounts that can sign in. Create the first one with: php bin/create_user.php <username>
-- and the rest in Settings > Admins. An admin without a role can do nothing.
CREATE TABLE IF NOT EXISTS `users` (
  `id`              INT          NOT NULL AUTO_INCREMENT,
  `username`        VARCHAR(50)  NOT NULL,
  `password_hash`   VARCHAR(255) NOT NULL,
  `role_id`         INT          DEFAULT NULL,
  `failed_attempts` INT          NOT NULL DEFAULT 0,
  `locked_until`    DATETIME     DEFAULT NULL,
  `last_login_at`   DATETIME     DEFAULT NULL,
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `fk_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Each time support is given to a beneficiary
CREATE TABLE IF NOT EXISTS `beneficiary_supports` (
  `id`             INT           NOT NULL AUTO_INCREMENT,
  `beneficiary_id` INT           NOT NULL,
  `support_id`     INT           NOT NULL,
  `reason_id`      INT           DEFAULT NULL,
  `source_id`      INT           DEFAULT NULL, -- who it came from, if known
  `amount`         DECIMAL(10,2) DEFAULT NULL,
  `date_given`     DATE          NOT NULL,
  `deleted_at`     DATETIME      DEFAULT NULL, -- set when the record is deleted; it can be restored
  PRIMARY KEY (`id`),
  KEY `fk_bs_beneficiary` (`beneficiary_id`),
  KEY `fk_bs_support` (`support_id`),
  KEY `fk_bs_reason` (`reason_id`),
  KEY `fk_bs_source` (`source_id`),
  CONSTRAINT `fk_bs_beneficiary` FOREIGN KEY (`beneficiary_id`)
    REFERENCES `beneficiaries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bs_support` FOREIGN KEY (`support_id`)
    REFERENCES `supports` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bs_reason` FOREIGN KEY (`reason_id`)
    REFERENCES `support_reason` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bs_source` FOREIGN KEY (`source_id`)
    REFERENCES `support_sources` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Children of a beneficiary. `child_id` is set when the child has their own record;
-- otherwise only `child_name` is known.
CREATE TABLE IF NOT EXISTS `beneficiary_children` (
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

-- Who changed what, and when. `details` is a JSON list of [field, old value, new value].
CREATE TABLE IF NOT EXISTS `activity_log` (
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

-- Each gift received from a donor. `beneficiary_id` is set when the donor asked for it to go to one person.
CREATE TABLE IF NOT EXISTS `donations` (
  `id`             INT           NOT NULL AUTO_INCREMENT,
  `source_id`      INT           NOT NULL, -- the donor
  `support_id`     INT           NOT NULL, -- what was given, e.g. money; its unit applies to the amount
  `amount`         DECIMAL(10,2) NOT NULL,
  `date_received`  DATE          NOT NULL,
  `beneficiary_id` INT           DEFAULT NULL,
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
