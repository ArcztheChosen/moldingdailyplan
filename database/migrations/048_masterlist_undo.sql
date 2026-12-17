-- Undo for Masterlist requests (the user, 2026-12-17). Run in phpMyAdmin on molding_daily_plan.
-- snapshot = what an approved New part created, so Undo can take exactly that back.
ALTER TABLE masterlist_requests
  MODIFY status ENUM('pending','approved','rejected','undone') NOT NULL DEFAULT 'pending',
  ADD COLUMN snapshot TEXT NULL;
