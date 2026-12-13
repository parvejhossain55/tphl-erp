<?php
// fallback values
if (!isset($page)) {
    $page = "Page";
}


?>

<div class="breadcrumb__area">
    <div class="breadcrumb__wrapper mb-25">
        <nav>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item fs-5">
                    <?php
                    if (class_exists('AuthMiddleware') && AuthMiddleware::isStrictUser() && !AuthMiddleware::canAccessUrl('/home')) {
                        $bcHomeUrl = $GLOBALS['base_url'] . '/employee-dashboard';
                    } elseif (function_exists('getRoleDashboardRoute')) {
                        $bcHomeUrl = $GLOBALS['base_url'] . '/' . ltrim(getRoleDashboardRoute(), '/');
                    } else {
                        $bcHomeUrl = $GLOBALS['base_url'] . '/home';
                    }
                    ?>
                    <a href="<?= $bcHomeUrl ?>">Home</a>
                </li>
                <li class="breadcrumb-item active fs-6" aria-current="page">
                    <?php echo $page; ?>
                </li>
            </ol>
        </nav>

        <!-- Back Button -->
        <button type="button" class="btn btn-secondary mt-2 goBackBtn" onclick="goBack()">
            ← Back
        </button>
    </div>
</div>

<script>
function goBack() {
    window.history.back();
}
</script>


