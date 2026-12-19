<div class="backtotop-wrap cursor-pointer">
    <svg class="backtotop-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
        <path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98" />
    </svg>
</div>
<div class="fix">
    <div class="offcanvas__area">
        <div class="offcanvas__wrapper">
            <div class="offcanvas__content">
                <div class="offcanvas__top d-flex justify-content-between align-items-center">
                    <div class="offcanvas__logo">
                        <a href="/">
                            <img src="/assets/imgs/logo/logo.webp" alt="logo not found">
                        </a>
                    </div>
                    <div class="offcanvas__close">
                        <button class="offcanvas-close-icon animation--flip" aria-label="Close Menu">
                                <span class="offcanvas-m-lines">
                              <span class="offcanvas-m-line line--1"></span><span class="offcanvas-m-line line--2"></span><span class="offcanvas-m-line line--3"></span>
                                </span>
                        </button>
                    </div>
                </div>
                <div class="mobile-menu fix"></div>
               <div class="offcanvas__social">
    <h3 class="offcanvas__title mb-20">Subscribe &amp; Follow</h3>

    <ul>
        <li>
            <a href="https://www.facebook.com/highhopesptenielts/"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="Facebook">
                <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
            </a>
        </li>

        <li>
            <a href="https://www.instagram.com/highhopes.pte/"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="Instagram">
                <i class="fa-brands fa-instagram" aria-hidden="true"></i>
            </a>
        </li>
    </ul>
</div>
                <div class="offcanvas__btn d-sm-none">
                    <div class="header__btn-wrap">
                        <a class="rr-btn btn-hover-white" href="/enquire">Enquire Now<span><i class="fa-regular fa-angle-right"></i></span></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="offcanvas__overlay"></div>
<div class="offcanvas__overlay-white"></div>

<style>
    .header-logo-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 150px;
        height: 150px;
        padding: 13px;
        background: #fff;
        border-radius: 50%;
        position: relative;
        z-index: 200;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 10px 28px rgba(22, 43, 77, 0.14);
        border: 1px solid rgba(22, 43, 77, 0.05);
        margin-left: 0;
    }
    .header-logo-badge:hover {
        transform: scale(1.05);
    }
    .header-logo-badge img {
        max-height: 124px;
        max-width: 124px;
        width: auto;
        display: block;
        object-fit: contain;
        border-radius: 0 !important;
    }

    /* Keep the badge floating between the navigation and hero, like the reference logo. */
    .header-4.header-8 .header__logo {
        position: relative;
        width: 155px;
        height: 1px;
    }
    .header-4.header-8 .header-logo-badge {
        position: absolute;
        top: -43px;
        left: 0;
    }

    /* Course dropdown: icons, separators and a cleaner compact layout. */
    .header-4.header-8 .main-menu ul li .submenu {
        min-width: 238px;
        padding: 12px 0 4px;
        border-radius: 0 0 10px 10px;
    }
    .header-4.header-8 .header-4__middle .mean__menu-wrapper .main-menu .mobile-menu ul li .submenu li a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 25px !important;
        border-bottom: 1px solid #edf0f5;
        transition: all 0.25s ease-in-out;
    }
    .header-4.header-8 .header-4__middle .mean__menu-wrapper .main-menu .mobile-menu ul li .submenu li:last-child a {
        border-bottom: 0;
    }
    .header-4.header-8 .header-4__middle .mean__menu-wrapper .main-menu .mobile-menu ul li .submenu li a::before {
        display: none;
    }
    .header-4.header-8 .header-4__middle .mean__menu-wrapper .main-menu .mobile-menu ul li .submenu li a i {
        width: 18px;
        color: var(--rr-theme-primary);
        font-size: 15px;
        text-align: center;
    }
    .header-4.header-8 .header-4__middle .mean__menu-wrapper .main-menu .mobile-menu ul li .submenu li:hover > a {
        padding-inline-start: 25px !important;
        background: #fff7f7;
    }

    /* Add breathing room between the primary navigation links. */
    .header-4.header-8 .header-4__middle .main-menu .mobile-menu > ul > li {
        margin-inline-end: 34px !important;
    }
    .header-4.header-8 .header-4__middle .main-menu .mobile-menu > ul > li:last-child {
        margin-inline-end: 0 !important;
    }

    @media (max-width: 1399px) and (min-width: 1200px) {
        .header-4.header-8 .header-4__middle .main-menu .mobile-menu > ul > li {
            margin-inline-end: 22px !important;
        }
    }

    @media (max-width: 1199px) {
        .header-4.header-8 .header__logo {
            width: 150px;
            height: auto;
        }
        .header-4.header-8 .header-logo-badge {
            position: relative;
            top: auto;
            left: auto;
            width: 120px;
            height: 120px;
            padding: 11px;
        }
        .header-4.header-8 .header-logo-badge img {
            max-height: 98px;
            max-width: 98px;
        }

    /* Mobile social icons */
    .offcanvas__social ul {
        display: flex !important;
        gap: 10px !important;
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
    }

    .offcanvas__social ul li {
        margin: 0 !important;
        padding: 0 !important;
    }

    .offcanvas__social ul li a {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 42px !important;
        height: 42px !important;
        background: #ffffff !important;
        color: #162B4D !important;
        border-radius: 50% !important;
        opacity: 1 !important;
        visibility: visible !important;
    }

    .offcanvas__social ul li a i {
        color: #162B4D !important;
        font-size: 17px !important;
        opacity: 1 !important;
        visibility: visible !important;
    }

    /* Space for bottom fixed buttons */
    .offcanvas__content {
        padding-bottom: 130px !important;
    }

    /* Enquire button */
    .offcanvas__btn {
        display: block !important;
        position: relative !important;
        z-index: 100 !important;
        margin-top: 25px !important;
        margin-bottom: 30px !important;
    }

    .offcanvas__btn .header__btn-wrap {
        display: block !important;
    }

    .offcanvas__btn .rr-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
}

    @media (max-width: 575px) {
        .header-4.header-8 .header-logo-badge {
            width: 92px;
            height: 92px;
            padding: 8px;
        }
        .header-4.header-8 .header-logo-badge img {
            max-height: 76px;
            max-width: 76px;
        }
    }

    @media (min-width: 1200px) {
        .header-4.header-8.rs-sticky .header-logo-badge {
            width: 124px;
            height: 124px;
            top: -48px;
            padding: 11px;
        }
        .header-4.header-8.rs-sticky .header-logo-badge img {
            max-height: 102px;
            max-width: 102px;
        }
    }
    /* Social Icons - White to Blue Hover */
.offcanvas__social ul li a,
.top-social ul li a {
    color: #ffffff !important;
    transition: color 0.3s ease, transform 0.3s ease;
}

.offcanvas__social ul li a:hover,
.top-social ul li a:hover {
    color: #162B4D !important;
    background: transparent !important;
}

.offcanvas__social ul li a:hover i,
.top-social ul li a:hover i {
    color: #162B4D !important;
}


</style>

<header>
    <div id="header-sticky" class="header__area header-4 header-8 white-bg">
        <div class="header-4__top-bar header-8__top-bar">
            <div class="container">
                <div class="header-4__top-bar-inner header-8__top-bar-inner">
                    <ul class="top-bar-list">
                        <li><a href="tel:0431549455"><i class="fa-solid fa-phone"></i> &nbsp; 0431 &nbsp; 549 &nbsp; 455</a></li>
                        <li><i class="fa-solid fa-location-dot"></i> Suite 18/2 Batman Rd, Canning Vale WA 6155</li>
                    </ul>
                    <div class="top-social">
                        <h6>Follow us:</h6>
                        <ul class="list">
                            <li><a href="https://www.facebook.com/highhopesptenielts/" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a></li>
                            <li><a href="https://www.instagram.com/highhopes.pte" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="container">
            <div class="mega__menu-wrapper p-relative">
                <div class="header__main header-4__main">
                    <div class="header__left header-4__left">
                        <div class="header__logo">
                            <a href="/" class="header-logo-badge">
                                <img src="/assets/imgs/logo/logo.webp" alt="High Hopes Logo">
                            </a>
                        </div>
                    </div>
                    <div class="header-4__wrap header-8__wrap">
                        <div class="header__middle header-4__middle header-8__middle">
                            <div class="mean__menu-wrapper d-none d-xl-block">
                                <div class="main-menu">
                                    <nav id="mobile-menu" class="mobile-menu">
                                        <ul>
                                            <li>
                                                <a href="/">Home</a>
                                            </li>
                                            <li class="has-dropdown">
                                                <a href="/courses">Courses</a>
                                                <ul class="submenu">
                                                    <li><a href="/course/pte"><i class="fa-solid fa-book-open" aria-hidden="true"></i><span>PTE</span></a></li>
                                                    <li><a href="/course/ielts"><i class="fa-solid fa-language" aria-hidden="true"></i><span>IELTS</span></a></li>
                                                    <li><a href="/course/naati-ccl"><i class="fa-solid fa-comments" aria-hidden="true"></i><span>NAATI CCL</span></a></li>
                                                </ul>
                                            </li>
                                            <li>
                                                <a href="/about">About Us</a>
                                            </li>
                                            <li>
                                                <a href="/blogs">Blog</a>
                                            </li>
                                            <li>
                                                <a href="/contact">Contact</a>
                                            </li>
                                        </ul>
                                    </nav>
                                </div>
                            </div>
                        </div>
                        <div class="header__btn-wrap d-none d-sm-inline-flex">
                            <a href="/enquire" class="rr-btn">Enquire Now <i
                                    class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                    <div class="header__hamburger ml-20 d-xl-none">
                        <div class="sidebar__toggle">
                            <button class="bar-icon" aria-label="Open Menu">
                                <span></span>
                                <span></span>
                                <span></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<div id="popup-search-box">
    <div class="box-inner-wrap d-flex align-items-center">
        <form id="form" action="#" method="get" role="search">
            <input id="popup-search" type="text" name="s" placeholder="Type keywords here...">
        </form>
        <div class="search-close"><i class="fa-sharp fa-regular fa-xmark"></i></div>
    </div>
</div>
