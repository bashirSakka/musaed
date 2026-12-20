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

// The add and edit support forms share these fields
function supportFields(array $old = []): void
{
    ?>
    <div class="mb-3">
        <label class="form-label"><?= __('Type') ?></label>
        <select name="support_id" class="form-select" required>
            <?php foreach (getSupports() as $t): ?>
                <option value="<?= $t->getId() ?>" <?= ($old['support_id'] ?? '') == $t->getId() ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t->getName() . ($t->getUnit() ? ' (' . $t->getUnit() . ')' : '')) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label"><?= __('Date') ?></label>
        <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($old['date'] ?? '') ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label"><?= __('Amount') ?></label>
        <input type="text" name="amount" class="form-control" inputmode="decimal"
            value="<?= htmlspecialchars($old['amount'] ?? '') ?>" required>
    </div>
    <?php
}
