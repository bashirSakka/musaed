<?php
require_once "global_path.php";
$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'ar';
// Security: allow only supported languages
$allowed = ['en', 'ar'];
if (!in_array($lang, $allowed, true)) {
    $lang = 'ar';
}
$_SESSION['lang'] = $lang;

$translations = require BASE_PATH . "/Lang/$lang.php";

function __($key)
{
    global $translations;
    return $translations[$key] ?? $key;
}

// Arabic digits as 0-9; everything else stays the same
function western_digits(string $text): string
{
    return strtr($text, [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.',
    ]);
}

// Translated text as a JavaScript string literal, safe inside an HTML attribute,
// Use it as the argument of confirm(...) in an onclick or onsubmit attribute.
function __js(string $key, ...$args): string
{
    $text = $args ? sprintf(__($key), ...$args) : __($key);
    return htmlspecialchars(json_encode($text, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
}