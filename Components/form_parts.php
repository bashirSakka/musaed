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
function supportFields(string $form, array $old = []): void
{
    ?>
    <div class="mb-3">
        <label class="form-label" for="<?= $form ?>_support"><?= __('Type') ?></label>
        <select name="support_id" id="<?= $form ?>_support" class="form-select" required>
            <?php foreach (getSupports() as $t): ?>
                <option value="<?= $t->getId() ?>" <?= ($old['support_id'] ?? '') == $t->getId() ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t->getName() . ($t->getUnit() ? ' (' . $t->getUnit() . ')' : '')) ?>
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
