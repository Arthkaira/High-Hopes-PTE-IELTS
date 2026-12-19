<!-- NAATI CCL COURSE PAGE -->
<style>
    .naati-course-page { background: #f8fafc; }
    .naati-course-page .naati-course-card,
    .naati-course-page .naati-side-card { background: #ffffff; border: 1px solid #e7edf3; border-radius: 16px; box-shadow: 0 6px 24px rgba(22, 43, 77, .05); }
    .naati-course-page .naati-course-card { padding: 34px; }
    .naati-course-page .naati-course-card p,
    .naati-course-page .naati-side-card p,
    .naati-benefit-card p { color: #526174; font-size: 15px; line-height: 1.75; }
    .naati-course-page .naati-lead { margin: 0 0 26px; padding: 18px 20px; border-left: 4px solid #e5232b; border-radius: 10px; background: #fff4f4; color: #243852; font-size: 16px; font-weight: 600; line-height: 1.7; }
    .naati-course-page h3, .naati-course-page h4 { color: #162b4d; }
    .naati-course-page .naati-heading { margin: 0 0 14px; font-size: 22px; font-weight: 700; line-height: 1.35; }
    .naati-course-page .naati-subheading { margin: 28px 0 12px; padding-top: 22px; border-top: 1px solid #edf1f5; font-size: 20px; font-weight: 700; }
    .naati-course-page .naati-check-list { display: grid; gap: 11px; margin: 20px 0 0; padding: 0; list-style: none; }
    .naati-course-page .naati-check-list li { display: flex; align-items: flex-start; gap: 10px; color: #526174; font-size: 14px; line-height: 1.55; }
    .naati-course-page .naati-check-list i { margin-top: 3px; color: #e5232b; }
    .naati-course-page .naati-feature-grid { margin-top: 22px; }
    .naati-course-page .naati-feature-card { height: 100%; padding: 20px; border: 1px solid #e2e8f0; border-left: 4px solid #e5232b; border-radius: 12px; background: #ffffff; box-shadow: 0 4px 15px rgba(22, 43, 77, .04); }
    .naati-course-page .naati-feature-card:nth-child(even) { border-left-color: #162b4d; }
    .naati-course-page .naati-feature-icon { display: flex; width: 46px; height: 46px; align-items: center; justify-content: center; margin-bottom: 14px; border-radius: 50%; background: #ebf3ff; color: #162b4d; font-size: 19px; }
    .naati-course-page .naati-feature-card h5 { margin: 0 0 7px; color: #162b4d; font-size: 17px; font-weight: 700; }
    .naati-course-page .naati-feature-card p { margin: 0; font-size: 13.5px; line-height: 1.6; }
    .naati-course-page .naati-side-card { position: sticky; top: 100px; padding: 22px; }
    .naati-course-page .naati-side-image { overflow: hidden; margin-bottom: 20px; border-radius: 11px; }
    .naati-course-page .naati-side-image img { display: block; width: 100%; height: auto; }
    .naati-course-page .naati-side-card h4 { margin: 0 0 15px; font-size: 19px; font-weight: 700; }
    .naati-course-page .naati-side-list { display: grid; gap: 12px; margin: 0 0 24px; padding: 0; list-style: none; }
    .naati-course-page .naati-side-list li { display: flex; align-items: flex-start; gap: 10px; color: #526174; font-size: 14px; line-height: 1.5; }
    .naati-course-page .naati-side-list i { margin-top: 3px; color: #e5232b; }
    .naati-course-page .naati-side-card .rr-btn { width: 100%; justify-content: center; text-align: center; }
    .naati-training-card { height: 100%; padding: 30px; border-radius: 16px; background: #ffffff; box-shadow: 0 6px 24px rgba(22, 43, 77, .06); }
    .naati-training-card .number-wrap { display: flex; align-items: center; gap: 18px; margin-bottom: 18px; }
    .naati-training-card .number-wrap .title { color: #e5232b; font-size: 25px; font-weight: 800; }
    .naati-training-card h4 { margin: 0; color: #162b4d; font-size: 21px; }
    .naati-training-card ul { display: flex; flex-direction: column; gap: 10px; margin: 15px 0 0; padding: 0; list-style: none; }
    .naati-training-card li { display: flex; align-items: flex-start; gap: 8px; color: #5d6b83; font-size: 14px; line-height: 1.5; }
    .naati-training-card li i { margin-top: 3px; color: #e5232b; font-size: 13px; }
    .naati-demo-banner { position: relative; overflow: hidden; padding: 55px 0; background: linear-gradient(135deg, #162b4d 0%, #0d1b32 100%); color: #ffffff; }
    .naati-demo-banner h3 { margin: 0 0 12px; color: #ffffff; font-size: 32px; font-weight: 800; line-height: 1.3; }
    .naati-demo-banner p { max-width: 680px; margin: 0; color: #cbd5e1; font-size: 15px; line-height: 1.65; }
    .naati-benefit-card { height: 100%; padding: 25px 20px; border-radius: 14px; background: #ffffff; box-shadow: 0 6px 20px rgba(22, 43, 77, .05); text-align: center; }
    .naati-benefit-card .icon { display: flex; width: 58px; height: 58px; align-items: center; justify-content: center; margin: 0 auto 15px; border-radius: 50%; background: #ebf3ff; color: #e5232b; font-size: 22px; }
    .naati-benefit-card h5 { margin: 0 0 8px; color: #162b4d; font-size: 17px; }
    .naati-benefit-card p { margin: 0; font-size: 13.5px; line-height: 1.6; }
    .naati-faq-section { padding: 78px 0; background: #f8fafc; }
    .naati-faq-section .section__title-wrapper { margin-bottom: 32px !important; text-align: center; }
    .naati-faq-section .section__title-wrapper-black-subtitle { display: block !important; width: 100%; margin: 0 0 10px !important; text-align: center !important; }
    .naati-faq-section .section__title-wrapper h2 { margin: 0; color: #162b4d; font-size: 34px; line-height: 1.3; }
    .naati-faq-section .accordion { display: grid; gap: 13px; }
    .naati-faq-section .accordion-item { margin: 0 !important; border: 1px solid #e3e9f0 !important; border-radius: 12px !important; background: #ffffff; overflow: hidden; box-shadow: 0 4px 16px rgba(22, 43, 77, .04); }
    .naati-faq-section .accordion-header { margin: 0 !important; }
    .naati-faq-section .accordion-button { display: flex; align-items: center; justify-content: space-between; min-height: 70px; padding: 19px 24px; color: #162b4d; background: #ffffff; font-size: 16px; font-weight: 700; line-height: 1.45; box-shadow: none !important; }
    .naati-faq-section .accordion-button:not(.collapsed) { color: #e5232b; background: #fff4f4; }
    .naati-faq-section .accordion-button::after { display: none !important; content: none !important; }
    .naati-faq-section .naati-faq-icon { display: inline-flex; width: 30px; height: 30px; flex: 0 0 30px; align-items: center; justify-content: center; margin-left: 18px; border: 1px solid #e5232b; border-radius: 50%; background: #ffffff; color: #e5232b; font-size: 20px; font-weight: 400; line-height: 1; }
    .naati-faq-section .accordion-button:not(.collapsed) .naati-faq-icon { background: #e5232b; color: #ffffff; }
    .naati-faq-section .accordion-body { padding: 0 24px 21px; background: #fff4f4; }
    .naati-faq-section .accordion-body p { margin: 0; color: #526174; font-size: 14px; line-height: 1.7; }
    .naati-training-section { background: #fde9ea; }
    @media (max-width: 991px) { .naati-course-page .naati-side-card { position: static; } }
    @media (max-width: 575px) { .naati-course-page .naati-course-card { padding: 24px 20px; } .naati-course-page .naati-lead { font-size: 15px; } .naati-faq-section { padding: 55px 0; } .naati-faq-section .section__title-wrapper h2 { font-size: 27px; } .naati-faq-section .accordion-button { min-height: 62px; padding: 16px 18px; font-size: 15px; } .naati-faq-section .accordion-body { padding: 0 18px 18px; } }
</style>

<section class="coaching-details__area naati-course-page section-space gray-bg overflow-hidden position-relative" style="padding: 60px 0;">
    <div class="container">
        <div class="row mb-40"><div class="col-12"><div class="section-title2 text-center"><div class="section-title2__wrapper">
            <span class="section-title2__wrapper-subtitle">NAATI CCL Preparation Perth</span>
            <h2 class="section-title2__wrapper-title" style="font-size: 34px; font-weight: 800; color: #162B4D; line-height: 1.3;">NAATI CCL Coaching in Perth | <span style="color: #E5232B;">Prepare with Confidence</span></h2>
        </div></div></div></div>

        <div class="row g-4">
            <div class="col-lg-8 col-md-12">
                <div class="naati-course-card wow fadeInLeft animated" data-wow-delay=".3s">
                    <p class="naati-lead">Build the bilingual communication skills, interpreting habits and exam confidence you need for the NAATI Credentialed Community Language (CCL) test with structured coaching at High Hopes.</p>
                    <h3 class="naati-heading">Practical NAATI CCL Coaching for Your Goals</h3>
                    <p>NAATI CCL assesses your ability to communicate between English and another language at a community level. Our coaching helps you understand the test format, improve accuracy in both languages and respond naturally while maintaining the speaker's meaning, tone and level of formality.</p>
                    <p>From your first diagnostic session to regular dialogue practice, our tutors provide a clear plan, detailed feedback and realistic speaking exercises. You can learn face-to-face or online and build a preparation routine that fits your schedule.</p>
                    <h4 class="naati-subheading">What You Practise in NAATI CCL Coaching</h4>
                    <div class="row g-3 naati-feature-grid">
                        <div class="col-sm-6"><div class="naati-feature-card"><div class="naati-feature-icon"><i class="fa-solid fa-comments"></i></div><h5>Dialogue Interpretation</h5><p>Practise transferring meaning clearly between English and your other language in realistic community conversations.</p></div></div>
                        <div class="col-sm-6"><div class="naati-feature-card"><div class="naati-feature-icon"><i class="fa-solid fa-language"></i></div><h5>Bilingual Accuracy</h5><p>Strengthen vocabulary, sentence control, pronunciation, register and natural expression in both languages.</p></div></div>
                        <div class="col-sm-6"><div class="naati-feature-card"><div class="naati-feature-icon"><i class="fa-solid fa-pen-to-square"></i></div><h5>Memory &amp; Note-Taking</h5><p>Learn practical note-taking and memory techniques so you can retain key details without losing the flow of the dialogue.</p></div></div>
                        <div class="col-sm-6"><div class="naati-feature-card"><div class="naati-feature-icon"><i class="fa-solid fa-bullseye"></i></div><h5>Exam Performance</h5><p>Build pace, confidence and self-correction habits through timed practice and tutor-led performance reviews.</p></div></div>
                    </div>
                    <h4 class="naati-subheading">Understand the Current CCL Test Format</h4>
                    <p>The current NAATI CCL test uses two pre-recorded dialogues between an English speaker and a speaker of the other test language. Each dialogue includes both languages and covers a community-based topic. Your preparation should focus on accurate communication, appropriate register, active listening and controlled delivery.</p>
                    <p>Test rules, accepted languages, fees, dates and technical requirements can change. Always confirm the latest requirements directly with NAATI before applying.</p>
                    <ul class="naati-check-list">
                        <li><i class="fa-solid fa-circle-check"></i><span><strong>Diagnostic assessment:</strong> identify your strengths and the areas that need focused practice.</span></li>
                        <li><i class="fa-solid fa-circle-check"></i><span><strong>Topic-based practice:</strong> work through everyday community, health, education, legal and service conversations.</span></li>
                        <li><i class="fa-solid fa-circle-check"></i><span><strong>Individual feedback:</strong> receive clear guidance on accuracy, omissions, pronunciation, pace and register.</span></li>
                        <li><i class="fa-solid fa-circle-check"></i><span><strong>Mock dialogue sessions:</strong> practise under timed conditions and learn how to recover calmly from difficult segments.</span></li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-4 col-md-12"><div class="naati-side-card wow fadeInRight animated" data-wow-delay=".4s">
                <div class="naati-side-image"><img src="/assets/imgs/coaching/coaching-details/coaching-details-top-img.png" alt="NAATI CCL coaching in Perth" loading="lazy"></div>
                <h4>Why High Hopes?</h4>
                <ul class="naati-side-list">
                    <li><i class="fa-solid fa-check"></i><span>Face-to-face and online NAATI CCL coaching</span></li>
                    <li><i class="fa-solid fa-check"></i><span>Personalised study plans for your language pair</span></li>
                    <li><i class="fa-solid fa-check"></i><span>Regular dialogue practice and mock sessions</span></li>
                    <li><i class="fa-solid fa-check"></i><span>Detailed tutor feedback after every practice</span></li>
                    <li><i class="fa-solid fa-check"></i><span>Support with confidence, timing and exam strategy</span></li>
                </ul>
                <a href="/enquire" class="rr-btn">Enquire About NAATI CCL <i class="fa-solid fa-arrow-right"></i></a>
            </div></div>
        </div>
    </div>
</section>

<section class="choose-10 naati-training-section p-relative overflow-hidden section-space" style="background: #fde9ea !important;">
    <div class="container">
        <div class="row"><div class="col-12"><div class="section__title-wrapper text-center mb-70">
            <h6 class="section__title-wrapper-center-subtitle mb-10">NAATI CCL Training Modes</h6>
            <h2 class="section__title-wrapper-title">Face-to-Face &amp; Online Sessions</h2>
        </div></div></div>
        <div class="row mb-minus-30 justify-content-center">
            <div class="col-lg-6 col-md-6 col-sm-12"><div class="naati-training-card mb-30 wow fadeInLeft animated" data-wow-delay=".3s">
                <div class="number-wrap"><div class="title">01</div><div style="width: 70px; height: 70px; background: #EBF3FF; border-radius: 18px; display: flex; align-items: center; justify-content: center;"><i class="fa-solid fa-user-group" style="color: #162B4D; font-size: 30px;"></i></div></div>
                <a href="/enquire"><h4>Face-to-Face Sessions</h4></a><ul>
                    <li><i class="fa-solid fa-check"></i><span>Face-to-face dialogue interpretation practice</span></li><li><i class="fa-solid fa-check"></i><span>Personalised feedback for your language pair</span></li><li><i class="fa-solid fa-check"></i><span>Timed mock dialogues and exam strategy</span></li><li><i class="fa-solid fa-check"></i><span>Individual attention and custom study plans</span></li>
                </ul>
            </div></div>
            <div class="col-lg-6 col-md-6 col-sm-12"><div class="naati-training-card mb-30 wow fadeInRight animated" data-wow-delay=".4s">
                <div class="number-wrap"><div class="title">02</div><div style="width: 70px; height: 70px; background: #EBF3FF; border-radius: 18px; display: flex; align-items: center; justify-content: center;"><i class="fa-solid fa-laptop" style="color: #162B4D; font-size: 30px;"></i></div></div>
                <a href="/enquire"><h4>Online Sessions</h4></a><ul>
                    <li><i class="fa-solid fa-check"></i><span>Live online dialogue interpretation sessions</span></li><li><i class="fa-solid fa-check"></i><span>Practice from home with tutor guidance</span></li><li><i class="fa-solid fa-check"></i><span>Recorded-style mock dialogue preparation</span></li><li><i class="fa-solid fa-check"></i><span>Flexible scheduling around work and family</span></li>
                </ul>
            </div></div>
        </div>
    </div>
</section>

<section class="demo-class-banner naati-demo-banner section-space-sm p-relative overflow-hidden"><div class="container"><div class="row align-items-center justify-content-between">
    <div class="col-lg-8 col-md-12 mb-30 mb-lg-0"><span style="display: inline-flex; align-items: center; gap: 9px; margin-bottom: 10px; color: #ff6b72; font-size: 14px; font-weight: 700;">Special Invitation <i class="fa-solid fa-arrow-trend-up"></i></span><h3>Try a NAATI CCL Coaching Session</h3><p>Understand our teaching approach, practise a short dialogue and speak with our team about your language pair, preparation level and goals.</p></div>
    <div class="col-lg-4 col-md-12 text-lg-end text-start"><a href="/enquire" class="rr-btn">Book a Free Enquiry <i class="fa-solid fa-arrow-right"></i></a></div>
</div></div></section>

<section class="adventure__area section-space-top gray-bg"><div class="container">
    <div class="section-title2 mb-60 text-center"><div class="section-title2__wrapper"><span class="section-title2__wrapper-subtitle">Focused CCL Preparation</span><h2 class="section-title2__wrapper-title" style="font-size: 34px; font-weight: 800; color: #162B4D; line-height: 1.3;">Skills That Support Your <span style="color: #E5232B;">Exam Performance</span></h2></div></div>
    <div class="row g-4">
        <div class="col-xl-3 col-lg-6 col-md-6"><div class="naati-benefit-card"><div class="icon"><i class="fa-solid fa-headphones"></i></div><h5>Active Listening</h5><p>Capture the speaker's meaning, intent and important details without losing the conversation flow.</p></div></div>
        <div class="col-xl-3 col-lg-6 col-md-6"><div class="naati-benefit-card"><div class="icon"><i class="fa-solid fa-pen"></i></div><h5>Smart Notes</h5><p>Use practical symbols and short notes to remember names, numbers, dates and key information.</p></div></div>
        <div class="col-xl-3 col-lg-6 col-md-6"><div class="naati-benefit-card"><div class="icon"><i class="fa-solid fa-language"></i></div><h5>Language Control</h5><p>Improve accuracy, vocabulary, pronunciation, sentence structure and appropriate register.</p></div></div>
        <div class="col-xl-3 col-lg-6 col-md-6"><div class="naati-benefit-card"><div class="icon"><i class="fa-solid fa-medal"></i></div><h5>Exam Confidence</h5><p>Build a calm and repeatable process for handling challenging dialogue segments under time pressure.</p></div></div>
    </div>
</div></section>
<?php 
$current_course = 'naati';
include __DIR__ . '/../hm/hm-tb.php'; 
?>

<section class="faq-5__area ask-question naati-faq-section p-relative overflow-hidden section-space"><div class="container"><div class="row justify-content-center"><div class="col-lg-10 col-md-12">
    <div class="section__title-wrapper text-center mb-40"><h6 class="section__title-wrapper-black-subtitle mb-10">Have Any Questions?</h6><h2 class="section__title-wrapper-title">NAATI CCL Frequently Asked Questions</h2></div>
    <div class="accordion" id="accordionNaatiCcl">
        <div class="accordion-item ask-question__faq-item faq-5__item"><h5 class="accordion-header" id="headingNaatiOne"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNaatiOne" aria-expanded="true" aria-controls="collapseNaatiOne">What is the NAATI CCL test?<span class="naati-faq-icon">-</span></button></h5><div id="collapseNaatiOne" class="accordion-collapse collapse show" aria-labelledby="headingNaatiOne" data-bs-parent="#accordionNaatiCcl"><div class="accordion-body"><p>The Credentialed Community Language test assesses your ability to communicate between English and another language in community-level conversations. It is not a professional interpreter or translator certification.</p></div></div></div>
        <div class="accordion-item ask-question__faq-item faq-5__item"><h5 class="accordion-header" id="headingNaatiTwo"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNaatiTwo" aria-expanded="false" aria-controls="collapseNaatiTwo">Do I need previous interpreting experience?<span class="naati-faq-icon">+</span></button></h5><div id="collapseNaatiTwo" class="accordion-collapse collapse" aria-labelledby="headingNaatiTwo" data-bs-parent="#accordionNaatiCcl"><div class="accordion-body"><p>Professional interpreting experience is not required, but you need strong communication skills in English and your other test language. We begin with an assessment and guide you from your current level.</p></div></div></div>
        <div class="accordion-item ask-question__faq-item faq-5__item"><h5 class="accordion-header" id="headingNaatiThree"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNaatiThree" aria-expanded="false" aria-controls="collapseNaatiThree">Can I attend NAATI CCL classes online?<span class="naati-faq-icon">+</span></button></h5><div id="collapseNaatiThree" class="accordion-collapse collapse" aria-labelledby="headingNaatiThree" data-bs-parent="#accordionNaatiCcl"><div class="accordion-body"><p>Yes. High Hopes offers online and face-to-face coaching, subject to class availability. Online sessions include guided dialogue practice and individual feedback.</p></div></div></div>
        <div class="accordion-item ask-question__faq-item faq-5__item"><h5 class="accordion-header" id="headingNaatiFour"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNaatiFour" aria-expanded="false" aria-controls="collapseNaatiFour">How long does NAATI CCL preparation take?<span class="naati-faq-icon">+</span></button></h5><div id="collapseNaatiFour" class="accordion-collapse collapse" aria-labelledby="headingNaatiFour" data-bs-parent="#accordionNaatiCcl"><div class="accordion-body"><p>It depends on your language proficiency, confidence, availability and current interpreting skills. After an initial assessment, our team can suggest a preparation plan for your goals.</p></div></div></div>
        <div class="accordion-item ask-question__faq-item faq-5__item"><h5 class="accordion-header" id="headingNaatiFive"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNaatiFive" aria-expanded="false" aria-controls="collapseNaatiFive">Will passing CCL guarantee migration points or a visa?<span class="naati-faq-icon">+</span></button></h5><div id="collapseNaatiFive" class="accordion-collapse collapse" aria-labelledby="headingNaatiFive" data-bs-parent="#accordionNaatiCcl"><div class="accordion-body"><p>No. Migration rules and eligibility can change. Confirm whether the CCL test is accepted for your application with the Department of Home Affairs or a registered migration professional before applying.</p></div></div></div>
    </div>
</div></div></div></section>
