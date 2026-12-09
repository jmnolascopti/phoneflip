<?php

declare(strict_types=1);

function ensureDirectories(): void
{
    $dirs = [
        DATA_PATH,
        BACKUP_PATH,
        UPLOAD_PATH,
        PHONE_UPLOAD_PATH,
        RECEIPT_UPLOAD_PATH,
    ];

    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}

function getDefaultDataForKey(string $key): array
{
    if ($key === 'settings') {
        return [
            'business_name'       => 'PhoneFlip Personal Desk',
            'currency_code'       => 'PHP',
            'currency_symbol'     => '₱',
            'default_target_roi'  => 20,
            'aging_warning_days'  => 21,
            'aging_critical_days' => 45,
            'items_per_page'      => 15,
            'auto_backup'         => true,
            'updated_at'          => date('c'),
        ];
    }

    if ($key === 'brands') {
        $now = date('c');
        return [
            ['id' => 'BRD-APPLE',     'name' => 'Apple',     'created_at' => $now],
            ['id' => 'BRD-SAMSUNG',   'name' => 'Samsung',   'created_at' => $now],
            ['id' => 'BRD-XIAOMI',    'name' => 'Xiaomi',    'created_at' => $now],
            ['id' => 'BRD-REDMI',     'name' => 'Redmi',     'created_at' => $now],
            ['id' => 'BRD-POCO',      'name' => 'POCO',      'created_at' => $now],
            ['id' => 'BRD-INFINIX',   'name' => 'Infinix',   'created_at' => $now],
            ['id' => 'BRD-TECNO',     'name' => 'TECNO',     'created_at' => $now],
            ['id' => 'BRD-ITEL',      'name' => 'itel',      'created_at' => $now],
            ['id' => 'BRD-OPPO',      'name' => 'OPPO',      'created_at' => $now],
            ['id' => 'BRD-REALME',    'name' => 'realme',    'created_at' => $now],
            ['id' => 'BRD-VIVO',      'name' => 'vivo',      'created_at' => $now],
            ['id' => 'BRD-HONOR',     'name' => 'HONOR',     'created_at' => $now],
            ['id' => 'BRD-HUAWEI',    'name' => 'Huawei',    'created_at' => $now],
            ['id' => 'BRD-ONEPLUS',   'name' => 'OnePlus',   'created_at' => $now],
            ['id' => 'BRD-GOOGLE',    'name' => 'Google',    'created_at' => $now],
            ['id' => 'BRD-ASUS',      'name' => 'ASUS ROG',  'created_at' => $now],
            ['id' => 'BRD-REDMAGIC',  'name' => 'RedMagic',  'created_at' => $now],
            ['id' => 'BRD-NOTHING',   'name' => 'Nothing',   'created_at' => $now],
            ['id' => 'BRD-ZTE',       'name' => 'ZTE / nubia','created_at' => $now],
            ['id' => 'BRD-CHERRY',    'name' => 'Cherry Mobile', 'created_at' => $now],
            ['id' => 'BRD-OTHER',     'name' => 'Other',     'created_at' => $now],
        ];
    }

    if ($key === 'phone_models') {
        return [
            ['id' => 'MOD-IP15PM', 'brand' => 'Apple', 'name' => 'iPhone 15 Pro Max', 'default_ram' => '8GB', 'default_storage' => '256GB', 'created_at' => date('c')],
            ['id' => 'MOD-IP14P', 'brand' => 'Apple', 'name' => 'iPhone 14 Pro', 'default_ram' => '6GB', 'default_storage' => '128GB', 'created_at' => date('c')],
            ['id' => 'MOD-IP13', 'brand' => 'Apple', 'name' => 'iPhone 13', 'default_ram' => '4GB', 'default_storage' => '128GB', 'created_at' => date('c')],
            ['id' => 'MOD-S24U', 'brand' => 'Samsung', 'name' => 'Galaxy S24 Ultra', 'default_ram' => '12GB', 'default_storage' => '256GB', 'created_at' => date('c')],
            ['id' => 'MOD-S23', 'brand' => 'Samsung', 'name' => 'Galaxy S23', 'default_ram' => '8GB', 'default_storage' => '256GB', 'created_at' => date('c')],
            ['id' => 'MOD-P8P', 'brand' => 'Google', 'name' => 'Pixel 8 Pro', 'default_ram' => '12GB', 'default_storage' => '128GB', 'created_at' => date('c')],
        ];
    }

    if ($key === 'users') {
        return [
            [
                'id'            => 'USR-OWNER',
                'username'      => 'admin',
                'password_hash' => password_hash('admin', PASSWORD_DEFAULT),
                'created_at'    => date('c'),
                'updated_at'    => date('c'),
            ],
        ];
    }

    if ($key === 'templates') {
        $now = date('c');
        return [
            ['id' => 'TPL-1', 'brand' => 'Apple',   'model' => 'iPhone 13',          'ram' => '4GB',  'rom' => '128GB', 'created_at' => $now],
            ['id' => 'TPL-2', 'brand' => 'Apple',   'model' => 'iPhone 14 Pro',      'ram' => '6GB',  'rom' => '256GB', 'created_at' => $now],
            ['id' => 'TPL-3', 'brand' => 'Apple',   'model' => 'iPhone 15 Pro Max',  'ram' => '8GB',  'rom' => '256GB', 'created_at' => $now],
            ['id' => 'TPL-4', 'brand' => 'Samsung', 'model' => 'Galaxy S24 Ultra',   'ram' => '12GB', 'rom' => '512GB', 'created_at' => $now],
            ['id' => 'TPL-5', 'brand' => 'Infinix', 'model' => 'GT 20 Pro',          'ram' => '12GB', 'rom' => '256GB', 'created_at' => $now],
            ['id' => 'TPL-6', 'brand' => 'POCO',    'model' => 'X6 Pro 5G',          'ram' => '12GB', 'rom' => '512GB', 'created_at' => $now],
        ];
    }

    return [];
}

function initializeStorage(): void
{
    ensureDirectories();

    foreach (DATA_FILES as $key => $filename) {
        $filePath = DATA_PATH . DIRECTORY_SEPARATOR . $filename;
        if (!file_exists($filePath)) {
            $defaultData = getDefaultDataForKey($key);
            writeData($key, $defaultData, false);
        }
    }
}

function resolveDataFilePath(string $key): string
{
    if (!array_key_exists($key, DATA_FILES)) {
        throw new InvalidArgumentException('Invalid data store key: ' . $key);
    }

    $account = $_SESSION['auth_user'] ?? null;
    $accountId = is_array($account) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string)($account['id'] ?? '')) : '';
    if ($key !== 'users' && !empty($account['isolated_data']) && $accountId !== '') {
        $accountDirectory = DATA_PATH . DIRECTORY_SEPARATOR . 'accounts' . DIRECTORY_SEPARATOR . $accountId;
        if (!is_dir($accountDirectory)) {
            mkdir($accountDirectory, 0755, true);
        }
        return $accountDirectory . DIRECTORY_SEPARATOR . DATA_FILES[$key];
    }

    return DATA_PATH . DIRECTORY_SEPARATOR . DATA_FILES[$key];
}

function getDataFilePath(string $key): string
{
    return resolveDataFilePath($key);
}

function isAccountDataIsolated(): bool
{
    return !empty($_SESSION['auth_user']['isolated_data']);
}

function getAccountFullBackupPrefix(): string
{
    if (!isAccountDataIsolated()) {
        return 'full_backup_';
    }

    $accountId = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($_SESSION['auth_user']['id'] ?? ''));
    return 'full_backup_' . $accountId . '_';
}

function isFullBackupForCurrentAccount(string $filename): bool
{
    if (isAccountDataIsolated()) {
        return str_starts_with($filename, getAccountFullBackupPrefix()) && str_ends_with($filename, '.txt');
    }

    return preg_match('/^full_backup_\d{8}_\d{6}\.txt$/', $filename) === 1;
}

function readData(string $key): array
{
    $fallback = getDefaultDataForKey($key);
    $path = getDataFilePath($key);

    if (!file_exists($path)) {
        return $fallback;
    }

    $handle = @fopen($path, 'rb');
    if ($handle === false) {
        return $fallback;
    }

    if (!flock($handle, LOCK_SH)) {
        fclose($handle);
        return $fallback;
    }

    $raw = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    if ($raw === false || trim($raw) === '') {
        return $fallback;
    }

    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : $fallback;
}

function createBackupSnapshot(string $key): ?string
{
    $sourcePath = resolveDataFilePath($key);
    if (!file_exists($sourcePath)) {
        return null;
    }

    ensureDirectories();
    $timestamp = date('Ymd_His');
    $backupName = $key . '_' . $timestamp . '_' . bin2hex(random_bytes(2)) . '.txt';
    $destPath = BACKUP_PATH . DIRECTORY_SEPARATOR . $backupName;

    if (copy($sourcePath, $destPath)) {
        pruneOldBackups($key, 25);
        return $destPath;
    }

    return null;
}

function pruneOldBackups(string $key, int $keep = 25): void
{
    $pattern = BACKUP_PATH . DIRECTORY_SEPARATOR . $key . '_*.txt';
    $files = glob($pattern);
    if ($files === false || count($files) <= $keep) {
        return;
    }

    usort($files, static function (string $a, string $b): int {
        return filemtime($b) <=> filemtime($a);
    });

    $toDelete = array_slice($files, $keep);
    foreach ($toDelete as $oldFile) {
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }
}

function writeData(string $key, array $data, bool $createBackup = true): bool
{
    ensureDirectories();
    $targetPath = resolveDataFilePath($key);

    if ($createBackup && file_exists($targetPath)) {
        createBackupSnapshot($key);
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    $tempPath = $targetPath . '.tmp.' . bin2hex(random_bytes(4));
    $handle = fopen($tempPath, 'wb');
    if ($handle === false) {
        return false;
    }

    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        @unlink($tempPath);
        return false;
    }

    $bytesWritten = fwrite($handle, $json);
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    if ($bytesWritten === false) {
        @unlink($tempPath);
        return false;
    }

    if (!rename($tempPath, $targetPath)) {
        @unlink($tempPath);
        return false;
    }

    return true;
}

function findRecordById(string $key, string $id): ?array
{
    $records = readData($key);
    foreach ($records as $record) {
        if (isset($record['id']) && $record['id'] === $id) {
            return $record;
        }
    }
    return null;
}

function insertRecord(string $key, array $record): bool
{
    $records = readData($key);
    $records[] = $record;
    return writeData($key, $records, true);
}

function updateRecord(string $key, string $id, array $updatedFields): bool
{
    $records = readData($key);
    $found = false;

    foreach ($records as $index => $record) {
        if (isset($record['id']) && $record['id'] === $id) {
            $records[$index] = array_merge($record, $updatedFields, ['updated_at' => date('c')]);
            $found = true;
            break;
        }
    }

    if (!$found) {
        return false;
    }

    return writeData($key, $records, true);
}

function deleteRecord(string $key, string $id): bool
{
    $records = readData($key);
    $filtered = array_values(array_filter($records, static function (array $record) use ($id): bool {
        return ($record['id'] ?? '') !== $id;
    }));

    if (count($filtered) === count($records)) {
        return false;
    }

    return writeData($key, $filtered, true);
}

function getSettings(): array
{
    $saved = readData('settings');
    return array_merge(getDefaultDataForKey('settings'), $saved);
}