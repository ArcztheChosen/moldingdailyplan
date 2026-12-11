<?php

declare(strict_types=1);

/**
 * A plain .xlsx table (or several, `sheets`): one sheet with a bold header that stays on top and filter arrows. A cell is a string, a number
 * (int / float) or a DateTimeInterface (a real Excel date and time, so it sorts). Zipped by PlanExcel::zip.
 */
final class TableExcel
{
    /**
     * @param array<string, int> $columns heading => width in characters
     * @param iterable<list<string|int|float|DateTimeInterface|null>> $rows
     */
    public static function build(string $sheet, array $columns, iterable $rows): string
    {
        return self::sheets([[$sheet, $columns, $rows]]);
    }

    /**
     * Several tables, one sheet each, in one file (Production stock: the stock now + in and out, the user 2026-12-11).
     * @param list<array{0:string, 1:array<string,int>, 2:iterable<list<string|int|float|DateTimeInterface|null>>}> $sheets name, columns, rows
     */
    public static function sheets(array $sheets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $ns = 'http://schemas.openxmlformats.org/';
        $files = [];
        $overrides = $list = $rels = '';
        foreach (array_values($sheets) as $k => [$sheet, $columns, $rows]) {
            $id = $k + 1;
            $cols = '';
            $i = 0;
            foreach ($columns as $width) {
                $i++;
                $cols .= '<col min="' . $i . '" max="' . $i . '" width="' . (int) $width . '" customWidth="1"/>';
            }
            $data = '<row r="1">' . implode('', array_map(fn (string $h) => self::cell($h, 1), array_keys($columns))) . '</row>';
            $n = 1;
            foreach ($rows as $row) {
                $data .= '<row r="' . ++$n . '">' . implode('', array_map(fn ($v) => self::cell($v), $row)) . '</row>';
            }
            $last = chr(64 + count($columns)); // shortcut: up to 26 columns, use PlanExcel-style refs if a table ever has more
            $files["xl/worksheets/sheet$id.xml"] = $xml . '<worksheet xmlns="' . $ns . 'spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"' . ($k === 0 ? ' tabSelected="1"' : '') . '><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
                . '<cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData><autoFilter ref="A1:' . $last . $n . '"/></worksheet>';
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $id . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $list .= '<sheet name="' . self::x(mb_substr($sheet, 0, 31)) . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
            $rels .= '<Relationship Id="rId' . $id . '" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $id . '.xml"/>';
        }
        $styles = 'rId' . (count($sheets) + 1);

        return PlanExcel::zip([
            '[Content_Types].xml' => $xml . '<Types xmlns="' . $ns . 'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . $overrides
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $xml . '<workbook xmlns="' . $ns . 'spreadsheetml/2006/main" xmlns:r="' . $ns . 'officeDocument/2006/relationships"><sheets>' . $list . '</sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships">' . $rels
                . '<Relationship Id="' . $styles . '" Type="' . $ns . 'officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            // styles: 0 plain, 1 bold header on gray, 2 number 0.00, 3 date and time
            'xl/styles.xml' => $xml . '<styleSheet xmlns="' . $ns . 'spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="yyyy-mm-dd hh:mm"/></numFmts>'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE4E4E7"/></patternFill></fill></fills>'
                . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="4"><xf/>'
                . '<xf fontId="1" fillId="2" applyFont="1" applyFill="1"/><xf numFmtId="2" applyNumberFormat="1"/><xf numFmtId="164" applyNumberFormat="1"/></cellXfs></styleSheet>',
        ] + $files);
    }

    private static function cell(string|int|float|DateTimeInterface|null $value, int $style = 0): string
    {
        if ($value instanceof DateTimeInterface) { // Excel counts days since 1899-12-30, in the time shown
            return '<c s="3"><v>' . (($value->getTimestamp() + $value->getOffset()) / 86400 + 25569) . '</v></c>';
        }
        if (is_float($value) || is_int($value)) {
            return '<c s="' . (is_float($value) ? 2 : 0) . '"><v>' . $value . '</v></c>';
        }

        // inline text: never read as a formula
        return '<c t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . self::x((string) $value) . '</t></is></c>';
    }

    private static function x(string $text): string
    {
        return htmlspecialchars((string) preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
