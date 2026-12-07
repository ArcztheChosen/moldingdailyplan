# Deploying to another PC or server

What a new machine needs before the app works. The user runs every SQL in phpMyAdmin (Claude is read-only on databases).

## 1. Files
- Copy the whole project folder (`app/`, `public/`, `routes/`, `views/`, `database/`, root `.htaccess`, `public/.htaccess`). New files are easy to miss (e.g. `app/Services/Masterlist.php`, `public/assets/js/planner-masterlist.js`): a missing PHP file is a 500 on every page.
- `.env` from `.env.example`, filled for THIS server (`DB_NAME`, `DB_RESIN_DB`, `DB_MACHINES_DB`, `DB_PARTS_SCHEMA`, `APP_TIMEZONE`). Never copied from another PC as is.

## 2. Databases (same MariaDB server)
| Database | Needs | From |
|---|---|---|
| `molding_daily_plan` (`DB_NAME`) | our tables, migrations `000` to `042` in order (`040` = roles MH + Logistics, `041` = `masterlist_requests`, `042` = `plan_items.is_draft`) (`032` runs on molding_resin; `031` and `035` are local test clean-ups, skip them on a server) (`docs/STRUCTURE.md`) | `database/migrations/` |
| `molding_machines` (`DB_MACHINES_DB`) | `machines` | the user's own copy |
| `molding_resin` (`DB_RESIN_DB`) | `masterlist` (material master; id = sack QR number; its `virgin_kg` / `mixed_kg` / `recycled_kg` are WRITTEN by the Scanner), `part_resins` (part code -> resin id; WRITTEN since 2026-12-04 by Plan -> Masterlist: INSERT for a new part, UPDATE for an approved material change, so the app user needs INSERT + UPDATE on it), `molding_movements` (READ: the TC22 scanner's LOAD rows = the material in each machine on the Dashboard, 2026-12-04), and the Scanner writes `stock_transactions` (OUT / BLEND_OUT, `machine_id` from migration 032), `sacks.remaining_kg`, `sack_movements` (2026-12-02; `stock_transactions` has `fk_stock_sack` + `fk_stock_resin` since 2026-12-03, so a sack not in `sacks` is written with `sack_no` NULL): the app's DB user needs SELECT, INSERT, UPDATE on these | the owner's dump; then migrations `025`, `029`, `030` |
| `production_monitoring` (`DB_PARTS_SCHEMA`) | `box_scans` (Total Produced; the Scanner's running part and mold), `users` (the IT Operator name of `box_scans.scanned_by`), `molding_masterlist` (part names, approvals) | read only, never written |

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
