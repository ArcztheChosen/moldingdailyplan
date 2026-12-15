-- 046: the record of every machine that was Different from plan (the user, 2026-12-15: "ilang times nagkakaroon ng pagkakamali").
-- Written by the every-minute job (MailJobs::run -> MismatchRecord::capture), one row per alert (the alert's own key, so a
-- later sack on the same machine is another time). fixed_at / fixed_by: the machine is no longer different because the plan
-- was changed (the line's newest editor in plan_line_edits); empty = still different (Open).
-- Run in phpMyAdmin (SQL tab) on the molding_daily_plan database BEFORE using the new code: without it the Record page
-- says to run 046, and nothing is recorded.
CREATE TABLE IF NOT EXISTS mismatch_log (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  alert_key       VARCHAR(190) NOT NULL,
  shift_date      DATE NOT NULL,
  shift           ENUM('day','night') NOT NULL,
  line            VARCHAR(40) NOT NULL,
  machine         VARCHAR(30) NOT NULL,
  part_code       VARCHAR(60) NULL,
  part_name       VARCHAR(150) NULL,
  plan_material   VARCHAR(150) NULL,
  loaded_material VARCHAR(150) NULL,
  why             VARCHAR(12) NULL COMMENT 'wrong | unknown | part | both (what was different)',
  mh              VARCHAR(100) NULL,
  loaded_at       VARCHAR(30) NULL,
  first_seen      DATETIME NOT NULL,
  fixed_at        DATETIME NULL,
  fixed_by        VARCHAR(100) NULL,
  UNIQUE KEY uq_mismatch_key (alert_key),
  KEY ix_mismatch_shift (shift_date, shift),
  KEY ix_mismatch_machine (line, machine)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
