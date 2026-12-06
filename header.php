<?php
// Shared HTML/layout header. Pages set $pageTitle and $activeMenu before including this.
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
requireLogin();
$menu = getMenu();
$currentUser = currentUser();
$flashMessages = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dashboard') ?> &middot; <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body data-base="<?= e(BASE_URL) ?>">
<div class="app-wrapper">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
        <?php require __DIR__ . '/navbar.php'; ?>
        <main class="app-content">
            <div class="page-heading mb-4 fade-in">
                <h1 class="h3 fw-bold mb-0"><?= e($pageTitle ?? 'Dashboard') ?></h1>
                <p class="text-muted mb-0"><?= e($pageSubtitle ?? '') ?></p>
            </div>

            <?php if (!empty($flashMessages)): ?>
            <div class="flash-container">
                <?php foreach ($flashMessages as $fm): ?>
                <div class="alert alert-<?= $fm['type'] === 'error' ? 'danger' : $fm['type'] ?> alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-<?= $fm['type'] === 'success' ? 'circle-check' : ($fm['type'] === 'error' ? 'circle-exclamation' : 'circle-info') ?> me-2"></i>
                    <?= e($fm['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
