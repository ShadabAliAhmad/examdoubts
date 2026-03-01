<?php
// ==========================================
// ADMIN : MANAGE STUDENTS (SEARCH + SORT + BULK)
// STUDENTS + STUDENT_SESSIONS (CURRENT YEAR)
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

// Admin-only protection
requireAdmin();

$msg = "";

/* ------------------------------------------
   GET CURRENT ACADEMIC YEAR
------------------------------------------ */
$year = $conn->query("
    SELECT id FROM academic_years
    WHERE is_active=1 AND is_deleted=0
    LIMIT 1
")->fetchColumn();

if (!$year) {
    die("No active academic year found.");
}

/* ------------------------------------------
   SINGLE TOGGLE (ACTIVATE / DEACTIVATE)
------------------------------------------ */
if (isset($_GET['toggle'])) {
    $conn->prepare("
        UPDATE students
        SET is_active = IF(is_active=1,0,1)
        WHERE id=? AND is_deleted=0
    ")->execute([(int)$_GET['toggle']]);

    header("Location: students.php");
    exit;
}

/* ------------------------------------------
   SINGLE SOFT DELETE
------------------------------------------ */
if (isset($_GET['delete'])) {
    $conn->prepare("
        UPDATE students SET is_deleted=1
        WHERE id=?
    ")->execute([(int)$_GET['delete']]);

    $msg = "Student deleted successfully.";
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
            UPDATE students SET is_active=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'deactivate') {
        $conn->prepare("
            UPDATE students SET is_active=0
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'delete') {
        $conn->prepare("
            UPDATE students SET is_deleted=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    header("Location: students.php");
    exit;
}

/* ------------------------------------------
   SEARCH + SORT
------------------------------------------ */
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

$sortMap = [
    'name_asc'  => "st.name ASC",
    'name_desc' => "st.name DESC",
    'active'    => "st.is_active DESC, st.name ASC",
    'inactive'  => "st.is_active ASC, st.name ASC"
];

$orderBy = $sortMap[$sort] ?? "st.name ASC";

$where = "
    WHERE st.is_deleted=0
    AND ss.academic_year_id=?
";
$params = [$year];

if ($search !== '') {
    $where .= "
        AND (
            st.name LIKE ?
            OR st.admission_no LIKE ?
            OR st.father_name LIKE ?
            OR c.class_name LIKE ?
            OR se.section_name LIKE ?
        )
    ";
    array_push(
        $params,
        "%$search%", "%$search%", "%$search%",
        "%$search%", "%$search%"
    );
}

/* ------------------------------------------
   FETCH STUDENTS
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT
        st.id,
        st.name,
        st.admission_no,
        st.father_name,
        st.is_active,
        c.class_name,
        se.section_name,
        ss.roll_no
    FROM students st
    JOIN student_sessions ss ON ss.student_id = st.id
    JOIN classes c ON c.id = ss.class_id
    JOIN sections se ON se.id = ss.section_id
    $where
    ORDER BY $orderBy
");

$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        <h3>Manage Students</h3>
        <p class="text-muted">Current Academic Year</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2">
            <input type="text" name="search"
                   value="<?= htmlspecialchars($search); ?>"
                   class="form-control"
                   placeholder="Search name / admission / father / class">

            <select name="sort" class="form-select w-auto">
                <option value="">Sort By</option>
                <option value="name_asc" <?= $sort=='name_asc'?'selected':'' ?>>Name A–Z</option>
                <option value="name_desc" <?= $sort=='name_desc'?'selected':'' ?>>Name Z–A</option>
                <option value="active" <?= $sort=='active'?'selected':'' ?>>Active First</option>
                <option value="inactive" <?= $sort=='inactive'?'selected':'' ?>>Inactive First</option>
            </select>

            <button class="btn btn-outline-secondary">Go</button>

            <?php if ($search || $sort): ?>
                <a href="students.php" class="btn btn-outline-danger">Clear</a>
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

    <a href="student_add.php" class="btn btn-success ms-auto">
        + Add Student
    </a>
</div>

<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark">
<tr>
    <th width="90">Checkbox</th>
    <th>SN</th>
    <th>Admission No</th>
    <th>Name</th>
    <th>Father</th>
    <th>Class</th>
    <th>Roll</th>
    <th>Status</th>
    <th width="275">Action</th>
</tr>
</thead>
<tbody>

<?php if (!$students): ?>
<tr>
<td colspan="9" class="text-center text-muted">No students found</td>
</tr>
<?php endif; ?>

<?php foreach ($students as $i=>$s): ?>
<tr data-active="<?= $s['is_active']; ?>">
<td>
<input type="checkbox" name="selected_ids[]"
       value="<?= $s['id']; ?>"
       onchange="highlightRow(this)">
</td>

<td><?= $i+1 ?></td>

<td><?= htmlspecialchars($s['admission_no']); ?></td>

<td>
<?= $search
 ? preg_replace("/(".preg_quote($search,'/').")/i",
   "<span class='search-highlight'>$1</span>",
   htmlspecialchars($s['name']))
 : htmlspecialchars($s['name']); ?>
</td>

<td><?= htmlspecialchars($s['father_name'] ?: '-'); ?></td>

<td><?= $s['class_name'].' - '.$s['section_name']; ?></td>

<td><?= $s['roll_no'] ?: '-'; ?></td>

<td>
<?= $s['is_active']
 ? "<span class='badge badge-outline-success'>Active</span>"
 : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
</td>

<td>
<a href="student_view.php?id=<?= $s['id']; ?>"
   class="btn btn-sm btn-outline-info">View</a>

<a href="student_edit.php?id=<?= $s['id']; ?>"
   class="btn btn-sm btn-outline-primary">Edit</a>

<a href="?toggle=<?= $s['id']; ?>"
   class="btn btn-sm btn-<?= $s['is_active']?'danger':'success'; ?>">
<?= $s['is_active']?'Deactivate':'Activate'; ?>
</a>

<a href="?delete=<?= $s['id']; ?>"
   class="btn btn-sm btn-outline-danger"
   onclick="return confirm('Soft delete student?')">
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
    const all = [...cbs].every(cb=>cb.checked);
    cbs.forEach(cb=>{
        cb.checked = !all;
        cb.closest('tr').classList.toggle('row-selected', !all);
    });
    updateSelectedCount();
}
function selectByStatus(status){
    document.querySelectorAll('tbody tr').forEach(row=>{
        const cb = row.querySelector('input[type="checkbox"]');
        if(row.dataset.active==status){
            cb.checked = true;
            row.classList.add('row-selected');
        }
    });
    updateSelectedCount();
}
</script>

<?php require_once "../includes/footer.php"; ?>
