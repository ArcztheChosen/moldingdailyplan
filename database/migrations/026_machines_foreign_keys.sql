-- 026: the machines table moved to the database molding_machines (the user, 2026-11-27), but three foreign keys of
-- this database still point at the old molding_daily_plan.machines, which no longer exists. With foreign key checks on,
-- adding a plan run, saving a scan or sending a part for approval then fails ("a foreign key constraint fails").
-- This points the three keys at molding_machines.machines instead (same RESTRICT rules as before; checked 2026-11-27:
-- no plan_items, scan_logs or part_approvals row has a machine_id missing from molding_machines.machines).
-- Run this in phpMyAdmin on the app's database (molding_daily_plan) BEFORE adding runs or scanning.
-- DONE 2026-11-27: the ADD failed first (errno 150) because the moved molding_machines.machines had no keys; the user
-- then added PRIMARY KEY (id) AUTO_INCREMENT, UNIQUE (code) and KEY (line_id) there, and the three keys now point at it.

ALTER TABLE plan_items
  DROP FOREIGN KEY fk_plan_items_machine,
  ADD CONSTRAINT fk_plan_items_machine FOREIGN KEY (machine_id) REFERENCES molding_machines.machines (id);

ALTER TABLE scan_logs
  DROP FOREIGN KEY fk_scan_logs_machine,
  ADD CONSTRAINT fk_scan_logs_machine FOREIGN KEY (machine_id) REFERENCES molding_machines.machines (id);

ALTER TABLE part_approvals
  DROP FOREIGN KEY fk_part_approval_machine,
  ADD CONSTRAINT fk_part_approval_machine FOREIGN KEY (machine_id) REFERENCES molding_machines.machines (id);
