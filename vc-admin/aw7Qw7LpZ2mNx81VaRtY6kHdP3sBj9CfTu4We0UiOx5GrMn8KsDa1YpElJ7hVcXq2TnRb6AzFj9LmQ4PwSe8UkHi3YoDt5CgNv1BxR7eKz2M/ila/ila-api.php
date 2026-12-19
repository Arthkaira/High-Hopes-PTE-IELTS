<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

// Bootstrap session & auth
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

$authFile = $adminRoot . DIRECTORY_SEPARATOR . 'vc-secure' . DIRECTORY_SEPARATOR . 'vc-auth.php';
if (is_file($authFile)) {
    require_once $authFile;
}

require_once __DIR__ . '/ila-core.php';

$user = ila_get_current_user_info();
$isDeveloper = $user['is_developer'];

// Verify authentication for AJAX actions
if (!$user['logged_in']) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('ok' => false, 'message' => 'Unauthorized. Please sign in to your admin account.'));
    exit;
}

$action = trim((string) ($_GET['action'] ?? ''));

function ila_json(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ila_get_payload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : array();
    }
    return $_POST;
}

function ila_verify_csrf(): void
{
    $token = '';
    if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $token = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
    } elseif (isset($_POST['csrf_token'])) {
        $token = (string) $_POST['csrf_token'];
    }

    if (function_exists('vc_admin_verify_csrf') && !vc_admin_verify_csrf($token)) {
        throw new RuntimeException('Security verification failed or session expired. Please refresh the page.', 403);
    }
}

try {
    switch ($action) {
        case 'list_pages':
            $pages = ila_list_all_pages();
            ila_json(array(
                'ok'    => true,
                'user'  => $user,
                'pages' => $pages,
                'total' => count($pages),
            ));
            break;

        case 'get_page':
            $bodyFile = trim((string) ($_GET['file'] ?? ''));
            if ($bodyFile === '') {
                throw new RuntimeException('File name parameter is required.', 400);
            }
            $data = ila_load_page_content($bodyFile);
            ila_json(array(
                'ok'   => true,
                'user' => $user,
                'data' => $data,
            ));
            break;

        case 'save_page':
            ila_verify_csrf();
            $payload = ila_get_payload();
            $bodyFile = trim((string) ($payload['file'] ?? ''));
            $content = (string) ($payload['content'] ?? '');

            if ($bodyFile === '') {
                throw new RuntimeException('Missing file target to save.', 400);
            }

            $res = ila_save_page_content($bodyFile, $content, $user);
            ila_json(array(
                'ok'      => true,
                'message' => 'Page changes saved successfully.',
                'data'    => $res,
            ));
            break;

        case 'restore_backup':
            ila_verify_csrf();
            $payload = ila_get_payload();
            $bodyFile = trim((string) ($payload['file'] ?? ''));
            $backupFile = trim((string) ($payload['backup_file'] ?? ''));

            $paths = ila_resolve_paths();
            $targetAbs = $paths['body_dir'] . DIRECTORY_SEPARATOR . basename($bodyFile);
            $backupAbs = $paths['backup_dir'] . DIRECTORY_SEPARATOR . basename($backupFile);

            if (!is_file($backupAbs)) {
                throw new RuntimeException('Backup snapshot file not found.', 404);
            }

            $backupContent = file_get_contents($backupAbs);
            if ($backupContent === false) {
                throw new RuntimeException('Unable to read backup file.', 500);
            }

            // Save current as backup first
            $currentContent = (string) @file_get_contents($targetAbs);
            $preRestoreBackup = $paths['backup_dir'] . DIRECTORY_SEPARATOR . preg_replace('/\.php$/i', '', basename($bodyFile)) . '_pre_restore_' . date('Ymd_His') . '.bak.php';
            @file_put_contents($preRestoreBackup, $currentContent);

            @file_put_contents($targetAbs, $backupContent);

            ila_json(array(
                'ok'      => true,
                'message' => 'Backup restored successfully.',
                'data'    => ila_load_page_content($bodyFile),
            ));
            break;

        case 'browse_media':
            $folder = trim((string) ($_GET['folder'] ?? ''));
            $media = ila_browse_media($folder);
            ila_json(array(
                'ok'   => true,
                'data' => $media,
            ));
            break;

        case 'upload_image':
            ila_verify_csrf();
            $targetFolder = trim((string) ($_POST['folder'] ?? ''));
            if (empty($_FILES['image'])) {
                throw new RuntimeException('No image file was uploaded.', 400);
            }
            $uploaded = ila_upload_media_file($_FILES['image'], $targetFolder);
            ila_json(array(
                'ok'      => true,
                'message' => 'Image uploaded successfully.',
                'data'    => $uploaded,
            ));
            break;

        case 'preview_render':
            // Renders the body file inside an isolated complete HTML page shell
            $bodyFile = trim((string) ($_GET['file'] ?? ''));
            $paths = ila_resolve_paths();
            $bodyAbs = $paths['body_dir'] . DIRECTORY_SEPARATOR . basename($bodyFile);

            if (!is_file($bodyAbs)) {
                http_response_code(404);
                echo '<h2>Page content file not found.</h2>';
                exit;
            }

            // Render live preview container with full site styles
            ?>
            <!DOCTYPE html>
            <html lang="en-au">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <title>In-Line Live Preview</title>
                <?php
                $hLnk = $paths['project_root'] . '/vc-includes/vc-hLnk.php';
                if (is_file($hLnk)) {
                    require_once $hLnk;
                }
                ?>
                <style>
                    /* Visual builder overlay styles injected into the preview */
                    .ila-hovered-element {
                        outline: 2px dashed #0d6efd !important;
                        outline-offset: -2px !important;
                        cursor: pointer !important;
                        position: relative !important;
                    }
                    .ila-selected-element {
                        outline: 2px solid #0d6efd !important;
                        outline-offset: -2px !important;
                        box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.25) !important;
                        position: relative !important;
                    }
                    .ila-element-badge {
                        position: absolute;
                        top: -22px;
                        left: 0;
                        background: #0d6efd;
                        color: #ffffff;
                        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                        font-size: 10px;
                        font-weight: 700;
                        text-transform: uppercase;
                        letter-spacing: 0.5px;
                        padding: 2px 7px;
                        border-radius: 4px 4px 0 0;
                        z-index: 999999;
                        pointer-events: none;
                        line-height: 1.4;
                        box-shadow: 0 2px 6px rgba(0,0,0,0.2);
                    }
                    /* Ensure contenteditable looks clean */
                    [contenteditable="true"] {
                        outline: 2px dashed #10b981 !important;
                        outline-offset: 2px !important;
                        min-height: 1em;
                    }
                    /* Smooth transitions */
                    * {
                        transition: outline 0.1s ease;
                    }
                </style>
            </head>
            <body class="ila-preview-body" style="background:#ffffff; min-height:100vh;">
                <div id="ila-preview-canvas" style="position:relative; width:100%;">
                    <?php
                    // Include the target body file safely
                    try {
                        include $bodyAbs;
                    } catch (Throwable $e) {
                        echo '<div class="alert alert-warning m-4"><strong>Preview Notice:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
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
                    // Communication bridge between Iframe preview and Builder Parent window
                    (function() {
                        let selectedEl = null;
                        let hoveredEl = null;
                        let badgeEl = null;

                        function createBadge(text, targetEl) {
                            removeBadge();
                            badgeEl = document.createElement('div');
                            badgeEl.className = 'ila-element-badge';
                            badgeEl.textContent = text;
                            targetEl.appendChild(badgeEl);
                        }

                        function removeBadge() {
                            if (badgeEl && badgeEl.parentNode) {
                                badgeEl.parentNode.removeChild(badgeEl);
                                badgeEl = null;
                            }
                        }

                        function getCleanTagName(el) {
                            return el.tagName.toLowerCase();
                        }

                        function serializeElementDetails(el) {
                            if (!el || el === document.body) return null;
                            const rect = el.getBoundingClientRect();
                            const computed = window.getComputedStyle(el);
                            
                            return {
                                tag: getCleanTagName(el),
                                id: el.id || '',
                                className: el.className || '',
                                textContent: el.textContent ? el.textContent.trim().slice(0, 100) : '',
                                innerHTML: el.innerHTML || '',
                                outerHTML: el.outerHTML || '',
                                src: el.getAttribute('src') || '',
                                href: el.getAttribute('href') || '',
                                alt: el.getAttribute('alt') || '',
                                title: el.getAttribute('title') || '',
                                width: el.getAttribute('width') || el.offsetWidth || '',
                                height: el.getAttribute('height') || el.offsetHeight || '',
                                styles: {
                                    fontSize: computed.fontSize,
                                    fontWeight: computed.fontWeight,
                                    color: computed.color,
                                    backgroundColor: computed.backgroundColor,
                                    textAlign: computed.textAlign,
                                    borderRadius: computed.borderRadius,
                                    padding: computed.padding,
                                    margin: computed.margin,
                                    objectFit: computed.objectFit,
                                }
                            };
                        }

                        document.addEventListener('mouseover', function(e) {
                            if (e.target.closest('#ila-preview-canvas') && e.target !== document.body) {
                                const target = e.target;
                                if (target === selectedEl) return;
                                if (hoveredEl && hoveredEl !== selectedEl) {
                                    hoveredEl.classList.remove('ila-hovered-element');
                                }
                                hoveredEl = target;
                                hoveredEl.classList.add('ila-hovered-element');
                            }
                        });

                        document.addEventListener('mouseout', function(e) {
                            if (hoveredEl && hoveredEl !== selectedEl) {
                                hoveredEl.classList.remove('ila-hovered-element');
                                hoveredEl = null;
                            }
                        });

                        document.addEventListener('click', function(e) {
                            // Don't follow normal links in preview mode
                            e.preventDefault();
                            e.stopPropagation();

                            const target = e.target.closest('#ila-preview-canvas *');
                            if (!target || target === document.body) return;

                            if (selectedEl) {
                                selectedEl.classList.remove('ila-selected-element');
                                selectedEl.removeAttribute('contenteditable');
                            }
                            if (hoveredEl) {
                                hoveredEl.classList.remove('ila-hovered-element');
                            }

                            selectedEl = target;
                            selectedEl.classList.add('ila-selected-element');
                            createBadge(getCleanTagName(selectedEl), selectedEl);

                            const details = serializeElementDetails(selectedEl);
                            window.parent.postMessage({
                                type: 'ILA_ELEMENT_SELECTED',
                                payload: details
                            }, '*');
                        }, true);

                        // Listen for parent builder commands
                        window.addEventListener('message', function(event) {
                            if (!event.data || !event.data.type) return;

                            switch (event.data.type) {
                                case 'ILA_UPDATE_ELEMENT_ATTRS':
                                    if (selectedEl && event.data.payload) {
                                        const attrs = event.data.payload;
                                        if (attrs.src !== undefined) selectedEl.setAttribute('src', attrs.src);
                                        if (attrs.href !== undefined) selectedEl.setAttribute('href', attrs.href);
                                        if (attrs.alt !== undefined) selectedEl.setAttribute('alt', attrs.alt);
                                        if (attrs.title !== undefined) selectedEl.setAttribute('title', attrs.title);
                                        if (attrs.className !== undefined) selectedEl.className = attrs.className;
                                        if (attrs.styles) {
                                            Object.assign(selectedEl.style, attrs.styles);
                                        }
                                        if (attrs.innerHTML !== undefined) {
                                            selectedEl.innerHTML = attrs.innerHTML;
                                        }
                                        // Notify parent with entire new canvas HTML
                                        notifyContentChanged();
                                    }
                                    break;

                                case 'ILA_ENABLE_INLINE_EDIT':
                                    if (selectedEl) {
                                        selectedEl.contentEditable = "true";
                                        selectedEl.focus();
                                        selectedEl.addEventListener('input', notifyContentChanged, { once: false });
                                    }
                                    break;

                                case 'ILA_GET_FULL_HTML':
                                    notifyContentChanged();
                                    break;

                                case 'ILA_SET_FULL_HTML':
                                    if (event.data.payload && event.data.payload.html) {
                                        const canvas = document.getElementById('ila-preview-canvas');
                                        if (canvas) {
                                            canvas.innerHTML = event.data.payload.html;
                                        }
                                    }
                                    break;
                            }
                        });

                        function notifyContentChanged() {
                            const canvas = document.getElementById('ila-preview-canvas');
                            if (!canvas) return;
                            
                            // Clone and clean badges/classes before sending HTML back to parent
                            const clone = canvas.cloneNode(true);
                            const badges = clone.querySelectorAll('.ila-element-badge');
                            badges.forEach(b => b.remove());
                            const highlighted = clone.querySelectorAll('.ila-hovered-element, .ila-selected-element');
                            highlighted.forEach(h => {
                                h.classList.remove('ila-hovered-element', 'ila-selected-element');
                                h.removeAttribute('contenteditable');
                            });

                            window.parent.postMessage({
                                type: 'ILA_CANVAS_HTML_UPDATED',
                                payload: {
                                    html: clone.innerHTML
                                }
                            }, '*');
                        }

                        // Let parent know preview frame is ready
                        window.parent.postMessage({ type: 'ILA_PREVIEW_READY' }, '*');
                    })();
                </script>
            </body>
            </html>
            <?php
            exit;

        default:
            throw new RuntimeException('Unknown API action requested.', 404);
    }
} catch (Throwable $e) {
    $code = (int) $e->getCode();
    if ($code < 400 || $code > 599) {
        $code = 400;
    }
    ila_json(array(
        'ok'      => false,
        'message' => $e->getMessage(),
    ), $code);
}
