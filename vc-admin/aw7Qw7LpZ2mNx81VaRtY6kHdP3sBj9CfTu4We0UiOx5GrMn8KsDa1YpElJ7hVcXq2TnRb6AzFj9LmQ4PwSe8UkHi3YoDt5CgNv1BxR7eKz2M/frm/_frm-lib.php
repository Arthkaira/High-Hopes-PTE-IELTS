<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}
require_once dirname(__DIR__, 3) . '/vc-db/vc-config.php';

function vcFrmPageConfig(string $key): array
{
    $pages = array(
        'ba' => array(
            'key' => 'ba',
            'table' => vc_db_table('ba'),
            'page_title' => 'Enquire Management',
            'page_copy' => 'Review course enquiries, contact info, and full visitor details from the enquiry form.',
        ),
        'cnt' => array(
            'key' => 'cnt',
            'table' => vc_db_table('cnt'),
            'page_title' => 'Contact Us Leads',
            'page_copy' => 'Monitor website contact enquiries and inspect the full form, location, and device information.',
        ),
        'sa' => array(
            'key' => 'sa',
            'table' => vc_db_table('sa'),
            'page_title' => 'SEO Audit Leads',
            'page_copy' => 'Track audit requests and inspect website source, request context, and visitor details.',
        ),
        'nwl' => array(
            'key' => 'nwl',
            'table' => vc_db_table('nwl'),
            'page_title' => 'Newsletter Subscribers',
            'page_copy' => 'Review newsletter signups and verify their origin, device, and request details.',
        ),
        'srv' => array(
            'key' => 'srv',
            'table' => vc_db_table('ctasrv'),
            'page_title' => 'Quick Service Leads',
            'page_copy' => 'Review quick service enquiries with visitor contact details and requested service information.',
        ),
        'lm' => array(
            'key' => 'lm',
            'table' => vc_db_table('lf'),
            'page_title' => 'Loan Management Leads',
            'page_copy' => 'Review loan applications and calculator enquiries with customer loan amount and service details.',
        ),
    );

    if (!isset($pages[$key])) {
        throw new RuntimeException('Invalid lead module requested.', 404);
    }

    return $pages[$key];
}

function vcFrmFetchRows(string $key): array
{
    $page = vcFrmPageConfig($key);
    if ($key === 'srv') {
        $statement = vc_db()->query(
            "SELECT `id`, `post_date`, `full_name`, `number`, `mail`, `message`
             FROM `{$page['table']}`
             ORDER BY `post_date` DESC, `id` DESC"
        );
    } elseif ($key === 'lm') {
        $statement = vc_db()->query(
            "SELECT `id`, `post_date`, `full_name`, `number`, `mail`, `service`, `loan_amount`, `message`
             FROM `{$page['table']}`
             ORDER BY `post_date` DESC, `id` DESC"
        );
    } else {
        $statement = vc_db()->query(
            "SELECT `id`, `fill_date`, `ip_address`, `ip_info`, `form_info`
             FROM `{$page['table']}`
             ORDER BY `fill_date` DESC, `id` DESC"
        );
    }

    $rows = array();
    foreach ($statement->fetchAll() as $row) {
        $rows[] = vcFrmMapListRow($key, $row);
    }

    return $rows;
}

function vcFrmFetchDetail(string $key, int $id): array
{
    $page = vcFrmPageConfig($key);
    if ($key === 'srv') {
        $statement = vc_db()->prepare(
            "SELECT `id`, `post_date`, `full_name`, `number`, `mail`, `message`
             FROM `{$page['table']}`
             WHERE `id` = :id
             LIMIT 1"
        );
    } elseif ($key === 'lm') {
        $statement = vc_db()->prepare(
            "SELECT `id`, `post_date`, `full_name`, `number`, `mail`, `service`, `loan_amount`, `message`
             FROM `{$page['table']}`
             WHERE `id` = :id
             LIMIT 1"
        );
    } else {
        $statement = vc_db()->prepare(
            "SELECT `id`, `fill_date`, `ip_address`, `ip_info`, `form_info`
             FROM `{$page['table']}`
             WHERE `id` = :id
             LIMIT 1"
        );
    }
    $statement->execute(array(':id' => $id));
    $row = $statement->fetch();

    if (!is_array($row)) {
        throw new RuntimeException('Lead not found.', 404);
    }

    return vcFrmMapDetailRow($key, $row);
}

function vcFrmDeleteLead(string $key, int $id): int
{
    $page = vcFrmPageConfig($key);
    $statement = vc_db()->prepare("DELETE FROM `{$page['table']}` WHERE `id` = :id LIMIT 1");
    $statement->execute(array(':id' => $id));

    return (int) $statement->rowCount();
}

function vcFrmDeleteAll(string $key): int
{
    $page = vcFrmPageConfig($key);
    $statement = vc_db()->prepare("DELETE FROM `{$page['table']}`");
    $statement->execute();

    return (int) $statement->rowCount();
}

function vcFrmRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcFrmPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcFrmRespondException(Throwable $exception): void
{
    $status = (int) $exception->getCode();
    if ($status < 400 || $status > 599) {
        $status = 400;
    }

    vc_json_response(
        array(
            'ok' => false,
            'message' => $exception->getMessage(),
        ),
        $status
    );
}

function vcFrmMapListRow(string $key, array $row): array
{
    $formInfo = vcFrmDecodeJson((string) ($row['form_info'] ?? ''));
    $ipInfo = vcFrmDecodeJson((string) ($row['ip_info'] ?? ''));
    $fillDate = ($key === 'srv' || $key === 'lm')
        ? (string) ($row['post_date'] ?? '')
        : (string) ($row['fill_date'] ?? '');
    $dateTimestamp = strtotime($fillDate) ?: 0;
    $base = array(
        'id' => (int) ($row['id'] ?? 0),
        'date_display' => vcFrmDisplayDateShort($fillDate),
        'date_sort' => $dateTimestamp,
        'ip_address' => trim((string) ($row['ip_address'] ?? '')),
        'location_text' => vcFrmLocationText($ipInfo),
    );

    switch ($key) {
        case 'ba':
            $subject = (string) ($formInfo['subject'] ?? '');
            $course = str_replace('Course Enquiry - ', '', $subject);
            $rawMsg = (string) ($formInfo['message'] ?? '');
            $cleanMsg = $rawMsg;
            if (preg_match('/^Selected Course\(s\):\s*.*?\n\n(.*)$/s', $rawMsg, $m)) {
                $cleanMsg = trim($m[1]);
            }
            $fullName = trim((string) ($formInfo['name'] ?? trim(($formInfo['first_name'] ?? '') . ' ' . ($formInfo['last_name'] ?? ''))));
            return $base + array(
                'full_name' => vcFrmText($fullName),
                'phone' => vcFrmText($formInfo['number'] ?? ''),
                'email' => vcFrmText($formInfo['email'] ?? ''),
                'course' => vcFrmText($course !== '' ? $course : ($subject !== '' ? $subject : '-')),
                'service' => vcFrmText($course !== '' ? $course : ($subject !== '' ? $subject : '-')),
                'message' => vcFrmText($cleanMsg !== '' ? $cleanMsg : '-'),
            );

        case 'cnt':
            $fullName = trim((string) ($formInfo['name'] ?? trim(($formInfo['first_name'] ?? '') . ' ' . ($formInfo['last_name'] ?? ''))));
            $subject = (string) ($formInfo['subject'] ?? '');
            $message = vcFrmText($formInfo['message'] ?? '');

            return $base + array(
                'full_name' => vcFrmText($fullName),
                'phone' => vcFrmText($formInfo['number'] ?? $formInfo['mobile_number'] ?? ''),
                'email' => vcFrmText($formInfo['email'] ?? ''),
                'subject' => vcFrmText($subject),
                'service' => vcFrmText($subject),
                'message' => $message,
            );

        case 'sa':
            return $base + array(
                'website_url' => vcFrmText($formInfo['website_url'] ?? ''),
                'source' => vcFrmText($formInfo['audit_source'] ?? ''),
            );

        case 'nwl':
            return $base + array(
                'email' => vcFrmText($formInfo['email'] ?? ''),
                'source' => vcFrmText($formInfo['source'] ?? ''),
            );

        case 'srv':
            $rawMsg = trim((string) ($row['message'] ?? ''));
            $srvName = 'Quick Enquiry';
            $cleanMsg = $rawMsg;

            if (preg_match('/^\[(.*?)\]\s*(.*)$/s', $rawMsg, $m)) {
                $srvName = trim($m[1]);
                $cleanMsg = trim($m[2]);
            }

            return $base + array(
                'full_name' => vcFrmText($row['full_name'] ?? ''),
                'phone' => vcFrmText($row['number'] ?? ''),
                'email' => vcFrmText($row['mail'] ?? ''),
                'service' => vcFrmText($srvName !== '' ? $srvName : 'Quick Enquiry'),
                'message' => vcFrmText($cleanMsg !== '' ? $cleanMsg : '-'),
            );

        case 'lm':
            return $base + array(
                'full_name' => vcFrmText($row['full_name'] ?? ''),
                'phone' => vcFrmText($row['number'] ?? ''),
                'email' => vcFrmText($row['mail'] ?? ''),
                'service' => vcFrmText($row['service'] ?? ''),
                'loan_amount' => vcFrmText($row['loan_amount'] ?? ''),
            );
    }

    return $base;
}

function vcFrmMapDetailRow(string $key, array $row): array
{
    $formInfo = vcFrmDecodeJson((string) ($row['form_info'] ?? ''));
    $ipInfo = vcFrmDecodeJson((string) ($row['ip_info'] ?? ''));
    $location = isset($ipInfo['location']) && is_array($ipInfo['location']) ? $ipInfo['location'] : array();
    $system = isset($ipInfo['system']) && is_array($ipInfo['system']) ? $ipInfo['system'] : array();
    $fillDate = ($key === 'srv' || $key === 'lm')
        ? (string) ($row['post_date'] ?? '')
        : (string) ($row['fill_date'] ?? '');
    $sections = array();

    switch ($key) {
        case 'ba':
            $subject = (string) ($formInfo['subject'] ?? '');
            $course = str_replace('Course Enquiry - ', '', $subject);
            $rawMsg = (string) ($formInfo['message'] ?? '');
            $cleanMsg = $rawMsg;
            if (preg_match('/^Selected Course\(s\):\s*.*?\n\n(.*)$/s', $rawMsg, $m)) {
                $cleanMsg = trim($m[1]);
            }
            $fullName = trim((string) ($formInfo['name'] ?? trim(($formInfo['first_name'] ?? '') . ' ' . ($formInfo['last_name'] ?? ''))));
            $detailFields = array(
                'Submitted On' => vcFrmDisplayDateLong($fillDate),
                'Full Name' => $fullName,
                'Phone / WhatsApp' => (string) ($formInfo['number'] ?? ''),
                'Email' => (string) ($formInfo['email'] ?? ''),
                'Course' => $course !== '' ? $course : $subject,
                'Message' => $cleanMsg !== '' ? $cleanMsg : (string) ($formInfo['message'] ?? ''),
            );
            if (!empty($formInfo['appointment_date'])) {
                $detailFields['Meeting Date'] = vcFrmDisplayDateField((string) $formInfo['appointment_date']);
            }
            if (!empty($formInfo['website'])) {
                $detailFields['Website'] = (string) $formInfo['website'];
            }
            $sections[] = vcFrmSection(
                'Form Details',
                $detailFields,
                array('Message')
            );
            $title = vcFrmText($fullName);
            break;

        case 'cnt':
            $fullName = trim((string) ($formInfo['name'] ?? trim(($formInfo['first_name'] ?? '') . ' ' . ($formInfo['last_name'] ?? ''))));
            $subject = (string) ($formInfo['subject'] ?? '');

            $sections[] = vcFrmSection(
                'Form Details',
                array(
                    'Submitted On' => vcFrmDisplayDateLong($fillDate),
                    'Full Name' => $fullName,
                    'Phone / WhatsApp' => (string) ($formInfo['number'] ?? ''),
                    'Email' => (string) ($formInfo['email'] ?? ''),
                    'Subject' => $subject,
                    'Message' => (string) ($formInfo['message'] ?? ''),
                ),
                array('Message')
            );

            $title = vcFrmText($fullName);
            break;

        case 'sa':
            $sections[] = vcFrmSection(
                'Form Details',
                array(
                    'Submitted On' => vcFrmDisplayDateLong($fillDate),
                    'Website URL' => (string) ($formInfo['website_url'] ?? ''),
                    'Source' => (string) ($formInfo['audit_source'] ?? ''),
                )
            );
            $title = vcFrmText($formInfo['website_url'] ?? '');
            break;

        case 'nwl':
            $sections[] = vcFrmSection(
                'Form Details',
                array(
                    'Submitted On' => vcFrmDisplayDateLong($fillDate),
                    'Email' => (string) ($formInfo['email'] ?? ''),
                    'Source' => (string) ($formInfo['source'] ?? ''),
                )
            );
            $title = vcFrmText($formInfo['email'] ?? '');
            break;

        case 'srv':
            $rawMsg = trim((string) ($row['message'] ?? ''));
            $srvName = 'Quick Enquiry';
            $cleanMsg = $rawMsg;

            if (preg_match('/^\[(.*?)\]\s*(.*)$/s', $rawMsg, $m)) {
                $srvName = trim($m[1]);
                $cleanMsg = trim($m[2]);
            }

            $sections[] = vcFrmSection(
                'Form Details',
                array(
                    'Submitted On' => vcFrmDisplayDateLong($fillDate),
                    'Full Name' => (string) ($row['full_name'] ?? ''),
                    'Phone / WhatsApp' => (string) ($row['number'] ?? ''),
                    'Email' => (string) ($row['mail'] ?? ''),
                    'Service' => $srvName !== '' ? $srvName : 'Quick Enquiry',
                    'Message' => $cleanMsg !== '' ? $cleanMsg : '-',
                ),
                array('Message')
            );
            $title = vcFrmText($row['full_name'] ?? '');
            if ($title === '-') {
                $title = vcFrmText($row['mail'] ?? '');
            }
            break;

        case 'lm':
            $sections[] = vcFrmSection(
                'Form Details',
                array(
                    'Submitted On' => vcFrmDisplayDateLong($fillDate),
                    'Full Name' => (string) ($row['full_name'] ?? ''),
                    'Phone / WhatsApp' => (string) ($row['number'] ?? ''),
                    'Email' => (string) ($row['mail'] ?? ''),
                    'Service' => (string) ($row['service'] ?? ''),
                    'Loan Amount' => (string) ($row['loan_amount'] ?? ''),
                )
            );
            $title = vcFrmText($row['full_name'] ?? '');
            if ($title === '-') {
                $title = vcFrmText($row['mail'] ?? '');
            }
            break;

        default:
            $title = 'Lead Details';
    }

    if ($key !== 'srv' && $key !== 'lm') {
        $sections[] = vcFrmSection(
            'Location & Network',
            array(
                'City' => (string) ($location['city'] ?? ''),
                'Region' => (string) ($location['region'] ?? ''),
                'Country' => (string) ($location['country'] ?? ''),
                'Country Code' => (string) ($location['country_code'] ?? ''),
                'Postal Code' => (string) ($location['postal'] ?? ''),
                'Timezone' => (string) ($location['timezone'] ?? ''),
                'ISP' => (string) ($location['isp'] ?? ''),
            )
        );

        $sections[] = vcFrmSection(
            'System Details',
            array(
                'Browser' => (string) ($system['browser'] ?? ''),
                'Operating System' => (string) ($system['operating_system'] ?? ''),
                'Device Type' => (string) ($system['device_type'] ?? ''),
            )
        );
    }

    return array(
        'id' => (int) ($row['id'] ?? 0),
        'title' => $title === '-' ? 'Lead Details' : $title,
        'subtitle' => vcFrmDisplayDateLong($fillDate),
        'sections' => $sections,
    );
}

function vcFrmSection(string $title, array $fields, array $fullWidthLabels = array()): array
{
    $items = array();

    foreach ($fields as $label => $value) {
        $items[] = array(
            'label' => $label,
            'value' => vcFrmText($value),
            'full' => in_array($label, $fullWidthLabels, true),
        );
    }

    return array(
        'title' => $title,
        'items' => $items,
    );
}

function vcFrmDecodeJson(string $value): array
{
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : array();
}

function vcFrmLocationText(array $ipInfo): string
{
    $location = isset($ipInfo['location']) && is_array($ipInfo['location']) ? $ipInfo['location'] : array();
    $parts = array_filter(
        array(
            trim((string) ($location['city'] ?? '')),
            trim((string) ($location['region'] ?? '')),
            trim((string) ($location['country'] ?? '')),
        ),
        static fn($item): bool => $item !== ''
    );

    return $parts === array() ? '-' : implode(', ', $parts);
}

function vcFrmDisplayDateShort(string $value): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? '-' : date('d M Y', $timestamp);
}

function vcFrmDisplayDateLong(string $value): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? '-' : date('d M Y, h:i A', $timestamp);
}

function vcFrmDisplayDateField(string $value): string
{
    $timestamp = strtotime($value);
    return $timestamp === false ? vcFrmText($value) : date('d M Y', $timestamp);
}

function vcFrmExcerpt(string $value, int $limit): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    if ($value === '') {
        return '-';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($value) > $limit ? mb_substr($value, 0, $limit - 3) . '...' : $value;
    }

    return strlen($value) > $limit ? substr($value, 0, $limit - 3) . '...' : $value;
}

function vcFrmText($value): string
{
    $value = trim((string) $value);
    return $value === '' ? '-' : $value;
}
