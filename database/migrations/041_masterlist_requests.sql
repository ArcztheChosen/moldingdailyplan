-- 041: requests from Plan -> Masterlist that the super admin or a sub admin approves in Settings -> Approvals
-- (the user, 2026-12-04): kind 'add' = a planner's NEW part + mold (the whole typed row in `data`; Approve adds it to
-- planner_masterlist and links its material in molding_resin.part_resins), kind 'material' = a planner's change of
-- the material of a part already in part_resins (Approve writes old -> new). The super / sub admin's own adds and
-- changes are saved at once (no row here).
-- Already run by the user on 2026-12-04. Run in phpMyAdmin on the molding_daily_plan database BEFORE using Add or the Material dropdown in the Masterlist.
-- (An earlier draft of 041 made a table `material_changes`; if you ran it, it is unused: DROP TABLE material_changes;)
CREATE TABLE IF NOT EXISTS `masterlist_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kind` enum('add','material') NOT NULL,
  `part_key` varchar(60) NOT NULL,           -- ScanService::normPart of the part code
  `part_code` varchar(60) NOT NULL,
  `part_name` varchar(150) DEFAULT NULL,
  `mold` int(10) unsigned DEFAULT NULL,      -- add: the Mold # asked for
  `extra` varchar(20) NOT NULL DEFAULT '',   -- add: ELASTOMER / SHAFT
  `data` text DEFAULT NULL,                  -- add: the typed row as JSON (cavity, pw, rw, machines, material)
  `old_resin_id` int(11) DEFAULT NULL,       -- material: molding_resin.masterlist id now in part_resins
  `new_resin_id` int(11) DEFAULT NULL,       -- the material picked (add and material)
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `requested_by` int(10) unsigned NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `decided_by` int(10) unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_masterlist_requests_status` (`status`),
  KEY `idx_masterlist_requests_part` (`part_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
