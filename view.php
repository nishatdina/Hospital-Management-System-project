<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('doctors', 'view');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM doctors WHERE id=:id"); $stmt->execute([':id'=>$id]);
$doctor = $stmt->fetch();
if (!$doctor) { flash('error', 'Doctor not found.'); redirect(BASE_URL . '/modules/doctors/index.php'); }

$apptCountQ = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=:id");
$apptCountQ->execute([':id'=>$id]); $apptCount = (int) $apptCountQ->fetchColumn();
$completedQ = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=:id AND status='completed'");
$completedQ->execute([':id'=>$id]); $completed = (int) $completedQ->fetchColumn();

$appts = $pdo->prepare("SELECT a.*, p.name AS patient_name, p.patient_code FROM appointments a JOIN patients p ON p.id=a.patient_id WHERE a.doctor_id=:id ORDER BY a.appointment_date DESC LIMIT 10");
$appts->execute([':id'=>$id]); $appts = $appts->fetchAll();

$pageTitle = 'Doctor Profile';
$activeMenu = 'doctors';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= BASE_URL ?>/modules/doctors/index.php" class="btn btn-light"><i class="fas fa-arrow-left me-2"></i>Back</a>
</div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center mb-3">
            <div class="card-body">
                <div class="mx-auto mb-3" style="width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,#2dd4bf,#17c3b2);color:#fff;display:grid;place-items:center;font-size:2rem;font-weight:700;"><?= strtoupper(substr($doctor['name'],0,1)) ?></div>
                <h4 class="fw-bold mb-1"><?= e($doctor['name']) ?></h4>
                <p class="text-muted mb-2"><?= e($doctor['qualification']) ?></p>
                <?= availabilityBadge($doctor['availability']) ?>
            </div>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-6"><div class="card stat-card blue"><div class="stat-icon" style="width:46px;height:46px;font-size:1rem"><i class="fas fa-calendar-check"></i></div><div class="stat-info"><div class="stat-value"><?= $apptCount ?></div><div class="stat-label">Appointments</div></div></div></div>
            <div class="col-6"><div class="card stat-card green"><div class="stat-icon" style="width:46px;height:46px;font-size:1rem"><i class="fas fa-circle-check"></i></div><div class="stat-info"><div class="stat-value"><?= $completed ?></div><div class="stat-label">Completed</div></div></div></div>
        </div>
        <div class="card">
            <div class="card-header"><i class="fas fa-id-card text-primary me-2"></i>Contact Information</div>
            <div class="card-body">
                <ul class="list-unstyled mb-0" style="font-size:.9rem;">
                    <li class="mb-2"><i class="fas fa-stethoscope me-2 text-muted"></i><?= e($doctor['specialization']) ?></li>
                    <li class="mb-2"><i class="fas fa-hospital me-2 text-muted"></i><?= e($doctor['department']) ?></li>
                    <li class="mb-2"><i class="fas fa-phone me-2 text-muted"></i><?= e($doctor['phone']) ?></li>
                    <li class="mb-2"><i class="fas fa-envelope me-2 text-muted"></i><?= e($doctor['email']) ?></li>
                    <li class="mb-2"><i class="fas fa-location-dot me-2 text-muted"></i><?= e($doctor['address']) ?></li>
                    <li><i class="fas fa-calendar-plus me-2 text-muted"></i><?= formatDate($doctor['created_at']) ?></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card table-card">
            <div class="card-header"><i class="fas fa-calendar-check text-primary me-2"></i>Recent Appointments</div>
            <div class="card-body p-0">
                <div class="table-responsive"><table class="table mb-0 align-middle">
                    <thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Reason</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($appts): foreach ($appts as $a): ?>
                        <tr><td><?= formatDate($a['appointment_date']) ?></td><td><?= formatTime($a['appointment_time']) ?></td><td><?= e($a['patient_name']) ?><br><small class="text-muted"><?= e($a['patient_code']) ?></small></td><td><?= e($a['reason']) ?></td><td><?= appointmentStatusBadge($a['status']) ?></td></tr>
                    <?php endforeach; else: ?><tr><td colspan="5" class="empty-state">No appointments.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
