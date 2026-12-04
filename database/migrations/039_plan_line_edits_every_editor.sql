-- 039: PLANNED BY lists EVERY person who edited a line in a shift, not only the last one (the user, 2026-12-04:
-- "minsan magiging dalawa yan"). plan_line_edits keeps one row per shift, line AND user (was one row per shift and
-- line, overwritten by every edit). The Plan page's "Last edit" still reads the newest row of the line.
-- Run in phpMyAdmin (SQL tab) on the molding_daily_plan database BEFORE using the new code. Rows already there stay.

ALTER TABLE plan_line_edits
  DROP PRIMARY KEY,
  ADD PRIMARY KEY (`plan_date`, `shift`, `line_id`, `user_id`);
