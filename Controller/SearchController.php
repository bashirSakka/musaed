<?php
require_once __DIR__ . '/../Config/errors.php';
require_once __DIR__ . '/../Config/auth.php';
start_secure_session();
if (!current_user()) {
    http_response_code(401);
    exit;
}
$pdo = require __DIR__ . '/../Config/db.php';
require_once BASE_PATH . '/Config/lang.php';
if (!load_access($pdo)) {
    http_response_code(401);
    exit;
}
if (!can('view_people')) {
    http_response_code(403);
    exit;
}
require_once BASE_PATH . '/Controller/BeneficiaryController.php';
require_once BASE_PATH . '/Controller/ChildController.php';
require_once BASE_PATH . '/Controller/ReasonController.php';
require_once BASE_PATH . '/Controller/SupportController.php';
require_once BASE_PATH . '/Components/person_list.php';
require_once BASE_PATH . '/Config/phone.php';

$search = $_GET['search'] ?? '';

if (!is_string($search) || trim($search) === '') {
    exit;
}
$search = trim($search);

// Phone numbers are compared without spaces and punctuation, so 03123456 finds 03-123 456
$digits = preg_match('/^[\d\s+().\/-]+$/', western_digits($search))
    ? preg_replace('/\D/', '', western_digits(phone_join('', $search) ?: $search)) : '';
// 03 123 456 may be saved as +961 3 123 456, so the first zero (or 00) is left out
if (strlen($digits) >= 4) {
    $digits = preg_replace('/^00?/', '', $digits);
}

$sql = "SELECT b.* FROM beneficiaries b WHERE b.deleted_at IS NULL AND (b.full_name LIKE ?";
$params = ["%$search%"];
if ($digits !== '') {
    $sql .= " OR REGEXP_REPLACE(b.phone, '[^0-9]', '') LIKE ?";
    $params[] = "%$digits%";
}
$stmt = $GLOBALS["pdo"]->prepare("$sql) ORDER BY b.full_name, b.id LIMIT 20");
$stmt->execute($params);
$beneficiaries = $stmt->fetchAll(PDO::FETCH_CLASS, Beneficiary::class);

if (!$beneficiaries) {
    echo '<p class="text-muted">' . htmlspecialchars(__('No beneficiaries found')) . '</p>';
    exit;
}

personList($beneficiaries);
