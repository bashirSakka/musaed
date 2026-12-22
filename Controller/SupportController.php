<?php
include_once __DIR__ . '/../Model/Support.php';
include_once __DIR__ . '/../Model/SupportRecord.php';

// Read and check the add/edit support form. Returns [support type or null, source id or null, date, amount, errors].
function readSupportInput(): array
{
    $type = findSupportById((int) ($_POST["support_id"] ?? 0));
    $sourceId = (int) ($_POST["source_id"] ?? 0) ?: null; // optional
    $date = $_POST["date"] ?? '';
    // Accept Arabic digits too
    $amount = western_digits(trim($_POST["amount"] ?? ''));

    $errors = [];
    if (!$type) {
        $errors[] = "Choose a support type.";
    }
    if ($sourceId && !findSourceById($sourceId)) {
        $errors[] = "Choose a source from the list.";
    }
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        $errors[] = "Enter a valid date.";
    }
    if (!is_amount($amount)) {
        $errors[] = "Amount must be a number, such as 50 or 50.25.";
    }
    return [$type, $sourceId, $date, $amount, $errors];
}

// A number that fits DECIMAL(10,2), e.g. 50 or 50.25
function is_amount(string $amount): bool
{
    return (bool) preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $amount);
}

// The default amount from the support type form: null when left empty
function readDefaultAmount(): ?string
{
    $amount = western_digits(trim($_POST['type_default_amount'] ?? ''));
    if ($amount === '') {
        return null;
    }
    if (!is_amount($amount)) {
        redirect_with_errors(["Amount must be a number, such as 50 or 50.25."], '/settings?tab=types');
    }
    return $amount;
}

// The stock from the support type form: null when left empty, which means it isn't counted
function readStock(): ?string
{
    $stock = western_digits(trim($_POST['type_stock'] ?? ''));
    if ($stock === '') {
        return null;
    }
    if (!is_amount($stock)) {
        redirect_with_errors(["Stock must be a number, such as 200 or 12.5."], '/settings?tab=types');
    }
    return $stock;
}

// Adds to (or, with a negative amount, takes from) the stock of a type. Types whose stock isn't counted are left alone.
function changeStock(int $supportId, float $amount): void
{
    if ($amount != 0) {
        $GLOBALS["pdo"]->prepare("UPDATE supports SET stock = stock + ? WHERE id = ? AND stock IS NOT NULL")
            ->execute([$amount, $supportId]);
    }
}

// An error when giving this amount needs more than is in stock. $givenBack: what the record being edited already took.
function stockError(Support $type, string $amount, float $givenBack = 0): ?string
{
    $left = $type->getStock();
    if ($left === null || (float) $amount <= $left + $givenBack) {
        return null;
    }
    return sprintf(__('Only %s left in stock.'), formatAmount($left + $givenBack, $type->getUnit()));
}

function addSupportToBeneficiary(Beneficiary $ben)
{
    [$type, $sourceId, $date, $amount, $errors] = readSupportInput();
    if (!$errors && ($stockError = stockError($type, $amount))) {
        $errors[] = $stockError;
    }
    if ($errors) {
        redirect_with_errors($errors, beneficiaryPath($ben->getId()), 'add_support');
    }
    in_transaction(function () use ($ben, $type, $sourceId, $date, $amount) {
        changeStock($type->getId(), -(float) $amount);
        $GLOBALS["pdo"]->prepare("INSERT INTO beneficiary_supports (beneficiary_id, support_id, reason_id, source_id, date_given, amount)
                                  VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$ben->getId(), $type->getId(), $ben->getReasonId(), $sourceId, $date, $amount]);
        $record = findSupportRecord((int) $GLOBALS["pdo"]->lastInsertId(), $ben->getId());
        log_activity('support_added', $ben->getId(), [['Support', null, supportSummary($record)]]);
    });
    redirect_with_success('Saved.', beneficiaryPath($ben->getId()));
}

function updateSupportRecord(Beneficiary $ben): void
{
    $record = findSupportRecord((int) ($_POST['record_id'] ?? 0), $ben->getId());
    if (!$record || $record->isDeleted()) {
        redirect_with_errors(['This record no longer exists.'], beneficiaryPath($ben->getId()));
    }
    [$type, $sourceId, $date, $amount, $errors] = readSupportInput();
    $givenBack = $type && $type->getId() === $record->getSupportId() ? (float) $record->getAmount() : 0;
    if (!$errors && ($stockError = stockError($type, $amount, $givenBack))) {
        $errors[] = $stockError;
    }
    if ($errors) {
        redirect_with_errors($errors, beneficiaryPath($ben->getId()), 'edit_support');
    }
    in_transaction(function () use ($ben, $record, $type, $sourceId, $date, $amount) {
        changeStock($record->getSupportId(), (float) $record->getAmount());
        changeStock($type->getId(), -(float) $amount);
        $GLOBALS["pdo"]->prepare("UPDATE beneficiary_supports SET support_id = ?, source_id = ?, date_given = ?, amount = ? WHERE id = ?")
            ->execute([$type->getId(), $sourceId, $date, $amount, $record->getId()]);
        $old = supportSummary($record);
        $new = supportSummary(findSupportRecord($record->getId(), $ben->getId()));
        if ($old !== $new) {
            log_activity('support_edited', $ben->getId(), [['Support', $old, $new]]);
        }
    });
    redirect_with_success('Saved.', beneficiaryPath($ben->getId()));
}

// One record of this beneficiary, deleted or not
function findSupportRecord(int $id, int $beneficiaryId): ?SupportRecord
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT bs.*, s.name AS support_name, s.unit AS support_unit, src.name AS source_name
                                      FROM beneficiary_supports bs JOIN supports s ON s.id = bs.support_id
                                      LEFT JOIN support_sources src ON src.id = bs.source_id
                                      WHERE bs.id = ? AND bs.beneficiary_id = ?");
    $stmt->execute([$id, $beneficiaryId]);
    return $stmt->fetchObject("SupportRecord") ?: null;
}

// e.g. "50.25 $"; whole numbers are shown without decimals
function formatAmount($amount, ?string $unit): string
{
    if ($amount === null) {
        return '-';
    }
    $number = number_format((float) $amount, 2);
    if (str_ends_with($number, '.00')) {
        $number = substr($number, 0, -3);
    }
    return trim($number . ' ' . $unit);
}

// Plain text for the history, e.g. "Money, 50 $, 2026-03-05, Al-Noor Charity"
function supportSummary(SupportRecord $record): string
{
    return $record->support_name . ', ' . formatAmount($record->getAmount(), $record->support_unit) . ', ' . $record->getDateGiven()
        . ($record->source_name !== null ? ', ' . $record->source_name : '');
}

/**
 * Total given per support type. Types are never added together because their units differ.
 * Filters (all optional): beneficiary_id, support_id, source_id, year, month, date_from, date_to.
 * Returns rows of name, unit, total, records.
 */
function getSupportTotals(array $filters = []): array
{
    $sql = "SELECT s.name, s.unit, SUM(bs.amount) AS total, COUNT(*) AS records
            FROM beneficiary_supports bs JOIN supports s ON s.id = bs.support_id
            WHERE bs.deleted_at IS NULL";
    $params = [];
    foreach ([
        'beneficiary_id' => 'bs.beneficiary_id',
        'support_id' => 'bs.support_id',
        'source_id' => 'bs.source_id',
        'year' => 'YEAR(bs.date_given)',
        'month' => 'MONTH(bs.date_given)',
    ] as $key => $column) {
        if (!empty($filters[$key])) {
            $sql .= " AND $column = ?";
            $params[] = (int) $filters[$key];
        }
    }
    [$dateSql, $dateParams] = date_range_sql('bs.date_given', $filters['date_from'] ?? null, $filters['date_to'] ?? null);
    $sql .= $dateSql;
    array_push($params, ...$dateParams);
    $stmt = $GLOBALS["pdo"]->prepare($sql . " GROUP BY s.id, s.name, s.unit ORDER BY s.name");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Totals as tags, e.g. "Money: 130 $"
function showTotals(array $totals): void
{
    foreach ($totals as $t) {
        echo '<span class="tag me-1 mb-1"><bdi>' . htmlspecialchars($t['name']) . '</bdi>: <bdi>'
            . htmlspecialchars(formatAmount($t['total'], $t['unit'])) . '</bdi></span>';
    }
}


function getSupports()
{
    $stmt = $GLOBALS["pdo"]->query("SELECT * FROM supports");
    return $stmt->fetchAll(PDO::FETCH_CLASS, "Support");
}



// e.g. "05 Mar 2026" in English, "05 آذار 2026" in Arabic
function formatDateGiven(string $date): string
{
    $ts = strtotime($date);
    return date('d', $ts) . ' ' . __(date('M', $ts)) . ' ' . date('Y', $ts);
}

// Date of the newest support of each of these people: [beneficiary id => date]
function lastSupportDates(array $beneficiaryIds): array
{
    if (!$beneficiaryIds) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($beneficiaryIds), '?'));
    $stmt = $GLOBALS["pdo"]->prepare("SELECT beneficiary_id, MAX(date_given) FROM beneficiary_supports
                                      WHERE deleted_at IS NULL AND beneficiary_id IN ($marks) GROUP BY beneficiary_id");
    $stmt->execute($beneficiaryIds);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Records of a beneficiary, newest first: the current ones, or the deleted ones
function getBeneficiarySupports(int $id, bool $deleted = false): array
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT bs.*, s.name AS support_name, s.unit AS support_unit, src.name AS source_name
            FROM beneficiary_supports bs
            JOIN supports s ON bs.support_id = s.id
            LEFT JOIN support_sources src ON src.id = bs.source_id
            WHERE bs.beneficiary_id = ? AND bs.deleted_at IS " . ($deleted ? "NOT NULL" : "NULL") . "
            ORDER BY bs.date_given DESC, bs.id DESC");
    $stmt->execute([$id]);
    return $stmt->fetchAll(PDO::FETCH_CLASS, "SupportRecord");
}

function findSupportById($id)
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT * FROM supports WHERE id = ?");
    $stmt->execute([(int) $id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, "Support");
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function countGivenSupports(): int
{
    return (int) $GLOBALS["pdo"]->query("SELECT COUNT(*) FROM beneficiary_supports WHERE deleted_at IS NULL")->fetchColumn();
}

// Add new support type
function addSupport()
{
    $name = trim($_POST['type_name'] ?? '');
    $description = $_POST['type_description'] ?? '';
    $unit = trim($_POST['type_unit'] ?? '');
    checkSettingName('supports', $name);
    if (too_long($description) || too_long($unit, 50)) {
        redirect_with_errors(["Text is too long."], '/settings?tab=types');
    }
    $defaultAmount = readDefaultAmount();
    $stock = readStock();

    $stmt = $GLOBALS["pdo"]->prepare("INSERT INTO supports (name, unit, default_amount, stock, description)
                                      VALUES (:name, :unit, :amount, :stock, :description)");
    $stmt->execute([':name' => $name, ':unit' => $unit ?: null, ':amount' => $defaultAmount, ':stock' => $stock, ':description' => $description]);
    redirect_with_success('Saved.', '/settings?tab=types');
}

// Update support type
function updateSupport()
{
    $id = (int) ($_POST['type_id'] ?? 0);
    $name = trim($_POST['type_name'] ?? '');
    $description = $_POST['type_description'] ?? '';
    $unit = trim($_POST['type_unit'] ?? '');
    checkSettingName('supports', $name, $id);
    if (too_long($description) || too_long($unit, 50)) {
        redirect_with_errors(["Text is too long."], '/settings?tab=types');
    }
    $defaultAmount = readDefaultAmount();
    $stock = readStock();

    $stmt = $GLOBALS["pdo"]->prepare("UPDATE supports SET name=:name, unit=:unit, default_amount=:amount, stock=:stock, description=:description WHERE id=:id");
    $stmt->execute([':id' => $id, ':name' => $name, ':unit' => $unit ?: null, ':amount' => $defaultAmount, ':stock' => $stock, ':description' => $description]);
    redirect_with_success('Saved.', '/settings?tab=types');
}