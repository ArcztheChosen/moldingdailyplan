-- 024: a run can be CRITICAL with any status (the user, 2026-11-25).
-- The Plan's "★ Critical" button next to Priority sets this flag. The CRITICAL status stays in the list and always
-- shows the star on its own, so old CRITICAL runs need no change.
-- Run this in phpMyAdmin on the app's database BEFORE using the new code (the Plan page reads this column).

ALTER TABLE plan_items
  ADD COLUMN is_critical TINYINT(1) NOT NULL DEFAULT 0 AFTER priority;
