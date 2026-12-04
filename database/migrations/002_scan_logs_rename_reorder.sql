-- scan_logs: rename raw_qr to qr_code, add date_scanned (date only), and put the columns in this order:
--   id, user_id, machine_id, material_id, result, qr_code, date_scanned, planned_ids, scanned_at
-- Safe on a table that already has rows (the existing rows get date_scanned from their scanned_at).
-- Run in phpMyAdmin (SQL tab) AFTER 001_scanner_tables.sql. Run it once.

USE plan_board;

-- 1. New column, filled for the rows that already exist.
ALTER TABLE `scan_logs` ADD COLUMN `date_scanned` date NULL AFTER `raw_qr`;
UPDATE `scan_logs` SET `date_scanned` = DATE(`scanned_at`);

-- 2. Rename and reorder.
ALTER TABLE `scan_logs`
  MODIFY `user_id`     int(10) unsigned NOT NULL AFTER `id`,
  MODIFY `machine_id`  int(10) unsigned NOT NULL AFTER `user_id`,
  MODIFY `material_id` int(11) DEFAULT NULL AFTER `machine_id`,
  MODIFY `result`      varchar(20) NOT NULL AFTER `material_id`,
  CHANGE `raw_qr` `qr_code` varchar(100) NOT NULL AFTER `result`,
  MODIFY `date_scanned` date NOT NULL AFTER `qr_code`,
  MODIFY `planned_ids` varchar(100) DEFAULT NULL AFTER `date_scanned`,
  MODIFY `scanned_at`  timestamp NOT NULL DEFAULT current_timestamp() AFTER `planned_ids`;

-- 3. Index for the dashboard: the latest scan of each machine for one day.
ALTER TABLE `scan_logs` ADD KEY `idx_scan_logs_machine_date` (`machine_id`, `date_scanned`);
