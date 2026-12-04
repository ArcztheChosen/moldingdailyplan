-- The status (the colored header cell of the planner's Excel) belongs to each RUN of a machine, not to the whole
-- machine: Run 1 can be CONTINUOUS RUNNING and Run 2 N.S. CONVERSION. The planner sets it in the Plan page.
-- Run in phpMyAdmin (SQL tab) on the Plan Board database, ONCE. Run it BEFORE using the Plan page or the Dashboard
-- again: both read these columns.
--
-- status is a key from app/Config/machine_statuses.php (the 12 statuses and their colors live in the code).
-- status_name is a readable copy for people looking at the table; the app does not trust it.
-- Empty means no status set.
--
-- If you already ran the first version of this file (it created a table machine_status), that table is not used any
-- more. Remove it with:  DROP TABLE `plan_board`.`machine_status`;

USE plan_board;

ALTER TABLE `plan_items`
  ADD COLUMN `status` varchar(40) DEFAULT NULL AFTER `kls`,
  ADD COLUMN `status_name` varchar(60) DEFAULT NULL AFTER `status`;
