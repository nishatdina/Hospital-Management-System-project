<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('appointments', 'view');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT a.*, p.name AS patient_name, p.patient_code, p.phone AS patient_phone, d.name AS doctor_name, d.specialization, d.department FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id WHERE a.id=:id");
$stmt->execute([':id'=>$id]); $a = $stmt->fetch();
if (!$a) { flash('error', 'Appointment not found.'); redirect(BASE_URL . '/modules/appointments/index.php'); }

$pageTitle = 'Appointment Details';
$activeMenu = 'appointments';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= BASE_URL ?>/modules/appointments/index.php" class="btn btn-light"><i class="fas fa-arrow-left me-2"></i>Back</a>
</div>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span><i class="fas fa-calendar-check text-primary me-2"></i><?= e($a['appointment_code']) ?></span><?= appointmentStatusBadge($a['status']) ?></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label text-muted">Date</label><h5><?= formatDate($a['appointment_date']) ?></h5></div>
                    <div class="col-md-6"><label class="form-label text-muted">Time</label><h5><?= formatTime($a['appointment_time']) ?></h5></div>
                    <div class="col-12"><label class="form-label text-muted">Reason / Notes</label><p><?= e($a['reason'] ?: '-') ?></p></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-header"><i class="fas fa-user-injured text-primary me-2"></i>Patient</div><div class="card-body"><h6 class="fw-bold"><?= e($a['patient_name']) ?></h6><p class="text-muted small mb-1"><?= e($a['patient_code']) ?></p><p class="text-muted small mb-0"><i class="fas fa-phone me-1"></i><?= e($a['patient_phone']) ?></p></div></div>
        <div class="card"><div class="card-header"><i class="fas fa-user-doctor text-primary me-2"></i>Doctor</div><div class="card-body"><h6 class="fw-bold"><?= e($a['doctor_name']) ?></h6><p class="text-muted small mb-1"><?= e($a['specialization']) ?></p><p class="text-muted small mb-0"><?= e($a['department']) ?></p></div></div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
