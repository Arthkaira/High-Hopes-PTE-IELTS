<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-auth.php';
require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-users.php';
vc_admin_guard_admin_request();

$vcCusrCurrentUser = vc_admin_current_user();
$vcCusrUserId = (int) ($_GET['id'] ?? 0);
$vcCusrExistingUser = $vcCusrUserId > 0 ? vc_admin_fetch_user_by_id($vcCusrUserId) : null;

if ($vcCusrUserId > 0 && $vcCusrExistingUser === null) {
    vc_admin_flash_set('danger', 'The requested user could not be found.');
    vc_admin_redirect(vc_admin_route_url('usr/ausr'));
}

if ($vcCusrExistingUser !== null && (string) ($vcCusrExistingUser['user_type'] ?? '') === 'developer') {
    vc_admin_flash_set('danger', 'Developer accounts are system-managed and cannot be edited here.');
    vc_admin_redirect(vc_admin_route_url('usr/ausr'));
}

$vcCusrIsEdit = $vcCusrExistingUser !== null;
$vcCusrFlash = vc_admin_flash_pull();
$vcCusrErrors = array();
$vcCusrPermissionGroups = vc_admin_assignable_permissions();
$vcCusrForm = array(
    'first_name' => $vcCusrExistingUser['first_name'] ?? '',
    'last_name' => $vcCusrExistingUser['last_name'] ?? '',
    'contact_number' => $vcCusrExistingUser['contact_number'] ?? '',
    'email' => $vcCusrExistingUser['email'] ?? '',
    'address' => $vcCusrExistingUser['address'] ?? '',
    'city' => $vcCusrExistingUser['city'] ?? '',
    'state' => $vcCusrExistingUser['state'] ?? '',
    'country' => $vcCusrExistingUser['country'] ?? '',
    'user_type' => $vcCusrExistingUser['user_type'] ?? 'user',
    'permissions' => $vcCusrExistingUser['permissions'] ?? array('dashboard'),
);

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
    $vcCusrForm = array(
        'first_name' => trim((string) ($_POST['first_name'] ?? '')),
        'last_name' => trim((string) ($_POST['last_name'] ?? '')),
        'contact_number' => trim((string) ($_POST['contact_number'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'address' => trim((string) ($_POST['address'] ?? '')),
        'city' => trim((string) ($_POST['city'] ?? '')),
        'state' => trim((string) ($_POST['state'] ?? '')),
        'country' => trim((string) ($_POST['country'] ?? '')),
        'user_type' => trim((string) ($_POST['user_type'] ?? 'user')),
        'permissions' => array_map('strval', (array) ($_POST['permissions'] ?? array())),
    );

    if (!vc_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
        $vcCusrErrors['general'] = 'Your session has expired. Please refresh and try again.';
    } else {
        $vcCusrSave = vc_admin_save_user(
            array(
                'first_name' => $vcCusrForm['first_name'],
                'last_name' => $vcCusrForm['last_name'],
                'contact_number' => $vcCusrForm['contact_number'],
                'email' => $vcCusrForm['email'],
                'address' => $vcCusrForm['address'],
                'city' => $vcCusrForm['city'],
                'state' => $vcCusrForm['state'],
                'country' => $vcCusrForm['country'],
                'user_type' => $vcCusrForm['user_type'],
                'permissions' => $vcCusrForm['permissions'],
                'password' => (string) ($_POST['password'] ?? ''),
                'confirm_password' => (string) ($_POST['confirm_password'] ?? ''),
            ),
            $_FILES,
            $vcCusrExistingUser,
            (int) ($vcCusrCurrentUser['id'] ?? 0)
        );

        if (!empty($vcCusrSave['ok'])) {
            vc_admin_flash_set('success', $vcCusrIsEdit ? 'User updated successfully.' : 'User created successfully.');
            vc_admin_redirect(vc_admin_route_url('usr/ausr'));
        }

        $vcCusrErrors = (array) ($vcCusrSave['errors'] ?? array());
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title><?php echo $vcCusrIsEdit ? 'Edit User' : 'Create User'; ?> | High Hopes PTE & IELTS Admin</title>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcCusrPage .content-wrapper {
      background: #f5f6fa;
    }

    .vcCusrWrap {
      display: grid;
      gap: 18px;
    }

    .vcCusrHero,
    .vcCusrFormCard,
    .vcCusrPanel {
      border: 1px solid #e3e8ef;
      border-radius: 8px;
      background: #ffffff;
      box-shadow: 0 2px 8px rgba(31, 42, 68, 0.05);
    }

    .vcCusrHero,
    .vcCusrFormCard,
    .vcCusrPanel {
      padding: 22px;
    }

    .vcCusrHero {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcCusrTitle {
      margin: 0 0 8px;
      color: #2c3e50;
      font-size: 28px;
      font-weight: 600;
    }

    .vcCusrCopy {
      margin: 0;
      color: #6c757d;
      font-size: 14px;
      line-height: 1.65;
    }

    .vcCusrForm {
      display: grid;
      gap: 18px;
    }

    .vcCusrGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }

    .vcCusrField,
    .vcCusrFieldFull {
      display: grid;
      gap: 8px;
    }

    .vcCusrFieldFull {
      grid-column: 1 / -1;
    }

    .vcCusrLabel {
      margin: 0;
      color: #6c757d;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcCusrInput,
    .vcCusrTextarea,
    .vcCusrSelect {
      width: 100%;
      min-height: 44px;
      padding: 10px 14px;
      border: 1px solid #ced4da;
      border-radius: 8px;
      background: #ffffff;
      color: #495057;
      font-size: 14px;
      font-family: inherit;
    }

    .vcCusrTextarea {
      min-height: 96px;
      resize: vertical;
    }

    .vcCusrInput:focus,
    .vcCusrTextarea:focus,
    .vcCusrSelect:focus {
      border-color: #80bdff;
      box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
      outline: none;
    }

    .vcCusrInput--invalid,
    .vcCusrTextarea--invalid,
    .vcCusrSelect--invalid {
      border-color: #dc3545;
    }

    .vcCusrHint {
      color: #6c757d;
      font-size: 12px;
      line-height: 1.6;
    }

    .vcCusrError {
      color: #b02a37;
      font-size: 12px;
      line-height: 1.5;
    }

    .vcCusrProfileRow {
      display: grid;
      grid-template-columns: 96px minmax(0, 1fr);
      gap: 16px;
      align-items: start;
    }

    .vcCusrPreview {
      width: 96px;
      height: 96px;
      border-radius: 8px;
      object-fit: cover;
      border: 1px solid #dde4ef;
      background: #f8f9fb;
    }

    .vcCusrPermissionGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .vcCusrPermissionCard {
      border: 1px solid #e9edf3;
      border-radius: 8px;
      padding: 16px;
      background: #f8f9fb;
    }

    .vcCusrPermissionTitle {
      margin: 0 0 12px;
      color: #343a40;
      font-size: 15px;
      font-weight: 600;
    }

    .vcCusrChecks {
      display: grid;
      gap: 10px;
    }

    .vcCusrCheck {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      color: #495057;
      font-size: 14px;
      line-height: 1.5;
    }

    .vcCusrCheck input {
      margin-top: 2px;
      accent-color: #007bff;
    }

    .vcCusrToolbar,
    .vcCusrFooterActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcCusrAlert {
      padding: 14px 16px;
      border-radius: 8px;
      font-size: 13px;
      line-height: 1.6;
    }

    .vcCusrAlert--success {
      border: 1px solid #b7ebc6;
      background: #edf9f1;
      color: #1f6b34;
    }

    .vcCusrAlert--danger {
      border: 1px solid #f3c2c7;
      background: #fff1f3;
      color: #9b2935;
    }

    @media (max-width: 991px) {
      .vcCusrGrid,
      .vcCusrPermissionGrid {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 767px) {
      .vcCusrHero,
      .vcCusrFormCard,
      .vcCusrPanel {
        padding: 18px;
      }

      .vcCusrProfileRow {
        grid-template-columns: 1fr;
      }

      .vcCusrFooterActions .btn,
      .vcCusrToolbar .btn {
        width: 100%;
      }
    }
  </style>
</head>

<body>
  <div class="container-scroller vcCusrPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>
    <?php require_once '../../vc-includes/vc-dshBc.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcCusrWrap">
            <?php if (is_array($vcCusrFlash) && !empty($vcCusrFlash['message'])): ?>
            <div class="vcCusrAlert vcCusrAlert--<?php echo htmlspecialchars((string) ($vcCusrFlash['type'] ?? 'success'), ENT_QUOTES, 'UTF-8'); ?>">
              <?php echo htmlspecialchars((string) $vcCusrFlash['message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($vcCusrErrors['general'])): ?>
            <div class="vcCusrAlert vcCusrAlert--danger">
              <?php echo htmlspecialchars((string) $vcCusrErrors['general'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <section class="vcCusrHero">
              <div>
                <h1 class="vcCusrTitle"><?php echo $vcCusrIsEdit ? 'Edit User' : 'Create User'; ?></h1>
                <p class="vcCusrCopy">Create secure admin accounts, upload an optional square profile image, and explicitly decide which sidebar modules the account can access.</p>
              </div>
              <div class="vcCusrToolbar">
                <a class="btn btn-secondary" href="<?php echo htmlspecialchars(vc_admin_route_url('usr/ausr'), ENT_QUOTES, 'UTF-8'); ?>">
                  <i class="mdi mdi-arrow-left"></i> Back to Users
                </a>
              </div>
            </section>

            <section class="vcCusrFormCard">
              <form class="vcCusrForm" method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(vc_admin_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

                <div class="vcCusrPanel">
                  <div class="vcCusrProfileRow">
                    <img class="vcCusrPreview" src="<?php echo htmlspecialchars(vc_admin_profile_image_url((string) ($vcCusrExistingUser['profile_image_path'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" alt="Profile image preview">
                    <div class="vcCusrFieldFull">
                      <label class="vcCusrLabel" for="vcCusrProfileImage">Profile Image</label>
                      <input type="file" class="vcCusrInput<?php echo isset($vcCusrErrors['profile_image']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrProfileImage" name="profile_image" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                      <span class="vcCusrHint">Optional. JPG or PNG only, max 1 MB, square image required between 300x300 and 500x500 pixels.</span>
                      <?php if (!empty($vcCusrErrors['profile_image'])): ?>
                      <span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['profile_image'], ENT_QUOTES, 'UTF-8'); ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>

                <div class="vcCusrGrid">
                  <label class="vcCusrField" for="vcCusrFirstName">
                    <span class="vcCusrLabel">First Name</span>
                    <input type="text" class="vcCusrInput<?php echo isset($vcCusrErrors['first_name']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrFirstName" name="first_name" value="<?php echo htmlspecialchars((string) $vcCusrForm['first_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (!empty($vcCusrErrors['first_name'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['first_name'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrLastName">
                    <span class="vcCusrLabel">Last Name</span>
                    <input type="text" class="vcCusrInput<?php echo isset($vcCusrErrors['last_name']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrLastName" name="last_name" value="<?php echo htmlspecialchars((string) $vcCusrForm['last_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (!empty($vcCusrErrors['last_name'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['last_name'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrContact">
                    <span class="vcCusrLabel">Contact Number</span>
                    <input type="text" class="vcCusrInput<?php echo isset($vcCusrErrors['contact_number']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrContact" name="contact_number" value="<?php echo htmlspecialchars((string) $vcCusrForm['contact_number'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (!empty($vcCusrErrors['contact_number'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['contact_number'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrEmail">
                    <span class="vcCusrLabel">Email</span>
                    <input type="email" class="vcCusrInput<?php echo isset($vcCusrErrors['email']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrEmail" name="email" value="<?php echo htmlspecialchars((string) $vcCusrForm['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (!empty($vcCusrErrors['email'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['email'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrFieldFull" for="vcCusrAddress">
                    <span class="vcCusrLabel">Address</span>
                    <textarea class="vcCusrTextarea<?php echo isset($vcCusrErrors['address']) ? ' vcCusrTextarea--invalid' : ''; ?>" id="vcCusrAddress" name="address" required><?php echo htmlspecialchars((string) $vcCusrForm['address'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <?php if (!empty($vcCusrErrors['address'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['address'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrCity">
                    <span class="vcCusrLabel">City</span>
                    <input type="text" class="vcCusrInput<?php echo isset($vcCusrErrors['city']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrCity" name="city" value="<?php echo htmlspecialchars((string) $vcCusrForm['city'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (!empty($vcCusrErrors['city'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['city'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrState">
                    <span class="vcCusrLabel">State</span>
                    <input type="text" class="vcCusrInput<?php echo isset($vcCusrErrors['state']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrState" name="state" value="<?php echo htmlspecialchars((string) $vcCusrForm['state'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (!empty($vcCusrErrors['state'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['state'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrCountry">
                    <span class="vcCusrLabel">Country</span>
                    <input type="text" class="vcCusrInput<?php echo isset($vcCusrErrors['country']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrCountry" name="country" value="<?php echo htmlspecialchars((string) $vcCusrForm['country'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (!empty($vcCusrErrors['country'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['country'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrType">
                    <span class="vcCusrLabel">Type</span>
                    <select class="vcCusrSelect<?php echo isset($vcCusrErrors['user_type']) ? ' vcCusrSelect--invalid' : ''; ?>" id="vcCusrType" name="user_type" required>
                      <option value="admin"<?php echo ((string) $vcCusrForm['user_type'] === 'admin') ? ' selected' : ''; ?>>Admin</option>
                      <option value="user"<?php echo ((string) $vcCusrForm['user_type'] === 'user') ? ' selected' : ''; ?>>User</option>
                    </select>
                    <?php if (!empty($vcCusrErrors['user_type'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['user_type'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrPassword">
                    <span class="vcCusrLabel">Password</span>
                    <input type="password" class="vcCusrInput<?php echo isset($vcCusrErrors['password']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrPassword" name="password" <?php echo $vcCusrIsEdit ? '' : 'required'; ?>>
                    <span class="vcCusrHint"><?php echo $vcCusrIsEdit ? 'Leave blank to keep the current password.' : 'Minimum 8 characters.'; ?></span>
                    <?php if (!empty($vcCusrErrors['password'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['password'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>

                  <label class="vcCusrField" for="vcCusrConfirmPassword">
                    <span class="vcCusrLabel">Confirm Password</span>
                    <input type="password" class="vcCusrInput<?php echo isset($vcCusrErrors['confirm_password']) ? ' vcCusrInput--invalid' : ''; ?>" id="vcCusrConfirmPassword" name="confirm_password" <?php echo $vcCusrIsEdit ? '' : 'required'; ?>>
                    <?php if (!empty($vcCusrErrors['confirm_password'])): ?><span class="vcCusrError"><?php echo htmlspecialchars((string) $vcCusrErrors['confirm_password'], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                  </label>
                </div>

                <section class="vcCusrPanel">
                  <div class="vcCusrToolbar">
                    <div>
                      <h2 class="mb-1">Access Given</h2>
                      <p class="vcCusrCopy">Choose which sidebar modules this account can access. Developer tools are not assignable here and remain reserved for the seeded Developer account.</p>
                    </div>
                    <div class="ml-auto">
                      <button type="button" class="btn btn-info btn-sm" id="vcCusrSelectAll">Select all</button>
                      <button type="button" class="btn btn-secondary btn-sm" id="vcCusrClearAll">Clear all</button>
                    </div>
                  </div>
                  <?php if (!empty($vcCusrErrors['permissions'])): ?>
                  <div class="vcCusrAlert vcCusrAlert--danger mt-3"><?php echo htmlspecialchars((string) $vcCusrErrors['permissions'], ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php endif; ?>

                  <div class="vcCusrPermissionGrid mt-3">
                    <?php foreach ($vcCusrPermissionGroups as $vcCusrSection => $vcCusrPermissions): ?>
                    <div class="vcCusrPermissionCard">
                      <h3 class="vcCusrPermissionTitle"><?php echo htmlspecialchars((string) $vcCusrSection, ENT_QUOTES, 'UTF-8'); ?></h3>
                      <div class="vcCusrChecks">
                        <?php foreach ($vcCusrPermissions as $vcCusrPermissionKey => $vcCusrPermission): ?>
                        <label class="vcCusrCheck">
                          <input type="checkbox" class="vcCusrPermissionInput" name="permissions[]" value="<?php echo htmlspecialchars((string) $vcCusrPermissionKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo in_array($vcCusrPermissionKey, (array) $vcCusrForm['permissions'], true) ? 'checked' : ''; ?>>
                          <span><?php echo htmlspecialchars((string) $vcCusrPermission['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </label>
                        <?php endforeach; ?>
                      </div>
                    </div>
                    <?php endforeach; ?>
                  </div>
                </section>

                <div class="vcCusrFooterActions">
                  <button type="submit" class="btn btn-primary"><?php echo $vcCusrIsEdit ? 'Update User' : 'Create User'; ?></button>
                  <a class="btn btn-light" href="<?php echo htmlspecialchars(vc_admin_route_url('usr/ausr'), ENT_QUOTES, 'UTF-8'); ?>">Cancel</a>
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
  <script>
    (function () {
      var selectAllButton = document.getElementById('vcCusrSelectAll');
      var clearAllButton = document.getElementById('vcCusrClearAll');
      var permissionInputs = document.querySelectorAll('.vcCusrPermissionInput');

      if (selectAllButton) {
        selectAllButton.addEventListener('click', function () {
          permissionInputs.forEach(function (input) {
            input.checked = true;
          });
        });
      }

      if (clearAllButton) {
        clearAllButton.addEventListener('click', function () {
          permissionInputs.forEach(function (input) {
            input.checked = false;
          });
        });
      }
    })();
  </script>
</body>

</html>
