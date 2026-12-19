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
    $ctaSrvTable = vc_db_table('ctasrv');

    $honeypot = trim((string) ($_POST['company_website'] ?? ''));

    if ($honeypot !== '') {
        throw new RuntimeException('Invalid submission.', 400);
    }

    $fullName = vc_cta_srv_text((string) ($_POST['full_name'] ?? $_POST['name'] ?? trim(($_POST['first_name'] ?? '') . ' ' . ($_POST['last_name'] ?? ''))), 191);
    $number = vc_cta_srv_text((string) ($_POST['number'] ?? $_POST['phone'] ?? ''), 50);
    $mailRaw = trim((string) ($_POST['mail'] ?? $_POST['email'] ?? ''));
    $service = vc_cta_srv_text((string) ($_POST['service'] ?? $_POST['subject'] ?? ''), 191);
    $userMessage = vc_cta_srv_text((string) ($_POST['message'] ?? ''), 5000);

    if ($fullName === '' || vc_cta_srv_length($fullName) < 2) {
        throw new RuntimeException('Please enter your full name.', 422);
    }

    $numberDigits = preg_replace('/\D+/', '', $number) ?? '';
    if ($number === '' || vc_cta_srv_length($numberDigits) < 7) {
        throw new RuntimeException('Please enter a valid phone or WhatsApp number.', 422);
    }

    $mail = filter_var($mailRaw, FILTER_VALIDATE_EMAIL);
    if ($mail === false) {
        throw new RuntimeException('Please enter a valid email address.', 422);
    }

    if ($userMessage !== '') {
        $fullMessage = $service !== '' ? "[$service] $userMessage" : $userMessage;
    } else {
        $fullMessage = $service !== '' ? "[$service]" : 'Quick Enquiry';
    }

    $rateStmt = $pdo->prepare(
        "SELECT COUNT(*) AS `hit_count`, MAX(`post_date`) AS `last_post_date`
         FROM `{$ctaSrvTable}`
         WHERE (`mail` = :mail OR `number` = :number)
           AND `post_date` >= (NOW() - INTERVAL 15 MINUTE)"
    );
    $rateStmt->execute(
        array(
            ':mail' => $mail,
            ':number' => $number,
        )
    );
    $rateData = $rateStmt->fetch() ?: array();
    $hitCount = (int) ($rateData['hit_count'] ?? 0);
    $lastPostDate = (string) ($rateData['last_post_date'] ?? '');

    if ($hitCount >= 5) {
        throw new RuntimeException('Too many submissions detected. Please try again after some time.', 429);
    }

    if ($lastPostDate !== '') {
        $lastTimestamp = strtotime($lastPostDate);
        if ($lastTimestamp !== false && (time() - $lastTimestamp) < 10) {
            throw new RuntimeException('Please wait a few seconds before submitting again.', 429);
        }
    }

    $insertStmt = $pdo->prepare(
        "INSERT INTO `{$ctaSrvTable}` (`post_date`, `full_name`, `number`, `mail`, `message`)
         VALUES (NOW(), :full_name, :number, :mail, :message)"
    );
    $insertStmt->execute(
        array(
            ':full_name' => $fullName,
            ':number' => $number,
            ':mail' => $mail,
            ':message' => $fullMessage,
        )
    );

    vc_cta_srv_try_send_notifications(
        $pdo,
        array(
            'full_name' => $fullName,
            'number' => $number,
            'mail' => $mail,
            'service' => $service,
            'message' => $userMessage !== '' ? $userMessage : $fullMessage,
        )
    );

    vc_json_response(
        array(
            'ok' => true,
            'message' => 'Thanks for your enquiry! We received your request successfully and our team will contact you shortly.',
            'redirect_url' => '/thank-you',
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

function vc_cta_srv_text(string $value, int $maxLength): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    return vc_cta_srv_limit($value, $maxLength);
}

function vc_cta_srv_limit(string $value, int $maxLength): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

function vc_cta_srv_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value);
    }

    return strlen($value);
}

function vc_cta_srv_try_send_notifications(PDO $pdo, array $submission): void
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

        $brand = vc_cta_srv_mail_brand();
        $sender = 'no-reply@arthkaira.com.au';
        $detailRows = vc_cta_srv_submission_rows($submission);

        $userSubject = 'Thanks for your service inquiry. Our team will contact you within 24 hours';
        $userIntro = 'Thanks for submitting your service inquiry to Arthkaira. We have received your details successfully and our team will contact you within 24 hours.';
        $userFooter = 'For your reference, here are the service inquiry details you submitted.';
        $userHtml = vc_cta_srv_build_mail_html(
            $brand,
            'Service Inquiry Received',
            $userIntro,
            $detailRows,
            $userFooter,
            array(
                'eyebrow' => 'Inquiry Received',
                'highlight' => 'We appreciate your interest in Arthkaira.',
                'secondary' => 'Only the details you submitted are shown below.',
            )
        );
        $userText = vc_cta_srv_build_mail_text(
            'Service inquiry received',
            $userIntro,
            $detailRows,
            $userFooter
        );

        $adminSubject = 'Someone submitted a service inquiry - Arthkaira';
        $adminIntro = 'A new service inquiry has been submitted on the Arthkaira website. Please review the submitted details below.';
        $adminFooter = 'This notification was generated automatically from the website service inquiry form.';
        $adminHtml = vc_cta_srv_build_mail_html(
            $brand,
            'New Service Inquiry',
            $adminIntro,
            $detailRows,
            $adminFooter,
            array(
                'eyebrow' => 'New Inquiry Alert',
                'highlight' => 'A visitor has submitted the Arthkaira service inquiry form.',
                'secondary' => 'The submitted inquiry details are listed below.',
            )
        );
        $adminText = vc_cta_srv_build_mail_text(
            'New service inquiry',
            $adminIntro,
            $detailRows,
            $adminFooter
        );

        $userResponse = vc_cta_srv_smtp2go_send(
            $smtpApiKey,
            array(
                'sender' => $sender,
                'to' => array((string) $submission['mail']),
                'subject' => $userSubject,
                'html_body' => $userHtml,
                'text_body' => $userText,
            )
        );

        if (empty($userResponse['ok'])) {
            throw new RuntimeException('User email failed: ' . (string) ($userResponse['message'] ?? 'Unknown SMTP2GO error.'));
        }

        $adminResponse = vc_cta_srv_smtp2go_send(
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
        vc_cta_srv_log_mail_issue($exception->getMessage());
    }
}

function vc_cta_srv_mail_brand(): array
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

function vc_cta_srv_submission_rows(array $submission): array
{
    return array(
        'Full Name' => (string) ($submission['full_name'] ?? ''),
        'Phone / WhatsApp' => (string) ($submission['number'] ?? ''),
        'Email Address' => (string) ($submission['mail'] ?? ''),
        'Selected Service' => (string) ($submission['service'] ?? ''),
    );
}

function vc_cta_srv_build_mail_html(array $brand, string $title, string $intro, array $rows, string $footer, array $options = array()): string
{
    $siteName = vc_cta_srv_mail_escape((string) ($brand['site_name'] ?? SITE_NAME));
    $siteUrl = vc_cta_srv_mail_escape((string) ($brand['site_url'] ?? SITE_URL));
    $logoUrl = vc_cta_srv_mail_escape((string) ($brand['logo_url'] ?? ''));
    $primary = vc_cta_srv_mail_escape((string) ($brand['primary_color'] ?? '#08418D'));
    $accent = vc_cta_srv_mail_escape((string) ($brand['accent_color'] ?? '#1FA8E6'));
    $shell = vc_cta_srv_mail_escape((string) ($brand['shell_color'] ?? '#F3F7FC'));
    $text = vc_cta_srv_mail_escape((string) ($brand['text_color'] ?? '#10233C'));
    $muted = vc_cta_srv_mail_escape((string) ($brand['muted_color'] ?? '#63748B'));
    $eyebrow = vc_cta_srv_mail_escape((string) ($options['eyebrow'] ?? 'Arthkaira Notification'));
    $titleHtml = vc_cta_srv_mail_escape($title);
    $introHtml = nl2br(vc_cta_srv_mail_escape($intro));
    $highlightHtml = nl2br(vc_cta_srv_mail_escape((string) ($options['highlight'] ?? '')));
    $secondaryHtml = nl2br(vc_cta_srv_mail_escape((string) ($options['secondary'] ?? '')));
    $footerHtml = nl2br(vc_cta_srv_mail_escape($footer));

    $rowHtml = '';
    foreach ($rows as $label => $value) {
        $cleanValue = trim((string) $value);
        if ($cleanValue === '') {
            continue;
        }

        $escapedLabel = vc_cta_srv_mail_escape((string) $label);
        $escapedValue = nl2br(vc_cta_srv_mail_escape($cleanValue));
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

function vc_cta_srv_build_mail_text(string $title, string $intro, array $rows, string $footer): string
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

function vc_cta_srv_smtp2go_send(string $apiKey, array $payload): array
{
    $response = vc_cta_srv_post_json_api(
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

function vc_cta_srv_post_json_api(string $url, array $payload, array $headers = array()): ?array
{
    $response = vc_cta_srv_http_json_request($url, $payload, $headers);
    if ($response === null) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function vc_cta_srv_http_json_request(string $url, array $payload, array $headers = array()): ?string
{
    $jsonBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($jsonBody)) {
        return null;
    }

    $requestHeaders = array_merge(
        array(
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: ArthkairaServiceInquiry/1.0',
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

function vc_cta_srv_mail_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function vc_cta_srv_log_mail_issue(string $message): void
{
    error_log('[vc-ctaSrvPost][SMTP2GO] ' . $message);
}
