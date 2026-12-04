-- Parts run on a machine they are not registered for (production_monitoring.part_machine_approvals), and the super
-- admin's decision on them (the user's request, 2026-11-19). The Scanner accepts such a part code silently; when the
-- scan is saved, one row per machine and part is created here as "pending" (scans counts how many times it was scanned),
-- and Settings -> Approvals lets the super admin approve or reject it.
-- An approved row works like an approval INSIDE Plan Board only (the part is suggested for that machine from then on);
-- production_monitoring is never written to: engineering still has to register the part there.
-- part_key = the part code without the mold number, dashes and spaces ("158090600"), the same matching as the app.
USE plan_board;

CREATE TABLE IF NOT EXISTS `part_approvals` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `machine_id` int(10) unsigned NOT NULL,
  `machine_code` varchar(30) NOT NULL,
  `part_key` varchar(60) NOT NULL,
  `part_code` varchar(60) NOT NULL,
  `part_name` varchar(150) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `scans` int(10) unsigned NOT NULL DEFAULT 1,
  `requested_by` int(10) unsigned NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_scan_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `decided_by` int(10) unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_part_approval` (`machine_id`, `part_key`),
  KEY `idx_part_approval_status` (`status`),
  CONSTRAINT `fk_part_approval_machine` FOREIGN KEY (`machine_id`) REFERENCES `machines` (`id`),
  CONSTRAINT `fk_part_approval_requested` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_part_approval_decided` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
