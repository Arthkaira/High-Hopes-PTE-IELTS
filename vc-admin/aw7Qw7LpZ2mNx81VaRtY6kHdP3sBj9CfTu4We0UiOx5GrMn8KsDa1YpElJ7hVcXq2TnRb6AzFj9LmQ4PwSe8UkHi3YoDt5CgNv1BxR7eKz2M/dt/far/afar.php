<?php
declare(strict_types=1);

const VC_AFAR_MAX_SCAN_FILE_SIZE = 2097152;
const VC_AFAR_PREVIEW_FILE_LIMIT = 120;
const VC_AFAR_PREVIEW_DB_LIMIT = 120;
const VC_AFAR_MAX_SNIPPETS_PER_FILE = 3;

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAfarAdminRoot = realpath(dirname(__DIR__, 2));
$vcAfarProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcAfarAdminRoot === false || $vcAfarProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAfarSessionBootstrap = $vcAfarProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAfarSessionBootstrap)) {
    require_once $vcAfarSessionBootstrap;
}

require_once $vcAfarProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

$vcAfarAction = trim((string) ($_GET['action'] ?? ''));

if ($vcAfarAction !== '') {
    try {
        switch ($vcAfarAction) {
            case 'load':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAfarLoadPayload($vcAfarProjectRoot),
                    )
                );
                break;

            case 'preview':
                vcAfarRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAfarPreviewPayload($vcAfarProjectRoot, vcAfarPayload()),
                    )
                );
                break;

            case 'apply':
                vcAfarRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'Find & replace completed successfully.',
                        'data' => vcAfarApplyPayload($vcAfarProjectRoot, vcAfarPayload()),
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
    .vcAfarPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.10) 0, rgba(14, 165, 233, 0) 25%),
        linear-gradient(180deg, #f5f8fd 0%, #edf4fb 100%);
    }

    .vcAfarPage,
    .vcAfarPage input,
    .vcAfarPage textarea,
    .vcAfarPage select,
    .vcAfarPage button,
    .vcAfarPage a {
      font-family: inherit;
    }

    .vcAfarPage code {
      display: inline;
      padding: 0;
      border: none;
      background: transparent;
      color: inherit;
      font-size: inherit;
      font-weight: inherit;
      box-shadow: none;
    }

    .vcAfarShell {
      display: grid;
      gap: 18px;
    }

    .vcAfarTop {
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

    .vcAfarTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcAfarCopy {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
      max-width: 84ch;
    }

    .vcAfarTools,
    .vcAfarPanelTools,
    .vcAfarCheckRow,
    .vcAfarResultMeta,
    .vcAfarTableActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAfarBtn {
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

    .vcAfarBtn:hover {
      color: #0f172a;
      text-decoration: none;
      border-color: rgba(14, 116, 144, 0.24);
      box-shadow: 0 14px 28px rgba(15, 23, 42, 0.09);
    }

    .vcAfarBtn.btn-primary,
    .vcAfarBtn.btn-success,
    .vcAfarBtn.btn-danger {
      border-color: transparent;
    }

    .vcAfarBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcAfarBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcAfarBtn.btn-danger {
      background: #dc3545;
      color: #ffffff;
    }

    .vcAfarBtn.btn-primary:hover,
    .vcAfarBtn.btn-success:hover,
    .vcAfarBtn.btn-danger:hover {
      color: #ffffff;
    }

    .vcAfarBtn[disabled] {
      opacity: 0.55;
      cursor: not-allowed;
      pointer-events: none;
      box-shadow: none;
    }

    .vcAfarBtnIcon {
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

    .vcAfarMain {
      display: grid;
      grid-template-columns: minmax(0, 1.15fr) minmax(320px, 0.85fr);
      gap: 18px;
      align-items: start;
    }

    .vcAfarPanel,
    .vcAfarSidePanel,
    .vcAfarSection,
    .vcAfarStatCard {
      border: 1px solid #dde6f0;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
    }

    .vcAfarPanel {
      padding: 18px;
      display: grid;
      gap: 18px;
    }

    .vcAfarSidePanel {
      padding: 18px;
      display: grid;
      gap: 14px;
      position: sticky;
      top: 88px;
    }

    .vcAfarSection {
      padding: 16px;
      display: grid;
      gap: 14px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
    }

    .vcAfarPanelHead,
    .vcAfarSectionHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcAfarPanelTitle,
    .vcAfarSectionTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcAfarPanelCopy,
    .vcAfarSectionCopy,
    .vcAfarHint,
    .vcAfarMeta {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcAfarGrid,
    .vcAfarOptionGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .vcAfarField {
      display: grid;
      gap: 8px;
    }

    .vcAfarField.is-full {
      grid-column: 1 / -1;
    }

    .vcAfarLabel {
      color: #0f172a;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcAfarInput,
    .vcAfarTextarea {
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

    .vcAfarTextarea {
      min-height: 110px;
      resize: vertical;
      line-height: 1.65;
    }

    .vcAfarInput:focus,
    .vcAfarTextarea:focus {
      border-color: #0ea5e9;
      box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
    }

    .vcAfarCheck {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: #0f172a;
      font-size: 12px;
      font-weight: 600;
      margin: 0;
      cursor: pointer;
    }

    .vcAfarCheck input {
      margin: 0;
    }

    .vcAfarTableList {
      display: grid;
      gap: 10px;
      max-height: 340px;
      overflow: auto;
      padding-right: 4px;
    }

    .vcAfarTableItem {
      padding: 12px 14px;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      display: grid;
      gap: 6px;
    }

    .vcAfarTableTop {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAfarTableName {
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
      line-height: 1.45;
      word-break: break-word;
    }

    .vcAfarBadge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 24px;
      padding: 0 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
    }

    .vcAfarBadge.is-success {
      background: rgba(34, 197, 94, 0.12);
      color: #15803d;
    }

    .vcAfarBadge.is-warning {
      background: rgba(245, 158, 11, 0.16);
      color: #b45309;
    }

    .vcAfarStats {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 14px;
    }

    .vcAfarStatCard {
      padding: 16px;
      display: grid;
      gap: 6px;
    }

    .vcAfarStatLabel {
      color: #64748b;
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      margin: 0;
    }

    .vcAfarStatValue {
      color: #0f172a;
      font-size: 26px;
      font-weight: 700;
      line-height: 1.1;
      margin: 0;
    }

    .vcAfarResultList {
      display: grid;
      gap: 10px;
      max-height: 420px;
      overflow: auto;
      padding-right: 4px;
    }

    .vcAfarResultItem {
      padding: 14px;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      display: grid;
      gap: 8px;
    }

    .vcAfarResultTitle {
      margin: 0;
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
      line-height: 1.5;
      word-break: break-word;
    }

    .vcAfarResultMeta {
      color: #64748b;
      font-size: 11px;
      line-height: 1.55;
    }

    .vcAfarSnippet {
      padding: 10px 12px;
      border-radius: 12px;
      background: #0f172a;
      color: #dbeafe;
      font: 12px/1.6 Consolas, Monaco, monospace;
      white-space: pre-wrap;
      word-break: break-word;
    }

    .vcAfarEmpty {
      margin: 0;
      padding: 22px;
      border: 1px dashed #d7e4ef;
      border-radius: 16px;
      background: #f8fbff;
      color: #64748b;
      font-size: 12px;
      line-height: 1.65;
      text-align: center;
    }

    .vcAfarSwalPopup {
      width: min(26rem, calc(100vw - 24px));
      border-radius: 18px;
      padding: 1.1rem;
    }

    .vcAfarSwalTitle {
      font-size: 18px;
      line-height: 1.3;
      font-weight: 700;
    }

    .vcAfarSwalText {
      font-size: 13px;
      line-height: 1.6;
    }

    .vcAfarSwalBtn {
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

    .vcAfarSwalBtn.swal-cancel {
      background: #64748b;
    }

    .vcAfarSwalBtn.swal-confirm {
      background: #0d6efd;
    }

    @media (max-width: 1299px) {
      .vcAfarMain {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAfarSidePanel {
        position: static;
      }
    }

    @media (max-width: 899px) {
      .vcAfarGrid,
      .vcAfarOptionGrid,
      .vcAfarStats {
        grid-template-columns: minmax(0, 1fr);
      }
    }

    @media (max-width: 767px) {
      .vcAfarTools,
      .vcAfarPanelTools,
      .vcAfarTableActions {
        width: 100%;
      }

      .vcAfarTools,
      .vcAfarPanelTools {
        justify-content: stretch;
      }

      .vcAfarBtn {
        width: 100%;
      }
    }
  </style>
</head>

<body class="vcAfarPage">
  <div class="container-scroller">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper"><br>
          <div class="vcAfarShell">
            <div class="vcAfarTop">
              <div>
                <h1 class="vcAfarTitle">Find &amp; Replace</h1>
                <p class="vcAfarCopy">Search and replace across website files, database text columns, or both. This tool always supports dry-run preview before applying changes, and works across selected tables and selected text file extensions.</p>
              </div>

              <div class="vcAfarTools">
                <button type="button" class="vcAfarBtn" id="vcAfarReloadBtn">
                  <svg viewBox="0 0 24 24" class="vcAfarBtnIcon" aria-hidden="true">
                    <path d="M3 7v6h6"></path>
                    <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                  </svg>
                  Reload
                </button>
                <button type="button" class="vcAfarBtn btn btn-primary" id="vcAfarPreviewBtn">
                  <svg viewBox="0 0 24 24" class="vcAfarBtnIcon" aria-hidden="true">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  Preview Matches
                </button>
                <button type="button" class="vcAfarBtn btn btn-success" id="vcAfarApplyBtn">
                  <svg viewBox="0 0 24 24" class="vcAfarBtnIcon" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5"></path>
                  </svg>
                  Apply Replace
                </button>
              </div>
            </div>

            <section class="vcAfarMain">
              <div class="vcAfarPanel">
                <div class="vcAfarPanelHead">
                  <div>
                    <h2 class="vcAfarPanelTitle">Configuration</h2>
                    <p class="vcAfarPanelCopy">Preview first, then apply only after reviewing the exact file and database matches. Leave the replacement field empty if you want to remove the matched text entirely.</p>
                  </div>
                </div>

                <section class="vcAfarSection">
                  <div class="vcAfarGrid">
                    <div class="vcAfarField">
                      <label class="vcAfarLabel" for="vcAfarSearchInput">Find</label>
                      <input type="text" class="vcAfarInput" id="vcAfarSearchInput" placeholder="Text to search across files and database">
                    </div>

                    <div class="vcAfarField">
                      <label class="vcAfarLabel" for="vcAfarBasePathInput">Base Path</label>
                      <input type="text" class="vcAfarInput" id="vcAfarBasePathInput" placeholder="/">
                      <p class="vcAfarHint">Relative to project root. Use <code>/</code> to scan the whole codebase.</p>
                    </div>

                    <div class="vcAfarField is-full">
                      <label class="vcAfarLabel" for="vcAfarReplaceInput">Replace With</label>
                      <textarea class="vcAfarTextarea" id="vcAfarReplaceInput" rows="4" spellcheck="false" placeholder="Replacement text"></textarea>
                    </div>
                  </div>
                </section>

                <section class="vcAfarSection">
                  <div class="vcAfarSectionHead">
                    <div>
                      <h3 class="vcAfarSectionTitle">Scope &amp; Options</h3>
                      <p class="vcAfarSectionCopy">Choose where the search runs, which text file extensions are scanned, and how the matcher should behave.</p>
                    </div>
                  </div>

                  <div class="vcAfarOptionGrid">
                    <div class="vcAfarField is-full">
                      <label class="vcAfarLabel">Search In</label>
                      <div class="vcAfarCheckRow">
                        <label class="vcAfarCheck">
                          <input type="checkbox" id="vcAfarScopeFiles" checked>
                          <span>Website Files</span>
                        </label>
                        <label class="vcAfarCheck">
                          <input type="checkbox" id="vcAfarScopeDatabase" checked>
                          <span>Database</span>
                        </label>
                      </div>
                    </div>

                    <div class="vcAfarField">
                      <label class="vcAfarLabel" for="vcAfarExtensionsInput">File Extensions</label>
                      <input type="text" class="vcAfarInput" id="vcAfarExtensionsInput" placeholder="php,html,css,js,json,txt,xml,md">
                    </div>

                    <div class="vcAfarField">
                      <label class="vcAfarLabel" for="vcAfarExcludeInput">Exclude Directories</label>
                      <input type="text" class="vcAfarInput" id="vcAfarExcludeInput" placeholder=".git,node_modules,vendor">
                    </div>

                    <div class="vcAfarField is-full">
                      <label class="vcAfarLabel">Match Rules</label>
                      <div class="vcAfarCheckRow">
                        <label class="vcAfarCheck">
                          <input type="checkbox" id="vcAfarCaseSensitive">
                          <span>Case Sensitive</span>
                        </label>
                        <label class="vcAfarCheck">
                          <input type="checkbox" id="vcAfarWholeWord">
                          <span>Whole Word Only</span>
                        </label>
                      </div>
                    </div>
                  </div>
                </section>

                <section class="vcAfarSection">
                  <div class="vcAfarSectionHead">
                    <div>
                      <h3 class="vcAfarSectionTitle">Database Tables</h3>
                      <p class="vcAfarSectionCopy" id="vcAfarTableMeta">Select the database tables whose text columns should be scanned and replaced.</p>
                    </div>

                    <div class="vcAfarTableActions">
                      <button type="button" class="vcAfarBtn" id="vcAfarSelectAllTablesBtn">Select All</button>
                      <button type="button" class="vcAfarBtn" id="vcAfarClearTablesBtn">Clear</button>
                    </div>
                  </div>

                  <div class="vcAfarTableList" id="vcAfarTableList">
                    <p class="vcAfarEmpty">Loading database tables...</p>
                  </div>
                </section>
              </div>

              <aside class="vcAfarSidePanel">
                <div>
                  <h2 class="vcAfarPanelTitle">Preview Summary</h2>
                  <p class="vcAfarMeta" id="vcAfarSummaryText">Run a preview to inspect matching files, matching database cells, and total occurrences before applying any replacement.</p>
                </div>

                <section class="vcAfarStats">
                  <article class="vcAfarStatCard">
                    <p class="vcAfarStatLabel">File Matches</p>
                    <p class="vcAfarStatValue" id="vcAfarFileMatchesValue">0</p>
                  </article>
                  <article class="vcAfarStatCard">
                    <p class="vcAfarStatLabel">DB Matches</p>
                    <p class="vcAfarStatValue" id="vcAfarDbMatchesValue">0</p>
                  </article>
                  <article class="vcAfarStatCard">
                    <p class="vcAfarStatLabel">Occurrences</p>
                    <p class="vcAfarStatValue" id="vcAfarOccurrencesValue">0</p>
                  </article>
                </section>

                <section class="vcAfarSection">
                  <div class="vcAfarSectionHead">
                    <div>
                      <h3 class="vcAfarSectionTitle">File Results</h3>
                      <p class="vcAfarSectionCopy" id="vcAfarFileSummary">No file preview has been run yet.</p>
                    </div>
                  </div>
                  <div class="vcAfarResultList" id="vcAfarFileResults">
                    <p class="vcAfarEmpty">Run preview to see file matches.</p>
                  </div>
                </section>

                <section class="vcAfarSection">
                  <div class="vcAfarSectionHead">
                    <div>
                      <h3 class="vcAfarSectionTitle">Database Results</h3>
                      <p class="vcAfarSectionCopy" id="vcAfarDbSummary">No database preview has been run yet.</p>
                    </div>
                  </div>
                  <div class="vcAfarResultList" id="vcAfarDbResults">
                    <p class="vcAfarEmpty">Run preview to see database matches.</p>
                  </div>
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
      const reloadButton = document.getElementById('vcAfarReloadBtn');
      const previewButton = document.getElementById('vcAfarPreviewBtn');
      const applyButton = document.getElementById('vcAfarApplyBtn');
      const findInput = document.getElementById('vcAfarSearchInput');
      const replaceInput = document.getElementById('vcAfarReplaceInput');
      const basePathInput = document.getElementById('vcAfarBasePathInput');
      const extensionsInput = document.getElementById('vcAfarExtensionsInput');
      const excludeInput = document.getElementById('vcAfarExcludeInput');
      const scopeFilesInput = document.getElementById('vcAfarScopeFiles');
      const scopeDatabaseInput = document.getElementById('vcAfarScopeDatabase');
      const caseSensitiveInput = document.getElementById('vcAfarCaseSensitive');
      const wholeWordInput = document.getElementById('vcAfarWholeWord');
      const tableList = document.getElementById('vcAfarTableList');
      const tableMeta = document.getElementById('vcAfarTableMeta');
      const selectAllTablesButton = document.getElementById('vcAfarSelectAllTablesBtn');
      const clearTablesButton = document.getElementById('vcAfarClearTablesBtn');
      const summaryText = document.getElementById('vcAfarSummaryText');
      const fileMatchesValue = document.getElementById('vcAfarFileMatchesValue');
      const dbMatchesValue = document.getElementById('vcAfarDbMatchesValue');
      const occurrencesValue = document.getElementById('vcAfarOccurrencesValue');
      const fileSummary = document.getElementById('vcAfarFileSummary');
      const dbSummary = document.getElementById('vcAfarDbSummary');
      const fileResults = document.getElementById('vcAfarFileResults');
      const dbResults = document.getElementById('vcAfarDbResults');

      const state = {
        loading: false,
        previewing: false,
        applying: false,
        tables: [],
        preview: null
      };

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function swalBase(options) {
        if (!window.Swal || typeof window.Swal.fire !== 'function') {
          return Promise.resolve({ isConfirmed: false, value: '' });
        }

        return window.Swal.fire(Object.assign({
          width: '26rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcAfarSwalPopup',
            title: 'vcAfarSwalTitle',
            htmlContainer: 'vcAfarSwalText',
            confirmButton: 'vcAfarSwalBtn swal-confirm',
            cancelButton: 'vcAfarSwalBtn swal-cancel'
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
        const busy = state.loading || state.previewing || state.applying;
        reloadButton.disabled = busy;
        previewButton.disabled = busy;
        applyButton.disabled = busy;
        selectAllTablesButton.disabled = busy;
        clearTablesButton.disabled = busy;
      }

      function renderTables() {
        if (state.tables.length < 1) {
          tableList.innerHTML = '<p class="vcAfarEmpty">No database tables with text-like columns were found.</p>';
          tableMeta.textContent = 'No database tables are currently available for text replacement.';
          return;
        }

        const replaceable = state.tables.filter(function (table) {
          return table.can_replace;
        }).length;

        tableMeta.innerHTML = replaceable + ' table(s) can be replaced directly. Tables without a primary key are listed for visibility and stay disabled because safe row-level updates are not possible there.';

        tableList.innerHTML = state.tables.map(function (table) {
          return '' +
            '<article class="vcAfarTableItem">' +
              '<div class="vcAfarTableTop">' +
                '<label class="vcAfarCheck">' +
                  '<input type="checkbox" class="vcAfarTableCheckbox" value="' + escapeHtml(table.name) + '"' + (table.can_replace ? ' checked' : ' disabled') + '>' +
                  '<span class="vcAfarTableName">' + escapeHtml(table.name) + '</span>' +
                '</label>' +
                '<span class="vcAfarBadge ' + (table.can_replace ? 'is-success' : 'is-warning') + '">' + escapeHtml(table.can_replace ? 'Ready' : 'Locked') + '</span>' +
              '</div>' +
              '<div class="vcAfarMeta">Text Columns: ' + escapeHtml(String(table.text_column_count)) + ' | Primary Keys: ' + escapeHtml(table.primary_keys.join(', ') || '-') + '</div>' +
            '</article>';
        }).join('');
      }

      function collectPayload() {
        const selectedTables = Array.prototype.map.call(
          tableList.querySelectorAll('.vcAfarTableCheckbox:checked'),
          function (checkbox) {
            return checkbox.value;
          }
        );

        return {
          search: findInput.value,
          replace: replaceInput.value,
          base_path: basePathInput.value,
          file_extensions: extensionsInput.value,
          exclude_dirs: excludeInput.value,
          search_files: scopeFilesInput.checked,
          search_database: scopeDatabaseInput.checked,
          case_sensitive: caseSensitiveInput.checked,
          whole_word: wholeWordInput.checked,
          tables: selectedTables
        };
      }

      function renderSummary(preview) {
        const fileStats = preview && preview.files ? preview.files : null;
        const dbStats = preview && preview.database ? preview.database : null;
        const totalOccurrences = Number(fileStats && fileStats.total_occurrences ? fileStats.total_occurrences : 0) + Number(dbStats && dbStats.total_occurrences ? dbStats.total_occurrences : 0);

        fileMatchesValue.textContent = String(fileStats && fileStats.matched_items ? fileStats.matched_items : 0);
        dbMatchesValue.textContent = String(dbStats && dbStats.matched_items ? dbStats.matched_items : 0);
        occurrencesValue.textContent = String(totalOccurrences);

        if (!preview) {
          summaryText.textContent = 'Run a preview to inspect matching files, matching database cells, and total occurrences before applying any replacement.';
          return;
        }

        summaryText.textContent = 'Preview completed. Review the matches below before applying replacements across files, database, or both.';
      }

      function renderFileResults(preview) {
        if (!preview || !preview.files) {
          fileSummary.textContent = 'No file preview has been run yet.';
          fileResults.innerHTML = '<p class="vcAfarEmpty">Run preview to see file matches.</p>';
          return;
        }

        const files = preview.files;
        fileSummary.textContent = files.matched_items + ' file result item(s) shown from ' + files.scanned_files + ' scanned file(s).';

        if (!Array.isArray(files.items) || files.items.length < 1) {
          fileResults.innerHTML = '<p class="vcAfarEmpty">No file matches were found for the current search.</p>';
          return;
        }

        fileResults.innerHTML = files.items.map(function (item) {
          const snippets = Array.isArray(item.snippets) ? item.snippets.map(function (snippet) {
            return '<div class="vcAfarSnippet">Line ' + escapeHtml(String(snippet.line)) + ': ' + escapeHtml(snippet.text) + '</div>';
          }).join('') : '';

          return '' +
            '<article class="vcAfarResultItem">' +
              '<p class="vcAfarResultTitle">' + escapeHtml(item.path) + '</p>' +
              '<div class="vcAfarResultMeta">' +
                '<span>Occurrences: ' + escapeHtml(String(item.occurrences)) + '</span>' +
                '<span>Size: ' + escapeHtml(item.size_text) + '</span>' +
              '</div>' +
              snippets +
            '</article>';
        }).join('');
      }

      function renderDatabaseResults(preview) {
        if (!preview || !preview.database) {
          dbSummary.textContent = 'No database preview has been run yet.';
          dbResults.innerHTML = '<p class="vcAfarEmpty">Run preview to see database matches.</p>';
          return;
        }

        const database = preview.database;
        dbSummary.textContent = database.matched_items + ' database result item(s) shown from ' + database.scanned_tables + ' scanned table(s).';

        if (!Array.isArray(database.items) || database.items.length < 1) {
          dbResults.innerHTML = '<p class="vcAfarEmpty">No database matches were found for the current search.</p>';
          return;
        }

        dbResults.innerHTML = database.items.map(function (item) {
          return '' +
            '<article class="vcAfarResultItem">' +
              '<p class="vcAfarResultTitle">' + escapeHtml(item.table) + ' :: ' + escapeHtml(item.column) + '</p>' +
              '<div class="vcAfarResultMeta">' +
                '<span>Row: ' + escapeHtml(item.row_label) + '</span>' +
                '<span>Occurrences: ' + escapeHtml(String(item.occurrences)) + '</span>' +
              '</div>' +
              '<div class="vcAfarSnippet">' + escapeHtml(item.snippet) + '</div>' +
            '</article>';
        }).join('');
      }

      function renderPreview(preview) {
        state.preview = preview;
        renderSummary(preview);
        renderFileResults(preview);
        renderDatabaseResults(preview);
      }

      function applyLoadData(data) {
        state.tables = Array.isArray(data && data.tables) ? data.tables : [];

        const defaults = data && data.defaults ? data.defaults : {};
        findInput.value = '';
        replaceInput.value = '';
        basePathInput.value = String(defaults.base_path || '/');
        extensionsInput.value = String(defaults.file_extensions || 'php,html,htm,css,js,json,txt,xml,md');
        excludeInput.value = String(defaults.exclude_dirs || '.git,node_modules,vendor');
        scopeFilesInput.checked = Boolean(defaults.search_files);
        scopeDatabaseInput.checked = Boolean(defaults.search_database);
        caseSensitiveInput.checked = Boolean(defaults.case_sensitive);
        wholeWordInput.checked = Boolean(defaults.whole_word);

        renderTables();
        renderPreview(null);
      }

      async function request(action, body) {
        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('action', action);

        const fetchOptions = {
          method: body ? 'POST' : 'GET',
          headers: body ? { 'Content-Type': 'application/json' } : {}
        };

        if (body) {
          fetchOptions.body = JSON.stringify(body);
        }

        let response;

        try {
          response = await fetch(url.toString(), fetchOptions);
        } catch (error) {
          throw new Error('Find & replace endpoint could not be reached.');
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

      async function loadTool() {
        state.loading = true;
        refreshButtons();

        try {
          const response = await request('load');
          applyLoadData(response.data || {});
        } catch (error) {
          showSwal(error.message || 'Could not load Find & Replace tool.', 'error');
        } finally {
          state.loading = false;
          refreshButtons();
        }
      }

      async function runPreview(successMessage) {
        const payload = collectPayload();
        state.previewing = true;
        refreshButtons();

        try {
          const response = await request('preview', payload);
          renderPreview(response.data || null);
          if (successMessage) {
            showSwal(successMessage, 'success');
          }
          return response.data || null;
        } catch (error) {
          showSwal(error.message || 'Could not preview matches.', 'error');
          return null;
        } finally {
          state.previewing = false;
          refreshButtons();
        }
      }

      async function applyReplace() {
        const preview = await runPreview();
        if (!preview) {
          return;
        }

        const fileCount = Number(preview.files && preview.files.matched_items ? preview.files.matched_items : 0);
        const dbCount = Number(preview.database && preview.database.matched_items ? preview.database.matched_items : 0);
        const totalOccurrences = Number(preview.files && preview.files.total_occurrences ? preview.files.total_occurrences : 0) + Number(preview.database && preview.database.total_occurrences ? preview.database.total_occurrences : 0);

        if (fileCount < 1 && dbCount < 1) {
          showSwal('No matches were found, so there is nothing to replace.', 'warning', 'No Matches');
          return;
        }

        const confirm = await swalBase({
          title: 'Apply Find & Replace?',
          html: 'Files: <strong>' + escapeHtml(String(fileCount)) + '</strong><br>Database Cells: <strong>' + escapeHtml(String(dbCount)) + '</strong><br>Total Occurrences: <strong>' + escapeHtml(String(totalOccurrences)) + '</strong>',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Apply Replace',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          focusCancel: true
        });

        if (!confirm || !confirm.isConfirmed) {
          return;
        }

        state.applying = true;
        refreshButtons();

        try {
          const response = await request('apply', collectPayload());
          renderPreview(response.data && response.data.preview ? response.data.preview : null);
          showSwal(response.message || 'Find & replace completed successfully.', 'success');
        } catch (error) {
          showSwal(error.message || 'Could not apply replacements.', 'error');
        } finally {
          state.applying = false;
          refreshButtons();
        }
      }

      reloadButton.addEventListener('click', function () {
        loadTool();
      });

      previewButton.addEventListener('click', function () {
        runPreview('Preview completed successfully.');
      });

      applyButton.addEventListener('click', function () {
        applyReplace();
      });

      selectAllTablesButton.addEventListener('click', function () {
        Array.prototype.forEach.call(tableList.querySelectorAll('.vcAfarTableCheckbox'), function (checkbox) {
          if (!checkbox.disabled) {
            checkbox.checked = true;
          }
        });
      });

      clearTablesButton.addEventListener('click', function () {
        Array.prototype.forEach.call(tableList.querySelectorAll('.vcAfarTableCheckbox'), function (checkbox) {
          checkbox.checked = false;
        });
      });

      loadTool();
    })();
  </script>
</body>

</html>
<?php
function vcAfarRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcAfarPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);

        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcAfarDefaults(): array
{
    return array(
        'base_path' => '/',
        'file_extensions' => 'php,html,htm,css,js,json,txt,xml,md',
        'exclude_dirs' => '.git,node_modules,vendor',
        'search_files' => true,
        'search_database' => true,
        'case_sensitive' => false,
        'whole_word' => false,
    );
}

function vcAfarLoadPayload(string $projectRoot): array
{
    return array(
        'defaults' => vcAfarDefaults(),
        'tables' => vcAfarDatabaseTables(),
    );
}

function vcAfarPreviewPayload(string $projectRoot, array $payload): array
{
    $request = vcAfarNormalizeRequest($projectRoot, $payload);

    return vcAfarRunPreview($projectRoot, $request);
}

function vcAfarApplyPayload(string $projectRoot, array $payload): array
{
    $request = vcAfarNormalizeRequest($projectRoot, $payload);
    $preview = vcAfarRunPreview($projectRoot, $request);

    $fileMatches = (int) (($preview['files']['matched_items'] ?? 0));
    $dbMatches = (int) (($preview['database']['matched_items'] ?? 0));
    if ($fileMatches < 1 && $dbMatches < 1) {
        throw new RuntimeException('No matches were found, so nothing can be replaced.', 422);
    }

    if (!empty($request['search_files'])) {
        vcAfarApplyFiles($projectRoot, $request);
    }

    if (!empty($request['search_database'])) {
        vcAfarApplyDatabase($request);
    }

    return array(
        'preview' => vcAfarRunPreview($projectRoot, $request),
    );
}

function vcAfarRunPreview(string $projectRoot, array $request): array
{
    $files = array(
        'scanned_files' => 0,
        'matched_items' => 0,
        'total_occurrences' => 0,
        'skipped_large_files' => 0,
        'items' => array(),
    );
    $database = array(
        'scanned_tables' => 0,
        'matched_items' => 0,
        'total_occurrences' => 0,
        'items' => array(),
    );

    if (!empty($request['search_files'])) {
        $files = vcAfarPreviewFiles($projectRoot, $request);
    }

    if (!empty($request['search_database'])) {
        $database = vcAfarPreviewDatabase($request);
    }

    return array(
        'request' => array(
            'search' => $request['search'],
            'replace' => $request['replace'],
            'search_files' => $request['search_files'],
            'search_database' => $request['search_database'],
            'case_sensitive' => $request['case_sensitive'],
            'whole_word' => $request['whole_word'],
            'base_path' => $request['base_path_relative'],
            'file_extensions' => implode(',', $request['file_extensions']),
            'exclude_dirs' => implode(',', $request['exclude_dirs']),
            'tables' => $request['tables'],
        ),
        'files' => $files,
        'database' => $database,
    );
}

function vcAfarNormalizeRequest(string $projectRoot, array $payload): array
{
    $defaults = vcAfarDefaults();
    $search = (string) ($payload['search'] ?? '');
    if ($search === '') {
        throw new RuntimeException('Find text is required.', 422);
    }

    $searchFiles = vcAfarNormalizeBool($payload['search_files'] ?? $defaults['search_files']);
    $searchDatabase = vcAfarNormalizeBool($payload['search_database'] ?? $defaults['search_database']);

    if (!$searchFiles && !$searchDatabase) {
        throw new RuntimeException('Select at least one scope: files, database, or both.', 422);
    }

    $tablesMeta = vcAfarDatabaseTables();
    $tableMap = array();
    foreach ($tablesMeta as $table) {
        $tableMap[(string) ($table['name'] ?? '')] = $table;
    }

    $selectedTables = array();
    if ($searchDatabase) {
        $selectedTables = vcAfarNormalizeSelectedTables($payload['tables'] ?? array(), $tablesMeta);
        if (count($selectedTables) < 1) {
            throw new RuntimeException('Select at least one database table for database search.', 422);
        }
    }

    return array(
        'search' => $search,
        'replace' => (string) ($payload['replace'] ?? ''),
        'search_files' => $searchFiles,
        'search_database' => $searchDatabase,
        'case_sensitive' => vcAfarNormalizeBool($payload['case_sensitive'] ?? $defaults['case_sensitive']),
        'whole_word' => vcAfarNormalizeBool($payload['whole_word'] ?? $defaults['whole_word']),
        'base_path_absolute' => vcAfarResolveBasePath($projectRoot, (string) ($payload['base_path'] ?? $defaults['base_path'])),
        'base_path_relative' => vcAfarBasePathLabel((string) ($payload['base_path'] ?? $defaults['base_path'])),
        'file_extensions' => vcAfarNormalizeExtensions((string) ($payload['file_extensions'] ?? $defaults['file_extensions'])),
        'exclude_dirs' => vcAfarNormalizeExcludeDirs((string) ($payload['exclude_dirs'] ?? $defaults['exclude_dirs'])),
        'tables' => $selectedTables,
        'table_map' => $tableMap,
        'pattern' => vcAfarPattern((string) $search, vcAfarNormalizeBool($payload['case_sensitive'] ?? $defaults['case_sensitive']), vcAfarNormalizeBool($payload['whole_word'] ?? $defaults['whole_word'])),
    );
}

function vcAfarNormalizeSelectedTables($value, array $tablesMeta): array
{
    $allowed = array();
    foreach ($tablesMeta as $table) {
        if (!is_array($table) || empty($table['can_replace'])) {
            continue;
        }
        $allowed[] = (string) ($table['name'] ?? '');
    }

    $selected = array();
    if (!is_array($value)) {
        return $allowed;
    }

    foreach ($value as $tableName) {
        $tableName = vcAfarIdentifier((string) $tableName);
        if ($tableName !== '' && in_array($tableName, $allowed, true) && !in_array($tableName, $selected, true)) {
            $selected[] = $tableName;
        }
    }

    return $selected;
}

function vcAfarNormalizeExtensions(string $value): array
{
    $parts = preg_split('/[\s,]+/', strtolower($value)) ?: array();
    $extensions = array();

    foreach ($parts as $part) {
        $part = trim($part, " .\t\n\r\0\x0B");
        if ($part === '' || !preg_match('/^[a-z0-9]{1,10}$/', $part)) {
            continue;
        }

        if (!in_array($part, $extensions, true)) {
            $extensions[] = $part;
        }
    }

    if (count($extensions) < 1) {
        throw new RuntimeException('At least one valid file extension is required.', 422);
    }

    return $extensions;
}

function vcAfarNormalizeExcludeDirs(string $value): array
{
    $parts = preg_split('/[\n,]+/', str_replace('\\', '/', $value)) ?: array();
    $directories = array();

    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }

        $part = trim($part, '/');
        if ($part === '') {
            continue;
        }

        if (!preg_match('/^[A-Za-z0-9._\/ -]+$/', $part)) {
            continue;
        }

        $part = preg_replace('~/+~', '/', $part) ?: $part;
        if (!in_array($part, $directories, true)) {
            $directories[] = $part;
        }
    }

    return $directories;
}

function vcAfarResolveBasePath(string $projectRoot, string $value): string
{
    $value = trim(str_replace('\\', '/', $value));
    if ($value === '' || $value === '/') {
        return $projectRoot;
    }

    $relative = trim($value, '/');
    if (!preg_match('/^[A-Za-z0-9._\/ -]+$/', $relative)) {
        throw new RuntimeException('Base path contains unsupported characters.', 422);
    }

    $absolute = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
    if ($absolute === false || !is_dir($absolute)) {
        throw new RuntimeException('Base path could not be found inside the project.', 422);
    }

    $normalizedRoot = str_replace('\\', '/', rtrim($projectRoot, DIRECTORY_SEPARATOR)) . '/';
    $normalizedAbsolute = str_replace('\\', '/', $absolute) . '/';
    if (strpos($normalizedAbsolute, $normalizedRoot) !== 0) {
        throw new RuntimeException('Base path escaped the project root.', 400);
    }

    return $absolute;
}

function vcAfarBasePathLabel(string $value): string
{
    $value = trim(str_replace('\\', '/', $value));

    return ($value === '' || $value === '/') ? '/' : '/' . trim($value, '/');
}

function vcAfarPattern(string $search, bool $caseSensitive, bool $wholeWord): string
{
    $quoted = preg_quote($search, '~');
    if ($wholeWord) {
        $quoted = '(?<![A-Za-z0-9_])' . $quoted . '(?![A-Za-z0-9_])';
    }

    return '~' . $quoted . '~' . ($caseSensitive ? '' : 'i');
}

function vcAfarNormalizeBool($value): bool
{
    if (is_bool($value)) {
        return $value;
    }

    $value = strtolower(trim((string) $value));

    return in_array($value, array('1', 'true', 'yes', 'on'), true);
}

function vcAfarPreviewFiles(string $projectRoot, array $request): array
{
    $result = array(
        'scanned_files' => 0,
        'matched_items' => 0,
        'total_occurrences' => 0,
        'skipped_large_files' => 0,
        'items' => array(),
    );

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($request['base_path_absolute'], FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }

        $absolutePath = $fileInfo->getPathname();
        $relativePath = vcAfarRelativePath($projectRoot, $absolutePath);
        if ($relativePath === '') {
            continue;
        }

        if (vcAfarShouldSkipPath($relativePath, $request['exclude_dirs'])) {
            continue;
        }

        $extension = strtolower((string) $fileInfo->getExtension());
        if (!in_array($extension, $request['file_extensions'], true)) {
            continue;
        }

        $result['scanned_files']++;

        if ((int) $fileInfo->getSize() > VC_AFAR_MAX_SCAN_FILE_SIZE) {
            $result['skipped_large_files']++;
            continue;
        }

        $content = @file_get_contents($absolutePath);
        if (!is_string($content) || $content === '') {
            continue;
        }

        $occurrences = vcAfarMatchCount($request['pattern'], $content);
        if ($occurrences < 1) {
            continue;
        }

        $result['matched_items']++;
        $result['total_occurrences'] += $occurrences;

        if (count($result['items']) >= VC_AFAR_PREVIEW_FILE_LIMIT) {
            continue;
        }

        $result['items'][] = array(
            'path' => $relativePath,
            'occurrences' => $occurrences,
            'size_text' => vcAfarHumanSize((int) $fileInfo->getSize()),
            'snippets' => vcAfarFileSnippets($content, $request['pattern']),
        );
    }

    return $result;
}

function vcAfarApplyFiles(string $projectRoot, array $request): void
{
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($request['base_path_absolute'], FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }

        $absolutePath = $fileInfo->getPathname();
        $relativePath = vcAfarRelativePath($projectRoot, $absolutePath);
        if ($relativePath === '' || vcAfarShouldSkipPath($relativePath, $request['exclude_dirs'])) {
            continue;
        }

        $extension = strtolower((string) $fileInfo->getExtension());
        if (!in_array($extension, $request['file_extensions'], true)) {
            continue;
        }

        if ((int) $fileInfo->getSize() > VC_AFAR_MAX_SCAN_FILE_SIZE) {
            continue;
        }

        $content = @file_get_contents($absolutePath);
        if (!is_string($content) || $content === '') {
            continue;
        }

        $count = 0;
        $replaced = vcAfarReplaceContent($request['pattern'], $request['replace'], $content, $count);
        if ($count < 1 || $replaced === $content) {
            continue;
        }

        if (file_put_contents($absolutePath, $replaced, LOCK_EX) === false) {
            throw new RuntimeException('File replacement failed for "' . $relativePath . '".', 500);
        }
    }
}

function vcAfarPreviewDatabase(array $request): array
{
    $result = array(
        'scanned_tables' => 0,
        'matched_items' => 0,
        'total_occurrences' => 0,
        'items' => array(),
    );

    foreach ($request['tables'] as $tableName) {
        $tableMeta = $request['table_map'][$tableName] ?? null;
        if (!is_array($tableMeta)) {
            continue;
        }

        $textColumns = isset($tableMeta['text_columns']) && is_array($tableMeta['text_columns']) ? $tableMeta['text_columns'] : array();
        $primaryKeys = isset($tableMeta['primary_keys']) && is_array($tableMeta['primary_keys']) ? $tableMeta['primary_keys'] : array();
        if (count($textColumns) < 1) {
            continue;
        }

        $result['scanned_tables']++;

        $columns = array_unique(array_merge($primaryKeys, $textColumns));
        $query = 'SELECT ' . vcAfarSelectColumns($columns) . ' FROM ' . vcAfarQuotedIdentifier($tableName);
        $statement = vc_db()->query($query);
        if (!$statement) {
            continue;
        }

        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            if (!is_array($row)) {
                continue;
            }

            $rowLabel = vcAfarRowLabel($row, $primaryKeys);
            foreach ($textColumns as $column) {
                $value = $row[$column] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }

                $stringValue = (string) $value;
                $occurrences = vcAfarMatchCount($request['pattern'], $stringValue);
                if ($occurrences < 1) {
                    continue;
                }

                $result['matched_items']++;
                $result['total_occurrences'] += $occurrences;

                if (count($result['items']) >= VC_AFAR_PREVIEW_DB_LIMIT) {
                    continue;
                }

                $result['items'][] = array(
                    'table' => $tableName,
                    'column' => $column,
                    'row_label' => $rowLabel,
                    'occurrences' => $occurrences,
                    'snippet' => vcAfarValueSnippet($stringValue, $request['pattern']),
                );
            }
        }
    }

    return $result;
}

function vcAfarApplyDatabase(array $request): void
{
    $pdo = vc_db();
    $pdo->beginTransaction();

    try {
        foreach ($request['tables'] as $tableName) {
            $tableMeta = $request['table_map'][$tableName] ?? null;
            if (!is_array($tableMeta) || empty($tableMeta['can_replace'])) {
                continue;
            }

            $textColumns = isset($tableMeta['text_columns']) && is_array($tableMeta['text_columns']) ? $tableMeta['text_columns'] : array();
            $primaryKeys = isset($tableMeta['primary_keys']) && is_array($tableMeta['primary_keys']) ? $tableMeta['primary_keys'] : array();
            if (count($textColumns) < 1 || count($primaryKeys) < 1) {
                continue;
            }

            $columns = array_unique(array_merge($primaryKeys, $textColumns));
            $query = 'SELECT ' . vcAfarSelectColumns($columns) . ' FROM ' . vcAfarQuotedIdentifier($tableName);
            $statement = $pdo->query($query);
            if (!$statement) {
                continue;
            }

            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                if (!is_array($row)) {
                    continue;
                }

                $changes = array();
                foreach ($textColumns as $column) {
                    $value = $row[$column] ?? null;
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $count = 0;
                    $replaced = vcAfarReplaceContent($request['pattern'], $request['replace'], (string) $value, $count);
                    if ($count > 0 && $replaced !== (string) $value) {
                        $changes[$column] = $replaced;
                    }
                }

                if (count($changes) < 1) {
                    continue;
                }

                vcAfarUpdateRow($pdo, $tableName, $primaryKeys, $row, $changes);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function vcAfarUpdateRow(PDO $pdo, string $tableName, array $primaryKeys, array $row, array $changes): void
{
    if (count($primaryKeys) < 1) {
        throw new RuntimeException('Database replace requires primary keys for every selected table.', 422);
    }

    $setParts = array();
    $whereParts = array();
    $params = array();

    foreach ($changes as $column => $value) {
        $paramKey = ':set_' . $column;
        $setParts[] = vcAfarQuotedIdentifier($column) . ' = ' . $paramKey;
        $params[$paramKey] = $value;
    }

    foreach ($primaryKeys as $column) {
        $paramKey = ':where_' . $column;
        $whereParts[] = vcAfarQuotedIdentifier($column) . ' = ' . $paramKey;
        $params[$paramKey] = $row[$column] ?? null;
    }

    $query = 'UPDATE ' . vcAfarQuotedIdentifier($tableName)
        . ' SET ' . implode(', ', $setParts)
        . ' WHERE ' . implode(' AND ', $whereParts);

    $statement = $pdo->prepare($query);
    $statement->execute($params);
}

function vcAfarDatabaseTables(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $statement = vc_db()->query('SHOW TABLES');
    $rows = $statement ? $statement->fetchAll(PDO::FETCH_NUM) : array();
    $tables = array();

    foreach ($rows as $row) {
        $tableName = isset($row[0]) ? vcAfarIdentifier((string) $row[0]) : '';
        if ($tableName === '') {
            continue;
        }

        $textColumns = vcAfarTableTextColumns($tableName);
        if (count($textColumns) < 1) {
            continue;
        }

        $primaryKeys = vcAfarTablePrimaryKeys($tableName);
        $tables[] = array(
            'name' => $tableName,
            'text_columns' => $textColumns,
            'text_column_count' => count($textColumns),
            'primary_keys' => $primaryKeys,
            'can_replace' => count($primaryKeys) > 0,
        );
    }

    usort(
        $tables,
        static function (array $left, array $right): int {
            return strcmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? ''));
        }
    );

    $cache = $tables;

    return $cache;
}

function vcAfarTableTextColumns(string $tableName): array
{
    $query = 'SHOW FULL COLUMNS FROM ' . vcAfarQuotedIdentifier($tableName);
    $statement = vc_db()->query($query);
    $rows = $statement ? $statement->fetchAll(PDO::FETCH_ASSOC) : array();
    $columns = array();

    foreach ($rows as $row) {
        $field = vcAfarIdentifier((string) ($row['Field'] ?? ''));
        $type = strtolower((string) ($row['Type'] ?? ''));
        if ($field === '' || $type === '') {
            continue;
        }

        if (preg_match('/^(varchar|char|tinytext|text|mediumtext|longtext|json)/', $type)) {
            $columns[] = $field;
        }
    }

    return $columns;
}

function vcAfarTablePrimaryKeys(string $tableName): array
{
    $query = 'SHOW KEYS FROM ' . vcAfarQuotedIdentifier($tableName) . " WHERE Key_name = 'PRIMARY'";
    $statement = vc_db()->query($query);
    $rows = $statement ? $statement->fetchAll(PDO::FETCH_ASSOC) : array();
    $columns = array();

    foreach ($rows as $row) {
        $column = vcAfarIdentifier((string) ($row['Column_name'] ?? ''));
        if ($column !== '') {
            $columns[] = $column;
        }
    }

    return $columns;
}

function vcAfarIdentifier(string $value): string
{
    $value = trim($value);

    return preg_match('/^[A-Za-z0-9_]+$/', $value) ? $value : '';
}

function vcAfarQuotedIdentifier(string $value): string
{
    $identifier = vcAfarIdentifier($value);
    if ($identifier === '') {
        throw new RuntimeException('Unsafe database identifier encountered.', 400);
    }

    return '`' . $identifier . '`';
}

function vcAfarSelectColumns(array $columns): string
{
    $parts = array();

    foreach ($columns as $column) {
        $parts[] = vcAfarQuotedIdentifier((string) $column);
    }

    return implode(', ', $parts);
}

function vcAfarRelativePath(string $projectRoot, string $absolutePath): string
{
    $normalizedRoot = rtrim(str_replace('\\', '/', $projectRoot), '/') . '/';
    $normalizedPath = str_replace('\\', '/', $absolutePath);
    if (strpos($normalizedPath, $normalizedRoot) !== 0) {
        return '';
    }

    return substr($normalizedPath, strlen($normalizedRoot));
}

function vcAfarShouldSkipPath(string $relativePath, array $excludeDirs): bool
{
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');

    foreach ($excludeDirs as $exclude) {
        $exclude = trim(str_replace('\\', '/', (string) $exclude), '/');
        if ($exclude === '') {
            continue;
        }

        if ($relativePath === $exclude || strpos($relativePath, $exclude . '/') === 0) {
            return true;
        }
    }

    return false;
}

function vcAfarMatchCount(string $pattern, string $value): int
{
    $count = preg_match_all($pattern, $value, $matches);

    return $count === false ? 0 : (int) $count;
}

function vcAfarReplaceContent(string $pattern, string $replacement, string $value, int &$count): string
{
    $count = 0;
    $replaced = preg_replace_callback(
        $pattern,
        static function () use ($replacement): string {
            return $replacement;
        },
        $value,
        -1,
        $count
    );

    if ($replaced === null) {
        throw new RuntimeException('Replacement operation failed due to an invalid pattern.', 500);
    }

    return $replaced;
}

function vcAfarFileSnippets(string $content, string $pattern): array
{
    $lines = explode("\n", str_replace(array("\r\n", "\r"), "\n", $content));
    $snippets = array();

    foreach ($lines as $index => $line) {
        if (preg_match($pattern, $line) !== 1) {
            continue;
        }

        $text = trim($line);
        if ($text === '') {
            $text = '[blank line]';
        }

        $snippets[] = array(
            'line' => $index + 1,
            'text' => vcAfarExcerpt($text, 220),
        );

        if (count($snippets) >= VC_AFAR_MAX_SNIPPETS_PER_FILE) {
            break;
        }
    }

    return $snippets;
}

function vcAfarValueSnippet(string $value, string $pattern): string
{
    if (preg_match($pattern, $value, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        return vcAfarExcerpt(trim($value), 220);
    }

    $matchText = (string) ($matches[0][0] ?? '');
    $matchOffset = (int) ($matches[0][1] ?? 0);
    $start = max(0, $matchOffset - 70);
    $length = strlen($matchText) + 140;
    $excerpt = substr($value, $start, $length);

    return vcAfarExcerpt(trim(preg_replace('/\s+/u', ' ', $excerpt) ?? $excerpt), 220);
}

function vcAfarRowLabel(array $row, array $primaryKeys): string
{
    $parts = array();

    foreach ($primaryKeys as $column) {
        $value = $row[$column] ?? '';
        $parts[] = $column . '=' . (is_scalar($value) || $value === null ? (string) $value : '[complex]');
    }

    return count($parts) > 0 ? implode(', ', $parts) : 'No primary key';
}

function vcAfarExcerpt(string $value, int $length): string
{
    $value = trim($value);
    if ($value === '' || strlen($value) <= $length) {
        return $value;
    }

    return rtrim(substr($value, 0, $length - 3)) . '...';
}

function vcAfarHumanSize(int $bytes): string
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
