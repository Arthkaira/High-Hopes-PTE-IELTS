<?php
declare(strict_types=1);

const VC_UBLG_MAX_UPLOAD_SIZE = 8388608;
const VC_UBLG_ALLOWED_IMAGE_EXTENSIONS = array('jpg', 'jpeg', 'png', 'webp', 'gif');
const VC_UBLG_DEFAULT_AUTHOR = 'Admin';
const VC_UBLG_FAQ_START = '<!-- VC_UBLG_FAQ_START -->';
const VC_UBLG_FAQ_END = '<!-- VC_UBLG_FAQ_END -->';

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcUblgAdminRoot = realpath(dirname(__DIR__, 2));
$vcUblgProjectRoot = realpath(dirname(__DIR__, 3));

if ($vcUblgAdminRoot === false || $vcUblgProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcUblgSessionBootstrap = $vcUblgProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcUblgSessionBootstrap)) {
    require_once $vcUblgSessionBootstrap;
}

require_once $vcUblgProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';
$vcUblgCompanyBootstrap = $vcUblgProjectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'cmpy' . DIRECTORY_SEPARATOR . 'vc-cmpyDtl.php';
if (is_file($vcUblgCompanyBootstrap)) {
    require_once $vcUblgCompanyBootstrap;
}

vcUblgRegisterFatalLogger($vcUblgProjectRoot);

$vcUblgAction = trim((string) ($_GET['action'] ?? ''));

if ($vcUblgAction !== '') {
    try {
        switch ($vcUblgAction) {
            case 'load':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcUblgLoadPayload($vcUblgProjectRoot),
                    )
                );
                break;

            case 'get':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcUblgGetPayload((int) ($_GET['post_id'] ?? 0)),
                    )
                );
                break;

            case 'save':
                vcUblgRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'Blog post saved successfully.',
                        'data' => vcUblgSavePayload(vcUblgPayload()),
                    )
                );
                break;

            case 'archive':
                vcUblgRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'Blog post archived successfully.',
                        'data' => vcUblgArchivePayload(vcUblgPayload()),
                    )
                );
                break;

            case 'delete':
                vcUblgRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'Blog post deleted successfully.',
                        'data' => vcUblgDeletePayload(vcUblgPayload()),
                    )
                );
                break;

            case 'media_library':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcUblgMediaLibraryPayload($vcUblgProjectRoot),
                    )
                );
                break;

            case 'upload_image':
                vcUblgRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'Blog image uploaded successfully.',
                        'data' => vcUblgUploadImagePayload($vcUblgProjectRoot),
                    )
                );
                break;

            default:
                throw new RuntimeException('Unknown action requested.', 404);
        }
    } catch (Throwable $exception) {
        vcUblgLogActionException($vcUblgProjectRoot, $vcUblgAction, $exception);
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
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcUblgPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.10) 0, rgba(14, 165, 233, 0) 28%),
        linear-gradient(180deg, #f5f8fd 0%, #edf4fb 100%);
    }

    .vcUblgPage,
    .vcUblgPage input,
    .vcUblgPage textarea,
    .vcUblgPage select,
    .vcUblgPage button,
    .vcUblgPage a {
      font-family: inherit;
    }

    .vcUblgPage code {
      display: inline;
      padding: 0;
      border: none;
      background: transparent;
      color: inherit;
      font-size: inherit;
      font-weight: inherit;
      box-shadow: none;
    }

    .vcUblgShell {
      display: grid;
      gap: 18px;
    }

    .vcUblgTop {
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

    .vcUblgTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcUblgCopy {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.7;
      max-width: 90ch;
    }

    .vcUblgToolbar,
    .vcUblgHeroActions,
    .vcUblgPostTools,
    .vcUblgEditorTools,
    .vcUblgInlineActions,
    .vcUblgListFilters {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcUblgBtn {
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

    .vcUblgBtn:hover {
      color: #0f172a;
      text-decoration: none;
      border-color: rgba(14, 116, 144, 0.24);
      box-shadow: 0 14px 28px rgba(15, 23, 42, 0.09);
    }

    .vcUblgBtn.btn-primary,
    .vcUblgBtn.btn-success,
    .vcUblgBtn.btn-warning,
    .vcUblgBtn.btn-danger,
    .vcUblgBtn.btn-info {
      border-color: transparent;
    }

    .vcUblgBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcUblgBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcUblgBtn.btn-warning {
      background: #f59e0b;
      color: #0f172a;
    }

    .vcUblgBtn.btn-danger {
      background: #dc3545;
      color: #ffffff;
    }

    .vcUblgBtn.btn-info {
      background: #0ea5e9;
      color: #ffffff;
    }

    .vcUblgBtn.btn-primary:hover,
    .vcUblgBtn.btn-success:hover,
    .vcUblgBtn.btn-danger:hover,
    .vcUblgBtn.btn-info:hover {
      color: #ffffff;
    }

    .vcUblgBtn.btn-warning:hover {
      color: #0f172a;
    }

    .vcUblgBtn[disabled],
    .vcUblgBtn.is-disabled {
      opacity: 0.55;
      cursor: not-allowed;
      pointer-events: none;
      box-shadow: none;
    }

    .vcUblgBtnIcon {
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

    .vcUblgMain {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 18px;
      align-items: start;
    }

    .vcUblgSidebar,
    .vcUblgEditorPanel,
    .vcUblgSection,
    .vcUblgStatCard,
    .vcUblgPreviewCard {
      border: 1px solid #dde6f0;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
    }

    .vcUblgSidebar,
    .vcUblgEditorPanel {
      padding: 18px;
      display: grid;
      gap: 18px;
    }

    .vcUblgSidebar {
      position: static;
    }

    .vcUblgLibraryPanel {
      grid-template-columns: minmax(260px, 0.9fr) minmax(360px, 1.1fr);
      grid-template-areas:
        "intro filters"
        "stats stats"
        "posts posts";
      align-items: start;
    }

    .vcUblgLibraryIntro {
      grid-area: intro;
      align-self: start;
    }

    .vcUblgLibraryStats {
      grid-area: stats;
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .vcUblgLibraryFilters {
      grid-area: filters;
      align-self: start;
    }

    .vcUblgLibraryFilters .vcUblgListFilters {
      display: grid;
      grid-template-columns: minmax(0, 1.3fr) minmax(180px, 0.7fr);
      gap: 12px;
      width: 100%;
    }

    .vcUblgEditorPanel--full {
      width: 100%;
    }

    .vcUblgSection {
      padding: 16px;
      display: grid;
      gap: 14px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
    }

    .vcUblgPanelHead,
    .vcUblgSectionHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcUblgPanelTitle,
    .vcUblgSectionTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.25;
    }

    .vcUblgPanelCopy,
    .vcUblgSectionCopy,
    .vcUblgHint,
    .vcUblgMeta,
    .vcUblgCounter {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcUblgGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .vcUblgField {
      display: grid;
      gap: 8px;
    }

    .vcUblgField.is-full {
      grid-column: 1 / -1;
    }

    .vcUblgLabel {
      color: #0f172a;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcUblgInput,
    .vcUblgTextarea,
    .vcUblgSelect {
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

    .vcUblgInput[readonly].vcUblgInput--picker {
      cursor: pointer;
      background: #f8fbff;
    }

    .vcUblgTextarea {
      min-height: 110px;
      resize: vertical;
      line-height: 1.65;
    }

    .vcUblgTextarea--source {
      height: 520px;
      font: 13px/1.7 Consolas, Monaco, monospace;
      display: none;
      overflow-y: auto;
    }

    .vcUblgInput:focus,
    .vcUblgTextarea:focus,
    .vcUblgSelect:focus,
    .vcUblgEditorCanvas:focus {
      border-color: #0ea5e9;
      box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.10);
    }

    .vcUblgEditorShell {
      border: 1px solid #dbe6f1;
      border-radius: 18px;
      overflow: hidden;
      background: #ffffff;
    }

    .vcUblgEditorTools {
      padding: 10px;
      border-bottom: 1px solid #e2e8f0;
      background: #f8fbff;
    }

    .vcUblgToolBtn {
      min-width: 40px;
      min-height: 36px;
      padding: 0 12px;
      border: 1px solid #d9e4ef;
      border-radius: 12px;
      background: #ffffff;
      color: #0f172a;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }

    .vcUblgToolBtn.is-active {
      background: #0f172a;
      border-color: #0f172a;
      color: #ffffff;
    }

    .vcUblgEditorCanvas {
      height: 520px;
      padding: 18px;
      outline: none;
      color: #0f172a;
      font-size: 15px;
      line-height: 1.8;
      overflow-y: auto;
    }

    .vcUblgEditorCanvas:empty::before {
      content: attr(data-placeholder);
      color: #94a3b8;
    }

    .vcUblgEditorCanvas a,
    .vcUblgEditorCanvas a:visited {
      color: #0661e9 !important;
      text-decoration: underline !important;
      text-decoration-thickness: 2px !important;
      text-underline-offset: 2px;
    }

    .vcUblgEditorCanvas h2,
    .vcUblgEditorCanvas h3,
    .vcUblgEditorCanvas h4 {
      color: #0f172a;
      font-weight: 700;
      line-height: 1.3;
      margin: 1.2em 0 0.5em;
    }

    .vcUblgEditorCanvas blockquote {
      margin: 1.4em 0;
      padding: 14px 16px;
      border-left: 4px solid #0ea5e9;
      border-radius: 0 14px 14px 0;
      background: rgba(14, 165, 233, 0.06);
      color: #0f172a;
    }

    .vcUblgEditorCanvas blockquote cite {
      display: block;
      margin-top: 10px;
      color: #64748b;
      font-size: 13px;
      font-style: normal;
    }

    .vcUblgEditorCanvas figure {
      margin: 1.4em 0;
    }

    .vcUblgEditorCanvas img {
      max-width: 100%;
      height: auto;
      display: block;
      border-radius: 16px;
    }

    .vcUblgEditorCanvas figcaption {
      margin-top: 8px;
      color: #64748b;
      font-size: 13px;
      line-height: 1.65;
    }

    .vcUblgEditorCanvas pre {
      padding: 14px 16px;
      border-radius: 14px;
      background: #0f172a;
      color: #dbeafe;
      overflow: auto;
      font: 13px/1.7 Consolas, Monaco, monospace;
    }

    .vcUblgStats {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .vcUblgStatCard {
      padding: 16px;
      display: grid;
      gap: 6px;
    }

    .vcUblgStatLabel {
      color: #64748b;
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      margin: 0;
    }

    .vcUblgStatValue {
      color: #0f172a;
      font-size: 24px;
      font-weight: 700;
      line-height: 1.1;
      margin: 0;
    }

    .vcUblgPostList {
      display: grid;
      gap: 10px;
      max-height: 720px;
      overflow: auto;
      padding-right: 4px;
    }

    .vcUblgPostList--rail {
      grid-area: posts;
      display: grid;
      grid-auto-flow: column;
      grid-auto-columns: minmax(280px, 320px);
      gap: 12px;
      max-height: none;
      overflow-x: auto;
      overflow-y: hidden;
      padding: 4px 4px 8px 0;
      scroll-snap-type: x proximity;
    }

    .vcUblgPostCard {
      padding: 14px;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      display: grid;
      gap: 8px;
      cursor: pointer;
      transition: 0.18s ease;
    }

    .vcUblgPostList--rail .vcUblgPostCard {
      min-height: 100%;
      scroll-snap-align: start;
    }

    .vcUblgPostCard:hover,
    .vcUblgPostCard.is-active {
      border-color: rgba(14, 165, 233, 0.35);
      box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
    }

    .vcUblgPostCardTop,
    .vcUblgPreviewMeta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcUblgPostTitle {
      margin: 0;
      color: #0f172a;
      font-size: 14px;
      font-weight: 700;
      line-height: 1.45;
      word-break: break-word;
    }

    .vcUblgPostText {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.7;
      word-break: break-word;
    }

    .vcUblgBadge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 24px;
      padding: 0 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
    }

    .vcUblgBadge.is-draft {
      background: rgba(148, 163, 184, 0.16);
      color: #475569;
    }

    .vcUblgBadge.is-scheduled {
      background: rgba(245, 158, 11, 0.18);
      color: #b45309;
    }

    .vcUblgBadge.is-published {
      background: rgba(34, 197, 94, 0.14);
      color: #15803d;
    }

    .vcUblgBadge.is-archived {
      background: rgba(239, 68, 68, 0.12);
      color: #b91c1c;
    }

    .vcUblgImagePreview {
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      min-height: 240px;
      padding: 18px;
      border: 1px dashed #d7e4ef;
      border-radius: 18px;
      background: linear-gradient(180deg, #f8fbff 0%, #eef6ff 100%);
      overflow: hidden;
    }

    .vcUblgImagePreview::before {
      content: "Featured image preview";
      color: #94a3b8;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcUblgImagePreview.has-image::before {
      display: none;
    }

    .vcUblgImagePreviewImg,
    .vcUblgSocialImageImg {
      display: none;
      object-fit: contain;
      object-position: center;
    }

    .vcUblgImagePreviewImg {
      max-width: 100%;
      max-height: 220px;
      width: auto;
      height: auto;
    }

    .vcUblgSocialImageImg {
      width: 100%;
      height: 100%;
    }

    .vcUblgImagePreview.has-image .vcUblgImagePreviewImg,
    .vcUblgSocialImage.has-image .vcUblgSocialImageImg {
      display: block;
    }

    .vcUblgPickerRow {
      display: flex;
      align-items: stretch;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcUblgPickerRow .vcUblgInput {
      flex: 1 1 320px;
    }

    .vcUblgMediaModal[hidden] {
      display: none;
    }

    .vcUblgMediaModal {
      position: fixed;
      inset: 0;
      z-index: 1200;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 22px;
      background: rgba(15, 23, 42, 0.62);
      backdrop-filter: blur(6px);
    }

    .vcUblgMediaDialog {
      width: min(1180px, 100%);
      max-height: calc(100vh - 44px);
      overflow: hidden;
      border: 1px solid #d7e4ef;
      border-radius: 24px;
      background: #ffffff;
      box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
      display: grid;
      grid-template-rows: auto 1fr;
    }

    .vcUblgMediaHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      padding: 18px 20px;
      border-bottom: 1px solid #e2e8f0;
      background: linear-gradient(180deg, #fbfdff 0%, #f5f9ff 100%);
    }

    .vcUblgMediaTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.3;
    }

    .vcUblgMediaCopy,
    .vcUblgMediaMeta {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.7;
    }

    .vcUblgMediaHeadActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcUblgMediaSearch {
      min-width: min(320px, 100%);
    }

    .vcUblgMediaBody {
      padding: 18px 20px 20px;
      overflow: auto;
      display: grid;
      gap: 14px;
      align-content: start;
    }

    .vcUblgMediaNotice {
      padding: 12px 14px;
      border: 1px dashed #cfe1f5;
      border-radius: 14px;
      background: #f8fbff;
      color: #47627c;
      font-size: 12px;
      line-height: 1.7;
    }

    .vcUblgMediaGrid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 14px;
    }

    .vcUblgMediaCard {
      padding: 10px;
      border: 1px solid #dbe6f1;
      border-radius: 18px;
      background: #ffffff;
      display: grid;
      gap: 10px;
      text-align: left;
      cursor: pointer;
      transition: 0.18s ease;
    }

    .vcUblgMediaCard:hover,
    .vcUblgMediaCard.is-active {
      border-color: rgba(14, 165, 233, 0.38);
      box-shadow: 0 16px 28px rgba(15, 23, 42, 0.08);
      transform: translateY(-1px);
    }

    .vcUblgMediaThumb {
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      aspect-ratio: 1 / 0.72;
      border-radius: 14px;
      overflow: hidden;
      background: linear-gradient(180deg, #edf5fd 0%, #e5eef8 100%);
      border: 1px solid #e2ebf5;
    }

    .vcUblgMediaThumbImg {
      width: 100%;
      height: 100%;
      display: block;
      object-fit: cover;
      object-position: center;
    }

    .vcUblgMediaName {
      margin: 0;
      color: #0f172a;
      font-size: 12px;
      font-weight: 700;
      line-height: 1.55;
      word-break: break-word;
    }

    .vcUblgMediaCardMeta {
      margin: 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcUblgFaqList {
      display: grid;
      gap: 14px;
    }

    .vcUblgFaqCard {
      padding: 14px;
      border: 1px solid #dbe6f1;
      border-radius: 18px;
      background: #ffffff;
      display: grid;
      gap: 12px;
    }

    .vcUblgFaqCardHead {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcUblgFaqIndex {
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
      line-height: 1.4;
    }

    .vcUblgInfoNote {
      padding: 12px 14px;
      border: 1px solid #d7e4ef;
      border-radius: 14px;
      background: #f8fbff;
      color: #47627c;
      font-size: 12px;
      line-height: 1.7;
    }

    .vcUblgPreviewCard {
      padding: 18px;
      display: grid;
      gap: 12px;
      align-content: start;
      align-self: start;
      min-height: 0;
    }

    .vcUblgSearchSnippet {
      display: grid;
      gap: 8px;
      align-content: start;
    }

    .vcUblgSeoTitle {
      margin: 0;
      color: #1a0dab;
      font-size: 20px;
      line-height: 1.35;
      font-weight: 500;
    }

    .vcUblgSeoUrl {
      margin: 0;
      color: #0a7a2f;
      font-size: 13px;
      line-height: 1.5;
      word-break: break-word;
    }

    .vcUblgSeoDescription {
      color: #4b5563;
      font-size: 13px;
      line-height: 1.7;
      margin: 0;
    }

    .vcUblgSocialCard {
      overflow: hidden;
      border: 1px solid #dbe6f1;
      border-radius: 18px;
      background: #ffffff;
    }

    .vcUblgSocialImage {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      aspect-ratio: 1.91 / 1;
      padding: 16px;
      background: linear-gradient(180deg, #f8fbff 0%, #eef4fb 100%);
    }

    .vcUblgSocialImage::before {
      content: "Social image preview";
      color: #94a3b8;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcUblgSocialImage.has-image::before {
      display: none;
    }

    .vcUblgSocialBody {
      padding: 14px;
      display: grid;
      gap: 6px;
    }

    .vcUblgSocialTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 700;
      line-height: 1.45;
    }

    .vcUblgSocialText {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.7;
    }

    .vcUblgEmpty {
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

    .vcUblgSwalPopup {
      width: min(28rem, calc(100vw - 24px));
      border-radius: 18px;
      padding: 1.1rem;
    }

    .vcUblgSwalTitle {
      font-size: 18px;
      line-height: 1.3;
      font-weight: 700;
    }

    .vcUblgSwalText {
      font-size: 13px;
      line-height: 1.6;
    }

    .vcUblgSwalBtn {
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

    .vcUblgSwalBtn.swal-cancel {
      background: #64748b;
    }

    .vcUblgSwalBtn.swal-confirm {
      background: #0d6efd;
    }

    .vcUblgHidden {
      display: none !important;
    }

    @media (max-width: 1399px) {
      .vcUblgLibraryPanel {
        grid-template-columns: minmax(0, 1fr);
        grid-template-areas:
          "intro"
          "filters"
          "stats"
          "posts";
      }

      .vcUblgLibraryStats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 899px) {
      .vcUblgGrid,
      .vcUblgStats,
      .vcUblgLibraryStats,
      .vcUblgLibraryFilters .vcUblgListFilters {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcUblgMediaGrid {
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      }
    }

    @media (max-width: 767px) {
      .vcUblgToolbar,
      .vcUblgHeroActions,
      .vcUblgPostTools,
      .vcUblgEditorTools,
      .vcUblgInlineActions,
      .vcUblgListFilters {
        width: 100%;
      }

      .vcUblgBtn {
        width: 100%;
      }

      .vcUblgPickerRow,
      .vcUblgMediaHeadActions {
        width: 100%;
      }

      .vcUblgToolBtn {
        flex: 1 1 calc(33.333% - 10px);
      }

      .vcUblgPostList--rail {
        grid-auto-columns: minmax(260px, 88vw);
      }

      .vcUblgMediaModal {
        padding: 12px;
      }

      .vcUblgMediaDialog {
        max-height: calc(100vh - 24px);
      }

      .vcUblgMediaBody {
        padding: 14px;
      }

      .vcUblgMediaSearch {
        min-width: 0;
      }
    }
  </style>
</head>

<body class="vcUblgPage">
  <div class="container-scroller">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcUblgShell">
            <div class="vcUblgTop">
              <div>
                <h1 class="vcUblgTitle">Blog Studio</h1>
                <p class="vcUblgCopy">Write, review, schedule, and publish blog posts from one simple screen. Images, FAQs, SEO defaults, and social previews are handled here with editable auto-fill support.</p>
              </div>

              <div class="vcUblgHeroActions">
                <div class="vcUblgToolbar">
                  <button type="button" class="vcUblgBtn" id="vcUblgReloadBtn">
                    <svg viewBox="0 0 24 24" class="vcUblgBtnIcon" aria-hidden="true">
                      <path d="M3 7v6h6"></path>
                      <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                    </svg>
                    Reload
                  </button>
                  <a href="ablg.php" class="vcUblgBtn">
                    <svg viewBox="0 0 24 24" class="vcUblgBtnIcon" aria-hidden="true">
                      <path d="M4 6h16"></path>
                      <path d="M4 12h16"></path>
                      <path d="M4 18h16"></path>
                    </svg>
                    Manage Blogs
                  </a>
                  <button type="button" class="vcUblgBtn btn btn-info" id="vcUblgNewBtn">
                    <svg viewBox="0 0 24 24" class="vcUblgBtnIcon" aria-hidden="true">
                      <path d="M12 5v14"></path>
                      <path d="M5 12h14"></path>
                    </svg>
                    New Post
                  </button>
                  <button type="button" class="vcUblgBtn btn btn-warning" id="vcUblgSaveDraftBtn">
                    <svg viewBox="0 0 24 24" class="vcUblgBtnIcon" aria-hidden="true">
                      <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"></path>
                      <path d="M17 21v-8H7v8"></path>
                      <path d="M7 3v5h8"></path>
                    </svg>
                    Save Draft
                  </button>
                  <button type="button" class="vcUblgBtn btn btn-success" id="vcUblgPublishBtn">
                    <svg viewBox="0 0 24 24" class="vcUblgBtnIcon" aria-hidden="true">
                      <path d="M12 3v12"></path>
                      <path d="m17 10-5 5-5-5"></path>
                      <path d="M5 21h14"></path>
                    </svg>
                    Publish
                  </button>
                  <button type="button" class="vcUblgBtn btn btn-primary" id="vcUblgScheduleBtn">
                    <svg viewBox="0 0 24 24" class="vcUblgBtnIcon" aria-hidden="true">
                      <circle cx="12" cy="12" r="9"></circle>
                      <path d="M12 7v5l3 3"></path>
                    </svg>
                    Schedule
                  </button>
                </div>
              </div>
            </div>

            <section class="vcUblgMain">
              <div class="vcUblgEditorPanel vcUblgEditorPanel--full">
                <div class="vcUblgPanelHead">
                  <div>
                    <h2 class="vcUblgPanelTitle" id="vcUblgEditorTitle">New Blog Post</h2>
                    <p class="vcUblgPanelCopy" id="vcUblgEditorMeta">Start writing a new article, save it as a draft, and publish or schedule it when the SEO details are ready.</p>
                  </div>

                  <div class="vcUblgPostTools">
                    <button type="button" class="vcUblgBtn btn btn-danger" id="vcUblgArchiveBtn" disabled>Archive</button>
                  </div>
                </div>

                <div class="vcUblgInfoNote">Quick flow: add the title and content first, choose the featured image next, review the auto-filled search and social details, then publish or schedule the post.</div>

                <section class="vcUblgSection">
                  <div class="vcUblgGrid">
                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgTitleInput">Post Title</label>
                      <input type="text" class="vcUblgInput" id="vcUblgTitleInput" placeholder="Enter the article headline">
                      <p class="vcUblgCounter" id="vcUblgTitleCounter">0 / 255</p>
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgSlugInput">Slug</label>
                      <input type="text" class="vcUblgInput" id="vcUblgSlugInput" placeholder="article-slug">
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgPermalinkInput">Permalink Path</label>
                      <input type="text" class="vcUblgInput" id="vcUblgPermalinkInput" placeholder="/blog/article-slug">
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgCategoryInput">Category</label>
                      <input type="text" class="vcUblgInput" id="vcUblgCategoryInput" placeholder="Strategy">
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgTagsInput">Tags</label>
                      <input type="text" class="vcUblgInput" id="vcUblgTagsInput" placeholder="seo, finance, marketing">
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgAuthorInput">Author</label>
                      <input type="text" class="vcUblgInput" id="vcUblgAuthorInput" placeholder="Admin">
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgStatusInput">Status</label>
                      <select class="vcUblgSelect" id="vcUblgStatusInput">
                        <option value="draft">Draft</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="published">Published</option>
                        <option value="archived">Archived</option>
                      </select>
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgScheduleInput">Schedule Date &amp; Time</label>
                      <input type="datetime-local" class="vcUblgInput" id="vcUblgScheduleInput">
                      <p class="vcUblgHint">Used only when status is set to scheduled.</p>
                    </div>
                  </div>
                </section>

                <section class="vcUblgSection">
                  <div class="vcUblgSectionHead">
                    <div>
                      <h3 class="vcUblgSectionTitle">Content Studio</h3>
                      <p class="vcUblgSectionCopy">Use the visual editor for fast drafting, quotations, links, headings, lists, and inline images. Switch to source view whenever you need direct HTML control.</p>
                    </div>
                    <div class="vcUblgInlineActions">
                      <button type="button" class="vcUblgBtn" id="vcUblgUploadImageBtn">Upload Image</button>
                      <button type="button" class="vcUblgBtn" id="vcUblgToggleSourceBtn">HTML Source</button>
                    </div>
                  </div>

                  <div class="vcUblgEditorShell">
                    <div class="vcUblgEditorTools" id="vcUblgEditorTools">
                      <button type="button" class="vcUblgToolBtn" data-command="bold"><strong>B</strong></button>
                      <button type="button" class="vcUblgToolBtn" data-command="italic"><em>I</em></button>
                      <button type="button" class="vcUblgToolBtn" data-block="p">P</button>
                      <button type="button" class="vcUblgToolBtn" data-block="h2">H2</button>
                      <button type="button" class="vcUblgToolBtn" data-block="h3">H3</button>
                      <button type="button" class="vcUblgToolBtn" data-command="insertUnorderedList">UL</button>
                      <button type="button" class="vcUblgToolBtn" data-command="insertOrderedList">OL</button>
                      <button type="button" class="vcUblgToolBtn" data-action="quote">Quote</button>
                      <button type="button" class="vcUblgToolBtn" data-action="link">Link</button>
                      <button type="button" class="vcUblgToolBtn" data-action="image">Image</button>
                      <button type="button" class="vcUblgToolBtn" data-action="divider">HR</button>
                      <button type="button" class="vcUblgToolBtn" data-action="clear">Clear</button>
                    </div>

                    <div class="vcUblgEditorCanvas" id="vcUblgEditorCanvas" contenteditable="true" data-placeholder="Write your blog content here. Use the toolbar above for headings, quotes, lists, and media."></div>
                    <textarea class="vcUblgTextarea vcUblgTextarea--source" id="vcUblgSourceInput" spellcheck="false"></textarea>
                  </div>

                  <p class="vcUblgMeta" id="vcUblgContentMeta">Words: 0 | Reading time: 1 min | Last editor mode: visual</p>
                </section>

                <section class="vcUblgSection">
                  <div class="vcUblgSectionHead">
                    <div>
                      <h3 class="vcUblgSectionTitle">Media &amp; Excerpt</h3>
                      <p class="vcUblgSectionCopy">Set the featured image, alt text, article excerpt, and social image defaults from one place.</p>
                    </div>
                  </div>

                  <div class="vcUblgGrid">
                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgFeaturedImageInput">Featured Image</label>
                      <div class="vcUblgPickerRow">
                        <input type="text" class="vcUblgInput vcUblgInput--picker" id="vcUblgFeaturedImageInput" placeholder="Select from /assets/img/blog/" readonly>
                        <button type="button" class="vcUblgBtn" id="vcUblgFeaturedImagePickBtn">Choose Image</button>
                        <button type="button" class="vcUblgBtn" id="vcUblgFeaturedImageClearBtn">Clear</button>
                      </div>
                      <p class="vcUblgHint">Select blog media directly from <code>/assets/img/blog/</code>.</p>
                    </div>

                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgFeaturedAltInput">Featured Image Alt Text</label>
                      <input type="text" class="vcUblgInput" id="vcUblgFeaturedAltInput" placeholder="Describe the featured image">
                    </div>

                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgExcerptInput">Excerpt</label>
                      <textarea class="vcUblgTextarea" id="vcUblgExcerptInput" rows="4" placeholder="Short article summary for cards, previews, and meta descriptions"></textarea>
                      <p class="vcUblgCounter" id="vcUblgExcerptCounter">0 / 320</p>
                    </div>

                    <div class="vcUblgField is-full">
                      <div class="vcUblgImagePreview" id="vcUblgImagePreview">
                        <img src="" alt="" class="vcUblgImagePreviewImg" id="vcUblgImagePreviewImg">
                      </div>
                    </div>
                  </div>
                </section>

                <section class="vcUblgSection">
                  <div class="vcUblgSectionHead">
                    <div>
                      <h3 class="vcUblgSectionTitle">Search &amp; Social Settings</h3>
                      <p class="vcUblgSectionCopy">Title, permalink, featured image, and your organization profile are used to auto-fill these fields. You can edit anything manually.</p>
                    </div>
                    <div class="vcUblgInlineActions">
                      <button type="button" class="vcUblgBtn" id="vcUblgUseDefaultsBtn">Refresh Auto Defaults</button>
                    </div>
                  </div>

                  <div class="vcUblgInfoNote">Canonical URL and structured data are generated automatically from the post permalink plus your organization profile. Override them only when you need a custom value.</div>

                  <div class="vcUblgGrid">
                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgSeoTitleInput">SEO Title</label>
                      <input type="text" class="vcUblgInput" id="vcUblgSeoTitleInput" placeholder="Optimized title tag">
                      <p class="vcUblgCounter" id="vcUblgSeoTitleCounter">0 / 70</p>
                    </div>

                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgSeoDescriptionInput">SEO Description</label>
                      <textarea class="vcUblgTextarea" id="vcUblgSeoDescriptionInput" rows="4" placeholder="Meta description for search results"></textarea>
                      <p class="vcUblgCounter" id="vcUblgSeoDescriptionCounter">0 / 160</p>
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgSeoKeywordsInput">Keywords</label>
                      <input type="text" class="vcUblgInput" id="vcUblgSeoKeywordsInput" placeholder="keyword one, keyword two">
                    </div>

                    <div class="vcUblgField">
                      <label class="vcUblgLabel" for="vcUblgRobotsInput">Meta Robots</label>
                      <select class="vcUblgSelect" id="vcUblgRobotsInput">
                        <option value="index,follow">index,follow</option>
                        <option value="noindex,follow">noindex,follow</option>
                        <option value="index,nofollow">index,nofollow</option>
                        <option value="noindex,nofollow">noindex,nofollow</option>
                      </select>
                    </div>

                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgCanonicalInput">Canonical URL (Auto-filled)</label>
                      <input type="text" class="vcUblgInput" id="vcUblgCanonicalInput" placeholder="https://highhopesptenielts.com.au//blog/article-slug">
                      <p class="vcUblgHint">This follows the blog URL automatically until you override it.</p>
                    </div>

                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgOgTitleInput">OG Title</label>
                      <input type="text" class="vcUblgInput" id="vcUblgOgTitleInput" placeholder="Social sharing title">
                    </div>

                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgOgDescriptionInput">OG Description</label>
                      <textarea class="vcUblgTextarea" id="vcUblgOgDescriptionInput" rows="4" placeholder="Social sharing description"></textarea>
                    </div>

                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgOgImageInput">OG Image</label>
                      <div class="vcUblgPickerRow">
                        <input type="text" class="vcUblgInput vcUblgInput--picker" id="vcUblgOgImageInput" placeholder="Select from /assets/img/blog/" readonly>
                        <button type="button" class="vcUblgBtn" id="vcUblgOgImagePickBtn">Choose Image</button>
                        <button type="button" class="vcUblgBtn" id="vcUblgOgImageClearBtn">Clear</button>
                      </div>
                    </div>

                    <div class="vcUblgField is-full">
                      <label class="vcUblgLabel" for="vcUblgSchemaInput">Structured Data (Auto-filled)</label>
                      <textarea class="vcUblgTextarea" id="vcUblgSchemaInput" rows="6" spellcheck="false" placeholder='{"@context":"https://schema.org","@type":"BlogPosting"}'></textarea>
                      <p class="vcUblgHint">A blog schema is created automatically with your organization details and FAQ data.</p>
                    </div>
                  </div>
                </section>

                <section class="vcUblgSection">
                  <div class="vcUblgSectionHead">
                    <div>
                      <h3 class="vcUblgSectionTitle">Blog FAQs</h3>
                      <p class="vcUblgSectionCopy">Add multiple question and answer pairs. These FAQs will be appended automatically at the end of the blog content.</p>
                    </div>
                    <div class="vcUblgInlineActions">
                      <button type="button" class="vcUblgBtn" id="vcUblgAddFaqBtn">Add FAQ</button>
                    </div>
                  </div>

                  <p class="vcUblgMeta" id="vcUblgFaqCounter">0 FAQs added</p>
                  <div class="vcUblgFaqList" id="vcUblgFaqList">
                    <p class="vcUblgEmpty">No FAQs added yet.</p>
                  </div>
                </section>

                <section class="vcUblgGrid">
                  <section class="vcUblgPreviewCard">
                    <div class="vcUblgPreviewMeta">
                      <h3 class="vcUblgSectionTitle">Search Preview</h3>
                      <span class="vcUblgBadge is-published" id="vcUblgStatusBadge">Draft</span>
                    </div>
                    <div class="vcUblgSearchSnippet">
                      <p class="vcUblgSeoTitle" id="vcUblgSeoPreviewTitle">Example title preview</p>
                      <p class="vcUblgSeoUrl" id="vcUblgSeoPreviewUrl">https://example.com/blog/example-slug</p>
                      <p class="vcUblgSeoDescription" id="vcUblgSeoPreviewDescription">Your search snippet description will appear here as you edit the post details.</p>
                    </div>
                  </section>

                  <section class="vcUblgPreviewCard">
                    <div class="vcUblgPreviewMeta">
                      <h3 class="vcUblgSectionTitle">Social Preview</h3>
                      <span class="vcUblgMeta" id="vcUblgPublishMeta">Not published yet</span>
                    </div>
                    <div class="vcUblgSocialCard">
                      <div class="vcUblgSocialImage" id="vcUblgSocialImage">
                        <img src="" alt="" class="vcUblgSocialImageImg" id="vcUblgSocialImageImg">
                      </div>
                      <div class="vcUblgSocialBody">
                        <p class="vcUblgSocialTitle" id="vcUblgSocialTitle">Open Graph title preview</p>
                        <p class="vcUblgSocialText" id="vcUblgSocialDescription">Open Graph description preview will appear here.</p>
                        <p class="vcUblgSocialText" id="vcUblgSocialUrl">example.com/blog/example-slug</p>
                      </div>
                    </div>
                  </section>
                </section>
              </div>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <div class="vcUblgMediaModal" id="vcUblgMediaModal" hidden>
    <div class="vcUblgMediaDialog" role="dialog" aria-modal="true" aria-labelledby="vcUblgMediaTitle">
      <div class="vcUblgMediaHead">
        <div>
          <h3 class="vcUblgMediaTitle" id="vcUblgMediaTitle">Blog Media Library</h3>
          <p class="vcUblgMediaCopy" id="vcUblgMediaCopy">Select an image from the blog folder.</p>
          <p class="vcUblgMediaMeta" id="vcUblgMediaMeta">Folder: /assets/img/blog/</p>
        </div>
        <div class="vcUblgMediaHeadActions">
          <input type="text" class="vcUblgInput vcUblgMediaSearch" id="vcUblgMediaSearch" placeholder="Search image by file name">
          <button type="button" class="vcUblgBtn" id="vcUblgMediaUploadBtn">Upload to Blog Folder</button>
          <button type="button" class="vcUblgBtn" id="vcUblgMediaRefreshBtn">Refresh</button>
          <button type="button" class="vcUblgBtn" id="vcUblgMediaCloseBtn">Close</button>
        </div>
      </div>
      <div class="vcUblgMediaBody">
        <div class="vcUblgMediaNotice" id="vcUblgMediaNotice">Loading blog images...</div>
        <div class="vcUblgMediaGrid" id="vcUblgMediaGrid"></div>
      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    (function () {
      const reloadButton = document.getElementById('vcUblgReloadBtn');
      const newButton = document.getElementById('vcUblgNewBtn');
      const saveDraftButton = document.getElementById('vcUblgSaveDraftBtn');
      const publishButton = document.getElementById('vcUblgPublishBtn');
      const scheduleButton = document.getElementById('vcUblgScheduleBtn');
      const archiveButton = document.getElementById('vcUblgArchiveBtn');
      const editorTitle = document.getElementById('vcUblgEditorTitle');
      const editorMeta = document.getElementById('vcUblgEditorMeta');
      const titleInput = document.getElementById('vcUblgTitleInput');
      const slugInput = document.getElementById('vcUblgSlugInput');
      const permalinkInput = document.getElementById('vcUblgPermalinkInput');
      const categoryInput = document.getElementById('vcUblgCategoryInput');
      const tagsInput = document.getElementById('vcUblgTagsInput');
      const authorInput = document.getElementById('vcUblgAuthorInput');
      const statusInput = document.getElementById('vcUblgStatusInput');
      const scheduleInput = document.getElementById('vcUblgScheduleInput');
      const uploadImageButton = document.getElementById('vcUblgUploadImageBtn');
      const toggleSourceButton = document.getElementById('vcUblgToggleSourceBtn');
      const editorTools = document.getElementById('vcUblgEditorTools');
      const editorCanvas = document.getElementById('vcUblgEditorCanvas');
      const sourceInput = document.getElementById('vcUblgSourceInput');
      const contentMeta = document.getElementById('vcUblgContentMeta');
      const faqList = document.getElementById('vcUblgFaqList');
      const faqCounter = document.getElementById('vcUblgFaqCounter');
      const addFaqButton = document.getElementById('vcUblgAddFaqBtn');
      const featuredImageInput = document.getElementById('vcUblgFeaturedImageInput');
      const featuredImagePickButton = document.getElementById('vcUblgFeaturedImagePickBtn');
      const featuredImageClearButton = document.getElementById('vcUblgFeaturedImageClearBtn');
      const featuredAltInput = document.getElementById('vcUblgFeaturedAltInput');
      const excerptInput = document.getElementById('vcUblgExcerptInput');
      const imagePreview = document.getElementById('vcUblgImagePreview');
      const imagePreviewImg = document.getElementById('vcUblgImagePreviewImg');
      const seoTitleInput = document.getElementById('vcUblgSeoTitleInput');
      const seoDescriptionInput = document.getElementById('vcUblgSeoDescriptionInput');
      const seoKeywordsInput = document.getElementById('vcUblgSeoKeywordsInput');
      const robotsInput = document.getElementById('vcUblgRobotsInput');
      const canonicalInput = document.getElementById('vcUblgCanonicalInput');
      const ogTitleInput = document.getElementById('vcUblgOgTitleInput');
      const ogDescriptionInput = document.getElementById('vcUblgOgDescriptionInput');
      const ogImageInput = document.getElementById('vcUblgOgImageInput');
      const ogImagePickButton = document.getElementById('vcUblgOgImagePickBtn');
      const ogImageClearButton = document.getElementById('vcUblgOgImageClearBtn');
      const schemaInput = document.getElementById('vcUblgSchemaInput');
      const useDefaultsButton = document.getElementById('vcUblgUseDefaultsBtn');
      const seoPreviewTitle = document.getElementById('vcUblgSeoPreviewTitle');
      const seoPreviewUrl = document.getElementById('vcUblgSeoPreviewUrl');
      const seoPreviewDescription = document.getElementById('vcUblgSeoPreviewDescription');
      const socialImage = document.getElementById('vcUblgSocialImage');
      const socialImageImg = document.getElementById('vcUblgSocialImageImg');
      const socialTitle = document.getElementById('vcUblgSocialTitle');
      const socialDescription = document.getElementById('vcUblgSocialDescription');
      const socialUrl = document.getElementById('vcUblgSocialUrl');
      const statusBadge = document.getElementById('vcUblgStatusBadge');
      const publishMeta = document.getElementById('vcUblgPublishMeta');
      const titleCounter = document.getElementById('vcUblgTitleCounter');
      const excerptCounter = document.getElementById('vcUblgExcerptCounter');
      const seoTitleCounter = document.getElementById('vcUblgSeoTitleCounter');
      const seoDescriptionCounter = document.getElementById('vcUblgSeoDescriptionCounter');
      const mediaModal = document.getElementById('vcUblgMediaModal');
      const mediaTitle = document.getElementById('vcUblgMediaTitle');
      const mediaCopy = document.getElementById('vcUblgMediaCopy');
      const mediaMeta = document.getElementById('vcUblgMediaMeta');
      const mediaSearch = document.getElementById('vcUblgMediaSearch');
      const mediaUploadButton = document.getElementById('vcUblgMediaUploadBtn');
      const mediaRefreshButton = document.getElementById('vcUblgMediaRefreshBtn');
      const mediaCloseButton = document.getElementById('vcUblgMediaCloseBtn');
      const mediaNotice = document.getElementById('vcUblgMediaNotice');
      const mediaGrid = document.getElementById('vcUblgMediaGrid');
      const initialPostId = Number(new URLSearchParams(window.location.search).get('post_id') || 0);

      const uploadInput = document.createElement('input');
      uploadInput.type = 'file';
      uploadInput.accept = '.jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif';
      uploadInput.className = 'vcUblgHidden';
      document.body.appendChild(uploadInput);

      if (imagePreviewImg) {
        imagePreviewImg.addEventListener('error', function () {
          imagePreview.classList.remove('has-image');
          imagePreviewImg.removeAttribute('src');
        });
      }

      if (socialImageImg) {
        socialImageImg.addEventListener('error', function () {
          socialImage.classList.remove('has-image');
          socialImageImg.removeAttribute('src');
        });
      }

      const state = {
        loading: false,
        saving: false,
        uploading: false,
        posts: [],
        stats: null,
        activePost: null,
        defaultPost: null,
        orgProfile: {},
        siteUrl: '',
        publicSiteUrl: '',
        uploadBaseUrl: '',
        uploadMax: 0,
        editorMode: 'visual',
        slugTouched: false,
        canonicalTouched: false,
        schemaTouched: false,
        savedSelection: null,
        mediaLibrary: [],
        mediaLoaded: false,
        mediaLoading: false,
        mediaTarget: '',
        mediaFolder: '/assets/img/blog/',
        uploadIntent: 'general'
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
          return Promise.resolve({ isConfirmed: false });
        }

        return window.Swal.fire(Object.assign({
          width: '28rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcUblgSwalPopup',
            title: 'vcUblgSwalTitle',
            htmlContainer: 'vcUblgSwalText',
            confirmButton: 'vcUblgSwalBtn swal-confirm',
            cancelButton: 'vcUblgSwalBtn swal-cancel'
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

      function updateEditorUrl(postId) {
        const url = new URL(window.location.href);
        url.search = '';

        if (Number(postId || 0) > 0) {
          url.searchParams.set('post_id', String(Number(postId)));
        }

        window.history.replaceState({}, '', url.toString());
      }

      function normalizeText(value) {
        return String(value || '').replace(/\r\n?/g, '\n').trim();
      }

      function slugify(value) {
        return String(value || '')
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-+|-+$/g, '')
          .replace(/-{2,}/g, '-');
      }

      function stripHtml(value) {
        const tmp = document.createElement('div');
        tmp.innerHTML = String(value || '');
        return (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
      }

      function excerptFromText(value, limit) {
        const text = stripHtml(value);
        if (text.length <= limit) {
          return text;
        }

        return text.slice(0, Math.max(0, limit - 3)).trim() + '...';
      }

      function wordCount(value) {
        const text = stripHtml(value);
        if (text === '') {
          return 0;
        }

        return text.split(/\s+/).filter(Boolean).length;
      }

      function readingTime(value) {
        return Math.max(1, Math.ceil(wordCount(value) / 220));
      }

      function safeUrl(value) {
        let raw = String(value || '').trim();
        if (raw === '') {
          return '';
        }

        if (/echoes/i.test(raw)) {
          raw = raw.replace(/https?:\/\/[^\/]*echoes[^\/]*\//i, 'https://unikocapital.com.au/');
        }

        if (/^https?:\/\//i.test(raw)) {
          return raw;
        }

        if (raw.charAt(0) === '/' && state.siteUrl) {
          return state.siteUrl.replace(/\/+$/, '') + raw;
        }

        return raw;
      }

      function safePublicUrl(value) {
        let raw = String(value || '').trim();
        if (raw === '') {
          return '';
        }

        if (/echoes/i.test(raw)) {
          raw = raw.replace(/https?:\/\/[^\/]*echoes[^\/]*\//i, 'https://highhopesptenielts.com.au//');
        }

        if (state.siteUrl && state.siteUrl.indexOf('echoes') !== -1) {
          state.siteUrl = 'https://highhopesptenielts.com.au/';
        }
        if (state.publicSiteUrl && state.publicSiteUrl.indexOf('echoes') !== -1) {
          state.publicSiteUrl = 'https://highhopesptenielts.com.au/';
        }

        const base = state.publicSiteUrl || state.siteUrl || 'https://highhopesptenielts.com.au/';

        if (/^https?:\/\//i.test(raw)) {
          try {
            const urlObj = new URL(raw);
            if (urlObj.pathname.indexOf('/blog') === 0 || urlObj.hostname.indexOf('echoes') !== -1) {
              const baseObj = new URL(base);
              urlObj.protocol = baseObj.protocol;
              urlObj.host = baseObj.host;
              return urlObj.toString();
            }
          } catch (e) {}
          return raw;
        }

        if (raw.charAt(0) === '/') {
          return base.replace(/\/+$/, '') + raw;
        }

        return raw;
      }

      function resolvePreviewImageUrl(value) {
        const normalized = safeUrl(value);
        const uploadBase = String(state.uploadBaseUrl || '').replace(/\/+$/, '');
        if (normalized === '' || uploadBase === '') {
          return normalized;
        }

        const match = normalized.match(/\/assets\/img\/blog\/([^?#]+)(\?[^#]*)?$/i);
        if (!match) {
          return normalized;
        }

        return uploadBase + '/' + String(match[1] || '').replace(/^\/+/, '') + (match[2] || '');
      }

      function formatFileSize(size) {
        const value = Number(size || 0);
        if (value <= 0) {
          return '0 KB';
        }

        if (value >= 1024 * 1024) {
          return (value / (1024 * 1024)).toFixed(2) + ' MB';
        }

        return Math.max(1, Math.round(value / 1024)) + ' KB';
      }

      function splitCommaValues(value) {
        return String(value || '')
          .split(/[,\n]+/)
          .map(function (part) {
            return normalizeText(part);
          })
          .filter(Boolean);
      }

      function isoDateValue(value) {
        const raw = normalizeText(value).replace(' ', 'T');
        if (raw === '') {
          return '';
        }

        const date = new Date(raw);
        if (Number.isNaN(date.getTime())) {
          return '';
        }

        return date.toISOString();
      }

      function safeJsonStringify(value) {
        try {
          return JSON.stringify(value, null, 2);
        } catch (error) {
          return '';
        }
      }

      function buildAutoSchemaObject() {
        const html = state.editorMode === 'source' ? sourceInput.value : editorCanvas.innerHTML;
        const postTitle = normalizeText(titleInput.value) || 'Untitled blog post';
        const excerpt = normalizeText(excerptInput.value) || excerptFromText(html, 220);
        const seoTitle = normalizeText(seoTitleInput.value) || postTitle;
        const seoDescription = normalizeText(seoDescriptionInput.value) || excerptFromText(excerpt || html, 160);
        const canonicalUrl = normalizeText(canonicalInput.value) || currentPublicUrl();
        const organizationName = normalizeText(state.orgProfile.organization_name || state.orgProfile.site_name || 'High Hopes PTE & IELTS')
          .replace(/Echoes Global Education/gi, 'High Hopes PTE & IELTS')
          .replace(/Uniko Capital/gi, 'High Hopes PTE & IELTS')
          .replace(/Echoes/gi, 'High Hopes PTE & IELTS');
        const siteName = normalizeText(state.orgProfile.site_name || organizationName)
          .replace(/Echoes Global Education/gi, 'High Hopes PTE & IELTS')
          .replace(/Uniko Capital/gi, 'High Hopes PTE & IELTS')
          .replace(/Echoes/gi, 'High Hopes PTE & IELTS');
        const logoUrl = safeUrl(state.orgProfile.logo_url || '')
          .replace(/echoesglobaleducation\.com/gi, 'highhopesptenielts.shreeka.com')
          .replace(/unikocapital\.com\.au/gi, 'highhopesptenielts.shreeka.com');
        const featuredUrl = safeUrl(featuredImageInput.value || ogImageInput.value || state.orgProfile.cover_image_url || '')
          .replace(/echoesglobaleducation\.com/gi, 'highhopesptenielts.shreeka.com')
          .replace(/unikocapital\.com\.au/gi, 'highhopesptenielts.shreeka.com');
        const keywords = splitCommaValues(tagsInput.value || seoKeywordsInput.value).join(', ');
        const faqItems = faqItemsFromDom().filter(function (item) {
          return normalizeText(item && item.question) !== '' && normalizeText(item && item.answer) !== '';
        });
        const schema = {
          '@type': 'BlogPosting',
          headline: seoTitle,
          description: seoDescription,
          url: canonicalUrl,
          mainEntityOfPage: {
            '@type': 'WebPage',
            '@id': canonicalUrl
          },
          author: {
            '@type': 'Person',
            name: normalizeText(authorInput.value) || organizationName
          },
          publisher: {
            '@type': 'Organization',
            name: siteName || organizationName
          },
          articleBody: excerpt
        };

        if (featuredUrl !== '') {
          schema.image = [featuredUrl];
        }
        if (logoUrl !== '') {
          schema.publisher.logo = {
            '@type': 'ImageObject',
            url: logoUrl
          };
        }
        if (normalizeText(categoryInput.value) !== '') {
          schema.articleSection = normalizeText(categoryInput.value);
        }
        if (keywords !== '') {
          schema.keywords = keywords;
        }

        const publishedAt = isoDateValue(
          state.activePost && state.activePost.published_at
            ? state.activePost.published_at
            : (statusInput.value === 'published' ? new Date().toISOString() : '')
        );
        const modifiedAt = isoDateValue(
          state.activePost && state.activePost.updated_at
            ? state.activePost.updated_at
            : new Date().toISOString()
        );

        if (publishedAt !== '') {
          schema.datePublished = publishedAt;
        }
        if (modifiedAt !== '') {
          schema.dateModified = modifiedAt;
        }

        if (!faqItems.length) {
          return Object.assign({ '@context': 'https://schema.org' }, schema);
        }

        return {
          '@context': 'https://schema.org',
          '@graph': [
            schema,
            {
              '@type': 'FAQPage',
              mainEntity: faqItems.map(function (item) {
                return {
                  '@type': 'Question',
                  name: normalizeText(item.question),
                  acceptedAnswer: {
                    '@type': 'Answer',
                    text: normalizeText(item.answer)
                  }
                };
              })
            }
          ]
        };
      }

      function applyAutoDefaults(forceOverwrite) {
        const overwrite = !!forceOverwrite;
        const html = state.editorMode === 'source' ? sourceInput.value : editorCanvas.innerHTML;
        const title = normalizeText(titleInput.value);
        const derivedSlug = slugify(slugInput.value || title);
        const derivedPermalink = normalizeText(permalinkInput.value) || '/blog/' + derivedSlug;
        const previewUrl = safePublicUrl(derivedPermalink);
        const excerpt = normalizeText(excerptInput.value) || excerptFromText(html, 190);
        const defaultImage = featuredImageInput.value.trim() || safeUrl(state.orgProfile.cover_image_url || '');

        if (overwrite || !excerptInput.value.trim()) {
          excerptInput.value = excerpt;
        }
        if (overwrite || !seoTitleInput.value.trim()) {
          seoTitleInput.value = title;
        }
        if (overwrite || !seoDescriptionInput.value.trim()) {
          seoDescriptionInput.value = excerptFromText(excerpt, 160);
        }
        if (overwrite || !canonicalInput.value.trim() || !state.canonicalTouched) {
          canonicalInput.value = previewUrl;
        }
        if (overwrite || !ogTitleInput.value.trim()) {
          ogTitleInput.value = seoTitleInput.value.trim() || title;
        }
        if (overwrite || !ogDescriptionInput.value.trim()) {
          ogDescriptionInput.value = seoDescriptionInput.value.trim() || excerptFromText(excerpt, 160);
        }
        if (overwrite || !ogImageInput.value.trim()) {
          ogImageInput.value = defaultImage;
        }

        const schemaText = safeJsonStringify(buildAutoSchemaObject());
        if (schemaText !== '' && (overwrite || !schemaInput.value.trim() || !state.schemaTouched)) {
          schemaInput.value = schemaText;
        }

        if (overwrite) {
          state.canonicalTouched = false;
          state.schemaTouched = false;
        }
      }

      function mediaTargetDetails(target) {
        switch (String(target || '')) {
          case 'featured':
            return {
              title: 'Select Featured Image',
              copy: 'Choose an image from the blog folder for the featured image field.'
            };
          case 'og':
            return {
              title: 'Select OG Image',
              copy: 'Choose an image from the blog folder for social sharing previews.'
            };
          case 'editor':
            return {
              title: 'Insert Content Image',
              copy: 'Choose an image from the blog folder to insert into the editor.'
            };
          default:
            return {
              title: 'Blog Media Library',
              copy: 'Select an image from the blog folder.'
            };
        }
      }

      function statusBadgeClass(status) {
        switch (String(status || '').toLowerCase()) {
          case 'published':
            return 'is-published';
          case 'scheduled':
            return 'is-scheduled';
          case 'archived':
            return 'is-archived';
          default:
            return 'is-draft';
        }
      }

      function refreshButtons() {
        const busy = state.loading || state.saving || state.uploading;
        const hasPost = !!(state.activePost && Number(state.activePost.id || 0) > 0);
        reloadButton.disabled = busy;
        newButton.disabled = busy;
        saveDraftButton.disabled = busy;
        publishButton.disabled = busy;
        scheduleButton.disabled = busy;
        uploadImageButton.disabled = busy;
        useDefaultsButton.disabled = busy;
        archiveButton.disabled = busy || !hasPost;
      }

      function isMediaModalOpen() {
        return !!(mediaModal && mediaModal.hidden === false);
      }

      function closeMediaModal() {
        if (!mediaModal) {
          return;
        }

        mediaModal.hidden = true;
        state.mediaTarget = '';
      }

      function filteredMediaLibrary() {
        const query = normalizeText(mediaSearch ? mediaSearch.value : '').toLowerCase();
        if (query === '') {
          return state.mediaLibrary.slice();
        }

        return state.mediaLibrary.filter(function (item) {
          const haystack = [
            item.name,
            item.alt,
            item.human_modified_at
          ].join(' ').toLowerCase();

          return haystack.indexOf(query) !== -1;
        });
      }

      function renderMediaLibrary() {
        if (!mediaGrid || !mediaNotice) {
          return;
        }

        if (state.mediaLoading) {
          mediaNotice.textContent = 'Loading images from ' + state.mediaFolder + ' ...';
          mediaGrid.innerHTML = '';
          return;
        }

        const items = filteredMediaLibrary();
        if (!items.length) {
          mediaNotice.textContent = state.mediaLoaded
            ? 'No matching images were found in ' + state.mediaFolder + '. Upload a JPG, PNG, WEBP, or GIF to use it here.'
            : 'No images are available yet in ' + state.mediaFolder + '.';
          mediaGrid.innerHTML = '';
          return;
        }

        mediaNotice.textContent = 'Showing ' + items.length + ' image' + (items.length === 1 ? '' : 's') + ' from ' + state.mediaFolder + '.';
        mediaGrid.innerHTML = items.map(function (item) {
          const previewUrl = resolvePreviewImageUrl(item.url || '');
          const isActive = (state.mediaTarget === 'featured' && String(featuredImageInput.value || '') === String(item.url || ''))
            || (state.mediaTarget === 'og' && String(ogImageInput.value || '') === String(item.url || ''));

          return '' +
            '<button type="button" class="vcUblgMediaCard' + (isActive ? ' is-active' : '') + '" ' +
              'data-media-url="' + escapeHtml(item.url || '') + '" ' +
              'data-media-name="' + escapeHtml(item.name || '') + '" ' +
              'data-media-alt="' + escapeHtml(item.alt || '') + '">' +
              '<span class="vcUblgMediaThumb">' +
                '<img src="' + escapeHtml(previewUrl) + '" alt="' + escapeHtml(item.alt || item.name || 'Blog image') + '" class="vcUblgMediaThumbImg" loading="lazy">' +
              '</span>' +
              '<p class="vcUblgMediaName">' + escapeHtml(item.name || 'Image') + '</p>' +
              '<p class="vcUblgMediaCardMeta">' + escapeHtml(item.human_modified_at || '-') + '</p>' +
              '<p class="vcUblgMediaCardMeta">' + escapeHtml(formatFileSize(item.size || 0)) + '</p>' +
            '</button>';
        }).join('');
      }

      async function loadMediaLibrary(forceReload) {
        if (state.mediaLoading) {
          return;
        }

        if (state.mediaLoaded && !forceReload) {
          renderMediaLibrary();
          return;
        }

        state.mediaLoading = true;
        renderMediaLibrary();

        try {
          const response = await request('media_library');
          const data = response.data || {};
          state.mediaLibrary = Array.isArray(data.images) ? data.images : [];
          state.mediaFolder = String(data.folder || '/assets/img/blog/');
          state.mediaLoaded = true;

          if (mediaMeta) {
            mediaMeta.textContent = 'Folder: ' + state.mediaFolder;
          }
        } catch (error) {
          state.mediaLibrary = [];
          state.mediaLoaded = false;
          mediaNotice.textContent = error.message || 'Media library could not be loaded.';
          mediaGrid.innerHTML = '';
          throw error;
        } finally {
          state.mediaLoading = false;
          renderMediaLibrary();
        }
      }

      function applyMediaSelection(item, target) {
        const mediaItem = item || {};
        const nextTarget = String(target || state.mediaTarget || '');
        const mediaUrl = String(mediaItem.url || '').trim();
        const mediaAlt = String(mediaItem.alt || '').trim();

        if (mediaUrl === '') {
          return;
        }

        if (nextTarget === 'featured') {
          featuredImageInput.value = mediaUrl;
          if (!featuredAltInput.value.trim() && mediaAlt !== '') {
            featuredAltInput.value = mediaAlt;
          }
          applyAutoDefaults(false);
          updatePreviews();
          closeMediaModal();
          return;
        }

        if (nextTarget === 'og') {
          ogImageInput.value = mediaUrl;
          applyAutoDefaults(false);
          updatePreviews();
          closeMediaModal();
          return;
        }

        const html = '<figure><img src="' + escapeHtml(mediaUrl) + '" alt="' + escapeHtml(mediaAlt) + '"></figure><p></p>';
        insertHtmlAtSelection(html);
        closeMediaModal();
      }

      async function openMediaModal(target) {
        if (!mediaModal) {
          return;
        }

        state.mediaTarget = String(target || '');
        const details = mediaTargetDetails(state.mediaTarget);

        if (mediaTitle) {
          mediaTitle.textContent = details.title;
        }
        if (mediaCopy) {
          mediaCopy.textContent = details.copy;
        }
        if (mediaMeta) {
          mediaMeta.textContent = 'Folder: ' + state.mediaFolder;
        }
        if (mediaSearch) {
          mediaSearch.value = '';
        }

        mediaModal.hidden = false;

        try {
          await loadMediaLibrary(false);
        } catch (error) {
          showSwal(error.message || 'Media library could not be loaded.', 'error');
        }
      }

      function saveSelection() {
        if (state.editorMode !== 'visual') {
          return;
        }

        const selection = window.getSelection();
        if (!selection || selection.rangeCount < 1) {
          return;
        }

        const range = selection.getRangeAt(0);
        if (!editorCanvas.contains(range.commonAncestorContainer)) {
          return;
        }

        state.savedSelection = range.cloneRange();
      }

      function restoreSelection() {
        if (state.editorMode !== 'visual' || !state.savedSelection) {
          return;
        }

        const selection = window.getSelection();
        if (!selection) {
          return;
        }

        selection.removeAllRanges();
        selection.addRange(state.savedSelection);
      }

      function syncSourceFromVisual() {
        sourceInput.value = editorCanvas.innerHTML.trim();
      }

      function syncVisualFromSource() {
        editorCanvas.innerHTML = sourceInput.value.trim();
      }

      function setEditorMode(mode) {
        const next = mode === 'source' ? 'source' : 'visual';
        if (state.editorMode === next) {
          return;
        }

        if (next === 'source') {
          syncSourceFromVisual();
          editorCanvas.classList.add('vcUblgHidden');
          sourceInput.style.display = 'block';
          toggleSourceButton.textContent = 'Visual Editor';
          toggleSourceButton.classList.add('btn-primary');
          state.editorMode = 'source';
        } else {
          syncVisualFromSource();
          sourceInput.style.display = 'none';
          editorCanvas.classList.remove('vcUblgHidden');
          toggleSourceButton.textContent = 'HTML Source';
          toggleSourceButton.classList.remove('btn-primary');
          state.editorMode = 'visual';
        }

        updateContentMeta();
      }

      function insertHtmlAtSelection(html) {
        setEditorMode('visual');
        editorCanvas.focus();
        restoreSelection();
        document.execCommand('insertHTML', false, html);
        syncSourceFromVisual();
        applyAutoDefaults(false);
        updateContentMeta();
        updatePreviews();
      }

      function insertLinkAtRange(linkText, linkUrl, range) {
        setEditorMode('visual');
        editorCanvas.focus();

        if (!range || !editorCanvas.contains(range.commonAncestorContainer)) {
          insertHtmlAtSelection('<a href="' + escapeHtml(linkUrl) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(linkText) + '</a>');
          return;
        }

        let rangeNode = range.commonAncestorContainer;
        if (rangeNode && rangeNode.nodeType === Node.TEXT_NODE) {
          rangeNode = rangeNode.parentElement;
        }
        const selectedLink = rangeNode && rangeNode.closest ? rangeNode.closest('a') : null;
        const previousLink = selectedLink && selectedLink.previousElementSibling && selectedLink.previousElementSibling.tagName === 'A' && selectedLink.previousElementSibling.textContent.trim() === ''
          ? selectedLink.previousElementSibling
          : null;
        const existingLink = previousLink || selectedLink;
        if (existingLink && editorCanvas.contains(existingLink)) {
          // A link was already present (for example, a styled CTA button).
          // Update it instead of placing a second <a> inside it.
          existingLink.setAttribute('href', linkUrl);
          existingLink.setAttribute('target', '_blank');
          existingLink.setAttribute('rel', 'noopener noreferrer');

          if (previousLink) {
            existingLink.textContent = linkText;
            selectedLink.remove();
            range.selectNodeContents(existingLink);
            range.collapse(false);
          } else {
            range.deleteContents();
            const textNode = document.createTextNode(linkText);
            range.insertNode(textNode);
            range.setStartAfter(textNode);
            range.collapse(true);
          }

          const existingSelection = window.getSelection();
          if (existingSelection) {
            existingSelection.removeAllRanges();
            existingSelection.addRange(range);
          }
          state.savedSelection = range.cloneRange();
          syncSourceFromVisual();
          applyAutoDefaults(false);
          updateContentMeta();
          updatePreviews();
          return;
        }

        const link = document.createElement('a');
        link.href = linkUrl;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.textContent = linkText;

        range.deleteContents();
        range.insertNode(link);
        range.setStartAfter(link);
        range.collapse(true);

        const selection = window.getSelection();
        if (selection) {
          selection.removeAllRanges();
          selection.addRange(range);
        }
        state.savedSelection = range.cloneRange();
        syncSourceFromVisual();
        applyAutoDefaults(false);
        updateContentMeta();
        updatePreviews();
      }

      function execEditorCommand(command, value) {
        setEditorMode('visual');
        editorCanvas.focus();
        restoreSelection();
        document.execCommand(command, false, value || null);
        syncSourceFromVisual();
        applyAutoDefaults(false);
        updateContentMeta();
        updatePreviews();
      }

      function updateContentMeta() {
        const html = state.editorMode === 'source' ? sourceInput.value : editorCanvas.innerHTML;
        const words = wordCount(html);
        const minutes = Math.max(1, Math.ceil(words / 220));
        contentMeta.textContent = 'Words: ' + words + ' | Reading time: ' + minutes + ' min | Last editor mode: ' + state.editorMode;
      }

      function currentPublicUrl() {
        const canonical = normalizeText(canonicalInput.value);
        if (canonical !== '') {
          return safePublicUrl(canonical);
        }

        const permalink = normalizeText(permalinkInput.value);
        if (permalink !== '') {
          return safePublicUrl(permalink);
        }

        const slug = slugify(slugInput.value || titleInput.value);
        return safePublicUrl('/blog/' + slug);
      }

      function updateCounters() {
        titleCounter.textContent = titleInput.value.length + ' / 255';
        excerptCounter.textContent = excerptInput.value.length + ' / 320';
        seoTitleCounter.textContent = seoTitleInput.value.length + ' / 70';
        seoDescriptionCounter.textContent = seoDescriptionInput.value.length + ' / 160';
      }

      function updateImagePreview() {
        const featuredPreviewUrl = resolvePreviewImageUrl(featuredImageInput.value || ogImageInput.value);
        const socialPreviewUrl = resolvePreviewImageUrl(ogImageInput.value || featuredImageInput.value);
        imagePreview.classList.toggle('has-image', featuredPreviewUrl !== '');
        socialImage.classList.toggle('has-image', socialPreviewUrl !== '');

        if (imagePreviewImg) {
          if (featuredPreviewUrl !== '') {
            imagePreviewImg.src = featuredPreviewUrl;
          } else {
            imagePreviewImg.removeAttribute('src');
          }
          imagePreviewImg.alt = normalizeText(featuredAltInput.value) || normalizeText(titleInput.value) || 'Featured image preview';
        }

        if (socialImageImg) {
          if (socialPreviewUrl !== '') {
            socialImageImg.src = socialPreviewUrl;
          } else {
            socialImageImg.removeAttribute('src');
          }
          socialImageImg.alt = normalizeText(ogTitleInput.value) || normalizeText(titleInput.value) || 'Social image preview';
        }
      }

      function updatePreviews() {
        updateCounters();
        updateContentMeta();
        updateImagePreview();

        const html = state.editorMode === 'source' ? sourceInput.value : editorCanvas.innerHTML;
        const fallbackExcerpt = excerptFromText(excerptInput.value || html, 160);
        const url = currentPublicUrl();
        const title = normalizeText(titleInput.value) || 'Untitled blog post';
        const seoTitle = normalizeText(seoTitleInput.value) || title;
        const seoDescription = normalizeText(seoDescriptionInput.value) || fallbackExcerpt;
        const ogTitle = normalizeText(ogTitleInput.value) || seoTitle;
        const ogDescription = normalizeText(ogDescriptionInput.value) || seoDescription;
        const statusValue = String(statusInput.value || 'draft').toLowerCase();
        const statusText = statusValue.charAt(0).toUpperCase() + statusValue.slice(1);

        seoPreviewTitle.textContent = seoTitle;
        seoPreviewUrl.textContent = url || ((state.publicSiteUrl || state.siteUrl) ? (state.publicSiteUrl || state.siteUrl) + '/blog/example-slug' : '/blog/example-slug');
        seoPreviewDescription.textContent = seoDescription || 'Your search snippet description will appear here as you edit the post details.';
        socialTitle.textContent = ogTitle;
        socialDescription.textContent = ogDescription || 'Open Graph description preview will appear here.';
        socialUrl.textContent = (url || '').replace(/^https?:\/\//i, '') || 'example.com/blog/example-slug';
        statusBadge.textContent = statusText;
        statusBadge.className = 'vcUblgBadge ' + statusBadgeClass(statusValue);

        let publishText = 'Not published yet';
        if (statusValue === 'scheduled' && scheduleInput.value !== '') {
          publishText = 'Scheduled for ' + scheduleInput.value.replace('T', ' ');
        } else if (state.activePost && state.activePost.published_at) {
          publishText = 'Published on ' + state.activePost.human_published_at;
        }
        publishMeta.textContent = publishText;
      }

      function blankPost() {
        return {
          id: 0,
          title: '',
          slug: '',
          permalink_path: '/blog/',
          excerpt: '',
          content_html: '',
          status: 'draft',
          scheduled_at: '',
          published_at: '',
          updated_at: '',
          featured_image: '',
          featured_image_alt: '',
          seo_title: '',
          seo_description: '',
          seo_keywords: '',
          canonical_url: '',
          meta_robots: 'index,follow',
          og_title: '',
          og_description: '',
          og_image: '',
          faq_items: [],
          schema_json: '',
          word_count: 0,
          reading_minutes: 1,
          category_name: '',
          tags_csv: '',
          author_name: 'Admin',
          public_url: ''
        };
      }

      function faqItemsFromDom() {
        if (!faqList) {
          return [];
        }

        return Array.prototype.slice.call(faqList.querySelectorAll('.vcUblgFaqCard')).map(function (card) {
          const questionInput = card.querySelector('[data-faq-question]');
          const answerInput = card.querySelector('[data-faq-answer]');

          return {
            question: questionInput ? questionInput.value : '',
            answer: answerInput ? answerInput.value : ''
          };
        });
      }

      function updateFaqCounter(items) {
        if (!faqCounter) {
          return;
        }

        const count = Array.isArray(items) ? items.filter(function (item) {
          return normalizeText(item && item.question).length > 0 || normalizeText(item && item.answer).length > 0;
        }).length : 0;

        faqCounter.textContent = count + ' FAQ' + (count === 1 ? '' : 's') + ' added';
      }

      function renderFaqItems(items) {
        if (!faqList) {
          return;
        }

        const rows = Array.isArray(items) ? items : [];
        updateFaqCounter(rows);

        if (!rows.length) {
          faqList.innerHTML = '<p class="vcUblgEmpty">No FAQs added yet.</p>';
          return;
        }

        faqList.innerHTML = rows.map(function (item, index) {
          return '' +
            '<article class="vcUblgFaqCard" data-faq-index="' + index + '">' +
              '<div class="vcUblgFaqCardHead">' +
                '<div class="vcUblgFaqIndex">FAQ ' + (index + 1) + '</div>' +
                '<button type="button" class="vcUblgBtn" data-faq-remove="' + index + '">Remove</button>' +
              '</div>' +
              '<div class="vcUblgField">' +
                '<label class="vcUblgLabel">Question</label>' +
                '<input type="text" class="vcUblgInput" data-faq-question placeholder="Enter the question" value="' + escapeHtml(item && item.question ? item.question : '') + '">' +
              '</div>' +
              '<div class="vcUblgField">' +
                '<label class="vcUblgLabel">Answer</label>' +
                '<textarea class="vcUblgTextarea" data-faq-answer rows="4" placeholder="Enter the answer">' + escapeHtml(item && item.answer ? item.answer : '') + '</textarea>' +
              '</div>' +
            '</article>';
        }).join('');
      }

      function setActivePost(post, isNew) {
        const next = Object.assign(blankPost(), post || {});
        state.activePost = next;
        state.slugTouched = !isNew && String(next.slug || '').trim() !== '';

        titleInput.value = next.title || '';
        slugInput.value = next.slug || '';
        permalinkInput.value = next.permalink_path || '/blog/' + (next.slug || '');
        categoryInput.value = next.category_name || '';
        tagsInput.value = next.tags_csv || '';
        authorInput.value = next.author_name || 'Admin';
        statusInput.value = next.status || 'draft';
        scheduleInput.value = next.scheduled_at_local || '';
        featuredImageInput.value = resolvePreviewImageUrl(next.featured_image || '');
        featuredAltInput.value = next.featured_image_alt || '';
        excerptInput.value = next.excerpt || '';
        seoTitleInput.value = next.seo_title || '';
        seoDescriptionInput.value = next.seo_description || '';
        seoKeywordsInput.value = next.seo_keywords || '';
        canonicalInput.value = safePublicUrl(next.canonical_url || '');
        robotsInput.value = next.meta_robots || 'index,follow';
        ogTitleInput.value = next.og_title || '';
        ogDescriptionInput.value = next.og_description || '';
        ogImageInput.value = resolvePreviewImageUrl(safeUrl(next.og_image || ''));
        schemaInput.value = (next.schema_json || '')
          .replace(/https?:\/\/[^\/]*echoes[^\/]*\//gi, 'https://highhopesptenielts.com.au//')
          .replace(/echoesglobaleducation\.com/gi, 'highhopesptenielts.shreeka.com')
          .replace(/unikocapital\.com\.au/gi, 'highhopesptenielts.shreeka.com')
          .replace(/Echoes Global Education/gi, 'High Hopes PTE & IELTS')
          .replace(/Uniko Capital/gi, 'High Hopes PTE & IELTS');
        editorCanvas.innerHTML = next.content_html || '';
        sourceInput.value = next.content_html || '';
        renderFaqItems(Array.isArray(next.faq_items) ? next.faq_items : []);

        const defaultCanonical = safePublicUrl(next.permalink_path || ('/blog/' + (next.slug || '')));
        state.canonicalTouched = !isNew
          && normalizeText(next.canonical_url).length > 0
          && normalizeText(next.canonical_url) !== normalizeText(defaultCanonical);
        state.schemaTouched = !isNew && normalizeText(next.schema_json).length > 0;

        editorTitle.textContent = next.id ? 'Editing: ' + (next.title || 'Untitled post') : 'New Blog Post';
        editorMeta.textContent = next.id
          ? 'Post ID ' + next.id + ' | Last updated: ' + (next.human_updated_at || '-') + ' | Author: ' + (next.author_name || 'Admin')
          : 'Start writing a new article, save it as a draft, and publish or schedule it when the SEO details are ready.';

        setEditorMode('visual');
        updateEditorUrl(next.id || 0);
        applyAutoDefaults(false);
        refreshButtons();
        updatePreviews();
      }

      async function request(action, options) {
        const settings = Object.assign({
          method: 'GET',
          body: null,
          formData: null,
          query: {}
        }, options || {});

        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('action', action);

        Object.keys(settings.query || {}).forEach(function (key) {
          if (settings.query[key] == null || settings.query[key] === '') {
            return;
          }
          url.searchParams.set(key, String(settings.query[key]));
        });

        const fetchOptions = {
          method: settings.method
        };

        if (settings.formData) {
          fetchOptions.body = settings.formData;
        } else if (settings.body) {
          fetchOptions.headers = { 'Content-Type': 'application/json' };
          fetchOptions.body = JSON.stringify(settings.body);
        }

        let response;
        try {
          response = await fetch(url.toString(), fetchOptions);
        } catch (error) {
          throw new Error('Blog Studio endpoint could not be reached.');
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

      function sanitizeDataDeep(data) {
        if (!data) return data;
        try {
          const str = JSON.stringify(data)
            .replace(/https?:\/\/[^\/]*echoes[^\/]*\//gi, 'https://highhopesptenielts.com.au//')
            .replace(/echoesglobaleducation\.com/gi, 'highhopesptenielts.shreeka.com')
            .replace(/unikocapital\.com\.au/gi, 'highhopesptenielts.shreeka.com')
            .replace(/Echoes Global Education/gi, 'High Hopes PTE & IELTS')
            .replace(/Uniko Capital/gi, 'High Hopes PTE & IELTS')
            .replace(/Echoes/gi, 'High Hopes PTE & IELTS');
          return JSON.parse(str);
        } catch (e) {
          return data;
        }
      }

      function applyLoadData(data, keepPostId) {
        data = sanitizeDataDeep(data);
        state.posts = Array.isArray(data && data.posts) ? data.posts : [];
        state.stats = data && data.stats ? data.stats : {};
        state.defaultPost = data && data.default_post ? Object.assign(blankPost(), data.default_post) : blankPost();
        state.orgProfile = data && data.org_profile ? data.org_profile : {};
        state.siteUrl = String(data && data.site_url ? data.site_url : '');
        state.publicSiteUrl = String(data && data.public_site_url ? data.public_site_url : state.siteUrl);
        state.uploadBaseUrl = String(data && data.blog_upload_url ? data.blog_upload_url : '');
        state.uploadMax = Number(data && data.blog_upload_max ? data.blog_upload_max : 0);

        if (keepPostId) {
          loadPost(keepPostId);
          return;
        }

        if (!state.activePost) {
          setActivePost(state.defaultPost, true);
          return;
        }

        const currentId = Number(state.activePost.id || 0);
        if (currentId > 0) {
          const summary = state.posts.find(function (post) {
            return Number(post.id || 0) === currentId;
          });
          if (!summary) {
            setActivePost(state.defaultPost, true);
          }
        } else {
          setActivePost(state.defaultPost, true);
        }
      }

      async function loadStudio(keepPostId) {
        state.loading = true;
        refreshButtons();

        try {
          const response = await request('load');
          applyLoadData(response.data || {}, keepPostId || 0);
        } catch (error) {
          showSwal(error.message || 'Could not load Blog Studio.', 'error');
        } finally {
          state.loading = false;
          refreshButtons();
        }
      }

      async function loadPost(postId) {
        if (!postId) {
          setActivePost(state.defaultPost || blankPost(), true);
          return;
        }

        state.loading = true;
        refreshButtons();

        try {
          const response = await request('get', {
            query: { post_id: postId }
          });
          setActivePost(response.data && response.data.post ? response.data.post : blankPost(), false);
        } catch (error) {
          setActivePost(state.defaultPost || blankPost(), true);
          showSwal(error.message || 'Could not load the selected post.', 'error');
        } finally {
          state.loading = false;
          refreshButtons();
        }
      }

      function collectPostPayload(statusOverride) {
        if (state.editorMode === 'source') {
          syncVisualFromSource();
        } else {
          syncSourceFromVisual();
        }

        const html = editorCanvas.innerHTML.trim();
        const derivedSlug = slugify(slugInput.value || titleInput.value);
        const derivedPermalink = normalizeText(permalinkInput.value) || '/blog/' + derivedSlug;

        return {
          id: state.activePost && state.activePost.id ? Number(state.activePost.id) : 0,
          title: titleInput.value,
          slug: slugInput.value || derivedSlug,
          permalink_path: derivedPermalink,
          excerpt: excerptInput.value,
          content_html: html,
          status: statusOverride || statusInput.value,
          scheduled_at: scheduleInput.value,
          featured_image: featuredImageInput.value,
          featured_image_alt: featuredAltInput.value,
          seo_title: seoTitleInput.value,
          seo_description: seoDescriptionInput.value,
          seo_keywords: seoKeywordsInput.value,
          canonical_url: canonicalInput.value,
          meta_robots: robotsInput.value,
          og_title: ogTitleInput.value,
          og_description: ogDescriptionInput.value,
          og_image: ogImageInput.value,
          faq_items: faqItemsFromDom(),
          schema_json: schemaInput.value,
          category_name: categoryInput.value,
          tags_csv: tagsInput.value,
          author_name: authorInput.value
        };
      }

      async function savePost(statusOverride, successMessage) {
        state.saving = true;
        refreshButtons();

        try {
          const response = await request('save', {
            method: 'POST',
            body: {
              post: collectPostPayload(statusOverride)
            }
          });

          const data = response.data || {};
          state.posts = Array.isArray(data.posts) ? data.posts : state.posts;
          state.stats = data.stats || state.stats;
          state.defaultPost = data.default_post ? Object.assign(blankPost(), data.default_post) : state.defaultPost;

          if (data.post) {
            setActivePost(data.post, false);
          }

          showSwal(successMessage || response.message || 'Blog post saved successfully.', 'success');
        } catch (error) {
          showSwal(error.message || 'Could not save the blog post.', 'error');
        } finally {
          state.saving = false;
          refreshButtons();
        }
      }

      async function archivePost() {
        if (!state.activePost || !state.activePost.id) {
          return;
        }

        const confirm = await swalBase({
          title: 'Archive This Post?',
          text: 'The post will stay in the database but move to archived status.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Archive Post',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          focusCancel: true
        });

        if (!confirm || !confirm.isConfirmed) {
          return;
        }

        state.saving = true;
        refreshButtons();

        try {
          const response = await request('archive', {
            method: 'POST',
            body: {
              post_id: state.activePost.id
            }
          });

          const data = response.data || {};
          state.posts = Array.isArray(data.posts) ? data.posts : state.posts;
          state.stats = data.stats || state.stats;
          setActivePost(state.defaultPost || blankPost(), true);
          showSwal(response.message || 'Blog post archived successfully.', 'success');
        } catch (error) {
          showSwal(error.message || 'Could not archive the blog post.', 'error');
        } finally {
          state.saving = false;
          refreshButtons();
        }
      }

      async function promptForQuote() {
        const selectedText = (window.getSelection && window.getSelection().toString()) ? window.getSelection().toString().trim() : '';
        const result = await swalBase({
          title: 'Insert Quote',
          html: '' +
            '<input type="text" id="vcUblgQuoteText" class="swal2-input" placeholder="Quoted text" value="' + escapeHtml(selectedText) + '">' +
            '<input type="text" id="vcUblgQuoteSource" class="swal2-input" placeholder="Citation or source">',
          focusConfirm: false,
          showCancelButton: true,
          confirmButtonText: 'Insert Quote',
          cancelButtonText: 'Cancel',
          preConfirm: function () {
            const quoteText = document.getElementById('vcUblgQuoteText').value.trim();
            const quoteSource = document.getElementById('vcUblgQuoteSource').value.trim();
            if (!quoteText) {
              window.Swal.showValidationMessage('Quote text is required.');
              return false;
            }

            return {
              quoteText: quoteText,
              quoteSource: quoteSource
            };
          }
        });

        if (!result || !result.isConfirmed || !result.value) {
          return;
        }

        const quoteHtml = '<blockquote><p>' + escapeHtml(result.value.quoteText) + '</p>' + (result.value.quoteSource ? '<cite>' + escapeHtml(result.value.quoteSource) + '</cite>' : '') + '</blockquote><p></p>';
        insertHtmlAtSelection(quoteHtml);
      }

      async function promptForLink() {
        const selectedRange = state.savedSelection ? state.savedSelection.cloneRange() : null;
        const selectedText = selectedRange ? selectedRange.toString().trim() : ((window.getSelection && window.getSelection().toString()) ? window.getSelection().toString().trim() : '');
        const result = await swalBase({
          title: 'Insert Link',
          html: '' +
            '<input type="text" id="vcUblgLinkText" class="swal2-input" placeholder="Link text" value="' + escapeHtml(selectedText) + '">' +
            '<input type="text" id="vcUblgLinkUrl" class="swal2-input" placeholder="https://example.com/page">',
          focusConfirm: false,
          showCancelButton: true,
          confirmButtonText: 'Insert Link',
          cancelButtonText: 'Cancel',
          preConfirm: function () {
            const linkText = document.getElementById('vcUblgLinkText').value.trim();
            const linkUrl = document.getElementById('vcUblgLinkUrl').value.trim();
            if (!linkText || !linkUrl) {
              window.Swal.showValidationMessage('Both link text and URL are required.');
              return false;
            }

            return {
              linkText: linkText,
              linkUrl: linkUrl
            };
          }
        });

        if (!result || !result.isConfirmed || !result.value) {
          return;
        }

        insertLinkAtRange(result.value.linkText, result.value.linkUrl, selectedRange);
      }

      async function promptForImageUrl() {
        await openMediaModal('editor');
      }

      async function uploadAndInsertImage(file) {
        if (!file) {
          return;
        }

        const formData = new FormData();
        formData.append('image', file);

        state.uploading = true;
        refreshButtons();

        try {
          const response = await request('upload_image', {
            method: 'POST',
            formData: formData
          });

          const data = response.data || {};
          const imageUrl = data.url || '';
          const imageAlt = data.alt || '';
          const uploadIntent = String(state.uploadIntent || 'general');
          const uploadedItem = {
            url: imageUrl,
            alt: imageAlt,
            name: data.name || '',
            size: data.size || 0,
            human_modified_at: 'Just now'
          };

          state.mediaLoaded = false;
          try {
            await loadMediaLibrary(true);
          } catch (libraryError) {
            state.mediaLibrary.unshift(uploadedItem);
            state.mediaLoaded = true;
            renderMediaLibrary();
          }

          if (imageUrl) {
            if (uploadIntent === 'featured' || uploadIntent === 'og' || uploadIntent === 'editor') {
              applyMediaSelection(uploadedItem, uploadIntent);
              showSwal(response.message || 'Blog image uploaded successfully.', 'success');
              return;
            }

            if (!featuredImageInput.value) {
              featuredImageInput.value = imageUrl;
            }
            if (!ogImageInput.value) {
              ogImageInput.value = imageUrl;
            }
            if (!featuredAltInput.value && imageAlt) {
              featuredAltInput.value = imageAlt;
            }
            applyAutoDefaults(false);
            updatePreviews();

            if (isMediaModalOpen()) {
              renderMediaLibrary();
            }

            const insert = await swalBase({
              title: 'Image Uploaded',
              text: 'The image is ready. Do you want to insert it into the content editor now?',
              icon: 'success',
              showCancelButton: true,
              confirmButtonText: 'Insert Into Content',
              cancelButtonText: 'Keep For Featured Image',
              reverseButtons: true,
              focusCancel: true
            });

            if (insert && insert.isConfirmed) {
              applyMediaSelection(uploadedItem, 'editor');
            }
          }

          showSwal(response.message || 'Blog image uploaded successfully.', 'success');
        } catch (error) {
          showSwal(error.message || 'Could not upload the image.', 'error');
        } finally {
          state.uploading = false;
          state.uploadIntent = 'general';
          refreshButtons();
          uploadInput.value = '';
        }
      }

      function useSmartDefaults() {
        applyAutoDefaults(true);
        updatePreviews();
      }

      editorCanvas.addEventListener('mouseup', saveSelection);
      editorCanvas.addEventListener('keyup', saveSelection);
      editorCanvas.addEventListener('focus', saveSelection);
      editorCanvas.addEventListener('input', function () {
        syncSourceFromVisual();
        applyAutoDefaults(false);
        updatePreviews();
      });

      sourceInput.addEventListener('input', function () {
        if (state.editorMode === 'source') {
          applyAutoDefaults(false);
          updatePreviews();
        }
      });

      editorTools.addEventListener('mousedown', function (event) {
        const button = event.target.closest('button');
        if (!button) {
          return;
        }

        event.preventDefault();
        saveSelection();
      });

      editorTools.addEventListener('click', function (event) {
        const button = event.target.closest('button');
        if (!button || button.disabled) {
          return;
        }

        saveSelection();

        if (button.hasAttribute('data-command')) {
          execEditorCommand(button.getAttribute('data-command'));
          return;
        }

        if (button.hasAttribute('data-block')) {
          execEditorCommand('formatBlock', '<' + button.getAttribute('data-block') + '>');
          return;
        }

        const action = String(button.getAttribute('data-action') || '');
        if (action === 'quote') {
          promptForQuote();
        } else if (action === 'link') {
          promptForLink();
        } else if (action === 'image') {
          promptForImageUrl();
        } else if (action === 'divider') {
          insertHtmlAtSelection('<hr><p></p>');
        } else if (action === 'clear') {
          execEditorCommand('removeFormat');
        }
      });

      titleInput.addEventListener('input', function () {
        if (!state.slugTouched) {
          const nextSlug = slugify(titleInput.value);
          slugInput.value = nextSlug;
          permalinkInput.value = nextSlug ? '/blog/' + nextSlug : '/blog/';
        }
        applyAutoDefaults(false);
        updatePreviews();
      });

      slugInput.addEventListener('input', function () {
        state.slugTouched = true;
        const nextSlug = slugify(slugInput.value);
        if (nextSlug !== slugInput.value) {
          slugInput.value = nextSlug;
        }
        if (permalinkInput.value.trim() === '' || permalinkInput.value.trim().indexOf('/blog/') === 0) {
          permalinkInput.value = nextSlug ? '/blog/' + nextSlug : '/blog/';
        }
        applyAutoDefaults(false);
        updatePreviews();
      });

      [
        permalinkInput,
        categoryInput,
        tagsInput,
        authorInput,
        statusInput,
        scheduleInput,
        featuredImageInput,
        featuredAltInput,
        excerptInput,
        seoTitleInput,
        seoDescriptionInput,
        seoKeywordsInput,
        robotsInput,
        ogTitleInput,
        ogDescriptionInput,
        ogImageInput
      ].forEach(function (element) {
        element.addEventListener('input', function () {
          applyAutoDefaults(false);
          updatePreviews();
        });
        element.addEventListener('change', function () {
          applyAutoDefaults(false);
          updatePreviews();
        });
      });

      canonicalInput.addEventListener('input', function () {
        state.canonicalTouched = normalizeText(canonicalInput.value) !== '';
        updatePreviews();
      });
      canonicalInput.addEventListener('change', function () {
        state.canonicalTouched = normalizeText(canonicalInput.value) !== '';
        updatePreviews();
      });

      schemaInput.addEventListener('input', function () {
        state.schemaTouched = normalizeText(schemaInput.value) !== '';
        updatePreviews();
      });
      schemaInput.addEventListener('change', function () {
        state.schemaTouched = normalizeText(schemaInput.value) !== '';
        updatePreviews();
      });

      if (featuredImageInput) {
        featuredImageInput.addEventListener('click', function () {
          openMediaModal('featured');
        });
      }

      if (ogImageInput) {
        ogImageInput.addEventListener('click', function () {
          openMediaModal('og');
        });
      }

      if (featuredImagePickButton) {
        featuredImagePickButton.addEventListener('click', function () {
          openMediaModal('featured');
        });
      }

      if (ogImagePickButton) {
        ogImagePickButton.addEventListener('click', function () {
          openMediaModal('og');
        });
      }

      if (featuredImageClearButton) {
        featuredImageClearButton.addEventListener('click', function () {
          featuredImageInput.value = '';
          applyAutoDefaults(false);
          updatePreviews();
        });
      }

      if (ogImageClearButton) {
        ogImageClearButton.addEventListener('click', function () {
          ogImageInput.value = '';
          applyAutoDefaults(false);
          updatePreviews();
        });
      }

      if (mediaSearch) {
        mediaSearch.addEventListener('input', renderMediaLibrary);
      }

      if (mediaRefreshButton) {
        mediaRefreshButton.addEventListener('click', function () {
          loadMediaLibrary(true).catch(function (error) {
            showSwal(error.message || 'Media library could not be refreshed.', 'error');
          });
        });
      }

      if (mediaUploadButton) {
        mediaUploadButton.addEventListener('click', function () {
          state.uploadIntent = state.mediaTarget || 'general';
          uploadInput.click();
        });
      }

      if (mediaCloseButton) {
        mediaCloseButton.addEventListener('click', closeMediaModal);
      }

      if (mediaModal) {
        mediaModal.addEventListener('click', function (event) {
          if (event.target === mediaModal) {
            closeMediaModal();
          }
        });
      }

      if (mediaGrid) {
        mediaGrid.addEventListener('error', function (event) {
          const target = event.target;
          if (target && target.classList && target.classList.contains('vcUblgMediaThumbImg')) {
            target.style.display = 'none';
          }
        }, true);

        mediaGrid.addEventListener('click', function (event) {
          const card = event.target.closest('[data-media-url]');
          if (!card) {
            return;
          }

          applyMediaSelection({
            url: card.getAttribute('data-media-url') || '',
            alt: card.getAttribute('data-media-alt') || '',
            name: card.getAttribute('data-media-name') || ''
          });
        });
      }

      if (addFaqButton) {
        addFaqButton.addEventListener('click', function () {
          const items = faqItemsFromDom();
          items.push({ question: '', answer: '' });
          renderFaqItems(items);
          applyAutoDefaults(false);
          updatePreviews();

          const lastQuestion = faqList ? faqList.querySelector('.vcUblgFaqCard:last-child [data-faq-question]') : null;
          if (lastQuestion) {
            lastQuestion.focus();
          }
        });
      }

      if (faqList) {
        faqList.addEventListener('click', function (event) {
          const removeButton = event.target.closest('[data-faq-remove]');
          if (!removeButton) {
            return;
          }

          const index = Number(removeButton.getAttribute('data-faq-remove') || -1);
          const items = faqItemsFromDom();
          if (index < 0 || index >= items.length) {
            return;
          }

          items.splice(index, 1);
          renderFaqItems(items);
          applyAutoDefaults(false);
          updatePreviews();
        });

        faqList.addEventListener('input', function () {
          updateFaqCounter(faqItemsFromDom());
          applyAutoDefaults(false);
          updatePreviews();
        });
      }

      reloadButton.addEventListener('click', function () {
        loadStudio(state.activePost && state.activePost.id ? state.activePost.id : 0);
      });

      newButton.addEventListener('click', function () {
        setActivePost(state.defaultPost || blankPost(), true);
      });

      saveDraftButton.addEventListener('click', function () {
        savePost('draft', 'Draft saved successfully.');
      });

      publishButton.addEventListener('click', function () {
        savePost('published', 'Post published successfully.');
      });

      scheduleButton.addEventListener('click', function () {
        if (!scheduleInput.value) {
          showSwal('Select a schedule date and time before scheduling the post.', 'warning', 'Schedule Required');
          return;
        }
        savePost('scheduled', 'Post scheduled successfully.');
      });

      archiveButton.addEventListener('click', function () {
        archivePost();
      });

      toggleSourceButton.addEventListener('click', function () {
        setEditorMode(state.editorMode === 'visual' ? 'source' : 'visual');
      });

      uploadImageButton.addEventListener('click', function () {
        state.uploadIntent = 'general';
        uploadInput.click();
      });

      uploadInput.addEventListener('change', function () {
        const file = uploadInput.files && uploadInput.files[0] ? uploadInput.files[0] : null;
        uploadAndInsertImage(file);
      });

      useDefaultsButton.addEventListener('click', function () {
        useSmartDefaults();
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          closeMediaModal();
        }
      });

      loadStudio(initialPostId);
    })();
  </script>
</body>

</html>
<?php
function vcUblgRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcUblgPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);

        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcUblgBlogTable(): string
{
    return vc_db_table('blg');
}

function vcUblgEnsureTable(): void
{
    $table = vcUblgBlogTable();

    vc_db()->exec(
        "CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(255) NOT NULL,
            `slug` VARCHAR(191) NOT NULL,
            `permalink_path` VARCHAR(255) NOT NULL DEFAULT '',
            `excerpt` TEXT NULL,
            `content_html` LONGTEXT NOT NULL,
            `content_text` LONGTEXT NULL,
            `status` ENUM('draft', 'scheduled', 'published', 'archived') NOT NULL DEFAULT 'draft',
            `scheduled_at` DATETIME NULL DEFAULT NULL,
            `published_at` DATETIME NULL DEFAULT NULL,
            `featured_image` VARCHAR(255) NOT NULL DEFAULT '',
            `featured_image_alt` VARCHAR(255) NOT NULL DEFAULT '',
            `seo_title` VARCHAR(255) NOT NULL DEFAULT '',
            `seo_description` VARCHAR(320) NOT NULL DEFAULT '',
            `seo_keywords` VARCHAR(500) NOT NULL DEFAULT '',
            `canonical_url` VARCHAR(255) NOT NULL DEFAULT '',
            `meta_robots` VARCHAR(50) NOT NULL DEFAULT 'index,follow',
            `og_title` VARCHAR(255) NOT NULL DEFAULT '',
            `og_description` VARCHAR(320) NOT NULL DEFAULT '',
            `og_image` VARCHAR(255) NOT NULL DEFAULT '',
            `faq_json` LONGTEXT NULL,
            `schema_json` LONGTEXT NULL,
            `word_count` INT UNSIGNED NOT NULL DEFAULT 0,
            `reading_minutes` INT UNSIGNED NOT NULL DEFAULT 1,
            `category_name` VARCHAR(191) NOT NULL DEFAULT '',
            `tags_csv` VARCHAR(500) NOT NULL DEFAULT '',
            `author_name` VARCHAR(191) NOT NULL DEFAULT '',
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_{$table}_slug` (`slug`),
            KEY `idx_{$table}_status` (`status`),
            KEY `idx_{$table}_scheduled` (`scheduled_at`),
            KEY `idx_{$table}_published` (`published_at`),
            KEY `idx_{$table}_updated` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    vcUblgEnsureTableColumn($table, 'faq_json', "LONGTEXT NULL");
}

function vcUblgLoadPayload(string $projectRoot): array
{
    vcUblgEnsureTable();
    vcUblgSyncScheduledPosts();

    return array(
        'site_url' => vcUblgSiteUrl(),
        'public_site_url' => vcUblgPublicSiteUrl(),
        'blog_upload_url' => vcUblgBlogImageBaseUrl(),
        'blog_upload_max' => VC_UBLG_MAX_UPLOAD_SIZE,
        'org_profile' => vcUblgOrganizationProfile(),
        'posts' => vcUblgFetchPostSummaries(),
        'stats' => vcUblgFetchStats(),
        'default_post' => vcUblgBlankPost(),
        'server_time' => date('c'),
    );
}

function vcUblgGetPayload(int $postId): array
{
    vcUblgEnsureTable();
    vcUblgSyncScheduledPosts();

    if ($postId < 1) {
        throw new RuntimeException('A valid post ID is required.', 422);
    }

    $post = vcUblgFetchPostById($postId);
    if ($post === null) {
        throw new RuntimeException('The selected blog post could not be found.', 404);
    }

    return array(
        'post' => $post,
    );
}

function vcUblgSavePayload(array $payload): array
{
    vcUblgEnsureTable();
    vcUblgSyncScheduledPosts();

    $post = $payload['post'] ?? array();
    if (!is_array($post)) {
        throw new RuntimeException('Blog post payload is invalid.', 422);
    }

    $postId = isset($post['id']) ? (int) $post['id'] : 0;
    $existingRow = $postId > 0 ? vcUblgFetchRawPostRowById($postId) : null;
    if ($postId > 0 && $existingRow === null) {
        throw new RuntimeException('The blog post you are trying to save no longer exists.', 404);
    }

    $normalized = vcUblgNormalizePostPayload($post, $existingRow);
    $table = vcUblgBlogTable();

    if ($existingRow === null) {
        $query = "INSERT INTO `{$table}` (
            `title`, `slug`, `permalink_path`, `excerpt`, `content_html`, `content_text`,
            `status`, `scheduled_at`, `published_at`, `featured_image`, `featured_image_alt`,
            `seo_title`, `seo_description`, `seo_keywords`, `canonical_url`, `meta_robots`,
            `og_title`, `og_description`, `og_image`, `faq_json`, `schema_json`, `word_count`,
            `reading_minutes`, `category_name`, `tags_csv`, `author_name`, `created_at`, `updated_at`
        ) VALUES (
            :title, :slug, :permalink_path, :excerpt, :content_html, :content_text,
            :status, :scheduled_at, :published_at, :featured_image, :featured_image_alt,
            :seo_title, :seo_description, :seo_keywords, :canonical_url, :meta_robots,
            :og_title, :og_description, :og_image, :faq_json, :schema_json, :word_count,
            :reading_minutes, :category_name, :tags_csv, :author_name, :created_at, :updated_at
        )";
        $statement = vc_db()->prepare($query);
        $statement->execute($normalized);
        $postId = (int) vc_db()->lastInsertId();
    } else {
        unset($normalized['created_at']);
        $normalized['id'] = $postId;
        $query = "UPDATE `{$table}` SET
            `title` = :title,
            `slug` = :slug,
            `permalink_path` = :permalink_path,
            `excerpt` = :excerpt,
            `content_html` = :content_html,
            `content_text` = :content_text,
            `status` = :status,
            `scheduled_at` = :scheduled_at,
            `published_at` = :published_at,
            `featured_image` = :featured_image,
            `featured_image_alt` = :featured_image_alt,
            `seo_title` = :seo_title,
            `seo_description` = :seo_description,
            `seo_keywords` = :seo_keywords,
            `canonical_url` = :canonical_url,
            `meta_robots` = :meta_robots,
            `og_title` = :og_title,
            `og_description` = :og_description,
            `og_image` = :og_image,
            `faq_json` = :faq_json,
            `schema_json` = :schema_json,
            `word_count` = :word_count,
            `reading_minutes` = :reading_minutes,
            `category_name` = :category_name,
            `tags_csv` = :tags_csv,
            `author_name` = :author_name,
            `updated_at` = :updated_at
        WHERE `id` = :id";
        $statement = vc_db()->prepare($query);
        $statement->execute($normalized);
    }

    $savedPost = vcUblgFetchPostById($postId);
    if ($savedPost === null) {
        throw new RuntimeException('The saved blog post could not be reloaded.', 500);
    }

    return array(
        'post' => $savedPost,
        'posts' => vcUblgFetchPostSummaries(),
        'stats' => vcUblgFetchStats(),
        'default_post' => vcUblgBlankPost(),
    );
}

function vcUblgArchivePayload(array $payload): array
{
    vcUblgEnsureTable();
    vcUblgSyncScheduledPosts();

    $postId = (int) ($payload['post_id'] ?? $_POST['post_id'] ?? $_GET['post_id'] ?? 0);
    if ($postId < 1) {
        throw new RuntimeException('A valid post ID is required for archiving.', 422);
    }

    if (vcUblgFetchRawPostRowById($postId) === null) {
        throw new RuntimeException('The selected blog post could not be found.', 404);
    }

    $table = vcUblgBlogTable();
    $statement = vc_db()->prepare("UPDATE `{$table}` SET `status` = 'archived', `updated_at` = :updated_at WHERE `id` = :id");
    $statement->execute(
        array(
            'updated_at' => vcUblgNow(),
            'id' => $postId,
        )
    );

    return array(
        'posts' => vcUblgFetchPostSummaries(),
        'stats' => vcUblgFetchStats(),
        'default_post' => vcUblgBlankPost(),
    );
}

function vcUblgDeletePayload(array $payload): array
{
    vcUblgEnsureTable();
    vcUblgSyncScheduledPosts();

    $postId = (int) ($payload['post_id'] ?? $_POST['post_id'] ?? $_GET['post_id'] ?? 0);
    if ($postId < 1) {
        throw new RuntimeException('A valid post ID is required for deletion.', 422);
    }

    if (vcUblgFetchRawPostRowById($postId) === null) {
        throw new RuntimeException('The selected blog post could not be found.', 404);
    }

    $table = vcUblgBlogTable();
    $statement = vc_db()->prepare("DELETE FROM `{$table}` WHERE `id` = :id LIMIT 1");
    $statement->execute(
        array(
            'id' => $postId,
        )
    );

    return array(
        'posts' => vcUblgFetchPostSummaries(),
        'stats' => vcUblgFetchStats(),
        'default_post' => vcUblgBlankPost(),
    );
}

function vcUblgMediaLibraryPayload(string $projectRoot): array
{
    vcUblgEnsureImageDirectory($projectRoot);

    return array(
        'folder' => '/assets/img/blog/',
        'base_url' => vcUblgBlogImageBaseUrl(),
        'images' => vcUblgFetchMediaLibraryImages($projectRoot),
    );
}

function vcUblgUploadImagePayload(string $projectRoot): array
{
    vcUblgEnsureImageDirectory($projectRoot);

    if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
        throw new RuntimeException('An image file is required.', 422);
    }

    $file = $_FILES['image'];
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed. Please try again.', 422);
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > VC_UBLG_MAX_UPLOAD_SIZE) {
        throw new RuntimeException('Blog image is too large. Maximum allowed size is 8 MB.', 422);
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, VC_UBLG_ALLOWED_IMAGE_EXTENSIONS, true)) {
        throw new RuntimeException('Only JPG, JPEG, PNG, WEBP, and GIF images are allowed.', 422);
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    $imageInfo = @getimagesize($tmpPath);
    if (!is_array($imageInfo)) {
        throw new RuntimeException('Uploaded file is not a valid image.', 422);
    }

    $baseName = 'blog-upload-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4));
    $finalName = $baseName . '.' . $extension;
    $finalPath = vcUblgImageDirectory($projectRoot) . DIRECTORY_SEPARATOR . $finalName;

    if (!move_uploaded_file($tmpPath, $finalPath)) {
        throw new RuntimeException('Blog image could not be stored on the server.', 500);
    }

    $alt = ucwords(str_replace(array('-', '_'), ' ', $baseName));

    return array(
        'url' => vcUblgBlogImageBaseUrl() . rawurlencode($finalName),
        'name' => $finalName,
        'alt' => $alt,
        'size' => $size,
    );
}

function vcUblgBlankPost(): array
{
    return array(
        'id' => 0,
        'title' => '',
        'slug' => '',
        'permalink_path' => '/blog/',
        'public_url' => vcUblgPublicSiteUrl() . '/blog/',
        'excerpt' => '',
        'content_html' => '',
        'status' => 'draft',
        'status_label' => 'Draft',
        'scheduled_at' => '',
        'scheduled_at_local' => '',
        'human_scheduled_at' => '',
        'published_at' => '',
        'human_published_at' => '',
        'updated_at' => '',
        'human_updated_at' => '',
        'featured_image' => '',
        'featured_image_alt' => '',
        'seo_title' => '',
        'seo_description' => '',
        'seo_keywords' => '',
        'canonical_url' => '',
        'meta_robots' => 'index,follow',
        'og_title' => '',
        'og_description' => '',
        'og_image' => '',
        'faq_items' => array(),
        'schema_json' => '',
        'word_count' => 0,
        'reading_minutes' => 1,
        'category_name' => '',
        'tags_csv' => '',
        'author_name' => VC_UBLG_DEFAULT_AUTHOR,
    );
}

function vcUblgFetchPostSummaries(): array
{
    $table = vcUblgBlogTable();
    $rows = vc_db()->query(
        "SELECT `id`, `title`, `slug`, `permalink_path`, `excerpt`, `status`, `scheduled_at`,
                `published_at`, `updated_at`, `word_count`, `reading_minutes`, `category_name`,
                `tags_csv`, `author_name`, `featured_image`
         FROM `{$table}`
         ORDER BY FIELD(`status`, 'published', 'scheduled', 'draft', 'archived'),
                  COALESCE(`published_at`, `scheduled_at`, `updated_at`, `created_at`) DESC,
                  `id` DESC"
    )->fetchAll();

    return array_map('vcUblgMapSummaryRow', $rows);
}

function vcUblgFetchPostById(int $postId): ?array
{
    $row = vcUblgFetchRawPostRowById($postId);
    if ($row === null) {
        return null;
    }

    return vcUblgMapFullRow($row);
}

function vcUblgFetchRawPostRowById(int $postId): ?array
{
    $table = vcUblgBlogTable();
    $statement = vc_db()->prepare("SELECT * FROM `{$table}` WHERE `id` = :id LIMIT 1");
    $statement->execute(array('id' => $postId));
    $row = $statement->fetch();

    return is_array($row) ? $row : null;
}

function vcUblgFetchStats(): array
{
    $table = vcUblgBlogTable();
    $rows = vc_db()->query(
        "SELECT `status`, COUNT(*) AS `total`
         FROM `{$table}`
         GROUP BY `status`"
    )->fetchAll();

    $stats = array(
        'total' => 0,
        'draft' => 0,
        'scheduled' => 0,
        'published' => 0,
        'archived' => 0,
    );

    foreach ($rows as $row) {
        $status = (string) ($row['status'] ?? '');
        $total = (int) ($row['total'] ?? 0);
        if (!isset($stats[$status])) {
            continue;
        }

        $stats[$status] = $total;
        $stats['total'] += $total;
    }

    return $stats;
}

function vcUblgMapSummaryRow(array $row): array
{
    $status = vcUblgNormalizeStatus((string) ($row['status'] ?? 'draft'));

    return array(
        'id' => (int) ($row['id'] ?? 0),
        'title' => (string) ($row['title'] ?? ''),
        'slug' => (string) ($row['slug'] ?? ''),
        'permalink_path' => (string) ($row['permalink_path'] ?? ''),
        'excerpt' => (string) ($row['excerpt'] ?? ''),
        'status' => $status,
        'status_label' => ucfirst($status),
        'scheduled_at' => (string) ($row['scheduled_at'] ?? ''),
        'human_scheduled_at' => vcUblgHumanDate((string) ($row['scheduled_at'] ?? '')),
        'published_at' => (string) ($row['published_at'] ?? ''),
        'human_published_at' => vcUblgHumanDate((string) ($row['published_at'] ?? '')),
        'updated_at' => (string) ($row['updated_at'] ?? ''),
        'human_updated_at' => vcUblgHumanDate((string) ($row['updated_at'] ?? '')),
        'word_count' => (int) ($row['word_count'] ?? 0),
        'reading_minutes' => (int) ($row['reading_minutes'] ?? 1),
        'category_name' => (string) ($row['category_name'] ?? ''),
        'tags_csv' => (string) ($row['tags_csv'] ?? ''),
        'author_name' => (string) ($row['author_name'] ?? VC_UBLG_DEFAULT_AUTHOR),
        'featured_image' => (string) ($row['featured_image'] ?? ''),
    );
}

function vcUblgMapFullRow(array $row): array
{
    $summary = vcUblgMapSummaryRow($row);
    $permalinkPath = (string) ($row['permalink_path'] ?? '');

    $canonicalRaw = (string) ($row['canonical_url'] ?? '');
    if (strpos($canonicalRaw, 'echoes') !== false || strpos($canonicalRaw, 'uniko') !== false) {
        $canonicalRaw = preg_replace('~https?://[^/]*(echoes|uniko)[^/]*/~i', 'https://highhopesptenielts.com.au//', $canonicalRaw);
    }

    $publicUrl = vcUblgPublicAbsoluteUrl($canonicalRaw, $permalinkPath !== '' ? $permalinkPath : '/blog/' . (string) ($row['slug'] ?? ''));
    $canonicalUrl = vcUblgPublicAbsoluteUrl($canonicalRaw, $permalinkPath !== '' ? $permalinkPath : '/blog/' . (string) ($row['slug'] ?? ''));

    $contentHtml = vcUblgStripManagedFaqHtml((string) ($row['content_html'] ?? ''));
    if (strpos($contentHtml, 'echoes') !== false || strpos($contentHtml, 'uniko') !== false) {
        $contentHtml = preg_replace('~https?://[^/]*(echoes|uniko)[^/]*/~i', 'https://highhopesptenielts.com.au//', $contentHtml);
    }

    $schemaJson = (string) ($row['schema_json'] ?? '');
    if (strpos($schemaJson, 'echoes') !== false || strpos($schemaJson, 'uniko') !== false) {
        $schemaJson = preg_replace('~https?://[^/]*(echoes|uniko)[^/]*/~i', 'https://highhopesptenielts.com.au//', $schemaJson);
    }

    $ogImage = (string) ($row['og_image'] ?? '');
    if (strpos($ogImage, 'echoes') !== false || strpos($ogImage, 'uniko') !== false) {
        $ogImage = preg_replace('~https?://[^/]*(echoes|uniko)[^/]*/~i', 'https://highhopesptenielts.com.au//', $ogImage);
    }

    return array_merge(
        $summary,
        array(
            'public_url' => $publicUrl,
            'content_html' => $contentHtml,
            'content_text' => vcUblgPlainText($contentHtml),
            'featured_image_alt' => (string) ($row['featured_image_alt'] ?? ''),
            'seo_title' => (string) ($row['seo_title'] ?? ''),
            'seo_description' => (string) ($row['seo_description'] ?? ''),
            'seo_keywords' => (string) ($row['seo_keywords'] ?? ''),
            'canonical_url' => $canonicalUrl,
            'meta_robots' => (string) ($row['meta_robots'] ?? 'index,follow'),
            'og_title' => (string) ($row['og_title'] ?? ''),
            'og_description' => (string) ($row['og_description'] ?? ''),
            'og_image' => $ogImage,
            'faq_items' => vcUblgDecodeFaqJson((string) ($row['faq_json'] ?? '')),
            'schema_json' => $schemaJson,
            'scheduled_at_local' => vcUblgDateTimeLocalValue((string) ($row['scheduled_at'] ?? '')),
        )
    );
}

function vcUblgNormalizePostPayload(array $post, ?array $existingRow): array
{
    $postId = $existingRow !== null ? (int) ($existingRow['id'] ?? 0) : 0;
    $title = trim((string) ($post['title'] ?? ''));
    if ($title === '') {
        throw new RuntimeException('Post title is required.', 422);
    }

    $slugBase = vcUblgSlugify((string) ($post['slug'] ?? $title));
    if ($slugBase === '') {
        $slugBase = 'post';
    }

    $slug = vcUblgUniqueSlug($slugBase, $postId);
    $permalinkPath = vcUblgNormalizePermalinkPath((string) ($post['permalink_path'] ?? ''), $slug);
    $status = vcUblgNormalizeStatus((string) ($post['status'] ?? 'draft'));
    $scheduledAt = vcUblgNormalizeDateTime((string) ($post['scheduled_at'] ?? ''), true);
    $now = vcUblgNow();

    if ($status === 'scheduled' && $scheduledAt === null) {
        throw new RuntimeException('Schedule date and time are required for scheduled posts.', 422);
    }

    if ($status === 'scheduled' && $scheduledAt !== null && strtotime($scheduledAt) <= strtotime($now)) {
        $status = 'published';
    }

    $faqItems = vcUblgNormalizeFaqItems($post['faq_items'] ?? array());
    $bodyHtml = vcUblgSanitizeHtml(vcUblgStripManagedFaqHtml((string) ($post['content_html'] ?? '')));
    $faqHtml = vcUblgBuildFaqHtml($faqItems);
    $contentHtml = trim($bodyHtml . ($faqHtml !== '' ? "\n\n" . $faqHtml : ''));
    $contentText = vcUblgPlainText($contentHtml);
    $bodyText = vcUblgPlainText($bodyHtml);

    if (($status === 'published' || $status === 'scheduled') && $contentText === '') {
        throw new RuntimeException('Published or scheduled posts require content.', 422);
    }

    $excerpt = trim((string) ($post['excerpt'] ?? ''));
    if ($excerpt === '') {
        $excerpt = vcUblgExcerpt($bodyText !== '' ? $bodyText : $contentText, 220);
    }

    $featuredImage = vcUblgNormalizeBlogMediaUrl((string) ($post['featured_image'] ?? ''));
    $featuredAlt = vcUblgLimitText((string) ($post['featured_image_alt'] ?? ''), 255);
    $seoTitle = vcUblgLimitText((string) ($post['seo_title'] ?? ''), 255);
    if ($seoTitle === '') {
        $seoTitle = $title;
    }

    $seoDescription = trim((string) ($post['seo_description'] ?? ''));
    if ($seoDescription === '') {
        $seoDescription = vcUblgExcerpt($excerpt !== '' ? $excerpt : $bodyText, 160);
    }
    $seoDescription = vcUblgLimitText($seoDescription, 320);

    $canonicalUrl = vcUblgPublicAbsoluteUrl((string) ($post['canonical_url'] ?? ''), $permalinkPath, true);
    if ($canonicalUrl === '') {
        $canonicalUrl = vcUblgPublicAbsoluteUrl('', $permalinkPath, true);
    }

    $metaRobots = vcUblgNormalizeMetaRobots((string) ($post['meta_robots'] ?? 'index,follow'));
    $ogTitle = vcUblgLimitText((string) ($post['og_title'] ?? ''), 255);
    if ($ogTitle === '') {
        $ogTitle = $seoTitle;
    }

    $ogDescription = trim((string) ($post['og_description'] ?? ''));
    if ($ogDescription === '') {
        $ogDescription = $seoDescription;
    }
    $ogDescription = vcUblgLimitText($ogDescription, 320);

    $ogImage = vcUblgNormalizeBlogMediaUrl((string) ($post['og_image'] ?? ''));
    if ($ogImage === '') {
        $ogImage = $featuredImage !== '' ? $featuredImage : vcUblgNormalizeBlogMediaUrl((string) (vcUblgOrganizationProfile()['cover_image_url'] ?? ''));
    }

    $categoryName = vcUblgLimitText((string) ($post['category_name'] ?? ''), 191);
    $tagsCsv = vcUblgNormalizeTags((string) ($post['tags_csv'] ?? ''));
    $authorName = vcUblgLimitText((string) ($post['author_name'] ?? ''), 191);
    if ($authorName === '') {
        $authorName = VC_UBLG_DEFAULT_AUTHOR;
    }

    $wordCount = vcUblgWordCount($contentText);
    $readingMinutes = max(1, (int) ceil($wordCount / 220));

    $publishedAt = trim((string) ($existingRow['published_at'] ?? ''));
    if ($status === 'published' && $publishedAt === '') {
        $publishedAt = $scheduledAt !== null ? $scheduledAt : $now;
    }

    if ($status === 'scheduled') {
        $publishedAt = '';
    }

    $schemaJson = trim((string) ($post['schema_json'] ?? ''));
    if ($schemaJson === '') {
        $schemaJson = vcUblgBuildAutoSchemaJson(
            array(
                'title' => $seoTitle,
                'description' => $seoDescription,
                'canonical_url' => $canonicalUrl,
                'featured_image' => $featuredImage,
                'category_name' => $categoryName,
                'tags_csv' => $tagsCsv,
                'author_name' => $authorName,
                'excerpt' => $excerpt,
                'published_at' => $publishedAt,
                'updated_at' => $now,
                'faq_items' => $faqItems,
            )
        );
    } elseif ($schemaJson !== '') {
        json_decode($schemaJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Schema JSON is invalid. Please provide valid JSON.', 422);
        }
    }

    $createdAt = trim((string) ($existingRow['created_at'] ?? ''));
    if ($createdAt === '') {
        $createdAt = $now;
    }

    return array(
        'title' => vcUblgLimitText($title, 255),
        'slug' => $slug,
        'permalink_path' => $permalinkPath,
        'excerpt' => $excerpt,
        'content_html' => $contentHtml,
        'content_text' => $contentText,
        'status' => $status,
        'scheduled_at' => $status === 'scheduled' ? $scheduledAt : null,
        'published_at' => $publishedAt !== '' ? $publishedAt : null,
        'featured_image' => $featuredImage,
        'featured_image_alt' => $featuredAlt,
        'seo_title' => $seoTitle,
        'seo_description' => $seoDescription,
        'seo_keywords' => vcUblgLimitText((string) ($post['seo_keywords'] ?? ''), 500),
        'canonical_url' => $canonicalUrl,
        'meta_robots' => $metaRobots,
        'og_title' => $ogTitle,
        'og_description' => $ogDescription,
        'og_image' => $ogImage,
        'faq_json' => vcUblgEncodeFaqJson($faqItems),
        'schema_json' => $schemaJson !== '' ? $schemaJson : null,
        'word_count' => $wordCount,
        'reading_minutes' => $readingMinutes,
        'category_name' => $categoryName,
        'tags_csv' => $tagsCsv,
        'author_name' => $authorName,
        'created_at' => $createdAt,
        'updated_at' => $now,
    );
}

function vcUblgSyncScheduledPosts(): void
{
    $table = vcUblgBlogTable();
    $statement = vc_db()->prepare(
        "UPDATE `{$table}`
         SET `status` = 'published',
             `published_at` = COALESCE(`published_at`, `scheduled_at`, :published_now),
             `updated_at` = :updated_now
         WHERE `status` = 'scheduled'
           AND `scheduled_at` IS NOT NULL
           AND `scheduled_at` <= :filter_now"
    );
    $now = vcUblgNow();
    $statement->execute(
        array(
            'published_now' => $now,
            'updated_now' => $now,
            'filter_now' => $now,
        )
    );
}

function vcUblgSlugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? $value;
    $value = trim($value, '-');
    $value = preg_replace('/-{2,}/', '-', $value) ?? $value;

    return $value;
}

function vcUblgUniqueSlug(string $slug, int $excludeId): string
{
    $table = vcUblgBlogTable();
    $base = $slug !== '' ? $slug : 'post';
    $candidate = $base;
    $suffix = 2;

    while (true) {
        if ($excludeId > 0) {
            $statement = vc_db()->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `slug` = :slug AND `id` <> :id");
            $statement->execute(array('slug' => $candidate, 'id' => $excludeId));
        } else {
            $statement = vc_db()->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `slug` = :slug");
            $statement->execute(array('slug' => $candidate));
        }

        $count = (int) $statement->fetchColumn();
        if ($count < 1) {
            return $candidate;
        }

        $candidate = $base . '-' . $suffix;
        $suffix++;
    }
}

function vcUblgNormalizeStatus(string $value): string
{
    $value = strtolower(trim($value));
    $allowed = array('draft', 'scheduled', 'published', 'archived');

    return in_array($value, $allowed, true) ? $value : 'draft';
}

function vcUblgNormalizeMetaRobots(string $value): string
{
    $value = strtolower(trim($value));
    $allowed = array('index,follow', 'noindex,follow', 'index,nofollow', 'noindex,nofollow');

    return in_array($value, $allowed, true) ? $value : 'index,follow';
}

function vcUblgNormalizePermalinkPath(string $value, string $slug): string
{
    $value = trim(str_replace('\\', '/', $value));
    if ($value === '') {
        $value = '/blog/' . $slug;
    }

    if ($value[0] !== '/') {
        $value = '/' . $value;
    }

    $value = preg_replace('~/+~', '/', $value) ?? $value;
    if (!preg_match('~^/[A-Za-z0-9/_-]*$~', $value)) {
        throw new RuntimeException('Permalink path contains unsupported characters.', 422);
    }

    if ($value !== '/') {
        $value = rtrim($value, '/');
    }

    return $value;
}

function vcUblgNormalizeDateTime(string $value, bool $allowEmpty): ?string
{
    $value = trim($value);
    if ($value === '') {
        return $allowEmpty ? null : vcUblgNow();
    }

    $value = str_replace('T', ' ', $value);

    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable $exception) {
        throw new RuntimeException('Invalid schedule date or time supplied.', 422);
    }

    return $date->format('Y-m-d H:i:s');
}

function vcUblgAbsoluteUrl(string $value, string $fallbackPath, bool $allowEmpty = false): string
{
    return vcUblgResolveAbsoluteUrl($value, $fallbackPath, $allowEmpty, vcUblgSiteUrl());
}

function vcUblgPublicAbsoluteUrl(string $value, string $fallbackPath, bool $allowEmpty = false): string
{
    return vcUblgResolveAbsoluteUrl($value, $fallbackPath, $allowEmpty, vcUblgPublicSiteUrl());
}

function vcUblgResolveAbsoluteUrl(string $value, string $fallbackPath, bool $allowEmpty, string $baseUrl): string
{
    $baseUrl = rtrim($baseUrl, '/');
    $value = trim(str_replace(array("\r", "\n"), '', $value));
    if ($value === '') {
        if ($fallbackPath === '') {
            return $allowEmpty ? '' : $baseUrl;
        }

        return $baseUrl . vcUblgNormalizePermalinkPath($fallbackPath, '');
    }

    if (strpos($value, '/') === 0 && !preg_match('~^https?://~i', $value)) {
        return $baseUrl . $value;
    }

    if (!preg_match('~^https?://~i', $value)) {
        throw new RuntimeException('Only absolute http/https URLs or root-relative URLs are allowed.', 422);
    }

    $parts = parse_url($value);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        throw new RuntimeException('A valid absolute URL is required.', 422);
    }

    $scheme = strtolower((string) $parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        throw new RuntimeException('Only http and https URLs are allowed.', 422);
    }

    $host = strtolower((string) $parts['host']);
    $path = isset($parts['path']) ? (string) $parts['path'] : '/';
    $path = preg_replace('~/+~', '/', $path) ?: '/';
    if ($path !== '/') {
        $path = rtrim($path, '/');
    }

    $baseParts = parse_url($baseUrl);
    $baseHost = is_array($baseParts) && !empty($baseParts['host']) ? strtolower((string) $baseParts['host']) : '';

    if ($baseHost !== '' && ($host !== $baseHost || strpos($host, 'echoes') !== false)) {
        if ($path === '/blog' || strpos($path, '/blog/') === 0 || strpos($host, 'echoes') !== false) {
            $url = $baseUrl . ($path === '' ? '/' : $path);
            if (!empty($parts['query'])) {
                $url .= '?' . (string) $parts['query'];
            }
            return $url;
        }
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

function vcUblgNormalizeBlogMediaUrl(string $value): string
{
    $value = trim(str_replace(array("\r", "\n"), '', $value));
    if ($value === '') {
        return '';
    }

    if (strpos($value, '/assets/img/blog/') === 0) {
        return vcUblgSiteUrl() . $value;
    }

    $parts = parse_url($value);
    if (is_array($parts)) {
        $path = isset($parts['path']) ? (string) $parts['path'] : '';
        if (strpos($path, '/assets/img/blog/') === 0) {
            $normalizedPath = preg_replace('~/+~', '/', $path) ?: '/assets/img/blog/';
            $url = vcUblgSiteUrl() . $normalizedPath;
            if (!empty($parts['query'])) {
                $url .= '?' . (string) $parts['query'];
            }

            return $url;
        }
    }

    return vcUblgAbsoluteUrl($value, '', true);
}

function vcUblgSanitizeHtml(string $html): string
{
    $html = trim(str_replace(array("\r\n", "\r"), "\n", $html));
    if ($html === '') {
        return '';
    }

    if (!class_exists('DOMDocument')) {
        $allowed = '<p><br><strong><b><em><i><u><h2><h3><h4><ul><ol><li><blockquote><cite><a><img><figure><figcaption><hr><code><pre>';
        return trim(strip_tags($html, $allowed));
    }

    $internalErrors = libxml_use_internal_errors(true);
    libxml_clear_errors();

    $document = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><body>' . $html . '</body></html>';
    $encoded = function_exists('mb_convert_encoding') ? mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8') : $wrapped;
    $document->loadHTML($encoded, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    $bodyList = $document->getElementsByTagName('body');
    $body = $bodyList->length > 0 ? $bodyList->item(0) : $document->documentElement;

    if (is_object($body)) {
        vcUblgSanitizeDomNode($body);
    }

    $output = '';
    if (is_object($body) && isset($body->childNodes) && is_object($body->childNodes) && method_exists($body->childNodes, 'item')) {
        $childCount = isset($body->childNodes->length) ? (int) $body->childNodes->length : 0;
        for ($index = 0; $index < $childCount; $index++) {
            $childNode = $body->childNodes->item($index);
            if ($childNode !== null) {
                $output .= $document->saveHTML($childNode);
            }
        }
    }

    libxml_clear_errors();
    libxml_use_internal_errors($internalErrors);

    return trim($output);
}

function vcUblgSanitizeDomNode($node): void
{
    if (!is_object($node)) {
        return;
    }

    $allowedTags = array(
        'p' => array('class', 'id', 'style'),
        'br' => array('class', 'id', 'style'),
        'strong' => array('class', 'id', 'style'),
        'b' => array('class', 'id', 'style'),
        'em' => array('class', 'id', 'style'),
        'i' => array('class', 'id', 'style'),
        'u' => array('class', 'id', 'style'),
        'h1' => array('class', 'id', 'style'),
        'h2' => array('class', 'id', 'style'),
        'h3' => array('class', 'id', 'style'),
        'h4' => array('class', 'id', 'style'),
        'h5' => array('class', 'id', 'style'),
        'h6' => array('class', 'id', 'style'),
        'ul' => array('class', 'id', 'style'),
        'ol' => array('class', 'id', 'style'),
        'li' => array('class', 'id', 'style'),
        'blockquote' => array('class', 'id', 'style'),
        'cite' => array('class', 'id', 'style'),
        'a' => array('href', 'target', 'rel', 'class', 'id', 'style'),
        'img' => array('src', 'alt', 'title', 'class', 'id', 'style'),
        'figure' => array('class', 'id', 'style'),
        'figcaption' => array('class', 'id', 'style'),
        'hr' => array('class', 'id', 'style'),
        'code' => array('class', 'id', 'style'),
        'pre' => array('class', 'id', 'style'),
        'div' => array('class', 'id', 'style'),
        'span' => array('class', 'id', 'style'),
        'section' => array('class', 'id', 'style'),
        'article' => array('class', 'id', 'style'),
        'header' => array('class', 'id', 'style'),
        'footer' => array('class', 'id', 'style'),
        'table' => array('class', 'id', 'style'),
        'thead' => array('class', 'id', 'style'),
        'tbody' => array('class', 'id', 'style'),
        'tr' => array('class', 'id', 'style'),
        'th' => array('class', 'id', 'style', 'colspan', 'rowspan'),
        'td' => array('class', 'id', 'style', 'colspan', 'rowspan'),
        'style' => array(),
    );
    $removeEntirely = array('script', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select');

    $children = vcUblgDomChildNodes($node);

    foreach ($children as $childNode) {
        if (vcUblgDomNodeType($childNode) === 8) {
            $node->removeChild($childNode);
            continue;
        }

        if (vcUblgDomNodeType($childNode) !== 1 || !isset($childNode->tagName)) {
            continue;
        }

        $tag = strtolower($childNode->tagName);
        if (in_array($tag, $removeEntirely, true)) {
            $node->removeChild($childNode);
            continue;
        }

        if (!isset($allowedTags[$tag])) {
            vcUblgUnwrapDomNode($childNode);
            continue;
        }

        if ($tag === 'style') {
            $css = vcUblgSanitizeCss((string) $childNode->textContent, true);
            if ($css === '') {
                $node->removeChild($childNode);
            } else {
                $childNode->nodeValue = $css;
            }
            continue;
        }

        if (method_exists($childNode, 'hasAttributes') && $childNode->hasAttributes() && isset($childNode->attributes) && is_object($childNode->attributes) && method_exists($childNode->attributes, 'item')) {
            $attributes = array();
            $attributeCount = isset($childNode->attributes->length) ? (int) $childNode->attributes->length : 0;
            for ($attributeIndex = 0; $attributeIndex < $attributeCount; $attributeIndex++) {
                $attribute = $childNode->attributes->item($attributeIndex);
                if ($attribute !== null && isset($attribute->nodeName)) {
                    $attributes[] = $attribute;
                }
            }

            foreach ($attributes as $attribute) {
                $attributeName = strtolower($attribute->nodeName);
                if (strpos($attributeName, 'on') === 0 || !in_array($attributeName, $allowedTags[$tag], true)) {
                    $childNode->removeAttribute($attribute->nodeName);
                    continue;
                }

                $attributeValue = trim((string) $attribute->nodeValue);
                if ($attributeName === 'style') {
                    $safeCss = vcUblgSanitizeCss($attributeValue, false);
                    if ($safeCss === '') {
                        $childNode->removeAttribute('style');
                    } else {
                        $childNode->setAttribute('style', $safeCss);
                    }
                    continue;
                }

                if (($attributeName === 'href' || $attributeName === 'src')) {
                    if ($attributeValue === '') {
                        $childNode->removeAttribute($attribute->nodeName);
                        continue;
                    }

                    try {
                        $safeUrl = vcUblgAbsoluteUrl($attributeValue, '', true);
                    } catch (Throwable $exception) {
                        $safeUrl = '';
                    }

                    if ($safeUrl === '') {
                        $childNode->removeAttribute($attribute->nodeName);
                        continue;
                    }

                    $childNode->setAttribute($attribute->nodeName, $safeUrl);
                }

                if ($tag === 'a' && $attributeName === 'target') {
                    if ($attributeValue !== '_blank') {
                        $childNode->removeAttribute('target');
                    } else {
                        $childNode->setAttribute('rel', 'noopener noreferrer');
                    }
                }
            }
        }

        if ($tag === 'img' && !$childNode->hasAttribute('src')) {
            $node->removeChild($childNode);
            continue;
        }

        vcUblgSanitizeDomNode($childNode);
    }
}

/**
 * Retains presentation CSS while rejecting values that can load active or
 * external content. Blog authors are still limited to the allowed HTML tags.
 */
function vcUblgSanitizeCss(string $css, bool $isStylesheet): string
{
    $css = trim(str_replace(array("\r\n", "\r"), "\n", $css));
    if ($css === '') {
        return '';
    }

    if (!$isStylesheet && (strpos($css, '{') !== false || strpos($css, '}') !== false)) {
        return '';
    }

    if (preg_match('/(?:@import|@namespace|expression\\s*\\(|behavior\\s*:|-moz-binding|javascript\\s*:|vbscript\\s*:|url\\s*\\(|<)/i', $css)) {
        return '';
    }

    return $css;
}

function vcUblgUnwrapDomNode($node): void
{
    if (!is_object($node)) {
        return;
    }

    $parentNode = $node->parentNode;
    if (!is_object($parentNode)) {
        return;
    }

    while (isset($node->firstChild) && $node->firstChild !== null) {
        $parentNode->insertBefore($node->firstChild, $node);
    }

    $parentNode->removeChild($node);
}

function vcUblgDomNodeType($node): int
{
    if (!is_object($node) || !isset($node->nodeType)) {
        return 0;
    }

    return (int) $node->nodeType;
}

function vcUblgDomChildNodes($node): array
{
    if (!is_object($node) || !isset($node->childNodes) || !is_object($node->childNodes) || !method_exists($node->childNodes, 'item')) {
        return array();
    }

    $children = array();
    $length = isset($node->childNodes->length) ? (int) $node->childNodes->length : 0;

    for ($index = 0; $index < $length; $index++) {
        $childNode = $node->childNodes->item($index);
        if ($childNode !== null) {
            $children[] = $childNode;
        }
    }

    return $children;
}

function vcUblgPlainText(string $html): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

    return trim($text);
}

function vcUblgExcerpt(string $text, int $length): string
{
    $text = trim($text);
    if ($text === '' || strlen($text) <= $length) {
        return $text;
    }

    return rtrim(substr($text, 0, max(0, $length - 3))) . '...';
}

function vcUblgWordCount(string $text): int
{
    $text = trim($text);
    if ($text === '') {
        return 0;
    }

    $parts = preg_split('/\s+/', $text) ?: array();

    return count(array_filter($parts, static function ($part): bool {
        return trim((string) $part) !== '';
    }));
}

function vcUblgLimitText(string $value, int $length): string
{
    $value = trim($value);
    if ($value === '' || strlen($value) <= $length) {
        return $value;
    }

    return substr($value, 0, $length);
}

function vcUblgNormalizeTags(string $value): string
{
    $parts = preg_split('/[\n,]+/', strtolower($value)) ?: array();
    $tags = array();

    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }

        $part = preg_replace('/\s+/', ' ', $part) ?? $part;
        if (!in_array($part, $tags, true)) {
            $tags[] = $part;
        }
    }

    return implode(', ', $tags);
}

function vcUblgNow(): string
{
    return date('Y-m-d H:i:s');
}

function vcUblgHumanDate(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable $exception) {
        return $value;
    }

    return $date->format('d M Y, h:i A');
}

function vcUblgDateTimeLocalValue(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable $exception) {
        return '';
    }

    return $date->format('Y-m-d\TH:i');
}

function vcUblgSiteUrl(): string
{
    return rtrim((string) SITE_URL, '/');
}

function vcUblgPublicSiteUrl(): string
{
    $profile = vcUblgOrganizationProfile();
    $website = trim((string) ($profile['website'] ?? ''));

    if ($website !== '' && preg_match('~^https?://~i', $website)) {
        return rtrim($website, '/');
    }

    return vcUblgSiteUrl();
}

function vcUblgOrganizationProfile(): array
{
    static $profile = null;

    if ($profile !== null) {
        return $profile;
    }

    $profile = array(
        'organization_name' => '',
        'site_name' => '',
        'website' => rtrim((string) SITE_URL, '/'),
        'logo_url' => '',
        'logo_alt' => '',
        'cover_image_url' => '',
        'primary_email' => '',
        'tagline' => '',
        'short_description' => '',
        'service_area' => '',
        'country' => '',
        'schema_json' => '',
    );

    if (function_exists('vc_cmpy_get')) {
        $profile['organization_name'] = trim((string) vc_cmpy_get('company.name', ''));
        $profile['site_name'] = trim((string) vc_cmpy_get('brand.site_name', ''));
        $profile['website'] = trim((string) vc_cmpy_get('brand.website', $profile['website']));
        $profile['logo_url'] = trim((string) vc_cmpy_get('brand.logo_url', ''));
        $profile['logo_alt'] = trim((string) vc_cmpy_get('brand.logo_alt', ''));
        $profile['cover_image_url'] = trim((string) vc_cmpy_get('brand.og_default_image', ''));
        $primaryEmail = function_exists('vc_cmpy_primary_email') ? vc_cmpy_primary_email() : array();
        $profile['primary_email'] = trim((string) ($primaryEmail['label'] ?? ''));
        $profile['tagline'] = trim((string) vc_cmpy_get('company.tagline', ''));
        $profile['short_description'] = trim((string) vc_cmpy_get('company.short_description', ''));
        $profile['service_area'] = trim((string) vc_cmpy_get('company.service_area', ''));
        $profile['country'] = trim((string) vc_cmpy_get('contact.country', ''));
    }

    $table = vc_db_table('org');

    try {
        $exists = vc_db()->query("SHOW TABLES LIKE " . vc_db()->quote($table))->fetchColumn();
        if ($exists !== false) {
            $statement = vc_db()->query(
                "SELECT * FROM `{$table}`
                 ORDER BY CASE WHEN `profile_key` = 'primary' THEN 0 ELSE 1 END, `status` DESC, `id` ASC
                 LIMIT 1"
            );
            $row = $statement->fetch();

            if (is_array($row)) {
                $fields = array(
                    'organization_name',
                    'site_name',
                    'website',
                    'logo_url',
                    'logo_alt',
                    'cover_image_url',
                    'primary_email',
                    'tagline',
                    'short_description',
                    'service_area',
                    'country',
                    'schema_json',
                );

                foreach ($fields as $field) {
                    $value = trim((string) ($row[$field] ?? ''));
                    if ($value !== '') {
                        $profile[$field] = $value;
                    }
                }
            }
        }
    } catch (Throwable $exception) {
    }

    if (empty($profile['organization_name']) || strpos(strtolower($profile['organization_name']), 'echoes') !== false || strpos(strtolower($profile['organization_name']), 'uniko') !== false) {
        $profile['organization_name'] = 'High Hopes PTE & IELTS';
    }

    if (empty($profile['site_name']) || strpos(strtolower($profile['site_name']), 'echoes') !== false || strpos(strtolower($profile['site_name']), 'uniko') !== false) {
        $profile['site_name'] = 'High Hopes PTE & IELTS';
    }

    if (empty($profile['website']) || strpos(strtolower($profile['website']), 'echoes') !== false || strpos(strtolower($profile['website']), 'uniko') !== false || !preg_match('~^https?://~i', (string) $profile['website'])) {
        $profile['website'] = 'https://highhopesptenielts.com.au/';
    }

    if (empty($profile['cover_image_url']) || strpos(strtolower($profile['cover_image_url']), 'echoes') !== false || strpos(strtolower($profile['cover_image_url']), 'uniko') !== false) {
        $profile['cover_image_url'] = '/assets/imgs/breadcrumb/breadcrumb.png';
    }

    if (empty($profile['logo_url']) || strpos(strtolower($profile['logo_url']), 'echoes') !== false || strpos(strtolower($profile['logo_url']), 'uniko') !== false) {
        $profile['logo_url'] = '/assets/imgs/logo/logo.webp';
    }

    return $profile;
}

function vcUblgIso8601(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    try {
        $date = new DateTimeImmutable(str_replace('T', ' ', $value));
    } catch (Throwable $exception) {
        return '';
    }

    return $date->format(DATE_ATOM);
}

function vcUblgBuildAutoSchemaJson(array $post): string
{
    $profile = vcUblgOrganizationProfile();
    $headline = trim((string) ($post['title'] ?? ''));
    $description = trim((string) ($post['description'] ?? $post['excerpt'] ?? ''));
    $canonicalUrl = trim((string) ($post['canonical_url'] ?? ''));
    $featuredImage = trim((string) ($post['featured_image'] ?? ''));
    $organizationName = trim((string) ($profile['organization_name'] !== '' ? $profile['organization_name'] : ($profile['site_name'] ?? 'Organization')));
    $siteName = trim((string) ($profile['site_name'] !== '' ? $profile['site_name'] : $organizationName));
    $logoUrl = vcUblgAbsoluteUrl((string) ($profile['logo_url'] ?? ''), '', true);
    $coverImageUrl = vcUblgNormalizeBlogMediaUrl((string) ($profile['cover_image_url'] ?? ''));
    $authorName = trim((string) ($post['author_name'] ?? VC_UBLG_DEFAULT_AUTHOR));
    $keywords = trim((string) ($post['tags_csv'] ?? ''));
    $faqItems = vcUblgNormalizeFaqItems($post['faq_items'] ?? array());

    if ($headline === '') {
        $headline = 'Draft Blog Post';
    }

    if ($description === '') {
        $description = trim((string) ($profile['short_description'] ?? ''));
    }

    if ($canonicalUrl === '') {
        $canonicalUrl = vcUblgPublicSiteUrl();
    }

    if ($featuredImage === '') {
        $featuredImage = $coverImageUrl;
    } else {
        $featuredImage = vcUblgNormalizeBlogMediaUrl($featuredImage);
    }

    $blogPosting = array(
        '@type' => 'BlogPosting',
        'headline' => $headline,
        'description' => $description,
        'url' => $canonicalUrl,
        'mainEntityOfPage' => array(
            '@type' => 'WebPage',
            '@id' => $canonicalUrl,
        ),
        'author' => array(
            '@type' => 'Person',
            'name' => $authorName !== '' ? $authorName : $organizationName,
        ),
        'publisher' => array(
            '@type' => 'Organization',
            'name' => $siteName !== '' ? $siteName : $organizationName,
        ),
    );

    if ($featuredImage !== '') {
        $blogPosting['image'] = array($featuredImage);
    }

    if ($logoUrl !== '') {
        $blogPosting['publisher']['logo'] = array(
            '@type' => 'ImageObject',
            'url' => $logoUrl,
        );
    }

    if (trim((string) ($post['category_name'] ?? '')) !== '') {
        $blogPosting['articleSection'] = trim((string) $post['category_name']);
    }

    if ($keywords !== '') {
        $blogPosting['keywords'] = $keywords;
    }

    $publishedAt = vcUblgIso8601((string) ($post['published_at'] ?? ''));
    if ($publishedAt !== '') {
        $blogPosting['datePublished'] = $publishedAt;
    }

    $updatedAt = vcUblgIso8601((string) ($post['updated_at'] ?? ''));
    if ($updatedAt !== '') {
        $blogPosting['dateModified'] = $updatedAt;
    }

    if ($description !== '') {
        $blogPosting['articleBody'] = $description;
    }

    if ($faqItems === array()) {
        $schema = array('@context' => 'https://schema.org') + $blogPosting;
        $json = json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        return is_string($json) ? $json : '';
    }

    $faqPage = array(
        '@type' => 'FAQPage',
        'mainEntity' => array(),
    );

    foreach ($faqItems as $item) {
        $faqPage['mainEntity'][] = array(
            '@type' => 'Question',
            'name' => (string) ($item['question'] ?? ''),
            'acceptedAnswer' => array(
                '@type' => 'Answer',
                'text' => (string) ($item['answer'] ?? ''),
            ),
        );
    }

    $schema = array(
        '@context' => 'https://schema.org',
        '@graph' => array($blogPosting, $faqPage),
    );
    $json = json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

    return is_string($json) ? $json : '';
}

function vcUblgImageDirectory(string $projectRoot): string
{
    return $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'blog';
}

function vcUblgEnsureTableColumn(string $table, string $column, string $definition): void
{
    $statement = vc_db()->query("SHOW COLUMNS FROM `{$table}` LIKE " . vc_db()->quote($column));

    if ($statement->fetch() === false) {
        vc_db()->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    }
}

function vcUblgDecodeFaqJson(string $value): array
{
    $decoded = json_decode(trim($value), true);

    return vcUblgNormalizeFaqItems(is_array($decoded) ? $decoded : array());
}

function vcUblgNormalizeFaqItems($items): array
{
    if (!is_array($items)) {
        return array();
    }

    $normalized = array();

    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $question = vcUblgLimitText(trim((string) ($item['question'] ?? '')), 255);
        $answer = trim(str_replace(array("\r\n", "\r"), "\n", (string) ($item['answer'] ?? '')));
        $answer = vcUblgLimitText($answer, 5000);

        if ($question === '' && $answer === '') {
            continue;
        }

        if ($question === '' || $answer === '') {
            continue;
        }

        $normalized[] = array(
            'question' => $question,
            'answer' => $answer,
        );

        if (count($normalized) >= 25) {
            break;
        }
    }

    return $normalized;
}

function vcUblgEncodeFaqJson(array $items): ?string
{
    if ($items === array()) {
        return null;
    }

    $encoded = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($encoded)) {
        throw new RuntimeException('FAQ data could not be encoded.', 500);
    }

    return $encoded;
}

function vcUblgBuildFaqHtml(array $items): string
{
    if ($items === array()) {
        return '';
    }

    $lines = array(
        VC_UBLG_FAQ_START,
        '<h2>Frequently Asked Questions</h2>',
        '<ol>',
    );

    foreach ($items as $item) {
        $question = htmlspecialchars((string) ($item['question'] ?? ''), ENT_QUOTES, 'UTF-8');
        $answer = nl2br(htmlspecialchars((string) ($item['answer'] ?? ''), ENT_QUOTES, 'UTF-8'), false);

        $lines[] = '<li><p><strong>' . $question . '</strong></p><p>' . $answer . '</p></li>';
    }

    $lines[] = '</ol>';
    $lines[] = VC_UBLG_FAQ_END;

    return implode("\n", $lines);
}

function vcUblgStripManagedFaqHtml(string $html): string
{
    if (strpos($html, VC_UBLG_FAQ_START) === false || strpos($html, VC_UBLG_FAQ_END) === false) {
        return trim($html);
    }

    $pattern = '/' . preg_quote(VC_UBLG_FAQ_START, '/') . '.*?' . preg_quote(VC_UBLG_FAQ_END, '/') . '/s';

    return trim((string) (preg_replace($pattern, '', $html) ?? $html));
}

function vcUblgFetchMediaLibraryImages(string $projectRoot): array
{
    $directory = vcUblgImageDirectory($projectRoot);
    if (!is_dir($directory)) {
        return array();
    }

    $items = array();
    $iterator = new DirectoryIterator($directory);

    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }

        $extension = strtolower((string) $fileInfo->getExtension());
        if (!in_array($extension, VC_UBLG_ALLOWED_IMAGE_EXTENSIONS, true)) {
            continue;
        }

        $filename = (string) $fileInfo->getFilename();
        $basename = (string) pathinfo($filename, PATHINFO_FILENAME);
        $modifiedAt = (int) $fileInfo->getMTime();

        $items[] = array(
            'name' => $filename,
            'url' => vcUblgBlogImageBaseUrl() . rawurlencode($filename),
            'alt' => vcUblgMediaAltFromFilename($basename),
            'size' => (int) $fileInfo->getSize(),
            'modified_at' => date('Y-m-d H:i:s', $modifiedAt),
            'human_modified_at' => date('d M Y, h:i A', $modifiedAt),
        );
    }

    usort(
        $items,
        static function (array $left, array $right): int {
            $leftTime = strtotime((string) ($left['modified_at'] ?? '')) ?: 0;
            $rightTime = strtotime((string) ($right['modified_at'] ?? '')) ?: 0;

            if ($leftTime === $rightTime) {
                return strcasecmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? ''));
            }

            return $rightTime <=> $leftTime;
        }
    );

    return $items;
}

function vcUblgEnsureImageDirectory(string $projectRoot): void
{
    $directory = vcUblgImageDirectory($projectRoot);
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Blog image directory could not be created.', 500);
    }
}

function vcUblgBlogImageBaseUrl(): string
{
    return '/assets/img/blog/';
}

function vcUblgMediaAltFromFilename(string $value): string
{
    $value = trim(preg_replace('/[-_]+/', ' ', $value) ?? $value);
    $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);

    return $value === '' ? 'Blog image' : ucwords($value);
}

function vcUblgRegisterFatalLogger(string $projectRoot): void
{
    register_shutdown_function(
        static function () use ($projectRoot): void {
            $error = error_get_last();
            if (!is_array($error)) {
                return;
            }

            $fatalTypes = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR);
            $type = (int) ($error['type'] ?? 0);
            if (!in_array($type, $fatalTypes, true)) {
                return;
            }

            $logPath = $projectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'ublg-fatal.log';
            $message = '[' . date('Y-m-d H:i:s') . '] '
                . 'Type ' . $type
                . ' in ' . (string) ($error['file'] ?? 'unknown')
                . ' on line ' . (string) ($error['line'] ?? '0')
                . ': ' . trim((string) ($error['message'] ?? 'Unknown fatal error.'))
                . PHP_EOL;
            @file_put_contents($logPath, $message, FILE_APPEND);
        }
    );
}

function vcUblgLogActionException(string $projectRoot, string $action, Throwable $exception): void
{
    $logPath = $projectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'ublg-action.log';
    $message = '[' . date('Y-m-d H:i:s') . '] '
        . 'Action=' . ($action !== '' ? $action : 'page')
        . ' | ' . get_class($exception)
        . ' | Code=' . (int) $exception->getCode()
        . ' | Message=' . trim((string) $exception->getMessage())
        . PHP_EOL
        . trim((string) $exception->getTraceAsString())
        . PHP_EOL . PHP_EOL;
    @file_put_contents($logPath, $message, FILE_APPEND);
}
