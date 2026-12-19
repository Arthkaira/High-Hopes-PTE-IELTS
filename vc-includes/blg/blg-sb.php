<?php
declare(strict_types=1);

$vcBlgContext = vcBlgContext();
$vcBlgRecentPosts = isset($vcBlgContext['recent_posts']) && is_array($vcBlgContext['recent_posts']) ? $vcBlgContext['recent_posts'] : array();
$vcBlgCategories = isset($vcBlgContext['categories']) && is_array($vcBlgContext['categories']) ? $vcBlgContext['categories'] : array();
$vcBlgTags = isset($vcBlgContext['tags']) && is_array($vcBlgContext['tags']) ? $vcBlgContext['tags'] : array();
$vcBlgCurrentPost = isset($vcBlgContext['post']) && is_array($vcBlgContext['post']) ? $vcBlgContext['post'] : null;

if (empty($vcBlgCategories)) {
    $vcBlgCategories = array(
        array('name' => 'PTE Academic', 'total' => 5),
        array('name' => 'IELTS Coaching', 'total' => 4),
        array('name' => 'NAATI CCL', 'total' => 3),
        array('name' => 'Visa & Migration', 'total' => 3),
        array('name' => 'Exam Preparation', 'total' => 2),
    );
}
?>

<div class="col-xl-4 col-lg-5">
    <div class="sidebar" style="display: flex; flex-direction: column; gap: 20px;">

        <div class="sidebar__single" style="background: #f8fafc; padding: 24px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
            <h3 class="sidebar__title" style="font-size: 19px; font-weight: 700; color: #162B4D; margin-bottom: 16px; border-bottom: 2px solid #E5232B; padding-bottom: 6px; display: inline-block;">Categories</h3>
            <div class="vc-blog-category-list" style="margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px;">
                <?php foreach ($vcBlgCategories as $vcBlgCategory) : ?>
                    <a href="/blogs" class="vc-blog-category-item" style="display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: #ffffff; border-radius: 8px; color: #162B4D; text-decoration: none; font-weight: 600; font-size: 14px; border: 1px solid #e8f0f6; box-shadow: 0 2px 5px rgba(0,0,0,0.02); transition: all 0.2s ease;">
                        <span style="display: inline-flex; align-items: center; gap: 8px; color: #162B4D; font-weight: 600;">
                            <i class="fas fa-folder" style="color: #E5232B;"></i>
                            <?php echo vcBlgEsc((string) ($vcBlgCategory['name'] ?? 'General')); ?>
                        </span>
                        <span style="background: #fde8e9; color: #E5232B; font-size: 12px; font-weight: 700; padding: 2px 10px; border-radius: 12px; display: inline-block;">
                            <?php echo (int) ($vcBlgCategory['total'] ?? 1); ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($vcBlgRecentPosts !== array()) : ?>
            <div class="sidebar__single" style="background: #f8fafc; padding: 24px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                <h3 class="sidebar__title" style="font-size: 19px; font-weight: 700; color: #162B4D; margin-bottom: 16px; border-bottom: 2px solid #E5232B; padding-bottom: 6px; display: inline-block;">Recent Posts</h3>
                <div class="vc-blog-recent-list" style="display: flex; flex-direction: column; gap: 12px;">
                    <?php foreach ($vcBlgRecentPosts as $vcBlgRecentPost) : ?>
                        <?php
                        $sidebarImage = '';
                        if (!empty($vcBlgRecentPost['featured_image_raw'])) {
                            $sidebarImage = (string)$vcBlgRecentPost['featured_image_raw'];
                        } elseif (!empty($vcBlgRecentPost['featured_image'])) {
                            $sidebarImage = (string)$vcBlgRecentPost['featured_image'];
                        } elseif (!empty($vcBlgRecentPost['primary_image'])) {
                            $sidebarImage = (string)$vcBlgRecentPost['primary_image'];
                        }
                        if ($sidebarImage === '' || strpos($sidebarImage, 'home-4/blog-4-img-1') !== false || strpos($sidebarImage, 'uniko') !== false || strpos($sidebarImage, 'loan') !== false) {
                            $sidebarImage = '/assets/imgs/blog/blog-details/blog-details-top-img.png';
                        }
                        $postTitle = (string) ($vcBlgRecentPost['title'] ?? 'Blog Post');
                        $postUrl = (string) ($vcBlgRecentPost['read_path'] ?? '/blog');
                        ?>
                        <div style="display: flex; align-items: center; gap: 12px; padding: 10px; background: #ffffff; border-radius: 8px; border: 1px solid #e8f0f6;">
                            <?php if ($sidebarImage !== '') : ?>
                                <div style="flex: 0 0 65px; width: 65px; height: 65px; overflow: hidden; border-radius: 6px;">
                                    <a href="<?php echo vcBlgEsc($postUrl); ?>">
                                        <img src="<?php echo vcBlgEsc($sidebarImage); ?>" alt="<?php echo vcBlgEsc($postTitle); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div style="flex: 1; min-width: 0;">
                                <?php if (($vcBlgRecentPost['display_date_label'] ?? '') !== '') : ?>
                                    <span style="font-size: 11px; color: #E5232B; font-weight: 600; display: block; margin-bottom: 3px;">
                                        <i class="far fa-calendar-alt" style="margin-right: 4px; color: #E5232B;"></i><?php echo vcBlgEsc((string) $vcBlgRecentPost['display_date_label']); ?>
                                    </span>
                                <?php endif; ?>
                                <h3 style="margin: 0; font-size: 13px; font-weight: 700; line-height: 1.35;">
                                    <a href="<?php echo vcBlgEsc($postUrl); ?>" style="color: #162B4D; text-decoration: none; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        <?php echo vcBlgEsc($postTitle); ?>
                                    </a>
                                </h3>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($vcBlgTags !== array()) : ?>
            <div class="sidebar__single" style="background: #f8fafc; padding: 24px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                <h3 class="sidebar__title" style="font-size: 19px; font-weight: 700; color: #162B4D; margin-bottom: 16px; border-bottom: 2px solid #E5232B; padding-bottom: 6px; display: inline-block;">Popular Tags</h3>
                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <?php foreach ($vcBlgTags as $vcBlgTag) : ?>
                        <a href="/blogs" style="font-size: 12px; font-weight: 600; color: #475569; background: #ffffff; padding: 6px 14px; border-radius: 16px; border: 1px solid #e2e8f0; text-decoration: none; transition: all 0.2s ease;">
                            #<?php echo vcBlgEsc((string) ($vcBlgTag['name'] ?? '')); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="sidebar__single" style="background: linear-gradient(135deg, #162B4D 0%, #0c1c36 100%); border-left: 4px solid #E5232B; padding: 26px 24px; border-radius: 16px; color: #ffffff; box-shadow: 0 10px 25px rgba(22,43,77,0.12);">
            <h3 style="font-size: 19px; font-weight: 700; color: #ffffff; margin-bottom: 12px; line-height: 1.3;">Need PTE or IELTS Coaching?</h3>
            <p style="font-size: 13.5px; line-height: 1.6; color: rgba(255,255,255,0.85); margin-bottom: 20px;">
                Achieve your desired score with High Hopes PTE & IELTS expert trainers in Canning Vale, WA.
            </p>
            <a href="/contact" class="rr-btn" style="background-color: #E5232B; color: #ffffff; border: none; border-radius: 8px; padding: 12px 24px; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(229,35,43,0.3);">
                Get Free Consultation <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

    </div>
</div>