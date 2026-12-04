-- 019: who is on each line of the Plan page right now, and who edited each line last (the user, 2026-11-23, option C).
-- Run in phpMyAdmin (SQL tab) on the moldingdailyplan database BEFORE using the code that reads these tables.
-- Before it is run the Plan page still works: no initials on the line tabs, no "Last edit" line.
--
-- planner_presence: ONE row per user (overwritten every 20 s while a Plan or machine page is open). A row older than
-- 60 s means the person left; old rows are simply ignored, so the table never grows past the number of users.
-- plan_line_edits: ONE row per shift and line (overwritten by every add, edit or remove of a run on that line), so a
-- removed run still counts as the last edit.

USE moldingdailyplan;

CREATE TABLE IF NOT EXISTS `planner_presence` (
  `user_id`      int(10) unsigned NOT NULL,
  `plan_date`    date NOT NULL,
  `shift`        enum('day','night') NOT NULL,
  `line_id`      int(10) unsigned NOT NULL,
  `machine_code` varchar(30) DEFAULT NULL COMMENT 'the machine page that is open, NULL = the Plan page',
  `seen_at`      timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  KEY `ix_planner_presence_shift` (`plan_date`, `shift`, `seen_at`),
  CONSTRAINT `fk_planner_presence_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `plan_line_edits` (
  `plan_date`    date NOT NULL,
  `shift`        enum('day','night') NOT NULL,
  `line_id`      int(10) unsigned NOT NULL,
  `user_id`      int(10) unsigned NOT NULL,
  `machine_code` varchar(30) NOT NULL,
  `action`       enum('add','edit','remove') NOT NULL,
  `edited_at`    timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`plan_date`, `shift`, `line_id`),
  CONSTRAINT `fk_plan_line_edits_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
