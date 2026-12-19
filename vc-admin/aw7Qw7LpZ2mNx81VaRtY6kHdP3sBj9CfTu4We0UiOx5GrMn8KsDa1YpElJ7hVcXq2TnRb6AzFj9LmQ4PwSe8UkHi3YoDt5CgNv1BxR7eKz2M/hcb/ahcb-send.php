<?php
declare(strict_types=1);

require_once __DIR__ . '/_ahcb-lib.php';

try {
    $user = vcAhcbRequireUser('json');
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }

    $payload = vcAhcbPayload();
    $action = strtolower(trim((string) ($payload['action'] ?? 'send')));
    $threadUuid = vcHcbNormalizeThreadUuid((string) ($payload['thread_uuid'] ?? ''));
    if ($threadUuid === '') {
        throw new RuntimeException('Invalid chat thread requested.', 422);
    }

    $thread = vcAhcbThreadOrFail($threadUuid);

    if ($action === 'claim') {
        $thread = vcHcbAdminClaimThread($thread, $user);
    } elseif ($action === 'close') {
        $thread = vcHcbAdminCloseThread($thread);
    } else {
        $attachments = vcHcbUploadedAttachments('attachment_files');
        $meta = array();
        if ($attachments !== array()) {
            $meta['attachments'] = $attachments;
        }

        $replyTo = vcHcbBuildReplyMeta($thread, (string) ($payload['reply_to_id'] ?? ''));
        if ($replyTo !== array()) {
            $meta['reply_to'] = $replyTo;
        }

        $thread = vcHcbAdminSendMessage($thread, (string) ($payload['message'] ?? ''), $user, $meta);
    }

    vc_json_response(
        array(
            'ok' => true,
            'thread' => vcHcbAdminThreadDetail($thread, true),
        )
    );
} catch (Throwable $exception) {
    vcAhcbRespondException($exception);
}
