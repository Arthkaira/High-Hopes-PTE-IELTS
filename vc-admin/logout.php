<?php
declare(strict_types=1);

define('VC_SECURE', true);
define('VC_ADMIN_SKIP_AUTO_GUARD', true);

require_once __DIR__ . '/vc-secure/vc-auth.php';

vc_admin_logout(true);