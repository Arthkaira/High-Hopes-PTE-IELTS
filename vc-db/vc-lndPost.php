<?php
declare(strict_types=1);

ob_start();

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

ini_set('display_errors', '0');
ini_set('html_errors', '0');
error_reporting(0);

require_once __DIR__ . '/vc-config.php';

function vc_lnd_json_response(array $payload, int $statusCode = 200): void
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $pdo = vc_db();
    if ($pdo instanceof PDO) {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    $table = 'vc_lnd';

    // Auto-create table vc_lnd if missing
    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `logo` VARCHAR(500) NOT NULL DEFAULT '',
                `small_title` VARCHAR(255) NOT NULL DEFAULT '',
                `title` VARCHAR(255) NOT NULL DEFAULT '',
                `description` TEXT NULL,
                `link_url` VARCHAR(255) NOT NULL DEFAULT '/contact',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
        );
    } catch (Throwable $tblEx) {
        // Table exists
    }

    // Fix existing broken logo paths in database if any
    try {
        $pdo->exec("UPDATE `{$table}` SET `logo` = '/vc-themes/images/lenders/westpac-group_westpac-logo.png' WHERE `logo` = '/vc-themes/images/lenders/westpac.png' OR `logo` = '' OR `logo` IS NULL");
        $pdo->exec("UPDATE `{$table}` SET `logo` = '/vc-themes/images/lenders/Pepper_Money.png' WHERE `logo` = '/vc-themes/images/lenders/pepper.png'");
    } catch (Throwable $fixEx) {}

    // Seed default lenders if table is completely empty
    try {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        if ($count < 1) {
            $now = date('Y-m-d H:i:s');
            $seedStmt = $pdo->prepare("
                INSERT INTO `{$table}` (`logo`, `small_title`, `title`, `description`, `link_url`, `created_at`, `updated_at`)
                VALUES (:logo, :small_title, :title, :description, :link_url, :created_at, :updated_at)
            ");
            $seedStmt->execute(array(
                'logo' => '/vc-themes/images/lenders/westpac-group_westpac-logo.png',
                'small_title' => 'RESIDENTIAL AND BUSINESS FINANCE',
                'title' => 'Westpac Home Loans and Business Finance',
                'description' => 'Westpac offers home loan and business finance pathways for a range of borrower needs, including homeowners, investors, self-employed applicants, and growing businesses.',
                'link_url' => '/contact',
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $seedStmt->execute(array(
                'logo' => '/vc-themes/images/lenders/Pepper_Money.png',
                'small_title' => 'SPECIALIST HOME LOAN SOLUTIONS',
                'title' => 'Pepper Money for Self-Employed Borrowers',
                'description' => 'Pepper Money provides home loan options that may suit eligible self-employed borrowers and customers with different income circumstances.',
                'link_url' => '/contact',
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
    } catch (Throwable $seedEx) {}

    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode($rawInput ?: '', true);
    if (!is_array($jsonInput)) {
        $jsonInput = array();
    }

    $action = trim((string) ($_POST['action'] ?? $_GET['action'] ?? $_REQUEST['action'] ?? $jsonInput['action'] ?? ''));
    $id = (int) ($_POST['id'] ?? $_GET['id'] ?? $_REQUEST['id'] ?? $jsonInput['id'] ?? 0);

    // ACTION 1: DELETE RECORD
    if ($action === 'delete' || isset($_REQUEST['delete_id']) || isset($jsonInput['delete_id'])) {
        $deleteId = (int) ($_POST['delete_id'] ?? $_REQUEST['delete_id'] ?? $jsonInput['delete_id'] ?? $id);
        if ($deleteId > 0) {
            $stmt = $pdo->prepare("DELETE FROM `{$table}` WHERE `id` = :id LIMIT 1");
            $stmt->execute(array('id' => $deleteId));
        }

        $lenders = $pdo->query("SELECT * FROM `{$table}` ORDER BY `id` ASC")->fetchAll(PDO::FETCH_ASSOC);

        vc_lnd_json_response(array(
            'ok' => true,
            'message' => 'Lender deleted successfully.',
            'data' => is_array($lenders) ? $lenders : array(),
        ));
    }

    // ACTION 2: SAVE / UPDATE / INSERT RECORD
    if ($action === 'save' || $action === 'update' || $action === 'insert' || strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        $logo = trim((string) ($_POST['logo'] ?? $jsonInput['logo'] ?? ''));
        $smallTitle = trim((string) ($_POST['small_title'] ?? $jsonInput['small_title'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? $jsonInput['title'] ?? ''));
        $description = trim((string) ($_POST['desc'] ?? $_POST['description'] ?? $jsonInput['desc'] ?? $jsonInput['description'] ?? ''));
        $linkUrl = trim((string) ($_POST['link_url'] ?? $jsonInput['link_url'] ?? '/contact'));

        // Handle uploaded image file if present
        if (isset($_FILES['logo_file']) && is_array($_FILES['logo_file']) && ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $file = $_FILES['logo_file'];
            $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vc-themes' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'lenders';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }
            $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            if (in_array($ext, array('jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'), true)) {
                $filename = 'lnd_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
                $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
                if (move_uploaded_file((string) ($file['tmp_name'] ?? ''), $targetPath)) {
                    $logo = '/vc-themes/images/lenders/' . $filename;
                }
            }
        }

        if ($title === '') {
            vc_lnd_json_response(array('ok' => false, 'message' => 'Lender title is required.'), 422);
        }

        $now = date('Y-m-d H:i:s');

        if ($id > 0) {
            // Update existing record by ID
            if ($logo !== '') {
                $stmt = $pdo->prepare("
                    UPDATE `{$table}` SET
                        `logo` = :logo,
                        `small_title` = :small_title,
                        `title` = :title,
                        `description` = :description,
                        `link_url` = :link_url,
                        `updated_at` = :updated_at
                    WHERE `id` = :id
                    LIMIT 1
                ");
                $stmt->execute(array(
                    'logo' => $logo,
                    'small_title' => $smallTitle,
                    'title' => $title,
                    'description' => $description,
                    'link_url' => $linkUrl !== '' ? $linkUrl : '/contact',
                    'updated_at' => $now,
                    'id' => $id,
                ));
            } else {
                $stmt = $pdo->prepare("
                    UPDATE `{$table}` SET
                        `small_title` = :small_title,
                        `title` = :title,
                        `description` = :description,
                        `link_url` = :link_url,
                        `updated_at` = :updated_at
                    WHERE `id` = :id
                    LIMIT 1
                ");
                $stmt->execute(array(
                    'small_title' => $smallTitle,
                    'title' => $title,
                    'description' => $description,
                    'link_url' => $linkUrl !== '' ? $linkUrl : '/contact',
                    'updated_at' => $now,
                    'id' => $id,
                ));
            }
            $message = 'Lender updated successfully.';
        } else {
            // Insert new record
            if ($logo === '') {
                $logo = '/vc-themes/images/lenders/westpac-group_westpac-logo.png';
            }

            $stmt = $pdo->prepare("
                INSERT INTO `{$table}` (`logo`, `small_title`, `title`, `description`, `link_url`, `created_at`, `updated_at`)
                VALUES (:logo, :small_title, :title, :description, :link_url, :created_at, :updated_at)
            ");
            $stmt->execute(array(
                'logo' => $logo,
                'small_title' => $smallTitle,
                'title' => $title,
                'description' => $description,
                'link_url' => $linkUrl !== '' ? $linkUrl : '/contact',
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $message = 'New lender added successfully.';
        }

        $lenders = $pdo->query("SELECT * FROM `{$table}` ORDER BY `id` ASC")->fetchAll(PDO::FETCH_ASSOC);

        vc_lnd_json_response(array(
            'ok' => true,
            'message' => $message,
            'data' => is_array($lenders) ? $lenders : array(),
        ));
    }

    // ACTION 3: FETCH ALL RECORDS (DEFAULT)
    $lenders = $pdo->query("SELECT * FROM `{$table}` ORDER BY `id` ASC")->fetchAll(PDO::FETCH_ASSOC);

    vc_lnd_json_response(array(
        'ok' => true,
        'data' => is_array($lenders) ? $lenders : array(),
    ));

} catch (Throwable $e) {
    vc_lnd_json_response(
        array(
            'ok' => false,
            'message' => $e->getMessage(),
        ),
        500
    );
}
