-- Whether the part code typed in a scan was REGISTERED for that machine at the moment of the scan (the user's request,
-- 2026-11-19: it must be visible in the database itself). 1 = registered (in production_monitoring.part_machine_approvals,
-- or approved in Settings -> Approvals), 0 = not registered, NULL = no part code (old scans) or scanned before this column.
-- Written by the app with every new scan; it is never changed afterwards, so it stays true even if the part is
-- registered later.
USE plan_board;

ALTER TABLE `scan_logs`
  ADD COLUMN `part_registered` tinyint(1) DEFAULT NULL AFTER `part_result`;

-- OPTIONAL, run only if you want the scans made BEFORE this migration filled in too. It reads the registrations as they
-- are NOW (not as they were at the scan), and a part approved in Settings -> Approvals counts as registered.
-- UPDATE plan_board.scan_logs s
--   JOIN plan_board.machines m ON m.id = s.machine_id
--   SET s.part_registered = (
--         EXISTS (SELECT 1 FROM production_monitoring.part_machine_approvals a
--                   JOIN production_monitoring.molding_masterlist p ON p.id = a.masterlist_id
--                  WHERE a.machineno = m.code COLLATE utf8mb4_general_ci
--                    AND REPLACE(REPLACE(UPPER(p.partcode), '-', ''), ' ', '') = REPLACE(REPLACE(UPPER(SUBSTRING_INDEX(s.part_code, '#', 1)), '-', ''), ' ', '') COLLATE utf8mb4_general_ci)
--      OR EXISTS (SELECT 1 FROM plan_board.part_approvals pa
--                  WHERE pa.machine_id = s.machine_id AND pa.status = 'approved'
--                    AND pa.part_key = REPLACE(REPLACE(UPPER(TRIM(SUBSTRING_INDEX(s.part_code, '#', 1))), '-', ''), ' ', ''))
--      )
--   WHERE s.part_code IS NOT NULL AND s.part_registered IS NULL;
