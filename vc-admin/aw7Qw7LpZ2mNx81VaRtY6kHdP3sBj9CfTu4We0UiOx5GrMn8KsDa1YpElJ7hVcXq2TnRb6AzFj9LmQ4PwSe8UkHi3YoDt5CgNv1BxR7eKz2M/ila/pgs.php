<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

// Skip automatic auth guard redirect to safely manage AJAX and iframe preview sub-actions
if (!defined('VC_ADMIN_SKIP_AUTO_GUARD')) {
    define('VC_ADMIN_SKIP_AUTO_GUARD', true);
}

$adminRoot = realpath(dirname(__DIR__, 2));
$projectRoot = realpath(dirname(__DIR__, 3));

if ($adminRoot === false || $projectRoot === false) {
    $adminRoot = realpath(__DIR__ . '/../../');
    $projectRoot = realpath(__DIR__ . '/../../../');
}

$sessionBootstrap = $projectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($sessionBootstrap)) {
    require_once $sessionBootstrap;
}

$configBootstrap = $projectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';
if (is_file($configBootstrap)) {
    require_once $configBootstrap;
}

require_once $adminRoot . '/vc-secure/vc-auth.php';
require_once __DIR__ . '/ila-core.php';

$currentUser = function_exists('vc_admin_current_user') ? vc_admin_current_user() : null;
$isDeveloper = function_exists('vc_admin_user_is_developer') ? vc_admin_user_is_developer($currentUser) : false;
$csrfToken = function_exists('vc_admin_csrf_token') ? vc_admin_csrf_token() : '';

// Helper to fetch ONLY locked mapped pages from DB
function ila_fetch_locked_pages(string $projectRoot): array
{
    $bodyDir = $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'pgs';
    $pages = array();

    if (function_exists('vc_db') && function_exists('vc_db_table')) {
        try {
            $table = vc_db_table('mp');
            $stmt = vc_db()->query("SELECT `id`, `page_name`, `seo`, `schema`, `body`, `status` FROM `{$table}` WHERE `status` = 'locked' ORDER BY `page_name` ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $pageName = trim((string) ($row['page_name'] ?? ''));
                $bodyFile = trim((string) ($row['body'] ?? ''));
                if ($pageName === '' || $bodyFile === '') {
                    continue;
                }

                $bodyAbs = $bodyDir . DIRECTORY_SEPARATOR . $bodyFile;
                $exists = is_file($bodyAbs);
                $rootFile = ila_detect_root_url($projectRoot, $bodyFile, $pageName);
                $slug = preg_replace('/\.php$/i', '', $bodyFile);

                $pages[] = array(
                    'id'          => (int) ($row['id'] ?? 0),
                    'name'        => $pageName,
                    'slug'        => $slug,
                    'body_file'   => $bodyFile,
                    'seo'         => (string) ($row['seo'] ?? ''),
                    'schema'      => (string) ($row['schema'] ?? ''),
                    'status'      => 'locked',
                    'root_file'   => $rootFile,
                    'live_url'    => $rootFile ? '/' . $rootFile : '/' . ltrim($pageName, '/'),
                    'file_exists' => $exists,
                    'file_size'   => $exists ? filesize($bodyAbs) : 0,
                    'modified_at' => $exists ? date('d M Y, h:i A', (int) filemtime($bodyAbs)) : null,
                );
            }
        } catch (Throwable $e) {
            // DB fallback
        }
    }

    return $pages;
}

function ila_detect_root_url(string $projectRoot, string $bodyFile, string $pageName): string
{
    static $rootMap = null;
    if ($rootMap === null) {
        $rootMap = array();
        $files = scandir($projectRoot);
        if ($files !== false) {
            foreach ($files as $file) {
                if (str_ends_with(strtolower($file), '.php')) {
                    $abs = $projectRoot . DIRECTORY_SEPARATOR . $file;
                    $content = @file_get_contents($abs);
                    if ($content !== false && preg_match('/vc-includes[\/\\\\]pgs[\/\\\\]([a-zA-Z0-9_\-\.]+)/i', $content, $m)) {
                        $rootMap[trim($m[1])] = $file;
                    }
                }
            }
        }
    }

    if (isset($rootMap[$bodyFile])) {
        return $rootMap[$bodyFile];
    }

    $base = strtolower(preg_replace('/(-pg)?\.php$/i', '', $bodyFile));
    if (is_file($projectRoot . DIRECTORY_SEPARATOR . $base . '.php')) {
        return $base . '.php';
    }

    return '';
}

// -------------------------------------------------------------
// Direct Action Router (preview, load, save, media, upload)
// -------------------------------------------------------------
$action = trim((string) ($_GET['action'] ?? ''));

if ($action !== '') {
    // 1. Preview Render Action (Outputs HTML page for the iframe)
    if ($action === 'preview_page') {
        $fileParam = trim((string) ($_GET['file'] ?? ''));
        $cleanSlug = basename(preg_replace('/\.php$/i', '', $fileParam));
        $bodyFile = $cleanSlug . '.php';

        $paths = ila_resolve_paths();
        $bodyAbs = $paths['body_dir'] . DIRECTORY_SEPARATOR . $bodyFile;

        if (!is_file($bodyAbs)) {
            http_response_code(404);
            echo '<div style="font-family:sans-serif; padding:40px; text-align:center; color:#64748b;"><h2>Page Body File Not Found</h2><p>' . htmlspecialchars($bodyFile) . '</p></div>';
            exit;
        }
        ?>
        <!DOCTYPE html>
        <html lang="en-au">
        <head>
          <meta charset="utf-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>Visual Preview</title>
          <?php
          $hLnk = $paths['project_root'] . '/vc-includes/vc-hLnk.php';
          if (is_file($hLnk)) {
              require_once $hLnk;
          }
          ?>
          <style>
            /* Visual Builder Hover & Active Highlights */
            .ila-hover-target {
              outline: 2px dashed #0d6efd !important;
              outline-offset: -2px !important;
              cursor: pointer !important;
            }
            .ila-active-target {
              outline: 2px solid #0d6efd !important;
              outline-offset: -2px !important;
              box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.35) !important;
            }
            .ila-element-tag {
              position: absolute;
              background: #0d6efd;
              color: #ffffff;
              font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
              font-size: 10px;
              font-weight: 700;
              text-transform: uppercase;
              padding: 2px 6px;
              border-radius: 4px 4px 0 0;
              z-index: 9999999;
              pointer-events: none;
              line-height: 1.3;
              box-shadow: 0 2px 6px rgba(0,0,0,0.25);
            }
          </style>
        </head>
        <body style="background:#ffffff; min-height:100vh;">
          <div id="ila-render-canvas" style="position:relative; width:100%;">
            <?php
            try {
                include $bodyAbs;
            } catch (Throwable $e) {
                echo '<div class="alert alert-warning m-4">Preview notice: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
            ?>
          </div>
          <?php
          $fLnk = $paths['project_root'] . '/vc-includes/vc-fLnk.php';
          if (is_file($fLnk)) {
              require_once $fLnk;
          }
          ?>
          <script>
            (function() {
              let selectedEl = null;
              let hoveredEl = null;
              let tagBadge = null;

              function setBadge(tag, target) {
                removeBadge();
                tagBadge = document.createElement('div');
                tagBadge.className = 'ila-element-tag';
                tagBadge.textContent = tag;
                document.body.appendChild(tagBadge);
                positionBadge(target);
              }

              function positionBadge(target) {
                if (!tagBadge || !target) return;
                const rect = target.getBoundingClientRect();
                const scrollY = window.scrollY || window.pageYOffset;
                const scrollX = window.scrollX || window.pageXOffset;
                tagBadge.style.top = Math.max(0, rect.top + scrollY - 20) + 'px';
                tagBadge.style.left = Math.max(0, rect.left + scrollX) + 'px';
              }

              function removeBadge() {
                if (tagBadge && tagBadge.parentNode) {
                  tagBadge.parentNode.removeChild(tagBadge);
                  tagBadge = null;
                }
              }

              function extractElementData(el) {
                if (!el || el === document.body) return null;
                const computed = window.getComputedStyle(el);
                const cleanClasses = Array.from(el.classList)
                  .filter(c => c !== 'ila-hover-target' && c !== 'ila-active-target')
                  .join(' ');

                const clone = el.cloneNode(true);
                clone.querySelectorAll('.ila-element-tag').forEach(b => b.remove());
                clone.classList.remove('ila-hover-target', 'ila-active-target');

                return {
                  tag: el.tagName.toLowerCase(),
                  id: el.id || '',
                  className: cleanClasses,
                  src: el.getAttribute('src') || '',
                  alt: el.getAttribute('alt') || '',
                  title: el.getAttribute('title') || '',
                  href: el.getAttribute('href') || '',
                  innerHTML: clone.innerHTML || '',
                  textContent: el.textContent ? el.textContent.trim().slice(0, 100) : '',
                  styles: {
                    color: computed.color,
                    backgroundColor: computed.backgroundColor,
                    borderRadius: computed.borderRadius,
                    objectFit: computed.objectFit
                  }
                };
              }

              window.addEventListener('scroll', function() {
                if (selectedEl) positionBadge(selectedEl);
              }, { passive: true });

              window.addEventListener('resize', function() {
                if (selectedEl) positionBadge(selectedEl);
              }, { passive: true });

              document.addEventListener('mouseover', function(e) {
                const target = e.target.closest('#ila-render-canvas *');
                if (!target || target === document.body) return;
                if (target === selectedEl) return;
                if (hoveredEl && hoveredEl !== selectedEl) hoveredEl.classList.remove('ila-hover-target');
                hoveredEl = target;
                hoveredEl.classList.add('ila-hover-target');
              });

              document.addEventListener('mouseout', function(e) {
                if (hoveredEl && hoveredEl !== selectedEl) {
                  hoveredEl.classList.remove('ila-hover-target');
                  hoveredEl = null;
                }
              });

              document.addEventListener('click', function(e) {
                const target = e.target.closest('#ila-render-canvas *');
                if (!target || target === document.body) return;

                e.preventDefault();
                e.stopPropagation();

                if (selectedEl) {
                  selectedEl.classList.remove('ila-active-target');
                }
                if (hoveredEl) hoveredEl.classList.remove('ila-hover-target');

                selectedEl = target;
                selectedEl.classList.add('ila-active-target');
                setBadge(selectedEl.tagName.toLowerCase(), selectedEl);

                window.parent.postMessage({
                  type: 'ILA_SELECT_ELEMENT',
                  payload: extractElementData(selectedEl)
                }, '*');
              }, true);

              window.addEventListener('message', function(e) {
                if (!e.data || !e.data.type) return;

                if (e.data.type === 'ILA_UPDATE_ATTRS' && selectedEl && e.data.payload) {
                  const attrs = e.data.payload;
                  if (attrs.src !== undefined) selectedEl.setAttribute('src', attrs.src);
                  if (attrs.alt !== undefined) selectedEl.setAttribute('alt', attrs.alt);
                  if (attrs.title !== undefined) selectedEl.setAttribute('title', attrs.title);
                  
                  // Only set href if user provided a non-empty link, otherwise completely remove href attribute!
                  if (attrs.href !== undefined) {
                    const cleanHref = (attrs.href || '').trim();
                    if (cleanHref !== '') {
                      selectedEl.setAttribute('href', cleanHref);
                    } else {
                      selectedEl.removeAttribute('href');
                    }
                  }

                  if (attrs.className !== undefined) {
                    const baseClass = attrs.className.trim();
                    selectedEl.className = (baseClass ? baseClass + ' ' : '') + 'ila-active-target';
                  }
                  if (attrs.innerHTML !== undefined) selectedEl.innerHTML = attrs.innerHTML;
                  if (attrs.styles) Object.assign(selectedEl.style, attrs.styles);

                  if (tagBadge) positionBadge(selectedEl);
                  notifyParentHtml();
                }
              });

              function notifyParentHtml() {
                const canvas = document.getElementById('ila-render-canvas');
                if (!canvas) return;
                const clone = canvas.cloneNode(true);
                clone.querySelectorAll('.ila-element-tag').forEach(b => b.remove());
                clone.querySelectorAll('.ila-hover-target, .ila-active-target').forEach(h => {
                  h.classList.remove('ila-hover-target', 'ila-active-target');
                });

                window.parent.postMessage({
                  type: 'ILA_HTML_CHANGED',
                  payload: { html: clone.innerHTML }
                }, '*');
              }
            })();
          </script>
        </body>
        </html>
        <?php
        exit;
    }

    // JSON API Endpoints
    header('Content-Type: application/json; charset=utf-8');

    if (!$currentUser) {
        http_response_code(401);
        echo json_encode(array('ok' => false, 'message' => 'Unauthorized: Please log in to admin.'));
        exit;
    }

    try {
        switch ($action) {
            case 'load_page_code':
                $fileParam = trim((string) ($_GET['file'] ?? ''));
                $cleanSlug = basename(preg_replace('/\.php$/i', '', $fileParam));
                $bodyFile = $cleanSlug . '.php';

                $bodyAbs = $projectRoot . '/vc-includes/pgs/' . $bodyFile;
                if (!is_file($bodyAbs)) {
                    throw new RuntimeException('Page body file not found.', 404);
                }
                echo json_encode(array(
                    'ok'   => true,
                    'file' => $bodyFile,
                    'code' => file_get_contents($bodyAbs),
                ));
                exit;

            case 'save_page_code':
                $raw = file_get_contents('php://input');
                $data = json_decode((string) $raw, true) ?: $_POST;
                $fileParam = trim((string) ($data['file'] ?? ''));
                $cleanSlug = basename(preg_replace('/\.php$/i', '', $fileParam));
                $bodyFile = $cleanSlug . '.php';
                $code = (string) ($data['code'] ?? '');

                $bodyAbs = $projectRoot . '/vc-includes/pgs/' . $bodyFile;
                if (!is_file($bodyAbs)) {
                    throw new RuntimeException('Page file not found to save.', 404);
                }

                // Timestamped backup
                $backupDir = __DIR__ . '/backups';
                if (!is_dir($backupDir)) {
                    @mkdir($backupDir, 0755, true);
                }
                @file_put_contents($backupDir . '/' . $cleanSlug . '_' . date('Ymd_His') . '.bak.php', file_get_contents($bodyAbs));

                file_put_contents($bodyAbs, $code);

                echo json_encode(array('ok' => true, 'message' => 'Page content saved successfully!'));
                exit;

            case 'browse_media':
                $folder = trim((string) ($_GET['folder'] ?? ''));
                $media = ila_browse_media($folder);
                echo json_encode(array('ok' => true, 'data' => $media));
                exit;

            case 'upload_image':
                if (empty($_FILES['image'])) {
                    throw new RuntimeException('No image file was uploaded.', 400);
                }
                $uploaded = ila_upload_media_file($_FILES['image'], '');
                echo json_encode(array('ok' => true, 'data' => $uploaded));
                exit;

            default:
                throw new RuntimeException('Unknown action requested.', 404);
        }
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(array('ok' => false, 'message' => $e->getMessage()));
        exit;
    }
}

// Fetch locked pages for initial cards grid
$lockedPages = ila_fetch_locked_pages($projectRoot);
$totalLocked = count($lockedPages);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>In-Line Pages | Arthkaira Admin</title>
  <?php require_once $adminRoot . '/vc-includes/vc-hLnk.php'; ?>
  <style>
    /* Admin Theme Palette */
    .content-wrapper {
      background: linear-gradient(180deg, #f5f7fb 0%, #eef3f9 100%) !important;
    }

    .ila-main-wrap {
      display: flex;
      flex-direction: column;
      gap: 18px;
    }

    .ila-head-row {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .ila-title {
      margin: 0;
      color: #0f172a;
      font-size: 24px;
      font-weight: 700;
      line-height: 1.15;
    }

    .ila-desc {
      margin: 8px 0 0;
      max-width: 82ch;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    /* Search & Filter Panel */
    .ila-search-panel {
      border: 1px solid #dde5f0;
      border-radius: 18px;
      background: #ffffff;
      box-shadow: 0 16px 36px rgba(15, 23, 42, 0.05);
      padding: 16px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .ila-search-wrap {
      position: relative;
      width: min(100%, 340px);
    }

    .ila-search-wrap i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      font-size: 16px;
    }

    .ila-search-input {
      width: 100%;
      height: 42px;
      border-radius: 12px;
      border: 1px solid #d9e2ee;
      background: #f8fbff;
      padding: 0 14px 0 38px;
      color: #0f172a;
      font-size: 13px;
      outline: none;
      transition: 0.18s ease;
    }

    .ila-search-input:focus {
      border-color: rgba(8, 63, 136, 0.35);
      background: #ffffff;
      box-shadow: 0 0 0 4px rgba(8, 63, 136, 0.08);
    }

    /* Locked Pages Cards Grid */
    .ila-cards-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
      gap: 16px;
    }

    .ila-card {
      border: 1px solid #d9e2ee;
      border-radius: 18px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
      padding: 18px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 14px;
      box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
      transition: 0.2s ease;
      position: relative;
      overflow: hidden;
      cursor: pointer;
    }

    .ila-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(90deg, #0d6efd, #38bdf8);
      opacity: 0;
      transition: 0.2s ease;
    }

    .ila-card:hover {
      border-color: rgba(13, 110, 253, 0.35);
      transform: translateY(-2px);
      box-shadow: 0 16px 36px rgba(8, 63, 136, 0.09);
    }

    .ila-card:hover::before {
      opacity: 1;
    }

    .ila-card-name {
      margin: 0;
      color: #0f172a;
      font-size: 16px;
      font-weight: 700;
      line-height: 1.35;
    }

    .ila-card-body-info {
      display: flex;
      flex-direction: column;
      gap: 6px;
      font-size: 12px;
      color: #64748b;
    }

    .ila-card-row {
      display: flex;
      align-items: center;
      gap: 6px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .ila-card-row i {
      font-size: 15px;
      color: #94a3b8;
    }

    .ila-card-file {
      font-weight: 600;
      color: #083f88;
    }

    .ila-card-actions {
      display: flex;
      align-items: center;
      gap: 8px;
      padding-top: 12px;
      border-top: 1px solid #edf2f7;
    }

    .ila-btn-edit {
      flex: 1;
      height: 38px;
      border-radius: 10px;
      background: #0d6efd;
      color: #ffffff;
      border: none;
      font-size: 13px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      cursor: pointer;
      transition: 0.18s ease;
      box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
    }

    .ila-btn-edit:hover {
      background: #0b5ed7;
      box-shadow: 0 6px 16px rgba(13, 110, 253, 0.28);
    }

    .ila-btn-live {
      width: 38px;
      height: 38px;
      border-radius: 10px;
      background: #f8fbff;
      border: 1px solid #d9e2ee;
      color: #64748b;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
      text-decoration: none;
      transition: 0.18s ease;
    }

    .ila-btn-live:hover {
      background: #e2e8f0;
      color: #0f172a;
    }

    /* ========================================================= */
    /* Visual Page Builder: FULL SCREEN ELEMENTOR STYLE           */
    /* ========================================================= */
    .ila-builder-box {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      width: 100vw;
      height: 100vh;
      z-index: 999999;
      background: #0f172a;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    .ila-builder-box.hidden {
      display: none !important;
    }

    .ila-main-wrap.hidden {
      display: none !important;
    }

    /* Top Navigation Toolbar */
    .ila-builder-nav {
      height: 56px;
      min-height: 56px;
      background: #0b1120;
      border-bottom: 1px solid #1e293b;
      padding: 0 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      z-index: 10;
    }

    .ila-btn-back {
      height: 36px;
      padding: 0 14px;
      border-radius: 8px;
      background: #1e293b;
      color: #cbd5e1;
      border: 1px solid #334155;
      font-size: 12.5px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      transition: 0.18s ease;
    }

    .ila-btn-back:hover {
      background: #334155;
      color: #ffffff;
    }

    .ila-btn-save-builder {
      height: 36px;
      padding: 0 18px;
      border-radius: 8px;
      background: #0d6efd;
      color: #ffffff;
      border: none;
      font-size: 13px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
      transition: 0.18s ease;
    }

    .ila-btn-save-builder:hover {
      background: #0b5ed7;
      box-shadow: 0 6px 16px rgba(13, 110, 253, 0.4);
    }

    /* Main Split Layout: 100% full screen height minus topbar */
    .ila-builder-split {
      display: flex;
      flex: 1;
      height: calc(100vh - 56px);
      overflow: hidden;
    }

    /* Left Sidebar Inspector */
    .ila-left-inspector {
      width: 380px;
      min-width: 340px;
      max-width: 420px;
      background: #0f172a;
      border-right: 1px solid #1e293b;
      display: flex;
      flex-direction: column;
      overflow-y: auto;
      z-index: 5;
    }

    .ila-left-tabs {
      display: flex;
      background: #0b1120;
      border-bottom: 1px solid #1e293b;
    }

    .ila-tab-btn {
      flex: 1;
      height: 44px;
      background: none;
      border: none;
      border-bottom: 2px solid transparent;
      color: #94a3b8;
      font-size: 12.5px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      cursor: pointer;
      transition: 0.18s ease;
    }

    .ila-tab-btn:hover {
      color: #f1f5f9;
      background: rgba(255,255,255,0.02);
    }

    .ila-tab-btn.active {
      color: #38bdf8;
      border-bottom-color: #38bdf8;
      background: rgba(56, 189, 248, 0.05);
    }

    .ila-left-content {
      padding: 16px;
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 16px;
      overflow-y: auto;
    }

    .ila-prop-box {
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 12px;
      padding: 14px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .ila-prop-title {
      font-size: 12px;
      font-weight: 700;
      color: #f8fafc;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .ila-field-group {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .ila-label {
      font-size: 11.5px;
      font-weight: 600;
      color: #94a3b8;
    }

    .ila-dark-input {
      width: 100%;
      border-radius: 8px;
      border: 1px solid #334155;
      background: #0f172a;
      color: #f8fafc;
      padding: 8px 12px;
      font-size: 12.5px;
      outline: none;
      transition: 0.18s ease;
    }

    .ila-dark-input:focus {
      border-color: #38bdf8;
      box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
    }

    .ila-visual-editor-box {
      width: 100%;
      min-height: 140px;
      max-height: 280px;
      overflow-y: auto;
      border-radius: 8px;
      border: 1px solid #334155;
      background: #0f172a;
      color: #f8fafc;
      padding: 10px 12px;
      font-size: 13px;
      line-height: 1.6;
      outline: none;
      transition: 0.18s ease;
      white-space: pre-wrap;
      word-break: break-word;
    }

    .ila-visual-editor-box:focus {
      border-color: #38bdf8;
      box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
    }

    .ila-visual-editor-box[contenteditable]:empty:before {
      content: attr(data-placeholder);
      color: #64748b;
      pointer-events: none;
      display: block;
    }

    .ila-visual-editor-box b,
    .ila-visual-editor-box strong {
      font-weight: 700;
      color: #ffffff;
      background: rgba(56, 189, 248, 0.15);
      padding: 0 2px;
      border-radius: 3px;
    }

    .ila-visual-editor-box i,
    .ila-visual-editor-box em {
      font-style: italic;
      color: #cbd5e1;
    }

    .ila-visual-editor-box u {
      text-decoration: underline;
    }

    .ila-visual-editor-box a {
      color: #38bdf8;
      text-decoration: underline;
    }

    .ila-visual-editor-box p {
      margin: 0 0 8px;
    }

    .ila-visual-editor-box p:last-child {
      margin-bottom: 0;
    }

    .ila-visual-editor-box h1,
    .ila-visual-editor-box h2,
    .ila-visual-editor-box h3,
    .ila-visual-editor-box h4 {
      margin: 0 0 8px;
      color: #f8fafc;
      font-weight: 700;
    }

    .ila-visual-editor-box ul,
    .ila-visual-editor-box ol {
      margin: 0 0 8px;
      padding-left: 22px;
    }

    .ila-visual-editor-box blockquote {
      border-left: 3px solid #38bdf8;
      padding-left: 10px;
      margin: 0 0 8px;
      color: #94a3b8;
      font-style: italic;
    }

    .ila-visual-editor-box hr {
      border: 0;
      border-top: 1px solid #334155;
      margin: 12px 0;
    }

    .ila-visual-editor-box img {
      max-width: 100%;
      height: auto;
      border-radius: 4px;
      margin: 4px 0;
    }

    .ila-img-thumb-box {
      width: 100%;
      height: 140px;
      border-radius: 8px;
      border: 1px dashed #334155;
      background: #0b1120;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      position: relative;
    }

    .ila-img-thumb-box img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
    }

    .ila-img-btn-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }

    .ila-btn-img-action {
      height: 34px;
      border-radius: 8px;
      background: #334155;
      border: 1px solid #475569;
      color: #f1f5f9;
      font-size: 12px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
      cursor: pointer;
      transition: 0.18s ease;
    }

    .ila-btn-img-action:hover {
      background: #475569;
      color: #ffffff;
    }

    /* Content Studio Formatting Toolbar (B, I, P, H2, H3, UL, OL, Quote, Link, Image, HR, Clear) */
    .ila-format-toolbar {
      display: flex;
      flex-wrap: wrap;
      gap: 4px;
      background: #0b1120;
      border: 1px solid #334155;
      border-radius: 8px;
      padding: 6px;
    }

    .ila-fmt-btn {
      height: 28px;
      padding: 0 9px;
      border-radius: 6px;
      background: #1e293b;
      border: 1px solid #334155;
      color: #f1f5f9;
      font-size: 11.5px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: 0.15s ease;
      user-select: none;
    }

    .ila-fmt-btn:hover {
      background: #334155;
      border-color: #38bdf8;
      color: #38bdf8;
    }

    .ila-fmt-btn:active {
      transform: scale(0.95);
    }

    /* Right Preview Canvas: Full remaining screen width & height */
    .ila-right-canvas {
      flex: 1;
      background: #020617;
      display: flex;
      flex-direction: column;
      position: relative;
      overflow: hidden;
    }

    .ila-canvas-top-tools {
      height: 44px;
      min-height: 44px;
      background: #0b1120;
      border-bottom: 1px solid #1e293b;
      padding: 0 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .ila-device-switch {
      display: flex;
      background: #0f172a;
      border-radius: 6px;
      padding: 2px;
      border: 1px solid #1e293b;
    }

    .ila-device-btn {
      width: 32px;
      height: 28px;
      background: none;
      border: none;
      border-radius: 4px;
      color: #94a3b8;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
      cursor: pointer;
      transition: 0.18s ease;
    }

    .ila-device-btn.active {
      background: #1e293b;
      color: #38bdf8;
    }

    .ila-canvas-frame-holder {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0;
      overflow: auto;
      background: #020617;
    }

    .ila-preview-iframe {
      width: 100%;
      height: 100%;
      border: none;
      background: #ffffff;
      box-shadow: 0 16px 40px rgba(0,0,0,0.5);
      transition: width 0.3s ease;
    }

    .ila-preview-iframe[data-device="tablet"] {
      width: 768px;
      border-radius: 8px;
      margin: 12px auto;
      height: calc(100% - 24px);
    }

    .ila-preview-iframe[data-device="mobile"] {
      width: 375px;
      border-radius: 8px;
      margin: 12px auto;
      height: calc(100% - 24px);
    }

    /* Media Gallery Modal */
    .ila-media-modal-backdrop {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0,0,0,0.8);
      backdrop-filter: blur(4px);
      z-index: 99999999;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .ila-media-modal-backdrop.active {
      display: flex;
    }

    .ila-media-modal {
      width: 850px;
      max-width: 95vw;
      height: 600px;
      max-height: 90vh;
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 14px;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      box-shadow: 0 25px 60px rgba(0,0,0,0.6);
    }

    .ila-media-modal-head {
      padding: 14px 18px;
      background: #0f172a;
      border-bottom: 1px solid #334155;
      display: flex;
      align-items: center;
      justify-content: space-between;
      color: #f8fafc;
      font-weight: 700;
    }

    .ila-media-modal-body {
      flex: 1;
      display: flex;
      overflow: hidden;
    }

    .ila-media-folders-list {
      width: 200px;
      background: #0f172a;
      border-right: 1px solid #334155;
      padding: 12px;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .ila-folder-btn {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 8px 10px;
      border-radius: 6px;
      font-size: 12px;
      color: #94a3b8;
      cursor: pointer;
    }

    .ila-folder-btn:hover {
      background: #334155;
      color: #ffffff;
    }

    .ila-folder-btn.active {
      background: rgba(13, 110, 253, 0.2);
      color: #38bdf8;
      font-weight: 600;
    }

    .ila-media-grid-wrap {
      flex: 1;
      padding: 14px;
      overflow-y: auto;
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
      gap: 12px;
    }

    .ila-media-thumb-card {
      height: 110px;
      background: #090d16;
      border: 1px solid #334155;
      border-radius: 6px;
      overflow: hidden;
      cursor: pointer;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .ila-media-thumb-card:hover {
      border-color: #0d6efd;
      transform: translateY(-2px);
    }

    .ila-media-thumb-card img {
      max-width: 100%;
      max-height: 100%;
      object-fit: cover;
    }

    .ila-media-thumb-card span {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: rgba(15, 23, 42, 0.85);
      font-size: 10px;
      padding: 3px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      text-align: center;
      color: #f8fafc;
    }

    /* Toast Notification */
    .ila-toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      background: #0f172a;
      border: 1px solid #334155;
      color: #f8fafc;
      padding: 12px 20px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      box-shadow: 0 10px 30px rgba(0,0,0,0.4);
      z-index: 999999999;
      display: none;
      align-items: center;
      gap: 8px;
    }

    .ila-toast.show {
      display: inline-flex;
      animation: fadeIn 0.2s ease;
    }
  </style>
</head>

<body>
  <div class="container-scroller">
      
    <?php require_once $adminRoot . '/vc-includes/vc-h.php'; ?>
    
    <div class="container-fluid page-body-wrapper">
        
      <?php require_once $adminRoot . '/vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper p-3">

          <div class="ila-main-wrap">

            <!-- ============================================================= -->
            <!-- 1. LOCKED PAGES CARDS VIEW (Default Landing)                  -->
            <!-- ============================================================= -->
            <div id="ilaCardsContainer" class="ila-main-wrap">

              <!-- Header Row -->
              <div class="ila-head-row">
                <div>
                  <h1 class="ila-title">In-Line Pages</h1>
                  <p class="ila-desc">
                    Only locked pages from Page Mapper are listed below. Click on any card or button to edit page content visually in full screen.
                  </p>
                </div>
              </div>

              <!-- Search Bar -->
              <div class="ila-search-panel">
                <div class="ila-search-wrap">
                  <i class="typcn typcn-zoom-outline"></i>
                  <input type="text" class="ila-search-input" id="ilaPageSearchInput" placeholder="Search locked pages..." autocomplete="off">
                </div>
                <div style="font-size:12.5px; color:#64748b;">
                  Showing <strong><?php echo $totalLocked; ?></strong> locked mapped pages
                </div>
              </div>

              <!-- Locked Pages Cards Grid -->
              <div class="ila-cards-grid" id="ilaCardsGrid">
                <?php if ($totalLocked === 0): ?>
                  <div style="grid-column: 1/-1; text-align:center; padding: 40px; background:#fff; border-radius:18px; color:#64748b;">
                    <strong>No locked pages found in Page Mapper.</strong><br>
                    Please lock pages in <a href="../tas/mpr/ampr">Tool &amp; Settings &gt; Page Mapper</a> first.
                  </div>
                <?php else: ?>
                  <?php foreach ($lockedPages as $page): ?>
                    <div class="ila-card" data-slug="<?php echo htmlspecialchars($page['slug'], ENT_QUOTES, 'UTF-8'); ?>" data-name="<?php echo htmlspecialchars(strtolower($page['name']), ENT_QUOTES, 'UTF-8'); ?>" data-file="<?php echo htmlspecialchars(strtolower($page['body_file']), ENT_QUOTES, 'UTF-8'); ?>" data-live="<?php echo htmlspecialchars($page['live_url'], ENT_QUOTES, 'UTF-8'); ?>">
                      <div>
                        <div class="ila-card-head">
                          <h3 class="ila-card-name"><?php echo htmlspecialchars($page['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        </div>
                      </div>
                      <div class="ila-card-actions">
                        <button type="button" class="ila-btn-edit btn-open-builder" data-slug="<?php echo htmlspecialchars($page['slug'], ENT_QUOTES, 'UTF-8'); ?>" data-name="<?php echo htmlspecialchars($page['name'], ENT_QUOTES, 'UTF-8'); ?>" data-live="<?php echo htmlspecialchars($page['live_url'], ENT_QUOTES, 'UTF-8'); ?>">
                          <i class="typcn typcn-edit"></i> Edit In-Line
                        </button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>

            </div>

            <!-- ============================================================= -->
            <!-- 2. FULL SCREEN VISUAL BUILDER: LEFT SIDEBAR + PREVIEW CANVAS   -->
            <!-- ============================================================= -->
            <div class="ila-builder-box hidden" id="ilaBuilderBox">

              <!-- Top Nav Bar -->
              <div class="ila-builder-nav">
                <div style="display:flex; align-items:center; gap:12px;">
                  <button type="button" class="ila-btn-back" id="ilaBackBtn">
                    <i class="typcn typcn-arrow-left"></i> Back to Pages
                  </button>
                  <div style="display:flex; flex-direction:column;">
                    <span id="ilaCurrentTitle" style="font-size:14px; font-weight:700; color:#ffffff;">Editing Page</span>
                  </div>
                </div>
                <div style="display:flex; align-items:center; gap:10px;">
                  <a href="#" target="_blank" class="ila-btn-back" id="ilaBuilderLiveLink" style="text-decoration:none; display:none;">
                    <i class="typcn typcn-export"></i> Live
                  </a>
                  <button type="button" class="ila-btn-save-builder" id="ilaSaveBtn">
                    <i class="typcn typcn-cloud-storage"></i> Save Changes
                  </button>
                </div>
              </div>

              <!-- Main Split View: Left Inspector + Right Frontend Preview -->
              <div class="ila-builder-split">

                <!-- LEFT SIDEBAR: Inspector / Settings -->
                <div class="ila-left-inspector">
                  <div class="ila-left-tabs">
                    <button type="button" class="ila-tab-btn active" data-tab="image">
                      <i class="typcn typcn-image"></i> Image
                    </button>
                    <button type="button" class="ila-tab-btn" data-tab="content">
                      <i class="typcn typcn-pen"></i> Content
                    </button>
                    <?php if ($isDeveloper): ?>
                    <button type="button" class="ila-tab-btn" data-tab="code">
                      <i class="typcn typcn-code"></i> Code
                    </button>
                    <?php endif; ?>
                  </div>

                  <div class="ila-left-content">

                    <!-- TAB 1: IMAGE INSPECTOR -->
                    <div id="tabPaneImage" style="display:flex; flex-direction:column; gap:12px;">
                      <div class="ila-prop-box">
                        <div class="ila-prop-title">
                          <span>Selected Image</span>
                          <span id="ilaImgTagBadge" style="color:#38bdf8;">&lt;img&gt;</span>
                        </div>
                        <div class="ila-img-thumb-box">
                          <img id="ilaImgPreviewThumb" src="" alt="Click an image on right to edit">
                        </div>
                        <div class="ila-img-btn-grid">
                          <label class="ila-btn-img-action" style="cursor:pointer; margin:0;" title="Upload new image from your computer">
                            <i class="typcn typcn-upload"></i> Upload Local
                            <input type="file" id="ilaLocalUploadInput" accept="image/*" style="display:none;">
                          </label>
                          <button type="button" class="ila-btn-img-action" id="ilaBrowseGalleryBtn" title="Select image from media gallery">
                            <i class="typcn typcn-folder"></i> Media Gallery
                          </button>
                        </div>
                        <div class="ila-field-group">
                          <label class="ila-label">Image Source URL (src)</label>
                          <input type="text" class="ila-dark-input" id="ilaImgSrcInput" placeholder="/assets/images/...">
                        </div>
                        <div class="ila-field-group">
                          <label class="ila-label">Alt Text (SEO)</label>
                          <input type="text" class="ila-dark-input" id="ilaImgAltInput" placeholder="Image description...">
                        </div>
                        <div class="ila-field-group">
                          <label class="ila-label">Title Attribute</label>
                          <input type="text" class="ila-dark-input" id="ilaImgTitleInput" placeholder="Hover tooltip...">
                        </div>
                      </div>
                    </div>

                    <!-- TAB 2: CONTENT INSPECTOR -->
                    <div id="tabPaneContent" style="display:none; flex-direction:column; gap:12px;">
                      <div class="ila-prop-box">
                        <div class="ila-prop-title">
                          <span>Text Content</span>
                          <span id="ilaContentTagBadge" style="color:#38bdf8;">None</span>
                        </div>

                        <!-- Formatting Toolbar (Content Studio Style) -->
                        <div class="ila-field-group">
                          <label class="ila-label">Formatting Toolbar</label>
                          <div class="ila-format-toolbar">
                            <button type="button" class="ila-fmt-btn" data-fmt="b" title="Bold (<strong>)"><b>B</b></button>
                            <button type="button" class="ila-fmt-btn" data-fmt="i" title="Italic (<em>)"><i>I</i></button>
                            <button type="button" class="ila-fmt-btn" data-fmt="p" title="Paragraph (<p>)">P</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="h2" title="Heading 2 (<h2>)">H2</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="h3" title="Heading 3 (<h3>)">H3</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="ul" title="Bullet List (<ul>)">UL</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="ol" title="Numbered List (<ol>)">OL</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="quote" title="Blockquote (<blockquote>)">Quote</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="link" title="Insert Link (<a>)">Link</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="image" title="Insert Image (<img>)">Image</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="hr" title="Divider Line (<hr>)">HR</button>
                            <button type="button" class="ila-fmt-btn" data-fmt="clear" title="Clear Formatting (Plain Text)">Clear</button>
                          </div>
                        </div>

                        <div class="ila-field-group">
                          <label class="ila-label">HTML / Text Value (Visual Rich Editor)</label>
                          <div class="ila-visual-editor-box" id="ilaContentTextInput" contenteditable="true" spellcheck="false" data-placeholder="Select text and click toolbar buttons above..."></div>
                        </div>
                        
                        <!-- Link URL (Only shows when element is a link or Link is clicked) -->
                        <div class="ila-field-group" id="ilaLinkFieldGroup" style="display:none;">
                          <label class="ila-label">Link URL (href)</label>
                          <input type="text" class="ila-dark-input" id="ilaLinkHrefInput" placeholder="https://... or /contact">
                        </div>

                        <div class="ila-field-group">
                          <label class="ila-label">CSS Classes</label>
                          <input type="text" class="ila-dark-input" id="ilaClassInput" placeholder="e.g. text-center font-bold">
                        </div>
                      </div>
                    </div>

                    <?php if ($isDeveloper): ?>
                    <!-- TAB 3: DEVELOPER CODE EDITOR -->
                    <div id="tabPaneCode" style="display:none; flex-direction:column; gap:12px; height:100%;">
                      <div class="ila-prop-box" style="flex:1; display:flex; flex-direction:column;">
                        <div class="ila-prop-title">
                          <span>PHP/HTML Source</span>
                          <span style="color:#38bdf8; font-size:10px;">Developer Only</span>
                        </div>
                        <textarea class="ila-dark-input" id="ilaRawCodeEditor" style="flex:1; min-height:380px; font-family:monospace; font-size:12px;" spellcheck="false"></textarea>
                      </div>
                    </div>
                    <?php endif; ?>

                  </div>
                </div>

                <!-- RIGHT SIDE: Frontend Preview Canvas -->
                <div class="ila-right-canvas">
                  <div class="ila-canvas-top-tools">
                    <div style="font-size:12px; color:#94a3b8;">
                      <i class="typcn typcn-mouse"></i> Click on any <strong>image</strong> or <strong>text</strong> in the preview to edit in the left sidebar
                    </div>
                    <div class="ila-device-switch">
                      <button type="button" class="ila-device-btn active" data-device="desktop" title="Desktop View">
                        <i class="typcn typcn-device-desktop"></i>
                      </button>
                      <button type="button" class="ila-device-btn" data-device="tablet" title="Tablet View (768px)">
                        <i class="typcn typcn-device-tablet"></i>
                      </button>
                      <button type="button" class="ila-device-btn" data-device="mobile" title="Mobile View (375px)">
                        <i class="typcn typcn-device-phone"></i>
                      </button>
                    </div>
                  </div>

                  <div class="ila-canvas-frame-holder">
                    <iframe class="ila-preview-iframe" id="ilaPreviewFrame" title="Page Preview"></iframe>
                  </div>
                </div>

              </div>

            </div>

          </div>

        </div>

        <?php require_once $adminRoot . '/vc-includes/vc-f.php'; ?>

      </div>
    </div>
  </div>

  <!-- Media Gallery Modal -->
  <div class="ila-media-modal-backdrop" id="ilaMediaModal">
    <div class="ila-media-modal">
      <div class="ila-media-modal-head">
        <span><i class="typcn typcn-image"></i> Select Image from Host Media Gallery</span>
        <button type="button" id="ilaCloseMediaModal" style="background:none; border:none; color:#f8fafc; font-size:18px; cursor:pointer;">✕</button>
      </div>
      <div class="ila-media-modal-body">
        <div class="ila-media-folders-list" id="ilaMediaFoldersList">
          <!-- Folders -->
        </div>
        <div class="ila-media-grid-wrap" id="ilaMediaGridWrap">
          <!-- Images -->
        </div>
      </div>
    </div>
  </div>

  <div class="ila-toast" id="ilaToast">
    <i class="typcn typcn-tick"></i> <span id="ilaToastText">Changes saved successfully!</span>
  </div>
  
  <?php require_once $adminRoot . '/vc-includes/vc-fLnk.php'; ?>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const cardsContainer = document.getElementById('ilaCardsContainer');
      const builderBox = document.getElementById('ilaBuilderBox');
      const backBtn = document.getElementById('ilaBackBtn');
      const searchInput = document.getElementById('ilaPageSearchInput');
      const iframe = document.getElementById('ilaPreviewFrame');
      const titleEl = document.getElementById('ilaCurrentTitle');
      const liveLinkEl = document.getElementById('ilaBuilderLiveLink');
      const saveBtn = document.getElementById('ilaSaveBtn');
      const toastEl = document.getElementById('ilaToast');
      const toastText = document.getElementById('ilaToastText');

      let currentSlug = '';
      let rawCode = '';

      function showToast(msg) {
        if (!toastEl) return;
        toastText.textContent = msg;
        toastEl.classList.add('show');
        setTimeout(() => toastEl.classList.remove('show'), 3000);
      }

      // Search Filter
      if (searchInput) {
        searchInput.addEventListener('input', function(e) {
          const query = e.target.value.toLowerCase().trim();
          document.querySelectorAll('.ila-card').forEach(function(card) {
            const name = card.getAttribute('data-name') || '';
            const file = card.getAttribute('data-file') || '';
            if (name.includes(query) || file.includes(query)) {
              card.style.display = 'flex';
            } else {
              card.style.display = 'none';
            }
          });
        });
      }

      // Tab switching in Left Sidebar
      document.querySelectorAll('.ila-tab-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
          const tab = btn.getAttribute('data-tab');
          document.querySelectorAll('.ila-tab-btn').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');

          const tabImage = document.getElementById('tabPaneImage');
          const tabContent = document.getElementById('tabPaneContent');
          const tabCode = document.getElementById('tabPaneCode');

          if (tabImage) tabImage.style.display = (tab === 'image') ? 'flex' : 'none';
          if (tabContent) tabContent.style.display = (tab === 'content') ? 'flex' : 'none';
          if (tabCode) tabCode.style.display = (tab === 'code') ? 'flex' : 'none';
        });
      });

      // Device view switching
      document.querySelectorAll('.ila-device-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
          const device = btn.getAttribute('data-device');
          document.querySelectorAll('.ila-device-btn').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          if (iframe) iframe.setAttribute('data-device', device);
        });
      });

      // Open Full Screen Visual Builder
      function openBuilder(slug, name, live) {
        currentSlug = slug;
        if (titleEl) titleEl.textContent = name;

        if (liveLinkEl) {
          if (live) {
            liveLinkEl.href = live;
            liveLinkEl.style.display = 'inline-flex';
          } else {
            liveLinkEl.style.display = 'none';
          }
        }

        // Load preview in iframe using clean slug without .php
        if (iframe) {
          iframe.src = '?action=preview_page&file=' + encodeURIComponent(currentSlug);
        }

        // Load raw code for code editor
        fetch('?action=load_page_code&file=' + encodeURIComponent(currentSlug), {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin'
        })
          .then(res => res.json())
          .then(data => {
            if (data.ok) {
              rawCode = data.code;
              const codeEditor = document.getElementById('ilaRawCodeEditor');
              if (codeEditor) codeEditor.value = rawCode;
            }
          })
          .catch(err => console.error('Error loading code:', err));

        document.body.style.overflow = 'hidden';
        builderBox.classList.remove('hidden');
      }

      document.querySelectorAll('.ila-card').forEach(function(card) {
        card.addEventListener('click', function(e) {
          if (e.target.closest('.ila-btn-live')) return;
          const slug = card.getAttribute('data-slug');
          const name = card.querySelector('.ila-card-name')?.textContent || slug;
          const live = card.getAttribute('data-live') || '';
          openBuilder(slug, name, live);
        });
      });

      // Back to Pages (Exit Full Screen)
      if (backBtn) {
        backBtn.addEventListener('click', function() {
          builderBox.classList.add('hidden');
          document.body.style.overflow = '';
        });
      }

      // Handle element selection from iframe (postMessage)
      window.addEventListener('message', function(event) {
        if (!event.data || !event.data.type) return;

        if (event.data.type === 'ILA_SELECT_ELEMENT' && event.data.payload) {
          const el = event.data.payload;

          if (el.tag === 'img') {
            // Activate Image tab
            document.querySelector('.ila-tab-btn[data-tab="image"]')?.click();

            const thumb = document.getElementById('ilaImgPreviewThumb');
            const srcInput = document.getElementById('ilaImgSrcInput');
            const altInput = document.getElementById('ilaImgAltInput');
            const titleInput = document.getElementById('ilaImgTitleInput');

            if (thumb) thumb.src = el.src || '';
            if (srcInput) srcInput.value = el.src || '';
            if (altInput) altInput.value = el.alt || '';
            if (titleInput) titleInput.value = el.title || '';
          } else {
            // Activate Content tab
            document.querySelector('.ila-tab-btn[data-tab="content"]')?.click();

            const tagBadge = document.getElementById('ilaContentTagBadge');
            const textInput = document.getElementById('ilaContentTextInput');
            const hrefInput = document.getElementById('ilaLinkHrefInput');
            const linkGroup = document.getElementById('ilaLinkFieldGroup');
            const classInput = document.getElementById('ilaClassInput');

            if (tagBadge) tagBadge.textContent = `<${el.tag}>`;
            if (textInput) textInput.innerHTML = el.innerHTML || '';
            if (classInput) classInput.value = el.className || '';

            // Only display Link URL if it is an <a> tag or has a non-empty href
            const hasLink = (el.tag === 'a') || (el.href && el.href.trim() !== '');
            if (linkGroup) linkGroup.style.display = hasLink ? 'flex' : 'none';
            if (hrefInput) hrefInput.value = el.href || '';
          }
        }

        if (event.data.type === 'ILA_HTML_CHANGED' && event.data.payload) {
          rawCode = event.data.payload.html;
          const codeEditor = document.getElementById('ilaRawCodeEditor');
          if (codeEditor) codeEditor.value = rawCode;
        }
      });

      // Left Sidebar Image Updates
      function updateSelectedImage() {
        const src = document.getElementById('ilaImgSrcInput')?.value || '';
        const alt = document.getElementById('ilaImgAltInput')?.value || '';
        const title = document.getElementById('ilaImgTitleInput')?.value || '';
        const thumb = document.getElementById('ilaImgPreviewThumb');
        if (thumb) thumb.src = src;

        if (iframe && iframe.contentWindow) {
          iframe.contentWindow.postMessage({
            type: 'ILA_UPDATE_ATTRS',
            payload: { src: src, alt: alt, title: title }
          }, '*');
        }
      }

      document.getElementById('ilaImgSrcInput')?.addEventListener('input', updateSelectedImage);
      document.getElementById('ilaImgAltInput')?.addEventListener('input', updateSelectedImage);
      document.getElementById('ilaImgTitleInput')?.addEventListener('input', updateSelectedImage);

      // Left Sidebar Content Updates
      function updateSelectedContent() {
        const editor = document.getElementById('ilaContentTextInput');
        const html = editor ? editor.innerHTML : '';
        const linkGroup = document.getElementById('ilaLinkFieldGroup');
        const isLinkVisible = linkGroup && linkGroup.style.display !== 'none';
        const href = isLinkVisible ? (document.getElementById('ilaLinkHrefInput')?.value || '').trim() : '';
        const className = document.getElementById('ilaClassInput')?.value || '';

        if (iframe && iframe.contentWindow) {
          iframe.contentWindow.postMessage({
            type: 'ILA_UPDATE_ATTRS',
            payload: { innerHTML: html, href: href, className: className }
          }, '*');
        }
      }

      const contentEditor = document.getElementById('ilaContentTextInput');
      if (contentEditor) {
        contentEditor.addEventListener('input', updateSelectedContent);
        contentEditor.addEventListener('blur', updateSelectedContent);
        contentEditor.addEventListener('keyup', function() {
          const selection = window.getSelection();
          let node = selection ? selection.anchorNode : null;
          let insideLink = false;
          let linkHref = '';
          while (node && node !== contentEditor) {
            if (node.nodeType === 1 && node.tagName.toLowerCase() === 'a') {
              insideLink = true;
              linkHref = node.getAttribute('href') || '';
              break;
            }
            node = node.parentNode;
          }
          const linkGroup = document.getElementById('ilaLinkFieldGroup');
          const hrefInput = document.getElementById('ilaLinkHrefInput');
          if (insideLink && linkGroup) {
            linkGroup.style.display = 'flex';
            if (hrefInput) hrefInput.value = linkHref;
          }
        });
      }
      document.getElementById('ilaLinkHrefInput')?.addEventListener('input', updateSelectedContent);
      document.getElementById('ilaClassInput')?.addEventListener('input', updateSelectedContent);

      // Formatting Toolbar actions (B, I, P, H2, H3, UL, OL, Quote, Link, Image, HR, Clear)
      function applyFormat(type) {
        const editor = document.getElementById('ilaContentTextInput');
        if (!editor) return;

        editor.focus();

        switch (type) {
          case 'b':
            document.execCommand('bold', false, null);
            break;
          case 'i':
            document.execCommand('italic', false, null);
            break;
          case 'p':
            document.execCommand('formatBlock', false, '<p>');
            break;
          case 'h2':
            document.execCommand('formatBlock', false, '<h2>');
            break;
          case 'h3':
            document.execCommand('formatBlock', false, '<h3>');
            break;
          case 'ul':
            document.execCommand('insertUnorderedList', false, null);
            break;
          case 'ol':
            document.execCommand('insertOrderedList', false, null);
            break;
          case 'quote':
            document.execCommand('formatBlock', false, '<blockquote>');
            break;
          case 'link': {
            const selection = window.getSelection();
            let node = selection ? selection.anchorNode : null;
            let insideLink = false;
            while (node && node !== editor) {
              if (node.nodeType === 1 && node.tagName.toLowerCase() === 'a') {
                insideLink = true;
                break;
              }
              node = node.parentNode;
            }

            if (insideLink) {
              document.execCommand('unlink', false, null);
              const linkGroup = document.getElementById('ilaLinkFieldGroup');
              if (linkGroup) linkGroup.style.display = 'none';
            } else {
              const hrefInput = document.getElementById('ilaLinkHrefInput');
              const linkGroup = document.getElementById('ilaLinkFieldGroup');
              if (linkGroup) linkGroup.style.display = 'flex';
              
              const currentText = selection ? selection.toString() : '';
              const url = prompt('Enter Link URL (e.g. /contact or https://...):', hrefInput?.value || '/');
              if (url) {
                if (hrefInput) hrefInput.value = url;
                if (!currentText) {
                  document.execCommand('insertHTML', false, `<a href="${url}">${url}</a>`);
                } else {
                  document.execCommand('createLink', false, url);
                }
              }
            }
            break;
          }
          case 'image': {
            const mediaModal = document.getElementById('ilaMediaModal');
            if (mediaModal) {
              mediaModal.setAttribute('data-target-mode', 'insert_content');
              loadGalleryFolder('');
              mediaModal.classList.add('active');
            }
            return;
          }
          case 'hr':
            document.execCommand('insertHorizontalRule', false, null);
            break;
          case 'clear':
            document.execCommand('removeFormat', false, null);
            document.execCommand('formatBlock', false, '<p>');
            break;
        }

        updateSelectedContent();
      }

      document.querySelectorAll('.ila-fmt-btn').forEach(function(btn) {
        // Prevent clicking button from losing selection in contenteditable!
        btn.addEventListener('mousedown', function(e) {
          e.preventDefault();
        });

        btn.addEventListener('click', function(e) {
          e.preventDefault();
          const fmt = btn.getAttribute('data-fmt');
          if (fmt) applyFormat(fmt);
        });
      });

      // Local Image File Upload
      const localUpload = document.getElementById('ilaLocalUploadInput');
      if (localUpload) {
        localUpload.addEventListener('change', function(e) {
          if (!e.target.files || !e.target.files[0]) return;
          const formData = new FormData();
          formData.append('image', e.target.files[0]);

          fetch('?action=upload_image', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: formData
          })
            .then(res => res.json())
            .then(data => {
              if (data.ok) {
                const url = data.data.url;
                const srcInput = document.getElementById('ilaImgSrcInput');
                if (srcInput) srcInput.value = url;
                updateSelectedImage();
                showToast('Image uploaded and applied!');
              } else {
                alert(data.message || 'Upload failed');
              }
            })
            .catch(err => alert('Upload error: ' + err.message));
        });
      }

      // Media Gallery Modal
      const mediaModal = document.getElementById('ilaMediaModal');
      const browseBtn = document.getElementById('ilaBrowseGalleryBtn');
      const closeMediaBtn = document.getElementById('ilaCloseMediaModal');

      if (browseBtn) {
        browseBtn.addEventListener('click', function() {
          if (mediaModal) {
            mediaModal.removeAttribute('data-target-mode');
            loadGalleryFolder('');
            mediaModal.classList.add('active');
          }
        });
      }

      if (closeMediaBtn) {
        closeMediaBtn.addEventListener('click', function() {
          if (mediaModal) mediaModal.classList.remove('active');
        });
      }

      function loadGalleryFolder(folder) {
        fetch('?action=browse_media&folder=' + encodeURIComponent(folder), {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin'
        })
          .then(res => res.json())
          .then(data => {
            if (data.ok) {
              renderMediaModal(data.data);
            }
          })
          .catch(err => console.error('Media load error:', err));
      }

      function renderMediaModal(data) {
        const foldersList = document.getElementById('ilaMediaFoldersList');
        const grid = document.getElementById('ilaMediaGridWrap');

        if (foldersList) {
          foldersList.innerHTML = `
            <div class="ila-folder-btn ${data.current_path === '' ? 'active' : ''}" data-folder="">
              <i class="typcn typcn-folder"></i> / (Gallery Root)
            </div>
            ${data.folders.map(f => `
              <div class="ila-folder-btn ${data.current_path === f.path ? 'active' : ''}" data-folder="${f.path}">
                <i class="typcn typcn-folder"></i> ${f.name}
              </div>
            `).join('')}
          `;

          foldersList.querySelectorAll('.ila-folder-btn').forEach(btn => {
            btn.addEventListener('click', () => loadGalleryFolder(btn.getAttribute('data-folder')));
          });
        }

        if (grid) {
          if (!data.images || data.images.length === 0) {
            grid.innerHTML = '<div style="grid-column:1/-1; color:#94a3b8; padding:30px; text-align:center;">No images in this folder</div>';
            return;
          }

          grid.innerHTML = data.images.map(img => `
            <div class="ila-media-thumb-card" data-url="${img.url}">
              <img src="${img.url}" alt="${img.name}">
              <span>${img.name}</span>
            </div>
          `).join('');

          grid.querySelectorAll('.ila-media-thumb-card').forEach(card => {
            card.addEventListener('click', function() {
              const url = card.getAttribute('data-url');
              const targetMode = mediaModal?.getAttribute('data-target-mode');

              if (targetMode === 'insert_content') {
                // Insert into content visual editor
                const editor = document.getElementById('ilaContentTextInput');
                if (editor) {
                  editor.focus();
                  const imgHtml = `<img src="${url}" alt="" class="img-fluid" />`;
                  document.execCommand('insertHTML', false, imgHtml);
                  updateSelectedContent();
                }
              } else {
                // Set as selected image
                const srcInput = document.getElementById('ilaImgSrcInput');
                if (srcInput) srcInput.value = url;
                updateSelectedImage();
              }

              if (mediaModal) mediaModal.classList.remove('active');
            });
          });
        }
      }

      // Save Page Content
      if (saveBtn) {
        saveBtn.addEventListener('click', function() {
          if (!currentSlug) return;

          saveBtn.disabled = true;
          saveBtn.innerHTML = '<i class="typcn typcn-arrow-sync"></i> Saving...';

          const codeToSave = document.getElementById('ilaRawCodeEditor')?.value || rawCode;

          fetch('?action=save_page_code', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify({ file: currentSlug, code: codeToSave })
          })
          .then(res => res.json())
          .then(data => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="typcn typcn-cloud-storage"></i> Save Changes';
            if (data.ok) {
              showToast('Page saved successfully!');
            } else {
              alert(data.message || 'Save failed');
            }
          })
          .catch(err => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="typcn typcn-cloud-storage"></i> Save Changes';
            alert('Error saving: ' + err.message);
          });
        });
      }
    });
  </script>

</body>

</html>
