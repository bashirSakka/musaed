<?php
require_once __DIR__ . '/../Config/errors.php';
require_once __DIR__ . '/../Config/auth.php';
start_secure_session();
if (!current_user()) {
    http_response_code(401);
    exit;
}
$pdo = require __DIR__ . '/../Config/db.php';
require_once BASE_PATH . '/Controller/BeneficiaryController.php';
require_once BASE_PATH . '/Controller/ChildController.php';
require_once BASE_PATH . '/Controller/ReasonController.php';
require_once BASE_PATH . '/Config/lang.php';


$search = $_GET['search'] ?? '';

if (!is_string($search) || $search === '') {
    exit;
}

$stmt = $GLOBALS["pdo"]->prepare("
    SELECT b.*
    FROM beneficiaries b
    WHERE b.full_name LIKE ? AND b.deleted_at IS NULL
    ORDER BY b.created_at DESC
    LIMIT 20
");

$stmt->execute(["%$search%"]);
$beneficiaries = $stmt->fetchAll(PDO::FETCH_OBJ);

if (!$beneficiaries) {
    echo '<p class="text-muted">' . htmlspecialchars(__('No beneficiaries found')) . '</p>';
    exit;
}

foreach ($beneficiaries as $b):
    ?>
    <div class="col-lg-4 col-md-6 mb-3">
        <div class="card card-hover shadow-sm h-100">
            <div class="card-body">
                <h5 class="fw-bold mb-2">
                    <?= htmlspecialchars($b->full_name) ?>
                </h5>

                <?php if ($children = childrenNames((int) $b->id)): ?>
                    <p class="text-muted mb-2">
                        <?= __('child name') ?>:
                        <span class="badge bg-danger">
                            <?= htmlspecialchars(implode(' - ', $children)) ?>
                        </span>
                    </p>
                <?php endif; ?>

                <p class="text-muted mb-2">
                    <?= htmlspecialchars(reasonName($b->reason_id) ?? '-') ?>
                </p>

                <p class="text-muted mb-2">
                    <?= htmlspecialchars($b->created_at) ?>
                </p>

                <?php if (!empty($b->notes)): ?>
                    <span class="badge bg-success mt-2">
                        <?= htmlspecialchars($b->notes) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="card-footer bg-white border-0">
                <a href="<?= BASE_URL ?>/view_beneficiary?id=<?= (int) $b->id ?>" class="btn btn-sm btn-outline-primary w-100">
                    <?= __('View Details') ?>
                </a>
            </div>
        </div>
    </div>
<?php endforeach; ?>