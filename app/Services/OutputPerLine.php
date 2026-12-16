<?php

declare(strict_types=1);

/**
 * Output per line (the leaders' Excel, 2026-12-16): one row per machine + part of a date, DS and NS. Read only. Output,
 * cycle time, cavity and operator from `box_scans`; NG, downtime, conversion time and approved values from
 * production_monitoring; OR = output ÷ (hours × 3600 ÷ actual cycle time × actual cavity). Choices: app/Config/output.php.
 * Where each column comes from: docs/features/output.md.
 */
final class OutputPerLine
{
    private const SUM = ['day', 'night', 'total', 'per_day']; // added up in the Total row, with every ng_ and dt column

    public static function config(): array
    {
        static $config = null;

        return $config ??= require __DIR__ . '/../Config/output.php';
    }

    /**
     * @param list<array{shift:string, machine:string, part_code:string, part_name:?string, mold:?string, target:?string}> $runs
     * @param list<array{shift:string, machine:string, part_code:string, part_name:?string, pcs:int|string, ct:mixed, cavity:mixed, operator?:?string}> $boxes
     * @param array{day:float|int, night:float|int}|null $passed each shift's hours so far (shiftHours); 0 = not started
     * @param array{ng?:list<array>, down?:list<array>, conv?:list<array>, std?:list<array>, cavity?:array<string,int>} $logs
     * @return array{rows:list<array>, total:array}
     */
    public static function build(array $runs, array $boxes, ?array $passed = null, array $logs = []): array
    {
        $config = self::config();
        $passed ??= [Shift::DAY => $config['shift_hours'], Shift::NIGHT => $config['shift_hours']];
        $reasons = array_keys($config['downtime']);
        $prefixes = array_map(fn (array $g) => $g[1], $config['ng']);

        $rows = [];
        $row = function (string $machine, string $code, ?string $name) use (&$rows): string {
            $key = strtoupper($machine) . '|' . ScanService::normPart($code);
            $rows[$key] ??= ['machine' => $machine, 'part_code' => $code, 'part_name' => (string) $name, 'mold' => [], 'target' => '', 'planned' => false,
                'shifts' => [], 'day' => 0, 'night' => 0, 'ct_sum' => 0.0, 'ct_pcs' => 0, 'cavity' => 0, 'operators' => [], 'down' => ['day' => [], 'night' => []]];

            return $key;
        };
        $shiftOf = fn (array $r) => $r['shift'] === Shift::NIGHT ? Shift::NIGHT : Shift::DAY;

        foreach ($runs as $r) {
            $k = $row($r['machine'], $r['part_code'], $r['part_name']);
            $rows[$k]['planned'] = true;
            $rows[$k]['shifts'][$r['shift']] = true;
            $mold = ltrim(trim((string) $r['mold']), '# ');
            if ($mold !== '' && $mold !== '0') {
                $rows[$k]['mold'][$mold] = "#$mold";
            }
            if (trim((string) $r['target']) !== '') {
                $rows[$k]['target'] = trim((string) $r['target']); // runs come Day first, so the Night plan's wins
            }
            if (($r['status'] ?? '') === 'ds_conversion') {
                $rows[$k]['ds_conv'] = true; // D.S. CONVERSION in either shift's plan: green, as in the leaders' sheet (the user, 2026-12-16)
            }
        }
        foreach ($boxes as $b) {
            $pcs = (int) $b['pcs'];
            if ($pcs <= 0) {
                continue;
            }
            $k = $row($b['machine'], $b['part_code'], $b['part_name']);
            $shift = $shiftOf($b);
            $rows[$k]['shifts'][$shift] = true;
            $rows[$k][$shift] += $pcs;
            if ((float) $b['ct'] > 0) {
                $rows[$k]['ct_sum'] += (float) $b['ct'] * $pcs; // weighted by pieces
                $rows[$k]['ct_pcs'] += $pcs;
            }
            $rows[$k]['cavity'] = max($rows[$k]['cavity'], (int) $b['cavity']);
            foreach (array_filter(array_map('trim', explode(',', (string) ($b['operator'] ?? '')))) as $name) {
                $rows[$k]['operators'][$name] = $name;
            }
        }
        foreach ($logs['ng'] ?? [] as $l) {
            $k = $row($l['machine'], $l['part_code'], $l['part_name']);
            $col = 'ng_' . $shiftOf($l) . '_' . self::match((string) $l['type'], $prefixes, 'process');
            $rows[$k][$col] = ($rows[$k][$col] ?? 0) + (int) $l['qty'];
        }
        foreach ($logs['down'] ?? [] as $l) {
            $k = $row($l['machine'], $l['part_code'], $l['part_name']);
            $mins = (int) $l['mins'];
            $col = 'dt' . array_search(self::match((string) $l['reason'], $config['downtime'], 'Other'), $reasons, true);
            $rows[$k][$col] = ($rows[$k][$col] ?? 0) + $mins / 60;
            $rows[$k]['downtime'] = ($rows[$k]['downtime'] ?? 0) + $mins / 60;
            $shift = $shiftOf($l);
            $text = strtoupper(trim((string) $l['reason']));
            $rows[$k]['down'][$shift][$text] = ($rows[$k]['down'][$shift][$text] ?? 0) + $mins;
        }
        foreach ($logs['conv'] ?? [] as $l) {
            $k = $row($l['machine'], $l['part_code'], $l['part_name']);
            $rows[$k]['masspro'] = date('H:i', strtotime((string) $l['at']));
        }
        $std = [];
        foreach ($logs['std'] ?? [] as $s) { // cycle_time_entries: a value left empty or 0 is not set
            $key = strtoupper((string) $s['machine']) . '|' . ScanService::normPart((string) $s['part_code']);
            $std[$key] = array_filter($s, fn ($v) => $v !== null && $v !== '' && !(is_numeric($v) && (float) $v === 0.0)) + ($std[$key] ?? []);
        }

        foreach ($rows as $key => &$r) {
            $s = $std[$key] ?? [];
            $r['shifts'] = array_filter($r['shifts'], fn (bool $v, string $shift) => $passed[$shift] > 0, ARRAY_FILTER_USE_BOTH);
            $mold = (string) array_key_first($r['mold']);
            $r['mold'] = implode(', ', $r['mold']);
            $r['code'] = trim($r['part_code'] . ' ' . $r['mold']);
            $r['total'] = $r['day'] + $r['night'];
            $r['ct'] = $r['ct_pcs'] ? round($r['ct_sum'] / $r['ct_pcs'], 2) : null;
            $r['cavity'] = $r['cavity'] ?: null;
            $perHour = $r['ct'] && $r['cavity'] ? 3600 / $r['ct'] * $r['cavity'] : null;
            $r['hours'] = (float) ($s['actual_hours'] ?? round(array_sum(array_intersect_key($passed, $r['shifts'])), 2));
            $r['per_day'] = $perHour && $r['hours'] > 0 ? (int) round($perHour * $r['hours']) : null;
            foreach ([Shift::DAY => 'or_day', Shift::NIGHT => 'or_night'] as $shift => $col) {
                $r[$col] = $perHour && isset($r['shifts'][$shift]) ? $r[$shift] / ($perHour * $passed[$shift]) : null;
            }
            $r['or'] = $r['per_day'] ? $r['total'] / $r['per_day'] : null;
            $r['or_target'] = $config['or_target'];
            $r['operator_target'] = $config['operator_target'];
            $r['conversion_on'] = $config['conversion_hours'][strtoupper($r['machine'])] ?? 0;
            $r['std_ct'] = $s['ct'] ?? ($logs['ct'][$key] ?? null);
            $r['std_cavity'] = $s['cavity'] ?? ($logs['cavity'][ScanService::normPart($r['part_code']) . '|' . (int) $mold] ?? null);
            // the sheet's formula: 12 for CONT., else the second target ÷ (3600 ÷ standard cycle time × cavity)
            $second = stripos($r['target'], 'CONT') !== false ? 0 : (int) preg_replace('/\D/', '', (string) strstr($r['target'], '/'));
            $r['plan_hours'] = $s['plan_hours'] ?? (stripos($r['target'], 'CONT') !== false ? $config['shift_hours']
                : ($second && $r['std_ct'] && $r['std_cavity'] ? round($second / (3600 / $r['std_ct'] * $r['std_cavity']), 2) : null));
            $r['masspro'] ??= $s['masspro'] ?? null;
            $r['operator'] = implode(', ', $r['operators']);
            [$first, $second] = array_pad(array_map('trim', explode('/', $r['target'], 2)), 2, '');
            $cont = stripos($second, 'CONT') !== false; // only CONT. goes to TARGET PLAN (DS/NS); "10 000 / 30 000" stays whole (the user, 2026-12-16)
            $r['target_plan'] = $cont ? preg_replace('/\s*PCS$/i', '', $first) : $r['target'];
            $r['target_dsns'] = $cont ? 'CONT.' : '';
            foreach (['day', 'night'] as $shift) {
                arsort($r['down'][$shift]);
                $r["down_$shift"] = implode('; ', array_map(fn (string $t, int $m) => "$t {$m}m", array_keys($r['down'][$shift]), $r['down'][$shift]));
            }
            unset($r['shifts'], $r['ct_sum'], $r['ct_pcs'], $r['operators'], $r['down']);
        }
        unset($r);

        $total = array_fill_keys(self::SUM, 0) + ['with_plan' => 0];
        foreach ($rows as $r) {
            foreach ($r as $col => $v) {
                if (in_array($col, self::SUM, true) || self::adds($col)) {
                    $total[$col] = ($total[$col] ?? 0) + $v;
                }
            }
            $total['with_plan'] += $r['per_day'] ? $r['total'] : 0;
        }
        $total['or'] = $total['per_day'] ? $total['with_plan'] / $total['per_day'] : null;

        return ['rows' => array_values($rows), 'total' => $total];
    }

    private static function adds(string $col): bool
    {
        return str_starts_with($col, 'ng_') || $col === 'downtime' || preg_match('/^dt\d+$/', $col) === 1;
    }

    /** The group whose prefix starts the logged text (the longest prefix wins), else $other. */
    private static function match(string $text, array $groups, string $other): string
    {
        $text = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $text));
        [$best, $length] = [$other, 0];
        foreach ($groups as $group => $prefixes) {
            foreach ($prefixes as $p) {
                if (strlen($p) > $length && str_starts_with($text, $p)) {
                    [$best, $length] = [(string) $group, strlen($p)];
                }
            }
        }

        return $best;
    }

    /**
     * The leaders' sheet, column by column, in its order and with its header texts (the user, 2026-12-16: "same as the
     * Excel"). A column without `v` has no source yet and shows "—".
     * @return list<array{h:list<string>, v:?string, f:string, t:?string}> h = header path (up to 3 rows, '' = blank cell),
     *         v = the row's field, f = text | int | dec | pct, t = the TOTAL row: 'sum' | 'count' | a label | null
     */
    public static function columns(): array
    {
        $config = self::config();
        $col = fn (array $h, ?string $v = null, string $f = 'int', ?string $t = null) => ['h' => $h, 'v' => $v, 'f' => $f, 't' => $t];
        $list = [$col(['PART NAME'], 'part_name', 'text'), $col(['PARTCODE'], 'code', 'text'),
            $col(['TOTAL OUTPUT', 'DS'], 'day', 'int', 'sum'), $col(['TOTAL OUTPUT', 'NS'], 'night', 'int', 'sum')];
        foreach (['DS' => 'day', 'NS' => 'night'] as $g => $shift) {
            foreach ($config['ng'] as $key => [$label]) {
                $list[] = $col(['', $g, $label], "ng_{$shift}_$key");
            }
        }
        array_push($list,
            $col(['TARGET PLAN'], 'target_plan', 'text', 'TOTAL'), $col(['TARGET PLAN (DS/NS)'], 'target_dsns', 'text'),
            $col(['CONVERSION ON HOURS'], 'conversion_on', 'dec'), $col(['ACTUAL OUTPUT'], 'total', 'int', 'sum'), $col(['PLAN PER DAY'], 'per_day', 'int', 'sum'),
            $col(['ACTUAL CAVITY'], 'cavity'), $col(['ACTUAL CYCLE TIME'], 'ct', 'dec'), $col(['CAVITY'], 'std_cavity'), $col(['CYCLE TIME'], 'std_ct', 'dec'),
            $col(['DOWNTIME MONITORING', 'DAYSHIFT'], 'down_day', 'text'), $col(['DOWNTIME MONITORING', 'NIGHTSHIFT'], 'down_night', 'text'), $col(['ACTION TAKEN']),
            $col(['PLAN WORKING HOURS'], 'plan_hours', 'dec'), $col(['WORKING HOURS'], 'hours', 'dec'),
            $col(['OR %', 'TARGET'], 'or_target', 'pct'), $col(['OR %', 'ACTUAL'], 'or', 'pct'), $col(['OR %', 'DS'], 'or_day', 'pct'), $col(['OR %', 'NS'], 'or_night', 'pct'),
            $col(['DOWNTIME'], 'downtime', 'dec'), $col(['MASSPRO (MP)'], 'masspro', 'text', 'TOTAL DOWNTIME'), $col(['MACHINE STOP']),
            $col(['START UP / CONVERSION TIME']), $col(['STOPPAGE']));
        foreach (array_keys($config['downtime']) as $i => $reason) {
            if ($reason !== 'Other') {
                $list[] = $col([$reason], "dt$i", 'dec', 'sum');
            }
        }
        array_push($list, $col(['OPERATOR'], 'operator', 'text', 'count'), $col(['PROCESS NAME']), $col(['CYCLE TIME'], 'ct', 'dec', 'sum'),
            $col(['WORKING HOURS'], 'hours', 'dec', 'sum'), $col(['PLAN'], 'per_day', 'int', 'sum'), $col(['OUTPUT'], 'total', 'int', 'sum'),
            $col(['TARGET'], 'operator_target', 'pct'), $col(['ACTUAL'], 'or', 'pct', 'or'));

        return $list;
    }

    /**
     * The three header rows of the sheet: neighbours with the same parents share a cell, a short path reaches down to the
     * bottom. The page and the download both draw it.
     * @return list<list<array{0:string, 1:int, 2:int, 3:int}>> per row: [label, first column (index in columns()), columns, rows]
     */
    public static function header(): array
    {
        $columns = self::columns();
        $head = [[], [], []];
        foreach ($columns as $i => $c) {
            foreach ($c['h'] as $level => $label) {
                $path = array_slice($c['h'], 0, $level + 1);
                if ($level === count($c['h']) - 1) {
                    $head[$level][] = [$label, $i, 1, 3 - $level];
                } elseif (array_slice($columns[$i - 1]['h'] ?? [], 0, $level + 1) !== $path) {
                    $span = count(array_filter($columns, fn (array $x) => count($x['h']) > $level + 1 && array_slice($x['h'], 0, $level + 1) === $path));
                    $head[$level][] = [$label === '' ? 'NG' : $label, $i, $span, 1];
                }
            }
        }

        return $head;
    }

    /** The TOTAL row's cell of a column. */
    public static function totalValue(array $column, array $rows, ?float $or = null): string|int|float|null
    {
        if ($column['t'] === 'or') { // the sheet adds the percentages up here, which means nothing: the line's OR instead
            return self::value($column, ['or' => $or]);
        }
        if ($column['t'] !== 'sum' && $column['t'] !== 'count') {
            return $column['t'];
        }
        $values = array_filter(array_map(fn (array $r) => self::value($column, $r), $rows), fn ($v) => $v !== null);

        return $column['t'] === 'count' ? count($values) : ($values ? round(array_sum($values), 2) : null);
    }

    /** Red in the Excel: an OR under its target (95 %), the operator's ACTUAL under 84 %. */
    public static function isLow(array $column, string|int|float|null $value): bool
    {
        if ($value === null || $column['f'] !== 'pct' || !str_starts_with((string) $column['v'], 'or') || $column['v'] === 'or_target') {
            return false;
        }

        return $value < ($column['h'] === ['ACTUAL'] ? 84 : self::config()['or_target'] * 100);
    }

    /** A cell's value for one row (or the total row): text, a number (percent already × 100), or null = nothing to show. */
    public static function value(array $column, array $row): string|int|float|null
    {
        $v = $column['v'] === null ? null : ($row[$column['v']] ?? null);
        if ($v === null || $v === '') {
            return null;
        }

        return match ($column['f']) {
            'pct' => round($v * 100, 1),
            'dec' => round((float) $v, 2),
            'int' => (int) $v,
            default => (string) $v,
        };
    }

    /** @return array{day:float, night:float} the hours of a date's two shifts that have passed, 0 to 12 */
    public static function shiftHours(string $date, int $now): array
    {
        $hours = [];
        foreach ([Shift::DAY, Shift::NIGHT] as $key) {
            $start = strtotime(Shift::bounds(Shift::of($date, $key))[0]);
            $hours[$key] = max(0, min(self::config()['shift_hours'], ($now - $start) / 3600));
        }

        return $hours;
    }

    /** @return array<string, list<string>> line name => its machine codes, in the Board's order */
    public static function lines(): array
    {
        $lines = [];
        foreach (Database::connection()->query('SELECT l.name AS line, m.code FROM ' . ScanService::machinesTable() . ' m JOIN production_lines l ON l.id = m.line_id WHERE m.is_active = 1 ORDER BY l.id, m.sort_order') as $r) {
            $lines[$r['line']][] = $r['code'];
        }

        return $lines;
    }


    /**
     * A date's table of one line: rows in the machines' order. `error` = production_monitoring could not be read.
     * @param list<string> $machines the line's codes
     */
    public static function forDate(string $date, array $machines): array
    {
        $db = Database::connection();
        $order = array_flip(array_map('strtoupper', $machines));
        $read = function (string $sql) use ($db, $order, $date): array {
            $stmt = $db->prepare($sql);
            $stmt->execute([$date]);

            return array_values(array_filter($stmt->fetchAll(), fn (array $r) => isset($order[strtoupper((string) $r['machine'])])));
        };
        $runs = $read('SELECT p.shift, m.code AS machine, p.part_code, p.part_name, p.mold, p.target, p.status FROM plan_items p JOIN ' . ScanService::machinesTable() . ' m ON m.id = p.machine_id
            WHERE p.plan_date = ? AND p.is_draft = 0 AND p.part_code <> \'\' ORDER BY p.shift, p.sort_order, p.id');

        $logs = ['cavity' => []];
        foreach ($db->query('SELECT part_key, mold, cavity FROM planner_masterlist WHERE cavity > 0') as $r) {
            $logs['cavity'][$r['part_key'] . '|' . (int) $r['mold']] = (int) $r['cavity'];
        }

        $pm = fn (string $table) => str_replace('`molding_masterlist`', "`$table`", ScanService::partsTable());
        $error = null;
        $boxes = [];
        try {
            $boxes = $read('SELECT shift_type AS shift, machine_id AS machine, partcode AS part_code, MAX(partname) AS part_name, SUM(quantity) AS pcs, CAST(cycle_time AS DECIMAL(8,2)) AS ct,
                CAST(cavity AS UNSIGNED) AS cavity, GROUP_CONCAT(DISTINCT operator_name) AS operator FROM ' . $pm('box_scans') . ' WHERE shift_date = ? GROUP BY shift_type, machine_id, partcode, ct, cavity');
            // NG and downtime are logged against a run of machine_item_history: that gives the part
            $logs['ng'] = $read('SELECT d.shift_type AS shift, d.machine_id AS machine, h.partcode AS part_code, MAX(h.partname) AS part_name, d.defect_status AS type, SUM(d.ng_quantity) AS qty
                FROM ' . $pm('daily_defect_logs') . ' d JOIN ' . $pm('machine_item_history') . ' h ON h.id = d.run_id WHERE d.shift_date = ? GROUP BY d.shift_type, d.machine_id, h.partcode, d.defect_status');
            $logs['down'] = $read('SELECT d.shift_type AS shift, d.machine_id AS machine, h.partcode AS part_code, MAX(h.partname) AS part_name, d.reason, SUM(d.time_mins) AS mins
                FROM ' . $pm('downtime_logs') . ' d JOIN ' . $pm('machine_item_history') . ' h ON h.id = d.run_id WHERE d.shift_date = ? GROUP BY d.shift_type, d.machine_id, h.partcode, d.reason');
            // the standard cycle time of a run; the newest up to this date wins
            foreach ($read('SELECT machine_id AS machine, partcode, cycle_time FROM ' . $pm('machine_item_history') . ' WHERE shift_date <= ? AND cycle_time > 0 ORDER BY id') as $h) {
                $logs['ct'][strtoupper($h['machine']) . '|' . ScanService::normPart($h['partcode'])] = round((float) $h['cycle_time'], 2);
            }
            $logs['conv'] = $read('SELECT machine_id AS machine, partcode AS part_code, MAX(partname) AS part_name, MIN(created_at) AS at FROM ' . $pm('machine_item_history') . '
                WHERE shift_date = ? AND entry_type = \'conversion\' GROUP BY machine_id, partcode');
            $logs['std'] = $read('SELECT machine_id AS machine, partcode AS part_code, approved_ct AS ct, approved_cavity AS cavity, plan_working_hours AS plan_hours,
                actual_working_hours AS actual_hours, masspro FROM ' . $pm('cycle_time_entries') . ' WHERE shift_date = ? ORDER BY updated_at');
        } catch (PDOException) {
            $error = 'Part of the data could not be read from production_monitoring.';
        }

        $table = self::build($runs, $boxes, self::shiftHours($date, time()), $logs);
        usort($table['rows'], fn (array $a, array $b) => $order[strtoupper($a['machine'])] <=> $order[strtoupper($b['machine'])]);

        return $table + ['error' => $error];
    }
}
