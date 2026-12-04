-- 029: part_resins follows the new molding_resin.masterlist (2026-12-01).
-- The masterlist re-imported on 2026-12-01 (C:\xampp\masterlist.sql, 121 rows, UNIQUE partcode) no longer has ids
-- 424-484: each was a second row with the same material name as a lower id, and only the lower id was kept. part_resins
-- still pointed at the old ids, so 265 of 574 parts showed "No matching material name". This moves each part to the id
-- that now carries the same name. The names of the old ids were taken from plan_items.material and
-- planner_masterlist.material (every one matched a new name letter by letter).
-- NOT mapped: 484 "PBT NOVADURAN 5010G30 BK888 E" (the new masterlist has only 372 "PBT NOVA 5010G30 BK888": the owner decides).
-- Run on molding_resin. UPDATE IGNORE only, no DELETE: a part that already had the new id keeps its old row as it is.

UPDATE IGNORE molding_resin.part_resins
SET resin_id = CASE resin_id
  WHEN 424 THEN 374  -- ABS 700-X01U BK-P0252 BK
  WHEN 426 THEN 106  -- ABS TAIRILAC AG15A1-H 1H2E EBCK
  WHEN 427 THEN 112  -- ABS TAIRILAC AG15A1-H NATURAL
  WHEN 430 THEN 100  -- ABS TLAC 500-322 PO431C BLACK
  WHEN 431 THEN 126  -- ABS TOYOLAC 920-555 BS-P0492 EFS2 BLACK
  WHEN 432 THEN 418  -- HIPS 510 (H) F2B-G0351 EBCK BLACK
  WHEN 433 THEN 423  -- HI-PS TPS-11184 BAK 2551 EBCK
  WHEN 434 THEN 253  -- NORYL N1050-BK1066 (BLACK)
  WHEN 435 THEN 170  -- NOVADURAN 5510R-1 BU1359K BLUE
  WHEN 437 THEN 161  -- PBT DURANEX 3102M SC-T 4A700X RED
  WHEN 438 THEN 155  -- PBT DURANEX 3102M SC-T7A832X DARK BLUE
  WHEN 439 THEN 156  -- PBT DURANEX 3102M SC-T9H598X DARK GRAY
  WHEN 440 THEN 373  -- TPE TREXPRENE 3555 NJ NATURAL
  WHEN 441 THEN 169  -- PBT NOVADURAN 5510R-1 BLACK
  WHEN 442 THEN 172  -- PBT NOVADURAN 5510R-1 GY1294K WHITE
  WHEN 444 THEN 400  -- PC + ABS BAYBLEND FR3010 IF BLACK
  WHEN 445 THEN 196  -- PC + ABS S76K1 95033 NOVALLOY BK
  WHEN 446 THEN 407  -- PC-GF30 PANLITE GN-3630HX BLACK
  WHEN 449 THEN 203  -- POM DURACON ES-5 CD3502 BLACK
  WHEN 450 THEN 369  -- POM DURACON GH-25 CF3005 NATURAL
  WHEN 451 THEN 227  -- POM DURACON M25-44 CD3068 BLACK
  WHEN 452 THEN 229  -- POM DURACON M90-44 CD3068 BLACK
  WHEN 453 THEN 230  -- POM DURACON M90-44 CF2001 NATURAL
  WHEN 454 THEN 234  -- POM DURACON M90'S CF2001 NATURAL
  WHEN 455 THEN 235  -- POM DURACON NW-02 BLACK
  WHEN 460 THEN 214  -- POM IUPITAL F20-03 E9000 BLACK
  WHEN 461 THEN 215  -- POM IUPITAL F20-03 NATURAL
  WHEN 463 THEN 419  -- POM POTICON AT303B BLACK
  WHEN 468 THEN 405  -- PPE + PS XYLON 300H BLACK
  WHEN 469 THEN 421  -- PPE IUPIACE TH620 9001B BLACK
  WHEN 470 THEN 401  -- PPE XYRON 540Z OK X4714 A1A3301 BLACK
  WHEN 471 THEN 378  -- PPE XYRON Z552H A1A330X BLACK
  WHEN 472 THEN 266  -- PS 495F SK-P0434 BK BLACK
  WHEN 473 THEN 370  -- PS 495F SW-P0461 WT
  WHEN 474 THEN 411  -- PS 685D 4S-X8420 EFS4 CLEAR
  WHEN 480 THEN 276  -- PS STYRON 438 FSP 4K- X3277 EBCK
  WHEN 481 THEN 275  -- PS STYRON 438 FSP 4K-X0227 BLACK
  WHEN 482 THEN 364  -- TENAC 7050 NATURAL
  ELSE resin_id END
WHERE resin_id IN (424,426,427,430,431,432,433,434,435,437,438,439,440,441,442,444,445,446,449,450,451,452,453,454,455,460,461,463,468,469,470,471,472,473,474,480,481,482);

-- Nothing is deleted (the user, 2026-12-01). A row whose part already had the new id would stay on its old id (IGNORE;
-- none on 2026-12-01, run locally by Claude at the user's word): the app skips an id not in the masterlist.

-- check: the old ids still listed (those duplicate rows) and 484
SELECT p.resin_id, COUNT(*) AS parts FROM molding_resin.part_resins p
LEFT JOIN molding_resin.masterlist m ON m.id = p.resin_id WHERE m.id IS NULL GROUP BY p.resin_id;
