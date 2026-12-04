-- Tables for the Scanner page: the plan per machine per day, and the log of resin scans.
-- Run in phpMyAdmin (SQL tab) on the Plan Board database.
--
-- The resin master is NOT copied: it is the company's existing table trcsystem.molding_resin_masterlist
-- (database `trcsystem`, on the same MySQL server). material_id below is that table's `id`, which is also the first
-- field of the sack QR (112|25.00|V|3394). There is no foreign key to it: it belongs to another system.
-- The app's database user needs SELECT on trcsystem.molding_resin_masterlist.

USE plan_board;

CREATE TABLE `plan_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `plan_date` date NOT NULL,
  `machine_id` int(10) unsigned NOT NULL,
  `material_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plan_items` (`plan_date`, `machine_id`, `material_id`),
  CONSTRAINT `fk_plan_items_machine` FOREIGN KEY (`machine_id`) REFERENCES `machines` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `scan_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `scanned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(10) unsigned NOT NULL,
  `machine_id` int(10) unsigned NOT NULL,
  `raw_qr` varchar(100) NOT NULL,
  `material_id` int(11) DEFAULT NULL,
  `result` varchar(20) NOT NULL,
  `planned_ids` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_scan_logs_machine_time` (`machine_id`, `scanned_at`),
  CONSTRAINT `fk_scan_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_scan_logs_machine` FOREIGN KEY (`machine_id`) REFERENCES `machines` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
