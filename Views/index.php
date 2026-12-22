<?php
$lastPage = max(1, (int) totalPages());
$page = min($lastPage, max(1, (int) ($_GET['page'] ?? 1)));
$beneficiaries = getBeneficiaries($page);
?>
<?php pageHead(__('Beneficiaries')); ?>
<body>
    <?php genNav() ?>

    <main class="container py-4">
        <div class="page-header">
            <h1><?= __('Beneficiaries') ?></h1>
            <?php if (can('edit_people')): ?>
                <a href="<?= BASE_URL ?>/add_beneficiary" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Add Beneficiary') ?>
                </a>
            <?php endif; ?>
        </div>

        <form class="mb-3" role="search">
            <input type="search" class="form-control form-control-lg" id="searchInput" autocomplete="off"
                placeholder="<?= __('Search by name or phone') ?>" aria-label="<?= __('Search by name or phone') ?>">
        </form>

        <!-- Live search results; they replace everything in #defaultResults -->
        <div id="searchResults" aria-live="polite"
            data-error="<?= htmlspecialchars(__('Search failed. Check your connection and try again.')) ?>"
            data-expired="<?= htmlspecialchars(__('Session expired, please try again')) ?>"
            data-login="<?= htmlspecialchars(__('Login')) ?>"></div>

        <div id="defaultResults">
            <div class="card shadow-sm mb-3">
                <div class="card-body py-3">
                    <dl class="stats">
                        <div>
                            <dt><i class="bi bi-people icon-tile" aria-hidden="true"></i><?= __('Total Beneficiaries') ?></dt>
                            <dd><?= getBeneficiariesCount() ?></dd>
                        </div>
                        <div>
                            <dt><i class="bi bi-box2-heart icon-tile icon-tile-green" aria-hidden="true"></i><?= __('Supports Given') ?></dt>
                            <dd><?= countGivenSupports() ?></dd>
                        </div>
                        <div>
                            <dt><i class="bi bi-tags icon-tile icon-tile-violet" aria-hidden="true"></i><?= __('Support Types') ?></dt>
                            <dd><?= count(getSupports()) ?></dd>
                        </div>
                    </dl>
                    <hr class="my-2">
                    <div class="d-flex flex-wrap column-gap-4 row-gap-1">
                        <?php foreach ([
                            'Given this month' => ['year' => date('Y'), 'month' => date('n')],
                            'Given this year' => ['year' => date('Y')],
                        ] as $label => $period): ?>
                            <div>
                                <span class="text-muted small me-1"><?= __($label) ?>:</span>
                                <?php $totals = getSupportTotals($period); ?>
                                <?php if ($totals) { showTotals($totals); } else { echo '-'; } ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php if ($beneficiaries): ?>
                <?php personList($beneficiaries); ?>
            <?php else: ?>
                <p class="text-muted"><?= __('No beneficiaries found') ?></p>
            <?php endif; ?>

            <?php if ($lastPage > 1): ?>
                <nav class="mt-3 d-flex justify-content-center align-items-center gap-3" aria-label="<?= __('Pages') ?>">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-outline-primary" rel="prev"
                            href="<?= htmlspecialchars(queryWithPage($page - 1)) ?>"><?= __('previous') ?></a>
                    <?php endif; ?>
                    <span class="text-muted"><?= sprintf(__('Page %d of %d'), $page, $lastPage) ?></span>
                    <?php if ($page < $lastPage): ?>
                        <a class="btn btn-outline-primary" rel="next"
                            href="<?= htmlspecialchars(queryWithPage($page + 1)) ?>"><?= __('next') ?></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </main>

    <?php pageScripts(); ?>
</body>

</html>
