<?php
// ============================================================
// MediCare BD – Full Seed Script
// Run once: http://localhost/<project>/seed.php
// Inserts 25 doctors, 7 receptionists, 45 patients (Bangladesh).
// Safe to re-run – uses INSERT IGNORE on unique codes/usernames.
// Delete this file after running.
// ============================================================
require_once __DIR__ . '/includes/functions.php';
$pdo = db();
$log = [];

// ── Helper ──
function ins($pdo, $sql, $params = []) {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int) $pdo->lastInsertId();
}
function ilog(&$log, $msg) { $log[] = $msg; }

// ═══════════════════ 1. DOCTORS ═══════════════════
$doctors = [
  ['DOC005','Dr. Ahmed Khalil',      'MBBS, MD (Cardiology)',         'Cardiology',      'Cardiology',      '01711-100001','a.khalil@medicarebd.test',    'Dhanmondi, Dhaka',         'available'],
  ['DOC006','Dr. Fatima Begum',      'MBBS, FCPS (Gynecology)',       'Gynecology',      'Gynecology',      '01711-100002','f.begum@medicarebd.test',     'Gulshan, Dhaka',           'available'],
  ['DOC007','Dr. Mohammad Hossain',  'MBBS, MS (Orthopedics)',        'Orthopedics',     'Orthopedics',     '01711-100003','m.hossain@medicarebd.test',   'Mirpur, Dhaka',            'available'],
  ['DOC008','Dr. Nusrat Jahan',      'MBBS, MD (Neurology)',          'Neurology',       'Neurology',       '01711-100004','n.jahan@medicarebd.test',     'Uttara, Dhaka',            'available'],
  ['DOC009','Dr. Karim Uddin',       'MBBS, DCH (Pediatrics)',        'Pediatrics',      'Pediatrics',      '01711-100005','k.uddin@medicarebd.test',     'Mohammadpur, Dhaka',       'available'],
  ['DOC010','Dr. Shahnaz Parvin',    'MBBS, FCPS (Dermatology)',      'Dermatology',     'Dermatology',     '01711-100006','s.parvin@medicarebd.test',    'Banani, Dhaka',            'available'],
  ['DOC011','Dr. Rafiqul Islam',     'MBBS, MS (General Surgery)',    'General Surgery', 'Surgery',         '01711-100007','r.islam@medicarebd.test',     'Old Dhaka, Dhaka',         'available'],
  ['DOC012','Dr. Sultana Razia',     'MBBS, MD (Endocrinology)',      'Endocrinology',   'Internal Medicine','01711-100008','sr.razia@medicarebd.test',   'Tejgaon, Dhaka',           'available'],
  ['DOC013','Dr. Tariqul Haque',     'MBBS, FCPS (Gastroenterology)','Gastroenterology','Gastroenterology','01711-100009','t.haque@medicarebd.test',     'Rampura, Dhaka',           'on_leave'],
  ['DOC014','Dr. Momena Khatun',     'MBBS, MD (Nephrology)',         'Nephrology',      'Nephrology',      '01711-100010','m.khatun@medicarebd.test',    'Jatrabari, Dhaka',         'available'],
  ['DOC015','Dr. Jahangir Alam',     'MBBS, MS (Urology)',            'Urology',         'Urology',         '01711-100011','j.alam@medicarebd.test',      'Narsingdi',                'available'],
  ['DOC016','Dr. Parveen Akter',     'MBBS, MCPS (ENT)',              'ENT',             'ENT',             '01711-100012','p.akter@medicarebd.test',     'Narayanganj',              'available'],
  ['DOC017','Dr. Motiur Rahman',     'MBBS, DO (Ophthalmology)',      'Ophthalmology',   'Ophthalmology',   '01711-100013','mt.rahman@medicarebd.test',   'Sylhet',                   'available'],
  ['DOC018','Dr. Rubina Chowdhury',  'MBBS, FCPS (Psychiatry)',       'Psychiatry',      'Psychiatry',      '01711-100014','r.chowdhury@medicarebd.test', 'Chittagong',               'available'],
  ['DOC019','Dr. Nazrul Islam',      'MBBS, MD (Oncology)',           'Oncology',        'Oncology',        '01711-100015','nz.islam@medicarebd.test',    'Rajshahi',                 'available'],
  ['DOC020','Dr. Sadia Islam',       'MBBS, FCPS (Rheumatology)',     'Rheumatology',    'Internal Medicine','01711-100016','sd.islam@medicarebd.test',   'Khulna',                   'available'],
  ['DOC021','Dr. Mizanur Rahman',    'MBBS, MS (Plastic Surgery)',    'Plastic Surgery', 'Surgery',         '01711-100017','mz.rahman@medicarebd.test',   'Barisal',                  'available'],
  ['DOC022','Dr. Arifa Sultana',     'MBBS, MD (Hematology)',         'Hematology',      'Internal Medicine','01711-100018','ar.sultana@medicarebd.test', 'Comilla',                  'on_leave'],
  ['DOC023','Dr. Shahidur Rahman',   'MBBS, FCPS (Pulmonology)',      'Pulmonology',     'Pulmonology',     '01711-100019','sh.rahman@medicarebd.test',   'Mymensingh',               'available'],
  ['DOC024','Dr. Nasreen Akhter',    'MBBS, MCh (Neurosurgery)',      'Neurosurgery',    'Neurosurgery',    '01711-100020','ns.akhter@medicarebd.test',   'Faridpur',                 'available'],
  ['DOC025','Dr. Ashraful Haque',    'MBBS, FCPS (Cardiology)',       'Cardiology',      'Cardiology',      '01711-100021','ash.haque@medicarebd.test',   'Noakhali',                 'available'],
  ['DOC026','Dr. Bilkis Begum',      'MBBS, MD (Geriatrics)',         'Geriatrics',      'Internal Medicine','01711-100022','bl.begum@medicarebd.test',   'Tangail',                  'available'],
  ['DOC027','Dr. Feroz Ahmed',       'MBBS, MS (Vascular Surgery)',   'Vascular Surgery','Surgery',         '01711-100023','fz.ahmed@medicarebd.test',    'Gazipur',                  'available'],
  ['DOC028','Dr. Monira Islam',      'MBBS, MD (Neonatology)',        'Neonatology',     'Pediatrics',      '01711-100024','mn.islam@medicarebd.test',    'Narayanganj',              'available'],
  ['DOC029','Dr. Zakir Hossain',     'MBBS, FCPS (Immunology)',       'Immunology',      'Internal Medicine','01711-100025','zk.hossain@medicarebd.test', 'Dinajpur',                 'available'],
];
$dSql = "INSERT IGNORE INTO doctors (doctor_code,name,qualification,specialization,department,phone,email,address,availability,status)
         VALUES (:c,:n,:q,:sp,:dp,:ph,:em,:ad,:av,'active')";
$dIns = $pdo->prepare($dSql);
$dc = 0;
foreach ($doctors as $d) {
    $dIns->execute([':c'=>$d[0],':n'=>$d[1],':q'=>$d[2],':sp'=>$d[3],':dp'=>$d[4],':ph'=>$d[5],':em'=>$d[6],':ad'=>$d[7],':av'=>$d[8]]);
    if ($dIns->rowCount()) $dc++;
}
ilog($log, "Doctors inserted/updated: $dc / " . count($doctors));

// ═══════════════════ 2. RECEPTIONISTS ═══════════════════
$receptionists = [
    ['recep2','Sumaiya Akter',  'sumaiya.r@medicarebd.test',  '01812-200001'],
    ['recep3','Ruhul Amin',     'ruhul.r@medicarebd.test',    '01812-200002'],
    ['recep4','Taslima Khanam', 'taslima.r@medicarebd.test',  '01812-200003'],
    ['recep5','Jahirul Islam',  'jahirul.r@medicarebd.test',  '01812-200004'],
    ['recep6','Nargis Sultana', 'nargis.r@medicarebd.test',   '01812-200005'],
    ['recep7','Kawsar Ahmed',   'kawsar.r@medicarebd.test',   '01812-200006'],
    ['recep8','Shirina Begum',  'shirina.r@medicarebd.test',  '01812-200007'],
];
$recepHash = password_hash('recep2024', PASSWORD_DEFAULT);
$rSql = "INSERT IGNORE INTO users (username,password_hash,full_name,email,role,phone,doctor_id,patient_id,status)
         VALUES (:u,:h,:n,:e,'receptionist',:p,NULL,NULL,'active')";
$rIns = $pdo->prepare($rSql);
$rc = 0;
foreach ($receptionists as $r) {
    $rIns->execute([':u'=>$r[0],':h'=>$recepHash,':n'=>$r[1],':e'=>$r[2],':p'=>$r[3]]);
    if ($rIns->rowCount()) $rc++;
}
ilog($log, "Receptionists inserted: $rc / " . count($receptionists) . " (password: recep2024)");

// ═══════════════════ 3. PATIENTS ═══════════════════
$patients = [
  ['PAT006','Md. Rahim Uddin',       45,'Male',  '01911-300001','rahim.u@mail.test',   'Dhanmondi, Dhaka',    'O+', 'Wife: 01911-300101',  'Hypertension'],
  ['PAT007','Nasreen Sultana',        32,'Female','01911-300002','nasreen.s@mail.test', 'Gulshan, Dhaka',      'A+', 'Husband: 01911-300102',NULL],
  ['PAT008','Kamal Hossain',          58,'Male',  '01911-300003','kamal.h@mail.test',   'Mirpur, Dhaka',       'B+', 'Son: 01911-300103',   'Diabetes Type 2'],
  ['PAT009','Farida Khanam',          27,'Female','01911-300004','farida.k@mail.test',  'Uttara, Dhaka',       'AB-','Mother: 01911-300104', NULL],
  ['PAT010','Jahangir Alam',          40,'Male',  '01911-300005','jahangir.a@mail.test','Mohammadpur, Dhaka',  'O-', 'Wife: 01911-300105',  'Asthma'],
  ['PAT011','Sharmin Akter',          23,'Female','01911-300006','sharmin.a@mail.test', 'Banani, Dhaka',       'A-', 'Father: 01911-300106', NULL],
  ['PAT012','Rafiqul Islam',          62,'Male',  '01911-300007','rafiqul.i@mail.test', 'Tejgaon, Dhaka',      'B-', 'Daughter: 01911-300107','Heart disease'],
  ['PAT013','Mst. Razia Begum',       50,'Female','01911-300008','razia.b@mail.test',   'Old Dhaka',           'O+', 'Son: 01911-300108',   'Arthritis'],
  ['PAT014','Mizanur Rahman',         35,'Male',  '01911-300009','mizan.r@mail.test',   'Narsingdi',           'A+', 'Wife: 01911-300109',  NULL],
  ['PAT015','Sumaiya Islam',          19,'Female','01911-300010','sumaiya.i@mail.test', 'Narayanganj',         'AB+','Father: 01911-300110', NULL],
  ['PAT016','Nurul Haque',            70,'Male',  '01911-300011','nurul.h@mail.test',   'Comilla',             'O+', 'Son: 01911-300111',   'COPD, Hypertension'],
  ['PAT017','Parveen Akter',          44,'Female','01911-300012','parveen.a@mail.test', 'Sylhet',              'B+', 'Husband: 01911-300112','Thyroid disorder'],
  ['PAT018','Shahidul Islam',         29,'Male',  '01911-300013','shahidul.i@mail.test','Chittagong',          'A-', 'Mother: 01911-300113', NULL],
  ['PAT019','Bilkis Akter',           55,'Female','01911-300014','bilkis.a@mail.test',  'Rajshahi',            'O-', 'Husband: 01911-300114','Kidney stones history'],
  ['PAT020','Moniruzzaman',           38,'Male',  '01911-300015','moniruz@mail.test',   'Khulna',              'B-', 'Wife: 01911-300115',  NULL],
  ['PAT021','Tahmina Begum',          31,'Female','01911-300016','tahmina.b@mail.test', 'Barisal',             'A+', 'Husband: 01911-300116',NULL],
  ['PAT022','Abdul Karim',            67,'Male',  '01911-300017','a.karim@mail.test',   'Mymensingh',          'O+', 'Son: 01911-300117',   'Diabetes, Glaucoma'],
  ['PAT023','Nusrat Jahan',           26,'Female','01911-300018','nusrat.j@mail.test',  'Faridpur',            'AB+','Father: 01911-300118', 'Allergic to sulfa'],
  ['PAT024','Ashraful Karim',         48,'Male',  '01911-300019','ashraf.k@mail.test',  'Noakhali',            'B+', 'Wife: 01911-300119',  'Hepatitis B carrier'],
  ['PAT025','Maliha Chowdhury',       21,'Female','01911-300020','maliha.c@mail.test',  'Tangail',             'A-', 'Mother: 01911-300120', NULL],
  ['PAT026','Hasibur Rahman',         53,'Male',  '01911-300021','hasib.r@mail.test',   'Gazipur',             'O+', 'Wife: 01911-300121',  'Hypertension, Obesity'],
  ['PAT027','Rubina Khanam',          36,'Female','01911-300022','rubina.k@mail.test',  'Dinajpur',            'AB-','Husband: 01911-300122',NULL],
  ['PAT028','Tariqul Haque',          42,'Male',  '01911-300023','tariq.h@mail.test',   'Jashore',             'B-', 'Wife: 01911-300123',  'Peptic ulcer'],
  ['PAT029','Fatema Tuz Zahra',       17,'Female','01911-300024','fatema.z@mail.test',  'Rangpur',             'O-', 'Mother: 01911-300124','Asthma'],
  ['PAT030','Nazrul Islam',           60,'Male',  '01911-300025','nazrul.i@mail.test',  'Bogura',              'A+', 'Son: 01911-300125',   'Diabetes, Neuropathy'],
  ['PAT031','Afsana Mim',             24,'Female','01911-300026','afsana.m@mail.test',  'Pabna',               'B+', 'Father: 01911-300126', NULL],
  ['PAT032','Zahirul Islam',          49,'Male',  '01911-300027','zahir.i@mail.test',   'Sirajganj',           'O+', 'Wife: 01911-300127',  'Gout'],
  ['PAT033','Suraya Akhter',          34,'Female','01911-300028','suraya.a@mail.test',  'Netrokona',           'A+', 'Husband: 01911-300128',NULL],
  ['PAT034','Feroz Khan',             56,'Male',  '01911-300029','feroz.k@mail.test',   'Kishoreganj',         'AB+','Son: 01911-300129',   'CKD Stage 3'],
  ['PAT035','Shahnaz Parveen',        41,'Female','01911-300030','shahnaz.p@mail.test', 'Narail',              'B+', 'Husband: 01911-300130','Hypothyroidism'],
  ['PAT036','Mofazzal Hossain',       73,'Male',  '01911-300031','mofaz.h@mail.test',   'Kushtia',             'O-', 'Daughter: 01911-300131','Alzheimer early stage'],
  ['PAT037','Tamanna Islam',          28,'Female','01911-300032','tamanna.i@mail.test', 'Meherpur',            'A-', 'Father: 01911-300132', NULL],
  ['PAT038','Shamsul Alam',           65,'Male',  '01911-300033','shams.a@mail.test',   'Jhenaidah',           'B-', 'Wife: 01911-300133',  'COPD'],
  ['PAT039','Nasim Akter',            30,'Female','01911-300034','nasim.a@mail.test',   'Magura',              'O+', 'Husband: 01911-300134',NULL],
  ['PAT040','Moshiur Rahman',         44,'Male',  '01911-300035','moshi.r@mail.test',   'Chuadanga',           'A+', 'Wife: 01911-300135',  'Hypertension'],
  ['PAT041','Rabeya Sultana',          8,'Female','01911-300036','rabeya.s@mail.test',  'Lakshmipur',          'AB+','Mother: 01911-300136','Childhood asthma'],
  ['PAT042','Saidur Rahman',          37,'Male',  '01911-300037','saidur.r@mail.test',  'Feni',                'B+', 'Wife: 01911-300137',  NULL],
  ['PAT043','Morsheda Khanam',        52,'Female','01911-300038','morshe.k@mail.test',  'Brahmanbaria',        'O+', 'Son: 01911-300138',   'Osteoporosis'],
  ['PAT044','Tanvir Ahmed',           22,'Male',  '01911-300039','tanvir.a@mail.test',  'Habiganj',            'A-', 'Father: 01911-300139', NULL],
  ['PAT045','Kulsum Begum',           61,'Female','01911-300040','kulsum.b@mail.test',  'Moulvibazar',         'O-', 'Son: 01911-300140',   'Diabetes, Hypertension'],
  ['PAT046','Imran Hossain',          16,'Male',  '01911-300041','imran.h@mail.test',   'Sunamganj',           'B-', 'Father: 01911-300141','Sickle cell trait'],
  ['PAT047','Meherunnesa',            47,'Female','01911-300042','meher.n@mail.test',   'Netrokona',           'AB-','Husband: 01911-300142','Lupus SLE'],
  ['PAT048','Sirajul Islam',          54,'Male',  '01911-300043','siraj.i@mail.test',   'Sherpur',             'O+', 'Wife: 01911-300143',  'Hepatitis C'],
  ['PAT049','Zinnat Ara',             39,'Female','01911-300044','zinnat.a@mail.test',  'Jamalpur',            'A+', 'Husband: 01911-300144',NULL],
  ['PAT050','Mahbubur Rahman',        66,'Male',  '01911-300045','mahbub.r@mail.test',  'Mymensingh',          'B+', 'Son: 01911-300145',   'Parkinson early'],
];
$pSql = "INSERT IGNORE INTO patients (patient_code,name,age,gender,phone,email,address,blood_group,emergency_contact,notes,status)
         VALUES (:c,:n,:a,:g,:ph,:em,:ad,:bl,:ec,:nt,'active')";
$pIns = $pdo->prepare($pSql);
$pc = 0;
foreach ($patients as $p) {
    $pIns->execute([':c'=>$p[0],':n'=>$p[1],':a'=>$p[2],':g'=>$p[3],':ph'=>$p[4],':em'=>$p[5],':ad'=>$p[6],':bl'=>$p[7],':ec'=>$p[8],':nt'=>$p[9]]);
    if ($pIns->rowCount()) $pc++;
}
ilog($log, "Patients inserted: $pc / " . count($patients));

?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Seed Results</title>
<link href="<?= BASE_URL ?>/assets/css/vendor/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/vendor/all.min.css" rel="stylesheet">
<style>body{font-family:'Inter',sans-serif;background:#eef5f2;padding:40px 16px;}</style>
</head><body>
<div class="container" style="max-width:720px">
<div class="card shadow-sm border-0 rounded-4 p-4">
    <h2 class="fw-bold mb-1" style="color:#006a4e"><i class="fas fa-database me-2"></i>MediCare BD – Seed Complete</h2>
    <p class="text-muted mb-3">Bangladesh doctors, receptionists and patients have been inserted.</p>
    <ul class="list-group list-group-flush mb-3">
        <?php foreach ($log as $l): ?>
        <li class="list-group-item border-0"><i class="fas fa-circle-check text-success me-2"></i><?= htmlspecialchars($l) ?></li>
        <?php endforeach; ?>
    </ul>
    <div class="alert alert-info mb-3">
        <strong>Receptionist accounts</strong> (recep2–recep8) have been created with password <code>recep2024</code>.<br>
        You can change individual passwords via Admin → User Management.
    </div>
    <div class="alert alert-warning">
        <i class="fas fa-triangle-exclamation me-2"></i>
        <strong>Delete <code>seed.php</code> from your server now</strong> — it inserts data without authentication.
    </div>
    <a href="<?= htmlspecialchars(defined('BASE_URL') ? BASE_URL . '/admin/dashboard.php' : '/hospital-management-system/admin/dashboard.php') ?>"
       class="btn btn-primary me-2"><i class="fas fa-gauge-high me-2"></i>Go to Admin Dashboard</a>
    <a href="<?= htmlspecialchars(defined('BASE_URL') ? BASE_URL . '/index.php' : '/hospital-management-system/index.php') ?>"
       class="btn btn-light"><i class="fas fa-house me-2"></i>Homepage</a>
</div>
</div>
</body></html>
