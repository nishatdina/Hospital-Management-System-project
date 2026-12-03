<?php
// JSON endpoint for the topbar quick search.
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

header('Content-Type: application/json');
$q = trim($_GET['q'] ?? '');
if ($q === '' || strlen($q) < 2) {
    echo json_encode(['patients' => [], 'doctors' => []]);
    exit;
}

$pdo = db();
$like = '%' . $q . '%';
$out = ['patients' => [], 'doctors' => []];

if (hasAccess('patients', 'view')) {
    $stmt = $pdo->prepare("SELECT id, patient_code AS code, name FROM patients WHERE name LIKE :q OR patient_code LIKE :q2 OR phone LIKE :q3 ORDER BY name LIMIT 6");
    $stmt->execute([':q' => $like, ':q2' => $like, ':q3' => $like]);
    $out['patients'] = $stmt->fetchAll();
}
if (hasAccess('doctors', 'view')) {
    $stmt = $pdo->prepare("SELECT id, name, specialization FROM doctors WHERE name LIKE :q OR specialization LIKE :q2 OR doctor_code LIKE :q3 ORDER BY name LIMIT 6");
    $stmt->execute([':q' => $like, ':q2' => $like, ':q3' => $like]);
    $out['doctors'] = $stmt->fetchAll();
}
echo json_encode($out);
