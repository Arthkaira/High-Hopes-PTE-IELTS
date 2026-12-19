<style>
    .thank-you-page { padding: 86px 0 100px; background: #f8fafc; }
    .thank-you-card { max-width: 820px; margin: 0 auto; padding: 58px 40px; border: 1px solid #e3eaf1; border-radius: 20px; background: #ffffff; box-shadow: 0 12px 35px rgba(22, 43, 77, .07); text-align: center; }
    .thank-you-icon { display: flex; width: 82px; height: 82px; align-items: center; justify-content: center; margin: 0 auto 24px; border-radius: 50%; background: #eaf8ef; color: #198754; font-size: 43px; }
    .thank-you-card .eyebrow { margin: 0 0 10px; color: #e5232b; font-size: 13px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; }
    .thank-you-card h2 { margin: 0 0 16px; color: #162b4d; font-size: clamp(32px, 5vw, 48px); line-height: 1.15; }
    .thank-you-card .message { max-width: 640px; margin: 0 auto 28px; color: #5d6b83; font-size: 16px; line-height: 1.75; }
    .thank-you-card .next-step { max-width: 640px; margin: 0 auto 30px; padding: 16px 20px; border-left: 3px solid #e5232b; border-radius: 8px; background: #fff4f4; color: #526174; font-size: 14px; line-height: 1.65; text-align: left; }
    .thank-you-actions { display: flex; align-items: center; justify-content: center; gap: 14px; flex-wrap: wrap; }
    .thank-you-actions .rr-btn { min-width: 150px; justify-content: center; }
    .thank-you-actions .outline-btn { display: inline-flex; min-width: 150px; min-height: 54px; align-items: center; justify-content: center; padding: 14px 24px; border: 1px solid #162b4d; border-radius: 30px; color: #162b4d; font-size: 14px; font-weight: 700; text-decoration: none; }
    .thank-you-actions .outline-btn:hover { background: #162b4d; color: #ffffff; }
    @media (max-width: 575px) { .thank-you-page { padding: 55px 0 70px; } .thank-you-card { padding: 40px 22px; } .thank-you-card h2 { font-size: 34px; } .thank-you-card .message { font-size: 15px; } .thank-you-actions { flex-direction: column; } .thank-you-actions .rr-btn, .thank-you-actions .outline-btn { width: 100%; } }
</style>

<section class="thank-you-page">
    <div class="container">
        <div class="thank-you-card">
            <div class="thank-you-icon" aria-hidden="true"><i class="fa-solid fa-circle-check"></i></div>
            <p class="eyebrow">Enquiry received</p>
            <h2>Thank You for Contacting Us!</h2>
            <div class="thank-you-actions">
                <a href="/" class="rr-btn">Back to Home <i class="fa-solid fa-arrow-right"></i></a>
                <a href="/courses" class="outline-btn">Explore Courses</a>
            </div>
        </div>
    </div>
</section>
