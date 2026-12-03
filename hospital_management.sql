-- ============================================================
-- Hospital Management System (HMS) - Database Schema
-- Target: MariaDB 10.11 / MySQL 5.7+  (XAMPP port 3307)
-- ============================================================
-- Default login accounts:
--   admin        / admin123
--   receptionist / recep123
--   doctor       / doctor123
--   patient      / patient123
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "";
SET NAMES utf8mb4;

-- Create and select the database
CREATE DATABASE IF NOT EXISTS hospital_management_system
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_management_system;

-- ── Drop all tables in reverse-dependency order ──────────────
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bill_items;
DROP TABLE IF EXISTS bills;
DROP TABLE IF EXISTS medical_records;
DROP TABLE IF EXISTS prescription_medicines;
DROP TABLE IF EXISTS prescriptions;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS users;

-- ============================================================
-- TABLE DEFINITIONS  (no FKs yet – added at the bottom)
-- ============================================================

-- ── users ────────────────────────────────────────────────────
CREATE TABLE users (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)   NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    full_name     VARCHAR(100)  NOT NULL,
    email         VARCHAR(100)  DEFAULT NULL,
    role          ENUM('admin','receptionist','doctor','patient') NOT NULL,
    phone         VARCHAR(20)   DEFAULT NULL,
    doctor_id     INT UNSIGNED  DEFAULT NULL,
    patient_id    INT UNSIGNED  DEFAULT NULL,
    status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_role     (role),
    KEY idx_users_doctor   (doctor_id),
    KEY idx_users_patient  (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── doctors ──────────────────────────────────────────────────
CREATE TABLE doctors (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    doctor_code    VARCHAR(20)  NOT NULL,
    name           VARCHAR(100) NOT NULL,
    qualification  VARCHAR(100) DEFAULT NULL,
    specialization VARCHAR(100) DEFAULT NULL,
    department     VARCHAR(100) DEFAULT NULL,
    phone          VARCHAR(20)  DEFAULT NULL,
    email          VARCHAR(100) DEFAULT NULL,
    address        VARCHAR(255) DEFAULT NULL,
    availability   ENUM('available','unavailable','on_leave') NOT NULL DEFAULT 'available',
    status         ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_doctors_code (doctor_code),
    KEY idx_doctors_spec (specialization),
    KEY idx_doctors_dept (department)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── patients ─────────────────────────────────────────────────
CREATE TABLE patients (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_code      VARCHAR(20)  NOT NULL,
    name              VARCHAR(100) NOT NULL,
    age               INT UNSIGNED DEFAULT NULL,
    gender            ENUM('Male','Female','Other') DEFAULT NULL,
    phone             VARCHAR(20)  DEFAULT NULL,
    email             VARCHAR(100) DEFAULT NULL,
    address           VARCHAR(255) DEFAULT NULL,
    blood_group       ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown') NOT NULL DEFAULT 'Unknown',
    emergency_contact VARCHAR(100) DEFAULT NULL,
    notes             TEXT         DEFAULT NULL,
    status            ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_patients_code  (patient_code),
    KEY idx_patients_name  (name),
    KEY idx_patients_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── appointments ─────────────────────────────────────────────
CREATE TABLE appointments (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    appointment_code VARCHAR(20)  NOT NULL,
    patient_id       INT UNSIGNED NOT NULL,
    doctor_id        INT UNSIGNED NOT NULL,
    appointment_date DATE         NOT NULL,
    appointment_time TIME         NOT NULL,
    status           ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    reason           VARCHAR(255) DEFAULT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_appointments_code (appointment_code),
    KEY idx_appt_patient (patient_id),
    KEY idx_appt_doctor  (doctor_id),
    KEY idx_appt_date    (appointment_date),
    KEY idx_appt_status  (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── prescriptions ────────────────────────────────────────────
CREATE TABLE prescriptions (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    prescription_code VARCHAR(20)  NOT NULL,
    patient_id        INT UNSIGNED NOT NULL,
    doctor_id         INT UNSIGNED NOT NULL,
    appointment_id    INT UNSIGNED DEFAULT NULL,
    diagnosis         VARCHAR(255) DEFAULT NULL,
    notes             TEXT         DEFAULT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_prescriptions_code (prescription_code),
    KEY idx_rx_patient (patient_id),
    KEY idx_rx_doctor  (doctor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── prescription_medicines ───────────────────────────────────
CREATE TABLE prescription_medicines (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    prescription_id INT UNSIGNED NOT NULL,
    medicine_name   VARCHAR(150) NOT NULL,
    dosage          VARCHAR(100) DEFAULT NULL,
    frequency       VARCHAR(100) DEFAULT NULL,
    duration        VARCHAR(100) DEFAULT NULL,
    instructions    VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_pm_prescription (prescription_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── medical_records ──────────────────────────────────────────
CREATE TABLE medical_records (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    record_code       VARCHAR(20)  NOT NULL,
    patient_id        INT UNSIGNED NOT NULL,
    doctor_id         INT UNSIGNED NOT NULL,
    diagnosis         VARCHAR(255) DEFAULT NULL,
    symptoms          TEXT         DEFAULT NULL,
    treatment         TEXT         DEFAULT NULL,
    allergies         VARCHAR(255) DEFAULT NULL,
    previous_diseases VARCHAR(255) DEFAULT NULL,
    examination_notes TEXT         DEFAULT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_mr_code  (record_code),
    KEY idx_mr_patient (patient_id),
    KEY idx_mr_doctor  (doctor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── bills ────────────────────────────────────────────────────
CREATE TABLE bills (
    id                INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    bill_code         VARCHAR(20)    NOT NULL,
    patient_id        INT UNSIGNED   NOT NULL,
    appointment_id    INT UNSIGNED   DEFAULT NULL,
    consultation_fee  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    treatment_charges DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    medicine_charges  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    discount          DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    total_amount      DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    final_amount      DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    payment_status    ENUM('paid','unpaid','partial') NOT NULL DEFAULT 'unpaid',
    notes             VARCHAR(255)   DEFAULT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bills_code (bill_code),
    KEY idx_bills_patient (patient_id),
    KEY idx_bills_status  (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── bill_items ───────────────────────────────────────────────
CREATE TABLE bill_items (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    bill_id     INT UNSIGNED  NOT NULL,
    description VARCHAR(255)  NOT NULL,
    quantity    INT           NOT NULL DEFAULT 1,
    unit_price  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    KEY idx_bi_bill (bill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── payments ─────────────────────────────────────────────────
CREATE TABLE payments (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    bill_id        INT UNSIGNED  NOT NULL,
    amount_paid    DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50)   DEFAULT 'Cash',
    payment_date   DATE          NOT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payments_bill (bill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- FOREIGN KEY CONSTRAINTS
-- (All tables exist now – safe to add constraints)
-- ============================================================

-- users -> doctors
ALTER TABLE users
    ADD CONSTRAINT fk_users_doctor
        FOREIGN KEY (doctor_id)  REFERENCES doctors(id)  ON DELETE SET NULL;

-- users -> patients  (patients table now exists)
ALTER TABLE users
    ADD CONSTRAINT fk_users_patient
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL;

-- appointments -> patients / doctors
ALTER TABLE appointments
    ADD CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_appt_doctor  FOREIGN KEY (doctor_id)  REFERENCES doctors(id)  ON DELETE CASCADE;

-- prescriptions -> patients / doctors / appointments
ALTER TABLE prescriptions
    ADD CONSTRAINT fk_pr_patient FOREIGN KEY (patient_id)    REFERENCES patients(id)     ON DELETE CASCADE,
    ADD CONSTRAINT fk_pr_doctor  FOREIGN KEY (doctor_id)     REFERENCES doctors(id)      ON DELETE CASCADE,
    ADD CONSTRAINT fk_pr_appt    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL;

-- prescription_medicines -> prescriptions
ALTER TABLE prescription_medicines
    ADD CONSTRAINT fk_pm_prescription FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE;

-- medical_records -> patients / doctors
ALTER TABLE medical_records
    ADD CONSTRAINT fk_mr_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_mr_doctor  FOREIGN KEY (doctor_id)  REFERENCES doctors(id)  ON DELETE CASCADE;

-- bills -> patients / appointments
ALTER TABLE bills
    ADD CONSTRAINT fk_bills_patient FOREIGN KEY (patient_id)     REFERENCES patients(id)     ON DELETE CASCADE,
    ADD CONSTRAINT fk_bills_appt    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL;

-- bill_items -> bills
ALTER TABLE bill_items
    ADD CONSTRAINT fk_bi_bill FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE;

-- payments -> bills
ALTER TABLE payments
    ADD CONSTRAINT fk_payments_bill FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE;

-- Re-enable FK checks
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- ── Doctors ──────────────────────────────────────────────────
INSERT INTO doctors (doctor_code, name, qualification, specialization, department, phone, email, address, availability, status) VALUES
('DOC001', 'Dr. Sarah Williams', 'MBBS, MD (Cardiology)',  'Cardiology',  'Cardiology',  '555-0101', 'sarah.williams@hms.test', '12 Health Avenue, Springfield',    'available', 'active'),
('DOC002', 'Dr. James Carter',   'MBBS, MS (Orthopedics)', 'Orthopedics', 'Orthopedics', '555-0102', 'james.carter@hms.test',   '45 Medical Center Rd, Springfield', 'available', 'active'),
('DOC003', 'Dr. Emily Roberts',  'MBBS, MD (Pediatrics)',  'Pediatrics',  'Pediatrics',  '555-0103', 'emily.roberts@hms.test',  '78 Wellness St, Springfield',       'on_leave',  'active'),
('DOC004', 'Dr. Michael Brown',  'MBBS, MD (Neurology)',   'Neurology',   'Neurology',   '555-0104', 'michael.brown@hms.test',  '9 Clinic Lane, Springfield',        'available', 'active');

-- ── Patients (must come BEFORE the patient user account) ─────
INSERT INTO patients (patient_code, name, age, gender, phone, email, address, blood_group, emergency_contact, notes, status) VALUES
('PAT001', 'John Anderson',   34, 'Male',   '555-1001', 'john.a@email.test',   '101 Maple St, Springfield',   'O+',  'Wife: 555-2001',     NULL,                      'active'),
('PAT002', 'Linda Martinez',  28, 'Female', '555-1002', 'linda.m@email.test',  '202 Oak Ave, Springfield',    'A+',  'Husband: 555-2002',  'Allergic to penicillin',  'active'),
('PAT003', 'Robert Lee',      45, 'Male',   '555-1003', 'robert.l@email.test', '303 Pine Rd, Springfield',    'B-',  'Daughter: 555-2003', NULL,                      'active'),
('PAT004', 'Emily Davis',      7, 'Female', '555-1004', 'emily.d@email.test',  '404 Cedar Blvd, Springfield', 'AB+', 'Mother: 555-2004',   'Asthma history',          'active'),
('PAT005', 'Michael Wilson',  52, 'Male',   '555-1005', 'michael.w@email.test','505 Elm St, Springfield',     'O-',  'Son: 555-2005',      'Hypertension',            'active');

-- ── Users (after doctors AND patients so subqueries resolve) ─
INSERT INTO users (username, password_hash, full_name, email, role, phone, doctor_id, patient_id, status) VALUES
('admin',
 '$2y$12$8EZBvbbN4f0GwEbpZ8p1EOEa/M23hH8gOaGCt9xvGGqlzXyUWyJMS',
 'System Administrator', 'admin@hms.test', 'admin', '555-0001', NULL, NULL, 'active'),

('receptionist',
 '$2y$12$TBHFAZlKeCK6mR8QNKF9M.mvDRAiZd7v1dJnMp/yEUzEUMovrvQau',
 'Reception Desk', 'receptionist@hms.test', 'receptionist', '555-0002', NULL, NULL, 'active'),

('doctor',
 '$2y$12$XuQjSXFl0dS/.GHOlscznOAqLUPvXNQfpgq6qoplrZXVarzZ1xf/m',
 'Dr. Sarah Williams', 'sarah.williams@hms.test', 'doctor', '555-0101',
 (SELECT id FROM doctors  WHERE doctor_code  = 'DOC001'), NULL, 'active'),

('patient',
 '$2y$12$UZ3RPW63NzE2Z9TqDxXgkOlQxNwtD2iKECUg3idyAW/cALPHbqwii',
 'John Anderson', 'john.a@email.test', 'patient', '555-1001',
 NULL, (SELECT id FROM patients WHERE patient_code = 'PAT001'), 'active');

-- ── Appointments ─────────────────────────────────────────────
INSERT INTO appointments (appointment_code, patient_id, doctor_id, appointment_date, appointment_time, status, reason) VALUES
('APT001',
 (SELECT id FROM patients WHERE patient_code='PAT001'),
 (SELECT id FROM doctors  WHERE doctor_code='DOC001'),
 CURDATE(), '09:00:00', 'confirmed', 'Routine cardiac check-up'),

('APT002',
 (SELECT id FROM patients WHERE patient_code='PAT002'),
 (SELECT id FROM doctors  WHERE doctor_code='DOC002'),
 CURDATE(), '10:30:00', 'pending', 'Knee pain consultation'),

('APT003',
 (SELECT id FROM patients WHERE patient_code='PAT003'),
 (SELECT id FROM doctors  WHERE doctor_code='DOC001'),
 DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'pending', 'Follow-up consultation'),

('APT004',
 (SELECT id FROM patients WHERE patient_code='PAT005'),
 (SELECT id FROM doctors  WHERE doctor_code='DOC004'),
 DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:00:00', 'completed', 'Migraine evaluation'),

('APT005',
 (SELECT id FROM patients WHERE patient_code='PAT004'),
 (SELECT id FROM doctors  WHERE doctor_code='DOC003'),
 DATE_SUB(CURDATE(), INTERVAL 1 DAY), '15:30:00', 'cancelled', 'Pediatric fever');

-- ── Prescriptions ─────────────────────────────────────────────
INSERT INTO prescriptions (prescription_code, patient_id, doctor_id, appointment_id, diagnosis, notes) VALUES
('PRS001',
 (SELECT id FROM patients     WHERE patient_code     = 'PAT005'),
 (SELECT id FROM doctors      WHERE doctor_code      = 'DOC004'),
 (SELECT id FROM appointments WHERE appointment_code = 'APT004'),
 'Migraine with aura', 'Rest in dark, quiet room. Return if symptoms worsen.'),

('PRS002',
 (SELECT id FROM patients     WHERE patient_code     = 'PAT001'),
 (SELECT id FROM doctors      WHERE doctor_code      = 'DOC001'),
 (SELECT id FROM appointments WHERE appointment_code = 'APT001'),
 'Mild hypertension', 'Monitor blood pressure daily.');

INSERT INTO prescription_medicines (prescription_id, medicine_name, dosage, frequency, duration, instructions) VALUES
((SELECT id FROM prescriptions WHERE prescription_code='PRS001'), 'Sumatriptan', '50 mg',  'As needed',     '7 days',  'Take at onset of migraine'),
((SELECT id FROM prescriptions WHERE prescription_code='PRS001'), 'Paracetamol', '500 mg', '3 times daily', '5 days',  'After meals'),
((SELECT id FROM prescriptions WHERE prescription_code='PRS002'), 'Amlodipine',  '5 mg',   'Once daily',    '30 days', 'Morning, before breakfast');

-- ── Medical records ───────────────────────────────────────────
INSERT INTO medical_records (record_code, patient_id, doctor_id, diagnosis, symptoms, treatment, allergies, previous_diseases, examination_notes) VALUES
('MR001',
 (SELECT id FROM patients WHERE patient_code='PAT002'),
 (SELECT id FROM doctors  WHERE doctor_code='DOC002'),
 'Left knee strain', 'Knee pain, mild swelling', 'Rest, ice, compression, NSAIDs',
 'Penicillin', 'None', 'Tender on palpation, no fracture on X-ray'),

('MR002',
 (SELECT id FROM patients WHERE patient_code='PAT005'),
 (SELECT id FROM doctors  WHERE doctor_code='DOC004'),
 'Chronic migraine', 'Throbbing headache, photophobia', 'Sumatriptan, lifestyle changes',
 'None', 'Hypertension (2019)', 'BP 140/90, neurological exam normal'),

('MR003',
 (SELECT id FROM patients WHERE patient_code='PAT001'),
 (SELECT id FROM doctors  WHERE doctor_code='DOC001'),
 'Essential hypertension', 'Occasional headaches, dizziness', 'Amlodipine 5mg daily',
 'None', 'None', 'BP 145/92, regular rhythm');

-- ── Bills ─────────────────────────────────────────────────────
INSERT INTO bills (bill_code, patient_id, appointment_id, consultation_fee, treatment_charges, medicine_charges, discount, total_amount, final_amount, payment_status, notes) VALUES
('BIL001',
 (SELECT id FROM patients     WHERE patient_code     ='PAT005'),
 (SELECT id FROM appointments WHERE appointment_code ='APT004'),
 200.00, 150.00, 80.00, 30.00, 430.00, 400.00, 'paid',    'Cash payment received'),

('BIL002',
 (SELECT id FROM patients     WHERE patient_code     ='PAT001'),
 (SELECT id FROM appointments WHERE appointment_code ='APT001'),
 200.00, 0.00, 45.00, 0.00, 245.00, 245.00, 'unpaid', 'Awaiting payment'),

('BIL003',
 (SELECT id FROM patients     WHERE patient_code     ='PAT004'),
 (SELECT id FROM appointments WHERE appointment_code ='APT005'),
 150.00, 0.00, 0.00, 0.00, 150.00, 150.00, 'partial', 'Partial deposit collected');

INSERT INTO bill_items (bill_id, description, quantity, unit_price, total) VALUES
((SELECT id FROM bills WHERE bill_code='BIL001'), 'Neurology consultation',  1, 200.00, 200.00),
((SELECT id FROM bills WHERE bill_code='BIL001'), 'CT Scan',                 1, 150.00, 150.00),
((SELECT id FROM bills WHERE bill_code='BIL001'), 'Sumatriptan (10 tabs)',   1,  80.00,  80.00),
((SELECT id FROM bills WHERE bill_code='BIL002'), 'Cardiology consultation', 1, 200.00, 200.00),
((SELECT id FROM bills WHERE bill_code='BIL002'), 'Amlodipine (30 tabs)',    1,  45.00,  45.00);

INSERT INTO payments (bill_id, amount_paid, payment_method, payment_date) VALUES
((SELECT id FROM bills WHERE bill_code='BIL001'), 400.00, 'Cash', CURDATE()),
((SELECT id FROM bills WHERE bill_code='BIL003'),  75.00, 'Cash', CURDATE());

-- ============================================================
-- END OF FILE
-- ============================================================
