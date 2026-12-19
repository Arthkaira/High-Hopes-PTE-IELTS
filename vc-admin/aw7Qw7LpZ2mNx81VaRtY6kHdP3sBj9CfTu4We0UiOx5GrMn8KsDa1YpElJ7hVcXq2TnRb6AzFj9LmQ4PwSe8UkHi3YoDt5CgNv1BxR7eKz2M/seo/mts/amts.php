<?php
declare(strict_types=1);

const VC_AMTS_META_FILE_MAX_SIZE = 262144;

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAmtsAdminRoot = realpath(dirname(__DIR__, 2));
$vcAmtsProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcAmtsAdminRoot === false || $vcAmtsProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAmtsSessionBootstrap = $vcAmtsProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAmtsSessionBootstrap)) {
    require_once $vcAmtsSessionBootstrap;
}

require_once $vcAmtsProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

vcAmtsEnsureTable();

$vcAmtsAction = trim((string) ($_GET['action'] ?? ''));

if ($vcAmtsAction !== '') {
    try {
        switch ($vcAmtsAction) {
            case 'list':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAmtsListPayload($vcAmtsProjectRoot),
                    )
                );
                break;

            case 'load':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcAmtsLoadPayload($vcAmtsProjectRoot, (int) ($_GET['id'] ?? 0)),
                    )
                );
                break;

            case 'save':
                vcAmtsRequirePost();
                $vcAmtsPayload = vcAmtsPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'SEO file updated successfully.',
                        'data' => vcAmtsSavePayload($vcAmtsProjectRoot, $vcAmtsPayload),
                    )
                );
                break;

            case 'save_code':
                vcAmtsRequirePost();
                $vcAmtsPayload = vcAmtsPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'SEO code updated successfully.',
                        'data' => vcAmtsSaveCodePayload($vcAmtsProjectRoot, $vcAmtsPayload),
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
    .vcAmtsPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(8, 63, 136, 0.08) 0, rgba(8, 63, 136, 0) 26%),
        linear-gradient(180deg, #f5f7fb 0%, #edf2f9 100%);
    }

    .vcAmtsShell {
      display: grid;
      gap: 18px;
    }

    .vcAmtsTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .vcAmtsTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.12;
      margin-top: 10px;
    }

    .vcAmtsCopy {
      margin: 8px 0 0;
      max-width: 82ch;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    .vcAmtsTools {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAmtsBtn {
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
    }

    .vcAmtsBtn:hover {
      border-color: rgba(8, 63, 136, 0.2);
      box-shadow: 0 12px 26px rgba(8, 63, 136, 0.12);
    }

    .vcAmtsBtn.btn-primary,
    .vcAmtsBtn.btn-success,
    .vcAmtsBtn.btn-danger,
    .vcAmtsBtn.btn-info,
    .vcAmtsBtn.btn-warning {
      color: #ffffff;
      border-color: transparent;
    }

    .vcAmtsBtn.btn-warning {
      color: #0f172a;
    }

    .vcAmtsBtn.btn-primary:hover,
    .vcAmtsBtn.btn-success:hover,
    .vcAmtsBtn.btn-danger:hover,
    .vcAmtsBtn.btn-info:hover,
    .vcAmtsBtn.btn-warning:hover {
      color: #ffffff;
    }

    .vcAmtsBtn.btn-warning:hover {
      color: #0f172a;
    }

    .vcAmtsBtn[disabled] {
      opacity: 0.58;
      cursor: not-allowed;
      box-shadow: none;
    }

    .vcAmtsStats {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 16px;
    }

    .vcAmtsStatCard,
    .vcAmtsPanel {
      border: 1px solid #dde5f0;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.96);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
    }

    .vcAmtsStatCard {
      padding: 18px;
    }

    .vcAmtsStatLabel {
      margin: 0 0 8px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcAmtsStatValue {
      margin: 0;
      color: #0f172a;
      font-size: 22px;
      font-weight: 700;
      line-height: 1.1;
    }

    .vcAmtsPanel {
      padding: 18px;
      display: grid;
      gap: 16px;
    }

    .vcAmtsPanelHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcAmtsPanelTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.2;
    }

    .vcAmtsPanelCopy {
      margin: 6px 0 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.6;
    }

    .vcAmtsSearchWrap {
      display: grid;
      gap: 10px;
      align-items: start;
    }

    .vcAmtsSearch {
      width: min(100%, 320px);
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

    .vcAmtsSearch:focus,
    .vcAmtsField:focus {
      border-color: #1367d1;
      box-shadow: 0 0 0 4px rgba(19, 103, 209, 0.08);
    }

    .vcAmtsCardGrid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
      gap: 14px;
    }

    .vcAmtsCard {
      width: 100%;
      border: 1px solid #d9e2ee;
      border-radius: 18px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
      padding: 16px;
      display: grid;
      gap: 12px;
      text-align: left;
      transition: 0.2s ease;
      cursor: pointer;
      position: relative;
      overflow: hidden;
    }

    .vcAmtsCard::before {
      content: '';
      position: absolute;
      inset: 0 auto auto 0;
      width: 100%;
      height: 3px;
      background: linear-gradient(90deg, transparent, rgba(19, 103, 209, 0.5), transparent);
      opacity: 0;
      transition: 0.18s ease;
    }

    .vcAmtsCard:hover {
      border-color: rgba(19, 103, 209, 0.28);
      transform: translateY(-1px);
      box-shadow: 0 16px 34px rgba(8, 63, 136, 0.08);
    }

    .vcAmtsCard.is-active {
      border-color: rgba(19, 103, 209, 0.4);
      box-shadow: 0 18px 38px rgba(19, 103, 209, 0.12);
    }

    .vcAmtsCard.is-active::before {
      opacity: 1;
    }

    .vcAmtsCardTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
    }

    .vcAmtsCardTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 700;
      line-height: 1.35;
    }

    .vcAmtsCardFile,
    .vcAmtsCardRoute,
    .vcAmtsCardMeta {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.55;
      word-break: break-word;
    }

    .vcAmtsCardMeta strong {
      color: #0f172a;
      font-weight: 600;
    }

    .vcAmtsBadgeRow {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .vcAmtsBadge {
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

    .vcAmtsBadge.is-locked {
      background: rgba(8, 63, 136, 0.1);
      color: #083f88;
    }

    .vcAmtsBadge.is-unlocked {
      background: rgba(15, 23, 42, 0.08);
      color: #475569;
    }

    .vcAmtsBadge.is-danger {
      background: rgba(239, 68, 68, 0.12);
      color: #b91c1c;
    }

    .vcAmtsBadge.is-warning {
      background: rgba(245, 158, 11, 0.14);
      color: #b45309;
    }

    .vcAmtsBadge.is-info {
      background: rgba(14, 165, 233, 0.14);
      color: #0369a1;
    }

    .vcAmtsEditorHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      padding-bottom: 8px;
      border-bottom: 1px solid #edf2f7;
    }

    .vcAmtsEditorTitle {
      margin: 0;
      color: #0f172a;
      font-size: 20px;
      font-weight: 700;
      line-height: 1.18;
    }

    .vcAmtsEditorMeta {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
      margin-top: 10px;
    }

    .vcAmtsMetaPill {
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

    .vcAmtsEditorLayout {
      display: grid;
      grid-template-columns: minmax(0, 1.45fr) minmax(300px, 0.85fr);
      gap: 18px;
      align-items: start;
    }

    .vcAmtsForm {
      display: grid;
      gap: 16px;
    }

    .vcAmtsFieldGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }

    .vcAmtsFieldGroup {
      display: grid;
      gap: 8px;
    }

    .vcAmtsFieldGroup.is-span-2 {
      grid-column: span 2;
    }

    .vcAmtsLabel {
      color: #0f172a;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcAmtsField,
    .vcAmtsReadonly {
      width: 100%;
      min-height: 44px;
      border-radius: 14px;
      border: 1px solid #d6dfeb;
      background: #ffffff;
      padding: 12px 14px;
      color: #0f172a;
      font-size: 13px;
      line-height: 1.6;
      outline: none;
      transition: 0.18s ease;
    }

    .vcAmtsField[type="text"],
    .vcAmtsField[type="url"] {
      height: 44px;
      min-height: 44px;
    }

    .vcAmtsField textarea,
    textarea.vcAmtsField {
      resize: vertical;
    }

    .vcAmtsReadonly {
      background: #f8fbff;
      color: #475569;
    }

    .vcAmtsHint {
      margin: 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.55;
    }

    .vcAmtsAside {
      display: grid;
      gap: 16px;
    }

    .vcAmtsMiniCard {
      border: 1px solid #e2e8f0;
      border-radius: 18px;
      background: linear-gradient(180deg, #ffffff 0%, #fafcff 100%);
      padding: 16px;
      display: grid;
      gap: 12px;
    }

    .vcAmtsMiniTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 700;
      line-height: 1.3;
    }

    .vcAmtsMiniText {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.65;
    }

    .vcAmtsTips {
      display: grid;
      gap: 12px;
    }

    .vcAmtsTipRow {
      display: grid;
      gap: 8px;
      padding: 12px 14px;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
    }

    .vcAmtsTipTop {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAmtsTipLabel {
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
    }

    .vcAmtsTipMeta {
      color: #64748b;
      font-size: 12px;
      line-height: 1.55;
      word-break: break-word;
    }

    .vcAmtsTipStatus {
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

    .vcAmtsTipStatus.is-good {
      background: rgba(34, 197, 94, 0.12);
      color: #15803d;
    }

    .vcAmtsTipStatus.is-warn {
      background: rgba(245, 158, 11, 0.14);
      color: #b45309;
    }

    .vcAmtsTipStatus.is-danger {
      background: rgba(239, 68, 68, 0.12);
      color: #b91c1c;
    }

    .vcAmtsCodeHelp {
      margin: 0;
      color: #64748b;
      font-size: 13px;
      line-height: 1.65;
    }

    .vcAmtsCode {
      min-height: 360px;
      border-radius: 16px;
      background: #0f172a;
      color: #dbeafe;
      padding: 16px;
      font-size: 12px;
      line-height: 1.7;
      white-space: pre-wrap;
      word-break: break-word;
      overflow: auto;
      margin: 0;
    }

    .vcAmtsNotice {
      display: none;
      padding: 14px 16px;
      border-radius: 16px;
      font-size: 13px;
      font-weight: 600;
      line-height: 1.55;
    }

    .vcAmtsNotice.is-visible {
      display: block;
    }

    .vcAmtsNotice.is-info {
      background: rgba(14, 165, 233, 0.1);
      color: #075985;
      border: 1px solid rgba(14, 165, 233, 0.16);
    }

    .vcAmtsNotice.is-success {
      background: rgba(34, 197, 94, 0.1);
      color: #166534;
      border: 1px solid rgba(34, 197, 94, 0.16);
    }

    .vcAmtsNotice.is-warning {
      background: rgba(245, 158, 11, 0.12);
      color: #92400e;
      border: 1px solid rgba(245, 158, 11, 0.16);
    }

    .vcAmtsNotice.is-danger {
      background: rgba(239, 68, 68, 0.1);
      color: #991b1b;
      border: 1px solid rgba(239, 68, 68, 0.16);
    }

    .vcAmtsModalNotice {
      margin: 0;
    }

    .vcAmtsEmpty {
      border: 1px dashed #d8e0eb;
      border-radius: 18px;
      padding: 28px;
      background: #fbfdff;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
      text-align: center;
    }

    .vcAmtsEmpty strong {
      display: block;
      color: #0f172a;
      font-size: 15px;
      margin-bottom: 6px;
    }

    .vcAmtsListMeta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
      color: #64748b;
      font-size: 12px;
    }

    .vcAmtsLink {
      color: #1367d1;
      text-decoration: none;
      font-weight: 600;
    }

    .vcAmtsLink:hover {
      color: #083f88;
      text-decoration: underline;
    }

    .vcAmtsTop {
      align-items: center;
      justify-content: flex-start;
    }

    .vcAmtsPanelHead {
      align-items: center;
    }

    .vcAmtsSearchWrap {
      justify-items: end;
    }

    .vcAmtsCardGrid {
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
    }

    .vcAmtsCard {
      min-height: 156px;
      padding: 18px 18px 16px;
      gap: 14px;
      cursor: default;
      align-content: space-between;
      border-color: #dbe4f1;
      background:
        radial-gradient(circle at top right, rgba(19, 103, 209, 0.08) 0, rgba(19, 103, 209, 0) 38%),
        linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
      box-shadow: 0 14px 28px rgba(15, 23, 42, 0.05);
    }

    .vcAmtsCard::before {
      display: block;
      inset: 16px auto auto 18px;
      width: 64px;
      height: 4px;
      border-radius: 999px;
      background: linear-gradient(90deg, #0ea5e9 0%, #1367d1 100%);
      opacity: 0.95;
    }

    .vcAmtsCardTop {
      min-height: 66px;
      align-items: flex-start;
    }

    .vcAmtsCardTitle {
      max-width: 15ch;
      padding-top: 10px;
      font-size: 17px;
      font-weight: 600;
      line-height: 1.32;
      letter-spacing: -0.01em;
    }

    .vcAmtsCardActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      padding-top: 14px;
      border-top: 1px solid #e8eff8;
    }

    .vcAmtsIconBtn {
      width: 40px;
      height: 40px;
      border-radius: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 19px;
      transition: 0.18s ease;
      outline: none;
      padding: 0;
      box-shadow: 0 8px 18px rgba(8, 63, 136, 0.08);
    }

    .vcAmtsIconBtn:hover {
      transform: translateY(-1px);
      box-shadow: 0 12px 24px rgba(8, 63, 136, 0.16);
    }

    .vcAmtsIconBtn.is-active {
      box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.14), 0 14px 28px rgba(8, 63, 136, 0.16);
    }

    .vcAmtsModal {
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

    .vcAmtsModal.is-open {
      display: flex;
    }

    .vcAmtsModalDialog {
      width: min(960px, 100%);
      max-height: calc(100vh - 56px);
      border-radius: 28px;
      background: #ffffff;
      border: 1px solid rgba(219, 228, 239, 0.9);
      box-shadow: 0 36px 90px rgba(15, 23, 42, 0.18);
      display: grid;
      grid-template-rows: auto minmax(0, 1fr) auto;
      overflow: hidden;
    }

    .vcAmtsModalDialog.is-wide {
      width: min(1180px, 100%);
    }

    .vcAmtsModalHead,
    .vcAmtsModalFoot {
      padding: 22px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      background: linear-gradient(180deg, rgba(248, 251, 255, 0.98) 0%, rgba(255, 255, 255, 0.98) 100%);
    }

    .vcAmtsModalHead {
      border-bottom: 1px solid #e7eef7;
    }

    .vcAmtsModalFoot {
      border-top: 1px solid #e7eef7;
    }

    .vcAmtsModalBody {
      padding: 24px;
      overflow: auto;
      display: grid;
      gap: 18px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
    }

    .vcAmtsModalEyebrow {
      margin: 0 0 6px;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
    }

    .vcAmtsModalTitle {
      margin: 0;
      color: #0f172a;
      font-size: 26px;
      font-weight: 700;
      line-height: 1.18;
    }

    .vcAmtsCloseBtn {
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

    .vcAmtsCloseBtn:hover {
      color: #dc2626;
      border-color: rgba(220, 38, 38, 0.22);
      box-shadow: 0 14px 28px rgba(220, 38, 38, 0.08);
    }

    .vcAmtsModalMeta {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAmtsModalLayout {
      display: grid;
      grid-template-columns: minmax(0, 1.45fr) minmax(300px, 0.85fr);
      gap: 18px;
      align-items: start;
    }

    .vcAmtsViewGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }

    .vcAmtsViewItem {
      border: 1px solid #e2e8f0;
      border-radius: 18px;
      background: #ffffff;
      padding: 16px;
      display: grid;
      gap: 8px;
    }

    .vcAmtsViewItem.is-span-2 {
      grid-column: span 2;
    }

    .vcAmtsViewLabel {
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcAmtsViewValue {
      color: #0f172a;
      font-size: 14px;
      line-height: 1.7;
      white-space: pre-wrap;
      word-break: break-word;
    }

    .vcAmtsModalCode,
    .vcAmtsCodeInput {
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

    .vcAmtsCodeInput {
      resize: vertical;
      outline: none;
    }

    .vcAmtsMiniCard .vcAmtsCode {
      min-height: 280px;
    }

    body.vcAmtsModalLock {
      overflow: hidden;
    }

    @media (max-width: 1199px) {
      .vcAmtsStats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .vcAmtsEditorLayout {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAmtsModalLayout,
      .vcAmtsViewGrid {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAmtsViewItem.is-span-2 {
        grid-column: span 1;
      }
    }

    @media (max-width: 767px) {
      .vcAmtsStats,
      .vcAmtsFieldGrid {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAmtsFieldGroup.is-span-2 {
        grid-column: span 1;
      }

      .vcAmtsCardGrid {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAmtsSearch {
        width: 100%;
      }

      .vcAmtsModal {
        padding: 16px;
      }

      .vcAmtsCardTitle {
        font-size: 16px;
      }

      .vcAmtsSearchWrap {
        width: 100%;
        justify-items: stretch;
      }
    }
  </style>
</head>

<body class="vcAmtsPage">
  <div class="container-scroller">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcAmtsShell">
            <div class="vcAmtsTop">
              <h1 class="vcAmtsTitle">All Meta's</h1>
            </div>

            <div class="vcAmtsNotice" id="vcAmtsNotice"></div>

            <section class="vcAmtsPanel">
              <div class="vcAmtsPanelHead">
                <h2 class="vcAmtsPanelTitle">Page Cards</h2>
                <div class="vcAmtsSearchWrap">
                  <input type="search" class="vcAmtsSearch" id="vcAmtsSearch" placeholder="Search by page name">
                  <div class="vcAmtsListMeta">
                    <span id="vcAmtsResultCount">0 pages</span>
                  </div>
                </div>
              </div>

              <div class="vcAmtsCardGrid" id="vcAmtsCardGrid">
                <div class="vcAmtsEmpty">
                  <strong>Loading page cards</strong>
                  Loading mapped pages from the mapper and SEO files.
                </div>
              </div>
            </section>

            <div class="vcAmtsModal" id="vcAmtsViewModal" aria-hidden="true">
              <div class="vcAmtsModalDialog">
                <div class="vcAmtsModalHead">
                  <div>
                    <p class="vcAmtsModalEyebrow">View Meta</p>
                    <h3 class="vcAmtsModalTitle" id="vcAmtsViewTitle">Page Meta</h3>
                  </div>
                  <button type="button" class="vcAmtsCloseBtn" data-modal-close="view" aria-label="Close view modal">&times;</button>
                </div>

                <div class="vcAmtsModalBody">
                  <div class="vcAmtsViewGrid" id="vcAmtsViewGrid"></div>
                  <div class="vcAmtsMiniCard">
                    <h4 class="vcAmtsMiniTitle">Current SEO Markup</h4>
                    <pre class="vcAmtsModalCode" id="vcAmtsViewCode"></pre>
                  </div>
                </div>

                <div class="vcAmtsModalFoot">
                  <a href="/" target="_blank" rel="noopener" class="vcAmtsBtn btn btn-info" id="vcAmtsViewLiveBtn" aria-disabled="true">
                    <i class="typcn typcn-world-outline"></i>
                    Open Live Page
                  </a>
                  <div class="vcAmtsTools">
                    <button type="button" class="vcAmtsBtn btn btn-warning" id="vcAmtsViewToEditBtn">
                      <i class="mdi mdi-pencil-outline"></i>
                      Edit Meta
                    </button>
                    <button type="button" class="vcAmtsBtn btn btn-primary" id="vcAmtsViewToCodeBtn">
                      <i class="mdi mdi-code-tags"></i>
                      Edit Code
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <div class="vcAmtsModal" id="vcAmtsEditModal" aria-hidden="true">
              <div class="vcAmtsModalDialog is-wide">
                <div class="vcAmtsModalHead">
                  <div class="vcAmtsMiniCard">
                    <p class="vcAmtsModalEyebrow">Edit Meta</p>
                    <h3 class="vcAmtsModalTitle" id="vcAmtsEditTitle">Edit SEO Meta</h3>
                  </div>
                  <button type="button" class="vcAmtsCloseBtn" data-modal-close="edit" aria-label="Close edit modal">&times;</button>
                </div>

                <div class="vcAmtsModalBody">
                  <div class="vcAmtsNotice vcAmtsModalNotice" id="vcAmtsEditNotice"></div>
                  <div class="vcAmtsModalLayout">
                    <form class="vcAmtsForm" id="vcAmtsForm" novalidate>
                      <div class="vcAmtsFieldGrid">
                        <div class="vcAmtsFieldGroup is-span-2">
                          <label class="vcAmtsLabel" for="meta_title">Meta Title</label>
                          <input type="text" class="vcAmtsField" id="meta_title" name="title" maxlength="255" disabled>
                        </div>

                        <div class="vcAmtsFieldGroup is-span-2">
                          <label class="vcAmtsLabel" for="meta_description">Meta Description</label>
                          <textarea class="vcAmtsField" id="meta_description" name="description" rows="4" maxlength="170" disabled></textarea>
                        </div>

                        <div class="vcAmtsFieldGroup is-span-2">
                          <label class="vcAmtsLabel" for="meta_keywords">Keywords</label>
                          <textarea class="vcAmtsField" id="meta_keywords" name="keywords" rows="3" disabled></textarea>
                        </div>

                        <div class="vcAmtsFieldGroup is-span-2">
                          <label class="vcAmtsLabel" for="meta_canonical">Canonical URL</label>
                          <input type="url" class="vcAmtsField" id="meta_canonical" name="canonical" maxlength="2048" disabled>
                        </div>
                      </div>

                      <div class="vcAmtsFieldGrid">
                        <div class="vcAmtsFieldGroup is-span-2">
                          <label class="vcAmtsLabel" for="og_title">OG Title</label>
                          <input type="text" class="vcAmtsField" id="og_title" name="og_title" maxlength="255" disabled>
                        </div>

                        <div class="vcAmtsFieldGroup is-span-2">
                          <label class="vcAmtsLabel" for="og_description">OG Description</label>
                          <textarea class="vcAmtsField" id="og_description" name="og_description" rows="3" maxlength="170" disabled></textarea>
                        </div>

                        <div class="vcAmtsFieldGroup">
                          <label class="vcAmtsLabel" for="og_url">OG URL</label>
                          <input type="url" class="vcAmtsField" id="og_url" name="og_url" maxlength="2048" disabled>
                        </div>
                        <div class="vcAmtsFieldGroup">
                          <label class="vcAmtsLabel" for="og_image">OG Image</label>
                          <input type="url" class="vcAmtsField" id="og_image" name="og_image" maxlength="2048" disabled>
                        </div>
                      </div>

                      <div class="vcAmtsFieldGrid">
                        <div class="vcAmtsFieldGroup">
                          <label class="vcAmtsLabel" for="twitter_card">Twitter Card</label>
                          <input type="text" class="vcAmtsField" id="twitter_card" name="twitter_card" maxlength="120" list="vcAmtsTwitterCards" disabled>
                          <datalist id="vcAmtsTwitterCards">
                            <option value="summary_large_image"></option>
                            <option value="summary"></option>
                          </datalist>
                        </div>
                        <div class="vcAmtsFieldGroup">
                          <label class="vcAmtsLabel" for="twitter_image">Twitter Image</label>
                          <input type="url" class="vcAmtsField" id="twitter_image" name="twitter_image" maxlength="2048" disabled>
                        </div>

                        <div class="vcAmtsFieldGroup is-span-2">
                          <label class="vcAmtsLabel" for="twitter_title">Twitter Title</label>
                          <input type="text" class="vcAmtsField" id="twitter_title" name="twitter_title" maxlength="255" disabled>
                        </div>

                        <div class="vcAmtsFieldGroup is-span-2">
                          <label class="vcAmtsLabel" for="twitter_description">Twitter Description</label>
                          <textarea class="vcAmtsField" id="twitter_description" name="twitter_description" rows="3" maxlength="170" disabled></textarea>
                        </div>
                      </div>

                      <div class="vcAmtsFieldGroup">
                        <label class="vcAmtsLabel" for="extra_markup">Additional Custom Meta</label>
                        <textarea class="vcAmtsField" id="extra_markup" name="extra_markup" rows="7" disabled></textarea>
                        <p class="vcAmtsHint">Use this area for any custom tags you want to keep. PHP tags are not allowed.</p>
                      </div>
                    </form>

                    <aside class="vcAmtsAside">
                      <div class="vcAmtsMiniCard">
                        <h4 class="vcAmtsMiniTitle">Live Checks</h4>
                        <div id="vcAmtsWarnings">
                          <p class="vcAmtsMiniText">Quick quality checks will appear here after a page is loaded.</p>
                        </div>
                      </div>

                      <div class="vcAmtsMiniCard">
                        <h4 class="vcAmtsMiniTitle">SEO Writing Tips</h4>
                        <p class="vcAmtsMiniText">Recommendations update live as you edit the fields.</p>
                        <div class="vcAmtsTips" id="vcAmtsTips">
                          <div class="vcAmtsTipRow">
                            <div class="vcAmtsTipTop">
                              <span class="vcAmtsTipLabel">Meta title</span>
                              <span class="vcAmtsTipStatus is-warn">Waiting</span>
                            </div>
                            <p class="vcAmtsTipMeta">Load a page to see the current count and recommended range.</p>
                          </div>
                        </div>
                      </div>
                    </aside>
                  </div>
                </div>

                <div class="vcAmtsModalFoot">
                  <button type="button" class="vcAmtsBtn btn btn-danger" id="vcAmtsEditResetBtn" disabled>
                    <i class="typcn typcn-arrow-back-outline"></i>
                    Reset
                  </button>
                  <button type="button" class="vcAmtsBtn btn btn-success" id="vcAmtsEditSaveBtn" disabled>
                    <i class="typcn typcn-tick-outline"></i>
                    Save Update
                  </button>
                </div>
              </div>
            </div>

            <div class="vcAmtsModal" id="vcAmtsCodeModal" aria-hidden="true">
              <div class="vcAmtsModalDialog is-wide">
                <div class="vcAmtsModalHead">
                  <div>
                    <p class="vcAmtsModalEyebrow">Code Editor</p>
                    <h3 class="vcAmtsModalTitle" id="vcAmtsCodeTitle">SEO Code</h3>
                  </div>
                  <button type="button" class="vcAmtsCloseBtn" data-modal-close="code" aria-label="Close code modal">&times;</button>
                </div>

                <div class="vcAmtsModalBody">
                  <p class="vcAmtsCodeHelp">Edit the raw SEO include directly. Keep the required tags in place and do not add PHP tags before saving.</p>
                  <textarea class="vcAmtsCodeInput" id="vcAmtsCodeEditor" spellcheck="false"></textarea>
                </div>

                <div class="vcAmtsModalFoot">
                  <button type="button" class="vcAmtsBtn btn btn-danger" id="vcAmtsCodeResetBtn" disabled>
                    <i class="typcn typcn-arrow-back-outline"></i>
                    Reset
                  </button>
                  <button type="button" class="vcAmtsBtn btn btn-success" id="vcAmtsCodeSaveBtn" disabled>
                    <i class="typcn typcn-tick-outline"></i>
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
      const fieldNames = [
        'title',
        'description',
        'keywords',
        'canonical',
        'og_title',
        'og_description',
        'og_url',
        'og_image',
        'twitter_card',
        'twitter_title',
        'twitter_description',
        'twitter_image',
        'extra_markup'
      ];

      const notice = document.getElementById('vcAmtsNotice');
      const cardGrid = document.getElementById('vcAmtsCardGrid');
      const searchInput = document.getElementById('vcAmtsSearch');
      const resultCount = document.getElementById('vcAmtsResultCount');
      const form = document.getElementById('vcAmtsForm');
      const warnings = document.getElementById('vcAmtsWarnings');
      const tipsPanel = document.getElementById('vcAmtsTips');
      const editNotice = document.getElementById('vcAmtsEditNotice');
      const editSaveButton = document.getElementById('vcAmtsEditSaveBtn');
      const editResetButton = document.getElementById('vcAmtsEditResetBtn');
      const codeSaveButton = document.getElementById('vcAmtsCodeSaveBtn');
      const codeResetButton = document.getElementById('vcAmtsCodeResetBtn');
      const codeEditor = document.getElementById('vcAmtsCodeEditor');
      const viewModal = document.getElementById('vcAmtsViewModal');
      const editModal = document.getElementById('vcAmtsEditModal');
      const codeModal = document.getElementById('vcAmtsCodeModal');
      const modals = {
        view: viewModal,
        edit: editModal,
        code: codeModal
      };
      const viewTitle = document.getElementById('vcAmtsViewTitle');
      const viewGrid = document.getElementById('vcAmtsViewGrid');
      const viewCode = document.getElementById('vcAmtsViewCode');
      const viewLiveButton = document.getElementById('vcAmtsViewLiveBtn');
      const viewToEditButton = document.getElementById('vcAmtsViewToEditBtn');
      const viewToCodeButton = document.getElementById('vcAmtsViewToCodeBtn');
      const editTitle = document.getElementById('vcAmtsEditTitle');
      const codeTitle = document.getElementById('vcAmtsCodeTitle');

      const state = {
        pages: [],
        activeId: 0,
        activePage: null,
        meta: emptyMeta(),
        rawCode: '',
        metaSnapshot: '',
        rawCodeSnapshot: '',
        editDirty: false,
        codeDirty: false,
        search: '',
        loadingList: false,
        loadingPage: false,
        savingForm: false,
        savingCode: false,
        openModal: ''
      };

      function emptyMeta() {
        return {
          title: '',
          description: '',
          keywords: '',
          canonical: '',
          og_title: '',
          og_description: '',
          og_url: '',
          og_image: '',
          twitter_card: '',
          twitter_title: '',
          twitter_description: '',
          twitter_image: '',
          extra_markup: ''
        };
      }

      function normalizeRawCode(value) {
        return String(value || '').replace(/\r\n?/g, '\n');
      }

      function setNotice(message, tone) {
        notice.textContent = String(message || '').trim();
        notice.className = 'vcAmtsNotice';

        if (!notice.textContent) {
          return;
        }

        notice.classList.add('is-visible');
        notice.classList.add(tone || 'is-info');
      }

      function clearNotice() {
        notice.className = 'vcAmtsNotice';
        notice.textContent = '';
      }

      function setInlineNotice(element, message, tone) {
        if (!element) {
          return;
        }

        element.textContent = String(message || '').trim();
        element.className = 'vcAmtsNotice vcAmtsModalNotice';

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

        element.className = 'vcAmtsNotice vcAmtsModalNotice';
        element.textContent = '';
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

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function hasUnsavedChanges() {
        return state.editDirty || state.codeDirty;
      }

      function updateBodyLock() {
        const isAnyOpen = Object.keys(modals).some(function (name) {
          return modals[name].classList.contains('is-open');
        });

        document.body.classList.toggle('vcAmtsModalLock', isAnyOpen);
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
        fieldNames.forEach(function (fieldName) {
          const element = form.elements.namedItem(fieldName);
          if (element) {
            element.disabled = !enabled;
          }
        });

        editSaveButton.disabled = !enabled || !state.editDirty || state.savingForm || state.loadingPage;
        editResetButton.disabled = !enabled || !state.editDirty || state.loadingPage;
      }

      function setCodeEnabled(enabled) {
        codeEditor.disabled = !enabled;
        codeSaveButton.disabled = !enabled || !state.codeDirty || state.savingCode || state.loadingPage;
        codeResetButton.disabled = !enabled || !state.codeDirty || state.loadingPage;
      }

      function collectFormMeta() {
        const data = {};
        fieldNames.forEach(function (fieldName) {
          const element = form.elements.namedItem(fieldName);
          data[fieldName] = element ? String(element.value || '') : '';
        });

        return data;
      }

      function buildPreviewMarkup(meta) {
        const clean = Object.assign(emptyMeta(), meta || {});
        const lines = [];

        lines.push('<title>' + encodeHtml(clean.title) + '</title>');
        lines.push('');
        lines.push('<meta name="description" content="' + encodeHtml(clean.description) + '">');
        lines.push('');
        lines.push('<meta name="keywords" content="' + encodeHtml(clean.keywords) + '">');
        lines.push('');
        lines.push('<link rel="canonical" href="' + encodeHtml(clean.canonical) + '">');
        lines.push('');
        lines.push('<meta property="og:title" content="' + encodeHtml(clean.og_title) + '">');
        lines.push('<meta property="og:description" content="' + encodeHtml(clean.og_description) + '">');
        lines.push('<meta property="og:url" content="' + encodeHtml(clean.og_url) + '">');
        lines.push('<meta property="og:image" content="' + encodeHtml(clean.og_image) + '">');
        lines.push('');

        if (String(clean.twitter_card || '').trim() !== '') {
          lines.push('<meta name="twitter:card" content="' + encodeHtml(clean.twitter_card) + '">');
        }

        lines.push('<meta name="twitter:title" content="' + encodeHtml(clean.twitter_title) + '">');
        lines.push('<meta name="twitter:description" content="' + encodeHtml(clean.twitter_description) + '">');
        lines.push('<meta name="twitter:image" content="' + encodeHtml(clean.twitter_image) + '">');

        const extra = String(clean.extra_markup || '').trim();
        if (extra !== '') {
          lines.push('');
          lines.push(extra);
        }

        return lines.join('\n');
      }

      function encodeHtml(value) {
        return String(value == null ? '' : value)
          .trim()
          .replace(/&/g, '&amp;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;');
      }

      const DESCRIPTION_MAX_LENGTH = 170;
      const DESCRIPTION_FIELDS = {
        description: 'Meta description',
        og_description: 'OG description',
        twitter_description: 'Twitter description'
      };

      function countCharacters(value) {
        return String(value || '').trim().length;
      }

      function findOverLimitDescription(meta) {
        const fieldName = Object.keys(DESCRIPTION_FIELDS).find(function (name) {
          return countCharacters(meta[name]) > DESCRIPTION_MAX_LENGTH;
        });

        if (!fieldName) {
          return null;
        }

        return DESCRIPTION_FIELDS[fieldName] + ' can be up to ' + DESCRIPTION_MAX_LENGTH + ' characters (currently ' + countCharacters(meta[fieldName]) + ').';
      }

      function countKeywordPhrases(value) {
        return String(value || '')
          .split(',')
          .map(function (item) {
            return item.trim();
          })
          .filter(Boolean)
          .length;
      }

      function isAbsoluteUrl(value) {
        return /^https?:\/\/\S+$/i.test(String(value || '').trim());
      }

      function hasPlaceholderDomain(value) {
        return /(yourdomain\.com|example\.com|localhost)/i.test(String(value || ''));
      }

      function rangeStatus(count, min, max, labels) {
        const text = Object.assign({
          missing: 'Missing',
          low: 'Too short',
          high: 'Too long',
          good: 'On target'
        }, labels || {});

        if (count === 0) {
          return {
            tone: 'is-danger',
            label: text.missing
          };
        }

        if (count < min) {
          return {
            tone: 'is-warn',
            label: text.low
          };
        }

        if (count > max) {
          return {
            tone: 'is-warn',
            label: text.high
          };
        }

        return {
          tone: 'is-good',
          label: text.good
        };
      }

      function urlStatus(value) {
        const clean = String(value || '').trim();
        if (!clean) {
          return {
            tone: 'is-danger',
            label: 'Missing'
          };
        }

        if (!isAbsoluteUrl(clean)) {
          return {
            tone: 'is-warn',
            label: 'Use full URL'
          };
        }

        if (hasPlaceholderDomain(clean)) {
          return {
            tone: 'is-warn',
            label: 'Placeholder'
          };
        }

        return {
          tone: 'is-good',
          label: 'Valid'
        };
      }

      function buildTipRow(label, detail, status) {
        return '' +
          '<div class="vcAmtsTipRow">' +
            '<div class="vcAmtsTipTop">' +
              '<span class="vcAmtsTipLabel">' + escapeHtml(label) + '</span>' +
              '<span class="vcAmtsTipStatus ' + escapeHtml(status.tone) + '">' + escapeHtml(status.label) + '</span>' +
            '</div>' +
            '<p class="vcAmtsTipMeta">' + escapeHtml(detail) + '</p>' +
          '</div>';
      }

      function renderTips(meta) {
        if (!meta) {
          return '' +
            '<div class="vcAmtsTipRow">' +
              '<div class="vcAmtsTipTop">' +
                '<span class="vcAmtsTipLabel">SEO guidance</span>' +
                '<span class="vcAmtsTipStatus is-warn">Waiting</span>' +
              '</div>' +
              '<p class="vcAmtsTipMeta">Load a page to see live counts, recommended ranges, and field quality checks.</p>' +
            '</div>';
        }

        const titleCount = countCharacters(meta.title);
        const descriptionCount = countCharacters(meta.description);
        const keywordCount = countKeywordPhrases(meta.keywords);
        const ogTitleCount = countCharacters(meta.og_title);
        const ogDescriptionCount = countCharacters(meta.og_description);
        const twitterTitleCount = countCharacters(meta.twitter_title);
        const twitterDescriptionCount = countCharacters(meta.twitter_description);
        const customLineCount = String(meta.extra_markup || '')
          .split('\n')
          .map(function (line) {
            return line.trim();
          })
          .filter(Boolean)
          .length;
        const twitterCardValue = String(meta.twitter_card || '').trim();
        let twitterCardStatus = {
          tone: 'is-good',
          label: 'Preferred'
        };
        let twitterCardDetail = 'Current value: summary_large_image. This is the preferred card type for richer social previews.';

        if (!twitterCardValue) {
          twitterCardStatus = {
            tone: 'is-danger',
            label: 'Missing'
          };
          twitterCardDetail = 'Set this to summary_large_image for stronger social sharing previews.';
        } else if (twitterCardValue !== 'summary_large_image') {
          twitterCardStatus = {
            tone: 'is-warn',
            label: 'Review'
          };
          twitterCardDetail = 'Current value: ' + twitterCardValue + '. summary_large_image is usually the best default for share previews.';
        }

        return [
          buildTipRow('Meta title', titleCount + ' characters. Recommended range: 50-60 characters for most search result displays.', rangeStatus(titleCount, 50, 60)),
          buildTipRow('Meta description', descriptionCount + ' / 170 characters. Recommended range: 140-170 characters for clearer search snippets (maximum 170).', rangeStatus(descriptionCount, 140, 170)),
          buildTipRow('Keywords', keywordCount + ' phrases. Keep 6-12 focused, comma-separated phrases and avoid keyword stuffing.', rangeStatus(keywordCount, 6, 12, {
            low: 'Too few',
            high: 'Too many'
          })),
          buildTipRow('Canonical URL', 'Current value: ' + (meta.canonical ? meta.canonical : 'not set') + '. Use one absolute URL that matches the preferred live page.', urlStatus(meta.canonical)),
          buildTipRow('OG title', ogTitleCount + ' characters. Aim for 50-60 characters so social shares stay readable.', rangeStatus(ogTitleCount, 50, 60)),
          buildTipRow('OG description', ogDescriptionCount + ' / 170 characters. Aim for roughly 90-170 characters for social preview clarity (maximum 170).', rangeStatus(ogDescriptionCount, 90, 170)),
          buildTipRow('OG URL', 'Current value: ' + (meta.og_url ? meta.og_url : 'not set') + '. Use the final page URL that should appear in social previews.', urlStatus(meta.og_url)),
          buildTipRow('OG image URL', 'Current value: ' + (meta.og_image ? meta.og_image : 'not set') + '. Use a full URL to the main share image.', urlStatus(meta.og_image)),
          buildTipRow('Twitter card', twitterCardDetail, twitterCardStatus),
          buildTipRow('Twitter title', twitterTitleCount + ' characters. Aim for 50-60 characters to avoid truncation on shared posts.', rangeStatus(twitterTitleCount, 50, 60)),
          buildTipRow('Twitter description', twitterDescriptionCount + ' / 170 characters. Aim for roughly 90-170 characters for compact social summaries (maximum 170).', rangeStatus(twitterDescriptionCount, 90, 170)),
          buildTipRow('Twitter image URL', 'Current value: ' + (meta.twitter_image ? meta.twitter_image : 'not set') + '. Use a full URL to the image used on shared posts.', urlStatus(meta.twitter_image)),
          buildTipRow('Additional custom meta', customLineCount + ' custom lines detected. Keep only the tags that are truly needed for this page.', {
            tone: customLineCount > 0 ? 'is-good' : 'is-warn',
            label: customLineCount > 0 ? 'Included' : 'Optional'
          })
        ].join('');
      }

      function updateTips(meta) {
        tipsPanel.innerHTML = renderTips(meta);
      }

      function renderWarnings(meta, page) {
        const items = [];
        const labelMap = {
          canonical: 'Canonical URL',
          og_url: 'OG URL',
          og_image: 'OG image',
          twitter_image: 'Twitter image'
        };

        if (!page) {
          return '<p class="vcAmtsMiniText">Quick quality checks will appear here after a page is loaded.</p>';
        }

        if (!page.file_exists) {
          items.push('<span class="vcAmtsBadge is-danger">SEO file missing</span>');
        }

        if (page.shared_count > 1) {
          items.push('<span class="vcAmtsBadge is-warning">Shared by ' + escapeHtml(page.shared_count) + ' pages</span>');
        }

        ['canonical', 'og_url', 'og_image', 'twitter_image'].forEach(function (fieldName) {
          const value = String(meta[fieldName] || '');
          if (hasPlaceholderDomain(value)) {
            items.push('<span class="vcAmtsBadge is-warning">' + escapeHtml(labelMap[fieldName] || fieldName) + ' uses a placeholder domain</span>');
          }
        });

        if (!String(meta.title || '').trim()) {
          items.push('<span class="vcAmtsBadge is-danger">Meta title is empty</span>');
        } else if (countCharacters(meta.title) < 50) {
          items.push('<span class="vcAmtsBadge is-warning">Meta title is shorter than the recommended range</span>');
        } else if (countCharacters(meta.title) > 60) {
          items.push('<span class="vcAmtsBadge is-warning">Meta title is longer than the recommended range</span>');
        }

        if (!String(meta.description || '').trim()) {
          items.push('<span class="vcAmtsBadge is-danger">Meta description is empty</span>');
        } else if (countCharacters(meta.description) < 140) {
          items.push('<span class="vcAmtsBadge is-warning">Meta description is shorter than the recommended range</span>');
        }

        Object.keys(DESCRIPTION_FIELDS).forEach(function (fieldName) {
          if (countCharacters(meta[fieldName]) > DESCRIPTION_MAX_LENGTH) {
            items.push('<span class="vcAmtsBadge is-danger">' + escapeHtml(DESCRIPTION_FIELDS[fieldName]) + ' is over the ' + DESCRIPTION_MAX_LENGTH + ' character limit</span>');
          }
        });

        if (String(meta.canonical || '').trim() && !isAbsoluteUrl(meta.canonical)) {
          items.push('<span class="vcAmtsBadge is-warning">Canonical URL should be a full absolute URL</span>');
        }

        if (items.length < 1) {
          return '<p class="vcAmtsMiniText">No obvious issues detected in the current meta fields.</p>';
        }

        return '<div class="vcAmtsBadgeRow">' + items.join('') + '</div>';
      }

      function updateWarnings(meta, page) {
        warnings.innerHTML = renderWarnings(meta, page);
      }

      function updateLiveLink(linkElement, page) {
        if (page && page.page_url) {
          linkElement.href = page.page_url;
          linkElement.removeAttribute('aria-disabled');
        } else {
          linkElement.href = '/';
          linkElement.setAttribute('aria-disabled', 'true');
        }
      }

      function fillForm(meta) {
        fieldNames.forEach(function (fieldName) {
          const element = form.elements.namedItem(fieldName);
          if (!element) {
            return;
          }

          element.value = String(meta[fieldName] || '');
        });
      }

      function fillCodeEditor(code) {
        codeEditor.value = String(code || '');
      }

      function getFilteredPages() {
        const query = state.search.trim().toLowerCase();

        if (query === '') {
          return state.pages.slice();
        }

        return state.pages.filter(function (page) {
          return [
            page.page_name,
            page.seo,
            page.page_file,
            page.page_url,
            page.title
          ].join(' ').toLowerCase().indexOf(query) !== -1;
        });
      }

      function renderCards() {
        const filtered = getFilteredPages();
        resultCount.textContent = filtered.length + ' page' + (filtered.length === 1 ? '' : 's');

        if (filtered.length < 1) {
          cardGrid.innerHTML = '<div class="vcAmtsEmpty"><strong>No mapped pages found</strong>Clear the search or add page mappings in the Mapper first.</div>';
          return;
        }

        cardGrid.innerHTML = filtered.map(function (page) {
          const isActive = page.id === state.activeId;

          return '' +
            '<article class="vcAmtsCard' + (isActive ? ' is-active' : '') + '" data-id="' + escapeHtml(page.id) + '">' +
              '<div class="vcAmtsCardTop">' +
                '<h3 class="vcAmtsCardTitle">' + escapeHtml(page.page_name) + '</h3>' +
              '</div>' +
              '<div class="vcAmtsCardActions">' +
                '<button type="button" class="vcAmtsIconBtn btn btn-info btn-rounded btn-icon' + (isActive && state.openModal === 'view' ? ' is-active' : '') + '" data-action="view" data-id="' + escapeHtml(page.id) + '" title="View">' +
                  '<i class="mdi mdi-eye-outline"></i>' +
                '</button>' +
                '<button type="button" class="vcAmtsIconBtn btn btn-warning btn-rounded btn-icon' + (isActive && state.openModal === 'edit' ? ' is-active' : '') + '" data-action="edit" data-id="' + escapeHtml(page.id) + '" title="Edit">' +
                  '<i class="mdi mdi-pencil-outline"></i>' +
                '</button>' +
                '<button type="button" class="vcAmtsIconBtn btn btn-primary btn-rounded btn-icon' + (isActive && state.openModal === 'code' ? ' is-active' : '') + '" data-action="code" data-id="' + escapeHtml(page.id) + '" title="Code">' +
                  '<i class="mdi mdi-code-tags"></i>' +
                '</button>' +
              '</div>' +
            '</article>';
        }).join('');
      }

      function refreshPageInList(page) {
        state.pages = state.pages.map(function (entry) {
          if (entry.id !== page.id) {
            return entry;
          }

          return Object.assign({}, entry, page);
        });
      }

      function resetLoadedState() {
        state.activeId = 0;
        state.activePage = null;
        state.meta = emptyMeta();
        state.rawCode = '';
        state.metaSnapshot = JSON.stringify(emptyMeta());
        state.rawCodeSnapshot = '';
        state.editDirty = false;
        state.codeDirty = false;
      }

      function confirmDiscardIfDirty() {
        if (!hasUnsavedChanges()) {
          return true;
        }

        return window.confirm('You have unsaved changes. Discard them and continue?');
      }

      function syncLoadedData(page, meta, rawCode) {
        state.activeId = Number(page && page.id ? page.id : 0);
        state.activePage = page || null;
        state.meta = Object.assign(emptyMeta(), meta || {});
        state.rawCode = normalizeRawCode(rawCode || buildPreviewMarkup(state.meta));
        state.metaSnapshot = JSON.stringify(state.meta);
        state.rawCodeSnapshot = state.rawCode;
        state.editDirty = false;
        state.codeDirty = false;

        fillForm(state.meta);
        fillCodeEditor(state.rawCode);
        populateViewModal();
        populateEditModal();
        populateCodeModal();
        setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
        setCodeEnabled(Boolean(state.activePage && state.activePage.file_exists));
      }

      function populateViewModal() {
        if (!state.activePage) {
          viewTitle.textContent = 'Page Meta';
          viewGrid.innerHTML = '';
          viewCode.textContent = '';
          updateLiveLink(viewLiveButton, null);
          return;
        }

        viewTitle.textContent = state.activePage.page_name;
        viewGrid.innerHTML = buildViewGrid(state.activePage, state.meta);
        viewCode.textContent = state.rawCode || buildPreviewMarkup(state.meta);
        updateLiveLink(viewLiveButton, state.activePage);
      }

      function populateEditModal() {
        if (!state.activePage) {
          editTitle.textContent = 'Edit SEO Meta';
          updateWarnings(state.meta, null);
          updateTips(null);
          setEditEnabled(false);
          return;
        }

        editTitle.textContent = state.activePage.page_name;
        updateWarnings(collectFormMeta(), state.activePage);
        updateTips(collectFormMeta());
        setEditEnabled(Boolean(state.activePage.file_exists));
      }

      function populateCodeModal() {
        if (!state.activePage) {
          codeTitle.textContent = 'SEO Code';
          fillCodeEditor('');
          setCodeEnabled(false);
          return;
        }

        codeTitle.textContent = state.activePage.page_name;
        fillCodeEditor(state.rawCode);
        setCodeEnabled(Boolean(state.activePage.file_exists));
      }

      function buildViewGrid(page, meta) {
        const items = [
          viewItem('Meta Title', meta.title, true),
          viewItem('Meta Description', meta.description, true),
          viewItem('Keywords', meta.keywords, true),
          viewItem('Canonical URL', meta.canonical, true),
          viewItem('OG Title', meta.og_title, true),
          viewItem('OG Description', meta.og_description, true),
          viewItem('OG URL', meta.og_url),
          viewItem('OG Image', meta.og_image),
          viewItem('Twitter Card', meta.twitter_card),
          viewItem('Twitter Image', meta.twitter_image),
          viewItem('Twitter Title', meta.twitter_title, true),
          viewItem('Twitter Description', meta.twitter_description, true),
          viewItem('Additional Custom Meta', meta.extra_markup || 'No extra custom meta', true)
        ];

        return items.join('');
      }

      function viewItem(label, value, wide) {
        return '' +
          '<div class="vcAmtsViewItem' + (wide ? ' is-span-2' : '') + '">' +
            '<span class="vcAmtsViewLabel">' + escapeHtml(label) + '</span>' +
            '<div class="vcAmtsViewValue">' + escapeHtml(value || '-') + '</div>' +
          '</div>';
      }

      function markEditDirty() {
        state.editDirty = JSON.stringify(collectFormMeta()) !== state.metaSnapshot;
        setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
      }

      function markCodeDirty() {
        state.codeDirty = normalizeRawCode(codeEditor.value) !== state.rawCodeSnapshot;
        setCodeEnabled(Boolean(state.activePage && state.activePage.file_exists));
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

        const response = await fetch(url.toString(), fetchOptions);
        const data = await response.json();

        if (!response.ok || !data.ok) {
          throw new Error(data && data.message ? data.message : 'Request failed.');
        }

        return data;
      }

      async function loadList(preserveSelection) {
        state.loadingList = true;
        clearNotice();

        try {
          const response = await request('list');
          state.pages = Array.isArray(response.data.pages) ? response.data.pages : [];
          renderCards();

          const nextId = preserveSelection && state.activeId
            ? state.activeId
            : Number(response.data.selected_id || 0);

          const hasCurrent = nextId && state.pages.some(function (page) {
            return Number(page.id) === Number(nextId);
          });

          if (hasCurrent) {
            await loadPage(nextId, true);
          } else {
            resetLoadedState();
            fillForm(state.meta);
            fillCodeEditor('');
            populateViewModal();
            populateEditModal();
            populateCodeModal();
            renderCards();
          }
        } catch (error) {
          setNotice(error.message || 'Could not load page cards.', 'is-danger');
          cardGrid.innerHTML = '<div class="vcAmtsEmpty"><strong>Could not load mapper data</strong>' + escapeHtml(error.message || 'Unknown error') + '</div>';
        } finally {
          state.loadingList = false;
        }
      }

      async function loadPage(pageId, silent, force) {
        const numericId = Number(pageId || 0);
        if (!numericId) {
          return false;
        }

        if (!force && state.activePage && state.activeId === numericId) {
          return true;
        }

        if (!silent) {
          clearNotice();
        }

        state.loadingPage = true;
        setEditEnabled(false);
        setCodeEnabled(false);

        try {
          const response = await request('load', {
            query: {
              id: numericId
            }
          });

          syncLoadedData(
            response.data.page || null,
            response.data.meta || {},
            response.data.raw_code || ''
          );
          renderCards();

          if (!silent && state.activePage && state.activePage.file_exists === false) {
            setNotice('The mapped SEO file could not be found. Check the Mapper entry or the file path.', 'is-warning');
          }
          return true;
        } catch (error) {
          setNotice(error.message || 'Could not load page meta.', 'is-danger');
          return false;
        } finally {
          state.loadingPage = false;
          setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
          setCodeEnabled(Boolean(state.activePage && state.activePage.file_exists));
        }
      }

      async function saveCurrentPage() {
        if (!state.activePage || !state.activeId) {
          return;
        }

        state.savingForm = true;
        editSaveButton.disabled = true;
        clearNotice();
        clearInlineNotice(editNotice);

        try {
          const payload = collectFormMeta();
          const overLimitMessage = findOverLimitDescription(payload);
          if (overLimitMessage) {
            throw new Error(overLimitMessage);
          }

          const response = await request('save', {
            method: 'POST',
            body: Object.assign({
              id: state.activeId
            }, payload)
          });

          syncLoadedData(
            response.data.page || state.activePage,
            response.data.meta || payload,
            response.data.raw_code || buildPreviewMarkup(payload)
          );
          refreshPageInList(state.activePage);
          renderCards();
          setInlineNotice(editNotice, response.message || 'SEO file updated successfully.', 'is-success');
        } catch (error) {
          setInlineNotice(editNotice, error.message || 'Could not save SEO file.', 'is-danger');
        } finally {
          state.savingForm = false;
          setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
        }
      }

      async function saveCurrentCode() {
        if (!state.activePage || !state.activeId) {
          return;
        }

        state.savingCode = true;
        codeSaveButton.disabled = true;
        clearNotice();

        try {
          const response = await request('save_code', {
            method: 'POST',
            body: {
              id: state.activeId,
              raw_code: codeEditor.value
            }
          });

          syncLoadedData(
            response.data.page || state.activePage,
            response.data.meta || state.meta,
            response.data.raw_code || codeEditor.value
          );
          refreshPageInList(state.activePage);
          renderCards();
          setNotice(response.message || 'SEO code updated successfully.', 'is-success');
        } catch (error) {
          setNotice(error.message || 'Could not save SEO code.', 'is-danger');
        } finally {
          state.savingCode = false;
          setCodeEnabled(Boolean(state.activePage && state.activePage.file_exists));
        }
      }

      async function openPageModal(pageId, modalName) {
        if (!confirmDiscardIfDirty()) {
          return;
        }

        clearInlineNotice(editNotice);
        const isLoaded = await loadPage(pageId, false, true);
        if (isLoaded) {
          openModal(modalName);
        }
      }

      function attemptCloseModal(name) {
        if (name === 'edit' && state.editDirty && !window.confirm('Discard unsaved form changes?')) {
          return;
        }

        if (name === 'code' && state.codeDirty && !window.confirm('Discard unsaved code changes?')) {
          return;
        }

        if (name === 'edit') {
          fillForm(state.meta);
          state.editDirty = false;
          clearInlineNotice(editNotice);
          setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
        }

        if (name === 'code') {
          fillCodeEditor(state.rawCode);
          state.codeDirty = false;
          setCodeEnabled(Boolean(state.activePage && state.activePage.file_exists));
        }

        closeModal(name);
      }

      form.addEventListener('input', function () {
        const liveMeta = collectFormMeta();
        clearInlineNotice(editNotice);
        updateWarnings(liveMeta, state.activePage);
        updateTips(liveMeta);
        markEditDirty();
      });

      codeEditor.addEventListener('input', function () {
        markCodeDirty();
      });

      searchInput.addEventListener('input', function () {
        state.search = String(searchInput.value || '');
        renderCards();
      });

      cardGrid.addEventListener('click', function (event) {
        const button = event.target.closest('.vcAmtsIconBtn');
        if (!button) {
          return;
        }

        const pageId = Number(button.getAttribute('data-id') || 0);
        const action = String(button.getAttribute('data-action') || '');

        if (!pageId || action === '') {
          return;
        }

        openPageModal(pageId, action);
      });

      document.querySelectorAll('[data-modal-close]').forEach(function (button) {
        button.addEventListener('click', function () {
          attemptCloseModal(String(button.getAttribute('data-modal-close') || ''));
        });
      });

      [viewModal, editModal, codeModal].forEach(function (modal) {
        modal.addEventListener('click', function (event) {
          if (event.target === modal) {
            attemptCloseModal(modal.id === 'vcAmtsViewModal' ? 'view' : (modal.id === 'vcAmtsEditModal' ? 'edit' : 'code'));
          }
        });
      });

      editSaveButton.addEventListener('click', function () {
        if (!state.editDirty || state.savingForm || state.loadingPage) {
          return;
        }

        saveCurrentPage();
      });

      editResetButton.addEventListener('click', function () {
        fillForm(state.meta);
        clearInlineNotice(editNotice);
        updateWarnings(state.meta, state.activePage);
        updateTips(state.meta);
        state.editDirty = false;
        setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
      });

      codeSaveButton.addEventListener('click', function () {
        if (!state.codeDirty || state.savingCode || state.loadingPage) {
          return;
        }

        saveCurrentCode();
      });

      codeResetButton.addEventListener('click', function () {
        fillCodeEditor(state.rawCode);
        state.codeDirty = false;
        setCodeEnabled(Boolean(state.activePage && state.activePage.file_exists));
      });

      viewToEditButton.addEventListener('click', function () {
        if (!state.activePage) {
          return;
        }

        closeModal('view');
        clearInlineNotice(editNotice);
        openModal('edit');
      });

      viewToCodeButton.addEventListener('click', function () {
        if (!state.activePage) {
          return;
        }

        closeModal('view');
        openModal('code');
      });

      viewLiveButton.addEventListener('click', function (event) {
        if (viewLiveButton.getAttribute('aria-disabled') === 'true') {
          event.preventDefault();
        }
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
function vcAmtsRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcAmtsPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);

        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcAmtsTable(): string
{
    return vc_db_table('mp');
}

function vcAmtsEnsureTable(): void
{
    $table = vcAmtsTable();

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
            KEY `idx_{$table}_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function vcAmtsListPayload(string $projectRoot): array
{
    $pages = vcAmtsFetchPages($projectRoot);

    return array(
        'pages' => $pages,
        'stats' => vcAmtsStats($pages),
        'selected_id' => $pages[0]['id'] ?? 0,
    );
}

function vcAmtsLoadPayload(string $projectRoot, int $id): array
{
    $page = vcAmtsFetchPageById($projectRoot, $id);
    if ($page === null) {
        throw new RuntimeException('Mapped page could not be found.', 404);
    }

    $rawCode = $page['file_exists']
        ? vcAmtsReadSeoFile($page['absolute_path'])
        : '';
    $meta = $page['file_exists']
        ? vcAmtsParseSeoMarkup($rawCode)
        : vcAmtsEmptyMeta();

    return array(
        'page' => $page,
        'meta' => $meta,
        'raw_code' => $rawCode,
    );
}

function vcAmtsSavePayload(string $projectRoot, array $payload): array
{
    $id = (int) ($payload['id'] ?? 0);
    $page = vcAmtsFetchPageById($projectRoot, $id);

    if ($page === null) {
        throw new RuntimeException('Mapped page could not be found.', 404);
    }

    if (!$page['file_exists']) {
        throw new RuntimeException('Mapped SEO file could not be found on disk.', 404);
    }

    $meta = vcAmtsNormalizeMetaPayload($payload);
    $content = vcAmtsBuildSeoMarkup($meta);

    if (file_put_contents($page['absolute_path'], $content, LOCK_EX) === false) {
        throw new RuntimeException('SEO file could not be written. Check file permissions.', 500);
    }

    clearstatcache(true, $page['absolute_path']);

    $savedPage = vcAmtsFetchPageById($projectRoot, $id, true);
    if ($savedPage === null) {
        throw new RuntimeException('Saved page could not be reloaded.', 500);
    }

    return array(
        'page' => $savedPage,
        'meta' => vcAmtsParseSeoFile($savedPage['absolute_path']),
        'raw_code' => vcAmtsReadSeoFile($savedPage['absolute_path']),
    );
}

function vcAmtsSaveCodePayload(string $projectRoot, array $payload): array
{
    $id = (int) ($payload['id'] ?? 0);
    $page = vcAmtsFetchPageById($projectRoot, $id);

    if ($page === null) {
        throw new RuntimeException('Mapped page could not be found.', 404);
    }

    if (!$page['file_exists']) {
        throw new RuntimeException('Mapped SEO file could not be found on disk.', 404);
    }

    $rawCode = vcAmtsNormalizeRawCode((string) ($payload['raw_code'] ?? ''));
    if ($rawCode === '') {
        throw new RuntimeException('SEO code is required.', 422);
    }

    if (stripos($rawCode, '<?') !== false) {
        throw new RuntimeException('SEO code cannot contain PHP tags.', 422);
    }

    vcAmtsNormalizeMetaPayload(vcAmtsParseSeoMarkup($rawCode));

    if (file_put_contents($page['absolute_path'], $rawCode, LOCK_EX) === false) {
        throw new RuntimeException('SEO file could not be written. Check file permissions.', 500);
    }

    clearstatcache(true, $page['absolute_path']);

    $savedPage = vcAmtsFetchPageById($projectRoot, $id, true);
    if ($savedPage === null) {
        throw new RuntimeException('Saved page could not be reloaded.', 500);
    }

    return array(
        'page' => $savedPage,
        'meta' => vcAmtsParseSeoFile($savedPage['absolute_path']),
        'raw_code' => vcAmtsReadSeoFile($savedPage['absolute_path']),
    );
}

function vcAmtsFetchPages(string $projectRoot, bool $refresh = false): array
{
    static $cache = array();

    if (!$refresh && isset($cache[$projectRoot])) {
        return $cache[$projectRoot];
    }

    $table = vcAmtsTable();
    $statement = vc_db()->query(
        "SELECT `id`, `page_name`, `seo`, `schema`, `body`, `status`
         FROM `{$table}`
         WHERE TRIM(`seo`) <> ''
         ORDER BY FIELD(`status`, 'locked', 'unlocked'), `page_name` ASC, `id` ASC"
    );

    $rows = $statement->fetchAll();
    $routeMap = vcAmtsDiscoverPageRoutes($projectRoot);
    $sharedCounts = array();
    $metaCache = array();
    $pages = array();

    foreach ($rows as $row) {
        $seo = trim((string) ($row['seo'] ?? ''));
        if ($seo === '') {
            continue;
        }

        $sharedCounts[$seo] = ($sharedCounts[$seo] ?? 0) + 1;
    }

    foreach ($rows as $row) {
        $seo = vcAmtsSafeFileName((string) ($row['seo'] ?? ''));
        if ($seo === '') {
            continue;
        }

        $absolutePath = vcAmtsResolveSeoPath($projectRoot, $seo, false);
        $route = $routeMap[$seo] ?? array(
            'page_file' => '',
            'page_url' => '',
        );

        if (!array_key_exists($seo, $metaCache)) {
            $metaCache[$seo] = is_file($absolutePath) ? vcAmtsParseSeoFile($absolutePath) : null;
        }

        $meta = $metaCache[$seo];
        $fileExists = is_file($absolutePath);

        $pages[] = array(
            'id' => (int) ($row['id'] ?? 0),
            'page_name' => trim((string) ($row['page_name'] ?? '')),
            'seo' => $seo,
            'schema' => trim((string) ($row['schema'] ?? '')),
            'body' => trim((string) ($row['body'] ?? '')),
            'status' => vcAmtsNormalizeStatus((string) ($row['status'] ?? 'unlocked')),
            'file_exists' => $fileExists,
            'absolute_path' => $absolutePath,
            'updated_at' => $fileExists ? gmdate('c', (int) filemtime($absolutePath)) : '',
            'page_file' => $route['page_file'],
            'page_url' => $route['page_url'],
            'title' => is_array($meta) ? $meta['title'] : '',
            'description_excerpt' => is_array($meta) ? vcAmtsExcerpt($meta['description'], 160) : '',
            'has_placeholder_url' => is_array($meta) ? vcAmtsHasPlaceholderUrl($meta) : false,
            'shared_count' => (int) ($sharedCounts[$seo] ?? 1),
        );
    }

    $cache[$projectRoot] = $pages;

    return $cache[$projectRoot];
}

function vcAmtsFetchPageById(string $projectRoot, int $id, bool $refresh = false): ?array
{
    if ($id <= 0) {
        return null;
    }

    foreach (vcAmtsFetchPages($projectRoot, $refresh) as $page) {
        if ((int) ($page['id'] ?? 0) === $id) {
            return $page;
        }
    }

    return null;
}

function vcAmtsStats(array $pages): array
{
    $stats = array(
        'total' => 0,
        'locked' => 0,
        'missing_files' => 0,
        'placeholder_urls' => 0,
    );

    foreach ($pages as $page) {
        $stats['total']++;

        if (($page['status'] ?? '') === 'locked') {
            $stats['locked']++;
        }

        if (empty($page['file_exists'])) {
            $stats['missing_files']++;
        }

        if (!empty($page['has_placeholder_url'])) {
            $stats['placeholder_urls']++;
        }
    }

    return $stats;
}

function vcAmtsDiscoverPageRoutes(string $projectRoot): array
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
        if (!$fileInfo->isFile()) {
            continue;
        }

        if (strtolower($fileInfo->getExtension()) !== 'php') {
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

        $seo = vcAmtsSafeFileName($matches[1]);
        if ($seo === '' || isset($map[$seo])) {
            continue;
        }

        $relativePath = ltrim(str_replace('\\', '/', substr($absolutePath, strlen($projectRoot))), '/');
        $map[$seo] = array(
            'page_file' => $relativePath,
            'page_url' => vcAmtsRelativePageUrl($relativePath),
        );
    }

    $cache[$projectRoot] = $map;

    return $cache[$projectRoot];
}

function vcAmtsRelativePageUrl(string $relativePath): string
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

function vcAmtsResolveSeoPath(string $projectRoot, string $seoFile, bool $mustExist = true): string
{
    $seoFile = vcAmtsSafeFileName($seoFile);
    if ($seoFile === '') {
        throw new RuntimeException('SEO file name is required.', 422);
    }

    $baseDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'seo';
    $path = $baseDirectory . DIRECTORY_SEPARATOR . $seoFile;
    $normalizedBase = str_replace('\\', '/', $baseDirectory . DIRECTORY_SEPARATOR);
    $real = realpath($path);

    if ($real !== false) {
        $normalizedReal = str_replace('\\', '/', $real);
        if (strpos($normalizedReal, $normalizedBase) !== 0) {
            throw new RuntimeException('SEO file path escaped the allowed directory.', 400);
        }

        return $real;
    }

    if ($mustExist) {
        throw new RuntimeException('SEO file could not be found.', 404);
    }

    return $path;
}

function vcAmtsParseSeoFile(string $absolutePath): array
{
    return vcAmtsParseSeoMarkup(vcAmtsReadSeoFile($absolutePath));
}

function vcAmtsReadSeoFile(string $absolutePath): string
{
    if (!is_file($absolutePath)) {
        throw new RuntimeException('SEO file could not be found.', 404);
    }

    $size = (int) filesize($absolutePath);
    if ($size > VC_AMTS_META_FILE_MAX_SIZE) {
        throw new RuntimeException('SEO file is too large to manage here.', 413);
    }

    $content = file_get_contents($absolutePath);
    if ($content === false) {
        throw new RuntimeException('SEO file could not be read.', 500);
    }

    return vcAmtsNormalizeRawCode($content);
}

function vcAmtsParseSeoMarkup(string $content): array
{
    return array(
        'title' => vcAmtsDecodeMetaValue(vcAmtsExtractTitle($content)),
        'description' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'name', 'description')),
        'keywords' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'name', 'keywords')),
        'canonical' => vcAmtsDecodeMetaValue(vcAmtsExtractCanonicalValue($content)),
        'og_title' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'property', 'og:title')),
        'og_description' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'property', 'og:description')),
        'og_url' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'property', 'og:url')),
        'og_image' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'property', 'og:image')),
        'twitter_card' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'name', 'twitter:card')),
        'twitter_title' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'name', 'twitter:title')),
        'twitter_description' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'name', 'twitter:description')),
        'twitter_image' => vcAmtsDecodeMetaValue(vcAmtsExtractMetaValue($content, 'name', 'twitter:image')),
        'extra_markup' => vcAmtsExtractExtraMarkup($content),
    );
}

function vcAmtsEmptyMeta(): array
{
    return array(
        'title' => '',
        'description' => '',
        'keywords' => '',
        'canonical' => '',
        'og_title' => '',
        'og_description' => '',
        'og_url' => '',
        'og_image' => '',
        'twitter_card' => '',
        'twitter_title' => '',
        'twitter_description' => '',
        'twitter_image' => '',
        'extra_markup' => '',
    );
}

function vcAmtsExtractTitle(string $content): string
{
    if (preg_match('~<title>(.*?)</title>~is', $content, $matches)) {
        return trim((string) ($matches[1] ?? ''));
    }

    return '';
}

function vcAmtsExtractMetaValue(string $content, string $attribute, string $name): string
{
    $pattern = '~<meta\b(?=[^>]*\b' . preg_quote($attribute, '~') . '\s*=\s*(["\'])' . preg_quote($name, '~') . '\1)(?=[^>]*\bcontent\s*=\s*(["\'])(.*?)\2)[^>]*>~is';
    if (preg_match($pattern, $content, $matches)) {
        return trim((string) ($matches[3] ?? ''));
    }

    return '';
}

function vcAmtsExtractCanonicalValue(string $content): string
{
    if (preg_match('~<link\b(?=[^>]*\brel\s*=\s*(["\'])canonical\1)(?=[^>]*\bhref\s*=\s*(["\'])(.*?)\2)[^>]*>~is', $content, $matches)) {
        return trim((string) ($matches[3] ?? ''));
    }

    return '';
}

function vcAmtsExtractExtraMarkup(string $content): string
{
    $patterns = array(
        '~<title>.*?</title>\s*~is',
        '~<meta\b(?=[^>]*\bname\s*=\s*(["\'])description\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bname\s*=\s*(["\'])keywords\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<link\b(?=[^>]*\brel\s*=\s*(["\'])canonical\1)(?=[^>]*\bhref\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bproperty\s*=\s*(["\'])og:title\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bproperty\s*=\s*(["\'])og:description\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bproperty\s*=\s*(["\'])og:url\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bproperty\s*=\s*(["\'])og:image\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bname\s*=\s*(["\'])twitter:card\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bname\s*=\s*(["\'])twitter:title\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bname\s*=\s*(["\'])twitter:description\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
        '~<meta\b(?=[^>]*\bname\s*=\s*(["\'])twitter:image\1)(?=[^>]*\bcontent\s*=\s*(["\']).*?\2)[^>]*>\s*~is',
    );

    foreach ($patterns as $pattern) {
        $content = preg_replace($pattern, '', $content, 1) ?? $content;
    }

    $content = str_replace(array("\r\n", "\r"), "\n", $content);
    $content = preg_replace("/\n{3,}/", "\n\n", $content) ?? $content;

    return trim($content);
}

function vcAmtsNormalizeMetaPayload(array $payload): array
{
    $lineFields = array(
        'title',
        'description',
        'keywords',
        'canonical',
        'og_title',
        'og_description',
        'og_url',
        'og_image',
        'twitter_card',
        'twitter_title',
        'twitter_description',
        'twitter_image',
    );

    $meta = array();
    foreach ($lineFields as $field) {
        $meta[$field] = vcAmtsNormalizeLineValue((string) ($payload[$field] ?? ''));
    }

    $meta['extra_markup'] = vcAmtsNormalizeExtraMarkup((string) ($payload['extra_markup'] ?? ''));

    if ($meta['title'] === '') {
        throw new RuntimeException('Meta title is required.', 422);
    }

    if ($meta['description'] === '') {
        throw new RuntimeException('Meta description is required.', 422);
    }

    $descriptionLimits = array(
        'description' => 'Meta description',
        'og_description' => 'OG description',
        'twitter_description' => 'Twitter description',
    );
    foreach ($descriptionLimits as $field => $label) {
        $length = vcAmtsTextLength($meta[$field]);
        if ($length > 170) {
            throw new RuntimeException($label . ' can be up to 170 characters (currently ' . $length . ').', 422);
        }
    }

    if ($meta['canonical'] === '') {
        throw new RuntimeException('Canonical URL is required.', 422);
    }

    if (stripos($meta['extra_markup'], '<?') !== false) {
        throw new RuntimeException('Additional custom meta cannot contain PHP tags.', 422);
    }

    return $meta;
}

function vcAmtsTextLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($value, 'UTF-8');
    }

    $count = preg_match_all('/./us', $value);

    return $count === false ? strlen($value) : (int) $count;
}

function vcAmtsNormalizeLineValue(string $value): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", $value);
    $value = trim($value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

    return trim($value);
}

function vcAmtsNormalizeExtraMarkup(string $value): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", $value);

    return trim($value);
}

function vcAmtsBuildSeoMarkup(array $meta): string
{
    $lines = array(
        '<title>' . vcAmtsEncodeMetaValue($meta['title']) . '</title>',
        '',
        '<meta name="description" content="' . vcAmtsEncodeMetaValue($meta['description']) . '">',
        '',
        '<meta name="keywords" content="' . vcAmtsEncodeMetaValue($meta['keywords']) . '">',
        '',
        '<link rel="canonical" href="' . vcAmtsEncodeMetaValue($meta['canonical']) . '">',
        '',
        '<meta property="og:title" content="' . vcAmtsEncodeMetaValue($meta['og_title']) . '">',
        '<meta property="og:description" content="' . vcAmtsEncodeMetaValue($meta['og_description']) . '">',
        '<meta property="og:url" content="' . vcAmtsEncodeMetaValue($meta['og_url']) . '">',
        '<meta property="og:image" content="' . vcAmtsEncodeMetaValue($meta['og_image']) . '">',
        '',
    );

    if ($meta['twitter_card'] !== '') {
        $lines[] = '<meta name="twitter:card" content="' . vcAmtsEncodeMetaValue($meta['twitter_card']) . '">';
    }

    $lines[] = '<meta name="twitter:title" content="' . vcAmtsEncodeMetaValue($meta['twitter_title']) . '">';
    $lines[] = '<meta name="twitter:description" content="' . vcAmtsEncodeMetaValue($meta['twitter_description']) . '">';
    $lines[] = '<meta name="twitter:image" content="' . vcAmtsEncodeMetaValue($meta['twitter_image']) . '">';

    if ($meta['extra_markup'] !== '') {
        $lines[] = '';
        $lines[] = str_replace("\n", PHP_EOL, $meta['extra_markup']);
    }

    return implode(PHP_EOL, $lines) . PHP_EOL;
}

function vcAmtsNormalizeRawCode(string $value): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", $value);
    $value = rtrim($value);

    return $value === '' ? '' : $value . PHP_EOL;
}

function vcAmtsEncodeMetaValue(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
}

function vcAmtsDecodeMetaValue(string $value): string
{
    return html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function vcAmtsHasPlaceholderUrl(array $meta): bool
{
    foreach (array('canonical', 'og_url', 'og_image', 'twitter_image') as $field) {
        $value = strtolower((string) ($meta[$field] ?? ''));
        if ($value !== '' && strpos($value, 'yourdomain.com') !== false) {
            return true;
        }
    }

    return false;
}

function vcAmtsExcerpt(string $value, int $maxLength): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);

    if ($value === '' || strlen($value) <= $maxLength) {
        return $value;
    }

    return rtrim(substr($value, 0, $maxLength - 1)) . '...';
}

function vcAmtsNormalizeStatus(string $value): string
{
    return strtolower(trim($value)) === 'locked' ? 'locked' : 'unlocked';
}

function vcAmtsSafeFileName(string $value): string
{
    return trim(str_replace(array('\\', '/', "\0"), '', $value));
}
?>
