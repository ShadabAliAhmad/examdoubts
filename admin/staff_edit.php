<?php
// ==========================================
// ADMIN : EDIT STAFF (FULL DETAILS + PHOTO)
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

/* ------------------------------------------
   CONFIG
------------------------------------------ */
define('STAFF_PHOTO_PATH', '../uploads/staff_photo/');
define('STAFF_PHOTO_MAX_SIZE', 512000); // 500 KB
$allowed_ext = ['jpg', 'jpeg', 'png'];

/* ------------------------------------------
   VALIDATE STAFF ID
------------------------------------------ */
$staff_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($staff_id <= 0) {
    header("Location: staff.php");
    exit;
}

/* ------------------------------------------
   FETCH STAFF
------------------------------------------ */
$stmt = $conn->prepare("SELECT * FROM staff WHERE id=? AND is_deleted=0");
$stmt->execute([$staff_id]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$staff) {
    header("Location: staff.php");
    exit;
}

/* ------------------------------------------
   FETCH ROLES
------------------------------------------ */
$roles = $conn->query("
    SELECT id, name FROM roles
    WHERE is_active=1 AND is_deleted=0
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$success = "";

/* ------------------------------------------
   HANDLE UPDATE
------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !validate_csrf_token($_POST['csrf_token'])
    ) {
        die('Invalid CSRF token');
    }

    // 🔹 SESSION USER ID (ADDED)
    $updated_by = $_SESSION['user_id'] ?? null;
    if (!$updated_by) {
        die('Session expired. Please login again.');
    }

    // INPUTS
    $name             = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $mobile           = trim($_POST['mobile'] ?? '');
    $dob              = $_POST['dob'] ?? null;
    $gender           = $_POST['gender'] ?? null;
    $father_name      = trim($_POST['father_name'] ?? '');
    $mother_name      = trim($_POST['mother_name'] ?? '');
    $qualification    = trim($_POST['qualification'] ?? '');
    $experience_years = $_POST['experience_years'] !== '' ? (int)$_POST['experience_years'] : null;
    $joining_date     = $_POST['joining_date'] ?? null;
    $govt_id_type     = trim($_POST['govt_id_type'] ?? '');
    $govt_id_number   = trim($_POST['govt_id_number'] ?? '');
    $address          = trim($_POST['address'] ?? '');
    $role_id          = (int)($_POST['role_id'] ?? 0);

    if ($name === '') $errors[] = "Name is required.";
    if ($role_id <= 0) $errors[] = "Role is required.";
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }

    /* ------------------------------------------
       PHOTO UPLOAD
    ------------------------------------------ */
    $photo_name = $staff['photo'];

    if (!empty($_FILES['photo']['name'])) {

        if ($_FILES['photo']['size'] > STAFF_PHOTO_MAX_SIZE) {
            $errors[] = "Photo size must be less than 500 KB.";
        } else {
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed_ext)) {
                $errors[] = "Only JPG, JPEG, PNG allowed.";
            } else {

                $safe_name = preg_replace('/[^a-z0-9]/i', '_', strtolower($name));
                $safe_code = preg_replace('/[^a-z0-9]/i', '_', strtolower($staff['staff_code']));
                $new_file  = $safe_name . '_' . $safe_code . '.' . $ext;

                if ($staff['photo'] && file_exists(STAFF_PHOTO_PATH . $staff['photo'])) {
                    unlink(STAFF_PHOTO_PATH . $staff['photo']);
                }

                if (!move_uploaded_file($_FILES['photo']['tmp_name'], STAFF_PHOTO_PATH . $new_file)) {
                    $errors[] = "Photo upload failed.";
                } else {
                    $photo_name = $new_file;
                }
            }
        }
    }

    /* ------------------------------------------
       UPDATE DB
    ------------------------------------------ */
    if (!$errors) {

        $update = $conn->prepare("
            UPDATE staff SET
                name=?, email=?, mobile=?, dob=?, gender=?,
                father_name=?, mother_name=?, qualification=?,
                experience_years=?, joining_date=?,
                govt_id_type=?, govt_id_number=?, address=?,
                role_id=?, photo=?,
                updated_by=?, updated_at=NOW()
            WHERE id=?
        ");

        $update->execute([
            $name,
            $email ?: null,
            $mobile ?: null,
            $dob ?: null,
            $gender ?: null,
            $father_name ?: null,
            $mother_name ?: null,
            $qualification ?: null,
            $experience_years,
            $joining_date ?: null,
            $govt_id_type ?: null,
            $govt_id_number ?: null,
            $address ?: null,
            $role_id,
            $photo_name,
            $updated_by,   // 🔹 ADDED
            $staff_id
        ]);

        $success = "Staff updated successfully.";

        $stmt->execute([$staff_id]);
        $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<?php require_once "../includes/header.php"; ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Edit Staff</h3>
        <p class="text-muted">Update staff information</p>
    </div>
    <div class="col-md-6 text-end">
        <a href="staff.php" class="btn btn-outline-secondary">← Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?= htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="card shadow-sm">
<div class="card-body">

<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

<!-- BASIC -->
<div class="row mb-3">
    <div class="col-md-6">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control"
               value="<?= htmlspecialchars($staff['name'] ?? ''); ?>" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Role *</label>
        <select name="role_id" class="form-select" required>
            <option value="">Select Role</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= $r['id']; ?>"
                    <?= $staff['role_id'] == $r['id'] ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($r['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<!-- CONTACT -->
<div class="row mb-3">
    <div class="col-md-4">
        <label>Email</label>
        <input type="email" name="email" class="form-control"
               value="<?= htmlspecialchars($staff['email'] ?? ''); ?>">
    </div>
    <div class="col-md-4">
        <label>Mobile</label>
        <input type="text" name="mobile" class="form-control"
               value="<?= htmlspecialchars($staff['mobile'] ?? ''); ?>">
    </div>
    <div class="col-md-4">
        <label>Gender</label>
        <select name="gender" class="form-select">
            <option value="">Select</option>
            <?php foreach (['Male','Female','Other'] as $g): ?>
                <option value="<?= $g; ?>" <?= $staff['gender']===$g?'selected':'' ?>>
                    <?= $g; ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<!-- FAMILY -->
<div class="row mb-3">
    <div class="col-md-6">
        <label>Father Name</label>
        <input type="text" name="father_name" class="form-control"
               value="<?= htmlspecialchars($staff['father_name'] ?? ''); ?>">
    </div>
    <div class="col-md-6">
        <label>Mother Name</label>
        <input type="text" name="mother_name" class="form-control"
               value="<?= htmlspecialchars($staff['mother_name'] ?? ''); ?>">
    </div>
</div>

<!-- DATES -->
<div class="row mb-3">
    <div class="col-md-4">
        <label>DOB</label>
        <input type="date" name="dob" class="form-control"
               value="<?= htmlspecialchars($staff['dob'] ?? ''); ?>">
    </div>
    <div class="col-md-4">
        <label>Joining Date</label>
        <input type="date" name="joining_date" class="form-control"
               value="<?= htmlspecialchars($staff['joining_date'] ?? ''); ?>">
    </div>
    <div class="col-md-4">
        <label>Experience (Years)</label>
        <input type="number" name="experience_years" class="form-control"
               value="<?= htmlspecialchars($staff['experience_years'] ?? ''); ?>">
    </div>
</div>

<!-- OTHER -->
<div class="row mb-3">
    <div class="col-md-6">
        <label>Qualification</label>
        <input type="text" name="qualification" class="form-control"
               value="<?= htmlspecialchars($staff['qualification'] ?? ''); ?>">
    </div>
    <div class="col-md-6">
        <label>Govt ID</label>
        <div class="d-flex gap-2">
            <input type="text" name="govt_id_type" class="form-control"
                   placeholder="ID Type"
                   value="<?= htmlspecialchars($staff['govt_id_type'] ?? ''); ?>">
            <input type="text" name="govt_id_number" class="form-control"
                   placeholder="ID Number"
                   value="<?= htmlspecialchars($staff['govt_id_number'] ?? ''); ?>">
        </div>
    </div>
</div>

<div class="mb-3">
    <label>Photo (jpg/png, max 500 KB)</label>
    <input type="file" name="photo" class="form-control">
    <?php if ($staff['photo']): ?>
        <small class="text-muted">Current: <?= htmlspecialchars($staff['photo']); ?></small>
    <?php endif; ?>
</div>

<div class="mb-3">
    <label>Address</label>
    <textarea name="address" class="form-control" rows="3"><?= htmlspecialchars($staff['address'] ?? ''); ?></textarea>
</div>

<button class="btn btn-primary">Update Staff</button>
<a href="staff.php" class="btn btn-outline-secondary">Cancel</a>

</form>

</div>
</div>

<?php require_once "../includes/footer.php"; ?>
