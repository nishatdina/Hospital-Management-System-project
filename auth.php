<?php
// ============================================================
// Authentication & Role-Based Access Control
// ============================================================

require_once __DIR__ . '/functions.php';

/**
 * Require a logged-in session. Otherwise redirect to login.
 */
function requireLogin()
{
    if (!isset($_SESSION['user_id'])) {
        flash('error', 'Please log in to continue.');
        redirect(BASE_URL . '/login.php');
    }
}

/**
 * Require the current user to be one of the given roles.
 */
function requireRole(array $roles)
{
    requireLogin();
    if (!in_array($_SESSION['user_role'], $roles, true)) {
        http_response_code(403);
        die(include __DIR__ . '/403.php');
    }
}

/**
 * Guard a module + action. Use at the top of module pages.
 * If access is denied, the user sees a 403 page.
 */
function requireAccess($module, $action = 'view')
{
    requireLogin();
    if (!hasAccess($module, $action)) {
        http_response_code(403);
        die(include __DIR__ . '/403.php');
    }
}

/**
 * Guard a backend POST/GET handler.
 * If the caller lacks access the request is rejected before any DB write.
 */
function enforceAccess($module, $action)
{
    if (!hasAccess($module, $action)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }
}

/**
 * Attempt a login. Returns true on success.
 */
function attemptLogin($username, $password)
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :u AND status = 'active' LIMIT 1");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['doctor_id'] = $user['doctor_id'] ?? null;
    $_SESSION['patient_id']= $user['patient_id'] ?? null;
    return true;
}

/**
 * Log the user out and destroy the session.
 */
function logout()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
