<?php

namespace App\Libraries;

use RuntimeException;
use ZipArchive;

/**
 * A small Excel (.xlsx) writer. No extra packages: an .xlsx file is a zip of a few XML files,
 * and PHP's zip extension is already on.
 *
 *   $xlsx = new XlsxWriter();
 *   $xlsx->addSheet('Summary', ['Request #', 'Date'], [[12, '2026-10-01'], ...]);
 *   return $this->response->download('requests.xlsx', $xlsx->build(), true);
 *
 * Each sheet gets: a bold header row on a light amber fill, the header frozen while scrolling,
 * a filter button on every header, and columns sized to their longest value.
 * PHP ints and floats become real numbers in Excel (so they can be totalled); everything else is text.
 *
 * ponytail: the whole file is built in memory, fine for thousands of rows. Move to PhpSpreadsheet
 * (needs ext-gd switched on in php.ini) if richer formatting or very large exports are ever needed.
 */
class XlsxWriter
{
    /** @var list<array{name: string, headers: list<string>, rows: list<list<mixed>>}> */
    private array $sheets = [];

    public function addSheet(string $name, array $headers, array $rows): self
    {
        // Excel sheet names: at most 31 characters, none of  [ ] : * ? / \
        $name = substr(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $name), 0, 31) ?: 'Sheet' . (count($this->sheets) + 1);

        $this->sheets[] = ['name' => $name, 'headers' => array_values($headers), 'rows' => array_map('array_values', $rows)];

        return $this;
    }

    /** Returns the finished .xlsx file as a string of bytes. */
    public function build(): string
    {
        if ($this->sheets === []) {
            throw new RuntimeException('Add at least one sheet before building the file.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();

        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the Excel file.');
        }

        $count = count($this->sheets);

        $zip->addFromString('[Content_Types].xml', $this->contentTypes($count));
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels($count));
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($this->sheets as $i => $sheet) {
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $this->sheet($sheet));
        }

        $zip->close();
        $bytes = file_get_contents($tmp);
        unlink($tmp);

        return $bytes;
    }

    // ----------------------------------------------------------------- the XML parts

    private function contentTypes(int $count): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        for ($i = 1; $i <= $count; $i++) {
            $xml .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $xml . '</Types>';
    }

    private function workbook(): string
    {
        $sheets = $names = '';

        foreach ($this->sheets as $i => $sheet) {
            $sheets .= '<sheet name="' . $this->esc($sheet['name']) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
            // Tells Excel which range the header filter covers
            $names .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">'
                . $this->esc("'" . str_replace("'", "''", $sheet['name']) . "'!" . $this->filterRange($sheet, true)) . '</definedName>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheets . '</sheets><definedNames>' . $names . '</definedNames></workbook>';
    }

    private function workbookRels(int $count): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        for ($i = 1; $i <= $count; $i++) {
            $xml .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }

        return $xml . '<Relationship Id="rId' . ($count + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    // Style 0 = normal cell, style 1 = header (bold, light amber fill like the app's table header)
    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF6E7D8"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function sheet(array $sheet): string
    {
        $all = array_merge([$sheet['headers']], $sheet['rows']);

        // Column widths from the longest value in each column (between 8 and 50 characters)
        $widths = [];
        foreach ($all as $row) {
            foreach ($row as $c => $value) {
                $widths[$c] = max($widths[$c] ?? 8, min(50, mb_strlen((string) $value) + 2));
            }
        }

        $cols = '';
        foreach ($widths as $c => $w) {
            $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
        }

        $data = '';
        foreach ($all as $r => $row) {
            $data .= '<row r="' . ($r + 1) . '">';
            foreach ($row as $c => $value) {
                $data .= $this->cell($this->col($c) . ($r + 1), $value, $r === 0);
            }
            $data .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . ($cols !== '' ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . $data . '</sheetData>'
            . '<autoFilter ref="' . $this->filterRange($sheet) . '"/>'
            . '</worksheet>';
    }

    // ----------------------------------------------------------------- helpers

    private function cell(string $ref, mixed $value, bool $header): string
    {
        $style = $header ? ' s="1"' : '';

        if (! $header && (is_int($value) || is_float($value))) {
            return '<c r="' . $ref . '"' . $style . '><v>' . $value . '</v></c>';
        }

        return '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . $this->esc((string) $value) . '</t></is></c>';
    }

    /** "A1:F20", or "$A$1:$F$20" for the workbook's defined name. */
    private function filterRange(array $sheet, bool $absolute = false): string
    {
        $last = $this->col(max(0, count($sheet['headers']) - 1));
        $rows = count($sheet['rows']) + 1;

        return $absolute ? '$A$1:$' . $last . '$' . $rows : 'A1:' . $last . $rows;
    }

    /** 0 -> A, 25 -> Z, 26 -> AA */
    private function col(int $index): string
    {
        $name = '';
        for ($i = $index + 1; $i > 0; $i = intdiv($i - 1, 26)) {
            $name = chr(65 + ($i - 1) % 26) . $name;
        }

        return $name;
    }

    /** XML-escape, and drop control characters that are not allowed in XML at all. */
    private function esc(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);

        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
