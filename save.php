<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/medical_records/index.php'); }
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/medical_records/index.php'); }

$id = (int) ($_POST['id'] ?? 0);
enforceAccess('medical_records', $id ? 'edit' : 'create');

$patientId = (int) ($_POST['patient_id'] ?? 0);
$doctorId = (int) ($_POST['doctor_id'] ?? 0);
if ($patientId <= 0 || $doctorId <= 0) { flash('error', 'Patient and doctor are required.'); redirect(BASE_URL . '/modules/medical_records/index.php'); }

$data = [
    ':p'=>$patientId, ':d'=>$doctorId, ':dg'=>clean($_POST['diagnosis']??''),
    ':sy'=>clean($_POST['symptoms']??''), ':tr'=>clean($_POST['treatment']??''),
    ':al'=>clean($_POST['allergies']??''), ':pd'=>clean($_POST['previous_diseases']??''),
    ':ex'=>clean($_POST['examination_notes']??''),
];

$pdo = db();
try {
    if ($id > 0) {
        $data[':id'] = $id;
        $stmt = $pdo->prepare("UPDATE medical_records SET patient_id=:p, doctor_id=:d, diagnosis=:dg, symptoms=:sy, treatment=:tr, allergies=:al, previous_diseases=:pd, examination_notes=:ex WHERE id=:id");
        $stmt->execute($data);
        flash('success', 'Medical record updated successfully.');
    } else {
        $code = generateCode('medical_records', 'record_code', 'MR', 3);
        $data[':code'] = $code;
        $stmt = $pdo->prepare("INSERT INTO medical_records (record_code, patient_id, doctor_id, diagnosis, symptoms, treatment, allergies, previous_diseases, examination_notes) VALUES (:code,:p,:d,:dg,:sy,:tr,:al,:pd,:ex)");
        $stmt->execute($data);
        flash('success', "Medical record created with code $code.");
    }
} catch (PDOException $ex) { flash('error', 'Could not save medical record: ' . $ex->getMessage()); }
redirect(BASE_URL . '/modules/medical_records/index.php');
