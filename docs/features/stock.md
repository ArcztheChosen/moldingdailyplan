# Production stock (`/stock`)

Current behavior. History and reasons: vault `10 Projects/molding-daily-plan/decisions/stock.md`, plan `plans/002-production-stock-page.md`.

## What it is
The material in the molding area now, and what moved there in a shift (option A3, the user 2026-12-04, modeled on the resin system's own "Production stock" screen, in our Teams look). Read only.

## Who
No "Dashboard" link in the header on the Stock pages: the rail has Board (`views/layouts/app.php`, like the Plan pages).
Who (2026-12-04, redone 2026-12-10): the super admin, admins of MH and of Admin, MH users, the scanner accounts (the same as MH: "MH == scanner", the user 2026-12-10) and Viewer users: "Production stock" in the initials badge menu and the Stock rail on the Dashboard (`requireRole('admin', 'mh', 'scanner', 'viewer')` + `requireArea('stock')`). Planner, Logistics, Admins of Planner and admins with no side get 403. A Viewer (role) has Dashboard, Preview, Stock and Loaded only: no History (`requireArea('history')` on `/stock/history` and its Excel, the rail item hidden); its Preview shows a plan only once a Planner admin verified it (the warning otherwise), past verified plans included.
- Users (2026-12-10): an Admin of MH gets a "Users" item on the Stock rail (`/stock/users`, see `settings.md`).

## Source (`StockService::pools`, `movements`; SELECT only)
- `molding_resin.molding_movements` is the molding area's ledger, written by the TC22 scanner: TRANSFER_IN (a sack out of Logistics, in Molding), MIX_OUT (virgin sacks taken into a mix), MIX_IN (the mixed sticker registered), LOAD (into a machine, `machine_code`). `balance_after` is a running balance per `resin_id` + `form` (V / M / R).
- Pools = `molding_resin.molding_pool` (the user, 2026-12-07): one row per `resin_id` + `form` (V / M / R) with its `kg`, the pool a TC22 LOAD lowers. Not `molding_movements.balance_after` any more: the ledger does not log every change of the pool (it had 18 rows, 2 materials, no R; the pool 44 rows, all forms). A material at 0 kg in every form is not listed. Names and type from `molding_resin.masterlist` (`partcode`, `type`). Loaded (below) still reads the ledger's LOAD rows.
- Movements = the rows created in the shift (`Shift::bounds`: Day 07:00–19:00, Night 19:00–07:00), newest first.
- The table is missing here (or no SELECT): a red alert on the page, empty lists.

## Layout (`views/pages/stock.php`, CSS `.stock-*` in `app.css`, `public/assets/js/stock.js`)
- Rail (Board, Stock, Loaded, History, Preview: `views/partials/stock-rail.php`; its own, not the Plan rail) | stock panel, with the Movements panel under it at full width (the user 2026-12-08, at every screen width). In a wide panel a movement is one line: label, material, sack · MH.
- Stock panel: title "Production stock", Refresh with an icon (reloads the page), three cards Virgin / Recycled / Mixed (kg totals, gray icon tiles; pressing one shows what came in, below), a search that filters the rows in the page (every word must match: material name or type), the "Production pools · N materials" table: Material, Type, Virgin kg, Recycled kg, Mixed kg, Total kg ("—" for 0).
- Tabs (the user 2026-12-15, small pill tabs like the shadcn Dashboard): under the three cards, **Production pools N** and **Movements N** are tabs, one panel at a time (no more scrolling past the pools to reach the Movements). The same strip sits at the left of both panels (the pools' bar with its search, the Movements header with its pickers and date / shift). stock.js switches the panels without a reload and keeps `?tab=moves` in the address (the pools is the default, no `tab`); the shift form, Refresh and the 1-minute refresh keep it. A pressed Virgin / Recycled / Mixed card (`?in=`) opens the pools tab.
- Movements panel: date + Day/Night, loaded as soon as one changes, no Show button (the user 2026-12-04; GET `?date=&key=`, `Shift::pick`: today or earlier, or the next shift), Layout (a data table like the Record page, option A, the user 2026-12-15): "Movements" with the dashed Machine and Material pickers, then the date and shift on the right; under it a segmented row All / one button per action, each with its count; then a table (sticky header, scrolls inside the panel, no pager) with Time (mono) | Action (icon: green arrow in, blue arrow out for Load / Mix out, amber sliders for the rest; → machine for a Load) | Material | Sack · MH | Kg | Stock after; the full note on hover; "N movements in this shift" (or "X of N") under it; an empty shift shows an icon and "No movements in this shift". The kg shows what it does to the area's stock (`StockService::sign`): green + for an `_IN`, blue − for a Load or Mix out; an Adjust follows the "(before → after kg)" of its note (or a negative kg), unsigned when neither says. The Stock after column shows the number with the form under it (Mixed / Recycled by the row's form; the user did not understand a bare "Left") = the row's `balance_after`, the kg of that material + form right after the movement (the user 2026-12-08), not the pool now. Pressing a count button lists only that action (All lists everything); the refresh keeps it.

## Tables (the Settings look, the user 2026-12-08)
- Both pages: `.card history table-card`, a bar on top (title or filters left, "1–10 of N ‹ 1 ›" right), gray header, 10 rows a page, initials before the MH name (`who_badge`). The Movements panel is a list, not a table.
- Pools and Loaded page in the browser (`public/assets/js/modules/table-pager.js`): a search, Line or Machine change goes back to page 1, the minute refresh keeps the page. Coming in pages on the server.
- Production stock -> .xlsx (the user 2026-12-11; beside Refresh, black, white on hover, `.btn-xlsx`): a modal (`views/partials/xlsx-dialog.php`, option B) asks From and To (default the last 7 days), then `GET /stock/excel?from=&to=` (`StockController::stockExcel`, `TableExcel::sheets`) gives 2 sheets: "Stock now" (every material of `StockService::pools`: Type, Virgin / Recycled / Mixed / Total kg; dates not used) and "In and out" (each Day and Night shift between the dates, then material + form, like Loaded (the user 2026-12-11): Date, Shift, Material, Form, In kg, Loaded kg, Other out kg, Net kg, Movements; `StockService::sign` decides in or out). File "Production stock 2026-12-01 to 2026-12-11.xlsx".
- Loaded -> .xlsx (the user 2026-12-11; beside Refresh, file icon, no word "Download"): the same modal, From and To (default the shift shown's date), then `GET /stock/loaded/excel?from=&to=` (`StockController::loadedExcel`): every sack of the Day and Night shift of each date (shifts that have not started are skipped), ALL lines, with Date and Shift columns: Date, Shift, Time, Line, Machine, Material, Form, kg, Sack, Sack used twice, MH. The page's Line dropdown and search are not applied. To is at most today, From at most To, 92 days at most (`StockController::range`).

- On Loaded the Date and Day/Night pickers sit first in the table bar (Refresh stays in the page header). On Production stock they stay in the Movements panel, which is all they change.

- Pools column names are dropdowns (the user 2026-12-08; a native select over each name). Material / Type: All or one value. A kg column: Normal order (by name), Highest first, Lowest first (empty last) or Hide empty. One sort at a time; filters combine with each other and the search, over all materials, and the pager follows. A used column turns blue (↓ ↑ ✓); "Clear filters" resets the dropdowns. The minute refresh keeps them; on a phone the names are a line above the cards.

## Coming in (a pressed card; option A, the user 2026-12-08)
- Virgin, Recycled and Mixed are links (`?in=V|R|M`). The pressed card stays in the hover look (gray, no dark border); hover and press ease in and out (220 ms, a soft shadow on hover, a slight shrink while pressed; 2026-12-09); the search and the pools table give way to "Coming in · <form>". Pressing the card again, or "Show all materials", goes back.
- Rows (`StockService::incoming`): `molding_movements` of that form whose action ends in `_IN` (Transfer in, Mix in), all dates, newest first, 10 a page (`&p=`, the Settings `.table-card` look). Mix out and Load are not listed.
- Columns: Date, From, Material, kg, Sack, MH; the note on hover. The date / shift picker changes only the Movements panel.
- A form with no `_IN` row in the ledger shows "Nothing recorded as coming in", even with kg on its card: the cards read `molding_pool`, and the ledger does not log every change of it (on 2026-12-07 it had no R rows).

- Under the date / shift pickers: "All machines" and "All materials" selects (machines grouped under their line, `StockService::byLine`, here, the user 2026-12-14) (the user 2026-12-08; the material name, since a movement has no part). They list what moved in the shift and filter the feed together, in the page; a picked machine leaves only its Loads. The count chips stay the whole shift's; the minute refresh keeps the picks.

## Loaded (`/stock/loaded`, option C3, the user 2026-12-04)
- Table bar: Date, Day/Night, Line, Machine, search. The Machine list (the user 2026-12-14) is every machine of the line; it shows only after a Line is picked, listing that line's machines with no line header. The .xlsx ignores these filters.
- History has the same Line then Machine pair (server side, `?line=&machine=`; a Line alone filters to all its machines, so rows with no machine drop out; the Excel follows it).
- Rail item under Stock (`views/partials/stock-rail.php`, shared by the Stock pages). Same people as above.
- Every LOAD row of the picked shift (`StockService::loads`), newest first: Time, Line (the machine's line from `molding_machines.machines` + `production_lines`; "—" for a code not in our machines), Machine, Material, Form, kg, Sack, MH.
- Four cards on top like Production stock (option A, the user 2026-12-04; `.stock-kpis.is-four`, two per row below 900px): Loads, Machines (distinct), Loaded kg, and "Sack used twice" = sacks with more than one LOAD in the shift (the card turns amber when > 0, "none" when 0).
- A sack used twice is amber in its row: "· 2+ machines" (loaded on another machine too) or "· again" (the same machine again). Nothing is blocked; the TC22 scanner does not stop it (DOMAIN #36).
- Refresh button with an icon (reloads the page), left of the date picker, the same as Production stock (the user 2026-12-04).
- Filters in the page, together (`public/assets/js/stock-loaded.js`): a Line dropdown (All lines, Line 1..7) and a search (every word must match the row's text: machine, material, sack, MH). Date + Day/Night load the shift as soon as one changes (no Show button), GET `?date=&key=` (`Shift::pick`).

## Auto refresh (the user 2026-12-04: "1m, hindi mabigat sa browser")
- Every 60 s the page fetches itself once and swaps only some parts, so the search, the Line dropdown and the scroll stay; nothing runs while the tab is hidden, and a logged-out answer (redirect) is ignored.
- Production stock: the cards, the pools count + rows (or the Coming in list) and the Movements panel, on any shift (the pools are the stock now); skipped while the date / shift picker has focus.
- Loaded: the cards and the rows, only on the shift running now (`data-live`); a past shift does not change.

## Not built (ask first)
"Plan needs" (Mats of the shift's plan against the pool), warehouse stock (`masterlist.virgin_kg` …), a warning when one sack is used twice (DOMAIN #36).

## History `/stock/history` (the user, 2026-12-08)
- Rail item History. Same people as the other Stock pages; read only; `molding_movements`.
- One table, newest first, 10 a page: Time, Material, Form, Action, kg (− red taken away, + green came in, `StockService::sign`), Stock after (`balance_after`), Machine, Sack, By, Note.
- Filters in the table bar, in the URL: From / To (by the day written, not by shift; first visit the last 7 days; an emptied date = no limit), Action, Form, Machine, and a search of material, sack, By and note (Enter). No auto refresh.
- "Download Excel" = `/stock/history/excel` with the same filters: EVERY row picked (not only the page) as `Stock history <from> to <to>.xlsx` (`TableExcel`: bold header on top, filter arrows, real dates and numbers, deductions negative).

## Preview `/stock/preview` (the user, 2026-12-08)
- Rail item Preview: the Plan's own Sheet preview (docs/features/excel.md) for the Stock people (admins, MH). View and download only: no Sign-off card, nothing written.
- Only a VERIFIED plan shows (the user, 2026-12-08): until a Planner admin verifies it, and again after any change to it, the page says it is not verified, with no sheet and no .xlsx (a typed download link comes back to the page). With Sign-off switched off in Settings every plan shows.
- Date + shift picker in the URL (`?date=&key=`, up to the days the Plan goes ahead); first visit the shift now. It does not move the Plan's remembered shift.
- Same viewer and zoom as the Plan's preview (`planner-preview.js`). ".xlsx" = `/stock/preview/excel`, the same file as the Plan's download. "Issued by" is whoever is logged in, as on the Plan.
- The .xlsx modals have choices (radios, the user 2026-12-11): Production stock: **Both sheets** (default), **In and out only** (`?sheets=moves`, file "In and out …"), **Stock now only** (`?sheets=now`, dates off, file "Production stock now YYYY-MM-DD"). Loaded: **Day and Night** (default), **Day shift** or **Night shift** (`?shift=day|night`, the file name ends "Day shift" / "Night shift"). The choices come from `$xlsx['choices']` in `views/partials/xlsx-dialog.php` (a choice with dates = false sends no dates; the Sheet preview's Now / Between dates use the same).
- Production stock look (the user 2026-12-17): Apple header pills (Refresh, blue Excel), gray total tiles, a type icon before each material (Teams style), wide screens only.
- Table / List switch on Production pools (the user 2026-12-17): List = materials at the left, the picked one's total, Virgin / Recycled / Mixed and this shift's movements beside it; same search and filters; remembered in the browser.
- History look (Apple + Teams, design A, the user 2026-12-17): the movements are a list by day, not a table: an in / out icon, the material, then action · form · machine · sack · time · note, who did it, and the kg with the stock after. Filters and Excel are as before. No page buttons: the list scrolls in its own box and reads the next 10 rows when the end is near ("20 of 63").
- Loaded look (Apple + Teams, design A, the user 2026-12-17): the four cards, then a scrolling list grouped by line (machine, material, time · form · sack · "again" / "2+ machines", MH, kg) instead of a 10-a-page table; Day / Night is a switch.
- A Loaded row reads as a load (the user 2026-12-17): material (form, sack) → machine, MH, kg and a green "✓ Loaded HH:MM".
