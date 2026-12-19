<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

define('VC_ADMIN_SKIP_AUTO_GUARD', true);
require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-auth.php';
vc_admin_guard_admin_request(array('response' => 'json'));
require_once dirname(__DIR__, 3) . '/vc-includes/aly/aly-lib.php';

try {
    $range = vcAlyDateRange($_GET['from'] ?? null, $_GET['to'] ?? null);
    $data = vcAlyFetchDashboardData(vc_db(), $range);
    $data['generated_at'] = date('c');

    vc_json_response(array(
        'ok' => true,
        'data' => $data,
    ));
} catch (Throwable $exception) {
    vc_json_response(array(
        'ok' => false,
        'message' => 'Analytics data could not be loaded.',
    ), 500);
}
