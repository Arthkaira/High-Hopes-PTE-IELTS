<?php
declare(strict_types=1);

require_once __DIR__ . '/_frm-lib.php';

try {
    vc_json_response(
        array(
            'ok' => true,
            'rows' => vcFrmFetchRows('cnt'),
        )
    );
} catch (Throwable $exception) {
    vcFrmRespondException($exception);
}
