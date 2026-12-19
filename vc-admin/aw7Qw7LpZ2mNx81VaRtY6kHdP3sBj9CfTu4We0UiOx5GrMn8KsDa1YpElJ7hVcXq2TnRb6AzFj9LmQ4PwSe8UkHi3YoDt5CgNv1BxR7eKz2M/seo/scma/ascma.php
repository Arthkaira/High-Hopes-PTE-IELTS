<?php

declare(strict_types=1);

const VC_AMTS_SCHEMA_FILE_MAX_SIZE = 262144;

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
                        'message' => 'Schema file updated successfully.',
                        'data' => vcAmtsSavePayload($vcAmtsProjectRoot, $vcAmtsPayload),
                    )
                );
                break;
    case 'load_global_schema':
    vc_json_response(
        array(
            'ok' => true,
            'content' => loadGlobalSchema($vcAmtsProjectRoot),
        )
    );
    break;

case 'save_global_schema':
    vcAmtsRequirePost();

    vc_json_response(
        array(
            'ok' => true,
            'message' => 'Global schema saved successfully.'
        ) + saveGlobalSchema($vcAmtsProjectRoot)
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
        radial-gradient(circle at top right, rgba(14, 165, 233, 0.14) 0, rgba(14, 165, 233, 0) 28%),
        radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.08) 0, rgba(16, 185, 129, 0) 24%),
        linear-gradient(180deg, #f6f8fc 0%, #edf3fb 100%);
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
      text-decoration: none;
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
      border-color: transparent;
    }

    .vcAmtsBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcAmtsBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcAmtsBtn.btn-danger {
      background: #dc3545;
      color: #ffffff;
    }

    .vcAmtsBtn.btn-info {
      background: #0dcaf0;
      color: #052c65;
    }

    .vcAmtsBtn.btn-warning {
      background: #ffc107;
      color: #0f172a;
    }

    .vcAmtsBtn.btn-primary:hover {
      background: #0b5ed7;
      color: #ffffff;
    }

    .vcAmtsBtn.btn-success:hover {
      background: #157347;
      color: #ffffff;
    }

    .vcAmtsBtn.btn-danger:hover {
      background: #bb2d3b;
      color: #ffffff;
    }

    .vcAmtsBtn.btn-info:hover {
      background: #31d2f2;
      color: #052c65;
    }

    .vcAmtsBtn.btn-warning:hover {
      background: #ffca2c;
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

.btn-global-schema{
    background:#0d6efd;
    color:#fff;
    border:none;
    padding:10px 18px;
    border-radius:12px;
    font-size:14px;
    font-weight:600;
    cursor:pointer;
    transition:.3s;
    white-space:nowrap;
}

.btn-global-schema:hover{
    background:#0b5ed7;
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
      min-height: 168px;
      padding: 20px 18px 16px;
      gap: 16px;
      cursor: default;
      align-content: space-between;
      border-color: #d7e4f1;
      background:
        linear-gradient(155deg, #ffffff 0%, #f8fbff 58%, #eef6ff 100%);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.06);
    }

    .vcAmtsCard::before {
      display: block;
      inset: auto -24px -38px auto;
      width: 124px;
      height: 124px;
      border-radius: 999px;
      background: radial-gradient(circle, rgba(59, 130, 246, 0.16) 0, rgba(59, 130, 246, 0.02) 66%, rgba(59, 130, 246, 0) 72%);
      opacity: 1;
    }

    .vcAmtsCardTop {
      min-height: 58px;
      align-items: flex-start;
    }

    .vcAmtsCardTitle {
      max-width: 15ch;
      padding-top: 0;
      font-size: 16px;
      font-weight: 600;
      line-height: 1.38;
      letter-spacing: -0.01em;
    }

    .vcAmtsCardActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      padding-top: 12px;
      border-top: 1px solid #e3edf8;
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

    .vcAmtsIconBtn.btn-info {
      background: #0d6efd;
      border-color: #0d6efd;
      color: #ffffff;
    }

    .vcAmtsIconBtn.btn-success {
      background: #198754;
      border-color: #198754;
      color: #ffffff;
    }

    .vcAmtsIconBtn.btn-warning {
      background: #f59e0b;
      border-color: #f59e0b;
      color: #111827;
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
              <h1 class="vcAmtsTitle">All Schema</h1>
            </div>

            <div class="vcAmtsNotice" id="vcAmtsNotice"></div>

            <section class="vcAmtsPanel">
              <div class="vcAmtsPanelHead">
                <h2 class="vcAmtsPanelTitle">Page Cards</h2>
                <div class="vcAmtsSearchWrap">

    <div style="display:flex;align-items:center;gap:12px;">
        <?php require_once __DIR__ . '/glb-pop.php'; ?>

        <button
            type="button"
            class="btn-global-schema"
            id="openGlobalSchema"
        >
            Global Schema
        </button>

        <input
            type="search"
            class="vcAmtsSearch"
            id="vcAmtsSearch"
            placeholder="Search by page name"
        >

    </div>

    <div class="vcAmtsListMeta">
        <span id="vcAmtsResultCount">0 pages</span>
    </div>

</div>
              </div>

              <div class="vcAmtsCardGrid" id="vcAmtsCardGrid">
                <div class="vcAmtsEmpty">
                  <strong>Loading page cards</strong>
                  Loading mapped pages from the mapper and schema files.
                </div>
              </div>
            </section>

            <div class="vcAmtsModal" id="vcAmtsViewModal" aria-hidden="true">
              <div class="vcAmtsModalDialog">
                <div class="vcAmtsModalHead">
                  <div>
                    <p class="vcAmtsModalEyebrow">View Schema</p>
                    <h3 class="vcAmtsModalTitle" id="vcAmtsViewTitle">Page Schema</h3>
                  </div>
                  <button type="button" class="vcAmtsCloseBtn" data-modal-close="view" aria-label="Close view modal">&times;</button>
                </div>

                <div class="vcAmtsModalBody">
                  <div class="vcAmtsViewGrid" id="vcAmtsViewGrid"></div>
                  <div class="vcAmtsMiniCard">
                    <h4 class="vcAmtsMiniTitle">Current Schema Markup</h4>
                    <pre class="vcAmtsModalCode" id="vcAmtsViewCode"></pre>
                  </div>
                </div>

                <div class="vcAmtsModalFoot">
                  <a href="/" target="_blank" rel="noopener" class="vcAmtsBtn btn btn-info" id="vcAmtsViewLiveBtn" aria-disabled="true">
                    <i class="typcn typcn-world-outline"></i>
                    Open Live Page
                  </a>
                  <div class="vcAmtsTools">
                    <button type="button" class="vcAmtsBtn btn btn-success" id="vcAmtsViewToEditBtn">
                      <i class="mdi mdi-pencil-outline"></i>
                      Edit Schema
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <div class="vcAmtsModal" id="vcAmtsEditModal" aria-hidden="true">
              <div class="vcAmtsModalDialog is-wide">
                <div class="vcAmtsModalHead">
                  <div class="vcAmtsMiniCard">
                    <p class="vcAmtsModalEyebrow">Edit Schema</p>
                    <h3 class="vcAmtsModalTitle" id="vcAmtsEditTitle">Edit Schema Markup</h3>
                  </div>
                  <button type="button" class="vcAmtsCloseBtn" data-modal-close="edit" aria-label="Close edit modal">&times;</button>
                </div>

                <div class="vcAmtsModalBody">
                  <div class="vcAmtsNotice vcAmtsModalNotice" id="vcAmtsEditNotice"></div>
                  <div class="vcAmtsModalLayout">
                    <form class="vcAmtsForm" id="vcAmtsForm" novalidate>
                      <div class="vcAmtsFieldGroup">
                        <label class="vcAmtsLabel" for="vcAmtsSchemaMarkup">Schema Markup</label>
                        <textarea class="vcAmtsCodeInput" id="vcAmtsSchemaMarkup" rows="18" spellcheck="false" disabled></textarea>
                        <p class="vcAmtsHint">Edit the page-specific schema markup here. Keep valid JSON-LD script tags and do not add PHP tags.</p>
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
                        <h4 class="vcAmtsMiniTitle">Schema Writing Tips</h4>
                        <p class="vcAmtsMiniText">Recommendations update live as you edit the markup.</p>
                        <div class="vcAmtsTips" id="vcAmtsTips">
                          <div class="vcAmtsTipRow">
                            <div class="vcAmtsTipTop">
                              <span class="vcAmtsTipLabel">Schema markup</span>
                              <span class="vcAmtsTipStatus is-warn">Waiting</span>
                            </div>
                            <p class="vcAmtsTipMeta">Load a page to see schema checks, detected types, and JSON-LD quality guidance.</p>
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

          </div>
        </div>

        <?php require_once '../../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <?php require_once '../../../vc-includes/vc-fLnk.php'; ?>
  <script>
    (function () {
      const notice = document.getElementById('vcAmtsNotice');
      const cardGrid = document.getElementById('vcAmtsCardGrid');
      const searchInput = document.getElementById('vcAmtsSearch');
      const resultCount = document.getElementById('vcAmtsResultCount');
      const markupField = document.getElementById('vcAmtsSchemaMarkup');
      const warnings = document.getElementById('vcAmtsWarnings');
      const tipsPanel = document.getElementById('vcAmtsTips');
      const editNotice = document.getElementById('vcAmtsEditNotice');
      const editSaveButton = document.getElementById('vcAmtsEditSaveBtn');
      const editResetButton = document.getElementById('vcAmtsEditResetBtn');
      const viewModal = document.getElementById('vcAmtsViewModal');
      const editModal = document.getElementById('vcAmtsEditModal');
      const modals = {
        view: viewModal,
        edit: editModal
      };
      const viewTitle = document.getElementById('vcAmtsViewTitle');
      const viewGrid = document.getElementById('vcAmtsViewGrid');
      const viewCode = document.getElementById('vcAmtsViewCode');
      const viewLiveButton = document.getElementById('vcAmtsViewLiveBtn');
      const viewToEditButton = document.getElementById('vcAmtsViewToEditBtn');
      const editTitle = document.getElementById('vcAmtsEditTitle');
      const globalSchemaBtn = document.getElementById('openGlobalSchema');

if(globalSchemaBtn){
    globalSchemaBtn.addEventListener('click', function(){
        openGlobalSchemaModal();
    });
}
document.getElementById('saveGlobalSchema')
.addEventListener('click', async function(){

    const content =
    document.getElementById('globalSchemaMarkup').value;

    const response = await fetch(
    '?action=save_global_schema',
    {
        method:'POST',
        headers:{
            'Content-Type':'application/json'
        },
        body: JSON.stringify({
            content: content
        })
    });

    const data = await response.json();

    if(data.ok){
        alert('Global Schema Saved Successfully');
    }
});

      const state = {
        pages: [],
        activeId: 0,
        activePage: null,
        rawCode: '',
        editSnapshot: '',
        editDirty: false,
        search: '',
        loadingList: false,
        loadingPage: false,
        savingForm: false,
        openModal: ''
      };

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
        return state.editDirty;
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
        markupField.disabled = !enabled;
        editSaveButton.disabled = !enabled || !state.editDirty || state.savingForm || state.loadingPage;
        editResetButton.disabled = !enabled || !state.editDirty || state.loadingPage;
      }

      function fillMarkupField(code) {
        markupField.value = String(code || '');
      }

      function getMarkupValue() {
        return normalizeRawCode(markupField.value);
      }

      function collectSchemaTypes(node, foundTypes) {
        if (Array.isArray(node)) {
          node.forEach(function (item) {
            collectSchemaTypes(item, foundTypes);
          });
          return;
        }

        if (!node || typeof node !== 'object') {
          return;
        }

        if (Object.prototype.hasOwnProperty.call(node, '@type')) {
          const typeValue = node['@type'];
          if (Array.isArray(typeValue)) {
            typeValue.forEach(function (entry) {
              if (typeof entry === 'string' && entry.trim() !== '') {
                foundTypes.add(entry.trim());
              }
            });
          } else if (typeof typeValue === 'string' && typeValue.trim() !== '') {
            foundTypes.add(typeValue.trim());
          }
        }

        Object.keys(node).forEach(function (key) {
          if (key !== '@type') {
            collectSchemaTypes(node[key], foundTypes);
          }
        });
      }

      function parseSchemaMarkup(content) {
        const raw = normalizeRawCode(content || '');
        const blockPattern = /<script\b[^>]*type\s*=\s*(['"])application\/ld\+json\1[^>]*>([\s\S]*?)<\/script>/gi;
        const blocks = [];
        const types = new Set();
        let validJsonCount = 0;
        let invalidJsonCount = 0;
        let match;

        while ((match = blockPattern.exec(raw)) !== null) {
          const jsonSource = String(match[2] || '').trim();
          blocks.push(jsonSource);

          if (jsonSource === '') {
            invalidJsonCount++;
            continue;
          }

          try {
            const parsed = JSON.parse(jsonSource);
            validJsonCount++;
            collectSchemaTypes(parsed, types);
          } catch (error) {
            invalidJsonCount++;
          }
        }

        const placeholderMatches = raw.match(/yourdomain\.com|example\.com|localhost/gi) || [];
        const totalScriptTags = raw.match(/<script\b/gi) || [];

        return {
          raw: raw,
          scriptCount: blocks.length,
          totalScriptTags: totalScriptTags.length,
          validJsonCount: validJsonCount,
          invalidJsonCount: invalidJsonCount,
          placeholderCount: placeholderMatches.length,
          typeList: Array.from(types),
          characterCount: raw.trim().length,
          hasPhpTag: raw.indexOf('<?') !== -1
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

      function renderTips(analysis) {
        if (!analysis) {
          return '' +
            '<div class="vcAmtsTipRow">' +
              '<div class="vcAmtsTipTop">' +
                '<span class="vcAmtsTipLabel">Schema guidance</span>' +
                '<span class="vcAmtsTipStatus is-warn">Waiting</span>' +
              '</div>' +
              '<p class="vcAmtsTipMeta">Load a page to see detected schema types, JSON-LD validation hints, and markup quality checks.</p>' +
            '</div>';
        }

        const typeSummary = analysis.typeList.length > 0
          ? analysis.typeList.join(', ')
          : 'No schema types detected yet.';
        const scriptStatus = analysis.scriptCount > 0
          ? { tone: 'is-good', label: 'Present' }
          : { tone: 'is-danger', label: 'Missing' };
        const validStatus = analysis.invalidJsonCount > 0
          ? { tone: 'is-warn', label: 'Fix JSON' }
          : (analysis.validJsonCount > 0 ? { tone: 'is-good', label: 'Valid' } : { tone: 'is-warn', label: 'Review' });
        const typeStatus = analysis.typeList.length > 0
          ? { tone: 'is-good', label: 'Detected' }
          : { tone: 'is-warn', label: 'Missing' };
        const placeholderStatus = analysis.placeholderCount > 0
          ? { tone: 'is-warn', label: 'Replace' }
          : { tone: 'is-good', label: 'Clean' };
        const lengthStatus = analysis.characterCount > 0
          ? { tone: 'is-good', label: 'Filled' }
          : { tone: 'is-danger', label: 'Empty' };
        const scriptTypeStatus = analysis.totalScriptTags === analysis.scriptCount
          ? { tone: 'is-good', label: 'Focused' }
          : { tone: 'is-warn', label: 'Review tags' };

        return [
          buildTipRow('JSON-LD blocks', analysis.scriptCount + ' schema script blocks found. Keep at least one application/ld+json block for page-specific schema.', scriptStatus),
          buildTipRow('JSON validation', analysis.validJsonCount + ' valid blocks and ' + analysis.invalidJsonCount + ' invalid blocks detected in the current markup.', validStatus),
          buildTipRow('Detected schema types', typeSummary, typeStatus),
          buildTipRow('Placeholder domains', analysis.placeholderCount + ' placeholder domain references found. Replace every test domain before publishing.', placeholderStatus),
          buildTipRow('Markup length', analysis.characterCount + ' characters in the current schema file. Keep only the schema blocks this page actually needs.', lengthStatus),
          buildTipRow('Script tag usage', analysis.totalScriptTags + ' total script tags found. Keep schema markup inside application/ld+json script tags only.', scriptTypeStatus)
        ].join('');
      }

      function updateTips(analysis) {
        tipsPanel.innerHTML = renderTips(analysis);
      }

      function renderWarnings(analysis, page) {
        const items = [];

        if (!page) {
          return '<p class="vcAmtsMiniText">Quick quality checks will appear here after a page is loaded.</p>';
        }

        if (!page.file_exists) {
          items.push('<span class="vcAmtsBadge is-danger">Schema file missing</span>');
        }

        if (page.shared_count > 1) {
          items.push('<span class="vcAmtsBadge is-warning">Shared by ' + escapeHtml(page.shared_count) + ' pages</span>');
        }

        if (analysis.scriptCount < 1) {
          items.push('<span class="vcAmtsBadge is-danger">No JSON-LD schema block found</span>');
        }

        if (analysis.invalidJsonCount > 0) {
          items.push('<span class="vcAmtsBadge is-danger">' + escapeHtml(analysis.invalidJsonCount) + ' schema block(s) contain invalid JSON</span>');
        }

        if (analysis.placeholderCount > 0) {
          items.push('<span class="vcAmtsBadge is-warning">Placeholder domains are still present</span>');
        }

        if (analysis.typeList.length < 1 && analysis.scriptCount > 0 && analysis.invalidJsonCount === 0) {
          items.push('<span class="vcAmtsBadge is-warning">No @type values were detected</span>');
        }

        if (analysis.hasPhpTag) {
          items.push('<span class="vcAmtsBadge is-danger">PHP tags are not allowed here</span>');
        }

        if (items.length < 1) {
          return '<p class="vcAmtsMiniText">No obvious issues detected in the current schema markup.</p>';
        }

        return '<div class="vcAmtsBadgeRow">' + items.join('') + '</div>';
      }

      function updateWarnings(analysis, page) {
        warnings.innerHTML = renderWarnings(analysis, page);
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

      function getFilteredPages() {
        const query = state.search.trim().toLowerCase();

        if (query === '') {
          return state.pages.slice();
        }

        return state.pages.filter(function (page) {
          return [
            page.page_name,
            page.schema,
            page.page_file,
            page.page_url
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
                '<button type="button" class="vcAmtsIconBtn btn btn-success btn-rounded btn-icon' + (isActive && state.openModal === 'edit' ? ' is-active' : '') + '" data-action="edit" data-id="' + escapeHtml(page.id) + '" title="Edit">' +
                  '<i class="mdi mdi-pencil-outline"></i>' +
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
        state.rawCode = '';
        state.editSnapshot = '';
        state.editDirty = false;
      }

      function confirmDiscardIfDirty() {
        if (!hasUnsavedChanges()) {
          return true;
        }

        return window.confirm('You have unsaved changes. Discard them and continue?');
      }

      function syncLoadedData(page, rawCode) {
        state.activeId = Number(page && page.id ? page.id : 0);
        state.activePage = page || null;
        state.rawCode = normalizeRawCode(rawCode || '');
        state.editSnapshot = state.rawCode;
        state.editDirty = false;

        fillMarkupField(state.rawCode);
        populateViewModal();
        populateEditModal();
        setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
      }

      function populateViewModal() {
        if (!state.activePage) {
          viewTitle.textContent = 'Page Schema';
          viewGrid.innerHTML = '';
          viewCode.textContent = '';
          updateLiveLink(viewLiveButton, null);
          return;
        }

        const analysis = parseSchemaMarkup(state.rawCode);
        viewTitle.textContent = state.activePage.page_name;
        viewGrid.innerHTML = buildViewGrid(state.activePage, analysis);
        viewCode.textContent = state.rawCode || 'No schema markup found.';
        updateLiveLink(viewLiveButton, state.activePage);
      }

      function populateEditModal() {
        if (!state.activePage) {
          editTitle.textContent = 'Edit Schema Markup';
          updateWarnings(null, null);
          updateTips(null);
          setEditEnabled(false);
          return;
        }

        const analysis = parseSchemaMarkup(getMarkupValue());
        editTitle.textContent = state.activePage.page_name;
        updateWarnings(analysis, state.activePage);
        updateTips(analysis);
        setEditEnabled(Boolean(state.activePage.file_exists));
      }

      function buildViewGrid(page, analysis) {
        const typeSummary = analysis.typeList.length > 0 ? analysis.typeList.join(', ') : 'No schema types detected';
        const items = [
          viewItem('Schema blocks', String(analysis.scriptCount)),
          viewItem('Valid JSON-LD', String(analysis.validJsonCount)),
          viewItem('Invalid JSON-LD', String(analysis.invalidJsonCount)),
          viewItem('Placeholder domains', String(analysis.placeholderCount)),
          viewItem('Detected types', typeSummary, true)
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
        state.editDirty = getMarkupValue() !== state.editSnapshot;
        setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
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
            fillMarkupField('');
            populateViewModal();
            populateEditModal();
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

        try {
          const response = await request('load', {
            query: {
              id: numericId
            }
          });

          syncLoadedData(
            response.data.page || null,
            response.data.raw_code || ''
          );
          renderCards();

          if (!silent && state.activePage && state.activePage.file_exists === false) {
            setNotice('The mapped schema file could not be found. Check the Mapper entry or the file path.', 'is-warning');
          }
          return true;
        } catch (error) {
          setNotice(error.message || 'Could not load page schema.', 'is-danger');
          return false;
        } finally {
          state.loadingPage = false;
          setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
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
          const response = await request('save', {
            method: 'POST',
            body: {
              id: state.activeId,
              markup: markupField.value
            }
          });

          syncLoadedData(
            response.data.page || state.activePage,
            response.data.raw_code || markupField.value
          );
          refreshPageInList(state.activePage);
          renderCards();
          setInlineNotice(editNotice, response.message || 'Schema file updated successfully.', 'is-success');
        } catch (error) {
          setInlineNotice(editNotice, error.message || 'Could not save schema file.', 'is-danger');
        } finally {
          state.savingForm = false;
          setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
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
        if (name === 'edit' && state.editDirty && !window.confirm('Discard unsaved schema changes?')) {
          return;
        }

        if (name === 'edit') {
          fillMarkupField(state.rawCode);
          state.editDirty = false;
          clearInlineNotice(editNotice);
          setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
        }

        closeModal(name);
      }

      markupField.addEventListener('input', function () {
        const analysis = parseSchemaMarkup(markupField.value);
        clearInlineNotice(editNotice);
        updateWarnings(analysis, state.activePage);
        updateTips(analysis);
        markEditDirty();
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

      [viewModal, editModal].forEach(function (modal) {
        modal.addEventListener('click', function (event) {
          if (event.target === modal) {
            attemptCloseModal(modal.id === 'vcAmtsViewModal' ? 'view' : 'edit');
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
        fillMarkupField(state.rawCode);
        clearInlineNotice(editNotice);
        updateWarnings(parseSchemaMarkup(state.rawCode), state.activePage);
        updateTips(parseSchemaMarkup(state.rawCode));
        state.editDirty = false;
        setEditEnabled(Boolean(state.activePage && state.activePage.file_exists));
      });

      viewToEditButton.addEventListener('click', function () {
        if (!state.activePage) {
          return;
        }

        closeModal('view');
        clearInlineNotice(editNotice);
        openModal('edit');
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
    
    async function openGlobalSchemaModal() {

    const modal = document.getElementById('globalSchemaModal');

    if(modal){
        modal.classList.add('is-open');
        document.body.classList.add('vcAmtsModalLock');
    }

    const response = await fetch('?action=load_global_schema');
    const data = await response.json();

    if(data.ok){
        document.getElementById('globalSchemaMarkup').value =
            data.content || '';
    }
}

function closeGlobalSchemaModal() {

    const modal = document.getElementById('globalSchemaModal');

    if(modal){
        modal.classList.remove('is-open');
        document.body.classList.remove('vcAmtsModalLock');
    }
}
document.addEventListener('click', function(e){

    const modal = document.getElementById('globalSchemaModal');

    if(
        modal &&
        e.target === modal
    ){
        closeGlobalSchemaModal();
    }

});

    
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
            KEY `idx_{$table}_schema` (`schema`),
            KEY `idx_{$table}_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function vcAmtsListPayload(string $projectRoot): array
{
    $pages = vcAmtsFetchPages($projectRoot);

    return array(
        'pages' => $pages,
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
        ? vcAmtsReadSchemaFile($page['absolute_path'])
        : '';

    return array(
        'page' => $page,
        'raw_code' => $rawCode,
    );
}

function vcAmtsSavePayload(string $projectRoot, array $payload): array
{
    $id = (int) ($payload['id'] ?? 0);
    $markup = (string) ($payload['markup'] ?? '');

    return vcAmtsSaveSchemaMarkup($projectRoot, $id, $markup);
}

function vcAmtsSaveSchemaMarkup(string $projectRoot, int $id, string $rawCode): array
{
    $page = vcAmtsFetchPageById($projectRoot, $id);

    if ($page === null) {
        throw new RuntimeException('Mapped page could not be found.', 404);
    }

    if (!$page['file_exists']) {
        throw new RuntimeException('Mapped schema file could not be found on disk.', 404);
    }

    $content = vcAmtsNormalizeSchemaMarkup($rawCode);

    if (file_put_contents($page['absolute_path'], $content, LOCK_EX) === false) {
        throw new RuntimeException('Schema file could not be written. Check file permissions.', 500);
    }

    clearstatcache(true, $page['absolute_path']);

    $savedPage = vcAmtsFetchPageById($projectRoot, $id, true);
    if ($savedPage === null) {
        throw new RuntimeException('Saved page could not be reloaded.', 500);
    }

    return array(
        'page' => $savedPage,
        'raw_code' => vcAmtsReadSchemaFile($savedPage['absolute_path']),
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
         WHERE TRIM(`schema`) <> ''
         ORDER BY FIELD(`status`, 'locked', 'unlocked'), `page_name` ASC, `id` ASC"
    );

    $rows = $statement->fetchAll();
    $routeMap = vcAmtsDiscoverPageRoutes($projectRoot);
    $sharedCounts = array();
    $pages = array();

    foreach ($rows as $row) {
        $schema = trim((string) ($row['schema'] ?? ''));
        if ($schema === '') {
            continue;
        }

        $sharedCounts[$schema] = ($sharedCounts[$schema] ?? 0) + 1;
    }

    foreach ($rows as $row) {
        $schema = vcAmtsSafeFileName((string) ($row['schema'] ?? ''));
        if ($schema === '') {
            continue;
        }

        $absolutePath = vcAmtsResolveSchemaPath($projectRoot, $schema, false);
        $route = $routeMap[$schema] ?? array(
            'page_file' => '',
            'page_url' => '',
        );
        $fileExists = is_file($absolutePath);

        $pages[] = array(
            'id' => (int) ($row['id'] ?? 0),
            'page_name' => trim((string) ($row['page_name'] ?? '')),
            'seo' => trim((string) ($row['seo'] ?? '')),
            'schema' => $schema,
            'body' => trim((string) ($row['body'] ?? '')),
            'status' => vcAmtsNormalizeStatus((string) ($row['status'] ?? 'unlocked')),
            'file_exists' => $fileExists,
            'absolute_path' => $absolutePath,
            'updated_at' => $fileExists ? gmdate('c', (int) filemtime($absolutePath)) : '',
            'page_file' => $route['page_file'],
            'page_url' => $route['page_url'],
            'shared_count' => (int) ($sharedCounts[$schema] ?? 1),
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

        if (!preg_match_all('~vc-includes/shm/([A-Za-z0-9_-]+-shm\.php)~i', str_replace('\\', '/', $content), $matches)) {
            continue;
        }

        foreach ($matches[1] as $schemaFile) {
            $schema = vcAmtsSafeFileName($schemaFile);
            if ($schema === '' || strtolower($schema) === 'glb-shm.php' || isset($map[$schema])) {
                continue;
            }

            $relativePath = ltrim(str_replace('\\', '/', substr($absolutePath, strlen($projectRoot))), '/');
            $map[$schema] = array(
                'page_file' => $relativePath,
                'page_url' => vcAmtsRelativePageUrl($relativePath),
            );
        }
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

function vcAmtsResolveSchemaPath(string $projectRoot, string $schemaFile, bool $mustExist = true): string
{
    $schemaFile = vcAmtsSafeFileName($schemaFile);
    if ($schemaFile === '') {
        throw new RuntimeException('Schema file name is required.', 422);
    }

    $baseDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'shm';
    $path = $baseDirectory . DIRECTORY_SEPARATOR . $schemaFile;
    $normalizedBase = str_replace('\\', '/', $baseDirectory . DIRECTORY_SEPARATOR);
    $real = realpath($path);

    if ($real !== false) {
        $normalizedReal = str_replace('\\', '/', $real);
        if (strpos($normalizedReal, $normalizedBase) !== 0) {
            throw new RuntimeException('Schema file path escaped the allowed directory.', 400);
        }

        return $real;
    }

    if ($mustExist) {
        throw new RuntimeException('Schema file could not be found.', 404);
    }

    return $path;
}

function vcAmtsReadSchemaFile(string $absolutePath): string
{
    if (!is_file($absolutePath)) {
        throw new RuntimeException('Schema file could not be found.', 404);
    }

    $size = (int) filesize($absolutePath);
    if ($size > VC_AMTS_SCHEMA_FILE_MAX_SIZE) {
        throw new RuntimeException('Schema file is too large to manage here.', 413);
    }

    $content = file_get_contents($absolutePath);
    if ($content === false) {
        throw new RuntimeException('Schema file could not be read.', 500);
    }

    return vcAmtsNormalizeRawCode($content);
}

function vcAmtsNormalizeSchemaMarkup(string $value): string
{
    $value = vcAmtsNormalizeRawCode($value);
    if ($value === '') {
        throw new RuntimeException('Schema markup is required.', 422);
    }

    if (stripos($value, '<?') !== false) {
        throw new RuntimeException('Schema markup cannot contain PHP tags.', 422);
    }

    return $value;
}

function vcAmtsNormalizeRawCode(string $value): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", $value);
    $value = rtrim($value);

    return $value === '' ? '' : $value . PHP_EOL;
}

function vcAmtsNormalizeStatus(string $value): string
{
    return strtolower(trim($value)) === 'locked' ? 'locked' : 'unlocked';
}

function vcAmtsSafeFileName(string $value): string
{
    return trim(str_replace(array('\\', '/', "\0"), '', $value));
}
function loadGlobalSchema(string $projectRoot): string
{
    $file = $projectRoot . '/vc-includes/shm/glb-shm.php';

    if (!file_exists($file)) {
        return '';
    }

    return file_get_contents($file);
}

function saveGlobalSchema(string $projectRoot): array
{
    $payload = vcAmtsPayload();

    $content = (string)($payload['content'] ?? '');

    $file = $projectRoot . '/vc-includes/shm/glb-shm.php';

    file_put_contents($file, $content);

    return [
        'content' => $content
    ];
}
?>
