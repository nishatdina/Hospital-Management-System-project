<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('medical_records');

$pdo = db();
$search = clean($_GET['search'] ?? '');
$baseUrl = BASE_URL . '/modules/medical_records/index.php';

$where = " WHERE 1=1"; $params = [];
if (currentUser('role') === 'doctor') {
    $where .= " AND mr.doctor_id = :did";
    $params[':did'] = (int) currentUser('doctor_id');
}
if ($search !== '') {
    $where .= " AND (mr.record_code LIKE :s OR mr.diagnosis LIKE :s2 OR p.name LIKE :s3 OR d.name LIKE :s4)";
    $params[':s'] = $params[':s2'] = $params[':s3'] = $params[':s4'] = '%' . $search . '%';
}
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM medical_records mr JOIN patients p ON p.id=mr.patient_id JOIN doctors d ON d.id=mr.doctor_id $where");
$countStmt->execute($params); $total = (int) $countStmt->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1)); $paging = paginate($page, 10, $total);

$sql = "SELECT mr.*, p.name AS patient_name, p.patient_code, d.name AS doctor_name FROM medical_records mr JOIN patients p ON p.id=mr.patient_id JOIN doctors d ON d.id=mr.doctor_id $where ORDER BY mr.created_at DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}";
$stmt = $pdo->prepare($sql); $stmt->execute($params); $records = $stmt->fetchAll();

$patients = $pdo->query("SELECT id, patient_code, name FROM patients WHERE status='active' ORDER BY name")->fetchAll();
$doctors = $pdo->query("SELECT id, doctor_code, name FROM doctors WHERE status='active' ORDER BY name")->fetchAll();

$canEdit = hasAccess('medical_records', 'edit');
$canDelete = hasAccess('medical_records', 'delete');
$currentDoctorId = (int) currentUser('doctor_id');

// Doctors manage only their own records: lock the doctor field to themselves
// so any record they save always shows up in their (scoped) list after refresh.
$isDoctor = currentUser('role') === 'doctor';
$doctorOptions = '<option value="">Select doctor...</option>';
$doctorLocked = false;
if ($isDoctor) {
    foreach ($doctors as $doc) {
        if ((int) $doc['id'] === $currentDoctorId) {
            $doctorOptions = '<option value="' . e($doc['id']) . '" selected>' . e($doc['doctor_code'] . ' - ' . $doc['name']) . '</option>';
            $doctorLocked = true;
            break;
        }
    }
}
if (!$doctorLocked) {
    foreach ($doctors as $doc) {
        $doctorOptions .= '<option value="' . e($doc['id']) . '">' . e($doc['doctor_code'] . ' - ' . $doc['name']) . '</option>';
    }
}

$pageTitle = 'Medical Records';
$activeMenu = 'medical_records';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div></div>
    <?php if (hasAccess('medical_records','create')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mrModal" onclick="resetMrModal()"><i class="fas fa-plus me-2"></i>Add Medical Record</button>
    <?php endif; ?>
</div>

<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <div class="search-box"><i class="fas fa-magnifying-glass"></i><input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search code, diagnosis, patient, doctor..."></div>
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($search): ?><a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a><?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> record(s)</span>
</form>

<div class="card table-card fade-in"><div class="card-body p-0">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Diagnosis</th><th>Allergies</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php if ($records): foreach ($records as $r): ?>
            <tr>
                <td><span class="fw-semibold text-primary"><?= e($r['record_code']) ?></span></td>
                <td><?= e($r['patient_name']) ?><br><small class="text-muted"><?= e($r['patient_code']) ?></small></td>
                <td><?= e($r['doctor_name']) ?></td>
                <td><?= e($r['diagnosis']) ?></td>
                <td><?= e($r['allergies'] ?: '-') ?></td>
                <td><?= formatDate($r['created_at']) ?></td>
                <td class="text-end">
                    <a href="<?= BASE_URL ?>/modules/medical_records/view.php?id=<?= $r['id'] ?>" class="btn btn-action btn-icon" title="View"><i class="fas fa-eye"></i></a>
                    <?php if ($canEdit): ?>
                    <button class="btn btn-action btn-icon" title="Edit" data-bs-toggle="modal" data-bs-target="#mrModal"
                        data-id="<?= $r['id'] ?>" data-patient="<?= e($r['patient_id']) ?>" data-doctor="<?= e($r['doctor_id']) ?>"
                        data-diagnosis="<?= e($r['diagnosis']) ?>" data-symptoms="<?= e($r['symptoms']) ?>" data-treatment="<?= e($r['treatment']) ?>"
                        data-allergies="<?= e($r['allergies']) ?>" data-previous="<?= e($r['previous_diseases']) ?>" data-examination="<?= e($r['examination_notes']) ?>"
                        onclick="fillMrModal(this)"><i class="fas fa-pen"></i></button>
                    <?php endif; ?>
                    <?php if ($canDelete): ?>
                    <button class="btn btn-action btn-icon danger" title="Delete" data-delete-url="<?= BASE_URL ?>/modules/medical_records/delete.php?id=<?= $r['id'] ?>" data-delete-name="<?= e($r['record_code']) ?>"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="7" class="empty-state"><i class="fas fa-file-medical d-block mb-2" style="font-size:2.4rem"></i>No medical records found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?search=' . urlencode($search)) ?></div>

<div class="modal fade" id="mrModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="post" action="<?= BASE_URL ?>/modules/medical_records/save.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" id="m_id">
                <div class="modal-header"><h5 class="modal-title" id="m_title"><i class="fas fa-file-medical me-2 text-primary"></i>Add Medical Record</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Patient *</label>
                        <select class="form-select" name="patient_id" id="m_patient" required>
                            <option value="">Select patient...</option>
                            <?php foreach ($patients as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['patient_code'].' - '.$p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Doctor *</label>
                        <select class="form-select" name="doctor_id" id="m_doctor" required>
                            <?= $doctorOptions ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Diagnosis</label><input type="text" class="form-control" name="diagnosis" id="m_diagnosis"></div>
                    <div class="col-md-6"><label class="form-label">Allergies</label><input type="text" class="form-control" name="allergies" id="m_allergies" placeholder="e.g. Penicillin"></div>
                    <div class="col-md-6"><label class="form-label">Previous Diseases</label><input type="text" class="form-control" name="previous_diseases" id="m_previous" placeholder="e.g. Hypertension"></div>
                    <div class="col-md-6"></div>
                    <div class="col-12"><label class="form-label">Symptoms</label><textarea class="form-control" name="symptoms" id="m_symptoms" rows="2"></textarea></div>
                    <div class="col-12"><label class="form-label">Treatment</label><textarea class="form-control" name="treatment" id="m_treatment" rows="2"></textarea></div>
                    <div class="col-12"><label class="form-label">Examination Notes</label><textarea class="form-control" name="examination_notes" id="m_examination" rows="2"></textarea></div>
                </div></div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Record</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function resetMrModal(){document.getElementById('m_title').innerHTML='<i class="fas fa-file-medical me-2 text-primary"></i>Add Medical Record';document.getElementById('m_id').value='';document.getElementById('m_patient').value='';document.getElementById('m_doctor').value='<?= $currentDoctorId ?: '' ?>';['m_diagnosis','m_allergies','m_previous','m_symptoms','m_treatment','m_examination'].forEach(function(i){document.getElementById(i).value='';});}
function fillMrModal(b){document.getElementById('m_title').innerHTML='<i class="fas fa-pen me-2 text-primary"></i>Edit Medical Record';document.getElementById('m_id').value=b.dataset.id;document.getElementById('m_patient').value=b.dataset.patient;document.getElementById('m_doctor').value=b.dataset.doctor;document.getElementById('m_diagnosis').value=b.dataset.diagnosis;document.getElementById('m_symptoms').value=b.dataset.symptoms;document.getElementById('m_treatment').value=b.dataset.treatment;document.getElementById('m_allergies').value=b.dataset.allergies;document.getElementById('m_previous').value=b.dataset.previous;document.getElementById('m_examination').value=b.dataset.examination;}
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
