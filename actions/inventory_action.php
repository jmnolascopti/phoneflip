<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/storage.php';
require_once BASE_PATH . '/includes/finance.php';
require_once BASE_PATH . '/includes/uploads.php';

initializeStorage();

require_once BASE_PATH . '/includes/auth.php';
requireAuth('../index.php');

processExpiredReservations();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php?page=inventory');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Security verification failed. Please refresh and try again.');
    redirect('../index.php?page=inventory');
}

$action = (string)($_POST['action'] ?? '');

if ($action === 'create_phone') {
    $brand = trim((string)($_POST['brand'] ?? ''));
    $model = trim((string)($_POST['model'] ?? ''));
    $ram = normalizeCapacityGb($_POST['ram'] ?? '');
    $storage = normalizeCapacityGb($_POST['storage'] ?? '');
    $color = trim((string)($_POST['color'] ?? ''));
    $imei = trim((string)($_POST['imei'] ?? ''));
    $serialNumber = trim((string)($_POST['serial_number'] ?? ''));
    $batteryHealth = max(0, min(100, (int)($_POST['battery_health'] ?? 100)));
    $batteryCycles = max(0, (int)($_POST['battery_cycles'] ?? 0));
    $condition = trim((string)($_POST['condition'] ?? 'Excellent'));
    $defects = trim((string)($_POST['defects'] ?? ''));
    $networkStatus = trim((string)($_POST['network_status'] ?? 'Factory Unlocked'));
    $accessories = trim((string)($_POST['accessories'] ?? ''));
    $warrantyType = trim((string)($_POST['device_warranty_type'] ?? ($_POST['purchase_warranty_type'] ?? 'None')));
    $warrantyUntil = trim((string)($_POST['device_warranty_until'] ?? ($_POST['purchase_warranty_until'] ?? '')));
    $purchaseDate = trim((string)($_POST['purchase_date'] ?? date('Y-m-d')));
    $purchasePriceCents = max(0, toCents($_POST['purchase_price'] ?? 0));
    $additionalExpensesCents = max(0, toCents($_POST['additional_expenses'] ?? 0));
    $askingPriceCents = max(0, toCents($_POST['asking_price'] ?? 0));
    $minSellingPriceCents = max(0, toCents($_POST['min_selling_price'] ?? 0));
    $status = trim((string)($_POST['status'] ?? 'available'));
    $notes = trim((string)($_POST['notes'] ?? ''));

    if ($brand === '' || $model === '') {
        setFlash('danger', 'Brand and Model are required fields.');
        redirect('../index.php?page=inventory&focus=' . ($brand === '' ? 'phoneBrandSelect' : 'phoneModelInput'));
    }

    $ramCapacity = (int)extractCapacityNumber($ram);
    $storageCapacity = (int)extractCapacityNumber($storage);
    if ($ramCapacity < 1 || $ramCapacity > 128) {
        setFlash('danger', 'Enter a valid RAM capacity between 1 and 128 GB.');
        redirect('../index.php?page=inventory&focus=phoneRamInput');
    }
    if ($storageCapacity < 8 || $storageCapacity > 4096) {
        setFlash('danger', 'Enter a valid storage capacity between 8 and 4096 GB.');
        redirect('../index.php?page=inventory&focus=phoneStorageInput');
    }
    if ($purchasePriceCents <= 0) {
        setFlash('danger', 'Purchase price must be greater than zero.');
        redirect('../index.php?page=inventory&focus=inventoryPurchasePriceInput');
    }
    if ($askingPriceCents <= 0) {
        setFlash('danger', 'Asking price must be greater than zero.');
        redirect('../index.php?page=inventory&focus=inventoryAskingPriceInput');
    }
    if ($minSellingPriceCents > $askingPriceCents) {
        setFlash('danger', 'Minimum floor price cannot be greater than the asking price.');
        redirect('../index.php?page=inventory&focus=inventoryAskingPriceInput');
    }

    $allowedStatuses = ['available', 'reserved', 'repair', 'sold'];
    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'available';
    }

    if ($imei !== '') {
        $existingInventory = readData('inventory');
        foreach ($existingInventory as $existing) {
            if (($existing['imei'] ?? '') === $imei && ($existing['status'] ?? '') !== 'sold') {
                setFlash('danger', 'An active unit with IMEI ' . $imei . ' already exists in inventory.');
                redirect('../index.php?page=inventory');
            }
        }
    }

    $phoneId = generateId('PHN');
    $images = [];
    $primaryImage = '';

    if (!empty($_FILES['images'])) {
        $uploadResult = uploadPhoneImages($phoneId, $_FILES['images']);
        $images = $uploadResult['paths'];
        if (!empty($images)) {
            $primaryImage = $images[0];
        }
        foreach ($uploadResult['errors'] as $err) {
            setFlash('warning', $err);
        }
    }

    $record = [
        'id'                        => $phoneId,
        'brand'                     => $brand,
        'model'                     => $model,
        'ram'                       => $ram,
        'storage'                   => $storage,
        'color'                     => $color,
        'imei'                      => $imei,
        'serial_number'             => $serialNumber,
        'battery_health'            => $batteryHealth,
        'battery_cycles'            => $batteryCycles,
        'condition'                 => $condition,
        'defects'                   => $defects,
        'network_status'            => $networkStatus,
        'accessories'               => $accessories,
        'device_warranty_type'      => $warrantyType,
        'device_warranty_until'     => $warrantyUntil,
        'images'                    => $images,
        'primary_image'             => $primaryImage,
        'purchase_date'             => $purchaseDate !== '' ? $purchaseDate : date('Y-m-d'),
        'purchase_price_cents'      => $purchasePriceCents,
        'additional_expenses_cents' => $additionalExpensesCents,
        'asking_price_cents'        => $askingPriceCents,
        'min_selling_price_cents'   => $minSellingPriceCents,
        'status'                    => $status,
        'notes'                     => $notes,
        'created_at'                => date('c'),
        'updated_at'                => date('c'),
    ];

    if (insertRecord('inventory', $record)) {
        insertRecord('price_history', [
            'id'                      => generateId('PRC'),
            'phone_id'                => $phoneId,
            'brand'                   => $brand,
            'model'                   => $model,
            'asking_price_cents'      => $askingPriceCents,
            'min_selling_price_cents' => $minSellingPriceCents,
            'cost_basis_cents'        => calculateTotalCostBasis($purchasePriceCents, $additionalExpensesCents),
            'reason'                  => 'Initial listing',
            'recorded_at'             => date('c'),
        ]);
        setFlash('success', $brand . ' ' . $model . ' added to inventory (' . $phoneId . ').');
        redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
    }

    setFlash('danger', 'Failed to save unit record.');
    redirect('../index.php?page=inventory');
}

if ($action === 'update_phone') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $existing = findRecordById('inventory', $phoneId);

    if ($existing === null) {
        setFlash('danger', 'Phone unit not found.');
        redirect('../index.php?page=inventory');
    }

    $brand = trim((string)($_POST['brand'] ?? $existing['brand']));
    $model = trim((string)($_POST['model'] ?? $existing['model']));
    $ram = normalizeCapacityGb($_POST['ram'] ?? '');
    $storage = normalizeCapacityGb($_POST['storage'] ?? '');
    $color = trim((string)($_POST['color'] ?? ''));
    $imei = trim((string)($_POST['imei'] ?? ''));
    $serialNumber = trim((string)($_POST['serial_number'] ?? ''));
    $batteryHealth = max(0, min(100, (int)($_POST['battery_health'] ?? 100)));
    $batteryCycles = max(0, (int)($_POST['battery_cycles'] ?? 0));
    $condition = trim((string)($_POST['condition'] ?? 'Excellent'));
    $defects = trim((string)($_POST['defects'] ?? ''));
    $networkStatus = trim((string)($_POST['network_status'] ?? 'Factory Unlocked'));
    $accessories = trim((string)($_POST['accessories'] ?? ''));
    $warrantyType = trim((string)($_POST['device_warranty_type'] ?? getDeviceWarrantyType($existing)));
    $warrantyUntil = trim((string)($_POST['device_warranty_until'] ?? getDeviceWarrantyUntil($existing)));
    $personalWarrantyUntil = array_key_exists('buyer_warranty_until', $_POST)
        ? trim((string)$_POST['buyer_warranty_until'])
        : getPersonalWarrantyUntil([], $existing);
    $purchaseDate = trim((string)($_POST['purchase_date'] ?? ($existing['purchase_date'] ?? date('Y-m-d'))));
    $purchasePriceCents = max(0, toCents($_POST['purchase_price'] ?? 0));
    $additionalExpensesCents = max(0, toCents($_POST['additional_expenses'] ?? 0));
    $askingPriceCents = max(0, toCents($_POST['asking_price'] ?? 0));
    $minSellingPriceCents = max(0, toCents($_POST['min_selling_price'] ?? 0));
    $status = trim((string)($_POST['status'] ?? ($existing['status'] ?? 'available')));
    $notes = trim((string)($_POST['notes'] ?? ''));

    $allowedStatuses = ['available', 'reserved', 'repair', 'sold'];
    if (!in_array($status, $allowedStatuses, true)) {
        $status = $existing['status'] ?? 'available';
    }

    $priceChanged = ((int)($existing['asking_price_cents'] ?? 0) !== $askingPriceCents)
        || ((int)($existing['min_selling_price_cents'] ?? 0) !== $minSellingPriceCents);

    $updated = updateRecord('inventory', $phoneId, [
        'brand'                     => $brand,
        'model'                     => $model,
        'ram'                       => $ram,
        'storage'                   => $storage,
        'color'                     => $color,
        'imei'                      => $imei,
        'serial_number'             => $serialNumber,
        'battery_health'            => $batteryHealth,
        'battery_cycles'            => $batteryCycles,
        'condition'                 => $condition,
        'defects'                   => $defects,
        'network_status'            => $networkStatus,
        'accessories'               => $accessories,
        'device_warranty_type'      => $warrantyType,
        'device_warranty_until'     => $warrantyUntil,
        'buyer_warranty_until'      => $personalWarrantyUntil,
        'purchase_date'             => $purchaseDate,
        'purchase_price_cents'      => $purchasePriceCents,
        'additional_expenses_cents' => $additionalExpensesCents,
        'asking_price_cents'        => $askingPriceCents,
        'min_selling_price_cents'   => $minSellingPriceCents,
        'status'                    => $status,
        'notes'                     => $notes,
    ]);

    if ($updated) {
        $saleTxId = trim((string)($existing['sale_tx_id'] ?? ''));
        if ($saleTxId !== '') {
            $saleTx = findRecordById('transactions', $saleTxId);
            if ($saleTx !== null && ($saleTx['type'] ?? '') === 'sale') {
                updateRecord('transactions', $saleTxId, [
                    'buyer_warranty_until' => $personalWarrantyUntil,
                ]);
            }
        }

        if ($priceChanged) {
            insertRecord('price_history', [
                'id'                      => generateId('PRC'),
                'phone_id'                => $phoneId,
                'brand'                   => $brand,
                'model'                   => $model,
                'asking_price_cents'      => $askingPriceCents,
                'min_selling_price_cents' => $minSellingPriceCents,
                'cost_basis_cents'        => calculateTotalCostBasis($purchasePriceCents, $additionalExpensesCents),
                'reason'                  => trim((string)($_POST['price_change_reason'] ?? 'Price adjustment')),
                'recorded_at'             => date('c'),
            ]);
        }
        setFlash('success', 'Device details updated successfully.');
    } else {
        setFlash('danger', 'Unable to update device details.');
    }

    redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
}

if ($action === 'upload_images') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $existing = findRecordById('inventory', $phoneId);

    if ($existing === null) {
        setFlash('danger', 'Phone unit not found.');
        redirect('../index.php?page=inventory');
    }

    if (empty($_FILES['images'])) {
        setFlash('warning', 'Please select at least one image file to upload.');
        redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
    }

    $uploadResult = uploadPhoneImages($phoneId, $_FILES['images']);
    $newPaths = $uploadResult['paths'];

    foreach ($uploadResult['errors'] as $err) {
        setFlash('warning', $err);
    }

    if (!empty($newPaths)) {
        $currentImages = is_array($existing['images'] ?? null) ? $existing['images'] : [];
        $mergedImages = array_values(array_unique(array_merge($currentImages, $newPaths)));
        $primaryImage = (string)($existing['primary_image'] ?? '');
        if ($primaryImage === '' || !in_array($primaryImage, $mergedImages, true)) {
            $primaryImage = $mergedImages[0];
        }

        updateRecord('inventory', $phoneId, [
            'images'        => $mergedImages,
            'primary_image' => $primaryImage,
        ]);

        setFlash('success', count($newPaths) . ' image(s) uploaded.');
    }

    redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
}

if ($action === 'set_primary_image') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $imagePath = trim((string)($_POST['image_path'] ?? ''));
    $existing = findRecordById('inventory', $phoneId);

    if ($existing !== null) {
        $currentImages = is_array($existing['images'] ?? null) ? $existing['images'] : [];
        if (in_array($imagePath, $currentImages, true)) {
            updateRecord('inventory', $phoneId, ['primary_image' => $imagePath]);
            setFlash('success', 'Primary display photo updated.');
        }
    }

    redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
}

if ($action === 'delete_image') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $imagePath = trim((string)($_POST['image_path'] ?? ''));
    $existing = findRecordById('inventory', $phoneId);

    if ($existing !== null) {
        $currentImages = is_array($existing['images'] ?? null) ? $existing['images'] : [];
        $remaining = array_values(array_filter($currentImages, static fn(string $img): bool => $img !== $imagePath));

        deletePhoneImageFile($imagePath);

        $primaryImage = (string)($existing['primary_image'] ?? '');
        if ($primaryImage === $imagePath) {
            $primaryImage = $remaining[0] ?? '';
        }

        updateRecord('inventory', $phoneId, [
            'images'        => $remaining,
            'primary_image' => $primaryImage,
        ]);

        setFlash('success', 'Image deleted.');
    }

    redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
}

if ($action === 'delete_phone') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $existing = findRecordById('inventory', $phoneId);

    if ($existing === null) {
        setFlash('danger', 'Unit not found.');
        redirect('../index.php?page=inventory');
    }

    if (($existing['status'] ?? '') === 'sold') {
        setFlash('danger', 'Sold units cannot be deleted to preserve financial audit history.');
        redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
    }

    if (deleteRecord('inventory', $phoneId)) {
        deletePhoneUploadDirectory($phoneId);
        setFlash('success', 'Phone unit ' . $phoneId . ' permanently deleted.');
        redirect('../index.php?page=inventory');
    }

    setFlash('danger', 'Unable to delete phone record.');
    redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
}

redirect('../index.php?page=inventory');