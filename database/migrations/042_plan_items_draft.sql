-- 042: Copy all from Day shift makes DRAFT runs on the Night plan (the user, 2026-12-07, option B): a draft is on the
-- Plan page only (not on the Dashboard, /board, alerts or the Excel) until the planner presses Save Line N or Save all.
-- Runs added by hand are never drafts (0).
-- Run in phpMyAdmin on the molding_daily_plan database BEFORE using this code: every Plan, Dashboard and Excel query reads is_draft.
ALTER TABLE `plan_items`
  ADD COLUMN `is_draft` tinyint(1) NOT NULL DEFAULT 0;
