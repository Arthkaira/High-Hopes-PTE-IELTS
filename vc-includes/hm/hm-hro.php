<style>
    .banner__area.banner-8.banner-10,
    .banner-8.banner-10,
    .banner__area,
    .banner-8,
    .banner-10 {
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        background: transparent !important;
        background-color: transparent !important;
    }

    /* Make swiper itself full hero height */
    .banner__area.banner-8.banner-10 > .swiper,
    .banner-8__active,
    .banner-10__active {
        height: 650px !important;
        min-height: 650px !important;
        margin: 0 !important;
        padding: 0 !important;
        background: transparent !important;
    }

    /* Swiper wrapper */
    .banner-8__active .swiper-wrapper,
    .banner-10__active .swiper-wrapper {
        height: 100% !important;
    }

    /* Every slide same height */
    .banner-8__active .swiper-slide,
.banner-10__active .swiper-slide {
    height: 650px !important;
    min-height: 650px !important;
    margin: 0 !important;
    padding: 0 !important;
    background: transparent !important;
}

    /* Main hero */
    .banner__area .banner.banner__space,
.banner__area .banner-8__space,
.banner__area .banner-10__space {
    position: relative !important;

    height: 650px !important;
    min-height: 650px !important;

    margin: 0 !important;
    padding: 0 !important;

    display: flex !important;
    align-items: center !important;

    overflow: hidden !important;

    background: transparent !important;
    background-color: transparent !important;

    border: none !important;
}

    /* Hero background image */
    .banner__thumb-bg,
    .banner-8__thumb-bg,
    .banner-10__thumb-bg {
        position: absolute !important;

        top: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        left: 0 !important;

        width: 100% !important;
        height: 100% !important;

        margin: 0 !important;
        padding: 0 !important;

        background-position: center center !important;
        background-size: cover !important;
        background-repeat: no-repeat !important;

        z-index: 0 !important;
    }

    /* Dark image overlay keeps the white hero text readable on every slide. */
    .banner__thumb-bg::after,
    .banner-8__thumb-bg::after,
    .banner-10__thumb-bg::after,
    .banner-4__thumb-bg::after {
        content: "" !important;
        display: block !important;
        position: absolute !important;
        inset: 0 !important;
        background: rgba(0, 0, 0, 0.60) !important;
        z-index: 1 !important;
        pointer-events: none !important;
    }

    /* Avoid stacking a second inherited gradient over the dark overlay. */
    .banner__thumb-bg::before,
    .banner-8__thumb-bg::before,
    .banner-10__thumb-bg::before,
    .banner-4__thumb-bg::before {
        content: none !important;
        display: none !important;
        background: none !important;
        background-image: none !important;
    }

    /* Hero content stays above image */
    .banner__area .banner__content {
        position: relative !important;
        z-index: 5 !important;
    }

    /* Remove any extra bottom space from hero */
    .banner__area.banner-8.banner-10 + section,
.banner__area + section {
    margin-top: 0 !important;
    padding-top: 40px !important;
    border-top: 0 !important;
}

    /* Prevent navy background showing between sections */
    .banner__area.banner-8.banner-10::before,
    .banner__area.banner-8.banner-10::after {
        display: none !important;
        content: none !important;
    }


    /* =========================================================
       HERO ARROW POSITION
       ========================================================= */

    .banner-10__active .testimonial-10__content-button .testimonial-prev,
    .banner-8__active .testimonial-10__content-button .testimonial-prev,
    .testimonial-10__content-button .testimonial-prev {
        top: 42% !important;
        transform: translateY(-50%) !important;
    }

    .banner-10__active .testimonial-10__content-button .testimonial-next,
    .banner-8__active .testimonial-10__content-button .testimonial-next,
    .testimonial-10__content-button .testimonial-next {
        top: 57% !important;
        transform: translateY(-50%) !important;
    }


    /* =========================================================
       TABLET
       ========================================================= */

    @media (max-width: 991px) {

        .banner__area.banner-8.banner-10 > .swiper,
        .banner-8__active,
        .banner-10__active {
            height: 560px !important;
            min-height: 560px !important;
        }

        .banner-8__active .swiper-slide,
        .banner-10__active .swiper-slide {
            height: 560px !important;
            min-height: 560px !important;
        }

        .banner__area .banner.banner__space,
        .banner__area .banner-8__space,
        .banner__area .banner-10__space {
            height: 560px !important;
            min-height: 560px !important;
        }

        .banner__thumb-bg,
        .banner-8__thumb-bg,
        .banner-10__thumb-bg {
            background-position: center center !important;
        }
    }


    /* =========================================================
       MOBILE
       ========================================================= */

    @media (max-width: 575px) {

        .banner__area.banner-8.banner-10 > .swiper,
        .banner-8__active,
        .banner-10__active {
            height: 520px !important;
            min-height: 520px !important;
        }

        .banner-8__active .swiper-slide,
        .banner-10__active .swiper-slide {
            height: 520px !important;
            min-height: 520px !important;
        }

        .banner__area .banner.banner__space,
        .banner__area .banner-8__space,
        .banner__area .banner-10__space {
            height: 520px !important;
            min-height: 520px !important;
        }

        .banner__thumb-bg,
        .banner-8__thumb-bg,
        .banner-10__thumb-bg {
            background-position: center center !important;
        }

        .hero-sub-title {
            font-size: 18px !important;
        }

        .banner__title {
            font-size: 34px !important;
            line-height: 1.15 !important;
        }

        .banner__content p {
            font-size: 17px !important;
        }
    }
    
    
</style>
<section class="banner__area banner-8 banner-10 p-relative z-1 overflow-hidden">
            <div class="swiper banner-4__active banner-8__active banner-10__active p-relative">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <div class="banner banner__space banner-8__space banner-10__space">
                            <div class="banner__thumb-bg banner-8__thumb-bg banner-10__thumb-bg"
                                data-background="/assets/imgs/bc/pte-sld.png"></div>
                            <div class="container">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="banner__content p-relative z-index-1 text-center">
                                            <h5 class="hero-sub-title mb-15" style="color: #e62525; font-weight: 800; font-style: italic; letter-spacing: 1px; text-transform: uppercase; font-size: 24px;">REACH YOUR TARGET SCORE</h5>
                                            <h2 class="banner__title text-white" data-animation="pixfix-fadeInUp"
                                                data-delay="1000ms" data-duration="1200ms">PTE Coaching That <br>
                                                Builds Real Confidence
                                            </h2>
                                            <p class="h5 text-white" data-animation="pixfix-fadeInUp" data-delay="1200ms"
                                                data-duration="1400ms">Personalised strategies, mock tests and expert feedback for every PTE module.</p>
                                            <div class="banner-home-2__btn__wrapper-2 banner-10__btn-wrap"
                                                data-animation="pixfix-fadeInUp" data-delay="1400ms"
                                                data-duration="1600ms">
                                                <a href="/enquire" class="rr-btn mt-30" style="background-color: #e62525; color: #ffffff; border: none; border-radius: 50px; padding: 14px 34px; font-weight: 700; display: inline-flex; align-items: center; gap: 10px;">Explore PTE Coaching <i class="fa-solid fa-arrow-right"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="swiper-slide">
                        <div class="banner banner__space banner-8__space banner-10__space">
                            <div class="banner__thumb-bg banner-8__thumb-bg banner-10__thumb-bg"
                                data-background="/assets/imgs/bc/ielts-sld.png"></div>
                            <div class="container">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="banner__content p-relative z-index-1 text-center">
                                            <h5 class="hero-sub-title mb-15" style="color: #e62525; font-weight: 800; font-style: italic; letter-spacing: 1px; text-transform: uppercase; font-size: 24px;">IELTS PREPARATION</h5>
                                            <h2 class="banner__title text-white" data-animation="pixfix-fadeInUp"
                                                data-delay="1000ms" data-duration="1200ms">Achieve Your IELTS Goals <br>
                                                with Expert Guidance
                                            </h2>
                                            <p class="h5 text-white" data-animation="pixfix-fadeInUp" data-delay="1200ms"
                                                data-duration="1400ms">Build fluency, accuracy and exam confidence with structured IELTS coaching.</p>
                                            <div class="banner-home-2__btn__wrapper-2 banner-10__btn-wrap"
                                                data-animation="pixfix-fadeInUp" data-delay="1400ms"
                                                data-duration="1600ms">
                                                <a href="/enquire" class="rr-btn mt-30" style="background-color: #e62525; color: #ffffff; border: none; border-radius: 50px; padding: 14px 34px; font-weight: 700; display: inline-flex; align-items: center; gap: 10px;">Explore IELTS Coaching <i class="fa-solid fa-arrow-right"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="swiper-slide">
                        <div class="banner banner__space banner-8__space banner-10__space">
                            <div class="banner__thumb-bg banner-8__thumb-bg banner-10__thumb-bg"
                                data-background="/assets/imgs/bc/naati-sld.png"></div>
                            <div class="container">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="banner__content p-relative z-index-1 text-center">
                                            <h5 class="hero-sub-title mb-15" style="color: #e62525; font-weight: 800; font-style: italic; letter-spacing: 1px; text-transform: uppercase; font-size: 24px;">NAATI CCL COACHING</h5>
                                            <h2 class="banner__title text-white" data-animation="pixfix-fadeInUp"
                                                data-delay="1000ms" data-duration="1200ms">Speak with Confidence <br>
                                                in Every Dialogue
                                            </h2>
                                            <p class="h5 text-white" data-animation="pixfix-fadeInUp" data-delay="1200ms"
                                                data-duration="1400ms">Practise interpreting, note-taking and bilingual communication with focused tutor support.</p>
                                            <div class="banner-home-2__btn__wrapper-2 banner-10__btn-wrap"
                                                data-animation="pixfix-fadeInUp" data-delay="1400ms"
                                                data-duration="1600ms">
                                                <a href="/enquire" class="rr-btn mt-30" style="background-color: #e62525; color: #ffffff; border: none; border-radius: 50px; padding: 14px 34px; font-weight: 700; display: inline-flex; align-items: center; gap: 10px;">Explore NAATI CCL <i class="fa-solid fa-arrow-right"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="swiper-slide">
                        <div class="banner banner__space banner-8__space banner-10__space">
                            <div class="banner__thumb-bg banner-8__thumb-bg banner-10__thumb-bg"
                                data-background="/assets/imgs/bc/courses-sld.png"></div>
                            <div class="container">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="banner__content p-relative z-index-1 text-center">
                                            <h5 class="hero-sub-title mb-15" style="color: #e62525; font-weight: 800; font-style: italic; letter-spacing: 1px; text-transform: uppercase; font-size: 24px;">LEARN YOUR WAY</h5>
                                            <h2 class="banner__title text-white" data-animation="pixfix-fadeInUp"
                                                data-delay="1000ms" data-duration="1200ms">Flexible Coaching for <br>
                                                Your Busy Schedule
                                            </h2>
                                            <p class="h5 text-white" data-animation="pixfix-fadeInUp" data-delay="1200ms"
                                                data-duration="1400ms">Choose face-to-face or online sessions with a plan built around your goals.</p>
                                            <div class="banner-home-2__btn__wrapper-2 banner-10__btn-wrap"
                                                data-animation="pixfix-fadeInUp" data-delay="1400ms"
                                                data-duration="1600ms">
                                                <a href="/enquire" class="rr-btn mt-30" style="background-color: #e62525; color: #ffffff; border: none; border-radius: 50px; padding: 14px 34px; font-weight: 700; display: inline-flex; align-items: center; gap: 10px;">Start Your Journey <i class="fa-solid fa-arrow-right"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="testimonial-10__content-button d-flex">
                    <button class="testimonial-prev testimonial__content-button-btn slider-arrow slider-next" aria-label="Previous testimonial"><i
                            class="fa-solid fa-arrow-left"></i></button>
                    <button class="testimonial-next testimonial__content-button-btn slider-arrow slider-prev" aria-label="Next testimonial"><i
                            class="fa-solid fa-arrow-right"></i></button>
                </div>
            </div>
        </section>
