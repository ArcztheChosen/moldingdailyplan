-- 020: drop material_resin_map (the user, 2026-11-24).
-- A plan material now matches a sack only when its name equals the resin's name in trcsystem.molding_resin_masterlist
-- (case and extra spaces ignored). Unmatched names are fixed in the part / resin master lists, not with links here.
-- The table was never filled (0 rows). Run AFTER the code that no longer reads it is in place.

DROP TABLE IF EXISTS `material_resin_map`;
