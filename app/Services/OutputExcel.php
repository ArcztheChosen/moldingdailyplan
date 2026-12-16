<?php

declare(strict_types=1);

/**
 * The Output per line download, laid out like the leaders' sheet "OUTPUT LINE N" (the user, 2026-12-16): the date on top,
 * three merged header rows with LINE N in the corner, a thin gray grid, everything bold and centred, DOWNTIME gray, an OR
 * under its target red (Excel's own conditional format), the TOTAL row. Values, not formulas. Zipped by PlanExcel::zip.
 */
final class OutputExcel
{
    private const TOP = 2;  // the first header row; the date is row 1
    private const DATA = 5; // the first machine row

    // cell styles (cellXfs below)
    private const TITLE = 1, HEAD = 2, CORNER = 3, TEXT = 4, INT = 5, DEC = 6, PCT = 7, GRAY = 8, GRAY_HEAD = 9, NOTE = 10, PART = 11, PART_GREEN = 12;

    public static function build(string $line, string $date, array $table): string
    {
        $columns = OutputPerLine::columns();
        $last = count($columns) + 1; // column A is the machine
        $cells = [];  // row => col => xml
        $merges = [];
        $put = function (int $row, int $col, string|int|float|null $value, int $style, ?string $formula = null) use (&$cells): void {
            $ref = PlanExcel::ref($row, $col);
            $cells[$row][$col] = match (true) {
                $formula !== null => '<c r="' . $ref . '" s="' . $style . '"><f>' . self::x($formula) . '</f>' . (is_int($value) || is_float($value) ? '<v>' . $value . '</v>' : '') . '</c>',
                $value === null || $value === '' => '<c r="' . $ref . '" s="' . $style . '"/>',
                is_string($value) => '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . self::x($value) . '</t></is></c>',
                default => '<c r="' . $ref . '" s="' . $style . '"><v>' . $value . '</v></c>',
            };
        };

        $put(1, 1, date('F j, Y', strtotime($date)), self::TITLE);
        for ($row = self::TOP; $row < self::DATA; $row++) { // the grid under the merged header cells
            for ($col = 1; $col <= $last; $col++) {
                $put($row, $col, null, self::HEAD);
            }
        }
        $put(self::TOP, 1, mb_strtoupper($line), self::CORNER);
        $merges[] = 'A' . self::TOP . ':A' . (self::DATA - 1);
        foreach (OutputPerLine::header() as $level => $list) {
            foreach ($list as [$label, $start, $cols, $rows]) {
                $row = self::TOP + $level;
                $col = $start + 2;
                $put($row, $col, $label, $columns[$start]['v'] === 'downtime' && $cols === 1 ? self::GRAY_HEAD : self::HEAD);
                if ($cols > 1 || $rows > 1) {
                    $merges[] = PlanExcel::ref($row, $col) . ':' . PlanExcel::ref($row + $rows - 1, $col + $cols - 1);
                }
            }
        }

        $row = self::DATA - 1;
        $heights = [];
        foreach ($table['rows'] as $r) {
            $row++;
            $conv = !empty($r['ds_conv']); // converted in the Day shift: green, as in the sheet
            $put($row, 1, $r['machine'], self::TEXT);
            $lines = 1;
            $formulas = self::formulas($columns, $r, $row);
            foreach ($columns as $i => $c) {
                $value = OutputPerLine::value($c, $r);
                $put($row, $i + 2, $c['f'] === 'pct' && $value !== null ? $value / 100 : $value, in_array($c['v'], ['part_name', 'code'], true) ? ($conv ? self::PART_GREEN : self::PART) : self::style($c), $formulas[$i] ?? null);
                $lines = max($lines, (int) ceil(mb_strlen((string) $value) / (str_starts_with((string) $c['v'], 'down_') ? 60 : 45)));
            }
            $heights[$row] = max(30, 13 * $lines);
        }
        $lastData = $row;
        if ($table['rows']) {
            $row++;
            $put($row, 1, null, self::TEXT);
            foreach ($columns as $i => $c) {
                $value = OutputPerLine::totalValue($c, $table['rows'], $table['total']['or']);
                $range = PlanExcel::ref(self::DATA, $i + 2) . ':' . PlanExcel::ref($lastData, $i + 2);
                $formula = match ($c['t']) { // the sheet's TOTAL row
                    'sum' => "SUM($range)",
                    'count' => "COUNTIF($range,\"*\")",
                    default => null,
                };
                $put($row, $i + 2, $c['f'] === 'pct' && is_float($value) ? $value / 100 : $value, is_string($value) ? self::TEXT : self::style($c), $formula);
            }
            $heights[$row] = 30;
        }

        $sizes = [1 => 12];
        $red = '';
        foreach ($columns as $i => $c) {
            $col = $i + 2;
            $sizes[$col] = match (true) {
                $c['v'] === 'part_name' => 38,
                str_starts_with((string) $c['v'], 'down_') => 42,
                $c['v'] === 'operator' => 28,
                in_array($c['v'], ['code', 'target_plan'], true) => 18,
                default => 12,
            };
            if (OutputPerLine::isLow($c, 0) && $table['rows']) { // the same rule as the page: under the target = red; an empty cell stays white
                $limit = self::limit($c);
                $range = PlanExcel::ref(self::DATA, $col) . ':' . PlanExcel::ref($lastData, $col);
                $red .= '<conditionalFormatting sqref="' . $range . '"><cfRule type="expression" dxfId="0" priority="' . $col . '"><formula>AND(ISNUMBER(' . PlanExcel::ref(self::DATA, $col) . '),' . PlanExcel::ref(self::DATA, $col) . '&lt;' . $limit . ')</formula></cfRule></conditionalFormatting>';
            }
        }

        $cols = '';
        foreach ($sizes as $col => $width) {
            $cols .= '<col min="' . $col . '" max="' . $col . '" width="' . $width . '" customWidth="1"/>';
        }
        $heights += [1 => 24, self::TOP => 30, self::TOP + 1 => 30, self::TOP + 2 => 48];
        ksort($cells);
        $data = '';
        foreach ($cells as $r => $list) {
            ksort($list);
            $data .= '<row r="' . $r . '" ht="' . $heights[$r] . '" customHeight="1">' . implode('', $list) . '</row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $ns = 'http://schemas.openxmlformats.org/';
        $side = fn (string $edge, string $weight = 'thin') => "<$edge style=\"$weight\"><color rgb=\"FF000000\"/></$edge>";
        $border = '<border>' . $side('left') . $side('right') . $side('top') . $side('bottom') . '<diagonal/></border>'
            . '<border>' . $side('left', 'medium') . $side('right') . $side('top') . $side('bottom') . '<diagonal/></border>'; // 1 thin black grid, 2 + medium left (DOWNTIME)
        $center = '<alignment horizontal="center" vertical="center" wrapText="1"/>';
        $xf = fn (int $font, int $fill, int $numFmt, string $align = '', int $border = 1) => '<xf numFmtId="' . $numFmt . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="' . $border . '" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">' . ($align ?: '<alignment horizontal="center" vertical="center" wrapText="1"/>') . '</xf>';

        return PlanExcel::zip([
            '[Content_Types].xml' => $xml . '<Types xmlns="' . $ns . 'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $xml . '<workbook xmlns="' . $ns . 'spreadsheetml/2006/main" xmlns:r="' . $ns . 'officeDocument/2006/relationships"><sheets><sheet name="' . self::x(mb_substr(mb_strtoupper($line), 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets><calcPr fullCalcOnLoad="1"/></workbook>',
            'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="' . $ns . 'officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => $xml . '<worksheet xmlns="' . $ns . 'spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0" tabSelected="1" zoomScale="85"><pane xSplit="2" ySplit="' . (self::DATA - 1) . '" topLeftCell="C' . self::DATA . '" activePane="bottomRight" state="frozen"/></sheetView></sheetViews>'
                . '<cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData><mergeCells count="' . count($merges) . '">' . implode('', array_map(fn (string $m) => '<mergeCell ref="' . $m . '"/>', $merges)) . '</mergeCells>' . $red . '</worksheet>',
            // fonts: 0 plain, 1 bold, 2 bold 16 (LINE N), 3 bold 9 (headers, downtime text), 4 bold 14 (date), 5 Arial bold 10 (part)
            'xl/styles.xml' => $xml . '<styleSheet xmlns="' . $ns . 'spreadsheetml/2006/main">'
                . '<fonts count="6"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><name val="Calibri"/></font><font><b/><sz val="9"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><b/><sz val="10"/><name val="Arial"/></font></fonts>'
                . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFBFBFBF"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FF92D050"/></patternFill></fill></fills>'
                . '<borders count="3"><border/>' . $border . '</borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="13"><xf/>'
                . '<xf fontId="4" applyFont="1"/>'                    // 1 TITLE
                . $xf(3, 0, 0) . $xf(2, 0, 0) . $xf(1, 0, 0)           // 2 HEAD, 3 CORNER, 4 TEXT
                . $xf(1, 0, 3) . $xf(1, 0, 2) . $xf(1, 0, 9)           // 5 INT #,##0, 6 DEC 0.00, 7 PCT 0%
                . $xf(1, 2, 2, '', 2) . $xf(3, 2, 0, '', 2)              // 8 GRAY, 9 GRAY_HEAD (medium line on the left)
                . $xf(3, 0, 0, '<alignment horizontal="left" vertical="center" wrapText="1"/>') // 10 NOTE (downtime text)
                . $xf(5, 0, 0) . $xf(5, 3, 0)                          // 11 PART, 12 PART_GREEN (Arial, as in the sheet)
                . '</cellXfs><dxfs count="1"><dxf><font><color rgb="FF9C0006"/></font><fill><patternFill><bgColor rgb="FFFFC7CE"/></patternFill></fill></dxf></dxfs></styleSheet>',
        ]);
    }

    /**
     * A row's formulas, as in the leaders' sheet (column index => formula). A cell keeps its plain value where the sheet's
     * formula would not give the page's number: no cycle time or cavity, a running or half day for the DS / NS OR, a
     * downtime reason that has no column.
     */
    private static function formulas(array $columns, array $r, int $row): array
    {
        $at = []; // field => its first column
        $operator = 0;
        foreach ($columns as $i => $c) {
            if ($c['v'] !== null && !isset($at[$c['v']])) {
                $at[$c['v']] = $i;
            }
            if ($c['v'] === 'operator') {
                $operator = $i;
            }
            if ($operator && $i > $operator) {
                $at['op ' . $c['h'][0]] = $i; // the operator block repeats CYCLE TIME, WORKING HOURS, PLAN ...
            }
        }
        $cell = fn (string $field) => PlanExcel::ref($row, $at[$field] + 2);
        $dt = array_values(array_filter(array_keys($at), fn ($k) => preg_match('/^dt\d+$/', (string) $k) === 1));

        $f = [$at['total'] => "SUM({$cell('day')},{$cell('night')})"];
        if ($r['per_day'] !== null) {
            $f[$at['per_day']] = "{$cell('hours')}*(3600/{$cell('ct')})*{$cell('cavity')}";
            $f[$at['or']] = "{$cell('total')}/{$cell('per_day')}";
            if (abs($r['hours'] - 2 * OutputPerLine::config()['shift_hours']) < 0.001) { // a full day: the sheet's half of the plan
                $f[$at['or_day']] = "{$cell('day')}/({$cell('per_day')}/2)";
                $f[$at['or_night']] = "{$cell('night')}/({$cell('per_day')}/2)";
            }
            $f[$at['op PLAN']] = "(3600/{$cell('op CYCLE TIME')})*{$cell('op WORKING HOURS')}*{$cell('cavity')}";
            $f[$at['op ACTUAL']] = "{$cell('op OUTPUT')}/{$cell('op PLAN')}";
        }
        $listed = array_sum(array_map(fn ($k) => $r[$k] ?? 0, $dt));
        if (isset($r['downtime']) && abs($r['downtime'] - $listed) < 0.0001) {
            $f[$at['downtime']] = 'SUM(' . $cell($dt[0]) . ':' . $cell(end($dt)) . ')';
        }

        return $f;
    }

    private static function style(array $c): int
    {
        return match (true) {
            $c['v'] === 'downtime' => self::GRAY,
            str_starts_with((string) $c['v'], 'down_') => self::NOTE,
            $c['f'] === 'pct' => self::PCT,
            $c['f'] === 'dec' => self::DEC,
            $c['f'] === 'int' => self::INT,
            default => self::TEXT,
        };
    }

    /** The red line of an OR column as a fraction: 0.84 for the operator's ACTUAL, else the OR target. */
    private static function limit(array $c): float
    {
        return $c['h'] === ['ACTUAL'] ? 0.84 : OutputPerLine::config()['or_target'];
    }

    private static function x(string $text): string
    {
        return htmlspecialchars((string) preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
