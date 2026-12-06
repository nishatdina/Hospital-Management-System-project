<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/guard.php';

$search = clean($_GET['search'] ?? '');
$baseUrl = BASE_URL . '/patient/prescriptions.php';

$where  = "pr.patient_id = :p";
$params = [':p' => $pid];
if ($search !== '') {
    $where .= " AND (pr.prescription_code LIKE :s OR pr.diagnosis LIKE :s2 OR d.name LIKE :s3)";
    $params[':s'] = $params[':s2'] = $params[':s3'] = '%' . $search . '%';
}

$cStmt = $pdo->prepare("SELECT COUNT(*) FROM prescriptions pr JOIN doctors d ON d.id=pr.doctor_id WHERE $where");
$cStmt->execute($params); $total = (int) $cStmt->fetchColumn();
$page  = max(1, (int) ($_GET['page'] ?? 1));
$paging = paginate($page, 10, $total);

$stmt = $pdo->prepare("SELECT pr.*, d.name AS doctor_name, d.specialization FROM prescriptions pr JOIN doctors d ON d.id=pr.doctor_id WHERE $where ORDER BY pr.created_at DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}");
$stmt->execute($params); $prescriptions = $stmt->fetchAll();

// Load medicines for the visible set
$medMap = [];
if ($prescriptions) {
    $ids = array_column($prescriptions, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $mStmt = $pdo->prepare("SELECT * FROM prescription_medicines WHERE prescription_id IN ($in) ORDER BY id");
    $mStmt->execute($ids); foreach ($mStmt->fetchAll() as $m) { $medMap[$m['prescription_id']][] = $m; }
}

$pageTitle  = 'My Prescriptions';
$activeMenu = 'prescriptions';
require_once __DIR__ . '/../includes/header.php';
?>
<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <div class="search-box"><i class="fas fa-magnifying-glass"></i><input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search code, diagnosis, doctor..."></div>
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($search): ?><a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a><?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> prescription(s)</span>
</form>

<div class="card table-card fade-in"><div class="card-body p-0">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Code</th><th>Doctor</th><th>Diagnosis</th><th>Medicines</th><th>Date</th><th class="text-end">Action</th></tr></thead>
        <tbody>
        <?php if ($prescriptions): foreach ($prescriptions as $r): ?>
            <tr>
                <td><span class="fw-semibold text-primary"><?= e($r['prescription_code']) ?></span></td>
                <td><?= e($r['doctor_name']) ?><br><small class="text-muted"><?= e($r['specialization']) ?></small></td>
                <td><?= e($r['diagnosis'] ?: '-') ?></td>
                <td><span class="badge bg-light text-dark"><?= count($medMap[$r['id']] ?? []) ?> item(s)</span></td>
                <td><?= formatDate($r['created_at']) ?></td>
                <td class="text-end">
                    <button class="btn btn-action btn-icon" title="View details" data-bs-toggle="modal" data-bs-target="#rxModal<?= $r['id'] ?>"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-action btn-icon" title="Print prescription" onclick="printPrescription(<?= $r['id'] ?>)"><i class="fas fa-print"></i></button>
                </td>
            </tr>
            <!-- Detail modal per prescription -->
            <div class="modal fade" id="rxModal<?= $r['id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-prescription-bottle-medical me-2 text-primary"></i><?= e($r['prescription_code']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body" id="rxPrint<?= $r['id'] ?>">
                            <div class="border-bottom pb-2 mb-3 d-flex justify-content-between"><div><strong><?= e($r['doctor_name']) ?></strong><br><small class="text-muted"><?= e($r['specialization']) ?></small></div><small class="text-muted"><?= formatDate($r['created_at']) ?></small></div>
                            <?php if ($r['diagnosis']): ?><p><strong>Diagnosis:</strong> <?= e($r['diagnosis']) ?></p><?php endif; ?>
                            <?php if (!empty($medMap[$r['id']])): ?>
                            <h6 class="fw-bold mb-2"><i class="fas fa-pills text-primary me-2"></i>Prescribed Medicines</h6>
                            <table class="table table-bordered table-sm">
                                <thead class="table-light"><tr><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th></tr></thead>
                                <tbody>
                                <?php foreach ($medMap[$r['id']] as $m): ?>
                                    <tr><td><?= e($m['medicine_name']) ?></td><td><?= e($m['dosage']) ?></td><td><?= e($m['frequency']) ?></td><td><?= e($m['duration']) ?></td><td><?= e($m['instructions']) ?></td></tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php endif; ?>
                            <?php if ($r['notes']): ?><p class="mt-2"><strong>Notes:</strong> <?= e($r['notes']) ?></p><?php endif; ?>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" onclick="printPrescription(<?= $r['id'] ?>)"><i class="fas fa-print me-2"></i>Print</button></div>
                    </div>
                </div>
            </div>
        <?php endforeach; else: ?>
            <tr><td colspan="6" class="empty-state"><i class="fas fa-prescription-bottle-medical d-block mb-2" style="font-size:2.4rem"></i>No prescriptions found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?search=' . urlencode($search)) ?></div>

<script>
function printPrescription(id) {
    var el = document.getElementById('rxPrint' + id);
    if (!el) return;
    var w = window.open('', '_blank');
    w.document.write('<html><head><title>Prescription</title>'
        + '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        + '<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">'
        + '</head><body style="padding:30px"><h3 style="color:#1d6fd6"><i class="fas fa-hospital"></i> Hospital Management System</h3>'
        + '<hr>' + el.innerHTML + '</body></html>');
    w.document.close();
    setTimeout(function(){ w.print(); w.close(); }, 400);
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
