<?php $archived = getArchivedBeneficiaries(); ?>
<?php pageHead(__('Archive')); ?>
<body>
    <?php genNav() ?>
    <main class="container py-4">
        <div class="page-header">
            <h1><?= __('Archived people') ?></h1>
        </div>
        <?php show_messages(); ?>
        <?php if (!$archived): ?>
            <p class="text-muted"><?= __('The archive is empty.') ?></p>
        <?php else: ?>
            <div class="card shadow-sm table-responsive">
            <table class="table align-middle mb-0 table-stack">
                <thead>
                    <tr>
                        <th><?= __('Full Name') ?></th>
                        <th><?= __('Phone') ?></th>
                        <th><?= __('Total given') ?></th>
                        <th><?= __('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($archived as $b): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL . beneficiaryPath($b->getId()) ?>"><?= htmlspecialchars($b->getFullName()) ?></a>
                            </td>
                            <td data-label="<?= __('Phone') ?>"><bdi dir="ltr"><?= htmlspecialchars($b->getPhone() ?? '-') ?></bdi></td>
                            <td data-label="<?= __('Total given') ?>"><?php showTotals(getSupportTotals(['beneficiary_id' => $b->getId()])); ?></td>
                            <td>
                                <form method="POST" action="<?= BASE_URL . beneficiaryPath($b->getId()) ?>"><?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-primary" name="action" value="restore_beneficiary">
                                        <?= __('Restore') ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </main>
    <?php pageScripts(); ?>
</body>

</html>
