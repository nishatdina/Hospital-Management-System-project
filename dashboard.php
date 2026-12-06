<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['patient']);

$pid = (int) currentUser('patient_id');
if ($pid <= 0) {
    flash('error', 'Your account is not linked to a patient record. Please contact administration.');
    redirect(BASE_URL . '/logout.php');
}

$pdo = db();

// Patient record
$patient = $pdo->prepare("SELECT * FROM patients WHERE id = :id");
$patient->execute([':id' => $pid]); $patient = $patient->fetch();

// Statistics
$upcomingQ = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id=:p AND status IN ('pending','confirmed') AND appointment_date >= CURDATE()");
$upcomingQ->execute([':p' => $pid]); $upcoming = (int) $upcomingQ->fetchColumn();

$totalApptQ = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id=:p");
$totalApptQ->execute([':p' => $pid]); $totalAppt = (int) $totalApptQ->fetchColumn();

$rxQ = $pdo->prepare("SELECT COUNT(*) FROM prescriptions WHERE patient_id=:p");
$rxQ->execute([':p' => $pid]); $rxCount = (int) $rxQ->fetchColumn();

$mrQ = $pdo->prepare("SELECT COUNT(*) FROM medical_records WHERE patient_id=:p");
$mrQ->execute([':p' => $pid]); $mrCount = (int) $mrQ->fetchColumn();

$unpaidQ = $pdo->prepare("SELECT COUNT(*) FROM bills WHERE patient_id=:p AND payment_status='unpaid'");
$unpaidQ->execute([':p' => $pid]); $unpaid = (int) $unpaidQ->fetchColumn();

$outstandingQ = $pdo->prepare(
    "SELECT COALESCE(SUM(b.final_amount), 0) - COALESCE(SUM(pay_total.paid), 0)
     FROM bills b
     LEFT JOIN (
         SELECT bx.id AS bill_id, SUM(py.amount_paid) AS paid
         FROM payments py
         JOIN bills bx ON bx.id = py.bill_id
         WHERE bx.patient_id = :p1
         GROUP BY bx.id
     ) pay_total ON pay_total.bill_id = b.id
     WHERE b.patient_id = :p2"
);
$outstandingQ->execute([':p1' => $pid, ':p2' => $pid]);
$outstanding = max(0, (float) $outstandingQ->fetchColumn());

// Upcoming appointments
$upcomingList = $pdo->prepare("SELECT a.*, d.name AS doctor_name, d.specialization FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.patient_id=:p AND a.status IN ('pending','confirmed') AND a.appointment_date >= CURDATE() ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 5");
$upcomingList->execute([':p' => $pid]); $upcomingList = $upcomingList->fetchAll();

// Recent prescriptions
$recentRx = $pdo->prepare("SELECT pr.*, d.name AS doctor_name FROM prescriptions pr JOIN doctors d ON d.id=pr.doctor_id WHERE pr.patient_id=:p ORDER BY pr.created_at DESC LIMIT 4");
$recentRx->execute([':p' => $pid]); $recentRx = $recentRx->fetchAll();

$pageTitle = 'My Dashboard';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4" style="background:linear-gradient(120deg,#10305c,#1d6fd6);color:#fff;">
            <div class="card-body d-flex align-items-center gap-3 flex-wrap">
                <div class="rounded-circle d-grid" style="width:56px;height:56px;background:rgba(255,255,255,.18);place-items:center;font-size:1.6rem;font-weight:700;"><?= strtoupper(substr($patient['name'] ?? 'P', 0, 1)) ?></div>
                <div class="flex-grow-1">
                    <h4 class="mb-0 fw-bold">Welcome, <?= e($patient['name'] ?? 'Patient') ?>!</h4>
                    <p class="mb-0 opacity-75 small">Patient Code: <?= e($patient['patient_code'] ?? '-') ?> &middot; <?= e($patient['gender'] ?? '') ?>, <?= e($patient['age'] ?? '-') ?> yrs</p>
                </div>
                <a href="<?= BASE_URL ?>/patient/appointments.php" class="btn btn-light"><i class="fas fa-calendar-plus me-2"></i>Book Appointment</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 stagger mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card green"><div class="stat-icon"><i class="fas fa-calendar-day"></i></div><div class="stat-info"><div class="stat-value" data-count="<?= $upcoming ?>">0</div><div class="stat-label">Upcoming Appointments</div></div></div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card blue"><div class="stat-icon"><i class="fas fa-calendar-check"></i></div><div class="stat-info"><div class="stat-value" data-count="<?= $totalAppt ?>">0</div><div class="stat-label">Total Appointments</div></div></div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card violet"><div class="stat-icon"><i class="fas fa-prescription-bottle-medical"></i></div><div class="stat-info"><div class="stat-value" data-count="<?= $rxCount ?>">0</div><div class="stat-label">Prescriptions</div></div></div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card amber"><div class="stat-icon"><i class="fas fa-file-medical"></i></div><div class="stat-info"><div class="stat-value" data-count="<?= $mrCount ?>">0</div><div class="stat-label">Medical Records</div></div></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card table-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-calendar-day text-primary me-2"></i>Upcoming Appointments</span>
                <a href="<?= BASE_URL ?>/patient/appointments.php" class="btn btn-soft btn-sm">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($upcomingList): foreach ($upcomingList as $a): ?>
                        <tr><td><?= formatDate($a['appointment_date']) ?></td><td><?= formatTime($a['appointment_time']) ?></td><td><?= e($a['doctor_name']) ?><br><small class="text-muted"><?= e($a['specialization']) ?></small></td><td><?= appointmentStatusBadge($a['status']) ?></td></tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No upcoming appointments.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>Billing Summary</div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom"><span class="text-muted">Unpaid Bills</span><span class="badge bg-danger"><?= $unpaid ?></span></div>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom"><span class="text-muted">Outstanding Balance</span><span class="fw-bold text-danger"><?= formatMoney($outstanding) ?></span></div>
                <a href="<?= BASE_URL ?>/patient/billing.php" class="btn btn-soft w-100 mt-3"><i class="fas fa-arrow-up-right-from-square me-2"></i>View Bills</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="card table-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-prescription-bottle-medical text-primary me-2"></i>Recent Prescriptions</span>
                <a href="<?= BASE_URL ?>/patient/prescriptions.php" class="btn btn-soft btn-sm">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Code</th><th>Doctor</th><th>Diagnosis</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php if ($recentRx): foreach ($recentRx as $r): ?>
                        <tr><td><span class="fw-semibold text-primary"><?= e($r['prescription_code']) ?></span></td><td><?= e($r['doctor_name']) ?></td><td><?= e($r['diagnosis']) ?></td><td><?= formatDate($r['created_at']) ?></td></tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No prescriptions yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
