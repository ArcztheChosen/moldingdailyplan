-- 032: stock_transactions.machine_id -> molding_machines.machines.id (the user, 2026-12-02).
-- Run in phpMyAdmin on the `molding_resin` database (same server as molding_machines).
-- Each sack loaded into a machine (OUT / ISSUED) records WHICH machine; every other row (RECEIVED, BLEND_IN, ...) has no
-- machine, so the column is NULL-able. Not AUTO_INCREMENT and not a primary key: `id` is already the key, and many rows
-- share one machine.

-- A. The column, its index and the link to the machines table (same type as machines.id: INT UNSIGNED).
ALTER TABLE `stock_transactions`
  ADD `machine_id` INT(10) UNSIGNED NULL DEFAULT NULL AFTER `sack_no`, -- between sack_no and reference (the user, 2026-12-02)
  ADD KEY `idx_stock_machine` (`machine_id`, `created_at`),
  ADD CONSTRAINT `fk_stock_machine` FOREIGN KEY (`machine_id`) REFERENCES `molding_machines`.`machines` (`id`);

-- B. Optional: fill it for the old ISSUED rows whose reference is a machine code (e.g. row 19, reference 1S3B).
--    COLLATE: the two tables use different collations.
UPDATE `stock_transactions` s
  JOIN `molding_machines`.`machines` m ON m.code = s.reference COLLATE utf8mb4_unicode_ci
   SET s.machine_id = m.id
 WHERE s.action = 'ISSUED' AND s.machine_id IS NULL;
