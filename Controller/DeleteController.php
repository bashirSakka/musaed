<?php
include_once 'Model/Support.php';
include_once 'Model/SupportRecord.php';
include_once 'Model/Reason.php';
include_once 'Model/Beneficiary.php';

// Beneficiaries and support records are only marked as deleted, so they can be restored.

function setSupportDeleted(Beneficiary $ben, bool $deleted): void
{
    $record = findSupportRecord((int) ($_POST['record_id'] ?? 0), $ben->getId());
    if ($record && $record->isDeleted() !== $deleted) {
        in_transaction(function () use ($ben, $record, $deleted) {
            changeStock($record->getSupportId(), ($deleted ? 1 : -1) * (float) $record->getAmount());
            $GLOBALS["pdo"]->prepare("UPDATE beneficiary_supports SET deleted_at = " . ($deleted ? "NOW()" : "NULL") . " WHERE id = ?")
                ->execute([$record->getId()]);
            $summary = supportSummary($record);
            log_activity($deleted ? 'support_deleted' : 'support_restored', $ben->getId(),
                [['Support', $deleted ? $summary : null, $deleted ? null : $summary]]);
        });
    }
    redirect_with_success($deleted ? 'Deleted. You can restore it from Deleted records.' : 'Restored.', beneficiaryPath($ben->getId()));
}

function deleteBeneficiaryYearSupport(Beneficiary $ben): void
{
    $year = (int) ($_POST['year'] ?? 0);
    in_transaction(function () use ($ben, $year) {
        $given = $GLOBALS["pdo"]->prepare("SELECT support_id, SUM(amount) FROM beneficiary_supports
            WHERE beneficiary_id = ? AND YEAR(date_given) = ? AND deleted_at IS NULL GROUP BY support_id");
        $given->execute([$ben->getId(), $year]);
        foreach ($given->fetchAll(PDO::FETCH_KEY_PAIR) as $supportId => $total) {
            changeStock((int) $supportId, (float) $total); // back in stock
        }
        $stmt = $GLOBALS["pdo"]->prepare("UPDATE beneficiary_supports SET deleted_at = NOW()
            WHERE beneficiary_id = ? AND YEAR(date_given) = ? AND deleted_at IS NULL");
        $stmt->execute([$ben->getId(), $year]);
        if ($stmt->rowCount()) {
            log_activity('support_deleted', $ben->getId(),
                [['Year', (string) $year, null], ['Number of records', (string) $stmt->rowCount(), null]]);
        }
    });
    redirect_with_success('Deleted. You can restore it from Deleted records.', beneficiaryPath($ben->getId()));
}

// The person is hidden from lists and filters. Support already given to them still counts in the totals.
function setBeneficiaryArchived(Beneficiary $ben, bool $archived): void
{
    if ($ben->isArchived() !== $archived) {
        in_transaction(function () use ($ben, $archived) {
            $GLOBALS["pdo"]->prepare("UPDATE beneficiaries SET deleted_at = " . ($archived ? "NOW()" : "NULL") . " WHERE id = ?")
                ->execute([$ben->getId()]);
            log_activity($archived ? 'beneficiary_archived' : 'beneficiary_restored', $ben->getId());
        });
    }
    redirect_with_success($archived ? 'Archived. You can restore this person here.' : 'Restored.',
        $archived ? '/archive' : beneficiaryPath($ben->getId()));
}

// Delete reason
function deleteReason()
{
    // Deleting a reason would clear it from every person and record that has it, so only unused
    // reasons can go. Archived people and deleted records count too, because they can be restored.
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $GLOBALS["pdo"]->prepare("DELETE FROM support_reason WHERE id = ?
        AND NOT EXISTS (SELECT 1 FROM beneficiaries WHERE reason_id = ?)
        AND NOT EXISTS (SELECT 1 FROM beneficiary_supports WHERE reason_id = ?)");
    $stmt->execute([$id, $id, $id]);
    if ($stmt->rowCount() === 0 && findReasonById($id)) {
        redirect_with_errors(["This reason is used by beneficiaries or past records, so it can't be deleted."], '/settings');
    }
    redirect_with_success('Deleted.', '/settings');
}


// Delete support type
function deleteSupport()
{
    // Deleting a type would also delete every record of that support, so only unused types can go
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $GLOBALS["pdo"]->prepare("DELETE FROM supports WHERE id = ?
        AND NOT EXISTS (SELECT 1 FROM beneficiary_supports WHERE support_id = ?)
        AND NOT EXISTS (SELECT 1 FROM donations WHERE support_id = ?)");
    $stmt->execute([$id, $id, $id]);
    if ($stmt->rowCount() === 0 && findSupportById($id)) {
        redirect_with_errors(["This support type is used by support records or donations, so it can't be deleted."], '/settings?tab=types');
    }
    redirect_with_success('Deleted.', '/settings?tab=types');
}

// Delete source
function deleteSource()
{
    // Deleting a source would clear it from every record that has it, so only unused sources can go.
    // Deleted donations count too, because they can be restored.
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $GLOBALS["pdo"]->prepare("DELETE FROM support_sources WHERE id = ?
        AND NOT EXISTS (SELECT 1 FROM beneficiary_supports WHERE source_id = ?)
        AND NOT EXISTS (SELECT 1 FROM donations WHERE source_id = ?)");
    $stmt->execute([$id, $id, $id]);
    if ($stmt->rowCount() === 0 && findSourceById($id)) {
        redirect_with_errors(["This source is used by support records or donations, so it can't be deleted."], '/settings?tab=sources');
    }
    redirect_with_success('Deleted.', '/settings?tab=sources');
}
