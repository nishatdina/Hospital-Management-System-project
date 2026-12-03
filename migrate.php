<?php
// ============================================================
// One-time migration: adds Patient Portal support to an existing
// hospital_management_system database WITHOUT dropping any data.
//
// Run once in the browser:  http://localhost/<project>/migrate.php
// Safe to run multiple times. Delete this file afterwards.
// ============================================================
require_once __DIR__ . '/includes/functions.php';

$pdo = db();
$messages = [];

// 1. Extend the role enum to include 'patient'
try {
    $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','receptionist','doctor','patient') NOT NULL");
    $messages[] = "Extended users.role enum to include 'patient'.";
} catch (PDOException $e) {
    $messages[] = "role enum: " . $e->getMessage();
}

// 2. Add users.patient_id column (if missing)
$col = $pdo->query("SHOW COLUMNS FROM users LIKE 'patient_id'")->fetch();
if (!$col) {
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN patient_id INT UNSIGNED DEFAULT NULL AFTER doctor_id");
        $pdo->exec("ALTER TABLE users ADD INDEX idx_users_patient (patient_id)");
        $messages[] = "Added users.patient_id column + index.";
    } catch (PDOException $e) {
        $messages[] = "patient_id column: " . $e->getMessage();
    }
} else {
    $messages[] = "users.patient_id column already present.";
}

// 3. Add foreign key users.patient_id -> patients.id (if missing)
$fk = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
                     AND CONSTRAINT_NAME = 'fk_users_patient'")->fetch();
if (!$fk) {
    try {
        $pdo->exec("ALTER TABLE users ADD CONSTRAINT fk_users_patient
                    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL");
        $messages[] = "Added fk_users_patient foreign key.";
    } catch (PDOException $e) {
        $messages[] = "FK patient: " . $e->getMessage();
    }
} else {
    $messages[] = "fk_users_patient already present.";
}

// 4. Demo patient account (linked to PAT001 if it exists)
$pat = $pdo->query("SELECT id, name, email, phone FROM patients WHERE patient_code='PAT001'")->fetch();
if ($pat) {
    $exists = $pdo->query("SELECT id FROM users WHERE username='patient'")->fetch();
    if (!$exists) {
        $hash = password_hash('patient123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, email, role, phone, doctor_id, patient_id, status)
                               VALUES ('patient', :h, :n, :e, 'patient', :p, NULL, :pid, 'active')");
        $stmt->execute([':h' => $hash, ':n' => $pat['name'], ':e' => $pat['email'], ':p' => $pat['phone'], ':pid' => $pat['id']]);
        $messages[] = "Created demo patient account: <strong>patient / patient123</strong> (linked to PAT001).";
    } else {
        $pdo->prepare("UPDATE users SET patient_id = :pid, role = 'patient' WHERE username = 'patient'")
            ->execute([':pid' => $pat['id']]);
        $messages[] = "Demo patient account already exists; ensured it is linked to PAT001.";
    }
} else {
    $messages[] = "No PAT001 record found — demo patient account skipped (patients register themselves).";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Migration &middot; <?= e(APP_NAME) ?></title>
<link href="<?= BASE_URL ?>/assets/css/vendor/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/vendor/all.min.css" rel="stylesheet">
<style>body{font-family:'Inter',system-ui,sans-serif;background:#eef3f8;padding:40px 16px;}</style>
</head>
<body>
<div class="container" style="max-width:760px">
    <div class="card shadow-sm border-0 rounded-4 p-4">
        <h2 class="fw-bold text-primary"><i class="fas fa-database me-2"></i>Patient Portal Migration</h2>
        <p class="text-muted">Applied the following changes to your existing database:</p>
        <ul class="list-group list-group-flush mb-3">
            <?php foreach ($messages as $m): ?>
            <li class="list-group-item border-0"><i class="fas fa-check-circle text-success me-2"></i><?= $m ?></li>
            <?php endforeach; ?>
        </ul>
        <div class="alert alert-info"><i class="fas fa-circle-info me-2"></i>You can now log in as <strong>patient / patient123</strong>, or register a new patient from the login page.</div>
        <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary"><i class="fas fa-right-to-bracket me-2"></i>Go to Login</a>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-light"><i class="fas fa-house me-2"></i>Homepage</a>
        <p class="text-muted small mt-3 mb-0"><i class="fas fa-triangle-exclamation me-1"></i>You may delete <code>migrate.php</code> after running it once.</p>
    </div>
</div>
</body>
</html>
