<?php
require_once "../security/auth.php";
require_once "../config/database.php";

$msg = "";

/* ------------------------------------------
   SINGLE ACTIVATE / DEACTIVATE
------------------------------------------ */
if (isset($_GET['toggle'])) {
    $conn->prepare("
        UPDATE staff
        SET is_active = IF(is_active=1,0,1)
        WHERE id=? AND is_deleted=0
    ")->execute([(int)$_GET['toggle']]);

    header("Location: staff_manage.php");
    exit;
}

/* ------------------------------------------
   SINGLE SOFT DELETE
------------------------------------------ */
if (isset($_GET['delete'])) {
    $conn->prepare("
        UPDATE staff SET is_deleted=1
        WHERE id=? 
    ")->execute([(int)$_GET['delete']]);

    $msg = "Staff deleted successfully.";
}

/* ------------------------------------------
   BULK ACTIONS
------------------------------------------ */
if (!empty($_POST['bulk_action']) && !empty($_POST['selected_ids'])) {

    $ids = array_map('intval', $_POST['selected_ids']);
    $in  = implode(',', array_fill(0, count($ids), '?'));

    if ($_POST['bulk_action'] === 'activate') {
        $conn->prepare("UPDATE staff SET is_active=1 WHERE id IN ($in)")
              ->execute($ids);
    }

    if ($_POST['bulk_action'] === 'deactivate') {
        $conn->prepare("UPDATE staff SET is_active=0 WHERE id IN ($in)")
              ->execute($ids);
    }

    if ($_POST['bulk_action'] === 'delete') {
        $conn->prepare("UPDATE staff SET is_deleted=1 WHERE id IN ($in)")
              ->execute($ids);
    }

    header("Location: staff_manage.php");
    exit;
}

/* ------------------------------------------
   SEARCH + SORT
------------------------------------------ */
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

$orderBy = "s.name ASC";

$sortMap = [
    'name_asc'  => "s.name ASC",
    'name_desc' => "s.name DESC",
    'active'    => "s.is_active DESC, s.name ASC",
    'inactive'  => "s.is_active ASC, s.name ASC"
];
if (isset($sortMap[$sort])) $orderBy = $sortMap[$sort];

$where = "WHERE s.is_deleted=0";
$params = [];

if ($search !== '') {
    $where .= " AND (s.name LIKE ? OR s.email LIKE ? OR s.mobile LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$stmt = $conn->prepare("
    SELECT s.*, r.name AS role_name
    FROM staff s
    JOIN roles r ON r.id=s.role_id
    $where
    ORDER BY $orderBy
");
$stmt->execute($params);
$staffs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Staff</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.search-highlight{color:#dc3545;font-weight:600;}
.row-selected{background:#e8f5ff!important;}
</style>
</head>
<body class="bg-light">

<?php include "../includes/topbar.php"; ?>

<div class="container-fluid p-4">

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Manage Staff</h3>
        <p class="text-muted">Admins, Teachers, Accountants</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2 justify-content-end">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                   class="form-control w-50"
                   placeholder="Search name / email / mobile">

            <select name="sort" class="form-select w-auto">
                <option value="">Sort</option>
                <option value="name_asc"  <?= $sort=='name_asc'?'selected':'' ?>>Name A–Z</option>
                <option value="name_desc" <?= $sort=='name_desc'?'selected':'' ?>>Name Z–A</option>
                <option value="active"    <?= $sort=='active'?'selected':'' ?>>Active First</option>
                <option value="inactive"  <?= $sort=='inactive'?'selected':'' ?>>Inactive First</option>
            </select>

            <button class="btn btn-outline-secondary">Go</button>
            <a href="staff_manage.php" class="btn btn-outline-danger">Clear</a>
        </form>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-success"><?= $msg ?></div>
<?php endif; ?>

<form method="post">
<div class="card shadow-sm">
<div class="card-body">

<div class="mb-3 d-flex gap-2 align-items-center">
    <select name="bulk_action" class="form-select w-auto" required>
        <option value="">Bulk Action</option>
        <option value="activate">Activate</option>
        <option value="deactivate">Deactivate</option>
        <option value="delete">Delete</option>
    </select>

    <button class="btn btn-primary">Apply</button>

    <span id="selectedCount" class="btn btn-outline-primary disabled">Selected: 0</span>

    <button type="button" class="btn btn-outline-secondary" onclick="selectAllToggle()">Select All</button>

    <a href="staff_add.php" class="btn btn-success ms-auto">+ Add Staff</a>
</div>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark">
<tr>
<th width="60">✔</th>
<th>#</th>
<th>Name</th>
<th>Role</th>
<th>Email</th>
<th>Mobile</th>
<th>Status</th>
<th>Created</th>
<th width="200">Action</th>
</tr>
</thead>
<tbody>

<?php if (!$staffs): ?>
<tr><td colspan="9" class="text-center text-muted">No staff found</td></tr>
<?php endif; ?>

<?php foreach ($staffs as $i=>$s): ?>
<tr data-active="<?= $s['is_active'] ?>">
<td>
<input type="checkbox" name="selected_ids[]" value="<?= $s['id'] ?>"
       onchange="highlightRow(this)">
</td>

<td><?= $i+1 ?></td>

<td>
<?= $search
? preg_replace("/(".preg_quote($search,'/').")/i",
  "<span class='search-highlight'>$1</span>",
  htmlspecialchars($s['name']))
: htmlspecialchars($s['name']); ?>
</td>

<td><span class="badge bg-secondary"><?= $s['role_name'] ?></span></td>

<td><?= htmlspecialchars($s['email']) ?></td>
<td><?= htmlspecialchars($s['mobile']) ?></td>

<td>
<?= $s['is_active']
? "<span class='badge bg-success'>Active</span>"
: "<span class='badge bg-danger'>Inactive</span>"; ?>
</td>

<td><?= date('d M Y', strtotime($s['created_at'])) ?></td>

<td>
<a href="staff_edit.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
<a href="?toggle=<?= $s['id'] ?>" class="btn btn-sm btn-warning">
<?= $s['is_active']?'Deactivate':'Activate' ?>
</a>
<a href="?delete=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger"
   onclick="return confirm('Soft delete staff?')">Delete</a>
</td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>

</div>
</div>
</form>

</div>

<script>
function updateSelectedCount(){
    document.getElementById('selectedCount').innerText =
        'Selected: ' + document.querySelectorAll('input[name="selected_ids[]"]:checked').length;
}
function highlightRow(cb){
    cb.closest('tr').classList.toggle('row-selected', cb.checked);
    updateSelectedCount();
}
function selectAllToggle(){
    const cbs = document.querySelectorAll('input[name="selected_ids[]"]');
    const all = [...cbs].every(cb=>cb.checked);
    cbs.forEach(cb=>{
        cb.checked=!all;
        cb.closest('tr').classList.toggle('row-selected', !all);
    });
    updateSelectedCount();
}
document.addEventListener('DOMContentLoaded', updateSelectedCount);
</script>

</body>
</html>
