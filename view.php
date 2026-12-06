<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('medical_records', 'view');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT mr.*, p.name AS patient_name, p.patient_code, p.age, p.gender, p.blood_group, d.name AS doctor_name, d.specialization FROM medical_records mr JOIN patients p ON p.id=mr.patient_id JOIN doctors d ON d.id=mr.doctor_id WHERE mr.id=:id");
$stmt->execute([':id'=>$id]); $rec = $stmt->fetch();
if (!$rec) { flash('error', 'Record not found.'); redirect(BASE_URL . '/modules/medical_records/index.php'); }

$pageTitle = 'Medical Record';
$activeMenu = 'medical_records';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= BASE_URL ?>/modules/medical_records/index.php" class="btn btn-light"><i class="fas fa-arrow-left me-2"></i>Back</a>
    <button class="btn btn-primary" onclick="printArea('printArea')"><i class="fas fa-print me-2"></i>Print</button>
</div>
<div id="printArea">
    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div><h3 class="fw-bold text-primary mb-0"><i class="fas fa-hospital me-2"></i>Hospital Management System</h3><p class="text-muted small mb-0">Medical Record</p></div>
                <div class="text-end"><h5 class="fw-bold"><?= e($rec['record_code']) ?></h5><p class="text-muted small mb-0"><?= formatDateTime($rec['created_at']) ?></p></div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6"><p class="mb-1"><strong>Patient:</strong> <?= e($rec['patient_name']) ?> (<?= e($rec['patient_code']) ?>)</p><p class="text-muted small mb-0"><?= e($rec['gender']) ?>, <?= e($rec['age']) ?> yrs &middot; Blood: <?= e($rec['blood_group']) ?></p></div>
                <div class="col-md-6 text-md-end"><p class="mb-1"><strong>Doctor:</strong> <?= e($rec['doctor_name']) ?></p><p class="text-muted small mb-0"><?= e($rec['specialization']) ?></p></div>
            </div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label text-muted">Diagnosis</label><p><?= e($rec['diagnosis'] ?: '-') ?></p></div>
                <div class="col-md-6"><label class="form-label text-muted">Allergies</label><p><?= e($rec['allergies'] ?: '-') ?></p></div>
                <div class="col-md-6"><label class="form-label text-muted">Previous Diseases</label><p><?= e($rec['previous_diseases'] ?: '-') ?></p></div>
                <div class="col-md-6"><label class="form-label text-muted">Symptoms</label><p><?= e($rec['symptoms'] ?: '-') ?></p></div>
                <div class="col-md-6"><label class="form-label text-muted">Treatment</label><p><?= e($rec['treatment'] ?: '-') ?></p></div>
                <div class="col-md-6"><label class="form-label text-muted">Examination Notes</label><p><?= e($rec['examination_notes'] ?: '-') ?></p></div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
