<?php
// ==========================================
// ADMIN DASHBOARD (DB SAFE - FINAL)
// ==========================================

require_once "../config/db.php";
require_once "../config/constants.php";
require_once "../security/auth.php";

// Admin-only protection
requireAdmin();

/* ------------------------------------------
   DASHBOARD COUNTS (DB MATCHED)
------------------------------------------ */

// Roles
$roleCount = $conn->query("
    SELECT COUNT(*) 
    FROM roles 
    WHERE is_deleted = 0
")->fetchColumn();

// Staff
$staffCount = $conn->query("
    SELECT COUNT(*) 
    FROM staff 
    WHERE is_deleted = 0
")->fetchColumn();

// Students
$studentCount = $conn->query("
    SELECT COUNT(*) 
    FROM students 
    WHERE is_deleted = 0
")->fetchColumn();

// Sections
$sectionCount = $conn->query("
    SELECT COUNT(*) 
    FROM sections 
    WHERE is_deleted = 0
")->fetchColumn();

// Classes
$classCount = $conn->query("
    SELECT COUNT(*) 
    FROM classes 
    WHERE is_deleted = 0
")->fetchColumn();

// Fee Structures
$feeMasterCount = $conn->query("
    SELECT COUNT(*) 
    FROM fee_masters
")->fetchColumn();

// Fee Collections
$feeCollectionCount = $conn->query("
    SELECT COUNT(*) 
    FROM fee_collections
")->fetchColumn();

// Books
$bookCount = $conn->query("
    SELECT COUNT(*) 
    FROM books 
    WHERE is_active = 1
")->fetchColumn();

// Header
require_once "../includes/header.php";
?>


<!-- PAGE CONTENT START -->
<div class="container-fluid px-4 py-4">

<!-- PAGE HEADING BOX -->
<div class="card border-secondary shadow-sm mb-4">
    <div class="card-body py-3">
        <h5 class="fw-bold mb-0">Admin Dashboard</h5>
    </div>
</div>

<!-- DASHBOARD CARDS : ROW 1 -->
<div class="row">

    <!-- ROLES -->
    <div class="col-md-3 mb-3">
        <div class="card border-warning shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Roles</h5>
                <h2 class="fw-bold text-warning mb-1">
                    <?= $roleCount ?>
                </h2>
                <p class="card-text">System Roles</p>
                <a href="roles.php" class="btn btn-outline-warning">
                    Manage Roles
                </a>
            </div>
        </div>
    </div>

    <!-- STAFF -->
    <div class="col-md-3 mb-3">
        <div class="card border-primary shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Staff</h5>
                <h2 class="fw-bold text-primary mb-1">
                    <?= $staffCount ?>
                </h2>
                <p class="card-text">Total Staff</p>
                <a href="staff.php" class="btn btn-primary">
                    Manage Staff
                </a>
            </div>
        </div>
    </div>

    <!-- STUDENTS -->
    <div class="col-md-3 mb-3">
        <div class="card border-success shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Students</h5>
                <h2 class="fw-bold text-success mb-1">
                    <?= $studentCount ?>
                </h2>
                <p class="card-text">Enrolled Students</p>
                <a href="students.php" class="btn btn-success">
                    Manage Students
                </a>
            </div>
        </div>
    </div>

    <!-- SECTIONS (NEW CARD) -->
    <div class="col-md-3 mb-3">
        <div class="card border-secondary shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Sections</h5>
                <h2 class="fw-bold text-secondary mb-1">
                    <?= $sectionCount ?>
                </h2>
                <p class="card-text">Total Sections</p>
                <a href="sections.php" class="btn btn-outline-secondary">
                    Manage Sections
                </a>
            </div>
        </div>
    </div>

</div>

<!-- DASHBOARD CARDS : ROW 2 -->
<div class="row">

    <!-- CLASSES -->
    <div class="col-md-3 mb-3">
        <div class="card border-info shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Classes</h5>
                <h2 class="fw-bold text-info mb-1">
                    <?= $classCount ?>
                </h2>
                <p class="card-text">Total Classes</p>
                <a href="classes.php" class="btn btn-info">
                    Manage Classes
                </a>
            </div>
        </div>
    </div>


    <!-- FEES -->
    <div class="col-md-3 mb-3">
        <div class="card border-danger shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Fees</h5>
                <h2 class="fw-bold text-danger mb-1">
                    <?= $feeMasterCount ?>
                </h2>
                <p class="card-text">Fee Structures</p>
                <a href="fees.php" class="btn btn-danger">
                    Manage Fees
                </a>
            </div>
        </div>
    </div>

    <!-- FEE COLLECTIONS -->
    <div class="col-md-3 mb-3">
        <div class="card border-secondary shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Collections</h5>
                <h2 class="fw-bold text-secondary mb-1">
                    <?= $feeCollectionCount ?>
                </h2>
                <p class="card-text">Fee Records</p>
                <a href="fee_collections.php" class="btn btn-outline-secondary">
                    View Collections
                </a>
            </div>
        </div>
    </div>

    <!-- LIBRARY -->
    <div class="col-md-3 mb-3">
        <div class="card border-dark shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Library</h5>
                <h2 class="fw-bold text-dark mb-1">
                    <?= $bookCount ?>
                </h2>
                <p class="card-text">Available Books</p>
                <a href="library.php" class="btn btn-dark">
                    Manage Library
                </a>
            </div>
        </div>
    </div>

</div>

<!-- DASHBOARD CARDS : ROW 2 -->
<div class="row">
    
    <!-- SETTINGS -->
    <div class="col-md-3 mb-3">
        <div class="card border-secondary shadow-sm h-100">
            <div class="card-body text-center">
                <h5 class="card-title">Settings</h5>
                <h2 class="fw-bold text-secondary mb-1">
                    ⚙
                </h2>
                <p class="card-text">System Configuration</p>
                <a href="settings.php" class="btn btn-outline-secondary">
                    Open Settings
                </a>
            </div>
        </div>
    </div>

</div>

<?php require_once "../includes/footer.php"; ?>