-- Notes of the plan, shared by every planner and admin (the user's request, 2026-11-17: a second planner account must
-- see the same notes). Until now the notes lived only in one browser (localStorage). One row per note; each shift has
-- its own notes. `line` is the line number the note sits beside (3, 5 or 7 in the Excel), NULL while it is not placed.
-- Run in phpMyAdmin (SQL tab) on the Plan Board database BEFORE the Notes page or the Excel download is used again.
-- Safe to run more than once.

USE plan_board;

CREATE TABLE IF NOT EXISTS `plan_notes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `plan_date` date NOT NULL,
  `shift` enum('day','night') NOT NULL,
  `line` tinyint(3) unsigned NULL,
  `text` varchar(200) NOT NULL,
  `updated_by` int(10) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_plan_notes_shift` (`plan_date`, `shift`),
  CONSTRAINT `fk_plan_notes_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
