<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

if (!defined('VC_ADMIN_SKIP_AUTO_GUARD')) {
    define('VC_ADMIN_SKIP_AUTO_GUARD', true);
}

require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-auth.php';
require_once dirname(__DIR__, 3) . '/vc-db/vc-hcb-lib.php';

function vcAhcbRequireUser(string $responseType = 'json'): array
{
    $user = vc_admin_guard_admin_request(array('response' => $responseType));

    if (!vc_admin_user_can('forms_human_chat_bot', $user)) {
        vc_admin_handle_forbidden($responseType);
    }

    return $user;
}

function vcAhcbPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcAhcbThreadOrFail(string $threadUuid): array
{
    $thread = vcHcbFetchThreadByUuid($threadUuid);
    if (!is_array($thread)) {
        throw new RuntimeException('Chat thread not found.', 404);
    }

    return $thread;
}

function vcAhcbRespondException(Throwable $exception): void
{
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
