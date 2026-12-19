<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once __DIR__ . '/../vc-includes/blg/blg-h.php';

$vcBlgPageContext = vcBlgContext();
if (empty($vcBlgPageContext['request_slug'])) {
    header('Location: /blogs', true, 301);
    exit;
}
$vcBlgPageTitle = trim((string) ($vcBlgPageContext['breadcrumb_title'] ?? 'Blog Article'));
$GLOBALS['vcSkipDefaultSeoMeta'] = true;
?>
<!doctype html>
<html class="no-js" lang="en">

<head>
    <?php require_once __DIR__ . '/../vc-includes/aly/hc-aly.php'; ?>
    <?php require_once __DIR__ . '/../vc-includes/vc-hLnk.php'; ?>
    <?php //require_once __DIR__ . '/../vc-includes/seo/blg-seo.php'; ?>
    <?php require_once __DIR__ . '/../vc-includes/shm/glb-shm.php'; ?>
    <?php //require_once __DIR__ . '/../vc-includes/shm/blg-shm.php'; ?>
    <?php require_once __DIR__ . '/../vc-includes/snip/g-head.php'; ?>
    <?php vcBlgRenderHead($vcBlgPageContext); ?>
    <?php require_once __DIR__ . '/../vc-includes/seo/h-ext.php'; ?>
</head>

<body>
    <?php require_once __DIR__ . '/../vc-includes/snip/g-body.php'; ?>
    <?php if (is_file(__DIR__ . '/../vc-includes/vc-preLdr.php')) { require_once __DIR__ . '/../vc-includes/vc-preLdr.php'; } ?>

    <?php require_once __DIR__ . '/../vc-includes/vc-h.php'; ?>

    <main>
        <div class="breadcrumb__area dark-green breadcrumb-space overflow-hidden custom-width position-relative z-1" data-background="/assets/imgs/breadcrumb/breadcrumb.png">
            <div class="container">
                <div class="row align-items-center justify-content-between">
                    <div class="col-12">
                        <div class="breadcrumb__content">
                            <div class="breadcrumb__title-wrapper mb-15 mb-sm-10 mb-xs-5">
                                <h1 class="breadcrumb__title color-white wow fadeInLeft animated" data-wow-delay=".2s">Blog Details</h1>
                            </div>
                            <div class="breadcrumb__menu wow fadeInLeft animated" data-wow-delay=".3s">
                                <nav>
                                    <ul>
                                        <li><span><a href="/">Home</a></span></li>
                                        <li><span><a href="/blogs">Blogs</a></span></li>
                                        <li class="active"><span><?= htmlspecialchars($vcBlgPageTitle) ?></span></li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php require_once __DIR__ . '/../vc-includes/blg/blg-p.php'; ?>
    </main>

    <?php require_once __DIR__ . '/../vc-includes/vc-f.php'; ?>
    <?php require_once __DIR__ . '/../vc-includes/vc-fLnk.php'; ?>
</body>
</html>

