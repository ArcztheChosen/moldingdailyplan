-- plan_items held only ids. This adds the names next to them so a person reading the table in phpMyAdmin can see
-- what each row is: machine_code, part_code, part_name and material (the part's material text).
-- Run in phpMyAdmin (SQL tab) on the Plan Board database, AFTER 004_planner_tables.sql. Run it ONCE.
--
-- The app writes these columns when the planner adds a part. They are a readable copy only: the Scanner and the
-- Dashboard still read the machine, the part and the resin from their own tables by id. The resin is not copied
-- here on purpose: it is worked out from the material each time (material_resin_map or an exact name match), so a
-- link added later applies at once. material_id stays empty for rows made by the planner.
-- The three UPDATEs at the end fill the names of rows that already exist (for example the test rows inserted by SQL).
-- They only read the other databases and only change empty cells of plan_items.

USE plan_board;

ALTER TABLE `plan_items`
  ADD COLUMN `machine_code` varchar(30) DEFAULT NULL AFTER `machine_id`,
  ADD COLUMN `part_code` varchar(50) DEFAULT NULL AFTER `part_id`,
  ADD COLUMN `part_name` varchar(150) DEFAULT NULL AFTER `part_code`,
  ADD COLUMN `material` varchar(150) DEFAULT NULL AFTER `part_name`;

UPDATE `plan_items` p
  JOIN `machines` m ON m.id = p.machine_id
  SET p.machine_code = m.code
  WHERE p.machine_code IS NULL;

UPDATE `plan_items` p
  JOIN `production_monitoring`.`molding_masterlist` m ON m.id = p.part_id
  SET p.part_code = m.partcode, p.part_name = TRIM(m.partname), p.material = TRIM(m.material)
  WHERE p.part_id IS NOT NULL AND p.part_code IS NULL;

UPDATE `plan_items` p
  JOIN `trcsystem`.`molding_resin_masterlist` r ON r.id = p.material_id
  SET p.material = r.partcode
  WHERE p.part_id IS NULL AND p.material IS NULL;
