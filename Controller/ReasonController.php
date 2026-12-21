<?php

include_once __DIR__ . '/../Model/Reason.php';
// Add new reason
function addReason()
{
    $name = trim($_POST['reason_name'] ?? '');
    checkSettingName('support_reason', $name);

    $stmt = $GLOBALS["pdo"]->prepare("INSERT INTO support_reason (name) VALUES (:name)");
    $stmt->execute([':name' => $name]);
    redirect_with_success('Saved.', '/settings');
}

// Names of reasons, support types and sources must be filled in and unique
function checkSettingName(string $table, string $name, int $exceptId = 0): void
{
    $path = ['supports' => '/settings?tab=types', 'support_sources' => '/settings?tab=sources'][$table] ?? '/settings';
    if ($name === '') {
        redirect_with_errors(["Name is required."], $path);
    }
    if (too_long($name)) {
        redirect_with_errors(["Text is too long."], $path);
    }
    if (value_taken($table, 'name', $name, $exceptId)) {
        redirect_with_errors(["This name already exists."], $path);
    }
}

// Update reason
function updateReason()
{
    $id = (int) ($_POST['reason_id'] ?? 0);
    $name = trim($_POST['reason_name'] ?? '');
    checkSettingName('support_reason', $name, $id);

    $stmt = $GLOBALS["pdo"]->prepare("UPDATE support_reason SET name=:name WHERE id=:id");
    $stmt->execute([':id' => $id, ':name' => $name]);
    redirect_with_success('Saved.', '/settings');
}


function findReasonById($id)
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT *  FROM support_reason WHERE id = ?");
    $stmt->execute([$id]);

    $stmt->setFetchMode(PDO::FETCH_CLASS, "Reason");

    return $stmt->fetch();
}


// Name of a reason, or null if it is empty or has been deleted
function reasonName($id): ?string
{
    if (!$id) {
        return null;
    }
    $reason = findReasonById($id);
    return $reason ? $reason->getName() : null;
}

function getAllReasons()
{
    return $reasons = $GLOBALS["pdo"]->query("SELECT * FROM support_reason ")->fetchAll(PDO::FETCH_CLASS, "Reason");


}