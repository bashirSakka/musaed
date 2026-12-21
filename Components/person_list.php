<?php
// Compact list of people, for the dashboard and the live search results.
// The whole row can be clicked, but only the name is a link, so keyboards and screen readers work too.
function personList(array $beneficiaries): void
{
    $lastSupport = lastSupportDates(array_map(fn(Beneficiary $b) => (int) $b->getId(), $beneficiaries));
    ?>
    <ul class="list-group shadow-sm">
        <?php foreach ($beneficiaries as $b):
            $children = childrenNames($b->getId());
            $given = $lastSupport[$b->getId()] ?? null; ?>
            <li class="list-group-item list-group-item-action person-row">
                <div class="person-main">
                    <a href="<?= BASE_URL . beneficiaryPath($b->getId()) ?>"
                        class="stretched-link fw-bold"><bdi><?= htmlspecialchars($b->getFullName()) ?></bdi></a>
                    <span class="tag"><?= htmlspecialchars(reasonName($b->getReasonId()) ?? '-') ?></span>
                    <?php if ($children): ?>
                        <div class="small text-muted"><?= __('child name') ?>:
                            <bdi><?= htmlspecialchars(implode(' - ', $children)) ?></bdi></div>
                    <?php endif; ?>
                    <?php if ($b->getNotes()): ?>
                        <div class="small text-muted text-truncate"><bdi><?= htmlspecialchars($b->getNotes()) ?></bdi></div>
                    <?php endif; ?>
                </div>
                <div class="person-side small">
                    <?php if ($b->getPhone()): ?>
                        <div><i class="bi bi-telephone me-1" aria-hidden="true"></i><bdi dir="ltr"><?= htmlspecialchars($b->getPhone()) ?></bdi></div>
                    <?php endif; ?>
                    <div class="text-muted">
                        <?= $given ? __('Last support') . ': ' . htmlspecialchars(formatDateGiven($given)) : __('not given any') ?>
                    </div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
}
