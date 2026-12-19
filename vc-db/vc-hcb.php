<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once __DIR__ . '/vc-hcb-lib.php';

function vcHcbPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

try {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $action = strtolower(trim((string) ($_GET['action'] ?? '')));
    $payload = $method === 'POST' ? vcHcbPayload() : $_GET;
    if ($action === '') {
        $action = strtolower(trim((string) ($payload['action'] ?? 'bootstrap')));
    }

    if ($action === 'bootstrap') {
        $thread = vcHcbOpenVisitorThread($payload);
        vc_json_response(
            array(
                'ok' => true,
                'thread' => vcHcbPrepareVisitorResponse($thread),
            )
        );
    }

    if ($action === 'send') {
        if ($method !== 'POST') {
            throw new RuntimeException('This action requires a POST request.', 405);
        }

        $threadUuid = vcHcbNormalizeThreadUuid((string) ($payload['thread_uuid'] ?? ''));
        $visitorToken = vcHcbNormalizeToken((string) ($payload['visitor_token'] ?? ''));
        $thread = vcHcbFetchThreadForVisitor($threadUuid, $visitorToken);
        if (!is_array($thread)) {
            throw new RuntimeException('Chat session not found. Please reopen the assistant.', 404);
        }

        $attachments = vcHcbUploadedAttachments('attachment_files');
        $meta = array();
        if ($attachments !== array()) {
            $meta['attachments'] = $attachments;
        }

        $replyTo = vcHcbBuildReplyMeta($thread, (string) ($payload['reply_to_id'] ?? ''));
        if ($replyTo !== array()) {
            $meta['reply_to'] = $replyTo;
        }

        $thread = vcHcbHandleVisitorMessage(
            $thread,
            (string) ($payload['message'] ?? ''),
            vcHcbContextFromRequest($payload),
            $meta
        );
        vc_json_response(
            array(
                'ok' => true,
                'thread' => vcHcbPrepareVisitorResponse($thread),
            )
        );
    }

    if ($action === 'poll') {
        $threadUuid = vcHcbNormalizeThreadUuid((string) ($payload['thread_uuid'] ?? ''));
        $visitorToken = vcHcbNormalizeToken((string) ($payload['visitor_token'] ?? ''));
        $thread = vcHcbFetchThreadForVisitor($threadUuid, $visitorToken);
        if (!is_array($thread)) {
            throw new RuntimeException('Chat session not found.', 404);
        }

        if (!empty($payload['opened'])) {
            $thread['unread_user'] = 0;
            $thread = vcHcbSaveThread($thread);
        }

        vc_json_response(
            array(
                'ok' => true,
                'thread' => vcHcbPrepareVisitorResponse($thread),
            )
        );
    }

    throw new RuntimeException('Invalid chatbot action requested.', 400);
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
