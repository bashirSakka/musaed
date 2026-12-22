<?php
// The current page in another language, keeping the other URL parameters (page, id, filters)
function getUrlWithLang($newLang)
{
    $params = $_GET;
    $params['lang'] = $newLang;
    return '?' . htmlspecialchars(http_build_query($params));
}

// The menu item the current page belongs to
function navCurrent(): string
{
    global $uri;
    // Pages about one person belong to Beneficiaries
    if (in_array($uri, ['/add_beneficiary', '/view_beneficiary'], true)) {
        return '/';
    }
    // Messages are sent to people picked on the reports page
    return $uri === '/message' ? '/filtering' : $uri;
}

// The menu stays on screen: its links load only the page below it (see the router in index.js).
// data-nav-link marks those links, data-path the menu item each one is.
function genNav()
{
    global $lang;
    // Only the pages this admin's role may open
    $links = array_filter([
        '/' => can('view_people') ? ['bi-people', 'Beneficiaries'] : null,
        '/filtering' => can('view_reports') ? ['bi-bar-chart', 'Reports'] : null,
        '/statistics' => can('view_reports') ? ['bi-graph-up', 'Statistics'] : null,
        '/donations' => can('view_donations') ? ['bi-cash-coin', 'Donations'] : null,
        '/archive' => can('archive_people') ? ['bi-archive', 'Archive'] : null,
        '/settings' => can_open_settings() ? ['bi-gear', 'Settings'] : null,
    ]);
    $role = $GLOBALS['access']['role'] ?? null;
    $current = navCurrent();
    $otherLang = $lang === 'ar' ? 'en' : 'ar';
    ?>
    <nav class="navbar navbar-expand-lg bg-white app-navbar" aria-label="<?= __('Main menu') ?>">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" data-nav-link href="<?= BASE_URL . (home_path() ?? '/') ?>">
                <i class="bi bi-person-hearts app-navbar-logo" aria-hidden="true"></i>
                <span class="fw-bold" lang="ar"><?= APP_NAME ?></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu"
                aria-controls="mainMenu" aria-expanded="false" aria-label="<?= __('Main menu') ?>">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainMenu">
                <ul class="navbar-nav mx-lg-auto gap-lg-2">
                    <?php foreach ($links as $path => [$icon, $label]): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $path === $current ? 'active' : '' ?>" href="<?= BASE_URL . $path ?>"
                                data-nav-link data-path="<?= $path ?>"
                                <?= $path === $current ? 'aria-current="page"' : '' ?>>
                                <?= __($label) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-3 py-2 py-lg-0">
                    <a class="nav-link small" href="<?= getUrlWithLang($otherLang) ?>" lang="<?= $otherLang ?>"
                        data-lang-link="<?= $otherLang ?>">
                        <i class="bi bi-translate me-1" aria-hidden="true"></i><?= $otherLang === 'ar' ? 'العربية' : 'English' ?></a>
                    <form method="POST" action="<?= BASE_URL ?>/logout" class="d-flex align-items-center gap-2 ms-auto">
                        <?= csrf_field() ?>
                        <span class="text-body-secondary small">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <bdi><?= htmlspecialchars(current_user()['username'] ?? '') ?></bdi>
                            <span class="opacity-75">(<?= htmlspecialchars($role !== null ? __($role) : __('No role')) ?>)</span>
                        </span>
                        <button type="submit" class="btn btn-primary btn-sm px-3">
                            <i class="bi bi-box-arrow-right flip-rtl" aria-hidden="true"></i> <?= __('Log out') ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
    <?php
}
