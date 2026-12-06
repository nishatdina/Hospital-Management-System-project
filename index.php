<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('users');

$pdo = db();
$users   = $pdo->query("SELECT u.*, d.name AS doctor_name, d.doctor_code, p.name AS patient_name, p.patient_code FROM users u LEFT JOIN doctors d ON d.id=u.doctor_id LEFT JOIN patients p ON p.id=u.patient_id ORDER BY u.id ASC")->fetchAll();
$doctors = $pdo->query("SELECT id, doctor_code, name FROM doctors WHERE status='active' ORDER BY name")->fetchAll();
$patients = $pdo->query("SELECT id, patient_code, name FROM patients WHERE status='active' ORDER BY name")->fetchAll();

$pageTitle = 'User Management';
$activeMenu = 'users';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetUserModal()"><i class="fas fa-plus me-2"></i>Add User</button>
</div>

<div class="card table-card fade-in"><div class="card-body p-0">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Role</th><th>Email</th><th>Linked Record</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><div class="d-flex align-items-center gap-2"><span class="avatar-chip"><?= strtoupper(substr($u['full_name'],0,1)) ?></span><?= e($u['full_name']) ?></div></td>
                <td><strong><?= e($u['username']) ?></strong></td>
                <td>
                    <?php $roleBadge = ['admin'=>'bg-danger','receptionist'=>'bg-primary','doctor'=>'bg-success','patient'=>'bg-info text-dark']; ?>
                    <span class="badge <?= $roleBadge[$u['role']] ?? 'bg-secondary' ?>"><?= ucfirst(e($u['role'])) ?></span>
                </td>
                <td><?= e($u['email']) ?></td>
                <td>
                    <?php if ($u['role']==='doctor' && $u['doctor_name']): ?>
                        <i class="fas fa-user-doctor me-1 text-muted"></i><?= e($u['doctor_name'].' ('.$u['doctor_code'].')') ?>
                    <?php elseif ($u['role']==='patient' && $u['patient_name']): ?>
                        <i class="fas fa-user-injured me-1 text-muted"></i><?= e($u['patient_name'].' ('.$u['patient_code'].')') ?>
                    <?php else: ?> - <?php endif; ?>
                </td>
                <td><span class="badge <?= $u['status']==='active'?'bg-success':'bg-secondary' ?>"><?= ucfirst(e($u['status'])) ?></span></td>
                <td class="text-end">
                    <button class="btn btn-action btn-icon" title="Edit" data-bs-toggle="modal" data-bs-target="#userModal"
                        data-id="<?= $u['id'] ?>" data-username="<?= e($u['username']) ?>" data-name="<?= e($u['full_name']) ?>"
                        data-email="<?= e($u['email']) ?>" data-role="<?= e($u['role']) ?>" data-phone="<?= e($u['phone']) ?>"
                        data-doctor="<?= e($u['doctor_id'] ?? '') ?>" data-patient="<?= e($u['patient_id'] ?? '') ?>"
                        data-status="<?= e($u['status']) ?>" onclick="fillUserModal(this)"><i class="fas fa-pen"></i></button>
                    <?php if ($u['id'] != currentUser('id')): ?>
                    <button class="btn btn-action btn-icon danger" title="Delete" data-delete-url="<?= BASE_URL ?>/modules/users/delete.php?id=<?= $u['id'] ?>" data-delete-name="<?= e($u['username']) ?>"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div></div>

<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= BASE_URL ?>/modules/users/save.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" id="u_id">
                <div class="modal-header"><h5 class="modal-title" id="u_title"><i class="fas fa-users-gear me-2 text-primary"></i>Add User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Full Name *</label><input type="text" class="form-control" name="full_name" id="u_name" required></div>
                    <div class="col-md-6"><label class="form-label">Username *</label><input type="text" class="form-control" name="username" id="u_username" required></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" id="u_email"></div>
                    <div class="col-md-6"><label class="form-label">Phone</label><input type="text" class="form-control" name="phone" id="u_phone"></div>
                    <div class="col-md-6">
                        <label class="form-label">Role *</label>
                        <select class="form-select" name="role" id="u_role" required onchange="toggleLinkedField()">
                            <option value="admin">Admin</option>
                            <option value="receptionist">Receptionist</option>
                            <option value="doctor">Doctor</option>
                            <option value="patient">Patient</option>
                        </select>
                    </div>
                    <div class="col-md-6" id="doctorFieldWrap" style="display:none">
                        <label class="form-label">Linked Doctor</label>
                        <select class="form-select" name="doctor_id" id="u_doctor">
                            <option value="">None</option>
                            <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['doctor_code'].' — '.$d['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6" id="patientFieldWrap" style="display:none">
                        <label class="form-label">Linked Patient Record</label>
                        <select class="form-select" name="patient_id" id="u_patient">
                            <option value="">None</option>
                            <?php foreach ($patients as $pt): ?><option value="<?= $pt['id'] ?>"><?= e($pt['patient_code'].' — '.$pt['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label" id="u_pass_label">Password *</label><input type="password" class="form-control" name="password" id="u_password" required></div>
                    <div class="col-md-6"><label class="form-label">Status</label>
                        <select class="form-select" name="status" id="u_status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                    </div>
                </div></div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save User</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleLinkedField() {
    var role = document.getElementById('u_role').value;
    document.getElementById('doctorFieldWrap').style.display  = (role === 'doctor')  ? '' : 'none';
    document.getElementById('patientFieldWrap').style.display = (role === 'patient') ? '' : 'none';
}
function resetUserModal() {
    document.getElementById('u_title').innerHTML = '<i class="fas fa-users-gear me-2 text-primary"></i>Add User';
    document.getElementById('u_id').value = '';
    ['u_name','u_username','u_email','u_phone','u_password'].forEach(function(i){ document.getElementById(i).value = ''; });
    document.getElementById('u_role').value = 'receptionist';
    document.getElementById('u_doctor').value = '';
    document.getElementById('u_patient').value = '';
    document.getElementById('u_status').value = 'active';
    document.getElementById('u_password').required = true;
    document.getElementById('u_pass_label').innerHTML = 'Password *';
    toggleLinkedField();
}
function fillUserModal(b) {
    document.getElementById('u_title').innerHTML = '<i class="fas fa-pen me-2 text-primary"></i>Edit User';
    document.getElementById('u_id').value       = b.dataset.id;
    document.getElementById('u_name').value     = b.dataset.name;
    document.getElementById('u_username').value = b.dataset.username;
    document.getElementById('u_email').value    = b.dataset.email;
    document.getElementById('u_phone').value    = b.dataset.phone;
    document.getElementById('u_role').value     = b.dataset.role;
    document.getElementById('u_doctor').value   = b.dataset.doctor || '';
    document.getElementById('u_patient').value  = b.dataset.patient || '';
    document.getElementById('u_status').value   = b.dataset.status;
    document.getElementById('u_password').value = '';
    document.getElementById('u_password').required = false;
    document.getElementById('u_pass_label').innerHTML = 'New Password <small class="text-muted">(leave blank to keep current)</small>';
    toggleLinkedField();
}
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
