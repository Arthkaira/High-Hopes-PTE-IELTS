<?php
declare(strict_types=1);

require_once __DIR__ . '/_ahcb-lib.php';

try {
    vcAhcbRequireUser('json');
    vc_json_response(
        array(
            'ok' => true,
            'alerts' => vcHcbAdminNotificationRows(5),
            'manage_url' => vc_admin_route_url('hcb/ahcb'),
        )
    );
} catch (Throwable $exception) {
    vcAhcbRespondException($exception);
}
