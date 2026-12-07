# Production stock (`/stock`)

Current behavior. History and reasons: vault `10 Projects/molding-daily-plan/decisions/stock.md`, plan `plans/002-production-stock-page.md`.

## What it is
The material in the molding area now, and what moved there in a shift (option A3, the user 2026-12-04, modeled on the resin system's own "Production stock" screen, in our Teams look). Read only.

## Who
No "Dashboard" link in the header on the Stock pages: the rail has Board (`views/layouts/app.php`, like the Plan pages).
Who (2026-12-04): every admin except an Admin of Planner (super, sub, All, MH, Viewer), and MH users: "Production stock" in the initials badge menu (`requireRole('admin', 'mh')` + `requireArea('stock')`). Planner, Logistics, the old scanner account and an Admin of Planner get 403.

## Source (`StockService::pools`, `movements`; SELECT only)
- `molding_resin.molding_movements` is the molding area's ledger, written by the TC22 scanner: TRANSFER_IN (a sack out of Logistics, in Molding), MIX_OUT (virgin sacks taken into a mix), MIX_IN (the mixed sticker registered), LOAD (into a machine, `machine_code`). `balance_after` is a running balance per `resin_id` + `form` (V / M / R).
- Pools = `molding_resin.molding_pool` (the user, 2026-12-07): one row per `resin_id` + `form` (V / M / R) with its `kg`, the pool a TC22 LOAD lowers. Not `molding_movements.balance_after` any more: the ledger does not log every change of the pool (it had 18 rows, 2 materials, no R; the pool 44 rows, all forms). A material at 0 kg in every form is not listed. Names and type from `molding_resin.masterlist` (`partcode`, `type`). Loaded (below) still reads the ledger's LOAD rows.
- Movements = the rows created in the shift (`Shift::bounds`: Day 07:00–19:00, Night 19:00–07:00), newest first.
- The table is missing here (or no SELECT): a red alert on the page, empty lists.

## Layout (`views/pages/stock.php`, CSS `.stock-*` in `app.css`, `public/assets/js/stock.js`)
- Rail (Board, Stock, Loaded: `views/partials/stock-rail.php`; its own, not the Plan rail) | stock panel | Movements panel (right; under the stock below 1100px).
- Stock panel: title "Production stock", Refresh with an icon (reloads the page), three cards Virgin / Recycled / Mixed (kg totals, gray icon tiles), a search that filters the rows in the page (every word must match: material name or type), the "Production pools · N materials" table: Material, Type, Virgin kg, Recycled kg, Mixed kg, Total kg ("—" for 0).
- Movements panel: date + Day/Night, loaded as soon as one changes, no Show button (the user 2026-12-04; GET `?date=&key=`, `Shift::pick`: today or earlier, or the next shift), "Movements · Dec 4 Day", counts per action, then one line per row: time + action (Transfer in, Mix out, Mix in, Load), material · form · kg (→ machine for a Load), sack number (or the note when there is none) · the MH name; the full note on hover.

## Loaded (`/stock/loaded`, option C3, the user 2026-12-04)
- Rail item under Stock (`views/partials/stock-rail.php`: Board, Stock, Loaded; shared by both pages). Same people as above.
- Every LOAD row of the picked shift (`StockService::loads`), newest first: Time, Line (the machine's line from `molding_machines.machines` + `production_lines`; "—" for a code not in our machines), Machine, Material, Form, kg, Sack, MH.
- Four cards on top like Production stock (option A, the user 2026-12-04; `.stock-kpis.is-four`, two per row below 900px): Loads, Machines (distinct), Loaded kg, and "Sack used twice" = sacks with more than one LOAD in the shift (the card turns amber when > 0, "none" when 0).
- A sack used twice is amber in its row: "· 2+ machines" (loaded on another machine too) or "· again" (the same machine again). Nothing is blocked; the TC22 scanner does not stop it (DOMAIN #36).
- Refresh button with an icon (reloads the page), left of the date picker, the same as Production stock (the user 2026-12-04).
- Filters in the page, together (`public/assets/js/stock-loaded.js`): a Line dropdown (All lines, Line 1..7) and a search (every word must match the row's text: machine, material, sack, MH). Date + Day/Night load the shift as soon as one changes (no Show button), GET `?date=&key=` (`Shift::pick`).

## Auto refresh (the user 2026-12-04: "1m, hindi mabigat sa browser")
- Every 60 s the page fetches itself once and swaps only some parts, so the search, the Line dropdown and the scroll stay; nothing runs while the tab is hidden, and a logged-out answer (redirect) is ignored.
- Production stock: the cards, the pools count + rows and the Movements panel, on any shift (the pools are the stock now); skipped while the date / shift picker has focus.
- Loaded: the cards and the rows, only on the shift running now (`data-live`); a past shift does not change.

## Not built (ask first)
"Plan needs" (Mats of the shift's plan against the pool), warehouse stock (`masterlist.virgin_kg` …), a warning when one sack is used twice (DOMAIN #36).
