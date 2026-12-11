<?php

declare(strict_types=1);

/** The dashboard: a board of every machine by line, colored by its last resin scan today. Read only. */
final class DashboardController
{
    private const ROLES = ['admin', 'planner', 'mh', 'logistics', 'scanner', 'viewer']; // every role (MH + Logistics 2026-12-04; scanner = the old account)

    /** GET /dashboard/different: only the machines that are different from the plan, line by line, as the same cards (the user, 2026-12-08). */
    public static function different(): void
    {
        self::index(true);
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
            'bell'    => true, // the alerts bell in the navbar (only this page has the board data)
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
