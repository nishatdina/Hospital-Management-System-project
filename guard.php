<?php
/**
 * Patient portal guard – require a logged-in Patient session
 * and resolve the patient DB record.  Include at the top of every
 * patient portal page BEFORE requiring header.php.
 *
 * After inclusion $pid (int) and $patientRow (array) are available.
 */
if (!function_exists('requireRole')) {
    require_once __DIR__ . '/../../includes/functions.php';
    require_once __DIR__ . '/../../includes/auth.php';
}
requireRole(['patient']);

$pid = (int) currentUser('patient_id');
if ($pid <= 0) {
    flash('error', 'Your account is not linked to a patient record. Please contact administration.');
    redirect(BASE_URL . '/logout.php');
}

$pdo = db();
$_stmt = $pdo->prepare("SELECT * FROM patients WHERE id = :id");
$_stmt->execute([':id' => $pid]);
$patientRow = $_stmt->fetch();
if (!$patientRow) {
    flash('error', 'Patient record not found. Please contact administration.');
    redirect(BASE_URL . '/logout.php');
}
unset($_stmt);
