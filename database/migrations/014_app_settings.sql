-- System-wide switches set by the super admin on the Settings page (the user's request, 2026-11-17).
-- One row per setting; a missing row means the default written in app/Services/AppSettings.php.
-- First setting: board_hover_zoom = 1 (on) / 0 (off): a card on the Machine board (/board) grows a little under the mouse.
USE plan_board;

CREATE TABLE IF NOT EXISTS `app_settings` (
  `name` varchar(50) NOT NULL,
  `value` varchar(255) NOT NULL,
  `updated_by` int(10) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`name`),
  CONSTRAINT `fk_app_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
