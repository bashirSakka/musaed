<?php
// Every filter is a single value; ignore lists such as ?search[]=x
$_GET = array_filter($_GET, 'is_string');
$filters = reportFilters($_GET);
$beneficiaries = getFilteredBeneficiaries($filters);
$filtered = (bool) array_filter($filters);
?>
<?php pageHead(__('Reports')); ?>
<body>
    <?php genNav() ?>
    <main class="container py-4">
        <div class="page-header">
            <h1><?= __('Reports') ?></h1>
        </div>
        <div class="row">

            <div class="col-lg-3 col-md-4 mb-3">
                <button type="button" class="btn btn-outline-primary w-100 d-md-none" data-bs-toggle="collapse"
                    data-bs-target="#filters" aria-controls="filters" aria-expanded="false">
                    <i class="bi bi-funnel<?= $filtered ? '-fill' : '' ?>" aria-hidden="true"></i> <?= __('Filters') ?>
                </button>
                <div class="card feature-card collapse d-md-block" id="filters">
                    <i class="bi bi-funnel icon-tile icon-tile-violet" aria-hidden="true"></i>
                    <h2 class="card-header h6 fw-bold mb-0"><?= __('Filters') ?></h2>
                    <div class="card-body">
                        <form method="GET">

                            <!-- Reason -->
                            <div class="mb-3">
                                <label class="form-label" for="reason_id"><?= __('Reason') ?></label>
                                <select name="reason_id" id="reason_id" class="form-select">
                                    <option value=""><?= __('All') ?></option>
                                    <?php $reasons = getAllReasons();
                                    foreach ($reasons as $r): ?>
                                        <option value="<?= $r->getId() ?>" <?= ($_GET['reason_id'] ?? '') == $r->getId() ? 'selected' : '' ?>><?= htmlspecialchars($r->getName()) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>

                            <!-- Support Type -->
                            <div class="mb-3">
                                <label class="form-label" for="support_id"><?= __('Support Type') ?></label>
                                <select name="support_id" id="support_id" class="form-select">
                                    <option value=""><?= __('All') ?></option>
                                    <?php $supports = getSupports();
                                    foreach ($supports as $s): ?>
                                        <option value="<?= $s->getId() ?>" <?= ($_GET['support_id'] ?? '') == $s->getId() ? 'selected' : '' ?>><?= htmlspecialchars($s->getName()) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>

                            <!-- Source -->
                            <div class="mb-3">
                                <label class="form-label" for="source_id"><?= __('Source') ?></label>
                                <select name="source_id" id="source_id" class="form-select">
                                    <option value=""><?= __('All') ?></option>
                                    <?php foreach (getSources() as $s): ?>
                                        <option value="<?= $s->getId() ?>" <?= ($_GET['source_id'] ?? '') == $s->getId() ? 'selected' : '' ?>><?= htmlspecialchars($s->getName()) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <!-- child  -->
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="has_child" id="has_child" value="1"
                                    <?= !empty($_GET['has_child']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="has_child">
                                    <?= __('Only parents with child in kottab') ?>
                                </label>
                            </div>

                            <div class="mb-3">
                                <?php dateRangeFields($filters['date_from'], $filters['date_to']); ?>
                            </div>

                            <button class="btn btn-primary w-100">
                                <?= __('Apply Filters') ?>
                            </button>
                            <?php if ($filtered): ?>
                                <a class="btn btn-link w-100 mt-1" href="<?= BASE_URL ?>/filtering"><?= __('Clear filters') ?></a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-9 col-md-8">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <p class="text-muted mb-0"><?= __('People listed') ?>: <strong><?= count($beneficiaries) ?></strong>
                        <?php if ($label = date_range_label($filters['date_from'], $filters['date_to'])): ?>
                            · <?= __('Support given') ?> <bdi><?= htmlspecialchars($label) ?></bdi>
                        <?php endif; ?></p>
                    <?php if ($beneficiaries) exportButtons('beneficiaries'); ?>
                </div>

                <?php if (!$beneficiaries): ?>
                    <p class="card card-body shadow-sm text-center text-muted"><?= __('No beneficiaries found') ?></p>
                <?php else: ?>
                    <?php // Ticked people go to the message page. GET, so the read-only demo can use it too.
                    $canSend = can('send_messages'); ?>
                    <?php if ($canSend): ?>
                    <form method="GET" action="<?= BASE_URL ?>/message" id="messageForm">
                        <input type="hidden" name="from" value="<?= htmlspecialchars(http_build_query(array_filter($_GET, 'is_string'))) ?>">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <div class="form-check mb-0 me-2">
                                <input class="form-check-input" type="checkbox" id="selectAll" data-select-all>
                                <label class="form-check-label" for="selectAll"><?= __('Select everyone listed') ?></label>
                            </div>
                            <button type="submit" class="btn btn-success" data-message-button disabled>
                                <i class="bi bi-whatsapp" aria-hidden="true"></i> <?= __('Message selected') ?>
                                (<span data-message-count>0</span>)
                            </button>
                            <span class="text-muted small"><?= __('Tick people to message them on WhatsApp') ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="card shadow-sm">
                        <table class="table table-hover align-middle mb-0 table-stack">
                            <thead class="table-light">
                                <tr>
                                    <?php if ($canSend): ?><th style="width: 1%"><span class="visually-hidden"><?= __('Select') ?></span></th><?php endif; ?>
                                    <th><?= __('Full Name') ?></th>
                                    <th><?= __('Phone') ?></th>
                                    <th><?= __('Reason') ?></th>
                                    <th><?= __('Child In Kottab') ?></th>
                                    <th><?= __('Total given') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($beneficiaries as $b):
                                    $children = childrenNames($b->getId());
                                    $reason = reasonName($b->getReasonId());
                                    // Totals for the chosen type, source and dates, like the filter itself
                                    $totals = getSupportTotals(reportTotalsFilters($filters, $b->getId())); ?>
                                    <?php // A mouse can click the whole row (see index.js); the name is the real link ?>
                                    <tr data-row-link>
                                        <?php if ($canSend): ?>
                                        <td class="text-center select-cell">
                                            <?php $canMessage = $b->getPhone() && whatsapp_number($b->getPhone()); ?>
                                            <input class="form-check-input" type="checkbox" name="ids[]" value="<?= $b->getId() ?>"
                                                data-select-one <?= $canMessage ? '' : 'disabled' ?>
                                                title="<?= $canMessage ? '' : __('No WhatsApp number with a country code') ?>"
                                                aria-label="<?= htmlspecialchars(sprintf(__('Select %s'), $b->getFullName())) ?>">
                                        </td>
                                        <?php endif; ?>
                                        <td><a class="fw-semibold text-reset text-decoration-none"
                                                href="<?= BASE_URL . beneficiaryPath($b->getId()) ?>"><bdi><?= htmlspecialchars($b->getFullName()) ?></bdi></a></td>
                                        <td class="text-muted text-nowrap" data-label="<?= __('Phone') ?>"><?php if ($b->getPhone()): ?><bdi dir="ltr"><?= htmlspecialchars($b->getPhone()) ?></bdi><?php endif; ?></td>
                                        <td data-label="<?= __('Reason') ?>"><?php if ($reason): ?><span class="tag"><?= htmlspecialchars($reason) ?></span><?php endif; ?></td>
                                        <td class="text-muted" data-label="<?= __('Child In Kottab') ?>"><?= htmlspecialchars(implode(' - ', $children)) ?></td>
                                        <td data-label="<?= __('Total given') ?>"><?php if ($totals) { showTotals($totals); } else { ?><span class="text-muted"><?= __('not given any') ?></span><?php } ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($canSend): ?></form><?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <?php pageScripts(); ?>
</body>

</html>