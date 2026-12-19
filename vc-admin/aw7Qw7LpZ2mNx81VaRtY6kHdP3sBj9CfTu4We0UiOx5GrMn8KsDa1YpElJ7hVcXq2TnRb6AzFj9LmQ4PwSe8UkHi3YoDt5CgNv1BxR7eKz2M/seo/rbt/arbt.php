<?php
declare(strict_types=1);

const VC_ARBT_FILE_MAX_SIZE = 262144;

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcArbtAdminRoot = realpath(dirname(__DIR__, 2));
$vcArbtProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcArbtAdminRoot === false || $vcArbtProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcArbtSessionBootstrap = $vcArbtProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcArbtSessionBootstrap)) {
    require_once $vcArbtSessionBootstrap;
}

require_once $vcArbtProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';

$vcArbtAction = trim((string) ($_GET['action'] ?? ''));

if ($vcArbtAction !== '') {
    try {
        switch ($vcArbtAction) {
            case 'load':
                vc_json_response(
                    array(
                        'ok' => true,
                        'data' => vcArbtLoadPayload($vcArbtProjectRoot),
                    )
                );
                break;

            case 'create_default':
                vcArbtRequirePost();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'robots.txt created successfully.',
                        'data' => vcArbtCreateDefaultPayload($vcArbtProjectRoot),
                    )
                );
                break;

            case 'save_code':
                vcArbtRequirePost();
                $vcArbtPayload = vcArbtPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'robots.txt code updated successfully.',
                        'data' => vcArbtSaveCodePayload($vcArbtProjectRoot, $vcArbtPayload),
                    )
                );
                break;

            case 'save_form':
                vcArbtRequirePost();
                $vcArbtPayload = vcArbtPayload();
                vc_json_response(
                    array(
                        'ok' => true,
                        'message' => 'robots.txt rules updated successfully.',
                        'data' => vcArbtSaveFormPayload($vcArbtProjectRoot, $vcArbtPayload),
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
    .vcArbtPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.12) 0, rgba(14, 165, 233, 0) 26%),
        radial-gradient(circle at bottom right, rgba(249, 115, 22, 0.08) 0, rgba(249, 115, 22, 0) 22%),
        linear-gradient(180deg, #f5f8fd 0%, #ecf3fb 100%);
    }

    .vcArbtShell {
      display: grid;
      gap: 18px;
    }

    .vcArbtTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 18px;
      flex-wrap: wrap;
    }

    .vcArbtTitle {
      margin: 10px 0 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.12;
    }

    .vcArbtCopy {
      margin: 8px 0 0;
      max-width: 86ch;
      color: #64748b;
      font-size: 13px;
      line-height: 1.7;
    }

    .vcArbtToolbar {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcArbtBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 42px;
      padding: 0 16px;
      border-radius: 14px;
      border: 1px solid #d7e2ee;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      font-weight: 600;
      line-height: 1;
      text-decoration: none;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
      transition: 0.18s ease;
      outline: none;
    }

    .vcArbtBtn:hover {
      border-color: rgba(14, 116, 144, 0.24);
      box-shadow: 0 14px 28px rgba(15, 23, 42, 0.09);
      color: #0f172a;
      text-decoration: none;
    }

    .vcArbtBtn.btn-primary,
    .vcArbtBtn.btn-success,
    .vcArbtBtn.btn-danger,
    .vcArbtBtn.btn-info,
    .vcArbtBtn.btn-warning {
      border-color: transparent;
    }

    .vcArbtBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcArbtBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcArbtBtn.btn-danger {
      background: #dc3545;
      color: #ffffff;
    }

    .vcArbtBtn.btn-info {
      background: #0ea5e9;
      color: #ffffff;
    }

    .vcArbtBtn.btn-warning {
      background: #f59e0b;
      color: #0f172a;
    }

    .vcArbtBtn.btn-primary:hover,
    .vcArbtBtn.btn-success:hover,
    .vcArbtBtn.btn-danger:hover,
    .vcArbtBtn.btn-info:hover {
      color: #ffffff;
    }

    .vcArbtBtn.btn-warning:hover {
      color: #0f172a;
    }

    .vcArbtBtn[disabled],
    .vcArbtBtn.is-disabled {
      opacity: 0.55;
      cursor: not-allowed;
      pointer-events: none;
      box-shadow: none;
    }

    .vcArbtBtnIcon {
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

    .vcArbtNotice {
      display: none;
      padding: 14px 16px;
      border-radius: 16px;
      font-size: 13px;
      font-weight: 600;
      line-height: 1.55;
    }

    .vcArbtNotice.is-visible {
      display: block;
    }

    .vcArbtNotice.is-info {
      background: rgba(14, 165, 233, 0.12);
      border: 1px solid rgba(14, 165, 233, 0.18);
      color: #075985;
    }

    .vcArbtNotice.is-success {
      background: rgba(34, 197, 94, 0.12);
      border: 1px solid rgba(34, 197, 94, 0.18);
      color: #166534;
    }

    .vcArbtNotice.is-warning {
      background: rgba(245, 158, 11, 0.14);
      border: 1px solid rgba(245, 158, 11, 0.18);
      color: #92400e;
    }

    .vcArbtNotice.is-danger {
      background: rgba(239, 68, 68, 0.12);
      border: 1px solid rgba(239, 68, 68, 0.18);
      color: #991b1b;
    }

    .vcArbtStats {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 16px;
    }

    .vcArbtStatCard,
    .vcArbtPanel,
    .vcArbtSubPanel {
      border: 1px solid #dde6f0;
      border-radius: 22px;
      background: rgba(255, 255, 255, 0.96);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
    }

    .vcArbtStatCard {
      padding: 18px;
      display: grid;
      gap: 8px;
    }

    .vcArbtStatLabel {
      margin: 0;
      color: #64748b;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcArbtStatValue {
      margin: 0;
      color: #0f172a;
      font-size: 22px;
      font-weight: 700;
      line-height: 1.1;
    }

    .vcArbtStatMeta {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.6;
    }

    .vcArbtMain {
      display: grid;
      grid-template-columns: minmax(0, 1.5fr) minmax(320px, 0.9fr);
      gap: 18px;
      align-items: start;
    }

    .vcArbtPanel {
      padding: 18px;
      display: grid;
      gap: 18px;
    }

    .vcArbtPanelHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .vcArbtPanelTitle {
      margin: 0;
      color: #0f172a;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.2;
    }

    .vcArbtPanelCopy {
      margin: 6px 0 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.65;
      max-width: 76ch;
    }

    .vcArbtModeSwitch {
      display: inline-flex;
      gap: 8px;
      padding: 6px;
      border-radius: 999px;
      background: #eff6ff;
      border: 1px solid #d9e9fb;
    }

    .vcArbtModeBtn {
      min-height: 36px;
      padding: 0 14px;
      border-radius: 999px;
      border: none;
      background: transparent;
      color: #0f172a;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.02em;
      transition: 0.18s ease;
    }

    .vcArbtModeBtn.is-active {
      background: #0f172a;
      color: #ffffff;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
    }

    .vcArbtEditorMode {
      display: none;
      gap: 16px;
    }

    .vcArbtEditorMode.is-active {
      display: grid;
    }

    .vcArbtFormGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }

    .vcArbtFieldGroup {
      display: grid;
      gap: 8px;
    }

    .vcArbtFieldGroup.is-full {
      grid-column: 1 / -1;
    }

    .vcArbtLabel {
      color: #0f172a;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcArbtHint {
      margin: 0;
      color: #64748b;
      font-size: 11px;
      line-height: 1.55;
    }

    .vcArbtInput,
    .vcArbtTextarea {
      width: 100%;
      border-radius: 14px;
      border: 1px solid #d6e1ec;
      background: #fbfdff;
      color: #0f172a;
      font-size: 13px;
      padding: 12px 14px;
      outline: none;
      transition: 0.18s ease;
    }

    .vcArbtInput:focus,
    .vcArbtTextarea:focus,
    .vcArbtCodeArea:focus {
      border-color: #0ea5e9;
      box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
    }

    .vcArbtTextarea {
      min-height: 110px;
      resize: vertical;
      line-height: 1.65;
    }

    .vcArbtCodeArea {
      width: 100%;
      min-height: 580px;
      border-radius: 18px;
      border: 1px solid #0f172a;
      background: #0f172a;
      color: #dbeafe;
      padding: 18px;
      font: 13px/1.75 Consolas, Monaco, monospace;
      white-space: pre;
      outline: none;
      resize: vertical;
    }

    .vcArbtGroupList {
      display: grid;
      gap: 14px;
    }

    .vcArbtGroupCard {
      border: 1px solid #e2e8f0;
      border-radius: 20px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
      padding: 16px;
      display: grid;
      gap: 14px;
    }

    .vcArbtGroupHead {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }

    .vcArbtGroupTitle {
      margin: 0;
      color: #0f172a;
      font-size: 15px;
      font-weight: 700;
      line-height: 1.3;
    }

    .vcArbtGroupMeta {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.55;
    }

    .vcArbtGroupGrid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .vcArbtGroupGrid .vcArbtFieldGroup.is-full {
      grid-column: 1 / -1;
    }

    .vcArbtSubPanel {
      padding: 18px;
      display: grid;
      gap: 14px;
    }

    .vcArbtPreview {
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

    .vcArbtBadgeRow {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .vcArbtBadge {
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

    .vcArbtBadge.is-success {
      background: rgba(34, 197, 94, 0.12);
      color: #15803d;
    }

    .vcArbtBadge.is-warning {
      background: rgba(245, 158, 11, 0.16);
      color: #b45309;
    }

    .vcArbtBadge.is-danger {
      background: rgba(239, 68, 68, 0.12);
      color: #b91c1c;
    }

    .vcArbtCheckList {
      display: grid;
      gap: 10px;
    }

    .vcArbtCheckRow {
      display: grid;
      gap: 8px;
      padding: 12px 14px;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
    }

    .vcArbtCheckTop {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }

    .vcArbtCheckLabel {
      color: #0f172a;
      font-size: 13px;
      font-weight: 700;
    }

    .vcArbtCheckText {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.6;
      word-break: break-word;
    }

    .vcArbtPanelFoot {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      padding-top: 2px;
    }

    .vcArbtFootMeta {
      color: #64748b;
      font-size: 12px;
      line-height: 1.6;
    }

    .vcArbtFootActions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcArbtEmpty {
      margin: 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.7;
    }

    @media (max-width: 1299px) {
      .vcArbtStats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .vcArbtMain {
        grid-template-columns: minmax(0, 1fr);
      }
    }

    @media (max-width: 767px) {
      .vcArbtStats,
      .vcArbtFormGrid,
      .vcArbtGroupGrid {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcArbtToolbar,
      .vcArbtPanelFoot,
      .vcArbtFootActions {
        width: 100%;
      }

      .vcArbtBtn {
        width: 100%;
      }

      .vcArbtModeSwitch {
        width: 100%;
        justify-content: stretch;
      }

      .vcArbtModeBtn {
        flex: 1 1 0;
      }
    }
  </style>
  <style>
    .vcArbtPage {
      --vcArbtText: #0f172a;
      --vcArbtMuted: #52637c;
      --vcArbtBorder: #dbe6f1;
      --vcArbtSurface: rgba(255, 255, 255, 0.98);
      --vcArbtSurfaceSoft: #f7fbff;
      --vcArbtAccent: #0f766e;
      --vcArbtAccentSoft: rgba(15, 118, 110, 0.10);
      --vcArbtShadow: 0 22px 54px rgba(15, 23, 42, 0.06);
    }

    .vcArbtPage,
    .vcArbtPage input,
    .vcArbtPage textarea,
    .vcArbtPage button,
    .vcArbtPage a {
      font-family: inherit;
    }

    .vcArbtPage code {
      display: inline;
      min-height: auto;
      padding: 0;
      border-radius: 0;
      background: transparent;
      color: inherit;
      font-size: inherit;
      font-weight: inherit;
      text-decoration: none;
      box-shadow: none;
    }

    .vcArbtShell {
      gap: 20px;
    }

    .vcArbtHero {
      padding: 28px 30px;
      border: 1px solid var(--vcArbtBorder);
      border-radius: 30px;
      background:
        radial-gradient(circle at top right, rgba(14, 165, 233, 0.14) 0, rgba(14, 165, 233, 0) 28%),
        linear-gradient(135deg, #ffffff 0%, #f9fbff 54%, #eef6ff 100%);
      box-shadow: var(--vcArbtShadow);
      align-items: center;
    }

    .vcArbtHeroContent {
      display: grid;
      gap: 12px;
      max-width: 72ch;
    }

    .vcArbtHeroEyebrow,
    .vcArbtSectionEyebrow {
      margin: 0;
      color: #0f766e;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.12em;
      text-transform: uppercase;
    }

    .vcArbtTitle {
      margin: 0;
      color: var(--vcArbtText);
      font-size: 34px;
      font-weight: 800;
      letter-spacing: -0.03em;
      line-height: 1;
    }

    .vcArbtCopy {
      margin: 0;
      max-width: 60ch;
      color: var(--vcArbtMuted);
      font-size: 14px;
      line-height: 1.8;
    }

    .vcArbtHeroTags {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcArbtHeroTag {
      display: inline-flex;
      align-items: center;
      min-height: 30px;
      padding: 0 12px;
      border-radius: 999px;
      background: rgba(15, 118, 110, 0.08);
      border: 1px solid rgba(15, 118, 110, 0.12);
      color: #115e59;
      font-size: 12px;
      font-weight: 700;
    }

    .vcArbtHeroActions {
      display: flex;
      align-items: flex-start;
      justify-content: flex-end;
      flex: 1 1 320px;
    }

    .vcArbtToolbar {
      justify-content: flex-end;
    }

    .vcArbtBtn {
      min-height: 44px;
      padding: 0 18px;
      border-radius: 16px;
      border-color: #d8e3ee;
      box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
      font-weight: 700;
    }

    .vcArbtBtn.btn-info {
      background: linear-gradient(135deg, #38bdf8 0%, #0ea5e9 100%);
    }

    .vcArbtBtn.btn-warning {
      background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    }

    .vcArbtBtn.btn-success {
      background: linear-gradient(135deg, #22c55e 0%, #15803d 100%);
    }

    .vcArbtBtn.btn-danger {
      background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
    }

    .vcArbtNotice {
      border-radius: 18px;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
    }

    .vcArbtStats {
      gap: 14px;
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .vcArbtStatCard {
      position: relative;
      padding: 20px 20px 18px;
      gap: 10px;
      border-radius: 24px;
      border: 1px solid var(--vcArbtBorder);
      background: var(--vcArbtSurface);
      box-shadow: 0 18px 40px rgba(15, 23, 42, 0.05);
      overflow: hidden;
    }

    .vcArbtStatCard::before {
      content: "";
      position: absolute;
      inset: 0 auto auto 0;
      width: 100%;
      height: 4px;
      background: linear-gradient(90deg, #0ea5e9 0%, #10b981 100%);
      opacity: 0.95;
    }

    .vcArbtStatCard--groups::before {
      background: linear-gradient(90deg, #6366f1 0%, #3b82f6 100%);
    }

    .vcArbtStatCard--sitemaps::before {
      background: linear-gradient(90deg, #f59e0b 0%, #ef4444 100%);
    }

    .vcArbtStatCard--updated::before {
      background: linear-gradient(90deg, #0f172a 0%, #475569 100%);
    }

    .vcArbtStatLabel {
      color: #6b7a90;
      font-size: 10px;
      font-weight: 800;
      letter-spacing: 0.12em;
    }

    .vcArbtStatValue {
      font-size: 30px;
      font-weight: 800;
      letter-spacing: -0.04em;
    }

    .vcArbtStatMeta {
      color: var(--vcArbtMuted);
      font-size: 12px;
      line-height: 1.7;
    }

    .vcArbtMain {
      grid-template-columns: minmax(0, 1.7fr) minmax(360px, 0.9fr);
      gap: 20px;
    }

    .vcArbtPanel,
    .vcArbtSubPanel {
      border-color: var(--vcArbtBorder);
      border-radius: 30px;
      background: var(--vcArbtSurface);
      box-shadow: var(--vcArbtShadow);
    }

    .vcArbtPanel {
      padding: 26px;
      gap: 20px;
    }

    .vcArbtPanelHead {
      align-items: center;
    }

    .vcArbtPanelHead--section {
      align-items: flex-start;
    }

    .vcArbtPanelTitle,
    .vcArbtSectionTitle {
      margin: 0;
      color: var(--vcArbtText);
      font-size: 24px;
      font-weight: 800;
      letter-spacing: -0.03em;
      line-height: 1.1;
    }

    .vcArbtPanelCopy,
    .vcArbtSectionCopy {
      margin: 6px 0 0;
      color: var(--vcArbtMuted);
      font-size: 13px;
      line-height: 1.75;
      max-width: 60ch;
    }

    .vcArbtModeSwitch {
      padding: 6px;
      background: #edf4ff;
      border-color: #d8e6fb;
      box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.7);
    }

    .vcArbtModeBtn {
      min-height: 42px;
      padding: 0 18px;
      color: #334155;
      font-size: 13px;
    }

    .vcArbtModeBtn.is-active {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      box-shadow: 0 12px 24px rgba(15, 23, 42, 0.18);
    }

    .vcArbtEditorMode {
      gap: 18px;
    }

    .vcArbtSectionCard {
      display: grid;
      gap: 18px;
      padding: 22px;
      border-radius: 26px;
      border: 1px solid #e1eaf4;
      background:
        linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
    }

    .vcArbtSectionCard--code {
      background:
        linear-gradient(180deg, #ffffff 0%, #f9fcff 100%);
    }

    .vcArbtSectionHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }

    .vcArbtFormGrid,
    .vcArbtGroupGrid {
      gap: 18px;
    }

    .vcArbtFieldGroup {
      gap: 10px;
    }

    .vcArbtLabel {
      color: #10213c;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.12em;
    }

    .vcArbtHint {
      color: #6b7a90;
      font-size: 12px;
      line-height: 1.65;
    }

    .vcArbtInput,
    .vcArbtTextarea {
      border-radius: 18px;
      border-color: #d5e2ef;
      background: #ffffff;
      box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.02);
      color: var(--vcArbtText);
      font-size: 14px;
      padding: 14px 16px;
    }

    .vcArbtTextarea {
      min-height: 132px;
    }

    .vcArbtCodeArea {
      min-height: 620px;
      border-radius: 24px;
      border-color: #0b1220;
      box-shadow: 0 18px 34px rgba(15, 23, 42, 0.14);
    }

    .vcArbtGroupList {
      gap: 16px;
    }

    .vcArbtGroupCard {
      gap: 16px;
      padding: 20px;
      border-radius: 24px;
      border: 1px solid #dbe7f3;
      background:
        linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
      box-shadow: 0 12px 28px rgba(15, 23, 42, 0.04);
      position: relative;
      overflow: hidden;
    }

    .vcArbtGroupCard::before {
      content: "";
      position: absolute;
      top: 0;
      left: 20px;
      width: 72px;
      height: 4px;
      border-radius: 999px;
      background: linear-gradient(90deg, #0ea5e9 0%, #14b8a6 100%);
    }

    .vcArbtGroupHead {
      align-items: flex-start;
    }

    .vcArbtGroupTitle {
      font-size: 20px;
      font-weight: 800;
      letter-spacing: -0.03em;
    }

    .vcArbtGroupMeta {
      margin-top: 8px;
      color: var(--vcArbtMuted);
      font-size: 12px;
      line-height: 1.7;
    }

    .vcArbtAside {
      display: grid;
      gap: 18px;
      align-self: start;
      position: sticky;
      top: 88px;
    }

    .vcArbtSubPanel {
      padding: 22px;
      gap: 16px;
    }

    .vcArbtPreview {
      min-height: 360px;
      border-radius: 22px;
      border-color: #111827;
      background:
        linear-gradient(180deg, #111827 0%, #0f172a 100%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
    }

    .vcArbtBadgeRow {
      gap: 10px;
    }

    .vcArbtBadge {
      min-height: 28px;
      padding: 0 12px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 800;
    }

    .vcArbtCheckList {
      gap: 12px;
    }

    .vcArbtCheckRow {
      gap: 10px;
      padding: 14px 16px;
      border-radius: 18px;
      border-color: #e0e9f2;
      background: #fbfdff;
    }

    .vcArbtCheckLabel {
      font-size: 14px;
      font-weight: 800;
    }

    .vcArbtCheckText {
      color: var(--vcArbtMuted);
      line-height: 1.7;
    }

    .vcArbtPanelFoot {
      padding-top: 4px;
      border-top: 1px solid #e7edf5;
    }

    .vcArbtFootMeta {
      max-width: 58ch;
      color: var(--vcArbtMuted);
    }

    .vcArbtEmpty {
      padding: 18px;
      border-radius: 18px;
      background: #f8fbff;
      border: 1px dashed #d7e4ef;
    }

    @media (max-width: 1299px) {
      .vcArbtMain {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcArbtAside {
        position: static;
      }
    }

    @media (max-width: 899px) {
      .vcArbtStats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .vcArbtHero {
        padding: 24px;
      }

      .vcArbtTitle {
        font-size: 28px;
      }
    }

    @media (max-width: 767px) {
      .vcArbtStats,
      .vcArbtFormGrid,
      .vcArbtGroupGrid {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcArbtHero {
        padding: 22px 18px;
      }

      .vcArbtPanel,
      .vcArbtSubPanel,
      .vcArbtSectionCard,
      .vcArbtStatCard {
        padding: 18px;
      }

      .vcArbtTitle {
        font-size: 24px;
      }

      .vcArbtToolbar,
      .vcArbtHeroActions,
      .vcArbtFootActions {
        width: 100%;
      }

      .vcArbtToolbar {
        justify-content: stretch;
      }
    }

    .vcArbtPage,
    .vcArbtPage input,
    .vcArbtPage textarea,
    .vcArbtPage button,
    .vcArbtPage a {
      font-family: inherit;
    }

    .vcArbtPage code {
      display: inline;
      min-height: auto;
      padding: 0;
      border-radius: 0;
      background: transparent;
      color: inherit;
      font-size: inherit;
      font-weight: inherit;
      box-shadow: none;
    }

    .vcArbtHero {
      padding: 18px 20px;
      border-radius: 20px;
      background: #ffffff;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
    }

    .vcArbtHeroContent {
      gap: 6px;
      max-width: none;
    }

    .vcArbtTitle,
    .vcArbtPanelTitle,
    .vcArbtSectionTitle {
      font-size: 18px;
      font-weight: 700;
      letter-spacing: 0;
      line-height: 1.25;
    }

    .vcArbtTitle {
      margin: 0;
    }

    .vcArbtGroupTitle {
      font-size: 15px;
      font-weight: 700;
      letter-spacing: 0;
    }

    .vcArbtSectionCopy,
    .vcArbtGroupMeta,
    .vcArbtHint,
    .vcArbtFootMeta {
      color: #64748b;
      font-size: 11px;
      line-height: 1.65;
    }

    .vcArbtBtn,
    .vcArbtModeBtn,
    .vcArbtBadge {
      font-weight: 600;
    }

    .vcArbtBtn {
      min-height: 40px;
      font-size: 13px;
    }

    .vcArbtModeBtn {
      min-height: 36px;
      font-size: 12px;
    }

    .vcArbtLabel {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
    }

    .vcArbtInput,
    .vcArbtTextarea,
    .vcArbtCodeArea {
      font-size: 13px;
    }

    .vcArbtTextarea {
      min-height: 120px;
    }

    .vcArbtSectionCard,
    .vcArbtPanel,
    .vcArbtSubPanel,
    .vcArbtGroupCard {
      border-radius: 20px;
    }

    .vcArbtPanel,
    .vcArbtSubPanel {
      padding: 18px;
    }

    .vcArbtSectionCard {
      padding: 16px;
      gap: 14px;
    }

    .vcArbtGroupCard {
      padding: 16px;
      gap: 14px;
    }

    .vcArbtGroupCard::before {
      left: 16px;
      width: 56px;
    }

    .vcArbtAside {
      gap: 0;
      position: static;
    }

    .vcArbtPreview {
      min-height: 320px;
      border-radius: 16px;
    }

    .vcArbtSwalPopup {
      width: min(24rem, calc(100vw - 24px));
      border-radius: 18px;
      padding: 1.1rem;
    }

    .vcArbtSwalTitle {
      font-size: 18px;
      line-height: 1.3;
      font-weight: 700;
    }

    .vcArbtSwalText {
      font-size: 13px;
      line-height: 1.6;
    }

    .vcArbtSwalBtn {
      min-width: 100px;
      min-height: 40px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      margin: 0 4px;
    }
  </style>
</head>

<body class="vcArbtPage">
  <div class="container-scroller">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper"><br>
          <div class="vcArbtShell">
            <div class="vcArbtTop vcArbtHero">
              <div class="vcArbtHeroContent">
                <h1 class="vcArbtTitle">Robots Manager</h1>
              </div>

              <div class="vcArbtHeroActions">
                <div class="vcArbtToolbar">
                <a href="#" target="_blank" rel="noopener" class="vcArbtBtn btn btn-info is-disabled" id="vcArbtViewBtn" aria-disabled="true">
                  <svg viewBox="0 0 24 24" class="vcArbtBtnIcon" aria-hidden="true">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  View Live
                </a>
                <button type="button" class="vcArbtBtn btn btn-warning" id="vcArbtCreateBtn">
                  <svg viewBox="0 0 24 24" class="vcArbtBtnIcon" aria-hidden="true">
                    <path d="M12 5v14"></path>
                    <path d="M5 12h14"></path>
                  </svg>
                  Create Default
                </button>
                <button type="button" class="vcArbtBtn" id="vcArbtReloadBtn">
                  <svg viewBox="0 0 24 24" class="vcArbtBtnIcon" aria-hidden="true">
                    <path d="M3 7v6h6"></path>
                    <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                  </svg>
                  Reload
                </button>
                </div>
              </div>
            </div>

            <section class="vcArbtMain">
              <div class="vcArbtPanel vcArbtPanel--editor">
                <div class="vcArbtPanelHead">
                  <div>
                    <h2 class="vcArbtPanelTitle">Editor</h2>
                  </div>

                  <div class="vcArbtModeSwitch" role="tablist" aria-label="Editor mode">
                    <button type="button" class="vcArbtModeBtn is-active" id="vcArbtModeFormBtn" data-mode="form" role="tab" aria-selected="true">Form Builder</button>
                    <button type="button" class="vcArbtModeBtn" id="vcArbtModeCodeBtn" data-mode="code" role="tab" aria-selected="false">Raw Code</button>
                  </div>
                </div>

                <div class="vcArbtEditorMode is-active" id="vcArbtFormMode">
                  <section class="vcArbtSectionCard">
                    <div class="vcArbtSectionHead">
                      <div>
                        <h3 class="vcArbtSectionTitle">Global Directives</h3>
                        <p class="vcArbtSectionCopy">Set the top-level comments, sitemap URLs, and any global lines that sit outside specific crawler groups.</p>
                      </div>
                    </div>

                    <div class="vcArbtFormGrid">
                      <div class="vcArbtFieldGroup is-full">
                        <label class="vcArbtLabel" for="vcArbtTopComments">Top Comments</label>
                        <textarea class="vcArbtTextarea" id="vcArbtTopComments" rows="4" spellcheck="false" placeholder="Public comments shown at the top of robots.txt"></textarea>
                        <p class="vcArbtHint">Write one comment per line. The builder will prefix each line with <code>#</code>.</p>
                      </div>

                      <div class="vcArbtFieldGroup">
                        <label class="vcArbtLabel" for="vcArbtHostInput">Host Directive</label>
                        <input type="text" class="vcArbtInput" id="vcArbtHostInput" placeholder="example.com" spellcheck="false">
                        <p class="vcArbtHint">Optional. Only use <code>Host:</code> if your SEO policy explicitly needs it.</p>
                      </div>

                      <div class="vcArbtFieldGroup">
                        <label class="vcArbtLabel" for="vcArbtSitemapsInput">Sitemap URLs</label>
                        <textarea class="vcArbtTextarea" id="vcArbtSitemapsInput" rows="4" spellcheck="false" placeholder="https://example.com/sitemap.xml"></textarea>
                        <p class="vcArbtHint">One fully-qualified sitemap URL per line.</p>
                      </div>

                      <div class="vcArbtFieldGroup is-full">
                        <label class="vcArbtLabel" for="vcArbtGlobalExtras">Global Custom Lines</label>
                        <textarea class="vcArbtTextarea" id="vcArbtGlobalExtras" rows="4" spellcheck="false" placeholder="Custom directives or comments that should stay outside user-agent groups"></textarea>
                        <p class="vcArbtHint">Use this block for preserved lines that do not belong to a specific crawler rule group.</p>
                      </div>
                    </div>
                  </section>

                  <section class="vcArbtSectionCard">
                    <div class="vcArbtPanelHead vcArbtPanelHead--section">
                      <div>
                        <h3 class="vcArbtSectionTitle">Crawler Rule Groups</h3>
                        <p class="vcArbtSectionCopy">Create separate policies for <code>*</code>, <code>Googlebot</code>, <code>Bingbot</code>, or any crawler that needs a dedicated rule set.</p>
                      </div>

                      <button type="button" class="vcArbtBtn btn btn-primary" id="vcArbtAddGroupBtn">
                        <svg viewBox="0 0 24 24" class="vcArbtBtnIcon" aria-hidden="true">
                          <path d="M12 5v14"></path>
                          <path d="M5 12h14"></path>
                        </svg>
                        Add Group
                      </button>
                    </div>

                    <div class="vcArbtGroupList" id="vcArbtGroupList">
                      <p class="vcArbtEmpty">Loading rule groups...</p>
                    </div>
                  </section>
                </div>

                <div class="vcArbtEditorMode" id="vcArbtCodeMode">
                  <section class="vcArbtSectionCard vcArbtSectionCard--code">
                    <div class="vcArbtSectionHead">
                      <div>
                        <h3 class="vcArbtSectionTitle">Exact File Editor</h3>
                        <p class="vcArbtSectionCopy">Use raw code mode when you want to control the file exactly as it will be written to the root <code>robots.txt</code>.</p>
                      </div>
                    </div>

                    <div class="vcArbtFieldGroup">
                      <label class="vcArbtLabel" for="vcArbtCodeInput">robots.txt Code</label>
                      <textarea class="vcArbtCodeArea" id="vcArbtCodeInput" spellcheck="false"></textarea>
                      <p class="vcArbtHint">This editor writes the raw file exactly as shown, including manual comments, spacing, and custom directives.</p>
                    </div>
                  </section>
                </div>

                <div class="vcArbtPanelFoot">
                  <div class="vcArbtFootMeta" id="vcArbtModeMeta">Form mode saves a generated <code>robots.txt</code> file from the structured fields shown above.</div>
                  <div class="vcArbtFootActions">
                    <button type="button" class="vcArbtBtn btn btn-danger" id="vcArbtResetBtn">
                      <svg viewBox="0 0 24 24" class="vcArbtBtnIcon" aria-hidden="true">
                        <path d="M3 7v6h6"></path>
                        <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                      </svg>
                      Reset
                    </button>
                    <button type="button" class="vcArbtBtn btn btn-success" id="vcArbtSaveBtn">
                      <svg viewBox="0 0 24 24" class="vcArbtBtnIcon" aria-hidden="true">
                        <path d="M15.2 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7.8L15.2 3Z"></path>
                        <path d="M17 21v-8H7v8"></path>
                        <path d="M7 3v5h8"></path>
                      </svg>
                      Save Robots
                    </button>
                  </div>
                </div>
              </div>

              <aside class="vcArbtAside">
                <div class="vcArbtSubPanel vcArbtSubPanel--preview">
                  <div class="vcArbtSectionHead">
                    <div>
                      <h2 class="vcArbtSectionTitle">Live File Preview</h2>
                      <p class="vcArbtSectionCopy">This panel shows the exact content that will be saved to the project root <code>robots.txt</code> file.</p>
                    </div>
                  </div>
                  <pre class="vcArbtPreview" id="vcArbtPreview">Loading preview...</pre>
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
      const viewButton = document.getElementById('vcArbtViewBtn');
      const createButton = document.getElementById('vcArbtCreateBtn');
      const reloadButton = document.getElementById('vcArbtReloadBtn');
      const resetButton = document.getElementById('vcArbtResetBtn');
      const saveButton = document.getElementById('vcArbtSaveBtn');
      const modeFormButton = document.getElementById('vcArbtModeFormBtn');
      const modeCodeButton = document.getElementById('vcArbtModeCodeBtn');
      const formMode = document.getElementById('vcArbtFormMode');
      const codeMode = document.getElementById('vcArbtCodeMode');
      const topCommentsInput = document.getElementById('vcArbtTopComments');
      const hostInput = document.getElementById('vcArbtHostInput');
      const sitemapsInput = document.getElementById('vcArbtSitemapsInput');
      const globalExtrasInput = document.getElementById('vcArbtGlobalExtras');
      const groupList = document.getElementById('vcArbtGroupList');
      const addGroupButton = document.getElementById('vcArbtAddGroupBtn');
      const codeInput = document.getElementById('vcArbtCodeInput');
      const preview = document.getElementById('vcArbtPreview');
      const modeMeta = document.getElementById('vcArbtModeMeta');

      const state = {
        loading: false,
        saving: false,
        fileExists: false,
        liveUrl: '',
        absolutePath: '',
        mode: 'form',
        rawCode: '',
        snapshotRawCode: '',
        form: null,
        snapshotForm: '',
        lastSavedAt: '',
        nextGroupId: 1
      };

      function normalizeNewlines(value) {
        return String(value || '').replace(/\r\n?/g, '\n');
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

      function swalBase(options) {
        if (!window.Swal || typeof window.Swal.fire !== 'function') {
          return Promise.resolve({ isConfirmed: false });
        }

        return window.Swal.fire(Object.assign({
          width: '24rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcArbtSwalPopup',
            title: 'vcArbtSwalTitle',
            htmlContainer: 'vcArbtSwalText',
            confirmButton: 'vcArbtSwalBtn',
            cancelButton: 'vcArbtSwalBtn'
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
          confirmButtonText: 'OK',
          allowOutsideClick: true,
          confirmButtonColor: tone === 'is-danger' ? '#dc2626' : '#0d6efd'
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
          focusCancel: true,
          confirmButtonColor: tone === 'error' ? '#dc2626' : '#0d6efd',
          cancelButtonColor: '#64748b'
        }).then(function (result) {
          return !!(result && result.isConfirmed);
        });
      }

      function setNotice(message, tone) {
        return showSwal(message, tone || 'is-info');
      }

      function clearNotice() {
        return;
      }

      function trimTextareaLines(value) {
        return normalizeNewlines(value)
          .split('\n')
          .map(function (line) {
            return line.trim();
          })
          .filter(function (line) {
            return line !== '';
          });
      }

      function createEmptyGroup() {
        const id = 'group-' + state.nextGroupId;
        state.nextGroupId += 1;

        return {
          id: id,
          notes: '',
          agents: '*',
          allow: '',
          disallow: '',
          crawl_delay: '',
          extras: ''
        };
      }

      function ensureFormShape(form) {
        const safe = Object.assign({
          top_comments: '',
          host: '',
          sitemaps: '',
          global_extras: '',
          groups: []
        }, form || {});

        const groups = Array.isArray(safe.groups) ? safe.groups.map(function (group) {
          const id = group && group.id ? String(group.id) : 'group-' + state.nextGroupId++;
          return {
            id: id,
            notes: String(group && group.notes ? group.notes : ''),
            agents: String(group && group.agents ? group.agents : ''),
            allow: String(group && group.allow ? group.allow : ''),
            disallow: String(group && group.disallow ? group.disallow : ''),
            crawl_delay: String(group && group.crawl_delay ? group.crawl_delay : ''),
            extras: String(group && group.extras ? group.extras : '')
          };
        }) : [];

        const maxId = groups.reduce(function (carry, group) {
          const match = String(group.id).match(/(\d+)$/);
          const value = match ? parseInt(match[1], 10) : 0;
          return value > carry ? value : carry;
        }, 0);

        if (maxId >= state.nextGroupId) {
          state.nextGroupId = maxId + 1;
        }

        safe.groups = groups;
        safe.top_comments = String(safe.top_comments || '');
        safe.host = String(safe.host || '');
        safe.sitemaps = String(safe.sitemaps || '');
        safe.global_extras = String(safe.global_extras || '');

        return safe;
      }

      function cloneForm(form) {
        return ensureFormShape(JSON.parse(JSON.stringify(form || ensureFormShape(null))));
      }

      function serializeForm(form) {
        const safe = ensureFormShape(form);
        const normalizedGroups = safe.groups.map(function (group) {
          return {
            id: String(group.id || ''),
            notes: normalizeNewlines(group.notes || ''),
            agents: normalizeNewlines(group.agents || ''),
            allow: normalizeNewlines(group.allow || ''),
            disallow: normalizeNewlines(group.disallow || ''),
            crawl_delay: String(group.crawl_delay || '').trim(),
            extras: normalizeNewlines(group.extras || '')
          };
        });

        return JSON.stringify({
          top_comments: normalizeNewlines(safe.top_comments || ''),
          host: String(safe.host || '').trim(),
          sitemaps: normalizeNewlines(safe.sitemaps || ''),
          global_extras: normalizeNewlines(safe.global_extras || ''),
          groups: normalizedGroups
        });
      }

      function normalizeCode(value) {
        const normalized = normalizeNewlines(value).replace(/\s+$/, '');
        return normalized === '' ? '' : normalized + '\n';
      }

      function parseRobotsText(content) {
        const raw = normalizeCode(content || '');
        const lines = raw === '' ? [] : raw.split('\n');
        const form = ensureFormShape({
          top_comments: '',
          host: '',
          sitemaps: '',
          global_extras: '',
          groups: []
        });

        const topComments = [];
        const globalExtras = [];
        const sitemapValues = [];
        let currentGroup = null;
        let currentGroupStarted = false;

        function finalizeGroup() {
          if (!currentGroup) {
            return;
          }

          const normalizedGroup = ensureFormShape({
            groups: [currentGroup]
          }).groups[0];
          form.groups.push(normalizedGroup);
          currentGroup = null;
          currentGroupStarted = false;
        }

        function ensureCurrentGroup() {
          if (!currentGroup) {
            currentGroup = createEmptyGroup();
            currentGroup.agents = '';
            currentGroup.allow = '';
          }

          return currentGroup;
        }

        lines.forEach(function (line, index) {
          const trimmed = line.trim();

          if (trimmed === '') {
            return;
          }

          if (trimmed.charAt(0) === '#') {
            const comment = trimmed.replace(/^#\s?/, '');
            if (!currentGroupStarted && !currentGroup && form.groups.length < 1) {
              topComments.push(comment);
            } else if (currentGroup) {
              currentGroup.notes = normalizeNewlines(currentGroup.notes || '') + (currentGroup.notes ? '\n' : '') + comment;
            } else {
              globalExtras.push(trimmed);
            }
            return;
          }

          const colonIndex = trimmed.indexOf(':');
          if (colonIndex === -1) {
            if (currentGroup) {
              currentGroup.extras = normalizeNewlines(currentGroup.extras || '') + (currentGroup.extras ? '\n' : '') + trimmed;
            } else {
              globalExtras.push(trimmed);
            }
            return;
          }

          const directive = trimmed.slice(0, colonIndex).trim().toLowerCase();
          const value = trimmed.slice(colonIndex + 1).trim();

          if (directive === 'user-agent') {
            if (currentGroup && currentGroupStarted) {
              finalizeGroup();
            }

            const targetGroup = ensureCurrentGroup();
            targetGroup.agents = normalizeNewlines(targetGroup.agents || '') + (targetGroup.agents ? '\n' : '') + value;
            return;
          }

          if (directive === 'allow' || directive === 'disallow' || directive === 'crawl-delay') {
            const targetGroup = ensureCurrentGroup();
            currentGroupStarted = true;

            if (directive === 'allow') {
              targetGroup.allow = normalizeNewlines(targetGroup.allow || '') + (targetGroup.allow ? '\n' : '') + value;
            } else if (directive === 'disallow') {
              targetGroup.disallow = normalizeNewlines(targetGroup.disallow || '') + (targetGroup.disallow ? '\n' : '') + value;
            } else {
              targetGroup.crawl_delay = value;
            }
            return;
          }

          if (directive === 'sitemap') {
            sitemapValues.push(value);
            return;
          }

          if (directive === 'host') {
            form.host = value;
            return;
          }

          if (currentGroup) {
            currentGroupStarted = true;
            currentGroup.extras = normalizeNewlines(currentGroup.extras || '') + (currentGroup.extras ? '\n' : '') + trimmed;
            return;
          }

          globalExtras.push(trimmed);

          if (index === lines.length - 1) {
            finalizeGroup();
          }
        });

        finalizeGroup();

        form.top_comments = topComments.join('\n');
        form.global_extras = globalExtras.join('\n');
        form.sitemaps = sitemapValues.join('\n');

        if (form.groups.length < 1) {
          form.groups.push(createEmptyGroup());
        }

        form.groups = form.groups.map(function (group) {
          if (!group.agents.trim()) {
            group.agents = '*';
          }

          return group;
        });

        return form;
      }

      function buildRobotsText(form) {
        const safe = ensureFormShape(form);
        const output = [];

        trimTextareaLines(safe.top_comments).forEach(function (line) {
          output.push('# ' + line);
        });

        trimTextareaLines(safe.global_extras).forEach(function (line) {
          output.push(line);
        });

        safe.groups.forEach(function (group, index) {
          const agents = trimTextareaLines(group.agents);
          const allow = trimTextareaLines(group.allow);
          const disallow = trimTextareaLines(group.disallow);
          const extras = trimTextareaLines(group.extras);
          const notes = trimTextareaLines(group.notes);

          if (agents.length < 1 && allow.length < 1 && disallow.length < 1 && !String(group.crawl_delay || '').trim() && extras.length < 1 && notes.length < 1) {
            return;
          }

          if (output.length > 0 && output[output.length - 1] !== '') {
            output.push('');
          }

          notes.forEach(function (line) {
            output.push('# ' + line);
          });

          (agents.length > 0 ? agents : ['*']).forEach(function (agent) {
            output.push('User-agent: ' + agent);
          });

          allow.forEach(function (line) {
            output.push('Allow: ' + line);
          });

          disallow.forEach(function (line) {
            output.push('Disallow: ' + line);
          });

          if (String(group.crawl_delay || '').trim() !== '') {
            output.push('Crawl-delay: ' + String(group.crawl_delay).trim());
          }

          extras.forEach(function (line) {
            output.push(line);
          });

          if (index !== safe.groups.length - 1) {
            output.push('');
          }
        });

        if (String(safe.host || '').trim() !== '') {
          if (output.length > 0 && output[output.length - 1] !== '') {
            output.push('');
          }
          output.push('Host: ' + String(safe.host).trim());
        }

        trimTextareaLines(safe.sitemaps).forEach(function (line, index) {
          if (output.length > 0 && output[output.length - 1] !== '' && index === 0) {
            output.push('');
          }
          output.push('Sitemap: ' + line);
        });

        return normalizeCode(output.join('\n').replace(/\n{3,}/g, '\n\n'));
      }

      function analyzeRobotsText(content) {
        const raw = normalizeCode(content || '');
        const form = parseRobotsText(raw);
        const groups = ensureFormShape(form).groups;
        const sitemaps = trimTextareaLines(form.sitemaps);
        const warnings = [];
        const badges = [];
        const duplicateSitemaps = [];
        const seenSitemaps = {};

        sitemaps.forEach(function (entry) {
          const key = entry.toLowerCase();
          if (seenSitemaps[key]) {
            duplicateSitemaps.push(entry);
            return;
          }
          seenSitemaps[key] = true;
        });

        if (state.fileExists) {
          badges.push({ tone: 'is-success', label: 'File exists' });
        } else {
          badges.push({ tone: 'is-warning', label: 'Draft only' });
        }

        if (groups.length > 0) {
          badges.push({ tone: 'is-success', label: groups.length + ' groups' });
        } else {
          badges.push({ tone: 'is-danger', label: 'No groups' });
        }

        if (sitemaps.length > 0) {
          badges.push({ tone: 'is-success', label: sitemaps.length + ' sitemaps' });
        } else {
          badges.push({ tone: 'is-warning', label: 'No sitemap' });
        }

        if (raw.indexOf('<?') !== -1) {
          badges.push({ tone: 'is-danger', label: 'PHP blocked' });
          warnings.push({
            label: 'PHP tags are not allowed',
            detail: 'robots.txt must stay plain text. Remove any PHP opening tags before saving.',
            tone: 'is-danger'
          });
        } else {
          warnings.push({
            label: 'Plain text safety',
            detail: 'The current editor content is plain text and safe to publish as robots.txt.',
            tone: 'is-success'
          });
        }

        if (groups.length < 1) {
          warnings.push({
            label: 'No user-agent group found',
            detail: 'Add at least one group so crawlers know which rules they should follow.',
            tone: 'is-danger'
          });
        } else {
          const emptyAgents = groups.filter(function (group) {
            return trimTextareaLines(group.agents).length < 1;
          }).length;
          warnings.push({
            label: 'Crawler blocks',
            detail: emptyAgents > 0
              ? emptyAgents + ' group(s) do not have a user-agent line yet.'
              : groups.length + ' crawler group(s) are ready in the current editor state.',
            tone: emptyAgents > 0 ? 'is-warning' : 'is-success'
          });
        }

        warnings.push({
          label: 'Allow / Disallow coverage',
          detail: groups.map(function (group) {
            return trimTextareaLines(group.agents).join(', ') + ': '
              + trimTextareaLines(group.allow).length + ' allow / '
              + trimTextareaLines(group.disallow).length + ' disallow';
          }).join(' | ') || 'No rule coverage available yet.',
          tone: groups.length > 0 ? 'is-success' : 'is-warning'
        });

        if (duplicateSitemaps.length > 0) {
          warnings.push({
            label: 'Duplicate sitemap lines',
            detail: 'Repeated sitemap URLs detected: ' + duplicateSitemaps.join(', '),
            tone: 'is-warning'
          });
        } else {
          warnings.push({
            label: 'Sitemap directives',
            detail: sitemaps.length > 0
              ? 'All sitemap entries are unique in the current editor state.'
              : 'No sitemap lines are currently configured.',
            tone: sitemaps.length > 0 ? 'is-success' : 'is-warning'
          });
        }

        warnings.push({
          label: 'File size',
          detail: raw.length + ' characters across ' + (raw === '' ? 0 : raw.trim().split('\n').length) + ' non-empty draft lines.',
          tone: raw.length > 0 ? 'is-success' : 'is-warning'
        });

        return {
          groupCount: groups.length,
          sitemapCount: sitemaps.length,
          lineCount: raw === '' ? 0 : raw.trim().split('\n').length,
          charCount: raw.length,
          badges: badges,
          warnings: warnings
        };
      }

      function readFormInputs() {
        return ensureFormShape({
          top_comments: topCommentsInput.value,
          host: hostInput.value,
          sitemaps: sitemapsInput.value,
          global_extras: globalExtrasInput.value,
          groups: state.form && Array.isArray(state.form.groups) ? state.form.groups.slice() : []
        });
      }

      function syncFormFromInputs() {
        if (!state.form) {
          state.form = ensureFormShape(null);
        }

        state.form.top_comments = topCommentsInput.value;
        state.form.host = hostInput.value;
        state.form.sitemaps = sitemapsInput.value;
        state.form.global_extras = globalExtrasInput.value;
      }

      function populateFormFields() {
        const form = ensureFormShape(state.form);
        topCommentsInput.value = form.top_comments;
        hostInput.value = form.host;
        sitemapsInput.value = form.sitemaps;
        globalExtrasInput.value = form.global_extras;
      }

      function renderGroups() {
        const form = ensureFormShape(state.form);

        if (form.groups.length < 1) {
          groupList.innerHTML = '<p class="vcArbtEmpty">No groups configured yet. Add a user-agent block to start building rules.</p>';
          return;
        }

        groupList.innerHTML = form.groups.map(function (group, index) {
          const agents = trimTextareaLines(group.agents);
          const agentCountLabel = agents.length === 1 ? '1 crawler' : agents.length + ' crawlers';
          return '' +
            '<article class="vcArbtGroupCard" data-group-id="' + escapeHtml(group.id) + '">' +
              '<div class="vcArbtGroupHead">' +
                '<div>' +
                  '<h3 class="vcArbtGroupTitle">Group ' + (index + 1) + '</h3>' +
                  '<p class="vcArbtGroupMeta">' + escapeHtml(agents.length > 0 ? agents.join(', ') : 'No user-agent lines yet') + '</p>' +
                  '<div class="vcArbtBadgeRow"><span class="vcArbtBadge is-success">' + escapeHtml(agentCountLabel) + '</span></div>' +
                '</div>' +
                '<button type="button" class="vcArbtBtn btn btn-danger vcArbtRemoveGroupBtn" data-remove-group="' + escapeHtml(group.id) + '"' + (form.groups.length <= 1 ? ' disabled' : '') + '>' +
                  '<svg viewBox="0 0 24 24" class="vcArbtBtnIcon" aria-hidden="true"><path d="M3 6h18"></path><path d="M8 6V4h8v2"></path><path d="m19 6-1 14H6L5 6"></path></svg>' +
                  'Remove' +
                '</button>' +
              '</div>' +
              '<div class="vcArbtGroupGrid">' +
                '<div class="vcArbtFieldGroup is-full">' +
                  '<label class="vcArbtLabel">Group Comments</label>' +
                  '<textarea class="vcArbtTextarea" rows="3" data-field="notes" data-group-id="' + escapeHtml(group.id) + '" spellcheck="false" placeholder="Optional comment lines for this user-agent block">' + escapeHtml(group.notes) + '</textarea>' +
                '</div>' +
                '<div class="vcArbtFieldGroup">' +
                  '<label class="vcArbtLabel">User-Agents</label>' +
                  '<textarea class="vcArbtTextarea" rows="4" data-field="agents" data-group-id="' + escapeHtml(group.id) + '" spellcheck="false" placeholder="*\nGooglebot">' + escapeHtml(group.agents) + '</textarea>' +
                  '<p class="vcArbtHint">One crawler per line.</p>' +
                '</div>' +
                '<div class="vcArbtFieldGroup">' +
                  '<label class="vcArbtLabel">Allow Paths</label>' +
                  '<textarea class="vcArbtTextarea" rows="4" data-field="allow" data-group-id="' + escapeHtml(group.id) + '" spellcheck="false" placeholder="/">' + escapeHtml(group.allow) + '</textarea>' +
                  '<p class="vcArbtHint">Leave blank if no explicit allow lines are needed.</p>' +
                '</div>' +
                '<div class="vcArbtFieldGroup">' +
                  '<label class="vcArbtLabel">Disallow Paths</label>' +
                  '<textarea class="vcArbtTextarea" rows="4" data-field="disallow" data-group-id="' + escapeHtml(group.id) + '" spellcheck="false" placeholder="/private/">' + escapeHtml(group.disallow) + '</textarea>' +
                '</div>' +
                '<div class="vcArbtFieldGroup">' +
                  '<label class="vcArbtLabel">Crawl Delay</label>' +
                  '<input type="text" class="vcArbtInput" data-field="crawl_delay" data-group-id="' + escapeHtml(group.id) + '" value="' + escapeHtml(group.crawl_delay) + '" placeholder="10">' +
                '</div>' +
                '<div class="vcArbtFieldGroup is-full">' +
                  '<label class="vcArbtLabel">Extra Group Lines</label>' +
                  '<textarea class="vcArbtTextarea" rows="4" data-field="extras" data-group-id="' + escapeHtml(group.id) + '" spellcheck="false" placeholder="Custom directives or preserved lines for this group">' + escapeHtml(group.extras) + '</textarea>' +
                  '<p class="vcArbtHint">Use this for directives the form does not model directly.</p>' +
                '</div>' +
              '</div>' +
            '</article>';
        }).join('');
      }

      function updateGroupField(groupId, field, value) {
        if (!state.form || !Array.isArray(state.form.groups)) {
          return;
        }

        state.form.groups = state.form.groups.map(function (group) {
          if (String(group.id) !== String(groupId)) {
            return group;
          }

          const next = Object.assign({}, group);
          next[field] = value;
          return next;
        });
      }

      function getCurrentCode() {
        if (state.mode === 'form') {
          syncFormFromInputs();
          return buildRobotsText(state.form);
        }

        return normalizeCode(codeInput.value);
      }

      function formIsDirty() {
        syncFormFromInputs();
        return serializeForm(state.form) !== state.snapshotForm;
      }

      function codeIsDirty() {
        return normalizeCode(codeInput.value) !== state.snapshotRawCode;
      }

      function hasUnsavedChanges() {
        return state.mode === 'form' ? formIsDirty() : codeIsDirty();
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
      }

      function renderPreviewAndChecks() {
        const currentCode = getCurrentCode();
        preview.textContent = currentCode === '' ? '# robots.txt preview is empty' : currentCode;

        if (state.mode === 'form') {
          modeMeta.innerHTML = 'Form mode saves a generated <code>robots.txt</code> file from the structured fields shown above.';
        } else {
          modeMeta.innerHTML = 'Code mode saves the raw file exactly as shown in the editor. Switching back to form mode will parse the current code.';
        }

        refreshViewButton();
        refreshButtons();
      }

      function setMode(nextMode) {
        const targetMode = nextMode === 'code' ? 'code' : 'form';
        if (state.mode === targetMode) {
          return;
        }

        if (targetMode === 'code') {
          syncFormFromInputs();
          state.rawCode = buildRobotsText(state.form);
          codeInput.value = state.rawCode;
        } else {
          state.rawCode = normalizeCode(codeInput.value);
          state.form = parseRobotsText(state.rawCode);
          populateFormFields();
          renderGroups();
        }

        state.mode = targetMode;
        modeFormButton.classList.toggle('is-active', targetMode === 'form');
        modeCodeButton.classList.toggle('is-active', targetMode === 'code');
        modeFormButton.setAttribute('aria-selected', targetMode === 'form' ? 'true' : 'false');
        modeCodeButton.setAttribute('aria-selected', targetMode === 'code' ? 'true' : 'false');
        formMode.classList.toggle('is-active', targetMode === 'form');
        codeMode.classList.toggle('is-active', targetMode === 'code');
        renderPreviewAndChecks();
      }

      function applyLoadData(data, tone, message) {
        const rawCode = normalizeCode(data && data.raw_code ? data.raw_code : '');
        const form = ensureFormShape(data && data.form_data ? data.form_data : null);

        state.fileExists = Boolean(data && data.file_exists);
        state.liveUrl = String(data && data.live_url ? data.live_url : '');
        state.absolutePath = String(data && data.absolute_path ? data.absolute_path : '');
        state.rawCode = rawCode;
        state.snapshotRawCode = rawCode;
        state.form = form;
        state.snapshotForm = serializeForm(form);
        state.lastSavedAt = String(data && data.updated_at ? data.updated_at : '');

        codeInput.value = rawCode;
        populateFormFields();
        renderGroups();
        renderPreviewAndChecks();

        if (message) {
          setNotice(message, tone || 'is-success');
        } else {
          clearNotice();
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
          throw new Error('Robots manager endpoint could not be reached.');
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

      async function loadRobots(successTone, successMessage) {
        state.loading = true;
        refreshButtons();

        try {
          const response = await request('load');
          applyLoadData(response.data || {}, successTone || '', successMessage || '');
        } catch (error) {
          setNotice(error.message || 'Could not load robots.txt.', 'is-danger');
        } finally {
          state.loading = false;
          refreshButtons();
        }
      }

      async function createDefaultRobots() {
        const confirmed = await confirmSwal(
          'Create Default robots.txt?',
          'This will create or replace the current root robots.txt with the default template.',
          'Create Default',
          'warning'
        );

        if (!confirmed) {
          return;
        }

        state.saving = true;
        clearNotice();
        refreshButtons();

        try {
          const response = await request('create_default', {
            method: 'POST'
          });

          applyLoadData(response.data || {}, 'is-success', response.message || 'robots.txt created successfully.');
        } catch (error) {
          setNotice(error.message || 'Could not create robots.txt.', 'is-danger');
        } finally {
          state.saving = false;
          refreshButtons();
        }
      }

      async function saveCurrentMode() {
        state.saving = true;
        clearNotice();
        refreshButtons();

        try {
          if (state.mode === 'form') {
            syncFormFromInputs();
            const response = await request('save_form', {
              method: 'POST',
              body: {
                form: state.form
              }
            });

            applyLoadData(response.data || {}, 'is-success', response.message || 'robots.txt rules updated successfully.');
          } else {
            state.rawCode = normalizeCode(codeInput.value);
            const response = await request('save_code', {
              method: 'POST',
              body: {
                raw_code: state.rawCode
              }
            });

            applyLoadData(response.data || {}, 'is-success', response.message || 'robots.txt code updated successfully.');
          }
        } catch (error) {
          setNotice(error.message || 'Could not save robots.txt.', 'is-danger');
        } finally {
          state.saving = false;
          refreshButtons();
        }
      }

      function resetCurrentMode() {
        if (state.mode === 'form') {
          state.form = JSON.parse(state.snapshotForm);
          state.form = ensureFormShape(state.form);
          populateFormFields();
          renderGroups();
        } else {
          codeInput.value = state.snapshotRawCode;
          state.rawCode = state.snapshotRawCode;
        }

        clearNotice();
        renderPreviewAndChecks();
      }

      function handleFormInput() {
        syncFormFromInputs();
        renderPreviewAndChecks();
      }

      modeFormButton.addEventListener('click', function () {
        setMode('form');
      });

      modeCodeButton.addEventListener('click', function () {
        setMode('code');
      });

      [topCommentsInput, hostInput, sitemapsInput, globalExtrasInput].forEach(function (element) {
        element.addEventListener('input', handleFormInput);
      });

      groupList.addEventListener('input', function (event) {
        const field = event.target.getAttribute('data-field');
        const groupId = event.target.getAttribute('data-group-id');

        if (!field || !groupId) {
          return;
        }

        updateGroupField(groupId, field, event.target.value);
        renderPreviewAndChecks();
      });

      groupList.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-group]');
        if (!removeButton) {
          return;
        }

        const groupId = String(removeButton.getAttribute('data-remove-group') || '');
        if (!groupId || !state.form || !Array.isArray(state.form.groups)) {
          return;
        }

        state.form.groups = state.form.groups.filter(function (group) {
          return String(group.id) !== groupId;
        });

        if (state.form.groups.length < 1) {
          state.form.groups.push(createEmptyGroup());
        }

        renderGroups();
        renderPreviewAndChecks();
      });

      addGroupButton.addEventListener('click', function () {
        if (!state.form || !Array.isArray(state.form.groups)) {
          state.form = ensureFormShape(null);
        }

        state.form.groups.push(createEmptyGroup());
        renderGroups();
        renderPreviewAndChecks();
      });

      codeInput.addEventListener('input', function () {
        state.rawCode = normalizeCode(codeInput.value);
        renderPreviewAndChecks();
      });

      createButton.addEventListener('click', function () {
        createDefaultRobots();
      });

      reloadButton.addEventListener('click', function () {
        loadRobots('is-info', 'robots.txt reloaded from disk.');
      });

      saveButton.addEventListener('click', function () {
        if (saveButton.disabled) {
          return;
        }

        saveCurrentMode();
      });

      resetButton.addEventListener('click', function () {
        if (resetButton.disabled) {
          return;
        }

        resetCurrentMode();
      });

      window.addEventListener('beforeunload', function (event) {
        if (!hasUnsavedChanges()) {
          return;
        }

        event.preventDefault();
        event.returnValue = '';
      });

      loadRobots();
    })();
  </script>
</body>

</html>
<?php
function vcArbtRequirePost(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        throw new RuntimeException('This action requires a POST request.', 405);
    }
}

function vcArbtPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);

        return is_array($decoded) ? $decoded : array();
    }

    return $_POST;
}

function vcArbtRobotsPath(string $projectRoot): string
{
    return $projectRoot . DIRECTORY_SEPARATOR . 'robots.txt';
}

function vcArbtLiveUrl(): string
{
    $siteUrl = defined('SITE_URL') ? (string) SITE_URL : '';
    if ($siteUrl === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $siteUrl = $scheme . '://' . $host;
    }

    return rtrim($siteUrl, '/') . '/robots.txt';
}

function vcArbtDefaultRobotsCode(): string
{
    $liveUrl = vcArbtLiveUrl();
    $baseUrl = preg_replace('~/robots\.txt$~i', '', $liveUrl);
    $baseUrl = is_string($baseUrl) ? rtrim($baseUrl, '/') : '';
    $sitemapUrl = $baseUrl . '/sitemap.xml';

    $lines = array(
        '# Arthkaira robots.txt',
        '# Update these rules before publishing if your crawler policy needs custom paths.',
        '',
        'User-agent: *',
        'Allow: /',
        'Disallow: /vc-admin/',
        'Disallow: /vc-db/',
        '',
        'Sitemap: ' . $sitemapUrl,
    );

    return vcArbtNormalizeRobotsCode(implode("\n", $lines));
}

function vcArbtBaseFormData(): array
{
    return vcArbtParseRobotsText(vcArbtDefaultRobotsCode());
}

function vcArbtLoadPayload(string $projectRoot): array
{
    $path = vcArbtRobotsPath($projectRoot);
    $fileExists = is_file($path);
    $rawCode = $fileExists ? vcArbtReadRobotsCode($path) : vcArbtDefaultRobotsCode();
    $analysis = vcArbtAnalyzeRobotsText($rawCode);

    return array(
        'file_exists' => $fileExists,
        'absolute_path' => $path,
        'live_url' => vcArbtLiveUrl(),
        'updated_at' => $fileExists ? gmdate('c', (int) filemtime($path)) : '',
        'raw_code' => $rawCode,
        'form_data' => vcArbtParseRobotsText($rawCode),
        'analysis' => $analysis,
    );
}

function vcArbtCreateDefaultPayload(string $projectRoot): array
{
    vcArbtWriteRobotsCode($projectRoot, vcArbtDefaultRobotsCode());

    return vcArbtLoadPayload($projectRoot);
}

function vcArbtSaveCodePayload(string $projectRoot, array $payload): array
{
    $rawCode = (string) ($payload['raw_code'] ?? '');
    vcArbtWriteRobotsCode($projectRoot, $rawCode);

    return vcArbtLoadPayload($projectRoot);
}

function vcArbtSaveFormPayload(string $projectRoot, array $payload): array
{
    $form = $payload['form'] ?? array();
    if (!is_array($form)) {
        throw new RuntimeException('Form payload is invalid.', 422);
    }

    $code = vcArbtBuildRobotsTextFromForm($form);
    vcArbtWriteRobotsCode($projectRoot, $code);

    return vcArbtLoadPayload($projectRoot);
}

function vcArbtWriteRobotsCode(string $projectRoot, string $rawCode): void
{
    $path = vcArbtRobotsPath($projectRoot);
    $content = vcArbtNormalizeRobotsCode($rawCode);

    if (strlen($content) > VC_ARBT_FILE_MAX_SIZE) {
        throw new RuntimeException('robots.txt is too large to save from here.', 413);
    }

    if (file_put_contents($path, $content, LOCK_EX) === false) {
        throw new RuntimeException('robots.txt could not be written. Check file permissions.', 500);
    }

    clearstatcache(true, $path);
}

function vcArbtReadRobotsCode(string $absolutePath): string
{
    if (!is_file($absolutePath)) {
        throw new RuntimeException('robots.txt could not be found.', 404);
    }

    $size = (int) filesize($absolutePath);
    if ($size > VC_ARBT_FILE_MAX_SIZE) {
        throw new RuntimeException('robots.txt is too large to manage here.', 413);
    }

    $content = file_get_contents($absolutePath);
    if ($content === false) {
        throw new RuntimeException('robots.txt could not be read.', 500);
    }

    return vcArbtNormalizeRobotsCode($content);
}

function vcArbtNormalizeRobotsCode(string $value): string
{
    $value = str_replace(array("\r\n", "\r"), "\n", $value);
    $value = rtrim($value);

    if (stripos($value, '<?') !== false) {
        throw new RuntimeException('robots.txt cannot contain PHP tags.', 422);
    }

    return $value === '' ? '' : $value . PHP_EOL;
}

function vcArbtAnalyzeRobotsText(string $content): array
{
    $normalized = vcArbtNormalizeRobotsCode($content);
    $form = vcArbtParseRobotsText($normalized);
    $groups = $form['groups'] ?? array();
    $sitemaps = vcArbtNonEmptyLines((string) ($form['sitemaps'] ?? ''));

    return array(
        'line_count' => trim($normalized) === '' ? 0 : count(explode("\n", trim($normalized))),
        'character_count' => strlen($normalized),
        'group_count' => count($groups),
        'sitemap_count' => count($sitemaps),
    );
}

function vcArbtParseRobotsText(string $content): array
{
    $normalized = vcArbtNormalizeRobotsCode($content);
    $lines = $normalized === '' ? array() : explode("\n", $normalized);
    $topComments = array();
    $globalExtras = array();
    $sitemaps = array();
    $host = '';
    $groups = array();
    $currentGroup = null;
    $currentGroupStarted = false;

    $finalizeGroup = static function () use (&$groups, &$currentGroup, &$currentGroupStarted): void {
        if ($currentGroup === null) {
            return;
        }

        $groups[] = array(
            'id' => 'group-' . (count($groups) + 1),
            'notes' => trim((string) ($currentGroup['notes'] ?? '')),
            'agents' => trim((string) ($currentGroup['agents'] ?? '')),
            'allow' => trim((string) ($currentGroup['allow'] ?? '')),
            'disallow' => trim((string) ($currentGroup['disallow'] ?? '')),
            'crawl_delay' => trim((string) ($currentGroup['crawl_delay'] ?? '')),
            'extras' => trim((string) ($currentGroup['extras'] ?? '')),
        );

        $currentGroup = null;
        $currentGroupStarted = false;
    };

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '') {
            continue;
        }

        if (strpos($trimmed, '#') === 0) {
            $comment = preg_replace('~^#\s?~', '', $trimmed) ?? $trimmed;

            if ($currentGroup === null && count($groups) < 1 && !$currentGroupStarted) {
                $topComments[] = $comment;
            } elseif ($currentGroup !== null) {
                $currentGroup['notes'] = vcArbtAppendLine((string) ($currentGroup['notes'] ?? ''), $comment);
            } else {
                $globalExtras[] = $trimmed;
            }

            continue;
        }

        $colonIndex = strpos($trimmed, ':');
        if ($colonIndex === false) {
            if ($currentGroup !== null) {
                $currentGroup['extras'] = vcArbtAppendLine((string) ($currentGroup['extras'] ?? ''), $trimmed);
            } else {
                $globalExtras[] = $trimmed;
            }

            continue;
        }

        $directive = strtolower(trim(substr($trimmed, 0, $colonIndex)));
        $value = trim(substr($trimmed, $colonIndex + 1));

        if ($directive === 'user-agent') {
            if ($currentGroup !== null && $currentGroupStarted) {
                $finalizeGroup();
            }

            if ($currentGroup === null) {
                $currentGroup = array(
                    'notes' => '',
                    'agents' => '',
                    'allow' => '',
                    'disallow' => '',
                    'crawl_delay' => '',
                    'extras' => '',
                );
            }

            $currentGroup['agents'] = vcArbtAppendLine((string) ($currentGroup['agents'] ?? ''), $value);
            continue;
        }

        if ($directive === 'allow' || $directive === 'disallow' || $directive === 'crawl-delay') {
            if ($currentGroup === null) {
                $currentGroup = array(
                    'notes' => '',
                    'agents' => '*',
                    'allow' => '',
                    'disallow' => '',
                    'crawl_delay' => '',
                    'extras' => '',
                );
            }

            $currentGroupStarted = true;

            if ($directive === 'allow') {
                $currentGroup['allow'] = vcArbtAppendLine((string) ($currentGroup['allow'] ?? ''), $value);
            } elseif ($directive === 'disallow') {
                $currentGroup['disallow'] = vcArbtAppendLine((string) ($currentGroup['disallow'] ?? ''), $value);
            } else {
                $currentGroup['crawl_delay'] = $value;
            }

            continue;
        }

        if ($directive === 'sitemap') {
            $sitemaps[] = $value;
            continue;
        }

        if ($directive === 'host') {
            $host = $value;
            continue;
        }

        if ($currentGroup !== null) {
            $currentGroupStarted = true;
            $currentGroup['extras'] = vcArbtAppendLine((string) ($currentGroup['extras'] ?? ''), $trimmed);
            continue;
        }

        $globalExtras[] = $trimmed;
    }

    $finalizeGroup();

    if (count($groups) < 1) {
        $groups[] = array(
            'id' => 'group-1',
            'notes' => '',
            'agents' => '*',
            'allow' => '',
            'disallow' => '',
            'crawl_delay' => '',
            'extras' => '',
        );
    }

    return array(
        'top_comments' => implode("\n", $topComments),
        'host' => $host,
        'sitemaps' => implode("\n", $sitemaps),
        'global_extras' => implode("\n", $globalExtras),
        'groups' => $groups,
    );
}

function vcArbtBuildRobotsTextFromForm(array $form): string
{
    $topComments = vcArbtNonEmptyLines((string) ($form['top_comments'] ?? ''));
    $globalExtras = vcArbtNonEmptyLines((string) ($form['global_extras'] ?? ''));
    $host = trim((string) ($form['host'] ?? ''));
    $sitemaps = vcArbtNonEmptyLines((string) ($form['sitemaps'] ?? ''));
    $groups = isset($form['groups']) && is_array($form['groups']) ? $form['groups'] : array();
    $lines = array();
    $builtGroupCount = 0;

    foreach ($topComments as $line) {
        $lines[] = '# ' . $line;
    }

    foreach ($globalExtras as $line) {
        $lines[] = $line;
    }

    foreach ($groups as $group) {
        if (!is_array($group)) {
            continue;
        }

        $notes = vcArbtNonEmptyLines((string) ($group['notes'] ?? ''));
        $agents = vcArbtNonEmptyLines((string) ($group['agents'] ?? ''));
        $allow = vcArbtNonEmptyLines((string) ($group['allow'] ?? ''));
        $disallow = vcArbtNonEmptyLines((string) ($group['disallow'] ?? ''));
        $crawlDelay = trim((string) ($group['crawl_delay'] ?? ''));
        $extras = vcArbtNonEmptyLines((string) ($group['extras'] ?? ''));

        if (count($agents) < 1 && count($allow) < 1 && count($disallow) < 1 && $crawlDelay === '' && count($extras) < 1 && count($notes) < 1) {
            continue;
        }

        if (count($agents) < 1) {
            $agents = array('*');
        }

        if (!empty($lines)) {
            $lines[] = '';
        }

        foreach ($notes as $line) {
            $lines[] = '# ' . $line;
        }

        foreach ($agents as $line) {
            $lines[] = 'User-agent: ' . $line;
        }

        foreach ($allow as $line) {
            $lines[] = 'Allow: ' . $line;
        }

        foreach ($disallow as $line) {
            $lines[] = 'Disallow: ' . $line;
        }

        if ($crawlDelay !== '') {
            $lines[] = 'Crawl-delay: ' . $crawlDelay;
        }

        foreach ($extras as $line) {
            $lines[] = $line;
        }

        $builtGroupCount++;
    }

    if ($builtGroupCount < 1) {
        throw new RuntimeException('At least one robots rule group is required.', 422);
    }

    if ($host !== '') {
        if (!empty($lines)) {
            $lines[] = '';
        }
        $lines[] = 'Host: ' . $host;
    }

    foreach ($sitemaps as $index => $line) {
        if (!empty($lines) && $index === 0) {
            $lines[] = '';
        }
        $lines[] = 'Sitemap: ' . $line;
    }

    return vcArbtNormalizeRobotsCode(preg_replace("~\n{3,}~", "\n\n", implode("\n", $lines)) ?? implode("\n", $lines));
}

function vcArbtAppendLine(string $value, string $line): string
{
    $line = trim($line);
    if ($line === '') {
        return trim($value);
    }

    return trim($value) === '' ? $line : trim($value) . "\n" . $line;
}

function vcArbtNonEmptyLines(string $value): array
{
    $lines = explode("\n", str_replace(array("\r\n", "\r"), "\n", $value));
    $clean = array();

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '') {
            continue;
        }
        $clean[] = $trimmed;
    }

    return $clean;
}
?>
