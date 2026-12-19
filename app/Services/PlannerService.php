<?php

declare(strict_types=1);

/** The planner's day: plan items per machine, and part search. The planner picks a part only; the resin follows from its material. */
final class PlannerService
{
    /** Every machine by line with its plan items for the date (see ScanService::plan). */
    public static function day(string $date, string $shift, bool $all = true): array
    {
        $plan = ScanService::plan($date, $shift, !$all, $all); // the Plan page shows every run (drafts too), the Excel only the approved, saved ones
        $waiting = PartApprovals::byMachine('pending');
        $rejected = PartApprovals::byMachine('rejected');
        $before = ScanService::ranBefore($date, $shift); // "Ran last shift" under Mats (the user, 2026-12-11)
        $plannedBefore = ScanService::plannedBefore($date, $shift); // ... or "Planned · did not run"
        $lines = [];
        $rows = Database::connection()->query('SELECT l.name AS line, m.id, m.code FROM ' . ScanService::machinesTable() . ' m JOIN production_lines l ON l.id = m.line_id WHERE m.is_active = 1 ORDER BY l.id, m.sort_order, m.id')->fetchAll();
        foreach ($rows as $row) {
            $items = array_map(fn (array $i) => [
                'id'        => $i['id'],
                'part_code' => $i['part_code'],
                'mold'      => $i['mold'], // the mold number ("#3"; column plan_items.mold, was set_no until migration 022)
                'part_name' => $i['part_name'],
                'material'  => $i['material'],
                'target'    => $i['target'],
                'kls'       => $i['kls'],
                'extra'     => self::extraOf($i['part_id']), // SHAFT / ELASTOMER of a code with two parts, else null
                'weights'   => $i['part_code'] === null ? null : self::weights((string) $i['part_code'], self::extraOf($i['part_id'])), // PW / RW / cavity by mold, for the Mats formula
                'resin'     => $i['resin'], // null: the material is not linked to a resin yet
                'status'    => $i['status'], // the key of the run's Excel status, or null
                'priority'  => $i['priority'], // 1 to 20, or null (the blue circle of the Excel)
                'critical'  => $i['critical'], // the red star: the CRITICAL status or the ★ Critical button (2026-11-25)
                'critical_flag' => $i['critical_flag'], // the button alone (plan_items.is_critical), for the edit form
                'circled'   => $i['circled'], // the Circle button (plan_items.is_circled, migration 038)
                'ran_before' => $i['part_code'] === null ? null : ($before[strtoupper($row['code'])][ScanService::normPart((string) $i['part_code'])]['pcs'] ?? null),
                'planned_before' => $i['part_code'] !== null && isset($plannedBefore[(int) $row['id']][ScanService::normPart((string) $i['part_code'])]),
                'draft'     => $i['draft'], // copied by Copy all, not on the Board until its line is saved (migration 042)
                // not registered for this machine: its status is always 4M (the user, 2026-11-19); null = no part
                'registered' => $i['part_code'] === null ? null : ScanService::isApproved($row['code'], (string) $i['part_code'], $i['mold']),
                // not registered: waiting for an admin (pending) or rejected; it is not on the Dashboard, the Scanner or the Excel
                'approval'  => $i['part_code'] === null ? null : (isset($rejected[$row['code']][ScanService::normPart((string) $i['part_code'])]) ? 'rejected' : (isset($waiting[$row['code']][ScanService::normPart((string) $i['part_code'])]) ? 'pending' : null)),
            ], $plan[(int) $row['id']] ?? []);
            $lines[$row['line']][] = ['code' => $row['code'], 'items' => $items];
        }

        $statuses = [];
        foreach (require __DIR__ . '/../Config/machine_statuses.php' as $key => $s) {
            $statuses[] = ['key' => $key] + $s;
        }

        return [
            'lines'    => array_map(fn (string $name, array $machines) => ['name' => $name, 'machines' => $machines], array_keys($lines), array_values($lines)),
            'statuses' => $statuses,
        ];
    }

    /**
     * The day's plan laid out like the planner's Excel sheet (input of PlanExcel): every line is a block of machine columns,
     * one column per run. Like the Excel, a run's status colors its NAME, CODE and MATERIAL cells; the machine code is
     * black on yellow for the machines in Config/yellow_machines.php. The Excel has 23 machine columns (C to Y); a longer line widens the sheet.
     */
    public static function printSheet(string $date, string $shift): array
    {
        $statuses = require __DIR__ . '/../Config/machine_statuses.php';
        $empty = ['name' => '', 'code' => '', 'material' => '', 'target' => '', 'kls' => '', 'color' => null];
        $lines = [];
        $cols = 23;
        $total = $running = $conversion = 0;
        // CONVERSION in the Excel = how many runs have one of these statuses (the user 2026-12-03; D.S. CONVERSION joined the count on 2026-12-09: "kasama yung DS and NS sa bilang")
        $converting = ['ds_conversion', 'ns_conversion', 'advance_conversion', 'ok_after_conversion_wait', 'ok_after_conversion'];
        $editors = PlannerActivity::forShift(['date' => $date, 'key' => $shift], 0)['editors']; // everyone who added / edited / removed a run of each line (PLANNED BY)
        $yellow = array_map('strtoupper', require __DIR__ . '/../Config/yellow_machines.php'); // black on yellow in the Excel
        foreach (self::day($date, $shift, false)['lines'] as $line) { // only the approved runs are printed
            $machines = [];
            $used = 0;
            foreach ($line['machines'] as $m) {
                $runs = array_map(fn (array $i) => [
                    'name'     => self::sheetName($i['part_name'], $i['mold']),
                    'code'     => self::sheetCode($i['part_code'], $i['mold']),
                    'material' => (string) $i['material'],
                    'target'   => self::sheetTarget($i['target']),
                    'kls'      => self::sheetKls($i['kls']),
                    'color'    => $i['status'] !== null ? $statuses[$i['status']]['color'] : null, // 4M fills its cells yellow like any status
                    'critical' => $i['critical'], // the CRITICAL status or the ★ Critical button (2026-11-25): the Excel's red star
                    'circled'  => $i['circled'], // a red ring around the run, like the planner's paper (2026-12-03)
                    'priority' => $i['priority'], // a blue numbered circle at TARGET / MATS, like Book1
                ], $m['items']) ?: [$empty];
                $total++;
                $running += array_filter($m['items'], fn (array $i) => $i['part_code'] !== null) ? 1 : 0; // a run with only a status (NO PRODUCTION) is not running
                $conversion += count(array_filter($m['items'], fn (array $i) => in_array($i['status'], $converting, true)));
                $machines[] = ['code' => $m['code'], 'yellow' => in_array(strtoupper($m['code']), $yellow, true), 'runs' => $runs];
                $used += count($runs);
            }
            $cols = max($cols, $used);
            $lines[] = ['number' => preg_match('/\d+/', $line['name'], $x) ? $x[0] : $line['name'], 'machines' => $machines, 'used' => $used, 'editors' => $editors[$line['name']] ?? []];
        }

        $legend = array_map(fn (string $key, array $s) => ['key' => $key] + $s, array_keys($statuses), array_values($statuses));

        return ['ymd' => $date, 'cols' => $cols, 'lines' => $lines, 'legend' => $legend, 'total' => $total, 'running' => $running, 'conversion' => $conversion,
            'test' => TestData::ofShift(Shift::of($date, $shift)) !== null]; // Settings -> Test data: the sheet is called "TEST 11.23"
    }

    /** "158090600" with mold 3 becomes "1580906-00 #3", the way the Excel writes a code. */
    public static function sheetCode(?string $code, ?string $set): string
    {
        if ($code === null) {
            return '';
        }
        $code = preg_match('/^\d{9}$/', $code) ? substr($code, 0, 7) . '-' . substr($code, 7) : $code;
        $set = ltrim(trim((string) $set), '#');

        return $set === '' ? $code : $code . ' #' . $set;
    }

    /**
     * "SPUR GEAR 16.5" with mold 2 becomes "SPUR GEAR 16.5 #2", like the NAME row of the Excel. A name that already ends
     * with a "#" number (some part names carry one) is left as it is.
     */
    public static function sheetName(?string $name, ?string $mold): string
    {
        $name = trim((string) $name);
        $mold = ltrim(trim((string) $mold), '#');

        return $name === '' || $mold === '' || preg_match('/#\s*\d+$/', $name) ? $name : $name . ' #' . $mold;
    }

    /** The same as formatTarget in planner-machine.js: "25000/cont" → "25 000 / CONT", "12000" → "12 000 PCS", so runs saved before print the same way. */
    private static function sheetTarget(?string $target): string
    {
        $t = preg_replace_callback('/\d{4,}/', fn (array $m) => preg_replace('/\B(?=(\d{3})+$)/', ' ', $m[0]), strtoupper((string) $target));

        $t = trim(preg_replace(['/\s*\/\s*/', '/\s+/'], [' / ', ' '], $t));

        return preg_replace('/^(\d[\d ]*\d|\d)\s*(?:PCS?)?$/', '$1 PCS', $t); // one number alone is a count of pieces: "12 000 PCS"
    }

    /** The same as formatKls in planner-machine.js: "15" → "15 KGS", "65/135" → "65 KGS / 135 KGS"; other text in capitals. */
    private static function sheetKls(?string $kls): string
    {
        $parts = array_filter(array_map('trim', explode('/', strtoupper((string) $kls))), 'strlen');

        return implode(' / ', array_map(fn (string $p) => preg_replace(['/^(\d+(?:[.,]\d+)?)\s*(?:KGS?|KLS)?$/', '/\s+/'], ['$1 KGS', ' '], $p), $parts));
    }

    /** Sets (or, with null, clears) the status of one run (plan item). @return string|null an error code */
    public static function setItemStatus(int $itemId, ?string $key): ?string
    {
        $known = require __DIR__ . '/../Config/machine_statuses.php';
        if ($key !== null && !isset($known[$key])) {
            return 'unknown_status';
        }
        Database::connection()->prepare('UPDATE plan_items SET status = ?, status_name = ? WHERE id = ?')
            ->execute([$key, $key === null ? null : $known[$key]['name'], $itemId]);

        return null;
    }

    /**
     * Parts matching a code or name (an empty search lists the first ones, for the dropdown). resin is the resin the scan will accept for the part's material, or null when
     * the material is not linked to a resin yet.
     * @return list<array>
     */
    public static function searchParts(string $q, string $machineCode = ''): array
    {
        $q = trim(preg_replace('/\s*#.*$/', '', $q)); // the Excel code carries a set number: "1580906-00 #3"
        $want = mb_strtolower(str_replace('-', '', $q)); // dashes ignored: 158090600 finds 1580906-00
        // The parts REGISTERED for the machine come first; the others are still listed, flagged (option A, the user,
        // 2026-11-19). Registered = production_monitoring.part_machine_approvals or approved in Settings -> Approvals.
        $registered = $machineCode === '' ? [] : array_flip(array_map(fn (array $p) => ScanService::normPart($p['code']), ScanService::approvedParts($machineCode)));
        $found = [];
        foreach (self::parts() as $key => $p) {
            $hit = fn (string $name) => $want === '' || str_contains(mb_strtolower(str_replace('-', '', $p['code'] . ' ' . $name)), $want);
            if ($p['variants'] ? array_filter($p['variants'], fn (array $v) => $hit($v['name'])) !== [] : $hit($p['name'])) {
                // a code with two parts (SHAFT / ELASTOMER) is one entry for each, never mixed (the user, 2026-12-09)
                foreach ($p['variants'] ?: [null] as $v) {
                    if ($v !== null && !$hit($v['name'])) {
                        continue; // searching ELASTOMER lists only the ELASTOMER part of a code with two
                    }
                    $found[] = [
                        'id'       => $v['id'] ?? $p['id'],
                        'code'     => $p['code'],
                        'name'     => $v['name'] ?? $p['name'],
                        'extra'    => $v['extra'] ?? null,
                        'material' => $v['material'] ?? $p['material'],
                        'resin'    => ($v['material'] ?? $p['material']) === '' ? null : ($v['material'] ?? $p['material']),
                        'registered' => $machineCode === '' ? null : isset($registered[$key]),
                        'weights'  => self::weights($p['code'], $v['extra'] ?? null),
                        'molds'    => self::moldList($v['molds'] ?? $p['molds'], $machineCode, $p['code']), // the Mold # dropdown (2026-12-14)
                    ];
                }
            }
        }
        usort($found, fn (array $a, array $b) => [!$a['registered'], $a['code']] <=> [!$b['registered'], $b['code']]);

        return array_slice($found, 0, 50);
    }

    /** The Mold # dropdown of a picked part: its Masterlist molds (0 = no mold, left out), cavity, and whether this machine lists it. */
    private static function moldList(array $molds, string $machineCode, string $code): array
    {
        ksort($molds);
        $out = [];
        foreach ($molds as $mold => [, , $cavity]) {
            if ($mold > 0) {
                $out[] = ['mold' => $mold, 'cavity' => $cavity, 'registered' => $machineCode === '' ? null : ScanService::isApproved($machineCode, $code, (string) $mold)];
            }
        }

        return $out;
    }

    /**
     * The parts the Plan picks from (the user, 2026-12-01): molding_resin.part_resins (part code -> resin id) and the
     * material name from molding_resin.masterlist; Code and Part Name from planner_masterlist (the same 574 parts). Not
     * production_monitoring.molding_masterlist any more. part key => [id = its planner_masterlist row (part_resins has no id;
     * 0 when the part has no row there), code, name, material].
     * @return array<string,array{id:int,code:string,name:string,material:string}>
     */
    private static function parts(): array
    {
        static $parts = null;
        if ($parts !== null) {
            return $parts;
        }
        $db = Database::connection();
        $look = ScanService::resinLookups();
        $names = $variants = [];
        try {
            foreach ($db->query('SELECT id, part_key, part_code, part_name, mold, extra, material, cavity FROM planner_masterlist ORDER BY mold, id') as $r) {
                $name = trim((string) preg_replace(['/\s*#\s*\d+\b/', '/\s+/'], ['', ' '], (string) $r['part_name'])); // "PGU LEFT B S15 #2" -> "PGU LEFT B S15", also mid-name: the Mold # is its own column (the user, 2026-12-01)
                $names[$r['part_key']] ??= [(string) $r['part_code'], $name, (int) $r['id'], []];
                $names[$r['part_key']][3][(int) $r['mold']] ??= [$name, (int) $r['id'], (int) $r['cavity'] ?: null];
                $v = &$variants[$r['part_key']][(string) $r['extra']];
                $v ??= ['extra' => (string) $r['extra'], 'name' => $name, 'id' => (int) $r['id'], 'material' => trim((string) $r['material']), 'molds' => []];
                $v['molds'][(int) $r['mold']] ??= [$name, (int) $r['id'], (int) $r['cavity'] ?: null];
                unset($v);
            }
        } catch (PDOException) {
            // no planner_masterlist (migration 027): codes as part_resins keeps them, no names
        }
        $parts = [];
        foreach ($db->query('SELECT partcode, resin_id FROM ' . str_replace('`masterlist`', '`part_resins`', ScanService::resinTable())) as $r) {
            $key = ScanService::normPart((string) $r['partcode']);
            $parts[$key] ??= ['id' => $names[$key][2] ?? 0, 'code' => $names[$key][0] ?? self::sheetCode((string) $r['partcode'], null), 'name' => $names[$key][1] ?? '', 'molds' => $names[$key][3] ?? [], 'variants' => count($variants[$key] ?? []) > 1 ? $variants[$key] : [], 'material' => []];
            $parts[$key]['material'][] = $look['byId'][(int) $r['resin_id']] ?? '';
        }
        foreach ($parts as &$p) {
            $p['material'] = implode(' / ', array_filter(array_unique($p['material']))); // 3 parts take two materials
        }
        unset($p);

        return $parts;
    }

    /**
     * PW, RW and cavity of each mold of a part (planner_masterlist, edited on Plan -> Masterlist; part_weights.php before migration 027). The
     * Plan uses them in the planner's Mats formula (the user's note, 2026-11-27):
     * (PW + RW / cavity) / 1000 kg per piece, + 10% allowance, x Target, + 2 kg tolerance (planner-machine.js autoMats).
     * null = the part has no weights: Mats is typed by hand.
     * @return array<int,array{pw:float,rw:float,cavity:int}>|null mold => weights
     */
    public static function weights(string $partCode, ?string $extra = null): ?array
    {
        if ($extra !== null && ($byExtra = Masterlist::weights(true)) !== null) { // a part with SHAFT / ELASTOMER versions: the weights of that version only
            $molds = $byExtra[ScanService::normPart($partCode)][$extra] ?? null;

            return $molds === null ? null : array_map(fn (array $w) => ['pw' => $w[1], 'rw' => $w[2], 'cavity' => $w[0]], $molds);
        }
        static $all = null;
        // Plan -> Masterlist (migration 027, 2026-12-01); the old Excel copy only until that table exists
        $all ??= Masterlist::weights() ?? require __DIR__ . '/../Config/part_weights.php';
        $molds = $all[ScanService::normPart($partCode)] ?? null;

        return $molds === null ? null : array_map(fn (array $w) => ['pw' => $w[1], 'rw' => $w[2], 'cavity' => $w[0]], $molds);
    }

    /**
     * Copy all (the user, 2026-12-07; any of the 2 shifts before, option A 2026-12-08): the runs of shift $from are added to
     * shift $to through addItem (same checks, last in each machine's order) as drafts; the planner then edits them. A run
     * $to already has (markThere) is skipped, so a second press adds nothing.
     * @param array{date:string,key:string} $from
     * @param array{date:string,key:string} $to
     * @return array{copied:int,failed:list<string>,machines:list<int>} failed = machine codes of runs that could not be added
     */
    public static function copyShift(array $from, array $to, ?string $onlyLine = null): array
    {
        $night = []; // the runs $to already has, per machine code
        foreach (self::day($to['date'], $to['key'])['lines'] as $line) {
            foreach ($line['machines'] as $m) {
                $night[$m['code']] = $m['items'];
            }
        }
        $done = ['copied' => 0, 'failed' => [], 'machines' => []];
        $draft = Database::connection()->prepare('UPDATE plan_items SET is_draft = 1 WHERE id = ?');
        foreach (self::day($from['date'], $from['key'])['lines'] as $line) {
            if ($onlyLine !== null && $line['name'] !== $onlyLine) {
                continue; // Copy Line N: the other lines stay as they are
            }
            foreach ($line['machines'] as $m) {
                $machine = $m['items'] === [] ? null : ScanService::findMachine($m['code']);
                foreach (self::markThere($m['items'], $night[$m['code']] ?? []) as $i) {
                    if ($i['there']) {
                        continue;
                    }
                    if ($machine === null || self::addItem($to['date'], $to['key'], $machine, $i['part_code'], $i['target'], $i['kls'], $i['status'], $i['mold'], $i['priority'], (bool) $i['critical_flag'], (bool) $i['circled'], $i['extra']) !== null) {
                        $done['failed'][] = $m['code'];
                        continue;
                    }
                    $draft->execute([self::$lastRunId]); // not on the Board until its line is saved (option B, 2026-12-07)
                    $done['copied']++;
                    $done['machines'][(int) $machine['id']] = (int) $machine['id'];
                }
            }
        }
        $done['machines'] = array_values($done['machines']);

        return $done;
    }

    /**
     * Remembers that shift $to was copied from $from (Copy / Copy Line N), so a run added to $from later follows (followCopies).
     * shortcut: a missing table (migration 052 not run yet) is ignored, so Copy still works; the runs just do not follow.
     */
    public static function linkCopy(array $from, array $to, ?string $onlyLine): void
    {
        try {
            Database::connection()->prepare('INSERT IGNORE INTO plan_copy_links (source_date, source_shift, target_date, target_shift, line_name) VALUES (?, ?, ?, ?, ?)')
                ->execute([$from['date'], $from['key'], $to['date'], $to['key'], $onlyLine ?? '']);
        } catch (PDOException) {
        }
    }

    /**
     * A run just added by hand to shift $from also goes to every shift copied from it (plan_copy_links), DIRECTLY (a saved run, not a draft) on the same
     * machine, on the Board and the Excel at once (the user 2026-12-19, option B; first drafts, then "dapat direct na").
     * Skipped: a copy whose shift has ended, a copy of another line only, a run the copy already has (same part + mold, counted
     * like markThere). Not chained: the copies of a copy do not follow. Only new runs; an edit or a removal does not follow.
     * @return list<array{date:string,key:string}> the shifts the run was added to
     */
    public static function followCopies(array $from, array $machine, ?string $partCode, ?string $target, ?string $kls, ?string $status, ?string $mold, ?int $priority, bool $critical, bool $circled, ?string $extra): array
    {
        try {
            $stmt = Database::connection()->prepare('SELECT target_date, target_shift, line_name FROM plan_copy_links WHERE source_date = ? AND source_shift = ?');
            $stmt->execute([$from['date'], $from['key']]);
            $links = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return []; // migration 052 not run yet
        }
        if ($links === []) {
            return [];
        }
        $key = fn (?string $code, ?string $m, ?string $st) => $code === null ? 'status ' . $st : ScanService::normPart($code) . ' ' . (int) ltrim(trim((string) $m), '#');
        $mine = $key($partCode, $mold, $status);
        $find = function (array $shift) use ($machine): array { // [line name, the runs on this machine in $shift]
            foreach (self::day($shift['date'], $shift['key'])['lines'] as $line) {
                foreach ($line['machines'] as $m) {
                    if ($m['code'] === $machine['code']) {
                        return [$line['name'], $m['items']];
                    }
                }
            }

            return ['', []];
        };
        $count = fn (array $items) => count(array_filter($items, fn (array $i) => $key($i['part_code'], $i['mold'], $i['status']) === $mine));
        [$lineName, $src] = $find($from);
        $cur = Shift::current();
        $done = [];
        foreach ($links as $l) {
            $to = Shift::of((string) $l['target_date'], (string) $l['target_shift']);
            if ($to['date'] . ' ' . $to['key'] < $cur['date'] . ' ' . $cur['key'] || ($l['line_name'] !== '' && $l['line_name'] !== $lineName)) {
                continue; // ended = read only; or the copy was of another line
            }
            if ($count($find($to)[1]) >= $count($src)) {
                continue; // the copy already has it
            }
            $keep = self::$lastRunId;
            if (self::addItem($to['date'], $to['key'], $machine, $partCode, $target, $kls, $status, $mold, $priority, $critical, $circled, $extra) === null) {
                $done[] = $to;
            }
            self::$lastRunId = $keep;
        }

        return $done;
    }
    /** The newest shift before $shift with a saved plan (what "Pick a date" of the Copy menu starts on); null = none. */
    public static function lastPlanned(array $shift): ?array
    {
        $stmt = Database::connection()->prepare("SELECT plan_date, shift FROM plan_items WHERE is_draft = 0 AND (plan_date < ? OR (plan_date = ? AND shift < ?)) ORDER BY plan_date DESC, shift DESC LIMIT 1"); // 'day' sorts before 'night'
        $stmt->execute([$shift['date'], $shift['date'], $shift['key']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : Shift::of((string) $row['plan_date'], (string) $row['shift']);
    }

    /**
     * Save Line N / Save all (option B, 2026-12-07): the shift's draft runs of one line (null = every line) go on the Board.
     * $cancel (Cancel Line N, the user 2026-12-09): they are deleted instead; they were never on the Board.
     * @return list<int> the machine ids saved or cancelled (a save counts as an edit of its line)
     */
    public static function saveDrafts(string $date, string $shift, ?string $line, bool $cancel = false): array
    {
        $db = Database::connection();
        $sql = 'SELECT DISTINCT p.machine_id FROM plan_items p JOIN ' . ScanService::machinesTable() . ' m ON m.id = p.machine_id JOIN production_lines l ON l.id = m.line_id
                WHERE p.plan_date = ? AND p.shift = ? AND p.is_draft = 1' . ($line === null ? '' : ' AND l.name = ?');
        $stmt = $db->prepare($sql);
        $stmt->execute($line === null ? [$date, $shift] : [$date, $shift, $line]);
        $machines = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if ($machines !== []) {
            $db->prepare(($cancel ? 'DELETE FROM plan_items' : 'UPDATE plan_items SET is_draft = 0') . ' WHERE plan_date = ? AND shift = ? AND is_draft = 1 AND machine_id IN (' . implode(',', $machines) . ')')
                ->execute([$date, $shift]); // ids from the query above, ints only
        }

        return $machines;
    }

    /** Marks each Day run 'there' when the Night already has it (same part + mold; a status-only run: same status). Counted, so a part planned twice is copied twice. */
    public static function markThere(array $from, array $to): array
    {
        $key = fn (array $i) => $i['part_code'] === null ? 'status ' . $i['status'] : ScanService::normPart((string) $i['part_code']) . ' ' . (int) ltrim(trim((string) $i['mold']), '#');
        $have = array_count_values(array_map($key, $to));

        return array_map(function (array $i) use ($key, &$have) {
            $k = $key($i);
            $i['there'] = ($have[$k] ?? 0) > 0;
            if ($i['there']) {
                $have[$k]--;
            }

            return $i;
        }, $from);
    }

    /** The id of the run addItem saved last in this request (TestData::madeRun). */
    public static ?int $lastRunId = null;

    /** @return string|null an error code, or null when saved */
    /** @param string|null $partCode a part of self::parts() (molding_resin.part_resins); null = a status-only run */
    public static function addItem(string $date, string $shift, array $machine, ?string $partCode, ?string $target, ?string $kls, ?string $status, ?string $mold = null, ?int $priority = null, bool $critical = false, bool $circled = false, ?string $extra = null): ?string
    {
        $known = require __DIR__ . '/../Config/machine_statuses.php';
        if ($status !== null && !isset($known[$status])) {
            return 'unknown_status';
        }
        $db = Database::connection();
        $part = ['partcode' => null, 'partname' => null, 'material' => null];
        $partId = null;
        if ($partCode !== null) {
            $p = self::parts()[ScanService::normPart($partCode)] ?? null;
            if ($p === null) {
                return 'unknown_part';
            }
            $v = $p['variants'][(string) $extra] ?? null; // SHAFT / ELASTOMER of one code: its own name, material and masterlist row
            if ($p['variants'] && $v === null) {
                return 'unknown_part'; // two parts on this code: which one must be said
            }
            $molds = $v['molds'] ?? $p['molds'];
            $partId = ($molds[(int) ltrim((string) $mold, '#')] ?? [1 => $v['id'] ?? $p['id']])[1]; // the picked mold's planner_masterlist row; the run's version is read back from it (extraOf)
            $part = ['partcode' => $p['code'], 'partname' => self::nameWithMold($v['name'] ?? $p['name'], $mold), 'material' => $v['material'] ?? $p['material']];
            if (!ScanService::isApproved($machine['code'], (string) $part['partcode'], $mold)) {
                $status ??= 'four_m'; // not registered for this machine: 4M unless the planner picked another status (the user, 2026-11-26)
            }
        }
        if ($status === null) { // every run needs a status (the user, 2026-11-19); a run without a part is a status only (NO PRODUCTION)
            return 'no_status';
        }

        // The same part may be added again (one run after another, with its own target), so there is no unique key.
        // part_code, part_name and material are what the run shows: ScanService::plan reads them from here (2026-12-01).
        $stmt = $db->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM plan_items WHERE machine_id = ? AND plan_date = ? AND shift = ?');
        $stmt->execute([$machine['id'], $date, $shift]);
        $last = (int) $stmt->fetchColumn();
        $db->prepare('INSERT INTO plan_items (plan_date, shift, machine_id, machine_code, part_id, part_code, mold, part_name, material, target, kls, status, status_name, priority, is_critical, is_circled, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$date, $shift, $machine['id'], $machine['code'], $partId, $part['partcode'], $partId === null ? null : $mold, $part['partname'] === null ? null : trim((string) $part['partname']), $part['material'] === null ? null : trim((string) $part['material']), $target, $kls, $status, $status === null ? null : $known[$status]['name'], self::priority($priority), (int) $critical, (int) $circled, $last + 1]); // last of the machine's runs (sort_order, migration 036)
        self::$lastRunId = (int) $db->lastInsertId(); // read before requestApproval inserts its own row (the Lab's madeRun, 2026-12-02)

        if ($partId !== null && !ScanService::isApproved($machine['code'], (string) $part['partcode'], $mold)) {
            // not registered for the machine: an admin approves it in Settings -> Approvals before it reaches the Dashboard
            ScanService::requestApproval($machine, (string) $part['partcode'], (int) (Auth::user()['id'] ?? 0), $mold);
        }

        return null;
    }

    /** Changes what the planner types for a run: set number, target, mats and status (the part stays; to change it, remove the run and add it again). @return string|null an error code */
    public static function updateItem(int $id, ?string $mold, ?string $target, ?string $kls, ?string $status, ?int $priority = null, bool $critical = false, bool $circled = false): ?string
    {
        $known = require __DIR__ . '/../Config/machine_statuses.php';
        if ($status !== null && !isset($known[$status])) {
            return 'unknown_status';
        }
        $stmt = Database::connection()->prepare('SELECT machine_code, part_code, part_id FROM plan_items WHERE id = ?');
        $stmt->execute([$id]);
        $run = $stmt->fetch();
        if ($run && $run['part_code'] !== null && !ScanService::isApproved((string) $run['machine_code'], (string) $run['part_code'], $mold)) {
            // not registered for the machine: the status is the planner's (4M is only the default, 2026-11-26); it is sent
            // for approval if it was not yet (a run planned before this rule)
            $machine = ScanService::findMachine((string) $run['machine_code']);
            if ($machine !== null) {
                ScanService::requestApproval($machine, (string) $run['part_code'], (int) (Auth::user()['id'] ?? 0), $mold);
            }
        }
        if ($status === null) {
            return 'no_status'; // required (the user, 2026-11-19)
        }
        // the name follows the Mold # ("PGU LEFT B S15 #2"); a part not in the list keeps its name
        $part = $run && $run['part_code'] !== null ? (self::parts()[ScanService::normPart((string) $run['part_code'])] ?? null) : null;
        $base = $part === null ? null : ($part['variants'][(string) self::extraOf($run['part_id'] === null ? null : (int) $run['part_id'])]['name'] ?? $part['name']);
        $name = $base === null ? null : self::nameWithMold($base, $mold);
        Database::connection()->prepare('UPDATE plan_items SET mold = IF(part_id IS NULL, NULL, ?), part_name = COALESCE(?, part_name), target = ?, kls = ?, status = ?, status_name = ?, priority = ?, is_critical = ?, is_circled = ? WHERE id = ?')
            ->execute([$mold, $name, $target, $kls, $status, $status === null ? null : $known[$status]['name'], self::priority($priority), (int) $critical, (int) $circled, $id]);

        return null;
    }

    /** The run's Part Name: the masterlist name (its own "#N" dropped) + " #" + the Mold # typed; no mold (empty or 0) = the name alone (the user, 2026-12-01). */
    private static function nameWithMold(string $name, ?string $mold): string
    {
        $n = (int) ltrim(trim((string) $mold), '#');

        return $n > 0 && $name !== '' ? "$name #$n" : $name;
    }

    /** The version (extra) of a run whose code has two parts, from the masterlist row its part_id points to; null = one part per code. */
    public static function extraOf(?int $partId): ?string
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            foreach (self::parts() as $part) {
                foreach ($part['variants'] as $v) {
                    foreach ($v['molds'] as [, $id]) {
                        $map[$id] = $v['extra'];
                    }
                    $map[$v['id']] = $v['extra'];
                }
            }
        }

        return $partId === null ? null : ($map[$partId] ?? null);
    }

    /** A run's priority, 1 to 20 (the user, 2026-11-20; 1 to 7 until 2026-12-09; optional): anything else is none. */
    private static function priority(?int $p): ?int
    {
        return $p !== null && $p >= 1 && $p <= 20 ? $p : null;
    }

    public static function removeItem(int $id): void
    {
        Database::connection()->prepare('DELETE FROM plan_items WHERE id = ?')->execute([$id]);
    }

    /**
     * The order of one machine's runs, dragged on the Plan page (the user, 2026-12-02): $ids in the new order, 1 first.
     * Every id must be a run of the same machine, date and shift, and every run of it must be there. @return bool saved
     */
    public static function reorderItems(array $ids): bool
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return false;
        }
        $db = Database::connection();
        $stmt = $db->prepare('SELECT machine_id, plan_date, shift FROM plan_items WHERE id = ?');
        $stmt->execute([$ids[0]]);
        $run = $stmt->fetch();
        if ($run === false) {
            return false;
        }
        $stmt = $db->prepare('SELECT id FROM plan_items WHERE machine_id = ? AND plan_date = ? AND shift = ?');
        $stmt->execute([$run['machine_id'], $run['plan_date'], $run['shift']]);
        $all = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        sort($all);
        $given = $ids;
        sort($given);
        if ($all !== $given) {
            return false; // a run of another machine, or a run missing (someone added or removed one meanwhile)
        }
        $update = $db->prepare('UPDATE plan_items SET sort_order = ? WHERE id = ?');
        foreach ($ids as $i => $id) {
            $update->execute([$i + 1, $id]);
        }

        return true;
    }

    public const MAX_NOTES = 20;

    /**
     * The shift's notes (the yellow "FOR PACKING ..." boxes of the Excel), shared by every planner (plan_notes,
     * database/migrations/013_plan_notes.sql). line = the line number the note sits beside, or null when not placed.
     * @return list<array{id:int,text:string,line:?int,by:string,at:string}>
     */
    public static function notes(string $date, string $shift): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT n.id, n.text, n.line, COALESCE(u.full_name, '') AS `by`, DATE_FORMAT(n.updated_at, '%H:%i') AS `at`
             FROM plan_notes n LEFT JOIN users u ON u.id = n.updated_by
             WHERE n.plan_date = ? AND n.shift = ? ORDER BY n.id"
        );
        $stmt->execute([$date, $shift]);

        return array_map(fn (array $n) => ['id' => (int) $n['id'], 'text' => $n['text'], 'line' => $n['line'] === null ? null : (int) $n['line']] + $n, $stmt->fetchAll());
    }

    /**
     * Adds a note ($id null) or changes one of this shift. The last save wins when two planners edit the same note.
     * @return array{0:?int,1:?string} [the note's id, an error code]
     */
    public static function saveNote(string $date, string $shift, ?int $id, string $text, ?int $line, int $userId): array
    {
        $db = Database::connection();
        if ($id === null) {
            $count = $db->prepare('SELECT COUNT(*) FROM plan_notes WHERE plan_date = ? AND shift = ?');
            $count->execute([$date, $shift]);
            if ((int) $count->fetchColumn() >= self::MAX_NOTES) {
                return [null, 'too_many'];
            }
            $db->prepare('INSERT INTO plan_notes (plan_date, shift, line, text, updated_by) VALUES (?, ?, ?, ?, ?)')
                ->execute([$date, $shift, $line, $text, $userId]);

            return [(int) $db->lastInsertId(), null];
        }
        $stmt = $db->prepare('UPDATE plan_notes SET line = ?, text = ?, updated_by = ? WHERE id = ? AND plan_date = ? AND shift = ?');
        $stmt->execute([$line, $text, $userId, $id, $date, $shift]);
        if ($stmt->rowCount() === 0) { // gone (another planner removed it) or unchanged; tell which
            $check = $db->prepare('SELECT 1 FROM plan_notes WHERE id = ? AND plan_date = ? AND shift = ?');
            $check->execute([$id, $date, $shift]);
            if ($check->fetchColumn() === false) {
                return [null, 'not_found'];
            }
        }

        return [$id, null];
    }

    public static function removeNote(string $date, string $shift, int $id): void
    {
        Database::connection()->prepare('DELETE FROM plan_notes WHERE id = ? AND plan_date = ? AND shift = ?')->execute([$id, $date, $shift]);
    }
}
