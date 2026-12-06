<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/prescriptions/index.php'); }
enforceAccess('prescriptions', 'delete');
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/prescriptions/index.php'); }

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { flash('error', 'Invalid prescription.'); redirect(BASE_URL . '/modules/prescriptions/index.php'); }

$pdo = db();
$stmt = $pdo->prepare("SELECT prescription_code FROM prescriptions WHERE id=:id"); $stmt->execute([':id'=>$id]);
$r = $stmt->fetch();
if (!$r) { flash('error', 'Prescription not found.'); redirect(BASE_URL . '/modules/prescriptions/index.php'); }
try {
    $pdo->prepare("DELETE FROM prescriptions WHERE id=:id")->execute([':id'=>$id]);
    flash('success', "Prescription {$r['prescription_code']} deleted.");
} catch (PDOException $ex) { flash('error', 'Could not delete prescription.'); }
redirect(BASE_URL . '/modules/prescriptions/index.php');
