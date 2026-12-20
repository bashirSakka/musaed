<?php
include_once 'Model/Support.php';
include_once 'Model/SupportRecord.php';


function addSupportToBeneficiary(Beneficiary $ben)
{
    $supportId = (int) ($_POST["support_id"] ?? 0);
    $date = $_POST["date"] ?? '';
    // Accept Arabic digits too
    $amount = strtr(trim($_POST["amount"] ?? ''), [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.',
    ]);

    $errors = [];
    if (!findSupportById($supportId)) {
        $errors[] = "Choose a support type.";
    }
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        $errors[] = "Enter a valid date.";
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $amount)) { // fits DECIMAL(10,2)
        $errors[] = "Amount must be a number, such as 50 or 50.25.";
    }
    if ($errors) {
        redirect_with_errors($errors, '/view_beneficiary?id=' . $ben->getId());
    }

    $stmt = $GLOBALS["pdo"]->prepare("
    INSERT INTO beneficiary_supports
    (beneficiary_id, support_id, reason_id, date_given, amount)
    VALUES (?, ?, ?, ?, ?)
");
    $stmt->execute([$ben->getId(), $supportId, $ben->getReasonId(), $date, $amount]);

    header("Location:" . $_SERVER['REQUEST_URI']);
    exit;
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

function getBeneficiarySupports($id)
{
    // 1. Get everything in ONE query using JOIN
    $sql = "SELECT bs.*, s.name AS support_name 
            FROM beneficiary_supports bs
            JOIN supports s ON bs.support_id = s.id
            WHERE bs.beneficiary_id = ?
            ORDER BY bs.date_given DESC";

    $stmt = $GLOBALS["pdo"]->prepare($sql);
    $stmt->execute([$id]);

    $supports = [];

    // 2. Fetch directly into your Class
    while ($row = $stmt->fetchObject("SupportRecord")) {

        // Use the year for grouping
        $year = date('Y', strtotime($row->getDateGiven()));

        // 3. Store the formatted data
        $supports[$year][] = [
            'id' => $row->getId(),
            'type' => $row->support_name, // Populated by the JOIN
            'date' => formatDateGiven($row->getDateGiven()),
            'amount' => $row->getAmount()
        ];
    }

    return $supports;
}

function findSupportById($id)
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT * FROM supports WHERE id = ?");
    $stmt->execute([(int) $id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, "Support");
    $row = $stmt->fetch();
    return $row ? $row : null;
}
function findRecordByID($id)
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT * FROM beneficiary_supports WHERE beneficiary_id = ?");
    $stmt->execute([(int) $id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, "SupportRecord");
    return $stmt->fetch();
}

function getGivenSupports()
{
    $stmt = $GLOBALS["pdo"]->query("SELECT * FROM beneficiary_supports");
    return $stmt->fetchAll(PDO::FETCH_CLASS, "SupportRecord");
}

// Add new support type
function addSupport()
{
    $name = trim($_POST['type_name'] ?? '');
    $description = $_POST['type_description'] ?? '';
    checkSettingName('supports', $name);
    if (too_long($description)) {
        redirect_with_errors(["Text is too long."], '/settings');
    }

    $stmt = $GLOBALS["pdo"]->prepare("INSERT INTO supports (name, description) VALUES (:name, :description)");
    $stmt->execute([':name' => $name, ':description' => $description]);
    header("Location:" . BASE_URL . "/settings");
    exit;
}

// Update support type
function updateSupport()
{
    $id = (int) ($_POST['type_id'] ?? 0);
    $name = trim($_POST['type_name'] ?? '');
    $description = $_POST['type_description'] ?? '';
    checkSettingName('supports', $name, $id);
    if (too_long($description)) {
        redirect_with_errors(["Text is too long."], '/settings');
    }

    $stmt = $GLOBALS["pdo"]->prepare("UPDATE supports SET name=:name, description=:description WHERE id=:id");
    $stmt->execute([':id' => $id, ':name' => $name, ':description' => $description]);
    header("Location:" . BASE_URL . "/settings");
    exit;
}