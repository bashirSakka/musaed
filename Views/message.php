<?php
// Write one message and send it to the people ticked on the reports page.
// Messages are sent only through wa.me links: WhatsApp opens with the text typed in, and the user
// presses send. Nothing is sent from the server. The links are made in index.js.
$recipients = getMessageRecipients(messageIds($_GET));
$back = messageBackLink(is_string($_GET['from'] ?? null) ? $_GET['from'] : '');

$reachable = [];
$unreachable = [];
foreach ($recipients as $b) {
    $number = $b->getPhone() ? whatsapp_number($b->getPhone()) : null;
    if ($number) {
        $reachable[] = [$b, $number];
    } else {
        $unreachable[] = $b;
    }
}
?>
<?php pageHead(__('Send a message')); ?>
<body>
    <?php genNav() ?>
    <main class="container py-4">
        <div class="page-header">
            <h1><?= __('Send a message') ?></h1>
            <a href="<?= htmlspecialchars($back) ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left flip-rtl" aria-hidden="true"></i> <?= __('Back to reports') ?></a>
        </div>

        <?php if (!$reachable): ?>
            <p class="card card-body shadow-sm text-center text-muted">
                <?= __('No one to message. Go back to the reports and tick the people to message.') ?>
            </p>
        <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="card feature-card">
                        <i class="bi bi-chat-text icon-tile" aria-hidden="true"></i>
                        <div class="card-body">
                            <label class="form-label fw-semibold" for="messageText"><?= __('Message') ?></label>
                            <textarea id="messageText" class="form-control" rows="8" dir="auto"
                                data-message-text data-storage-key="message-draft"></textarea>
                            <div class="form-text">
                                <?= __('Write {name} where the person\'s name should go.') ?>
                            </div>
                            <div class="mt-3">
                                <span class="small text-muted"><?= __('Preview for') ?>
                                    <bdi><?= htmlspecialchars($reachable[0][0]->getFullName()) ?></bdi>:</span>
                                <p class="border rounded p-2 mt-1 mb-0 bg-light small" style="white-space: pre-wrap; min-height: 3rem"
                                    dir="auto" data-message-preview data-name="<?= htmlspecialchars($reachable[0][0]->getFullName()) ?>"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="card feature-card">
                        <i class="bi bi-people icon-tile icon-tile-green" aria-hidden="true"></i>
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 class="h6 fw-bold mb-0">
                                <?= __('Recipients') ?>:
                                <span data-sent-count>0</span> / <span data-total-count><?= count($reachable) ?></span>
                                <?= __('sent') ?>
                            </h2>
                            <button type="button" class="btn btn-success btn-sm" data-send-next disabled>
                                <i class="bi bi-whatsapp" aria-hidden="true"></i> <?= __('Send to next person') ?></button>
                        </div>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($reachable as [$b, $number]): ?>
                                <li class="list-group-item d-flex flex-wrap align-items-center gap-2" data-recipient
                                    data-name="<?= htmlspecialchars($b->getFullName()) ?>" data-number="<?= $number ?>">
                                    <div class="flex-grow-1 min-w-0">
                                        <a class="fw-semibold text-reset text-decoration-none"
                                            href="<?= BASE_URL . beneficiaryPath($b->getId()) ?>"><bdi><?= htmlspecialchars($b->getFullName()) ?></bdi></a>
                                        <div class="text-muted small"><bdi dir="ltr"><?= htmlspecialchars($b->getPhone()) ?></bdi></div>
                                    </div>
                                    <span class="badge text-bg-success d-none" data-sent-badge>
                                        <i class="bi bi-check2" aria-hidden="true"></i> <?= __('Opened') ?></span>
                                    <a class="btn btn-sm btn-outline-success disabled" target="_blank" rel="noopener"
                                        aria-disabled="true" data-send-link>
                                        <i class="bi bi-whatsapp" aria-hidden="true"></i> <?= __('Send') ?></a>
                                    <button type="button" class="btn btn-sm btn-link text-danger icon-btn" data-remove
                                        aria-label="<?= htmlspecialchars(sprintf(__('Remove %s'), $b->getFullName())) ?>"
                                        title="<?= __('Remove from the list') ?>">
                                        <i class="bi bi-x-lg" aria-hidden="true"></i></button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <?php if ($unreachable): ?>
                        <div class="alert alert-warning mt-3 mb-0">
                            <p class="mb-1"><?= __('These people can\'t be messaged because their phone has no country code:') ?></p>
                            <?php foreach ($unreachable as $b): ?>
                                <a class="tag" href="<?= BASE_URL . beneficiaryPath($b->getId()) ?>"><bdi><?= htmlspecialchars($b->getFullName()) ?></bdi></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>
    <?php pageScripts(); ?>
</body>

</html>
