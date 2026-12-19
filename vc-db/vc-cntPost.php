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
    $cntTable = vc_db_table('cnt');

    // Ensure vc_cnt table exists
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `{$cntTable}` (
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

    $name = vc_cnt_text((string) ($_POST['name'] ?? ''), 160);
    if ($name === '') {
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $name = vc_cnt_text(trim($firstName . ' ' . $lastName), 160);
    }
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $number = vc_cnt_text((string) ($_POST['number'] ?? ''), 40);
    $subject = vc_cnt_text((string) ($_POST['subject'] ?? ''), 180);
    $message = vc_cnt_multiline((string) ($_POST['message'] ?? ''), 5000);
    $pageUrl = trim((string) ($_POST['page_url'] ?? ''));
    $captchaToken = trim((string) ($_POST['captcha_token'] ?? ''));

    if ($name === '' || vc_cnt_length($name) < 2) {
        throw new RuntimeException('Please enter your full name.', 422);
    }

    if ($email === false) {
        throw new RuntimeException('Please enter a valid email address.', 422);
    }

    if ($number === '' || vc_cnt_length(preg_replace('/\D+/', '', $number) ?? '') < 7) {
        throw new RuntimeException('Please enter a valid phone or WhatsApp number.', 422);
    }

    if ($subject === '') {
        throw new RuntimeException('Please enter a subject.', 422);
    }

    if ($message === '' || vc_cnt_length($message) < 10) {
        throw new RuntimeException('Please tell us about your requirement.', 422);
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

$secretKey = trim((string) ($apiRow['seceret_key'] ?? ''));

$ipAddress = vc_cnt_ip();

$verify = vc_cnt_post_json(
    'https://www.google.com/recaptcha/api/siteverify',
    array(
        'secret'   => $secretKey,
        'response' => $captchaToken,
        'remoteip' => $ipAddress,
    )
);

    if (empty($verify['success'])) {
        throw new RuntimeException(
            'Security verification failed. Please try again.',
            422
        );
    }

    $rateStmt = $pdo->prepare(
        "SELECT COUNT(*) AS `hit_count`, MAX(`fill_date`) AS `last_fill_date`
         FROM `{$cntTable}`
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
    $ipLookup = vc_cnt_ip_lookup($ipAddress);
    $agentInfo = vc_cnt_agent_info($userAgent);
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
        "INSERT INTO `{$cntTable}` (`ip_address`, `ip_info`, `form_info`)
         VALUES (:ip_address, :ip_info, :form_info)"
    );
    $insertStmt->execute(
        array(
            ':ip_address' => $ipAddress,
            ':ip_info' => json_encode($ipInfo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            ':form_info' => json_encode($formInfo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        )
    );

    vc_cnt_try_send_notifications($pdo, $formInfo, $ipInfo);

    vc_json_response(
        array(
            'ok' => true,
            'message' => 'Thanks for contacting us. We received your enquiry successfully and our team will get back to you shortly.',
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

function vc_cnt_text(string $value, int $maxLength): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    return vc_cnt_limit($value, $maxLength);
}

function vc_cnt_multiline(string $value, int $maxLength): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", trim($value));
    $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? '';
    return vc_cnt_limit($value, $maxLength);
}

function vc_cnt_limit(string $value, int $maxLength): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

function vc_cnt_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($value);
    }

    return strlen($value);
}

function vc_cnt_ip(): string
{
    $candidates = array(
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        $_SERVER['HTTP_CLIENT_IP'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '',
    );

    foreach ($candidates as $candidate) {
        if ($candidate === '') {
            continue;
        }

        $parts = explode(',', $candidate);
        foreach ($parts as $part) {
            $ip = trim($part);
            if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                return $ip;
            }
        }
    }

    return '127.0.0.1';
}

function vc_cnt_ip_lookup(string $ipAddress): array
{
    $fallback = array(
        'ip' => $ipAddress,
        'city' => 'Unavailable',
        'region' => 'Unavailable',
        'country' => 'Unavailable',
        'org' => 'Unavailable',
        'postal' => 'Unavailable',
        'timezone' => 'Unavailable',
        'address' => 'Unavailable',
    );

    if ($ipAddress === '127.0.0.1' || str_starts_with($ipAddress, '192.168.') || str_starts_with($ipAddress, '10.')) {
        return $fallback;
    }

    $data = vc_cnt_get_json('https://ipapi.co/' . rawurlencode($ipAddress) . '/json/');
    if (!is_array($data) || !empty($data['error'])) {
        return $fallback;
    }

    $city = (string) ($data['city'] ?? '');
    $region = (string) ($data['region'] ?? '');
    $country = (string) ($data['country_name'] ?? '');
    $parts = array_filter(array($city, $region, $country));

    return array(
        'ip' => $ipAddress,
        'city' => $city ?: 'Unavailable',
        'region' => $region ?: 'Unavailable',
        'country' => $country ?: 'Unavailable',
        'org' => (string) ($data['org'] ?? 'Unavailable'),
        'postal' => (string) ($data['postal'] ?? 'Unavailable'),
        'timezone' => (string) ($data['timezone'] ?? 'Unavailable'),
        'address' => $parts ? implode(', ', $parts) : 'Unavailable',
    );
}

function vc_cnt_agent_info(string $userAgent): array
{
    $browser = 'Unknown';
    $version = 'Unknown';
    $os = 'Unknown';
    $device = 'Desktop';

    if ($userAgent === '') {
        return array(
            'browser' => $browser,
            'browser_version' => $version,
            'operating_system' => $os,
            'device_type' => $device,
        );
    }

    if (preg_match('/Edg\/([0-9\.]+)/i', $userAgent, $m)) {
        $browser = 'Edge';
        $version = $m[1];
    } elseif (preg_match('/Chrome\/([0-9\.]+)/i', $userAgent, $m)) {
        $browser = 'Chrome';
        $version = $m[1];
    } elseif (preg_match('/Firefox\/([0-9\.]+)/i', $userAgent, $m)) {
        $browser = 'Firefox';
        $version = $m[1];
    } elseif (preg_match('/Safari\/([0-9\.]+)/i', $userAgent, $m)) {
        $browser = 'Safari';
        if (preg_match('/Version\/([0-9\.]+)/i', $userAgent, $m2)) {
            $version = $m2[1];
        }
    }

    if (preg_match('/Windows NT 10\.0/i', $userAgent)) {
        $os = 'Windows 10/11';
    } elseif (preg_match('/Windows/i', $userAgent)) {
        $os = 'Windows';
    } elseif (preg_match('/Mac OS X/i', $userAgent)) {
        $os = 'macOS';
    } elseif (preg_match('/Android/i', $userAgent)) {
        $os = 'Android';
        $device = 'Mobile';
    } elseif (preg_match('/iPhone|iPad|iPod/i', $userAgent)) {
        $os = 'iOS';
        $device = preg_match('/iPad/i', $userAgent) ? 'Tablet' : 'Mobile';
    } elseif (preg_match('/Linux/i', $userAgent)) {
        $os = 'Linux';
    }

    return array(
        'browser' => $browser,
        'browser_version' => $version,
        'operating_system' => $os,
        'device_type' => $device,
    );
}

function vc_cnt_try_send_notifications(PDO $pdo, array $formInfo, array $ipInfo): void
{
    try {
        $apiTable = vc_db_table('api');
        $apiStmt = $pdo->prepare("SELECT * FROM `{$apiTable}` WHERE `id` = :id LIMIT 1");
        $apiStmt->execute(array(':id' => 2));
        $apiRow = $apiStmt->fetch();
        $smtpApiKey = is_array($apiRow) ? trim((string) ($apiRow['api_key'] ?? $apiRow['seceret_key'] ?? $apiRow['other_key'] ?? '')) : '';

        if ($smtpApiKey === '') {
            throw new RuntimeException('SMTP2GO API key is missing.');
        }

        $sender = 'no-reply@arthkaira.com.au';
        $brand = vc_cnt_mail_brand();
        $detailRows = vc_cnt_submission_rows($formInfo);
        $submittedAt = date('j M Y, g:i A');

        $userSubject = 'Thanks for contacting High Hopes PTE & IELTS. Our team will contact you within 24 hours';
        $userIntro = 'Thanks for reaching out to High Hopes PTE & IELTS. We have received your enquiry successfully and one of our team members will contact you within 24 hours.';
        $userFooter = 'If you need to add anything else, simply reply to this email or contact our team directly.';
        $userHtml = vc_cnt_build_mail_html(
            $brand,
            'Thank You For Contacting Us',
            $userIntro,
            $detailRows,
            $userFooter,
            array(
                'eyebrow' => 'Enquiry Received',
                'highlight' => 'We appreciate your interest in High Hopes PTE & IELTS.',
                'secondary' => 'A quick summary of the details you submitted is included below for your reference.',
            )
        );
        $userText = vc_cnt_build_mail_text(
            'Thank you for contacting High Hopes PTE & IELTS',
            $userIntro,
            $detailRows,
            $userFooter
        );

        $adminRows = $detailRows;
        $adminRows['Submitted At'] = $submittedAt;
        $adminRows['IP Address'] = (string) ($ipInfo['ip_address'] ?? '');
        $adminRows['Location'] = (string) (($ipInfo['location']['address'] ?? '') ?: 'Unavailable');
        $adminRows['Browser'] = trim((string) (($ipInfo['system']['browser'] ?? '') . ' ' . ($ipInfo['system']['browser_version'] ?? '')));
        $adminRows['Operating System'] = (string) ($ipInfo['system']['operating_system'] ?? '');
        $adminRows['Device Type'] = (string) ($ipInfo['system']['device_type'] ?? '');
        $adminRows['User Agent'] = (string) ($ipInfo['system']['user_agent'] ?? '');

        $adminSubject = 'Someone filled your contact form - High Hopes PTE & IELTS';
        $adminIntro = 'A new contact form enquiry has been submitted on the High Hopes PTE & IELTS website. Please review the details below and follow up with the lead.';
        $adminFooter = 'This notification was generated automatically from the website contact form.';
        $adminHtml = vc_cnt_build_mail_html(
            $brand,
            'New Contact Form Submission',
            $adminIntro,
            $adminRows,
            $adminFooter,
            array(
                'eyebrow' => 'New Lead Alert',
                'highlight' => 'Immediate follow-up recommended.',
                'secondary' => 'Complete lead submission details and visitor metadata are attached below.',
            )
        );
        $adminText = vc_cnt_build_mail_text(
            'New Contact Form Submission - High Hopes PTE & IELTS',
            $adminIntro,
            $adminRows,
            $adminFooter
        );

        $userResponse = vc_cnt_smtp2go_send(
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

        $adminResponse = vc_cnt_smtp2go_send(
            $smtpApiKey,
            array(
                'sender' => $sender,
                'to' => array('info@highhopesptenielts.com.au'),
                'subject' => $adminSubject,
                'html_body' => $adminHtml,
                'text_body' => $adminText,
            )
        );

        if (empty($adminResponse['ok'])) {
            throw new RuntimeException('Admin email failed: ' . (string) ($adminResponse['message'] ?? 'Unknown SMTP2GO error.'));
        }
    } catch (Throwable $exception) {
        vc_cnt_log_mail_issue($exception->getMessage());
    }
}

function vc_cnt_mail_brand(): array
{
    $siteUrl = rtrim(SITE_URL, '/');

    return array(
        'name' => 'High Hopes PTE & IELTS',
        'url' => $siteUrl ?: 'https://highhopesptenielts.com.au/',
        'logo' => ($siteUrl ?: 'https://highhopesptenielts.com.au/') . '/assets/imgs/logo/logo.webp',
        'accent' => '#E5232B',
        'navy' => '#162B4D',
    );
}

function vc_cnt_submission_rows(array $formInfo): array
{
    return array(
        'Full Name' => (string) ($formInfo['name'] ?? ''),
        'Email Address' => (string) ($formInfo['email'] ?? ''),
        'Phone Number' => (string) ($formInfo['number'] ?? ''),
        'Subject' => (string) ($formInfo['subject'] ?? ''),
        'Message' => (string) ($formInfo['message'] ?? ''),
        'Page URL' => (string) ($formInfo['page_url'] ?? ''),
    );
}

function vc_cnt_build_mail_html(array $brand, string $title, string $intro, array $tableRows, string $footerText, array $options = array()): string
{
    $eyebrow = (string) ($options['eyebrow'] ?? 'Notification');
    $highlight = (string) ($options['highlight'] ?? '');
    $secondary = (string) ($options['secondary'] ?? '');

    $rowsHtml = '';
    foreach ($tableRows as $label => $value) {
        $cleanLabel = htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8');
        $cleanValue = nl2br(htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'));
        $rowsHtml .= "
        <tr>
            <td style=\"padding:12px 16px; border-bottom:1px solid #edf2f7; font-weight:700; color:#17233c; width:32%; vertical-align:top; font-size:14px;\">{$cleanLabel}</td>
            <td style=\"padding:12px 16px; border-bottom:1px solid #edf2f7; color:#4a5568; vertical-align:top; font-size:14px; line-height:1.6;\">{$cleanValue}</td>
        </tr>";
    }

    $brandLogo = htmlspecialchars((string) $brand['logo'], ENT_QUOTES, 'UTF-8');
    $brandName = htmlspecialchars((string) $brand['name'], ENT_QUOTES, 'UTF-8');
    $brandUrl = htmlspecialchars((string) $brand['url'], ENT_QUOTES, 'UTF-8');
    $titleHtml = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $introHtml = htmlspecialchars($intro, ENT_QUOTES, 'UTF-8');
    $footerHtml = htmlspecialchars($footerText, ENT_QUOTES, 'UTF-8');
    $eyebrowHtml = htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8');
    $highlightHtml = htmlspecialchars($highlight, ENT_QUOTES, 'UTF-8');
    $secondaryHtml = htmlspecialchars($secondary, ENT_QUOTES, 'UTF-8');

    return "
<!DOCTYPE html>
<html lang=\"en\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <title>{$titleHtml}</title>
</head>
<body style=\"margin:0; padding:0; background-color:#f4f8fb; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing:antialiased;\">
    <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"background-color:#f4f8fb; padding:30px 12px;\">
        <tr>
            <td align=\"center\">
                <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"max-width:640px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 18px 45px rgba(9,43,114,0.08); border:1px solid #e3edf4;\">
                    <tr>
                        <td style=\"background-color:#092b72; padding:32px 36px; text-align:center; background-image:linear-gradient(135deg, #092b72 0%, #009fd6 100%);\">
                            <a href=\"{$brandUrl}\" target=\"_blank\" style=\"text-decoration:none;\">
                                <img src=\"{$brandLogo}\" alt=\"{$brandName}\" style=\"max-height:54px; width:auto; border:0; display:inline-block;\">
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style=\"padding:36px;\">
                            <div style=\"display:inline-block; padding:5px 14px; background-color:#eaf7fc; color:#009fd6; font-size:12px; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; border-radius:50px; margin-bottom:16px;\">
                                {$eyebrowHtml}
                            </div>
                            <h1 style=\"margin:0 0 12px 0; color:#092b72; font-size:26px; font-weight:800; line-height:1.25;\">{$titleHtml}</h1>
                            <p style=\"margin:0 0 20px 0; color:#4a5568; font-size:15px; line-height:1.65;\">{$introHtml}</p>
                            " . ($highlight ? "<div style=\"padding:16px 20px; background-color:#f8fafc; border-left:4px solid #009fd6; border-radius:6px; margin-bottom:24px; color:#17233c; font-size:14.5px; font-weight:600;\">{$highlightHtml}<br><span style=\"font-size:13px; font-weight:400; color:#64748b;\">{$secondaryHtml}</span></div>" : "") . "
                            <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"border-collapse:collapse; background-color:#ffffff; border-radius:10px; border:1px solid #edf2f7; margin-bottom:28px;\">
                                <tbody>
                                    {$rowsHtml}
                                </tbody>
                            </table>
                            <p style=\"margin:0; color:#64748b; font-size:13.5px; line-height:1.6;\">{$footerHtml}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style=\"background-color:#f8fafc; padding:20px 36px; text-align:center; border-top:1px solid #edf2f7; color:#718096; font-size:12.5px;\">
                            &copy; " . date('Y') . " {$brandName}. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>";
}

function vc_cnt_build_mail_text(string $title, string $intro, array $tableRows, string $footerText): string
{
    $text = $title . "\n" . str_repeat('=', strlen($title)) . "\n\n";
    $text .= $intro . "\n\n";

    foreach ($tableRows as $label => $value) {
        $text .= sprintf("%s: %s\n", $label, (string) $value);
    }

    $text .= "\n" . $footerText . "\n";
    return $text;
}

function vc_cnt_smtp2go_send(string $apiKey, array $payload): array
{
    $bodyData = array(
        'api_key' => $apiKey,
        'sender' => (string) ($payload['sender'] ?? ''),
        'to' => (array) ($payload['to'] ?? array()),
        'subject' => (string) ($payload['subject'] ?? ''),
        'html_body' => (string) ($payload['html_body'] ?? ''),
        'text_body' => (string) ($payload['text_body'] ?? ''),
    );

    if (!empty($payload['cc']) && is_array($payload['cc'])) {
        $bodyData['cc'] = $payload['cc'];
    }

    $response = vc_cnt_post_json_api('https://api.smtp2go.com/v3/email/send', $bodyData);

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

function vc_cnt_post_json_api(string $url, array $payload, array $headers = array()): ?array
{
    $response = vc_cnt_http_json_request($url, $payload, $headers);
    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function vc_cnt_http_json_request(string $url, array $payload, array $headers = array()): ?string
{
    $jsonBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($jsonBody)) {
        return null;
    }

    $requestHeaders = array_merge(
        array(
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: UnikoCapitalContact/1.0',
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

        if (!is_string($body)) {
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

function vc_cnt_post_json(string $url, array $payload): ?array
{
    $response = vc_cnt_http_request($url, http_build_query($payload));

    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function vc_cnt_get_json(string $url): ?array
{
    $response = vc_cnt_http_request($url, null);

    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);

    return is_array($decoded) ? $decoded : null;
}

function vc_cnt_http_request(string $url, ?string $postBody): ?string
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
        curl_setopt($curl, CURLOPT_USERAGENT, 'UnikoCapitalContact/1.0');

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
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: UnikoCapitalContact/1.0\r\n",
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

    return $body;
}

function vc_cnt_log_mail_issue(string $message): void
{
    $logFile = __DIR__ . '/vc-cnt-mail-errors.log';
    $line = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $message);
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}
