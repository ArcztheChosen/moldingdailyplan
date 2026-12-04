-- Two fixes for the planner, found when a second part was added to the same machine (error 1062 on uq_plan_items).
-- Run in phpMyAdmin (SQL tab) on the Plan Board database, after 004 and 005. Safe to run more than once.
--
-- 1. The same part can run on a machine more than once in a day (one run after another, each with its own target and
--    kls), so (plan_date, machine_id, part_id) must not be unique. The first version of 004 created that key.
-- 2. material_id (the resin id) must allow NULL: rows made by the planner have no resin id (it is worked out from the
--    part's material). The first version of 004 did not change the column, so it was still NOT NULL, filled itself with 0
--    and the second row of a machine collided on uq_plan_items (plan_date, machine_id, material_id).
--    The UPDATE turns those 0 into NULL.

USE plan_board;

ALTER TABLE `plan_items` DROP INDEX IF EXISTS `uq_plan_part`;

ALTER TABLE `plan_items` MODIFY `material_id` int(11) DEFAULT NULL;

UPDATE `plan_items` SET `material_id` = NULL WHERE `part_id` IS NOT NULL AND `material_id` = 0;
