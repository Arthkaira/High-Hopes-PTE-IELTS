<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

define('VC_ADMIN_SKIP_AUTO_GUARD', true);
require_once __DIR__ . '/vc-secure/vc-auth.php';

$akLgnFlash = vc_admin_flash_pull();
$akLgnErrors = array();
$akLgnForm = array(
    'identifier' => '',
    'terms_accepted' => false,
);
$akLgnRequestedRedirect = vc_admin_filter_redirect_url(isset($_REQUEST['redirect']) ? (string) $_REQUEST['redirect'] : '');

if (
    strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'GET' &&
    isset($_GET['redirect']) &&
    $akLgnRequestedRedirect === ''
) {
    vc_admin_redirect(vc_admin_login_url());
}

if (vc_admin_current_user() !== null) {
    vc_admin_redirect(vc_admin_safe_redirect_url($akLgnRequestedRedirect, vc_admin_current_user()));
}

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
    $akLgnForm['identifier'] = trim((string) ($_POST['identifier'] ?? ''));
    $akLgnForm['terms_accepted'] = !empty($_POST['terms_accepted']);
    $akLgnPassword = (string) ($_POST['password'] ?? '');
    $akLgnRequestedRedirect = vc_admin_filter_redirect_url((string) ($_POST['redirect'] ?? $akLgnRequestedRedirect));

    if (!vc_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
        $akLgnErrors['general'] = 'Your session has expired. Please refresh and try again.';
    } elseif ($akLgnForm['identifier'] === '') {
        $akLgnErrors['identifier'] = 'Email address or contact number is required.';
    } elseif ($akLgnPassword === '') {
        $akLgnErrors['password'] = 'Password is required.';
    } elseif (!$akLgnForm['terms_accepted']) {
        $akLgnErrors['terms_accepted'] = 'You must accept the terms and conditions.';
    } else {
        $akLgnUser = vc_admin_login($akLgnForm['identifier'], $akLgnPassword);

        if ($akLgnUser === null) {
            $akLgnErrors['general'] = 'The provided credentials are invalid.';
        } else {
            vc_admin_flash_set('success', 'Welcome back, ' . vc_admin_user_display_name($akLgnUser) . '.');
            vc_admin_redirect(vc_admin_safe_redirect_url($akLgnRequestedRedirect, $akLgnUser));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign-In | High Hopes PTE & IELTS Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="shortcut icon" href="/assets/img/favicons/favicon.png">
  <style>
    :root {
      --akLgn-primary: #083f88;
      --akLgn-primary-strong: #062f66;
      --akLgn-primary-soft: #2b66b4;
      --akLgn-primary-fade: rgba(8, 63, 136, 0.14);
      --akLgn-bg: #eef3fb;
      --akLgn-surface: #ffffff;
      --akLgn-line: rgba(11, 31, 56, 0.12);
      --akLgn-line-strong: rgba(11, 31, 56, 0.18);
      --akLgn-text: #162033;
      --akLgn-muted: #667289;
      --akLgn-shadow: 0 35px 90px rgba(8, 30, 68, 0.18);
      --akLgn-shadow-soft: 0 18px 40px rgba(8, 30, 68, 0.12);
      --akLgn-radius-xl: 28px;
      --akLgn-radius-lg: 22px;
      --akLgn-radius-md: 18px;
      --akLgn-radius-sm: 999px;
    }

    * {
      box-sizing: border-box;
    }

    html,
    body {
      min-height: 100%;
    }

    body {
      margin: 0;
      font-family: "Manrope", "Segoe UI", sans-serif;
      color: var(--akLgn-text);
      background:
        radial-gradient(circle at top left, rgba(8, 63, 136, 0.18), transparent 28%),
        radial-gradient(circle at right center, rgba(8, 63, 136, 0.12), transparent 24%),
        linear-gradient(180deg, #f3f7fd 0%, #e7eef8 100%);
      overflow-x: hidden;
    }

    body::before,
    body::after {
      content: "";
      position: fixed;
      inset: auto;
      pointer-events: none;
      border-radius: 999px;
      filter: blur(12px);
      z-index: 0;
      animation: akLgnDrift 18s ease-in-out infinite;
    }

    body::before {
      width: 26rem;
      height: 26rem;
      top: -8rem;
      left: -7rem;
      background: radial-gradient(circle, rgba(8, 63, 136, 0.16) 0%, rgba(8, 63, 136, 0.02) 68%, transparent 74%);
    }

    body::after {
      width: 20rem;
      height: 20rem;
      right: -5rem;
      bottom: -6rem;
      background: radial-gradient(circle, rgba(43, 102, 180, 0.18) 0%, rgba(43, 102, 180, 0.03) 70%, transparent 78%);
      animation-duration: 22s;
      animation-direction: reverse;
    }

    .akLgn-page {
      position: relative;
      z-index: 1;
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 24px;
    }

    .akLgn-shell {
      width: min(960px, 100%);
      display: grid;
      grid-template-columns: minmax(0, 1.06fr) minmax(360px, 0.94fr);
      background: var(--akLgn-surface);
      border-radius: var(--akLgn-radius-xl);
      overflow: hidden;
      box-shadow: var(--akLgn-shadow);
      animation: akLgnRise 0.75s ease-out both;
    }

    .akLgn-visual {
      position: relative;
      min-height: 520px;
      padding: 44px 40px;
      display: flex;
      align-items: center;
      background:
        linear-gradient(180deg, rgba(255, 255, 255, 0.08), rgba(255, 255, 255, 0)),
        linear-gradient(135deg, var(--akLgn-primary-soft) 0%, var(--akLgn-primary) 58%, var(--akLgn-primary-strong) 100%);
      color: #ffffff;
      isolation: isolate;
    }

    .akLgn-visual::before {
      content: "";
      position: absolute;
      inset: 0;
      background-image:
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='240' height='240' viewBox='0 0 240 240'%3E%3Cg fill='none' stroke='rgba(255,255,255,0.45)' stroke-width='1.4'%3E%3Cpath d='M8 18C44 42 23 74 49 100s56 16 81 42 15 58 40 84'/%3E%3Cpath d='M22 4C58 28 39 66 67 91s58 15 81 38 17 58 40 87'/%3E%3Cpath d='M0 38C30 54 18 88 43 111s59 16 84 41 20 53 43 78'/%3E%3C/g%3E%3C/svg%3E"),
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='260' height='260' viewBox='0 0 260 260'%3E%3Cg fill='none' stroke='rgba(255,255,255,0.38)' stroke-width='1.4'%3E%3Cpath d='M24 26C57 49 39 76 64 102s55 15 79 39 16 54 38 81'/%3E%3Cpath d='M8 48C41 69 26 92 51 116s56 13 82 39 21 57 45 83'/%3E%3Cpath d='M44 8C72 29 61 56 83 82s52 18 73 42 16 49 38 73'/%3E%3C/g%3E%3C/svg%3E");
      background-repeat: no-repeat, no-repeat;
      background-position: left top, right bottom;
      opacity: 0.95;
      pointer-events: none;
      z-index: 0;
    }

    .akLgn-visual::after {
      content: "";
      position: absolute;
      inset: 0;
      background:
        linear-gradient(135deg, rgba(255, 255, 255, 0.12), transparent 42%),
        linear-gradient(315deg, rgba(255, 255, 255, 0.08), transparent 32%);
      clip-path: polygon(0 0, 100% 0, 100% 26%, 58% 58%, 0 100%);
      opacity: 0.7;
      z-index: 0;
    }

    .akLgn-spark {
      position: absolute;
      z-index: 1;
      pointer-events: none;
      opacity: 0.92;
      animation: akLgnFloat 10s ease-in-out infinite;
    }

    .akLgn-spark--plus {
      color: rgba(255, 255, 255, 0.88);
      font-size: 1.15rem;
      font-weight: 700;
      line-height: 1;
    }

    .akLgn-spark--ring {
      width: 10px;
      height: 10px;
      border-radius: 999px;
      border: 1.6px solid rgba(255, 255, 255, 0.9);
    }

    .akLgn-spark--dots {
      width: 28px;
      height: 50px;
      background-image: radial-gradient(circle, rgba(255, 255, 255, 0.9) 1.2px, transparent 1.2px);
      background-size: 9px 9px;
      opacity: 0.78;
    }

    .akLgn-spark--one {
      top: 56px;
      left: 92px;
    }

    .akLgn-spark--two {
      top: 112px;
      right: 110px;
      animation-delay: -2s;
    }

    .akLgn-spark--three {
      top: 72px;
      right: 44px;
      animation-delay: -3s;
    }

    .akLgn-spark--four {
      bottom: 84px;
      left: 48px;
      animation-delay: -4.5s;
    }

    .akLgn-spark--five {
      bottom: 122px;
      left: 136px;
      animation-delay: -1.5s;
    }

    .akLgn-visualInner {
      position: relative;
      z-index: 2;
      width: min(320px, 100%);
      display: grid;
      gap: 18px;
    }

    .akLgn-heading {
      margin: 0;
      font-size: clamp(2rem, 4vw, 2.7rem);
      line-height: 1.02;
      letter-spacing: -0.05em;
      font-weight: 800;
    }

    .akLgn-copy {
      margin: 0;
      max-width: 30ch;
      font-size: 0.98rem;
      line-height: 1.7;
      color: rgba(255, 255, 255, 0.82);
    }

    .akLgn-formPanel {
      background: #ffffff;
      display: flex;
      align-items: center;
      padding: 46px 40px;
    }

    .akLgn-formCard {
      width: 100%;
      max-width: 320px;
      margin: 0 auto;
      animation: akLgnRise 0.85s ease-out both;
      animation-delay: 0.08s;
    }

    .akLgn-formLogo {
      width: 132px;
      max-width: 100%;
      margin: 0 0 18px;
      display: block;
    }

    .akLgn-formTitle {
      margin: 0 0 10px;
      font-size: 2rem;
      line-height: 1;
      letter-spacing: -0.05em;
      font-weight: 800;
      color: var(--akLgn-text);
    }

    .akLgn-formIntro {
      margin: 0 0 24px;
      font-size: 0.92rem;
      line-height: 1.7;
      color: var(--akLgn-muted);
    }

    .akLgn-form {
      display: grid;
      gap: 14px;
    }

    .akLgn-field {
      display: grid;
      gap: 8px;
    }

    .akLgn-label {
      font-size: 0.83rem;
      font-weight: 700;
      color: #4b5870;
    }

    .akLgn-inputWrap {
      position: relative;
    }

    .akLgn-input {
      width: 100%;
      min-height: 46px;
      padding: 0 16px 0 44px;
      border-radius: var(--akLgn-radius-sm);
      border: 1px solid var(--akLgn-line);
      background: #ffffff;
      color: var(--akLgn-text);
      font: inherit;
      font-size: 0.92rem;
      transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
    }

    .akLgn-input::placeholder {
      color: #a0a9b8;
    }

    .akLgn-input:focus {
      outline: none;
      border-color: rgba(8, 63, 136, 0.45);
      box-shadow: 0 0 0 4px rgba(8, 63, 136, 0.11);
      transform: translateY(-1px);
    }

    .akLgn-inputIcon {
      position: absolute;
      top: 50%;
      left: 16px;
      width: 16px;
      height: 16px;
      transform: translateY(-50%);
      opacity: 0.46;
      background-repeat: no-repeat;
      background-position: center;
      background-size: contain;
      pointer-events: none;
    }

    .akLgn-inputIcon--user {
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3E%3Cg fill='none' stroke='%23083f88' stroke-width='1.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='8' cy='5.2' r='2.4'/%3E%3Cpath d='M2.8 13.2c.8-2.3 2.7-3.6 5.2-3.6s4.4 1.3 5.2 3.6'/%3E%3C/g%3E%3C/svg%3E");
    }

    .akLgn-inputIcon--lock {
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3E%3Cg fill='none' stroke='%23083f88' stroke-width='1.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3.4' y='7.1' width='9.2' height='6' rx='1.7'/%3E%3Cpath d='M5.4 7.1V5.7A2.6 2.6 0 0 1 8 3.1a2.6 2.6 0 0 1 2.6 2.6v1.4'/%3E%3C/g%3E%3C/svg%3E");
    }

    .akLgn-meta {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-top: 2px;
    }

    .akLgn-check {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 0.81rem;
      color: var(--akLgn-muted);
    }

    .akLgn-check input {
      width: 14px;
      height: 14px;
      margin: 0;
      accent-color: var(--akLgn-primary);
      flex: 0 0 auto;
    }

    .akLgn-link {
      color: var(--akLgn-primary);
      font-size: 0.81rem;
      font-weight: 700;
      text-decoration: none;
      transition: color 0.18s ease, opacity 0.18s ease;
    }

    .akLgn-link:hover {
      color: var(--akLgn-primary-soft);
    }

    .akLgn-alert {
      margin: 0 0 18px;
      padding: 12px 14px;
      border-radius: 14px;
      font-size: 0.86rem;
      line-height: 1.6;
    }

    .akLgn-alert--success {
      background: rgba(40, 167, 69, 0.10);
      border: 1px solid rgba(40, 167, 69, 0.18);
      color: #1f7a34;
    }

    .akLgn-alert--warning,
    .akLgn-alert--danger {
      background: rgba(220, 53, 69, 0.08);
      border: 1px solid rgba(220, 53, 69, 0.14);
      color: #a12734;
    }

    .akLgn-input--invalid {
      border-color: rgba(220, 53, 69, 0.38);
      box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.08);
    }

    .akLgn-error {
      display: block;
      margin-top: 7px;
      color: #b02a37;
      font-size: 0.78rem;
      line-height: 1.5;
    }

    .akLgn-submit {
      min-height: 48px;
      margin-top: 2px;
      border: 0;
      border-radius: var(--akLgn-radius-sm);
      background: linear-gradient(135deg, var(--akLgn-primary-soft) 0%, var(--akLgn-primary) 65%, var(--akLgn-primary-strong) 100%);
      color: #ffffff;
      font: inherit;
      font-size: 0.92rem;
      font-weight: 800;
      letter-spacing: 0.04em;
      cursor: pointer;
      box-shadow: 0 16px 30px rgba(8, 63, 136, 0.22);
      transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
    }

    .akLgn-submit:hover {
      transform: translateY(-1px);
      box-shadow: 0 18px 34px rgba(8, 63, 136, 0.26);
      filter: saturate(1.06);
    }

    .akLgn-submit:focus-visible {
      outline: 3px solid rgba(8, 63, 136, 0.18);
      outline-offset: 3px;
    }

    .akLgn-footer {
      margin: 16px 0 0;
      text-align: center;
      font-size: 0.8rem;
      color: var(--akLgn-muted);
    }

    .akLgn-footer strong {
      color: var(--akLgn-primary);
      font-weight: 700;
    }

    @media (max-width: 920px) {
      .akLgn-page {
        padding: 18px;
      }

      .akLgn-shell {
        grid-template-columns: 1fr;
      }

      .akLgn-visual {
        min-height: 300px;
        padding: 34px 28px;
      }

      .akLgn-visualInner {
        width: min(420px, 100%);
      }

      .akLgn-formPanel {
        padding: 34px 28px 36px;
      }
    }

    @media (max-width: 560px) {
      .akLgn-page {
        padding: 12px;
      }

      .akLgn-shell {
        border-radius: 22px;
      }

      .akLgn-visual {
        min-height: 260px;
        padding: 26px 22px;
      }

      .akLgn-heading {
        font-size: 1.85rem;
      }

      .akLgn-copy {
        font-size: 0.9rem;
      }

      .akLgn-formPanel {
        padding: 28px 20px 30px;
      }

      .akLgn-formCard {
        max-width: none;
      }

      .akLgn-formTitle {
        font-size: 1.75rem;
      }

      .akLgn-meta {
        flex-direction: column;
        align-items: flex-start;
      }

      .akLgn-spark--two,
      .akLgn-spark--three {
        right: 26px;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      *,
      *::before,
      *::after {
        animation: none !important;
        transition: none !important;
        scroll-behavior: auto !important;
      }
    }

    @keyframes akLgnRise {
      from {
        opacity: 0;
        transform: translateY(16px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes akLgnFloat {
      0%,
      100% {
        transform: translateY(0);
      }

      50% {
        transform: translateY(-8px);
      }
    }

    @keyframes akLgnDrift {
      0%,
      100% {
        transform: translate3d(0, 0, 0) scale(1);
      }

      50% {
        transform: translate3d(0, 16px, 0) scale(1.03);
      }
    }
  </style>
</head>

<body>
  <main class="akLgn-page">
    <section class="akLgn-shell">
      <aside class="akLgn-visual">
        <span class="akLgn-spark akLgn-spark--plus akLgn-spark--one">+</span>
        <span class="akLgn-spark akLgn-spark--ring akLgn-spark--two"></span>
        <span class="akLgn-spark akLgn-spark--dots akLgn-spark--three"></span>
        <span class="akLgn-spark akLgn-spark--ring akLgn-spark--four"></span>
        <span class="akLgn-spark akLgn-spark--plus akLgn-spark--five">+</span>

        <div class="akLgn-visualInner">
          <h1 class="akLgn-heading">Welcome back!</h1>
          <p class="akLgn-copy">
            You can sign in to access your existing account and continue working inside the High Hopes PTE & IELTS admin workspace.
          </p>
        </div>
      </aside>

      <section class="akLgn-formPanel">
        <div class="akLgn-formCard">
          <img class="akLgn-formLogo" src="/vc-admin/vc-content/admin_logo/logo-mob.png" alt="High Hopes PTE & IELTS">
          <h2 class="akLgn-formTitle">Sign In</h2>
          <p class="akLgn-formIntro">Use your authorized account credentials to continue.</p>

          <?php if (is_array($akLgnFlash) && !empty($akLgnFlash['message'])): ?>
          <div class="akLgn-alert akLgn-alert--<?php echo htmlspecialchars((string) ($akLgnFlash['type'] ?? 'success'), ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars((string) $akLgnFlash['message'], ENT_QUOTES, 'UTF-8'); ?>
          </div>
          <?php endif; ?>

          <?php if (!empty($akLgnErrors['general'])): ?>
          <div class="akLgn-alert akLgn-alert--danger">
            <?php echo htmlspecialchars((string) $akLgnErrors['general'], ENT_QUOTES, 'UTF-8'); ?>
          </div>
          <?php endif; ?>

          <form class="akLgn-form" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(vc_admin_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($akLgnRequestedRedirect, ENT_QUOTES, 'UTF-8'); ?>">

            <label class="akLgn-field" for="akLgnIdentifier">
              <span class="akLgn-label">Email or contact number</span>
              <span class="akLgn-inputWrap">
                <span class="akLgn-inputIcon akLgn-inputIcon--user" aria-hidden="true"></span>
                <input
                  type="text"
                  class="akLgn-input<?php echo isset($akLgnErrors['identifier']) ? ' akLgn-input--invalid' : ''; ?>"
                  id="akLgnIdentifier"
                  name="identifier"
                  placeholder="Email or contact number"
                  autocomplete="username"
                  value="<?php echo htmlspecialchars($akLgnForm['identifier'], ENT_QUOTES, 'UTF-8'); ?>"
                  required
                >
              </span>
              <?php if (!empty($akLgnErrors['identifier'])): ?>
              <span class="akLgn-error"><?php echo htmlspecialchars((string) $akLgnErrors['identifier'], ENT_QUOTES, 'UTF-8'); ?></span>
              <?php endif; ?>
            </label>

            <label class="akLgn-field" for="akLgnPassword">
              <span class="akLgn-label">Password</span>
              <span class="akLgn-inputWrap">
                <span class="akLgn-inputIcon akLgn-inputIcon--lock" aria-hidden="true"></span>
                <input
                  type="password"
                  class="akLgn-input<?php echo isset($akLgnErrors['password']) ? ' akLgn-input--invalid' : ''; ?>"
                  id="akLgnPassword"
                  name="password"
                  placeholder="Password"
                  autocomplete="current-password"
                  required
                >
              </span>
              <?php if (!empty($akLgnErrors['password'])): ?>
              <span class="akLgn-error"><?php echo htmlspecialchars((string) $akLgnErrors['password'], ENT_QUOTES, 'UTF-8'); ?></span>
              <?php endif; ?>
            </label>

            <div class="akLgn-meta">
              <label class="akLgn-check">
                <input type="checkbox" name="terms_accepted" value="1" <?php echo $akLgnForm['terms_accepted'] ? 'checked' : ''; ?> required>
                <span>I read and accept terms and conditions.</span>
              </label>
            </div>
            <?php if (!empty($akLgnErrors['terms_accepted'])): ?>
            <span class="akLgn-error"><?php echo htmlspecialchars((string) $akLgnErrors['terms_accepted'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>

            <button class="akLgn-submit" type="submit">Sign In</button>
          </form>

          <p class="akLgn-footer">Need access? <strong>Contact your administrator</strong></p>
        </div>
      </section>
    </section>
  </main>
</body>

</html>
