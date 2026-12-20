-- Furqan database schema
-- Source: phpMyAdmin dump of the `furqan` database (MariaDB 10.4, 2026-04-26),
-- rewritten as plain CREATE TABLE statements. Structure only; no beneficiary data.
-- Works on MySQL 8+ and MariaDB 10.4+.
--
-- Usage:
--   mysql -u root -p < database/schema.sql
--   mysql -u root -p furqan < database/seed.sql   (optional lookup values)

CREATE DATABASE IF NOT EXISTS `furqan`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `furqan`;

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
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- People receiving support.
-- `child_in_kottab` holds the child's full name as free text; the app links a
-- parent to a child by matching it against another row's `full_name`.
CREATE TABLE IF NOT EXISTS `beneficiaries` (
  `id`              INT          NOT NULL AUTO_INCREMENT,
  `reason_id`       INT          DEFAULT NULL,
  `full_name`       VARCHAR(255) NOT NULL,
  `phone`           VARCHAR(50)  DEFAULT NULL,
  `child_in_kottab` VARCHAR(255) DEFAULT NULL,
  `notes`           TEXT         DEFAULT NULL,
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `full_name` (`full_name`),
  UNIQUE KEY `child_in_kottab` (`child_in_kottab`),
  KEY `fk_beneficiaries_reason` (`reason_id`),
  CONSTRAINT `fk_beneficiaries_reason` FOREIGN KEY (`reason_id`)
    REFERENCES `support_reason` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Admin accounts that can sign in. Create one with: php bin/create_user.php <username>
CREATE TABLE IF NOT EXISTS `users` (
  `id`              INT          NOT NULL AUTO_INCREMENT,
  `username`        VARCHAR(50)  NOT NULL,
  `password_hash`   VARCHAR(255) NOT NULL,
  `failed_attempts` INT          NOT NULL DEFAULT 0,
  `locked_until`    DATETIME     DEFAULT NULL,
  `last_login_at`   DATETIME     DEFAULT NULL,
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Each time support is given to a beneficiary
CREATE TABLE IF NOT EXISTS `beneficiary_supports` (
  `id`             INT           NOT NULL AUTO_INCREMENT,
  `beneficiary_id` INT           NOT NULL,
  `support_id`     INT           NOT NULL,
  `reason_id`      INT           DEFAULT NULL,
  `amount`         DECIMAL(10,2) DEFAULT NULL,
  `date_given`     DATE          NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_bs_beneficiary` (`beneficiary_id`),
  KEY `fk_bs_support` (`support_id`),
  KEY `fk_bs_reason` (`reason_id`),
  CONSTRAINT `fk_bs_beneficiary` FOREIGN KEY (`beneficiary_id`)
    REFERENCES `beneficiaries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bs_support` FOREIGN KEY (`support_id`)
    REFERENCES `supports` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bs_reason` FOREIGN KEY (`reason_id`)
    REFERENCES `support_reason` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
