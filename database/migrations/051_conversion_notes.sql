-- Conversion Monitoring notes (the user, 2026-12-18): the yellow note on a column header, like the comments of the planner's
-- CONVERSION MONITORING.xlsx. Made with the Note button; shown on the Preview, on the table's header and in the .xlsx.
-- One row per column (column_key = a key of ConversionMonitor::COLUMNS). An empty note = the column has no note (it also
-- hides the Excel's own default note of that column). Run in phpMyAdmin on molding_daily_plan, after 050.
CREATE TABLE IF NOT EXISTS conversion_notes (
  column_key  VARCHAR(20)  NOT NULL PRIMARY KEY,
  note        TEXT         NOT NULL,
  updated_by  INT UNSIGNED NULL,
  updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
