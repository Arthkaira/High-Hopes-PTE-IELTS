<?php
declare(strict_types=1);

defined('VC_SECURE') or die('Direct access not permitted.');

function vc_admin_root_path(): string
{
    return dirname(__DIR__);
}

function vc_project_root_path(): string
{
    return dirname(__DIR__, 2);
}

function vc_admin_app_slug(): string
{
    static $slug = null;

    if ($slug !== null) {
        return $slug;
    }

    $adminRoot = vc_admin_root_path();
    $defaultSlug = 'aw7Qw7LpZ2mNx81VaRtY6kHdP3sBj9CfTu4We0UiOx5GrMn8KsDa1YpElJ7hVcXq2TnRb6AzFj9LmQ4PwSe8UkHi3YoDt5CgNv1BxR7eKz2M';

    if (is_dir($adminRoot . DIRECTORY_SEPARATOR . $defaultSlug)) {
        $slug = $defaultSlug;
        return $slug;
    }

    foreach (new DirectoryIterator($adminRoot) as $item) {
        if (!$item->isDir() || $item->isDot()) {
            continue;
        }

        $candidate = $item->getPathname() . DIRECTORY_SEPARATOR . 'dsh.php';
        if (is_file($candidate)) {
            $slug = $item->getFilename();
            return $slug;
        }
    }

    $slug = $defaultSlug;
    return $slug;
}

function vc_admin_app_path(): string
{
    return vc_admin_root_path() . DIRECTORY_SEPARATOR . vc_admin_app_slug();
}

function vc_admin_base_url(): string
{
    return '/vc-admin';
}

function vc_admin_login_url(): string
{
    return vc_admin_base_url() . '/';
}

function vc_admin_app_url(): string
{
    return vc_admin_base_url() . '/' . vc_admin_app_slug();
}

function vc_admin_route_url(string $path = ''): string
{
    $path = trim($path, '/');

    if ($path === '') {
        return vc_admin_app_url();
    }

    return vc_admin_app_url() . '/' . $path;
}

function vc_admin_dashboard_url(): string
{
    return vc_admin_route_url('dsh');
}

function vc_admin_logout_url(): string
{
    return vc_admin_base_url() . '/logout';
}

function vc_admin_is_login_path(?string $path): bool
{
    $path = rtrim(trim((string) parse_url((string) $path, PHP_URL_PATH)), '/');
    $base = rtrim(vc_admin_base_url(), '/');

    return in_array(
        $path,
        array(
            $base,
            $base . '/index.php',
            $base . '/index_old.php',
        ),
        true
    );
}

function vc_admin_filter_redirect_url(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }

    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return '';
    }

    if (vc_admin_is_login_path($path)) {
        return '';
    }

    if (strpos($path, vc_admin_base_url() . '/') !== 0 && rtrim($path, '/') !== rtrim(vc_admin_base_url(), '/')) {
        return '';
    }

    return $url;
}

function vc_admin_profile_picture_dir(): string
{
    return vc_project_root_path() . DIRECTORY_SEPARATOR . 'vc-content' . DIRECTORY_SEPARATOR . 'profile_pictures';
}

function vc_admin_profile_picture_base_url(): string
{
    return '/vc-content/profile_pictures';
}

function vc_admin_permission_catalog(): array
{
    static $catalog = null;

    if ($catalog !== null) {
        return $catalog;
    }

    $catalog = array(
        'dashboard' => array(
            'label' => 'Dashboard',
            'section' => 'Core',
            'assignable' => true,
            'routes' => array('dsh'),
        ),
        'analytics' => array(
            'label' => 'Analytics',
            'section' => 'Core',
            'assignable' => true,
            'routes' => array('aly/aaly', 'aly/aaly-data', 'aly/aaly-live', 'aly/aaly-live-data'),
        ),
        'forms_book_appointment' => array(
            'label' => 'Enquire Management',
            'section' => 'Forms Manager',
            'assignable' => true,
            'routes' => array('frm/ba', 'frm/ba-d', 'frm/ba-f', 'frm/ba-v'),
        ),
        'forms_quick_service' => array(
            'label' => 'Quick Service',
            'section' => 'Forms Manager',
            'assignable' => true,
            'routes' => array('frm/srv', 'frm/srv-d', 'frm/srv-f', 'frm/srv-v'),
        ),
        'forms_loan_management' => array(
            'label' => 'Loan Management',
            'section' => 'Forms Manager',
            'assignable' => true,
            'routes' => array('frm/lm', 'frm/lm-d', 'frm/lm-f', 'frm/lm-v'),
        ),
        'forms_contact_us' => array(
            'label' => 'Contact Us',
            'section' => 'Forms Manager',
            'assignable' => true,
            'routes' => array('frm/cnt', 'frm/cnt-d', 'frm/cnt-f', 'frm/cnt-v'),
        ),
        // 'lenders_manager' => array(
        //     'label' => 'Lender Manager',
        //     'section' => 'Lender Manager',
        //     'assignable' => true,
        //     'routes' => array('lnd/alnd', 'lnd/alnd-f', 'lnd/alnd-v', 'lnd/alnd-d'),
        // ),
        // 'forms_seo_audit' => array(
        //     'label' => 'SEO Audit',
        //     'section' => 'Forms Manager',
        //     'assignable' => true,
        //     'routes' => array('frm/sa', 'frm/sa-d', 'frm/sa-f', 'frm/sa-v'),
        // ),
        // 'forms_job_applications' => array(
        //     'label' => 'Job Applications',
        //     'section' => 'Forms Manager',
        //     'assignable' => true,
        //     'routes' => array('frm/ja'),
        // ),
        // 'forms_newsletter' => array(
        //     'label' => 'Newsletter',
        //     'section' => 'Forms Manager',
        //     'assignable' => true,
        //     'routes' => array('frm/nwl', 'frm/nwl-d', 'frm/nwl-f', 'frm/nwl-v'),
        // ),
        // 'forms_human_chat_bot' => array(
        //     'label' => 'Human Chat Bot',
        //     'section' => 'Forms Manager',
        //     'assignable' => true,
        //     'routes' => array('hcb/ahcb', 'hcb/ahcb-data', 'hcb/ahcb-thread', 'hcb/ahcb-send', 'hcb/ahcb-notify'),
        // ),
        'media_web_gallery' => array(
            'label' => 'Web Gallery',
            'section' => 'Media Manager',
            'assignable' => true,
            'routes' => array('mm/wg'),
        ),
        'media_file_manager' => array(
            'label' => 'File Manager',
            'section' => 'Media Manager',
            'assignable' => true,
            'routes' => array('mm/fm'),
        ),
        'inline_pages' => array(
            'label' => 'Pages',
            'section' => 'In-Line Editor',
            'assignable' => true,
            'routes' => array('ila/pgs'),
        ),
        'seo_snippets' => array(
            'label' => 'Snippets',
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/snp/asnip'),
        ),
        'seo_metas' => array(
            'label' => "Meta's",
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/mts/amts'),
        ),
        'seo_schema' => array(
            'label' => 'Schema',
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/scma/ascma'),
        ),
        'seo_robots' => array(
            'label' => 'Robots.txt',
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/rbt/arbt'),
        ),
        'seo_sitemap' => array(
            'label' => 'Sitemap.xml',
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/sm/asm'),
        ),
        'seo_llms' => array(
            'label' => 'llms.txt',
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/llm/llms'),
        ),
        'seo_llms_full' => array(
            'label' => 'llms-full.txt',
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/llm/llms-full'),
        ),
        'seo_llms_main' => array(
            'label' => 'llms-main.txt',
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/llm/llms-main'),
        ),
        'seo_images' => array(
            'label' => 'SEO Images',
            'section' => 'SEO Manager',
            'assignable' => true,
            'routes' => array('seo/sim/asim'),
        ),
        'blog_upload' => array(
            'label' => 'Upload Blog',
            'section' => 'Blogs Manager',
            'assignable' => true,
            'routes' => array('blg/ublg'),
        ),
        'blog_manage' => array(
            'label' => 'Manage Blogs',
            'section' => 'Blogs Manager',
            'assignable' => true,
            'routes' => array('blg/ablg'),
        ),
        // 'case_studies_manage' => array(
        //     'label' => 'Manage Case Studies',
        //     'section' => 'Case Studies Manager',
        //     'assignable' => true,
        //     'routes' => array('cs/acs'),
        // ),
        // 'job_post' => array(
        //     'label' => 'Post Job',
        //     'section' => 'Job Manager',
        //     'assignable' => true,
        //     'routes' => array('jm/pjm'),
        // ),
        // 'job_manage' => array(
        //     'label' => 'Manage Jobs',
        //     'section' => 'Job Manager',
        //     'assignable' => true,
        //     'routes' => array('jm/mjm', 'jm/ccjm'),
        // ),
        'tool_page_mapper' => array(
            'label' => 'Page Mapper',
            'section' => 'Tool & Settings',
            'assignable' => true,
            'routes' => array('tas/mpr/ampr'),
        ),
        'tool_organization' => array(
            'label' => 'Organization',
            'section' => 'Tool & Settings',
            'assignable' => true,
            'routes' => array('tas/org/aorg'),
        ),
        // 'product_htmailer' => array(
        //     'label' => 'HTMailer',
        //     'section' => 'AI Powered Products',
        //     'assignable' => true,
        //     'routes' => array(),
        // ),
        // 'product_lms' => array(
        //     'label' => 'LMS',
        //     'section' => 'AI Powered Products',
        //     'assignable' => true,
        //     'routes' => array(),
        // ),
        // 'product_rms' => array(
        //     'label' => 'RMS',
        //     'section' => 'AI Powered Products',
        //     'assignable' => true,
        //     'routes' => array(),
        // ),
        // 'product_ai_bot' => array(
        //     'label' => 'Ai Bot',
        //     'section' => 'AI Powered Products',
        //     'assignable' => true,
        //     'routes' => array(),
        // ),
        'users_manage' => array(
            'label' => 'User Manager',
            'section' => 'Authentication',
            'assignable' => true,
            'routes' => array('usr/ausr', 'usr/cusr'),
        ),
        'developer_tools' => array(
            'label' => 'Developer Tools',
            'section' => 'Developer',
            'assignable' => false,
            'routes' => array('dt/ce/ace', 'dt/far/afar', 'dt/bu/abu', 'sample-page'),
        ),
    );

    return $catalog;
}

function vc_admin_assignable_permissions(): array
{
    $grouped = array();
    foreach (vc_admin_permission_catalog() as $key => $permission) {
        if (empty($permission['assignable'])) {
            continue;
        }

        $section = (string) $permission['section'];
        if (!isset($grouped[$section])) {
            $grouped[$section] = array();
        }

        $grouped[$section][$key] = $permission;
    }

    return $grouped;
}

function vc_admin_sidebar_definition(): array
{
    return array(
        array(
            'kind' => 'items',
            'items' => array(
                array(
                    'type' => 'link',
                    'label' => 'Dashboard',
                    'icon' => 'typcn typcn-device-desktop menu-icon',
                    'url' => vc_admin_route_url('dsh'),
                    'permission' => 'dashboard',
                    'badge' => array('class' => 'badge badge-danger', 'label' => 'Ai'),
                ),
                array(
                    'type' => 'link',
                    'label' => 'Analytics',
                    'icon' => 'typcn typcn-chart-pie-outline menu-icon',
                    'url' => vc_admin_route_url('aly/aaly'),
                    'permission' => 'analytics',
                    'badge' => array('class' => 'badge badge-primary', 'label' => 'Ai'),
                ),
                array(
                    'type' => 'group',
                    'label' => 'Forms Manager',
                    'icon' => 'typcn typcn-clipboard menu-icon',
                    'id' => 'vcSbFormsManager',
                    'children' => array(
                        array('label' => 'Enquire Management', 'url' => vc_admin_route_url('frm/ba'), 'permission' => 'forms_book_appointment'),
                        array('label' => 'Quick Service', 'url' => vc_admin_route_url('frm/srv'), 'permission' => 'forms_quick_service'),
                        array('label' => 'Loan Management', 'url' => vc_admin_route_url('frm/lm'), 'permission' => 'forms_loan_management'),
                        array('label' => 'Contact Us', 'url' => vc_admin_route_url('frm/cnt'), 'permission' => 'forms_contact_us'),
                        // array('label' => 'SEO Audit', 'url' => vc_admin_route_url('frm/sa'), 'permission' => 'forms_seo_audit'),
                        // array('label' => 'Job Applications', 'url' => vc_admin_route_url('frm/ja'), 'permission' => 'forms_job_applications'),
                        // array('label' => 'Newsletter', 'url' => vc_admin_route_url('frm/nwl'), 'permission' => 'forms_newsletter'),
                    ),
                ),
                // array(
                //     'type' => 'group',
                //     'label' => 'Lender Manager',
                //     'icon' => 'typcn typcn-group-outline menu-icon',
                //     'id' => 'vcSbLenderManager',
                //     'children' => array(
                //         array('label' => 'Add Lender', 'url' => vc_admin_route_url('lnd/alnd'), 'permission' => 'lenders_manager'),
                //         // array('label' => 'Manage Lenders', 'url' => vc_admin_route_url('lnd/alnd#manage-lenders'), 'permission' => 'lenders_manager'),
                //     ),
                // ),
                // array(
                //     'type' => 'group',
                //     'label' => 'Human Chat Bot',
                //     'icon' => 'mdi mdi-headset menu-icon',
                //     'id' => 'vcSbHumanChatBot',
                //     'children' => array(
                //         array('label' => 'Manage Chat', 'url' => vc_admin_route_url('hcb/ahcb'), 'permission' => 'forms_human_chat_bot'),
                //     ),
                // ),
                array(
                    'type' => 'group',
                    'label' => 'Media Manager',
                    'icon' => 'typcn typcn-image menu-icon',
                    'id' => 'vcSbMediaManager',
                    'children' => array(
                        array('label' => 'Web Gallery', 'url' => vc_admin_route_url('mm/wg'), 'permission' => 'media_web_gallery'),
                        array('label' => 'File Manager', 'url' => vc_admin_route_url('mm/fm'), 'permission' => 'media_file_manager'),
                    ),
                ),
                array(
                    'type' => 'group',
                    'label' => 'In-Line Editor',
                    'icon' => 'typcn typcn-edit menu-icon',
                    'id' => 'vcSbInlineEditor',
                    'children' => array(
                        array('label' => 'Pages', 'url' => vc_admin_route_url('ila/pgs'), 'permission' => 'inline_pages'),
                    ),
                ),
                array(
                    'type' => 'group',
                    'label' => 'SEO Manager',
                    'icon' => 'typcn typcn-zoom-outline menu-icon',
                    'id' => 'vcSbSeoManager',
                    'children' => array(
                        array('label' => 'Snippets', 'url' => vc_admin_route_url('seo/snp/asnip'), 'permission' => 'seo_snippets'),
                        array('label' => "Meta's", 'url' => vc_admin_route_url('seo/mts/amts'), 'permission' => 'seo_metas'),
                        array('label' => 'Schema', 'url' => vc_admin_route_url('seo/scma/ascma'), 'permission' => 'seo_schema'),
                        array('label' => 'Robots.txt', 'url' => vc_admin_route_url('seo/rbt/arbt'), 'permission' => 'seo_robots'),
                        array('label' => 'Sitemap.xml', 'url' => vc_admin_route_url('seo/sm/asm'), 'permission' => 'seo_sitemap'),
                        array('label' => 'llms.txt', 'url' => vc_admin_route_url('seo/llm/llms'), 'permission' => 'seo_llms'),
                        array('label' => 'llms-full.txt', 'url' => vc_admin_route_url('seo/llm/llms-full'), 'permission' => 'seo_llms_full'),
                        array('label' => 'llms-main.txt', 'url' => vc_admin_route_url('seo/llm/llms-main'), 'permission' => 'seo_llms_main'),
                        array('label' => 'SEO Images', 'url' => vc_admin_route_url('seo/sim/asim'), 'permission' => 'seo_images'),
                    ),
                ),
                array(
                    'type' => 'group',
                    'label' => 'Blogs Manager',
                    'icon' => 'typcn typcn-news menu-icon',
                    'id' => 'vcSbBlogsManager',
                    'children' => array(
                        array('label' => 'Upload Blog', 'url' => vc_admin_route_url('blg/ublg'), 'permission' => 'blog_upload'),
                        array('label' => 'Manage Blogs', 'url' => vc_admin_route_url('blg/ablg'), 'permission' => 'blog_manage'),
                    ),
                ),
                // array(
                //     'type' => 'group',
                //     'label' => 'Case Studies',
                //     'icon' => 'typcn typcn-document-text menu-icon',
                //     'id' => 'vcSbCaseStudiesManager',
                //     'children' => array(
                //         array('label' => 'Manage', 'url' => vc_admin_route_url('cs/acs'), 'permission' => 'case_studies_manage'),
                //     ),
                // ),
                // array(
                //     'type' => 'group',
                //     'label' => 'Job Manager',
                //     'icon' => 'typcn typcn-briefcase menu-icon',
                //     'id' => 'vcSbJobManager',
                //     'children' => array(
                //         array('label' => 'Post Job', 'url' => vc_admin_route_url('jm/pjm'), 'permission' => 'job_post'),
                //         array('label' => 'Manage Jobs', 'url' => vc_admin_route_url('jm/mjm'), 'permission' => 'job_manage'),
                //     ),
                // ),
                array(
                    'type' => 'group',
                    'label' => 'Tool & Settings',
                    'icon' => 'typcn typcn-cog-outline menu-icon',
                    'id' => 'vcSbToolsSettings',
                    'children' => array(
                        array('label' => 'Page Mapper', 'url' => vc_admin_route_url('tas/mpr/ampr'), 'permission' => 'tool_page_mapper'),
                        array('label' => 'Organization', 'url' => vc_admin_route_url('tas/org/aorg'), 'permission' => 'tool_organization'),
                    ),
                ),
                array(
                    'type' => 'group',
                    'label' => 'Developer Tools',
                    'icon' => 'typcn typcn-code-outline menu-icon',
                    'id' => 'vcSbDeveloperTools',
                    'developer_only' => true,
                    'children' => array(
                        array('label' => 'Code Editor', 'url' => vc_admin_route_url('dt/ce/ace'), 'permission' => 'developer_tools'),
                        array('label' => 'Find & Replace', 'url' => vc_admin_route_url('dt/far/afar'), 'permission' => 'developer_tools'),
                        array('label' => 'Web Backup', 'url' => vc_admin_route_url('dt/bu/abu'), 'permission' => 'developer_tools'),
                    ),
                ),
            ),
        ),
        // array('kind' => 'divider'),
        // array('kind' => 'heading', 'label' => 'AI POWRED PRODUCTS'),
        // array(
        //     'kind' => 'items',
        //     'items' => array(
        //         array(
        //             'type' => 'link',
        //             'label' => 'HTMailer',
        //             'icon' => 'typcn typcn-mail menu-icon',
        //             'url' => vc_admin_route_url('pdt'),
        //             'permission' => 'product_htmailer',
        //             'badge' => array('class' => 'badge badge-info', 'label' => 'Ai + HTML'),
        //         ),
        //         array(
        //             'type' => 'link',
        //             'label' => 'LMS',
        //             'icon' => 'typcn typcn-contacts menu-icon',
        //             'url' => vc_admin_route_url('pdt'),
        //             'permission' => 'product_lms',
        //             'badge' => array('class' => 'badge badge-warning', 'label' => 'Premium Ai'),
        //         ),
        //         array(
        //             'type' => 'link',
        //             'label' => 'RMS',
        //             'icon' => 'typcn typcn-star-outline menu-icon',
        //             'url' => vc_admin_route_url('pdt'),
        //             'permission' => 'product_rms',
        //             'badge' => array('class' => 'badge badge-success', 'label' => 'Premium Ai'),
        //         ),
        //         array(
        //             'type' => 'link',
        //             'label' => 'Ai Bot',
        //             'icon' => 'mdi mdi-robot-outline menu-icon',
        //             'url' => vc_admin_route_url('pdt'),
        //             'permission' => 'product_ai_bot',
        //             'badge' => array('class' => 'badge badge-primary', 'label' => 'Premium Ai'),
        //         ),
        //     ),
        // ),
        array('kind' => 'divider'),
        array('kind' => 'heading', 'label' => 'AUTHENTICATION'),
        array(
            'kind' => 'items',
            'items' => array(
                array(
                    'type' => 'link',
                    'label' => 'User Manager',
                    'icon' => 'mdi mdi-account-group-outline menu-icon',
                    'url' => vc_admin_route_url('usr/ausr'),
                    'permission' => 'users_manage',
                ),
            ),
        ),
    );
}

function vc_admin_route_permission_map(): array
{
    static $map = null;

    if ($map !== null) {
        return $map;
    }

    $map = array();

    foreach (vc_admin_permission_catalog() as $key => $permission) {
        foreach ($permission['routes'] as $route) {
            $map[(string) $route] = $key;
        }
    }

    $map['pdt'] = array('product_htmailer', 'product_lms', 'product_rms', 'product_ai_bot');
    $map['pdt/index'] = array('product_htmailer', 'product_lms', 'product_rms', 'product_ai_bot');

    return $map;
}

function vc_admin_normalize_route_path(string $path): string
{
    $path = trim((string) parse_url($path, PHP_URL_PATH), '/');
    $path = preg_replace('/\.php$/i', '', $path) ?? $path;

    $basePrefix = trim(vc_admin_base_url(), '/');
    if ($basePrefix !== '' && strpos($path, $basePrefix . '/') === 0) {
        $path = substr($path, strlen($basePrefix) + 1);
    }

    $appSlug = vc_admin_app_slug();
    if (strpos($path, $appSlug . '/') === 0) {
        $path = substr($path, strlen($appSlug) + 1);
    } elseif ($path === $appSlug) {
        $path = '';
    }

    return trim($path, '/');
}

function vc_admin_current_route_path(): string
{
    return vc_admin_normalize_route_path((string) ($_SERVER['REQUEST_URI'] ?? ''));
}

function vc_admin_match_route_permissions(string $route): ?array
{
    $route = vc_admin_normalize_route_path($route);
    $map = vc_admin_route_permission_map();
    $bestMatch = null;
    $bestLength = -1;

    foreach ($map as $candidate => $permissionKeys) {
        $candidate = trim((string) $candidate, '/');
        if ($candidate === '') {
            continue;
        }

        if ($route !== $candidate && strpos($route, $candidate . '/') !== 0) {
            continue;
        }

        $candidateLength = strlen($candidate);
        if ($candidateLength <= $bestLength) {
            continue;
        }

        $bestMatch = is_array($permissionKeys) ? array_values($permissionKeys) : array((string) $permissionKeys);
        $bestLength = $candidateLength;
    }

    return $bestMatch;
}
