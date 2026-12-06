<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/users/index.php'); }
enforceAccess('users', 'delete');
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/users/index.php'); }

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { flash('error', 'Invalid user.'); redirect(BASE_URL . '/modules/users/index.php'); }
if ($id === (int) currentUser('id')) { flash('error', 'You cannot delete your own account.'); redirect(BASE_URL . '/modules/users/index.php'); }

$pdo = db();
$stmt = $pdo->prepare("SELECT username FROM users WHERE id=:id"); $stmt->execute([':id'=>$id]);
$u = $stmt->fetch();
if (!$u) { flash('error', 'User not found.'); redirect(BASE_URL . '/modules/users/index.php'); }
try {
    $pdo->prepare("DELETE FROM users WHERE id=:id")->execute([':id'=>$id]);
    flash('success', "User '{$u['username']}' deleted.");
} catch (PDOException $ex) { flash('error', 'Could not delete user.'); }
redirect(BASE_URL . '/modules/users/index.php');
