# Deploying to another PC or server

What a new machine needs before the app works. The user runs every SQL in phpMyAdmin (Claude is read-only on databases).

## 1. Files
- Copy the whole project folder (`app/`, `public/`, `routes/`, `views/`, `database/`, root `.htaccess`, `public/.htaccess`). New files are easy to miss (e.g. `app/Services/Masterlist.php`, `public/assets/js/planner-masterlist.js`): a missing PHP file is a 500 on every page.
- `.env` from `.env.example`, filled for THIS server (`DB_NAME`, `DB_RESIN_DB`, `DB_MACHINES_DB`, `DB_PARTS_SCHEMA`, `APP_TIMEZONE`). Never copied from another PC as is.

## 2. Databases (same MariaDB server)
| Database | Needs | From |
|---|---|---|
| `molding_daily_plan` (`DB_NAME`) | our tables, migrations `000` to `042` in order (`040` = roles MH + Logistics, `041` = `masterlist_requests`, `042` = `plan_items.is_draft`) (`032` runs on molding_resin; `031` and `035` are local test clean-ups, skip them on a server) (`docs/STRUCTURE.md`) | `database/migrations/` |
| `molding_machines` (`DB_MACHINES_DB`) | `machines` (Settings -> Data adds and changes rows, so the app user also needs INSERT + UPDATE; to edit the other tables of that page it needs UPDATE on them too, molding_resin and production_monitoring included) | the user's own copy |
| `molding_resin` (`DB_RESIN_DB`) | `masterlist` (material master; id = sack QR number; its `virgin_kg` / `mixed_kg` / `recycled_kg` are written only by Lab Clear all), `part_resins` (part code -> resin id; WRITTEN since 2026-12-04 by Plan -> Masterlist: INSERT for a new part, UPDATE for an approved material change, so the app user needs INSERT + UPDATE on it), `molding_pool` (READ: the kg on Production stock, 2026-12-07), `molding_movements` (READ: the TC22 scanner's LOAD rows = the material in each machine on the Dashboard, 2026-12-04), and `stock_transactions`, `sacks`, `sack_movements`: the Scanner that wrote them was deleted on 2026-12-04; only Lab Clear all still gives back the stock of older Lab scans (`TestData::clearStock`), so it needs write access there only if such rows exist | the owner's dump; then migrations `025`, `029`, `030` |
| `production_monitoring` (`DB_PARTS_SCHEMA`) | `machine_item_history` ("Running · no output yet", 2026-12-11; SELECT only), `box_scans` (Total Produced; the Scanner's running part and mold), `users` (the IT Operator name of `box_scans.scanned_by`), `molding_masterlist` (part names, approvals) | read only, never written |

The app's DB user needs SELECT on the last three and full rights on `molding_daily_plan`.

## 3. molding_resin.masterlist: errno 150
A phpMyAdmin dump creates the table WITHOUT its primary key and adds it later by `ALTER TABLE`. `sacks`, `stock_transactions` and `grade_settings` have foreign keys to `masterlist.id`, so MariaDB refuses the CREATE ("Foreign key constraint is incorrectly formed", errno 150), even with "Enable foreign key checks" off. Fix: put `PRIMARY KEY (id)` inside the `CREATE TABLE` and drop it from the `ALTER`, as in `database/seeds/molding_resin_masterlist_2026-12-01.sql` (the 121-row masterlist of 2026-12-01). The same happens with a phpMyAdmin dump of `molding_daily_plan.users` (seven tables have foreign keys to `users.id`): put `PRIMARY KEY (id)` and `UNIQUE KEY uq_users_employee_id (employee_id)` inside the `CREATE TABLE` (done this way on 2026-12-04, 16 users).

## 4. After a new masterlist
The 2026-12-01 masterlist keeps one id per material name, so `part_resins` rows on the dropped ids (424–484) found no material ("No matching material name"). Run `029` (old id -> the id with the same name) and `030` (BOOT RUBBER -> 372 + 373). Nothing is deleted. Check, expect no rows:

```sql
SELECT p.partcode, p.resin_id FROM molding_resin.part_resins p
LEFT JOIN molding_resin.masterlist m ON m.id = p.resin_id WHERE m.id IS NULL;
```

Sacks whose QR still carries an old id (424–484) are not found by the Scanner: they need new labels.

## 5. Quick check
- Login page opens; Plan → a machine → type a part: it lists parts with a Material.
- Plan → Masterlist shows rows (else 027 is not run).
- Apache's `logs/error.log` names the missing file, table or column when a page fails.

## 6. Email (alerts, 2026-12-10)
- `.env` needs `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USER` (the sending Google Workspace account), `MAIL_PASS` (its App Password: 2-Step Verification on, then Google Account -> Security -> App passwords), `MAIL_FROM` (empty = MAIL_USER), `MAIL_FROM_NAME`. See `.env.example`.
- A new App Password (expired or changed): double-click `bin\set-mail-pass.bat` on that PC, type it (hidden; Google's spaces are fine), then press Send a test in Settings -> Alerts. It changes only the `MAIL_PASS` line of `.env` (added when missing) and checks it is 16 letters.
- PHP needs the `openssl` extension (on in XAMPP's PHP 8.2) and the PC needs to reach smtp.gmail.com on port 587.
- Test: `C:\xampp\php\php.exe tests/mail_check.php someone@example.com` -> "SENT to …", or "NOT SET UP" / "FAILED: <the server's answer>".
- **Emails with no Task Scheduler** (2026-12-11): every open page (the TV `/board` too) calls the public `GET /mail/tick` each minute, which runs the same job at most once a minute (`MailJobs::tick`, `storage/mail-tick` + `storage/mail-jobs.lock`, shared with the task). So the emails go out while ANY page is open; the task below is the backup for when no page is open (TV off at night). Needs `MAIL_*` in `.env` and migration 045 either way; Apache must be able to write `storage/`.
- **Automatic emails** (alerts + the shift's plan Excel, 2026-12-10): run migration **045** first (the sent emails are kept in `storage/mail-sent.json`, no table; the web root never serves storage/), then add ONE Windows Task Scheduler job on the PC that is always on. In PowerShell as Administrator:
  `schtasks /Create /TN "Molding Daily Plan emails" /SC MINUTE /MO 1 /RU SYSTEM /TR "C:\xampp\htdocs\moldingdailyplan\bin\mail-jobs.bat"`
  (change the path if the app is elsewhere). It runs `bin/mail-jobs.php` every minute and writes only SENT / FAILED lines to `bin/mail-jobs.log`; a failure also shows as a red box in Settings -> General. Stop it: `schtasks /Delete /TN "Molding Daily Plan emails" /F`.
- Test without sending: `C:\xampp\php\php.exe tests/mail_jobs_check.php "2026-12-09 day"` (checks + a dry run) or `C:\xampp\php\php.exe bin/mail-jobs.php --dry-run`. Test that sends: `C:\xampp\php\php.exe bin/mail-jobs.php --to=you@example.com --shift="2026-12-09 day"` (every email of that shift to you only, the plan even when not verified, nothing remembered).

- **TV board on a PC** (the user 2026-12-15, Dahua screen): turn off sleep and screen-off on that PC and open `/board` as usual, F11. Steps: `docs/TV-BOARD.md`.

- **Different from plan record** (2026-12-15): run migration **046** (`mismatch_log`) before using the Record page; `MailJobs::run` (the every-minute job or any open page) fills it, even with the Alert email switch off. It records from the day it is run; older shifts are not back-filled.
- **New runs follow a copy** (2026-12-19): run migration **052** (`plan_copy_links`) on `molding_daily_plan` to use it; without it Copy and adding a run work as before and nothing follows.
- **Cause pop-up + held alert email** (2026-12-16): run migration **047** after 046. Until then alert emails go out at once, as before.
- **Undo on Masterlist requests** (2026-12-17): run migration **048**. The app's DB user needs DELETE on `molding_resin.part_resins` to undo a new part that was linked.
