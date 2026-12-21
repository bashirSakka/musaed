<?php
include_once __DIR__ . '/../Model/Beneficiary.php';

$perPage = 20;
$GLOBALS["perPage"] = $perPage;
function getBeneficiariesCount()
{
    $countStmt = $GLOBALS["pdo"]->query("
    SELECT COUNT(*) AS count
    FROM beneficiaries
    WHERE deleted_at IS NULL
");
    $row = $countStmt->fetch(PDO::FETCH_ASSOC);
    return (int) $row['count'];
}
function totalPages()
{
    $totalRows = getBeneficiariesCount();


    return $totalPages = ceil($totalRows / $GLOBALS["perPage"]);

}
function queryWithPage($page)
{
    $query = $_GET;
    $query['page'] = $page;
    return '?' . http_build_query($query);
}
function beneficiaryPath(int $id): string
{
    return '/view_beneficiary?id=' . $id;
}

// Read and check the fields shared by the add and edit forms. Returns [values, errors].
function readBeneficiaryInput(?Beneficiary $current = null): array
{
    $values = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'phone' => phone_join($_POST['phone_code'] ?? '', $_POST['phone'] ?? ''),
        'reason_id' => (int) ($_POST['reason_id'] ?? 0),
        'notes' => str_replace("\r\n", "\n", trim($_POST['personal_notes'] ?? '')),
    ];
    $errors = [];
    $nameChanged = !$current || $current->getFullName() !== $values['full_name'];
    if ($values['full_name'] === '') {
        $errors[] = "Full name is required.";
    } elseif ($nameChanged && empty($_POST['confirm_name'])
        && value_taken('beneficiaries', 'full_name', $values['full_name'], $current ? $current->getId() : 0)) {
        // Two people may share a name, but only once the admin confirms it isn't the same person.
        // Archived people count too, so someone archived is restored instead of added again.
        $errors[] = "Someone with this name already exists, perhaps in the archive. If this is a different person, tick the box below the name.";
    }
    if (!findReasonById($values['reason_id'])) {
        $errors[] = "Choose a reason.";
    }
    if (too_long($values['full_name']) || too_long($values['phone'], 50) || too_long($values['notes'], 5000)) {
        $errors[] = "Text is too long.";
    }
    return [$values, $errors];
}

function addBeneficiaries()
{
    [$values, $errors] = readBeneficiaryInput();
    $hasChild = isset($_POST['son_in_kottab']);
    $childId = null;
    $childName = '';
    if ($hasChild) {
        [$childId, $childName, $childError] = readChildInput();
        if ($childError) {
            $errors[] = $childError;
        }
    }
    if ($errors) {
        redirect_with_errors($errors, '/add_beneficiary', 'add_beneficiary');
    }

    $id = 0;
    in_transaction(function () use ($values, $hasChild, $childId, $childName, &$id) {
        $GLOBALS["pdo"]->prepare("INSERT INTO beneficiaries (full_name, phone, reason_id, notes, created_at)
                                  VALUES (?, ?, ?, ?, NOW())")
            ->execute([$values['full_name'], $values['phone'] ?: null, $values['reason_id'], $values['notes'] ?: null]);
        $id = (int) $GLOBALS["pdo"]->lastInsertId();
        log_activity('beneficiary_added', $id, [['Full Name', null, $values['full_name']]]);
        if ($hasChild) {
            insertChild($id, $childId, $childName);
            log_activity('child_added', $id, [['Son Name', null, $childName]]);
        }
    });

    redirect_with_success("Beneficiary added successfully.", beneficiaryPath($id));
}

function updateBeneficiary(Beneficiary $ben)
{
    [$new, $errors] = readBeneficiaryInput($ben);
    if ($errors) {
        redirect_with_errors($errors, beneficiaryPath($ben->getId()), 'edit_beneficiary');
    }

    $changes = [];
    foreach ([
        ['Full Name', $ben->getFullName(), $new['full_name']],
        ['Phone', $ben->getPhone() ?? '', $new['phone']],
        ['Reason', reasonName($ben->getReasonId()) ?? '', reasonName($new['reason_id'])],
        ['notes', str_replace("\r\n", "\n", $ben->getNotes() ?? ''), $new['notes']],
    ] as $change) {
        if ($change[1] !== $change[2]) {
            $changes[] = $change;
        }
    }
    if ($changes) {
        in_transaction(function () use ($ben, $new, $changes) {
            $GLOBALS["pdo"]->prepare("UPDATE beneficiaries SET full_name = ?, phone = ?, reason_id = ?, notes = ? WHERE id = ?")
                ->execute([$new['full_name'], $new['phone'] ?: null, $new['reason_id'], $new['notes'] ?: null, $ben->getId()]);
            log_activity('beneficiary_edited', $ben->getId(), $changes);
        });
    }
    redirect_with_success('Saved.', beneficiaryPath($ben->getId()));
}

function findBeneficiaryById($id)
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT * FROM beneficiaries WHERE id = ?");
    $stmt->execute([$id]);

    $stmt->setFetchMode(PDO::FETCH_CLASS, 'Beneficiary');

    return $stmt->fetch();
}

function getArchivedBeneficiaries(): array
{
    return $GLOBALS["pdo"]->query("SELECT * FROM beneficiaries WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC")
        ->fetchAll(PDO::FETCH_CLASS, 'Beneficiary');
}

function getBeneficiaries($page)
{
    $page = max(1, $page);

    $offset = ($page - 1) * $GLOBALS["perPage"];

    $sql = "
SELECT b.*
FROM beneficiaries b
WHERE b.deleted_at IS NULL
ORDER BY b.full_name, b.id
LIMIT ? OFFSET ?
";

    $stmt = $GLOBALS["pdo"]->prepare($sql);
    $stmt->bindValue(1, $GLOBALS["perPage"], PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_CLASS, 'Beneficiary');

}
