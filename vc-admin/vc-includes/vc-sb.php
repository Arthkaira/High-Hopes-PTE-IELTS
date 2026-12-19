<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once __DIR__ . '/../vc-secure/vc-auth.php';

$vcSbUser = vc_admin_current_user();
$vcSbCurrentRoute = vc_admin_current_route_path();
$vcSbSidebar = vc_admin_sidebar_definition();

$vcSbIsActiveRoute = static function (string $url) use ($vcSbCurrentRoute): bool {
    $route = vc_admin_normalize_route_path($url);
    return $route !== '' && ($vcSbCurrentRoute === $route || strpos($vcSbCurrentRoute, $route . '/') === 0);
};

$vcSbCanShow = static function (array $item) use ($vcSbUser): bool {
    if (!empty($item['developer_only'])) {
        return vc_admin_user_is_developer($vcSbUser);
    }

    $permission = (string) ($item['permission'] ?? '');
    return $permission === '' || vc_admin_user_can($permission, $vcSbUser);
};
?>
      <nav class="sidebar sidebar-offcanvas" id="sidebar">
        <ul class="nav">
          <?php foreach ($vcSbSidebar as $vcSbSection): ?>
            <?php if (($vcSbSection['kind'] ?? '') === 'divider'): ?>
          <hr>
              <?php continue; ?>
            <?php endif; ?>

            <?php if (($vcSbSection['kind'] ?? '') === 'heading'): ?>
          <span style="color: #666666; font-weight: 600; letter-spacing: 1px; font-size: 12px;">
            <?php echo htmlspecialchars((string) $vcSbSection['label'], ENT_QUOTES, 'UTF-8'); ?>
          </span>
              <?php continue; ?>
            <?php endif; ?>

            <?php foreach ((array) ($vcSbSection['items'] ?? array()) as $vcSbItem): ?>
              <?php if (($vcSbItem['type'] ?? '') === 'link'): ?>
                <?php if (!$vcSbCanShow($vcSbItem)): ?>
                  <?php continue; ?>
                <?php endif; ?>
          <li class="nav-item">
            <a class="nav-link<?php echo $vcSbIsActiveRoute((string) $vcSbItem['url']) ? ' active' : ''; ?>" href="<?php echo htmlspecialchars((string) $vcSbItem['url'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="<?php echo htmlspecialchars((string) $vcSbItem['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
              <span class="menu-title"><?php echo htmlspecialchars((string) $vcSbItem['label'], ENT_QUOTES, 'UTF-8'); ?></span>
              <?php if (!empty($vcSbItem['badge']) && is_array($vcSbItem['badge'])): ?>
              <div class="<?php echo htmlspecialchars((string) ($vcSbItem['badge']['class'] ?? 'badge badge-light'), ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars((string) ($vcSbItem['badge']['label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
              </div>
              <?php endif; ?>
            </a>
          </li>
                <?php continue; ?>
              <?php endif; ?>

              <?php if (($vcSbItem['type'] ?? '') !== 'group'): ?>
                <?php continue; ?>
              <?php endif; ?>

              <?php $vcSbVisibleChildren = array(); ?>
              <?php foreach ((array) ($vcSbItem['children'] ?? array()) as $vcSbChild): ?>
                <?php if ($vcSbCanShow($vcSbChild) || !empty($vcSbItem['developer_only'])): ?>
                  <?php if (!empty($vcSbItem['developer_only']) && !vc_admin_user_is_developer($vcSbUser)): ?>
                    <?php continue; ?>
                  <?php endif; ?>
                  <?php $vcSbVisibleChildren[] = $vcSbChild; ?>
                <?php endif; ?>
              <?php endforeach; ?>

              <?php if (count($vcSbVisibleChildren) < 1): ?>
                <?php continue; ?>
              <?php endif; ?>

              <?php $vcSbIsOpen = false; ?>
              <?php foreach ($vcSbVisibleChildren as $vcSbChild): ?>
                <?php if ($vcSbIsActiveRoute((string) $vcSbChild['url'])): ?>
                  <?php $vcSbIsOpen = true; ?>
                <?php endif; ?>
              <?php endforeach; ?>

          <li class="nav-item">
            <a class="nav-link<?php echo $vcSbIsOpen ? '' : ' collapsed'; ?>" data-toggle="collapse" href="#<?php echo htmlspecialchars((string) $vcSbItem['id'], ENT_QUOTES, 'UTF-8'); ?>" aria-expanded="<?php echo $vcSbIsOpen ? 'true' : 'false'; ?>" aria-controls="<?php echo htmlspecialchars((string) $vcSbItem['id'], ENT_QUOTES, 'UTF-8'); ?>">
              <i class="<?php echo htmlspecialchars((string) $vcSbItem['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
              <span class="menu-title"><?php echo htmlspecialchars((string) $vcSbItem['label'], ENT_QUOTES, 'UTF-8'); ?></span>
              <i class="menu-arrow"></i>
            </a>
            <div class="collapse<?php echo $vcSbIsOpen ? ' show' : ''; ?>" id="<?php echo htmlspecialchars((string) $vcSbItem['id'], ENT_QUOTES, 'UTF-8'); ?>">
              <ul class="nav flex-column sub-menu">
                <?php foreach ($vcSbVisibleChildren as $vcSbChild): ?>
                <li class="nav-item">
                  <a class="nav-link<?php echo $vcSbIsActiveRoute((string) $vcSbChild['url']) ? ' active' : ''; ?>" href="<?php echo htmlspecialchars((string) $vcSbChild['url'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars((string) $vcSbChild['label'], ENT_QUOTES, 'UTF-8'); ?>
                  </a>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </li>
            <?php endforeach; ?>
          <?php endforeach; ?>

          <li class="nav-item mt-3">
            <a class="btn btn-danger btn-rounded btn-block" href="<?php echo htmlspecialchars(vc_admin_logout_url(), ENT_QUOTES, 'UTF-8'); ?>">SIGN OUT</a>
          </li>
        </ul>
      </nav>
