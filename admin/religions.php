<?php
// ==========================================
// ADMIN : MANAGE RELIGIONS (SEARCH + SORT + BULK)
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";
require_once "../config/settings.php";

requireAdmin();

$msg = "";

/* ------------------------------------------
   SINGLE TOGGLE (ACTIVATE / DEACTIVATE)
------------------------------------------ */
if (isset($_GET['toggle'])) {
    $conn->prepare("
        UPDATE religions
        SET is_active = IF(is_active=1,0,1)
        WHERE id=? AND is_deleted=0
    ")->execute([(int)$_GET['toggle']]);

    header("Location: religions.php");
    exit;
}

/* ------------------------------------------
   SINGLE SOFT DELETE
------------------------------------------ */
if (isset($_GET['delete'])) {
    $conn->prepare("
        UPDATE religions SET is_deleted=1
        WHERE id=?
    ")->execute([(int)$_GET['delete']]);

    $msg = "Religion deleted successfully.";
}

/* ------------------------------------------
   BULK ACTIONS
------------------------------------------ */
if (!empty($_POST['bulk_action']) && !empty($_POST['selected_ids'])) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $ids = array_map('intval', $_POST['selected_ids']);
    $in  = implode(',', array_fill(0, count($ids), '?'));

    if ($_POST['bulk_action'] === 'activate') {
        $conn->prepare("
            UPDATE religions SET is_active=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'deactivate') {
        $conn->prepare("
            UPDATE religions SET is_active=0
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'delete') {
        $conn->prepare("
            UPDATE religions SET is_deleted=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    header("Location: religions.php");
    exit;
}

/* ------------------------------------------
   SEARCH + SORT
------------------------------------------ */
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

$sortMap = [
    'name_asc'  => "name ASC",
    'name_desc' => "name DESC",
    'active'    => "is_active DESC, name ASC",
    'inactive'  => "is_active ASC, name ASC"
];

$orderBy = $sortMap[$sort] ?? "name ASC";

$where  = "WHERE is_deleted=0";
$params = [];

if ($search !== '') {
    $where .= " AND name LIKE ?";
    $params[] = "%$search%";
}

/* ------------------------------------------
   PAGINATION SETUP (FIXED)
------------------------------------------ */
$limit  = max(1, setting_int('rows_per_page', 25));
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;


/* ------------------------------------------
   TOTAL COUNT
------------------------------------------ */
$countStmt = $conn->prepare("
    SELECT COUNT(*)
    FROM religions
    $where
");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$totalPages = ($limit > 0) ? ceil($totalRows / $limit) : 1;

/* ------------------------------------------
   FETCH DATA
------------------------------------------ */
$sql = "
    SELECT id, name, is_active
    FROM religions
    $where
    ORDER BY $orderBy
";

if ($limit > 0) {
    $sql .= " LIMIT $limit OFFSET $offset";
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$religions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once "../includes/header.php"; ?>

<style>
.search-highlight{color:#dc3545;font-weight:600;}
.row-selected{background:#e8f5ff!important;}
.badge-outline-success,
.badge-outline-danger{
    font-size:.75rem;
    padding:.25rem .5rem;
    border-radius:.2rem;
    background:none;
}
.badge-outline-success{color:#198754;border:1px solid #198754;}
.badge-outline-danger{color:#dc3545;border:1px solid #dc3545;}
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Manage Religions</h3>
        <p class="text-muted">Religion master management</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2">
            <input type="text" name="search"
                   value="<?= htmlspecialchars($search); ?>"
                   class="form-control"
                   placeholder="Search religion name">

            <select name="sort" class="form-select w-auto">
                <option value="">Sort By</option>
                <option value="name_asc"  <?= $sort=='name_asc'?'selected':'' ?>>Name A–Z</option>
                <option value="name_desc" <?= $sort=='name_desc'?'selected':'' ?>>Name Z–A</option>
                <option value="active"    <?= $sort=='active'?'selected':'' ?>>Active First</option>
                <option value="inactive"  <?= $sort=='inactive'?'selected':'' ?>>Inactive First</option>
            </select>

            <button class="btn btn-outline-primary">Go</button>

            <?php if ($search || $sort): ?>
                <a href="religions.php" class="btn btn-outline-danger">Clear</a>
            <?php endif; ?>

            <a href="dashboard.php" class="btn btn-outline-secondary">Back</a>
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

    <button class="btn btn-outline-primary">Apply</button>

    <span id="selectedCount" class="btn btn-outline-primary disabled">
        Selected: 0
    </span>

    <button type="button" class="btn btn-outline-secondary"
            onclick="selectAllToggle()">Select All</button>

    <button type="button" class="btn btn-outline-success"
            onclick="selectByStatus(1)">Select All Active</button>

    <button type="button" class="btn btn-outline-danger"
            onclick="selectByStatus(0)">Select All Inactive</button>

    <div class="ms-auto d-flex gap-2">
        <a href="religions_trash.php" class="btn btn-danger">Trash</a>
        <a href="religion_add.php" class="btn btn-success">Add Religion</a>
    </div>
</div>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark">
<tr>
    <th width="90">Checkbox</th>
    <th>SN</th>
    <th>Religion Name</th>
    <th>Status</th>
    <th width="275">Action</th>
</tr>
</thead>
<tbody>

<?php if (!$religions): ?>
<tr>
<td colspan="5" class="text-center text-muted">No religion found</td>
</tr>
<?php endif; ?>

<?php foreach ($religions as $i=>$r): ?>
<tr data-active="<?= $r['is_active']; ?>">
<td>
<input type="checkbox" name="selected_ids[]"
       value="<?= $r['id']; ?>"
       onchange="highlightRow(this)">
</td>

<td><?= ($limit>0 ? $offset : 0) + $i + 1 ?></td>

<td>
<?= $search
 ? preg_replace(
     "/(".preg_quote($search,'/').")/i",
     "<span class='search-highlight'>$1</span>",
     htmlspecialchars($r['name'])
   )
 : htmlspecialchars($r['name']); ?>
</td>

<td>
<?= $r['is_active']
 ? "<span class='badge badge-outline-success'>Active</span>"
 : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
</td>

<td>
<a href="religion_edit.php?id=<?= $r['id']; ?>"
   class="btn btn-sm btn-outline-primary">Edit</a>

<a href="?toggle=<?= $r['id']; ?>"
   class="btn btn-sm btn-outline-<?= $r['is_active']?'warning':'success'; ?>">
<?= $r['is_active']?'Deactivate':'Activate'; ?>
</a>

<a href="?delete=<?= $r['id']; ?>"
   class="btn btn-sm btn-outline-danger"
   onclick="return confirm('Soft delete religion?')">
Delete
</a>
</td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

<?php if ($limit > 0 && $totalPages > 1): ?>
<nav class="mt-3">
<ul class="pagination justify-content-end">
<?php for ($p=1; $p<=$totalPages; $p++): ?>
<li class="page-item <?= $p==$page?'active':'' ?>">
<a class="page-link"
   href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>">
<?= $p ?>
</a>
</li>
<?php endfor; ?>
</ul>
</nav>
<?php endif; ?>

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
        if(row.dataset.active == status){
            total++;
            if(cb.checked) selected++;
        }
    });
    const shouldSelect = selected !== total;
    rows.forEach(row=>{
        const cb = row.querySelector('input[type="checkbox"]');
        if(!cb) return;
        if(row.dataset.active == status){
            cb.checked = shouldSelect;
            row.classList.toggle('row-selected', shouldSelect);
        }
    });
    updateSelectedCount();
}
document.addEventListener('DOMContentLoaded', updateSelectedCount);
</script>

<?php require_once "../includes/footer.php"; ?>
