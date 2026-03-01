<?php
// ==========================================
// ADMIN : APPLICATION SETTINGS (FINAL FIXED)
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

requireAdmin();

$adminId = $_SESSION['user_id'] ?? null;

$success = "";
$error   = "";

/* ------------------------------------------
   DEFINE SETTINGS FIELDS
------------------------------------------ */
$settingsFields = [
    'school_name'     => 'School Name',
    'school_address'  => 'School Address',
    'mobile'          => 'Mobile Number',
    'email'           => 'Email Address',
    'currency_symbol' => 'Currency Symbol',
    'date_format'     => 'Date Format',
    'rows_per_page'   => 'Rows Per Page'
];

/* ------------------------------------------
   FUNCTION : LOAD SETTINGS
------------------------------------------ */
function loadSettings($conn)
{
    $data = [];
    $stmt = $conn->prepare("
        SELECT setting_key, setting_value
        FROM settings
        WHERE is_deleted = 0 AND is_active = 1
    ");
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $data[$row['setting_key']] = $row['setting_value'];
    }
    return $data;
}

/* ------------------------------------------
   LOAD EXISTING SETTINGS (INITIAL)
------------------------------------------ */
$existing = loadSettings($conn);

/* ------------------------------------------
   HANDLE FORM SUBMIT
------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {

        try {
            $conn->beginTransaction();

            foreach ($settingsFields as $key => $label) {

                $value = trim($_POST[$key] ?? '');

                if ($key === 'rows_per_page') {
                    $value = max(0, (int)$value);
                }

                // Check existing
                $stmt = $conn->prepare("
                    SELECT id
                    FROM settings
                    WHERE setting_key = ?
                      AND is_deleted = 0
                ");
                $stmt->execute([$key]);
                $id = $stmt->fetchColumn();

                if ($id) {
                    // UPDATE
                    $stmt = $conn->prepare("
                        UPDATE settings
                        SET setting_value = ?, updated_by = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$value, $adminId, $id]);
                } else {
                    // INSERT
                    $stmt = $conn->prepare("
                        INSERT INTO settings
                            (setting_key, setting_value, is_active, created_by)
                        VALUES (?, ?, 1, ?)
                    ");
                    $stmt->execute([$key, $value, $adminId]);
                }
            }

            $conn->commit();

            $success = "Application settings saved successfully.";

            /* 🔁 RELOAD UPDATED DATA */
            $existing = loadSettings($conn);
        } catch (Exception $e) {
            $conn->rollBack();
            $error = "Error saving settings. Please try again.";
        }
    }
}
?>

<?php require_once "../includes/header.php"; ?>

<!-- PAGE HEADER -->
<div class="row mb-3">
    <div class="col-md-6">
        <h3>Application Settings</h3>
        <p class="text-muted">
            Configure basic application and system preferences
        </p>
    </div>

    <div class="col-md-6 text-end">
        <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>
</div>

<!-- ALERTS -->
<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<!-- CARD -->
<div class="card shadow-sm">
    <div class="card-body">

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

            <div class="row g-4">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">School Name</label>
                    <input type="text" name="school_name" class="form-control"
                        value="<?= htmlspecialchars($existing['school_name'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Mobile Number</label>
                    <input type="text" name="mobile" class="form-control"
                        value="<?= htmlspecialchars($existing['mobile'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Email Address</label>
                    <input type="email" name="email" class="form-control"
                        value="<?= htmlspecialchars($existing['email'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Currency Symbol</label>
                    <input type="text" name="currency_symbol" class="form-control"
                        value="<?= htmlspecialchars($existing['currency_symbol'] ?? '') ?>">
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-semibold">School Address</label>
                    <textarea name="school_address" rows="2"
                        class="form-control"><?= htmlspecialchars($existing['school_address'] ?? '') ?></textarea>
                </div>

            </div>

            <hr class="my-4">

            <div class="row g-4">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Date Format</label>
                    <input type="text" name="date_format" class="form-control"
                        placeholder="d-m-Y"
                        value="<?= htmlspecialchars($existing['date_format'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Rows Per Page</label>
                    <input type="number" name="rows_per_page" min="0"
                        class="form-control"
                        value="<?= htmlspecialchars($existing['rows_per_page'] ?? '') ?>">
                </div>

            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted small">
                    ⚙ Changes will be applied system-wide after saving
                </div>

                <div class="d-flex gap-2">
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        Cancel
                    </a>
                    <button class="btn btn-primary">
                        Save Settings
                    </button>
                </div>
            </div>

        </form>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>