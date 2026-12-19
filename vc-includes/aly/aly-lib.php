<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once dirname(__DIR__, 2) . '/vc-db/vc-config.php';

function vcAlyTable(): string
{
    return vc_db_table('aly');
}

function vcAlyTableCreateSql(string $table): string
{
    return "CREATE TABLE IF NOT EXISTS `{$table}` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `view_uuid` VARCHAR(64) NOT NULL,
        `visitor_id` VARCHAR(64) NOT NULL,
        `session_id` VARCHAR(64) NOT NULL,
        `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `last_seen_at` DATETIME NOT NULL,
        `ended_at` DATETIME NULL DEFAULT NULL,
        `duration_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
        `heartbeat_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `page_url` VARCHAR(500) NOT NULL,
        `page_path` VARCHAR(255) NOT NULL,
        `page_query` VARCHAR(255) NOT NULL DEFAULT '',
        `page_title` VARCHAR(255) NOT NULL DEFAULT '',
        `referrer_url` VARCHAR(500) NOT NULL DEFAULT '',
        `referrer_host` VARCHAR(191) NOT NULL DEFAULT '',
        `traffic_source` VARCHAR(120) NOT NULL DEFAULT 'Direct',
        `traffic_medium` VARCHAR(50) NOT NULL DEFAULT 'direct',
        `utm_source` VARCHAR(120) NOT NULL DEFAULT '',
        `utm_medium` VARCHAR(120) NOT NULL DEFAULT '',
        `utm_campaign` VARCHAR(191) NOT NULL DEFAULT '',
        `utm_term` VARCHAR(191) NOT NULL DEFAULT '',
        `utm_content` VARCHAR(191) NOT NULL DEFAULT '',
        `ip_address` VARCHAR(45) NOT NULL,
        `country_code` VARCHAR(10) NOT NULL DEFAULT 'Unknown',
        `country_name` VARCHAR(120) NOT NULL DEFAULT 'Unknown',
        `device_type` VARCHAR(20) NOT NULL DEFAULT 'desktop',
        `browser_name` VARCHAR(100) NOT NULL DEFAULT 'Unknown',
        `os_name` VARCHAR(100) NOT NULL DEFAULT 'Unknown',
        `language_code` VARCHAR(20) NOT NULL DEFAULT '',
        `timezone_name` VARCHAR(80) NOT NULL DEFAULT '',
        `screen_width` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `screen_height` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `user_agent` VARCHAR(500) NOT NULL DEFAULT '',
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_{$table}_view_uuid` (`view_uuid`),
        KEY `idx_{$table}_started_at` (`started_at`),
        KEY `idx_{$table}_last_seen_at` (`last_seen_at`),
        KEY `idx_{$table}_session_id` (`session_id`),
        KEY `idx_{$table}_visitor_id` (`visitor_id`),
        KEY `idx_{$table}_active_last_seen` (`is_active`, `last_seen_at`),
        KEY `idx_{$table}_page_path` (`page_path`),
        KEY `idx_{$table}_country_code` (`country_code`),
        KEY `idx_{$table}_device_type` (`device_type`),
        KEY `idx_{$table}_traffic_medium` (`traffic_medium`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
}

function vcAlyExpectedColumns(): array
{
    return array(
        'id' => "`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT",
        'view_uuid' => "`view_uuid` VARCHAR(64) NOT NULL",
        'visitor_id' => "`visitor_id` VARCHAR(64) NOT NULL",
        'session_id' => "`session_id` VARCHAR(64) NOT NULL",
        'started_at' => "`started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'last_seen_at' => "`last_seen_at` DATETIME NOT NULL",
        'ended_at' => "`ended_at` DATETIME NULL DEFAULT NULL",
        'duration_seconds' => "`duration_seconds` INT UNSIGNED NOT NULL DEFAULT 0",
        'heartbeat_count' => "`heartbeat_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0",
        'is_active' => "`is_active` TINYINT(1) NOT NULL DEFAULT 1",
        'page_url' => "`page_url` VARCHAR(500) NOT NULL",
        'page_path' => "`page_path` VARCHAR(255) NOT NULL",
        'page_query' => "`page_query` VARCHAR(255) NOT NULL DEFAULT ''",
        'page_title' => "`page_title` VARCHAR(255) NOT NULL DEFAULT ''",
        'referrer_url' => "`referrer_url` VARCHAR(500) NOT NULL DEFAULT ''",
        'referrer_host' => "`referrer_host` VARCHAR(191) NOT NULL DEFAULT ''",
        'traffic_source' => "`traffic_source` VARCHAR(120) NOT NULL DEFAULT 'Direct'",
        'traffic_medium' => "`traffic_medium` VARCHAR(50) NOT NULL DEFAULT 'direct'",
        'utm_source' => "`utm_source` VARCHAR(120) NOT NULL DEFAULT ''",
        'utm_medium' => "`utm_medium` VARCHAR(120) NOT NULL DEFAULT ''",
        'utm_campaign' => "`utm_campaign` VARCHAR(191) NOT NULL DEFAULT ''",
        'utm_term' => "`utm_term` VARCHAR(191) NOT NULL DEFAULT ''",
        'utm_content' => "`utm_content` VARCHAR(191) NOT NULL DEFAULT ''",
        'ip_address' => "`ip_address` VARCHAR(45) NOT NULL",
        'country_code' => "`country_code` VARCHAR(10) NOT NULL DEFAULT 'Unknown'",
        'country_name' => "`country_name` VARCHAR(120) NOT NULL DEFAULT 'Unknown'",
        'device_type' => "`device_type` VARCHAR(20) NOT NULL DEFAULT 'desktop'",
        'browser_name' => "`browser_name` VARCHAR(100) NOT NULL DEFAULT 'Unknown'",
        'os_name' => "`os_name` VARCHAR(100) NOT NULL DEFAULT 'Unknown'",
        'language_code' => "`language_code` VARCHAR(20) NOT NULL DEFAULT ''",
        'timezone_name' => "`timezone_name` VARCHAR(80) NOT NULL DEFAULT ''",
        'screen_width' => "`screen_width` SMALLINT UNSIGNED NOT NULL DEFAULT 0",
        'screen_height' => "`screen_height` SMALLINT UNSIGNED NOT NULL DEFAULT 0",
        'user_agent' => "`user_agent` VARCHAR(500) NOT NULL DEFAULT ''",
    );
}

function vcAlyExpectedIndexes(string $table): array
{
    return array(
        'PRIMARY' => "PRIMARY KEY (`id`)",
        "uniq_{$table}_view_uuid" => "UNIQUE KEY `uniq_{$table}_view_uuid` (`view_uuid`)",
        "idx_{$table}_started_at" => "KEY `idx_{$table}_started_at` (`started_at`)",
        "idx_{$table}_last_seen_at" => "KEY `idx_{$table}_last_seen_at` (`last_seen_at`)",
        "idx_{$table}_session_id" => "KEY `idx_{$table}_session_id` (`session_id`)",
        "idx_{$table}_visitor_id" => "KEY `idx_{$table}_visitor_id` (`visitor_id`)",
        "idx_{$table}_active_last_seen" => "KEY `idx_{$table}_active_last_seen` (`is_active`, `last_seen_at`)",
        "idx_{$table}_page_path" => "KEY `idx_{$table}_page_path` (`page_path`)",
        "idx_{$table}_country_code" => "KEY `idx_{$table}_country_code` (`country_code`)",
        "idx_{$table}_device_type" => "KEY `idx_{$table}_device_type` (`device_type`)",
        "idx_{$table}_traffic_medium" => "KEY `idx_{$table}_traffic_medium` (`traffic_medium`)",
    );
}

function vcAlyColumnNeedsAutoIncrement(array $column): bool
{
    $type = strtolower(trim((string) ($column['Type'] ?? '')));
    $null = strtoupper(trim((string) ($column['Null'] ?? '')));
    $extra = strtolower(trim((string) ($column['Extra'] ?? '')));

    return $type !== 'bigint(20) unsigned'
        || $null !== 'NO'
        || strpos($extra, 'auto_increment') === false;
}

function vcAlyColumnLength(string $type): int
{
    if (preg_match('/\((\d+)\)/', $type, $matches)) {
        return (int) $matches[1];
    }

    return 0;
}

function vcAlyEnsureTable(PDO $pdo): void
{
    $table = vcAlyTable();
    $expectedColumns = vcAlyExpectedColumns();

    $pdo->exec(vcAlyTableCreateSql($table));

    $columnStatement = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $existingColumns = array();

    foreach ($columnStatement->fetchAll() as $column) {
        $field = (string) ($column['Field'] ?? '');

        if ($field !== '') {
            $existingColumns[$field] = $column;
        }
    }

    $missingColumns = array_diff(array_keys($expectedColumns), array_keys($existingColumns));

    if ($missingColumns !== array()) {
        $rowCount = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();

        if ($rowCount === 0 && (in_array('id', $missingColumns, true) || count($missingColumns) > 5)) {
            $pdo->exec("DROP TABLE `{$table}`");
            $pdo->exec(vcAlyTableCreateSql($table));
            $columnStatement = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            $existingColumns = array();

            foreach ($columnStatement->fetchAll() as $column) {
                $field = (string) ($column['Field'] ?? '');

                if ($field !== '') {
                    $existingColumns[$field] = $column;
                }
            }
        } else {
            foreach ($missingColumns as $columnName) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN " . $expectedColumns[$columnName]);
            }
        }
    }

    $indexStatement = $pdo->query("SHOW INDEX FROM `{$table}`");
    $existingIndexes = array();

    foreach ($indexStatement->fetchAll() as $index) {
        $keyName = (string) ($index['Key_name'] ?? '');

        if ($keyName !== '') {
            $existingIndexes[$keyName] = true;
        }
    }

    if (isset($existingColumns['id']) && !isset($existingIndexes['PRIMARY'])) {
        $pdo->exec("ALTER TABLE `{$table}` ADD PRIMARY KEY (`id`)");
        $existingIndexes['PRIMARY'] = true;
    }

    if (isset($existingColumns['id']) && vcAlyColumnNeedsAutoIncrement((array) $existingColumns['id'])) {
        $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN " . $expectedColumns['id']);
        $columnStatement = $pdo->query("SHOW COLUMNS FROM `{$table}`");
        $existingColumns = array();

        foreach ($columnStatement->fetchAll() as $column) {
            $field = (string) ($column['Field'] ?? '');

            if ($field !== '') {
                $existingColumns[$field] = $column;
            }
        }
    }

    foreach (array('view_uuid', 'visitor_id', 'session_id') as $columnName) {
        if (!isset($existingColumns[$columnName])) {
            continue;
        }

        $columnLength = vcAlyColumnLength((string) ($existingColumns[$columnName]['Type'] ?? ''));

        if ($columnLength > 0 && $columnLength < 36) {
            $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN " . $expectedColumns[$columnName]);
        }
    }

    foreach (vcAlyExpectedIndexes($table) as $indexName => $definition) {
        if (isset($existingIndexes[$indexName])) {
            continue;
        }

        $pdo->exec("ALTER TABLE `{$table}` ADD {$definition}");
    }
}

function vcAlyNormalizeHost(?string $host): string
{
    $host = strtolower(trim((string) $host));

    if ($host === '') {
        return '';
    }

    if (strpos($host, 'www.') === 0) {
        $host = substr($host, 4);
    }

    return $host;
}

function vcAlyAllowedHosts(): array
{
    static $hosts = null;

    if ($hosts !== null) {
        return $hosts;
    }

    $serverHost = vcAlyNormalizeHost($_SERVER['HTTP_HOST'] ?? '');
    $siteHost = vcAlyNormalizeHost((string) parse_url(SITE_URL, PHP_URL_HOST));
    $hostList = array_filter(array_unique(array($serverHost, $siteHost)));
    $hosts = array_values($hostList);

    return $hosts;
}

function vcAlyIsAllowedUrl(string $url): bool
{
    if ($url === '') {
        return false;
    }

    if (strpos($url, '/') === 0) {
        return true;
    }

    $parts = parse_url($url);

    if ($parts === false) {
        return false;
    }

    $host = vcAlyNormalizeHost($parts['host'] ?? '');

    if ($host === '') {
        return true;
    }

    return in_array($host, vcAlyAllowedHosts(), true);
}

function vcAlyAbsoluteUrl(string $url): string
{
    if ($url === '') {
        return SITE_URL . '/';
    }

    if (strpos($url, '/') === 0) {
        return rtrim(SITE_URL, '/') . $url;
    }

    return $url;
}

function vcAlyClientIp(): string
{
    $candidates = array(
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['HTTP_TRUE_CLIENT_IP'] ?? '',
        $_SERVER['HTTP_X_REAL_IP'] ?? '',
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '',
    );

    foreach ($candidates as $candidate) {
        if ($candidate === '') {
            continue;
        }

        foreach (explode(',', $candidate) as $ip) {
            $ip = trim($ip);

            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }

    return '0.0.0.0';
}

function vcAlyLooksLikeBot(string $userAgent): bool
{
    return (bool) preg_match('/bot|crawl|spider|slurp|bingpreview|headless|facebookexternalhit|monitor/i', $userAgent);
}

function vcAlyDeviceType(string $userAgent): string
{
    if ($userAgent === '') {
        return 'desktop';
    }

    if (vcAlyLooksLikeBot($userAgent)) {
        return 'bot';
    }

    if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $userAgent)) {
        return 'tablet';
    }

    if (preg_match('/mobile|iphone|ipod|android|blackberry|iemobile|opera mini/i', $userAgent)) {
        return 'mobile';
    }

    return 'desktop';
}

function vcAlyBrowserName(string $userAgent): string
{
    $map = array(
        'Edge' => '/edg\//i',
        'Opera' => '/opr\//i',
        'Chrome' => '/chrome\//i',
        'Safari' => '/safari\//i',
        'Firefox' => '/firefox\//i',
        'Internet Explorer' => '/msie|trident/i',
    );

    foreach ($map as $label => $pattern) {
        if (preg_match($pattern, $userAgent)) {
            if ($label === 'Safari' && preg_match('/chrome\//i', $userAgent)) {
                continue;
            }

            return $label;
        }
    }

    return 'Unknown';
}

function vcAlyOsName(string $userAgent): string
{
    $map = array(
        'Windows 11' => '/windows nt 10\.0;.*(wow64|win64|x64)/i',
        'Windows 10' => '/windows nt 10\.0/i',
        'Windows 8.1' => '/windows nt 6\.3/i',
        'Windows 8' => '/windows nt 6\.2/i',
        'Windows 7' => '/windows nt 6\.1/i',
        'iOS' => '/iphone|ipad|ipod/i',
        'Android' => '/android/i',
        'macOS' => '/mac os x|macintosh/i',
        'Linux' => '/linux/i',
    );

    foreach ($map as $label => $pattern) {
        if (preg_match($pattern, $userAgent)) {
            return $label;
        }
    }

    return 'Unknown';
}

function vcAlyCountryCodeFromLocale(string $locale): string
{
    if (preg_match('/^[a-z]{2,3}[-_]([a-z]{2})$/i', $locale, $matches)) {
        return strtoupper($matches[1]);
    }

    return '';
}

function vcAlyCountryCode(?string $locale = null): string
{
    $candidates = array(
        $_SERVER['HTTP_CF_IPCOUNTRY'] ?? '',
        $_SERVER['GEOIP_COUNTRY_CODE'] ?? '',
        $_SERVER['HTTP_X_COUNTRY_CODE'] ?? '',
        $locale ? vcAlyCountryCodeFromLocale($locale) : '',
    );

    foreach ($candidates as $candidate) {
        $candidate = strtoupper(trim((string) $candidate));

        if ((bool) preg_match('/^[A-Z]{2}$/', $candidate)) {
            return $candidate;
        }
    }

    return 'Unknown';
}

function vcAlyCountryName(string $countryCode): string
{
    $countryCode = strtoupper(trim($countryCode));

    if ($countryCode === '' || $countryCode === 'UNKNOWN') {
        return 'Unknown';
    }

    if (class_exists('Locale')) {
        $name = \Locale::getDisplayRegion('-' . $countryCode, 'en');

        if (is_string($name) && $name !== '' && $name !== $countryCode) {
            return $name;
        }
    }

    $fallback = array(
        'AU' => 'Australia',
        'IN' => 'India',
        'US' => 'United States',
        'GB' => 'United Kingdom',
        'CA' => 'Canada',
        'AE' => 'United Arab Emirates',
        'NZ' => 'New Zealand',
        'SG' => 'Singapore',
    );

    return $fallback[$countryCode] ?? $countryCode;
}

function vcAlyCountryCoordinates(): array
{
    static $map = null;

    if ($map !== null) {
        return $map;
    }

    $map = array(
        'AE' => array('name' => 'United Arab Emirates', 'lat' => 24.4539, 'lng' => 54.3773),
        'AR' => array('name' => 'Argentina', 'lat' => -34.6037, 'lng' => -58.3816),
        'AT' => array('name' => 'Austria', 'lat' => 48.2082, 'lng' => 16.3738),
        'AU' => array('name' => 'Australia', 'lat' => -35.2809, 'lng' => 149.13),
        'BD' => array('name' => 'Bangladesh', 'lat' => 23.8103, 'lng' => 90.4125),
        'BE' => array('name' => 'Belgium', 'lat' => 50.8503, 'lng' => 4.3517),
        'BR' => array('name' => 'Brazil', 'lat' => -15.7939, 'lng' => -47.8828),
        'CA' => array('name' => 'Canada', 'lat' => 45.4215, 'lng' => -75.6972),
        'CH' => array('name' => 'Switzerland', 'lat' => 46.948, 'lng' => 7.4474),
        'CL' => array('name' => 'Chile', 'lat' => -33.4489, 'lng' => -70.6693),
        'CN' => array('name' => 'China', 'lat' => 39.9042, 'lng' => 116.4074),
        'CO' => array('name' => 'Colombia', 'lat' => 4.711, 'lng' => -74.0721),
        'CZ' => array('name' => 'Czech Republic', 'lat' => 50.0755, 'lng' => 14.4378),
        'DE' => array('name' => 'Germany', 'lat' => 52.52, 'lng' => 13.405),
        'DK' => array('name' => 'Denmark', 'lat' => 55.6761, 'lng' => 12.5683),
        'EG' => array('name' => 'Egypt', 'lat' => 30.0444, 'lng' => 31.2357),
        'ES' => array('name' => 'Spain', 'lat' => 40.4168, 'lng' => -3.7038),
        'FI' => array('name' => 'Finland', 'lat' => 60.1699, 'lng' => 24.9384),
        'FR' => array('name' => 'France', 'lat' => 48.8566, 'lng' => 2.3522),
        'GB' => array('name' => 'United Kingdom', 'lat' => 51.5072, 'lng' => -0.1276),
        'GH' => array('name' => 'Ghana', 'lat' => 5.6037, 'lng' => -0.187),
        'GR' => array('name' => 'Greece', 'lat' => 37.9838, 'lng' => 23.7275),
        'HK' => array('name' => 'Hong Kong', 'lat' => 22.3193, 'lng' => 114.1694),
        'HU' => array('name' => 'Hungary', 'lat' => 47.4979, 'lng' => 19.0402),
        'ID' => array('name' => 'Indonesia', 'lat' => -6.2088, 'lng' => 106.8456),
        'IE' => array('name' => 'Ireland', 'lat' => 53.3498, 'lng' => -6.2603),
        'IN' => array('name' => 'India', 'lat' => 28.6139, 'lng' => 77.209),
        'IT' => array('name' => 'Italy', 'lat' => 41.9028, 'lng' => 12.4964),
        'JP' => array('name' => 'Japan', 'lat' => 35.6762, 'lng' => 139.6503),
        'KE' => array('name' => 'Kenya', 'lat' => -1.2864, 'lng' => 36.8172),
        'KR' => array('name' => 'South Korea', 'lat' => 37.5665, 'lng' => 126.978),
        'KW' => array('name' => 'Kuwait', 'lat' => 29.3759, 'lng' => 47.9774),
        'LK' => array('name' => 'Sri Lanka', 'lat' => 6.9271, 'lng' => 79.8612),
        'MA' => array('name' => 'Morocco', 'lat' => 34.0209, 'lng' => -6.8416),
        'MX' => array('name' => 'Mexico', 'lat' => 19.4326, 'lng' => -99.1332),
        'MY' => array('name' => 'Malaysia', 'lat' => 3.139, 'lng' => 101.6869),
        'NG' => array('name' => 'Nigeria', 'lat' => 9.0765, 'lng' => 7.3986),
        'NL' => array('name' => 'Netherlands', 'lat' => 52.3676, 'lng' => 4.9041),
        'NO' => array('name' => 'Norway', 'lat' => 59.9139, 'lng' => 10.7522),
        'NP' => array('name' => 'Nepal', 'lat' => 27.7172, 'lng' => 85.324),
        'NZ' => array('name' => 'New Zealand', 'lat' => -41.2865, 'lng' => 174.7762),
        'OM' => array('name' => 'Oman', 'lat' => 23.588, 'lng' => 58.3829),
        'PE' => array('name' => 'Peru', 'lat' => -12.0464, 'lng' => -77.0428),
        'PH' => array('name' => 'Philippines', 'lat' => 14.5995, 'lng' => 120.9842),
        'PK' => array('name' => 'Pakistan', 'lat' => 33.6844, 'lng' => 73.0479),
        'PL' => array('name' => 'Poland', 'lat' => 52.2297, 'lng' => 21.0122),
        'PT' => array('name' => 'Portugal', 'lat' => 38.7223, 'lng' => -9.1393),
        'QA' => array('name' => 'Qatar', 'lat' => 25.2854, 'lng' => 51.531),
        'RO' => array('name' => 'Romania', 'lat' => 44.4268, 'lng' => 26.1025),
        'SA' => array('name' => 'Saudi Arabia', 'lat' => 24.7136, 'lng' => 46.6753),
        'SE' => array('name' => 'Sweden', 'lat' => 59.3293, 'lng' => 18.0686),
        'SG' => array('name' => 'Singapore', 'lat' => 1.3521, 'lng' => 103.8198),
        'TH' => array('name' => 'Thailand', 'lat' => 13.7563, 'lng' => 100.5018),
        'TR' => array('name' => 'Turkey', 'lat' => 39.9334, 'lng' => 32.8597),
        'TW' => array('name' => 'Taiwan', 'lat' => 25.033, 'lng' => 121.5654),
        'US' => array('name' => 'United States', 'lat' => 38.9072, 'lng' => -77.0369),
        'VN' => array('name' => 'Vietnam', 'lat' => 21.0278, 'lng' => 105.8342),
        'ZA' => array('name' => 'South Africa', 'lat' => -25.7479, 'lng' => 28.2293),
    );

    return $map;
}

function vcAlyCountryGeo(string $countryCode, string $countryName = ''): ?array
{
    $countryCode = strtoupper(trim($countryCode));
    $countryName = trim($countryName);
    $map = vcAlyCountryCoordinates();

    if ($countryCode !== '' && isset($map[$countryCode])) {
        return array_merge(array('country_code' => $countryCode), $map[$countryCode]);
    }

    if ($countryName !== '') {
        $normalizedName = strtolower($countryName);

        foreach ($map as $code => $item) {
            if (strtolower($item['name']) === $normalizedName) {
                return array_merge(array('country_code' => $code), $item);
            }
        }
    }

    return null;
}

function vcAlyReferrerHost(string $referrerUrl): string
{
    $parts = parse_url($referrerUrl);

    if ($parts === false) {
        return '';
    }

    return vcAlyNormalizeHost($parts['host'] ?? '');
}

function vcAlyTrafficSource(string $referrerUrl, array $utm): array
{
    $utmSource = trim((string) ($utm['utm_source'] ?? ''));
    $utmMedium = trim((string) ($utm['utm_medium'] ?? ''));
    $referrerHost = vcAlyReferrerHost($referrerUrl);
    $siteHosts = vcAlyAllowedHosts();

    if ($utmSource !== '') {
        return array(
            'source' => $utmSource,
            'medium' => $utmMedium !== '' ? strtolower($utmMedium) : 'campaign',
        );
    }

    if ($referrerHost === '') {
        return array('source' => 'Direct', 'medium' => 'direct');
    }

    if (in_array($referrerHost, $siteHosts, true)) {
        return array('source' => 'Internal', 'medium' => 'internal');
    }

    if (preg_match('/google\.|bing\.|yahoo\.|duckduckgo\.|search\.brave\.|yandex\./i', $referrerHost)) {
        return array('source' => $referrerHost, 'medium' => 'organic');
    }

    if (preg_match('/facebook\.|instagram\.|linkedin\.|twitter\.|x\.com|pinterest\.|youtube\./i', $referrerHost)) {
        return array('source' => $referrerHost, 'medium' => 'social');
    }

    return array('source' => $referrerHost, 'medium' => 'referral');
}

function vcAlyDateRange(?string $fromInput, ?string $toInput): array
{
    $today = new DateTimeImmutable('today');
    $from = DateTimeImmutable::createFromFormat('Y-m-d', (string) $fromInput) ?: $today->modify('-29 days');
    $to = DateTimeImmutable::createFromFormat('Y-m-d', (string) $toInput) ?: $today;

    if ($from > $to) {
        $tmp = $from;
        $from = $to;
        $to = $tmp;
    }

    return array(
        'from' => $from->format('Y-m-d'),
        'to' => $to->format('Y-m-d'),
        'from_sql' => $from->format('Y-m-d 00:00:00'),
        'to_sql_exclusive' => $to->modify('+1 day')->format('Y-m-d 00:00:00'),
        'days' => (int) $from->diff($to)->format('%a') + 1,
        'label' => $from->format('d M Y') . ' - ' . $to->format('d M Y'),
    );
}

function vcAlyFetchPairs(PDOStatement $statement): array
{
    $pairs = array();

    foreach ($statement->fetchAll() as $row) {
        $pairs[] = $row;
    }

    return $pairs;
}

function vcAlyFillSeries(array $rows, string $fromDate, int $days): array
{
    $seed = array();

    for ($offset = 0; $offset < $days; $offset += 1) {
        $day = (new DateTimeImmutable($fromDate))->modify('+' . $offset . ' day')->format('Y-m-d');
        $seed[$day] = array(
            'label' => (new DateTimeImmutable($day))->format('d M'),
            'pageviews' => 0,
            'visitors' => 0,
            'sessions' => 0,
        );
    }

    foreach ($rows as $row) {
        $day = $row['report_day'];

        if (!isset($seed[$day])) {
            continue;
        }

        $seed[$day]['pageviews'] = (int) $row['pageviews'];
        $seed[$day]['visitors'] = (int) $row['visitors'];
        $seed[$day]['sessions'] = (int) $row['sessions'];
    }

    return array_values($seed);
}

function vcAlyFetchDashboardData(PDO $pdo, array $range): array
{
    vcAlyEnsureTable($pdo);

    $table = vcAlyTable();
    $params = array(
        ':from' => $range['from_sql'],
        ':to' => $range['to_sql_exclusive'],
    );

    $summaryStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS pageviews,
            COUNT(DISTINCT `visitor_id`) AS visitors,
            COUNT(DISTINCT `session_id`) AS sessions,
            COALESCE(AVG(`duration_seconds`), 0) AS avg_duration,
            COALESCE(SUM(`duration_seconds`), 0) AS total_duration
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to"
    );
    $summaryStmt->execute($params);
    $summary = $summaryStmt->fetch() ?: array();

    $bounceStmt = $pdo->prepare(
        "SELECT
            COALESCE(AVG(CASE WHEN `session_views` = 1 THEN 100 ELSE 0 END), 0) AS bounce_rate
        FROM (
            SELECT `session_id`, COUNT(*) AS `session_views`
            FROM `{$table}`
            WHERE `started_at` >= :from AND `started_at` < :to
            GROUP BY `session_id`
        ) AS `session_rollup`"
    );
    $bounceStmt->execute($params);
    $bounceRate = (float) (($bounceStmt->fetch()['bounce_rate'] ?? 0));

    $seriesStmt = $pdo->prepare(
        "SELECT
            DATE(`started_at`) AS `report_day`,
            COUNT(*) AS `pageviews`,
            COUNT(DISTINCT `visitor_id`) AS `visitors`,
            COUNT(DISTINCT `session_id`) AS `sessions`
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to
        GROUP BY DATE(`started_at`)
        ORDER BY DATE(`started_at`) ASC"
    );
    $seriesStmt->execute($params);
    $series = vcAlyFillSeries(vcAlyFetchPairs($seriesStmt), $range['from'], (int) $range['days']);

    $deviceStmt = $pdo->prepare(
        "SELECT `device_type`, COUNT(*) AS `hits`
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to
        GROUP BY `device_type`
        ORDER BY `hits` DESC"
    );
    $deviceStmt->execute($params);
    $deviceRows = vcAlyFetchPairs($deviceStmt);

    $countryStmt = $pdo->prepare(
        "SELECT `country_name`, COUNT(*) AS `hits`
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to
        GROUP BY `country_name`
        ORDER BY `hits` DESC
        LIMIT 7"
    );
    $countryStmt->execute($params);
    $countryRows = vcAlyFetchPairs($countryStmt);

    $sourceStmt = $pdo->prepare(
        "SELECT `traffic_medium`, `traffic_source`, COUNT(*) AS `hits`
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to
        GROUP BY `traffic_medium`, `traffic_source`
        ORDER BY `hits` DESC
        LIMIT 8"
    );
    $sourceStmt->execute($params);
    $sourceRows = vcAlyFetchPairs($sourceStmt);

    $pageStmt = $pdo->prepare(
        "SELECT
            `page_path`,
            MAX(`page_title`) AS `page_title`,
            COUNT(*) AS `views`,
            COUNT(DISTINCT `visitor_id`) AS `visitors`,
            ROUND(AVG(`duration_seconds`), 1) AS `avg_duration`
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to
        GROUP BY `page_path`
        ORDER BY `views` DESC
        LIMIT 10"
    );
    $pageStmt->execute($params);
    $topPages = vcAlyFetchPairs($pageStmt);

    $journeyStmt = $pdo->prepare(
        "SELECT
            `session_id`,
            MAX(`country_name`) AS `country_name`,
            MAX(`device_type`) AS `device_type`,
            MIN(`started_at`) AS `started_at`,
            MAX(`last_seen_at`) AS `last_seen_at`,
            COUNT(*) AS `pages`,
            COALESCE(SUM(`duration_seconds`), 0) AS `duration_seconds`,
            GROUP_CONCAT(`page_path` ORDER BY `started_at` SEPARATOR ' -> ') AS `journey`
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to
        GROUP BY `session_id`
        ORDER BY MAX(`started_at`) DESC
        LIMIT 8"
    );
    $journeyStmt->execute($params);
    $journeys = vcAlyFetchPairs($journeyStmt);

    $liveStmt = $pdo->query(
        "SELECT
            `latest`.`session_id`,
            `latest`.`page_path`,
            `latest`.`page_title`,
            `latest`.`country_name`,
            `latest`.`device_type`,
            `latest`.`ip_address`,
            `latest`.`last_seen_at`,
            `latest`.`duration_seconds`,
            `latest`.`traffic_source`
        FROM `{$table}` AS `latest`
        INNER JOIN (
            SELECT `session_id`, MAX(`last_seen_at`) AS `max_last_seen`
            FROM `{$table}`
            WHERE `last_seen_at` >= (NOW() - INTERVAL 5 MINUTE)
            GROUP BY `session_id`
        ) AS `live`
            ON `live`.`session_id` = `latest`.`session_id`
           AND `live`.`max_last_seen` = `latest`.`last_seen_at`
        ORDER BY `latest`.`last_seen_at` DESC
        LIMIT 12"
    );
    $liveRows = vcAlyFetchPairs($liveStmt);

    $referrerSql = "SELECT `referrer_host`, COUNT(*) AS `hits`
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to
          AND `referrer_host` <> ''";
    $referrerParams = $params;

    foreach (vcAlyAllowedHosts() as $index => $host) {
        $paramName = ':referrer_host_' . $index;
        $referrerSql .= " AND `referrer_host` <> {$paramName}";
        $referrerParams[$paramName] = $host;
    }

    $referrerSql .= "
        GROUP BY `referrer_host`
        ORDER BY `hits` DESC
        LIMIT 8";

    $referrerStmt = $pdo->prepare($referrerSql);
    $referrerStmt->execute($referrerParams);
    $referrers = vcAlyFetchPairs($referrerStmt);

    return array(
        'range' => $range,
        'summary' => array(
            'pageviews' => (int) ($summary['pageviews'] ?? 0),
            'visitors' => (int) ($summary['visitors'] ?? 0),
            'sessions' => (int) ($summary['sessions'] ?? 0),
            'avg_duration' => (float) ($summary['avg_duration'] ?? 0),
            'total_duration' => (int) ($summary['total_duration'] ?? 0),
            'bounce_rate' => round($bounceRate, 1),
            'live_sessions' => count($liveRows),
        ),
        'series' => $series,
        'device_split' => $deviceRows,
        'country_split' => $countryRows,
        'source_split' => $sourceRows,
        'top_pages' => $topPages,
        'journeys' => $journeys,
        'live_sessions' => $liveRows,
        'top_referrers' => $referrers,
    );
}

function vcAlyFormatDuration(float $seconds): string
{
    $seconds = max(0, (int) round($seconds));
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $remainingSeconds = $seconds % 60;

    if ($hours > 0) {
        return sprintf('%02dh %02dm', $hours, $minutes);
    }

    if ($minutes > 0) {
        return sprintf('%02dm %02ds', $minutes, $remainingSeconds);
    }

    return sprintf('%02ds', $remainingSeconds);
}

function vcAlyStreamCsv(PDO $pdo, array $range): void
{
    vcAlyEnsureTable($pdo);

    $table = vcAlyTable();
    $filename = 'analytics-report-' . $range['from'] . '-to-' . $range['to'] . '.csv';
    $statement = $pdo->prepare(
        "SELECT
            `started_at`,
            `last_seen_at`,
            `ended_at`,
            `visitor_id`,
            `session_id`,
            `page_title`,
            `page_url`,
            `page_path`,
            `referrer_url`,
            `traffic_source`,
            `traffic_medium`,
            `country_name`,
            `device_type`,
            `browser_name`,
            `os_name`,
            `duration_seconds`,
            `ip_address`
        FROM `{$table}`
        WHERE `started_at` >= :from AND `started_at` < :to
        ORDER BY `started_at` DESC"
    );
    $statement->execute(array(
        ':from' => $range['from_sql'],
        ':to' => $range['to_sql_exclusive'],
    ));

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'wb');

    if ($output === false) {
        exit;
    }

    fputcsv($output, array(
        'Started At',
        'Last Seen At',
        'Ended At',
        'Visitor ID',
        'Session ID',
        'Page Title',
        'Page URL',
        'Page Path',
        'Referrer URL',
        'Traffic Source',
        'Traffic Medium',
        'Country',
        'Device',
        'Browser',
        'OS',
        'Duration Seconds',
        'IP Address',
    ));

    while ($row = $statement->fetch()) {
        fputcsv($output, array(
            $row['started_at'],
            $row['last_seen_at'],
            $row['ended_at'],
            $row['visitor_id'],
            $row['session_id'],
            $row['page_title'],
            $row['page_url'],
            $row['page_path'],
            $row['referrer_url'],
            $row['traffic_source'],
            $row['traffic_medium'],
            $row['country_name'],
            $row['device_type'],
            $row['browser_name'],
            $row['os_name'],
            $row['duration_seconds'],
            $row['ip_address'],
        ));
    }

    fclose($output);
    exit;
}

function vcAlyFetchLiveViewData(PDO $pdo): array
{
    vcAlyEnsureTable($pdo);

    $table = vcAlyTable();
    $statement = $pdo->query(
        "SELECT
            `latest`.`session_id`,
            `latest`.`page_path`,
            `latest`.`page_title`,
            `latest`.`country_code`,
            `latest`.`country_name`,
            `latest`.`device_type`,
            `latest`.`browser_name`,
            `latest`.`os_name`,
            `latest`.`ip_address`,
            `latest`.`last_seen_at`,
            `latest`.`duration_seconds`,
            `latest`.`traffic_source`
        FROM `{$table}` AS `latest`
        INNER JOIN (
            SELECT `session_id`, MAX(`last_seen_at`) AS `max_last_seen`
            FROM `{$table}`
            WHERE `last_seen_at` >= (NOW() - INTERVAL 5 MINUTE)
            GROUP BY `session_id`
        ) AS `live`
            ON `live`.`session_id` = `latest`.`session_id`
           AND `live`.`max_last_seen` = `latest`.`last_seen_at`
        ORDER BY `latest`.`last_seen_at` DESC
        LIMIT 200"
    );

    $rows = vcAlyFetchPairs($statement);
    $locations = array();
    $pageCounts = array();
    $sourceCounts = array();
    $mobileCount = 0;
    $desktopCount = 0;
    $tabletCount = 0;

    foreach ($rows as $rowIndex => $row) {
        $countryCode = strtoupper((string) ($row['country_code'] ?? ''));
        $countryName = (string) ($row['country_name'] ?? 'Unknown');
        $geo = vcAlyCountryGeo($countryCode, $countryName);
        $locationKey = $countryCode !== '' ? $countryCode : $countryName;
        $pageKey = (string) ($row['page_path'] ?? '/');
        $sourceKey = (string) ($row['traffic_source'] ?? 'Direct');
        $deviceType = (string) ($row['device_type'] ?? 'desktop');

        $rows[$rowIndex]['lat'] = $geo['lat'] ?? null;
        $rows[$rowIndex]['lng'] = $geo['lng'] ?? null;

        if ($deviceType === 'mobile') {
            $mobileCount += 1;
        } elseif ($deviceType === 'tablet') {
            $tabletCount += 1;
        } else {
            $desktopCount += 1;
        }

        if (!isset($locations[$locationKey])) {
            $locations[$locationKey] = array(
                'country_code' => $countryCode !== '' ? $countryCode : 'Unknown',
                'country_name' => $countryName,
                'lat' => $geo['lat'] ?? null,
                'lng' => $geo['lng'] ?? null,
                'count' => 0,
                'desktop' => 0,
                'mobile' => 0,
                'tablet' => 0,
                'last_seen_at' => $row['last_seen_at'],
                'top_page' => $pageKey,
            );
        }

        $locations[$locationKey]['count'] += 1;

        if ($deviceType === 'mobile') {
            $locations[$locationKey]['mobile'] += 1;
        } elseif ($deviceType === 'tablet') {
            $locations[$locationKey]['tablet'] += 1;
        } else {
            $locations[$locationKey]['desktop'] += 1;
        }

        if (strtotime((string) $row['last_seen_at']) > strtotime((string) $locations[$locationKey]['last_seen_at'])) {
            $locations[$locationKey]['last_seen_at'] = $row['last_seen_at'];
            $locations[$locationKey]['top_page'] = $pageKey;
        }

        $pageCounts[$pageKey] = ($pageCounts[$pageKey] ?? 0) + 1;
        $sourceCounts[$sourceKey] = ($sourceCounts[$sourceKey] ?? 0) + 1;
    }

    $locations = array_values($locations);

    usort($locations, static function (array $left, array $right): int {
        return $right['count'] <=> $left['count'];
    });

    arsort($pageCounts);
    arsort($sourceCounts);

    $topPages = array();
    foreach (array_slice($pageCounts, 0, 8, true) as $label => $count) {
        $topPages[] = array(
            'label' => $label,
            'count' => $count,
        );
    }

    $topSources = array();
    foreach (array_slice($sourceCounts, 0, 8, true) as $label => $count) {
        $topSources[] = array(
            'label' => $label,
            'count' => $count,
        );
    }

    $liveSessionCount = count($rows);
    $activeCountryCount = count($locations);
    $mobileShare = $liveSessionCount > 0 ? round((($mobileCount + $tabletCount) / $liveSessionCount) * 100, 1) : 0.0;
    $topLocation = $locations[0]['country_name'] ?? 'No active location';
    $topSource = $topSources[0]['label'] ?? 'Direct';

    return array(
        'summary' => array(
            'live_sessions' => $liveSessionCount,
            'active_countries' => $activeCountryCount,
            'active_pages' => count($pageCounts),
            'mobile_share' => $mobileShare,
            'desktop_sessions' => $desktopCount,
            'mobile_sessions' => $mobileCount,
            'tablet_sessions' => $tabletCount,
            'top_location' => $topLocation,
            'top_source' => $topSource,
        ),
        'locations' => $locations,
        'sessions' => $rows,
        'top_pages' => $topPages,
        'top_sources' => $topSources,
    );
}
