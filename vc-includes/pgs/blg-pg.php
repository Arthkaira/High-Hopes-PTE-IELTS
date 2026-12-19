<?php
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;
$offset = ($page - 1) * $perPage;

$totalBlogs = 0;
$totalPages = 0;
$vcBlgPgPosts = [];

try {
    // Total published blogs
    $totalStmt = vc_db()->prepare("
        SELECT COUNT(*)
        FROM vc_blg
        WHERE status = 'published'
    ");
    $totalStmt->execute();

    $totalBlogs = (int)$totalStmt->fetchColumn();
    $totalPages = (int)ceil($totalBlogs / $perPage);

    // Fetch blogs
    $stmt = vc_db()->prepare("
        SELECT
            id,
            title,
            slug,
            permalink_path,
            excerpt,
            featured_image,
            featured_image_alt,
            published_at,
            category_name
        FROM vc_blg
        WHERE status = 'published'
        ORDER BY published_at DESC
        LIMIT :limit OFFSET :offset
    ");

    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $vcBlgPgPosts[] = [
            'title'      => $row['title'],
            'url'        => !empty($row['permalink_path']) ? $row['permalink_path'] : (!empty($row['slug']) ? '/blog/' . $row['slug'] : '#'),
            'image'      => !empty($row['featured_image']) ? $row['featured_image'] : 'assets/imgs/home-4/blog-4-img-1.png',
            'image_alt'  => !empty($row['featured_image_alt']) ? $row['featured_image_alt'] : $row['title'],
            'date_label' => !empty($row['published_at'])
                ? date('d M, Y', strtotime($row['published_at']))
                : '',
            'category'   => !empty($row['category_name']) ? $row['category_name'] : 'Blog',
            'excerpt'    => $row['excerpt'],
        ];
    }
} catch (Throwable $e) {
    error_log('Blog DB error: ' . $e->getMessage());
}
?>

<section class="blog-4__area section-space-top section-space-bottom">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="section-title2 text-center mb-60 mb-xs-30">
                    <!--<div class="section-title2__wrapper text-center">-->
                    <!--    <span class="section-title2__wrapper-subtitle wow fadeInLeft animated" data-wow-delay=".2s">Our Blog &amp; Insights</span>-->
                    <!--    <h2 class="section-title2__wrapper-title wow fadeInLeft animated" data-wow-delay=".3s">Latest Articles &amp; Updates</h2>-->
                    <!--</div>-->
                </div>
            </div>
        </div>

        <div class="row mb-minus-30">
            <?php if (!empty($vcBlgPgPosts)): ?>
                <?php foreach ($vcBlgPgPosts as $post): ?>
                    <div class="col-xl-4 col-lg-4 col-md-6 col-sm-12">
                        <div class="blog-4__item mb-30 white-bg" style="border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.06); transition: all 0.3s ease; height: calc(100% - 30px); display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <div class="blog-4__item-thumb" style="border-radius: 16px 16px 0 0; overflow: hidden; position: relative; max-height: 240px;">
                                    <a href="<?= htmlspecialchars($post['url']) ?>" style="display: block;">
                                        <img src="<?= htmlspecialchars($post['image']) ?>" alt="<?= htmlspecialchars($post['image_alt']) ?>" style="width: 100%; height: 240px; object-fit: cover;">
                                    </a>
                                    <?php if (!empty($post['date_label'])): ?>
                                        <div class="blog-4__item-thumb-text">
                                            <span><?= htmlspecialchars($post['date_label']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="blog-4__item-content" style="padding: 25px;">
                                    <?php if (!empty($post['category'])): ?>
                                        <div class="blog-4__item-content-wrap mb-15">
                                            <div class="blog-4__item-content-wrap-cta">
                                                <div class="bullet"></div>
                                                <div class="title"><?= htmlspecialchars($post['category']) ?></div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <h3 class="blog-4__item-content-title mb-15" style="font-size: 20px; line-height: 1.4;">
                                        <a href="<?= htmlspecialchars($post['url']) ?>"><?= htmlspecialchars($post['title']) ?></a>
                                    </h3>
                                    <?php if (!empty($post['excerpt'])): ?>
                                        <p style="font-size: 14px; color: #666; line-height: 1.6; margin-bottom: 20px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                            <?= htmlspecialchars($post['excerpt']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="padding: 0 25px 25px 25px;">
                                <a class="blog-4__item-content-btn" href="<?= htmlspecialchars($post['url']) ?>">Read More <i class="fa-sharp fa-regular fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div style="padding: 60px 20px; background: #ffffff; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                        <i class="fa-regular fa-newspaper" style="font-size: 48px; color: #cbd5e1; margin-bottom: 15px;"></i>
                        <h4 style="color: #162B4D;">No Blogs Published Yet</h4>
                        <p style="color: #64748b; max-width: 400px; margin: 10px auto 0 auto;">Check back soon for latest insights, updates, and news!</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="row mt-50">
                <div class="col-12">
                    <div class="basic-pagination text-center" style="display: flex; justify-content: center; align-items: center; gap: 8px;">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>" class="prev" style="padding: 10px 18px; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; color: #162B4D; font-weight: 600; text-decoration: none; transition: all 0.2s;"><i class="fa-solid fa-arrow-left"></i> Prev</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?= $i ?>" style="padding: 10px 18px; border-radius: 8px; border: 1px solid #e2e8f0; background: <?= $i === $page ? '#e32828' : '#fff' ?>; color: <?= $i === $page ? '#fff' : '#162B4D' ?>; font-weight: 600; text-decoration: none; transition: all 0.2s;"><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>" class="next" style="padding: 10px 18px; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; color: #162B4D; font-weight: 600; text-decoration: none; transition: all 0.2s;">Next <i class="fa-solid fa-arrow-right"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>