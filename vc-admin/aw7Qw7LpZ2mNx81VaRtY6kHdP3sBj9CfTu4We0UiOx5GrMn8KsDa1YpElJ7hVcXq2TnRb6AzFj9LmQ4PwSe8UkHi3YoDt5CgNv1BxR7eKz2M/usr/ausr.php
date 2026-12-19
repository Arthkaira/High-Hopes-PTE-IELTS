<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-auth.php';
require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-users.php';
vc_admin_guard_admin_request();

$vcAusrUser = vc_admin_current_user();
$vcAusrFlash = vc_admin_flash_pull();
$vcAusrRows = vc_admin_fetch_all_users();
$vcAusrCounts = array('developer' => 0, 'admin' => 0, 'user' => 0);

foreach ($vcAusrRows as $vcAusrRow) {
    $vcAusrType = (string) ($vcAusrRow['user_type'] ?? 'user');
    if (!isset($vcAusrCounts[$vcAusrType])) {
        $vcAusrCounts[$vcAusrType] = 0;
    }
    $vcAusrCounts[$vcAusrType] += 1;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>User Manager | High Hopes PTE & IELTS Admin</title>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcAusrPage .content-wrapper {
      background: #f5f6fa;
    }

    .vcAusrWrap {
      display: grid;
      gap: 18px;
    }

    .vcAusrHero,
    .vcAusrCard,
    .vcAusrTableCard {
      border: 1px solid #e3e8ef;
      border-radius: 8px;
      background: #ffffff;
      box-shadow: 0 2px 8px rgba(31, 42, 68, 0.05);
    }

    .vcAusrHero {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      padding: 24px;
    }

    .vcAusrTitle {
      margin: 0 0 8px;
      color: #2c3e50;
      font-size: 28px;
      font-weight: 600;
    }

    .vcAusrCopy {
      margin: 0;
      color: #6c757d;
      font-size: 14px;
      line-height: 1.65;
    }

    .vcAusrActions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAusrStats {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 16px;
    }

    .vcAusrCard {
      padding: 18px 20px;
    }

    .vcAusrStatLabel {
      display: block;
      color: #6c757d;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcAusrStatValue {
      display: block;
      margin-top: 10px;
      color: #343a40;
      font-size: 28px;
      font-weight: 600;
      line-height: 1;
    }

    .vcAusrTableCard {
      padding: 22px;
    }

    .vcAusrTableHead {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 18px;
      flex-wrap: wrap;
    }

    .vcAusrTableTitle {
      margin: 0 0 6px;
      color: #343a40;
      font-size: 20px;
      font-weight: 600;
    }

    .vcAusrTableText {
      margin: 0;
      color: #6c757d;
      font-size: 13px;
      line-height: 1.6;
    }

    .vcAusrAlert {
      padding: 14px 16px;
      border-radius: 8px;
      font-size: 13px;
      line-height: 1.6;
    }

    .vcAusrAlert--success {
      border: 1px solid #b7ebc6;
      background: #edf9f1;
      color: #1f6b34;
    }

    .vcAusrAlert--danger {
      border: 1px solid #f3c2c7;
      background: #fff1f3;
      color: #9b2935;
    }

    .vcAusrTable {
      width: 100%;
      border-collapse: collapse;
    }

    .vcAusrTable th {
      padding: 0 0 12px;
      color: #6c757d;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      white-space: nowrap;
    }

    .vcAusrTable td {
      padding: 16px 0;
      border-top: 1px solid #edf1f5;
      color: #495057;
      font-size: 14px;
      vertical-align: top;
    }

    .vcAusrUserCell {
      display: flex;
      align-items: center;
      gap: 14px;
      min-width: 220px;
    }

    .vcAusrAvatar {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      object-fit: cover;
      flex: 0 0 48px;
      border: 1px solid #dde4ef;
      background: #f8f9fb;
    }

    .vcAusrMain {
      display: block;
      color: #343a40;
      font-weight: 600;
      line-height: 1.4;
    }

    .vcAusrSub {
      display: block;
      margin-top: 4px;
      color: #6c757d;
      font-size: 12px;
      line-height: 1.5;
    }

    .vcAusrTypeBadge {
      display: inline-flex;
      align-items: center;
      min-height: 28px;
      padding: 0 10px;
      border-radius: 4px;
      font-size: 12px;
      font-weight: 600;
      text-transform: uppercase;
    }

    .vcAusrTypeBadge--developer {
      background: #e9ecef;
      color: #343a40;
    }

    .vcAusrTypeBadge--admin {
      background: #e8f1ff;
      color: #0b63ce;
    }

    .vcAusrTypeBadge--user {
      background: #e7f9f3;
      color: #15875c;
    }

    .vcAusrAccessList {
      display: flex;
      gap: 6px;
      flex-wrap: wrap;
      max-width: 320px;
    }

    .vcAusrAccessPill {
      display: inline-flex;
      align-items: center;
      min-height: 24px;
      padding: 0 8px;
      border-radius: 999px;
      background: #f1f5fb;
      color: #495057;
      font-size: 11px;
      font-weight: 600;
    }

    .vcAusrEmpty {
      padding: 32px 0 12px;
      color: #6c757d;
      font-size: 14px;
      text-align: center;
    }

    @media (max-width: 1400px) {
      .vcAusrStats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 991px) {
      .vcAusrHero,
      .vcAusrTableCard,
      .vcAusrCard {
        padding: 18px;
      }
    }

    @media (max-width: 767px) {
      .vcAusrStats {
        grid-template-columns: 1fr;
      }

      .vcAusrActions .btn {
        width: 100%;
      }
    }
  </style>
</head>

<body>
  <div class="container-scroller vcAusrPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>
    <?php require_once '../../vc-includes/vc-dshBc.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcAusrWrap">
            <?php if (is_array($vcAusrFlash) && !empty($vcAusrFlash['message'])): ?>
            <div class="vcAusrAlert vcAusrAlert--<?php echo htmlspecialchars((string) ($vcAusrFlash['type'] ?? 'success'), ENT_QUOTES, 'UTF-8'); ?>">
              <?php echo htmlspecialchars((string) $vcAusrFlash['message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <section class="vcAusrHero">
              <div>
                <h1 class="vcAusrTitle">User Manager</h1>
                <p class="vcAusrCopy">Review all authenticated users, inspect last login activity, and manage who can access each admin module.</p>
              </div>
              <div class="vcAusrActions">
                <a class="btn btn-primary" href="<?php echo htmlspecialchars(vc_admin_route_url('usr/cusr'), ENT_QUOTES, 'UTF-8'); ?>">
                  <i class="mdi mdi-account-plus-outline"></i> Create User
                </a>
              </div>
            </section>

            <section class="vcAusrStats">
              <article class="vcAusrCard">
                <span class="vcAusrStatLabel">Total users</span>
                <strong class="vcAusrStatValue"><?php echo count($vcAusrRows); ?></strong>
              </article>
              <article class="vcAusrCard">
                <span class="vcAusrStatLabel">Developers</span>
                <strong class="vcAusrStatValue"><?php echo (int) ($vcAusrCounts['developer'] ?? 0); ?></strong>
              </article>
              <article class="vcAusrCard">
                <span class="vcAusrStatLabel">Admins</span>
                <strong class="vcAusrStatValue"><?php echo (int) ($vcAusrCounts['admin'] ?? 0); ?></strong>
              </article>
              <article class="vcAusrCard">
                <span class="vcAusrStatLabel">Users</span>
                <strong class="vcAusrStatValue"><?php echo (int) ($vcAusrCounts['user'] ?? 0); ?></strong>
              </article>
            </section>

            <section class="vcAusrTableCard">
              <div class="vcAusrTableHead">
                <div>
                  <h2 class="vcAusrTableTitle">All Users</h2>
                  <p class="vcAusrTableText">Developer accounts remain system-protected. Admin and User accounts can be updated from the action column.</p>
                </div>
              </div>

              <div class="table-responsive">
                <table class="vcAusrTable">
                  <thead>
                    <tr>
                      <th>User</th>
                      <th>Type</th>
                      <th>Contact</th>
                      <th>Location</th>
                      <th>Access Given</th>
                      <th>Last Login</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (count($vcAusrRows) < 1): ?>
                    <tr>
                      <td colspan="7">
                        <div class="vcAusrEmpty">No users found yet.</div>
                      </td>
                    </tr>
                    <?php endif; ?>

                    <?php foreach ($vcAusrRows as $vcAusrRow): ?>
                      <?php
                        $vcAusrType = (string) ($vcAusrRow['user_type'] ?? 'user');
                        $vcAusrLabels = vc_admin_user_access_labels((array) ($vcAusrRow['permissions'] ?? array()));
                        $vcAusrCanEdit = $vcAusrType !== 'developer';
                      ?>
                    <tr>
                      <td>
                        <div class="vcAusrUserCell">
                          <img class="vcAusrAvatar" src="<?php echo htmlspecialchars(vc_admin_profile_image_url((string) ($vcAusrRow['profile_image_path'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" alt="Profile image">
                          <div>
                            <span class="vcAusrMain"><?php echo htmlspecialchars((string) $vcAusrRow['full_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="vcAusrSub"><?php echo htmlspecialchars((string) $vcAusrRow['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                          </div>
                        </div>
                      </td>
                      <td>
                        <span class="vcAusrTypeBadge vcAusrTypeBadge--<?php echo htmlspecialchars($vcAusrType, ENT_QUOTES, 'UTF-8'); ?>">
                          <?php echo htmlspecialchars(vc_admin_user_type_label($vcAusrType), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                      </td>
                      <td>
                        <span class="vcAusrMain"><?php echo htmlspecialchars((string) ($vcAusrRow['contact_number'] ?: '--'), ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="vcAusrSub"><?php echo htmlspecialchars((string) $vcAusrRow['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                      </td>
                      <td>
                        <span class="vcAusrMain"><?php echo htmlspecialchars(trim((string) $vcAusrRow['city'] . ', ' . (string) $vcAusrRow['state']), ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="vcAusrSub"><?php echo htmlspecialchars((string) $vcAusrRow['country'], ENT_QUOTES, 'UTF-8'); ?></span>
                      </td>
                      <td>
                        <div class="vcAusrAccessList">
                          <?php if ($vcAusrType === 'developer'): ?>
                          <span class="vcAusrAccessPill">All Modules</span>
                          <?php else: ?>
                            <?php foreach ($vcAusrLabels as $vcAusrLabel): ?>
                          <span class="vcAusrAccessPill"><?php echo htmlspecialchars((string) $vcAusrLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endforeach; ?>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td>
                        <span class="vcAusrMain"><?php echo htmlspecialchars(vc_admin_last_login_display($vcAusrRow['last_login_at'] ?? null), ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="vcAusrSub"><?php echo htmlspecialchars((string) (($vcAusrRow['last_login_ip'] ?? '') !== '' ? $vcAusrRow['last_login_ip'] : 'No IP recorded'), ENT_QUOTES, 'UTF-8'); ?></span>
                      </td>
                      <td>
                        <?php if ($vcAusrCanEdit): ?>
                        <a class="btn btn-sm btn-info" href="<?php echo htmlspecialchars(vc_admin_route_url('usr/cusr') . '?id=' . (int) $vcAusrRow['id'], ENT_QUOTES, 'UTF-8'); ?>">Edit</a>
                        <?php else: ?>
                        <span class="vcAusrSub">System account</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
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
