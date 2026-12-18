<?php

declare(strict_types=1);

/**
 * Conversion Monitoring (the user, 2026-12-17; CONVERSION MONITORING.xlsx): every machine of a line pair and its Plan run,
 * in line + machine order like the Excel (2026-12-18). The Priority (numbered per pair: 1+2, 3+4, 5+6, 7) only marks the
 * runs that need Remarks when not converted. The run comes from plan_items, Tonnage and Plan CT from the Masterlist
 * (migration 049), what the planner / admin types from conversion_logs (migration 050).
 */
final class ConversionMonitor
{
    /** The 15 columns of the MONITORING sheet (F-H, the people, shown since the Dec 17 file; the user 2026-12-18): key => the Excel's header. */
    public const COLUMNS = [
        'date' => 'DATE', 'line' => 'LINE', 'mc' => 'MC No.', 'part_code' => 'PART CODE', 'part_name' => 'PART NAME',
        'line_in_charge' => 'Line In Charge', 'maintenance' => 'Person In Charge (MAINTENANCE)', 'line_leader' => 'Line Leader',
        'startup_plan' => 'PLAN (PLANNER)', 'startup_leader' => 'PLAN (LINE LEADER)', 'startup_actual' => 'ACTUAL (LINE LEADER)',
        'sample_plan' => 'PLAN (LINE LEADER)', 'sample_actual' => 'ACTUAL (Technical)', 'total' => 'TOTAL CONVERSION (mins)', 'remarks' => 'REMARKS',
    ];

    /** The Excel's two header comments (MONITORING row 7): the notes until one is saved with the Note button (column key => text). */
    public const NOTES = [
        'startup_plan' => "Priority / Urgent / Continuous running – 7am\nNot priority – should consider 5S and Checksheet – 9am\nEvery 10 mins interval of start-up for continuous operation\n\nConversion time\n1 hr – 30 & 50 tons\n1.5 hrs – 75 & 100 tons\n3 hrs – 130, 150 & 180 tons",
        'date' => 'PLEASE PUT REMARKS WHY NOT CONVERTED',
    ];

    /** A column's name in the Note modal: the Start-Up / Sample columns say their group (two are "PLAN (LINE LEADER)"). */
    public static function columnName(string $key): string
    {
        $group = str_starts_with($key, 'startup_') ? 'Start-Up · ' : (str_starts_with($key, 'sample_') ? 'Sample submission · ' : '');

        return $group . self::COLUMNS[$key];
    }

    /** The notes shown now, in column order: the Excel's defaults, then what was saved (an empty note removes one). */
    public static function notes(): array
    {
        $notes = self::NOTES;
        try {
            foreach (Database::connection()->query('SELECT column_key, note FROM conversion_notes')->fetchAll() as $r) {
                $notes[$r['column_key']] = $r['note'];
            }
        } catch (PDOException) {
            // migration 051 not run yet: the Excel's two notes still show
        }

        return array_filter(array_intersect_key(array_merge(self::COLUMNS, $notes), $notes, self::COLUMNS), fn (string $n) => trim($n) !== '');
    }

    /** Saves (or, empty, removes) the note of one column; null when saved, else the message. */
    public static function saveNote(string $key, string $note, int $userId): ?string
    {
        if (!isset(self::COLUMNS[$key])) {
            return 'Pick a column.';
        }
        $note = trim(str_replace("\r\n", "\n", $note));
        if (mb_strlen($note) > 1000) {
            return 'A note is up to 1000 characters.';
        }
        Database::connection()->prepare('INSERT INTO conversion_notes (column_key, note, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE note = VALUES(note), updated_by = VALUES(updated_by)')
            ->execute([$key, $note, $userId]);

        return null;
    }

    /** Tab => line ids. */
    public const GROUPS = ['1-2' => [1, 2], '3-4' => [3, 4], '5-6' => [5, 6], '7' => [7]];

    /** The typed columns: field => kind (text = up to 100, note = up to 255, time = HH:MM, ct = seconds). */
    public const FIELDS = [
        'line_in_charge' => 'text', 'maintenance' => 'text', 'line_leader' => 'text',
        'startup_plan' => 'time', 'startup_leader' => 'time', 'startup_actual' => 'time',
        'sample_plan' => 'time', 'sample_actual' => 'time', 'actual_ct' => 'ct', 'remarks' => 'note',
    ];

    /**
     * Every machine of one line pair (the user, 2026-12-18: like the Excel, the machines show even with no plan), in the Excel's
     * order (line, machine, run); a machine with no run has id null and nothing to type.
     * @return array{rows:list<array>, error:?string}
     */
    public static function rows(string $date, string $shift, string $group): array
    {
        $lines = implode(',', self::GROUPS[$group] ?? self::GROUPS['1-2']); // ints from GROUPS, never the user's text
        try {
            $rows = self::fetch("p.plan_date = ? AND p.shift = ? AND m.line_id IN ($lines)", [$date, $shift]);
            $machines = Database::connection()->query('SELECT id, line_id, code, sort_order FROM ' . ScanService::machinesTable() . " WHERE is_active = 1 AND line_id IN ($lines)")->fetchAll();
        } catch (PDOException) {
            return ['rows' => [], 'error' => 'Run database/migrations/049_masterlist_tonnage_cycle_time.sql and 050_conversion_logs.sql in phpMyAdmin first.'];
        }
        $planned = array_flip(array_column($rows, 'machine_id'));
        foreach ($machines as $m) {
            if (!isset($planned[$m['id']])) {
                $rows[] = array_fill_keys(['id', 'priority', 'part_code', 'mold', 'part_name', 'status', 'status_name', 'tonnage', 'cycle_time', 'total', 'standard', 'ct_diff', 'item_sort', ...array_keys(self::FIELDS)], null)
                    + ['machine_id' => $m['id'], 'machine_code' => $m['code'], 'line_id' => $m['line_id'], 'machine_sort' => $m['sort_order'], 'over' => false];
            }
        }
        self::boxLeaders($rows, $date, $shift);
        usort($rows, fn (array $a, array $b) => [(int) $a['line_id'], (int) $a['machine_sort'], (string) $a['machine_code'], (int) $a['item_sort']] // the Excel's order: line, then machine
            <=> [(int) $b['line_id'], (int) $b['machine_sort'], (string) $b['machine_code'], (int) $b['item_sort']]);

        return ['rows' => $rows, 'error' => null];
    }

    /**
     * Line In Charge and Line Leader not typed yet = the leader on the boxes (production_monitoring.box_scans.leader_name, read
     * only; the user 2026-12-18, both): the machine's newest box of the shift, else the line's. Marks each one {field}_auto.
     */
    private static function boxLeaders(array &$rows, string $date, string $shift): void
    {
        $byMachine = $byLine = [];
        try {
            $q = Database::connection()->prepare("SELECT machine_id, production_line_id, leader_name FROM " . str_replace('`molding_masterlist`', '`box_scans`', ScanService::partsTable())
                . " WHERE shift_date = ? AND shift_type = ? AND leader_name <> '' ORDER BY scanned_at");
            $q->execute([$date, $shift]);
            foreach ($q as $b) { // oldest first: the newest box wins
                $byMachine[strtoupper((string) $b['machine_id'])] = $b['leader_name'];
                $byLine[(int) $b['production_line_id']] = $b['leader_name'];
            }
        } catch (PDOException) {
            return; // box_scans not on this server (or no SELECT): Line Leader stays typed only
        }
        foreach ($rows as &$r) {
            $name = $r['id'] === null ? null : $byMachine[strtoupper((string) $r['machine_code'])] ?? $byLine[(int) $r['line_id']] ?? null;
            foreach (['line_in_charge', 'line_leader'] as $field) {
                $r[$field . '_auto'] = $name !== null && trim((string) $r[$field]) === '';
                if ($r[$field . '_auto']) {
                    $r[$field] = $name;
                }
            }
        }
    }

    /** One run (after a save), or null when it is gone. */
    public static function one(int $id): ?array
    {
        return self::fetch('p.id = ?', [$id])[0] ?? null;
    }

    /** Saves one typed cell. @return string|null an error, or null when saved */
    public static function save(int $id, string $field, string $value, int $userId): ?string
    {
        $kind = self::FIELDS[$field] ?? null;
        if ($kind === null) {
            return 'invalid';
        }
        $value = trim($value);
        $stored = match (true) {
            $value === '' => null,
            $kind === 'time' => preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $value, $m) ? sprintf('%02d:%s:00', $m[1], $m[2]) : false,
            $kind === 'ct' => is_numeric($value) && $value >= 0 && $value < 10000 ? round((float) $value, 2) : false,
            default => mb_substr(preg_replace('/\s+/u', ' ', $value), 0, $kind === 'note' ? 255 : 100),
        };
        if ($stored === false) {
            return $kind === 'time' ? 'Type the time as HH:MM (24 hours), like 07:30.' : 'Cycle time is seconds (a number).';
        }
        if (self::one($id) === null) {
            return 'not_found';
        }
        // $field is one of FIELDS (checked above), never the user's text
        Database::connection()->prepare("INSERT INTO conversion_logs (plan_item_id, $field, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE $field = VALUES($field), updated_by = VALUES(updated_by)")
            ->execute([$id, $stored, $userId]);

        return null;
    }

    /** Standard conversion minutes by tonnage (the Excel's note on PLAN start-up): 30–50 t 1 h, 75–100 t 1.5 h, 130–180 t 3 h. */
    public static function standard(?int $tonnage): ?int
    {
        return match (true) {
            $tonnage === null || $tonnage <= 0 => null,
            $tonnage <= 50 => 60,
            $tonnage <= 100 => 90,
            default => 180,
        };
    }

    /** Minutes from one HH:MM to the next; past midnight adds a day (a Night shift). */
    public static function minutes(?string $from, ?string $to): ?int
    {
        if ($from === null || $to === null || $from === '' || $to === '') {
            return null;
        }
        $m = fn (string $t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
        $d = $m($to) - $m($from);

        return $d < 0 ? $d + 1440 : $d;
    }

    /** The .xlsx of one shift and line pair (the Excel's columns, in its order). */
    /**
     * The .xlsx, drawn like the Excel's MONITORING sheet (the user, 2026-12-18): only its 12 visible columns (the user 2026-12-18), the legend's header
     * colors, black borders, Arial, the Part Code in its Plan status color, two header rows frozen.
     */
    public static function excel(array $rows, string $date, ?array $notes = null, ?array $lists = null): string
    {
        // the Excel's lookups (the user 2026-12-18: "kung ano nakalagay sa excel"): PLANNER LIST (part code -> name) and CYCLE TIME
        // (part code x machine -> cycle time; filled from the Masterlist's one CT on each registered machine), for its formulas
        $lists ??= self::lists(); // given by the test (no database)
        $key = fn ($code, $mold) => $code . (($mold ?? '') !== '' ? ' #' . $mold : '');
        $names = $cts = [];
        foreach ($lists['parts'] as $p) {
            $k = $key($p['part_code'], $p['mold']);
            $names[$k] ??= (string) $p['part_name'];
            foreach (array_filter(array_map(fn ($m) => strtoupper(trim($m)), explode(',', (string) $p['machines']))) as $m) {
                $cts[$k][$m] ??= $p['cycle_time'] === null ? null : (float) $p['cycle_time'];
            }
        }
        $Y = 'FFFFCC'; $K = 'FF99FF'; $G = 'E2EFDA'; $B = 'BDD7EE';
        $head = [ // label, header color, width; null label = under the Start-Up / SAMPLE SUBMISSION group
            ['DATE', $Y, 8], ['LINE', $Y, 6], ['MC No.', $Y, 10], ['PART CODE', $Y, 22], ['PART NAME', $K, 34],
            ['Line In Charge', $G, 16], ['Person In Charge (MAINTENANCE)', $G, 16], ['Line Leader', $B, 16],
            ['PLAN (PLANNER)', $Y, 11], ['PLAN (LINE LEADER)', $B, 11], ['ACTUAL (LINE LEADER)', $B, 11], ['PLAN (LINE LEADER)', $B, 11], ['ACTUAL (Technical)', $G, 11],
            ['TOTAL CONVERSION (mins)', $K, 14], ['REMARKS', '92D050', 36],
            ['PLAN CT (PLANNER)', $Y, 10], ['ACTUAL CT (LEADER)', $B, 10], ['DISCREPANCY', $Y, 12], // hidden, like the Excel
        ];
        $fills = [];
        $styles = [];
        $s = function (string $fill = '', int $font = 0, int $fmt = 0, string $align = 'center') use (&$fills, &$styles): int { // font 0 plain, 1 bold, 2 bold red
            $fillId = $fill === '' ? 0 : 2 + ($fills[$fill] ??= count($fills));
            return 1 + ($styles["$fillId|$font|$fmt|$align"] ??= count($styles));
        };
        $x = fn (string $t) => htmlspecialchars((string) preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $t), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $c = fn (int $row, int $col, $v, int $style) => '<c r="' . PlanExcel::ref($row, $col) . '" s="' . $style . '"'
            . ($v === null || $v === '' ? '/>' : (is_int($v) || is_float($v) ? '><v>' . $v . '</v></c>' : ' t="inlineStr"><is><t xml:space="preserve">' . $x((string) $v) . '</t></is></c>'));
        $f = fn (int $row, int $col, string $formula, $cached, int $style) => '<c r="' . PlanExcel::ref($row, $col) . '" s="' . $style . '"'
            . (is_int($cached) || is_float($cached) ? '><f>' : ' t="str"><f>') . $x($formula) . '</f><v>' . $x((string) $cached) . '</v></c>';
        $ctCol = preg_replace('/\d/', '', PlanExcel::ref(1, 6 + max(1, count($lists['machines'])))); // last machine column of CYCLE TIME
        $ctEnd = 1 + max(1, count($lists['parts']));
        $time = fn (?string $t) => $t === null ? null : ((int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2)) / 1440; // Excel time = part of a day

        $r1 = $r2 = '';
        foreach ($head as $i => [$label, $color]) {
            $col = $i + 1;
            $grouped = $col >= 9 && $col <= 13;
            $r1 .= $c(1, $col, $grouped ? ($col === 9 ? 'Start-Up' : ($col === 12 ? 'SAMPLE SUBMISSION' : null)) : $label, $s($grouped ? 'FFFF00' : $color, 1));
            $r2 .= $c(2, $col, $grouped ? $label : null, $s($color, 1));
        }
        $data = '<row r="1" ht="18" customHeight="1">' . $r1 . '</row><row r="2" ht="42" customHeight="1">' . $r2 . '</row>';
        $statuses = require __DIR__ . '/../Config/machine_statuses.php';
        $day = date('j-M', strtotime($date));
        $n = 2;
        foreach ($rows as $r) {
            $n++;
            $D = 'D' . $n;
            $color = ltrim($statuses[$r['status'] ?? '']['color'] ?? '#FFFFFF', '#');
            $cells = [
                [$day, $s('', 1)], [(int) $r['line_id'], $s('', 1)], [$r['machine_code'], $s()],
                [$r['id'] === null ? null : $r['part_code'] . (($r['mold'] ?? '') !== '' ? ' #' . $r['mold'] : ''), $s($color === 'FFFFFF' ? '' : $color, 1)],
                [$r['id'] !== null && isset($names[$k = $key($r['part_code'], $r['mold'])]) ? ['f', "_xlfn.XLOOKUP($D,'PLANNER LIST'!C:C,'PLANNER LIST'!B:B)", $names[$k]] : $r['part_name'], $s()],
                [$r['line_in_charge'], $s()], [$r['maintenance'], $s()], [$r['line_leader'], $s()],
                [$time($r['startup_plan']), $s('', 1, 20)], [$time($r['startup_leader']), $s('', 0, 20)], [$time($r['startup_actual']), $s('', 0, 20)],
                [$time($r['sample_plan']), $s('', 0, 20)], [$time($r['sample_actual']), $s('', 0, 20)],
                [$r['id'] === null ? null : ['f', "IF(OR(K$n=\"\",M$n=\"\"),\"\",MOD(M$n-K$n,1)*24*60)", $r['total'] ?? ''], $s('', $r['over'] ? 2 : 0)], [$r['remarks'], $s('', 0, 0, 'left')],
                [$r['id'] === null ? null : ['f', "IFERROR(_xlfn.XLOOKUP($D,'CYCLE TIME'!\$C\$2:\$C\$$ctEnd,_xlfn.XLOOKUP(C$n,'CYCLE TIME'!\$G\$1:\$$ctCol\$1,'CYCLE TIME'!\$G\$2:\$$ctCol\$$ctEnd)),\" \")", $pct = $cts[$key($r['part_code'], $r['mold'])][strtoupper((string) $r['machine_code'])] ?? ' '], $s()],
                [$r['actual_ct'] === null ? null : (float) $r['actual_ct'], $s()],
                [$r['id'] === null ? null : ['f', "IFERROR(P$n-Q$n,\" \")", is_float($pct) ? round($pct - (float) $r['actual_ct'], 2) : ' '], $s()],
            ];
            $data .= '<row r="' . $n . '">' . implode('', array_map(fn ($v, $i) => is_array($v[0]) ? $f($n, $i + 1, $v[0][1], $v[0][2], $v[1]) : $c($n, $i + 1, $v[0], $v[1]), $cells, array_keys($cells))) . '</row>';
        }
        $merges = ['I1:K1', 'L1:M1'];
        foreach ([1, 2, 3, 4, 5, 6, 7, 8, 14, 15, 16, 17, 18] as $col) {
            $merges[] = PlanExcel::ref(1, $col) . ':' . PlanExcel::ref(2, $col);
        }
        $cols = implode('', array_map(fn ($h, $i) => '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $h[2] . '" customWidth="1"' . ($i >= 15 ? ' hidden="1"' : '') . '/>', $head, array_keys($head)));
        $last = max(3, $n);
        // the Excel's three highlights: ACTUAL CT over the PLAN CT, Total over 61 min, NO PRODUCTION PLAN in the part name
        $cf = '<conditionalFormatting sqref="Q3:Q' . $last . '"><cfRule type="cellIs" dxfId="0" priority="1" operator="greaterThan"><formula>P3</formula></cfRule></conditionalFormatting>'
            . '<conditionalFormatting sqref="E3:E' . $last . '"><cfRule type="containsText" dxfId="1" priority="2" operator="containsText" text="NO PRODUCTION PLAN"><formula>NOT(ISERROR(SEARCH(&quot;NO PRODUCTION PLAN&quot;,E3)))</formula></cfRule></conditionalFormatting>'
            . '<conditionalFormatting sqref="N3:N' . $last . '"><cfRule type="cellIs" dxfId="0" priority="3" operator="greaterThan"><formula>61</formula></cfRule></conditionalFormatting>';
        // PLANNER LIST and CYCLE TIME (hidden, like the Excel), plain cells
        $sheet = function (array $lines) use ($c): string {
            $out = '';
            foreach ($lines as $i => $cells) {
                $out .= '<row r="' . ($i + 1) . '">' . implode('', array_map(fn ($v, $j) => $v === null || $v === '' ? '' : $c($i + 1, $j + 1, $v, 0), $cells, array_keys($cells))) . '</row>';
            }
            return $out;
        };
        $plan = [['MODEL', 'PART NAME', 'PART CODE', 'MOLD NO.', 'MATERIAL', 'TONNAGE', 'CAVITY', 'CYCLE TIME']];
        $cycle = [['MODEL', 'PART NAME', 'PART CODE', 'MOLD NO.', 'CAVITY', 'ORIGINAL MACHINE', ...$lists['machines']]];
        foreach ($lists['parts'] as $p) {
            $k = $key($p['part_code'], $p['mold']);
            $num = fn ($v) => $v === null ? null : $v + 0;
            $plan[] = [null, $p['part_name'], $k, $num($p['mold']), $p['material'], $num($p['tonnage']), $num($p['cavity']), $num($p['cycle_time'])];
            $cycle[] = [null, $p['part_name'], $k, $num($p['mold']), $num($p['cavity']), $p['machines'], ...array_map(fn ($m) => $cts[$k][strtoupper($m)] ?? null, $lists['machines'])];
        }

        $fillXml = '';
        foreach (array_keys($fills) as $hex) {
            $fillXml .= '<fill><patternFill patternType="solid"><fgColor rgb="FF' . $hex . '"/></patternFill></fill>';
        }
        $xfXml = '';
        foreach (array_keys($styles) as $key) {
            [$fillId, $font, $fmt, $align] = explode('|', $key);
            $xfXml .= '<xf numFmtId="' . $fmt . '" fontId="' . $font . '" fillId="' . $fillId . '" borderId="1" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $align . '" vertical="center" wrapText="1"/></xf>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        // the column notes as real Excel notes (the user 2026-12-18: the download looks like the Excel): the Excel's two, or the ones saved
        $commentXml = $vml = '';
        $notes ??= self::notes(); // given by the test (no database)
        $at = 1; // the notes stand to the right of the table, one under the other, shown with Excel's line to their header (the user 2026-12-18: like the planner's file)
        foreach ($notes as $noteKey => $text) {
            $col = array_search($noteKey, array_keys(self::COLUMNS), true) + 1;
            $row = $col >= 9 && $col <= 13 ? 2 : 1; // under Start-Up / SAMPLE SUBMISSION the header is on row 2
            $tall = substr_count($text, "\n") + 1 + intdiv(mb_strlen($text), 45);
            $commentXml .= '<comment ref="' . PlanExcel::ref($row, $col) . '" authorId="0"><text><r><t xml:space="preserve">' . $x($text) . '</t></r></text></comment>';
            $vml .= '<v:shape type="#_x0000_t202" style="position:absolute;width:190pt;height:' . (14 * $tall + 10) . 'pt;z-index:1;visibility:visible" fillcolor="#ffffe1" o:insetmode="auto">'
                . '<v:fill color2="#ffffe1"/><v:shadow on="t" color="black" obscured="t"/><v:path o:connecttype="none"/><v:textbox style="mso-direction-alt:auto"><div style="text-align:left"></div></v:textbox>'
                . '<x:ClientData ObjectType="Note"><x:MoveWithCells/><x:SizeWithCells/><x:Anchor>19, 0, ' . $at . ', 0, 23, 0, ' . ($at + $tall + 1) . ', 0</x:Anchor><x:AutoFill>False</x:AutoFill><x:Visible/><x:Row>' . ($row - 1) . '</x:Row><x:Column>' . ($col - 1) . '</x:Column></x:ClientData></v:shape>';
            $at += $tall + 3;
        }
        $ns = 'http://schemas.openxmlformats.org/';

        $files = [
            '[Content_Types].xml' => $xml . '<Types xmlns="' . $ns . 'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="vml" ContentType="application/vnd.openxmlformats-officedocument.vmlDrawing"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/comments1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.comments+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $xml . '<workbook xmlns="' . $ns . 'spreadsheetml/2006/main" xmlns:r="' . $ns . 'officeDocument/2006/relationships"><sheets><sheet name="MONITORING" sheetId="1" r:id="rId1"/><sheet name="PLANNER LIST" sheetId="2" r:id="rId3"/><sheet name="CYCLE TIME" sheetId="3" state="hidden" r:id="rId4"/></sheets><calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>',
            'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="' . $ns . 'officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '<Relationship Id="rId3" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/><Relationship Id="rId4" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/></Relationships>',
            'xl/worksheets/sheet2.xml' => $xml . '<worksheet xmlns="' . $ns . 'spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="2" max="2" width="34" customWidth="1"/><col min="3" max="3" width="18" customWidth="1"/><col min="5" max="5" width="34" customWidth="1"/></cols><sheetData>' . $sheet($plan) . '</sheetData></worksheet>',
            'xl/worksheets/sheet3.xml' => $xml . '<worksheet xmlns="' . $ns . 'spreadsheetml/2006/main"><sheetData>' . $sheet($cycle) . '</sheetData></worksheet>',
            'xl/worksheets/sheet1.xml' => $xml . '<worksheet xmlns="' . $ns . 'spreadsheetml/2006/main" xmlns:r="' . $ns . 'officeDocument/2006/relationships"><sheetViews><sheetView workbookViewId="0" tabSelected="1"><pane ySplit="2" topLeftCell="A3" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
                . '<cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData><mergeCells count="' . count($merges) . '">' . implode('', array_map(fn ($m) => '<mergeCell ref="' . $m . '"/>', $merges)) . '</mergeCells>' . $cf . '<legacyDrawing r:id="rId2"/></worksheet>',
            'xl/worksheets/_rels/sheet1.xml.rels' => $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/comments" Target="../comments1.xml"/>'
                . '<Relationship Id="rId2" Type="' . $ns . 'officeDocument/2006/relationships/vmlDrawing" Target="../drawings/vmlDrawing1.vml"/></Relationships>',
            'xl/comments1.xml' => $xml . '<comments xmlns="' . $ns . 'spreadsheetml/2006/main"><authors><author>Planner</author></authors><commentList>' . $commentXml . '</commentList></comments>',
            'xl/drawings/vmlDrawing1.vml' => '<xml xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><o:shapelayout v:ext="edit"><o:idmap v:ext="edit" data="1"/></o:shapelayout>'
                . '<v:shapetype id="_x0000_t202" coordsize="21600,21600" o:spt="202" path="m,l,21600r21600,l21600,xe"><v:stroke joinstyle="miter"/><v:path gradientshapeok="t" o:connecttype="rect"/></v:shapetype>' . $vml . '</xml>',
            'xl/styles.xml' => $xml . '<styleSheet xmlns="' . $ns . 'spreadsheetml/2006/main">'
                . '<fonts count="3"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><color rgb="FFC00000"/><name val="Arial"/></font></fonts>'
                . '<fills count="' . (2 + count($fills)) . '"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>' . $fillXml . '</fills>'
                . '<borders count="2"><border/><border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="' . (1 + count($styles)) . '"><xf/>' . $xfXml . '</cellXfs>'
                . '<dxfs count="2"><dxf><font><color rgb="FF9C0006"/></font><fill><patternFill><bgColor rgb="FFFFC7CE"/></patternFill></fill></dxf><dxf><font><color rgb="FF9C5700"/></font><fill><patternFill><bgColor rgb="FFFFEB9C"/></patternFill></fill></dxf></dxfs></styleSheet>',
        ];
        if (!$notes) { // every note removed: no comment parts at all
            unset($files['xl/worksheets/_rels/sheet1.xml.rels'], $files['xl/comments1.xml'], $files['xl/drawings/vmlDrawing1.vml']);
            $files['[Content_Types].xml'] = (string) preg_replace('#<Override PartName="/xl/comments1.xml"[^>]*/>#', '', $files['[Content_Types].xml']);
            $files['xl/worksheets/sheet1.xml'] = str_replace('<legacyDrawing r:id="rId2"/>', '', $files['xl/worksheets/sheet1.xml']);
        }

        return PlanExcel::zip($files);
    }

    /** The Excel's lookup sheets: every Masterlist part + mold and the active machines in line order. */
    private static function lists(): array
    {
        $db = Database::connection();

        return [
            'parts' => $db->query('SELECT part_code, mold, part_name, material, tonnage, cavity, cycle_time, machines FROM planner_masterlist ORDER BY part_code, mold, id')->fetchAll(),
            'machines' => $db->query('SELECT code FROM ' . ScanService::machinesTable() . ' WHERE is_active = 1 ORDER BY line_id, sort_order, code')->fetchAll(PDO::FETCH_COLUMN),
        ];
    }

    private static function fetch(string $where, array $params): array
    {
        $sql = 'SELECT p.id, p.priority, p.machine_id, p.sort_order AS item_sort, m.sort_order AS machine_sort, p.machine_code, p.part_code, p.mold, p.part_name, p.status, p.status_name, m.line_id, ml.tonnage, ml.cycle_time,
                c.line_in_charge, c.maintenance, c.line_leader, c.startup_plan, c.startup_leader, c.startup_actual, c.sample_plan, c.sample_actual, c.actual_ct, c.remarks
            FROM plan_items p
            JOIN ' . ScanService::machinesTable() . ' m ON m.id = p.machine_id
            LEFT JOIN planner_masterlist ml ON ml.id = p.part_id
            LEFT JOIN conversion_logs c ON c.plan_item_id = p.id
            WHERE p.is_draft = 0 AND ' . $where . '
            ORDER BY p.priority, m.line_id, p.sort_order, p.id';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            foreach (['startup_plan', 'startup_leader', 'startup_actual', 'sample_plan', 'sample_actual'] as $t) {
                $r[$t] = $r[$t] === null ? null : substr((string) $r[$t], 0, 5);
            }
            $r['total'] = self::minutes($r['startup_actual'], $r['sample_actual']);
            $r['standard'] = self::standard($r['tonnage'] === null ? null : (int) $r['tonnage']);
            $r['over'] = $r['total'] !== null && $r['standard'] !== null && $r['total'] > $r['standard'];
            $r['ct_diff'] = $r['cycle_time'] !== null && $r['actual_ct'] !== null ? round((float) $r['cycle_time'] - (float) $r['actual_ct'], 2) : null;
        }

        return $rows;
    }
}
