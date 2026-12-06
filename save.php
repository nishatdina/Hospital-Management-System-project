<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/prescriptions/index.php'); }
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/prescriptions/index.php'); }

$id = (int) ($_POST['id'] ?? 0);
enforceAccess('prescriptions', $id ? 'edit' : 'create');

$patientId = (int) ($_POST['patient_id'] ?? 0);
$doctorId = (int) ($_POST['doctor_id'] ?? 0);
$appointmentId = (int) ($_POST['appointment_id'] ?? 0);
$diagnosis = clean($_POST['diagnosis'] ?? '');
$notes = clean($_POST['notes'] ?? '');

if ($patientId <= 0 || $doctorId <= 0) {
    flash('error', 'Patient and doctor are required.');
    redirect(BASE_URL . '/modules/prescriptions/index.php');
}

// Collect medicines
$names = $_POST['medicine_name'] ?? [];
$dosages = $_POST['dosage'] ?? [];
$frequencies = $_POST['frequency'] ?? [];
$durations = $_POST['duration'] ?? [];
$instructions = $_POST['instructions'] ?? [];

$meds = [];
for ($i = 0; $i < count($names); $i++) {
    $nm = clean($names[$i] ?? '');
    if ($nm === '') continue;
    $meds[] = [
        'name' => $nm,
        'dosage' => clean($dosages[$i] ?? ''),
        'frequency' => clean($frequencies[$i] ?? ''),
        'duration' => clean($durations[$i] ?? ''),
        'instructions' => clean($instructions[$i] ?? ''),
    ];
}

$pdo = db();
try {
    $pdo->beginTransaction();
    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE prescriptions SET patient_id=:p, doctor_id=:d, appointment_id=:a, diagnosis=:dg, notes=:n WHERE id=:id");
        $stmt->execute([':p'=>$patientId,':d'=>$doctorId,':a'=>$appointmentId>0?$appointmentId:null,':dg'=>$diagnosis,':n'=>$notes,':id'=>$id]);
        $pdo->prepare("DELETE FROM prescription_medicines WHERE prescription_id=:id")->execute([':id'=>$id]);
        flash('success', 'Prescription updated successfully.');
    } else {
        $code = generateCode('prescriptions', 'prescription_code', 'PRS', 3);
        $stmt = $pdo->prepare("INSERT INTO prescriptions (prescription_code, patient_id, doctor_id, appointment_id, diagnosis, notes) VALUES (:code,:p,:d,:a,:dg,:n)");
        $stmt->execute([':code'=>$code,':p'=>$patientId,':d'=>$doctorId,':a'=>$appointmentId>0?$appointmentId:null,':dg'=>$diagnosis,':n'=>$notes]);
        $id = (int) $pdo->lastInsertId();
        flash('success', "Prescription created with code $code.");
    }
    if ($meds) {
        $ins = $pdo->prepare("INSERT INTO prescription_medicines (prescription_id, medicine_name, dosage, frequency, duration, instructions) VALUES (:pid,:n,:d,:f,:du,:i)");
        foreach ($meds as $m) {
            $ins->execute([':pid'=>$id,':n'=>$m['name'],':d'=>$m['dosage'],':f'=>$m['frequency'],':du'=>$m['duration'],':i'=>$m['instructions']]);
        }
    }
    $pdo->commit();
} catch (PDOException $ex) {
    $pdo->rollBack();
    flash('error', 'Could not save prescription: ' . $ex->getMessage());
}
redirect(BASE_URL . '/modules/prescriptions/index.php');
