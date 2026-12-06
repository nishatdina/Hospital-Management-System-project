<?php
// Sidebar navigation (rendered inside header.php)
$activeMenu = $activeMenu ?? '';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon"><i class="fas fa-hospital"></i></span>
        <span class="brand-text">HMS<span class="brand-dot">.</span></span>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <?php foreach ($menu as $item): ?>
        <?php if ($item['key'] === 'patients' && $menu[0]['key'] !== 'patients'): ?>
        <div class="nav-section-label mt-3">Management</div>
        <?php endif; ?>
        <a href="<?= e($item['url']) ?>" class="nav-link-item <?= isMenuActive($item['key'], $activeMenu) ?>">
            <i class="fas <?= e($item['icon']) ?> nav-icon"></i>
            <span><?= e($item['label']) ?></span>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 1)) ?></div>
            <div class="user-meta">
                <div class="user-name"><?= e($currentUser['name'] ?? 'User') ?></div>
                <div class="user-role"><?= e(ucfirst($currentUser['role'] ?? '')) ?></div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="logout-btn" title="Logout">
            <i class="fas fa-right-from-bracket"></i>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
