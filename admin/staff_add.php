<?php
require_once "../security/auth.php";
require_once "../config/db.php";

$roles = $conn->query("SELECT id,name FROM roles WHERE is_active=1")->fetchAll();

$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $role_id = $_POST['role_id'];
    $staff_code = $_POST['staff_code'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("
        INSERT INTO staff (
            role_id, staff_code, name, email, password,
            is_active, is_deleted, created_by
        ) VALUES (?, ?, ?, ?, ?, 1, 0, ?)
    ");

    if ($stmt->execute([
        $role_id, $staff_code, $name, $email, $password, $_SESSION['user_id']
    ])) {
        $success = "Staff added successfully";
    } else {
        $error = "Failed to add staff";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-4">
    <h4>Add Staff</h4>

    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label>Role</label>
            <select name="role_id" class="form-control" required>
                <option value="">Select Role</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= $r['name'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Staff Code</label>
            <input type="text" name="staff_code" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Full Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control">
        </div>

        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <button class="btn btn-primary">Create Staff</button>
    </form>
</div>

</body>
</html>
