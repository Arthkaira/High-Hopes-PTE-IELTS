<style>
    .hm-ms-section {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #ffffff 0%, #fde9ea 100%);
        padding: 88px 0 !important;
    }

    .hm-ms-section::before {
        content: "";
        position: absolute;
        top: -180px;
        right: -120px;
        width: 420px;
        height: 420px;
        border-radius: 50%;
        background: rgba(229, 35, 43, 0.08);
        pointer-events: none;
    }

    .hm-ms-row > [class*="col-"] {
        position: relative;
        z-index: 1;
    }

    .hm-ms-content {
        order: 1;
    }

    .hm-ms-image {
        order: 2;
    }

    .hm-ms-content .section__title-wrapper {
        max-width: 620px;
    }

    .hm-ms-copy {
        max-width: 610px;
    }

    .hm-ms-image .faq-5__thumb-media {
        position: relative;
        min-height: 430px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .hm-ms-image .faq-5__thumb-media::before {
        content: "";
        position: absolute;
        width: 365px;
        height: 365px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 18px 50px rgba(22, 43, 77, 0.12);
        z-index: 0;
    }

    .hm-ms-image .faq-5__thumb-media img {
        position: relative;
        z-index: 1;
        max-width: min(100%, 390px) !important;
        max-height: 500px;
        object-fit: contain;
        filter: drop-shadow(0 24px 20px rgba(22, 43, 77, 0.2));
        transition: transform 0.35s ease, filter 0.35s ease;
    }

    .hm-ms-image:hover .faq-5__thumb-media img {
        transform: translateY(-8px) rotate(1deg);
        filter: drop-shadow(0 30px 24px rgba(22, 43, 77, 0.25));
    }

    .hm-ms-section .app-store-btn {
        min-width: 190px;
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.14);
    }

    .hm-ms-section .app-store-btn:hover {
        color: #ffffff;
        transform: translateY(-4px);
        box-shadow: 0 15px 25px rgba(0, 0, 0, 0.22);
    }

    @media (max-width: 991px) {
        .hm-ms-section {
            padding: 65px 0 !important;
        }

        .hm-ms-image {
            margin-top: 45px;
        }
    }

    @media (max-width: 575px) {
        .hm-ms-section {
            padding: 50px 0 !important;
        }

        .hm-ms-image .faq-5__thumb-media {
            min-height: 330px;
        }

        .hm-ms-image .faq-5__thumb-media::before {
            width: 280px;
            height: 280px;
        }

        .hm-ms-section .app-store-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<section class="faq-5__area ask-question p-relative overflow-hidden gray-bg hm-ms-section" style="padding: 40px;">
        <div class="container">
            <div class="row align-items-center hm-ms-row">
                <div class="col-lg-6 hm-ms-image">
                    <div class="faq-5__thumb">
                        <div class="faq-5__thumb-shape upDown-bottom">
                            <!--<img src="assets/imgs/home-5/faq-circle-plane-shape.png" alt="img not found">-->
                        </div>
                        <div class="faq-5__thumb-media text-center">
                            <img src="/assets/imgs/app.png" onerror="this.onerror=null; this.src='/assets/imgs/home-5/phone.webp';" alt="High Hopes PTE mobile app">
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 hm-ms-content">
                    <div class="section__title-wrapper mb-25">
                        <h6 class="section__title-wrapper-black-subtitle mb-10 wow fadeInLeft animated" data-wow-delay=".2s">
                            PTE Mobile App 
                            <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3920_930_ms)">
                                    <path d="M47.2105 2.14437C46.4106 2.36766 45.5884 2.50135 44.759 2.54299L38.0755 3.26714C36.5634 3.43986 35.0723 3.76256 33.6242 4.23048C32.835 4.49614 32.0757 4.84349 31.3587 5.2669C30.5825 5.78994 29.7749 6.26475 28.9404 6.68864C28.4375 6.92402 27.8878 7.04215 27.3326 7.03411C26.7214 6.99856 26.1435 6.7438 25.7049 6.3166C24.8612 5.44628 24.6287 4.38993 24.0772 3.71228C23.8491 3.37951 23.506 3.14288 23.1139 3.04791C22.6936 2.95474 22.2553 2.98472 21.8516 3.13427C20.9452 3.46398 20.1849 4.10423 19.7057 4.94135C19.1277 5.79839 18.6759 6.775 18.0182 7.69183C17.3781 8.67698 16.4295 9.42226 15.3209 9.81116C14.739 9.97733 14.1223 9.97733 13.5404 9.81116C12.9891 9.64765 12.4808 9.36403 12.0522 8.9807C11.2858 8.27735 10.6885 7.40973 10.3049 6.44282C9.91959 5.55257 9.64054 4.68889 9.25521 3.93151C8.81334 2.89622 8.01098 2.05634 6.99695 1.56765C5.98293 1.07897 4.82607 0.974642 3.74097 1.27404C3.16462 1.41933 2.62589 1.6859 2.16075 2.05594C1.69561 2.42599 1.31477 2.89102 1.04364 3.41996C0.610002 4.23627 0.403487 5.15404 0.445698 6.07742C0.462342 6.66905 0.588506 7.25247 0.817762 7.79813C0.970566 8.18346 1.07686 8.37613 1.04364 8.40271C1.01043 8.42928 0.850974 8.26318 0.62509 7.89778C0.298973 7.3528 0.0970721 6.74258 0.0337932 6.11063C-0.0934455 5.09968 0.0725961 4.07346 0.512138 3.1542C0.79995 2.52884 1.21882 1.97266 1.74037 1.52332C2.26192 1.07399 2.87396 0.742013 3.53502 0.549886C4.34237 0.314234 5.19223 0.262331 6.02226 0.397987C6.85229 0.533642 7.64143 0.85342 8.33175 1.33384C9.08289 1.89515 9.68508 2.63192 10.0857 3.47975C10.5175 4.31021 10.8231 5.18716 11.2018 6.01762C11.536 6.84506 12.054 7.58567 12.7166 8.18347C13.0189 8.47409 13.3917 8.68086 13.7983 8.78339C14.2049 8.88592 14.6313 8.88064 15.0352 8.7681C15.9067 8.44143 16.6499 7.84273 17.1545 7.06068C17.7325 6.2568 18.1843 5.28018 18.8155 4.33678C19.1365 3.84764 19.5182 3.40117 19.9515 3.00804C20.4081 2.61118 20.9387 2.30862 21.5128 2.11779C22.1052 1.91517 22.7422 1.88068 23.3531 2.01814C23.9729 2.17131 24.5187 2.53834 24.8944 3.05455C25.5986 3.99795 25.8378 5.04765 26.4092 5.5725C26.6685 5.83263 27.0128 5.99065 27.3791 6.01762C27.7827 6.02071 28.1821 5.9345 28.5484 5.76517C29.3507 5.36762 30.1293 4.92396 30.8804 4.43644C31.658 3.99071 32.4823 3.632 33.3385 3.36681C34.8537 2.91365 36.4126 2.62192 37.9891 2.49649C40.8459 2.25731 43.1379 2.18423 44.7324 2.1045C45.5574 2.02614 46.3885 2.03952 47.2105 2.14437Z" fill="#034833"/>
                                    <path d="M45.4762 6.2697C45.4231 6.13018 46.1406 5.7382 47.2235 5.08712C47.7683 4.76158 48.4127 4.36296 49.1036 3.89126C49.4491 3.65873 49.768 3.39963 50.1666 3.13388C50.3373 3.0178 50.4954 2.88421 50.6383 2.73527C50.7579 2.61795 50.8527 2.47789 50.9173 2.32336C50.9506 2.19713 50.9173 2.20377 50.9173 2.15726C50.821 2.06916 50.7009 2.01139 50.5719 1.99117L49.283 1.64571C48.4592 1.41982 47.7218 1.20058 47.1039 0.981341C45.8682 0.582721 45.1108 0.263819 45.1573 0.124302C45.2038 -0.0152149 46.001 0.0379361 47.2833 0.250534C47.9476 0.356832 48.6784 0.502993 49.5155 0.675728L50.8443 0.968051C51.184 1.02987 51.4955 1.19726 51.7345 1.4464C51.8826 1.61431 51.9774 1.82242 52.0069 2.04432C52.0341 2.24825 52.0113 2.45574 51.9405 2.6489C51.8291 2.94985 51.6521 3.2222 51.4223 3.44614C51.235 3.63879 51.0254 3.80831 50.7978 3.95105C50.4124 4.23009 50.0205 4.47591 49.6484 4.70179C48.9845 5.09883 48.2916 5.44528 47.5756 5.7382C46.3399 6.25641 45.5294 6.40257 45.4762 6.2697Z" fill="#034833"/>
                                </g>
                                <defs>
                                    <clipPath id="clip0_3920_930_ms">
                                        <rect width="52" height="9.86585" fill="white" transform="translate(0 0.0664062)"/>
                                    </clipPath>
                                </defs>
                            </svg>
                        </h6>
                        <h2 class="section__title-wrapper-title wow fadeInLeft animated" data-wow-delay=".3s" style="color: #162B4D; font-size: 38px; line-height: 1.25; font-weight: 700; max-width: 580px;">
                            Ace Your PTE Tests Anytime, Anywhere with <span style="color: #E5232B;">Our Mobile App!</span>
                        </h2>
                    </div>  
                    <p class="wow fadeInLeft animated mb-30 hm-ms-copy" data-wow-delay=".4s" style="color: #4a5568; font-size: 16px; line-height: 1.7; font-weight: 400;">
                        High Hopes presents the PTE Mobile App – your ultimate guide to PTE and PTE Core success. Experience personalized learning with cutting-edge remedial technology that identifies and improves weak areas. Our Mock Tests mirror real exam patterns and scoring, keeping you informed about your progress and the next steps to excel. Stay confident and ahead in your preparation with High Hopes’ innovative approach to mastering PTE. Download now and unlock your potential!
                    </p>
                    <div class="d-flex flex-wrap align-items-center gap-3 wow fadeInLeft animated" data-wow-delay=".5s">
                        <a href="https://play.google.com/store/apps/details?id=com.TCYonline.android.tcyclassrooms&amp;hl=en" target="_blank" rel="noopener noreferrer" class="app-store-btn" style="display: inline-flex; align-items: center; background-color: #000000; color: #ffffff; padding: 10px 24px; border-radius: 8px; text-decoration: none; transition: transform 0.2s ease, box-shadow 0.2s ease;">
                            <svg width="28" height="28" viewBox="0 0 512 512" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-right: 12px; flex-shrink: 0;">
                                <path d="M325.3 234.3L104.6 13l280.8 161.2-60.1 60.1z" fill="#EA4335"/>
                                <path d="M47 30L47 482c0 11.6 6.2 22 16.3 27.5l262-260.8L63.3 2.5C53.2 8 47 18.4 47 30z" fill="#4285F4"/>
                                <path d="M325.3 277.7l60.1 60.1L104.6 499l220.7-221.3z" fill="#34A853"/>
                                <path d="M482.2 232.2l-96.9-55.6-60 60 60 60 96.9-55.6c11.6-6.7 18.8-19.1 18.8-32.5s-7.2-25.8-18.8-32.5z" fill="#FBBC04"/>
                            </svg>
                            <div style="display: flex; flex-direction: column; text-align: left; line-height: 1.2;">
                                <span style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.9; font-weight: 500;">GET IT ON</span>
                                <span style="font-size: 18px; font-weight: 700; font-family: inherit;">Google Play</span>
                            </div>
                        </a>

                        <a href="https://itunes.apple.com/in/app/my-tcy/id965464601?mt=8" target="_blank" rel="noopener noreferrer" class="app-store-btn" style="display: inline-flex; align-items: center; background-color: #000000; color: #ffffff; padding: 10px 24px; border-radius: 8px; text-decoration: none; transition: transform 0.2s ease, box-shadow 0.2s ease;">
                            <svg width="28" height="28" viewBox="0 0 384 512" fill="#ffffff" xmlns="http://www.w3.org/2000/svg" style="margin-right: 12px; flex-shrink: 0;">
                                <path d="M318.7 268.7c-.2-36.7 16.4-64.4 50-84.8-18.8-26.9-47.2-41.7-84.7-44.6-35.5-2.8-74.3 20.7-88.5 20.7-15 0-49.4-19.7-76.4-19.7C63.3 141.2 4 184.8 4 273.5q0 66.7 31.9 116.1c19.1 28.3 43.4 59.7 73.6 58.7 29.4-1 40.5-18.8 75.9-18.8 35.3 0 45.4 18.8 75.8 18.1 31.4-.7 52.8-29.4 72-58 23.4-33.7 32.5-66.7 32.8-68.3-1-1.3-66.5-25.5-67.3-102.6zM258.6 96.8c16.3-19.7 27.3-47.1 24.3-74.8-23.7 1-52.6 15.8-69.5 35.5-15 17.2-28.2 45.2-24.7 72.3 26.4 2 53.6-13.3 69.9-33z"/>
                            </svg>
                            <div style="display: flex; flex-direction: column; text-align: left; line-height: 1.2;">
                                <span style="font-size: 10px; opacity: 0.9; font-weight: 500;">Download on the</span>
                                <span style="font-size: 18px; font-weight: 700; font-family: inherit;">App Store</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
