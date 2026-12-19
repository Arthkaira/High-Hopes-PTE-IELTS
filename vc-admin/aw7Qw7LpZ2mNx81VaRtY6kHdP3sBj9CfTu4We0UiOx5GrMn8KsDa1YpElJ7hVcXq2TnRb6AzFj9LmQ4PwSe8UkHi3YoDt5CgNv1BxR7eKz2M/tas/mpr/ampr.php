<?php
declare(strict_types=1);

const VC_AMPR_PAGE_NAME_MAX = 191;

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAmprAdminRoot = realpath(dirname(__DIR__, 3));
$vcAmprProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcAmprAdminRoot === false || $vcAmprProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAmprSessionBootstrap = $vcAmprProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAmprSessionBootstrap)) {
    require_once $vcAmprSessionBootstrap;
}

require_once $vcAmprProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

vcAmprEnsureTable();

$vcAmprAction = trim((string) ($_GET['action'] ?? ''));

if ($vcAmprAction !== '') {
    try {
        switch ($vcAmprAction) {
            case 'list':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAmprListPayload($vcAmprProjectRoot),
                    )
                );
                break;

            case 'scan':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => array(
                            'rows' => vcAmprScanSuggestions($vcAmprProjectRoot),
                        ),
                    )
                );
                break;

            case 'save':
                vcAmprRequirePost();
                $vcAmprPayload = vcAmprPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'Mapping saved successfully.',
                        'row' => vcAmprSaveMapping($vcAmprProjectRoot, $vcAmprPayload),
                    )
                );
                break;

            case 'delete':
                vcAmprRequirePost();
                $vcAmprPayload = vcAmprPayload();
                vcAmprDeleteMapping((int) ($vcAmprPayload['id'] ?? 0));
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'Mapping deleted successfully.',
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
  <?php require_once $vcAmprAdminRoot . '/vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcAmprPage .content-wrapper {
      background: linear-gradient(180deg, #f5f7fb 0%, #eef3f9 100%);
    }

    .vcAmprShell {
      display: grid;
      gap: 18px;
    }

    .vcAmprTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .vcAmprTitle {
      margin: 0;
      color: #0f172a;
      font-size: 24px;
      font-weight: 700;
      line-height: 1.15;
    }

    .vcAmprCopy {
      margin: 8px 0 0;
      max-width: 78ch;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    .vcAmprTools {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAmprBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 40px;
      padding: 0 14px;
      border-radius: 12px;
      border: 1px solid #dbe4ef;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      font-weight: 600;
      transition: 0.18s ease;
    }

    .vcAmprBtn:hover {
      color: #083f88;
      border-color: rgba(8, 63, 136, 0.2);
      box-shadow: 0 10px 24px rgba(8, 63, 136, 0.08);
    }

    .vcAmprBtn.btn-primary,
    .vcAmprBtn.btn-success {
      color: #ffffff;
      border-color: transparent;
    }

    .vcAmprBtn.btn-primary {
      background: #0d6efd;
      box-shadow: 0 10px 22px rgba(13, 110, 253, 0.18);
    }

    .vcAmprBtn.btn-success {
      background: #198754;
      box-shadow: 0 10px 22px rgba(25, 135, 84, 0.18);
    }

    .vcAmprBtn.btn-primary:hover,
    .vcAmprBtn.btn-success:hover {
      color: #ffffff;
      border-color: transparent;
    }

    .vcAmprBtn.btn-primary:hover {
      background: #0b5ed7;
      box-shadow: 0 12px 24px rgba(13, 110, 253, 0.22);
    }

    .vcAmprBtn.btn-success:hover {
      background: #157347;
      box-shadow: 0 12px 24px rgba(25, 135, 84, 0.22);
    }

    .vcAmprBtn[disabled] {
      opacity: 0.6;
      cursor: not-allowed;
      box-shadow: none;
    }

    .vcAmprStats {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
    }

    .vcAmprStatCard,
    .vcAmprPanel {
      border: 1px solid #dde5f0;
      border-radius: 18px;
      background: #ffffff;
      box-shadow: 0 16px 36px rgba(15, 23, 42, 0.05);
    }

    .vcAmprStatCard {
      padding: 18px;
    }

    .vcAmprStatLabel {
      margin: 0 0 8px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }

    .vcAmprStatValue {
      margin: 0;
      color: #0f172a;
      font-size: 22px;
      font-weight: 700;
      line-height: 1.1;
    }

    .vcAmprPanel {
      padding: 18px;
      display: grid;
      gap: 16px;
    }

    .vcAmprTableWrap {
      border: 1px solid #dfe8f2;
      border-radius: 18px;
      overflow: hidden;
      background: #ffffff;
    }

    .vcAmprTableScroller {
      overflow: auto;
    }

    .vcAmprTable {
      width: 100%;
      min-width: 1180px;
      border-collapse: collapse;
    }

    .vcAmprTable thead th {
      padding: 14px 16px;
      background: #f8fbff;
      border-bottom: 1px solid #e4ebf4;
      color: #475569;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      white-space: nowrap;
    }

    .vcAmprTable tbody td {
      padding: 14px 16px;
      border-bottom: 1px solid #edf2f7;
      vertical-align: top;
      background: #ffffff;
    }

    .vcAmprTable tbody tr:hover td {
      background: #fbfdff;
    }

    .vcAmprField {
      width: 100%;
      min-height: 42px;
      padding: 0 13px;
      border-radius: 12px;
      border: 1px solid #d9e2ee;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      box-shadow: none;
    }

    .vcAmprField:focus {
      outline: none;
      border-color: rgba(8, 63, 136, 0.28);
      box-shadow: 0 0 0 4px rgba(8, 63, 136, 0.08);
    }

    .vcAmprField[disabled] {
      background: #f8fafc;
      color: #64748b;
      cursor: not-allowed;
    }

    .vcAmprPageCell {
      min-width: 240px;
      display: block;
    }

    .vcAmprActionCell {
      min-width: 170px;
    }

    .vcAmprActionStack {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .vcAmprActionBtn {
      width: 38px;
      height: 38px;
      padding: 0;
      border-radius: 10px;
      border: 1px solid #dbe4ef;
      background: #ffffff;
      color: #0f172a;
      font-size: 16px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: 0.18s ease;
    }

    .vcAmprActionBtn.btn-primary,
    .vcAmprActionBtn.btn-info,
    .vcAmprActionBtn.btn-warning,
    .vcAmprActionBtn.btn-danger,
    .vcAmprActionBtn.btn-success {
      color: #ffffff;
      border-color: transparent;
    }

    .vcAmprActionBtn.btn-primary {
      background: #0d6efd;
    }

    .vcAmprActionBtn.btn-info {
      background: #0dcaf0;
    }

    .vcAmprActionBtn.btn-warning {
      background: #ffc107;
      color: #212529;
    }

    .vcAmprActionBtn.btn-danger {
      background: #dc3545;
    }

    .vcAmprActionBtn.btn-success {
      background: #198754;
    }

    .vcAmprActionBtn.btn-primary:hover,
    .vcAmprActionBtn.btn-info:hover,
    .vcAmprActionBtn.btn-warning:hover,
    .vcAmprActionBtn.btn-danger:hover,
    .vcAmprActionBtn.btn-success:hover {
      border-color: transparent;
      box-shadow: 0 8px 18px rgba(15, 23, 42, 0.14);
    }

    .vcAmprActionBtn.btn-primary:hover {
      background: #0b5ed7;
      color: #ffffff;
    }

    .vcAmprActionBtn.btn-info:hover {
      background: #31d2f2;
      color: #ffffff;
    }

    .vcAmprActionBtn.btn-warning:hover {
      background: #ffca2c;
      color: #212529;
    }

    .vcAmprActionBtn.btn-danger:hover {
      background: #bb2d3b;
      color: #ffffff;
    }

    .vcAmprActionBtn.btn-success:hover {
      background: #157347;
      color: #ffffff;
    }

    .vcAmprEmpty {
      padding: 42px 20px;
      text-align: center;
      color: #64748b;
      font-size: 14px;
    }

    .vcAmprEmpty strong {
      display: block;
      margin-bottom: 6px;
      color: #0f172a;
      font-size: 15px;
    }

    .vcAmprToast {
      position: fixed;
      right: 24px;
      bottom: 24px;
      z-index: 1080;
      min-width: 260px;
      max-width: 380px;
      padding: 14px 16px;
      border-radius: 14px;
      background: #ffffff;
      color: #0f172a;
      border: 1px solid #dbe4ef;
      box-shadow: 0 20px 48px rgba(15, 23, 42, 0.16);
      transform: translateY(16px);
      opacity: 0;
      pointer-events: none;
      transition: 0.18s ease;
    }

    .vcAmprToast.is-visible {
      transform: translateY(0);
      opacity: 1;
    }

    .vcAmprToast.is-success {
      border-color: rgba(34, 197, 94, 0.28);
    }

    .vcAmprToast.is-error {
      border-color: rgba(220, 38, 38, 0.28);
    }

    .vcAmprSwalPopup {
      width: min(24rem, calc(100vw - 24px));
      padding: 1.15rem;
      border-radius: 18px;
    }

    .vcAmprSwalTitle {
      font-size: 20px;
      line-height: 1.25;
    }

    .vcAmprSwalText {
      font-size: 14px;
      line-height: 1.6;
    }

    .vcAmprSwalBtn {
      min-width: 100px;
      min-height: 40px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      margin: 0 4px;
    }

    @media (max-width: 1199px) {
      .vcAmprStats {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 767px) {
      .vcAmprTools {
        width: 100%;
      }

      .vcAmprBtn {
        width: 100%;
      }

      .vcAmprToast {
        left: 16px;
        right: 16px;
        min-width: 0;
        max-width: none;
      }
    }
  </style>
</head>

<body>
  <div class="container-scroller vcAmprPage">
    <?php require_once $vcAmprAdminRoot . '/vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once $vcAmprAdminRoot . '/vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcAmprShell">
            <section class="vcAmprTop">
              <div>
                <h1 class="vcAmprTitle">Auto Mapping</h1>
                <p class="vcAmprCopy">Map each website page to SEO, Schema &amp; Body file.</p>
              </div>
              <div class="vcAmprTools">
                <button type="button" class="vcAmprBtn" id="vcAmprRefresh"><i class="mdi mdi-refresh"></i> Refresh</button>
                <button type="button" class="vcAmprBtn" id="vcAmprAdd"><i class="mdi mdi-plus-circle-outline"></i> Add Mapping</button>
                <button type="button" class="vcAmprBtn btn-primary" id="vcAmprScan"><i class="mdi mdi-auto-fix"></i> Mapping with AI</button>
                <button type="button" class="vcAmprBtn btn-success" id="vcAmprSaveAll"><i class="mdi mdi-content-save-outline"></i> Save All Drafts</button>
              </div>
            </section>

            <section class="vcAmprStats">
              <article class="vcAmprStatCard">
                <p class="vcAmprStatLabel">Total Mappings</p>
                <h2 class="vcAmprStatValue" id="vcAmprStatTotal">0</h2>
              </article>
              <article class="vcAmprStatCard">
                <p class="vcAmprStatLabel">Locked</p>
                <h2 class="vcAmprStatValue" id="vcAmprStatLocked">0</h2>
              </article>
              <article class="vcAmprStatCard">
                <p class="vcAmprStatLabel">Unlocked</p>
                <h2 class="vcAmprStatValue" id="vcAmprStatUnlocked">0</h2>
              </article>
            </section>

            <section class="vcAmprPanel">
              <div class="vcAmprTableWrap">
                <div class="vcAmprTableScroller">
                  <table class="vcAmprTable">
                    <thead>
                      <tr>
                        <th>Page Name</th>
                        <th>SEO</th>
                        <th>Schema</th>
                        <th>Body</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody id="vcAmprTableBody"></tbody>
                  </table>
                </div>
              </div>
            </section>
          </div>
        </div>

        <?php require_once $vcAmprAdminRoot . '/vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <div class="vcAmprToast" id="vcAmprToast"></div>

  <?php require_once $vcAmprAdminRoot . '/vc-includes/vc-fLnk.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    (function () {
      const endpoint = <?= json_encode(strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') ?: '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
      const refreshButton = document.getElementById('vcAmprRefresh');
      const addButton = document.getElementById('vcAmprAdd');
      const scanButton = document.getElementById('vcAmprScan');
      const saveAllButton = document.getElementById('vcAmprSaveAll');
      const tableBody = document.getElementById('vcAmprTableBody');
      const statTotal = document.getElementById('vcAmprStatTotal');
      const statLocked = document.getElementById('vcAmprStatLocked');
      const statUnlocked = document.getElementById('vcAmprStatUnlocked');
      const toast = document.getElementById('vcAmprToast');

      const state = {
        rows: [],
        options: {
          seo: [],
          schema: [],
          body: []
        },
        stats: {
          total: 0,
          locked: 0,
          unlocked: 0
        },
        nextClientId: 1,
        toastTimer: null,
        isBusy: false
      };

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function buildUrl(action) {
        const url = new URL(endpoint, window.location.origin);
        url.searchParams.set('action', action);
        return url.toString();
      }

      function request(action, options) {
        const settings = options || {};
        return fetch(buildUrl(action), {
          method: settings.method || 'GET',
          headers: settings.body ? {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          } : {
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: settings.body ? JSON.stringify(settings.body) : undefined,
          credentials: 'same-origin'
        }).then(function (response) {
          return response.json().catch(function () {
            return { ok: false, message: 'Invalid server response.' };
          }).then(function (payload) {
            if (!response.ok || !payload.ok) {
              throw new Error(payload && payload.message ? payload.message : 'Request failed.');
            }
            return payload;
          });
        });
      }

      function showToast(message, tone) {
        toast.textContent = message || '';
        toast.className = 'vcAmprToast is-visible';
        if (tone) {
          toast.classList.add('is-' + tone);
        }

        window.clearTimeout(state.toastTimer);
        state.toastTimer = window.setTimeout(function () {
          toast.className = 'vcAmprToast';
        }, 3200);
      }

      function setBusy(isBusy) {
        state.isBusy = isBusy;
        refreshButton.disabled = isBusy;
        addButton.disabled = isBusy;
        scanButton.disabled = isBusy;
        saveAllButton.disabled = isBusy;
      }

      function swalBase(options) {
        return window.Swal.fire(Object.assign({
          width: '24rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcAmprSwalPopup',
            title: 'vcAmprSwalTitle',
            htmlContainer: 'vcAmprSwalText',
            confirmButton: 'vcAmprSwalBtn',
            cancelButton: 'vcAmprSwalBtn'
          }
        }, options || {}));
      }

      function confirmDialog(title, text, confirmText, tone) {
        return swalBase({
          title: title,
          text: text,
          icon: tone || 'warning',
          showCancelButton: true,
          confirmButtonText: confirmText,
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          confirmButtonColor: tone === 'error' ? '#dc2626' : '#083f88',
          cancelButtonColor: '#64748b',
          focusCancel: true
        }).then(function (result) {
          return !!(result && result.isConfirmed);
        });
      }

      function nextClientId() {
        const value = 'row-' + state.nextClientId;
        state.nextClientId += 1;
        return value;
      }

      function normalizedRow(row) {
        return {
          id: Number(row && row.id ? row.id : 0),
          page_name: String(row && row.page_name ? row.page_name : ''),
          seo: String(row && row.seo ? row.seo : ''),
          schema: String(row && row.schema ? row.schema : ''),
          body: String(row && row.body ? row.body : ''),
          status: String(row && row.status ? row.status : 'unlocked') === 'locked' ? 'locked' : 'unlocked',
          match_key: String(row && row.match_key ? row.match_key : ''),
          client_id: String(row && row.client_id ? row.client_id : nextClientId())
        };
      }

      function blankRow() {
        return normalizedRow({
          id: 0,
          page_name: '',
          seo: '',
          schema: '',
          body: '',
          status: 'unlocked',
          match_key: ''
        });
      }

      function updateStats() {
        statTotal.textContent = String(state.stats.total || 0);
        statLocked.textContent = String(state.stats.locked || 0);
        statUnlocked.textContent = String(state.stats.unlocked || 0);
      }

      function lockedByOther(type, value, row) {
        if (!value) {
          return false;
        }

        return state.rows.some(function (other) {
          return other.client_id !== row.client_id && other.status === 'locked' && other[type] === value;
        });
      }

      function buildSelect(type, row) {
        const currentValue = row[type] || '';
        const values = (state.options[type] || []).slice();

        if (currentValue !== '' && values.indexOf(currentValue) === -1) {
          values.unshift(currentValue);
        }

        const disabled = row.status === 'locked' ? ' disabled' : '';
        const options = ['<option value="">Select file</option>'];

        values.forEach(function (value) {
          const reserved = lockedByOther(type, value, row);
          const selected = value === currentValue ? ' selected' : '';
          const optionDisabled = reserved && value !== currentValue ? ' disabled' : '';
          const label = reserved && value !== currentValue ? value + ' (Locked)' : value;
          options.push('<option value="' + escapeHtml(value) + '"' + selected + optionDisabled + '>' + escapeHtml(label) + '</option>');
        });

        return '<select class="vcAmprField" data-field="' + escapeHtml(type) + '" data-client="' + escapeHtml(row.client_id) + '"' + disabled + '>' + options.join('') + '</select>';
      }

      function renderTable() {
        if (!state.rows.length) {
          tableBody.innerHTML = '<tr><td colspan="5"><div class="vcAmprEmpty"><strong>No mappings yet</strong>Add a row manually or use Mapping with AI to prepare draft mappings.</div></td></tr>';
          return;
        }

        tableBody.innerHTML = state.rows.map(function (row) {
          const locked = row.status === 'locked';
          const pageDisabled = locked ? ' disabled' : '';
          const saveButton = locked ? '' : '<button type="button" class="vcAmprActionBtn btn-success" data-action="save" data-client="' + escapeHtml(row.client_id) + '" title="Save" aria-label="Save"><i class="mdi mdi-content-save-outline"></i></button>';
          const toggleButton = locked
            ? '<button type="button" class="vcAmprActionBtn btn-warning" data-action="unlock" data-client="' + escapeHtml(row.client_id) + '" title="Unlock" aria-label="Unlock"><i class="mdi mdi-lock-open-variant-outline"></i></button>'
            : '<button type="button" class="vcAmprActionBtn btn-primary" data-action="lock" data-client="' + escapeHtml(row.client_id) + '" title="Lock" aria-label="Lock"><i class="mdi mdi-lock-outline"></i></button>';

          return '<tr>' +
            '<td>' +
              '<div class="vcAmprPageCell">' +
                '<input type="text" class="vcAmprField" data-field="page_name" data-client="' + escapeHtml(row.client_id) + '" value="' + escapeHtml(row.page_name) + '" placeholder="Example: About Us"' + pageDisabled + '>' +
              '</div>' +
            '</td>' +
            '<td>' + buildSelect('seo', row) + '</td>' +
            '<td>' + buildSelect('schema', row) + '</td>' +
            '<td>' + buildSelect('body', row) + '</td>' +
            '<td class="vcAmprActionCell">' +
              '<div class="vcAmprActionStack">' +
                saveButton +
                toggleButton +
                '<button type="button" class="vcAmprActionBtn btn-danger" data-action="delete" data-client="' + escapeHtml(row.client_id) + '" title="Delete" aria-label="Delete"><i class="mdi mdi-trash-can-outline"></i></button>' +
              '</div>' +
            '</td>' +
          '</tr>';
        }).join('');
      }

      function findRow(clientId) {
        return state.rows.find(function (row) {
          return row.client_id === clientId;
        }) || null;
      }

      function replaceRow(clientId, nextRow) {
        state.rows = state.rows.map(function (row) {
          return row.client_id === clientId ? normalizedRow(Object.assign({}, nextRow, { client_id: clientId })) : row;
        });
      }

      function removeRow(clientId) {
        state.rows = state.rows.filter(function (row) {
          return row.client_id !== clientId;
        });
      }

      function validateRow(row) {
        if (!row) {
          throw new Error('Row could not be found.');
        }

        if (String(row.page_name || '').trim() === '') {
          throw new Error('Page Name is required before saving this mapping.');
        }

        if (String(row.seo || '').trim() === '') {
          throw new Error('Select one SEO file before saving this mapping.');
        }

        if (String(row.schema || '').trim() === '') {
          throw new Error('Select one schema file before saving this mapping.');
        }

        if (String(row.body || '').trim() === '') {
          throw new Error('Select one body file before saving this mapping.');
        }
      }

      function mappingKey(row) {
        return [row.seo || '', row.schema || '', row.body || ''].join('|');
      }

      function loadMappings() {
        setBusy(true);
        request('list').then(function (payload) {
          const data = payload.data || {};
          state.rows = Array.isArray(data.rows) ? data.rows.map(normalizedRow) : [];
          state.options = data.options || { seo: [], schema: [], body: [] };
          state.stats = data.stats || { total: 0, locked: 0, unlocked: 0 };
          updateStats();
          renderTable();
          setBusy(false);
        }).catch(function (error) {
          state.rows = [];
          renderTable();
          updateStats();
          setBusy(false);
          showToast(error.message || 'Unable to load mappings right now.', 'error');
        });
      }

      function saveRow(clientId, status) {
        const row = findRow(clientId);

        try {
          validateRow(row);
        } catch (error) {
          showToast(error.message, 'error');
          return Promise.resolve();
        }

        setBusy(true);

        return request('save', {
          method: 'POST',
          body: {
            id: row.id,
            page_name: row.page_name,
            seo: row.seo,
            schema: row.schema,
            body: row.body,
            status: status
          }
        }).then(function (payload) {
          showToast(payload.message || 'Mapping saved successfully.', 'success');
          return loadMappings();
        }).catch(function (error) {
          setBusy(false);
          showToast(error.message || 'Unable to save this mapping right now.', 'error');
        });
      }

      function deleteRow(clientId) {
        const row = findRow(clientId);
        if (!row) {
          return;
        }

        if (row.id <= 0) {
          removeRow(clientId);
          renderTable();
          showToast('Draft mapping removed.', 'success');
          return;
        }

        confirmDialog('Delete Mapping?', 'This mapping will be removed permanently from the database.', 'Yes, Delete', 'warning').then(function (confirmed) {
          if (!confirmed) {
            return;
          }

          setBusy(true);
          request('delete', {
            method: 'POST',
            body: {
              id: row.id
            }
          }).then(function (payload) {
            showToast(payload.message || 'Mapping deleted successfully.', 'success');
            return loadMappings();
          }).catch(function (error) {
            setBusy(false);
            showToast(error.message || 'Unable to delete this mapping right now.', 'error');
          });
        });
      }

      function saveAllDrafts() {
        const unlockedRows = state.rows.filter(function (row) {
          return row.status !== 'locked';
        });

        if (!unlockedRows.length) {
          showToast('No unlocked rows are waiting to be saved.', 'error');
          return;
        }

        let chain = Promise.resolve();
        let savedCount = 0;
        let failed = false;

        unlockedRows.forEach(function (row) {
          chain = chain.then(function () {
            if (failed) {
              return Promise.resolve();
            }

            try {
              validateRow(row);
            } catch (error) {
              failed = true;
              showToast(error.message, 'error');
              return Promise.resolve();
            }

            return request('save', {
              method: 'POST',
              body: {
                id: row.id,
                page_name: row.page_name,
                seo: row.seo,
                schema: row.schema,
                body: row.body,
                status: 'unlocked'
              }
            }).then(function () {
              savedCount += 1;
            });
          });
        });

        setBusy(true);

        chain.then(function () {
          if (failed) {
            setBusy(false);
            return;
          }

          showToast(savedCount + ' mapping(s) saved successfully.', 'success');
          return loadMappings();
        }).catch(function (error) {
          setBusy(false);
          showToast(error.message || 'Unable to save all draft mappings right now.', 'error');
        });
      }

      function scanMappings() {
        setBusy(true);
        request('scan').then(function (payload) {
          const data = payload.data || {};
          const suggestions = Array.isArray(data.rows) ? data.rows.map(normalizedRow) : [];
          const existing = {};

          state.rows.forEach(function (row) {
            existing[mappingKey(row)] = true;
          });

          let added = 0;

          suggestions.forEach(function (row) {
            const key = mappingKey(row);
            if (!existing[key]) {
              existing[key] = true;
              state.rows.push(row);
              added += 1;
            }
          });

          renderTable();
          setBusy(false);

          if (added === 0) {
            showToast('No new AI mapping suggestions were found.', 'error');
            return;
          }

          showToast(added + ' AI mapping row(s) added as drafts.', 'success');
        }).catch(function (error) {
          setBusy(false);
          showToast(error.message || 'Unable to build AI mapping suggestions right now.', 'error');
        });
      }

      refreshButton.addEventListener('click', loadMappings);

      addButton.addEventListener('click', function () {
        state.rows.unshift(blankRow());
        renderTable();
      });

      scanButton.addEventListener('click', scanMappings);
      saveAllButton.addEventListener('click', saveAllDrafts);

      tableBody.addEventListener('input', function (event) {
        const field = event.target.getAttribute('data-field');
        const clientId = event.target.getAttribute('data-client');
        const row = findRow(clientId);

        if (!row || !field) {
          return;
        }

        row[field] = event.target.value;
      });

      tableBody.addEventListener('change', function (event) {
        const field = event.target.getAttribute('data-field');
        const clientId = event.target.getAttribute('data-client');
        const row = findRow(clientId);

        if (!row || !field) {
          return;
        }

        row[field] = event.target.value;
        renderTable();
      });

      tableBody.addEventListener('click', function (event) {
        const actionButton = event.target.closest('[data-action]');
        if (!actionButton) {
          return;
        }

        const action = actionButton.getAttribute('data-action');
        const clientId = actionButton.getAttribute('data-client') || '';

        if (action === 'save') {
          saveRow(clientId, 'unlocked');
          return;
        }

        if (action === 'lock') {
          saveRow(clientId, 'locked');
          return;
        }

        if (action === 'unlock') {
          saveRow(clientId, 'unlocked');
          return;
        }

        if (action === 'delete') {
          deleteRow(clientId);
        }
      });

      loadMappings();
    })();
  </script>
</body>

</html>
<?php
function vcAmprRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcAmprPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcAmprTable(): string
{
    return vc_db_table('mp');
}

function vcAmprEnsureTable(): void
{
    $table = vcAmprTable();

    vc_db()->exec(
        "CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `page_name` VARCHAR(191) NOT NULL,
            `seo` VARCHAR(191) NOT NULL,
            `schema` VARCHAR(191) NOT NULL,
            `body` VARCHAR(191) NOT NULL,
            `status` ENUM('locked', 'unlocked') NOT NULL DEFAULT 'unlocked',
            PRIMARY KEY (`id`),
            KEY `idx_{$table}_page_name` (`page_name`),
            KEY `idx_{$table}_seo` (`seo`),
            KEY `idx_{$table}_schema` (`schema`),
            KEY `idx_{$table}_body` (`body`),
            KEY `idx_{$table}_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function vcAmprSourceDirectories(string $projectRoot): array
{
    $base = $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR;

    return array(
        'seo' => array(
            'label' => 'SEO',
            'directory' => $base . 'seo',
            'suffix' => '-seo.php',
        ),
        'schema' => array(
            'label' => 'Schema',
            'directory' => $base . 'shm',
            'suffix' => '-shm.php',
        ),
        'body' => array(
            'label' => 'Body',
            'directory' => $base . 'pgs',
            'suffix' => '-pg.php',
        ),
    );
}

function vcAmprFetchSourceFiles(string $projectRoot, string $type): array
{
    static $cache = array();

    $cacheKey = $projectRoot . '|' . $type;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $directories = vcAmprSourceDirectories($projectRoot);
    if (!isset($directories[$type])) {
        throw new RuntimeException('Invalid source folder requested.', 422);
    }

    $directory = $directories[$type]['directory'];
    $suffix = strtolower((string) $directories[$type]['suffix']);

    if (!is_dir($directory)) {
        throw new RuntimeException($directories[$type]['label'] . ' source folder could not be found.', 404);
    }

    $entries = scandir($directory);
    if ($entries === false) {
        throw new RuntimeException($directories[$type]['label'] . ' source folder could not be read.', 500);
    }

    $files = array();
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $absolutePath = $directory . DIRECTORY_SEPARATOR . $entry;
        if (!is_file($absolutePath)) {
            continue;
        }

        if (strtolower(substr($entry, -strlen($suffix))) !== $suffix) {
            continue;
        }

        $files[] = $entry;
    }

    natcasesort($files);
    $cache[$cacheKey] = array_values($files);

    return $cache[$cacheKey];
}

function vcAmprListPayload(string $projectRoot): array
{
    return array(
        'rows' => vcAmprFetchMappings(),
        'options' => array(
            'seo' => vcAmprFetchSourceFiles($projectRoot, 'seo'),
            'schema' => vcAmprFetchSourceFiles($projectRoot, 'schema'),
            'body' => vcAmprFetchSourceFiles($projectRoot, 'body'),
        ),
        'stats' => vcAmprStats(),
    );
}

function vcAmprFetchMappings(): array
{
    $table = vcAmprTable();
    $statement = vc_db()->query(
        "SELECT `id`, `page_name`, `seo`, `schema`, `body`, `status`
         FROM `{$table}`
         ORDER BY FIELD(`status`, 'locked', 'unlocked'), `page_name` ASC, `id` DESC"
    );

    $rows = array();
    foreach ($statement->fetchAll() as $row) {
        $rows[] = vcAmprMapRow($row);
    }

    return $rows;
}

function vcAmprMapRow(array $row): array
{
    $seo = trim((string) ($row['seo'] ?? ''));
    $schema = trim((string) ($row['schema'] ?? ''));
    $body = trim((string) ($row['body'] ?? ''));

    return array(
        'id' => (int) ($row['id'] ?? 0),
        'page_name' => trim((string) ($row['page_name'] ?? '')),
        'seo' => $seo,
        'schema' => $schema,
        'body' => $body,
        'status' => vcAmprNormalizeStatus((string) ($row['status'] ?? 'unlocked')),
        'match_key' => vcAmprDetectMatchKey($seo, $schema, $body),
    );
}

function vcAmprStats(): array
{
    $table = vcAmprTable();
    $statement = vc_db()->query(
        "SELECT
            COUNT(*) AS total_rows,
            SUM(CASE WHEN `status` = 'locked' THEN 1 ELSE 0 END) AS locked_rows,
            SUM(CASE WHEN `status` = 'unlocked' THEN 1 ELSE 0 END) AS unlocked_rows
         FROM `{$table}`"
    );
    $row = $statement->fetch();

    return array(
        'total' => (int) ($row['total_rows'] ?? 0),
        'locked' => (int) ($row['locked_rows'] ?? 0),
        'unlocked' => (int) ($row['unlocked_rows'] ?? 0),
    );
}

function vcAmprScanSuggestions(string $projectRoot): array
{
    $sourceDirectories = vcAmprSourceDirectories($projectRoot);
    $sourceMaps = array();

    foreach ($sourceDirectories as $type => $config) {
        $sourceMaps[$type] = vcAmprSourceMap(
            vcAmprFetchSourceFiles($projectRoot, $type),
            (string) $config['suffix']
        );
    }

    $bases = array_intersect(
        array_keys($sourceMaps['seo']),
        array_keys($sourceMaps['schema']),
        array_keys($sourceMaps['body'])
    );

    natcasesort($bases);

    $existingRows = vcAmprFetchMappings();
    $existingTriples = array();
    $reservedFiles = array(
        'seo' => array(),
        'schema' => array(),
        'body' => array(),
    );

    foreach ($existingRows as $row) {
        $existingTriples[$row['seo'] . '|' . $row['schema'] . '|' . $row['body']] = true;

        if ($row['status'] === 'locked') {
            $reservedFiles['seo'][$row['seo']] = true;
            $reservedFiles['schema'][$row['schema']] = true;
            $reservedFiles['body'][$row['body']] = true;
        }
    }

    $suggestions = array();

    foreach ($bases as $base) {
        $seo = $sourceMaps['seo'][$base];
        $schema = $sourceMaps['schema'][$base];
        $body = $sourceMaps['body'][$base];
        $tripleKey = $seo . '|' . $schema . '|' . $body;

        if (isset($existingTriples[$tripleKey])) {
            continue;
        }

        if (isset($reservedFiles['seo'][$seo]) || isset($reservedFiles['schema'][$schema]) || isset($reservedFiles['body'][$body])) {
            continue;
        }

        $suggestions[] = array(
            'id' => 0,
            'page_name' => vcAmprExtractSeoTitle($sourceDirectories['seo']['directory'] . DIRECTORY_SEPARATOR . $seo),
            'seo' => $seo,
            'schema' => $schema,
            'body' => $body,
            'status' => 'unlocked',
            'match_key' => $base,
        );
    }

    return $suggestions;
}

function vcAmprSourceMap(array $files, string $suffix): array
{
    $map = array();

    foreach ($files as $file) {
        $base = vcAmprStripSuffix($file, $suffix);
        if ($base === '') {
            continue;
        }

        $map[$base] = $file;
    }

    return $map;
}

function vcAmprExtractSeoTitle(string $absolutePath): string
{
    if (!is_file($absolutePath) || !is_readable($absolutePath)) {
        return '';
    }

    $contents = @file_get_contents($absolutePath);
    if (!is_string($contents) || $contents === '') {
        return '';
    }

    if (!preg_match('/<title\b[^>]*>(.*?)<\/title>/is', $contents, $matches)) {
        return '';
    }

    $title = trim(strip_tags(html_entity_decode((string) ($matches[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $title = preg_replace('/\s+/u', ' ', $title) ?: '';

    return trim($title);
}

function vcAmprSaveMapping(string $projectRoot, array $payload): array
{
    $table = vcAmprTable();
    $pdo = vc_db();
    $id = (int) ($payload['id'] ?? 0);
    $pageName = vcAmprNormalizePageName((string) ($payload['page_name'] ?? ''));
    $seo = vcAmprValidateSelectedFile($projectRoot, 'seo', (string) ($payload['seo'] ?? ''));
    $schema = vcAmprValidateSelectedFile($projectRoot, 'schema', (string) ($payload['schema'] ?? ''));
    $body = vcAmprValidateSelectedFile($projectRoot, 'body', (string) ($payload['body'] ?? ''));
    $status = vcAmprNormalizeStatus((string) ($payload['status'] ?? 'unlocked'));

    if ($pageName === '') {
        throw new RuntimeException('Page Name is required.', 422);
    }

    if ($status === 'locked') {
        vcAmprAssertNoConflicts($id, $seo, $schema, $body, null, 'Lock this row after removing the conflicting mapping.');
    } else {
        vcAmprAssertNoConflicts($id, $seo, $schema, $body, 'locked', 'Unlock the conflicting mapping first or choose another file.');
    }

    if ($id > 0) {
        $existing = vcAmprFetchMappingRow($id);
        if ($existing === null) {
            throw new RuntimeException('Mapping row could not be found.', 404);
        }

        $statement = $pdo->prepare(
            "UPDATE `{$table}`
             SET `page_name` = :page_name,
                 `seo` = :seo,
                 `schema` = :schema,
                 `body` = :body,
                 `status` = :status
             WHERE `id` = :id
             LIMIT 1"
        );
        $statement->execute(
            array(
                ':page_name' => $pageName,
                ':seo' => $seo,
                ':schema' => $schema,
                ':body' => $body,
                ':status' => $status,
                ':id' => $id,
            )
        );
    } else {
        $statement = $pdo->prepare(
            "INSERT INTO `{$table}` (`page_name`, `seo`, `schema`, `body`, `status`)
             VALUES (:page_name, :seo, :schema, :body, :status)"
        );
        $statement->execute(
            array(
                ':page_name' => $pageName,
                ':seo' => $seo,
                ':schema' => $schema,
                ':body' => $body,
                ':status' => $status,
            )
        );
        $id = (int) $pdo->lastInsertId();
    }

    $savedRow = vcAmprFetchMappingRow($id);
    if ($savedRow === null) {
        throw new RuntimeException('The saved mapping could not be reloaded.', 500);
    }

    return vcAmprMapRow($savedRow);
}

function vcAmprFetchMappingRow(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $table = vcAmprTable();
    $statement = vc_db()->prepare(
        "SELECT `id`, `page_name`, `seo`, `schema`, `body`, `status`
         FROM `{$table}`
         WHERE `id` = :id
         LIMIT 1"
    );
    $statement->execute(array(':id' => $id));
    $row = $statement->fetch();

    return is_array($row) ? $row : null;
}

function vcAmprDeleteMapping(int $id): void
{
    if ($id <= 0) {
        throw new RuntimeException('A valid mapping row is required.', 422);
    }

    $table = vcAmprTable();
    $statement = vc_db()->prepare("DELETE FROM `{$table}` WHERE `id` = :id LIMIT 1");
    $statement->execute(array(':id' => $id));

    if ((int) $statement->rowCount() < 1) {
        throw new RuntimeException('Mapping row could not be found.', 404);
    }
}

function vcAmprAssertNoConflicts(int $excludeId, string $seo, string $schema, string $body, ?string $restrictStatus, string $suffixMessage): void
{
    $table = vcAmprTable();
    $query = "SELECT `id`, `page_name`, `seo`, `schema`, `body`, `status`
              FROM `{$table}`
              WHERE `id` <> :id
                AND (
                    `seo` = :seo
                    OR `schema` = :schema
                    OR `body` = :body
                )";

    if ($restrictStatus !== null) {
        $query .= " AND `status` = :status";
    }

    $query .= " ORDER BY FIELD(`status`, 'locked', 'unlocked'), `id` ASC";

    $statement = vc_db()->prepare($query);
    $params = array(
        ':id' => $excludeId,
        ':seo' => $seo,
        ':schema' => $schema,
        ':body' => $body,
    );

    if ($restrictStatus !== null) {
        $params[':status'] = $restrictStatus;
    }

    $statement->execute($params);

    foreach ($statement->fetchAll() as $row) {
        $field = '';
        $value = '';

        if ((string) ($row['seo'] ?? '') === $seo) {
            $field = 'SEO';
            $value = $seo;
        } elseif ((string) ($row['schema'] ?? '') === $schema) {
            $field = 'Schema';
            $value = $schema;
        } elseif ((string) ($row['body'] ?? '') === $body) {
            $field = 'Body';
            $value = $body;
        }

        if ($field === '' || $value === '') {
            continue;
        }

        $pageName = trim((string) ($row['page_name'] ?? ''));
        if ($pageName === '') {
            $pageName = 'row #' . (int) ($row['id'] ?? 0);
        }

        throw new RuntimeException(
            $field . ' file "' . $value . '" is already mapped to "' . $pageName . '". ' . $suffixMessage,
            409
        );
    }
}

function vcAmprNormalizePageName(string $value): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

    if ($value === '') {
        return '';
    }

    if (vcAmprLength($value) > VC_AMPR_PAGE_NAME_MAX) {
        throw new RuntimeException('Page Name is too long. Keep it within ' . VC_AMPR_PAGE_NAME_MAX . ' characters.', 422);
    }

    return $value;
}

function vcAmprValidateSelectedFile(string $projectRoot, string $type, string $value): string
{
    $value = vcAmprSafeFileName($value);

    if ($value === '') {
        throw new RuntimeException(vcAmprTypeLabel($type) . ' file is required.', 422);
    }

    if (!in_array($value, vcAmprFetchSourceFiles($projectRoot, $type), true)) {
        throw new RuntimeException('Selected ' . vcAmprTypeLabel($type) . ' file could not be found.', 422);
    }

    return $value;
}

function vcAmprNormalizeStatus(string $value): string
{
    return strtolower(trim($value)) === 'locked' ? 'locked' : 'unlocked';
}

function vcAmprTypeLabel(string $type): string
{
    $labels = array(
        'seo' => 'SEO',
        'schema' => 'Schema',
        'body' => 'Body',
    );

    return $labels[$type] ?? 'File';
}

function vcAmprSafeFileName(string $value): string
{
    return trim(str_replace(array('\\', '/', "\0"), '', $value));
}

function vcAmprDetectMatchKey(string $seo, string $schema, string $body): string
{
    $seoBase = vcAmprStripSuffix($seo, '-seo.php');
    $schemaBase = vcAmprStripSuffix($schema, '-shm.php');
    $bodyBase = vcAmprStripSuffix($body, '-pg.php');

    if ($seoBase !== '' && $seoBase === $schemaBase && $seoBase === $bodyBase) {
        return $seoBase;
    }

    return $seoBase !== '' ? $seoBase : ($schemaBase !== '' ? $schemaBase : $bodyBase);
}

function vcAmprStripSuffix(string $value, string $suffix): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    if (strlen($value) <= strlen($suffix)) {
        return '';
    }

    return substr($value, -strlen($suffix)) === $suffix ? substr($value, 0, -strlen($suffix)) : '';
}

function vcAmprLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($value);
    }

    return strlen($value);
}
