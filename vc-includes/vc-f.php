<style>
    .professional-footer {
        background: #162B4D !important;
        color: rgba(255, 255, 255, 0.78);
    }

    .professional-footer .pf-container {
        max-width: 1320px;
        margin: 0 auto;
        padding: 0 30px;
    }

    .professional-footer .pf-main {
        padding: 72px 0 58px;
    }

    .professional-footer .pf-grid {
        display: grid;
        grid-template-columns: 1.45fr 0.8fr 0.9fr 1.35fr;
        gap: 48px;
    }

    .professional-footer .pf-brand-logo {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 18px;
        margin-bottom: 22px;
        background: #ffffff;
        border-radius: 14px;
    }

    .professional-footer .pf-brand-logo img {
        display: block;
        width: 170px;
        height: auto;
        max-height: 120px;
        object-fit: contain;
    }

    .professional-footer .pf-description {
        max-width: 310px;
        margin: 0 0 22px;
        color: rgba(255, 255, 255, 0.72);
        font-size: 15px;
        line-height: 1.75;
    }

    .professional-footer .pf-title {
        margin: 5px 0 24px;
        color: #ffffff;
        font-size: 19px;
        font-weight: 700;
    }

    .professional-footer .pf-links,
    .professional-footer .pf-contact-list {
        display: grid;
        gap: 14px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .professional-footer .pf-links a,
    .professional-footer .pf-contact-list a {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: rgba(255, 255, 255, 0.76);
        font-size: 15px;
        line-height: 1.5;
        text-decoration: none;
        transition: color 0.25s ease, transform 0.25s ease;
    }

    .professional-footer .pf-links a::before {
        content: "›";
        color: #E5232B;
        font-family: Arial, sans-serif;
        font-size: 19px;
        font-weight: 700;
        line-height: 1;
    }

    .professional-footer .pf-links a:hover,
    .professional-footer .pf-contact-list a:hover {
        color: #ffffff;
        transform: translateX(3px);
    }

    .professional-footer .pf-contact-list li {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .professional-footer .pf-contact-list i {
        width: 18px;
        margin-top: 4px;
        color: #E5232B;
        text-align: center;
    }

    .professional-footer .pf-contact-list span {
        color: rgba(255, 255, 255, 0.76);
        font-size: 15px;
        line-height: 1.55;
    }

    .professional-footer .pf-social {
        display: flex;
        gap: 10px;
    }

    .professional-footer .pf-social a {
        display: inline-flex;
        width: 40px;
        height: 40px;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        color: #ffffff;
        font-size: 16px;
        text-decoration: none;
        transition: all 0.25s ease;
    }

    .professional-footer .pf-social a:hover {
        border-color: #E5232B;
        background: #E5232B;
        transform: translateY(-3px);
    }

    .professional-footer .pf-cta {
        margin-top: 24px;
        padding: 20px 22px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.06);
    }

    .professional-footer .pf-cta p {
        margin: 0 0 14px;
        color: rgba(255, 255, 255, 0.72);
        font-size: 14px;
        line-height: 1.55;
    }

    .professional-footer .pf-cta a {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #ffffff;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
    }

    .professional-footer .pf-cta a i {
        color: #E5232B;
    }

    .professional-footer .pf-bottom {
        border-top: 1px solid rgba(255, 255, 255, 0.15);
        padding: 22px 0;
    }

    .professional-footer .pf-bottom-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .professional-footer .pf-bottom p,
    .professional-footer .pf-bottom a {
        margin: 0;
        color: rgba(255, 255, 255, 0.62);
        font-size: 13px;
        text-decoration: none;
    }

    .professional-footer .pf-legal {
        display: flex;
        gap: 22px;
    }

    .professional-footer .pf-bottom a:hover {
        color: #ffffff;
    }

    @media (max-width: 991px) {
        .professional-footer .pf-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 38px 30px;
        }
    }

    @media (max-width: 575px) {
        .professional-footer .pf-container {
            padding: 0 20px;
        }

        .professional-footer .pf-main {
            padding: 52px 0 42px;
        }

        .professional-footer .pf-grid {
            grid-template-columns: 1fr;
            gap: 32px;
        }

        .professional-footer .pf-legal {
            width: 100%;
            justify-content: flex-start;
        }
    }
</style>

<footer class="professional-footer">
    <div class="pf-main">
        <div class="pf-container">
            <div class="pf-grid">
                <div class="pf-brand">
                    <a class="pf-brand-logo" href="/" aria-label="High Hopes PTE IELTS home">
                        <img src="/assets/imgs/logo/logo.webp" alt="High Hopes PTE IELTS">
                    </a>
                    <p class="pf-description">Helping students achieve their target scores in PTE, IELTS and NAATI through expert coaching and personalised guidance.</p>
                   <div class="pf-social" aria-label="Social media links">
                        <a href="https://www.facebook.com/highhopesptenielts/" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://www.instagram.com/highhopes.pte" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>

                <div class="pf-column">
                    <h4 class="pf-title">Quick Links</h4>
                    <ul class="pf-links">
                        <!--<li><a href="/">Home</a></li>-->
                        <li><a href="/about">About Us</a></li>
                        <li><a href="/courses">Courses</a></li>
                        <li><a href="/blogs">Blogs</a></li>
                        <li><a href="/contact">Contact Us</a></li>
                    </ul>
                </div>

                <div class="pf-column">
                    <h4 class="pf-title">Our Courses</h4>
                    <ul class="pf-links">
                        <li><a href="/course/pte">PTE Coaching</a></li>
                        <li><a href="/course/ielts">IELTS Coaching</a></li>
                        <li><a href="/course/naati-ccl">NAATI CCL</a></li>
                        <!--<li><a href="/courses">Mock Tests</a></li>-->
                        <li><a href="/contact">Free Demo Class</a></li>
                    </ul>
                </div>

                <div class="pf-column">
                    <h4 class="pf-title">Get In Touch</h4>
                    <ul class="pf-contact-list">
                        <li><i class="fa-solid fa-location-dot"></i><span>Suite 18/2 Batman Rd,<br>Canning Vale WA 6155</span></li>
                        <li><i class="fa-solid fa-phone"></i><a href="tel:0431549455">0431 &nbsp; 549 &nbsp; 455</a></li>
                        <li><i class="fa-solid fa-envelope"></i><a href="mailto:info@highhopesptenielts.com.au">info@highhopesptenielts.com.au</a></li>
                    </ul>
                    <div class="pf-cta">
                        <p>Need help choosing the right course?</p>
                        <a href="/contact">Talk to our team <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="pf-bottom">
        <div class="pf-container pf-bottom-inner">
            <p>&copy; <a href="/">High Hopes</a> <?php echo date('Y'); ?>. All Rights Reserved.</p>
            <div class="footer__crafted">
                <script src="https://arthkaira.com/crf/ak-footer.js"></script>
            </div>
            <div class="pf-legal">
                <a href="/term-and-condition">Term &amp; Conditions</a>
                <a href="/privacy-policy">Privacy Policy</a>
            </div>
        </div>
    </div>
</footer>
