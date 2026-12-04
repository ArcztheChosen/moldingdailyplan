-- Base tables of the Plan Board database. Run ONCE on a new server; they already exist on the development PC.
-- Run in phpMyAdmin (SQL tab). Create the database first: CREATE DATABASE plan_board CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE plan_board;

CREATE TABLE `production_lines` (
  `id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_production_lines_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `machines` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `line_id` tinyint(3) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_machines_code` (`code`),
  KEY `fk_machines_line` (`line_id`),
  CONSTRAINT `fk_machines_line` FOREIGN KEY (`line_id`) REFERENCES `production_lines` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `role` enum('admin','planner','scanner') NOT NULL DEFAULT 'scanner',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_employee_id` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Line 1 and its 19 machines (read from the planner's Excel; confirm before using in production).
INSERT INTO production_lines (name) VALUES ('Line 1');
SET @line1 = LAST_INSERT_ID();

INSERT INTO machines (line_id, code, sort_order) VALUES
  (@line1, '1S3B',   1),  (@line1, '2S3B',   2),  (@line1, '3S3B',   3),
  (@line1, '4S3B',   4),  (@line1, '5S3B',   5),  (@line1, '6S3B',   6),
  (@line1, '7S3B',   7),  (@line1, '1S3S',   8),  (@line1, '6AS5iB', 9),
  (@line1, '1NEX5', 10),  (@line1, '2NEX5', 11),  (@line1, '1S5A',  12),
  (@line1, '2S5A',  13),  (@line1, '1S5B',  14),  (@line1, '2S5B',  15),
  (@line1, '3A5A',  16),  (@line1, '4A5A',  17),  (@line1, '4S10B', 18),
  (@line1, '2S10B', 19);

-- Add the real users yourself (employee ids come from the company), for example:
-- INSERT INTO users (employee_id, full_name, role) VALUES ('<employee id>', '<full name>', 'admin');
