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
        grid-template-columns: 72px minmax(0, 1fr) 24px;
        align-items: center;
        gap: 17px;
    }
    .ntb-price {
        width: 72px;
        height: 72px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--ntb-red);
        border-radius: 50%;
        background: var(--ntb-navy);
        color: #ffffff;
        font-size: 16px;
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
        display: grid;
        gap: 8px;
        flex: 1;
        margin: 22px 0 20px;
        padding-top: 17px;
        border-top: 1px solid #e8eef3;
    }
    .ntb-details-title {
        margin-bottom: 1px;
        color: var(--ntb-navy);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
    }
    .ntb-detail-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 9px 11px;
        border-radius: 8px;
        background: #f5f7f9;
        color: #586b82;
        font-size: 11px;
        line-height: 1.25;
    }
    .ntb-detail-row strong {
        color: var(--ntb-navy);
        font-size: 11px;
        font-weight: 800;
    }
    .ntb-detail-row span { text-align: right; }
    .ntb-detail-row i { margin-right: 5px; color: var(--ntb-red); }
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
        .ntb-card-head { grid-template-columns: 60px minmax(0, 1fr) 22px; gap: 13px; }
        .ntb-price { width: 60px; height: 60px; font-size: 14px; }
    }
</style>

<section class="ntb-offers overflow-hidden position-relative">
    <div class="container">
        <div class="ntb-heading">
            <small>Special Packages</small>
            <h2>Our Best <span>Offers</span></h2>
        </div>

        <div class="row g-4 ntb-grid">
            <div class="col-12 col-lg-4">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$199</span><div><h3>PTE OR IELTS</h3><p>Crash course offer (1 week)</p></div><a class="ntb-arrow" href="contact.php" aria-label="Enquire about crash course"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details"><div class="ntb-details-title">Batch details</div><div class="ntb-detail-row"><strong><i class="fa-solid fa-location-dot"></i>Weekdays</strong><span>9:00 AM – 3:00 PM</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-calendar-day"></i>Saturday</strong><span>9:00 AM – 6:00 PM</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-laptop"></i>Online</strong><span>3:00 PM – 5:30 PM</span></div></div>
                    <a class="ntb-button" href="contact.php">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>

            <div class="col-12 col-lg-4">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$399</span><div><h3>PTE OR IELTS</h3><p>Introductory offer (2 weeks)</p></div><a class="ntb-arrow" href="contact.php" aria-label="Enquire about introductory course"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details"><div class="ntb-details-title">Batch details</div><div class="ntb-detail-row"><strong><i class="fa-solid fa-location-dot"></i>Weekdays</strong><span>9:00 AM – 3:00 PM</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-calendar-day"></i>Saturday</strong><span>9:00 AM – 6:00 PM</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-laptop"></i>Online</strong><span>3:00 PM – 5:30 PM</span></div></div>
                    <a class="ntb-button" href="contact.php">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>

            <div class="col-12 col-lg-4">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$549</span><div><h3>PTE OR IELTS</h3><p>Skill Boost (4 weeks)</p></div><a class="ntb-arrow" href="contact.php" aria-label="Enquire about skill boost course"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details"><div class="ntb-details-title">Batch details</div><div class="ntb-detail-row"><strong><i class="fa-solid fa-location-dot"></i>Weekdays</strong><span>9:00 AM – 3:00 PM</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-calendar-day"></i>Saturday</strong><span>9:00 AM – 6:00 PM</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-laptop"></i>Online</strong><span>3:00 PM – 5:30 PM</span></div></div>
                    <a class="ntb-button" href="contact.php">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>

            <div class="col-12 col-lg-6">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$699</span><div><h3>PTE &amp; NAATI CCL</h3><p>Combo Package</p></div><a class="ntb-arrow" href="contact.php" aria-label="Enquire about combo package"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details"><div class="ntb-details-title">Package includes</div><div class="ntb-detail-row"><strong><i class="fa-solid fa-book-open"></i>PTE preparation</strong><span>Complete course support</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-comments"></i>NAATI CCL</strong><span>Guided dialogue practice</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-laptop"></i>Study mode</strong><span>Online or face-to-face</span></div></div>
                    <a class="ntb-button" href="contact.php">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>

            <div class="col-12 col-lg-6">
                <article class="ntb-card">
                    <div class="ntb-card-head"><span class="ntb-price">$199</span><div><h3>NAATI CCL</h3><p>Introductory offer (Hindi/Punjabi)</p></div><a class="ntb-arrow" href="contact.php" aria-label="Enquire about NAATI CCL"><i class="fa-solid fa-arrow-right"></i></a></div>
                    <div class="ntb-details"><div class="ntb-details-title">Course details</div><div class="ntb-detail-row"><strong><i class="fa-solid fa-language"></i>Languages</strong><span>Hindi or Punjabi</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-users"></i>Batch type</strong><span>Online or face-to-face</span></div><div class="ntb-detail-row"><strong><i class="fa-solid fa-comments"></i>Practice</strong><span>Guided dialogue sessions</span></div></div>
                    <a class="ntb-button" href="contact.php">Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                </article>
            </div>
        </div>
    </div>
</section>
