-- 033: the sack QR fields on every scan + the stock row it made (the user, 2026-12-02).
-- Run in phpMyAdmin on `molding_daily_plan` BEFORE the Scanner code that writes them is used (else every sack scan fails).
-- QR "196|40.00|M|2600015" = material id | kg | form (V Virgin, M Mixed, R Recycled) | sack number.
-- stock_tx_id = molding_resin.stock_transactions.id of the OUT / ISSUED row this scan made (NULL = none: not Same as plan,
-- already issued, or the stock write failed).

ALTER TABLE `scan_logs`
  ADD `sack_no` VARCHAR(20) NULL DEFAULT NULL AFTER `qr_code`,
  ADD `kg` DECIMAL(10,2) NULL DEFAULT NULL AFTER `sack_no`,
  ADD `form` CHAR(1) NULL DEFAULT NULL AFTER `kg`,
  ADD `stock_tx_id` BIGINT(20) NULL DEFAULT NULL AFTER `form`,
  ADD KEY `idx_scan_sack` (`sack_no`);

-- Optional: fill the three QR fields for the old scans (stock_tx_id stays NULL: they made no stock row).
UPDATE `scan_logs`
   SET `sack_no` = SUBSTRING_INDEX(`qr_code`, '|', -1),
       `kg`      = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(`qr_code`, '|', 2), '|', -1) AS DECIMAL(10,2)),
       `form`    = UPPER(SUBSTRING_INDEX(SUBSTRING_INDEX(`qr_code`, '|', 3), '|', -1))
 WHERE `sack_no` IS NULL AND `qr_code` REGEXP '^[0-9]+\\|[0-9.]+\\|[^|]+\\|[^|]+$';
