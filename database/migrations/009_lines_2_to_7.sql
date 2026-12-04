-- Lines 2 to 7 and their 80 machines. Line 1 (19 machines) is already there and is not touched. Line 8 is left out
-- on purpose (the user's decision, 2026-11-12).
-- Run in phpMyAdmin (SQL tab) on the Plan Board database. Safe to run twice: a line or a machine code that already
-- exists is skipped (both have a unique key).
--
-- Source: production_monitoring.molding_machine (the user's export of 2026-11-12). Every line has exactly the same
-- machines there as in the planner's Excel (Book1.xlsx), so nothing is missing or extra.
-- Order (sort_order): the order of the machine columns in the Excel, left to right.
-- Spelling: the Excel's, with a small "i" (10AS5iA), like Line 1's 6AS5iB. The source table writes a capital I
-- (10AS5IA). A scan finds the machine either way: the code column compares without regard to case.
-- The "FOR PACKING ..." columns of the Excel are packing stations, not machines, and are not in the source table.

USE plan_board;

INSERT IGNORE INTO `production_lines` (`name`) VALUES
  ('Line 2'), ('Line 3'), ('Line 4'), ('Line 5'), ('Line 6'), ('Line 7');

SET @l2 = (SELECT id FROM production_lines WHERE name = 'Line 2');
SET @l3 = (SELECT id FROM production_lines WHERE name = 'Line 3');
SET @l4 = (SELECT id FROM production_lines WHERE name = 'Line 4');
SET @l5 = (SELECT id FROM production_lines WHERE name = 'Line 5');
SET @l6 = (SELECT id FROM production_lines WHERE name = 'Line 6');
SET @l7 = (SELECT id FROM production_lines WHERE name = 'Line 7');

-- Line 2: 17 machines
INSERT IGNORE INTO `machines` (`line_id`, `code`, `sort_order`) VALUES
  (@l2, '1S75D',    1), (@l2, '1SE5EV',   2), (@l2, '1SE5DU',   3), (@l2, '10AS5iA',  4),
  (@l2, '2AS5iA',   5), (@l2, '3AS5iA',   6), (@l2, '4AS5iA',   7), (@l2, '9AS5iA',   8),
  (@l2, '5AS5iA',   9), (@l2, '6AS5iA',  10), (@l2, '7AS5iA',  11), (@l2, '8AS5iA',  12),
  (@l2, '11AS5iA', 13), (@l2, '3S5B',    14), (@l2, '3AS10iA', 15), (@l2, '5S10B',   16),
  (@l2, '4S5B',    17);

-- Line 3: 12 machines
INSERT IGNORE INTO `machines` (`line_id`, `code`, `sort_order`) VALUES
  (@l3, '9AS18iA',   1), (@l3, '10AS18iA',  2), (@l3, '11AS18iA',  3), (@l3, '12AS18iA',  4),
  (@l3, '4AS15iA',   5), (@l3, '13AS18iA',  6), (@l3, '14AS18iA',  7), (@l3, '15AS18iA',  8),
  (@l3, '16AS18iA',  9), (@l3, '17AS18iA', 10), (@l3, '18AS18iA', 11), (@l3, '19AS18iA', 12);

-- Line 4: 15 machines
INSERT IGNORE INTO `machines` (`line_id`, `code`, `sort_order`) VALUES
  (@l4, '1T18S',     1), (@l4, '1SE18EV',   2), (@l4, '2AS18iA',   3), (@l4, '1AS18iA',   4),
  (@l4, '3AS18iA',   5), (@l4, '4AS18iA',   6), (@l4, '5AS18iA',   7), (@l4, '6AS18iA',   8),
  (@l4, '7AS18iA',   9), (@l4, '1AS15iA',  10), (@l4, '2AS15iA',  11), (@l4, '3AS15iA',  12),
  (@l4, '8AS18iA',  13), (@l4, '2AS10iB',  14), (@l4, '7AS5iB',   15);

-- Line 5: 13 machines
INSERT IGNORE INTO `machines` (`line_id`, `code`, `sort_order`) VALUES
  (@l5, '1A15A',     1), (@l5, '3A15A',     2), (@l5, '1A15C',     3), (@l5, '2S10A',     4),
  (@l5, '1S10A',     5), (@l5, '1S10B',     6), (@l5, '3S10B',     7), (@l5, '2S10D',     8),
  (@l5, '1S10D',     9), (@l5, '1S13D',    10), (@l5, '2S13D',    11), (@l5, '3AS10iB',  12),
  (@l5, '2AS10iA',  13);

-- Line 6: 11 machines
INSERT IGNORE INTO `machines` (`line_id`, `code`, `sort_order`) VALUES
  (@l6, '24AS18iA',  1), (@l6, '23AS18iA',  2), (@l6, '2AS18iB',   3), (@l6, '1AS18iB',   4),
  (@l6, '1AS10iA',   5), (@l6, '4AS10iA',   6), (@l6, '3AS18iB',   7), (@l6, '5AS10iA',   8),
  (@l6, '22AS18iA',  9), (@l6, '20AS18iA', 10), (@l6, '21AS18iA', 11);

-- Line 7: 12 machines
INSERT IGNORE INTO `machines` (`line_id`, `code`, `sort_order`) VALUES
  (@l7, '7AS10iA',   1), (@l7, '8AS10iA',   2), (@l7, '1AS10iB',   3), (@l7, '6AS10iA',   4),
  (@l7, '3AS5iB',    5), (@l7, '2AS5iB',    6), (@l7, '1AS5iB',    7), (@l7, '1AS5iA',    8),
  (@l7, '12AS5iA',   9), (@l7, '13AS5iA',  10), (@l7, '4AS5iB',   11), (@l7, '5AS5iB',   12);

-- Check: this should list Line 1 to Line 7 with 19, 17, 12, 15, 13, 11 and 12 machines (99 in all).
SELECT l.name, COUNT(m.id) AS machines
FROM production_lines l LEFT JOIN machines m ON m.line_id = l.id
GROUP BY l.id, l.name ORDER BY l.id;
