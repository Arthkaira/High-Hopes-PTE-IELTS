<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcJmProjectRoot = realpath(dirname(__DIR__, 3));
if ($vcJmProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcJmSessionBootstrap = $vcJmProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcJmSessionBootstrap)) {
    require_once $vcJmSessionBootstrap;
}

require_once $vcJmProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

function vcJmCategoryTable(): string
{
    return vc_db_table('jmCat');
}

function vcJmCurrentPath(): string
{
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $path = parse_url($requestUri, PHP_URL_PATH);

    if (is_string($path) && $path !== '') {
        return $path;
    }

    $script = (string) ($_SERVER['PHP_SELF'] ?? 'ccjm.php');
    return $script !== '' ? $script : 'ccjm.php';
}

function vcJmUrl(array $params = array()): string
{
    $path = vcJmCurrentPath();

    if ($params === array()) {
        return $path;
    }

    return $path . '?' . http_build_query($params);
}

function vcJmColumnMap(PDO $pdo, string $table): array
{
    $statement = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $columns = array();

    foreach ($statement->fetchAll() as $column) {
        $field = (string) ($column['Field'] ?? '');
        if ($field !== '') {
            $columns[$field] = $column;
        }
    }

    return $columns;
}

function vcJmPickColumn(array $columns, array $candidates): string
{
    foreach ($candidates as $candidate) {
        if (isset($columns[$candidate])) {
            return $candidate;
        }
    }

    return '';
}

function vcJmEnsureColumn(PDO $pdo, string $table, array $columns, string $field, string $definition): array
{
    if (!isset($columns[$field])) {
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$field}` {$definition}");
        $columns = vcJmColumnMap($pdo, $table);
    }

    return $columns;
}

function vcJmResolveIdColumn(array $columns): string
{
    if (isset($columns['id'])) {
        return 'id';
    }

    foreach ($columns as $field => $meta) {
        if (strcasecmp((string) ($meta['Key'] ?? ''), 'PRI') === 0) {
            return (string) $field;
        }
    }

    foreach ($columns as $field => $meta) {
        if (stripos((string) ($meta['Extra'] ?? ''), 'auto_increment') !== false) {
            return (string) $field;
        }
    }

    $fields = array_keys($columns);
    return isset($fields[0]) ? (string) $fields[0] : '';
}

function vcJmEnsureCategorySchema(): array
{
    $pdo = vc_db();
    $table = vcJmCategoryTable();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `category_name` VARCHAR(191) NOT NULL,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_{$table}_category_name` (`category_name`),
            KEY `idx_{$table}_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $columns = vcJmColumnMap($pdo, $table);
    $idColumn = vcJmResolveIdColumn($columns);

    if ($idColumn === '') {
        throw new RuntimeException('Category table primary key could not be resolved.', 500);
    }

    $nameColumn = vcJmPickColumn($columns, array('category_name', 'cat_name', 'name', 'title', 'category'));
    if ($nameColumn === '') {
        $columns = vcJmEnsureColumn($pdo, $table, $columns, 'category_name', "VARCHAR(191) NOT NULL DEFAULT ''");
        $nameColumn = 'category_name';
    }

    $statusColumn = vcJmPickColumn($columns, array('status', 'is_active', 'active', 'publish_status', 'state'));
    if ($statusColumn === '') {
        $columns = vcJmEnsureColumn($pdo, $table, $columns, 'status', "TINYINT(1) NOT NULL DEFAULT 1");
        $statusColumn = 'status';
    }

    $createdColumn = vcJmPickColumn($columns, array('created_at', 'created_date', 'created_on', 'date', 'added_on', 'created', 'fill_date', 'upload_date'));
    if ($createdColumn === '') {
        $columns = vcJmEnsureColumn($pdo, $table, $columns, 'created_at', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
        $createdColumn = 'created_at';
    }

    $updatedColumn = vcJmPickColumn($columns, array('updated_at', 'updated_date', 'updated_on', 'modified_at', 'modified_date', 'last_updated', 'last_update'));
    if ($updatedColumn === '') {
        $columns = vcJmEnsureColumn($pdo, $table, $columns, 'updated_at', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        $updatedColumn = 'updated_at';
    }

    return array(
        'table' => $table,
        'columns' => $columns,
        'id' => $idColumn,
        'name' => $nameColumn,
        'status' => $statusColumn,
        'created' => $createdColumn,
        'updated' => $updatedColumn,
    );
}

function vcJmNormaliseCategoryName(string $value): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, 191);
    }

    return substr($value, 0, 191);
}

function vcJmStatusToInt($value): int
{
    if (is_numeric($value)) {
        return ((int) $value) > 0 ? 1 : 0;
    }

    $value = strtolower(trim((string) $value));
    return in_array($value, array('1', 'active', 'enabled', 'published', 'live', 'yes', 'on'), true) ? 1 : 0;
}

function vcJmStatusStorageValue(int $status, array $schema)
{
    $column = $schema['columns'][$schema['status']] ?? array();
    $type = strtolower((string) ($column['Type'] ?? ''));

    if (strpos($type, 'int') !== false || strpos($type, 'bit') !== false || strpos($type, 'decimal') !== false) {
        return $status;
    }

    if (preg_match('/enum\((.+)\)/', $type, $matches) === 1) {
        $allowed = array_map(
            static function (string $item): string {
                return trim($item, " '\"");
            },
            explode(',', (string) $matches[1])
        );

        $preferred = $status === 1
            ? array('1', 'active', 'enabled', 'published', 'live', 'yes')
            : array('0', 'inactive', 'disabled', 'draft', 'hidden', 'no');

        foreach ($preferred as $candidate) {
            foreach ($allowed as $option) {
                if (strcasecmp($candidate, $option) === 0) {
                    return $option;
                }
            }
        }

        return $allowed[0] ?? ($status === 1 ? 'active' : 'inactive');
    }

    if (strpos($type, 'char') !== false || strpos($type, 'text') !== false) {
        return $status === 1 ? 'active' : 'inactive';
    }

    return $status;
}

function vcJmNow(): string
{
    return date('Y-m-d H:i:s');
}

function vcJmFetchCategories(array $schema): array
{
    $table = $schema['table'];
    $orderColumn = $schema['updated'] !== '' ? $schema['updated'] : $schema['created'];

    $statement = vc_db()->query(
        "SELECT
            `{$schema['id']}` AS `row_id`,
            `{$schema['name']}` AS `category_name`,
            `{$schema['status']}` AS `status_value`,
            `{$schema['created']}` AS `created_at`,
            `{$schema['updated']}` AS `updated_at`
         FROM `{$table}`
         ORDER BY `{$orderColumn}` DESC, `{$schema['id']}` DESC"
    );

    $rows = array();
    foreach ($statement->fetchAll() as $row) {
        $rows[] = array(
            'id' => (int) ($row['row_id'] ?? 0),
            'category_name' => trim((string) ($row['category_name'] ?? '')),
            'status' => vcJmStatusToInt($row['status_value'] ?? 0),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    return $rows;
}

function vcJmFetchCategory(array $schema, int $id): array
{
    $table = $schema['table'];
    $statement = vc_db()->prepare(
        "SELECT
            `{$schema['id']}` AS `row_id`,
            `{$schema['name']}` AS `category_name`,
            `{$schema['status']}` AS `status_value`,
            `{$schema['created']}` AS `created_at`,
            `{$schema['updated']}` AS `updated_at`
         FROM `{$table}`
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(array(':id' => $id));
    $row = $statement->fetch();

    if (!is_array($row)) {
        throw new RuntimeException('Category record not found.', 404);
    }

    return array(
        'id' => (int) ($row['row_id'] ?? 0),
        'category_name' => trim((string) ($row['category_name'] ?? '')),
        'status' => vcJmStatusToInt($row['status_value'] ?? 0),
        'created_at' => (string) ($row['created_at'] ?? ''),
        'updated_at' => (string) ($row['updated_at'] ?? ''),
    );
}

function vcJmInsertCategory(array $schema, string $categoryName, int $status): void
{
    $table = $schema['table'];
    $now = vcJmNow();
    $fields = array($schema['name'], $schema['status'], $schema['created'], $schema['updated']);
    $columnsSql = '`' . implode('`, `', $fields) . '`';

    $statement = vc_db()->prepare(
        "INSERT INTO `{$table}` ({$columnsSql})
         VALUES (:category_name, :status_value, :created_at, :updated_at)"
    );
    $statement->execute(
        array(
            ':category_name' => $categoryName,
            ':status_value' => vcJmStatusStorageValue($status, $schema),
            ':created_at' => $now,
            ':updated_at' => $now,
        )
    );
}

function vcJmUpdateCategory(array $schema, int $id, string $categoryName, int $status): void
{
    $table = $schema['table'];
    $statement = vc_db()->prepare(
        "UPDATE `{$table}`
         SET `{$schema['name']}` = :category_name,
             `{$schema['status']}` = :status_value,
             `{$schema['updated']}` = :updated_at
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(
        array(
            ':category_name' => $categoryName,
            ':status_value' => vcJmStatusStorageValue($status, $schema),
            ':updated_at' => vcJmNow(),
            ':id' => $id,
        )
    );

    if ((int) $statement->rowCount() === 0) {
        vcJmFetchCategory($schema, $id);
    }
}

function vcJmDeleteCategory(array $schema, int $id): void
{
    $table = $schema['table'];
    $statement = vc_db()->prepare(
        "DELETE FROM `{$table}`
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(array(':id' => $id));

    if ((int) $statement->rowCount() === 0) {
        throw new RuntimeException('Category record not found for deletion.', 404);
    }
}

function vcJmDisplayDate(string $value): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? '-' : date('d M Y', $timestamp);
}

function vcJmDisplayDateTime(string $value): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? '-' : date('d M Y, h:i A', $timestamp);
}

function vcJmEsc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function vcJmFlash(string $notice): array
{
    switch ($notice) {
        case 'created':
            return array('type' => 'success', 'message' => 'Category added successfully.');
        case 'updated':
            return array('type' => 'success', 'message' => 'Category updated successfully.');
        case 'deleted':
            return array('type' => 'success', 'message' => 'Category deleted successfully.');
        default:
            return array('type' => '', 'message' => '');
    }
}

if (defined('VC_JM_INCLUDE_ONLY') && VC_JM_INCLUDE_ONLY) {
    return;
}

$vcJmSchema = null;
$vcJmCategories = array();
$vcJmFlash = vcJmFlash(trim((string) ($_GET['notice'] ?? '')));
$vcJmForm = array(
    'category_name' => '',
    'status' => 1,
);
$vcJmEditingId = 0;
$vcJmEditing = false;

try {
    $vcJmSchema = vcJmEnsureCategorySchema();

    if (isset($_GET['delete'])) {
        $deleteId = (int) $_GET['delete'];
        if ($deleteId <= 0) {
            throw new RuntimeException('Invalid category selected for deletion.', 400);
        }

        vcJmDeleteCategory($vcJmSchema, $deleteId);
        header('Location: ' . vcJmUrl(array('notice' => 'deleted')));
        exit;
    }

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        $vcJmEditingId = (int) ($_POST['edit_id'] ?? 0);
        $vcJmEditing = $vcJmEditingId > 0;
        $vcJmForm = array(
            'category_name' => vcJmNormaliseCategoryName((string) ($_POST['category_name'] ?? '')),
            'status' => vcJmStatusToInt($_POST['status'] ?? 0),
        );

        if ($vcJmForm['category_name'] === '') {
            throw new RuntimeException('Category name is required.', 422);
        }

        if ($vcJmEditing) {
            vcJmUpdateCategory($vcJmSchema, $vcJmEditingId, $vcJmForm['category_name'], $vcJmForm['status']);
            header('Location: ' . vcJmUrl(array('notice' => 'updated')));
            exit;
        }

        vcJmInsertCategory($vcJmSchema, $vcJmForm['category_name'], $vcJmForm['status']);
        header('Location: ' . vcJmUrl(array('notice' => 'created')));
        exit;
    }

    if (isset($_GET['edit'])) {
        $vcJmEditingId = (int) $_GET['edit'];
        if ($vcJmEditingId <= 0) {
            throw new RuntimeException('Invalid category selected for editing.', 400);
        }

        $editRow = vcJmFetchCategory($vcJmSchema, $vcJmEditingId);
        $vcJmForm = array(
            'category_name' => $editRow['category_name'],
            'status' => $editRow['status'],
        );
        $vcJmEditing = true;
    }

    $vcJmCategories = vcJmFetchCategories($vcJmSchema);
} catch (Throwable $exception) {
    $vcJmFlash = array(
        'type' => 'danger',
        'message' => $exception->getMessage() !== '' ? $exception->getMessage() : 'Something went wrong while loading categories.',
    );

    if ($vcJmSchema !== null) {
        try {
            $vcJmCategories = vcJmFetchCategories($vcJmSchema);
        } catch (Throwable $ignored) {
            $vcJmCategories = array();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
    <style>
        .vcJmPage .card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.07);
        }

        .vcJmHeader {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .vcJmHeader h4 {
            margin-bottom: 6px;
            font-weight: 700;
        }

        .vcJmHeader p {
            margin-bottom: 0;
            color: #64748b;
        }

        .vcJmHeaderActions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .vcJmPill {
            border-radius: 999px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 600;
        }

        .vcJmPill.is-active {
            background: #dcfce7;
            color: #166534;
        }

        .vcJmPill.is-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .vcJmTableWrap {
            overflow-x: auto;
        }

        .vcJmTable {
            margin-bottom: 0;
        }

        .vcJmTable thead th {
            border: none;
            background: #0f172a;
            color: #ffffff;
            padding: 14px 16px;
            font-size: 13px;
            font-weight: 600;
        }

        .vcJmTable tbody td {
            padding: 14px 16px;
            vertical-align: middle;
            border-color: #e2e8f0;
        }

        .vcJmTable tbody tr:hover {
            background: #f8fafc;
        }

        .vcJmCategoryName {
            font-weight: 600;
            color: #0f172a;
        }

        .vcJmMetaText {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-top: 4px;
        }

        .vcJmActionBtn {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 6px;
        }

        .vcJmFormCard .card-title {
            font-weight: 700;
            margin-bottom: 4px;
        }

        .vcJmFormNote {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .vcJmFormCard .form-control {
            border-radius: 10px;
            min-height: 46px;
        }

        .vcJmFormCard .btn {
            border-radius: 10px;
            min-height: 46px;
            font-weight: 600;
        }

        .vcJmEmpty {
            padding: 26px;
            text-align: center;
            color: #64748b;
        }

        @media (max-width: 991px) {
            .vcJmHeader {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>
<div class="container-scroller vcJmPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
        <?php require_once '../../vc-includes/vc-sb.php'; ?>

        <div class="main-panel">
            <div class="content-wrapper">
                <div class="vcJmHeader">
                    <div>
                        <h4>Job Category Manager</h4>
                    </div>
                    <div class="vcJmHeaderActions">
                        <a href="pjm" class="btn btn-outline-primary">Open Post Job</a>
                        <a href="<?= vcJmEsc(vcJmUrl()); ?>" class="btn btn-outline-dark">Refresh</a>
                    </div>
                </div>

                <?php if ($vcJmFlash['message'] !== ''): ?>
                    <div class="alert alert-<?= vcJmEsc($vcJmFlash['type']); ?>">
                        <?= vcJmEsc($vcJmFlash['message']); ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-8 grid-margin stretch-card">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h4 class="card-title mb-1">Category List</h4>
                                        <p class="text-muted mb-0">view &amp; manage all category/department</p>
                                    </div>
                                    <span class="badge badge-dark"><?= count($vcJmCategories); ?> Total</span>
                                </div>

                                <div class="vcJmTableWrap">
                                    <table class="table table-hover vcJmTable">
                                        <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                            <th width="150">Action</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php if ($vcJmCategories === array()): ?>
                                            <tr>
                                                <td colspan="4" class="vcJmEmpty">No Category/Department Found</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($vcJmCategories as $category): ?>
                                                <?php
                                                $statusClass = $category['status'] === 1 ? 'is-active' : 'is-inactive';
                                                $statusLabel = $category['status'] === 1 ? 'Active' : 'Inactive';
                                                ?>
                                                <tr>
                                                    <td>
                                                        <?= vcJmEsc(vcJmDisplayDate($category['created_at'])); ?>
                                                    </td>
                                                    <td>
                                                        <span class="vcJmCategoryName"><?= vcJmEsc($category['category_name']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="vcJmPill <?= vcJmEsc($statusClass); ?>"><?= vcJmEsc($statusLabel); ?></span>
                                                    </td>
                                                    <td>
                                                        <a href="<?= vcJmEsc(vcJmUrl(array('edit' => (int) $category['id']))); ?>"
                                                           class="btn btn-warning vcJmActionBtn"
                                                           title="Edit">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                        <button type="button"
                                                                class="btn btn-danger vcJmActionBtn vcJmDeleteBtn"
                                                                data-name="<?= vcJmEsc($category['category_name']); ?>"
                                                                data-url="<?= vcJmEsc(vcJmUrl(array('delete' => (int) $category['id']))); ?>"
                                                                title="Delete">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 grid-margin stretch-card">
                        <div class="card vcJmFormCard">
                            <div class="card-body">
                                <h4 class="card-title"><?= $vcJmEditing ? 'Edit Category' : 'Add New Category'; ?></h4>
                                <p class="vcJmFormNote">
                                    create a new department for job
                                </p>

                                <form action="" method="POST" novalidate>
                                    <input type="hidden" name="edit_id" value="<?= (int) $vcJmEditingId; ?>">

                                    <div class="form-group">
                                        <label for="vcJmCategoryName">Category Name</label>
                                        <input
                                            type="text"
                                            id="vcJmCategoryName"
                                            name="category_name"
                                            class="form-control"
                                            placeholder="Enter category name"
                                            value="<?= vcJmEsc((string) $vcJmForm['category_name']); ?>"
                                            required>
                                    </div>

                                    <div class="form-group">
                                        <label for="vcJmStatus">Status</label>
                                        <select name="status" id="vcJmStatus" class="form-control" required>
                                            <option value="1" <?= (int) $vcJmForm['status'] === 1 ? 'selected' : ''; ?>>Active</option>
                                            <option value="0" <?= (int) $vcJmForm['status'] === 0 ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-block">
                                        <?= $vcJmEditing ? 'Update Category' : 'Submit Category'; ?>
                                    </button>

                                    <?php if ($vcJmEditing): ?>
                                        <a href="<?= vcJmEsc(vcJmUrl()); ?>" class="btn btn-light btn-block mt-2">Cancel Edit</a>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php require_once '../../vc-includes/vc-f.php'; ?>
        </div>
    </div>
</div>

<?php require_once '../../vc-includes/vc-fLnk.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.querySelectorAll('.vcJmDeleteBtn').forEach(function (button) {
        button.addEventListener('click', function () {
            var deleteUrl = button.getAttribute('data-url') || '';
            var categoryName = button.getAttribute('data-name') || 'this category';

            Swal.fire({
                title: 'Delete Category?',
                text: categoryName + ' permanently remove ho jayegi.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (result.isConfirmed && deleteUrl !== '') {
                    window.location.href = deleteUrl;
                }
            });
        });
    });
</script>
</body>

</html>
