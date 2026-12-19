<?php

declare(strict_types=1);

/** The dashboard: a board of every machine by line, colored by its last resin scan today. Read only. */
final class DashboardController
{
    private const ROLES = ['admin', 'planner', 'mh', 'logistics', 'scanner', 'viewer']; // every role (MH + Logistics 2026-12-04; scanner = the old account)

    /** GET /dashboard/different: only the machines that are different from the plan, line by line, as the same cards (the user, 2026-12-08). */
    public static function different(): void
    {
        Auth::requireRole('admin'); // only the admins see how many are different (the user 2026-12-15)
        self::index(true);
    }

    /** GET /dashboard/record (admins only, the user 2026-12-15): every machine that was different from the plan, with totals, filters and the Excel. */
    public static function record(): void
    {
        Auth::requireRole('admin', 'planner'); // planners too (the user, 2026-12-16)
        $f = MismatchRecord::filters();
        $summary = MismatchRecord::summary($f);
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $total = $summary['total'] ?? 0;
        $app = require __DIR__ . '/../Config/app.php';
        $flash = $_SESSION['record_flash'] ?? null; // '' = the email went out, else why not
        unset($_SESSION['record_flash']);
        render('pages/dashboard-record', [
            'flash'    => $flash,
            'title'    => 'Issues · Different from plan | ' . $app['name'],
            'noindex'  => true,
            'wide'     => true,
            'f'        => $f,
            'summary'  => $summary, // null = migration 046 not run; its total follows every filter (the table's pager)
            'counts'   => MismatchRecord::summary(array_merge($f, ['status' => ''])), // the three tabs ignore the Status pick
            'active'   => MismatchRecord::summary(array_merge($f, ['range' => 'today', 'shift' => Shift::current()['key'], 'status' => ''])), // the open ones of the shift running now (the headline)
            'rows'     => $summary === null ? [] : MismatchRecord::rows($f, min($page, max(1, (int) ceil($total / MismatchRecord::PAGE)))),
            'pageNo'   => min($page, max(1, (int) ceil($total / MismatchRecord::PAGE))),
            'machines' => MismatchRecord::machines(),
            'perLine'  => MismatchRecord::summary(array_merge($f, ['status' => 'all', 'line' => '', 'machine' => '']))['lines'] ?? [], // the Most alerts card counts every line
        ], 'app');
    }

    /** GET /mismatch/waiting (JSON): the pop-up of the planners, what still needs a cause (2026-12-16). */
    public static function mismatchWaiting(): void
    {
        if (!Auth::check() || !MismatchRecord::canVerify()) {
            json_response(['ok' => false, 'error' => 'forbidden'], 403);
        }
        json_response(['ok' => true, 'causes' => MismatchRecord::CAUSES, 'items' => array_map(fn (array $r) => [
            'id' => (int) $r['id'], 'machine' => $r['machine'], 'line' => $r['line'], 'part' => $r['part_code'], 'why' => MismatchRecord::whyLabel($r['why']),
            'plan' => $r['plan_material'] ?? '—', 'loaded' => $r['loaded_material'] ?? '—', 'mh' => $r['mh'], 'time' => date('g:i A', strtotime($r['first_seen'])),
            'left' => (int) $r['mins_left'],
        ], MismatchRecord::waiting())]);
    }

    /** POST /mismatch/verify (JSON): a planner gives the cause of one or more rows. */
    public static function mismatchVerify(): void
    {
        if (!Auth::check() || !MismatchRecord::canVerify()) {
            json_response(['ok' => false, 'error' => 'forbidden'], 403);
        }
        if (!Auth::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            json_response(['ok' => false, 'error' => 'csrf'], 400);
        }
        $body = json_decode((string) file_get_contents('php://input'), true);
        $ids = array_values(array_filter(array_map('intval', is_array($body['ids'] ?? null) ? $body['ids'] : [])));
        $cause = is_string($body['cause'] ?? null) ? $body['cause'] : '';
        $note = mb_substr(trim(is_string($body['note'] ?? null) ? $body['note'] : ''), 0, 200);
        if ($ids === [] || count($ids) > 100 || !in_array($cause, MismatchRecord::CAUSES, true) || ($cause === 'Other' && $note === '')) {
            json_response(['ok' => false, 'error' => 'Pick a cause. For Other, type the reason.'], 422);
        }
        json_response(['ok' => true, 'saved' => MismatchRecord::verify($ids, $cause, $note, (string) Auth::user()['full_name'])]);
    }

    /** POST /dashboard/record/send: the admins who manage the alert email send a verified one now. */
    public static function recordSend(): void
    {
        Auth::requireRole('admin');
        if (!Auth::may('email') || !Auth::verifyCsrf($_POST['_token'] ?? null)) {
            http_response_code(403);
            render('errors/403', ['title' => 'Access denied', 'noindex' => true]);
            exit;
        }
        $_SESSION['record_flash'] = MailJobs::sendRecord((int) ($_POST['id'] ?? 0), (string) Auth::user()['full_name']) ?? '';
        header('Location: ' . url('dashboard/record'));
        exit;
    }

    /** GET /dashboard/record/excel: every row of the record that the filters pick. */
    public static function recordExcel(): void
    {
        Auth::requireRole('admin', 'planner');
        $f = MismatchRecord::filters();
        $rows = array_map(fn (array $r) => [
            new DateTimeImmutable($r['shift_date']), $r['shift'] === Shift::NIGHT ? 'Night' : 'Day', $r['line'], $r['machine'], $r['part_code'], $r['part_name'],
            $r['plan_material'], $r['loaded_material'], MismatchRecord::whyLabel($r['why']), MismatchRecord::statusLabel($r), $r['fixed_by'], $r['mh'],
            MismatchRecord::causeText($r), $r['verified_by'] ?? '', ($r['mailed_at'] ?? null) !== null ? $r['mailed_by'] ?? 'Sent' : '',
        ], MismatchRecord::rows($f, 0));
        $file = TableExcel::build('Issues', ['Date' => 12, 'Shift' => 8, 'Line' => 10, 'Machine' => 12, 'Part Code' => 16, 'Part Name' => 30, 'Plan material' => 36, 'Loaded material' => 36, 'Why' => 22, 'Status' => 14, 'Plan changed by' => 24, 'MH' => 24, 'Cause' => 36, 'Verified by' => 24, 'Emailed by' => 24], $rows);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Different from plan record.xlsx"');
        header('Content-Length: ' . strlen($file));
        header('Cache-Control: no-store');
        echo $file;
        exit;
    }

    public static function index(bool $diffPage = false): void
    {
        Auth::requireRole(...self::ROLES);

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/dashboard', [
            'title'   => ($diffPage ? 'Different from plan' : 'Dashboard') . ' | ' . $app['name'],
            'diffPage' => $diffPage,
            'noindex' => true,
            'script'  => 'dashboard',
            'wide'    => true, // full width like /board (the user, 2026-11-23)
            'bell'    => Auth::user()['role'] === 'admin', // the alerts bell in the navbar (only this page has the board data); admins only (2026-12-15)
        ], 'app');
    }

    /**
     * The newest change time of the app's files (public, like /board): every open page asks it each minute and shows
     * "New update" when it changes (js/modules/update-notice.js, option B, the user 2026-12-11).
     */
    public static function version(): void
    {
        $newest = 0;
        foreach (['app', 'views', 'routes', 'public/assets'] as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/' . $dir, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                $newest = max($newest, $file->getMTime());
            }
        }
        header('Cache-Control: no-store');
        json_response(['v' => $newest]);
    }

    /**
     * GET /mail/tick (public, like /version): every open page asks each minute, so the automatic emails go out with no
     * Task Scheduler (the user, 2026-12-11). Answers nothing about what was sent.
     */
    public static function mailTick(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close(); // a slow send must not hold this user's other pages
        }
        ignore_user_abort(true); // a tab closed mid-send still finishes the run
        set_time_limit(120);
        MailJobs::tick();
        header('Cache-Control: no-store');
        json_response(['ok' => true]);
    }

    /** The same board without login (for the TV on the floor). Read only; no user, no menu, no other page. */
    public static function publicIndex(bool $diffPage = false): void
    {
        $app = require __DIR__ . '/../Config/app.php';
        render('pages/dashboard', [
            'title'    => ($diffPage ? 'Different from plan' : 'Machine board') . ' | ' . $app['name'],
            'diffPage' => $diffPage,
            'noindex'  => true,
            'script'   => 'dashboard',
            'boardUrl' => url('board/data'),
            'allLines' => true,
        ], 'wall');
    }

    /** GET /board/different: the Different from plan page for the public board (the user, 2026-12-08); the same data as /board. */
    public static function publicDifferent(): void
    {
        self::publicIndex(true);
    }

    public static function publicBoard(): void
    {
        self::boardJson(); // the date picker too (the user's request, 2026-11-17)
    }

    /** JSON for the board; refreshed by dashboard.js. */
    public static function board(): void
    {
        if (!Auth::check() || !in_array(Auth::user()['role'], self::ROLES, true)) {
            json_response(['ok' => false, 'error' => 'forbidden'], 403);
        }
        self::boardJson();
    }

    private static function boardJson(): void
    {
        // ?shift=2026-11-16 night shows a past shift, read only (the date picker, the user's request, 2026-11-17); a bad or future value = now.
        $now = Shift::current();
        $asked = (string) ($_GET['shift'] ?? '');
        $shift = preg_match('/^(\d{4}-\d{2}-\d{2}) (day|night)$/', $asked, $m) && strtotime($m[1]) && $asked < $now['date'] . ' ' . $now['key'] ? Shift::of($m[1], $m[2]) : $now;

        json_response([
            'ok' => true, 'updated' => date('H:i'), 'day' => $shift['title'], 'live' => $shift === $now, 'shift' => $shift['date'] . ' ' . $shift['key'],
            'lines' => ScanService::board($shift),
            // the Alert history panel of this shift (option A, 2026-11-23): newest 50, the same data the board already shows
            'alerts' => ScanService::alerts(['date' => $shift['date'], 'shift' => $shift['key']], 1)[0],
            // Settings -> Test data (2026-11-23): the banner text of this shift, and the machines whose alert stays silent
            'test' => TestData::bannerText($shift),
            'silent' => TestData::silentMachines($shift),
            'card_view' => AppSettings::on('board_card_view'), // the Settings switch, read with every refresh (2026-11-19)
            'sound' => AppSettings::alertSound()['url'],
            'alert_again' => AppSettings::alertAgain(), // minutes after which a closed red alert not fixed comes back, 0 = off (2026-12-01) // Settings -> General "Alert sound" (2026-11-23), so an open TV follows it
        ]);
    }
}
