<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once __DIR__ . '/vc-config.php';

function vcHcbTable(): string
{
    return vc_db_table('hcb');
}

function vcHcbJsonEncode(array $value): string
{
    $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    return is_string($json) ? $json : '[]';
}

function vcHcbJsonDecode(?string $value, array $fallback = array()): array
{
    if (!is_string($value) || trim($value) === '') {
        return $fallback;
    }

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : $fallback;
}

function vcHcbNow(): string
{
    return date('Y-m-d H:i:s');
}

function vcHcbIsoNow(): string
{
    return date('c');
}

function vcHcbCreateToken(int $bytes = 16): string
{
    return bin2hex(random_bytes($bytes));
}

function vcHcbNormalizeToken(?string $value): string
{
    $value = strtolower(trim((string) $value));
    return preg_match('/^[a-f0-9]{24,128}$/', $value) === 1 ? $value : vcHcbCreateToken(16);
}

function vcHcbNormalizeThreadUuid(?string $value): string
{
    $value = strtolower(trim((string) $value));
    return preg_match('/^[a-f0-9]{24,128}$/', $value) === 1 ? $value : '';
}

function vcHcbSanitizeText(?string $value, int $limit = 1000): string
{
    $value = trim((string) $value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? '';
    if ($value === '') {
        return '';
    }

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit);
    }

    return substr($value, 0, $limit);
}

function vcHcbPreview(string $value, int $limit = 160): string
{
    $value = vcHcbSanitizeText($value, max($limit, 20));
    if ($value === '') {
        return '';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($value) > $limit ? mb_substr($value, 0, $limit - 3) . '...' : $value;
    }

    return strlen($value) > $limit ? substr($value, 0, $limit - 3) . '...' : $value;
}

function vcHcbSanitizeMessageText(?string $value, int $limit = 2000): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", (string) $value);
    $lines = array_map(
        static function ($line): string {
            $line = preg_replace('/[ \t]+/u', ' ', (string) $line) ?? '';
            return trim($line);
        },
        explode("\n", $value)
    );

    while ($lines !== array() && $lines[0] === '') {
        array_shift($lines);
    }

    while ($lines !== array() && end($lines) === '') {
        array_pop($lines);
    }

    $value = trim(implode("\n", $lines));
    if ($value === '') {
        return '';
    }

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit);
    }

    return substr($value, 0, $limit);
}

function vcHcbUploadDirectoryPath(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vc-content' . DIRECTORY_SEPARATOR . 'human-chat-bot';
}

function vcHcbUploadDirectoryUrl(): string
{
    return rtrim((string) SITE_URL, '/') . '/vc-content/human-chat-bot';
}

function vcHcbEnsureUploadDirectory(): string
{
    $directory = vcHcbUploadDirectoryPath();
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to prepare the attachment upload directory.', 500);
    }

    return $directory;
}

function vcHcbAllowedUploadTypes(): array
{
    return array(
        'jpg' => array('image/jpeg', 'image/pjpeg'),
        'jpeg' => array('image/jpeg', 'image/pjpeg'),
        'png' => array('image/png', 'image/x-png'),
        'pdf' => array('application/pdf', 'application/x-pdf'),
    );
}

function vcHcbNormalizeUploadBag(string $fieldName = 'attachment_files'): array
{
    if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
        return array();
    }

    $fileBag = $_FILES[$fieldName];
    if (!is_array($fileBag['name'] ?? null)) {
        return array($fileBag);
    }

    $files = array();
    foreach (array_keys((array) $fileBag['name']) as $index) {
        $files[] = array(
            'name' => (string) ($fileBag['name'][$index] ?? ''),
            'type' => (string) ($fileBag['type'][$index] ?? ''),
            'tmp_name' => (string) ($fileBag['tmp_name'][$index] ?? ''),
            'error' => (int) ($fileBag['error'][$index] ?? UPLOAD_ERR_NO_FILE),
            'size' => (int) ($fileBag['size'][$index] ?? 0),
        );
    }

    return $files;
}

function vcHcbNormalizeAttachmentList(array $attachments): array
{
    $normalized = array();
    foreach ($attachments as $attachment) {
        if (!is_array($attachment)) {
            continue;
        }

        $name = vcHcbSanitizeText((string) ($attachment['name'] ?? ''), 255);
        $url = trim((string) ($attachment['url'] ?? ''));
        if ($name === '' || $url === '') {
            continue;
        }

        $type = strtolower(vcHcbSanitizeText((string) ($attachment['type'] ?? ''), 120));
        $extension = strtolower(vcHcbSanitizeText((string) ($attachment['extension'] ?? ''), 10));
        $normalized[] = array(
            'name' => $name,
            'url' => $url,
            'type' => $type,
            'extension' => $extension,
            'size' => (int) ($attachment['size'] ?? 0),
            'is_image' => !empty($attachment['is_image']) || strpos($type, 'image/') === 0,
        );
    }

    return $normalized;
}

function vcHcbUploadedAttachments(string $fieldName = 'attachment_files'): array
{
    $files = vcHcbNormalizeUploadBag($fieldName);
    if ($files === array()) {
        return array();
    }

    $allowed = vcHcbAllowedUploadTypes();
    $directory = vcHcbEnsureUploadDirectory();
    $attachments = array();

    foreach ($files as $file) {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('One of the selected files could not be uploaded.', 422);
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size < 1) {
            continue;
        }

        if ($size > 10485760) {
            throw new RuntimeException('Each attachment must be 10 MB or smaller.', 422);
        }

        $originalName = trim((string) ($file['name'] ?? ''));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension === '' || !isset($allowed[$extension])) {
            throw new RuntimeException('Only JPG, JPEG, PNG, and PDF files are allowed.', 422);
        }

        $mimeType = strtolower(trim((string) ($file['type'] ?? '')));
        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            throw new RuntimeException('A selected attachment could not be processed.', 422);
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detectedType = finfo_file($finfo, $tmpName);
                if (is_string($detectedType) && trim($detectedType) !== '') {
                    $mimeType = strtolower(trim($detectedType));
                }
                finfo_close($finfo);
            }
        } elseif (function_exists('mime_content_type')) {
            $detectedType = mime_content_type($tmpName);
            if (is_string($detectedType) && trim($detectedType) !== '') {
                $mimeType = strtolower(trim($detectedType));
            }
        }

        if ($mimeType === '' || $mimeType === 'application/octet-stream') {
            $mimeType = $allowed[$extension][0];
        }

        if (!in_array($mimeType, $allowed[$extension], true)) {
            throw new RuntimeException('One of the selected files is not a valid JPG, PNG, or PDF.', 422);
        }

        $safeOriginalName = preg_replace('/[^A-Za-z0-9._-]+/', '-', basename($originalName)) ?? '';
        $safeOriginalName = trim($safeOriginalName, '.-');
        if ($safeOriginalName === '') {
            $safeOriginalName = 'attachment.' . $extension;
        }

        $storedName = date('YmdHis') . '-' . vcHcbCreateToken(5) . '.' . $extension;
        $targetPath = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($tmpName, $targetPath)) {
            throw new RuntimeException('Unable to store one of the selected attachments.', 500);
        }

        $attachments[] = array(
            'name' => $safeOriginalName,
            'url' => vcHcbUploadDirectoryUrl() . '/' . rawurlencode($storedName),
            'type' => $mimeType,
            'extension' => $extension,
            'size' => $size,
            'is_image' => strpos($mimeType, 'image/') === 0,
        );
    }

    return $attachments;
}

function vcHcbKnowledgeBasePath(): ?string
{
    static $path = false;

    if ($path !== false) {
        return $path;
    }

    $matches = glob(dirname(__DIR__) . '/vc-admin/*/hcb/qahcb.php');
    $path = is_array($matches) && isset($matches[0]) ? $matches[0] : null;

    return $path;
}

function vcHcbKnowledgeBase(): array
{
    static $knowledgeBase = null;

    if (is_array($knowledgeBase)) {
        return $knowledgeBase;
    }

    $knowledgeBase = array(
        'default' => array(
            'title' => 'General Support',
            'answer' => 'Thanks for sharing that. Our automation, marketing, development, and consulting teams can help you map the right next step. A human teammate has been alerted and will continue this conversation as soon as possible.',
        ),
        'items' => array(),
    );

    $path = vcHcbKnowledgeBasePath();
    if ($path !== null && is_file($path)) {
        $loaded = require $path;
        if (is_array($loaded) && isset($loaded['default'], $loaded['items'])) {
            $knowledgeBase = $loaded;
        }
    }

    return $knowledgeBase;
}

function vcHcbMatchKnowledgeBase(string $message): array
{
    $knowledgeBase = vcHcbKnowledgeBase();
    $message = strtolower($message);
    $bestMatch = null;
    $bestScore = 0;

    foreach ((array) ($knowledgeBase['items'] ?? array()) as $item) {
        $score = 0;
        foreach ((array) ($item['keywords'] ?? array()) as $keyword) {
            $keyword = strtolower(trim((string) $keyword));
            if ($keyword !== '' && strpos($message, $keyword) !== false) {
                $score++;
            }
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $bestMatch = $item;
        }
    }

    if (!is_array($bestMatch)) {
        return array(
            'title' => (string) ($knowledgeBase['default']['title'] ?? 'General Support'),
            'answer' => (string) ($knowledgeBase['default']['answer'] ?? ''),
        );
    }

    return array(
        'title' => (string) ($bestMatch['title'] ?? 'General Support'),
        'answer' => (string) ($bestMatch['answer'] ?? ''),
    );
}

function vcHcbNormalizeMessageMeta(array $meta = array()): array
{
    $normalized = array();

    if (isset($meta['admin_name'])) {
        $normalized['admin_name'] = vcHcbSanitizeText((string) $meta['admin_name'], 191);
    }

    if (isset($meta['attachments']) && is_array($meta['attachments'])) {
        $attachments = vcHcbNormalizeAttachmentList($meta['attachments']);
        if ($attachments !== array()) {
            $normalized['attachments'] = $attachments;
        }
    }

    if (isset($meta['reply_to']) && is_array($meta['reply_to'])) {
        $replyTo = array(
            'id' => vcHcbSanitizeText((string) ($meta['reply_to']['id'] ?? ''), 64),
            'label' => vcHcbSanitizeText((string) ($meta['reply_to']['label'] ?? ''), 120),
            'text' => vcHcbPreview((string) ($meta['reply_to']['text'] ?? ''), 120),
            'has_attachments' => !empty($meta['reply_to']['has_attachments']),
        );
        if ($replyTo['id'] !== '') {
            $normalized['reply_to'] = $replyTo;
        }
    }

    return $normalized;
}

function vcHcbHydrateMessageItem(array $message): array
{
    return array(
        'id' => vcHcbSanitizeText((string) ($message['id'] ?? vcHcbCreateToken(8)), 64),
        'sender' => vcHcbSanitizeText((string) ($message['sender'] ?? 'bot'), 20),
        'text' => vcHcbSanitizeMessageText((string) ($message['text'] ?? ''), 4000),
        'time' => vcHcbSanitizeText((string) ($message['time'] ?? vcHcbIsoNow()), 40),
        'meta' => vcHcbNormalizeMessageMeta(is_array($message['meta'] ?? null) ? $message['meta'] : array()),
    );
}

function vcHcbMessage(string $sender, string $text, array $meta = array()): array
{
    return vcHcbHydrateMessageItem(
        array(
            'id' => vcHcbCreateToken(8),
            'sender' => $sender,
            'text' => $text,
            'time' => vcHcbIsoNow(),
            'meta' => $meta,
        )
    );
}

function vcHcbThreadDisplayName(array $thread, string $fallback = 'Anonymous Visitor'): string
{
    $name = vcHcbSanitizeText((string) ($thread['user_name'] ?? ''), 191);
    return $name !== '' ? $name : $fallback;
}

function vcHcbMessageHasAttachments(array $message): bool
{
    return !empty((array) (($message['meta'] ?? array())['attachments'] ?? array()));
}

function vcHcbMessagePreviewFromEntry(array $message, int $limit = 255): string
{
    $text = vcHcbSanitizeMessageText((string) ($message['text'] ?? ''), $limit);
    if ($text !== '') {
        return vcHcbPreview($text, $limit);
    }

    $attachments = vcHcbNormalizeAttachmentList((array) (($message['meta'] ?? array())['attachments'] ?? array()));
    if ($attachments === array()) {
        return '';
    }

    if (count($attachments) === 1) {
        return vcHcbPreview('Attachment: ' . (string) ($attachments[0]['name'] ?? 'file'), $limit);
    }

    return count($attachments) . ' attachments shared';
}

function vcHcbMessageSenderLabel(array $message, array $thread): string
{
    $sender = (string) ($message['sender'] ?? 'bot');
    if ($sender === 'user') {
        return vcHcbThreadDisplayName($thread, 'Visitor');
    }

    if ($sender === 'admin') {
        $meta = is_array($message['meta'] ?? null) ? $message['meta'] : array();
        $adminName = vcHcbSanitizeText((string) ($meta['admin_name'] ?? ($thread['assigned_admin_name'] ?? '')), 191);
        return $adminName !== '' ? $adminName : 'Human Support';
    }

    return 'AI Assistant';
}

function vcHcbFindMessageById(array $thread, string $messageId): ?array
{
    $messageId = vcHcbSanitizeText($messageId, 64);
    if ($messageId === '') {
        return null;
    }

    foreach ((array) ($thread['transcript_items'] ?? array()) as $message) {
        if (!is_array($message)) {
            continue;
        }

        $message = vcHcbHydrateMessageItem($message);
        if ((string) ($message['id'] ?? '') === $messageId) {
            return $message;
        }
    }

    return null;
}

function vcHcbBuildReplyMeta(array $thread, string $messageId): array
{
    $message = vcHcbFindMessageById($thread, $messageId);
    if (!is_array($message)) {
        return array();
    }

    return array(
        'id' => (string) ($message['id'] ?? ''),
        'label' => vcHcbMessageSenderLabel($message, $thread),
        'text' => vcHcbMessagePreviewFromEntry($message, 120),
        'has_attachments' => vcHcbMessageHasAttachments($message),
    );
}

function vcHcbPrepareTranscriptItems(array $thread): array
{
    $items = array();
    foreach ((array) ($thread['transcript_items'] ?? array()) as $message) {
        if (!is_array($message)) {
            continue;
        }

        $item = vcHcbHydrateMessageItem($message);
        $item['label'] = vcHcbMessageSenderLabel($item, $thread);
        $items[] = $item;
    }

    return $items;
}

function vcHcbContextFromRequest(array $payload = array()): array
{
    return array(
        'page_url' => vcHcbSanitizeText((string) ($payload['page_url'] ?? SITE_URL . ($_SERVER['REQUEST_URI'] ?? '/')), 255),
        'page_title' => vcHcbSanitizeText((string) ($payload['page_title'] ?? ''), 255),
        'referrer' => vcHcbSanitizeText((string) ($_SERVER['HTTP_REFERER'] ?? ''), 255),
        'user_agent' => vcHcbSanitizeText((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 500),
        'language' => vcHcbSanitizeText((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 120),
        'viewport' => vcHcbSanitizeText((string) ($payload['viewport'] ?? ''), 60),
        'timezone' => vcHcbSanitizeText((string) ($payload['timezone'] ?? ''), 80),
    );
}

function vcHcbHydrateThread(array $row): array
{
    $row['id'] = (int) ($row['id'] ?? 0);
    $row['admin_joined'] = (int) ($row['admin_joined'] ?? 0) === 1;
    $row['unread_admin'] = (int) ($row['unread_admin'] ?? 0);
    $row['unread_user'] = (int) ($row['unread_user'] ?? 0);
    $row['assigned_admin_id'] = (int) ($row['assigned_admin_id'] ?? 0);
    $row['transcript_items'] = array_map(
        static function (array $message): array {
            return vcHcbHydrateMessageItem($message);
        },
        array_values(
            array_filter(
                vcHcbJsonDecode((string) ($row['transcript_json'] ?? ''), array()),
                static function ($message): bool {
                    return is_array($message);
                }
            )
        )
    );
    $row['context'] = vcHcbJsonDecode((string) ($row['context_json'] ?? ''), array());

    return $row;
}

function vcHcbFetchThreadByUuid(string $threadUuid): ?array
{
    $threadUuid = vcHcbNormalizeThreadUuid($threadUuid);
    if ($threadUuid === '') {
        return null;
    }

    $statement = vc_db()->prepare(
        "SELECT *
         FROM `" . vcHcbTable() . "`
         WHERE `thread_uuid` = :thread_uuid
         LIMIT 1"
    );
    $statement->execute(array(':thread_uuid' => $threadUuid));
    $row = $statement->fetch();

    return is_array($row) ? vcHcbHydrateThread($row) : null;
}

function vcHcbFetchThreadForVisitor(string $threadUuid, string $visitorToken): ?array
{
    $thread = vcHcbFetchThreadByUuid($threadUuid);
    if (!is_array($thread)) {
        return null;
    }

    return hash_equals((string) $thread['visitor_token'], vcHcbNormalizeToken($visitorToken)) ? $thread : null;
}

function vcHcbFetchLatestVisitorThread(string $visitorToken): ?array
{
    $visitorToken = vcHcbNormalizeToken($visitorToken);
    $statement = vc_db()->prepare(
        "SELECT *
         FROM `" . vcHcbTable() . "`
         WHERE `visitor_token` = :visitor_token
         ORDER BY `updated_at` DESC, `id` DESC
         LIMIT 1"
    );
    $statement->execute(array(':visitor_token' => $visitorToken));
    $row = $statement->fetch();

    return is_array($row) ? vcHcbHydrateThread($row) : null;
}

function vcHcbInsertThread(string $visitorToken, array $context): array
{
    $threadUuid = vcHcbCreateToken(16);
    $welcome = vcHcbMessage(
        'bot',
        "Hi, I am Arthkaira's AI Assistant. I can guide you right away and connect you with our team. What should I call you?"
    );

    $statement = vc_db()->prepare(
        "INSERT INTO `" . vcHcbTable() . "` (
            `thread_uuid`,
            `visitor_token`,
            `status`,
            `stage`,
            `user_name`,
            `contact_number`,
            `email_address`,
            `concern`,
            `page_url`,
            `page_title`,
            `ip_address`,
            `context_json`,
            `transcript_json`,
            `last_sender`,
            `last_message_preview`,
            `last_message_at`,
            `created_at`,
            `updated_at`
        ) VALUES (
            :thread_uuid,
            :visitor_token,
            'bot_collecting',
            'ask_name',
            '',
            '',
            '',
            '',
            :page_url,
            :page_title,
            :ip_address,
            :context_json,
            :transcript_json,
            'bot',
            :last_message_preview,
            :last_message_at,
            :created_at,
            :updated_at
        )"
    );
    $statement->execute(
        array(
            ':thread_uuid' => $threadUuid,
            ':visitor_token' => $visitorToken,
            ':page_url' => (string) ($context['page_url'] ?? ''),
            ':page_title' => (string) ($context['page_title'] ?? ''),
            ':ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ':context_json' => vcHcbJsonEncode($context),
            ':transcript_json' => vcHcbJsonEncode(array($welcome)),
            ':last_message_preview' => vcHcbPreview($welcome['text']),
            ':last_message_at' => vcHcbNow(),
            ':created_at' => vcHcbNow(),
            ':updated_at' => vcHcbNow(),
        )
    );

    return vcHcbFetchThreadByUuid($threadUuid) ?? array();
}

function vcHcbSaveThread(array $thread): array
{
    $statement = vc_db()->prepare(
        "UPDATE `" . vcHcbTable() . "`
         SET `status` = :status,
             `stage` = :stage,
             `user_name` = :user_name,
             `contact_number` = :contact_number,
             `email_address` = :email_address,
             `concern` = :concern,
             `page_url` = :page_url,
             `page_title` = :page_title,
             `context_json` = :context_json,
             `transcript_json` = :transcript_json,
             `unread_admin` = :unread_admin,
             `unread_user` = :unread_user,
             `admin_joined` = :admin_joined,
             `assigned_admin_id` = :assigned_admin_id,
             `assigned_admin_name` = :assigned_admin_name,
             `last_sender` = :last_sender,
             `last_message_preview` = :last_message_preview,
             `last_message_at` = :last_message_at,
             `closed_at` = :closed_at,
             `updated_at` = :updated_at
         WHERE `thread_uuid` = :thread_uuid
         LIMIT 1"
    );

    $messages = (array) ($thread['transcript_items'] ?? array());
    $lastMessage = $messages === array() ? array('sender' => 'bot', 'text' => '', 'meta' => array()) : (array) end($messages);
    $context = is_array($thread['context'] ?? null) ? $thread['context'] : array();
    $statement->execute(
        array(
            ':status' => (string) ($thread['status'] ?? 'bot_collecting'),
            ':stage' => (string) ($thread['stage'] ?? 'ask_name'),
            ':user_name' => vcHcbSanitizeText((string) ($thread['user_name'] ?? ''), 191),
            ':contact_number' => vcHcbSanitizeText((string) ($thread['contact_number'] ?? ''), 40),
            ':email_address' => vcHcbSanitizeText((string) ($thread['email_address'] ?? ''), 191),
            ':concern' => vcHcbSanitizeText((string) ($thread['concern'] ?? ''), 255),
            ':page_url' => vcHcbSanitizeText((string) ($thread['page_url'] ?? ''), 255),
            ':page_title' => vcHcbSanitizeText((string) ($thread['page_title'] ?? ''), 255),
            ':context_json' => vcHcbJsonEncode($context),
            ':transcript_json' => vcHcbJsonEncode($messages),
            ':unread_admin' => (int) ($thread['unread_admin'] ?? 0),
            ':unread_user' => (int) ($thread['unread_user'] ?? 0),
            ':admin_joined' => !empty($thread['admin_joined']) ? 1 : 0,
            ':assigned_admin_id' => (int) ($thread['assigned_admin_id'] ?? 0),
            ':assigned_admin_name' => vcHcbSanitizeText((string) ($thread['assigned_admin_name'] ?? ''), 191),
            ':last_sender' => vcHcbSanitizeText((string) ($lastMessage['sender'] ?? 'bot'), 20),
            ':last_message_preview' => vcHcbMessagePreviewFromEntry($lastMessage, 255),
            ':last_message_at' => vcHcbNow(),
            ':closed_at' => isset($thread['closed_at']) && is_string($thread['closed_at']) && $thread['closed_at'] !== '' ? $thread['closed_at'] : null,
            ':updated_at' => vcHcbNow(),
            ':thread_uuid' => (string) ($thread['thread_uuid'] ?? ''),
        )
    );

    return vcHcbFetchThreadByUuid((string) ($thread['thread_uuid'] ?? '')) ?? $thread;
}

function vcHcbApplyContext(array $thread, array $context): array
{
    $thread['page_url'] = (string) ($context['page_url'] ?? ($thread['page_url'] ?? ''));
    $thread['page_title'] = (string) ($context['page_title'] ?? ($thread['page_title'] ?? ''));
    $thread['context'] = array_merge(is_array($thread['context'] ?? null) ? $thread['context'] : array(), $context);

    return $thread;
}

function vcHcbAppendTranscriptMessage(array $thread, string $sender, string $text, array $meta = array()): array
{
    $messages = is_array($thread['transcript_items'] ?? null) ? $thread['transcript_items'] : array();
    $messages[] = vcHcbMessage($sender, $text, $meta);
    $thread['transcript_items'] = $messages;

    return $thread;
}

function vcHcbValidateName(string $value): bool
{
    if ($value === '') {
        return false;
    }

    if (function_exists('mb_strlen')) {
        return mb_strlen($value) >= 2;
    }

    return strlen($value) >= 2;
}

function vcHcbNormalizePhone(string $value): string
{
    return trim((string) preg_replace('/[^\d+ ]+/', '', $value));
}

function vcHcbValidatePhone(string $value): bool
{
    $digits = preg_replace('/\D+/', '', $value) ?? '';
    $length = strlen($digits);
    return $length >= 7 && $length <= 15;
}

function vcHcbValidateEmail(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function vcHcbOpenVisitorThread(array $payload): array
{
    $visitorToken = vcHcbNormalizeToken((string) ($payload['visitor_token'] ?? ''));
    $threadUuid = vcHcbNormalizeThreadUuid((string) ($payload['thread_uuid'] ?? ''));
    $context = vcHcbContextFromRequest($payload);
    $thread = null;

    if ($threadUuid !== '') {
        $thread = vcHcbFetchThreadForVisitor($threadUuid, $visitorToken);
    }

    if (is_array($thread) && (string) ($thread['status'] ?? '') === 'closed') {
        $thread = null;
    }

    if (!is_array($thread)) {
        $latest = vcHcbFetchLatestVisitorThread($visitorToken);
        if (is_array($latest) && (string) ($latest['status'] ?? '') !== 'closed') {
            $thread = $latest;
        }
    }

    if (!is_array($thread)) {
        $thread = vcHcbInsertThread($visitorToken, $context);
    } else {
        $thread = vcHcbApplyContext($thread, $context);
        if (!empty($payload['opened'])) {
            $thread['unread_user'] = 0;
        }
        $thread = vcHcbSaveThread($thread);
    }

    return $thread;
}

function vcHcbHandleVisitorMessage(array $thread, string $message, array $context, array $meta = array()): array
{
    $thread = vcHcbApplyContext($thread, $context);
    $message = vcHcbSanitizeMessageText($message, 2000);
    $meta = vcHcbNormalizeMessageMeta($meta);
    $hasAttachments = !empty($meta['attachments']);

    $stage = (string) ($thread['stage'] ?? 'ask_name');
    $status = (string) ($thread['status'] ?? 'bot_collecting');

    if ($status === 'closed') {
        if ($message !== '' || $hasAttachments) {
            $thread = vcHcbAppendTranscriptMessage($thread, 'user', $message, $meta);
        }
        $thread = vcHcbAppendTranscriptMessage($thread, 'bot', 'This conversation has been closed. Please start a new chat if you need anything else.');
        return vcHcbSaveThread($thread);
    }

    if ($stage !== 'live' && $message === '') {
        throw new RuntimeException('Please answer the current prompt in text before sending.', 422);
    }

    if ($stage === 'live' && $message === '' && !$hasAttachments) {
        throw new RuntimeException('Please enter a message or add an attachment before sending.', 422);
    }

    $thread = vcHcbAppendTranscriptMessage($thread, 'user', $message, $meta);

    if ($stage === 'ask_name') {
        if (!vcHcbValidateName($message)) {
            $thread = vcHcbAppendTranscriptMessage($thread, 'bot', 'I would love to address you properly. Please share your name.');
            return vcHcbSaveThread($thread);
        }

        $thread['user_name'] = $message;
        $thread['stage'] = 'ask_phone';
        $thread = vcHcbAppendTranscriptMessage(
            $thread,
            'bot',
            "Thanks, {$message}. If this chat gets interrupted, what mobile number should our team use to reach you?"
        );

        return vcHcbSaveThread($thread);
    }

    if ($stage === 'ask_phone') {
        if (!vcHcbValidatePhone($message)) {
            $thread = vcHcbAppendTranscriptMessage($thread, 'bot', 'Please share a valid contact number so our team can reach you if this chat drops.');
            return vcHcbSaveThread($thread);
        }

        $thread['contact_number'] = vcHcbNormalizePhone($message);
        $thread['stage'] = 'ask_email';
        $thread = vcHcbAppendTranscriptMessage(
            $thread,
            'bot',
            'Perfect. Which email address should we use so we can send you a copy of this chat and any useful follow-up?'
        );

        return vcHcbSaveThread($thread);
    }

    if ($stage === 'ask_email') {
        if (!vcHcbValidateEmail($message)) {
            $thread = vcHcbAppendTranscriptMessage($thread, 'bot', 'Please share a valid email address. That helps us send your chat summary and the right follow-up.');
            return vcHcbSaveThread($thread);
        }

        $thread['email_address'] = strtolower($message);
        $thread['stage'] = 'ask_concern';
        $thread = vcHcbAppendTranscriptMessage(
            $thread,
            'bot',
            'Great, thank you. What would you like help with today? You can share your concern, service interest, or business goal in a line or two.'
        );

        return vcHcbSaveThread($thread);
    }

    if ($stage === 'ask_concern') {
        if (function_exists('mb_strlen') ? mb_strlen($message) < 6 : strlen($message) < 6) {
            $thread = vcHcbAppendTranscriptMessage($thread, 'bot', 'Please share a little more detail so I can guide you properly before a human teammate joins.');
            return vcHcbSaveThread($thread);
        }

        $thread['concern'] = $message;
        $thread['stage'] = 'live';
        $thread['status'] = 'waiting_admin';
        $thread['unread_admin'] = ((int) ($thread['unread_admin'] ?? 0)) + 1;

        $match = vcHcbMatchKnowledgeBase($message);
        $thread = vcHcbAppendTranscriptMessage(
            $thread,
            'bot',
            "Thank you. I have shared your request with our human team. While they review it, here is a quick direction:\n\n" . (string) ($match['answer'] ?? '')
        );
        $thread = vcHcbAppendTranscriptMessage(
            $thread,
            'bot',
            'A human teammate can now join this conversation. Feel free to keep sending more details while you wait.'
        );

        return vcHcbSaveThread($thread);
    }

    $thread['status'] = !empty($thread['admin_joined']) ? 'live' : 'waiting_admin';
    $thread['unread_admin'] = ((int) ($thread['unread_admin'] ?? 0)) + 1;

    if (empty($thread['admin_joined'])) {
        if ($message !== '') {
            $match = vcHcbMatchKnowledgeBase($message);
            $thread = vcHcbAppendTranscriptMessage(
                $thread,
                'bot',
                "While our human team joins, here is a quick answer from my side:\n\n" . (string) ($match['answer'] ?? '')
            );
        } elseif ($hasAttachments) {
            $thread = vcHcbAppendTranscriptMessage(
                $thread,
                'bot',
                'Thanks for sharing that attachment. A human teammate has been alerted and will review it shortly.'
            );
        }
    }

    return vcHcbSaveThread($thread);
}

function vcHcbPrepareVisitorResponse(array $thread): array
{
    return array(
        'thread_uuid' => (string) ($thread['thread_uuid'] ?? ''),
        'visitor_token' => (string) ($thread['visitor_token'] ?? ''),
        'status' => (string) ($thread['status'] ?? 'bot_collecting'),
        'stage' => (string) ($thread['stage'] ?? 'ask_name'),
        'admin_joined' => !empty($thread['admin_joined']),
        'assigned_admin_name' => (string) ($thread['assigned_admin_name'] ?? ''),
        'user_name' => (string) ($thread['user_name'] ?? ''),
        'contact_number' => (string) ($thread['contact_number'] ?? ''),
        'email_address' => (string) ($thread['email_address'] ?? ''),
        'concern' => (string) ($thread['concern'] ?? ''),
        'messages' => vcHcbPrepareTranscriptItems($thread),
        'unread_user' => (int) ($thread['unread_user'] ?? 0),
        'updated_at' => (string) ($thread['updated_at'] ?? vcHcbNow()),
    );
}

function vcHcbAdminList(array $options = array()): array
{
    $status = strtolower(trim((string) ($options['status'] ?? '')));
    $where = '';
    $params = array();

    if (in_array($status, array('bot_collecting', 'waiting_admin', 'live', 'closed'), true)) {
        $where = 'WHERE `status` = :status';
        $params[':status'] = $status;
    }

    $statement = vc_db()->prepare(
        "SELECT *
         FROM `" . vcHcbTable() . "`
         {$where}
         ORDER BY (`unread_admin` > 0) DESC, `last_message_at` DESC, `id` DESC"
    );
    $statement->execute($params);

    $rows = array();
    foreach ($statement->fetchAll() as $row) {
        $thread = vcHcbHydrateThread($row);
        $rows[] = array(
            'id' => (int) $thread['id'],
            'thread_uuid' => (string) $thread['thread_uuid'],
            'status' => (string) $thread['status'],
            'stage' => (string) $thread['stage'],
            'user_name' => vcHcbThreadDisplayName($thread),
            'contact_number' => (string) ($thread['contact_number'] ?? ''),
            'email_address' => (string) ($thread['email_address'] ?? ''),
            'concern' => (string) ($thread['concern'] ?? ''),
            'page_url' => (string) ($thread['page_url'] ?? ''),
            'page_title' => (string) ($thread['page_title'] ?? ''),
            'last_sender' => (string) ($thread['last_sender'] ?? ''),
            'last_message_preview' => (string) ($thread['last_message_preview'] ?? ''),
            'last_message_at' => (string) ($thread['last_message_at'] ?? ''),
            'unread_admin' => (int) ($thread['unread_admin'] ?? 0),
            'admin_joined' => !empty($thread['admin_joined']),
            'assigned_admin_name' => (string) ($thread['assigned_admin_name'] ?? ''),
        );
    }

    return $rows;
}

function vcHcbAdminThreadDetail(array $thread, bool $markRead = true): array
{
    if ($markRead) {
        $thread['unread_admin'] = 0;
        $thread = vcHcbSaveThread($thread);
    }

    return array(
        'id' => (int) ($thread['id'] ?? 0),
        'thread_uuid' => (string) ($thread['thread_uuid'] ?? ''),
        'status' => (string) ($thread['status'] ?? ''),
        'stage' => (string) ($thread['stage'] ?? ''),
        'user_name' => vcHcbThreadDisplayName($thread),
        'contact_number' => (string) ($thread['contact_number'] ?? ''),
        'email_address' => (string) ($thread['email_address'] ?? ''),
        'concern' => (string) ($thread['concern'] ?? ''),
        'page_url' => (string) ($thread['page_url'] ?? ''),
        'page_title' => (string) ($thread['page_title'] ?? ''),
        'ip_address' => (string) ($thread['ip_address'] ?? ''),
        'context' => is_array($thread['context'] ?? null) ? $thread['context'] : array(),
        'messages' => vcHcbPrepareTranscriptItems($thread),
        'unread_admin' => (int) ($thread['unread_admin'] ?? 0),
        'unread_user' => (int) ($thread['unread_user'] ?? 0),
        'admin_joined' => !empty($thread['admin_joined']),
        'assigned_admin_name' => (string) ($thread['assigned_admin_name'] ?? ''),
        'last_message_at' => (string) ($thread['last_message_at'] ?? ''),
        'created_at' => (string) ($thread['created_at'] ?? ''),
    );
}

function vcHcbAdminClaimThread(array $thread, array $admin): array
{
    $thread['admin_joined'] = true;
    $thread['status'] = (string) ($thread['status'] ?? '') === 'closed' ? 'closed' : 'live';
    $thread['stage'] = 'live';
    $thread['assigned_admin_id'] = (int) ($admin['id'] ?? 0);
    $thread['assigned_admin_name'] = (string) ($admin['full_name'] ?? 'Support Team');
    $thread['unread_admin'] = 0;

    return vcHcbSaveThread($thread);
}

function vcHcbAdminSendMessage(array $thread, string $message, array $admin, array $meta = array()): array
{
    $message = vcHcbSanitizeMessageText($message, 2000);
    $meta = vcHcbNormalizeMessageMeta($meta);
    if ($message === '' && empty($meta['attachments'])) {
        throw new RuntimeException('Please enter a message or add an attachment before sending.', 422);
    }

    $thread['admin_joined'] = true;
    $thread['status'] = 'live';
    $thread['stage'] = 'live';
    $thread['assigned_admin_id'] = (int) ($admin['id'] ?? 0);
    $thread['assigned_admin_name'] = (string) ($admin['full_name'] ?? 'Support Team');
    $thread['unread_admin'] = 0;
    $thread['unread_user'] = ((int) ($thread['unread_user'] ?? 0)) + 1;
    $meta['admin_name'] = (string) ($admin['full_name'] ?? 'Support Team');
    $thread = vcHcbAppendTranscriptMessage(
        $thread,
        'admin',
        $message,
        $meta
    );

    return vcHcbSaveThread($thread);
}

function vcHcbAdminCloseThread(array $thread): array
{
    $thread['status'] = 'closed';
    $thread['closed_at'] = vcHcbNow();
    $thread['unread_admin'] = 0;

    return vcHcbSaveThread($thread);
}

function vcHcbAdminNotificationRows(int $limit = 5): array
{
    $statement = vc_db()->prepare(
        "SELECT *
         FROM `" . vcHcbTable() . "`
         WHERE `unread_admin` > 0
           AND `status` <> 'closed'
         ORDER BY `last_message_at` DESC, `id` DESC
         LIMIT :limit"
    );
    $statement->bindValue(':limit', max(1, min($limit, 20)), PDO::PARAM_INT);
    $statement->execute();

    $rows = array();
    foreach ($statement->fetchAll() as $row) {
        $thread = vcHcbHydrateThread($row);
        $rows[] = array(
            'thread_uuid' => (string) $thread['thread_uuid'],
            'user_name' => vcHcbThreadDisplayName($thread),
            'concern' => (string) ($thread['concern'] ?? ''),
            'preview' => (string) ($thread['last_message_preview'] ?? ''),
            'status' => (string) ($thread['status'] ?? ''),
            'unread_admin' => (int) ($thread['unread_admin'] ?? 0),
            'last_message_at' => (string) ($thread['last_message_at'] ?? ''),
        );
    }

    return $rows;
}
