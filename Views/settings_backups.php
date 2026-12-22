<?php
// Settings > Backups. Included by settings.php for Super admins only: a backup holds everyone's data
// and the admins' password hashes.
$safetyCopies = listSafetyCopies();
$maxUpload = maxUploadBytes();
$size = fn(int $bytes) => $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
?>
<!-- ---------------- BACKUPS ---------------- -->
<div class="tab-pane fade <?= $tab === 'backups' ? 'show active' : '' ?>" id="backups" role="tabpanel">
    <div class="row g-4">
        <div class="col-lg-6">
            <section class="card feature-card h-100">
                <i class="bi bi-download icon-tile" aria-hidden="true"></i>
                <div class="card-body">
                    <h2 class="h5"><?= __('Download a backup') ?></h2>
                    <p class="text-muted"><?= __('A file with all the data: people, support, donations, lists, admins and roles. Keep it somewhere safe and private, because it holds personal data.') ?></p>
                    <form method="POST"><?= csrf_field() ?>
                        <button class="btn btn-primary" name="action" value="download_backup">
                            <i class="bi bi-database-down" aria-hidden="true"></i> <?= __('Download backup') ?></button>
                    </form>
                    <p class="form-text mb-0 mt-3"><?= __('Download one regularly, for example every week, and before big changes. The hosting panel\'s own backups are a second copy.') ?></p>
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card feature-card h-100 border-danger-subtle">
                <i class="bi bi-upload icon-tile icon-tile-yellow" aria-hidden="true"></i>
                <div class="card-body">
                    <h2 class="h5"><?= __('Restore a backup') ?></h2>
                    <div class="alert alert-warning small">
                        <?= __('Restoring replaces all the data with what is in the file. Changes made after the backup are lost. The admins and passwords also go back to what they were, so you may need to sign in again.') ?>
                        <?= __('A copy of the data as it is now is saved on the server first.') ?>
                    </div>
                    <form method="POST" enctype="multipart/form-data"
                        onsubmit="return confirm(<?= __js('Replace all the data with this backup?') ?>)"><?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="backup_file"><?= __('Backup file (.sql made by this app)') ?></label>
                            <input type="file" name="backup" id="backup_file" class="form-control" accept=".sql" required>
                            <?php if ($maxUpload): ?>
                                <div class="form-text"><?= sprintf(__('This server accepts files up to %s.'), $size($maxUpload)) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="backup_confirm"><?= __('Type RESTORE to confirm') ?></label>
                            <input type="text" name="confirm" id="backup_confirm" class="form-control" dir="ltr"
                                pattern="RESTORE" autocomplete="off" required>
                        </div>
                        <button class="btn btn-danger" name="action" value="restore_backup">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> <?= __('Restore') ?></button>
                    </form>
                </div>
            </section>
        </div>
    </div>

    <?php if ($safetyCopies): ?>
        <section class="mt-4">
            <h2 class="h6 fw-bold"><?= __('Copies saved before a restore') ?></h2>
            <ul class="list-group">
                <?php foreach ($safetyCopies as [$name, $bytes, $time]): ?>
                    <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><bdi dir="ltr"><?= htmlspecialchars($name) ?></bdi>
                            <span class="text-muted small">· <?= $size($bytes) ?></span></span>
                        <form method="POST"><?= csrf_field() ?>
                            <input type="hidden" name="name" value="<?= htmlspecialchars($name) ?>">
                            <button class="btn btn-sm btn-outline-primary" name="action" value="download_safety_copy">
                                <i class="bi bi-download" aria-hidden="true"></i> <?= __('Download') ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="form-text"><?= __('To go back to one of these, download it and restore it above. Delete old ones from the backups folder in the hosting panel\'s file manager.') ?></p>
        </section>
    <?php endif; ?>
</div>
