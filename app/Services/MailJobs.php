<?php

declare(strict_types=1);

/**
 * The automatic emails (the user, 2026-12-10), run every minute by bin/mail-jobs.php (Windows Task Scheduler):
 *  - alert: each machine that is Different from plan in the running shift (the same rule as the board's wallWrong in
 *    dashboard.js), ONCE per run + loaded sack, to the receivers of its line (Settings -> Alerts -> Alert email);
 *  - plan: the shift's plan Excel to every receiver, once the plan is Verified (at 7:00 / 19:00, or as soon as it is
 *    verified after that);
 *  - loaded: the Loaded Excel of the shift that just ENDED to every receiver, at 19:00 (Day) and 7:00 (Night), skipped
 *    when nothing was loaded (the user 2026-12-11).
 * Each one goes out once: storage/mail-sent.json keeps the sent ones (no table, the user 2026-12-10: "no need mail_log");
 * a failed one is tried again, up to 3 tries; entries older than 2 days are dropped.
 * Lab test lines are skipped. The Alert email switch turns both off.
 * A failure (an expired App Password, no internet) is kept in storage/mail-problem.json and shown in Settings -> General
 * (views/partials/mail-problem.php) until an email goes out again (the user, 2026-12-11).
 */
final class MailJobs
{
    private const TRIES = 3;
    private const KEEP_DAYS = 2;

    /**
     * @param array{shift?:?array, dry?:bool, to?:?string} $opt shift = another shift (default the running one); dry = only
     *        say what would be sent; to = send everything to this one address instead, and keep nothing (a test)
     * @return list<string> what happened, one line each
     */
    /**
     * The every-minute run from any open page (GET /mail/tick, the user 2026-12-11: the emails must go out even with no
     * Task Scheduler). At most once a minute however many pages are open, and never while bin/mail-jobs.php runs.
     */
    public static function tick(): void
    {
        $lock = self::lock();
        $stamp = dirname(__DIR__, 2) . '/storage/mail-tick';
        if ($lock === null || (is_file($stamp) && time() - filemtime($stamp) < 55)) {
            return;
        }
        touch($stamp);
        self::run();
    }

    /** One mail run at a time (pages and bin/mail-jobs.php share it); held until the returned handle is dropped. */
    public static function lock()
    {
        $h = fopen(dirname(__DIR__, 2) . '/storage/mail-jobs.lock', 'c');
        return $h !== false && flock($h, LOCK_EX | LOCK_NB) ? $h : null;
    }

    public static function run(array $opt = []): array
    {
        $shift = $opt['shift'] ?? Shift::current();
        $dry = (bool) ($opt['dry'] ?? false);
        $testTo = $opt['to'] ?? null;
        $out = [];
        if ($testTo === null && !$dry) {
            MismatchRecord::capture($shift); // the Record page keeps every one, also with the Alert email switched off (the user 2026-12-15)
        }
        if ($testTo === null && !AppSettings::on('alert_email')) {
            return ['OFF: the Alert email switch in Settings -> Alerts is off.'];
        }
        if (!$dry && Mailer::missing()) {
            return [self::problem('NOT SET UP: fill ' . implode(', ', Mailer::missing()) . ' in .env.', $testTo === null)];
        }
        $receivers = AlertMail::receivers();
        if ($receivers === null) {
            return [self::problem('Run database/migrations/045_alert_email_receivers.sql first.', !$dry && $testTo === null)];
        }
        $lineIds = array_flip(array_map('strval', DataBrowser::lookup('lines'))); // name => id

        if ($testTo === null && MismatchRecord::ready()) { // 047: held for the planner's cause and the admin's Send, at most an hour
            foreach (MismatchRecord::due() as $row) {
                $out[] = self::alertRow($row, $receivers, $lineIds, $dry);
            }
        } else {
            foreach (self::alerts($shift) as $job) {
                $to = $testTo !== null ? [$testTo] : self::lineReceivers($receivers, $lineIds, $job['data']['line']);
                $subject = AlertMail::subject($job['data']['machine'], $shift['key']);
                [$text, $html] = AlertMail::body($job['data']);
                $out[] = self::send('alert', $job['key'], $subject, $to, $text, $html, [], $dry, $testTo !== null);
            }
        }

        $out[] = self::plan($shift, $testTo !== null ? [$testTo] : array_column(array_filter($receivers, fn (array $r) => $r['lines'] !== []), 'email'), $dry, $testTo !== null);

        // the shift before the running one has ended: its Loaded email goes out once, the first minute after it ends
        $ended = $shift['key'] === Shift::DAY ? Shift::of(date('Y-m-d', strtotime($shift['date'] . ' -1 day')), Shift::NIGHT) : Shift::of($shift['date'], Shift::DAY);
        $out[] = self::loaded($ended, $testTo !== null ? [$testTo] : array_column(array_filter($receivers, fn (array $r) => $r['lines'] !== []), 'email'), $dry, $testTo !== null);

        return $out;
    }

    private static function lineReceivers(array $receivers, array $lineIds, string $line): array
    {
        return array_column(array_filter($receivers, fn (array $r) => in_array($lineIds[$line] ?? 0, $r['lines'], true)), 'email');
    }

    /** The alert email of one record row, with its cause; marks the row once it is out. */
    private static function alertRow(array $row, array $receivers, array $lineIds, bool $dry): string
    {
        [$subject, $text, $html] = self::rowMail($row);
        $line = self::send('alert', $row['alert_key'], $subject, self::lineReceivers($receivers, $lineIds, $row['line']), $text, $html, [], $dry, false);
        if (str_starts_with($line, 'SENT') || str_ends_with($line, 'sent already')) {
            MismatchRecord::mailed((int) $row['id'], 'Auto');
        }

        return $line;
    }

    /** @return array{0:string,1:string,2:string} subject, text, html */
    private static function rowMail(array $r): array
    {
        $cause = MismatchRecord::causeText($r);
        [$text, $html] = AlertMail::body([
            'machine' => $r['machine'], 'line' => $r['line'], 'shift' => ($r['shift'] === Shift::NIGHT ? 'Night' : 'Day') . ' shift · ' . date('M j', strtotime($r['shift_date'])),
            'part_code' => $r['part_code'], 'part_name' => $r['part_name'], 'plan_material' => $r['plan_material'], 'loaded_material' => $r['loaded_material'],
            'mh' => $r['mh'], 'it_operator' => $r['it_operator'], 'loaded_at' => $r['loaded_at'],
            'cause' => $r['verified_at'] === null ? 'Not yet verified' : $cause . ' (verified by ' . $r['verified_by'] . ')',
        ]);

        return [AlertMail::subject($r['machine'], $r['shift']), $text, $html];
    }

    /** The Record page's Send email: one verified row, now. Null = sent, else the reason. */
    public static function sendRecord(int $id, string $by): ?string
    {
        $row = MismatchRecord::ready() ? MismatchRecord::find($id) : null;
        if ($row === null || $row['verified_at'] === null) {
            return 'Not verified yet.';
        }
        if (Mailer::missing()) {
            return 'Fill ' . implode(', ', Mailer::missing()) . ' in .env.';
        }
        for ($i = 0, $lock = self::lock(); $lock === null && $i < 10; $i++, $lock = self::lock()) {
            usleep(300000); // the every-minute run is sending
        }
        if ($lock === null) {
            return 'The emails are being sent right now. Try again in a minute.';
        }
        if (MismatchRecord::find($id)['mailed_at'] !== null) {
            return null;
        }
        $to = self::lineReceivers(AlertMail::receivers() ?? [], array_flip(array_map('strval', DataBrowser::lookup('lines'))), $row['line']);
        if ($to === []) {
            return 'No receiver for ' . $row['line'] . '.';
        }
        [$subject, $text, $html] = self::rowMail($row);
        try {
            Mailer::send($to, $subject, $text, $html);
        } catch (Throwable $e) {
            return self::problem(mb_substr($e->getMessage(), 0, 250));
        }
        self::remember($row['alert_key'], true);
        self::clearProblem();
        MismatchRecord::mailed($id, $by);

        return null;
    }

    /** Settings -> Alerts "Send a test Loaded": the newest shift with sacks loaded (real data) to $to now. Null = sent. */
    public static function testLoaded(array $to): ?string
    {
        $shift = self::newest(fn (array $s) => StockController::loadedRows($s) !== []);
        if ($shift === null) {
            return 'nothing loaded in the last ' . self::LOOK_BACK / 2 . ' days.';
        }
        $line = self::loaded($shift, $to, false, true);

        return str_starts_with($line, 'SENT') ? null : $line;
    }

    /** Settings -> Alerts "Send a test": the newest real "Different from plan" alert (not made up, the user 2026-12-11) to $to now. Null = sent. */
    public static function testAlert(array $to): ?string
    {
        $jobs = [];
        if (self::newest(function (array $s) use (&$jobs) { $jobs = self::alerts($s); return $jobs !== []; }) === null) {
            return 'no "Different from plan" in the last ' . self::LOOK_BACK / 2 . ' days.';
        }
        $job = end($jobs);
        [$text, $html] = AlertMail::body($job['data']);
        $line = self::send('alert', $job['key'], 'TEST · ' . AlertMail::subject($job['data']['machine'], $job['data']['shift_key']), $to, $text, $html, [], false, true);

        return str_starts_with($line, 'SENT') ? null : $line;
    }

    /** Test emails use real data (the user 2026-12-11): this many shifts back (1 week) for one that has something. */
    private const LOOK_BACK = 14;

    /** The newest shift, from the running one back LOOK_BACK shifts, for which $has is true; null = none. */
    private static function newest(callable $has): ?array
    {
        for ($s = Shift::current(), $i = 0; $i < self::LOOK_BACK; $i++, $s = Shift::previous($s)) {
            if ($has($s)) {
                return $s;
            }
        }

        return null;
    }

    /** The Loaded email of $shift (every sack loaded, all lines), not sent when nothing was loaded. */
    private static function loaded(array $shift, array $to, bool $dry, bool $test): string
    {
        $rows = StockController::loadedRows($shift);
        if ($rows === []) {
            return 'loaded: nothing loaded in ' . $shift['label'] . ' ' . $shift['date'] . ', not sent.';
        }
        $file = 'Loaded ' . $shift['date'] . ' ' . $shift['label'] . '.xlsx'; // the same name as the Loaded page's download
        [$text, $html] = AlertMail::loadedBody($shift, count($rows), array_sum(array_column($rows, 7)), count(array_unique(array_column($rows, 4))), $file);

        return self::send('loaded', 'loaded|' . $shift['date'] . '|' . $shift['key'], ($test ? 'TEST · ' : '') . AlertMail::loadedSubject($shift), $to, $text, $html, fn () => [$file => StockController::loadedFile($rows)], $dry, $test);
    }

    /** Settings -> Alerts "Send a test plan": the newest shift with a plan (real data) as its Excel to $to now, Verified or not. Null = sent. */
    public static function testPlan(array $to): ?string
    {
        $has = Database::connection()->prepare('SELECT 1 FROM plan_items WHERE plan_date = ? AND shift = ? AND is_draft = 0 LIMIT 1');
        $shift = self::newest(function (array $s) use ($has) { $has->execute([$s['date'], $s['key']]); return (bool) $has->fetchColumn(); });
        if ($shift === null) {
            return 'no plan in the last ' . self::LOOK_BACK / 2 . ' days.';
        }
        $line = self::plan($shift, $to, false, true);

        return str_starts_with($line, 'SENT') ? null : $line;
    }

    /** The plan email of $shift: held until Verified, except a test (sent anyway, "TEST" in the subject, never remembered). */
    private static function plan(array $shift, array $to, bool $dry, bool $test): string
    {
        $sign = PlanSignoff::forShift($shift);
        $verified = (bool) ($sign['verified']['valid'] ?? false);
        if (!$verified && !$test) {
            return 'plan: ' . $shift['label'] . ' ' . $shift['date'] . ' is not Verified yet, not sent.';
        }
        $file = 'Conversion ' . $shift['date'] . ' ' . $shift['label'] . '.xlsx'; // the same name as the Plan's download
        [$text, $html] = AlertMail::planBody($shift, $verified ? (string) $sign['verified']['by'] : 'nobody yet (a test)', $file);
        $build = fn () => [$file => PlanExcel::build(['issued_by' => 'System'] + PlannerController::sheetData($shift))]; // no one is logged in here

        return self::send('plan', 'plan|' . $shift['date'] . '|' . $shift['key'], ($test ? 'TEST · ' : '') . AlertMail::planSubject($shift), $to, $text, $html, $build, $dry, $test);
    }

    /**
     * The machines Different from plan in $shift, one job per wrong run: with 2 or more runs, each run whose own last
     * scan is not the same; with one, the machine's status "wrong" (dashboard.js wallWrong).
     * @return list<array{key:string, data:array}>
     */
    public static function alerts(array $shift): array
    {
        $test = TestData::ofShift($shift)['lines'] ?? []; // Lab test lines: no email
        $label = ($shift['key'] === Shift::NIGHT ? 'Night' : 'Day') . ' shift · ' . date('M j', strtotime($shift['date']));
        $jobs = [];
        foreach (ScanService::board($shift) as $line) {
            if (in_array($line['name'], $test, true)) {
                continue;
            }
            foreach ($line['machines'] as $m) {
                $runs = count($m['items']) > 1
                    ? array_filter($m['items'], fn (array $i) => !empty($i['run_scan']['why']))
                    : ($m['status'] === 'wrong' && isset($m['items'][0]) ? [$m['items'][0] + ['run_scan' => null]] : []);
                foreach ($runs as $i) {
                    $scan = $i['run_scan'] ?? $m['last'] ?? [];
                    $part = !empty($scan['part_wrong']) && !empty($scan['part'])
                        ? $scan['part'] . (!empty($scan['mold']) && !preg_match('/^0+$/', (string) $scan['mold']) ? ' #' . $scan['mold'] : '')
                        : ($i['code'] ?? null);
                    $jobs[] = [
                        'key' => implode('|', ['alert', $shift['date'], $shift['key'], $m['code'], $scan['run'] ?? 0, $scan['id'] ?? 0]),
                        'data' => [
                            'machine' => $m['code'], 'line' => $line['name'], 'shift' => $label, 'shift_key' => $shift['key'],
                            'part_code' => $part, 'part_name' => $scan['part_name'] ?? $i['name'] ?? null,
                            'plan_material' => $i['material'] ?? null, 'loaded_material' => $scan['name'] ?? 'Not linked to a material',
                            'why' => $i['run_scan']['why'] ?? $m['why'] ?? null, // what was different (the Record page, 2026-12-15)
                            'mh' => $scan['by'] ?? null, 'it_operator' => $i['box_by'] ?? null, 'loaded_at' => $scan['time'] ?? null,
                        ],
                    ];
                }
            }
        }

        return $jobs;
    }

    private static function problemFile(): string
    {
        return dirname(__DIR__, 2) . '/storage/mail-problem.json';
    }

    /** Keeps $message as the email problem (the first time it started stays) and returns it. */
    public static function problem(string $message, bool $keep = true): string
    {
        if ($keep) {
            $since = self::lastProblem()['since'] ?? time();
            file_put_contents(self::problemFile(), json_encode(['since' => $since, 'message' => $message]), LOCK_EX);
        }

        return $message;
    }

    /** The email problem shown to the email admins, or null when the last email went out. @return ?array{since:int, message:string} */
    public static function lastProblem(): ?array
    {
        $data = is_file(self::problemFile()) ? json_decode((string) file_get_contents(self::problemFile()), true) : null;

        return is_array($data) && isset($data['since'], $data['message']) ? $data : null;
    }

    /** An email went out: the problem is fixed. */
    public static function clearProblem(): void
    {
        if (is_file(self::problemFile())) {
            unlink(self::problemFile());
        }
    }

    public static function file(): string
    {
        return dirname(__DIR__, 2) . '/storage/mail-sent.json';
    }

    /** job_key => ['s' => sent|failed, 't' => tries, 'at' => unix time]. */
    private static function sent(): array
    {
        $data = is_file(self::file()) ? json_decode((string) file_get_contents(self::file()), true) : [];

        return is_array($data) ? $data : [];
    }

    /** Writes one job's result, dropping the ones older than KEEP_DAYS so the file stays small. */
    private static function remember(string $key, bool $ok): void
    {
        $data = array_filter(self::sent(), fn ($v) => is_array($v) && ($v['at'] ?? 0) > time() - self::KEEP_DAYS * 86400);
        $data[$key] = ['s' => $ok ? 'sent' : 'failed', 't' => ($data[$key]['t'] ?? 0) + 1, 'at' => time()];
        file_put_contents(self::file(), json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }

    /** Sends one job unless it was sent (or failed 3 times); remembers it unless it is a test. @param callable|array $attach */
    private static function send(string $kind, string $key, string $subject, array $to, string $text, string $html, $attach, bool $dry, bool $test): string
    {
        $was = $test ? [] : (self::sent()[$key] ?? []);
        if (($was['s'] ?? '') === 'sent' || ($was['t'] ?? 0) >= self::TRIES) {
            return "SKIP $kind \"$subject\": " . (($was['s'] ?? '') === 'sent' ? 'sent already' : 'failed ' . $was['t'] . ' times');
        }
        if ($to === []) {
            return "SKIP $kind \"$subject\": no receiver for it";
        }
        if ($dry) {
            return "WOULD SEND $kind \"$subject\" to " . implode(', ', $to);
        }
        $error = null;
        try {
            Mailer::send($to, $subject, $text, $html, [], is_callable($attach) ? $attach() : $attach);
        } catch (Throwable $e) { // a mail or Excel error: remembered and tried again next minute
            $error = mb_substr($e->getMessage(), 0, 250);
        }
        if (!$test) {
            self::remember($key, $error === null);
        }
        if ($error === null) {
            self::clearProblem();
        } elseif (!$test) {
            self::problem($error);
        }

        return ($error === null ? 'SENT' : 'FAILED') . " $kind \"$subject\" to " . implode(', ', $to) . ($error !== null ? ": $error" : '');
    }
}
