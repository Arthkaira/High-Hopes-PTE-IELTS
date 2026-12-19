<?php
declare(strict_types=1);

require_once __DIR__ . '/_ahcb-lib.php';

$vcAhcbUser = vcAhcbRequireUser('html');
$vcAhcbSelectedThread = vcHcbNormalizeThreadUuid((string) ($_GET['thread'] ?? ''));
$vcAhcbConfig = array(
    'listUrl' => vc_admin_route_url('hcb/ahcb-data'),
    'threadUrl' => vc_admin_route_url('hcb/ahcb-thread'),
    'sendUrl' => vc_admin_route_url('hcb/ahcb-send'),
    'selectedThread' => $vcAhcbSelectedThread,
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>Human Chat Bot | Uniko Capital Admin</title>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcAhcbApp {
      --vc-ahcb-primary: #0a58a8;
      --vc-ahcb-primary-soft: #eaf4ff;
      --vc-ahcb-accent: #25a5e6;
      --vc-ahcb-success: #0e9f6e;
      --vc-ahcb-danger: #d92d20;
      --vc-ahcb-ink: #10233c;
      --vc-ahcb-muted: #68788f;
      --vc-ahcb-border: rgba(16, 35, 60, 0.1);
      --vc-ahcb-shell: #f4f7fb;
      --vc-ahcb-panel: #ffffff;
    }

    .vcAhcbShell {
      min-height: calc(100vh - 120px);
      padding-top: 18px;
    }

    .vcAhcbHeader {
      display: grid;
      gap: 18px;
      margin-bottom: 20px;
      padding: 24px;
      border: 1px solid var(--vc-ahcb-border);
      border-radius: 28px;
      background: var(--vc-ahcb-panel);
      box-shadow: 0 18px 44px rgba(11, 31, 64, 0.06);
    }

    .vcAhcbHeaderTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 18px;
    }

    .vcAhcbEyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 10px;
      color: var(--vc-ahcb-primary);
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
    }

    .vcAhcbEyebrowDot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--vc-ahcb-accent);
    }

    .vcAhcbTitle {
      margin: 0;
      color: var(--vc-ahcb-ink);
      font-size: clamp(1.7rem, 2.2vw, 2.5rem);
      font-weight: 800;
      letter-spacing: -0.03em;
    }

    .vcAhcbCopy {
      margin: 8px 0 0;
      max-width: 820px;
      color: var(--vc-ahcb-muted);
      font-size: 14px;
      line-height: 1.75;
    }

    .vcAhcbStats {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 14px;
    }

    .vcAhcbStat {
      padding: 18px 18px 16px;
      border: 1px solid var(--vc-ahcb-border);
      border-radius: 22px;
      background: #fff;
    }

    .vcAhcbStatLabel {
      display: block;
      color: #7a8aa1;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
    }

    .vcAhcbStatValue {
      display: block;
      margin-top: 10px;
      color: var(--vc-ahcb-ink);
      font-size: 32px;
      font-weight: 800;
      line-height: 1;
    }

    .vcAhcbWorkspace {
      display: grid;
      grid-template-columns: 360px minmax(0, 1fr);
      gap: 20px;
      align-items: start;
    }

    .vcAhcbPanel {
      border: 1px solid var(--vc-ahcb-border);
      border-radius: 30px;
      background: var(--vc-ahcb-panel);
      box-shadow: 0 18px 44px rgba(11, 31, 64, 0.06);
      overflow: hidden;
    }

    .vcAhcbThreadsHead,
    .vcAhcbChatHead {
      padding: 22px;
      border-bottom: 1px solid var(--vc-ahcb-border);
      background: #fff;
    }

    .vcAhcbThreadsTitle,
    .vcAhcbChatTitle {
      margin: 0;
      color: var(--vc-ahcb-ink);
      font-size: 19px;
      font-weight: 800;
    }

    .vcAhcbThreadsCopy,
    .vcAhcbChatCopy {
      margin: 6px 0 0;
      color: var(--vc-ahcb-muted);
      font-size: 13px;
      line-height: 1.65;
    }

    .vcAhcbThreadsTools {
      display: grid;
      gap: 12px;
      margin-top: 16px;
    }

    .vcAhcbSearch {
      width: 100%;
      border: 1px solid var(--vc-ahcb-border);
      border-radius: 16px;
      padding: 13px 14px;
      outline: none;
      color: var(--vc-ahcb-ink);
      font-size: 14px;
      background: #fff;
    }

    .vcAhcbFilterRow {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .vcAhcbFilter {
      border: 0;
      border-radius: 999px;
      padding: 9px 14px;
      color: var(--vc-ahcb-primary);
      background: rgba(10, 88, 168, 0.08);
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }

    .vcAhcbFilter.is-active {
      color: #fff;
      background: var(--vc-ahcb-primary);
    }

    .vcAhcbThreadList {
      max-height: 760px;
      padding: 8px;
      overflow-y: auto;
      background: #fbfdff;
    }

    .vcAhcbThreadItem {
      display: grid;
      grid-template-columns: 56px minmax(0, 1fr);
      gap: 14px;
      width: 100%;
      padding: 14px;
      border: 0;
      border-radius: 24px;
      text-align: left;
      cursor: pointer;
      background: transparent;
      transition: background 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    .vcAhcbThreadItem:hover,
    .vcAhcbThreadItem.is-active {
      background: #fff;
      box-shadow: 0 14px 24px rgba(11, 31, 64, 0.08);
      transform: translateY(-1px);
    }

    .vcAhcbAvatar {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 56px;
      height: 56px;
      border-radius: 50%;
      overflow: hidden;
      color: #fff;
      font-size: 18px;
      font-weight: 700;
      letter-spacing: 0.04em;
      background: #0a58a8;
    }

    .vcAhcbAvatarImage {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .vcAhcbAvatar.is-alt {
      background: #1678c9;
    }

    .vcAhcbAvatar.is-soft {
      color: var(--vc-ahcb-primary);
      background: var(--vc-ahcb-primary-soft);
    }

    .vcAhcbAvatar.is-bot {
      padding: 0;
      border: 1px solid rgba(10, 88, 168, 0.08);
    }

    .vcAhcbThreadBody {
      min-width: 0;
      display: grid;
      gap: 8px;
    }

    .vcAhcbThreadTop,
    .vcAhcbThreadMeta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      min-width: 0;
    }

    .vcAhcbThreadName {
      margin: 0;
      color: var(--vc-ahcb-ink);
      font-size: 15px;
      font-weight: 800;
      line-height: 1.3;
    }

    .vcAhcbThreadTime,
    .vcAhcbThreadPreview,
    .vcAhcbThreadAssignee {
      color: var(--vc-ahcb-muted);
      font-size: 12px;
    }

    .vcAhcbThreadPreview {
      font-size: 13px;
      line-height: 1.55;
      word-break: break-word;
    }

    .vcAhcbPill {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      min-height: 28px;
      padding: 6px 11px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      line-height: 1;
      white-space: nowrap;
    }

    .vcAhcbPill.is-waiting {
      color: #b54708;
      background: #fff2e8;
    }

    .vcAhcbPill.is-live {
      color: var(--vc-ahcb-success);
      background: #e9fbf3;
    }

    .vcAhcbPill.is-closed {
      color: var(--vc-ahcb-muted);
      background: #eef2f7;
    }

    .vcAhcbPill.is-collecting {
      color: var(--vc-ahcb-primary);
      background: #edf5ff;
    }

    .vcAhcbUnreadDot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: currentColor;
    }

    .vcAhcbEmpty,
    .vcAhcbLoading {
      padding: 24px 20px;
      color: var(--vc-ahcb-muted);
      font-size: 14px;
      line-height: 1.7;
    }

    .vcAhcbChatHead {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 18px;
    }

    .vcAhcbChatIdentity {
      display: flex;
      align-items: center;
      gap: 14px;
      min-width: 0;
    }

    .vcAhcbChatActions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .vcAhcbBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      border: 0;
      border-radius: 999px;
      padding: 11px 16px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      color: #fff;
      background: var(--vc-ahcb-primary);
    }

    .vcAhcbBtn.is-muted {
      color: var(--vc-ahcb-ink);
      background: #edf2f7;
    }

    .vcAhcbBtn.is-danger {
      color: #fff;
      background: var(--vc-ahcb-danger);
    }

    .vcAhcbStage {
      display: grid;
      grid-template-columns: minmax(0, 1.3fr) 320px;
      min-height: 650px;
    }

    .vcAhcbMessages {
      display: flex;
      flex-direction: column;
      gap: 16px;
      max-height: 620px;
      padding: 22px;
      overflow-y: auto;
      background: var(--vc-ahcb-shell);
    }

    .vcAhcbMessageRow {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .vcAhcbMessageRow.is-user {
      align-items: flex-end;
    }

    .vcAhcbMessageRow.is-admin,
    .vcAhcbMessageRow.is-bot {
      align-items: flex-start;
    }

    .vcAhcbBubble {
      width: fit-content;
      max-width: min(82%, 680px);
      padding: 14px 15px 13px;
      border-radius: 24px;
      box-shadow: 0 16px 30px rgba(11, 31, 64, 0.06);
    }

    .vcAhcbBubble.is-user {
      color: #fff;
      border-bottom-right-radius: 8px;
      background: #0d61bc;
    }

    .vcAhcbBubble.is-bot {
      color: var(--vc-ahcb-ink);
      border-bottom-left-radius: 8px;
      border: 1px solid rgba(16, 35, 60, 0.08);
      background: #fff;
    }

    .vcAhcbBubble.is-admin {
      color: #08345d;
      border-bottom-left-radius: 8px;
      border: 1px solid rgba(36, 165, 230, 0.2);
      background: #e8f5ff;
    }

    .vcAhcbBubbleHead {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 8px;
    }

    .vcAhcbBubbleLabel {
      display: block;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      opacity: 0.86;
    }

    .vcAhcbReplyAction,
    .vcAhcbComposerTool,
    .vcAhcbReplyClear {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 0;
      background: transparent;
      cursor: pointer;
    }

    .vcAhcbReplyAction {
      width: 28px;
      height: 28px;
      border-radius: 10px;
      color: inherit;
      opacity: 0.68;
    }

    .vcAhcbReplyAction:hover {
      opacity: 1;
      background: rgba(16, 35, 60, 0.08);
    }

    .vcAhcbReplyAction svg,
    .vcAhcbComposerTool svg,
    .vcAhcbReplyClear svg,
    .vcAhcbComposerSend svg,
    .vcAhcbAttachmentIcon svg {
      width: 18px;
      height: 18px;
      stroke: currentColor;
      stroke-width: 2;
      fill: none;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .vcAhcbBubbleReply {
      margin-bottom: 9px;
      padding: 9px 10px;
      border-radius: 14px;
      border-left: 3px solid rgba(37, 165, 230, 0.9);
      background: rgba(255, 255, 255, 0.62);
    }

    .vcAhcbBubbleReplyLabel {
      display: block;
      color: var(--vc-ahcb-primary);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
    }

    .vcAhcbBubbleReplyText {
      display: block;
      margin-top: 3px;
      font-size: 12px;
      line-height: 1.45;
      opacity: 0.86;
    }

    .vcAhcbBubbleText {
      margin: 0;
      color: inherit;
      white-space: pre-wrap;
      word-break: break-word;
      font-size: 14px;
      line-height: 1.75;
    }

    .vcAhcbBubbleAttachments {
      display: grid;
      gap: 8px;
      margin-top: 10px;
    }

    .vcAhcbAttachment {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 16px;
      text-decoration: none;
      color: inherit;
      background: rgba(255, 255, 255, 0.75);
    }

    .vcAhcbAttachmentThumb {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      overflow: hidden;
      background: rgba(10, 88, 168, 0.1);
      flex: 0 0 auto;
    }

    .vcAhcbAttachmentThumb img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .vcAhcbAttachmentIcon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 48px;
      height: 48px;
      border-radius: 12px;
      color: var(--vc-ahcb-primary);
      background: rgba(10, 88, 168, 0.12);
      flex: 0 0 auto;
    }

    .vcAhcbAttachmentMeta {
      min-width: 0;
    }

    .vcAhcbAttachmentName {
      display: block;
      font-size: 13px;
      font-weight: 600;
      line-height: 1.45;
      word-break: break-word;
    }

    .vcAhcbAttachmentSize {
      display: block;
      margin-top: 2px;
      font-size: 11px;
      opacity: 0.72;
    }

    .vcAhcbBubbleTime {
      display: block;
      margin-top: 8px;
      font-size: 11px;
      opacity: 0.7;
    }

    .vcAhcbComposerWrap {
      border-top: 1px solid var(--vc-ahcb-border);
      background: #fff;
    }

    .vcAhcbComposer {
      padding: 18px 22px 22px;
    }

    .vcAhcbReplyBar {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 10px;
      padding: 10px 12px;
      border: 1px solid rgba(10, 88, 168, 0.12);
      border-radius: 18px;
      background: #eef6ff;
    }

    .vcAhcbReplyInfo {
      min-width: 0;
    }

    .vcAhcbReplyLabel {
      display: block;
      color: var(--vc-ahcb-primary);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
    }

    .vcAhcbReplyText {
      display: block;
      margin-top: 2px;
      color: var(--vc-ahcb-ink);
      font-size: 13px;
      line-height: 1.45;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .vcAhcbReplyClear {
      width: 28px;
      height: 28px;
      border-radius: 10px;
      color: var(--vc-ahcb-muted);
    }

    .vcAhcbComposerAttachments {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 10px;
    }

    .vcAhcbAttachmentChip {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      max-width: 100%;
      padding: 8px 10px;
      border: 1px solid var(--vc-ahcb-border);
      border-radius: 999px;
      background: #f4f7fb;
    }

    .vcAhcbAttachmentChipName {
      max-width: 220px;
      color: var(--vc-ahcb-ink);
      font-size: 12px;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .vcAhcbAttachmentChipRemove {
      border: 0;
      padding: 0;
      background: transparent;
      color: var(--vc-ahcb-muted);
      font-size: 16px;
      line-height: 1;
      cursor: pointer;
    }

    .vcAhcbComposerBox {
      display: grid;
      grid-template-columns: auto minmax(0, 1fr) auto;
      align-items: end;
      gap: 12px;
      padding: 10px;
      border: 1px solid var(--vc-ahcb-border);
      border-radius: 26px;
      background: #fff;
    }

    .vcAhcbComposerTools {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .vcAhcbComposerTool {
      width: 38px;
      height: 38px;
      border-radius: 14px;
      color: var(--vc-ahcb-primary);
    }

    .vcAhcbComposerTool:hover,
    .vcAhcbComposerTool.is-active {
      background: rgba(10, 88, 168, 0.08);
    }

    .vcAhcbComposerInput {
      min-height: 44px;
      max-height: 132px;
      border: 0;
      resize: none;
      outline: none;
      color: var(--vc-ahcb-ink);
      background: transparent;
      font-size: 14px;
      line-height: 1.55;
      padding: 9px 0 7px;
    }

    .vcAhcbComposerSend {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 50px;
      height: 50px;
      border: 0;
      border-radius: 18px;
      color: #fff;
      cursor: pointer;
      background: var(--vc-ahcb-primary);
      box-shadow: 0 16px 30px rgba(10, 88, 168, 0.18);
    }

    .vcAhcbComposerSend:disabled {
      cursor: default;
      opacity: 0.55;
      box-shadow: none;
    }

    .vcAhcbEmojiPicker {
      display: grid;
      grid-template-columns: repeat(6, minmax(0, 1fr));
      gap: 8px;
      margin-top: 10px;
      padding: 12px;
      border: 1px solid var(--vc-ahcb-border);
      border-radius: 20px;
      background: #fbfdff;
    }

    .vcAhcbEmojiBtn {
      border: 0;
      border-radius: 12px;
      padding: 8px 0;
      background: #fff;
      cursor: pointer;
      font-size: 18px;
      line-height: 1;
    }

    .vcAhcbComposerHint {
      margin-top: 10px;
      color: var(--vc-ahcb-muted);
      font-size: 12px;
      line-height: 1.55;
    }

    .vcAhcbAside {
      border-left: 1px solid var(--vc-ahcb-border);
      background: #fbfdff;
      padding: 20px;
    }

    .vcAhcbAsideCard {
      padding: 18px;
      border: 1px solid var(--vc-ahcb-border);
      border-radius: 22px;
      background: #fff;
    }

    .vcAhcbAsideCard + .vcAhcbAsideCard {
      margin-top: 14px;
    }

    .vcAhcbAsideTitle {
      margin: 0 0 14px;
      color: var(--vc-ahcb-ink);
      font-size: 14px;
      font-weight: 800;
    }

    .vcAhcbAsideGrid {
      display: grid;
      gap: 12px;
    }

    .vcAhcbFieldLabel {
      display: block;
      margin-bottom: 4px;
      color: #7a8aa1;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .vcAhcbFieldValue {
      display: block;
      color: var(--vc-ahcb-ink);
      font-size: 13px;
      line-height: 1.6;
      word-break: break-word;
    }

    @media (max-width: 1199px) {
      .vcAhcbWorkspace,
      .vcAhcbStage {
        grid-template-columns: 1fr;
      }

      .vcAhcbAside {
        border-left: 0;
        border-top: 1px solid var(--vc-ahcb-border);
      }
    }

    @media (max-width: 991px) {
      .vcAhcbHeaderTop,
      .vcAhcbChatHead {
        flex-direction: column;
      }

      .vcAhcbStats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 767px) {
      .vcAhcbShell {
        padding-top: 8px;
      }

      .vcAhcbHeader,
      .vcAhcbThreadsHead,
      .vcAhcbChatHead,
      .vcAhcbComposer,
      .vcAhcbAside {
        padding-left: 16px;
        padding-right: 16px;
      }

      .vcAhcbMessages {
        padding: 16px;
      }

      .vcAhcbStats {
        grid-template-columns: 1fr;
      }

      .vcAhcbComposerBox {
        grid-template-columns: 1fr;
      }

      .vcAhcbComposerTools {
        justify-content: space-between;
      }

      .vcAhcbComposerSend {
        width: 100%;
      }
    }
  </style>
</head>

<body>
  <div class="container-scroller vcAhcbApp">
    <?php require_once '../../vc-includes/vc-h.php'; ?>
    <?php require_once '../../vc-includes/vc-dshBc.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcAhcbShell">
            <section class="vcAhcbHeader">
              <div class="vcAhcbHeaderTop">
                <div>
                  <span class="vcAhcbEyebrow"><span class="vcAhcbEyebrowDot"></span>Human Chat Bot</span>
                  <h1 class="vcAhcbTitle">Manage real-time visitor conversations.</h1>
                  <p class="vcAhcbCopy">Review AI-assisted chats, take over with a human reply, send files, and keep every conversation organized from one support workspace.</p>
                </div>
              </div>

              <div class="vcAhcbStats">
                <div class="vcAhcbStat">
                  <span class="vcAhcbStatLabel">All Chats</span>
                  <span class="vcAhcbStatValue" id="vcAhcbStatTotal">0</span>
                </div>
                <div class="vcAhcbStat">
                  <span class="vcAhcbStatLabel">Waiting</span>
                  <span class="vcAhcbStatValue" id="vcAhcbStatWaiting">0</span>
                </div>
                <div class="vcAhcbStat">
                  <span class="vcAhcbStatLabel">Live</span>
                  <span class="vcAhcbStatValue" id="vcAhcbStatLive">0</span>
                </div>
                <div class="vcAhcbStat">
                  <span class="vcAhcbStatLabel">Closed</span>
                  <span class="vcAhcbStatValue" id="vcAhcbStatClosed">0</span>
                </div>
              </div>
            </section>

            <section class="vcAhcbWorkspace">
              <aside class="vcAhcbPanel">
                <div class="vcAhcbThreadsHead">
                  <h2 class="vcAhcbThreadsTitle">Chat Queue</h2>
                  <p class="vcAhcbThreadsCopy">Open a conversation to reply, review visitor details, and step in whenever a human takeover is needed.</p>

                  <div class="vcAhcbThreadsTools">
                    <input type="search" class="vcAhcbSearch" id="vcAhcbSearch" placeholder="Search by name, email, number, or concern">

                    <div class="vcAhcbFilterRow">
                      <button class="vcAhcbFilter is-active" data-filter="all" type="button">All</button>
                      <button class="vcAhcbFilter" data-filter="waiting_admin" type="button">Waiting</button>
                      <button class="vcAhcbFilter" data-filter="live" type="button">Live</button>
                      <button class="vcAhcbFilter" data-filter="closed" type="button">Closed</button>
                    </div>
                  </div>
                </div>

                <div class="vcAhcbThreadList" id="vcAhcbThreadList">
                  <div class="vcAhcbLoading">Loading conversations...</div>
                </div>
              </aside>

              <section class="vcAhcbPanel">
                <div class="vcAhcbChatHead">
                  <div class="vcAhcbChatIdentity">
                    <div class="vcAhcbAvatar is-soft is-bot" id="vcAhcbChatAvatar"><img class="vcAhcbAvatarImage" src="/vc-admin/vc-content/bots/hbot.png" alt="AI Assistant"></div>
                    <div>
                      <h2 class="vcAhcbChatTitle" id="vcAhcbChatTitle">Select a conversation</h2>
                      <p class="vcAhcbChatCopy" id="vcAhcbChatCopy">Choose a visitor chat from the queue to view the transcript and reply.</p>
                    </div>
                  </div>

                  <div class="vcAhcbChatActions">
                    <button class="vcAhcbBtn is-muted" type="button" id="vcAhcbClaimButton" hidden>Take Over</button>
                    <button class="vcAhcbBtn is-danger" type="button" id="vcAhcbCloseButton" hidden>Close Chat</button>
                  </div>
                </div>

                <div class="vcAhcbStage">
                  <div>
                    <div class="vcAhcbMessages" id="vcAhcbMessages">
                      <div class="vcAhcbLoading">No conversation selected.</div>
                    </div>

                    <div class="vcAhcbComposerWrap" id="vcAhcbComposerWrap" hidden>
                      <div class="vcAhcbComposer">
                        <div class="vcAhcbReplyBar" id="vcAhcbReplyBar" hidden>
                          <div class="vcAhcbReplyInfo">
                            <span class="vcAhcbReplyLabel" id="vcAhcbReplyLabel"></span>
                            <span class="vcAhcbReplyText" id="vcAhcbReplyText"></span>
                          </div>
                          <button type="button" class="vcAhcbReplyClear" id="vcAhcbReplyClear" aria-label="Clear reply">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                              <path d="M6 6l12 12M18 6L6 18"></path>
                            </svg>
                          </button>
                        </div>

                        <div class="vcAhcbComposerAttachments" id="vcAhcbComposerAttachments" hidden></div>

                        <div class="vcAhcbComposerBox">
                          <div class="vcAhcbComposerTools">
                            <button type="button" class="vcAhcbComposerTool" id="vcAhcbEmojiToggle" aria-label="Add emoji">
                              <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M8.5 10a1 1 0 1 0 0 .01M15.5 10a1 1 0 1 0 0 .01M8 14.5c.9 1.25 2.35 2 4 2s3.1-.75 4-2M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18Z"></path>
                              </svg>
                            </button>
                            <button type="button" class="vcAhcbComposerTool" id="vcAhcbImageTrigger" aria-label="Send photo">
                              <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5v-11Zm3 10 2.8-3.2a1 1 0 0 1 1.5 0l2 2.3 2.2-2.8a1 1 0 0 1 1.55-.04L18 14.3M9 9.5a1.25 1.25 0 1 0 0 .01"></path>
                              </svg>
                            </button>
                            <button type="button" class="vcAhcbComposerTool" id="vcAhcbFileTrigger" aria-label="Send file">
                              <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h6M9 9h2"></path>
                              </svg>
                            </button>
                          </div>

                          <textarea class="vcAhcbComposerInput" id="vcAhcbMessageInput" rows="1" placeholder="Type a reply or attach a file..."></textarea>

                          <button class="vcAhcbComposerSend" type="button" id="vcAhcbSendButton" aria-label="Send reply">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                              <path d="M4 12 20 4l-3.5 16-4.8-5-4.7 2.6L8.4 13 4 12Z"></path>
                            </svg>
                          </button>
                        </div>

                        <div class="vcAhcbEmojiPicker" id="vcAhcbEmojiPicker" hidden></div>
                        <div class="vcAhcbComposerHint">You can send text, JPG, PNG, or PDF files up to 10 MB each. Press Enter to send or Shift + Enter for a new line.</div>

                        <input type="file" id="vcAhcbImageInput" hidden multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                        <input type="file" id="vcAhcbFileInput" hidden multiple accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
                      </div>
                    </div>
                  </div>

                  <aside class="vcAhcbAside" id="vcAhcbAside">
                    <div class="vcAhcbAsideCard">
                      <h3 class="vcAhcbAsideTitle">Visitor Details</h3>
                      <div class="vcAhcbAsideGrid" id="vcAhcbVisitorDetails">
                        <div class="vcAhcbFieldValue">Select a conversation to view visitor details.</div>
                      </div>
                    </div>

                    <div class="vcAhcbAsideCard">
                      <h3 class="vcAhcbAsideTitle">Context</h3>
                      <div class="vcAhcbAsideGrid" id="vcAhcbContextDetails">
                        <div class="vcAhcbFieldValue">Page, browser, and request details will appear here.</div>
                      </div>
                    </div>
                  </aside>
                </div>
              </section>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script>
    window.vcAhcbConfig = <?php echo json_encode($vcAhcbConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script>
    (function () {
      const config = window.vcAhcbConfig || {};
      const emojis = ['\uD83D\uDE42', '\uD83D\uDE00', '\uD83D\uDE0A', '\uD83D\uDC4D', '\uD83D\uDE4F', '\uD83C\uDFAF', '\uD83D\uDE80', '\uD83D\uDCBC', '\uD83D\uDCDE', '\uD83D\uDCE7', '\uD83E\uDD1D', '\u2728'];
      const allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
      const maxAttachmentSize = 10 * 1024 * 1024;
      const botAvatarMarkup = '<img class="vcAhcbAvatarImage" src="/vc-admin/vc-content/bots/hbot.png" alt="AI Assistant">';

      const listRoot = document.getElementById('vcAhcbThreadList');
      const searchInput = document.getElementById('vcAhcbSearch');
      const filterButtons = Array.from(document.querySelectorAll('.vcAhcbFilter'));
      const chatAvatar = document.getElementById('vcAhcbChatAvatar');
      const titleNode = document.getElementById('vcAhcbChatTitle');
      const copyNode = document.getElementById('vcAhcbChatCopy');
      const messagesRoot = document.getElementById('vcAhcbMessages');
      const visitorRoot = document.getElementById('vcAhcbVisitorDetails');
      const contextRoot = document.getElementById('vcAhcbContextDetails');
      const composerWrap = document.getElementById('vcAhcbComposerWrap');
      const messageInput = document.getElementById('vcAhcbMessageInput');
      const sendButton = document.getElementById('vcAhcbSendButton');
      const claimButton = document.getElementById('vcAhcbClaimButton');
      const closeButton = document.getElementById('vcAhcbCloseButton');
      const replyBar = document.getElementById('vcAhcbReplyBar');
      const replyLabel = document.getElementById('vcAhcbReplyLabel');
      const replyText = document.getElementById('vcAhcbReplyText');
      const replyClear = document.getElementById('vcAhcbReplyClear');
      const attachmentsRoot = document.getElementById('vcAhcbComposerAttachments');
      const emojiToggle = document.getElementById('vcAhcbEmojiToggle');
      const emojiPicker = document.getElementById('vcAhcbEmojiPicker');
      const imageTrigger = document.getElementById('vcAhcbImageTrigger');
      const fileTrigger = document.getElementById('vcAhcbFileTrigger');
      const imageInput = document.getElementById('vcAhcbImageInput');
      const fileInput = document.getElementById('vcAhcbFileInput');
      const statTotal = document.getElementById('vcAhcbStatTotal');
      const statWaiting = document.getElementById('vcAhcbStatWaiting');
      const statLive = document.getElementById('vcAhcbStatLive');
      const statClosed = document.getElementById('vcAhcbStatClosed');

      const state = {
        filter: 'all',
        threads: [],
        selectedThreadUuid: String(config.selectedThread || ''),
        selectedThread: null,
        search: '',
        attachments: [],
        replyTo: null,
        loading: false
      };

      function escapeHtml(value) {
        return String(value || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function formatDate(value) {
        if (!value) {
          return '';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
          return value;
        }

        return date.toLocaleString([], {
          dateStyle: 'medium',
          timeStyle: 'short'
        });
      }

      function formatTime(value) {
        if (!value) {
          return '';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
          return value;
        }

        return date.toLocaleTimeString([], {
          hour: 'numeric',
          minute: '2-digit'
        });
      }

      function formatBytes(value) {
        const size = Number(value || 0);
        if (!Number.isFinite(size) || size <= 0) {
          return '';
        }

        if (size >= 1024 * 1024) {
          return (size / (1024 * 1024)).toFixed(1) + ' MB';
        }

        return Math.max(1, Math.round(size / 1024)) + ' KB';
      }

      function initials(name) {
        const value = String(name || '').trim();
        if (!value) {
          return 'AI';
        }

        const parts = value.split(/\s+/).slice(0, 2);
        return parts.map(function (part) {
          return part.charAt(0).toUpperCase();
        }).join('');
      }

      function setChatAvatarBot() {
        chatAvatar.className = 'vcAhcbAvatar is-soft is-bot';
        chatAvatar.innerHTML = botAvatarMarkup;
      }

      function setChatAvatarVisitor(name) {
        chatAvatar.className = 'vcAhcbAvatar';
        chatAvatar.textContent = initials(name || 'Visitor');
      }

      function field(label, value) {
        return '<div><span class="vcAhcbFieldLabel">' + escapeHtml(label) + '</span><span class="vcAhcbFieldValue">' + escapeHtml(value || '-') + '</span></div>';
      }

      function iconFile() {
        return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h6M9 9h2"></path></svg>';
      }

      function iconReply() {
        return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 8 5 12l5 4M6 12h8a5 5 0 0 1 5 5"></path></svg>';
      }

      function statusPill(status, unread) {
        let className = 'vcAhcbPill is-collecting';
        let label = 'Collecting';

        if (status === 'waiting_admin') {
          className = 'vcAhcbPill is-waiting';
          label = 'Waiting';
        } else if (status === 'live') {
          className = 'vcAhcbPill is-live';
          label = 'Live';
        } else if (status === 'closed') {
          className = 'vcAhcbPill is-closed';
          label = 'Closed';
        }

        return [
          '<span class="' + className + '">',
          Number(unread || 0) > 0 ? '<span class="vcAhcbUnreadDot"></span>' : '',
          escapeHtml(label + (Number(unread || 0) > 0 ? ' ' + unread : '')),
          '</span>'
        ].join('');
      }

      async function fetchJson(url, options) {
        const response = await fetch(url, Object.assign({
          credentials: 'same-origin',
          headers: {
            Accept: 'application/json'
          }
        }, options || {}));

        const data = await response.json();
        if (!data || data.ok !== true) {
          throw new Error((data && data.message) || 'Request failed.');
        }

        return data;
      }

      function renderStats(counts) {
        statTotal.textContent = String(counts.total || 0);
        statWaiting.textContent = String(counts.waiting || 0);
        statLive.textContent = String(counts.live || 0);
        statClosed.textContent = String(counts.closed || 0);
      }

      function renderThreads() {
        const query = state.search.trim().toLowerCase();
        const items = state.threads.filter(function (thread) {
          const haystack = [
            thread.user_name,
            thread.contact_number,
            thread.email_address,
            thread.concern,
            thread.last_message_preview,
            thread.assigned_admin_name
          ].join(' ').toLowerCase();
          return query === '' || haystack.indexOf(query) !== -1;
        });

        if (items.length < 1) {
          listRoot.innerHTML = '<div class="vcAhcbEmpty">No conversations match your current filter.</div>';
          return;
        }

        listRoot.innerHTML = items.map(function (thread, index) {
          const isActive = state.selectedThreadUuid === thread.thread_uuid;
          const avatarClass = index % 2 === 0 ? 'vcAhcbAvatar' : 'vcAhcbAvatar is-alt';

          return [
            '<button type="button" class="vcAhcbThreadItem' + (isActive ? ' is-active' : '') + '" data-thread="' + escapeHtml(thread.thread_uuid) + '">',
            '<span class="' + avatarClass + '">' + escapeHtml(initials(thread.user_name || 'Visitor')) + '</span>',
            '<span class="vcAhcbThreadBody">',
            '<span class="vcAhcbThreadTop">',
            '<span class="vcAhcbThreadName">' + escapeHtml(thread.user_name || 'Anonymous Visitor') + '</span>',
            '<span class="vcAhcbThreadTime">' + escapeHtml(formatTime(thread.last_message_at || '')) + '</span>',
            '</span>',
            '<span class="vcAhcbThreadPreview">' + escapeHtml(thread.concern || thread.last_message_preview || 'New visitor conversation') + '</span>',
            '<span class="vcAhcbThreadMeta">',
            statusPill(thread.status, thread.unread_admin),
            '<span class="vcAhcbThreadAssignee">' + escapeHtml(thread.assigned_admin_name || 'Unassigned') + '</span>',
            '</span>',
            '</span>',
            '</button>'
          ].join('');
        }).join('');

        Array.from(listRoot.querySelectorAll('[data-thread]')).forEach(function (button) {
          button.addEventListener('click', function () {
            const threadUuid = button.getAttribute('data-thread') || '';
            if (!threadUuid) {
              return;
            }

            selectThread(threadUuid, true, true);
          });
        });
      }

      function attachmentMarkup(attachment) {
        const url = escapeHtml(attachment.url || '#');
        const name = escapeHtml(attachment.name || 'Attachment');
        const size = escapeHtml(formatBytes(attachment.size || 0));
        const thumb = attachment.is_image
          ? '<span class="vcAhcbAttachmentThumb"><img src="' + url + '" alt="' + name + '"></span>'
          : '<span class="vcAhcbAttachmentIcon">' + iconFile() + '</span>';

        return [
          '<a class="vcAhcbAttachment" href="' + url + '" target="_blank" rel="noopener">',
          thumb,
          '<span class="vcAhcbAttachmentMeta">',
          '<span class="vcAhcbAttachmentName">' + name + '</span>',
          '<span class="vcAhcbAttachmentSize">' + size + '</span>',
          '</span>',
          '</a>'
        ].join('');
      }

      function findMessageById(messageId) {
        const messages = state.selectedThread && Array.isArray(state.selectedThread.messages) ? state.selectedThread.messages : [];
        return messages.find(function (message) {
          return String(message.id || '') === String(messageId || '');
        }) || null;
      }

      function setReply(message) {
        if (!message) {
          state.replyTo = null;
        } else {
          const text = String(message.text || '').trim();
          const attachments = Array.isArray(message.meta && message.meta.attachments) ? message.meta.attachments : [];
          state.replyTo = {
            id: String(message.id || ''),
            label: String(message.label || 'Message'),
            text: text || (attachments.length === 1 ? ('Attachment: ' + (attachments[0].name || 'file')) : (attachments.length > 1 ? (attachments.length + ' attachments') : 'Message'))
          };
        }

        renderReplyBar();
      }

      function renderReplyBar() {
        if (!state.replyTo) {
          replyBar.hidden = true;
          replyLabel.textContent = '';
          replyText.textContent = '';
          return;
        }

        replyBar.hidden = false;
        replyLabel.textContent = state.replyTo.label;
        replyText.textContent = state.replyTo.text;
      }

      function renderSelectedAttachments() {
        if (state.attachments.length < 1) {
          attachmentsRoot.hidden = true;
          attachmentsRoot.innerHTML = '';
          return;
        }

        attachmentsRoot.hidden = false;
        attachmentsRoot.innerHTML = state.attachments.map(function (entry, index) {
          return [
            '<div class="vcAhcbAttachmentChip">',
            '<span class="vcAhcbAttachmentChipName">' + escapeHtml(entry.file.name) + '</span>',
            '<button type="button" class="vcAhcbAttachmentChipRemove" data-vc-ahcb-attachment-remove="' + index + '" aria-label="Remove attachment">&times;</button>',
            '</div>'
          ].join('');
        }).join('');

        Array.from(attachmentsRoot.querySelectorAll('[data-vc-ahcb-attachment-remove]')).forEach(function (button) {
          button.addEventListener('click', function () {
            const index = Number(button.getAttribute('data-vc-ahcb-attachment-remove'));
            if (Number.isNaN(index)) {
              return;
            }
            state.attachments.splice(index, 1);
            renderSelectedAttachments();
          });
        });
      }

      function renderEmojiPicker() {
        emojiPicker.innerHTML = emojis.map(function (emoji) {
          return '<button type="button" class="vcAhcbEmojiBtn" data-vc-ahcb-emoji="' + escapeHtml(emoji) + '">' + escapeHtml(emoji) + '</button>';
        }).join('');

        Array.from(emojiPicker.querySelectorAll('[data-vc-ahcb-emoji]')).forEach(function (button) {
          button.addEventListener('click', function () {
            insertAtCursor(button.getAttribute('data-vc-ahcb-emoji') || '');
            emojiPicker.hidden = true;
            emojiToggle.classList.remove('is-active');
          });
        });
      }

      function renderSelectedThread() {
        const thread = state.selectedThread;
        if (!thread) {
          resetComposer();
          setChatAvatarBot();
          titleNode.textContent = 'Select a conversation';
          copyNode.textContent = 'Choose a visitor chat from the queue to view the transcript and reply.';
          messagesRoot.innerHTML = '<div class="vcAhcbLoading">No conversation selected.</div>';
          visitorRoot.innerHTML = '<div class="vcAhcbFieldValue">Select a conversation to view visitor details.</div>';
          contextRoot.innerHTML = '<div class="vcAhcbFieldValue">Page, browser, and request details will appear here.</div>';
          composerWrap.hidden = true;
          claimButton.hidden = true;
          closeButton.hidden = true;
          updateComposerState();
          return;
        }

        setChatAvatarVisitor(thread.user_name || 'Visitor');
        titleNode.textContent = thread.user_name || 'Anonymous Visitor';
        copyNode.textContent = thread.concern || 'Live support conversation';
        claimButton.hidden = thread.status === 'closed' || thread.admin_joined === true;
        closeButton.hidden = thread.status === 'closed';
        composerWrap.hidden = thread.status === 'closed';
        if (thread.status === 'closed') {
          resetComposer();
        }

        const messages = Array.isArray(thread.messages) ? thread.messages : [];
        messagesRoot.innerHTML = messages.length < 1
          ? '<div class="vcAhcbLoading">No messages yet.</div>'
          : messages.map(function (message) {
            const sender = String(message.sender || 'bot');
            const attachments = Array.isArray(message.meta && message.meta.attachments) ? message.meta.attachments : [];
            const replyMeta = message.meta && message.meta.reply_to ? message.meta.reply_to : null;

            return [
              '<article class="vcAhcbMessageRow is-' + escapeHtml(sender) + '">',
              '<div class="vcAhcbBubble is-' + escapeHtml(sender) + '">',
              '<div class="vcAhcbBubbleHead">',
              '<span class="vcAhcbBubbleLabel">' + escapeHtml(message.label || 'Message') + '</span>',
              '<button type="button" class="vcAhcbReplyAction" data-vc-ahcb-reply-to="' + escapeHtml(message.id || '') + '" aria-label="Reply to message">' + iconReply() + '</button>',
              '</div>',
              replyMeta ? [
                '<div class="vcAhcbBubbleReply">',
                '<span class="vcAhcbBubbleReplyLabel">' + escapeHtml(replyMeta.label || 'Reply') + '</span>',
                '<span class="vcAhcbBubbleReplyText">' + escapeHtml(replyMeta.text || '') + '</span>',
                '</div>'
              ].join('') : '',
              message.text ? '<p class="vcAhcbBubbleText">' + escapeHtml(message.text || '') + '</p>' : '',
              attachments.length ? '<div class="vcAhcbBubbleAttachments">' + attachments.map(attachmentMarkup).join('') + '</div>' : '',
              '<span class="vcAhcbBubbleTime">' + escapeHtml(formatDate(message.time || '')) + '</span>',
              '</div>',
              '</article>'
            ].join('');
          }).join('');

        Array.from(messagesRoot.querySelectorAll('[data-vc-ahcb-reply-to]')).forEach(function (button) {
          button.addEventListener('click', function () {
            const message = findMessageById(button.getAttribute('data-vc-ahcb-reply-to') || '');
            setReply(message);
            messageInput.focus();
          });
        });

        messagesRoot.scrollTop = messagesRoot.scrollHeight;

        visitorRoot.innerHTML = [
          field('Name', thread.user_name),
          field('Mobile Number', thread.contact_number),
          field('Email Address', thread.email_address),
          field('Concern', thread.concern),
          field('Status', thread.status),
          field('Assigned To', thread.assigned_admin_name || 'Unassigned'),
          field('Created', formatDate(thread.created_at)),
          field('Last Message', formatDate(thread.last_message_at))
        ].join('');

        const context = thread.context || {};
        contextRoot.innerHTML = [
          field('Current Page', thread.page_title || thread.page_url),
          field('Page URL', thread.page_url),
          field('IP Address', thread.ip_address),
          field('Referrer', context.referrer),
          field('Device / Browser', [context.viewport, context.user_agent].filter(Boolean).join(' | ')),
          field('Language', context.language),
          field('Timezone', context.timezone)
        ].join('');

        updateComposerState();
      }

      async function loadThreads(preserveSelection) {
        const query = state.filter === 'all' ? '' : '?status=' + encodeURIComponent(state.filter);
        const data = await fetchJson(config.listUrl + query);
        state.threads = Array.isArray(data.threads) ? data.threads : [];
        renderStats(data.counts || {});
        renderThreads();

        if (state.selectedThreadUuid) {
          const exists = state.threads.some(function (thread) {
            return thread.thread_uuid === state.selectedThreadUuid;
          });

          if (exists) {
            await selectThread(state.selectedThreadUuid, false, true);
            return;
          }
        }

        if (!preserveSelection || !state.selectedThreadUuid) {
          const first = state.threads[0];
          if (first) {
            await selectThread(first.thread_uuid, true, true);
            return;
          }
        }

        state.selectedThread = null;
        state.selectedThreadUuid = '';
        renderSelectedThread();
      }

      async function selectThread(threadUuid, updateUrl, markRead) {
        const previousThread = state.selectedThreadUuid;
        state.selectedThreadUuid = String(threadUuid || '');
        if (previousThread !== state.selectedThreadUuid) {
          resetComposer();
        }
        const suffix = markRead === false ? '&mark_read=0' : '';
        const data = await fetchJson(config.threadUrl + '?thread=' + encodeURIComponent(state.selectedThreadUuid) + suffix);
        state.selectedThread = data.thread || null;
        renderThreads();
        renderSelectedThread();

        if (updateUrl && window.history && window.history.replaceState) {
          const url = new URL(window.location.href);
          url.searchParams.set('thread', state.selectedThreadUuid);
          window.history.replaceState({}, '', url.toString());
        }
      }

      function stopNotificationForThread() {
        if (typeof window.vcHcbStopNotifySound === 'function') {
          window.vcHcbStopNotifySound();
        }

        if (state.selectedThreadUuid && typeof window.vcHcbSnoozeThread === 'function') {
          window.vcHcbSnoozeThread(state.selectedThreadUuid, 120000);
        }
      }

      async function postJsonAction(action) {
        const data = await fetchJson(config.sendUrl, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            action: action,
            thread_uuid: state.selectedThreadUuid
          })
        });

        state.selectedThread = data.thread || null;
        renderSelectedThread();
        await loadThreads(true);
      }

      async function postMessageAction() {
        const message = String(messageInput.value || '').trim();
        if ((message === '' && state.attachments.length < 1) || !state.selectedThreadUuid || state.loading) {
          return;
        }

        state.loading = true;
        updateComposerState();
        stopNotificationForThread();

        try {
          const formData = new FormData();
          formData.append('action', 'send');
          formData.append('thread_uuid', state.selectedThreadUuid);
          formData.append('message', message);
          formData.append('reply_to_id', state.replyTo ? state.replyTo.id : '');
          state.attachments.forEach(function (entry) {
            formData.append('attachment_files[]', entry.file, entry.file.name);
          });

          const data = await fetchJson(config.sendUrl, {
            method: 'POST',
            body: formData
          });

          state.selectedThread = data.thread || null;
          resetComposer();
          renderSelectedThread();
          await loadThreads(true);
          messageInput.focus();
        } catch (error) {
          window.alert(error.message);
        } finally {
          state.loading = false;
          updateComposerState();
        }
      }

      function resetComposer() {
        messageInput.value = '';
        state.attachments = [];
        state.replyTo = null;
        imageInput.value = '';
        fileInput.value = '';
        renderReplyBar();
        renderSelectedAttachments();
        autoResizeInput();
      }

      function updateComposerState() {
        const thread = state.selectedThread;
        const isClosed = !thread || thread.status === 'closed';

        messageInput.disabled = isClosed;
        emojiToggle.disabled = isClosed;
        imageTrigger.disabled = isClosed;
        fileTrigger.disabled = isClosed;
        sendButton.disabled = isClosed || state.loading;
      }

      function autoResizeInput() {
        messageInput.style.height = 'auto';
        messageInput.style.height = Math.min(messageInput.scrollHeight, 132) + 'px';
      }

      function insertAtCursor(value) {
        const start = messageInput.selectionStart || 0;
        const end = messageInput.selectionEnd || 0;
        const current = messageInput.value || '';
        messageInput.value = current.slice(0, start) + value + current.slice(end);
        messageInput.selectionStart = messageInput.selectionEnd = start + value.length;
        autoResizeInput();
        messageInput.focus();
      }

      function handleFiles(fileList) {
        Array.from(fileList || []).forEach(function (file) {
          const extension = String(file.name.split('.').pop() || '').toLowerCase();
          if (allowedExtensions.indexOf(extension) === -1) {
            window.alert('Only JPG, JPEG, PNG, and PDF files are allowed.');
            return;
          }

          if (file.size > maxAttachmentSize) {
            window.alert('Each attachment must be 10 MB or smaller.');
            return;
          }

          const key = [file.name, file.size, file.lastModified].join('|');
          const exists = state.attachments.some(function (entry) {
            return entry.key === key;
          });
          if (exists) {
            return;
          }

          state.attachments.push({
            key: key,
            file: file
          });
        });

        renderSelectedAttachments();
      }

      searchInput.addEventListener('input', function () {
        state.search = searchInput.value || '';
        renderThreads();
      });

      filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
          state.filter = button.getAttribute('data-filter') || 'all';
          filterButtons.forEach(function (item) {
            item.classList.toggle('is-active', item === button);
          });
          loadThreads(false).catch(function (error) {
            window.alert(error.message);
          });
        });
      });

      sendButton.addEventListener('click', function () {
        postMessageAction();
      });

      messageInput.addEventListener('input', function () {
        autoResizeInput();
      });

      messageInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey) {
          event.preventDefault();
          postMessageAction();
        }
      });

      claimButton.addEventListener('click', async function () {
        if (!state.selectedThreadUuid) {
          return;
        }

        stopNotificationForThread();
        try {
          await postJsonAction('claim');
        } catch (error) {
          window.alert(error.message);
        }
      });

      closeButton.addEventListener('click', async function () {
        if (!state.selectedThreadUuid || !window.confirm('Close this chat conversation?')) {
          return;
        }

        try {
          await postJsonAction('close');
        } catch (error) {
          window.alert(error.message);
        }
      });

      replyClear.addEventListener('click', function () {
        setReply(null);
      });

      emojiToggle.addEventListener('click', function (event) {
        event.stopPropagation();
        emojiPicker.hidden = !emojiPicker.hidden;
        emojiToggle.classList.toggle('is-active', !emojiPicker.hidden);
      });

      imageTrigger.addEventListener('click', function () {
        if (!imageTrigger.disabled) {
          imageInput.click();
        }
      });

      fileTrigger.addEventListener('click', function () {
        if (!fileTrigger.disabled) {
          fileInput.click();
        }
      });

      imageInput.addEventListener('change', function () {
        handleFiles(imageInput.files);
        imageInput.value = '';
      });

      fileInput.addEventListener('change', function () {
        handleFiles(fileInput.files);
        fileInput.value = '';
      });

      document.addEventListener('click', function (event) {
        const target = event.target;
        if (!emojiPicker.hidden && !emojiPicker.contains(target) && target !== emojiToggle) {
          emojiPicker.hidden = true;
          emojiToggle.classList.remove('is-active');
        }
      });

      async function boot() {
        try {
          renderEmojiPicker();
          await loadThreads(false);
        } catch (error) {
          listRoot.innerHTML = '<div class="vcAhcbEmpty">' + escapeHtml(error.message) + '</div>';
        }
      }

      boot();
      window.setInterval(function () {
        loadThreads(true).catch(function () {
        });
      }, 5000);
    })();
  </script>
</body>

</html>
