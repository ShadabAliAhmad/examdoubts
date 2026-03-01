<?php //academic_years.php

require_once __DIR__ . '/../security/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';

requireAdmin();

$msg = "";

/* ------------------------------------------
   SINGLE ACTIVATE / DEACTIVATE
------------------------------------------ */
if (isset($_GET['toggle'])) {

    $id = (int)$_GET['toggle'];

    $stmt = $conn->prepare("
        SELECT is_active FROM academic_years
        WHERE id=? AND is_deleted=0
    ");
    $stmt->execute([$id]);
    $current = $stmt->fetchColumn();

    if ($current === false) {
        header("Location: academic_years.php");
        exit;
    }

    if ($current == 1) {
        // deactivate
        $conn->prepare("
            UPDATE academic_years SET is_active=0
            WHERE id=?
        ")->execute([$id]);
    } else {
        // activate only one
        $conn->exec("UPDATE academic_years SET is_active=0");

        $conn->prepare("
            UPDATE academic_years SET is_active=1
            WHERE id=?
        ")->execute([$id]);
    }

    header("Location: academic_years.php");
    exit;
}

/* ------------------------------------------
   SINGLE DELETE
------------------------------------------ */
if (isset($_GET['delete'])) {
    $conn->prepare("
        UPDATE academic_years
        SET is_deleted=1, is_active=0
        WHERE id=?
    ")->execute([(int)$_GET['delete']]);

    $msg = "Academic year deleted successfully.";
}

/* ------------------------------------------
   BULK DELETE ONLY
------------------------------------------ */
if (
    ($_POST['bulk_action'] ?? '') === 'delete'
    && !empty($_POST['selected_ids'])
) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $ids = array_map('intval', $_POST['selected_ids']);
    $in  = implode(',', array_fill(0, count($ids), '?'));

    $conn->prepare("
        UPDATE academic_years
        SET is_deleted=1, is_active=0
        WHERE id IN ($in)
    ")->execute($ids);

    header("Location: academic_years.php");
    exit;
}

/* ------------------------------------------
   SEARCH + SORT
------------------------------------------ */
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

$sortMap = [
    'title_asc'  => "title ASC",
    'title_desc' => "title DESC",
    'active'     => "is_active DESC, start_date DESC",
    'inactive'   => "is_active ASC, start_date DESC"
];

$orderBy = $sortMap[$sort] ?? "start_date DESC";

$where  = "WHERE is_deleted=0";
$params = [];

if ($search !== '') {
    $where .= "
        AND (
            title LIKE ?
            OR start_date LIKE ?
            OR end_date LIKE ?
        )
    ";
    $params = ["%$search%", "%$search%", "%$search%"];
}

/* ------------------------------------------
   FETCH DATA
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT *
    FROM academic_years
    $where
    ORDER BY $orderBy
");
$stmt->execute($params);
$years = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once "../includes/header.php"; ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Manage Academic Years</h3>
        <p class="text-muted">Only one academic year can be active</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2">
            <input type="text" name="search"
                   value="<?= htmlspecialchars($search); ?>"
                   class="form-control"
                   placeholder="Search title / date">

            <select name="sort" class="form-select w-auto">
                <option value="">Sort By</option>
                <option value="title_asc" <?= $sort=='title_asc'?'selected':'' ?>>Title A–Z</option>
                <option value="title_desc" <?= $sort=='title_desc'?'selected':'' ?>>Title Z–A</option>
                <option value="active" <?= $sort=='active'?'selected':'' ?>>Active First</option>
                <option value="inactive" <?= $sort=='inactive'?'selected':'' ?>>Inactive First</option>
            </select>

            <button class="btn btn-outline-secondary">Go</button>

            <?php if ($search || $sort): ?>
                <a href="academic_years.php" class="btn btn-outline-danger">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-warning"><?= $msg ?></div>
<?php endif; ?>

<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

<div class="card shadow-sm">
<div class="card-body">

<div class="mb-3 d-flex gap-2 align-items-center flex-wrap">
    <select name="bulk_action" class="form-select w-auto" required>
        <option value="">Bulk Action</option>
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

    <a href="academic_year_add.php" class="btn btn-success ms-auto">Add Academic Year</a>
</div>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark">
<tr>
    <th width="90">Checkbox</th>
    <th>SN</th>
    <th>Title</th>
    <th>Duration</th>
    <th>Status</th>
    <th width="280">Action</th>
</tr>
</thead>
<tbody>

<?php if (!$years): ?>
<tr>
<td colspan="6" class="text-center text-muted">No academic year found</td>
</tr>
<?php endif; ?>

<?php foreach ($years as $i=>$y): ?>
<tr data-active="<?= $y['is_active']; ?>">
<td>
<input type="checkbox" name="selected_ids[]"
       value="<?= $y['id']; ?>"
       onchange="highlightRow(this)">
</td>

<td><?= $i+1 ?></td>
<td><?= htmlspecialchars($y['title']) ?></td>
<td>From <?= date('d-m-Y', strtotime($y['start_date'])) ?> to <?= date('d-m-Y', strtotime($y['end_date'])) ?></td>

<td>
<?= $y['is_active']
 ? "<span class='badge badge-outline-success'>Active</span>"
 : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
</td>

<td>
<a href="academic_year_edit.php?id=<?= $y['id']; ?>"
   class="btn btn-sm btn-outline-primary">Edit</a>

<a href="?toggle=<?= $y['id']; ?>"
   class="btn btn-sm btn-outline-<?= $y['is_active']?'warning':'success'; ?>">
<?= $y['is_active'] ? 'Deactivate' : 'Activate'; ?>
</a>

<a href="?delete=<?= $y['id']; ?>"
   class="btn btn-sm btn-outline-danger"
   onclick="return confirm('Delete academic year?')">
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

<!-- <script>
function updateSelectedCount(){
    document.getElementById('selectedCount').innerText =
        'Selected: ' +
        document.querySelectorAll('input[name="selected_ids[]"]:checked').length;
}

function highlightRow(cb){
    cb.closest('tr').classList.toggle('row-selected', cb.checked);
    updateSelectedCount();
}

/* EXACT STAFF.PHP SELECT ALL TOGGLE */
function selectAllToggle(){
    const cbs = document.querySelectorAll('input[name="selected_ids[]"]');
    const allSelected = [...cbs].every(cb => cb.checked);

    cbs.forEach(cb => {
        cb.checked = !allSelected;
        cb.closest('tr').classList.toggle('row-selected', !allSelected);
    });

    updateSelectedCount();
}

/* EXACT STAFF.PHP SELECT BY STATUS (TOGGLE SAFE) */
function selectByStatus(status){
    const rows = document.querySelectorAll('tbody tr');
    let total = 0, selected = 0;

    rows.forEach(row => {
        const cb = row.querySelector('input[type="checkbox"]');
        if (!cb) return;

        if (row.dataset.active == status) {
            total++;
            if (cb.checked) selected++;
        }
    });

    const shouldSelect = selected !== total;

    rows.forEach(row => {
        const cb = row.querySelector('input[type="checkbox"]');
        if (!cb) return;

        if (row.dataset.active == status) {
            cb.checked = shouldSelect;
            row.classList.toggle('row-selected', shouldSelect);
        }
    });

    updateSelectedCount();
}

document.addEventListener('DOMContentLoaded', updateSelectedCount);
</script> -->


<?php require_once "../includes/footer.php"; ?>
