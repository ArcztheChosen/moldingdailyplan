-- Planner input: a plan item now comes from a part, and its resin follows from the part's material.
-- Run in phpMyAdmin (SQL tab) on the Plan Board database. Run it ONCE (the ALTER fails if the columns already exist).
-- Run it BEFORE using the Scanner or the Dashboard again: both now read these columns and the new table.
--
-- part_id is the id of production_monitoring.molding_masterlist (read directly, never copied).
-- material_id (the resin id) becomes optional: rows made by the planner leave it empty, and the app resolves the resin
-- from the part's material text (link in material_resin_map, otherwise an exact name match in trcsystem). Rows inserted
-- by SQL with a material_id keep working.
-- target and kls are typed by the planner, as text like in the Excel ("23 000 / CONT", "50 KGS / 90 KGS").
-- Where kls will come from is not known yet.
-- material_resin_map: a link from a material text to a resin id for the names that do not match exactly. Nothing fills it
-- yet; add a row by SQL until there is a screen for it.

USE plan_board;

ALTER TABLE `plan_items`
  MODIFY `material_id` int(11) DEFAULT NULL,
  ADD COLUMN `part_id` int(11) DEFAULT NULL AFTER `material_id`,
  ADD COLUMN `target` varchar(100) DEFAULT NULL AFTER `part_id`,
  ADD COLUMN `kls` varchar(50) DEFAULT NULL AFTER `target`;

CREATE TABLE `material_resin_map` (
  `material_text` varchar(150) NOT NULL,
  `resin_id` int(11) NOT NULL,
  PRIMARY KEY (`material_text`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
