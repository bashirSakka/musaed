<?php
// Donations: what each donor gave. Donors are the sources kept in Settings; a donor typed in
// that isn't on the list yet is added to it. Donations are only marked as deleted, so they can be restored.

include_once __DIR__ . '/../Model/Donation.php';
include_once __DIR__ . '/../Model/Source.php';

const DONATIONS_PATH = '/donations';
const DONATION_NOTES_MAX = 1000;
const DONATIONS_PER_PAGE = 50;
const DELETED_DONATIONS_SHOWN = 100;

// The permission each action on the donations page needs
const DONATION_ACTIONS = [
    'add_donations' => 'record_donations',
    'update_donation' => 'record_donations',
    'delete_donation' => 'record_donations',
    'restore_donation' => 'record_donations',
    'update_donor' => 'record_donations',
];

function handleDonationAction(string $action): never
{
    match ($action) {
        'add_donations' => addDonations(),
        'update_donation' => updateDonation(),
        'delete_donation' => setDonationDeleted(true),
        'restore_donation' => setDonationDeleted(false),
        'update_donor' => updateDonor(),
    };
}

// The lines of the add form, without the ones left completely empty
function postedDonationLines(): array
{
    $lines = [];
    foreach ((array) ($_POST['lines'] ?? []) as $line) {
        if (!is_array($line)) {
            continue;
        }
        $line = array_map(fn($v) => is_string($v) ? $v : '', $line);
        if (trim(($line['donor'] ?? '') . ($line['amount'] ?? '') . ($line['notes'] ?? '')) !== '') {
            $lines[] = $line;
        }
    }
    return $lines;
}

/**
 * Check one line of the form. $n is its number, shown in the errors when the form has several lines.
 * Returns [values, errors]; values has donor (a name), support_id, amount, beneficiary_id, notes.
 */
function readDonationLine(array $line, ?int $n): array
{
    $prefix = $n !== null ? sprintf(__('Donor %d'), $n) . ': ' : '';
    $donor = trim(preg_replace('/\s+/u', ' ', $line['donor'] ?? ''));
    $type = findSupportById((int) ($line['support_id'] ?? 0));
    $amount = western_digits(trim($line['amount'] ?? ''));
    if (preg_match('/^\d{1,3}([,،]\d{3})+(\.\d+)?$/Du', $amount)) { // thousands written as 1,000
        $amount = str_replace([',', '،'], '', $amount);
    }
    $beneficiaryId = (int) ($line['beneficiary_id'] ?? 0) ?: null;
    $notes = trim($line['notes'] ?? '');

    $errors = [];
    if ($donor === '') {
        $errors[] = $prefix . __("Enter the donor's name.");
    } elseif (too_long($donor)) {
        $errors[] = $prefix . __('Text is too long.');
    }
    if (!$type) {
        $errors[] = $prefix . __('Choose a support type.');
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $amount) || (float) $amount <= 0) { // fits DECIMAL(10,2)
        $errors[] = $prefix . __('Amount must be a number more than 0, such as 50 or 50.25.');
    }
    if ($beneficiaryId !== null && !findBeneficiaryById($beneficiaryId)) {
        $errors[] = $prefix . __('Choose a person from the list.');
    }
    if (too_long($notes, DONATION_NOTES_MAX)) {
        $errors[] = $prefix . __('Text is too long.');
    }
    return [[
        'donor' => $donor,
        'support_id' => $type?->getId(),
        'amount' => $amount,
        'beneficiary_id' => $beneficiaryId,
        'notes' => $notes !== '' ? $notes : null,
    ], $errors];
}

function readDonationDate(): array
{
    $date = $_POST['date'] ?? '';
    $parsed = is_string($date) ? DateTime::createFromFormat('!Y-m-d', $date) : false;
    $valid = $parsed && $parsed->format('Y-m-d') === $date;
    return [$valid ? $date : '', $valid ? [] : [__('Enter a valid date.')]];
}

// Send the form back with what was typed. The lines are lists, which redirect_with_errors() leaves out.
// $newDonors are names to confirm: the form then shows a box to tick to add them.
function rejectDonationForm(array $errors, string $form, array $newDonors = []): never
{
    $_SESSION['old'] = ['form' => $form, 'data' => [
        'date' => is_string($_POST['date'] ?? null) ? $_POST['date'] : '',
        'donation_id' => is_string($_POST['donation_id'] ?? null) ? $_POST['donation_id'] : '',
        'lines' => postedDonationLines() ?: [[]],
        'new_donors' => $newDonors,
    ]];
    redirect_with_errors($errors, DONATIONS_PATH);
}

// Names in these lines that are not on the donor list yet, each once
function unknownDonors(array $values): array
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT COUNT(*) FROM support_sources WHERE name = ?");
    $unknown = [];
    foreach ($values as $v) {
        $stmt->execute([$v['donor']]);
        if (!$stmt->fetchColumn() && !in_array(mb_strtolower($v['donor']), array_map('mb_strtolower', $unknown), true)) {
            $unknown[] = $v['donor'];
        }
    }
    return $unknown;
}

// A misspelt name would quietly add a second donor, so a new name is saved only once the box is ticked
function confirmNewDonors(array $values, string $form): void
{
    $unknown = unknownDonors($values);
    if ($unknown && empty($_POST['confirm_new_donors'])) {
        rejectDonationForm([sprintf(__('Not on the donor list yet: %s. Check the spelling, or tick the box to add them as new donors.'),
            implode(__(', '), $unknown))], $form, $unknown);
    }
}

// The donor with this name, added to the list first if there is none
function donorIdByName(string $name): int
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT id FROM support_sources WHERE name = ?");
    $stmt->execute([$name]);
    $id = $stmt->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    $GLOBALS['pdo']->prepare("INSERT INTO support_sources (name) VALUES (?)")->execute([$name]);
    return (int) $GLOBALS['pdo']->lastInsertId();
}

// One date, and one line per donor: e.g. four people who each gave money on the same day
function addDonations(): never
{
    [$date, $errors] = readDonationDate();
    $lines = postedDonationLines();
    if (!$lines) {
        $errors[] = __('Fill in at least one donor.');
    }
    $values = [];
    foreach ($lines as $i => $line) {
        [$v, $lineErrors] = readDonationLine($line, count($lines) > 1 ? $i + 1 : null);
        $values[] = $v;
        $errors = array_merge($errors, $lineErrors);
    }
    if ($errors) {
        rejectDonationForm($errors, 'add_donations');
    }
    confirmNewDonors($values, 'add_donations');

    in_transaction(function () use ($date, $values) {
        $insert = $GLOBALS['pdo']->prepare("INSERT INTO donations
            (source_id, support_id, amount, date_received, beneficiary_id, notes, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($values as $v) {
            changeStock((int) $v['support_id'], (float) $v['amount']);
            $insert->execute([donorIdByName($v['donor']), $v['support_id'], $v['amount'], $date,
                $v['beneficiary_id'], $v['notes'], current_user()['id']]);
        }
    });
    redirect_with_success(count($values) === 1 ? 'Saved.' : sprintf(__('%d donations saved.'), count($values)), DONATIONS_PATH);
}

function updateDonation(): never
{
    $donation = findDonation((int) ($_POST['donation_id'] ?? 0));
    if (!$donation || $donation->isDeleted()) {
        redirect_with_errors(['This record no longer exists.'], DONATIONS_PATH);
    }
    [$date, $errors] = readDonationDate();
    [$v, $lineErrors] = readDonationLine(postedDonationLines()[0] ?? [], null);
    $errors = array_merge($errors, $lineErrors);
    if ($errors) {
        rejectDonationForm($errors, 'edit_donation');
    }
    confirmNewDonors([$v], 'edit_donation');

    in_transaction(function () use ($donation, $date, $v) {
        changeStock($donation->getSupportId(), -$donation->getAmount());
        changeStock((int) $v['support_id'], (float) $v['amount']);
        $GLOBALS['pdo']->prepare("UPDATE donations SET source_id = ?, support_id = ?, amount = ?, date_received = ?,
                beneficiary_id = ?, notes = ?, updated_by = ?, updated_at = NOW() WHERE id = ?")
            ->execute([donorIdByName($v['donor']), $v['support_id'], $v['amount'], $date,
                $v['beneficiary_id'], $v['notes'], current_user()['id'], $donation->getId()]);
    });
    redirect_with_success('Saved.', DONATIONS_PATH);
}

function setDonationDeleted(bool $deleted): never
{
    $donation = findDonation((int) ($_POST['donation_id'] ?? 0));
    if (!$donation) {
        redirect_with_errors(['This record no longer exists.'], DONATIONS_PATH);
    }
    if ($donation->isDeleted() !== $deleted) {
        in_transaction(function () use ($donation, $deleted) {
            changeStock($donation->getSupportId(), ($deleted ? -1 : 1) * $donation->getAmount());
            $GLOBALS['pdo']->prepare("UPDATE donations SET deleted_at = " . ($deleted ? "NOW()" : "NULL") . ",
                    updated_by = ?, updated_at = NOW() WHERE id = ?")
                ->execute([current_user()['id'], $donation->getId()]);
        });
    }
    redirect_with_success($deleted ? 'Deleted. You can restore it from Deleted records.' : 'Restored.', DONATIONS_PATH);
}

// A donor's name, phone and notes
function updateDonor(): never
{
    $back = DONATIONS_PATH . '?tab=donors';
    $donor = findSourceById((int) ($_POST['donor_id'] ?? 0));
    if (!$donor) {
        redirect_with_errors(['This record no longer exists.'], $back);
    }
    $name = trim(preg_replace('/\s+/u', ' ', is_string($_POST['donor_name'] ?? null) ? $_POST['donor_name'] : ''));
    $phone = phone_join(is_string($_POST['phone_code'] ?? null) ? $_POST['phone_code'] : '',
        is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
    $notes = trim(is_string($_POST['donor_notes'] ?? null) ? $_POST['donor_notes'] : '');

    $errors = [];
    if ($name === '') {
        $errors[] = 'Name is required.';
    } elseif (value_taken('support_sources', 'name', $name, $donor->getId())) {
        $errors[] = 'This name already exists.';
    }
    if (too_long($name) || too_long($phone, 50) || too_long($notes, DONATION_NOTES_MAX)) {
        $errors[] = 'Text is too long.';
    }
    if ($errors) {
        $_SESSION['old'] = ['form' => 'edit_donor', 'data' => array_filter($_POST, 'is_string')];
        redirect_with_errors($errors, $back);
    }

    $GLOBALS['pdo']->prepare("UPDATE support_sources SET name = ?, phone = ?, notes = ? WHERE id = ?")
        ->execute([$name, $phone !== '' ? $phone : null, $notes !== '' ? $notes : null, $donor->getId()]);
    redirect_with_success('Saved.', $back);
}

const DONATION_SELECT = "SELECT d.*, src.name AS donor_name, s.name AS support_name, s.unit AS support_unit,
        b.full_name AS beneficiary_name, u.username AS created_by_name, uu.username AS updated_by_name
    FROM donations d
    JOIN support_sources src ON src.id = d.source_id
    JOIN supports s ON s.id = d.support_id
    LEFT JOIN beneficiaries b ON b.id = d.beneficiary_id
    LEFT JOIN users u ON u.id = d.created_by
    LEFT JOIN users uu ON uu.id = d.updated_by";

function findDonation(int $id): ?Donation
{
    $stmt = $GLOBALS['pdo']->prepare(DONATION_SELECT . " WHERE d.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchObject('Donation') ?: null;
}

// The donations page's filters read from the query: donor, type and dates. ?year=2026 (links from
// before date ranges) is that whole year. A value that isn't valid is ignored.
function donationFilters(array $query): array
{
    $query = array_filter($query, 'is_string');
    $positiveId = fn($v) => ctype_digit((string) $v) && (int) $v > 0 ? (int) $v : null;
    [$from, $to] = date_range_from_query($query, 'year');
    return [
        'source_id' => $positiveId($query['source_id'] ?? ''),
        'support_id' => $positiveId($query['support_id'] ?? ''),
        'date_from' => $from,
        'date_to' => $to,
    ];
}

// The conditions for these filters (all optional): source_id, support_id, year, month, date_from, date_to
function donationFilterSql(array $filters, string $alias = 'd'): array
{
    $sql = '';
    $params = [];
    foreach ([
        'source_id' => "$alias.source_id",
        'support_id' => "$alias.support_id",
        'year' => "YEAR($alias.date_received)",
        'month' => "MONTH($alias.date_received)",
    ] as $key => $column) {
        if (!empty($filters[$key])) {
            $sql .= " AND $column = ?";
            $params[] = (int) $filters[$key];
        }
    }
    [$dateSql, $dateParams] = date_range_sql("$alias.date_received", $filters['date_from'] ?? null, $filters['date_to'] ?? null);
    return [$sql . $dateSql, array_merge($params, $dateParams)];
}

// One page of the current donations, newest first; with no page, all of them (for downloads)
function getDonations(array $filters, ?int $page): array
{
    [$where, $params] = donationFilterSql($filters);
    $limit = $page !== null ? " LIMIT " . DONATIONS_PER_PAGE . " OFFSET " . (($page - 1) * DONATIONS_PER_PAGE) : '';
    $stmt = $GLOBALS['pdo']->prepare(DONATION_SELECT . " WHERE d.deleted_at IS NULL" . $where
        . " ORDER BY d.date_received DESC, d.id DESC" . $limit);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_CLASS, 'Donation');
}

// How many current donations match these filters, or how many are deleted
function countDonations(array $filters = [], bool $deleted = false): int
{
    [$where, $params] = donationFilterSql($filters);
    $stmt = $GLOBALS['pdo']->prepare("SELECT COUNT(*) FROM donations d WHERE d.deleted_at IS " . ($deleted ? "NOT NULL" : "NULL") . $where);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

// The most recently deleted donations
function getDeletedDonations(): array
{
    return $GLOBALS['pdo']->query(DONATION_SELECT . " WHERE d.deleted_at IS NOT NULL
        ORDER BY d.deleted_at DESC, d.id DESC LIMIT " . DELETED_DONATIONS_SHOWN)->fetchAll(PDO::FETCH_CLASS, 'Donation');
}

// Total received per support type, in the same shape as getSupportTotals(), so showTotals() can print it
function getDonationTotals(array $filters = []): array
{
    [$where, $params] = donationFilterSql($filters);
    $stmt = $GLOBALS['pdo']->prepare("SELECT s.name, s.unit, SUM(d.amount) AS total, COUNT(*) AS records
        FROM donations d JOIN supports s ON s.id = d.support_id
        WHERE d.deleted_at IS NULL $where GROUP BY s.id, s.name, s.unit ORDER BY s.name");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Per support type: received from donors, given to people, and what is left, between these dates (both optional).
 * Given counts support records from the date of the first donation on: support given before
 * donations were recorded here came from money that was never entered, so it would only make the balance negative.
 */
function getDonationBalance(?string $from = null, ?string $to = null): array
{
    [$receivedSql, $receivedParams] = date_range_sql('date_received', $from, $to);
    [$givenSql, $givenParams] = date_range_sql('date_given', $from, $to);
    $stmt = $GLOBALS['pdo']->prepare("SELECT s.name, s.unit, COALESCE(r.total, 0) AS received, COALESCE(g.total, 0) AS given
        FROM supports s
        LEFT JOIN (SELECT support_id, SUM(amount) AS total FROM donations
                   WHERE deleted_at IS NULL" . $receivedSql . " GROUP BY support_id) r ON r.support_id = s.id
        LEFT JOIN (SELECT support_id, SUM(amount) AS total FROM beneficiary_supports
                   WHERE deleted_at IS NULL" . $givenSql . "
                     AND date_given >= (SELECT MIN(date_received) FROM donations WHERE deleted_at IS NULL)
                   GROUP BY support_id) g ON g.support_id = s.id
        WHERE r.total IS NOT NULL OR g.total IS NOT NULL
        ORDER BY s.name");
    $stmt->execute(array_merge($receivedParams, $givenParams));
    return $stmt->fetchAll();
}

// Every donor, with how many donations they made and the date of the latest
function getDonors(): array
{
    return $GLOBALS['pdo']->query("SELECT src.*, COUNT(d.id) AS donations, MAX(d.date_received) AS last_donation
        FROM support_sources src LEFT JOIN donations d ON d.source_id = src.id AND d.deleted_at IS NULL
        GROUP BY src.id ORDER BY src.name")->fetchAll(PDO::FETCH_CLASS, 'Source');
}
