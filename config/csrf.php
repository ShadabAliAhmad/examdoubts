<?php
/**
 * --------------------------------------------------
 * CSRF PROTECTION
 * --------------------------------------------------
 * Secure token generation & validation
 * --------------------------------------------------
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    die('Session not started. CSRF protection failed.');
}

/**
 * Generate CSRF token
 */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validate_csrf_token($token, $expiry = 1800)
{
    if (
        empty($_SESSION['csrf_token']) ||
        empty($_SESSION['csrf_token_time'])
    ) {
        return false;
    }

    // Token expired
    if ((time() - $_SESSION['csrf_token_time']) > $expiry) {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        return false;
    }

    // Secure compare
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Regenerate CSRF token (optional)
 */
function regenerate_csrf_token()
{
    unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
    return csrf_token();
}
