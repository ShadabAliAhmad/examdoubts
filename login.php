<?php
require_once "config/db.php";
require_once "config/session.php";

// Already logged in → redirect only on GET request
if (isLoggedIn() && $_SERVER['REQUEST_METHOD'] !== 'POST') {

    if (empty($_SESSION['role_name'])) {
        $_SESSION['auth_error'] =
            "Your account has no valid role. Please contact administrator.";
    } else {
        redirectByRole();
    }
}

$error = "";

/**
 * -----------------------------------------
 * LOGIN SUBMIT
 * -----------------------------------------
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("
        SELECT s.*, r.name AS role_name, r.permissions
        FROM staff s
        LEFT JOIN roles r ON r.id = s.role_id
        WHERE s.email = ?
          AND s.is_active = 1
          AND s.is_deleted = 0
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {

        // ❌ ROLE NULL CHECK
        if (empty($user['role_name'])) {
            $error = "Your account has no role assigned. Please contact administrator.";
        } else {

            regenerate_session(); // security

            $_SESSION['user_id']       = $user['id'];
            $_SESSION['user_name']     = $user['name'];
            $_SESSION['role_name']     = $user['role_name'];
            $_SESSION['permissions']   = json_decode($user['permissions'], true);
            $_SESSION['is_active']     = $user['is_active'];
            $_SESSION['last_activity'] = time();

            redirectByRole(); // safe redirect
        }

    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ExamDoubts Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex align-items-center justify-content-center vh-100">

<div class="card shadow-sm" style="max-width:420px;width:100%;">

    <!-- HEADER -->
    <div class="card-header bg-success text-white text-center fw-bold fs-5">
        EXAMDOUBTS LOGIN
    </div>

    <!-- BODY -->
    <div class="card-body p-4">

        <!-- SESSION AUTH ERROR -->
        <?php if (!empty($_SESSION['auth_error'])): ?>
            <div class="alert alert-danger text-center mb-3">
                <?= htmlspecialchars($_SESSION['auth_error']) ?>
            </div>
            <?php unset($_SESSION['auth_error']); ?>
        <?php endif; ?>

        <!-- FORM ERROR -->
        <?php if ($error): ?>
            <div class="alert alert-danger text-center mb-3">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">

            <div class="mb-3">
                <label class="form-label fw-semibold text-muted">
                    Email Address
                </label>
                <input
                    type="email"
                    name="email"
                    class="form-control"
                    placeholder="Enter email"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold text-muted">
                    Password
                </label>
                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Enter password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-success w-100 fw-bold">
                Login
            </button>

        </form>

    </div>
</div>

</body>
</html>
