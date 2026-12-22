<?php


$b_id = (int) ($_GET["id"] ?? 0);

$ben = $b_id > 0 ? findBeneficiaryById($b_id) : false;
if (!$ben) {
    http_response_code(404);
    exit('<!DOCTYPE html><meta charset="UTF-8"><p style="font-family:sans-serif;text-align:center;margin-top:4rem">404 &middot; <a href="' . BASE_URL . '/">' . htmlspecialchars(__('Dashboard')) . '</a></p>');
}
$archived = $ben->isArchived();
// Archived people can't be changed until they are restored
$canEditPerson = !$archived && can('edit_people');
$canRecord = !$archived && can('record_support');

// The permission each action needs
const PERSON_ACTIONS = [
    'update_beneficiary' => 'edit_people',
    'add_child' => 'edit_people',
    'link_child' => 'edit_people',
    'remove_child' => 'edit_people',
    'add_support' => 'record_support',
    'update_support' => 'record_support',
    'delete_support' => 'record_support',
    'restore_support' => 'record_support',
    'delete_yearly_support' => 'record_support',
    'archive_beneficiary' => 'archive_people',
    'restore_beneficiary' => 'archive_people',
];

if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!is_string($action) || !isset(PERSON_ACTIONS[$action])) {
        http_response_code(404);
        exit('Unknown action');
    }
    require_permission(PERSON_ACTIONS[$action]);
    if ($archived && $action !== 'restore_beneficiary') {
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
<?php pageHead(__('Beneficiary Details') . ' - ' . $ben->getFullName()); ?>
<body>
    <?php genNav(); ?>

    <main class="container py-4">
        <?php show_messages(); ?>
        <?php if ($archived): ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center">
                <span><?= __('This person is archived. Restore them to make changes.') ?></span>
                <?php if (can('archive_people')): ?>
                    <form method="POST"><?= csrf_field() ?>
                        <button class="btn btn-sm btn-primary" name="action" value="restore_beneficiary"><?= __('Restore') ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card feature-card mb-4">
            <i class="bi bi-person icon-tile" aria-hidden="true"></i>
            <div class="card-body">
                <div class="page-header mb-3">
                    <div>
                        <h1><bdi><?= htmlspecialchars($ben->getFullName()) ?></bdi></h1>
                        <span class="tag mt-2"><?= htmlspecialchars(reasonName($ben->getReasonId()) ?? __('N/A')) ?></span>
                    </div>
                    <?php if ($canRecord || $canEditPerson): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($canRecord): ?>
                                <button type="button" data-bs-toggle="modal" data-bs-target="#addSupportModal" class="btn btn-primary">
                                    <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Add Support') ?>
                                </button>
                            <?php endif; ?>
                            <?php if ($canEditPerson): ?>
                                <button type="button" data-bs-toggle="modal" data-bs-target="#editBeneficiaryModal"
                                    class="btn btn-outline-primary">
                                    <i class="bi bi-pencil" aria-hidden="true"></i> <?= __('Edit') ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($ben->getPhone()): ?>
                    <p class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', western_digits($ben->getPhone()))) ?>"
                            class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-telephone" aria-hidden="true"></i> <bdi dir="ltr"><?= htmlspecialchars($ben->getPhone()) ?></bdi></a>
                        <?php if (can('send_messages') && ($whatsapp = whatsapp_number($ben->getPhone()))): ?>
                            <a href="https://wa.me/<?= $whatsapp ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-whatsapp" aria-hidden="true"></i> <?= __('WhatsApp') ?></a>
                        <?php elseif ($canEditPerson): ?>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#editBeneficiaryModal"
                                class="btn btn-sm btn-link"><?= __('Add a country code to use WhatsApp') ?></button>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>

                <?php if ($ben->getNotes()): ?>
                    <p class="mb-2" style="white-space: pre-line"><?= htmlspecialchars($ben->getNotes()) ?></p>
                <?php endif; ?>
                <p class="text-muted small mb-0"><?= __('Added on') ?> <?= htmlspecialchars(formatDateGiven($ben->getCreatedAt())) ?></p>

                <?php if ($children || $parents || $canEditPerson): ?>
                    <hr>
                    <?php if ($children || $canEditPerson): ?>
                        <p class="mb-1 text-muted small"><?= __('Children in Kottab') ?></p>
                        <?php foreach ($children as $child): ?>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <?php if ($child['child_id']): ?>
                                    <a href="<?= BASE_URL . beneficiaryPath((int) $child['child_id']) ?>"
                                        class="tag"><?= htmlspecialchars($child['name']) ?></a>
                                <?php else: ?>
                                    <span class="tag" title="<?= __('No record') ?>"><?= htmlspecialchars($child['name']) ?></span>
                                <?php endif; ?>
                                <?php if ($canEditPerson): ?>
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
                                        <button class="btn btn-sm btn-link text-danger p-0 icon-btn" name="action" value="remove_child"
                                            title="<?= __('Remove') ?>" aria-label="<?= __('Remove') ?>"><i class="bi bi-x-lg"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($canEditPerson): ?>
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
                                class="tag"><?= htmlspecialchars($parent['full_name']) ?></a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="page-header mb-2">
            <h2><?= __('Support history') ?></h2>
            <?php if ($supportsByYear): ?>
                <div><span class="text-muted me-1"><?= __('Total given') ?>:</span>
                    <?php showTotals(getSupportTotals(['beneficiary_id' => $b_id])); ?></div>
            <?php endif; ?>
        </div>

        <?php foreach ($supportsByYear as $year => $records): ?>
            <section class="card shadow-sm mb-3">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h3 class="h6 fw-bold mb-0"><?= (int) $year ?></h3>
                        <div><?php showTotals(getSupportTotals(['beneficiary_id' => $b_id, 'year' => $year])); ?></div>
                    </div>
                    <?php if ($canRecord): ?>
                        <form method="post" onsubmit="return confirm(<?= __js('Delete all records for %d?', (int) $year) ?>)"><?= csrf_field() ?>
                            <input type="hidden" name="year" value="<?= (int) $year ?>">
                            <button name="action" value="delete_yearly_support" class="btn btn-sm btn-link text-danger p-0 icon-btn"
                                title="<?= __('Delete') ?> <?= (int) $year ?>" aria-label="<?= __('Delete') ?> <?= (int) $year ?>"><i class="bi bi-trash3"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
                <table class="table align-middle mb-0 support-table">
                    <thead class="visually-hidden">
                        <tr>
                            <th><?= __('Type') ?></th>
                            <th><?= __('Amount') ?></th>
                            <th><?= __('Date') ?></th>
                            <?php if ($canRecord): ?><th><?= __('Actions') ?></th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $s): ?>
                            <tr>
                                <td><span class="fw-semibold"><?= htmlspecialchars($s->support_name) ?></span>
                                    <?php if ($s->source_name !== null): ?><div class="small text-muted"><?= __('Source') ?>: <bdi><?= htmlspecialchars($s->source_name) ?></bdi></div><?php endif; ?></td>
                                <td><bdi><?= htmlspecialchars(formatAmount($s->getAmount(), $s->support_unit)) ?></bdi></td>
                                <td class="text-muted"><?= htmlspecialchars(formatDateGiven($s->getDateGiven())) ?></td>
                                <?php if ($canRecord): ?>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-bs-toggle="modal"
                                                data-bs-target="#editRecordModal" title="<?= __('Edit') ?>" aria-label="<?= __('Edit') ?>"
                                                data-edit-support="<?= htmlspecialchars(json_encode([
                                                    'record_id' => $s->getId(),
                                                    'support_id' => $s->getSupportId(),
                                                    'source_id' => (string) $s->getSourceId(),
                                                    'date' => $s->getDateGiven(),
                                                    'amount' => (string) $s->getAmount(),
                                                ])) ?>"><i class="bi bi-pencil"></i></button>
                                            <form method="post" onsubmit="return confirm(<?= __js('Delete this support entry?') ?>)"><?= csrf_field() ?>
                                                <input type="hidden" name="record_id" value="<?= $s->getId() ?>">
                                                <button name="action" value="delete_support" class="btn btn-sm btn-outline-danger icon-btn"
                                                    title="<?= __('Delete') ?>" aria-label="<?= __('Delete') ?>"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endforeach; ?>
        <?php if (!$supportsByYear): ?>
            <p class="card card-body shadow-sm text-muted"><?= __('No support data found for this beneficiary.') ?></p>
        <?php endif; ?>

        <?php if ($deletedRecords): ?>
            <details class="mt-4">
                <summary class="fw-bold"><?= __('Deleted records') ?> (<?= count($deletedRecords) ?>)</summary>
                <ul class="list-group mt-2">
                    <?php foreach ($deletedRecords as $s): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <bdi class="text-muted"><?= htmlspecialchars(supportSummary($s)) ?></bdi>
                            <?php if ($canRecord): ?>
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

        <?php if (!$archived && can('archive_people')): ?>
            <form method="POST" class="mt-4 pt-3 border-top"
                onsubmit="return confirm(<?= __js('Move this person to the archive?') ?>)"><?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-danger" name="action" value="archive_beneficiary">
                    <i class="bi bi-archive" aria-hidden="true"></i> <?= __('Move to archive') ?>
                </button>
            </form>
        <?php endif; ?>
    </main>

    <?php if ($canRecord): ?>
    <div class="modal fade" id="addSupportModal" tabindex="-1" aria-hidden="true" aria-labelledby="addSupportModalTitle" <?= $oldSupport ? 'data-reopen' : '' ?>>
        <div class="modal-dialog">
            <form class="modal-content" method="POST"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="addSupportModalTitle"><?= __('Add Support') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                </div>
                <div class="modal-body">
                    <?php supportFields('add', $oldSupport); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                    <button type="submit" name="action" value="add_support"
                        class="btn btn-primary"><?= __('Add Support') ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Filled in by Assets/js/index.js when an edit button is clicked -->
    <div class="modal fade" id="editRecordModal" tabindex="-1" aria-hidden="true" aria-labelledby="editRecordModalTitle" <?= $oldRecord ? 'data-reopen' : '' ?>>
        <div class="modal-dialog">
            <form class="modal-content" method="POST"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="editRecordModalTitle"><?= __('Edit Support') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="record_id" value="<?= (int) ($oldRecord['record_id'] ?? 0) ?>">
                    <?php supportFields('edit', $oldRecord); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                    <button type="submit" name="action" value="update_support"
                        class="btn btn-primary"><?= __('Save changes') ?></button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($canEditPerson): ?>
    <div class="modal fade" id="addChildModal" tabindex="-1" aria-hidden="true" aria-labelledby="addChildModalTitle" <?= $oldChild ? 'data-reopen' : '' ?>>
        <div class="modal-dialog">
            <form class="modal-content" method="POST"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="addChildModalTitle"><?= __('Add Child') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                </div>
                <div class="modal-body">
                    <?php childFields($oldChild, $b_id); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                    <button type="submit" name="action" value="add_child"
                        class="btn btn-primary"><?= __('Add Child') ?></button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="editBeneficiaryModal" tabindex="-1" aria-hidden="true" aria-labelledby="editBeneficiaryModalTitle" <?= $oldEdit ? 'data-reopen' : '' ?>>
        <div class="modal-dialog">
            <form class="modal-content" method="POST"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="editBeneficiaryModalTitle"><?= __('Edit Beneficiary') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                </div>
                <div class="modal-body">
                    <ol class="steps">
                        <li>
                            <h6 class="steps-title"><?= __('Name and phone') ?></h6>
                            <div class="mb-3">
                                <label class="form-label" for="full_name"><?= __('Full Name') ?></label>
                                <input type="text" name="full_name" id="full_name" maxlength="255" class="form-control"
                                    value="<?= htmlspecialchars($oldEdit['full_name'] ?? $ben->getFullName()) ?>" required>
                                <?php confirmNameBox($oldEdit, $b_id); ?>
                            </div>
                            <label class="form-label" for="phone"><?= __('Phone') ?></label>
                            <?php phoneFields($oldEdit, $ben->getPhone() ?? ''); ?>
                        </li>

                        <li>
                            <label class="steps-title" for="reason_id"><?= __('Reason For Help') ?></label>
                            <?php $selectedReason = $oldEdit['reason_id'] ?? $ben->getReasonId(); ?>
                            <select name="reason_id" id="reason_id" class="form-select" required>
                                <?php if (!$selectedReason): ?>
                                    <option value="" selected disabled>-</option>
                                <?php endif; ?>
                                <?php foreach (getAllReasons() as $r): ?>
                                    <option value="<?= $r->getId() ?>" <?= $r->getId() == $selectedReason ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($r->getName()) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </li>

                        <li>
                            <label class="steps-title" for="personal_notes"><?= __('Notes On Person') ?></label>
                            <textarea name="personal_notes" id="personal_notes" maxlength="5000" class="form-control"
                                rows="4"><?= htmlspecialchars($oldEdit['personal_notes'] ?? $ben->getNotes() ?? '') ?></textarea>
                        </li>
                    </ol>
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
    <?php pageScripts(); ?>
</body>

</html>
