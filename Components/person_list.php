<?php
// Grid of person cards, for the dashboard and the live search results.
// The whole card can be clicked, but only the name is a link, so keyboards and screen readers work too.
// The soft colour of a card follows the person's reason, so people with the same reason look alike.
const PERSON_CARD_COLORS = ['orange', 'green', 'violet', 'blue', 'pink', 'yellow'];

function personList(array $beneficiaries): void
{
    $lastSupport = lastSupportDates(array_map(fn(Beneficiary $b) => (int) $b->getId(), $beneficiaries));
    $canMessage = can('send_messages');
    ?>
    <ul class="person-grid list-unstyled">
        <?php foreach ($beneficiaries as $b):
            $children = childrenNames($b->getId());
            $given = $lastSupport[$b->getId()] ?? null;
            $color = PERSON_CARD_COLORS[((int) $b->getReasonId()) % count(PERSON_CARD_COLORS)];
            $whatsapp = $canMessage && $b->getPhone() ? whatsapp_number($b->getPhone()) : null;
            $link = BASE_URL . beneficiaryPath($b->getId()); ?>
            <li class="person-card">
                <div class="person-card-panel person-card-<?= $color ?>">
                    <span class="person-card-date">
                        <?php if ($given): ?>
                            <span class="visually-hidden"><?= __('Last support') ?>:</span>
                            <?= htmlspecialchars(formatDateGiven($given)) ?>
                        <?php else: ?>
                            <?= __('not given any') ?>
                        <?php endif; ?>
                    </span>
                    <h2 class="person-card-name">
                        <a href="<?= $link ?>" class="stretched-link"><bdi><?= htmlspecialchars($b->getFullName()) ?></bdi></a>
                    </h2>
                    <div class="person-card-tags">
                        <span class="chip"><?= htmlspecialchars(reasonName($b->getReasonId()) ?? '-') ?></span>
                        <?php foreach ($children as $child): ?>
                            <span class="chip"><i class="bi bi-person-heart" aria-hidden="true"></i>
                                <span class="visually-hidden"><?= __('child name') ?>:</span>
                                <bdi><?= htmlspecialchars($child) ?></bdi></span>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($b->getNotes()): ?>
                        <p class="person-card-notes"><bdi><?= htmlspecialchars($b->getNotes()) ?></bdi></p>
                    <?php endif; ?>
                </div>
                <div class="person-card-foot">
                    <div class="person-card-phone">
                        <?php if ($b->getPhone()): ?>
                            <i class="bi bi-telephone" aria-hidden="true"></i>
                            <bdi dir="ltr"><?= htmlspecialchars($b->getPhone()) ?></bdi>
                        <?php endif; ?>
                    </div>
                    <?php if ($whatsapp): ?>
                        <a href="https://wa.me/<?= $whatsapp ?>" target="_blank" rel="noopener" class="btn-dark-pill">
                            <i class="bi bi-whatsapp" aria-hidden="true"></i> <?= __('Message now') ?></a>
                    <?php else: ?>
                        <a href="<?= $link ?>" class="btn-dark-pill" tabindex="-1" aria-hidden="true"><?= __('Details') ?></a>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
}
