<?php

declare(strict_types=1);

const ALLOWED_IMAGE_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

const MAX_IMAGE_BYTES = 5242880;

function normalizeUploadedFilesArray(array $fileInput): array
{
    $normalized = [];
    if (!isset($fileInput['name'])) {
        return $normalized;
    }

    if (is_array($fileInput['name'])) {
        $count = count($fileInput['name']);
        for ($i = 0; $i < $count; $i++) {
            if (($fileInput['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $normalized[] = [
                'name'     => $fileInput['name'][$i] ?? '',
                'type'     => $fileInput['type'][$i] ?? '',
                'tmp_name' => $fileInput['tmp_name'][$i] ?? '',
                'error'    => $fileInput['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $fileInput['size'][$i] ?? 0,
            ];
        }
    } elseif (($fileInput['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $normalized[] = $fileInput;
    }

    return $normalized;
}

function uploadPhoneImages(string $phoneId, array $fileInput): array
{
    $safePhoneId = sanitizePathSegment($phoneId);
    if ($safePhoneId === '') {
        return ['paths' => [], 'errors' => ['Invalid phone identifier for upload directory.']];
    }

    $files = normalizeUploadedFilesArray($fileInput);
    if (empty($files)) {
        return ['paths' => [], 'errors' => []];
    }

    $targetDir = PHONE_UPLOAD_PATH . DIRECTORY_SEPARATOR . $safePhoneId;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['paths' => [], 'errors' => ['Unable to create phone upload directory.']];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $savedPaths = [];
    $errors = [];

    foreach ($files as $file) {
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload ' . ($file['name'] ?? 'image') . ' (code ' . $file['error'] . ').';
            continue;
        }

        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > MAX_IMAGE_BYTES) {
            $errors[] = ($file['name'] ?? 'Image') . ' exceeds the 5MB size limit.';
            continue;
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $errors[] = 'Invalid upload stream for ' . ($file['name'] ?? 'image') . '.';
            continue;
        }

        $detectedMime = $finfo->file($tmpPath);
        if (!is_string($detectedMime) || !array_key_exists($detectedMime, ALLOWED_IMAGE_MIMES)) {
            $errors[] = ($file['name'] ?? 'File') . ' must be a valid JPG, PNG, or WEBP image.';
            continue;
        }

        if (@getimagesize($tmpPath) === false) {
            $errors[] = ($file['name'] ?? 'File') . ' failed image integrity verification.';
            continue;
        }

        $extension = ALLOWED_IMAGE_MIMES[$detectedMime];
        $newFilename = 'IMG-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
        $destination = $targetDir . DIRECTORY_SEPARATOR . $newFilename;

        if (move_uploaded_file($tmpPath, $destination)) {
            $savedPaths[] = 'uploads/phones/' . $safePhoneId . '/' . $newFilename;
        } else {
            $errors[] = 'Could not save ' . ($file['name'] ?? 'image') . ' to disk.';
        }
    }

    return ['paths' => $savedPaths, 'errors' => $errors];
}

function deletePhoneImageFile(string $relativePath): bool
{
    $normalized = str_replace('\\', '/', $relativePath);
    if (!str_starts_with($normalized, 'uploads/phones/')) {
        return false;
    }

    $fullPath = realpath(BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized));
    $baseUploadReal = realpath(PHONE_UPLOAD_PATH);

    if ($fullPath === false || $baseUploadReal === false) {
        return false;
    }

    if (!str_starts_with($fullPath, $baseUploadReal . DIRECTORY_SEPARATOR)) {
        return false;
    }

    if (is_file($fullPath)) {
        return @unlink($fullPath);
    }

    return false;
}

function deletePhoneUploadDirectory(string $phoneId): void
{
    $safePhoneId = sanitizePathSegment($phoneId);
    if ($safePhoneId === '') {
        return;
    }

    $dirPath = PHONE_UPLOAD_PATH . DIRECTORY_SEPARATOR . $safePhoneId;
    if (!is_dir($dirPath)) {
        return;
    }

    $items = scandir($dirPath);
    if (is_array($items)) {
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $file = $dirPath . DIRECTORY_SEPARATOR . $item;
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
    @rmdir($dirPath);
}
function uploadReceiptFile(array $fileInput): array
{
    if (($fileInput['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['path' => '', 'error' => null];
    }

    if (($fileInput['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['path' => '', 'error' => 'Receipt upload failed (code ' . $fileInput['error'] . ').'];
    }

    if (($fileInput['size'] ?? 0) <= 0 || ($fileInput['size'] ?? 0) > MAX_IMAGE_BYTES) {
        return ['path' => '', 'error' => 'Receipt file must be under 5MB.'];
    }

    $tmpPath = (string)($fileInput['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['path' => '', 'error' => 'Invalid receipt upload stream.'];
    }

    if (!is_dir(RECEIPT_UPLOAD_PATH) && !mkdir(RECEIPT_UPLOAD_PATH, 0755, true)) {
        return ['path' => '', 'error' => 'Unable to create receipts directory.'];
    }

    $allowedReceiptMimes = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($tmpPath);

    if (!is_string($detectedMime) || !array_key_exists($detectedMime, $allowedReceiptMimes)) {
        return ['path' => '', 'error' => 'Receipt must be a JPG, PNG, WEBP, or PDF file.'];
    }

    if (str_starts_with($detectedMime, 'image/') && @getimagesize($tmpPath) === false) {
        return ['path' => '', 'error' => 'Receipt image failed integrity check.'];
    }

    $ext = $allowedReceiptMimes[$detectedMime];
    $filename = 'RCP-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = RECEIPT_UPLOAD_PATH . DIRECTORY_SEPARATOR . $filename;

    if (move_uploaded_file($tmpPath, $destPath)) {
        return ['path' => 'uploads/receipts/' . $filename, 'error' => null];
    }

    return ['path' => '', 'error' => 'Failed to save receipt to disk.'];
}

function deleteReceiptFile(string $relativePath): void
{
    $normalized = str_replace('\\', '/', $relativePath);
    if ($normalized === '' || !str_starts_with($normalized, 'uploads/receipts/')) {
        return;
    }

    $fullPath = realpath(BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized));
    $baseReal = realpath(RECEIPT_UPLOAD_PATH);

    if ($fullPath !== false && $baseReal !== false && str_starts_with($fullPath, $baseReal . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}