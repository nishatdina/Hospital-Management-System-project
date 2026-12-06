<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/medical_records/index.php'); }
enforceAccess('medical_records', 'delete');
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/medical_records/index.php'); }

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { flash('error', 'Invalid record.'); redirect(BASE_URL . '/modules/medical_records/index.php'); }

$pdo = db();
$stmt = $pdo->prepare("SELECT record_code FROM medical_records WHERE id=:id"); $stmt->execute([':id'=>$id]);
$r = $stmt->fetch();
if (!$r) { flash('error', 'Record not found.'); redirect(BASE_URL . '/modules/medical_records/index.php'); }
try {
    $pdo->prepare("DELETE FROM medical_records WHERE id=:id")->execute([':id'=>$id]);
    flash('success', "Medical record {$r['record_code']} deleted.");
} catch (PDOException $ex) { flash('error', 'Could not delete record.'); }
redirect(BASE_URL . '/modules/medical_records/index.php');
