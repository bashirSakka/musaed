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

// Scripts at the end of the page
function pageScripts(): void
{
    ?>
    <script src="<?= asset('Assets/js/index.js') ?>"></script>
    <script src="<?= asset('node_modules/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
<?php
}
