# Materials (resins), resolving and "not linked"

Current behavior. History and reasons: vault `10 Projects/molding-daily-plan/decisions/materials.md`. Name fix checklist: `docs/MATERIAL_LINKS.md`. Open question 13 in `docs/DOMAIN.md`.

## Words
The resin IS the material. The UI says "Material" ("Scan the material", "Material QR", "Unknown material", column Material); on the Plan machine page the resolved id is "Material ID". Code, routes and tables keep "resin" (`resin_input`, `/scanner/resin`, `unknown_resin`).

## Resolving a planned run's material (`ScanService::plan` / `resolveResin`)
- Resin master: `molding_resin.masterlist` (`DB_RESIN_DB`, default `molding_resin`; read live, never copied; its id is the number on the sack QR). Was `trcsystem.molding_resin_masterlist` until 2026-11-27: the same ids for the same material (100 shared ids checked, names only tidied); molding_resin has 161 vs 102.
- By PART CODE: `molding_resin.part_resins` (part code → resin id; an id not in the masterlist is skipped, 2026-12-01; 574 part codes from Masterlist_by_JM.xlsx, migration 025; codes stored WITHOUT the dash since 2026-11-27, matched by `normPart` either way; 3 codes have two materials, both count), ALONE when the part is in it. The masterlist re-imported on 2026-12-01 keeps one id per name (ids 424-484 gone, e.g. 461 -> 215 "POM IUPITAL F20-03 NATURAL"); the app follows the NEW ids (the user, 2026-12-01: "dapat sumunod tayo sa bagong id"; migration 029 moves part_resins). Before that, look-alike ids were kept apart (2026-11-27). The Plan picks parts only from part_resins (2026-12-01), so a new run is always linked. Only for a part NOT in part_resins (older runs, the Scanner's typed parts), the part's material text (from `production_monitoring.molding_masterlist`, or the run's saved `plan_items.material`) → resin ids with the SAME name, letter by letter, ignoring only case and extra spaces. Every id with the same resin name counts.
- No fuzzy matching, on purpose (a wrong match would pass the wrong resin). Only ~49 of 223 material texts match today.

## Scanning a run whose material is NOT linked
- Its name is no resin name, so any sack is DIFFERENT FROM PLAN (the user, 2026-11-24: "Not same material yan kasi iba ang name"): `checkResin` saves `wrong`, `lastWrong` gives `wrong`; ✗ on the Material row, counted, alert popup and voice like any other mismatch. The fix is to make the name the same in the part master (`molding_masterlist.material`) or the resin master (`molding_resin.masterlist.partcode`), or add the part to `part_resins`, done by their owners (`docs/MATERIAL_LINKS.md`).
- The old result `unlinked` (2026-11-19 to 2026-11-24) is gone: migration 021 turned those scans into `wrong`, and the code no longer knows it.
