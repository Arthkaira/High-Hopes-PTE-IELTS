<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAbuAdminRoot = realpath(dirname(__DIR__, 2));
$vcAbuProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcAbuAdminRoot === false || $vcAbuProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAbuSessionBootstrap = $vcAbuProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAbuSessionBootstrap)) {
    require_once $vcAbuSessionBootstrap;
}

require_once $vcAbuProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

$vcAbuAction = trim((string) ($_GET['action'] ?? ''));

if ($vcAbuAction === 'download') {
    try {
        vcAbuRequirePost();
        vcAbuStreamArchiveDownload($vcAbuProjectRoot, vcAbuPayload());
    } catch (Throwable $exception) {
        vcAbuRenderDownloadError($exception);
    }
}

$vcAbuInitialData = array();
$vcAbuInitialError = '';

try {
    $vcAbuInitialData = vcAbuInitialData($vcAbuProjectRoot);
} catch (Throwable $exception) {
    $vcAbuInitialError = $exception->getMessage();
    $vcAbuInitialData = array(
        'stats' => array(
            'root_path' => $vcAbuProjectRoot,
            'files' => 0,
            'directories' => 0,
            'bytes' => 0,
            'latest_modified' => '',
        ),
        'formats' => vcAbuArchiveFormats(),
        'root_label' => vcAbuRootLabel($vcAbuProjectRoot),
    );
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>Web Backup | Uniko Capital Admin</title>
  <?php require_once '../../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcAbuPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.10) 0, rgba(14, 165, 233, 0) 25%),
        linear-gradient(180deg, #f5f8fd 0%, #edf4fb 100%);
    }

    .vcAbuPage,
    .vcAbuPage input,
    .vcAbuPage button,
    .vcAbuPage a {
      font-family: inherit;
    }

    .vcAbuPage code {
      display: inline;
      padding: 0;
      border: none;
      background: transparent;
      color: inherit;
      font-size: inherit;
      font-weight: inherit;
      box-shadow: none;
    }

    .vcAbuShell {
      display: grid;
      gap: 18px;
    }

    .vcAbuTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 18px;
      flex-wrap: wrap;
      padding: 18px 20px;
      border: 1px solid #dbe6f1;
      border-radius: 20px;
      background: #ffffff;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
    }

    .vcAbuTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcAbuCopy {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
      max-width: 82ch;
    }

    .vcAbuToolbar,
    .vcAbuFormatActions,
    .vcAbuQuickActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAbuBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 40px;
      padding: 0 16px;
      border: 1px solid #d7e2ee;
      border-radius: 14px;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      font-weight: 600;
      line-height: 1;
      text-decoration: none;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
      transition: 0.18s ease;
      outline: none;
      cursor: pointer;
    }

    .vcAbuBtn:hover {
      color: #0f172a;
      text-decoration: none;
      border-color: rgba(14, 116, 144, 0.24);
      box-shadow: 0 14px 28px rgba(15, 23, 42, 0.09);
    }

    .vcAbuBtn.btn-primary,
    .vcAbuBtn.btn-success,
    .vcAbuBtn.btn-warning {
      border-color: transparent;
    }

    .vcAbuBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcAbuBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcAbuBtn.btn-warning {
      background: #f59e0b;
      color: #0f172a;
    }

    .vcAbuBtn.btn-primary:hover,
    .vcAbuBtn.btn-success:hover {
      color: #ffffff;
    }

    .vcAbuBtn.btn-warning:hover {
      color: #0f172a;
    }

    .vcAbuBtn[disabled],
    .vcAbuBtn.is-disabled {
      opacity: 0.55;
      cursor: not-allowed;
      pointer-events: none;
      box-shadow: none;
    }

    .vcAbuBtnIcon {
      width: 18px;
      height: 18px;
      display: block;
      flex-shrink: 0;
      fill: none;
      stroke: currentColor;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .vcAbuMain {
      display: grid;
      grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.95fr);
      gap: 18px;
      align-items: start;
    }

    .vcAbuPanel,
    .vcAbuSidePanel,
    .vcAbuSection,
    .vcAbuStatCard,
    .vcAbuFormatCard {
      border: 1px solid #dde6f0;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
    }

    .vcAbuPanel,
    .vcAbuSidePanel {
      padding: 18px;
      display: grid;
      gap: 18px;
    }

    .vcAbuSidePanel {
      position: sticky;
      top: 88px;
      gap: 14px;
    }

    .vcAbuSection {
      padding: 16px;
      display: grid;
      gap: 14px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
    }

    .vcAbuPanelHead,
    .vcAbuSectionHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcAbuPanelTitle,
    .vcAbuSectionTitle,
    .vcAbuFormatTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcAbuPanelCopy,
    .vcAbuSectionCopy,
    .vcAbuMeta,
    .vcAbuFormatCopy {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcAbuStats {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .vcAbuStatCard {
      padding: 16px;
      display: grid;
      gap: 8px;
    }

    .vcAbuStatLabel {
      color: #64748b;
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      margin: 0;
    }

    .vcAbuStatValue {
      color: #0f172a;
      font-size: 24px;
      font-weight: 700;
      line-height: 1.15;
      margin: 0;
      word-break: break-word;
    }

    .vcAbuQuickCard {
      display: grid;
      gap: 14px;
      padding: 18px;
      border-radius: 18px;
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      color: #ffffff;
    }

    .vcAbuQuickTitle {
      margin: 0;
      font-size: 20px;
      line-height: 1.2;
      font-weight: 700;
    }

    .vcAbuQuickCopy {
      margin: 0;
      color: rgba(219, 234, 254, 0.88);
      font-size: 12px;
      line-height: 1.7;
    }

    .vcAbuQuickMeta {
      color: rgba(219, 234, 254, 0.78);
      font-size: 11px;
      line-height: 1.65;
    }

    .vcAbuFormatGrid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 14px;
    }

    .vcAbuFormatCard {
      padding: 16px;
      display: grid;
      gap: 12px;
    }

    .vcAbuBadge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 24px;
      padding: 0 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
      width: fit-content;
    }

    .vcAbuBadge.is-success {
      background: rgba(34, 197, 94, 0.12);
      color: #15803d;
    }

    .vcAbuBadge.is-warning {
      background: rgba(245, 158, 11, 0.16);
      color: #b45309;
    }

    .vcAbuNotice {
      margin: 0;
      padding: 14px 16px;
      border: 1px solid rgba(239, 68, 68, 0.18);
      border-radius: 16px;
      background: rgba(239, 68, 68, 0.10);
      color: #991b1b;
      font-size: 12px;
      line-height: 1.7;
    }

    .vcAbuList {
      margin: 0;
      padding-left: 18px;
      color: #64748b;
      font-size: 12px;
      line-height: 1.8;
    }

    .vcAbuSwalPopup {
      width: min(26rem, calc(100vw - 24px));
      border-radius: 18px;
      padding: 1.1rem;
    }

    .vcAbuSwalTitle {
      font-size: 18px;
      line-height: 1.3;
      font-weight: 700;
    }

    .vcAbuSwalText {
      font-size: 13px;
      line-height: 1.6;
    }

    .vcAbuSwalBtn {
      min-width: 100px;
      min-height: 40px;
      margin: 0 4px;
      border: none;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      color: #ffffff;
      cursor: pointer;
    }

    .vcAbuSwalBtn.swal-cancel {
      background: #64748b;
    }

    .vcAbuSwalBtn.swal-confirm {
      background: #0d6efd;
    }

    @media (max-width: 1299px) {
      .vcAbuMain {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAbuSidePanel {
        position: static;
      }
    }

    @media (max-width: 899px) {
      .vcAbuStats,
      .vcAbuFormatGrid {
        grid-template-columns: minmax(0, 1fr);
      }
    }

    @media (max-width: 767px) {
      .vcAbuToolbar,
      .vcAbuQuickActions,
      .vcAbuFormatActions {
        width: 100%;
      }

      .vcAbuBtn {
        width: 100%;
      }
    }
  </style>
</head>

<body class="vcAbuPage">
  <div class="container-scroller">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper"><br>
          <div class="vcAbuShell">
            <div class="vcAbuTop">
              <div>
                <h1 class="vcAbuTitle">Web Backup</h1>
                <p class="vcAbuCopy">Download the current website root as a single archive in one click. This backup includes files and folders from the live project root only. Database export is intentionally excluded from this tool.</p>
              </div>

              <div class="vcAbuToolbar">
                <button type="button" class="vcAbuBtn btn btn-primary vcAbuDownloadBtn" data-format="zip"<?php echo empty($vcAbuInitialData['formats']['zip']['supported']) ? ' disabled' : ''; ?>>
                  <svg viewBox="0 0 24 24" class="vcAbuBtnIcon" aria-hidden="true">
                    <path d="M12 16V4"></path>
                    <path d="m7 11 5 5 5-5"></path>
                    <path d="M4 20h16"></path>
                  </svg>
                  Quick ZIP Backup
                </button>
              </div>
            </div>

            <section class="vcAbuMain">
              <div class="vcAbuPanel">
                <?php if ($vcAbuInitialError !== ''): ?>
                  <p class="vcAbuNotice"><?php echo htmlspecialchars($vcAbuInitialError, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <section class="vcAbuQuickCard">
                  <div>
                    <h2 class="vcAbuQuickTitle">One-Click Root Backup</h2>
                    <p class="vcAbuQuickCopy">The archive is generated on demand from the current project root, streamed directly to your browser, and then deleted from the server temp area automatically.</p>
                  </div>
                  <div class="vcAbuQuickActions">
                    <button type="button" class="vcAbuBtn btn btn-warning vcAbuDownloadBtn" data-format="zip"<?php echo empty($vcAbuInitialData['formats']['zip']['supported']) ? ' disabled' : ''; ?>>Download ZIP</button>
                    <button type="button" class="vcAbuBtn vcAbuDownloadBtn" data-format="tar"<?php echo empty($vcAbuInitialData['formats']['tar']['supported']) ? ' disabled' : ''; ?>>Download TAR</button>
                  </div>
                </section>

                <section class="vcAbuSection">
                  <div class="vcAbuSectionHead">
                    <div>
                      <h2 class="vcAbuSectionTitle">Archive Formats</h2>
                      <p class="vcAbuSectionCopy">ZIP is the default option. TAR &amp; RAR is also available when the current PHP environment supports archive creation.</p>
                    </div>
                  </div>

                  <div class="vcAbuFormatGrid">
                    <?php foreach (($vcAbuInitialData['formats'] ?? array()) as $vcAbuFormat): ?>
                      <article class="vcAbuFormatCard">
                        <span class="vcAbuBadge <?php echo !empty($vcAbuFormat['supported']) ? 'is-success' : 'is-warning'; ?>"><?php echo htmlspecialchars(!empty($vcAbuFormat['supported']) ? 'Available' : 'Unavailable', ENT_QUOTES, 'UTF-8'); ?></span>
                        <div>
                          <h3 class="vcAbuFormatTitle"><?php echo htmlspecialchars((string) ($vcAbuFormat['label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                          <p class="vcAbuFormatCopy"><?php echo htmlspecialchars((string) ($vcAbuFormat['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="vcAbuFormatActions">
                          <button type="button" class="vcAbuBtn vcAbuDownloadBtn" data-format="<?php echo htmlspecialchars((string) ($vcAbuFormat['key'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"<?php echo !empty($vcAbuFormat['supported']) ? '' : ' disabled'; ?>>
                            Download <?php echo htmlspecialchars((string) ($vcAbuFormat['label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                          </button>
                        </div>
                        <?php if (!empty($vcAbuFormat['note'])): ?>
                          <p class="vcAbuFormatCopy"><?php echo htmlspecialchars((string) $vcAbuFormat['note'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                      </article>
                    <?php endforeach; ?>
                  </div>
                </section>
              </div>

              <aside class="vcAbuSidePanel">
                <div>
                  <h2 class="vcAbuPanelTitle">Backup Summary</h2>
                  <p class="vcAbuMeta">These values are calculated from the live project root that will be archived. Database tables are not part of this export.</p>
                </div>

                <section class="vcAbuStats">
                  <article class="vcAbuStatCard">
                    <p class="vcAbuStatLabel">Files</p>
                    <p class="vcAbuStatValue"><?php echo htmlspecialchars(number_format((int) ($vcAbuInitialData['stats']['files'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></p>
                  </article>
                  <article class="vcAbuStatCard">
                    <p class="vcAbuStatLabel">Directories</p>
                    <p class="vcAbuStatValue"><?php echo htmlspecialchars(number_format((int) ($vcAbuInitialData['stats']['directories'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></p>
                  </article>
                  <article class="vcAbuStatCard">
                    <p class="vcAbuStatLabel">Total Size</p>
                    <p class="vcAbuStatValue"><?php echo htmlspecialchars(vcAbuHumanSize((int) ($vcAbuInitialData['stats']['bytes'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></p>
                  </article>
                  <article class="vcAbuStatCard">
                    <p class="vcAbuStatLabel">Latest File Change</p>
                    <p class="vcAbuStatValue"><?php echo htmlspecialchars(vcAbuHumanDate((string) ($vcAbuInitialData['stats']['latest_modified'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></p>
                  </article>
                </section>

                <section class="vcAbuSection">
                  <div class="vcAbuSectionHead">
                    <div>
                      <h3 class="vcAbuSectionTitle">Included</h3>
                      <p class="vcAbuSectionCopy">Everything under the current project root is added file-by-file.</p>
                    </div>
                  </div>
                  <ul class="vcAbuList">
                    <li>Frontend pages, admin files, config files, assets, uploads, and hidden files inside the project root.</li>
                    <li>Archive is built in temporary storage and removed automatically after download.</li>
                    <li>Symbolic links are skipped to avoid escaping the project root.</li>
                  </ul>
                </section>

                <section class="vcAbuSection">
                  <div class="vcAbuSectionHead">
                    <div>
                      <h3 class="vcAbuSectionTitle">Excluded</h3>
                      <p class="vcAbuSectionCopy">This tool is intentionally file-only.</p>
                    </div>
                  </div>
                  <ul class="vcAbuList">
                    <li>No database dump is generated.</li>
                    <li>No remote storage sync is performed.</li>
                    <li>No archive copy is kept on the server after the download completes.</li>
                  </ul>
                </section>
              </aside>
            </section>
          </div>
        </div>

        <?php require_once '../../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <?php require_once '../../../vc-includes/vc-fLnk.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    (function () {
      const formats = <?php echo json_encode($vcAbuInitialData['formats'] ?? array(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
      const stats = <?php echo json_encode($vcAbuInitialData['stats'] ?? array(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

      function swalBase(options) {
        if (!window.Swal || typeof window.Swal.fire !== 'function') {
          return Promise.resolve({ isConfirmed: false });
        }

        return window.Swal.fire(Object.assign({
          width: '26rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcAbuSwalPopup',
            title: 'vcAbuSwalTitle',
            htmlContainer: 'vcAbuSwalText',
            confirmButton: 'vcAbuSwalBtn swal-confirm',
            cancelButton: 'vcAbuSwalBtn swal-cancel'
          }
        }, options || {}));
      }

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function submitDownload(format) {
        const form = document.createElement('form');
        form.method = 'post';
        form.action = window.location.pathname + '?action=download';
        form.target = '_blank';

        const formatInput = document.createElement('input');
        formatInput.type = 'hidden';
        formatInput.name = 'format';
        formatInput.value = format;
        form.appendChild(formatInput);

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
      }

      async function handleDownloadClick(format) {
        const meta = formats && formats[format] ? formats[format] : null;
        if (!meta || !meta.supported) {
          return;
        }

        const result = await swalBase({
          title: 'Download ' + meta.label + ' Backup?',
          html: 'Root: <strong>' + escapeHtml(stats.root_path || '') + '</strong><br>Files: <strong>' + escapeHtml(String(stats.files || 0)) + '</strong><br>Size: <strong>' + escapeHtml(String(stats.human_size || '0 B')) + '</strong><br><br>This backup contains website files only. Database is excluded.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Download Now',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          focusCancel: true
        });

        if (!result || !result.isConfirmed) {
          return;
        }

        submitDownload(format);
      }

      Array.prototype.forEach.call(document.querySelectorAll('.vcAbuDownloadBtn'), function (button) {
        button.addEventListener('click', function () {
          if (button.disabled) {
            return;
          }

          handleDownloadClick(String(button.getAttribute('data-format') || '').trim().toLowerCase());
        });
      });
    })();
  </script>
</body>

</html>
<?php
function vcAbuRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcAbuPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);

        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcAbuInitialData(string $projectRoot): array
{
    $stats = vcAbuProjectStats($projectRoot);

    return array(
        'root_label' => vcAbuRootLabel($projectRoot),
        'stats' => array(
            'root_path' => $projectRoot,
            'files' => $stats['files'],
            'directories' => $stats['directories'],
            'bytes' => $stats['bytes'],
            'human_size' => vcAbuHumanSize((int) $stats['bytes']),
            'latest_modified' => $stats['latest_modified'],
        ),
        'formats' => vcAbuArchiveFormats(),
    );
}

function vcAbuArchiveFormats(): array
{
    return array(
        'zip' => array(
            'key' => 'zip',
            'label' => 'ZIP',
            'extension' => 'zip',
            'mime' => 'application/zip',
            'supported' => class_exists('ZipArchive'),
            'description' => 'Best compatibility for direct download and restore on most systems.',
            'note' => class_exists('ZipArchive') ? 'Recommended default format.' : 'ZipArchive extension is not available in this PHP environment.',
        ),
        'tar' => array(
            'key' => 'tar',
            'label' => 'TAR',
            'extension' => 'tar',
            'mime' => 'application/x-tar',
            'supported' => class_exists('PharData'),
            'description' => 'Portable tar archive containing the full website root without database data.',
            'note' => class_exists('PharData') ? 'Good for Linux-style restores and server-to-server moves.' : 'PharData support is not available in this PHP environment.',
        ),
        'rar' => array(
            'key' => 'rar',
            'label' => 'RAR',
            'extension' => 'rar',
            'mime' => 'application/vnd.rar',
            'supported' => false,
            'description' => 'RAR creation is not natively available in standard PHP deployments.',
            'note' => 'RAR archive generation is unavailable here. Use ZIP or TAR instead.',
        ),
    );
}

function vcAbuProjectStats(string $projectRoot): array
{
    static $cache = array();

    if (isset($cache[$projectRoot])) {
        return $cache[$projectRoot];
    }

    $stats = array(
        'files' => 0,
        'directories' => 0,
        'bytes' => 0,
        'latest_modified' => '',
    );
    $latest = is_dir($projectRoot) ? (int) filemtime($projectRoot) : 0;

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($projectRoot, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $fileInfo) {
        if ($fileInfo->isLink()) {
            continue;
        }

        $mtime = (int) $fileInfo->getMTime();
        if ($mtime > $latest) {
            $latest = $mtime;
        }

        if ($fileInfo->isDir()) {
            $stats['directories']++;
            continue;
        }

        if (!$fileInfo->isFile()) {
            continue;
        }

        $stats['files']++;
        $stats['bytes'] += (int) $fileInfo->getSize();
    }

    $stats['latest_modified'] = $latest > 0 ? gmdate('c', $latest) : '';
    $cache[$projectRoot] = $stats;

    return $stats;
}

function vcAbuRootLabel(string $projectRoot): string
{
    $siteUrl = defined('SITE_URL') ? (string) SITE_URL : '';
    $host = '';

    if ($siteUrl !== '') {
        $parsedHost = parse_url($siteUrl, PHP_URL_HOST);
        if (is_string($parsedHost) && $parsedHost !== '') {
            $host = $parsedHost;
        }
    }

    if ($host === '') {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    }

    if ($host !== '') {
        return preg_replace('/[^A-Za-z0-9.-]+/', '-', strtolower($host)) ?: 'website-root';
    }

    return preg_replace('/[^A-Za-z0-9.-]+/', '-', basename($projectRoot)) ?: 'website-root';
}

function vcAbuStreamArchiveDownload(string $projectRoot, array $payload): void
{
    ignore_user_abort(true);
    @set_time_limit(0);

    $formats = vcAbuArchiveFormats();
    $format = strtolower(trim((string) ($payload['format'] ?? 'zip')));
    if ($format === '' || !isset($formats[$format])) {
        throw new RuntimeException('Unsupported backup format requested.', 422);
    }

    $formatMeta = $formats[$format];
    if (empty($formatMeta['supported'])) {
        throw new RuntimeException((string) ($formatMeta['note'] ?? 'This backup format is not available.'), 422);
    }

    $tempPath = vcAbuCreateArchive($projectRoot, $format, $formatMeta);
    $downloadName = vcAbuDownloadName($projectRoot, (string) ($formatMeta['extension'] ?? $format));

    try {
        vcAbuStreamFile($tempPath, (string) ($formatMeta['mime'] ?? 'application/octet-stream'), $downloadName);
    } finally {
        if (is_file($tempPath)) {
            @unlink($tempPath);
        }
    }
}

function vcAbuCreateArchive(string $projectRoot, string $format, array $formatMeta): string
{
    $tempDir = sys_get_temp_dir();
    if (!is_string($tempDir) || $tempDir === '' || !is_dir($tempDir)) {
        throw new RuntimeException('Temporary archive directory is not available on this server.', 500);
    }

    $tempBase = tempnam($tempDir, 'vcabu_');
    if ($tempBase === false) {
        throw new RuntimeException('Temporary archive file could not be created.', 500);
    }

    if (is_file($tempBase)) {
        @unlink($tempBase);
    }

    $archivePath = $tempBase . '.' . (string) ($formatMeta['extension'] ?? $format);

    if ($format === 'zip') {
        vcAbuCreateZipArchive($projectRoot, $archivePath);
        return $archivePath;
    }

    if ($format === 'tar') {
        vcAbuCreateTarArchive($projectRoot, $archivePath);
        return $archivePath;
    }

    throw new RuntimeException('Unsupported backup format requested.', 422);
}

function vcAbuCreateZipArchive(string $projectRoot, string $archivePath): void
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Zip archive support is not available on this server.', 500);
    }

    $zip = new ZipArchive();
    $opened = $zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    if ($opened !== true) {
        throw new RuntimeException('ZIP archive could not be created.', 500);
    }

    $archiveRoot = vcAbuRootLabel($projectRoot);
    $zip->addEmptyDir($archiveRoot);

    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($projectRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isLink()) {
                continue;
            }

            $absolutePath = $fileInfo->getPathname();
            $relativePath = vcAbuRelativePath($projectRoot, $absolutePath);
            if ($relativePath === '') {
                continue;
            }

            $entryName = $archiveRoot . '/' . $relativePath;
            if ($fileInfo->isDir()) {
                $zip->addEmptyDir(str_replace('\\', '/', $entryName));
                continue;
            }

            if ($fileInfo->isFile() && !$zip->addFile($absolutePath, str_replace('\\', '/', $entryName))) {
                throw new RuntimeException('ZIP archive could not include "' . $relativePath . '".', 500);
            }
        }
    } finally {
        $zip->close();
    }
}

function vcAbuCreateTarArchive(string $projectRoot, string $archivePath): void
{
    if (!class_exists('PharData')) {
        throw new RuntimeException('TAR archive support is not available on this server.', 500);
    }

    if (is_file($archivePath)) {
        @unlink($archivePath);
    }

    $archiveRoot = vcAbuRootLabel($projectRoot);

    try {
        $phar = new PharData($archivePath);
        $phar->addEmptyDir($archiveRoot);

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($projectRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isLink()) {
                continue;
            }

            $absolutePath = $fileInfo->getPathname();
            $relativePath = vcAbuRelativePath($projectRoot, $absolutePath);
            if ($relativePath === '') {
                continue;
            }

            $entryName = $archiveRoot . '/' . $relativePath;
            if ($fileInfo->isDir()) {
                $phar->addEmptyDir(str_replace('\\', '/', $entryName));
                continue;
            }

            if ($fileInfo->isFile()) {
                $phar->addFile($absolutePath, str_replace('\\', '/', $entryName));
            }
        }
    } catch (Throwable $exception) {
        if (is_file($archivePath)) {
            @unlink($archivePath);
        }

        throw new RuntimeException('TAR archive could not be created. ' . $exception->getMessage(), 500);
    }
}

function vcAbuRelativePath(string $projectRoot, string $absolutePath): string
{
    $normalizedRoot = rtrim(str_replace('\\', '/', $projectRoot), '/') . '/';
    $normalizedPath = str_replace('\\', '/', $absolutePath);
    if (strpos($normalizedPath, $normalizedRoot) !== 0) {
        return '';
    }

    return substr($normalizedPath, strlen($normalizedRoot));
}

function vcAbuDownloadName(string $projectRoot, string $extension): string
{
    return vcAbuRootLabel($projectRoot) . '-root-backup-' . gmdate('Ymd-His') . '.' . ltrim($extension, '.');
}

function vcAbuStreamFile(string $absolutePath, string $contentType, string $downloadName): void
{
    if (!is_file($absolutePath)) {
        throw new RuntimeException('Backup archive could not be found for download.', 500);
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $size = (int) filesize($absolutePath);
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $contentType);
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
    header('Content-Length: ' . $size);
    header('Content-Transfer-Encoding: binary');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: public');
    header('Expires: 0');

    $handle = fopen($absolutePath, 'rb');
    if ($handle === false) {
        throw new RuntimeException('Backup archive could not be opened for streaming.', 500);
    }

    try {
        while (!feof($handle)) {
            $chunk = fread($handle, 1048576);
            if ($chunk === false) {
                throw new RuntimeException('Backup archive could not be read during download.', 500);
            }

            echo $chunk;
            flush();
        }
    } finally {
        fclose($handle);
    }

    exit;
}

function vcAbuRenderDownloadError(Throwable $exception): void
{
    $status = (int) $exception->getCode();
    if ($status < 400 || $status > 599) {
        $status = 400;
    }

    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }

    echo $exception->getMessage();
    exit;
}

function vcAbuHumanSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }

    $units = array('KB', 'MB', 'GB', 'TB');
    $size = $bytes / 1024;
    $unitIndex = 0;

    while ($size >= 1024 && $unitIndex < count($units) - 1) {
        $size /= 1024;
        $unitIndex++;
    }

    return rtrim(rtrim(number_format($size, 2, '.', ''), '0'), '.') . ' ' . $units[$unitIndex];
}

function vcAbuHumanDate(string $value): string
{
    if ($value === '') {
        return '-';
    }

    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable $exception) {
        return $value;
    }

    return $date->format('d M Y, h:i A');
}
