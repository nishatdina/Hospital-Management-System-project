# Hospital Management System (HMS)

A complete Hospital Management System built with **PHP, MySQL, Bootstrap 5, and Vanilla JavaScript** for XAMPP (MySQL on **port 3307**).

## Features
- **6 Modules** (full CRUD): Patients, Doctors, Appointments, Prescriptions, Medical Records, Billing
- **3 User Roles** with role-based access control: Admin, Receptionist, Doctor
- Role dashboards with animated statistics, charts and recent activity
- Secure login (bcrypt), sessions, CSRF protection, PDO prepared statements, XSS escaping
- Search, filters, pagination, print (prescriptions / records / invoices), responsive UI

## Default Login Accounts
| Role         | Username       | Password   |
|--------------|----------------|------------|
| Admin        | `admin`        | `admin123` |
| Receptionist | `receptionist` | `recep123` |
| Doctor       | `doctor`       | `doctor123` |

---

## A. Database Setup

1. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
   - MySQL must run on **port 3307** (set in `config/database.php`).
2. Open **phpMyAdmin**: go to `http://localhost/phpmyadmin` (or click **Admin** next to MySQL in XAMPP).
   - If phpMyAdmin cannot connect, edit `C:\xampp\phpMyAdmin\config.inc.php` and set `$cfg['Servers'][$i]['port'] = '3307';`.
3. Click the **Import** tab, choose `hospital_management.sql` from this project folder, then click **Go**.
   - This creates the `hospital_management_system` database with all tables, relationships, sample data, and the three default login accounts.
4. Database credentials live in `config/database.php`:
   - Host: `localhost`, Port: `3307`, DB: `hospital_management_system`, User: `root`, Password: *(empty)*.
   - If your MySQL `root` user has a password, set it in `config/database.php` (`DB_PASS`).

## B. How to Run the Project

1. Copy this entire project folder into `C:\xampp\htdocs\`, e.g. `C:\xampp\htdocs\hospital-management-system`.
   - The base URL auto-detects the folder name, so any folder name works.
2. Make sure **Apache** and **MySQL** are running in XAMPP.
3. Open your browser and go to: `http://localhost/hospital-management-system/`
4. Log in using one of the default accounts above (the login page has role pills to auto-fill the demo credentials).
5. **Change a default password:** log in as **Admin**, open **Users**, edit a user, and enter a new password (leave the password field blank during an edit to keep the current one).

> The sample appointments use the current date, so the dashboards will show today's appointments immediately after import.
