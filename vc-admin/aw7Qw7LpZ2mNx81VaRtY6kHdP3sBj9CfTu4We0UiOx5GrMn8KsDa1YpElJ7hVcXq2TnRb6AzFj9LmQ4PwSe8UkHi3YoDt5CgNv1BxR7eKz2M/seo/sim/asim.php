<?php
declare(strict_types=1);

const VC_ASIM_MAX_UPLOAD_SIZE = 5242880;
const VC_ASIM_ALLOWED_EXTENSIONS = array('jpg', 'jpeg', 'png');

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAsimAdminRoot = realpath(dirname(__DIR__, 2));
$vcAsimProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcAsimAdminRoot === false || $vcAsimProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAsimSessionBootstrap = $vcAsimProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAsimSessionBootstrap)) {
    require_once $vcAsimSessionBootstrap;
}

require_once $vcAsimProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

$vcAsimAction = trim((string) ($_GET['action'] ?? ''));

if ($vcAsimAction !== '') {
    try {
        switch ($vcAsimAction) {
            case 'load':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAsimLoadPayload($vcAsimProjectRoot),
                    )
                );
                break;

            case 'upload':
                vcAsimRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'SEO image upload completed successfully.',
                        'data' => vcAsimUploadPayload($vcAsimProjectRoot),
                    )
                );
                break;

            case 'rename':
                vcAsimRequirePost();
                $vcAsimPayload = vcAsimPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'SEO image renamed successfully.',
                        'data' => vcAsimRenamePayload($vcAsimProjectRoot, $vcAsimPayload),
                    )
                );
                break;

            case 'delete':
                vcAsimRequirePost();
                $vcAsimPayload = vcAsimPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'SEO image deleted successfully.',
                        'data' => vcAsimDeletePayload($vcAsimProjectRoot, $vcAsimPayload),
                    )
                );
                break;

            default:
                throw new RuntimeException('Unknown action requested.', 404);
        }
    } catch (Throwable $exception) {
        $status = (int) $exception->getCode();
        if ($status < 400 || $status > 599) {
            $status = 400;
        }

        vc_json_response(
            array(
                'ok' => false,
                'message' => $exception->getMessage(),
            ),
            $status
        );
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcAsimPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.10) 0, rgba(14, 165, 233, 0) 25%),
        linear-gradient(180deg, #f5f8fd 0%, #edf4fb 100%);
    }

    .vcAsimPage,
    .vcAsimPage input,
    .vcAsimPage button,
    .vcAsimPage a {
      font-family: inherit;
    }

    .vcAsimPage code {
      display: inline;
      padding: 0;
      border: none;
      background: transparent;
      color: inherit;
      font-size: inherit;
      font-weight: inherit;
      box-shadow: none;
    }

    .vcAsimShell {
      display: grid;
      gap: 18px;
    }

    .vcAsimTop {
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

    .vcAsimTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcAsimCopy {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcAsimToolbar,
    .vcAsimFilterBar,
    .vcAsimCardActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAsimBtn {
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

    .vcAsimBtn:hover {
      color: #0f172a;
      text-decoration: none;
      border-color: rgba(14, 116, 144, 0.24);
      box-shadow: 0 14px 28px rgba(15, 23, 42, 0.09);
    }

    .vcAsimBtn.btn-primary,
    .vcAsimBtn.btn-success,
    .vcAsimBtn.btn-danger,
    .vcAsimBtn.btn-info {
      border-color: transparent;
    }

    .vcAsimBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcAsimBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcAsimBtn.btn-danger {
      background: #dc3545;
      color: #ffffff;
    }

    .vcAsimBtn.btn-info {
      background: #0ea5e9;
      color: #ffffff;
    }

    .vcAsimBtn.btn-primary:hover,
    .vcAsimBtn.btn-success:hover,
    .vcAsimBtn.btn-danger:hover,
    .vcAsimBtn.btn-info:hover {
      color: #ffffff;
    }

    .vcAsimBtn[disabled] {
      opacity: 0.55;
      cursor: not-allowed;
      pointer-events: none;
      box-shadow: none;
    }

    .vcAsimBtnIcon {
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

    .vcAsimPanel {
      border: 1px solid #dde6f0;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
      padding: 18px;
      display: grid;
      gap: 18px;
    }

    .vcAsimFilterBar {
      justify-content: space-between;
    }

    .vcAsimMeta {
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcAsimSearchWrap {
      width: 100%;
      max-width: 340px;
    }

    .vcAsimInput {
      width: 100%;
      border: 1px solid #d6e1ec;
      border-radius: 14px;
      background: #fbfdff;
      color: #0f172a;
      font-size: 13px;
      padding: 12px 14px;
      outline: none;
      transition: 0.18s ease;
    }

    .vcAsimInput:focus {
      border-color: #0ea5e9;
      box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
    }

    .vcAsimSearchInput {
      padding-right: 42px;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m21 21-4.35-4.35'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 14px center;
    }

    .vcAsimGrid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
    }

    .vcAsimCard {
      border: 1px solid #e2e8f0;
      border-radius: 18px;
      background: #ffffff;
      overflow: hidden;
      display: grid;
      gap: 0;
    }

    .vcAsimThumbWrap {
      aspect-ratio: 1.9 / 1;
      background: linear-gradient(180deg, #f8fbff 0%, #eef4fb 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      border-bottom: 1px solid #e8eef5;
    }

    .vcAsimThumb {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .vcAsimCardBody {
      padding: 14px;
      display: grid;
      gap: 10px;
    }

    .vcAsimCardTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 700;
      line-height: 1.35;
      word-break: break-word;
    }

    .vcAsimUrl {
      color: #2563eb;
      font-size: 12px;
      font-weight: 600;
      word-break: break-all;
      text-decoration: none;
    }

    .vcAsimUrl:hover {
      text-decoration: underline;
    }

    .vcAsimCardMeta {
      display: flex;
      align-items: center;
      gap: 8px 14px;
      flex-wrap: wrap;
      color: #64748b;
      font-size: 11px;
      line-height: 1.55;
    }

    .vcAsimCardActions .vcAsimBtn {
      min-height: 36px;
      padding: 0 12px;
      font-size: 12px;
    }

    .vcAsimEmpty {
      margin: 0;
      padding: 24px;
      border: 1px dashed #d7e4ef;
      border-radius: 16px;
      background: #f8fbff;
      color: #64748b;
      font-size: 12px;
      line-height: 1.65;
      text-align: center;
    }

    .vcAsimHiddenInput {
      display: none;
    }

    .vcAsimSwalPopup {
      width: min(24rem, calc(100vw - 24px));
      border-radius: 18px;
      padding: 1.1rem;
    }

    .vcAsimSwalTitle {
      font-size: 18px;
      line-height: 1.3;
      font-weight: 700;
    }

    .vcAsimSwalText {
      font-size: 13px;
      line-height: 1.6;
    }

    .vcAsimSwalBtn {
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

    .vcAsimSwalBtn.swal-cancel {
      background: #64748b;
    }

    .vcAsimSwalBtn.swal-confirm {
      background: #0d6efd;
    }

    @media (max-width: 1199px) {
      .vcAsimGrid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 767px) {
      .vcAsimGrid {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAsimToolbar,
      .vcAsimFilterBar,
      .vcAsimCardActions {
        width: 100%;
      }

      .vcAsimToolbar,
      .vcAsimFilterBar {
        justify-content: stretch;
      }

      .vcAsimBtn {
        width: 100%;
      }

      .vcAsimSearchWrap {
        max-width: none;
      }
    }
  </style>
</head>

<body class="vcAsimPage">
  <div class="container-scroller">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper"><br>
          <div class="vcAsimShell">
            <div class="vcAsimTop">
              <div>
                <h1 class="vcAsimTitle">SEO Images</h1>
              </div>

              <div class="vcAsimToolbar">
                <button type="button" class="vcAsimBtn btn btn-primary" id="vcAsimUploadBtn">
                  <svg viewBox="0 0 24 24" class="vcAsimBtnIcon" aria-hidden="true">
                    <path d="M12 16V4"></path>
                    <path d="m7 9 5-5 5 5"></path>
                    <path d="M20 16.5a3.5 3.5 0 0 1-3.5 3.5h-9A3.5 3.5 0 0 1 4 16.5"></path>
                  </svg>
                  Upload Images
                </button>
                <button type="button" class="vcAsimBtn" id="vcAsimReloadBtn">
                  <svg viewBox="0 0 24 24" class="vcAsimBtnIcon" aria-hidden="true">
                    <path d="M3 7v6h6"></path>
                    <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                  </svg>
                  Reload
                </button>
              </div>
            </div>

            <section class="vcAsimPanel">
              <div class="vcAsimFilterBar">
                <div class="vcAsimMeta" id="vcAsimMeta">Loading SEO images...</div>
                <div class="vcAsimSearchWrap">
                  <input type="text" class="vcAsimInput vcAsimSearchInput" id="vcAsimSearchInput" placeholder="Search by image name">
                </div>
              </div>

              <input type="file" class="vcAsimHiddenInput" id="vcAsimFileInput" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple>

              <div class="vcAsimGrid" id="vcAsimGrid">
                <p class="vcAsimEmpty">Loading images...</p>
              </div>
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
      const uploadButton = document.getElementById('vcAsimUploadBtn');
      const reloadButton = document.getElementById('vcAsimReloadBtn');
      const fileInput = document.getElementById('vcAsimFileInput');
      const searchInput = document.getElementById('vcAsimSearchInput');
      const meta = document.getElementById('vcAsimMeta');
      const grid = document.getElementById('vcAsimGrid');

      const state = {
        items: [],
        loading: false,
        uploading: false,
        search: '',
        directoryUrl: '/assets/img/seo/',
        absoluteDirectoryUrl: '',
        count: 0
      };

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function normalizeSearch(value) {
        return String(value || '').trim().toLowerCase();
      }

      function matchesSearch(item) {
        const query = normalizeSearch(state.search);
        if (query === '') {
          return true;
        }

        return String(item.name || '').toLowerCase().indexOf(query) !== -1;
      }

      function swalBase(options) {
        if (!window.Swal || typeof window.Swal.fire !== 'function') {
          return Promise.resolve({ isConfirmed: false, value: '' });
        }

        return window.Swal.fire(Object.assign({
          width: '24rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcAsimSwalPopup',
            title: 'vcAsimSwalTitle',
            htmlContainer: 'vcAsimSwalText',
            confirmButton: 'vcAsimSwalBtn swal-confirm',
            cancelButton: 'vcAsimSwalBtn swal-cancel'
          }
        }, options || {}));
      }

      function showSwal(message, tone, title) {
        const text = String(message || '').trim();
        if (text === '') {
          return Promise.resolve();
        }

        let icon = 'info';
        if (tone === 'success') {
          icon = 'success';
        } else if (tone === 'warning') {
          icon = 'warning';
        } else if (tone === 'error') {
          icon = 'error';
        }

        return swalBase({
          title: title || (tone === 'error' ? 'Action Failed' : 'Done'),
          text: text,
          icon: icon,
          confirmButtonText: 'OK'
        });
      }

      function refreshButtons() {
        const disabled = state.loading || state.uploading;
        uploadButton.disabled = disabled;
        reloadButton.disabled = disabled;
      }

      function updateMeta() {
        const visible = state.items.filter(matchesSearch).length;
        const folderLabel = state.absoluteDirectoryUrl || state.directoryUrl;
        meta.innerHTML = visible + ' of ' + state.count + ' SEO image(s).';
      }

      function renderGrid() {
        const items = state.items.filter(matchesSearch);

        if (items.length < 1) {
          grid.innerHTML = '<p class="vcAsimEmpty">' + (state.count > 0 ? 'No SEO image matched your search.' : 'No SEO images found. Upload a JPG or PNG image to start.') + '</p>';
          updateMeta();
          return;
        }

        grid.innerHTML = items.map(function (item) {
          return '' +
            '<article class="vcAsimCard" data-name="' + escapeHtml(item.name) + '">' +
              '<div class="vcAsimThumbWrap">' +
                '<img src="' + escapeHtml(item.url) + '" alt="' + escapeHtml(item.name) + '" class="vcAsimThumb">' +
              '</div>' +
              '<div class="vcAsimCardBody">' +
                '<div>' +
                  '<p class="vcAsimCardTitle">' + escapeHtml(item.name) + '</p>' +
                '</div>' +
                '<div class="vcAsimCardMeta">' +
                  '<span>' + escapeHtml(item.dimensions) + '</span>' +
                  '<span>' + escapeHtml(item.size_text) + '</span>' +
                  '<span>' + escapeHtml(item.updated_text) + '</span>' +
                '</div>' +
                '<div class="vcAsimCardActions">' +
                  '<a href="' + escapeHtml(item.url) + '" target="_blank" rel="noopener" class="vcAsimBtn btn btn-info">Open</a>' +
                  '<button type="button" class="vcAsimBtn" data-copy-url="' + escapeHtml(item.url) + '">Copy URL</button>' +
                  '<button type="button" class="vcAsimBtn" data-rename-image="' + escapeHtml(item.name) + '">Rename</button>' +
                  '<button type="button" class="vcAsimBtn btn btn-danger" data-delete-image="' + escapeHtml(item.name) + '">Delete</button>' +
                '</div>' +
              '</div>' +
            '</article>';
        }).join('');

        updateMeta();
      }

      function applyData(data, message) {
        state.items = Array.isArray(data && data.items) ? data.items : [];
        state.count = Number(data && data.count ? data.count : 0);
        state.directoryUrl = String(data && data.directory_url ? data.directory_url : '/assets/img/seo/');
        state.absoluteDirectoryUrl = String(data && data.absolute_directory_url ? data.absolute_directory_url : '');
        renderGrid();

        if (message) {
          showSwal(message, 'success');
        }
      }

      async function request(action, options) {
        const settings = Object.assign({
          method: 'GET',
          body: null,
          formData: null
        }, options || {});

        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('action', action);

        const fetchOptions = {
          method: settings.method
        };

        if (settings.formData instanceof FormData) {
          fetchOptions.body = settings.formData;
        } else if (settings.body) {
          fetchOptions.headers = { 'Content-Type': 'application/json' };
          fetchOptions.body = JSON.stringify(settings.body);
        }

        let response;

        try {
          response = await fetch(url.toString(), fetchOptions);
        } catch (error) {
          throw new Error('SEO image manager endpoint could not be reached.');
        }

        const raw = await response.text();
        let data = null;

        try {
          data = raw === '' ? null : JSON.parse(raw);
        } catch (error) {
          const plain = raw
            .replace(/<script[\s\S]*?<\/script>/gi, ' ')
            .replace(/<style[\s\S]*?<\/style>/gi, ' ')
            .replace(/<[^>]+>/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
          throw new Error(plain || 'Request failed.');
        }

        if (!response.ok || !data || !data.ok) {
          throw new Error(data && data.message ? data.message : 'Request failed.');
        }

        return data;
      }

      async function loadImages(successMessage) {
        state.loading = true;
        refreshButtons();

        try {
          const response = await request('load');
          applyData(response.data || {}, successMessage || '');
        } catch (error) {
          showSwal(error.message || 'Could not load SEO images.', 'error');
        } finally {
          state.loading = false;
          refreshButtons();
        }
      }

      async function uploadSelectedFiles() {
        const files = fileInput.files ? Array.prototype.slice.call(fileInput.files) : [];
        if (files.length < 1) {
          return;
        }

        const formData = new FormData();
        files.forEach(function (file) {
          formData.append('images[]', file);
        });

        state.uploading = true;
        refreshButtons();

        try {
          const response = await request('upload', {
            method: 'POST',
            formData: formData
          });
          applyData(response.data || {}, response.message || 'SEO image upload completed successfully.');
        } catch (error) {
          showSwal(error.message || 'Could not upload SEO images.', 'error');
        } finally {
          state.uploading = false;
          fileInput.value = '';
          refreshButtons();
        }
      }

      async function renameImage(name) {
        const result = await swalBase({
          title: 'Rename SEO Image',
          input: 'text',
          inputValue: String(name || ''),
          inputLabel: 'New file name',
          inputPlaceholder: 'example-image.jpg',
          showCancelButton: true,
          confirmButtonText: 'Rename',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          focusCancel: true,
          preConfirm: function (value) {
            if (String(value || '').trim() === '') {
              window.Swal.showValidationMessage('A file name is required.');
              return false;
            }
            return value;
          }
        });

        if (!result || !result.isConfirmed) {
          return;
        }

        try {
          const response = await request('rename', {
            method: 'POST',
            body: {
              name: name,
              new_name: result.value
            }
          });
          applyData(response.data || {}, response.message || 'SEO image renamed successfully.');
        } catch (error) {
          showSwal(error.message || 'Could not rename SEO image.', 'error');
        }
      }

      async function deleteImage(name) {
        const result = await swalBase({
          title: 'Delete SEO Image?',
          text: 'This will permanently remove "' + String(name || '') + '" from /assets/img/seo/.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Delete',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          focusCancel: true
        });

        if (!result || !result.isConfirmed) {
          return;
        }

        try {
          const response = await request('delete', {
            method: 'POST',
            body: {
              name: name
            }
          });
          applyData(response.data || {}, response.message || 'SEO image deleted successfully.');
        } catch (error) {
          showSwal(error.message || 'Could not delete SEO image.', 'error');
        }
      }

      async function copyUrl(url) {
        const value = String(url || '').trim();
        if (value === '') {
          return;
        }

        try {
          if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            await navigator.clipboard.writeText(value);
          } else {
            const field = document.createElement('textarea');
            field.value = value;
            field.setAttribute('readonly', 'readonly');
            field.style.position = 'absolute';
            field.style.left = '-9999px';
            document.body.appendChild(field);
            field.select();
            document.execCommand('copy');
            document.body.removeChild(field);
          }

          showSwal('Image URL copied to clipboard.', 'success');
        } catch (error) {
          showSwal('Image URL could not be copied automatically. Copy it manually from the card link.', 'warning', 'Copy Failed');
        }
      }

      uploadButton.addEventListener('click', function () {
        if (!uploadButton.disabled) {
          fileInput.click();
        }
      });

      reloadButton.addEventListener('click', function () {
        loadImages('SEO images reloaded from folder.');
      });

      fileInput.addEventListener('change', function () {
        uploadSelectedFiles();
      });

      searchInput.addEventListener('input', function () {
        state.search = searchInput.value;
        renderGrid();
      });

      grid.addEventListener('click', function (event) {
        const copyButton = event.target.closest('[data-copy-url]');
        if (copyButton) {
          copyUrl(copyButton.getAttribute('data-copy-url') || '');
          return;
        }

        const renameButton = event.target.closest('[data-rename-image]');
        if (renameButton) {
          renameImage(renameButton.getAttribute('data-rename-image') || '');
          return;
        }

        const deleteButton = event.target.closest('[data-delete-image]');
        if (deleteButton) {
          deleteImage(deleteButton.getAttribute('data-delete-image') || '');
        }
      });

      loadImages();
    })();
  </script>
</body>

</html>
<?php
function vcAsimRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcAsimPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);

        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcAsimDirectory(string $projectRoot): string
{
    return $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'seo';
}

function vcAsimDirectoryUrl(): string
{
    return '/assets/img/seo/';
}

function vcAsimAbsoluteDirectoryUrl(): string
{
    $siteUrl = defined('SITE_URL') ? (string) SITE_URL : '';
    if ($siteUrl === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $siteUrl = $scheme . '://' . $host;
    }

    return rtrim($siteUrl, '/') . vcAsimDirectoryUrl();
}

function vcAsimEnsureDirectory(string $projectRoot): string
{
    $directory = vcAsimDirectory($projectRoot);

    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('SEO image folder could not be created.', 500);
    }

    $realDirectory = realpath($directory);
    if ($realDirectory === false || !is_dir($realDirectory)) {
        throw new RuntimeException('SEO image folder could not be resolved.', 500);
    }

    if (!is_readable($realDirectory)) {
        throw new RuntimeException('SEO image folder is not readable.', 500);
    }

    return $realDirectory;
}

function vcAsimLoadPayload(string $projectRoot): array
{
    $directory = vcAsimEnsureDirectory($projectRoot);

    return array(
        'directory' => $directory,
        'directory_url' => vcAsimDirectoryUrl(),
        'absolute_directory_url' => vcAsimAbsoluteDirectoryUrl(),
        'count' => count(vcAsimListImages($projectRoot)),
        'items' => vcAsimListImages($projectRoot),
    );
}

function vcAsimUploadPayload(string $projectRoot): array
{
    $directory = vcAsimEnsureDirectory($projectRoot);
    if (!is_writable($directory)) {
        throw new RuntimeException('SEO image folder is not writable.', 500);
    }

    $entries = vcAsimUploadedEntries($_FILES['images'] ?? null);
    if (count($entries) < 1) {
        throw new RuntimeException('No image file was uploaded.', 422);
    }

    foreach ($entries as $entry) {
        vcAsimStoreUploadedFile($directory, $entry);
    }

    return vcAsimLoadPayload($projectRoot);
}

function vcAsimRenamePayload(string $projectRoot, array $payload): array
{
    $directory = vcAsimEnsureDirectory($projectRoot);
    if (!is_writable($directory)) {
        throw new RuntimeException('SEO image folder is not writable.', 500);
    }

    $name = vcAsimResolveExistingName($projectRoot, (string) ($payload['name'] ?? ''));
    $newName = (string) ($payload['new_name'] ?? '');
    vcAsimRenameImage($directory, $name, $newName);

    return vcAsimLoadPayload($projectRoot);
}

function vcAsimDeletePayload(string $projectRoot, array $payload): array
{
    $directory = vcAsimEnsureDirectory($projectRoot);
    if (!is_writable($directory)) {
        throw new RuntimeException('SEO image folder is not writable.', 500);
    }

    $name = vcAsimResolveExistingName($projectRoot, (string) ($payload['name'] ?? ''));
    vcAsimDeleteImage($directory, $name);

    return vcAsimLoadPayload($projectRoot);
}

function vcAsimListImages(string $projectRoot): array
{
    $directory = vcAsimEnsureDirectory($projectRoot);
    $entries = scandir($directory);
    if ($entries === false) {
        throw new RuntimeException('SEO image folder could not be read.', 500);
    }

    $items = array();
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..' || !vcAsimIsAllowedImage($entry)) {
            continue;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $entry;
        if (!is_file($path)) {
            continue;
        }

        $items[] = vcAsimImageMeta($projectRoot, $entry, $path);
    }

    usort(
        $items,
        static function (array $left, array $right): int {
            $leftName = strtolower((string) ($left['name'] ?? ''));
            $rightName = strtolower((string) ($right['name'] ?? ''));

            $leftOg = strpos($leftName, 'og-image') === 0;
            $rightOg = strpos($rightName, 'og-image') === 0;

            if ($leftOg && !$rightOg) {
                return -1;
            }

            if ($rightOg && !$leftOg) {
                return 1;
            }

            return strcmp($leftName, $rightName);
        }
    );

    return $items;
}

function vcAsimImageMeta(string $projectRoot, string $name, string $path): array
{
    $dimensions = vcAsimDimensions($path);
    $timestamp = (int) filemtime($path);

    return array(
        'name' => $name,
        'url' => vcAsimAbsoluteUrl($name),
        'relative_url' => vcAsimDirectoryUrl() . $name,
        'size' => (int) filesize($path),
        'size_text' => vcAsimHumanSize((int) filesize($path)),
        'dimensions' => $dimensions['text'],
        'width' => $dimensions['width'],
        'height' => $dimensions['height'],
        'updated_at' => gmdate('c', $timestamp),
        'updated_text' => $timestamp > 0 ? gmdate('Y-m-d H:i', $timestamp) : '-',
    );
}

function vcAsimUploadedEntries($fileField): array
{
    if (!is_array($fileField) || !isset($fileField['name'])) {
        return array();
    }

    $names = $fileField['name'];
    $tmpNames = $fileField['tmp_name'] ?? array();
    $sizes = $fileField['size'] ?? array();
    $errors = $fileField['error'] ?? array();

    if (!is_array($names)) {
        return array(
            array(
                'name' => (string) $names,
                'tmp_name' => (string) $tmpNames,
                'size' => (int) $sizes,
                'error' => (int) $errors,
            ),
        );
    }

    $entries = array();
    foreach ($names as $index => $name) {
        $entries[] = array(
            'name' => (string) $name,
            'tmp_name' => (string) ($tmpNames[$index] ?? ''),
            'size' => (int) ($sizes[$index] ?? 0),
            'error' => (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE),
        );
    }

    return $entries;
}

function vcAsimStoreUploadedFile(string $directory, array $entry): string
{
    $uploadError = (int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError !== UPLOAD_ERR_OK) {
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('No image file was uploaded.', 422);
        }

        throw new RuntimeException('One of the image uploads failed.', 400);
    }

    $originalName = trim((string) ($entry['name'] ?? ''));
    $tmpName = (string) ($entry['tmp_name'] ?? '');
    $size = (int) ($entry['size'] ?? 0);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('Invalid uploaded image detected.', 400);
    }

    if (!in_array($extension, VC_ASIM_ALLOWED_EXTENSIONS, true)) {
        throw new RuntimeException('Only JPG and PNG files can be uploaded here.', 422);
    }

    if ($size <= 0 || $size > VC_ASIM_MAX_UPLOAD_SIZE) {
        throw new RuntimeException('Each SEO image must be smaller than ' . vcAsimHumanSize(VC_ASIM_MAX_UPLOAD_SIZE) . '.', 422);
    }

    vcAsimValidateUploadedImage($tmpName, $extension);

    $safeBase = vcAsimSafeUploadBase(pathinfo($originalName, PATHINFO_FILENAME));
    $targetName = vcAsimUniqueName($directory, $safeBase, $extension);
    $targetPath = $directory . DIRECTORY_SEPARATOR . $targetName;

    if (!move_uploaded_file($tmpName, $targetPath)) {
        throw new RuntimeException('Uploaded SEO image could not be stored.', 500);
    }

    return $targetName;
}

function vcAsimValidateUploadedImage(string $tmpName, string $extension): void
{
    $mimeType = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mimeType = (string) finfo_file($finfo, $tmpName);
            finfo_close($finfo);
        }
    }

    $allowedMimes = vcAsimAllowedMimeTypes()[$extension] ?? array();
    $sizeData = @getimagesize($tmpName);

    if (($mimeType !== '' && in_array($mimeType, $allowedMimes, true)) || is_array($sizeData)) {
        return;
    }

    throw new RuntimeException('The uploaded file is not a valid image.', 422);
}

function vcAsimAllowedMimeTypes(): array
{
    return array(
        'jpg' => array('image/jpeg'),
        'jpeg' => array('image/jpeg'),
        'png' => array('image/png'),
    );
}

function vcAsimSafeUploadBase(string $value): string
{
    $value = trim($value);
    $value = preg_replace('/[^A-Za-z0-9._-]+/', '-', $value) ?: '';
    $value = trim($value, '-._');

    return $value === '' ? 'seo-image' : $value;
}

function vcAsimUniqueName(string $directory, string $baseName, string $extension): string
{
    $candidate = $baseName . '.' . $extension;
    $counter = 2;

    while (file_exists($directory . DIRECTORY_SEPARATOR . $candidate)) {
        $candidate = $baseName . '-' . $counter . '.' . $extension;
        $counter++;
    }

    return $candidate;
}

function vcAsimResolveExistingName(string $projectRoot, string $value): string
{
    $name = vcAsimSafeName($value, true);
    if ($name === '') {
        throw new RuntimeException('A valid image file name is required.', 422);
    }

    if (!vcAsimIsAllowedImage($name)) {
        throw new RuntimeException('Only JPG and PNG SEO images can be managed here.', 422);
    }

    $directory = vcAsimEnsureDirectory($projectRoot);
    $path = $directory . DIRECTORY_SEPARATOR . $name;

    if (!is_file($path)) {
        throw new RuntimeException('Requested SEO image could not be found.', 404);
    }

    return $name;
}

function vcAsimRenameImage(string $directory, string $name, string $newName): string
{
    $sourcePath = $directory . DIRECTORY_SEPARATOR . $name;
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $baseName = trim((string) preg_replace('/\s+/u', ' ', $newName));

    if ($baseName === '') {
        throw new RuntimeException('A new file name is required.', 422);
    }

    $baseName = vcAsimSafeName($baseName, true);
    if ($baseName === '') {
        throw new RuntimeException('The new file name is not valid.', 422);
    }

    $targetExtension = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
    if ($targetExtension === '') {
        $finalName = $baseName . '.' . $extension;
    } else {
        if ($targetExtension !== $extension) {
            throw new RuntimeException('File extension cannot be changed during rename.', 422);
        }

        $finalName = $baseName;
    }

    if (!vcAsimIsAllowedImage($finalName)) {
        throw new RuntimeException('Only JPG and PNG SEO images can be used.', 422);
    }

    if (strcasecmp($finalName, $name) === 0) {
        return $name;
    }

    $targetPath = $directory . DIRECTORY_SEPARATOR . $finalName;
    if (file_exists($targetPath)) {
        throw new RuntimeException('Another SEO image already uses that file name.', 409);
    }

    if (!@rename($sourcePath, $targetPath)) {
        throw new RuntimeException('SEO image could not be renamed.', 500);
    }

    return $finalName;
}

function vcAsimDeleteImage(string $directory, string $name): void
{
    $path = $directory . DIRECTORY_SEPARATOR . $name;

    if (!@unlink($path)) {
        throw new RuntimeException('SEO image could not be deleted.', 500);
    }
}

function vcAsimAbsoluteUrl(string $name): string
{
    return rtrim(vcAsimAbsoluteDirectoryUrl(), '/') . '/' . rawurlencode($name);
}

function vcAsimIsAllowedImage(string $name): bool
{
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    return in_array($extension, VC_ASIM_ALLOWED_EXTENSIONS, true);
}

function vcAsimSafeName(string $value, bool $allowDot): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    $value = str_replace(array('\\', '/', "\0"), '', $value);
    $pattern = $allowDot ? '/[^A-Za-z0-9._ -]/' : '/[^A-Za-z0-9_ -]/';
    $value = preg_replace($pattern, '', $value) ?: '';

    return trim($value, '. ');
}

function vcAsimDimensions(string $path): array
{
    $imageSize = @getimagesize($path);
    if (!is_array($imageSize)) {
        return array(
            'width' => 0,
            'height' => 0,
            'text' => '-',
        );
    }

    $width = (int) ($imageSize[0] ?? 0);
    $height = (int) ($imageSize[1] ?? 0);

    return array(
        'width' => $width,
        'height' => $height,
        'text' => $width > 0 && $height > 0 ? $width . ' x ' . $height : '-',
    );
}

function vcAsimHumanSize(int $bytes): string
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
?>
