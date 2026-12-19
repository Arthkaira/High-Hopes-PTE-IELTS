<?php
declare(strict_types=1);

const VC_ASNIP_FILE_MAX_SIZE = 262144;

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAsnipAdminRoot = realpath(dirname(__DIR__, 2));
$vcAsnipProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcAsnipAdminRoot === false || $vcAsnipProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAsnipSessionBootstrap = $vcAsnipProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAsnipSessionBootstrap)) {
    require_once $vcAsnipSessionBootstrap;
}

require_once $vcAsnipProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

vcAsnipEnsureSnippetDirectory($vcAsnipProjectRoot);
vcAsnipEnsureKnownSnippetFiles($vcAsnipProjectRoot);

$vcAsnipAction = trim((string) ($_GET['action'] ?? ''));

if ($vcAsnipAction !== '') {
    try {
        switch ($vcAsnipAction) {
            case 'list':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAsnipListPayload($vcAsnipProjectRoot),
                    )
                );
                break;

            case 'load':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAsnipLoadPayload($vcAsnipProjectRoot, (string) ($_GET['key'] ?? '')),
                    )
                );
                break;

            case 'save':
                vcAsnipRequirePost();
                $vcAsnipPayload = vcAsnipPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'Snippet updated successfully.',
                        'data' => vcAsnipSavePayload($vcAsnipProjectRoot, $vcAsnipPayload),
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
    .vcSnipPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(13, 202, 240, 0.14) 0, rgba(13, 202, 240, 0) 28%),
        radial-gradient(circle at bottom right, rgba(25, 135, 84, 0.08) 0, rgba(25, 135, 84, 0) 24%),
        linear-gradient(180deg, #f5f8fd 0%, #ebf2fb 100%);
    }

    .vcSnipShell {
      display: grid;
      gap: 18px;
    }

    .vcSnipTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .vcSnipTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.12;
      margin-top: 10px;
    }

    .vcSnipCopy {
      margin: 6px 0 0;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
      max-width: 82ch;
    }

    .vcSnipPanel {
      padding: 18px;
      border: 1px solid #dde6f0;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.97);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
      display: grid;
      gap: 16px;
    }

    .vcSnipPanelHead {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcSnipPanelTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.2;
    }

    .vcSnipTools {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcSnipPanelCopy {
      margin: 6px 0 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.6;
    }

    .vcSnipSearchWrap {
      display: grid;
      gap: 10px;
      justify-items: end;
    }

    .vcSnipSearch {
      width: min(100%, 330px);
      height: 42px;
      border-radius: 14px;
      border: 1px solid #d6dfeb;
      background: #f8fbff;
      padding: 0 14px;
      color: #0f172a;
      font-size: 13px;
      outline: none;
      transition: 0.18s ease;
    }

    .vcSnipSearch:focus,
    .vcSnipField:focus {
      border-color: #1367d1;
      box-shadow: 0 0 0 4px rgba(19, 103, 209, 0.08);
    }

    .vcSnipListMeta {
      color: #64748b;
      font-size: 12px;
    }

    .vcSnipCardGrid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
    }

    .vcSnipCardGrid--body {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .vcSnipCard {
      border: 1px solid #d8e3ee;
      border-radius: 18px;
      background: #ffffff;
      padding: 16px 18px;
      display: grid;
      grid-template-columns: 56px minmax(0, 1fr) auto;
      align-items: center;
      gap: 14px;
      min-height: 102px;
      box-shadow: 0 12px 26px rgba(15, 23, 42, 0.04);
      transition: 0.18s ease;
      cursor: pointer;
    }

    .vcSnipCard:hover {
      transform: translateY(-1px);
      border-color: rgba(13, 110, 253, 0.28);
      box-shadow: 0 16px 32px rgba(15, 23, 42, 0.08);
    }

    .vcSnipCard.is-active {
      border-color: rgba(13, 110, 253, 0.42);
      box-shadow: 0 18px 34px rgba(13, 110, 253, 0.12);
    }

    .vcSnipCardBrand {
      width: 56px;
      height: 56px;
      border-radius: 16px;
      background: #f8fbff;
      border: 1px solid #e4edf6;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .vcSnipCardLogo {
      width: 30px;
      height: 30px;
      display: block;
    }

    .vcSnipBtnIcon {
      width: 18px;
      height: 18px;
      display: block;
      flex-shrink: 0;
      stroke: currentColor;
      fill: none;
      stroke-width: 2.2;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .vcSnipCardContent {
      min-width: 0;
      display: grid;
      gap: 4px;
    }

    .vcSnipCardTitle {
      margin: 0;
      color: #0f172a;
      font-size: 16px;
      font-weight: 700;
      line-height: 1.3;
      white-space: normal;
      overflow: visible;
      text-overflow: clip;
    }

    .vcSnipCardMeta {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.5;
      white-space: normal;
    }

    .vcSnipCardMeta strong {
      color: #0f172a;
      font-weight: 600;
    }

    .vcSnipBadgeRow {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .vcSnipBadge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 24px;
      padding: 0 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcSnipBadge.is-success {
      background: rgba(25, 135, 84, 0.12);
      color: #157347;
    }

    .vcSnipBadge.is-warning {
      background: rgba(255, 193, 7, 0.18);
      color: #946200;
    }

    .vcSnipBadge.is-danger {
      background: rgba(220, 53, 69, 0.12);
      color: #b42318;
    }

    .vcSnipCardEdit {
      width: 42px;
      min-width: 42px;
      height: 42px;
      padding: 0;
      border-radius: 12px;
      box-shadow: none;
    }

    .vcSnipCardEdit .vcSnipBtnIcon {
      width: 17px;
      height: 17px;
    }

    .vcSnipBtn {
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
      outline: none;
      box-shadow: 0 10px 24px rgba(8, 63, 136, 0.08);
      text-decoration: none;
    }

    .vcSnipBtn:hover {
      border-color: rgba(8, 63, 136, 0.2);
      box-shadow: 0 12px 26px rgba(8, 63, 136, 0.12);
    }

    .vcSnipBtn.btn-primary,
    .vcSnipBtn.btn-success,
    .vcSnipBtn.btn-danger,
    .vcSnipBtn.btn-info,
    .vcSnipBtn.btn-warning {
      border-color: transparent;
    }

    .vcSnipBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcSnipBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcSnipBtn.btn-danger {
      background: #dc3545;
      color: #ffffff;
    }

    .vcSnipBtn.btn-info {
      background: #0dcaf0;
      color: #052c65;
    }

    .vcSnipBtn.btn-warning {
      background: #ffc107;
      color: #0f172a;
    }

    .vcSnipBtn.btn-primary:hover {
      background: #0b5ed7;
      color: #ffffff;
    }

    .vcSnipBtn.btn-success:hover {
      background: #157347;
      color: #ffffff;
    }

    .vcSnipBtn.btn-danger:hover {
      background: #bb2d3b;
      color: #ffffff;
    }

    .vcSnipBtn.btn-info:hover {
      background: #31d2f2;
      color: #052c65;
    }

    .vcSnipBtn.btn-warning:hover {
      background: #ffca2c;
      color: #0f172a;
    }

    .vcSnipBtn[disabled] {
      opacity: 0.58;
      cursor: not-allowed;
      box-shadow: none;
    }

    .vcSnipNotice {
      display: none;
      padding: 14px 16px;
      border-radius: 16px;
      font-size: 13px;
      font-weight: 600;
      line-height: 1.55;
    }

    .vcSnipNotice.is-visible {
      display: block;
    }

    .vcSnipNotice.is-info {
      background: rgba(14, 165, 233, 0.1);
      color: #075985;
      border: 1px solid rgba(14, 165, 233, 0.16);
    }

    .vcSnipNotice.is-success {
      background: rgba(34, 197, 94, 0.1);
      color: #166534;
      border: 1px solid rgba(34, 197, 94, 0.16);
    }

    .vcSnipNotice.is-warning {
      background: rgba(245, 158, 11, 0.12);
      color: #92400e;
      border: 1px solid rgba(245, 158, 11, 0.16);
    }

    .vcSnipNotice.is-danger {
      background: rgba(239, 68, 68, 0.1);
      color: #991b1b;
      border: 1px solid rgba(239, 68, 68, 0.16);
    }

    .vcSnipModalNotice {
      margin: 0;
    }

    .vcSnipEmpty {
      border: 1px dashed #d8e0eb;
      border-radius: 18px;
      padding: 28px;
      background: #fbfdff;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
      text-align: center;
    }

    .vcSnipEmpty strong {
      display: block;
      color: #0f172a;
      font-size: 15px;
      margin-bottom: 6px;
    }

    .vcSnipModal {
      position: fixed;
      inset: 0;
      padding: 28px;
      background: rgba(15, 23, 42, 0.56);
      backdrop-filter: blur(8px);
      z-index: 1040;
      display: none;
      align-items: center;
      justify-content: center;
    }

    .vcSnipModal.is-open {
      display: flex;
    }

    .vcSnipModalDialog {
      width: min(980px, 100%);
      max-height: calc(100vh - 56px);
      border-radius: 28px;
      background: #ffffff;
      border: 1px solid rgba(219, 228, 239, 0.9);
      box-shadow: 0 36px 90px rgba(15, 23, 42, 0.18);
      display: grid;
      grid-template-rows: auto minmax(0, 1fr) auto;
      overflow: hidden;
    }

    .vcSnipModalDialog.is-wide {
      width: min(1180px, 100%);
    }

    .vcSnipModalHead,
    .vcSnipModalFoot {
      padding: 22px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      background: linear-gradient(180deg, rgba(248, 251, 255, 0.98) 0%, rgba(255, 255, 255, 0.98) 100%);
    }

    .vcSnipModalHead {
      border-bottom: 1px solid #e7eef7;
    }

    .vcSnipModalFoot {
      border-top: 1px solid #e7eef7;
    }

    .vcSnipModalBody {
      padding: 24px;
      overflow: auto;
      display: grid;
      gap: 18px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
    }

    .vcSnipModalEyebrow {
      margin: 0 0 6px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
    }

    .vcSnipModalTitle {
      margin: 0;
      color: #0f172a;
      font-size: 26px;
      font-weight: 700;
      line-height: 1.18;
    }

    .vcSnipCloseBtn {
      width: 44px;
      height: 44px;
      border-radius: 14px;
      border: 1px solid #d6dfeb;
      background: #ffffff;
      color: #0f172a;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      line-height: 1;
      transition: 0.18s ease;
    }

    .vcSnipCloseBtn:hover {
      color: #dc2626;
      border-color: rgba(220, 38, 38, 0.22);
      box-shadow: 0 14px 28px rgba(220, 38, 38, 0.08);
    }

    .vcSnipPillRow {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcSnipPill {
      display: inline-flex;
      align-items: center;
      min-height: 28px;
      padding: 0 10px;
      border-radius: 999px;
      background: #f1f5f9;
      color: #334155;
      font-size: 12px;
      font-weight: 600;
    }

    .vcSnipSummaryGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }

    .vcSnipSummaryItem {
      border: 1px solid #e2e8f0;
      border-radius: 18px;
      background: #ffffff;
      padding: 16px;
      display: grid;
      gap: 8px;
    }

    .vcSnipSummaryLabel {
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcSnipSummaryValue {
      color: #0f172a;
      font-size: 14px;
      line-height: 1.7;
      white-space: pre-wrap;
      word-break: break-word;
    }

    .vcSnipModalCode,
    .vcSnipCodeInput {
      width: 100%;
      min-height: 420px;
      border-radius: 18px;
      border: 1px solid #0f172a;
      background: #0f172a;
      color: #dbeafe;
      padding: 18px;
      font: 13px/1.75 Consolas, Monaco, monospace;
      white-space: pre-wrap;
      word-break: break-word;
      overflow: auto;
      margin: 0;
    }

    .vcSnipCodeInput {
      resize: vertical;
      outline: none;
    }

    .vcSnipModalLayout {
      display: grid;
      grid-template-columns: minmax(0, 1.45fr) minmax(300px, 0.85fr);
      gap: 18px;
      align-items: start;
    }

    .vcSnipForm {
      display: grid;
      gap: 14px;
    }

    .vcSnipFieldGroup {
      display: grid;
      gap: 8px;
    }

    .vcSnipLabel {
      color: #0f172a;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcSnipHint {
      margin: 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.55;
    }

    .vcSnipAside {
      display: grid;
      gap: 16px;
    }

    .vcSnipMiniCard {
      border: 1px solid #e2e8f0;
      border-radius: 18px;
      background: linear-gradient(180deg, #ffffff 0%, #fafcff 100%);
      padding: 16px;
      display: grid;
      gap: 12px;
    }

    .vcSnipMiniTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 700;
      line-height: 1.3;
    }

    .vcSnipMiniText {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.65;
    }

    .vcSnipTips {
      display: grid;
      gap: 12px;
    }

    .vcSnipTipRow {
      display: grid;
      gap: 8px;
      padding: 12px 14px;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
    }

    .vcSnipTipTop {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcSnipTipLabel {
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
    }

    .vcSnipTipMeta {
      color: #64748b;
      font-size: 12px;
      line-height: 1.55;
      word-break: break-word;
    }

    .vcSnipTipStatus {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 24px;
      padding: 0 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcSnipTipStatus.is-good {
      background: rgba(34, 197, 94, 0.12);
      color: #15803d;
    }

    .vcSnipTipStatus.is-warn {
      background: rgba(245, 158, 11, 0.14);
      color: #b45309;
    }

    .vcSnipTipStatus.is-danger {
      background: rgba(239, 68, 68, 0.12);
      color: #b91c1c;
    }

    body.vcSnipModalLock {
      overflow: hidden;
    }

    @media (max-width: 1199px) {
      .vcSnipCardGrid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .vcSnipModalLayout,
      .vcSnipSummaryGrid {
        grid-template-columns: minmax(0, 1fr);
      }
    }

    @media (max-width: 767px) {
      .vcSnipCardGrid {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcSnipCard {
        grid-template-columns: 52px minmax(0, 1fr);
      }

      .vcSnipCardEdit {
        grid-column: 1 / -1;
        width: 100%;
      }

      .vcSnipSearchWrap {
        width: 100%;
        justify-items: stretch;
      }

      .vcSnipSearch {
        width: 100%;
      }

      .vcSnipModal {
        padding: 16px;
      }
    }
  </style>
</head>

<body class="vcSnipPage">
  <div class="container-scroller">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcSnipShell">
            <div class="vcSnipTop">
              <h1 class="vcSnipTitle">Code Snippets</h1>
            </div>

            <div class="vcSnipNotice" id="vcSnipNotice"></div>

            <section class="vcSnipPanel">
              <div class="vcSnipPanelHead">
                <h2 class="vcSnipPanelTitle">Head Snippets</h2>
                <div class="vcSnipSearchWrap">
                  <input type="search" class="vcSnipSearch" id="vcSnipSearch" placeholder="Search snippet">
                  <div class="vcSnipListMeta">
                    <span id="vcSnipResultCount">0 snippets</span>
                  </div>
                </div>
              </div>

              <div class="vcSnipCardGrid" id="vcSnipCardGrid">
                <div class="vcSnipEmpty">
                  <strong>Loading snippets</strong>
                  Reading all head snippet files from <code>vc-includes/snip/gle</code>.
                </div>
              </div>
            </section>

            <section class="vcSnipPanel">
              <div class="vcSnipPanelHead">
                <div>
                  <h2 class="vcSnipPanelTitle">Body Snippets</h2>
                  <p class="vcSnipPanelCopy">Manage the snippets injected right after the opening body tag and near the end of the body output.</p>
                </div>
              </div>

              <div class="vcSnipCardGrid vcSnipCardGrid--body" id="vcSnipBodyCardGrid">
                <div class="vcSnipEmpty">
                  <strong>Loading body snippets</strong>
                  Reading <code>vc-includes/snip/g-body.php</code> and <code>vc-includes/seo/f-ext.php</code>.
                </div>
              </div>
            </section>

            <div class="vcSnipModal" id="vcSnipEditModal" aria-hidden="true">
              <div class="vcSnipModalDialog is-wide">
                <div class="vcSnipModalHead">
                  <div>
                    <p class="vcSnipModalEyebrow">Edit Snippet</p>
                    <h3 class="vcSnipModalTitle" id="vcSnipEditTitle">Edit Head Snippet</h3>
                  </div>
                  <button type="button" class="vcSnipCloseBtn" data-modal-close="edit" aria-label="Close edit modal">&times;</button>
                </div>

                <div class="vcSnipModalBody">
                  <div class="vcSnipNotice vcSnipModalNotice" id="vcSnipEditNotice"></div>
                  <div class="vcSnipModalLayout">
                    <form class="vcSnipForm" id="vcSnipForm" novalidate>
                      <div class="vcSnipFieldGroup">
                        <label class="vcSnipLabel" for="vcSnipCodeInput">Snippet Code</label>
                        <textarea class="vcSnipCodeInput" id="vcSnipCodeInput" rows="18" spellcheck="false" disabled></textarea>
                        <p class="vcSnipHint" id="vcSnipCodeHint">Paste the provider's head code exactly as supplied. Leave the file blank if you want to disable that provider. PHP tags are not allowed.</p>
                      </div>
                    </form>

                    <aside class="vcSnipAside">
                      <div class="vcSnipMiniCard">
                        <h4 class="vcSnipMiniTitle">Live Checks</h4>
                        <div id="vcSnipWarnings">
                          <p class="vcSnipMiniText">Provider-specific checks will appear here after a snippet is loaded.</p>
                        </div>
                      </div>

                      <div class="vcSnipMiniCard">
                        <h4 class="vcSnipMiniTitle">Snippet Tips</h4>
                        <p class="vcSnipMiniText">Use the official script from each provider and replace every placeholder ID before publishing.</p>
                        <div class="vcSnipTips" id="vcSnipTips">
                          <div class="vcSnipTipRow">
                            <div class="vcSnipTipTop">
                              <span class="vcSnipTipLabel">Snippet status</span>
                              <span class="vcSnipTipStatus is-warn">Waiting</span>
                            </div>
                            <p class="vcSnipTipMeta">Load a snippet to review script count, placeholder markers, and head-code guidance.</p>
                          </div>
                        </div>
                      </div>
                    </aside>
                  </div>
                </div>

                <div class="vcSnipModalFoot">
                  <button type="button" class="vcSnipBtn btn btn-danger" id="vcSnipResetBtn" disabled>
                    <svg viewBox="0 0 24 24" class="vcSnipBtnIcon" aria-hidden="true">
                      <path d="M3 7v6h6"></path>
                      <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                    </svg>
                    Reset
                  </button>
                  <button type="button" class="vcSnipBtn btn btn-success" id="vcSnipSaveBtn" disabled>
                    <svg viewBox="0 0 24 24" class="vcSnipBtnIcon" aria-hidden="true">
                      <path d="M15.2 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7.8L15.2 3Z"></path>
                      <path d="M17 21v-8H7v8"></path>
                      <path d="M7 3v5h8"></path>
                    </svg>
                    Save Update
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <?php require_once '../../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <?php require_once '../../../vc-includes/vc-fLnk.php'; ?>
  <script>
    (function () {
      const notice = document.getElementById('vcSnipNotice');
      const cardGrid = document.getElementById('vcSnipCardGrid');
      const bodyCardGrid = document.getElementById('vcSnipBodyCardGrid');
      const searchInput = document.getElementById('vcSnipSearch');
      const resultCount = document.getElementById('vcSnipResultCount');
      const codeInput = document.getElementById('vcSnipCodeInput');
      const codeHint = document.getElementById('vcSnipCodeHint');
      const warnings = document.getElementById('vcSnipWarnings');
      const tipsPanel = document.getElementById('vcSnipTips');
      const editNotice = document.getElementById('vcSnipEditNotice');
      const saveButton = document.getElementById('vcSnipSaveBtn');
      const resetButton = document.getElementById('vcSnipResetBtn');
      const editModal = document.getElementById('vcSnipEditModal');
      const modals = {
        edit: editModal
      };
      const editTitle = document.getElementById('vcSnipEditTitle');

      const state = {
        snippets: [],
        activeKey: '',
        activeSnippet: null,
        rawCode: '',
        snapshot: '',
        editDirty: false,
        search: '',
        loadingList: false,
        loadingSnippet: false,
        saving: false,
        openModal: ''
      };

      function normalizeRawCode(value) {
        return String(value || '').replace(/\r\n?/g, '\n');
      }

      function setNotice(message, tone) {
        notice.textContent = String(message || '').trim();
        notice.className = 'vcSnipNotice';

        if (!notice.textContent) {
          return;
        }

        notice.classList.add('is-visible');
        notice.classList.add(tone || 'is-info');
      }

      function clearNotice() {
        notice.className = 'vcSnipNotice';
        notice.textContent = '';
      }

      function setInlineNotice(element, message, tone) {
        if (!element) {
          return;
        }

        element.textContent = String(message || '').trim();
        element.className = 'vcSnipNotice vcSnipModalNotice';

        if (!element.textContent) {
          return;
        }

        element.classList.add('is-visible');
        element.classList.add(tone || 'is-info');
      }

      function clearInlineNotice(element) {
        if (!element) {
          return;
        }

        element.className = 'vcSnipNotice vcSnipModalNotice';
        element.textContent = '';
      }

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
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

      function hasUnsavedChanges() {
        return state.editDirty;
      }

      function updateBodyLock() {
        const isAnyOpen = Object.keys(modals).some(function (name) {
          return modals[name].classList.contains('is-open');
        });

        document.body.classList.toggle('vcSnipModalLock', isAnyOpen);
      }

      function openModal(name) {
        Object.keys(modals).forEach(function (modalName) {
          const modal = modals[modalName];
          const shouldOpen = modalName === name;
          modal.classList.toggle('is-open', shouldOpen);
          modal.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');
        });

        state.openModal = name || '';
        updateBodyLock();
      }

      function closeModal(name) {
        const modal = modals[name];
        if (!modal) {
          return;
        }

        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');

        if (state.openModal === name) {
          state.openModal = '';
        }

        updateBodyLock();
      }

      function setEditEnabled(enabled) {
        codeInput.disabled = !enabled;
        saveButton.disabled = !enabled || !state.editDirty || state.saving || state.loadingSnippet;
        resetButton.disabled = !enabled || !state.editDirty || state.loadingSnippet;
      }

      function fillCodeInput(code) {
        codeInput.value = String(code || '');
      }

      function getCodeValue() {
        return normalizeRawCode(codeInput.value);
      }

      function parseSnippet(content) {
        const raw = normalizeRawCode(content || '');
        const trimmed = raw.trim();
        const scriptCount = (raw.match(/<script\b/gi) || []).length;
        const metaCount = (raw.match(/<meta\b/gi) || []).length;
        const noscriptCount = (raw.match(/<noscript\b/gi) || []).length;
        const placeholderMatches = raw.match(/G-\w*X+\w*|GTM-\w*X+\w*|AW-\w*X+\w*|UA-\w*X+\w*|your[-_\s]?id|your[-_\s]?domain|replace[-_\s]?this|example\.com|test[-_\s]?id|placeholder/gi) || [];
        const lineCount = trimmed === '' ? 0 : trimmed.split('\n').length;

        return {
          raw: raw,
          isEmpty: trimmed === '',
          scriptCount: scriptCount,
          metaCount: metaCount,
          noscriptCount: noscriptCount,
          placeholderCount: placeholderMatches.length,
          lineCount: lineCount,
          characterCount: trimmed.length,
          hasPhpTag: raw.indexOf('<?') !== -1
        };
      }

      function getSnippetSection(snippet) {
        return snippet && snippet.section === 'body' ? 'body' : 'head';
      }

      function getSnippetCodeHint(snippet) {
        if (!snippet) {
          return 'Paste the snippet code exactly as supplied. Leave the file blank if you want to disable that placement. PHP tags are not allowed.';
        }

        if (snippet.file === 'g-body.php') {
          return 'Paste the code that should run immediately after the opening <body> tag. Keep it as raw HTML / JS only. PHP tags are not allowed.';
        }

        if (snippet.file === 'f-ext.php') {
          return 'Paste the code that should load near the bottom of the body output. Keep it as raw HTML / JS only. PHP tags are not allowed.';
        }

        return 'Paste the provider\'s head code exactly as supplied. Leave the file blank if you want to disable that provider. PHP tags are not allowed.';
      }

      function renderSnippetIcon(key) {
        const icon = function (content) {
          return '<svg viewBox="0 0 48 48" class="vcSnipCardLogo" aria-hidden="true">' + content + '</svg>';
        };

        const icons = {
          'g-ad': icon('<circle cx="34" cy="10" r="6" fill="#34a853"></circle><path d="M15 39c-3.7 0-6.7-3-6.7-6.7 0-1.2.3-2.4 1-3.5L24.7 2.2A6.7 6.7 0 0 1 36.3 9l-15.5 26.6A6.7 6.7 0 0 1 15 39Z" fill="#4285f4"></path><path d="M21.6 35.8 27 26.5l7.7 13.3a6.7 6.7 0 1 1-11.6 6.7l-3.9-6.7a2.8 2.8 0 0 1 2.4-4Z" fill="#fbbc04"></path>'),
          'g-aly': icon('<rect x="7" y="22" width="9" height="18" rx="4.5" fill="#f9ab00"></rect><rect x="20" y="10" width="9" height="30" rx="4.5" fill="#f29900"></rect><circle cx="37" cy="35" r="6" fill="#e37400"></circle>'),
          'g-bwm': icon('<path d="M14 6v27.5l10.9 7.1L36 34V22.2l-9.4-3.3v8.4l-4.9 2.5V6Z" fill="#008373"></path><circle cx="35.5" cy="14.5" r="5.5" fill="#2563eb"></circle><path d="m32.7 14.8 1.8 1.9 3.8-4" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"></path>'),
          'g-clr': icon('<rect x="6" y="6" width="36" height="36" rx="10" fill="#635bff"></rect><path d="M30.5 16c-4.9 0-9 4-9 9s4.1 9 9 9" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round"></path><circle cx="30.5" cy="16" r="2.4" fill="#fff"></circle>'),
          'g-hjr': icon('<path d="M27 4c1 8-6 9-6 16 0 4 3 7 7 7 5 0 9-4 9-10 0-6-4-10-10-13Z" fill="#ff6a3d"></path><path d="M20 20c-7 4-10 10-10 15 0 5 4 9 9 9 9 0 15-7 15-16 0-1-.1-2-.3-3-2.1 4.5-6 7-10.7 7-7.3 0-11.7-6.1-3-12Z" fill="#ff3d00"></path>'),
          'g-hsp': icon('<circle cx="24" cy="24" r="7" fill="#ff7a59"></circle><circle cx="24" cy="9" r="4" fill="#ff7a59"></circle><circle cx="38" cy="24" r="4" fill="#ff7a59"></circle><circle cx="14" cy="36" r="4" fill="#ff7a59"></circle><path d="M24 13v8M31 24h3M19 29l-3 4" stroke="#ff7a59" stroke-width="4" stroke-linecap="round"></path>'),
          'g-lin': icon('<rect x="5" y="5" width="38" height="38" rx="8" fill="#0a66c2"></rect><rect x="12" y="19" width="5" height="17" fill="#fff"></rect><circle cx="14.5" cy="13.5" r="3" fill="#fff"></circle><path d="M22 19h5v2.6c1.2-1.8 3.1-3.1 6-3.1 5.2 0 7 3.4 7 8.7V36h-5v-8c0-2.4-.9-4-3.1-4-1.7 0-2.7 1.1-3.1 2.3-.2.4-.2.9-.2 1.5V36h-5V19Z" fill="#fff"></path>'),
          'g-otr': icon('<rect x="6" y="8" width="36" height="32" rx="8" fill="#64748b"></rect><path d="m19 17-7 7 7 7M29 17l7 7-7 7" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>'),
          'g-pin': icon('<circle cx="24" cy="24" r="18" fill="#e60023"></circle><path d="M25 33c-1.5 0-3-.4-4.1-1.2l-2.2 8.2-2.6-1 2.8-10.4c-.6-1.2-.9-2.6-.9-4.1 0-5.4 3.7-9.4 8.7-9.4 4.6 0 7.6 3.3 7.6 7.6 0 5.6-3.1 9.7-7.7 9.7-1.5 0-3-1-3.5-2.1l-.9 3.2c.9.8 2.1 1.5 2.8 1.5Z" fill="#fff"></path>'),
          'g-pxl': icon('<path d="M8 28c0-7.3 4.2-14 9.7-14 4 0 7 3.9 10.3 9 2.5 3.8 4.3 5.6 6.8 5.6 2.5 0 4.2-2 4.2-5 0-5.3-4.1-9.6-9-9.6-4.9 0-8.2 4-11.3 8.9-3.1 5-5.3 7.4-8.8 7.4C10.2 30.3 8 29 8 28Z" fill="none" stroke="#0866ff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>'),
          'g-qra': icon('<circle cx="24" cy="24" r="16" fill="none" stroke="#b92b27" stroke-width="6"></circle><path d="M29 29l8 8" stroke="#b92b27" stroke-width="5" stroke-linecap="round"></path>'),
          'g-rdt': icon('<circle cx="24" cy="26" r="14" fill="#ff4500"></circle><circle cx="18" cy="26" r="2.2" fill="#fff"></circle><circle cx="30" cy="26" r="2.2" fill="#fff"></circle><path d="M18 31c1.7 1.5 4 2.3 6 2.3s4.3-.8 6-2.3" stroke="#fff" stroke-width="3" stroke-linecap="round"></path><path d="M20 12l4 1 2-6" stroke="#ff4500" stroke-width="3" stroke-linecap="round"></path><circle cx="31" cy="9" r="3" fill="#ff4500"></circle><path d="M14 22 9 20M34 22l5-2" stroke="#ff4500" stroke-width="3" stroke-linecap="round"></path>'),
          'g-sc': icon('<rect x="8" y="6" width="24" height="36" rx="4" fill="#4285f4"></rect><path d="M32 14h8v20a4 4 0 0 1-4 4h-4V14Z" fill="#34a853"></path><path d="M15 17h10M15 23h10M15 29h10" stroke="#fff" stroke-width="3" stroke-linecap="round"></path><circle cx="32" cy="31" r="4.5" fill="#fbbc04"></circle><path d="m35 34 4 4" stroke="#ea4335" stroke-width="2.6" stroke-linecap="round"></path>'),
          'g-snp': icon('<rect x="5" y="5" width="38" height="38" rx="10" fill="#fffc00" stroke="#111827" stroke-width="2"></rect><path d="M24 12.8c4.4 0 8 3.4 8 7.6 0 1-.2 2-.7 2.9 1 .8 2.2 1.3 3.4 1.6-1 .9-2.2 1.5-3.6 1.7-.1 1.8-1 3.2-2.5 4 .3.7.9 1.3 1.9 1.8-1.4.6-3.1.7-4.8.1-.5 1.4-1.7 2.6-3.3 3.2-1.6-.6-2.7-1.8-3.3-3.2-1.7.6-3.4.5-4.8-.1 1-.5 1.6-1.1 1.9-1.8-1.5-.8-2.4-2.2-2.5-4-1.4-.2-2.6-.8-3.6-1.7 1.2-.3 2.4-.8 3.4-1.6-.5-.9-.7-1.9-.7-2.9 0-4.2 3.6-7.6 8-7.6Z" fill="#fff" stroke="#111827" stroke-width="2.2" stroke-linejoin="round"></path>'),
          'g-tg': icon('<path d="M24 5 8 15.5v17L24 43l16-10.5v-17L24 5Zm0 6.1 10 6.5v12.8L24 36.9l-10-6.5V17.6l10-6.5Z" fill="#246fdb"></path><path d="M24 17.6l5.8 3.8v7.2L24 32.4l-5.8-3.8v-7.2Z" fill="#8cb7ff"></path>'),
          'g-tkt': icon('<rect x="6" y="6" width="36" height="36" rx="10" fill="#111"></rect><path d="M27 14c1.5 3.2 3.7 5.2 6.8 6v4.5a12 12 0 0 1-6.8-2.1v7.8a8.2 8.2 0 1 1-8.2-8.2c.4 0 .9 0 1.3.1v4.2a4.5 4.5 0 1 0 2.7 4.1V14h4.2Z" fill="#25f4ee"></path><path d="M28.5 14c1.5 3.2 3.7 5.2 6.8 6v3.2a12 12 0 0 1-6.8-2.1v8.9a8.2 8.2 0 1 1-8.2-8.2v3.1a5 5 0 1 0 3.1 4.7V14h5.1Z" fill="#fe2c55" opacity=".88"></path><path d="M27 14c1.5 3.2 3.7 5.2 6.8 6v4.5a12 12 0 0 1-6.8-2.1v7.8a8.2 8.2 0 1 1-8.2-8.2c.4 0 .9 0 1.3.1v4.2a4.5 4.5 0 1 0 2.7 4.1V14h4.2Z" fill="#fff"></path>'),
          'g-twt': icon('<rect x="6" y="6" width="36" height="36" rx="10" fill="#111827"></rect><path d="m15 14 8.2 9.7L15 34h3.7l6.3-7.8 6.6 7.8H35l-8.5-10L34.4 14h-3.7l-5.7 7-5.9-7H15Z" fill="#fff"></path>'),
          'g-uet': icon('<rect x="7" y="7" width="15" height="15" fill="#f25022"></rect><rect x="26" y="7" width="15" height="15" fill="#7fba00"></rect><rect x="7" y="26" width="15" height="15" fill="#00a4ef"></rect><rect x="26" y="26" width="15" height="15" fill="#ffb900"></rect>'),
          'g-vwo': icon('<path d="m10 14 9 20 5-10 5 10 9-20h-6l-3 8-5-10-5 10-3-8h-6Z" fill="#635bff"></path>'),
          'g-body': icon('<rect x="7" y="8" width="34" height="30" rx="8" fill="#0f172a"></rect><path d="M15 18h18M15 24h10" stroke="#38bdf8" stroke-width="3" stroke-linecap="round"></path><path d="M24 37v-8" stroke="#22c55e" stroke-width="3" stroke-linecap="round"></path><path d="m20 33 4-4 4 4" fill="none" stroke="#22c55e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"></path>'),
          'f-ext': icon('<rect x="7" y="8" width="34" height="30" rx="8" fill="#111827"></rect><path d="M15 18h18M15 24h10" stroke="#f97316" stroke-width="3" stroke-linecap="round"></path><path d="M24 29v8" stroke="#facc15" stroke-width="3" stroke-linecap="round"></path><path d="m20 33 4 4 4-4" fill="none" stroke="#facc15" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"></path>')
        };

        return icons[key] || icon('<rect x="6" y="8" width="36" height="32" rx="8" fill="#64748b"></rect><path d="m19 17-7 7 7 7M29 17l7 7-7 7" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>');
      }

      function buildTipRow(label, detail, status) {
        return '' +
          '<div class="vcSnipTipRow">' +
            '<div class="vcSnipTipTop">' +
              '<span class="vcSnipTipLabel">' + escapeHtml(label) + '</span>' +
              '<span class="vcSnipTipStatus ' + escapeHtml(status.tone) + '">' + escapeHtml(status.label) + '</span>' +
            '</div>' +
            '<p class="vcSnipTipMeta">' + escapeHtml(detail) + '</p>' +
          '</div>';
      }

      function renderTips(snippet, analysis) {
        if (!snippet || !analysis) {
          return '' +
            '<div class="vcSnipTipRow">' +
              '<div class="vcSnipTipTop">' +
                '<span class="vcSnipTipLabel">Snippet guidance</span>' +
                '<span class="vcSnipTipStatus is-warn">Waiting</span>' +
              '</div>' +
              '<p class="vcSnipTipMeta">Load a provider to review script count, placeholder markers, and head-code guidance.</p>' +
            '</div>';
        }

        const status = analysis.isEmpty
          ? { tone: 'is-warn', label: 'Empty' }
          : { tone: 'is-good', label: 'Loaded' };
        const placeholderStatus = analysis.placeholderCount > 0
          ? { tone: 'is-warn', label: 'Replace IDs' }
          : { tone: 'is-good', label: 'Clean' };
        const tagStatus = (analysis.scriptCount + analysis.metaCount + analysis.noscriptCount) > 0
          ? { tone: 'is-good', label: 'Detected' }
          : { tone: 'is-warn', label: 'Review markup' };
        const phpStatus = analysis.hasPhpTag
          ? { tone: 'is-danger', label: 'Not allowed' }
          : { tone: 'is-good', label: 'Safe' };
        const section = getSnippetSection(snippet);
        const providerHint = snippet.file === 'g-sc.php'
          ? 'Verification meta tags are valid for this file, so a script tag is not required.'
          : (snippet.file === 'g-body.php'
              ? 'This file is injected immediately after the opening <body> tag via vc-includes/snip/g-body.php.'
              : (snippet.file === 'f-ext.php'
                  ? 'This file is injected near the end of the body output via vc-includes/seo/f-ext.php.'
                  : (snippet.file === 'g-tg.php'
                      ? 'If you use Google Tag Manager, keep the body noscript companion inside vc-includes/snip/g-body.php.'
                      : 'Use the exact head snippet supplied by the provider and avoid mixing multiple providers in one file.')));
        const snippetStateCopy = analysis.isEmpty
          ? (section === 'body'
              ? 'This file is currently blank. Leave it blank to disable this body placement or paste the full body snippet to activate it.'
              : 'This file is currently blank. Leave it blank to disable the provider or paste the full head snippet to activate it.')
          : (section === 'body'
              ? 'This body snippet currently has code saved and will be loaded automatically at its configured body position.'
              : 'This provider currently has head code saved and will be loaded automatically by vc-includes/snip/g-head.php.');
        const scopeLabel = section === 'body' ? 'Body placement' : 'Provider scope';
        const structureDetail = analysis.scriptCount + ' script tags, ' + analysis.metaCount + ' meta tags, and ' + analysis.noscriptCount + ' noscript blocks found. ' + providerHint;

        return [
          buildTipRow('Snippet status', snippetStateCopy, status),
          buildTipRow(scopeLabel, snippet.description, { tone: 'is-good', label: section === 'body' ? 'Body' : 'Head only' }),
          buildTipRow('Placeholder markers', analysis.placeholderCount + ' placeholder or example markers detected. Replace every measurement ID, container ID, domain, and token before going live.', placeholderStatus),
          buildTipRow('Markup structure', structureDetail, tagStatus),
          buildTipRow('PHP tags', 'Keep this file as raw HTML / JS / meta markup only. PHP tags are blocked to keep the head loader safe.', phpStatus),
          buildTipRow('Snippet size', analysis.lineCount + ' lines and ' + analysis.characterCount + ' characters in the current file.', analysis.characterCount > 0 ? { tone: 'is-good', label: 'Measured' } : { tone: 'is-warn', label: 'Blank' })
        ].join('');
      }

      function updateTips(snippet, analysis) {
        tipsPanel.innerHTML = renderTips(snippet, analysis);
      }

      function renderWarnings(snippet, analysis) {
        const items = [];

        if (!snippet || !analysis) {
          return '<p class="vcSnipMiniText">Provider-specific checks will appear here after a snippet is loaded.</p>';
        }

        if (!snippet.file_exists) {
          items.push('<span class="vcSnipBadge is-warning">File missing</span>');
        }

        if (analysis.isEmpty) {
          items.push('<span class="vcSnipBadge is-warning">Snippet is currently blank</span>');
        }

        if (analysis.placeholderCount > 0) {
          items.push('<span class="vcSnipBadge is-warning">Placeholder IDs or domains detected</span>');
        }

        if (analysis.hasPhpTag) {
          items.push('<span class="vcSnipBadge is-danger">PHP tags are not allowed</span>');
        }

        if (getSnippetSection(snippet) === 'head' && !analysis.isEmpty && snippet.file !== 'g-sc.php' && (analysis.scriptCount + analysis.metaCount + analysis.noscriptCount) < 1) {
          items.push('<span class="vcSnipBadge is-warning">No head tags were detected</span>');
        }

        if (items.length < 1) {
          return '<p class="vcSnipMiniText">No obvious issues detected in this snippet.</p>';
        }

        return '<div class="vcSnipBadgeRow">' + items.join('') + '</div>';
      }

      function updateWarnings(snippet, analysis) {
        warnings.innerHTML = renderWarnings(snippet, analysis);
      }

      function getFilteredSnippets() {
        const query = state.search.trim().toLowerCase();

        if (query === '') {
          return state.snippets.slice();
        }

        return state.snippets.filter(function (snippet) {
          return [
            snippet.name,
            snippet.file,
            snippet.description
          ].join(' ').toLowerCase().indexOf(query) !== -1;
        });
      }

      function buildSnippetMeta(snippet) {
        return snippet.is_empty
          ? (getSnippetSection(snippet) === 'body' ? 'Body snippet not added' : 'Head snippet not added')
          : (getSnippetSection(snippet) === 'body' ? 'Body snippet configured' : 'Head snippet configured');
      }

      function renderCardMarkup(snippet) {
          const isActive = snippet.key === state.activeKey;

          return '' +
            '<article class="vcSnipCard' + (isActive ? ' is-active' : '') + '" data-key="' + escapeHtml(snippet.key) + '">' +
              '<div class="vcSnipCardBrand">' +
                renderSnippetIcon(snippet.key) +
              '</div>' +
              '<div class="vcSnipCardContent">' +
                '<h3 class="vcSnipCardTitle">' + escapeHtml(snippet.name) + '</h3>' +
                '<p class="vcSnipCardMeta"><strong>' + escapeHtml(buildSnippetMeta(snippet)) + '</strong></p>' +
              '</div>' +
              '<div class="vcSnipTools">' +
                '<button type="button" class="vcSnipBtn btn btn-success vcSnipCardEdit" data-key="' + escapeHtml(snippet.key) + '" aria-label="Edit ' + escapeHtml(snippet.name) + '" title="Edit ' + escapeHtml(snippet.name) + '">' +
                  '<svg viewBox="0 0 24 24" class="vcSnipBtnIcon" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"></path></svg>' +
                '</button>' +
              '</div>' +
            '</article>';
      }

      function renderSectionCards(target, snippets, emptyHtml) {
        if (!target) {
          return;
        }

        if (snippets.length < 1) {
          target.innerHTML = emptyHtml;
          return;
        }

        target.innerHTML = snippets.map(renderCardMarkup).join('');
      }

      function renderCards() {
        const filtered = getFilteredSnippets();
        const headSnippets = filtered.filter(function (snippet) {
          return getSnippetSection(snippet) === 'head';
        });
        const bodySnippets = filtered.filter(function (snippet) {
          return getSnippetSection(snippet) === 'body';
        });

        resultCount.textContent = filtered.length + ' snippet' + (filtered.length === 1 ? '' : 's');

        renderSectionCards(
          cardGrid,
          headSnippets,
          '<div class="vcSnipEmpty"><strong>No head snippets found</strong>Clear the search or create more <code>g-*.php</code> files inside <code>vc-includes/snip/gle</code>.</div>'
        );
        renderSectionCards(
          bodyCardGrid,
          bodySnippets,
          '<div class="vcSnipEmpty"><strong>No body snippets found</strong>Clear the search to see <code>vc-includes/snip/g-body.php</code> and <code>vc-includes/seo/f-ext.php</code>.</div>'
        );
      }

      function refreshSnippetInList(snippet) {
        state.snippets = state.snippets.map(function (entry) {
          if (entry.key !== snippet.key) {
            return entry;
          }

          return Object.assign({}, entry, snippet);
        });
      }

      function resetLoadedState() {
        state.activeKey = '';
        state.activeSnippet = null;
        state.rawCode = '';
        state.snapshot = '';
        state.editDirty = false;
      }

      function confirmDiscardIfDirty() {
        if (!hasUnsavedChanges()) {
          return true;
        }

        return window.confirm('You have unsaved changes. Discard them and continue?');
      }

      function syncLoadedData(snippet, rawCode) {
        state.activeKey = String(snippet && snippet.key ? snippet.key : '');
        state.activeSnippet = snippet || null;
        state.rawCode = normalizeRawCode(rawCode || '');
        state.snapshot = state.rawCode;
        state.editDirty = false;

        fillCodeInput(state.rawCode);
        populateEditModal();
        setEditEnabled(Boolean(state.activeSnippet && state.activeSnippet.file_exists));
      }

      function populateEditModal() {
        if (!state.activeSnippet) {
          editTitle.textContent = 'Edit Head Snippet';
          codeHint.textContent = getSnippetCodeHint(null);
          updateWarnings(null, null);
          updateTips(null, null);
          setEditEnabled(false);
          return;
        }

        const analysis = parseSnippet(getCodeValue());
        editTitle.textContent = state.activeSnippet.name;
        codeHint.textContent = getSnippetCodeHint(state.activeSnippet);
        updateWarnings(state.activeSnippet, analysis);
        updateTips(state.activeSnippet, analysis);
        setEditEnabled(Boolean(state.activeSnippet.file_exists));
      }

      function markEditDirty() {
        state.editDirty = getCodeValue() !== state.snapshot;
        setEditEnabled(Boolean(state.activeSnippet && state.activeSnippet.file_exists));
      }

      async function request(action, options) {
        const settings = Object.assign({
          method: 'GET',
          query: {},
          body: null
        }, options || {});

        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('action', action);

        Object.keys(settings.query || {}).forEach(function (key) {
          url.searchParams.set(key, String(settings.query[key]));
        });

        const fetchOptions = {
          method: settings.method,
          headers: settings.body ? {
            'Content-Type': 'application/json'
          } : {}
        };

        if (settings.body) {
          fetchOptions.body = JSON.stringify(settings.body);
        }

        let response;

        try {
          response = await fetch(url.toString(), fetchOptions);
        } catch (error) {
          throw new Error('Snippet endpoint could not be reached.');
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

      async function loadList(preserveSelection) {
        state.loadingList = true;
        clearNotice();

        try {
          const response = await request('list');
          state.snippets = Array.isArray(response.data.snippets) ? response.data.snippets : [];
          state.snippets.sort(function (left, right) {
            const leftSection = getSnippetSection(left);
            const rightSection = getSnippetSection(right);
            if (leftSection !== rightSection) {
              return leftSection.localeCompare(rightSection);
            }

            const leftOrder = Number(left.sort_order || 500);
            const rightOrder = Number(right.sort_order || 500);
            if (leftOrder !== rightOrder) {
              return leftOrder - rightOrder;
            }

            return String(left.name || '').localeCompare(String(right.name || ''));
          });
          renderCards();

          const nextKey = preserveSelection && state.activeKey
            ? state.activeKey
            : String(response.data.selected_key || '');

          const hasCurrent = nextKey !== '' && state.snippets.some(function (snippet) {
            return String(snippet.key) === nextKey;
          });

          if (!hasCurrent) {
            resetLoadedState();
            fillCodeInput('');
            populateEditModal();
            renderCards();
          }
        } catch (error) {
          setNotice(error.message || 'Could not load snippet cards.', 'is-danger');
          cardGrid.innerHTML = '<div class="vcSnipEmpty"><strong>Could not load snippets</strong>' + escapeHtml(error.message || 'Unknown error') + '</div>';
          if (bodyCardGrid) {
            bodyCardGrid.innerHTML = '<div class="vcSnipEmpty"><strong>Could not load body snippets</strong>' + escapeHtml(error.message || 'Unknown error') + '</div>';
          }
        } finally {
          state.loadingList = false;
        }
      }

      async function loadSnippet(key, silent, force) {
        const targetKey = String(key || '');
        if (targetKey === '') {
          return false;
        }

        if (!force && state.activeSnippet && state.activeKey === targetKey) {
          return true;
        }

        if (!silent) {
          clearNotice();
        }

        state.loadingSnippet = true;
        setEditEnabled(false);

        try {
          const response = await request('load', {
            query: {
              key: targetKey
            }
          });

          syncLoadedData(
            response.data.snippet || null,
            response.data.raw_code || ''
          );
          renderCards();
          return true;
        } catch (error) {
          setNotice(error.message || 'Could not load snippet.', 'is-danger');
          return false;
        } finally {
          state.loadingSnippet = false;
          setEditEnabled(Boolean(state.activeSnippet && state.activeSnippet.file_exists));
        }
      }

      async function saveCurrentSnippet() {
        if (!state.activeSnippet || !state.activeKey) {
          return;
        }

        state.saving = true;
        saveButton.disabled = true;
        clearNotice();
        clearInlineNotice(editNotice);

        try {
          const response = await request('save', {
            method: 'POST',
            body: {
              key: state.activeKey,
              raw_code: codeInput.value
            }
          });

          syncLoadedData(
            response.data.snippet || state.activeSnippet,
            response.data.raw_code || codeInput.value
          );
          refreshSnippetInList(state.activeSnippet);
          renderCards();
          setInlineNotice(editNotice, response.message || 'Snippet updated successfully.', 'is-success');
        } catch (error) {
          setInlineNotice(editNotice, error.message || 'Could not save snippet.', 'is-danger');
        } finally {
          state.saving = false;
          setEditEnabled(Boolean(state.activeSnippet && state.activeSnippet.file_exists));
        }
      }

      async function openSnippetEditor(key) {
        if (!confirmDiscardIfDirty()) {
          return;
        }

        clearInlineNotice(editNotice);
        const isLoaded = await loadSnippet(key, false, true);
        if (isLoaded) {
          openModal('edit');
        }
      }

      function attemptCloseModal(name) {
        if (name === 'edit' && state.editDirty && !window.confirm('Discard unsaved snippet changes?')) {
          return;
        }

        if (name === 'edit') {
          fillCodeInput(state.rawCode);
          state.editDirty = false;
          clearInlineNotice(editNotice);
          setEditEnabled(Boolean(state.activeSnippet && state.activeSnippet.file_exists));
        }

        closeModal(name);
      }

      codeInput.addEventListener('input', function () {
        const analysis = parseSnippet(codeInput.value);
        clearInlineNotice(editNotice);
        updateWarnings(state.activeSnippet, analysis);
        updateTips(state.activeSnippet, analysis);
        markEditDirty();
      });

      searchInput.addEventListener('input', function () {
        state.search = String(searchInput.value || '');
        renderCards();
      });

      [cardGrid, bodyCardGrid].filter(Boolean).forEach(function (grid) {
        grid.addEventListener('click', function (event) {
          const trigger = event.target.closest('[data-key]');
          if (!trigger) {
            return;
          }

          const key = String(trigger.getAttribute('data-key') || '');
          if (key === '') {
            return;
          }

          openSnippetEditor(key);
        });
      });

      document.querySelectorAll('[data-modal-close]').forEach(function (button) {
        button.addEventListener('click', function () {
          attemptCloseModal(String(button.getAttribute('data-modal-close') || ''));
        });
      });

      [editModal].forEach(function (modal) {
        modal.addEventListener('click', function (event) {
          if (event.target === modal) {
            attemptCloseModal('edit');
          }
        });
      });

      saveButton.addEventListener('click', function () {
        if (!state.editDirty || state.saving || state.loadingSnippet) {
          return;
        }

        saveCurrentSnippet();
      });

      resetButton.addEventListener('click', function () {
        fillCodeInput(state.rawCode);
        clearInlineNotice(editNotice);
        const analysis = parseSnippet(state.rawCode);
        updateWarnings(state.activeSnippet, analysis);
        updateTips(state.activeSnippet, analysis);
        state.editDirty = false;
        setEditEnabled(Boolean(state.activeSnippet && state.activeSnippet.file_exists));
      });

      window.addEventListener('beforeunload', function (event) {
        if (!hasUnsavedChanges()) {
          return;
        }

        event.preventDefault();
        event.returnValue = '';
      });

      loadList(false);
    })();
  </script>
</body>

</html>
<?php
function vcAsnipRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcAsnipPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);

        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcAsnipSnippetDirectory(string $projectRoot): string
{
    return $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'snip' . DIRECTORY_SEPARATOR . 'gle';
}

function vcAsnipSnippetRegistry(): array
{
    return array(
        'g-ad.php' => array(
            'name' => 'Google Ads',
            'description' => 'Google Ads conversion, remarketing, and Ads-related head snippets.',
            'default_content' => "<!-- Google Ads snippet placeholder.\nPaste your Google Ads conversion or remarketing head code here.\n-->\n",
        ),
        'g-aly.php' => array(
            'name' => 'Google Analytics',
            'description' => 'Google Analytics / GA4 measurement tags used in the website head.',
            'default_content' => "<!-- Google Analytics snippet placeholder.\nPaste your Google Analytics / GA4 head code here.\n-->\n",
        ),
        'g-bwm.php' => array(
            'name' => 'Bing Webmaster Tools',
            'description' => 'Bing site verification meta tags or related webmaster head code.',
            'default_content' => "<!-- Bing Webmaster Tools placeholder.\nPaste your Bing site verification meta tag or related head code here.\n-->\n",
        ),
        'g-clr.php' => array(
            'name' => 'Microsoft Clarity',
            'description' => 'Microsoft Clarity heatmap and session recording snippet.',
            'default_content' => "<!-- Microsoft Clarity snippet placeholder.\nPaste your Microsoft Clarity head code here.\n-->\n",
        ),
        'g-hjr.php' => array(
            'name' => 'Hotjar',
            'description' => 'Hotjar tracking and behavior analytics snippet.',
            'default_content' => "<!-- Hotjar snippet placeholder.\nPaste your Hotjar tracking head code here.\n-->\n",
        ),
        'g-hsp.php' => array(
            'name' => 'HubSpot Tracking Code',
            'description' => 'HubSpot tracking code, forms, and marketing attribution snippet for the website head.',
            'default_content' => "<!-- HubSpot tracking code placeholder.\nPaste your HubSpot tracking head code here.\n-->\n",
        ),
        'g-lin.php' => array(
            'name' => 'LinkedIn Insight Tag',
            'description' => 'LinkedIn conversion tracking and retargeting head snippet.',
            'default_content' => "<!-- LinkedIn Insight Tag placeholder.\nPaste your LinkedIn Insight Tag head code here.\n-->\n",
        ),
        'g-otr.php' => array(
            'name' => 'Other Head Snippets',
            'description' => 'Fallback file for any extra head tracking or verification code not covered by a preset provider.',
            'default_content' => "<!-- Other head snippet placeholder.\nUse this file for any extra verification or tracking code that does not fit the preset providers.\n-->\n",
        ),
        'g-pin.php' => array(
            'name' => 'Pinterest Tag',
            'description' => 'Pinterest tag code for conversion tracking and audience building.',
            'default_content' => "<!-- Pinterest Tag placeholder.\nPaste your Pinterest tag head code here.\n-->\n",
        ),
        'g-pxl.php' => array(
            'name' => 'Meta Pixel',
            'description' => 'Meta / Facebook Pixel tracking code for ads and remarketing.',
            'default_content' => "<!-- Meta Pixel snippet placeholder.\nPaste your Meta Pixel head code here.\n-->\n",
        ),
        'g-qra.php' => array(
            'name' => 'Quora Pixel',
            'description' => 'Quora Ads pixel code for conversion tracking and retargeting.',
            'default_content' => "<!-- Quora Pixel placeholder.\nPaste your Quora Pixel head code here.\n-->\n",
        ),
        'g-rdt.php' => array(
            'name' => 'Reddit Pixel',
            'description' => 'Reddit Ads conversion and audience tracking snippet.',
            'default_content' => "<!-- Reddit Pixel placeholder.\nPaste your Reddit Pixel head code here.\n-->\n",
        ),
        'g-sc.php' => array(
            'name' => 'Google Search Console',
            'description' => 'Search Console verification meta tags and related head verification markup.',
            'default_content' => "<!-- Google Search Console placeholder.\nPaste your Search Console verification meta tag or related head code here.\n-->\n",
        ),
        'g-tg.php' => array(
            'name' => 'Google Tag Manager',
            'description' => 'Google Tag Manager head snippet. The body noscript companion can stay in vc-includes/snip/g-body.php.',
            'default_content' => "<!-- Google Tag Manager snippet placeholder.\nPaste your GTM head snippet here. Keep the body noscript part in vc-includes/snip/g-body.php if needed.\n-->\n",
        ),
        'g-tkt.php' => array(
            'name' => 'TikTok Pixel',
            'description' => 'TikTok Pixel or TikTok Events API helper code loaded in the website head.',
            'default_content' => "<!-- TikTok Pixel placeholder.\nPaste your TikTok Pixel head code here.\n-->\n",
        ),
        'g-twt.php' => array(
            'name' => 'X / Twitter Pixel',
            'description' => 'X / Twitter conversion tracking and remarketing snippet.',
            'default_content' => "<!-- X / Twitter Pixel placeholder.\nPaste your X or Twitter conversion tracking head code here.\n-->\n",
        ),
        'g-uet.php' => array(
            'name' => 'Microsoft Ads UET',
            'description' => 'Microsoft Ads UET tracking code for conversion measurement and remarketing.',
            'default_content' => "<!-- Microsoft Ads UET placeholder.\nPaste your Microsoft Ads UET head code here.\n-->\n",
        ),
        'g-vwo.php' => array(
            'name' => 'VWO',
            'description' => 'VWO testing, personalization, and analytics smart code loaded in the website head.',
            'default_content' => "<!-- VWO snippet placeholder.\nPaste your VWO smart code here.\n-->\n",
        ),
        'g-snp.php' => array(
            'name' => 'Snap Pixel',
            'description' => 'Snapchat / Snap Pixel code for ad attribution, retargeting, and conversion tracking.',
            'default_content' => "<!-- Snap Pixel placeholder.\nPaste your Snap Pixel head code here.\n-->\n",
        ),
        'g-body.php' => array(
            'name' => 'Top on Body',
            'description' => 'Body snippet injected immediately after the opening <body> tag via vc-includes/snip/g-body.php.',
            'default_content' => "<!-- Top on Body snippet placeholder.\nPaste the code that should run immediately after the opening body tag.\n-->\n",
            'relative_path' => 'vc-includes/snip/g-body.php',
            'section' => 'body',
            'sort_order' => 10,
        ),
        'f-ext.php' => array(
            'name' => 'Bottom on Body',
            'description' => 'Body snippet injected near the end of the page output via vc-includes/seo/f-ext.php.',
            'default_content' => "<!-- Bottom on Body snippet placeholder.\nPaste the code that should run near the end of the body output.\n-->\n",
            'relative_path' => 'vc-includes/seo/f-ext.php',
            'section' => 'body',
            'sort_order' => 20,
        ),
    );
}

function vcAsnipEnsureSnippetDirectory(string $projectRoot): void
{
    $directory = vcAsnipSnippetDirectory($projectRoot);

    if (is_dir($directory)) {
        return;
    }

    if (!mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Snippet directory could not be created.', 500);
    }
}

function vcAsnipEnsureKnownSnippetFiles(string $projectRoot): void
{
    vcAsnipEnsureSnippetDirectory($projectRoot);

    foreach (vcAsnipSnippetRegistry() as $file => $meta) {
        $path = vcAsnipResolveSnippetPath($projectRoot, $file, false);
        $parentDirectory = dirname($path);
        if (!is_dir($parentDirectory) && !mkdir($parentDirectory, 0775, true) && !is_dir($parentDirectory)) {
            throw new RuntimeException('Snippet directory could not be created.', 500);
        }

        if (is_file($path)) {
            continue;
        }

        $defaultContent = vcAsnipNormalizeRawCode((string) ($meta['default_content'] ?? ''));
        if (file_put_contents($path, $defaultContent, LOCK_EX) === false) {
            throw new RuntimeException('Default snippet files could not be created.', 500);
        }
    }
}

function vcAsnipListPayload(string $projectRoot): array
{
    $snippets = vcAsnipFetchSnippets($projectRoot);
    $selectedKey = $snippets[0]['key'] ?? '';

    foreach ($snippets as $snippet) {
        if (($snippet['section'] ?? 'head') !== 'head') {
            continue;
        }

        $selectedKey = (string) ($snippet['key'] ?? $selectedKey);
        break;
    }

    return array(
        'snippets' => $snippets,
        'selected_key' => $selectedKey,
    );
}

function vcAsnipLoadPayload(string $projectRoot, string $key): array
{
    $snippet = vcAsnipFetchSnippetByKey($projectRoot, $key);
    if ($snippet === null) {
        throw new RuntimeException('Snippet could not be found.', 404);
    }

    return array(
        'snippet' => $snippet,
        'raw_code' => $snippet['file_exists'] ? vcAsnipReadSnippetFile($snippet['absolute_path']) : '',
    );
}

function vcAsnipSavePayload(string $projectRoot, array $payload): array
{
    $key = (string) ($payload['key'] ?? '');
    $rawCode = (string) ($payload['raw_code'] ?? '');

    $snippet = vcAsnipFetchSnippetByKey($projectRoot, $key);
    if ($snippet === null) {
        throw new RuntimeException('Snippet could not be found.', 404);
    }

    $content = vcAsnipNormalizeSnippetCode($rawCode);

    if (file_put_contents($snippet['absolute_path'], $content, LOCK_EX) === false) {
        throw new RuntimeException('Snippet file could not be written. Check file permissions.', 500);
    }

    clearstatcache(true, $snippet['absolute_path']);

    $savedSnippet = vcAsnipFetchSnippetByKey($projectRoot, $key, true);
    if ($savedSnippet === null) {
        throw new RuntimeException('Saved snippet could not be reloaded.', 500);
    }

    return array(
        'snippet' => $savedSnippet,
        'raw_code' => vcAsnipReadSnippetFile($savedSnippet['absolute_path']),
    );
}

function vcAsnipFetchSnippets(string $projectRoot, bool $refresh = false): array
{
    static $cache = array();

    if (!$refresh && isset($cache[$projectRoot])) {
        return $cache[$projectRoot];
    }

    vcAsnipEnsureKnownSnippetFiles($projectRoot);

    $registry = vcAsnipSnippetRegistry();
    $directory = vcAsnipSnippetDirectory($projectRoot);
    $paths = glob($directory . DIRECTORY_SEPARATOR . 'g-*.php') ?: array();
    $actualFiles = array();

    foreach ($paths as $path) {
        $actualFiles[basename($path)] = $path;
    }

    $files = array_values(array_unique(array_merge(array_keys($registry), array_keys($actualFiles))));
    sort($files, SORT_NATURAL | SORT_FLAG_CASE);

    $snippets = array();
    foreach ($files as $file) {
        $metadata = array_merge(
            array(
                'section' => 'head',
                'sort_order' => 500,
            ),
            $registry[$file] ?? vcAsnipFallbackSnippetMeta($file)
        );
        $absolutePath = $actualFiles[$file] ?? vcAsnipResolveSnippetPath($projectRoot, $file, false);
        $fileExists = is_file($absolutePath);
        $content = $fileExists ? vcAsnipReadSnippetFile($absolutePath) : '';
        $analysis = vcAsnipAnalyzeSnippetContent($content);

        $snippets[] = array(
            'key' => vcAsnipSnippetKeyFromFile($file),
            'file' => $file,
            'name' => $metadata['name'],
            'description' => $metadata['description'],
            'absolute_path' => $absolutePath,
            'file_exists' => $fileExists,
            'updated_at' => $fileExists ? gmdate('c', (int) filemtime($absolutePath)) : '',
            'line_count' => $analysis['line_count'],
            'char_count' => $analysis['character_count'],
            'script_count' => $analysis['script_count'],
            'placeholder_count' => $analysis['placeholder_count'],
            'is_empty' => $analysis['is_empty'],
            'section' => $metadata['section'],
            'sort_order' => (int) $metadata['sort_order'],
        );
    }

    $cache[$projectRoot] = $snippets;

    return $cache[$projectRoot];
}

function vcAsnipFetchSnippetByKey(string $projectRoot, string $key, bool $refresh = false): ?array
{
    $target = trim(strtolower($key));
    if ($target === '') {
        return null;
    }

    foreach (vcAsnipFetchSnippets($projectRoot, $refresh) as $snippet) {
        if (strtolower((string) ($snippet['key'] ?? '')) === $target) {
            return $snippet;
        }
    }

    return null;
}

function vcAsnipSnippetKeyFromFile(string $file): string
{
    $key = strtolower((string) pathinfo($file, PATHINFO_FILENAME));

    return preg_replace('~[^a-z0-9_-]+~', '', $key) ?? $key;
}

function vcAsnipFallbackSnippetMeta(string $file): array
{
    $name = pathinfo($file, PATHINFO_FILENAME);
    $name = preg_replace('~^g-~', '', $name) ?? $name;
    $name = ucwords(str_replace(array('-', '_'), ' ', $name));

    return array(
        'name' => $name === '' ? $file : $name,
        'description' => 'Custom head snippet loaded automatically from vc-includes/snip/gle.',
    );
}

function vcAsnipAnalyzeSnippetContent(string $content): array
{
    $normalized = str_replace(array("\r\n", "\r"), "\n", $content);
    $trimmed = trim($normalized);

    return array(
        'is_empty' => $trimmed === '',
        'line_count' => $trimmed === '' ? 0 : count(explode("\n", $trimmed)),
        'character_count' => strlen($trimmed),
        'script_count' => preg_match_all('~<script\b~i', $normalized, $matches) ?: 0,
        'placeholder_count' => preg_match_all('~G-\w*X+\w*|GTM-\w*X+\w*|AW-\w*X+\w*|UA-\w*X+\w*|your[-_\s]?id|your[-_\s]?domain|replace[-_\s]?this|example\.com|test[-_\s]?id|placeholder~i', $normalized, $matches) ?: 0,
    );
}

function vcAsnipResolveSnippetPath(string $projectRoot, string $file, bool $mustExist = true): string
{
    $file = vcAsnipSafeFileName($file);
    if ($file === '') {
        throw new RuntimeException('Snippet file name is required.', 422);
    }

    $registry = vcAsnipSnippetRegistry();
    if (isset($registry[$file]['relative_path'])) {
        $relativePath = str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) $registry[$file]['relative_path']);
        $path = $projectRoot . DIRECTORY_SEPARATOR . ltrim($relativePath, '\\/');
        $normalizedRoot = str_replace('\\', '/', $projectRoot . DIRECTORY_SEPARATOR);
        $real = realpath($path);

        if ($real !== false) {
            $normalizedReal = str_replace('\\', '/', $real);
            if (strpos($normalizedReal, $normalizedRoot) !== 0) {
                throw new RuntimeException('Snippet path escaped the allowed project directory.', 400);
            }

            return $real;
        }

        $normalizedPath = str_replace('\\', '/', $path);
        if (strpos($normalizedPath, $normalizedRoot) !== 0) {
            throw new RuntimeException('Snippet path escaped the allowed project directory.', 400);
        }

        if ($mustExist) {
            throw new RuntimeException('Snippet file could not be found.', 404);
        }

        return $path;
    }

    if (!preg_match('~^g-[A-Za-z0-9_-]+\.php$~', $file)) {
        throw new RuntimeException('Invalid snippet file requested.', 422);
    }

    $baseDirectory = vcAsnipSnippetDirectory($projectRoot);
    $path = $baseDirectory . DIRECTORY_SEPARATOR . $file;
    $normalizedBase = str_replace('\\', '/', $baseDirectory . DIRECTORY_SEPARATOR);
    $real = realpath($path);

    if ($real !== false) {
        $normalizedReal = str_replace('\\', '/', $real);
        if (strpos($normalizedReal, $normalizedBase) !== 0) {
            throw new RuntimeException('Snippet path escaped the allowed directory.', 400);
        }

        return $real;
    }

    if ($mustExist) {
        throw new RuntimeException('Snippet file could not be found.', 404);
    }

    return $path;
}

function vcAsnipReadSnippetFile(string $absolutePath): string
{
    if (!is_file($absolutePath)) {
        throw new RuntimeException('Snippet file could not be found.', 404);
    }

    $size = (int) filesize($absolutePath);
    if ($size > VC_ASNIP_FILE_MAX_SIZE) {
        throw new RuntimeException('Snippet file is too large to manage here.', 413);
    }

    $content = file_get_contents($absolutePath);
    if ($content === false) {
        throw new RuntimeException('Snippet file could not be read.', 500);
    }

    return vcAsnipNormalizeRawCode($content);
}

function vcAsnipNormalizeSnippetCode(string $value): string
{
    $value = vcAsnipNormalizeRawCode($value);

    if (stripos($value, '<?') !== false) {
        throw new RuntimeException('Snippet code cannot contain PHP tags.', 422);
    }

    return $value;
}

function vcAsnipNormalizeRawCode(string $value): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", $value);
    $value = rtrim($value);

    return $value === '' ? '' : $value . PHP_EOL;
}

function vcAsnipSafeFileName(string $value): string
{
    return trim(str_replace(array('\\', '/', "\0"), '', $value));
}
?>
