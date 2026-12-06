<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/guard.php';

$statusFilter = clean($_GET['status'] ?? '');
$baseUrl = BASE_URL . '/patient/billing.php';

$where  = "b.patient_id = :p";
$params = [':p' => $pid];
if ($statusFilter !== '') {
    $where .= " AND b.payment_status = :st";
    $params[':st'] = $statusFilter;
}

$cStmt = $pdo->prepare("SELECT COUNT(*) FROM bills b WHERE $where");
$cStmt->execute($params); $total = (int) $cStmt->fetchColumn();
$page  = max(1, (int) ($_GET['page'] ?? 1));
$paging = paginate($page, 10, $total);

$stmt = $pdo->prepare("SELECT b.* FROM bills b WHERE $where ORDER BY b.created_at DESC LIMIT {$paging['limit']} OFFSET {$paging['offset']}");
$stmt->execute($params); $bills = $stmt->fetchAll();

// Summary totals
$sumQ = $pdo->prepare("SELECT COALESCE(SUM(final_amount),0) AS total, COALESCE(SUM(CASE WHEN payment_status='paid' THEN final_amount END),0) AS paid, COALESCE(SUM(CASE WHEN payment_status='unpaid' THEN final_amount END),0) AS unpaid FROM bills WHERE patient_id=:p");
$sumQ->execute([':p' => $pid]); $summary = $sumQ->fetch();

$pageTitle  = 'My Billing';
$activeMenu = 'billing';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 stagger mb-4">
    <div class="col-md-4">
        <div class="stat-card blue"><div class="stat-icon"><i class="fas fa-file-invoice-dollar"></i></div><div class="stat-info"><div class="stat-value"><?= formatMoney($summary['total']) ?></div><div class="stat-label">Total Billed</div></div></div>
    </div>
    <div class="col-md-4">
        <div class="stat-card green"><div class="stat-icon"><i class="fas fa-circle-check"></i></div><div class="stat-info"><div class="stat-value"><?= formatMoney($summary['paid']) ?></div><div class="stat-label">Amount Paid</div></div></div>
    </div>
    <div class="col-md-4">
        <div class="stat-card rose"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-info"><div class="stat-value"><?= formatMoney($summary['unpaid']) ?></div><div class="stat-label">Outstanding</div></div></div>
    </div>
</div>

<form class="filter-bar" method="get" action="<?= $baseUrl ?>">
    <select class="form-select" name="status" style="max-width:160px;">
        <option value="">All Statuses</option>
        <?php foreach (['paid','unpaid','partial'] as $s): ?><option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-soft" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    <?php if ($statusFilter): ?><a href="<?= $baseUrl ?>" class="btn btn-light"><i class="fas fa-rotate me-1"></i>Reset</a><?php endif; ?>
    <span class="ms-auto text-muted small"><?= $total ?> bill(s)</span>
</form>

<div class="card table-card fade-in"><div class="card-body p-0">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Bill #</th><th>Consultation</th><th>Treatment</th><th>Medicine</th><th>Discount</th><th>Total</th><th>Status</th><th>Date</th><th class="text-end">Action</th></tr></thead>
        <tbody>
        <?php if ($bills): foreach ($bills as $b): ?>
            <tr>
                <td><span class="fw-semibold text-primary"><?= e($b['bill_code']) ?></span></td>
                <td><?= formatMoney($b['consultation_fee']) ?></td>
                <td><?= formatMoney($b['treatment_charges']) ?></td>
                <td><?= formatMoney($b['medicine_charges']) ?></td>
                <td class="text-danger">-<?= formatMoney($b['discount']) ?></td>
                <td><strong><?= formatMoney($b['final_amount']) ?></strong></td>
                <td><?= paymentStatusBadge($b['payment_status']) ?></td>
                <td><?= formatDate($b['created_at']) ?></td>
                <td class="text-end">
                    <button class="btn btn-action btn-icon" title="View invoice" data-bs-toggle="modal" data-bs-target="#billModal<?= $b['id'] ?>"><i class="fas fa-receipt"></i></button>
                    <button class="btn btn-action btn-icon" title="Print invoice" onclick="printInvoice(<?= $b['id'] ?>)"><i class="fas fa-print"></i></button>
                </td>
            </tr>
            <!-- Invoice modal -->
            <div class="modal fade" id="billModal<?= $b['id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-receipt me-2 text-primary"></i>Invoice <?= e($b['bill_code']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body" id="invoice<?= $b['id'] ?>">
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                                <div><h4 class="text-primary fw-bold mb-0"><i class="fas fa-hospital me-2"></i>MediCare+</h4><small class="text-muted">Hospital Management System</small></div>
                                <div class="text-end"><h5 class="fw-bold mb-0">INVOICE</h5><p class="mb-0 text-muted small"><?= e($b['bill_code']) ?></p><p class="mb-0 text-muted small"><?= formatDate($b['created_at']) ?></p></div>
                            </div>
                            <table class="table table-bordered">
                                <thead class="table-light"><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
                                <tbody>
                                    <tr><td>Consultation Fee</td><td class="text-end"><?= formatMoney($b['consultation_fee']) ?></td></tr>
                                    <tr><td>Treatment Charges</td><td class="text-end"><?= formatMoney($b['treatment_charges']) ?></td></tr>
                                    <tr><td>Medicine Charges</td><td class="text-end"><?= formatMoney($b['medicine_charges']) ?></td></tr>
                                    <tr><td>Discount</td><td class="text-end text-danger">- <?= formatMoney($b['discount']) ?></td></tr>
                                    <tr class="fw-bold table-light"><td>Total Payable</td><td class="text-end text-primary"><?= formatMoney($b['final_amount']) ?></td></tr>
                                </tbody>
                            </table>
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Payment Status:</span><?= paymentStatusBadge($b['payment_status']) ?>
                            </div>
                            <?php if ($b['notes']): ?><p class="text-muted small mt-2 mb-0"><strong>Notes:</strong> <?= e($b['notes']) ?></p><?php endif; ?>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" onclick="printInvoice(<?= $b['id'] ?>)"><i class="fas fa-print me-2"></i>Print</button></div>
                    </div>
                </div>
            </div>
        <?php endforeach; else: ?>
            <tr><td colspan="9" class="empty-state"><i class="fas fa-file-invoice-dollar d-block mb-2" style="font-size:2.4rem"></i>No bills found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<div class="mt-3"><?= paginationLinks($paging, $baseUrl . '?status=' . urlencode($statusFilter)) ?></div>

<script>
function printInvoice(id) {
    var el = document.getElementById('invoice' + id);
    if (!el) return;
    var w = window.open('', '_blank');
    w.document.write('<html><head><title>Invoice</title>'
        + '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        + '</head><body style="padding:30px">' + el.innerHTML + '</body></html>');
    w.document.close();
    setTimeout(function(){ w.print(); w.close(); }, 400);
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
