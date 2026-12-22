<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!is_string($action) || !isset(DONATION_ACTIONS[$action])) {
        http_response_code(404);
        exit('Unknown action');
    }
    require_permission(DONATION_ACTIONS[$action]);
    handleDonationAction($action);
}

$_GET = array_filter($_GET, 'is_string');
$filters = donationFilters($_GET);
$rangeLabel = date_range_label($filters['date_from'], $filters['date_to']);
$filtered = (bool) array_filter($filters);
$tab = ($_GET['tab'] ?? '') === 'donors' ? 'donors' : 'donations';
$canRecord = can('record_donations');

$donationCount = countDonations($filters);
$lastPage = max(1, (int) ceil($donationCount / DONATIONS_PER_PAGE));
$page = min($lastPage, max(1, (int) ($_GET['page'] ?? 1)));
$donations = getDonations($filters, $page);
$deletedCount = $canRecord ? countDonations([], true) : 0;
$deletedDonations = $deletedCount ? getDeletedDonations() : [];
$donors = getDonors();
$supportTypes = getSupports();
$people = $canRecord ? getLinkableBeneficiaries() : [];

$oldAdd = old_input('add_donations');
$oldEdit = old_input('edit_donation');
$oldDonor = old_input('edit_donor');
$reopening = $oldAdd || $oldEdit || $oldDonor; // the errors are then shown in the form that reopens

// The fields of one donor's line. $i is the line's number in the form, or __i__ in the template.
function donationLineFields(string $form, string $i, array $old, array $types, array $people, bool $removable): void
{
    $id = fn(string $field) => "{$form}_{$field}_{$i}";
    $name = fn(string $field) => "lines[$i][$field]";
    ?>
    <div class="donation-line border rounded p-3 mb-3" data-donation-line>
        <div class="row g-2">
            <div class="col-md-5">
                <label class="form-label" for="<?= $id('donor') ?>"><?= __('Donor') ?></label>
                <input type="text" name="<?= $name('donor') ?>" id="<?= $id('donor') ?>" class="form-control" maxlength="255"
                    list="donorNames" autocomplete="off" value="<?= htmlspecialchars($old['donor'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="<?= $id('support_id') ?>"><?= __('Type') ?></label>
                <select name="<?= $name('support_id') ?>" id="<?= $id('support_id') ?>" class="form-select" required>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= $t->getId() ?>" <?= ($old['support_id'] ?? '') == $t->getId() ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t->getName() . ($t->getUnit() ? ' (' . $t->getUnit() . ')' : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="<?= $id('amount') ?>"><?= __('Amount') ?></label>
                <input type="text" name="<?= $name('amount') ?>" id="<?= $id('amount') ?>" class="form-control" inputmode="decimal"
                    value="<?= htmlspecialchars($old['amount'] ?? '') ?>" required>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="<?= $id('beneficiary_id') ?>"><?= __('For one person') ?></label>
                <select name="<?= $name('beneficiary_id') ?>" id="<?= $id('beneficiary_id') ?>" class="form-select">
                    <option value=""><?= __('No, for everyone') ?></option>
                    <?php foreach ($people as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= ($old['beneficiary_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['full_name'] . ' (#' . $p['id'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7">
                <label class="form-label" for="<?= $id('notes') ?>"><?= __('Details') ?></label>
                <input type="text" name="<?= $name('notes') ?>" id="<?= $id('notes') ?>" class="form-control"
                    maxlength="<?= DONATION_NOTES_MAX ?>" placeholder="<?= __('Optional') ?>" value="<?= htmlspecialchars($old['notes'] ?? '') ?>">
            </div>
        </div>
        <?php if ($removable): ?>
            <button type="button" class="btn btn-sm btn-link text-danger px-0 mt-2" data-remove-line>
                <i class="bi bi-x-lg" aria-hidden="true"></i> <?= __('Remove this donor') ?></button>
        <?php endif; ?>
    </div>
    <?php
}

// "Changed by admin, 05 Mar 2026" (or Deleted by): the last admin who changed the donation, and when
function changedByLine(string $what, Donation $d): void
{
    $when = $d->getUpdatedAt() !== null ? formatDateGiven($d->getUpdatedAt()) : '';
    if ($d->updated_by_name !== null) {
        echo htmlspecialchars(sprintf(__($what . ' by %s on %s'), $d->updated_by_name, $when));
    } elseif ($when !== '') {
        echo htmlspecialchars(sprintf(__($what . ' on %s'), $when));
    }
}

// The box that adds new donors, shown only after a save stopped at names not on the list
function newDonorsBox(string $form, array $names): void
{
    if (!$names) {
        return;
    }
    ?>
    <div class="form-check alert alert-warning mt-3 mb-0 ps-5">
        <input class="form-check-input" type="checkbox" name="confirm_new_donors" value="1" id="<?= $form ?>_confirm_new_donors">
        <label class="form-check-label" for="<?= $form ?>_confirm_new_donors">
            <?= __('Add these as new donors:') ?>
            <?php foreach ($names as $name): ?>
                <bdi class="fw-semibold"><?= htmlspecialchars((string) $name) ?></bdi><?= $name !== end($names) ? __(', ') : '' ?>
            <?php endforeach; ?>
        </label>
    </div>
    <?php
}
?>
<?php pageHead(__('Donations')); ?>
<body>
    <?php genNav() ?>
    <main class="container py-4">
        <div class="page-header">
            <h1><?= __('Donations') ?></h1>
            <?php if ($canRecord): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDonationsModal">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Record donations') ?></button>
            <?php endif; ?>
        </div>
        <?php if (!$reopening) show_messages(); ?>

        <datalist id="donorNames">
            <?php foreach ($donors as $d): ?>
                <option value="<?= htmlspecialchars($d->getName()) ?>"></option>
            <?php endforeach; ?>
        </datalist>

        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'donations' ? 'active' : '' ?>" data-bs-toggle="tab" href="#donationsTab" role="tab"><?= __('Donations') ?></a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'donors' ? 'active' : '' ?>" data-bs-toggle="tab" href="#donorsTab" role="tab"><?= __('Donors') ?></a>
            </li>
        </ul>

        <div class="tab-content mt-4">
            <!-- ---------------- DONATIONS ---------------- -->
            <div class="tab-pane fade <?= $tab === 'donations' ? 'show active' : '' ?>" id="donationsTab" role="tabpanel">
                <?php $balance = getDonationBalance($filters['date_from'], $filters['date_to']); ?>
                <?php if ($balance): ?>
                    <section class="card feature-card mb-4">
                        <i class="bi bi-wallet2 icon-tile icon-tile-green" aria-hidden="true"></i>
                        <div class="card-header fw-bold">
                            <?= __('Balance') ?><?php if ($rangeLabel !== ''): ?> <bdi><?= htmlspecialchars($rangeLabel) ?></bdi><?php endif; ?>
                        </div>
                        <table class="table align-middle mb-0 table-stack">
                            <thead>
                                <tr>
                                    <th><?= __('Type') ?></th>
                                    <th><?= __('Received from donors') ?></th>
                                    <th><?= __('Given to people') ?></th>
                                    <th><?= __('Left') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($balance as $row): $left = $row['received'] - $row['given']; ?>
                                    <tr>
                                        <td class="fw-semibold"><bdi><?= htmlspecialchars($row['name']) ?></bdi></td>
                                        <td data-label="<?= __('Received from donors') ?>"><bdi><?= htmlspecialchars(formatAmount($row['received'], $row['unit'])) ?></bdi></td>
                                        <td data-label="<?= __('Given to people') ?>"><bdi><?= htmlspecialchars(formatAmount($row['given'], $row['unit'])) ?></bdi></td>
                                        <td data-label="<?= __('Left') ?>" class="fw-semibold <?= $left < 0 ? 'text-danger' : 'text-success' ?>">
                                            <bdi dir="ltr"><?= htmlspecialchars(($left < 0 ? '-' : '') . formatAmount(abs($left), $row['unit'])) ?></bdi></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="card-footer small text-muted">
                            <?= __('Given to people counts support records from the date of the first donation recorded here.') ?>
                        </div>
                    </section>
                <?php endif; ?>

                <form method="GET" class="row g-2 align-items-start mb-3">
                    <div class="col-sm-4 col-lg-3">
                        <label class="form-label small" for="filter_donor"><?= __('Donor') ?></label>
                        <select name="source_id" id="filter_donor" class="form-select form-select-sm">
                            <option value=""><?= __('All') ?></option>
                            <?php foreach ($donors as $d): ?>
                                <option value="<?= $d->getId() ?>" <?= $filters['source_id'] === $d->getId() ? 'selected' : '' ?>><?= htmlspecialchars($d->getName()) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4 col-lg-3">
                        <label class="form-label small" for="filter_type"><?= __('Type') ?></label>
                        <select name="support_id" id="filter_type" class="form-select form-select-sm">
                            <option value=""><?= __('All') ?></option>
                            <?php foreach ($supportTypes as $t): ?>
                                <option value="<?= $t->getId() ?>" <?= $filters['support_id'] === $t->getId() ? 'selected' : '' ?>><?= htmlspecialchars($t->getName()) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-8 col-lg-4">
                        <?php dateRangeFields($filters['date_from'], $filters['date_to'], true); ?>
                    </div>
                    <div class="col-auto">
                        <span class="form-label small d-block" aria-hidden="true">&nbsp;</span>
                        <button class="btn btn-sm btn-primary"><?= __('Filter') ?></button>
                        <?php if ($filtered): ?>
                            <a class="btn btn-sm btn-link" href="<?= BASE_URL . DONATIONS_PATH ?>"><?= __('Clear') ?></a>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if ($donations): ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div><span class="text-muted me-1"><?= __('Total received') ?>:</span>
                            <?php showTotals(getDonationTotals($filters)); ?></div>
                        <?php exportButtons('donations'); ?>
                    </div>
                    <div class="card shadow-sm table-responsive">
                        <table class="table align-middle mb-0 table-stack">
                            <thead>
                                <tr>
                                    <th><?= __('Date') ?></th>
                                    <th><?= __('Donor') ?></th>
                                    <th><?= __('Amount') ?></th>
                                    <th><?= __('Details') ?></th>
                                    <?php if ($canRecord): ?><th><?= __('Actions') ?></th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($donations as $d): ?>
                                    <tr>
                                        <td class="text-muted text-nowrap"><?= htmlspecialchars(formatDateGiven($d->getDateReceived())) ?></td>
                                        <td data-label="<?= __('Donor') ?>" class="fw-semibold">
                                            <a href="<?= BASE_URL . DONATIONS_PATH ?>?source_id=<?= $d->getSourceId() ?>"><bdi><?= htmlspecialchars($d->donor_name) ?></bdi></a></td>
                                        <td data-label="<?= __('Amount') ?>"><bdi><?= htmlspecialchars(formatAmount($d->getAmount(), $d->support_unit)) ?></bdi>
                                            <div class="small text-muted"><?= htmlspecialchars($d->support_name) ?></div></td>
                                        <td data-label="<?= __('Details') ?>">
                                            <?php if ($d->beneficiary_name !== null): ?>
                                                <div class="small"><?= __('For') ?>:
                                                    <a href="<?= BASE_URL . beneficiaryPath($d->getBeneficiaryId()) ?>"><bdi><?= htmlspecialchars($d->beneficiary_name) ?></bdi></a></div>
                                            <?php endif; ?>
                                            <?php if ($d->getNotes() !== null): ?>
                                                <div class="small text-break"><bdi><?= nl2br(htmlspecialchars($d->getNotes())) ?></bdi></div>
                                            <?php endif; ?>
                                            <?php if ($d->created_by_name !== null): ?>
                                                <div class="small text-muted"><?= __('Recorded by') ?> <bdi><?= htmlspecialchars($d->created_by_name) ?></bdi></div>
                                            <?php endif; ?>
                                            <?php if ($d->getUpdatedAt() !== null): ?>
                                                <div class="small text-muted"><?php changedByLine('Changed', $d); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($canRecord): ?>
                                            <td>
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-bs-toggle="modal"
                                                        data-bs-target="#editDonationModal" title="<?= __('Edit') ?>" aria-label="<?= __('Edit') ?>"
                                                        data-edit-donation="<?= htmlspecialchars(json_encode([
                                                            'donation_id' => $d->getId(),
                                                            'date' => $d->getDateReceived(),
                                                            'lines[0][donor]' => $d->donor_name,
                                                            'lines[0][support_id]' => $d->getSupportId(),
                                                            'lines[0][amount]' => rtrim(rtrim(number_format($d->getAmount(), 2, '.', ''), '0'), '.'),
                                                            'lines[0][beneficiary_id]' => (string) $d->getBeneficiaryId(),
                                                            'lines[0][notes]' => (string) $d->getNotes(),
                                                        ], JSON_UNESCAPED_UNICODE)) ?>"><i class="bi bi-pencil"></i></button>
                                                    <form method="post" onsubmit="return confirm(<?= __js('Delete this donation?') ?>)"><?= csrf_field() ?>
                                                        <input type="hidden" name="donation_id" value="<?= $d->getId() ?>">
                                                        <button name="action" value="delete_donation" class="btn btn-sm btn-outline-danger icon-btn"
                                                            title="<?= __('Delete') ?>" aria-label="<?= __('Delete') ?>"><i class="bi bi-trash"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
                <?php else: ?>
                    <p class="card card-body shadow-sm text-muted"><?= $filtered ? __('No donations match these filters.') : __('No donations recorded yet.') ?></p>
                <?php endif; ?>

                <?php if ($deletedDonations): ?>
                    <details class="mt-4">
                        <summary class="fw-bold"><?= __('Deleted records') ?> (<?= $deletedCount ?>)</summary>
                        <?php if ($deletedCount > count($deletedDonations)): ?>
                            <p class="small text-muted mt-2 mb-0"><?= sprintf(__('Showing the %d most recently deleted.'), count($deletedDonations)) ?></p>
                        <?php endif; ?>
                        <ul class="list-group mt-2">
                            <?php foreach ($deletedDonations as $d): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <bdi class="text-muted"><?= htmlspecialchars($d->donor_name . ', ' . formatAmount($d->getAmount(), $d->support_unit)
                                            . ' ' . $d->support_name . ', ' . $d->getDateReceived()) ?></bdi>
                                        <div class="small text-muted"><?php changedByLine('Deleted', $d); ?></div>
                                    </div>
                                    <form method="POST"><?= csrf_field() ?>
                                        <input type="hidden" name="donation_id" value="<?= $d->getId() ?>">
                                        <button class="btn btn-sm btn-outline-primary" name="action" value="restore_donation"><?= __('Restore') ?></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endif; ?>
            </div>

            <!-- ---------------- DONORS ---------------- -->
            <div class="tab-pane fade <?= $tab === 'donors' ? 'show active' : '' ?>" id="donorsTab" role="tabpanel">
                <?php if (!$donors): ?>
                    <p class="card card-body shadow-sm text-muted"><?= __('No donors yet. A donor is added the first time you record a donation from them.') ?></p>
                <?php else: ?>
                    <div class="card shadow-sm table-responsive">
                        <table class="table align-middle mb-0 table-stack">
                            <thead>
                                <tr>
                                    <th><?= __('Donor') ?></th>
                                    <th><?= __('Phone') ?></th>
                                    <th><?= __('Total received') ?></th>
                                    <th><?= __('Given to people') ?></th>
                                    <th><?= __('Last donation') ?></th>
                                    <?php if ($canRecord): ?><th><?= __('Actions') ?></th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($donors as $d): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <a href="<?= BASE_URL . DONATIONS_PATH ?>?source_id=<?= $d->getId() ?>"><bdi><?= htmlspecialchars($d->getName()) ?></bdi></a>
                                            <?php if ($d->getNotes() !== null): ?>
                                                <div class="small text-muted fw-normal text-break"><bdi><?= htmlspecialchars($d->getNotes()) ?></bdi></div>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="<?= __('Phone') ?>"><bdi dir="ltr"><?= htmlspecialchars($d->getPhone() ?? '-') ?></bdi></td>
                                        <?php foreach ([getDonationTotals(['source_id' => $d->getId()]), getSupportTotals(['source_id' => $d->getId()])] as $c => $totals): ?>
                                            <td data-label="<?= __($c === 0 ? 'Total received' : 'Given to people') ?>">
                                                <?php $totals ? showTotals($totals) : print('<span class="text-muted">-</span>'); ?></td>
                                        <?php endforeach; ?>
                                        <td data-label="<?= __('Last donation') ?>" class="text-muted">
                                            <?= $d->last_donation ? htmlspecialchars(formatDateGiven($d->last_donation)) : '-' ?></td>
                                        <?php if ($canRecord): ?>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-bs-toggle="modal"
                                                    data-bs-target="#editDonor<?= $d->getId() ?>" title="<?= __('Edit') ?>" aria-label="<?= __('Edit') ?>">
                                                    <i class="bi bi-pencil"></i></button>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="small text-muted mt-2"><?= __('Given to people is the support records that name this donor as their source.') ?></p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php if ($canRecord): ?>
        <!-- Several donors at once: one line each -->
        <div class="modal fade" id="addDonationsModal" tabindex="-1" aria-hidden="true" aria-labelledby="addDonationsTitle" <?= $oldAdd ? 'data-reopen' : '' ?>>
            <div class="modal-dialog modal-lg">
                <form class="modal-content" method="POST"><?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title" id="addDonationsTitle"><?= __('Record donations') ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                    </div>
                    <div class="modal-body">
                        <?php if ($oldAdd) show_messages(); ?>
                        <div class="mb-3 col-sm-5">
                            <label class="form-label" for="add_date"><?= __('Date received') ?></label>
                            <input type="date" name="date" id="add_date" class="form-control"
                                value="<?= htmlspecialchars(($oldAdd['date'] ?? '') ?: date('Y-m-d')) ?>" required>
                        </div>
                        <p class="form-text"><?= __('One line per donor. Pick a name from the suggestions; a new name is added as a donor once you confirm it.') ?></p>
                        <div data-donation-lines>
                            <?php foreach (($oldAdd['lines'] ?? [[]]) as $i => $line): ?>
                                <?php donationLineFields('add', (string) $i, $line, $supportTypes, $people, $i > 0); ?>
                            <?php endforeach; ?>
                        </div>
                        <template data-line-template>
                            <?php donationLineFields('add', '__i__', [], $supportTypes, $people, true); ?>
                        </template>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-add-line>
                            <i class="bi bi-plus" aria-hidden="true"></i> <?= __('Add another donor') ?></button>
                        <?php newDonorsBox('add', $oldAdd['new_donors'] ?? []); ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                        <button type="submit" name="action" value="add_donations" class="btn btn-primary"><?= __('Save') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Filled in by Assets/js/donations.js when an edit button is clicked -->
        <div class="modal fade" id="editDonationModal" tabindex="-1" aria-hidden="true" aria-labelledby="editDonationTitle" <?= $oldEdit ? 'data-reopen' : '' ?>>
            <div class="modal-dialog modal-lg">
                <form class="modal-content" method="POST"><?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title" id="editDonationTitle"><?= __('Edit donation') ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                    </div>
                    <div class="modal-body">
                        <?php if ($oldEdit) show_messages(); ?>
                        <input type="hidden" name="donation_id" value="<?= (int) ($oldEdit['donation_id'] ?? 0) ?>">
                        <div class="mb-3 col-sm-5">
                            <label class="form-label" for="edit_date"><?= __('Date received') ?></label>
                            <input type="date" name="date" id="edit_date" class="form-control"
                                value="<?= htmlspecialchars($oldEdit['date'] ?? '') ?>" required>
                        </div>
                        <?php donationLineFields('edit', '0', $oldEdit['lines'][0] ?? [], $supportTypes, $people, false); ?>
                        <?php newDonorsBox('edit', $oldEdit['new_donors'] ?? []); ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                        <button type="submit" name="action" value="update_donation" class="btn btn-primary"><?= __('Save changes') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <?php foreach ($donors as $d): $old = (int) ($oldDonor['donor_id'] ?? 0) === $d->getId() ? $oldDonor : []; ?>
            <div class="modal fade" id="editDonor<?= $d->getId() ?>" tabindex="-1" aria-hidden="true"
                aria-labelledby="editDonorTitle<?= $d->getId() ?>" <?= $old ? 'data-reopen' : '' ?>>
                <div class="modal-dialog">
                    <form class="modal-content" method="POST"><?= csrf_field() ?>
                        <div class="modal-header">
                            <h5 class="modal-title" id="editDonorTitle<?= $d->getId() ?>"><?= __('Edit donor') ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Cancel') ?>"></button>
                        </div>
                        <div class="modal-body">
                            <?php if ($old) show_messages(); ?>
                            <input type="hidden" name="donor_id" value="<?= $d->getId() ?>">
                            <div class="mb-3">
                                <label class="form-label" for="donor_name<?= $d->getId() ?>"><?= __('Name') ?></label>
                                <input type="text" name="donor_name" id="donor_name<?= $d->getId() ?>" maxlength="255" class="form-control"
                                    value="<?= htmlspecialchars($old['donor_name'] ?? $d->getName()) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="phone<?= $d->getId() ?>"><?= __('Phone') ?></label>
                                <?php phoneFields($old, $d->getPhone() ?? '', 'phone' . $d->getId()); ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="donor_notes<?= $d->getId() ?>"><?= __('Notes') ?></label>
                                <textarea name="donor_notes" id="donor_notes<?= $d->getId() ?>" class="form-control" rows="2"
                                    maxlength="<?= DONATION_NOTES_MAX ?>"><?= htmlspecialchars($old['donor_notes'] ?? $d->getNotes() ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= __('Cancel') ?></button>
                            <button type="submit" name="action" value="update_donor" class="btn btn-primary"><?= __('Save changes') ?></button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php pageScripts(); ?>
    <script src="<?= asset('Assets/js/donations.js') ?>"></script>
</body>

</html>
