<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

const VC_ACS_IMAGE_WIDTH = 423;
const VC_ACS_IMAGE_HEIGHT = 636;
const VC_ACS_MAX_UPLOAD_SIZE = 1048576;
const VC_ACS_ALLOWED_IMAGE_EXTENSIONS = array('jpg', 'jpeg', 'png');

$vcAcsAdminRoot = realpath(dirname(__DIR__, 2));
$vcAcsProjectRoot = realpath(dirname(__DIR__, 3));

if ($vcAcsAdminRoot === false || $vcAcsProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAcsSessionBootstrap = $vcAcsProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAcsSessionBootstrap)) {
    require_once $vcAcsSessionBootstrap;
}

require_once $vcAcsProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

function vcAcsEsc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function vcAcsTable(): string
{
    return vc_db_table('cs');
}

function vcAcsRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcAcsEnsureTable(): void
{
    $table = vcAcsTable();

    vc_db()->exec(
        "CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `post_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `title` VARCHAR(255) NOT NULL,
            `preview_text` TEXT NOT NULL,
            `url` VARCHAR(255) NOT NULL,
            `image` VARCHAR(255) NOT NULL DEFAULT '',
            PRIMARY KEY (`id`),
            KEY `idx_{$table}_post_date` (`post_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function vcAcsUploadDirectory(string $projectRoot): string
{
    return $projectRoot
        . DIRECTORY_SEPARATOR . 'vc-content'
        . DIRECTORY_SEPARATOR . 'case-study';
}

function vcAcsUploadBaseUrl(): string
{
    return '/vc-content/case-study/';
}

function vcAcsEnsureUploadDirectory(string $projectRoot): void
{
    $directory = vcAcsUploadDirectory($projectRoot);
    if (is_dir($directory)) {
        return;
    }

    if (!mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('The case study image folder could not be created.', 500);
    }
}

function vcAcsNormaliseInlineText(string $value, int $limit): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit);
    }

    return substr($value, 0, $limit);
}

function vcAcsNormaliseTextarea(string $value, int $limit): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", trim($value));

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit);
    }

    return substr($value, 0, $limit);
}

function vcAcsNormaliseUrl(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        throw new RuntimeException('Link is required.', 422);
    }

    if (preg_match('~^(https?:)?//~i', $value) === 1 || strpos($value, '/') === 0) {
        return $value;
    }

    return 'https://' . ltrim($value, '/');
}

function vcAcsFormatDate(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    $date = date_create($value);
    if ($date === false) {
        return $value;
    }

    return $date->format('d-m-Y');
}

function vcAcsShortText(string $value, int $limit): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit - 1) . '...';
    }

    if (strlen($value) <= $limit) {
        return $value;
    }

    return substr($value, 0, $limit - 1) . '...';
}

function vcAcsIsLocalImageUrl(string $value): bool
{
    return strpos($value, vcAcsUploadBaseUrl()) === 0 || strpos($value, '/assets/img/case-studies/') === 0;
}

function vcAcsResolveLocalImageAbsolutePath(string $projectRoot, string $imageUrl): ?string
{
    $imageUrl = trim($imageUrl);
    if ($imageUrl === '') {
        return null;
    }

    $targets = array(
        vcAcsUploadBaseUrl() => vcAcsUploadDirectory($projectRoot),
        '/assets/img/case-studies/' => $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'case-studies',
    );

    foreach ($targets as $baseUrl => $directory) {
        if (strpos($imageUrl, $baseUrl) !== 0) {
            continue;
        }

        $path = parse_url($imageUrl, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return null;
        }

        $fileName = basename(rawurldecode($path));
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return null;
        }

        return $directory . DIRECTORY_SEPARATOR . $fileName;
    }

    return null;
}

function vcAcsDeleteImageIfLocal(string $projectRoot, string $imageUrl): void
{
    $imageUrl = trim($imageUrl);
    if ($imageUrl === '' || !vcAcsIsLocalImageUrl($imageUrl)) {
        return;
    }

    $absolutePath = vcAcsResolveLocalImageAbsolutePath($projectRoot, $imageUrl);
    if ($absolutePath === null) {
        return;
    }

    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

function vcAcsCreateImageResource(string $path, string $mime)
{
    if ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
        return @imagecreatefrompng($path);
    }

    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
        return @imagecreatefromjpeg($path);
    }

    return false;
}

function vcAcsCreateTargetCanvas(string $mime)
{
    if (!function_exists('imagecreatetruecolor')) {
        return false;
    }

    $canvas = imagecreatetruecolor(VC_ACS_IMAGE_WIDTH, VC_ACS_IMAGE_HEIGHT);
    if ($canvas === false) {
        return false;
    }

    if ($mime === 'image/png') {
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
        imagefilledrectangle($canvas, 0, 0, VC_ACS_IMAGE_WIDTH, VC_ACS_IMAGE_HEIGHT, $transparent);
    } else {
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, VC_ACS_IMAGE_WIDTH, VC_ACS_IMAGE_HEIGHT, $white);
    }

    return $canvas;
}

function vcAcsWriteImageResource($canvas, string $targetPath, string $mime): bool
{
    if ($mime === 'image/png' && function_exists('imagepng')) {
        return imagepng($canvas, $targetPath, 6);
    }

    if ($mime === 'image/jpeg' && function_exists('imagejpeg')) {
        return imagejpeg($canvas, $targetPath, 88);
    }

    return false;
}

function vcAcsStoreImage(string $projectRoot, bool $required, string $currentImage = ''): string
{
    $file = $_FILES['image'] ?? null;

    if (!is_array($file)) {
        if ($required) {
            throw new RuntimeException('Image is required.', 422);
        }

        return $currentImage;
    }

    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new RuntimeException('Image is required.', 422);
        }

        return $currentImage;
    }

    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed. Please try again.', 422);
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > VC_ACS_MAX_UPLOAD_SIZE) {
        throw new RuntimeException('Image max 1 MB ki honi chahiye.', 422);
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, VC_ACS_ALLOWED_IMAGE_EXTENSIONS, true)) {
        throw new RuntimeException('Sirf JPG, JPEG aur PNG file allowed hai.', 422);
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $imageInfo = @getimagesize($tmpName);
    if (!is_array($imageInfo)) {
        throw new RuntimeException('The uploaded file is not a valid image.', 422);
    }

    $mime = strtolower((string) ($imageInfo['mime'] ?? ''));
    if (!in_array($mime, array('image/jpeg', 'image/png'), true)) {
        throw new RuntimeException('Sirf JPG, JPEG aur PNG file allowed hai.', 422);
    }

    if (
        !function_exists('imagecreatetruecolor')
        || !function_exists('imagecopyresampled')
        || !function_exists('imagedestroy')
    ) {
        throw new RuntimeException('Image resize support is not available on the server.', 500);
    }

    vcAcsEnsureUploadDirectory($projectRoot);

    $baseName = 'case-study-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4));
    $finalExtension = $mime === 'image/png' ? 'png' : 'jpg';
    $finalName = $baseName . '.' . $finalExtension;
    $targetPath = vcAcsUploadDirectory($projectRoot) . DIRECTORY_SEPARATOR . $finalName;

    $source = vcAcsCreateImageResource($tmpName, $mime);
    $canvas = vcAcsCreateTargetCanvas($mime);

    if ($source === false || $canvas === false) {
        if ($source !== false) {
            imagedestroy($source);
        }

        if ($canvas !== false) {
            imagedestroy($canvas);
        }

        throw new RuntimeException('The image could not be processed.', 500);
    }

    $sourceWidth = imagesx($source);
    $sourceHeight = imagesy($source);

    if ($sourceWidth < 1 || $sourceHeight < 1) {
        imagedestroy($source);
        imagedestroy($canvas);
        throw new RuntimeException('The image could not be processed.', 500);
    }

    $targetRatio = VC_ACS_IMAGE_WIDTH / VC_ACS_IMAGE_HEIGHT;
    $sourceRatio = $sourceWidth / $sourceHeight;

    if ($sourceRatio > $targetRatio) {
        $cropHeight = $sourceHeight;
        $cropWidth = (int) round($sourceHeight * $targetRatio);
        $srcX = (int) floor(($sourceWidth - $cropWidth) / 2);
        $srcY = 0;
    } else {
        $cropWidth = $sourceWidth;
        $cropHeight = (int) round($sourceWidth / $targetRatio);
        $srcX = 0;
        $srcY = (int) floor(($sourceHeight - $cropHeight) / 2);
    }

    $resampled = imagecopyresampled(
        $canvas,
        $source,
        0,
        0,
        $srcX,
        $srcY,
        VC_ACS_IMAGE_WIDTH,
        VC_ACS_IMAGE_HEIGHT,
        $cropWidth,
        $cropHeight
    );

    $written = false;
    if ($resampled) {
        $written = vcAcsWriteImageResource($canvas, $targetPath, $mime);
    }

    imagedestroy($source);
    imagedestroy($canvas);

    if (!$resampled || !$written) {
        throw new RuntimeException('The image could not be saved on the server.', 500);
    }

    if ($currentImage !== '') {
        vcAcsDeleteImageIfLocal($projectRoot, $currentImage);
    }

    return vcAcsUploadBaseUrl() . rawurlencode($finalName);
}

function vcAcsMapRow(array $row): array
{
    $title = (string) ($row['title'] ?? '');
    $previewText = (string) ($row['preview_text'] ?? '');
    $url = (string) ($row['url'] ?? '');
    $image = trim((string) ($row['image'] ?? ''));

    return array(
        'id' => (int) ($row['id'] ?? 0),
        'post_date' => (string) ($row['post_date'] ?? ''),
        'post_date_display' => vcAcsFormatDate((string) ($row['post_date'] ?? '')),
        'title' => $title,
        'preview_text' => $previewText,
        'url' => $url,
        'url_display' => vcAcsShortText($url, 42),
        'image' => $image,
    );
}

function vcAcsFetchCaseStudies(): array
{
    $table = vcAcsTable();
    $rows = vc_db()->query(
        "SELECT `id`, `post_date`, `title`, `preview_text`, `url`, `image`
         FROM `{$table}`
         ORDER BY `post_date` DESC, `id` DESC"
    )->fetchAll();

    $items = array();
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }

        $items[] = vcAcsMapRow($row);
    }

    return $items;
}

function vcAcsFetchCaseStudyById(int $id): ?array
{
    if ($id < 1) {
        return null;
    }

    $table = vcAcsTable();
    $statement = vc_db()->prepare(
        "SELECT `id`, `post_date`, `title`, `preview_text`, `url`, `image`
         FROM `{$table}`
         WHERE `id` = :id
         LIMIT 1"
    );
    $statement->execute(array(':id' => $id));
    $row = $statement->fetch();

    return is_array($row) ? vcAcsMapRow($row) : null;
}

function vcAcsCreateCaseStudy(string $projectRoot, array $payload): void
{
    $title = vcAcsNormaliseInlineText((string) ($payload['title'] ?? ''), 255);
    $previewText = vcAcsNormaliseTextarea((string) ($payload['preview_text'] ?? ''), 5000);
    $url = vcAcsNormaliseUrl((string) ($payload['url'] ?? ''));

    if ($title === '') {
        throw new RuntimeException('Case study title is required.', 422);
    }

    if ($previewText === '') {
        throw new RuntimeException('Preview text is required.', 422);
    }

    $image = vcAcsStoreImage($projectRoot, true);

    $table = vcAcsTable();
    $statement = vc_db()->prepare(
        "INSERT INTO `{$table}` (`title`, `preview_text`, `url`, `image`)
         VALUES (:title, :preview_text, :url, :image)"
    );
    $statement->execute(
        array(
            ':title' => $title,
            ':preview_text' => $previewText,
            ':url' => $url,
            ':image' => $image,
        )
    );
}

function vcAcsUpdateCaseStudy(string $projectRoot, int $id, array $payload): void
{
    $existing = vcAcsFetchCaseStudyById($id);
    if ($existing === null) {
        throw new RuntimeException('The selected case study could not be found.', 404);
    }

    $title = vcAcsNormaliseInlineText((string) ($payload['title'] ?? ''), 255);
    $previewText = vcAcsNormaliseTextarea((string) ($payload['preview_text'] ?? ''), 5000);
    $url = vcAcsNormaliseUrl((string) ($payload['url'] ?? ''));

    if ($title === '') {
        throw new RuntimeException('Case study title is required.', 422);
    }

    if ($previewText === '') {
        throw new RuntimeException('Preview text is required.', 422);
    }

    $image = vcAcsStoreImage($projectRoot, false, (string) $existing['image']);

    $table = vcAcsTable();
    $statement = vc_db()->prepare(
        "UPDATE `{$table}` SET
            `title` = :title,
            `preview_text` = :preview_text,
            `url` = :url,
            `image` = :image
         WHERE `id` = :id
         LIMIT 1"
    );
    $statement->execute(
        array(
            ':title' => $title,
            ':preview_text' => $previewText,
            ':url' => $url,
            ':image' => $image,
            ':id' => $id,
        )
    );
}

function vcAcsDeleteCaseStudy(string $projectRoot, int $id): void
{
    $existing = vcAcsFetchCaseStudyById($id);
    if ($existing === null) {
        throw new RuntimeException('The selected case study could not be found.', 404);
    }

    $table = vcAcsTable();
    $statement = vc_db()->prepare("DELETE FROM `{$table}` WHERE `id` = :id LIMIT 1");
    $statement->execute(array(':id' => $id));

    vcAcsDeleteImageIfLocal($projectRoot, (string) $existing['image']);
}

function vcAcsRedirect(string $tone, string $message): void
{
    $basePath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? 'acs.php'), PHP_URL_PATH);
    $basePath = is_string($basePath) && $basePath !== '' ? $basePath : 'acs.php';
    $query = http_build_query(
        array(
            'tone' => $tone,
            'notice' => $message,
        )
    );

    header('Location: ' . $basePath . '?' . $query);
    exit;
}

function vcAcsJsonEncode(array $payload): string
{
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    return is_string($json) ? $json : '{}';
}

$vcAcsError = '';
$vcAcsNotice = trim((string) ($_GET['notice'] ?? ''));
$vcAcsTone = trim((string) ($_GET['tone'] ?? ''));
$vcAcsCreateForm = array(
    'title' => '',
    'preview_text' => '',
    'url' => '',
);
$vcAcsEditForm = array(
    'id' => 0,
    'title' => '',
    'preview_text' => '',
    'url' => '',
    'image' => '',
);
$vcAcsOpenModal = '';
$vcAcsRows = array();

try {
    vcAcsEnsureTable();

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        vcAcsRequirePost();

        $vcAcsAction = trim((string) ($_POST['action'] ?? ''));

        switch ($vcAcsAction) {
            case 'create_case_study':
                $vcAcsCreateForm = array(
                    'title' => (string) ($_POST['title'] ?? ''),
                    'preview_text' => (string) ($_POST['preview_text'] ?? ''),
                    'url' => (string) ($_POST['url'] ?? ''),
                );
                vcAcsCreateCaseStudy($vcAcsProjectRoot, $_POST);
                vcAcsRedirect('success', 'Case study created successfully.');
                break;

            case 'update_case_study':
                $vcAcsEditId = (int) ($_POST['case_study_id'] ?? 0);
                $vcAcsEditForm = array(
                    'id' => $vcAcsEditId,
                    'title' => (string) ($_POST['title'] ?? ''),
                    'preview_text' => (string) ($_POST['preview_text'] ?? ''),
                    'url' => (string) ($_POST['url'] ?? ''),
                    'image' => '',
                );
                vcAcsUpdateCaseStudy($vcAcsProjectRoot, $vcAcsEditId, $_POST);
                vcAcsRedirect('success', 'Case study updated successfully.');
                break;

            case 'delete_case_study':
                vcAcsDeleteCaseStudy($vcAcsProjectRoot, (int) ($_POST['case_study_id'] ?? 0));
                vcAcsRedirect('success', 'Case study deleted successfully.');
                break;

            default:
                throw new RuntimeException('Unknown action requested.', 400);
        }
    }

    $vcAcsRows = vcAcsFetchCaseStudies();
} catch (Throwable $exception) {
    $vcAcsError = $exception->getMessage() !== '' ? $exception->getMessage() : 'The case study panel is temporarily unavailable.';

    if (($vcAcsAction ?? '') === 'update_case_study') {
        $vcAcsExisting = vcAcsFetchCaseStudyById((int) ($vcAcsEditForm['id'] ?? 0));
        if ($vcAcsExisting !== null) {
            $vcAcsEditForm['image'] = (string) $vcAcsExisting['image'];
        }
        $vcAcsOpenModal = 'edit';
    }

    try {
        vcAcsEnsureTable();
        $vcAcsRows = vcAcsFetchCaseStudies();
    } catch (Throwable $ignored) {
        $vcAcsRows = array();
    }
}

$vcAcsRowsById = array();
foreach ($vcAcsRows as $vcAcsRow) {
    $vcAcsRowsById[(string) $vcAcsRow['id']] = $vcAcsRow;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcAcsPage .content-wrapper {
      background:
        radial-gradient(circle at top right, rgba(59, 130, 246, 0.10) 0, rgba(59, 130, 246, 0) 30%),
        linear-gradient(180deg, #f7faff 0%, #edf3fb 100%);
    }

    body.modal-open {
      overflow: hidden;
    }

    .vcAcsPanel,
    .vcAcsModalCard {
      border: 1px solid #dde6f0;
      border-radius: 22px;
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.06);
    }

    .vcAcsPanel {
      padding: 22px;
      height: 100%;
    }

    .vcAcsTitle {
      margin: 0;
      color: #0f172a;
      font-size: 22px;
      font-weight: 700;
      line-height: 1.2;
    }

    .vcAcsCopy {
      margin: 8px 0 0;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    .vcAcsNotice {
      border-radius: 16px;
      border: 1px solid transparent;
      padding: 14px 16px;
      margin-bottom: 18px;
      font-size: 13px;
      font-weight: 600;
    }

    .vcAcsNotice.is-success {
      color: #166534;
      border-color: #bbf7d0;
      background: #f0fdf4;
    }

    .vcAcsNotice.is-error {
      color: #991b1b;
      border-color: #fecaca;
      background: #fef2f2;
    }

    .vcAcsMeta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      margin-bottom: 18px;
    }

    .vcAcsCount {
      margin: 0;
      color: #0f172a;
      font-size: 14px;
      font-weight: 700;
    }

    .vcAcsTableWrap {
      overflow-x: auto;
    }

    .vcAcsTable {
      width: 100%;
      min-width: 680px;
      border-collapse: separate;
      border-spacing: 0;
    }

    .vcAcsTable thead th {
      padding: 14px 16px;
      border-bottom: 1px solid #e2e8f0;
      color: #475569;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      background: #f8fbff;
      white-space: nowrap;
    }

    .vcAcsTable tbody td {
      padding: 16px;
      border-bottom: 1px solid #eef2f7;
      color: #0f172a;
      font-size: 14px;
      vertical-align: middle;
    }

    .vcAcsTable tbody tr:last-child td {
      border-bottom: 0;
    }

    .vcAcsTableTitle {
      font-weight: 700;
      line-height: 1.5;
    }

    .vcAcsTableUrl {
      display: inline-block;
      max-width: 240px;
      color: #2563eb;
      text-decoration: none;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      vertical-align: middle;
    }

    .vcAcsTableUrl:hover {
      text-decoration: underline;
    }

    .vcAcsActions {
      display: flex;
      align-items: center;
      gap: 8px;
      white-space: nowrap;
    }

    .vcAcsIconBtn {
      width: 38px;
      height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid #dbe4ef;
      border-radius: 12px;
      background: #ffffff;
      color: #0f172a;
      box-shadow: 0 10px 22px rgba(15, 23, 42, 0.06);
      transition: 0.18s ease;
      cursor: pointer;
    }

    .vcAcsIconBtn:hover {
      text-decoration: none;
      transform: translateY(-1px);
      box-shadow: 0 14px 26px rgba(15, 23, 42, 0.09);
    }

    .vcAcsIconBtn.is-view {
      color: #0369a1;
    }

    .vcAcsIconBtn.is-edit {
      color: #1d4ed8;
    }

    .vcAcsIconBtn.is-delete {
      color: #dc2626;
    }

    .vcAcsFormCard {
      position: sticky;
      top: 18px;
    }

    .vcAcsFormGroup + .vcAcsFormGroup {
      margin-top: 16px;
    }

    .vcAcsLabel {
      display: block;
      margin-bottom: 8px;
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
    }

    .vcAcsInput,
    .vcAcsTextarea,
    .vcAcsFileInput {
      width: 100%;
      border: 1px solid #d6e1ec;
      border-radius: 14px;
      background: #fbfdff;
      color: #0f172a;
      font-size: 14px;
      outline: none;
      transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .vcAcsInput,
    .vcAcsFileInput {
      min-height: 46px;
      padding: 10px 14px;
    }

    .vcAcsTextarea {
      min-height: 138px;
      padding: 12px 14px;
      resize: vertical;
    }

    .vcAcsInput:focus,
    .vcAcsTextarea:focus,
    .vcAcsFileInput:focus {
      border-color: #60a5fa;
      box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.14);
    }

    .vcAcsHint {
      margin: 7px 0 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.6;
    }

    .vcAcsSubmit {
      width: 100%;
      min-height: 48px;
      border: 0;
      border-radius: 14px;
      background: linear-gradient(135deg, #0f172a 0%, #2563eb 100%);
      color: #ffffff;
      font-size: 14px;
      font-weight: 700;
      box-shadow: 0 16px 32px rgba(37, 99, 235, 0.22);
      cursor: pointer;
    }

    .vcAcsImagePreview {
      margin-top: 14px;
      border: 1px dashed #cbd5e1;
      border-radius: 18px;
      overflow: hidden;
      background: #f8fafc;
    }

    .vcAcsImagePreview img {
      width: 100%;
      height: 210px;
      object-fit: contain;
      display: block;
      background: #ffffff;
    }

    .vcAcsImagePreview.is-hidden {
      display: none;
    }

    .vcAcsImageFallback {
      min-height: 210px;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
      color: #64748b;
      font-size: 13px;
      font-weight: 700;
      text-align: center;
    }

    .vcAcsEmpty {
      padding: 40px 20px;
      text-align: center;
      color: #64748b;
      font-size: 14px;
    }

    .vcAcsModal {
      position: fixed;
      inset: 0;
      z-index: 1200;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 24px;
      background: rgba(15, 23, 42, 0.62);
    }

    .vcAcsModal.is-open {
      display: flex;
    }

    .vcAcsModalCard {
      width: min(100%, 760px);
      max-height: calc(100vh - 48px);
      overflow: auto;
      padding: 22px;
    }

    .vcAcsModalHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 18px;
    }

    .vcAcsModalTitle {
      margin: 0;
      color: #0f172a;
      font-size: 20px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcAcsCloseBtn {
      width: 38px;
      height: 38px;
      border: 1px solid #dbe4ef;
      border-radius: 12px;
      background: #ffffff;
      color: #334155;
      font-size: 24px;
      line-height: 1;
      cursor: pointer;
    }

    .vcAcsViewImage {
      border-radius: 18px;
      overflow: hidden;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      margin-bottom: 18px;
    }

    .vcAcsViewImage img {
      width: 100%;
      max-height: 420px;
      object-fit: contain;
      display: block;
      background: #ffffff;
    }

    .vcAcsViewFallback {
      min-height: 240px;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 18px;
      color: #64748b;
      font-size: 14px;
      font-weight: 700;
      text-align: center;
    }

    .vcAcsViewGrid {
      display: grid;
      gap: 14px;
    }

    .vcAcsFieldLabel {
      margin: 0 0 4px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcAcsFieldValue {
      margin: 0;
      color: #0f172a;
      font-size: 14px;
      line-height: 1.7;
      white-space: pre-line;
      word-break: break-word;
    }

    .vcAcsViewLink {
      color: #2563eb;
      text-decoration: none;
    }

    .vcAcsViewLink:hover {
      text-decoration: underline;
    }

    .vcAcsDeleteText {
      margin: 0;
      color: #475569;
      font-size: 14px;
      line-height: 1.7;
    }

    .vcAcsModalActions {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 20px;
      flex-wrap: wrap;
    }

    .vcAcsBtn {
      min-height: 42px;
      padding: 0 16px;
      border: 1px solid #dbe4ef;
      border-radius: 12px;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
    }

    .vcAcsBtn.is-primary {
      border-color: transparent;
      background: #2563eb;
      color: #ffffff;
    }

    .vcAcsBtn.is-danger {
      border-color: transparent;
      background: #dc2626;
      color: #ffffff;
    }

    @media (max-width: 1199px) {
      .vcAcsFormCard {
        position: static;
      }
    }

    @media (max-width: 767px) {
      .vcAcsPanel,
      .vcAcsModalCard {
        padding: 18px;
      }

      .vcAcsTitle {
        font-size: 20px;
      }

      .vcAcsModal {
        padding: 14px;
      }
    }
  </style>
</head>

<body class="vcAcsPage">
  <div class="container-scroller">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <?php if ($vcAcsNotice !== '') : ?>
            <div class="vcAcsNotice <?php echo vcAcsEsc($vcAcsTone === 'success' ? 'is-success' : 'is-error'); ?>">
              <?php echo vcAcsEsc($vcAcsNotice); ?>
            </div>
          <?php endif; ?>

          <?php if ($vcAcsError !== '') : ?>
            <div class="vcAcsNotice is-error">
              <?php echo vcAcsEsc($vcAcsError); ?>
            </div>
          <?php endif; ?>

          <div class="row">
            <div class="col-xl-8 grid-margin stretch-card">
              <div class="vcAcsPanel w-100">
                <div class="vcAcsMeta">
                  <div>
                    <h1 class="vcAcsTitle">Case Study Manager</h1>
                  </div>
                  <p class="vcAcsCount"><?php echo vcAcsEsc((string) count($vcAcsRows)); ?> Total Records</p>
                </div>

                <div class="vcAcsTableWrap">
                  <table class="vcAcsTable">
                    <thead>
                      <tr>
                        <th>Date</th>
                        <th>Case Study Title</th>
                        <th>Link</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if ($vcAcsRows === array()) : ?>
                        <tr>
                          <td colspan="4" class="vcAcsEmpty">No case studies found.</td>
                        </tr>
                      <?php else : ?>
                        <?php foreach ($vcAcsRows as $vcAcsRow) : ?>
                          <tr>
                            <td><?php echo vcAcsEsc((string) $vcAcsRow['post_date_display']); ?></td>
                            <td>
                              <div class="vcAcsTableTitle"><?php echo vcAcsEsc((string) $vcAcsRow['title']); ?></div>
                            </td>
                            <td>
                              <a class="vcAcsTableUrl" href="<?php echo vcAcsEsc((string) $vcAcsRow['url']); ?>" target="_blank" rel="noopener noreferrer">
                                <?php echo vcAcsEsc((string) $vcAcsRow['url_display']); ?>
                              </a>
                            </td>
                            <td>
                              <div class="vcAcsActions">
                                <button type="button" class="vcAcsIconBtn is-view" data-case-action="view" data-case-id="<?php echo vcAcsEsc((string) $vcAcsRow['id']); ?>" aria-label="View case study">
                                  <i class="mdi mdi-eye-outline"></i>
                                </button>
                                <button type="button" class="vcAcsIconBtn is-edit" data-case-action="edit" data-case-id="<?php echo vcAcsEsc((string) $vcAcsRow['id']); ?>" aria-label="Edit case study">
                                  <i class="mdi mdi-pencil-outline"></i>
                                </button>
                                <button type="button" class="vcAcsIconBtn is-delete" data-case-action="delete" data-case-id="<?php echo vcAcsEsc((string) $vcAcsRow['id']); ?>" aria-label="Delete case study">
                                  <i class="mdi mdi-delete-outline"></i>
                                </button>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="col-xl-4 grid-margin stretch-card">
              <div class="vcAcsPanel vcAcsFormCard w-100">
                <h2 class="vcAcsTitle">Add New Case Study</h2>
                <p class="vcAcsCopy">Choose an image, enter the title, preview text, and link, then save it.</p>

                <form method="post" enctype="multipart/form-data" novalidate>
                  <input type="hidden" name="action" value="create_case_study">

                  <div class="vcAcsFormGroup">
                    <label class="vcAcsLabel" for="vcAcsImage">Choose Image</label>
                    <input class="vcAcsFileInput" type="file" id="vcAcsImage" name="image" accept="image/jpeg,image/png,.jpg,.jpeg,.png" required>
                    <p class="vcAcsHint">Only JPG, JPEG, and PNG are allowed. The image will be saved at 423 x 636 px and must be under 1 MB.</p>
                    <div class="vcAcsImagePreview is-hidden" id="vcAcsCreatePreview">
                      <img src="" alt="Selected image preview" id="vcAcsCreatePreviewImage">
                    </div>
                  </div>

                  <div class="vcAcsFormGroup">
                    <label class="vcAcsLabel" for="vcAcsTitle">Case Study Title</label>
                    <input class="vcAcsInput" type="text" id="vcAcsTitle" name="title" value="<?php echo vcAcsEsc((string) $vcAcsCreateForm['title']); ?>" maxlength="255" required>
                  </div>

                  <div class="vcAcsFormGroup">
                    <label class="vcAcsLabel" for="vcAcsPreviewText">Preview Text</label>
                    <textarea class="vcAcsTextarea" id="vcAcsPreviewText" name="preview_text" required><?php echo vcAcsEsc((string) $vcAcsCreateForm['preview_text']); ?></textarea>
                  </div>

                  <div class="vcAcsFormGroup">
                    <label class="vcAcsLabel" for="vcAcsUrl">Link</label>
                    <input class="vcAcsInput" type="text" id="vcAcsUrl" name="url" value="<?php echo vcAcsEsc((string) $vcAcsCreateForm['url']); ?>" maxlength="255" placeholder="https://example.com/case-study" required>
                  </div>

                  <div class="vcAcsFormGroup">
                    <button class="vcAcsSubmit" type="submit">Save</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <div class="vcAcsModal" id="vcAcsViewModal" aria-hidden="true">
    <div class="vcAcsModalCard" role="dialog" aria-modal="true" aria-labelledby="vcAcsViewTitle">
      <div class="vcAcsModalHead">
        <div>
          <h3 class="vcAcsModalTitle" id="vcAcsViewTitle">Case Study Details</h3>
          <p class="vcAcsCopy" id="vcAcsViewDate"></p>
        </div>
        <button type="button" class="vcAcsCloseBtn" data-close-modal="vcAcsViewModal" aria-label="Close">&times;</button>
      </div>

      <div class="vcAcsViewImage">
        <img src="" alt="" id="vcAcsViewImage">
        <div class="vcAcsViewFallback" id="vcAcsViewFallback">Image unavailable</div>
      </div>

      <div class="vcAcsViewGrid">
        <div>
          <p class="vcAcsFieldLabel">Title</p>
          <p class="vcAcsFieldValue" id="vcAcsViewCaseTitle"></p>
        </div>
        <div>
          <p class="vcAcsFieldLabel">Preview Text</p>
          <p class="vcAcsFieldValue" id="vcAcsViewPreviewText"></p>
        </div>
        <div>
          <p class="vcAcsFieldLabel">Link</p>
          <p class="vcAcsFieldValue">
            <a class="vcAcsViewLink" href="#" id="vcAcsViewUrl" target="_blank" rel="noopener noreferrer"></a>
          </p>
        </div>
      </div>
    </div>
  </div>

  <div class="vcAcsModal" id="vcAcsEditModal" aria-hidden="true">
    <div class="vcAcsModalCard" role="dialog" aria-modal="true" aria-labelledby="vcAcsEditTitle">
      <div class="vcAcsModalHead">
        <div>
          <h3 class="vcAcsModalTitle" id="vcAcsEditTitle">Edit Case Study</h3>
          <p class="vcAcsCopy">The image is optional. If you choose a new one, it will replace the existing image.</p>
        </div>
        <button type="button" class="vcAcsCloseBtn" data-close-modal="vcAcsEditModal" aria-label="Close">&times;</button>
      </div>

      <form method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="action" value="update_case_study">
        <input type="hidden" name="case_study_id" id="vcAcsEditId" value="<?php echo vcAcsEsc((string) $vcAcsEditForm['id']); ?>">

        <div class="vcAcsFormGroup">
          <label class="vcAcsLabel" for="vcAcsEditImageInput">Choose Image</label>
          <input class="vcAcsFileInput" type="file" id="vcAcsEditImageInput" name="image" accept="image/jpeg,image/png,.jpg,.jpeg,.png">
          <div class="vcAcsImagePreview<?php echo ($vcAcsEditForm['image'] ?? '') !== '' ? '' : ' is-hidden'; ?>" id="vcAcsEditPreview">
            <img src="<?php echo vcAcsEsc((string) ($vcAcsEditForm['image'] ?? '')); ?>" alt="Current case study image" id="vcAcsEditPreviewImage">
          </div>
        </div>

        <div class="vcAcsFormGroup">
          <label class="vcAcsLabel" for="vcAcsEditCaseTitle">Case Study Title</label>
          <input class="vcAcsInput" type="text" id="vcAcsEditCaseTitle" name="title" value="<?php echo vcAcsEsc((string) $vcAcsEditForm['title']); ?>" maxlength="255" required>
        </div>

        <div class="vcAcsFormGroup">
          <label class="vcAcsLabel" for="vcAcsEditPreviewText">Preview Text</label>
          <textarea class="vcAcsTextarea" id="vcAcsEditPreviewText" name="preview_text" required><?php echo vcAcsEsc((string) $vcAcsEditForm['preview_text']); ?></textarea>
        </div>

        <div class="vcAcsFormGroup">
          <label class="vcAcsLabel" for="vcAcsEditUrl">Link</label>
          <input class="vcAcsInput" type="text" id="vcAcsEditUrl" name="url" value="<?php echo vcAcsEsc((string) $vcAcsEditForm['url']); ?>" maxlength="255" required>
        </div>

        <div class="vcAcsModalActions">
          <button type="button" class="vcAcsBtn" data-close-modal="vcAcsEditModal">Cancel</button>
          <button type="submit" class="vcAcsBtn is-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <div class="vcAcsModal" id="vcAcsDeleteModal" aria-hidden="true">
    <div class="vcAcsModalCard" role="dialog" aria-modal="true" aria-labelledby="vcAcsDeleteTitle">
      <div class="vcAcsModalHead">
        <div>
          <h3 class="vcAcsModalTitle" id="vcAcsDeleteTitle">Delete Case Study</h3>
          <p class="vcAcsCopy">This action is permanent.</p>
        </div>
        <button type="button" class="vcAcsCloseBtn" data-close-modal="vcAcsDeleteModal" aria-label="Close">&times;</button>
      </div>

      <p class="vcAcsDeleteText">Are you sure you want to delete <strong id="vcAcsDeleteName"></strong>?</p>

      <form method="post">
        <input type="hidden" name="action" value="delete_case_study">
        <input type="hidden" name="case_study_id" id="vcAcsDeleteId" value="">

        <div class="vcAcsModalActions">
          <button type="button" class="vcAcsBtn" data-close-modal="vcAcsDeleteModal">Cancel</button>
          <button type="submit" class="vcAcsBtn is-danger">Yes, Delete</button>
        </div>
      </form>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script>
    (function () {
      const caseStudies = <?php echo vcAcsJsonEncode($vcAcsRowsById); ?>;
      const initialOpenModal = <?php echo vcAcsJsonEncode(array('name' => $vcAcsOpenModal, 'id' => (int) ($vcAcsEditForm['id'] ?? 0))); ?>;

      const modals = {
        view: document.getElementById('vcAcsViewModal'),
        edit: document.getElementById('vcAcsEditModal'),
        delete: document.getElementById('vcAcsDeleteModal')
      };

      const viewDate = document.getElementById('vcAcsViewDate');
      const viewTitle = document.getElementById('vcAcsViewCaseTitle');
      const viewPreviewText = document.getElementById('vcAcsViewPreviewText');
      const viewUrl = document.getElementById('vcAcsViewUrl');
      const viewImage = document.getElementById('vcAcsViewImage');
      const viewFallback = document.getElementById('vcAcsViewFallback');

      const editId = document.getElementById('vcAcsEditId');
      const editTitle = document.getElementById('vcAcsEditCaseTitle');
      const editPreviewText = document.getElementById('vcAcsEditPreviewText');
      const editUrl = document.getElementById('vcAcsEditUrl');
      const editImageInput = document.getElementById('vcAcsEditImageInput');
      const editPreview = document.getElementById('vcAcsEditPreview');
      const editPreviewImage = document.getElementById('vcAcsEditPreviewImage');

      const deleteId = document.getElementById('vcAcsDeleteId');
      const deleteName = document.getElementById('vcAcsDeleteName');

      const createImageInput = document.getElementById('vcAcsImage');
      const createPreview = document.getElementById('vcAcsCreatePreview');
      const createPreviewImage = document.getElementById('vcAcsCreatePreviewImage');

      function getCaseStudy(id) {
        return caseStudies[String(id)] || null;
      }

      function openModal(name) {
        Object.keys(modals).forEach(function (key) {
          const modal = modals[key];
          if (!modal) {
            return;
          }

          const shouldOpen = key === name;
          modal.classList.toggle('is-open', shouldOpen);
          modal.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');
        });
        document.body.classList.toggle('modal-open', Boolean(name));
      }

      function closeModals() {
        openModal('');
      }

      function fillViewModal(item) {
        if (!item) {
          return;
        }

        viewDate.textContent = item.post_date_display || '';
        viewTitle.textContent = item.title || '';
        viewPreviewText.textContent = item.preview_text || '';
        viewUrl.textContent = item.url || '';
        viewUrl.href = item.url || '#';

        if (item.image) {
          viewImage.src = item.image;
          viewImage.alt = item.title || 'Case study image';
          viewImage.style.display = 'block';
          viewFallback.style.display = 'none';
        } else {
          viewImage.removeAttribute('src');
          viewImage.style.display = 'none';
          viewFallback.style.display = 'flex';
        }
      }

      function fillEditModal(item) {
        if (!item) {
          return;
        }

        editId.value = String(item.id || '');
        editTitle.value = item.title || '';
        editPreviewText.value = item.preview_text || '';
        editUrl.value = item.url || '';
        editImageInput.value = '';

        if (item.image) {
          editPreviewImage.src = item.image;
          editPreview.classList.remove('is-hidden');
        } else {
          editPreviewImage.removeAttribute('src');
          editPreview.classList.add('is-hidden');
        }
      }

      function fillDeleteModal(item) {
        if (!item) {
          return;
        }

        deleteId.value = String(item.id || '');
        deleteName.textContent = item.title || 'this case study';
      }

      function bindImagePreview(input, previewWrap, previewImage) {
        if (!input || !previewWrap || !previewImage) {
          return;
        }

        input.addEventListener('change', function () {
          const file = input.files && input.files[0] ? input.files[0] : null;
          if (!file) {
            if (input === createImageInput) {
              previewWrap.classList.add('is-hidden');
              previewImage.removeAttribute('src');
            }
            return;
          }

          const objectUrl = URL.createObjectURL(file);
          previewImage.src = objectUrl;
          previewWrap.classList.remove('is-hidden');
        });
      }

      bindImagePreview(createImageInput, createPreview, createPreviewImage);
      bindImagePreview(editImageInput, editPreview, editPreviewImage);

      document.querySelectorAll('[data-case-action]').forEach(function (button) {
        button.addEventListener('click', function () {
          const action = String(button.getAttribute('data-case-action') || '');
          const id = parseInt(String(button.getAttribute('data-case-id') || '0'), 10);
          const item = getCaseStudy(id);

          if (!item) {
            return;
          }

          if (action === 'view') {
            fillViewModal(item);
            openModal('view');
            return;
          }

          if (action === 'edit') {
            fillEditModal(item);
            openModal('edit');
            return;
          }

          if (action === 'delete') {
            fillDeleteModal(item);
            openModal('delete');
          }
        });
      });

      document.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () {
          closeModals();
        });
      });

      Object.keys(modals).forEach(function (key) {
        const modal = modals[key];
        if (!modal) {
          return;
        }

        modal.addEventListener('click', function (event) {
          if (event.target === modal) {
            closeModals();
          }
        });
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          closeModals();
        }
      });

      viewImage.addEventListener('error', function () {
        viewImage.style.display = 'none';
        viewFallback.style.display = 'flex';
      });

      if (initialOpenModal && initialOpenModal.name === 'edit' && initialOpenModal.id > 0) {
        const item = getCaseStudy(initialOpenModal.id);
        if (item) {
          item.title = editTitle.value || item.title;
          item.preview_text = editPreviewText.value || item.preview_text;
          item.url = editUrl.value || item.url;
          if (editPreviewImage.getAttribute('src')) {
            item.image = editPreviewImage.getAttribute('src');
          }
          fillEditModal(item);
          openModal('edit');
        }
      }
    })();
  </script>
</body>

</html>
