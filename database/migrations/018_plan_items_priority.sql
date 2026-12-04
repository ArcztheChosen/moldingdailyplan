-- The priority of a run, 1 to 7 (NULL = none): the blue numbered circles of the planner's Excel (Book1). The planner picks it
-- on the Plan machine page beside the status; the Dashboard, /board and the Excel show it.
-- Run in phpMyAdmin (SQL tab), ONCE, BEFORE using the Plan page, the Dashboard, /board, the Scanner or the Excel again:
-- they all read this column and fail on it while it is missing.

USE moldingdailyplan;

ALTER TABLE `plan_items`
  ADD COLUMN `priority` tinyint unsigned DEFAULT NULL AFTER `status_name`;
