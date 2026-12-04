-- Shifts: Day (07:00-19:00) and Night (19:00-07:00). Each shift has its own plan, and each scan belongs to a shift.
-- Run in phpMyAdmin (SQL tab) on the Plan Board database, BEFORE the Plan page, Dashboard or Scanner is used again
-- (the app now reads and writes the `shift` column). Existing rows become Day shift. Safe to run more than once.

USE plan_board;

ALTER TABLE `plan_items` ADD COLUMN IF NOT EXISTS `shift` enum('day','night') NOT NULL DEFAULT 'day' AFTER `plan_date`;
ALTER TABLE `scan_logs`  ADD COLUMN IF NOT EXISTS `shift` enum('day','night') NOT NULL DEFAULT 'day' AFTER `date_scanned`;

-- The same machine and resin may be planned in both shifts, so the old unique key must include the shift.
ALTER TABLE `plan_items` DROP INDEX IF EXISTS `uq_plan_items`;
ALTER TABLE `plan_items` ADD UNIQUE KEY `uq_plan_items` (`plan_date`, `shift`, `machine_id`, `material_id`);

ALTER TABLE `scan_logs` ADD KEY IF NOT EXISTS `idx_scan_logs_machine_shift` (`machine_id`, `date_scanned`, `shift`);
