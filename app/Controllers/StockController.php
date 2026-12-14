<?php

declare(strict_types=1);

/** Production stock (option A3, the user 2026-12-04): the material in the molding area and the shift's movements, from molding_resin.molding_movements. Admins only, read only. */
final class StockController
{
    public static function index(): void
    {
        Auth::requireRole('admin', 'mh', 'scanner', 'viewer'); Auth::requireArea('stock'); // admins of MH / Admin, MH and the scanner accounts (MH == scanner, the user 2026-12-10), Viewer

        // ?date=2026-12-03&key=night shows another shift's movements; Shift::pick keeps it to today or earlier (or the next shift)
        $shift = Shift::pick((string) ($_GET['date'] ?? ''), (string) ($_GET['key'] ?? ''));
        // ?in=V|R|M = a pressed card: what came in for that form replaces the pools table (2026-12-08)
        $in = in_array($_GET['in'] ?? null, ['V', 'R', 'M'], true) ? $_GET['in'] : null;
        $error = null;
        $incoming = null;
        try {
            $pools = StockService::pools();
            $moves = StockService::movements($shift);
            $incoming = $in ? StockService::incoming($in, (int) ($_GET['p'] ?? 1)) : null;
        } catch (PDOException) {
            [$pools, $moves, $error] = [[], [], 'The molding area stock cannot be read (molding_resin.molding_pool or molding_movements is missing here, or the app has no SELECT on it).'];
        }

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/stock', [
            'title'   => 'Production stock | ' . $app['name'],
            'noindex' => true,
            'script'  => 'stock',
            'wide'    => true,
            'pools'   => $pools,
            'moves'   => $moves,
            'shift'   => $shift,
            'error'   => $error,
            'in'      => $in,
            'incoming' => $incoming,
        ], 'app');
    }

    /**
     * GET /stock/excel?from=&to=: sheet 1 the molding area stock now (every material, kg per form); sheet 2 what came in and
     * went out of each material + form in each Day and Night shift between the dates, from molding_movements (option B, the user 2026-12-11).
     */
    public static function stockExcel(): void
    {
        Auth::requireRole('admin', 'mh', 'scanner', 'viewer'); Auth::requireArea('stock'); // the same people as Production stock

        [$from, $to] = self::range(date('Y-m-d', strtotime('-6 days')));
        $now = array_map(fn (array $p) => [$p['name'], $p['type'], $p['V'], $p['R'], $p['M'], $p['total']], StockService::pools());
        $forms = ['V' => 'Virgin', 'M' => 'Mixed', 'R' => 'Recycled'];
        // In and out per shift (the user 2026-12-11, like Loaded): a movement belongs to the shift it was made in (Day 07:00-19:00,
        // Night 19:00-07:00 of the next morning), so the calendar read runs one day past To and keeps the shifts From..To.
        $moves = [];
        $rows = StockService::history(['from' => $from, 'to' => date('Y-m-d', strtotime("$to +1 day")), 'action' => '', 'form' => '', 'machine' => '', 'q' => ''], null)['rows'];
        foreach ($rows as $r) {
            $shift = Shift::current((int) strtotime($r['at']));
            if ($shift['date'] < $from || $shift['date'] > $to) {
                continue;
            }
            $k = $shift['date'] . '|' . ($shift['key'] === Shift::DAY ? 0 : 1) . '|' . $r['name'] . '|' . $r['form'];
            $m = $moves[$k] ??= [$shift['date'], $shift['label'], $r['name'], $forms[$r['form']] ?? $r['form'], 0.0, 0.0, 0.0, 0.0, 0];
            $sign = StockService::sign($r['action'], $r['note'], $r['kg']);
            $kg = abs($r['kg']);
            if ($sign > 0) {
                $m[4] += $kg; // In
            } elseif ($r['action'] === 'LOAD') {
                $m[5] += $kg; // Loaded into machines
            } elseif ($sign < 0) {
                $m[6] += $kg; // other Out (transfers, adjustments down)
            }
            $m[7] = $m[4] - $m[5] - $m[6];
            $m[8]++;
            $moves[$k] = $m;
        }
        ksort($moves); // date, Day before Night, material, form
        // ?sheets=both (default) | moves (In and out only) | now (Stock now only, dates unused)
        $want = in_array($_GET['sheets'] ?? '', ['moves', 'now'], true) ? $_GET['sheets'] : 'both';
        $file = TableExcel::sheets(array_values(array_filter([
            $want !== 'moves' ? ['Stock now', ['Material' => 42, 'Type' => 14, 'Virgin kg' => 12, 'Recycled kg' => 12, 'Mixed kg' => 12, 'Total kg' => 12], $now] : null,
            $want !== 'now' ? ['In and out', ['Date' => 11, 'Shift' => 11, 'Material' => 42, 'Form' => 10, 'In kg' => 12, 'Loaded kg' => 12, 'Other out kg' => 13, 'Net kg' => 12, 'Movements' => 12], array_values($moves)] : null,
        ])));
        self::sendXlsx($file, match ($want) { 'now' => 'Production stock now ' . date('Y-m-d') . '.xlsx', 'moves' => 'In and out ' . ($from === $to ? $from : "$from to $to") . '.xlsx', default => 'Production stock ' . ($from === $to ? $from : "$from to $to") . '.xlsx' });
    }

    /** ?from=&to= of a download (Y-m-d): To at most today, From at most To, at most 92 days. @return array{0:string,1:string} */
    private static function range(string $defaultFrom): array
    {
        $day = fn (string $key, string $default) => is_string($_GET[$key] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET[$key]) && strtotime($_GET[$key]) ? $_GET[$key] : $default;
        $to = min($day('to', date('Y-m-d')), date('Y-m-d'));
        $from = min($day('from', $defaultFrom), $to);
        $from = max($from, date('Y-m-d', strtotime("$to -91 days"))); // shortcut: 92 days at most so one file stays quick; a longer report would need paging

        return [$from, $to];
    }

    private static function sendXlsx(string $file, string $name): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . strlen($file));
        header('Cache-Control: no-store');
        echo $file;
        exit;
    }

    /** GET /stock/preview: the Plan's own Sheet preview for the Stock people, view and download only, no Sign-off (the user, 2026-12-08). */
    public static function preview(): void
    {
        Auth::requireRole('admin', 'mh', 'scanner', 'viewer'); Auth::requireArea('stock');

        $shift = self::sheetShift();
        $app = require __DIR__ . '/../Config/app.php';
        render('pages/stock-preview', [
            'title'   => 'Sheet preview | ' . $app['name'],
            'noindex' => true,
            'script'  => 'planner-preview', // the Plan's sheet viewer: fit, wheel zoom, drag
            'wide'    => true,
            'shift'   => $shift,
            'sheet'   => self::verified($shift) ? PlanExcel::html(PlannerController::sheetData($shift)) : null, // every text in it is escaped by PlanExcel
        ], 'app');
    }

    /** GET /stock/preview/excel: the same shift as the Plan's .xlsx file. */
    public static function previewExcel(): void
    {
        Auth::requireRole('admin', 'mh', 'scanner', 'viewer'); Auth::requireArea('stock');

        $shift = self::sheetShift();
        if (!self::verified($shift)) {
            redirect('stock/preview?' . http_build_query(['date' => $shift['date'], 'key' => $shift['key']])); // a typed or old link: the page says why
        }
        $file = PlanExcel::build(PlannerController::sheetData($shift));
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Conversion ' . $shift['date'] . ' ' . $shift['label'] . '.xlsx"');
        header('Content-Length: ' . strlen($file));
        header('Cache-Control: no-store');
        echo $file;
        exit;
    }

    /** The Stock people see a plan only once it is verified and unchanged since (the user, 2026-12-08). Sign-off switched off: nothing can be verified, so every plan shows. */
    private static function verified(array $shift): bool
    {
        return !PlanSignoff::on() || (PlanSignoff::forShift($shift)['verified']['valid'] ?? false);
    }

    /** ?date=&key= of the Preview, up to the days the Plan can be made ahead; the shift now without them. Not the Plan's remembered shift. */
    private static function sheetShift(): array
    {
        return Shift::pick((string) ($_GET['date'] ?? ''), (string) ($_GET['key'] ?? ''), null, Shift::PLAN_AHEAD_DAYS);
    }

    /** GET /stock/loaded: every sack the TC22 loaded into a machine in a shift (option C3, the user 2026-12-04). Admins only, read only. */
    public static function loaded(): void
    {
        Auth::requireRole('admin', 'mh', 'scanner', 'viewer'); Auth::requireArea('stock'); // admins (not Admin of Planner) and MH (the user, 2026-12-04)

        $shift = Shift::pick((string) ($_GET['date'] ?? ''), (string) ($_GET['key'] ?? ''));
        $error = null;
        try {
            $loads = StockService::loads($shift);
        } catch (PDOException) {
            [$loads, $error] = [[], 'The loads cannot be read (molding_resin.molding_movements is missing here, or the app has no SELECT on it).'];
        }

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/stock-loaded', [
            'title'   => 'Loaded | ' . $app['name'],
            'noindex' => true,
            'script'  => 'stock-loaded',
            'wide'    => true,
            'loads'   => $loads,
            'lines'   => Database::connection()->query('SELECT name FROM production_lines ORDER BY id')->fetchAll(PDO::FETCH_COLUMN),
            'machineGroups' => StockService::machineGroups(array_values(array_diff(array_column($loads, 'machine'), ['—']))),
            'shift'   => $shift,
            'error'   => $error,
        ], 'app');
    }

    /** GET /stock/loaded/excel?from=&to=: every sack loaded in the Day and Night shifts of each date, all lines, as an .xlsx file (option B, the user 2026-12-11). */
    public static function loadedExcel(): void
    {
        Auth::requireRole('admin', 'mh', 'scanner', 'viewer'); Auth::requireArea('stock'); // the same people as the Loaded page

        [$from, $to] = self::range(Shift::current()['date']);
        $rows = [];
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime("$d +1 day"))) {
            foreach (in_array($_GET['shift'] ?? '', ['day', 'night'], true) ? [$_GET['shift']] : ['day', 'night'] as $key) { // ?shift=day|night, else both
                $shift = Shift::pick($d, $key);
                if ($shift['date'] === $d && $shift['key'] === $key) { // skip a shift that has not started
                    array_push($rows, ...self::loadedRows($shift));
                }
            }
        }
        $file = self::loadedFile($rows);
        self::sendXlsx($file, 'Loaded ' . ($from === $to ? $from : "$from to $to") . (in_array($_GET['shift'] ?? '', ['day', 'night'], true) ? ' ' . ucfirst($_GET['shift']) . ' shift' : '') . '.xlsx');
    }

    /** The Loaded .xlsx rows of one shift; also the shift-end Loaded email (MailJobs::loaded, the user 2026-12-11). */
    public static function loadedRows(array $shift): array
    {
        $twice = ['machines' => '2+ machines', 'again' => 'Again'];

        return array_map(fn (array $l) => [$shift['date'], $shift['label'], new DateTimeImmutable($l['at']), $l['line'], $l['machine'], $l['name'], $l['form'], $l['kg'], $l['sack'] ?? '', $twice[$l['twice']] ?? '', $l['by'] ?? ''], StockService::loads($shift));
    }

    public static function loadedFile(array $rows): string
    {
        return TableExcel::build('Loaded', ['Date' => 11, 'Shift' => 11, 'Time' => 17, 'Line' => 9, 'Machine' => 12, 'Material' => 42, 'Form' => 10, 'kg' => 10, 'Sack' => 11, 'Sack used twice' => 15, 'MH' => 26], $rows);
    }

    /** GET /stock/history: every movement of a date range as a table (the user, 2026-12-08). Same people as the other Stock pages, read only. */
    public static function history(): void
    {
        Auth::requireRole('admin', 'mh', 'scanner', 'viewer'); Auth::requireArea('stock'); Auth::requireArea('history'); // not Admin of Viewer (2026-12-10)

        $f = self::historyFilters();
        $error = null;
        try {
            $history = StockService::history($f, (int) ($_GET['p'] ?? 1));
            [$actions, $machines] = StockService::historyPicks();
        } catch (PDOException) {
            [$history, $actions, $machines, $error] = [['rows' => [], 'total' => 0, 'page' => 1], [], [], 'The movements cannot be read (molding_resin.molding_movements is missing here, or the app has no SELECT on it).'];
        }

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/stock-history', [
            'title'    => 'History | ' . $app['name'],
            'noindex'  => true,
            'wide'     => true,
            'f'        => $f,
            'history'  => $history,
            'actions'  => $actions,
            'machines' => $machines,
            'error'    => $error,
        ], 'app');
    }

    /** GET /stock/history/excel: the rows picked on History, all of them, as an .xlsx file. */
    public static function historyExcel(): void
    {
        Auth::requireRole('admin', 'mh', 'scanner', 'viewer'); Auth::requireArea('stock'); Auth::requireArea('history'); // not Admin of Viewer (2026-12-10)

        $f = self::historyFilters();
        $forms = ['V' => 'Virgin', 'M' => 'Mixed', 'R' => 'Recycled'];
        $rows = array_map(fn (array $r) => [
            new DateTimeImmutable($r['at']), $r['name'], $forms[$r['form']] ?? $r['form'], StockService::actionName($r['action']),
            (StockService::sign($r['action'], $r['note'], $r['kg']) < 0 ? -1 : 1) * abs($r['kg']), $r['left'], $r['machine'], $r['sack'], $r['by'], $r['note'],
        ], StockService::history($f, null)['rows']);
        $file = TableExcel::build('History', ['Time' => 17, 'Material' => 42, 'Form' => 10, 'Action' => 14, 'kg' => 11, 'Stock after' => 13, 'Machine' => 12, 'Sack' => 11, 'By' => 26, 'Note' => 70], $rows);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Stock history ' . $f['from'] . ' to ' . $f['to'] . '.xlsx"');
        header('Content-Length: ' . strlen($file));
        header('Cache-Control: no-store');
        echo $file;
        exit;
    }

    /** The History filters from the URL. First visit: the last 7 days. An emptied date means no limit on that side. */
    private static function historyFilters(): array
    {
        $date = function (string $key, string $default): string {
            $v = $_GET[$key] ?? $default;

            return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        };
        $text = fn (string $key, int $max) => mb_substr(trim(is_string($_GET[$key] ?? null) ? $_GET[$key] : ''), 0, $max);

        $f = [
            'from' => $date('from', date('Y-m-d', strtotime('-6 days'))), 'to' => $date('to', date('Y-m-d')),
            'action' => $text('action', 30), 'form' => $text('form', 1), 'line' => $text('line', 30), 'machine' => $text('machine', 30), 'q' => $text('q', 60),
        ];
        // Line first, then Machine: a machine of another line (the Line was just changed) is dropped
        if ($f['machine'] !== '' && !in_array($f['machine'], StockService::machineGroups()[$f['line']] ?? [], true)) {
            $f['machine'] = '';
        }

        return $f;
    }
}
