-- 047: the planner's cause and the held alert email (the user, 2026-12-16). Run AFTER 046, in phpMyAdmin (SQL tab) on the
-- molding_daily_plan database. Until it is run the alert emails go out at once, as before, and no pop-up shows.
ALTER TABLE mismatch_log
  ADD COLUMN it_operator VARCHAR(100) NULL,
  ADD COLUMN cause       VARCHAR(40)  NULL,
  ADD COLUMN cause_note  VARCHAR(200) NULL,
  ADD COLUMN verified_by VARCHAR(100) NULL,
  ADD COLUMN verified_at DATETIME     NULL,
  ADD COLUMN mailed_by   VARCHAR(100) NULL,
  ADD COLUMN mailed_at   DATETIME     NULL;

-- the rows recorded before this were emailed at once: never send them again
UPDATE mismatch_log SET mailed_at = first_seen;
