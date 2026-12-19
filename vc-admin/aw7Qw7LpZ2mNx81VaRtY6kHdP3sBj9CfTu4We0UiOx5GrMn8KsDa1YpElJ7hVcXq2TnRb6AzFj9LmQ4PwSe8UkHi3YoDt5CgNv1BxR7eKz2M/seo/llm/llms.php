<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcLlmProjectRoot = realpath(dirname(__DIR__, 4));
if ($vcLlmProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

require_once $vcLlmProjectRoot . '/vc-admin/vc-secure/vc-auth.php';

$vcLlmFileName = defined('VC_LLM_FILE_NAME') ? (string) VC_LLM_FILE_NAME : 'llms.txt';
$vcLlmAllowedFiles = array('llms.txt', 'llms-full.txt', 'llms-main.txt');
if (!in_array($vcLlmFileName, $vcLlmAllowedFiles, true)) {
    http_response_code(400);
    exit('Invalid LLM file requested.');
}

$vcLlmFilePath = $vcLlmProjectRoot . DIRECTORY_SEPARATOR . $vcLlmFileName;
$vcLlmNotice = '';
$vcLlmError = '';

if (!is_file($vcLlmFilePath)) {
    if (@file_put_contents($vcLlmFilePath, '', LOCK_EX) === false) {
        $vcLlmError = $vcLlmFileName . ' could not be created in the website root.';
    } else {
        $vcLlmNotice = $vcLlmFileName . ' was created in the website root.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vcLlmToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if (!vc_admin_verify_csrf($vcLlmToken)) {
        $vcLlmError = 'Your session token expired. Refresh this page and try again.';
    } else {
        $vcLlmContent = isset($_POST['content']) ? (string) $_POST['content'] : '';
        if (strlen($vcLlmContent) > 2097152) {
            $vcLlmError = 'The file is too large. Maximum editor size is 2 MB.';
        } elseif (@file_put_contents($vcLlmFilePath, $vcLlmContent, LOCK_EX) === false) {
            $vcLlmError = $vcLlmFileName . ' could not be saved. Check root-folder write permissions.';
        } else {
            $vcLlmNotice = $vcLlmFileName . ' saved successfully.';
        }
    }
}

$vcLlmContent = is_file($vcLlmFilePath) ? file_get_contents($vcLlmFilePath) : '';
if ($vcLlmContent === false) {
    $vcLlmContent = '';
    $vcLlmError = $vcLlmFileName . ' could not be read.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require_once '../../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcLlmPage .content-wrapper { background: linear-gradient(145deg, #f6f9fd, #edf3fa); }
    .vcLlmShell { display: grid; gap: 18px; }
    .vcLlmHead { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; flex-wrap: wrap; }
    .vcLlmTitle { margin: 0; color: #10233f; font-size: 24px; font-weight: 700; }
    .vcLlmCopy { max-width: 780px; margin: 8px 0 0; color: #64748b; line-height: 1.65; }
    .vcLlmCard { padding: 22px; border: 1px solid #dce6f1; border-radius: 18px; background: #fff; box-shadow: 0 14px 38px rgba(15, 35, 63, .07); }
    .vcLlmAlert { padding: 12px 15px; border-radius: 10px; font-size: 14px; }
    .vcLlmAlert.ok { color: #166534; background: #dcfce7; }
    .vcLlmAlert.error { color: #991b1b; background: #fee2e2; }
    .vcLlmEditor { width: 100%; min-height: 560px; padding: 18px; resize: vertical; border: 1px solid #ccd9e7; border-radius: 12px; background: #0f172a; color: #dbeafe; font: 14px/1.65 Consolas, Monaco, monospace; tab-size: 2; }
    .vcLlmEditor:focus { border-color: #2563eb; outline: 3px solid rgba(37, 99, 235, .13); }
    .vcLlmActions { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 16px; flex-wrap: wrap; }
    .vcLlmPath { color: #64748b; font-size: 13px; }
    .vcLlmSave { min-height: 42px; padding: 0 22px; border: 0; border-radius: 11px; background: #1769e0; color: #fff; font-weight: 600; cursor: pointer; }
  </style>
</head>
<body class="vcLlmPage">
  <div class="container-scroller">
    <?php require_once '../../../vc-includes/vc-h.php'; ?>
    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../../vc-includes/vc-sb.php'; ?>
      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcLlmShell">
            <div class="vcLlmHead">
              <div>
                <h1 class="vcLlmTitle"><?php echo htmlspecialchars($vcLlmFileName, ENT_QUOTES, 'UTF-8'); ?> Manager</h1>
                <p class="vcLlmCopy">Edit the live root file directly. If it does not exist, this manager creates it automatically.</p>
              </div>
            </div>
            <?php if ($vcLlmNotice !== ''): ?><div class="vcLlmAlert ok"><?php echo htmlspecialchars($vcLlmNotice, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if ($vcLlmError !== ''): ?><div class="vcLlmAlert error"><?php echo htmlspecialchars($vcLlmError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <form method="post" class="vcLlmCard">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(vc_admin_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
              <textarea class="vcLlmEditor" name="content" spellcheck="false" aria-label="<?php echo htmlspecialchars($vcLlmFileName, ENT_QUOTES, 'UTF-8'); ?> content"><?php echo htmlspecialchars($vcLlmContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></textarea>
              <div class="vcLlmActions">
                <span class="vcLlmPath">Root file: <code>/<?php echo htmlspecialchars($vcLlmFileName, ENT_QUOTES, 'UTF-8'); ?></code></span>
                <button class="vcLlmSave" type="submit">Save <?php echo htmlspecialchars($vcLlmFileName, ENT_QUOTES, 'UTF-8'); ?></button>
              </div>
            </form>
          </div>
        </div>
        <?php require_once '../../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>
  <?php require_once '../../../vc-includes/vc-fLnk.php'; ?>
</body>
</html>
