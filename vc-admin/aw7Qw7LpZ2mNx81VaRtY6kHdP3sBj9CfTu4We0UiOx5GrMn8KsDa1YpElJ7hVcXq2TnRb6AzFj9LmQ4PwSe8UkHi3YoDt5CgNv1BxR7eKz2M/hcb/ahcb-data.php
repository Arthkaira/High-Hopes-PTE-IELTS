<?php
declare(strict_types=1);

require_once __DIR__ . '/_ahcb-lib.php';

try {
    vcAhcbRequireUser('json');
    $allThreads = vcHcbAdminList();
    $statusFilter = strtolower(trim((string) ($_GET['status'] ?? '')));
    $threads = $statusFilter === '' || $statusFilter === 'all'
        ? $allThreads
        : array_values(
            array_filter(
                $allThreads,
                static function (array $row) use ($statusFilter): bool {
                    return (string) ($row['status'] ?? '') === $statusFilter;
                }
            )
        );

    $counts = array(
        'total' => count($allThreads),
        'waiting' => 0,
        'live' => 0,
        'closed' => 0,
        'collecting' => 0,
    );

    foreach ($allThreads as $thread) {
        $status = (string) ($thread['status'] ?? '');
        if ($status === 'waiting_admin') {
            $counts['waiting']++;
        } elseif ($status === 'live') {
            $counts['live']++;
        } elseif ($status === 'closed') {
            $counts['closed']++;
        } else {
            $counts['collecting']++;
        }
    }

    vc_json_response(
        array(
            'ok' => true,
            'threads' => $threads,
            'counts' => $counts,
        )
    );
} catch (Throwable $exception) {
    vcAhcbRespondException($exception);
}
