<?php
// ==========================================
// LOGOUT (DESTROY CUSTOM SESSION PROPERLY)
// ==========================================

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/session.php'; 
// 👆 VERY IMPORTANT: same session_name loaded

/* ------------------------------------------
   CLEAR SESSION DATA
------------------------------------------ */
$_SESSION = [];

/* ------------------------------------------
   DELETE SESSION COOKIE (CUSTOM NAME)
------------------------------------------ */
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),     // EXD_SCHOOL_SESSION
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

/* ------------------------------------------
   DESTROY SESSION
------------------------------------------ */
session_destroy();

/* ------------------------------------------
   REDIRECT
------------------------------------------ */
header("Location: " . BASE_URL . "login.php");
exit;
