<?php
defined('VC_SECURE') or die('Direct access not permitted.');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'u279359141_HHPDB');
define('DB_USER', 'u279359141_HHPUN');
define('DB_PASS', 'u279359141_HHPPW');
define('DB_CHARSET', 'utf8mb4');
define('DB_PREFIX', 'vc_');
define('VC_ENV', 'production');
define('SITE_NAME', 'High Hopes PTE & IELTS');
define('ADMIN_EMAIL', 'info@highhopesptenielts.com.au');

$vcConfigScheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
$vcConfigHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('SITE_URL', $vcConfigScheme . '://' . $vcConfigHost);

if (VC_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

function vc_db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => false,
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (VC_ENV === 'development') {
                die('Database connection failed: ' . $e->getMessage());
            }
            die('Service temporarily unavailable. Please try again later.');
        }
    }

    return $pdo;
}

function vc_db_table(string $name): string
{
    return DB_PREFIX . ltrim($name, '_');
}

function vc_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
