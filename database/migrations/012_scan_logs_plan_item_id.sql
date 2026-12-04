-- The run (plan_items.id) a scan was for: picked by the typed part code, or by the resin after a wrong part.
-- A run is done when one scan has part_result = 'ok' and result = 'ok' for it (ScanService::doneRuns).
-- NULL = scanned before the run cards existed (those scans no longer count as done).
-- Run this in phpMyAdmin (database plan_board) BEFORE the Scanner, the Dashboard or /board is used again, or they fail on the missing column.
ALTER TABLE scan_logs ADD COLUMN plan_item_id INT UNSIGNED NULL AFTER machine_id;
