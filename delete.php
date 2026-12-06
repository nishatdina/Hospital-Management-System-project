<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/billing/index.php'); }
enforceAccess('billing', 'delete');
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/billing/index.php'); }

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { flash('error', 'Invalid bill.'); redirect(BASE_URL . '/modules/billing/index.php'); }

$pdo = db();
$stmt = $pdo->prepare("SELECT bill_code FROM bills WHERE id=:id"); $stmt->execute([':id'=>$id]);
$b = $stmt->fetch();
if (!$b) { flash('error', 'Bill not found.'); redirect(BASE_URL . '/modules/billing/index.php'); }
try {
    $pdo->prepare("DELETE FROM bills WHERE id=:id")->execute([':id'=>$id]);
    flash('success', "Bill {$b['bill_code']} deleted.");
} catch (PDOException $ex) { flash('error', 'Could not delete bill.'); }
redirect(BASE_URL . '/modules/billing/index.php');
