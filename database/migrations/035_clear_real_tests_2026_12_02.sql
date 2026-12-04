-- 035: undo the REAL Scanner tests of 2026-12-02 on 4S3B (local only, not for a server). Run in phpMyAdmin.
-- Two runs on 4S3B (985 COVER ENCODER CR #1, 990 HOLDER ROLLER RETARD STRATOS #1), their approval requests, 4 scans,
-- and what the two Same as plan sacks took out of the molding_resin stock (sack 2600005: 25 kg V of 106; sack 2600003:
-- 15 kg M of 230; sack 2600020, not in `sacks`: 25 kg V of 106, scan 435). The balances go back to what they were before the tests.

-- A. molding_daily_plan
DELETE FROM `molding_daily_plan`.`scan_logs` WHERE id IN (421, 422, 433, 434, 435) AND machine_id = 4 AND date_scanned = '2026-12-02';
DELETE FROM `molding_daily_plan`.`part_approvals` WHERE id IN (20, 24) AND machine_code = '4S3B' AND status = 'pending';
DELETE FROM `molding_daily_plan`.`plan_items` WHERE id IN (985, 990) AND machine_code = '4S3B' AND plan_date = '2026-12-02';

-- B. molding_resin (the stock)
DELETE FROM `molding_resin`.`sack_movements` WHERE id IN (28, 31) AND reference = '4S3B' AND note LIKE 'Loaded into machine%';
DELETE FROM `molding_resin`.`stock_transactions` WHERE id IN (31, 36, 37) AND reference = '4S3B' AND note LIKE 'Loaded into machine%';
UPDATE `molding_resin`.`sacks` SET remaining_kg = 25.00 WHERE sack_no = '2600005';
UPDATE `molding_resin`.`sacks` SET remaining_kg = 10.00 WHERE sack_no = '2600003';
UPDATE `molding_resin`.`masterlist` SET virgin_kg = 25.00 WHERE id = 106;
UPDATE `molding_resin`.`masterlist` SET mixed_kg = 10.00 WHERE id = 230;
