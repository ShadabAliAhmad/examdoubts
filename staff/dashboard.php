<?php
require_once "../security/auth.php";
require_once "../security/role_check.php";
require_once "../config/db.php";

/*
 Allowed roles examples:
 Teacher, Accountant, Librarian, etc.
 Permission-based access already ready
*/

// Basic stats for staff dashboard
$today = date('Y-m-d');

// Student count (current active students)
$studentCount = $conn->query("
    SELECT COUNT(*) 
    FROM student_sessions ss
    JOIN students s ON s.id = ss.student_id
    WHERE ss.is_active = 1 AND s.is_deleted = 0
")->fetchColumn();

// Today's attendance count
$attendanceCount = $conn->prepare("
    SELECT COUNT(*) FROM student_attendance
    WHERE attendance_date = ?
");
$attendanceCount->execute([$today]);
$attendanceCount = $attendanceCount->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php include "../includes/sidebar_staff.php"; ?>

<div class="container-fluid p-4">
    <h3>Welcome, <?= $_SESSION['user_name']; ?></h3>
    <p class="text-muted"><?= $_SESSION['role_name']; ?></p>

    <div class="row mt-4">

        <div class="col-md-4">
            <div class="card shadow-sm text-center p-3">
                <h6>Total Active Students</h6>
                <h2><?= $studentCount ?></h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm text-center p-3">
                <h6>Today's Attendance</h6>
                <h2><?= $attendanceCount ?></h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm text-center p-3">
                <h6>Your Role</h6>
                <h5><?= $_SESSION['role_name'] ?></h5>
            </div>
        </div>

    </div>
</div>

</body>
</html>
