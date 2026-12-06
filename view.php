<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireAccess('billing', 'view');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT b.*, p.name AS patient_name, p.patient_code, p.phone AS patient_phone, p.address AS patient_address FROM bills b JOIN patients p ON p.id=b.patient_id WHERE b.id=:id");
$stmt->execute([':id'=>$id]); $bill = $stmt->fetch();
if (!$bill) { flash('error', 'Bill not found.'); redirect(BASE_URL . '/modules/billing/index.php'); }

$payments = $pdo->prepare("SELECT * FROM payments WHERE bill_id=:id ORDER BY id"); $payments->execute([':id'=>$id]); $payments = $payments->fetchAll();
$totalPaid = array_sum(array_column($payments, 'amount_paid'));
$due = max(0, (float)$bill['final_amount'] - (float)$totalPaid);

$pageTitle = 'Invoice';
$activeMenu = 'billing';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= BASE_URL ?>/modules/billing/index.php" class="btn btn-light"><i class="fas fa-arrow-left me-2"></i>Back</a>
    <button class="btn btn-primary" onclick="printArea('invoiceArea')"><i class="fas fa-print me-2"></i>Print Invoice</button>
</div>

<div id="invoiceArea">
    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-0"><i class="fas fa-hospital me-2"></i>Hospital Management System</h2>
                    <p class="text-muted small mb-1">12 Health Avenue, Springfield &middot; Phone: 555-0100</p>
                    <p class="text-muted small mb-0">Email: billing@hms.test</p>
                </div>
                <div class="text-end">
                    <h4 class="fw-bold">INVOICE</h4>
                    <p class="mb-0"><?= e($bill['bill_code']) ?></p>
                    <p class="text-muted small mb-0"><?= formatDate($bill['created_at']) ?></p>
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-md-6">
                    <p class="text-muted small mb-1 fw-semibold text-uppercase">Billed To</p>
                    <h6 class="fw-bold mb-1"><?= e($bill['patient_name']) ?></h6>
                    <p class="mb-0 text-muted small"><?= e($bill['patient_code']) ?></p>
                    <p class="mb-0 text-muted small"><?= e($bill['patient_phone']) ?></p>
                    <p class="mb-0 text-muted small"><?= e($bill['patient_address']) ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted small mb-1 fw-semibold text-uppercase">Payment Status</p>
                    <?= paymentStatusBadge($bill['payment_status']) ?>
                    <p class="text-muted small mb-0 mt-2"><?= nl2br(e($bill['notes'])) ?></p>
                </div>
            </div>
            <table class="table table-bordered">
                <thead class="table-light"><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                    <tr><td>Consultation Fee</td><td class="text-end"><?= formatMoney($bill['consultation_fee']) ?></td></tr>
                    <tr><td>Treatment Charges</td><td class="text-end"><?= formatMoney($bill['treatment_charges']) ?></td></tr>
                    <tr><td>Medicine Charges</td><td class="text-end"><?= formatMoney($bill['medicine_charges']) ?></td></tr>
                    <tr><td>Discount</td><td class="text-end text-danger">- <?= formatMoney($bill['discount']) ?></td></tr>
                    <tr><td colspan="2" class="text-end"><hr class="my-1"></td></tr>
                    <tr><td class="text-end fw-bold">Total</td><td class="text-end"><?= formatMoney($bill['total_amount']) ?></td></tr>
                    <tr class="table-light"><td class="text-end fw-bold h5 mb-0">Final Payable</td><td class="text-end h5 fw-bold text-primary mb-0"><?= formatMoney($bill['final_amount']) ?></td></tr>
                </tbody>
            </table>
            <div class="row mt-3">
                <div class="col-md-6">
                    <p class="fw-semibold mb-1">Payment Summary</p>
                    <p class="small mb-0">Amount Paid: <strong><?= formatMoney($totalPaid) ?></strong></p>
                    <p class="small mb-0">Balance Due: <strong><?= formatMoney($due) ?></strong></p>
                </div>
                <div class="col-md-6 text-md-end mt-4">
                    <p class="small text-muted mb-0">This is a computer-generated invoice and does not require a signature.</p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
