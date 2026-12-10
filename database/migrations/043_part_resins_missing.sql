-- 043: the 9 Masterlist parts that were never linked in molding_resin.part_resins, so the Plan's part picker did not
-- list them (found 2026-12-10). The resin id of each is the molding_resin.masterlist row whose name equals the part's
-- Material in planner_masterlist (all 9 matched exactly; each name has one id):
--   1720928-01 274 PS STYRON 438 4H-X3916 EDG          1900167-00 115 ABS TLAC 500-322 NATURAL
--   1930504-01 253 NORYL N1050-BK1066 (BLACK)          1947693-01 117 ABS TLAC 500-322 BK-P0474 STD BLACK
--   1947740-01 421 PPE IUPIACE TH620 9001B BLACK       BZ16078-01 215 POM IUPITAL F20-03 NATURAL
--   BZ16079-01 215 POM IUPITAL F20-03 NATURAL          BZ16079-02 408 PC PANLITE LV-2225Y BLACK
--   RESIN PLATE Ø24 169 PBT NOVADURAN 5510R-1 BLACK
-- A row is added only when the part is not linked yet, so running this twice adds nothing.
-- Run in phpMyAdmin (any database selected). No comments inside the statement: phpMyAdmin failed on them (#1064).
INSERT INTO `molding_resin`.`part_resins` (partcode, resin_id)
SELECT n.partcode, n.resin_id FROM (
  SELECT '1720928-01' AS partcode, 274 AS resin_id
  UNION ALL SELECT '1900167-00', 115
  UNION ALL SELECT '1930504-01', 253
  UNION ALL SELECT '1947693-01', 117
  UNION ALL SELECT '1947740-01', 421
  UNION ALL SELECT 'BZ16078-01', 215
  UNION ALL SELECT 'BZ16079-01', 215
  UNION ALL SELECT 'BZ16079-02', 408
  UNION ALL SELECT 'RESIN PLATE Ø24', 169
) n
WHERE NOT EXISTS (
  SELECT 1 FROM `molding_resin`.`part_resins` p
  WHERE REPLACE(p.partcode, '-', '') = REPLACE(n.partcode, '-', '') COLLATE utf8mb4_unicode_ci
);
