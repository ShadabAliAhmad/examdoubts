<?php
// ==========================================
// COMMON HEADER (BLACK ERP HEADER)
// ==========================================

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../security/auth.php';



$userName = $_SESSION['staff_name']
    ?? $_SESSION['user_name']
    ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?php echo SITE_NAME; ?></title>

    <!-- Bootstrap CSS -->
    <link href="<?php echo BASE_URL; ?>assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/custom.css" rel="stylesheet">
</head>

<body class="bg-light">

    <div class="page-wrapper">
        <!-- TOP NAVBAR -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
            <div class="container-fluid">

                <!-- SITE NAME -->
                <a class="navbar-brand fw-semibold" href="<?php echo BASE_URL; ?>">
                    <?php echo SITE_SHORT_NAME; ?>
                </a>

                <!-- RIGHT SIDE -->
                <div class="d-flex align-items-center gap-3">

                    <?php if ($userName): ?>
                        <span class="text-light small">
                            Logged in as <strong><?= htmlspecialchars($userName); ?></strong>
                        </span>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['staff_id']) || isset($_SESSION['user_id'])): ?>
                        <a href="<?php echo BASE_URL; ?>logout.php"
                            class="btn btn-sm btn-danger fw-semibold">
                            Logout
                        </a>
                    <?php endif; ?>

                </div>

            </div>
        </nav>