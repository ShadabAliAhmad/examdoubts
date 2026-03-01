<?php
// ==========================================
// ADMIN : EDIT CLASS
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../includes/header.php";

requireAdmin();

$success = $error = "";

/* ------------------------------------------
   FETCH CLASS
------------------------------------------ */
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT id, class_name
    FROM classes
    WHERE id = ? AND is_deleted = 0
");
$stmt->execute([$id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class) {
    echo "<div class='alert alert-danger'>Class not found.</div>";
    require_once "../includes/footer.php";
    exit;
}

/* ------------------------------------------
   FORM SUBMIT
------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $class_name = trim($_POST['class_name'] ?? '');

    if ($class_name === '') {
        $error = "Class name is required.";
    } else {

        // Duplicate check (exclude current class)
        $check = $conn->prepare("
            SELECT id FROM classes
            WHERE class_name = ?
              AND id != ?
              AND is_deleted = 0
        ");
        $check->execute([$class_name, $id]);

        if ($check->rowCount() > 0) {
            $error = "Another class with the same name already exists.";
        } else {

            $stmt = $conn->prepare("
                UPDATE classes
                SET class_name = ?
                WHERE id = ?
            ");

            if ($stmt->execute([$class_name, $id])) {
                $success = "Class updated successfully.";
                $class['class_name'] = $class_name; // refresh
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!-- PAGE HEADER -->
<div class="row mb-3">
    <div class="col-md-6">
        <h4 class="fw-semibold">Edit Class</h4>
        <p class="text-muted mb-0">Update academic class name</p>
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

<!-- MAIN CARD -->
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
                           value="<?= htmlspecialchars($class['class_name']); ?>"
                           class="form-control"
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
                            <li>Status can be managed from class list page</li>
                            <li>Linked sections will remain unchanged</li>
                            <li>This change affects admissions & reports</li>
                        </ul>
                    </div>

                </div>
            </div>

            <hr>

            <!-- ACTION BUTTONS -->
            <div class="d-flex gap-2">
                <button class="btn btn-primary">
                    Update Class
                </button>
                <a href="classes.php" class="btn btn-outline-secondary">
                    Cancel
                </a>
            </div>

        </form>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
