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
    );
}

function vcJmBuildNotice(string $notice): array
{
    switch ($notice) {
        case 'created':
            return array('type' => 'success', 'message' => 'Job posted successfully.');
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

    $hasDateErrors = is_array($errors) && (((int) ($errors['warning_count'] ?? 0)) > 0 || ((int) ($errors['error_count'] ?? 0)) > 0);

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

function vcJmInsertJob(array $schema, array $payload): int
{
    $table = $schema['table'];
    $statement = vc_db()->prepare(
        "INSERT INTO `{$table}` (
            `post_date`,
            `end_date`,
            `category_id`,
            `job_title`,
            `job_description`,
            `job_details`,
            `status`
        ) VALUES (
            :post_date,
            :end_date,
            :category_id,
            :job_title,
            :job_description,
            :job_details,
            :status
        )"
    );

    $statement->execute(
        array(
            ':post_date' => $payload['post_date'],
            ':end_date' => $payload['end_date'],
            ':category_id' => $payload['category_id'],
            ':job_title' => $payload['job_title'],
            ':job_description' => $payload['job_description'],
            ':job_details' => $payload['job_details'],
            ':status' => $payload['status'],
        )
    );

    return (int) vc_db()->lastInsertId();
}

function vcJmFetchJobCount(array $schema): int
{
    $table = $schema['table'];
    $statement = vc_db()->query("SELECT COUNT(*) FROM `{$table}`");
    return (int) $statement->fetchColumn();
}

function vcJmFetchJobCountsByCategory(array $schema): array
{
    $table = $schema['table'];
    $statement = vc_db()->query(
        "SELECT `category_id`, COUNT(*) AS `job_count`
         FROM `{$table}`
         GROUP BY `category_id`"
    );

    $counts = array();
    foreach ($statement->fetchAll() as $row) {
        $counts[(int) ($row['category_id'] ?? 0)] = (int) ($row['job_count'] ?? 0);
    }

    return $counts;
}

$vcJmCategorySchema = null;
$vcJmJobSchema = null;
$vcJmCategories = array();
$vcJmActiveCategories = array();
$vcJmError = '';
$vcJmNotice = vcJmBuildNotice(trim((string) ($_GET['notice'] ?? '')));
$vcJmStats = array(
    'total_categories' => 0,
    'active_categories' => 0,
    'inactive_categories' => 0,
    'total_jobs' => 0,
);
$vcJmCategoryJobCounts = array();
$vcJmForm = array(
    'post_date' => date('Y-m-d'),
    'end_date' => '',
    'category_id' => '',
    'job_title' => '',
    'job_description' => '',
    'job_location_type' => 'On Site',
    'job_type' => 'Full Time',
    'experience' => 'Fresher',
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

    foreach ($vcJmCategories as $category) {
        $vcJmStats['total_categories']++;

        if ((int) ($category['status'] ?? 0) === 1) {
            $vcJmStats['active_categories']++;
            $vcJmActiveCategories[] = $category;
        } else {
            $vcJmStats['inactive_categories']++;
        }
    }

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        $vcJmForm = array(
            'post_date' => trim((string) ($_POST['post_date'] ?? '')),
            'end_date' => trim((string) ($_POST['end_date'] ?? '')),
            'category_id' => trim((string) ($_POST['category_id'] ?? '')),
            'job_title' => vcJmNormaliseText((string) ($_POST['job_title'] ?? ''), 255),
            'job_description' => vcJmNormaliseHtml((string) ($_POST['job_description'] ?? '')),
            'job_location_type' => trim((string) ($_POST['job_location_type'] ?? '')),
            'job_type' => trim((string) ($_POST['job_type'] ?? '')),
            'experience' => trim((string) ($_POST['experience'] ?? '')),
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
        if ((int) $selectedCategory['status'] !== 1) {
            throw new RuntimeException('Selected category is inactive.', 422);
        }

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

        vcJmInsertJob(
            $vcJmJobSchema,
            array(
                'post_date' => $postDate,
                'end_date' => $endDate,
                'category_id' => $selectedCategory['id'],
                'job_title' => $vcJmForm['job_title'],
                'job_description' => $vcJmForm['job_description'],
                'job_details' => vcJmJsonEncode($jobDetails),
                'status' => 1,
            )
        );

        header('Location: ' . vcJmUrl(array('notice' => 'created')));
        exit;
    }

    $vcJmStats['total_jobs'] = vcJmFetchJobCount($vcJmJobSchema);
    $vcJmCategoryJobCounts = vcJmFetchJobCountsByCategory($vcJmJobSchema);
} catch (Throwable $exception) {
    $vcJmError = $exception->getMessage() !== '' ? $exception->getMessage() : 'Job form could not be loaded.';

    if ($vcJmJobSchema !== null) {
        try {
            $vcJmStats['total_jobs'] = vcJmFetchJobCount($vcJmJobSchema);
            $vcJmCategoryJobCounts = vcJmFetchJobCountsByCategory($vcJmJobSchema);
        } catch (Throwable $ignored) {
            $vcJmStats['total_jobs'] = 0;
            $vcJmCategoryJobCounts = array();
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
            border-radius: 999px;
            width: 42px;
            height: 42px;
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

        .vcJmTableWrap .badge {
            min-width: 72px;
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
                        <h4 class="mb-1">Post Job</h4>
                        <p class="card-description mb-0">Create and publish a new job opening.</p>
                    </div>
                    <div class="vcJmPageActions">
                        <a href="ccjm" class="btn btn-primary">
                            <i class="mdi mdi-shape-outline mr-1"></i>
                            Manage Categories
                        </a>
                        <a href="pjm" class="btn btn-light">
                            <i class="mdi mdi-refresh mr-1"></i>
                            Refresh
                        </a>
                    </div>
                </div>

                <?php if ($vcJmNotice['message'] !== ''): ?>
                    <div class="alert alert-success"><?= vcJmEsc($vcJmNotice['message']); ?></div>
                <?php endif; ?>

                <?php if ($vcJmError !== ''): ?>
                    <div class="alert alert-danger"><?= vcJmEsc($vcJmError); ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-12 grid-margin stretch-card">
                        <div class="card">
                            <div class="card-body py-0">
                                <div class="row">
                                    <div class="col-md-4 vcJmSummaryItem">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1">Total Categories</p>
                                                <h4 class="mb-1"><?= (int) $vcJmStats['total_categories']; ?></h4>
                                                <p class="card-description mb-0"><?= (int) $vcJmStats['inactive_categories']; ?> inactive</p>
                                            </div>
                                            <span class="vcJmSummaryIcon">
                                                <i class="mdi mdi-view-grid-outline"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-4 vcJmSummaryItem">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1">Active Categories</p>
                                                <h4 class="mb-1"><?= (int) $vcJmStats['active_categories']; ?></h4>
                                                <p class="card-description mb-0">Visible in the form</p>
                                            </div>
                                            <span class="vcJmSummaryIcon">
                                                <i class="mdi mdi-check-circle-outline"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-4 vcJmSummaryItem">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="text-muted mb-1">Total Jobs</p>
                                                <h4 class="mb-1"><?= (int) $vcJmStats['total_jobs']; ?></h4>
                                                <p class="card-description mb-0">Saved job posts</p>
                                            </div>
                                            <span class="vcJmSummaryIcon">
                                                <i class="mdi mdi-briefcase-outline"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 grid-margin stretch-card">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-sm-flex justify-content-between align-items-center mb-4">
                                    <div>
                                        <h4 class="card-title mb-1">Job Posting Form</h4>
                                        <p class="card-description mb-0">Complete the details below and publish the role.</p>
                                    </div>
                                    <span class="badge badge-light mt-3 mt-sm-0"><?= count($vcJmActiveCategories); ?> active categories</span>
                                </div>

                                <?php if ($vcJmActiveCategories === array()): ?>
                                    <div class="alert alert-warning">Add at least one active category before publishing a job.</div>
                                <?php endif; ?>

                                <form action="" method="POST" class="forms-sample" novalidate>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="vcJmPostDate">Post Date</label>
                                                <input
                                                    type="date"
                                                    id="vcJmPostDate"
                                                    name="post_date"
                                                    class="form-control"
                                                    value="<?= vcJmEsc($vcJmForm['post_date']); ?>"
                                                    required>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="vcJmEndDate">End Date</label>
                                                <input
                                                    type="date"
                                                    id="vcJmEndDate"
                                                    name="end_date"
                                                    required
                                                    class="form-control"
                                                    value="<?= vcJmEsc($vcJmForm['end_date']); ?>">
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="vcJmCategoryId">Select Category / Department</label>
                                                <select
                                                    id="vcJmCategoryId"
                                                    name="category_id"
                                                    class="form-control"
                                                    required
                                                    <?= $vcJmActiveCategories === array() ? 'disabled' : ''; ?>>
                                                    <option value="">Select Category / Department</option>
                                                    <?php foreach ($vcJmActiveCategories as $category): ?>
                                                        <option
                                                            value="<?= (int) $category['id']; ?>"
                                                            <?= (string) $category['id'] === $vcJmForm['category_id'] ? 'selected' : ''; ?>>
                                                            <?= vcJmEsc($category['category_name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <small class="form-text text-muted">
                                                    Only active categories are listed here. <a href="ccjm">Manage categories</a> if you need changes.
                                                </small>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="vcJmJobTitle">Job Title</label>
                                                <input
                                                    type="text"
                                                    id="vcJmJobTitle"
                                                    name="job_title"
                                                    class="form-control"
                                                    value="<?= vcJmEsc($vcJmForm['job_title']); ?>"
                                                    placeholder="Enter the job title"
                                                    required>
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
                                                <textarea
                                                    id="vcJmJobDescription"
                                                    name="job_description"
                                                    class="form-control"
                                                    rows="14"
                                                    placeholder="Write the full job description here..."
                                                    required><?= vcJmEsc($vcJmForm['job_description']); ?></textarea>
                                                <small class="form-text text-muted">Formatting, lists, links, and tables will be saved with the description.</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end mt-4">
                                        <button type="submit" class="btn btn-primary" <?= $vcJmActiveCategories === array() ? 'disabled' : ''; ?>>
                                            <i class="mdi mdi-content-save-outline mr-1"></i>
                                            Publish Job
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 grid-margin stretch-card">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-sm-flex justify-content-between align-items-center mb-4">
                                    <div>
                                        <h4 class="card-title mb-1">Available Categories</h4>
                                        <p class="card-description mb-0">Review the categories used for job posting.</p>
                                    </div>
                                    <div class="mt-3 mt-sm-0">
                                        <span class="badge badge-light mr-2"><?= count($vcJmCategories); ?> total</span>
                                        <span class="badge badge-light"><?= (int) $vcJmStats['inactive_categories']; ?> inactive</span>
                                    </div>
                                </div>

                                <?php if ($vcJmCategories === array()): ?>
                                    <p class="text-muted mb-0">No categories found. Add a category before posting a job.</p>
                                <?php else: ?>
                                    <div class="table-responsive vcJmTableWrap">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Category</th>
                                                    <th>Status</th>
                                                    <th>Jobs</th>
                                                    <th>Added</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($vcJmCategories as $category): ?>
                                                    <?php
                                                    $isActive = (int) $category['status'] === 1;
                                                    $jobCount = (int) ($vcJmCategoryJobCounts[(int) $category['id']] ?? 0);
                                                    ?>
                                                    <tr>
                                                        <td><?= vcJmEsc($category['category_name']); ?></td>
                                                        <td>
                                                            <span class="badge <?= $isActive ? 'badge-success' : 'badge-secondary'; ?>">
                                                                <?= $isActive ? 'Active' : 'Inactive'; ?>
                                                            </span>
                                                        </td>
                                                        <td><?= $jobCount; ?></td>
                                                        <td><?= vcJmEsc(vcJmDisplayDate($category['created_at'])); ?></td>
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
<script src="../../vc-theme/vendors/tinymce/tinymce.min.js"></script>
<script>
    if (typeof tinymce !== 'undefined') {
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
                var form = document.querySelector('form');
                if (!form) {
                    return;
                }

                form.addEventListener('submit', function () {
                    editor.save();
                });
            }
        });
    }
</script>
</body>

</html>
