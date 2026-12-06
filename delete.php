<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/appointments/index.php'); }
enforceAccess('appointments', 'delete');
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/appointments/index.php'); }

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { flash('error', 'Invalid appointment.'); redirect(BASE_URL . '/modules/appointments/index.php'); }

$pdo = db();
$stmt = $pdo->prepare("SELECT appointment_code FROM appointments WHERE id=:id"); $stmt->execute([':id'=>$id]);
$a = $stmt->fetch();
if (!$a) { flash('error', 'Appointment not found.'); redirect(BASE_URL . '/modules/appointments/index.php'); }
try {
    $del = $pdo->prepare("DELETE FROM appointments WHERE id=:id"); $del->execute([':id'=>$id]);
    flash('success', "Appointment {$a['appointment_code']} deleted.");
} catch (PDOException $ex) { flash('error', 'Could not delete appointment.'); }
redirect(BASE_URL . '/modules/appointments/index.php');
