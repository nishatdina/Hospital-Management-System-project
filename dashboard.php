<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['receptionist']);

$pdo = db();

$totalRegistered = (int) $pdo->query("SELECT COUNT(*) FROM patients WHERE status='active'")->fetchColumn();
$todayAppts      = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date=CURDATE()")->fetchColumn();
$pendingAppts    = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
$completedAppts  = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='completed'")->fetchColumn();

// Billing summary
$totalBills  = (int) $pdo->query("SELECT COUNT(*) FROM bills")->fetchColumn();
$unpaidBills = (int) $pdo->query("SELECT COUNT(*) FROM bills WHERE payment_status='unpaid'")->fetchColumn();
$revenue     = (float) $pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments")->fetchColumn();

// Today's appointments list
$todayList = $pdo->query("
    SELECT a.appointment_code, a.appointment_time, a.status, p.name AS patient_name, d.name AS doctor_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors  d ON d.id = a.doctor_id
    WHERE a.appointment_date = CURDATE()
    ORDER BY a.appointment_time ASC")->fetchAll();

// Recent patient registrations
$recentPatients = $pdo->query("SELECT patient_code, name, phone, gender, created_at FROM patients ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle = 'Receptionist Dashboard';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 stagger mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="fas fa-user-injured"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $totalRegistered ?>">0</div><div class="stat-label">Registered Patients</div></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card green">
            <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $todayAppts ?>">0</div><div class="stat-label">Today's Appointments</div></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card amber">
            <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $pendingAppts ?>">0</div><div class="stat-label">Pending Appointments</div></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card violet">
            <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $completedAppts ?>">0</div><div class="stat-label">Completed Appointments</div></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card table-card h-100">
            <div class="card-header"><i class="fas fa-calendar-day text-primary me-2"></i>Today's Appointments</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Time</th><th>Patient</th><th>Doctor</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if ($todayList): foreach ($todayList as $a): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= e($a['appointment_code']) ?></span></td>
                                <td><?= formatTime($a['appointment_time']) ?></td>
                                <td><?= e($a['patient_name']) ?></td>
                                <td><?= e($a['doctor_name']) ?></td>
                                <td><?= appointmentStatusBadge($a['status']) ?></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="5" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No appointments scheduled for today.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>Billing Summary</div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="text-muted">Total Bills</span><span class="fw-bold"><?= $totalBills ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="text-muted">Unpaid Bills</span><span class="badge bg-danger"><?= $unpaidBills ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2">
                    <span class="text-muted">Revenue Collected</span><span class="fw-bold text-success" data-count="<?= $revenue ?>" data-money="1">0</span>
                </div>
                <a href="<?= BASE_URL ?>/modules/billing/index.php" class="btn btn-soft w-100 mt-3"><i class="fas fa-arrow-up-right-from-square me-2"></i>Go to Billing</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="card table-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-user-plus text-primary me-2"></i>Recent Patient Registrations</span>
                <a href="<?= BASE_URL ?>/modules/patients/index.php" class="small">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Gender</th><th>Registered</th></tr></thead>
                        <tbody>
                        <?php if ($recentPatients): foreach ($recentPatients as $p): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= e($p['patient_code']) ?></span></td>
                                <td><?= e($p['name']) ?></td>
                                <td><?= e($p['phone']) ?></td>
                                <td><?= e($p['gender']) ?></td>
                                <td><?= formatDate($p['created_at']) ?></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="5" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No patients registered yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
