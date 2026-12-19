<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once dirname(__DIR__) . '/vc-includes/aly/aly-lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    vc_json_response(array('ok' => false, 'message' => 'Method not allowed.'), 405);
}

$rawBody = file_get_contents('php://input');

if (!is_string($rawBody) || $rawBody === '') {
    vc_json_response(array('ok' => false, 'message' => 'Empty payload.'), 422);
}

if (strlen($rawBody) > 20000) {
    vc_json_response(array('ok' => false, 'message' => 'Payload too large.'), 413);
}

$payload = json_decode($rawBody, true);

if (!is_array($payload)) {
    vc_json_response(array('ok' => false, 'message' => 'Invalid JSON payload.'), 422);
}

$eventType = strtolower(trim((string) ($payload['event_type'] ?? '')));
$allowedEvents = array('page_view', 'heartbeat', 'page_exit');

if (!in_array($eventType, $allowedEvents, true)) {
    vc_json_response(array('ok' => false, 'message' => 'Unsupported event.'), 422);
}

$userAgent = substr(trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 500);

if ($userAgent !== '' && vcAlyLooksLikeBot($userAgent)) {
    vc_json_response(array('ok' => true, 'ignored' => true));
}

function vcAlyPayloadValue(array $payload, string $key, int $maxLength = 255): string
{
    $value = trim((string) ($payload[$key] ?? ''));

    if ($value === '') {
        return '';
    }

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }

    return substr($value, 0, $maxLength);
}

function vcAlyValidId(string $value): bool
{
    return (bool) preg_match('/^[a-z0-9-]{8,64}$/i', $value);
}

$viewUuid = vcAlyPayloadValue($payload, 'view_uuid', 64);
$visitorId = vcAlyPayloadValue($payload, 'visitor_id', 64);
$sessionId = vcAlyPayloadValue($payload, 'session_id', 64);

if (!vcAlyValidId($viewUuid) || !vcAlyValidId($visitorId) || !vcAlyValidId($sessionId)) {
    vc_json_response(array('ok' => false, 'message' => 'Invalid visitor/session identifiers.'), 422);
}

$pageUrl = vcAlyPayloadValue($payload, 'page_url', 500);
$pagePath = vcAlyPayloadValue($payload, 'page_path', 255);
$pageQuery = vcAlyPayloadValue($payload, 'page_query', 255);
$pageTitle = vcAlyPayloadValue($payload, 'page_title', 255);
$referrerUrl = vcAlyPayloadValue($payload, 'referrer_url', 500);
$languageCode = vcAlyPayloadValue($payload, 'language_code', 20);
$timezoneName = vcAlyPayloadValue($payload, 'timezone_name', 80);
$screenWidth = (int) ($payload['screen_width'] ?? 0);
$screenHeight = (int) ($payload['screen_height'] ?? 0);
$durationSeconds = max(0, (int) ($payload['duration_seconds'] ?? 0));

if ($pageUrl === '' || !vcAlyIsAllowedUrl($pageUrl)) {
    vc_json_response(array('ok' => false, 'message' => 'Page URL not allowed.'), 422);
}

$pageUrl = vcAlyAbsoluteUrl($pageUrl);
$pagePath = $pagePath !== '' ? $pagePath : ((string) parse_url($pageUrl, PHP_URL_PATH) ?: '/');
$pageQuery = $pageQuery !== '' ? $pageQuery : ((string) parse_url($pageUrl, PHP_URL_QUERY) ?: '');

$utm = array(
    'utm_source' => vcAlyPayloadValue($payload, 'utm_source', 120),
    'utm_medium' => vcAlyPayloadValue($payload, 'utm_medium', 120),
    'utm_campaign' => vcAlyPayloadValue($payload, 'utm_campaign', 191),
    'utm_term' => vcAlyPayloadValue($payload, 'utm_term', 191),
    'utm_content' => vcAlyPayloadValue($payload, 'utm_content', 191),
);

$traffic = vcAlyTrafficSource($referrerUrl, $utm);
$countryCode = vcAlyCountryCode($languageCode);
$countryName = vcAlyCountryName($countryCode);
$ipAddress = vcAlyClientIp();
$deviceType = vcAlyDeviceType($userAgent);
$browserName = vcAlyBrowserName($userAgent);
$osName = vcAlyOsName($userAgent);
$referrerHost = vcAlyReferrerHost($referrerUrl);

try {
    $pdo = vc_db();
    vcAlyEnsureTable($pdo);
    $table = vcAlyTable();

    if ($eventType === 'page_view') {
        $statement = $pdo->prepare(
            "INSERT INTO `{$table}` (
                `view_uuid`,
                `visitor_id`,
                `session_id`,
                `started_at`,
                `last_seen_at`,
                `ended_at`,
                `duration_seconds`,
                `heartbeat_count`,
                `is_active`,
                `page_url`,
                `page_path`,
                `page_query`,
                `page_title`,
                `referrer_url`,
                `referrer_host`,
                `traffic_source`,
                `traffic_medium`,
                `utm_source`,
                `utm_medium`,
                `utm_campaign`,
                `utm_term`,
                `utm_content`,
                `ip_address`,
                `country_code`,
                `country_name`,
                `device_type`,
                `browser_name`,
                `os_name`,
                `language_code`,
                `timezone_name`,
                `screen_width`,
                `screen_height`,
                `user_agent`
            ) VALUES (
                :view_uuid,
                :visitor_id,
                :session_id,
                NOW(),
                NOW(),
                NULL,
                :duration_seconds,
                0,
                1,
                :page_url,
                :page_path,
                :page_query,
                :page_title,
                :referrer_url,
                :referrer_host,
                :traffic_source,
                :traffic_medium,
                :utm_source,
                :utm_medium,
                :utm_campaign,
                :utm_term,
                :utm_content,
                :ip_address,
                :country_code,
                :country_name,
                :device_type,
                :browser_name,
                :os_name,
                :language_code,
                :timezone_name,
                :screen_width,
                :screen_height,
                :user_agent
            )
            ON DUPLICATE KEY UPDATE
                `last_seen_at` = NOW(),
                `ended_at` = NULL,
                `duration_seconds` = GREATEST(`duration_seconds`, VALUES(`duration_seconds`)),
                `is_active` = 1,
                `page_title` = VALUES(`page_title`),
                `screen_width` = VALUES(`screen_width`),
                `screen_height` = VALUES(`screen_height`),
                `timezone_name` = VALUES(`timezone_name`),
                `language_code` = VALUES(`language_code`)"
        );
    } else {
        $statement = $pdo->prepare(
            "UPDATE `{$table}` SET
                `last_seen_at` = NOW(),
                `ended_at` = " . ($eventType === 'page_exit' ? 'NOW()' : 'NULL') . ",
                `duration_seconds` = GREATEST(`duration_seconds`, :duration_seconds),
                `heartbeat_count` = CASE
                    WHEN :heartbeat_increment = 1 THEN LEAST(`heartbeat_count` + 1, 65535)
                    ELSE `heartbeat_count`
                END,
                `is_active` = :is_active,
                `page_title` = :page_title,
                `screen_width` = :screen_width,
                `screen_height` = :screen_height,
                `timezone_name` = :timezone_name,
                `language_code` = :language_code
            WHERE `view_uuid` = :view_uuid AND `session_id` = :session_id
            LIMIT 1"
        );
    }

    $params = array(
        ':view_uuid' => $viewUuid,
        ':visitor_id' => $visitorId,
        ':session_id' => $sessionId,
        ':duration_seconds' => $durationSeconds,
        ':page_url' => $pageUrl,
        ':page_path' => $pagePath,
        ':page_query' => $pageQuery,
        ':page_title' => $pageTitle,
        ':referrer_url' => $referrerUrl,
        ':referrer_host' => $referrerHost,
        ':traffic_source' => $traffic['source'],
        ':traffic_medium' => $traffic['medium'],
        ':utm_source' => $utm['utm_source'],
        ':utm_medium' => $utm['utm_medium'],
        ':utm_campaign' => $utm['utm_campaign'],
        ':utm_term' => $utm['utm_term'],
        ':utm_content' => $utm['utm_content'],
        ':ip_address' => $ipAddress,
        ':country_code' => $countryCode,
        ':country_name' => $countryName,
        ':device_type' => $deviceType,
        ':browser_name' => $browserName,
        ':os_name' => $osName,
        ':language_code' => $languageCode,
        ':timezone_name' => $timezoneName,
        ':screen_width' => max(0, min($screenWidth, 8192)),
        ':screen_height' => max(0, min($screenHeight, 8192)),
        ':user_agent' => $userAgent,
    );

    if ($eventType === 'page_view') {
        $params = array_intersect_key(
            $params,
            array(
                ':view_uuid' => true,
                ':visitor_id' => true,
                ':session_id' => true,
                ':duration_seconds' => true,
                ':page_url' => true,
                ':page_path' => true,
                ':page_query' => true,
                ':page_title' => true,
                ':referrer_url' => true,
                ':referrer_host' => true,
                ':traffic_source' => true,
                ':traffic_medium' => true,
                ':utm_source' => true,
                ':utm_medium' => true,
                ':utm_campaign' => true,
                ':utm_term' => true,
                ':utm_content' => true,
                ':ip_address' => true,
                ':country_code' => true,
                ':country_name' => true,
                ':device_type' => true,
                ':browser_name' => true,
                ':os_name' => true,
                ':language_code' => true,
                ':timezone_name' => true,
                ':screen_width' => true,
                ':screen_height' => true,
                ':user_agent' => true,
            )
        );
    } else {
        $params[':heartbeat_increment'] = $eventType === 'heartbeat' ? 1 : 0;
        $params[':is_active'] = $eventType === 'page_exit' ? 0 : 1;
        $params = array_intersect_key(
            $params,
            array(
                ':view_uuid' => true,
                ':session_id' => true,
                ':duration_seconds' => true,
                ':heartbeat_increment' => true,
                ':is_active' => true,
                ':page_title' => true,
                ':screen_width' => true,
                ':screen_height' => true,
                ':timezone_name' => true,
                ':language_code' => true,
            )
        );
    }

    $statement->execute($params);
} catch (Throwable $exception) {
    error_log('[vc-analytics] ' . $exception->getMessage());
    vc_json_response(array('ok' => false, 'message' => 'Analytics capture failed.'), 500);
}

vc_json_response(array('ok' => true));
