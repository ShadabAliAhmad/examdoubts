<?php
// ==========================================
// ADMIN : EDIT ROLE
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";

// Admin-only protection
requireAdmin();

$success = $error = "";

/* ------------------------------------------
   VALIDATE ROLE ID
------------------------------------------ */
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT * FROM roles
    WHERE id=? AND is_deleted=0
");
$stmt->execute([$id]);
$role = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$role) {
    die("Invalid role");
}

// Block Super Admin edit
if ($role['name'] === 'Super Admin') {
    die("Super Admin role cannot be edited");
}

/* ------------------------------------------
   PERMISSIONS MASTER LIST
------------------------------------------ */
$perms = [
    'manage_roles'    => 'Manage Roles',
    'manage_staff'    => 'Manage Staff',
    'manage_students' => 'Manage Students',
    'attendance'      => 'Attendance',
    'marks'           => 'Marks',
    'fees'            => 'Fees',
    'library'         => 'Library'
];

$existingPerms = json_decode($role['permissions'], true) ?? [];

/* ------------------------------------------
   UPDATE ROLE
------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $permissions = isset($_POST['permissions'])
        ? json_encode($_POST['permissions'])
        : json_encode([]);

    if ($name === "") {
        $error = "Role name is required.";
    } else {

        // Prevent duplicate role name
        $check = $conn->prepare("
            SELECT id FROM roles
            WHERE name=? AND id!=?
        ");
        $check->execute([$name, $id]);

        if ($check->rowCount() > 0) {
            $error = "Role name already exists.";
        } else {

            $stmt = $conn->prepare("
                UPDATE roles
                SET name=?, permissions=?
                WHERE id=?
            ");

            if ($stmt->execute([$name, $permissions, $id])) {
                $success = "Role updated successfully.";

                // Refresh permissions
                $existingPerms = json_decode($permissions, true);
            } else {
                $error = "Something went wrong.";
            }
        }
    }
}

// Header
require_once "../includes/header.php";
?>

<div class="row mb-3">
    <div class="col-md-6">
        <h4 class="fw-semibold">Edit Role</h4>
        <p class="text-muted mb-0">
            Update role name and permissions
        </p>
    </div>
    <div class="col-md-6 text-end">
        <a href="roles.php" class="btn btn-outline-secondary">
            ← Back to Roles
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

    <!-- LEFT : ROLE NAME -->
    <div class="col-md-4 border-end">
        <label class="form-label fw-semibold">
            Role Name *
        </label>
        <input type="text"
               name="name"
               value="<?= htmlspecialchars($role['name']); ?>"
               class="form-control"
               required>
    </div>

    <!-- RIGHT : PERMISSIONS -->
    <div class="col-md-8">

        <div class="d-flex align-items-center gap-2 mb-3">
            <span class="fw-semibold">Permissions</span>

            <span id="selectedPermCount"
                  class="btn btn-outline-primary disabled">
                Selected: 0
            </span>

            <button type="button"
                    class="btn btn-outline-secondary"
                    onclick="toggleAllPermissions()">
                Select All
            </button>
        </div>

        <div class="row">
            <?php foreach ($perms as $key => $label): ?>
            <div class="col-md-4 mb-2">
                <div class="form-check">
                    <input class="form-check-input perm-checkbox"
                           type="checkbox"
                           name="permissions[]"
                           value="<?= $key; ?>"
                           id="perm_<?= $key; ?>"
                           <?= in_array($key, $existingPerms) ? 'checked' : '' ?>>
                    <label class="form-check-label"
                           for="perm_<?= $key; ?>">
                        <?= $label; ?>
                    </label>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<hr>

<!-- ACTIONS -->
<div class="d-flex gap-2">
    <button class="btn btn-primary">
        Update Role
    </button>

    <a href="roles.php" class="btn btn-outline-secondary">
        Cancel
    </a>
</div>

</form>

</div>
</div>

<script>
function updatePermissionCount() {
    document.getElementById('selectedPermCount').innerText =
        'Selected: ' +
        document.querySelectorAll('.perm-checkbox:checked').length;
}

function toggleAllPermissions() {
    const cbs = document.querySelectorAll('.perm-checkbox');
    const allChecked = [...cbs].every(cb => cb.checked);

    cbs.forEach(cb => cb.checked = !allChecked);
    updatePermissionCount();
}

document.querySelectorAll('.perm-checkbox').forEach(cb => {
    cb.addEventListener('change', updatePermissionCount);
});

document.addEventListener('DOMContentLoaded', updatePermissionCount);
</script>

<?php require_once "../includes/footer.php"; ?>
