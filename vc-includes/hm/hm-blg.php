<?php
if (!function_exists('vc_db')) {
    $vcConfig = __DIR__ . '/../../vc-db/vc-config.php';
    if (is_file($vcConfig)) {
        require_once $vcConfig;
    }
}

$blogs = [];
if (function_exists('vc_db')) {
    try {
        $table = function_exists('vc_db_table') ? vc_db_table('blg') : 'vc_blg';
        $stmt = vc_db()->prepare("
            SELECT id, title, slug, permalink_path, excerpt, featured_image, published_at, author_name
            FROM `{$table}`
            WHERE status = 'published'
            ORDER BY published_at DESC, id DESC
            LIMIT 3
        ");
        $stmt->execute();
        $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {
        $blogs = [];
    }
}

$mainBlog = $blogs[0] ?? null;
$sideBlogs = array_slice($blogs, 1);
?>
<!-- blog-news area start -->
    <style>
        /* Three equal blog cards with a consistent 1200:630 image ratio. */
        .hm-blg-section .hm-blog-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 30px;
            margin-left: 0;
            margin-right: 0;
        }

        .hm-blg-section .hm-blog-grid > .hm-blog-card,
        .hm-blg-section .latest-blog2__right-content {
            min-width: 0;
        }

        .hm-blg-section .hm-blog-card {
            display: flex;
            flex-direction: column;
            width: auto;
            padding-left: 0;
            padding-right: 0;
        }

        .hm-blg-section .hm-blog-card .latest-blog2__content,
        .hm-blg-section .latest-blog2__right-content-text {
            flex: 1;
        }

        .hm-blg-section .hm-blog-side-grid {
            display: contents;
        }

        .hm-blg-section .latest-blog2__thumb,
        .hm-blg-section .latest-blog2__right-content-img {
            width: 100%;
            max-width: none;
            aspect-ratio: 1200 / 630;
            overflow: hidden;
            border-radius: 20px 20px 0 0;
        }

        .hm-blg-section .latest-blog2__thumb img,
        .hm-blg-section .latest-blog2__right-content-img img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 20px 20px 0 0;
        }

        .hm-blg-section .latest-blog2__right-content {
            display: flex;
            flex-direction: column;
            height: 100%;
            margin-top: 0 !important;
        }
        
        /* Blog Description - Maximum 3 Lines */
.hm-blg-section .latest-blog2__content > p,
.hm-blg-section .latest-blog2__right-content-text > p {
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.6;
    max-height: calc(1.6em * 3);
}

        .hm-blg-section .latest-blog2__right-content-text {
            border-radius: 0 0 20px 20px;
            padding: 20px 30px 30px;
        }

        @media (max-width: 991px) {
            .hm-blg-section .hm-blog-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 767px) {
            .hm-blg-section .hm-blog-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <section class="latest-blog2__area section-space-bottom overflow-hidden gray-bg hm-blg-section">
        <div class="container">
            <div class="row">
                <div class="section-title2 mb-60">
                    <div class="section-title2__wrapper">
                        <span class="section-title2__wrapper-subtitle wow fadeInLeft animated" data-wow-delay=".2s">Recent  blogs
                            <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3795_143)">
                                <path d="M47.2105 2.14437C46.4106 2.36766 45.5884 2.50135 44.759 2.54299L38.0755 3.26714C36.5634 3.43986 35.0723 3.76256 33.6242 4.23048C32.835 4.49614 32.0757 4.84349 31.3587 5.2669C30.5825 5.78994 29.7749 6.26475 28.9404 6.68864C28.4375 6.92402 27.8878 7.04215 27.3326 7.03411C26.7214 6.99856 26.1435 6.7438 25.7049 6.3166C24.8612 5.44628 24.6287 4.38993 24.0772 3.71228C23.8491 3.37951 23.506 3.14288 23.1139 3.04791C22.6936 2.95474 22.2553 2.98472 21.8516 3.13427C20.9452 3.46398 20.1849 4.10423 19.7057 4.94135C19.1277 5.79839 18.6759 6.775 18.0182 7.69183C17.3781 8.67698 16.4295 9.42226 15.3209 9.81116C14.739 9.97733 14.1223 9.97733 13.5404 9.81116C12.9891 9.64765 12.4808 9.36403 12.0522 8.9807C11.2858 8.27735 10.6885 7.40973 10.3049 6.44282C9.91959 5.55257 9.64054 4.68889 9.25521 3.93151C8.81334 2.89622 8.01098 2.05634 6.99695 1.56765C5.98293 1.07897 4.82607 0.974642 3.74097 1.27404C3.16462 1.41933 2.62589 1.6859 2.16075 2.05594C1.69561 2.42599 1.31477 2.89102 1.04364 3.41996C0.610002 4.23627 0.403487 5.15404 0.445698 6.07742C0.462342 6.66905 0.588506 7.25247 0.817762 7.79813C0.970566 8.18346 1.07686 8.37613 1.04364 8.40271C1.01043 8.42928 0.850974 8.26318 0.62509 7.89778C0.298973 7.3528 0.0970721 6.74258 0.0337932 6.11063C-0.0934455 5.09968 0.0725961 4.07346 0.512138 3.1542C0.79995 2.52884 1.21882 1.97266 1.74037 1.52332C2.26192 1.07399 2.87396 0.742013 3.53502 0.549886C4.34237 0.314234 5.19223 0.262331 6.02226 0.397987C6.85229 0.533642 7.64143 0.85342 8.33175 1.33384C9.08289 1.89515 9.68508 2.63192 10.0857 3.47975C10.5175 4.31021 10.8231 5.18716 11.2018 6.01762C11.536 6.84506 12.054 7.58567 12.7166 8.18347C13.0189 8.47409 13.3917 8.68086 13.7983 8.78339C14.2049 8.88592 14.6313 8.88064 15.0352 8.7681C15.9067 8.44143 16.6499 7.84273 17.1545 7.06068C17.7325 6.2568 18.1843 5.28018 18.8155 4.33678C19.1365 3.84764 19.5182 3.40117 19.9515 3.00804C20.4081 2.61118 20.9387 2.30862 21.5128 2.11779C22.1052 1.91517 22.7422 1.88068 23.3531 2.01814C23.9729 2.17131 24.5187 2.53834 24.8944 3.05455C25.5986 3.99795 25.8378 5.04765 26.4092 5.5725C26.6685 5.83263 27.0128 5.99065 27.3791 6.01762C27.7827 6.02071 28.1821 5.9345 28.5484 5.76517C29.3507 5.36762 30.1293 4.92396 30.8804 4.43644C31.658 3.99071 32.4823 3.632 33.3385 3.36681C34.8537 2.91365 36.4126 2.62192 37.9891 2.49649C40.8459 2.25731 43.1379 2.18423 44.7324 2.1045C45.5574 2.02614 46.3885 2.03952 47.2105 2.14437Z" fill="#034833"/>
                                <path d="M45.4762 6.2697C45.4231 6.13018 46.1406 5.7382 47.2235 5.08712C47.7683 4.76158 48.4127 4.36296 49.1036 3.89126C49.4491 3.65873 49.768 3.39963 50.1666 3.13388C50.3373 3.0178 50.4954 2.88421 50.6383 2.73527C50.7579 2.61795 50.8527 2.47789 50.9173 2.32336C50.9506 2.19713 50.9173 2.20377 50.9173 2.15726C50.821 2.06916 50.7009 2.01139 50.5719 1.99117L49.283 1.64571C48.4592 1.41982 47.7218 1.20058 47.1039 0.981341C45.8682 0.582721 45.1108 0.263819 45.1573 0.124302C45.2038 -0.0152149 46.001 0.0379361 47.2833 0.250534C47.9476 0.356832 48.6784 0.502993 49.5155 0.675728L50.8443 0.968051C51.184 1.02987 51.4955 1.19726 51.7345 1.4464C51.8826 1.61431 51.9774 1.82242 52.0069 2.04432C52.0341 2.24825 52.0113 2.45574 51.9405 2.6489C51.8291 2.94985 51.6521 3.2222 51.4223 3.44614C51.235 3.63879 51.0254 3.80831 50.7978 3.95105C50.4124 4.23009 50.0205 4.47591 49.6484 4.70179C48.9845 5.09883 48.2916 5.44528 47.5756 5.7382C46.3399 6.25641 45.5294 6.40257 45.4762 6.2697Z" fill="#034833"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_3795_143">
                                <rect width="52" height="9.86585" fill="white" transform="translate(0 0.0664062)"/>
                                </clipPath>
                                </defs>
                            </svg>                                
                        </span>
                        <h2 class="section-title2__wrapper-title  wow fadeInLeft animated" data-wow-delay=".3s">Adventure Thrills and <br> Excitement Await</h2>
                    </div>
                    <div class="section-title2__button wow fadeInLeft animated" data-wow-delay=".4s">
                        <a href="/blogs">All Blogs <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="row hm-blog-grid">
                <?php if ($mainBlog): 
                    $mainUrl = !empty($mainBlog['permalink_path']) ? $mainBlog['permalink_path'] : (!empty($mainBlog['slug']) ? '/blog/' . $mainBlog['slug'] : '#');
                    $mainImg = !empty($mainBlog['featured_image']) ? $mainBlog['featured_image'] : 'https://dummyimage.com/1200x630';
                    $mainDate = !empty($mainBlog['published_at']) ? date('F j, Y', strtotime($mainBlog['published_at'])) : '';
                    $mainAuthor = !empty($mainBlog['author_name']) ? $mainBlog['author_name'] : 'admin';
                ?>
                <div class="col-xl-4 hm-blog-card">
                    <div class="latest-blog2__thumb wow fadeInLeft animated" data-wow-delay=".2s">
                        <a href="<?= htmlspecialchars($mainUrl) ?>">
                            <img src="<?= htmlspecialchars($mainImg) ?>" alt="<?= htmlspecialchars($mainBlog['title'] ?? '') ?>">
                        </a>
                    </div>
                    <div class="latest-blog2__content wow fadeInLeft animated" data-wow-delay=".3s">
                        <div class="latest-blog2__content-meta mb-20">
                            <ul>
                                <?php if ($mainDate): ?>
                                    <li><span><i class="fa-solid fa-calendar-days"></i><?= htmlspecialchars($mainDate) ?></span></li>
                                <?php endif; ?>
                                <li><a href="<?= htmlspecialchars($mainUrl) ?>"><i class="fa-regular fa-user"></i>By <?= htmlspecialchars($mainAuthor) ?></a></li>
                            </ul>
                        </div>
                        <h3 class="latest-blog2__content-title mb-20"><a href="<?= htmlspecialchars($mainUrl) ?>"><?= htmlspecialchars($mainBlog['title'] ?? '') ?></a></h3>
                        <p><?= htmlspecialchars($mainBlog['excerpt'] ?? '') ?></p>
                        <a href="<?= htmlspecialchars($mainUrl) ?>" class="latest-blog2__content-btn">Read More <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($sideBlogs)): ?>
                <div class="col-xl-8 hm-blog-side-grid">
                    <?php foreach ($sideBlogs as $index => $sideBlog): 
                        $sideUrl = !empty($sideBlog['permalink_path']) ? $sideBlog['permalink_path'] : (!empty($sideBlog['slug']) ? '/blog/' . $sideBlog['slug'] : '#');
                        $sideImg = !empty($sideBlog['featured_image']) ? $sideBlog['featured_image'] : 'https://dummyimage.com/1200x630';
                        $sideDate = !empty($sideBlog['published_at']) ? date('F j, Y', strtotime($sideBlog['published_at'])) : '';
                        $sideAuthor = !empty($sideBlog['author_name']) ? $sideBlog['author_name'] : 'admin';
                        $mtClass = ($index > 0) ? ' mt-30' : '';
                        $wowDelay = ($index > 0) ? '.5s' : '.4s';
                    ?>
                    <div class="latest-blog2__right-content<?= $mtClass ?> wow fadeInLeft animated" data-wow-delay="<?= $wowDelay ?>">
                        <div class="latest-blog2__right-content-img">
                            <a href="<?= htmlspecialchars($sideUrl) ?>">
                                <img src="<?= htmlspecialchars($sideImg) ?>" alt="<?= htmlspecialchars($sideBlog['title'] ?? '') ?>">
                            </a>
                        </div>
                        <div class="latest-blog2__right-content-text">
                            <div class="latest-blog2__right-content-text-meta">
                                <ul>
                                    <?php if ($sideDate): ?>
                                        <li><span><i class="fa-solid fa-calendar-days"></i><?= htmlspecialchars($sideDate) ?></span></li>
                                    <?php endif; ?>
                                    <li><a href="<?= htmlspecialchars($sideUrl) ?>"><i class="fa-regular fa-user"></i>By <?= htmlspecialchars($sideAuthor) ?></a></li>
                                </ul>
                            </div>
                            <h3 class="latest-blog2__content-title mb-20"><a href="<?= htmlspecialchars($sideUrl) ?>"><?= htmlspecialchars($sideBlog['title'] ?? '') ?></a></h3>
                            <p><?= htmlspecialchars($sideBlog['excerpt'] ?? '') ?></p>
                            <a href="<?= htmlspecialchars($sideUrl) ?>" class="latest-blog2__right-content-text-btn">Read More <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

