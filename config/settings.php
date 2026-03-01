<?php
// ==========================================
// GLOBAL DYNAMIC SETTINGS LOADER
// (Key–Value Based Settings System)
// ==========================================

// Ensure DB connection
if (!isset($conn)) {
    require_once __DIR__ . '/db.php';
}

/*
|--------------------------------------------------------------------------
| Load active & non-deleted settings from DB
|--------------------------------------------------------------------------
| settings table structure:
| setting_key | setting_value | is_active | is_deleted
*/
$GLOBALS['__APP_SETTINGS'] = [];

try {

    $stmt = $conn->prepare("
        SELECT setting_key, setting_value
        FROM settings
        WHERE is_active = 1
          AND is_deleted = 0
    ");
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $GLOBALS['__APP_SETTINGS'][$row['setting_key']] = $row['setting_value'];
    }

} catch (Exception $e) {
    // Fail silently in production
    // error_log($e->getMessage());
}

/*
|--------------------------------------------------------------------------
| Global helper: setting()
|--------------------------------------------------------------------------
| Usage:
| setting('rows_per_page', 25)
| setting('school_name', 'My School')
*/
if (!function_exists('setting')) {

    function setting(string $key, $default = null) {
        return $GLOBALS['__APP_SETTINGS'][$key] ?? $default;
    }
}

/*
|--------------------------------------------------------------------------
| Optional typed helpers (recommended)
|--------------------------------------------------------------------------
*/
if (!function_exists('setting_int')) {
    function setting_int(string $key, int $default = 0): int {
        return (int) ($GLOBALS['__APP_SETTINGS'][$key] ?? $default);
    }
}

if (!function_exists('setting_bool')) {
    function setting_bool(string $key, bool $default = false): bool {
        return (bool) ($GLOBALS['__APP_SETTINGS'][$key] ?? $default);
    }
}
