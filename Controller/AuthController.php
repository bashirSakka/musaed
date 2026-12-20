<?php
require_once __DIR__ . '/../Config/auth.php';

// POST /login
function handleLogin(PDO $pdo): ?string
{
    if (!csrf_valid()) {
        return 'Session expired, please try again';
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        return 'Invalid username or password';
    }

    $error = attempt_login($pdo, $username, $password);
    if ($error) {
        return $error;
    }

    $target = safe_redirect_target($_SESSION['intended'] ?? null);
    unset($_SESSION['intended']);
    header('Location: ' . $target);
    exit;
}

// POST /logout
function handleLogout(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
        logout_user();
    }
    header('Location: ' . BASE_URL . '/login');
    exit;
}
