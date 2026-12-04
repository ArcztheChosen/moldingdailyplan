<?php

declare(strict_types=1);

final class ScannerController
{
    private const ROLES = ['admin', 'scanner'];

    public static function index(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('scanner');
        if (!AppSettings::on('scanner_on')) { // Settings -> General "Scanner" off (2026-12-04)
            http_response_code(403);
            render('errors/403', ['title' => 'Scanner is off', 'noindex' => true, 'heading' => 'Scanner is off', 'message' => 'The Scanner is turned off in Settings.']);
            exit;
        }

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/scanner', [
            'title'     => 'Scanner | ' . $app['name'],
            'heading'   => $app['scanner_name'], // Machine Board; not shown since the Scanner has no header (2026-12-04)
            'headerSub' => date('D, M j', strtotime(Shift::current()['date'])), // Wed, Dec 2, under the name in the side sheet
            'bare'      => true, // no header, a ☰ beside the shift opens the side sheet (option A, the user 2026-12-04)
            'noindex'   => true,
            'script'    => 'scanner',
        ], 'app');
    }

    /** Step 1: does this machine exist, and what is planned for it today? */
    public static function machine(): void
    {
        self::guardApi();
        $machine = ScanService::findMachine(self::input('code', 30));
        if ($machine === null) {
            json_response(['ok' => false, 'error' => 'not_found'], 404);
        }

        // planned = [] means no plan: the Scanner shows the No plan alert; unplanned = the Settings switch lets the MH scan the material anyway (2026-12-04)
        json_response(['ok' => true, 'machine' => $machine['code'], 'planned' => ScanService::runs((int) $machine['id']), 'unplanned' => AppSettings::on('scan_without_plan')]);
    }

    /** Step 2: compare the sack QR with the plan of that machine and log it; the run, part and mold come from the plan and box_scans. */
    public static function resin(): void
    {
        self::guardApi();
        $machine = ScanService::findMachine(self::input('code', 30));
        if ($machine === null) {
            json_response(['ok' => false, 'error' => 'not_found'], 404);
        }

        // Machine -> Material only (the user, 2026-12-01): no part or mold is scanned
        $result = ScanService::checkResin($machine, self::input('qr', 100), (int) Auth::user()['id']);
        if ($result === null) {
            json_response(['ok' => false, 'error' => 'no_plan'], 409);
        }
        if (isset($result['error'])) { // out_of_order: nothing was written
            json_response(['ok' => false, 'error' => $result['error']], 409);
        }

        json_response(['ok' => true] + $result);
    }

    /** The History modal (the user, 2026-12-02): the scans of the machine being scanned now, in the shift shown. Reads only. */
    public static function history(): void
    {
        self::guardApi();
        $machine = ScanService::findMachine(self::input('code', 30));
        if ($machine === null) {
            json_response(['ok' => false, 'error' => 'not_found'], 404);
        }
        json_response(['ok' => true, 'machine' => $machine['code'], 'scans' => ScanService::machineScans((int) $machine['id'])]);
    }

    /** Role and CSRF check for every JSON route of the scanner. */
    private static function guardApi(): void
    {
        if (!Auth::check() || !in_array(Auth::user()['role'], self::ROLES, true) || !Auth::inArea('scanner')) { // an Admin of Planner: no Scanner (2026-12-01)
            json_response(['ok' => false, 'error' => 'forbidden'], 403);
        }
        if (!AppSettings::on('scanner_on')) {
            json_response(['ok' => false, 'error' => 'scanner_off'], 403); // the page reloads into the "Scanner is off" page
        }
        if (!Auth::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            json_response(['ok' => false, 'error' => 'csrf'], 400);
        }
        // The page sends the shift it shows. The shift running now: a scan that crosses 07:00 or 19:00 must not be
        // checked against the new shift's plan without the user knowing, so it stops before anything is read or written.
        // The other shift of the same date PICKED on the page (the user, 2026-11-19: Day or Night of today, no date) is
        // scanned as that shift (its plan, its date and key); any other value starts the page again at now.
        $shift = Shift::current();
        $now = $shift['date'] . ' ' . $shift['key'];
        $asked = self::input('shift', 20);
        if ($asked !== $now) {
            $picked = self::input('picked', 1) === '1' && preg_match('/^(\d{4}-\d{2}-\d{2}) (day|night)$/', $asked, $m) && $m[1] === $shift['date'];
            if (!$picked) {
                json_response(['ok' => false, 'error' => 'shift_changed', 'shift' => $now, 'title' => $shift['title']], 409);
            }
            ScanService::$scanShift = Shift::of($m[1], $m[2]);
        }
    }

    /** A trimmed text field of the JSON body, cut to $max characters. */
    private static function input(string $key, int $max): string
    {
        $body = json_decode((string) file_get_contents('php://input'), true);
        $value = is_array($body) ? ($body[$key] ?? '') : '';

        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }
}
