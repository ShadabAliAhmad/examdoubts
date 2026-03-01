<?php
// ==========================================
// ADMIN : MANAGE STAFF (SEARCH + SORT + BULK)
// NEW DB STRUCTURE (roles + is_deleted)
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

// Admin-only protection
requireAdmin();

$msg = "";

/* ------------------------------------------
   SINGLE TOGGLE (ACTIVATE / DEACTIVATE)
------------------------------------------ */
if (isset($_GET['toggle'])) {
    $conn->prepare("
        UPDATE staff
        SET is_active = IF(is_active=1,0,1)
        WHERE id=? AND is_deleted=0
    ")->execute([(int)$_GET['toggle']]);

    header("Location: staff.php");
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
   BULK ACTIONS (CSRF PROTECTED)
------------------------------------------ */
if (!empty($_POST['bulk_action']) && !empty($_POST['selected_ids'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !validate_csrf_token($_POST['csrf_token'])
    ) {
        die('Invalid CSRF token');
    }

    $ids = array_map('intval', $_POST['selected_ids']);
    $in  = implode(',', array_fill(0, count($ids), '?'));

    if ($_POST['bulk_action'] === 'activate') {
        $conn->prepare("
            UPDATE staff SET is_active=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'deactivate') {
        $conn->prepare("
            UPDATE staff SET is_active=0
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'delete') {
        $conn->prepare("
            UPDATE staff SET is_deleted=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    header("Location: staff.php");
    exit;
}

/* ------------------------------------------
   SEARCH + SORT
------------------------------------------ */
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

$sortMap = [
    'name_asc'  => "s.name ASC",
    'name_desc' => "s.name DESC",
    'active'    => "s.is_active DESC, s.name ASC",
    'inactive'  => "s.is_active ASC, s.name ASC"
];

$orderBy = $sortMap[$sort] ?? "s.name ASC";

$where  = "WHERE s.is_deleted=0";
$params = [];

if ($search !== '') {
    $where .= "
        AND (
            s.name   LIKE ?
         OR s.email  LIKE ?
         OR s.mobile LIKE ?
         OR r.name   LIKE ?
        )
    ";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
}

$stmt = $conn->prepare("
    SELECT s.id, s.name, s.email, s.mobile, s.dob,
           s.is_active, s.created_at,
           r.name AS role
    FROM staff s
    JOIN roles r ON r.id = s.role_id
    $where
    ORDER BY $orderBy
");
$stmt->execute($params);
$staffs = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        <h3>Manage Staff</h3>
        <p class="text-muted">Admins, Teachers, Accountants</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2">
            <input type="text" name="search"
                   value="<?= htmlspecialchars($search); ?>"
                   class="form-control"
                   placeholder="Search name / email / mobile / role">

            <select name="sort" class="form-select w-auto">
                <option value="">Sort By</option>
                <option value="name_asc"  <?= $sort=='name_asc'?'selected':'' ?>>Name A–Z</option>
                <option value="name_desc" <?= $sort=='name_desc'?'selected':'' ?>>Name Z–A</option>
                <option value="active"    <?= $sort=='active'?'selected':'' ?>>Active First</option>
                <option value="inactive"  <?= $sort=='inactive'?'selected':'' ?>>Inactive First</option>
            </select>

            <button class="btn btn-outline-secondary">Go</button>

            <?php if ($search || $sort): ?>
                <a href="staff.php" class="btn btn-outline-danger">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-warning"><?= $msg; ?></div>
<?php endif; ?>

<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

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

    <span id="selectedCount" class="btn btn-outline-primary disabled">
        Selected: 0
    </span>

    <button type="button" class="btn btn-outline-secondary"
            onclick="selectAllToggle()">Select All</button>

    <button type="button" class="btn btn-outline-success"
            onclick="selectByStatus(1)">Select All Active</button>

    <button type="button" class="btn btn-outline-danger"
            onclick="selectByStatus(0)">Select All Inactive</button>

    <a href="staff_add.php" class="btn btn-success ms-auto">
        + Add Staff
    </a>
</div>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark">
<tr>
    <th width="90">Checkbox</th>
    <th>SN</th>
    <th>Name</th>
    <th>Role</th>
    <th>Email</th>
    <th>Mobile</th>
    <th>DOB</th>
    <th>Status</th>
    <th width="275">Action</th>
</tr>
</thead>
<tbody>

<?php if (!$staffs): ?>
<tr>
<td colspan="10" class="text-center text-muted">No staff found</td>
</tr>
<?php endif; ?>

<?php foreach ($staffs as $i=>$s): ?>
<tr data-active="<?= $s['is_active']; ?>">
<td>
<input type="checkbox" name="selected_ids[]"
       value="<?= $s['id']; ?>"
       onchange="highlightRow(this)">
</td>

<td><?= $i+1 ?></td>

<td>
<?= $search
 ? preg_replace(
     "/(".preg_quote($search,'/').")/i",
     "<span class='search-highlight'>$1</span>",
     htmlspecialchars($s['name'] ?? '')
   )
 : htmlspecialchars($s['name'] ?? ''); ?>
</td>

<td>
<span class="badge badge-outline-warning">
<?= htmlspecialchars($s['role'] ?? '') ?>
</span>
</td>

<td>
<?= $search
 ? preg_replace(
     "/(".preg_quote($search,'/').")/i",
     "<span class='search-highlight'>$1</span>",
     htmlspecialchars($s['email'] ?? '')
   )
 : htmlspecialchars($s['email'] ?? ''); ?>
</td>

<td>
<?= $search
 ? preg_replace(
     "/(".preg_quote($search,'/').")/i",
     "<span class='search-highlight'>$1</span>",
     htmlspecialchars($s['mobile'] ?? '')
   )
 : htmlspecialchars($s['mobile'] ?? ''); ?>
</td>

<td><?= $s['dob'] ?: '-' ?></td>

<td>
<?= $s['is_active']
 ? "<span class='badge badge-outline-success'>Active</span>"
 : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
</td>

<td>
<a href="staff_view.php?id=<?= $s['id']; ?>"
   class="btn btn-sm btn-outline-info">View</a>

<a href="staff_edit.php?id=<?= $s['id']; ?>"
   class="btn btn-sm btn-outline-primary">Edit</a>

<a href="?toggle=<?= $s['id']; ?>"
   class="btn btn-sm btn-<?= $s['is_active']?'danger':'success'; ?>">
<?= $s['is_active']?'Deactivate':'Activate'; ?>
</a>

<a href="?delete=<?= $s['id']; ?>"
   class="btn btn-sm btn-outline-danger"
   onclick="return confirm('Soft delete staff?')">
Delete
</a>
</td>

</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>

</div>
</div>
</form>

<script>
function updateSelectedCount(){
    document.getElementById('selectedCount').innerText =
        'Selected: ' +
        document.querySelectorAll('input[name="selected_ids[]"]:checked').length;
}

function highlightRow(cb){
    cb.closest('tr').classList.toggle('row-selected', cb.checked);
    updateSelectedCount();
}

function selectAllToggle(){
    const cbs = document.querySelectorAll('input[name="selected_ids[]"]');
    const allSelected = [...cbs].every(cb=>cb.checked);
    cbs.forEach(cb=>{
        cb.checked = !allSelected;
        cb.closest('tr').classList.toggle('row-selected', !allSelected);
    });
    updateSelectedCount();
}

function selectByStatus(status){
    const rows = document.querySelectorAll('tbody tr');
    let total = 0, selected = 0;

    rows.forEach(row=>{
        const cb = row.querySelector('input[type="checkbox"]');
        if(!cb) return;
        if(row.dataset.active==status){
            total++;
            if(cb.checked) selected++;
        }
    });

    const shouldSelect = selected !== total;

    rows.forEach(row=>{
        const cb = row.querySelector('input[type="checkbox"]');
        if(!cb) return;
        if(row.dataset.active==status){
            cb.checked = shouldSelect;
            row.classList.toggle('row-selected', shouldSelect);
        }
    });

    updateSelectedCount();
}

document.addEventListener('DOMContentLoaded', updateSelectedCount);
</script>

<?php require_once "../includes/footer.php"; ?>
