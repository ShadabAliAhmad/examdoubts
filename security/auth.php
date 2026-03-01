<?php
// ==========================================
// AUTH HELPERS (LOGIN + ROLE BASED)
// ==========================================

require_once dirname(__DIR__) . '/config/session.php';

/* ------------------------------------------
   REQUIRE LOGIN
------------------------------------------ */
function requireLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "login.php");
        exit;
    }

    if ($_SESSION['is_active'] != 1) {
        session_destroy();
        header("Location: " . BASE_URL . "login.php");
        exit;
    }
}

/* ------------------------------------------
   REQUIRE ADMIN (Admin / Super Admin)
------------------------------------------ */
function requireAdmin()
{
    requireLogin();

    if (!in_array($_SESSION['role_name'] ?? '', ['Admin', 'Super Admin'], true)) {

        $code    = 403;
        $title   = 'Access Denied';
        $message = 'This page is restricted to administrators only.';
        $buttons = [
        
        [
            'text'  => 'Login',
            'link'  => 'login.php',
            'class' => 'btn-success'
        ]
    ];

        require __DIR__ . '/../errors/error.php';
        exit;
    }
}

