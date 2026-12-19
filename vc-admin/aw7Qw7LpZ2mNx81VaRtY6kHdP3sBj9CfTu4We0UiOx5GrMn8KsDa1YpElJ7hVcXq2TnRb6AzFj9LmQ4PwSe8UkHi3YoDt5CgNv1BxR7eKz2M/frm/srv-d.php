<?php
declare(strict_types=1);

require_once __DIR__ . '/_frm-lib.php';

try {
    $payload = vcFrmPayload();
    $mode = strtolower(trim((string) ($payload['mode'] ?? $_POST['mode'] ?? $_GET['mode'] ?? '')));

    if ($mode === 'all') {
        $deleted = vcFrmDeleteAll('srv');
        vc_json_response(
            array(
                'ok' => true,
                'message' => $deleted . ' lead(s) deleted successfully.',
            )
        );
    }

    $id = (int) ($payload['id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
    if ($id < 1) {
        throw new RuntimeException('Invalid lead identifier.', 422);
    }

    $deleted = vcFrmDeleteLead('srv', $id);
    vc_json_response(
        array(
            'ok' => true,
            'message' => $deleted > 0 ? 'Lead deleted successfully.' : 'Lead was already removed.',
        )
    );
} catch (Throwable $exception) {
    vcFrmRespondException($exception);
}
