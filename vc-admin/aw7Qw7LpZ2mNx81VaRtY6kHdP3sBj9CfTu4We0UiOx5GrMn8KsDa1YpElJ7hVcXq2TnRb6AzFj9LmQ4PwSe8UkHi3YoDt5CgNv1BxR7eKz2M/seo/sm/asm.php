<?php
declare(strict_types=1);

const VC_ASM_FILE_MAX_SIZE = 524288;
const VC_ASM_XMLNS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAsmAdminRoot = realpath(dirname(__DIR__, 2));
$vcAsmProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcAsmAdminRoot === false || $vcAsmProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAsmSessionBootstrap = $vcAsmProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAsmSessionBootstrap)) {
    require_once $vcAsmSessionBootstrap;
}

require_once $vcAsmProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

$vcAsmAction = trim((string) ($_GET['action'] ?? ''));

if ($vcAsmAction !== '') {
    try {
        switch ($vcAsmAction) {
            case 'load':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAsmLoadPayload($vcAsmProjectRoot),
                    )
                );
                break;

            case 'create_default':
                vcAsmRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'sitemap.xml created successfully.',
                        'data' => vcAsmCreateDefaultPayload($vcAsmProjectRoot),
                    )
                );
                break;

            case 'save_manual':
                vcAsmRequirePost();
                $vcAsmPayload = vcAsmPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'sitemap.xml updated successfully.',
                        'data' => vcAsmSaveManualPayload($vcAsmProjectRoot, $vcAsmPayload),
                    )
                );
                break;

            case 'save_code':
                vcAsmRequirePost();
                $vcAsmPayload = vcAsmPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'sitemap.xml code updated successfully.',
                        'data' => vcAsmSaveCodePayload($vcAsmProjectRoot, $vcAsmPayload),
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
    .vcAsmPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.10) 0, rgba(14, 165, 233, 0) 25%),
        linear-gradient(180deg, #f5f8fd 0%, #edf4fb 100%);
    }

    .vcAsmPage,
    .vcAsmPage input,
    .vcAsmPage textarea,
    .vcAsmPage select,
    .vcAsmPage button,
    .vcAsmPage a {
      font-family: inherit;
    }

    .vcAsmPage code {
      display: inline;
      padding: 0;
      border: none;
      background: transparent;
      color: inherit;
      font-size: inherit;
      font-weight: inherit;
      box-shadow: none;
    }

    .vcAsmShell {
      display: grid;
      gap: 18px;
    }

    .vcAsmTop {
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

    .vcAsmTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcAsmCopy {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcAsmHeroActions {
      display: flex;
      align-items: flex-start;
      justify-content: flex-end;
      flex: 1 1 320px;
    }

    .vcAsmToolbar,
    .vcAsmFootActions,
    .vcAsmHeadActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAsmBtn {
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

    .vcAsmBtn:hover {
      color: #0f172a;
      text-decoration: none;
      border-color: rgba(14, 116, 144, 0.24);
      box-shadow: 0 14px 28px rgba(15, 23, 42, 0.09);
    }

    .vcAsmBtn.btn-primary,
    .vcAsmBtn.btn-success,
    .vcAsmBtn.btn-danger,
    .vcAsmBtn.btn-info,
    .vcAsmBtn.btn-warning {
      border-color: transparent;
    }

    .vcAsmBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcAsmBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcAsmBtn.btn-danger {
      background: #dc3545;
      color: #ffffff;
    }

    .vcAsmBtn.btn-info {
      background: #0ea5e9;
      color: #ffffff;
    }

    .vcAsmBtn.btn-warning {
      background: #f59e0b;
      color: #0f172a;
    }

    .vcAsmBtn.btn-primary:hover,
    .vcAsmBtn.btn-success:hover,
    .vcAsmBtn.btn-danger:hover,
    .vcAsmBtn.btn-info:hover {
      color: #ffffff;
    }

    .vcAsmBtn.btn-warning:hover {
      color: #0f172a;
    }

    .vcAsmBtn[disabled],
    .vcAsmBtn.is-disabled {
      opacity: 0.55;
      cursor: not-allowed;
      pointer-events: none;
      box-shadow: none;
    }

    .vcAsmBtnIcon {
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

    .vcAsmMain {
      display: grid;
      grid-template-columns: minmax(0, 1.65fr) minmax(320px, 0.95fr);
      gap: 18px;
      align-items: start;
    }

    .vcAsmPanel,
    .vcAsmSubPanel,
    .vcAsmSectionCard {
      border: 1px solid #dde6f0;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
    }

    .vcAsmPanel {
      padding: 18px;
      display: grid;
      gap: 18px;
    }

    .vcAsmSubPanel {
      padding: 18px;
      display: grid;
      gap: 14px;
    }

    .vcAsmAside {
      display: grid;
      gap: 18px;
      align-self: start;
      position: sticky;
      top: 88px;
    }

    .vcAsmPanelHead,
    .vcAsmSectionHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcAsmPanelHead {
      align-items: center;
    }

    .vcAsmPanelTitle,
    .vcAsmSectionTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcAsmPanelCopy,
    .vcAsmSectionCopy,
    .vcAsmMetaText,
    .vcAsmFootMeta {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcAsmModeSwitch {
      display: inline-flex;
      gap: 8px;
      padding: 6px;
      border-radius: 999px;
      background: #eff6ff;
      border: 1px solid #d9e9fb;
    }

    .vcAsmModeBtn {
      min-height: 36px;
      padding: 0 14px;
      border-radius: 999px;
      border: none;
      background: transparent;
      color: #0f172a;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.02em;
      transition: 0.18s ease;
      cursor: pointer;
    }

    .vcAsmModeBtn.is-active {
      background: #0f172a;
      color: #ffffff;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
    }

    .vcAsmEditorMode {
      display: none;
      gap: 16px;
    }

    .vcAsmEditorMode.is-active {
      display: grid;
    }

    .vcAsmSectionCard {
      padding: 16px;
      display: grid;
      gap: 14px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
    }

    .vcAsmUrlList,
    .vcAsmCustomList {
      display: grid;
      gap: 12px;
    }

    .vcAsmUrlCard {
      padding: 16px;
      border: 1px solid #e2e8f0;
      border-radius: 18px;
      background: #ffffff;
      display: grid;
      gap: 12px;
    }

    .vcAsmUrlTop {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }

    .vcAsmCheck {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin: 0;
      color: #0f172a;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }

    .vcAsmCheck input {
      margin: 0;
    }

    .vcAsmBadge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 24px;
      padding: 0 10px;
      border-radius: 999px;
      background: rgba(14, 165, 233, 0.12);
      color: #0369a1;
      font-size: 11px;
      font-weight: 600;
    }

    .vcAsmUrlTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 700;
      line-height: 1.35;
    }

    .vcAsmUrlLink {
      display: inline-flex;
      align-items: center;
      color: #2563eb;
      font-size: 12px;
      font-weight: 600;
      word-break: break-all;
      text-decoration: none;
    }

    .vcAsmUrlLink:hover {
      text-decoration: underline;
    }

    .vcAsmUrlMeta {
      display: flex;
      align-items: center;
      gap: 10px 18px;
      flex-wrap: wrap;
      color: #64748b;
      font-size: 11px;
      line-height: 1.55;
    }

    .vcAsmUrlGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .vcAsmUrlGrid--custom {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .vcAsmFieldGroup {
      display: grid;
      gap: 8px;
    }

    .vcAsmFieldGroup.is-full {
      grid-column: 1 / -1;
    }

    .vcAsmSearchWrap {
      width: 100%;
      max-width: 320px;
    }

    .vcAsmLabel {
      color: #0f172a;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcAsmInput,
    .vcAsmSelect,
    .vcAsmTextarea {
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

    .vcAsmInput:focus,
    .vcAsmSelect:focus,
    .vcAsmTextarea:focus,
    .vcAsmCodeArea:focus {
      border-color: #0ea5e9;
      box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
    }

    .vcAsmCodeArea {
      width: 100%;
      min-height: 620px;
      border: 1px solid #0f172a;
      border-radius: 18px;
      background: #0f172a;
      color: #dbeafe;
      padding: 18px;
      font: 13px/1.75 Consolas, Monaco, monospace;
      white-space: pre;
      outline: none;
      resize: vertical;
    }

    .vcAsmPreview {
      min-height: 420px;
      margin: 0;
      padding: 18px;
      border: 1px solid #0f172a;
      border-radius: 18px;
      background: #0f172a;
      color: #dbeafe;
      font: 13px/1.75 Consolas, Monaco, monospace;
      white-space: pre-wrap;
      word-break: break-word;
      overflow: auto;
    }

    .vcAsmEmpty {
      margin: 0;
      padding: 18px;
      border: 1px dashed #d7e4ef;
      border-radius: 16px;
      background: #f8fbff;
      color: #64748b;
      font-size: 12px;
      line-height: 1.65;
    }

    .vcAsmSearchInput {
      padding-right: 42px;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m21 21-4.35-4.35'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 14px center;
    }

    .vcAsmPanelFoot {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      padding-top: 4px;
      border-top: 1px solid #e7edf5;
    }

    .vcAsmSwalPopup {
      width: min(24rem, calc(100vw - 24px));
      border-radius: 18px;
      padding: 1.1rem;
    }

    .vcAsmSwalTitle {
      font-size: 18px;
      line-height: 1.3;
      font-weight: 700;
    }

    .vcAsmSwalText {
      font-size: 13px;
      line-height: 1.6;
    }

    .vcAsmSwalBtn {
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

    .vcAsmSwalBtn.swal-cancel {
      background: #64748b;
    }

    .vcAsmSwalBtn.swal-confirm {
      background: #0d6efd;
    }

    @media (max-width: 1299px) {
      .vcAsmMain {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAsmAside {
        position: static;
      }
    }

    @media (max-width: 899px) {
      .vcAsmUrlGrid,
      .vcAsmUrlGrid--custom {
        grid-template-columns: minmax(0, 1fr);
      }
    }

    @media (max-width: 767px) {
      .vcAsmToolbar,
      .vcAsmHeroActions,
      .vcAsmFootActions,
      .vcAsmHeadActions {
        width: 100%;
      }

      .vcAsmToolbar {
        justify-content: stretch;
      }

      .vcAsmBtn {
        width: 100%;
      }

      .vcAsmModeSwitch {
        width: 100%;
        justify-content: stretch;
      }

      .vcAsmModeBtn {
        flex: 1 1 0;
      }
    }
  </style>
</head>

<body class="vcAsmPage">
  <div class="container-scroller">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper"><br>
          <div class="vcAsmShell">
            <div class="vcAsmTop">
              <div>
                <h1 class="vcAsmTitle">Sitemap Manager</h1>
              </div>

              <div class="vcAsmHeroActions">
                <div class="vcAsmToolbar">
                  <a href="#" target="_blank" rel="noopener" class="vcAsmBtn btn btn-info is-disabled" id="vcAsmViewBtn" aria-disabled="true">
                    <svg viewBox="0 0 24 24" class="vcAsmBtnIcon" aria-hidden="true">
                      <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                      <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    View Live
                  </a>
                  <button type="button" class="vcAsmBtn btn btn-warning" id="vcAsmCreateBtn">
                    <svg viewBox="0 0 24 24" class="vcAsmBtnIcon" aria-hidden="true">
                      <path d="M12 5v14"></path>
                      <path d="M5 12h14"></path>
                    </svg>
                    Create Default
                  </button>
                  <button type="button" class="vcAsmBtn" id="vcAsmReloadBtn">
                    <svg viewBox="0 0 24 24" class="vcAsmBtnIcon" aria-hidden="true">
                      <path d="M3 7v6h6"></path>
                      <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                    </svg>
                    Reload
                  </button>
                </div>
              </div>
            </div>

            <section class="vcAsmMain">
              <div class="vcAsmPanel">
                <div class="vcAsmPanelHead">
                  <div>
                    <h2 class="vcAsmPanelTitle">Editor</h2>
                    <p class="vcAsmPanelCopy">Manual mode lets you include mapped pages and add custom URLs. Raw XML mode gives full direct control over the final <code>sitemap.xml</code> file.</p>
                  </div>

                  <div class="vcAsmModeSwitch" role="tablist" aria-label="Editor mode">
                    <button type="button" class="vcAsmModeBtn is-active" id="vcAsmModeManualBtn" data-mode="manual" role="tab" aria-selected="true">Manual Editor</button>
                    <button type="button" class="vcAsmModeBtn" id="vcAsmModeCodeBtn" data-mode="code" role="tab" aria-selected="false">Raw XML</button>
                  </div>
                </div>

                <div class="vcAsmEditorMode is-active" id="vcAsmManualMode">
                  <section class="vcAsmSectionCard">
                    <div class="vcAsmSectionHead">
                      <div>
                        <h3 class="vcAsmSectionTitle">Mapped Pages</h3>
                        <p class="vcAsmSectionCopy" id="vcAsmAutoMeta"></p>
                      </div>

                      <div class="vcAsmHeadActions">
                        <div class="vcAsmSearchWrap">
                          <input type="text" class="vcAsmInput vcAsmSearchInput" id="vcAsmSearchInput" placeholder="Search by page name">
                        </div>
                      </div>
                    </div>

                    <div class="vcAsmUrlList" id="vcAsmAutoList">
                      <p class="vcAsmEmpty">Loading mapped pages...</p>
                    </div>
                  </section>

                  <section class="vcAsmSectionCard">
                    <div class="vcAsmSectionHead">
                      <div>
                        <h3 class="vcAsmSectionTitle">Custom URLs</h3>
                        <p class="vcAsmSectionCopy">Add extra URLs that are not part of the mapped page list. Use full absolute URLs for every custom sitemap entry.</p>
                      </div>

                      <div class="vcAsmHeadActions">
                        <button type="button" class="vcAsmBtn btn btn-primary" id="vcAsmAddCustomBtn">
                          <svg viewBox="0 0 24 24" class="vcAsmBtnIcon" aria-hidden="true">
                            <path d="M12 5v14"></path>
                            <path d="M5 12h14"></path>
                          </svg>
                          Add URL
                        </button>
                      </div>
                    </div>

                    <div class="vcAsmCustomList" id="vcAsmCustomList">
                      <p class="vcAsmEmpty">No custom URLs added yet.</p>
                    </div>
                  </section>
                </div>

                <div class="vcAsmEditorMode" id="vcAsmCodeMode">
                  <section class="vcAsmSectionCard">
                    <div class="vcAsmSectionHead">
                      <div>
                        <h3 class="vcAsmSectionTitle">Raw XML Editor</h3>
                        <p class="vcAsmSectionCopy">Edit the live sitemap file directly. The XML must stay valid and use a <code>urlset</code> root node.</p>
                      </div>
                    </div>

                    <div class="vcAsmFieldGroup">
                      <label class="vcAsmLabel" for="vcAsmCodeInput">sitemap.xml Code</label>
                      <textarea class="vcAsmCodeArea" id="vcAsmCodeInput" spellcheck="false"></textarea>
                    </div>
                  </section>
                </div>

                <div class="vcAsmPanelFoot">
                  <div class="vcAsmFootMeta" id="vcAsmModeMeta">Manual mode saves a generated <code>sitemap.xml</code> file from the page list and custom URL rows shown above.</div>
                  <div class="vcAsmFootActions">
                    <button type="button" class="vcAsmBtn btn btn-danger" id="vcAsmResetBtn">
                      <svg viewBox="0 0 24 24" class="vcAsmBtnIcon" aria-hidden="true">
                        <path d="M3 7v6h6"></path>
                        <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                      </svg>
                      Reset
                    </button>
                    <button type="button" class="vcAsmBtn btn btn-success" id="vcAsmSaveBtn">
                      <svg viewBox="0 0 24 24" class="vcAsmBtnIcon" aria-hidden="true">
                        <path d="M15.2 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7.8L15.2 3Z"></path>
                        <path d="M17 21v-8H7v8"></path>
                        <path d="M7 3v5h8"></path>
                      </svg>
                      Save Sitemap
                    </button>
                  </div>
                </div>
              </div>

              <aside class="vcAsmAside">
                <div class="vcAsmSubPanel">
                  <div class="vcAsmSectionHead">
                    <div>
                      <h2 class="vcAsmSectionTitle">XML Preview</h2>
                      <p class="vcAsmSectionCopy" id="vcAsmPreviewMeta">This panel shows the exact XML that will be saved to the root <code>sitemap.xml</code> file.</p>
                    </div>
                  </div>
                  <pre class="vcAsmPreview" id="vcAsmPreview">Loading preview...</pre>
                </div>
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
      const changefreqValues = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];

      const viewButton = document.getElementById('vcAsmViewBtn');
      const createButton = document.getElementById('vcAsmCreateBtn');
      const reloadButton = document.getElementById('vcAsmReloadBtn');
      const resetButton = document.getElementById('vcAsmResetBtn');
      const saveButton = document.getElementById('vcAsmSaveBtn');
      const addCustomButton = document.getElementById('vcAsmAddCustomBtn');
      const modeManualButton = document.getElementById('vcAsmModeManualBtn');
      const modeCodeButton = document.getElementById('vcAsmModeCodeBtn');
      const manualMode = document.getElementById('vcAsmManualMode');
      const codeMode = document.getElementById('vcAsmCodeMode');
      const autoList = document.getElementById('vcAsmAutoList');
      const customList = document.getElementById('vcAsmCustomList');
      const codeInput = document.getElementById('vcAsmCodeInput');
      const preview = document.getElementById('vcAsmPreview');
      const modeMeta = document.getElementById('vcAsmModeMeta');
      const autoMeta = document.getElementById('vcAsmAutoMeta');
      const previewMeta = document.getElementById('vcAsmPreviewMeta');
      const searchInput = document.getElementById('vcAsmSearchInput');

      const state = {
        loading: false,
        saving: false,
        fileExists: false,
        liveUrl: '',
        absolutePath: '',
        mode: 'manual',
        rawCode: '',
        snapshotRawCode: '',
        catalog: [],
        manual: {
          auto_urls: [],
          custom_urls: []
        },
        snapshotManual: '',
        lastSavedAt: '',
        nextCustomId: 1,
        autoSearch: ''
      };

      function normalizeNewlines(value) {
        return String(value || '').replace(/\r\n?/g, '\n');
      }

      function normalizeCode(value) {
        const normalized = normalizeNewlines(value).replace(/\s+$/, '');
        return normalized === '' ? '' : normalized + '\n';
      }

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function escapeXml(value) {
        return escapeHtml(value);
      }

      function normalizeBoolean(value, fallback) {
        if (typeof value === 'boolean') {
          return value;
        }

        if (value == null) {
          return Boolean(fallback);
        }

        const normalized = String(value).trim().toLowerCase();
        if (['1', 'true', 'yes', 'on'].indexOf(normalized) !== -1) {
          return true;
        }

        if (['0', 'false', 'no', 'off'].indexOf(normalized) !== -1) {
          return false;
        }

        return Boolean(fallback);
      }

      function normalizeChangefreq(value, fallback) {
        const normalized = String(value || '').trim().toLowerCase();
        if (changefreqValues.indexOf(normalized) !== -1) {
          return normalized;
        }

        return String(fallback || '').trim().toLowerCase();
      }

      function normalizePriority(value, fallback) {
        const raw = String(value == null ? '' : value).trim();
        if (raw === '') {
          return String(fallback || '').trim();
        }

        const parsed = Number(raw);
        if (!Number.isFinite(parsed)) {
          return String(fallback || '').trim();
        }

        return Math.min(1, Math.max(0, parsed)).toFixed(1);
      }

      function normalizeDate(value) {
        const raw = String(value || '').trim();
        if (raw === '') {
          return '';
        }

        if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
          return raw;
        }

        const parsed = new Date(raw);
        if (Number.isNaN(parsed.getTime())) {
          return '';
        }

        return parsed.toISOString().slice(0, 10);
      }

      function normalizeLocPreview(value) {
        const raw = String(value || '').trim();
        if (raw === '') {
          return '';
        }

        if (/^https?:\/\//i.test(raw)) {
          return raw;
        }

        if (raw.charAt(0) === '/') {
          try {
            return new URL(raw, window.location.origin).toString();
          } catch (error) {
            return raw;
          }
        }

        return raw;
      }

      function normalizeUrlKey(value) {
        const raw = normalizeLocPreview(value);
        try {
          const url = new URL(raw);
          let path = url.pathname || '/';
          path = path.replace(/\/{2,}/g, '/');
          if (path !== '/') {
            path = path.replace(/\/+$/, '');
          }

          return url.protocol.toLowerCase() + '//' + url.hostname.toLowerCase() + (url.port ? ':' + url.port : '') + path + url.search;
        } catch (error) {
          return raw.trim().toLowerCase();
        }
      }

      function formatDate(value) {
        if (!value) {
          return '-';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
          return String(value);
        }

        return date.toLocaleString();
      }

      function swalBase(options) {
        if (!window.Swal || typeof window.Swal.fire !== 'function') {
          return Promise.resolve({ isConfirmed: false });
        }

        return window.Swal.fire(Object.assign({
          width: '24rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcAsmSwalPopup',
            title: 'vcAsmSwalTitle',
            htmlContainer: 'vcAsmSwalText',
            confirmButton: 'vcAsmSwalBtn swal-confirm',
            cancelButton: 'vcAsmSwalBtn swal-cancel'
          }
        }, options || {}));
      }

      function swalIconFromTone(tone) {
        if (tone === 'is-success') {
          return 'success';
        }

        if (tone === 'is-warning') {
          return 'warning';
        }

        if (tone === 'is-danger') {
          return 'error';
        }

        return 'info';
      }

      function showSwal(message, tone, title) {
        const text = String(message || '').trim();
        if (text === '') {
          return Promise.resolve();
        }

        return swalBase({
          title: title || (tone === 'is-danger' ? 'Action Failed' : 'Done'),
          text: text,
          icon: swalIconFromTone(tone),
          confirmButtonText: 'OK'
        });
      }

      function confirmSwal(title, text, confirmText, tone) {
        return swalBase({
          title: title,
          text: text,
          icon: tone || 'warning',
          showCancelButton: true,
          confirmButtonText: confirmText || 'Continue',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          focusCancel: true
        }).then(function (result) {
          return !!(result && result.isConfirmed);
        });
      }

      function buildChangefreqOptions(selectedValue, allowBlank) {
        let html = '';
        if (allowBlank) {
          html += '<option value="">Default</option>';
        }

        changefreqValues.forEach(function (value) {
          html += '<option value="' + value + '"' + (value === selectedValue ? ' selected' : '') + '>' + escapeHtml(value) + '</option>';
        });

        return html;
      }

      function nextCustomId() {
        const id = 'custom-' + state.nextCustomId;
        state.nextCustomId += 1;
        return id;
      }

      function createEmptyCustomUrl() {
        return {
          id: nextCustomId(),
          enabled: true,
          loc: '',
          lastmod: '',
          changefreq: '',
          priority: ''
        };
      }

      function ensureCatalog(catalog) {
        return Array.isArray(catalog) ? catalog.map(function (row) {
          return {
            mapping_id: Number(row && row.mapping_id ? row.mapping_id : 0),
            page_name: String(row && row.page_name ? row.page_name : ''),
            page_url: String(row && row.page_url ? row.page_url : ''),
            page_file: String(row && row.page_file ? row.page_file : ''),
            seo: String(row && row.seo ? row.seo : ''),
            loc: String(row && row.loc ? row.loc : ''),
            lastmod: String(row && row.lastmod ? row.lastmod : ''),
            default_changefreq: normalizeChangefreq(row && row.default_changefreq ? row.default_changefreq : 'monthly', 'monthly'),
            default_priority: normalizePriority(row && row.default_priority ? row.default_priority : '0.8', '0.8')
          };
        }).filter(function (row) {
          return row.seo !== '' && row.loc !== '';
        }) : [];
      }

      function ensureManualShape(manual) {
        const safe = {
          auto_urls: [],
          custom_urls: []
        };

        const autoMap = {};
        if (manual && Array.isArray(manual.auto_urls)) {
          manual.auto_urls.forEach(function (row) {
            const key = String(row && row.seo ? row.seo : '').trim();
            if (key !== '') {
              autoMap[key] = row;
            }
          });
        }

        safe.auto_urls = state.catalog.map(function (item) {
          const row = autoMap[item.seo] || {};
          return {
            mapping_id: item.mapping_id,
            page_name: item.page_name,
            page_url: item.page_url,
            page_file: item.page_file,
            seo: item.seo,
            loc: item.loc,
            lastmod: item.lastmod,
            include: normalizeBoolean(row.include, true),
            changefreq: normalizeChangefreq(row.changefreq, item.default_changefreq),
            priority: normalizePriority(row.priority, item.default_priority),
            default_changefreq: item.default_changefreq,
            default_priority: item.default_priority
          };
        });

        const customUrls = manual && Array.isArray(manual.custom_urls) ? manual.custom_urls : [];
        let maxCustomId = 0;
        safe.custom_urls = customUrls.map(function (row) {
          const id = String(row && row.id ? row.id : nextCustomId());
          const match = id.match(/(\d+)$/);
          if (match) {
            maxCustomId = Math.max(maxCustomId, Number(match[1]));
          }

          return {
            id: id,
            enabled: normalizeBoolean(row && row.enabled, true),
            loc: String(row && row.loc ? row.loc : '').trim(),
            lastmod: normalizeDate(row && row.lastmod ? row.lastmod : ''),
            changefreq: normalizeChangefreq(row && row.changefreq ? row.changefreq : '', ''),
            priority: normalizePriority(row && row.priority ? row.priority : '', '')
          };
        }).filter(function (row) {
          return row.loc !== '' || row.lastmod !== '' || row.changefreq !== '' || row.priority !== '' || row.enabled;
        });

        if (maxCustomId >= state.nextCustomId) {
          state.nextCustomId = maxCustomId + 1;
        }

        return safe;
      }

      function serializeManual(manual) {
        const safe = ensureManualShape(manual);
        return JSON.stringify({
          auto_urls: safe.auto_urls.map(function (row) {
            return {
              seo: row.seo,
              include: row.include,
              changefreq: row.changefreq,
              priority: row.priority
            };
          }),
          custom_urls: safe.custom_urls.map(function (row) {
            return {
              enabled: row.enabled,
              loc: row.loc,
              lastmod: row.lastmod,
              changefreq: row.changefreq,
              priority: row.priority
            };
          })
        });
      }

      function buildXmlFromManual(manual, allowEmpty) {
        const safe = ensureManualShape(manual);
        const entries = [];
        const seen = {};

        safe.auto_urls.forEach(function (row) {
          if (!row.include) {
            return;
          }

          const loc = normalizeLocPreview(row.loc);
          if (loc === '') {
            return;
          }

          const key = normalizeUrlKey(loc);
          if (seen[key]) {
            return;
          }

          seen[key] = true;
          entries.push({
            loc: loc,
            lastmod: row.lastmod,
            changefreq: normalizeChangefreq(row.changefreq, row.default_changefreq),
            priority: normalizePriority(row.priority, row.default_priority)
          });
        });

        safe.custom_urls.forEach(function (row) {
          if (!row.enabled) {
            return;
          }

          const loc = normalizeLocPreview(row.loc);
          if (loc === '') {
            return;
          }

          const key = normalizeUrlKey(loc);
          if (seen[key]) {
            return;
          }

          seen[key] = true;
          entries.push({
            loc: loc,
            lastmod: normalizeDate(row.lastmod),
            changefreq: normalizeChangefreq(row.changefreq, ''),
            priority: normalizePriority(row.priority, '')
          });
        });

        let xml = '<?xml version="1.0" encoding="UTF-8"?>\n';
        xml += '<urlset xmlns="' + escapeXml('<?php echo VC_ASM_XMLNS; ?>') + '">\n';

        if (entries.length < 1) {
          xml += '</urlset>\n';
          return allowEmpty ? xml : xml;
        }

        entries.forEach(function (entry) {
          xml += '  <url>\n';
          xml += '    <loc>' + escapeXml(entry.loc) + '</loc>\n';
          if (entry.lastmod) {
            xml += '    <lastmod>' + escapeXml(entry.lastmod) + '</lastmod>\n';
          }
          if (entry.changefreq) {
            xml += '    <changefreq>' + escapeXml(entry.changefreq) + '</changefreq>\n';
          }
          if (entry.priority) {
            xml += '    <priority>' + escapeXml(entry.priority) + '</priority>\n';
          }
          xml += '  </url>\n';
        });

        xml += '</urlset>\n';

        return xml;
      }

      function childElementText(element, name) {
        const children = element ? element.children : [];
        for (let index = 0; index < children.length; index += 1) {
          if (String(children[index].localName || '').toLowerCase() === name) {
            return String(children[index].textContent || '').trim();
          }
        }

        return '';
      }

      function parseXmlToManual(rawCode) {
        const raw = normalizeCode(rawCode || '');
        if (raw === '') {
          return ensureManualShape({
            auto_urls: state.catalog.map(function (row) {
              return {
                seo: row.seo,
                include: false,
                changefreq: row.default_changefreq,
                priority: row.default_priority
              };
            }),
            custom_urls: []
          });
        }

        const parser = new DOMParser();
        const xml = parser.parseFromString(raw, 'application/xml');
        const parserError = xml.getElementsByTagName('parsererror');
        if (parserError.length > 0) {
          throw new Error('Raw XML could not be parsed. Fix the sitemap XML before switching back to manual mode.');
        }

        const root = xml.documentElement;
        if (!root || String(root.localName || '').toLowerCase() !== 'urlset') {
          throw new Error('The root XML node must be <urlset>.');
        }

        const entries = [];
        Array.prototype.forEach.call(root.children, function (node) {
          if (String(node.localName || '').toLowerCase() !== 'url') {
            return;
          }

          const loc = childElementText(node, 'loc');
          if (loc === '') {
            return;
          }

          entries.push({
            loc: normalizeLocPreview(loc),
            lastmod: normalizeDate(childElementText(node, 'lastmod')),
            changefreq: normalizeChangefreq(childElementText(node, 'changefreq'), ''),
            priority: normalizePriority(childElementText(node, 'priority'), '')
          });
        });

        const byLoc = {};
        entries.forEach(function (entry) {
          const key = normalizeUrlKey(entry.loc);
          if (!byLoc[key]) {
            byLoc[key] = entry;
          }
        });

        const autoUrls = state.catalog.map(function (row) {
          const entry = byLoc[normalizeUrlKey(row.loc)] || null;
          if (entry) {
            delete byLoc[normalizeUrlKey(row.loc)];
          }

          return {
            seo: row.seo,
            include: entry !== null,
            changefreq: entry && entry.changefreq ? entry.changefreq : row.default_changefreq,
            priority: entry && entry.priority ? entry.priority : row.default_priority
          };
        });

        const customUrls = [];
        Object.keys(byLoc).forEach(function (key) {
          customUrls.push({
            id: nextCustomId(),
            enabled: true,
            loc: byLoc[key].loc,
            lastmod: byLoc[key].lastmod,
            changefreq: byLoc[key].changefreq,
            priority: byLoc[key].priority
          });
        });

        return ensureManualShape({
          auto_urls: autoUrls,
          custom_urls: customUrls
        });
      }

      function updateAutoMeta() {
        const total = state.catalog.length;
        const included = state.manual.auto_urls.filter(function (row) {
          return row.include;
        }).length;
        const visible = state.manual.auto_urls.filter(function (row) {
          return matchesAutoSearch(row);
        }).length;

        autoMeta.innerHTML = 'Ai Smart Sitemap ' + included + ' of ' + total + ' mapped page(s) are currently included, and ' + visible + ' match the current search.';
      }

      function normalizeSearchText(value) {
        return String(value || '').trim().toLowerCase();
      }

      function matchesAutoSearch(row) {
        const query = normalizeSearchText(state.autoSearch);
        if (query === '') {
          return true;
        }

        const haystack = [
          row.page_name,
          row.page_url,
          row.loc
        ].join(' ').toLowerCase();

        return haystack.indexOf(query) !== -1;
      }

      function renderAutoList() {
        if (state.manual.auto_urls.length < 1) {
          autoList.innerHTML = '<p class="vcAsmEmpty">No mapped pages were found in <code>vc_mp</code>. Add page mappings first, or use the custom URL section below.</p>';
          updateAutoMeta();
          return;
        }

        const filteredRows = state.manual.auto_urls.filter(function (row) {
          return matchesAutoSearch(row);
        });

        if (filteredRows.length < 1) {
          autoList.innerHTML = '<p class="vcAsmEmpty">No mapped page matched your search. Try a different page name.</p>';
          updateAutoMeta();
          return;
        }

        autoList.innerHTML = filteredRows.map(function (row) {
          return '' +
            '<article class="vcAsmUrlCard" data-seo="' + escapeHtml(row.seo) + '">' +
              '<div class="vcAsmUrlTop">' +
                '<label class="vcAsmCheck">' +
                  '<input type="checkbox" data-auto-field="include" data-seo="' + escapeHtml(row.seo) + '"' + (row.include ? ' checked' : '') + '>' +
                  '<span>Include in sitemap</span>' +
                '</label>' +
                '<span class="vcAsmBadge">Mapped</span>' +
              '</div>' +
              '<div>' +
                '<p class="vcAsmUrlTitle">' + escapeHtml(row.page_name || row.page_url || row.seo) + '</p>' +
                '<a class="vcAsmUrlLink" href="' + escapeHtml(row.loc) + '" target="_blank" rel="noopener">' + escapeHtml(row.loc) + '</a>' +
              '</div>' +
              '<div class="vcAsmUrlGrid">' +
                '<div class="vcAsmFieldGroup">' +
                  '<label class="vcAsmLabel">Changefreq</label>' +
                  '<select class="vcAsmSelect" data-auto-field="changefreq" data-seo="' + escapeHtml(row.seo) + '">' +
                    buildChangefreqOptions(row.changefreq, false) +
                  '</select>' +
                '</div>' +
                '<div class="vcAsmFieldGroup">' +
                  '<label class="vcAsmLabel">Priority</label>' +
                  '<input type="number" class="vcAsmInput" min="0" max="1" step="0.1" data-auto-field="priority" data-seo="' + escapeHtml(row.seo) + '" value="' + escapeHtml(row.priority) + '">' +
                '</div>' +
              '</div>' +
            '</article>';
        }).join('');

        updateAutoMeta();
      }

      function renderCustomList() {
        if (state.manual.custom_urls.length < 1) {
          customList.innerHTML = '<p class="vcAsmEmpty">No custom URLs added yet.</p>';
          return;
        }

        customList.innerHTML = state.manual.custom_urls.map(function (row) {
          return '' +
            '<article class="vcAsmUrlCard" data-custom-id="' + escapeHtml(row.id) + '">' +
              '<div class="vcAsmUrlTop">' +
                '<label class="vcAsmCheck">' +
                  '<input type="checkbox" data-custom-field="enabled" data-custom-id="' + escapeHtml(row.id) + '"' + (row.enabled ? ' checked' : '') + '>' +
                  '<span>Include custom URL</span>' +
                '</label>' +
                '<button type="button" class="vcAsmBtn btn btn-danger" data-remove-custom="' + escapeHtml(row.id) + '">' +
                  '<svg viewBox="0 0 24 24" class="vcAsmBtnIcon" aria-hidden="true"><path d="M3 6h18"></path><path d="M8 6V4h8v2"></path><path d="m19 6-1 14H6L5 6"></path></svg>' +
                  'Remove' +
                '</button>' +
              '</div>' +
              '<div class="vcAsmUrlGrid vcAsmUrlGrid--custom">' +
                '<div class="vcAsmFieldGroup is-full">' +
                  '<label class="vcAsmLabel">Absolute URL</label>' +
                  '<input type="text" class="vcAsmInput" data-custom-field="loc" data-custom-id="' + escapeHtml(row.id) + '" value="' + escapeHtml(row.loc) + '" placeholder="https://example.com/custom-page">' +
                '</div>' +
                '<div class="vcAsmFieldGroup">' +
                  '<label class="vcAsmLabel">Last Modified</label>' +
                  '<input type="date" class="vcAsmInput" data-custom-field="lastmod" data-custom-id="' + escapeHtml(row.id) + '" value="' + escapeHtml(row.lastmod) + '">' +
                '</div>' +
                '<div class="vcAsmFieldGroup">' +
                  '<label class="vcAsmLabel">Changefreq</label>' +
                  '<select class="vcAsmSelect" data-custom-field="changefreq" data-custom-id="' + escapeHtml(row.id) + '">' +
                    buildChangefreqOptions(row.changefreq, true) +
                  '</select>' +
                '</div>' +
                '<div class="vcAsmFieldGroup">' +
                  '<label class="vcAsmLabel">Priority</label>' +
                  '<input type="number" class="vcAsmInput" min="0" max="1" step="0.1" data-custom-field="priority" data-custom-id="' + escapeHtml(row.id) + '" value="' + escapeHtml(row.priority) + '" placeholder="0.8">' +
                '</div>' +
              '</div>' +
            '</article>';
        }).join('');
      }

      function manualIsDirty() {
        return serializeManual(state.manual) !== state.snapshotManual;
      }

      function codeIsDirty() {
        return normalizeCode(codeInput.value) !== state.snapshotRawCode;
      }

      function hasUnsavedChanges() {
        return state.mode === 'manual' ? manualIsDirty() : codeIsDirty();
      }

      function refreshViewButton() {
        if (state.fileExists && state.liveUrl) {
          viewButton.href = state.liveUrl;
          viewButton.classList.remove('is-disabled');
          viewButton.removeAttribute('aria-disabled');
        } else {
          viewButton.href = '#';
          viewButton.classList.add('is-disabled');
          viewButton.setAttribute('aria-disabled', 'true');
        }
      }

      function refreshButtons() {
        const dirty = hasUnsavedChanges();
        const canSave = !state.saving && !state.loading && (dirty || !state.fileExists);
        saveButton.disabled = !canSave;
        resetButton.disabled = state.saving || state.loading || (!dirty && state.fileExists);
        reloadButton.disabled = state.loading || state.saving;
        createButton.disabled = state.loading || state.saving;
        addCustomButton.disabled = state.loading || state.saving;
      }

      function getCurrentXml() {
        if (state.mode === 'manual') {
          return buildXmlFromManual(state.manual, true);
        }

        return normalizeCode(codeInput.value);
      }

      function renderPreview() {
        const currentXml = getCurrentXml();
        preview.textContent = currentXml === '' ? '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="<?php echo VC_ASM_XMLNS; ?>"></urlset>\n' : currentXml;
        previewMeta.innerHTML = 'Root file: <code>/sitemap.xml</code> | Last saved: <code>' + escapeHtml(formatDate(state.lastSavedAt)) + '</code>';

        if (state.mode === 'manual') {
          modeMeta.innerHTML = 'Manual mode saves a generated <code>sitemap.xml</code> file from the page list and custom URL rows shown above.';
        } else {
          modeMeta.innerHTML = 'Raw XML mode saves the file exactly as shown in the editor after XML validation succeeds.';
        }

        refreshViewButton();
        refreshButtons();
      }

      function applyModeClasses(targetMode) {
        state.mode = targetMode === 'code' ? 'code' : 'manual';
        modeManualButton.classList.toggle('is-active', state.mode === 'manual');
        modeCodeButton.classList.toggle('is-active', state.mode === 'code');
        modeManualButton.setAttribute('aria-selected', state.mode === 'manual' ? 'true' : 'false');
        modeCodeButton.setAttribute('aria-selected', state.mode === 'code' ? 'true' : 'false');
        manualMode.classList.toggle('is-active', state.mode === 'manual');
        codeMode.classList.toggle('is-active', state.mode === 'code');
      }

      function setMode(nextMode) {
        const targetMode = nextMode === 'code' ? 'code' : 'manual';
        if (state.mode === targetMode) {
          return;
        }

        if (targetMode === 'code') {
          state.rawCode = buildXmlFromManual(state.manual, true);
          codeInput.value = state.rawCode;
          applyModeClasses('code');
          renderPreview();
          return;
        }

        try {
          state.rawCode = normalizeCode(codeInput.value);
          state.manual = parseXmlToManual(state.rawCode);
          renderAutoList();
          renderCustomList();
          applyModeClasses('manual');
          renderPreview();
        } catch (error) {
          showSwal(error.message || 'Raw XML could not be parsed.', 'is-danger', 'Invalid XML');
        }
      }

      function updateAutoField(seo, field, value) {
        state.manual.auto_urls = state.manual.auto_urls.map(function (row) {
          if (row.seo !== seo) {
            return row;
          }

          const next = Object.assign({}, row);
          if (field === 'include') {
            next.include = normalizeBoolean(value, row.include);
          } else if (field === 'changefreq') {
            next.changefreq = normalizeChangefreq(value, row.default_changefreq);
          } else if (field === 'priority') {
            next.priority = normalizePriority(value, row.default_priority);
          }

          return next;
        });
      }

      function updateCustomField(id, field, value) {
        state.manual.custom_urls = state.manual.custom_urls.map(function (row) {
          if (row.id !== id) {
            return row;
          }

          const next = Object.assign({}, row);
          if (field === 'enabled') {
            next.enabled = normalizeBoolean(value, row.enabled);
          } else if (field === 'loc') {
            next.loc = String(value || '').trim();
          } else if (field === 'lastmod') {
            next.lastmod = normalizeDate(value);
          } else if (field === 'changefreq') {
            next.changefreq = normalizeChangefreq(value, '');
          } else if (field === 'priority') {
            next.priority = normalizePriority(value, '');
          }

          return next;
        });
      }

      function applyLoadData(data, message, tone) {
        state.fileExists = Boolean(data && data.file_exists);
        state.liveUrl = String(data && data.live_url ? data.live_url : '');
        state.absolutePath = String(data && data.absolute_path ? data.absolute_path : '');
        state.lastSavedAt = String(data && data.updated_at ? data.updated_at : '');
        state.catalog = ensureCatalog(data && data.catalog ? data.catalog : []);
        state.manual = ensureManualShape(data && data.manual_data ? data.manual_data : null);
        state.snapshotManual = serializeManual(state.manual);
        state.rawCode = normalizeCode(data && data.raw_code ? data.raw_code : '');
        state.snapshotRawCode = state.rawCode;
        codeInput.value = state.rawCode;

        renderAutoList();
        renderCustomList();

        if (data && data.force_code_mode) {
          applyModeClasses('code');
        } else {
          applyModeClasses(state.mode);
        }

        renderPreview();

        if (message) {
          showSwal(message, tone || 'is-success');
        }

        if (data && data.load_warning) {
          showSwal(data.load_warning, 'is-warning', 'Manual Mode Warning');
        }
      }

      async function request(action, options) {
        const settings = Object.assign({
          method: 'GET',
          body: null
        }, options || {});

        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('action', action);

        const fetchOptions = {
          method: settings.method,
          headers: settings.body ? { 'Content-Type': 'application/json' } : {}
        };

        if (settings.body) {
          fetchOptions.body = JSON.stringify(settings.body);
        }

        let response;

        try {
          response = await fetch(url.toString(), fetchOptions);
        } catch (error) {
          throw new Error('Sitemap manager endpoint could not be reached.');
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

      async function loadSitemap(successTone, successMessage) {
        state.loading = true;
        refreshButtons();

        try {
          const response = await request('load');
          applyLoadData(response.data || {}, successMessage || '', successTone || '');
        } catch (error) {
          showSwal(error.message || 'Could not load sitemap.xml.', 'is-danger');
        } finally {
          state.loading = false;
          refreshButtons();
        }
      }

      async function createDefaultSitemap() {
        const confirmed = await confirmSwal(
          'Create Default sitemap.xml?',
          'This will rebuild the root sitemap.xml from the mapped page list and remove any unsaved manual editor changes.',
          'Create Default',
          'warning'
        );

        if (!confirmed) {
          return;
        }

        state.saving = true;
        refreshButtons();

        try {
          const response = await request('create_default', {
            method: 'POST'
          });
          applyLoadData(response.data || {}, response.message || 'sitemap.xml created successfully.', 'is-success');
        } catch (error) {
          showSwal(error.message || 'Could not create sitemap.xml.', 'is-danger');
        } finally {
          state.saving = false;
          refreshButtons();
        }
      }

      async function saveCurrentMode() {
        state.saving = true;
        refreshButtons();

        try {
          if (state.mode === 'manual') {
            const response = await request('save_manual', {
              method: 'POST',
              body: {
                manual: state.manual
              }
            });
            applyLoadData(response.data || {}, response.message || 'sitemap.xml updated successfully.', 'is-success');
          } else {
            state.rawCode = normalizeCode(codeInput.value);
            const response = await request('save_code', {
              method: 'POST',
              body: {
                raw_code: state.rawCode
              }
            });
            applyLoadData(response.data || {}, response.message || 'sitemap.xml code updated successfully.', 'is-success');
          }
        } catch (error) {
          showSwal(error.message || 'Could not save sitemap.xml.', 'is-danger');
        } finally {
          state.saving = false;
          refreshButtons();
        }
      }

      function resetCurrentMode() {
        if (state.mode === 'manual') {
          state.manual = ensureManualShape(JSON.parse(state.snapshotManual));
          renderAutoList();
          renderCustomList();
        } else {
          codeInput.value = state.snapshotRawCode;
          state.rawCode = state.snapshotRawCode;
        }

        renderPreview();
      }

      modeManualButton.addEventListener('click', function () {
        setMode('manual');
      });

      modeCodeButton.addEventListener('click', function () {
        setMode('code');
      });

      searchInput.addEventListener('input', function () {
        state.autoSearch = searchInput.value;
        renderAutoList();
      });

      autoList.addEventListener('input', function (event) {
        const seo = String(event.target.getAttribute('data-seo') || '').trim();
        const field = String(event.target.getAttribute('data-auto-field') || '').trim();
        if (!seo || !field) {
          return;
        }

        updateAutoField(seo, field, field === 'include' ? event.target.checked : event.target.value);
        renderPreview();
      });

      customList.addEventListener('input', function (event) {
        const id = String(event.target.getAttribute('data-custom-id') || '').trim();
        const field = String(event.target.getAttribute('data-custom-field') || '').trim();
        if (!id || !field) {
          return;
        }

        updateCustomField(id, field, field === 'enabled' ? event.target.checked : event.target.value);
        renderPreview();
      });

      customList.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-custom]');
        if (!removeButton) {
          return;
        }

        const id = String(removeButton.getAttribute('data-remove-custom') || '').trim();
        if (!id) {
          return;
        }

        state.manual.custom_urls = state.manual.custom_urls.filter(function (row) {
          return row.id !== id;
        });
        renderCustomList();
        renderPreview();
      });

      addCustomButton.addEventListener('click', function () {
        state.manual.custom_urls.push(createEmptyCustomUrl());
        renderCustomList();
        renderPreview();
      });

      codeInput.addEventListener('input', function () {
        state.rawCode = normalizeCode(codeInput.value);
        renderPreview();
      });

      createButton.addEventListener('click', function () {
        createDefaultSitemap();
      });

      reloadButton.addEventListener('click', function () {
        loadSitemap('is-info', 'sitemap.xml reloaded from disk.');
      });

      saveButton.addEventListener('click', function () {
        if (!saveButton.disabled) {
          saveCurrentMode();
        }
      });

      resetButton.addEventListener('click', function () {
        if (!resetButton.disabled) {
          resetCurrentMode();
        }
      });

      window.addEventListener('beforeunload', function (event) {
        if (!hasUnsavedChanges()) {
          return;
        }

        event.preventDefault();
        event.returnValue = '';
      });

      loadSitemap();
    })();
  </script>
</body>

</html>
<?php
function vcAsmRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcAsmPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);

        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcAsmMappingsTable(): string
{
    return vc_db_table('mp');
}

function vcAsmEnsureMappingsTable(): void
{
    $table = vcAsmMappingsTable();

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

function vcAsmSitemapPath(string $projectRoot): string
{
    return $projectRoot . DIRECTORY_SEPARATOR . 'sitemap.xml';
}

function vcAsmLiveUrl(): string
{
    $siteUrl = defined('SITE_URL') ? (string) SITE_URL : '';
    if ($siteUrl === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $siteUrl = $scheme . '://' . $host;
    }

    return rtrim($siteUrl, '/') . '/sitemap.xml';
}

function vcAsmLoadPayload(string $projectRoot): array
{
    vcAsmEnsureMappingsTable();

    $path = vcAsmSitemapPath($projectRoot);
    $fileExists = is_file($path);
    $catalog = vcAsmFetchAutoPages($projectRoot);
    $loadWarning = '';
    $forceCodeMode = false;

    if ($fileExists) {
        $rawCode = vcAsmReadSitemapXml($path);

        try {
            $entries = vcAsmParseSitemapXml($rawCode, false);
            $manualData = vcAsmBuildManualData($catalog, $entries);
        } catch (Throwable $exception) {
            $manualData = vcAsmDefaultManualData($catalog);
            $loadWarning = 'The live sitemap.xml could not be parsed into manual mode. Raw XML mode has been loaded so you can review or fix the file directly.';
            $forceCodeMode = true;
        }
    } else {
        $manualData = vcAsmDefaultManualData($catalog);
        $rawCode = vcAsmBuildSitemapXml($manualData, true);
    }

    return array(
        'file_exists' => $fileExists,
        'absolute_path' => $path,
        'live_url' => vcAsmLiveUrl(),
        'updated_at' => $fileExists ? gmdate('c', (int) filemtime($path)) : '',
        'catalog' => $catalog,
        'manual_data' => $manualData,
        'raw_code' => $rawCode,
        'load_warning' => $loadWarning,
        'force_code_mode' => $forceCodeMode,
    );
}

function vcAsmCreateDefaultPayload(string $projectRoot): array
{
    vcAsmEnsureMappingsTable();

    $catalog = vcAsmFetchAutoPages($projectRoot);
    if (count($catalog) < 1) {
        throw new RuntimeException('No mapped pages were found in vc_mp. Add page mappings first, then create sitemap.xml.', 422);
    }

    $manualData = vcAsmDefaultManualData($catalog);
    $rawCode = vcAsmBuildSitemapXml($manualData, false);
    vcAsmWriteSitemapXml($projectRoot, $rawCode);

    return vcAsmLoadPayload($projectRoot);
}

function vcAsmSaveManualPayload(string $projectRoot, array $payload): array
{
    vcAsmEnsureMappingsTable();

    $manual = $payload['manual'] ?? array();
    if (!is_array($manual)) {
        throw new RuntimeException('Manual sitemap payload is invalid.', 422);
    }

    $catalog = vcAsmFetchAutoPages($projectRoot);
    $normalizedManual = vcAsmNormalizeManualPayload($manual, $catalog);
    $rawCode = vcAsmBuildSitemapXml($normalizedManual, false);
    vcAsmWriteSitemapXml($projectRoot, $rawCode);

    return vcAsmLoadPayload($projectRoot);
}

function vcAsmSaveCodePayload(string $projectRoot, array $payload): array
{
    vcAsmEnsureMappingsTable();

    $rawCode = vcAsmNormalizeXmlCode((string) ($payload['raw_code'] ?? ''));
    vcAsmParseSitemapXml($rawCode, true);
    vcAsmWriteSitemapXml($projectRoot, $rawCode);

    return vcAsmLoadPayload($projectRoot);
}

function vcAsmFetchAutoPages(string $projectRoot): array
{
    static $cache = array();

    if (isset($cache[$projectRoot])) {
        return $cache[$projectRoot];
    }

    $routes = vcAsmDiscoverPageRoutes($projectRoot);
    $table = vcAsmMappingsTable();
    $statement = vc_db()->query(
        "SELECT `id`, `page_name`, `seo`, `schema`, `body`, `status`
         FROM `{$table}`
         WHERE TRIM(`seo`) <> ''
         ORDER BY FIELD(`status`, 'locked', 'unlocked'), `page_name` ASC, `id` ASC"
    );
    $rows = $statement ? $statement->fetchAll() : array();
    $pages = array();
    $seen = array();

    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }

        $seo = vcAsmSafeFileName((string) ($row['seo'] ?? ''));
        if ($seo === '' || !isset($routes[$seo])) {
            continue;
        }

        $route = $routes[$seo];
        $loc = vcAsmAbsoluteUrl((string) ($route['page_url'] ?? ''));
        $locKey = vcAsmUrlKey($loc);
        if (isset($seen[$locKey])) {
            continue;
        }

        $schema = vcAsmSafeFileName((string) ($row['schema'] ?? ''));
        $body = vcAsmSafeFileName((string) ($row['body'] ?? ''));
        $pageFile = trim((string) ($route['page_file'] ?? ''));
        $mtime = vcAsmLatestMtime(
            array_filter(
                array(
                    $pageFile !== '' ? $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $pageFile) : '',
                    $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'seo' . DIRECTORY_SEPARATOR . $seo,
                    $schema !== '' ? $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'shm' . DIRECTORY_SEPARATOR . $schema : '',
                    $body !== '' ? $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'pgs' . DIRECTORY_SEPARATOR . $body : '',
                ),
                static function ($path): bool {
                    return is_string($path) && $path !== '';
                }
            )
        );

        $pageUrl = (string) ($route['page_url'] ?? '');
        $pages[] = array(
            'mapping_id' => (int) ($row['id'] ?? 0),
            'page_name' => vcAsmResolvePageName((string) ($row['page_name'] ?? ''), $pageUrl),
            'page_url' => $pageUrl,
            'page_file' => $pageFile,
            'seo' => $seo,
            'loc' => $loc,
            'lastmod' => vcAsmFormatLastmod($mtime),
            'default_changefreq' => vcAsmDefaultChangefreq($pageUrl),
            'default_priority' => vcAsmDefaultPriority($pageUrl),
        );

        $seen[$locKey] = true;
    }

    usort(
        $pages,
        static function (array $left, array $right): int {
            $leftUrl = (string) ($left['page_url'] ?? '');
            $rightUrl = (string) ($right['page_url'] ?? '');

            if ($leftUrl === '/' && $rightUrl !== '/') {
                return -1;
            }

            if ($rightUrl === '/' && $leftUrl !== '/') {
                return 1;
            }

            return strcmp((string) ($left['loc'] ?? ''), (string) ($right['loc'] ?? ''));
        }
    );

    $cache[$projectRoot] = $pages;

    return $cache[$projectRoot];
}

function vcAsmDefaultManualData(array $catalog): array
{
    $autoUrls = array();

    foreach ($catalog as $row) {
        if (!is_array($row)) {
            continue;
        }

        $autoUrls[] = array(
            'mapping_id' => (int) ($row['mapping_id'] ?? 0),
            'page_name' => (string) ($row['page_name'] ?? ''),
            'page_url' => (string) ($row['page_url'] ?? ''),
            'page_file' => (string) ($row['page_file'] ?? ''),
            'seo' => (string) ($row['seo'] ?? ''),
            'loc' => (string) ($row['loc'] ?? ''),
            'lastmod' => (string) ($row['lastmod'] ?? ''),
            'include' => true,
            'changefreq' => (string) ($row['default_changefreq'] ?? 'monthly'),
            'priority' => (string) ($row['default_priority'] ?? '0.8'),
            'default_changefreq' => (string) ($row['default_changefreq'] ?? 'monthly'),
            'default_priority' => (string) ($row['default_priority'] ?? '0.8'),
        );
    }

    return array(
        'auto_urls' => $autoUrls,
        'custom_urls' => array(),
    );
}

function vcAsmBuildManualData(array $catalog, array $entries): array
{
    $entryMap = array();

    foreach ($entries as $entry) {
        if (!is_array($entry)) {
            continue;
        }

        $loc = trim((string) ($entry['loc'] ?? ''));
        if ($loc === '') {
            continue;
        }

        $key = vcAsmUrlKey($loc);
        if (!isset($entryMap[$key])) {
            $entryMap[$key] = $entry;
        }
    }

    $manualData = vcAsmDefaultManualData($catalog);
    $manualData['auto_urls'] = array_map(
        static function (array $row) use (&$entryMap): array {
            $key = vcAsmUrlKey((string) ($row['loc'] ?? ''));
            $entry = $entryMap[$key] ?? null;
            if ($entry !== null) {
                unset($entryMap[$key]);
            }

            $row['include'] = $entry !== null;
            if ($entry !== null) {
                $row['changefreq'] = vcAsmNormalizeChangefreq((string) ($entry['changefreq'] ?? ''), false, (string) ($row['default_changefreq'] ?? 'monthly'));
                $row['priority'] = vcAsmNormalizePriority((string) ($entry['priority'] ?? ''), false, (string) ($row['default_priority'] ?? '0.8'));
            }

            return $row;
        },
        $manualData['auto_urls']
    );

    $customUrls = array();
    $index = 1;

    foreach ($entryMap as $entry) {
        $customUrls[] = array(
            'id' => 'custom-' . $index,
            'enabled' => true,
            'loc' => (string) ($entry['loc'] ?? ''),
            'lastmod' => vcAsmNormalizeLastmod((string) ($entry['lastmod'] ?? ''), true),
            'changefreq' => vcAsmNormalizeChangefreq((string) ($entry['changefreq'] ?? ''), true, ''),
            'priority' => vcAsmNormalizePriority((string) ($entry['priority'] ?? ''), true, ''),
        );
        $index++;
    }

    $manualData['custom_urls'] = $customUrls;

    return $manualData;
}

function vcAsmNormalizeManualPayload(array $manual, array $catalog): array
{
    $default = vcAsmDefaultManualData($catalog);
    $postedAuto = isset($manual['auto_urls']) && is_array($manual['auto_urls']) ? $manual['auto_urls'] : array();
    $postedCustom = isset($manual['custom_urls']) && is_array($manual['custom_urls']) ? $manual['custom_urls'] : array();
    $postedAutoMap = array();

    foreach ($postedAuto as $row) {
        if (!is_array($row)) {
            continue;
        }

        $seo = vcAsmSafeFileName((string) ($row['seo'] ?? ''));
        if ($seo !== '') {
            $postedAutoMap[$seo] = $row;
        }
    }

    $normalizedAuto = array();
    foreach ($default['auto_urls'] as $row) {
        $posted = $postedAutoMap[(string) ($row['seo'] ?? '')] ?? array();
        $row['include'] = vcAsmNormalizeBool($posted['include'] ?? true);
        $row['changefreq'] = vcAsmNormalizeChangefreq((string) ($posted['changefreq'] ?? ($row['default_changefreq'] ?? 'monthly')), false, (string) ($row['default_changefreq'] ?? 'monthly'));
        $row['priority'] = vcAsmNormalizePriority((string) ($posted['priority'] ?? ($row['default_priority'] ?? '0.8')), false, (string) ($row['default_priority'] ?? '0.8'));
        $normalizedAuto[] = $row;
    }

    $normalizedCustom = array();
    $customIndex = 1;

    foreach ($postedCustom as $row) {
        if (!is_array($row)) {
            continue;
        }

        $enabled = vcAsmNormalizeBool($row['enabled'] ?? true);
        $locRaw = trim((string) ($row['loc'] ?? ''));
        $lastmodRaw = trim((string) ($row['lastmod'] ?? ''));
        $changefreqRaw = trim((string) ($row['changefreq'] ?? ''));
        $priorityRaw = trim((string) ($row['priority'] ?? ''));

        if ($locRaw === '' && $lastmodRaw === '' && $changefreqRaw === '' && $priorityRaw === '') {
            continue;
        }

        if ($locRaw === '') {
            throw new RuntimeException('Each custom sitemap row requires a URL.', 422);
        }

        $normalizedCustom[] = array(
            'id' => 'custom-' . $customIndex,
            'enabled' => $enabled,
            'loc' => vcAsmAbsoluteUrl($locRaw),
            'lastmod' => vcAsmNormalizeLastmod($lastmodRaw, true),
            'changefreq' => vcAsmNormalizeChangefreq($changefreqRaw, true, ''),
            'priority' => vcAsmNormalizePriority($priorityRaw, true, ''),
        );
        $customIndex++;
    }

    $includedCount = 0;
    foreach ($normalizedAuto as $row) {
        if (!empty($row['include'])) {
            $includedCount++;
        }
    }

    foreach ($normalizedCustom as $row) {
        if (!empty($row['enabled'])) {
            $includedCount++;
        }
    }

    if ($includedCount < 1) {
        throw new RuntimeException('At least one sitemap URL is required before saving.', 422);
    }

    return array(
        'auto_urls' => $normalizedAuto,
        'custom_urls' => $normalizedCustom,
    );
}

function vcAsmBuildSitemapXml(array $manualData, bool $allowEmpty): string
{
    vcAsmAssertDomAvailable();

    $entries = array();
    $seen = array();

    $autoUrls = isset($manualData['auto_urls']) && is_array($manualData['auto_urls']) ? $manualData['auto_urls'] : array();
    foreach ($autoUrls as $row) {
        if (!is_array($row) || empty($row['include'])) {
            continue;
        }

        $loc = vcAsmAbsoluteUrl((string) ($row['loc'] ?? ''));
        $key = vcAsmUrlKey($loc);
        if (isset($seen[$key])) {
            continue;
        }

        $seen[$key] = true;
        $entries[] = array(
            'loc' => $loc,
            'lastmod' => vcAsmNormalizeLastmod((string) ($row['lastmod'] ?? ''), true),
            'changefreq' => vcAsmNormalizeChangefreq((string) ($row['changefreq'] ?? ''), true, ''),
            'priority' => vcAsmNormalizePriority((string) ($row['priority'] ?? ''), true, ''),
        );
    }

    $customUrls = isset($manualData['custom_urls']) && is_array($manualData['custom_urls']) ? $manualData['custom_urls'] : array();
    foreach ($customUrls as $row) {
        if (!is_array($row) || empty($row['enabled'])) {
            continue;
        }

        $loc = vcAsmAbsoluteUrl((string) ($row['loc'] ?? ''));
        $key = vcAsmUrlKey($loc);
        if (isset($seen[$key])) {
            continue;
        }

        $seen[$key] = true;
        $entries[] = array(
            'loc' => $loc,
            'lastmod' => vcAsmNormalizeLastmod((string) ($row['lastmod'] ?? ''), true),
            'changefreq' => vcAsmNormalizeChangefreq((string) ($row['changefreq'] ?? ''), true, ''),
            'priority' => vcAsmNormalizePriority((string) ($row['priority'] ?? ''), true, ''),
        );
    }

    if (!$allowEmpty && count($entries) < 1) {
        throw new RuntimeException('At least one sitemap URL is required.', 422);
    }

    $document = new DOMDocument('1.0', 'UTF-8');
    $document->formatOutput = true;

    $urlset = $document->createElementNS(VC_ASM_XMLNS, 'urlset');
    $document->appendChild($urlset);

    foreach ($entries as $entry) {
        $urlNode = $document->createElementNS(VC_ASM_XMLNS, 'url');
        $urlset->appendChild($urlNode);

        $locNode = $document->createElementNS(VC_ASM_XMLNS, 'loc');
        $locNode->appendChild($document->createTextNode((string) $entry['loc']));
        $urlNode->appendChild($locNode);

        if ((string) ($entry['lastmod'] ?? '') !== '') {
            $lastmodNode = $document->createElementNS(VC_ASM_XMLNS, 'lastmod');
            $lastmodNode->appendChild($document->createTextNode((string) $entry['lastmod']));
            $urlNode->appendChild($lastmodNode);
        }

        if ((string) ($entry['changefreq'] ?? '') !== '') {
            $changefreqNode = $document->createElementNS(VC_ASM_XMLNS, 'changefreq');
            $changefreqNode->appendChild($document->createTextNode((string) $entry['changefreq']));
            $urlNode->appendChild($changefreqNode);
        }

        if ((string) ($entry['priority'] ?? '') !== '') {
            $priorityNode = $document->createElementNS(VC_ASM_XMLNS, 'priority');
            $priorityNode->appendChild($document->createTextNode((string) $entry['priority']));
            $urlNode->appendChild($priorityNode);
        }
    }

    $xml = $document->saveXML();
    if ($xml === false) {
        throw new RuntimeException('sitemap.xml could not be generated.', 500);
    }

    return vcAsmNormalizeXmlCode($xml);
}

function vcAsmReadSitemapXml(string $absolutePath): string
{
    if (!is_file($absolutePath)) {
        throw new RuntimeException('sitemap.xml could not be found.', 404);
    }

    $size = (int) filesize($absolutePath);
    if ($size > VC_ASM_FILE_MAX_SIZE) {
        throw new RuntimeException('sitemap.xml is too large to manage here.', 413);
    }

    $content = file_get_contents($absolutePath);
    if ($content === false) {
        throw new RuntimeException('sitemap.xml could not be read.', 500);
    }

    return vcAsmNormalizeXmlCode($content);
}

function vcAsmWriteSitemapXml(string $projectRoot, string $rawCode): void
{
    $path = vcAsmSitemapPath($projectRoot);
    $content = vcAsmNormalizeXmlCode($rawCode);

    if (strlen($content) > VC_ASM_FILE_MAX_SIZE) {
        throw new RuntimeException('sitemap.xml is too large to save from here.', 413);
    }

    if (file_put_contents($path, $content, LOCK_EX) === false) {
        throw new RuntimeException('sitemap.xml could not be written. Check file permissions.', 500);
    }

    clearstatcache(true, $path);
}

function vcAsmNormalizeXmlCode(string $value): string
{
    $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
    $value = str_replace(array("\r\n", "\r"), "\n", $value);
    $value = trim($value);

    if ($value === '') {
        return '';
    }

    if (preg_match('~<\?(?!xml\b)~i', $value)) {
        throw new RuntimeException('sitemap.xml cannot contain PHP tags.', 422);
    }

    return $value . PHP_EOL;
}

function vcAsmParseSitemapXml(string $content, bool $requireEntries): array
{
    vcAsmAssertDomAvailable();

    $xml = vcAsmNormalizeXmlCode($content);
    if ($xml === '') {
        if ($requireEntries) {
            throw new RuntimeException('sitemap.xml cannot be empty.', 422);
        }

        return array();
    }

    $internalErrors = libxml_use_internal_errors(true);
    libxml_clear_errors();

    $document = new DOMDocument('1.0', 'UTF-8');
    $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS);
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($internalErrors);

    if (!$loaded) {
        throw new RuntimeException('Invalid sitemap.xml. ' . vcAsmXmlErrorMessage($errors), 422);
    }

    $root = $document->documentElement;
    if (!$root instanceof DOMElement || strtolower((string) $root->localName) !== 'urlset') {
        throw new RuntimeException('The sitemap XML root must be <urlset>.', 422);
    }

    $entries = array();
    foreach ($root->childNodes as $childNode) {
        if (!$childNode instanceof DOMElement || strtolower((string) $childNode->localName) !== 'url') {
            continue;
        }

        $loc = vcAsmChildElementText($childNode, 'loc');
        if ($loc === '') {
            throw new RuntimeException('Each <url> entry requires a <loc> value.', 422);
        }

        $entries[] = array(
            'loc' => vcAsmAbsoluteUrl($loc),
            'lastmod' => vcAsmNormalizeLastmod(vcAsmChildElementText($childNode, 'lastmod'), true),
            'changefreq' => vcAsmNormalizeChangefreq(vcAsmChildElementText($childNode, 'changefreq'), true, ''),
            'priority' => vcAsmNormalizePriority(vcAsmChildElementText($childNode, 'priority'), true, ''),
        );
    }

    if ($requireEntries && count($entries) < 1) {
        throw new RuntimeException('At least one <url> entry is required in sitemap.xml.', 422);
    }

    return $entries;
}

function vcAsmChildElementText(DOMElement $element, string $localName): string
{
    $localName = strtolower(trim($localName));

    foreach ($element->childNodes as $childNode) {
        if ($childNode instanceof DOMElement && strtolower((string) $childNode->localName) === $localName) {
            return trim($childNode->textContent);
        }
    }

    return '';
}

function vcAsmXmlErrorMessage(array $errors): string
{
    $messages = array();

    foreach ($errors as $error) {
        if (!$error instanceof LibXMLError) {
            continue;
        }

        $message = trim((string) $error->message);
        if ($message !== '') {
            $messages[] = $message;
        }

        if (count($messages) >= 3) {
            break;
        }
    }

    return count($messages) > 0 ? implode(' ', $messages) : 'Please check the XML syntax.';
}

function vcAsmAssertDomAvailable(): void
{
    if (!class_exists('DOMDocument')) {
        throw new RuntimeException('DOM extension is required to manage sitemap.xml here.', 500);
    }
}

function vcAsmDiscoverPageRoutes(string $projectRoot): array
{
    static $cache = array();

    if (isset($cache[$projectRoot])) {
        return $cache[$projectRoot];
    }

    $map = array();
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($projectRoot, FilesystemIterator::SKIP_DOTS)
    );

    $skipPrefixes = array(
        $projectRoot . DIRECTORY_SEPARATOR . 'vc-admin' . DIRECTORY_SEPARATOR,
        $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR,
        $projectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR,
        $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR,
        $projectRoot . DIRECTORY_SEPARATOR . 'AMINITIES' . DIRECTORY_SEPARATOR,
    );

    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile() || strtolower((string) $fileInfo->getExtension()) !== 'php') {
            continue;
        }

        $absolutePath = $fileInfo->getPathname();
        $normalizedPath = str_replace('/', DIRECTORY_SEPARATOR, $absolutePath);

        $skip = false;
        foreach ($skipPrefixes as $prefix) {
            if (strpos($normalizedPath, $prefix) === 0) {
                $skip = true;
                break;
            }
        }

        if ($skip) {
            continue;
        }

        $content = @file_get_contents($absolutePath);
        if ($content === false) {
            continue;
        }

        if (!preg_match('~vc-includes/seo/([A-Za-z0-9_-]+-seo\.php)~i', str_replace('\\', '/', $content), $matches)) {
            continue;
        }

        $seo = vcAsmSafeFileName((string) ($matches[1] ?? ''));
        if ($seo === '' || isset($map[$seo])) {
            continue;
        }

        $relativePath = ltrim(str_replace('\\', '/', substr($absolutePath, strlen($projectRoot))), '/');
        $map[$seo] = array(
            'page_file' => $relativePath,
            'page_url' => vcAsmRelativePageUrl($relativePath),
        );
    }

    $cache[$projectRoot] = $map;

    return $cache[$projectRoot];
}

function vcAsmRelativePageUrl(string $relativePath): string
{
    $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
    if ($relativePath === '') {
        return '';
    }

    if (strtolower($relativePath) === 'index.php') {
        return '/';
    }

    return '/' . preg_replace('~\.php$~i', '', $relativePath);
}

function vcAsmAbsoluteUrl(string $value): string
{
    $value = trim(str_replace(array("\r", "\n"), '', $value));
    if ($value === '') {
        return '';
    }

    if (strpos($value, '/') === 0 && !preg_match('~^https?://~i', $value)) {
        $value = rtrim(preg_replace('~/sitemap\.xml$~i', '', vcAsmLiveUrl()) ?: vcAsmLiveUrl(), '/') . $value;
    }

    if (!preg_match('~^https?://~i', $value)) {
        throw new RuntimeException('Sitemap URLs must be absolute or begin with "/".', 422);
    }

    $parts = parse_url($value);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        throw new RuntimeException('A valid absolute sitemap URL is required.', 422);
    }

    $scheme = strtolower((string) $parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        throw new RuntimeException('Only http and https URLs are allowed in sitemap.xml.', 422);
    }

    $host = strtolower((string) $parts['host']);
    $path = isset($parts['path']) ? (string) $parts['path'] : '/';
    $path = preg_replace('~/+~', '/', $path) ?: '/';
    if ($path !== '/') {
        $path = rtrim($path, '/');
    }

    $url = $scheme . '://' . $host;

    if (isset($parts['port']) && (int) $parts['port'] > 0) {
        $url .= ':' . (int) $parts['port'];
    }

    $url .= $path === '' ? '/' : $path;

    if (!empty($parts['query'])) {
        $url .= '?' . (string) $parts['query'];
    }

    return $url;
}

function vcAsmUrlKey(string $value): string
{
    return strtolower(vcAsmAbsoluteUrl($value));
}

function vcAsmNormalizeLastmod(string $value, bool $allowEmpty): string
{
    $value = trim($value);
    if ($value === '') {
        return $allowEmpty ? '' : gmdate('Y-m-d');
    }

    if (preg_match('~^(\d{4})-(\d{2})-(\d{2})$~', $value, $matches)) {
        $year = (int) ($matches[1] ?? 0);
        $month = (int) ($matches[2] ?? 0);
        $day = (int) ($matches[3] ?? 0);
        if (!checkdate($month, $day, $year)) {
            throw new RuntimeException('Invalid last modified date supplied for sitemap.xml.', 422);
        }

        return $value;
    }

    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable $exception) {
        throw new RuntimeException('Invalid last modified date supplied for sitemap.xml.', 422);
    }

    return $date->format('Y-m-d');
}

function vcAsmNormalizeChangefreq(string $value, bool $allowEmpty, string $fallback): string
{
    $value = strtolower(trim($value));
    if ($value === '') {
        return $allowEmpty ? '' : strtolower(trim($fallback));
    }

    $allowed = array('always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never');
    if (!in_array($value, $allowed, true)) {
        throw new RuntimeException('Invalid changefreq value supplied for sitemap.xml.', 422);
    }

    return $value;
}

function vcAsmNormalizePriority(string $value, bool $allowEmpty, string $fallback): string
{
    $value = trim($value);
    if ($value === '') {
        return $allowEmpty ? '' : trim($fallback);
    }

    if (!is_numeric($value)) {
        throw new RuntimeException('Priority must be a number between 0.0 and 1.0.', 422);
    }

    $priority = (float) $value;
    if ($priority < 0.0 || $priority > 1.0) {
        throw new RuntimeException('Priority must stay between 0.0 and 1.0.', 422);
    }

    return number_format($priority, 1, '.', '');
}

function vcAsmNormalizeBool($value): bool
{
    if (is_bool($value)) {
        return $value;
    }

    $value = strtolower(trim((string) $value));

    return in_array($value, array('1', 'true', 'yes', 'on'), true);
}

function vcAsmDefaultChangefreq(string $pageUrl): string
{
    if ($pageUrl === '/') {
        return 'weekly';
    }

    return 'monthly';
}

function vcAsmDefaultPriority(string $pageUrl): string
{
    if ($pageUrl === '/') {
        return '1.0';
    }

    return substr_count(trim($pageUrl, '/'), '/') > 0 ? '0.7' : '0.8';
}

function vcAsmLatestMtime(array $paths): int
{
    $latest = 0;

    foreach ($paths as $path) {
        if (!is_string($path) || $path === '' || !is_file($path)) {
            continue;
        }

        $mtime = (int) filemtime($path);
        if ($mtime > $latest) {
            $latest = $mtime;
        }
    }

    return $latest;
}

function vcAsmFormatLastmod(int $timestamp): string
{
    return $timestamp > 0 ? gmdate('Y-m-d', $timestamp) : '';
}

function vcAsmResolvePageName(string $pageName, string $pageUrl): string
{
    $pageName = trim($pageName);
    if ($pageName !== '') {
        return $pageName;
    }

    if ($pageUrl === '/' || $pageUrl === '') {
        return 'Home';
    }

    $segments = explode('/', trim($pageUrl, '/'));
    $lastSegment = (string) end($segments);
    $lastSegment = str_replace(array('-', '_'), ' ', $lastSegment);

    return ucwords(trim($lastSegment));
}

function vcAsmSafeFileName(string $value): string
{
    return trim(str_replace(array('\\', '/', "\0"), '', $value));
}
?>
