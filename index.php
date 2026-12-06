<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('prescriptions', 'view');

$pdo = db();
$search = clean($_GET['search'] ?? '');
$baseUrl = BASE_URL . '/modules/prescriptions/index.php';

$where = " WHERE 1=1"; $params = [];
if (currentUser('role') === 'doctor') {
    $where .= " AND pr.doctor_id = :did";
    $params[':did'] = (int) currentUser('doctor_id');
}
if ($search !== '') {
    $where .= " AND (pr.prescription_code LIKE :s OR pr.diagnosis LIKE :s2 OR p.name LIKE :s3 OR d.name LIKE :s4)";
    $params[':s'] = $params[':s2'] = $params[':s3'] = $params[':s4'] = '%' . $search . '%';
}
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM prescriptions pr JOIN patients p ON p.id=pr.patient_id JOIN doctors d ON d.id=pr.doctor_id $where");
$countStmt->execute($params); $total = (int) $countStmt->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1)); $paging = paginate($page, 10, $total);

$sql = "SELECT pr.*, p.name AS patient_name, p.patient_code, d.name AS doctor_name FROM prescriptions pr JOIN patients p ON p.id=pr.patient_id JOIN doctors d ON d.id=pr.doctor_id $where ORDER BY pr.created_at DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}";
$stmt = $pdo->prepare($sql); $stmt->execute($params); $prescriptions = $stmt->fetchAll();

// Load medicines for the listed prescriptions (grouped)
$medMap = [];
if ($prescriptions) {
    $ids = array_column($prescriptions, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $mStmt = $pdo->prepare("SELECT * FROM prescription_medicines WHERE prescription_id IN ($in)");
    $mStmt->execute($ids); $meds = $mStmt->fetchAll();
    foreach ($meds as $m) { $medMap[$m['prescription_id']][] = $m; }
}

$patients = $pdo->query("SELECT id, patient_code, name FROM patients WHERE status='active' ORDER BY name")->fetchAll();
$doctors = $pdo->query("SELECT id, doctor_code, name FROM doctors WHERE status='active' ORDER BY name")->fetchAll();
$appts = $pdo->query("SELECT a.id, a.appointment_code, p.name AS patient_name FROM appointments a JOIN patients p ON p.id=a.patient_id ORDER BY a.appointment_date DESC LIMIT 50")->fetchAll();

$canEdit = hasAccess('prescriptions', 'edit');
$canDelete = hasAccess('prescriptions', 'delete');
$currentDoctorId = (int) currentUser('doctor_id');

$pageTitle = 'Prescription Management';
$activeMenu = 'prescriptions';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div></div>
    <?php if (hasAccess('prescriptions','create')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#rxModal" onclick="resetRxModal()"><i class="fas fa-plus me-2"></i>New Prescription</button>
    <?php endif; ?>
</div>

<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <div class="search-box"><i class="fas fa-magnifying-glass"></i><input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search code, diagnosis, patient, doctor..."></div>
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($search): ?><a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a><?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> prescription(s)</span>
</form>

<div class="card table-card fade-in"><div class="card-body p-0">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Diagnosis</th><th>Medicines</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php if ($prescriptions): foreach ($prescriptions as $r): ?>
            <tr>
                <td><span class="fw-semibold text-primary"><?= e($r['prescription_code']) ?></span></td>
                <td><?= e($r['patient_name']) ?><br><small class="text-muted"><?= e($r['patient_code']) ?></small></td>
                <td><?= e($r['doctor_name']) ?></td>
                <td><?= e($r['diagnosis']) ?></td>
                <td><span class="badge bg-light text-dark"><?= count($medMap[$r['id']] ?? 0) ?> item(s)</span></td>
                <td><?= formatDate($r['created_at']) ?></td>
                <td class="text-end">
                    <a href="<?= BASE_URL ?>/modules/prescriptions/view.php?id=<?= $r['id'] ?>" class="btn btn-action btn-icon" title="View / Print"><i class="fas fa-eye"></i></a>
                    <?php if ($canEdit): ?>
                    <button class="btn btn-action btn-icon" title="Edit" data-bs-toggle="modal" data-bs-target="#rxModal"
                        data-id="<?= $r['id'] ?>" data-patient="<?= e($r['patient_id']) ?>" data-doctor="<?= e($r['doctor_id']) ?>"
                        data-appt="<?= e($r['appointment_id']) ?>" data-diagnosis="<?= e($r['diagnosis']) ?>" data-notes="<?= e($r['notes']) ?>"
                        data-medicines="<?= htmlspecialchars(json_encode($medMap[$r['id']] ?? []), ENT_QUOTES) ?>" onclick="fillRxModal(this)"><i class="fas fa-pen"></i></button>
                    <?php endif; ?>
                    <?php if ($canDelete): ?>
                    <button class="btn btn-action btn-icon danger" title="Delete" data-delete-url="<?= BASE_URL ?>/modules/prescriptions/delete.php?id=<?= $r['id'] ?>" data-delete-name="<?= e($r['prescription_code']) ?>"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="7" class="empty-state"><i class="fas fa-prescription-bottle-medical d-block mb-2" style="font-size:2.4rem"></i>No prescriptions found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?search=' . urlencode($search)) ?></div>

<div class="modal fade" id="rxModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="post" action="<?= BASE_URL ?>/modules/prescriptions/save.php" id="rxForm">
                <?= csrfField() ?>
                <input type="hidden" name="id" id="rx_id">
                <div class="modal-header"><h5 class="modal-title" id="rx_title"><i class="fas fa-prescription-bottle-medical me-2 text-primary"></i>New Prescription</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Patient *</label>
                        <select class="form-select" name="patient_id" id="rx_patient" required>
                            <option value="">Select patient...</option>
                            <?php foreach ($patients as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['patient_code'].' - '.$p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Doctor *</label>
                        <select class="form-select" name="doctor_id" id="rx_doctor" required>
                            <option value="">Select doctor...</option>
                            <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['doctor_code'].' - '.$d['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Appointment</label>
                        <select class="form-select" name="appointment_id" id="rx_appt"><option value="">None</option>
                            <?php foreach ($appts as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['appointment_code'].' - '.$a['patient_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Diagnosis</label><input type="text" class="form-control" name="diagnosis" id="rx_diagnosis"></div>
                    <div class="col-md-6"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" id="rx_notes"></div>
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0"><i class="fas fa-pills text-primary me-1"></i>Medicines</label>
                            <button type="button" class="btn btn-soft btn-sm" onclick="addMedRow()"><i class="fas fa-plus me-1"></i>Add Medicine</button>
                        </div>
                        <div class="table-responsive"><table class="table table-bordered align-middle" id="medTable">
                            <thead class="table-light"><tr><th>Medicine Name</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th><th style="width:40px"></th></tr></thead>
                            <tbody id="medBody"></tbody>
                        </table></div>
                    </div>
                </div></div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Prescription</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function medRowHtml(vals){
    vals = vals || {name:'',dosage:'',frequency:'',duration:'',instructions:''};
    return '<tr>' +
        '<td><input type="text" class="form-control form-control-sm" name="medicine_name[]" value="'+escAttr(vals.name)+'" placeholder="e.g. Paracetamol" required></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="dosage[]" value="'+escAttr(vals.dosage)+'" placeholder="500 mg"></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="frequency[]" value="'+escAttr(vals.frequency)+'" placeholder="3x daily"></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="duration[]" value="'+escAttr(vals.duration)+'" placeholder="5 days"></td>' +
        '<td><input type="text" class="form-control form-control-sm" name="instructions[]" value="'+escAttr(vals.instructions)+'" placeholder="After meals"></td>' +
        '<td><button type="button" class="btn btn-action btn-icon danger" onclick="this.closest(\'tr\').remove()"><i class="fas fa-xmark"></i></button></td>' +
        '</tr>';
}
function escAttr(s){var d=document.createElement('div');d.textContent=s==null?'':s;return d.innerHTML;}
function addMedRow(vals){document.getElementById('medBody').insertAdjacentHTML('beforeend', medRowHtml(vals));}
function resetRxModal(){
    document.getElementById('rx_title').innerHTML='<i class="fas fa-prescription-bottle-medical me-2 text-primary"></i>New Prescription';
    document.getElementById('rx_id').value='';document.getElementById('rx_patient').value='';
    document.getElementById('rx_doctor').value='<?= $currentDoctorId ?: '' ?>';
    document.getElementById('rx_appt').value='';document.getElementById('rx_diagnosis').value='';document.getElementById('rx_notes').value='';
    document.getElementById('medBody').innerHTML='';addMedRow();
}
function fillRxModal(b){
    document.getElementById('rx_title').innerHTML='<i class="fas fa-pen me-2 text-primary"></i>Edit Prescription';
    document.getElementById('rx_id').value=b.dataset.id;
    document.getElementById('rx_patient').value=b.dataset.patient;
    document.getElementById('rx_doctor').value=b.dataset.doctor;
    document.getElementById('rx_appt').value=b.dataset.appt;
    document.getElementById('rx_diagnosis').value=b.dataset.diagnosis;
    document.getElementById('rx_notes').value=b.dataset.notes;
    document.getElementById('medBody').innerHTML='';
    try{var meds=JSON.parse(b.dataset.medicines||'[]');}catch(e){meds=[]}
    if(!meds.length){addMedRow();} else { meds.forEach(function(m){addMedRow({name:m.medicine_name,dosage:m.dosage,frequency:m.frequency,duration:m.duration,instructions:m.instructions});}); }
}
// ensure at least one row on first open
document.addEventListener('DOMContentLoaded',function(){if(!document.getElementById('medBody').children.length)addMedRow();});
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
