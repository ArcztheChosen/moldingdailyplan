-- 023: the Scanner asks the MOLD after the part (Machine -> Part -> Mold -> Material; the user, 2026-11-24).
-- mold        = what the MH typed or picked ("3"), NULL for scans made before this step existed.
-- mold_result = ok | wrong against the run's planned mold (plan_items.mold); NULL when the plan has no mold or the part
--               is not in the plan. A wrong mold also saves part_result = 'wrong' (the mold is part of the Part Code).
-- Safe to run before the new code: nothing reads these columns until then.

ALTER TABLE `scan_logs`
  ADD COLUMN `mold` varchar(10) DEFAULT NULL AFTER `part_result`,
  ADD COLUMN `mold_result` enum('ok','wrong') DEFAULT NULL AFTER `mold`;
