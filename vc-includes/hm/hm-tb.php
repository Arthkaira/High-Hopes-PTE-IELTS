<style>
    .ntb-offers {
        --ntb-navy: #162b4d;
        --ntb-red: #e5232b;
        --ntb-muted: #718198;
        padding: 76px 0 86px;
        background: #f7f9fa;
        font-family: var(--rr-ff-body);
    }
    .ntb-offers h2,
    .ntb-offers h3,
    .ntb-offers h4,
    .ntb-offers a {
        font-family: var(--rr-ff-heading);
    }
    .ntb-heading { margin-bottom: 38px; }   
    .ntb-heading small {
        display: block;
        margin-bottom: 10px;
        color: var(--ntb-navy);
        font-size: 14px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }
    .ntb-heading h2 {
        margin: 0;
        color: var(--ntb-navy);
        font-size: clamp(36px, 4vw, 56px);
        font-weight: 800;
        line-height: 1.08;
    }
    .ntb-heading h2 span { color: var(--ntb-red); }
    .ntb-grid { row-gap: 18px; }
    .ntb-grid > [class*="col-"] { display: flex; }
    .ntb-card {
        position: relative;
        width: 100%;
        min-height: 365px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        padding: 24px;
        border: 1px solid #dbe4eb;
        border-radius: 18px;
        background: #ffffff;
        box-shadow: 0 7px 18px rgba(22, 43, 77, .035);
        transition: transform .25s ease, border-color .25s ease, box-shadow .25s ease;
    }
    .ntb-card::before {
        content: "";
        position: absolute;
        width: 145px;
        height: 145px;
        top: -91px;
        right: -49px;
        border: 20px solid rgba(229, 35, 43, .09);
        border-radius: 50%;
    }
    .ntb-card:hover {
        transform: translateY(-4px);
        border-color: rgba(229, 35, 43, .45);
        box-shadow: 0 13px 26px rgba(22, 43, 77, .09);
    }
    .ntb-card-head {
        position: relative;
        z-index: 1;
        display: grid;
        grid-template-columns: 84px minmax(0, 1fr) 24px;
        align-items: center;
        gap: 17px;
    }
    .ntb-price {
        width: 84px;
        height: 84px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--ntb-red);
        border-radius: 50%;
        background: var(--ntb-navy);
        color: #ffffff;
        font-size: 20px;
        font-weight: 800;
    }
    .ntb-card h3 {
        margin: 0 0 4px;
        color: var(--ntb-navy);
        font-size: 17px;
        font-weight: 800;
        line-height: 1.2;
    }
    .ntb-card-head p {
        margin: 0;
        color: var(--ntb-muted);
        font-size: 13px;
        line-height: 1.35;
    }
    .ntb-arrow {
        color: var(--ntb-red) !important;
        font-size: 18px;
        text-decoration: none !important;
        transition: transform .2s ease, color .2s ease;
    }
    .ntb-arrow:hover { color: var(--ntb-navy) !important; transform: translateX(3px); }
    .ntb-details {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        flex: 1;
        margin: 22px 0 20px;
        padding-top: 17px;
        border-top: 1px solid #e8eef3;
    }
    .ntb-details-title {
        margin-bottom: 8px;
        color: var(--ntb-navy);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        text-align: left;
    }
    .ntb-modes-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    @media (max-width: 991px) {
        .ntb-modes-grid {
            grid-template-columns: 1fr;
        }
    }
    .ntb-mode-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 12px;
        background: #f5f7f9;
        border: 1px solid #e8eef3;
        transition: all 0.2s ease;
    }
    .ntb-mode-item:hover {
        background: #ffffff;
        border-color: rgba(229, 35, 43, 0.2);
        box-shadow: 0 4px 12px rgba(22, 43, 77, 0.04);
    }
    .ntb-mode-icon {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-size: 14px;
        flex-shrink: 0;
    }
    .ntb-mode-item.online .ntb-mode-icon {
        background: rgba(22, 43, 77, 0.06);
        color: var(--ntb-navy);
    }
    .ntb-mode-item.f2f .ntb-mode-icon {
        background: rgba(229, 37, 43, 0.07);
        color: var(--ntb-red);
    }
    .ntb-mode-text {
        display: flex;
        flex-direction: column;
        text-align: left;
    }
    .ntb-mode-text strong {
        color: var(--ntb-navy);
        font-size: 12px;
        font-weight: 800;
        line-height: 1.2;
    }
    .ntb-mode-text span {
        color: var(--ntb-muted);
        font-size: 10px;
        line-height: 1.2;
        margin-top: 1px;
    }
    .ntb-button {
        position: relative;
        z-index: 1;
        display: block;
        width: 100%;
        padding: 12px 18px;
        border: 1px solid var(--ntb-red);
        border-radius: 9px;
        background: var(--ntb-red);
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 800;
        text-align: center;
        text-decoration: none !important;
        transition: background .2s ease, border-color .2s ease, transform .2s ease;
    }
    .ntb-button:hover {
        border-color: var(--ntb-navy);
        background: var(--ntb-navy);
        color: #ffffff !important;
        transform: translateY(-2px);
    }
    .ntb-button i { margin-left: 6px; }
    @media (max-width: 575px) {
        .ntb-offers { padding: 50px 0 58px; }
        .ntb-heading { margin-bottom: 28px; }
        .ntb-card { min-height: 0; padding: 20px; }
        .ntb-card-head { grid-template-columns: 72px minmax(0, 1fr) 22px; gap: 13px; }
        .ntb-price { width: 72px; height: 72px; font-size: 16px; }
    }
</style>

<?php
// Determine column classes dynamically based on the current page to ensure pixel-perfect visual balance
$is_home = !isset($current_course);
$is_pte = isset($current_course) && $current_course === 'pte';
$is_naati = isset($current_course) && $current_course === 'naati';

$col_class_1_2_3 = "col-12 col-md-6 col-lg-4";
$col_class_blast = $is_pte ? "col-12 col-md-6 col-lg-6" : "col-12 col-md-6 col-lg-4";
$col_class_combo = ($is_pte || $is_naati) ? "col-12 col-md-6 col-lg-6" : "col-12 col-md-6 col-lg-4";
$col_class_naati = $is_naati ? "col-12 col-md-6 col-lg-6" : "col-12 col-md-6 col-lg-4";

// Determine the title of the standard cards dynamically based on the current course
$card_title_1_2_3 = "PTE OR IELTS";
if (isset($current_course)) {
    if ($current_course === 'pte') {
        $card_title_1_2_3 = "PTE";
    } elseif ($current_course === 'ielts') {
        $card_title_1_2_3 = "IELTS";
    }
}
?>

<section class="ntb-offers overflow-hidden position-relative">
    <div class="container">
        <div class="ntb-heading">
            <small>Special Packages</small>
            <h2>Our Best <span>Offers</span></h2>
        </div>

        <div class="row g-4 ntb-grid justify-content-center">
            <?php if (!isset($current_course) || in_array($current_course, ['pte', 'ielts'])): ?>
            <div class="<?php echo $col_class_1_2_3; ?>">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$199</span><div><h3><?php echo $card_title_1_2_3; ?></h3><p>Crash course offer (1 week)</p></div><a class="ntb-arrow" href="/contact" aria-label="Enquire about crash course"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details">
                        <div class="ntb-details-title">Study Modes Available</div>
                        <div class="ntb-modes-grid">
                            <div class="ntb-mode-item online">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-laptop"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Online</strong>
                                    <span>Interactive live classes</span>
                                </div>
                            </div>
                            <div class="ntb-mode-item f2f">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-users"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Face-to-Face</strong>
                                    <span>In-person training</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a class="ntb-button" href="/contact">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>
            <?php endif; ?>

            <?php if (!isset($current_course) || in_array($current_course, ['pte', 'ielts'])): ?>
            <div class="<?php echo $col_class_1_2_3; ?>">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$399</span><div><h3><?php echo $card_title_1_2_3; ?></h3><p>Introductory offer (2 weeks)</p></div><a class="ntb-arrow" href="/contact" aria-label="Enquire about introductory course"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details">
                        <div class="ntb-details-title">Study Modes Available</div>
                        <div class="ntb-modes-grid">
                            <div class="ntb-mode-item online">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-laptop"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Online</strong>
                                    <span>Interactive live classes</span>
                                </div>
                            </div>
                            <div class="ntb-mode-item f2f">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-users"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Face-to-Face</strong>
                                    <span>In-person training</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a class="ntb-button" href="/contact">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>
            <?php endif; ?>

            <?php if (!isset($current_course) || in_array($current_course, ['pte', 'ielts'])): ?>
            <div class="<?php echo $col_class_1_2_3; ?>">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$549</span><div><h3><?php echo $card_title_1_2_3; ?></h3><p>Skill Boost (4 weeks)</p></div><a class="ntb-arrow" href="/contact" aria-label="Enquire about skill boost course"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details">
                        <div class="ntb-details-title">Study Modes Available</div>
                        <div class="ntb-modes-grid">
                            <div class="ntb-mode-item online">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-laptop"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Online</strong>
                                    <span>Interactive live classes</span>
                                </div>
                            </div>
                            <div class="ntb-mode-item f2f">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-users"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Face-to-Face</strong>
                                    <span>In-person training</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a class="ntb-button" href="/contact">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>
            <?php endif; ?>

            <?php if (!isset($current_course) || in_array($current_course, ['pte'])): ?>
            <div class="<?php echo $col_class_blast; ?>">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$799</span><div><h3>PTE Academic</h3><p>PTE Blast Course</p></div><a class="ntb-arrow" href="/contact" aria-label="Enquire about PTE blast course"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details">
                        <div class="ntb-details-title">Study Modes Available</div>
                        <div class="ntb-modes-grid">
                            <div class="ntb-mode-item online">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-laptop"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Online</strong>
                                    <span>Interactive live classes</span>
                                </div>
                            </div>
                            <div class="ntb-mode-item f2f">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-users"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Face-to-Face</strong>
                                    <span>In-person training</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a class="ntb-button" href="/contact">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>
            <?php endif; ?>

            <?php if (!isset($current_course) || in_array($current_course, ['pte', 'naati'])): ?>
            <div class="<?php echo $col_class_combo; ?>">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$699</span><div><h3>PTE &amp; NAATI CCL</h3><p>Combo Package</p></div><a class="ntb-arrow" href="/contact" aria-label="Enquire about combo package"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details">
                        <div class="ntb-details-title">Study Modes Available</div>
                        <div class="ntb-modes-grid">
                            <div class="ntb-mode-item online">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-laptop"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Online</strong>
                                    <span>Interactive live classes</span>
                                </div>
                            </div>
                            <div class="ntb-mode-item f2f">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-users"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Face-to-Face</strong>
                                    <span>In-person training</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a class="ntb-button" href="/contact">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>
            <?php endif; ?>

            <?php if (!isset($current_course) || in_array($current_course, ['naati'])): ?>
            <div class="<?php echo $col_class_naati; ?>">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$199</span><div><h3>NAATI CCL</h3><p>Introductory offer (Hindi/Punjabi)</p></div><a class="ntb-arrow" href="/contact" aria-label="Enquire about NAATI CCL"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details">
                        <div class="ntb-details-title">Study Modes Available</div>
                        <div class="ntb-modes-grid">
                            <div class="ntb-mode-item online">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-laptop"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Online</strong>
                                    <span>Interactive live classes</span>
                                </div>
                            </div>
                            <div class="ntb-mode-item f2f">
                                <span class="ntb-mode-icon"><i class="fa-solid fa-users"></i></span>
                                <div class="ntb-mode-text">
                                    <strong>Face-to-Face</strong>
                                    <span>In-person training</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a class="ntb-button" href="/contact">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
    (function() {
        var path = window.location.pathname;
        var newPath = '';
        if (path.indexOf('/course/') !== -1) {
            newPath = path.substring(0, path.indexOf('/course/')) + '/contact';
        } else {
            var isNn = path.indexOf('/nn/') !== -1 || path.indexOf('/nn') === 0 || path.indexOf('/nn.php') !== -1;
            var isLocal = path.indexOf('/highhope/') !== -1;
            if (isLocal) {
                newPath = '/highhope' + (isNn ? '/nn' : '') + '/contact';
            } else if (isNn) {
                newPath = '/nn/contact';
            } else {
                newPath = '/contact';
            }
        }
        if (newPath) {
            var links = document.querySelectorAll('.ntb-offers a[href*="contact"]');
            links.forEach(function(link) {
                link.href = newPath;
            });
        }
    })();
    </script>
</section>
