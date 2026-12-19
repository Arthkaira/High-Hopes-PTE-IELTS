<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

if (!defined('VC_ADMIN_SKIP_AUTO_GUARD')) {
    define('VC_ADMIN_SKIP_AUTO_GUARD', true);
}

require_once dirname(__DIR__) . '/vc-secure/vc-auth.php';
require_once dirname(__DIR__, 2) . '/vc-includes/aly/aly-lib.php';

function vcDshExistingTables(PDO $pdo): array
{
    static $tables = null;

    if ($tables !== null) {
        return $tables;
    }

    $tables = array();

    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
        if (isset($row[0]) && $row[0] !== '') {
            $tables[(string) $row[0]] = true;
        }
    }

    return $tables;
}

function vcDshHasTable(PDO $pdo, string $table): bool
{
    $tables = vcDshExistingTables($pdo);
    return isset($tables[$table]);
}

function vcDshFirstNonEmpty(array $values, string $fallback = '-'): string
{
    foreach ($values as $value) {
        $text = trim((string) $value);
        if ($text !== '') {
            return $text;
        }
    }

    return $fallback;
}

function vcDshExcerpt(string $value, int $limit = 82): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    if ($value === '') {
        return 'No extra detail added yet.';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, max(0, $limit - 1))) . '...';
    }

    if (strlen($value) <= $limit) {
        return $value;
    }

    return rtrim(substr($value, 0, max(0, $limit - 1))) . '...';
}

function vcDshShortNumber(int $value): string
{
    $absValue = abs($value);

    if ($absValue >= 1000000) {
        return number_format($value / 1000000, 1) . 'M';
    }

    if ($absValue >= 1000) {
        return number_format($value / 1000, 1) . 'K';
    }

    return number_format($value);
}

function vcDshTimeAgo(?string $dateTime): string
{
    $dateTime = trim((string) $dateTime);

    if ($dateTime === '') {
        return 'Just now';
    }

    try {
        $date = new DateTimeImmutable($dateTime);
        $now = new DateTimeImmutable('now');
    } catch (Throwable $exception) {
        return $dateTime;
    }

    $diffSeconds = max(0, $now->getTimestamp() - $date->getTimestamp());

    if ($diffSeconds < 60) {
        return 'Just now';
    }

    if ($diffSeconds < 3600) {
        return (string) floor($diffSeconds / 60) . ' min ago';
    }

    if ($diffSeconds < 86400) {
        return (string) floor($diffSeconds / 3600) . ' hrs ago';
    }

    if ($diffSeconds < 604800) {
        return (string) floor($diffSeconds / 86400) . ' days ago';
    }

    return $date->format('d M Y');
}

function vcDshDisplayDate(?string $dateTime, string $fallback = 'Pending'): string
{
    $dateTime = trim((string) $dateTime);

    if ($dateTime === '') {
        return $fallback;
    }

    $timestamp = strtotime($dateTime);
    if ($timestamp === false) {
        return $dateTime;
    }

    return date('d M Y, h:i A', $timestamp);
}

function vcDshGreeting(): string
{
    $hour = (int) date('G');

    if ($hour < 12) {
        return 'Good morning';
    }

    if ($hour < 17) {
        return 'Good afternoon';
    }

    return 'Good evening';
}

function vcDshPermissionCount(?array $user): int
{
    if (vc_admin_user_is_developer($user)) {
        return count(vc_admin_permission_catalog());
    }

    return count((array) ($user['permissions'] ?? array()));
}

function vcDshVisibleNavCount(?array $user): int
{
    $count = 0;

    foreach (vc_admin_sidebar_definition() as $section) {
        if (($section['kind'] ?? '') !== 'items') {
            continue;
        }

        foreach ((array) ($section['items'] ?? array()) as $item) {
            if (($item['type'] ?? '') === 'link') {
                $permission = (string) ($item['permission'] ?? '');

                if ($permission === '' || vc_admin_user_can($permission, $user)) {
                    $count += 1;
                }

                continue;
            }

            if (($item['type'] ?? '') !== 'group') {
                continue;
            }

            if (!empty($item['developer_only']) && !vc_admin_user_is_developer($user)) {
                continue;
            }

            foreach ((array) ($item['children'] ?? array()) as $child) {
                $permission = (string) ($child['permission'] ?? '');

                if ($permission === '' || vc_admin_user_can($permission, $user)) {
                    $count += 1;
                }
            }
        }
    }

    return $count;
}

function vcDshFetchOrganization(PDO $pdo): array
{
    $fallback = array(
        'organization_name' => SITE_NAME,
        'site_name' => SITE_NAME,
        'tagline' => 'AI automation, growth systems and high-signal lead operations.',
        'primary_email' => ADMIN_EMAIL,
        'primary_phone' => '',
        'website' => SITE_URL,
    );

    $table = vc_db_table('org');

    if (!vcDshHasTable($pdo, $table)) {
        return $fallback;
    }

    $statement = $pdo->query(
        "SELECT
            `organization_name`,
            `site_name`,
            `tagline`,
            `primary_email`,
            `primary_phone`,
            `website`
         FROM `{$table}`
         ORDER BY CASE WHEN `profile_key` = 'primary' THEN 0 ELSE 1 END, `status` DESC, `id` ASC
         LIMIT 1"
    );
    $row = $statement->fetch();

    if (!is_array($row)) {
        return $fallback;
    }

    return array(
        'organization_name' => vcDshFirstNonEmpty(array($row['organization_name'] ?? '', $row['site_name'] ?? '', SITE_NAME), SITE_NAME),
        'site_name' => vcDshFirstNonEmpty(array($row['site_name'] ?? '', $row['organization_name'] ?? '', SITE_NAME), SITE_NAME),
        'tagline' => vcDshFirstNonEmpty(array($row['tagline'] ?? '', $fallback['tagline']), $fallback['tagline']),
        'primary_email' => vcDshFirstNonEmpty(array($row['primary_email'] ?? '', ADMIN_EMAIL), ADMIN_EMAIL),
        'primary_phone' => trim((string) ($row['primary_phone'] ?? '')),
        'website' => vcDshFirstNonEmpty(array($row['website'] ?? '', SITE_URL), SITE_URL),
    );
}

function vcDshFetchFormStats(PDO $pdo, array $modules, ?array $user): array
{
    $stats = array();

    foreach ($modules as $key => $module) {
        $table = (string) $module['table'];
        $dateColumn = (string) $module['date_column'];
        $row = array(
            'key' => $key,
            'label' => (string) $module['label'],
            'route' => (string) $module['route'],
            'permission' => (string) $module['permission'],
            'icon' => (string) $module['icon'],
            'tone' => (string) $module['tone'],
            'category' => (string) $module['category'],
            'can_view' => vc_admin_user_can((string) $module['permission'], $user),
            'total' => 0,
            'today' => 0,
            'last_30' => 0,
            'last_at' => '',
        );

        if (vcDshHasTable($pdo, $table)) {
            $statement = $pdo->query(
                "SELECT
                    COUNT(*) AS `total`,
                    COALESCE(SUM(CASE WHEN `{$dateColumn}` >= CURDATE() THEN 1 ELSE 0 END), 0) AS `today_count`,
                    COALESCE(SUM(CASE WHEN `{$dateColumn}` >= (CURDATE() - INTERVAL 29 DAY) THEN 1 ELSE 0 END), 0) AS `recent_count`,
                    MAX(`{$dateColumn}`) AS `last_at`
                 FROM `{$table}`"
            );
            $result = $statement->fetch() ?: array();
            $row['total'] = (int) ($result['total'] ?? 0);
            $row['today'] = (int) ($result['today_count'] ?? 0);
            $row['last_30'] = (int) ($result['recent_count'] ?? 0);
            $row['last_at'] = (string) ($result['last_at'] ?? '');
        }

        $stats[$key] = $row;
    }

    return $stats;
}

function vcDshFetchJobStats(PDO $pdo): array
{
    $table = vc_db_table('jmApp');
    $stats = array(
        'pending' => 0,
        'recent' => array(),
    );

    if (!vcDshHasTable($pdo, $table)) {
        return $stats;
    }

    $countStatement = $pdo->query(
        "SELECT
            COALESCE(SUM(CASE WHEN LOWER(`application_status`) = 'pending' THEN 1 ELSE 0 END), 0) AS `pending_count`
         FROM `{$table}`"
    );
    $countRow = $countStatement->fetch() ?: array();
    $stats['pending'] = (int) ($countRow['pending_count'] ?? 0);

    $recentStatement = $pdo->query(
        "SELECT `id`, `apply_date`, `job_title`, `first_name`, `last_name`, `email`, `application_status`
         FROM `{$table}`
         ORDER BY `apply_date` DESC, `id` DESC
         LIMIT 5"
    );

    foreach ($recentStatement->fetchAll() as $row) {
        $stats['recent'][] = array(
            'title' => vcDshFirstNonEmpty(array(trim((string) (($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))), $row['email'] ?? '', 'Job applicant'), 'Job applicant'),
            'meta' => vcDshFirstNonEmpty(array($row['job_title'] ?? '', 'Job application'), 'Job application'),
            'status' => strtolower(trim((string) ($row['application_status'] ?? 'pending'))),
            'date' => (string) ($row['apply_date'] ?? ''),
        );
    }

    return $stats;
}

function vcDshFetchBlogStats(PDO $pdo): array
{
    $table = vc_db_table('blg');
    $stats = array(
        'published' => 0,
        'draft' => 0,
        'scheduled' => 0,
        'archived' => 0,
        'recent' => array(),
    );

    if (!vcDshHasTable($pdo, $table)) {
        return $stats;
    }

    $countStatement = $pdo->query(
        "SELECT `status`, COUNT(*) AS `total`
         FROM `{$table}`
         GROUP BY `status`"
    );

    foreach ($countStatement->fetchAll() as $row) {
        $statusKey = strtolower(trim((string) ($row['status'] ?? '')));
        if (isset($stats[$statusKey])) {
            $stats[$statusKey] = (int) ($row['total'] ?? 0);
        }
    }

    $recentStatement = $pdo->query(
        "SELECT `id`, `title`, `status`, `published_at`, `scheduled_at`, `updated_at`
         FROM `{$table}`
         ORDER BY `updated_at` DESC, `id` DESC
         LIMIT 5"
    );

    foreach ($recentStatement->fetchAll() as $row) {
        $statusKey = strtolower(trim((string) ($row['status'] ?? 'draft')));
        $dateValue = '';

        if ($statusKey === 'published') {
            $dateValue = (string) ($row['published_at'] ?? '');
        } elseif ($statusKey === 'scheduled') {
            $dateValue = (string) ($row['scheduled_at'] ?? '');
        }

        if ($dateValue === '') {
            $dateValue = (string) ($row['updated_at'] ?? '');
        }

        $stats['recent'][] = array(
            'title' => vcDshFirstNonEmpty(array($row['title'] ?? '', 'Untitled post'), 'Untitled post'),
            'status' => $statusKey,
            'date' => $dateValue,
        );
    }

    return $stats;
}

function vcDshFetchChatStats(PDO $pdo): array
{
    $table = vc_db_table('hcb');
    $stats = array(
        'unread' => 0,
        'live' => 0,
        'waiting_admin' => 0,
        'open' => 0,
        'recent' => array(),
    );

    if (!vcDshHasTable($pdo, $table)) {
        return $stats;
    }

    $countStatement = $pdo->query(
        "SELECT
            COALESCE(SUM(CASE WHEN `unread_admin` > 0 AND `status` <> 'closed' THEN 1 ELSE 0 END), 0) AS `unread_count`,
            COALESCE(SUM(CASE WHEN `status` = 'live' THEN 1 ELSE 0 END), 0) AS `live_count`,
            COALESCE(SUM(CASE WHEN `status` = 'waiting_admin' THEN 1 ELSE 0 END), 0) AS `waiting_count`,
            COALESCE(SUM(CASE WHEN `status` <> 'closed' THEN 1 ELSE 0 END), 0) AS `open_count`
         FROM `{$table}`"
    );
    $countRow = $countStatement->fetch() ?: array();
    $stats['unread'] = (int) ($countRow['unread_count'] ?? 0);
    $stats['live'] = (int) ($countRow['live_count'] ?? 0);
    $stats['waiting_admin'] = (int) ($countRow['waiting_count'] ?? 0);
    $stats['open'] = (int) ($countRow['open_count'] ?? 0);

    $recentStatement = $pdo->query(
        "SELECT `thread_uuid`, `user_name`, `concern`, `status`, `unread_admin`, `last_message_at`, `last_message_preview`
         FROM `{$table}`
         ORDER BY (`unread_admin` > 0) DESC, `last_message_at` DESC, `id` DESC
         LIMIT 5"
    );

    foreach ($recentStatement->fetchAll() as $row) {
        $stats['recent'][] = array(
            'title' => vcDshFirstNonEmpty(array($row['user_name'] ?? '', 'Live chat visitor'), 'Live chat visitor'),
            'meta' => vcDshFirstNonEmpty(array($row['concern'] ?? '', 'Support conversation'), 'Support conversation'),
            'status' => strtolower(trim((string) ($row['status'] ?? 'bot_collecting'))),
            'unread_admin' => (int) ($row['unread_admin'] ?? 0),
            'date' => (string) ($row['last_message_at'] ?? ''),
            'preview' => vcDshExcerpt((string) ($row['last_message_preview'] ?? ''), 60),
        );
    }

    return $stats;
}

function vcDshFetchUserStats(PDO $pdo): array
{
    $table = vc_admin_users_table();
    $stats = array(
        'total' => 0,
        'active' => 0,
        'developers' => 0,
        'admins' => 0,
        'users' => 0,
    );

    if (!vcDshHasTable($pdo, $table)) {
        return $stats;
    }

    $statement = $pdo->query(
        "SELECT
            COUNT(*) AS `total_count`,
            COALESCE(SUM(CASE WHEN `is_active` = 1 THEN 1 ELSE 0 END), 0) AS `active_count`,
            COALESCE(SUM(CASE WHEN `user_type` = 'developer' THEN 1 ELSE 0 END), 0) AS `developer_count`,
            COALESCE(SUM(CASE WHEN `user_type` = 'admin' THEN 1 ELSE 0 END), 0) AS `admin_count`,
            COALESCE(SUM(CASE WHEN `user_type` = 'user' THEN 1 ELSE 0 END), 0) AS `user_count`
         FROM `{$table}`"
    );
    $row = $statement->fetch() ?: array();

    $stats['total'] = (int) ($row['total_count'] ?? 0);
    $stats['active'] = (int) ($row['active_count'] ?? 0);
    $stats['developers'] = (int) ($row['developer_count'] ?? 0);
    $stats['admins'] = (int) ($row['admin_count'] ?? 0);
    $stats['users'] = (int) ($row['user_count'] ?? 0);

    return $stats;
}

function vcDshDecodeJson(string $value): array
{
    $value = trim($value);

    if ($value === '') {
        return array();
    }

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : array();
}

function vcDshLegacyActivityItem(array $module, array $row): array
{
    $formInfo = vcDshDecodeJson((string) ($row['form_info'] ?? ''));
    $fillDate = (string) ($row['fill_date'] ?? '');
    $title = $module['label'];
    $meta = $module['label'];
    $note = '';

    switch ((string) $module['key']) {
        case 'ba':
            $title = vcDshFirstNonEmpty(array($formInfo['name'] ?? '', $formInfo['email'] ?? '', 'Enquiry request'), 'Enquiry request');
            $meta = vcDshFirstNonEmpty(array($formInfo['subject'] ?? '', 'Enquire Management'), 'Enquire Management');
            $appointmentDate = trim((string) ($formInfo['appointment_date'] ?? ''));
            $note = $appointmentDate !== ''
                ? 'Meeting date: ' . vcDshDisplayDate($appointmentDate, $appointmentDate)
                : vcDshExcerpt((string) ($formInfo['message'] ?? ''), 72);
            break;

        case 'cnt':
            $title = vcDshFirstNonEmpty(array($formInfo['name'] ?? '', $formInfo['email'] ?? '', 'Contact enquiry'), 'Contact enquiry');
            $meta = vcDshFirstNonEmpty(array($formInfo['subject'] ?? '', 'Contact Us'), 'Contact Us');
            $note = vcDshExcerpt((string) ($formInfo['message'] ?? ''), 72);
            break;

        case 'sa':
            $title = vcDshFirstNonEmpty(array($formInfo['website_url'] ?? '', 'SEO audit request'), 'SEO audit request');
            $meta = vcDshFirstNonEmpty(array($formInfo['audit_source'] ?? '', 'SEO Audit'), 'SEO Audit');
            $note = 'Audit request captured for review.';
            break;

        case 'nwl':
            $title = vcDshFirstNonEmpty(array($formInfo['email'] ?? '', 'Newsletter subscriber'), 'Newsletter subscriber');
            $meta = vcDshFirstNonEmpty(array($formInfo['source'] ?? '', 'Newsletter'), 'Newsletter');
            $note = 'Subscriber successfully joined the list.';
            break;
    }

    return array(
        'timestamp' => strtotime($fillDate) ?: 0,
        'date' => $fillDate,
        'date_display' => vcDshTimeAgo($fillDate),
        'label' => (string) $module['label'],
        'title' => $title,
        'meta' => $meta,
        'note' => $note,
        'href' => (string) $module['route'],
        'tone' => (string) $module['tone'],
    );
}

function vcDshFetchRecentActivity(PDO $pdo, array $modules, ?array $user): array
{
    $items = array();

    foreach ($modules as $module) {
        if (!vc_admin_user_can((string) $module['permission'], $user)) {
            continue;
        }

        $table = (string) $module['table'];

        if (!vcDshHasTable($pdo, $table)) {
            continue;
        }

        if ((string) $module['key'] === 'srv') {
            $statement = $pdo->query(
                "SELECT `id`, `post_date`, `full_name`, `number`, `mail`, `service`
                 FROM `{$table}`
                 ORDER BY `post_date` DESC, `id` DESC
                 LIMIT 3"
            );

            foreach ($statement->fetchAll() as $row) {
                $postDate = (string) ($row['post_date'] ?? '');
                $items[] = array(
                    'timestamp' => strtotime($postDate) ?: 0,
                    'date' => $postDate,
                    'date_display' => vcDshTimeAgo($postDate),
                    'label' => (string) $module['label'],
                    'title' => vcDshFirstNonEmpty(array($row['full_name'] ?? '', $row['mail'] ?? '', 'Quick service lead'), 'Quick service lead'),
                    'meta' => vcDshFirstNonEmpty(array($row['service'] ?? '', 'Quick Service'), 'Quick Service'),
                    'note' => vcDshFirstNonEmpty(array($row['number'] ?? '', 'Phone number shared'), 'Phone number shared'),
                    'href' => (string) $module['route'],
                    'tone' => (string) $module['tone'],
                );
            }

            continue;
        }

        if ((string) $module['key'] === 'ja') {
            $statement = $pdo->query(
                "SELECT `id`, `apply_date`, `job_title`, `first_name`, `last_name`, `email`, `application_status`
                 FROM `{$table}`
                 ORDER BY `apply_date` DESC, `id` DESC
                 LIMIT 3"
            );

            foreach ($statement->fetchAll() as $row) {
                $applyDate = (string) ($row['apply_date'] ?? '');
                $items[] = array(
                    'timestamp' => strtotime($applyDate) ?: 0,
                    'date' => $applyDate,
                    'date_display' => vcDshTimeAgo($applyDate),
                    'label' => (string) $module['label'],
                    'title' => vcDshFirstNonEmpty(array(trim((string) (($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))), $row['email'] ?? '', 'Job application'), 'Job application'),
                    'meta' => vcDshFirstNonEmpty(array($row['job_title'] ?? '', 'Career lead'), 'Career lead'),
                    'note' => 'Status: ' . vcDshFirstNonEmpty(array($row['application_status'] ?? '', 'pending'), 'pending'),
                    'href' => (string) $module['route'],
                    'tone' => (string) $module['tone'],
                );
            }

            continue;
        }

        $statement = $pdo->query(
            "SELECT `id`, `fill_date`, `form_info`
             FROM `{$table}`
             ORDER BY `fill_date` DESC, `id` DESC
             LIMIT 3"
        );

        foreach ($statement->fetchAll() as $row) {
            $items[] = vcDshLegacyActivityItem($module, $row);
        }
    }

    if (vc_admin_user_can('forms_human_chat_bot', $user)) {
        $chatTable = vc_db_table('hcb');

        if (vcDshHasTable($pdo, $chatTable)) {
            $statement = $pdo->query(
                "SELECT `thread_uuid`, `user_name`, `concern`, `status`, `unread_admin`, `last_message_at`, `last_message_preview`
                 FROM `{$chatTable}`
                 ORDER BY (`unread_admin` > 0) DESC, `last_message_at` DESC, `id` DESC
                 LIMIT 3"
            );

            foreach ($statement->fetchAll() as $row) {
                $lastMessageAt = (string) ($row['last_message_at'] ?? '');
                $statusLabel = trim((string) ($row['status'] ?? 'live'));
                $items[] = array(
                    'timestamp' => strtotime($lastMessageAt) ?: 0,
                    'date' => $lastMessageAt,
                    'date_display' => vcDshTimeAgo($lastMessageAt),
                    'label' => 'Human Chat Bot',
                    'title' => vcDshFirstNonEmpty(array($row['user_name'] ?? '', 'Live chat visitor'), 'Live chat visitor'),
                    'meta' => vcDshFirstNonEmpty(array($row['concern'] ?? '', ucfirst(str_replace('_', ' ', $statusLabel))), ucfirst(str_replace('_', ' ', $statusLabel))),
                    'note' => ((int) ($row['unread_admin'] ?? 0) > 0)
                        ? (string) ((int) $row['unread_admin']) . ' unread admin messages'
                        : vcDshExcerpt((string) ($row['last_message_preview'] ?? ''), 72),
                    'href' => vc_admin_route_url('hcb/ahcb'),
                    'tone' => 'danger',
                );
            }
        }
    }

    if (vc_admin_user_can_any(array('blog_upload', 'blog_manage'), $user)) {
        $blogTable = vc_db_table('blg');

        if (vcDshHasTable($pdo, $blogTable)) {
            $statement = $pdo->query(
                "SELECT `title`, `status`, `published_at`, `scheduled_at`, `updated_at`
                 FROM `{$blogTable}`
                 ORDER BY `updated_at` DESC, `id` DESC
                 LIMIT 3"
            );

            foreach ($statement->fetchAll() as $row) {
                $statusKey = strtolower(trim((string) ($row['status'] ?? 'draft')));
                $dateValue = '';

                if ($statusKey === 'published') {
                    $dateValue = (string) ($row['published_at'] ?? '');
                } elseif ($statusKey === 'scheduled') {
                    $dateValue = (string) ($row['scheduled_at'] ?? '');
                }

                if ($dateValue === '') {
                    $dateValue = (string) ($row['updated_at'] ?? '');
                }

                $items[] = array(
                    'timestamp' => strtotime($dateValue) ?: 0,
                    'date' => $dateValue,
                    'date_display' => vcDshTimeAgo($dateValue),
                    'label' => 'Blogs Manager',
                    'title' => vcDshFirstNonEmpty(array($row['title'] ?? '', 'Untitled post'), 'Untitled post'),
                    'meta' => ucfirst($statusKey),
                    'note' => ($statusKey === 'published')
                        ? 'Content is now live on the website.'
                        : (($statusKey === 'scheduled') ? 'Scheduled for an upcoming release.' : 'Still inside the editorial pipeline.'),
                    'href' => vc_admin_route_url('blg/ablg'),
                    'tone' => 'indigo',
                );
            }
        }
    }

    usort(
        $items,
        static function (array $left, array $right): int {
            return (int) $right['timestamp'] <=> (int) $left['timestamp'];
        }
    );

    return array_slice($items, 0, 12);
}

function vcDshStatusBadgeClass(string $status): string
{
    $status = strtolower(trim($status));

    switch ($status) {
        case 'published':
        case 'live':
        case 'active':
            return 'is-success';

        case 'scheduled':
        case 'waiting_admin':
        case 'pending':
            return 'is-warning';

        case 'archived':
        case 'closed':
            return 'is-muted';

        default:
            return 'is-info';
    }
}

$vcDshUser = vc_admin_guard_admin_request();
$vcDshPdo = vc_db();
$vcDshOrganization = vcDshFetchOrganization($vcDshPdo);
$vcDshRange = vcAlyDateRange(date('Y-m-d', strtotime('-29 days')), date('Y-m-d'));
$vcDshAnalytics = array(
    'range' => $vcDshRange,
    'summary' => array(
        'pageviews' => 0,
        'visitors' => 0,
        'sessions' => 0,
        'avg_duration' => 0.0,
        'bounce_rate' => 0.0,
        'live_sessions' => 0,
    ),
    'series' => vcAlyFillSeries(array(), $vcDshRange['from'], (int) $vcDshRange['days']),
    'source_split' => array(),
);
$vcDshLive = array(
    'summary' => array(
        'live_sessions' => 0,
        'top_source' => 'Direct',
        'top_location' => 'No active location',
        'mobile_share' => 0.0,
    ),
    'sessions' => array(),
);

try {
    $vcDshAnalytics = vcAlyFetchDashboardData($vcDshPdo, $vcDshRange);
    $vcDshLive = vcAlyFetchLiveViewData($vcDshPdo);
} catch (Throwable $exception) {
}

$vcDshFormModules = array(
    'ba' => array(
        'key' => 'ba',
        'label' => 'Enquire Management',
        'route' => vc_admin_route_url('frm/ba'),
        'permission' => 'forms_book_appointment',
        'icon' => 'mdi mdi-calendar-check-outline',
        'tone' => 'primary',
        'category' => 'lead',
        'table' => vc_db_table('ba'),
        'date_column' => 'fill_date',
    ),
    'srv' => array(
        'key' => 'srv',
        'label' => 'Quick Service',
        'route' => vc_admin_route_url('frm/srv'),
        'permission' => 'forms_quick_service',
        'icon' => 'mdi mdi-rocket-launch-outline',
        'tone' => 'info',
        'category' => 'lead',
        'table' => vc_db_table('ctaSrv'),
        'date_column' => 'post_date',
    ),
    'cnt' => array(
        'key' => 'cnt',
        'label' => 'Contact Us',
        'route' => vc_admin_route_url('frm/cnt'),
        'permission' => 'forms_contact_us',
        'icon' => 'mdi mdi-email-outline',
        'tone' => 'success',
        'category' => 'lead',
        'table' => vc_db_table('cnt'),
        'date_column' => 'fill_date',
    ),
    'sa' => array(
        'key' => 'sa',
        'label' => 'SEO Audit',
        'route' => vc_admin_route_url('frm/sa'),
        'permission' => 'forms_seo_audit',
        'icon' => 'mdi mdi-magnify-scan',
        'tone' => 'warning',
        'category' => 'lead',
        'table' => vc_db_table('sa'),
        'date_column' => 'fill_date',
    ),
    'nwl' => array(
        'key' => 'nwl',
        'label' => 'Newsletter',
        'route' => vc_admin_route_url('frm/nwl'),
        'permission' => 'forms_newsletter',
        'icon' => 'mdi mdi-newspaper-variant-outline',
        'tone' => 'indigo',
        'category' => 'subscriber',
        'table' => vc_db_table('nwl'),
        'date_column' => 'fill_date',
    ),
    'ja' => array(
        'key' => 'ja',
        'label' => 'Job Applications',
        'route' => vc_admin_route_url('frm/ja'),
        'permission' => 'forms_job_applications',
        'icon' => 'mdi mdi-briefcase-search-outline',
        'tone' => 'danger',
        'category' => 'talent',
        'table' => vc_db_table('jmApp'),
        'date_column' => 'apply_date',
    ),
);

$vcDshFormStats = vcDshFetchFormStats($vcDshPdo, $vcDshFormModules, $vcDshUser);
$vcDshVisibleForms = array_values(
    array_filter(
        $vcDshFormStats,
        static function (array $module): bool {
            return !empty($module['can_view']);
        }
    )
);
$vcDshJobStats = vcDshFetchJobStats($vcDshPdo);
$vcDshBlogStats = vcDshFetchBlogStats($vcDshPdo);
$vcDshChatStats = vcDshFetchChatStats($vcDshPdo);
$vcDshUserStats = vcDshFetchUserStats($vcDshPdo);
$vcDshRecentActivity = vcDshFetchRecentActivity($vcDshPdo, $vcDshFormModules, $vcDshUser);

$vcDshCanAnalytics = vc_admin_user_can('analytics', $vcDshUser);
$vcDshCanChat = vc_admin_user_can('forms_human_chat_bot', $vcDshUser);
$vcDshCanBlog = vc_admin_user_can_any(array('blog_upload', 'blog_manage'), $vcDshUser);
$vcDshCanUsers = vc_admin_user_can('users_manage', $vcDshUser);
$vcDshCanOrg = vc_admin_user_can('tool_organization', $vcDshUser);

$vcDshLeadToday = 0;
$vcDshLeadLast30 = 0;
$vcDshHasLeadModule = false;
$vcDshDemandLabels = array();
$vcDshDemandValues = array();

foreach ($vcDshVisibleForms as $module) {
    if ($module['category'] === 'lead') {
        $vcDshHasLeadModule = true;
        $vcDshLeadToday += (int) $module['today'];
        $vcDshLeadLast30 += (int) $module['last_30'];
    }

    $vcDshDemandLabels[] = (string) $module['label'];
    $vcDshDemandValues[] = (int) $module['last_30'];
}

$vcDshQuickLinkDefs = array(
    array(
        'label' => 'Analytics',
        'copy' => 'Traffic, journeys and top sources',
        'href' => vc_admin_route_url('aly/aaly'),
        'icon' => 'mdi mdi-chart-line',
        'permissions' => array('analytics'),
    ),
    array(
        'label' => 'Quick Service',
        'copy' => 'Respond to fast-moving service enquiries',
        'href' => vc_admin_route_url('frm/srv'),
        'icon' => 'mdi mdi-rocket-launch-outline',
        'permissions' => array('forms_quick_service'),
    ),
    array(
        'label' => 'Human Chat',
        'copy' => 'Jump into active support threads',
        'href' => vc_admin_route_url('hcb/ahcb'),
        'icon' => 'mdi mdi-headset',
        'permissions' => array('forms_human_chat_bot'),
    ),
    array(
        'label' => 'Blog Pipeline',
        'copy' => 'Manage drafts, schedules and live posts',
        'href' => vc_admin_route_url('blg/ablg'),
        'icon' => 'mdi mdi-notebook-edit-outline',
        'permissions' => array('blog_upload', 'blog_manage'),
    ),
    array(
        'label' => 'Organization',
        'copy' => 'Update company profile and brand data',
        'href' => vc_admin_route_url('tas/org/aorg'),
        'icon' => 'mdi mdi-domain',
        'permissions' => array('tool_organization'),
    ),
    array(
        'label' => 'User Manager',
        'copy' => 'Create accounts and permission sets',
        'href' => vc_admin_route_url('usr/ausr'),
        'icon' => 'mdi mdi-account-cog-outline',
        'permissions' => array('users_manage'),
    ),
);

$vcDshQuickLinks = array_values(
    array_filter(
        $vcDshQuickLinkDefs,
        static function (array $link) use ($vcDshUser): bool {
            return vc_admin_user_can_any((array) ($link['permissions'] ?? array()), $vcDshUser);
        }
    )
);

$vcDshQueueItems = array();

if ($vcDshCanChat) {
    $vcDshQueueItems[] = array(
        'label' => 'Unread chats',
        'count' => (int) $vcDshChatStats['unread'],
        'hint' => 'Admin replies still pending in active conversations.',
        'href' => vc_admin_route_url('hcb/ahcb'),
        'icon' => 'mdi mdi-chat-processing-outline',
        'tone' => 'danger',
    );
    $vcDshQueueItems[] = array(
        'label' => 'Waiting for admin',
        'count' => (int) $vcDshChatStats['waiting_admin'],
        'hint' => 'Threads moved past bot collection and need manual takeover.',
        'href' => vc_admin_route_url('hcb/ahcb'),
        'icon' => 'mdi mdi-account-clock-outline',
        'tone' => 'warning',
    );
}

if (vc_admin_user_can('forms_job_applications', $vcDshUser)) {
    $vcDshQueueItems[] = array(
        'label' => 'Pending applications',
        'count' => (int) $vcDshJobStats['pending'],
        'hint' => 'Career submissions still waiting for first review.',
        'href' => vc_admin_route_url('frm/ja'),
        'icon' => 'mdi mdi-briefcase-search-outline',
        'tone' => 'indigo',
    );
}

if ($vcDshCanBlog) {
    $vcDshQueueItems[] = array(
        'label' => 'Draft blogs',
        'count' => (int) $vcDshBlogStats['draft'],
        'hint' => 'Posts still inside writing or approval workflow.',
        'href' => vc_admin_route_url('blg/ablg'),
        'icon' => 'mdi mdi-file-document-edit-outline',
        'tone' => 'primary',
    );
    $vcDshQueueItems[] = array(
        'label' => 'Scheduled blogs',
        'count' => (int) $vcDshBlogStats['scheduled'],
        'hint' => 'Content already prepared for upcoming release windows.',
        'href' => vc_admin_route_url('blg/ablg'),
        'icon' => 'mdi mdi-clock-time-four-outline',
        'tone' => 'success',
    );
}

if (!empty($vcDshFormStats['srv']['can_view'])) {
    $vcDshQueueItems[] = array(
        'label' => 'Today quick service',
        'count' => (int) $vcDshFormStats['srv']['today'],
        'hint' => 'High-intent service enquiries collected today.',
        'href' => vc_admin_route_url('frm/srv'),
        'icon' => 'mdi mdi-rocket-outline',
        'tone' => 'info',
    );
}

if (!empty($vcDshFormStats['cnt']['can_view'])) {
    $vcDshQueueItems[] = array(
        'label' => 'Today contact leads',
        'count' => (int) $vcDshFormStats['cnt']['today'],
        'hint' => 'General contact requests that should be routed fast.',
        'href' => vc_admin_route_url('frm/cnt'),
        'icon' => 'mdi mdi-email-fast-outline',
        'tone' => 'success',
    );
}

$vcDshOpenQueueCount = 0;
foreach ($vcDshQueueItems as $item) {
    $vcDshOpenQueueCount += (int) $item['count'];
}

$vcDshMetricCards = array();

if ($vcDshCanAnalytics) {
    $vcDshMetricCards[] = array(
        'label' => 'Live sessions',
        'value' => vcDshShortNumber((int) ($vcDshLive['summary']['live_sessions'] ?? 0)),
        'hint' => 'Active visitors in the last 5 minutes',
        'icon' => 'mdi mdi-access-point',
        'tone' => 'primary',
    );
    $vcDshMetricCards[] = array(
        'label' => 'Visitors in 30 days',
        'value' => vcDshShortNumber((int) ($vcDshAnalytics['summary']['visitors'] ?? 0)),
        'hint' => $vcDshRange['label'],
        'icon' => 'mdi mdi-account-group-outline',
        'tone' => 'info',
    );
}

if ($vcDshHasLeadModule) {
    $vcDshMetricCards[] = array(
        'label' => 'Enquiries in 30 days',
        'value' => vcDshShortNumber($vcDshLeadLast30),
        'hint' => 'Bookings, quick service, contacts and audits',
        'icon' => 'mdi mdi-handshake-outline',
        'tone' => 'success',
    );
    $vcDshMetricCards[] = array(
        'label' => 'New enquiries today',
        'value' => vcDshShortNumber($vcDshLeadToday),
        'hint' => 'Fresh leads needing prompt follow-up',
        'icon' => 'mdi mdi-bell-ring-outline',
        'tone' => 'warning',
    );
}

if ($vcDshCanChat) {
    $vcDshMetricCards[] = array(
        'label' => 'Unread chat threads',
        'value' => vcDshShortNumber((int) $vcDshChatStats['unread']),
        'hint' => 'Open admin replies waiting right now',
        'icon' => 'mdi mdi-message-badge-outline',
        'tone' => 'danger',
    );
}

if (vc_admin_user_can('forms_job_applications', $vcDshUser)) {
    $vcDshMetricCards[] = array(
        'label' => 'Pending applications',
        'value' => vcDshShortNumber((int) $vcDshJobStats['pending']),
        'hint' => 'Career pipeline waiting for review',
        'icon' => 'mdi mdi-briefcase-clock-outline',
        'tone' => 'indigo',
    );
}

if ($vcDshCanBlog) {
    $vcDshMetricCards[] = array(
        'label' => 'Published blogs',
        'value' => vcDshShortNumber((int) $vcDshBlogStats['published']),
        'hint' => 'Live content pieces available on the site',
        'icon' => 'mdi mdi-post-outline',
        'tone' => 'primary',
    );
}

if ($vcDshCanUsers) {
    $vcDshMetricCards[] = array(
        'label' => 'Team accounts',
        'value' => vcDshShortNumber((int) $vcDshUserStats['active']),
        'hint' => 'Currently active admin and staff accounts',
        'icon' => 'mdi mdi-shield-account-outline',
        'tone' => 'success',
    );
}

$vcDshTrendConfig = array(
    'labels' => array_map(
        static function (array $row): string {
            return (string) ($row['label'] ?? '');
        },
        (array) ($vcDshAnalytics['series'] ?? array())
    ),
    'pageviews' => array_map(
        static function (array $row): int {
            return (int) ($row['pageviews'] ?? 0);
        },
        (array) ($vcDshAnalytics['series'] ?? array())
    ),
    'visitors' => array_map(
        static function (array $row): int {
            return (int) ($row['visitors'] ?? 0);
        },
        (array) ($vcDshAnalytics['series'] ?? array())
    ),
    'sessions' => array_map(
        static function (array $row): int {
            return (int) ($row['sessions'] ?? 0);
        },
        (array) ($vcDshAnalytics['series'] ?? array())
    ),
);

$vcDshDemandColors = array('#0b4db7', '#16b4ff', '#24c39c', '#f4b400', '#7257ff', '#ff6a5c');
$vcDshDemandConfig = array(
    'labels' => $vcDshDemandLabels,
    'values' => $vcDshDemandValues,
    'colors' => array_slice($vcDshDemandColors, 0, max(1, count($vcDshDemandLabels))),
);

$vcDshConfig = array(
    'trend' => $vcDshTrendConfig,
    'demand' => $vcDshDemandConfig,
);

$vcDshTopSources = array_slice((array) ($vcDshAnalytics['source_split'] ?? array()), 0, 5);
$vcDshLiveSessions = array_slice((array) ($vcDshLive['sessions'] ?? array()), 0, 6);
$vcDshPrimaryDomain = (string) parse_url((string) ($vcDshOrganization['website'] ?? SITE_URL), PHP_URL_HOST);
$vcDshHeroStats = array();

if ($vcDshCanAnalytics) {
    $vcDshHeroStats[] = array(
        'label' => 'Live now',
        'value' => (int) ($vcDshLive['summary']['live_sessions'] ?? 0),
        'copy' => 'active sessions',
    );
} else {
    $vcDshHeroStats[] = array(
        'label' => 'Forms',
        'value' => count($vcDshVisibleForms),
        'copy' => 'visible modules',
    );
}

$vcDshHeroStats[] = array(
    'label' => 'Queues',
    'value' => $vcDshOpenQueueCount,
    'copy' => 'items waiting',
);
$vcDshHeroStats[] = array(
    'label' => 'Unlocked',
    'value' => vcDshVisibleNavCount($vcDshUser),
    'copy' => 'admin routes',
);

$vcDshHeroFootPrimary = $vcDshCanAnalytics
    ? array(
        'label' => 'Average page attention',
        'value' => vcAlyFormatDuration((float) ($vcDshAnalytics['summary']['avg_duration'] ?? 0)),
    )
    : array(
        'label' => 'Permissions',
        'value' => vcDshShortNumber(vcDshPermissionCount($vcDshUser)),
    );

$vcDshHeroFootSecondary = $vcDshCanAnalytics
    ? array(
        'label' => 'Top live source',
        'value' => (string) ($vcDshLive['summary']['top_source'] ?? 'Direct'),
    )
    : array(
        'label' => 'Active accounts',
        'value' => vcDshShortNumber((int) ($vcDshUserStats['active'] ?? 0)),
    );
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>Dashboard | High Hopes PTE & IELTS Admin</title>
  <?php require_once '../vc-includes/vc-hLnk.php'; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="dsh.css">
</head>

<body>
  <div class="container-scroller vcDshPage">
    <?php require_once '../vc-includes/vc-h.php'; ?>
    <?php require_once '../vc-includes/vc-dshBc.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcDshWrap">
            <section class="vcDshHero">
              <div class="vcDshHeroGlow vcDshHeroGlowA"></div>
              <div class="vcDshHeroGlow vcDshHeroGlowB"></div>
              <div class="vcDshHeroGrid">
                <div class="vcDshHeroMain">
                  <div class="vcDshEyebrow">
                    <span class="vcDshEyebrowIcon"><i class="mdi mdi-view-dashboard-outline"></i></span>
                    <span><?php echo htmlspecialchars((string) ($vcDshOrganization['organization_name'] ?? SITE_NAME), ENT_QUOTES, 'UTF-8'); ?> control room</span>
                  </div>
                  <h1 class="vcDshHeroTitle"><?php echo htmlspecialchars(vcDshGreeting() . ', ' . vc_admin_user_display_name($vcDshUser), ENT_QUOTES, 'UTF-8'); ?></h1>
                  <p class="vcDshHeroText">Monitor traffic, enquiries, content readiness, support response load and admin access from one place without jumping across modules.</p>
                  <div class="vcDshHeroMeta">
                    <span class="vcDshMetaPill"><?php echo htmlspecialchars($vcDshRange['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="vcDshMetaPill"><?php echo htmlspecialchars($vcDshPrimaryDomain !== '' ? $vcDshPrimaryDomain : SITE_URL, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="vcDshMetaPill"><?php echo htmlspecialchars(vc_admin_user_type_label((string) ($vcDshUser['user_type'] ?? 'user')), ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                  <div class="vcDshHeroActions">
                    <?php foreach (array_slice($vcDshQuickLinks, 0, 4) as $vcDshQuickLink): ?>
                    <a class="vcDshHeroAction" href="<?php echo htmlspecialchars((string) $vcDshQuickLink['href'], ENT_QUOTES, 'UTF-8'); ?>">
                      <span class="vcDshHeroActionIcon"><i class="<?php echo htmlspecialchars((string) $vcDshQuickLink['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                      <span>
                        <strong><?php echo htmlspecialchars((string) $vcDshQuickLink['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <small><?php echo htmlspecialchars((string) $vcDshQuickLink['copy'], ENT_QUOTES, 'UTF-8'); ?></small>
                      </span>
                    </a>
                    <?php endforeach; ?>
                    <?php if (in_array((string) ($vcDshUser['user_type'] ?? ''), array('admin', 'user'), true)): ?>
    <a class="vcDshHeroAction"
       href="<?php echo htmlspecialchars(vc_admin_route_url('usr/cpwd'), ENT_QUOTES, 'UTF-8'); ?>">
        <span class="vcDshHeroActionIcon">
            <i class="mdi mdi-lock-reset"></i>
        </span>
        <span>
            <strong>Change Password</strong>
            <small>Update your account password</small>
        </span>
    </a>
<?php endif; ?>
                  </div>
                </div>

                <aside class="vcDshHeroSide">
                  <div class="vcDshHeroCard">
                    <div class="vcDshHeroCardHead">
                      <span>Operations snapshot</span>
                      <strong><?php echo htmlspecialchars(vcDshDisplayDate(date('Y-m-d H:i:s')), ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="vcDshHeroStats">
                      <?php foreach ($vcDshHeroStats as $vcDshHeroStat): ?>
                      <div class="vcDshHeroStat">
                        <strong><?php echo htmlspecialchars(vcDshShortNumber((int) $vcDshHeroStat['value']), ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span><?php echo htmlspecialchars((string) $vcDshHeroStat['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <small><?php echo htmlspecialchars((string) $vcDshHeroStat['copy'], ENT_QUOTES, 'UTF-8'); ?></small>
                      </div>
                      <?php endforeach; ?>
                    </div>
                    <div class="vcDshHeroFoot">
                      <div>
                        <span><?php echo htmlspecialchars((string) $vcDshHeroFootPrimary['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <strong><?php echo htmlspecialchars((string) $vcDshHeroFootPrimary['value'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      </div>
                      <div>
                        <span><?php echo htmlspecialchars((string) $vcDshHeroFootSecondary['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <strong><?php echo htmlspecialchars((string) $vcDshHeroFootSecondary['value'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      </div>
                    </div>
                  </div>
                </aside>
              </div>
            </section>

            <?php if ($vcDshMetricCards !== array()): ?>
            <section class="vcDshMetricGrid">
              <?php foreach ($vcDshMetricCards as $vcDshMetric): ?>
              <article class="vcDshMetricCard">
                <div class="vcDshMetricIcon is-<?php echo htmlspecialchars((string) $vcDshMetric['tone'], ENT_QUOTES, 'UTF-8'); ?>">
                  <i class="<?php echo htmlspecialchars((string) $vcDshMetric['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                </div>
                <div class="vcDshMetricBody">
                  <span class="vcDshMetricLabel"><?php echo htmlspecialchars((string) $vcDshMetric['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                  <strong class="vcDshMetricValue"><?php echo htmlspecialchars((string) $vcDshMetric['value'], ENT_QUOTES, 'UTF-8'); ?></strong>
                  <small class="vcDshMetricHint"><?php echo htmlspecialchars((string) $vcDshMetric['hint'], ENT_QUOTES, 'UTF-8'); ?></small>
                </div>
              </article>
              <?php endforeach; ?>
            </section>
            <?php endif; ?>

            <section class="vcDshBoardGrid">
              <?php if ($vcDshCanAnalytics): ?>
              <article class="vcDshPanel vcDshSpan8">
                <div class="vcDshPanelHead">
                  <div>
                    <span class="vcDshPanelEyebrow">First-party analytics</span>
                    <h2 class="vcDshPanelTitle">Traffic momentum</h2>
                    <p class="vcDshPanelText">Daily pageviews, visitors and sessions across the last 30 days pulled directly from your own analytics table.</p>
                  </div>
                  <a class="vcDshPanelLink" href="<?php echo htmlspecialchars(vc_admin_route_url('aly/aaly'), ENT_QUOTES, 'UTF-8'); ?>">Open analytics <i class="mdi mdi-arrow-top-right"></i></a>
                </div>
                <div class="vcDshTrendStats">
                  <div class="vcDshTrendStat">
                    <span>Pageviews</span>
                    <strong><?php echo htmlspecialchars(number_format((int) ($vcDshAnalytics['summary']['pageviews'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="vcDshTrendStat">
                    <span>Sessions</span>
                    <strong><?php echo htmlspecialchars(number_format((int) ($vcDshAnalytics['summary']['sessions'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="vcDshTrendStat">
                    <span>Bounce rate</span>
                    <strong><?php echo htmlspecialchars(number_format((float) ($vcDshAnalytics['summary']['bounce_rate'] ?? 0), 1) . '%', ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                </div>
                <div class="vcDshCanvasWrap">
                  <canvas id="vcDshTrendChart" height="120"></canvas>
                </div>
              </article>
              <?php endif; ?>

              <?php if ($vcDshVisibleForms !== array()): ?>
              <article class="vcDshPanel vcDshSpan4">
                <div class="vcDshPanelHead">
                  <div>
                    <span class="vcDshPanelEyebrow">Demand mix</span>
                    <h2 class="vcDshPanelTitle">Form intake distribution</h2>
                    <p class="vcDshPanelText">What type of submissions have been coming in most heavily across the last 30 days.</p>
                  </div>
                </div>
                <div class="vcDshDonutWrap">
                  <canvas id="vcDshDemandChart" height="260"></canvas>
                </div>
                <div class="vcDshLegendList">
                  <?php foreach ($vcDshVisibleForms as $vcDshIndex => $vcDshModule): ?>
                  <div class="vcDshLegendItem">
                    <span class="vcDshLegendDot" style="background: <?php echo htmlspecialchars($vcDshDemandColors[$vcDshIndex % count($vcDshDemandColors)], ENT_QUOTES, 'UTF-8'); ?>"></span>
                    <div>
                      <strong><?php echo htmlspecialchars((string) $vcDshModule['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      <small><?php echo htmlspecialchars(number_format((int) $vcDshModule['last_30']) . ' in last 30 days', ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php if ($vcDshCanAnalytics && $vcDshTopSources !== array()): ?>
                <div class="vcDshSourceList">
                  <h3>Top traffic sources</h3>
                  <?php foreach ($vcDshTopSources as $vcDshSource): ?>
                  <div class="vcDshSourceItem">
                    <span><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($vcDshSource['traffic_medium'] ?? 'direct'))), ENT_QUOTES, 'UTF-8'); ?></span>
                    <strong><?php echo htmlspecialchars((string) ($vcDshSource['traffic_source'] ?? 'Direct'), ENT_QUOTES, 'UTF-8'); ?></strong>
                    <small><?php echo htmlspecialchars(number_format((int) ($vcDshSource['hits'] ?? 0)) . ' hits', ENT_QUOTES, 'UTF-8'); ?></small>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
              </article>
              <?php endif; ?>

              <?php if ($vcDshVisibleForms !== array()): ?>
              <article class="vcDshPanel vcDshSpan6">
                <div class="vcDshPanelHead">
                  <div>
                    <span class="vcDshPanelEyebrow">Forms manager</span>
                    <h2 class="vcDshPanelTitle">Submission pulse</h2>
                    <p class="vcDshPanelText">Fast view of each accessible form module, with totals, today count and the freshest arrival time.</p>
                  </div>
                </div>
                <div class="vcDshModuleList">
                  <?php foreach ($vcDshVisibleForms as $vcDshModule): ?>
                  <a class="vcDshModuleRow" href="<?php echo htmlspecialchars((string) $vcDshModule['route'], ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="vcDshModuleIcon is-<?php echo htmlspecialchars((string) $vcDshModule['tone'], ENT_QUOTES, 'UTF-8'); ?>"><i class="<?php echo htmlspecialchars((string) $vcDshModule['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                    <span class="vcDshModuleCopy">
                      <strong><?php echo htmlspecialchars((string) $vcDshModule['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      <small>Today: <?php echo htmlspecialchars(number_format((int) $vcDshModule['today']), ENT_QUOTES, 'UTF-8'); ?>, Last 30 days: <?php echo htmlspecialchars(number_format((int) $vcDshModule['last_30']), ENT_QUOTES, 'UTF-8'); ?></small>
                    </span>
                    <span class="vcDshModuleMeta">
                      <em><?php echo htmlspecialchars(number_format((int) $vcDshModule['total']) . ' total', ENT_QUOTES, 'UTF-8'); ?></em>
                      <small><?php echo htmlspecialchars($vcDshModule['last_at'] !== '' ? vcDshTimeAgo((string) $vcDshModule['last_at']) : 'No submissions yet', ENT_QUOTES, 'UTF-8'); ?></small>
                    </span>
                  </a>
                  <?php endforeach; ?>
                </div>
              </article>
              <?php endif; ?>

              <article class="vcDshPanel vcDshSpan6">
                <div class="vcDshPanelHead">
                  <div>
                    <span class="vcDshPanelEyebrow">Attention board</span>
                    <h2 class="vcDshPanelTitle">Queues that need action</h2>
                    <p class="vcDshPanelText">These are the modules where the next response, review or publication decision is still pending.</p>
                  </div>
                </div>
                <?php if ($vcDshQueueItems !== array()): ?>
                <div class="vcDshQueueList">
                  <?php foreach ($vcDshQueueItems as $vcDshQueueItem): ?>
                  <a class="vcDshQueueItem" href="<?php echo htmlspecialchars((string) $vcDshQueueItem['href'], ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="vcDshQueueIcon is-<?php echo htmlspecialchars((string) $vcDshQueueItem['tone'], ENT_QUOTES, 'UTF-8'); ?>"><i class="<?php echo htmlspecialchars((string) $vcDshQueueItem['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                    <span class="vcDshQueueCopy">
                      <strong><?php echo htmlspecialchars((string) $vcDshQueueItem['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      <small><?php echo htmlspecialchars((string) $vcDshQueueItem['hint'], ENT_QUOTES, 'UTF-8'); ?></small>
                    </span>
                    <span class="vcDshQueueCount"><?php echo htmlspecialchars(vcDshShortNumber((int) $vcDshQueueItem['count']), ENT_QUOTES, 'UTF-8'); ?></span>
                  </a>
                  <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="vcDshEmptyState">
                  <strong>Everything is clear.</strong>
                  <span>No waiting queues are visible for your current permission set.</span>
                </div>
                <?php endif; ?>
              </article>

              <?php if ($vcDshCanAnalytics): ?>
              <article class="vcDshPanel vcDshSpan5">
                <div class="vcDshPanelHead">
                  <div>
                    <span class="vcDshPanelEyebrow">Live watch</span>
                    <h2 class="vcDshPanelTitle">Current active sessions</h2>
                    <p class="vcDshPanelText">Latest pages, devices and locations currently active inside the last five minutes.</p>
                  </div>
                  <a class="vcDshPanelLink" href="<?php echo htmlspecialchars(vc_admin_route_url('aly/aaly-live'), ENT_QUOTES, 'UTF-8'); ?>">Open live orbit <i class="mdi mdi-arrow-top-right"></i></a>
                </div>
                <?php if ($vcDshLiveSessions !== array()): ?>
                <div class="vcDshLiveList">
                  <?php foreach ($vcDshLiveSessions as $vcDshSession): ?>
                  <a class="vcDshLiveRow" href="<?php echo htmlspecialchars(vc_admin_route_url('aly/aaly-live'), ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="vcDshLivePage">
                      <strong><?php echo htmlspecialchars((string) ($vcDshSession['page_title'] ?: $vcDshSession['page_path']), ENT_QUOTES, 'UTF-8'); ?></strong>
                      <small><?php echo htmlspecialchars((string) ($vcDshSession['page_path'] ?? '/'), ENT_QUOTES, 'UTF-8'); ?></small>
                    </span>
                    <span class="vcDshLiveMeta">
                      <em><?php echo htmlspecialchars((string) ($vcDshSession['country_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8'); ?> | <?php echo htmlspecialchars(ucfirst((string) ($vcDshSession['device_type'] ?? 'desktop')), ENT_QUOTES, 'UTF-8'); ?></em>
                      <small><?php echo htmlspecialchars(vcDshTimeAgo((string) ($vcDshSession['last_seen_at'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></small>
                    </span>
                  </a>
                  <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="vcDshEmptyState">
                  <strong>No live visitors right now.</strong>
                  <span>As new sessions arrive they will appear here automatically.</span>
                </div>
                <?php endif; ?>
              </article>
              <?php endif; ?>

              <article class="vcDshPanel vcDshSpan7">
                <div class="vcDshPanelHead">
                  <div>
                    <span class="vcDshPanelEyebrow">Recent activity</span>
                    <h2 class="vcDshPanelTitle">Newest website and admin signals</h2>
                    <p class="vcDshPanelText">A merged stream of recent submissions, support conversations and content updates from the modules you can access.</p>
                  </div>
                </div>
                <?php if ($vcDshRecentActivity !== array()): ?>
                <div class="vcDshActivityList">
                  <?php foreach ($vcDshRecentActivity as $vcDshActivity): ?>
                  <a class="vcDshActivityItem" href="<?php echo htmlspecialchars((string) $vcDshActivity['href'], ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="vcDshActivityBadge is-<?php echo htmlspecialchars((string) $vcDshActivity['tone'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $vcDshActivity['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <div class="vcDshActivityCopy">
                      <strong><?php echo htmlspecialchars((string) $vcDshActivity['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      <span><?php echo htmlspecialchars((string) $vcDshActivity['meta'], ENT_QUOTES, 'UTF-8'); ?></span>
                      <small><?php echo htmlspecialchars((string) $vcDshActivity['note'], ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                    <time><?php echo htmlspecialchars((string) $vcDshActivity['date_display'], ENT_QUOTES, 'UTF-8'); ?></time>
                  </a>
                  <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="vcDshEmptyState">
                  <strong>No activity visible yet.</strong>
                  <span>Once forms, chats or content updates start coming in they will show up in this stream.</span>
                </div>
                <?php endif; ?>
              </article>

              <?php if ($vcDshCanBlog): ?>
              <article class="vcDshPanel vcDshSpan6">
                <div class="vcDshPanelHead">
                  <div>
                    <span class="vcDshPanelEyebrow">Content pipeline</span>
                    <h2 class="vcDshPanelTitle">Blog publishing status</h2>
                    <p class="vcDshPanelText">Keep the editorial queue balanced between drafting, scheduling and live publishing.</p>
                  </div>
                  <a class="vcDshPanelLink" href="<?php echo htmlspecialchars(vc_admin_route_url('blg/ablg'), ENT_QUOTES, 'UTF-8'); ?>">Manage blogs <i class="mdi mdi-arrow-top-right"></i></a>
                </div>
                <div class="vcDshStatusGrid">
                  <div class="vcDshStatusCard">
                    <span>Published</span>
                    <strong><?php echo htmlspecialchars(number_format((int) $vcDshBlogStats['published']), ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="vcDshStatusCard">
                    <span>Draft</span>
                    <strong><?php echo htmlspecialchars(number_format((int) $vcDshBlogStats['draft']), ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="vcDshStatusCard">
                    <span>Scheduled</span>
                    <strong><?php echo htmlspecialchars(number_format((int) $vcDshBlogStats['scheduled']), ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="vcDshStatusCard">
                    <span>Archived</span>
                    <strong><?php echo htmlspecialchars(number_format((int) $vcDshBlogStats['archived']), ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                </div>
                <?php if ($vcDshBlogStats['recent'] !== array()): ?>
                <div class="vcDshMiniList">
                  <?php foreach ($vcDshBlogStats['recent'] as $vcDshPost): ?>
                  <div class="vcDshMiniItem">
                    <div>
                      <strong><?php echo htmlspecialchars((string) $vcDshPost['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      <small><?php echo htmlspecialchars(vcDshDisplayDate((string) $vcDshPost['date']), ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                    <span class="vcDshStatusPill <?php echo htmlspecialchars(vcDshStatusBadgeClass((string) $vcDshPost['status']), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(ucfirst((string) $vcDshPost['status']), ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
              </article>
              <?php endif; ?>

              <article class="vcDshPanel <?php echo $vcDshCanBlog ? 'vcDshSpan6' : 'vcDshSpan12'; ?>">
                <div class="vcDshPanelHead">
                  <div>
                    <span class="vcDshPanelEyebrow">Account & access</span>
                    <h2 class="vcDshPanelTitle">Your admin footprint</h2>
                    <p class="vcDshPanelText">Quick operational context for the signed-in account, website identity and available modules.</p>
                  </div>
                </div>
                <div class="vcDshAccessGrid">
                  <div class="vcDshAccessCard">
                    <span>Role</span>
                    <strong><?php echo htmlspecialchars(vc_admin_user_type_label((string) ($vcDshUser['user_type'] ?? 'user')), ENT_QUOTES, 'UTF-8'); ?></strong>
                    <small><?php echo htmlspecialchars((string) ($vcDshUser['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small>
                  </div>
                  <div class="vcDshAccessCard">
                    <span>Permissions</span>
                    <strong><?php echo htmlspecialchars(number_format(vcDshPermissionCount($vcDshUser)), ENT_QUOTES, 'UTF-8'); ?></strong>
                    <small>Routes unlocked: <?php echo htmlspecialchars(number_format(vcDshVisibleNavCount($vcDshUser)), ENT_QUOTES, 'UTF-8'); ?></small>
                  </div>
                  <div class="vcDshAccessCard">
                    <span>Team</span>
                    <strong><?php echo htmlspecialchars(number_format((int) $vcDshUserStats['active']), ENT_QUOTES, 'UTF-8'); ?></strong>
                    <small>Active of <?php echo htmlspecialchars(number_format((int) $vcDshUserStats['total']), ENT_QUOTES, 'UTF-8'); ?> accounts</small>
                  </div>
                  <div class="vcDshAccessCard">
                    <span>Last login</span>
                    <strong><?php echo htmlspecialchars(vc_admin_last_login_display($vcDshUser['last_login_at'] ?? null), ENT_QUOTES, 'UTF-8'); ?></strong>
                    <small><?php echo htmlspecialchars((string) ($vcDshOrganization['primary_email'] ?? ADMIN_EMAIL), ENT_QUOTES, 'UTF-8'); ?></small>
                  </div>
                </div>
                <div class="vcDshProfileStrip">
                  <div>
                    <h3><?php echo htmlspecialchars((string) ($vcDshOrganization['site_name'] ?? SITE_NAME), ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p><?php echo htmlspecialchars((string) ($vcDshOrganization['tagline'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php if (!empty($vcDshOrganization['primary_phone'])): ?>
                    <small><?php echo htmlspecialchars((string) $vcDshOrganization['primary_phone'], ENT_QUOTES, 'UTF-8'); ?></small>
                    <?php endif; ?>
                  </div>
                  <div class="vcDshProfileActions">
                    <?php if ($vcDshCanOrg): ?>
                    <a href="<?php echo htmlspecialchars(vc_admin_route_url('tas/org/aorg'), ENT_QUOTES, 'UTF-8'); ?>">Organization</a>
                    <?php endif; ?>
                    <?php if ($vcDshCanUsers): ?>
                    <a href="<?php echo htmlspecialchars(vc_admin_route_url('usr/ausr'), ENT_QUOTES, 'UTF-8'); ?>">Users</a>
                    <?php endif; ?>
                    <a href="<?php echo htmlspecialchars(vc_admin_logout_url(), ENT_QUOTES, 'UTF-8'); ?>">Logout</a>
                  </div>
                </div>
              </article>
            </section>
          </div>
        </div>

        <?php require_once '../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <?php require_once '../vc-includes/vc-fLnk.php'; ?>
  <script>
    window.vcDshConfig = <?php echo json_encode($vcDshConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script src="dsh.js"></script>
</body>

</html>
