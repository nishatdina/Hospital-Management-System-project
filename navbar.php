<?php
// Top navigation bar (rendered inside header.php)
$isPatient = ($currentUser['role'] ?? '') === 'patient';
?>
<header class="topbar">
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle menu">
        <i class="fas fa-bars"></i>
    </button>

    <?php if (!$isPatient): ?>
    <div class="topbar-search d-none d-md-flex">
        <i class="fas fa-magnifying-glass"></i>
        <input type="search" id="globalSearch" placeholder="Quick search patients, doctors..." class="form-control form-control-sm" aria-label="Global search">
        <div class="search-results shadow-sm" id="searchResults"></div>
    </div>
    <?php else: ?>
    <div class="topbar-title d-none d-md-flex align-items-center fw-semibold text-primary">
        <i class="fas fa-hand-holding-medical me-2"></i>Patient Portal
    </div>
    <?php endif; ?>

    <div class="topbar-actions ms-auto">
        <div class="dropdown">
            <button class="topbar-icon-btn" data-bs-toggle="dropdown" aria-label="Notifications">
                <i class="fas fa-bell"></i>
                <span class="dot-badge"></span>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm notifications-menu">
                <h6 class="dropdown-header">Notifications</h6>
                <?php if ($isPatient): ?>
                <a class="dropdown-item" href="<?= BASE_URL ?>/patient/appointments.php"><i class="fas fa-calendar-check text-primary me-2"></i>My upcoming appointments</a>
                <a class="dropdown-item" href="<?= BASE_URL ?>/patient/billing.php"><i class="fas fa-file-invoice-dollar text-warning me-2"></i>My billing &amp; payments</a>
                <?php else: ?>
                <a class="dropdown-item" href="<?= BASE_URL ?>/modules/appointments/index.php"><i class="fas fa-calendar-check text-primary me-2"></i>View today's appointments</a>
                <a class="dropdown-item" href="<?= BASE_URL ?>/modules/billing/index.php"><i class="fas fa-file-invoice-dollar text-warning me-2"></i>Unpaid bills summary</a>
                <?php endif; ?>
                <div class="dropdown-divider"></div>
                <span class="dropdown-item-text text-muted small">Logged in as <?= e(ucfirst($currentUser['role'] ?? '')) ?></span>
            </div>
        </div>

        <div class="dropdown">
            <button class="topbar-user" data-bs-toggle="dropdown">
                <span class="topbar-avatar"><?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 1)) ?></span>
                <span class="topbar-username d-none d-sm-inline"><?= e($currentUser['name'] ?? 'User') ?></span>
                <i class="fas fa-chevron-down small ms-1 d-none d-sm-inline"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm">
                <h6 class="dropdown-header"><?= e($currentUser['name'] ?? '') ?><br><small class="text-muted text-capitalize"><?= e($currentUser['role'] ?? '') ?></small></h6>
                <?php if ($isPatient): ?>
                <a class="dropdown-item" href="<?= BASE_URL ?>/patient/profile.php"><i class="fas fa-user me-2"></i>My Profile</a>
                <a class="dropdown-item" href="<?= BASE_URL ?>/patient/change_password.php"><i class="fas fa-key me-2"></i>Change Password</a>
                <?php elseif (hasAccess('users', 'view')): ?>
                <a class="dropdown-item" href="<?= BASE_URL ?>/modules/users/index.php"><i class="fas fa-users-gear me-2"></i>Manage Users</a>
                <?php endif; ?>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="<?= BASE_URL ?>/index.php"><i class="fas fa-house me-2"></i>Homepage</a>
                <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php"><i class="fas fa-right-from-bracket me-2"></i>Logout</a>
            </div>
        </div>
    </div>
</header>
