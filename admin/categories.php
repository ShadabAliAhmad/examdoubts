<?php // categories.php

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
        UPDATE categories
        SET is_active = IF(is_active=1,0,1)
        WHERE id=? AND is_deleted=0
    ")->execute([(int)$_GET['toggle']]);

    header("Location: categories.php");
    exit;
}

/* ------------------------------------------
   SINGLE SOFT DELETE
------------------------------------------ */
if (isset($_GET['delete'])) {
    $conn->prepare("
        UPDATE categories SET is_deleted=1
        WHERE id=?
    ")->execute([(int)$_GET['delete']]);

    $msg = "Category deleted successfully.";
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
            UPDATE categories SET is_active=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'deactivate') {
        $conn->prepare("
            UPDATE categories SET is_active=0
            WHERE id IN ($in)
        ")->execute($ids);
    }

    if ($_POST['bulk_action'] === 'delete') {
        $conn->prepare("
            UPDATE categories SET is_deleted=1
            WHERE id IN ($in)
        ")->execute($ids);
    }

    header("Location: categories.php");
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
   PAGINATION SETUP
------------------------------------------ */
$limit  = max(1, setting_int('rows_per_page', 25));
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
    SELECT id, name, is_active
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

<div class="row mb-3">
    <div class="col-md-6">
        <h3>Manage Categories</h3>
        <p class="text-muted">Category master management</p>
    </div>

    <div class="col-md-6 text-end">
        <form method="get" class="d-flex gap-2">
            <input type="text" name="search"
                value="<?= htmlspecialchars($search); ?>"
                class="form-control"
                placeholder="Search category name">

            <select name="sort" class="form-select w-auto">
                <option value="">Sort By</option>
                <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>Name A–Z</option>
                <option value="name_desc" <?= $sort == 'name_desc' ? 'selected' : '' ?>>Name Z–A</option>
                <option value="active" <?= $sort == 'active' ? 'selected' : '' ?>>Active First</option>
                <option value="inactive" <?= $sort == 'inactive' ? 'selected' : '' ?>>Inactive First</option>
            </select>

            <button class="btn btn-outline-primary">Go</button>

            <?php if ($search || $sort): ?>
                <a href="categories.php" class="btn btn-outline-danger">Clear</a>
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
                    <a href="categories_trash.php" class="btn btn-danger">Trash</a>
                    <a href="category_add.php" class="btn btn-success">Add Category</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th width="90">Checkbox</th>
                            <th>SN</th>
                            <th>Category Name</th>
                            <th>Status</th>
                            <th width="275">Action</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php if (!$categories): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No category found</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($categories as $i => $c): ?>
                            <tr data-active="<?= $c['is_active']; ?>">
                                <td>
                                    <input type="checkbox" name="selected_ids[]"
                                        value="<?= $c['id']; ?>"
                                        onchange="highlightRow(this)">
                                </td>

                                <td><?= ($limit > 0 ? $offset : 0) + $i + 1 ?></td>

                                <td>
                                    <?= $search
                                        ? preg_replace(
                                            "/(" . preg_quote($search, '/') . ")/i",
                                            "<span class='search-highlight'>$1</span>",
                                            htmlspecialchars($c['name'])
                                        )
                                        : htmlspecialchars($c['name']); ?>
                                </td>

                                <td>
                                    <?= $c['is_active']
                                        ? "<span class='badge badge-outline-success'>Active</span>"
                                        : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
                                </td>

                                <td>
                                    <a href="category_edit.php?id=<?= $c['id']; ?>"
                                        class="btn btn-sm btn-outline-primary">Edit</a>

                                    <a href="?toggle=<?= $c['id']; ?>"
                                        class="btn btn-sm btn-outline-<?= $c['is_active'] ? 'warning' : 'success'; ?>">
                                        <?= $c['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </a>

                                    <a href="?delete=<?= $c['id']; ?>"
                                        class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Soft delete category?')">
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
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?= $p == $page ? 'active' : '' ?>">
                                    <a class="page-link"
                                        href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>">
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

<?php require_once "../includes/footer.php"; ?>