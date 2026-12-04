-- 028: undo the cavity / PW / RW that the first version of 027 COPIED from mold #1 into three molds whose Excel row had
-- machine codes in the number columns (the user, 2026-12-01: each mold has its own numbers; the planner fills them on
-- Plan -> Masterlist). Until then Mats is typed by hand for these molds.
-- Run on molding_daily_plan. Expect 3 rows affected (0 if the database was loaded with the corrected 027).

UPDATE planner_masterlist SET cavity = NULL, pw = NULL, rw = NULL
WHERE (part_key = '158090600' AND mold IN (2, 3)) OR (part_key = 'PH1882970640' AND mold = 2);
