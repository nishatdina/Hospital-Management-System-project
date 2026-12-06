<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/guard.php';

$search  = clean($_GET['search'] ?? '');
$baseUrl = BASE_URL . '/patient/medical_records.php';

$where  = "mr.patient_id = :p";
$params = [':p' => $pid];
if ($search !== '') {
    $where .= " AND (mr.record_code LIKE :s OR mr.diagnosis LIKE :s2 OR d.name LIKE :s3)";
    $params[':s'] = $params[':s2'] = $params[':s3'] = '%' . $search . '%';
}

$cStmt = $pdo->prepare("SELECT COUNT(*) FROM medical_records mr JOIN doctors d ON d.id=mr.doctor_id WHERE $where");
$cStmt->execute($params); $total = (int) $cStmt->fetchColumn();
$page  = max(1, (int) ($_GET['page'] ?? 1));
$paging = paginate($page, 10, $total);

$stmt = $pdo->prepare("SELECT mr.*, d.name AS doctor_name, d.specialization FROM medical_records mr JOIN doctors d ON d.id=mr.doctor_id WHERE $where ORDER BY mr.created_at DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}");
$stmt->execute($params); $records = $stmt->fetchAll();

$pageTitle  = 'My Medical Records';
$activeMenu = 'medical_records';
require_once __DIR__ . '/../includes/header.php';
?>
<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <div class="search-box"><i class="fas fa-magnifying-glass"></i><input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search code, diagnosis, doctor..."></div>
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($search): ?><a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a><?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> record(s)</span>
</form>

<div class="card table-card fade-in"><div class="card-body p-0">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Code</th><th>Doctor</th><th>Diagnosis</th><th>Allergies</th><th>Date</th><th class="text-end">Action</th></tr></thead>
        <tbody>
        <?php if ($records): foreach ($records as $r): ?>
            <tr>
                <td><span class="fw-semibold text-primary"><?= e($r['record_code']) ?></span></td>
                <td><?= e($r['doctor_name']) ?><br><small class="text-muted"><?= e($r['specialization']) ?></small></td>
                <td><?= e($r['diagnosis'] ?: '-') ?></td>
                <td><?= e($r['allergies'] ?: '-') ?></td>
                <td><?= formatDate($r['created_at']) ?></td>
                <td class="text-end">
                    <button class="btn btn-action btn-icon" title="View full record" data-bs-toggle="modal" data-bs-target="#mrModal<?= $r['id'] ?>"><i class="fas fa-eye"></i></button>
                </td>
            </tr>
            <!-- Detail modal -->
            <div class="modal fade" id="mrModal<?= $r['id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-file-medical me-2 text-primary"></i><?= e($r['record_code']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="border-bottom pb-2 mb-3 d-flex justify-content-between"><div><strong><?= e($r['doctor_name']) ?></strong><br><small class="text-muted"><?= e($r['specialization']) ?></small></div><small class="text-muted"><?= formatDate($r['created_at']) ?></small></div>
                            <div class="row g-3">
                                <?php $fields = ['diagnosis'=>'Diagnosis','symptoms'=>'Symptoms','treatment'=>'Treatment','allergies'=>'Allergies','previous_diseases'=>'Previous Diseases','examination_notes'=>'Examination Notes']; ?>
                                <?php foreach ($fields as $fkey => $flabel): if ($r[$fkey] ?? ''): ?>
                                <div class="col-md-6"><label class="form-label text-muted"><?= $flabel ?></label><p class="mb-0"><?= e($r[$fkey]) ?></p></div>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button></div>
                    </div>
                </div>
            </div>
        <?php endforeach; else: ?>
            <tr><td colspan="6" class="empty-state"><i class="fas fa-file-medical d-block mb-2" style="font-size:2.4rem"></i>No medical records found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?search=' . urlencode($search)) ?></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
