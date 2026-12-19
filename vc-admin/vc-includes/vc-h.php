<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once __DIR__ . '/../vc-secure/vc-auth.php';

$vcHeaderUser = vc_admin_current_user();
$vcHeaderName = vc_admin_user_display_name($vcHeaderUser);
$vcHeaderRole = vc_admin_user_type_label((string) ($vcHeaderUser['user_type'] ?? 'user'));
$vcHeaderEmail = (string) ($vcHeaderUser['email'] ?? '');
$vcHeaderImage = vc_admin_profile_image_url((string) ($vcHeaderUser['profile_image_path'] ?? ''));
$vcHeaderLastLogin = vc_admin_last_login_display($vcHeaderUser['last_login_at'] ?? null);
?>
    <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
        
      <div class="navbar-brand-wrapper d-flex justify-content-center">
        <div class="navbar-brand-inner-wrapper d-flex justify-content-between align-items-center w-100">
          <a class="navbar-brand brand-logo" href="/vc-admin/aw7Qw7LpZ2mNx81VaRtY6kHdP3sBj9CfTu4We0UiOx5GrMn8KsDa1YpElJ7hVcXq2TnRb6AzFj9LmQ4PwSe8UkHi3YoDt5CgNv1BxR7eKz2M/dsh"><img src="/vc-admin/vc-content/brand/logo-dsk.png" alt="logo"/></a>
          <a class="navbar-brand brand-logo-mini" href="/vc-admin/aw7Qw7LpZ2mNx81VaRtY6kHdP3sBj9CfTu4We0UiOx5GrMn8KsDa1YpElJ7hVcXq2TnRb6AzFj9LmQ4PwSe8UkHi3YoDt5CgNv1BxR7eKz2M/dsh"><img src="vc-admin/vc-theme/images/logo-mini.svg" alt="logo"/></a>
          <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
            <span class="typcn typcn-th-menu"></span>
          </button>
        </div>
      </div>
      
      <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
        <ul class="navbar-nav mr-lg-2">
          <li class="nav-item nav-profile dropdown">
            <a class="nav-link" href="#" data-toggle="dropdown" id="profileDropdown">
              <img src="/vc-admin/vc-theme/images/faces/face5.jpg" alt="profile"/>
              <span class="nav-profile-name"><?php echo htmlspecialchars($vcHeaderName, ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="profileDropdown">
              <div class="dropdown-item-text">
                <strong class="d-block"><?php echo htmlspecialchars($vcHeaderRole, ENT_QUOTES, 'UTF-8'); ?></strong>
                <small class="text-muted"><?php echo htmlspecialchars($vcHeaderEmail, ENT_QUOTES, 'UTF-8'); ?></small>
              </div>
              <?php if (vc_admin_user_can('users_manage', $vcHeaderUser)): ?>
              <a class="dropdown-item" href="<?php echo htmlspecialchars(vc_admin_route_url('usr/cusr'), ENT_QUOTES, 'UTF-8'); ?>">
                <i class="typcn typcn-cog-outline text-primary"></i>
                Create User
              </a>
              <?php endif; ?>
              <a class="dropdown-item" href="<?php echo htmlspecialchars(vc_admin_logout_url(), ENT_QUOTES, 'UTF-8'); ?>">
                <i class="typcn typcn-eject text-primary"></i>
                Logout
              </a>
            </div>
          </li>
          <li class="nav-item nav-user-status dropdown">
              <p class="mb-0">Last login:<?php echo date('d M Y', strtotime((string)($vcHeaderUser['last_login_at'] ?? ''))); ?></p>
          </li>
        </ul>
        <ul class="navbar-nav navbar-nav-right">
          <li class="nav-item nav-date dropdown">
            <a class="nav-link d-flex justify-content-center align-items-center">
              <h6 class="date mb-0"><?php echo date('l'); ?> : <?php echo date('M d, Y'); ?></h6>
              <i class="typcn typcn-calendar"></i>
            </a>
          </li>
        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
          <span class="typcn typcn-th-menu"></span>
        </button>
      </div>
    </nav>
