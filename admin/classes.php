<?php
// ==========================================
// ADMIN : MANAGE CLASSES
// SEARCH + SORT + BULK + SOFT DELETE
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
        UPDATE classes
        SET is_active = IF(is_active=1,0,1)
        WHERE id=? AND is_deleted=0
    ")->execute([(int)$_GET['toggle']]);

    header("Location: classes.php");
    exit;
}

/* ------------------------------------------
   SINGLE SOFT DELETE
------------------------------------------ */
if (isset($_GET['delete'])) {
    $conn->prepare("
        UPDATE classes SET is_deleted=1
        WHERE id=?
    ")->execute([(int)$_GET['delete']]);

    $msg = "Class deleted successfully.";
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
            UPDATE classes SET is_active=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'deactivate') {
        $conn->prepare("
            UPDATE classes SET is_active=0
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'delete') {
        $conn->prepare("
            UPDATE classes SET is_deleted=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    header("Location: classes.php");
    exit;
}

/* ------------------------------------------
   SEARCH + SORT
------------------------------------------ */
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

$sortMap = [
    'name_asc'  => "c.class_name ASC",
    'name_desc' => "c.class_name DESC",
    'active'    => "c.is_active DESC, c.class_name ASC",
    'inactive'  => "c.is_active ASC, c.class_name ASC"
];

$orderBy = $sortMap[$sort] ?? "c.class_name ASC";

$where  = "WHERE c.is_deleted=0";
$params = [];

if ($search !== '') {
    $where .= " AND c.class_name LIKE ?";
    $params[] = "%$search%";
}

/* ------------------------------------------
   FETCH CLASSES + SECTIONS (ACTIVE + INACTIVE)
------------------------------------------ */
$stmt = $conn->prepare("
    SELECT 
        c.id,
        c.class_name,
        c.is_active,
        GROUP_CONCAT(
            CONCAT(
                s.section_name,
                IF(s.is_active=0,'|inactive','')
            )
            ORDER BY s.section_name SEPARATOR ','
        ) AS sections
    FROM classes c
    LEFT JOIN sections s 
        ON s.class_id = c.id 
       AND s.is_deleted = 0
    $where
    GROUP BY c.id
    ORDER BY $orderBy
");
$stmt->execute($params);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once "../includes/header.php"; ?>

<style>
    .search-highlight {
        color: #dc3545;
        font-weight: 600;
    }

    .row-selected {
        background: #e8f5ff !important;
    }

    .badge-outline-success,
    .badge-outline-danger {
        font-size: .75rem;
        padding: .25rem .5rem;
        border-radius: .2rem;
        background: none;
    }

    .badge-outline-success {
        color: #198754;
        border: 1px solid #198754;
    }

    .badge-outline-danger {
        color: #dc3545;
        border: 1px solid #dc3545;
    }

    .section-badge {
        font-size: .75rem;
        padding: .25rem .5rem;
        border-radius: .25rem;
        border: 1px solid #dee2e6;
        margin-right: 4px;
    }

    .section-active {
        background: #f8f9fa;
        color: #212529;
    }

    .section-inactive {
        background: #e9ecef;
        color: #6c757d;
    }
</style>

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Manage Classes</h3>
        <p class="text-muted">Academic Classes</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2">
            <input type="text" name="search"
                value="<?= htmlspecialchars($search); ?>"
                class="form-control"
                placeholder="Search class name">

            <select name="sort" class="form-select w-auto">
                <option value="">Sort By</option>
                <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>Name A–Z</option>
                <option value="name_desc" <?= $sort == 'name_desc' ? 'selected' : '' ?>>Name Z–A</option>
                <option value="active" <?= $sort == 'active' ? 'selected' : '' ?>>Active First</option>
                <option value="inactive" <?= $sort == 'inactive' ? 'selected' : '' ?>>Inactive First</option>
            </select>

            <button class="btn btn-outline-secondary">Go</button>

            <?php if ($search || $sort): ?>
                <a href="classes.php" class="btn btn-outline-danger">Clear</a>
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

                <div class="ms-auto d-flex gap-2">
                    <a href="class_add.php" class="btn btn-success">+ Add Class</a>
                    <a href="section_add.php" class="btn btn-outline-primary">+ Add Section</a>
                </div>

            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th width="90">Checkbox</th>
                            <th>SN</th>
                            <th>Class Name</th>
                            <th>Sections</th>
                            <th>Status</th>
                            <th width="260">Action</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php if (!$classes): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">No classes found</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($classes as $i => $c): ?>
                            <tr data-active="<?= $c['is_active']; ?>">
                                <td>
                                    <input type="checkbox" name="selected_ids[]"
                                        value="<?= $c['id']; ?>"
                                        onchange="highlightRow(this)">
                                </td>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    <?= $search
                                        ? preg_replace(
                                            "/(" . preg_quote($search, '/') . ")/i",
                                            "<span class='search-highlight'>$1</span>",
                                            htmlspecialchars($c['class_name'])
                                        )
                                        : htmlspecialchars($c['class_name']); ?>
                                </td>

                                <td>
                                    <?php if ($c['sections']): ?>
                                        <?php foreach (explode(',', $c['sections']) as $sec): ?>
                                            <?php
                                            [$name, $status] = array_pad(explode('|', $sec), 2, 'active');
                                            ?>
                                            <span class="section-badge <?= $status === 'inactive' ? 'section-inactive' : 'section-active'; ?>">
                                                <?= htmlspecialchars($name); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">No sections</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= $c['is_active']
                                        ? "<span class='badge badge-outline-success'>Active</span>"
                                        : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
                                </td>

                                <td>
                                    <a href="class_edit.php?id=<?= $c['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <a href="?toggle=<?= $c['id']; ?>"
                                        class="btn btn-sm btn-<?= $c['is_active'] ? 'danger' : 'success'; ?>">
                                        <?= $c['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </a>
                                    <a href="?delete=<?= $c['id']; ?>"
                                        class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Soft delete class?')">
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
    function updateSelectedCount() {
        document.getElementById('selectedCount').innerText = 'Selected: ' + document.querySelectorAll('input[name="selected_ids[]"]:checked').length;
    }

    function highlightRow(cb) {
        cb.closest('tr').classList.toggle('row-selected', cb.checked);
        updateSelectedCount();
    }

    function selectAllToggle() {
        const cbs = document.querySelectorAll('input[name="selected_ids[]"]');
        const allSelected = [...cbs].every(cb => cb.checked);
        cbs.forEach(cb => {
            cb.checked = !allSelected;
            cb.closest('tr').classList.toggle('row-selected', !allSelected);
        });
        updateSelectedCount();
    }

    function selectByStatus(status) {
        const rows = document.querySelectorAll('tbody tr');
        let total = 0,
            selected = 0;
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
</script>

<?php require_once "../includes/footer.php"; ?>