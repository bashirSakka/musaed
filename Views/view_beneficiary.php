<?php


$b_id = (int) ($_GET["id"] ?? 0);

$ben = $b_id > 0 ? findBeneficiaryById($b_id) : false;
if (!$ben) {
    http_response_code(404);
    exit('<!DOCTYPE html><meta charset="UTF-8"><p style="font-family:sans-serif;text-align:center;margin-top:4rem">404 &middot; <a href="' . BASE_URL . '/">' . htmlspecialchars(__('Dashboard')) . '</a></p>');
}
$canEdit = !$ben->isArchived();

if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!$canEdit && $action !== 'restore_beneficiary') {
        redirect_with_errors(['This person is archived. Restore them to make changes.'], beneficiaryPath($b_id));
    }
    // Each of these ends by redirecting back to a page
    switch ($action) {
        case 'update_beneficiary':
            updateBeneficiary($ben);
            break;
        case 'archive_beneficiary':
            setBeneficiaryArchived($ben, true);
            break;
        case 'restore_beneficiary':
            setBeneficiaryArchived($ben, false);
            break;
        case 'add_support':
            addSupportToBeneficiary($ben);
            break;
        case 'update_support':
            updateSupportRecord($ben);
            break;
        case 'delete_support':
            setSupportDeleted($ben, true);
            break;
        case 'restore_support':
            setSupportDeleted($ben, false);
            break;
        case 'delete_yearly_support':
            deleteBeneficiaryYearSupport($ben);
            break;
        case 'add_child':
            addChild($ben);
            break;
        case 'link_child':
            linkChild($ben);
            break;
        case 'remove_child':
            removeChild($ben);
            break;
        default:
            http_response_code(404);
            exit('Unknown action');
    }
}

// What was typed, if one of the forms was just rejected; that form is opened again
$oldEdit = old_input('edit_beneficiary');
$oldSupport = old_input('add_support');
$oldRecord = old_input('edit_support');
$oldChild = old_input('add_child');

$children = getChildren($b_id);
$parents = getParents($b_id);
$supportsByYear = [];
foreach (getBeneficiarySupports($b_id) as $record) {
    $supportsByYear[substr($record->getDateGiven(), 0, 4)][] = $record;
}
$deletedRecords = getBeneficiarySupports($b_id, true);
?>

<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">

<head>
    <meta charset="UTF-8">
    <title><?= __('Beneficiary Details') ?> - <?= htmlspecialchars($ben->getFullName()) ?> · <?= APP_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="node_modules/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f5f7fa;
        }

        .card-hover:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, .08);
            transition: .2s ease-in-out;
        }

        .support-year {
            background-color: #e9ecef;
            padding: 10px 15px;
            margin-top: 20px;
            border-radius: 5px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <?php genNav(); ?>

    <div class="container mt-4 mb-5">
        <?php show_messages(); ?>
        <?php if (!$canEdit): ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center">
                <span><?= __('This person is archived. Restore them to make changes.') ?></span>
                <form method="POST"><?= csrf_field() ?>
                    <button class="btn btn-sm btn-primary" name="action" value="restore_beneficiary"><?= __('Restore') ?></button>
                </form>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($ben->getFullName()) ?></h4>
                        <p class="text-primary mb-2">
                            <i class="bi bi-info-circle me-1"></i>
                            <?= htmlspecialchars(reasonName($ben->getReasonId()) ?? __('N/A')) ?>
                        </p>
                    </div>
                    <div class="text-end">
                        <?php if ($ben->getPhone()): ?>
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $ben->getPhone()) ?>" target="_blank"
                            class="btn btn-sm btn-outline-success">
                            <span class="fw-bold me-1"><?= htmlspecialchars($ben->getPhone()) ?></span>
                            <i class="bi bi-whatsapp"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($ben->getNotes()): ?>
                    <p class="mb-2" style="white-space: pre-line"><?= htmlspecialchars($ben->getNotes()) ?></p>
                <?php endif; ?>

                <hr>

                <div class="row">
                    <div class="col-md-6">
                        <?php if ($children || $canEdit): ?>
                            <p class="mb-1 text-muted small"><?= __('Children in Kottab') ?></p>
                            <?php foreach ($children as $child): ?>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <?php if ($child['child_id']): ?>
                                        <a href="<?= BASE_URL . beneficiaryPath((int) $child['child_id']) ?>"
                                            class="badge bg-danger text-decoration-none"><?= htmlspecialchars($child['name']) ?></a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary" title="<?= __('No record') ?>"><?= htmlspecialchars($child['name']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($canEdit): ?>
                                        <?php if (!$child['child_id']): ?>
                                            <?php // Someone with this name has a record now: offer to link them
                                            foreach (getLinkableBeneficiaries($b_id) as $match):
                                                if ($match['full_name'] !== $child['name']) {
                                                    continue;
                                                } ?>
                                                <form method="POST"><?= csrf_field() ?>
                                                    <input type="hidden" name="link_id" value="<?= (int) $child['id'] ?>">
                                                    <input type="hidden" name="child_id" value="<?= (int) $match['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-primary py-0" name="action" value="link_child">
                                                        <?= sprintf(__('Link to #%d'), $match['id']) ?>
                                                    </button>
                                                </form>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <form method="POST" onsubmit="return confirm(<?= __js('Are you sure?') ?>)"><?= csrf_field() ?>
                                            <input type="hidden" name="link_id" value="<?= (int) $child['id'] ?>">
                                            <button class="btn btn-sm btn-link text-danger p-0" name="action" value="remove_child"
                                                title="<?= __('Remove') ?>" aria-label="<?= __('Remove') ?>"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if ($canEdit): ?>
                                <button type="button" data-bs-toggle="modal" data-bs-target="#addChildModal"
                                    class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="bi bi-plus"></i> <?= __('Add Child') ?>
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($parents): ?>
                            <p class="mb-1 text-muted small"><?= __('Parents') ?></p>
                            <?php foreach ($parents as $parent): ?>
                                <a href="<?= BASE_URL . beneficiaryPath((int) $parent['id']) ?>"
                                    class="badge bg-secondary text-decoration-none"><?= htmlspecialchars($parent['full_name']) ?></a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if ($canEdit): ?>
                        <div class="col-md-6 d-flex flex-wrap justify-content-md-end align-items-center mt-3 mt-md-0 gap-2">
                            <button type="button" data-bs-toggle="modal" data-bs-target="#editBeneficiaryModal"
                                class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> <?= __('Edit') ?>
                            </button>
                            <form method="POST" onsubmit="return confirm(<?= __js('Move this person to the archive?') ?>)"><?= csrf_field() ?>
                                <button class="btn btn-sm btn-danger" name="action" value="archive_beneficiary">
                                    <i class="bi bi-archive"></i> <?= __('Move to archive') ?>
                                </button>
                            </form>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#addSupportModal"
                                class="btn btn-sm btn-success">
                                <i class="bi bi-plus-circle"></i> <?= __('Add Support') ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($supportsByYear): ?>
                    <hr>
                    <span class="text-muted me-2"><?= __('Total given') ?>:</span>
                    <?php showTotals(getSupportTotals(['beneficiary_id' => $b_id])); ?>
                <?php endif; ?>
            </div>
        </div>

        <?php foreach ($supportsByYear as $year => $records): ?>
            <div class="support-year d-flex align-items-center justify-content-between">
                <span>
                    <i class="bi bi-calendar3 me-2 ms-2"></i><?= (int) $year ?>
                    <span class="ms-2"><?php showTotals(getSupportTotals(['beneficiary_id' => $b_id, 'year' => $year])); ?></span>
                </span>
                <?php if ($canEdit): ?>
                    <form method="post" onsubmit="return confirm(<?= __js('Delete all records for %d?', (int) $year) ?>)"><?= csrf_field() ?>
                        <input type="hidden" name="year" value="<?= (int) $year ?>">
                        <button name="action" value="delete_yearly_support" class="btn btn-sm btn-link text-danger p-0"
                            title="<?= __('Delete') ?>" aria-label="<?= __('Delete') ?>"><i class="bi bi-trash3"></i></button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="row g-3 mt-1">
                <?php foreach ($records as $s): ?>
                    <div class="col-md-4">
                        <div class="card card-hover shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="fw-bold text-dark"><?= htmlspecialchars($s->support_name) ?></h6>
                                <div class="small text-muted">
                                    <div class="mb-1"><i class="bi bi-clock me-1"></i> <?= htmlspecialchars(formatDateGiven($s->getDateGiven())) ?></div>
                                    <div><i class="bi bi-cash-stack me-1"></i>
                                        <bdi><?= htmlspecialchars(formatAmount($s->getAmount(), $s->support_unit)) ?></bdi></div>
                                </div>
                            </div>
                            <?php if ($canEdit): ?>
                                <div class="card-footer bg-transparent border-0 d-flex justify-content-end gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                        data-bs-target="#editRecordModal" title="<?= __('Edit') ?>" aria-label="<?= __('Edit') ?>"
                                        data-edit-support="<?= htmlspecialchars(json_encode([
                                            'record_id' => $s->getId(),
                                            'support_id' => $s->getSupportId(),
                                            'date' => $s->getDateGiven(),
                                            'amount' => (string) $s->getAmount(),
                                        ])) ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="post" onsubmit="return confirm(<?= __js('Delete this support entry?') ?>)"><?= csrf_field() ?>
                                        <input type="hidden" name="record_id" value="<?= $s->getId() ?>">
                                        <button name="action" value="delete_support" class="btn btn-sm btn-outline-danger"
                                            title="<?= __('Delete') ?>" aria-label="<?= __('Delete') ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <?php if (!$supportsByYear): ?>
            <div class="alert alert-info mt-4"><?= __('No support data found for this beneficiary.') ?></div>
        <?php endif; ?>

        <?php if ($deletedRecords): ?>
            <details class="mt-4">
                <summary class="fw-bold"><?= __('Deleted records') ?> (<?= count($deletedRecords) ?>)</summary>
                <ul class="list-group mt-2">
                    <?php foreach ($deletedRecords as $s): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <bdi class="text-muted"><?= htmlspecialchars(supportSummary($s)) ?></bdi>
                            <?php if ($canEdit): ?>
                                <form method="POST"><?= csrf_field() ?>
                                    <input type="hidden" name="record_id" value="<?= $s->getId() ?>">
                                    <button class="btn btn-sm btn-outline-primary" name="action" value="restore_support"><?= __('Restore') ?></button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endif; ?>

        <details class="mt-4">
            <summary class="fw-bold"><?= __('History') ?></summary>
            <ul class="list-group mt-2">
                <?php $activity = getActivity($b_id); ?>
                <?php foreach ($activity as $entry): ?>
                    <li class="list-group-item">
                        <div class="small text-muted">
                            <bdi><?= htmlspecialchars($entry['created_at']) ?></bdi> · <bdi><?= htmlspecialchars($entry['username']) ?></bdi>
                        </div>
                        <?= htmlspecialchars(__($entry['action'])) ?>
                        <?php foreach ($entry['details'] as [$field, $before, $after]): ?>
                            <div class="small">
                                <?= htmlspecialchars(__($field)) ?>:
                                <?php if ($before !== null): ?><del><bdi><?= htmlspecialchars($before === '' ? '-' : $before) ?></bdi></del><?php endif; ?>
                                <?php if ($after !== null): ?><bdi><?= htmlspecialchars($after === '' ? '-' : $after) ?></bdi><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </li>
                <?php endforeach; ?>
                <?php if (!$activity): ?>
                    <li class="list-group-item text-muted"><?= __('No changes recorded yet.') ?></li>
                <?php endif; ?>
            </ul>
        </details>
    </div>

    <?php if ($canEdit): ?>
    <div class="modal fade" id="addSupportModal" tabindex="-1" aria-hidden="true" <?= $oldSupport ? 'data-reopen' : '' ?>>
        <div class="modal-dialog">
            <form class="modal-content" method="POST"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><?= __('Add Support') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php supportFields($oldSupport); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                    <button type="submit" name="action" value="add_support"
                        class="btn btn-success"><?= __('Add Support') ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Filled in by Assets/js/index.js when an edit button is clicked -->
    <div class="modal fade" id="editRecordModal" tabindex="-1" aria-hidden="true" <?= $oldRecord ? 'data-reopen' : '' ?>>
        <div class="modal-dialog">
            <form class="modal-content" method="POST"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><?= __('Edit Support') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="record_id" value="<?= (int) ($oldRecord['record_id'] ?? 0) ?>">
                    <?php supportFields($oldRecord); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                    <button type="submit" name="action" value="update_support"
                        class="btn btn-primary"><?= __('Save changes') ?></button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="addChildModal" tabindex="-1" aria-hidden="true" <?= $oldChild ? 'data-reopen' : '' ?>>
        <div class="modal-dialog">
            <form class="modal-content" method="POST"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><?= __('Add Child') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php childFields($oldChild, $b_id); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                    <button type="submit" name="action" value="add_child"
                        class="btn btn-success"><?= __('Add Child') ?></button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="editBeneficiaryModal" tabindex="-1" aria-hidden="true" <?= $oldEdit ? 'data-reopen' : '' ?>>
        <div class="modal-dialog">
            <form class="modal-content" method="POST"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><?= __('Edit Beneficiary') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><?= __('Full Name') ?></label>
                        <input type="text" name="full_name" maxlength="255" class="form-control"
                            value="<?= htmlspecialchars($oldEdit['full_name'] ?? $ben->getFullName()) ?>" required>
                        <?php confirmNameBox($oldEdit, $b_id); ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= __('Phone') ?></label>
                        <input type="text" name="phone" maxlength="50" class="form-control"
                            value="<?= htmlspecialchars($oldEdit['phone'] ?? $ben->getPhone() ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= __('Reason') ?></label>
                        <?php $selectedReason = $oldEdit['reason_id'] ?? $ben->getReasonId(); ?>
                        <select name="reason_id" class="form-select" required>
                            <?php if (!$selectedReason): ?>
                                <option value="" selected disabled>-</option>
                            <?php endif; ?>
                            <?php foreach (getAllReasons() as $r): ?>
                                <option value="<?= $r->getId() ?>" <?= $r->getId() == $selectedReason ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($r->getName()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= __('Notes On Person') ?></label>
                        <textarea name="personal_notes" maxlength="5000" class="form-control"
                            rows="4"><?= htmlspecialchars($oldEdit['personal_notes'] ?? $ben->getNotes() ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer gap-2"> <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                    <button type="submit" name="action" value="update_beneficiary"
                        class="btn btn-primary"><?= __('Save changes') ?></button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    <script src="Assets/js/index.js"></script>
    <script src="node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
