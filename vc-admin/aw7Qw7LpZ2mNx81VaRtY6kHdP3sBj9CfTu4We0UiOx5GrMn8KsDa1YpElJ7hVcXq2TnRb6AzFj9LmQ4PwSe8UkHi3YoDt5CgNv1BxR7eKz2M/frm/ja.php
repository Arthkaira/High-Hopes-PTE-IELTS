<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}
require_once __DIR__ . '/_frm-lib.php';

function vcJaApplicationTable(): string
{
    return vc_db_table('jmApp');
}

function vcJaColumnMap(PDO $pdo, string $table): array
{
    $statement = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $columns = array();

    foreach ($statement->fetchAll() as $column) {
        $field = trim((string) ($column['Field'] ?? ''));
        if ($field !== '') {
            $columns[$field] = $column;
        }
    }

    return $columns;
}

function vcJaEnsureApplicationColumn(PDO $pdo, string $table, array $columns, string $field, string $definition): array
{
    if (!isset($columns[$field])) {
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$field}` {$definition}");
        $columns = vcJaColumnMap($pdo, $table);
    }

    return $columns;
}

function vcJaEnsureApplicationSchema(): array
{
    $pdo = vc_db();
    $table = vcJaApplicationTable();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `apply_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `job_title` VARCHAR(255) NOT NULL,
            `first_name` VARCHAR(100) NOT NULL,
            `last_name` VARCHAR(100) NOT NULL,
            `contact` VARCHAR(50) NOT NULL,
            `email` VARCHAR(191) NOT NULL,
            `otr_info` LONGTEXT NULL,
            `resume` VARCHAR(255) NOT NULL,
            `application_status` VARCHAR(20) NOT NULL DEFAULT 'pending',
            PRIMARY KEY (`id`),
            KEY `idx_{$table}_apply_date` (`apply_date`),
            KEY `idx_{$table}_job_title` (`job_title`),
            KEY `idx_{$table}_email` (`email`),
            KEY `idx_{$table}_application_status` (`application_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $columns = vcJaColumnMap($pdo, $table);
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'apply_date', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'job_title', "VARCHAR(255) NOT NULL DEFAULT ''");
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'first_name', "VARCHAR(100) NOT NULL DEFAULT ''");
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'last_name', "VARCHAR(100) NOT NULL DEFAULT ''");
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'contact', "VARCHAR(50) NOT NULL DEFAULT ''");
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'email', "VARCHAR(191) NOT NULL DEFAULT ''");
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'otr_info', "LONGTEXT NULL");
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'resume', "VARCHAR(255) NOT NULL DEFAULT ''");
    $columns = vcJaEnsureApplicationColumn($pdo, $table, $columns, 'application_status', "VARCHAR(20) NOT NULL DEFAULT 'pending'");

    return array(
        'table' => $table,
        'columns' => $columns,
        'id' => 'id',
        'apply_date' => 'apply_date',
        'job_title' => 'job_title',
        'first_name' => 'first_name',
        'last_name' => 'last_name',
        'contact' => 'contact',
        'email' => 'email',
        'otr_info' => 'otr_info',
        'resume' => 'resume',
        'application_status' => 'application_status',
    );
}

function vcJaPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcJaNormaliseStatus(?string $value): string
{
    $value = strtolower(trim((string) $value));

    if ($value === 'selected') {
        return 'selected';
    }

    if ($value === 'rejected' || $value === 'reject') {
        return 'rejected';
    }

    return 'pending';
}

function vcJaStatusLabel(string $value): string
{
    $value = vcJaNormaliseStatus($value);

    if ($value === 'selected') {
        return 'Selected';
    }

    if ($value === 'rejected') {
        return 'Rejected';
    }

    return 'Pending';
}

function vcJaDecodeJson(?string $value): array
{
    $decoded = json_decode(trim((string) $value), true);
    return is_array($decoded) ? $decoded : array();
}

function vcJaText($value): string
{
    $value = trim((string) $value);
    return $value === '' ? '-' : $value;
}

function vcJaDisplayDateTime(string $value): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? '-' : date('d M Y, h:i A', $timestamp);
}

function vcJaDisplayDateOnly(string $value): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? '-' : date('d M Y', $timestamp);
}

function vcJaResumeAbsolutePath(string $resumeWebPath): string
{
    $resumeWebPath = trim($resumeWebPath);
    if ($resumeWebPath === '' || strpos($resumeWebPath, '/vc-admin/vc-content/resumes/') !== 0) {
        return '';
    }

    $rootPath = dirname(__DIR__, 3);
    $fullPath = $rootPath . str_replace('/', DIRECTORY_SEPARATOR, $resumeWebPath);

    return is_file($fullPath) ? $fullPath : '';
}

function vcJaBuildApplicationRow(array $row): array
{
    $otherInfo = vcJaDecodeJson((string) ($row['otr_info'] ?? ''));
    $applyDate = (string) ($row['apply_date'] ?? '');
    $applyTimestamp = strtotime($applyDate) ?: 0;
    $status = vcJaNormaliseStatus((string) ($row['application_status'] ?? ''));
    $resumePath = trim((string) ($row['resume'] ?? ''));
    $resumeOriginalName = trim((string) ($otherInfo['resume_original_name'] ?? ''));
    $fullName = trim(trim((string) ($row['first_name'] ?? '')) . ' ' . trim((string) ($row['last_name'] ?? '')));
    $jobPostDate = trim((string) ($otherInfo['job_post_date'] ?? ''));

    if ($resumeOriginalName === '' && $resumePath !== '') {
        $resumeOriginalName = basename($resumePath);
    }

    return array(
        'id' => (int) ($row['id'] ?? 0),
        'apply_date' => $applyDate,
        'apply_date_display' => vcJaDisplayDateTime($applyDate),
        'apply_date_day' => $applyTimestamp === 0 ? '' : date('Y-m-d', $applyTimestamp),
        'apply_date_sort' => $applyTimestamp,
        'job_title' => trim((string) ($row['job_title'] ?? '')),
        'first_name' => trim((string) ($row['first_name'] ?? '')),
        'last_name' => trim((string) ($row['last_name'] ?? '')),
        'full_name' => $fullName === '' ? '-' : $fullName,
        'contact' => trim((string) ($row['contact'] ?? '')),
        'email' => trim((string) ($row['email'] ?? '')),
        'application_status' => $status,
        'application_status_label' => vcJaStatusLabel($status),
        'resume' => $resumePath,
        'resume_available' => vcJaResumeAbsolutePath($resumePath) !== '',
        'resume_original_name' => $resumeOriginalName,
        'source_page' => trim((string) ($otherInfo['source_page'] ?? '')),
        'job_id' => (int) ($otherInfo['job_id'] ?? 0),
        'category_id' => (int) ($otherInfo['category_id'] ?? 0),
        'category_name' => trim((string) ($otherInfo['category_name'] ?? '')),
        'location_type' => trim((string) ($otherInfo['location_type'] ?? '')),
        'job_type' => trim((string) ($otherInfo['job_type'] ?? '')),
        'experience_required' => trim((string) ($otherInfo['experience'] ?? '')),
        'job_post_date' => $jobPostDate,
        'job_post_date_display' => $jobPostDate !== '' ? vcJaDisplayDateOnly($jobPostDate) : '-',
        'current_location' => trim((string) ($otherInfo['current_location'] ?? '')),
        'years_experience' => trim((string) ($otherInfo['years_experience'] ?? '')),
        'notice_period' => trim((string) ($otherInfo['notice_period'] ?? '')),
        'linkedin_url' => trim((string) ($otherInfo['linkedin_url'] ?? '')),
        'why_fit' => trim((string) ($otherInfo['why_fit'] ?? '')),
        'ip_address' => trim((string) ($otherInfo['ip_address'] ?? '')),
        'user_agent' => trim((string) ($otherInfo['user_agent'] ?? '')),
        'recaptcha_hostname' => trim((string) (($otherInfo['recaptcha']['hostname'] ?? ''))),
        'recaptcha_challenge_ts' => trim((string) (($otherInfo['recaptcha']['challenge_ts'] ?? ''))),
    );
}

function vcJaFetchApplications(array $schema): array
{
    $statement = vc_db()->query(
        "SELECT
            `{$schema['id']}` AS `id`,
            `{$schema['apply_date']}` AS `apply_date`,
            `{$schema['job_title']}` AS `job_title`,
            `{$schema['first_name']}` AS `first_name`,
            `{$schema['last_name']}` AS `last_name`,
            `{$schema['contact']}` AS `contact`,
            `{$schema['email']}` AS `email`,
            `{$schema['otr_info']}` AS `otr_info`,
            `{$schema['resume']}` AS `resume`,
            `{$schema['application_status']}` AS `application_status`
         FROM `{$schema['table']}`
         ORDER BY `{$schema['apply_date']}` DESC, `{$schema['id']}` DESC"
    );

    $rows = array();
    foreach ($statement->fetchAll() as $row) {
        $rows[] = vcJaBuildApplicationRow($row);
    }

    return $rows;
}

function vcJaFindApplication(array $schema, int $id): array
{
    $statement = vc_db()->prepare(
        "SELECT
            `{$schema['id']}` AS `id`,
            `{$schema['apply_date']}` AS `apply_date`,
            `{$schema['job_title']}` AS `job_title`,
            `{$schema['first_name']}` AS `first_name`,
            `{$schema['last_name']}` AS `last_name`,
            `{$schema['contact']}` AS `contact`,
            `{$schema['email']}` AS `email`,
            `{$schema['otr_info']}` AS `otr_info`,
            `{$schema['resume']}` AS `resume`,
            `{$schema['application_status']}` AS `application_status`
         FROM `{$schema['table']}`
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(array(':id' => $id));
    $row = $statement->fetch();

    if (!is_array($row)) {
        throw new RuntimeException('Application record not found.', 404);
    }

    return vcJaBuildApplicationRow($row);
}

function vcJaUpdateApplicationStatus(array $schema, int $id, string $status): void
{
    $status = vcJaNormaliseStatus($status);
    $statement = vc_db()->prepare(
        "UPDATE `{$schema['table']}`
         SET `{$schema['application_status']}` = :application_status
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(
        array(
            ':application_status' => $status,
            ':id' => $id,
        )
    );

    if ((int) $statement->rowCount() === 0) {
        vcJaFindApplication($schema, $id);
    }
}

function vcJaDeleteApplication(array $schema, int $id): array
{
    $application = vcJaFindApplication($schema, $id);
    $statement = vc_db()->prepare(
        "DELETE FROM `{$schema['table']}`
         WHERE `{$schema['id']}` = :id
         LIMIT 1"
    );
    $statement->execute(array(':id' => $id));

    if ((int) $statement->rowCount() === 0) {
        throw new RuntimeException('Application record could not be deleted.', 500);
    }

    return $application;
}

function vcJaStats(array $rows): array
{
    $stats = array(
        'total' => 0,
        'pending' => 0,
        'selected' => 0,
        'rejected' => 0,
    );

    foreach ($rows as $row) {
        $stats['total']++;
        $status = vcJaNormaliseStatus((string) ($row['application_status'] ?? 'pending'));
        if (!isset($stats[$status])) {
            $stats[$status] = 0;
        }
        $stats[$status]++;
    }

    return $stats;
}

function vcJaRespond(array $payload, int $status = 200): void
{
    vc_json_response($payload, $status);
}

$vcJaSchema = null;
$vcJaPageMeta = array(
    'title' => 'Job Applications',
    'copy' => 'Review career applications, filter by date and job title, preview resumes, and update selection status from one place.',
);

try {
    $vcJaSchema = vcJaEnsureApplicationSchema();

    if (isset($_GET['ajax'])) {
        $mode = trim((string) ($_GET['ajax'] ?? ''));

        if ($mode === 'list') {
            $rows = vcJaFetchApplications($vcJaSchema);
            vcJaRespond(
                array(
                    'ok' => true,
                    'rows' => $rows,
                    'stats' => vcJaStats($rows),
                )
            );
        }

        if ($mode === 'action') {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                throw new RuntimeException('This action requires a POST request.', 405);
            }

            $payload = vcJaPayload();
            $action = strtolower(trim((string) ($payload['action'] ?? '')));
            $id = (int) ($payload['id'] ?? 0);

            if ($id <= 0) {
                throw new RuntimeException('A valid application ID is required.', 422);
            }

            if ($action === 'delete') {
                $deletedRow = vcJaDeleteApplication($vcJaSchema, $id);
                vcJaRespond(
                    array(
                        'ok' => true,
                        'message' => 'Application deleted successfully.',
                        'row' => $deletedRow,
                    )
                );
            }

            if ($action === 'status') {
                $status = vcJaNormaliseStatus((string) ($payload['status'] ?? 'pending'));
                vcJaUpdateApplicationStatus($vcJaSchema, $id, $status);
                $updatedRow = vcJaFindApplication($vcJaSchema, $id);

                vcJaRespond(
                    array(
                        'ok' => true,
                        'message' => 'Application marked as ' . vcJaStatusLabel($status) . '.',
                        'row' => $updatedRow,
                    )
                );
            }

            throw new RuntimeException('Invalid action requested.', 422);
        }

        throw new RuntimeException('Invalid AJAX mode requested.', 404);
    }
} catch (Throwable $exception) {
    if (isset($_GET['ajax'])) {
        $status = (int) $exception->getCode();
        if ($status < 400 || $status > 599) {
            $status = 400;
        }

        vcJaRespond(
            array(
                'ok' => false,
                'message' => $exception->getMessage(),
            ),
            $status
        );
    }

    $vcJaPageMeta['copy'] = $exception->getMessage() !== '' ? $exception->getMessage() : $vcJaPageMeta['copy'];
}

$vcJaJsConfig = array(
    'listUrl' => 'ja.php?ajax=list',
    'actionUrl' => 'ja.php?ajax=action',
    'pageTitle' => $vcJaPageMeta['title'],
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.min.css">
  <link rel="stylesheet" href="frm-leads.css">
  <style>
    .vcJaSummaryGrid,
    .vcJaFilterGrid {
      display: grid;
      gap: 14px;
    }

    .vcJaSummaryGrid {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .vcJaSummaryCard {
      padding: 16px;
      border: 1px solid #dde5f0;
      border-radius: 14px;
      background: #fff;
      box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
    }

    .vcJaSummaryLabel {
      margin-bottom: 8px;
      color: #64748b;
      font-size: 12px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: .04em;
    }

    .vcJaSummaryValue {
      color: #0f172a;
      font-size: 26px;
      line-height: 1;
      font-weight: 700;
    }

    .vcJaSummaryCard.is-pending .vcJaSummaryValue {
      color: #b45309;
    }

    .vcJaSummaryCard.is-selected .vcJaSummaryValue {
      color: #15803d;
    }

    .vcJaSummaryCard.is-rejected .vcJaSummaryValue {
      color: #b91c1c;
    }

    .vcJaFilterCard {
      border: 1px solid #dde5f0;
      border-radius: 14px;
      background: #fff;
      box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
      overflow: hidden;
    }

    .vcJaFilterHead,
    .vcJaFilterBody {
      padding: 14px;
    }

    .vcJaFilterHead {
      border-bottom: 1px solid #e8eef6;
    }

    .vcJaFilterTitle {
      margin: 0;
      color: #0f172a;
      font-size: 14px;
      font-weight: 700;
    }

    .vcJaFilterGrid {
      grid-template-columns: 1.4fr 1fr 1fr 1fr 1fr auto;
      align-items: end;
    }

    .vcJaField label {
      display: block;
      margin-bottom: 6px;
      color: #334155;
      font-size: 12px;
      font-weight: 600;
    }

    .vcJaField input,
    .vcJaField select {
      width: 100%;
      min-height: 38px;
      border: 1px solid #d9e2ee;
      border-radius: 10px;
      background: #fff;
      color: #0f172a;
      padding: 0 12px;
      font-size: 12px;
      outline: none;
      box-shadow: none;
    }

    .vcJaField input:focus,
    .vcJaField select:focus {
      border-color: #083f88;
      box-shadow: 0 0 0 3px rgba(8, 63, 136, .08);
    }

    .vcJaResetBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      min-height: 38px;
      padding: 0 14px;
      border-radius: 10px;
      border: 1px solid #d8e0ee;
      background: #fff;
      color: #0f172a;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }

    .vcJaStatusBadge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 88px;
      min-height: 28px;
      padding: 0 12px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .02em;
    }

    .vcJaStatusBadge.is-pending {
      background: #fff7ed;
      color: #b45309;
    }

    .vcJaStatusBadge.is-selected {
      background: #ecfdf3;
      color: #15803d;
    }

    .vcJaStatusBadge.is-rejected {
      background: #fef2f2;
      color: #b91c1c;
    }

    .vcJaActionStack {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      min-width: 280px;
    }

    .vcJaActionBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      min-height: 30px;
      padding: 0 10px;
      border-radius: 8px;
      border: 1px solid #dbe3ef;
      background: #fff;
      color: #0f172a;
      font-size: 11px;
      font-weight: 600;
      cursor: pointer;
      transition: .2s ease;
    }

    .vcJaActionBtn:hover {
      border-color: #083f88;
      color: #083f88;
    }

    .vcJaActionBtn.is-success:hover,
    .vcJaActionBtn.is-success.is-active {
      border-color: #15803d;
      color: #15803d;
      background: #ecfdf3;
    }

    .vcJaActionBtn.is-warning:hover,
    .vcJaActionBtn.is-warning.is-active {
      border-color: #b45309;
      color: #b45309;
      background: #fff7ed;
    }

    .vcJaActionBtn.is-danger:hover {
      border-color: #dc2626;
      color: #dc2626;
    }

    .vcJaActionBtn[disabled] {
      opacity: .6;
      cursor: not-allowed;
    }

    .vcJaModal[hidden] {
      display: none;
    }

    .vcJaModal {
      position: fixed;
      inset: 0;
      z-index: 1095;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 18px;
      background: rgba(2, 6, 23, .62);
      backdrop-filter: blur(5px);
    }

    .vcJaModalCard {
      width: min(980px, 100%);
      max-height: calc(100vh - 36px);
      overflow: auto;
      border-radius: 16px;
      background: #fff;
      box-shadow: 0 20px 55px rgba(15, 23, 42, .18);
    }

    .vcJaModalHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      padding: 18px;
      border-bottom: 1px solid #e7edf5;
    }

    .vcJaModalTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
    }

    .vcJaModalSub {
      margin-top: 4px;
      color: #64748b;
      font-size: 12px;
    }

    .vcJaModalClose {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      border: 1px solid #dbe4ef;
      background: #fff;
      color: #0f172a;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      cursor: pointer;
    }

    .vcJaModalBody {
      padding: 18px;
      display: grid;
      gap: 14px;
    }

    .vcJaSection {
      border: 1px solid #e7edf5;
      border-radius: 14px;
      padding: 16px;
      background: #fff;
    }

    .vcJaSectionTitle {
      margin: 0 0 12px;
      color: #0f172a;
      font-size: 14px;
      font-weight: 700;
    }

    .vcJaSectionGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }

    .vcJaFieldCard {
      padding: 12px;
      border-radius: 12px;
      background: #f8fafc;
      border: 1px solid #edf2f7;
    }

    .vcJaFieldCard.is-full {
      grid-column: 1 / -1;
    }

    .vcJaFieldLabel {
      display: block;
      margin-bottom: 6px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .04em;
    }

    .vcJaFieldValue {
      color: #0f172a;
      font-size: 13px;
      line-height: 1.65;
      word-break: break-word;
      white-space: pre-wrap;
    }

    .vcJaResumeFrameWrap {
      padding: 18px;
      display: grid;
      gap: 12px;
    }

    .vcJaResumeFrame {
      width: 100%;
      min-height: 72vh;
      border: 1px solid #dde5f0;
      border-radius: 12px;
      background: #f8fafc;
    }

    .vcJaResumeActions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .vcJaResumeLink {
      color: #083f88;
      text-decoration: none;
      font-size: 12px;
      font-weight: 600;
    }

    .vcJaMetaText {
      color: #64748b;
      font-size: 12px;
    }

    @media (max-width: 1199px) {
      .vcJaSummaryGrid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .vcJaFilterGrid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (max-width: 767px) {
      .vcJaSummaryGrid,
      .vcJaFilterGrid,
      .vcJaSectionGrid {
        grid-template-columns: 1fr;
      }

      .vcJaActionStack {
        min-width: 0;
      }

      .vcJaResumeFrame {
        min-height: 60vh;
      }
    }
  </style>
</head>

<body>
  <div class="container-scroller vcFrmLeadPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcFrmLeadWrap">
            <section class="vcFrmLeadTop">
              <div class="vcFrmLeadHead">
                <span class="vcFrmLeadEyebrow"><i class="mdi mdi-account-tie-outline"></i> Forms Manager</span>
                <h1 class="vcFrmLeadTitle"><?= htmlspecialchars($vcJaPageMeta['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="vcFrmLeadCopy"><?= htmlspecialchars($vcJaPageMeta['copy'], ENT_QUOTES, 'UTF-8'); ?></p>
              </div>
              <div class="vcFrmLeadTools">
                <button type="button" class="vcFrmLeadBtn" id="vcJaRefresh"><i class="mdi mdi-refresh"></i> Refresh</button>
              </div>
            </section>

            <section class="vcJaSummaryGrid">
              <article class="vcJaSummaryCard">
                <div class="vcJaSummaryLabel">Total Applications</div>
                <div class="vcJaSummaryValue" id="vcJaStatTotal">0</div>
              </article>
              <article class="vcJaSummaryCard is-pending">
                <div class="vcJaSummaryLabel">Pending</div>
                <div class="vcJaSummaryValue" id="vcJaStatPending">0</div>
              </article>
              <article class="vcJaSummaryCard is-selected">
                <div class="vcJaSummaryLabel">Selected</div>
                <div class="vcJaSummaryValue" id="vcJaStatSelected">0</div>
              </article>
              <article class="vcJaSummaryCard is-rejected">
                <div class="vcJaSummaryLabel">Rejected</div>
                <div class="vcJaSummaryValue" id="vcJaStatRejected">0</div>
              </article>
            </section>

            <section class="vcJaFilterCard">
              <div class="vcJaFilterHead">
                <h3 class="vcJaFilterTitle">Filter Applications</h3>
              </div>
              <div class="vcJaFilterBody">
                <div class="vcJaFilterGrid">
                  <div class="vcJaField">
                    <label for="vcJaSearch">Search</label>
                    <input type="text" id="vcJaSearch" placeholder="Search applicant, email, contact, title">
                  </div>
                  <div class="vcJaField">
                    <label for="vcJaJobTitleFilter">Job Title</label>
                    <select id="vcJaJobTitleFilter">
                      <option value="">All Job Titles</option>
                    </select>
                  </div>
                  <div class="vcJaField">
                    <label for="vcJaStatusFilter">Application Status</label>
                    <select id="vcJaStatusFilter">
                      <option value="">All Statuses</option>
                      <option value="pending">Pending</option>
                      <option value="selected">Selected</option>
                      <option value="rejected">Rejected</option>
                    </select>
                  </div>
                  <div class="vcJaField">
                    <label for="vcJaDateFrom">Applied From</label>
                    <input type="date" id="vcJaDateFrom">
                  </div>
                  <div class="vcJaField">
                    <label for="vcJaDateTo">Applied To</label>
                    <input type="date" id="vcJaDateTo">
                  </div>
                  <div class="vcJaField">
                    <label>&nbsp;</label>
                    <button type="button" class="vcJaResetBtn" id="vcJaResetFilters"><i class="mdi mdi-filter-remove-outline"></i> Reset</button>
                  </div>
                </div>
              </div>
            </section>

            <section class="vcFrmLeadCard">
              <div class="vcFrmLeadCardBody">
                <div class="vcFrmLeadTableWrap">
                  <table id="vcJaTable" class="vcFrmLeadTable display" style="width:100%">
                    <thead>
                      <tr>
                        <th>Applied On</th>
                        <th>Applicant</th>
                        <th>Job Title</th>
                        <th>Category</th>
                        <th>Contact</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody></tbody>
                  </table>
                </div>
              </div>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <div class="vcJaModal" id="vcJaDetailModal" hidden>
    <div class="vcJaModalCard" role="dialog" aria-modal="true" aria-labelledby="vcJaDetailTitle">
      <div class="vcJaModalHead">
        <div>
          <h3 class="vcJaModalTitle" id="vcJaDetailTitle">Application Details</h3>
          <div class="vcJaModalSub" id="vcJaDetailSub"></div>
        </div>
        <button type="button" class="vcJaModalClose" data-close-modal="vcJaDetailModal"><i class="mdi mdi-close"></i></button>
      </div>
      <div class="vcJaModalBody" id="vcJaDetailBody"></div>
    </div>
  </div>

  <div class="vcJaModal" id="vcJaResumeModal" hidden>
    <div class="vcJaModalCard" role="dialog" aria-modal="true" aria-labelledby="vcJaResumeTitle">
      <div class="vcJaModalHead">
        <div>
          <h3 class="vcJaModalTitle" id="vcJaResumeTitle">Resume Preview</h3>
          <div class="vcJaModalSub" id="vcJaResumeSub"></div>
        </div>
        <button type="button" class="vcJaModalClose" data-close-modal="vcJaResumeModal"><i class="mdi mdi-close"></i></button>
      </div>
      <div class="vcJaResumeFrameWrap">
        <div class="vcJaResumeActions">
          <span class="vcJaMetaText" id="vcJaResumeMeta">PDF preview</span>
          <a href="#" class="vcJaResumeLink" id="vcJaResumeLink" target="_blank" rel="noopener noreferrer">Open Resume in New Tab</a>
        </div>
        <iframe id="vcJaResumeFrame" class="vcJaResumeFrame" src="about:blank" title="Resume Preview"></iframe>
      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.datatables.net/2.3.8/js/dataTables.min.js"></script>
  <script>
    window.vcJaConfig = <?= json_encode($vcJaJsConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script>
    (function (window, document) {
      'use strict';

      if (typeof window.DataTable === 'undefined' || !window.vcJaConfig) {
        return;
      }

      var config = window.vcJaConfig;
      var tableElement = document.getElementById('vcJaTable');
      var refreshButton = document.getElementById('vcJaRefresh');
      var searchInput = document.getElementById('vcJaSearch');
      var jobTitleFilter = document.getElementById('vcJaJobTitleFilter');
      var statusFilter = document.getElementById('vcJaStatusFilter');
      var dateFromFilter = document.getElementById('vcJaDateFrom');
      var dateToFilter = document.getElementById('vcJaDateTo');
      var resetButton = document.getElementById('vcJaResetFilters');
      var statTotal = document.getElementById('vcJaStatTotal');
      var statPending = document.getElementById('vcJaStatPending');
      var statSelected = document.getElementById('vcJaStatSelected');
      var statRejected = document.getElementById('vcJaStatRejected');
      var detailModal = document.getElementById('vcJaDetailModal');
      var detailTitle = document.getElementById('vcJaDetailTitle');
      var detailSub = document.getElementById('vcJaDetailSub');
      var detailBody = document.getElementById('vcJaDetailBody');
      var resumeModal = document.getElementById('vcJaResumeModal');
      var resumeTitle = document.getElementById('vcJaResumeTitle');
      var resumeSub = document.getElementById('vcJaResumeSub');
      var resumeMeta = document.getElementById('vcJaResumeMeta');
      var resumeLink = document.getElementById('vcJaResumeLink');
      var resumeFrame = document.getElementById('vcJaResumeFrame');

      if (!tableElement) {
        return;
      }

      var rowsData = [];
      var table = null;
      var isLoading = false;

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function request(url, options) {
        var settings = options || {};

        return fetch(url, {
          method: settings.method || 'GET',
          headers: settings.body ? {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          } : {
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: settings.body ? JSON.stringify(settings.body) : undefined,
          credentials: 'same-origin'
        }).then(function (response) {
          return response.json().catch(function () {
            return { ok: false, message: 'Invalid server response.' };
          }).then(function (payload) {
            if (!response.ok || !payload.ok) {
              throw new Error(payload && payload.message ? payload.message : 'Request failed.');
            }

            return payload;
          });
        });
      }

      function showToast(message, tone) {
        if (window.Swal && typeof window.Swal.fire === 'function') {
          window.Swal.fire({
            toast: true,
            position: 'top-end',
            icon: tone || 'success',
            title: message,
            showConfirmButton: false,
            timer: 2600,
            timerProgressBar: true
          });
          return;
        }

        window.alert(message);
      }

      function confirmDialog(title, text, confirmText, tone) {
        if (window.Swal && typeof window.Swal.fire === 'function') {
          return window.Swal.fire({
            title: title,
            text: text,
            icon: tone || 'warning',
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            confirmButtonColor: tone === 'error' ? '#dc2626' : '#083f88',
            cancelButtonColor: '#64748b',
            focusCancel: true
          }).then(function (result) {
            return !!(result && result.isConfirmed);
          });
        }

        return Promise.resolve(window.confirm(text));
      }

      function statusBadge(status, label) {
        return '<span class="vcJaStatusBadge is-' + escapeHtml(status) + '">' + escapeHtml(label) + '</span>';
      }

      function actionButtons(row) {
        var isSelected = row.application_status === 'selected';
        var isRejected = row.application_status === 'rejected';

        return '' +
          '<div class="vcJaActionStack">' +
            '<button type="button" class="vcJaActionBtn js-vcJaView" data-id="' + escapeHtml(row.id) + '"><i class="mdi mdi-eye-outline"></i> View</button>' +
            '<button type="button" class="vcJaActionBtn js-vcJaResume" data-id="' + escapeHtml(row.id) + '"' + (row.resume_available ? '' : ' disabled') + '><i class="mdi mdi-file-document-outline"></i> Resume</button>' +
            '<button type="button" class="vcJaActionBtn is-success' + (isSelected ? ' is-active' : '') + ' js-vcJaStatus" data-id="' + escapeHtml(row.id) + '" data-status="selected"' + (isSelected ? ' disabled' : '') + '><i class="mdi mdi-check-circle-outline"></i> ' + (isSelected ? 'Selected' : 'Mark Selected') + '</button>' +
            '<button type="button" class="vcJaActionBtn is-warning' + (isRejected ? ' is-active' : '') + ' js-vcJaStatus" data-id="' + escapeHtml(row.id) + '" data-status="rejected"' + (isRejected ? ' disabled' : '') + '><i class="mdi mdi-close-circle-outline"></i> ' + (isRejected ? 'Rejected' : 'Mark Rejected') + '</button>' +
            '<button type="button" class="vcJaActionBtn is-danger js-vcJaDelete" data-id="' + escapeHtml(row.id) + '"><i class="mdi mdi-trash-can-outline"></i> Delete</button>' +
          '</div>';
      }

      function buildColumns() {
        return [
          {
            data: 'apply_date_display',
            title: 'Applied On',
            render: function (value, type, row) {
              if (type === 'sort' || type === 'type') {
                return row.apply_date_sort || 0;
              }
              return '<span class="vcFrmLeadDate">' + escapeHtml(value || '-') + '</span>';
            }
          },
          {
            data: 'full_name',
            title: 'Applicant',
            render: function (value) {
              return '<span>' + escapeHtml(value || '-') + '</span>';
            }
          },
          {
            data: 'job_title',
            title: 'Job Title',
            render: function (value) {
              return '<span>' + escapeHtml(value || '-') + '</span>';
            }
          },
          {
            data: 'category_name',
            title: 'Category',
            render: function (value) {
              return '<span>' + escapeHtml(value || '-') + '</span>';
            }
          },
          {
            data: 'contact',
            title: 'Contact',
            render: function (value) {
              return '<span>' + escapeHtml(value || '-') + '</span>';
            }
          },
          {
            data: 'email',
            title: 'Email',
            render: function (value) {
              if (!value) {
                return '<span>-</span>';
              }
              return '<a class="vcFrmLeadLink" href="mailto:' + escapeHtml(value) + '">' + escapeHtml(value) + '</a>';
            }
          },
          {
            data: 'application_status_label',
            title: 'Status',
            render: function (value, type, row) {
              if (type === 'sort' || type === 'type') {
                return row.application_status || 'pending';
              }
              return statusBadge(row.application_status || 'pending', value || 'Pending');
            }
          },
          {
            data: null,
            title: 'Action',
            orderable: false,
            searchable: false,
            className: 'vcFrmLeadActionCol',
            render: function (value, type, row) {
              if (type === 'sort' || type === 'type') {
                return '';
              }
              return actionButtons(row);
            }
          }
        ];
      }

      function createTable() {
        return new window.DataTable(tableElement, {
          data: [],
          columns: buildColumns(),
          autoWidth: false,
          pageLength: 10,
          lengthMenu: [10, 25, 50, 100],
          order: [[0, 'desc']],
          scrollX: true,
          searching: true,
          pagingType: 'simple_numbers',
          language: {
            search: '',
            searchPlaceholder: 'Search applications',
            lengthMenu: 'Show _MENU_ entries',
            zeroRecords: 'No applications found.',
            emptyTable: 'No applications found.',
            info: 'Showing _START_ to _END_ of _TOTAL_ entries',
            infoEmpty: 'Showing 0 to 0 of 0 entries',
            paginate: {
              previous: 'Previous',
              next: 'Next'
            }
          },
          layout: {
            topStart: null,
            topEnd: null,
            bottomStart: 'info',
            bottomEnd: 'paging'
          }
        });
      }

      function closeModal(modal) {
        if (!modal) {
          return;
        }

        if (modal === resumeModal && resumeFrame) {
          resumeFrame.src = 'about:blank';
        }

        modal.hidden = true;
      }

      function openModal(modal) {
        if (modal) {
          modal.hidden = false;
        }
      }

      function renderSection(section) {
        return '' +
          '<section class="vcJaSection">' +
            '<h4 class="vcJaSectionTitle">' + escapeHtml(section.title || '') + '</h4>' +
            '<div class="vcJaSectionGrid">' +
              (section.items || []).map(function (item) {
                return '' +
                  '<article class="vcJaFieldCard' + (item.full ? ' is-full' : '') + '">' +
                    '<span class="vcJaFieldLabel">' + escapeHtml(item.label || '') + '</span>' +
                    '<div class="vcJaFieldValue">' + escapeHtml(item.value || '-') + '</div>' +
                  '</article>';
              }).join('') +
            '</div>' +
          '</section>';
      }

      function buildDetailSections(row) {
        return [
          {
            title: 'Application Summary',
            items: [
              { label: 'Application ID', value: String(row.id || '-') },
              { label: 'Applied On', value: row.apply_date_display || '-' },
              { label: 'Current Status', value: row.application_status_label || 'Pending' },
              { label: 'Job Title', value: row.job_title || '-' },
              { label: 'Category', value: row.category_name || '-' },
              { label: 'Employment Type', value: row.job_type || '-' },
              { label: 'Location Type', value: row.location_type || '-' },
              { label: 'Required Experience', value: row.experience_required || '-' }
            ]
          },
          {
            title: 'Applicant Details',
            items: [
              { label: 'Full Name', value: row.full_name || '-' },
              { label: 'Email', value: row.email || '-' },
              { label: 'Contact', value: row.contact || '-' },
              { label: 'Current Location', value: row.current_location || '-' },
              { label: 'Years of Experience', value: row.years_experience || '-' },
              { label: 'Notice Period', value: row.notice_period || '-' },
              { label: 'LinkedIn / Portfolio', value: row.linkedin_url || '-' },
              { label: 'Resume File', value: row.resume_original_name || '-' }
            ]
          },
          {
            title: 'Additional Information',
            items: [
              { label: 'Source Page', value: row.source_page || '-' },
              { label: 'Job Posted On', value: row.job_post_date_display || '-' },
              { label: 'IP Address', value: row.ip_address || '-' },
              { label: 'reCAPTCHA Hostname', value: row.recaptcha_hostname || '-' },
              { label: 'reCAPTCHA Time', value: row.recaptcha_challenge_ts || '-', full: true },
              { label: 'Why Fit', value: row.why_fit || '-', full: true },
              { label: 'User Agent', value: row.user_agent || '-', full: true }
            ]
          }
        ];
      }

      function openDetail(row) {
        if (!detailModal || !detailTitle || !detailSub || !detailBody) {
          return;
        }

        detailTitle.textContent = row.full_name || 'Application Details';
        detailSub.textContent = (row.job_title || '-') + ' | ' + (row.application_status_label || 'Pending');
        detailBody.innerHTML = buildDetailSections(row).map(renderSection).join('');
        openModal(detailModal);
      }

      function openResume(row) {
        if (!row.resume_available || !row.resume) {
          showToast('Resume file is not available for this application.', 'error');
          return;
        }

        if (resumeTitle) {
          resumeTitle.textContent = row.full_name || 'Resume Preview';
        }

        if (resumeSub) {
          resumeSub.textContent = (row.job_title || '-') + ' | ' + (row.resume_original_name || 'PDF Resume');
        }

        if (resumeMeta) {
          resumeMeta.textContent = 'Previewing ' + (row.resume_original_name || 'resume') + '.';
        }

        if (resumeLink) {
          resumeLink.href = row.resume;
        }

        if (resumeFrame) {
          resumeFrame.src = row.resume + '#toolbar=0&navpanes=0&scrollbar=1';
        }

        openModal(resumeModal);
      }

      function findRowById(id) {
        for (var index = 0; index < rowsData.length; index += 1) {
          if (Number(rowsData[index].id || 0) === Number(id || 0)) {
            return rowsData[index];
          }
        }

        return null;
      }

      function populateJobTitleFilter(rows) {
        if (!jobTitleFilter) {
          return;
        }

        var currentValue = jobTitleFilter.value;
        var unique = [];
        var seen = {};

        rows.forEach(function (row) {
          var title = String(row.job_title || '').trim();
          if (title === '' || seen[title]) {
            return;
          }
          seen[title] = true;
          unique.push(title);
        });

        unique.sort(function (a, b) {
          return a.localeCompare(b);
        });

        jobTitleFilter.innerHTML = '<option value="">All Job Titles</option>' + unique.map(function (title) {
          return '<option value="' + escapeHtml(title) + '">' + escapeHtml(title) + '</option>';
        }).join('');

        if (currentValue !== '' && seen[currentValue]) {
          jobTitleFilter.value = currentValue;
        }
      }

      function updateStats(stats) {
        if (statTotal) {
          statTotal.textContent = String(stats.total || 0);
        }
        if (statPending) {
          statPending.textContent = String(stats.pending || 0);
        }
        if (statSelected) {
          statSelected.textContent = String(stats.selected || 0);
        }
        if (statRejected) {
          statRejected.textContent = String(stats.rejected || 0);
        }
      }

      function setBusyState(isBusy) {
        isLoading = !!isBusy;

        if (refreshButton) {
          refreshButton.disabled = isLoading;
        }
      }

      function loadRows(resetPaging) {
        setBusyState(true);

        return request(config.listUrl).then(function (payload) {
          rowsData = Array.isArray(payload.rows) ? payload.rows : [];
          populateJobTitleFilter(rowsData);
          updateStats(payload.stats || {});
          table.clear();
          table.rows.add(rowsData);
          table.draw(resetPaging !== false);
          setBusyState(false);
        }).catch(function (error) {
          rowsData = [];
          updateStats({ total: 0, pending: 0, selected: 0, rejected: 0 });
          table.clear().draw();
          setBusyState(false);
          showToast(error.message || 'Unable to load job applications right now.', 'error');
        });
      }

      function runFilters() {
        if (table) {
          table.draw();
        }
      }

      function sendStatusAction(id, status) {
        var targetLabel = status === 'selected' ? 'Selected' : 'Rejected';

        confirmDialog(
          'Update Application Status?',
          'This application will be marked as ' + targetLabel + '.',
          'Yes, Update',
          'question'
        ).then(function (confirmed) {
          if (!confirmed) {
            return;
          }

          request(config.actionUrl, {
            method: 'POST',
            body: {
              action: 'status',
              id: id,
              status: status
            }
          }).then(function (payload) {
            showToast(payload.message || 'Application status updated successfully.', 'success');
            return loadRows(false);
          }).catch(function (error) {
            showToast(error.message || 'Unable to update application status.', 'error');
          });
        });
      }

      function sendDeleteAction(id) {
        confirmDialog(
          'Delete Application?',
          'This application will be deleted permanently.',
          'Yes, Delete',
          'warning'
        ).then(function (confirmed) {
          if (!confirmed) {
            return;
          }

          request(config.actionUrl, {
            method: 'POST',
            body: {
              action: 'delete',
              id: id
            }
          }).then(function (payload) {
            showToast(payload.message || 'Application deleted successfully.', 'success');
            closeModal(detailModal);
            closeModal(resumeModal);
            return loadRows(false);
          }).catch(function (error) {
            showToast(error.message || 'Unable to delete this application.', 'error');
          });
        });
      }

      window.DataTable.ext.search.push(function (settings, data, dataIndex, rowData) {
        if (!table || settings.nTable !== tableElement) {
          return true;
        }

        var row = rowData || table.row(dataIndex).data();
        if (!row) {
          return true;
        }

        var selectedJobTitle = jobTitleFilter ? String(jobTitleFilter.value || '') : '';
        var selectedStatus = statusFilter ? String(statusFilter.value || '') : '';
        var dateFrom = dateFromFilter ? String(dateFromFilter.value || '') : '';
        var dateTo = dateToFilter ? String(dateToFilter.value || '') : '';
        var applyDateDay = String(row.apply_date_day || '');

        if (selectedJobTitle !== '' && String(row.job_title || '') !== selectedJobTitle) {
          return false;
        }

        if (selectedStatus !== '' && String(row.application_status || '') !== selectedStatus) {
          return false;
        }

        if (dateFrom !== '' && applyDateDay !== '' && applyDateDay < dateFrom) {
          return false;
        }

        if (dateTo !== '' && applyDateDay !== '' && applyDateDay > dateTo) {
          return false;
        }

        return true;
      });

      table = createTable();

      if (refreshButton) {
        refreshButton.addEventListener('click', function () {
          loadRows(false);
        });
      }

      if (searchInput) {
        searchInput.addEventListener('input', function () {
          table.search(searchInput.value || '').draw();
        });
      }

      [jobTitleFilter, statusFilter, dateFromFilter, dateToFilter].forEach(function (element) {
        if (!element) {
          return;
        }

        element.addEventListener('change', runFilters);
      });

      if (resetButton) {
        resetButton.addEventListener('click', function () {
          if (searchInput) {
            searchInput.value = '';
          }
          if (jobTitleFilter) {
            jobTitleFilter.value = '';
          }
          if (statusFilter) {
            statusFilter.value = '';
          }
          if (dateFromFilter) {
            dateFromFilter.value = '';
          }
          if (dateToFilter) {
            dateToFilter.value = '';
          }

          table.search('').draw();
        });
      }

      document.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () {
          var targetId = button.getAttribute('data-close-modal') || '';
          closeModal(document.getElementById(targetId));
        });
      });

      [detailModal, resumeModal].forEach(function (modal) {
        if (!modal) {
          return;
        }

        modal.addEventListener('click', function (event) {
          if (event.target === modal) {
            closeModal(modal);
          }
        });
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          closeModal(detailModal);
          closeModal(resumeModal);
        }
      });

      tableElement.addEventListener('click', function (event) {
        var viewButton = event.target.closest('.js-vcJaView');
        if (viewButton) {
          var viewRow = findRowById(Number(viewButton.getAttribute('data-id') || 0));
          if (viewRow) {
            openDetail(viewRow);
          }
          return;
        }

        var resumeButton = event.target.closest('.js-vcJaResume');
        if (resumeButton) {
          var resumeRow = findRowById(Number(resumeButton.getAttribute('data-id') || 0));
          if (resumeRow) {
            openResume(resumeRow);
          }
          return;
        }

        var statusButton = event.target.closest('.js-vcJaStatus');
        if (statusButton) {
          sendStatusAction(
            Number(statusButton.getAttribute('data-id') || 0),
            String(statusButton.getAttribute('data-status') || 'pending')
          );
          return;
        }

        var deleteButton = event.target.closest('.js-vcJaDelete');
        if (deleteButton) {
          sendDeleteAction(Number(deleteButton.getAttribute('data-id') || 0));
        }
      });

      loadRows(true);
    })(window, document);
  </script>
</body>

</html>
