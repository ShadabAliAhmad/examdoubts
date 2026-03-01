<?php
// ==========================================
// AJAX : LOAD SECTIONS BY CLASS
// ==========================================

require_once "../config/db.php";
require_once "../security/auth.php";

requireAdmin();

$class_id = (int)($_GET['class_id'] ?? 0);

if (!$class_id) {
    echo '<option value="">Select Section</option>';
    exit;
}

$stmt = $conn->prepare("
    SELECT id, section_name
    FROM sections
    WHERE class_id = ?
      AND is_active = 1
      AND is_deleted = 0
    ORDER BY section_name
");
$stmt->execute([$class_id]);
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo '<option value="">Select Section</option>';
foreach ($sections as $s) {
    echo '<option value="'.$s['id'].'">'.$s['section_name'].'</option>';
}
