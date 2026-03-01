<?php

/**
 * --------------------------------------------------
 * SECURE SESSION MANAGEMENT
 * --------------------------------------------------
 * Single session for Admin / Staff / Student
 * Role based access control
 * Auto timeout + secure cookies
 * --------------------------------------------------
 */

require_once __DIR__ . '/constants.php';

/**
 * --------------------------------------------------
 * SESSION INITIALIZATION
 * --------------------------------------------------
 */
if (session_status() === PHP_SESSION_NONE) {

    // Prevent session fixation
    ini_set('session.use_strict_mode', 1);

    // Use cookies only
    ini_set('session.use_only_cookies', 1);

    // Cookie not accessible via JavaScript
    ini_set('session.cookie_httponly', 1);

    // CSRF protection
    ini_set('session.cookie_samesite', 'Strict');

    // Secure cookie only on HTTPS
    if (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    ) {
        ini_set('session.cookie_secure', 1);
    }

    // Session name (use constant if you want)
    session_name(SESSION_NAME);

    session_start();
}

/**
 * --------------------------------------------------
 * SESSION TIMEOUT (AUTO LOGOUT)
 * --------------------------------------------------
 */
if (isset($_SESSION['user_id'])) {

    if (
        isset($_SESSION['last_activity']) &&
        (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT
    ) {
        destroy_session();
        header("Location: " . BASE_URL . "login.php?timeout=1");
        exit;
    }

    $_SESSION['last_activity'] = time();
}

/**
 * --------------------------------------------------
 * HELPER FUNCTIONS
 * --------------------------------------------------
 */
function regenerate_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

function destroy_session()
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}


/**
 * --------------------------------------------------
 * AUTH / ROLE HELPERS
 * --------------------------------------------------
 */

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function getRole()
{
    return $_SESSION['role_name'] ?? null;
}

function isAdmin()
{
    return in_array(getRole(), ['Super Admin', 'Admin']);
}

function isStaff()
{
    return isLoggedIn() && !isAdmin();
}

/**
 * --------------------------------------------------
 * ROLE BASED REDIRECT (FINAL & SIMPLE)
 * --------------------------------------------------
 */
function redirectByRole()
{
    if (!isLoggedIn()) {
        return;
    }

    // Normalize role
    $role = trim($_SESSION['role_name'] ?? '');

    // ❌ Role missing / invalid
    if ($role === '') {
        $_SESSION['auth_error'] =
            "Your account has no valid role. Please contact administrator.";
        return;
    }

    // ✅ ADMIN / SUPER ADMIN
    if (in_array($role, ['Super Admin', 'Admin'], true)) {
        header("Location: " . BASE_URL . "admin/dashboard.php");
        exit;
    }

    // ✅ ALL NON-ADMINS → STAFF DASHBOARD
    header("Location: " . BASE_URL . "staff/dashboard.php");
    exit;
}

