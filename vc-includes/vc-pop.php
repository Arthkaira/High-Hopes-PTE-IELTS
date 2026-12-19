<div class="vc-pop" data-vc-pop hidden>
    <div class="vc-pop__backdrop" data-vc-pop-close></div>

    <section class="vc-pop__dialog"
             role="dialog"
             aria-modal="true"
             aria-labelledby="vc-pop-title"
             aria-describedby="vc-pop-description"
             tabindex="-1">
        <button class="vc-pop__close" type="button" data-vc-pop-close aria-label="Close popup">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>

        <div class="vc-pop__decor vc-pop__decor--one" aria-hidden="true"></div>
        <div class="vc-pop__decor vc-pop__decor--two" aria-hidden="true"></div>

        <div class="vc-pop__content">
            <!--<span class="vc-pop__eyebrow">Free weekly session</span>-->

            <h2 class="vc-pop__title" id="vc-pop-title">
                FREE &nbsp; PTE &nbsp; <br class="vc-pop__title-break"> &nbsp;Demo Class!
            </h2>

            <div class="vc-pop__schedule" aria-label="Class schedule">
                <span>
                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    <strong>Every Monday at 6:15 PM</strong>
                </span>
            
                <span>
                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    <strong>Thursday  at 6:15 PM</strong>
                </span>
            </div>

            <p class="vc-pop__welcome">Walk-ins Welcome!</p>

            <p class="vc-pop__description" id="vc-pop-description">
                Experience expert guidance, proven strategies &amp; real test insights, all for <strong>FREE!</strong>
            </p>

            <div class="vc-pop__mode">
                <i class="fa-solid fa-laptop" aria-hidden="true"></i>
                <span>Face-to-Face or Online Coaching</span>
            </div>

            <a class="vc-pop__cta" href="/enquire">
                Enquire Now
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </section>
</div>

<style>
    .vc-pop[hidden] {
        display: none;
    }

    .vc-pop {
        --vc-pop-red: var(--rr-theme-primary, #E5232B);
        --vc-pop-navy: var(--rr-heading-primary, #162B4D);
        --vc-pop-blush: var(--rr-background-gray, #FDE9EA);

        position: fixed;
        inset: 0;
        z-index: 100000;
        display: grid;
        place-items: center;
        padding: 24px;
        font-family: var(--rr-ff-body, 'Plus Jakarta Sans', sans-serif);
    }

    .vc-pop__backdrop {
        position: absolute;
        inset: 0;
        background: rgba(22, 43, 77, 0.66);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        animation: vc-pop-fade-in 0.25s ease both;
    }

    .vc-pop__dialog {
        position: relative;
        z-index: 1;
        width: min(100%, 560px);
        max-height: min(700px, calc(100vh - 48px));
        overflow: hidden;
        border: 1px solid rgba(229, 35, 43, 0.16);
        border-radius: 28px;
        background: #ffffff;
        box-shadow: 0 30px 90px rgba(7, 18, 42, 0.32);
        animation: vc-pop-slide-up 0.35s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    .vc-pop__dialog::before {
        position: absolute;
        inset: 0 0 auto;
        height: 8px;
        background: linear-gradient(90deg, var(--vc-pop-red), #ff656a, var(--vc-pop-red));
        content: '';
    }

    .vc-pop__content {
        position: relative;
        z-index: 2;
        padding: 48px 48px 44px;
        text-align: center;
    }

    .vc-pop__close {
        position: absolute;
        top: 18px;
        right: 18px;
        z-index: 3;
        display: grid;
        width: 38px;
        height: 38px;
        place-items: center;
        color: var(--vc-pop-navy);
        border: 1px solid rgba(22, 43, 77, 0.1);
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.86);
        cursor: pointer;
        font-size: 15px;
        transition: color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
    }

    .vc-pop__close:hover {
        color: #ffffff;
        background: var(--vc-pop-red);
        transform: rotate(90deg);
    }

    .vc-pop__close:focus-visible,
    .vc-pop__cta:focus-visible {
        outline: 3px solid rgba(229, 35, 43, 0.3);
        outline-offset: 3px;
    }

    .vc-pop__eyebrow {
        display: inline-flex;
        align-items: center;
        min-height: 28px;
        padding: 5px 13px;
        color: var(--vc-pop-red);
        border-radius: 999px;
        background: var(--vc-pop-blush);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.11em;
        line-height: 1;
        text-transform: uppercase;
    }

    .vc-pop__title {
        margin: 18px 0 16px;
        color: var(--vc-pop-navy);
        font-size: clamp(32px, 6vw, 50px);
        font-weight: 800;
        letter-spacing: -0.045em;
        line-height: 1.04;
    }

    .vc-pop__title-break {
        display: none;
    }

    .vc-pop__schedule {
        display: grid;
        gap: 9px;
        margin: 0 auto 22px;
        width: min(100%, 380px);
        color: var(--vc-pop-navy);
        font-size: 15px;
        font-weight: 700;
        line-height: 1.45;
    }

    .vc-pop__schedule span {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    
    .vc-pop__schedule span strong {
        display: inline-block;
        padding: 5px 10px;
        color: #E5232B;
        background: #FDE9EA;
        border-radius: 6px;
        font-weight: 800;
        line-height: 1.3;
    }

    .vc-pop__schedule i {
        color: var(--vc-pop-red);
        font-size: 14px;
    }

    .vc-pop__welcome {
        margin: 0 0 18px;
        color: var(--vc-pop-red);
        font-size: 21px;
        font-weight: 800;
        line-height: 1.3;
    }

    .vc-pop__description {
        max-width: 430px;
        margin: 0 auto 22px;
        color: #5e6877;
        font-size: 15px;
        line-height: 1.7;
    }

    .vc-pop__description strong {
        color: var(--vc-pop-red);
        font-weight: 800;
    }

    .vc-pop__mode {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        margin-bottom: 28px;
        padding: 10px 16px;
        color: var(--vc-pop-navy);
        border: 1px solid rgba(22, 43, 77, 0.1);
        border-radius: 999px;
        background: #fff8f8;
        font-size: 13px;
        font-weight: 700;
    }

    .vc-pop__mode i {
        color: var(--vc-pop-red);
    }

    .vc-pop__cta {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        min-width: 190px;
        padding: 15px 24px;
        color: #ffffff;
        border-radius: 999px;
        background: var(--vc-pop-red);
        box-shadow: 0 12px 24px rgba(229, 35, 43, 0.22);
        font-size: 15px;
        font-weight: 800;
        text-decoration: none;
        transition: background-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    .vc-pop__cta:hover {
        color: #ffffff;
        background: #c91f27;
        box-shadow: 0 16px 28px rgba(229, 35, 43, 0.28);
        transform: translateY(-2px);
    }

    .vc-pop__cta i {
        transition: transform 0.2s ease;
    }

    .vc-pop__cta:hover i {
        transform: translateX(3px);
    }

    .vc-pop__decor {
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
    }

    .vc-pop__decor--one {
        top: -115px;
        left: -80px;
        width: 250px;
        height: 250px;
        background: rgba(253, 233, 234, 0.82);
    }

    .vc-pop__decor--two {
        right: -70px;
        bottom: -110px;
        width: 230px;
        height: 230px;
        border: 26px solid rgba(229, 35, 43, 0.06);
    }

    body.vc-pop-is-open {
        overflow: hidden;
    }

    @keyframes vc-pop-fade-in {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes vc-pop-slide-up {
        from {
            opacity: 0;
            transform: translateY(22px) scale(0.97);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    @media (max-width: 575.98px) {
        .vc-pop {
            padding: 16px;
        }

        .vc-pop__dialog {
            max-height: calc(100vh - 32px);
            border-radius: 23px;
        }

        .vc-pop__content {
            padding: 42px 22px 28px;
        }

        .vc-pop__close {
            top: 13px;
            right: 13px;
            width: 34px;
            height: 34px;
        }

        .vc-pop__title {
            margin-top: 15px;
            font-size: 34px;
        }

        .vc-pop__title-break {
            display: block;
        }

        .vc-pop__schedule {
            font-size: 13px;
        }

        .vc-pop__schedule span {
            justify-content: flex-start;
            text-align: left;
        }

        .vc-pop__welcome {
            margin-bottom: 14px;
            font-size: 19px;
        }

        .vc-pop__description {
            font-size: 14px;
            line-height: 1.6;
        }

        .vc-pop__mode {
            margin-bottom: 22px;
            padding: 9px 12px;
            font-size: 12px;
        }

        .vc-pop__cta {
            width: 100%;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .vc-pop__backdrop,
        .vc-pop__dialog,
        .vc-pop__close,
        .vc-pop__cta {
            animation: none;
            transition: none;
        }
    }
</style>

<script>
(function () {
    var popup = document.querySelector('[data-vc-pop]');

    if (!popup) {
        return;
    }

    var dialog = popup.querySelector('.vc-pop__dialog');
    var closeButtons = popup.querySelectorAll('[data-vc-pop-close]');
    var previousFocusedElement = null;

    function openPopup() {
        previousFocusedElement = document.activeElement;
        popup.hidden = false;
        document.body.classList.add('vc-pop-is-open');
        dialog.focus();
    }

    function closePopup() {
        popup.hidden = true;
        document.body.classList.remove('vc-pop-is-open');

        if (previousFocusedElement && typeof previousFocusedElement.focus === 'function') {
            previousFocusedElement.focus();
        }
    }

    closeButtons.forEach(function (button) {
        button.addEventListener('click', closePopup);
    });

    document.addEventListener('keydown', function (event) {
        if (!popup.hidden && event.key === 'Escape') {
            closePopup();
        }
    });

    window.setTimeout(openPopup, 700);
}());
</script>
