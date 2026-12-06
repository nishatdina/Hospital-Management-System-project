<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/doctors/index.php'); }
enforceAccess('doctors', 'delete');
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/doctors/index.php'); }

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { flash('error', 'Invalid doctor record.'); redirect(BASE_URL . '/modules/doctors/index.php'); }

$pdo = db();
$stmt = $pdo->prepare("SELECT name FROM doctors WHERE id=:id"); $stmt->execute([':id'=>$id]);
$d = $stmt->fetch();
if (!$d) { flash('error', 'Doctor not found.'); redirect(BASE_URL . '/modules/doctors/index.php'); }
try {
    $del = $pdo->prepare("DELETE FROM doctors WHERE id=:id"); $del->execute([':id'=>$id]);
    flash('success', "Doctor '{$d['name']}' deleted successfully.");
} catch (PDOException $ex) { flash('error', 'Could not delete doctor (related records may exist).'); }
redirect(BASE_URL . '/modules/doctors/index.php');
