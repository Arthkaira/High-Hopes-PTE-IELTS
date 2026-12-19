<?php
declare(strict_types=1);

require_once __DIR__ . '/_frm-lib.php';

try {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id < 1) {
        throw new RuntimeException('Invalid lead identifier.', 422);
    }

    vc_json_response(
        array(
            'ok' => true,
            'row' => vcFrmFetchDetail('cnt', $id),
        )
    );
} catch (Throwable $exception) {
    vcFrmRespondException($exception);
}
