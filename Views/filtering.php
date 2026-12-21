<?php
// Every filter is a single value; ignore lists such as ?search[]=x
$_GET = array_filter($_GET, 'is_string');

// With no filters chosen, everyone is listed. A value that isn't valid (an id that isn't a
// positive number, a year outside 1900-2100) is ignored instead of matching nobody.
$positiveId = fn($v) => ctype_digit((string) $v) && (int) $v > 0 ? (int) $v : null;
$filters = [
    'reason_id' => $positiveId($_GET['reason_id'] ?? ''),
    'support_id' => $positiveId($_GET['support_id'] ?? ''),
    'source_id' => $positiveId($_GET['source_id'] ?? ''),
    'search' => trim($_GET['search'] ?? '') ?: null,
    'has_child' => !empty($_GET['has_child']) ? 1 : null,
    'year' => filterYear(['year' => $_GET['date'] ?? '']) ?: null,
];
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
                <div class="card shadow-sm collapse d-md-block mt-2 mt-md-0" id="filters">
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

                            <!-- Date range -->


                            <div class="mb-3">
                                <label class="form-label" for="year"><?= __('Year') ?></label>
                                <input type="number" name="date" id="year" class="form-control" min="1900" max="2100"
                                    placeholder="<?= __('All years') ?>"
                                    value="<?= htmlspecialchars($_GET['date'] ?? '') ?>">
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
                <p class="text-muted mb-2"><?= __('People listed') ?>: <strong><?= count($beneficiaries) ?></strong></p>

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
                                    // Totals for the chosen type, source and year, like the filter itself
                                    $totals = getSupportTotals([
                                        'beneficiary_id' => $b->getId(),
                                        'support_id' => $filters['support_id'],
                                        'source_id' => $filters['source_id'],
                                        'year' => filterYear($filters),
                                    ]); ?>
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