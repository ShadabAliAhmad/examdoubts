<?php
// ==========================================
// ADMIN : EDIT RELIGION
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

requireAdmin();

$success = "";
$error   = "";

/* ------------------------------------------
   VALIDATE ID
------------------------------------------ */
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT id, name
    FROM religions
    WHERE id=? AND is_deleted=0
");
$stmt->execute([$id]);
$religion = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$religion) {
    die("Invalid religion ID");
}

/* ------------------------------------------
   HANDLE FORM SUBMIT
------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF token");
    }

    $name = trim($_POST['name']);

    if ($name === "") {
        $error = "Religion name is required.";
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE religions
                SET name=?
                WHERE id=?
            ");
            $stmt->execute([$name, $id]);

            $success = "Religion updated successfully.";
            $religion['name'] = $name;

        } catch (PDOException $e) {
            $error = "Religion name already exists.";
        }
    }
}
?>

<?php require_once "../includes/header.php"; ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Edit Religion</h3>
        <p class="text-muted">Update religion information</p>
    </div>

    <div class="col-md-6 text-end">
        <a href="religions.php" class="btn btn-outline-secondary">
            Back
        </a>
    </div>
</div>

<?php if ($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="row">
    <!-- LEFT : EDIT FORM -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">

                <form method="post">
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= csrf_token(); ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Religion Name
                        </label>
                        <input type="text"
                               name="name"
                               value="<?= htmlspecialchars($religion['name']); ?>"
                               class="form-control"
                               placeholder="Enter religion name"
                               required>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-success">
                            Update Religion
                        </button>

                        <a href="religions.php"
                           class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- RIGHT : INSTRUCTIONS CARD -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="mb-3">
                    Instructions
                </h5>

                <ul class="mb-0">
                    <li>Religion name must be unique.</li>
                    <li>Avoid spelling mistakes and unnecessary symbols.</li>
                    <li>Changing religion name may affect student records.</li>
                    <li>Deleted religions cannot be edited.</li>
                    <li>Use standard and commonly accepted names.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
