<?php
// ==========================================
// ADMIN : ADD ROLE
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../includes/header.php";

$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $permissions = isset($_POST['permissions'])
        ? json_encode($_POST['permissions'])
        : json_encode([]);

    if ($name === "") {
        $error = "Role name is required.";
    } else {

        $check = $conn->prepare("SELECT id FROM roles WHERE name = ?");
        $check->execute([$name]);

        if ($check->rowCount() > 0) {
            $error = "Role already exists.";
        } else {

            $stmt = $conn->prepare("
                INSERT INTO roles (name, permissions, created_by)
                VALUES (?, ?, ?)
            ");

            if ($stmt->execute([$name, $permissions, $_SESSION['user_id']])) {
                $success = "Role created successfully.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

$perms = [
    'manage_roles'    => 'Manage Roles',
    'manage_staff'    => 'Manage Staff',
    'manage_students' => 'Manage Students',
    'attendance'      => 'Attendance',
    'marks'           => 'Marks',
    'fees'            => 'Fees',
    'library'         => 'Library'
];
?>

<!-- PAGE CONTENT START -->
<div class="container-fluid px-4 py-4">

    <div class="row g-3 align-items-center mb-4">
        <!-- LEFT HALF -->
        <div class="col-12 col-md-6 mb-2 mb-md-0">
            <div class="border rounded px-3 d-flex align-items-center"
                style="height: 38px; background: #fff;">
                <p class=" mb-0">Manage Roles</p>
            </div>
        </div>

        <!-- RIGHT HALF -->
        <div class="col-12 col-md-6">
            <form method="get">
                <div class="row g-2 justify-content-md-end">
                    <div class="col-auto">
                        <a href="roles.php" class="btn btn-outline-secondary">Back</a>
                    </div>
                    <div class="col-auto">
                        <a href="dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
                    </div>
                </div>
            </form>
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
                        <label class="form-label fw-semibold">Role Name *</label>
                        <input type="text"
                            name="name"
                            class="form-control"
                            placeholder="e.g. Teacher, Accountant"
                            required>
                    </div>

                    <!-- RIGHT : PERMISSIONS -->
                    <div class="col-md-8">

                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="fw-semibold me-2">Permissions</span>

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
                                            id="perm_<?= $key; ?>">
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
                        Create Role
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
            const count =
                document.querySelectorAll('.perm-checkbox:checked').length;

            document.getElementById('selectedPermCount').innerText =
                'Selected: ' + count;
        }

        function toggleAllPermissions() {
            const checkboxes =
                document.querySelectorAll('.perm-checkbox');

            const allChecked = [...checkboxes].every(cb => cb.checked);

            checkboxes.forEach(cb => cb.checked = !allChecked);
            updatePermissionCount();
        }

        // individual checkbox change
        document.querySelectorAll('.perm-checkbox').forEach(cb => {
            cb.addEventListener('change', updatePermissionCount);
        });

        // on load
        document.addEventListener('DOMContentLoaded', updatePermissionCount);
    </script>
</div>
<?php require_once "../includes/footer.php"; ?>