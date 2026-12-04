-- Rename the database plan_board -> moldingdailyplan (the user's request, 2026-11-20).
-- MariaDB has no RENAME DATABASE, so the tables are moved into a new database. Data, keys and
-- foreign keys move with them; nothing is copied. Run in phpMyAdmin (SQL tab), then set
-- DB_NAME=moldingdailyplan in .env. The app fails to connect between those two steps.
--
-- RENAME TABLE is one atomic statement: if a table is missing, nothing moves. Check first with
--   SHOW TABLES FROM plan_board;
-- and remove from the list a table you never created (e.g. part_approvals if 015 was not run),
-- or add one that is listed there but not here.

CREATE DATABASE IF NOT EXISTS moldingdailyplan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

RENAME TABLE
  plan_board.production_lines   TO moldingdailyplan.production_lines,
  plan_board.machines           TO moldingdailyplan.machines,
  plan_board.users              TO moldingdailyplan.users,
  plan_board.plan_items         TO moldingdailyplan.plan_items,
  plan_board.scan_logs          TO moldingdailyplan.scan_logs,
  plan_board.material_resin_map TO moldingdailyplan.material_resin_map,
  plan_board.plan_notes         TO moldingdailyplan.plan_notes,
  plan_board.app_settings       TO moldingdailyplan.app_settings,
  plan_board.part_approvals     TO moldingdailyplan.part_approvals;

-- Only if the app logs in with its own MySQL user (not root): give it the same rights on the new
-- database, e.g. (replace the user name):
-- GRANT SELECT, INSERT, UPDATE, DELETE ON moldingdailyplan.* TO 'app_user'@'localhost';

-- When SHOW TABLES FROM plan_board; is empty, the old database can go:
-- DROP DATABASE plan_board;
