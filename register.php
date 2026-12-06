<?php
// ============================================================
// Patient self-registration (public, no login required)
// ============================================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isset($_SESSION['user_id'])) {
    redirect(getDashboardUrl());
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        flash('error', 'Invalid session token.');
        redirect(BASE_URL . '/patient/register.php');
    }
    $name    = clean($_POST['name'] ?? '');
    $email   = clean($_POST['email'] ?? '');
    $phone   = clean($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $gender  = clean($_POST['gender'] ?? '');
    $age     = ($_POST['age'] ?? '') !== '' ? (int) $_POST['age'] : null;
    $blood   = clean($_POST['blood_group'] ?? 'Unknown');
    $address = clean($_POST['address'] ?? '');

    setOld(compact('name', 'email', 'phone', 'gender', 'age', 'blood', 'address'));

    if ($name === '' || $email === '' || $phone === '' || $password === '') {
        $errors[] = 'Name, email, phone and password are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $gender = null;
    }

    $pdo = db();
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
        $chk->execute([':u' => $email]);
        if ($chk->fetch()) {
            $errors[] = 'An account with this email already exists. Please log in instead.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            // Avoid duplicate patient records: link to an existing patient with
            // the same email or phone, otherwise create a new patient record.
            $find = $pdo->prepare("SELECT id FROM patients WHERE email = :e OR phone = :p LIMIT 1");
            $find->execute([':e' => $email, ':p' => $phone]);
            $pat = $find->fetch();
            if ($pat) {
                $patientId = (int) $pat['id'];
            } else {
                $code = generateCode('patients', 'patient_code', 'PAT', 3);
                $ins = $pdo->prepare("INSERT INTO patients (patient_code, name, age, gender, phone, email, address, blood_group, status)
                                     VALUES (:c, :n, :a, :g, :p, :e, :ad, :b, 'active')");
                $ins->execute([':c' => $code, ':n' => $name, ':a' => $age, ':g' => $gender, ':p' => $phone, ':e' => $email, ':ad' => $address, ':b' => $blood]);
                $patientId = (int) $pdo->lastInsertId();
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $u = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, email, role, phone, patient_id, status)
                                VALUES (:u, :h, :n, :e, 'patient', :p, :pid, 'active')");
            $u->execute([':u' => $email, ':h' => $hash, ':n' => $name, ':e' => $email, ':p' => $phone, ':pid' => $patientId]);
            $pdo->commit();
            clearOld();
            flash('success', 'Registration successful! Please log in with your email and password.');
            redirect(BASE_URL . '/login.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = 'Could not complete registration: ' . $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Registration &middot; <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
    <div class="login-hero">
        <div class="hero-brand">
            <span class="brand-icon"><i class="fas fa-hospital"></i></span>
            <span>Hospital Management System</span>
        </div>
        <h1>Your health,<br>in your hands.</h1>
        <p>Create your patient account to book appointments, view prescriptions and medical records, and manage your bills &mdash; anytime, anywhere.</p>
        <div class="hero-features">
            <div><i class="fas fa-calendar-check"></i> Book &amp; manage appointments</div>
            <div><i class="fas fa-prescription-bottle-medical"></i> View prescriptions &amp; records</div>
            <div><i class="fas fa-file-invoice-dollar"></i> Track bills &amp; payments</div>
        </div>
    </div>

    <div class="login-form-wrap">
        <div class="login-card" style="max-width:460px;">
            <h2>Patient Registration</h2>
            <p class="sub">Create your account to access the Patient Portal.</p>

            <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            <?php foreach (getFlash() as $fm): ?>
            <div class="alert alert-<?= $fm['type'] === 'error' ? 'danger' : $fm['type'] ?>"><i class="fas fa-circle-check me-2"></i><?= e($fm['message']) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= BASE_URL ?>/patient/register.php" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label">Full Name *</label><input type="text" class="form-control" name="name" value="<?= e(old('name')) ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Email *</label><input type="email" class="form-control" name="email" value="<?= e(old('email')) ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Phone *</label><input type="text" class="form-control" name="phone" value="<?= e(old('phone')) ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Age</label><input type="number" class="form-control" name="age" min="0" max="150" value="<?= e(old('age')) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Gender</label>
                        <select class="form-select" name="gender">
                            <option value="">Select</option>
                            <?php foreach (['Male','Female','Other'] as $g): ?><option value="<?= $g ?>" <?= old('gender') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Blood Group</label>
                        <select class="form-select" name="blood_group">
                            <?php foreach (['Unknown','A+','A-','B+','B-','AB+','AB-','O+','O-'] as $b): ?><option value="<?= $b ?>" <?= old('blood') === $b ? 'selected' : '' ?>><?= $b ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Address</label><input type="text" class="form-control" name="address" value="<?= e(old('address')) ?>"></div>
                    <div class="col-md-6"><label class="form-label">Password *</label><input type="password" class="form-control" name="password" required minlength="6"></div>
                    <div class="col-md-6"><label class="form-label">Confirm Password *</label><input type="password" class="form-control" name="confirm_password" required></div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mt-3"><i class="fas fa-user-plus me-2"></i>Create Account</button>
            </form>
            <hr>
            <p class="text-center text-muted small mb-1">Already registered? <a href="<?= BASE_URL ?>/login.php" class="fw-semibold text-decoration-none">Log in here</a></p>
            <p class="text-center text-muted small mb-0"><a href="<?= BASE_URL ?>/index.php" class="text-decoration-none"><i class="fas fa-house me-1"></i>Back to Home</a></p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
