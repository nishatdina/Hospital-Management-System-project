<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/users/index.php'); }
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/users/index.php'); }

$id       = (int) ($_POST['id'] ?? 0);
enforceAccess('users', $id ? 'edit' : 'create');

$username = clean($_POST['username'] ?? '');
$fullName = clean($_POST['full_name'] ?? '');
$email    = clean($_POST['email'] ?? '');
$phone    = clean($_POST['phone'] ?? '');
$role     = clean($_POST['role'] ?? '');
$password = $_POST['password'] ?? '';
$status   = clean($_POST['status'] ?? 'active');

if (!in_array($role, ['admin','receptionist','doctor','patient'], true)) {
    flash('error', 'Invalid role.'); redirect(BASE_URL . '/modules/users/index.php');
}
if ($username === '' || $fullName === '') {
    flash('error', 'Username and full name are required.'); redirect(BASE_URL . '/modules/users/index.php');
}
if ($id === 0 && $password === '') {
    flash('error', 'Password is required for new users.'); redirect(BASE_URL . '/modules/users/index.php');
}

$doctorId  = ($role === 'doctor')  ? (int) ($_POST['doctor_id']  ?? 0) : null;
$patientId = ($role === 'patient') ? (int) ($_POST['patient_id'] ?? 0) : null;
if ($doctorId  <= 0) $doctorId  = null;
if ($patientId <= 0) $patientId = null;

$pdo = db();
// Unique username check
$chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username=:u AND id<>:id");
$chk->execute([':u' => $username, ':id' => $id]);
if ((int) $chk->fetchColumn() > 0) {
    flash('error', "Username '$username' already exists."); redirect(BASE_URL . '/modules/users/index.php');
}

try {
    if ($id > 0) {
        if ($password !== '') {
            $stmt = $pdo->prepare("UPDATE users SET username=:u, password_hash=:p, full_name=:n, email=:e, role=:r, phone=:ph, doctor_id=:did, patient_id=:pid, status=:st WHERE id=:id");
            $stmt->execute([':u'=>$username,':p'=>password_hash($password,PASSWORD_DEFAULT),':n'=>$fullName,':e'=>$email,':r'=>$role,':ph'=>$phone,':did'=>$doctorId,':pid'=>$patientId,':st'=>$status,':id'=>$id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username=:u, full_name=:n, email=:e, role=:r, phone=:ph, doctor_id=:did, patient_id=:pid, status=:st WHERE id=:id");
            $stmt->execute([':u'=>$username,':n'=>$fullName,':e'=>$email,':r'=>$role,':ph'=>$phone,':did'=>$doctorId,':pid'=>$patientId,':st'=>$status,':id'=>$id]);
        }
        flash('success', "User '$username' updated successfully.");
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, email, role, phone, doctor_id, patient_id, status) VALUES (:u,:p,:n,:e,:r,:ph,:did,:pid,:st)");
        $stmt->execute([':u'=>$username,':p'=>password_hash($password,PASSWORD_DEFAULT),':n'=>$fullName,':e'=>$email,':r'=>$role,':ph'=>$phone,':did'=>$doctorId,':pid'=>$patientId,':st'=>$status]);
        flash('success', "User '$username' created successfully.");
    }
} catch (PDOException $ex) {
    flash('error', 'Could not save user: ' . $ex->getMessage());
}
redirect(BASE_URL . '/modules/users/index.php');
