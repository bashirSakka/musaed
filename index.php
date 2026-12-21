<?php
require_once 'Config/errors.php';
require_once 'Config/auth.php';
start_secure_session();

require_once 'Config/lang.php';
require_once 'Config/phone.php';
require_once 'Components/page_head.php';
require_once 'Components/person_list.php';
require_once 'Components/navbar.php';
require_once 'Components/form_parts.php';
require_once 'Controller/AuthController.php';
require_once 'Controller/ActivityController.php';
require_once 'Controller/BeneficiaryController.php';
require_once 'Controller/ChildController.php';
require_once 'Controller/SupportController.php';
require_once 'Controller/ReasonController.php';
require_once 'Controller/SourceController.php';
require_once 'Controller/DeleteController.php';
require_once 'Controller/FilteringController.php';
require_once 'Controller/MessageController.php';

$pdo = require 'Config/db.php';

$uri = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

// Normalize URI for the router
if (str_starts_with($uri, BASE_URL)) {
    $uri = substr($uri, strlen(BASE_URL));
}
if (empty($uri)) {
    $uri = '/';
}

// Public routes
if ($uri === '/login') {
    if (current_user()) {
        header('Location: ' . BASE_URL . '/');
        exit;
    }
    $loginError = $_SERVER['REQUEST_METHOD'] === 'POST' ? handleLogin($pdo) : null;
    require 'Views/login.php';
    exit;
}
if ($uri === '/logout') {
    handleLogout();
}

// Everything below requires a signed-in user
require_login();

// Every form that changes data must carry this session's CSRF token
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
    http_response_code(403);
    $back = safe_redirect_target(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    echo '<!DOCTYPE html><meta charset="UTF-8"><p style="font-family:sans-serif;text-align:center;margin-top:4rem">'
        . htmlspecialchars(__('Session expired, please try again'))
        . ' &middot; <a href="' . htmlspecialchars($back) . '">' . htmlspecialchars(__('Back')) . '</a></p>';
    exit;
}

// The public demo is read-only
if (DEMO_MODE && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(403);
    $back = safe_redirect_target(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    echo '<!DOCTYPE html><meta charset="UTF-8"><p style="font-family:sans-serif;text-align:center;margin-top:4rem">'
        . htmlspecialchars(__('This is a read-only demo, so changes are not saved'))
        . ' &middot; <a href="' . htmlspecialchars($back) . '">' . htmlspecialchars(__('Back')) . '</a></p>';
    exit;
}

$query = $_GET;
$routes = [
    '/' => 'Views/index.php',
    '/settings' => 'Views/settings.php',
    '/add_beneficiary' => 'Views/add_beneficiary.php',
    '/view_beneficiary' => 'Views/view_beneficiary.php',
    '/filtering' => 'Views/filtering.php',
    '/message' => 'Views/message.php',
    '/archive' => 'Views/archive.php'
];

if (array_key_exists($uri, $routes)) {
    require $routes[$uri];
} else {
    http_response_code(404);
    echo '<!DOCTYPE html><meta charset="UTF-8"><p style="font-family:sans-serif;text-align:center;margin-top:4rem">'
        . '404 &middot; <a href="' . BASE_URL . '/">' . htmlspecialchars(__('Dashboard')) . '</a></p>';
}
