-- Conversion Monitoring (the user, 2026-12-17). Run in phpMyAdmin on molding_daily_plan, after 049.
-- One row per Plan run with a Priority: what the planner / admin types on /conversion. The run itself (machine, part,
-- priority, date, shift) stays in plan_items; removing the run removes its row here.
-- Written to match the table already made on this PC (2026-12-17); IF NOT EXISTS leaves that one alone.
-- plan_ct is not used: the Plan cycle time comes from planner_masterlist.cycle_time (049).
CREATE TABLE IF NOT EXISTS conversion_logs (
  plan_item_id   INT UNSIGNED NOT NULL PRIMARY KEY,
  startup_plan   TIME NULL,
  startup_leader TIME NULL,
  startup_actual TIME NULL,
  sample_plan    TIME NULL,
  sample_actual  TIME NULL,
  line_in_charge VARCHAR(100) NULL,
  maintenance    VARCHAR(100) NULL,
  line_leader    VARCHAR(100) NULL,
  plan_ct        DECIMAL(7,2) NULL,
  actual_ct      DECIMAL(7,2) NULL,
  remarks        VARCHAR(255) NULL,
  updated_by     INT UNSIGNED NULL,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (plan_item_id) REFERENCES plan_items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
