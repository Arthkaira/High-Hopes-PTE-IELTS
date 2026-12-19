<?php
$vcBtmBarPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$vcBtmBarPath = rtrim($vcBtmBarPath, '/') ?: '/';
?>

<!-- Mobile quick-navigation bar -->
<nav class="vc-btm-bar" aria-label="Quick navigation">
    <a class="vc-btm-bar__item<?php echo $vcBtmBarPath === '/' ? ' vc-btm-bar__item--current' : ''; ?>"
       href="/"
       aria-label="Home"
       <?php echo $vcBtmBarPath === '/' ? 'aria-current="page"' : ''; ?>>
        <span class="vc-btm-bar__icon"><i class="fas fa-home" aria-hidden="true"></i></span>
        <span class="vc-btm-bar__label">Home</span>
    </a>

    <a class="vc-btm-bar__item" href="tel:+61431549455" aria-label="Call us">
        <span class="vc-btm-bar__icon"><i class="fas fa-phone" aria-hidden="true"></i></span>
        <span class="vc-btm-bar__label">Call</span>
    </a>

    <a class="vc-btm-bar__item" href="mailto:info@highhopesptenielts.com.au" aria-label="Email us">
        <span class="vc-btm-bar__icon"><i class="fas fa-envelope" aria-hidden="true"></i></span>
        <span class="vc-btm-bar__label">Mail</span>
    </a>

    <a class="vc-btm-bar__item vc-btm-bar__item--whatsapp"
       href="https://wa.me/61431549455"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Chat on WhatsApp">
        <span class="vc-btm-bar__icon">
            <svg class="vc-whatsapp-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path fill="currentColor" d="M12 2a10 10 0 0 0-8.66 15L2 22l5-1.31A10 10 0 1 0 12 2Z"></path>
                <path class="vc-whatsapp-svg__phone" d="M16.75 13.72c-.23-.12-1.36-.67-1.57-.75-.21-.08-.36-.12-.51.12-.15.23-.59.75-.72.9-.13.15-.26.17-.49.06-.23-.12-.98-.36-1.86-1.14-.69-.61-1.15-1.36-1.28-1.59-.13-.23-.01-.35.1-.46.1-.1.23-.26.34-.39.11-.13.15-.23.23-.38.08-.15.04-.29-.02-.4-.06-.12-.51-1.23-.7-1.68-.18-.44-.37-.38-.51-.39h-.43c-.15 0-.4.06-.61.29-.21.23-.8.78-.8 1.9 0 1.12.82 2.2.93 2.35.1.15 1.61 2.46 3.9 3.45.55.24.98.38 1.31.49.55.17 1.05.15 1.45.09.44-.07 1.36-.56 1.55-1.1.19-.54.19-1 .13-1.1-.05-.1-.2-.15-.43-.26Z"></path>
            </svg>
        </span>
        <span class="vc-btm-bar__label">WhatsApp</span>
    </a>

    <a class="vc-btm-bar__item" href="/enquire" aria-label="Make an enquiry">
        <span class="vc-btm-bar__icon"><i class="fas fa-comment-dots" aria-hidden="true"></i></span>
        <span class="vc-btm-bar__label">Enquire</span>
    </a>
</nav>

<!-- Tablet and desktop WhatsApp action -->
<a class="vc-whatsapp-float"
   href="https://wa.me/61431549455"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Chat with us on WhatsApp">
    <svg class="vc-whatsapp-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path fill="currentColor" d="M12 2a10 10 0 0 0-8.66 15L2 22l5-1.31A10 10 0 1 0 12 2Z"></path>
        <path class="vc-whatsapp-svg__phone" d="M16.75 13.72c-.23-.12-1.36-.67-1.57-.75-.21-.08-.36-.12-.51.12-.15.23-.59.75-.72.9-.13.15-.26.17-.49.06-.23-.12-.98-.36-1.86-1.14-.69-.61-1.15-1.36-1.28-1.59-.13-.23-.01-.35.1-.46.1-.1.23-.26.34-.39.11-.13.15-.23.23-.38.08-.15.04-.29-.02-.4-.06-.12-.51-1.23-.7-1.68-.18-.44-.37-.38-.51-.39h-.43c-.15 0-.4.06-.61.29-.21.23-.8.78-.8 1.9 0 1.12.82 2.2.93 2.35.1.15 1.61 2.46 3.9 3.45.55.24.98.38 1.31.49.55.17 1.05.15 1.45.09.44-.07 1.36-.56 1.55-1.1.19-.54.19-1 .13-1.1-.05-.1-.2-.15-.43-.26Z"></path>
    </svg>
    <span class="vc-whatsapp-float__pulse" aria-hidden="true"></span>
</a>

<style>
    .vc-btm-bar,
    .vc-whatsapp-float {
        display: none;
    }

    /* Mobile only: app-style bottom navigation */
    @media (max-width: 767.98px) {
        body {
            padding-bottom: 108px;
        }

        .vc-btm-bar {
            position: fixed;
            right: 12px;
            bottom: max(12px, env(safe-area-inset-bottom));
            left: 12px;
            z-index: 99999;

            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            align-items: center;
            width: min(560px, calc(100% - 24px));
            height: 74px;
            margin: 0 auto;
            padding: 6px;
            box-sizing: border-box;

            background: rgba(255, 250, 250, 0.98);
            border: 1px solid rgba(229, 35, 43, 0.18);
            border-top: 3px solid var(--rr-theme-primary, #E5232B);
            border-radius: 22px;
            box-shadow: 0 14px 38px rgba(22, 43, 77, 0.18);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        .vc-btm-bar__item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 0;
            height: 62px;
            padding: 3px 2px;
            color: var(--rr-heading-primary, #162B4D);
            border-radius: 16px;
            text-decoration: none;
            transition: color 0.22s ease, background-color 0.22s ease, transform 0.22s ease;
        }

        .vc-btm-bar__item:hover,
        .vc-btm-bar__item:focus-visible,
        .vc-btm-bar__item--current {
            color: var(--rr-theme-primary, #E5232B);
            background: var(--rr-background-gray, #FDE9EA);
        }

        .vc-btm-bar__item:active {
            transform: scale(0.94);
        }

        .vc-btm-bar__icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 31px;
            height: 31px;
            margin-bottom: 3px;
            font-size: 17px;
            line-height: 1;
        }

        .vc-whatsapp-svg {
            display: block;
            width: 18px;
            height: 18px;
            color: var(--rr-heading-primary, #162B4D);
        }

        .vc-whatsapp-svg__phone {
            fill: #ffffff;
        }

        .vc-btm-bar__label {
            max-width: 100%;
            overflow: hidden;
            font-size: 10px;
            font-weight: 600;
            line-height: 1.1;
            letter-spacing: 0.01em;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .vc-btm-bar__item--whatsapp {
            color: var(--rr-heading-primary, #162B4D);
        }

        .vc-btm-bar__item--whatsapp .vc-btm-bar__label {
            color: var(--rr-heading-primary, #162B4D);
        }

        .vc-btm-bar__item:focus-visible,
        .vc-whatsapp-float:focus-visible {
            outline: 3px solid rgba(229, 35, 43, 0.55);
            outline-offset: 3px;
        }
    }

    /* Tablet + desktop only: floating WhatsApp button */
    @media (min-width: 768px) {
        .vc-whatsapp-float {
            position: fixed;
            right: 48px;
            bottom: 120px;
            z-index: 99999;

            display: flex;
            align-items: center;
            justify-content: center;
            width: 62px;
            height: 62px;
            color: #ffffff;
            background: #25d366;
            border: 4px solid #ffffff;
            border-radius: 50%;
            box-shadow: 0 10px 26px rgba(37, 211, 102, 0.38), 0 5px 16px rgba(22, 43, 77, 0.2);
            font-size: 31px;
            line-height: 1;
            text-decoration: none;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .vc-whatsapp-float .vc-whatsapp-svg {
            display: block;
            width: 31px;
            height: 31px;
            color: #ffffff;
        }

        .vc-whatsapp-float .vc-whatsapp-svg__phone {
            fill: #25d366;
        }

        .vc-whatsapp-float:hover {
            color: #ffffff;
            transform: translateY(-4px) scale(1.06);
            box-shadow: 0 14px 30px rgba(37, 211, 102, 0.46), 0 6px 18px rgba(22, 43, 77, 0.22);
        }

        .vc-whatsapp-float__pulse {
            position: absolute;
            inset: -6px;
            z-index: -1;
            border: 2px solid rgba(37, 211, 102, 0.45);
            border-radius: 50%;
            animation: vc-whatsapp-pulse 2.4s ease-out infinite;
        }
    }

    @keyframes vc-whatsapp-pulse {
        0% {
            opacity: 0.8;
            transform: scale(0.92);
        }
        70%,
        100% {
            opacity: 0;
            transform: scale(1.3);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .vc-btm-bar__item,
        .vc-whatsapp-float {
            transition: none;
        }

        .vc-whatsapp-float__pulse {
            animation: none;
        }
    }
</style>
