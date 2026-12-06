<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('billing');

$pdo = db();
$search = clean($_GET['search'] ?? '');
$statusFilter = clean($_GET['status'] ?? '');
$baseUrl = BASE_URL . '/modules/billing/index.php';

$where = " WHERE 1=1"; $params = [];
if ($search !== '') {
    $where .= " AND (b.bill_code LIKE :s OR p.name LIKE :s2 OR p.patient_code LIKE :s3)";
    $params[':s'] = $params[':s2'] = $params[':s3'] = '%' . $search . '%';
}
if ($statusFilter !== '') { $where .= " AND b.payment_status = :st"; $params[':st'] = $statusFilter; }

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM bills b JOIN patients p ON p.id=b.patient_id $where");
$countStmt->execute($params); $total = (int) $countStmt->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1)); $paging = paginate($page, 10, $total);

$sql = "SELECT b.*, p.name AS patient_name, p.patient_code FROM bills b JOIN patients p ON p.id=b.patient_id $where ORDER BY b.created_at DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}";
$stmt = $pdo->prepare($sql); $stmt->execute($params); $bills = $stmt->fetchAll();

$patients = $pdo->query("SELECT id, patient_code, name FROM patients WHERE status='active' ORDER BY name")->fetchAll();
$appts = $pdo->query("SELECT a.id, a.appointment_code, p.name AS patient_name FROM appointments a JOIN patients p ON p.id=a.patient_id ORDER BY a.appointment_date DESC LIMIT 50")->fetchAll();

$canEdit = hasAccess('billing', 'edit');
$canDelete = hasAccess('billing', 'delete');

$pageTitle = 'Billing Management';
$activeMenu = 'billing';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div></div>
    <?php if (hasAccess('billing','create')): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#billModal" onclick="resetBillModal()"><i class="fas fa-plus me-2"></i>Generate Bill</button>
    <?php endif; ?>
</div>

<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <div class="search-box"><i class="fas fa-magnifying-glass"></i><input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search bill code, patient..."></div>
    <select class="form-select" name="status" style="max-width:160px;">
        <option value="">All Statuses</option>
        <?php foreach (['paid','unpaid','partial'] as $s): ?><option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($search||$statusFilter): ?><a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a><?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> bill(s)</span>
</form>

<div class="card table-card fade-in"><div class="card-body p-0">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Bill #</th><th>Patient</th><th>Consultation</th><th>Treatment</th><th>Medicine</th><th>Discount</th><th>Total</th><th>Status</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php if ($bills): foreach ($bills as $b): ?>
            <tr>
                <td><span class="fw-semibold text-primary"><?= e($b['bill_code']) ?></span></td>
                <td><?= e($b['patient_name']) ?><br><small class="text-muted"><?= e($b['patient_code']) ?></small></td>
                <td><?= formatMoney($b['consultation_fee']) ?></td>
                <td><?= formatMoney($b['treatment_charges']) ?></td>
                <td><?= formatMoney($b['medicine_charges']) ?></td>
                <td>-<?= formatMoney($b['discount']) ?></td>
                <td><strong><?= formatMoney($b['final_amount']) ?></strong></td>
                <td><?= paymentStatusBadge($b['payment_status']) ?></td>
                <td><?= formatDate($b['created_at']) ?></td>
                <td class="text-end">
                    <a href="<?= BASE_URL ?>/modules/billing/view.php?id=<?= $b['id'] ?>" class="btn btn-action btn-icon" title="View / Print Invoice"><i class="fas fa-receipt"></i></a>
                    <?php if ($canEdit): ?>
                    <button class="btn btn-action btn-icon" title="Edit" data-bs-toggle="modal" data-bs-target="#billModal"
                        data-id="<?= $b['id'] ?>" data-patient="<?= e($b['patient_id']) ?>" data-appt="<?= e($b['appointment_id']) ?>"
                        data-consultation="<?= e($b['consultation_fee']) ?>" data-treatment="<?= e($b['treatment_charges']) ?>"
                        data-medicine="<?= e($b['medicine_charges']) ?>" data-discount="<?= e($b['discount']) ?>"
                        data-final="<?= e($b['final_amount']) ?>" data-status="<?= e($b['payment_status']) ?>" data-notes="<?= e($b['notes']) ?>" onclick="fillBillModal(this)"><i class="fas fa-pen"></i></button>
                    <?php endif; ?>
                    <?php if ($canDelete): ?>
                    <button class="btn btn-action btn-icon danger" title="Delete" data-delete-url="<?= BASE_URL ?>/modules/billing/delete.php?id=<?= $b['id'] ?>" data-delete-name="<?= e($b['bill_code']) ?>"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="10" class="empty-state"><i class="fas fa-file-invoice-dollar d-block mb-2" style="font-size:2.4rem"></i>No bills found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?' . http_build_query(['search'=>$search,'status'=>$statusFilter])) ?></div>

<div class="modal fade" id="billModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="post" action="<?= BASE_URL ?>/modules/billing/save.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" id="b_id">
                <div class="modal-header"><h5 class="modal-title" id="b_title"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Generate Bill</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Patient *</label>
                        <select class="form-select" name="patient_id" id="b_patient" required>
                            <option value="">Select patient...</option>
                            <?php foreach ($patients as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['patient_code'].' - '.$p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Appointment</label>
                        <select class="form-select" name="appointment_id" id="b_appt"><option value="">None</option>
                            <?php foreach ($appts as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['appointment_code'].' - '.$a['patient_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Consultation Fee</label><div class="input-group"><span class="input-group-text">$</span><input type="number" step="0.01" min="0" class="form-control" name="consultation_fee" id="consultation_fee" value="0" oninput="recalcBill()"></div></div>
                    <div class="col-md-3"><label class="form-label">Treatment Charges</label><div class="input-group"><span class="input-group-text">$</span><input type="number" step="0.01" min="0" class="form-control" name="treatment_charges" id="treatment_charges" value="0" oninput="recalcBill()"></div></div>
                    <div class="col-md-3"><label class="form-label">Medicine Charges</label><div class="input-group"><span class="input-group-text">$</span><input type="number" step="0.01" min="0" class="form-control" name="medicine_charges" id="medicine_charges" value="0" oninput="recalcBill()"></div></div>
                    <div class="col-md-3"><label class="form-label">Discount</label><div class="input-group"><span class="input-group-text">$</span><input type="number" step="0.01" min="0" class="form-control" name="discount" id="discount" value="0" oninput="recalcBill()"></div></div>
                    <div class="col-md-6"><label class="form-label">Payment Status</label>
                        <select class="form-select" name="payment_status" id="b_status">
                            <?php foreach (['unpaid','partial','paid'] as $s): ?><option value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Amount Paid</label><div class="input-group"><span class="input-group-text">$</span><input type="number" step="0.01" min="0" class="form-control" name="paid_amount" id="paid_amount" value="0"></div></div>
                    <div class="col-12"><label class="form-label">Notes</label><input type="text" class="form-control" name="notes" id="b_notes"></div>
                </div>
                <input type="hidden" name="total_amount" id="total_amount" value="0">
                <input type="hidden" name="final_amount" id="final_amount" value="0">
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center">
                <div class="text-end"><span class="text-muted small me-2">Payable:</span><span class="h4 fw-bold text-success mb-0" id="billSummary">$0.00</span></div>
                <div><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary ms-2"><i class="fas fa-save me-2"></i>Save Bill</button></div>
            </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetBillModal(){document.getElementById('b_title').innerHTML='<i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Generate Bill';document.getElementById('b_id').value='';document.getElementById('b_patient').value='';document.getElementById('b_appt').value='';document.getElementById('consultation_fee').value=0;document.getElementById('treatment_charges').value=0;document.getElementById('medicine_charges').value=0;document.getElementById('discount').value=0;document.getElementById('b_status').value='unpaid';document.getElementById('paid_amount').value=0;document.getElementById('b_notes').value='';recalcBill();}
function fillBillModal(b){document.getElementById('b_title').innerHTML='<i class="fas fa-pen me-2 text-primary"></i>Edit Bill';document.getElementById('b_id').value=b.dataset.id;document.getElementById('b_patient').value=b.dataset.patient;document.getElementById('b_appt').value=b.dataset.appt;document.getElementById('consultation_fee').value=b.dataset.consultation;document.getElementById('treatment_charges').value=b.dataset.treatment;document.getElementById('medicine_charges').value=b.dataset.medicine;document.getElementById('discount').value=b.dataset.discount;document.getElementById('b_status').value=b.dataset.status;document.getElementById('paid_amount').value=b.dataset.final||0;document.getElementById('b_notes').value=b.dataset.notes;recalcBill();}
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
