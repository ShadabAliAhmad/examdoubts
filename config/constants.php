<?php
/**
 * ==================================================
 * SITE CONSTANTS
 * ==================================================
 * Fixed system-level configuration only
 * ==================================================
 */

// --------------------------------------------------
// BASIC SECURITY
// --------------------------------------------------
if (!defined('BASEPATH')) {
    define('BASEPATH', true);
}

// --------------------------------------------------
// SITE INFO
// --------------------------------------------------
define('SITE_NAME', 'ExamDoubts School ERP');
define('SITE_SHORT_NAME', 'ExamDoubts');
define('SITE_VERSION', '1.0.0');
define('SITE_ENV', 'local'); // local | staging | production

// --------------------------------------------------
// BASE URL
// --------------------------------------------------
// Localhost: http://localhost/examdoubts/
// Live:      https://examdoubts.com/
define('BASE_URL', 'http://localhost/examdoubts/');

// --------------------------------------------------
// ROOT PATH
// --------------------------------------------------
define('ROOT_PATH', dirname(__DIR__) . '/');

// --------------------------------------------------
// PATH CONSTANTS (ONLY EXISTING FOLDERS)
// --------------------------------------------------
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('ADMIN_PATH', ROOT_PATH . 'admin/');
define('INCLUDE_PATH', ROOT_PATH . 'includes/');
define('SECURITY_PATH', ROOT_PATH . 'security/');
define('STAFF_PATH', ROOT_PATH . 'staff/');
define('ASSET_PATH', ROOT_PATH . 'assets/');
define('UPLOAD_PATH', ROOT_PATH . 'uploads/');
define('VENDOR_PATH', ROOT_PATH . 'vendor/');
define('VERIFY_PATH', ROOT_PATH . 'verify/');

// --------------------------------------------------
// UPLOAD DIRECTORIES
// --------------------------------------------------
define('UPLOAD_STUDENT_PHOTO', UPLOAD_PATH . 'students/');
define('UPLOAD_STAFF_PHOTO', UPLOAD_PATH . 'staff/');
define('UPLOAD_LOGO', UPLOAD_PATH . 'logo/');
define('UPLOAD_DOCUMENTS', UPLOAD_PATH . 'documents/');

// --------------------------------------------------
// SECURITY CONSTANTS
// --------------------------------------------------
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_BCRYPT_COST', 12);

define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCK_TIME', 900); // 15 minutes

// --------------------------------------------------
// SESSION & AUTH
// --------------------------------------------------
define('SESSION_NAME', 'EXDOUBTS_SESSION');
define('SESSION_TIMEOUT', 1800); // 30 minutes

// --------------------------------------------------
// DEFAULT FALLBACK SETTINGS
// (Used ONLY if settings table has no data)
// --------------------------------------------------
define('DEFAULT_TIMEZONE', 'Asia/Kolkata');
define('DEFAULT_DATE_FORMAT', 'd-m-Y');
define('DEFAULT_CURRENCY_SYMBOL', '₹');

// --------------------------------------------------
// DATABASE DEFAULTS
// --------------------------------------------------
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_unicode_ci');

// --------------------------------------------------
// PAGINATION & UI
// --------------------------------------------------
define('DEFAULT_PER_PAGE', 25);

// --------------------------------------------------
// ERROR HANDLING
// --------------------------------------------------
if (SITE_ENV === 'local') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
