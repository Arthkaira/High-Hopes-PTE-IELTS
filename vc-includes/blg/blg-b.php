<?php
declare(strict_types=1);

$vcBlgContext = vcBlgContext();
$vcBlgPost = isset($vcBlgContext['post']) && is_array($vcBlgContext['post']) ? $vcBlgContext['post'] : null;

if (!function_exists('vcBlgResolveArticleImage')) {
    function vcBlgResolveArticleImage(array $post): string
    {
        $img = trim((string) ($post['featured_image_raw'] ?? ''));
        if ($img === '') {
            $img = trim((string) ($post['featured_image'] ?? ''));
        }
        if ($img === '') {
            $img = trim((string) ($post['primary_image'] ?? ''));
        }

        if ($img !== '' && strpos($img, 'home-4/blog-4-img-1') === false && strpos($img, 'uniko') === false && strpos($img, 'loan') === false) {
            if (preg_match('~^www\.~i', $img) === 1) {
                $img = 'https://' . $img;
            }

            if (preg_match('~^https?://~i', $img) === 1) {
                $parts = parse_url($img);
                if (is_array($parts)) {
                    $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
                    $host = (string) ($parts['host'] ?? '');
                    $path = isset($parts['path']) ? str_replace(' ', '%20', (string) $parts['path']) : '';
                    $query = isset($parts['query']) && (string) $parts['query'] !== '' ? '?' . (string) $parts['query'] : '';

                    if ($host !== '') {
                        $isHttpsRequest = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
                        if ($isHttpsRequest && $scheme === 'http') {
                            $scheme = 'https';
                        }

                        return $scheme . '://' . $host . $path . $query;
                    }
                }

                return str_replace(' ', '%20', $img);
            }

            if (strpos($img, '//') === 0) {
                return 'https:' . str_replace(' ', '%20', $img);
            }

            if ($img[0] === '/') {
                return str_replace(' ', '%20', $img);
            }

            return '/' . ltrim(str_replace(' ', '%20', $img), '/');
        }

        return '/assets/imgs/blog/blog-details/blog-details-top-img.png';
    }
}


if (!function_exists('vcBlgArticleShareLinks')) {
    function vcBlgArticleShareLinks(array $post): array
    {
        $shareUrl = (string) (($post['canonical_url'] ?? '') !== '' ? $post['canonical_url'] : ($post['read_url'] ?? ''));
        $shareTitle = (string) ($post['title'] ?? '');

        return array(
            array(
                'label' => 'Facebook',
                'icon' => 'fab fa-facebook-f',
                'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($shareUrl),
            ),
            array(
                'label' => 'Twitter',
                'icon' => 'fab fa-twitter',
                'url' => 'https://twitter.com/intent/tweet?url=' . rawurlencode($shareUrl) . '&text=' . rawurlencode($shareTitle),
            ),
            array(
                'label' => 'LinkedIn',
                'icon' => 'fab fa-linkedin-in',
                'url' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($shareUrl),
            ),
            array(
                'label' => 'WhatsApp',
                'icon' => 'fab fa-whatsapp',
                'url' => 'https://api.whatsapp.com/send?text=' . rawurlencode($shareTitle . ' ' . $shareUrl),
            ),
        );
    }
}

if (!function_exists('vcBlgRenderFaqAccordion')) {
    function vcBlgRenderFaqAccordion(array $items): string
    {
        if ($items === array()) {
            return '';
        }

        $html = '<section class="vcBlgFaqAccordion">';
        $html .= '<h2 class="vcBlgFaqAccordionTitle">Frequently Asked Questions</h2>';

        foreach ($items as $index => $item) {
            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim((string) ($item['answer'] ?? ''));

            if ($question === '' || $answer === '') {
                continue;
            }

            $answerHtml = nl2br(vcBlgEsc($answer), false);
            $html .= '<details class="vcBlgFaqItem"' . ($index === 0 ? ' open' : '') . '>';
            $html .= '<summary>' . vcBlgEsc($question) . '</summary>';
            $html .= '<div class="vcBlgFaqAnswer"><p>' . $answerHtml . '</p></div>';
            $html .= '</details>';
        }

        $html .= '</section>';

        return $html;
    }
}
?>
<div class="col-xxl-8 col-lg-7">
    <?php if ($vcBlgPost !== null) : ?>
        <?php $vcBlgArticleImage = vcBlgResolveArticleImage($vcBlgPost); ?>
        <article class="th-blog blog-single vcBlgArticleCard">
            <?php if ($vcBlgArticleImage !== '') : ?>
                <div class="blog-img vcBlgHeroMedia">
                    <img src="<?php echo vcBlgEsc($vcBlgArticleImage); ?>" alt="<?php echo vcBlgEsc((string) ($vcBlgPost['featured_image_alt'] !== '' ? $vcBlgPost['featured_image_alt'] : $vcBlgPost['title'])); ?>" loading="eager" decoding="async"<?php if (($vcBlgPost['primary_image_fallback'] ?? '') !== '') : ?> data-fallback-src="<?php echo vcBlgEsc((string) $vcBlgPost['primary_image_fallback']); ?>"<?php endif; ?> onerror="if(this.dataset.fallbackSrc&&this.src!==this.dataset.fallbackSrc){this.src=this.dataset.fallbackSrc;this.removeAttribute('data-fallback-src');return;} var hero=this.closest('.vcBlgHeroMedia'); if(hero){hero.style.display='none';} this.remove();">
                    <div class="vcBlgHeroFallback">Image unavailable</div>
                </div>
            <?php endif; ?>
            <div class="blog-content">
                <div class="blog-meta vcBlgArticleMeta">
                    <span><i class="fa-light fa-user"></i>By <?php echo vcBlgEsc((string) $vcBlgPost['author_name']); ?></span>
                    <?php if ($vcBlgPost['display_date_label'] !== '') : ?>
                        <span><i class="fa-regular fa-calendar"></i><?php echo vcBlgEsc((string) $vcBlgPost['display_date_label']); ?></span>
                    <?php endif; ?>
                    <?php if ($vcBlgPost['category_name'] !== '') : ?>
                        <span><i class="fa-light fa-folder-open"></i><?php echo vcBlgEsc((string) $vcBlgPost['category_name']); ?></span>
                    <?php endif; ?>
                    <span><i class="fa-light fa-clock"></i><?php echo vcBlgEsc((string) $vcBlgPost['reading_label']); ?></span>
                </div>
                <h1 class="blog-title"><?php echo vcBlgEsc((string) $vcBlgPost['title']); ?></h1>
                <div class="vcBlgBody">
                    <?php echo (string) $vcBlgPost['content_html']; ?>
                </div>
                <?php echo vcBlgRenderFaqAccordion((array) ($vcBlgPost['faq_items'] ?? array())); ?>
                <div class="share-links clearfix vcBlgShareLinks">
                    <div class="row gy-4 justify-content-between">
                        <!--<div class="col-xl">-->
                        <!--    <div class="vcBlgTagWrap">-->
                        <!--        <p class="vcBlgTagLabel">Tags</p>-->
                        <!--        <?php if ((array) $vcBlgPost['tags'] !== array()) : ?>-->
                        <!--            <div class="tagcloud">-->
                        <!--                <?php foreach ((array) $vcBlgPost['tags'] as $vcBlgTag) : ?>-->
                        <!--                    <a aria-disabled="true"><?php echo vcBlgEsc(vcBlgDisplayTag((string) $vcBlgTag)); ?></a>-->
                        <!--                <?php endforeach; ?>-->
                        <!--            </div>-->
                        <!--        <?php else : ?>-->
                        <!--            <div class="tagcloud">-->
                        <!--                <a aria-disabled="true"><?php echo vcBlgEsc((string) ($vcBlgPost['category_name'] !== '' ? $vcBlgPost['category_name'] : 'General')); ?></a>-->
                        <!--            </div>-->
                        <!--        <?php endif; ?>-->
                        <!--    </div>-->
                        <!--</div>-->
                        <div class="col-xl-auto text-xl-end">
                            <div class="vcBlgShareWrap">
                                <p class="vcBlgShareLabel">Share</p>
                                <div class="vcBlgShareActions">
                                    <?php foreach (vcBlgArticleShareLinks($vcBlgPost) as $vcBlgShare) : ?>
                                        <a class="vcBlgShareBtn" href="<?php echo vcBlgEsc((string) $vcBlgShare['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo vcBlgEsc((string) $vcBlgShare['label']); ?>">
                                            <i class="<?php echo vcBlgEsc((string) $vcBlgShare['icon']); ?>"></i>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </article>
    <?php else : ?>
        <article class="th-blog blog-single">
            <div class="blog-content vcBlgArticleEmpty">
                <h1 class="blog-title"><?php echo vcBlgEsc((string) ($vcBlgContext['breadcrumb_title'] ?? 'Blog Article')); ?></h1>
                <p class="blog-text mb-4"><?php echo vcBlgEsc((string) ($vcBlgContext['message'] ?? 'The requested blog article is not available.')); ?></p>
                <a href="/" class="th-btn th-radius">
                    Back to Home
                    <i class="fa-light fa-arrow-right-long"></i>
                </a>
            </div>
        </article>
    <?php endif; ?>
</div>
