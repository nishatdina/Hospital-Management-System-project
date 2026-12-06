<?php
// ============================================================
// Core helper functions for the Hospital Management System
// ============================================================

require_once __DIR__ . '/../config/database.php';

// Start the session once
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escape output to prevent XSS.
 */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Trim and tidy user input. Does NOT replace escaping (use e() for output).
 */
function clean($value)
{
    return trim((string) $value);
}

/**
 * Redirect helper.
 */
function redirect($url)
{
    header("Location: " . $url);
    exit;
}

/**
 * Store a flash message to show on the next request.
 */
function flash($type, $message)
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Pull and return queued flash messages (HTML-ready escaped).
 */
function getFlash()
{
    if (empty($_SESSION['flash'])) {
        return [];
    }
    $msgs = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $msgs;
}

/**
 * Repopulate a form field value from the previous submission.
 */
function old($key, $default = '')
{
    return $_SESSION['old'][$key] ?? $default;
}

/**
 * Persist old input then clear it (called after validation fails).
 */
function setOld(array $data)
{
    $_SESSION['old'] = $data;
}

function clearOld()
{
    unset($_SESSION['old']);
}

/**
 * Get a value from the current logged-in user's session.
 */
function currentUser($field = null)
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    if ($field === null) {
        return [
            'id'        => $_SESSION['user_id'] ?? null,
            'name'      => $_SESSION['user_name'] ?? '',
            'role'      => $_SESSION['user_role'] ?? '',
            'doctor_id' => $_SESSION['doctor_id'] ?? null,
            'patient_id'=> $_SESSION['patient_id'] ?? null,
        ];
    }
    $map = [
        'id'         => $_SESSION['user_id'] ?? null,
        'name'       => $_SESSION['user_name'] ?? '',
        'role'       => $_SESSION['user_role'] ?? '',
        'doctor_id'  => $_SESSION['doctor_id'] ?? null,
        'patient_id' => $_SESSION['patient_id'] ?? null,
    ];
    return $map[$field] ?? null;
}

/**
 * Role -> module permission matrix.
 * Values: 'full' | 'view' | 'none'
 *
 * The 'patient' role is intentionally 'none' for every staff module so a
 * logged-in patient can never reach admin/receptionist/doctor pages; they
 * use the dedicated Patient Portal under /patient instead.
 */
function getPermissions()
{
    return [
        'admin' => [
            'patients'       => 'full',
            'doctors'        => 'full',
            'appointments'   => 'full',
            'prescriptions'  => 'view',
            'medical_records'=> 'view',
            'billing'        => 'full',
            'users'          => 'full',
        ],
        'receptionist' => [
            'patients'       => 'full',
            'doctors'        => 'view',
            'appointments'   => 'full',
            'prescriptions'  => 'none',
            'medical_records'=> 'none',
            'billing'        => 'full',
            'users'          => 'none',
        ],
        'doctor' => [
            'patients'       => 'view',
            'doctors'        => 'none',
            'appointments'   => 'view',
            'prescriptions'  => 'full',
            'medical_records'=> 'full',
            'billing'        => 'none',
            'users'          => 'none',
        ],
        'patient' => [
            'patients'       => 'none',
            'doctors'        => 'none',
            'appointments'   => 'none',
            'prescriptions'  => 'none',
            'medical_records'=> 'none',
            'billing'        => 'none',
            'users'          => 'none',
        ],
    ];
}

/**
 * Check whether the current user may perform $action on $module.
 */
function hasAccess($module, $action = 'view')
{
    $role = $_SESSION['user_role'] ?? null;
    if (!$role) {
        return false;
    }
    $perms = getPermissions();
    $level = $perms[$role][$module] ?? 'none';
    if ($level === 'none') {
        return false;
    }
    if ($level === 'view') {
        return $action === 'view';
    }
    if ($level === 'full') {
        return true;
    }
    return false;
}

/**
 * URL to the dashboard for the current user's role.
 */
function getDashboardUrl()
{
    $role = $_SESSION['user_role'] ?? 'admin';
    return BASE_URL . '/' . $role . '/dashboard.php';
}

/**
 * Public homepage URL.
 */
function homeUrl()
{
    return BASE_URL . '/index.php';
}

/**
 * Build the sidebar menu filtered by the current user's permissions.
 */
function getMenu()
{
    $role = $_SESSION['user_role'] ?? 'guest';

    // Patient Portal has its own dedicated navigation.
    if ($role === 'patient') {
        return [
            ['key' => 'dashboard',       'label' => 'Dashboard',        'icon' => 'fa-gauge-high',     'url' => getDashboardUrl()],
            ['key' => 'profile',         'label' => 'My Profile',       'icon' => 'fa-user',           'url' => BASE_URL . '/patient/profile.php'],
            ['key' => 'appointments',    'label' => 'Appointments',     'icon' => 'fa-calendar-check', 'url' => BASE_URL . '/patient/appointments.php'],
            ['key' => 'prescriptions',   'label' => 'Prescriptions',    'icon' => 'fa-prescription-bottle-medical', 'url' => BASE_URL . '/patient/prescriptions.php'],
            ['key' => 'medical_records', 'label' => 'Medical Records',  'icon' => 'fa-file-medical',   'url' => BASE_URL . '/patient/medical_records.php'],
            ['key' => 'billing',         'label' => 'Billing',           'icon' => 'fa-file-invoice-dollar', 'url' => BASE_URL . '/patient/billing.php'],
            ['key' => 'password',        'label' => 'Change Password',  'icon' => 'fa-key',            'url' => BASE_URL . '/patient/change_password.php'],
        ];
    }

    $items = [
        ['key' => 'dashboard',       'label' => 'Dashboard',       'icon' => 'fa-gauge-high',     'url' => getDashboardUrl()],
        ['key' => 'patients',        'label' => 'Patients',        'icon' => 'fa-user-injured',   'url' => BASE_URL . '/modules/patients/index.php'],
        ['key' => 'doctors',         'label' => 'Doctors',         'icon' => 'fa-user-doctor',    'url' => BASE_URL . '/modules/doctors/index.php'],
        ['key' => 'appointments',    'label' => 'Appointments',    'icon' => 'fa-calendar-check', 'url' => BASE_URL . '/modules/appointments/index.php'],
        ['key' => 'prescriptions',   'label' => 'Prescriptions',   'icon' => 'fa-prescription-bottle-medical', 'url' => BASE_URL . '/modules/prescriptions/index.php'],
        ['key' => 'medical_records', 'label' => 'Medical Records', 'icon' => 'fa-file-medical',   'url' => BASE_URL . '/modules/medical_records/index.php'],
        ['key' => 'billing',         'label' => 'Billing',         'icon' => 'fa-file-invoice-dollar', 'url' => BASE_URL . '/modules/billing/index.php'],
        ['key' => 'users',           'label' => 'Users',           'icon' => 'fa-users-gear',     'url' => BASE_URL . '/modules/users/index.php'],
    ];
    $menu = [];
    foreach ($items as $item) {
        if ($item['key'] === 'dashboard') {
            $menu[] = $item;
            continue;
        }
        if (hasAccess($item['key'], 'view')) {
            $menu[] = $item;
        }
    }
    return $menu;
}

/**
 * Highlight the active sidebar item.
 */
function isMenuActive($key, $current)
{
    return $key === $current ? 'active' : '';
}

/**
 * Format a date string (YYYY-MM-DD) into a readable form.
 */
function formatDate($date, $format = 'M j, Y')
{
    if (!$date || $date === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : e($date);
}

function formatTime($time)
{
    if (!$time) return '-';
    $ts = strtotime($time);
    return $ts ? date('g:i A', $ts) : e($time);
}

function formatDateTime($datetime)
{
    if (!$datetime) return '-';
    $ts = strtotime($datetime);
    return $ts ? date('M j, Y g:i A', $ts) : e($datetime);
}

function formatMoney($amount)
{
    return '৳' . number_format((float) $amount, 2);
}

/**
 * Bootstrap badge class for an appointment status.
 */
function appointmentStatusBadge($status)
{
    $map = [
        'pending'   => 'bg-warning text-dark',
        'confirmed'  => 'bg-primary',
        'completed'  => 'bg-success',
        'cancelled'  => 'bg-danger',
    ];
    $cls = $map[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . ucfirst(e($status)) . '</span>';
}

function paymentStatusBadge($status)
{
    $map = [
        'paid'    => 'bg-success',
        'unpaid'  => 'bg-danger',
        'partial' => 'bg-warning text-dark',
    ];
    $cls = $map[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . ucfirst(e($status)) . '</span>';
}

function availabilityBadge($status)
{
    $map = [
        'available'   => 'bg-success',
        'unavailable'  => 'bg-warning text-dark',
        'on_leave'     => 'bg-danger',
    ];
    $cls = $map[$status] ?? 'bg-secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    return '<span class="badge ' . $cls . '">' . e($label) . '</span>';
}

/**
 * Generate the next sequential code for a given table.
 * $prefix e.g. 'PAT', $column e.g. 'patient_code', $table e.g. 'patients'.
 */
function generateCode($table, $column, $prefix, $pad = 3)
{
    $pdo = db();
    $stmt = $pdo->query("SELECT $column FROM $table ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch();
    if ($row && preg_match('/(\d+)$/', $row[$column], $m)) {
        $next = (int) $m[1] + 1;
    } else {
        $next = 1;
    }
    return $prefix . str_pad($next, $pad, '0', STR_PAD_LEFT);
}

/**
 * Simple pagination helper.
 * Returns ['offset','limit','page','total_pages','links'].
 */
function paginate($page, $perPage, $total)
{
    $page = max(1, (int) $page);
    $perPage = max(1, (int) $perPage);
    $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;
    return [
        'offset'      => $offset,
        'limit'       => $perPage,
        'page'        => $page,
        'total'       => $total,
        'total_pages' => $totalPages,
    ];
}

/**
 * Render pagination links (Bootstrap).
 */
function paginationLinks($paging, $baseUrl)
{
    if ($paging['total_pages'] <= 1) {
        return '';
    }
    $html = '<nav><ul class="pagination justify-content-center">';
    $sep = (strpos($baseUrl, '?') === false) ? '?' : '&';

    $prev = max(1, $paging['page'] - 1);
    $next = min($paging['total_pages'], $paging['page'] + 1);

    $html .= '<li class="page-item ' . ($paging['page'] == 1 ? 'disabled' : '') . '"><a class="page-link" href="' . $baseUrl . $sep . 'page=' . $prev . '"><i class="fas fa-chevron-left"></i></a></li>';

    for ($i = 1; $i <= $paging['total_pages']; $i++) {
        $active = $i == $paging['page'] ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $baseUrl . $sep . 'page=' . $i . '">' . $i . '</a></li>';
    }

    $html .= '<li class="page-item ' . ($paging['page'] == $paging['total_pages'] ? 'disabled' : '') . '"><a class="page-link" href="' . $baseUrl . $sep . 'page=' . $next . '"><i class="fas fa-chevron-right"></i></a></li>';
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Build a query string preserving the current filter params except 'page'.
 */
function queryString(array $override = [])
{
    $params = $_GET;
    foreach ($override as $k => $v) {
        if ($v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return http_build_query($params);
}

/**
 * Short human-readable label for a role.
 */
function roleLabel($role)
{
    return ucfirst($role);
}

/**
 * CSRF token helpers (used for state-changing POST forms).
 */
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf()
{
    $token = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
