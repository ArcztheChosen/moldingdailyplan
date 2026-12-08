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
    private const TABS = ['general', 'users', 'alerts', 'machines', 'approvals', 'data', 'test']; // data = every table, super admin only (2026-12-08) // test = Test data, super admin only (2026-11-23) // machines = Machine log, every admin (the user, 2026-11-20); alerts = the board's alert history (2026-11-23)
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
        'no_material_table' => ['error', 'Could not save. Run database/migrations/041_masterlist_requests.sql first, then try again.'],
        'add_failed' => ['error', 'Not added.'],
        'no_table' => ['error', 'Could not save. Run database/migrations/015_part_approvals.sql first, then try again.'],
        'denied'  => ['error', 'Only the super admin can do that.'],
        'test_made' => ['success', 'Test data made.'],
        'test_removed' => ['success', 'All test data cleared.'],
        'test_lines' => ['error', 'Pick at least one line.'],
    ];

    public static function index(): void
    {
        self::guard();
        $tabs = self::tabs();
        $tab = in_array($_GET['tab'] ?? '', $tabs, true) ? $_GET['tab'] : $tabs[0];
        [$alertType, $alertMessage] = self::MESSAGES[$_GET['msg'] ?? ''] ?? ['', ''];
        if (($_GET['msg'] ?? '') === 'add_failed' && isset($_SESSION['settings_error'])) { // the refused add's own text (2026-12-04)
            $alertMessage = 'Not added: ' . $_SESSION['settings_error'];
            unset($_SESSION['settings_error']);
        }

        $data = [
            'tab'          => $tab,
            'alertType'    => $alertType,
            'alertMessage' => $alertMessage,
            'me'           => (int) Auth::user()['id'],
            'tabs'         => $tabs,
            'super'        => Auth::isSuperAdmin(), // false = a sub admin: admin users are locked in the Users tab
            'subAdmins'    => AppSettings::subAdmins(),
            'adminSides'   => AppSettings::adminSides(), // "Admin of" (2026-12-01; also who verifies, replacing Can verify)
            'pendingCount' => PartApprovals::pendingCount() + (Auth::isSuperAdmin() || Auth::isSubAdmin() ? MasterlistRequests::pendingCount() : 0), // the badge on the Approvals tab (+ material changes, 2026-12-04)
        ];
        if ($tab === 'general') {
            $data['cardView'] = AppSettings::on('board_card_view');
            $data['planSignoff'] = PlanSignoff::on();
            $data['alertSound'] = AppSettings::alertSound()['key'];
            $data['alertAgain'] = AppSettings::on('alert_again');
            $data['alertAgainMin'] = (int) AppSettings::get('alert_again_min');
            $data['alertSounds'] = require __DIR__ . '/../Config/alert_sounds.php';
        } elseif ($tab === 'approvals') {
            $data['show'] = in_array($_GET['show'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_GET['show'] : 'pending';
            $data['q'] = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60);
            $data += PartApprovals::forSettings($data['show'], $data['q']);
            // 10 a page like Alerts (the user, 2026-12-08), cut from the list's newest 100
            $data['total'] = count($data['requests']);
            $data['pageNo'] = max(1, min((int) ($_GET['page'] ?? 1), (int) ceil($data['total'] / ScanService::ALERTS_PAGE)));
            $data['requests'] = array_slice($data['requests'], ($data['pageNo'] - 1) * ScanService::ALERTS_PAGE, ScanService::ALERTS_PAGE);
            $data['masterlistRequests'] = Auth::isSuperAdmin() || Auth::isSubAdmin() ? MasterlistRequests::forSettings() : []; // 2026-12-04
        } elseif ($tab === 'users') {
            $data['users'] = User::all();
        } elseif ($tab === 'machines') {
            $data += self::machineLogData();
        } elseif ($tab === 'alerts') {
            $data += self::alertsData();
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
        render('pages/settings', ['title' => 'Settings | ' . $app['name'], 'noindex' => true, 'wide' => true] + $data, 'app');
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
            foreach (['board_card_view', 'plan_signoff', 'alert_again'] as $name) { // Scan without a plan + Scanner removed from Settings (the user 2026-12-04): both stay off // every switch of the form; unchecked sends nothing = off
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

    /** Data: change a row of a table, or add a machine (super admin only). */
    public static function saveData(): void
    {
        self::guardPost('data'); // only the super admin has this tab
        $key = (string) ($_POST['t'] ?? '');
        $row = (string) ($_POST['row'] ?? '');
        $values = (array) ($_POST['v'] ?? []);
        $error = $row === 'new'
            ? ($key === 'machines' ? DataBrowser::addMachine($values) : 'Rows are added to machines only.')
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
        if (!Auth::isSuperAdmin() && !Auth::isSubAdmin()) {
            self::back('approvals', 'denied'); // the Users tab is the super admin's and the sub admins'
        }
        if (!Auth::isSuperAdmin() && ($_POST['role'] ?? '') === 'admin') {
            self::back('users', 'denied'); // a sub admin adds non-admin users only
        }
        $error = User::add(trim((string) ($_POST['employee_id'] ?? '')), trim((string) ($_POST['full_name'] ?? '')), (string) ($_POST['role'] ?? ''));
        self::back('users', $error ?? 'added');
    }

    public static function updateUser(): void
    {
        self::guardPost('users');
        if (!Auth::isSuperAdmin() && !Auth::isSubAdmin()) {
            self::back('approvals', 'denied');
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) Auth::user()['id']) {
            self::back('users', 'self'); // the super admin must stay an active admin, or Settings locks itself out
        }
        if (!Auth::isSuperAdmin()) { // a sub admin cannot touch an admin, nor make one
            $stmt = Database::connection()->prepare('SELECT role FROM users WHERE id = ?');
            $stmt->execute([$id]);
            if (in_array($stmt->fetchColumn(), [false, 'admin'], true) || ($_POST['role'] ?? '') === 'admin') {
                self::back('users', 'denied');
            }
        }
        $error = User::update($id, (string) ($_POST['role'] ?? ''), isset($_POST['active']));
        if ($error === null && Auth::isSuperAdmin()) { // the "Sub admin" switch: only for an admin, only set by the super admin
            $subs = array_diff(AppSettings::subAdmins(), [$id]);
            if (($_POST['role'] ?? '') === 'admin' && isset($_POST['sub'])) {
                $subs[] = $id;
            }
            try {
                AppSettings::set('sub_admins', implode(',', $subs), (int) Auth::user()['id']);
                self::saveSide($id, ($_POST['role'] ?? '') === 'admin' && !isset($_POST['sub']) ? (string) ($_POST['side'] ?? '') : '');
            } catch (PDOException) {
                self::back('users', 'failed'); // migration 014 not run yet
            }
        }
        self::back('users', $error ?? 'saved');
    }

    /**
     * "Admin of" of one user (option B, the user 2026-12-01; super admin only): planner, mh or viewer; anything else, a sub
     * admin or another role = All (taken off the list). It also decides who verifies the plan (PlanSignoff::can).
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
        self::guardPost('approvals');
        // a row button sends pick = "id|status"; the bulk buttons send status + the checked ids[] (option B, 2026-12-01)
        [$one, $pick] = array_pad(explode('|', (string) ($_POST['pick'] ?? ''), 2), 2, '');
        $status = $pick !== '' ? $pick : (string) ($_POST['status'] ?? '');
        $ids = array_filter(array_map('intval', $pick !== '' ? [$one] : (array) ($_POST['ids'] ?? [])));
        if (!in_array($status, ['approved', 'rejected'], true) || $ids === []) {
            self::back('approvals', 'none_picked');
        }
        try {
            foreach ($ids as $id) {
                PartApprovals::decide($id, $status, (int) Auth::user()['id']);
            }
        } catch (PDOException) {
            self::back('approvals', 'no_table'); // migration 015 not run yet
        }
        $show = in_array($_POST['show'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_POST['show'] : 'pending';
        redirect('settings?tab=approvals&show=' . $show . '&msg=decided'); // back to the list it was decided from
    }

    /** Approvals: a planner's material change from the Masterlist (2026-12-04); super admin and sub admins only. Approve writes molding_resin.part_resins. */
    public static function decideMasterlist(): void
    {
        self::guardPost('approvals');
        if (!Auth::isSuperAdmin() && !Auth::isSubAdmin()) {
            self::back('approvals', 'denied');
        }
        [$id, $status] = array_pad(explode('|', (string) ($_POST['pick'] ?? ''), 2), 2, '');
        if (!in_array($status, ['approved', 'rejected'], true) || (int) $id <= 0) {
            self::back('approvals', 'none_picked');
        }
        try {
            $msg = MasterlistRequests::decide((int) $id, $status, (int) Auth::user()['id']);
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

    /** Machine log (every admin): the machine list by line, the picked machine (default the first), date and shift. */
    private static function machineLogData(): array
    {
        $shift = Shift::current();
        $machines = Database::connection()->query('SELECT l.name AS line, m.id, m.code FROM ' . ScanService::machinesTable() . ' m JOIN production_lines l ON l.id = m.line_id WHERE m.is_active = 1 ORDER BY l.id, m.sort_order, m.id')->fetchAll();
        // A Line dropdown, then a Machine dropdown of that line (the user, 2026-11-20); a machine of another line = the line's first
        $lines = array_values(array_unique(array_column($machines, 'line')));
        $line = in_array($_GET['line'] ?? '', $lines, true) ? $_GET['line'] : ($lines[0] ?? '');
        $ids = array_map('intval', array_column(array_filter($machines, fn (array $m) => $m['line'] === $line), 'id'));
        $id = in_array((int) ($_GET['machine'] ?? 0), $ids, true) ? (int) $_GET['machine'] : ($ids[0] ?? 0);
        $date = (string) ($_GET['date'] ?? '');
        $f = [
            'line'    => $line,
            'lines'   => $lines,
            'machine' => $id,
            'date'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : $shift['date'], // default the shift running now
            'shift'   => isset($_GET['date']) ? (in_array($_GET['shift'] ?? '', ['day', 'night'], true) ? $_GET['shift'] : '') : $shift['key'],
        ];

        return ['machines' => $machines, 'log' => $f, 'logRuns' => $id === 0 ? [] : ScanService::machineLog($id, $f['date'], $f['shift'])];
    }

    private static function back(string $tab, string $msg): never
    {
        redirect('settings?tab=' . $tab . '&msg=' . $msg);
    }

    private static function guardPost(string $tab): void
    {
        self::guard();
        if (!Auth::verifyCsrf($_POST['_token'] ?? null)) {
            self::back($tab, 'csrf');
        }
        if (!in_array($tab, self::tabs(), true)) {
            self::back(self::tabs()[0] ?? 'approvals', 'denied'); // a tab this admin does not have, e.g. the Machine log for an Admin of Planner
        }
    }

    /** Every admin with at least one tab (see tabs()); an Admin of Viewer gets 403. */
    private static function guard(): void
    {
        Auth::requireRole('admin');
        if (self::tabs() === []) { // an Admin of Viewer has no Settings tab (2026-12-04)
            http_response_code(403);
            render('errors/403', ['title' => 'Access denied', 'noindex' => true]);
            exit;
        }
    }

    /** @return list<string> the tabs this admin sees, the first one is the default */
    private static function tabs(): array
    {
        return match (true) {
            Auth::isSuperAdmin() => self::TABS,
            Auth::isSubAdmin()   => array_values(array_diff(self::TABS, ['general', 'data', 'test'])),
            // any other admin: approves parts (2026-11-19) and reads the Machine log (2026-11-20); Admin of Planner: Approvals only, Admin of Viewer: no tab (2026-12-04)
            default              => array_keys(array_filter(['approvals' => Auth::inArea('planner'), 'machines' => Auth::inArea('machines')])),
        };
    }
}
