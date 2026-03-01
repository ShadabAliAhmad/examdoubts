<?php
require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";
requireAdmin();

$id = (int)$_GET['id'];

$year = $conn->prepare("
    SELECT * FROM academic_years
    WHERE id=? AND is_deleted=0
");
$year->execute([$id]);
$year = $year->fetch(PDO::FETCH_ASSOC);

if (!$year) die("Academic year not found");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'])) {
        die("Invalid CSRF token");
    }

    $conn->prepare("
        UPDATE academic_years
        SET title=?, start_date=?, end_date=?
        WHERE id=?
    ")->execute([
        $_POST['title'],
        $_POST['start_date'],
        $_POST['end_date'],
        $id
    ]);

    header("Location: academic_years.php");
    exit;
}
?>

<?php require_once "../includes/header.php"; ?>

<div class="card shadow-sm col-md-6 mx-auto">
<div class="card-body">

<h4>Edit Academic Year</h4>

<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

<div class="mb-3">
<label>Title</label>
<input type="text" name="title"
       class="form-control"
       value="<?= htmlspecialchars($year['title']) ?>" required>
</div>

<div class="mb-3">
<label>Start Date</label>
<input type="date" name="start_date"
       class="form-control"
       value="<?= $year['start_date'] ?>" required>
</div>

<div class="mb-3">
<label>End Date</label>
<input type="date" name="end_date"
       class="form-control"
       value="<?= $year['end_date'] ?>" required>
</div>

<button class="btn btn-primary">Update</button>
<a href="academic_years.php" class="btn btn-secondary">Back</a>

</form>

</div>
</div>

<?php require_once "../includes/footer.php"; ?>
