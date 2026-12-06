<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/guard.php';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($current === '' || $new === '' || $confirm === '') {
        $error = 'All fields are required.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $uid = (int) currentUser('id');
        $row = $pdo->prepare("SELECT password_hash FROM users WHERE id=:id");
        $row->execute([':id' => $uid]); $row = $row->fetch();
        if (!$row || !password_verify($current, $row['password_hash'])) {
            $error = 'Current password is incorrect.';
        } else {
            $pdo->prepare("UPDATE users SET password_hash=:h WHERE id=:id")
                ->execute([':h' => password_hash($new, PASSWORD_DEFAULT), ':id' => $uid]);
            $success = 'Password changed successfully!';
        }
    }
}

$pageTitle  = 'Change Password';
$activeMenu = 'password';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card">
            <div class="card-header"><i class="fas fa-key text-primary me-2"></i>Change Password</div>
            <div class="card-body">
                <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-circle-check me-2"></i><?= e($success) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div><?php endif; ?>
                <form method="post" action="<?= BASE_URL ?>/patient/change_password.php">
                    <?= csrfField() ?>
                    <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">New Password <small class="text-muted">(min. 6 characters)</small></label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
                    <div class="mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-lock me-2"></i>Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
