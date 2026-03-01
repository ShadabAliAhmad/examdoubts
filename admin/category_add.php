<?php
// ==========================================
// ADMIN : ADD CATEGORY
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

requireAdmin();

$success = "";
$error   = "";

/* ------------------------------------------
   HANDLE FORM SUBMIT (NO REDIRECT)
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
                INSERT INTO categories (name, is_active, created_by)
                VALUES (?,1,?)
            ");
            $stmt->execute([$name, $_SESSION['user_id']]);

            $success = "Category added successfully.";
            $_POST = [];
        } catch (PDOException $e) {
            $error = "Category already exists.";
        }
    }
}

/* ------------------------------------------
   FETCH ALL CATEGORIES (INCLUDING DELETED)
------------------------------------------ */
$categories = $conn->query("
    SELECT name, is_active, is_deleted
    FROM categories
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once "../includes/header.php"; ?>

<style>
/* Table container */
.category-table-wrapper{
    max-height:420px;
    overflow-y:auto;
    border:1px solid #dee2e6;
    border-radius:.25rem;
}

.category-table{
    table-layout:fixed;
    width:100%;
}

.category-table td{
    width:50%;
    vertical-align:middle;
    padding:.6rem .75rem;
    word-wrap:break-word;
}

.badge-outline-secondary{
    font-size:.7rem;
    padding:.2rem .45rem;
    border-radius:.25rem;
    background:none;
    color:#6c757d;
    border:1px solid #6c757d;
}

.badge-outline-danger{
    font-size:.7rem;
    padding:.2rem .45rem;
    border-radius:.25rem;
    background:none;
    color:#dc3545;
    border:1px solid #dc3545;
}
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Add Category</h3>
        <p class="text-muted">Category management</p>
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
    <!-- LEFT : ADD FORM -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="mb-3">Add New Category</h5>

                <form method="post">
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= csrf_token(); ?>">

                    <div class="mb-3">
                        <input type="text"
                               name="name"
                               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                               class="form-control"
                               placeholder="Example: General, OBC, SC, ST"
                               required>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-success">
                            Save Category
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

    <!-- RIGHT : CATEGORY TABLE -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="mb-3">All Categories</h5>

                <?php if (!$categories): ?>
                    <p class="text-muted">No category found.</p>
                <?php else: ?>
                    <div class="category-table-wrapper">
                        <table class="table table-bordered category-table mb-0">
                            <tbody>
                                <?php
                                for ($i = 0; $i < count($categories); $i += 2):
                                    $c1 = $categories[$i];
                                    $c2 = $categories[$i + 1] ?? null;
                                ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($c1['name']) ?>

                                        <?php if ($c1['is_deleted']): ?>
                                            <span class="text-muted"> - Deleted</span>
                                        <?php elseif (!$c1['is_active']): ?>
                                            <span class="text-muted"> - Inactive</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($c2): ?>
                                            <?= htmlspecialchars($c2['name']) ?>

                                            <?php if ($c2['is_deleted']): ?>
                                                <span class="text-muted"> - Deleted</span>
                                            <?php elseif (!$c2['is_active']): ?>
                                                <span class="text-muted"> - Inactive</span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
