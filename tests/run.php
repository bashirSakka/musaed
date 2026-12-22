<?php
// The app's automated tests. No libraries needed: run them with plain PHP from the project folder.
//
//   php tests/run.php                 unit tests, and the database tests if a test database can be reached
//   php tests/run.php --require-db    fail instead of skipping when there is no test database
//   php tests/run.php date            only the tests whose name contains "date"
//
// Database tests use their own database, musaed_test, which they empty and fill each run; your real data is never
// touched. Connection settings: TEST_DB_HOST (localhost), TEST_DB_PORT (3306), TEST_DB_USER (root), TEST_DB_PASS ('').
// The user needs the right to create and drop the musaed_test database.

error_reporting(E_ALL);
set_error_handler(function (int $no, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $no, $file, $line); // a warning or notice fails the test
});
chdir(dirname(__DIR__)); // the app includes some files relative to the project folder
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SESSION = [];
$_GET = [];

require 'Config/global_path.php';
require 'Config/permissions.php';
require 'Config/phone.php';
require 'Config/date_range.php';
$lang = 'en';
$translations = require 'Lang/en.php';
function __($key)
{
    return $GLOBALS['translations'][$key] ?? $key;
}
function western_digits(string $text): string
{
    return strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.']);
}
function too_long(string $value, int $max = 255): bool
{
    return !preg_match('/^.{0,' . $max . '}$/Dsu', $value);
}
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}
foreach (['Activity', 'Beneficiary', 'Child', 'Support', 'Reason', 'Source', 'Filtering', 'Message', 'Donation', 'Export', 'Backup', 'Admin'] as $c) {
    require_once "Controller/{$c}Controller.php";
}

// ---------------- The runner ----------------

final class TestFailure extends Exception {}

$GLOBALS['tests'] = [];
function test(string $name, callable $body, bool $needsDb = false): void
{
    $GLOBALS['tests'][] = [$name, $body, $needsDb];
}

function assert_same(mixed $expected, mixed $actual, string $what = ''): void
{
    if ($expected !== $actual) {
        throw new TestFailure(($what !== '' ? "$what: " : '') . 'expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true));
    }
}

function assert_true(bool $condition, string $what): void
{
    if (!$condition) {
        throw new TestFailure($what);
    }
}

require __DIR__ . '/unit_tests.php';
require __DIR__ . '/db_tests.php';

$args = array_slice($argv, 1);
$requireDb = in_array('--require-db', $args, true);
$only = array_values(array_filter($args, fn($a) => !str_starts_with($a, '--')))[0] ?? '';

$pdo = null;
$dbError = null;
try {
    $pdo = connectTestDatabase();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$passed = $failed = $skipped = 0;
foreach ($GLOBALS['tests'] as [$name, $body, $needsDb]) {
    if ($only !== '' && stripos($name, $only) === false) {
        continue;
    }
    if ($needsDb && !$pdo) {
        $skipped++;
        continue;
    }
    try {
        if ($needsDb) {
            resetTestDatabase($pdo);
        }
        $body();
        $passed++;
        echo "  ok    $name\n";
    } catch (Throwable $e) {
        $failed++;
        $where = $e instanceof TestFailure ? '' : ' (' . get_class($e) . ' at ' . basename($e->getFile()) . ':' . $e->getLine() . ')';
        echo "  FAIL  $name\n        " . $e->getMessage() . "$where\n";
    }
}

echo "\n$passed passed, $failed failed" . ($skipped ? ", $skipped skipped (no test database: $dbError)" : '') . "\n";
exit($failed || ($skipped && $requireDb) ? 1 : 0);
