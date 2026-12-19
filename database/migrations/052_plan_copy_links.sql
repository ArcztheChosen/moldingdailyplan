-- Copy links (the user, 2026-12-19): when a planner copies a shift into another (Copy / Copy Line N), the link is kept here, so a run
-- added by hand to the SOURCE shift afterwards is added to the copy too, as a draft (not on the Board until its line is saved).
-- line_name = '' for Copy all lines, else the line copied ("Line 1"). One row per copy; copying again is the same row.
-- Run in phpMyAdmin on molding_daily_plan, after 051. Without it the Plan still works; runs just do not follow.
CREATE TABLE IF NOT EXISTS plan_copy_links (
  source_date  DATE         NOT NULL,
  source_shift VARCHAR(10)  NOT NULL,
  target_date  DATE         NOT NULL,
  target_shift VARCHAR(10)  NOT NULL,
  line_name    VARCHAR(60)  NOT NULL DEFAULT '',
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (source_date, source_shift, target_date, target_shift, line_name),
  KEY idx_target (target_date, target_shift)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
