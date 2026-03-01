<?php
require_once "config/db.php";

/* ==========================================
   FETCH SUPER ADMIN (PUBLIC READ-ONLY)
========================================== */
$stmt = $conn->prepare("
    SELECT 
        s.name,
        s.staff_code,
        s.email,
        s.mobile,
        s.photo,
        s.created_at,
        r.name AS role_name
    FROM staff s
    JOIN roles r ON r.id = s.role_id
    WHERE r.name = 'Super Admin'
      AND s.is_deleted = 0
    LIMIT 1
");
$stmt->execute();
$admin = $stmt->fetch();

/* ==========================================
   MASKING FUNCTIONS
========================================== */
function maskEmail($email)
{
    if (!$email || !str_contains($email, '@')) return '-';
    [$user, $domain] = explode('@', $email);
    return '***' . substr($user, -5) . '@' . $domain;
}

function maskMobile($mobile)
{
    if (!$mobile || strlen($mobile) < 5) return '-';
    return str_repeat('*', strlen($mobile) - 5) . substr($mobile, -5);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Administrator</title>
<link href="assets/css/bootstrap.min.css" rel="stylesheet">

<style>
    .admin-photo-box{
        width:120px;
        height:140px;
        border:2px solid #dee2e6;
        border-radius:6px;
        overflow:hidden;
        margin:0 auto 15px;
        background:#fff;
    }
    .admin-photo-box img{
        width:100%;
        height:100%;
        object-fit:cover;
        display:block;
    }
</style>

</head>

<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">

<div class="card shadow-sm" style="max-width:520px;width:100%;">

    <div class="card-header bg-success text-white text-center fs-5 fw-bold">SYSTEM ADMINISTRATOR</div>

    <div class="card-body text-center">

        <?php if (!$admin): ?>

            <div class="alert alert-danger">
                No administrator account found.
            </div>

            <a href="signup.php" class="btn btn-danger">Signup</a>

        <?php else: ?>

            <!-- ADMIN PHOTO (RECTANGLE) -->
            <div class="admin-photo-box">
                <img
                    src="<?= $admin['photo'] ? htmlspecialchars($admin['photo']) : 'assets/images/user-placeholder.png' ?>"
                    alt="Admin Photo"
                >
            </div>

            <!-- NAME & ROLE -->
            <h5 class="fw-bold mb-1">
                <?= htmlspecialchars($admin['name']) ?>
            </h5>
            <div class="text-muted mb-3">
                <?= htmlspecialchars($admin['role_name']) ?>
            </div>

            <!-- DETAILS -->
            <table class="table table-sm text-start">
                <tr>
                    <th width="40%">Staff Code</th>
                    <td><?= htmlspecialchars($admin['staff_code']) ?></td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td><?= maskEmail($admin['email']) ?></td>
                </tr>
                <tr>
                    <th>Mobile</th>
                    <td><?= maskMobile($admin['mobile']) ?></td>
                </tr>
                <tr>
                    <th>Created On</th>
                    <td><?= date('d M Y, h:i A', strtotime($admin['created_at'])) ?></td>
                </tr>
            </table>

            <a href="login.php" class="btn btn-success">
                Go to Login
            </a>

        <?php endif; ?>

    </div>
</div>

</body>
</html>
