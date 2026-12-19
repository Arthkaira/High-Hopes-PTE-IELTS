<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcBlgProjectRoot = realpath(__DIR__ . '/../../');
if ($vcBlgProjectRoot === false) {
    http_response_code(500);
    exit('Blog root could not be resolved.');
}

require_once $vcBlgProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

$vcBlgCompanyBootstrap = $vcBlgProjectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'cmpy' . DIRECTORY_SEPARATOR . 'vc-cmpyDtl.php';
if (is_file($vcBlgCompanyBootstrap)) {
    require_once $vcBlgCompanyBootstrap;
}

function vcBlgSiteUrl(): string
{
    return rtrim((string) SITE_URL, '/');
}

function vcBlgSiteName(): string
{
    $siteName = function_exists('vc_cmpy_get') ? trim((string) vc_cmpy_get('brand.site_name', '')) : '';
    if ($siteName !== '') {
        return $siteName;
    }

    $organizationName = function_exists('vc_cmpy_get') ? trim((string) vc_cmpy_get('company.name', '')) : '';
    if ($organizationName !== '') {
        return $organizationName;
    }

    return 'Arthkaira';
}

function vcBlgPublicSiteUrl(): string
{
    $website = function_exists('vc_cmpy_get') ? trim((string) vc_cmpy_get('brand.website', '')) : '';
    if ($website !== '' && preg_match('~^https?://~i', $website)) {
        return rtrim($website, '/');
    }

    return vcBlgSiteUrl();
}

function vcBlgDefaultDescription(): string
{
    $description = function_exists('vc_cmpy_get') ? trim((string) vc_cmpy_get('company.short_description', '')) : '';
    if ($description !== '') {
        return $description;
    }

    $tagline = function_exists('vc_cmpy_get') ? trim((string) vc_cmpy_get('company.tagline', '')) : '';
    if ($tagline !== '') {
        return $tagline;
    }

    return 'Read the latest insights, ideas, and updates from ' . vcBlgSiteName() . '.';
}

function vcBlgDefaultOgImage(): string
{
    $coverImage = function_exists('vc_cmpy_get') ? trim((string) vc_cmpy_get('brand.og_default_image', '')) : '';

    return vcBlgNormalizePublicUrl($coverImage, true);
}

function vcBlgBlogTable(): string
{
    return vc_db_table('blg');
}

function vcBlgDbTableExists(): bool
{
    static $exists = null;

    if ($exists !== null) {
        return $exists;
    }

    $table = vcBlgBlogTable();

    try {
        $exists = vc_db()->query('SHOW TABLES LIKE ' . vc_db()->quote($table))->fetchColumn() !== false;
    } catch (Throwable $exception) {
        $exists = false;
    }

    return $exists;
}

function vcBlgEsc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function vcBlgNormalizePath(string $value): string
{
    $value = trim(str_replace('\\', '/', $value));
    if ($value === '') {
        return '/';
    }

    if ($value[0] !== '/') {
        $value = '/' . $value;
    }

    $value = preg_replace('~/+~', '/', $value) ?? $value;

    return $value === '/' ? $value : rtrim($value, '/');
}

function vcBlgRequestPath(): string
{
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/blog/');
    $path = parse_url($requestUri, PHP_URL_PATH);

    return vcBlgNormalizePath(is_string($path) ? $path : '/blog/');
}

function vcBlgRequestSlug(): string
{
    $slug = trim(rawurldecode((string) ($_GET['slug'] ?? '')));

    if ($slug === '') {
        $path = vcBlgRequestPath();
        if (strpos($path, '/blog/') === 0) {
            $slug = substr($path, 6);
        }
    }

    $slug = trim(str_replace('\\', '/', $slug), '/');
    if ($slug === '' || strtolower($slug) === 'index' || strtolower($slug) === 'index.php') {
        return '';
    }

    if (strpos($slug, '/') !== false) {
        $parts = array_values(array_filter(explode('/', $slug), 'strlen'));
        $slug = $parts === array() ? '' : (string) end($parts);
    }

    return strtolower($slug);
}

function vcBlgPublicBlogPath(string $slug): string
{
    return '/blog/' . rawurlencode(trim($slug));
}

function vcBlgPublicBlogUrl(string $slug): string
{
    return vcBlgPublicSiteUrl() . vcBlgPublicBlogPath($slug);
}

function vcBlgNormalizePublicUrl(string $value, bool $preferPublicHostForLocal): string
{
    $value = trim(str_replace(array("\r", "\n"), '', $value));
    if ($value === '') {
        return '';
    }

    if (strpos($value, '/') === 0 && !preg_match('~^https?://~i', $value)) {
        return vcBlgPublicSiteUrl() . vcBlgNormalizePath($value);
    }

    if (preg_match('~^(assets|img)/~i', $value)) {
        return vcBlgPublicSiteUrl() . '/' . ltrim($value, '/');
    }

    $parts = parse_url($value);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return $value;
    }

    $path = isset($parts['path']) ? vcBlgNormalizePath((string) $parts['path']) : '/';
    $host = strtolower((string) $parts['host']);
    if (
        $preferPublicHostForLocal
        || strpos($host, 'echoes') !== false
        || ($path === '/blog' || strpos($path, '/blog/') === 0 || strpos($path, '/assets/') === 0)
    ) {
        $rebuilt = vcBlgPublicSiteUrl() . $path;
        if (!empty($parts['query'])) {
            $rebuilt .= '?' . (string) $parts['query'];
        }

        return $rebuilt;
    }

    return $value;
}

function vcBlgStripText(string $html): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

    return trim($text);
}

function vcBlgExcerpt(string $text, int $length): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text, 'UTF-8') <= $length) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, max(0, $length - 3), 'UTF-8')) . '...';
    }

    if (strlen($text) <= $length) {
        return $text;
    }

    return rtrim(substr($text, 0, max(0, $length - 3))) . '...';
}

function vcBlgFormatDate(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    try {
        $date = new DateTimeImmutable(str_replace('T', ' ', $value));
    } catch (Throwable $exception) {
        return '';
    }

    return $date->format('d M Y');
}

function vcBlgIso8601(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    try {
        $date = new DateTimeImmutable(str_replace('T', ' ', $value));
    } catch (Throwable $exception) {
        return '';
    }

    return $date->format(DATE_ATOM);
}

function vcBlgDisplayTag(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    return ucwords($value);
}

function vcBlgParseTags(string $value): array
{
    $parts = preg_split('/[\n,]+/', strtolower($value)) ?: array();
    $tags = array();

    foreach ($parts as $part) {
        $tag = trim(preg_replace('/\s+/', ' ', $part) ?? $part);
        if ($tag === '' || in_array($tag, $tags, true)) {
            continue;
        }

        $tags[] = $tag;
    }

    return $tags;
}

function vcBlgNormalizeFaqItems($items): array
{
    if (!is_array($items)) {
        return array();
    }

    $normalized = array();

    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $question = trim((string) ($item['question'] ?? ''));
        $answer = trim((string) ($item['answer'] ?? ''));

        if ($question === '' || $answer === '') {
            continue;
        }

        $normalized[] = array(
            'question' => $question,
            'answer' => $answer,
        );
    }

    return $normalized;
}

function vcBlgDecodeFaqJson(string $value): array
{
    $decoded = json_decode(trim($value), true);

    return vcBlgNormalizeFaqItems(is_array($decoded) ? $decoded : array());
}

function vcBlgStripManagedFaqHtml(string $html): string
{
    $startMarker = '<!-- VC_UBLG_FAQ_START -->';
    $endMarker = '<!-- VC_UBLG_FAQ_END -->';

    if (strpos($html, $startMarker) === false || strpos($html, $endMarker) === false) {
        return trim($html);
    }

    $pattern = '/' . preg_quote($startMarker, '/') . '.*?' . preg_quote($endMarker, '/') . '/s';

    return trim((string) (preg_replace($pattern, '', $html) ?? $html));
}

function vcBlgExtractFirstImageUrl(string $html): string
{
    if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $matches) !== 1) {
        return '';
    }

    return vcBlgNormalizePublicUrl((string) ($matches[1] ?? ''), true);
}

function vcBlgSyncScheduledPosts(): void
{
    if (!vcBlgDbTableExists()) {
        return;
    }

    $table = vcBlgBlogTable();
    $now = date('Y-m-d H:i:s');
    $statement = vc_db()->prepare(
        "UPDATE `{$table}`
         SET `status` = 'published',
             `published_at` = COALESCE(`published_at`, `scheduled_at`, :published_now),
             `updated_at` = :updated_now
         WHERE `status` = 'scheduled'
           AND `scheduled_at` IS NOT NULL
           AND `scheduled_at` <= :filter_now"
    );
    $statement->execute(
        array(
            'published_now' => $now,
            'updated_now' => $now,
            'filter_now' => $now,
        )
    );
}

function vcBlgFetchCurrentPostRow(string $slug): ?array
{
    if (!vcBlgDbTableExists()) {
        return null;
    }

    $table = vcBlgBlogTable();
    $id = (int) ($_GET['id'] ?? (is_numeric($slug) ? $slug : 0));

    if ($slug !== '') {
        $statement = vc_db()->prepare(
            "SELECT *
             FROM `{$table}`
             WHERE `slug` = :slug
             LIMIT 1"
        );
        $statement->execute(array('slug' => $slug));
        $row = $statement->fetch();
        if (is_array($row)) {
            return $row;
        }
    }

    if ($id > 0) {
        $statement = vc_db()->prepare("SELECT * FROM `{$table}` WHERE `id` = :id LIMIT 1");
        $statement->execute(array('id' => $id));
        $row = $statement->fetch();
        if (is_array($row)) {
            return $row;
        }
    }

    return null;
}

function vcBlgMapPostRow(array $row): array
{
    $slug = trim((string) ($row['slug'] ?? ''));
    $title = trim((string) ($row['title'] ?? ''));
    $contentHtml = vcBlgStripManagedFaqHtml((string) ($row['content_html'] ?? ''));
    $contentText = vcBlgStripText($contentHtml);
    if ($contentText === '') {
        $contentText = trim((string) ($row['content_text'] ?? ''));
    }

    $excerpt = trim((string) ($row['excerpt'] ?? ''));
    if ($excerpt === '') {
        $excerpt = vcBlgExcerpt($contentText, 220);
    }

    $featuredImage = vcBlgNormalizePublicUrl((string) ($row['featured_image'] ?? ''), true);
    $canonicalUrl = vcBlgNormalizePublicUrl((string) ($row['canonical_url'] ?? ''), true);
    $ogImage = vcBlgNormalizePublicUrl((string) ($row['og_image'] ?? ''), true);
    $contentImage = vcBlgExtractFirstImageUrl($contentHtml);
    if ($ogImage === '') {
        $ogImage = $featuredImage !== '' ? $featuredImage : vcBlgDefaultOgImage();
    }

    $imageCandidates = array_values(
        array_unique(
            array_filter(
                array(
                    $featuredImage,
                    $contentImage,
                    $ogImage,
                    vcBlgDefaultOgImage(),
                ),
                static function ($value): bool {
                    return trim((string) $value) !== '';
                }
            )
        )
    );

    $primaryImage = isset($imageCandidates[0]) ? (string) $imageCandidates[0] : '';
    $primaryImageFallback = isset($imageCandidates[1]) ? (string) $imageCandidates[1] : '';
    if ($primaryImage === '') {
        $primaryImage = $primaryImageFallback;
    }

    $tags = vcBlgParseTags((string) ($row['tags_csv'] ?? ''));
    $faqItems = vcBlgDecodeFaqJson((string) ($row['faq_json'] ?? ''));
    $publishedAt = trim((string) ($row['published_at'] ?? ''));
    $updatedAt = trim((string) ($row['updated_at'] ?? ''));
    $createdAt = trim((string) ($row['created_at'] ?? ''));
    $displayDate = $publishedAt !== '' ? $publishedAt : $updatedAt;
    $sortAt = $publishedAt !== '' ? $publishedAt : ($updatedAt !== '' ? $updatedAt : $createdAt);
    $readingMinutes = max(1, (int) ($row['reading_minutes'] ?? 1));

    return array(
        'id' => (int) ($row['id'] ?? 0),
        'title' => $title !== '' ? $title : 'Untitled blog post',
        'slug' => $slug,
        'read_path' => vcBlgPublicBlogPath($slug),
        'read_url' => vcBlgPublicBlogUrl($slug),
        'canonical_url' => $canonicalUrl,
        'excerpt' => $excerpt,
        'content_html' => $contentHtml,
        'content_text' => $contentText,
        'featured_image_raw' => trim((string) ($row['featured_image'] ?? '')),
        'featured_image' => $featuredImage,
        'primary_image' => $primaryImage,
        'primary_image_fallback' => $primaryImageFallback,
        'featured_image_alt' => trim((string) ($row['featured_image_alt'] ?? '')),
        'seo_title' => trim((string) ($row['seo_title'] ?? '')),
        'seo_description' => trim((string) ($row['seo_description'] ?? '')),
        'seo_keywords' => trim((string) ($row['seo_keywords'] ?? '')),
        'meta_robots' => trim((string) ($row['meta_robots'] ?? 'index,follow')),
        'og_title' => trim((string) ($row['og_title'] ?? '')),
        'og_description' => trim((string) ($row['og_description'] ?? '')),
        'og_image' => $ogImage,
        'schema_json' => trim((string) ($row['schema_json'] ?? '')),
        'category_name' => trim((string) ($row['category_name'] ?? '')),
        'tags_csv' => trim((string) ($row['tags_csv'] ?? '')),
        'tags' => $tags,
        'faq_items' => $faqItems,
        'author_name' => trim((string) ($row['author_name'] ?? '')) !== '' ? trim((string) ($row['author_name'] ?? '')) : vcBlgSiteName(),
        'published_at' => $publishedAt,
        'published_at_iso' => vcBlgIso8601($publishedAt),
        'published_date_label' => vcBlgFormatDate($publishedAt),
        'updated_at' => $updatedAt,
        'updated_at_iso' => vcBlgIso8601($updatedAt),
        'updated_date_label' => vcBlgFormatDate($updatedAt),
        'display_date_label' => vcBlgFormatDate($displayDate),
        'sort_at' => $sortAt,
        'reading_minutes' => $readingMinutes,
        'reading_label' => $readingMinutes . ' min read',
    );
}

function vcBlgFetchRecentPosts(int $excludeId, int $limit = 5): array
{
    if (!vcBlgDbTableExists()) {
        return array();
    }

    $table = vcBlgBlogTable();
    $limit = max(1, $limit);
    $sql = "SELECT `id`, `title`, `slug`, `excerpt`, `content_html`, `content_text`, `featured_image`,
                   `featured_image_alt`, `published_at`, `updated_at`, `reading_minutes`
            FROM `{$table}`
            WHERE `status` = 'published'";

    $parameters = array();
    if ($excludeId > 0) {
        $sql .= " AND `id` <> :exclude_id";
        $parameters['exclude_id'] = $excludeId;
    }

    $sql .= " ORDER BY COALESCE(`published_at`, `updated_at`, `created_at`) DESC LIMIT {$limit}";
    $statement = vc_db()->prepare($sql);
    $statement->execute($parameters);
    $rows = $statement->fetchAll();

    return array_map('vcBlgMapPostRow', is_array($rows) ? $rows : array());
}

function vcBlgFetchSidebarCategories(int $limit = 8): array
{
    $items = array();

    if (vcBlgDbTableExists()) {
        try {
            $table = vcBlgBlogTable();
            $rows = vc_db()->query("SELECT * FROM `{$table}` LIMIT 100")->fetchAll();
            $counts = array();

            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $cat = trim((string) ($row['category_name'] ?? $row['category'] ?? ''));
                    if ($cat === '') {
                        $cat = 'Finance & Loans';
                    }
                    $cat = ucwords(strtolower($cat));
                    $counts[$cat] = ($counts[$cat] ?? 0) + 1;
                }

                foreach ($counts as $catName => $total) {
                    $items[] = array(
                        'name' => $catName,
                        'total' => $total,
                    );
                }
            }
        } catch (Throwable $exception) {
            // Fallback
        }
    }

    if (empty($items)) {
        $items = array(
            array('name' => 'Home Loans', 'total' => 5),
            array('name' => 'Commercial Property Loans', 'total' => 4),
            array('name' => 'Asset & Equipment Finance', 'total' => 3),
            array('name' => 'Business Loans', 'total' => 3),
            array('name' => 'Car & Truck Loans', 'total' => 2),
        );
    }

    return array_slice($items, 0, max(1, $limit));
}

function vcBlgFetchSidebarTags(int $limit = 14): array
{
    if (!vcBlgDbTableExists()) {
        return array();
    }

    $table = vcBlgBlogTable();
    $rows = vc_db()->query(
        "SELECT `tags_csv`
         FROM `{$table}`
         WHERE `status` = 'published'
           AND TRIM(`tags_csv`) <> ''
         ORDER BY COALESCE(`published_at`, `updated_at`, `created_at`) DESC
         LIMIT 250"
    )->fetchAll();

    $tagMap = array();

    foreach ($rows as $row) {
        foreach (vcBlgParseTags((string) ($row['tags_csv'] ?? '')) as $tag) {
            if (!isset($tagMap[$tag])) {
                $tagMap[$tag] = array(
                    'name' => vcBlgDisplayTag($tag),
                    'count' => 0,
                );
            }

            $tagMap[$tag]['count']++;
        }
    }

    uasort(
        $tagMap,
        static function (array $left, array $right): int {
            if ((int) $left['count'] === (int) $right['count']) {
                return strcasecmp((string) $left['name'], (string) $right['name']);
            }

            return (int) $right['count'] <=> (int) $left['count'];
        }
    );

    return array_slice(array_values($tagMap), 0, max(1, $limit));
}

function vcBlgFetchAdjacentPost(array $currentPost, string $direction): ?array
{
    if (!vcBlgDbTableExists()) {
        return null;
    }

    $currentId = (int) ($currentPost['id'] ?? 0);
    $sortAt = trim((string) ($currentPost['sort_at'] ?? ''));
    if ($currentId < 1 || $sortAt === '') {
        return null;
    }

    $table = vcBlgBlogTable();
    $isPrevious = strtolower($direction) === 'prev';
    $dateOperator = $isPrevious ? '<' : '>';
    $idOperator = $isPrevious ? '<' : '>';
    $orderDirection = $isPrevious ? 'DESC' : 'ASC';
    $sql = "SELECT `id`, `title`, `slug`, `excerpt`, `content_html`, `content_text`, `featured_image`,
                   `featured_image_alt`, `og_image`, `published_at`, `updated_at`, `created_at`,
                   `reading_minutes`, `author_name`, `category_name`, `tags_csv`, `faq_json`,
                   `seo_title`, `seo_description`, `seo_keywords`, `canonical_url`, `meta_robots`,
                   `og_title`, `og_description`, `schema_json`
            FROM `{$table}`
            WHERE `status` = 'published'
              AND `id` <> :id
              AND (
                    COALESCE(`published_at`, `updated_at`, `created_at`) {$dateOperator} :sort_at
                    OR (
                        COALESCE(`published_at`, `updated_at`, `created_at`) = :sort_at
                        AND `id` {$idOperator} :id_tie
                    )
                  )
            ORDER BY COALESCE(`published_at`, `updated_at`, `created_at`) {$orderDirection}, `id` {$orderDirection}
            LIMIT 1";
    $statement = vc_db()->prepare($sql);
    $statement->execute(
        array(
            'id' => $currentId,
            'sort_at' => $sortAt,
            'id_tie' => $currentId,
        )
    );
    $row = $statement->fetch();

    return is_array($row) ? vcBlgMapPostRow($row) : null;
}

function vcBlgBuildFallbackSchema(array $post): string
{
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => (string) ($post['seo_title'] !== '' ? $post['seo_title'] : $post['title']),
        'description' => (string) ($post['seo_description'] !== '' ? $post['seo_description'] : $post['excerpt']),
        'url' => (string) ($post['canonical_url'] !== '' ? $post['canonical_url'] : $post['read_url']),
        'mainEntityOfPage' => array(
            '@type' => 'WebPage',
            '@id' => (string) ($post['canonical_url'] !== '' ? $post['canonical_url'] : $post['read_url']),
        ),
        'author' => array(
            '@type' => 'Person',
            'name' => (string) ($post['author_name'] ?? vcBlgSiteName()),
        ),
        'publisher' => array(
            '@type' => 'Organization',
            'name' => vcBlgSiteName(),
        ),
    );

    if (!empty($post['featured_image'])) {
        $schema['image'] = array((string) $post['featured_image']);
    } elseif (vcBlgDefaultOgImage() !== '') {
        $schema['image'] = array(vcBlgDefaultOgImage());
    }

    if (!empty($post['published_at_iso'])) {
        $schema['datePublished'] = (string) $post['published_at_iso'];
    }

    if (!empty($post['updated_at_iso'])) {
        $schema['dateModified'] = (string) $post['updated_at_iso'];
    }

    if (!empty($post['category_name'])) {
        $schema['articleSection'] = (string) $post['category_name'];
    }

    if (!empty($post['tags_csv'])) {
        $schema['keywords'] = (string) $post['tags_csv'];
    }

    $json = json_encode(
        $schema,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    return is_string($json) ? $json : '';
}

function vcBlgSchemaJsonForHead(?array $post): string
{
    if ($post === null) {
        return '';
    }

    $schemaJson = trim((string) ($post['schema_json'] ?? ''));
    if ($schemaJson !== '') {
        json_decode($schemaJson, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return str_replace('</script', '<\/script', $schemaJson);
        }
    }

    return str_replace('</script', '<\/script', vcBlgBuildFallbackSchema($post));
}

function vcBlgLogException(string $scope, Throwable $exception): void
{
    error_log(
        sprintf(
            '[%s] %s in %s:%d',
            $scope,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        )
    );
}

function vcBlgBuildPageContext(): array
{
    $slug = vcBlgRequestSlug();
    $context = array(
        'request_slug' => $slug,
        'request_path' => vcBlgRequestPath(),
        'site_name' => vcBlgSiteName(),
        'site_url' => vcBlgSiteUrl(),
        'public_site_url' => vcBlgPublicSiteUrl(),
        'is_found' => false,
        'is_error' => false,
        'message' => '',
        'breadcrumb_title' => 'Blog Article',
        'page_title' => 'Blog | ' . vcBlgSiteName(),
        'meta_description' => vcBlgDefaultDescription(),
        'meta_keywords' => '',
        'meta_author' => vcBlgSiteName(),
        'meta_robots' => 'noindex,follow',
        'canonical_url' => '',
        'og_title' => 'Blog | ' . vcBlgSiteName(),
        'og_description' => vcBlgDefaultDescription(),
        'og_image' => vcBlgDefaultOgImage(),
        'og_url' => '',
        'schema_json' => '',
        'post' => null,
        'recent_posts' => array(),
        'categories' => array(),
        'tags' => array(),
        'adjacent_posts' => array(
            'prev' => null,
            'next' => null,
        ),
    );

    if (!vcBlgDbTableExists()) {
        http_response_code(404);
        $context['message'] = 'The requested blog article is not available.';
        $context['recent_posts'] = array();
        $context['categories'] = array();
        $context['tags'] = array();

        return $context;
    }

    $post = null;

    try {
        vcBlgSyncScheduledPosts();

        $row = vcBlgFetchCurrentPostRow($slug);
        $post = $row !== null ? vcBlgMapPostRow($row) : null;
    } catch (Throwable $exception) {
        http_response_code(500);
        vcBlgLogException('vcBlgBuildPageContext.core', $exception);

        $context['is_found'] = false;
        $context['is_error'] = true;
        $context['breadcrumb_title'] = 'Blog Unavailable';
        $context['page_title'] = 'Blog Unavailable | ' . vcBlgSiteName();
        $context['og_title'] = $context['page_title'];
        $context['og_description'] = 'The requested blog article is temporarily unavailable.';
        $context['meta_description'] = $context['og_description'];
        $context['message'] = 'The requested blog article is temporarily unavailable.';
        $context['meta_keywords'] = '';
        $context['meta_author'] = vcBlgSiteName();
        $context['meta_robots'] = 'noindex,nofollow';
        $context['canonical_url'] = '';
        $context['og_image'] = vcBlgDefaultOgImage();
        $context['og_url'] = '';
        $context['schema_json'] = '';
        $context['post'] = null;
        $context['adjacent_posts'] = array(
            'prev' => null,
            'next' => null,
        );

        return $context;
    }

    try {
        $context['recent_posts'] = vcBlgFetchRecentPosts($post !== null ? (int) $post['id'] : 0);
    } catch (Throwable $exception) {
        vcBlgLogException('vcBlgBuildPageContext.recent_posts', $exception);
    }

    try {
        $context['categories'] = vcBlgFetchSidebarCategories();
    } catch (Throwable $exception) {
        vcBlgLogException('vcBlgBuildPageContext.categories', $exception);
    }

    try {
        $context['tags'] = vcBlgFetchSidebarTags();
    } catch (Throwable $exception) {
        vcBlgLogException('vcBlgBuildPageContext.tags', $exception);
    }

    if ($post === null) {
        http_response_code(404);
        $context['message'] = $slug === ''
            ? 'Open a full blog URL such as /blog/your-post-slug to read an article.'
            : 'The requested blog article could not be found.';
        $context['breadcrumb_title'] = 'Blog Not Found';
        $context['page_title'] = 'Blog Not Found | ' . vcBlgSiteName();
        $context['og_title'] = $context['page_title'];
        $context['og_description'] = $context['message'];

        return $context;
    }

    $metaTitle = $post['seo_title'] !== '' ? $post['seo_title'] : $post['title'];
    $metaDescription = $post['seo_description'] !== '' ? $post['seo_description'] : $post['excerpt'];
    $canonicalUrl = $post['canonical_url'] !== '' ? $post['canonical_url'] : $post['read_url'];
    $ogTitle = $post['og_title'] !== '' ? $post['og_title'] : $metaTitle;
    $ogDescription = $post['og_description'] !== '' ? $post['og_description'] : $metaDescription;
    $ogImage = $post['og_image'] !== '' ? $post['og_image'] : vcBlgDefaultOgImage();
    $metaKeywords = $post['seo_keywords'] !== '' ? $post['seo_keywords'] : $post['tags_csv'];

    $context['is_found'] = true;
    $context['breadcrumb_title'] = $post['title'];
    $context['page_title'] = $metaTitle !== '' ? $metaTitle : $post['title'];
    $context['meta_description'] = $metaDescription !== '' ? $metaDescription : vcBlgDefaultDescription();
    $context['meta_keywords'] = $metaKeywords;
    $context['meta_author'] = $post['author_name'];
    $context['meta_robots'] = $post['meta_robots'] !== '' ? $post['meta_robots'] : 'index,follow';
    $context['canonical_url'] = $canonicalUrl;
    $context['og_title'] = $ogTitle !== '' ? $ogTitle : $context['page_title'];
    $context['og_description'] = $ogDescription !== '' ? $ogDescription : $context['meta_description'];
    $context['og_image'] = $ogImage;
    $context['og_url'] = $canonicalUrl;
    $context['post'] = $post;

    try {
        $context['schema_json'] = vcBlgSchemaJsonForHead($post);
    } catch (Throwable $exception) {
        vcBlgLogException('vcBlgBuildPageContext.schema', $exception);
        $context['schema_json'] = '';
    }

    try {
        $context['adjacent_posts'] = array(
            'prev' => vcBlgFetchAdjacentPost($post, 'prev'),
            'next' => vcBlgFetchAdjacentPost($post, 'next'),
        );
    } catch (Throwable $exception) {
        vcBlgLogException('vcBlgBuildPageContext.adjacent_posts', $exception);
    }

    return $context;
}

function vcBlgContext(): array
{
    return isset($GLOBALS['vcBlgContext']) && is_array($GLOBALS['vcBlgContext'])
        ? $GLOBALS['vcBlgContext']
        : array();
}

function vcBlgRenderHead(?array $context = null): void
{
    $context = is_array($context) ? $context : vcBlgContext();

    $title = trim((string) ($context['page_title'] ?? 'Blog | ' . vcBlgSiteName()));
    $description = trim((string) ($context['meta_description'] ?? vcBlgDefaultDescription()));
    $keywords = trim((string) ($context['meta_keywords'] ?? ''));
    $author = trim((string) ($context['meta_author'] ?? vcBlgSiteName()));
    $robots = trim((string) ($context['meta_robots'] ?? 'index,follow'));
    $canonical = trim((string) ($context['canonical_url'] ?? ''));
    $ogTitle = trim((string) ($context['og_title'] ?? $title));
    $ogDescription = trim((string) ($context['og_description'] ?? $description));
    $ogImage = trim((string) ($context['og_image'] ?? vcBlgDefaultOgImage()));
    $ogUrl = trim((string) ($context['og_url'] ?? $canonical));
    $schemaJson = trim((string) ($context['schema_json'] ?? ''));
    $post = isset($context['post']) && is_array($context['post']) ? $context['post'] : null;

    echo '<title>' . vcBlgEsc($title) . "</title>\n";
    echo '<meta name="description" content="' . vcBlgEsc($description) . '">' . "\n";
    echo '<meta name="author" content="' . vcBlgEsc($author) . '">' . "\n";
    echo '<meta name="robots" content="' . vcBlgEsc($robots) . '">' . "\n";

    if ($keywords !== '') {
        echo '<meta name="keywords" content="' . vcBlgEsc($keywords) . '">' . "\n";
    }

    if ($canonical !== '') {
        echo '<link rel="canonical" href="' . vcBlgEsc($canonical) . '">' . "\n";
    }

    echo '<meta property="og:type" content="' . vcBlgEsc($post !== null ? 'article' : 'website') . '">' . "\n";
    echo '<meta property="og:title" content="' . vcBlgEsc($ogTitle) . '">' . "\n";
    echo '<meta property="og:description" content="' . vcBlgEsc($ogDescription) . '">' . "\n";

    if ($ogUrl !== '') {
        echo '<meta property="og:url" content="' . vcBlgEsc($ogUrl) . '">' . "\n";
    }

    if ($ogImage !== '') {
        echo '<meta property="og:image" content="' . vcBlgEsc($ogImage) . '">' . "\n";
    }

    if ($post !== null && $post['featured_image_alt'] !== '') {
        echo '<meta property="og:image:alt" content="' . vcBlgEsc((string) $post['featured_image_alt']) . '">' . "\n";
    }

    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . vcBlgEsc($ogTitle) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . vcBlgEsc($ogDescription) . '">' . "\n";

    if ($ogImage !== '') {
        echo '<meta name="twitter:image" content="' . vcBlgEsc($ogImage) . '">' . "\n";
    }

    if ($ogUrl !== '') {
        echo '<meta name="twitter:url" content="' . vcBlgEsc($ogUrl) . '">' . "\n";
    }

    if ($post !== null) {
        if ($post['published_at_iso'] !== '') {
            echo '<meta property="article:published_time" content="' . vcBlgEsc((string) $post['published_at_iso']) . '">' . "\n";
        }

        if ($post['updated_at_iso'] !== '') {
            echo '<meta property="article:modified_time" content="' . vcBlgEsc((string) $post['updated_at_iso']) . '">' . "\n";
            echo '<meta property="og:updated_time" content="' . vcBlgEsc((string) $post['updated_at_iso']) . '">' . "\n";
        }

        if ($post['author_name'] !== '') {
            echo '<meta property="article:author" content="' . vcBlgEsc((string) $post['author_name']) . '">' . "\n";
        }

        if ($post['category_name'] !== '') {
            echo '<meta property="article:section" content="' . vcBlgEsc((string) $post['category_name']) . '">' . "\n";
        }

        foreach ((array) ($post['tags'] ?? array()) as $tag) {
            echo '<meta property="article:tag" content="' . vcBlgEsc(vcBlgDisplayTag((string) $tag)) . '">' . "\n";
        }
    }

    if ($schemaJson !== '') {
        echo '<script type="application/ld+json">' . $schemaJson . '</script>' . "\n";
    }

    echo <<<CSS
<style>
.th-blog-wrapper.blog-details {
    padding-top: 34px !important;
}
.vcBlgBody {
    color: inherit;
    font-size: 18px;
    line-height: 1.9;
}
.vcBlgBody > *:first-child {
    margin-top: 0;
}
.vcBlgBody > *:last-child {
    margin-bottom: 0;
}
.vcBlgArticleCard {
    margin-bottom: 0;
    padding: 18px;
    border: 1px solid rgba(148, 163, 184, 0.18);
    border-radius: 32px;
    background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
}
.vcBlgArticleCard .blog-content {
    padding: 22px 14px 16px;
}
.vcBlgHeroMedia {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 200px;
    border-radius: 24px;
    background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.18), rgba(14, 165, 233, 0) 42%),
        linear-gradient(180deg, #eef6ff 0%, #f8fbff 100%);
}
.vcBlgHeroMedia img {
    width: 100%;
    max-height: 420px;
    object-fit: contain;
    object-position: center;
}
.vcBlgHeroMedia.is-failed img {
    display: none;
}
.vcBlgHeroFallback {
    display: none;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 200px;
    padding: 28px;
    text-align: center;
    color: #0f172a;
    font-size: 16px;
    font-weight: 600;
    line-height: 1.35;
}
.vcBlgHeroMedia.is-failed .vcBlgHeroFallback {
    display: flex;
}
.vcBlgArticleMeta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-bottom: 14px;
}
.vcBlgArticleMeta span {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 34px;
    padding: 0 12px;
    border-radius: 14px;
    background: rgba(241, 245, 249, 0.96);
    color: #334155;
    font-size: 12px;
    font-weight: 500;
    line-height: 1.1;
    margin-right: 0;
    padding-right: 12px;
}
.vcBlgArticleMeta span i {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 14px;
    min-width: 14px;
    margin-right: 0;
    color: #0f172a;
    font-size: 13px;
    line-height: 1;
    vertical-align: middle;
}
.vcBlgArticleMeta span:after {
    display: none;
}
.vcBlgArticleMeta span:not(:last-child) {
    padding-right: 12px;
}
.vcBlgArticleCard .blog-title {
    margin: 0 0 18px;
    color: #162B4D;
    font-size: clamp(1.85rem, 1.35rem + 1.5vw, 2.6rem);
    font-weight: 800;
    line-height: 1.3;
    letter-spacing: -0.02em;
}
.breadcrumb__title {
    font-size: clamp(1.75rem, 1.3rem + 1.4vw, 2.5rem);
    font-weight: 800;
    line-height: 1.3;
}
.vcBlgArticleExcerpt {
    margin: 0 0 24px;
    color: #475569;
    font-size: 17px;
    line-height: 1.85;
}
.vcBlgBody h1,
.vcBlgBody h2,
.vcBlgBody h3,
.vcBlgBody h4,
.vcBlgBody h5,
.vcBlgBody h6 {
    margin: 2.2rem 0 1rem;
    color: #0f172a;
    font-weight: 700;
    line-height: 1.18;
    letter-spacing: -0.03em;
}
.vcBlgBody h1 {
    font-size: clamp(1.75rem, 1.45rem + 0.7vw, 2.2rem);
}
.vcBlgBody h2 {
    font-size: clamp(1.55rem, 1.28rem + 0.55vw, 1.9rem);
}
.vcBlgBody h3 {
    font-size: clamp(1.32rem, 1.18rem + 0.28vw, 1.55rem);
}
.vcBlgBody h4 {
    font-size: clamp(1.18rem, 1.08rem + 0.15vw, 1.3rem);
}
.vcBlgBody h5 {
    font-size: 1.05rem;
}
.vcBlgBody h6 {
    font-size: 0.92rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}
.vcBlgBody p,
.vcBlgBody li {
    color: #475569;
    font-size: inherit;
    line-height: inherit;
}
.vcBlgBody hr {
    margin: 2.25rem 0;
    border: 0;
    border-top: 1px solid rgba(148, 163, 184, 0.28);
}
.vcBlgBody img {
    display: block;
    max-width: 100%;
    height: auto;
    border-radius: 24px;
    margin: 1.5rem 0;
}
.vcBlgBody figure {
    margin: 1.75rem 0;
}
.vcBlgBody figcaption {
    margin-top: 0.75rem;
    color: #64748b;
}
.vcBlgBody ul,
.vcBlgBody ol {
    padding-left: 1.4rem;
    margin: 1.2rem 0 1.8rem;
}
.vcBlgBody blockquote {
    margin: 2rem 0;
    padding: 24px 28px;
    border-left: 4px solid #0ea5e9;
    border-radius: 0 20px 20px 0;
    background: rgba(14, 165, 233, 0.07);
}
.vcBlgBody pre {
    padding: 1rem 1.25rem;
    border-radius: 20px;
    background: #0f172a;
    color: #e2e8f0;
    overflow: auto;
}
.vcBlgBody code {
    white-space: pre-wrap;
}
.vcBlgBody table {
    width: 100%;
    margin: 1.5rem 0;
    border-collapse: collapse;
}
.vcBlgBody th,
.vcBlgBody td {
    padding: 0.85rem 1rem;
    border: 1px solid rgba(148, 163, 184, 0.24);
}
.vcBlgSidebar .widget_categories ul li {
    margin-bottom: 14px;
}
.vcBlgSidebar .widget_categories ul li:last-child {
    margin-bottom: 0;
}
.vcBlgSidebar .widget_categories a::before {
    display: none;
}
.vcBlgSidebar .widget_categories a {
    padding-right: 20px;
}
.vcBlgCategoryItem {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    min-height: 58px;
    padding: 14px 18px;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid rgba(148, 163, 184, 0.14);
}
.vcBlgCategoryName {
    color: #334155;
    font-size: 16px;
    line-height: 1.4;
}
.vcBlgCategoryCount {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    min-height: 36px;
    padding: 0 10px;
    border-radius: 999px;
    background: rgba(14, 165, 233, 0.10);
    color: #0f172a;
    font-size: 13px;
    font-weight: 600;
    line-height: 1;
}
.vcBlgSidebar .recent-post .media-img img,
.vcBlgSidebar .recent-post .media-img .vcBlgThumbFallback {
    width: 88px;
    height: 88px;
    border-radius: 18px;
}
.vcBlgSidebar .recent-post .media-img img {
    object-fit: cover;
}
.vcBlgThumbFallback {
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);
    color: #ffffff;
    font-size: 28px;
    font-weight: 700;
}
.vcBlgArticleEmpty {
    padding: 32px;
    border-radius: 28px;
    background: #f8fafc;
}
.vcBlgArticleEmpty .blog-title {
    margin-bottom: 14px;
}
.vcBlgSidebar .recent-post-meta a,
.vcBlgSnapshotMetaItem {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.vcBlgSidebar .recent-post-meta a i,
.vcBlgSnapshotMetaItem i {
    margin-right: 0;
}
.vcBlgSidebar .widget {
    border-radius: 28px;
    background: linear-gradient(180deg, #f5f9ff 0%, #eef5ff 100%);
    border: 1px solid rgba(148, 163, 184, 0.12);
    box-shadow: none;
}
.vcBlgSidebar .widget_title {
    margin-bottom: 20px;
}
.vcBlgSnapshotText {
    margin-bottom: 24px;
    color: #64748b;
    font-size: 17px;
    line-height: 1.85;
}
.vcBlgSnapshotMeta {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.vcBlgSnapshotMetaItem {
    min-height: 38px;
    padding: 0 14px;
    border-radius: 999px;
    background: #ffffff;
    color: #334155;
    font-size: 14px;
    font-weight: 500;
}
.vcBlgFaqAccordion {
    margin-top: 2.5rem;
    padding: 18px 22px;
    border-radius: 28px;
    background: linear-gradient(180deg, #f8fbff 0%, #eef6ff 100%);
    border: 1px solid rgba(14, 165, 233, 0.14);
}
.vcBlgFaqAccordionTitle {
    margin: 0 0 0.35rem;
    color: #0f172a;
    font-size: clamp(1.4rem, 1.2rem + 0.45vw, 1.7rem);
    font-weight: 700;
    line-height: 1.18;
}
.vcBlgFaqItem {
    border-top: 1px solid rgba(148, 163, 184, 0.18);
}
.vcBlgFaqItem:first-of-type {
    border-top: 0;
}
.vcBlgFaqItem summary {
    position: relative;
    list-style: none;
    cursor: pointer;
    padding: 14px 48px 14px 0;
    color: #0f172a;
    font-size: 16px;
    font-weight: 600;
    line-height: 1.55;
}
.vcBlgFaqItem summary::-webkit-details-marker {
    display: none;
}
.vcBlgFaqItem summary::after {
    content: "+";
    position: absolute;
    top: 50%;
    right: 0;
    width: 36px;
    height: 36px;
    margin-top: -18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #ffffff;
    color: #0ea5e9;
    font-size: 24px;
    font-weight: 400;
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
}
.vcBlgFaqItem[open] summary::after {
    content: "–";
}
.vcBlgFaqAnswer {
    padding: 0 0 14px;
    color: #475569;
    font-size: 15px;
    line-height: 1.8;
}
.vcBlgFaqAnswer > *:last-child {
    margin-bottom: 0;
}
.vcBlgShareLinks {
    margin-top: 2.5rem;
    padding: 24px 26px;
    border-radius: 28px;
    background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    border: 1px solid rgba(148, 163, 184, 0.14);
}
.vcBlgShareLinks .row {
    align-items: flex-start;
}
.vcBlgTagWrap,
.vcBlgShareWrap {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    flex-wrap: wrap;
}
.vcBlgPostNav {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.vcBlgPostNavBtn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-height: 48px;
    padding: 0 18px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid rgba(148, 163, 184, 0.2);
    color: #0f172a;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.2;
    text-decoration: none;
    transition: 0.2s ease;
}
.vcBlgPostNavBtn:hover {
    border-color: rgba(14, 165, 233, 0.28);
    box-shadow: 0 12px 24px rgba(15, 23, 42, 0.07);
    color: #0f172a;
    text-decoration: none;
}
.vcBlgPostNavBtn i {
    color: #0ea5e9;
}
.vcBlgTagLabel,
.vcBlgShareLabel {
    margin: 0;
    color: #0f172a;
    font-size: 17px;
    font-weight: 700;
    line-height: 1.5;
}
.vcBlgShareLinks .tagcloud a,
.vcBlgSidebar .widget_tag_cloud .tagcloud a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 42px;
    padding: 0 16px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid rgba(148, 163, 184, 0.22);
    color: #475569;
    font-size: 15px;
    line-height: 1;
    cursor: default;
}
.vcBlgShareLinks .tagcloud a:hover,
.vcBlgSidebar .widget_tag_cloud .tagcloud a:hover {
    background: #ffffff;
    border-color: rgba(148, 163, 184, 0.22);
    color: #475569;
}
.vcBlgShareActions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: flex-end;
}
.vcBlgShareBtn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    background: #ffffff;
    border: 1px solid rgba(14, 165, 233, 0.22);
    color: #0f172a;
    font-size: 17px;
    transition: 0.2s ease;
}
.vcBlgShareBtn:hover {
    background: #0ea5e9;
    border-color: #0ea5e9;
    color: #ffffff;
}
@media (max-width: 991px) {
    .vcBlgArticleCard .blog-content {
        padding: 8px 2px 2px;
    }
}
@media (max-width: 767px) {
    .vcBlgArticleCard {
        padding: 14px;
        border-radius: 24px;
    }
    .vcBlgHeroMedia,
    .vcBlgHeroFallback {
        min-height: 180px;
    }
    .vcBlgBody {
        font-size: 16px;
        line-height: 1.85;
    }
    .vcBlgArticleExcerpt,
    .vcBlgSnapshotText {
        font-size: 16px;
    }
    .vcBlgFaqAccordion,
    .vcBlgShareLinks {
        padding: 20px;
        border-radius: 22px;
    }
    .vcBlgFaqItem summary {
        font-size: 16px;
    }
    .vcBlgPostNav {
        width: 100%;
    }
    .vcBlgPostNavBtn {
        width: 100%;
        justify-content: center;
    }
}
</style>
CSS;
    echo "\n";
}

if (!isset($GLOBALS['vcBlgContext']) || !is_array($GLOBALS['vcBlgContext'])) {
    $GLOBALS['vcBlgContext'] = vcBlgBuildPageContext();
}
