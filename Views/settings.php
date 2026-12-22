<?php
// Lists (reasons, support types, sources) need "Manage lists"; admins and roles need a Super admin.
const LIST_ACTIONS = [
    'add_reason' => 'addReason', 'update_reason' => 'updateReason', 'delete_reason' => 'deleteReason',
    'add_support' => 'addSupport', 'update_support' => 'updateSupport', 'delete_support' => 'deleteSupport',
    'add_source' => 'addSource', 'update_source' => 'updateSource', 'delete_source' => 'deleteSource',
];
const ADMIN_ACTIONS = [
    'add_admin' => 'addAdmin', 'update_admin' => 'updateAdmin', 'unlock_admin' => 'unlockAdmin',
    'delete_admin' => 'deleteAdmin', 'add_role' => 'addRole', 'update_role' => 'updateRole',
    'delete_role' => 'deleteRole', 'assign_role' => 'assignRole',
];

if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (is_string($action) && isset(LIST_ACTIONS[$action])) {
        require_permission('manage_lists');
        (LIST_ACTIONS[$action])();
    } elseif (is_string($action) && isset(ADMIN_ACTIONS[$action])) {
        if (!is_super_admin()) {
            forbidden();
        }
        (ADMIN_ACTIONS[$action])();
    } elseif (is_string($action) && isset(BACKUP_ACTIONS[$action])) {
        if (!is_super_admin()) {
            forbidden();
        }
        (BACKUP_ACTIONS[$action])();
    }
    http_response_code(404);
    exit('Unknown action');
}

// The tabs this admin may see; the first one opens unless another was asked for
$tabs = array_keys(array_filter([
    'reasons' => can('manage_lists'),
    'types' => can('manage_lists'),
    'sources' => can('manage_lists'),
    'admins' => is_super_admin(),
    'roles' => is_super_admin(),
    'backups' => is_super_admin(),
]));
$tab = in_array($_GET['tab'] ?? '', $tabs, true) ? $_GET['tab'] : $tabs[0];
?>
<?php $pageTitle = __('Settings'); ?>

    <main class="container py-4">
        <div class="page-header">
            <h1><?= __('Settings') ?></h1>
        </div>
        <?php show_messages(); ?>
        <ul class="nav nav-tabs" id="settingsTab" role="tablist">
            <?php foreach ([
                'reasons' => 'Reasons', 'types' => 'Support Types', 'sources' => 'Sources',
                'admins' => 'Admins', 'roles' => 'Roles', 'backups' => 'Backups',
            ] as $id => $label):
                if (!in_array($id, $tabs, true)) {
                    continue;
                } ?>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === $id ? 'active' : '' ?>" id="<?= $id ?>-tab" data-bs-toggle="tab"
                        href="#<?= $id ?>" role="tab"><?= __($label) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="tab-content mt-4">
            <?php if (can('manage_lists')): ?>
            <!-- ---------------- REASONS ---------------- -->
            <div class="tab-pane fade <?= $tab === 'reasons' ? 'show active' : '' ?>" id="reasons" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0"><?= __('Existing Reasons') ?></h2>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReasonModal">
                        <?= __('Add Reason') ?></button>
                </div>

                <div class="modal fade" id="addReasonModal" tabindex="-1" aria-labelledby="addReasonTitle">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="#"><?= csrf_field() ?>
                                <div class="modal-header">
                                    <h5 class="modal-title" id="addReasonTitle"><?= __('Add New Reason') ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                                </div>
                                <div class="modal-body">
                                    <label class="form-label" for="new_reason"><?= __('Reason Name') ?></label>
                                    <input type="text" name="reason_name" id="new_reason" maxlength="255" class="form-control" required>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary" name="action" value="add_reason"><?= __('Add Reason') ?></button>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <table class="table table-bordered align-middle bg-white">
                    <thead>
                        <tr>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php

                        $reasons = getAllReasons();
                        foreach ($reasons as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r->getName()) ?></td>
                                <td>
                                    <!-- Edit button triggers modal -->
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                        data-bs-target="#editReasonModal<?= $r->getId() ?>">

                                        <?= __('Edit') ?>
                                    </button>

                                    <!-- Delete button -->
                                    <form method="post" action="#" style="display:inline;"><?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_reason">
                                        <input type="hidden" name="id" value="<?= $r->getId() ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm(<?= __js('Are you sure?') ?>)">
                                            <?= __('Delete') ?>
                                        </button>
                                    </form>


                                    <!-- Edit Reason Modal -->
                                    <div class="modal fade" id="editReasonModal<?= $r->getId() ?>" tabindex="-1" aria-labelledby="editReasonTitle<?= $r->getId() ?>">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="POST" action="#"><?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="editReasonTitle<?= $r->getId() ?>">
                                                            <?= __('Edit Reason') ?>
                                                        </h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="reason_id" value="<?= $r->getId() ?>">
                                                        <label class="form-label" for="reason<?= $r->getId() ?>"><?= __('Reason Name') ?></label>
                                                        <input type="text" name="reason_name" id="reason<?= $r->getId() ?>" maxlength="255" class="form-control"
                                                            value="<?= htmlspecialchars($r->getName()) ?>" required>

                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="submit" name="action" value="update_reason"
                                                            class="btn btn-primary">
                                                            <?= __('Update') ?></button>
                                                        <button type="button" class="btn btn-secondary"
                                                            data-bs-dismiss="modal">
                                                            <?= __('Cancel') ?></button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>


            </div>



            <!-- ---------------- SUPPORT TYPES ---------------- -->
            <div class="tab-pane fade <?= $tab === 'types' ? 'show active' : '' ?>" id="types" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0"><?= __('Existing Support Types') ?></h2>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSupportModal">
                        <?= __('Add Type') ?></button>
                </div>

                <div class="modal fade" id="addSupportModal" tabindex="-1" aria-labelledby="addSupportTitle">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="#"><?= csrf_field() ?>
                                <div class="modal-header">
                                    <h5 class="modal-title" id="addSupportTitle"><?= __('Add New Support Type') ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                                </div>
                                <div class="modal-body">
                                    <label class="form-label" for="new_type"><?= __('Support Name') ?></label>
                                    <input type="text" name="type_name" id="new_type" maxlength="255" class="form-control mb-3" required>
                                    <label class="form-label" for="new_unit"><?= __('Unit, e.g. $ or pack') ?></label>
                                    <input type="text" name="type_unit" id="new_unit" maxlength="50" class="form-control mb-3">
                                    <label class="form-label" for="new_stock"><?= __('In stock') ?></label>
                                    <input type="text" name="type_stock" id="new_stock" class="form-control" inputmode="decimal">
                                    <div class="form-text mb-3"><?= __('How much you have, e.g. 200 packs. Leave it empty for money or anything you don\'t count. Support given takes from it and donations add to it.') ?></div>
                                    <label class="form-label" for="new_default_amount"><?= __('Default amount') ?></label>
                                    <input type="text" name="type_default_amount" id="new_default_amount" class="form-control" inputmode="decimal">
                                    <div class="form-text mb-3"><?= __('Filled in when this support is recorded. It can still be changed each time.') ?></div>
                                    <label class="form-label" for="new_description"><?= __('Description') ?></label>
                                    <textarea name="type_description" id="new_description" maxlength="255" class="form-control"></textarea>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary" name="action" value="add_support"><?= __('Add Type') ?></button>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <table class="table table-bordered align-middle bg-white">
                    <thead>
                        <tr>
                            <th> <?= __('Name') ?></th>
                            <th><?= __('Unit') ?></th>
                            <th><?= __('In stock') ?></th>
                            <th><?= __('Default amount') ?></th>
                            <th><?= __('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $types = getSupports();
                        foreach ($types as $t): ?>
                            <tr>
                                <td><?= htmlspecialchars($t->getName()) ?></td>
                                <td><?= htmlspecialchars($t->getUnit() ?? '-') ?></td>
                                <td class="<?= $t->getStock() !== null && $t->getStock() <= 0 ? 'text-danger fw-semibold' : '' ?>">
                                    <?= $t->getStock() === null ? '-' : htmlspecialchars(formatAmount($t->getStock(), $t->getUnit())) ?></td>
                                <td><?= $t->getDefaultAmount() === '' ? '-' : htmlspecialchars(formatAmount($t->getDefaultAmount(), $t->getUnit())) ?></td>

                                <td>
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                        data-bs-target="#editSupportModal<?= $t->getId() ?>">

                                        <?= __('Edit') ?>
                                    </button>
                                    <form method="POST" action="#" style="display:inline;"><?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $t->getId() ?>">

                                        <button type="submit" name="action" value="delete_support"
                                            class="btn btn-sm btn-outline-danger" onclick="return confirm(<?= __js('Are you sure?') ?>)">
                                            <?= __('Delete') ?>
                                        </button>
                                    </form>
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editSupportModal<?= $t->getId() ?>" tabindex="-1" aria-labelledby="editSupportTitle<?= $t->getId() ?>">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="#"><?= csrf_field() ?>
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="editSupportTitle<?= $t->getId() ?>">
                                                        <?= __('Edit Support Type') ?>
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="type_id" value="<?= $t->getId() ?>">
                                                    <label class="form-label" for="type<?= $t->getId() ?>"><?= __('Support Name') ?></label>
                                                    <input type="text" name="type_name" id="type<?= $t->getId() ?>" maxlength="255" class="form-control mb-3"
                                                        value="<?= htmlspecialchars($t->getName()) ?>" required>
                                                    <label class="form-label" for="unit<?= $t->getId() ?>"><?= __('Unit, e.g. $ or pack') ?></label>
                                                    <input type="text" name="type_unit" id="unit<?= $t->getId() ?>" maxlength="50" class="form-control"
                                                        value="<?= htmlspecialchars($t->getUnit() ?? '') ?>">
                                                    <div class="form-text mb-2"><?= __('Changing the unit also changes it on past records.') ?></div>
                                                    <label class="form-label" for="stock<?= $t->getId() ?>"><?= __('In stock') ?></label>
                                                    <input type="text" name="type_stock" id="stock<?= $t->getId() ?>" class="form-control" inputmode="decimal"
                                                        value="<?= $t->getStock() === null ? '' : htmlspecialchars(rtrim(rtrim(number_format($t->getStock(), 2, '.', ''), '0'), '.')) ?>">
                                                    <div class="form-text mb-2"><?= __('Change it after counting what you have. Empty: not counted.') ?></div>
                                                    <label class="form-label" for="default_amount<?= $t->getId() ?>"><?= __('Default amount') ?></label>
                                                    <input type="text" name="type_default_amount" id="default_amount<?= $t->getId() ?>" class="form-control" inputmode="decimal"
                                                        value="<?= htmlspecialchars($t->getDefaultAmount()) ?>">
                                                    <div class="form-text mb-2"><?= __('Filled in when this support is recorded. It can still be changed each time.') ?></div>
                                                    <?php
                                                    $info = $t->getDesc() ?? "";

                                                    ?>

                                                    <label class="form-label" for="description<?= $t->getId() ?>"><?= __('Description') ?></label>
                                                    <textarea name="type_description" id="description<?= $t->getId() ?>" maxlength="255" class="form-control"><?= htmlspecialchars($info) ?></textarea>

                                                </div>
                                                <div class="modal-footer">
                                                    <button type="submit" name="action" value="update_support"
                                                        class="btn btn-primary">
                                                        <?= __('Update') ?></button>
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                        <?= __('Cancel') ?></button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- ---------------- SOURCES ---------------- -->
            <div class="tab-pane fade <?= $tab === 'sources' ? 'show active' : '' ?>" id="sources" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0"><?= __('Existing Sources') ?></h2>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSourceModal">
                        <?= __('Add Source') ?></button>
                </div>

                <div class="modal fade" id="addSourceModal" tabindex="-1" aria-labelledby="addSourceTitle">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="#"><?= csrf_field() ?>
                                <div class="modal-header">
                                    <h5 class="modal-title" id="addSourceTitle"><?= __('Add New Source') ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                                </div>
                                <div class="modal-body">
                                    <label class="form-label" for="new_source"><?= __('Source Name') ?></label>
                                    <input type="text" name="source_name" id="new_source" maxlength="255" class="form-control" required>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary" name="action" value="add_source"><?= __('Add Source') ?></button>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <table class="table table-bordered align-middle bg-white">
                    <thead>
                        <tr>
                            <th><?= __('Name') ?></th>
                            <th><?= __('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php

                        $sources = getSources();
                        foreach ($sources as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s->getName()) ?></td>
                                <td>
                                    <!-- Edit button triggers modal -->
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                        data-bs-target="#editSourceModal<?= $s->getId() ?>">

                                        <?= __('Edit') ?>
                                    </button>

                                    <!-- Delete button -->
                                    <form method="post" action="#" style="display:inline;"><?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_source">
                                        <input type="hidden" name="id" value="<?= $s->getId() ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm(<?= __js('Are you sure?') ?>)">
                                            <?= __('Delete') ?>
                                        </button>
                                    </form>

                                    <!-- Edit Source Modal -->
                                    <div class="modal fade" id="editSourceModal<?= $s->getId() ?>" tabindex="-1" aria-labelledby="editSourceTitle<?= $s->getId() ?>">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="POST" action="#"><?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="editSourceTitle<?= $s->getId() ?>">
                                                            <?= __('Edit Source') ?>
                                                        </h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="source_id" value="<?= $s->getId() ?>">
                                                        <label class="form-label" for="source<?= $s->getId() ?>"><?= __('Source Name') ?></label>
                                                        <input type="text" name="source_name" id="source<?= $s->getId() ?>" maxlength="255" class="form-control"
                                                            value="<?= htmlspecialchars($s->getName()) ?>" required>

                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="submit" name="action" value="update_source"
                                                            class="btn btn-primary">
                                                            <?= __('Update') ?></button>
                                                        <button type="button" class="btn btn-secondary"
                                                            data-bs-dismiss="modal">
                                                            <?= __('Cancel') ?></button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </div>
            <?php endif; ?>

            <?php if (is_super_admin()) {
                require __DIR__ . '/settings_admins.php';
                require __DIR__ . '/settings_backups.php';
            } ?>
        </div>
    </main>
