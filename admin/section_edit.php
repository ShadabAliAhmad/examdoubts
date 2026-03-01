<?php
// ==========================================
// ADMIN : EDIT SECTION
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../includes/header.php";

requireAdmin();

$success = $error = "";

/* ------------------------------------------
   FETCH SECTION (FIXED)
------------------------------------------ */
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT 
        s.id,
        s.section_name,
        s.class_id,
        c.class_name
    FROM sections s
    LEFT JOIN classes c ON c.id = s.class_id
    WHERE s.id = ?
      AND s.is_deleted = 0
");
$stmt->execute([$id]);
$section = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$section) {
    echo "<div class='alert alert-danger'>Section not found.</div>";
    require_once "../includes/footer.php";
    exit;
}

/* ------------------------------------------
   FETCH ACTIVE CLASSES
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT id, class_name
    FROM classes
    WHERE is_deleted = 0
    ORDER BY class_name
");
$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ------------------------------------------
   FORM SUBMIT
------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // SOFT DELETE SECTION
    if (isset($_POST['delete_section'])) {

        $conn->prepare("
            UPDATE sections
            SET is_deleted = 1
            WHERE id = ?
        ")->execute([$id]);

        header("Location: sections.php");
        exit;
    }

    // UPDATE SECTION
    $class_id     = (int)($_POST['class_id'] ?? 0);
    $section_name = trim($_POST['section_name'] ?? '');

    if ($class_id === 0 || $section_name === '') {
        $error = "Class and Section name are required.";
    } else {

        // DUPLICATE CHECK
        $check = $conn->prepare("
            SELECT id FROM sections
            WHERE class_id = ?
              AND section_name = ?
              AND id != ?
              AND is_deleted = 0
        ");
        $check->execute([$class_id, $section_name, $id]);

        if ($check->rowCount() > 0) {
            $error = "This section already exists in selected class.";
        } else {

            $stmt = $conn->prepare("
                UPDATE sections
                SET class_id = ?, section_name = ?
                WHERE id = ?
            ");

            if ($stmt->execute([$class_id, $section_name, $id])) {
                $success = "Section updated successfully.";

                // refresh
                $section['class_id']     = $class_id;
                $section['section_name'] = $section_name;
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
        <h4 class="fw-semibold">Edit Section</h4>
        <p class="text-muted mb-0">Update section details</p>
    </div>
    <div class="col-md-6 text-end">
        <a href="sections.php" class="btn btn-outline-secondary">
            ← Back to Sections
        </a>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?= htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="card shadow-sm">
<div class="card-body">

<form method="post">

<div class="row">

<!-- LEFT -->
<div class="col-md-4 border-end">

<div class="mb-3">
<label class="form-label fw-semibold">Class *</label>
<select name="class_id" class="form-select" required>
<option value="">-- Select Class --</option>
<?php foreach ($classes as $c): ?>
<option value="<?= $c['id']; ?>"
<?= $c['id'] == $section['class_id'] ? 'selected' : ''; ?>>
<?= htmlspecialchars($c['class_name']); ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="mb-3">
<label class="form-label fw-semibold">Section Name *</label>
<input type="text"
       name="section_name"
       value="<?= htmlspecialchars($section['section_name']); ?>"
       class="form-control"
       required>
</div>

</div>

<!-- RIGHT -->
<div class="col-md-8">

<div class="d-flex align-items-center gap-2 mb-3">
<span class="fw-semibold">Information</span>
</div>

<div class="alert alert-light border mb-0">
<ul class="mb-0 small text-muted">
<li>Section name must be unique per class</li>
<li>You can move section to another class</li>
<li>Soft delete will not remove students</li>
<li>Changes reflect in attendance & reports</li>
</ul>
</div>

</div>

</div>

<hr>

<div class="d-flex gap-2">
<button class="btn btn-primary">Update Section</button>

<button type="submit"
        name="delete_section"
        class="btn btn-outline-danger"
        onclick="return confirm('Soft delete this section?')">
Delete Section
</button>

<a href="sections.php" class="btn btn-outline-secondary ms-auto">
Cancel
</a>
</div>

</form>

</div>
</div>

<?php require_once "../includes/footer.php"; ?>
