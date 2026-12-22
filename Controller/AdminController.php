<?php
// Admins and roles, managed in Settings by Super admins only (see Config/permissions.php).
// An admin can't change their own role or delete themselves, so there is always a Super admin left.

const ADMIN_MIN_PASSWORD = 10;

function getAdmins(): array
{
    return $GLOBALS['pdo']->query(
        "SELECT u.id, u.username, u.role_id, u.last_login_at, u.created_at,
                (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS is_locked, r.name AS role_name
         FROM users u LEFT JOIN roles r ON r.id = u.role_id ORDER BY u.username"
    )->fetchAll(PDO::FETCH_ASSOC);
}

// Every role with its permissions and how many admins have it. Super admin first, then by name.
function getRoles(): array
{
    $pdo = $GLOBALS['pdo'];
    $roles = $pdo->query(
        "SELECT r.id, r.name, r.is_super, COUNT(u.id) AS admins
         FROM roles r LEFT JOIN users u ON u.role_id = r.id
         GROUP BY r.id, r.name, r.is_super ORDER BY r.is_super DESC, r.id"
    )->fetchAll(PDO::FETCH_ASSOC);
    $granted = [];
    foreach ($pdo->query("SELECT role_id, permission FROM role_permissions") as $row) {
        $granted[$row['role_id']][] = $row['permission'];
    }
    foreach ($roles as &$role) {
        $role['permissions'] = $role['is_super'] ? array_keys(PERMISSIONS)
            : array_values(array_intersect(array_keys(PERMISSIONS), $granted[$role['id']] ?? []));
    }
    return $roles;
}

function findRole(int $id): ?array
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT * FROM roles WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function findAdmin(int $id): ?array
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT id, username, role_id FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// The role picked in a form; it must exist
function readRoleChoice(string $form): int
{
    $roleId = (int) ($_POST['role_id'] ?? 0);
    if (!findRole($roleId)) {
        redirect_with_errors(['Choose a role.'], '/settings?tab=admins', $form);
    }
    return $roleId;
}

// A new password, typed twice. Empty is allowed only when $optional.
function readNewPassword(string $form, bool $optional): ?string
{
    $password = (string) ($_POST['password'] ?? '');
    if ($password === '' && $optional) {
        return null;
    }
    if (strlen($password) < ADMIN_MIN_PASSWORD) {
        redirect_with_errors(['Password must be at least 10 characters.'], '/settings?tab=admins', $form);
    }
    if (strlen($password) > 72) { // bcrypt ignores the rest
        redirect_with_errors(['Password must be at most 72 characters.'], '/settings?tab=admins', $form);
    }
    if ($password !== (string) ($_POST['password_repeat'] ?? '')) {
        redirect_with_errors(['Passwords do not match.'], '/settings?tab=admins', $form);
    }
    return $password;
}

function addAdmin(): void
{
    $username = trim((string) ($_POST['username'] ?? ''));
    if ($username === '' || too_long($username, 50) || preg_match('/\s/u', $username)) {
        redirect_with_errors(['Username is required, up to 50 characters, without spaces.'], '/settings?tab=admins', 'add_admin');
    }
    if (value_taken('users', 'username', $username)) {
        redirect_with_errors(['This username is already used.'], '/settings?tab=admins', 'add_admin');
    }
    $roleId = readRoleChoice('add_admin');
    $password = readNewPassword('add_admin', false);

    $GLOBALS['pdo']->prepare("INSERT INTO users (username, password_hash, role_id) VALUES (?, ?, ?)")
        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $roleId]);
    redirect_with_success('Admin added.', '/settings?tab=admins');
}

// Change an admin's role, and their password if a new one was typed. A new password also
// unlocks the account and signs that admin out everywhere.
function updateAdmin(): void
{
    $admin = findAdmin((int) ($_POST['user_id'] ?? 0));
    if (!$admin) {
        redirect_with_errors(['This admin no longer exists.'], '/settings?tab=admins');
    }
    $isSelf = (int) $admin['id'] === current_user()['id'];
    $roleId = $isSelf ? (int) $admin['role_id'] : readRoleChoice('edit_admin');
    $password = readNewPassword('edit_admin', true);

    $pdo = $GLOBALS['pdo'];
    $pdo->prepare("UPDATE users SET role_id = ? WHERE id = ?")->execute([$roleId, $admin['id']]);
    if ($password !== null) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?")
            ->execute([$hash, $admin['id']]);
        if ($isSelf) { // stay signed in here; other places you are signed in are signed out
            $_SESSION['user']['pw'] = password_marker($hash);
        }
    }
    redirect_with_success('Saved.', '/settings?tab=admins');
}

function unlockAdmin(): void
{
    $GLOBALS['pdo']->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?")
        ->execute([(int) ($_POST['user_id'] ?? 0)]);
    redirect_with_success('Saved.', '/settings?tab=admins');
}

function deleteAdmin(): void
{
    $id = (int) ($_POST['user_id'] ?? 0);
    if ($id === current_user()['id']) {
        redirect_with_errors(['You can\'t delete your own account.'], '/settings?tab=admins');
    }
    // Their changes stay in each person's history, under their name
    $GLOBALS['pdo']->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    redirect_with_success('Admin deleted.', '/settings?tab=admins');
}

// Name and ticked permissions of the role form, with what they need added
function readRoleInput(string $form, int $exceptId = 0): array
{
    $name = trim((string) ($_POST['role_name'] ?? ''));
    if ($name === '' || too_long($name, 50)) {
        redirect_with_errors(['Role name is required, up to 50 characters.'], '/settings?tab=roles', $form);
    }
    if (value_taken('roles', 'name', $name, $exceptId)) {
        redirect_with_errors(['This name already exists.'], '/settings?tab=roles', $form);
    }
    $ticked = is_array($_POST['permissions'] ?? null) ? array_filter($_POST['permissions'], 'is_string') : [];
    return [$name, complete_permissions($ticked)];
}

function saveRolePermissions(int $roleId, array $permissions): void
{
    $pdo = $GLOBALS['pdo'];
    $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);
    $insert = $pdo->prepare("INSERT INTO role_permissions (role_id, permission) VALUES (?, ?)");
    foreach ($permissions as $permission) {
        $insert->execute([$roleId, $permission]);
    }
}

function addRole(): void
{
    [$name, $permissions] = readRoleInput('add_role');
    $pdo = $GLOBALS['pdo'];
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO roles (name, is_super) VALUES (?, 0)")->execute([$name]);
    saveRolePermissions((int) $pdo->lastInsertId(), $permissions);
    $pdo->commit();
    redirect_with_success('Saved.', '/settings?tab=roles');
}

function updateRole(): void
{
    $role = findRole((int) ($_POST['role_id'] ?? 0));
    if (!$role || $role['is_super']) {
        redirect_with_errors(['The Super admin role always has every permission.'], '/settings?tab=roles');
    }
    [$name, $permissions] = readRoleInput('edit_role', (int) $role['id']);
    $pdo = $GLOBALS['pdo'];
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE roles SET name = ? WHERE id = ?")->execute([$name, $role['id']]);
    saveRolePermissions((int) $role['id'], $permissions);
    $pdo->commit();
    redirect_with_success('Saved.', '/settings?tab=roles');
}

function deleteRole(): void
{
    $role = findRole((int) ($_POST['role_id'] ?? 0));
    if (!$role) {
        redirect_with_success('Saved.', '/settings?tab=roles');
    }
    if ($role['is_super']) {
        redirect_with_errors(['The Super admin role can\'t be deleted.'], '/settings?tab=roles');
    }
    $stmt = $GLOBALS['pdo']->prepare("SELECT COUNT(*) FROM users WHERE role_id = ?");
    $stmt->execute([$role['id']]);
    if ($stmt->fetchColumn() > 0) {
        redirect_with_errors(['Give its admins another role before deleting this role.'], '/settings?tab=roles');
    }
    $GLOBALS['pdo']->prepare("DELETE FROM roles WHERE id = ?")->execute([$role['id']]);
    redirect_with_success('Role deleted.', '/settings?tab=roles');
}

// Give these admins the role. Each admin has one role, so this moves them from the one they had.
// Your own role is left as it is, like in the admin form. Returns how many admins changed.
function assignAdminsToRole(int $roleId, array $userIds, int $selfId): int
{
    $ids = array_values(array_diff(array_unique(array_map('intval', $userIds)), [$selfId, 0]));
    if (!$ids) {
        return 0;
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $GLOBALS['pdo']->prepare("UPDATE users SET role_id = ? WHERE id IN ($marks) AND NOT (role_id <=> ?)");
    $stmt->execute([$roleId, ...$ids, $roleId]);
    return $stmt->rowCount();
}

function assignRole(): void
{
    $role = findRole((int) ($_POST['role_id'] ?? 0));
    if (!$role) {
        redirect_with_errors(['Choose a role.'], '/settings?tab=roles');
    }
    $ticked = is_array($_POST['user_ids'] ?? null) ? array_filter($_POST['user_ids'], 'is_string') : [];
    assignAdminsToRole((int) $role['id'], $ticked, current_user()['id']);
    redirect_with_success('Saved.', '/settings?tab=roles');
}
