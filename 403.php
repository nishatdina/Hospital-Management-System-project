<?php
// Access-denied page content (rendered inside the app layout where possible).
$pageTitle = 'Access Denied';
$activeMenu = '';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
requireLogin();
require_once __DIR__ . '/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 text-center">
            <div class="card border-0 shadow-sm rounded-4 p-5">
                <div class="display-1 text-danger mb-3"><i class="fas fa-lock"></i></div>
                <h2 class="fw-bold">403 - Access Denied</h2>
                <p class="text-muted">You do not have permission to view this page. Please contact your administrator if you believe this is a mistake.</p>
                <a href="<?= e(getDashboardUrl()) ?>" class="btn btn-primary px-4"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
