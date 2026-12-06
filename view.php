<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('prescriptions', 'view');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT pr.*, p.name AS patient_name, p.patient_code, p.age, p.gender, d.name AS doctor_name, d.specialization FROM prescriptions pr JOIN patients p ON p.id=pr.patient_id JOIN doctors d ON d.id=pr.doctor_id WHERE pr.id=:id");
$stmt->execute([':id'=>$id]); $rx = $stmt->fetch();
if (!$rx) { flash('error', 'Prescription not found.'); redirect(BASE_URL . '/modules/prescriptions/index.php'); }

$meds = $pdo->prepare("SELECT * FROM prescription_medicines WHERE prescription_id=:id ORDER BY id");
$meds->execute([':id'=>$id]); $meds = $meds->fetchAll();

$pageTitle = 'Prescription';
$activeMenu = 'prescriptions';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= BASE_URL ?>/modules/prescriptions/index.php" class="btn btn-light"><i class="fas fa-arrow-left me-2"></i>Back</a>
    <button class="btn btn-primary" onclick="printArea('printArea')"><i class="fas fa-print me-2"></i>Print Prescription</button>
</div>

<div id="printArea">
    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div>
                    <h3 class="fw-bold text-primary mb-0"><i class="fas fa-hospital me-2"></i>Hospital Management System</h3>
                    <p class="text-muted small mb-0">Prescription Document</p>
                </div>
                <div class="text-end">
                    <h5 class="fw-bold"><?= e($rx['prescription_code']) ?></h5>
                    <p class="text-muted small mb-0"><?= formatDateTime($rx['created_at']) ?></p>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6"><p class="mb-1"><strong>Patient:</strong> <?= e($rx['patient_name']) ?> (<?= e($rx['patient_code']) ?>)</p><p class="text-muted small mb-0"><?= e($rx['gender']) ?>, <?= e($rx['age']) ?> yrs</p></div>
                <div class="col-md-6 text-md-end"><p class="mb-1"><strong>Doctor:</strong> <?= e($rx['doctor_name']) ?></p><p class="text-muted small mb-0"><?= e($rx['specialization']) ?></p></div>
            </div>
            <?php if ($rx['diagnosis']): ?><p class="mb-3"><strong>Diagnosis:</strong> <?= e($rx['diagnosis']) ?></p><?php endif; ?>
            <h6 class="fw-bold mb-2"><i class="fas fa-pills me-2 text-primary"></i>Prescribed Medicines</h6>
            <table class="table table-bordered">
                <thead class="table-light"><tr><th>#</th><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th></tr></thead>
                <tbody>
                <?php if ($meds): $i=1; foreach ($meds as $m): ?>
                    <tr><td><?= $i++ ?></td><td><?= e($m['medicine_name']) ?></td><td><?= e($m['dosage']) ?></td><td><?= e($m['frequency']) ?></td><td><?= e($m['duration']) ?></td><td><?= e($m['instructions']) ?></td></tr>
                <?php endforeach; else: ?><tr><td colspan="6" class="text-center text-muted">No medicines prescribed.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <?php if ($rx['notes']): ?><p class="mt-3"><strong>Notes:</strong> <?= e($rx['notes']) ?></p><?php endif; ?>
            <div class="row mt-5">
                <div class="col-6"></div>
                <div class="col-6 text-center"><p style="border-top:1px solid #333;display:inline-block;padding-top:6px;min-width:200px;"><?= e($rx['doctor_name']) ?></p><p class="small text-muted">Doctor's Signature</p></div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
