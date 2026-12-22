<?php
// Form fields used on more than one page. $old is what was typed, if the form was just rejected.

// Shown only once a name turned out to be taken: confirms that it belongs to someone else.
function confirmNameBox(array $old, int $exceptId = 0): void
{
    $name = trim($old['full_name'] ?? '');
    if ($name === '' || !value_taken('beneficiaries', 'full_name', $name, $exceptId)) {
        return;
    }
    ?>
    <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" name="confirm_name" value="1" id="confirm_name"
            <?= !empty($old['confirm_name']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="confirm_name"><?= __('This is a different person with the same name') ?></label>
    </div>
    <?php
}

// Country code and number, used by the add and edit forms. $saved is the number in the database, if any.
// $id tells apart several of these on one page.
function phoneFields(array $old, string $saved = '', string $id = 'phone'): void
{
    [$code, $number] = $saved !== '' ? phone_parts($saved) : [default_country_code(), ''];
    if (isset($old['phone'])) { // show again what was typed
        [$code, $number] = [$old['phone_code'] ?? '', $old['phone']];
    }
    ?>
    <div class="phone-fields" dir="ltr">
        <select name="phone_code" class="form-select" aria-label="<?= __('Country code') ?>">
            <option value=""><?= __('No code') ?></option>
            <?php foreach (COUNTRY_CODES as $value => [$ar, $en]): ?>
                <option value="<?= $value ?>" <?= (string) $value === $code ? 'selected' : '' ?>>+<?= $value ?> <?= $GLOBALS['lang'] === 'ar' ? $ar : $en ?></option>
            <?php endforeach; ?>
        </select>
        <input type="tel" name="phone" id="<?= $id ?>" maxlength="50" class="form-control"
            value="<?= htmlspecialchars($number) ?>" placeholder="<?= __('Optional') ?>" aria-describedby="<?= $id ?>_help">
    </div>
    <div class="form-text" id="<?= $id ?>_help"><?= __('WhatsApp needs the country code. If yours is not in the list, type the number starting with +.') ?></div>
    <?php
}

// Pick the child's own record, or type a name when there is none
function childFields(array $old = [], int $parentId = 0): void
{
    ?>
    <label class="form-label fw-semibold" for="child_id"><?= __("Child's own record") ?></label>
    <select name="child_id" id="child_id" class="form-select mb-2">
        <option value=""><?= __('No record, type the name below') ?></option>
        <?php foreach (getLinkableBeneficiaries($parentId) as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= ($old['child_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($b['full_name'] . ' (#' . $b['id'] . ($b['phone'] ? ', ' . $b['phone'] : '') . ')') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label class="form-label fw-semibold" for="son_name_input"><?= __('Son Name') ?></label>
    <input type="text" name="son_name" id="son_name_input" maxlength="255" class="form-control"
        value="<?= htmlspecialchars($old['son_name'] ?? '') ?>" placeholder="<?= __('Enter full name') ?>">
    <?php
}

// The add and edit support forms share these fields. Both are on one page, so $form keeps the ids apart.
// Each type carries its default amount, which Assets/js/index.js puts in the amount box when the type is chosen.
function supportFields(string $form, array $old = []): void
{
    $types = getSupports();
    if (!isset($old['amount']) && $form === 'add' && $types) {
        $old['amount'] = $types[0]->getDefaultAmount(); // the first type is the one selected
    }
    ?>
    <div class="mb-3">
        <label class="form-label" for="<?= $form ?>_support"><?= __('Type') ?></label>
        <select name="support_id" id="<?= $form ?>_support" class="form-select" required data-amount-box="<?= $form ?>_amount">
            <?php foreach ($types as $t): ?>
                <option value="<?= $t->getId() ?>" data-default-amount="<?= htmlspecialchars($t->getDefaultAmount()) ?>"
                    <?= ($old['support_id'] ?? '') == $t->getId() ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t->getName() . ($t->getUnit() ? ' (' . $t->getUnit() . ')' : '')
                        . ($t->getStock() !== null ? ' - ' . sprintf(__('%s left'), formatAmount($t->getStock(), $t->getUnit())) : '')) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="<?= $form ?>_source"><?= __('Source') ?></label>
        <select name="source_id" id="<?= $form ?>_source" class="form-select">
            <option value=""><?= __('Not specified') ?></option>
            <?php foreach (getSources() as $s): ?>
                <option value="<?= $s->getId() ?>" <?= ($old['source_id'] ?? '') == $s->getId() ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s->getName()) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="form-text"><?= __('Who the support came from. Sources are added in Settings.') ?></div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="<?= $form ?>_date"><?= __('Date') ?></label>
        <input type="date" name="date" id="<?= $form ?>_date" class="form-control"
            value="<?= htmlspecialchars($old['date'] ?? date('Y-m-d')) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="<?= $form ?>_amount"><?= __('Amount') ?></label>
        <input type="text" name="amount" id="<?= $form ?>_amount" class="form-control" inputmode="decimal"
            value="<?= htmlspecialchars($old['amount'] ?? '') ?>" required>
    </div>
    <?php
}

// From and To date fields for a GET filter form, with quick links (this month, last year ...).
// The links keep the page's other filters. $small: the compact look of the donations filters.
function dateRangeFields(?string $from, ?string $to, bool $small = false): void
{
    $size = $small ? ' form-control-sm' : '';
    $label = $small ? 'form-label small' : 'form-label fs-6';
    $query = array_filter($_GET, 'is_string');
    unset($query['page'], $query['date'], $query['year'], $query['lang']);
    ?>
    <fieldset class="date-range">
        <legend class="<?= $small ? 'visually-hidden' : $label . ' mb-1' ?>"><?= __('Dates') ?></legend>
        <div class="d-flex gap-2 <?= $small ? '' : 'flex-column' ?>">
            <div class="flex-fill min-w-0">
                <label class="<?= $small ? $label : 'small text-muted' ?>" for="filter_from"><?= __('From') ?></label>
                <input type="date" name="from" id="filter_from" class="form-control<?= $size ?>" min="1900-01-01" max="2100-12-31"
                    value="<?= htmlspecialchars($from ?? '') ?>" title="<?= __('From') ?>">
            </div>
            <div class="flex-fill min-w-0">
                <label class="<?= $small ? $label : 'small text-muted' ?>" for="filter_to"><?= __('To') ?></label>
                <input type="date" name="to" id="filter_to" class="form-control<?= $size ?>" min="1900-01-01" max="2100-12-31"
                    value="<?= htmlspecialchars($to ?? '') ?>" title="<?= __('To') ?>">
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1 mt-1 small">
            <?php foreach (date_range_presets() as $name => [$f, $t]): ?>
                <a class="badge rounded-pill <?= $f === $from && $t === $to ? 'text-bg-primary' : 'text-bg-light border' ?> text-decoration-none"
                    href="?<?= htmlspecialchars(http_build_query(['from' => $f, 'to' => $t] + $query)) ?>"><?= __($name) ?></a>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <?php
}

// Download buttons for what a page lists: CSV, Excel and a printable page (saved as PDF from the print window).
// $report is a key of EXPORT_REPORTS; the page's filters go along in the link.
function exportButtons(string $report): void
{
    $query = array_filter($_GET, 'is_string');
    unset($query['page'], $query['tab'], $query['lang']);
    $link = fn(string $format) => htmlspecialchars(BASE_URL . '/export?' . http_build_query(['report' => $report, 'format' => $format] + $query));
    ?>
    <div class="btn-group btn-group-sm" role="group" aria-label="<?= __('Download') ?>">
        <a class="btn btn-outline-secondary" href="<?= $link('csv') ?>"><i class="bi bi-filetype-csv" aria-hidden="true"></i> CSV</a>
        <a class="btn btn-outline-secondary" href="<?= $link('xlsx') ?>"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel</a>
        <a class="btn btn-outline-secondary" href="<?= $link('print') ?>" target="_blank" rel="noopener"
            title="<?= __('Opens a page to print or save as PDF') ?>"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF</a>
    </div>
    <?php
}
