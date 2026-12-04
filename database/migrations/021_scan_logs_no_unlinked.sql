-- 021: the scan result "unlinked" is gone (the user, 2026-11-24).
-- A plan material whose name is no resin name is "Different from plan" (result 'wrong') since 2026-11-24; scans saved
-- before that as 'unlinked' (1 row on 2026-11-24, scan #174) become 'wrong' too, so they show in Scan history and the
-- Alerts like any other mismatch.

UPDATE `scan_logs` SET `result` = 'wrong' WHERE `result` = 'unlinked';
