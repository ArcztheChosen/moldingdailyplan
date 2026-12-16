<?php

declare(strict_types=1);

/**
 * Builds the day's plan as an .xlsx file that looks like the planner's own sheet (Book1.xlsx): same column widths,
 * row heights, fonts, fills, borders, merged cells, legend and page setup (A4 landscape, fit on one page).
 * Written by hand because PHP on this server has no zip extension: an .xlsx is a zip of a few XML files, and zlib
 * (gzdeflate) is enough to make one. Input: PlannerService::printSheet().
 */
final class PlanExcel
{
    private const BLUE = '0000CC';        // title text
    private const TARGET = 'A9D08E';      // the Excel's "accent 6, lighter 40%"
    private const MATS = 'A7C4FF';
    private const FOOTER_LINE = '6';      // the TOTAL / RUNNING block sits beside Line 6
    private const LEGEND_SIZES = [36, 58, 36, 36, 50, 72, 36, 48, 36, 36, 48, 72]; // CRITICAL 48, not 72, to leave room for its star // font size of each legend cell in the Excel
    private const BORDERS = [ // left, right, top, bottom
        'none'  => ['', '', '', ''],
        'box'   => ['thin', 'thin', 'thin', 'thin'],
        'mc'    => ['thin', 'thin', 'thick', 'thin'],   // machine code: thick line on top
        'kls'   => ['thin', 'thin', 'thin', 'thick'],   // last row of a block: thick line under it
        'under' => ['', '', '', 'thick'],               // the date in the title row
    ];

    /** @var array<string,int> registries: a description => its index in styles.xml */
    private array $fonts = [];
    private array $fills = [];
    private array $borders = [];
    private array $xfs = [];
    /** @var array<int,array<int,array{0:int,1:string|float|null}>> row => column => [style, value] */
    private array $cells = [];
    /** @var array<int,float> */
    private array $heights = [];
    /** @var list<string> */
    private array $merges = [];
    /** @var list<array{0:int,1:int,2:int,3:int}> the same merged ranges as numbers, for the HTML preview */
    private array $spans = [];
    private const STAR = 50; // px: at the right end of the machine code cell, reaching a little into NAME (the user, 2026-11-17)
    private const LEGEND_STAR = 96; // px: the star of the CRITICAL legend box
    /** @var list<array{0:int,1:int,2:int,3:int,4:int}> red stars: row, column, left and top offset and size in pixels (CRITICAL, like the planner's sheet) */
    private array $stars = [];
    private const PRIORITY = 70; // px: the blue numbered circle of a run's priority, as big as in Book1
    /** @var list<array{0:int,1:int,2:int}> blue priority circles: row, column, number (Book1's 0070C0 ovals, the user, 2026-11-20) */
    private array $circles = [];
    /** @var list<array{0:int,1:int}> red rings: the NAME row and column of a circled run (the Circle button, the user 2026-12-03) */
    private array $rings = [];
    private const LEGEND_PX = 396; // the legend's 297 pt in pixels
    private const PLANNED_PX = 412; // one PLANNED BY box with its number: 4 of them fill 6 machine columns, S to X (wider again, the user 2026-12-10; was 5 columns from 2026-12-08)
    private int $plannedRow = 0;
    /** @var list<array{0:int,1:int,2:int,3:int,4:list<string>,5:int,6:?string,7:string,8:bool}> PLANNED BY boxes: left and top px from column S of $plannedRow, width, height, text lines, pt, fill, color, list (left-aligned) */
    private array $boxes = [];

    public static function build(array $sheet): string
    {
        return (new self())->make($sheet);
    }

    /**
     * The same sheet as HTML for the Plan's Sheet preview (option A, the user 2026-11-25). It is drawn from the SAME
     * layout() as the .xlsx (cells, styles, merges, heights, stars, circles), so the preview cannot drift from the file.
     */
    public static function html(array $sheet): string
    {
        $x = new self();

        return $x->htmlSheet($x->layout($sheet), $sheet);
    }

    /** Fills the cells, styles, merges, heights, stars and circles of the sheet. @return int the last used column */
    private function layout(array $sheet): int
    {
        $this->style(11, null, 'none', ['font' => 'Calibri', 'bold' => false, 'h' => 'general', 'wrap' => false]); // style 0: Excel's default cell
        $last = 2 + $sheet['cols']; // columns A and B, then one per run

        // Row 1: CONVERSION (C1:D1, right) and the long date (E1:H1, left, thick line under it), blue Arial 48.
        $this->heights[1] = 54;
        $this->merge(1, 3, 1, 4, $this->style(48, null, 'none', ['color' => self::BLUE, 'h' => 'right', 'wrap' => false]), 'CONVERSION ');
        $serial = intdiv((int) strtotime($sheet['ymd'] . ' 00:00:00 UTC'), 86400) + 25569; // Excel counts days from 1899-12-30
        $this->merge(1, 5, 1, 8, $this->style(48, null, 'under', ['color' => self::BLUE, 'h' => 'left', 'wrap' => false, 'fmt' => 164]), (float) $serial);

        $row = 2;
        foreach ($sheet['lines'] as $index => $line) {
            foreach ([28.5, 80.1, 30, 80.1, 30, 30] as $i => $height) {
                $this->heights[$row + $i] = $height;
            }
            // Column A: the first block has "LINE" above its number, the others have the number over all six rows.
            $number = ctype_digit((string) $line['number']) ? (float) $line['number'] : (string) $line['number'];
            $big = $this->style(48, null, 'box', ['font' => 'Calibri']);
            if ($index === 0) {
                $this->set($row, 1, $this->style(14, null, 'box', ['font' => 'Calibri']), 'LINE');
                $this->merge($row + 1, 1, $row + 5, 1, $big, $number);
            } else {
                $this->merge($row, 1, $row + 5, 1, $big, $number);
            }
            // Column B: the row labels.
            foreach ([['M/C', 14, null], ['NAME', 14, 'FFFFFF'], ['CODE', 14, 'FFFFFF'], ['MATERIAL', 14, 'FFFFFF'], ['TARGET', 14, null], ['MATS.(KLS)', 12, null]] as $i => [$label, $size, $fill]) {
                $this->set($row + $i, 2, $this->style($size, $fill, 'box'), $label);
            }

            $col = 3;
            foreach ($line['machines'] as $m) {
                $runs = count($m['runs']);
                // The machine code spans its runs: black on yellow for the machines that are yellow in the planner's
                // Excel (app/Config/yellow_machines.php, a fixed property of the machine), white on black for the rest.
                $head = $m['yellow'] ? $this->style(26, 'FFFF00', 'mc') : $this->style(26, '000000', 'mc', ['color' => 'FFFFFF']);
                $this->merge($row, $col, $row, $col + $runs - 1, $head, $m['code']);
                foreach ($m['runs'] as $run) {
                    // Like the Excel: the run's status fills NAME, CODE and MATERIAL; TARGET and MATS keep their row color.
                    $this->set($row + 1, $col, $this->style(self::wrapSize($run['name']), $run['color'], 'box'), $run['name']);
                    $this->set($row + 2, $col, $this->style(28, $run['color'], 'box', ['shrink' => true]), $run['code']);
                    $this->set($row + 3, $col, $this->style(self::wrapSize($run['material']), $run['color'], 'box'), $run['material']);
                    $this->set($row + 4, $col, $this->style(24, self::TARGET, 'box', ['shrink' => true]), $run['target']);
                    $this->set($row + 5, $col, $this->style(26, self::MATS, 'kls', ['shrink' => true]), $run['kls']);
                    if ($run['critical'] ?? false) { // CRITICAL is white like CONTINUOUS RUNNING; the planner's sheet marks it with a red star
                        // At the right end of this run's column in the M/C row (38 px high; a machine column is 275 px wide, measured in Excel), so it
                        // covers no text; it starts at the top of that row and its size grows down toward NAME, not up (the user, 2026-11-17).
                        $this->stars[] = [$row, $col, 275 - self::STAR - 4, 2, self::STAR];
                    }
                    if ($run['priority'] ?? null) { // where Book1 puts it: on the right edge of the run, over TARGET and MATS
                        $this->circles[] = [$row + 4, $col, (int) $run['priority']];
                    }
                    if ($run['circled'] ?? false) { // the planner's red ring on paper: around the run, NAME down to MATS
                        $this->rings[] = [$row + 1, $col];
                    }
                    $col++;
                }
            }
            $blocks[] = [$row, (int) $line['used']]; // top row and number of used columns of each line's block
            $row += 6;
        }

        // The TOTAL / RUNNING / issued-by block. Like the planner's Excel it sits to the right of the machines of Line 6
        // (the user said so, 2026-11-16) when six columns are free there (four + CONVERSION, 2026-11-25); otherwise it goes left of
        // the legend (columns C to F, which are empty) with CONVERSION in the row under it.
        $byNumber = array_flip(array_map(fn ($l) => (string) $l['number'], $sheet['lines']));
        $footerAt = $byNumber[self::FOOTER_LINE] ?? count($blocks) - 1; // no Line 6: the last line
        $freeCol = 3 + $blocks[$footerAt][1];
        $inLine = $freeCol + 5 <= 2 + $sheet['cols'];
        $this->footer($inLine ? $blocks[$footerAt][0] : $row - 1, $inLine ? $freeCol : 3, $sheet, $inLine);

        // The notes (the yellow "FOR PACKING ..." boxes, 72 to 80 pt in the planner's own sheet) go beside their own line
        // (any line since 2026-11-25, the user; was only Lines 3, 5 and 7), in the free columns right of the machines: as
        // high as the block, side by side when a line has several, each at least 3 columns and at most 6 wide. A note with
        // no line, or whose line has no room, goes to the line with the fewest notes that still has room. What does not
        // fit anywhere goes in yellow bars under the legend.
        $room = [];
        $perBlock = [];
        foreach ($blocks as $i => [$top, $used]) {
            $from = 3 + $used + ($inLine && $i === $footerAt ? 6 : 0);
            $room[$i] = [$from, max(0, 2 + $sheet['cols'] - $from + 1)];
            $perBlock[$i] = [];
        }
        $hasRoom = fn (int $i) => count($perBlock[$i]) < intdiv($room[$i][1], 3);
        $overflow = [];
        $auto = [];
        $bottom = []; // "Under Line 7" notes (line 0, the user 2026-12-01: "sa ilalim ng Line 7 ay naglalagay din ng Notes")
        foreach ($sheet['notes'] ?? [] as $n) {
            if ($n['line'] === 0) {
                $bottom[] = $n['text'];
                continue;
            }
            $i = $n['line'] === null ? null : ($byNumber[(string) $n['line']] ?? null);
            if ($i !== null && $hasRoom($i)) {
                $perBlock[$i][] = $n['text'];
            } else {
                $auto[] = $n['text']; // no line, or its line is full: the line with the most room left takes it
            }
        }
        foreach ($auto as $text) {
            $best = null;
            foreach (array_keys($blocks) as $i) {
                if ($hasRoom($i) && ($best === null || count($perBlock[$i]) < count($perBlock[$best]))) {
                    $best = $i;
                }
            }
            if ($best === null) {
                $overflow[] = $text;
            } else {
                $perBlock[$best][] = $text;
            }
        }
        foreach ($perBlock as $i => $texts) {
            if ($texts === []) {
                continue;
            }
            [$from, $free] = $room[$i];
            $width = min(6, intdiv($free, count($texts)));
            foreach ($texts as $k => $text) {
                $left = $from + $k * $width;
                $this->merge($blocks[$i][0], $left, $blocks[$i][0] + 5, $left + $width - 1, $this->style(self::noteSize($text, $width * 210, 270), 'FFFF00', 'box'), $text);
            }
        }
        // The "Under Line 7" notes sit in the legend's six rows: FIRST left of it, columns C to F under Line 7's first machines
        // (the user 2026-12-01: "dito sabi ko"), when the CONVERSION block is not there; then right of it (from column S),
        // side by side 3 to 6 columns each; the rest go in the bars below.
        // "PLANNED BY" (option D, the user 2026-12-08: big line numbers like column A, the title beside line 1, not black):
        // boxes drawn over columns S to W of the legend's rows, 4 in a row: the gray title, then one per line, its number and
        // everyone who added, edited or removed a run of it this shift (gray "—" when none; plan_line_edits, migration 039).
        // Shapes, not cells: a number column narrower than a machine column cannot be made of cells.
        $legendRows = 6;
        $half = 3;
        $this->plannedRow = $row;
        $high = intdiv(self::LEGEND_PX, max(1, (int) ceil((count($sheet['lines']) + 1) / 4)));
        $this->boxes[] = [0, 0, self::PLANNED_PX, $high, ['PLANNED BY'], 28, 'D9D9D9', '000000', false];
        foreach (array_values($sheet['lines']) as $i => $l) {
            $left = (($i + 1) % 4) * self::PLANNED_PX;
            $top = intdiv($i + 1, 4) * $high;
            $names = array_map(self::shortName(...), array_values($l['editors'] ?? []));
            $this->boxes[] = [$left, $top, 64, $high, [(string) $l['number']], 36, null, '000000', false];
            $this->boxes[] = [$left + 64, $top, self::PLANNED_PX - 64, $high, $names ?: ['—'], self::namesSize($names, $high), null, $names ? '000000' : '999999', count($names) > 1]; // two or more names: a left-aligned list, one name: centered (the user 2026-12-10)
        }
        $last = max($last, 24);
        $spots = $inLine ? [[3, 4]] : [];
        $spots[] = [25, max(0, 2 + $sheet['cols'] - 24)]; // the "Under Line 7" notes: right of the planner list
        foreach ($spots as [$from, $free]) {
            $fit = array_splice($bottom, 0, intdiv($free, 3));
            foreach ($fit as $k => $text) {
                $width = min(6, intdiv($free, count($fit)));
                $left = $from + $k * $width;
                $this->merge($row, $left, $row + $legendRows - 1, $left + $width - 1, $this->style(self::noteSize($text, $width * 210, 270), 'FFFF00', 'box'), $text);
                $last = max($last, $left + $width - 1);
            }
        }
        array_push($overflow, ...$bottom);
        $bar = $row + $legendRows; // the first row under the legend
        foreach ($overflow as $text) {
            $this->merge($bar, 3, $bar, 14, $this->style(self::noteSize($text, 12 * 210, 95), 'FFFF00', 'box'), $text);
            $this->heights[$bar++] = 100;
            $last = max($last, 14);
        }

        // The legend: two rows of six cells under columns G to R, each two columns wide and half of the legend rows high.
        foreach ($sheet['legend'] as $i => $status) {
            $top = $row + intdiv($i, 6) * $half;
            $left = 7 + ($i % 6) * 2;
            $fill = strtoupper(ltrim($status['color'], '#'));
            $this->merge($top, $left, $top + $half - 1, $left + 1, $this->style(self::LEGEND_SIZES[$i] ?? 36, $fill === 'FFFFFF' ? null : $fill, 'box'), $status['name']);
            if (($status['key'] ?? '') === 'critical') {
                // The legend explains the star: a big one in the middle of the box's height (half of the legend: 148.5 pt = 198 px), left of the
                // text, which is smaller than in Book1 so the star has room (the user: the star was too small, 2026-11-17).
                $this->stars[] = [$top, $left, 10, intdiv(198 - self::LEGEND_STAR, 2), self::LEGEND_STAR];
            }
            $last = max($last, $left + 1);
        }
        for ($i = 0; $i < $legendRows; $i++) {
            $this->heights[$row + $i] = 297 / $legendRows; // 6 rows of 49.5 pt, as Book1, however many rows
        }

        return $last;
    }

    private function make(array $sheet): string
    {
        return $this->makeMany([$sheet]);
    }

    /**
     * Several shifts in one file, one sheet each, oldest first (the Sheet preview's .xlsx modal, the user 2026-12-11).
     * Each sheet gets its own layout, drawing (stars, circles) and name ("12.09 D"); the styles are shared.
     * @param list<array> $sheets PlannerController::sheetData() of each shift; 'sheet_name' names the tab
     */
    public static function buildMany(array $sheets): string
    {
        return (new self())->makeMany($sheets);
    }

    private function makeMany(array $sheets): string
    {
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $files = [];
        $types = $list = $rels = '';
        foreach (array_values($sheets) as $k => $sheet) {
            $id = $k + 1;
            [$this->cells, $this->heights, $this->merges, $this->spans, $this->stars, $this->circles, $this->rings, $this->boxes, $this->plannedRow] = [[], [], [], [], [], [], [], [], 0]; // a new sheet, the same styles
            $last = $this->layout($sheet);
            $xml = $this->sheetXml($last, $sheet['cols']);
            $files["xl/worksheets/sheet$id.xml"] = $k === 0 ? $xml : str_replace(' tabSelected="1"', '', $xml); // only the first tab selected, or Excel groups them
            // The stars are shapes on a drawing, like in the planner's sheet (every file has the legend's star).
            $files["xl/worksheets/_rels/sheet$id.xml.rels"] = $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/drawing" Target="../drawings/drawing' . $id . '.xml"/></Relationships>';
            $files["xl/drawings/drawing$id.xml"] = $this->drawingXml();
            $types .= '<Override PartName="/xl/worksheets/sheet' . $id . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/drawings/drawing' . $id . '.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
            $name = $sheet['sheet_name'] ?? ((!empty($sheet['test']) ? 'TEST ' : '') . date('m.d', (int) strtotime($sheet['ymd'])));
            $list .= '<sheet name="' . self::x(mb_substr($name, 0, 31)) . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
            $rels .= '<Relationship Id="rId' . $id . '" Type="' . $rel . '/worksheet" Target="worksheets/sheet' . $id . '.xml"/>';
        }

        return self::zip([
            '[Content_Types].xml' => $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . $types . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $head . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="' . $rel . '"><sheets>' . $list . '</sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '<Relationship Id="rId' . (count($sheets) + 1) . '" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $this->stylesXml(), // after every layout: it holds the styles of all sheets
        ] + $files);
    }

    /**
     * The laid-out sheet as one HTML block: a table with the Excel's column widths (A 69 px, B 95 px, a run 275 px, the
     * size Excel draws 9.14 / 12.86 / 39.29 characters), row heights (points), fonts, fills, borders and merges, and the
     * red stars and blue priority circles placed over it like the drawing. Cells marked "shrink" are fitted by the page's
     * script, as Excel's "shrink to fit". Every text goes through htmlspecialchars.
     */
    private function htmlSheet(int $lastCol, array $sheet): string
    {
        ksort($this->heights);
        $width = max($lastCol, 2 + $sheet['cols']);
        $colPx = fn (int $c) => $c === 1 ? 69 : ($c === 2 ? 95 : 275);
        $x = [];
        $left = 0;
        for ($c = 1; $c <= $width; $c++) {
            $x[$c] = $left;
            $left += $colPx($c);
        }
        $y = [];
        $top = 0;
        foreach ($this->heights as $r => $pt) {
            $y[$r] = $top;
            $top += (int) round($pt * 4 / 3);
        }

        $spans = [];
        $covered = [];
        foreach ($this->spans as [$r1, $c1, $r2, $c2]) {
            $spans[$r1][$c1] = [$r2 - $r1 + 1, $c2 - $c1 + 1];
            for ($r = $r1; $r <= $r2; $r++) {
                for ($c = $c1; $c <= $c2; $c++) {
                    if ($r !== $r1 || $c !== $c1) {
                        $covered[$r][$c] = true;
                    }
                }
            }
        }

        // One CSS class per cell style, decoded from the same registries styles.xml is written from.
        $fonts = array_keys($this->fonts);
        $fills = array_keys($this->fills);
        $borders = array_keys($this->borders);
        $css = '';
        $shrinks = [];
        $dates = [];
        foreach (array_keys($this->xfs) as $i => $key) {
            [$font, $fill, $border, $h, $wrap, $shrink, $fmt, $v] = explode('|', $key);
            [$name, $size, $bold, $color] = explode('|', $fonts[(int) $font]);
            $rule = 'font:' . ($bold === 'b' ? '700' : '400') . ' ' . $size . 'pt/1 ' . ($name === 'Calibri' ? 'Calibri,Carlito,' : 'Arial,') . 'sans-serif;';
            $rule .= $color !== '' ? 'color:#' . $color . ';' : '';
            $rule .= (int) $fill >= 2 ? 'background:#' . $fills[(int) $fill - 2] . ';' : '';
            foreach (['left', 'right', 'top', 'bottom'] as $k => $side) {
                $line = self::BORDERS[$borders[(int) $border]][$k];
                $rule .= 'border-' . $side . ':' . ($line === '' ? '0' : ($line === 'thick' ? '3px solid #000' : '1px solid #000')) . ';';
            }
            $rule .= 'text-align:' . ($h === 'general' ? 'left' : $h) . ';white-space:' . ($wrap === '1' ? 'normal' : 'nowrap') . ';' . ($v === 'top' ? 'vertical-align:top;' : '');
            $css .= '.xl-sheet .s' . $i . '{' . $rule . '}';
            $shrinks[$i] = $shrink === '1';
            $dates[$i] = $fmt === '164';
        }

        $html = '<colgroup>';
        for ($c = 1; $c <= $width; $c++) {
            $html .= '<col style="width:' . $colPx($c) . 'px">';
        }
        $html .= '</colgroup>';
        foreach ($this->heights as $r => $pt) {
            $html .= '<tr style="height:' . (int) round($pt * 4 / 3) . 'px">';
            for ($c = 1; $c <= $width; $c++) {
                if (isset($covered[$r][$c])) {
                    continue;
                }
                [$style, $value] = $this->cells[$r][$c] ?? [null, null];
                [$rows, $cols] = $spans[$r][$c] ?? [1, 1];
                $attr = ($rows > 1 ? ' rowspan="' . $rows . '"' : '') . ($cols > 1 ? ' colspan="' . $cols . '"' : '');
                $text = match (true) {
                    $value === null => '',
                    $style !== null && $dates[$style] => date('l, F d, Y', (int) strtotime($sheet['ymd'])), // the [$-F800] long date
                    is_float($value) => (string) (floor($value) === $value ? (int) $value : $value),
                    default => (string) $value,
                };
                $class = ($style === null ? 'xl-empty' : 's' . $style . ($shrinks[$style] ? ' xl-shrink' : '')) . ($c <= 2 ? ' xl-freeze' : ''); // A (LINE) and B (labels) stay in view on a side scroll, like Excel's Freeze Panes (2026-12-10)
                $html .= '<td class="' . $class . '"' . $attr . '>' . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), false) . '</td>';
            }
            $html .= '</tr>';
        }

        $marks = '';
        foreach ($this->stars as [$row, $col, $dx, $dy, $size]) {
            $marks .= '<svg class="xl-star" viewBox="0 0 100 100" style="left:' . ($x[$col] + $dx) . 'px;top:' . ($y[$row] + $dy) . 'px;width:' . $size . 'px;height:' . $size . 'px" aria-hidden="true"><polygon points="50,3 61,38 98,38 68,60 79,95 50,73 21,95 32,60 2,38 39,38"/></svg>';
        }
        foreach ($this->circles as [$row, $col, $number]) {
            $marks .= '<span class="xl-priority" style="left:' . ($x[$col] + 275 - intdiv(self::PRIORITY, 2)) . 'px;top:' . ($y[$row] + 5) . 'px;width:' . self::PRIORITY . 'px;height:' . self::PRIORITY . 'px" aria-label="Priority ' . $number . '">' . $number . '</span>';
        }
        foreach ($this->rings as [$row, $col]) {
            $bottom = $y[$row + 4] + (int) round($this->heights[$row + 4] * 4 / 3);
            $marks .= '<span class="xl-ring" style="left:' . ($x[$col] + 4) . 'px;top:' . ($y[$row] + 2) . 'px;width:' . (275 - 8) . 'px;height:' . ($bottom - $y[$row] - 4) . 'px" aria-label="Circled"></span>';
        }

        foreach ($this->boxes as [$bx, $by, $w, $h, $lines, $size, $fill, $color, $list]) {
            $marks .= '<span class="xl-box' . ($list ? ' is-list' : '') . '" style="left:' . ($x[19] + $bx) . 'px;top:' . ($y[$this->plannedRow] + $by) . 'px;width:' . ($w + 2) . 'px;height:' . ($h + 2) . 'px;font-size:' . $size . 'pt;color:#' . $color . ($fill ? ';background:#' . $fill : '') . '">'
                . implode('', array_map(fn (string $t) => '<span>' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</span>', $lines)) . '</span>';
        }

        return '<style>' . $css . '</style><div class="xl-sheet" style="width:' . $left . 'px;height:' . $top . 'px"><table class="xl-grid" style="width:' . $left . 'px">' . $html . '</table>' . $marks . '</div>';
    }

    /** Red five-point stars (Book1: "Star: 5 Points", red fill and line), each at the left of its cell. */
    private function drawingXml(): string
    {
        $emu = 9525; // per pixel
        $shapes = '';
        foreach ($this->stars as $n => [$row, $col, $left, $top, $size]) {
            $ext = 'cx="' . $size * $emu . '" cy="' . $size * $emu . '"';
            $red = '<a:solidFill><a:srgbClr val="FF0000"/></a:solidFill>';
            $shapes .= '<xdr:oneCellAnchor><xdr:from><xdr:col>' . ($col - 1) . '</xdr:col><xdr:colOff>' . $left * $emu . '</xdr:colOff><xdr:row>' . ($row - 1) . '</xdr:row><xdr:rowOff>' . $top * $emu . '</xdr:rowOff></xdr:from><xdr:ext ' . $ext . '/>'
                . '<xdr:sp macro="" textlink=""><xdr:nvSpPr><xdr:cNvPr id="' . ($n + 2) . '" name="Star ' . ($n + 1) . '"/><xdr:cNvSpPr/></xdr:nvSpPr>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext ' . $ext . '/></a:xfrm><a:prstGeom prst="star5"><a:avLst/></a:prstGeom>' . $red . '<a:ln>' . $red . '</a:ln></xdr:spPr>'
                . '</xdr:sp><xdr:clientData/></xdr:oneCellAnchor>';
        }
        // Priority: a blue oval with a white bold number, Arial 48 like Book1, half over the right edge of the run's column
        // (a machine column is 275 px wide), from the top of TARGET down into MATS (2 rows of 40 px).
        foreach ($this->circles as $k => [$row, $col, $number]) {
            $size = self::PRIORITY * $emu;
            $ext = 'cx="' . $size . '" cy="' . $size . '"';
            $blue = '<a:solidFill><a:srgbClr val="0070C0"/></a:solidFill>';
            $id = count($this->stars) + $k + 2;
            $shapes .= '<xdr:oneCellAnchor><xdr:from><xdr:col>' . ($col - 1) . '</xdr:col><xdr:colOff>' . (275 - intdiv(self::PRIORITY, 2)) * $emu . '</xdr:colOff><xdr:row>' . ($row - 1) . '</xdr:row><xdr:rowOff>' . 5 * $emu . '</xdr:rowOff></xdr:from><xdr:ext ' . $ext . '/>'
                . '<xdr:sp macro="" textlink=""><xdr:nvSpPr><xdr:cNvPr id="' . $id . '" name="Priority ' . ($k + 1) . '"/><xdr:cNvSpPr/></xdr:nvSpPr>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext ' . $ext . '/></a:xfrm><a:prstGeom prst="ellipse"><a:avLst/></a:prstGeom>' . $blue . '<a:ln>' . $blue . '</a:ln></xdr:spPr>'
                . '<xdr:txBody><a:bodyPr vertOverflow="overflow" horzOverflow="overflow" lIns="0" tIns="0" rIns="0" bIns="0" rtlCol="0" anchor="ctr"/><a:lstStyle/><a:p><a:pPr algn="ctr"/><a:r><a:rPr lang="en-US" sz="4800" b="1"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill><a:latin typeface="Arial"/></a:rPr><a:t>' . $number . '</a:t></a:r></a:p></xdr:txBody>'
                . '</xdr:sp><xdr:clientData/></xdr:oneCellAnchor>';
        }

        // Circle: a red ring (no fill) from the top of NAME to the bottom of MATS of the run's column, like the planner's pen.
        foreach ($this->rings as $k => [$row, $col]) {
            $id = count($this->stars) + count($this->circles) + $k + 2;
            $shapes .= '<xdr:twoCellAnchor><xdr:from><xdr:col>' . ($col - 1) . '</xdr:col><xdr:colOff>' . 4 * $emu . '</xdr:colOff><xdr:row>' . ($row - 1) . '</xdr:row><xdr:rowOff>' . 2 * $emu . '</xdr:rowOff></xdr:from>'
                . '<xdr:to><xdr:col>' . ($col - 1) . '</xdr:col><xdr:colOff>' . (275 - 4) * $emu . '</xdr:colOff><xdr:row>' . ($row + 3) . '</xdr:row><xdr:rowOff>' . ((int) round($this->heights[$row + 4] * 4 / 3) - 2) * $emu . '</xdr:rowOff></xdr:to>'
                . '<xdr:sp macro="" textlink=""><xdr:nvSpPr><xdr:cNvPr id="' . $id . '" name="Circle ' . ($k + 1) . '"/><xdr:cNvSpPr/></xdr:nvSpPr>'
                . '<xdr:spPr><a:prstGeom prst="ellipse"><a:avLst/></a:prstGeom><a:noFill/><a:ln w="38100"><a:solidFill><a:srgbClr val="FF0000"/></a:solidFill></a:ln></xdr:spPr>'
                . '</xdr:sp><xdr:clientData/></xdr:twoCellAnchor>';
        }
        $rowPx = intdiv(self::LEGEND_PX, 6); // the legend's 6 rows are equally high
        foreach ($this->boxes as $k => [$bx, $by, $w, $h, $lines, $size, $fill, $color, $list]) {
            $id = count($this->stars) + count($this->circles) + count($this->rings) + $k + 2;
            $text = implode('', array_map(fn (string $t) => '<a:p><a:pPr algn="' . ($list ? 'l' : 'ctr') . '"/><a:r><a:rPr lang="en-US" sz="' . $size * 100 . '" b="1"><a:solidFill><a:srgbClr val="' . $color . '"/></a:solidFill><a:latin typeface="Arial"/></a:rPr><a:t>' . self::x($t) . '</a:t></a:r></a:p>', $lines));
            $shapes .= '<xdr:oneCellAnchor><xdr:from><xdr:col>' . (18 + intdiv($bx, 275)) . '</xdr:col><xdr:colOff>' . ($bx % 275) * $emu . '</xdr:colOff><xdr:row>' . ($this->plannedRow - 1 + intdiv($by, $rowPx)) . '</xdr:row><xdr:rowOff>' . ($by % $rowPx) * $emu . '</xdr:rowOff></xdr:from><xdr:ext cx="' . $w * $emu . '" cy="' . $h * $emu . '"/>'
                . '<xdr:sp macro="" textlink=""><xdr:nvSpPr><xdr:cNvPr id="' . $id . '" name="Planned by ' . ($k + 1) . '"/><xdr:cNvSpPr/></xdr:nvSpPr>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $w * $emu . '" cy="' . $h * $emu . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom>' . ($fill ? '<a:solidFill><a:srgbClr val="' . $fill . '"/></a:solidFill>' : '<a:noFill/>') . '<a:ln w="19050"><a:solidFill><a:srgbClr val="000000"/></a:solidFill></a:ln></xdr:spPr>'
                . '<xdr:txBody><a:bodyPr wrap="square" lIns="45720" tIns="0" rIns="45720" bIns="0" rtlCol="0" anchor="ctr"/><a:lstStyle/>' . $text . '</xdr:txBody>'
                . '</xdr:sp><xdr:clientData/></xdr:oneCellAnchor>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">' . $shapes . '</xdr:wsDr>';
    }

    /**
     * The block under the plan (Book1.xlsx P33:S37): TOTAL and RUNNING machines, Time issued, Issued by, and empty
     * cells for Verified by and Received by, filled from the Sheet preview's Sign-off (empty = signed on paper). $top is the row above its first row.
     * CONVERSION (the user, 2026-11-25): right of RUNNING when $wide, else in the row under the block; its number is
     * the count of runs with a conversion status ($sheet['conversion'], PlannerService::printSheet, the user 2026-12-03).
     */
    private function footer(int $top, int $col, array $sheet, bool $wide = true): void
    {
        $label = fn (int $size) => $this->style($size, null, 'box');
        $this->merge($top + 1, $col, $top + 2, $col, $label(36), 'TOTAL');
        $this->merge($top + 1, $col + 1, $top + 2, $col + 1, $this->style(48, null, 'box'), (float) $sheet['total']);
        $this->merge($top + 1, $col + 2, $top + 2, $col + 2, $label(28), 'RUNNING');
        $this->merge($top + 1, $col + 3, $top + 2, $col + 3, $this->style(48, null, 'box'), (float) $sheet['running']);
        $conversion = isset($sheet['conversion']) ? (float) $sheet['conversion'] : null;
        if ($wide) {
            $this->merge($top + 1, $col + 4, $top + 2, $col + 4, $label(24), 'CONVERSION');
            $this->merge($top + 1, $col + 5, $top + 2, $col + 5, $this->style(48, null, 'box'), $conversion);
            // the rows under it are empty boxes, so the block is a full rectangle (the user, 2026-11-25: "Complete mo")
            $this->set($top + 3, $col + 4, $label(20));
            $this->set($top + 3, $col + 5, $label(20));
            $this->merge($top + 4, $col + 4, $top + 5, $col + 4, $label(20), null);
            $this->merge($top + 4, $col + 5, $top + 5, $col + 5, $label(20), null);
        } else {
            $this->set($top + 6, $col, $label(24), 'CONVERSION');
            $this->set($top + 6, $col + 1, $this->style(48, null, 'box'), $conversion);
        }
        $this->set($top + 3, $col, $label(28), 'Time Issued:');
        $this->set($top + 3, $col + 1, $label(28), $sheet['issued_at'] ?? '');
        $this->set($top + 3, $col + 2, $label(28), 'Verified by:');
        $verified = (string) ($sheet['verified_by'] ?? ''); // signed on the Sheet preview (PlanSignoff, 2026-11-25), no time; empty = sign on paper
        $this->set($top + 3, $col + 3, $label($verified === '' ? 20 : self::issuedSize($verified)), $verified === '' ? null : $verified);
        $this->merge($top + 4, $col, $top + 5, $col, $label(28), 'Issued by:');
        $this->merge($top + 4, $col + 1, $top + 5, $col + 1, $label(self::issuedSize($sheet['issued_by'] ?? '')), $sheet['issued_by'] ?? '');
        $this->merge($top + 4, $col + 2, $top + 5, $col + 2, $label(24), 'Received by:');
        $received = (string) ($sheet['received_by'] ?? '');
        $this->merge($top + 4, $col + 3, $top + 5, $col + 3, $label($received === '' ? 20 : self::issuedSize($received)), $received === '' ? null : $received);
    }

    /** The font of a note depends on how much text it has: the largest size, 80 pt at most (the biggest in the planner's own sheet), whose wrapped lines still fit the box ($width and $height in points). */
    // Padding (the user 2026-12-03, like the paper): the text keeps about 30 pt free left and right and a tenth of the height above and below.
    private static function noteSize(string $text, int $width, int $height): int
    {
        foreach ([80, 72, 66, 60, 54, 48, 44, 40, 36, 32, 28, 24] as $size) {
            // padding like the paper (the user 2026-12-03): about 30 pt free left and right, a tenth of the height above and below
            $perLine = max(1, (int) floor(($width - 60) / (0.68 * $size))); // bold Arial capitals are about 0.68 em wide
            if (count(explode("\n", wordwrap($text, $perLine, "\n", true))) * $size * 1.17 <= $height * 0.8) {
                return $size;
            }
        }

        return 20;
    }

    /** A long name in PLANNED BY is the given names and the surname's first letter (the user, 2026-12-08): "Jhon Mark Malupa" -> "Jhon Mark M". */
    public static function shortName(string $name): string
    {
        $words = preg_split('/\s+/', trim((string) preg_replace('/,?\s+(jr|sr|ii|iii|iv)\.?$/i', '', trim($name)))) ?: [];
        if (mb_strlen($name) <= 12 || count($words) < 2) {
            return $name;
        }
        $at = count($words) - 1; // where the surname starts: "De Guzman", "Dela Cruz" begin at the particle
        while ($at > 1 && preg_match('/^(de|del|dela|delos|delas|la|los|san|santa|sta\.?|sto\.?|van|von)$/i', $words[$at - 1])) {
            $at--;
        }
        $given = array_filter(array_slice($words, 0, $at), fn (string $w, int $i) => $i === 0 || !preg_match('/^\p{L}\.$/u', $w), ARRAY_FILTER_USE_BOTH); // no middle initial

        return implode(' ', $given) . ' ' . mb_strtoupper(mb_substr($words[$at], 0, 1));
    }

    /** The largest font whose wrapped names all fit a PLANNED BY box (279 px wide, $height px high), so none is cut off. */
    private static function namesSize(array $names, int $height): int
    {
        foreach ([26, 22, 20, 18, 16, 14, 12] as $size) {
            $perLine = max(1, (int) floor((self::PLANNED_PX - 64 - 16) / (0.66 * $size * 4 / 3))); // bold Arial is about 0.66 em wide; the name box less its padding
            $lines = array_sum(array_map(fn (string $n) => count(explode("\n", wordwrap($n, $perLine, "\n", true))), $names));
            if ($lines * $size * 4 / 3 * 1.17 <= $height - 8) {
                return $size;
            }
        }

        return 10; // shortcut: about 6 long names fit; more would need a wider box
    }

    /** A long name still has to fit its 39-character-wide cell. */
    private static function issuedSize(string $name): int
    {
        return strlen($name) > 22 ? 14 : (strlen($name) > 14 ? 18 : 24);
    }

    /** NAME and MATERIAL wrap inside an 80pt-high, 210pt-wide cell: the largest font whose wrapped lines still fit. */
    private static function wrapSize(string $text): int
    {
        foreach ([28, 26, 24, 22, 20, 18, 16, 14] as $size) {
            $perLine = max(1, (int) floor(202 / (0.66 * $size))); // bold Arial capitals are about 0.66 em wide
            if (count(explode("\n", wordwrap($text, $perLine, "\n", true))) * $size * 1.15 <= 79) {
                return $size;
            }
        }

        return 12;
    }

    /** The index of a cell style, made on first use. Everything is bold, centered (both ways) and wrapped unless $o says otherwise. */
    private function style(int $size, ?string $fill, string $border, array $o = []): int
    {
        $font = self::index($this->fonts, implode('|', [$o['font'] ?? 'Arial', $size, ($o['bold'] ?? true) ? 'b' : '', $o['color'] ?? '']));
        $fillId = $fill === null ? 0 : self::index($this->fills, strtoupper(ltrim($fill, '#'))) + 2; // 0 and 1 are the two fills every file must start with
        $shrink = $o['shrink'] ?? false;

        return self::index($this->xfs, implode('|', [$font, $fillId, self::index($this->borders, $border), $o['h'] ?? 'center', (int) (($o['wrap'] ?? true) && !$shrink), (int) $shrink, $o['fmt'] ?? 0, $o['v'] ?? 'center']));
    }

    private static function index(array &$list, string $key): int
    {
        return $list[$key] ??= count($list);
    }

    private function set(int $row, int $col, int $style, string|float|null $value = null): void
    {
        $this->cells[$row][$col] = [$style, $value];
    }

    /** A merged range: every cell gets the style (so the border goes all around), the first one the value. */
    private function merge(int $r1, int $c1, int $r2, int $c2, int $style, string|float|null $value): void
    {
        for ($r = $r1; $r <= $r2; $r++) {
            for ($c = $c1; $c <= $c2; $c++) {
                $this->set($r, $c, $style, $r === $r1 && $c === $c1 ? $value : null);
            }
        }
        if ($r1 !== $r2 || $c1 !== $c2) {
            $this->merges[] = self::ref($r1, $c1) . ':' . self::ref($r2, $c2);
            $this->spans[] = [$r1, $c1, $r2, $c2];
        }
    }

    /** A cell address: row 1, column 28 = AB1. */
    public static function ref(int $row, int $col): string
    {
        $letters = '';
        for (; $col > 0; $col = intdiv($col - 1, 26)) {
            $letters = chr(65 + ($col - 1) % 26) . $letters;
        }

        return $letters . $row;
    }

    private static function x(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function sheetXml(int $lastCol, int $runCols): string
    {
        ksort($this->heights);
        $rows = '';
        foreach ($this->heights as $r => $height) {
            $rows .= '<row r="' . $r . '" ht="' . $height . '" customHeight="1">';
            $cells = $this->cells[$r] ?? [];
            ksort($cells);
            foreach ($cells as $c => [$style, $value]) {
                $open = '<c r="' . self::ref($r, $c) . '" s="' . $style . '"';
                $rows .= match (true) {
                    $value === null || $value === '' => $open . '/>',
                    is_float($value) => $open . '><v>' . $value . '</v></c>',
                    default => $open . ' t="inlineStr"><is><t xml:space="preserve">' . self::x($value) . '</t></is></c>',
                };
            }
            $rows .= '</row>';
        }
        $merges = '';
        foreach ($this->merges as $ref) {
            $merges .= '<mergeCell ref="' . $ref . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<dimension ref="A1:' . self::ref((int) array_key_last($this->heights), $lastCol) . '"/>'
            . '<sheetViews><sheetView showGridLines="0" tabSelected="1" zoomScale="35" zoomScaleNormal="35" workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            // The Excel's widths: A 9.14, B 12.86, every machine column 39.29 characters.
            . '<cols><col min="1" max="1" width="9.140625" customWidth="1"/><col min="2" max="2" width="12.85546875" customWidth="1"/><col min="3" max="' . max($lastCol, 2 + $runCols) . '" width="39.28515625" customWidth="1"/></cols>'
            . '<sheetData>' . $rows . '</sheetData>'
            . '<mergeCells count="' . count($this->merges) . '">' . $merges . '</mergeCells>'
            . '<printOptions horizontalCentered="1"/>'
            . '<pageMargins left="0" right="0" top="0.3937" bottom="0.5" header="0" footer="0.2"/>'
            . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="1"/>'
            // when the file was downloaded, bottom right of the printout like Book1's footer (the user 2026-12-15); not scaled with the page
            . '<headerFooter scaleWithDoc="0"><oddFooter>&amp;R&amp;20 ' . date('m/d/Y g:i A') . '</oddFooter></headerFooter>'
            . '<drawing r:id="rId1"/>'
            . '</worksheet>';
    }

    private function stylesXml(): string
    {
        $fonts = '';
        foreach (array_keys($this->fonts) as $key) {
            [$name, $size, $bold, $color] = explode('|', $key);
            $fonts .= '<font>' . ($bold === 'b' ? '<b/>' : '') . '<sz val="' . $size . '"/>' . ($color !== '' ? '<color rgb="FF' . $color . '"/>' : '') . '<name val="' . self::x($name) . '"/><family val="2"/></font>';
        }
        $fills = '<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>';
        foreach (array_keys($this->fills) as $rgb) {
            $fills .= '<fill><patternFill patternType="solid"><fgColor rgb="FF' . $rgb . '"/><bgColor indexed="64"/></patternFill></fill>';
        }
        $borders = '';
        foreach (array_keys($this->borders) as $key) {
            $borders .= '<border>';
            foreach (['left', 'right', 'top', 'bottom'] as $i => $side) {
                $line = self::BORDERS[$key][$i];
                $borders .= $line === '' ? '<' . $side . '/>' : '<' . $side . ' style="' . $line . '"><color auto="1"/></' . $side . '>';
            }
            $borders .= '<diagonal/></border>';
        }
        $xfs = '';
        foreach (array_keys($this->xfs) as $key) {
            [$font, $fill, $border, $h, $wrap, $shrink, $fmt, $v] = explode('|', $key);
            $xfs .='<xf numFmtId="' . $fmt . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="' . $border . '" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
                . '<alignment' . ($h !== 'general' ? ' horizontal="' . $h . '"' : '') . ' vertical="' . $v . '"' . ($wrap === '1' ? ' wrapText="1"' : '') . ($shrink === '1' ? ' shrinkToFit="1"' : '') . '/></xf>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="[$-F800]dddd\,\ mmmm\ dd\,\ yyyy"/></numFmts>'
            . '<fonts count="' . count($this->fonts) . '">' . $fonts . '</fonts>'
            . '<fills count="' . (count($this->fills) + 2) . '">' . $fills . '</fills>'
            . '<borders count="' . count($this->borders) . '">' . $borders . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . count($this->xfs) . '">' . $xfs . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    /** A zip archive of name => content, deflated. Enough of the format for Excel to open it. */
    public static function zip(array $files): string
    {
        $data = '';
        $directory = '';
        foreach ($files as $name => $content) {
            $packed = gzdeflate($content, 6);
            // version, flags, method 8 (deflate), time, date (1980-01-01), crc, packed size, size, name length, extra length
            $header = pack('vvvvvVVVvv', 20, 0, 8, 0, 0x21, crc32($content), strlen($packed), strlen($content), strlen($name), 0);
            $directory .= "PK\x01\x02" . pack('v', 20) . $header . pack('vvvVV', 0, 0, 0, 0, strlen($data)) . $name;
            $data .= "PK\x03\x04" . $header . $name . $packed;
        }

        return $data . $directory . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($directory), strlen($data), 0);
    }
}
