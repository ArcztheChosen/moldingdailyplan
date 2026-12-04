-- The set number of a run, the "#3" of the Excel's CODE cell ("1580906-00 #3"). The planner types it in the Plan page;
-- the print sheet shows it after the part code.
-- Run in phpMyAdmin (SQL tab) on the Plan Board database, ONCE. Run it BEFORE using the Plan page again
-- (the Scanner and the Dashboard do not read this column, so they keep working either way).

USE plan_board;

ALTER TABLE `plan_items`
  ADD COLUMN `set_no` varchar(10) DEFAULT NULL AFTER `part_code`;
