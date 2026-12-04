-- 037: remove the 3 test runs made on 2026-12-02 to test "material in the machine" (localhost only).
-- 1007 = 1T18S Night, 1008 = 4AS15iA Day, 1009 = 1T18S Day Run 2. None has a scan.
-- Run 1002 (1T18S Day, real, 6 scans) stays; its sort_order goes back to 0 (the order runs were added).

DELETE FROM `plan_items`
WHERE `id` IN (1007, 1008, 1009)
  AND NOT EXISTS (SELECT 1 FROM `scan_logs` s WHERE s.`plan_item_id` = `plan_items`.`id`);

UPDATE `plan_items` SET `sort_order` = 0 WHERE `id` = 1002;
