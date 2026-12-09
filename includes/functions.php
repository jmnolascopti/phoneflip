<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function generateId(string $prefix = 'REC'): string
{
    $cleanPrefix = preg_replace('/[^A-Z0-9]/', '', strtoupper($prefix));
    $timestamp = date('YmdHis');
    $random = strtoupper(bin2hex(random_bytes(3)));
    return $cleanPrefix . '-' . $timestamp . '-' . $random;
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(getCsrfToken()) . '">';
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function toCents(float|int|string $amount): int
{
    if (is_int($amount)) {
        return $amount * 100;
    }
    $cleaned = preg_replace('/[^0-9.\-]/', '', (string)$amount);
    if ($cleaned === '' || $cleaned === '-' || $cleaned === '.') {
        return 0;
    }
    return (int)round((float)$cleaned * 100);
}

function fromCents(int $cents): float
{
    return $cents / 100;
}

function formatMoney(int $cents, ?string $symbol = null): string
{
    if ($symbol === null) {
        $settings = getSettings();
        $symbol = $settings['currency_symbol'] ?? '₱';
    }
    $isNegative = $cents < 0;
    $absCents = abs($cents);
    $formatted = number_format($absCents / 100, 2, '.', ',');
    return ($isNegative ? '-' : '') . $symbol . $formatted;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

function sanitizePathSegment(string $segment): string
{
    return preg_replace('/[^a-zA-Z0-9_\-]/', '', $segment);
}

function redirect(string $url): never
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Location: ' . $url);
    exit;
}

function formatDateDisplay(?string $dateStr): string
{
    if ($dateStr === null || trim($dateStr) === '') {
        return '—';
    }
    $ts = strtotime($dateStr);
    return $ts !== false ? date('F j, Y', $ts) : e($dateStr); // e.g., December 25, 2002
}

function formatDateInputValue(?string $dateStr): string
{
    if ($dateStr === null || trim($dateStr) === '') {
        return date('Y-m-d');
    }
    $ts = strtotime($dateStr);
    return $ts !== false ? date('Y-m-d', $ts) : date('Y-m-d');
}

function formatDateTimeDisplay(?string $dateStr): string
{
    if ($dateStr === null || trim($dateStr) === '') {
        return '—';
    }
    $ts = strtotime($dateStr);
    return $ts !== false ? date('F j, Y \a\t g:i A', $ts) : e($dateStr); // e.g., December 25, 2002 at 3:45 PM
}

function displayModelName(mixed $brand, mixed $model): string
{
    $brand = trim((string)$brand);
    $model = trim((string)$model);

    if ($brand !== '' && strncasecmp($model, $brand, strlen($brand)) === 0) {
        $nextCharacter = substr($model, strlen($brand), 1);
        if ($nextCharacter === '' || ctype_space($nextCharacter)) {
            $model = trim(substr($model, strlen($brand)));
        }
    }

    return $model !== '' ? $model : $brand;
}

function displayDeviceName(mixed $brand, mixed $model): string
{
    $brand = trim((string)$brand);
    $model = displayModelName($brand, $model);
    if (strcasecmp($brand, 'Other Product') === 0) {
        return $model;
    }
    return trim($brand . ($model !== '' && strcasecmp($brand, $model) !== 0 ? ' ' . $model : ''));
}

function getDeviceWarrantyType(array $unit): string
{
    $type = trim((string)($unit['device_warranty_type'] ?? ($unit['warranty_type'] ?? 'None')));
    if (!array_key_exists('device_warranty_type', $unit) && strcasecmp($type, 'Seller / Shop Warranty') === 0) {
        return 'None';
    }
    return $type !== '' ? $type : 'None';
}

function getDeviceWarrantyUntil(array $unit): string
{
    if (array_key_exists('device_warranty_until', $unit)) {
        return trim((string)$unit['device_warranty_until']);
    }

    return strcasecmp(getDeviceWarrantyType($unit), 'None') !== 0
        ? trim((string)($unit['warranty_until'] ?? ''))
        : '';
}

function getPersonalWarrantyUntil(array $transaction, array $unit): string
{
    foreach ([
        $transaction['buyer_warranty_until'] ?? '',
        $unit['buyer_warranty_until'] ?? '',
    ] as $until) {
        $until = trim((string)$until);
        if ($until !== '') {
            return $until;
        }
    }

    $hasExplicitDeviceFields = array_key_exists('device_warranty_type', $unit)
        || array_key_exists('device_warranty_until', $unit);
    if (!$hasExplicitDeviceFields && strcasecmp(getDeviceWarrantyType($unit), 'None') === 0) {
        return trim((string)($unit['warranty_until'] ?? ''));
    }

    return '';
}

function normalizeCapacityGb(mixed $value): string
{
    $digits = preg_replace('/[^0-9]/', '', trim((string)$value)) ?? '';
    return $digits !== '' ? $digits . 'GB' : '';
}

function extractCapacityNumber(mixed $value): string
{
    return preg_replace('/[^0-9]/', '', trim((string)$value)) ?? '';
}

function formatSpecsGb(mixed $ram, mixed $rom): string
{
    $r = normalizeCapacityGb($ram);
    $s = normalizeCapacityGb($rom);
    if ($r !== '' && $s !== '') {
        return $r . ' / ' . $s;
    }
    return $r !== '' ? $r : ($s !== '' ? $s : '—');
}