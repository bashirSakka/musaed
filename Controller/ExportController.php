<?php
// Downloads of what the reports and donations pages list, with the same filters:
// CSV, Excel (.xlsx) and a printable page that the browser saves as PDF (it shapes Arabic text correctly,
// which a PDF made on the server without extra libraries could not).
// The writers are plain PHP: shared hosting may not have the zip extension, so the .xlsx is zipped here.

// report => the permission needed to download it
const EXPORT_REPORTS = [
    'beneficiaries' => 'view_reports',
    'donations' => 'view_donations',
];
const EXPORT_FORMATS = ['csv', 'xlsx', 'print'];

/**
 * The table to download: ['title' => ..., 'subtitle' => ..., 'headers' => [...], 'rows' => [[...], ...]].
 * Cells are strings, or numbers where a spreadsheet should be able to add them up.
 */
function exportTable(string $report, array $query): array
{
    return match ($report) {
        'beneficiaries' => beneficiariesTable(reportFilters($query)),
        'donations' => donationsTable(donationFilters($query)),
    };
}

// The people on the reports page, with what they were given: one column per support type
function beneficiariesTable(array $filters): array
{
    $people = getFilteredBeneficiaries($filters);
    $totals = [];
    $types = []; // column header per type, in the order first met
    foreach ($people as $b) {
        foreach (getSupportTotals(reportTotalsFilters($filters, $b->getId())) as $t) {
            $types[$t['name']] ??= $t['unit'] ? $t['name'] . ' (' . $t['unit'] . ')' : $t['name'];
            $totals[$b->getId()][$t['name']] = (float) $t['total'];
        }
    }
    ksort($types);

    $rows = [];
    foreach ($people as $b) {
        $row = [
            $b->getFullName(),
            (string) $b->getPhone(),
            (string) reasonName($b->getReasonId()),
            implode(' - ', childrenNames($b->getId())),
        ];
        foreach (array_keys($types) as $name) {
            $row[] = $totals[$b->getId()][$name] ?? '';
        }
        $rows[] = $row;
    }
    return [
        'title' => __('Reports'),
        'subtitle' => exportSubtitle($filters),
        'headers' => array_merge([__('Full Name'), __('Phone'), __('Reason'), __('Child In Kottab')], array_values($types)),
        'rows' => $rows,
    ];
}

// Every current donation matching the filters, newest first
function donationsTable(array $filters): array
{
    $rows = [];
    foreach (getDonations($filters, null) as $d) {
        $rows[] = [
            $d->getDateReceived(),
            (string) $d->donor_name,
            (string) $d->support_name,
            (float) $d->getAmount(),
            (string) $d->support_unit,
            (string) $d->beneficiary_name,
            (string) $d->getNotes(),
            (string) $d->created_by_name,
        ];
    }
    return [
        'title' => __('Donations'),
        'subtitle' => exportSubtitle($filters),
        'headers' => [__('Date'), __('Donor'), __('Type'), __('Amount'), __('Unit'), __('For'), __('Notes'), __('Recorded by')],
        'rows' => $rows,
    ];
}

// The filters in words, for the top of the printed page, e.g. "Mar 2026 · Money"
function exportSubtitle(array $filters): string
{
    $parts = [date_range_label($filters['date_from'] ?? null, $filters['date_to'] ?? null)];
    if (!empty($filters['reason_id'])) {
        $parts[] = (string) reasonName($filters['reason_id']);
    }
    if (!empty($filters['support_id'])) {
        $parts[] = (string) findSupportById($filters['support_id'])?->getName();
    }
    if (!empty($filters['source_id'])) {
        $parts[] = (string) findSourceById($filters['source_id'])?->getName();
    }
    if (!empty($filters['search'])) {
        $parts[] = '"' . $filters['search'] . '"';
    }
    if (!empty($filters['has_child'])) {
        $parts[] = __('Only parents with child in kottab');
    }
    return implode(' · ', array_filter($parts, fn($p) => $p !== ''));
}

// File name such as "donations-2026-12-21.csv"
function exportFileName(string $report, string $extension): string
{
    return $report . '-' . date('Y-m-d') . '.' . $extension;
}

// ---------------- CSV ----------------

// A cell that a spreadsheet would read as a formula (=, +, -, @) gets a ' in front, so it stays text
function csvCell(string|int|float $value): string
{
    if (is_string($value) && $value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
        $value = "'" . $value;
    }
    return (string) $value;
}

// UTF-8 with a byte order mark, so Excel shows Arabic correctly when the file is opened directly
function buildCsv(array $headers, array $rows): string
{
    $out = fopen('php://temp', 'r+');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_map('csvCell', $headers), ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($out, array_map('csvCell', $row), ',', '"', '');
    }
    rewind($out);
    $csv = stream_get_contents($out);
    fclose($out);
    return $csv;
}

// ---------------- Excel ----------------

// A .zip holding these files (path => content), stored without compression, which every unzip can read
function buildZip(array $files): string
{
    $data = '';
    $directory = '';
    foreach ($files as $name => $content) {
        $crc = crc32($content);
        $size = strlen($content);
        $header = pack('vvvvvVVVvv', 20, 0x0800, 0, 0, 0x21, $crc, $size, $size, strlen($name), 0); // 0x0800: UTF-8 names
        $directory .= "PK\x01\x02" . pack('v', 20) . $header . pack('vvvVV', 0, 0, 0, 0, strlen($data)) . $name;
        $data .= "PK\x03\x04" . $header . $name . $content;
    }
    return $data . $directory . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files),
        strlen($directory), strlen($data), 0);
}

// Column letters: 0 => A, 25 => Z, 26 => AA
function xlsxColumn(int $index): string
{
    $name = '';
    for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
        $name = chr(65 + ($n - 1) % 26) . $name;
    }
    return $name;
}

// Text that XML can hold: escaped, and without the control characters it forbids
function xlsxText(string $value): string
{
    $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * An Excel workbook with one sheet: a bold header row, then the rows. Numbers stay numbers;
 * text is kept as text, so nothing typed in the app can become a formula. $rtl: right-to-left sheet for Arabic.
 */
function buildXlsx(string $sheetName, array $headers, array $rows, bool $rtl = false): string
{
    $sheetRows = '';
    foreach (array_merge([$headers], $rows) as $r => $row) {
        $cells = '';
        foreach (array_values($row) as $c => $value) {
            $ref = xlsxColumn($c) . ($r + 1);
            $style = $r === 0 ? ' s="1"' : '';
            if ((is_int($value) || is_float($value)) && $r > 0) {
                $cells .= "<c r=\"$ref\"><v>" . $value . '</v></c>';
            } elseif ((string) $value !== '') {
                $cells .= "<c r=\"$ref\" t=\"inlineStr\"$style><is><t xml:space=\"preserve\">" . xlsxText((string) $value) . '</t></is></c>';
            }
        }
        $sheetRows .= '<row r="' . ($r + 1) . "\">$cells</row>";
    }
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $ns = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    return buildZip([
        '[Content_Types].xml' => $xml . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . "<Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
        'xl/workbook.xml' => $xml . "<workbook $ns xmlns:r=\"$rel\"><sheets>"
            . '<sheet name="' . xlsxText(mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], '', $sheetName), 0, 31) ?: 'Sheet1')
            . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . "<Relationship Id=\"rId1\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet1.xml\"/>"
            . "<Relationship Id=\"rId2\" Type=\"$rel/styles\" Target=\"styles.xml\"/></Relationships>",
        'xl/styles.xml' => $xml . "<styleSheet $ns>"
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>',
        'xl/worksheets/sheet1.xml' => $xml . "<worksheet $ns><sheetViews><sheetView workbookViewId=\"0\""
            . ($rtl ? ' rightToLeft="1"' : '') . '><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . "<sheetData>$sheetRows</sheetData></worksheet>",
    ]);
}

// ---------------- Sending ----------------

// Send a file to download and stop
function sendDownload(string $content, string $fileName, string $type): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . $type);
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . strlen($content));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    echo $content;
    exit;
}
