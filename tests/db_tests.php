<?php
// Tests against a real MySQL/MariaDB database. Each test starts from database/schema.sql and the
// small set of records below. Loaded by run.php; skipped when no test database can be reached.

const TEST_DB_NAME = 'musaed_test'; // fixed, so the tests can never empty a real database

function connectTestDatabase(): PDO
{
    $env = fn(string $k, string $default) => getenv($k) !== false ? getenv($k) : $default;
    $dsn = 'mysql:host=' . $env('TEST_DB_HOST', 'localhost') . ';port=' . $env('TEST_DB_PORT', '3306') . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $env('TEST_DB_USER', 'root'), $env('TEST_DB_PASS', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3,
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . TEST_DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    $pdo->exec('USE `' . TEST_DB_NAME . '`');
    $GLOBALS['pdo'] = $pdo;
    return $pdo;
}

// Empty the test database and load the schema and these records:
//   types: Money ($, id 1), Food (pack, id 2); donors: Alice (1), Bob (2); reason: Poor (1)
//   people: Sara (1, +961 phone), Omar (2, no code), Huda (3, archived)
//   support given: Sara 100 $ 2026-01-10, Sara 5 packs 2026-03-05, Omar 40 $ 2025-12-20 (Bob), Huda 10 $ 2026-01-10
//   donations: Alice 500 $ 2026-01-02, Bob 20 packs 2026-03-01, Alice 50 $ 2025-11-11 (deleted)
function resetTestDatabase(PDO $pdo): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $pdo->exec("DROP TABLE `$t`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    $pdo->exec(file_get_contents('database/schema.sql'));
    $pdo->exec("
        INSERT INTO users (id, username, password_hash, role_id) VALUES (1, 'tester', 'x', 1);
        INSERT INTO support_reason (id, name) VALUES (1, 'Poor');
        INSERT INTO supports (id, name, unit) VALUES (1, 'Money', '$'), (2, 'Food', 'pack');
        INSERT INTO support_sources (id, name) VALUES (1, 'Alice'), (2, 'Bob');
        INSERT INTO beneficiaries (id, reason_id, full_name, phone, deleted_at) VALUES
            (1, 1, 'Sara', '+961 3 123 456', NULL), (2, NULL, 'Omar', '03 999 999', NULL), (3, 1, 'Huda', NULL, NOW());
        INSERT INTO beneficiary_supports (beneficiary_id, support_id, reason_id, source_id, amount, date_given) VALUES
            (1, 1, 1, 1, 100, '2026-01-10'), (1, 2, 1, NULL, 5, '2026-03-05'), (2, 1, NULL, 2, 40, '2025-12-20'),
            (3, 1, 1, NULL, 10, '2026-01-10');
        INSERT INTO donations (source_id, support_id, amount, date_received, created_by, deleted_at) VALUES
            (1, 1, 500, '2026-01-02', 1, NULL), (2, 2, 20, '2026-03-01', 1, NULL), (1, 1, 50, '2025-11-11', 1, NOW());
    ");
    $_SESSION['user'] = ['id' => 1, 'username' => 'tester'];
    $GLOBALS['access'] = ['super' => true, 'role' => 'Super admin', 'permissions' => array_keys(PERMISSIONS)];
}

$names = fn(array $people) => array_map(fn($b) => $b->getFullName(), $people);

// ---------------- Reports ----------------

test('reports: no filters lists everyone not archived', function () use ($names) {
    assert_same(['Omar', 'Sara'], $names(getFilteredBeneficiaries(reportFilters([]))));
}, true);

test('reports: a date range keeps people given support in it', function () use ($names) {
    assert_same(['Sara'], $names(getFilteredBeneficiaries(reportFilters(['from' => '2026-01-01', 'to' => '2026-01-31']))));
    assert_same(['Omar'], $names(getFilteredBeneficiaries(reportFilters(['to' => '2025-12-31']))));
    assert_same([], $names(getFilteredBeneficiaries(reportFilters(['from' => '2026-04-01']))));
    assert_same(['Omar'], $names(getFilteredBeneficiaries(reportFilters(['date' => '2025']))), 'old year link');
}, true);

test('reports: type, source and dates must match the same record', function () use ($names) {
    // Sara got Money in January and Food in March: Food in January matches no single record
    assert_same([], $names(getFilteredBeneficiaries(reportFilters(['support_id' => '2', 'from' => '2026-01-01', 'to' => '2026-01-31']))));
    assert_same(['Sara'], $names(getFilteredBeneficiaries(reportFilters(['support_id' => '2', 'from' => '2026-03-01', 'to' => '2026-03-31']))));
}, true);

test('reports: totals per person follow the date range', function () {
    $filters = reportFilters(['from' => '2026-03-01', 'to' => '2026-03-31']);
    $totals = getSupportTotals(reportTotalsFilters($filters, 1));
    assert_same(1, count($totals));
    assert_same('Food', $totals[0]['name']);
    assert_same(5.0, (float) $totals[0]['total']);
}, true);

// ---------------- Donations ----------------

test('donations: date range on the list, count and totals; deleted ones left out', function () {
    $all = donationFilters([]);
    assert_same(2, countDonations($all));
    assert_same(1, countDonations([], true), 'deleted');
    $march = donationFilters(['from' => '2026-03-01', 'to' => '2026-03-31']);
    assert_same(1, countDonations($march));
    $list = getDonations($march, 1);
    assert_same('Bob', $list[0]->donor_name);
    assert_same([['Food', 'pack', 20.0]], array_map(fn($t) => [$t['name'], $t['unit'], (float) $t['total']], getDonationTotals($march)));
    assert_same(2, count(getDonations($all, null)), 'all of them, for downloads');
}, true);

test('donations: old ?year= links become that whole year', function () {
    $f = donationFilters(['year' => '2026']);
    assert_same(['2026-01-01', '2026-12-31'], [$f['date_from'], $f['date_to']]);
    assert_same(2, countDonations($f));
}, true);

test('donations: balance between two dates', function () {
    $balance = fn(?string $from, ?string $to) => array_column(array_map(
        fn($r) => [$r['name'], (float) $r['received'], (float) $r['given']], getDonationBalance($from, $to)), null, 0);
    // All dates: support before the first donation (Omar, 2025-12-20) is not counted as given
    $all = $balance(null, null);
    assert_same(['Money', 500.0, 110.0], $all['Money']);
    assert_same(['Food', 20.0, 5.0], $all['Food']);
    $jan = $balance('2026-01-01', '2026-01-31');
    assert_same(['Money', 500.0, 110.0], $jan['Money']);
    assert_true(!isset($jan['Food']), 'no Food in January');
}, true);

// ---------------- Downloads ----------------

test('export: reports table has one column per type and the filtered people', function () {
    $t = exportTable('beneficiaries', ['from' => '2026-01-01', 'to' => '2026-12-31']);
    assert_same([__('Full Name'), __('Phone'), __('Reason'), __('Child In Kottab'), 'Food (pack)', 'Money ($)'], $t['headers']);
    assert_same([['Sara', '+961 3 123 456', 'Poor', '', 5.0, 100.0]], $t['rows']);
    assert_same('2026', $t['subtitle']);
}, true);

test('export: donations table, newest first, with the filters in the subtitle', function () {
    $t = exportTable('donations', ['source_id' => '1']);
    assert_same(1, count($t['rows']));
    assert_same(['2026-01-02', 'Alice', 'Money', 500.0, '$', '', '', 'tester'], $t['rows'][0]);
    assert_same('Alice', $t['subtitle']);
    $csv = buildCsv($t['headers'], $t['rows']);
    assert_true(str_contains($csv, '2026-01-02,Alice,Money,500,$,,,tester'), 'CSV row');
}, true);

// ---------------- Backups ----------------

test('backup: download then restore brings every table back as it was', function () {
    $pdo = $GLOBALS['pdo'];
    $snapshot = function () use ($pdo): array {
        $data = [];
        foreach (backupTables($pdo) as $t) {
            $data[$t] = $pdo->query("SELECT * FROM `$t` ORDER BY 1")->fetchAll();
        }
        return $data;
    };
    // Text that is hard to escape: quotes, backslashes, line breaks, Arabic, emoji
    $pdo->prepare("UPDATE beneficiaries SET notes = ? WHERE id = 1")->execute(["it's \"quoted\" \\ back\nslash\r\n؛ سطر 🌙"]);
    $before = $snapshot();

    $file = tempnam(sys_get_temp_dir(), 'bak');
    $out = fopen($file, 'wb');
    writeBackup($pdo, $out);
    fclose($out);
    assert_same(null, checkBackupFile($file), 'the file passes the check');

    // Change things after the backup, then restore
    $pdo->exec("DELETE FROM donations");
    $pdo->exec("UPDATE beneficiaries SET full_name = 'Changed'");
    $pdo->exec("INSERT INTO support_reason (name) VALUES ('Added later')");
    runBackup($pdo, $file);
    unlink($file);

    assert_same($before, $snapshot());
    assert_same('1', (string) $pdo->query('SELECT @@FOREIGN_KEY_CHECKS')->fetchColumn(), 'foreign key checks back on');
    // The restored tables still enforce their keys
    $threw = false;
    try {
        $pdo->exec("INSERT INTO donations (source_id, support_id, amount, date_received) VALUES (999, 1, 1, '2026-01-01')");
    } catch (PDOException) {
        $threw = true;
    }
    assert_true($threw, 'foreign keys enforced after restore');
}, true);

test('backup: a safety copy is written to backups/ and listed', function () {
    $name = saveSafetyCopy($GLOBALS['pdo']);
    try {
        assert_true(in_array($name, array_column(listSafetyCopies(), 0), true), 'listed');
        assert_same(null, checkBackupFile(BACKUP_DIR . '/' . $name), 'complete');
        assert_true(is_file(BACKUP_DIR . '/.htaccess'), 'folder locked');
    } finally {
        unlink(BACKUP_DIR . '/' . $name);
    }
}, true);

// ---------------- Roles ----------------

test('roles: assigning admins moves them to the role, but never yourself', function () {
    $pdo = $GLOBALS['pdo'];
    $pdo->exec("INSERT INTO users (id, username, password_hash, role_id) VALUES (2, 'amal', 'x', 2), (3, 'badr', 'x', NULL)");
    assert_same(2, assignAdminsToRole(3, ['2', '3', '1', 'x'], 1), 'amal and badr move, tester is you');
    $roles = $pdo->query("SELECT id, role_id FROM users ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
    assert_same([1 => 1, 2 => 3, 3 => 3], array_map('intval', $roles));
    assert_same(0, assignAdminsToRole(3, ['2'], 1), 'already in the role');
    assert_same(0, assignAdminsToRole(3, [], 1));
}, true);

// ---------------- Stock ----------------

test('stock: counted types go up and down, others are left alone', function () {
    $pdo = $GLOBALS['pdo'];
    $pdo->exec("UPDATE supports SET stock = 10 WHERE id = 2"); // Food is counted, Money isn't
    changeStock(2, -3);
    changeStock(2, 1.5);
    changeStock(1, -40);
    $stock = $pdo->query("SELECT id, stock FROM supports ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
    assert_same([1 => null, 2 => '8.50'], $stock);

    $food = findSupportById(2);
    assert_same(null, stockError($food, '8.5'), 'all of it');
    assert_same('Only 8.50 pack left in stock.', stockError($food, '9'));
    assert_same(null, stockError($food, '10', 2), 'the record being edited gives its 2 back');
    assert_same(null, stockError(findSupportById(1), '99999'), 'money is not counted');
}, true);
