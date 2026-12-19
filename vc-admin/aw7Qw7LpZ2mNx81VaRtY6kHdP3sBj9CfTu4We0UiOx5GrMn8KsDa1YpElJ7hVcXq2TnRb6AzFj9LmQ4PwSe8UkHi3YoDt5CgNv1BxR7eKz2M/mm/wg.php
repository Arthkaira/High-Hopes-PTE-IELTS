<?php
declare(strict_types=1);

const VC_GALLERY_MAX_UPLOAD_SIZE = 15728640;

$vcGallerySessionBootstrap = $_SERVER['DOCUMENT_ROOT'] . '/vc-db/vc-ss.php';

if (is_file($vcGallerySessionBootstrap)) {
    require_once $vcGallerySessionBootstrap;
}

$vcGalleryProjectRoot = realpath(dirname(__DIR__, 3));

if ($vcGalleryProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcGalleryDirectory = $vcGalleryProjectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'gallery';
$vcGalleryUrlBase = '/assets/img/gallery';
$vcGalleryAction = trim((string) ($_GET['action'] ?? ''));

if ($vcGalleryAction !== '') {
    try {
        switch ($vcGalleryAction) {
            case 'list':
                $vcGalleryItems = vcGalleryListItems($vcGalleryDirectory, $vcGalleryUrlBase);
                vcGalleryJson(
                    array(
                        'ok' => true,
                        'items' => $vcGalleryItems,
                        'stats' => vcGalleryStats($vcGalleryItems),
                    )
                );
                break;

            case 'upload':
                vcGalleryRequirePost();
                $vcGalleryItems = vcGalleryUploadItems($vcGalleryDirectory, $vcGalleryUrlBase, $_FILES['images'] ?? null);
                vcGalleryJson(
                    array(
                        'ok' => true,
                        'message' => count($vcGalleryItems) . ' image(s) uploaded successfully.',
                        'items' => $vcGalleryItems,
                    )
                );
                break;

            case 'rename':
                vcGalleryRequirePost();
                $vcGalleryPayload = vcGalleryPayload();
                $vcGalleryFileName = vcGalleryValidateImageName($vcGalleryDirectory, (string) ($vcGalleryPayload['name'] ?? ''));
                $vcGalleryNewName = vcGalleryRenameItem($vcGalleryDirectory, $vcGalleryFileName, (string) ($vcGalleryPayload['new_name'] ?? ''));
                vcGalleryJson(
                    array(
                        'ok' => true,
                        'message' => 'Image renamed successfully.',
                        'item' => vcGalleryMapItem($vcGalleryDirectory, $vcGalleryUrlBase, $vcGalleryNewName),
                    )
                );
                break;

            case 'copy':
                vcGalleryRequirePost();
                $vcGalleryPayload = vcGalleryPayload();
                $vcGalleryFileName = vcGalleryValidateImageName($vcGalleryDirectory, (string) ($vcGalleryPayload['name'] ?? ''));
                $vcGalleryCopyName = vcGalleryCopyItem($vcGalleryDirectory, $vcGalleryFileName);
                vcGalleryJson(
                    array(
                        'ok' => true,
                        'message' => 'Image copied successfully.',
                        'item' => vcGalleryMapItem($vcGalleryDirectory, $vcGalleryUrlBase, $vcGalleryCopyName),
                    )
                );
                break;

            case 'delete':
                vcGalleryRequirePost();
                $vcGalleryPayload = vcGalleryPayload();
                $vcGalleryFileName = vcGalleryValidateImageName($vcGalleryDirectory, (string) ($vcGalleryPayload['name'] ?? ''));
                vcGalleryDeleteItem($vcGalleryDirectory, $vcGalleryFileName);
                vcGalleryJson(
                    array(
                        'ok' => true,
                        'message' => 'Image deleted successfully.',
                    )
                );
                break;

            default:
                throw new RuntimeException('Unknown action.', 404);
        }
    } catch (Throwable $exception) {
        $vcGalleryStatus = (int) $exception->getCode();
        if ($vcGalleryStatus < 400 || $vcGalleryStatus > 599) {
            $vcGalleryStatus = 400;
        }

        vcGalleryJson(
            array(
                'ok' => false,
                'message' => $exception->getMessage(),
            ),
            $vcGalleryStatus
        );
    }
}

$vcGalleryAcceptExtensions = implode(',', array_map(static fn(string $extension): string => '.' . $extension, vcGalleryAllowedExtensions()));
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcWgPage .content-wrapper {
      background: #f4f7fb;
    }

    .vcWgWrap {
      display: grid;
      gap: 20px;
    }

    .vcWgTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .vcWgTitle {
      margin: 0;
      color: #0f172a;
      font-size: 16px;
      line-height: 1.15;
      font-weight: 700;
    }

    .vcWgCopy {
      margin: 8px 0 0;
      max-width: 68ch;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    .vcWgTools {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcWgBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 40px;
      padding: 0 14px;
      border-radius: 12px;
      border: 1px solid #d8e0ee;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      font-weight: 600;
      transition: 0.18s ease;
    }

    .vcWgBtn:hover {
      color: #083f88;
      border-color: rgba(8, 63, 136, 0.2);
      box-shadow: 0 10px 24px rgba(8, 63, 136, 0.08);
    }

    .vcWgBtn[disabled] {
      opacity: 0.6;
      cursor: not-allowed;
      box-shadow: none;
    }

    .vcWgStats {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 16px;
    }

    .vcWgStatCard,
    .vcWgPanel,
    .vcWgCard {
      border: 1px solid #dde5f0;
      border-radius: 18px;
      background: #ffffff;
      box-shadow: 0 16px 36px rgba(15, 23, 42, 0.05);
    }

    .vcWgStatCard {
      padding: 18px;
    }

    .vcWgStatLabel {
      margin: 0 0 8px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcWgStatValue {
      margin: 0;
      color: #0f172a;
      font-size: 22px;
      font-weight: 600;
      line-height: 1.1;
    }

    .vcWgPanel {
      padding: 20px;
    }

    .vcWgDropzone {
      width: 100%;
      border: 2px dashed #cdd8e7;
      border-radius: 18px;
      background: linear-gradient(180deg, #fbfdff 0%, #f5f9ff 100%);
      padding: 24px;
      display: grid;
      gap: 14px;
      transition: 0.18s ease;
      margin-bottom: 18px;
    }

    .vcWgDropzone.is-dragover {
      border-color: #083f88;
      box-shadow: 0 0 0 5px rgba(8, 63, 136, 0.08);
      background: #f8fbff;
    }

    .vcWgDropzoneTop {
      display: flex;
      align-items: center;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcWgDropIcon {
      width: 54px;
      height: 54px;
      border-radius: 16px;
      background: rgba(8, 63, 136, 0.08);
      color: #083f88;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 26px;
      flex: 0 0 auto;
    }

    .vcWgDropContent {
      display: grid;
      gap: 4px;
      flex: 1 1 280px;
    }

    .vcWgDropTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 600;
    }

    .vcWgDropCopy {
      margin: 0;
      color: #64748b;
      font-size: 13px;
      line-height: 1.65;
    }

    .vcWgDropActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcWgDropNote {
      color: #64748b;
      font-size: 12px;
      line-height: 1.7;
    }

    .vcWgUploadInput {
      display: none;
    }

    .vcWgToolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      margin-bottom: 18px;
    }

    .vcWgSearchWrap {
      position: relative;
      flex: 1 1 320px;
      min-width: 240px;
    }

    .vcWgSearchWrap i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      font-size: 18px;
    }

    .vcWgSearch,
    .vcWgSelect {
      min-height: 44px;
      border-radius: 12px;
      border: 1px solid #d9e2ee;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      box-shadow: none;
    }

    .vcWgSearch {
      width: 100%;
      padding: 0 14px 0 42px;
    }

    .vcWgSelect {
      min-width: 180px;
      padding: 0 14px;
    }

    .vcWgSearch:focus,
    .vcWgSelect:focus {
      outline: none;
      border-color: rgba(8, 63, 136, 0.28);
      box-shadow: 0 0 0 4px rgba(8, 63, 136, 0.08);
    }

    .vcWgGrid {
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 14px;
    }

    .vcWgCard {
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }

    .vcWgThumbWrap {
      position: relative;
      aspect-ratio: 1 / 1;
      background: #eff3f8;
      overflow: hidden;
    }

    .vcWgThumb {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
      transition: transform 0.24s ease;
    }

    .vcWgCard:hover .vcWgThumb {
      transform: scale(1.03);
    }

    .vcWgMenuWrap {
      position: absolute;
      top: 12px;
      right: 12px;
      z-index: 3;
    }

    .vcWgMenuToggle {
      width: 34px;
      height: 34px;
      border-radius: 999px;
      border: 1px solid rgba(255, 255, 255, 0.95);
      background: rgba(255, 255, 255, 0.92);
      color: #0f172a;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
    }

    .vcWgMenu {
      position: absolute;
      top: calc(100% + 8px);
      right: 0;
      min-width: 150px;
      border-radius: 14px;
      border: 1px solid #dbe3ef;
      background: #ffffff;
      box-shadow: 0 18px 40px rgba(15, 23, 42, 0.16);
      padding: 6px;
      display: none;
    }

    .vcWgMenu.is-open {
      display: block;
    }

    .vcWgMenuItem {
      width: 100%;
      min-height: 38px;
      border: 0;
      border-radius: 10px;
      background: #ffffff;
      color: #0f172a;
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 0 12px;
      font-size: 13px;
      font-weight: 600;
      text-align: left;
    }

    .vcWgMenuItem:hover {
      background: #f8fbff;
      color: #083f88;
    }

    .vcWgMenuItem.is-danger:hover {
      color: #dc2626;
      background: #fff5f5;
    }

    .vcWgBody {
      padding: 12px;
      display: grid;
      gap: 8px;
      flex: 1 1 auto;
    }

    .vcWgNameRow {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }

    .vcWgName {
      margin: 0;
      color: #0f172a;
      font-size: 13px;
      font-weight: 600;
      line-height: 1.5;
      word-break: break-word;
    }

    .vcWgRenameBtn {
      width: 30px;
      height: 30px;
      flex: 0 0 auto;
      border-radius: 999px;
      border: 1px solid #dbe3ef;
      background: #ffffff;
      color: #64748b;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
      transition: 0.18s ease;
    }

    .vcWgRenameBtn:hover {
      color: #083f88;
      border-color: rgba(8, 63, 136, 0.18);
      box-shadow: 0 8px 18px rgba(8, 63, 136, 0.08);
    }

    .vcWgDateLine,
    .vcWgSizeLine {
      color: #64748b;
      font-size: 12px;
      line-height: 1.6;
    }

    .vcWgSizeLine {
      color: #475569;
      font-weight: 500;
    }

    .vcWgEmpty {
      padding: 48px 20px;
      text-align: center;
      color: #64748b;
      font-size: 14px;
      border: 1px dashed #dbe3ef;
      border-radius: 18px;
      background: #f8fbff;
      grid-column: 1 / -1;
    }

    .vcWgToast {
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

    .vcWgToast.is-visible {
      transform: translateY(0);
      opacity: 1;
    }

    .vcWgToast.is-success {
      border-color: rgba(34, 197, 94, 0.28);
    }

    .vcWgToast.is-error {
      border-color: rgba(220, 38, 38, 0.28);
    }

    .vcWgModal {
      position: fixed;
      inset: 0;
      z-index: 1090;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      background: rgba(2, 6, 23, 0.56);
      backdrop-filter: blur(6px);
    }

    .vcWgModal[hidden] {
      display: none;
    }

    .vcWgModalCard {
      width: min(1080px, 100%);
      max-height: calc(100vh - 48px);
      overflow: auto;
      border-radius: 22px;
      background: #ffffff;
      box-shadow: 0 30px 70px rgba(15, 23, 42, 0.2);
    }

    .vcWgModalHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      padding: 22px 24px;
      border-bottom: 1px solid #e7edf5;
    }

    .vcWgModalTitle {
      margin: 0;
      color: #0f172a;
      font-size: 22px;
      font-weight: 700;
      word-break: break-word;
    }

    .vcWgModalSub {
      margin-top: 6px;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    .vcWgModalClose {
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

    .vcWgModalBody {
      padding: 24px;
      display: grid;
      grid-template-columns: minmax(0, 1.1fr) minmax(300px, 0.9fr);
      gap: 20px;
    }

    .vcWgPreviewPanel,
    .vcWgInfoPanel {
      border: 1px solid #e7edf5;
      border-radius: 18px;
      background: #f8fbff;
      padding: 18px;
    }

    .vcWgPreviewBox {
      border-radius: 16px;
      overflow: hidden;
      background: #eef2f7;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 340px;
    }

    .vcWgPreviewImage {
      width: 100%;
      max-height: 72vh;
      object-fit: contain;
      display: block;
      background: #ffffff;
    }

    .vcWgInfoGrid {
      display: grid;
      gap: 12px;
    }

    .vcWgInfoItem {
      border: 1px solid #e7edf5;
      border-radius: 14px;
      background: #ffffff;
      padding: 14px;
    }

    .vcWgInfoLabel {
      display: block;
      margin-bottom: 6px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
    }

    .vcWgInfoValue {
      color: #0f172a;
      font-size: 13px;
      line-height: 1.7;
      word-break: break-word;
    }

    .vcWgSwalPopup {
      width: min(24rem, calc(100vw - 24px));
      padding: 1.15rem;
      border-radius: 18px;
    }

    .vcWgSwalTitle {
      font-size: 20px;
      line-height: 1.25;
    }

    .vcWgSwalText {
      font-size: 14px;
      line-height: 1.6;
    }

    .vcWgSwalBtn {
      min-width: 100px;
      min-height: 40px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      margin: 0 4px;
    }

    @media (max-width: 1599px) {
      .vcWgGrid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
      }
    }

    @media (max-width: 1399px) {
      .vcWgGrid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (max-width: 1199px) {
      .vcWgStats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .vcWgGrid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (max-width: 991px) {
      .vcWgModalBody {
        grid-template-columns: 1fr;
      }

      .vcWgGrid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 767px) {
      .vcWgTitle {
        font-size: 22px;
      }

      .vcWgStats {
        grid-template-columns: 1fr;
      }

      .vcWgGrid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .vcWgTools,
      .vcWgSelect,
      .vcWgBtn {
        width: 100%;
      }

      .vcWgDropzoneTop,
      .vcWgDropActions,
      .vcWgToolbar {
        flex-direction: column;
        align-items: stretch;
      }

      .vcWgModal {
        padding: 12px;
      }

      .vcWgModalHead,
      .vcWgModalBody {
        padding-left: 18px;
        padding-right: 18px;
      }

      .vcWgToast {
        left: 16px;
        right: 16px;
        min-width: 0;
        max-width: none;
      }
    }

    @media (max-width: 575px) {
      .vcWgGrid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>

<body>
  <div class="container-scroller vcWgPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcWgWrap">
            <section class="vcWgTop">
              <div>
                <h1 class="vcWgTitle">Web Gallery</h1>
                <p class="vcWgCopy">Upload, preview, rename, copy, and delete only gallery assets.</p>
              </div>
              <div class="vcWgTools">
                <button type="button" class="vcWgBtn" id="vcWgRefresh"><i class="mdi mdi-refresh"></i> Refresh</button>
              </div>
            </section>

            <section class="vcWgStats">
              <article class="vcWgStatCard">
                <p class="vcWgStatLabel">Total Images</p>
                <h2 class="vcWgStatValue" id="vcWgStatTotal">0</h2>
              </article>
              <article class="vcWgStatCard">
                <p class="vcWgStatLabel">Total Size</p>
                <h2 class="vcWgStatValue" id="vcWgStatSize">0 B</h2>
              </article>
              <article class="vcWgStatCard">
                <p class="vcWgStatLabel">Formats</p>
                <h2 class="vcWgStatValue" id="vcWgStatFormats">0</h2>
              </article>
              <article class="vcWgStatCard">
                <p class="vcWgStatLabel">Latest Update</p>
                <h2 class="vcWgStatValue" id="vcWgStatLatest">-</h2>
              </article>
            </section>

            <section class="vcWgPanel">
              <div class="vcWgDropzone" id="vcWgDropzone">
                <div class="vcWgDropzoneTop">
                  <span class="vcWgDropIcon"><i class="mdi mdi-cloud-upload-outline"></i></span>
                  <div class="vcWgDropContent">
                    <h2 class="vcWgDropTitle">Upload to Gallery</h2>
                    <p class="vcWgDropCopy">Drag and drop one or multiple images here, or browse from your device. Files upload directly into the gallery folder.</p>
                  </div>
                </div>
                <div class="vcWgDropActions">
                  <button type="button" class="vcWgBtn" id="vcWgBrowse"><i class="mdi mdi-folder-upload-outline"></i> Browse Images</button>
                  <button type="button" class="vcWgBtn" id="vcWgClear" hidden><i class="mdi mdi-close-circle-outline"></i> Clear Selection</button>
                  <input type="file" id="vcWgUploadInput" class="vcWgUploadInput" accept="<?= htmlspecialchars($vcGalleryAcceptExtensions, ENT_QUOTES, 'UTF-8'); ?>" multiple>
                </div>
                <div class="vcWgDropNote" id="vcWgDropNote">Allowed formats: JPG, JPEG, PNG, WEBP, GIF, AVIF, BMP, SVG. Max <?= htmlspecialchars(vcGalleryHumanSize(VC_GALLERY_MAX_UPLOAD_SIZE), ENT_QUOTES, 'UTF-8'); ?> per file.</div>
              </div>

              <div class="vcWgToolbar">
                <label class="vcWgSearchWrap">
                  <i class="mdi mdi-magnify"></i>
                  <input type="search" class="vcWgSearch" id="vcWgSearch" placeholder="Search by image name, size, format, or resolution">
                </label>
                <select class="vcWgSelect" id="vcWgSort">
                  <option value="latest">Latest First</option>
                  <option value="oldest">Oldest First</option>
                  <option value="name_asc">Name A to Z</option>
                  <option value="name_desc">Name Z to A</option>
                  <option value="size_desc">Largest First</option>
                  <option value="size_asc">Smallest First</option>
                </select>
              </div>
              <div id="vcWgGrid" class="vcWgGrid"></div>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <div class="vcWgToast" id="vcWgToast"></div>

  <div class="vcWgModal" id="vcWgModal" hidden>
    <div class="vcWgModalCard" role="dialog" aria-modal="true" aria-labelledby="vcWgModalTitle">
      <div class="vcWgModalHead">
        <div>
          <h3 class="vcWgModalTitle" id="vcWgModalTitle">Image Preview</h3>
          <div class="vcWgModalSub" id="vcWgModalSub"></div>
        </div>
        <button type="button" class="vcWgModalClose" id="vcWgModalClose"><i class="mdi mdi-close"></i></button>
      </div>
      <div class="vcWgModalBody">
        <div class="vcWgPreviewPanel">
          <div class="vcWgPreviewBox">
            <img src="" alt="" class="vcWgPreviewImage" id="vcWgModalImage">
          </div>
        </div>
        <div class="vcWgInfoPanel">
          <div class="vcWgInfoGrid" id="vcWgModalMeta"></div>
        </div>
      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    (function () {
      const endpoint = <?= json_encode(strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') ?: '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
      const grid = document.getElementById('vcWgGrid');
      const searchInput = document.getElementById('vcWgSearch');
      const sortSelect = document.getElementById('vcWgSort');
      const refreshButton = document.getElementById('vcWgRefresh');
      const browseButton = document.getElementById('vcWgBrowse');
      const clearButton = document.getElementById('vcWgClear');
      const uploadInput = document.getElementById('vcWgUploadInput');
      const dropzone = document.getElementById('vcWgDropzone');
      const dropNote = document.getElementById('vcWgDropNote');
      const statTotal = document.getElementById('vcWgStatTotal');
      const statSize = document.getElementById('vcWgStatSize');
      const statFormats = document.getElementById('vcWgStatFormats');
      const statLatest = document.getElementById('vcWgStatLatest');
      const toast = document.getElementById('vcWgToast');
      const modal = document.getElementById('vcWgModal');
      const modalClose = document.getElementById('vcWgModalClose');
      const modalTitle = document.getElementById('vcWgModalTitle');
      const modalSub = document.getElementById('vcWgModalSub');
      const modalImage = document.getElementById('vcWgModalImage');
      const modalMeta = document.getElementById('vcWgModalMeta');

      const state = {
        items: [],
        filtered: [],
        activeName: '',
        openMenuName: '',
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

      function requestUpload(files) {
        const formData = new FormData();
        Array.from(files).forEach(function (file) {
          formData.append('images[]', file);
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
        toast.className = 'vcWgToast is-visible';
        if (tone) {
          toast.classList.add('is-' + tone);
        }

        window.clearTimeout(state.toastTimer);
        state.toastTimer = window.setTimeout(function () {
          toast.className = 'vcWgToast';
        }, 3200);
      }

      function confirmDialog(title, text, confirmText, tone) {
        return window.Swal.fire({
          title: title,
          text: text,
          icon: tone || 'warning',
          width: '24rem',
          showCancelButton: true,
          confirmButtonText: confirmText,
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          confirmButtonColor: tone === 'error' ? '#dc2626' : '#083f88',
          cancelButtonColor: '#64748b',
          focusCancel: true,
          buttonsStyling: false,
          customClass: {
            popup: 'vcWgSwalPopup',
            title: 'vcWgSwalTitle',
            htmlContainer: 'vcWgSwalText',
            confirmButton: 'vcWgSwalBtn',
            cancelButton: 'vcWgSwalBtn'
          }
        }).then(function (result) {
          return !!(result && result.isConfirmed);
        });
      }

      function copyUrlItem(name) {
        const item = findItem(name);
        if (!item) {
          return;
        }

        if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
          showToast('Clipboard access is not available in this browser.', 'error');
          return;
        }

        navigator.clipboard.writeText(window.location.origin + item.url).then(function () {
          showToast('Image URL copied to clipboard.', 'success');
        }).catch(function () {
          showToast('Unable to copy the image URL right now.', 'error');
        });
      }

      function copyImageItem(name) {
        const item = findItem(name);
        if (!item) {
          return;
        }

        if (!navigator.clipboard || typeof navigator.clipboard.write !== 'function' || typeof window.ClipboardItem === 'undefined') {
          showToast('Image clipboard copy is not supported in this browser.', 'error');
          return;
        }

        fetch(item.url, {
          credentials: 'same-origin'
        }).then(function (response) {
          if (!response.ok) {
            throw new Error('Unable to fetch this image.');
          }
          return response.blob();
        }).then(function (blob) {
          return navigator.clipboard.write([
            new window.ClipboardItem({
              [blob.type || 'image/png']: blob
            })
          ]);
        }).then(function () {
          showToast('Image copied to clipboard.', 'success');
        }).catch(function () {
          showToast('Unable to copy the image to clipboard right now.', 'error');
        });
      }

      function formatMeta(item) {
        return [item.size_text, '(' + item.dimensions_text + ')', item.extension.toUpperCase()].filter(Boolean).join(' ');
      }

      function applyFilters() {
        const search = String(searchInput.value || '').trim().toLowerCase();
        const sort = String(sortSelect.value || 'latest');

        state.filtered = state.items.filter(function (item) {
          return search === '' || item.search_blob.indexOf(search) !== -1;
        });

        state.filtered.sort(function (left, right) {
          if (sort === 'oldest') {
            return left.modified_timestamp - right.modified_timestamp || left.name.localeCompare(right.name);
          }

          if (sort === 'name_asc') {
            return left.name.localeCompare(right.name);
          }

          if (sort === 'name_desc') {
            return right.name.localeCompare(left.name);
          }

          if (sort === 'size_desc') {
            return right.size_bytes - left.size_bytes || left.name.localeCompare(right.name);
          }

          if (sort === 'size_asc') {
            return left.size_bytes - right.size_bytes || left.name.localeCompare(right.name);
          }

          return right.modified_timestamp - left.modified_timestamp || left.name.localeCompare(right.name);
        });
      }

      function updateStats(stats) {
        statTotal.textContent = String(stats.total_images || 0);
        statSize.textContent = stats.total_size_text || '0 B';
        statFormats.textContent = String(stats.total_formats || 0);
        statLatest.textContent = stats.latest_date || '-';
      }

      function closeMenus() {
        state.openMenuName = '';
        grid.querySelectorAll('.vcWgMenu.is-open').forEach(function (menu) {
          menu.classList.remove('is-open');
        });
      }

      function openMenu(name) {
        if (state.openMenuName === name) {
          closeMenus();
          return;
        }

        closeMenus();
        state.openMenuName = name;
        const menu = grid.querySelector('.vcWgMenu[data-menu-name="' + CSS.escape(name) + '"]');
        if (menu) {
          menu.classList.add('is-open');
        }
      }

      function renderGrid() {
        applyFilters();

        if (!state.filtered.length) {
          grid.innerHTML = '<div class="vcWgEmpty">No gallery images matched the current search.</div>';
          return;
        }

        grid.innerHTML = state.filtered.map(function (item) {
          return '' +
            '<article class="vcWgCard">' +
              '<div class="vcWgThumbWrap">' +
                '<img class="vcWgThumb" src="' + escapeHtml(item.url) + '" alt="' + escapeHtml(item.name) + '">' +
                '<div class="vcWgMenuWrap">' +
                  '<button type="button" class="vcWgMenuToggle" data-menu-toggle="' + escapeHtml(item.name) + '" aria-label="Open actions"><i class="mdi mdi-dots-horizontal"></i></button>' +
                  '<div class="vcWgMenu" data-menu-name="' + escapeHtml(item.name) + '">' +
                    '<button type="button" class="vcWgMenuItem" data-action="view" data-name="' + escapeHtml(item.name) + '"><i class="mdi mdi-eye-outline"></i> View</button>' +
                    '<button type="button" class="vcWgMenuItem" data-action="copy_url" data-name="' + escapeHtml(item.name) + '"><i class="mdi mdi-link-variant"></i> Copy URL</button>' +
                    '<button type="button" class="vcWgMenuItem" data-action="copy_image" data-name="' + escapeHtml(item.name) + '"><i class="mdi mdi-image-outline"></i> Copy Image</button>' +
                    '<button type="button" class="vcWgMenuItem" data-action="duplicate" data-name="' + escapeHtml(item.name) + '"><i class="mdi mdi-content-copy"></i> Duplicate</button>' +
                    '<button type="button" class="vcWgMenuItem is-danger" data-action="delete" data-name="' + escapeHtml(item.name) + '"><i class="mdi mdi-trash-can-outline"></i> Delete</button>' +
                  '</div>' +
                '</div>' +
              '</div>' +
              '<div class="vcWgBody">' +
                '<div class="vcWgNameRow">' +
                  '<h3 class="vcWgName">' + escapeHtml(item.name) + '</h3>' +
                  '<button type="button" class="vcWgRenameBtn" data-action="rename" data-name="' + escapeHtml(item.name) + '" aria-label="Rename image"><i class="mdi mdi-pencil-outline"></i></button>' +
                '</div>' +
                '<div class="vcWgDateLine">' + escapeHtml(item.modified_display) + '</div>' +
                '<div class="vcWgSizeLine">' + escapeHtml(item.size_text + ' (' + item.dimensions_text + ')') + '</div>' +
              '</div>' +
            '</article>';
        }).join('');
      }

      function findItem(name) {
        return state.items.find(function (item) {
          return item.name === name;
        }) || null;
      }

      function openModal(name) {
        const item = findItem(name);
        if (!item) {
          return;
        }

        state.activeName = item.name;
        modalTitle.textContent = item.name;
        modalSub.textContent = formatMeta(item);
        modalImage.src = item.url;
        modalImage.alt = item.name;
        modalMeta.innerHTML =
          '<article class="vcWgInfoItem"><span class="vcWgInfoLabel">File Name</span><div class="vcWgInfoValue">' + escapeHtml(item.name) + '</div></article>' +
          '<article class="vcWgInfoItem"><span class="vcWgInfoLabel">Format</span><div class="vcWgInfoValue">' + escapeHtml(item.extension.toUpperCase()) + '</div></article>' +
          '<article class="vcWgInfoItem"><span class="vcWgInfoLabel">Resolution</span><div class="vcWgInfoValue">' + escapeHtml(item.dimensions_text) + '</div></article>' +
          '<article class="vcWgInfoItem"><span class="vcWgInfoLabel">File Size</span><div class="vcWgInfoValue">' + escapeHtml(item.size_text) + '</div></article>' +
          '<article class="vcWgInfoItem"><span class="vcWgInfoLabel">Upload Date</span><div class="vcWgInfoValue">' + escapeHtml(item.modified_display) + '</div></article>';
        modal.hidden = false;
      }

      function closeModal() {
        modal.hidden = true;
        state.activeName = '';
        modalImage.src = '';
        modalImage.alt = '';
      }

      function setBusy(isBusy, noteText) {
        state.isBusy = isBusy;
        refreshButton.disabled = isBusy;
        browseButton.disabled = isBusy;
        sortSelect.disabled = isBusy;
        searchInput.disabled = isBusy;
        uploadInput.disabled = isBusy;
        clearButton.hidden = isBusy || uploadInput.files.length === 0;
        if (noteText) {
          dropNote.textContent = noteText;
        } else {
          dropNote.textContent = 'Allowed formats: JPG, JPEG, PNG, WEBP, GIF, AVIF, BMP, SVG. Max <?= htmlspecialchars(vcGalleryHumanSize(VC_GALLERY_MAX_UPLOAD_SIZE), ENT_QUOTES, 'UTF-8'); ?> per file.';
        }
      }

      function loadGallery() {
        setBusy(true, 'Loading gallery images...');
        grid.innerHTML = '<div class="vcWgEmpty">Loading gallery images...</div>';

        request('list').then(function (payload) {
          state.items = Array.isArray(payload.items) ? payload.items : [];
          updateStats(payload.stats || {});
          renderGrid();
          setBusy(false);
        }).catch(function (error) {
          grid.innerHTML = '<div class="vcWgEmpty">' + escapeHtml(error.message || 'Unable to load gallery images right now.') + '</div>';
          setBusy(false);
          showToast(error.message || 'Unable to load gallery images right now.', 'error');
        });
      }

      function resetUploader() {
        uploadInput.value = '';
        clearButton.hidden = true;
        state.dragDepth = 0;
        dropzone.classList.remove('is-dragover');
        setBusy(false);
      }

      function handleUpload(files) {
        if (!files || files.length === 0 || state.isBusy) {
          return;
        }

        setBusy(true, files.length + ' file(s) uploading to gallery...');
        requestUpload(files).then(function (payload) {
          showToast(payload.message || 'Image upload completed successfully.', 'success');
          resetUploader();
          return loadGallery();
        }).catch(function (error) {
          showToast(error.message || 'Unable to upload images right now.', 'error');
          resetUploader();
        });
      }

      function renameItem(name) {
        const item = findItem(name);
        if (!item) {
          return;
        }

        window.Swal.fire({
          title: 'Rename Image',
          input: 'text',
          inputValue: item.name,
          inputLabel: 'Enter a new file name',
          inputPlaceholder: 'example.jpg',
          width: '24rem',
          showCancelButton: true,
          confirmButtonText: 'Rename',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#083f88',
          cancelButtonColor: '#64748b',
          buttonsStyling: false,
          customClass: {
            popup: 'vcWgSwalPopup',
            title: 'vcWgSwalTitle',
            htmlContainer: 'vcWgSwalText',
            confirmButton: 'vcWgSwalBtn',
            cancelButton: 'vcWgSwalBtn'
          },
          inputValidator: function (value) {
            if (!String(value || '').trim()) {
              return 'File name is required.';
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
              name: name,
              new_name: result.value
            }
          }).then(function (payload) {
            showToast(payload.message || 'Image renamed successfully.', 'success');
            closeMenus();
            closeModal();
            return loadGallery();
          }).catch(function (error) {
            showToast(error.message || 'Unable to rename this image.', 'error');
          });
        });
      }

      function duplicateItem(name) {
        confirmDialog('Duplicate Image?', 'A duplicate copy of this image will be created in the same gallery folder.', 'Yes, Duplicate', 'question').then(function (confirmed) {
          if (!confirmed) {
            return;
          }

          request('copy', {
            method: 'POST',
            body: {
              name: name
            }
          }).then(function (payload) {
            showToast(payload.message || 'Image duplicated successfully.', 'success');
            closeMenus();
            return loadGallery();
          }).catch(function (error) {
            showToast(error.message || 'Unable to duplicate this image.', 'error');
          });
        });
      }

      function deleteItem(name) {
        confirmDialog('Delete Image?', 'This image will be deleted permanently from the gallery folder.', 'Yes, Delete', 'warning').then(function (confirmed) {
          if (!confirmed) {
            return;
          }

          request('delete', {
            method: 'POST',
            body: {
              name: name
            }
          }).then(function (payload) {
            showToast(payload.message || 'Image deleted successfully.', 'success');
            closeMenus();
            closeModal();
            return loadGallery();
          }).catch(function (error) {
            showToast(error.message || 'Unable to delete this image.', 'error');
          });
        });
      }

      refreshButton.addEventListener('click', loadGallery);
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
      clearButton.addEventListener('click', resetUploader);
      uploadInput.addEventListener('change', function () {
        clearButton.hidden = uploadInput.files.length === 0;
        handleUpload(uploadInput.files);
      });
      searchInput.addEventListener('input', renderGrid);
      sortSelect.addEventListener('change', renderGrid);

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

      grid.addEventListener('click', function (event) {
        const menuToggle = event.target.closest('[data-menu-toggle]');
        if (menuToggle) {
          event.stopPropagation();
          openMenu(menuToggle.getAttribute('data-menu-toggle') || '');
          return;
        }

        const actionButton = event.target.closest('[data-action]');
        if (!actionButton) {
          return;
        }

        const action = actionButton.getAttribute('data-action');
        const name = actionButton.getAttribute('data-name') || '';
        closeMenus();

        if (action === 'view') {
          openModal(name);
          return;
        }

        if (action === 'rename') {
          renameItem(name);
          return;
        }

        if (action === 'copy_url') {
          copyUrlItem(name);
          return;
        }

        if (action === 'copy_image') {
          copyImageItem(name);
          return;
        }

        if (action === 'duplicate') {
          duplicateItem(name);
          return;
        }

        if (action === 'delete') {
          deleteItem(name);
        }
      });

      document.addEventListener('click', function (event) {
        if (!event.target.closest('.vcWgMenuWrap')) {
          closeMenus();
        }
      });

      modalClose.addEventListener('click', closeModal);
      modal.addEventListener('click', function (event) {
        if (event.target === modal) {
          closeModal();
        }
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          closeMenus();
          if (!modal.hidden) {
            closeModal();
          }
        }
      });

      loadGallery();
    })();
  </script>
</body>

</html>
<?php
function vcGalleryJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function vcGalleryRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcGalleryPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcGalleryDirectoryAssert(string $directory): void
{
    if (!is_dir($directory)) {
        throw new RuntimeException('Gallery directory could not be found.', 404);
    }
}

function vcGalleryEnsureWritable(string $directory): void
{
    vcGalleryDirectoryAssert($directory);

    if (!is_writable($directory)) {
        throw new RuntimeException('Gallery directory is not writable.', 500);
    }
}

function vcGalleryAllowedExtensions(): array
{
    return array('jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'bmp', 'svg');
}

function vcGalleryAllowedMimeTypes(): array
{
    return array(
        'jpg' => array('image/jpeg', 'image/pjpeg'),
        'jpeg' => array('image/jpeg', 'image/pjpeg'),
        'png' => array('image/png'),
        'webp' => array('image/webp'),
        'gif' => array('image/gif'),
        'avif' => array('image/avif'),
        'bmp' => array('image/bmp', 'image/x-ms-bmp'),
        'svg' => array('image/svg+xml', 'text/plain', 'application/octet-stream'),
    );
}

function vcGalleryIsImageFile(string $fileName): bool
{
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    return in_array($extension, vcGalleryAllowedExtensions(), true);
}

function vcGalleryValidateImageName(string $directory, string $name): string
{
    vcGalleryDirectoryAssert($directory);
    $name = trim(str_replace(array('\\', '/', "\0"), '', $name));

    if ($name === '' || !vcGalleryIsImageFile($name)) {
        throw new RuntimeException('Invalid image selected.', 422);
    }

    $path = $directory . DIRECTORY_SEPARATOR . $name;

    if (!is_file($path)) {
        throw new RuntimeException('Image not found.', 404);
    }

    return $name;
}

function vcGalleryListItems(string $directory, string $urlBase): array
{
    vcGalleryDirectoryAssert($directory);
    $entries = scandir($directory);

    if ($entries === false) {
        throw new RuntimeException('Gallery directory could not be read.', 500);
    }

    $items = array();

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..' || !vcGalleryIsImageFile($entry)) {
            continue;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $entry;

        if (!is_file($path)) {
            continue;
        }

        $items[] = vcGalleryMapItem($directory, $urlBase, $entry);
    }

    usort(
        $items,
        static function (array $left, array $right): int {
            if ($left['modified_timestamp'] === $right['modified_timestamp']) {
                return strcasecmp($left['name'], $right['name']);
            }

            return $right['modified_timestamp'] <=> $left['modified_timestamp'];
        }
    );

    return $items;
}

function vcGalleryMapItem(string $directory, string $urlBase, string $name): array
{
    $path = $directory . DIRECTORY_SEPARATOR . $name;
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $sizeBytes = (int) (@filesize($path) ?: 0);
    $modifiedTimestamp = (int) (@filemtime($path) ?: time());
    $dimensions = vcGalleryDimensions($path, $extension);
    $url = rtrim($urlBase, '/') . '/' . str_replace('%2F', '/', rawurlencode($name)) . '?v=' . $modifiedTimestamp;
    $searchBlob = strtolower(
        implode(
            ' ',
            array_filter(
                array(
                    $name,
                    $extension,
                    $dimensions['text'],
                    vcGalleryHumanSize($sizeBytes),
                    date('d M Y h:i A', $modifiedTimestamp),
                ),
                static fn($value): bool => trim((string) $value) !== ''
            )
        )
    );

    return array(
        'name' => $name,
        'extension' => $extension,
        'url' => $url,
        'size_bytes' => $sizeBytes,
        'size_text' => vcGalleryHumanSize($sizeBytes),
        'width' => $dimensions['width'],
        'height' => $dimensions['height'],
        'dimensions_text' => $dimensions['text'],
        'modified_timestamp' => $modifiedTimestamp,
        'modified_display' => date('d M Y', $modifiedTimestamp),
        'search_blob' => $searchBlob,
    );
}

function vcGalleryStats(array $items): array
{
    $totalSize = 0;
    $formats = array();
    $latestTimestamp = 0;

    foreach ($items as $item) {
        $totalSize += (int) ($item['size_bytes'] ?? 0);
        $formats[strtolower((string) ($item['extension'] ?? ''))] = true;
        $latestTimestamp = max($latestTimestamp, (int) ($item['modified_timestamp'] ?? 0));
    }

    return array(
        'total_images' => count($items),
        'total_size_bytes' => $totalSize,
        'total_size_text' => vcGalleryHumanSize($totalSize),
        'total_formats' => count($formats),
        'latest_date' => $latestTimestamp > 0 ? date('d M Y', $latestTimestamp) : '-',
    );
}

function vcGalleryUploadItems(string $directory, string $urlBase, $uploadedFiles): array
{
    vcGalleryEnsureWritable($directory);
    $entries = vcGalleryNormalizeUploadEntries($uploadedFiles);

    if ($entries === array()) {
        throw new RuntimeException('Select one or more images to upload.', 422);
    }

    $storedNames = array();

    foreach ($entries as $entry) {
        $storedNames[] = vcGalleryStoreUploadedFile($directory, $entry);
    }

    $items = array();
    foreach ($storedNames as $storedName) {
        $items[] = vcGalleryMapItem($directory, $urlBase, $storedName);
    }

    return $items;
}

function vcGalleryNormalizeUploadEntries($uploadedFiles): array
{
    if (!is_array($uploadedFiles) || !isset($uploadedFiles['name'])) {
        return array();
    }

    $names = $uploadedFiles['name'];
    $tmpNames = $uploadedFiles['tmp_name'] ?? array();
    $sizes = $uploadedFiles['size'] ?? array();
    $errors = $uploadedFiles['error'] ?? array();
    $types = $uploadedFiles['type'] ?? array();

    if (!is_array($names)) {
        return array(
            array(
                'name' => (string) $names,
                'tmp_name' => (string) ($tmpNames ?? ''),
                'size' => (int) ($sizes ?? 0),
                'error' => (int) ($errors ?? UPLOAD_ERR_NO_FILE),
                'type' => (string) ($types ?? ''),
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
            'type' => (string) ($types[$index] ?? ''),
        );
    }

    return $entries;
}

function vcGalleryStoreUploadedFile(string $directory, array $entry): string
{
    $uploadError = (int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError !== UPLOAD_ERR_OK) {
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('No image file was uploaded.', 422);
        }

        throw new RuntimeException('One of the image uploads failed.', 400);
    }

    $originalName = trim((string) ($entry['name'] ?? ''));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $tmpName = (string) ($entry['tmp_name'] ?? '');
    $size = (int) ($entry['size'] ?? 0);

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('Invalid uploaded image detected.', 400);
    }

    if (!in_array($extension, vcGalleryAllowedExtensions(), true)) {
        throw new RuntimeException('Only supported gallery image formats can be uploaded.', 422);
    }

    if ($size <= 0 || $size > VC_GALLERY_MAX_UPLOAD_SIZE) {
        throw new RuntimeException('Each uploaded image must be smaller than ' . vcGalleryHumanSize(VC_GALLERY_MAX_UPLOAD_SIZE) . '.', 422);
    }

    vcGalleryValidateUploadedImage($tmpName, $extension);

    $safeBase = vcGallerySafeUploadBase(pathinfo($originalName, PATHINFO_FILENAME));
    $targetName = vcGalleryUniqueName($directory, $safeBase, $extension);
    $targetPath = $directory . DIRECTORY_SEPARATOR . $targetName;

    if (!move_uploaded_file($tmpName, $targetPath)) {
        throw new RuntimeException('An uploaded image could not be moved into the gallery.', 500);
    }

    return $targetName;
}

function vcGallerySafeUploadBase(string $value): string
{
    $value = trim($value);
    $value = preg_replace('/[^A-Za-z0-9._-]+/', '-', $value) ?: '';
    $value = trim($value, '-._');

    return $value === '' ? 'image' : $value;
}

function vcGalleryUniqueName(string $directory, string $baseName, string $extension): string
{
    $candidate = $baseName . '.' . $extension;
    $counter = 2;

    while (file_exists($directory . DIRECTORY_SEPARATOR . $candidate)) {
        $candidate = $baseName . '-' . $counter . '.' . $extension;
        $counter++;
    }

    return $candidate;
}

function vcGalleryValidateUploadedImage(string $tmpName, string $extension): void
{
    if ($extension === 'svg') {
        $sample = @file_get_contents($tmpName, false, null, 0, 4096);
        if (!is_string($sample) || stripos($sample, '<svg') === false) {
            throw new RuntimeException('The uploaded SVG file is not valid.', 422);
        }
        return;
    }

    $mimeType = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
          $mimeType = (string) finfo_file($finfo, $tmpName);
          finfo_close($finfo);
        }
    }

    $allowedMimes = vcGalleryAllowedMimeTypes()[$extension] ?? array();
    $sizeData = @getimagesize($tmpName);

    if (($mimeType !== '' && in_array($mimeType, $allowedMimes, true)) || is_array($sizeData)) {
        return;
    }

    throw new RuntimeException('One of the uploaded files is not a valid image.', 422);
}

function vcGalleryRenameItem(string $directory, string $name, string $newName): string
{
    vcGalleryEnsureWritable($directory);
    $sourcePath = $directory . DIRECTORY_SEPARATOR . $name;
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $baseName = trim((string) preg_replace('/\s+/u', ' ', $newName));

    if ($baseName === '') {
        throw new RuntimeException('A new file name is required.', 422);
    }

    $baseName = str_replace(array('\\', '/', "\0"), '', $baseName);
    $baseName = preg_replace('/[^A-Za-z0-9._ -]/', '', $baseName) ?: '';
    $baseName = trim($baseName, '. ');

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

    if (!vcGalleryIsImageFile($finalName)) {
        throw new RuntimeException('Only supported image files can be used.', 422);
    }

    if (strcasecmp($finalName, $name) === 0) {
        return $name;
    }

    $targetPath = $directory . DIRECTORY_SEPARATOR . $finalName;

    if (file_exists($targetPath)) {
        throw new RuntimeException('Another image already uses that file name.', 409);
    }

    if (!@rename($sourcePath, $targetPath)) {
        throw new RuntimeException('Image could not be renamed.', 500);
    }

    return $finalName;
}

function vcGalleryCopyItem(string $directory, string $name): string
{
    vcGalleryEnsureWritable($directory);
    $sourcePath = $directory . DIRECTORY_SEPARATOR . $name;
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $baseName = pathinfo($name, PATHINFO_FILENAME);
    $candidateName = $baseName . '-copy.' . $extension;
    $counter = 2;

    while (file_exists($directory . DIRECTORY_SEPARATOR . $candidateName)) {
        $candidateName = $baseName . '-copy-' . $counter . '.' . $extension;
        $counter++;
    }

    $targetPath = $directory . DIRECTORY_SEPARATOR . $candidateName;

    if (!@copy($sourcePath, $targetPath)) {
        throw new RuntimeException('Image could not be copied.', 500);
    }

    return $candidateName;
}

function vcGalleryDeleteItem(string $directory, string $name): void
{
    vcGalleryEnsureWritable($directory);
    $path = $directory . DIRECTORY_SEPARATOR . $name;

    if (!@unlink($path)) {
        throw new RuntimeException('Image could not be deleted.', 500);
    }
}

function vcGalleryDimensions(string $path, string $extension): array
{
    if ($extension === 'svg') {
        $svg = @file_get_contents($path);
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

function vcGalleryHumanSize(int $bytes): string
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
