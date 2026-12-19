<?php
declare(strict_types=1);

const VC_FM_MAX_UPLOAD_SIZE = 26214400;

$vcFmSessionBootstrap = $_SERVER['DOCUMENT_ROOT'] . '/vc-db/vc-ss.php';

if (is_file($vcFmSessionBootstrap)) {
    require_once $vcFmSessionBootstrap;
}

$vcFmProjectRoot = realpath(dirname(__DIR__, 3));

if ($vcFmProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcFmRootDirectory = $vcFmProjectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img';
$vcFmRootUrl = '/assets/img';
$vcFmAction = trim((string) ($_GET['action'] ?? ''));

if ($vcFmAction !== '') {
    try {
        switch ($vcFmAction) {
            case 'list':
                $vcFmPath = vcFmNormalizedPath((string) ($_GET['path'] ?? ''));
                vcFmJson(
                    array(
                        'ok' => true,
                        'data' => vcFmListPayload($vcFmRootDirectory, $vcFmRootUrl, $vcFmPath),
                    )
                );
                break;

            case 'upload':
                vcFmRequirePost();
                $vcFmUploadPath = vcFmNormalizedPath((string) ($_POST['path'] ?? ''));
                $vcFmUploadedItems = vcFmUploadItems($vcFmRootDirectory, $vcFmRootUrl, $vcFmUploadPath, $_FILES['files'] ?? null);
                vcFmJson(
                    array(
                        'ok' => true,
                        'message' => count($vcFmUploadedItems) . ' item(s) uploaded successfully.',
                        'items' => $vcFmUploadedItems,
                    )
                );
                break;

            case 'create_folder':
                vcFmRequirePost();
                $vcFmPayload = vcFmPayload();
                $vcFmCurrentPath = vcFmNormalizedPath((string) ($vcFmPayload['path'] ?? ''));
                $vcFmNewFolderPath = vcFmCreateFolder($vcFmRootDirectory, $vcFmCurrentPath, (string) ($vcFmPayload['name'] ?? ''));
                vcFmJson(
                    array(
                        'ok' => true,
                        'message' => 'Folder created successfully.',
                        'path' => $vcFmNewFolderPath,
                    )
                );
                break;

            case 'rename':
                vcFmRequirePost();
                $vcFmPayload = vcFmPayload();
                $vcFmItemPath = vcFmNormalizedPath((string) ($vcFmPayload['path'] ?? ''));
                $vcFmRenamedPath = vcFmRenameItem($vcFmRootDirectory, $vcFmItemPath, (string) ($vcFmPayload['new_name'] ?? ''));
                vcFmJson(
                    array(
                        'ok' => true,
                        'message' => 'Item renamed successfully.',
                        'path' => $vcFmRenamedPath,
                    )
                );
                break;

            case 'duplicate':
                vcFmRequirePost();
                $vcFmPayload = vcFmPayload();
                $vcFmItemPath = vcFmNormalizedPath((string) ($vcFmPayload['path'] ?? ''));
                $vcFmDuplicatePath = vcFmDuplicateItem($vcFmRootDirectory, $vcFmItemPath);
                vcFmJson(
                    array(
                        'ok' => true,
                        'message' => 'File duplicated successfully.',
                        'path' => $vcFmDuplicatePath,
                    )
                );
                break;

            case 'delete':
                vcFmRequirePost();
                $vcFmPayload = vcFmPayload();
                $vcFmItemPath = vcFmNormalizedPath((string) ($vcFmPayload['path'] ?? ''));
                vcFmDeleteItem($vcFmRootDirectory, $vcFmItemPath);
                vcFmJson(
                    array(
                        'ok' => true,
                        'message' => 'Item deleted successfully.',
                    )
                );
                break;

            default:
                throw new RuntimeException('Unknown action.', 404);
        }
    } catch (Throwable $exception) {
        $vcFmStatus = (int) $exception->getCode();
        if ($vcFmStatus < 400 || $vcFmStatus > 599) {
            $vcFmStatus = 400;
        }

        vcFmJson(
            array(
                'ok' => false,
                'message' => $exception->getMessage(),
            ),
            $vcFmStatus
        );
    }
}

$vcFmUploadAccept = implode(',', array_map(static fn(string $ext): string => '.' . $ext, vcFmAllowedUploadExtensions()));
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcFmPage .content-wrapper {
      background: linear-gradient(180deg, #f5f7fb 0%, #eef3f9 100%);
    }

    .vcFmShell {
      display: grid;
      gap: 18px;
    }

    .vcFmTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .vcFmTitle {
      margin: 0;
      color: #0f172a;
      font-size: 24px;
      font-weight: 700;
      line-height: 1.15;
    }

    .vcFmCopy {
      margin: 8px 0 0;
      max-width: 76ch;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    .vcFmTools {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcFmBtn {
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

    .vcFmBtn:hover {
      color: #083f88;
      border-color: rgba(8, 63, 136, 0.2);
      box-shadow: 0 10px 24px rgba(8, 63, 136, 0.08);
    }

    .vcFmBtn.is-primary {
      background: linear-gradient(135deg, #083f88 0%, #1367d1 100%);
      color: #ffffff;
      border-color: transparent;
      box-shadow: 0 14px 28px rgba(8, 63, 136, 0.18);
    }

    .vcFmBtn.is-danger:hover {
      color: #dc2626;
      border-color: rgba(220, 38, 38, 0.22);
      box-shadow: 0 10px 22px rgba(220, 38, 38, 0.08);
    }

    .vcFmBtn[disabled] {
      opacity: 0.6;
      cursor: not-allowed;
      box-shadow: none;
    }

    .vcFmStats {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
    }

    .vcFmStatCard,
    .vcFmSidebarCard,
    .vcFmMainCard {
      border: 1px solid #dde5f0;
      border-radius: 18px;
      background: #ffffff;
      box-shadow: 0 16px 36px rgba(15, 23, 42, 0.05);
    }

    .vcFmStatCard {
      padding: 18px;
    }

    .vcFmStatLabel {
      margin: 0 0 8px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }

    .vcFmStatValue {
      margin: 0;
      color: #0f172a;
      font-size: 22px;
      font-weight: 700;
      line-height: 1.1;
    }

    .vcFmWorkspace {
      display: grid;
      grid-template-columns: 290px minmax(0, 1fr);
      gap: 18px;
      align-items: start;
    }

    .vcFmSidebarCard,
    .vcFmMainCard {
      padding: 18px;
    }

    .vcFmSectionTitle {
      margin: 0 0 12px;
      color: #0f172a;
      font-size: 14px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }

    .vcFmTree {
      display: grid;
      gap: 4px;
      max-height: calc(100vh - 310px);
      overflow: auto;
      padding-right: 4px;
    }

    .vcFmTreeNode {
      display: grid;
      gap: 4px;
    }

    .vcFmTreeItem {
      display: flex;
      align-items: center;
      gap: 8px;
      min-height: 38px;
      padding: 0 12px;
      border-radius: 12px;
      color: #334155;
      cursor: pointer;
      transition: 0.16s ease;
      font-size: 13px;
      font-weight: 600;
    }

    .vcFmTreeItem:hover {
      background: #f8fbff;
      color: #083f88;
    }

    .vcFmTreeItem.is-active {
      background: #edf5ff;
      color: #083f88;
      border: 1px solid rgba(8, 63, 136, 0.12);
    }

    .vcFmTreeChildren {
      display: grid;
      gap: 4px;
      margin-left: 14px;
      padding-left: 10px;
      border-left: 1px dashed #d7e0ed;
    }

    .vcFmBreadcrumbs {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 14px;
    }

    .vcFmCrumb {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      min-height: 34px;
      padding: 0 12px;
      border-radius: 999px;
      background: #f8fbff;
      border: 1px solid #dbe4ef;
      color: #0f172a;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }

    .vcFmCrumb.is-current {
      color: #083f88;
      border-color: rgba(8, 63, 136, 0.14);
      background: #edf5ff;
      cursor: default;
    }

    .vcFmToolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      margin-bottom: 14px;
    }

    .vcFmSearchWrap {
      position: relative;
      flex: 1 1 320px;
      min-width: 240px;
    }

    .vcFmSearchWrap i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      font-size: 18px;
    }

    .vcFmSearch,
    .vcFmSelect {
      min-height: 42px;
      border-radius: 12px;
      border: 1px solid #d9e2ee;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      box-shadow: none;
    }

    .vcFmSearch {
      width: 100%;
      padding: 0 14px 0 42px;
    }

    .vcFmSelect {
      min-width: 180px;
      padding: 0 14px;
    }

    .vcFmSearch:focus,
    .vcFmSelect:focus {
      outline: none;
      border-color: rgba(8, 63, 136, 0.28);
      box-shadow: 0 0 0 4px rgba(8, 63, 136, 0.08);
    }

    .vcFmDropzone {
      width: 100%;
      border: 2px dashed #ced9e8;
      border-radius: 18px;
      background: linear-gradient(180deg, #fbfdff 0%, #f5f9ff 100%);
      padding: 18px;
      display: grid;
      gap: 12px;
      transition: 0.18s ease;
      margin-bottom: 16px;
    }

    .vcFmDropzone.is-dragover {
      border-color: #083f88;
      box-shadow: 0 0 0 5px rgba(8, 63, 136, 0.08);
      background: #f8fbff;
    }

    .vcFmDropTop {
      display: flex;
      align-items: center;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcFmDropIcon {
      width: 48px;
      height: 48px;
      border-radius: 14px;
      background: rgba(8, 63, 136, 0.08);
      color: #083f88;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      flex: 0 0 auto;
    }

    .vcFmDropTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 700;
    }

    .vcFmDropCopy {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.65;
    }

    .vcFmDropActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcFmDropNote {
      color: #64748b;
      font-size: 12px;
      line-height: 1.6;
    }

    .vcFmUploadInput {
      display: none;
    }

    .vcFmTableWrap {
      border: 1px solid #e0e8f2;
      border-radius: 18px;
      overflow: hidden;
      background: #ffffff;
    }

    .vcFmTableScroller {
      overflow: auto;
    }

    .vcFmTable {
      width: 100%;
      min-width: 980px;
      border-collapse: collapse;
    }

    .vcFmTable thead th {
      background: #f8fbff;
      color: #475569;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      padding: 14px 16px;
      border-bottom: 1px solid #e4ebf4;
      white-space: nowrap;
    }

    .vcFmTable tbody td {
      padding: 14px 16px;
      border-bottom: 1px solid #edf2f7;
      color: #0f172a;
      font-size: 13px;
      vertical-align: middle;
    }

    .vcFmTable tbody tr:hover {
      background: #fbfdff;
    }

    .vcFmTable tbody tr.is-folder {
      background: linear-gradient(180deg, #fffdf7 0%, #ffffff 100%);
    }

    .vcFmNameCell {
      display: flex;
      align-items: center;
      gap: 12px;
      min-width: 240px;
    }

    .vcFmThumb {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      overflow: hidden;
      background: #eff4f9;
      border: 1px solid #dde6f0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: #64748b;
      font-size: 18px;
      flex: 0 0 auto;
    }

    .vcFmThumb img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .vcFmNameStack {
      display: grid;
      gap: 2px;
      min-width: 0;
    }

    .vcFmItemName {
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
      line-height: 1.4;
      word-break: break-word;
    }

    .vcFmItemMeta {
      color: #64748b;
      font-size: 11px;
      line-height: 1.5;
    }

    .vcFmRowBtn {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      border: 1px solid #dbe4ef;
      background: #ffffff;
      color: #334155;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      transition: 0.18s ease;
    }

    .vcFmRowBtn:hover {
      color: #083f88;
      border-color: rgba(8, 63, 136, 0.22);
      box-shadow: 0 8px 18px rgba(8, 63, 136, 0.08);
    }

    .vcFmRowBtn.is-danger:hover {
      color: #dc2626;
      border-color: rgba(220, 38, 38, 0.22);
      box-shadow: 0 8px 18px rgba(220, 38, 38, 0.08);
    }

    .vcFmActions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
      min-width: 170px;
    }

    .vcFmEmpty {
      padding: 42px 20px;
      text-align: center;
      color: #64748b;
      font-size: 14px;
    }

    .vcFmEmpty strong {
      display: block;
      margin-bottom: 6px;
      color: #0f172a;
      font-size: 15px;
    }

    .vcFmModal {
      position: fixed;
      inset: 0;
      z-index: 1090;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background: rgba(2, 6, 23, 0.56);
      backdrop-filter: blur(6px);
    }

    .vcFmModal[hidden] {
      display: none;
    }

    .vcFmModalCard {
      width: min(980px, 100%);
      max-height: calc(100vh - 40px);
      overflow: auto;
      border-radius: 22px;
      background: #ffffff;
      box-shadow: 0 30px 70px rgba(15, 23, 42, 0.22);
    }

    .vcFmModalHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      padding: 22px 24px;
      border-bottom: 1px solid #e7edf5;
    }

    .vcFmModalTitle {
      margin: 0;
      color: #0f172a;
      font-size: 22px;
      font-weight: 700;
      line-height: 1.2;
      word-break: break-word;
    }

    .vcFmModalSub {
      margin-top: 6px;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    .vcFmModalClose {
      width: 42px;
      height: 42px;
      border-radius: 12px;
      border: 1px solid #dbe4ef;
      background: #ffffff;
      color: #0f172a;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
    }

    .vcFmModalBody {
      padding: 24px;
      display: grid;
      grid-template-columns: minmax(0, 1.1fr) minmax(300px, 0.9fr);
      gap: 20px;
    }

    .vcFmPreviewPanel,
    .vcFmInfoPanel {
      border: 1px solid #e7edf5;
      border-radius: 18px;
      background: #f8fbff;
      padding: 18px;
    }

    .vcFmPreviewBox {
      border-radius: 16px;
      overflow: hidden;
      background: #eef2f7;
      min-height: 320px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #64748b;
      font-size: 15px;
      text-align: center;
    }

    .vcFmPreviewBox img {
      width: 100%;
      max-height: 72vh;
      object-fit: contain;
      display: block;
      background: #ffffff;
    }

    .vcFmInfoGrid {
      display: grid;
      gap: 12px;
    }

    .vcFmInfoItem {
      border: 1px solid #e7edf5;
      border-radius: 14px;
      background: #ffffff;
      padding: 14px;
    }

    .vcFmInfoLabel {
      display: block;
      margin-bottom: 6px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
    }

    .vcFmInfoValue {
      color: #0f172a;
      font-size: 13px;
      line-height: 1.7;
      word-break: break-word;
      white-space: pre-wrap;
    }

    .vcFmModalActions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      margin-top: 16px;
    }

    .vcFmToast {
      position: fixed;
      right: 24px;
      bottom: 24px;
      z-index: 1080;
      min-width: 260px;
      max-width: 360px;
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

    .vcFmToast.is-visible {
      transform: translateY(0);
      opacity: 1;
    }

    .vcFmToast.is-success {
      border-color: rgba(34, 197, 94, 0.28);
    }

    .vcFmToast.is-error {
      border-color: rgba(220, 38, 38, 0.28);
    }

    .vcFmSwalPopup {
      width: min(24rem, calc(100vw - 24px));
      padding: 1.15rem;
      border-radius: 18px;
    }

    .vcFmSwalTitle {
      font-size: 20px;
      line-height: 1.25;
    }

    .vcFmSwalText {
      font-size: 14px;
      line-height: 1.6;
    }

    .vcFmSwalBtn {
      min-width: 100px;
      min-height: 40px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      margin: 0 4px;
    }

    @media (max-width: 1399px) {
      .vcFmWorkspace {
        grid-template-columns: 260px minmax(0, 1fr);
      }
    }

    @media (max-width: 1199px) {
      .vcFmStats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 991px) {
      .vcFmWorkspace {
        grid-template-columns: 1fr;
      }

      .vcFmTree {
        max-height: 320px;
      }

      .vcFmModalBody {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 767px) {
      .vcFmStats {
        grid-template-columns: 1fr;
      }

      .vcFmToolbar,
      .vcFmDropTop,
      .vcFmDropActions,
      .vcFmModalActions {
        flex-direction: column;
        align-items: stretch;
      }

      .vcFmSelect,
      .vcFmBtn {
        width: 100%;
      }

      .vcFmModal {
        padding: 12px;
      }

      .vcFmModalHead,
      .vcFmModalBody {
        padding-left: 18px;
        padding-right: 18px;
      }

      .vcFmToast {
        left: 16px;
        right: 16px;
        min-width: 0;
        max-width: none;
      }
    }
  </style>
</head>

<body>
  <div class="container-scroller vcFmPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcFmShell">
            <section class="vcFmTop">
              <div>
                <h1 class="vcFmTitle">File Manager</h1>
              </div>
              <div class="vcFmTools">
                <button type="button" class="vcFmBtn" id="vcFmRefresh"><i class="mdi mdi-refresh"></i> Refresh</button>
                <button type="button" class="vcFmBtn is-primary" id="vcFmCreateFolder"><i class="mdi mdi-folder-plus-outline"></i> New Folder</button>
              </div>
            </section>

            <section class="vcFmStats">
              <article class="vcFmStatCard">
                <p class="vcFmStatLabel">Total Folders</p>
                <h2 class="vcFmStatValue" id="vcFmStatFolders">0</h2>
              </article>
              <article class="vcFmStatCard">
                <p class="vcFmStatLabel">Total Files</p>
                <h2 class="vcFmStatValue" id="vcFmStatFiles">0</h2>
              </article>
              <article class="vcFmStatCard">
                <p class="vcFmStatLabel">Total Size</p>
                <h2 class="vcFmStatValue" id="vcFmStatSize">0 B</h2>
              </article>
            </section>

            <section class="vcFmWorkspace">
              <aside class="vcFmSidebarCard">
                <h2 class="vcFmSectionTitle">Folders</h2>
                <div id="vcFmTree" class="vcFmTree"></div>
              </aside>

              <div class="vcFmMainCard">
                <div id="vcFmBreadcrumbs" class="vcFmBreadcrumbs"></div>

                <div class="vcFmDropzone" id="vcFmDropzone">
                  <div class="vcFmDropTop">
                    <span class="vcFmDropIcon"><i class="mdi mdi-cloud-upload-outline"></i></span>
                    <div>
                      <h2 class="vcFmDropTitle">Upload into Current Folder</h2>
                      <p class="vcFmDropCopy">Drag and drop one or more files here, or browse manually.</p>
                    </div>
                  </div>
                  <div class="vcFmDropActions">
                    <button type="button" class="vcFmBtn" id="vcFmBrowse"><i class="mdi mdi-folder-upload-outline"></i> Browse Files</button>
                    <button type="button" class="vcFmBtn" id="vcFmClearUpload" hidden><i class="mdi mdi-close-circle-outline"></i> Clear Selection</button>
                    <input type="file" id="vcFmUploadInput" class="vcFmUploadInput" accept="<?= htmlspecialchars($vcFmUploadAccept, ENT_QUOTES, 'UTF-8'); ?>" multiple>
                  </div>
                  <div class="vcFmDropNote" id="vcFmDropNote">Allowed uploads: common static asset files only. Max <?= htmlspecialchars(vcFmHumanSize(VC_FM_MAX_UPLOAD_SIZE), ENT_QUOTES, 'UTF-8'); ?> per file.</div>
                </div>

                <div class="vcFmToolbar">
                  <label class="vcFmSearchWrap">
                    <i class="mdi mdi-magnify"></i>
                    <input type="search" class="vcFmSearch" id="vcFmSearch" placeholder="Search by name, type, size, or resolution">
                  </label>
                  <select class="vcFmSelect" id="vcFmSort">
                    <option value="folders_latest">Folders First</option>
                    <option value="latest">Latest First</option>
                    <option value="oldest">Oldest First</option>
                    <option value="name_asc">Name A to Z</option>
                    <option value="name_desc">Name Z to A</option>
                    <option value="size_desc">Largest First</option>
                    <option value="size_asc">Smallest First</option>
                  </select>
                </div>

                <div class="vcFmTableWrap">
                  <div class="vcFmTableScroller">
                    <table class="vcFmTable">
                      <thead>
                        <tr>
                          <th>Name</th>
                          <th>Type</th>
                          <th>Size</th>
                          <th>Resolution</th>
                          <th>Modified</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody id="vcFmTableBody"></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <div class="vcFmToast" id="vcFmToast"></div>

  <div class="vcFmModal" id="vcFmModal" hidden>
    <div class="vcFmModalCard" role="dialog" aria-modal="true" aria-labelledby="vcFmModalTitle">
      <div class="vcFmModalHead">
        <div>
          <h3 class="vcFmModalTitle" id="vcFmModalTitle">Item Preview</h3>
          <div class="vcFmModalSub" id="vcFmModalSub"></div>
        </div>
        <button type="button" class="vcFmModalClose" id="vcFmModalClose"><i class="mdi mdi-close"></i></button>
      </div>
      <div class="vcFmModalBody">
        <div class="vcFmPreviewPanel">
          <div class="vcFmPreviewBox" id="vcFmPreviewBox"></div>
        </div>
        <div class="vcFmInfoPanel">
          <div class="vcFmInfoGrid" id="vcFmModalMeta"></div>
          <div class="vcFmModalActions">
            <button type="button" class="vcFmBtn" id="vcFmModalOpen"><i class="mdi mdi-open-in-new"></i> Open</button>
            <button type="button" class="vcFmBtn" id="vcFmModalCopyUrl"><i class="mdi mdi-link-variant"></i> Copy URL</button>
            <button type="button" class="vcFmBtn" id="vcFmModalRename"><i class="mdi mdi-pencil-outline"></i> Rename</button>
            <button type="button" class="vcFmBtn" id="vcFmModalDuplicate"><i class="mdi mdi-content-copy"></i> Duplicate</button>
            <button type="button" class="vcFmBtn is-danger" id="vcFmModalDelete"><i class="mdi mdi-trash-can-outline"></i> Delete</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    (function () {
      const endpoint = <?= json_encode(strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') ?: '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
      const tree = document.getElementById('vcFmTree');
      const breadcrumbs = document.getElementById('vcFmBreadcrumbs');
      const tableBody = document.getElementById('vcFmTableBody');
      const searchInput = document.getElementById('vcFmSearch');
      const sortSelect = document.getElementById('vcFmSort');
      const refreshButton = document.getElementById('vcFmRefresh');
      const createFolderButton = document.getElementById('vcFmCreateFolder');
      const browseButton = document.getElementById('vcFmBrowse');
      const clearUploadButton = document.getElementById('vcFmClearUpload');
      const uploadInput = document.getElementById('vcFmUploadInput');
      const dropzone = document.getElementById('vcFmDropzone');
      const dropNote = document.getElementById('vcFmDropNote');
      const statFolders = document.getElementById('vcFmStatFolders');
      const statFiles = document.getElementById('vcFmStatFiles');
      const statSize = document.getElementById('vcFmStatSize');
      const toast = document.getElementById('vcFmToast');
      const modal = document.getElementById('vcFmModal');
      const modalClose = document.getElementById('vcFmModalClose');
      const modalTitle = document.getElementById('vcFmModalTitle');
      const modalSub = document.getElementById('vcFmModalSub');
      const previewBox = document.getElementById('vcFmPreviewBox');
      const modalMeta = document.getElementById('vcFmModalMeta');
      const modalOpen = document.getElementById('vcFmModalOpen');
      const modalCopyUrl = document.getElementById('vcFmModalCopyUrl');
      const modalRename = document.getElementById('vcFmModalRename');
      const modalDuplicate = document.getElementById('vcFmModalDuplicate');
      const modalDelete = document.getElementById('vcFmModalDelete');

      const defaultDropNote = 'Allowed uploads: common static asset files only. Max <?= htmlspecialchars(vcFmHumanSize(VC_FM_MAX_UPLOAD_SIZE), ENT_QUOTES, 'UTF-8'); ?> per file.';

      const state = {
        currentPath: '',
        currentItems: [],
        filteredItems: [],
        tree: [],
        breadcrumbs: [],
        stats: null,
        activePath: '',
        search: '',
        sort: sortSelect.value || 'folders_latest',
        toastTimer: null,
        isBusy: false,
        dragDepth: 0
      };

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function buildUrl(action, path) {
        const url = new URL(endpoint, window.location.origin);
        url.searchParams.set('action', action);
        if (typeof path === 'string') {
          url.searchParams.set('path', path);
        }
        return url.toString();
      }

      function request(action, options) {
        const settings = options || {};
        const url = buildUrl(action, settings.path);
        return fetch(url, {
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

      function requestUpload(path, files) {
        const formData = new FormData();
        formData.append('path', path);
        Array.from(files).forEach(function (file) {
          formData.append('files[]', file);
        });

        return fetch(buildUrl('upload'), {
          method: 'POST',
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: formData,
          credentials: 'same-origin'
        }).then(function (response) {
          return response.json().catch(function () {
            return { ok: false, message: 'Invalid server response.' };
          }).then(function (payload) {
            if (!response.ok || !payload.ok) {
              throw new Error(payload && payload.message ? payload.message : 'Upload failed.');
            }
            return payload;
          });
        });
      }

      function showToast(message, tone) {
        toast.textContent = message || '';
        toast.className = 'vcFmToast is-visible';
        if (tone) {
          toast.classList.add('is-' + tone);
        }
        window.clearTimeout(state.toastTimer);
        state.toastTimer = window.setTimeout(function () {
          toast.className = 'vcFmToast';
        }, 3000);
      }

      function swalBase(options) {
        return window.Swal.fire(Object.assign({
          width: '24rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcFmSwalPopup',
            title: 'vcFmSwalTitle',
            htmlContainer: 'vcFmSwalText',
            confirmButton: 'vcFmSwalBtn',
            cancelButton: 'vcFmSwalBtn'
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

      function setBusy(isBusy, noteText) {
        state.isBusy = isBusy;
        refreshButton.disabled = isBusy;
        createFolderButton.disabled = isBusy;
        browseButton.disabled = isBusy;
        sortSelect.disabled = isBusy;
        searchInput.disabled = isBusy;
        uploadInput.disabled = isBusy;
        clearUploadButton.hidden = isBusy || uploadInput.files.length === 0;
        dropNote.textContent = noteText || defaultDropNote;
      }

      function renderStats() {
        const stats = state.stats || {};
        statFolders.textContent = String(stats.total_folders || 0);
        statFiles.textContent = String(stats.total_files || 0);
        statSize.textContent = stats.total_size_text || '0 B';
      }

      function renderBreadcrumbs() {
        if (!Array.isArray(state.breadcrumbs) || state.breadcrumbs.length === 0) {
          breadcrumbs.innerHTML = '';
          return;
        }

        breadcrumbs.innerHTML = state.breadcrumbs.map(function (crumb, index) {
          const current = index === state.breadcrumbs.length - 1;
          return '<button type="button" class="vcFmCrumb' + (current ? ' is-current' : '') + '" data-path="' + escapeHtml(crumb.path) + '"' + (current ? ' disabled' : '') + '>' +
            '<i class="mdi ' + (index === 0 ? 'mdi-home-outline' : 'mdi-folder-outline') + '"></i>' +
            escapeHtml(crumb.label) +
          '</button>';
        }).join('');
      }

      function renderTreeNode(node) {
        const activeClass = node.path === state.currentPath ? ' is-active' : '';
        const iconClass = node.path === state.currentPath ? 'mdi-folder-open-outline' : 'mdi-folder-outline';
        const children = Array.isArray(node.children) && node.children.length
          ? '<div class="vcFmTreeChildren">' + node.children.map(renderTreeNode).join('') + '</div>'
          : '';

        return '<div class="vcFmTreeNode">' +
          '<button type="button" class="vcFmTreeItem' + activeClass + '" data-path="' + escapeHtml(node.path) + '">' +
            '<i class="mdi ' + iconClass + '"></i>' +
            '<span>' + escapeHtml(node.name) + '</span>' +
          '</button>' +
          children +
        '</div>';
      }

      function renderTree() {
        if (!Array.isArray(state.tree) || state.tree.length === 0) {
          tree.innerHTML = '<div class="vcFmEmpty"><strong>No folders found</strong>The assets image directory is currently empty.</div>';
          return;
        }

        tree.innerHTML = state.tree.map(renderTreeNode).join('');
      }

      function filterAndSortItems() {
        const search = String(state.search || '').trim().toLowerCase();
        const sort = String(state.sort || 'folders_latest');

        state.filteredItems = state.currentItems.filter(function (item) {
          return search === '' || String(item.search_blob || '').indexOf(search) !== -1;
        });

        state.filteredItems.sort(function (left, right) {
          if (sort === 'folders_latest') {
            if (left.type !== right.type) {
              return left.type === 'dir' ? -1 : 1;
            }
            return right.modified_timestamp - left.modified_timestamp || left.name.localeCompare(right.name);
          }

          if (sort === 'latest') {
            return right.modified_timestamp - left.modified_timestamp || left.name.localeCompare(right.name);
          }

          if (sort === 'oldest') {
            return left.modified_timestamp - right.modified_timestamp || left.name.localeCompare(right.name);
          }

          if (sort === 'name_asc') {
            if (left.type !== right.type) {
              return left.type === 'dir' ? -1 : 1;
            }
            return left.name.localeCompare(right.name);
          }

          if (sort === 'name_desc') {
            if (left.type !== right.type) {
              return left.type === 'dir' ? -1 : 1;
            }
            return right.name.localeCompare(left.name);
          }

          if (sort === 'size_desc') {
            if (left.type !== right.type) {
              return left.type === 'dir' ? -1 : 1;
            }
            return right.size_bytes - left.size_bytes || left.name.localeCompare(right.name);
          }

          if (sort === 'size_asc') {
            if (left.type !== right.type) {
              return left.type === 'dir' ? -1 : 1;
            }
            return left.size_bytes - right.size_bytes || left.name.localeCompare(right.name);
          }

          return 0;
        });
      }

      function rowActions(item) {
        if (item.type === 'dir') {
          return '' +
            '<div class="vcFmActions">' +
              '<button type="button" class="vcFmRowBtn" data-action="open" data-path="' + escapeHtml(item.path) + '" title="Open folder"><i class="mdi mdi-folder-open-outline"></i></button>' +
              '<button type="button" class="vcFmRowBtn" data-action="rename" data-path="' + escapeHtml(item.path) + '" title="Rename"><i class="mdi mdi-pencil-outline"></i></button>' +
              '<button type="button" class="vcFmRowBtn is-danger" data-action="delete" data-path="' + escapeHtml(item.path) + '" title="Delete"><i class="mdi mdi-trash-can-outline"></i></button>' +
            '</div>';
        }

        return '' +
          '<div class="vcFmActions">' +
            '<button type="button" class="vcFmRowBtn" data-action="view" data-path="' + escapeHtml(item.path) + '" title="Preview"><i class="mdi mdi-eye-outline"></i></button>' +
            '<button type="button" class="vcFmRowBtn" data-action="copy_url" data-path="' + escapeHtml(item.path) + '" title="Copy URL"><i class="mdi mdi-link-variant"></i></button>' +
            '<button type="button" class="vcFmRowBtn" data-action="duplicate" data-path="' + escapeHtml(item.path) + '" title="Duplicate"><i class="mdi mdi-content-copy"></i></button>' +
            '<button type="button" class="vcFmRowBtn" data-action="rename" data-path="' + escapeHtml(item.path) + '" title="Rename"><i class="mdi mdi-pencil-outline"></i></button>' +
            '<button type="button" class="vcFmRowBtn is-danger" data-action="delete" data-path="' + escapeHtml(item.path) + '" title="Delete"><i class="mdi mdi-trash-can-outline"></i></button>' +
          '</div>';
      }

      function renderTable() {
        filterAndSortItems();

        if (!state.filteredItems.length) {
          tableBody.innerHTML = '<tr><td colspan="6"><div class="vcFmEmpty"><strong>No items found</strong>The current folder has no matching files or subfolders.</div></td></tr>';
          return;
        }

        tableBody.innerHTML = state.filteredItems.map(function (item) {
          const thumb = item.is_image
            ? '<div class="vcFmThumb"><img src="' + escapeHtml(item.url) + '" alt="' + escapeHtml(item.name) + '"></div>'
            : '<div class="vcFmThumb"><i class="mdi ' + escapeHtml(item.icon) + '"></i></div>';
          const rowClass = item.type === 'dir' ? ' class="is-folder"' : '';

          return '<tr' + rowClass + '>' +
            '<td>' +
              '<div class="vcFmNameCell">' +
                thumb +
                '<div class="vcFmNameStack">' +
                  '<div class="vcFmItemName">' + escapeHtml(item.name) + '</div>' +
                  '<div class="vcFmItemMeta">' + escapeHtml(item.meta_text) + '</div>' +
                '</div>' +
              '</div>' +
            '</td>' +
            '<td>' + escapeHtml(item.type_label) + '</td>' +
            '<td>' + escapeHtml(item.size_text) + '</td>' +
            '<td>' + escapeHtml(item.dimensions_text) + '</td>' +
            '<td>' + escapeHtml(item.modified_display) + '</td>' +
            '<td>' + rowActions(item) + '</td>' +
          '</tr>';
        }).join('');
      }

      function findItem(path) {
        return state.currentItems.find(function (item) {
          return item.path === path;
        }) || null;
      }

      function copyUrl(path) {
        const item = findItem(path);
        if (!item || !item.url) {
          showToast('This item does not have a public URL.', 'error');
          return;
        }

        if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
          showToast('Clipboard access is not available in this browser.', 'error');
          return;
        }

        navigator.clipboard.writeText(window.location.origin + item.url).then(function () {
          showToast('File URL copied to clipboard.', 'success');
        }).catch(function () {
          showToast('Unable to copy the file URL right now.', 'error');
        });
      }

      function openModal(path) {
        const item = findItem(path);
        if (!item || item.type !== 'file') {
          return;
        }

        state.activePath = item.path;
        modalTitle.textContent = item.name;
        modalSub.textContent = item.type_label + ' • ' + item.modified_display;

        if (item.is_image) {
          previewBox.innerHTML = '<img src="' + escapeHtml(item.url) + '" alt="' + escapeHtml(item.name) + '">';
        } else {
          previewBox.innerHTML = '<div><i class="mdi ' + escapeHtml(item.icon) + '" style="font-size:42px;display:block;margin-bottom:12px"></i><strong style="display:block;color:#0f172a;font-size:16px;margin-bottom:6px">' + escapeHtml(item.name) + '</strong><span style="color:#64748b;font-size:13px">Preview is not available for this file type. Use open to inspect it directly.</span></div>';
        }

        modalMeta.innerHTML =
          '<article class="vcFmInfoItem"><span class="vcFmInfoLabel">File Name</span><div class="vcFmInfoValue">' + escapeHtml(item.name) + '</div></article>' +
          '<article class="vcFmInfoItem"><span class="vcFmInfoLabel">Type</span><div class="vcFmInfoValue">' + escapeHtml(item.type_label) + '</div></article>' +
          '<article class="vcFmInfoItem"><span class="vcFmInfoLabel">Extension</span><div class="vcFmInfoValue">' + escapeHtml(item.extension || '-') + '</div></article>' +
          '<article class="vcFmInfoItem"><span class="vcFmInfoLabel">File Size</span><div class="vcFmInfoValue">' + escapeHtml(item.size_text) + '</div></article>' +
          '<article class="vcFmInfoItem"><span class="vcFmInfoLabel">Resolution</span><div class="vcFmInfoValue">' + escapeHtml(item.dimensions_text) + '</div></article>' +
          '<article class="vcFmInfoItem"><span class="vcFmInfoLabel">Last Modified</span><div class="vcFmInfoValue">' + escapeHtml(item.modified_display) + '</div></article>' +
          '<article class="vcFmInfoItem"><span class="vcFmInfoLabel">Relative Path</span><div class="vcFmInfoValue">' + escapeHtml(item.relative_display) + '</div></article>' +
          '<article class="vcFmInfoItem"><span class="vcFmInfoLabel">Public URL</span><div class="vcFmInfoValue">' + escapeHtml(window.location.origin + (item.url || '')) + '</div></article>';

        modal.hidden = false;
      }

      function closeModal() {
        modal.hidden = true;
        state.activePath = '';
        previewBox.innerHTML = '';
        modalMeta.innerHTML = '';
      }

      function resetUploader() {
        uploadInput.value = '';
        clearUploadButton.hidden = true;
        state.dragDepth = 0;
        dropzone.classList.remove('is-dragover');
        setBusy(false);
      }

      function loadDirectory(path) {
        const targetPath = typeof path === 'string' ? path : state.currentPath;
        setBusy(true, 'Loading folder contents...');
        tableBody.innerHTML = '<tr><td colspan="6"><div class="vcFmEmpty"><strong>Loading</strong>Please wait while the current folder contents are loaded.</div></td></tr>';

        request('list', { path: targetPath }).then(function (payload) {
          const data = payload.data || {};
          state.currentPath = data.current_path || '';
          state.currentItems = Array.isArray(data.items) ? data.items : [];
          state.tree = Array.isArray(data.tree) ? data.tree : [];
          state.breadcrumbs = Array.isArray(data.breadcrumbs) ? data.breadcrumbs : [];
          state.stats = data.stats || {};
          renderStats();
          renderBreadcrumbs();
          renderTree();
          renderTable();
          setBusy(false);
        }).catch(function (error) {
          tableBody.innerHTML = '<tr><td colspan="6"><div class="vcFmEmpty"><strong>Unable to load folder</strong>' + escapeHtml(error.message || 'Unknown error') + '</div></td></tr>';
          setBusy(false);
          showToast(error.message || 'Unable to load the selected folder right now.', 'error');
        });
      }

      function handleUpload(files) {
        if (!files || files.length === 0 || state.isBusy) {
          return;
        }

        setBusy(true, files.length + ' file(s) uploading...');
        requestUpload(state.currentPath, files).then(function (payload) {
          showToast(payload.message || 'Files uploaded successfully.', 'success');
          resetUploader();
          return loadDirectory(state.currentPath);
        }).catch(function (error) {
          showToast(error.message || 'Unable to upload files right now.', 'error');
          resetUploader();
        });
      }

      function promptCreateFolder() {
        swalBase({
          title: 'Create Folder',
          input: 'text',
          inputLabel: 'Enter a folder name',
          inputPlaceholder: 'new-folder',
          showCancelButton: true,
          confirmButtonText: 'Create',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#083f88',
          cancelButtonColor: '#64748b',
          inputValidator: function (value) {
            if (!String(value || '').trim()) {
              return 'Folder name is required.';
            }
            return undefined;
          }
        }).then(function (result) {
          if (!result.isConfirmed) {
            return;
          }

          request('create_folder', {
            method: 'POST',
            body: {
              path: state.currentPath,
              name: result.value
            }
          }).then(function (payload) {
            showToast(payload.message || 'Folder created successfully.', 'success');
            return loadDirectory(state.currentPath);
          }).catch(function (error) {
            showToast(error.message || 'Unable to create the folder.', 'error');
          });
        });
      }

      function promptRename(path) {
        const item = findItem(path);
        if (!item) {
          return;
        }

        swalBase({
          title: 'Rename Item',
          input: 'text',
          inputValue: item.name,
          inputLabel: 'Enter a new file or folder name',
          inputPlaceholder: item.name,
          showCancelButton: true,
          confirmButtonText: 'Rename',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#083f88',
          cancelButtonColor: '#64748b',
          inputValidator: function (value) {
            if (!String(value || '').trim()) {
              return 'A new name is required.';
            }
            return undefined;
          }
        }).then(function (result) {
          if (!result.isConfirmed) {
            return;
          }

          request('rename', {
            method: 'POST',
            body: {
              path: path,
              new_name: result.value
            }
          }).then(function (payload) {
            showToast(payload.message || 'Item renamed successfully.', 'success');
            closeModal();
            return loadDirectory(state.currentPath);
          }).catch(function (error) {
            showToast(error.message || 'Unable to rename this item.', 'error');
          });
        });
      }

      function duplicateItem(path) {
        const item = findItem(path);
        if (!item || item.type !== 'file') {
          return;
        }

        confirmDialog('Duplicate File?', 'A copy of this file will be created in the same folder.', 'Yes, Duplicate', 'question').then(function (confirmed) {
          if (!confirmed) {
            return;
          }

          request('duplicate', {
            method: 'POST',
            body: {
              path: path
            }
          }).then(function (payload) {
            showToast(payload.message || 'File duplicated successfully.', 'success');
            return loadDirectory(state.currentPath);
          }).catch(function (error) {
            showToast(error.message || 'Unable to duplicate this file.', 'error');
          });
        });
      }

      function deleteItem(path) {
        const item = findItem(path);
        if (!item) {
          return;
        }

        const label = item.type === 'dir' ? 'folder and everything inside it' : 'file';
        confirmDialog('Delete Item?', 'This ' + label + ' will be removed permanently.', 'Yes, Delete', 'warning').then(function (confirmed) {
          if (!confirmed) {
            return;
          }

          request('delete', {
            method: 'POST',
            body: {
              path: path
            }
          }).then(function (payload) {
            showToast(payload.message || 'Item deleted successfully.', 'success');
            closeModal();
            if (path === state.currentPath) {
              loadDirectory('');
              return;
            }
            loadDirectory(state.currentPath);
          }).catch(function (error) {
            showToast(error.message || 'Unable to delete this item.', 'error');
          });
        });
      }

      refreshButton.addEventListener('click', function () {
        loadDirectory(state.currentPath);
      });

      createFolderButton.addEventListener('click', promptCreateFolder);

      browseButton.addEventListener('click', function () {
        if (!state.isBusy) {
          uploadInput.click();
        }
      });

      dropzone.addEventListener('click', function (event) {
        if (state.isBusy || event.target.closest('button') || event.target === uploadInput) {
          return;
        }
        uploadInput.click();
      });

      clearUploadButton.addEventListener('click', resetUploader);

      uploadInput.addEventListener('change', function () {
        clearUploadButton.hidden = uploadInput.files.length === 0;
        handleUpload(uploadInput.files);
      });

      ['dragenter', 'dragover'].forEach(function (eventName) {
        dropzone.addEventListener(eventName, function (event) {
          event.preventDefault();
          event.stopPropagation();
          if (!state.isBusy) {
            if (eventName === 'dragenter') {
              state.dragDepth += 1;
            }
            dropzone.classList.add('is-dragover');
          }
        });
      });

      ['dragleave', 'dragend'].forEach(function (eventName) {
        dropzone.addEventListener(eventName, function (event) {
          event.preventDefault();
          event.stopPropagation();
          if (eventName === 'dragleave' && state.dragDepth > 0) {
            state.dragDepth -= 1;
          }
          if (eventName === 'dragend' || state.dragDepth === 0) {
            dropzone.classList.remove('is-dragover');
          }
        });
      });

      dropzone.addEventListener('drop', function (event) {
        event.preventDefault();
        event.stopPropagation();
        state.dragDepth = 0;
        dropzone.classList.remove('is-dragover');
        handleUpload(event.dataTransfer ? event.dataTransfer.files : null);
      });

      searchInput.addEventListener('input', function () {
        state.search = searchInput.value || '';
        renderTable();
      });

      sortSelect.addEventListener('change', function () {
        state.sort = sortSelect.value || 'folders_latest';
        renderTable();
      });

      tree.addEventListener('click', function (event) {
        const node = event.target.closest('.vcFmTreeItem');
        if (!node) {
          return;
        }
        loadDirectory(node.getAttribute('data-path') || '');
      });

      breadcrumbs.addEventListener('click', function (event) {
        const crumb = event.target.closest('.vcFmCrumb');
        if (!crumb || crumb.disabled) {
          return;
        }
        loadDirectory(crumb.getAttribute('data-path') || '');
      });

      tableBody.addEventListener('click', function (event) {
        const actionButton = event.target.closest('[data-action]');
        if (!actionButton) {
          return;
        }

        const action = actionButton.getAttribute('data-action');
        const path = actionButton.getAttribute('data-path') || '';

        if (action === 'open') {
          loadDirectory(path);
          return;
        }

        if (action === 'view') {
          openModal(path);
          return;
        }

        if (action === 'copy_url') {
          copyUrl(path);
          return;
        }

        if (action === 'rename') {
          promptRename(path);
          return;
        }

        if (action === 'duplicate') {
          duplicateItem(path);
          return;
        }

        if (action === 'delete') {
          deleteItem(path);
        }
      });

      modalOpen.addEventListener('click', function () {
        const item = findItem(state.activePath);
        if (item && item.url) {
          window.open(item.url, '_blank', 'noopener,noreferrer');
        }
      });

      modalCopyUrl.addEventListener('click', function () {
        if (state.activePath !== '') {
          copyUrl(state.activePath);
        }
      });

      modalRename.addEventListener('click', function () {
        if (state.activePath !== '') {
          promptRename(state.activePath);
        }
      });

      modalDuplicate.addEventListener('click', function () {
        if (state.activePath !== '') {
          duplicateItem(state.activePath);
        }
      });

      modalDelete.addEventListener('click', function () {
        if (state.activePath !== '') {
          deleteItem(state.activePath);
        }
      });

      modalClose.addEventListener('click', closeModal);
      modal.addEventListener('click', function (event) {
        if (event.target === modal) {
          closeModal();
        }
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
          closeModal();
        }
      });

      loadDirectory('');
    })();
  </script>
</body>

</html>
<?php
function vcFmJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function vcFmRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcFmPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcFmNormalizedPath(string $path): string
{
    $path = trim(str_replace('\\', '/', $path), '/');
    if ($path === '') {
        return '';
    }

    $parts = array();
    foreach (explode('/', $path) as $part) {
        $part = trim(str_replace("\0", '', $part));
        if ($part === '' || $part === '.' || $part === '..') {
            continue;
        }
        $parts[] = $part;
    }

    return implode('/', $parts);
}

function vcFmPathInsideRoot(string $rootDirectory, string $absolutePath): bool
{
    $root = str_replace('\\', '/', rtrim($rootDirectory, '/\\'));
    $path = str_replace('\\', '/', $absolutePath);
    return $path === $root || strpos($path, $root . '/') === 0;
}

function vcFmAbsolutePath(string $rootDirectory, string $relativePath, bool $mustExist = true): string
{
    $relativePath = vcFmNormalizedPath($relativePath);
    $candidate = $relativePath === ''
        ? $rootDirectory
        : $rootDirectory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    if ($mustExist) {
        $resolved = realpath($candidate);
        if ($resolved === false || !vcFmPathInsideRoot($rootDirectory, $resolved)) {
            throw new RuntimeException('Requested path could not be resolved.', 404);
        }
        return $resolved;
    }

    $parent = dirname($candidate);
    $resolvedParent = realpath($parent);
    if ($resolvedParent === false || !vcFmPathInsideRoot($rootDirectory, $resolvedParent)) {
        throw new RuntimeException('Requested destination is not allowed.', 403);
    }

    return $candidate;
}

function vcFmRelativePath(string $rootDirectory, string $absolutePath): string
{
    $root = str_replace('\\', '/', rtrim($rootDirectory, '/\\'));
    $path = str_replace('\\', '/', $absolutePath);
    if ($path === $root) {
        return '';
    }

    $relative = ltrim(substr($path, strlen($root)), '/');
    return vcFmNormalizedPath($relative);
}

function vcFmPublicUrl(string $rootUrl, string $relativePath): string
{
    if ($relativePath === '') {
        return rtrim($rootUrl, '/');
    }

    $segments = array_map('rawurlencode', explode('/', $relativePath));
    return rtrim($rootUrl, '/') . '/' . implode('/', $segments);
}

function vcFmListPayload(string $rootDirectory, string $rootUrl, string $currentPath): array
{
    $currentPath = vcFmNormalizedPath($currentPath);
    $absoluteDirectory = vcFmAbsolutePath($rootDirectory, $currentPath, true);

    if (!is_dir($absoluteDirectory)) {
        throw new RuntimeException('Requested folder was not found.', 404);
    }

    $items = vcFmListItems($rootDirectory, $rootUrl, $currentPath);

    return array(
        'current_path' => $currentPath,
        'breadcrumbs' => vcFmBreadcrumbs($currentPath),
        'items' => $items,
        'tree' => vcFmFolderTree($rootDirectory, ''),
        'stats' => vcFmStats($rootDirectory, $currentPath),
    );
}

function vcFmListItems(string $rootDirectory, string $rootUrl, string $relativeDirectory): array
{
    $absoluteDirectory = vcFmAbsolutePath($rootDirectory, $relativeDirectory, true);
    $entries = scandir($absoluteDirectory);

    if ($entries === false) {
        throw new RuntimeException('Folder contents could not be read.', 500);
    }

    $folders = array();
    $files = array();

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $entry;
        if (!file_exists($absolutePath)) {
            continue;
        }

        $relativePath = vcFmNormalizedPath(($relativeDirectory === '' ? '' : $relativeDirectory . '/') . $entry);
        $item = vcFmMapItem($rootDirectory, $rootUrl, $relativePath, $absolutePath);

        if ($item['type'] === 'dir') {
            $folders[] = $item;
            continue;
        }

        $files[] = $item;
    }

    usort($folders, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
    usort($files, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));

    return array_merge($folders, $files);
}

function vcFmMapItem(string $rootDirectory, string $rootUrl, string $relativePath, string $absolutePath): array
{
    $isDir = is_dir($absolutePath);
    $name = basename($absolutePath);
    $extension = $isDir ? '' : strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $modifiedTimestamp = (int) (@filemtime($absolutePath) ?: time());
    $sizeBytes = $isDir ? 0 : (int) (@filesize($absolutePath) ?: 0);
    $isImage = !$isDir && vcFmIsImageExtension($extension);
    $dimensionsText = '-';
    if ($isImage) {
        $dimensions = vcFmDimensions($absolutePath, $extension);
        $dimensionsText = $dimensions['text'];
    }

    $metaText = $isDir
        ? 'Folder'
        : (($extension !== '' ? strtoupper($extension) : 'FILE') . ' • ' . vcFmHumanSize($sizeBytes));

    return array(
        'name' => $name,
        'path' => $relativePath,
        'relative_display' => '/assets/img' . ($relativePath === '' ? '' : '/' . $relativePath),
        'type' => $isDir ? 'dir' : 'file',
        'type_label' => $isDir ? 'Folder' : vcFmTypeLabel($extension),
        'extension' => $extension,
        'url' => $isDir ? '' : vcFmPublicUrl($rootUrl, $relativePath) . '?v=' . $modifiedTimestamp,
        'size_bytes' => $sizeBytes,
        'size_text' => $isDir ? '-' : vcFmHumanSize($sizeBytes),
        'dimensions_text' => $isDir ? '-' : $dimensionsText,
        'modified_timestamp' => $modifiedTimestamp,
        'modified_display' => date('d M Y, h:i A', $modifiedTimestamp),
        'is_image' => $isImage,
        'icon' => vcFmIcon($isDir, $extension),
        'meta_text' => $metaText,
        'search_blob' => strtolower(trim(implode(' ', array_filter(array(
            $name,
            $relativePath,
            $extension,
            $dimensionsText,
            $metaText,
            date('d M Y h:i A', $modifiedTimestamp),
        ))))),
    );
}

function vcFmBreadcrumbs(string $currentPath): array
{
    $crumbs = array(
        array(
            'label' => 'assets/img',
            'path' => '',
        ),
    );

    if ($currentPath === '') {
        return $crumbs;
    }

    $build = '';
    foreach (explode('/', $currentPath) as $part) {
        $build = $build === '' ? $part : $build . '/' . $part;
        $crumbs[] = array(
            'label' => $part,
            'path' => $build,
        );
    }

    return $crumbs;
}

function vcFmFolderTree(string $rootDirectory, string $relativePath): array
{
    $absoluteDirectory = vcFmAbsolutePath($rootDirectory, $relativePath, true);
    $entries = scandir($absoluteDirectory);
    if ($entries === false) {
        return array();
    }

    $tree = array();
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $entry;
        if (!is_dir($absolutePath)) {
            continue;
        }

        $childPath = vcFmNormalizedPath(($relativePath === '' ? '' : $relativePath . '/') . $entry);
        $tree[] = array(
            'name' => $entry,
            'path' => $childPath,
            'children' => vcFmFolderTree($rootDirectory, $childPath),
        );
    }

    usort($tree, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
    return $tree;
}

function vcFmStats(string $rootDirectory, string $currentPath): array
{
    $rootFolders = 0;
    $rootFiles = 0;
    $rootSize = 0;

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($rootDirectory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $item) {
        if ($item->isDir()) {
            $rootFolders++;
            continue;
        }
        $rootFiles++;
        $rootSize += (int) $item->getSize();
    }

    return array(
        'total_folders' => $rootFolders,
        'total_files' => $rootFiles,
        'total_size_text' => vcFmHumanSize($rootSize),
        'current_label' => '/assets/img' . ($currentPath === '' ? '' : '/' . $currentPath),
    );
}

function vcFmCreateFolder(string $rootDirectory, string $currentPath, string $name): string
{
    $absoluteDirectory = vcFmAbsolutePath($rootDirectory, $currentPath, true);
    if (!is_dir($absoluteDirectory) || !is_writable($absoluteDirectory)) {
        throw new RuntimeException('The current folder is not writable.', 500);
    }

    $name = vcFmSafeName($name, false);
    if ($name === '') {
        throw new RuntimeException('Folder name is not valid.', 422);
    }

    $newRelativePath = vcFmNormalizedPath(($currentPath === '' ? '' : $currentPath . '/') . $name);
    $newAbsolutePath = vcFmAbsolutePath($rootDirectory, $newRelativePath, false);

    if (file_exists($newAbsolutePath)) {
        throw new RuntimeException('A file or folder with that name already exists.', 409);
    }

    if (!mkdir($newAbsolutePath, 0755, true)) {
        throw new RuntimeException('Folder could not be created.', 500);
    }

    return $newRelativePath;
}

function vcFmRenameItem(string $rootDirectory, string $itemPath, string $newName): string
{
    if ($itemPath === '') {
        throw new RuntimeException('The root folder cannot be renamed.', 422);
    }

    $absolutePath = vcFmAbsolutePath($rootDirectory, $itemPath, true);
    $parentRelative = dirname($itemPath);
    $parentRelative = $parentRelative === '.' ? '' : vcFmNormalizedPath($parentRelative);
    $parentAbsolute = vcFmAbsolutePath($rootDirectory, $parentRelative, true);

    if (!is_writable($parentAbsolute)) {
        throw new RuntimeException('The destination folder is not writable.', 500);
    }

    $isDir = is_dir($absolutePath);
    $extension = $isDir ? '' : strtolower(pathinfo(basename($absolutePath), PATHINFO_EXTENSION));
    $newName = vcFmSafeName($newName, !$isDir);

    if ($newName === '') {
        throw new RuntimeException('The new name is not valid.', 422);
    }

    if (!$isDir) {
        $newExtension = strtolower(pathinfo($newName, PATHINFO_EXTENSION));
        if ($newExtension === '') {
            $newName .= '.' . $extension;
        } elseif ($newExtension !== $extension) {
            throw new RuntimeException('File extension cannot be changed during rename.', 422);
        }
    }

    $targetRelative = vcFmNormalizedPath(($parentRelative === '' ? '' : $parentRelative . '/') . $newName);
    $targetAbsolute = vcFmAbsolutePath($rootDirectory, $targetRelative, false);

    if (strcasecmp($itemPath, $targetRelative) === 0) {
        return $itemPath;
    }

    if (file_exists($targetAbsolute)) {
        throw new RuntimeException('Another item already uses that name.', 409);
    }

    if (!@rename($absolutePath, $targetAbsolute)) {
        throw new RuntimeException('Item could not be renamed.', 500);
    }

    return $targetRelative;
}

function vcFmDuplicateItem(string $rootDirectory, string $itemPath): string
{
    if ($itemPath === '') {
        throw new RuntimeException('The root folder cannot be duplicated.', 422);
    }

    $absolutePath = vcFmAbsolutePath($rootDirectory, $itemPath, true);
    if (is_dir($absolutePath)) {
        throw new RuntimeException('Folder duplication is not supported here.', 422);
    }

    $parentRelative = dirname($itemPath);
    $parentRelative = $parentRelative === '.' ? '' : vcFmNormalizedPath($parentRelative);
    $parentAbsolute = vcFmAbsolutePath($rootDirectory, $parentRelative, true);
    if (!is_writable($parentAbsolute)) {
        throw new RuntimeException('The destination folder is not writable.', 500);
    }

    $extension = strtolower(pathinfo(basename($absolutePath), PATHINFO_EXTENSION));
    $baseName = pathinfo(basename($absolutePath), PATHINFO_FILENAME);
    $candidateName = $baseName . '-copy' . ($extension !== '' ? '.' . $extension : '');
    $counter = 2;

    while (file_exists($parentAbsolute . DIRECTORY_SEPARATOR . $candidateName)) {
        $candidateName = $baseName . '-copy-' . $counter . ($extension !== '' ? '.' . $extension : '');
        $counter++;
    }

    $targetRelative = vcFmNormalizedPath(($parentRelative === '' ? '' : $parentRelative . '/') . $candidateName);
    $targetAbsolute = vcFmAbsolutePath($rootDirectory, $targetRelative, false);

    if (!@copy($absolutePath, $targetAbsolute)) {
        throw new RuntimeException('File could not be duplicated.', 500);
    }

    return $targetRelative;
}

function vcFmDeleteItem(string $rootDirectory, string $itemPath): void
{
    if ($itemPath === '') {
        throw new RuntimeException('The root folder cannot be deleted.', 422);
    }

    $absolutePath = vcFmAbsolutePath($rootDirectory, $itemPath, true);
    $parentAbsolute = dirname($absolutePath);
    if (!is_writable($parentAbsolute)) {
        throw new RuntimeException('The parent folder is not writable.', 500);
    }

    if (is_dir($absolutePath)) {
        vcFmDeleteDirectory($absolutePath);
        return;
    }

    if (!@unlink($absolutePath)) {
        throw new RuntimeException('File could not be deleted.', 500);
    }
}

function vcFmDeleteDirectory(string $absoluteDirectory): void
{
    foreach (new FilesystemIterator($absoluteDirectory, FilesystemIterator::SKIP_DOTS) as $entry) {
        if ($entry->isDir()) {
            vcFmDeleteDirectory($entry->getPathname());
            continue;
        }

        if (!@unlink($entry->getPathname())) {
            throw new RuntimeException('A file inside the folder could not be deleted.', 500);
        }
    }

    if (!@rmdir($absoluteDirectory)) {
        throw new RuntimeException('Folder could not be deleted.', 500);
    }
}

function vcFmUploadItems(string $rootDirectory, string $rootUrl, string $currentPath, $uploadedFiles): array
{
    $absoluteDirectory = vcFmAbsolutePath($rootDirectory, $currentPath, true);
    if (!is_dir($absoluteDirectory) || !is_writable($absoluteDirectory)) {
        throw new RuntimeException('The current folder is not writable.', 500);
    }

    $entries = vcFmNormalizedUploadEntries($uploadedFiles);
    if ($entries === array()) {
        throw new RuntimeException('Select one or more files to upload.', 422);
    }

    $uploaded = array();
    foreach ($entries as $entry) {
        $uploadedPath = vcFmStoreUploadedFile($rootDirectory, $currentPath, $entry);
        $uploaded[] = vcFmMapItem($rootDirectory, $rootUrl, $uploadedPath, vcFmAbsolutePath($rootDirectory, $uploadedPath, true));
    }

    return $uploaded;
}

function vcFmNormalizedUploadEntries($uploadedFiles): array
{
    if (!is_array($uploadedFiles) || !isset($uploadedFiles['name'])) {
        return array();
    }

    $names = $uploadedFiles['name'];
    $tmpNames = $uploadedFiles['tmp_name'] ?? array();
    $sizes = $uploadedFiles['size'] ?? array();
    $errors = $uploadedFiles['error'] ?? array();

    if (!is_array($names)) {
        return array(
            array(
                'name' => (string) $names,
                'tmp_name' => (string) ($tmpNames ?? ''),
                'size' => (int) ($sizes ?? 0),
                'error' => (int) ($errors ?? UPLOAD_ERR_NO_FILE),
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

function vcFmStoreUploadedFile(string $rootDirectory, string $currentPath, array $entry): string
{
    $uploadError = (int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError !== UPLOAD_ERR_OK) {
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('No file was uploaded.', 422);
        }
        throw new RuntimeException('One of the uploads failed.', 400);
    }

    $originalName = trim((string) ($entry['name'] ?? ''));
    $tmpName = (string) ($entry['tmp_name'] ?? '');
    $size = (int) ($entry['size'] ?? 0);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('Invalid uploaded file detected.', 400);
    }

    if ($size <= 0 || $size > VC_FM_MAX_UPLOAD_SIZE) {
        throw new RuntimeException('Each uploaded file must be smaller than ' . vcFmHumanSize(VC_FM_MAX_UPLOAD_SIZE) . '.', 422);
    }

    if (!in_array($extension, vcFmAllowedUploadExtensions(), true)) {
        throw new RuntimeException('This file type is not allowed for upload.', 422);
    }

    if (vcFmIsImageExtension($extension)) {
        vcFmValidateUploadedImage($tmpName, $extension);
    }

    $safeBase = vcFmSafeUploadBase(pathinfo($originalName, PATHINFO_FILENAME));
    $targetName = vcFmUniqueUploadName(vcFmAbsolutePath($rootDirectory, $currentPath, true), $safeBase, $extension);
    $targetRelative = vcFmNormalizedPath(($currentPath === '' ? '' : $currentPath . '/') . $targetName);
    $targetAbsolute = vcFmAbsolutePath($rootDirectory, $targetRelative, false);

    if (!move_uploaded_file($tmpName, $targetAbsolute)) {
        throw new RuntimeException('Uploaded file could not be moved into the selected folder.', 500);
    }

    return $targetRelative;
}

function vcFmAllowedUploadExtensions(): array
{
    return array(
        'jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'bmp', 'svg', 'ico',
        'pdf', 'txt', 'json', 'xml',
        'woff', 'woff2', 'ttf', 'otf', 'eot',
        'mp4', 'webm', 'mov'
    );
}

function vcFmSafeUploadBase(string $value): string
{
    $value = trim($value);
    $value = preg_replace('/[^A-Za-z0-9._-]+/', '-', $value) ?: '';
    $value = trim($value, '-._');
    return $value === '' ? 'file' : $value;
}

function vcFmUniqueUploadName(string $absoluteDirectory, string $baseName, string $extension): string
{
    $candidate = $baseName . ($extension !== '' ? '.' . $extension : '');
    $counter = 2;

    while (file_exists($absoluteDirectory . DIRECTORY_SEPARATOR . $candidate)) {
        $candidate = $baseName . '-' . $counter . ($extension !== '' ? '.' . $extension : '');
        $counter++;
    }

    return $candidate;
}

function vcFmValidateUploadedImage(string $tmpName, string $extension): void
{
    if ($extension === 'svg') {
        $sample = @file_get_contents($tmpName, false, null, 0, 4096);
        if (!is_string($sample) || stripos($sample, '<svg') === false) {
            throw new RuntimeException('The uploaded SVG file is not valid.', 422);
        }
        if (stripos($sample, '<?php') !== false) {
            throw new RuntimeException('The uploaded SVG file is not safe.', 422);
        }
        return;
    }

    $sizeData = @getimagesize($tmpName);
    if (!is_array($sizeData)) {
        throw new RuntimeException('One of the uploaded files is not a valid image.', 422);
    }
}

function vcFmSafeName(string $value, bool $allowDot): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    $value = str_replace(array('\\', '/', "\0"), '', $value);
    $pattern = $allowDot ? '/[^A-Za-z0-9._ -]/' : '/[^A-Za-z0-9_ -]/';
    $value = preg_replace($pattern, '', $value) ?: '';
    return trim($value, '. ');
}

function vcFmIsImageExtension(string $extension): bool
{
    return in_array(strtolower($extension), array('jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'bmp', 'svg', 'ico'), true);
}

function vcFmTypeLabel(string $extension): string
{
    $extension = strtolower($extension);
    if ($extension === '') {
        return 'File';
    }

    if (vcFmIsImageExtension($extension)) {
        return 'Image';
    }

    if (in_array($extension, array('mp4', 'webm', 'mov'), true)) {
        return 'Video';
    }

    if (in_array($extension, array('woff', 'woff2', 'ttf', 'otf', 'eot'), true)) {
        return 'Font';
    }

    if (in_array($extension, array('pdf', 'txt', 'json', 'xml'), true)) {
        return 'Document';
    }

    return strtoupper($extension);
}

function vcFmIcon(bool $isDir, string $extension): string
{
    if ($isDir) {
        return 'mdi-folder-outline';
    }

    $extension = strtolower($extension);
    if (vcFmIsImageExtension($extension)) {
        return 'mdi-image-outline';
    }

    if (in_array($extension, array('mp4', 'webm', 'mov'), true)) {
        return 'mdi-video-outline';
    }

    if (in_array($extension, array('pdf'), true)) {
        return 'mdi-file-pdf-box';
    }

    if (in_array($extension, array('woff', 'woff2', 'ttf', 'otf', 'eot'), true)) {
        return 'mdi-format-font';
    }

    if (in_array($extension, array('json', 'xml', 'txt'), true)) {
        return 'mdi-file-document-outline';
    }

    return 'mdi-file-outline';
}

function vcFmDimensions(string $absolutePath, string $extension): array
{
    if ($extension === 'svg') {
        $svg = @file_get_contents($absolutePath);
        if (is_string($svg) && $svg !== '') {
            if (preg_match('/viewBox\s*=\s*["\']\s*[\d.\-]+\s+[\d.\-]+\s+([\d.\-]+)\s+([\d.\-]+)\s*["\']/i', $svg, $matches)) {
                $width = (int) round((float) ($matches[1] ?? 0));
                $height = (int) round((float) ($matches[2] ?? 0));
                if ($width > 0 && $height > 0) {
                    return array(
                        'width' => $width,
                        'height' => $height,
                        'text' => $width . ' x ' . $height,
                    );
                }
            }
        }

        return array(
            'width' => 0,
            'height' => 0,
            'text' => 'Scalable',
        );
    }

    $imageSize = @getimagesize($absolutePath);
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

function vcFmHumanSize(int $bytes): string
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
