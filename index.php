<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('appointments');

$pdo = db();
$search = clean($_GET['search'] ?? '');
$statusFilter = clean($_GET['status'] ?? '');
$dateFilter = clean($_GET['date'] ?? '');
$baseUrl = BASE_URL . '/modules/appointments/index.php';

$where = " WHERE 1=1";
$params = [];
if (currentUser('role') === 'doctor') {
    $where .= " AND a.doctor_id = :did";
    $params[':did'] = (int) currentUser('doctor_id');
}
if ($search !== '') {
    $where .= " AND (p.name LIKE :s OR p.patient_code LIKE :s2 OR d.name LIKE :s3 OR a.appointment_code LIKE :s4)";
    $params[':s'] = $params[':s2'] = $params[':s3'] = $params[':s4'] = '%' . $search . '%';
}
if ($statusFilter !== '') { $where .= " AND a.status = :st"; $params[':st'] = $statusFilter; }
if ($dateFilter !== '') { $where .= " AND a.appointment_date = :dt"; $params[':dt'] = $dateFilter; }

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id $where");
$countStmt->execute($params); $total = (int) $countStmt->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1));
$paging = paginate($page, 12, $total);

$sql = "SELECT a.*, p.name AS patient_name, p.patient_code, d.name AS doctor_name, d.specialization
        FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id
        $where ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}";
$stmt = $pdo->prepare($sql); $stmt->execute($params); $appts = $stmt->fetchAll();

$patients = $pdo->query("SELECT id, patient_code, name FROM patients WHERE status='active' ORDER BY name")->fetchAll();
$doctors = $pdo->query("SELECT id, doctor_code, name, specialization FROM doctors WHERE status='active' ORDER BY name")->fetchAll();

$canEdit = hasAccess('appointments', 'edit');
$canDelete = hasAccess('appointments', 'delete');

$pageTitle = 'Appointment Management';
$activeMenu = 'appointments';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div></div>
    <?php if (hasAccess('appointments','create')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#apptModal" onclick="resetApptModal()"><i class="fas fa-plus me-2"></i>Book Appointment</button>
    <?php endif; ?>
</div>

<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <div class="search-box"><i class="fas fa-magnifying-glass"></i><input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search patient, doctor, code..."></div>
    <select class="form-select" name="status" style="max-width:160px;">
        <option value="">All Statuses</option>
        <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?><option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
    </select>
    <input type="date" class="form-control" name="date" value="<?= e($dateFilter) ?>" style="max-width:170px;">
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($search||$statusFilter||$dateFilter): ?><a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a><?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> appointment(s)</span>
</form>

<div class="card table-card fade-in">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if ($appts): foreach ($appts as $a): ?>
                    <tr>
                        <td><span class="fw-semibold text-primary"><?= e($a['appointment_code']) ?></span></td>
                        <td><?= e($a['patient_name']) ?><br><small class="text-muted"><?= e($a['patient_code']) ?></small></td>
                        <td><?= e($a['doctor_name']) ?><br><small class="text-muted"><?= e($a['specialization']) ?></small></td>
                        <td><?= formatDate($a['appointment_date']) ?></td>
                        <td><?= formatTime($a['appointment_time']) ?></td>
                        <td><?= e($a['reason']) ?></td>
                        <td>
                            <?php if ($canEdit): ?>
                            <form method="post" action="<?= BASE_URL ?>/modules/appointments/save.php?mode=status" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <select name="status" class="form-select form-select-sm appt-status" onchange="this.form.submit()">
                                    <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $a['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                            <?php else: ?>
                                <?= appointmentStatusBadge($a['status']) ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= BASE_URL ?>/modules/appointments/view.php?id=<?= $a['id'] ?>" class="btn btn-action btn-icon" title="View"><i class="fas fa-eye"></i></a>
                            <?php if ($canEdit): ?>
                            <button class="btn btn-action btn-icon" title="Edit" data-bs-toggle="modal" data-bs-target="#apptModal"
                                data-id="<?= $a['id'] ?>" data-patient="<?= e($a['patient_id']) ?>" data-doctor="<?= e($a['doctor_id']) ?>"
                                data-date="<?= e($a['appointment_date']) ?>" data-time="<?= e(date('H:i', strtotime($a['appointment_time']))) ?>"
                                data-status="<?= e($a['status']) ?>" data-reason="<?= e($a['reason']) ?>" onclick="fillApptModal(this)"><i class="fas fa-pen"></i></button>
                            <?php endif; ?>
                            <?php if ($canDelete): ?>
                            <button class="btn btn-action btn-icon danger" title="Cancel/Delete" data-delete-url="<?= BASE_URL ?>/modules/appointments/delete.php?id=<?= $a['id'] ?>" data-delete-name="<?= e($a['appointment_code']) ?>"><i class="fas fa-trash"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="8" class="empty-state"><i class="fas fa-calendar-check d-block mb-2" style="font-size:2.4rem"></i>No appointments found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?' . http_build_query(['search'=>$search,'status'=>$statusFilter,'date'=>$dateFilter])) ?></div>

<div class="modal fade" id="apptModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= BASE_URL ?>/modules/appointments/save.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" id="a_id">
                <div class="modal-header"><h5 class="modal-title" id="a_title"><i class="fas fa-calendar-plus me-2 text-primary"></i>Book Appointment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Patient *</label>
                        <select class="form-select" name="patient_id" id="a_patient" required>
                            <option value="">Select patient...</option>
                            <?php foreach ($patients as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['patient_code'].' - '.$p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Doctor *</label>
                        <select class="form-select" name="doctor_id" id="a_doctor" required>
                            <option value="">Select doctor...</option>
                            <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['doctor_code'].' - '.$d['name'].' ('.$d['specialization'].')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Date *</label><input type="date" class="form-control" name="appointment_date" id="a_date" required></div>
                    <div class="col-md-4"><label class="form-label">Time *</label><input type="time" class="form-control" name="appointment_time" id="a_time" required></div>
                    <div class="col-md-4"><label class="form-label">Status</label>
                        <select class="form-select" name="status" id="a_status">
                            <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?><option value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Reason / Notes</label><textarea class="form-control" name="reason" id="a_reason" rows="2"></textarea></div>
                </div></div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-calendar-check me-2"></i>Save Appointment</button></div>
            </form>
        </div>
    </div>
</div>
<style>.appt-status{width:auto;min-width:130px;}</style>
<script>
function resetApptModal(){document.getElementById('a_title').innerHTML='<i class="fas fa-calendar-plus me-2 text-primary"></i>Book Appointment';document.getElementById('a_id').value='';document.getElementById('a_patient').value='';document.getElementById('a_doctor').value='';document.getElementById('a_date').value='';document.getElementById('a_time').value='';document.getElementById('a_reason').value='';document.getElementById('a_status').value='pending';}
function fillApptModal(b){document.getElementById('a_title').innerHTML='<i class="fas fa-pen me-2 text-primary"></i>Edit Appointment';document.getElementById('a_id').value=b.dataset.id;document.getElementById('a_patient').value=b.dataset.patient;document.getElementById('a_doctor').value=b.dataset.doctor;document.getElementById('a_date').value=b.dataset.date;document.getElementById('a_time').value=b.dataset.time;document.getElementById('a_reason').value=b.dataset.reason;document.getElementById('a_status').value=b.dataset.status;}
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
