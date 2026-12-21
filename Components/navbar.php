<?php
// The current page in another language, keeping the other URL parameters (page, id, filters)
function getUrlWithLang($newLang)
{
    $params = $_GET;
    $params['lang'] = $newLang;
    return '?' . htmlspecialchars(http_build_query($params));
}

function genNav()
{
    global $uri, $lang;
    $links = [
        '/' => ['bi-people', 'Beneficiaries'],
        '/filtering' => ['bi-bar-chart', 'Reports'],
        '/archive' => ['bi-archive', 'Archive'],
        '/settings' => ['bi-gear', 'Settings'],
    ];
    // Pages about one person belong to Beneficiaries
    $current = in_array($uri, ['/add_beneficiary', '/view_beneficiary'], true) ? '/' : $uri;
    // Messages are sent to people picked on the reports page
    $current = $current === '/message' ? '/filtering' : $current;
    $otherLang = $lang === 'ar' ? 'en' : 'ar';
    ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary" aria-label="<?= __('Main menu') ?>">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/">
                <i class="bi bi-person-hearts fs-3" aria-hidden="true"></i>
                <span class="fw-bold fs-4" lang="ar"><?= APP_NAME ?></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu"
                aria-controls="mainMenu" aria-expanded="false" aria-label="<?= __('Main menu') ?>">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainMenu">
                <ul class="navbar-nav me-auto">
                    <?php foreach ($links as $path => [$icon, $label]): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $path === $current ? 'active' : '' ?>" href="<?= BASE_URL . $path ?>"
                                <?= $path === $current ? 'aria-current="page"' : '' ?>>
                                <i class="bi <?= $icon ?> me-1" aria-hidden="true"></i><?= __($label) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-3 py-2 py-lg-0">
                    <a class="nav-link text-white" href="<?= getUrlWithLang($otherLang) ?>" lang="<?= $otherLang ?>">
                        <i class="bi bi-translate me-1" aria-hidden="true"></i><?= $otherLang === 'ar' ? 'العربية' : 'English' ?></a>
                    <form method="POST" action="<?= BASE_URL ?>/logout" class="d-flex align-items-center gap-2 ms-auto">
                        <?= csrf_field() ?>
                        <span class="text-white small">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <bdi><?= htmlspecialchars(current_user()['username'] ?? '') ?></bdi>
                        </span>
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-box-arrow-right flip-rtl" aria-hidden="true"></i> <?= __('Log out') ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
    <?php
}
