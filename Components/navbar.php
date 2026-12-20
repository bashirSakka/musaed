<?php
function getUrlWithLang($newLang)
{
    // 1. Get all current URL parameters (e.g., ['page' => 2, 'id' => 5])
    $params = $_GET;

    // 2. Update or add the language parameter
    $params['lang'] = $newLang;

    // 3. Rebuild the query string on the current page: ?page=2&id=5&lang=en
    return '?' . htmlspecialchars(http_build_query($params));
}
function genNav()
{
    echo '
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">

        <!-- Logo + Brand -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="' . BASE_URL . '/">
            <i class="bi bi-person-hearts fs-3" aria-hidden="true"></i>
            <span class="fw-bold fs-4 text-white" lang="ar">' . APP_NAME . '</span>
        </a>

        <!-- Right-side buttons -->
        <div class="d-flex gap-2">
            <!-- Archive -->
            <a href="' . BASE_URL . '/archive" class="btn text-white btn-sm d-flex align-items-center"
                title="' . htmlspecialchars(__('Archive')) . '" aria-label="' . htmlspecialchars(__('Archive')) . '">
                <i class="bi bi-archive fs-5"></i>
            </a>
            <!-- Settings -->
            <a href="' . BASE_URL . '/settings" class="d-flex align-items-center">
                <button type="button" class="btn text-white btn-sm ">
                    <i class="bi bi-gear fs-5 me-1"></i> 
                </button>
            </a>
    
        

            <!-- Language switch -->
            <a href="' . getUrlWithLang('en') . '" class="d-flex align-items-center">
<button type="button" class="btn d-flex text-white btn-sm fs-5">EN</button>
</a>
<a href="' . getUrlWithLang('ar') . '" class="d-flex align-items-center">
    <button type="button" class="btn text-white d-flex btn-sm fs-5">AR</button>
</a>

            <!-- Signed-in user + logout -->
            <form method="POST" action="' . BASE_URL . '/logout" class="d-flex align-items-center ms-2">
                ' . csrf_field() . '
                <span class="text-white-50 small me-2 d-none d-md-inline">
                    <i class="bi bi-person-circle"></i> ' . htmlspecialchars(current_user()['username'] ?? '') . '
                </span>
                <button type="submit" class="btn btn-outline-light btn-sm" title="' . htmlspecialchars(__('Log out')) . '">
                    <i class="bi bi-box-arrow-right"></i> ' . htmlspecialchars(__('Log out')) . '
                </button>
            </form>
</div>
</div>
</nav>

';
}

?>