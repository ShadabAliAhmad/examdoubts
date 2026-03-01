<?php
require_once "../config/db.php";
require_once "../security/auth.php";
requireAdmin();

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) exit;

$like = "%$q%";

$stmt = $conn->prepare("
    SELECT *
    FROM guardians
    WHERE father_name LIKE ?
       OR father_mobile LIKE ?
       OR mother_name LIKE ?
       OR mother_mobile LIKE ?
       OR guardian_name LIKE ?
       OR guardian_mobile LIKE ?
    ORDER BY id DESC
    LIMIT 10
");
$stmt->execute([$like,$like,$like,$like,$like,$like]);

foreach ($stmt as $g) {
?>
<a href="javascript:void(0)"
   class="list-group-item list-group-item-action"
   onclick='selectGuardian(
       <?= $g["id"] ?>,
       <?= json_encode($g) ?>
   )'>
   <strong>Father:</strong> <?= $g['father_name'] ?> (<?= $g['father_mobile'] ?>)<br>
   <strong>Mother:</strong> <?= $g['mother_name'] ?> (<?= $g['mother_mobile'] ?>)<br>
   <strong>Guardian:</strong> <?= $g['guardian_name'] ?> (<?= $g['guardian_mobile'] ?>)<br>
   <small class="text-muted">
       F.Occ: <?= $g['father_occupation'] ?> |
       M.Occ: <?= $g['mother_occupation'] ?> |
       G.Occ: <?= $g['guardian_occupation'] ?>
   </small>
</a>
<?php } ?>
