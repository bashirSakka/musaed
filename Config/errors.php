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

// Go back to a page of this app and show these messages there (see show_messages()).
// With a form name, what was typed is kept too, so the form can be filled in again (see old_input()).
function redirect_with_errors(array $errors, string $path, string $form = ''): never
{
    $_SESSION['errors'] = $errors;
    if ($form !== '') {
        $_SESSION['old'] = ['form' => $form, 'data' => array_filter($_POST, 'is_string')];
    }
    header('Location: ' . BASE_URL . $path);
    exit;
}

function redirect_with_success(string $message, string $path): never
{
    $_SESSION['success'] = $message;
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Print the messages once, then forget them.
function show_messages(): void
{
    if (!empty($_SESSION['success'])) {
        echo '<div class="alert alert-success py-2" role="status">' . htmlspecialchars(__($_SESSION['success'])) . '</div>';
    }
    foreach ($_SESSION['errors'] ?? [] as $err) {
        echo '<div class="alert alert-danger py-2" role="alert">' . htmlspecialchars(__($err)) . '</div>';
    }
    unset($_SESSION['errors'], $_SESSION['success']);
}

// What was typed into this form if it was just rejected, otherwise an empty list.
function old_input(string $form): array
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return ($old['form'] ?? '') === $form ? $old['data'] : [];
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
