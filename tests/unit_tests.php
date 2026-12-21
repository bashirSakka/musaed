<?php
// Tests that need no database. Loaded by run.php.

// ---------------- Date ranges ----------------

test('date: a real date is kept, anything else is ignored', function () {
    assert_same('2026-03-05', parse_date('2026-03-05'));
    assert_same(null, parse_date('2026-02-31'), 'day that does not exist');
    assert_same(null, parse_date('2026-3-5'), 'without leading zeros');
    assert_same(null, parse_date('1800-01-01'), 'year out of range');
    assert_same(null, parse_date(['2026-03-05']), 'a list');
    assert_same(null, parse_date("2026-03-05\n"), 'trailing line break');
});

test('date range: from and to are read, and swapped when typed the wrong way round', function () {
    assert_same(['2026-01-01', '2026-03-31'], date_range_from_query(['from' => '2026-01-01', 'to' => '2026-03-31']));
    assert_same(['2026-01-01', '2026-03-31'], date_range_from_query(['from' => '2026-03-31', 'to' => '2026-01-01']));
    assert_same(['2026-01-01', null], date_range_from_query(['from' => '2026-01-01']));
    assert_same([null, null], date_range_from_query([]));
});

test('date range: old links with only a year still work', function () {
    assert_same(['2025-01-01', '2025-12-31'], date_range_from_query(['date' => '2025'], 'date'));
    assert_same(['2025-01-01', '2025-12-31'], date_range_from_query(['year' => '2025']));
    assert_same([null, null], date_range_from_query(['year' => 'abc']));
    // A range typed in wins over the old year
    assert_same(['2026-02-01', null], date_range_from_query(['year' => '2025', 'from' => '2026-02-01']));
});

test('date range: SQL has a placeholder for each end that is set', function () {
    assert_same(['', []], date_range_sql('d.date_received', null, null));
    assert_same([' AND x >= ? AND x <= ?', ['2026-01-01', '2026-01-31']], date_range_sql('x', '2026-01-01', '2026-01-31'));
    assert_same([' AND x <= ?', ['2026-01-31']], date_range_sql('x', null, '2026-01-31'));
});

test('date range: presets cover whole months and years', function () {
    $p = date_range_presets(new DateTimeImmutable('2026-03-15'));
    assert_same(['2026-03-01', '2026-03-31'], $p['This month']);
    assert_same(['2026-02-01', '2026-02-28'], $p['Last month']);
    assert_same(['2026-01-01', '2026-12-31'], $p['This year']);
    assert_same(['2025-01-01', '2025-12-31'], $p['Last year']);
    $jan = date_range_presets(new DateTimeImmutable('2026-01-31'));
    assert_same(['2025-12-01', '2025-12-31'], $jan['Last month'], 'last month across a year end');
});

test('date range: label in words', function () {
    assert_same('', date_range_label(null, null));
    assert_same('2026', date_range_label('2026-01-01', '2026-12-31'));
    assert_same('Mar 2026', date_range_label('2026-03-01', '2026-03-31'));
    assert_same('05 Mar 2026 – 10 Apr 2026', date_range_label('2026-03-05', '2026-04-10'));
    assert_same('from 05 Mar 2026', date_range_label('2026-03-05', null));
});

// ---------------- Phone numbers and WhatsApp ----------------

test('phone: country code is split off and joined back', function () {
    assert_same(['961', '3 123 456'], phone_parts('+961 3 123 456'));
    assert_same(['', '03 123 456'], phone_parts('03 123 456'));
    assert_same('+961 3 123 456', phone_join('961', '03 123 456'), 'leading 0 dropped');
    assert_same('+39 06 1234 5678', phone_join('39', '06 1234 5678'), 'Italy keeps its 0');
    assert_same('+963 944 123 456', phone_join('961', '+963 944 123 456'), 'typed code wins');
});

test('phone: wa.me number only when there is a country code', function () {
    assert_same('9613123456', whatsapp_number('+961 3 123 456'));
    assert_same('9613123456', whatsapp_number('00961 3 123 456'));
    assert_same(null, whatsapp_number('03 123 456'));
    assert_same('9613123456', whatsapp_number('+٩٦١ ٣ ١٢٣ ٤٥٦'), 'Arabic digits');
});

// ---------------- Permissions ----------------

test('permissions: a permission brings the ones it needs', function () {
    assert_same(['view_people', 'view_reports', 'send_messages'], complete_permissions(['send_messages']));
    assert_same(['view_donations', 'record_donations'], complete_permissions(['record_donations']));
    assert_same([], complete_permissions(['not_a_permission']));
});

// ---------------- Export files ----------------

test('csv: Arabic text, quotes, and cells that could be read as formulas', function () {
    $csv = buildCsv(['Name', 'Amount'], [['أحمد "أبو علي"', 50.5], ['=HYPERLINK("x")', 3], ['+961 3', '-']]);
    assert_true(str_starts_with($csv, "\xEF\xBB\xBF"), 'starts with a byte order mark');
    $lines = explode("\n", trim(substr($csv, 3)));
    assert_same('Name,Amount', $lines[0]);
    assert_same('"أحمد ""أبو علي""",50.5', $lines[1]);
    assert_same('"\'=HYPERLINK(""x"")",3', $lines[2]);
    assert_same("\"'+961 3\",'-", $lines[3]);
});

test('xlsx: column letters', function () {
    assert_same('A', xlsxColumn(0));
    assert_same('Z', xlsxColumn(25));
    assert_same('AA', xlsxColumn(26));
    assert_same('AZ', xlsxColumn(51));
    assert_same('BA', xlsxColumn(52));
});

// Read the files back out of a .zip made by buildZip(), through its central directory
function readTestZip(string $zip): array
{
    $end = strrpos($zip, "PK\x05\x06");
    assert_true($end !== false, 'zip has an end record');
    $e = unpack('vdisk/vcdDisk/vonDisk/vtotal/Vsize/Voffset/vcomment', substr($zip, $end + 4, 18));
    $files = [];
    $pos = $e['offset'];
    for ($i = 0; $i < $e['total']; $i++) {
        assert_same("PK\x01\x02", substr($zip, $pos, 4), 'central directory entry');
        $c = unpack('vmade/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vnameLen/vextraLen/vcommentLen/vdisk/vint/Vext/Voffset',
            substr($zip, $pos + 4, 42));
        $name = substr($zip, $pos + 46, $c['nameLen']);
        assert_same("PK\x03\x04", substr($zip, $c['offset'], 4), "local header of $name");
        $l = unpack('vnameLen/vextraLen', substr($zip, $c['offset'] + 26, 4));
        $data = substr($zip, $c['offset'] + 30 + $l['nameLen'] + $l['extraLen'], $c['csize']);
        assert_same($c['crc'], crc32($data), "checksum of $name");
        $files[$name] = $data;
        $pos += 46 + $c['nameLen'] + $c['extraLen'] + $c['commentLen'];
    }
    return $files;
}

test('xlsx: a valid workbook, numbers as numbers and text that cannot become a formula', function () {
    $xlsx = buildXlsx('التبرعات', ['الاسم', 'Amount'], [['=1+1', 12.5], ["bad\x01char & <tag>", '']], true);
    $files = readTestZip($xlsx);
    foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $part) {
        assert_true(isset($files[$part]), "has $part");
        assert_true(simplexml_load_string($files[$part]) !== false, "$part is well-formed XML");
    }
    $sheet = $files['xl/worksheets/sheet1.xml'];
    assert_true(str_contains($sheet, 'rightToLeft="1"'), 'right-to-left sheet');
    assert_true(str_contains($sheet, '<c r="B2"><v>12.5</v></c>'), 'number cell');
    assert_true(str_contains($sheet, '<t xml:space="preserve">=1+1</t>'), 'formula-like text stays text');
    assert_true(!str_contains($sheet, '<f>'), 'no formulas');
    assert_true(str_contains($sheet, 'badchar &amp; &lt;tag&gt;'), 'escaped, control character removed');
    assert_true(!str_contains($sheet, 'r="B3"'), 'empty cell left out');
    assert_true(str_contains($files['xl/workbook.xml'], 'name="التبرعات"'), 'sheet named after the report');
    if (class_exists('ZipArchive')) { // a second opinion where PHP has the zip extension
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($tmp, $xlsx);
        $z = new ZipArchive();
        assert_same(true, $z->open($tmp, ZipArchive::CHECKCONS), 'ZipArchive opens it');
        $z->close();
        unlink($tmp);
    }
});

// ---------------- Backups ----------------

test('backup file check: only complete backups made by this app', function () {
    $tmp = tempnam(sys_get_temp_dir(), 'bak');
    file_put_contents($tmp, "DROP TABLE users;\n");
    assert_same('This is not a backup made by this app.', checkBackupFile($tmp));
    file_put_contents($tmp, BACKUP_MARKER . " 2026-01-01\nINSERT INTO x VALUES (1);\n");
    assert_same('This backup is incomplete. Download it again and retry.', checkBackupFile($tmp));
    file_put_contents($tmp, BACKUP_MARKER . " 2026-01-01\nSET NAMES utf8mb4;\n-- end of backup\n");
    assert_same(null, checkBackupFile($tmp));
    unlink($tmp);
});

// ---------------- Translations ----------------

test('translations: every text shown with __() is in both language files', function () {
    $en = require 'Lang/en.php';
    $ar = require 'Lang/ar.php';
    $missing = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS));
    foreach ($files as $f) {
        $path = str_replace('\\', '/', $f->getPathname());
        if (!str_ends_with($path, '.php') || preg_match('#/(node_modules|\.git|tests|Lang|backups)/#', $path)) {
            continue;
        }
        preg_match_all("/__(?:js)?\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($path), $m);
        foreach ($m[1] as $key) {
            $key = str_replace(["\\'", '\\\\'], ["'", '\\'], $key);
            foreach (['en' => $en, 'ar' => $ar] as $code => $dict) {
                if (!isset($dict[$key])) {
                    $missing[] = "$code: \"$key\" ($path)";
                }
            }
        }
    }
    assert_same([], $missing, 'missing translations');
});

test('translations: both language files have the same texts', function () {
    $en = require 'Lang/en.php';
    $ar = require 'Lang/ar.php';
    assert_same([], array_keys(array_diff_key($en, $ar)), 'only in en.php');
    assert_same([], array_keys(array_diff_key($ar, $en)), 'only in ar.php');
});
