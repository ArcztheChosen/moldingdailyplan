# Folder Structure — Molding Daily Plan

Rule: **only `public/` is reachable from the browser.** The root `.htaccess` forwards every request to `public/`, so `app/`, `docs/`, `database/`, etc. cannot be opened by URL.

```
moldingdailyplan/
├── .htaccess               Forwards every request to public/ — DO NOT DELETE
├── CLAUDE.md               Rules for Claude
├── .env                    Local secrets (DB host/user/password) — never share or commit
├── .env.example            Template for .env (safe to share)
├── .gitignore              Keeps .env and generated storage files out of git
│
├── public/                 Web root
│   ├── index.php           Front controller: every request that is not a real file lands here
│   ├── .htaccess           Companion to the root .htaccess — DO NOT DELETE
│   ├── assets/
│   │   ├── css/app.css     The single stylesheet: tokens + components (shadcn-style). Edited directly.
│   │   ├── js/             per-page JS (login.js, dashboard.js, planner-machine.js (the Plan page), planner-masterlist.js, planner-notes.js, planner-preview.js, stock.js, stock-loaded.js) and modules/ (line-tabs.js, table-pager.js)
│   │   ├── images/         Compressed images (logo, ...)
│   │   ├── sounds/         the /board alert sounds (alert-horn, alert-intruder, alert-red, alert-klaxon .wav; built by hand from tones, no download; list in app/Config/alert_sounds.php)
│   │   └── fonts/
│   └── uploads/            User-uploaded files
│
├── app/                    PHP application code
│   ├── bootstrap.php       Loaded first by every entry point: helpers, .env, Database
│   ├── Config/             app.php (system name), database.php (reads .env: app DB, resin DB molding_resin, machines DB molding_machines, parts DB production_monitoring), machine_statuses.php (the 12 Excel statuses), yellow_machines.php (machines yellow in the Excel), part_weights.php (PW / RW / cavity per part + mold for the Mats formula, generated from the PLANNER MASTERLIST)
│   ├── Core/               Env.php (.env reader), Database.php (PDO), Auth.php (session, CSRF), Shift.php (day/night shift)
│   ├── Controllers/        Receive the request, return a view/JSON (AuthController, DashboardController (also the public /board), PlannerController, SettingsController (the super admin, and a limited Settings for the sub admins it chooses), StockController (Production stock, Loaded, History and its Excel, Preview of the verified plan))
│   ├── Models/             Database queries per table (User: login lookup, list, add, update; no delete)
│   ├── Services/           Business logic (ScanService: machine lookup, plan, board, alerts; StockService: the Production stock pages (read only: pools, movements, loads, history); TableExcel: a plain .xlsx table (History); DataBrowser: Settings -> Data (every table, editable by the super admin); TestData: the Lab; PlannerActivity: who is on a line and who edited it; PlanSignoff: Verified by / Received by; Masterlist: the planner's masterlist (planner_masterlist); MasterlistRequests: Masterlist requests (new part, material change; table masterlist_requests) and the part's material in molding_resin.part_resins; PlannerService: the plan per machine and part search; PlanExcel: the plan as an .xlsx with the TOTAL/RUNNING block, the notes and the CRITICAL stars; AppSettings: the switches of the Settings page, table app_settings; PartApprovals: parts run on a machine they are not registered for, table part_approvals)
│   ├── Middleware/         Empty (auth and CSRF checks live in Core/Auth.php)
│   └── Helpers/            functions.php: e(), url(), asset()
│
├── views/                  HTML templates (PHP)
│   ├── layouts/            auth.php (login, errors), app.php (pages behind login: Arc-style header, no sidebar), wall.php (the public TV board /board: no user, no menu)
│   ├── partials/           head.php (meta, canonical, CSS link), plan-rail.php (the Teams rail of the Plan pages: Board, Plan, Notes, Preview), stock-rail.php (Board, Stock, Loaded, History, Preview), account-links.php (the initials badge menu), settings-data.php (the Settings -> Data tab)
│   ├── components/         Reusable: alert.php, skeleton.php (loading shapes of the Dashboard and Plan page)
│   ├── pages/              One file per page — holds the single H1 (login, dashboard, planner-machine, planner-masterlist, planner-notes, planner-preview, settings, stock, stock-loaded, stock-preview, stock-history)
│   └── errors/             403, 404, 500
│
├── routes/web.php          URL → controller map: 'METHOD /path' => [Controller, method]
├── resources/images/       Original images before compression
├── resources/labels/       Printable TEST sack labels (resin-labels-test.pdf and its .html), not served by the web
├── database/               migrations/ (SQL files the user runs in phpMyAdmin: 000 base tables up to 042 plan_items draft, table below; 025 part_resins lives in molding_resin; each must be run before the code that reads it) and seeds/ (data dumps, e.g. molding_resin_masterlist_2026-12-01.sql: the masterlist with its PRIMARY KEY inside CREATE)
├── storage/                cache/, logs/, sessions/ — contents are safe to delete; mail-sent.json = the automatic emails already sent; mail-problem.json = why they fail now (the red box) (MailJobs; deleting it may resend the running shift's alerts once); test-data.json = the ids Settings → Lab made (do NOT delete while test data exists)
├── scripts/                Maintenance scripts (sitemap, image compression) — none yet
├── tests/                  run_now_check.php, copy_day_check.php, data_edit_check.php, material_check.php, material_link_check.php, planned_by_check.php, tc22_loads_check.php (checks that change nothing; run with C:\xampp\php\php.exe tests\<name>.php, exit 0 = pass), mail_check.php, mail_jobs_check.php, ran_before_check.php
├── bin/                    mail-jobs.php + mail-jobs.bat: the every-minute automatic emails (Task Scheduler; CLI only, outside public/); set-mail-pass.bat + .ps1: a new App Password into MAIL_PASS of .env
└── docs/                   CHECKLIST.md, STRUCTURE.md, DOMAIN.md, CODEMAP.md (where each route/function lives), DEPLOY.md (setting up another PC or server), MATERIAL_LINKS.md (material names to make the same as a resin name, to confirm), features/ (one spec per page), archive/ (the old CLAUDE.md)
```

## Rules

- **No build step.** `public/assets/css/app.css` and `public/assets/js/*` are the source files; the browser loads them directly. Not minified yet (see #23 in the checklist).
- **CSS:** colors, radii and shadows live in `:root` of `app.css`. Use the component classes (`btn`, `input`, `card`, `alert`, `badge`) in views.
- **Safe to delete:** contents of `storage/cache` and `storage/logs`.
- **Do not delete:** `app/`, `views/`, `routes/`, `database/`, `public/`, `public/uploads/`, `.env`, and both `.htaccess` files.
- **Secrets:** database credentials live only in `.env`. The root `.htaccess` forwards everything to `public/`, so `.env` cannot be opened by URL (checked: 403/404).
- **Database:** `molding_daily_plan` (MariaDB on XAMPP; the name lives only in `.env` `DB_NAME`). Get a connection with `Database::connection()`; it is opened once per request and only when first used.
- **Request flow:** `public/index.php` → `routes/web.php` → `Controller` → `Model` (→ `Service`/`Middleware` later) → `views/` via `render()`.
- **Login security:** CSRF token on every POST form (`csrf_field()`), session id regenerated on login, session files in `storage/sessions` (outside the web root), no limit on failed logins (user's choice), generic error text, and the real cause of any 500 goes to the PHP error log only.

## Migrations (`database/migrations/`, run by the user in phpMyAdmin, in order)

Each must be run BEFORE the code that reads it is used.

| File | What it does | Needed by |
|---|---|---|
| `000_base_tables.sql` | production_lines, machines, users | everything |
| `001_scanner_tables.sql` | plan_items, scan_logs | Scanner, Dashboard |
| `002_scan_logs_rename_reorder.sql` | scan_logs column names and order | Scanner |
| `003_production_monitoring_molding_masterlist.sql` | parts master copy into production_monitoring (that DB only) | part search |
| `004_planner_tables.sql` | plan_items.part_id, target, kls; material_resin_map (dropped in 020) | Plan page |
| `005_plan_items_readable_names.sql` | readable machine_code, part_code, part_name, material | Plan, Scanner, Dashboard |
| `006_planner_fixes.sql` | same part twice; `plan_items.material_id` nullable | Plan page |
| `007_machine_status.sql` | `plan_items.status` + `status_name` | Plan, Dashboard |
| `008_plan_items_set_no.sql` | Mold # (`set_no`, renamed `mold` in 022) | every page that reads the plan |
| `009_lines_2_to_7.sql` | 80 machines of Lines 2–7 (Line 8 left out on purpose; 99 in all) | — |
| `010_shift.sql` | plan_items.shift, scan_logs.shift | everything |
| `011_scan_logs_part_code.sql` | scan_logs.part_code, part_result | Scanner, board |
| `012_scan_logs_plan_item_id.sql` | scan_logs.plan_item_id | Scanner, board |
| `013_plan_notes.sql` | plan_notes | Notes, Excel |
| `014_app_settings.sql` | app_settings | Settings (defaults work without it) |
| `015_part_approvals.sql` | part_approvals | Approvals (empty without it) |
| `016_scan_logs_part_registered.sql` | scan_logs.part_registered | Scan history ⚠ |
| `017_rename_database.sql` | plan_board → moldingdailyplan (done 2026-11-20) | — |
| `018_plan_items_priority.sql` | plan_items.priority (1–7, NULL = none) | Plan, Dashboard, `/board`, Scanner, Excel |
| `019_planner_activity.sql` | planner_presence (who is on a line now, 1 row per user) + plan_line_edits (last edit per shift and line) | Plan page line tabs, machine page heartbeat |
| `020_drop_material_resin_map.sql` | DROP material_resin_map (names are matched as they are, fixed in the master lists) | Materials |
| `021_scan_logs_no_unlinked.sql` | scan_logs result unlinked -> wrong (no more "Material not linked") | Scan history, Alerts |
| `022_plan_items_mold.sql` | plan_items.set_no renamed `mold` | Plan page, Scanner, board (run with the code) |
| `023_scan_logs_mold.sql` | scan_logs.mold + mold_result (the Scanner's mold step) | Scanner, board, Alert history |
| `024_plan_items_critical.sql` | plan_items.is_critical (the ★ Critical button) | Plan, board, Excel |
| `025_part_resins.sql` | molding_resin.part_resins (part code -> resin id) | Plan part list, material check |
| `026_machines_foreign_keys.sql` | keys + foreign keys after machines moved to molding_machines | every page |
| `027_planner_masterlist.sql` | planner_masterlist + 763 rows from the PLANNER MASTERLIST Excel | Plan -> Masterlist, Mats, Part Name |
| `028_planner_masterlist_clear_copied.sql` | clears cavity/PW/RW copied from mold #1 | Masterlist |
| `029_part_resins_new_ids.sql` | part_resins moved off ids 424-484 (gone from the re-imported masterlist) to the id with the same name; UPDATE IGNORE only, nothing deleted | Plan Material, Scanner material check |
| `030_part_resins_boot_rubber.sql` | BOOT RUBBER (A5433-295-00, -03-000): id 484 -> 372 PBT + 373 TPE, both count | Plan Material, Scanner |
| `031_clear_test_leftovers_2026_12_02.sql` | local only: removes the Lab 08 leftovers (run 978, request 16) and Claude's test scans 408–409 | — |
| `032_stock_transactions_machine_id.sql` | runs on molding_resin: stock_transactions.machine_id (FK molding_machines.machines) | Scanner stock |
| `033_scan_logs_sack_fields.sql` | scan_logs.sack_no, kg, form, stock_tx_id | Scanner, stock |
| `035_clear_real_tests_2026_12_02.sql` | local only: undoes the REAL Scanner tests on 4S3B (runs 985, 990, scans, stock rows, balances) | — |
| `036_plan_items_sort_order.sql` | plan_items.sort_order (the dragged run order) | Plan, Scanner, Dashboard, Excel (every run list) |
| `037_remove_material_test_runs.sql` | local only: removes 3 test runs of 2026-12-02 | — |
| `038_plan_items_circled.sql` | plan_items circled flag (the red ring) | Plan, Excel, Sheet preview |
| `039_plan_line_edits_every_editor.sql` | plan_line_edits: one row per shift, line and user | Excel PLANNED BY |
| `040_users_role_mh_logistics.sql` | user roles MH and Logistics | Settings -> Users |
| `041_masterlist_requests.sql` | masterlist_requests | Plan -> Masterlist, Approvals |
| `042_plan_items_draft.sql` | plan_items.is_draft (Copy all drafts) | Plan, Dashboard, Excel |
