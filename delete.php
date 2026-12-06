<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/modules/patients/index.php');
}
enforceAccess('patients', 'delete');
if (!verifyCsrf()) {
    flash('error', 'Invalid session token.');
    redirect(BASE_URL . '/modules/patients/index.php');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'Invalid patient record.');
    redirect(BASE_URL . '/modules/patients/index.php');
}

$pdo = db();
$stmt = $pdo->prepare("SELECT name FROM patients WHERE id=:id");
$stmt->execute([':id' => $id]);
$p = $stmt->fetch();
if (!$p) {
    flash('error', 'Patient not found.');
    redirect(BASE_URL . '/modules/patients/index.php');
}
try {
    $del = $pdo->prepare("DELETE FROM patients WHERE id=:id");
    $del->execute([':id' => $id]);
    flash('success', "Patient '{$p['name']}' deleted successfully.");
} catch (PDOException $ex) {
    flash('error', 'Could not delete patient (related records may exist).');
}
redirect(BASE_URL . '/modules/patients/index.php');
