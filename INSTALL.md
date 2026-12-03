# Hospital Management System – Desktop App
## Installation & Usage Guide

---

## How to Install

1. Run **`Hospital_Management_System_Setup.exe`**
2. The setup wizard will appear. Click **Next** and choose your installation folder
   (default: `C:\Program Files\Hospital Management System`)
3. Click **Install**. Wait for it to finish — no other software is required
4. When done, check **"Launch Hospital Management System"** and click **Finish**

**No XAMPP, PHP, MySQL, or Node.js needed.**

---

## How to Launch

- **Desktop shortcut:** Double-click **"Hospital Management System"** on your desktop
- **Start Menu:** Start → Hospital Management System

On first launch the app takes **30–60 seconds** to set up its private database.
A splash screen shows progress. Subsequent launches are much faster (~5–10s).

---

## Logging In

The login page opens automatically inside the application window.

| Role | Username | Default Password |
|---|---|---|
| **Admin** | `admin` | `admin123` |
| **Receptionist** | `receptionist` | `recep123` |
| **Doctor** | `doctor` | `doctor123` |
| **Patient** | `patient` | `patient123` |

> **Change passwords immediately** via Admin → User Management after first login.

---

## Where Data is Stored

All database and application data is stored here (safe from app updates):

```
%LOCALAPPDATA%\HospitalManagementSystem\
├── mysql-data\       ← All HMS database tables and records
├── backups\          ← Manual backup files (.sql)
├── logs\             ← Application and error logs
└── sessions\         ← PHP session files
```

To open this folder: open the app → Log in as Admin → Backup & Restore → "Open Data Folder"

---

## Backup & Restore

### Backup
1. Log in as Admin
2. Go to **Backup & Restore** (left sidebar)
3. Click **"Backup Now"**
4. A `.sql` file is saved to `%LOCALAPPDATA%\HospitalManagementSystem\backups\`

### Restore from backup
1. Close the application
2. Open Command Prompt and find the MySQL port from the logs:
   - Open `%LOCALAPPDATA%\HospitalManagementSystem\logs\hms.log`
   - Search for `"Using MySQL port"` to find the port number
3. Run:
   ```
   mysql -h 127.0.0.1 -P <PORT> -u hms_user --password=HmsApp@2024! hospital_management_system < "path\to\backup.sql"
   ```
4. Restart the application

---

## Troubleshooting

| Problem | Solution |
|---|---|
| App won't start | Check logs at `%LOCALAPPDATA%\HospitalManagementSystem\logs\hms.log` |
| "Database Connection Failed" | Restart the app. If it persists, check MySQL log in the logs folder |
| Splash screen stuck | Wait up to 90 seconds on first run. Subsequent runs are faster |
| "Already Running" message | Close any existing HMS window from the taskbar |

---

## Updating

1. Run the new **`Hospital_Management_System_Setup.exe`** over the existing installation
2. The installer preserves your data directory — **no data will be lost**
3. After update, launch normally

---

## Uninstalling

1. Go to **Windows Settings → Apps → Hospital Management System → Uninstall**
2. The installer removes the application files but **leaves your data intact**
   at `%LOCALAPPDATA%\HospitalManagementSystem\`
3. To permanently delete all data, manually delete that folder after uninstalling

---

## Technical Information

- Application type: Electron desktop app (PHP + MySQL bundled)
- PHP version: 8.5 (bundled, isolated)
- MySQL: bundled private instance (never conflicts with existing MySQL)
- Ports: dynamically allocated (MySQL: 33060–33200, PHP: 8700–8900)
- Network: 127.0.0.1 only — the app never connects to the internet or local network
