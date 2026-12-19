<?php
declare(strict_types=1);

defined('VC_SECURE') or die('Direct access not permitted.');

function ila_resolve_paths(): array
{
    $currentDir = __DIR__;
    $adminRoot = realpath(dirname(__DIR__, 2));
    $projectRoot = realpath(dirname(__DIR__, 3));

    if ($adminRoot === false || $projectRoot === false) {
        $adminRoot = realpath($currentDir . '/../../');
        $projectRoot = realpath($currentDir . '/../../../');
    }

    if ($adminRoot === false || $projectRoot === false) {
        throw new RuntimeException('Unable to resolve project or admin root path.');
    }

    $backupDir = $currentDir . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0755, true);
    }

    $mediaDir = $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images';
    if (!is_dir($mediaDir)) {
        @mkdir($mediaDir, 0755, true);
    }

    return array(
        'current_dir'  => $currentDir,
        'admin_root'   => $adminRoot,
        'project_root' => $projectRoot,
        'backup_dir'   => $backupDir,
        'media_dir'    => $mediaDir,
        'media_url'    => '/assets/images',
        'body_dir'     => $projectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'pgs',
    );
}

function ila_get_current_user_info(): array
{
    $user = function_exists('vc_admin_current_user') ? vc_admin_current_user() : null;
    $isDev = function_exists('vc_admin_user_is_developer') ? vc_admin_user_is_developer($user) : false;
    
    return array(
        'logged_in'    => $user !== null,
        'user_id'      => (int) ($user['id'] ?? 0),
        'user_name'    => (string) ($user['name'] ?? 'User'),
        'user_type'    => (string) ($user['user_type'] ?? 'user'),
        'is_developer' => $isDev,
    );
}

function ila_list_all_pages(): array
{
    $paths = ila_resolve_paths();
    $projectRoot = $paths['project_root'];
    $bodyDir = $paths['body_dir'];

    $pages = array();
    $mappedKeys = array();

    // 1. Fetch from database mapper table if exists
    if (function_exists('vc_db') && function_exists('vc_db_table')) {
        try {
            $table = vc_db_table('mp');
            $stmt = vc_db()->query("SELECT `id`, `page_name`, `seo`, `schema`, `body`, `status` FROM `{$table}` ORDER BY `page_name` ASC");
            $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($dbRows as $row) {
                $pageName = trim((string) ($row['page_name'] ?? ''));
                $bodyFile = trim((string) ($row['body'] ?? ''));
                if ($pageName === '') {
                    continue;
                }

                $bodyRelPath = 'vc-includes/pgs/' . $bodyFile;
                $bodyAbsPath = $bodyDir . DIRECTORY_SEPARATOR . $bodyFile;
                $exists = is_file($bodyAbsPath);

                // Find corresponding root php file
                $rootFile = ila_find_root_file_for_body($projectRoot, $bodyFile, $pageName);

                $key = 'db_' . ($row['id'] ?? $pageName);
                $mappedKeys[$bodyFile] = true;

                $pages[] = array(
                    'key'         => $key,
                    'id'          => (int) ($row['id'] ?? 0),
                    'name'        => $pageName,
                    'type'        => 'mapped',
                    'body_file'   => $bodyFile,
                    'body_path'   => $bodyRelPath,
                    'root_file'   => $rootFile,
                    'live_url'    => $rootFile ? '/' . $rootFile : '/' . ltrim($pageName, '/'),
                    'seo'         => (string) ($row['seo'] ?? ''),
                    'schema'      => (string) ($row['schema'] ?? ''),
                    'status'      => (string) ($row['status'] ?? 'unlocked'),
                    'file_exists' => $exists,
                    'file_size'   => $exists ? filesize($bodyAbsPath) : 0,
                    'modified_at' => $exists ? date('Y-m-d H:i:s', (int) filemtime($bodyAbsPath)) : null,
                );
            }
        } catch (Throwable $e) {
            // fallback if table does not exist
        }
    }

    // 2. Scan files in vc-includes/pgs/ that were not mapped
    if (is_dir($bodyDir)) {
        $files = scandir($bodyDir);
        if ($files !== false) {
            foreach ($files as $file) {
                if ($file === '.' || $file === '..' || !str_ends_with(strtolower($file), '.php')) {
                    continue;
                }

                if (isset($mappedKeys[$file])) {
                    continue;
                }

                $bodyAbsPath = $bodyDir . DIRECTORY_SEPARATOR . $file;
                $cleanName = ila_humanize_filename($file);
                $rootFile = ila_find_root_file_for_body($projectRoot, $file, $cleanName);

                $pages[] = array(
                    'key'         => 'file_' . $file,
                    'id'          => 0,
                    'name'        => $cleanName,
                    'type'        => 'unmapped_body',
                    'body_file'   => $file,
                    'body_path'   => 'vc-includes/pgs/' . $file,
                    'root_file'   => $rootFile,
                    'live_url'    => $rootFile ? '/' . $rootFile : '',
                    'seo'         => '',
                    'schema'      => '',
                    'status'      => 'unlocked',
                    'file_exists' => true,
                    'file_size'   => filesize($bodyAbsPath),
                    'modified_at' => date('Y-m-d H:i:s', (int) filemtime($bodyAbsPath)),
                );
            }
        }
    }

    return $pages;
}

function ila_humanize_filename(string $filename): string
{
    $name = preg_replace('/(-pg|-seo|-shm)?\.php$/i', '', $filename);
    $name = str_replace(array('-', '_'), ' ', $name);
    return ucwords($name);
}

function ila_find_root_file_for_body(string $projectRoot, string $bodyFile, string $pageName = ''): string
{
    static $rootMap = null;

    if ($rootMap === null) {
        $rootMap = array();
        $files = scandir($projectRoot);
        if ($files !== false) {
            foreach ($files as $file) {
                if ($file === '.' || $file === '..' || !str_ends_with(strtolower($file), '.php')) {
                    continue;
                }
                $abs = $projectRoot . DIRECTORY_SEPARATOR . $file;
                if (!is_file($abs)) {
                    continue;
                }
                $content = @file_get_contents($abs);
                if ($content !== false && preg_match('/vc-includes[\/\\\\]pgs[\/\\\\]([a-zA-Z0-9_\-\.]+)/i', $content, $m)) {
                    $matchedBody = trim($m[1]);
                    $rootMap[$matchedBody] = $file;
                }
            }
        }

        // Also check driving-course or other subfolders if present
        $subDirs = array('driving-course');
        foreach ($subDirs as $sub) {
            $subPath = $projectRoot . DIRECTORY_SEPARATOR . $sub;
            if (is_dir($subPath)) {
                $subFiles = scandir($subPath);
                if ($subFiles !== false) {
                    foreach ($subFiles as $sFile) {
                        if (str_ends_with(strtolower($sFile), '.php')) {
                            $abs = $subPath . DIRECTORY_SEPARATOR . $sFile;
                            $content = @file_get_contents($abs);
                            if ($content !== false && preg_match('/vc-includes[\/\\\\]pgs[\/\\\\]([a-zA-Z0-9_\-\.]+)/i', $content, $m)) {
                                $matchedBody = trim($m[1]);
                                $rootMap[$matchedBody] = $sub . '/' . $sFile;
                            }
                        }
                    }
                }
            }
        }
    }

    if (isset($rootMap[$bodyFile])) {
        return $rootMap[$bodyFile];
    }

    // fallback matching
    $baseName = strtolower(preg_replace('/(-pg)?\.php$/i', '', $bodyFile));
    if (is_file($projectRoot . DIRECTORY_SEPARATOR . $baseName . '.php')) {
        return $baseName . '.php';
    }

    return '';
}

function ila_load_page_content(string $bodyFile): array
{
    $paths = ila_resolve_paths();
    $bodyAbsPath = $paths['body_dir'] . DIRECTORY_SEPARATOR . basename($bodyFile);

    if (!is_file($bodyAbsPath)) {
        throw new RuntimeException('Target body file not found: ' . htmlspecialchars($bodyFile));
    }

    $rawContent = file_get_contents($bodyAbsPath);
    if ($rawContent === false) {
        throw new RuntimeException('Unable to read content from file.');
    }

    $rootFile = ila_find_root_file_for_body($paths['project_root'], $bodyFile);
    $rootContent = '';
    if ($rootFile !== '' && is_file($paths['project_root'] . DIRECTORY_SEPARATOR . $rootFile)) {
        $rootContent = (string) file_get_contents($paths['project_root'] . DIRECTORY_SEPARATOR . $rootFile);
    }

    return array(
        'body_file'    => basename($bodyFile),
        'body_path'    => 'vc-includes/pgs/' . basename($bodyFile),
        'root_file'    => $rootFile,
        'live_url'     => $rootFile ? '/' . $rootFile : '',
        'raw_code'     => $rawContent,
        'file_size'    => filesize($bodyAbsPath),
        'modified_at'  => date('Y-m-d H:i:s', (int) filemtime($bodyAbsPath)),
        'backups'      => ila_list_file_backups(basename($bodyFile)),
    );
}

function ila_save_page_content(string $bodyFile, string $newContent, array $user): array
{
    $paths = ila_resolve_paths();
    $bodyFilename = basename($bodyFile);
    $bodyAbsPath = $paths['body_dir'] . DIRECTORY_SEPARATOR . $bodyFilename;

    if (!is_file($bodyAbsPath)) {
        throw new RuntimeException('Target file does not exist: ' . htmlspecialchars($bodyFilename));
    }

    // 1. Create safety backup
    $currentContent = (string) file_get_contents($bodyAbsPath);
    $backupFilename = sprintf(
        '%s_%s_%s.bak.php',
        preg_replace('/\.php$/i', '', $bodyFilename),
        date('Ymd_His'),
        substr(md5(uniqid('', true)), 0, 6)
    );
    $backupAbsPath = $paths['backup_dir'] . DIRECTORY_SEPARATOR . $backupFilename;
    @file_put_contents($backupAbsPath, $currentContent);

    // 2. Write new content
    $written = @file_put_contents($bodyAbsPath, $newContent);
    if ($written === false) {
        throw new RuntimeException('Failed to write updated content to ' . htmlspecialchars($bodyFilename));
    }

    return array(
        'success'      => true,
        'body_file'    => $bodyFilename,
        'bytes_saved'  => $written,
        'saved_at'     => date('Y-m-d H:i:s'),
        'backup_file'  => $backupFilename,
    );
}

function ila_list_file_backups(string $bodyFile): array
{
    $paths = ila_resolve_paths();
    $prefix = preg_replace('/\.php$/i', '', basename($bodyFile)) . '_';
    $backups = array();

    if (is_dir($paths['backup_dir'])) {
        $files = scandir($paths['backup_dir']);
        if ($files !== false) {
            foreach ($files as $file) {
                if (str_starts_with($file, $prefix) && str_ends_with($file, '.bak.php')) {
                    $abs = $paths['backup_dir'] . DIRECTORY_SEPARATOR . $file;
                    $backups[] = array(
                        'filename'    => $file,
                        'size'        => filesize($abs),
                        'created_at'  => date('Y-m-d H:i:s', (int) filemtime($abs)),
                    );
                }
            }
        }
    }

    usort($backups, function ($a, $b) {
        return strcmp($b['created_at'], $a['created_at']);
    });

    return array_slice($backups, 0, 10);
}

function ila_browse_media(string $subPath = ''): array
{
    $paths = ila_resolve_paths();
    $mediaRoot = $paths['media_dir'];
    $urlBase = $paths['media_url'];

    // Normalize subpath safely
    $cleanSub = trim(str_replace(array('..', '\\'), array('', '/'), $subPath), '/');
    $targetDir = $cleanSub === '' ? $mediaRoot : $mediaRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanSub);

    if (!is_dir($targetDir)) {
        $targetDir = $mediaRoot;
        $cleanSub = '';
    }

    $folders = array();
    $images = array();
    $allowedExt = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'avif');

    $entries = scandir($targetDir);
    if ($entries !== false) {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $abs = $targetDir . DIRECTORY_SEPARATOR . $entry;
            $rel = $cleanSub === '' ? $entry : $cleanSub . '/' . $entry;

            if (is_dir($abs)) {
                $folders[] = array(
                    'name' => $entry,
                    'path' => $rel,
                );
            } elseif (is_file($abs)) {
                $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExt, true)) {
                    $images[] = array(
                        'name'       => $entry,
                        'path'       => $rel,
                        'url'        => $urlBase . '/' . $rel,
                        'ext'        => $ext,
                        'size'       => filesize($abs),
                        'size_h'     => ila_format_bytes(filesize($abs)),
                        'created_at' => date('Y-m-d H:i:s', (int) filemtime($abs)),
                    );
                }
            }
        }
    }

    usort($images, function ($a, $b) {
        return strcmp($b['created_at'], $a['created_at']);
    });

    return array(
        'current_path' => $cleanSub,
        'parent_path'  => dirname($cleanSub) === '.' ? '' : dirname($cleanSub),
        'folders'      => $folders,
        'images'       => $images,
        'total_images' => count($images),
    );
}

function ila_upload_media_file(array $fileData, string $targetFolder = ''): array
{
    $paths = ila_resolve_paths();
    $mediaRoot = $paths['media_dir'];
    $urlBase = $paths['media_url'];

    $cleanSub = trim(str_replace(array('..', '\\'), array('', '/'), $targetFolder), '/');
    $targetDir = $cleanSub === '' ? $mediaRoot : $mediaRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanSub);

    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    if (empty($fileData['tmp_name']) || !is_uploaded_file($fileData['tmp_name'])) {
        throw new RuntimeException('No valid uploaded file received.');
    }

    $originalName = (string) ($fileData['name'] ?? 'image.jpg');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif');

    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Invalid image format: .' . htmlspecialchars($ext));
    }

    $cleanBase = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($originalName, PATHINFO_FILENAME));
    $cleanBase = trim($cleanBase, '-');
    if ($cleanBase === '') {
        $cleanBase = 'image_' . time();
    }

    $finalName = $cleanBase . '.' . $ext;
    $finalPath = $targetDir . DIRECTORY_SEPARATOR . $finalName;

    $counter = 1;
    while (file_exists($finalPath)) {
        $finalName = $cleanBase . '-' . $counter . '.' . $ext;
        $finalPath = $targetDir . DIRECTORY_SEPARATOR . $finalName;
        $counter++;
    }

    if (!move_uploaded_file($fileData['tmp_name'], $finalPath)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    $rel = $cleanSub === '' ? $finalName : $cleanSub . '/' . $finalName;
    $fullUrl = $urlBase . '/' . $rel;

    return array(
        'success'  => true,
        'filename' => $finalName,
        'rel_path' => $rel,
        'url'      => $fullUrl,
        'size'     => filesize($finalPath),
        'size_h'   => ila_format_bytes(filesize($finalPath)),
    );
}

function ila_format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / 1048576, 2) . ' MB';
}
