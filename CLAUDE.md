# Molding Daily Plan (TRC INC)

Stops wrong-resin NG in injection molding: the planner enters each shift's plan, the material handler (MH) scans machine → part → mold → material sack before loading, and the scan is checked against the plan and logged. Replaces the planner's Excel, which can still be downloaded.

Stack: PHP, JavaScript, HTML, hand-written CSS (shadcn-style), MariaDB, on XAMPP. No framework, no Tailwind, no build step.

## Read before working
- `docs/DOMAIN.md` — what the system is for, the planner's Excel, decisions, OPEN QUESTIONS. Reread when unsure; update it when something is answered.
- `docs/STRUCTURE.md` — folder structure and rules. `docs/CHECKLIST.md` — SEO/performance items and their status. `docs/DEPLOY.md` — what another PC or server needs (databases, migrations, the masterlist errno 150).
- Before working on a page, read its spec in `docs/features/` (feature map below) and update that spec when the behavior changes. This file holds only the rules for every task.
- Before touching code, open `docs/CODEMAP.md` (route → controller → service → view → JS, and every function by file) and go straight to the files it names instead of searching. Any new or renamed route, page, service method or JS file gets its CODEMAP line in the same change.

## Second brain (Obsidian vault `~\Desktop\OurDevBrain`)
- Start of a session: read the vault's `CLAUDE.md`, then `50 Claude/active.md`, `50 Claude/lessons.md`, `10 Projects/molding-daily-plan/Molding Daily Plan.md` (the project index) and its `lessons.md`. Follow other links only when needed. Vault not found → ask the user.
- End of a session (when work was done): write `50 Claude/sessions/YYYY-MM-DD-topic.md`, update this project's block in `active.md` and its `todo.md` (and `structure.md` if folders changed); add a TIL line or a lesson when something was learned or corrected.
- New dated history ("the user chose option B on 2026-11-21 after A was tried") goes to the vault `10 Projects/molding-daily-plan/decisions/<area>.md`, NOT here and not in `docs/features/` (those say only how it works now).
- Vault notes are in English; replies follow the Language rule.

## Feature map (current behavior → spec)
| Area | Spec |
|---|---|
| Names, header, nav, footer, login, roles, super / sub admin, Admin of (Planner / MH / Admin), roles incl. Viewer, the sidebar (Settings, Stock, Machine Board, waiting counts) | `docs/features/app-frame.md` |
| Dashboard `/dashboard` + public TV board `/board`, eye view, status legend, Running card (hourglass while no box, MH + IT Operator) | `docs/features/board.md` |
| Scanner `/scanner`: DELETED 2026-12-04 (the scanner role and accounts stay; they land on the Dashboard) | `docs/archive/scanner-2026-12-04.md` (history only) |
| Plan `/planner`, machine pages, statuses, 4M approvals (Approvals on the Plan rail), Notes, run order (drag, sort_order), Copy (the open line or all lines, from the 2 shifts before; copies take the shown shift's date), no Cavity / PW / RW -> the part in the Masterlist + the unfinished run kept | `docs/features/planner.md` |
| Excel download `/planner/excel` + Sheet preview `/planner/preview` | `docs/features/excel.md` |
| Settings: Users, Alerts, Approvals (4M + Masterlist requests with their Approve checks), Data (every table, super admin), Lab (test data + extra tests; Lab scans take no stock, Clear all gives back older Lab stock), General switches; Machine log REMOVED 2026-12-10 | `docs/features/settings.md` |
| Production stock `/stock` + Loaded `/stock/loaded` + History `/stock/history` with Excel download + Preview `/stock/preview` (the Plan's sheet, view only) (admins and MH: molding area kg per material from `molding_pool`, the shift's movements from `molding_movements`, every sack loaded per machine) | `docs/features/stock.md` |
| Materials (resins): resolving, "not linked", resin families | `docs/features/materials.md` |
| The old full rules, word for word, up to 2026-11-20 | `docs/archive/CLAUDE-2026-11-20.md` (only when a spec seems to miss something) |

## Rules
- Language: the user chats in Tagalog. Reply in the user's language; write every file (code, comments, docs, UI text) in English.
- Plan first: do not build new features without a go-ahead. Update `docs/CHECKLIST.md` when an item is done.
- "UI DESIGN" requests: no project code first. Show an HTML mockup inline in the chat (visualize `show_widget`) with real buttons and text, give 2 or 3 options (A, B, C), recommend one, and edit code only after the user approves an option.
- Internal system: everything requires login except the login page and the public TV board `/board` (+ `/board/data` and `/board/different`; how to protect them is undecided). Pages behind login are `noindex`; performance over SEO.
- `public/` is the only web root. The root `.htaccess` forwards everything to `public/`; never delete it or `public/.htaccess`. CSS and JS are edited directly in `public/assets/css/app.css` and `public/assets/js/`.
- CSS: one `app.css`, design tokens in `:root`, component classes (`.btn`, `.input`, `.card`, `.alert`, `.badge`, `.separator`). Use them in views; do not recreate Tailwind utilities, only add a small helper when truly needed.
- Look: black and white, minimal. Accent = the TRC logo blue (`--brand: #0078ca`: focus ring, card line, glow). Other colors only for alerts/status (success/info/warning/danger tokens).
- Images: never generate images or PNGs (no AI image generation, including design skills' logo/banner/icon generators). Only images the user supplies; icons are hand-written inline SVG.
- Arc UI kit (`arc-kit.md` + `arc.css` in the project root): wanted for pages behind login; plain CSS, only on the `app` layout (its classes clash with `app.css`); Login keeps its design. NOT started. When we start: follow `arc-kit.md` exactly (Arc components and colors, flat, 360px first) and the UI DESIGN workflow.
- Names: the system name lives only in `app/Config/app.php` (`name`, `scanner_name`, `planner_name`, `tagline`, `brand`, `credit`); never hardcode it in views.
- Words in the UI: "Material", never "Resin" (code, routes and tables keep `resin`). "Part Code" (the Excel keeps its row name "CODE"). A difference from the plan is "Different from plan" everywhere (legend, line chip, Running note, Scanner; "Same as plan" for the match), never "wrong"; only the alert popup, its voice and the alert email subject ("1S3B MATERIAL MISMATCH (Day Shift)", 2026-12-10) say "Mismatch" (short when heard) (the user, 2026-11-23).
- `public/assets/js/modules/line-tabs.js` is imported as `line-tabs.js?v=3` by `dashboard.js` (a static import cannot use `asset()`); bump the number whenever the module changes.
- Routing: `public/index.php` is the front controller; routes in `routes/web.php` (`'METHOD /path' => [Controller, method]`). Render with `render('pages/x', $data, 'auth'|'app'|'wall')`. Every POST form has `csrf_field()`; JSON POSTs send the CSRF header and are role-checked.
- Shifts (`app/Core/Shift.php`, `Shift::current()`, `Shift::of`): Day 07:00–19:00, Night 19:00–07:00; a shift belongs to the date it STARTED on (00:00–06:59 = the date before). Each shift has its own plan (`plan_items.shift`, `scan_logs.shift`; `date_scanned` = the shift's date); plans are never copied by themselves (only the planner's Copy all, from one of the 2 shifts before). Pages follow the shift running now unless a shift is picked.
- Page: `http://localhost/moldingdailyplan/` (the base path is found by itself; no folder name in the code). PHP CLI: `C:\xampp\php\php.exe` (not on PATH). Timezone `APP_TIMEZONE` in `.env` (default Asia/Manila).

## Databases (MariaDB on XAMPP, one server)
- `molding_daily_plan` = our tables (users, production_lines, plan_items, scan_logs, plan_notes, app_settings, part_approvals, planner_presence, plan_line_edits, planner_masterlist). Name in `.env` `DB_NAME` (the code never names it); was `plan_board`, then `moldingdailyplan` (migration 017, 2026-11-20), now `molding_daily_plan` (the user, by 2026-11-24); localStorage keys keep their `plan_board_` names on purpose (renaming resets every browser's remembered line and shift).
- `molding_machines.machines` = the machines (id, line_id, code, sort_order, is_active), moved there by the user on 2026-11-27 (`DB_MACHINES_DB`, `ScanService::machinesTable()`); every query names it through that helper, never a bare `machines`.
- The app reads live and never copies; it writes nothing outside our own database since the Scanner page was deleted (2026-12-04; `StockService::issue` is gone), except Lab Clear all giving back the stock rows older Lab scans made (`TestData::clearStock`), and Plan -> Masterlist writing `molding_resin.part_resins` (a new part's material when it is added, and a changed material, only when the super admin or a sub admin saves or approves it; a planner sends a request; `MasterlistRequests`, migration 041, the user 2026-12-04). Settings -> Data lets the super admin change a row of ANY table it lists, in every database, and add a machine (`DataBrowser::saveRow` / `addMachine`, the user 2026-12-08) or a material to `molding_resin.masterlist` (`addMaterial`, the user 2026-12-10). Read: `molding_resin.masterlist` (resin master, `DB_RESIN_DB`; was trcsystem.molding_resin_masterlist until 2026-11-27, same ids) and `production_monitoring.molding_masterlist` (parts) + `box_scans` (Total Produced) + `users` (IT Operator names) (`DB_PARTS_SCHEMA`), and `molding_resin.part_resins` (part code -> resin id, read first; migration 025, run there by the user's choice, 2026-11-27; columns `partcode`, `resin_id` only, no id), `molding_resin.molding_pool` (the kg on Production stock, the user 2026-12-07) and `molding_resin.molding_movements` (the TC22 scanner's LOAD rows = the material in each machine on the Dashboard and the Production stock pages, the user 2026-12-04). The Plan's part list is `part_resins` + `planner_masterlist` names, not `molding_masterlist` (the user, 2026-12-01). Registered (part may run on machine) = `planner_masterlist.machines` per part + mold, no longer `part_machine_approvals` (the user, 2026-12-03). The app's DB user needs SELECT on them. Joins between `production_monitoring` and `moldingdailyplan` columns need `COLLATE` (different collations).
- Claude does not open the contents of databases outside this project (`production_monitoring`, `trcsystem`, `molding_resin`, `tubepump`) unless the user asks.
- STRICTLY read-only for Claude (the user's rule): only SELECT and SHOW; never INSERT/UPDATE/DELETE/DDL, never change XAMPP settings. Write the SQL in `database/migrations/NNN_name.sql` (and in chat) and let the user run it in phpMyAdmin. This includes writes through the app while testing (a Scanner test writes `scan_logs`): ask first or let the user run that test.
- A migration must be run by the user BEFORE the code that reads its columns is used, or pages fail on a missing column. Say so whenever a change needs one.
- Credentials only in `.env` (template `.env.example`), read with `env()`; connect with `Database::connection()` (PDO, opened once per request, only when used). Never read, print, edit or commit `.env`; the user edits it.
