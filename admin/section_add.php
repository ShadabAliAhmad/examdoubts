<?php
// ==========================================
// ADMIN : ADD SECTION
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

requireAdmin();

$success = "";
$error   = "";

/* ------------------------------------------
   FETCH ACTIVE CLASSES (FOR DROPDOWN)
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT id, class_name
    FROM classes
    WHERE is_deleted = 0
    ORDER BY class_name ASC
");
$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ------------------------------------------
   HANDLE FORM SUBMIT
------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF token");
    }

    $class_id     = (int)($_POST['class_id'] ?? 0);
    $section_name = trim($_POST['section_name'] ?? '');

    if ($class_id === 0 || $section_name === '') {
        $error = "Class and Section name are required.";
    } else {

        // Duplicate check (same class)
        $check = $conn->prepare("
            SELECT id
            FROM sections
            WHERE class_id = ?
              AND section_name = ?
              AND is_deleted = 0
        ");
        $check->execute([$class_id, $section_name]);

        if ($check->rowCount() > 0) {
            $error = "Section already exists in selected class.";
        } else {

            $stmt = $conn->prepare("
                INSERT INTO sections (class_id, section_name, is_active, created_by)
                VALUES (?, ?, 1, ?)
            ");

            if ($stmt->execute([$class_id, $section_name, $_SESSION['user_id']])) {
                $success = "Section created successfully.";
                $_POST = [];
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

/* ------------------------------------------
   FETCH ALL SECTIONS (CLASS WISE)
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT
        s.section_name,
        s.is_active,
        s.is_deleted,
        c.class_name
    FROM sections s
    JOIN classes c ON c.id = s.class_id
    ORDER BY c.class_name ASC, s.section_name ASC
");
$stmt->execute();
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once "../includes/header.php"; ?>

<style>
/* TABLE WRAPPER (LIKE CATEGORY_ADD) */
.section-table-wrapper{
    max-height:420px;
    overflow-y:auto;
    border:1px solid #dee2e6;
    border-radius:.25rem;
}

.section-table{
    table-layout:fixed;
    width:100%;
}

.section-table td{
    width:50%;
    vertical-align:middle;
    padding:.6rem .75rem;
    word-wrap:break-word;
}

.section-class{
    font-weight:600;
}

.text-muted-small{
    font-size:.75rem;
}
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Add Section</h3>
        <p class="text-muted">Class-wise section management</p>
    </div>

    <div class="col-md-6 text-end">
        <a href="sections.php" class="btn btn-outline-secondary">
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

                <h5 class="mb-3">Create New Section</h5>

                <form method="post">
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= csrf_token(); ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Class *
                        </label>
                        <select name="class_id" class="form-select" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id']; ?>"
                                    <?= ($_POST['class_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Section Name *
                        </label>
                        <input type="text"
                               name="section_name"
                               value="<?= htmlspecialchars($_POST['section_name'] ?? '') ?>"
                               class="form-control"
                               placeholder="Example: A, B, C"
                               required>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-success">
                            Save Section
                        </button>
                        <a href="sections.php"
                           class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <!-- RIGHT : ALL SECTIONS TABLE -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">

                <h5 class="mb-3">All Sections (Class Wise)</h5>

                <?php if (!$sections): ?>
                    <p class="text-muted">No section found.</p>
                <?php else: ?>

                <div class="section-table-wrapper">
                    <table class="table table-bordered section-table mb-0">
                        <tbody>
                        <?php
                        for ($i = 0; $i < count($sections); $i += 2):
                            $s1 = $sections[$i];
                            $s2 = $sections[$i + 1] ?? null;
                        ?>
                        <tr>
                            <td>
                                <span class="section-class">
                                    <?= htmlspecialchars($s1['class_name']) ?> :
                                </span>
                                <?= htmlspecialchars($s1['section_name']) ?>

                                <?php if ($s1['is_deleted']): ?>
                                    <span class="text-muted text-muted-small">
                                        - Deleted
                                    </span>
                                <?php elseif (!$s1['is_active']): ?>
                                    <span class="text-muted text-muted-small">
                                        - Inactive
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($s2): ?>
                                    <span class="section-class">
                                        <?= htmlspecialchars($s2['class_name']) ?> :
                                    </span>
                                    <?= htmlspecialchars($s2['section_name']) ?>

                                    <?php if ($s2['is_deleted']): ?>
                                        <span class="text-muted text-muted-small">
                                            - Deleted
                                        </span>
                                    <?php elseif (!$s2['is_active']): ?>
                                        <span class="text-muted text-muted-small">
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
