<?php
// ==========================================
// ADMIN : DELETED CATEGORIES (TRASH)
// SEARCH + SORT + RESTORE + PERMANENT DELETE
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";
require_once "../config/settings.php";

requireAdmin();

$msg = "";

/* ------------------------------------------
   SINGLE RESTORE
------------------------------------------ */
if (isset($_GET['restore'])) {
    $conn->prepare("
        UPDATE categories SET is_deleted=0
        WHERE id=?
    ")->execute([(int)$_GET['restore']]);

    $msg = "Category restored successfully.";
}

/* ------------------------------------------
   SINGLE PERMANENT DELETE
------------------------------------------ */
if (isset($_GET['force_delete'])) {
    $conn->prepare("
        DELETE FROM categories
        WHERE id=?
    ")->execute([(int)$_GET['force_delete']]);

    $msg = "Category permanently deleted.";
}

/* ------------------------------------------
   BULK ACTIONS
------------------------------------------ */
if (!empty($_POST['bulk_action']) && !empty($_POST['selected_ids'])) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF token");
    }

    $ids = array_map('intval', $_POST['selected_ids']);
    $in  = implode(',', array_fill(0, count($ids), '?'));

    if ($_POST['bulk_action'] === 'restore') {
        $conn->prepare("
            UPDATE categories SET is_deleted=0
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'delete_permanent') {
        $conn->prepare("
            DELETE FROM categories
            WHERE id IN ($in)
        ")->execute($ids);
    }

    header("Location: categories_trash.php");
    exit;
}

/* ------------------------------------------
   SEARCH + SORT
------------------------------------------ */
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

$sortMap = [
    'name_asc'  => 'name ASC',
    'name_desc' => 'name DESC',
    'latest'    => 'created_at DESC',
    'oldest'    => 'created_at ASC'
];

$orderBy = $sortMap[$sort] ?? 'name ASC';

$where  = "WHERE is_deleted=1";
$params = [];

if ($search !== '') {
    $where .= " AND name LIKE ?";
    $params[] = "%$search%";
}

/* ------------------------------------------
   PAGINATION SETUP
------------------------------------------ */
$limit  = ROWS_PER_PAGE; // 0 = unlimited
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

/* ------------------------------------------
   TOTAL COUNT
------------------------------------------ */
$countStmt = $conn->prepare("
    SELECT COUNT(*)
    FROM categories
    $where
");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$totalPages = ($limit > 0) ? ceil($totalRows / $limit) : 1;

/* ------------------------------------------
   FETCH DATA
------------------------------------------ */
$sql = "
    SELECT id, name, created_at
    FROM categories
    $where
    ORDER BY $orderBy
";

if ($limit > 0) {
    $sql .= " LIMIT $limit OFFSET $offset";
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once "../includes/header.php"; ?>

<style>
.search-highlight{color:#dc3545;font-weight:600;}
.row-selected{background:#fff3cd!important;}
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Deleted Categories</h3>
        <p class="text-muted">Trash → restore or permanently delete</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2">
            <input type="text"
                   name="search"
                   value="<?= htmlspecialchars($search); ?>"
                   class="form-control"
                   placeholder="Search category name">

            <select name="sort" class="form-select w-auto">
                <option value="">Sort By</option>
                <option value="name_asc"  <?= $sort=='name_asc'?'selected':'' ?>>Name A–Z</option>
                <option value="name_desc" <?= $sort=='name_desc'?'selected':'' ?>>Name Z–A</option>
                <option value="latest"    <?= $sort=='latest'?'selected':'' ?>>Latest</option>
                <option value="oldest"    <?= $sort=='oldest'?'selected':'' ?>>Oldest</option>
            </select>

            <button class="btn btn-outline-primary">Go</button>

            <?php if ($search || $sort): ?>
                <a href="categories_trash.php"
                   class="btn btn-outline-danger">
                   Clear
                </a>
            <?php endif; ?>

            <a href="categories.php" class="btn btn-outline-secondary">
                Back
            </a>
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
        <option value="restore">Restore</option>
        <option value="delete_permanent">Permanent Delete</option>
    </select>

    <button class="btn btn-outline-primary">Apply</button>

    <span id="selectedCount"
          class="btn btn-outline-primary disabled">
        Selected: 0
    </span>

    <button type="button"
            class="btn btn-outline-secondary"
            onclick="selectAllToggle()">
        Select All
    </button>
</div>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark">
<tr>
    <th width="90">Checkbox</th>
    <th>SN</th>
    <th>Category Name</th>
    <th width="300">Action</th>
</tr>
</thead>
<tbody>

<?php if (!$categories): ?>
<tr>
<td colspan="4" class="text-center text-muted">
    No deleted category found
</td>
</tr>
<?php endif; ?>

<?php foreach ($categories as $i=>$c): ?>
<tr>
<td>
<input type="checkbox"
       name="selected_ids[]"
       value="<?= $c['id']; ?>"
       onchange="highlightRow(this)">
</td>

<td><?= ($limit>0 ? $offset : 0) + $i + 1 ?></td>

<td>
<?= $search
 ? preg_replace(
     "/(".preg_quote($search,'/').")/i",
     "<span class='search-highlight'>$1</span>",
     htmlspecialchars($c['name'])
   )
 : htmlspecialchars($c['name']); ?>
</td>

<td>
<a href="?restore=<?= $c['id']; ?>"
   class="btn btn-sm btn-outline-success"
   onclick="return confirm('Restore this category?')">
Restore
</a>

<a href="?force_delete=<?= $c['id']; ?>"
   class="btn btn-sm btn-outline-danger"
   onclick="return confirm('Permanent delete? This cannot be undone.')">
Permanent Delete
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
    const allSelected = [...cbs].every(cb => cb.checked);

    cbs.forEach(cb=>{
        cb.checked = !allSelected;
        cb.closest('tr')
          .classList.toggle('row-selected', !allSelected);
    });

    updateSelectedCount();
}

document.addEventListener('DOMContentLoaded', updateSelectedCount);
</script>

<?php require_once "../includes/footer.php"; ?>
