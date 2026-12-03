<?php
// ============================================================
// Database Backup & Restore – Desktop App Utility Page
// Only accessible from the Electron app (127.0.0.1)
// ============================================================
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
requireRole(['admin']);

// Restrict to localhost only (extra safety)
$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteIp, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    die('<h2>403 – This page is only accessible from the desktop application.</h2>');
}

$pdo     = db();
$message = '';
$msgType = 'info';

// ── Trigger backup via Electron IPC message (JS side) ────────
$pageTitle  = 'Database Backup & Restore';
$activeMenu = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
<div class="col-lg-8">

<div class="alert alert-info d-flex align-items-center gap-3 mb-4">
    <i class="fas fa-info-circle fa-lg"></i>
    <div>
        <strong>Desktop Application Backup Utility</strong><br>
        Backups are saved in <code>%LOCALAPPDATA%\HospitalManagementSystem\backups\</code>
    </div>
</div>

<!-- Backup -->
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-database text-primary me-2"></i>Create Backup</div>
    <div class="card-body">
        <p class="text-muted">Creates a full SQL dump of all HMS data (patients, doctors, appointments, prescriptions, records, billing).</p>
        <div id="backupMsg"></div>
        <button class="btn btn-primary" id="btnBackup">
            <i class="fas fa-download me-2"></i>Backup Now
        </button>
        <div id="backupResult" class="mt-3 d-none"></div>
    </div>
</div>

<!-- Info -->
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-circle-info text-primary me-2"></i>Application Information</div>
    <div class="card-body" id="appInfo">
        <div class="text-muted small">Loading…</div>
    </div>
</div>

<!-- Restore instructions -->
<div class="card">
    <div class="card-header"><i class="fas fa-upload text-warning me-2"></i>Restore Instructions</div>
    <div class="card-body">
        <ol class="mb-0">
            <li>Locate your backup file at <code>%LOCALAPPDATA%\HospitalManagementSystem\backups\</code></li>
            <li>Open <strong>Windows Start Menu</strong> and search for <em>Command Prompt</em></li>
            <li>Run the following command (adjust path and port number from Application Information above):
                <pre class="bg-light p-2 mt-2 rounded">mysql -h 127.0.0.1 -P &lt;PORT&gt; -u hms_user --password=HmsApp2024 hospital_management_system &lt; "path\to\backup.sql"</pre>
            </li>
            <li>Restart the application after restore.</li>
        </ol>
        <div class="alert alert-warning mt-3 mb-0">
            <i class="fas fa-triangle-exclamation me-2"></i>
            Restoring overwrites current data. Make a backup first.
        </div>
    </div>
</div>

</div>
</div>

<script>
// Load app info (only available in Electron)
if (window.hmsApp) {
    window.hmsApp.getInfo().then(function(info) {
        var html = '<table class="table table-sm mb-0">'
            + '<tr><td class="text-muted">Version</td><td><strong>' + info.version + '</strong></td></tr>'
            + '<tr><td class="text-muted">MySQL Port</td><td><strong>' + info.mysqlPort + '</strong></td></tr>'
            + '<tr><td class="text-muted">PHP Port</td><td><strong>' + info.phpPort + '</strong></td></tr>'
            + '<tr><td class="text-muted">Data Directory</td><td><code>' + info.dataDir + '</code></td></tr>'
            + '</table>';
        document.getElementById('appInfo').innerHTML = html;
    }).catch(function() {
        document.getElementById('appInfo').innerHTML = '<span class="text-muted">Not available (requires desktop app)</span>';
    });
} else {
    document.getElementById('appInfo').innerHTML = '<span class="text-muted">Not available outside the desktop application</span>';
}

// Backup button
document.getElementById('btnBackup').addEventListener('click', function() {
    var btn = this;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating backup…';

    if (!window.hmsApp) {
        document.getElementById('backupResult').className = 'mt-3 alert alert-warning';
        document.getElementById('backupResult').innerHTML = 'Backup is only available in the desktop application.';
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-download me-2"></i>Backup Now';
        return;
    }

    window.hmsApp.backupDatabase().then(function(result) {
        var el = document.getElementById('backupResult');
        el.classList.remove('d-none');
        if (result.ok) {
            el.className = 'mt-3 alert alert-success';
            el.innerHTML = '<i class="fas fa-circle-check me-2"></i>'
                + '<strong>Backup created successfully!</strong><br>'
                + '<small>Saved to: <code>' + result.file + '</code></small>';
        } else {
            el.className = 'mt-3 alert alert-danger';
            el.innerHTML = '<i class="fas fa-circle-exclamation me-2"></i>'
                + '<strong>Backup failed:</strong> ' + result.error;
        }
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-download me-2"></i>Backup Now';
    }).catch(function(err) {
        document.getElementById('backupResult').className = 'mt-3 alert alert-danger';
        document.getElementById('backupResult').innerHTML = 'Error: ' + err;
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-download me-2"></i>Backup Now';
    });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
