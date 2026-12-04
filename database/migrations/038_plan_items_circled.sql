-- 038: a run can be CIRCLED (the user, 2026-12-03): the planner's printed sheet draws a red ring around a run.
-- The Plan's "Circle" button, in the Marks group with "★ Critical" (option B), sets this flag; the Excel and the
-- Sheet preview draw a red ring around the run's NAME..MATS cells. Run this BEFORE using the new code.

ALTER TABLE plan_items
  ADD COLUMN is_circled TINYINT(1) NOT NULL DEFAULT 0 AFTER is_critical;
