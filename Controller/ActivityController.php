<?php
// History of changes: who did what to a beneficiary, and when.

// Run several statements as one step: either all of them are saved or none.
function in_transaction(callable $work): void
{
    $pdo = $GLOBALS['pdo'];
    $pdo->beginTransaction();
    try {
        $work();
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// $details is a list of [field, old value, new value]; use null where there is no value.
function log_activity(string $action, int $beneficiaryId, array $details = []): void
{
    $user = current_user();
    $GLOBALS['pdo']->prepare("INSERT INTO activity_log (user_id, username, action, beneficiary_id, details)
                              VALUES (?, ?, ?, ?, ?)")
        ->execute([
            $user['id'],
            $user['username'],
            $action,
            $beneficiaryId,
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
        ]);
}

// Newest first
function getActivity(int $beneficiaryId): array
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT username, action, details, created_at FROM activity_log
                                      WHERE beneficiary_id = ? ORDER BY id DESC LIMIT 100");
    $stmt->execute([$beneficiaryId]);
    return array_map(function (array $row): array {
        $row['details'] = $row['details'] ? json_decode($row['details'], true) : [];
        return $row;
    }, $stmt->fetchAll());
}
