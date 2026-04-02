<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (strpos($contentType, 'multipart/form-data') !== false) {
    $input = $_POST;
} else {
    $input = ($method === 'POST')
        ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
        : $_GET;
}

$action = $input['action'] ?? '';

$backupDir = BASE_PATH . '/data/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$settingsFile = $backupDir . '/backup_settings.json';

function getBackupSettings() {
    global $settingsFile;
    $defaults = [
        'auto_enabled' => false,
        'auto_interval' => 'daily',
        'auto_time' => '02:00',
        'max_backups' => 10,
        'last_auto_backup' => null,
    ];
    if (file_exists($settingsFile)) {
        $data = json_decode(file_get_contents($settingsFile), true);
        return array_merge($defaults, $data ?: []);
    }
    return $defaults;
}

function saveBackupSettings($settings) {
    global $settingsFile;
    file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT));
}

function getBackupList() {
    global $backupDir;
    $backups = [];
    $files = glob($backupDir . '/backup_*.zip');
    if ($files) {
        foreach ($files as $f) {
            $fname = basename($f);
            preg_match('/backup_(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})(?:_(auto|manual))?\.zip/', $fname, $m);
            $backups[] = [
                'filename' => $fname,
                'size' => filesize($f),
                'size_formatted' => formatFileSize(filesize($f)),
                'created_at' => isset($m[1]) ? str_replace('_', ' ', str_replace('-', ':', substr($m[1], 11))) : filemtime($f),
                'created_date' => isset($m[1]) ? substr($m[1], 0, 10) : date('Y-m-d', filemtime($f)),
                'created_time' => isset($m[1]) ? str_replace('-', ':', substr($m[1], 11)) : date('H:i:s', filemtime($f)),
                'type' => isset($m[2]) ? $m[2] : 'manual',
                'timestamp' => filemtime($f),
            ];
        }
        usort($backups, function($a, $b) { return $b['timestamp'] - $a['timestamp']; });
    }
    return $backups;
}

function formatFileSize($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

function createBackup($type = 'manual') {
    global $backupDir;
    $dataDir = BASE_PATH . '/data';
    $timestamp = date('Y-m-d_H-i-s');
    $zipFile = $backupDir . "/backup_{$timestamp}_{$type}.zip";

    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return ['success' => false, 'message' => 'Failed to create backup archive'];
    }

    $csvFiles = glob($dataDir . '/*.csv');
    $fileCount = 0;
    foreach ($csvFiles as $csvFile) {
        $fname = basename($csvFile);
        if ($fname === '.' || $fname === '..') continue;
        $zip->addFile($csvFile, 'data/' . $fname);
        $fileCount++;
    }

    $jsonFiles = glob($dataDir . '/*.json');
    foreach ($jsonFiles ?: [] as $jsonFile) {
        $fname = basename($jsonFile);
        $zip->addFile($jsonFile, 'data/' . $fname);
        $fileCount++;
    }

    $langDir = BASE_PATH . '/lang';
    $langFiles = glob($langDir . '/*.json');
    foreach ($langFiles ?: [] as $langFile) {
        $zip->addFile($langFile, 'lang/' . basename($langFile));
        $fileCount++;
    }

    $meetingsDir = $dataDir . '/meetings';
    if (is_dir($meetingsDir)) {
        $meetingFiles = glob($meetingsDir . '/*.json');
        foreach ($meetingFiles ?: [] as $mf) {
            $zip->addFile($mf, 'data/meetings/' . basename($mf));
            $fileCount++;
        }
    }

    $manifest = [
        'created_at' => date('Y-m-d H:i:s'),
        'type' => $type,
        'file_count' => $fileCount,
        'php_version' => PHP_VERSION,
        'app_version' => '1.0',
    ];
    $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
    $zip->close();

    if ($type === 'auto') {
        $settings = getBackupSettings();
        $settings['last_auto_backup'] = date('Y-m-d H:i:s');
        saveBackupSettings($settings);
    }

    cleanupOldBackups();

    return [
        'success' => true,
        'message' => 'Backup created successfully',
        'filename' => basename($zipFile),
        'size' => formatFileSize(filesize($zipFile)),
        'file_count' => $fileCount,
    ];
}

function cleanupOldBackups() {
    $settings = getBackupSettings();
    $maxBackups = (int)($settings['max_backups'] ?: 10);
    $backups = getBackupList();
    if (count($backups) > $maxBackups) {
        global $backupDir;
        $toDelete = array_slice($backups, $maxBackups);
        foreach ($toDelete as $old) {
            $path = $backupDir . '/' . $old['filename'];
            if (file_exists($path)) unlink($path);
        }
    }
}

function restoreBackup($filename) {
    global $backupDir;
    $zipPath = $backupDir . '/' . basename($filename);
    if (!file_exists($zipPath)) {
        return ['success' => false, 'message' => 'Backup file not found'];
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        return ['success' => false, 'message' => 'Failed to open backup archive'];
    }

    $manifest = null;
    $manifestContent = $zip->getFromName('manifest.json');
    if ($manifestContent) {
        $manifest = json_decode($manifestContent, true);
    }

    $preRestoreBackup = createBackup('pre_restore');

    $restored = 0;
    $dataDir = BASE_PATH . '/data';
    $langDir = BASE_PATH . '/lang';

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->getNameIndex($i);
        if ($entry === 'manifest.json') continue;

        $content = $zip->getFromIndex($i);
        if ($content === false) continue;

        if (strpos($entry, 'data/meetings/') === 0) {
            $meetingsDir = $dataDir . '/meetings';
            if (!is_dir($meetingsDir)) mkdir($meetingsDir, 0755, true);
            file_put_contents($meetingsDir . '/' . basename($entry), $content);
            $restored++;
        } elseif (strpos($entry, 'data/') === 0) {
            $target = $dataDir . '/' . basename($entry);
            if (basename($entry) === 'backups') continue;
            file_put_contents($target, $content);
            $restored++;
        } elseif (strpos($entry, 'lang/') === 0) {
            file_put_contents($langDir . '/' . basename($entry), $content);
            $restored++;
        }
    }

    $zip->close();

    return [
        'success' => true,
        'message' => "Restore completed. {$restored} files restored. A pre-restore backup was created automatically.",
        'restored_count' => $restored,
        'pre_restore_backup' => $preRestoreBackup['filename'] ?? null,
    ];
}

function shouldAutoBackup() {
    $settings = getBackupSettings();
    if (!$settings['auto_enabled']) return false;

    $lastBackup = $settings['last_auto_backup'];
    if (!$lastBackup) return true;

    $lastTime = strtotime($lastBackup);
    $now = time();
    $interval = $settings['auto_interval'];

    switch ($interval) {
        case 'hourly': return ($now - $lastTime) >= 3600;
        case 'daily': return ($now - $lastTime) >= 86400;
        case 'weekly': return ($now - $lastTime) >= 604800;
        default: return ($now - $lastTime) >= 86400;
    }
}

try {
    if (!$auth->isLoggedIn()) {
        if ($action === 'auto_check') {
            if (shouldAutoBackup()) {
                $result = createBackup('auto');
                echo json_encode($result);
            } else {
                echo json_encode(['success' => true, 'message' => 'No auto backup needed']);
            }
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $currentUser = $auth->getCurrentUser();
    $roles = $db->where('user_roles', 'user_id', $currentUser['user_id']);
    $role = $roles[0]['role'] ?? '';
    if ($role !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }

    switch ($action) {
        case 'list':
            $backups = getBackupList();
            $settings = getBackupSettings();
            echo json_encode([
                'success' => true,
                'backups' => $backups,
                'settings' => $settings,
                'total_count' => count($backups),
            ]);
            break;

        case 'create':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $result = createBackup('manual');
            echo json_encode($result);
            break;

        case 'restore':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $filename = $input['filename'] ?? '';
            if (empty($filename)) {
                echo json_encode(['success' => false, 'message' => 'No backup file specified']);
                exit;
            }
            if (preg_match('/[\/\\\\]/', $filename)) {
                echo json_encode(['success' => false, 'message' => 'Invalid filename']);
                exit;
            }
            $result = restoreBackup($filename);
            echo json_encode($result);
            break;

        case 'delete':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $filename = $input['filename'] ?? '';
            if (empty($filename) || preg_match('/[\/\\\\]/', $filename)) {
                echo json_encode(['success' => false, 'message' => 'Invalid filename']);
                exit;
            }
            $path = $backupDir . '/' . basename($filename);
            if (file_exists($path)) {
                unlink($path);
                echo json_encode(['success' => true, 'message' => 'Backup deleted']);
            } else {
                echo json_encode(['success' => false, 'message' => 'File not found']);
            }
            break;

        case 'download':
            $filename = $input['filename'] ?? $_GET['filename'] ?? '';
            if (empty($filename) || preg_match('/[\/\\\\]/', $filename)) {
                echo json_encode(['success' => false, 'message' => 'Invalid filename']);
                exit;
            }
            $path = $backupDir . '/' . basename($filename);
            if (!file_exists($path)) {
                echo json_encode(['success' => false, 'message' => 'File not found']);
                exit;
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-cache');
            readfile($path);
            exit;

        case 'save_settings':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $settings = getBackupSettings();
            $settings['auto_enabled'] = filter_var($input['auto_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $allowedIntervals = ['hourly', 'daily', 'weekly'];
            $settings['auto_interval'] = in_array($input['auto_interval'] ?? '', $allowedIntervals) ? $input['auto_interval'] : 'daily';
            $settings['max_backups'] = max(1, min(50, (int)($input['max_backups'] ?? 10)));
            saveBackupSettings($settings);
            echo json_encode(['success' => true, 'message' => 'Backup settings saved', 'settings' => $settings]);
            break;

        case 'upload_restore':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
                exit;
            }
            $uploadedFile = $_FILES['backup_file'];
            $ext = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
            if ($ext !== 'zip') {
                echo json_encode(['success' => false, 'message' => 'Only ZIP files are allowed']);
                exit;
            }
            $destName = 'backup_' . date('Y-m-d_H-i-s') . '_uploaded.zip';
            $destPath = $backupDir . '/' . $destName;
            if (!move_uploaded_file($uploadedFile['tmp_name'], $destPath)) {
                echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file']);
                exit;
            }
            $result = restoreBackup($destName);
            echo json_encode($result);
            break;

        case 'auto_check':
            if (shouldAutoBackup()) {
                $result = createBackup('auto');
                echo json_encode($result);
            } else {
                echo json_encode(['success' => true, 'message' => 'No auto backup needed']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
