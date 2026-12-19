<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcCodeEditorAdminRoot = realpath(dirname(__DIR__, 2));
$vcCodeEditorProjectRoot = realpath(dirname(__DIR__, 4));

if ($vcCodeEditorAdminRoot === false || $vcCodeEditorProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

require_once $vcCodeEditorProjectRoot . '/vc-admin/vc-secure/vc-auth.php';
vc_admin_guard_admin_request();

$currentRoute = strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: '';
$routeBase = dirname(dirname($currentRoute));
$backHref = rtrim(($routeBase === '.' || $routeBase === DIRECTORY_SEPARATOR ? '' : $routeBase), '/\\') . '/../dsh';

function cdg_root(): string
{
    static $root = null;
    if ($root !== null) {
        return $root;
    }

    $projectRoot = @realpath(dirname(__DIR__, 4));
    if ($projectRoot !== false && is_dir($projectRoot)) {
        $root = str_replace('\\', '/', $projectRoot);
        return $root;
    }

    $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
    $realDoc = @realpath($docRoot);
    if ($realDoc !== false && is_dir($realDoc)) {
        $root = str_replace('\\', '/', $realDoc);
        return $root;
    }

    $root = str_replace('\\', '/', $docRoot);
    return $root;
}

function cdg_abs(string $rel): string
{
    $root = cdg_root();
    $rel = str_replace('\\', '/', $rel);
    $rel = implode(
        '/',
        array_filter(
            array_map(
                static function (string $part): string {
                    return ($part === '..' || $part === '.') ? '' : $part;
                },
                explode('/', $rel)
            ),
            static fn($value): bool => $value !== ''
        )
    );
    $rel = ltrim(str_replace("\0", '', $rel), '/');
    $abs = $rel === '' ? $root : $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    $real = @realpath($abs);

    if ($real !== false) {
        $normReal = str_replace('\\', '/', $real);
        $normRoot = str_replace('\\', '/', $root);
        if (stripos($normReal, $normRoot) !== 0) {
            throw new RuntimeException('Access denied.');
        }
    }

    return $abs;
}

function cdg_rel(string $abs): string
{
    $root = cdg_root();
    $normAbs = str_replace('\\', '/', $abs);
    $normRoot = str_replace('\\', '/', $root);
    if (stripos($normAbs, $normRoot) === 0) {
        return ltrim(substr($normAbs, strlen($normRoot)), '/');
    }
    return ltrim(str_replace(array('\\', $root), array('/', ''), $abs), '/');
}

function cdg_children(string $rel): array
{
    $abs = cdg_abs($rel);

    if (!is_dir($abs)) {
        throw new RuntimeException('Not a directory.');
    }

    $skip = array('.git', '.svn', 'node_modules', '__pycache__', '.idea', '.vscode');
    $dirs = array();
    $files = array();

    foreach (new DirectoryIterator($abs) as $item) {
        if ($item->isDot()) {
            continue;
        }

        $name = $item->getFilename();

        if (in_array($name, $skip, true)) {
            continue;
        }

        $itemRel = ($rel !== '' ? $rel . '/' : '') . $name;

        if ($item->isDir()) {
            $dirs[] = array(
                'name' => $name,
                'path' => $itemRel,
                'type' => 'dir',
            );
            continue;
        }

        $files[] = array(
            'name' => $name,
            'path' => $itemRel,
            'type' => 'file',
            'size' => $item->getSize(),
            'ext' => strtolower($item->getExtension()),
        );
    }

    usort($dirs, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
    usort($files, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));

    return array_merge($dirs, $files);
}

function cdg_read(string $rel): array
{
    $abs = cdg_abs($rel);

    if (!is_file($abs)) {
        throw new RuntimeException('File not found.');
    }

    if (filesize($abs) > 3 * 1024 * 1024) {
        throw new RuntimeException('File too large to edit (max 3 MB).');
    }

    $source = @file_get_contents($abs);

    if ($source === false) {
        throw new RuntimeException('Could not read file.');
    }

    if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', substr($source, 0, 1024))) {
        throw new RuntimeException('Binary files cannot be edited.');
    }

    return array(
        'content' => $source,
        'size' => filesize($abs),
    );
}

function cdg_save(string $rel, string $content): void
{
    $abs = cdg_abs($rel);

    if (!is_file($abs)) {
        throw new RuntimeException('File not found.');
    }

    if (file_put_contents($abs, $content, LOCK_EX) === false) {
        throw new RuntimeException('Could not save. Check permissions.');
    }
}

function cdg_create_file(string $rel): void
{
    $abs = cdg_abs($rel);

    if (file_exists($abs)) {
        throw new RuntimeException('File already exists.');
    }

    if (!is_dir(dirname($abs))) {
        throw new RuntimeException('Parent folder does not exist.');
    }

    if (file_put_contents($abs, '', LOCK_EX) === false) {
        throw new RuntimeException('Could not create file.');
    }
}

function cdg_create_folder(string $rel): void
{
    $abs = cdg_abs($rel);

    if (file_exists($abs)) {
        throw new RuntimeException('Already exists.');
    }

    if (!mkdir($abs, 0755, true)) {
        throw new RuntimeException('Could not create folder.');
    }
}

function cdg_rename_item(string $rel, string $newName): string
{
    if ($newName === '' || strpos($newName, '/') !== false || strpos($newName, '\\') !== false || strpos($newName, '..') !== false) {
        throw new RuntimeException('Invalid name.');
    }

    $abs = cdg_abs($rel);

    if (!file_exists($abs)) {
        throw new RuntimeException('Item not found.');
    }

    $newAbs = dirname($abs) . DIRECTORY_SEPARATOR . $newName;

    if (file_exists($newAbs)) {
        throw new RuntimeException('Name already in use.');
    }

    if (!rename($abs, $newAbs)) {
        throw new RuntimeException('Could not rename.');
    }

    return cdg_rel($newAbs);
}

function cdg_delete_item(string $rel): void
{
    $abs = cdg_abs($rel);

    if (!file_exists($abs)) {
        throw new RuntimeException('Not found.');
    }

    if (is_dir($abs)) {
        cdg_rmdir($abs);
        return;
    }

    if (!unlink($abs)) {
        throw new RuntimeException('Could not delete file.');
    }
}

function cdg_rmdir(string $abs): void
{
    foreach (new DirectoryIterator($abs) as $item) {
        if ($item->isDot()) {
            continue;
        }

        if ($item->isDir()) {
            cdg_rmdir($item->getPathname());
        } else {
            unlink($item->getPathname());
        }
    }

    rmdir($abs);
}

function cdg_upload(string $rel, array $files, array $relPaths = array()): array
{
    $targetDir = cdg_abs($rel);

    if (!is_dir($targetDir)) {
        if (!@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Target directory not found.');
        }
        @chmod($targetDir, 0755);
    }

    $uploaded = 0;
    $errors = array();
    $createdFolders = array();

    $names = (array) ($files['name'] ?? array());
    $tmpNames = (array) ($files['tmp_name'] ?? array());
    $errorCodes = (array) ($files['error'] ?? array());

    foreach ($names as $idx => $origName) {
        if ($origName === '' || !isset($tmpNames[$idx])) {
            continue;
        }

        $errCode = $errorCodes[$idx] ?? UPLOAD_ERR_OK;
        if ($errCode !== UPLOAD_ERR_OK) {
            if ($errCode !== UPLOAD_ERR_NO_FILE) {
                $errors[] = "Upload error for {$origName} (code: {$errCode})";
            }
            continue;
        }

        $tmpFile = $tmpNames[$idx];
        if (!is_uploaded_file($tmpFile)) {
            continue;
        }

        $subPath = isset($relPaths[$idx]) ? trim((string) $relPaths[$idx]) : '';
        if ($subPath !== '') {
            $subPath = ltrim(str_replace(array('..', "\0"), '', str_replace('\\', '/', $subPath)), '/');
            $destAbs = $targetDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subPath);
            $subParts = explode('/', $subPath);
            if (count($subParts) > 1) {
                $createdFolders[] = ($rel !== '' ? $rel . '/' : '') . $subParts[0];
            }
        } else {
            $baseName = basename(str_replace(array('..', "\0", '/', '\\'), '', (string) $origName));
            if ($baseName === '') {
                continue;
            }
            $destAbs = $targetDir . DIRECTORY_SEPARATOR . $baseName;
        }

        $destDir = dirname($destAbs);
        if (!is_dir($destDir)) {
            if (!@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
                $errors[] = "Failed to create directory for {$origName}";
                continue;
            }
            @chmod($destDir, 0755);
        }

        if (move_uploaded_file($tmpFile, $destAbs)) {
            @chmod($destAbs, 0644);
            $uploaded++;
        } else {
            $errors[] = "Failed to save {$origName}";
        }
    }

    return array(
        'uploaded' => $uploaded,
        'errors' => $errors,
        'created_folders' => array_values(array_unique($createdFolders)),
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cdg_action'])) {
    header('Content-Type: application/json; charset=UTF-8');

    try {
        $action = (string) $_POST['cdg_action'];
        $path = ltrim(str_replace(array('..', "\0"), '', str_replace('\\', '/', (string) ($_POST['path'] ?? ''))), '/');

        switch ($action) {
            case 'children':
                echo json_encode(array('ok' => true, 'data' => cdg_children($path)));
                break;

            case 'read':
                echo json_encode(array('ok' => true, 'data' => cdg_read($path)));
                break;

            case 'save':
                $content = isset($_POST['content_b64']) && $_POST['content_b64'] !== ''
                    ? base64_decode((string) $_POST['content_b64'], true)
                    : (string) ($_POST['content'] ?? '');
                if ($content === false) {
                    $content = (string) ($_POST['content'] ?? '');
                }
                cdg_save($path, $content);
                echo json_encode(array('ok' => true));
                break;

            case 'create_file':
                cdg_create_file($path);
                echo json_encode(array('ok' => true));
                break;

            case 'create_folder':
                cdg_create_folder($path);
                echo json_encode(array('ok' => true));
                break;

            case 'rename':
                $newName = trim((string) ($_POST['new_name'] ?? ''));
                $newPath = cdg_rename_item($path, $newName);
                echo json_encode(array('ok' => true, 'new_path' => $newPath));
                break;

            case 'delete':
                cdg_delete_item($path);
                echo json_encode(array('ok' => true));
                break;

            case 'upload':
                $relPaths = isset($_POST['rel_paths']) ? (array) $_POST['rel_paths'] : array();
                $res = cdg_upload($path, $_FILES['files'] ?? array(), $relPaths);
                $isOk = empty($res['errors']) || $res['uploaded'] > 0;
                echo json_encode(array(
                    'ok' => $isOk,
                    'uploaded' => $res['uploaded'],
                    'errors' => $res['errors'],
                    'created_folders' => $res['created_folders'] ?? array()
                ));
                break;

            default:
                throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $exception) {
        echo json_encode(array('ok' => false, 'error' => $exception->getMessage()));
    }

    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Code Editor</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif}

[data-theme="dark"]{
  --bg:#1e1e1e;--bg2:#252526;--bg3:#2d2d30;--bd:#3e3e42;
  --tx:#cccccc;--txm:#858585;--ac:#007acc;
  --tbar:#3c3c3c;--tabbg:#2d2d30;--tabac:#1e1e1e;--tabhv:#2a2d2e;
  --thv:#2a2d2e;--tact:#094771;--sbbar:#007acc;
  --ctxbg:#252526;--ctxbd:#454545;--inbg:#3c3c3c;--inbd:#575757;
  --shadow:rgba(0,0,0,.5)
}
[data-theme="light"]{
  --bg:#ffffff;--bg2:#f3f3f3;--bg3:#ececec;--bd:#e1e1e1;
  --tx:#333333;--txm:#717171;--ac:#0078d4;
  --tbar:#dddddd;--tabbg:#ececec;--tabac:#ffffff;--tabhv:#e8e8e8;
  --thv:#e8e8e8;--tact:#cce8ff;--sbbar:#007acc;
  --ctxbg:#f3f3f3;--ctxbd:#c8c8c8;--inbg:#ffffff;--inbd:#c8c8c8;
  --shadow:rgba(0,0,0,.2)
}

.shell{display:flex;flex-direction:column;height:100vh;background:var(--bg);color:var(--tx)}
.tbar{display:flex;align-items:center;gap:6px;padding:0 10px;height:38px;background:var(--tbar);border-bottom:1px solid var(--bd);flex-shrink:0}
.tbar-back{display:flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:var(--txm);text-decoration:none;padding:4px 8px;border-radius:4px;transition:all .15s;border:1px solid transparent}
.tbar-back:hover{color:var(--tx);border-color:var(--bd);background:var(--bg3)}
.tbar-sep{width:1px;height:18px;background:var(--bd);margin:0 2px}
.tbar-logo{display:flex;align-items:center;gap:6px;font-size:13px;font-weight:700;color:var(--tx)}
.tbar-logo i{color:#007acc;font-size:16px}
.tbar-path{font-size:11px;color:var(--txm);font-family:ui-monospace,monospace;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;padding:0 8px}
.tbar-btn{display:flex;align-items:center;gap:5px;padding:4px 10px;border-radius:4px;border:none;font-size:12px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.tbar-save{background:#007acc;color:#fff}
.tbar-save:hover:not(:disabled){background:#0098e6}
.tbar-save:disabled{opacity:.45;cursor:default}
.tbar-icon{background:transparent;color:var(--txm);border:1px solid var(--bd)}
.tbar-icon:hover{color:var(--tx);background:var(--bg3)}

.main{display:flex;flex:1;overflow:hidden}
.sidebar{width:240px;min-width:100px;max-width:520px;display:flex;flex-direction:column;background:var(--bg2);border-right:1px solid var(--bd);flex-shrink:0;overflow:hidden}
.sb-hd{display:flex;align-items:center;justify-content:space-between;padding:7px 10px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--txm);flex-shrink:0;border-bottom:1px solid var(--bd)}
.sb-acts{display:flex;gap:2px}
.ib{width:22px;height:22px;border:none;background:transparent;color:var(--txm);border-radius:3px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:14px;transition:all .15s}
.ib:hover{color:var(--tx);background:var(--bg3)}
.tree{flex:1;overflow-y:auto;overflow-x:hidden;padding-bottom:24px}
.tree::-webkit-scrollbar{width:6px}
.tree::-webkit-scrollbar-track{background:transparent}
.tree::-webkit-scrollbar-thumb{background:var(--bd);border-radius:3px}
.ti{display:flex;align-items:center;gap:3px;cursor:pointer;font-size:13px;color:var(--tx);white-space:nowrap;user-select:none;transition:background .1s;min-height:22px}
.ti:hover{background:var(--thv)}
.ti.active{background:var(--tact)}
.ti .arr{font-size:9px;color:var(--txm);width:14px;text-align:center;flex-shrink:0;transition:transform .15s}
.ti.open .arr{transform:rotate(90deg)}
.ti .ic{font-size:13px;flex-shrink:0}
.ti .nm{overflow:hidden;text-overflow:ellipsis;flex:1;padding-right:6px}
.tch{display:none}
.tch.open{display:block}

.rz{width:4px;cursor:col-resize;flex-shrink:0;background:transparent;transition:background .2s;position:relative}
.rz:hover,.rz.on{background:#007acc}

.eda{flex:1;display:flex;flex-direction:column;overflow:hidden}
.tabs{display:flex;background:var(--tabbg);border-bottom:1px solid var(--bd);overflow-x:auto;flex-shrink:0;scrollbar-width:none}
.tabs::-webkit-scrollbar{display:none}
.tab{display:flex;align-items:center;gap:5px;padding:0 10px;height:34px;font-size:12px;color:var(--txm);cursor:pointer;border-right:1px solid var(--bd);white-space:nowrap;flex-shrink:0;transition:background .1s;position:relative;min-width:0}
.tab:hover{background:var(--tabhv);color:var(--tx)}
.tab.active{background:var(--tabac);color:var(--tx)}
.tab.active::after{content:'';position:absolute;bottom:0;left:0;right:0;height:2px;background:#007acc}
.tab .tn{max-width:110px;overflow:hidden;text-overflow:ellipsis}
.tab .tc{font-size:15px;color:var(--txm);width:18px;height:18px;border-radius:3px;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all .15s;line-height:1}
.tab .tc:hover{background:var(--bg3);color:var(--tx)}
.tab .td{width:8px;height:8px;border-radius:50%;background:#e8c000;flex-shrink:0;display:none}
.tab.mod .td{display:block}
.tab.mod .tc{display:none}

.ed-wrap{flex:1;position:relative;overflow:hidden}
#monacoEl{position:absolute;inset:0}
.welcome{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--txm);pointer-events:none;z-index:1;background:var(--bg)}
.welcome i{font-size:52px;margin-bottom:16px;opacity:.2}
.welcome h3{font-size:20px;font-weight:700;color:var(--tx);opacity:.5;margin-bottom:6px}
.welcome p{font-size:13px;opacity:.7}
.welcome kbd{background:var(--bg3);border:1px solid var(--bd);border-radius:3px;padding:2px 6px;font-size:11px;font-family:ui-monospace,monospace}

.sbar{height:22px;background:var(--sbbar);display:flex;align-items:center;padding:0 10px;gap:14px;flex-shrink:0}
.sbar span{font-size:11px;color:#fff;cursor:default;white-space:nowrap}
.sbar .ssep{opacity:.4}
.sbar .sright{margin-left:auto}

.ctx{position:fixed;background:var(--ctxbg);border:1px solid var(--ctxbd);border-radius:5px;box-shadow:0 4px 20px var(--shadow);z-index:9999;min-width:175px;padding:3px 0;display:none}
.ctx.on{display:block}
.ctx-item{padding:6px 14px;font-size:12px;color:var(--tx);cursor:pointer;display:flex;align-items:center;gap:9px}
.ctx-item:hover{background:var(--ac);color:#fff}
.ctx-item i{font-size:13px;width:15px;flex-shrink:0}
.ctx-sep{height:1px;background:var(--ctxbd);margin:3px 0}
.ctx-item.danger:hover{background:#d73a49}

.mbg{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:10000;display:none;align-items:center;justify-content:center}
.mbg.on{display:flex}
.modal{background:var(--bg2);border:1px solid var(--bd);border-radius:7px;padding:20px;width:340px;box-shadow:0 8px 32px var(--shadow)}
.modal h4{font-size:14px;font-weight:700;color:var(--tx);margin-bottom:10px}
.modal input{width:100%;background:var(--inbg);border:1px solid var(--inbd);border-radius:4px;padding:7px 10px;font-size:13px;color:var(--tx);outline:none;font-family:ui-monospace,monospace}
.modal input:focus{border-color:#007acc;box-shadow:0 0 0 2px rgba(0,122,204,.25)}
.modal-acts{display:flex;justify-content:flex-end;gap:8px;margin-top:12px}
.mbtn{padding:5px 14px;border-radius:4px;border:none;font-size:12px;font-weight:600;cursor:pointer;transition:background .15s}
.mbtn-ok{background:#007acc;color:#fff}
.mbtn-ok:hover{background:#0098e6}
.mbtn-cancel{background:var(--bg3);color:var(--tx);border:1px solid var(--bd)}
.mbtn-cancel:hover{background:var(--bd)}

.toast{position:fixed;bottom:36px;right:16px;padding:9px 16px;border-radius:5px;font-size:12px;font-weight:600;z-index:99999;opacity:0;transform:translateY(8px);transition:all .25s;pointer-events:none;max-width:320px}
.toast.on{opacity:1;transform:translateY(0)}
.toast.ok{background:#2ea043;color:#fff}
.toast.err{background:#d73a49;color:#fff}
.toast.info{background:#007acc;color:#fff}

/* Find Widget & Search Styling */
.find-widget{
  position:absolute;
  top:8px;
  right:20px;
  z-index:45;
  background:var(--bg2, #252526);
  border:1px solid var(--ctxbd, #454545);
  border-radius:4px;
  box-shadow:0 4px 18px var(--shadow, rgba(0,0,0,.6));
  padding:5px 6px;
  width:330px;
  display:none;
  flex-direction:column;
  gap:4px;
  font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
  user-select:none;
}
.fw-row{display:flex;align-items:center;gap:4px}
.fw-input-wrap{flex:1;position:relative;display:flex;align-items:center}
.fw-input{
  width:100%;
  height:24px;
  background:var(--inbg, #1e1e1e);
  border:1px solid var(--inbd, #3c3c3c);
  border-radius:3px;
  padding:2px 6px;
  font-size:12px;
  color:var(--tx, #cccccc);
  font-family:'Cascadia Code','Fira Code','JetBrains Mono',ui-monospace,monospace;
  outline:none;
}
.fw-input:focus{
  border-color:#007acc;
  box-shadow:0 0 0 1px #007acc;
}
.fw-btns{display:flex;align-items:center;gap:2px}
.fw-btn{
  height:24px;
  min-width:22px;
  padding:0 5px;
  background:transparent;
  border:1px solid transparent;
  border-radius:3px;
  color:var(--tx, #cccccc);
  font-size:13px;
  cursor:pointer;
  display:flex;
  align-items:center;
  justify-content:center;
  transition:all .1s;
}
.fw-btn:hover{
  background:var(--bg3, #2d2d30);
  border-color:var(--bd, #3e3e42);
}
.fw-btn-all{
  background:var(--bg3, #2d2d30);
  border:1px solid var(--bd, #3e3e42);
  font-weight:600;
  font-size:11px;
  padding:0 8px;
  color:#ffffff;
}
.fw-btn-all:hover{
  background:#007acc !important;
  border-color:#007acc !important;
  color:#ffffff !important;
}
.fw-btn-close{
  font-size:16px;
  color:var(--txm, #858585);
  line-height:1;
}
.fw-btn-close:hover{
  color:#ffffff;
  background:rgba(255,255,255,.1);
}
.fw-subrow{
  display:flex;
  align-items:center;
  padding:0 2px;
  font-size:11px;
  color:var(--txm, #858585);
}
.fw-toggle-rep{
  width:16px;
  height:16px;
  display:flex;
  align-items:center;
  justify-content:center;
  background:transparent;
  border:none;
  color:var(--txm, #858585);
  font-size:13px;
  font-weight:bold;
  cursor:pointer;
  border-radius:2px;
  padding:0;
  line-height:1;
}
.fw-toggle-rep:hover{
  color:#fff;
  background:rgba(255,255,255,.1);
}
.fw-count{
  margin-left:6px;
  flex:1;
  font-size:11px;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
}
.fw-opts{display:flex;align-items:center;gap:2px}
.fw-opt{
  height:18px;
  min-width:20px;
  padding:0 4px;
  font-size:11px;
  font-family:ui-monospace,monospace;
  background:transparent;
  border:1px solid transparent;
  border-radius:2px;
  color:var(--txm, #858585);
  cursor:pointer;
  display:flex;
  align-items:center;
  justify-content:center;
  transition:all .1s;
}
.fw-opt:hover{color:var(--tx, #ccc);background:rgba(255,255,255,.07)}
.fw-opt.active{
  color:#ffffff;
  background:rgba(0,122,204,.35);
  border-color:#007acc;
}
.fw-reprow{
  margin-top:2px;
  padding-top:4px;
  border-top:1px solid var(--bd, #3e3e42);
}
.fw-btn-act{
  background:var(--bg3, #2d2d30);
  border:1px solid var(--bd, #3e3e42);
  padding:0 8px;
  font-size:11px;
}
.fw-btn-act:hover{
  background:#007acc;
  border-color:#007acc;
  color:#fff;
}
.find-match-all{
  background-color:rgba(245, 180, 0, 0.35) !important;
  border-radius:2px;
}
.find-match-current{
  background-color:rgba(255, 120, 0, 0.65) !important;
  outline:1px solid #ff9900 !important;
  border-radius:2px;
}
@keyframes tiPulse {
  0% { background: rgba(0, 122, 204, 0.6); }
  50% { background: rgba(0, 122, 204, 0.2); }
  100% { background: rgba(0, 122, 204, 0); }
}
.ti.ti-highlight {
  animation: tiPulse 1.5s ease 2;
  border-left: 2px solid #007acc;
}
.ti.selected-dir {
  background: var(--bg3);
  outline: 1px solid var(--bd);
}
</style>
</head>
<body>
<div class="shell">
  <div class="tbar">
    <a href="<?= htmlspecialchars($backHref, ENT_QUOTES, 'UTF-8'); ?>" class="tbar-back"><i class="bi bi-arrow-left"></i> Back</a>
    <div class="tbar-sep"></div>
    <div class="tbar-logo"><i class="bi bi-code-square"></i> Code Editor</div>
    <div class="tbar-sep"></div>
    <div class="tbar-path" id="tbarPath">No file open</div>
    <button class="tbar-btn tbar-icon" id="btnTheme" onclick="toggleTheme()" title="Toggle Dark/Light"><i class="bi bi-moon-fill" id="themeIco"></i></button>
    <button class="tbar-btn tbar-icon" id="btnFind" onclick="openFindBox(false)" title="Find & Replace (Ctrl+F)"><i class="bi bi-search"></i> Find</button>
    <button class="tbar-btn tbar-icon" id="btnUploadFile" onclick="triggerUploadFiles()" title="Upload File(s)"><i class="bi bi-upload"></i> Upload</button>
    <button class="tbar-btn tbar-icon" id="btnUploadFolder" onclick="triggerUploadFolder()" title="Upload Folder"><i class="bi bi-folder-symlink"></i> Upload Folder</button>
    <button class="tbar-btn tbar-icon" id="btnNewFile" onclick="newFilePrompt()" title="New File"><i class="bi bi-file-plus"></i></button>
    <button class="tbar-btn tbar-icon" id="btnNewFolder" onclick="newFolderPrompt()" title="New Folder"><i class="bi bi-folder-plus"></i></button>
    <div class="tbar-sep"></div>
    <button class="tbar-btn tbar-save" id="btnSave" onclick="saveFile()" disabled><i class="bi bi-floppy"></i> Save</button>
  </div>

  <div class="main" id="mainArea">
    <div class="sidebar" id="sidebar">
      <div class="sb-hd">
        Explorer
        <div class="sb-acts">
          <button class="ib" onclick="triggerUploadFiles()" title="Upload File(s)"><i class="bi bi-upload"></i></button>
          <button class="ib" onclick="triggerUploadFolder()" title="Upload Folder"><i class="bi bi-folder-symlink"></i></button>
          <button class="ib" onclick="newFilePrompt()" title="New File"><i class="bi bi-file-plus"></i></button>
          <button class="ib" onclick="newFolderPrompt()" title="New Folder"><i class="bi bi-folder-plus"></i></button>
          <button class="ib" onclick="loadTree()" title="Refresh"><i class="bi bi-arrow-clockwise"></i></button>
        </div>
      </div>
      <div class="tree" id="tree"></div>
    </div>

    <div class="rz" id="rz"></div>

    <div class="eda">
      <div class="tabs" id="tabs"></div>
      <div class="ed-wrap" id="edWrap">
        <div id="monacoEl"></div>
        <div class="welcome" id="welcome">
          <i class="bi bi-code-square"></i>
          <h3>Code Editor</h3>
          <p>Click a file in the Explorer to open it.</p>
          <p style="margin-top:8px"><kbd>Ctrl+S</kbd> Save &nbsp;&nbsp; <kbd>Ctrl+W</kbd> Close tab &nbsp;&nbsp; <kbd>Ctrl+F</kbd> Find</p>
        </div>
        <div class="find-widget" id="findWidget">
          <div class="fw-row">
            <div class="fw-input-wrap">
              <input type="text" id="findInput" class="fw-input" placeholder="Find" autocomplete="off" spellcheck="false">
            </div>
            <div class="fw-btns">
              <button type="button" class="fw-btn" id="findPrevBtn" title="Previous match (Shift+Enter)">‹</button>
              <button type="button" class="fw-btn" id="findNextBtn" title="Next match (Enter)">›</button>
              <button type="button" class="fw-btn fw-btn-all" id="findAllBtn" title="Select All Occurrences (Alt+Enter)">All</button>
              <button type="button" class="fw-btn fw-btn-close" id="findCloseBtn" title="Close (Escape)">×</button>
            </div>
          </div>
          <div class="fw-row fw-subrow">
            <button type="button" class="fw-toggle-rep" id="findToggleRepBtn" title="Toggle Replace mode">+</button>
            <span class="fw-count" id="findCount">No results</span>
            <div class="fw-opts">
              <button type="button" class="fw-opt" id="findOptRegex" title="Use Regular Expression (Alt+R)">.*</button>
              <button type="button" class="fw-opt" id="findOptCase" title="Match Case (Alt+C)">Aa</button>
              <button type="button" class="fw-opt" id="findOptWord" title="Match Whole Word (Alt+W)">\b</button>
              <button type="button" class="fw-opt" id="findOptSelection" title="In Selection (Alt+L)">S</button>
            </div>
          </div>
          <div class="fw-row fw-reprow" id="findRepRow" style="display:none">
            <div class="fw-input-wrap">
              <input type="text" id="replaceInput" class="fw-input" placeholder="Replace" autocomplete="off" spellcheck="false">
            </div>
            <div class="fw-btns">
              <button type="button" class="fw-btn fw-btn-act" id="replaceOneBtn" title="Replace (Enter)">Replace</button>
              <button type="button" class="fw-btn fw-btn-act" id="replaceAllBtn" title="Replace All (Ctrl+Alt+Enter)">Replace All</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="sbar">
    <span id="sbLang">-</span>
    <span class="ssep">|</span>
    <span id="sbPos">Ln 1, Col 1</span>
    <span class="ssep">|</span>
    <span>UTF-8</span>
    <span class="ssep">|</span>
    <span id="sbIndent">Spaces: 4</span>
    <span class="sright" id="sbMsg"></span>
  </div>
</div>

<div class="ctx" id="ctx"></div>
<input type="file" id="cdgFileInput" multiple style="display:none" onchange="handleFileSelect(event)">
<input type="file" id="cdgFolderInput" webkitdirectory directory multiple style="display:none" onchange="handleFileSelect(event)">

<div class="mbg" id="mbg">
  <div class="modal">
    <h4 id="mTitle">Enter name</h4>
    <input type="text" id="mInput" autocomplete="off" spellcheck="false">
    <div class="modal-acts">
      <button class="mbtn mbtn-cancel" onclick="closeModal()">Cancel</button>
      <button class="mbtn mbtn-ok" id="mOk">OK</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script src="https://cdn.jsdelivr.net/npm/monaco-editor@0.46.0/min/vs/loader.js"></script>
<script>
'use strict';

let editor = null;
let theme = localStorage.getItem('cdgTheme') || 'dark';
let active = null;
const tabs = new Map();
let modalCallback = null;

document.documentElement.dataset.theme = theme;
document.getElementById('themeIco').className = theme === 'dark' ? 'bi bi-moon-fill' : 'bi bi-sun-fill';

window.MonacoEnvironment = {
    getWorkerUrl() {
        return `data:text/javascript;charset=utf-8,${encodeURIComponent([
            "self.MonacoEnvironment={baseUrl:'https://cdn.jsdelivr.net/npm/monaco-editor@0.46.0/min/'};",
            "importScripts('https://cdn.jsdelivr.net/npm/monaco-editor@0.46.0/min/vs/base/worker/workerMain.js');"
        ].join(''))}`;
    }
};

require.config({ paths: { vs: 'https://cdn.jsdelivr.net/npm/monaco-editor@0.46.0/min/vs' } });
require(['vs/editor/editor.main'], () => {
    editor = monaco.editor.create(document.getElementById('monacoEl'), {
        theme: theme === 'dark' ? 'vs-dark' : 'vs',
        fontSize: 14,
        fontFamily: "'Cascadia Code','Fira Code','JetBrains Mono',ui-monospace,monospace",
        fontLigatures: true,
        lineNumbers: 'on',
        minimap: { enabled: true },
        scrollBeyondLastLine: false,
        automaticLayout: true,
        tabSize: 4,
        wordWrap: 'off',
        bracketPairColorization: { enabled: true },
        smoothScrolling: true,
        cursorBlinking: 'smooth',
        renderLineHighlight: 'all',
        renderWhitespace: 'selection',
        suggestOnTriggerCharacters: true,
        quickSuggestions: true,
        overviewRulerBorder: false,
        padding: { top: 8 },
        find: {
            addExtraSpaceOnTop: false,
            autoFindInSelection: 'never',
            seedSearchStringFromSelection: 'never'
        }
    });

    editor.onDidChangeCursorPosition(e => {
        document.getElementById('sbPos').textContent = `Ln ${e.position.lineNumber}, Col ${e.position.column}`;
    });

    editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.KeyS, saveFile);
    editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.KeyW, () => { if (active) closeTab(active); });
    editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.KeyF, () => openFindBox(false));
    editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.KeyH, () => openFindBox(true));

    initFindWidget();
    loadTree();
});

function getLang(ext) {
    const map = {
        php:'php', html:'html', htm:'html', css:'css', scss:'scss', sass:'scss',
        less:'less', js:'javascript', jsx:'javascript', ts:'typescript', tsx:'typescript',
        json:'json', xml:'xml', svg:'xml', md:'markdown', sql:'sql',
        sh:'shell', bash:'shell', py:'python', rb:'ruby', go:'go',
        java:'java', cpp:'cpp', c:'c', h:'c', cs:'csharp', rs:'rust',
        yml:'yaml', yaml:'yaml', txt:'plaintext', env:'ini', ini:'ini',
        conf:'ini', htaccess:'ini', twig:'html', blade:'html', vue:'html',
        graphql:'graphql', gql:'graphql', lua:'lua', r:'r',
        dockerfile:'dockerfile', toml:'toml', tf:'hcl',
    };
    return map[ext] || 'plaintext';
}

function fileIcon(ext) {
    const images = ['png','jpg','jpeg','gif','webp','ico','bmp','svg','avif'];
    const archives = ['zip','rar','tar','gz','bz2','7z'];

    if (images.includes(ext)) return { cls:'bi-file-image', col:'#a67c52' };
    if (archives.includes(ext)) return { cls:'bi-file-zip', col:'#e8c000' };

    const map = {
        php:{cls:'bi-filetype-php',col:'#7bb0e0'},
        html:{cls:'bi-filetype-html',col:'#e34c26'},
        htm:{cls:'bi-filetype-html',col:'#e34c26'},
        css:{cls:'bi-filetype-css',col:'#264de4'},
        js:{cls:'bi-filetype-js',col:'#f7df1e'},
        ts:{cls:'bi-filetype-tsx',col:'#3178c6'},
        json:{cls:'bi-filetype-json',col:'#cbcb41'},
        xml:{cls:'bi-filetype-xml',col:'#f46623'},
        md:{cls:'bi-filetype-md',col:'#888888'},
        sql:{cls:'bi-database',col:'#e38c00'},
        py:{cls:'bi-filetype-py',col:'#3776ab'},
        sh:{cls:'bi-terminal',col:'#89e051'},
        env:{cls:'bi-shield-lock',col:'#e8c000'},
        yml:{cls:'bi-file-code',col:'#cb171e'},
        yaml:{cls:'bi-file-code',col:'#cb171e'},
        svg:{cls:'bi-filetype-svg',col:'#ffb13b'},
    };

    return map[ext] || { cls:'bi-file-code', col:'#888888' };
}

let selectedDirPath = '';

function selectDir(path, row) {
    selectedDirPath = path;
    document.querySelectorAll('.ti[data-type="dir"].selected-dir').forEach(el => el.classList.remove('selected-dir'));
    if (row) row.classList.add('selected-dir');
    const sbMsg = document.getElementById('sbMsg');
    if (sbMsg && path) {
        sbMsg.textContent = `Folder: /${path}`;
        setTimeout(() => { if (sbMsg.textContent === `Folder: /${path}`) sbMsg.textContent = ''; }, 3000);
    }
}

function loadTree(callback = null) {
    const tree = document.getElementById('tree');
    tree.innerHTML = '<div style="padding:10px 12px;font-size:12px;color:var(--txm)">Loading…</div>';
    api('children', { path: '' }).then(r => {
        tree.innerHTML = '';
        if (!r.ok) {
            tree.innerHTML = `<div style="padding:10px;color:#d73a49;font-size:12px">${esc(r.error)}</div>`;
            if (callback) callback();
            return;
        }
        buildTree(r.data || [], tree, 0);
        if (callback) callback();
    });
}

function buildTree(items, container, depth) {
    items.forEach(item => container.appendChild(makeNode(item, depth)));
}

function makeNode(item, depth) {
    const wrap = document.createElement('div');
    const paddingLeft = 8 + depth * 14;

    if (item.type === 'dir') {
        const row = document.createElement('div');
        row.className = 'ti';
        row.dataset.path = item.path;
        row.dataset.type = 'dir';
        row.style.paddingLeft = paddingLeft + 'px';
        row.innerHTML =
            `<span class="arr">&#9656;</span>` +
            `<i class="bi bi-folder2 ic" style="color:#e8c000"></i>` +
            `<span class="nm">${esc(item.name)}</span>`;

        const children = document.createElement('div');
        children.className = 'tch';

        row.addEventListener('click', e => {
            e.stopPropagation();
            selectDir(item.path, row);
            toggleDir(row, children, item.path, depth + 1);
        });
        row.addEventListener('contextmenu', e => {
            selectDir(item.path, row);
            showCtx(e, item);
        });

        wrap.appendChild(row);
        wrap.appendChild(children);
        return wrap;
    }

    const icon = fileIcon(item.ext);
    const row = document.createElement('div');
    row.className = 'ti';
    row.dataset.path = item.path;
    row.dataset.type = 'file';
    row.style.paddingLeft = paddingLeft + 'px';
    row.innerHTML =
        `<span class="arr" style="visibility:hidden">›</span>` +
        `<i class="bi ${icon.cls} ic" style="color:${icon.col}"></i>` +
        `<span class="nm">${esc(item.name)}</span>`;

    row.addEventListener('click', () => openFile(item.path, item.name));
    row.addEventListener('contextmenu', e => showCtx(e, item));
    wrap.appendChild(row);
    return wrap;
}

function toggleDir(row, childrenWrap, path, childDepth) {
    const isOpen = row.classList.contains('open');
    row.classList.toggle('open', !isOpen);
    childrenWrap.classList.toggle('open', !isOpen);

    const folderIcon = row.querySelector('.bi-folder2, .bi-folder2-open');
    if (folderIcon) {
        folderIcon.className = `bi ${isOpen ? 'bi-folder2' : 'bi-folder2-open'} ic`;
        folderIcon.style.color = '#e8c000';
    }

    if (!isOpen && childrenWrap.children.length === 0) {
        childrenWrap.innerHTML = '<div style="padding:5px 8px;font-size:11px;color:var(--txm)">Loading…</div>';
        api('children', { path }).then(r => {
            childrenWrap.innerHTML = '';
            if (r.ok) buildTree(r.data || [], childrenWrap, childDepth);
        });
    }
}

function refreshParent(path) {
    const parentPath = path.includes('/') ? path.split('/').slice(0, -1).join('/') : '';
    if (!parentPath) {
        loadTree();
        return;
    }

    const folderRow = document.querySelector(`.ti[data-path="${CSS.escape(parentPath)}"][data-type="dir"]`);
    if (!folderRow) {
        loadTree();
        return;
    }

    const childrenWrap = folderRow.nextElementSibling;
    if (childrenWrap && childrenWrap.classList.contains('tch')) {
        childrenWrap.innerHTML = '';
        const depth = Math.floor((parseInt(folderRow.style.paddingLeft, 10) - 8) / 14) + 1;
        api('children', { path: parentPath }).then(r => {
            if (r.ok) buildTree(r.data || [], childrenWrap, depth);
        });
    }
}

async function openFile(path, name) {
    document.querySelectorAll('.ti.active').forEach(el => el.classList.remove('active'));
    const treeRow = document.querySelector(`.ti[data-path="${CSS.escape(path)}"][data-type="file"]`);
    if (treeRow) treeRow.classList.add('active');

    if (tabs.has(path)) {
        switchTab(path);
        return;
    }

    toast('Opening…', 'info', 1200);

    try {
        const r = await api('read', { path });
        if (!r.ok) {
            toast(r.error || 'Could not open file.', 'err');
            return;
        }

        const ext = name.includes('.') ? name.split('.').pop().toLowerCase() : '';
        const lang = getLang(ext);
        const uri = monaco.Uri.parse('inmem:///' + path);
        const existing = monaco.editor.getModel(uri);
        if (existing) existing.dispose();

        const model = monaco.editor.createModel(r.data.content, lang, uri);
        model.onDidChangeContent(() => {
            const tab = tabs.get(path);
            if (tab && !tab.modified) {
                tab.modified = true;
                markTabMod(path, true);
            }
        });

        tabs.set(path, { model, vs: null, modified: false, name, lang });
        addTabEl(path, name);
        switchTab(path);
    } catch (e) {
        toast('Error opening file: ' + (e.message || 'Unknown error'), 'err');
        console.error('openFile error:', e);
    }
}

function switchTab(path) {
    if (!editor || !tabs.has(path)) return;

    if (active && tabs.has(active)) {
        tabs.get(active).vs = editor.saveViewState();
    }

    active = path;
    const tab = tabs.get(path);
    editor.setModel(tab.model);
    if (tab.vs) editor.restoreViewState(tab.vs);
    editor.focus();

    document.getElementById('welcome').style.display = 'none';
    document.getElementById('tbarPath').textContent = path;
    document.getElementById('sbLang').textContent = tab.lang;
    document.getElementById('btnSave').disabled = false;

    document.querySelectorAll('.tab').forEach(el => el.classList.toggle('active', el.dataset.path === path));
    document.querySelectorAll('.ti[data-type="file"]').forEach(el => {
        el.classList.toggle('active', el.dataset.path === path);
    });
}

function closeTab(path) {
    const tab = tabs.get(path);
    if (!tab) return;

    if (tab.modified && !confirm(`"${tab.name}" has unsaved changes. Close anyway?`)) {
        return;
    }

    tab.model.dispose();
    tabs.delete(path);
    document.querySelector(`.tab[data-path="${CSS.escape(path)}"]`)?.remove();

    if (active === path) {
        active = null;
        const remaining = [...tabs.keys()];
        if (remaining.length) {
            switchTab(remaining[remaining.length - 1]);
        } else {
            if (editor) editor.setModel(null);
            document.getElementById('welcome').style.display = '';
            document.getElementById('tbarPath').textContent = 'No file open';
            document.getElementById('sbLang').textContent = '-';
            document.getElementById('btnSave').disabled = true;
            document.getElementById('sbMsg').textContent = '';
        }
    }
}

function addTabEl(path, name) {
    const el = document.createElement('div');
    el.className = 'tab';
    el.dataset.path = path;
    const ext = name.includes('.') ? name.split('.').pop().toLowerCase() : '';
    const icon = fileIcon(ext);
    el.innerHTML =
        `<i class="bi ${icon.cls}" style="color:${icon.col};font-size:13px;flex-shrink:0"></i>` +
        `<span class="tn" title="${esc(path)}">${esc(name)}</span>` +
        `<span class="td"></span>` +
        `<span class="tc">×</span>`;
    el.addEventListener('click', e => {
        if (e.target.classList.contains('tc')) {
            e.stopPropagation();
            closeTab(path);
            return;
        }
        switchTab(path);
    });
    document.getElementById('tabs').appendChild(el);
    el.scrollIntoView({ behavior: 'smooth', inline: 'end' });
}

function markTabMod(path, modified) {
    document.querySelector(`.tab[data-path="${CSS.escape(path)}"]`)?.classList.toggle('mod', modified);
}

async function saveFile() {
    if (!active || !tabs.has(active)) return;

    const tab = tabs.get(active);
    document.getElementById('sbMsg').textContent = 'Saving…';
    const rawVal = tab.model.getValue();
    let b64Val = '';
    try {
        const bytes = new TextEncoder().encode(rawVal);
        let binary = '';
        const len = bytes.length;
        for (let i = 0; i < len; i += 8192) {
            binary += String.fromCharCode.apply(null, bytes.subarray(i, Math.min(i + 8192, len)));
        }
        b64Val = btoa(binary);
    } catch (_) {
        b64Val = btoa(unescape(encodeURIComponent(rawVal)));
    }
    const r = await api('save', { path: active, content_b64: b64Val });

    if (r.ok) {
        tab.modified = false;
        markTabMod(active, false);
        document.getElementById('sbMsg').textContent = 'Saved ✓';
        toast('Saved successfully.', 'ok');
        setTimeout(() => document.getElementById('sbMsg').textContent = '', 3000);
        return;
    }

    document.getElementById('sbMsg').textContent = '';
    toast('Save failed: ' + r.error, 'err');
}

function showCtx(e, item) {
    e.preventDefault();
    e.stopPropagation();

    const ctx = document.getElementById('ctx');
    let html = '';

    if (item.type === 'file') {
        html += ci('bi-pencil', 'Rename', () => renamePrompt(item.path, item.name));
        html += ci('bi-clipboard', 'Copy Path', () => copyPath(item.path));
        html += '<div class="ctx-sep"></div>';
        html += ci('bi-trash', 'Delete', () => deleteItem(item.path, item.name, 'file'), true);
    } else {
        html += ci('bi-file-plus', 'New File Here', () => newFilePrompt(item.path));
        html += ci('bi-folder-plus', 'New Folder Here', () => newFolderPrompt(item.path));
        html += '<div class="ctx-sep"></div>';
        html += ci('bi-upload', 'Upload File(s)', () => triggerUploadFiles(item.path));
        html += ci('bi-folder-symlink', 'Upload Folder', () => triggerUploadFolder(item.path));
        html += '<div class="ctx-sep"></div>';
        html += ci('bi-pencil', 'Rename', () => renamePrompt(item.path, item.name));
        html += ci('bi-clipboard', 'Copy Path', () => copyPath(item.path));
        html += '<div class="ctx-sep"></div>';
        html += ci('bi-trash', 'Delete Folder', () => deleteItem(item.path, item.name, 'dir'), true);
    }

    ctx.innerHTML = html;
    ctx.classList.add('on');
    const x = Math.min(e.clientX, window.innerWidth - 185);
    const y = Math.min(e.clientY, window.innerHeight - (ctx.scrollHeight || 180));
    ctx.style.left = x + 'px';
    ctx.style.top = y + 'px';
}

function ci(icon, label, fn, danger = false) {
    const cls = danger ? ' danger' : '';
    const id = 'ctx_' + Math.random().toString(36).slice(2);
    window[id] = () => {
        fn();
        closeCtx();
        delete window[id];
    };
    return `<div class="ctx-item${cls}" onclick="window['${id}']()"><i class="bi ${icon}"></i>${esc(label)}</div>`;
}

function closeCtx() {
    document.getElementById('ctx').classList.remove('on');
}

document.addEventListener('click', closeCtx);

function newFilePrompt(parentPath = null) {
    const targetParent = parentPath !== null ? parentPath : (selectedDirPath || '');
    showModal('New File', 'untitled.php', 'Create', async name => {
        if (!name) return;
        const path = targetParent ? targetParent + '/' + name : name;
        const r = await api('create_file', { path });
        if (!r.ok) {
            toast(r.error, 'err');
            return;
        }
        toast('File created.', 'ok');
        refreshParent(path);
        setTimeout(() => openFile(path, name), 400);
    });
}

function newFolderPrompt(parentPath = null) {
    const targetParent = parentPath !== null ? parentPath : (selectedDirPath || '');
    showModal('New Folder', 'new-folder', 'Create', async name => {
        if (!name) return;
        const path = targetParent ? targetParent + '/' + name : name;
        const r = await api('create_folder', { path });
        if (!r.ok) {
            toast(r.error, 'err');
            return;
        }
        toast('Folder created.', 'ok');
        refreshParent(path);
    });
}

function renamePrompt(path, currentName) {
    showModal('Rename', currentName, 'Rename', async newName => {
        if (!newName || newName === currentName) return;
        const r = await api('rename', { path, new_name: newName });
        if (!r.ok) {
            toast(r.error, 'err');
            return;
        }

        toast('Renamed.', 'ok');

        if (tabs.has(path)) {
            const tab = tabs.get(path);
            tab.name = newName;
            tabs.delete(path);
            tabs.set(r.new_path, tab);

            const tabEl = document.querySelector(`.tab[data-path="${CSS.escape(path)}"]`);
            if (tabEl) {
                tabEl.dataset.path = r.new_path;
                const nameEl = tabEl.querySelector('.tn');
                if (nameEl) nameEl.textContent = newName;
            }

            if (active === path) {
                active = r.new_path;
                document.getElementById('tbarPath').textContent = r.new_path;
            }
        }

        const parentPath = path.includes('/') ? path.split('/').slice(0, -1).join('/') : '';
        refreshParent(r.new_path || parentPath || path);
    });
}

async function deleteItem(path, name, type) {
    const message = type === 'dir'
        ? `Delete folder "${name}" and ALL its contents?\n\nThis cannot be undone.`
        : `Delete "${name}"?\n\nThis cannot be undone.`;

    if (!confirm(message)) return;

    const r = await api('delete', { path });
    if (!r.ok) {
        toast(r.error, 'err');
        return;
    }

    toast('Deleted.', 'ok');
    if (tabs.has(path)) closeTab(path);
    refreshParent(path);
}

function copyPath(path) {
    navigator.clipboard?.writeText(path).then(() => toast('Path copied.', 'info'));
}

function toggleTheme() {
    theme = theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = theme;
    document.getElementById('themeIco').className = theme === 'dark' ? 'bi bi-moon-fill' : 'bi bi-sun-fill';
    if (editor) monaco.editor.setTheme(theme === 'dark' ? 'vs-dark' : 'vs');
    localStorage.setItem('cdgTheme', theme);
}

function showModal(title, def, okLabel, cb) {
    modalCallback = cb;
    document.getElementById('mTitle').textContent = title;
    document.getElementById('mOk').textContent = okLabel;
    const input = document.getElementById('mInput');
    input.value = def;
    document.getElementById('mbg').classList.add('on');
    setTimeout(() => {
        input.focus();
        input.select();
    }, 50);
}

function closeModal() {
    document.getElementById('mbg').classList.remove('on');
    modalCallback = null;
}

document.getElementById('mOk').addEventListener('click', () => {
    const value = document.getElementById('mInput').value.trim();
    if (modalCallback) modalCallback(value);
    closeModal();
});

document.getElementById('mInput').addEventListener('keydown', e => {
    if (e.key === 'Enter') document.getElementById('mOk').click();
    if (e.key === 'Escape') closeModal();
});

document.getElementById('mbg').addEventListener('click', e => {
    if (e.target === e.currentTarget) closeModal();
});

let toastTimer = null;
function toast(msg, type, dur = 2800) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.className = `toast on ${type}`;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('on'), dur);
}

let uploadTargetPath = '';

function triggerUploadFiles(targetPath = null) {
    uploadTargetPath = targetPath !== null ? targetPath : (selectedDirPath || '');
    const input = document.getElementById('cdgFileInput');
    if (input) {
        input.value = '';
        input.click();
    }
}

function triggerUploadFolder(targetPath = null) {
    uploadTargetPath = targetPath !== null ? targetPath : (selectedDirPath || '');
    const input = document.getElementById('cdgFolderInput');
    if (input) {
        input.value = '';
        input.click();
    }
}

async function handleFileSelect(e) {
    const files = e.target.files;
    if (!files || !files.length) {
        toast('No files selected in folder.', 'info');
        return;
    }
    await uploadFilesList(uploadTargetPath, files);
    e.target.value = '';
}

async function uploadFilesList(targetPath, fileList) {
    if (!fileList || !fileList.length) {
        toast('No files found to upload.', 'info');
        return;
    }
    const total = fileList.length;
    let uploadedCount = 0;
    let allErrors = [];
    let detectedCreatedFolders = new Set();
    const batchSize = 10;
    const sbMsg = document.getElementById('sbMsg');

    for (let i = 0; i < fileList.length; i++) {
        const rel = fileList[i].webkitRelativePath || '';
        if (rel.includes('/')) {
            const topF = rel.split('/')[0];
            const fullF = targetPath ? (targetPath + '/' + topF) : topF;
            detectedCreatedFolders.add(fullF);
        }
    }

    for (let i = 0; i < total; i += batchSize) {
        const batch = Array.from(fileList).slice(i, i + batchSize);
        const progressMsg = `Uploading ${Math.min(i + batch.length, total)}/${total}…`;
        if (sbMsg) sbMsg.textContent = progressMsg;
        toast(progressMsg, 'info', 2000);

        const fd = new FormData();
        fd.append('cdg_action', 'upload');
        fd.append('path', targetPath || '');

        batch.forEach(file => {
            fd.append('files[]', file, file.name);
            fd.append('rel_paths[]', file.webkitRelativePath || file.name);
        });

        try {
            const endpoint = location.pathname.endsWith('.php') ? location.pathname.replace(/\.php$/, '') : location.pathname;
            const r = await fetch(endpoint, { method: 'POST', body: fd });
            if (!r.ok) {
                allErrors.push(`Server returned HTTP ${r.status}`);
                continue;
            }
            const res = await r.json();
            if (res.ok) {
                uploadedCount += (res.uploaded !== undefined ? res.uploaded : batch.length);
                if (Array.isArray(res.created_folders)) {
                    res.created_folders.forEach(cf => detectedCreatedFolders.add(cf));
                }
            }
            if (Array.isArray(res.errors) && res.errors.length) {
                allErrors.push(...res.errors);
            }
        } catch (e) {
            allErrors.push(e.message || 'Upload request failed');
        }
    }

    if (sbMsg) sbMsg.textContent = '';

    const firstCreated = detectedCreatedFolders.size > 0 ? Array.from(detectedCreatedFolders)[0] : '';
    const folderDisplay = firstCreated ? `folder "${firstCreated.split('/').pop()}" ` : '';

    if (allErrors.length === 0) {
        toast(`Successfully uploaded ${folderDisplay}(${uploadedCount} files).`, 'ok', 3500);
    } else if (uploadedCount > 0) {
        toast(`Uploaded ${uploadedCount} file(s). ${allErrors.length} failed.`, 'err', 4000);
        console.error('Upload issues:', allErrors);
    } else {
        toast(`Upload failed: ${allErrors[0] || 'Unknown error'}`, 'err', 4000);
        console.error('Upload failed:', allErrors);
        return;
    }

    await refreshTreeAfterUpload(targetPath, Array.from(detectedCreatedFolders));
}

async function refreshTreeAfterUpload(targetPath, createdFolders = []) {
    if (targetPath) {
        const parentRow = document.querySelector(`.ti[data-path="${CSS.escape(targetPath)}"][data-type="dir"]`);
        if (parentRow) {
            const childrenWrap = parentRow.nextElementSibling;
            if (childrenWrap && childrenWrap.classList.contains('tch')) {
                parentRow.classList.add('open');
                childrenWrap.classList.add('open');
                const folderIcon = parentRow.querySelector('.bi-folder2, .bi-folder2-open');
                if (folderIcon) folderIcon.className = 'bi bi-folder2-open ic';

                const depth = Math.floor((parseInt(parentRow.style.paddingLeft || '8', 10) - 8) / 14) + 1;
                childrenWrap.innerHTML = '<div style="padding:5px 8px;font-size:11px;color:var(--txm)">Refreshing…</div>';
                const r = await api('children', { path: targetPath });
                childrenWrap.innerHTML = '';
                if (r.ok) {
                    buildTree(r.data || [], childrenWrap, depth);
                    highlightCreatedFolders(createdFolders);
                    return;
                }
            }
        }
    }

    await new Promise(resolve => {
        loadTree(() => {
            highlightCreatedFolders(createdFolders);
            resolve();
        });
    });
}

function highlightCreatedFolders(folderPaths) {
    if (!folderPaths || !folderPaths.length) return;
    folderPaths.forEach(fp => {
        const row = document.querySelector(`.ti[data-path="${CSS.escape(fp)}"][data-type="dir"]`);
        if (row) {
            row.classList.add('ti-highlight');
            row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            setTimeout(() => row.classList.remove('ti-highlight'), 3500);
        }
    });
}

async function getFilesFromDataTransfer(dataTransfer) {
    const files = [];
    const items = dataTransfer.items;
    if (items && items.length && items[0].webkitGetAsEntry) {
        const queue = [];
        for (let i = 0; i < items.length; i++) {
            const entry = items[i].webkitGetAsEntry();
            if (entry) queue.push(traverseEntry(entry));
        }
        await Promise.all(queue);
        return files;
    }
    return Array.from(dataTransfer.files || []);

    async function traverseEntry(entry, path = '') {
        if (entry.isFile) {
            const file = await new Promise(res => entry.file(res));
            const rel = (path ? path + '/' : '') + entry.name;
            Object.defineProperty(file, 'webkitRelativePath', {
                value: rel,
                writable: true,
                configurable: true
            });
            files.push(file);
        } else if (entry.isDirectory) {
            const dirReader = entry.createReader();
            const readEntries = async () => {
                const entries = await new Promise(res => dirReader.readEntries(res));
                if (entries && entries.length) {
                    await Promise.all(entries.map(e => traverseEntry(e, (path ? path + '/' : '') + entry.name)));
                    await readEntries();
                }
            };
            await readEntries();
        }
    }
}

async function api(action, data = {}) {
    const fd = new FormData();
    fd.append('cdg_action', action);
    Object.entries(data).forEach(([key, value]) => fd.append(key, value));

    try {
        const endpoint = location.pathname.endsWith('.php') ? location.pathname.replace(/\.php$/, '') : location.pathname;
        const r = await fetch(endpoint, { method: 'POST', body: fd });
        if (!r.ok) {
            return { ok: false, error: 'Server returned HTTP ' + r.status };
        }
        return await r.json();
    } catch (e) {
        return { ok: false, error: 'Request failed: ' + (e.message || 'error') };
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const tree = document.getElementById('tree');
    if (!tree) return;

    tree.addEventListener('click', e => {
        if (e.target === tree) {
            selectDir('', null);
        }
    });

    tree.addEventListener('contextmenu', e => {
        if (e.target === tree) {
            selectDir('', null);
            showCtx(e, { type: 'dir', path: '', name: 'Root' });
        }
    });

    tree.addEventListener('dragover', e => {
        e.preventDefault();
        e.stopPropagation();
        tree.style.outline = '2px dashed #007acc';
        tree.style.outlineOffset = '-4px';
    });

    tree.addEventListener('dragleave', e => {
        e.preventDefault();
        e.stopPropagation();
        tree.style.outline = '';
    });

    tree.addEventListener('drop', async e => {
        e.preventDefault();
        e.stopPropagation();
        tree.style.outline = '';
        if (!e.dataTransfer) return;

        const folderRow = e.target.closest('.ti[data-type="dir"]');
        const targetPath = folderRow ? folderRow.dataset.path : (selectedDirPath || '');
        const files = await getFilesFromDataTransfer(e.dataTransfer);
        if (files && files.length) {
            await uploadFilesList(targetPath, files);
        }
    });
});

/* ==========================================================================
   Find & Replace Widget Logic (Matches Screenshot with All Occurrences)
   ========================================================================== */
let findMatches = [];
let currentMatchIdx = -1;
let findDecorations = [];
let optRegex = false;
let optCase = false;
let optWord = false;
let optSelection = false;

function initFindWidget() {
    const findInput = document.getElementById('findInput');
    const replaceInput = document.getElementById('replaceInput');
    const findPrevBtn = document.getElementById('findPrevBtn');
    const findNextBtn = document.getElementById('findNextBtn');
    const findAllBtn = document.getElementById('findAllBtn');
    const findCloseBtn = document.getElementById('findCloseBtn');
    const findToggleRepBtn = document.getElementById('findToggleRepBtn');
    const replaceOneBtn = document.getElementById('replaceOneBtn');
    const replaceAllBtn = document.getElementById('replaceAllBtn');

    const optRegexBtn = document.getElementById('findOptRegex');
    const optCaseBtn = document.getElementById('findOptCase');
    const optWordBtn = document.getElementById('findOptWord');
    const optSelectionBtn = document.getElementById('findOptSelection');

    if (!findInput) return;

    findInput.addEventListener('input', () => refreshFind(true));

    findInput.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (e.altKey) {
                doFindAll();
            } else if (e.shiftKey) {
                findPrev();
            } else {
                findNext();
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            closeFindBox();
        }
    });

    replaceInput.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (e.ctrlKey || e.metaKey || e.altKey) {
                replaceAll();
            } else {
                replaceOne();
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            closeFindBox();
        }
    });

    findPrevBtn.addEventListener('click', findPrev);
    findNextBtn.addEventListener('click', findNext);
    findAllBtn.addEventListener('click', doFindAll);
    findCloseBtn.addEventListener('click', closeFindBox);

    findToggleRepBtn.addEventListener('click', toggleReplaceRow);
    replaceOneBtn.addEventListener('click', replaceOne);
    replaceAllBtn.addEventListener('click', replaceAll);

    optRegexBtn.addEventListener('click', () => {
        optRegex = !optRegex;
        optRegexBtn.classList.toggle('active', optRegex);
        refreshFind(true);
    });

    optCaseBtn.addEventListener('click', () => {
        optCase = !optCase;
        optCaseBtn.classList.toggle('active', optCase);
        refreshFind(true);
    });

    optWordBtn.addEventListener('click', () => {
        optWord = !optWord;
        optWordBtn.classList.toggle('active', optWord);
        refreshFind(true);
    });

    optSelectionBtn.addEventListener('click', () => {
        optSelection = !optSelection;
        optSelectionBtn.classList.toggle('active', optSelection);
        refreshFind(true);
    });

    window.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'f') {
            e.preventDefault();
            openFindBox(false);
        } else if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'h') {
            e.preventDefault();
            openFindBox(true);
        }
    });
}

function openFindBox(withReplace = false) {
    if (!editor) return;
    const fw = document.getElementById('findWidget');
    if (!fw) return;

    fw.style.display = 'flex';

    const repRow = document.getElementById('findRepRow');
    const toggleBtn = document.getElementById('findToggleRepBtn');
    if (withReplace) {
        repRow.style.display = 'flex';
        toggleBtn.textContent = '−';
    }

    const selection = editor.getSelection();
    if (selection && !selection.isEmpty()) {
        const text = editor.getModel() ? editor.getModel().getValueInRange(selection) : '';
        if (text && !text.includes('\n')) {
            document.getElementById('findInput').value = text;
        }
    }

    const findInput = document.getElementById('findInput');
    findInput.focus();
    findInput.select();
    refreshFind(true);
}

function closeFindBox() {
    const fw = document.getElementById('findWidget');
    if (fw) fw.style.display = 'none';
    if (editor) {
        findDecorations = editor.deltaDecorations(findDecorations, []);
        editor.focus();
    }
}

function toggleReplaceRow() {
    const repRow = document.getElementById('findRepRow');
    const toggleBtn = document.getElementById('findToggleRepBtn');
    const isShown = repRow.style.display !== 'none';
    repRow.style.display = isShown ? 'none' : 'flex';
    toggleBtn.textContent = isShown ? '+' : '−';
    if (!isShown) {
        document.getElementById('replaceInput').focus();
    }
}

function refreshFind(revealCurrent = false) {
    if (!editor) return;
    const model = editor.getModel();
    const findCount = document.getElementById('findCount');
    const query = document.getElementById('findInput').value;

    if (!model || !query) {
        findMatches = [];
        currentMatchIdx = -1;
        findDecorations = editor.deltaDecorations(findDecorations, []);
        if (findCount) findCount.textContent = 'No results';
        return;
    }

    let searchScope = false;
    if (optSelection) {
        const sel = editor.getSelection();
        if (sel && !sel.isEmpty()) searchScope = sel;
    }

    try {
        findMatches = model.findMatches(
            query,
            searchScope,
            optRegex,
            optCase,
            optWord ? ' `~!@#$%^&*()-=+[{]}\\|;:\'",.<>/?' : null,
            false,
            10000
        ) || [];
    } catch (_) {
        findMatches = [];
    }

    if (!findMatches.length) {
        currentMatchIdx = -1;
        findDecorations = editor.deltaDecorations(findDecorations, []);
        if (findCount) findCount.textContent = 'No results';
        return;
    }

    const curPos = editor.getPosition();
    if (curPos) {
        let bestIdx = 0;
        for (let i = 0; i < findMatches.length; i++) {
            const m = findMatches[i];
            if (m.range.startLineNumber > curPos.lineNumber ||
               (m.range.startLineNumber === curPos.lineNumber && m.range.startColumn >= curPos.column)) {
                bestIdx = i;
                break;
            }
        }
        currentMatchIdx = bestIdx;
    } else {
        currentMatchIdx = 0;
    }

    updateFindUI(revealCurrent);
}

function updateFindUI(reveal = false) {
    const findCount = document.getElementById('findCount');
    if (findCount) {
        findCount.textContent = `${currentMatchIdx + 1} of ${findMatches.length}`;
    }

    const newDecorations = findMatches.map((m, idx) => ({
        range: m.range,
        options: {
            isWholeLine: false,
            className: idx === currentMatchIdx ? 'find-match-current' : 'find-match-all',
            overviewRuler: {
                color: idx === currentMatchIdx ? '#f38518' : '#e0b020',
                position: monaco.editor.OverviewRulerLane.Full
            }
        }
    }));
    findDecorations = editor.deltaDecorations(findDecorations, newDecorations);

    if (reveal && currentMatchIdx >= 0 && currentMatchIdx < findMatches.length) {
        const match = findMatches[currentMatchIdx];
        editor.revealRangeInCenter(match.range);
        editor.setSelection(match.range);
    }
}

function findNext() {
    if (!findMatches.length) return;
    currentMatchIdx = (currentMatchIdx + 1) % findMatches.length;
    updateFindUI(true);
}

function findPrev() {
    if (!findMatches.length) return;
    currentMatchIdx = (currentMatchIdx - 1 + findMatches.length) % findMatches.length;
    updateFindUI(true);
}

/* ==========================================================================
   All Button Feature: Select all occurrences of the word across document
   ========================================================================== */
function doFindAll() {
    if (!editor) return;
    const model = editor.getModel();
    if (!model) return;
    const query = document.getElementById('findInput').value;

    if (!query) {
        toast('Please enter text to find.', 'info', 1500);
        return;
    }

    refreshFind(false);

    if (!findMatches || !findMatches.length) {
        toast('No matches found to select.', 'info', 1500);
        return;
    }

    const selections = findMatches.map(m => new monaco.Selection(
        m.range.startLineNumber,
        m.range.startColumn,
        m.range.endLineNumber,
        m.range.endColumn
    ));

    editor.setSelections(selections);
    editor.focus();

    const findCount = document.getElementById('findCount');
    if (findCount) {
        findCount.textContent = `${findMatches.length} selected`;
    }
    toast(`Found and selected all ${findMatches.length} occurrences.`, 'ok', 2000);
}

function replaceOne() {
    if (!editor || currentMatchIdx < 0 || currentMatchIdx >= findMatches.length) return;
    const repVal = document.getElementById('replaceInput').value;
    const match = findMatches[currentMatchIdx];

    editor.executeEdits('find-replace', [{
        range: match.range,
        text: repVal,
        forceMoveMarkers: true
    }]);

    refreshFind(true);
}

function replaceAll() {
    if (!editor || !findMatches.length) return;
    const repVal = document.getElementById('replaceInput').value;
    const total = findMatches.length;

    const edits = findMatches.map(m => ({
        range: m.range,
        text: repVal,
        forceMoveMarkers: true
    }));

    editor.executeEdits('find-replace', edits);
    toast(`Replaced all ${total} occurrences.`, 'ok', 2000);
    refreshFind(false);
}

(function () {
    const rz = document.getElementById('rz');
    const sb = document.getElementById('sidebar');
    let on = false;
    let sx = 0;
    let sw = 0;

    rz.addEventListener('mousedown', e => {
        on = true;
        sx = e.clientX;
        sw = sb.offsetWidth;
        rz.classList.add('on');
        document.body.style.cssText = 'cursor:col-resize;user-select:none';
    });

    document.addEventListener('mousemove', e => {
        if (!on) return;
        sb.style.width = Math.max(100, Math.min(520, sw + e.clientX - sx)) + 'px';
    });

    document.addEventListener('mouseup', () => {
        if (!on) return;
        on = false;
        rz.classList.remove('on');
        document.body.style.cssText = '';
    });
})();

function esc(s) {
    return String(s)
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;');
}
</script>
</body>
</html>
