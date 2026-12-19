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
    $loansTable = vc_db_table('lf');

    // Auto-create table vc_loans if missing
    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `{$loansTable}` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `post_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `full_name` VARCHAR(191) NOT NULL,
                `number` VARCHAR(50) NOT NULL,
                `mail` VARCHAR(191) NOT NULL,
                `service` VARCHAR(191) NOT NULL DEFAULT '',
                `loan_amount` VARCHAR(100) NOT NULL DEFAULT '',
                `message` TEXT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
        );
    } catch (Throwable $tblEx) {}

    $honeypot = trim((string) ($_POST['company_website'] ?? ''));

    if ($honeypot !== '') {
        throw new RuntimeException('Invalid submission.', 400);
    }

    $fullName = vc_loan_text((string) ($_POST['full_name'] ?? $_POST['name'] ?? trim(($_POST['first_name'] ?? '') . ' ' . ($_POST['last_name'] ?? ''))), 191);
    $number = vc_loan_text((string) ($_POST['number'] ?? $_POST['phone'] ?? ''), 50);
    $mailRaw = trim((string) ($_POST['mail'] ?? $_POST['email'] ?? ''));
    $service = vc_loan_text((string) ($_POST['service'] ?? $_POST['subject'] ?? 'Loan Management'), 191);
    $loanAmount = vc_loan_text((string) ($_POST['loan_amount'] ?? $_POST['amount'] ?? ''), 100);
    $userMessage = vc_loan_text((string) ($_POST['message'] ?? ''), 5000);

    if ($fullName === '' || vc_loan_length($fullName) < 2) {
        throw new RuntimeException('Please enter your full name.', 422);
    }

    $numberDigits = preg_replace('/\D+/', '', $number) ?? '';
    if ($number === '' || vc_loan_length($numberDigits) < 7) {
        throw new RuntimeException('Please enter a valid phone or WhatsApp number.', 422);
    }

    $mail = filter_var($mailRaw, FILTER_VALIDATE_EMAIL);
    if ($mail === false) {
        throw new RuntimeException('Please enter a valid email address.', 422);
    }

    // reCAPTCHA validation if token provided
    $captchaToken = trim((string) ($_POST['captcha_token'] ?? ''));
    if ($captchaToken !== '') {
        try {
            $apiTable = vc_db_table('api');
            $apiStmt = $pdo->prepare("SELECT `seceret_key` FROM `{$apiTable}` WHERE `api_name` = :api ORDER BY `id` ASC LIMIT 1");
            $apiStmt->execute(array(':api' => 'reCAPTCHA'));
            $apiRow = $apiStmt->fetch();
            $secretKey = trim((string) ($apiRow['seceret_key'] ?? ''));

            if ($secretKey !== '') {
                $verifyBody = http_build_query(
                    array(
                        'secret'   => $secretKey,
                        'response' => $captchaToken,
                        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
                    )
                );
                $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
                if ($ch !== false) {
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $verifyBody);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                    $resp = curl_exec($ch);
                    curl_close($ch);
                    $decoded = json_decode((string)$resp, true);
                    if (is_array($decoded) && empty($decoded['success'])) {
                        throw new RuntimeException('Security verification failed. Please try again.', 422);
                    }
                }
            }
        } catch (Throwable $capEx) {}
    }

    $rateStmt = $pdo->prepare(
        "SELECT COUNT(*) AS `hit_count`, MAX(`post_date`) AS `last_post_date`
         FROM `{$loansTable}`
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
        "INSERT INTO `{$loansTable}` (`post_date`, `full_name`, `number`, `mail`, `service`, `loan_amount`, `message`)
         VALUES (NOW(), :full_name, :number, :mail, :service, :loan_amount, :message)"
    );
    $insertStmt->execute(
        array(
            ':full_name' => $fullName,
            ':number' => $number,
            ':mail' => $mail,
            ':service' => $service !== '' ? $service : 'Loan Management',
            ':loan_amount' => $loanAmount !== '' ? $loanAmount : '-',
            ':message' => $userMessage !== '' ? $userMessage : '-',
        )
    );

    vc_json_response(
        array(
            'ok' => true,
            'message' => 'Thanks for your loan application enquiry! Our team will contact you shortly.',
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

function vc_loan_text(string $value, int $maxLength): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    return vc_loan_limit($value, $maxLength);
}

function vc_loan_limit(string $string, int $limit): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($string, 0, $limit, 'UTF-8');
    }
    return substr($string, 0, $limit);
}

function vc_loan_length(string $string): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($string, 'UTF-8');
    }
    return strlen($string);
}
