

<style>
    /* White background theme override for ab-pg.php content sections only */
    .choose-us__area,
    .process__area,
    .faq__area,
    .counter,
    .main-brand__area,
    .contact-us__area,
    .countries {
        background-color: #ffffff !important;
        background-image: none !important;
    }

    /* Remove process dark background image */
    .process__bg-img {
        display: none !important;
    }

    /* Choose Us section overrides */
    .choose-us__text {
        background: #ffffff !important;
        border: 1px solid #eaedf1 !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05) !important;
    }

    .choose-us__text h3,
    .choose-us__text p {
        color: #162B4D !important;
    }

    .choose-us__content-wrapper-box {
        background: #ffffff !important;
        border: 1px solid #eaedf1 !important;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05) !important;
    }

    .choose-us__content-wrapper-box .choose-us__content-wrapper-box-title h3,
    .choose-us__content-wrapper-box .choose-us__content-wrapper-box-list ul li {
        color: #162B4D !important;
    }

    .choose-us__content-wrapper-box .choose-us__content-wrapper-box-title-icon {
        background-color: #f4f6f8 !important;
        border-radius: 8px;
    }

    .choose-us__content-wrapper-box .choose-us__content-wrapper-box-title-icon svg path {
        fill: #162B4D !important;
    }

    /* About Us badge: branded text around the site favicon. */
    .choose-us__media-thumb-circle.about-us-circle {
        position: relative;
        display: flex;
        width: 206px;
        height: 206px;
        max-width: 206px;
        align-items: center;
        justify-content: center;
        margin-top: 50px;
        margin-left: auto;
        margin-right: auto;
        border: 2px solid #b8cdc8;
        border-radius: 50%;
        background: #ffffff;
        text-align: center;
    }

    .choose-us__media-thumb-circle.about-us-circle::before {
        content: "";
        position: absolute;
        inset: 9px;
        border: 1px solid #b8cdc8;
        border-radius: 50%;
    }

    .about-us-circle-content {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .about-us-circle-content img {
        width: 98px !important;
        height: 134px !important;
        object-fit: contain;
    }

    .about-us-circle-content span {
        color: #162B4D;
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 1px;
        line-height: 1.25;
        text-transform: uppercase;
    }

    .about-us-copy p {
        margin-bottom: 18px !important;
    }

    .about-us-copy p:last-child {
        margin-bottom: 0 !important;
    }

    /* Process section overrides */
    .process__area {
        background-color: #ffffff !important;
        border-color: #eaedf1 !important;
    }

    .process__item {
        background: #ffffff !important;
        border: 1px solid #eaedf1 !important;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.04) !important;
        border-radius: 12px;
        padding: 30px 25px !important;
    }

    .process__item h5,
    .process__item p {
        color: #162B4D !important;
    }

    .process__item-number {
        color: #162B4D !important;
        opacity: 0.15 !important;
    }

    /* FAQ & Counter section overrides */
    .faq__content {
        background: #ffffff !important;
        border: 1px solid #eaedf1 !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05) !important;
    }

    .faq__content-text h5,
    .faq__content-text p {
        color: #162B4D !important;
    }

    .faq__content-text-icon svg path {
        fill: #162B4D !important;
    }

    .counter__bg {
        background: #ffffff !important;
        border: 1px solid #eaedf1 !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05) !important;
        border-radius: 12px;
    }

    .counter__item h3,
    .counter__item p {
        color: #162B4D !important;
    }

    /* Contact section overrides */
    .contact-us__area {
        background-color: #ffffff !important;
    }

    .contact-us__form-wrapper {
        background-color: #ffffff !important;
        border: 1px solid #eaedf1 !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04) !important;
    }

    .contact-us__input input,
    .contact-us__textarea textarea {
        background-color: #fcfcfc !important;
        border: 1px solid #e0e0e0 !important;
        color: #162B4D !important;
    }

    /* Countries section overrides */
    .countries__tab-content__countries-name {
        background-color: #ffffff !important;
        border: 1px solid #eaedf1 !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03) !important;
    }

    .countries__tab-content__countries-name h5 {
        color: #162B4D !important;
    }

    .countries__tab button {
        background-color: #ffffff !important;
        color: #162B4D !important;
    }

    /* Keep the leadership cards clean without the hover social panel. */
    .team-4__item-thumb-overlay,
    .team-4__item-thumb-social {
        display: none !important;
    }
    

</style>

    <!--choose-us-section-->
    <section class="section-space position-relative overflow-hidden">
        <div class="choose-us__area">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-xl-6">
                        <div class="choose-us__media">
                            <div class="choose-us__media-thumb">
                                <div class="choose-us__media-thumb-img">
                                    <div class="choose-us__media-thumb-img-green-border wow fadeInLeft animated" data-wow-delay=".2s"></div>
                                    <div class="choose-us__media-thumb-img-img wow fadeInLeft animated" data-wow-delay=".2s">
                                        <img src="/assets/imgs/choose-us/choose-us-left-img.png" alt="img not found">
                                    </div>
                                </div>
                                <div class="choose-us__media-thumb-circle about-us-circle">
                                    <div class="about-us-circle-content">
                                        <img src="/assets/imgs/logo/logo.webp" alt="High Hopes PTE IELTS logo">
                                    </div>
                                </div>
                            </div>
                            <div class="choose-us__media-img">
                                <div class="choose-us__text wow fadeInLeft animated" data-wow-delay=".4s">
                                    <h3 class="counter__item-title" style="display: inline-flex; align-items: center; white-space: nowrap;"><span class="odometer" data-count="10">0</span><span style="margin-left: 2px;">+</span></h3>
                                    <p>Years Of <br> Experience</p>
                                </div>
                                <div class="choose-us__media-img-pictute wow fadeInLeft animated" data-wow-delay=".5s">
                                    <img src="/assets/imgs/choose-us/choose-us-right-img.png" alt="img not found">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="choose-us__content">
                            <div class="section__title-wrapper mb-20">
                                <h6 class="section__title-wrapper-black-subtitle mb-10 wow fadeInLeft animated" data-wow-delay=".6s">About High Hopes 
                                    <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_3795_wcu)">
                                        <path d="M47.2095 2.14437C46.4096 2.36766 45.5874 2.50135 44.758 2.54299L38.0745 3.26714C36.5625 3.43986 35.0713 3.76256 33.6232 4.23048C32.834 4.49614 32.0748 4.84349 31.3577 5.2669C30.5815 5.78994 29.7739 6.26475 28.9394 6.68864C28.4366 6.92402 27.8868 7.04215 27.3317 7.03411C26.7204 6.99856 26.1425 6.7438 25.704 6.3166C24.8602 5.44628 24.6277 4.38993 24.0763 3.71228C23.8482 3.37951 23.505 3.14288 23.1129 3.04791C22.6926 2.95474 22.2543 2.98472 21.8506 3.13427C20.9442 3.46398 20.1839 4.10423 19.7047 4.94135C19.1267 5.79839 18.675 6.775 18.0172 7.69183C17.3771 8.67698 16.4285 9.42226 15.3199 9.81116C14.738 9.97733 14.1213 9.97733 13.5394 9.81116C12.9881 9.64765 12.4799 9.36403 12.0512 8.9807C11.2848 8.27735 10.6885 7.40973 10.3039 6.44282C9.91861 5.55257 9.63957 4.68889 9.25423 3.93151C8.81236 2.89622 8.01001 2.05634 6.99598 1.56765C5.98195 1.07897 4.82509 0.974642 3.74 1.27404C3.16364 1.41933 2.62491 1.6859 2.15977 2.05594C1.69463 2.42599 1.3138 2.89102 1.04267 3.41996C0.609026 4.23627 0.40251 5.15404 0.444721 6.07742C0.461366 6.66905 0.587529 7.25247 0.816785 7.79813C0.969589 8.18346 1.07589 8.37613 1.04267 8.40271C1.00945 8.42928 0.849998 8.26318 0.624113 7.89778C0.297997 7.3528 0.0960956 6.74258 0.0328167 6.11063C-0.094422 5.09968 0.0716196 4.07346 0.511162 3.1542C0.798973 2.52884 1.21785 1.97266 1.74037 1.52332C2.26192 1.07399 2.87396 0.742013 3.53404 0.549886C4.3414 0.314234 5.19125 0.262331 6.02128 0.397987C6.85131 0.533642 7.64045 0.85342 8.33077 1.33384C9.08192 1.89515 9.6841 2.63192 10.0847 3.47975C10.5165 4.31021 10.8221 5.18716 11.2008 6.01762C11.535 6.84506 12.053 7.58567 12.7156 8.18347C13.0179 8.47409 13.3907 8.68086 13.7973 8.78339C14.204 8.88592 14.6303 8.88064 15.0342 8.7681C15.9058 8.44143 16.6489 7.84273 17.1536 7.06068C17.7316 6.2568 18.1833 5.28018 18.8145 4.33678C19.1355 3.84764 19.5172 3.40117 19.9505 3.00804C20.4071 2.61118 20.9377 2.30862 21.5118 2.11779C22.1043 1.91517 22.7412 1.88068 23.3521 2.01814C23.9719 2.17131 24.5177 2.53834 24.8934 3.05455C25.5977 3.99795 25.8368 5.04765 26.4082 5.5725C26.6675 5.83263 27.0118 5.99065 27.3782 6.01762C27.7818 6.02071 28.1811 5.9345 28.5484 5.76517C29.3497 5.36762 30.1284 4.92396 30.8794 4.43644C31.657 3.99071 32.4814 3.632 33.3375 3.36681C34.8527 2.91365 36.4116 2.62192 37.9881 2.49649C40.8449 2.25731 43.1369 2.18423 44.7314 2.1045C45.5564 2.02614 46.3875 2.03952 47.2095 2.14437Z" fill="#034833"/>
                                        <path d="M45.4762 6.2697C45.4231 6.13018 46.1406 5.7382 47.2235 5.08712C47.7683 4.76158 48.4127 4.36296 49.1036 3.89126C49.4491 3.65873 49.768 3.39963 50.1666 3.13388C50.3373 3.0178 50.4954 2.88421 50.6383 2.73527C50.7579 2.61795 50.8527 2.47789 50.9173 2.32336C50.9506 2.19713 50.9173 2.20377 50.9173 2.15726C50.821 2.06916 50.7009 2.01139 50.5719 1.99117L49.283 1.64571C48.4592 1.41982 47.7218 1.20058 47.1039 0.981341C45.8682 0.582721 45.1108 0.263819 45.1573 0.124302C45.2038 -0.0152149 46.001 0.0379361 47.2833 0.250534C47.9476 0.356832 48.6784 0.502993 49.5155 0.675728L50.8443 0.968051C51.184 1.02987 51.4955 1.19726 51.7345 1.4464C51.8826 1.61431 51.9774 1.82242 52.0069 2.04432C52.0341 2.24825 52.0113 2.45574 51.9405 2.6489C51.8291 2.94985 51.6521 3.2222 51.4223 3.44614C51.235 3.63879 51.0254 3.80831 50.7978 3.95105C50.4124 4.23009 50.0205 4.47591 49.6484 4.70179C48.9845 5.09883 48.2916 5.44528 47.5756 5.7382C46.3399 6.25641 45.5294 6.40257 45.4762 6.2697Z" fill="#034833"/>
                                        </g>
                                        <defs>
                                        <clipPath id="clip0_3795_wcu">
                                        <rect width="52" height="9.86585" fill="white"/>
                                        </clipPath>
                                        </defs>
                                    </svg>
                                </h6>
                                <h2 class="section__title-wrapper-title wow fadeInLeft animated" data-wow-delay=".7s" style="font-size: 38px; line-height: 1.2; margin-bottom: 20px;">
                                    <span style="color: #e32828; display: block; margin-bottom: 4px;">Empowering Students Through</span>
                                    <span style="color: #162B4D;">PTE, IELTS &amp; NAATI Success</span>
                                </h2>
                            </div>
                            <div class="choose-us__content-description about-us-copy wow fadeInLeft animated" data-wow-delay="1s" style="font-size: 16px; line-height: 1.7; color: #4a5568;">
                                <p style="margin-bottom: 18px;">At High Hopes, we are one of Australia’s leading PTE, IELTS, and NAATI coaching providers with a decade-long track record of success. Based in Perth, we’ve helped thousands of students achieve their dream scores in English proficiency exams.</p>
                                <p style="margin-bottom: 0;">Our specially-designed programs address the unique challenges faced by non-native English speakers. By offering strategic insights and practical techniques, we ensure that our students excel not only in their exams but also in their careers—all at an affordable price.</p>
                                <p style="margin-bottom: 18px;">Our experienced trainers combine structured lessons, realistic practice, and personalised feedback to make every stage of preparation clear and achievable. Each session is designed around the learner’s current level and target score.</p>
                                <p style="margin-bottom: 0;">We believe progress grows from confidence, consistency, and individual attention. That is why our students receive practical support, regular progress tracking, and a welcoming learning environment from their first class through to test day.</p>
                            </div>
                        </div>
                        <div class="choose-us__button mt-40">
                            <div class="choose-us__button-btn wow fadeInLeft animated" data-wow-delay="1s">
                                <a href="/contact">Enrol Now <i class="fa-solid fa-arrow-right"></i></a>
                            </div>
                            <div class="choose-us__button-text wow fadeInLeft animated" data-wow-delay="1.1s">
                                <div class="choose-us__button-text-icon">
                                    <i class="fa-solid fa-phone"></i>
                                </div>
                                <div class="choose-us__button-text-number">
                                    <h6>Need help?</h6>
                                    <a href="tel:0431 549 455">0431 549 455</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </section>

    <!--categories start (Who We Are)-->
   <section class="categories section-space-bottom p-relative overflow-hidden" style="background: #f6f8f7;padding-top: 80px;padding-bottom: 80px;">
        <div class="categories__shape" style="position: absolute; bottom: 0; right: 0; opacity: 0.8; pointer-events: none;">
            <img src="assets/imgs/home-4/team-4-bg-shape.png" alt="bg shape">
        </div>
        <div class="categories__shape-2" style="position: absolute; top: 0; left: 0; opacity: 0.6; pointer-events: none; transform: scaleX(-1) scaleY(-1);">
            <img src="assets/imgs/home-4/team-4-bg-shape.png" alt="bg shape">
        </div>
        <div class="container" style="position: relative; z-index: 2;">
            <div class="row">
                <div class="col-12">
                    <div class="section__title-wrapper text-center mb-60 mb-xs-30">
                        <h6 class="section__title-wrapper-center-subtitle mb-10 wow fadeInLeft animated" data-wow-delay=".2s">
                            <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3795_wwa_l)">
                                <path d="M4.78951 2.14437C5.58938 2.36766 6.41161 2.50135 7.24102 2.54299L13.9245 3.26714C15.4366 3.43986 16.9277 3.76256 18.3758 4.23048C19.165 4.49614 19.9243 4.84349 20.6413 5.2669C21.4175 5.78994 22.2251 6.26475 23.0596 6.68864C23.5625 6.92402 24.1122 7.04215 24.6674 7.03411C25.2786 6.99856 25.8565 6.7438 26.2951 6.3166C27.1388 5.44628 27.3713 4.38993 27.9228 3.71228C28.1509 3.37951 28.494 3.14288 28.8861 3.04791C29.3064 2.95474 29.7447 2.98472 30.1484 3.13427C31.0548 3.46398 31.8151 4.10423 32.2943 4.94135C32.8723 5.79839 33.3241 6.775 33.9818 7.69183C34.6219 8.67698 35.5705 9.42226 36.6791 9.81116C37.261 9.97733 37.8777 9.97733 38.4596 9.81116C39.0109 9.64765 39.5192 9.36403 39.9478 8.9807C40.7142 8.27735 41.3115 7.40973 41.6951 6.44282C42.0804 5.55257 42.3595 4.68889 42.7448 3.93151C43.1867 2.89622 43.989 2.05634 45.003 1.56765C46.0171 1.07897 47.1739 0.974642 48.259 1.27404C48.8354 1.41933 49.3741 1.6859 49.8393 2.05594C50.3044 2.42599 50.6852 2.89102 50.9564 3.41996C51.39 4.23627 51.5965 5.15404 51.5543 6.07742C51.5377 6.66905 51.4115 7.25247 51.1822 7.79813C51.0294 8.18346 50.9231 8.37613 50.9564 8.40271C50.9896 8.42928 51.149 8.26318 51.3749 7.89778C51.701 7.3528 51.9029 6.74258 51.9662 6.11063C52.0934 5.09968 51.9274 4.07346 51.4879 3.1542C51.2001 2.52884 50.7812 1.97266 50.2596 1.52332C49.7381 1.07399 49.126 0.742013 48.465 0.549886C47.6576 0.314234 46.8078 0.262331 45.9777 0.397987C45.1477 0.533642 44.3586 0.85342 43.6682 1.33384C42.9171 1.89515 42.3149 2.63192 41.9143 3.47975C41.4825 4.31021 41.1769 5.18716 40.7982 6.01762C40.464 6.84506 39.946 7.58567 39.2834 8.18347C38.9811 8.47409 38.6083 8.68086 38.2017 8.78339C37.7951 8.88592 37.3687 8.88064 36.9648 8.7681C36.0933 8.44143 35.3501 7.84273 34.8455 7.06068C34.2675 6.2568 33.8157 5.28018 33.1845 4.33678C32.8635 3.84764 32.4818 3.40117 32.0485 3.00804C31.5919 2.61118 31.0613 2.30862 30.4872 2.11779C29.8948 1.91517 29.2578 1.88068 28.6469 2.01814C28.0271 2.17131 27.4813 2.53834 27.1056 3.05455C26.4014 3.99795 26.1622 5.04765 25.5908 5.5725C25.3315 5.83263 24.9872 5.99065 24.6209 6.01762C24.2173 6.02071 23.8179 5.9345 23.4516 5.76517C22.6493 5.36762 21.8707 4.92396 21.1196 4.43644C20.342 3.99071 19.5177 3.632 18.6615 3.36681C17.1463 2.91365 15.5874 2.62192 14.0109 2.49649C11.1541 2.25731 8.86208 2.18423 7.2676 2.1045C6.44264 2.02614 5.61152 2.03952 4.78951 2.14437Z" fill="#034833"/>
                                <path d="M6.5238 6.2697C6.57695 6.13018 5.85945 5.7382 4.77653 5.08712C4.23175 4.76158 3.5873 4.36296 2.89636 3.89126C2.55089 3.65873 2.23199 3.39963 1.83337 3.13388C1.66268 3.0178 1.50459 2.88421 1.36167 2.73527C1.24212 2.61795 1.14726 2.47789 1.08265 2.32336C1.04943 2.19713 1.08265 2.20377 1.08265 2.15726C1.17899 2.06916 1.29914 2.01139 1.42811 1.99117L2.71699 1.64571C3.5408 1.41982 4.27825 1.20058 4.89611 0.981341C6.13183 0.582721 6.88921 0.263819 6.8427 0.124302C6.7962 -0.0152149 5.99897 0.0379361 4.71674 0.250534C4.05237 0.356832 3.32156 0.502993 2.48446 0.675728L1.15572 0.968051C0.816039 1.02987 0.504512 1.19726 0.265472 1.4464C0.117425 1.61431 0.0226135 1.82242 -0.00692081 2.04432C-0.0341129 2.24825 -0.0113082 2.45574 0.0595198 2.6489C0.170868 2.94985 0.347895 3.2222 0.577725 3.44614C0.76497 3.63879 0.974636 3.80831 1.20223 3.95105C1.58756 4.23009 1.97953 4.47591 2.35157 4.70179C3.0155 5.09968 3.70842 5.44528 4.42442 5.7382C5.66014 6.25641 6.47065 6.40257 6.5238 6.2697Z" fill="#034833"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_3795_wwa_l">
                                <rect width="52" height="9.86585" fill="white" transform="matrix(-1 0 0 1 52 0.0664062)"/>
                                </clipPath>
                                </defs>
                            </svg>
                            Who We Are
                            <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3795_wwa_r)">
                                <path d="M47.2095 2.14437C46.4096 2.36766 45.5874 2.50135 44.758 2.54299L38.0745 3.26714C36.5625 3.43986 35.0713 3.76256 33.6232 4.23048C32.834 4.49614 32.0748 4.84349 31.3577 5.2669C30.5815 5.78994 29.7739 6.26475 28.9394 6.68864C28.4366 6.92402 27.8868 7.04215 27.3317 7.03411C26.7204 6.99856 26.1425 6.7438 25.704 6.3166C24.8602 5.44628 24.6277 4.38993 24.0763 3.71228C23.8482 3.37951 23.505 3.14288 23.1129 3.04791C22.6926 2.95474 22.2543 2.98472 21.8506 3.13427C20.9442 3.46398 20.1839 4.10423 19.7047 4.94135C19.1267 5.79839 18.675 6.775 18.0172 7.69183C17.3771 8.67698 16.4285 9.42226 15.3199 9.81116C14.738 9.97733 14.1213 9.97733 13.5394 9.81116C12.9881 9.64765 12.4799 9.36403 12.0512 8.9807C11.2848 8.27735 10.6885 7.40973 10.3039 6.44282C9.91959 5.55257 9.64054 4.68889 9.25521 3.93151C8.81334 2.89622 8.01098 2.05634 6.99695 1.56765C5.98293 1.07897 4.82607 0.974642 3.74 1.27404C3.16364 1.41933 2.62491 1.6859 2.15977 2.05594C1.69463 2.42599 1.3138 2.89102 1.04267 3.41996C0.609026 4.23627 0.40251 5.15404 0.444721 6.07742C0.461366 6.66905 0.587529 7.25247 0.816785 7.79813C0.969589 8.18346 1.07589 8.37613 1.04267 8.40271C1.00945 8.42928 0.849998 8.26318 0.624113 7.89778C0.297997 7.3528 0.0960956 6.74258 0.0328167 6.11063C-0.094422 5.09968 0.0716196 4.07346 0.511162 3.1542C0.798973 2.52884 1.21785 1.97266 1.74037 1.52332C2.26192 1.07399 2.87396 0.742013 3.53404 0.549886C4.3414 0.314234 5.19125 0.262331 6.02128 0.397987C6.85131 0.533642 7.64045 0.85342 8.33077 1.33384C9.08192 1.89515 9.6841 2.63192 10.0847 3.47975C10.5165 4.31021 10.8221 5.18716 11.2008 6.01762C11.535 6.84506 12.053 7.58567 12.7156 8.18347C13.0179 8.47409 13.3907 8.68086 13.7973 8.78339C14.204 8.88592 14.6303 8.88064 15.0342 8.7681C15.9058 8.44143 16.6489 7.84273 17.1536 7.06068C17.7316 6.2568 18.1833 5.28018 18.8145 4.33678C19.1355 3.84764 19.5172 3.40117 19.9505 3.00804C20.4071 2.61118 20.9377 2.30862 21.5118 2.11779C22.1043 1.91517 22.7412 1.88068 23.3521 2.01814C23.9719 2.17131 24.5177 2.53834 24.8934 3.05455C25.5977 3.99795 25.8368 5.04765 26.4082 5.5725C26.6675 5.83263 27.0118 5.99065 27.3782 6.01762C27.7818 6.02071 28.1811 5.9345 28.5484 5.76517C29.3497 5.36762 30.1284 4.92396 30.8794 4.43644C31.657 3.99071 32.4814 3.632 33.3375 3.36681C34.8527 2.91365 36.4116 2.62192 37.9881 2.49649C40.8449 2.25731 43.1369 2.18423 44.7314 2.1045C45.5564 2.02614 46.3875 2.03952 47.2095 2.14437Z" fill="#034833"/>
                                <path d="M45.4762 6.2697C45.4231 6.13018 46.1406 5.7382 47.2235 5.08712C47.7683 4.76158 48.4127 4.36296 49.1036 3.89126C49.4491 3.65873 49.768 3.39963 50.1666 3.13388C50.3373 3.0178 50.4954 2.88421 50.6383 2.73527C50.7579 2.61795 50.8527 2.47789 50.9173 2.32336C50.9506 2.19713 50.9173 2.20377 50.9173 2.15726C50.821 2.06916 50.7009 2.01139 50.5719 1.99117L49.283 1.64571C48.4592 1.41982 47.7218 1.20058 47.1039 0.981341C45.8682 0.582721 45.1108 0.263819 45.1573 0.124302C45.2038 -0.0152149 46.001 0.0379361 47.2833 0.250534C47.9476 0.356832 48.6784 0.502993 49.5155 0.675728L50.8443 0.968051C51.184 1.02987 51.4955 1.19726 51.7345 1.4464C51.8826 1.61431 51.9774 1.82242 52.0069 2.04432C52.0341 2.24825 52.0113 2.45574 51.9405 2.6489C51.8291 2.94985 51.6521 3.2222 51.4223 3.44614C51.235 3.63879 51.0254 3.80831 50.7978 3.95105C50.4124 4.23009 50.0205 4.47591 49.6484 4.70179C48.9845 5.09968 48.2916 5.44528 47.5756 5.7382C46.3399 6.25641 45.5294 6.40257 45.4762 6.2697Z" fill="#034833"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_3795_wwa_r">
                                <rect width="52" height="9.86585" fill="white"/>
                                </clipPath>
                                </defs>
                            </svg>
                        </h6>
                        <h2 class="section__title-wrapper-title wow fadeInLeft animated" data-wow-delay=".3s">Our Mission, Vision &amp; Core Values</h2>
                    </div>
                </div>
            </div>
            <div class="row mb-minus-30">
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6">
                    <div class="categories__item mb-30" style="height: 100%; background: #ffffff;">
                        <div class="categories__item-icon">
                            <svg width="60" height="60" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M32 4C16.536 4 4 16.536 4 32C4 47.464 16.536 60 32 60C47.464 60 60 47.464 60 32C60 16.536 47.464 4 32 4ZM32 10C19.85 10 10 19.85 10 32C10 44.15 19.85 54 32 54C44.15 54 54 44.15 54 32C54 19.85 44.15 10 32 10ZM32 18C24.268 18 18 24.268 18 32C18 39.732 24.268 46 32 46C39.732 46 46 39.732 46 32C46 24.268 39.732 18 32 18ZM32 24C27.582 24 24 27.582 24 32C24 36.418 27.582 40 32 40C36.418 40 40 36.418 40 32C40 27.582 36.418 24 32 24ZM32 28C29.791 28 28 29.791 28 32C28 34.209 29.791 36 32 36C34.209 36 36 34.209 36 32C36 29.791 34.209 28 32 28Z" fill="#e32828"/>
                            </svg>
                        </div>
                        <h5 class="categories__item-text">01</h5>
                        <h3 class="categories__title"><a href="javascript:void(0);">OUR MISSION</a></h3>
                        <p class="categories__item-dec" style="font-size: 15px; line-height: 1.6; margin-bottom: 0;">At High Hopes, we are dedicated to empowering students by addressing their unique challenges and guiding them toward success in PTE, IELTS, and NAATI exams.</p>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6">
                    <div class="categories__item mb-30" style="height: 100%; background: #ffffff;">
                        <div class="categories__item-icon">
                            <svg width="60" height="60" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M32 12C18 12 6.3 21.3 2 32C6.3 42.7 18 52 32 52C46 52 57.7 42.7 62 32C57.7 21.3 46 12 32 12ZM32 46C21.4 46 12.2 38.8 8.3 32C12.2 25.2 21.4 18 32 18C42.6 18 51.8 25.2 55.7 32C51.8 38.8 42.6 46 32 46ZM32 22C26.5 22 22 26.5 22 32C22 37.5 26.5 42 32 42C37.5 42 42 37.5 42 32C42 26.5 37.5 22 32 22ZM32 37C29.2 37 27 34.8 27 32C27 29.2 29.2 27 32 27C34.8 27 37 29.2 37 32C37 34.8 34.8 37 32 37Z" fill="#e32828"/>
                            </svg>
                        </div>
                        <h5 class="categories__item-text">02</h5>
                        <h3 class="categories__title"><a href="javascript:void(0);">OUR VISION</a></h3>
                        <p class="categories__item-dec" style="font-size: 15px; line-height: 1.6; margin-bottom: 0;">We strive to create a better future for individuals seeking permanent residency by providing expert guidance and support, empowering them to achieve their migration goals with confidence.</p>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6">
                    <div class="categories__item mb-30" style="height: 100%; background: #ffffff;">
                        <div class="categories__item-icon">
                            <svg width="60" height="60" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M18 8L4 24L32 58L60 24L46 8H18ZM19.6 12H44.4L53.9 22H39.2L32 14.8L24.8 22H10.1L19.6 12ZM32 20.4L37.6 26H26.4L32 20.4ZM11.4 26H22.9L32 50.1L11.4 26ZM32 50.1L41.1 26H52.6L32 50.1Z" fill="#e32828"/>
                            </svg>
                        </div>
                        <h5 class="categories__item-text">03</h5>
                        <h3 class="categories__title"><a href="javascript:void(0);">OUR VALUES</a></h3>
                        <p class="categories__item-dec" style="font-size: 15px; line-height: 1.6; margin-bottom: 0;">We are committed to excellence, integrity, and student-centered growth, ensuring personalized support, transparent guidance, and proven strategies for lifelong success.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

     <section class="team-4__area section-space gray-bg p-relative" style="background-color: #f6f8f7;">
        <div class="team-4__shape">
            <img src="assets/imgs/home-4/team-4-bg-shape.png" alt="img not found">
        </div>
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="section__title-wrapper text-center mb-60 mb-xs-30">
                        <h6 class="section__title-wrapper-center-subtitle mb-10 wow fadeInLeft animated" data-wow-delay=".2s">
                           <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3795_sss_l)">
                                <path d="M4.78951 2.14437C5.58938 2.36766 6.41161 2.50135 7.24102 2.54299L13.9245 3.26714C15.4366 3.43986 16.9277 3.76256 18.3758 4.23048C19.165 4.49614 19.9243 4.84349 20.6413 5.2669C21.4175 5.78994 22.2251 6.26475 23.0596 6.68864C23.5625 6.92402 24.1122 7.04215 24.6674 7.03411C25.2786 6.99856 25.8565 6.7438 26.2951 6.3166C27.1388 5.44628 27.3713 4.38993 27.9228 3.71228C28.1509 3.37951 28.494 3.14288 28.8861 3.04791C29.3064 2.95474 29.7447 2.98472 30.1484 3.13427C31.0548 3.46398 31.8151 4.10423 32.2943 4.94135C32.8723 5.79839 33.3241 6.775 33.9818 7.69183C34.6219 8.67698 35.5705 9.42226 36.6791 9.81116C37.261 9.97733 37.8777 9.97733 38.4596 9.81116C39.0109 9.64765 39.5192 9.36403 39.9478 8.9807C40.7142 8.27735 41.3115 7.40973 41.6951 6.44282C42.0804 5.55257 42.3595 4.68889 42.7448 3.93151C43.1867 2.89622 43.989 2.05634 45.003 1.56765C46.0171 1.07897 47.1739 0.974642 48.259 1.27404C48.8354 1.41933 49.3741 1.6859 49.8393 2.05594C50.3044 2.42599 50.6852 2.89102 50.9564 3.41996C51.39 4.23627 51.5965 5.15404 51.5543 6.07742C51.5377 6.66905 51.4115 7.25247 51.1822 7.79813C51.0294 8.18346 50.9231 8.37613 50.9564 8.40271C50.9896 8.42928 51.149 8.26318 51.3749 7.89778C51.701 7.3528 51.9029 6.74258 51.9662 6.11063C52.0934 5.09968 51.9274 4.07346 51.4879 3.1542C51.2001 2.52884 50.7812 1.97266 50.2596 1.52332C49.7381 1.07399 49.126 0.742013 48.465 0.549886C47.6576 0.314234 46.8078 0.262331 45.9777 0.397987C45.1477 0.533642 43.3586 0.85342 43.6682 1.33384C42.9171 1.89515 42.3149 2.63192 41.9143 3.47975C41.4825 4.31021 41.1769 5.18716 40.7982 6.01762C40.464 6.84506 39.946 7.58567 39.2834 8.18347C38.9811 8.47409 38.6083 8.68086 38.2017 8.78339C37.7951 8.88592 37.3687 8.88064 36.9648 8.7681C36.0933 8.44143 35.3501 7.84273 34.8455 7.06068C34.2675 6.2568 33.8157 5.28018 33.1845 4.33678C32.8635 3.84764 32.4818 3.40117 32.0485 3.00804C31.5919 2.61118 31.0613 2.30862 30.4872 2.11779C29.8948 1.91517 29.2578 1.88068 23.3521 2.01814C28.0271 2.17131 27.4813 2.53834 27.1056 3.05455C26.4014 3.99795 26.1622 5.04765 25.5908 5.5725C25.3315 5.83263 24.9872 5.99065 24.6209 6.01762C24.2173 6.02071 23.8179 5.9345 23.4516 5.76517C22.6493 5.36762 21.8707 4.92396 21.1196 4.43644C20.342 3.99071 19.5177 3.632 18.6615 3.36681C17.1463 2.91365 15.5874 2.62192 14.0109 2.49649C11.1541 2.25731 8.86208 2.18423 7.2676 2.1045C6.44264 2.02614 5.61152 2.03952 4.78951 2.14437Z" fill="#034833"/>
                                <path d="M6.5238 6.2697C6.57695 6.13018 5.85945 5.7382 4.77653 5.08712C4.23175 4.76158 3.5873 4.36296 2.89636 3.89126C2.55089 3.65873 2.23199 3.39963 1.83337 3.13388C1.66268 3.0178 1.50459 2.88421 1.36167 2.73527C1.24212 2.61795 1.14726 2.47789 1.08265 2.32336C1.04943 2.19713 1.08265 2.20377 1.08265 2.15726C1.17899 2.06916 1.29914 2.01139 1.42811 1.99117L2.71699 1.64571C3.5408 1.41982 4.27825 1.20058 4.89611 0.981341C6.13183 0.582721 6.88921 0.263819 6.8427 0.124302C6.7962 -0.0152149 5.99897 0.0379361 4.71674 0.250534C4.05237 0.356832 3.32156 0.502993 2.48446 0.675728L1.15572 0.968051C0.816039 1.02987 0.504512 1.19726 0.265472 1.4464C0.117425 1.61431 0.0226135 1.82242 -0.00692081 2.04432C-0.0341129 2.24825 -0.0113082 2.45574 0.0595198 2.6489C0.170868 2.94985 0.347895 3.2222 0.577725 3.44614C0.76497 3.63879 0.974636 3.80831 1.20223 3.95105C1.58756 4.23009 1.97953 4.47591 2.35157 4.70179C3.0155 5.09968 3.70842 5.44528 4.42442 5.7382C5.66014 6.25641 6.47065 6.40257 6.5238 6.2697Z" fill="#034833"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_3795_sss_l">
                                <rect width="52" height="9.86585" fill="white" transform="matrix(-1 0 0 1 52 0.0664062)"/>
                                </clipPath>
                                </defs>
                            </svg>
                            Our Leadership Team
                            <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3795_sss_r)">
                                <path d="M47.2095 2.14437C46.4096 2.36766 45.5874 2.50135 44.758 2.54299L38.0745 3.26714C36.5625 3.43986 35.0713 3.76256 33.6232 4.23048C32.834 4.49614 32.0748 4.84349 31.3577 5.2669C30.5815 5.78994 29.7739 6.26475 28.9394 6.68864C28.4366 6.92402 27.8868 7.04215 27.3317 7.03411C26.7204 6.99856 26.1425 6.7438 25.704 6.3166C24.8602 5.44628 24.6277 4.38993 24.0763 3.71228C23.8482 3.37951 23.505 3.14288 23.1129 3.04791C22.6926 2.95474 22.2543 2.98472 21.8506 3.13427C20.9442 3.46398 20.1839 4.10423 19.7047 4.94135C19.1267 5.79839 18.675 6.775 18.0172 7.69183C17.3771 8.67698 16.4285 9.42226 15.3199 9.81116C14.738 9.97733 14.1213 9.97733 13.5394 9.81116C12.9881 9.64765 12.4799 9.36403 12.0512 8.9807C11.2848 8.27735 10.6885 7.40973 10.3039 6.44282C9.91959 5.55257 9.64054 4.68889 9.25521 3.93151C8.81334 2.89622 8.01098 2.05634 6.99695 1.56765C5.98293 1.07897 4.82607 0.974642 3.74 1.27404C3.16364 1.41933 2.62491 1.6859 2.15977 2.05594C1.69463 2.42599 1.3138 2.89102 1.04267 3.41996C0.609026 4.23627 0.40251 5.15404 0.444721 6.07742C0.461366 6.66905 0.587529 7.25247 0.816785 7.79813C0.969589 8.18346 1.07589 8.37613 1.04267 8.40271C1.00945 8.42928 0.849998 8.26318 0.624113 7.89778C0.297997 7.3528 0.0960956 6.74258 0.0328167 6.11063C-0.094422 5.09968 0.0716196 4.07346 0.511162 3.1542C0.798973 2.52884 1.21785 1.97266 1.74037 1.52332C2.26192 1.07399 2.87396 0.742013 3.53404 0.549886C4.3414 0.314234 5.19125 0.262331 6.02128 0.397987C6.85131 0.533642 7.64045 0.85342 8.33077 1.33384C9.08192 1.89515 9.6841 2.63192 10.0847 3.47975C10.5165 4.31021 10.8221 5.18716 11.2008 6.01762C11.535 6.84506 12.053 7.58567 12.7156 8.18347C13.0179 8.47409 13.3907 8.68086 13.7973 8.78339C14.204 8.88592 14.6303 8.88064 15.0342 8.7681C15.9058 8.44143 16.6489 7.84273 17.1536 7.06068C17.7316 6.2568 18.1833 5.28018 18.8145 4.33678C19.1355 3.84764 19.5172 3.40117 19.9505 3.00804C20.4071 2.61118 20.9377 2.30862 21.5118 2.11779C22.1043 1.91517 22.7412 1.88068 23.3521 2.01814C23.9719 2.17131 24.5177 2.53834 24.8934 3.05455C25.5977 3.99795 25.8368 5.04765 26.4082 5.5725C26.6675 5.83263 27.0118 5.99065 27.3782 6.01762C27.7818 6.02071 28.1811 5.9345 28.5484 5.76517C29.3497 5.36762 30.1284 4.92396 30.8794 4.43644C31.657 3.99071 32.4814 3.632 33.3375 3.36681C34.8527 2.91365 36.4116 2.62192 37.9881 2.49649C40.8449 2.25731 43.1369 2.18423 44.7314 2.1045C45.5564 2.02614 46.3875 2.03952 47.2095 2.14437Z" fill="#034833"/>
                                <path d="M45.4762 6.2697C45.4231 6.13018 46.1406 5.7382 47.2235 5.08712C47.7683 4.76158 48.4127 4.36296 49.1036 3.89126C49.4491 3.65873 49.768 3.39963 50.1666 3.13388C50.3373 3.0178 50.4954 2.88421 50.6383 2.73527C50.7579 2.61795 50.8527 2.47789 50.9173 2.32336C50.9506 2.19713 50.9173 2.20377 50.9173 2.15726C50.821 2.06916 50.7009 2.01139 50.5719 1.99117L49.283 1.64571C48.4592 1.41982 47.7218 1.20058 47.1039 0.981341C45.8682 0.582721 45.1108 0.263819 45.1573 0.124302C45.2038 -0.0152149 46.001 0.0379361 47.2833 0.250534C47.9476 0.356832 48.6784 0.502993 49.5155 0.675728L50.8443 0.968051C51.184 1.02987 51.4955 1.19726 51.7345 1.4464C51.8826 1.61431 51.9774 1.82242 52.0069 2.04432C52.0341 2.24825 52.0113 2.45574 51.9405 2.6489C51.8291 2.94985 51.6521 3.2222 51.4223 3.44614C51.235 3.63879 51.0254 3.80831 50.7978 3.95105C50.4124 4.23009 50.0205 4.47591 49.6484 4.70179C48.9845 5.09968 48.2916 5.44528 47.5756 5.7382C46.3399 6.25641 45.5294 6.40257 45.4762 6.2697Z" fill="#034833"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_3795_sss_r">
                                <rect width="52" height="9.86585" fill="white"/>
                                </clipPath>
                                </defs>
                            </svg>
                        </h6>
                        <h2 class="section__title-wrapper-title wow fadeInLeft animated" data-wow-delay=".3s">Meet Our Expert Coaching Consultants</h2>
                    </div>
                </div>
            </div>
            <div class="row mb-minus-30 justify-content-center">
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6">
                    <div class="team-4__item mb-30" onclick="openTeamModal('team-1')" style="cursor: pointer;">
                        <div class="team-4__item-thumb">
                            <div class="team-4__item-thumb-overlay"></div>
                            <img src="assets/imgs/home-4/team2.webp" alt="Mukta Sodhi">
                            <div class="team-4__item-thumb-social">
                                <ul>
                                    <li><a href="javascript:void(0);" onclick="event.stopPropagation(); openTeamModal('team-1');"><i class="fa-solid fa-user"></i></a></li>
                                    <li><a href="https://www.facebook.com/" onclick="event.stopPropagation();"><i class="fab fa-facebook-f"></i></a></li>
                                    <li><a href="https://instagram.com/" onclick="event.stopPropagation();"><i class="fa-brands fa-instagram"></i></a></li>
                                    <li><a href="https://www.linkedin.com/" onclick="event.stopPropagation();"><i class="fa-brands fa-linkedin"></i></a></li>
                                </ul>
                            </div>
                            <div class="team-4__item-content">
                                <h4 class="title"><a href="javascript:void(0);" onclick="event.stopPropagation(); openTeamModal('team-1');">Mukta Sodhi</a></h4>
                                <p class="dec">Director and Principal</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6">
                    <div class="team-4__item mb-30" onclick="openTeamModal('team-2')" style="cursor: pointer;">
                        <div class="team-4__item-thumb">
                            <div class="team-4__item-thumb-overlay"></div>
                            <img src="assets/imgs/home-4/team3.webp" alt="Shikha Tandon">
                            <div class="team-4__item-thumb-social">
                                <ul>
                                    <li><a href="javascript:void(0);" onclick="event.stopPropagation(); openTeamModal('team-2');"><i class="fa-solid fa-user"></i></a></li>
                                    <li><a href="https://www.facebook.com/" onclick="event.stopPropagation();"><i class="fab fa-facebook-f"></i></a></li>
                                    <li><a href="https://instagram.com/" onclick="event.stopPropagation();"><i class="fa-brands fa-instagram"></i></a></li>
                                    <li><a href="https://www.linkedin.com/" onclick="event.stopPropagation();"><i class="fa-brands fa-linkedin"></i></a></li>
                                </ul>
                            </div>
                            <div class="team-4__item-content">
                                <h4 class="title"><a href="javascript:void(0);" onclick="event.stopPropagation(); openTeamModal('team-2');">Shikha Tandon</a></h4>
                                <p class="dec">Tutor</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Member Modal Popup -->
    <div id="teamMemberModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 99999; background: rgba(0,0,0,0.75); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px;">
        <div style="background: #ffffff; border-radius: 16px; max-width: 650px; width: 100%; position: relative; box-shadow: 0 20px 40px rgba(0,0,0,0.3); overflow: hidden; animation: modalFadeIn 0.3s ease-out;">
            <button onclick="closeTeamModal()" style="position: absolute; top: 15px; right: 20px; background: #f0f0f0; border: none; font-size: 24px; font-weight: bold; color: #333; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 10; transition: all 0.2s;" onmouseover="this.style.background='#e32828'; this.style.color='#fff';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">&times;</button>
            <div style="padding: 40px 30px;" id="teamModalContent">
            </div>
        </div>
    </div>
    
    <!-- PTE IELTS NAATI WALL OF FAME START -->
    <section class="coaching__area gray-bg section-space position-relative overflow-hidden" style="background: #f6f8f7 !important; background-color: #f6f8f7 !important;">
        <div class="coaching__shape" style="position: absolute; top: 0; right: 0; opacity: 0.10 !important; pointer-events: none; z-index: 0;">
            <img src="assets/imgs/home-4/team-4-bg-shape.png" alt="bg shape" style="max-width: 600px; width: 100%;">
        </div>
        <div class="container" style="position: relative; z-index: 2;">
            <div class="row">
                <div class="col-12">
                    <div class="section__title-wrapper text-center mb-60 mb-xs-30">
                        <h6 class="section__title-wrapper-center-subtitle mb-10 wow fadeInLeft animated" data-wow-delay=".2s">
                            <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3795_sss_l)">
                                <path d="M4.78951 2.14437C5.58938 2.36766 6.41161 2.50135 7.24102 2.54299L13.9245 3.26714C15.4366 3.43986 16.9277 3.76256 18.3758 4.23048C19.165 4.49614 19.9243 4.84349 20.6413 5.2669C21.4175 5.78994 22.2251 6.26475 23.0596 6.68864C23.5625 6.92402 24.1122 7.04215 24.6674 7.03411C25.2786 6.99856 25.8565 6.7438 26.2951 6.3166C27.1388 5.44628 27.3713 4.38993 27.9228 3.71228C28.1509 3.37951 28.494 3.14288 28.8861 3.04791C29.3064 2.95474 29.7447 2.98472 30.1484 3.13427C31.0548 3.46398 31.8151 4.10423 32.2943 4.94135C32.8723 5.79839 33.3241 6.775 33.9818 7.69183C34.6219 8.67698 35.5705 9.42226 36.6791 9.81116C37.261 9.97733 37.8777 9.97733 38.4596 9.81116C39.0109 9.64765 39.5192 9.36403 39.9478 8.9807C40.7142 8.27735 41.3115 7.40973 41.6951 6.44282C42.0804 5.55257 42.3595 4.68889 42.7448 3.93151C43.1867 2.89622 43.989 2.05634 45.003 1.56765C46.0171 1.07897 47.1739 0.974642 48.259 1.27404C48.8354 1.41933 49.3741 1.6859 49.8393 2.05594C50.3044 2.42599 50.6852 2.89102 50.9564 3.41996C51.39 4.23627 51.5965 5.15404 51.5543 6.07742C51.5377 6.66905 51.4115 7.25247 51.1822 7.79813C51.0294 8.18346 50.9231 8.37613 50.9564 8.40271C50.9896 8.42928 51.149 8.26318 51.3749 7.89778C51.701 7.3528 51.9029 6.74258 51.9662 6.11063C52.0934 5.09968 51.9274 4.07346 51.4879 3.1542C51.2001 2.52884 50.7812 1.97266 50.2596 1.52332C49.7381 1.07399 49.126 0.742013 48.465 0.549886C47.6576 0.314234 46.8078 0.262331 45.9777 0.397987C45.1477 0.533642 43.3586 0.85342 43.6682 1.33384C42.9171 1.89515 42.3149 2.63192 41.9143 3.47975C41.4825 4.31021 41.1769 5.18716 40.7982 6.01762C40.464 6.84506 39.946 7.58567 39.2834 8.18347C38.9811 8.47409 38.6083 8.68086 38.2017 8.78339C37.7951 8.88592 37.3687 8.88064 36.9648 8.7681C36.0933 8.44143 35.3501 7.84273 34.8455 7.06068C34.2675 6.2568 33.8157 5.28018 33.1845 4.33678C32.8635 3.84764 32.4818 3.40117 32.0485 3.00804C31.5919 2.61118 31.0613 2.30862 30.4872 2.11779C29.8948 1.91517 29.2578 1.88068 23.3521 2.01814C28.0271 2.17131 27.4813 2.53834 27.1056 3.05455C26.4014 3.99795 26.1622 5.04765 25.5908 5.5725C25.3315 5.83263 24.9872 5.99065 24.6209 6.01762C24.2173 6.02071 23.8179 5.9345 23.4516 5.76517C22.6493 5.36762 21.8707 4.92396 21.1196 4.43644C20.342 3.99071 19.5177 3.632 18.6615 3.36681C17.1463 2.91365 15.5874 2.62192 14.0109 2.49649C11.1541 2.25731 8.86208 2.18423 7.2676 2.1045C6.44264 2.02614 5.61152 2.03952 4.78951 2.14437Z" fill="#034833"/>
                                <path d="M6.5238 6.2697C6.57695 6.13018 5.85945 5.7382 4.77653 5.08712C4.23175 4.76158 3.5873 4.36296 2.89636 3.89126C2.55089 3.65873 2.23199 3.39963 1.83337 3.13388C1.66268 3.0178 1.50459 2.88421 1.36167 2.73527C1.24212 2.61795 1.14726 2.47789 1.08265 2.32336C1.04943 2.19713 1.08265 2.20377 1.08265 2.15726C1.17899 2.06916 1.29914 2.01139 1.42811 1.99117L2.71699 1.64571C3.5408 1.41982 4.27825 1.20058 4.89611 0.981341C6.13183 0.582721 6.88921 0.263819 6.8427 0.124302C6.7962 -0.0152149 5.99897 0.0379361 4.71674 0.250534C4.05237 0.356832 3.32156 0.502993 2.48446 0.675728L1.15572 0.968051C0.816039 1.02987 0.504512 1.19726 0.265472 1.4464C0.117425 1.61431 0.0226135 1.82242 -0.00692081 2.04432C-0.0341129 2.24825 -0.0113082 2.45574 0.0595198 2.6489C0.170868 2.94985 0.347895 3.2222 0.577725 3.44614C0.76497 3.63879 0.974636 3.80831 1.20223 3.95105C1.58756 4.23009 1.97953 4.47591 2.35157 4.70179C3.0155 5.09968 3.70842 5.44528 4.42442 5.7382C5.66014 6.25641 6.47065 6.40257 6.5238 6.2697Z" fill="#034833"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_3795_sss_l">
                                <rect width="52" height="9.86585" fill="white" transform="matrix(-1 0 0 1 52 0.0664062)"/>
                                </clipPath>
                                </defs>
                            </svg>
                            Student Success Stories
                            <svg width="52" height="10" viewBox="0 0 52 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3795_sss_r)">
                                <path d="M47.2095 2.14437C46.4096 2.36766 45.5874 2.50135 44.758 2.54299L38.0745 3.26714C36.5625 3.43986 35.0713 3.76256 33.6232 4.23048C32.834 4.49614 32.0748 4.84349 31.3577 5.2669C30.5815 5.78994 29.7739 6.26475 28.9394 6.68864C28.4366 6.92402 27.8868 7.04215 27.3317 7.03411C26.7204 6.99856 26.1425 6.7438 25.704 6.3166C24.8602 5.44628 24.6277 4.38993 24.0763 3.71228C23.8482 3.37951 23.505 3.14288 23.1129 3.04791C22.6926 2.95474 22.2543 2.98472 21.8506 3.13427C20.9442 3.46398 20.1839 4.10423 19.7047 4.94135C19.1267 5.79839 18.675 6.775 18.0172 7.69183C17.3771 8.67698 16.4285 9.42226 15.3199 9.81116C14.738 9.97733 14.1213 9.97733 13.5394 9.81116C12.9881 9.64765 12.4799 9.36403 12.0512 8.9807C11.2848 8.27735 10.6885 7.40973 10.3039 6.44282C9.91959 5.55257 9.64054 4.68889 9.25521 3.93151C8.81334 2.89622 8.01098 2.05634 6.99695 1.56765C5.98293 1.07897 4.82607 0.974642 3.74 1.27404C3.16364 1.41933 2.62491 1.6859 2.15977 2.05594C1.69463 2.42599 1.3138 2.89102 1.04267 3.41996C0.609026 4.23627 0.40251 5.15404 0.444721 6.07742C0.461366 6.66905 0.587529 7.25247 0.816785 7.79813C0.969589 8.18346 1.07589 8.37613 1.04267 8.40271C1.00945 8.42928 0.849998 8.26318 0.624113 7.89778C0.297997 7.3528 0.0960956 6.74258 0.0328167 6.11063C-0.094422 5.09968 0.0716196 4.07346 0.511162 3.1542C0.798973 2.52884 1.21785 1.97266 1.74037 1.52332C2.26192 1.07399 2.87396 0.742013 3.53404 0.549886C4.3414 0.314234 5.19125 0.262331 6.02128 0.397987C6.85131 0.533642 7.64045 0.85342 8.33077 1.33384C9.08192 1.89515 9.6841 2.63192 10.0847 3.47975C10.5165 4.31021 10.8221 5.18716 11.2008 6.01762C11.535 6.84506 12.053 7.58567 12.7156 8.18347C13.0179 8.47409 13.3907 8.68086 13.7973 8.78339C14.204 8.88592 14.6303 8.88064 15.0342 8.7681C15.9058 8.44143 16.6489 7.84273 17.1536 7.06068C17.7316 6.2568 18.1833 5.28018 18.8145 4.33678C19.1355 3.84764 19.5172 3.40117 19.9505 3.00804C20.4071 2.61118 20.9377 2.30862 21.5118 2.11779C22.1043 1.91517 22.7412 1.88068 23.3521 2.01814C23.9719 2.17131 24.5177 2.53834 24.8934 3.05455C25.5977 3.99795 25.8368 5.04765 26.4082 5.5725C26.6675 5.83263 27.0118 5.99065 27.3782 6.01762C27.7818 6.02071 28.1811 5.9345 28.5484 5.76517C29.3497 5.36762 30.1284 4.92396 30.8794 4.43644C31.657 3.99071 32.4814 3.632 33.3375 3.36681C34.8527 2.91365 36.4116 2.62192 37.9881 2.49649C40.8449 2.25731 43.1369 2.18423 44.7314 2.1045C45.5564 2.02614 46.3875 2.03952 47.2095 2.14437Z" fill="#034833"/>
                                <path d="M45.4762 6.2697C45.4231 6.13018 46.1406 5.7382 47.2235 5.08712C47.7683 4.76158 48.4127 4.36296 49.1036 3.89126C49.4491 3.65873 49.768 3.39963 50.1666 3.13388C50.3373 3.0178 50.4954 2.88421 50.6383 2.73527C50.7579 2.61795 50.8527 2.47789 50.9173 2.32336C50.9506 2.19713 50.9173 2.20377 50.9173 2.15726C50.821 2.06916 50.7009 2.01139 50.5719 1.99117L49.283 1.64571C48.4592 1.41982 47.7218 1.20058 47.1039 0.981341C45.8682 0.582721 45.1108 0.263819 45.1573 0.124302C45.2038 -0.0152149 46.001 0.0379361 47.2833 0.250534C47.9476 0.356832 48.6784 0.502993 49.5155 0.675728L50.8443 0.968051C51.184 1.02987 51.4955 1.19726 51.7345 1.4464C51.8826 1.61431 51.9774 1.82242 52.0069 2.04432C52.0341 2.24825 52.0113 2.45574 51.9405 2.6489C51.8291 2.94985 51.6521 3.2222 51.4223 3.44614C51.235 3.63879 51.0254 3.80831 50.7978 3.95105C50.4124 4.23009 50.0205 4.47591 49.6484 4.70179C48.9845 5.09968 48.2916 5.44528 47.5756 5.7382C46.3399 6.25641 45.5294 6.40257 45.4762 6.2697Z" fill="#034833"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_3795_sss_r">
                                <rect width="52" height="9.86585" fill="white"/>
                                </clipPath>
                                </defs>
                            </svg>
                        </h6>
                        <h2 class="section__title-wrapper-title wow fadeInLeft animated" data-wow-delay=".3s">PTE, IELTS &amp; NAATI <br> Wall of Fame</h2>
                    </div>
                </div>
            </div>
            <div class="row mb-minus-30 justify-content-center">
                <!-- PTE Card -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-12">
                    <div class="coaching__item mb-30 white-bg" style="border-radius: 16px; overflow: hidden; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); transition: all 0.3s ease; height: calc(100% - 30px); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="coaching__item-midea mb-20" style="border-radius: 12px; overflow: hidden; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                <img class="img-fluid" src="/assets/imgs/home-4/champions1.webp" alt="PTE Student Score Report" style="max-height: 420px; width: 100%; object-fit: contain; padding: 8px;">
                            </div>
                        
                        </div>
                    </div>
                </div>

                <!-- IELTS Card -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-12">
                    <div class="coaching__item mb-30 white-bg" style="border-radius: 16px; overflow: hidden; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); transition: all 0.3s ease; height: calc(100% - 30px); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="coaching__item-midea mb-20" style="border-radius: 12px; overflow: hidden; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                <img class="img-fluid" src="/assets/imgs/home-4/champions2.webp" alt="IELTS Student Score Report" style="max-height: 420px; width: 100%; object-fit: contain; padding: 8px;">
                            </div>
                           
                        </div>
                    </div>
                </div>

                <!-- NAATI Card -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-12">
                    <div class="coaching__item mb-30 white-bg" style="border-radius: 16px; overflow: hidden; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); transition: all 0.3s ease; height: calc(100% - 30px); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="coaching__item-midea mb-20" style="border-radius: 12px; overflow: hidden; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                <img class="img-fluid" src="/assets/imgs/home-4/champions3.webp" alt="NAATI Student Score Report" style="max-height: 420px; width: 100%; object-fit: contain; padding: 8px;">
                            </div>
                         
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
    @keyframes modalFadeIn {
        from { opacity: 0; transform: translateY(-20px) scale(0.95); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .team-4__item {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .team-4__item:hover {
        transform: translateY(-5px);
    }
    </style>

    <script>
    const teamData = {
        'team-1': {
            name: 'Mukta Sodhi',
            role: 'Director and Principal',
            image: 'assets/imgs/home-4/team2.webp',
            experience: 'UWA Post Graduate Educator',
            bio: 'As the director and principal founder of High Hopes Tutoring Centre, I, Mukta Sodhi, bring a wealth of expertise to empower students. With a Bachelor of Science from India and a Post Graduation in Education from the University of Western Australia, I have honed my skills in Mathematics and Science education. Having worked as a full-time teacher in various high schools in Perth since 2017, I possess extensive knowledge of the Australian curriculum and understand the standards required to excel in this academic environment.',
            skills: ['Director & Principal Founder', 'B.Sc & Post Grad in Education (UWA)', 'Perth High School Teacher (since 2017)', 'Australian Curriculum Specialist']
        },
        'team-2': {
            name: 'Shikha Tandon',
            role: 'Tutor',
            image: 'assets/imgs/home-4/team3.webp',
            experience: '10+ Years Experience',
            bio: 'At High Hopes, our key to success lies in selecting top-tier experts like Shikha Tandon, who brings over 10 years of experience in guiding students to achieve their best. With an IELTS band score of 7.5+ and a track record of a 99% success rate, Shikha has the skills and insights to help you excel in your PTE and IELTS exams.',
            skills: ['10+ Years Teaching Experience', 'IELTS Band Score 7.5+', '99% Student Success Rate', 'PTE & IELTS Exam Specialist']
        }
    };

    function openTeamModal(id) {
        const data = teamData[id];
        if (!data) return;
        const content = `
            <div style="display: flex; flex-wrap: wrap; gap: 25px; align-items: center;">
                <div style="flex: 1 1 200px; max-width: 220px; text-align: center; margin: 0 auto;">
                    <img src="${data.image}" alt="${data.name}" style="width: 100%; border-radius: 12px; object-fit: cover; box-shadow: 0 8px 20px rgba(0,0,0,0.15);">
                    <span style="display: inline-block; margin-top: 12px; background: #e32828; color: #fff; font-size: 12px; font-weight: 600; padding: 4px 14px; border-radius: 20px;">${data.experience}</span>
                </div>
                <div style="flex: 2 1 280px;">
                    <h3 style="margin: 0 0 5px 0; color: #162B4D; font-size: 24px; font-weight: 700;">${data.name}</h3>
                    <p style="color: #e32828; font-weight: 600; font-size: 14px; margin-bottom: 15px;">${data.role}</p>
                    <p style="color: #555; font-size: 14px; line-height: 1.6; margin-bottom: 20px;">${data.bio}</p>
                    <h5 style="font-size: 13px; color: #162B4D; margin-bottom: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Key Expertise</h5>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                        ${data.skills.map(skill => `<span style="background: #f0f4f8; color: #162B4D; font-size: 12px; padding: 5px 12px; border-radius: 6px; font-weight: 500;">✓ ${skill}</span>`).join('')}
                    </div>
                </div>
            </div>
        `;
        document.getElementById('teamModalContent').innerHTML = content;
        document.getElementById('teamMemberModal').style.display = 'flex';
    }

    function closeTeamModal() {
        document.getElementById('teamMemberModal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('teamMemberModal');
        if (event.target === modal) {
            closeTeamModal();
        }
    };
    </script>
