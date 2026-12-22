<?php
require_once 'Config/errors.php';
require_once 'Config/auth.php';
start_secure_session();

require_once 'Config/lang.php';
require_once 'Config/phone.php';
require_once 'Config/date_range.php';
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
require_once 'Controller/AdminController.php';
require_once 'Controller/DonationController.php';
require_once 'Controller/ExportController.php';
require_once 'Controller/BackupController.php';
require_once 'Controller/StatisticsController.php';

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

// Everything below requires a signed-in user, and each page a permission of their role
require_login();
if (!load_access($pdo)) { // deleted, or password reset, since signing in
    header('Location: ' . BASE_URL . '/login');
    exit;
}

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
// path => [view, permission needed to open it]. Settings checks each tab and action itself.
$routes = [
    '/' => ['Views/index.php', 'view_people'],
    '/settings' => ['Views/settings.php', null],
    '/add_beneficiary' => ['Views/add_beneficiary.php', 'edit_people'],
    '/view_beneficiary' => ['Views/view_beneficiary.php', 'view_people'],
    '/filtering' => ['Views/filtering.php', 'view_reports'],
    '/statistics' => ['Views/statistics.php', 'view_reports'],
    '/message' => ['Views/message.php', 'send_messages'],
    '/archive' => ['Views/archive.php', 'archive_people'],
    '/donations' => ['Views/donations.php', 'view_donations'],
    '/export' => ['Views/export.php', null], // checks the permission of the report asked for
];

if (array_key_exists($uri, $routes)) {
    [$view, $permission] = $routes[$uri];
    // The start page sends admins who can't see people to the first page they can open
    if ($uri === '/' && !can('view_people')) {
        $home = home_path();
        if ($home) {
            header('Location: ' . BASE_URL . $home);
            exit;
        }
        forbidden();
    }
    if ($permission !== null) {
        require_permission($permission);
    } elseif ($uri === '/settings' && !can_open_settings()) {
        forbidden();
    }
    if ($uri === '/export') { // a print page of its own, with no menu
        require $view;
        exit;
    }
    // The view prints only its page and names it in $pageTitle; renderPage adds the rest.
    // A view that redirects or stops early exits here, and what it printed is sent as it is.
    $pageTitle = APP_NAME;
    ob_start();
    require $view;
    $content = ob_get_clean();
    renderPage($pageTitle, $content);
} else {
    http_response_code(404);
    echo '<!DOCTYPE html><meta charset="UTF-8"><p style="font-family:sans-serif;text-align:center;margin-top:4rem">'
        . '404 &middot; <a href="' . BASE_URL . '/">' . htmlspecialchars(__('Dashboard')) . '</a></p>';
}
