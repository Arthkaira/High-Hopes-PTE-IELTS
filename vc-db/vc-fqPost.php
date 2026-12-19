<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}
require_once __DIR__ . '/vc-config.php';

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    vc_json_response(
        array(
            'ok' => false,
            'message' => 'Invalid request method.',
        ),
        405
    );
}

try {
    $pdo = vc_db();
    $apiTable = vc_db_table('api');
    $fqTable = vc_db_table('fq');

    $honeypot = trim((string) ($_POST['company_website'] ?? ''));

    if ($honeypot !== '') {
        throw new RuntimeException('Invalid submission.', 400);
    }

    $name = vc_fq_text((string) ($_POST['name'] ?? ''), 160);
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $number = vc_fq_text((string) ($_POST['number'] ?? ''), 40);
    $subject = vc_fq_text((string) ($_POST['subject'] ?? 'FAQ Enquiry'), 180);
    $message = vc_fq_multiline((string) ($_POST['message'] ?? ''), 5000);
    $pageUrl = trim((string) ($_POST['page_url'] ?? ''));
    $captchaToken = trim((string) ($_POST['captcha_token'] ?? ''));

    if ($name === '' || vc_fq_length($name) < 2) {
        throw new RuntimeException('Please enter your full name.', 422);
    }

    if ($email === false) {
        throw new RuntimeException('Please enter a valid email address.', 422);
    }

    if ($number === '' || vc_fq_length(preg_replace('/\D+/', '', $number) ?? '') < 7) {
        throw new RuntimeException('Please enter a valid phone number.', 422);
    }

    if ($subject === '') {
        throw new RuntimeException('Please enter a valid subject.', 422);
    }

    if ($message === '' || vc_fq_length($message) < 10) {
        throw new RuntimeException('Please enter your message.', 422);
    }

    if ($captchaToken === '') {
        throw new RuntimeException('Security verification is required.', 422);
    }

    $apiStmt = $pdo->prepare("SELECT `site_key`, `seceret_key`, `other_key`, `remark` FROM `{$apiTable}` WHERE `api_name` = :api_name ORDER BY `id` ASC LIMIT 1");
    $apiStmt->execute(array(':api_name' => 'reCAPTCHA'));
    $apiRow = $apiStmt->fetch();

    if (!is_array($apiRow) || trim((string) ($apiRow['seceret_key'] ?? '')) === '') {
        throw new RuntimeException('Security verification is not configured.', 503);
    }

    $ipAddress = vc_fq_ip();
    $verify = vc_fq_post_json(
        'https://www.google.com/recaptcha/api/siteverify',
        array(
            'secret' => (string) $apiRow['seceret_key'],
            'response' => $captchaToken,
            'remoteip' => $ipAddress,
        )
    );

    if (!is_array($verify) || empty($verify['success'])) {
        throw new RuntimeException('Security verification failed. Please try again.', 422);
    }

    $rateStmt = $pdo->prepare(
        "SELECT COUNT(*) AS `hit_count`, MAX(`fill_date`) AS `last_fill_date`
         FROM `{$fqTable}`
         WHERE `ip_address` = :ip_address
           AND `fill_date` >= (NOW() - INTERVAL 15 MINUTE)"
    );
    $rateStmt->execute(array(':ip_address' => $ipAddress));
    $rateData = $rateStmt->fetch() ?: array();
    $hitCount = (int) ($rateData['hit_count'] ?? 0);
    $lastFillDate = (string) ($rateData['last_fill_date'] ?? '');

    if ($hitCount >= 5) {
        throw new RuntimeException('Too many submissions detected. Please try again after some time.', 429);
    }

    if ($lastFillDate !== '') {
        $lastTimestamp = strtotime($lastFillDate);
        if ($lastTimestamp !== false && (time() - $lastTimestamp) < 20) {
            throw new RuntimeException('Please wait a few seconds before submitting again.', 429);
        }
    }

    $userAgent = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $ipLookup = vc_fq_ip_lookup($ipAddress);
    $agentInfo = vc_fq_agent_info($userAgent);
    $headers = array(
        'accept' => trim((string) ($_SERVER['HTTP_ACCEPT'] ?? '')),
        'accept_language' => trim((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')),
        'sec_ch_ua' => trim((string) ($_SERVER['HTTP_SEC_CH_UA'] ?? '')),
        'sec_ch_ua_mobile' => trim((string) ($_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? '')),
        'sec_ch_ua_platform' => trim((string) ($_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? '')),
        'referer' => trim((string) ($_SERVER['HTTP_REFERER'] ?? '')),
    );

    $ipInfo = array(
        'ip_address' => $ipAddress,
        'location' => $ipLookup,
        'system' => array(
            'browser' => $agentInfo['browser'],
            'browser_version' => $agentInfo['browser_version'],
            'operating_system' => $agentInfo['operating_system'],
            'device_type' => $agentInfo['device_type'],
            'user_agent' => $userAgent,
        ),
        'headers' => $headers,
        'recaptcha' => array(
            'api_name' => 'reCAPTCHA',
            'remark' => (string) ($apiRow['remark'] ?? ''),
            'hostname' => (string) ($verify['hostname'] ?? ''),
            'challenge_ts' => (string) ($verify['challenge_ts'] ?? ''),
        ),
    );

    $formInfo = array(
        'name' => $name,
        'email' => $email,
        'number' => $number,
        'subject' => $subject,
        'message' => $message,
        'page_url' => $pageUrl,
        'referer' => $headers['referer'],
        'submitted_from' => SITE_URL,
    );

    $insertStmt = $pdo->prepare(
        "INSERT INTO `{$fqTable}` (`ip_address`, `ip_info`, `form_info`)
         VALUES (:ip_address, :ip_info, :form_info)"
    );
    $insertStmt->execute(
        array(
            ':ip_address' => $ipAddress,
            ':ip_info' => json_encode($ipInfo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            ':form_info' => json_encode($formInfo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        )
    );

    vc_json_response(
        array(
            'ok' => true,
            'message' => 'Thanks for your question. We received your FAQ enquiry successfully and our team will get back to you shortly.',
        )
    );
} catch (Throwable $exception) {
    $status = (int) $exception->getCode();
    if ($status < 400 || $status > 599) {
        $status = 400;
    }

    vc_json_response(
        array(
            'ok' => false,
            'message' => $exception->getMessage(),
        ),
        $status
    );
}

function vc_fq_text(string $value, int $maxLength): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    return vc_fq_limit($value, $maxLength);
}

function vc_fq_multiline(string $value, int $maxLength): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", trim($value));
    $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? '';
    return vc_fq_limit($value, $maxLength);
}

function vc_fq_limit(string $value, int $maxLength): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

function vc_fq_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($value);
    }

    return strlen($value);
}

function vc_fq_ip(): string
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

function vc_fq_ip_lookup(string $ipAddress): array
{
    $location = array(
        'address' => '',
        'city' => '',
        'region' => '',
        'country' => '',
        'country_code' => '',
        'postal' => '',
        'latitude' => '',
        'longitude' => '',
        'timezone' => '',
        'isp' => '',
        'organization' => '',
    );

    if (!filter_var($ipAddress, FILTER_VALIDATE_IP) || !filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return $location;
    }

    $response = vc_fq_get_json('https://ipwho.is/' . rawurlencode($ipAddress));
    if (!is_array($response) || empty($response['success'])) {
        return $location;
    }

    $city = trim((string) ($response['city'] ?? ''));
    $region = trim((string) ($response['region'] ?? ''));
    $country = trim((string) ($response['country'] ?? ''));
    $addressParts = array_filter(array($city, $region, $country), static fn($item): bool => $item !== '');

    $location['address'] = implode(', ', $addressParts);
    $location['city'] = $city;
    $location['region'] = $region;
    $location['country'] = $country;
    $location['country_code'] = trim((string) ($response['country_code'] ?? ''));
    $location['postal'] = trim((string) ($response['postal'] ?? ''));
    $location['latitude'] = (string) ($response['latitude'] ?? '');
    $location['longitude'] = (string) ($response['longitude'] ?? '');
    $timezone = '';
    if (isset($response['timezone']) && is_array($response['timezone'])) {
        $timezone = trim((string) ($response['timezone']['id'] ?? ''));
    } else {
        $timezone = trim((string) ($response['timezone'] ?? ''));
    }

    $connection = isset($response['connection']) && is_array($response['connection']) ? $response['connection'] : array();

    $location['timezone'] = $timezone;
    $location['isp'] = trim((string) ($connection['isp'] ?? ''));
    $location['organization'] = trim((string) ($connection['org'] ?? ''));

    return $location;
}

function vc_fq_agent_info(string $userAgent): array
{
    $browser = 'Unknown';
    $browserVersion = '';
    $operatingSystem = 'Unknown';
    $deviceType = 'Desktop';

    $browserMap = array(
        'Edg' => 'Microsoft Edge',
        'OPR' => 'Opera',
        'Chrome' => 'Google Chrome',
        'Firefox' => 'Mozilla Firefox',
        'Safari' => 'Safari',
        'MSIE' => 'Internet Explorer',
        'Trident' => 'Internet Explorer',
    );

    foreach ($browserMap as $token => $label) {
        if (stripos($userAgent, $token) === false) {
            continue;
        }

        $browser = $label;
        if (preg_match('/' . preg_quote($token, '/') . '[\/ ]([0-9\.]+)/i', $userAgent, $matches)) {
            $browserVersion = (string) ($matches[1] ?? '');
        } elseif ($token === 'Trident' && preg_match('/rv:([0-9\.]+)/i', $userAgent, $matches)) {
            $browserVersion = (string) ($matches[1] ?? '');
        }
        break;
    }

    $osMap = array(
        'Windows NT 10.0' => 'Windows 10/11',
        'Windows NT 6.3' => 'Windows 8.1',
        'Windows NT 6.2' => 'Windows 8',
        'Windows NT 6.1' => 'Windows 7',
        'Mac OS X' => 'macOS',
        'Android' => 'Android',
        'iPhone' => 'iPhone iOS',
        'iPad' => 'iPadOS',
        'Linux' => 'Linux',
    );

    foreach ($osMap as $token => $label) {
        if (stripos($userAgent, $token) !== false) {
            $operatingSystem = $label;
            break;
        }
    }

    if (preg_match('/ipad|tablet/i', $userAgent)) {
        $deviceType = 'Tablet';
    } elseif (preg_match('/mobile|iphone|android/i', $userAgent)) {
        $deviceType = 'Mobile';
    }

    return array(
        'browser' => $browser,
        'browser_version' => $browserVersion,
        'operating_system' => $operatingSystem,
        'device_type' => $deviceType,
    );
}

function vc_fq_get_json(string $url): ?array
{
    $response = vc_fq_http_request($url, null);

    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function vc_fq_post_json(string $url, array $payload): ?array
{
    $response = vc_fq_http_request($url, http_build_query($payload));

    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function vc_fq_http_request(string $url, ?string $postBody): ?string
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
        curl_setopt($curl, CURLOPT_USERAGENT, 'ArthkairaFaq/1.0');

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
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: ArthkairaFaq/1.0\r\n",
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
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
        $status = (int) $matches[1];
    }

    if ($status < 200 || $status >= 300) {
        return null;
    }

    return $body;
}
