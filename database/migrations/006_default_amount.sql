-- For each support type: a default amount, filled in for you when support of that type is recorded,
-- and how much is in stock (empty when not counted, e.g. money).
-- Run after 005_donations.sql. Back up first, then run once, before using the matching version of the code:
--   mysql -u root -p furqan < database/migrations/006_default_amount.sql
-- Running it twice stops at the first statement and changes nothing.

SET NAMES utf8mb4;

ALTER TABLE `supports` ADD COLUMN `default_amount` DECIMAL(10,2) DEFAULT NULL AFTER `unit`,
                       ADD COLUMN `stock` DECIMAL(10,2) DEFAULT NULL AFTER `default_amount`;
