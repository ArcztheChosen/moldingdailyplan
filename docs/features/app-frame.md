# App frame, login and roles

Current behavior. History and reasons: vault `10 Projects/molding-daily-plan/decisions/app-frame.md`. Full old text: `docs/archive/CLAUDE-2026-11-20.md`.

## Names (all from `app/Config/app.php`, never hardcoded)
- `name` = the system and the browser tab title: "Molding Daily Plan".
- `scanner_name` = header title of the Scanner page: "Machine Board" (passed as `heading` by `ScannerController`). Not shown since the Scanner lost its header (2026-12-04).
- `planner_name` = header title of the Plan pages (Plan, machine pages, Notes) and the LOGIN title (passed as `heading` by `PlannerController`; read directly by `views/pages/login.php`). `tagline` under the login title: "Daily Plan and Material Check".
- Footer of pages behind login: `TRC Molding Daily Plan · Developed by JM` from keys `brand`, `name`, `credit`; on the LEFT, INSIDE `<main class="container">` after the page content, no line above it. The login page has its own footer line.

## Login
- Employee ID only (typed or barcode), no password. `User::findActiveByEmployeeId` (`users.employee_id`): active users only; the exact ID first, then the same digits with or without the two A's of the ID card ("A04260206A" = "04260206", either way, upper or lower case). Since 2026-12-01 the table holds the IDs WITHOUT the A's (the user removed them in phpMyAdmin) while the scanned card still has them.
- Session id regenerated on login; CSRF token on every POST form (`csrf_field()`); no limit on failed attempts (the user's choice).
- `Auth::user()` reloads role, name and Active from the database once per request: a role change counts from the next page, a user turned off is logged out (a DB error keeps the session).
- Roles: admin, planner, scanner. Scanner users land on `/scanner`, or on the Dashboard while Settings → General "Scanner" is off (2026-12-04; `AuthController::home`); the Scanner links then leave the badge menu and the side sheet.

## Super admin and sub admins
- Super admin: not a DB role. The `admin` user whose employee ID is `SUPER_ADMIN_EMPLOYEE_ID` in `.env` (empty = nobody; `Auth::isSuperAdmin()`, `Auth::isSuperAdminId()`, also used by `PlanSignoff`). With or without the A's of the ID card on either side ("A04260918A" = "04260918", 2026-12-01), so removing the A's from the table or from `.env` keeps the super admin.
- Sub admin: an `admin` the super admin turns on with the "Sub admin" switch in Settings → Users (user ids in `app_settings` `sub_admins`; `AppSettings::subAdmins`, `Auth::isSubAdmin`; changing the role away from Admin drops it). Limits: see `settings.md`.
- Plain admins (neither): Settings with the Approvals and Machine log tabs only, from "Approvals" in the badge menu; that menu also has Plan and Scanner (2026-12-01).
- Admin of (option B, the user 2026-12-01; set by the super admin in Settings → Users): a plain admin is All (default), Planner or Scanner (`Auth::sideOf`, `inArea`, `requireArea`; super admin and sub admins always All; planner and scanner users unchanged). Planner: Plan, Notes, Preview, Masterlist, the Approvals tab, Verify plan (Planner ONLY: All does not verify); NO Scanner (page 403, JSON 403) and no Machine log. Scanner: the Scanner and the Machine log tab; NO Plan pages (403 on every `/planner/*`, JSON too), no Approvals, no verify. The badge menu shows only its side: Plan and/or Scanner, then "Approvals" (Planner or All) or "Machine log" (Scanner). The Dashboard and `/board` are for every side.

## Dropdowns (every one: all `select.input`, the Lab shift chip `.lab-shift`, the machine page Status list `.status-list`)
- One look for every open list (the user 2026-12-03, "gawin mo lahat"): rounded and bordered like the field (card background, soft shadow, rounded options, grey hover, arrow turns while open; native selects also bold + blue check on the chosen one). Native selects: CSS only, `@supports (appearance: base-select)` in `app.css`, works in Chrome/Edge 135+ (Zebra's Chrome too when updated); older browsers keep the system list. The Status list is our own listbox, so it looks the same everywhere. A new dropdown gets the `input` class (or the same rules) to match.

## Header (`views/layouts/app.php`, `.arc-*` classes in `app.css`, values copied from `arc.css`; `arc.css` itself is not loaded)
- Arc Header, default variant, every role: TRC logo, app name, full name as subtitle (a page may pass `$headerSub`), Online status, initials badge, nav links. Online (2026-12-01, the user: "mag green nalang sa bilog"): EVERY user sees a green dot on the initials badge (`.arc-dot`, red when offline, "Online"/"Offline" on hover and for screen readers; scanner users too, on their badge (a menu button since 2026-12-01), "gawin mo sa lahat"); the Online pill is gone. No sidebar, no menu bar, no ? button. EXCEPT the Scanner (2026-12-04, option A): a page rendered with `bare => true` has NO header; its ☰ (`#menu_btn`) opens a side sheet (`#side_menu`, `.side-sheet`) with the name, `$headerSub` + Online, the badge menu links (`views/partials/account-links.php`, shared with the header menu) and Logout.
- EVERY role (admin, planner and, since 2026-12-01, scanner: the user "ilipat mo sa bilog"; was a plain Logout button for one tap on a phone): the initials badge is a button that opens a menu (name, role, Logout); closes on a click outside or Escape.
- Nav links: plain text, a gray box with NO border on hover, no underline; 32px tall with a mouse, 44px on touch. In the top row before the Online pill from 640px, on their own row below on narrower screens. The current page is bold.
- `$nav` lists only pages that exist: Dashboard for everyone except planner staff (role planner: no Dashboard text since 2026-11-28, the Plan pages' rail has Board) and scanner users (role scanner: NO nav links at all, not even the Scanner they are on; no empty `<nav>` is printed; the user 2026-12-02: "scanner lang naman sila"); and for NO user on the Dashboard itself and on Plan, Notes and the Sheet preview (2026-11-28: it stays only on Scanner and Settings), Plan for the planner, Scanner for the scanner user. The planner has no Scanner link. EVERY admin (super, sub and plain, plain since 2026-12-01: "dapat nandun din ang Plan at Scanner") finds Plan and Scanner in the initials badge menu, not in the header.
- Dashboard only: the alerts bell sits in the navbar left of the initials badge (`$bell`, see `board.md`).
- Super admin and sub admins (`$boss`): only Dashboard in the top nav; Plan, Scanner, Machine Board (`/board`, 2026-11-25) and Settings in the badge menu (above Logout), and "Super admin" / "Sub admin" under the name.

## Other
- `Database.php` sets the DB session time zone from `APP_TIMEZONE` (`.env`, default Asia/Manila), so "today" and scan times agree.
- Logo `public/assets/images/trc-logo.png` (280px, transparent); favicon `public/assets/images/favicon.png` (64px), linked in `views/partials/head.php`.
