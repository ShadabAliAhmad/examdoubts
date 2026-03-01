<?php
// ==========================================
// ADMIN : MANAGE SECTIONS
// SEARCH + FILTER + BULK + SOFT DELETE
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

requireAdmin();

$msg = "";

/* ------------------------------------------
   SINGLE TOGGLE (ACTIVATE / DEACTIVATE)
------------------------------------------ */
if (isset($_GET['toggle'])) {
    $conn->prepare("
        UPDATE sections
        SET is_active = IF(is_active=1,0,1)
        WHERE id=? AND is_deleted=0
    ")->execute([(int)$_GET['toggle']]);

    header("Location: sections.php");
    exit;
}

/* ------------------------------------------
   SINGLE SOFT DELETE
------------------------------------------ */
if (isset($_GET['delete'])) {
    $conn->prepare("
        UPDATE sections SET is_deleted=1
        WHERE id=?
    ")->execute([(int)$_GET['delete']]);

    $msg = "Section deleted successfully.";
}

/* ------------------------------------------
   BULK ACTIONS (CSRF)
------------------------------------------ */
if (!empty($_POST['bulk_action']) && !empty($_POST['selected_ids'])) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $ids = array_map('intval', $_POST['selected_ids']);
    $in  = implode(',', array_fill(0, count($ids), '?'));

    if ($_POST['bulk_action'] === 'activate') {
        $conn->prepare("
            UPDATE sections SET is_active=1 WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'deactivate') {
        $conn->prepare("
            UPDATE sections SET is_active=0 WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'delete') {
        $conn->prepare("
            UPDATE sections SET is_deleted=1 WHERE id IN ($in)
        ")->execute($ids);
    }

    header("Location: sections.php");
    exit;
}

/* ------------------------------------------
   SEARCH + FILTER
------------------------------------------ */
$search   = trim($_GET['search'] ?? '');
$class_id = (int)($_GET['class_id'] ?? 0);

$where  = "WHERE s.is_deleted=0";
$params = [];

if ($class_id > 0) {
    $where .= " AND s.class_id = ?";
    $params[] = $class_id;
}

if ($search !== '') {
    $where .= " AND (s.section_name LIKE ? OR c.class_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

/* ------------------------------------------
   FETCH SECTIONS
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT 
        s.id,
        s.section_name,
        s.is_active,
        c.class_name
    FROM sections s
    JOIN classes c ON c.id = s.class_id
    $where
    ORDER BY c.class_name ASC, s.section_name ASC
");
$stmt->execute($params);
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ------------------------------------------
   FETCH CLASSES (FILTER)
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT id, class_name
    FROM classes
    WHERE is_deleted=0
    ORDER BY class_name
");
$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once "../includes/header.php"; ?>

<style>
.search-highlight{color:#dc3545;font-weight:600;}
.row-selected{background:#e8f5ff!important;}

.badge-outline-warning,
.badge-outline-success,
.badge-outline-danger{
    font-size:.75rem;
    padding:.25rem .5rem;
    border-radius:.2rem;
    background:none;
}
.badge-outline-warning{color:#ffc107;border:1px solid #ffc107;}
.badge-outline-success{color:#198754;border:1px solid #198754;}
.badge-outline-danger{color:#dc3545;border:1px solid #dc3545;}

.section-badge{
    font-size:.75rem;
    padding:.25rem .5rem;
    border-radius:.25rem;
    background:#f8f9fa;
    border:1px solid #dee2e6;
    margin-right:4px;
}
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Manage Sections</h3>
        <p class="text-muted">Class-wise Sections</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2 justify-content-end">
            <input type="text"
                   name="search"
                   value="<?= htmlspecialchars($search); ?>"
                   class="form-control w-50"
                   placeholder="Search section / class">

            <select name="class_id" class="form-select w-auto">
                <option value="">All Classes</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id']; ?>"
                        <?= $class_id==$c['id']?'selected':'' ?>>
                        <?= htmlspecialchars($c['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button class="btn btn-outline-secondary">Go</button>

            <?php if ($search || $class_id): ?>
                <a href="sections.php" class="btn btn-outline-danger">
                    Clear
                </a>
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
            onclick="selectByStatus(1)">Select Active</button>

    <button type="button" class="btn btn-outline-danger"
            onclick="selectByStatus(0)">Select Inactive</button>

    <div class="ms-auto d-flex gap-2">
        <a href="sections_trash.php" class="btn btn-danger">Trash</a>
        <a href="section_add.php" class="btn btn-success">Add Section</a>

    </div>

</div>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark">
<tr>
    <th width="90">Checkbox</th>
    <th>SN</th>
    <th>Class</th>
    <th>Section</th>
    <th>Status</th>
    <th width="280">Action</th>
</tr>
</thead>
<tbody>

<?php if (!$sections): ?>
<tr>
<td colspan="6" class="text-center text-muted">
    No sections found
</td>
</tr>
<?php endif; ?>

<?php foreach ($sections as $i=>$s): ?>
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
     htmlspecialchars($s['class_name'])
   )
 : htmlspecialchars($s['class_name']); ?>
</td>
<td>
<?= $search
 ? preg_replace(
     "/(".preg_quote($search,'/').")/i",
     "<span class='search-highlight'>$1</span>",
     htmlspecialchars($s['section_name'])
   )
 : htmlspecialchars($s['section_name']); ?>
</td>

<td>
<?= $s['is_active']
 ? "<span class='badge badge-outline-success'>Active</span>"
 : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
</td>

<td>
<a href="section_edit.php?id=<?= $s['id']; ?>"
   class="btn btn-sm btn-outline-primary">
   Edit
</a>

<a href="?toggle=<?= $s['id']; ?>"
   class="btn btn-sm btn-<?= $s['is_active']?'danger':'success'; ?>">
<?= $s['is_active']?'Deactivate':'Activate'; ?>
</a>

<a href="?delete=<?= $s['id']; ?>"
   class="btn btn-sm btn-outline-danger"
   onclick="return confirm('Soft delete section?')">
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
