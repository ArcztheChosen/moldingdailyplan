-- 031: remove the test rows left on 2026-12-02 (run in phpMyAdmin on molding_daily_plan; local only, not for the server).
-- Run 978 + approval request 16: made by Lab 08 before the madeRun bug fix, so they were not listed and Clear all kept them.
-- Scans 408 + 409: Claude's Scanner test (sacks SCANTEST1 / SCANTEST3) on Lab run 980, which Clear all already deleted.

DELETE FROM scan_logs WHERE id IN (408, 409) AND qr_code LIKE '%SCANTEST%';
DELETE FROM plan_items WHERE id = 978 AND plan_date = '2026-12-02' AND machine_code = '1S3B' AND part_code = '1548523-03';
DELETE FROM part_approvals WHERE id = 16 AND machine_code = '1S3B' AND part_code = '1548523-03' AND status = 'pending';
