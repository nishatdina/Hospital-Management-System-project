<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('patients');

$pdo = db();
$search = clean($_GET['search'] ?? '');
$statusFilter = clean($_GET['status'] ?? '');
$baseUrl = BASE_URL . '/modules/patients/index.php';

$where = " WHERE 1=1";
$params = [];
if ($search !== '') {
    $where .= " AND (name LIKE :s OR patient_code LIKE :s2 OR phone LIKE :s3 OR email LIKE :s4)";
    $params[':s'] = $params[':s2'] = $params[':s3'] = $params[':s4'] = '%' . $search . '%';
}
if ($statusFilter !== '') {
    $where .= " AND status = :st";
    $params[':st'] = $statusFilter;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM patients $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$page = max(1, (int) ($_GET['page'] ?? 1));
$paging = paginate($page, 10, $total);

$sql = "SELECT * FROM patients $where ORDER BY created_at DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

$canEdit = hasAccess('patients', 'edit');
$canDelete = hasAccess('patients', 'delete');

$pageTitle = 'Patient Management';
$activeMenu = 'patients';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div></div>
    <?php if (hasAccess('patients', 'create')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#patientModal" onclick="resetPatientModal()">
        <i class="fas fa-plus me-2"></i>Add Patient
    </button>
    <?php endif; ?>
</div>

<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <div class="search-box">
        <i class="fas fa-magnifying-glass"></i>
        <input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search name, code, phone, email...">
    </div>
    <select class="form-select" name="status" style="max-width:170px;">
        <option value="">All Statuses</option>
        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
    </select>
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($search || $statusFilter): ?>
    <a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a>
    <?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> patient(s) found</span>
</form>

<div class="card table-card fade-in">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>
                    <th>Code</th><th>Name</th><th>Age</th><th>Gender</th><th>Phone</th><th>Blood</th><th>Status</th><th class="text-end">Actions</th>
                </tr></thead>
                <tbody>
                <?php if ($patients): foreach ($patients as $p): ?>
                    <tr>
                        <td><span class="fw-semibold text-primary"><?= e($p['patient_code']) ?></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-chip"><?= strtoupper(substr($p['name'], 0, 1)) ?></span>
                                <div><?= e($p['name']) ?><br><small class="text-muted"><?= e($p['email']) ?></small></div>
                            </div>
                        </td>
                        <td><?= e($p['age']) ?></td>
                        <td><?= e($p['gender']) ?></td>
                        <td><?= e($p['phone']) ?></td>
                        <td><span class="badge bg-light text-dark"><?= e($p['blood_group']) ?></span></td>
                        <td><span class="badge <?= $p['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst(e($p['status'])) ?></span></td>
                        <td class="text-end">
                            <a href="<?= BASE_URL ?>/modules/patients/view.php?id=<?= $p['id'] ?>" class="btn btn-action btn-icon" title="View"><i class="fas fa-eye"></i></a>
                            <?php if ($canEdit): ?>
                            <button class="btn btn-action btn-icon" title="Edit"
                                data-bs-toggle="modal" data-bs-target="#patientModal"
                                data-id="<?= $p['id'] ?>" data-code="<?= e($p['patient_code']) ?>"
                                data-name="<?= e($p['name']) ?>" data-age="<?= e($p['age']) ?>"
                                data-gender="<?= e($p['gender']) ?>" data-phone="<?= e($p['phone']) ?>"
                                data-email="<?= e($p['email']) ?>" data-address="<?= e($p['address']) ?>"
                                data-blood="<?= e($p['blood_group']) ?>" data-emergency="<?= e($p['emergency_contact']) ?>"
                                data-notes="<?= e($p['notes']) ?>" data-status="<?= e($p['status']) ?>"
                                onclick="fillPatientModal(this)"><i class="fas fa-pen"></i></button>
                            <?php endif; ?>
                            <?php if ($canDelete): ?>
                            <button class="btn btn-action btn-icon danger" title="Delete"
                                data-delete-url="<?= BASE_URL ?>/modules/patients/delete.php?id=<?= $p['id'] ?>"
                                data-delete-name="<?= e($p['name']) ?>"><i class="fas fa-trash"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="8" class="empty-state"><i class="fas fa-user-injured d-block mb-2" style="font-size:2.4rem"></i>No patients found. Click "Add Patient" to create one.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?search=' . urlencode($search) . '&status=' . urlencode($statusFilter)) ?></div>

<!-- Add / Edit Modal -->
<div class="modal fade" id="patientModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="post" action="<?= BASE_URL ?>/modules/patients/save.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" id="p_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="p_title"><i class="fas fa-user-injured me-2 text-primary"></i>Add Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Full Name *</label><input type="text" class="form-control" name="name" id="p_name" required></div>
                        <div class="col-md-3"><label class="form-label">Age</label><input type="number" class="form-control" name="age" id="p_age" min="0" max="150"></div>
                        <div class="col-md-3"><label class="form-label">Gender</label>
                            <select class="form-select" name="gender" id="p_gender">
                                <option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Phone *</label><input type="text" class="form-control" name="phone" id="p_phone" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" id="p_email"></div>
                        <div class="col-md-4"><label class="form-label">Blood Group</label>
                            <select class="form-select" name="blood_group" id="p_blood">
                                <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown'] as $bg): ?><option value="<?= $bg ?>"><?= $bg ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Emergency Contact</label><input type="text" class="form-control" name="emergency_contact" id="p_emergency"></div>
                        <div class="col-md-4"><label class="form-label">Status</label>
                            <select class="form-select" name="status" id="p_status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                        </div>
                        <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" id="p_address" rows="2"></textarea></div>
                        <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes" id="p_notes" rows="2"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Patient</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetPatientModal() {
    document.getElementById('p_title').innerHTML = '<i class="fas fa-user-injured me-2 text-primary"></i>Add Patient';
    ['p_id','p_name','p_age','p_phone','p_email','p_address','p_emergency','p_notes'].forEach(function(id){ document.getElementById(id).value=''; });
    document.getElementById('p_gender').value='Male';
    document.getElementById('p_blood').value='Unknown';
    document.getElementById('p_status').value='active';
}
function fillPatientModal(btn) {
    document.getElementById('p_title').innerHTML = '<i class="fas fa-pen me-2 text-primary"></i>Edit Patient';
    document.getElementById('p_id').value = btn.dataset.id;
    document.getElementById('p_name').value = btn.dataset.name;
    document.getElementById('p_age').value = btn.dataset.age;
    document.getElementById('p_gender').value = btn.dataset.gender;
    document.getElementById('p_phone').value = btn.dataset.phone;
    document.getElementById('p_email').value = btn.dataset.email;
    document.getElementById('p_address').value = btn.dataset.address;
    document.getElementById('p_blood').value = btn.dataset.blood;
    document.getElementById('p_emergency').value = btn.dataset.emergency;
    document.getElementById('p_notes').value = btn.dataset.notes;
    document.getElementById('p_status').value = btn.dataset.status;
}
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
