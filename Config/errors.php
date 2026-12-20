<?php
// Error handling: details go to the server's error log, visitors only see a short message.
require_once __DIR__ . '/global_path.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ob_start(); // hold the page back so a failure halfway through can still be replaced

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    $t = fn(string $key) => htmlspecialchars(function_exists('__') ? __($key) : $key);
    echo '<!DOCTYPE html><meta charset="UTF-8"><p style="font-family:sans-serif;text-align:center;margin-top:4rem">'
        . $t('Something went wrong. Please try again later.')
        . ' &middot; <a href="' . htmlspecialchars(BASE_URL) . '/">' . $t('Dashboard') . '</a></p>';
});

// Go back to a page of this app and show these messages there (see show_errors()).
function redirect_with_errors(array $errors, string $path): never
{
    $_SESSION['errors'] = $errors;
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Print the messages once, then forget them.
function show_errors(): void
{
    foreach ($_SESSION['errors'] ?? [] as $err) {
        echo '<div class="alert alert-danger py-2" role="alert">' . htmlspecialchars(__($err)) . '</div>';
    }
    unset($_SESSION['errors']);
}

// Is this text longer than its database column allows? (Also true for broken UTF-8.)
function too_long(string $value, int $max = 255): bool
{
    return !preg_match('/^.{0,' . $max . '}$/Dsu', $value);
}

// Is this value already used by another row? $table and $column must never come from user input.
function value_taken(string $table, string $column, string $value, int $exceptId = 0): bool
{
    $stmt = $GLOBALS['pdo']->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` = ? AND id <> ?");
    $stmt->execute([$value, $exceptId]);
    return $stmt->fetchColumn() > 0;
}
