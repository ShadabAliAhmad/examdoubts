<?php
// ==========================================
// ADMIN : MANAGE ROLES (SEARCH + SORT + BULK)
// SUPER ADMIN LOCKED (BEST PRACTICE)
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

// Admin-only protection
requireAdmin();

$msg = "";

/* ------------------------------------------
   HELPER : BLOCK SUPER ADMIN
------------------------------------------ */
function blockSuperAdmin($roleId, $conn)
{
    $stmt = $conn->prepare("SELECT name FROM roles WHERE id=?");
    $stmt->execute([$roleId]);
    if ($stmt->fetchColumn() === 'Super Admin') {
        die('Action not allowed on system role');
    }
}

/* ------------------------------------------
   HELPER : FORMAT PERMISSION LABEL
------------------------------------------ */
function formatPermissionLabel(string $permission): string
{
    return ucwords(str_replace('_', ' ', $permission));
}

/* ------------------------------------------
   SINGLE TOGGLE
------------------------------------------ */
if (isset($_GET['toggle'])) {
    blockSuperAdmin((int)$_GET['toggle'], $conn);

    $conn->prepare("
        UPDATE roles
        SET is_active = IF(is_active=1,0,1)
        WHERE id=? AND is_deleted=0
    ")->execute([(int)$_GET['toggle']]);

    header("Location: roles.php");
    exit;
}

/* ------------------------------------------
   SINGLE SOFT DELETE
------------------------------------------ */
if (isset($_GET['delete'])) {
    blockSuperAdmin((int)$_GET['delete'], $conn);

    $conn->prepare("
        UPDATE roles SET is_deleted=1
        WHERE id=?
    ")->execute([(int)$_GET['delete']]);

    $msg = "Role deleted successfully.";
}

/* ------------------------------------------
   BULK ACTIONS
------------------------------------------ */
if (!empty($_POST['bulk_action']) && !empty($_POST['selected_ids'])) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $ids = array_map('intval', $_POST['selected_ids']);

    // Remove Super Admin from bulk
    $ids = array_filter($ids, function ($id) use ($conn) {
        $stmt = $conn->prepare("SELECT name FROM roles WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== 'Super Admin';
    });

    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));

        if ($_POST['bulk_action'] === 'activate') {
            $conn->prepare("
                UPDATE roles SET is_active=1 WHERE id IN ($in)
            ")->execute($ids);
        }

        if ($_POST['bulk_action'] === 'deactivate') {
            $conn->prepare("
                UPDATE roles SET is_active=0 WHERE id IN ($in)
            ")->execute($ids);
        }

        if ($_POST['bulk_action'] === 'delete') {
            $conn->prepare("
                UPDATE roles SET is_deleted=1 WHERE id IN ($in)
            ")->execute($ids);
        }
    }

    header("Location: roles.php");
    exit;
}

/* ------------------------------------------
   SEARCH + SORT
------------------------------------------ */
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

$sortMap = [
    'name_asc'  => "r.name ASC",
    'name_desc' => "r.name DESC",
    'active'    => "r.is_active DESC, r.name ASC",
    'inactive'  => "r.is_active ASC, r.name ASC"
];

$orderBy = $sortMap[$sort] ?? "r.name ASC";

$where  = "WHERE r.is_deleted=0";
$params = [];

if ($search !== '') {
    $where .= " AND r.name LIKE ? ";
    $params[] = "%$search%";
}

$stmt = $conn->prepare("
    SELECT r.*
    FROM roles r
    $where
    ORDER BY $orderBy
");
$stmt->execute($params);
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../includes/header.php";
?>



<!-- PAGE CONTENT START -->
<div class="container-fluid px-4 py-4">

    <div class="row g-3 align-items-center mb-4">

        <!-- LEFT HALF -->
        <div class="col-12 col-md-6 mb-2 mb-md-0">
            <div class="border rounded px-3 d-flex align-items-center"
                style="height: 38px; background: #fff;">
                <p class=" mb-0">Manage Roles</p>
            </div>
        </div>
        <!-- RIGHT HALF -->
        <div class="col-12 col-md-6">
            <form method="get">
                <div class="row g-2 justify-content-md-end d-flex gap-2 flex-wrap justify-content-center">

                    <div class="col-12 col-sm">
                        <input type="text" name="search"
                            value="<?= htmlspecialchars($search); ?>"
                            class="form-control"
                            placeholder="Search role name">
                    </div>

                    <div class="col-auto">
                        <select name="sort" class="form-select">
                            <option value="">Sort By</option>
                            <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>Name A–Z</option>
                            <option value="name_desc" <?= $sort == 'name_desc' ? 'selected' : '' ?>>Name Z–A</option>
                            <option value="active" <?= $sort == 'active' ? 'selected' : '' ?>>Active First</option>
                            <option value="inactive" <?= $sort == 'inactive' ? 'selected' : '' ?>>Inactive First</option>
                        </select>
                    </div>

                    <div class="col-auto">
                        <button class="btn btn-outline-secondary">Go</button>
                    </div>

                    <?php if ($search || $sort): ?>
                        <div class="col-auto">
                            <a href="roles.php" class="btn btn-outline-danger">Clear</a>
                        </div>
                    <?php endif; ?>

                    <div class="col-auto">
                        <a href="dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
                    </div>

                </div>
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

                <div class="table-responsive">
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

                        <a href="role_add.php" class="btn btn-success ms-auto">Create Role</a>
                    </div>

                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th width="90">Checkbox</th>
                                <th>SN</th>
                                <th>Role Name</th>
                                <th>Permissions</th>
                                <th>Status</th>
                                <th width="260">Action</th>
                            </tr>
                        </thead>
                        <tbody>

                            <?php if (!$roles): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No roles found</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($roles as $i => $r):
                                $isSuper = ($r['name'] === 'Super Admin');
                            ?>
                                <tr data-active="<?= $r['is_active']; ?>">
                                    <td>
                                        <?php if (!$isSuper): ?>
                                            <input type="checkbox" name="selected_ids[]"
                                                value="<?= $r['id']; ?>"
                                                onchange="highlightRow(this)">
                                        <?php endif; ?>
                                    </td>

                                    <td><?= $i + 1 ?></td>

                                    <td class="fw-semibold">
                                        <?= $search
                                            ? preg_replace(
                                                "/(" . preg_quote($search, '/') . ")/i",
                                                "<span class='search-highlight'>$1</span>",
                                                htmlspecialchars($r['name'])
                                            )
                                            : htmlspecialchars($r['name']); ?>
                                    </td>

                                    <td>
                                        <?php
                                        $perms = json_decode($r['permissions'], true);
                                        if ($perms) {
                                            foreach ($perms as $p) {
                                                $label = formatPermissionLabel($p);
                                                echo "<span class='badge badge-outline-primary me-1'>$label</span>";
                                            }
                                        } else {
                                            echo "<span class='text-muted'>-</span>";
                                        }
                                        ?>
                                    </td>

                                    <td>
                                        <?php if ($isSuper): ?>
                                            <span class="badge badge-outline-success">System Role</span>
                                        <?php else: ?>
                                            <?= $r['is_active']
                                                ? "<span class='badge badge-outline-success'>Active</span>"
                                                : "<span class='badge badge-outline-danger'>Inactive</span>"; ?>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($isSuper): ?>
                                            <button class="btn btn-sm btn-outline-secondary" disabled>Locked</button>
                                        <?php else: ?>
                                            <a href="role_edit.php?id=<?= $r['id']; ?>"
                                                class="btn btn-sm btn-outline-primary">Edit</a>

                                            <a href="?toggle=<?= $r['id']; ?>"
                                                class="btn btn-sm btn-outline-<?= $r['is_active'] ? 'primary' : 'success'; ?>">
                                                <?= $r['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                            </a>

                                            <a href="?delete=<?= $r['id']; ?>"
                                                class="btn btn-sm btn-outline-danger"
                                                onclick="return confirm('Soft delete role?')">
                                                Delete
                                            </a>
                                        <?php endif; ?>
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

<?php require_once "../includes/footer.php"; ?>