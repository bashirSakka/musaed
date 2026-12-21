-- Roles and permissions: each admin gets one role, and a role is a list of permissions.
-- Every admin that exists already becomes a Super admin, so nobody loses access they had.
-- Back up first, then run once, before using the matching version of the code:
--   mysql -u root -p furqan < database/migrations/004_roles.sql
-- Running it twice stops at the first statement and changes nothing.

SET NAMES utf8mb4;

CREATE TABLE `roles` (
  `id`       INT          NOT NULL AUTO_INCREMENT,
  `name`     VARCHAR(50)  NOT NULL,
  `is_super` TINYINT(1)   NOT NULL DEFAULT 0, -- every permission, now and later, and managing admins
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `role_permissions` (
  `role_id`    INT         NOT NULL,
  `permission` VARCHAR(40) NOT NULL,
  PRIMARY KEY (`role_id`, `permission`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `roles` (`id`, `name`, `is_super`) VALUES
  (1, 'Super admin', 1),
  (2, 'Manager', 0),
  (3, 'Data entry', 0),
  (4, 'Messenger', 0),
  (5, 'Viewer', 0);

INSERT INTO `role_permissions` (`role_id`, `permission`) VALUES
  (2, 'view_people'), (2, 'edit_people'), (2, 'record_support'), (2, 'archive_people'),
  (2, 'view_reports'), (2, 'send_messages'), (2, 'manage_lists'),
  (3, 'view_people'), (3, 'edit_people'), (3, 'record_support'),
  (4, 'view_people'), (4, 'view_reports'), (4, 'send_messages'),
  (5, 'view_people'), (5, 'view_reports');

-- An admin without a role can do nothing
ALTER TABLE `users`
  ADD COLUMN `role_id` INT DEFAULT NULL AFTER `password_hash`,
  ADD KEY `fk_users_role` (`role_id`),
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

UPDATE `users` SET `role_id` = 1;
