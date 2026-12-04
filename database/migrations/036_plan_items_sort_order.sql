-- 036: the order of a machine's runs, set by dragging on the Plan page (the user, 2026-12-02, option A).
-- Run in phpMyAdmin on `molding_daily_plan` BEFORE the code that reads it is used (else every page with a plan fails).
-- Runs are listed by sort_order, then id: every existing run keeps 0, so it keeps today's order (the order they were added).
-- A new run gets the machine's highest sort_order + 1 (last); dragging writes 1, 2, 3 ... for that machine and shift.

ALTER TABLE `plan_items`
  ADD `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER `priority`;
