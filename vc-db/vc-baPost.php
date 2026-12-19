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
    $baTable = vc_db_table('ba');

    // Ensure vc_ba table exists
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `{$baTable}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `fill_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `ip_address` VARCHAR(50) NOT NULL DEFAULT '',
            `ip_info` LONGTEXT NULL,
            `form_info` LONGTEXT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_ip_address` (`ip_address`),
            KEY `idx_fill_date` (`fill_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
    );

    $honeypot = trim((string) ($_POST['company_website'] ?? ''));

    if ($honeypot !== '') {
        throw new RuntimeException('Invalid submission.', 400);
    }

    $name = vc_ba_text((string) ($_POST['name'] ?? ''), 160);
    if ($name === '') {
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $name = vc_ba_text(trim($firstName . ' ' . $lastName), 160);
    }
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $number = vc_ba_text((string) ($_POST['number'] ?? ''), 40);
    $subject = vc_ba_text((string) ($_POST['subject'] ?? ''), 180);
    $appointmentDate = trim((string) ($_POST['appointment_date'] ?? ''));
    $website = vc_ba_optional_url((string) ($_POST['website'] ?? ''));
    $message = vc_ba_multiline((string) ($_POST['message'] ?? ''), 5000);
    $pageUrl = trim((string) ($_POST['page_url'] ?? ''));
    $captchaToken = trim((string) ($_POST['captcha_token'] ?? ''));

    if ($name === '' || vc_ba_length($name) < 2) {
        throw new RuntimeException('Please enter your full name.', 422);
    }

    if ($email === false) {
        throw new RuntimeException('Please enter a valid email address.', 422);
    }

    if ($number === '' || vc_ba_length(preg_replace('/\D+/', '', $number) ?? '') < 7) {
        throw new RuntimeException('Please enter a valid phone or WhatsApp number.', 422);
    }

    if ($subject === '') {
        throw new RuntimeException('Please select a service.', 422);
    }

    if ($appointmentDate === '') {
        $appointmentDate = date('Y-m-d');
    } elseif (!vc_ba_valid_date($appointmentDate)) {
        throw new RuntimeException('Please select a valid appointment date.', 422);
    }

    if ($message === '' || vc_ba_length($message) < 10) {
        throw new RuntimeException('Please tell us about your requirement and preferred appointment details.', 422);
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

    $ipAddress = vc_ba_ip();
    $verify = vc_ba_post_json(
        'https://www.google.com/recaptcha/api/siteverify',
        array(
            'secret' => (string) $apiRow['seceret_key'],
            'response' => $captchaToken,
            'remoteip' => $ipAddress,
        )
    );

    if (!is_array($verify)) {
    throw new RuntimeException(
        'Security verification failed. Please try again.',
        422
    );
}

if (empty($verify['success'])) {
    throw new RuntimeException(
        'Security verification failed. Please try again.',
        422
    );
}

    $rateStmt = $pdo->prepare(
        "SELECT COUNT(*) AS `hit_count`, MAX(`fill_date`) AS `last_fill_date`
         FROM `{$baTable}`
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
    $ipLookup = vc_ba_ip_lookup($ipAddress);
    $agentInfo = vc_ba_agent_info($userAgent);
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
        'appointment_date' => $appointmentDate,
        'website' => $website,
        'message' => $message,
        'page_url' => $pageUrl,
        'referer' => $headers['referer'],
        'submitted_from' => SITE_URL,
    );

    $insertStmt = $pdo->prepare(
        "INSERT INTO `{$baTable}` (`ip_address`, `ip_info`, `form_info`)
         VALUES (:ip_address, :ip_info, :form_info)"
    );
    $insertStmt->execute(
        array(
            ':ip_address' => $ipAddress,
            ':ip_info' => json_encode($ipInfo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            ':form_info' => json_encode($formInfo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        )
    );

    vc_ba_try_send_notifications($pdo, $formInfo);

    vc_json_response(
        array(
            'ok' => true,
            'message' => 'Thanks for booking an appointment. We received your request successfully and our team will contact you shortly.',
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

function vc_ba_text(string $value, int $maxLength): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    return vc_ba_limit($value, $maxLength);
}

function vc_ba_multiline(string $value, int $maxLength): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", trim($value));
    $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? '';
    return vc_ba_limit($value, $maxLength);
}

function vc_ba_limit(string $value, int $maxLength): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

function vc_ba_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($value);
    }

    return strlen($value);
}

function vc_ba_optional_url(string $value): string
{
    $value = trim($value);

    if ($value === '') {
        return '';
    }

    if (!preg_match('#^https?://#i', $value)) {
        $value = 'https://' . $value;
    }

    if (filter_var($value, FILTER_VALIDATE_URL) === false) {
        throw new RuntimeException('Please enter a valid website URL.', 422);
    }

    return vc_ba_limit($value, 2048);
}

function vc_ba_valid_date(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }

    $timezone = new DateTimeZone('Asia/Kolkata');
    $selectedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);

    if (!$selectedDate instanceof DateTimeImmutable) {
        return false;
    }

    $today = new DateTimeImmutable('today', $timezone);
    return $selectedDate >= $today;
}

function vc_ba_ip(): string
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

function vc_ba_ip_lookup(string $ipAddress): array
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

    $response = vc_ba_get_json('https://ipwho.is/' . rawurlencode($ipAddress));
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

function vc_ba_agent_info(string $userAgent): array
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

function vc_ba_get_json(string $url): ?array
{
    $response = vc_ba_http_request($url, null);

    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function vc_ba_post_json(string $url, array $payload): ?array
{
    $response = vc_ba_http_request($url, http_build_query($payload));

    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function vc_ba_http_request(string $url, ?string $postBody): ?string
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
        curl_setopt($curl, CURLOPT_USERAGENT, 'ArthkairaAppointment/1.0');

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
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: ArthkairaAppointment/1.0\r\n",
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

function vc_ba_try_send_notifications(PDO $pdo, array $formInfo): void
{
    try {
        $apiTable = vc_db_table('api');
        $apiStmt = $pdo->prepare("SELECT `api_key` FROM `{$apiTable}` WHERE `id` = :id LIMIT 1");
        $apiStmt->execute(array(':id' => 2));
        $apiRow = $apiStmt->fetch();
        $smtpApiKey = trim((string) ($apiRow['api_key'] ?? ''));

        if ($smtpApiKey === '') {
            throw new RuntimeException('SMTP2GO API key is missing.');
        }

        $sender = 'no-reply@arthkaira.com.au';
        $brand = vc_ba_mail_brand();
        $detailRows = vc_ba_submission_rows($formInfo);

        $userSubject = 'Thanks for booking with Arthkaira. Our team will contact you within 24 hours';
        $userIntro = 'Thanks for booking an appointment with Arthkaira. We have received your request successfully and our team will contact you within 24 hours.';
        $userFooter = 'For your reference, here are the booking details you submitted.';
        $userHtml = vc_ba_build_mail_html(
            $brand,
            'Appointment Request Received',
            $userIntro,
            $detailRows,
            $userFooter,
            array(
                'eyebrow' => 'Booking Received',
                'highlight' => 'We appreciate your interest in Arthkaira.',
                'secondary' => 'Only the details you submitted are shown below.',
            )
        );
        $userText = vc_ba_build_mail_text(
            'Appointment request received',
            $userIntro,
            $detailRows,
            $userFooter
        );

        $adminSubject = 'Someone booked an appointment - Arthkaira';
        $adminIntro = 'A new appointment request has been submitted on the Arthkaira website. Please review the submitted details below.';
        $adminFooter = 'This notification was generated automatically from the website booking form.';
        $adminHtml = vc_ba_build_mail_html(
            $brand,
            'New Appointment Request',
            $adminIntro,
            $detailRows,
            $adminFooter,
            array(
                'eyebrow' => 'New Booking Alert',
                'highlight' => 'A visitor has submitted the Arthkaira booking form.',
                'secondary' => 'The submitted booking details are listed below.',
            )
        );
        $adminText = vc_ba_build_mail_text(
            'New appointment request',
            $adminIntro,
            $detailRows,
            $adminFooter
        );

        $userResponse = vc_ba_smtp2go_send(
            $smtpApiKey,
            array(
                'sender' => $sender,
                'to' => array((string) $formInfo['email']),
                'subject' => $userSubject,
                'html_body' => $userHtml,
                'text_body' => $userText,
            )
        );

        if (empty($userResponse['ok'])) {
            throw new RuntimeException('User email failed: ' . (string) ($userResponse['message'] ?? 'Unknown SMTP2GO error.'));
        }

        $adminResponse = vc_ba_smtp2go_send(
            $smtpApiKey,
            array(
                'sender' => $sender,
                'to' => array('info@arthkaira.com.au'),
                'cc' => array('info@jaiminmodi.com', 'kuldeep.arthkaira@gmail.com'),
                'subject' => $adminSubject,
                'html_body' => $adminHtml,
                'text_body' => $adminText,
            )
        );

        if (empty($adminResponse['ok'])) {
            throw new RuntimeException('Admin email failed: ' . (string) ($adminResponse['message'] ?? 'Unknown SMTP2GO error.'));
        }
    } catch (Throwable $exception) {
        vc_ba_log_mail_issue($exception->getMessage());
    }
}

function vc_ba_mail_brand(): array
{
    $siteUrl = rtrim(SITE_URL, '/');

    return array(
        'site_name' => SITE_NAME,
        'site_url' => $siteUrl,
        'logo_url' => $siteUrl . '/assets/img/logo22.png',
        'primary_color' => '#08418D',
        'accent_color' => '#1FA8E6',
        'shell_color' => '#F3F7FC',
        'text_color' => '#10233C',
        'muted_color' => '#63748B',
    );
}

function vc_ba_submission_rows(array $formInfo): array
{
    return array(
        'Full Name' => (string) ($formInfo['name'] ?? ''),
        'Email Address' => (string) ($formInfo['email'] ?? ''),
        'Phone / WhatsApp' => (string) ($formInfo['number'] ?? ''),
        'Selected Service' => (string) ($formInfo['subject'] ?? ''),
        'Preferred Appointment Date' => (string) ($formInfo['appointment_date'] ?? ''),
        'Website' => (string) ($formInfo['website'] ?? ''),
        'Message' => (string) ($formInfo['message'] ?? ''),
    );
}

function vc_ba_build_mail_html(array $brand, string $title, string $intro, array $rows, string $footer, array $options = array()): string
{
    $siteName = vc_ba_mail_escape((string) ($brand['site_name'] ?? SITE_NAME));
    $siteUrl = vc_ba_mail_escape((string) ($brand['site_url'] ?? SITE_URL));
    $logoUrl = vc_ba_mail_escape((string) ($brand['logo_url'] ?? ''));
    $primary = vc_ba_mail_escape((string) ($brand['primary_color'] ?? '#08418D'));
    $accent = vc_ba_mail_escape((string) ($brand['accent_color'] ?? '#1FA8E6'));
    $shell = vc_ba_mail_escape((string) ($brand['shell_color'] ?? '#F3F7FC'));
    $text = vc_ba_mail_escape((string) ($brand['text_color'] ?? '#10233C'));
    $muted = vc_ba_mail_escape((string) ($brand['muted_color'] ?? '#63748B'));
    $eyebrow = vc_ba_mail_escape((string) ($options['eyebrow'] ?? 'Arthkaira Notification'));
    $titleHtml = vc_ba_mail_escape($title);
    $introHtml = nl2br(vc_ba_mail_escape($intro));
    $highlightHtml = nl2br(vc_ba_mail_escape((string) ($options['highlight'] ?? '')));
    $secondaryHtml = nl2br(vc_ba_mail_escape((string) ($options['secondary'] ?? '')));
    $footerHtml = nl2br(vc_ba_mail_escape($footer));

    $rowHtml = '';
    foreach ($rows as $label => $value) {
        $cleanValue = trim((string) $value);
        if ($cleanValue === '') {
            continue;
        }

        $escapedLabel = vc_ba_mail_escape((string) $label);
        $escapedValue = nl2br(vc_ba_mail_escape($cleanValue));
        $rowHtml .=
            '<tr>' .
                '<td style="padding:12px 14px;border-bottom:1px solid #E4ECF5;width:32%;font-size:13px;font-weight:700;color:' . $primary . ';vertical-align:top;">' . $escapedLabel . '</td>' .
                '<td style="padding:12px 14px;border-bottom:1px solid #E4ECF5;font-size:13px;line-height:1.7;color:' . $text . ';vertical-align:top;">' . $escapedValue . '</td>' .
            '</tr>';
    }

    if ($rowHtml === '') {
        $rowHtml =
            '<tr>' .
                '<td style="padding:12px 14px;font-size:13px;line-height:1.7;color:' . $text . ';" colspan="2">No submission details were available.</td>' .
            '</tr>';
    }

    return '<!DOCTYPE html>' .
        '<html lang="en">' .
        '<head>' .
            '<meta charset="UTF-8">' .
            '<meta name="viewport" content="width=device-width, initial-scale=1.0">' .
            '<title>' . $titleHtml . '</title>' .
        '</head>' .
        '<body style="margin:0;padding:24px 12px;background:#EDF4FB;font-family:Arial,Helvetica,sans-serif;color:' . $text . ';">' .
            '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:680px;margin:0 auto;background:#FFFFFF;border-radius:24px;overflow:hidden;border:1px solid #D8E7F5;box-shadow:0 20px 48px rgba(8,65,141,0.14);">' .
                '<tr>' .
                    '<td style="padding:0;background:linear-gradient(135deg,' . $primary . ' 0%,' . $accent . ' 100%);">' .
                        '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">' .
                            '<tr>' .
                                '<td style="padding:28px 28px 22px;">' .
                                    '<div style="display:inline-block;padding:7px 12px;border-radius:999px;background:rgba(255,255,255,0.16);color:#FFFFFF;font-size:11px;font-weight:700;letter-spacing:0.14em;text-transform:uppercase;">' . $eyebrow . '</div>' .
                                    '<div style="padding-top:18px;">' .
                                        '<a href="' . $siteUrl . '" target="_blank" rel="noopener" style="display:inline-block;text-decoration:none;">' .
                                            '<img src="' . $logoUrl . '" alt="' . $siteName . '" style="display:block;max-width:190px;width:100%;height:auto;border:0;">' .
                                        '</a>' .
                                    '</div>' .
                                    '<h1 style="margin:22px 0 10px;font-size:30px;line-height:1.2;color:#FFFFFF;font-weight:800;">' . $titleHtml . '</h1>' .
                                    '<p style="margin:0;font-size:15px;line-height:1.8;color:rgba(255,255,255,0.95);">' . $introHtml . '</p>' .
                                '</td>' .
                            '</tr>' .
                        '</table>' .
                    '</td>' .
                '</tr>' .
                '<tr>' .
                    '<td style="padding:26px 28px 30px;background:' . $shell . ';">' .
                        ($highlightHtml !== '' ? '<div style="padding:16px 18px;border-radius:18px;background:#FFFFFF;border:1px solid #D9E9F7;color:' . $text . ';font-size:14px;line-height:1.7;font-weight:600;">' . $highlightHtml . '</div>' : '') .
                        ($secondaryHtml !== '' ? '<p style="margin:16px 0 0;font-size:14px;line-height:1.8;color:' . $muted . ';">' . $secondaryHtml . '</p>' : '') .
                        '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-top:22px;background:#FFFFFF;border:1px solid #D8E7F5;border-radius:20px;overflow:hidden;">' .
                            '<tr>' .
                                '<td style="padding:16px 18px;background:linear-gradient(180deg,#F7FBFF,#EFF6FD);border-bottom:1px solid #D8E7F5;font-size:15px;font-weight:800;color:' . $primary . ';letter-spacing:0.06em;text-transform:uppercase;">Submitted Details</td>' .
                            '</tr>' .
                            $rowHtml .
                        '</table>' .
                        '<p style="margin:22px 0 0;font-size:13px;line-height:1.8;color:' . $muted . ';">' . $footerHtml . '</p>' .
                    '</td>' .
                '</tr>' .
                '<tr>' .
                    '<td style="padding:18px 28px 24px;background:#FFFFFF;border-top:1px solid #E4ECF5;">' .
                        '<p style="margin:0;font-size:12px;line-height:1.7;color:' . $muted . ';">' .
                            'This email was sent by ' . $siteName . '. Visit <a href="' . $siteUrl . '" target="_blank" rel="noopener" style="color:' . $primary . ';text-decoration:none;font-weight:700;">' . $siteUrl . '</a> for more information.' .
                        '</p>' .
                    '</td>' .
                '</tr>' .
            '</table>' .
        '</body>' .
        '</html>';
}

function vc_ba_build_mail_text(string $title, string $intro, array $rows, string $footer): string
{
    $lines = array($title, '', $intro, '', 'Submitted Details:');

    foreach ($rows as $label => $value) {
        $cleanValue = trim((string) $value);
        if ($cleanValue === '') {
            continue;
        }

        $lines[] = $label . ': ' . preg_replace("/\s+/", ' ', str_replace(array("\r\n", "\r", "\n"), ' ', $cleanValue));
    }

    $lines[] = '';
    $lines[] = $footer;
    $lines[] = '';
    $lines[] = 'Arthkaira';
    $lines[] = rtrim(SITE_URL, '/');

    return implode("\n", $lines);
}

function vc_ba_smtp2go_send(string $apiKey, array $payload): array
{
    $response = vc_ba_post_json_api(
        'https://api.smtp2go.com/v3/email/send',
        $payload,
        array(
            'X-Smtp2go-Api-Key: ' . $apiKey,
            'Accept: application/json',
        )
    );

    if (!is_array($response)) {
        return array(
            'ok' => false,
            'message' => 'No response from SMTP2GO.',
        );
    }

    $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
    $succeeded = (int) ($data['succeeded'] ?? 0);
    $failed = (int) ($data['failed'] ?? 0);

    if ($succeeded >= 1 && $failed === 0) {
        return array(
            'ok' => true,
            'message' => '',
        );
    }

    return array(
        'ok' => false,
        'message' => (string) ($data['error'] ?? $data['error_code'] ?? 'SMTP2GO rejected the request.'),
    );
}

function vc_ba_post_json_api(string $url, array $payload, array $headers = array()): ?array
{
    $response = vc_ba_http_json_request($url, $payload, $headers);
    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function vc_ba_http_json_request(string $url, array $payload, array $headers = array()): ?string
{
    $jsonBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($jsonBody)) {
        return null;
    }

    $requestHeaders = array_merge(
        array(
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: ArthkairaBookAppointment/1.0',
        ),
        $headers
    );

    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        if ($curl === false) {
            return null;
        }

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 12);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $jsonBody);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $requestHeaders);

        $body = curl_exec($curl);
        curl_close($curl);

        if (!is_string($body) || $body === '') {
            return null;
        }

        return $body;
    }

    $context = stream_context_create(
        array(
            'http' => array(
                'method' => 'POST',
                'header' => implode("\r\n", $requestHeaders) . "\r\n",
                'content' => $jsonBody,
                'timeout' => 12,
                'ignore_errors' => true,
            ),
            'ssl' => array(
                'verify_peer' => true,
                'verify_peer_name' => true,
            ),
        )
    );

    $body = @file_get_contents($url, false, $context);
    if (!is_string($body) || $body === '') {
        return null;
    }

    return $body;
}

function vc_ba_mail_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function vc_ba_log_mail_issue(string $message): void
{
    error_log('[vc-baPost][SMTP2GO] ' . $message);
}
