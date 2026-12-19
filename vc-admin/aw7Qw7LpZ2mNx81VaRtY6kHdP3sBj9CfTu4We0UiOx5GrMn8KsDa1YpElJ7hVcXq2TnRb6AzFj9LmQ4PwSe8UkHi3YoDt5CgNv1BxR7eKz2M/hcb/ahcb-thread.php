<?php
declare(strict_types=1);

require_once __DIR__ . '/_ahcb-lib.php';

try {
    vcAhcbRequireUser('json');
    $threadUuid = vcHcbNormalizeThreadUuid((string) ($_GET['thread'] ?? ''));
    if ($threadUuid === '') {
        throw new RuntimeException('Invalid chat thread requested.', 422);
    }

    $thread = vcAhcbThreadOrFail($threadUuid);
    $markRead = !isset($_GET['mark_read']) || (string) $_GET['mark_read'] !== '0';

    vc_json_response(
        array(
            'ok' => true,
            'thread' => vcHcbAdminThreadDetail($thread, $markRead),
        )
    );
} catch (Throwable $exception) {
    vcAhcbRespondException($exception);
}
