<?php
// Server settings. On a live host, copy config.local.example.php to config.local.php and fill
// it in (git ignores it). Without that file, environment variables or local defaults are used.
$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
$env = fn(string $key, string $default) => getenv($key) !== false ? getenv($key) : $default;

return $local + [
    'DB_HOST' => $env('DB_HOST', 'localhost'),
    'DB_PORT' => $env('DB_PORT', '3306'),
    'DB_NAME' => $env('DB_NAME', 'furqan'),
    'DB_USER' => $env('DB_USER', 'root'),
    'DB_PASS' => $env('DB_PASS', ''),
    // Public demo: anyone can sign in and look around, but nothing can be changed.
    'DEMO_MODE' => $env('DEMO_MODE', '') === '1',
];
