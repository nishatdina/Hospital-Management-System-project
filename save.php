<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/doctors/index.php'); }
$id = (int) ($_POST['id'] ?? 0);
enforceAccess('doctors', $id ? 'edit' : 'create');
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/doctors/index.php'); }

$name = clean($_POST['name'] ?? '');
$phone = clean($_POST['phone'] ?? '');
if ($name === '' || $phone === '') { flash('error', 'Name and phone are required.'); redirect(BASE_URL . '/modules/doctors/index.php'); }

$data = [
    ':name'=>clean($_POST['name']??''),':qualification'=>clean($_POST['qualification']??''),
    ':specialization'=>clean($_POST['specialization']??''),':department'=>clean($_POST['department']??''),
    ':phone'=>clean($_POST['phone']??''),':email'=>clean($_POST['email']??''),
    ':address'=>clean($_POST['address']??''),':availability'=>clean($_POST['availability']??'available'),
    ':status'=>clean($_POST['status']??'active'),
];

$pdo = db();
try {
    if ($id > 0) {
        $data[':id'] = $id;
        $stmt = $pdo->prepare("UPDATE doctors SET name=:name, qualification=:qualification, specialization=:specialization, department=:department, phone=:phone, email=:email, address=:address, availability=:availability, status=:status WHERE id=:id");
        $stmt->execute($data);
        flash('success', "Doctor '{$data[':name']}' updated successfully.");
    } else {
        $code = generateCode('doctors', 'doctor_code', 'DOC', 3);
        $data[':code'] = $code;
        $stmt = $pdo->prepare("INSERT INTO doctors (doctor_code, name, qualification, specialization, department, phone, email, address, availability, status) VALUES (:code, :name, :qualification, :specialization, :department, :phone, :email, :address, :availability, :status)");
        $stmt->execute($data);
        flash('success', "Doctor '{$data[':name']}' added with code $code.");
    }
} catch (PDOException $ex) { flash('error', 'Could not save doctor: ' . $ex->getMessage()); }
redirect(BASE_URL . '/modules/doctors/index.php');
