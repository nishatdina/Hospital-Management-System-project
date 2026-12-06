<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/guard.php';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $name    = clean($_POST['name'] ?? '');
    $phone   = clean($_POST['phone'] ?? '');
    $email   = clean($_POST['email'] ?? '');
    $age     = ($_POST['age'] ?? '') !== '' ? (int) $_POST['age'] : null;
    $gender  = clean($_POST['gender'] ?? '');
    $blood   = clean($_POST['blood_group'] ?? 'Unknown');
    $address = clean($_POST['address'] ?? '');
    $emergency = clean($_POST['emergency_contact'] ?? '');
    $notes   = clean($_POST['notes'] ?? '');

    if ($name === '' || $phone === '') {
        $error = 'Name and phone are required.';
    } else {
        try {
            $upd = $pdo->prepare("UPDATE patients SET name=:n, phone=:p, email=:e, age=:a, gender=:g, blood_group=:b, address=:ad, emergency_contact=:ec, notes=:nt WHERE id=:id");
            $upd->execute([':n'=>$name,':p'=>$phone,':e'=>$email,':a'=>$age,':g'=>$gender,':b'=>$blood,':ad'=>$address,':ec'=>$emergency,':nt'=>$notes,':id'=>$pid]);
            // keep user full_name in sync
            $pdo->prepare("UPDATE users SET full_name=:n WHERE id=:uid")->execute([':n'=>$name,':uid'=>currentUser('id')]);
            $_SESSION['user_name'] = $name;
            // re-fetch
            $_s = $pdo->prepare("SELECT * FROM patients WHERE id=:id"); $_s->execute([':id'=>$pid]);
            $patientRow = $_s->fetch();
            $success = 'Profile updated successfully.';
        } catch (PDOException $ex) {
            $error = 'Could not update profile: ' . $ex->getMessage();
        }
    }
}

$pageTitle  = 'My Profile';
$activeMenu = 'profile';
require_once __DIR__ . '/../includes/header.php';
$p = $patientRow;
?>
<?php if ($success): ?><div class="alert alert-success alert-dismissible fade show"><i class="fas fa-circle-check me-2"></i><?= e($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card text-center mb-3">
            <div class="card-body py-4">
                <div class="mx-auto mb-3 d-grid" style="width:84px;height:84px;border-radius:50%;background:linear-gradient(135deg,#1d6fd6,#17c3b2);color:#fff;place-items:center;font-size:2.2rem;font-weight:700;"><?= strtoupper(substr($p['name']??'P',0,1)) ?></div>
                <h4 class="fw-bold mb-1"><?= e($p['name']) ?></h4>
                <p class="text-muted mb-1"><?= e($p['patient_code']) ?></p>
                <span class="badge bg-success">Active Patient</span>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><i class="fas fa-id-card text-primary me-2"></i>Quick Info</div>
            <div class="card-body" style="font-size:.9rem;">
                <div class="d-flex justify-content-between border-bottom py-2"><span class="text-muted">Blood Group</span><strong><?= e($p['blood_group']) ?></strong></div>
                <div class="d-flex justify-content-between border-bottom py-2"><span class="text-muted">Gender</span><strong><?= e($p['gender'] ?: '-') ?></strong></div>
                <div class="d-flex justify-content-between border-bottom py-2"><span class="text-muted">Age</span><strong><?= e($p['age'] ?? '-') ?> yrs</strong></div>
                <div class="d-flex justify-content-between py-2"><span class="text-muted">Member since</span><strong><?= formatDate($p['created_at'],'M Y') ?></strong></div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="fas fa-pen text-primary me-2"></i>Edit Profile</div>
            <div class="card-body">
                <form method="post" action="<?= BASE_URL ?>/patient/profile.php">
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" value="<?= e($p['name']) ?>" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($p['email']) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Phone *</label><input type="text" name="phone" class="form-control" value="<?= e($p['phone']) ?>" required></div>
                        <div class="col-md-3"><label class="form-label">Age</label><input type="number" name="age" class="form-control" min="0" max="150" value="<?= e($p['age']) ?>"></div>
                        <div class="col-md-3"><label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Select</option>
                                <?php foreach (['Male','Female','Other'] as $g): ?><option value="<?= $g ?>" <?= ($p['gender']??'')===$g?'selected':'' ?>><?= $g ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Blood Group</label>
                            <select name="blood_group" class="form-select">
                                <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown'] as $bg): ?><option value="<?= $bg ?>" <?= ($p['blood_group']??'')===$bg?'selected':'' ?>><?= $bg ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8"><label class="form-label">Emergency Contact</label><input type="text" name="emergency_contact" class="form-control" value="<?= e($p['emergency_contact']) ?>"></div>
                        <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= e($p['address']) ?></textarea></div>
                        <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($p['notes']) ?></textarea></div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Changes</button>
                            <a href="<?= BASE_URL ?>/patient/change_password.php" class="btn btn-soft ms-2"><i class="fas fa-key me-2"></i>Change Password</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
