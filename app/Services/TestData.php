<?php

declare(strict_types=1);

/**
 * Settings -> Test data (super admin, the user 2026-11-23): makes a plan and scans for picked lines and one shift in
 * the NORMAL tables (plan_items, scan_logs; no new table or column, the user's choice), so every page can be tried
 * before the floor uses it, and clears them again. The exact ids it made are kept in storage/test-data.json; Clear
 * deletes only those ids, so a real plan or a real scan is never touched. A machine that already has a REAL run in
 * that shift is skipped. The parts are real parts registered for the machine.
 * shortcut: the ids live in a file; if storage/test-data.json is deleted by hand, the test rows can no longer be found
 * (remove them in phpMyAdmin by date); move the list into the database if that ever happens.
 */
final class TestData
{
    /** The kinds of "different from plan", used in turn for the picked number of mismatches. */
    private const MISMATCH = ['material', 'part', 'unknown', 'both'];
    private const STATUSES = ['continuous_running', 'ok_after_conversion', 'ds_conversion', 'advance_conversion', 'trial', 'critical', 'ns_conversion'];

    private static function file(): string
    {
        return dirname(__DIR__, 2) . '/storage/test-data.json';
    }

    /** @return array{plan_items:list<int>, scan_logs:list<int>, shifts:array<string, array{date:string, shift:string, lines:list<string>, runs:int}>} */
    /**
     * The No scan test's boxes of a shift (storage/test-data.json, never box_scans), read by ScanService like real boxes.
     * @return list<array{machine:string, part:string, pcs:int, at:string}>
     */
    public static function boxes(string $date, string $shift): array
    {
        return array_values(array_filter(self::load()['boxes'], fn (array $b) => $b['date'] === $date && $b['shift'] === $shift));
    }

    private static function load(): array
    {
        $data = is_file(self::file()) ? json_decode((string) file_get_contents(self::file()), true) : null;

        // log = the Lab console (2026-11-24); boxes = test boxes of the No scan test (2026-11-25), since box_scans is never written
        // part_approvals: Not registered test requests (2026-12-01); stock: molding_resin.stock_transactions ids of Lab sacks (2026-12-02)
        $empty = ['plan_items' => [], 'scan_logs' => [], 'shifts' => [], 'log' => [], 'boxes' => [], 'part_approvals' => [], 'stock' => []];

        return is_array($data) ? $data + $empty : $empty;
    }

    private static function save(array $data): void
    {
        $data['stock'] = array_merge($data['stock'] ?? [], self::$stockMade); // the stock rows this request's Lab scans made
        self::$stockMade = [];
        file_put_contents(self::file(), json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }

    /** @var list<int> stock_transactions ids made by Lab scans in this request, listed by save() for Clear all */
    private static array $stockMade = [];

    /** A Lab sack number: 7 characters like the real ones (stock_transactions.sack_no is CHAR(7)), "L" + run id + sack no. */
    private static function labSack(int $runId, int $n): string
    {
        return sprintf('L%06d', ($runId * 100 + $n) % 1000000);
    }

    /**
     * After a Lab scan, the same as the Scanner (the user, 2026-12-02: "lagyan mo din para sa LAB ko"): the QR's sack number,
     * kg and form on the scan, and a Same as plan sack OUT of the molding_resin stock as BLEND_OUT (StockService::issue).
     * Lab sack numbers are never in molding_resin.sacks, so only stock_transactions + the masterlist balance change;
     * Clear all deletes the stock rows and gives the kg back.
     */
    private static function afterScan(int $scanId, array $machine, string $qr, bool $loaded): void
    {
        $sack = ScanService::parseResinQr($qr);
        if ($sack === null) {
            return;
        }
        $db = Database::connection();
        $db->prepare('UPDATE scan_logs SET sack_no = ?, kg = ?, form = ? WHERE id = ?')->execute([$sack['serial'], round((float) $sack['kg'], 2), strtoupper(substr($sack['type'], 0, 1)), $scanId]);
        if ($loaded && StockService::issue($machine, $sack, $scanId)['status'] === 'issued') {
            $stmt = $db->prepare('SELECT stock_tx_id FROM scan_logs WHERE id = ?');
            $stmt->execute([$scanId]);
            self::$stockMade[] = (int) $stmt->fetchColumn();
        }
    }

    /**
     * Makes the test plan and scans. @param list<string> $lines line names
     * @return array{runs:int, scans:int, mismatch:int, same:int, skipped:list<string>, no_part:list<string>}
     */
    public static function create(array $lines, array $shift, int $userId, int $mismatch, int $same): array
    {
        $db = Database::connection();
        $data = self::load();
        $mine = array_flip($data['plan_items']);
        $marks = implode(',', array_fill(0, count($lines), '?'));
        $stmt = $db->prepare("SELECT m.id, m.code, l.name AS line FROM " . ScanService::machinesTable() . " m JOIN production_lines l ON l.id = m.line_id WHERE m.is_active = 1 AND l.name IN ($marks) ORDER BY l.id, m.sort_order, m.id");
        $stmt->execute(array_values($lines));
        $existing = $db->prepare('SELECT id FROM plan_items WHERE machine_id = ? AND plan_date = ? AND shift = ?');
        $skipped = $noPart = $todo = [];
        foreach ($stmt->fetchAll() as $machine) { // first: which machines get a run, and their registered parts
            $existing->execute([$machine['id'], $shift['date'], $shift['key']]);
            $ids = array_map('intval', $existing->fetchAll(PDO::FETCH_COLUMN));
            if (array_filter($ids, fn (int $id) => !isset($mine[$id]))) {
                $skipped[] = $machine['code']; // a real plan: left alone
                continue;
            }
            if ($ids !== []) {
                continue; // test data is there already for this shift
            }
            $parts = array_values(array_filter(ScanService::approvedParts((string) $machine['code']), fn (array $p) => $p['id'] > 0)); // in the masterlist
            if ($parts === []) {
                $noPart[] = $machine['code']; // nothing registered for it: a status-only run, nothing to scan
            }
            $todo[] = [$machine, $parts];
        }
        // The scan of each machine that can be scanned, mixed over the lines (the user, 2026-11-23: pick how many mismatch
        // and how many not): $mismatch "different from plan" (the kinds in turn), $same "same as plan", the rest none.
        // Counted on the machines that really get a scan, so a skipped machine does not eat one (bug fixed 2026-11-23).
        $scannable = count(array_filter($todo, fn (array $t) => $t[1] !== []));
        $mismatch = max(0, min($mismatch, $scannable));
        $same = max(0, min($same, $scannable - $mismatch));
        $plan = [];
        for ($i = 0; $i < $mismatch; $i++) {
            $plan[] = self::MISMATCH[$i % count(self::MISMATCH)];
        }
        $plan = array_merge($plan, array_fill(0, $same, 'same'), array_fill(0, $scannable - $mismatch - $same, 'none'));
        shuffle($plan);
        $runs = $scans = $madeSame = $madeMismatch = 0;
        $n = 0;
        foreach ($todo as [$machine, $parts]) {
            $part = self::pickPart($parts, $n);
            $error = PlannerService::addItem($shift['date'], $shift['key'], ['id' => (int) $machine['id'], 'code' => (string) $machine['code']], $part === null ? null : (string) $part['code'], $part === null ? null : (string) (1000 * (($n % 9) + 1)), $part === null ? null : '25/50', $part === null ? 'no_production' : self::STATUSES[$n % count(self::STATUSES)], null, $n % 3 === 0 ? ($n % 7) + 1 : null);
            if ($error !== null) {
                $n++;
                continue;
            }
            $id = self::madeRun($machine, $shift);
            if ($id === null) {
                $n++;
                continue; // could not be sure which row it made: never list a row that may be real
            }
            $data['plan_items'][] = $id;
            $key = $shift['date'] . ' ' . $shift['key'];
            $data['shifts'][$key] ??= ['date' => $shift['date'], 'shift' => $shift['key'], 'lines' => [], 'runs' => 0];
            $data['shifts'][$key]['runs']++;
            if (!in_array($machine['line'], $data['shifts'][$key]['lines'], true)) {
                $data['shifts'][$key]['lines'][] = (string) $machine['line'];
            }
            $runs++;
            $kind = $part === null ? 'none' : (array_shift($plan) ?? 'none');
            if ($kind !== 'none' && ($scan = self::scan($id, $machine, $shift, $userId, $kind, $parts)) !== null) {
                $data['scan_logs'][] = $scan;
                $scans++;
                $kind === 'same' ? $madeSame++ : $madeMismatch++;
            }
            self::save($data); // after every machine, so the list is right even if the request stops halfway
            $n++;
        }

        $out = [["$runs test runs, $scans test scans ($madeMismatch different from plan, $madeSame same as plan) for {$shift['title']}", 'ok']];
        if ($skipped) {
            $out[] = ['skipped, a real plan is there: ' . implode(', ', $skipped), 'warn'];
        }
        if ($noPart) {
            $out[] = ['no registered part, NO PRODUCTION run: ' . implode(', ', $noPart), 'warn'];
        }
        self::addLog($data, 'lab run plan --lines "' . implode(', ', $lines) . '"', $out);
        self::save($data);

        return ['runs' => $runs, 'scans' => $scans, 'mismatch' => $madeMismatch, 'same' => $madeSame, 'skipped' => $skipped, 'no_part' => $noPart];
    }

    /**
     * The id of the run PlannerService::addItem just made: its $lastRunId (lastInsertId of THIS connection, read before the 4M approval insert) (another planner's insert at
     * the same moment cannot be it), checked against the machine and shift. Bug fixed 2026-11-23: it was MAX(id) of the
     * machine, which could pick a REAL run added at the same moment, and Clear would then delete it. null = not sure.
     */
    private static function madeRun(array $machine, array $shift): ?int
    {
        $db = Database::connection();
        $id = (int) PlannerService::$lastRunId; // not lastInsertId: a 4M run also inserts its approval request after it (bug 2026-12-02)
        $stmt = $db->prepare('SELECT id FROM plan_items WHERE id = ? AND machine_id = ? AND plan_date = ? AND shift = ?');
        $stmt->execute([$id, $machine['id'], $shift['date'], $shift['key']]);

        return $stmt->fetchColumn() === false ? null : $id;
    }

    /** One test scan of a test run, of the given kind. @return int|null the scan_logs id, or null when none was written */
    private static function scan(int $runId, array $machine, array $shift, int $userId, string $kind, array $parts): ?int
    {
        if ($kind === 'none') {
            return null; // "not scanned yet"
        }
        $run = null;
        foreach (ScanService::plan($shift['date'], $shift['key'], false)[(int) $machine['id']] ?? [] as $item) {
            if ($item['id'] === $runId) {
                $run = $item;
            }
        }
        if ($run === null || $run['resin_ids'] === []) {
            return null; // the part's material is not linked to a resin: nothing a scan could match
        }
        $material = match ($kind) {
            'material', 'both' => self::otherResin($run['resin_ids']),
            'unknown' => 999999, // not in the resin list
            default => $run['resin_ids'][0],
        };
        if ($material === null) {
            return null;
        }
        $result = match ($kind) {
            'material', 'both' => 'wrong',
            'unknown' => 'unknown_resin',
            default => 'ok',
        };
        $partWrong = $kind === 'part' || $kind === 'both';
        $other = array_values(array_filter($parts, fn (array $p) => ScanService::normPart($p['code']) !== ScanService::normPart((string) $run['part_code'])));
        // a wrong part is still a REAL masterlist part (the user, 2026-11-23): another part registered for this machine, else one of another machine
        $partCode = $partWrong ? (string) ($other[0]['code'] ?? self::partOfOtherMachine((string) $machine['code'])) : PlannerService::sheetCode((string) $run['part_code'], null);
        if ($partCode === '') {
            return null;
        }
        $db = Database::connection();
        $db->prepare('INSERT INTO scan_logs (user_id, machine_id, plan_item_id, material_id, result, qr_code, date_scanned, shift, planned_ids, part_code, part_result, part_registered) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
            ->execute([$userId, $machine['id'], $runId, $material, $result, $qr = $material . '|25.00|V|' . self::labSack($runId, 0), $shift['date'], $shift['key'], implode(',', $run['resin_ids']), $partCode, $partWrong ? 'wrong' : 'ok']);

        $id = (int) $db->lastInsertId();
        self::afterScan($id, $machine, $qr, $result === 'ok');

        return $id;
    }

    /**
     * A registered masterlist part of the machine whose material links to a resin (so its scan can be checked), starting
     * at a different place for each machine; the first part when none links. null = no registered part.
     */
    private static function pickPart(array $parts, int $n): ?array
    {
        if ($parts === []) {
            return null;
        }
        static $look = null;
        $look ??= ScanService::resinLookups();
        $ids = array_column(array_slice(array_merge(array_slice($parts, $n % count($parts)), $parts), 0, 40), 'id');
        $stmt = Database::connection()->prepare('SELECT id, material FROM planner_masterlist WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $stmt->execute($ids);
        $material = array_column($stmt->fetchAll(), 'material', 'id');
        $codes = array_column($parts, 'code', 'id');
        foreach ($ids as $id) {
            if (ScanService::resolveResin(trim((string) ($material[$id] ?? '')), $look, $codes[$id] ?? null) !== []) {
                return current(array_filter($parts, fn (array $p) => $p['id'] === $id)) ?: null;
            }
        }

        return $parts[$n % count($parts)];
    }

    /** A masterlist part registered for ANOTHER machine (for "other part" when this machine has only one), or ''. */
    private static function partOfOtherMachine(string $machineCode): string
    {
        $parts = ScanService::partsTable();
        $approvals = str_replace('`molding_masterlist`', '`part_machine_approvals`', $parts);
        $stmt = Database::connection()->prepare("SELECT m.partcode FROM $approvals a JOIN $parts m ON m.id = a.masterlist_id WHERE a.machineno <> ? ORDER BY m.id LIMIT 1");
        $stmt->execute([$machineCode]);
        $code = $stmt->fetchColumn();

        return $code === false ? '' : PlannerService::sheetCode((string) $code, null);
    }

    /** A masterlist part registered for another machine but not this one, with no request yet (so Clear all never deletes a real one). @return array{id:int, code:string}|null */
    private static function unregisteredPart(array $machine): ?array
    {
        $parts = ScanService::partsTable();
        $approvals = str_replace('`molding_masterlist`', '`part_machine_approvals`', $parts);
        $stmt = Database::connection()->prepare("SELECT DISTINCT m.id, m.partcode FROM $approvals a JOIN $parts m ON m.id = a.masterlist_id WHERE a.machineno <> ? ORDER BY m.id LIMIT 200");
        $stmt->execute([$machine['code']]);
        $asked = Database::connection()->prepare('SELECT 1 FROM part_approvals WHERE machine_id = ? AND part_key = ?');
        foreach ($stmt->fetchAll() as $p) {
            if (ScanService::isApproved($machine['code'], (string) $p['partcode'])) {
                continue;
            }
            $asked->execute([$machine['id'], ScanService::normPart((string) $p['partcode'])]);
            if ($asked->fetchColumn() === false) {
                return ['id' => (int) $p['id'], 'code' => (string) $p['partcode']];
            }
        }

        return null;
    }

    /** A real resin id that is not one of the planned ones (for "other material"). */
    private static function otherResin(array $planned): ?int
    {
        $marks = implode(',', array_fill(0, count($planned), '?'));
        $stmt = Database::connection()->prepare('SELECT id FROM ' . ScanService::resinTable() . " WHERE id NOT IN ($marks) ORDER BY id LIMIT 1");
        $stmt->execute(array_values($planned));
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /** The Lab's extra tests (option C, the user 2026-11-24): one machine each, for what was added on 2026-11-24. */
    public const EXTRA = [
        'wrong_mold' => ['Wrong mold', 'A run planned with mold #3 and a scan with mold #2: Mold mismatch on the board and the alert.', 'Plan #3, scan #2'],
        'no_mold'    => ['No mold (0)', 'A run with no Mold # and a scan with mold 0: Same as plan, nothing shown for the mold.', 'Blank plan, scan 0'],
        'many_sacks' => ['Many sacks', 'A run with 5 good sacks: the Sacks row, the list in the modal, the Scanner straight to the material.', '5 sacks V V M V R'],
        'sack_types' => ['Sack types', 'A run with the good sacks you pick: how many Virgin, Mixed and Recycled (0 to 5 each), in that order: the badges and the modal list.', 'Pick how many V, M, R'],
        'over_max'   => ['Over produced', 'A run with a range Target below the boxes already packed on that machine: amber bar and chip (the alert is off since 2026-12-03).', 'Target below the boxes'],
        // the user, 2026-11-25: a real run on a machine with boxes packed this shift and no scan (box_scans is never written)
        'no_scan'    => ['No scan', 'A run with 1,200 test pcs packed (a Lab box, not in box_scans) and no scan: the "No material scanned" chip and alert (horn + voice; only on a machine with NO material loaded before).', 'Test box, no scan'],
        // 2026-12-01 (the user: "do what's best"): a 4M request for the Approvals table, and finding #1 of the Scanner test (a different sack counted in Sacks / kg)
        'not_registered' => ['Not registered (4M)', 'A run of a real part registered for ANOTHER machine: 4M, a request waiting in Settings → Approvals, "Waiting for approval" on the Plan, left out of the Excel. Clear all removes the request too.', 'Request in Approvals'],
        'not_loaded'     => ['Different sack', 'A run with 2 good sacks and 1 sack of another material (the Scanner said "Do not load this sack"): the Sacks row should count 2 sacks, 50 kg.', '2 good + 1 different'],
        // 2026-12-02 (the user's option B): the other tiles write their scans directly; this one goes through the real Scanner code
        'scanner'        => ['Scanner run-through', 'A test run, then 4 scans through the REAL Scanner code (ScanService::checkResin + the stock): a good sack, the same sack again, a sack of another material, a bad QR. Each line says PASS or FAIL. The 2 s wait is in the phone page, not tested here.', 'One click, fixed script'],
    ];

    /**
     * One extra test of the Lab on a machine with no plan in that shift (never a machine with a real run). Its rows are
     * listed like the other test data, so Clear removes them. @return array{ok:bool, text:string}
     */
    public static function extra(string $kind, array $shift, int $userId, array $sacks = []): array
    {
        $sacks = ['V' => self::sackCount($sacks['V'] ?? 1), 'M' => self::sackCount($sacks['M'] ?? 1), 'R' => self::sackCount($sacks['R'] ?? 1)]; // Sack types: how many of each (option B, the user 2026-11-25)
        $result = $kind === 'scanner' && !AppSettings::on('scanner_on') // nothing is made: it tests the Scanner, which is off (2026-12-04)
            ? ['ok' => false, 'text' => 'The Scanner is off (Settings → General), so the Scanner run-through was not run. Nothing was made.']
            : self::makeExtra($kind, $shift, $userId, $sacks);
        $out = array_merge([[$result['text'], $result['ok'] ? 'ok' : 'bad']], $result['lines'] ?? []); // lines: the Scanner run-through's steps
        if ($result['ok'] && isset(self::EXPECT[$kind])) {
            $out[] = self::EXPECT[$kind];
        }
        $data = self::load();
        self::addLog($data, 'lab run ' . ($kind === 'over_max' ? 'over-produced' : str_replace('_', '-', $kind)) . ' --shift "' . $shift['title'] . '"' . ($kind === 'sack_types' ? " --virgin {$sacks['V']} --mixed {$sacks['M']} --recycled {$sacks['R']}" : ''), $out);
        self::save($data);

        return $result;
    }

    /**
     * Tile Scanner run-through (the user, 2026-12-02, option B): 4 scans of the test run through the REAL Scanner code
     * (ScanService::checkResin, so the run pick, the box, the stock and "already" are the Scanner's own), each checked
     * against what the Scanner must answer. The scans and stock rows are listed, so Clear all removes them.
     * @return array{ok:bool, text:string, lines:list<array{0:string,1:string}>}
     */
    private static function scannerRun(int $runId, array $machine, array $shift, int $userId): array
    {
        $run = null;
        foreach (ScanService::plan($shift['date'], $shift['key'], false)[(int) $machine['id']] ?? [] as $item) {
            if ($item['id'] === $runId) {
                $run = $item;
            }
        }
        $good = $run['resin_ids'][0] ?? null;
        $other = $run === null ? null : self::otherResin($run['resin_ids']);
        if ($good === null || $other === null) {
            return ['ok' => false, 'text' => 'The test run on ' . $machine['code'] . ' has no material to scan.', 'lines' => []];
        }
        ScanService::$scanShift = $shift; // the Lab chip's shift, like a picked shift on the Scanner
        $sack = self::labSack($runId, 1);
        // [what, QR, the Scanner's answer it must give, the stock it must give]
        $steps = [
            ['good sack', "$good|25.00|V|$sack", 'ok', 'issued'],
            ['same sack again', "$good|25.00|V|$sack", 'duplicate', null], // refused, nothing saved (2026-12-02)
            ['sack of another material', "$other|25.00|V|" . self::labSack($runId, 2), 'wrong', null],
            ['bad QR', 'NOT A MATERIAL QR', 'invalid', null],
        ];
        $words = ['ok' => 'Same as plan', 'wrong' => 'Different from plan · Do not load', 'invalid' => 'Not a material QR', 'unknown_resin' => 'Unknown material', 'duplicate' => 'Sack already scanned · nothing saved'];
        $stockWords = ['issued' => 'stock BLEND_OUT 25 kg', 'already' => 'Already issued, no stock', 'failed' => 'stock NOT recorded'];
        $lines = [];
        $passed = 0;
        foreach ($steps as $i => [$what, $qr, $wantResult, $wantStock]) {
            $r = ScanService::checkResin($machine, $qr, $userId);
            if ($r === null || (!isset($r['scan_id']) && ($r['result'] ?? '') !== 'duplicate')) {
                $lines[] = [($i + 1) . " $what: no scan saved · FAIL", 'bad'];
                continue;
            }
            if (isset($r['scan_id'])) { // a refused duplicate saves nothing
                $data = self::load();
                $data['scan_logs'][] = $r['scan_id'];
                self::save($data);
            }
            $stock = $r['stock']['status'] ?? null;
            if ($stock === 'issued') {
                $stmt = Database::connection()->prepare('SELECT stock_tx_id FROM scan_logs WHERE id = ?');
                $stmt->execute([$r['scan_id']]);
                self::$stockMade[] = (int) $stmt->fetchColumn();
                self::save(self::load());
            }
            $pass = $r['result'] === $wantResult && $stock === $wantStock;
            $passed += (int) $pass;
            $lines[] = [($i + 1) . " $what: " . ($words[$r['result']] ?? $r['result']) . ($stock !== null ? ' · ' . ($stockWords[$stock] ?? $stock) : '') . ($pass ? ' · PASS' : ' · FAIL'), $pass ? ($wantResult === 'ok' ? 'ok' : 'warn') : 'bad'];
        }

        return ['ok' => $passed === count($steps), 'text' => "Scanner run-through on {$machine['code']} ({$machine['line']}): 1 run, " . count($steps) . " scans through the real Scanner, $passed of " . count($steps) . ' PASS.', 'lines' => $lines];
    }

    /** What each extra test should show on /board, the console's last line: [text, tone]. */
    private const EXPECT = [
        'wrong_mold' => ['expect on /board: Mold mismatch alert', 'bad'],
        'no_mold'    => ['expect on /board: Same as plan, no mold shown', 'ok'],
        'many_sacks' => ['expect on /board: Sacks row, every sack in the modal', ''],
        'sack_types' => ['expect on /board: the picked type badges, every sack in the modal', ''],
        'over_max'   => ['expect on /board: amber Total Produced bar (the Over produced alert is off since 2026-12-03)', 'warn'],
        'no_scan'    => ['expect on /board: No material scanned alert (amber, horn + voice) if the machine never had material', 'warn'],
        'not_registered' => ['expect: 1 waiting in Settings → Approvals; the run grayed on the Plan, not in the Excel', 'warn'],
        'not_loaded'     => ['expect on /board: Different from plan alert; Sacks 2 sacks · 50 kg (not 3 · 75)', 'bad'],
        'scanner'        => ['expect: Scanner History of that machine and Settings → Scan history show 3 scans (the same sack again is refused, nothing saved); Clear all gives the stock back', ''],
    ];

    /** A picked number of sacks of one type: 0 to 5. */
    private static function sackCount(mixed $n): int
    {
        return max(0, min(5, (int) $n));
    }

    /** @param array{V:int, M:int, R:int} $sacks how many sacks of each type (Sack types only) @return array{ok:bool, text:string} */
    private static function makeExtra(string $kind, array $shift, int $userId, array $sacks): array
    {
        if (!isset(self::EXTRA[$kind])) {
            return ['ok' => false, 'text' => 'Unknown test.'];
        }
        if ($kind === 'sack_types' && array_sum($sacks) === 0) {
            return ['ok' => false, 'text' => 'Pick at least one sack.'];
        }
        $boxes = $kind === 'over_max'; // needs boxes already packed this shift; no_scan makes its own test box (the user, 2026-11-25: no waiting)
        $free = $boxes ? self::machineWithBoxes($shift) : self::freeMachine($shift);
        if ($free === null) {
            return ['ok' => false, 'text' => $boxes ? 'No free machine has boxes packed in this shift (box_scans), so ' . self::EXTRA[$kind][0] . ' cannot be made. Try again once boxes are packed.' : 'No free machine with a registered part whose material is linked.'];
        }
        [$machine, $part, $pcs] = $free + [2 => 0];
        if ($kind === 'not_registered' && ($part = self::unregisteredPart($machine)) === null) {
            return ['ok' => false, 'text' => 'No part was found that is not registered for ' . $machine['code'] . ' and has no request yet.'];
        }
        $mold = ['wrong_mold' => '3', 'no_mold' => null][$kind] ?? '1';
        $target = $kind === 'over_max' ? max(1, intdiv($pcs - 1, 2)) . ' / ' . max(1, $pcs - 1) : '10 000 / CONT';
        $status = $kind === 'not_registered' ? null : 'continuous_running'; // null = 4M, like the planner leaving it
        if (PlannerService::addItem($shift['date'], $shift['key'], $machine, (string) $part['code'], $target, '25/50', $status, $mold, null) !== null) {
            return ['ok' => false, 'text' => 'The test run could not be added on ' . $machine['code'] . '.'];
        }
        $runId = self::madeRun($machine, $shift);
        if ($runId === null) {
            return ['ok' => false, 'text' => 'Could not be sure which run was made; nothing was listed.'];
        }
        $data = self::load();
        $data['plan_items'][] = $runId;
        $key = $shift['date'] . ' ' . $shift['key'];
        $data['shifts'][$key] ??= ['date' => $shift['date'], 'shift' => $shift['key'], 'lines' => [], 'runs' => 0];
        $data['shifts'][$key]['runs']++;
        if (!in_array($machine['line'], $data['shifts'][$key]['lines'], true)) {
            $data['shifts'][$key]['lines'][] = (string) $machine['line'];
        }
        if ($kind === 'no_scan') {
            $pcs = 1200;
            $data['boxes'][] = ['date' => $shift['date'], 'shift' => $shift['key'], 'machine' => strtoupper($machine['code']), 'part' => (string) ($part['partcode'] ?? $part['code']), 'pcs' => $pcs, 'at' => date('Y-m-d H:i:s')];
        }
        if ($kind === 'not_registered') { // addItem made the request; list its id so Clear all deletes it
            $stmt = Database::connection()->prepare('SELECT id FROM part_approvals WHERE machine_id = ? AND part_key = ?');
            $stmt->execute([$machine['id'], ScanService::normPart((string) $part['code'])]);
            if (($id = $stmt->fetchColumn()) !== false) {
                $data['part_approvals'][] = (int) $id;
            }
        }
        self::save($data);
        if ($kind === 'scanner') {
            return self::scannerRun($runId, $machine, $shift, $userId);
        }
        // the sacks of the test: [scanned mold, kg, type letter]
        $sacks = match ($kind) {
            'wrong_mold' => [['2', '25.00', 'V']],
            'no_mold'    => [['0', '25.00', 'V']],
            'many_sacks' => [['1', '25.00', 'V'], ['1', '25.00', 'V'], ['1', '19.40', 'M'], ['1', '25.00', 'V'], ['1', '10.00', 'R']],
            'sack_types' => array_merge(array_fill(0, $sacks['V'], ['1', '25.00', 'V']), array_fill(0, $sacks['M'], ['1', '19.40', 'M']), array_fill(0, $sacks['R'], ['1', '10.00', 'R'])), // Virgin, then Mixed, then Recycled
            'not_loaded' => [['1', '25.00', 'V'], ['1', '25.00', 'V'], ['1', '25.00', 'V', true]], // the last sack: another material
            default      => [], // over_max, no_scan and not_registered: no scan
        };
        $made = 0;
        foreach ($sacks as $n => [$scanMold, $kg, $type]) {
            if (($id = self::labScan($runId, $machine, $shift, $userId, $part, $mold, $scanMold, $kg, $type, $n + 1, $sacks[$n][3] ?? false)) !== null) {
                $data = self::load();
                $data['scan_logs'][] = $id;
                self::save($data);
                $made++;
            }
        }

        return ['ok' => true, 'text' => self::EXTRA[$kind][0] . ' made on ' . $machine['code'] . ' (' . $machine['line'] . '): 1 run' . ($made ? ", $made " . ($made === 1 ? 'scan' : 'scans') : '') . ($kind === 'over_max' ? ", Target $target against $pcs pcs packed" : '') . ($kind === 'no_scan' ? ", a test box of $pcs pcs, no scan" : '') . '.'];
    }

    /** A good test sack of a Lab run (the run's own material and part), with the given mold, kg and type. @return int|null scan id */
    private static function labScan(int $runId, array $machine, array $shift, int $userId, array $part, ?string $planMold, string $mold, string $kg, string $type, int $n, bool $different = false): ?int
    {
        $run = null;
        foreach (ScanService::plan($shift['date'], $shift['key'], false)[(int) $machine['id']] ?? [] as $item) {
            if ($item['id'] === $runId) {
                $run = $item;
            }
        }
        if ($run === null || $run['resin_ids'] === []) {
            return null;
        }
        $moldOk = ScanService::normMold($mold) === (ScanService::normMold($planMold) === '' ? '0' : ScanService::normMold($planMold));
        $material = $different ? self::otherResin($run['resin_ids']) : $run['resin_ids'][0]; // Different sack: a real resin not in the plan
        if ($material === null) {
            return null;
        }
        $db = Database::connection();
        $db->prepare('INSERT INTO scan_logs (user_id, machine_id, plan_item_id, material_id, result, qr_code, date_scanned, shift, planned_ids, part_code, part_result, mold, mold_result, part_registered) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
            ->execute([$userId, $machine['id'], $runId, $material, $different ? 'wrong' : 'ok', $qr = "$material|$kg|$type|" . self::labSack($runId, $n), $shift['date'], $shift['key'], implode(',', $run['resin_ids']), PlannerService::sheetCode((string) $part['code'], null), $moldOk ? 'ok' : 'wrong', $mold, $moldOk ? 'ok' : 'wrong']);

        $id = (int) $db->lastInsertId();
        self::afterScan($id, $machine, $qr, !$different);

        return $id;
    }

    /**
     * The SQL that leaves the Lab's own test runs out of "has a plan": a machine whose runs are all test runs may get one more
     * (the user, 2026-11-24: Over produced found no free machine once every machine had test data). Ids are ints from our own list.
     */
    private static function notTest(): string
    {
        $ids = array_map('intval', self::load()['plan_items']);

        return $ids === [] ? '' : ' AND p.id NOT IN (' . implode(',', $ids) . ')';
    }

    /** An active machine with NO real plan in the shift (no run, or only test runs; no run first) and a registered part whose material links to a resin. @return array{0:array,1:array}|null */
    private static function freeMachine(array $shift): ?array
    {
        $db = Database::connection();
        $stmt = $db->prepare('SELECT m.id, m.code, l.name AS line FROM ' . ScanService::machinesTable() . ' m JOIN production_lines l ON l.id = m.line_id WHERE m.is_active = 1 AND NOT EXISTS (SELECT 1 FROM plan_items p WHERE p.machine_id = m.id AND p.plan_date = ? AND p.shift = ?' . self::notTest() . ') ORDER BY EXISTS (SELECT 1 FROM plan_items q WHERE q.machine_id = m.id AND q.plan_date = ? AND q.shift = ?), l.id, m.sort_order, m.id');
        $stmt->execute([$shift['date'], $shift['key'], $shift['date'], $shift['key']]);
        $look = ScanService::resinLookups();
        $material = $db->prepare('SELECT material FROM planner_masterlist WHERE id = ?');
        foreach ($stmt->fetchAll() as $m) {
            $part = self::pickPart(array_values(array_filter(ScanService::approvedParts((string) $m['code']), fn (array $p) => $p['id'] > 0)), 0);
            if ($part === null) {
                continue;
            }
            $material->execute([$part['id']]);
            if (ScanService::resolveResin(trim((string) $material->fetchColumn()), $look, $part['code']) !== []) { // its sack can be checked
                return [['id' => (int) $m['id'], 'code' => (string) $m['code'], 'line' => (string) $m['line']], $part];
            }
        }

        return null;
    }

    /** A free machine (no plan in the shift) with boxes packed in it (box_scans) for a masterlist part: [machine, part, pieces]. */
    private static function machineWithBoxes(array $shift): ?array
    {
        $db = Database::connection();
        try {
            $stmt = $db->prepare('SELECT machine_id, partcode, SUM(quantity) AS pcs FROM ' . str_replace('`molding_masterlist`', '`box_scans`', ScanService::partsTable()) . ' WHERE shift_date = ? AND shift_type = ? GROUP BY machine_id, partcode HAVING pcs > 1 ORDER BY pcs DESC');
            $stmt->execute([$shift['date'], $shift['key']]);
        } catch (PDOException) {
            return null; // box_scans is not on this server
        }
        $machine = $db->prepare('SELECT m.id, m.code, l.name AS line FROM ' . ScanService::machinesTable() . ' m JOIN production_lines l ON l.id = m.line_id WHERE UPPER(m.code) = ? AND m.is_active = 1 AND NOT EXISTS (SELECT 1 FROM plan_items p WHERE p.machine_id = m.id AND p.plan_date = ? AND p.shift = ?' . self::notTest() . ')');
        $partStmt = $db->prepare('SELECT id, partcode FROM ' . ScanService::partsTable() . ' WHERE partcode = ? LIMIT 1');
        foreach ($stmt->fetchAll() as $b) {
            $machine->execute([strtoupper((string) $b['machine_id']), $shift['date'], $shift['key']]);
            $m = $machine->fetch();
            $partStmt->execute([(string) $b['partcode']]);
            $p = $partStmt->fetch();
            if ($m !== false && $p !== false && ScanService::isApproved((string) $m['code'], (string) $p['partcode'])) { // registered, or the board hides the run (bug 2026-11-24)
                return [['id' => (int) $m['id'], 'code' => (string) $m['code'], 'line' => (string) $m['line']], ['id' => (int) $p['id'], 'code' => (string) $p['partcode']], (int) $b['pcs']];
            }
        }

        return null;
    }

    /** Clears the test data: deletes exactly the ids in the list (scans first), then empties the list. @return array{runs:int, scans:int} */
    public static function clear(): array
    {
        $data = self::load();
        $db = Database::connection();
        $done = ['runs' => 0, 'scans' => 0, 'requests' => 0, 'stock' => 0];
        $done['stock'] = self::clearStock(array_values(array_unique(array_map('intval', $data['stock'])))); // before the scans that point at them
        foreach ([['scan_logs', 'scans'], ['plan_items', 'runs'], ['part_approvals', 'requests']] as [$table, $count]) {
            $ids = array_values(array_unique(array_map('intval', $data[$table])));
            foreach (array_chunk($ids, 500) as $chunk) {
                $stmt = $db->prepare("DELETE FROM $table WHERE id IN (" . implode(',', array_fill(0, count($chunk), '?')) . ')'); // $table is one of the two names above, never input
                $stmt->execute($chunk);
                $done[$count] += $stmt->rowCount();
            }
        }
        $data = ['plan_items' => [], 'scan_logs' => [], 'shifts' => [], 'log' => $data['log']];
        self::addLog($data, 'lab clear --all', [["{$done['runs']} test runs and {$done['scans']} test scans deleted" . ($done['requests'] ? ", {$done['requests']} test approval " . ($done['requests'] === 1 ? 'request' : 'requests') : '') . ($done['stock'] ? ", {$done['stock']} test stock " . ($done['stock'] === 1 ? 'row' : 'rows') . ' (kg given back)' : ''), 'ok'], ['real plans and scans untouched', '']]);
        self::save($data);

        return $done;
    }

    /**
     * Undoes the Lab's stock rows (2026-12-02): gives each row's kg back to the masterlist balance of its form, then deletes
     * the rows. Only rows that are a Lab load ("Loaded into machine" + a Lab sack number L......) are touched. @param list<int> $ids
     */
    private static function clearStock(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }
        $db = Database::connection();
        $table = fn (string $name) => str_replace('`masterlist`', "`$name`", ScanService::resinTable());
        $stmt = $db->prepare('SELECT id, resin_id, form, kg FROM ' . $table('stock_transactions') . ' WHERE id IN (' . implode(',', $ids) . ") AND note LIKE 'Loaded into machine%' AND sack_no LIKE 'L%'"); // ids are ints from our own list
        $stmt->execute();
        $columns = ['V' => 'virgin_kg', 'M' => 'mixed_kg', 'R' => 'recycled_kg'];
        $done = 0;
        $db->beginTransaction();
        try {
            foreach ($stmt->fetchAll() as $r) {
                $column = $columns[$r['form']] ?? null;
                if ($column !== null) {
                    $db->prepare('UPDATE ' . $table('masterlist') . " SET $column = $column + ? WHERE id = ?")->execute([$r['kg'], $r['resin_id']]); // $column comes from the list above
                }
                $db->prepare('DELETE FROM ' . $table('stock_transactions') . ' WHERE id = ?')->execute([$r['id']]);
                $done++;
            }
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            error_log('Lab clear: stock rows not undone: ' . $e->getMessage());

            return 0;
        }

        return $done;
    }

    /** One entry of the Lab console, newest last, the last 40 kept. @param list<array{0:string,1:string}> $lines [text, tone ok|bad|warn|''] */
    private static function addLog(array &$data, string $cmd, array $lines): void
    {
        $data['log'][] = ['at' => date('Y-m-d H:i:s'), 'cmd' => $cmd, 'lines' => $lines];
        $data['log'] = array_slice($data['log'], -40);
    }

    /** The Lab console, oldest first. @return list<array{at:string, cmd:string, lines:list<array{0:string,1:string}>}> */
    public static function log(): array
    {
        return self::load()['log'];
    }

    /** How many test rows are in the tables now: [runs, scans]. @return array{0:int,1:int} */
    public static function rows(): array
    {
        $data = self::load();

        return [count($data['plan_items']), count($data['scan_logs'])];
    }

    /** What test data exists, for the Settings tab and the banner, newest shift first. @return list<array{date:string, shift:string, lines:list<string>, runs:int}> */
    public static function summary(): array
    {
        $rows = array_values(self::load()['shifts']);
        usort($rows, fn (array $a, array $b) => strcmp($b['date'] . $b['shift'], $a['date'] . $a['shift']));

        return $rows;
    }

    /** The test data of one shift, or null. */
    public static function ofShift(array $shift): ?array
    {
        return self::load()['shifts'][$shift['date'] . ' ' . $shift['key']] ?? null;
    }

    /** Machine codes whose LAST scan in the shift is a test scan: their alerts on /board stay silent. @return list<string> */
    public static function silentMachines(array $shift): array
    {
        $test = array_map('intval', self::load()['scan_logs']);
        if ($test === [] || self::ofShift($shift) === null) {
            return [];
        }
        $stmt = Database::connection()->prepare('SELECT m.code, MAX(s.id) AS last FROM scan_logs s JOIN ' . ScanService::machinesTable() . ' m ON m.id = s.machine_id WHERE s.date_scanned = ? AND s.shift = ? GROUP BY m.code');
        $stmt->execute([$shift['date'], $shift['key']]);
        $set = array_flip($test);

        return array_values(array_map(fn (array $r) => (string) $r['code'], array_filter($stmt->fetchAll(), fn (array $r) => isset($set[(int) $r['last']]))));
    }

    /** "TEST DATA on Line 1, Line 2 · Day shift — not a real plan" for the banner of the shown shift, or null. */
    public static function bannerText(array $shift): ?string
    {
        $s = self::ofShift($shift);

        return $s === null ? null : 'TEST DATA on ' . implode(', ', $s['lines']) . ' · ' . ($s['shift'] === 'night' ? 'Night' : 'Day') . ' shift — not a real plan';
    }
}
