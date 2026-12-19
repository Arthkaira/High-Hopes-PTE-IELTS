<?php
declare(strict_types=1);

require_once __DIR__ . '/_frm-lib.php';

try {
    vcFrmRequirePost();
    $payload = vcFrmPayload();
    $mode = strtolower(trim((string) ($payload['mode'] ?? '')));

    if ($mode === 'all') {
        $deleted = vcFrmDeleteAll('nwl');
        vc_json_response(
            array(
                'ok' => true,
                'message' => $deleted . ' lead(s) deleted successfully.',
            )
        );
    }

    $id = (int) ($payload['id'] ?? 0);
    if ($id < 1) {
        throw new RuntimeException('Invalid lead identifier.', 422);
    }

    $deleted = vcFrmDeleteLead('nwl', $id);
    vc_json_response(
        array(
            'ok' => true,
            'message' => $deleted > 0 ? 'Lead deleted successfully.' : 'Lead was already removed.',
        )
    );
} catch (Throwable $exception) {
    vcFrmRespondException($exception);
}
