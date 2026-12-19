<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

// This page is self-contained: it bypasses the normal route permission map
// so it can be copied into another admin panel without changing core files.
if (!defined('VC_ADMIN_SKIP_AUTO_GUARD')) {
    define('VC_ADMIN_SKIP_AUTO_GUARD', true);
}

require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-auth.php';
require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-users.php';

$vcCpwdUser = vc_admin_require_authentication();
if (!in_array((string) ($vcCpwdUser['user_type'] ?? ''), array('admin', 'user'), true)) {
    vc_admin_handle_forbidden();
}

$vcCpwdFlash = vc_admin_flash_pull();
$vcCpwdErrors = array();

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
    if (!vc_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
        $vcCpwdErrors['general'] = 'Your session has expired. Please refresh and try again.';
    } else {
        $vcCpwdCurrentPassword = (string) ($_POST['current_password'] ?? '');
        $vcCpwdNewPassword = (string) ($_POST['new_password'] ?? '');
        $vcCpwdConfirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($vcCpwdCurrentPassword === '' || !password_verify($vcCpwdCurrentPassword, (string) ($vcCpwdUser['password_hash'] ?? ''))) {
            $vcCpwdErrors['current_password'] = 'Current password is incorrect.';
        }
        if (strlen($vcCpwdNewPassword) < 8) {
            $vcCpwdErrors['new_password'] = 'New password must be at least 8 characters.';
        }
        if ($vcCpwdNewPassword !== $vcCpwdConfirmPassword) {
            $vcCpwdErrors['confirm_password'] = 'Confirm password does not match.';
        }
        if ($vcCpwdCurrentPassword !== '' && hash_equals($vcCpwdCurrentPassword, $vcCpwdNewPassword)) {
            $vcCpwdErrors['new_password'] = 'New password must be different from the current password.';
        }

        if (empty($vcCpwdErrors)) {
            $vcCpwdStatement = vc_db()->prepare(
                "UPDATE `" . vc_admin_users_table() . "`
                 SET `password_hash` = :password_hash,
                     `updated_by_user_id` = :updated_by_user_id
                 WHERE `id` = :id
                   AND `is_active` = 1
                 LIMIT 1"
            );
            $vcCpwdStatement->execute(
                array(
                    ':password_hash' => password_hash($vcCpwdNewPassword, PASSWORD_DEFAULT),
                    ':updated_by_user_id' => (int) ($vcCpwdUser['id'] ?? 0),
                    ':id' => (int) ($vcCpwdUser['id'] ?? 0),
                )
            );

            vc_admin_flash_set('success', 'Your password was changed successfully.');
            vc_admin_redirect(vc_admin_route_url('usr/cpwd'));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>Change Password | Gold Star Cabinets Admin</title>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcCpwdPage .content-wrapper { background: #f5f6fa; }
    .vcCpwdWrap { max-width: 720px; margin: 0 auto; }
    .vcCpwdCard { border: 1px solid #e3e8ef; border-radius: 8px; background: #fff; box-shadow: 0 2px 8px rgba(31, 42, 68, .05); padding: 24px; }
    .vcCpwdTitle { margin: 0 0 8px; color: #2c3e50; font-size: 28px; font-weight: 600; }
    .vcCpwdCopy { margin: 0 0 24px; color: #6c757d; font-size: 14px; line-height: 1.65; }
    .vcCpwdForm { display: grid; gap: 18px; }
    .vcCpwdField { display: grid; gap: 8px; }
    .vcCpwdLabel { color: #6c757d; font-size: 12px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; }
    .vcCpwdInput { width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; }
    .vcCpwdInput:focus { border-color: #80bdff; box-shadow: 0 0 0 .2rem rgba(0, 123, 255, .15); outline: none; }
    .vcCpwdInput--invalid { border-color: #dc3545; }
    .vcCpwdError { color: #b02a37; font-size: 12px; line-height: 1.5; }
    .vcCpwdAlert { margin-bottom: 18px; padding: 14px 16px; border-radius: 8px; font-size: 13px; line-height: 1.6; }
    .vcCpwdAlert--success { border: 1px solid #b7ebc6; background: #edf9f1; color: #1f6b34; }
    .vcCpwdAlert--danger { border: 1px solid #f3c2c7; background: #fff1f3; color: #9b2935; }
    .vcCpwdActions { display: flex; gap: 10px; flex-wrap: wrap; }
  </style>
</head>

<body>
  <div class="container-scroller vcCpwdPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>
    <?php require_once '../../vc-includes/vc-dshBc.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcCpwdWrap">
            <?php if (is_array($vcCpwdFlash) && !empty($vcCpwdFlash['message'])): ?>
            <div class="vcCpwdAlert vcCpwdAlert--<?php echo htmlspecialchars((string) ($vcCpwdFlash['type'] ?? 'success'), ENT_QUOTES, 'UTF-8'); ?>">
              <?php echo htmlspecialchars((string) $vcCpwdFlash['message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($vcCpwdErrors['general'])): ?>
            <div class="vcCpwdAlert vcCpwdAlert--danger">
              <?php echo htmlspecialchars((string) $vcCpwdErrors['general'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <section class="vcCpwdCard">
              <h1 class="vcCpwdTitle">Change Password</h1>
              <p class="vcCpwdCopy">Update your account password by entering your current password and choosing a new one.</p>

              <form class="vcCpwdForm" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(vc_admin_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

                <label class="vcCpwdField" for="vcCpwdCurrentPassword">
                  <span class="vcCpwdLabel">Current Password</span>
                  <input class="vcCpwdInput<?php echo isset($vcCpwdErrors['current_password']) ? ' vcCpwdInput--invalid' : ''; ?>" id="vcCpwdCurrentPassword" name="current_password" type="password" autocomplete="current-password" required>
                  <?php if (!empty($vcCpwdErrors['current_password'])): ?><span class="vcCpwdError"><?php echo htmlspecialchars((string) $vcCpwdErrors['current_password'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                </label>

                <label class="vcCpwdField" for="vcCpwdNewPassword">
                  <span class="vcCpwdLabel">New Password</span>
                  <input class="vcCpwdInput<?php echo isset($vcCpwdErrors['new_password']) ? ' vcCpwdInput--invalid' : ''; ?>" id="vcCpwdNewPassword" name="new_password" type="password" autocomplete="new-password" minlength="8" required>
                  <?php if (!empty($vcCpwdErrors['new_password'])): ?><span class="vcCpwdError"><?php echo htmlspecialchars((string) $vcCpwdErrors['new_password'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                </label>

                <label class="vcCpwdField" for="vcCpwdConfirmPassword">
                  <span class="vcCpwdLabel">Confirm New Password</span>
                  <input class="vcCpwdInput<?php echo isset($vcCpwdErrors['confirm_password']) ? ' vcCpwdInput--invalid' : ''; ?>" id="vcCpwdConfirmPassword" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required>
                  <?php if (!empty($vcCpwdErrors['confirm_password'])): ?><span class="vcCpwdError"><?php echo htmlspecialchars((string) $vcCpwdErrors['confirm_password'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                </label>

                <div class="vcCpwdActions">
                  <button type="submit" class="btn btn-primary">Change Password</button>
                  <a class="btn btn-light" href="<?php echo htmlspecialchars(vc_admin_dashboard_url(), ENT_QUOTES, 'UTF-8'); ?>">Cancel</a>
                </div>
              </form>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
</body>

</html>
