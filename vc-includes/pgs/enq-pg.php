<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once dirname(__DIR__, 2) . '/vc-db/vc-config.php';

$vcEnqSubmitEndpoint = '/vc-db/vc-baPost';
$vcEnqRecaptchaSiteKey = '';
$vcEnqCurrentPageUrl = SITE_URL . '/enquire';

try {
    $vcEnqPdo = vc_db();
    $vcEnqApiTable = vc_db_table('api');
    $vcEnqApiStmt = $vcEnqPdo->prepare(
        "SELECT `site_key`
         FROM `{$vcEnqApiTable}`
         WHERE `api_name` = :api_name
         ORDER BY `id` ASC
         LIMIT 1"
    );
    $vcEnqApiStmt->execute(array(':api_name' => 'reCAPTCHA'));
    $vcEnqApiRow = $vcEnqApiStmt->fetch();

    if (is_array($vcEnqApiRow)) {
        $vcEnqRecaptchaSiteKey = trim((string) ($vcEnqApiRow['site_key'] ?? ''));
    }
} catch (Throwable $exception) {
    // Keep the page available if the database is temporarily unavailable.
}

$vcEnqFormConfig = array(
    'endpoint' => $vcEnqSubmitEndpoint,
    'siteKey' => $vcEnqRecaptchaSiteKey,
    'pageUrl' => $vcEnqCurrentPageUrl,
);
?>

<style>
    .enquire-page {
        background: #ffffff;
    }

    .enquire-page .enquire-intro {
        max-width: 720px;
        margin: 0 auto 38px;
        text-align: center;
    }

    .enquire-page .enquire-intro h2 {
        margin-bottom: 12px;
        color: #162B4D;
        font-size: 42px;
        line-height: 1.2;
    }

    .enquire-page .enquire-intro p {
        margin: 0;
        color: #727272;
        font-size: 16px;
        line-height: 1.7;
    }

    .enquire-page .enquire-form-card {
        max-width: 1080px;
        margin: 0 auto;
        padding: 46px;
        border: 1px solid #e6edf2;
        border-radius: 22px;
        background: #f7fafc;
        box-shadow: 0 18px 45px rgba(22, 43, 77, 0.08);
    }

    .enquire-page .enquire-card-heading {
        margin-bottom: 30px;
        padding-bottom: 22px;
        border-bottom: 1px solid #e3eaf0;
    }

    .enquire-page .enquire-card-heading h3 {
        margin: 0 0 7px;
        color: #162B4D;
        font-size: 24px;
        line-height: 1.3;
    }

    .enquire-page .enquire-card-heading p {
        margin: 0;
        color: #727272;
        font-size: 14px;
    }

    .enquire-page .enquire-field {
        margin-bottom: 22px;
    }

    .enquire-page .enquire-field label {
        display: block;
        margin-bottom: 9px;
        color: #162B4D;
        font-size: 14px;
        font-weight: 700;
    }

    .enquire-page .enquire-field label span {
        color: #E5232B;
    }

    .enquire-page .enquire-field input,
    .enquire-page .enquire-field textarea {
        display: block;
        width: 100%;
        margin-left: 0 !important;
        box-sizing: border-box;
        border: 1px solid #dfe5eb;
        border-radius: 10px;
        background: #ffffff;
        color: #162B4D;
        font-size: 15px;
        outline: none;
        transition: border-color 0.25s ease, box-shadow 0.25s ease;
    }

    .enquire-page .enquire-field input {
        min-height: 58px;
        padding: 0 16px;
    }

    .enquire-page .enquire-field textarea {
        min-height: 142px;
        height: 142px !important;
        padding: 14px 16px;
        resize: vertical;
    }

    .enquire-page .enquire-field input:focus,
    .enquire-page .enquire-field textarea:focus {
        border-color: #E5232B;
        box-shadow: 0 0 0 3px rgba(229, 35, 43, 0.1);
    }

    .enquire-page .enquire-help {
        display: block;
        margin-top: 7px;
        color: #7d8792;
        font-size: 12px;
    }

    .enquire-page .course-picker {
        position: relative;
    }

    .enquire-page .course-picker-toggle {
        display: flex;
        width: 100%;
        min-height: 58px;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 0 17px;
        border: 1px solid #dfe5eb;
        border-radius: 12px;
        background: #ffffff;
        color: #7d8792;
        font-size: 15px;
        text-align: left;
        cursor: pointer;
    }

    .enquire-page .course-picker-toggle i {
        color: #E5232B;
        transition: transform 0.2s ease;
    }

    .enquire-page .course-picker.open .course-picker-toggle {
        border-color: #E5232B;
        box-shadow: 0 0 0 3px rgba(229, 35, 43, 0.1);
    }

    .enquire-page .course-picker.open .course-picker-toggle i {
        transform: rotate(180deg);
    }

    .enquire-page .course-picker-options {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        left: 0;
        z-index: 5;
        display: none;
        max-height: 270px;
        overflow-y: auto;
        padding: 10px;
        border: 1px solid #e1e7ed;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 14px 30px rgba(22, 43, 77, 0.14);
    }

    .enquire-page .course-picker.open .course-picker-options {
        display: grid;
        gap: 4px;
    }

    .enquire-page .course-option {
        display: flex !important;
        min-height: 42px;
        align-items: center;
        gap: 11px;
        padding: 11px 12px;
        margin: 0 !important;
        border-radius: 8px;
        color: #162B4D;
        font-size: 14px;
        font-weight: 500 !important;
        cursor: pointer;
    }

    .enquire-page .course-option:hover {
        background: #fff2f3;
    }

    .enquire-page .course-option input {
        display: block;
        width: 17px !important;
        min-width: 17px;
        height: 17px !important;
        min-height: 17px !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 1px solid #b9c3cd;
        background: #ffffff;
        accent-color: #E5232B;
    }

    .enquire-page .course-option span {
        display: inline;
        margin: 0 !important;
        color: #162B4D !important;
        font-size: 14px;
        font-weight: 500;
    }

    .enquire-page .course-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        margin-top: 10px;
    }

    .enquire-page .course-chip {
        padding: 5px 10px;
        border-radius: 30px;
        background: #162B4D;
        color: #ffffff;
        font-size: 12px;
    }

    .enquire-page .enquire-status {
        display: none;
        margin-bottom: 22px;
        padding: 13px 16px;
        border-radius: 9px;
        font-size: 14px;
        font-weight: 600;
    }

    .enquire-page .enquire-submit {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        min-height: 54px;
        padding: 0 28px;
        border: 0;
        border-radius: 50px;
        background: #E5232B;
        color: #ffffff;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.25s ease, transform 0.25s ease;
    }

    .enquire-page .enquire-submit:hover:not(:disabled) {
        background: #162B4D;
        transform: translateY(-2px);
    }

    .enquire-page .enquire-submit:disabled {
        cursor: not-allowed;
        opacity: 0.65;
    }

    @media (max-width: 767px) {
        .enquire-page .enquire-intro h2 {
            font-size: 32px;
        }

        .enquire-page .enquire-form-card {
            padding: 26px 20px;
        }
    }
</style>

<section class="enquire-page section-space-bottom overflow-hidden">
    <div class="container">

        <div class="row">
            <div class="col-12">
                <div class="enquire-form-card">
                    <div id="enquireStatus" class="enquire-status" role="status" aria-live="polite"></div>
                    <form id="enquireForm" method="post" action="<?php echo htmlspecialchars($vcEnqSubmitEndpoint, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="company_website" value="">
                        <input type="hidden" name="page_url" value="<?php echo htmlspecialchars($vcEnqCurrentPageUrl, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="captcha_token" value="">
                        <div id="enquireRecaptcha"></div>

                        <div class="row">
                            <div class="col-lg-6">
                                <div class="enquire-field">
                                    <label for="enquireFirstName">First Name <span>*</span></label>
                                    <input id="enquireFirstName" name="first_name" type="text" autocomplete="given-name" placeholder="Enter your first name" required>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="enquire-field">
                                    <label for="enquireLastName">Last Name <span>*</span></label>
                                    <input id="enquireLastName" name="last_name" type="text" autocomplete="family-name" placeholder="Enter your last name" required>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="enquire-field">
                                    <label for="enquirePhone">Mobile Number <span>*</span></label>
                                    <input id="enquirePhone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="Enter your mobile number" required>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="enquire-field">
                                    <label for="enquireEmail">Email Address <span>*</span></label>
                                    <input id="enquireEmail" name="email" type="email" autocomplete="email" placeholder="Enter your email address" required>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="enquire-field">
                                    <label for="coursePickerToggle">Select Course(s) <span>*</span></label>
                                    <div class="course-picker" id="coursePicker">
                                        <button type="button" class="course-picker-toggle" id="coursePickerToggle" aria-expanded="false">
                                            <span id="coursePickerLabel">Choose the course(s) you are interested in</span>
                                            <i class="fa-solid fa-chevron-down"></i>
                                        </button>
                                        <div class="course-picker-options">
                                            <label class="course-option"><input type="checkbox" name="course_interest[]" value="PTE Coaching"> <span>PTE Coaching</span></label>
                                            <label class="course-option"><input type="checkbox" name="course_interest[]" value="IELTS Coaching"> <span>IELTS Coaching</span></label>
                                            <label class="course-option"><input type="checkbox" name="course_interest[]" value="NAATI CCL"> <span>NAATI CCL</span></label>
                                            <label class="course-option"><input type="checkbox" name="course_interest[]" value="Mock Tests"> <span>Mock Tests</span></label>
                                            <label class="course-option"><input type="checkbox" name="course_interest[]" value="Free Demo Class"> <span>Free Demo Class</span></label>
                                        </div>
                                        <div class="course-chips" id="courseChips"></div>
                                    </div>
                                    <small class="enquire-help">Choose one or more courses from the list.</small>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="enquire-field">
                                    <label for="enquireMessage">Message <span>*</span></label>
                                    <textarea id="enquireMessage" name="message" placeholder="Tell us about your goals or ask us a question..." required></textarea>
                                </div>
                            </div>
                            <div class="col-12">
                                <button id="enquireSubmit" class="enquire-submit" type="submit">Submit Enquiry <i class="fa-solid fa-arrow-right"></i></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var config = <?php echo json_encode($vcEnqFormConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    var form = document.getElementById('enquireForm');
    var status = document.getElementById('enquireStatus');
    var submitButton = document.getElementById('enquireSubmit');
    var captchaField = form ? form.querySelector('input[name="captcha_token"]') : null;

    if (!form) return;

    function showStatus(message, type) {
        status.textContent = message || '';
        status.style.display = message ? 'block' : 'none';
        status.style.background = type === 'success' ? '#eaf8ef' : '#fff0f1';
        status.style.color = type === 'success' ? '#18733b' : '#b4232d';
    }

    function setSubmitting(value) {
        submitButton.disabled = value || !config.siteKey;
        submitButton.setAttribute('aria-busy', value ? 'true' : 'false');
    }

    var coursePicker = document.getElementById('coursePicker');
    var coursePickerToggle = document.getElementById('coursePickerToggle');
    var coursePickerLabel = document.getElementById('coursePickerLabel');
    var courseChips = document.getElementById('courseChips');

    function getSelectedCourses() {
        return Array.prototype.slice.call(form.querySelectorAll('input[name="course_interest[]"]:checked')).map(function (input) {
            return input.value;
        });
    }

    function updateCoursePicker() {
        var selected = getSelectedCourses();
        coursePickerLabel.textContent = selected.length ? selected.join(', ') : 'Choose the course(s) you are interested in';
        coursePickerLabel.style.color = selected.length ? '#162B4D' : '#7d8792';
        courseChips.innerHTML = selected.map(function (course) {
            return '<span class="course-chip">' + course + '</span>';
        }).join('');
    }

    coursePickerToggle.addEventListener('click', function () {
        var isOpen = coursePicker.classList.toggle('open');
        coursePickerToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    coursePicker.addEventListener('change', updateCoursePicker);
    document.addEventListener('click', function (event) {
        if (!coursePicker.contains(event.target)) {
            coursePicker.classList.remove('open');
            coursePickerToggle.setAttribute('aria-expanded', 'false');
        }
    });

    function buildFormData() {
        var selected = getSelectedCourses();
        var firstName = document.getElementById('enquireFirstName').value.trim();
        var lastName = document.getElementById('enquireLastName').value.trim();
        var message = document.getElementById('enquireMessage').value.trim();
        var data = new FormData(form);

        data.set('name', (firstName + ' ' + lastName).trim());
        data.set('number', document.getElementById('enquirePhone').value.trim());
        data.set('subject', 'Course Enquiry - ' + selected.join(', '));
        data.set('message', 'Selected Course(s): ' + selected.join(', ') + '\n\n' + message);
        data.set('page_url', window.location.href || config.pageUrl);
        return data;
    }

    function submitEnquiry(data) {
        return fetch(config.endpoint, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            return response.text().then(function (text) {
                var result = text ? JSON.parse(text) : null;
                if (!response.ok || !result || !result.ok) {
                    throw new Error(result && result.message ? result.message : 'Enquiry submission failed. Please try again.');
                }
                return result;
            });
        });
    }

    window.enqRecaptchaCallback = function (token) {
        if (!token) {
            showStatus('Security verification failed. Please try again.', 'error');
            setSubmitting(false);
            return;
        }

        var data = buildFormData();
        data.set('captcha_token', token);
        if (captchaField) captchaField.value = token;

        submitEnquiry(data).then(function () {
            form.reset();
            updateCoursePicker();
            showStatus('Thank you. Your enquiry has been submitted successfully.', 'success');
            window.location.href = '/thank-you';
        }).catch(function (error) {
            showStatus(error.message || 'Enquiry submission failed. Please try again.', 'error');
        }).finally(function () {
            setSubmitting(false);
            if (window.grecaptcha && window.enqRecaptchaId !== undefined) {
                window.grecaptcha.reset(window.enqRecaptchaId);
            }
        });
    };

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var selectedCourses = getSelectedCourses();

        if (!config.siteKey) {
            showStatus('Security verification is not configured. Please try again later.', 'error');
            return;
        }

        if (selectedCourses.length === 0) {
            showStatus('Please select at least one course.', 'error');
            return;
        }

        if (document.getElementById('enquireMessage').value.trim().length < 10) {
            showStatus('Please enter at least 10 characters in your message.', 'error');
            return;
        }

        setSubmitting(true);
        if (window.enqRecaptchaId === undefined) {
            showStatus('Security verification is not ready yet. Please wait a moment and try again.', 'error');
            setSubmitting(false);
            return;
        }
        window.grecaptcha.execute(window.enqRecaptchaId);
    });

    setSubmitting(false);
}());

window.onEnqRecaptchaLoad = function () {
    var config = <?php echo json_encode($vcEnqFormConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    if (window.grecaptcha && config.siteKey) {
        window.enqRecaptchaId = window.grecaptcha.render('enquireRecaptcha', {
            sitekey: config.siteKey,
            size: 'invisible',
            callback: window.enqRecaptchaCallback
        });
    }
};
</script>
<script src="https://www.google.com/recaptcha/api.js?onload=onEnqRecaptchaLoad&render=explicit" async defer></script>
