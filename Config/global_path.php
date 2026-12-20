<?php
const APP_NAME = 'مساعد'; // shown in the navbar, login page and page titles

// Where the app lives. Worked out from the request, so the same code runs in a subfolder
// (http://localhost/Furqan1) and at the root of a (sub)domain.
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
if (basename($base) === 'Controller') { // SearchController.php is requested directly
    $base = str_replace('\\', '/', dirname($base));
}

define('BASE_URL', rtrim($base, '/'));  // for links; empty at the root of a domain
define('BASE_PATH', dirname(__DIR__));  // for includes
unset($base);
