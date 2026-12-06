<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('doctors');

$pdo = db();
$search = clean($_GET['search'] ?? '');
$deptFilter = clean($_GET['department'] ?? '');
$baseUrl = BASE_URL . '/modules/doctors/index.php';

$where = " WHERE 1=1";
$params = [];
if ($search !== '') {
    $where .= " AND (name LIKE :s OR doctor_code LIKE :s2 OR specialization LIKE :s3 OR email LIKE :s4)";
    $params[':s'] = $params[':s2'] = $params[':s3'] = $params[':s4'] = '%' . $search . '%';
}
if ($deptFilter !== '') { $where .= " AND department = :d"; $params[':d'] = $deptFilter; }

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM doctors $where");
$countStmt->execute($params); $total = (int) $countStmt->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1));
$paging = paginate($page, 9, $total);

$sql = "SELECT * FROM doctors $where ORDER BY created_at DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$doctors = $stmt->fetchAll();
$departments = $pdo->query("SELECT DISTINCT department FROM doctors WHERE department IS NOT NULL AND department<>'' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);

$canEdit = hasAccess('doctors', 'edit');
$canDelete = hasAccess('doctors', 'delete');

$pageTitle = 'Doctor Management';
$activeMenu = 'doctors';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div></div>
    <?php if (hasAccess('doctors','create')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#doctorModal" onclick="resetDoctorModal()"><i class="fas fa-plus me-2"></i>Add Doctor</button>
    <?php endif; ?>
</div>

<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <div class="search-box"><i class="fas fa-magnifying-glass"></i><input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search name, code, specialization..."></div>
    <select class="form-select" name="department" style="max-width:190px;">
        <option value="">All Departments</option>
        <?php foreach ($departments as $d): ?><option value="<?= e($d) ?>" <?= $deptFilter === $d ? 'selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($search || $deptFilter): ?><a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a><?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> doctor(s) found</span>
</form>

<div class="row g-3">
<?php if ($doctors): foreach ($doctors as $d): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 fade-in">
            <div class="card-body">
                <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle flex-shrink-0" style="width:54px;height:54px;background:linear-gradient(135deg,#2dd4bf,#17c3b2);color:#fff;display:grid;place-items:center;font-size:1.2rem;font-weight:700;"><?= strtoupper(substr($d['name'],0,1)) ?></div>
                    <div class="flex-grow-1 min-w-0">
                        <h5 class="mb-0 fw-bold text-truncate"><?= e($d['name']) ?></h5>
                        <small class="text-muted"><?= e($d['qualification']) ?></small>
                        <div class="mt-1"><?= availabilityBadge($d['availability']) ?></div>
                    </div>
                </div>
                <hr>
                <div class="small">
                    <div class="d-flex mb-1"><i class="fas fa-stethoscope me-2 text-muted w-4"></i><span><?= e($d['specialization']) ?></span></div>
                    <div class="d-flex mb-1"><i class="fas fa-hospital me-2 text-muted w-4"></i><span><?= e($d['department']) ?></span></div>
                    <div class="d-flex mb-1"><i class="fas fa-phone me-2 text-muted w-4"></i><span><?= e($d['phone']) ?></span></div>
                    <div class="d-flex"><i class="fas fa-envelope me-2 text-muted w-4"></i><span class="text-truncate"><?= e($d['email']) ?></span></div>
                </div>
            </div>
            <div class="card-footer bg-transparent d-flex justify-content-between">
                <a href="<?= BASE_URL ?>/modules/doctors/view.php?id=<?= $d['id'] ?>" class="btn btn-soft btn-sm"><i class="fas fa-eye me-1"></i>View</a>
                <div>
                    <?php if ($canEdit): ?>
                    <button class="btn btn-action btn-icon" title="Edit" data-bs-toggle="modal" data-bs-target="#doctorModal"
                        data-id="<?= $d['id'] ?>" data-name="<?= e($d['name']) ?>" data-qualification="<?= e($d['qualification']) ?>"
                        data-specialization="<?= e($d['specialization']) ?>" data-department="<?= e($d['department']) ?>"
                        data-phone="<?= e($d['phone']) ?>" data-email="<?= e($d['email']) ?>" data-address="<?= e($d['address']) ?>"
                        data-availability="<?= e($d['availability']) ?>" data-status="<?= e($d['status']) ?>" onclick="fillDoctorModal(this)"><i class="fas fa-pen"></i></button>
                    <?php endif; ?>
                    <?php if ($canDelete): ?>
                    <button class="btn btn-action btn-icon danger" title="Delete" data-delete-url="<?= BASE_URL ?>/modules/doctors/delete.php?id=<?= $d['id'] ?>" data-delete-name="<?= e($d['name']) ?>"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; else: ?>
    <div class="col-12"><div class="card"><div class="card-body empty-state"><i class="fas fa-user-doctor d-block mb-2" style="font-size:2.4rem"></i>No doctors found.</div></div></div>
<?php endif; ?>
</div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?search=' . urlencode($search) . '&department=' . urlencode($deptFilter)) ?></div>

<div class="modal fade" id="doctorModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="post" action="<?= BASE_URL ?>/modules/doctors/save.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" id="d_id">
                <div class="modal-header"><h5 class="modal-title" id="d_title"><i class="fas fa-user-doctor me-2 text-primary"></i>Add Doctor</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Full Name *</label><input type="text" class="form-control" name="name" id="d_name" required></div>
                    <div class="col-md-6"><label class="form-label">Qualification</label><input type="text" class="form-control" name="qualification" id="d_qualification" placeholder="MBBS, MD..."></div>
                    <div class="col-md-6"><label class="form-label">Specialization</label><input type="text" class="form-control" name="specialization" id="d_specialization" list="specList" placeholder="Cardiology"></div>
                    <div class="col-md-6"><label class="form-label">Department</label><input type="text" class="form-control" name="department" id="d_department" placeholder="Cardiology"></div>
                    <div class="col-md-6"><label class="form-label">Phone *</label><input type="text" class="form-control" name="phone" id="d_phone" required></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" id="d_email"></div>
                    <div class="col-md-6"><label class="form-label">Availability</label>
                        <select class="form-select" name="availability" id="d_availability">
                            <option value="available">Available</option><option value="unavailable">Unavailable</option><option value="on_leave">On Leave</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Status</label>
                        <select class="form-select" name="status" id="d_status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                    </div>
                    <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" id="d_address" rows="2"></textarea></div>
                </div></div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Doctor</button></div>
                <datalist id="specList"><?php foreach (['Cardiology','Orthopedics','Pediatrics','Neurology','Dermatology','General Medicine','ENT','Ophthalmology','Gynecology','Psychiatry'] as $s): ?><option value="<?= $s ?>"><?php endforeach; ?></datalist>
            </form>
        </div>
    </div>
</div>

<script>
function resetDoctorModal(){document.getElementById('d_title').innerHTML='<i class="fas fa-user-doctor me-2 text-primary"></i>Add Doctor';['d_id','d_name','d_qualification','d_specialization','d_department','d_phone','d_email','d_address'].forEach(function(i){document.getElementById(i).value='';});document.getElementById('d_availability').value='available';document.getElementById('d_status').value='active';}
function fillDoctorModal(b){document.getElementById('d_title').innerHTML='<i class="fas fa-pen me-2 text-primary"></i>Edit Doctor';document.getElementById('d_id').value=b.dataset.id;document.getElementById('d_name').value=b.dataset.name;document.getElementById('d_qualification').value=b.dataset.qualification;document.getElementById('d_specialization').value=b.dataset.specialization;document.getElementById('d_department').value=b.dataset.department;document.getElementById('d_phone').value=b.dataset.phone;document.getElementById('d_email').value=b.dataset.email;document.getElementById('d_address').value=b.dataset.address;document.getElementById('d_availability').value=b.dataset.availability;document.getElementById('d_status').value=b.dataset.status;}
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
