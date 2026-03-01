<?php
// ==========================================
// ADMIN : EDIT CATEGORY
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
    FROM categories
    WHERE id=? AND is_deleted=0
");
$stmt->execute([$id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    die("Invalid category ID");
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
        $error = "Category name is required.";
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE categories
                SET name=?
                WHERE id=?
            ");
            $stmt->execute([$name, $id]);

            $success = "Category updated successfully.";
            $category['name'] = $name;

        } catch (PDOException $e) {
            $error = "Category name already exists.";
        }
    }
}
?>

<?php require_once "../includes/header.php"; ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Edit Category</h3>
        <p class="text-muted">Update category information</p>
    </div>

    <div class="col-md-6 text-end">
        <a href="categories.php" class="btn btn-outline-secondary">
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
                            Category Name
                        </label>
                        <input type="text"
                               name="name"
                               value="<?= htmlspecialchars($category['name']); ?>"
                               class="form-control"
                               placeholder="Enter category name"
                               required>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-success">
                            Update Category
                        </button>

                        <a href="categories.php"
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
                    <li>Category name must be unique.</li>
                    <li>Avoid using special characters unnecessarily.</li>
                    <li>Changing category name will affect related records.</li>
                    <li>Inactive or deleted categories cannot be edited.</li>
                    <li>Use clear and meaningful category names.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
