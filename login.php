<?php
// Login page + authentication handler.
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Already logged in? Go to dashboard.
if (isset($_SESSION['user_id'])) {
    redirect(getDashboardUrl());
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Invalid session token. Please try again.';
    } else {
        $username = clean($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } elseif (attemptLogin($username, $password)) {
            clearOld();
            flash('success', 'Welcome back, ' . currentUser('name') . '!');
            redirect(getDashboardUrl());
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &middot; <?= e(APP_NAME) ?></title>
    <link href="<?= BASE_URL ?>/assets/css/vendor/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/vendor/all.min.css" rel="stylesheet">
    <style>body,*{font-family:'Inter',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}</style>
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
    <div class="login-hero">
        <div class="hero-brand">
            <span class="brand-icon"><i class="fas fa-hospital"></i></span>
            <span>Hospital Management System</span>
        </div>
        <h1>Modern care,<br>beautifully managed.</h1>
        <p>A complete platform for patients, doctors, appointments, prescriptions, medical records, and billing &mdash; all in one secure place.</p>
        <div class="hero-features">
            <div><i class="fas fa-user-injured"></i> Patient &amp; Doctor Management</div>
            <div><i class="fas fa-calendar-check"></i> Appointment Scheduling</div>
            <div><i class="fas fa-prescription-bottle-medical"></i> Prescriptions &amp; Medical Records</div>
            <div><i class="fas fa-file-invoice-dollar"></i> Billing &amp; Invoicing</div>
        </div>
    </div>

    <div class="login-form-wrap">
        <div class="login-card">
            <h2>Welcome back</h2>
            <p class="sub">Sign in to your account to continue.</p>

            <?php if ($error): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?>
            </div>
            <?php endif; ?>
            <?php foreach (getFlash() as $fm): ?>
            <div class="alert alert-<?= $fm['type'] === 'error' ? 'danger' : $fm['type'] ?>">
                <i class="fas fa-circle-check me-2"></i><?= e($fm['message']) ?>
            </div>
            <?php endforeach; ?>

            <div class="role-pills">
                <div class="role-pill active" data-role="admin"><i class="fas fa-user-shield"></i>Admin</div>
                <div class="role-pill" data-role="receptionist"><i class="fas fa-user-tie"></i>Receptionist</div>
                <div class="role-pill" data-role="doctor"><i class="fas fa-user-doctor"></i>Doctor</div>
                <div class="role-pill" data-role="patient"><i class="fas fa-user-injured"></i>Patient</div>
            </div>

            <form method="post" action="<?= BASE_URL ?>/login.php" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Enter username or email" required autofocus>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                        <button type="button" class="btn btn-outline-secondary" id="togglePass" tabindex="-1"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="fas fa-right-to-bracket me-2"></i>Sign In
                </button>
            </form>

            <div class="text-center text-muted small mt-4">
                <i class="fas fa-circle-info me-1"></i> Use your registered username and password to sign in.
            </div>
            <hr>
            <p class="text-center mb-0">
                <a href="<?= BASE_URL ?>/patient/register.php" class="text-decoration-none fw-semibold"><i class="fas fa-user-plus me-1"></i>New patient? Register here</a>
                <span class="mx-2 text-muted">|</span>
                <a href="<?= BASE_URL ?>/index.php" class="text-decoration-none text-muted"><i class="fas fa-house me-1"></i>Home</a>
            </p>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/vendor/bootstrap.bundle.min.js"></script>
<script>
// Role pills are visual-only: clicking one just highlights it, does not fill credentials.
document.querySelectorAll('.role-pill').forEach(function (pill) {
    pill.addEventListener('click', function () {
        document.querySelectorAll('.role-pill').forEach(function (p) { p.classList.remove('active'); });
        pill.classList.add('active');
    });
});
document.getElementById('togglePass').addEventListener('click', function () {
    var p = document.getElementById('password');
    p.type = p.type === 'password' ? 'text' : 'password';
    this.querySelector('i').className = p.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
});
</script>
</body>
</html>
