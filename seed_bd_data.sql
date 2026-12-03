-- ============================================================
-- Bangladesh Seed Data: doctors, receptionists, patients
-- Run AFTER hospital_management.sql (or migrate.php).
-- Currency is BDT (৳). All amounts in Taka.
-- ============================================================
USE hospital_management_system;

SET NAMES utf8mb4;

-- ────────────────────────────────────────
-- 1. DOCTORS (25 Bangladesh names)
-- ────────────────────────────────────────
INSERT IGNORE INTO doctors (doctor_code, name, qualification, specialization, department, phone, email, address, availability, status) VALUES
('DOC005','Dr. Ahmed Khalil',      'MBBS, MD (Cardiology)',         'Cardiology',      'Cardiology',      '01711-100001','a.khalil@medicarebd.test',    'Dhanmondi, Dhaka',         'available',   'active'),
('DOC006','Dr. Fatima Begum',      'MBBS, FCPS (Gynecology)',       'Gynecology',      'Gynecology',      '01711-100002','f.begum@medicarebd.test',     'Gulshan, Dhaka',           'available',   'active'),
('DOC007','Dr. Mohammad Hossain',  'MBBS, MS (Orthopedics)',        'Orthopedics',     'Orthopedics',     '01711-100003','m.hossain@medicarebd.test',   'Mirpur, Dhaka',            'available',   'active'),
('DOC008','Dr. Nusrat Jahan',      'MBBS, MD (Neurology)',          'Neurology',       'Neurology',       '01711-100004','n.jahan@medicarebd.test',     'Uttara, Dhaka',            'available',   'active'),
('DOC009','Dr. Karim Uddin',       'MBBS, DCH (Pediatrics)',        'Pediatrics',      'Pediatrics',      '01711-100005','k.uddin@medicarebd.test',     'Mohammadpur, Dhaka',       'available',   'active'),
('DOC010','Dr. Shahnaz Parvin',    'MBBS, FCPS (Dermatology)',      'Dermatology',     'Dermatology',     '01711-100006','s.parvin@medicarebd.test',    'Banani, Dhaka',            'available',   'active'),
('DOC011','Dr. Rafiqul Islam',     'MBBS, MS (General Surgery)',    'General Surgery', 'Surgery',         '01711-100007','r.islam@medicarebd.test',     'Old Dhaka, Dhaka',         'available',   'active'),
('DOC012','Dr. Sultana Razia',     'MBBS, MD (Endocrinology)',      'Endocrinology',   'Internal Medicine','01711-100008','sr.razia@medicarebd.test',   'Tejgaon, Dhaka',           'available',   'active'),
('DOC013','Dr. Tariqul Haque',     'MBBS, FCPS (Gastroenterology)', 'Gastroenterology','Gastroenterology','01711-100009','t.haque@medicarebd.test',     'Rampura, Dhaka',           'on_leave',    'active'),
('DOC014','Dr. Momena Khatun',     'MBBS, MD (Nephrology)',         'Nephrology',      'Nephrology',      '01711-100010','m.khatun@medicarebd.test',    'Jatrabari, Dhaka',         'available',   'active'),
('DOC015','Dr. Jahangir Alam',     'MBBS, MS (Urology)',            'Urology',         'Urology',         '01711-100011','j.alam@medicarebd.test',      'Narsingdi, Dhaka Div',     'available',   'active'),
('DOC016','Dr. Parveen Akter',     'MBBS, MCPS (ENT)',              'ENT',             'ENT',             '01711-100012','p.akter@medicarebd.test',     'Narayanganj',              'available',   'active'),
('DOC017','Dr. Motiur Rahman',     'MBBS, DO (Ophthalmology)',      'Ophthalmology',   'Ophthalmology',   '01711-100013','mt.rahman@medicarebd.test',   'Sylhet',                   'available',   'active'),
('DOC018','Dr. Rubina Chowdhury',  'MBBS, FCPS (Psychiatry)',       'Psychiatry',      'Psychiatry',      '01711-100014','r.chowdhury@medicarebd.test', 'Chittagong',               'available',   'active'),
('DOC019','Dr. Nazrul Islam',      'MBBS, MD (Oncology)',           'Oncology',        'Oncology',        '01711-100015','nz.islam@medicarebd.test',    'Rajshahi',                 'available',   'active'),
('DOC020','Dr. Sadia Islam',       'MBBS, FCPS (Rheumatology)',     'Rheumatology',    'Internal Medicine','01711-100016','sd.islam@medicarebd.test',   'Khulna',                   'available',   'active'),
('DOC021','Dr. Mizanur Rahman',    'MBBS, MS (Plastic Surgery)',    'Plastic Surgery', 'Surgery',         '01711-100017','mz.rahman@medicarebd.test',   'Barisal',                  'available',   'active'),
('DOC022','Dr. Arifa Sultana',     'MBBS, MD (Hematology)',         'Hematology',      'Internal Medicine','01711-100018','ar.sultana@medicarebd.test', 'Comilla',                  'on_leave',    'active'),
('DOC023','Dr. Shahidur Rahman',   'MBBS, FCPS (Pulmonology)',      'Pulmonology',     'Pulmonology',     '01711-100019','sh.rahman@medicarebd.test',   'Mymensingh',               'available',   'active'),
('DOC024','Dr. Nasreen Akhter',    'MBBS, MCh (Neurosurgery)',      'Neurosurgery',    'Neurosurgery',    '01711-100020','ns.akhter@medicarebd.test',   'Faridpur',                 'available',   'active'),
('DOC025','Dr. Ashraful Haque',    'MBBS, FCPS (Cardiology)',       'Cardiology',      'Cardiology',      '01711-100021','ash.haque@medicarebd.test',   'Noakhali',                 'available',   'active'),
('DOC026','Dr. Bilkis Begum',      'MBBS, MD (Geriatrics)',         'Geriatrics',      'Internal Medicine','01711-100022','bl.begum@medicarebd.test',   'Tangail',                  'available',   'active'),
('DOC027','Dr. Feroz Ahmed',       'MBBS, MS (Vascular Surgery)',   'Vascular Surgery','Surgery',         '01711-100023','fz.ahmed@medicarebd.test',    'Gazipur',                  'available',   'active'),
('DOC028','Dr. Monira Islam',      'MBBS, MD (Neonatology)',        'Neonatology',     'Pediatrics',      '01711-100024','mn.islam@medicarebd.test',    'Narayanganj',              'available',   'active'),
('DOC029','Dr. Zakir Hossain',     'MBBS, FCPS (Immunology)',       'Immunology',      'Internal Medicine','01711-100025','zk.hossain@medicarebd.test', 'Dinajpur',                 'available',   'active');

-- ────────────────────────────────────────
-- 2. RECEPTIONISTS (7 users, role=receptionist)
--    Password for all: recep2024  (hash below is bcrypt of recep2024)
--    Generate a fresh hash with: password_hash('recep2024', PASSWORD_DEFAULT)
--    Using a pre-generated hash (recep2024):
-- ────────────────────────────────────────
INSERT IGNORE INTO users (username, password_hash, full_name, email, role, phone, doctor_id, patient_id, status) VALUES
('recep2', '$2y$12$KI8Jx3..placeholderHashA.....xxxxxxxxxxxxxxxxxxxxxxxxx', 'Sumaiya Akter',    'sumaiya.r@medicarebd.test',  'receptionist','01812-200001',NULL,NULL,'active'),
('recep3', '$2y$12$KI8Jx3..placeholderHashA.....xxxxxxxxxxxxxxxxxxxxxxxxx', 'Ruhul Amin',       'ruhul.r@medicarebd.test',    'receptionist','01812-200002',NULL,NULL,'active'),
('recep4', '$2y$12$KI8Jx3..placeholderHashA.....xxxxxxxxxxxxxxxxxxxxxxxxx', 'Taslima Khanam',   'taslima.r@medicarebd.test',  'receptionist','01812-200003',NULL,NULL,'active'),
('recep5', '$2y$12$KI8Jx3..placeholderHashA.....xxxxxxxxxxxxxxxxxxxxxxxxx', 'Jahirul Islam',    'jahirul.r@medicarebd.test',  'receptionist','01812-200004',NULL,NULL,'active'),
('recep6', '$2y$12$KI8Jx3..placeholderHashA.....xxxxxxxxxxxxxxxxxxxxxxxxx', 'Nargis Sultana',   'nargis.r@medicarebd.test',   'receptionist','01812-200005',NULL,NULL,'active'),
('recep7', '$2y$12$KI8Jx3..placeholderHashA.....xxxxxxxxxxxxxxxxxxxxxxxxx', 'Kawsar Ahmed',     'kawsar.r@medicarebd.test',   'receptionist','01812-200006',NULL,NULL,'active'),
('recep8', '$2y$12$KI8Jx3..placeholderHashA.....xxxxxxxxxxxxxxxxxxxxxxxxx', 'Shirina Begum',    'shirina.r@medicarebd.test',  'receptionist','01812-200007',NULL,NULL,'active');

-- ────────────────────────────────────────
-- 3. PATIENTS  (45 Bangladeshi names, blood groups, BD addresses)
-- ────────────────────────────────────────
INSERT IGNORE INTO patients (patient_code, name, age, gender, phone, email, address, blood_group, emergency_contact, notes, status) VALUES
('PAT006','Md. Rahim Uddin',       45,'Male',  '01911-300001','rahim.u@mail.test',   'Dhanmondi, Dhaka',       'O+', 'Wife: 01911-300101',  'Hypertension',          'active'),
('PAT007','Nasreen Sultana',        32,'Female','01911-300002','nasreen.s@mail.test', 'Gulshan, Dhaka',         'A+', 'Husband: 01911-300102',NULL,                    'active'),
('PAT008','Kamal Hossain',          58,'Male',  '01911-300003','kamal.h@mail.test',   'Mirpur, Dhaka',          'B+', 'Son: 01911-300103',   'Diabetes Type 2',       'active'),
('PAT009','Farida Khanam',          27,'Female','01911-300004','farida.k@mail.test',  'Uttara, Dhaka',          'AB-','Mother: 01911-300104', NULL,                    'active'),
('PAT010','Jahangir Alam',          40,'Male',  '01911-300005','jahangir.a@mail.test','Mohammadpur, Dhaka',     'O-', 'Wife: 01911-300105',  'Asthma',                'active'),
('PAT011','Sharmin Akter',          23,'Female','01911-300006','sharmin.a@mail.test', 'Banani, Dhaka',          'A-', 'Father: 01911-300106', NULL,                    'active'),
('PAT012','Rafiqul Islam',          62,'Male',  '01911-300007','rafiqul.i@mail.test', 'Tejgaon, Dhaka',         'B-', 'Daughter: 01911-300107','Heart disease',        'active'),
('PAT013','Mst. Razia Begum',       50,'Female','01911-300008','razia.b@mail.test',   'Old Dhaka, Dhaka',       'O+', 'Son: 01911-300108',   'Arthritis',             'active'),
('PAT014','Mizanur Rahman',         35,'Male',  '01911-300009','mizan.r@mail.test',   'Narsingdi',              'A+', 'Wife: 01911-300109',  NULL,                    'active'),
('PAT015','Sumaiya Islam',          19,'Female','01911-300010','sumaiya.i@mail.test', 'Narayanganj',            'AB+','Father: 01911-300110', NULL,                    'active'),
('PAT016','Nurul Haque',            70,'Male',  '01911-300011','nurul.h@mail.test',   'Comilla',                'O+', 'Son: 01911-300111',   'COPD, Hypertension',    'active'),
('PAT017','Parveen Akter',          44,'Female','01911-300012','parveen.a@mail.test', 'Sylhet',                 'B+', 'Husband: 01911-300112','Thyroid disorder',      'active'),
('PAT018','Shahidul Islam',         29,'Male',  '01911-300013','shahidul.i@mail.test','Chittagong',             'A-', 'Mother: 01911-300113', NULL,                    'active'),
('PAT019','Bilkis Akter',           55,'Female','01911-300014','bilkis.a@mail.test',  'Rajshahi',               'O-', 'Husband: 01911-300114','Kidney stones history', 'active'),
('PAT020','Moniruzzaman',           38,'Male',  '01911-300015','moniruz@mail.test',   'Khulna',                 'B-', 'Wife: 01911-300115',  NULL,                    'active'),
('PAT021','Tahmina Begum',          31,'Female','01911-300016','tahmina.b@mail.test', 'Barisal',                'A+', 'Husband: 01911-300116',NULL,                    'active'),
('PAT022','Abdul Karim',            67,'Male',  '01911-300017','a.karim@mail.test',   'Mymensingh',             'O+', 'Son: 01911-300117',   'Diabetes, Glaucoma',    'active'),
('PAT023','Nusrat Jahan',           26,'Female','01911-300018','nusrat.j@mail.test',  'Faridpur',               'AB+','Father: 01911-300118', 'Allergic to sulfa',     'active'),
('PAT024','Ashraful Karim',         48,'Male',  '01911-300019','ashraf.k@mail.test',  'Noakhali',               'B+', 'Wife: 01911-300119',  'Hepatitis B carrier',   'active'),
('PAT025','Maliha Chowdhury',       21,'Female','01911-300020','maliha.c@mail.test',  'Tangail',                'A-', 'Mother: 01911-300120', NULL,                    'active'),
('PAT026','Hasibur Rahman',         53,'Male',  '01911-300021','hasib.r@mail.test',   'Gazipur',                'O+', 'Wife: 01911-300121',  'Hypertension, Obesity', 'active'),
('PAT027','Rubina Khanam',          36,'Female','01911-300022','rubina.k@mail.test',  'Dinajpur',               'AB-','Husband: 01911-300122',NULL,                    'active'),
('PAT028','Tariqul Haque',          42,'Male',  '01911-300023','tariq.h@mail.test',   'Jashore',                'B-', 'Wife: 01911-300123',  'Peptic ulcer',          'active'),
('PAT029','Fatema Tuz Zahra',       17,'Female','01911-300024','fatema.z@mail.test',  'Rangpur',                'O-', 'Mother: 01911-300124','Asthma',                'active'),
('PAT030','Nazrul Islam',           60,'Male',  '01911-300025','nazrul.i@mail.test',  'Bogura',                 'A+', 'Son: 01911-300125',   'Diabetes, Neuropathy',  'active'),
('PAT031','Afsana Mim',             24,'Female','01911-300026','afsana.m@mail.test',  'Pabna',                  'B+', 'Father: 01911-300126', NULL,                    'active'),
('PAT032','Zahirul Islam',          49,'Male',  '01911-300027','zahir.i@mail.test',   'Sirajganj',              'O+', 'Wife: 01911-300127',  'Gout',                  'active'),
('PAT033','Suraya Akhter',          34,'Female','01911-300028','suraya.a@mail.test',  'Netrokona',              'A+', 'Husband: 01911-300128',NULL,                    'active'),
('PAT034','Feroz Khan',             56,'Male',  '01911-300029','feroz.k@mail.test',   'Kishoreganj',            'AB+','Son: 01911-300129',   'CKD Stage 3',           'active'),
('PAT035','Shahnaz Parveen',        41,'Female','01911-300030','shahnaz.p@mail.test', 'Narail',                 'B+', 'Husband: 01911-300130','Hypothyroidism',        'active'),
('PAT036','Mofazzal Hossain',       73,'Male',  '01911-300031','mofaz.h@mail.test',   'Kushtia',                'O-', 'Daughter: 01911-300131','Alzheimer early stage', 'active'),
('PAT037','Tamanna Islam',          28,'Female','01911-300032','tamanna.i@mail.test', 'Meherpur',               'A-', 'Father: 01911-300132', NULL,                    'active'),
('PAT038','Shamsul Alam',           65,'Male',  '01911-300033','shams.a@mail.test',   'Jhenaidah',              'B-', 'Wife: 01911-300133',  'COPD',                  'active'),
('PAT039','Nasim Akter',            30,'Female','01911-300034','nasim.a@mail.test',   'Magura',                 'O+', 'Husband: 01911-300134',NULL,                    'active'),
('PAT040','Moshiur Rahman',         44,'Male',  '01911-300035','moshi.r@mail.test',   'Chuadanga',              'A+', 'Wife: 01911-300135',  'Hypertension',          'active'),
('PAT041','Rabeya Sultana',          8,'Female','01911-300036','rabeya.s@mail.test',  'Lakshmipur',             'AB+','Mother: 01911-300136','Childhood asthma',      'active'),
('PAT042','Saidur Rahman',          37,'Male',  '01911-300037','saidur.r@mail.test',  'Feni',                   'B+', 'Wife: 01911-300137',  NULL,                    'active'),
('PAT043','Morsheda Khanam',        52,'Female','01911-300038','morshe.k@mail.test',  'Brahmanbaria',           'O+', 'Son: 01911-300138',   'Osteoporosis',          'active'),
('PAT044','Tanvir Ahmed',           22,'Male',  '01911-300039','tanvir.a@mail.test',  'Habiganj',               'A-', 'Father: 01911-300139', NULL,                    'active'),
('PAT045','Kulsum Begum',           61,'Female','01911-300040','kulsum.b@mail.test',  'Moulvibazar',            'O-', 'Son: 01911-300140',   'Diabetes, Hypertension','active'),
('PAT046','Imran Hossain',          16,'Male',  '01911-300041','imran.h@mail.test',   'Sunamganj',              'B-', 'Father: 01911-300141','Sickle cell trait',     'active'),
('PAT047','Meherunnesa',            47,'Female','01911-300042','meher.n@mail.test',   'Netrokona',              'AB-','Husband: 01911-300142','Lupus SLE',             'active'),
('PAT048','Sirajul Islam',          54,'Male',  '01911-300043','siraj.i@mail.test',   'Sherpur',                'O+', 'Wife: 01911-300143',  'Hepatitis C',           'active'),
('PAT049','Zinnat Ara',             39,'Female','01911-300044','zinnat.a@mail.test',  'Jamalpur',               'A+', 'Husband: 01911-300144',NULL,                    'active'),
('PAT050','Mahbubur Rahman',        66,'Male',  '01911-300045','mahbub.r@mail.test',  'Mymensingh',             'B+', 'Son: 01911-300145',   'Parkinson early',       'active');

-- ────────────────────────────────────────
-- Note: Receptionist password hashes need to be generated with PHP.
-- Run this UPDATE after running migrate.php to set passwords to 'recep2024':
-- UPDATE users SET password_hash = password_hash_value WHERE username IN ('recep2',...);
-- Or use the admin User Management panel to reset passwords.
-- ────────────────────────────────────────
-- Billing amounts are already in Taka (৳). No conversion needed —
-- formatMoney() now outputs ৳ symbol instead of $.
-- ────────────────────────────────────────
