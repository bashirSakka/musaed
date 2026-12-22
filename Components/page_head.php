<?php
// Link to a file of the app. The version changes when the file does, so browsers never keep an old copy.
function asset(string $path): string
{
    return htmlspecialchars(BASE_URL . '/' . $path . '?v=' . filemtime(BASE_PATH . '/' . $path));
}

// Everything from the doctype to </head>. $title is already translated.
function pageHead(string $title): void
{
    global $lang;
    $rtl = $lang === 'ar';
    ?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> · <?= APP_NAME ?></title>
    <link href="<?= asset('node_modules/bootstrap/dist/css/bootstrap' . ($rtl ? '.rtl' : '') . '.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('node_modules/bootstrap-icons/font/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('Assets/css/app.css') ?>" rel="stylesheet">
</head>

<?php
}

// Scripts at the end of the page. Bootstrap comes first, so the page scripts can use it straight away.
function pageScripts(): void
{
    ?>
    <script src="<?= asset('node_modules/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset('Assets/js/donations.js') ?>"></script>
    <script src="<?= asset('Assets/js/index.js') ?>"></script>
<?php
}

// Did the navbar ask for the page only? It then swaps it in and keeps itself (see the router in index.js).
function wantsPageOnly(): bool
{
    return ($_SERVER['HTTP_X_PAGE_ONLY'] ?? '') === '1';
}

// The swappable part of every page: what the view printed, with the title and the menu item it belongs to
function pageContent(string $title, string $content): void
{
    ?>
    <div id="page" data-title="<?= htmlspecialchars($title . ' · ' . APP_NAME) ?>" data-nav="<?= htmlspecialchars(navCurrent()) ?>">
<?= $content ?>
    </div>
<?php
}

// A view's output in a whole page (head, navbar, scripts), or alone when the navbar asked for the page only
function renderPage(string $title, string $content): void
{
    header('Vary: X-Page-Only'); // the two answers for one address must not be cached as one
    if (wantsPageOnly()) {
        header('X-Page-Only: 1'); // tells the router this really is a page, not a login or error page
        pageContent($title, $content);
        return;
    }
    pageHead($title);
    ?>
<body>
    <?php genNav(); ?>
    <?php pageContent($title, $content); ?>
    <?php pageScripts(); ?>
</body>

</html>
<?php
}
