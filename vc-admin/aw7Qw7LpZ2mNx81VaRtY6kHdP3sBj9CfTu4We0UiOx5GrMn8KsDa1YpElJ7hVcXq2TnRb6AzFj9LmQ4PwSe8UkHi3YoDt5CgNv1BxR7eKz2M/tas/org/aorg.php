<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAoProjectRoot = dirname(__DIR__, 4);
require_once $vcAoProjectRoot . '/vc-db/vc-config.php';

$vcAoCmpyFile = $vcAoProjectRoot . '/vc-includes/cmpy/vc-cmpyDtl.php';
if (is_file($vcAoCmpyFile)) {
    require_once $vcAoCmpyFile;
}

function vcAoOrgTable(): string
{
    return vc_db_table('org');
}

function vcAoEsc($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function vcAoColumnMap(PDO $pdo, string $table): array
{
    $statement = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $columns = array();

    foreach ($statement->fetchAll() as $column) {
        $field = trim((string) ($column['Field'] ?? ''));
        if ($field !== '') {
            $columns[$field] = $column;
        }
    }

    return $columns;
}

function vcAoEnsureColumn(PDO $pdo, string $table, array $columns, string $field, string $definition): array
{
    if (!isset($columns[$field])) {
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$field}` {$definition}");
        $columns = vcAoColumnMap($pdo, $table);
    }

    return $columns;
}

function vcAoHasIndex(PDO $pdo, string $table, string $keyName): bool
{
    $statement = $pdo->query("SHOW INDEX FROM `{$table}` WHERE `Key_name` = " . $pdo->quote($keyName));
    return (bool) $statement->fetch();
}

function vcAoColumnDefinitions(): array
{
    return array(
        'profile_key' => "VARCHAR(50) NOT NULL DEFAULT 'primary'",
        'organization_name' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'legal_name' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'brand_name' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'site_name' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'organization_type' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'industry' => "VARCHAR(120) NOT NULL DEFAULT ''",
        'tagline' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'short_description' => "TEXT NULL",
        'full_description' => "LONGTEXT NULL",
        'website' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'logo_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'logo_alt' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'favicon_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'cover_image_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'theme_color' => "VARCHAR(30) NOT NULL DEFAULT ''",
        'owner_name' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'owner_designation' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'owner_contact' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'owner_email' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'owner_bio' => "LONGTEXT NULL",
        'primary_phone' => "VARCHAR(50) NOT NULL DEFAULT ''",
        'secondary_phone' => "VARCHAR(50) NOT NULL DEFAULT ''",
        'additional_numbers' => "LONGTEXT NULL",
        'whatsapp_primary' => "VARCHAR(50) NOT NULL DEFAULT ''",
        'whatsapp_secondary' => "VARCHAR(50) NOT NULL DEFAULT ''",
        'additional_whatsapp' => "LONGTEXT NULL",
        'primary_email' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'secondary_email' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'support_email' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'sales_email' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'additional_emails' => "LONGTEXT NULL",
        'address_summary' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'head_office' => "LONGTEXT NULL",
        'branch_locations' => "LONGTEXT NULL",
        'service_locations' => "LONGTEXT NULL",
        'city' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'state' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'country' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'postal_code' => "VARCHAR(20) NOT NULL DEFAULT ''",
        'country_code' => "VARCHAR(10) NOT NULL DEFAULT ''",
        'google_map_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'business_hours' => "LONGTEXT NULL",
        'service_area' => "VARCHAR(191) NOT NULL DEFAULT ''",
        'price_range' => "VARCHAR(50) NOT NULL DEFAULT ''",
        'abn' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'gstin' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'registration_number' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'founded_year' => "VARCHAR(20) NOT NULL DEFAULT ''",
        'employee_size' => "VARCHAR(50) NOT NULL DEFAULT ''",
        'instagram_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'facebook_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'linkedin_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'twitter_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'youtube_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'whatsapp_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'telegram_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'threads_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'pinterest_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'google_business_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'seo_title' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'seo_description' => "VARCHAR(320) NOT NULL DEFAULT ''",
        'meta_keywords' => "VARCHAR(500) NOT NULL DEFAULT ''",
        'schema_json' => "LONGTEXT NULL",
        'extra_notes' => "LONGTEXT NULL",
        'status' => "TINYINT(1) NOT NULL DEFAULT 1",
        'created_at' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at' => "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    );
}

function vcAoEnsureOrgSchema(): array
{
    $pdo = vc_db();
    $table = vcAoOrgTable();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `profile_key` VARCHAR(50) NOT NULL DEFAULT 'primary',
            `organization_name` VARCHAR(191) NOT NULL DEFAULT '',
            `legal_name` VARCHAR(191) NOT NULL DEFAULT '',
            `brand_name` VARCHAR(191) NOT NULL DEFAULT '',
            `site_name` VARCHAR(191) NOT NULL DEFAULT '',
            `organization_type` VARCHAR(100) NOT NULL DEFAULT '',
            `industry` VARCHAR(120) NOT NULL DEFAULT '',
            `tagline` VARCHAR(255) NOT NULL DEFAULT '',
            `short_description` TEXT NULL,
            `full_description` LONGTEXT NULL,
            `website` VARCHAR(255) NOT NULL DEFAULT '',
            `logo_url` VARCHAR(255) NOT NULL DEFAULT '',
            `logo_alt` VARCHAR(191) NOT NULL DEFAULT '',
            `favicon_url` VARCHAR(255) NOT NULL DEFAULT '',
            `cover_image_url` VARCHAR(255) NOT NULL DEFAULT '',
            `theme_color` VARCHAR(30) NOT NULL DEFAULT '',
            `owner_name` VARCHAR(191) NOT NULL DEFAULT '',
            `owner_designation` VARCHAR(191) NOT NULL DEFAULT '',
            `owner_contact` VARCHAR(100) NOT NULL DEFAULT '',
            `owner_email` VARCHAR(191) NOT NULL DEFAULT '',
            `owner_bio` LONGTEXT NULL,
            `primary_phone` VARCHAR(50) NOT NULL DEFAULT '',
            `secondary_phone` VARCHAR(50) NOT NULL DEFAULT '',
            `additional_numbers` LONGTEXT NULL,
            `whatsapp_primary` VARCHAR(50) NOT NULL DEFAULT '',
            `whatsapp_secondary` VARCHAR(50) NOT NULL DEFAULT '',
            `additional_whatsapp` LONGTEXT NULL,
            `primary_email` VARCHAR(191) NOT NULL DEFAULT '',
            `secondary_email` VARCHAR(191) NOT NULL DEFAULT '',
            `support_email` VARCHAR(191) NOT NULL DEFAULT '',
            `sales_email` VARCHAR(191) NOT NULL DEFAULT '',
            `additional_emails` LONGTEXT NULL,
            `address_summary` VARCHAR(255) NOT NULL DEFAULT '',
            `head_office` LONGTEXT NULL,
            `branch_locations` LONGTEXT NULL,
            `service_locations` LONGTEXT NULL,
            `city` VARCHAR(100) NOT NULL DEFAULT '',
            `state` VARCHAR(100) NOT NULL DEFAULT '',
            `country` VARCHAR(100) NOT NULL DEFAULT '',
            `postal_code` VARCHAR(20) NOT NULL DEFAULT '',
            `country_code` VARCHAR(10) NOT NULL DEFAULT '',
            `google_map_url` VARCHAR(255) NOT NULL DEFAULT '',
            `business_hours` LONGTEXT NULL,
            `service_area` VARCHAR(191) NOT NULL DEFAULT '',
            `price_range` VARCHAR(50) NOT NULL DEFAULT '',
            `abn` VARCHAR(100) NOT NULL DEFAULT '',
            `gstin` VARCHAR(100) NOT NULL DEFAULT '',
            `registration_number` VARCHAR(100) NOT NULL DEFAULT '',
            `founded_year` VARCHAR(20) NOT NULL DEFAULT '',
            `employee_size` VARCHAR(50) NOT NULL DEFAULT '',
            `instagram_url` VARCHAR(255) NOT NULL DEFAULT '',
            `facebook_url` VARCHAR(255) NOT NULL DEFAULT '',
            `linkedin_url` VARCHAR(255) NOT NULL DEFAULT '',
            `twitter_url` VARCHAR(255) NOT NULL DEFAULT '',
            `youtube_url` VARCHAR(255) NOT NULL DEFAULT '',
            `whatsapp_url` VARCHAR(255) NOT NULL DEFAULT '',
            `telegram_url` VARCHAR(255) NOT NULL DEFAULT '',
            `threads_url` VARCHAR(255) NOT NULL DEFAULT '',
            `pinterest_url` VARCHAR(255) NOT NULL DEFAULT '',
            `google_business_url` VARCHAR(255) NOT NULL DEFAULT '',
            `seo_title` VARCHAR(255) NOT NULL DEFAULT '',
            `seo_description` VARCHAR(320) NOT NULL DEFAULT '',
            `meta_keywords` VARCHAR(500) NOT NULL DEFAULT '',
            `schema_json` LONGTEXT NULL,
            `extra_notes` LONGTEXT NULL,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_{$table}_profile_key` (`profile_key`),
            KEY `idx_{$table}_organization_name` (`organization_name`),
            KEY `idx_{$table}_website` (`website`),
            KEY `idx_{$table}_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $columns = vcAoColumnMap($pdo, $table);
    foreach (vcAoColumnDefinitions() as $field => $definition) {
        $columns = vcAoEnsureColumn($pdo, $table, $columns, $field, $definition);
    }

    $uniqueKey = 'uniq_' . $table . '_profile_key';
    if (!vcAoHasIndex($pdo, $table, $uniqueKey)) {
        $pdo->exec("ALTER TABLE `{$table}` ADD UNIQUE KEY `{$uniqueKey}` (`profile_key`)");
    }

    return array(
        'table' => $table,
        'profile_key' => 'primary',
    );
}

function vcAoFieldSections(): array
{
    return array(
        array(
            'title' => 'Basic Profile',
            'copy' => 'Manage the core organization identity, profile text, and business summary.',
            'fields' => array(
                array('name' => 'organization_name', 'label' => 'Organization Name', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 191, 'required' => true),
                array('name' => 'legal_name', 'label' => 'Legal Name', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'brand_name', 'label' => 'Brand Name', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'site_name', 'label' => 'Site Name', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'organization_type', 'label' => 'Organization Type', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 100, 'placeholder' => 'Organization, Company, Agency'),
                array('name' => 'industry', 'label' => 'Industry / Service Type', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 120),
                array('name' => 'status', 'label' => 'Profile Status', 'type' => 'select', 'col' => 'col-md-4', 'options' => array('1' => 'Active', '0' => 'Inactive')),
                array('name' => 'tagline', 'label' => 'Tagline', 'type' => 'text', 'col' => 'col-12', 'maxlength' => 255),
                array('name' => 'short_description', 'label' => 'Short Description', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 3),
                array('name' => 'full_description', 'label' => 'Full Description', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 5),
                array('name' => 'founded_year', 'label' => 'Founded Year', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 20),
                array('name' => 'employee_size', 'label' => 'Team Size / Employee Size', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 50),
                array('name' => 'service_area', 'label' => 'Service Area', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 191),
            ),
        ),
        array(
            'title' => 'Branding and Website',
            'copy' => 'Store web, logo, visual branding, and primary public-facing assets.',
            'fields' => array(
                array('name' => 'website', 'label' => 'Website URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255, 'placeholder' => 'https://example.com'),
                array('name' => 'theme_color', 'label' => 'Theme Color', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 30, 'placeholder' => '#08418D'),
                array('name' => 'logo_url', 'label' => 'Logo URL', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 255, 'placeholder' => '/assets/img/logo.png or https://...'),
                array('name' => 'logo_alt', 'label' => 'Logo Alt Text', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'favicon_url', 'label' => 'Favicon URL', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'cover_image_url', 'label' => 'Cover / OG Image URL', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 255),
            ),
        ),
        array(
            'title' => 'Ownership and Leadership',
            'copy' => 'Capture owner, leadership, and key profile details.',
            'fields' => array(
                array('name' => 'owner_name', 'label' => 'Owner / Founder Name', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'owner_designation', 'label' => 'Owner Designation', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 191, 'placeholder' => 'Founder, CEO, Director'),
                array('name' => 'owner_contact', 'label' => 'Owner Contact Number', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 100),
                array('name' => 'owner_email', 'label' => 'Owner Email ID', 'type' => 'text', 'input_type' => 'email', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'owner_bio', 'label' => 'Owner Bio / Notes', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 4),
            ),
        ),
        array(
            'title' => 'Contact Channels',
            'copy' => 'Add all contact numbers, WhatsApp numbers, and email IDs for the organization.',
            'fields' => array(
                array('name' => 'primary_phone', 'label' => 'Primary Contact Number', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 50),
                array('name' => 'secondary_phone', 'label' => 'Secondary Contact Number', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 50),
                array('name' => 'additional_numbers', 'label' => 'Additional Contact Numbers', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 3, 'help' => 'Add one contact number per line.'),
                array('name' => 'whatsapp_primary', 'label' => 'Primary WhatsApp Number', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 50),
                array('name' => 'whatsapp_secondary', 'label' => 'Secondary WhatsApp Number', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 50),
                array('name' => 'additional_whatsapp', 'label' => 'Additional WhatsApp Numbers', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 3, 'help' => 'Add one WhatsApp number per line.'),
                array('name' => 'primary_email', 'label' => 'Primary Email ID', 'type' => 'text', 'input_type' => 'email', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'secondary_email', 'label' => 'Secondary Email ID', 'type' => 'text', 'input_type' => 'email', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'support_email', 'label' => 'Support Email ID', 'type' => 'text', 'input_type' => 'email', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'sales_email', 'label' => 'Sales Email ID', 'type' => 'text', 'input_type' => 'email', 'col' => 'col-md-6', 'maxlength' => 191),
                array('name' => 'additional_emails', 'label' => 'Additional Email IDs', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 3, 'help' => 'Add one email ID per line.'),
            ),
        ),
        array(
            'title' => 'Location and Branches',
            'copy' => 'Store address summary, head office, branch details, and service locations.',
            'fields' => array(
                array('name' => 'address_summary', 'label' => 'Address Summary', 'type' => 'text', 'col' => 'col-12', 'maxlength' => 255),
                array('name' => 'head_office', 'label' => 'Head Office Details', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 3),
                array('name' => 'branch_locations', 'label' => 'Branch Locations', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 4, 'help' => 'Add one branch/location per line.'),
                array('name' => 'service_locations', 'label' => 'Service Locations', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 4, 'help' => 'List the areas, cities, or regions served.'),
                array('name' => 'city', 'label' => 'Primary City', 'type' => 'text', 'col' => 'col-md-3', 'maxlength' => 100),
                array('name' => 'state', 'label' => 'Primary State / Region', 'type' => 'text', 'col' => 'col-md-3', 'maxlength' => 100),
                array('name' => 'country', 'label' => 'Country', 'type' => 'text', 'col' => 'col-md-3', 'maxlength' => 100),
                array('name' => 'postal_code', 'label' => 'Postal Code', 'type' => 'text', 'col' => 'col-md-3', 'maxlength' => 20),
                array('name' => 'country_code', 'label' => 'Country Code', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 10, 'placeholder' => 'AU, IN'),
                array('name' => 'google_map_url', 'label' => 'Google Maps URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-8', 'maxlength' => 255),
                array('name' => 'business_hours', 'label' => 'Business Hours', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 3, 'help' => 'For example: Mon-Fri 9 AM to 6 PM.'),
            ),
        ),
        array(
            'title' => 'Legal and Business',
            'copy' => 'Keep tax, registration, and public business information in one place.',
            'fields' => array(
                array('name' => 'abn', 'label' => 'ABN / Tax ID', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 100),
                array('name' => 'gstin', 'label' => 'GSTIN', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 100),
                array('name' => 'registration_number', 'label' => 'Registration Number', 'type' => 'text', 'col' => 'col-md-4', 'maxlength' => 100),
                array('name' => 'price_range', 'label' => 'Price Range', 'type' => 'text', 'col' => 'col-md-6', 'maxlength' => 50, 'placeholder' => '$$, Premium, Custom'),
            ),
        ),
        array(
            'title' => 'Social Media',
            'copy' => 'Save official social URLs and public profile links.',
            'fields' => array(
                array('name' => 'instagram_url', 'label' => 'Instagram URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'facebook_url', 'label' => 'Facebook URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'linkedin_url', 'label' => 'LinkedIn URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'twitter_url', 'label' => 'Twitter / X URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'youtube_url', 'label' => 'YouTube URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'whatsapp_url', 'label' => 'WhatsApp URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'telegram_url', 'label' => 'Telegram URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'threads_url', 'label' => 'Threads URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'pinterest_url', 'label' => 'Pinterest URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
                array('name' => 'google_business_url', 'label' => 'Google Business URL', 'type' => 'text', 'input_type' => 'url', 'col' => 'col-md-6', 'maxlength' => 255),
            ),
        ),
        array(
            'title' => 'SEO and Extra Profile Data',
            'copy' => 'Store SEO title, description, schema, and any additional notes.',
            'fields' => array(
                array('name' => 'seo_title', 'label' => 'SEO Title', 'type' => 'text', 'col' => 'col-12', 'maxlength' => 255),
                array('name' => 'seo_description', 'label' => 'SEO Description', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 3),
                array('name' => 'meta_keywords', 'label' => 'Meta Keywords', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 3, 'help' => 'Use comma-separated keywords if needed.'),
                array('name' => 'schema_json', 'label' => 'Schema JSON', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 8, 'help' => 'Paste valid JSON or JSON-LD.'),
                array('name' => 'extra_notes', 'label' => 'Extra Notes', 'type' => 'textarea', 'col' => 'col-12', 'rows' => 5),
            ),
        ),
    );
}

function vcAoFieldMap(): array
{
    static $map = null;

    if ($map !== null) {
        return $map;
    }

    $map = array();
    foreach (vcAoFieldSections() as $section) {
        foreach ($section['fields'] as $field) {
            $map[$field['name']] = $field;
        }
    }

    return $map;
}

function vcAoClamp(string $value, int $limit): string
{
    if ($limit <= 0) {
        return $value;
    }

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit);
    }

    return substr($value, 0, $limit);
}

function vcAoNormaliseInput(string $value, bool $multiline, int $limit = 0): string
{
    $value = $multiline
        ? trim(str_replace("\r\n", "\n", $value))
        : trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    return vcAoClamp($value, $limit);
}

function vcAoListFromItems(array $items, int $start = 0): string
{
    $values = array();
    $slice = array_slice($items, $start);

    foreach ($slice as $item) {
        if (is_array($item) && trim((string) ($item['label'] ?? '')) !== '') {
            $values[] = trim((string) $item['label']);
        } elseif (is_string($item) && trim($item) !== '') {
            $values[] = trim($item);
        }
    }

    return implode(PHP_EOL, $values);
}

function vcAoDefaultData(): array
{
    $defaults = array_fill_keys(array_keys(vcAoFieldMap()), '');
    $defaults['status'] = '1';

    if (!function_exists('vc_cmpy_details')) {
        return $defaults;
    }

    $details = vc_cmpy_details();
    $company = isset($details['company']) && is_array($details['company']) ? $details['company'] : array();
    $brand = isset($details['brand']) && is_array($details['brand']) ? $details['brand'] : array();
    $contact = isset($details['contact']) && is_array($details['contact']) ? $details['contact'] : array();
    $branches = isset($details['branches']) && is_array($details['branches']) ? $details['branches'] : array();
    $social = isset($details['social']) && is_array($details['social']) ? $details['social'] : array();
    $schema = isset($details['schema']) && is_array($details['schema']) ? $details['schema'] : array();
    $seoPages = isset($details['seo']['pages']) && is_array($details['seo']['pages']) ? $details['seo']['pages'] : array();
    $homeSeo = isset($seoPages['home']) && is_array($seoPages['home']) ? $seoPages['home'] : array();
    $numbers = isset($contact['numbers']) && is_array($contact['numbers']) ? array_values($contact['numbers']) : array();
    $emails = isset($contact['emails']) && is_array($contact['emails']) ? array_values($contact['emails']) : array();

    $primaryBranch = array();
    $branchLabels = array();
    foreach ($branches as $branch) {
        if (!is_array($branch)) {
            continue;
        }

        if ($primaryBranch === array()) {
            $primaryBranch = $branch;
        }

        $label = trim((string) ($branch['label'] ?? ''));
        if ($label !== '') {
            $branchLabels[] = $label;
        }
    }

    $schemaJson = '';
    if (function_exists('vc_cmpy_organization_schema')) {
        $json = json_encode(
            vc_cmpy_organization_schema(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if (is_string($json)) {
            $schemaJson = $json;
        }
    }

    $defaults = array_merge(
        $defaults,
        array(
            'organization_name' => trim((string) ($company['name'] ?? '')),
            'legal_name' => trim((string) ($company['legal_name'] ?? '')),
            'brand_name' => trim((string) ($company['name'] ?? '')),
            'site_name' => trim((string) ($brand['site_name'] ?? '')),
            'organization_type' => trim((string) ($schema['organization_type'] ?? 'Organization')),
            'industry' => trim((string) ($company['service_type'] ?? '')),
            'tagline' => trim((string) ($company['tagline'] ?? '')),
            'short_description' => trim((string) ($company['short_description'] ?? '')),
            'full_description' => trim((string) ($company['footer_description'] ?? '')),
            'website' => trim((string) ($brand['website'] ?? '')),
            'logo_url' => trim((string) ($brand['logo_url'] ?? '')),
            'logo_alt' => trim((string) ($brand['logo_alt'] ?? '')),
            'cover_image_url' => trim((string) ($brand['og_default_image'] ?? '')),
            'theme_color' => trim((string) ($brand['theme_color'] ?? '')),
            'primary_phone' => trim((string) (($numbers[0]['label'] ?? ''))),
            'secondary_phone' => trim((string) (($numbers[1]['label'] ?? ''))),
            'additional_numbers' => vcAoListFromItems($numbers, 2),
            'primary_email' => trim((string) (($emails[0]['label'] ?? ''))),
            'secondary_email' => trim((string) (($emails[1]['label'] ?? ''))),
            'support_email' => trim((string) (($emails[1]['label'] ?? ''))),
            'additional_emails' => vcAoListFromItems($emails, 2),
            'address_summary' => trim((string) ($contact['address_summary'] ?? '')),
            'head_office' => trim((string) ($primaryBranch['label'] ?? '')),
            'branch_locations' => implode(PHP_EOL, $branchLabels),
            'service_locations' => implode(PHP_EOL, $branchLabels),
            'city' => trim((string) ($primaryBranch['locality'] ?? '')),
            'state' => trim((string) ($primaryBranch['region'] ?? '')),
            'country' => trim((string) ($primaryBranch['country'] ?? ($contact['country'] ?? ''))),
            'postal_code' => trim((string) ($primaryBranch['postal_code'] ?? '')),
            'country_code' => trim((string) ($primaryBranch['country_code'] ?? '')),
            'service_area' => trim((string) ($company['service_area'] ?? '')),
            'price_range' => trim((string) ($schema['price_range'] ?? '')),
            'abn' => trim((string) ($company['abn'] ?? '')),
            'founded_year' => trim((string) ($company['founded_year'] ?? '')),
            'instagram_url' => trim((string) ($social['instagram'] ?? '')),
            'facebook_url' => trim((string) ($social['facebook'] ?? '')),
            'linkedin_url' => trim((string) ($social['linkedin'] ?? '')),
            'twitter_url' => trim((string) ($social['twitter'] ?? '')),
            'youtube_url' => trim((string) ($social['youtube'] ?? '')),
            'whatsapp_url' => trim((string) ($social['whatsapp'] ?? '')),
            'threads_url' => trim((string) ($social['threads'] ?? '')),
            'pinterest_url' => trim((string) ($social['pinterest'] ?? '')),
            'seo_title' => trim((string) ($homeSeo['title'] ?? '')),
            'seo_description' => trim((string) ($homeSeo['description'] ?? '')),
            'meta_keywords' => trim((string) ($homeSeo['keywords'] ?? '')),
            'schema_json' => $schemaJson,
        )
    );

    return $defaults;
}

function vcAoFetchProfile(array $schema): array
{
    $defaults = vcAoDefaultData();
    $statement = vc_db()->prepare(
        "SELECT * FROM `{$schema['table']}` WHERE `profile_key` = :profile_key LIMIT 1"
    );
    $statement->execute(array(':profile_key' => $schema['profile_key']));
    $row = $statement->fetch();

    if (!is_array($row)) {
        return $defaults + array(
            'profile_key' => $schema['profile_key'],
            'created_at' => '',
            'updated_at' => '',
            'exists' => false,
        );
    }

    $merged = $defaults;
    foreach (array_keys(vcAoColumnDefinitions()) as $field) {
        if (array_key_exists($field, $row)) {
            $merged[$field] = (string) $row[$field];
        }
    }

    $merged['created_at'] = (string) ($row['created_at'] ?? '');
    $merged['updated_at'] = (string) ($row['updated_at'] ?? '');
    $merged['exists'] = true;

    return $merged;
}

function vcAoPostData(array $current): array
{
    $data = $current;
    foreach (vcAoFieldMap() as $name => $field) {
        $type = (string) ($field['type'] ?? 'text');
        $isMultiline = $type === 'textarea';
        $limit = (int) ($field['maxlength'] ?? 0);

        if ($type === 'select') {
            $data[$name] = trim((string) ($_POST[$name] ?? ''));
            continue;
        }

        $data[$name] = vcAoNormaliseInput((string) ($_POST[$name] ?? ''), $isMultiline, $limit);
    }

    $data['status'] = trim((string) ($data['status'] ?? '1')) === '0' ? '0' : '1';

    return $data;
}

function vcAoValidateProfile(array $data): array
{
    $errors = array();

    if (trim((string) ($data['organization_name'] ?? '')) === '') {
        $errors['organization_name'] = 'Organization Name is required.';
    }

    $emailFields = array('owner_email', 'primary_email', 'secondary_email', 'support_email', 'sales_email');
    foreach ($emailFields as $field) {
        $value = trim((string) ($data[$field] ?? ''));
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $errors[$field] = 'Enter a valid email address.';
        }
    }

    $additionalEmails = trim((string) ($data['additional_emails'] ?? ''));
    if ($additionalEmails !== '') {
        foreach (preg_split('/\R+/', $additionalEmails) as $line) {
            $line = trim((string) $line);
            if ($line !== '' && filter_var($line, FILTER_VALIDATE_EMAIL) === false) {
                $errors['additional_emails'] = 'Additional email list contains an invalid email address.';
                break;
            }
        }
    }

    $schemaJson = trim((string) ($data['schema_json'] ?? ''));
    if ($schemaJson !== '') {
        json_decode($schemaJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $errors['schema_json'] = 'Schema JSON must be valid JSON.';
        }
    }

    return $errors;
}

function vcAoSaveProfile(array $schema, array $data): void
{
    $fields = array_keys(vcAoColumnDefinitions());
    $fields = array_values(array_filter($fields, static function (string $field): bool {
        return !in_array($field, array('created_at', 'updated_at'), true);
    }));

    $columns = array_map(static function (string $field): string {
        return '`' . $field . '`';
    }, $fields);
    $placeholders = array_map(static function (string $field): string {
        return ':' . $field;
    }, $fields);
    $updates = array();

    foreach ($fields as $field) {
        if ($field === 'profile_key') {
            continue;
        }
        $updates[] = '`' . $field . '` = VALUES(`' . $field . '`)';
    }
    $updates[] = '`updated_at` = CURRENT_TIMESTAMP';

    $statement = vc_db()->prepare(
        "INSERT INTO `{$schema['table']}` (" . implode(', ', $columns) . ")
         VALUES (" . implode(', ', $placeholders) . ")
         ON DUPLICATE KEY UPDATE " . implode(', ', $updates)
    );

    $payload = array('profile_key' => $schema['profile_key']);
    foreach ($fields as $field) {
        if ($field === 'profile_key') {
            continue;
        }
        $payload[$field] = $field === 'status' ? (int) ($data[$field] ?? 1) : (string) ($data[$field] ?? '');
    }

    $execute = array();
    foreach ($payload as $field => $value) {
        $execute[':' . $field] = $value;
    }

    $statement->execute($execute);
}

function vcAoPageUrl(array $params = array()): string
{
    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? 'aorg.php'), PHP_URL_PATH) ?? 'aorg.php');
    if ($params === array()) {
        return $path;
    }

    return $path . '?' . http_build_query($params);
}

function vcAoBuildNotice(string $notice): array
{
    if ($notice === 'saved') {
        return array('type' => 'success', 'message' => 'Organization profile saved successfully.');
    }

    return array('type' => '', 'message' => '');
}

function vcAoDisplayDateTime(string $value): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? 'Not available' : date('d M Y, h:i A', $timestamp);
}

function vcAoStatusLabel($value): string
{
    return (string) $value === '0' ? 'Inactive' : 'Active';
}

function vcAoRenderField(array $field, array $data, array $errors): void
{
    $name = (string) $field['name'];
    $label = (string) $field['label'];
    $type = (string) ($field['type'] ?? 'text');
    $inputType = (string) ($field['input_type'] ?? 'text');
    $col = (string) ($field['col'] ?? 'col-12');
    $value = (string) ($data[$name] ?? '');
    $error = trim((string) ($errors[$name] ?? ''));
    $placeholder = (string) ($field['placeholder'] ?? '');
    $help = (string) ($field['help'] ?? '');
    $maxlength = (int) ($field['maxlength'] ?? 0);
    $rows = (int) ($field['rows'] ?? 4);
    $required = !empty($field['required']);
    $inputClass = 'form-control' . ($error !== '' ? ' is-invalid' : '');
    ?>
    <div class="<?= vcAoEsc($col); ?>">
        <div class="form-group">
            <label for="vcAo_<?= vcAoEsc($name); ?>"><?= vcAoEsc($label); ?><?= $required ? ' *' : ''; ?></label>
            <?php if ($type === 'textarea'): ?>
                <textarea
                    class="<?= vcAoEsc($inputClass); ?>"
                    id="vcAo_<?= vcAoEsc($name); ?>"
                    name="<?= vcAoEsc($name); ?>"
                    rows="<?= $rows; ?>"
                    <?= $placeholder !== '' ? 'placeholder="' . vcAoEsc($placeholder) . '"' : ''; ?>
                ><?= vcAoEsc($value); ?></textarea>
            <?php elseif ($type === 'select'): ?>
                <select class="<?= vcAoEsc($inputClass); ?>" id="vcAo_<?= vcAoEsc($name); ?>" name="<?= vcAoEsc($name); ?>">
                    <?php foreach ((array) ($field['options'] ?? array()) as $optionValue => $optionLabel): ?>
                        <option value="<?= vcAoEsc((string) $optionValue); ?>" <?= (string) $optionValue === $value ? 'selected' : ''; ?>>
                            <?= vcAoEsc((string) $optionLabel); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input
                    type="<?= vcAoEsc($inputType); ?>"
                    class="<?= vcAoEsc($inputClass); ?>"
                    id="vcAo_<?= vcAoEsc($name); ?>"
                    name="<?= vcAoEsc($name); ?>"
                    value="<?= vcAoEsc($value); ?>"
                    <?= $placeholder !== '' ? 'placeholder="' . vcAoEsc($placeholder) . '"' : ''; ?>
                    <?= $maxlength > 0 ? 'maxlength="' . $maxlength . '"' : ''; ?>>
            <?php endif; ?>

            <?php if ($help !== ''): ?>
                <small class="form-text text-muted"><?= vcAoEsc($help); ?></small>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="invalid-feedback d-block"><?= vcAoEsc($error); ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

$vcAoSchema = null;
$vcAoErrors = array();
$vcAoErrorMessage = '';
$vcAoNotice = vcAoBuildNotice(trim((string) ($_GET['notice'] ?? '')));
$vcAoProfile = vcAoDefaultData() + array(
    'profile_key' => 'primary',
    'created_at' => '',
    'updated_at' => '',
    'exists' => false,
);

try {
    $vcAoSchema = vcAoEnsureOrgSchema();
    $vcAoProfile = vcAoFetchProfile($vcAoSchema);

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        $vcAoProfile = vcAoPostData($vcAoProfile);
        $vcAoErrors = vcAoValidateProfile($vcAoProfile);

        if ($vcAoErrors !== array()) {
            throw new RuntimeException('Please correct the highlighted fields and save again.', 422);
        }

        vcAoSaveProfile($vcAoSchema, $vcAoProfile);
        header('Location: ' . vcAoPageUrl(array('notice' => 'saved')));
        exit;
    }
} catch (Throwable $exception) {
    $vcAoErrorMessage = $exception->getMessage() !== '' ? $exception->getMessage() : 'Organization profile could not be loaded.';
}

$vcAoStatusClass = (string) ($vcAoProfile['status'] ?? '1') === '0' ? 'badge-secondary' : 'badge-success';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php require_once '../../../vc-includes/vc-hLnk.php'; ?>
    <style>
        .vcAoPage .content-wrapper {
            background: #f5f7fb;
        }

        .vcAoTop {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .vcAoTitle {
            margin: 0;
            color: #0f172a;
            font-size: 24px;
            font-weight: 700;
        }

        .vcAoCopy {
            margin: 8px 0 0;
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
            max-width: 74ch;
        }

        .vcAoTools {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .vcAoSummaryGrid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .vcAoSummaryCard,
        .vcAoPanel,
        .vcAoSideCard {
            border: 1px solid #dde5f0;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.05);
        }

        .vcAoSummaryCard {
            padding: 16px;
        }

        .vcAoSummaryLabel {
            margin-bottom: 8px;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .vcAoSummaryValue {
            color: #0f172a;
            font-size: 20px;
            line-height: 1.35;
            font-weight: 700;
            word-break: break-word;
        }

        .vcAoPanel {
            margin-bottom: 18px;
            overflow: hidden;
        }

        .vcAoPanelHead {
            padding: 18px 20px;
            border-bottom: 1px solid #e9eef5;
        }

        .vcAoPanelTitle {
            margin: 0;
            color: #0f172a;
            font-size: 17px;
            font-weight: 700;
        }

        .vcAoPanelCopy {
            margin: 6px 0 0;
            color: #64748b;
            font-size: 13px;
            line-height: 1.7;
        }

        .vcAoPanelBody {
            padding: 18px 20px 4px;
        }

        .vcAoSideWrap {
            position: sticky;
            top: 20px;
            display: grid;
            gap: 16px;
        }

        .vcAoSideCard {
            padding: 20px;
        }

        .vcAoLogoWrap {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 160px;
            border: 1px dashed #d8e2ef;
            border-radius: 16px;
            background: #f8fafc;
            margin-bottom: 16px;
            overflow: hidden;
        }

        .vcAoLogoWrap img {
            max-width: 100%;
            max-height: 120px;
            object-fit: contain;
        }

        .vcAoLogoEmpty {
            color: #94a3b8;
            font-size: 13px;
            text-align: center;
        }

        .vcAoSideTitle {
            margin: 0;
            color: #0f172a;
            font-size: 20px;
            font-weight: 700;
            line-height: 1.3;
        }

        .vcAoSideCopy {
            margin: 8px 0 0;
            color: #64748b;
            font-size: 13px;
            line-height: 1.7;
        }

        .vcAoMetaList {
            display: grid;
            gap: 12px;
            margin-top: 18px;
        }

        .vcAoMetaItem {
            padding-top: 12px;
            border-top: 1px solid #edf2f7;
        }

        .vcAoMetaItem:first-child {
            padding-top: 0;
            border-top: 0;
        }

        .vcAoMetaLabel {
            display: block;
            margin-bottom: 4px;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .vcAoMetaValue {
            color: #0f172a;
            font-size: 14px;
            line-height: 1.6;
            word-break: break-word;
        }

        .vcAoSaveBar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .vcAoSaveNote {
            color: #64748b;
            font-size: 13px;
            margin: 0;
        }

        @media (max-width: 1199px) {
            .vcAoSummaryGrid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .vcAoSideWrap {
                position: static;
            }
        }

        @media (max-width: 767px) {
            .vcAoSummaryGrid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
<div class="container-scroller vcAoPage">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
        <?php require_once '../../../vc-includes/vc-sb.php'; ?>

        <div class="main-panel">
            <div class="content-wrapper">
                <div class="vcAoTop">
                    <div>
                        <h1 class="vcAoTitle">Organization Profile</h1>
                    </div>
                    <div class="vcAoTools">
                        <a href="<?= vcAoEsc(vcAoPageUrl()); ?>" class="btn btn-light">
                            <i class="mdi mdi-refresh mr-1"></i> Refresh
                        </a>
                    </div>
                </div>

                <?php if ($vcAoNotice['message'] !== ''): ?>
                    <div class="alert alert-success"><?= vcAoEsc($vcAoNotice['message']); ?></div>
                <?php endif; ?>

                <?php if ($vcAoErrorMessage !== ''): ?>
                    <div class="alert alert-danger"><?= vcAoEsc($vcAoErrorMessage); ?></div>
                <?php endif; ?>

                <div class="vcAoSummaryGrid">
                    <article class="vcAoSummaryCard">
                        <div class="vcAoSummaryLabel">Profile Status</div>
                        <div class="vcAoSummaryValue"><?= vcAoEsc(vcAoStatusLabel($vcAoProfile['status'] ?? '1')); ?></div>
                    </article>
                    <article class="vcAoSummaryCard">
                        <div class="vcAoSummaryLabel">Public Website</div>
                        <div class="vcAoSummaryValue"><?= vcAoEsc($vcAoProfile['website'] !== '' ? $vcAoProfile['website'] : 'Not set'); ?></div>
                    </article>
                    <article class="vcAoSummaryCard">
                        <div class="vcAoSummaryLabel">Primary Contact</div>
                        <div class="vcAoSummaryValue"><?= vcAoEsc($vcAoProfile['primary_phone'] !== '' ? $vcAoProfile['primary_phone'] : 'Not set'); ?></div>
                    </article>
                    <article class="vcAoSummaryCard">
                        <div class="vcAoSummaryLabel">Last Updated</div>
                        <div class="vcAoSummaryValue"><?= vcAoEsc($vcAoProfile['updated_at'] !== '' ? vcAoDisplayDateTime($vcAoProfile['updated_at']) : 'Not saved yet'); ?></div>
                    </article>
                </div>

                <form action="" method="POST" novalidate>
                    <div class="row">
                        <div class="col-xl-8">
                            <?php foreach (vcAoFieldSections() as $section): ?>
                                <section class="vcAoPanel">
                                    <div class="vcAoPanelHead">
                                        <h2 class="vcAoPanelTitle"><?= vcAoEsc($section['title']); ?></h2>
                                        <p class="vcAoPanelCopy"><?= vcAoEsc($section['copy']); ?></p>
                                    </div>
                                    <div class="vcAoPanelBody">
                                        <div class="row">
                                            <?php foreach ($section['fields'] as $field): ?>
                                                <?php vcAoRenderField($field, $vcAoProfile, $vcAoErrors); ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </section>
                            <?php endforeach; ?>

                            <div class="vcAoPanel">
                                <div class="vcAoPanelBody">
                                    <div class="vcAoSaveBar">
                                        <p class="vcAoSaveNote">Save this record to keep one structured organization profile in the database for admin use and future frontend integrations.</p>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="mdi mdi-content-save-outline mr-1"></i> Save Organization Profile
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-4">
                            <div class="vcAoSideWrap">
                                <aside class="vcAoSideCard">
                                    <div class="vcAoLogoWrap">
                                        <?php if (trim((string) ($vcAoProfile['logo_url'] ?? '')) !== ''): ?>
                                            <img src="<?= vcAoEsc($vcAoProfile['logo_url']); ?>" alt="<?= vcAoEsc($vcAoProfile['logo_alt'] !== '' ? $vcAoProfile['logo_alt'] : $vcAoProfile['organization_name']); ?>">
                                        <?php else: ?>
                                            <div class="vcAoLogoEmpty">Logo preview will appear here once a logo URL is added.</div>
                                        <?php endif; ?>
                                    </div>

                                    <span class="badge <?= vcAoEsc($vcAoStatusClass); ?>"><?= vcAoEsc(vcAoStatusLabel($vcAoProfile['status'] ?? '1')); ?></span>
                                    <h3 class="vcAoSideTitle mt-3"><?= vcAoEsc($vcAoProfile['organization_name'] !== '' ? $vcAoProfile['organization_name'] : 'Organization Name'); ?></h3>
                                    <p class="vcAoSideCopy"><?= vcAoEsc($vcAoProfile['tagline'] !== '' ? $vcAoProfile['tagline'] : 'Add a concise tagline or public-facing one-line introduction.'); ?></p>

                                    <div class="vcAoMetaList">
                                        <div class="vcAoMetaItem">
                                            <span class="vcAoMetaLabel">Website</span>
                                            <div class="vcAoMetaValue"><?= vcAoEsc($vcAoProfile['website'] !== '' ? $vcAoProfile['website'] : 'Not set'); ?></div>
                                        </div>
                                        <div class="vcAoMetaItem">
                                            <span class="vcAoMetaLabel">Owner</span>
                                            <div class="vcAoMetaValue"><?= vcAoEsc($vcAoProfile['owner_name'] !== '' ? $vcAoProfile['owner_name'] : 'Not set'); ?></div>
                                        </div>
                                        <div class="vcAoMetaItem">
                                            <span class="vcAoMetaLabel">Primary Email</span>
                                            <div class="vcAoMetaValue"><?= vcAoEsc($vcAoProfile['primary_email'] !== '' ? $vcAoProfile['primary_email'] : 'Not set'); ?></div>
                                        </div>
                                        <div class="vcAoMetaItem">
                                            <span class="vcAoMetaLabel">Primary Location</span>
                                            <div class="vcAoMetaValue"><?= vcAoEsc($vcAoProfile['address_summary'] !== '' ? $vcAoProfile['address_summary'] : 'Not set'); ?></div>
                                        </div>
                                    </div>
                                </aside>

                                <aside class="vcAoSideCard">
                                    <h3 class="vcAoPanelTitle">Record Details</h3>
                                    <div class="vcAoMetaList">
                                        <div class="vcAoMetaItem">
                                            <span class="vcAoMetaLabel">Profile Key</span>
                                            <div class="vcAoMetaValue"><?= vcAoEsc((string) ($vcAoProfile['profile_key'] ?? 'primary')); ?></div>
                                        </div>
                                        <div class="vcAoMetaItem">
                                            <span class="vcAoMetaLabel">Created On</span>
                                            <div class="vcAoMetaValue"><?= vcAoEsc($vcAoProfile['created_at'] !== '' ? vcAoDisplayDateTime($vcAoProfile['created_at']) : 'Not saved yet'); ?></div>
                                        </div>
                                        <div class="vcAoMetaItem">
                                            <span class="vcAoMetaLabel">Updated On</span>
                                            <div class="vcAoMetaValue"><?= vcAoEsc($vcAoProfile['updated_at'] !== '' ? vcAoDisplayDateTime($vcAoProfile['updated_at']) : 'Not saved yet'); ?></div>
                                        </div>
                                        <div class="vcAoMetaItem">
                                            <span class="vcAoMetaLabel">Source</span>
                                            <div class="vcAoMetaValue"><?= !empty($vcAoProfile['exists']) ? 'Database record loaded.' : 'Using current company defaults until the first save.'; ?></div>
                                        </div>
                                    </div>

                                    <div class="mt-4">
                                        <button type="submit" class="btn btn-primary btn-block">
                                            <i class="mdi mdi-content-save-outline mr-1"></i> Save Profile
                                        </button>
                                    </div>
                                </aside>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <?php require_once '../../../vc-includes/vc-f.php'; ?>
        </div>
    </div>
</div>

<?php require_once '../../../vc-includes/vc-fLnk.php'; ?>
</body>

</html>
