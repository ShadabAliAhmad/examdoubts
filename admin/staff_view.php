<?php
// ==========================================
// ADMIN : VIEW STAFF DETAILS
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";

/* ------------------------------------------
   VALIDATE STAFF ID
------------------------------------------ */
$staff_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($staff_id <= 0) {
    header("Location: staff.php");
    exit;
}

/* ------------------------------------------
   FETCH STAFF DETAILS
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT s.*, r.name AS role_name
    FROM staff s
    LEFT JOIN roles r ON r.id = s.role_id
    WHERE s.id = ? AND s.is_deleted = 0
");
$stmt->execute([$staff_id]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$staff) {
    header("Location: staff.php");
    exit;
}

$photoPath = "../uploads/staff_photo/";
$photoUrl  = (!empty($staff['photo']) && file_exists($photoPath . $staff['photo']))
    ? $photoPath . $staff['photo']
    : "../assets/img/default-user.png"; // optional default
?>

<?php require_once "../includes/header.php"; ?>

<style>
.search-highlight{color:#dc3545;font-weight:600;}
.row-selected{background:#e8f5ff!important;}

.badge-outline-primary,
.badge-outline-warning,
.badge-outline-success,
.badge-outline-danger{
    font-size:.75rem;
    padding:.25rem .5rem;
    border-radius:.2rem;
    background:none;
}
.badge-outline-primary{color:#0d6efd;border:1px solid #0d6efd;}
.badge-outline-warning{color:#ffc107;border:1px solid #ffc107;}
.badge-outline-success{color:#198754;border:1px solid #198754;}
.badge-outline-danger{color:#dc3545;border:1px solid #dc3545;}
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Staff Details</h3>
        <p class="text-muted">Complete profile information</p>
    </div>
    <div class="col-md-6 text-end">
        <a href="staff.php" class="btn btn-outline-secondary">
            ← Back to Staff List
        </a>
    </div>
</div>

<div class="card shadow-sm">
<div class="card-body">

<div class="row">
    <!-- PHOTO -->
    <div class="col-md-4 text-center">
        <img src="<?= htmlspecialchars($photoUrl); ?>"
             class="img-thumbnail mb-3"
             style="max-width:200px;">
        <h5 class="mb-0"><?= htmlspecialchars($staff['name']); ?></h5>
        <small class="text-muted"><?= htmlspecialchars($staff['role_name'] ?? '-'); ?></small>
    </div>

    <!-- DETAILS -->
    <div class="col-md-8">
        <table class="table table-bordered table-sm">
            <tr>
                <th width="35%">Staff Code</th>
                <td><?= htmlspecialchars($staff['staff_code']); ?></td>
            </tr>
            <tr>
                <th>Email</th>
                <td><?= htmlspecialchars($staff['email'] ?? '-'); ?></td>
            </tr>
            <tr>
                <th>Mobile</th>
                <td><?= htmlspecialchars($staff['mobile'] ?? '-'); ?></td>
            </tr>
            <tr>
                <th>Date of Birth</th>
                <td><?= $staff['dob'] ? date('d M Y', strtotime($staff['dob'])) : '-'; ?></td>
            </tr>
            <tr>
                <th>Gender</th>
                <td><?= htmlspecialchars($staff['gender'] ?? '-'); ?></td>
            </tr>
            <tr>
                <th>Father Name</th>
                <td><?= htmlspecialchars($staff['father_name'] ?? '-'); ?></td>
            </tr>
            <tr>
                <th>Mother Name</th>
                <td><?= htmlspecialchars($staff['mother_name'] ?? '-'); ?></td>
            </tr>
            <tr>
                <th>Qualification</th>
                <td><?= htmlspecialchars($staff['qualification'] ?? '-'); ?></td>
            </tr>
            <tr>
                <th>Experience</th>
                <td><?= $staff['experience_years'] !== null ? $staff['experience_years'].' Years' : '-'; ?></td>
            </tr>
            <tr>
                <th>Joining Date</th>
                <td><?= $staff['joining_date'] ? date('d M Y', strtotime($staff['joining_date'])) : '-'; ?></td>
            </tr>
            <tr>
                <th>Govt ID</th>
                <td>
                    <?= htmlspecialchars($staff['govt_id_type'] ?? '-'); ?>
                    <?= $staff['govt_id_number'] ? ' - '.htmlspecialchars($staff['govt_id_number']) : ''; ?>
                </td>
            </tr>
            <tr>
                <th>Address</th>
                <td><?= nl2br(htmlspecialchars($staff['address'] ?? '-')); ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td>
                    <?= $staff['is_active']
                        ? "<span class='badge badge-outline-success'>Active</span>"
                        : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
                </td>
            </tr>
            <tr>
                <th>Created At</th>
                <td><?= date('d M Y, h:i A', strtotime($staff['created_at'])); ?></td>
            </tr>
        </table>
    </div>
</div>

</div>
</div>

<?php require_once "../includes/footer.php"; ?>
