-- 045: who gets the alert email, and for which lines (the user, 2026-12-10: "kung saan line"; Settings -> Alerts, grid C).
-- line_ids = production_lines ids "1,2,7"; an address with none gets nothing.
-- Run in phpMyAdmin on the molding_daily_plan database BEFORE using the new code: without it the Email receivers card shows "Run 045".
CREATE TABLE IF NOT EXISTS alert_email_receivers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  line_ids VARCHAR(100) NOT NULL DEFAULT '',
  updated_by INT UNSIGNED NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_alert_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
