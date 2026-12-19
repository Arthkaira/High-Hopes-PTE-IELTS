<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once __DIR__ . '/../vc-db/vc-config.php';

function athCrSubmitText(string $value, int $limit = 255): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit);
    }

    return substr($value, 0, $limit);
}

function athCrSubmitLongText(string $value): string
{
    return trim($value);
}

function athCrSubmitIp(): string
{
    $candidates = array();

    foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR') as $key) {
        $raw = trim((string) ($_SERVER[$key] ?? ''));
        if ($raw === '') {
            continue;
        }

        foreach (explode(',', $raw) as $part) {
            $ip = trim($part);
            if ($ip !== '') {
                $candidates[] = $ip;
            }
        }
    }

    $fallback = '0.0.0.0';

    foreach ($candidates as $candidate) {
        if (filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $candidate;
        }

        if ($fallback === '0.0.0.0' && filter_var($candidate, FILTER_VALIDATE_IP)) {
            $fallback = $candidate;
        }
    }

    return $fallback;
}

function athCrSubmitPostJson(string $url, array $payload): ?array
{
    $response = athCrSubmitHttpRequest($url, http_build_query($payload));

    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function athCrSubmitHttpRequest(string $url, ?string $postBody): ?string
{
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        if ($curl === false) {
            return null;
        }

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 8);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($curl, CURLOPT_USERAGENT, 'ArthkairaCareer/1.0');

        if ($postBody !== null) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $postBody);
            curl_setopt($curl, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded'));
        }

        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if (!is_string($body) || $status < 200 || $status >= 300) {
            return null;
        }

        return $body;
    }

    $context = stream_context_create(
        array(
            'http' => array(
                'method' => $postBody === null ? 'GET' : 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: ArthkairaCareer/1.0\r\n",
                'content' => $postBody ?? '',
                'timeout' => 8,
                'ignore_errors' => true,
            ),
            'ssl' => array(
                'verify_peer' => true,
                'verify_peer_name' => true,
            ),
        )
    );
    $body = @file_get_contents($url, false, $context);

    if (!is_string($body)) {
        return null;
    }

    $status = 0;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $headerLine) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $headerLine, $matches)) {
                $status = (int) ($matches[1] ?? 0);
                break;
            }
        }
    }

    if ($status < 200 || $status >= 300) {
        return null;
    }

    return $body;
}

function athCrSubmitEnsureApplicationTable(): string
{
    $table = vc_db_table('jmApp');

    vc_db()->exec(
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
            PRIMARY KEY (`id`),
            KEY `idx_{$table}_apply_date` (`apply_date`),
            KEY `idx_{$table}_job_title` (`job_title`),
            KEY `idx_{$table}_email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    return $table;
}

function athCrSubmitJsonError(string $message, array $errors = array(), int $status = 422): void
{
    vc_json_response(
        array(
            'success' => false,
            'message' => $message,
            'errors' => (object) $errors,
        ),
        $status
    );
}

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    athCrSubmitJsonError('Method not allowed.', array(), 405);
}

$errors = array();
$jobTitle = athCrSubmitText((string) ($_POST['job_title'] ?? ''), 255);
$firstName = athCrSubmitText((string) ($_POST['first_name'] ?? ''), 100);
$lastName = athCrSubmitText((string) ($_POST['last_name'] ?? ''), 100);
$contact = athCrSubmitText((string) ($_POST['contact'] ?? ''), 50);
$email = athCrSubmitText((string) ($_POST['email'] ?? ''), 191);
$currentLocation = athCrSubmitText((string) ($_POST['current_location'] ?? ''), 191);
$yearsExperience = athCrSubmitText((string) ($_POST['years_experience'] ?? ''), 100);
$noticePeriod = athCrSubmitText((string) ($_POST['notice_period'] ?? ''), 100);
$linkedinUrl = athCrSubmitText((string) ($_POST['linkedin_url'] ?? ''), 255);
$whyFit = athCrSubmitLongText((string) ($_POST['why_fit'] ?? ''));
$sourcePage = athCrSubmitText((string) ($_POST['source_page'] ?? ''), 100);
$captchaToken = trim((string) ($_POST['captcha_token'] ?? ''));
$jobId = (int) ($_POST['job_id'] ?? 0);
$categoryId = (int) ($_POST['category_id'] ?? 0);
$categoryName = athCrSubmitText((string) ($_POST['category_name'] ?? ''), 191);
$locationType = athCrSubmitText((string) ($_POST['location_type'] ?? ''), 100);
$jobType = athCrSubmitText((string) ($_POST['job_type'] ?? ''), 100);
$experience = athCrSubmitText((string) ($_POST['experience'] ?? ''), 100);
$jobPostDate = athCrSubmitText((string) ($_POST['job_post_date'] ?? ''), 25);

if ($jobTitle === '') {
    $errors['job_title'] = 'Job title is required.';
}

if ($firstName === '') {
    $errors['first_name'] = 'First name is required.';
}

if ($lastName === '') {
    $errors['last_name'] = 'Last name is required.';
}

if ($contact === '') {
    $errors['contact'] = 'Contact number is required.';
}

if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $errors['email'] = 'A valid email address is required.';
}

if ($currentLocation === '') {
    $errors['current_location'] = 'Current location is required.';
}

if ($yearsExperience === '') {
    $errors['years_experience'] = 'Relevant experience is required.';
}

if ($noticePeriod === '') {
    $errors['notice_period'] = 'Notice period is required.';
}

if ($whyFit === '') {
    $errors['why_fit'] = 'Please share why you are a strong fit.';
}

if ($linkedinUrl !== '' && filter_var($linkedinUrl, FILTER_VALIDATE_URL) === false) {
    $errors['linkedin_url'] = 'Please enter a valid URL.';
}

if ($captchaToken === '') {
    $errors['captcha_token'] = 'Security verification is required.';
}

$resume = $_FILES['resume'] ?? null;
if (!is_array($resume)) {
    $errors['resume'] = 'Please upload your resume.';
} else {
    $uploadError = (int) ($resume['error'] ?? UPLOAD_ERR_NO_FILE);
    $resumeSize = (int) ($resume['size'] ?? 0);
    $resumeName = (string) ($resume['name'] ?? '');
    $resumeTmp = (string) ($resume['tmp_name'] ?? '');

    if ($uploadError !== UPLOAD_ERR_OK) {
        $errors['resume'] = 'Resume upload failed. Please try again.';
    } elseif ($resumeSize <= 0) {
        $errors['resume'] = 'Resume file is empty.';
    } elseif ($resumeSize > 3 * 1024 * 1024) {
        $errors['resume'] = 'Resume file size must be 3MB or less.';
    } elseif (strtolower((string) pathinfo($resumeName, PATHINFO_EXTENSION)) !== 'pdf') {
        $errors['resume'] = 'Only PDF resumes are allowed.';
    } elseif (!is_uploaded_file($resumeTmp)) {
        $errors['resume'] = 'Uploaded resume could not be verified.';
    } else {
        $mimeType = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mimeType = (string) finfo_file($finfo, $resumeTmp);
                finfo_close($finfo);
            }
        }

        if ($mimeType !== '' && stripos($mimeType, 'pdf') === false) {
            $errors['resume'] = 'Uploaded file must be a PDF.';
        }
    }
}

if ($errors !== array()) {
    athCrSubmitJsonError('Please correct the highlighted fields and try again.', $errors, 422);
}

$apiTable = vc_db_table('api');
$apiStmt = vc_db()->prepare(
    "SELECT `site_key`, `seceret_key`, `remark` FROM `{$apiTable}` WHERE `api_name` = :api_name ORDER BY `id` ASC LIMIT 1"
);
$apiStmt->execute(array(':api_name' => 'reCAPTCHA'));
$apiRow = $apiStmt->fetch();

if (!is_array($apiRow) || trim((string) ($apiRow['seceret_key'] ?? '')) === '') {
    athCrSubmitJsonError('Career form security verification is not configured yet.', array(), 503);
}

$ipAddress = athCrSubmitIp();
$verify = athCrSubmitPostJson(
    'https://www.google.com/recaptcha/api/siteverify',
    array(
        'secret' => (string) $apiRow['seceret_key'],
        'response' => $captchaToken,
        'remoteip' => $ipAddress,
    )
);

if (!is_array($verify) || empty($verify['success'])) {
    athCrSubmitJsonError('Security verification failed. Please try again.', array('captcha_token' => 'Security verification failed.'), 422);
}

$uploadRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vc-admin' . DIRECTORY_SEPARATOR . 'vc-content' . DIRECTORY_SEPARATOR . 'resumes';
if (!is_dir($uploadRoot) && !mkdir($uploadRoot, 0775, true) && !is_dir($uploadRoot)) {
    athCrSubmitJsonError('Resume storage directory could not be created.', array(), 500);
}

$safeBase = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $firstName . '-' . $lastName . '-' . $jobTitle) ?? 'resume');
$safeBase = trim($safeBase, '-');
if ($safeBase === '') {
    $safeBase = 'resume';
}

try {
    $randomSuffix = bin2hex(random_bytes(5));
} catch (Throwable $exception) {
    $randomSuffix = substr((string) mt_rand(), 0, 10);
}

$resumeFileName = $safeBase . '-' . date('YmdHis') . '-' . $randomSuffix . '.pdf';
$resumeFilePath = $uploadRoot . DIRECTORY_SEPARATOR . $resumeFileName;
$resumeWebPath = '/vc-admin/vc-content/resumes/' . $resumeFileName;

if (!move_uploaded_file((string) $resume['tmp_name'], $resumeFilePath)) {
    athCrSubmitJsonError('Resume could not be saved. Please try again.', array('resume' => 'Resume upload failed.'), 500);
}

$otherInfoPayload = array(
    'source_page' => $sourcePage,
    'job_id' => $jobId > 0 ? $jobId : null,
    'category_id' => $categoryId > 0 ? $categoryId : null,
    'category_name' => $categoryName,
    'location_type' => $locationType,
    'job_type' => $jobType,
    'experience' => $experience,
    'job_post_date' => $jobPostDate,
    'current_location' => $currentLocation,
    'years_experience' => $yearsExperience,
    'notice_period' => $noticePeriod,
    'linkedin_url' => $linkedinUrl,
    'why_fit' => $whyFit,
    'resume_original_name' => (string) ($resume['name'] ?? ''),
    'ip_address' => $ipAddress,
    'user_agent' => athCrSubmitText((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 500),
    'recaptcha' => array(
        'api_name' => 'reCAPTCHA',
        'remark' => (string) ($apiRow['remark'] ?? ''),
        'hostname' => (string) ($verify['hostname'] ?? ''),
        'challenge_ts' => (string) ($verify['challenge_ts'] ?? ''),
    ),
);

$otherInfoJson = json_encode(
    $otherInfoPayload,
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
);

if (!is_string($otherInfoJson)) {
    @unlink($resumeFilePath);
    athCrSubmitJsonError('Application details could not be prepared.', array(), 500);
}

try {
    $table = athCrSubmitEnsureApplicationTable();
    $statement = vc_db()->prepare(
        "INSERT INTO `{$table}` (
            `job_title`,
            `first_name`,
            `last_name`,
            `contact`,
            `email`,
            `otr_info`,
            `resume`
        ) VALUES (
            :job_title,
            :first_name,
            :last_name,
            :contact,
            :email,
            :otr_info,
            :resume
        )"
    );

    $statement->execute(
        array(
            ':job_title' => $jobTitle,
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':contact' => $contact,
            ':email' => $email,
            ':otr_info' => $otherInfoJson,
            ':resume' => $resumeWebPath,
        )
    );
} catch (Throwable $exception) {
    @unlink($resumeFilePath);
    athCrSubmitJsonError('Your application could not be submitted right now. Please try again shortly.', array(), 500);
}

vc_json_response(
    array(
        'success' => true,
        'message' => 'Thank you. Your application has been submitted successfully.',
    ),
    200
);
