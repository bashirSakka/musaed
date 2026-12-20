<?php
// Links between a beneficiary and their children in the kottab.
// A child with their own record is linked by id; otherwise only the typed name is kept.

// Rows: id, child_id (or null) and name. The name follows the child's record when there is one.
function getChildren(int $parentId): array
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT bc.id, bc.child_id, COALESCE(c.full_name, bc.child_name) AS name
                                      FROM beneficiary_children bc
                                      LEFT JOIN beneficiaries c ON c.id = bc.child_id
                                      WHERE bc.parent_id = ? ORDER BY bc.id");
    $stmt->execute([$parentId]);
    return $stmt->fetchAll();
}

function childrenNames(int $parentId): array
{
    return array_column(getChildren($parentId), 'name');
}

function getParents(int $childId): array
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT p.id, p.full_name FROM beneficiary_children bc
                                      JOIN beneficiaries p ON p.id = bc.parent_id
                                      WHERE bc.child_id = ? ORDER BY p.full_name");
    $stmt->execute([$childId]);
    return $stmt->fetchAll();
}

// Everyone who can be picked as a child: id, full_name, phone
function getLinkableBeneficiaries(int $exceptId = 0): array
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT id, full_name, phone FROM beneficiaries
                                      WHERE deleted_at IS NULL AND id <> ? ORDER BY full_name, id");
    $stmt->execute([$exceptId]);
    return $stmt->fetchAll();
}

// Read the child fields of a form. Returns [child id or null, name, error or null].
function readChildInput(int $parentId = 0): array
{
    $childId = (int) ($_POST['child_id'] ?? 0);
    $name = trim($_POST['son_name'] ?? '');

    if ($childId > 0) {
        $child = findBeneficiaryById($childId);
        if (!$child || $child->isArchived() || $childId === $parentId) {
            return [null, '', 'Choose a child from the list.'];
        }
        if ($parentId && in_array($childId, array_map('intval', array_column(getParents($parentId), 'id')), true)) {
            return [null, '', 'This person is already recorded as the parent.'];
        }
        if ($parentId && in_array($childId, array_map('intval', array_column(getChildren($parentId), 'child_id')), true)) {
            return [null, '', 'This child is already in the list.'];
        }
        return [$childId, $child->getFullName(), null];
    }
    if ($name === '') {
        return [null, '', 'Son name is required if son is in kottab.'];
    }
    if (too_long($name)) {
        return [null, '', 'Text is too long.'];
    }
    if ($parentId && in_array($name, childrenNames($parentId), true)) {
        return [null, '', 'This child is already in the list.'];
    }
    return [null, $name, null];
}

function insertChild(int $parentId, ?int $childId, string $name): void
{
    $GLOBALS['pdo']->prepare("INSERT INTO beneficiary_children (parent_id, child_id, child_name) VALUES (?, ?, ?)")
        ->execute([$parentId, $childId, $name]);
}

function addChild(Beneficiary $ben): void
{
    [$childId, $name, $error] = readChildInput($ben->getId());
    if ($error) {
        redirect_with_errors([$error], beneficiaryPath($ben->getId()), 'add_child');
    }
    in_transaction(function () use ($ben, $childId, $name) {
        insertChild($ben->getId(), $childId, $name);
        log_activity('child_added', $ben->getId(), [['Son Name', null, $name]]);
    });
    redirect_with_success('Saved.', beneficiaryPath($ben->getId()));
}

// Connect a child known only by name to that child's own record
function linkChild(Beneficiary $ben): void
{
    $rowId = (int) ($_POST['link_id'] ?? 0);
    [$childId, $name, $error] = readChildInput($ben->getId());
    if ($error || !$childId) {
        redirect_with_errors([$error ?? 'Choose a child from the list.'], beneficiaryPath($ben->getId()));
    }
    in_transaction(function () use ($ben, $rowId, $childId, $name) {
        $stmt = $GLOBALS['pdo']->prepare("UPDATE beneficiary_children SET child_id = ?
                                          WHERE id = ? AND parent_id = ? AND child_id IS NULL");
        $stmt->execute([$childId, $rowId, $ben->getId()]);
        if ($stmt->rowCount()) {
            log_activity('child_linked', $ben->getId(), [['Son Name', null, "$name (#$childId)"]]);
        }
    });
    redirect_with_success('Saved.', beneficiaryPath($ben->getId()));
}

function removeChild(Beneficiary $ben): void
{
    $rowId = (int) ($_POST['link_id'] ?? 0);
    foreach (getChildren($ben->getId()) as $child) {
        if ((int) $child['id'] === $rowId) {
            in_transaction(function () use ($ben, $child) {
                $GLOBALS['pdo']->prepare("DELETE FROM beneficiary_children WHERE id = ?")->execute([$child['id']]);
                log_activity('child_removed', $ben->getId(), [['Son Name', $child['name'], null]]);
            });
        }
    }
    redirect_with_success('Saved.', beneficiaryPath($ben->getId()));
}
