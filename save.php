<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(BASE_URL . '/modules/billing/index.php'); }
if (!verifyCsrf()) { flash('error', 'Invalid session token.'); redirect(BASE_URL . '/modules/billing/index.php'); }

$id = (int) ($_POST['id'] ?? 0);
enforceAccess('billing', $id ? 'edit' : 'create');

$patientId = (int) ($_POST['patient_id'] ?? 0);
$appointmentId = (int) ($_POST['appointment_id'] ?? 0);
if ($patientId <= 0) { flash('error', 'Patient is required.'); redirect(BASE_URL . '/modules/billing/index.php'); }

$consultation = (float) ($_POST['consultation_fee'] ?? 0);
$treatment    = (float) ($_POST['treatment_charges'] ?? 0);
$medicine     = (float) ($_POST['medicine_charges'] ?? 0);
$discount     = (float) ($_POST['discount'] ?? 0);
$notes        = clean($_POST['notes'] ?? '');
$chosenStatus = clean($_POST['payment_status'] ?? 'unpaid');
if (!in_array($chosenStatus, ['paid','unpaid','partial'], true)) { $chosenStatus = 'unpaid'; }

$total = $consultation + $treatment + $medicine;
$final = max(0, $total - $discount);

$paidAmount = (float) ($_POST['paid_amount'] ?? 0);
// Derive final payment status
if ($paidAmount >= $final && $final > 0) { $status = 'paid'; }
elseif ($paidAmount > 0) { $status = 'partial'; }
else { $status = $chosenStatus; if ($status === 'paid') { $paidAmount = $final; } }

$pdo = db();
try {
    $pdo->beginTransaction();
    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE bills SET patient_id=:p, appointment_id=:a, consultation_fee=:c, treatment_charges=:t, medicine_charges=:m, discount=:d, total_amount=:tot, final_amount=:fin, payment_status=:st, notes=:n WHERE id=:id");
        $stmt->execute([':p'=>$patientId,':a'=>$appointmentId>0?$appointmentId:null,':c'=>$consultation,':t'=>$treatment,':m'=>$medicine,':d'=>$discount,':tot'=>$total,':fin'=>$final,':st'=>$status,':n'=>$notes,':id'=>$id]);
        $pdo->prepare("DELETE FROM payments WHERE bill_id=:bid")->execute([':bid'=>$id]);
        flash('success', 'Bill updated successfully.');
    } else {
        $code = generateCode('bills', 'bill_code', 'BIL', 3);
        $stmt = $pdo->prepare("INSERT INTO bills (bill_code, patient_id, appointment_id, consultation_fee, treatment_charges, medicine_charges, discount, total_amount, final_amount, payment_status, notes) VALUES (:code,:p,:a,:c,:t,:m,:d,:tot,:fin,:st,:n)");
        $stmt->execute([':code'=>$code,':p'=>$patientId,':a'=>$appointmentId>0?$appointmentId:null,':c'=>$consultation,':t'=>$treatment,':m'=>$medicine,':d'=>$discount,':tot'=>$total,':fin'=>$final,':st'=>$status,':n'=>$notes]);
        $id = (int) $pdo->lastInsertId();
        flash('success', "Bill $code generated successfully.");
    }
    if ($paidAmount > 0) {
        $pay = $pdo->prepare("INSERT INTO payments (bill_id, amount_paid, payment_method, payment_date) VALUES (:bid,:amt,'Cash',CURDATE())");
        $pay->execute([':bid'=>$id, ':amt'=>$paidAmount]);
    }
    $pdo->commit();
} catch (PDOException $ex) {
    $pdo->rollBack();
    flash('error', 'Could not save bill: ' . $ex->getMessage());
}
redirect(BASE_URL . '/modules/billing/index.php');
