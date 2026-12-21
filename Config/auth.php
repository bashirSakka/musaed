<?php
// Session, login and CSRF helpers.
require_once __DIR__ . '/global_path.php';
require_once __DIR__ . '/permissions.php';

define('DEMO_MODE', (bool) (require __DIR__ . '/settings.php')['DEMO_MODE']);

const LOGIN_MAX_ATTEMPTS = 5;        // failed attempts before the account locks
const LOGIN_LOCK_MINUTES = 15;       // how long it stays locked
const SESSION_IDLE_SECONDS = 28800;  // sign out after 8 hours without activity

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('furqan_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL . '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();

    // Expire idle sessions
    if (isset($_SESSION['user'], $_SESSION['last_activity'])
        && time() - $_SESSION['last_activity'] > SESSION_IDLE_SECONDS) {
        logout_user();
        session_start();
    }
    if (isset($_SESSION['user'])) {
        $_SESSION['last_activity'] = time();
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Send visitors who are not signed in to the login page, remembering where they were going.
function require_login(): void
{
    if (current_user()) {
        return;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'];
    }
    header('Location: ' . BASE_URL . '/login');
    exit;
}

// Only allow redirects back into this app (no other sites, no "//evil.com").
function safe_redirect_target(?string $target): string
{
    $default = BASE_URL . '/';
    if (!$target || !str_starts_with($target, BASE_URL . '/') || str_contains($target, '//')
        || str_contains($target, '\\')) {
        return $default;
    }
    return $target;
}

/**
 * Check a username and password. Returns null on success, or an error message key.
 */
function attempt_login(PDO $pdo, string $username, string $password): ?string
{
    // The lock is checked in SQL so it uses the database clock, even if PHP's timezone differs.
    $stmt = $pdo->prepare("SELECT *, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked
                           FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // Spend the same time as a real check so missing usernames can't be detected by timing.
        password_verify($password, '$2y$10$5nj96f/aKca.8fbwzhooiOrcthv8pGMWB6xjGXrj/d.ERrnJHDBRW');
        return 'Invalid username or password';
    }

    if ((int) $user['is_locked'] === 1) {
        return 'Too many failed attempts. Try again in 15 minutes.';
    }

    if (!password_verify($password, $user['password_hash'])) {
        if (DEMO_MODE) { // the demo account is shared, so one visitor must not lock out the rest
            return 'Invalid username or password';
        }
        $attempts = (int) $user['failed_attempts'] + 1;
        if ($attempts >= LOGIN_MAX_ATTEMPTS) {
            $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?")
                ->execute([LOGIN_LOCK_MINUTES, $user['id']]);
            return 'Too many failed attempts. Try again in 15 minutes.';
        }
        $pdo->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?")->execute([$attempts, $user['id']]);
        return 'Invalid username or password';
    }

    // Upgrade the hash if PHP's default algorithm has changed since it was created
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
            ->execute([$user['password_hash'], $user['id']]);
    }
    $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?")
        ->execute([$user['id']]);

    // New session id on login prevents session fixation
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'pw' => password_marker($user['password_hash']), // a password reset signs this session out
    ];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf_token']);

    return null;
}

function logout_user(): void
{
    $lang = $_SESSION['lang'] ?? null;
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    if ($lang) {
        session_start();
        $_SESSION['lang'] = $lang;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}
