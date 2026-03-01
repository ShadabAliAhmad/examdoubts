<?php

require_once __DIR__ . '/../config/constants.php';

$code    = $code    ?? 403;
$title   = $title   ?? 'Access Denied';
$message = $message ?? 'You do not have permission to access this page.';
$buttons = $buttons ?? [
    ['text' => 'Login', 'link' => 'login.php', 'class' => 'btn-success']
];

http_response_code($code);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($title) ?></title>
<link href="<?= BASE_URL ?>assets/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">

<div class="row w-100 justify-content-center">
    <div class="col-md-6 col-lg-5">

        <div class="alert alert-danger">
            <div class="card-body text-center p-4">

                <h4 class="fw-bold text-danger mb-3">
                    <?= htmlspecialchars(strtoupper($title)) ?>
                </h4>

                <p class="text-muted mb-4">
                    <?= htmlspecialchars($message) ?>
                </p>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <?php foreach ($buttons as $btn): ?>
                        <a
                            href="<?= BASE_URL . ltrim($btn['link'], '/') ?>"
                            class="btn <?= htmlspecialchars($btn['class']) ?>"
                        >
                            <?= htmlspecialchars($btn['text']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

            </div>
        </div>

    </div>
</div>

</body>
</html>
