<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/guard.php';

$tab = clean($_GET['tab'] ?? 'upcoming');  // upcoming | history

// Book appointment POST
$bookError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book') {
    if (!verifyCsrf()) {
        $bookError = 'Invalid session token.';
    } else {
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $date     = clean($_POST['appointment_date'] ?? '');
        $time     = clean($_POST['appointment_time'] ?? '');
        $reason   = clean($_POST['reason'] ?? '');
        if ($doctorId <= 0 || $date === '' || $time === '') {
            $bookError = 'Doctor, date and time are required.';
        } else {
            // Prevent duplicate slot
            $dup = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=:d AND appointment_date=:dt AND appointment_time=:tm AND status<>'cancelled' AND patient_id<>:p");
            $dup->execute([':d'=>$doctorId,':dt'=>$date,':tm'=>$time,':p'=>$pid]);
            if ((int)$dup->fetchColumn() > 0) {
                $bookError = "That doctor already has a booking at $date $time. Please choose another slot.";
            } else {
                try {
                    $code = generateCode('appointments','appointment_code','APT',3);
                    $ins = $pdo->prepare("INSERT INTO appointments (appointment_code,patient_id,doctor_id,appointment_date,appointment_time,status,reason) VALUES (:c,:p,:d,:dt,:tm,'pending',:r)");
                    $ins->execute([':c'=>$code,':p'=>$pid,':d'=>$doctorId,':dt'=>$date,':tm'=>$time,':r'=>$reason]);
                    flash('success', "Appointment $code booked successfully!");
                    redirect(BASE_URL . '/patient/appointments.php?tab=upcoming');
                } catch (PDOException $ex) {
                    $bookError = 'Could not book appointment: ' . $ex->getMessage();
                }
            }
        }
    }
}

// Cancel appointment POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    if (verifyCsrf()) {
        $apptId = (int) ($_POST['appointment_id'] ?? 0);
        // Verify it belongs to this patient
        $own = $pdo->prepare("SELECT id FROM appointments WHERE id=:id AND patient_id=:p");
        $own->execute([':id'=>$apptId,':p'=>$pid]);
        if ($own->fetch()) {
            $pdo->prepare("UPDATE appointments SET status='cancelled' WHERE id=:id")->execute([':id'=>$apptId]);
            flash('success', 'Appointment cancelled.');
        }
    }
    redirect(BASE_URL . '/patient/appointments.php?tab=upcoming');
}

// Load lists
$upcomingAppts = $pdo->prepare("SELECT a.*, d.name AS doctor_name, d.specialization FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.patient_id=:p AND a.status IN ('pending','confirmed') AND a.appointment_date >= CURDATE() ORDER BY a.appointment_date ASC, a.appointment_time ASC");
$upcomingAppts->execute([':p'=>$pid]); $upcomingAppts = $upcomingAppts->fetchAll();

$historyAppts = $pdo->prepare("SELECT a.*, d.name AS doctor_name, d.specialization FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.patient_id=:p AND (a.status IN ('completed','cancelled') OR a.appointment_date < CURDATE()) ORDER BY a.appointment_date DESC LIMIT 30");
$historyAppts->execute([':p'=>$pid]); $historyAppts = $historyAppts->fetchAll();

$doctors = $pdo->query("SELECT id, doctor_code, name, specialization FROM doctors WHERE status='active' ORDER BY name")->fetchAll();

$pageTitle  = 'My Appointments';
$activeMenu = 'appointments';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <ul class="nav nav-tabs border-0 gap-1 mb-0">
        <li class="nav-item"><a class="nav-link <?= $tab==='upcoming'?'active':'' ?>" href="?tab=upcoming"><i class="fas fa-calendar-check me-1"></i>Upcoming</a></li>
        <li class="nav-item"><a class="nav-link <?= $tab==='history'?'active':'' ?>" href="?tab=history"><i class="fas fa-clock-rotate-left me-1"></i>History</a></li>
    </ul>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bookModal"><i class="fas fa-plus me-2"></i>Book Appointment</button>
</div>

<?php foreach(getFlash() as $fm): ?><div class="alert alert-<?= $fm['type']==='error'?'danger':$fm['type'] ?> alert-dismissible fade show"><i class="fas fa-circle-check me-2"></i><?= e($fm['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endforeach; ?>
<?php if ($bookError): ?><div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($bookError) ?></div><?php endif; ?>

<?php if ($tab === 'upcoming'): ?>
<div class="card table-card fade-in">
    <div class="card-header"><i class="fas fa-calendar-day text-primary me-2"></i>Upcoming &amp; Confirmed Appointments</div>
    <div class="card-body p-0">
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Date</th><th>Time</th><th>Doctor</th><th>Specialization</th><th>Reason</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php if ($upcomingAppts): foreach ($upcomingAppts as $a): ?>
                <tr>
                    <td><span class="fw-semibold text-primary"><?= e($a['appointment_code']) ?></span></td>
                    <td><?= formatDate($a['appointment_date']) ?></td>
                    <td><?= formatTime($a['appointment_time']) ?></td>
                    <td><?= e($a['doctor_name']) ?></td>
                    <td><?= e($a['specialization']) ?></td>
                    <td><?= e($a['reason'] ?: '-') ?></td>
                    <td><?= appointmentStatusBadge($a['status']) ?></td>
                    <td class="text-end">
                        <?php if (in_array($a['status'],['pending','confirmed'],true)): ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Cancel this appointment?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                            <button type="submit" class="btn btn-action btn-icon danger" title="Cancel"><i class="fas fa-ban"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8" class="empty-state"><i class="fas fa-calendar-check d-block mb-2" style="font-size:2.4rem"></i>No upcoming appointments.<br><small>Click <strong>Book Appointment</strong> to schedule one.</small></td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>
</div>
<?php else: ?>
<div class="card table-card fade-in">
    <div class="card-header"><i class="fas fa-clock-rotate-left text-primary me-2"></i>Appointment History</div>
    <div class="card-body p-0">
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Date</th><th>Time</th><th>Doctor</th><th>Reason</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($historyAppts): foreach ($historyAppts as $a): ?>
                <tr>
                    <td><span class="fw-semibold text-primary"><?= e($a['appointment_code']) ?></span></td>
                    <td><?= formatDate($a['appointment_date']) ?></td>
                    <td><?= formatTime($a['appointment_time']) ?></td>
                    <td><?= e($a['doctor_name']) ?><br><small class="text-muted"><?= e($a['specialization']) ?></small></td>
                    <td><?= e($a['reason'] ?: '-') ?></td>
                    <td><?= appointmentStatusBadge($a['status']) ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6" class="empty-state"><i class="fas fa-inbox d-block mb-2" style="font-size:2.4rem"></i>No appointment history yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>
</div>
<?php endif; ?>

<!-- Book Modal -->
<div class="modal fade" id="bookModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= BASE_URL ?>/patient/appointments.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="book">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-calendar-plus me-2 text-primary"></i>Book Appointment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Doctor *</label>
                            <select name="doctor_id" class="form-select" required>
                                <option value="">Select doctor...</option>
                                <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['name'].' — '.$d['specialization']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Date *</label><input type="date" name="appointment_date" class="form-control" min="<?= date('Y-m-d') ?>" required></div>
                        <div class="col-md-6"><label class="form-label">Time *</label><input type="time" name="appointment_time" class="form-control" required></div>
                        <div class="col-12"><label class="form-label">Reason / Notes</label><textarea name="reason" class="form-control" rows="2" placeholder="Describe your symptoms or reason for visit..."></textarea></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-calendar-check me-2"></i>Confirm Booking</button></div>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
