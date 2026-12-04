-- The part code the scanner user typed in step 2 of the Scanner (machine -> part code -> resin), and whether it is a
-- part planned for that machine in this shift (ok / wrong). A wrong part does not stop the resin step; it is logged on
-- the same row as the resin scan. NULL = scanned before this step existed. (Run by the user, 2026-11-16.)
ALTER TABLE scan_logs
  ADD COLUMN part_code VARCHAR(60) NULL AFTER planned_ids,
  ADD COLUMN part_result ENUM('ok', 'wrong') NULL AFTER part_code;
