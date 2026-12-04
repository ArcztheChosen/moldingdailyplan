-- 022: plan_items.set_no is renamed `mold` (the user, 2026-11-24: "mold na yun, hindi na set_no").
-- It is the mold number of a run, the "#3" of the Excel's CODE cell ("1580906-00 #3"). Data is kept.
-- Run in phpMyAdmin (SQL tab) on the app's database, ONCE, right when the matching code is in place:
-- the Plan page, the Scanner and the board read `mold` from then on and fail on the old name.

ALTER TABLE `plan_items`
  CHANGE COLUMN `set_no` `mold` varchar(10) DEFAULT NULL;
