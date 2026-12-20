<?php
// Create an admin account, or reset its password if it already exists.
// Usage (from the project folder):  php bin/create_user.php <username>
// The password is typed at the prompt and is never stored in plain text.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$username = trim($argv[1] ?? '');
if ($username === '' || strlen($username) > 50) {
    fwrite(STDERR, "Usage: php bin/create_user.php <username>  (max 50 characters)\n");
    exit(1);
}

$pdo = require __DIR__ . '/../Config/db.php';

function prompt(string $label): string
{
    echo $label;
    return rtrim((string) fgets(STDIN), "\r\n");
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
$existingId = $stmt->fetchColumn();

if ($existingId) {
    $answer = strtolower(prompt("User '$username' already exists. Reset their password? [y/N] "));
    if ($answer !== 'y') {
        echo "Nothing changed.\n";
        exit(0);
    }
}

echo "Note: the password is visible while you type.\n";
$password = prompt("Password (at least 10 characters): ");
if (strlen($password) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters.\n");
    exit(1);
}
if (prompt("Repeat password: ") !== $password) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

if ($existingId) {
    $pdo->prepare("UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?")
        ->execute([$hash, $existingId]);
    echo "Password reset for '$username'.\n";
} else {
    $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)")
        ->execute([$username, $hash]);
    echo "User '$username' created.\n";
}
