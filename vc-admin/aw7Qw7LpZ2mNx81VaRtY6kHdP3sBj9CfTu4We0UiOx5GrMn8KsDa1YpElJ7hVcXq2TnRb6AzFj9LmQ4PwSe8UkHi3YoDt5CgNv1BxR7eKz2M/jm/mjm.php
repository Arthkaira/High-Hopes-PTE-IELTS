<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

if (!defined('VC_JM_INCLUDE_ONLY')) {
    define('VC_JM_INCLUDE_ONLY', true);
}

require_once __DIR__ . '/ccjm.php';

function vcJmJobTable(): string
{
    return vc_db_table('jm');
}

function vcJmEnsureJobColumn(PDO $pdo, string $table, array $columns, string $field, string $definition): array
{
    if (!isset($columns[$field])) {
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$field}` {$definition}");
        $columns = vcJmColumnMap($pdo, $table);
    }

    return $columns;
}

function vcJmEnsureJobSchema(): array
{
    $pdo = vc_db();
    $table = vcJmJobTable();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `post_date` DATE NOT NULL,
            `end_date` DATE NULL DEFAULT NULL,
            `category_id` BIGINT UNSIGNED NOT NULL,
            `job_title` VARCHAR(255) NOT NULL,
            `job_description` LONGTEXT NOT NULL,
            `job_details` LONGTEXT NULL,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`id`),
            KEY `idx_{$table}_post_date` (`post_date`),
            KEY `idx_{$table}_category_id` (`category_id`),
            KEY `idx_{$table}_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $columns = vcJmColumnMap($pdo, $table);
    $idColumn = vcJmResolveIdColumn($columns);

    if ($idColumn === '') {
        throw new RuntimeException('Job table primary key could not be resolved.', 500);
    }

    $columns = vcJmEnsureJobColumn($pdo, $table, $columns, 'post_date', "DATE NOT NULL");
    $columns = vcJmEnsureJobColumn($pdo, $table, $columns, 'end_date', "DATE NULL DEFAULT NULL");
    $columns = vcJmEnsureJobColumn($pdo, $table, $columns, 'category_id', "BIGINT UNSIGNED NOT NULL DEFAULT 0");
    $columns = vcJmEnsureJobColumn($pdo, $table, $columns, 'job_title', "VARCHAR(255) NOT NULL DEFAULT ''");
    $columns = vcJmEnsureJobColumn($pdo, $table, $columns, 'job_description', "LONGTEXT NULL");
    $columns = vcJmEnsureJobColumn($pdo, $table, $columns, 'job_details', "LONGTEXT NULL");
    $columns = vcJmEnsureJobColumn($pdo, $table, $columns, 'status', "TINYINT(1) NOT NULL DEFAULT 1");

    return array(
        'table' => $table,
        'columns' => $columns,
        'id' => $idColumn,
        'post_date' => 'post_date',
        'end_date' => 'end_date',
        'category_id' => 'category_id',
        'job_title' => 'job_title',
        'job_description' => 'job_description',
        'job_details' => 'job_details',
        'status' => 'status',
    );
}

function vcJmManageJobFlash(string $notice): array
{
    switch ($notice) {
        case 'updated':
            return array('type' => 'success', 'message' => 'Job updated successfully.');
        case 'deleted':
            return array('type' => 'success', 'message' => 'Job deleted successfully.');
        case 'activated':
            return array('type' => 'success', 'message' => 'Job marked as active.');
        case 'deactivated':
            return array('type' => 'success', 'message' => 'Job marked as inactive.');
        default:
            return array('type' => '', 'message' => '');
    }
}

function vcJmNormaliseText(string $value, int $limit): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit);
    }

    return substr($value, 0, $limit);
}

function vcJmNormaliseHtml(string $value): string
{
    return trim($value);
}

function vcJmHtmlHasContent(string $html): bool
{
    $plain = html_entity_decode(strip_tags(str_replace('&nbsp;', ' ', $html)), ENT_QUOTES, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $plain) ?? '') !== '';
}

function vcJmValidateDate(?string $value, string $label, bool $required): ?string
{
    $value = trim((string) $value);

    if ($value === '') {
        if ($required) {
            throw new RuntimeException($label . ' is required.', 422);
        }

        return null;
    }

    $date = DateTime::createFromFormat('Y-m-d', $value);
    $errors = DateTime::getLastErrors();
    $hasDateErrors = is_array($errors)
        && (((int) ($errors['warning_count'] ?? 0)) > 0 || ((int) ($errors['error_count'] ?? 0)) > 0);

    if ($date === false || $hasDateErrors || $date->format('Y-m-d') !== $value) {
        throw new RuntimeException('Invalid ' . strtolower($label) . '.', 422);
    }

    return $value;
}

function vcJmJsonEncode(array $payload): string
{
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    if (!is_string($json)) {
        throw new RuntimeException('Job details could not be encoded.', 500);
    }

    return $json;
}

function vcJmDecodeJobDetails(?string $payload): array
{
    $payload = trim((string) $payload);
    if ($payload === '') {
        return array();
    }

    $decoded = json_decode($payload, true);
    return is_array($decoded) ? $decoded : array();
}

function vcJmJobExcerpt(string $html, int $limit = 140): string
{
    $text = html_entity_decode(strip_tags(str_replace('&nbsp;', ' ', $html)), ENT_QUOTES, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

    if ($text === '') {
        return '-';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit - 3) . '...' : $text;
    }

    return strlen($text) > $limit ? substr($text, 0, $limit - 3) . '...' : $text;
}

function vcJmFetchJobs(array $jobSchema, array $categorySchema): array
{
    $jobTable = $jobSchema['table'];
    $categoryTable = $categorySchema['table'];

    $statement = vc_db()->query(
        "SELECT
            j.`{$jobSchema['id']}` AS `row_id`,
            j.`{$jobSchema['post_date']}` AS `post_date`,
            j.`{$jobSchema['end_date']}` AS `end_date`,
            j.`{$jobSchema['category_id']}` AS `category_id`,
            j.`{$jobSchema['job_title']}` AS `job_title`,
            j.`{$jobSchema['job_description']}` AS `job_description`,
            j.`{$jobSchema['job_details']}` AS `job_details`,
            j.`{$jobSchema['status']}` AS `status_value`,
            c.`{$categorySchema['name']}` AS `category_name_live`,
            c.`{$categorySchema['status']}` AS `category_status_value`
         FROM `{$jobTable}` j
         LEFT JOIN `{$categoryTable}` c
           ON c.`{$categorySchema['id']}` = j.`{$jobSchema['category_id']}`
         ORDER BY j.`{$jobSchema['post_date']}` DESC, j.`{$jobSchema['id']}` DESC"
    );

    $rows = array();
    foreach ($statement->fetchAll() as $row) {
        $details = vcJmDecodeJobDetails((string) ($row['job_details'] ?? ''));
        $categoryName = trim((string) ($row['category_name_live'] ?? ''));
        if ($categoryName === '') {
            $categoryName = trim((string) ($details['category_name'] ?? ''));
        }
        if ($categoryName === '') {
            $categoryName = 'Unknown category';
        }

        $rows[] = array(
            'id' => (int) ($row['row_id'] ?? 0),
            'post_date' => (string) ($row['post_date'] ?? ''),
            'end_date' => (string) ($row['end_date'] ?? ''),
            'category_id' => (int) ($row['category_id'] ?? 0),
            'category_name' => $categoryName,
            'category_status' => vcJmStatusToInt($row['category_status_value'] ?? 0),
            'job_title' => trim((string) ($row['job_title'] ?? '')),
            'job_description' => (string) ($row['job_description'] ?? ''),
            'job_details_raw' => (string) ($row['job_details'] ?? ''),
            'job_details' => $details,
            'status' => vcJmStatusToInt($row['status_value'] ?? 0),
        );
    }

    return $rows;
}

function vcJmFetchJob(array $jobSchema, array $categorySchema, int $id): array
{
    $jobTable = $jobSchema['table'];
    $categoryTable = $categorySchema['table'];

    $statement = vc_db()->prepare(
        "SELECT
            j.`{$jobSchema['id']}` AS `row_id`,
            j.`{$jobSchema['post_date']}` AS `post_date`,
            j.`{$jobSchema['end_date']}` AS `end_date`,
            j.`{$jobSchema['category_id']}` AS `category_id`,
            j.`{$jobSchema['job_title']}` AS `job_title`,
            j.`{$jobSchema['job_description']}` AS `job_description`,
            j.`{$jobSchema['job_details']}` AS `job_details`,
            j.`{$jobSchema['status']}` AS `status_value`,
            c.`{$categorySchema['name']}` AS `category_name_live`,
            c.`{$categorySchema['status']}` AS `category_status_value`
         FROM `{$jobTable}` j
         LEFT JOIN `{$categoryTable}` c
           ON c.`{$categorySchema['id']}` = j.`{$jobSchema['category_id']}`
         WHERE j.`{$jobSchema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(array(':id' => $id));
    $row = $statement->fetch();

    if (!is_array($row)) {
        throw new RuntimeException('Job record not found.', 404);
    }

    $details = vcJmDecodeJobDetails((string) ($row['job_details'] ?? ''));
    $categoryName = trim((string) ($row['category_name_live'] ?? ''));
    if ($categoryName === '') {
        $categoryName = trim((string) ($details['category_name'] ?? ''));
    }
    if ($categoryName === '') {
        $categoryName = 'Unknown category';
    }

    return array(
        'id' => (int) ($row['row_id'] ?? 0),
        'post_date' => (string) ($row['post_date'] ?? ''),
        'end_date' => (string) ($row['end_date'] ?? ''),
        'category_id' => (int) ($row['category_id'] ?? 0),
        'category_name' => $categoryName,
        'category_status' => vcJmStatusToInt($row['category_status_value'] ?? 0),
        'job_title' => trim((string) ($row['job_title'] ?? '')),
        'job_description' => (string) ($row['job_description'] ?? ''),
        'job_details_raw' => (string) ($row['job_details'] ?? ''),
        'job_details' => $details,
        'status' => vcJmStatusToInt($row['status_value'] ?? 0),
    );
}

function vcJmUpdateJob(array $schema, int $id, array $payload): void
{
    $table = $schema['table'];
    $statement = vc_db()->prepare(
        "UPDATE `{$table}`
         SET `{$schema['post_date']}` = :post_date,
             `{$schema['end_date']}` = :end_date,
             `{$schema['category_id']}` = :category_id,
             `{$schema['job_title']}` = :job_title,
             `{$schema['job_description']}` = :job_description,
             `{$schema['job_details']}` = :job_details,
             `{$schema['status']}` = :status
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );

    $statement->execute(
        array(
            ':post_date' => $payload['post_date'],
            ':end_date' => $payload['end_date'],
            ':category_id' => $payload['category_id'],
            ':job_title' => $payload['job_title'],
            ':job_description' => $payload['job_description'],
            ':job_details' => $payload['job_details'],
            ':status' => vcJmStatusStorageValue((int) $payload['status'], $schema),
            ':id' => $id,
        )
    );

    if ((int) $statement->rowCount() === 0) {
        vcJmFetchJob($schema, vcJmEnsureCategorySchema(), $id);
    }
}

function vcJmDeleteJob(array $schema, int $id): void
{
    $table = $schema['table'];
    $statement = vc_db()->prepare(
        "DELETE FROM `{$table}`
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(array(':id' => $id));

    if ((int) $statement->rowCount() === 0) {
        throw new RuntimeException('Job record not found for deletion.', 404);
    }
}

function vcJmSetJobStatus(array $schema, int $id, int $status): void
{
    $table = $schema['table'];
    $statement = vc_db()->prepare(
        "UPDATE `{$table}`
         SET `{$schema['status']}` = :status
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(
        array(
            ':status' => vcJmStatusStorageValue($status, $schema),
            ':id' => $id,
        )
    );

    if ((int) $statement->rowCount() === 0) {
        vcJmFetchJob($schema, vcJmEnsureCategorySchema(), $id);
    }
}

function vcJmBuildJobStats(array $jobs): array
{
    $stats = array(
        'total' => count($jobs),
        'active' => 0,
        'inactive' => 0,
    );

    foreach ($jobs as $job) {
        if ((int) ($job['status'] ?? 0) === 1) {
            $stats['active']++;
        } else {
            $stats['inactive']++;
        }
    }

    return $stats;
}

$vcJmCategorySchema = null;
$vcJmJobSchema = null;
$vcJmCategories = array();
$vcJmJobs = array();
$vcJmFlash = vcJmManageJobFlash(trim((string) ($_GET['notice'] ?? '')));
$vcJmEditing = false;
$vcJmEditingId = 0;
$vcJmStats = array(
    'total' => 0,
    'active' => 0,
    'inactive' => 0,
);
$vcJmForm = array(
    'post_date' => date('Y-m-d'),
    'end_date' => '',
    'category_id' => '',
    'job_title' => '',
    'job_description' => '',
    'job_location_type' => 'On Site',
    'job_type' => 'Full Time',
    'experience' => 'Fresher',
    'status' => 1,
);

$vcJmLocationTypes = array(
    'On Site',
    'Work From Home',
    'Hybrid',
);

$vcJmJobTypes = array(
    'Full Time',
    'Part Time',
    'Internship',
    'Contract',
    'Temporary',
    'Freelance',
    'Trainee',
    'Apprenticeship',
);

$vcJmExperienceOptions = array(
    'Fresher',
    '0-1 Year',
    '1-2 Years',
    '1-3 Years',
    '3-5 Years',
    '5-10 Years',
    '10+ Years',
);

try {
    $vcJmCategorySchema = vcJmEnsureCategorySchema();
    $vcJmJobSchema = vcJmEnsureJobSchema();
    $vcJmCategories = vcJmFetchCategories($vcJmCategorySchema);

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        $action = trim((string) ($_POST['row_action'] ?? ''));

        if ($action === 'save') {
            $vcJmEditingId = (int) ($_POST['edit_id'] ?? 0);
            $vcJmEditing = $vcJmEditingId > 0;

            if (!$vcJmEditing) {
                throw new RuntimeException('Invalid job selected for editing.', 400);
            }

            $vcJmForm = array(
                'post_date' => trim((string) ($_POST['post_date'] ?? '')),
                'end_date' => trim((string) ($_POST['end_date'] ?? '')),
                'category_id' => trim((string) ($_POST['category_id'] ?? '')),
                'job_title' => vcJmNormaliseText((string) ($_POST['job_title'] ?? ''), 255),
                'job_description' => vcJmNormaliseHtml((string) ($_POST['job_description'] ?? '')),
                'job_location_type' => trim((string) ($_POST['job_location_type'] ?? '')),
                'job_type' => trim((string) ($_POST['job_type'] ?? '')),
                'experience' => trim((string) ($_POST['experience'] ?? '')),
                'status' => vcJmStatusToInt($_POST['status'] ?? 0),
            );

            $postDate = vcJmValidateDate($vcJmForm['post_date'], 'Post Date', true);
            $endDate = vcJmValidateDate($vcJmForm['end_date'], 'End Date', false);

            if ($endDate !== null && $postDate !== null && $endDate < $postDate) {
                throw new RuntimeException('End Date must be same or after Post Date.', 422);
            }

            $categoryId = (int) $vcJmForm['category_id'];
            if ($categoryId <= 0) {
                throw new RuntimeException('Category / Department is required.', 422);
            }

            $selectedCategory = vcJmFetchCategory($vcJmCategorySchema, $categoryId);

            if ($vcJmForm['job_title'] === '') {
                throw new RuntimeException('Job Title is required.', 422);
            }

            if (!vcJmHtmlHasContent($vcJmForm['job_description'])) {
                throw new RuntimeException('Job Description is required.', 422);
            }

            if (!in_array($vcJmForm['job_location_type'], $vcJmLocationTypes, true)) {
                throw new RuntimeException('Invalid Job Location Type selected.', 422);
            }

            if (!in_array($vcJmForm['job_type'], $vcJmJobTypes, true)) {
                throw new RuntimeException('Invalid Job Type selected.', 422);
            }

            if (!in_array($vcJmForm['experience'], $vcJmExperienceOptions, true)) {
                throw new RuntimeException('Invalid Experience selected.', 422);
            }

            $jobDetails = array(
                'location_type' => $vcJmForm['job_location_type'],
                'job_type' => $vcJmForm['job_type'],
                'experience' => $vcJmForm['experience'],
                'category_id' => $selectedCategory['id'],
                'category_name' => $selectedCategory['category_name'],
            );

            vcJmUpdateJob(
                $vcJmJobSchema,
                $vcJmEditingId,
                array(
                    'post_date' => $postDate,
                    'end_date' => $endDate,
                    'category_id' => $selectedCategory['id'],
                    'job_title' => $vcJmForm['job_title'],
                    'job_description' => $vcJmForm['job_description'],
                    'job_details' => vcJmJsonEncode($jobDetails),
                    'status' => $vcJmForm['status'],
                )
            );

            header('Location: ' . vcJmUrl(array('notice' => 'updated')));
            exit;
        }

        if ($action === 'delete') {
            $deleteId = (int) ($_POST['job_id'] ?? 0);
            if ($deleteId <= 0) {
                throw new RuntimeException('Invalid job selected for deletion.', 400);
            }

            vcJmDeleteJob($vcJmJobSchema, $deleteId);
            header('Location: ' . vcJmUrl(array('notice' => 'deleted')));
            exit;
        }

        if ($action === 'toggle_status') {
            $jobId = (int) ($_POST['job_id'] ?? 0);
            $nextStatus = vcJmStatusToInt($_POST['next_status'] ?? 0);

            if ($jobId <= 0) {
                throw new RuntimeException('Invalid job selected for status update.', 400);
            }

            vcJmSetJobStatus($vcJmJobSchema, $jobId, $nextStatus);
            header('Location: ' . vcJmUrl(array('notice' => $nextStatus === 1 ? 'activated' : 'deactivated')));
            exit;
        }

        throw new RuntimeException('Invalid action requested.', 400);
    }

    if (isset($_GET['edit'])) {
        $vcJmEditingId = (int) $_GET['edit'];
        if ($vcJmEditingId <= 0) {
            throw new RuntimeException('Invalid job selected for editing.', 400);
        }

        $job = vcJmFetchJob($vcJmJobSchema, $vcJmCategorySchema, $vcJmEditingId);
        $details = is_array($job['job_details']) ? $job['job_details'] : array();

        $vcJmForm = array(
            'post_date' => $job['post_date'],
            'end_date' => $job['end_date'],
            'category_id' => (string) $job['category_id'],
            'job_title' => $job['job_title'],
            'job_description' => $job['job_description'],
            'job_location_type' => trim((string) ($details['location_type'] ?? 'On Site')),
            'job_type' => trim((string) ($details['job_type'] ?? 'Full Time')),
            'experience' => trim((string) ($details['experience'] ?? 'Fresher')),
            'status' => $job['status'],
        );
        $vcJmEditing = true;
    }

    $vcJmJobs = vcJmFetchJobs($vcJmJobSchema, $vcJmCategorySchema);
    $vcJmStats = vcJmBuildJobStats($vcJmJobs);
} catch (Throwable $exception) {
    $vcJmFlash = array(
        'type' => 'danger',
        'message' => $exception->getMessage() !== '' ? $exception->getMessage() : 'Jobs could not be loaded.',
    );

    if ($vcJmCategorySchema !== null && $vcJmJobSchema !== null) {
        try {
            $vcJmJobs = vcJmFetchJobs($vcJmJobSchema, $vcJmCategorySchema);
            $vcJmStats = vcJmBuildJobStats($vcJmJobs);
        } catch (Throwable $ignored) {
            $vcJmJobs = array();
            $vcJmStats = array(
                'total' => 0,
                'active' => 0,
                'inactive' => 0,
            );
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
    <style>
        .vcJmPageActions .btn + .btn {
            margin-left: 10px;
        }

        .vcJmSummaryItem {
            padding-top: 1.25rem;
            padding-bottom: 1.25rem;
        }

        .vcJmSummaryItem + .vcJmSummaryItem {
            border-left: 1px solid #e9ecef;
        }

        .vcJmSummaryIcon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 999px;
            background: #f4f5f7;
            color: #6c757d;
        }

        .vcJmEditorWrap .mce-tinymce {
            border-color: #e9ecef !important;
        }

        .vcJmEditorWrap .mce-panel,
        .vcJmEditorWrap .mce-toolbar-grp,
        .vcJmEditorWrap .mce-menubar,
        .vcJmEditorWrap .mce-statusbar {
            border-color: #e9ecef !important;
        }

        .vcJmTableActions {
            white-space: nowrap;
        }

        .vcJmTableActions .btn,
        .vcJmTableActions form {
            margin-right: 6px;
            margin-bottom: 6px;
        }

        .vcJmJobTitle {
            font-weight: 600;
        }

        .vcJmJobMeta {
            display: block;
            color: #6c757d;
            margin-top: 4px;
        }

        .vcJmDetailTag {
            display: inline-block;
            margin-right: 6px;
            margin-bottom: 6px;
        }

        @media (max-width: 767px) {
            .vcJmPageActions .btn {
                width: 100%;
                margin-bottom: 0.75rem;
            }

            .vcJmPageActions .btn + .btn {
                margin-left: 0;
            }

            .vcJmSummaryItem + .vcJmSummaryItem {
                border-left: 0;
                border-top: 1px solid #e9ecef;
            }
        }
    </style>
</head>

<body>
<div class="container-scroller">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
        <?php require_once '../../vc-includes/vc-sb.php'; ?>

        <div class="main-panel">
            <div class="content-wrapper">
                <div class="d-sm-flex justify-content-between align-items-center mb-4">
                    <div class="mb-3 mb-sm-0">
                        <h4 class="mb-1">Manage Jobs</h4>
                        <p class="card-description mb-0">View, edit, delete, and change the status of job postings.</p>
                    </div>
                    <div class="vcJmPageActions">
                        <a href="pjm" class="btn btn-primary">
                            <i class="mdi mdi-plus-box-outline mr-1"></i>
                            Post New Job
                        </a>
                        <a href="ccjm" class="btn btn-light">
                            <i class="mdi mdi-shape-outline mr-1"></i>
                            Categories
                        </a>
                    </div>
                </div>

                <?php if ($vcJmFlash['message'] !== ''): ?>
                    <div class="alert alert-<?= vcJmEsc($vcJmFlash['type'] !== '' ? $vcJmFlash['type'] : 'info'); ?>">
                        <?= vcJmEsc($vcJmFlash['message']); ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-12 grid-margin stretch-card">
                        <div class="card">
                            <div class="card-body py-0">
                                <div class="row">
                                    <div class="col-md-3 vcJmSummaryItem">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1">Total Jobs</p>
                                                <h4 class="mb-1"><?= (int) $vcJmStats['total']; ?></h4>
                                                <p class="card-description mb-0">All records</p>
                                            </div>
                                            <span class="vcJmSummaryIcon">
                                                <i class="mdi mdi-briefcase-outline"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-3 vcJmSummaryItem">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1">Active Jobs</p>
                                                <h4 class="mb-1"><?= (int) $vcJmStats['active']; ?></h4>
                                                <p class="card-description mb-0">Visible jobs</p>
                                            </div>
                                            <span class="vcJmSummaryIcon">
                                                <i class="mdi mdi-check-circle-outline"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-3 vcJmSummaryItem">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1">Inactive Jobs</p>
                                                <h4 class="mb-1"><?= (int) $vcJmStats['inactive']; ?></h4>
                                                <p class="card-description mb-0">Hidden jobs</p>
                                            </div>
                                            <span class="vcJmSummaryIcon">
                                                <i class="mdi mdi-eye-off-outline"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-3 vcJmSummaryItem">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1">Categories</p>
                                                <h4 class="mb-1"><?= count($vcJmCategories); ?></h4>
                                                <p class="card-description mb-0">Available departments</p>
                                            </div>
                                            <span class="vcJmSummaryIcon">
                                                <i class="mdi mdi-view-grid-outline"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($vcJmEditing): ?>
                    <div class="row">
                        <div class="col-12 grid-margin stretch-card">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-sm-flex justify-content-between align-items-center mb-4">
                                        <div>
                                            <h4 class="card-title mb-1">Edit Job</h4>
                                            <p class="card-description mb-0">Update the selected job details and save your changes.</p>
                                        </div>
                                        <a href="mjm" class="btn btn-light mt-3 mt-sm-0">Cancel</a>
                                    </div>

                                    <form action="" method="POST" class="forms-sample" id="vcJmEditForm" novalidate>
                                        <input type="hidden" name="row_action" value="save">
                                        <input type="hidden" name="edit_id" value="<?= (int) $vcJmEditingId; ?>">

                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="vcJmPostDate">Post Date</label>
                                                    <input type="date" id="vcJmPostDate" name="post_date" class="form-control" value="<?= vcJmEsc($vcJmForm['post_date']); ?>" required>
                                                </div>
                                            </div>

                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="vcJmEndDate">End Date (optional)</label>
                                                    <input type="date" id="vcJmEndDate" name="end_date" class="form-control" value="<?= vcJmEsc($vcJmForm['end_date']); ?>">
                                                </div>
                                            </div>

                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="vcJmCategoryId">Category / Department</label>
                                                    <select id="vcJmCategoryId" name="category_id" class="form-control" required>
                                                        <option value="">Select Category / Department</option>
                                                        <?php foreach ($vcJmCategories as $category): ?>
                                                            <option value="<?= (int) $category['id']; ?>" <?= (string) $category['id'] === $vcJmForm['category_id'] ? 'selected' : ''; ?>>
                                                                <?= vcJmEsc($category['category_name']); ?><?= (int) $category['status'] === 1 ? '' : ' (Inactive)'; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="vcJmJobStatus">Job Status</label>
                                                    <select id="vcJmJobStatus" name="status" class="form-control" required>
                                                        <option value="1" <?= (int) $vcJmForm['status'] === 1 ? 'selected' : ''; ?>>Active</option>
                                                        <option value="0" <?= (int) $vcJmForm['status'] === 0 ? 'selected' : ''; ?>>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-12">
                                                <div class="form-group">
                                                    <label for="vcJmJobTitle">Job Title</label>
                                                    <input type="text" id="vcJmJobTitle" name="job_title" class="form-control" value="<?= vcJmEsc($vcJmForm['job_title']); ?>" placeholder="Enter the job title" required>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="vcJmLocationType">Job Location Type</label>
                                                    <select id="vcJmLocationType" name="job_location_type" class="form-control" required>
                                                        <?php foreach ($vcJmLocationTypes as $option): ?>
                                                            <option value="<?= vcJmEsc($option); ?>" <?= $vcJmForm['job_location_type'] === $option ? 'selected' : ''; ?>>
                                                                <?= vcJmEsc($option); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="vcJmJobType">Job Type</label>
                                                    <select id="vcJmJobType" name="job_type" class="form-control" required>
                                                        <?php foreach ($vcJmJobTypes as $option): ?>
                                                            <option value="<?= vcJmEsc($option); ?>" <?= $vcJmForm['job_type'] === $option ? 'selected' : ''; ?>>
                                                                <?= vcJmEsc($option); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="vcJmExperience">Experience</label>
                                                    <select id="vcJmExperience" name="experience" class="form-control" required>
                                                        <?php foreach ($vcJmExperienceOptions as $option): ?>
                                                            <option value="<?= vcJmEsc($option); ?>" <?= $vcJmForm['experience'] === $option ? 'selected' : ''; ?>>
                                                                <?= vcJmEsc($option); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-12 vcJmEditorWrap">
                                                <div class="form-group">
                                                    <label for="vcJmJobDescription">Job Description</label>
                                                    <textarea id="vcJmJobDescription" name="job_description" class="form-control" rows="14" placeholder="Write the full job description here..." required><?= vcJmEsc($vcJmForm['job_description']); ?></textarea>
                                                    <small class="form-text text-muted">Formatting, links, lists, and tables will be preserved.</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end mt-4">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="mdi mdi-content-save-outline mr-1"></i>
                                                Save Changes
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-12 grid-margin stretch-card">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-sm-flex justify-content-between align-items-center mb-4">
                                    <div>
                                        <h4 class="card-title mb-1">Job List</h4>
                                        <p class="card-description mb-0">All active and inactive jobs are listed below.</p>
                                    </div>
                                    <span class="badge badge-light mt-3 mt-sm-0"><?= count($vcJmJobs); ?> records</span>
                                </div>

                                <?php if ($vcJmJobs === array()): ?>
                                    <p class="text-muted mb-0">No jobs found yet. Create a job from <a href="pjm">Post Job</a>.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Job</th>
                                                    <th>Category</th>
                                                    <th>Post Date</th>
                                                    <th>End Date</th>
                                                    <th>Details</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($vcJmJobs as $job): ?>
                                                    <?php
                                                    $details = is_array($job['job_details']) ? $job['job_details'] : array();
                                                    $locationType = trim((string) ($details['location_type'] ?? ''));
                                                    $jobType = trim((string) ($details['job_type'] ?? ''));
                                                    $experience = trim((string) ($details['experience'] ?? ''));
                                                    ?>
                                                    <tr>
                                                        <td>
                                                            <span class="vcJmJobTitle"><?= vcJmEsc($job['job_title']); ?></span>
                                                            <!--<span class="vcJmJobMeta"><?= vcJmEsc(vcJmJobExcerpt($job['job_description'])); ?></span>-->
                                                        </td>
                                                        <td>
                                                            <?= vcJmEsc($job['category_name']); ?>
                                                            <?php if ((int) $job['category_status'] === 0): ?>
                                                                <span class="d-block text-muted">Category inactive</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= vcJmEsc(vcJmDisplayDate($job['post_date'])); ?></td>
                                                        <td><?= $job['end_date'] !== '' ? vcJmEsc(vcJmDisplayDate($job['end_date'])) : '-'; ?></td>
                                                        <td>
                                                            <?php if ($locationType !== ''): ?>
                                                                <span class="badge badge-light vcJmDetailTag"><?= vcJmEsc($locationType); ?></span>
                                                            <?php endif; ?>
                                                            <?php if ($jobType !== ''): ?>
                                                                <span class="badge badge-light vcJmDetailTag"><?= vcJmEsc($jobType); ?></span>
                                                            <?php endif; ?>
                                                            <?php if ($experience !== ''): ?>
                                                                <span class="badge badge-light vcJmDetailTag"><?= vcJmEsc($experience); ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge <?= (int) $job['status'] === 1 ? 'badge-success' : 'badge-secondary'; ?>">
                                                                <?= (int) $job['status'] === 1 ? 'Active' : 'Inactive'; ?>
                                                            </span>
                                                        </td>
                                                        <td class="vcJmTableActions">
                                                            <a href="mjm?edit=<?= (int) $job['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>

                                                            <form action="" method="POST" class="d-inline">
                                                                <input type="hidden" name="row_action" value="toggle_status">
                                                                <input type="hidden" name="job_id" value="<?= (int) $job['id']; ?>">
                                                                <input type="hidden" name="next_status" value="<?= (int) $job['status'] === 1 ? 0 : 1; ?>">
                                                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                                    <?= (int) $job['status'] === 1 ? 'Mark Inactive' : 'Mark Active'; ?>
                                                                </button>
                                                            </form>

                                                            <form action="" method="POST" class="d-inline vcJmDeleteForm" data-job-title="<?= vcJmEsc($job['job_title']); ?>">
                                                                <input type="hidden" name="row_action" value="delete">
                                                                <input type="hidden" name="job_id" value="<?= (int) $job['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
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
<script src="../../vc-theme/vendors/tinymce/tinymce.min.js"></script>
<script>
    if (typeof tinymce !== 'undefined' && document.getElementById('vcJmJobDescription')) {
        tinymce.init({
            selector: '#vcJmJobDescription',
            theme: 'modern',
            height: 420,
            menubar: false,
            branding: false,
            elementpath: false,
            browser_spellcheck: true,
            plugins: 'advlist autolink autoresize charmap code fullscreen link lists paste preview searchreplace table textcolor visualblocks wordcount',
            toolbar: 'undo redo | formatselect | bold italic underline | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link table | removeformat | visualblocks code preview fullscreen',
            autoresize_bottom_margin: 18,
            setup: function (editor) {
                var form = document.getElementById('vcJmEditForm');
                if (!form) {
                    return;
                }

                form.addEventListener('submit', function () {
                    editor.save();
                });
            }
        });
    }

    document.querySelectorAll('.vcJmDeleteForm').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var jobTitle = form.getAttribute('data-job-title') || 'this job';

            if (typeof Swal === 'undefined') {
                if (window.confirm('Delete "' + jobTitle + '" permanently?')) {
                    form.submit();
                }
                return;
            }

            Swal.fire({
                title: 'Delete job?',
                text: 'This will permanently delete "' + jobTitle + '".',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
</body>

</html>
