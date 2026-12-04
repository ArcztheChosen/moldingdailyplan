-- 030: BOOT RUBBER (A5433-295-00, A5433-295-03-000) after the new molding_resin.masterlist (2026-12-01).
-- part_resins had both codes on id 484 "PBT NOVADURAN 5010G30 BK888 E", which the new masterlist no longer has.
-- The planner's masterlist (planner_masterlist) lists the part as two materials, each matching a masterlist name exactly:
--   SHAFT     PBT NOVA 5010G30 BK888          = 372 (the old 484 under its new name)
--   ELASTOMER TPE TREXPRENE 3555 NJ NATURAL   = 373
-- So each code takes both (like the other parts with two materials: either sack passes). The masterlist is not touched,
-- nothing is deleted (the user, 2026-12-01: "basta ayusin lahat", "wag lang gagalawin ang masterlist"). Run on molding_resin.

UPDATE IGNORE molding_resin.part_resins SET resin_id = 372 WHERE resin_id = 484 AND partcode IN ('A543329500', 'A543329503000');

INSERT IGNORE INTO molding_resin.part_resins (partcode, resin_id) VALUES
('A543329500', 372), ('A543329500', 373),
('A543329503000', 372), ('A543329503000', 373);

-- check: no part left on an id the masterlist does not have (expect no rows)
SELECT p.partcode, p.resin_id FROM molding_resin.part_resins p
LEFT JOIN molding_resin.masterlist m ON m.id = p.resin_id WHERE m.id IS NULL;
