<?php

declare(strict_types=1);

/**
 * Settings: for the super admin (an admin whose employee ID is set in .env) and, LIMITED, for a sub admin: an admin the
 * super admin chose with the "Sub admin" switch in Users (the user, 2026-11-19; other admins get 403): no General tab, and in Users only non-admin users (no admin can be made,
 * changed or turned off by a sub admin); Approvals as the super admin. Tabs (option B, 2026-11-17):
 * General (switches), Users, Approvals. Every change is a plain form post.
 */
final class SettingsController
{
    private const TABS = ['general', 'users', 'alerts', 'approvals', 'data', 'test']; // data = every table, super admin only (2026-12-08) // test = Test data, super admin only (2026-11-23) // (the Machine log tab was removed 2026-12-10) alerts = the board's alert history (2026-11-23)
    private const MESSAGES = [
        'saved'   => ['success', 'Saved.'],
        'added'   => ['success', 'User added.'],
        'failed'  => ['error', 'Could not save. Run database/migrations/014_app_settings.sql first, then try again.'],
        'invalid' => ['error', 'Check the fields: employee ID without spaces (up to 30 characters), a name, and a role.'],
        'taken'   => ['error', 'That employee ID is already used by another user.'],
        'self'    => ['error', 'You cannot change your own role or turn yourself off.'],
        'csrf'    => ['error', 'The page expired. Try again.'],
        'decided' => ['success', 'Saved.'],
        'none_picked' => ['error', 'Pick at least one request first.'],
        'material_gone' => ['error', 'That part no longer has the old material in molding_resin.part_resins, so nothing changed. Reject the request.'],
        'material_decided' => ['error', 'That change was decided already.'],
        'undone' => ['success', 'Undone.'],
        'undo_changed' => ['error', 'Not undone: the part’s material was changed again after that request.'],
        'undo_gone' => ['error', 'Not undone: that Masterlist row is no longer there.'],
        'undo_old' => ['error', 'Not undone: it was approved before Undo existed. Delete the row on Plan → Masterlist.'],
        'undo_grant' => ['error', 'Not undone: this system may not delete from molding_resin.part_resins (ask IT for DELETE on it).'],
        'undo_not_ready' => ['error', 'Run database/migrations/048_masterlist_undo.sql first.'],
        'no_material_table' => ['error', 'Could not save. Run database/migrations/041_masterlist_requests.sql first, then try again.'],
        'add_failed' => ['error', 'Not added.'],
        'email_note' => ['success', ''], // the text is in $_SESSION['settings_note'] (Alerts -> Email)
        'email_error' => ['error', ''],
        'no_table' => ['error', 'Could not save. Run database/migrations/015_part_approvals.sql first, then try again.'],
        'denied'  => ['error', 'Only IT Admin can do that.'],
        'test_made' => ['success', 'Test data made.'],
        'test_removed' => ['success', 'All test data cleared.'],
        'test_lines' => ['error', 'Pick at least one line.'],
    ];

    /** GET /planner/approvals: the 4M list on the Plan rail, out of Settings (the user 2026-12-10), for whoever approves 4M. */
    public static function approvals(): void
    {
        Auth::requireRole('admin');
        if (!Auth::may('4m')) {
            http_response_code(403);
            render('errors/403', ['title' => 'Access denied', 'noindex' => true]);
            exit;
        }
        $_GET['tab'] = 'approvals';
        self::index(true);
    }

    /** GET /stock/users: the Users tab on the Stock rail, out of Settings (the user 2026-12-10), for an Admin of MH. */
    public static function users(): void
    {
        Auth::requireRole('admin');
        if (!self::mhOnly()) {
            http_response_code(403);
            render('errors/403', ['title' => 'Access denied', 'noindex' => true]);
            exit;
        }
        $_GET['tab'] = 'users';
        self::index(true);
    }

    public static function index(bool $rail = false): void
    {
        if (!$rail) {
            self::guard();
        }
        $tabs = $rail ? [(string) $_GET['tab']] : self::tabs();
        $tab = in_array($_GET['tab'] ?? '', $tabs, true) ? $_GET['tab'] : $tabs[0];
        [$alertType, $alertMessage] = self::MESSAGES[$_GET['msg'] ?? ''] ?? ['', ''];
        if (($_GET['msg'] ?? '') === 'add_failed' && isset($_SESSION['settings_error'])) { // the refused add's own text (2026-12-04)
            $alertMessage = 'Not added: ' . $_SESSION['settings_error'];
            unset($_SESSION['settings_error']);
        }
        if (in_array($_GET['msg'] ?? '', ['email_note', 'email_error'], true)) {
            $alertMessage = (string) ($_SESSION['settings_note'] ?? '');
            unset($_SESSION['settings_note']);
            if ($alertMessage === '') { // a reload: the note was shown already, so no empty toast (the user 2026-12-10)
                $alertType = '';
            }
        }

        $data = [
            'tab'          => $tab,
            'alertType'    => $alertType,
            'alertMessage' => $alertMessage,
            'me'           => (int) Auth::user()['id'],
            'tabs'         => $tabs,
            'railMode'     => $rail, // the Plan rail instead of the Settings list (/planner/approvals)
            'super'        => Auth::isSuperAdmin(), // only the super admin sets Sub admin and Admin of
            'can4m'        => Auth::may('4m'), // the 4M list of Approvals (2026-12-10)
            'addRoles'     => self::givable(),
            'subAdmins'    => AppSettings::subAdmins(),
            'adminSides'   => AppSettings::adminSides(), // "Admin of" (2026-12-01; also who verifies, replacing Can verify)
            'pendingCount' => self::waiting(), // the badge on the Approvals tab (+ material changes, 2026-12-04)
        ];
        if ($tab === 'general') {
            $data['cardView'] = AppSettings::on('board_card_view');
            $data['plannedBy'] = AppSettings::on('board_planned_by');
            $data['noOutput'] = AppSettings::on('board_no_output');
            $data['planSignoff'] = PlanSignoff::on();
            $data['copyDate'] = AppSettings::on('plan_copy_date');
            $data['alertSound'] = AppSettings::alertSound()['key'];
            $data['alertAgain'] = AppSettings::on('alert_again');
            $data['alertAgainMin'] = (int) AppSettings::get('alert_again_min');
            $data['alertSounds'] = require __DIR__ . '/../Config/alert_sounds.php';
        } elseif ($tab === 'approvals') {
            $data['show'] = in_array($_GET['show'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_GET['show'] : 'pending';
            $data['q'] = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60);
            $data += Auth::may('4m') ? PartApprovals::forSettings($data['show'], $data['q']) : ['requests' => []];
            // 10 a page like Alerts (the user, 2026-12-08), cut from the list's newest 100
            $data['total'] = count($data['requests']);
            $data['pageNo'] = max(1, min((int) ($_GET['page'] ?? 1), (int) ceil($data['total'] / ScanService::ALERTS_PAGE)));
            $data['requests'] = array_slice($data['requests'], ($data['pageNo'] - 1) * ScanService::ALERTS_PAGE, ScanService::ALERTS_PAGE);
            $found = Auth::may('overall') ? MasterlistRequests::forSettings((int) ($_GET['req'] ?? 1)) : ['rows' => [], 'decided' => 0]; // ?req=N: the next 10 decided
            [$data['masterlistRequests'], $data['masterlistDecided']] = [$found['rows'], $found['decided']]; // 2026-12-04; sub admins of Admin since 2026-12-10
        } elseif ($tab === 'users') {
            $data['users'] = User::all();
            if ($rail) { // an Admin of MH: only the users it may change, and itself
                $data['users'] = array_values(array_filter($data['users'], fn (array $u) => (int) $u['id'] === (int) Auth::user()['id'] || self::mayEdit($u)));
            }
        } elseif ($tab === 'alerts') {
            $data += self::alertsData();
            if (Auth::may('email')) { // the Email card: super admin and Admin of Admin (the user 2026-12-10)
                $data['receivers'] = AlertMail::receivers();
                $data['emailLines'] = DataBrowser::lookup('lines');
                $data['emailOn'] = AppSettings::on('alert_email');
                $data['emailReady'] = Mailer::missing() === [];
            }
        } elseif ($tab === 'data') {
            $data['d'] = DataBrowser::view($_GET);
            $data['menu'] = DataBrowser::menu();
            $data['edit'] = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : null;
            $data['dataError'] = $_SESSION['data_error'] ?? null;
            unset($_SESSION['data_error']);
        } elseif ($tab === 'test') {
            $data['testSummary'] = TestData::summary();
            $data['testLines'] = Database::connection()->query('SELECT l.name, COUNT(m.id) AS machines FROM production_lines l LEFT JOIN ' . ScanService::machinesTable() . ' m ON m.line_id = l.id AND m.is_active = 1 GROUP BY l.id, l.name ORDER BY l.id')->fetchAll(PDO::FETCH_KEY_PAIR); // line => active machines
            $data['testShift'] = self::labShift();
            $data['testShifts'] = [Shift::current(), Shift::next()]; // the Lab chip: now or the next shift (the user, 2026-11-26)
            $data['testLog'] = TestData::log(); // the Lab console: what every test made (option A, the user 2026-11-24)
            $data['testRows'] = TestData::rows();
        }

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/settings', ['title' => ($rail ? ucfirst($tab) . ' | ' : 'Settings | ') . $app['name'], 'noindex' => true, 'wide' => true] + $data, 'app');
    }

    /** General: the switches (an unchecked checkbox sends nothing, so it means off). */
    public static function save(): void
    {
        self::guardPost('general');
        if (!Auth::isSuperAdmin()) {
            self::back('users', 'denied'); // the switches are the super admin's
        }
        try {
            if (in_array((int) ($_POST['alert_again_min'] ?? 0), AppSettings::ALERT_AGAIN_MINUTES, true)) { // only 15, 30 or 60
                AppSettings::set('alert_again_min', (string) (int) $_POST['alert_again_min'], (int) Auth::user()['id']);
            }
            foreach (['board_card_view', 'board_planned_by', 'board_no_output', 'plan_calendar', 'plan_signoff', 'plan_copy_date', 'alert_again'] as $name) { // Scan without a plan + Scanner removed from Settings (the user 2026-12-04): both stay off // every switch of the form; unchecked sends nothing = off
                AppSettings::set($name, isset($_POST[$name]) ? '1' : '0', (int) Auth::user()['id']);
            }
            $sounds = require __DIR__ . '/../Config/alert_sounds.php';
            if (isset($sounds[$_POST['alert_sound'] ?? ''])) { // only a known sound is saved
                AppSettings::set('alert_sound', (string) $_POST['alert_sound'], (int) Auth::user()['id']);
            }
        } catch (PDOException) {
            self::back('general', 'failed'); // most likely migration 014 is not run yet
        }
        self::back('general', 'saved');
    }

    /** Alerts -> Email (super admin and Admin of Admin): the on/off switch and the receivers grid; "test" sends the sample to the saved ones. */
    public static function saveEmail(): void
    {
        self::guardPost('alerts');
        if (!Auth::may('email')) { // super admin and Admin of Admin
            self::back('alerts', 'denied');
        }
        if (($_POST['do'] ?? '') === 'test') {
            $to = array_column(AlertMail::receivers() ?? [], 'email');
            $error = $to === [] ? 'Add and save a receiver first.' : (Mailer::missing() ? 'Fill ' . implode(', ', Mailer::missing()) . ' in .env.' : MailJobs::testAlert($to)); // the newest real alert (2026-12-11)
            if ($to !== []) {
                $error === null ? MailJobs::clearProblem() : MailJobs::problem($error);
            }
            $_SESSION['settings_note'] = $error === null ? 'Test alert sent to ' . count($to) . ' receiver' . (count($to) === 1 ? '' : 's') . '.' : 'Not sent: ' . $error;
            self::back('alerts', $error === null ? 'email_note' : 'email_error');
        }
        if (($_POST['do'] ?? '') === 'test_plan') { // this shift's plan Excel now, even before Verified (the user 2026-12-11)
            $to = array_column(AlertMail::receivers() ?? [], 'email');
            $error = $to === [] ? 'Add and save a receiver first.' : (Mailer::missing() ? 'Fill ' . implode(', ', Mailer::missing()) . ' in .env.' : MailJobs::testPlan($to));
            $_SESSION['settings_note'] = $error === null ? 'Test plan sent to ' . count($to) . ' receiver' . (count($to) === 1 ? '' : 's') . '.' : 'Not sent: ' . $error;
            self::back('alerts', $error === null ? 'email_note' : 'email_error');
        }
        if (($_POST['do'] ?? '') === 'test_loaded') { // this shift's Loaded Excel so far, now (the user 2026-12-11)
            $to = array_column(AlertMail::receivers() ?? [], 'email');
            $error = $to === [] ? 'Add and save a receiver first.' : (Mailer::missing() ? 'Fill ' . implode(', ', Mailer::missing()) . ' in .env.' : MailJobs::testLoaded($to));
            $_SESSION['settings_note'] = $error === null ? 'Test Loaded sent to ' . count($to) . ' receiver' . (count($to) === 1 ? '' : 's') . '.' : 'Not sent: ' . $error;
            self::back('alerts', $error === null ? 'email_note' : 'email_error');
        }
        $lineIds = array_map('intval', array_keys(DataBrowser::lookup('lines')));
        $error = AlertMail::saveReceivers((array) ($_POST['r'] ?? []), $lineIds, (int) Auth::user()['id']);
        if ($error === null) {
            AppSettings::set('alert_email', isset($_POST['alert_email']) ? '1' : '0', (int) Auth::user()['id']);
        }
        $_SESSION['settings_note'] = $error ?? 'Saved.';
        self::back('alerts', $error === null ? 'email_note' : 'email_error');
    }

    /** Data: change a row of a table, or add a machine or a material (super admin only). */
    public static function saveData(): void
    {
        self::guardPost('data'); // only the super admin has this tab
        $key = (string) ($_POST['t'] ?? '');
        $row = (string) ($_POST['row'] ?? '');
        $values = (array) ($_POST['v'] ?? []);
        $error = $row === 'new'
            ? match ($key) {
                'machines'  => DataBrowser::addMachine($values),
                'materials' => DataBrowser::addMaterial($values),
                default     => 'Rows are added to machines and materials only.',
            }
            : DataBrowser::saveRow($key, $row, $values, (array) ($_POST['was'] ?? []), (int) Auth::user()['id']);
        parse_str((string) ($_POST['back'] ?? ''), $back); // the search, filters and page it was saved from
        $back = array_intersect_key($back, ['q' => 1, 'sort' => 1, 'dir' => 1, 'f' => 1, 'page' => 1]);
        if ($error !== null) {
            $_SESSION['data_error'] = $error;
            $back['edit'] = $row;
        }
        redirect('settings?' . http_build_query(['tab' => 'data', 't' => $key] + $back + ($error === null ? ['msg' => 'saved'] : [])));
    }

    public static function addUser(): void
    {
        self::guardPost('users');
        $role = (string) ($_POST['role'] ?? '');
        if (!in_array($role, self::givable(), true)) {
            self::back('users', 'denied'); // e.g. an Admin of MH adding a planner
        }
        $error = User::add(trim((string) ($_POST['employee_id'] ?? '')), trim((string) ($_POST['full_name'] ?? '')), $role);
        if ($error === null && $role === 'admin' && self::mhOnly()) { // an Admin of MH adds an Admin of MH
            self::saveSide((int) User::findActiveByEmployeeId(trim((string) $_POST['employee_id']))['id'], 'mh');
        }
        self::back('users', $error ?? 'added');
    }

    public static function updateUser(): void
    {
        self::guardPost('users');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) Auth::user()['id']) {
            self::back('users', 'self'); // the super admin must stay an active admin, or Settings locks itself out
        }
        $stmt = Database::connection()->prepare('SELECT id, employee_id, role FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $role = (string) ($_POST['role'] ?? '');
        if (!$row || !self::mayEdit($row) || ($role !== $row['role'] && !in_array($role, self::givable(), true))) {
            self::back('users', 'denied'); // a user this admin may not change, or a role it may not give (the old scanner keeps its own)
        }
        $error = User::update($id, $role, isset($_POST['active']));
        try {
            if ($error === null && (Auth::isSuperAdmin() || $role !== 'admin')) { // Sub admin and Admin of: set by the super admin only; gone with the admin role
                $subs = array_diff(AppSettings::subAdmins(), [$id]);
                if ($role === 'admin' && isset($_POST['sub'])) {
                    $subs[] = $id;
                }
                AppSettings::set('sub_admins', implode(',', $subs), (int) Auth::user()['id']);
                self::saveSide($id, $role === 'admin' ? (string) ($_POST['side'] ?? '') : '');
            } elseif ($error === null && self::mhOnly()) {
                self::saveSide($id, 'mh'); // an Admin of MH makes an Admin of MH only
            }
        } catch (PDOException) {
            self::back('users', 'failed'); // migration 014 not run yet
        }
        self::back('users', $error ?? 'saved');
    }

    /**
     * "Admin of" of one user (option B, the user 2026-12-01 and 2026-12-10): planner, mh or admin; anything else or another
     * role = not set (taken off the list). It also decides who verifies the plan (PlanSignoff::can).
     */
    private static function saveSide(int $id, string $side): void
    {
        $sides = AppSettings::adminSides();
        unset($sides[$id]);
        if (in_array($side, AppSettings::ADMIN_SIDES, true)) {
            $sides[$id] = $side;
        }
        AppSettings::set('admin_sides', implode(',', array_map(fn (int $k, string $v) => "$k:$v", array_keys($sides), $sides)), (int) Auth::user()['id']);
    }

    /** Approvals: approve or reject a part run on a machine it is not registered for (or change the decision). */
    public static function decideApproval(): void
    {
        Auth::requireRole('admin');
        // back to the page it was sent from: the Plan rail's Approvals or Settings -> Approvals (2026-12-10)
        $to = fn (string $msg, string $show = 'pending') => redirect(($_POST['from'] ?? '') === 'planner' ? 'planner/approvals?show=' . $show . '&msg=' . $msg : 'settings?tab=approvals&show=' . $show . '&msg=' . $msg);
        if (!Auth::verifyCsrf($_POST['_token'] ?? null)) {
            $to('csrf');
        }
        if (!Auth::may('4m')) {
            $to('denied'); // 4M: the super admin and the sub admins of Planner (2026-12-10)
        }
        // a row button sends pick = "id|status"; the bulk buttons send status + the checked ids[] (option B, 2026-12-01)
        [$one, $pick] = array_pad(explode('|', (string) ($_POST['pick'] ?? ''), 2), 2, '');
        $status = $pick !== '' ? $pick : (string) ($_POST['status'] ?? '');
        $ids = array_filter(array_map('intval', $pick !== '' ? [$one] : (array) ($_POST['ids'] ?? [])));
        if (!in_array($status, ['approved', 'rejected', 'undone'], true) || $ids === []) {
            $to('none_picked');
        }
        try {
            foreach ($ids as $id) {
                PartApprovals::decide($id, $status, (int) Auth::user()['id']);
            }
        } catch (PDOException) {
            $to('no_table'); // migration 015 not run yet
        }
        $to('decided', in_array($_POST['show'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_POST['show'] : 'pending'); // back to the list it was decided from
    }

    /** Approvals: a planner's material change from the Masterlist (2026-12-04); super admin and sub admins only. Approve writes molding_resin.part_resins. */
    public static function decideMasterlist(): void
    {
        self::guardPost('approvals');
        if (!Auth::may('overall')) {
            self::back('approvals', 'denied'); // the super admin and the sub admins of Admin (2026-12-10)
        }
        [$id, $status] = array_pad(explode('|', (string) ($_POST['pick'] ?? ''), 2), 2, '');
        if (!in_array($status, ['approved', 'rejected'], true) || (int) $id <= 0) {
            self::back('approvals', 'none_picked');
        }
        try {
            $userId = (int) Auth::user()['id'];
            $msg = $status === 'undone'
                ? MasterlistRequests::undo((int) $id, $userId) ?? 'undone'
                : MasterlistRequests::decide((int) $id, $status, $userId);
        } catch (PDOException) {
            self::back('approvals', 'no_material_table');
        }
        if ($msg !== null && !isset(self::MESSAGES[$msg])) { // an add the save refused: its own text (e.g. already in the masterlist)
            $_SESSION['settings_error'] = $msg;
            $msg = 'add_failed';
        }
        self::back('approvals', $msg ?? 'decided');
    }

    /** Test data: makes a test plan + scans for the picked lines and shift (super admin only; in the normal tables, ids kept in storage/test-data.json). */
    public static function createTest(): void
    {
        self::guardPost('test');
        if (!Auth::isSuperAdmin()) {
            self::back('approvals', 'denied');
        }
        $all = Database::connection()->query('SELECT name FROM production_lines ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        $lines = array_values(array_intersect($all, (array) ($_POST['lines'] ?? [])));
        if ($lines === []) {
            self::back('test', 'test_lines');
        }
        $shift = Shift::pick((string) ($_POST['date'] ?? ''), (string) ($_POST['shift'] ?? '')); // like the Plan: up to the next shift (2026-11-26)
        $mismatch = max(0, (int) ($_POST['mismatch'] ?? 0)); // how many different from plan and how many same (the user, 2026-11-23); the rest not scanned
        $same = max(0, (int) ($_POST['same'] ?? 0));
        TestData::create($lines, $shift, (int) Auth::user()['id'], $mismatch, $same); // what it made goes to the Lab console
        self::back('test', 'test_made');
    }

    /** Lab: one extra test (wrong mold, no mold, many sacks, sack types, over produced) for the shift picked (super admin only). */
    public static function extraTest(): void
    {
        self::guardPost('test');
        if (!Auth::isSuperAdmin()) {
            self::back('approvals', 'denied');
        }
        $shift = Shift::pick((string) ($_POST['date'] ?? ''), (string) ($_POST['shift'] ?? '')); // the Lab chip's shift, up to the next one
        $sacks = ['V' => $_POST['virgin'] ?? 1, 'M' => $_POST['mixed'] ?? 1, 'R' => $_POST['recycled'] ?? 1]; // Sack types only; TestData keeps each to 0..5
        TestData::extra((string) ($_POST['kind'] ?? ''), $shift, (int) Auth::user()['id'], $sacks); // the result goes to the Lab console
        self::back('test', '');
    }

    /**
     * The shift the Lab tests run on: the shift running now, or the NEXT one picked in the Lab chip (?pick=date key;
     * the user 2026-11-26: tests can go ahead). Kept for this login; a pick that is neither now nor next falls back to now.
     */
    private static function labShift(): array
    {
        if (isset($_GET['pick']) && preg_match('/^(\S+) (day|night)$/', (string) $_GET['pick'], $m)) {
            $_SESSION['lab_shift'] = $m[1] . ' ' . $m[2];
        }
        $picked = explode(' ', (string) ($_SESSION['lab_shift'] ?? '')) + ['', ''];
        $shift = Shift::pick($picked[0], $picked[1]);

        return in_array($shift, [Shift::current(), Shift::next()], true) ? $shift : Shift::current();
    }

    /** Test data: deletes exactly the rows Test data made (their ids are listed in storage/test-data.json), never a real plan or scan. */
    public static function removeTest(): void
    {
        self::guardPost('test');
        if (!Auth::isSuperAdmin()) {
            self::back('approvals', 'denied');
        }
        TestData::clear();
        self::back('test', 'test_removed');
    }

    /** Alerts: date (default the shift running now; empty = every date), shift, line; the alert cards of the asked page. */
    private static function alertsData(): array
    {
        $shift = Shift::current();
        $date = (string) ($_GET['date'] ?? $shift['date']);
        $lines = Database::connection()->query('SELECT name FROM production_lines ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        $f = [
            'date'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '',
            'shift' => in_array($_GET['shift'] ?? '', ['day', 'night'], true) ? $_GET['shift'] : '',
            'line'  => in_array($_GET['line'] ?? '', $lines, true) ? $_GET['line'] : '',
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = ScanService::alerts($f, $page, ScanService::ALERTS_PAGE);

        return ['filters' => $f, 'lines' => $lines, 'pageNo' => $page, 'rows' => $rows, 'total' => $total];
    }

    private static function back(string $tab, string $msg): never
    {
        // a form of the Users page on the Stock rail goes back there (2026-12-10)
        redirect($tab === 'users' && ($_POST['from'] ?? '') === 'stock' ? 'stock/users?msg=' . $msg : 'settings?tab=' . $tab . '&msg=' . $msg);
    }

    private static function guardPost(string $tab): void
    {
        Auth::requireRole('admin');
        if (!Auth::verifyCsrf($_POST['_token'] ?? null)) {
            self::back($tab, 'csrf');
        }
        $rail = self::mhOnly() ? ['users'] : []; // the Users page on the Stock rail (2026-12-10)
        if (!in_array($tab, array_merge(self::tabs(), $rail), true)) {
            self::back(self::tabs()[0] ?? 'approvals', 'denied'); // a tab this admin does not have, e.g. Users for a sub admin of Planner
        }
    }

    /** Every admin with at least one tab (see tabs()); an Admin of Viewer gets 403. */
    private static function guard(): void
    {
        Auth::requireRole('admin');
        if (self::tabs() === []) { // e.g. an Admin of Planner that is not a sub admin (2026-12-10)
            http_response_code(403);
            render('errors/403', ['title' => 'Access denied', 'noindex' => true]);
            exit;
        }
    }

    /**
     * @return list<string> the tabs this admin sees, the first one is the default (the user 2026-12-10): sub admin of Admin =
     * Users, Alerts, Approvals; sub admin of Planner and Admin of MH = none (their Approvals / Users are on the Plan / Stock rail); others none.
     */
    public static function tabs(): array
    {
        if (Auth::isSuperAdmin()) {
            return self::TABS;
        }

        return array_keys(array_filter(['users' => Auth::may('overall'), 'alerts' => Auth::may('overall') || Auth::may('email'), 'approvals' => Auth::may('overall')]));
    }

    /** What waits in Settings -> Approvals for this admin: 4M runs (who may approve 4M) + Masterlist requests (who may decide them); the red number on Approvals and on the rail's Settings (2026-12-10). */
    public static function mailFailing(): int
    {
        return Auth::isSuperAdmin() && MailJobs::lastProblem() !== null ? 1 : 0; // 1 on Settings and its General tab while the emails fail (the user 2026-12-11)
    }

    public static function waiting(): int
    {
        return (Auth::may('4m') ? PartApprovals::pendingCount() : 0) + (Auth::may('overall') ? MasterlistRequests::pendingCount() : 0);
    }

    /** An admin whose Users page comes only from being Admin of MH. */
    public static function mhOnly(): bool
    {
        return Auth::may('users') && !Auth::may('overall');
    }

    /** @return list<string> the roles this admin may give: every new role, or MH, Logistics and Admin (of MH) for an Admin of MH */
    private static function givable(): array
    {
        return Auth::may('overall') ? User::NEW_ROLES : (Auth::may('users') ? ['mh', 'logistics', 'admin'] : []);
    }

    /** Whether this admin may change a user row (id, employee_id, role): never itself nor the super admin; an Admin of MH only MH, Logistics and plain Admins of MH. */
    public static function mayEdit(array $u): bool
    {
        if ((int) $u['id'] === (int) Auth::user()['id'] || (!Auth::isSuperAdmin() && Auth::isSuperAdminId((string) $u['employee_id']))) {
            return false;
        }
        if (Auth::may('overall')) {
            return true;
        }

        return Auth::may('users') && (in_array($u['role'], ['mh', 'logistics'], true)
            || ($u['role'] === 'admin' && !in_array((int) $u['id'], AppSettings::subAdmins(), true) && (AppSettings::adminSides()[(int) $u['id']] ?? '') === 'mh'));
    }
}
