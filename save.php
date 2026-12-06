<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/modules/patients/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
enforceAccess('patients', $id ? 'edit' : 'create');

if (!verifyCsrf()) {
    flash('error', 'Invalid session token. Please try again.');
    redirect(BASE_URL . '/modules/patients/index.php');
}

$name   = clean($_POST['name'] ?? '');
$phone  = clean($_POST['phone'] ?? '');
$age    = $_POST['age'] !== '' ? (int) $_POST['age'] : null;
$gender = clean($_POST['gender'] ?? 'Male');
$email  = clean($_POST['email'] ?? '');
$address= clean($_POST['address'] ?? '');
$blood  = clean($_POST['blood_group'] ?? 'Unknown');
$emergency = clean($_POST['emergency_contact'] ?? '');
$notes  = clean($_POST['notes'] ?? '');
$status = clean($_POST['status'] ?? 'active');

if ($name === '' || $phone === '') {
    flash('error', 'Name and phone are required.');
    redirect(BASE_URL . '/modules/patients/index.php');
}

$pdo = db();
try {
    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE patients SET name=:name, age=:age, gender=:gender, phone=:phone, email=:email, address=:address, blood_group=:blood, emergency_contact=:emergency, notes=:notes, status=:status WHERE id=:id");
        $stmt->execute([':name'=>$name,':age'=>$age,':gender'=>$gender,':phone'=>$phone,':email'=>$email,':address'=>$address,':blood'=>$blood,':emergency'=>$emergency,':notes'=>$notes,':status'=>$status,':id'=>$id]);
        flash('success', "Patient '$name' updated successfully.");
    } else {
        $code = generateCode('patients', 'patient_code', 'PAT', 3);
        $stmt = $pdo->prepare("INSERT INTO patients (patient_code, name, age, gender, phone, email, address, blood_group, emergency_contact, notes, status) VALUES (:code, :name, :age, :gender, :phone, :email, :address, :blood, :emergency, :notes, :status)");
        $stmt->execute([':code'=>$code,':name'=>$name,':age'=>$age,':gender'=>$gender,':phone'=>$phone,':email'=>$email,':address'=>$address,':blood'=>$blood,':emergency'=>$emergency,':notes'=>$notes,':status'=>$status]);
        flash('success', "Patient '$name' added with code $code.");
    }
} catch (PDOException $ex) {
    flash('error', 'Could not save patient: ' . $ex->getMessage());
}
redirect(BASE_URL . '/modules/patients/index.php');
