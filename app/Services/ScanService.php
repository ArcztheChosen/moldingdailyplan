<?php

declare(strict_types=1);

/** Machine lookup, today's planned materials, and the resin check with its log. */
final class ScanService
{
    public const HISTORY_PAGE = 50;

    /** The shift the Scanner scans for: null = the shift running now; a past one picked on the Scanner (the user, 2026-11-19). */
    public static ?array $scanShift = null;

    /** The three result groups of Scan history (option A, 2026-11-19), in the board's words. */
    public const HISTORY_GROUPS = [
        'same'      => "s.result = 'ok' AND (s.part_result IS NULL OR s.part_result = 'ok') AND (s.mold_result IS NULL OR s.mold_result = 'ok')",
        'notsame'   => "(s.result IN ('wrong', 'unknown_resin') OR (s.result = 'ok' AND (s.part_result = 'wrong' OR s.mold_result = 'wrong')))", // a Mold mismatch too (2026-12-02)
        'unchecked' => "s.result IN ('no_plan', 'invalid')",
    ];

    /**
     * Settings -> Scan history (SELECT only): the scans of the filters, newest first, one page; plus the count of each
     * result group for the chips. Filters: date, shift, group (same | notsame | unchecked) and q, a search on the
     * machine code, the typed part code or the user's name.
     * @return array{0:list<array>,1:int,2:array<string,int>}
     */
    public static function history(array $f, int $page): array
    {
        $where = [];
        $args = [];
        foreach (['date' => 's.date_scanned', 'shift' => 's.shift'] as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "$column = ?";
                $args[] = $f[$key];
            }
        }
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(m.code LIKE ? OR s.part_code LIKE ? OR u.full_name LIKE ?)';
            array_push($args, $like, $like, $like);
        }
        $from = ' FROM scan_logs s JOIN ' . self::machinesTable() . ' m ON m.id = s.machine_id JOIN users u ON u.id = s.user_id';
        $base = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $db = Database::connection();
        // the chips count every group with the other filters
        $sums = implode(', ', array_map(fn (string $g, string $sql) => "SUM($sql) AS $g", array_keys(self::HISTORY_GROUPS), self::HISTORY_GROUPS));
        $stmt = $db->prepare("SELECT COUNT(*) AS everything, $sums" . $from . $base);
        $stmt->execute($args);
        $counts = array_map('intval', $stmt->fetch() ?: []);
        $group = self::HISTORY_GROUPS[$f['group'] ?? ''] ?? null;
        $cond = $group === null ? $base : ($base === '' ? " WHERE $group" : "$base AND $group");
        $stmt = $db->prepare(
            'SELECT s.*, m.code AS machine, u.full_name AS user, r.partcode AS resin'
            . $from . ' LEFT JOIN ' . self::resinTable() . ' r ON r.id = s.material_id' . $cond
            . ' ORDER BY s.id DESC LIMIT ' . self::HISTORY_PAGE . ' OFFSET ' . (max(1, $page) - 1) * self::HISTORY_PAGE
        );
        $stmt->execute($args);
        $total = $group === null ? ($counts['everything'] ?? 0) : ($counts[$f['group']] ?? 0);

        return [$stmt->fetchAll(), $total, $counts];
    }

    /** One scan's result in the board's words, with its tone: ok | part (red) | material (orange) | muted. @return array{0:string,1:string} */
    public static function historyResult(array $row): array
    {
        $moldWrong = ($row['mold_result'] ?? null) === 'wrong'; // since 2026-12-02 also the box's mold vs the plan (part_result stays ok)
        $partWrong = $row['part_result'] === 'wrong' || $moldWrong;
        // only the mold was not the plan (the part was right): it says "Mold" (2026-11-24)
        $mold = fn (array $r) => $moldWrong ? [str_replace('Part Code', 'Mold', $r[0]), $r[1]] : $r;

        return $mold(match (true) {
            $row['result'] === 'ok' => $partWrong ? ['✗ Different from plan · Part Code', 'part'] : ['✓ Same as plan', 'ok'],
            $row['result'] === 'wrong' => $partWrong ? ['✗ Different from plan · Part Code and Material', 'part'] : ['✗ Different from plan · Material', 'material'],
            $row['result'] === 'unknown_resin' => $partWrong ? ['✗ Different from plan · Part Code, unknown material', 'part'] : ['✗ Unknown material', 'material'],
            $row['result'] === 'invalid' => ['? Invalid QR', 'muted'],
            $row['result'] === 'no_plan' => ['? Not checked · No plan', 'muted'],
            default => [$row['result'], 'muted'],
        });
    }

    /**
     * Settings -> Alerts (option B, cards, the user 2026-11-23; SELECT only): every "not same" scan = one alert of the
     * board, newest first, one page, with the line, the plan's Part Code and Material next to what was scanned; plus the
     * Over produced alerts (overMax, kind 'over', 2026-11-24), Not scanned alerts (noScan, kind 'noscan', 2026-11-25) and
     * Over Kg alerts (overKg, kind 'kg', 2026-11-26), merged by time.
     * Filters: date ('' = every date), shift, line (a line name).
     * @return array{0:list<array>,1:int}
     */
    public static function alerts(array $f, int $page): array
    {
        $where = [self::HISTORY_GROUPS['notsame']];
        $args = [];
        foreach (['date' => 's.date_scanned', 'shift' => 's.shift', 'line' => 'l.name'] as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "$column = ?";
                $args[] = $f[$key];
            }
        }
        $from = ' FROM scan_logs s JOIN ' . self::machinesTable() . ' m ON m.id = s.machine_id JOIN production_lines l ON l.id = m.line_id'
            . ' JOIN users u ON u.id = s.user_id WHERE ' . implode(' AND ', $where);
        $db = Database::connection();
        $stmt = $db->prepare('SELECT COUNT(*)' . $from);
        $stmt->execute($args);
        $total = (int) $stmt->fetchColumn();
        $stmt = $db->prepare(
            'SELECT s.scanned_at, s.shift, s.part_code, s.mold, s.mold_result, p.mold AS plan_mold, s.result, s.part_result, s.material_id, m.code AS machine, l.name AS line,'
            . ' u.full_name AS user, r.partcode AS resin,'
            // the scan's own run, else (a part not in the plan has no run) every run of the machine that shift
            . ' COALESCE(p.part_code, (SELECT GROUP_CONCAT(DISTINCT q.part_code ORDER BY q.sort_order, q.id SEPARATOR \', \') FROM plan_items q WHERE q.machine_id = s.machine_id AND q.plan_date = s.date_scanned AND q.shift = s.shift)) AS plan_code,'
            . ' COALESCE(NULLIF(p.material, \'\'), (SELECT GROUP_CONCAT(DISTINCT q.material ORDER BY q.sort_order, q.id SEPARATOR \', \') FROM plan_items q WHERE q.machine_id = s.machine_id AND q.plan_date = s.date_scanned AND q.shift = s.shift AND q.material <> \'\')) AS plan_material'
            . ' FROM scan_logs s JOIN ' . self::machinesTable() . ' m ON m.id = s.machine_id JOIN production_lines l ON l.id = m.line_id JOIN users u ON u.id = s.user_id'
            . ' LEFT JOIN plan_items p ON p.id = s.plan_item_id LEFT JOIN ' . self::resinTable() . ' r ON r.id = s.material_id'
            . ' WHERE ' . implode(' AND ', $where)
            // Over produced alerts are worked out, not stored, so the page is cut after merging: the scans up to this page's end
            . ' ORDER BY s.id DESC LIMIT ' . max(1, $page) * self::HISTORY_PAGE
        );
        $stmt->execute($args);
        // Over produced (overMax) and Over Kg (overKg) are switched off for now (the user 2026-12-03: "tanggalin muna"); put them back here to restore.
        $over = array_merge(self::noScan($f), self::noStock($f)); // + Not enough stock (2026-12-04)
        $rows = array_merge(array_map(self::alertRow(...), $stmt->fetchAll()), $over);
        usort($rows, fn (array $a, array $b) => strcmp((string) $b['scanned_at'], (string) $a['scanned_at']));

        return [array_slice($rows, (max(1, $page) - 1) * self::HISTORY_PAGE, self::HISTORY_PAGE), $total + count($over)];
    }

    /**
     * The Target of a run as pieces (the user's meaning, 2026-11-24): "25 000 / CONT" = 25,000, then continue (no max);
     * "25 000 / 100 000" = at least 25,000, up to 100,000. null for kilos or no number. The same rule as targetPcs() in dashboard.js.
     * @return array{goal:int,max:?int}|null
     */
    public static function targetRange(?string $target): ?array
    {
        if ($target === null || stripos($target, 'KG') !== false) {
            return null;
        }
        $parts = explode('/', $target, 2);
        $num = fn (string $s) => preg_match('/\d[\d\s,]*/', $s, $m) ? (int) preg_replace('/\D/', '', $m[0]) : 0;
        $goal = $num($parts[0]);
        $max = $num($parts[1] ?? '');

        return $goal > 0 ? ['goal' => $goal, 'max' => $max > $goal ? $max : null] : null;
    }

    /**
     * Over produced alerts (the user, 2026-11-24): every planned run with a range Target whose boxes (box_scans) passed the max,
     * at the time of the box that passed it. Worked out on each read, never stored (no write from the public board);
     * a Target changed later changes the old alert too. Filters like alerts(): date ('' = every date), shift, line.
     * shortcut: one box query per range run; fine for a few hundred runs, add a date limit if "every date" gets slow.
     * @return list<array>
     */
    public static function overMax(array $f): array
    {
        $where = ["p.target LIKE '%/%'", 'p.part_code IS NOT NULL'];
        $args = [];
        foreach (['date' => 'p.plan_date', 'shift' => 'p.shift', 'line' => 'l.name'] as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "$column = ?";
                $args[] = $f[$key];
            }
        }
        $db = Database::connection();
        $stmt = $db->prepare('SELECT p.plan_date, p.shift, p.part_code, p.mold, p.target, m.code AS machine, l.name AS line FROM plan_items p JOIN ' . self::machinesTable() . ' m ON m.id = p.machine_id JOIN production_lines l ON l.id = m.line_id WHERE ' . implode(' AND ', $where));
        $stmt->execute($args);
        $boxes = $db->prepare('SELECT partcode, quantity, scanned_at FROM ' . str_replace('`molding_masterlist`', '`box_scans`', self::partsTable()) . ' WHERE shift_date = ? AND shift_type = ? AND UPPER(machine_id) = ? ORDER BY scanned_at, id');
        $alerts = [];
        foreach ($stmt->fetchAll() as $run) {
            $max = self::targetRange($run['target'])['max'] ?? null;
            if ($max === null || !self::isApproved((string) $run['machine'], (string) $run['part_code'], $run['mold'])) {
                continue; // a part not registered for the machine is hidden on the board too, so no alert (2026-11-24)
            }
            try {
                $boxes->execute([$run['plan_date'], $run['shift'], strtoupper((string) $run['machine'])]);
            } catch (PDOException) {
                return []; // box_scans not on this server: no Total Produced, so no Over produced
            }
            $part = self::normPart((string) $run['part_code']);
            $sum = 0;
            $passed = null;
            foreach ($boxes as $box) {
                if (self::normPart((string) $box['partcode']) !== $part) {
                    continue;
                }
                $sum += (int) $box['quantity'];
                if ($passed === null && $sum > $max) {
                    $passed = (string) $box['scanned_at'];
                }
            }
            if ($passed !== null) {
                $alerts[] = ['kind' => 'over', 'line' => $run['line'], 'machine' => $run['machine'], 'scanned_at' => $passed, 'shift' => $run['shift'],
                    'time' => date('H:i', strtotime($passed)), 'plan_code' => $run['part_code'], 'max' => $max, 'produced' => $sum];
            }
        }

        return $alerts;
    }

    /**
     * "No material scanned" alerts (was "Not scanned", renamed 2026-12-02; option B, amber, the user 2026-11-25): a planned run whose part has boxes packed (box_scans) in a
     * shift while its machine has no scan of that part (or of that run) in that SAME shift (the user, 2026-11-25: "basta may
     * produced pero walang scan", so a CONTINUOUS RUNNING run must be scanned again each shift). At the time of the first box. Not when the machine already had any material loaded before that box (2026-12-02). Worked out, never stored.
     * Filters like alerts(): date ('' = every date), shift, line.
     * @return list<array>
     */
    public static function noScan(array $f): array
    {
        $where = ['p.part_code IS NOT NULL'];
        $args = [];
        foreach (['date' => 'p.plan_date', 'shift' => 'p.shift', 'line' => 'l.name'] as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "$column = ?";
                $args[] = $f[$key];
            }
        }
        $db = Database::connection();
        $stmt = $db->prepare('SELECT p.id, p.plan_date, p.shift, p.part_code, p.mold, p.machine_id, m.code AS machine, l.name AS line FROM plan_items p JOIN ' . self::machinesTable() . ' m ON m.id = p.machine_id JOIN production_lines l ON l.id = m.line_id WHERE ' . implode(' AND ', $where));
        $stmt->execute($args);
        $runs = $stmt->fetchAll();
        if ($runs === []) {
            return [];
        }
        $date = (string) ($f['date'] ?? '');
        try {
            $boxes = $db->prepare('SELECT shift_date, shift_type, machine_id, partcode, SUM(quantity) AS pcs, MIN(scanned_at) AS first FROM ' . str_replace('`molding_masterlist`', '`box_scans`', self::partsTable()) . ($date === '' ? '' : ' WHERE shift_date = ?') . ' GROUP BY shift_date, shift_type, machine_id, partcode');
            $boxes->execute($date === '' ? [] : [$date]);
        } catch (PDOException) {
            return []; // box_scans not on this server: no Total Produced, so no Not scanned
        }
        $packed = [];
        foreach ($boxes as $b) {
            $k = $b['shift_date'] . '|' . $b['shift_type'] . '|' . strtoupper((string) $b['machine_id']) . '|' . self::normPart((string) $b['partcode']);
            $old = $packed[$k] ?? ['pcs' => 0, 'first' => (string) $b['first']];
            $packed[$k] = ['pcs' => $old['pcs'] + (int) $b['pcs'], 'first' => min($old['first'], (string) $b['first'])];
        }
        foreach (array_unique(array_column($runs, 'plan_date')) as $d) { // the Lab's No scan test boxes (2026-11-25)
            foreach ([Shift::DAY, Shift::NIGHT] as $s) {
                foreach (TestData::boxes((string) $d, $s) as $b) {
                    $k = "$d|$s|{$b['machine']}|" . self::normPart($b['part']);
                    $old = $packed[$k] ?? ['pcs' => 0, 'first' => $b['at']];
                    $packed[$k] = ['pcs' => $old['pcs'] + (int) $b['pcs'], 'first' => min($old['first'], $b['at'])];
                }
            }
        }
        $scanned = self::scannedParts($date === '' ? null : [$date]);
        $loaded = $db->prepare("SELECT 1 FROM scan_logs WHERE machine_id = ? AND result IN ('ok', 'no_plan') AND material_id IS NOT NULL AND scanned_at <= ? LIMIT 1");
        $alerts = [];
        foreach ($runs as $run) {
            $box = $packed[$run['plan_date'] . '|' . $run['shift'] . '|' . strtoupper((string) $run['machine']) . '|' . self::normPart((string) $run['part_code'])] ?? null;
            if ($box === null || $box['pcs'] <= 0 || !self::isApproved((string) $run['machine'], (string) $run['part_code'], $run['mold'])
                || self::wasScanned($scanned, (int) $run['machine_id'], (int) $run['id'], (string) $run['part_code'], (string) $run['plan_date'], (string) $run['shift'])) {
                continue; // no box, a part not registered for the machine (hidden on the board too), or scanned
            }
            $loaded->execute([$run['machine_id'], $box['first']]);
            if ($loaded->fetchColumn() !== false) {
                continue; // material was already in the machine at the first box: not "No material scanned" (the user, 2026-12-02)
            }
            $alerts[] = ['kind' => 'noscan', 'line' => $run['line'], 'machine' => $run['machine'], 'scanned_at' => $box['first'], 'shift' => $run['shift'],
                'time' => date('H:i', strtotime($box['first'])), 'plan_code' => $run['part_code'], 'produced' => $box['pcs']];
        }

        return $alerts;
    }

    /**
     * Over Kg alerts (the user, 2026-11-26): a run whose loaded sacks (Same as plan only; kg from the sack QR) passed the max of
     * its Mats ("65 KGS / 135 KGS" = max 135; one number alone is the max; matsMax() in dashboard.js), at the time of the
     * sack that passed it, with who scanned it. Worked out, never stored. Filters like alerts(): date, shift, line.
     * @return list<array>
     */
    public static function overKg(array $f): array
    {
        $where = ["p.kls IS NOT NULL AND p.kls <> ''", "s.result = 'ok'"]; // only sacks of the run's material were loaded (finding #1, 2026-12-02)
        $args = [];
        foreach (['date' => 'p.plan_date', 'shift' => 'p.shift', 'line' => 'l.name'] as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "$column = ?";
                $args[] = $f[$key];
            }
        }
        $stmt = Database::connection()->prepare(
            'SELECT p.id, p.shift, p.part_code, p.kls, s.qr_code, s.scanned_at, m.code AS machine, l.name AS line, u.full_name AS user'
            . ' FROM plan_items p JOIN scan_logs s ON s.plan_item_id = p.id JOIN ' . self::machinesTable() . ' m ON m.id = p.machine_id'
            . ' JOIN production_lines l ON l.id = m.line_id JOIN users u ON u.id = s.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY s.id'
        );
        $stmt->execute($args);
        $runs = [];
        foreach ($stmt as $r) {
            $run = &$runs[(int) $r['id']];
            if ($run === null) {
                $max = preg_match_all('/\d+(?:\.\d+)?/', (string) $r['kls'], $m) ? (float) end($m[0]) : null;
                $run = ['row' => $r, 'max' => $max, 'kg' => 0.0, 'passed' => null];
            }
            $run['kg'] += (float) (self::parseResinQr((string) $r['qr_code'])['kg'] ?? 0);
            if ($run['passed'] === null && $run['max'] !== null && $run['kg'] > $run['max']) {
                $run['passed'] = $r;
            }
            unset($run);
        }
        $alerts = [];
        foreach ($runs as $run) {
            if ($run['passed'] !== null) {
                $r = $run['passed'];
                $alerts[] = ['kind' => 'kg', 'line' => $r['line'], 'machine' => $r['machine'], 'scanned_at' => $r['scanned_at'], 'shift' => $r['shift'],
                    'time' => date('H:i', strtotime((string) $r['scanned_at'])), 'by' => $r['user'], 'plan_code' => $r['part_code'], 'max' => $run['max'], 'kg' => round($run['kg'], 2)];
            }
        }

        return $alerts;
    }

    /**
     * Not enough stock (option A, the user 2026-12-04: "paano kapag wala recycled or mixed na kg"): a loaded sack whose
     * stock row (scan_logs.stock_tx_id) left that material + form below 0 kg, i.e. the system had less than the sack.
     * The sack was loaded and deducted anyway; the alert tells someone to count the stock in. Filters like alerts().
     * @return list<array>
     */
    public static function noStock(array $f): array
    {
        $where = ['t.balance_after < 0'];
        $args = [];
        foreach (['date' => 's.date_scanned', 'shift' => 's.shift', 'line' => 'l.name'] as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "$column = ?";
                $args[] = $f[$key];
            }
        }
        try {
            $stmt = Database::connection()->prepare(
                'SELECT s.scanned_at, s.shift, m.code AS machine, l.name AS line, u.full_name AS user, r.partcode AS resin, t.resin_id, t.form, t.kg, t.balance_after'
                . ' FROM scan_logs s JOIN ' . StockService::table('stock_transactions') . ' t ON t.id = s.stock_tx_id JOIN ' . self::machinesTable() . ' m ON m.id = s.machine_id'
                . ' JOIN production_lines l ON l.id = m.line_id JOIN users u ON u.id = s.user_id LEFT JOIN ' . self::resinTable() . ' r ON r.id = t.resin_id'
                . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY s.id'
            );
            $stmt->execute($args);
        } catch (PDOException) {
            return []; // no stock table or no SELECT on it: no stock alerts, the rest still shows
        }
        $alerts = [];
        foreach ($stmt as $r) {
            $alerts[] = ['kind' => 'stock', 'line' => $r['line'], 'machine' => $r['machine'], 'scanned_at' => $r['scanned_at'], 'shift' => $r['shift'],
                'time' => date('H:i', strtotime((string) $r['scanned_at'])), 'by' => $r['user'],
                'material' => (int) $r['resin_id'] . ' · ' . ($r['resin'] ?? 'Unknown material'), 'form' => self::FORM_NAMES[$r['form']] ?? $r['form'],
                'kg' => round((float) $r['kg'], 2), 'before' => round((float) $r['balance_after'] + (float) $r['kg'], 2), 'after' => round((float) $r['balance_after'], 2)];
        }

        return $alerts;
    }

    public const FORM_NAMES = ['V' => 'Virgin', 'M' => 'Mixed', 'R' => 'Recycled'];

    /**
     * Which parts and runs each machine scanned per shift (invalid QR codes left out), for the Not scanned check:
     * keys "date|shift|machine_id|part" and "date|shift|run|plan_item_id". null = every date.
     * @return array<string, true>
     */
    private static function scannedParts(?array $dates = null): array
    {
        $in = $dates === null ? '' : ' AND date_scanned IN (' . implode(',', array_fill(0, count($dates), '?')) . ')';
        $stmt = Database::connection()->prepare("SELECT DISTINCT date_scanned, shift, machine_id, plan_item_id, part_code FROM scan_logs WHERE result <> 'invalid'" . $in);
        $stmt->execute($dates ?? []);
        $set = [];
        foreach ($stmt as $r) {
            $at = $r['date_scanned'] . '|' . $r['shift'] . '|';
            if ($r['part_code'] !== null) {
                $set[$at . (int) $r['machine_id'] . '|' . self::normPart((string) $r['part_code'])] = true;
            }
            if ($r['plan_item_id'] !== null) {
                $set[$at . 'run|' . (int) $r['plan_item_id']] = true;
            }
        }

        return $set;
    }

    /** True when the run, or its part on the machine, was scanned in that shift (see noScan). */
    private static function wasScanned(array $scanned, int $machineId, int $runId, string $part, string $date, string $shift): bool
    {
        return isset($scanned["$date|$shift|$machineId|" . self::normPart($part)]) || isset($scanned["$date|$shift|run|$runId"]);
    }
    /** One alert row ready to show: the scanned material's name and which of Part Code / Material is not the same. */
    private static function alertRow(array $r): array
    {
        return [
            'line' => $r['line'], 'machine' => $r['machine'], 'scanned_at' => $r['scanned_at'], 'shift' => $r['shift'],
            'time' => date('H:i', strtotime((string) $r['scanned_at'])), 'by' => $r['user'],
            // the mold after the code on both sides, like the Excel's CODE ("1580906-00 #3"; the mold step, 2026-11-24)
            'plan_code' => ($r['plan_code'] ?: null) === null ? null : trim($r['plan_code'] . ' ' . self::moldLabel($r['plan_mold'])), 'plan_material' => $r['plan_material'] ?: null,
            'part_code' => $r['part_code'] === null ? null : trim($r['part_code'] . ' ' . self::moldLabel($r['mold'])), 'part_bad' => $r['part_result'] === 'wrong' || $r['mold_result'] === 'wrong', 'part_label' => $r['mold_result'] === 'wrong' ? 'Mold' : 'Part Code', // only the mold is not the plan: "Mold" (2026-11-24)
            'material' => $r['resin'] ?? ('Unknown material' . ($r['material_id'] ? ' (ID ' . (int) $r['material_id'] . ')' : '')),
            'material_bad' => in_array($r['result'], ['wrong', 'unknown_resin'], true),
        ];
    }

    /**
     * Settings -> Machine log (option A, the user's choice, 2026-11-20; SELECT only): every scan of one machine on a date
     * (and shift, '' = both), oldest first, with the sack number and kg read from the sack QR, grouped by run.
     * @return list<array{run:?string,material:?string,rows:list<array>}>
     */
    public static function machineLog(int $machineId, string $date, string $shift): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT s.*, u.full_name AS user, r.partcode AS resin, p.part_name AS plan_name, p.material AS plan_material
             FROM scan_logs s JOIN users u ON u.id = s.user_id
             LEFT JOIN plan_items p ON p.id = s.plan_item_id
             LEFT JOIN ' . self::resinTable() . ' r ON r.id = s.material_id
             WHERE s.machine_id = ? AND s.date_scanned = ?' . ($shift === '' ? '' : ' AND s.shift = ?') . ' ORDER BY s.id'
        );
        $stmt->execute($shift === '' ? [$machineId, $date] : [$machineId, $date, $shift]);
        $runs = [];
        foreach ($stmt as $row) {
            $sack = self::parseResinQr((string) $row['qr_code']);
            $key = $row['plan_item_id'] ?? 'none'; // a removed run keeps its scans, under "No run" when plan_items has no row
            $runs[$key] ??= ['run' => $row['plan_name'], 'material' => $row['plan_material'], 'rows' => []];
            $runs[$key]['rows'][] = $row + ['sack' => $sack['serial'] ?? null, 'kg' => $sack === null ? null : (float) $sack['kg'], 'sack_type' => $sack === null ? null : strtoupper($sack['type'])]; // sack_type: V / M / R from the QR (2026-11-25)
        }

        return array_values($runs);
    }

    /**
     * The scans of ONE machine in the scan shift (the Scanner's History modal: only the machine being scanned now, every
     * MH; the user, 2026-12-02), newest first: time, result, sack number, kg, form (V / M / R), material name, who. Reads only.
     * @return list<array{time:string,result:string,sack:?string,kg:?float,form:?string,material:?string,by:string}>
     */
    public static function machineScans(int $machineId, int $limit = 100): array
    {
        $shift = self::$scanShift ?? Shift::current();
        $stmt = Database::connection()->prepare(
            'SELECT s.scanned_at, s.result, s.sack_no, s.kg, s.form, u.full_name AS user, r.partcode AS material FROM scan_logs s'
            . ' JOIN users u ON u.id = s.user_id LEFT JOIN ' . self::resinTable() . ' r ON r.id = s.material_id'
            . ' WHERE s.machine_id = ? AND s.date_scanned = ? AND s.shift = ? ORDER BY s.id DESC LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute([$machineId, $shift['date'], $shift['key']]);

        return array_map(fn (array $r) => [
            'time' => date('H:i', strtotime((string) $r['scanned_at'])), 'result' => (string) $r['result'], 'by' => (string) $r['user'],
            'sack' => $r['sack_no'], 'kg' => $r['kg'] === null ? null : (float) $r['kg'], 'form' => $r['form'], 'material' => $r['material'],
        ], $stmt->fetchAll());
    }

    /** The resin master (molding_resin.masterlist; id = the number on the sack QR), read directly and never copied. */
    public static function resinTable(): string
    {
        static $table = null;
        if ($table === null) {
            $schema = (string) (require __DIR__ . '/../Config/database.php')['resin_schema'];
            if (!preg_match('/^[A-Za-z0-9_]+$/', $schema)) {
                throw new RuntimeException('Invalid resin schema name.');
            }
            $table = "`$schema`.`masterlist`";
        }

        return $table;
    }

    /** @return array{id:int,code:string}|null */
    public static function findMachine(string $code): ?array
    {
        if ($code === '') {
            return null;
        }
        $stmt = Database::connection()->prepare('SELECT id, code FROM ' . self::machinesTable() . ' WHERE code = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$code]);

        return $stmt->fetch() ?: null;
    }

    /** The machines table (database molding_machines since 2026-11-27, was the app's own `machines`). */
    public static function machinesTable(): string
    {
        $schema = (string) (require __DIR__ . '/../Config/database.php')['machines_schema'];
        if (!preg_match('/^[A-Za-z0-9_]+$/', $schema)) {
            throw new RuntimeException('Invalid machines schema name.');
        }

        return "`$schema`.`machines`";
    }

    /** The part list (database production_monitoring), read directly and never copied. */
    public static function partsTable(): string
    {
        $schema = (string) (require __DIR__ . '/../Config/database.php')['parts_schema'];
        if (!preg_match('/^[A-Za-z0-9_]+$/', $schema)) {
            throw new RuntimeException('Invalid parts schema name.');
        }

        return "`$schema`.`molding_masterlist`";
    }

    private static function norm(string $text): string
    {
        return preg_replace('/\s+/', ' ', mb_strtoupper(trim($text)));
    }

    /**
     * Resin names by id and by name. Names are compared in PHP, not in SQL, because the databases can have different collations.
     * byPart: part_resins (part code -> resin ids, from Masterlist_by_JM.xlsx; the user, 2026-11-27), next to the master.
     * @return array{byId:array<int,string>,byName:array<string,list<int>>,byPart:array<string,list<int>>}
     */
    public static function resinLookups(): array
    {
        $byId = $byName = $byPart = [];
        $db = Database::connection();
        foreach ($db->query('SELECT id, partcode FROM ' . self::resinTable() . ' ORDER BY id') as $r) {
            $byId[(int) $r['id']] = (string) $r['partcode'];
            $byName[self::norm((string) $r['partcode'])][] = (int) $r['id'];
        }
        try {
            foreach ($db->query('SELECT partcode, resin_id FROM ' . str_replace('`masterlist`', '`part_resins`', self::resinTable())) as $r) {
                if (isset($byId[(int) $r['resin_id']])) { // an id gone from the masterlist (old duplicate ids, 2026-12-01) is skipped
                    $byPart[self::normPart((string) $r['partcode'])][] = (int) $r['resin_id'];
                }
            }
        } catch (PDOException) {
            // no part_resins table: every part falls back to its material name
        }

        return ['byId' => $byId, 'byName' => $byName, 'byPart' => $byPart];
    }

    /**
     * The resin ids that satisfy a part: its rows in part_resins by part code (2026-11-27); only for a part not in it, the
     * ids with the same material name (ignoring case and spacing) in the resin master. Every id with that name counts.
     * Empty when neither finds one.
     * @return list<int>
     */
    public static function resolveResin(?string $material, array $lookups, ?string $partCode = null): array
    {
        $byPart = $partCode === null ? [] : $lookups['byPart'][self::normPart($partCode)] ?? [];
        if ($byPart !== []) {
            // part_resins alone: look-alike ids are different materials (the user, 2026-11-27: 215 POM F20-03 NATURAL is
            // not 461 POM IUPITAL F20-03 NATURAL), so the name match must not add another id
            return $byPart;
        }
        $key = self::norm((string) $material);

        return $key === '' ? [] : $lookups['byName'][$key] ?? [];
    }

    /**
     * The plan of a day by machine id. Each item comes from a part (its material text is resolved to resin ids)
     * or, for rows inserted by SQL, straight from a resin id.
     * @return array<int,list<array>>
     */
    /**
     * @param bool $registeredOnly true (the Excel): a run whose part is not registered for its machine is left out until
     *   an admin approves it in Settings -> Approvals (the user, 2026-11-19); false: every run (the Plan page; the Scanner,
     *   the Dashboard and /board since 2026-11-26: a waiting run may be scanned and shows grayed).
     */
    public static function plan(string $date, string $shift, bool $registeredOnly = true): array
    {
        $db = Database::connection();
        $look = self::resinLookups();
        $known = require __DIR__ . '/../Config/machine_statuses.php';
        $stmt = $db->prepare(
            'SELECT p.id, p.machine_id, p.material_id, p.target, p.kls, p.status, p.priority, p.is_critical, p.is_circled, p.part_id, p.mold, p.part_code AS partcode, p.part_name AS partname, p.material, mc.code AS machine_code
             FROM plan_items p JOIN ' . self::machinesTable() . ' mc ON mc.id = p.machine_id
             WHERE p.plan_date = ? AND p.shift = ? ORDER BY p.sort_order, p.id' // the planner's order (drag, migration 036), then the order added
        );
        $stmt->execute([$date, $shift]);
        $plan = [];
        foreach ($stmt as $row) {
            if ($registeredOnly && $row['partcode'] !== null && !self::isApproved((string) $row['machine_code'], (string) $row['partcode'], $row['mold'])) {
                continue; // not registered for this machine: waits for an admin's approval
            }
            $material = $row['material'] === null ? null : trim((string) $row['material']);
            // material_id is set only for rows inserted by SQL; null or 0 (a NOT NULL column filling its default) means "from the part".
            $ids = (int) $row['material_id'] > 0 ? [(int) $row['material_id']] : self::resolveResin($material, $look, $row['partcode']);
            $plan[(int) $row['machine_id']][] = [
                'id'        => (int) $row['id'],
                'part_code' => $row['partcode'],
                'part_name' => $row['partname'] === null ? null : trim((string) $row['partname']),
                'mold'      => $row['part_id'] === null ? null : $row['mold'], // the mold number ("#3")
                'priority'  => $row['priority'] === null ? null : (int) $row['priority'], // 1 to 7 (the user, 2026-11-20), or null
                // the red star: the CRITICAL status, or the ★ Critical button on any status (migration 024, the user 2026-11-25)
                'critical'  => $row['status'] === 'critical' || (int) $row['is_critical'] === 1,
                'critical_flag' => (int) $row['is_critical'] === 1,
                'circled'   => (int) $row['is_circled'] === 1, // the red ring around the run on the printed sheet (Circle button, migration 038, the user 2026-12-03)
                'material'  => $material,
                'target'    => $row['target'],
                'kls'       => $row['kls'],
                'status'    => isset($known[$row['status']]) ? $row['status'] : null, // a key no longer in the list is ignored
                'production' => isset($known[$row['status']]) ? ['key' => $row['status'], 'critical' => $row['status'] === 'critical' || (int) $row['is_critical'] === 1] + $known[$row['status']] : null, // the Excel status of this run: key, name, color, and the star
                'status_only' => $row['part_id'] === null && (int) $row['material_id'] === 0, // a run made of a status only
                'resin_ids' => $ids,
                'resin'     => $ids === [] ? null : ($look['byId'][$ids[0]] ?? null),
            ];
        }

        return $plan;
    }

    /**
     * Plan items as the scanner and the dashboard show them. id is null when the part's material is not linked to a
     * resin: the scan can then never match it, and the name says why.
     * @return list<array{id:?int,ids:list<int>,name:string}>
     */
    private static function asPlanned(array $items): array
    {
        $items = array_values(array_filter($items, fn (array $i) => !$i['status_only'])); // NO PRODUCTION and the like: nothing to scan
        return array_map(fn (array $i) => [
            'run'  => $i['id'], // the plan_items id
            'id'   => $i['resin_ids'][0] ?? null,
            'ids'  => $i['resin_ids'],
            'part_code' => $i['part_code'] === null ? null : PlannerService::sheetCode($i['part_code'], null), // "1580906-00", as on the label
            'part_name' => $i['part_name'],
            'mold' => $i['mold'], // the planned mold ("3"), null = not given: the Scanner's mold step checks it
            'target' => $i['target'],
            'material' => $i['material'], // the part's material text (its resin type is checked when it has no link)
            'name' => $i['resin'] ?? (($i['material'] ?? '') !== '' ? $i['material'] : ($i['part_code'] ?? 'unknown') . ' (no material)'),
        ], $items);
    }

    /**
     * plan_items ids that are done in this shift: one scan with the right part code AND the right resin for that run
     * (the user's rule, 2026-11-16). Scans made before the part step existed have no run, so they do not count.
     * @return list<int>
     */
    private static function doneRuns(string $date, string $shift): array
    {
        $stmt = Database::connection()->prepare("SELECT DISTINCT plan_item_id FROM scan_logs WHERE date_scanned = ? AND shift = ? AND result = 'ok' AND part_result = 'ok' AND plan_item_id IS NOT NULL");
        $stmt->execute([$date, $shift]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<array> the runs to scan for the machine in this shift (status-only runs left out); scanned = the run is done */
    public static function plannedMaterials(int $machineId): array
    {
        $shift = self::$scanShift ?? Shift::current();
        $planned = self::asPlanned(self::plan($shift['date'], $shift['key'], false)[$machineId] ?? []) /* runs waiting for approval may be scanned too (the user, 2026-11-26) */;
        if ($planned === []) {
            return [];
        }
        $done = self::doneRuns($shift['date'], $shift['key']);
        $touched = self::scannedRuns($shift['date'], $shift['key']);

        // scanned = done (the same part and material); touched = the run has a saved scan at all (same, not the same or
        // not checked): the order moves on once a run is touched (the user, 2026-11-19)
        return array_map(fn (array $p) => $p + ['scanned' => in_array($p['run'], $done, true), 'touched' => in_array($p['run'], $touched, true)], $planned);
    }

    /**
     * Every run of the machine as the Scanner shows it, in plan order: no part code and no resin ids (the user types
     * the part code, so it is not shown). A status-only run (NO PRODUCTION) is listed with nothing = true.
     * @return list<array{run:int,name:string,target:?string,resin:?string,nothing:bool,done:bool,sacks:?array{n:int,kg:float}}>
     */
    public static function runs(int $machineId): array
    {
        $shift = self::$scanShift ?? Shift::current();
        $done = self::doneRuns($shift['date'], $shift['key']);
        $touched = self::scannedRuns($shift['date'], $shift['key']);
        $items = self::plan($shift['date'], $shift['key'], false)[$machineId] ?? []; // also runs waiting for approval (2026-11-26)
        $planned = array_column(self::asPlanned($items), null, 'run');
        if ($planned === []) {
            return []; // no plan, or only statuses: nothing to scan
        }
        // Is each run's part approved for the machine? A planned part that is not cannot be chosen in the dropdown.
        $machineCode = (string) Database::connection()->query('SELECT code FROM ' . self::machinesTable() . ' WHERE id = ' . $machineId)->fetchColumn();
        $approved = array_map(fn (array $p) => self::normPart($p['code']), self::approvedParts($machineCode));
        // The same reading as the Dashboard: the run of a wrong last scan shows Wrong, with what is wrong.
        [$why, $last] = self::lastWrong(array_values($planned), self::lastScans($shift['date'], $shift['key'], $machineId)[$machineId] ?? null, $done);
        $sacks = self::sacks($shift['date'], $shift['key']); // the run list shows each run's sacks (option C, the user 2026-11-26)

        return array_map(fn (array $i) => isset($planned[$i['id']]) ? [
            'sacks' => ($ok = array_filter($sacks[$i['id']] ?? [], fn ($s) => $s['same'])) ? ['n' => count($ok), 'kg' => array_sum(array_column($ok, 'kg'))] : null, // loaded sacks only, not "Do not load" (2026-12-02)
            'why' => $why !== null && $last['run'] === $i['id'] && !in_array($i['id'], $done, true) ? $why : null,
            'run' => $i['id'],
            'name' => $i['part_name'] ?? $planned[$i['id']]['name'],
            'target' => $i['target'],
            'resin' => $planned[$i['id']]['id'] === null ? $planned[$i['id']]['name'] : $planned[$i['id']]['id'] . ' · ' . $planned[$i['id']]['name'],
            'nothing' => false,
            'done' => in_array($i['id'], $done, true),
            'touched' => in_array($i['id'], $touched, true),
            'approved' => in_array(self::normPart((string) $i['part_code']), $approved, true),
        ] : ['why' => null, 'run' => $i['id'], 'name' => $i['production']['name'] ?? 'No part', 'target' => null, 'resin' => null, 'nothing' => true, 'done' => false, 'touched' => false], $items);
    }

    /**
     * The last scan (not invalid) of each machine in this shift, keyed by machine id; with $byRun, the last scan of each
     * run instead, keyed by plan item id (the Running columns of /board, 2026-11-18; scans without a run are left out).
     */
    private static function lastScans(string $date, string $shift, ?int $machineId = null, bool $byRun = false): array
    {
        $key = $byRun ? 'plan_item_id' : 'machine_id';
        $stmt = Database::connection()->prepare(
            'SELECT s.machine_id, s.plan_item_id, s.qr_code, s.scanned_at, s.part_code, s.part_result, s.mold, s.result, r.partcode AS name, u.full_name AS scanned_by
             FROM scan_logs s
             JOIN (SELECT MAX(id) AS max_id FROM scan_logs WHERE date_scanned = ? AND shift = ? AND result <> \'invalid\'' . ($machineId === null ? '' : ' AND machine_id = ' . (int) $machineId) . ($byRun ? ' AND plan_item_id IS NOT NULL' : '') . ' GROUP BY ' . $key . ') x ON x.max_id = s.id
             LEFT JOIN users u ON u.id = s.user_id
             LEFT JOIN ' . self::resinTable() . ' r ON r.id = s.material_id'
        );
        $stmt->execute([$date, $shift]);
        $last = [];
        foreach ($stmt as $row) {
            $last[(int) $row[$key]] = [
                'id'     => self::parseResinQr((string) $row['qr_code'])['id'] ?? null,
                'sack'   => self::parseResinQr((string) $row['qr_code'])['type'] ?? null, // V / M / R from the sack QR, a badge after the Material (the user, 2026-11-24)
                'name'   => $row['name'] === null ? null : (string) $row['name'],
                'time'   => date('H:i', strtotime((string) $row['scanned_at'])),
                'part_wrong' => $row['part_result'] === 'wrong',
                'part'   => $row['part_code'] === null ? null : (string) $row['part_code'], // what the MH typed (the Running card of /board)
                'mold'   => $row['mold'] === null ? null : (string) $row['mold'], // the mold the MH typed or picked (2026-11-24), shown after the part code
                'unchecked' => $row['result'] === 'no_plan', // scanned while the machine had no plan ("Scan without a plan")
                'run'    => $row['plan_item_id'] === null ? null : (int) $row['plan_item_id'],
                'by'     => $row['scanned_by'] === null ? null : (string) $row['scanned_by'], // who scanned, at the bottom of the Running part (the user, 2026-11-20)
            ];
        }

        return $last;
    }

    /**
     * What was wrong in a machine's last scan (the user's request, 2026-11-16): null, or part | wrong (material) |
     * unknown (material) | both. The material must be the resin of the run the scan was for, when that run is still
     * planned. An older scan with no run is given to the first run not done. Returns [why, the last scan with its run].
     */
    private static function lastWrong(array $planned, ?array $lastScan, array $doneRuns): array
    {
        if ($lastScan === null || $planned === []) {
            return [null, $lastScan];
        }
        // The part code is compared with the CURRENT plan, not with part_result stored at the scan (the user saw a VALVE
        // CAP scan marked ✓ after the planner replaced the run with IDLE ROLLER, 2026-11-19): the scan belongs to the
        // planned run with its part code; a run that no longer exists (removed) does not count.
        $partKey = ($lastScan['part'] ?? '') === '' ? null : self::normPart((string) $lastScan['part']);
        $byPart = $partKey === null ? [] : array_values(array_filter($planned, fn (array $p) => self::normPart((string) $p['part_code']) === $partKey));
        if ($partKey !== null) {
            $lastScan['part_wrong'] = $byPart === [];
        }
        if (!in_array($lastScan['run'], array_column($planned, 'run'), true)) {
            $lastScan['run'] = null;
        }
        if ($lastScan['run'] === null) {
            $open = array_values(array_filter($byPart ?: $planned, fn (array $p) => !in_array($p['run'], $doneRuns, true)));
            $lastScan['run'] = ($open[0] ?? ($byPart ?: $planned)[0])['run'];
        }
        // Another mold than the run's planned one is a wrong Part Code too ("1580906-00 #2" for "#3"; the user, 2026-11-24)
        // mold_wrong: the part is right, only its mold is not: the board and the alert say "Mold mismatch" (the user, 2026-11-24)
        $lastScan['mold_wrong'] = !$lastScan['part_wrong'] && self::moldResult(['mold' => array_column($planned, 'mold', 'run')[$lastScan['run']] ?? null], (string) ($lastScan['mold'] ?? '')) === 'wrong';
        if ($lastScan['mold_wrong']) {
            $lastScan['part_wrong'] = true;
        }
        $runIds = array_column($planned, 'ids', 'run')[$lastScan['run']] ?? array_merge(...array_column($planned, 'ids'));
        // A run whose material is not linked to a resin id has a name no resin has, so any sack is "different from plan"
        // (the user, 2026-11-24: "iba ang name"; it was "not checked" from 2026-11-19). Fixing the name in the part or resin master fixes it.
        $material = match (true) {
            $lastScan['name'] === null => 'unknown',
            !in_array($lastScan['id'], $runIds, true) => 'wrong',
            default => null,
        };

        return [$lastScan['part_wrong'] ? ($material === null ? 'part' : 'both') : $material, $lastScan];
    }

    /**
     * For the Scanner board: every active machine grouped by line, with today's plan and its last resin scan today.
     * status = ok | wrong (also an unknown resin) | ready (has a plan, not scanned yet) | noplan (nothing to scan).
     * The latest scan today is compared with today's current plan.
     * @return list<array{name:string,machines:list<array>}>
     */
    public static function board(?array $shift = null): array
    {
        $db = Database::connection();
        $shift ??= Shift::current(); // the plan and the scans of the shift that is running now (or a past one, Dashboard only)
        $today = $shift['date'];

        // Every run, also one whose part waits for an admin's approval: it may be scanned (the user, 2026-11-26) and keeps
        // its place; only its Plan part is grayed ('waiting').
        $plan = self::plan($today, $shift['key'], false);
        $planned = array_map([self::class, 'asPlanned'], $plan);
        $okIds = array_column(array_merge([], ...array_values(self::plan($today, $shift['key']))), 'id');

        $last = self::lastScans($today, $shift['key']);
        $runScans = self::lastScans($today, $shift['key'], null, true);
        $partNames = self::partNames(array_merge(array_column($last, 'part'), array_column($runScans, 'part')));
        $approvals = self::registry(); // to mark a running part that is not registered for its machine
        $pending = array_change_key_case(PartApprovals::byMachine('pending'), CASE_UPPER); // ... and whether it waits for the super admin's decision

        // A machine with two or more runs is OK only when EVERY run is done: the right part and the right resin (and the last scan is not wrong).
        $doneRuns = self::doneRuns($today, $shift['key']);
        $produced = self::produced($today, $shift['key']);
        $sacks = self::sacks($today, $shift['key']);
        $scannedParts = self::scannedParts([$today]); // for 'unscanned' below

        $lines = [];
        $rows = $db->query('SELECT l.name AS line, m.id, m.code FROM ' . self::machinesTable() . ' m JOIN production_lines l ON l.id = m.line_id WHERE m.is_active = 1 ORDER BY l.id, m.sort_order, m.id')->fetchAll();
        $inMachine = self::machineMaterials($shift);
        $loads = self::loads($shift);
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $lastScan = $last[$id] ?? null;
            $now = self::runNow($planned[$id] ?? [], $produced[strtoupper($row['code'])] ?? []);
            // TC22 LOAD rows know the machine, not the run (2026-12-04): a sack goes to the first run whose material it is
            // (Same as plan, counted), else to the run running now (Different from plan: listed, not counted).
            foreach ($loads[$id] ?? [] as $s) {
                $run = null;
                foreach ($planned[$id] ?? [] as $p) {
                    if (in_array($s['resin'], $p['ids'], true)) {
                        $run = $p['run'];
                        break;
                    }
                }
                $same = $run !== null;
                $run ??= $now['run'] ?? null;
                if ($run !== null) {
                    $sacks[$run][] = ['time' => $s['time'], 'at' => $s['at'], 'no' => $s['no'], 'kg' => $s['kg'], 'type' => $s['type'], 'same' => $same];
                    usort($sacks[$run], fn (array $a, array $b) => strcmp($a['at'], $b['at'])); // with our own scans, by time
                }
            }
            // The material stays in the machine until another sack is loaded (the user, 2026-12-02): the run running now with
            // no scan of its own gets the machine's last loaded sack ("carried", even from an earlier shift), checked against
            // this run's material; the same material makes the run done, another one is Different from plan.
            // "Basta kung ano material ang ma scan sa machine yun na yun" (the user, 2026-12-02): EVERY run with no scan of
            // its own gets it, not only the run now. A different one makes the machine red at once (else the run now shows).
            $wrongCarry = $nowCarry = null;
            foreach (isset($inMachine[$id]) ? $planned[$id] ?? [] : [] as $p) {
                if (isset($runScans[$p['run']])) {
                    continue;
                }
                $c = $inMachine[$id];
                $runScans[$p['run']] = $carried = ['id' => $c['id'], 'sack' => $c['sack'], 'name' => $c['name'], 'time' => $c['at'], 'part_wrong' => false, // time with the date: it may be from another day
                    'part' => $p['part_code'], 'mold' => $p['mold'], 'unchecked' => false, 'run' => $p['run'], 'by' => $c['by'], 'carried' => $c['at']];
                if (in_array($c['id'], $p['ids'], true)) {
                    $doneRuns[] = $p['run'];
                } else {
                    $wrongCarry ??= $carried;
                }
                if ($p['run'] === ($now['run'] ?? null)) {
                    $nowCarry = $carried;
                }
            }
            $lastScan = $wrongCarry ?? $nowCarry ?? $lastScan;
            $done = count(array_filter($planned[$id] ?? [], fn (array $p) => in_array($p['run'], $doneRuns, true)));
            $total = count($planned[$id] ?? []);
            // The tile compares the last scan with the CURRENT plan, not with the result stored at scan time:
            // a plan added or changed after a scan must change the tile.
            [$why, $lastScan] = self::lastWrong($planned[$id] ?? [], $lastScan, $doneRuns);
            $status = match (true) {
                ($planned[$id] ?? []) === [] => 'noplan', // nothing to scan: no plan, or only a status such as NO PRODUCTION
                $lastScan === null => 'ready',            // has a plan, waiting for the first scan
                $why !== null => 'wrong',
                $done < $total => 'ready',                // a right scan, but not every run is done yet
                default => 'ok',
            };
            $lines[$row['line']][] = [
                'code'    => $row['code'],
                'planned' => array_map(fn (array $p) => ['id' => $p['id'], 'name' => $p['name']], $planned[$id] ?? []),
                // What the tile detail shows, like the Excel's rows: name, code, material, target, mats (kls), plus the resin.
                'items'   => array_map(fn (array $i) => [

                    // Name and code carry the mold number like the Excel: "SPUR GEAR 16.5 #2", "1548514-00 #2" (the user, 2026-11-17).
                    'name' => PlannerService::sheetName($i['part_name'], $i['mold']), 'code' => $i['part_code'] === null ? null : PlannerService::sheetCode($i['part_code'], $i['mold']), 'material' => $i['material'],
                    'target' => $i['target'], 'kls' => $i['kls'], 'resin' => $i['resin'], 'production' => $i['production'], 'priority' => $i['priority'],
                    // Total Produced: the boxes packed for this machine, shift and part (box_scans), null = no box yet
                    'produced' => $i['part_code'] === null ? null : ($produced[strtoupper($row['code'])][self::normPart($i['part_code'])]['pcs'] ?? null),
                    'last_box' => $i['part_code'] === null ? null : ($produced[strtoupper($row['code'])][self::normPart($i['part_code'])]['last'] ?? null),
                    // who scanned the newest box (box_scans.scanned_by, a user id; shortcut: shown as "ID 13" until the user names its table)
                    'box_by' => $i['part_code'] === null ? null : ($produced[strtoupper($row['code'])][self::normPart($i['part_code'])]['by'] ?? null),
                    // boxes packed and NO material in the machine at all: "No material scanned" (option B 2026-11-25; the user 2026-12-02: a machine
                    // with material in it, carried from any earlier scan, is not alerted: the same material is ✓, another one is a Mismatch)
                    'unscanned' => $i['part_code'] !== null && ($produced[strtoupper($row['code'])][self::normPart($i['part_code'])]['pcs'] ?? 0) > 0 && !isset($inMachine[$id]) && !self::wasScanned($scannedParts, $id, (int) $i['id'], (string) $i['part_code'], $today, $shift['key']),
                    'sacks' => $sacks[$i['id']] ?? [], // every sack scanned for this run this shift: the card counts them, the modal lists them (2026-11-24)
                    // The run's own scan state: ok (done), wrong (the last WRONG scan was for this run), ready (not
                    // scanned yet), or null for a status-only run (nothing to scan).
                    'scan' => match (true) {
                        $i['status_only'] => null,
                        in_array($i['id'], $doneRuns, true) => 'ok',
                        $status === 'wrong' && $lastScan['run'] === $i['id'] => 'wrong',
                        default => 'ready',
                    },
                    'why' => $status === 'wrong' && !$i['status_only'] && $lastScan['run'] === $i['id'] && !in_array($i['id'], $doneRuns, true) ? $why : null, // what is wrong on this run
                    // This run's own last scan, for the Running column under it on /board (the user, 2026-11-18): null when none.
                    'run_scan' => $i['status_only'] || !isset($runScans[$i['id']]) ? null : self::runScan($runScans[$i['id']], $planned[$id] ?? [], $plan[$id] ?? [], $partNames) + ['approved' => self::approvedOn($approvals, $row['code'], $runScans[$i['id']]['part'], $runScans[$i['id']]['mold']), 'pending' => self::approvedOn($pending, $row['code'], $runScans[$i['id']]['part'])],
                    'waiting' => in_array($i['id'], $okIds, true) ? null : (self::approvedOn($pending, $row['code'], $i['part_code']) ? 'pending' : 'not_approved'),
                ], $plan[$id] ?? []),
                'last'    => $lastScan === null ? null : $lastScan + ['part_name' => self::scannedName($lastScan, $plan[$id] ?? [], $partNames), 'approved' => self::approvedOn($approvals, $row['code'], $lastScan['part'], $lastScan['mold']), 'pending' => self::approvedOn($pending, $row['code'], $lastScan['part'])],
                'progress' => ['done' => $done, 'total' => $total],
                'status'  => $status,
                'why'     => $status === 'wrong' ? $why : null, // part | wrong (material) | unknown (material) | both
            ];
        }

        return array_map(fn (string $name, array $machines) => ['name' => $name, 'machines' => $machines], array_keys($lines), array_values($lines));
    }

    /**
     * Every sack scanned for each plan run in a shift (invalid QR codes left out), oldest first, keyed by plan item id: the
     * time, the sack number, kg and type from the QR, and whether the material was the run's. /board shows the count and kg on
     * the card and the list in the modal (option A, the user 2026-11-24).
     * @return array<int, list<array{time:string,no:?string,kg:?float,type:?string,same:bool}>>
     */
    private static function sacks(string $date, string $shift): array
    {
        $stmt = Database::connection()->prepare("SELECT plan_item_id, scanned_at, qr_code, result FROM scan_logs WHERE date_scanned = ? AND shift = ? AND plan_item_id IS NOT NULL AND result <> 'invalid' ORDER BY id");
        $stmt->execute([$date, $shift]);
        $sacks = [];
        foreach ($stmt as $r) {
            $qr = self::parseResinQr((string) $r['qr_code']);
            $sacks[(int) $r['plan_item_id']][] = [
                'time' => date('H:i', strtotime((string) $r['scanned_at'])),
                'at' => (string) $r['scanned_at'], // full datetime: orders the machine's sacks across runs (a carried run's Sacks row)
                'no' => $qr['serial'] ?? null, // the sack number, 4th field of the QR
                'kg' => $qr === null ? null : (float) $qr['kg'],
                'type' => $qr['type'] ?? null, // V / M / R
                'same' => $r['result'] === 'ok', // the material is the run's
            ];
        }

        return $sacks;
    }

    /**
     * The TC22 scanner's LOAD rows of a shift (molding_resin.molding_movements, read only; 2026-12-04, our Scanner is off),
     * by our machine id, oldest first. A sack loaded twice on the same machine counts once (TC22 does not stop it).
     * @return array<int, list<array{resin:int,time:string,at:string,no:?string,kg:float,type:?string}>>
     */
    private static function loads(array $shift): array
    {
        $start = $shift['date'] . ($shift['key'] === 'day' ? ' 07:00:00' : ' 19:00:00');
        $end = $shift['key'] === 'day' ? $shift['date'] . ' 19:00:00' : date('Y-m-d', strtotime($shift['date'] . ' +1 day')) . ' 07:00:00';
        $out = $seen = [];
        try {
            $stmt = Database::connection()->prepare(
                'SELECT m.id AS machine_id, v.resin_id, v.form, v.kg, v.sack_no, v.created_at FROM ' . StockService::table('molding_movements') . ' v
                 JOIN ' . self::machinesTable() . " m ON m.code = v.machine_code COLLATE utf8mb4_unicode_ci
                 WHERE v.action = 'LOAD' AND v.created_at >= ? AND v.created_at < ? ORDER BY v.id"
            );
            $stmt->execute([$start, $end]);
            foreach ($stmt as $r) {
                $id = (int) $r['machine_id'];
                if ($r['sack_no'] !== null && isset($seen[$id][$r['sack_no']])) {
                    continue;
                }
                $seen[$id][(string) $r['sack_no']] = true;
                $out[$id][] = ['resin' => (int) $r['resin_id'], 'time' => date('H:i', strtotime((string) $r['created_at'])), 'at' => (string) $r['created_at'],
                    'no' => $r['sack_no'] === null ? null : (string) $r['sack_no'], 'kg' => (float) $r['kg'], 'type' => $r['form'] === null ? null : (string) $r['form']];
            }
        } catch (PDOException) {
            // no molding_movements on this server: our own scans only
        }

        return $out;
    }

    /**
     * The last box packed on a machine in the scan's shift (box_scans, read only): what really runs on it. null = no box yet,
     * or box_scans not on this server. Machine names differ in case only, so they are compared upper case.
     * @return array{part:string,mold:string}|null
     */
    public static function lastBox(string $machineCode): ?array
    {
        $shift = self::$scanShift ?? Shift::current();
        try {
            $stmt = Database::connection()->prepare('SELECT partcode, mold_number FROM ' . str_replace('`molding_masterlist`', '`box_scans`', self::partsTable()) . ' WHERE shift_date = ? AND shift_type = ? AND UPPER(machine_id) = ? ORDER BY scanned_at DESC, id DESC LIMIT 1');
            $stmt->execute([$shift['date'], $shift['key'], strtoupper($machineCode)]);
            $r = $stmt->fetch();
        } catch (PDOException) {
            return null;
        }

        return $r === false ? null : ['part' => (string) $r['partcode'], 'mold' => (string) (int) $r['mold_number']];
    }

    /**
     * Full names of box_scans.scanned_by ids, from production_monitoring.users (the user, 2026-12-02).
     * @param list<?string> $ids
     * @return array<string, string> user_id => full_name
     */
    private static function boxUsers(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, fn ($id) => $id !== null && ctype_digit($id))));
        if ($ids === []) {
            return [];
        }
        $table = str_replace('`molding_masterlist`', '`users`', self::partsTable());
        try {
            $stmt = Database::connection()->prepare("SELECT user_id, full_name FROM $table WHERE user_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')');
            $stmt->execute($ids);
        } catch (PDOException) {
            return []; // users not on this server (or no SELECT on it): the card shows "ID 13"
        }

        return array_map('strval', array_column($stmt->fetchAll(), 'full_name', 'user_id'));
    }

    /**
     * Total Produced of a shift: the quantity of every box packed (production_monitoring.box_scans, read only, never
     * copied; the user, 2026-11-24), summed per machine and part code. The boxes of one run share a run_id, but a part
     * run twice in a shift is still one plan run here, so the sum is per part. box_scans keeps the shift of the box
     * (shift_date / shift_type, the same rule as Shift::of), so a box scanned after the shift ended still counts.
     * Their machine names differ in case only ("3AS5IA" = "3AS5iA"), so the key is upper case.
     * Not case_box_scans: it holds only "Case" parts (PH152332-...) of the "Machine 01".."Machine 06" stations, none of
     * them a molding machine of ours (checked on the Nov 24, 2026 backup), so it would never add to a plan run.
     * Also the time of the last box ("Last box 13:58" under the bar, the user's option A, 2026-11-24).
     * @return array<string, array<string, array{pcs:int,last:string}>> MACHINE CODE => normalized part code => pieces, last box HH:MM
     */
    private static function produced(string $date, string $shift): array
    {
        $table = str_replace('`molding_masterlist`', '`box_scans`', self::partsTable());
        try {
            // by = scanned_by of the newest box: the IT Operator under MH on the Running card (the user, 2026-12-01); its name: boxUsers()
            $stmt = Database::connection()->prepare("SELECT machine_id, partcode, SUM(quantity) AS pcs, MAX(scanned_at) AS last, SUBSTRING_INDEX(GROUP_CONCAT(scanned_by ORDER BY scanned_at DESC, id DESC), ',', 1) AS by_id FROM $table WHERE shift_date = ? AND shift_type = ? GROUP BY machine_id, partcode");
            $stmt->execute([$date, $shift]);
        } catch (PDOException) {
            return []; // box_scans not on this server (or no SELECT on it): the board still works, Total Produced shows "—"
        }
        $sum = [];
        foreach ($stmt as $r) {
            $part = self::normPart((string) $r['partcode']);
            $machine = strtoupper((string) $r['machine_id']);
            $old = $sum[$machine][$part] ?? ['pcs' => 0, 'last' => '', 'by' => null];
            $newer = (string) $r['last'] > $old['last']; // the same part written two ways ("1580906-00" / "158090600"): the newest box's scanner wins
            $sum[$machine][$part] = ['pcs' => $old['pcs'] + (int) $r['pcs'], 'last' => max($old['last'], (string) $r['last']), 'by' => $newer && $r['by_id'] !== null ? (string) $r['by_id'] : $old['by']]; // full datetime: a night shift crosses midnight
        }
        $names = self::boxUsers(array_merge(...array_map(fn ($parts) => array_column($parts, 'by'), array_values($sum))));
        foreach ($sum as &$parts) {
            foreach ($parts as &$p) {
                $p['by'] = $p['by'] === null ? null : ($names[$p['by']] ?? 'ID ' . $p['by']); // no name found: the id, as before
            }
        }
        unset($parts, $p);
        foreach (TestData::boxes($date, $shift) as $b) { // the Lab's No scan test box (2026-11-25)
            $old = $sum[$b['machine']][self::normPart($b['part'])] ?? ['pcs' => 0, 'last' => '', 'by' => null];
            $sum[$b['machine']][self::normPart($b['part'])] = ['pcs' => $old['pcs'] + (int) $b['pcs'], 'last' => max($old['last'], $b['at']), 'by' => $old['by']];
        }
        foreach ($sum as &$parts) {
            foreach ($parts as &$p) {
                $p['last'] = date('H:i', strtotime($p['last']));
            }
        }

        return $sum;
    }

    /** "1580906-00", "158090600" and "1580906-00 #3" are the same part: the mold number, dashes and spaces are ignored. */
    /**
     * The material IN each machine (the user, 2026-12-02: "hindi basta basta nauubos ... hanggat hindi tinatanggal"): the
     * last sack LOADED on it up to the end of the shift shown, from any earlier shift or day too: a TC22 LOAD row
     * (molding_movements) or our Scanner's scan, whichever is newer. Loaded = Same as plan or saved without a plan; a
     * "Do not load" sack is not loaded, so it never replaces it.
     * @return array<int, array{id:int, sack:?string, name:?string, time:string, at:string, by:?string}> machine id => material
     */
    private static function machineMaterials(array $shift): array
    {
        $end = $shift['key'] === 'day' ? $shift['date'] . ' 19:00:00' : date('Y-m-d', strtotime($shift['date'] . ' +1 day')) . ' 07:00:00';
        $stmt = Database::connection()->prepare(
            "SELECT s.machine_id, s.material_id, s.form, s.qr_code, s.scanned_at, r.partcode AS name, u.full_name AS scanned_by FROM scan_logs s
             JOIN (SELECT MAX(id) AS max_id FROM scan_logs WHERE result IN ('ok', 'no_plan') AND material_id IS NOT NULL AND scanned_at < ? GROUP BY machine_id) x ON x.max_id = s.id
             LEFT JOIN users u ON u.id = s.user_id LEFT JOIN " . self::resinTable() . ' r ON r.id = s.material_id'
        );
        $stmt->execute([$end]);
        $in = $stamp = [];
        foreach ($stmt as $r) {
            $at = strtotime((string) $r['scanned_at']);
            $stamp[(int) $r['machine_id']] = $at;
            $in[(int) $r['machine_id']] = [
                'id' => (int) $r['material_id'], 'sack' => $r['form'] ?? (self::parseResinQr((string) $r['qr_code'])['type'] ?? null),
                'name' => $r['name'] === null ? null : (string) $r['name'], 'time' => date('H:i', $at), 'at' => date('M j, H:i', $at),
                'by' => $r['scanned_by'] === null ? null : (string) $r['scanned_by'],
            ];
        }

        // Since the Scanner is off (2026-12-04) the TC22 scanner loads the sacks: its LOAD rows in molding_resin.molding_movements
        // (machine code, resin id, form, MH name). The newer of the two wins, so the old scans still count until a LOAD comes.
        try {
            $mv = StockService::table('molding_movements');
            $stmt = Database::connection()->prepare(
                'SELECT m.id AS machine_id, v.resin_id, v.form, v.created_at, v.employee_name, r.partcode AS name FROM ' . $mv . ' v
                 JOIN (SELECT MAX(id) AS max_id FROM ' . $mv . " WHERE action = 'LOAD' AND machine_code IS NOT NULL AND created_at < ? GROUP BY machine_code) x ON x.max_id = v.id
                 JOIN " . self::machinesTable() . ' m ON m.code = v.machine_code COLLATE utf8mb4_unicode_ci
                 LEFT JOIN ' . self::resinTable() . ' r ON r.id = v.resin_id'
            );
            $stmt->execute([$end]);
            foreach ($stmt as $r) {
                $at = strtotime((string) $r['created_at']);
                if ($at >= ($stamp[(int) $r['machine_id']] ?? 0)) {
                    $in[(int) $r['machine_id']] = [
                        'id' => (int) $r['resin_id'], 'sack' => $r['form'] === null ? null : (string) $r['form'],
                        'name' => $r['name'] === null ? null : (string) $r['name'], 'time' => date('H:i', $at), 'at' => date('M j, H:i', $at),
                        'by' => $r['employee_name'] === null ? null : (string) $r['employee_name'],
                    ];
                }
            }
        } catch (PDOException) {
            // no molding_movements on this server (or no SELECT on it): the Scanner's own scans only
        }

        return $in;
    }

    /**
     * The run running now on a machine, for the Scanner and the Dashboard (the user, 2026-12-02, 4AS18iA: "kung saan may
     * total produced ... yun na ang nag run"): the LAST run in plan order whose part has boxes this shift (the next run with
     * Total Produced took over); no box yet = the first run.
     * @param array $produced this machine's produced() entry, keyed by normPart
     */
    private static function runNow(array $planned, array $produced): ?array
    {
        $now = $planned[0] ?? null;
        foreach ($planned as $p) {
            if ($p['part_code'] !== null && isset($produced[self::normPart((string) $p['part_code'])])) {
                $now = $p;
            }
        }

        return $now;
    }

    /** One run's last scan with what is wrong in it (null = the same as the plan) and the typed part's name. */
    private static function runScan(array $scan, array $planned, array $items, array $partNames): array
    {
        [$why, $checked] = self::lastWrong(array_values(array_filter($planned, fn (array $p) => $p['run'] === $scan['run'])) ?: $planned, $scan, []);

        return $checked + ['why' => $why, 'part_name' => self::scannedName($scan, $items, $partNames)];
    }

    /**
     * The Name of the part the MH typed, for the Running card of /board (the user's request, 2026-11-18): the planned
     * run's name (with its mold number, like the Plan card) when the typed code is a planned part of this machine,
     * else the name in the parts master, else null.
     */
    private static function scannedName(array $scan, array $items, array $partNames): ?string
    {
        if ($scan['part'] === null) {
            return null; // a scan from before the part step
        }
        $code = self::normPart($scan['part']);
        $same = array_values(array_filter($items, fn (array $i) => $i['part_code'] !== null && self::normPart($i['part_code']) === $code));
        $run = array_values(array_filter($same, fn (array $i) => $i['id'] === $scan['run']))[0] ?? $same[0] ?? null;

        return $run !== null ? PlannerService::sheetName($run['part_name'], $run['mold']) : ($partNames[$code] ?? null);
    }

    /** Typed part codes (normalized) => part name from the parts master, read only (SELECT); one query for the board. */
    private static function partNames(array $typed): array
    {
        $wanted = array_flip(array_map([self::class, 'normPart'], array_filter($typed, 'is_string')));
        if ($wanted === []) {
            return [];
        }
        $names = [];
        foreach (Database::connection()->query('SELECT partcode, partname FROM ' . self::partsTable()) as $row) {
            $code = self::normPart((string) $row['partcode']);
            if (isset($wanted[$code]) && !isset($names[$code])) {
                $names[$code] = trim((string) $row['partname']);
            }
        }

        return $names;
    }

    /**
     * The parts registered for a machine, in any mold (planner_masterlist.machines, the user 2026-12-03; was
     * production_monitoring.part_machine_approvals): the Scanner's part dropdown, sorted by part code. id = the
     * planner_masterlist row of its first mold, code = without the mold number ("1580906-00"), name without "#N".
     * @return list<array{id:int,code:string,name:string,material:?string}>
     */
    public static function approvedParts(string $machineCode): array
    {
        $keys = self::registry()[strtoupper($machineCode)] ?? [];
        $rows = [];
        foreach (Database::connection()->query('SELECT id, part_code AS partcode, part_key, part_name AS partname, material FROM planner_masterlist ORDER BY part_code, mold, id') as $r) {
            if (isset($keys[$r['part_key']]) && !isset($rows[$r['part_key']])) { // one line per part, whatever its molds
                $r['partname'] = preg_replace('/\s*#\d+\s*$/', '', (string) $r['partname']);
                $rows[$r['part_key']] = $r;
            }
        }
        $rows = array_values($rows);
        // plus the parts the super admin approved for this machine in Settings -> Approvals (this system only)
        $have = array_flip(array_map(fn (array $r) => self::normPart((string) $r['partcode']), $rows));
        foreach (PartApprovals::approvedFor($machineCode) as $a) {
            if (!isset($have[$a['part_key']])) {
                $rows[] = ['id' => 0, 'partcode' => $a['part_code'], 'partname' => $a['part_name'] ?? 'Not in the parts list', 'material' => null];
            }
        }
        usort($rows, fn (array $a, array $b) => strcmp((string) $a['partcode'], (string) $b['partcode']));
        $count = array_count_values(array_map(fn (array $r) => self::normPart((string) $r['partcode']), $rows));

        return array_map(fn (array $r) => [
            'id'       => (int) $r['id'],
            'code'     => PlannerService::sheetCode((string) $r['partcode'], null),
            'name'     => trim((string) $r['partname']),
            'material' => $count[self::normPart((string) $r['partcode'])] > 1 ? trim((string) $r['material']) : null,
        ], $rows);
    }

    /**
     * scan_logs.part_registered of the scan just saved: 1 = the typed part is registered for the machine at this moment,
     * 0 = not (the user's request, 2026-11-19: visible in the database itself). Before migration 016 the column does not
     * exist and this is skipped, so scanning keeps working.
     */
    private static function markRegistered(int $scanId, array $machine, string $partCode, ?string $mold = null): void
    {
        if ($partCode === '') {
            return; // no part code: stays NULL
        }
        try {
            Database::connection()->prepare('UPDATE scan_logs SET part_registered = ? WHERE id = ?')
                ->execute([self::isApproved($machine['code'], $partCode, $mold) ? 1 : 0, $scanId]);
        } catch (PDOException) {
            // migration 016 not run yet
        }
    }

    /** A saved scan (or a planned run) of a part not registered for the machine goes to Settings -> Approvals. */
    public static function requestApproval(array $machine, string $partCode, int $userId, ?string $mold = null): void
    {
        if ($partCode === '' || self::isApproved($machine['code'], $partCode, $mold)) { // an approval itself covers every mold
            return;
        }
        $key = self::normPart($partCode);
        PartApprovals::record($machine, $key, PlannerService::sheetCode($partCode, null), self::partNames([$partCode])[$key] ?? null, $userId);
    }

    /**
     * Registered = machine code (UPPER) => part key => [mold => true] from planner_masterlist.machines (per part + mold, the
     * user 2026-12-03), or => true (every mold) when approved in Settings -> Approvals. Read once per request.
     */
    private static function registry(): array
    {
        static $map = null;
        if ($map !== null) {
            return $map;
        }
        $map = [];
        foreach (Database::connection()->query("SELECT part_key, mold, machines FROM planner_masterlist WHERE machines <> ''") as $r) {
            foreach (preg_split('/[\s,;\/]+/', strtoupper((string) $r['machines']), -1, PREG_SPLIT_NO_EMPTY) as $machine) {
                $map[$machine][(string) $r['part_key']][(int) $r['mold']] = true; // UPPER: "4AS5IA" and "4AS5iA" are one machine
            }
        }
        foreach (PartApprovals::byMachine('approved') as $machine => $keys) {
            foreach ($keys as $key => $_) {
                $map[strtoupper((string) $machine)][(string) $key] = true;
            }
        }

        return $map;
    }

    /**
     * Is the part listed for the machine in $map (registry(), or PartApprovals::byMachine: part key => true)?
     * A Mold # counts when that mold lists the machine, or the part's no-mold row (0) does; no Mold # = any mold.
     */
    private static function listedOn(array $map, string $machineCode, string $partCode, ?string $mold): bool
    {
        $molds = $map[strtoupper($machineCode)][self::normPart($partCode)] ?? null;
        $m = (int) ltrim((string) $mold, '#');

        return $molds === true || (is_array($molds) && ($m === 0 || isset($molds[$m]) || isset($molds[0])));
    }

    /** null when no part code was typed (an older scan); else whether the part (+ mold) is in the map for the machine. */
    private static function approvedOn(array $approvals, string $machineCode, ?string $partCode, ?string $mold = null): ?bool
    {
        return $partCode === null ? null : self::listedOn($approvals, $machineCode, $partCode, $mold);
    }

    /** Is the part (+ Mold #) registered for the machine (planner_masterlist machines, or approved in Settings -> Approvals)? */
    public static function isApproved(string $machineCode, string $partCode, ?string $mold = null): bool
    {
        return self::normPart($partCode) !== '' && self::listedOn(self::registry(), $machineCode, $partCode, $mold);
    }

    public static function normPart(string $code): string
    {
        return strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', (string) preg_replace('/\s*#.*$/', '', $code)));
    }

    /** plan_items ids with any saved scan in this shift (invalid QR codes left out). */
    private static function scannedRuns(string $date, string $shift): array
    {
        $stmt = Database::connection()->prepare("SELECT DISTINCT plan_item_id FROM scan_logs WHERE date_scanned = ? AND shift = ? AND plan_item_id IS NOT NULL AND result <> 'invalid'");
        $stmt->execute([$date, $shift]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** A scanned mold as it is shown: "#3"; null for 0 (no mold shows nothing, the user 2026-11-24) or none saved. */
    public static function moldLabel(?string $mold): ?string
    {
        $norm = self::normMold($mold);

        return $norm === '' || $norm === '0' ? null : '#' . trim((string) $mold, " #");
    }

    /** A mold number to compare: "#03", " 3" and "3" are the same. */
    public static function normMold(?string $mold): string
    {
        $flat = preg_replace('/[^0-9A-Z]/', '', strtoupper((string) $mold));

        return ltrim($flat, '0') === '' && $flat !== '' ? '0' : ltrim($flat, '0');
    }

    /**
     * ok | wrong for a typed mold against the run's planned one. A run with no Mold # in the plan is mold 0 (no mold;
     * the user, 2026-11-24: "dagdagan mo nalang ng 0 if wala mold"). null = nothing to check: no run, or no mold typed
     * (scans from before the mold step).
     */
    private static function moldResult(?array $run, string $mold): ?string
    {
        if ($run === null || self::normMold($mold) === '') {
            return null;
        }
        $planned = self::normMold($run['mold'] ?? null);
        $planned = $planned === '' ? '0' : $planned;

        return self::normMold($mold) === $planned ? 'ok' : 'wrong';
    }

    /**
     * Sack QR: material id | standard kg | type letter | sack number, e.g. 112|25.00|V|3394.
     * @return array{id:int,kg:string,type:string,serial:string}|null
     */
    public static function parseResinQr(string $qr): ?array
    {
        $parts = explode('|', trim($qr));
        if (count($parts) !== 4 || !ctype_digit($parts[0]) || !is_numeric($parts[1]) || $parts[2] === '' || $parts[3] === '') {
            return null;
        }

        return ['id' => (int) $parts[0], 'kg' => $parts[1], 'type' => $parts[2], 'serial' => $parts[3]];
    }

    /**
     * Compares the scanned resin id with the materials planned for the machine today, logs the scan, and returns
     * result = ok | wrong | unknown_resin | invalid. A machine can have several planned materials
     * (two parts, or a blend): the resin is OK when its id is any one of them. Returns null, and logs nothing,
     * when the machine has no plan today: scanning is not allowed without a plan.
     * @param array{id:int,code:string} $machine
     */
    public static function checkResin(array $machine, string $qr, int $userId): ?array
    {
        $db = Database::connection();
        $planned = self::plannedMaterials((int) $machine['id']);
        $unplanned = $planned === [];
        if ($unplanned && !AppSettings::on('scan_without_plan')) {
            return null; // no plan, no scan: nothing is logged (the default; Settings → General "Scan without a plan", 2026-12-04)
        }
        $resin = self::parseResinQr($qr);
        $name = null;
        // The QR's sack number, kg and form, saved on the scan (migration 033, the user 2026-12-02)
        $sackFields = $resin === null ? [null, null, null] : [mb_substr($resin['serial'], 0, 20), round((float) $resin['kg'], 2), strtoupper(substr($resin['type'], 0, 1))];

        if ($resin !== null) {
            $stmt = $db->prepare('SELECT partcode FROM ' . self::resinTable() . ' WHERE id = ?');
            $stmt->execute([$resin['id']]);
            $found = $stmt->fetch();
            $name = $found === false ? null : (string) $found['partcode'];
        }
        // A sack is loaded once: a sack_no already loaded (Same as plan or saved without a plan, any machine) is refused and
        // nothing is saved (the user, 2026-12-02: "kahit magkaparehas ng sack_no dapat bawal yun"). A "Do not load" scan
        // does not count, so that sack can still be loaded on the right machine.
        if ($resin !== null && $sackFields[0] !== '' && ($loaded = self::loadedSack($sackFields[0])) !== null) {
            return ['result' => 'duplicate', 'resin' => $resin + ['name' => $name], 'duplicate' => $loaded, 'machine_sacks' => self::machineSackCount((int) $machine['id'])];
        }
        if ($unplanned) { // the switch is on: saved as "No plan", not checked against anything; no stock is taken (only a Same as plan sack is)
            $result = $resin === null ? 'invalid' : ($name === null ? 'unknown_resin' : 'no_plan');
            $shift = self::$scanShift ?? Shift::current();
            $db->prepare('INSERT INTO scan_logs (user_id, machine_id, material_id, result, qr_code, sack_no, kg, form, date_scanned, shift) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$userId, $machine['id'], $name === null ? null : $resin['id'], $result, $qr, ...$sackFields, $shift['date'], $shift['key']]);

            return [
                'result' => $result,
                'progress' => ['done' => 0, 'total' => 0],
                'resin' => $resin === null ? null : $resin + ['name' => $name],
                'planned' => [],
                'stock' => null,
                'scan_id' => (int) $db->lastInsertId(),
                'machine_sacks' => self::machineSackCount((int) $machine['id']),
            ];
        }

        // The run of the sack (the user, 2026-12-02, 4AS18iA): the LAST run in plan order whose part has Total Produced this
        // shift (a next run with boxes means it took over); no box yet = the first run. The Dashboard uses the same rule (runNow).
        $shift = self::$scanShift ?? Shift::current();
        $run = self::runNow($planned, self::produced($shift['date'], $shift['key'])[strtoupper((string) $machine['code'])] ?? []);
        $box = self::lastBox($machine['code']);
        $boxRuns = $box !== null && self::normPart((string) $run['part_code']) === self::normPart($box['part']) ? [$run] : []; // the box's mold only when the last box is this run's part

        // Part and mold are saved from that run (the box's mold when there is one) and count as ok: a good sack makes the run done
        $partCode = (string) ($run['part_code'] ?? '');
        $mold = $boxRuns !== [] ? $box['mold'] : (($run['mold'] ?? '') === '' ? '0' : (string) $run['mold']);
        $part = $partCode === '' ? null : 'ok';
        $moldResult = self::moldResult($run, $mold); // the box's mold vs the run's Mold # (0 = none): wrong = Mold mismatch, kept for Alerts (the user, 2026-12-02)
        $plannedIds = array_merge(...array_column($planned, 'ids'));
        $allowed = $run['ids'];
        $result = match (true) {
            $resin === null => 'invalid',
            $name === null => 'unknown_resin',
            in_array($resin['id'], $allowed, true) => 'ok',
            default => 'wrong',
        };

        $shift = self::$scanShift ?? Shift::current();
        $db->prepare('INSERT INTO scan_logs (user_id, machine_id, plan_item_id, material_id, result, qr_code, sack_no, kg, form, date_scanned, shift, planned_ids, part_code, part_result, mold, mold_result) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$userId, $machine['id'], $run['run'] ?? null, $name === null ? null : $resin['id'], $result, $qr, ...$sackFields, $shift['date'], $shift['key'], $plannedIds === [] ? null : implode(',', $plannedIds), $partCode === '' ? null : $partCode, $part, $mold === '' ? null : $mold, $moldResult]);
        $scanId = (int) $db->lastInsertId();

        self::markRegistered($scanId, $machine, $partCode, $run['mold'] ?? null); // the plan's part + Mold #: the Plan already sent it to Approvals
        // Same as plan = loaded: OUT of the molding_resin stock as BLEND_OUT; a "Do not load" sack is never taken out (2026-12-02)
        $stock = $result === 'ok' ? StockService::issue($machine, $resin, $scanId) : null;
        $after =self::plannedMaterials((int) $machine['id']); // again, now with this scan counted

        return [
            'result'  => $result,
            'progress' => ['done' => count(array_filter($after, fn (array $p) => $p['scanned'])), 'total' => count($after)],
            'resin'   => $resin === null ? null : $resin + ['name' => $name],
            'part_result' => $part,
            'mold_result' => $moldResult,
            'mold_plan' => ($run['mold'] ?? '') === '' ? '0' : $run['mold'], // no Mold # in the plan = 0
            'run'     => $run['run'], // the run this scan was for: the run to scan now
            'part'    => $partCode, // as saved, taken from the run
            'mold'    => $mold,
            // The resin that would have been right: the one of that run.
            'needs'   => $run['id'] === null ? $run['name'] : $run['id'] . ' · ' . $run['name'],
            'planned' => self::runs((int) $machine['id']),
            'stock'   => $stock, // null (not loaded) or {status: issued | already | failed, kg, balance}
            'scan_id' => $scanId, // the scan_logs row (the Lab's Scanner run-through lists it for Clear all)
            'machine_sacks' => self::machineSackCount((int) $machine['id']),
        ];
    }

    /**
     * How many sacks of the material now in the machine were loaded (Same as plan, or saved without a plan) and their kg,
     * for the Scanner's result (the user, 2026-12-02: "kung ilang sack na na sscan"; the same material scanned again only
     * adds sacks and kg, across shifts; another material starts the count over).
     * @return array{n: int, kg: float}
     */
    /** @return array{machine: string, at: string}|null where and when this sack_no was loaded, null = never */
    private static function loadedSack(string $sackNo): ?array
    {
        $stmt = Database::connection()->prepare("SELECT m.code, s.scanned_at FROM scan_logs s JOIN " . self::machinesTable() . " m ON m.id = s.machine_id WHERE s.sack_no = ? AND s.result IN ('ok', 'no_plan') ORDER BY s.id DESC LIMIT 1");
        $stmt->execute([$sackNo]);
        $row = $stmt->fetch();

        return $row === false ? null : ['machine' => (string) $row['code'], 'at' => date('M j, H:i', strtotime((string) $row['scanned_at']))];
    }

    private static function machineSackCount(int $machineId): array
    {
        // shortcut: the newest 500 loaded sacks are read; a longer unbroken run of one material shows 500 at most.
        $stmt = Database::connection()->prepare("SELECT material_id, qr_code, sack_no FROM scan_logs WHERE machine_id = ? AND result IN ('ok', 'no_plan') AND material_id IS NOT NULL ORDER BY id DESC LIMIT 500");
        $stmt->execute([$machineId]);
        $n = 0;
        $kg = 0.0;
        $material = null;
        $seen = [];
        foreach ($stmt->fetchAll() as $r) {
            $material ??= $r['material_id'];
            if ($r['material_id'] !== $material) {
                break; // the sack before was another material: the count starts after it
            }
            if ($r['sack_no'] !== null && isset($seen[$r['sack_no']])) {
                continue; // one sack once: scans saved twice before the duplicate block (2026-12-02)
            }
            $seen[(string) $r['sack_no']] = true;
            $n++;
            $kg += (float) (self::parseResinQr((string) $r['qr_code'])['kg'] ?? 0);
        }

        return ['n' => $n, 'kg' => $kg];
    }
}
