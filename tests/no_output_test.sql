-- "Running · no output yet" test rows (the user, 2026-12-11). LOCAL COPY ONLY, never on the server.
-- Run PART 1 in phpMyAdmin (SQL tab), look at the Dashboard (Friday, December 11 · Day shift, Line 1 and Line 2),
-- then run PART 2 to delete every test row. All test rows have recorded_by_name = 'TEST no output'.
--
-- What each machine should show (Total Produced row of its run):
--   1S3B, 1S3S, 4S3B, 5S3B, 1NEX5, 1S5B (Line 1); 10AS5iA, 3AS5iA (Line 2)  -> is_no_output 1: "Running · no output yet"
--   2S3B run 2 (COVER PICK UP), 6S3B run 2 (SPUR GEAR 16 PICK UP KP)   -> is_no_output 1 on the 2nd run: chip on Run 2 only
--   7S3B: first SLIDER,CIS with 1, then a NEWER row LEVER PAPER BACK SEED with 0 -> no chip (the newest row wins, it has output)
--   2NEX5, 4AS5iA                                                       -> is_no_output 0: no chip, as before
--   1S3S: is_no_output 1, material scanned (green row)                  -> "Running · no output yet" under the scanned rows

-- ===== PART 1: add the test rows =====
INSERT INTO production_monitoring.machine_item_history
  (machine_id, production_line_id, partcode, partname, target_quantity, is_no_output, entry_type, shift_date, shift_type, recorded_by_user_id, recorded_by_name, created_at)
VALUES
  ('1S3B',    1, '1580906-00', 'CLUMPTUBE SUPPLY INK 1ST C',  23000, 1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 07:20:00'),
  ('4S3B',    1, '1550405-01', 'STOPPER ADF',                 10000, 1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 07:35:00'),
  ('5S3B',    1, '1583573-00', 'ROLLER PGU S15',              10000, 1, 'registration', '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 08:05:00'),
  ('1NEX5',   1, '1881393-00', 'SPUR GEAR 16 PICK UP KL',     10000, 1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 08:40:00'),
  ('1S5B',    1, '1548500-01', 'ROLLER EJECT ELASTOMER RN10', 7000,  1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 09:10:00'),
  ('10AS5IA', 2, '1808141-01', 'ROLLER PGU LINUS',            10000, 1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 07:50:00'),
  ('3AS5IA',  2, '1761298-00', 'ROLLER DRIVEN PF B',          10000, 1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 10:15:00'),
  ('2S3B',    1, '1550195-00', 'COVER PICK UP',               9000,  1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 09:30:00'),
  ('6S3B',    1, '1881394-00', 'SPUR GEAR 16 PICK UP KP',     10000, 1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 10:00:00'),
  ('7S3B',    1, '1525381-00', 'SLIDER,CIS',                  10000, 1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 07:15:00'),
  ('7S3B',    1, '1677132-00', 'LEVER PAPER BACK SEED',       10000, 0, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 09:45:00'),
  ('2NEX5',   1, '1741745-00', 'HOLDER ROLLER RETARD S15',    10000, 0, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 08:20:00'),
  ('4AS5IA',  2, '1548514-00', 'SPUR GEAR 16.5',              10000, 0, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 08:25:00'),
  ('1S3S',    1, '1583573-00', 'ROLLER PGU S15',              10000, 1, 'conversion',   '2026-12-11', 'day', 0, 'TEST no output', '2026-12-11 08:30:00');

-- ===== PART 2: delete every test row (run after looking) =====
-- DELETE FROM production_monitoring.machine_item_history WHERE recorded_by_name = 'TEST no output';
