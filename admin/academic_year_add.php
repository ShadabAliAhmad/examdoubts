<?php
// ==========================================
// ADMIN : ADD ACADEMIC YEAR
// AUTO ACTIVATE (ONLY ONE ACTIVE ALLOWED)
// STAFF STYLE DESIGN
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

requireAdmin();

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF token");
    }

    $title      = trim($_POST['title']);
    $start_date = $_POST['start_date'];
    $end_date   = $_POST['end_date'];

    // -----------------------------
    // BASIC VALIDATION
    // -----------------------------
    if ($title === '') {
        $error = "Academic year title is required.";
    }
    elseif (strtotime($start_date) >= strtotime($end_date)) {
        $error = "End date must be greater than start date.";
    }

    if ($error === "") {

        try {
            // -----------------------------
            // TRANSACTION (VERY IMPORTANT)
            // -----------------------------
            $conn->beginTransaction();

            // 1️⃣ Deactivate all existing years
            $conn->exec("
                UPDATE academic_years
                SET is_active = 0
            ");

            // 2️⃣ Insert new academic year as ACTIVE
            $stmt = $conn->prepare("
                INSERT INTO academic_years
                (title, start_date, end_date, is_active, created_by)
                VALUES (?, ?, ?, 1, ?)
            ");

            $stmt->execute([
                $title,
                $start_date,
                $end_date,
                $_SESSION['user_id']
            ]);

            $conn->commit();

            // Redirect to list
            header("Location: academic_years.php");
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<?php require_once "../includes/header.php"; ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Add Academic Year</h3>
        <p class="text-muted">
            Newly created academic year will be active automatically
        </p>
    </div>

    <div class="col-md-6 text-end">
        <a href="academic_years.php"
           class="btn btn-outline-secondary">
            ← Back to List
        </a>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="card shadow-sm">
<div class="card-body">

<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

<div class="row g-4">

    <!-- TITLE -->
    <div class="col-md-6">
        <label class="form-label fw-semibold">
            Academic Year Title
        </label>
        <input type="text"
               name="title"
               class="form-control"
               placeholder="Example: 2025-26"
               required>
        <small class="text-muted">
            Recommended format: YYYY-YY
        </small>
    </div>

    <!-- START DATE -->
    <div class="col-md-3">
        <label class="form-label fw-semibold">
            Start Date
        </label>
        <input type="date"
               name="start_date"
               class="form-control"
               required>
    </div>

    <!-- END DATE -->
    <div class="col-md-3">
        <label class="form-label fw-semibold">
            End Date
        </label>
        <input type="date"
               name="end_date"
               class="form-control"
               required>
    </div>

</div>

<hr class="my-4">

<div class="d-flex justify-content-between align-items-center">
    <div class="text-muted small">
        ⚠ This action will automatically deactivate any previously active academic year
    </div>

    <div class="d-flex gap-2">
        <a href="academic_years.php"
           class="btn btn-outline-secondary">
            Cancel
        </a>

        <button class="btn btn-success">
            Save & Activate
        </button>
    </div>
</div>

</form>

</div>
</div>

<?php require_once "../includes/footer.php"; ?>
