<?php

declare(strict_types=1);

/** The planner's page: enter the plan for a day, machine by machine. */
final class PlannerController
{
    private const ROLES = ['admin', 'planner'];

    public static function index(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');
        self::pickShift();
        PlannerActivity::cleanUp(); // old last edits and presence go also on days nobody edits (the user, 2026-11-23)

        // One Plan page since 2026-11-28 (the user): lines | machine tiles | the picked machine (?code= opens one)
        $code = is_string($_GET['code'] ?? null) ? mb_substr(trim($_GET['code']), 0, 30) : '';
        $app = require __DIR__ . '/../Config/app.php';
        $flash = $_SESSION['copy_flash'] ?? null; // [type, message] of the last Copy all
        unset($_SESSION['copy_flash']);
        render('pages/planner-machine', [
            'flash'   => $flash,
            'title'   => 'Plan | ' . $app['name'],
            'noindex' => true,
            'script'  => 'planner-machine',
            'bell'    => true, // the alerts bell, its list opens by itself on a new alert (option A, the user 2026-12-01)
            'heading' => $app['planner_name'], // the header says Molding Daily Plan on the Plan pages (the user, 2026-11-20)
            'shift'   => self::shift(),
            'code'    => ScanService::findMachine($code) === null ? '' : $code,
            'wide'    => true,
        ], 'app');
    }

    /** The notes page (/planner/notes): the yellow "FOR PACKING ..." notes of the sheet, shared by every planner (plan_notes). */
    public static function notes(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/planner-notes', [
            'title'   => 'Notes | ' . $app['name'],
            'noindex' => true,
            'script'  => 'planner-notes',
            'wide'    => true, // the Teams rail beside the notes (2026-11-28)
            'heading' => $app['planner_name'],
            'shift'   => self::shift(),
        ], 'app');
    }

    /** GET /planner/masterlist: the planner's masterlist (option A, the user 2026-12-01): a table + an edit panel; rail item under Preview. */
    public static function masterlist(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');

        $app = require __DIR__ . '/../Config/app.php';
        $flash = $_SESSION['masterlist_flash'] ?? null; // [error|null, the typed row] from the last save
        unset($_SESSION['masterlist_flash']);
        render('pages/planner-masterlist', [
            'title'    => 'Masterlist | ' . $app['name'],
            'noindex'  => true,
            'script'   => 'planner-masterlist',
            'wide'     => true,
            'heading'  => $app['planner_name'],
            'rows'     => Masterlist::all(),
            'machines' => Masterlist::machineCodes(),
            'materials' => MasterlistRequests::options(), // the Material dropdown: molding_resin.masterlist (2026-12-04)
            'waiting'  => MasterlistRequests::pendingByPart(), // part key => the material asked for, still waiting
            'requests' => MasterlistRequests::pendingAdds(), // new parts waiting for approval, grayed at the top (2026-12-04)
            'boss'     => Masterlist::boss(), // adds at once; anyone else sends a request
            'flash'    => $flash,
        ], 'app');
    }

    /** POST /planner/masterlist (form, CSRF): adds (no id) or saves one row, then back to the page with that row open. */
    public static function saveMasterlist(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');
        if (!Auth::verifyCsrf($_POST['_token'] ?? null)) {
            redirect('planner/masterlist');
        }
        $id = (int) ($_POST['id'] ?? 0) ?: null;
        $error = Masterlist::save($id, $_POST, (int) Auth::user()['id']);
        // saved, but Mats needs all three numbers (2026-12-01: PW and RW were saved with no Cavity and Mats stayed off)
        $missing = array_keys(array_filter(['Cavity' => 'cavity', 'PW' => 'pw', 'RW' => 'rw'], fn (string $k) => trim((string) ($_POST[$k] ?? '')) === ''));
        $note = $error === null && $missing !== [] && count($missing) < 3
            ? 'Saved, but ' . implode(' and ', $missing) . ' is empty, so the Plan cannot compute Mats for this mold yet.' : null;
        [$type, $said] = Masterlist::$notice ?? [null, null]; // the part_resins step (2026-12-04): linked, changed, or waiting for approval
        $note = $error === null && $type === 'warning' ? trim($said . ' ' . $note) : $note;
        $done = $error === null && $type === 'success' ? $said : null;
        $_SESSION['masterlist_flash'] = [$error, array_intersect_key($_POST, array_flip(['id', 'part_code', 'mold', 'extra', 'part_name', 'material', 'cavity', 'pw', 'rw', 'tonnage', 'cycle_time', 'machines'])), $note, $done];
        redirect('planner/masterlist?q=' . rawurlencode(trim((string) ($_POST['part_code'] ?? ''))));
    }

    /** POST /planner/masterlist/delete: one part + mold row, after the slide + confirm (option A, the user 2026-12-03). */
    public static function deleteMasterlist(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');
        if (!Auth::verifyCsrf($_POST['_token'] ?? null)) {
            redirect('planner/masterlist');
        }
        $gone = Masterlist::delete((int) ($_POST['id'] ?? 0));
        // [error, typed, note, done]: typed [] so the page shows the result, done = the success text
        $_SESSION['masterlist_flash'] = $gone === null ? ['That row is not in the masterlist any more.', [], null, null] : [null, [], null, 'Deleted ' . $gone['label'] . '.'];
        redirect('planner/masterlist?q=' . rawurlencode($gone['part_code'] ?? ''));
    }

    /**
     * The shifts Copy all may copy from: the 2 shifts before $shift (option A, the user 2026-12-08), newest first,
     * keyed "YYYY-MM-DD day|night". Dec 11 Night -> Dec 11 Day, Dec 10 Night; Dec 11 Day -> Dec 10 Night, Dec 10 Day.
     * @return array<string, array> Shift::of arrays
     */
    public static function copySources(array $shift): array
    {
        $out = [];
        foreach ([1, 2] as $_) {
            $shift = $shift['key'] === Shift::NIGHT
                ? Shift::of($shift['date'], Shift::DAY)
                : Shift::of(date('Y-m-d', strtotime($shift['date'] . ' -1 day')), Shift::NIGHT);
            $out[$shift['date'] . ' ' . $shift['key']] = $shift;
        }

        return $out;
    }

    /**
     * The shift a Copy form copies from: one of copySources, or with $anyDate (Settings -> General "Copy from any date",
     * the user 2026-12-14) {from: pick, from_date, from_shift} = any shift before $shift. Null = not allowed.
     */
    public static function copyFrom(array $shift, array $post, bool $anyDate): ?array
    {
        if (($post['from'] ?? null) !== 'pick') {
            return self::copySources($shift)[is_string($post['from'] ?? null) ? $post['from'] : ''] ?? null;
        }
        $date = $post['from_date'] ?? null;
        $key = $post['from_shift'] ?? null;
        if (!$anyDate || !is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date) || !in_array($key, [Shift::DAY, Shift::NIGHT], true)) {
            return null;
        }
        $from = Shift::of($date, $key);

        return self::readOnly($from, $shift) ? $from : null; // before the shift it is copied to
    }

    /** POST /planner/copy (form, CSRF): Copy, {from} = see copyFrom (the user, 2026-12-07; menu 2026-12-08). */
    public static function copyDay(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');
        $shift = self::shift();
        $from = self::copyFrom($shift, $_POST, AppSettings::on('plan_copy_date'));
        if (!Auth::verifyCsrf($_POST['_token'] ?? null)) {
            $_SESSION['copy_flash'] = ['error', 'The page expired. Try again.'];
        } elseif ($from === null && ($_POST['from'] ?? null) === 'pick') {
            $_SESSION['copy_flash'] = ['error', 'Nothing copied: pick a shift before this one.'];
        } elseif (($_POST['shown'] ?? '') !== $shift['date'] . ' ' . $shift['key'] || $from === null) {
            $_SESSION['copy_flash'] = ['warning', 'The shift changed in another tab. Check the shift, then copy again.'];
        } elseif (self::readOnly($shift)) {
            $_SESSION['copy_flash'] = ['error', 'A past shift is read only.'];
        } else {
            $line = is_string($_POST['line'] ?? null) && $_POST['line'] !== '' ? $_POST['line'] : null; // Copy Line N (the user, 2026-12-09)
            $done = PlannerService::copyShift($from, $shift, $line);
            PlannerService::linkCopy($from, $shift, $line); // a run added to $from later follows into this shift as a draft (2026-12-19)
            foreach ($done['machines'] as $id) {
                PlannerActivity::edited($id, 'add', (int) Auth::user()['id'], $shift); // voids a sign-off like any add
            }
            $name = 'the ' . $from['label'] . ' of ' . date('M j', strtotime($from['date'])) . ($line === null ? '' : ' on ' . $line);
            $one = $done['copied'] === 1;
            $said = $done['copied'] === 0 ? 'Nothing new to copy from ' . $name . '.' : 'Copied ' . $done['copied'] . ($one ? ' run' : ' runs') . ' from ' . $name . '. Check ' . ($one ? 'it' : 'them') . ', then save ' . ($one ? 'its line to put it' : 'each line to put them') . ' on the Board.';
            $_SESSION['copy_flash'] = $done['failed'] === []
                ? ['success', $said]
                : ['warning', $said . ' Not copied on ' . implode(', ', array_unique($done['failed'])) . ': add those runs by hand.'];
        }
        redirect('planner');
    }

    /** The old machine page address (/planner/machine?code=3S3B): now the Plan page with that machine open (2026-11-28). */
    public static function machine(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');

        $code = is_string($_GET['code'] ?? null) ? mb_substr(trim($_GET['code']), 0, 30) : '';
        if (ScanService::findMachine($code) === null) {
            http_response_code(404);
            render('errors/404', ['title' => 'Page not found', 'noindex' => true]);
            return;
        }
        $app = require __DIR__ . '/../Config/app.php';
        render('pages/planner-machine', [
            'title'   => 'Plan | ' . $app['name'],
            'noindex' => true,
            'script'  => 'planner-machine',
            'bell'    => true, // the alerts bell, its list opens by itself on a new alert (option A, the user 2026-12-01)
            'heading' => $app['planner_name'],
            'shift'   => self::shift(),
            'code'    => $code,
            'wide'    => true,
        ], 'app');
    }

    /**
     * What the Excel and its preview are made of. "Issued by" is the planner who downloads (or looks), "Time issued" is
     * now; Verified by and Received by stay empty (signed on paper). The notes (yellow "FOR PACKING ..." boxes) are the
     * shift's shared notes, so every planner gets the same sheet.
     */
    public static function sheetData(array $shift): array
    {
        $notes = array_map(fn (array $n) => ['text' => $n['text'], 'line' => $n['line']], PlannerService::notes($shift['date'], $shift['key']));

        return PlannerService::printSheet($shift['date'], $shift['key']) + ['issued_by' => (string) (Auth::user()['full_name'] ?? ''), 'issued_at' => date('g:i A'), 'notes' => $notes]
            + PlanSignoff::names($shift); // Verified by / Received by, only while they still count (2026-11-25)
    }

    /** The Sheet preview (/planner/preview, option A, the user 2026-11-25): the picked shift's Excel, every line, drawn as HTML by the same layout as the download. */
    public static function preview(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner'); // signers are admins, so the Plan roles cover them

        self::pickShift(); // its own date + shift picker (the user, 2026-11-25); the same remembered shift as the Plan
        $shift = self::shift();
        $app = require __DIR__ . '/../Config/app.php';
        render('pages/planner-preview', [
            'title'   => 'Sheet preview | ' . $app['name'],
            'noindex' => true,
            'script'  => 'planner-preview',
            'heading' => $app['planner_name'],
            'shift'   => $shift,
            'wide'    => true,
            'sheet'   => PlanExcel::html(self::sheetData($shift)), // built HTML; every text in it is escaped by PlanExcel
            'signoff' => !PlanSignoff::on() ? null : PlanSignoff::forShift($shift) + ['can_verify' => PlanSignoff::can('verified', (int) Auth::user()['id']), 'can_receive' => PlanSignoff::can('received', (int) Auth::user()['id']), 'me' => (int) Auth::user()['id']],
        ], 'app');
    }

    /**
     * GET /planner/sheet: only the Sheet preview's HTML (PlanExcel::html, every text escaped there) for the picked shift,
     * shown beside the notes on the Notes page (the user 2026-11-28: "preview siya ng excel katulad nung preview").
     */
    public static function sheet(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        $key = $_GET['shift'] ?? null; // the Plan's Preview drawer may look at another day without changing the Plan's own shift (2026-12-19)
        $shift = $key === Shift::DAY || $key === Shift::NIGHT ? Shift::pick((string) ($_GET['date'] ?? ''), $key, null, Shift::PLAN_AHEAD_DAYS) : self::shift();
        echo PlanExcel::html(self::sheetData($shift));
    }

    /** Today's plan as an Excel file that looks like the planner's own sheet; it is printed from Excel. */
    /**
     * POST /planner/signoff (form, CSRF): Verify plan / Receive on the Sheet preview's Sign-off card (option C, the user
     * 2026-11-25) for the shift shown there; PlanSignoff checks who may sign. Back to the preview with ?signed=ok|<error>.
     */
    public static function signoff(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner'); // signers are admins, so the Plan roles cover them
        if (!Auth::verifyCsrf($_POST['_token'] ?? null)) {
            redirect('planner/preview?signed=csrf');
        }
        $shift = self::shift();
        if (($_POST['shift'] ?? '') !== $shift['date'] . ' ' . $shift['key']) {
            redirect('planner/preview?signed=stale'); // the remembered shift changed in another tab: sign only what the page showed
        }
        $kind = (string) ($_POST['kind'] ?? '');
        if ($kind === 'request' || $kind === 'cancel') { // Send for verify / Cancel send (the user, 2026-11-26)
            $error = PlanSignoff::request($shift, (int) Auth::user()['id'], $kind === 'request');
            redirect('planner/preview?signed=' . ($error ?? ($kind === 'request' ? 'sent' : 'cancelled')));
        }
        if ($kind === 'unverify') { // Cancel my verify (the user, 2026-12-09)
            $error = PlanSignoff::unsign($shift, (int) Auth::user()['id']);
            redirect('planner/preview?signed=' . ($error ?? 'unverified'));
        }
        $error = PlanSignoff::sign($kind, $shift, (int) Auth::user()['id']);
        redirect('planner/preview?signed=' . ($error ?? 'ok'));
    }

    /** GET /signoff/waiting (JSON): what waits for this person to verify or receive, polled by the pop-up on every page (2026-12-09). */
    public static function signoffWaiting(): void
    {
        self::guardApi(false);
        $items = array_map(fn (array $w) => [
            'kind'  => $w['kind'],
            'title' => 'Plan ' . date('D M j', strtotime($w['shift']['date'])) . ' · ' . $w['shift']['label'],
            'by'    => $w['by'],
            'key'   => $w['kind'] . '|' . $w['shift']['date'] . '|' . $w['shift']['key'] . '|' . $w['at'],
            'url'   => url('planner/preview?date=' . $w['shift']['date'] . '&shift=' . $w['shift']['key']),
        ], PlanSignoff::waiting((int) Auth::user()['id']));
        // 4M runs (who may approve 4M) and Masterlist requests (who may decide them) waiting: one more notice, shown when the
        // number goes up (the user 2026-12-15, design A)
        $four = Auth::may('4m') ? PartApprovals::pendingCount() : 0;
        $lists = Auth::may('overall') ? MasterlistRequests::pendingCount() : 0;
        if ($four + $lists > 0) {
            $items[] = [
                'kind'  => 'approve',
                'count' => $four + $lists,
                'text'  => implode(' and ', array_filter([$four ? $four . ' 4M run' . ($four > 1 ? 's' : '') : '', $lists ? $lists . ' Masterlist request' . ($lists > 1 ? 's' : '') : ''])),
                'url'   => url(Auth::may('overall') ? 'settings?tab=approvals' : 'planner/approvals'),
            ];
        }
        json_response(['ok' => true, 'items' => $items]);
    }

    public static function excel(): void
    {
        Auth::requireRole(...self::ROLES); Auth::requireArea('planner');

        // The Sheet preview's .xlsx modal (the user 2026-12-11): pick=now = the shift running now; pick=range&from=&to= =
        // every Day and Night shift with runs between the dates, one sheet each ("12.09 D"), in one file. No pick = the shown shift.
        $pick = $_GET['pick'] ?? '';
        if ($pick === 'range') {
            $day = fn (string $key) => is_string($_GET[$key] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET[$key]) && strtotime($_GET[$key]) ? $_GET[$key] : date('Y-m-d');
            $to = min($day('to'), Shift::lastPlanDate()); // planned-ahead days too (the user 2026-12-17)
            $from = max(min($day('from'), $to), date('Y-m-d', strtotime("$to -30 days"))); // shortcut: 31 days (62 sheets) at most, a plan sheet is heavy
            $sheets = [];
            for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime("$d +1 day"))) {
                foreach ([Shift::DAY, Shift::NIGHT] as $key) {
                    if (ScanService::plan($d, $key, false) !== []) { // a shift with no run gives no sheet
                        $sheets[] = self::sheetData(Shift::of($d, $key)) + ['sheet_name' => date('m.d', (int) strtotime($d)) . ($key === Shift::DAY ? ' D' : ' N')];
                    }
                }
            }
            if ($sheets === []) {
                redirect('planner/preview?signed=no_plans'); // nothing planned between the dates
            }
            $file = PlanExcel::buildMany($sheets);
            $name = 'Conversion ' . ($from === $to ? $from : "$from to $to") . '.xlsx';
        } else {
            $shift = $pick === 'now' ? Shift::current() : self::shift();
            $file = PlanExcel::build(self::sheetData($shift));
            $name = 'Conversion ' . $shift['date'] . ' ' . $shift['label'] . '.xlsx';
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $name . '"'); // "Conversion 2026-11-17 Day shift.xlsx" (the user's request, 2026-11-17)
        header('Content-Length: ' . strlen($file));
        header('Cache-Control: no-store');
        echo $file;
        exit;
    }

    public static function data(): void
    {
        self::guardApi(false);
        $shift = self::shift();
        json_response(['ok' => true, 'day' => $shift['title'], 'read_only' => self::readOnly($shift), 'notes' => PlannerService::notes($shift['date'], $shift['key'])]
            + PlannerService::day($shift['date'], $shift['key']) + PlannerActivity::forShift($shift, (int) Auth::user()['id']));
    }

    /** The heartbeat of an open Plan page ({line}) or machine page ({machine}); answers who is on each line now and the last edits. */
    public static function presence(): void
    {
        self::guardApi(true);
        $body = self::body();
        $shift = self::shift();
        $machine = is_string($body['machine'] ?? null) ? mb_substr(trim($body['machine']), 0, 30) : null;
        $line = is_string($body['line'] ?? null) ? mb_substr(trim($body['line']), 0, 60) : null;
        PlannerActivity::here((int) Auth::user()['id'], $shift, $line, $machine ?: null);
        json_response(['ok' => true] + PlannerActivity::forShift($shift, (int) Auth::user()['id']));
    }

    /** Adds (no id) or changes a note of the shift: its text and the line it sits beside (none = not placed). */
    public static function saveNote(): void
    {
        self::guardApi(true);
        self::guardWritable(); // an ended shift is read only
        $body = self::body();
        $id = ($body['id'] ?? null) === null ? null : filter_var($body['id'], FILTER_VALIDATE_INT);
        $line = ($body['line'] ?? null) === null ? null : filter_var($body['line'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 255]]); // 0 = under the last line, beside the legend (2026-12-01)
        $text = self::text($body, 'text', 200);
        if ($id === false || $line === false || $text === null) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }

        $shift = self::shift();
        [$saved, $error] = PlannerService::saveNote($shift['date'], $shift['key'], $id, $text, $line, (int) Auth::user()['id']);
        json_response($error === null ? ['ok' => true, 'id' => $saved] : ['ok' => false, 'error' => $error], $error === null ? 200 : ($error === 'not_found' ? 404 : 422));
    }

    public static function removeNote(): void
    {
        self::guardApi(true);
        self::guardWritable(); // an ended shift is read only
        $id = filter_var(self::body()['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }
        $shift = self::shift();
        PlannerService::removeNote($shift['date'], $shift['key'], $id);
        json_response(['ok' => true]);
    }

    public static function parts(): void
    {
        self::guardApi(false);
        json_response(['ok' => true, 'parts' => PlannerService::searchParts(mb_substr((string) ($_GET['q'] ?? ''), 0, 60), mb_substr((string) ($_GET['machine'] ?? ''), 0, 30))]);
    }

    public static function addItem(): void
    {
        self::guardApi(true);
        self::guardWritable(); // an ended shift is read only
        $body = self::body();
        $machine = ScanService::findMachine(is_string($body['machine'] ?? null) ? mb_substr(trim($body['machine']), 0, 30) : '');
        $partCode = is_string($body['part_code'] ?? null) && trim($body['part_code']) !== '' ? mb_substr(trim($body['part_code']), 0, 40) : null; // none: a status-only run
        // part_id = a page opened before 2026-12-01 still sending the old id: refused, never saved as a run with no part
        if ($machine === null || isset($body['part_id']) || (($body['part_code'] ?? null) !== null && !is_string($body['part_code']))) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }

        $shift = self::shift();
        if (($body['shown'] ?? null) !== $shift['date'] . ' ' . $shift['key']) {
            json_response(['ok' => false, 'error' => 'stale'], 409); // a page left open past the shift's end, or another tab picked a shift: never add to a shift the page does not show
        }
        $error = PlannerService::addItem($shift['date'], $shift['key'], $machine, $partCode, self::text($body, 'target', 100), self::text($body, 'kls', 50), self::text($body, 'status', 40), self::text($body, 'mold', 10), self::int($body, 'priority'), ($body['critical'] ?? false) === true, ($body['circled'] ?? false) === true, self::text($body, 'extra', 20)); // ★ Critical (2026-11-25), Circle (2026-12-03), extra = SHAFT / ELASTOMER (2026-12-09)
        if ($error === null) {
            PlannerActivity::edited((int) $machine['id'], 'add', (int) Auth::user()['id'], $shift);
            PlannerService::followCopies($shift, $machine, $partCode, self::text($body, 'target', 100), self::text($body, 'kls', 50), self::text($body, 'status', 40), self::text($body, 'mold', 10), self::int($body, 'priority'), ($body['critical'] ?? false) === true, ($body['circled'] ?? false) === true, self::text($body, 'extra', 20)); // the copies of this shift get the run as a draft (the user 2026-12-19)
        }
        json_response($error === null ? ['ok' => true] : ['ok' => false, 'error' => $error], $error === null ? 200 : 422);
    }

    /** Save Line N / Save all on the Plan (option B, 2026-12-07): {line} = a line name, null = every line; its copied drafts go on the Board. {cancel: true} = Cancel Line N: they are deleted (2026-12-09). */
    public static function saveLine(): void
    {
        self::guardApi(true);
        self::guardWritable(); // an ended shift is read only
        $line = self::body()['line'] ?? null;
        if ($line !== null && !is_string($line)) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }
        $shift = self::shift();
        if ((self::body()['shown'] ?? null) !== $shift['date'] . ' ' . $shift['key']) {
            json_response(['ok' => false, 'error' => 'stale'], 409); // the remembered shift changed (Preview, another tab): save only what the page shows
        }
        $cancel = (self::body()['cancel'] ?? false) === true;
        if ($cancel && $line === null) {
            json_response(['ok' => false, 'error' => 'invalid'], 422); // Cancel is per line only
        }
        $saved = PlannerService::saveDrafts($shift['date'], $shift['key'], $line === null ? null : mb_substr($line, 0, 60), $cancel);
        foreach ($cancel ? [] : $saved as $id) { // a cancelled draft was never on the Board: nothing to sign again
            PlannerActivity::edited($id, 'edit', (int) Auth::user()['id'], $shift); // now on the Board: voids a sign-off like any edit
        }
        json_response(['ok' => true, 'machines' => count($saved)]);
    }

    /** Sets the status of one run (plan item); an empty status clears it. */
    public static function itemStatus(): void
    {
        self::guardApi(true);
        $body = self::body();
        $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }
        self::guardWritable($id); // a run of an ended shift is read only

        $error = PlannerService::setItemStatus($id, self::text($body, 'status', 40));
        json_response($error === null ? ['ok' => true] : ['ok' => false, 'error' => $error], $error === null ? 200 : 422);
    }

    /** Changes the set number, target, mats and status of one run. */
    public static function updateItem(): void
    {
        self::guardApi(true);
        $body = self::body();
        $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }
        self::guardWritable($id); // a run of an ended shift is read only

        $error = PlannerService::updateItem($id, self::text($body, 'mold', 10), self::text($body, 'target', 100), self::text($body, 'kls', 50), self::text($body, 'status', 40), self::int($body, 'priority'), ($body['critical'] ?? false) === true, ($body['circled'] ?? false) === true);
        if ($error === null && ($run = PlannerActivity::runOf($id)) !== null) {
            PlannerActivity::edited($run['machine'], 'edit', (int) Auth::user()['id'], Shift::of($run['date'], $run['shift']));
        }
        json_response($error === null ? ['ok' => true] : ['ok' => false, 'error' => $error], $error === null ? 200 : 422);
    }

    public static function removeItem(): void
    {
        self::guardApi(true);
        $id = filter_var(self::body()['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }
        self::guardWritable($id); // a run of an ended shift is read only
        $run = PlannerActivity::runOf($id); // read before it is gone
        PlannerService::removeItem($id);
        if ($run !== null) {
            PlannerActivity::edited($run['machine'], 'remove', (int) Auth::user()['id'], Shift::of($run['date'], $run['shift']));
        }
        json_response(['ok' => true]);
    }

    /** The order of a machine's runs, dragged on the Plan page (the user, 2026-12-02, option A): ids in the new order. */
    public static function orderItems(): void
    {
        self::guardApi(true);
        $ids = self::body()['ids'] ?? null;
        if (!is_array($ids) || $ids === [] || count($ids) > 50 || array_filter($ids, fn ($id) => filter_var($id, FILTER_VALIDATE_INT) === false) !== []) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }
        self::guardWritable((int) $ids[0]); // an ended shift is read only
        $run = PlannerActivity::runOf((int) $ids[0]);
        if (!PlannerService::reorderItems($ids)) {
            json_response(['ok' => false, 'error' => 'changed'], 409); // not all runs of one machine: the page reloads them
        }
        if ($run !== null) {
            PlannerActivity::edited($run['machine'], 'edit', (int) Auth::user()['id'], Shift::of($run['date'], $run['shift']));
        }
        json_response(['ok' => true]);
    }

    /**
     * The shift the Plan pages work on: the shift running now, the other shift of the same date (the user, 2026-11-19:
     * the Night shift is planned early), the NEXT shift even on the next date (the user, 2026-11-26: the Day shift is
     * planned during the Night shift, before 07:00), any shift up to 15 days ahead (Shift::lastPlanDate, the user 2026-12-04:
     * they plan ahead, Monday 7 -> up to 11), or a shift that has ENDED (the user, 2026-11-19: to see a past plan and
     * download its Excel; read only). Picked with the date and the Day/Night dropdown of the Plan page (?date=&shift=)
     * and kept in the session until another is picked. Every Plan page, the notes and the Excel use it.
     */
    public static function shift(): array
    {
        $now = Shift::current();
        $picked = $_SESSION['plan_shift'] ?? null;

        return is_string($picked) && preg_match('/^(\d{4}-\d{2}-\d{2}) (day|night)$/', $picked, $m) && ($m[1] <= Shift::lastPlanDate() || Shift::of($m[1], $m[2]) === Shift::next())
            ? Shift::of($m[1], $m[2])
            : $now;
    }

    /** A shift that has ended is read only, today's Day shift too once the Night runs (the user, 2026-12-14): seen and downloaded, not changed. */
    public static function readOnly(array $shift, ?array $now = null): bool
    {
        $now ??= Shift::current();

        return $shift['date'] . ' ' . $shift['key'] < $now['date'] . ' ' . $now['key']; // "day" sorts before "night"
    }

    /** The badge beside a picked shift that is not the one running now (Plan, Notes, Sheet preview); null for the shift now. */
    public static function badge(array $shift): ?string
    {
        return match (true) {
            $shift === Shift::current() => null,
            self::readOnly($shift) => 'Past shift · read only',
            $shift === Shift::next() => 'Next shift',
            default => 'Planned ahead · ' . date('M j', strtotime($shift['date'])) . ' ' . ($shift['key'] === Shift::DAY ? 'Day' : 'Night'), // the user 2026-12-04
        };
    }

    /** ?date=YYYY-MM-DD&shift=day|night on the Plan page: remember it for this login (the date and the dropdown send it). */
    private static function pickShift(): void
    {
        $key = $_GET['shift'] ?? null;
        if ($key !== Shift::DAY && $key !== Shift::NIGHT) {
            return;
        }
        $shift = Shift::pick((string) ($_GET['date'] ?? Shift::current()['date']), $key, null, Shift::PLAN_AHEAD_DAYS); // up to 15 days ahead (2026-12-10)
        $_SESSION['plan_shift'] = $shift['date'] . ' ' . $shift['key'];
    }

    /** Stops a change of a read-only (ended) shift: 409 read_only, nothing written. */
    private static function guardWritable(?int $itemId = null): void
    {
        if ($itemId === null) {
            $locked = self::readOnly(self::shift());
        } else { // a run is changed by its id: its own shift decides
            $stmt = Database::connection()->prepare('SELECT plan_date, shift FROM plan_items WHERE id = ?');
            $stmt->execute([$itemId]);
            $run = $stmt->fetch(PDO::FETCH_ASSOC);
            $locked = $run !== false && self::readOnly(Shift::of((string) $run['plan_date'], (string) $run['shift']));
        }
        if ($locked) {
            json_response(['ok' => false, 'error' => 'read_only'], 409);
        }
    }

    /** A trimmed text field of the JSON body cut to $max characters, or null when empty. */
    /** A whole number from the JSON body ("3" or 3), or null. */
    private static function int(array $body, string $key): ?int
    {
        $v = filter_var($body[$key] ?? null, FILTER_VALIDATE_INT);

        return $v === false ? null : $v;
    }

    private static function text(array $body, string $key, int $max): ?string
    {
        $value = is_string($body[$key] ?? null) ? mb_substr(trim($body[$key]), 0, $max) : '';

        return $value === '' ? null : $value;
    }

    /** Role check for every JSON route; POST routes also check the CSRF header. */
    private static function guardApi(bool $post): void
    {
        if (!Auth::check() || !in_array(Auth::user()['role'], self::ROLES, true) || !Auth::inArea('planner')) { // an Admin of Viewer: no Plan
            json_response(['ok' => false, 'error' => 'forbidden'], 403);
        }
        if ($post && !Auth::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            json_response(['ok' => false, 'error' => 'csrf'], 400);
        }
    }

    private static function body(): array
    {
        $body = json_decode((string) file_get_contents('php://input'), true);

        return is_array($body) ? $body : [];
    }
}
