<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$pdo = db();

// --- Statistics ---
$totalPatients    = (int) $pdo->query("SELECT COUNT(*) FROM patients WHERE status='active'")->fetchColumn();
$totalDoctors     = (int) $pdo->query("SELECT COUNT(*) FROM doctors WHERE status='active'")->fetchColumn();
$totalAppointments= (int) $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$totalPrescriptions = (int) $pdo->query("SELECT COUNT(*) FROM prescriptions")->fetchColumn();
$totalMedRecords  = (int) $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
$totalRevenue     = (float) $pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments")->fetchColumn();

// Appointment statistics by status (for chart)
$statusRows = $pdo->query("SELECT status, COUNT(*) AS c FROM appointments GROUP BY status")->fetchAll();
$statusCounts = ['pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0];
foreach ($statusRows as $r) { $statusCounts[$r['status']] = (int) $r['c']; }

// Recent appointments
$recentAppts = $pdo->query("
    SELECT a.appointment_code, a.appointment_date, a.appointment_time, a.status,
           p.name AS patient_name, p.patient_code, d.name AS doctor_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors  d ON d.id = a.doctor_id
    ORDER BY a.created_at DESC LIMIT 6")->fetchAll();

// Recent patients
$recentPatients = $pdo->query("
    SELECT patient_code, name, age, gender, phone, created_at
    FROM patients ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle = 'Admin Dashboard';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 stagger mb-4">
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="fas fa-user-injured"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $totalPatients ?>">0</div><div class="stat-label">Total Patients</div></div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="stat-card teal">
            <div class="stat-icon"><i class="fas fa-user-doctor"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $totalDoctors ?>">0</div><div class="stat-label">Total Doctors</div></div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="stat-card green">
            <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $totalAppointments ?>">0</div><div class="stat-label">Appointments</div></div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="stat-card violet">
            <div class="stat-icon"><i class="fas fa-prescription-bottle-medical"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $totalPrescriptions ?>">0</div><div class="stat-label">Prescriptions</div></div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="stat-card amber">
            <div class="stat-icon"><i class="fas fa-file-medical"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $totalMedRecords ?>">0</div><div class="stat-label">Medical Records</div></div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="stat-card rose">
            <div class="stat-icon"><i class="fas fa-sack-dollar"></i></div>
            <div class="stat-info"><div class="stat-value" data-count="<?= $totalRevenue ?>" data-money="1">0</div><div class="stat-label">Total Revenue</div></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card table-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-clock-rotate-left text-primary me-2"></i>Recent Appointments</span>
                <a href="<?= BASE_URL ?>/modules/appointments/index.php" class="btn btn-soft btn-sm">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if ($recentAppts): foreach ($recentAppts as $a): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= e($a['appointment_code']) ?></span></td>
                                <td><?= e($a['patient_name']) ?><br><small class="text-muted"><?= e($a['patient_code']) ?></small></td>
                                <td><?= e($a['doctor_name']) ?></td>
                                <td><?= formatDate($a['appointment_date']) ?></td>
                                <td><?= formatTime($a['appointment_time']) ?></td>
                                <td><?= appointmentStatusBadge($a['status']) ?></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="6" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No appointments yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="fas fa-chart-pie text-primary me-2"></i>Appointment Statistics</div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="statusChart" height="240"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="card table-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-user-plus text-primary me-2"></i>Recent Patient Registrations</span>
                <a href="<?= BASE_URL ?>/modules/patients/index.php" class="btn btn-soft btn-sm">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Name</th><th>Age</th><th>Gender</th><th>Phone</th><th>Registered</th></tr></thead>
                        <tbody>
                        <?php if ($recentPatients): foreach ($recentPatients as $p): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary"><?= e($p['patient_code']) ?></span></td>
                                <td><?= e($p['name']) ?></td>
                                <td><?= e($p['age']) ?></td>
                                <td><?= e($p['gender']) ?></td>
                                <td><?= e($p['phone']) ?></td>
                                <td><?= formatDate($p['created_at']) ?></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="6" class="empty-state"><i class="fas fa-inbox d-block mb-2"></i>No patients yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Confirmed', 'Completed', 'Cancelled'],
        datasets: [{
            data: [<?= $statusCounts['pending'] ?>, <?= $statusCounts['confirmed'] ?>, <?= $statusCounts['completed'] ?>, <?= $statusCounts['cancelled'] ?>],
            backgroundColor: ['#f4a93b', '#1d6fd6', '#2fa84f', '#e5484d'],
            borderWidth: 0
        }]
    },
    options: { plugins: { legend: { position: 'bottom' } }, cutout: '62%' }
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
