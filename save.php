<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/appointments/index.php'); }
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/appointments/index.php'); }

$pdo = db();
$mode = clean($_GET['mode'] ?? '');

// Quick status update
if ($mode === 'status') {
    enforceAccess('appointments', 'edit');
    $id = (int) ($_POST['id'] ?? 0);
    $status = clean($_POST['status'] ?? 'pending');
    if (!in_array($status, ['pending','confirmed','completed','cancelled'], true)) { $status = 'pending'; }
    $stmt = $pdo->prepare("UPDATE appointments SET status=:st WHERE id=:id");
    $stmt->execute([':st'=>$status, ':id'=>$id]);
    flash('success', "Appointment status updated to " . ucfirst($status) . ".");
    redirect(BASE_URL . '/modules/appointments/index.php');
}

enforceAccess('appointments', 'create');
$id = (int) ($_POST['id'] ?? 0);
if ($id > 0) { enforceAccess('appointments', 'edit'); }

$patientId = (int) ($_POST['patient_id'] ?? 0);
$doctorId  = (int) ($_POST['doctor_id'] ?? 0);
$date      = clean($_POST['appointment_date'] ?? '');
$time      = clean($_POST['appointment_time'] ?? '');
$status    = clean($_POST['status'] ?? 'pending');
$reason    = clean($_POST['reason'] ?? '');

if ($patientId <= 0 || $doctorId <= 0 || $date === '' || $time === '') {
    flash('error', 'Patient, doctor, date and time are required.');
    redirect(BASE_URL . '/modules/appointments/index.php');
}
if (!in_array($status, ['pending','confirmed','completed','cancelled'], true)) { $status = 'pending'; }

// Prevent duplicate doctor slot (non-cancelled, different id)
$dup = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=:d AND appointment_date=:dt AND appointment_time=:tm AND status<>'cancelled' AND id<>:id");
$dup->execute([':d'=>$doctorId, ':dt'=>$date, ':tm'=>$time, ':id'=>$id]);
if ((int) $dup->fetchColumn() > 0) {
    flash('error', "Doctor already has a non-cancelled appointment at $date $time. Choose another slot.");
    redirect(BASE_URL . '/modules/appointments/index.php');
}

try {
    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE appointments SET patient_id=:p, doctor_id=:d, appointment_date=:dt, appointment_time=:tm, status=:st, reason=:r WHERE id=:id");
        $stmt->execute([':p'=>$patientId,':d'=>$doctorId,':dt'=>$date,':tm'=>$time,':st'=>$status,':r'=>$reason,':id'=>$id]);
        flash('success', 'Appointment updated successfully.');
    } else {
        $code = generateCode('appointments', 'appointment_code', 'APT', 3);
        $stmt = $pdo->prepare("INSERT INTO appointments (appointment_code, patient_id, doctor_id, appointment_date, appointment_time, status, reason) VALUES (:code, :p, :d, :dt, :tm, :st, :r)");
        $stmt->execute([':code'=>$code,':p'=>$patientId,':d'=>$doctorId,':dt'=>$date,':tm'=>$time,':st'=>$status,':r'=>$reason]);
        flash('success', "Appointment booked with code $code.");
    }
} catch (PDOException $ex) { flash('error', 'Could not save appointment: ' . $ex->getMessage()); }
redirect(BASE_URL . '/modules/appointments/index.php');
