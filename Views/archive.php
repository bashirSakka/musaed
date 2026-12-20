<?php $archived = getArchivedBeneficiaries(); ?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= __('Archive') ?> · <?= APP_NAME ?></title>
    <link href="node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="node_modules/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet">
</head>

<body>
    <?php genNav() ?>
    <div class="container mt-4">
        <h2><?= __('Archived people') ?></h2>
        <?php show_messages(); ?>
        <?php if (!$archived): ?>
            <p class="text-muted"><?= __('The archive is empty.') ?></p>
        <?php else: ?>
            <table class="table align-middle">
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
                            <td><?= htmlspecialchars($b->getPhone() ?? '-') ?></td>
                            <td><?php showTotals(getSupportTotals(['beneficiary_id' => $b->getId()])); ?></td>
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
        <?php endif; ?>
    </div>
</body>

</html>
