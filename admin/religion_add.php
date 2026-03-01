<?php
// ==========================================
// ADMIN : ADD RELIGION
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
        $error = "Religion name is required.";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO religions (name, is_active, created_by)
                VALUES (?,1,?)
            ");
            $stmt->execute([$name, $_SESSION['user_id']]);

            $success = "Religion added successfully.";
            $_POST = [];
        } catch (PDOException $e) {
            $error = "Religion already exists.";
        }
    }
}

/* ------------------------------------------
   FETCH ALL RELIGIONS (INCLUDING DELETED)
------------------------------------------ */
$religions = $conn->query("
    SELECT name, is_active, is_deleted
    FROM religions
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once "../includes/header.php"; ?>

<style>
    /* Table container */
    .religion-table-wrapper {
        max-height: 420px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: .25rem;
    }

    .religion-table {
        table-layout: fixed;
        width: 100%;
    }

    .religion-table td {
        width: 50%;
        vertical-align: middle;
        padding: .6rem .75rem;
        word-wrap: break-word;
    }

    .badge-outline-secondary {
        font-size: .7rem;
        padding: .2rem .45rem;
        border-radius: .25rem;
        background: none;
        color: #6c757d;
        border: 1px solid #6c757d;
    }

    .badge-outline-danger {
        font-size: .7rem;
        padding: .2rem .45rem;
        border-radius: .25rem;
        background: none;
        color: #dc3545;
        border: 1px solid #dc3545;
    }
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Add Religion</h3>
        <p class="text-muted">Religion management</p>
    </div>

    <div class="col-md-6 text-end">
        <a href="religions.php" class="btn btn-outline-secondary">Back</a>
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
                <h5 class="mb-3">Add New Religion</h5>
                <form method="post">
                    <input type="hidden" name="csrf_token"
                        value="<?= csrf_token(); ?>">

                    <div class="mb-3">
                        <!-- <label class="form-label fw-semibold">
                            Religion Name
                        </label> -->
                        <input type="text"
                            name="name"
                            value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                            class="form-control"
                            placeholder="Example: Hindu, Muslim, Christian"
                            required>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-success">
                            Save Religion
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

    <!-- RIGHT : RELIGION TABLE -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="mb-3">All Religions</h5>
                <?php if (!$religions): ?>
                    <p class="text-muted">No religion found.</p>
                <?php else: ?>
                    <div class="religion-table-wrapper">
                        <table class="table table-bordered religion-table mb-0">
                            <tbody>
                                <?php
                                for ($i = 0; $i < count($religions); $i += 2):
                                    $r1 = $religions[$i];
                                    $r2 = $religions[$i + 1] ?? null;
                                ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($r1['name']) ?>

                                            <?php if ($r1['is_deleted']): ?>
                                                <span class="text-muted">
                                                    - Deleted
                                                </span>
                                            <?php elseif (!$r1['is_active']): ?>
                                                <span class="text-muted">
                                                    - Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if ($r2): ?>
                                                <?= htmlspecialchars($r2['name']) ?>

                                                <?php if ($r2['is_deleted']): ?>
                                                    <span class="text-muted">
                                                        - Deleted
                                                    </span>
                                                <?php elseif (!$r2['is_active']): ?>
                                                    <span class="text-muted">
                                                        - Inactive
                                                    </span>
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