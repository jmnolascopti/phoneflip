<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
        $localSessions = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($localSessions)) {
            @mkdir($localSessions, 0755, true);
        }
        if (is_dir($localSessions) && is_writable($localSessions)) {
            session_save_path($localSessions);
        }
    }
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

define('APP_NAME', 'PhoneFlip');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', dirname(__DIR__));
define('DATA_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'data');
define('BACKUP_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'backups');
define('UPLOAD_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('PHONE_UPLOAD_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'phones');
define('RECEIPT_UPLOAD_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'receipts');

define('DATA_FILES', [
    'users'         => 'users.txt',
    'inventory'     => 'inventory.txt',
    'transactions'  => 'transactions.txt',
    'expenses'      => 'expenses.txt',
    'payments'      => 'payments.txt',
    'brands'        => 'brands.txt',
    'phone_models'  => 'phone-models.txt',
    'deal_items'    => 'deal-items.txt',
    'price_history' => 'price-history.txt',
    'settings'      => 'settings.txt',
    'templates'       => 'templates.txt',
    'warranty_claims' => 'warranty_claims.txt',
]);

define('ALLOWED_PAGES', [
    'dashboard',
    'inventory',
    'phone-details',
    'transactions',
    'purchases',
    'sales',
    'reservations',
    'trade-ins',
    'warranty',
    'expenses',
    'price-tracker',
    'analytics',
    'reports',
    'settings',
]);

date_default_timezone_set('Asia/Manila');