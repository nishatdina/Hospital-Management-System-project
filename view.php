<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('patients', 'view');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id=:id");
$stmt->execute([':id' => $id]);
$patient = $stmt->fetch();
if (!$patient) {
    flash('error', 'Patient not found.');
    redirect(BASE_URL . '/modules/patients/index.php');
}

$appts = $pdo->prepare("SELECT a.*, d.name AS doctor_name FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.patient_id=:id ORDER BY a.appointment_date DESC");
$appts->execute([':id' => $id]); $appts = $appts->fetchAll();

$rx = $pdo->prepare("SELECT pr.*, d.name AS doctor_name FROM prescriptions pr JOIN doctors d ON d.id=pr.doctor_id WHERE pr.patient_id=:id ORDER BY pr.created_at DESC");
$rx->execute([':id' => $id]); $rx = $rx->fetchAll();

$mr = $pdo->prepare("SELECT mr.*, d.name AS doctor_name FROM medical_records mr JOIN doctors d ON d.id=mr.doctor_id WHERE mr.patient_id=:id ORDER BY mr.created_at DESC");
$mr->execute([':id' => $id]); $mr = $mr->fetchAll();

$bills = $pdo->prepare("SELECT * FROM bills WHERE patient_id=:id ORDER BY created_at DESC");
$bills->execute([':id' => $id]); $bills = $bills->fetchAll();

$pageTitle = 'Patient Profile';
$activeMenu = 'patients';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= BASE_URL ?>/modules/patients/index.php" class="btn btn-light"><i class="fas fa-arrow-left me-2"></i>Back</a>
    <div>
        <?php if (hasAccess('patients','edit')): ?>
        <a href="<?= BASE_URL ?>/modules/patients/index.php" class="btn btn-soft"><i class="fas fa-pen me-2"></i>Edit (from list)</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center mb-3">
            <div class="card-body">
                <div class="mx-auto mb-3" style="width:84px;height:84px;border-radius:50%;background:var(--primary-light);color:var(--primary);display:grid;place-items:center;font-size:2rem;font-weight:700;"><?= strtoupper(substr($patient['name'], 0, 1)) ?></div>
                <h4 class="fw-bold mb-1"><?= e($patient['name']) ?></h4>
                <p class="text-muted mb-2"><?= e($patient['patient_code']) ?> &middot; <?= e($patient['gender']) ?>, <?= e($patient['age']) ?> yrs</p>
                <span class="badge <?= $patient['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst(e($patient['status'])) ?></span>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><i class="fas fa-id-card text-primary me-2"></i>Personal Information</div>
            <div class="card-body">
                <ul class="list-unstyled mb-0 info-list">
                    <li><i class="fas fa-phone me-2 text-muted"></i><?= e($patient['phone']) ?></li>
                    <li><i class="fas fa-envelope me-2 text-muted"></i><?= e($patient['email'] ?: '-') ?></li>
                    <li><i class="fas fa-location-dot me-2 text-muted"></i><?= e($patient['address'] ?: '-') ?></li>
                    <li><i class="fas fa-droplet me-2 text-muted"></i>Blood Group: <strong><?= e($patient['blood_group']) ?></strong></li>
                    <li><i class="fas fa-circle-exclamation me-2 text-muted"></i>Emergency: <?= e($patient['emergency_contact'] ?: '-') ?></li>
                    <li><i class="fas fa-calendar-plus me-2 text-muted"></i>Registered: <?= formatDate($patient['created_at']) ?></li>
                </ul>
                <?php if ($patient['notes']): ?><hr><p class="text-muted small mb-0"><strong>Notes:</strong> <?= e($patient['notes']) ?></p><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabAppt">Appointments <span class="badge bg-light text-dark"><?= count($appts) ?></span></button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabRx">Prescriptions <span class="badge bg-light text-dark"><?= count($rx) ?></span></button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMr">Medical Records <span class="badge bg-light text-dark"><?= count($mr) ?></span></button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBill">Bills <span class="badge bg-light text-dark"><?= count($bills) ?></span></button></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabAppt">
                <div class="card table-card"><div class="card-body p-0">
                    <div class="table-responsive"><table class="table mb-0 align-middle">
                        <thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Reason</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if ($appts): foreach ($appts as $a): ?>
                            <tr><td><?= formatDate($a['appointment_date']) ?></td><td><?= formatTime($a['appointment_time']) ?></td><td><?= e($a['doctor_name']) ?></td><td><?= e($a['reason']) ?></td><td><?= appointmentStatusBadge($a['status']) ?></td></tr>
                        <?php endforeach; else: ?><tr><td colspan="5" class="empty-state">No appointments.</td></tr><?php endif; ?>
                        </tbody>
                    </table></div>
                </div></div>
            </div>
            <div class="tab-pane fade" id="tabRx">
                <div class="card table-card"><div class="card-body p-0">
                    <div class="table-responsive"><table class="table mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Doctor</th><th>Diagnosis</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                        <?php if ($rx): foreach ($rx as $r): ?>
                            <tr><td><span class="fw-semibold text-primary"><?= e($r['prescription_code']) ?></span></td><td><?= e($r['doctor_name']) ?></td><td><?= e($r['diagnosis']) ?></td><td><?= formatDate($r['created_at']) ?></td><td><a href="<?= BASE_URL ?>/modules/prescriptions/view.php?id=<?= $r['id'] ?>" class="btn btn-action btn-icon"><i class="fas fa-eye"></i></a></td></tr>
                        <?php endforeach; else: ?><tr><td colspan="5" class="empty-state">No prescriptions.</td></tr><?php endif; ?>
                        </tbody>
                    </table></div>
                </div></div>
            </div>
            <div class="tab-pane fade" id="tabMr">
                <div class="card table-card"><div class="card-body p-0">
                    <div class="table-responsive"><table class="table mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Doctor</th><th>Diagnosis</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php if ($mr): foreach ($mr as $r): ?>
                            <tr><td><span class="fw-semibold text-primary"><?= e($r['record_code']) ?></span></td><td><?= e($r['doctor_name']) ?></td><td><?= e($r['diagnosis']) ?></td><td><?= formatDate($r['created_at']) ?></td></tr>
                        <?php endforeach; else: ?><tr><td colspan="4" class="empty-state">No medical records.</td></tr><?php endif; ?>
                        </tbody>
                    </table></div>
                </div></div>
            </div>
            <div class="tab-pane fade" id="tabBill">
                <div class="card table-card"><div class="card-body p-0">
                    <div class="table-responsive"><table class="table mb-0 align-middle">
                        <thead><tr><th>Code</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                        <?php if ($bills): foreach ($bills as $b): ?>
                            <tr><td><span class="fw-semibold text-primary"><?= e($b['bill_code']) ?></span></td><td><?= formatMoney($b['final_amount']) ?></td><td><?= paymentStatusBadge($b['payment_status']) ?></td><td><?= formatDate($b['created_at']) ?></td><td><a href="<?= BASE_URL ?>/modules/billing/view.php?id=<?= $b['id'] ?>" class="btn btn-action btn-icon"><i class="fas fa-eye"></i></a></td></tr>
                        <?php endforeach; else: ?><tr><td colspan="5" class="empty-state">No bills.</td></tr><?php endif; ?>
                        </tbody>
                    </table></div>
                </div></div>
            </div>
        </div>
    </div>
</div>
<style>.info-list li{padding:7px 0;border-bottom:1px solid var(--border);font-size:.9rem;}.info-list li:last-child{border:0;}</style>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
