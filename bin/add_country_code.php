<?php
// One-time update: add a country code to the phone numbers saved without one.
// Usage (from the project folder):
//   php bin/add_country_code.php <code>           shows what would change, saves nothing
//   php bin/add_country_code.php <code> --apply   saves it; back up the database first
// Numbers that already have a code are left alone, so running it twice is safe.
// Each change is added to the person's history together with the old number.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SESSION = ['user' => ['id' => null, 'username' => 'add_country_code']]; // the name shown in the history
require_once __DIR__ . '/../Config/auth.php'; // current_user(), for the history
require_once __DIR__ . '/../Config/lang.php';
require_once __DIR__ . '/../Config/phone.php';
require_once __DIR__ . '/../Controller/ActivityController.php';

$code = ltrim($argv[1] ?? '', '+');
$option = $argv[2] ?? '';
if (!isset(COUNTRY_CODES[$code]) || !in_array($option, ['', '--apply'], true) || $argc > 3) {
    fwrite(STDERR, "Usage: php bin/add_country_code.php <code> [--apply]\nCodes:\n");
    foreach (COUNTRY_CODES as $value => [, $english]) {
        fwrite(STDERR, "  $value  $english\n");
    }
    exit(1);
}

// The new number, or null when a person should look at it: two numbers, words, too short or too long
function number_with_code(string $code, string $phone): ?string
{
    $western = western_digits(trim($phone));
    $digits = preg_replace('/\D/', '', $western);
    if (!preg_match('/^[\d\s().-]+$/', $western) || strlen(ltrim($digits, '0')) < 6 || strlen($digits) > 15) {
        return null;
    }
    // The code is already there, only the + is missing
    if (str_starts_with($digits, $code) && strlen($digits) - strlen($code) >= 7) {
        $new = phone_join('', '+' . $digits);
    } elseif (strlen($digits) <= 11) {
        $new = phone_join($code, $western);
    } else {
        return null;
    }
    return strlen($new) > 50 ? null : $new; // 50 is the size of the database column
}

$pdo = require __DIR__ . '/../Config/db.php';
$changes = [];
$unclear = [];
// Archived people too, because they can be restored
foreach ($pdo->query("SELECT id, full_name, phone FROM beneficiaries WHERE TRIM(phone) <> '' ORDER BY id") as $row) {
    if (has_country_code($row['phone'])) {
        continue;
    }
    $new = number_with_code($code, $row['phone']);
    if ($new === null) {
        $unclear[] = $row;
    } else {
        $changes[] = $row + ['new' => $new];
    }
}

foreach ($changes as $c) {
    echo "#{$c['id']}  {$c['phone']}  ->  {$c['new']}  ({$c['full_name']})\n";
}
if ($unclear) {
    echo "\nNot changed, please check these by hand:\n";
    foreach ($unclear as $u) {
        echo "#{$u['id']}  {$u['phone']}  ({$u['full_name']})\n";
    }
}
echo "\n" . count($changes) . ' to change, ' . count($unclear) . " to check by hand.\n";

if ($option !== '--apply') {
    echo "This was only a preview, nothing was saved. Back up the database, then add --apply to save.\n";
    exit(0);
}

$saved = 0;
in_transaction(function () use ($pdo, $changes, &$saved) {
    // Skip a number that was edited in the app since it was read above
    $update = $pdo->prepare("UPDATE beneficiaries SET phone = ? WHERE id = ? AND phone = ?");
    foreach ($changes as $c) {
        $update->execute([$c['new'], $c['id'], $c['phone']]);
        if ($update->rowCount() === 1) {
            log_activity('beneficiary_edited', (int) $c['id'], [['Phone', $c['phone'], $c['new']]]);
            $saved++;
        }
    }
});
echo "Saved $saved numbers.\n";
