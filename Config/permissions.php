<?php
// What an admin may do. Each admin has one role; a role is a list of these permissions.
// A Super admin role (roles.is_super) has all of them, plus managing admins and roles, which no
// other role can be given: only a Super admin can hand out access, so nobody can raise their own.
// New roles start with no permissions, so access is only what was ticked on purpose.

// key => [label, what it allows]. Labels are translated with __().
const PERMISSIONS = [
    'view_people' => ['See people', 'The list of people, each person\'s page and support history'],
    'edit_people' => ['Add and edit people', 'Add people, change their details and their children'],
    'record_support' => ['Record support', 'Add, change, delete and restore support records'],
    'archive_people' => ['Archive people', 'Move people to the archive, restore them, and see the archive'],
    'view_reports' => ['See reports', 'The reports page with filters and totals'],
    'send_messages' => ['Send WhatsApp messages', 'Message people picked on the reports page, through wa.me'],
    'manage_lists' => ['Manage lists', 'Reasons, support types and sources in Settings'],
    'view_donations' => ['See donations', 'Donations received, donors and the balance of what is left'],
    'record_donations' => ['Record donations', 'Add, change, delete and restore donations, and edit donors'],
];

// Permissions that are no use without another: a role that has the key also gets the values.
// Every page about people links to their own page, and messages go to people picked on the reports.
const PERMISSION_NEEDS = [
    'edit_people' => ['view_people'],
    'record_support' => ['view_people'],
    'archive_people' => ['view_people'],
    'view_reports' => ['view_people'],
    'send_messages' => ['view_reports', 'view_people'],
    'record_donations' => ['view_donations'],
];

// The permissions ticked for a role, with what they need added, in the order of PERMISSIONS
function complete_permissions(array $ticked): array
{
    $set = array_intersect(array_keys(PERMISSIONS), $ticked);
    foreach ($set as $p) {
        $set = array_merge($set, PERMISSION_NEEDS[$p] ?? []);
    }
    return array_values(array_intersect(array_keys(PERMISSIONS), $set));
}

// The signed-in admin's role, read from the database on every request, so a change made in
// Settings applies at once. Signs out an admin who was deleted or whose password was reset,
// and returns false for them.
function load_access(PDO $pdo): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $stmt = $pdo->prepare("SELECT u.username, u.password_hash, u.role_id, r.name AS role_name, r.is_super
                           FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.id = ?");
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || !hash_equals($user['pw'] ?? '', password_marker($row['password_hash']))) {
        logout_user();
        return false;
    }

    $permissions = [];
    if ((int) $row['is_super'] === 1) {
        $permissions = array_keys(PERMISSIONS);
    } elseif ($row['role_id'] !== null) {
        $stmt = $pdo->prepare("SELECT permission FROM role_permissions WHERE role_id = ?");
        $stmt->execute([$row['role_id']]);
        $permissions = array_values(array_intersect($stmt->fetchAll(PDO::FETCH_COLUMN), array_keys(PERMISSIONS)));
    }
    $GLOBALS['access'] = [
        'super' => (int) $row['is_super'] === 1,
        'role' => $row['role_name'],
        'permissions' => $permissions,
    ];
    return true;
}

// Changes when the password does, without keeping the hash itself in the session
function password_marker(string $hash): string
{
    return hash('sha256', $hash);
}

function can(string $permission): bool
{
    return in_array($permission, $GLOBALS['access']['permissions'] ?? [], true);
}

function is_super_admin(): bool
{
    return $GLOBALS['access']['super'] ?? false;
}

// Stop here with a short page if the admin lacks this permission
function require_permission(string $permission): void
{
    if (!can($permission)) {
        forbidden();
    }
}

function forbidden(): never
{
    http_response_code(403);
    $home = home_path();
    echo '<!DOCTYPE html><meta charset="UTF-8"><p style="font-family:sans-serif;text-align:center;margin-top:4rem">'
        . htmlspecialchars(__('You don\'t have permission to do this. Ask a Super admin if you need it.'))
        . ($home ? ' &middot; <a href="' . htmlspecialchars(BASE_URL . $home) . '">' . htmlspecialchars(__('Back')) . '</a>' : '')
        . '</p>';
    exit;
}

// Can this admin open Settings at all?
function can_open_settings(): bool
{
    return can('manage_lists') || is_super_admin();
}

// The first page this admin may open, or null if their role allows nothing
function home_path(): ?string
{
    return match (true) {
        can('view_people') => '/',
        can('view_reports') => '/filtering',
        can('archive_people') => '/archive',
        can('view_donations') => '/donations',
        can_open_settings() => '/settings',
        default => null,
    };
}
