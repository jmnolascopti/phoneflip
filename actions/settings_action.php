<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/storage.php';

initializeStorage();

require_once BASE_PATH . '/includes/auth.php';
requireAuth('../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php?page=settings');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Security verification failed. Please refresh and try again.');
    redirect('../index.php?page=settings');
}

$action = (string)($_POST['action'] ?? '');

if ($action === 'update_settings') {
    $businessName = trim((string)($_POST['business_name'] ?? 'PhoneFlip Personal Desk'));
    $currencyCode = strtoupper(trim((string)($_POST['currency_code'] ?? 'PHP')));
    $currencySymbol = trim((string)($_POST['currency_symbol'] ?? '₱'));
    $defaultTargetRoi = max(0, min(500, (float)($_POST['default_target_roi'] ?? 20)));
    $agingWarningDays = max(1, min(365, (int)($_POST['aging_warning_days'] ?? 21)));
    $agingCriticalDays = max($agingWarningDays + 1, min(730, (int)($_POST['aging_critical_days'] ?? 45)));$itemsPerPage = max(5, min(100, (int)($_POST['items_per_page'] ?? 15)));$autoBackup = isset($_POST['auto_backup']) &&$_POST['auto_backup'] === '1';

    $current = getSettings();
    $updated = array_merge($current, [
        'business_name'       => $businessName !== '' ?$businessName : 'PhoneFlip Personal Desk',
        'currency_code'       => $currencyCode !== '' ?$currencyCode : 'PHP',
        'currency_symbol'     => $currencySymbol !== '' ?$currencySymbol : '₱',
        'default_target_roi'  => $defaultTargetRoi,
        'aging_warning_days'  => $agingWarningDays,
        'aging_critical_days' => $agingCriticalDays,
        'items_per_page'      => $itemsPerPage,
        'auto_backup'         => $autoBackup,
        'updated_at'          => date('c'),
    ]);

    if (writeData('settings', $updated, true)) {
        setFlash('success', 'Desk preferences saved.');
    } else {
        setFlash('danger', 'Failed to update settings file.');
    }
    redirect('../index.php?page=settings');
}

if ($action === 'create_full_backup') {
    ensureDirectories();
    $bundle = [
        'app'        => APP_NAME,
        'version'    => APP_VERSION,
        'created_at' => date('c'),
        'stores'     => [],
    ];

    foreach (array_keys(DATA_FILES) as $key) {
        if ($key === 'users' && isAccountDataIsolated()) {
            continue;
        }
        $bundle['stores'][$key] = readData($key);
    }

    $json = json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        setFlash('danger', 'Failed to encode backup archive.');
        redirect('../index.php?page=settings');
    }

    $backupFilename = getAccountFullBackupPrefix() . date('Ymd_His') . '.txt';
    $backupDest = BACKUP_PATH . DIRECTORY_SEPARATOR . $backupFilename;

    if (file_put_contents($backupDest,$json, LOCK_EX) !== false) {
        setFlash('success', 'Full system snapshot saved to backups/' . $backupFilename . '.');
    } else {
        setFlash('danger', 'Unable to write full backup snapshot.');
    }
    redirect('../index.php?page=settings');
}

if ($action === 'download_full_backup') {$bundle = [
        'app'        => APP_NAME,
        'version'    => APP_VERSION,
        'created_at' => date('c'),
        'stores'     => [],
    ];

    foreach (array_keys(DATA_FILES) as $key) {
        if ($key === 'users' && isAccountDataIsolated()) {
            continue;
        }
        $bundle['stores'][$key] = readData($key);
    }

    $json = json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $downloadName = 'phoneflip_backup_' . date('Ymd_His') . '.txt';

    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Pragma: no-cache');
    echo $json;
    exit;
}

if ($action === 'restore_backup') {$rawJson = '';

    if (!empty($_POST['server_backup_file'])) {
        $selectedFile = basename((string)$_POST['server_backup_file']);
        if (!isFullBackupForCurrentAccount($selectedFile)) {
            setFlash('danger', 'Invalid server backup file selected.');
            redirect('../index.php?page=settings');
        }
        $fullPath = BACKUP_PATH . DIRECTORY_SEPARATOR . $selectedFile;
        if (is_file($fullPath)) {
            $rawJson = (string)file_get_contents($fullPath);
        }
    } elseif (!empty($_FILES['backup_file']) && ($_FILES['backup_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $tmpName = (string)($_FILES['backup_file']['tmp_name'] ?? '');
        if ($tmpName !== '' && is_uploaded_file($tmpName)) {
            $rawJson = (string)file_get_contents($tmpName);
        }
    }

    if (trim($rawJson) === '') {
        setFlash('danger', 'Please select a server snapshot or upload a valid PhoneFlip backup .txt/.json file.');
        redirect('../index.php?page=settings');
    }

    $decoded = json_decode($rawJson, true);
    if (!is_array($decoded) || ($decoded['app'] ?? '') !== APP_NAME || !is_array($decoded['stores'] ?? null)) {
        setFlash('danger', 'Invalid backup format. File must be an authentic PhoneFlip full backup archive.');
        redirect('../index.php?page=settings');
    }

    foreach (array_keys(DATA_FILES) as $key) {
        if ($key === 'users' && isAccountDataIsolated()) {
            continue;
        }
        createBackupSnapshot($key);
    }

    $restoredCount = 0;
    foreach (array_keys(DATA_FILES) as $key) {
        if ($key === 'users' && isAccountDataIsolated()) {
            continue;
        }
        if (isset($decoded['stores'][$key]) && is_array($decoded['stores'][$key])) {
            writeData($key,$decoded['stores'][$key], false);$restoredCount++;
        }
    }

    setFlash('success', 'System restored across ' . $restoredCount . ' data stores. Pre-restore safety snapshots were saved.');
    redirect('../index.php?page=settings');
}

if ($action === 'add_template' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $brand = trim((string)($_POST['brand'] ?? ''));
    $model = trim((string)($_POST['model'] ?? ''));
    $ram   = normalizeCapacityGb($_POST['ram'] ?? '');
    $rom   = normalizeCapacityGb($_POST['rom'] ?? '');

    if ($brand !== '' && $model !== '' && $ram !== '' && $rom !== '') {
        appendRecord('templates', [
            'id'         => generateId('TPL'),
            'brand'      => $brand,
            'model'      => $model,
            'ram'        => $ram,
            'rom'        => $rom,
            'created_at' => date('c'),
        ]);
        setFlash('success', 'Phone template saved.');
    }
    redirect('../index.php?page=settings');
}

if ($action === 'delete_template' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    deleteRecord('templates', (string)($_POST['id'] ?? ''));
    setFlash('info', 'Template removed.');
    redirect('../index.php?page=settings');
}

redirect('../index.php?page=settings');