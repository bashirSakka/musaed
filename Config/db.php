<?php
$settings = require __DIR__ . '/settings.php';

$dsn = "mysql:host={$settings['DB_HOST']};port={$settings['DB_PORT']};dbname={$settings['DB_NAME']};charset=utf8mb4";

$pdo = new PDO($dsn, $settings['DB_USER'], $settings['DB_PASS'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

return $pdo;
