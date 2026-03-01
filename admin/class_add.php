<?php
// ==========================================
// ADMIN : ADD CLASS
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../includes/header.php";

$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $class_name = trim($_POST['class_name'] ?? '');

    if ($class_name === "") {
        $error = "Class name is required.";
    } else {

        $check = $conn->prepare("
            SELECT id FROM classes
            WHERE class_name = ? AND is_deleted = 0
        ");
        $check->execute([$class_name]);

        if ($check->rowCount() > 0) {
            $error = "Class already exists.";
        } else {

            $stmt = $conn->prepare("
                INSERT INTO classes (class_name, created_by)
                VALUES (?, ?)
            ");

            if ($stmt->execute([$class_name, $_SESSION['user_id']])) {
                $success = "Class created successfully.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!-- PAGE HEADER (EXACT ROLE_ADD STYLE) -->
<div class="row mb-3">
    <div class="col-md-6">
        <h4 class="fw-semibold">Create Class</h4>
        <p class="text-muted mb-0">Add academic class</p>
    </div>
    <div class="col-md-6 text-end">
        <a href="classes.php" class="btn btn-outline-secondary">
            ← Back to Classes
        </a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success); ?></div>
<?php endif; ?>

<!-- MAIN CARD (SAME STRUCTURE AS ROLE_ADD) -->
<div class="card shadow-sm">
    <div class="card-body">

        <form method="post">

            <div class="row">

                <!-- LEFT : CLASS NAME -->
                <div class="col-md-4 border-end">
                    <label class="form-label fw-semibold">
                        Class Name *
                    </label>
                    <input type="text"
                           name="class_name"
                           class="form-control"
                           placeholder="e.g. Class 1, Class 2, LKG, UKG"
                           required>
                </div>

                <!-- RIGHT : INFO PANEL -->
                <div class="col-md-8">

                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="fw-semibold me-2">
                            Information
                        </span>
                    </div>

                    <div class="alert alert-light border mb-0">
                        <ul class="mb-0 small text-muted">
                            <li>Class name must be unique</li>
                            <li>Used for student admission & sections</li>
                            <li>Can be activated / deactivated later</li>
                        </ul>
                    </div>

                </div>
            </div>

            <hr>

            <!-- ACTIONS (SAME AS ROLE_ADD) -->
            <div class="d-flex gap-2">
                <button class="btn btn-primary">
                    Create Class
                </button>
                <a href="classes.php" class="btn btn-outline-secondary">
                    Cancel
                </a>
            </div>

        </form>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
