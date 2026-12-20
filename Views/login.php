<?php
// Expects $loginError (string|null) from index.php
$loginError = $loginError ?? null;
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'en' ? 'ltr' : 'rtl' ?>">

<head>
    <meta charset="UTF-8">
    <title><?= __('Login') ?> · <?= APP_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="<?= BASE_URL ?>/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/node_modules/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f7fa;
        }
    </style>
</head>

<body class="d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-sm-9 col-md-6 col-lg-4">

                <div class="text-center mb-4">
                    <i class="bi bi-person-hearts display-4 text-primary" aria-hidden="true"></i>
                    <h1 class="fw-bold mb-3" lang="ar"><?= APP_NAME ?></h1>
                    <h4 class="fw-bold mb-1"><?= __('Login') ?></h4>
                    <p class="text-muted mb-0"><?= __('Sign in to continue') ?></p>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <?php if ($loginError): ?>
                            <div class="alert alert-danger py-2" role="alert">
                                <?= htmlspecialchars(__($loginError)) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (DEMO_MODE): ?>
                            <div class="alert alert-info py-2">
                                <?= __('Demo sign-in') ?>: <bdi><strong>demo</strong> / <strong>musaed-demo</strong></bdi>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="<?= BASE_URL ?>/login" autocomplete="on">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="username" class="form-label"><?= __('Username') ?></label>
                                <input type="text" id="username" name="username" class="form-control"
                                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                    autocomplete="username" maxlength="50" required autofocus>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label"><?= __('Password') ?></label>
                                <input type="password" id="password" name="password" class="form-control"
                                    autocomplete="current-password" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-box-arrow-in-right"></i> <?= __('Login') ?>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a href="?lang=ar" class="text-decoration-none mx-2">العربية</a>
                    <a href="?lang=en" class="text-decoration-none mx-2">English</a>
                </div>

            </div>
        </div>
    </div>
</body>

</html>
