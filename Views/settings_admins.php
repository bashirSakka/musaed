<?php
// Settings > Admins and Settings > Roles. Included by settings.php for Super admins only.
$admins = getAdmins();
$roles = getRoles();
$me = current_user()['id'];
$oldAdd = old_input('add_admin');
$oldEdit = old_input('edit_admin');
$oldRoleAdd = old_input('add_role');
$oldRoleEdit = old_input('edit_role');

// Role picker for the admin forms. No role is picked in advance, so access is always a choice.
function roleSelect(array $roles, string $id, $selected, bool $disabled = false): void
{
    ?>
    <select name="role_id" id="<?= $id ?>" class="form-select" required <?= $disabled ? 'disabled' : '' ?>>
        <option value="" <?= $selected ? '' : 'selected' ?> disabled><?= __('Choose a role') ?></option>
        <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id'] ?>" <?= (string) $selected === (string) $r['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars(__($r['name'])) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php
}

// Ticks for a role's permissions. $prefix keeps the ids of the forms on this page apart.
function permissionChecks(string $prefix, array $checked): void
{
    foreach (PERMISSIONS as $key => [$label, $help]): ?>
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $key ?>"
                id="<?= $prefix . '_' . $key ?>" <?= in_array($key, $checked, true) ? 'checked' : '' ?>>
            <label class="form-check-label" for="<?= $prefix . '_' . $key ?>">
                <?= __($label) ?>
                <span class="d-block small text-muted"><?= __($help) ?></span>
            </label>
        </div>
    <?php endforeach;
}
?>
<!-- ---------------- ADMINS ---------------- -->
<div class="tab-pane fade <?= $tab === 'admins' ? 'show active' : '' ?>" id="admins" role="tabpanel">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 mb-0"><?= __('Existing Admins') ?></h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Add New Admin') ?></button>
    </div>

    <!-- Add admin modal. It opens again after a rejected save so the username and role are not lost. -->
    <div class="modal fade" id="addAdminModal" tabindex="-1" aria-labelledby="addAdminTitle" <?= $oldAdd ? 'data-reopen' : '' ?>>
        <div class="modal-dialog modal-lg">
            <form class="modal-content" method="POST" action="<?= BASE_URL ?>/settings?tab=admins" autocomplete="off"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="addAdminTitle"><?= __('Add New Admin') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="new_username"><?= __('Username') ?></label>
                            <input type="text" name="username" id="new_username" maxlength="50" class="form-control" required
                                value="<?= htmlspecialchars($oldAdd['username'] ?? '') ?>" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="new_role"><?= __('Role') ?></label>
                            <?php roleSelect($roles, 'new_role', $oldAdd['role_id'] ?? ''); ?>
                            <div class="form-text"><?= __('Give the role with the least access that is enough for their work.') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="new_password"><?= __('Password') ?></label>
                            <input type="password" name="password" id="new_password" minlength="10" maxlength="72" class="form-control"
                                required autocomplete="new-password">
                            <div class="form-text"><?= __('At least 10 characters.') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="new_password_repeat"><?= __('Repeat password') ?></label>
                            <input type="password" name="password_repeat" id="new_password_repeat" minlength="10" maxlength="72"
                                class="form-control" required autocomplete="new-password">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="action" value="add_admin" class="btn btn-primary"><?= __('Add Admin') ?></button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                </div>
            </form>
        </div>
    </div>
    <ul class="role-grid list-unstyled">
        <?php foreach ($admins as $a):
            $id = (int) $a['id'];
            $isMe = $id === $me;
            $reopen = (int) ($oldEdit['user_id'] ?? 0) === $id; ?>
            <li class="role-card admin-card <?= $isMe ? 'role-card-super' : '' ?>">
                <div class="admin-card-head">
                    <span class="avatar avatar-lg" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($a['username'], 0, 1))) ?></span>
                    <div class="min-w-0">
                        <h3 class="role-card-name text-truncate"><bdi><?= htmlspecialchars($a['username']) ?></bdi></h3>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php if ($isMe): ?><span class="badge text-bg-secondary"><?= __('You') ?></span><?php endif; ?>
                            <?php if ($a['is_locked']): ?><span class="badge text-bg-warning"><?= __('Locked') ?></span><?php endif; ?>
                        </div>
                    </div>
                </div>

                <dl class="admin-card-facts">
                    <div>
                        <dt><?= __('Role') ?></dt>
                        <dd><?= $a['role_name'] !== null ? '<span class="chip">' . htmlspecialchars(__($a['role_name'])) . '</span>'
                            : '<span class="text-danger">' . __('No role') . '</span>' ?></dd>
                    </div>
                    <div>
                        <dt><?= __('Last sign-in') ?></dt>
                        <dd><bdi><?= htmlspecialchars($a['last_login_at'] ?? '-') ?></bdi></dd>
                    </div>
                </dl>

                <div class="role-card-foot">
                    <button type="button" class="btn-dark-pill" data-bs-toggle="modal" data-bs-target="#editAdminModal<?= $id ?>">
                        <i class="bi bi-pencil" aria-hidden="true"></i> <?= __('Edit') ?></button>
                    <?php if ($a['is_locked']): ?>
                        <form method="POST" action="<?= BASE_URL ?>/settings?tab=admins"><?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= $id ?>">
                            <button class="btn btn-sm btn-outline-secondary" name="action" value="unlock_admin"><?= __('Unlock') ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$isMe): ?>
                        <form method="POST" action="<?= BASE_URL ?>/settings?tab=admins"
                            onsubmit="return confirm(<?= __js('Delete the admin %s? They can no longer sign in.', $a['username']) ?>)"><?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= $id ?>">
                            <button class="btn btn-sm btn-outline-danger" name="action" value="delete_admin"><?= __('Delete') ?></button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="modal fade" id="editAdminModal<?= $id ?>" tabindex="-1" aria-labelledby="editAdminTitle<?= $id ?>"
                    <?= $reopen ? 'data-reopen' : '' ?>>
                    <div class="modal-dialog">
                        <form class="modal-content" method="POST" action="<?= BASE_URL ?>/settings?tab=admins" autocomplete="off"><?= csrf_field() ?>
                            <div class="modal-header">
                                <h5 class="modal-title" id="editAdminTitle<?= $id ?>">
                                    <?= __('Edit Admin') ?>: <bdi><?= htmlspecialchars($a['username']) ?></bdi>
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="user_id" value="<?= $id ?>">
                                <label class="form-label" for="role<?= $id ?>"><?= __('Role') ?></label>
                                <?php roleSelect($roles, "role$id", $reopen ? ($oldEdit['role_id'] ?? '') : $a['role_id'], $isMe); ?>
                                <?php if ($isMe): ?>
                                    <div class="form-text"><?= __('You can\'t change your own role. Another Super admin can.') ?></div>
                                <?php endif; ?>

                                <label class="form-label mt-3" for="password<?= $id ?>"><?= __('New password') ?></label>
                                <input type="password" name="password" id="password<?= $id ?>" minlength="10" maxlength="72"
                                    class="form-control" autocomplete="new-password">
                                <label class="form-label mt-2" for="password_repeat<?= $id ?>"><?= __('Repeat password') ?></label>
                                <input type="password" name="password_repeat" id="password_repeat<?= $id ?>" minlength="10"
                                    maxlength="72" class="form-control" autocomplete="new-password">
                                <div class="form-text"><?= __('Leave empty to keep the current password. A new password signs this admin out everywhere.') ?></div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="action" value="update_admin" class="btn btn-primary"><?= __('Save changes') ?></button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<!-- ---------------- ROLES ---------------- -->
<div class="tab-pane fade <?= $tab === 'roles' ? 'show active' : '' ?>" id="roles" role="tabpanel">
    <p class="text-muted"><?= __('A role is what its admins may do. Give each role only what that work needs. Only Super admins can manage admins and roles.') ?></p>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 mb-0"><?= __('Existing Roles') ?></h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoleModal">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Add New Role') ?></button>
    </div>
    <?php
    $adminsByRole = [];
    foreach ($admins as $a) {
        $adminsByRole[(int) $a['role_id']][] = $a;
    }
    ?>
    <ul class="role-grid list-unstyled">
        <?php foreach ($roles as $r):
            $id = (int) $r['id'];
            $members = $adminsByRole[$id] ?? [];
            $reopen = (int) ($oldRoleEdit['role_id'] ?? 0) === $id; ?>
            <li class="role-card <?= $r['is_super'] ? 'role-card-super' : '' ?>">
                <div class="role-card-head">
                    <h3 class="role-card-name"><?= htmlspecialchars(__($r['name'])) ?></h3>
                    <p class="role-card-count">
                        <?= $r['is_super'] ? __('Every permission') : sprintf(__('%d permissions'), count($r['permissions'])) ?>
                        · <?= sprintf(__('%d admins'), count($members)) ?>
                    </p>
                </div>

                <div class="role-card-perms">
                    <?php if ($r['is_super']): ?>
                        <span class="chip"><?= __('Everything, including admins and roles') ?></span>
                    <?php elseif (!$r['permissions']): ?>
                        <span class="text-muted small"><?= __('Nothing yet') ?></span>
                    <?php else: ?>
                        <?php foreach ($r['permissions'] as $p): ?>
                            <span class="chip"><?= __(PERMISSIONS[$p][0]) ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="role-card-members">
                    <?php if ($members): ?>
                        <ul class="avatar-stack list-unstyled" aria-label="<?= __('Admins') ?>">
                            <?php foreach (array_slice($members, 0, 5) as $m): ?>
                                <li class="avatar" title="<?= htmlspecialchars($m['username']) ?>">
                                    <span aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($m['username'], 0, 1))) ?></span>
                                    <span class="visually-hidden"><?= htmlspecialchars($m['username']) ?></span>
                                </li>
                            <?php endforeach; ?>
                            <?php if (count($members) > 5): ?>
                                <li class="avatar avatar-more">+<?= count($members) - 5 ?></li>
                            <?php endif; ?>
                        </ul>
                    <?php else: ?>
                        <span class="text-muted small"><?= __('No admins yet') ?></span>
                    <?php endif; ?>
                </div>

                <div class="role-card-foot">
                    <button type="button" class="btn-dark-pill" data-bs-toggle="modal" data-bs-target="#assignRoleModal<?= $id ?>">
                        <i class="bi bi-person-plus" aria-hidden="true"></i> <?= __('Assign admins') ?></button>
                    <?php if (!$r['is_super']): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                            data-bs-target="#editRoleModal<?= $id ?>"><?= __('Edit') ?></button>
                        <?php if (!$members): ?>
                            <form method="POST" action="<?= BASE_URL ?>/settings?tab=roles"
                                onsubmit="return confirm(<?= __js('Are you sure?') ?>)"><?= csrf_field() ?>
                                <input type="hidden" name="role_id" value="<?= $id ?>">
                                <button class="btn btn-sm btn-outline-danger" name="action" value="delete_role"><?= __('Delete') ?></button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="modal fade" id="assignRoleModal<?= $id ?>" tabindex="-1" aria-labelledby="assignRoleTitle<?= $id ?>">
                    <div class="modal-dialog modal-dialog-scrollable">
                        <form class="modal-content" method="POST" action="<?= BASE_URL ?>/settings?tab=roles"><?= csrf_field() ?>
                            <div class="modal-header">
                                <h5 class="modal-title" id="assignRoleTitle<?= $id ?>">
                                    <?= __('Assign admins') ?>: <?= htmlspecialchars(__($r['name'])) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="role_id" value="<?= $id ?>">
                                <p class="small text-muted"><?= __('Each admin has one role. Ticking an admin moves them here from the role they have now.') ?></p>
                                <?php foreach ($admins as $a):
                                    $aid = (int) $a['id'];
                                    $inRole = (int) $a['role_id'] === $id;
                                    $isMe = $aid === $me; ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="user_ids[]" value="<?= $aid ?>"
                                            id="assign<?= $id ?>_<?= $aid ?>" <?= $inRole ? 'checked' : '' ?> <?= $inRole || $isMe ? 'disabled' : '' ?>>
                                        <label class="form-check-label" for="assign<?= $id ?>_<?= $aid ?>">
                                            <bdi><?= htmlspecialchars($a['username']) ?></bdi>
                                            <span class="d-block small text-muted">
                                                <?php if ($isMe): ?>
                                                    <?= __('You can\'t change your own role. Another Super admin can.') ?>
                                                <?php elseif ($inRole): ?>
                                                    <?= __('Has this role. To take it away, give them another role.') ?>
                                                <?php else: ?>
                                                    <?= __('Now') ?>: <?= $a['role_name'] !== null ? htmlspecialchars(__($a['role_name'])) : __('No role') ?>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="action" value="assign_role" class="btn btn-primary"><?= __('Save changes') ?></button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (!$r['is_super']): ?>
                    <div class="modal fade" id="editRoleModal<?= $id ?>" tabindex="-1" aria-labelledby="editRoleTitle<?= $id ?>"
                        <?= $reopen ? 'data-reopen' : '' ?>>
                        <div class="modal-dialog">
                            <form class="modal-content" method="POST" action="<?= BASE_URL ?>/settings?tab=roles"><?= csrf_field() ?>
                                <div class="modal-header">
                                    <h5 class="modal-title" id="editRoleTitle<?= $id ?>"><?= __('Edit Role') ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="role_id" value="<?= $id ?>">
                                    <label class="form-label" for="role_name<?= $id ?>"><?= __('Role name') ?></label>
                                    <input type="text" name="role_name" id="role_name<?= $id ?>" maxlength="50" class="form-control mb-3" required
                                        value="<?= htmlspecialchars($reopen ? ($oldRoleEdit['role_name'] ?? '') : $r['name']) ?>">
                                    <?php permissionChecks("role$id", $r['permissions']); ?>
                                    <div class="form-text"><?= __('Some permissions include others they need, such as See people.') ?></div>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" name="action" value="update_role" class="btn btn-primary"><?= __('Save changes') ?></button>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <!-- Add role modal. It opens again after a rejected save so the name and ticks are not lost. -->
    <div class="modal fade" id="addRoleModal" tabindex="-1" aria-labelledby="addRoleTitle" <?= $oldRoleAdd ? 'data-reopen' : '' ?>>
        <div class="modal-dialog modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="<?= BASE_URL ?>/settings?tab=roles"><?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="addRoleTitle"><?= __('Add New Role') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="new_role_name"><?= __('Role name') ?></label>
                    <input type="text" name="role_name" id="new_role_name" maxlength="50" class="form-control mb-3" required
                        value="<?= htmlspecialchars($oldRoleAdd['role_name'] ?? '') ?>">
                    <p class="small text-muted mb-2"><?= __('A new role starts with nothing ticked. Tick only what it needs.') ?></p>
                    <?php permissionChecks('new_role', (array) ($oldRoleAdd['permissions'] ?? [])); ?>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="action" value="add_role" class="btn btn-primary"><?= __('Add Role') ?></button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
