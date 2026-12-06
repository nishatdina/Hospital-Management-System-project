<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['doctor']);

$pdo = db();
$doctorId = (int) currentUser('doctor_id');

// Resolve this doctor's record (fall back to the first one if link missing)
if (!$doctorId) {
    $row = $pdo->query("SELECT id FROM doctors LIMIT 1")->fetch();
    $doctorId = $row ? (int) $row['id'] : 0;
}

$todayApptsQ    = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=:d AND appointment_date=CURDATE()");
$todayApptsQ->execute([':d' => $doctorId]); $todayAppts = (int) $todayApptsQ->fetchColumn();

$totalPatientsQ = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id=:d");
$totalPatientsQ->execute([':d' => $doctorId]); $totalPatients = (int) $totalPatientsQ->fetchColumn();

$pendingQ = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=:d AND status='pending'");
$pendingQ->execute([':d' => $doctorId]); $pendingAppts = (int) $pendingQ->fetchColumn();

$completedQ = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=:d AND status='completed'");
$completedQ->execute([':d' => $doctorId]); $completedAppts = (int) $completedQ->fetchColumn();

// Today's appointment list
$todayList = $pdo->prepare("
    SELECT a.appointment_code, a.appointment_time, a.status, p.name AS patient_name, p.patient_code
    FROM appointments a JOIN patients p ON p.id = a.patient_id
    WHERE a.doctor_id = :d AND a.appointment_date = CURDATE()
    ORDER BY a.appointment_time ASC");
$todayList->execute([':d' => $doctorId]);
$todayList = $todayList->fetchAll();

// Recent prescriptions by this doctor
$recentRx = $pdo->prepare("
    SELECT pr.prescription_code, pr.diagnosis, pr.created_at, p.name AS patient_name
    FROM prescriptions pr JOIN patients p ON p.id = pr.patient_id
    WHERE pr.doctor_id = :d ORDER BY pr.created_at DESC LIMIT 5");
$recentRx->execute([':d' => $doctorId]); $recentRx = $recentRx->fetchAll();

// Recent medical records by this doctor
$recentMr = $pdo->prepare("
    SELECT mr.record_code, mr.diagnosis, mr.created_at, p.name AS patient_name
    FROM medical_records mr JOIN patients p ON p.id = mr.patient_id
    WHERE mr.doctor_id = :d ORDER BY mr.created_at DESC LIMIT 5");
$recentMr->execute([':d' => $doctorId]); $recentMr = $recentMr->fetchAll();

$pageTitle = 'Doctor Dashboard';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 stagger mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card green">
            <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $todayAppts ?>">0</div><div class="stat-label">Today's Appointments</div></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="fas fa-user-injured"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $totalPatients ?>">0</div><div class="stat-label">Assigned Patients</div></div>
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
    <div class="col-12">
        <div class="card table-card">
            <div class="card-header"><i class="fas fa-calendar-day text-primary me-2"></i>Today's Appointment Schedule</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Time</th><th>Patient</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if ($todayList): foreach ($todayList as $a): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= e($a['appointment_code']) ?></span></td>
                                <td><?= formatTime($a['appointment_time']) ?></td>
                                <td><?= e($a['patient_name']) ?> <small class="text-muted">(<?= e($a['patient_code']) ?>)</small></td>
                                <td><?= appointmentStatusBadge($a['status']) ?></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="4" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No appointments scheduled for today.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card table-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-prescription-bottle-medical text-primary me-2"></i>Recent Prescriptions</span>
                <a href="<?= BASE_URL ?>/modules/prescriptions/index.php" class="small">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Patient</th><th>Diagnosis</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php if ($recentRx): foreach ($recentRx as $r): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= e($r['prescription_code']) ?></span></td>
                                <td><?= e($r['patient_name']) ?></td>
                                <td><?= e($r['diagnosis']) ?></td>
                                <td><?= formatDate($r['created_at']) ?></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="4" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No prescriptions yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card table-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-file-medical text-primary me-2"></i>Recent Medical Records</span>
                <a href="<?= BASE_URL ?>/modules/medical_records/index.php" class="small">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Patient</th><th>Diagnosis</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php if ($recentMr): foreach ($recentMr as $r): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= e($r['record_code']) ?></span></td>
                                <td><?= e($r['patient_name']) ?></td>
                                <td><?= e($r['diagnosis']) ?></td>
                                <td><?= formatDate($r['created_at']) ?></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="4" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No medical records yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
