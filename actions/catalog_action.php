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
    setFlash('danger', 'Security token mismatch. Please try again.');
    redirect('../index.php?page=settings');
}

$action = (string)($_POST['action'] ?? '');
$returnTo = ($_POST['return_to'] ?? 'settings') === 'inventory' ? 'inventory' : 'settings';

if ($action === 'add_brand') {
    $name = trim((string)($_POST['brand_name'] ?? ''));
    if ($name === '') {
        setFlash('danger', 'Brand name is required.');
        redirect('../index.php?page=' . $returnTo);
    }

    $brands = readData('brands');
    foreach ($brands as $brand) {
        if (strcasecmp((string)($brand['name'] ?? ''), $name) === 0) {
            setFlash('warning', 'Brand "' . $name . '" already exists.');
            redirect('../index.php?page=' . $returnTo);
        }
    }

    insertRecord('brands', [
        'id'         => generateId('BRD'),
        'name'       => $name,
        'created_at' => date('c'),
    ]);

    setFlash('success', 'Brand "' . $name . '" added to catalog.');
    redirect('../index.php?page=' . $returnTo);
}

if ($action === 'delete_brand') {
    $id = trim((string)($_POST['brand_id'] ?? ''));
    if ($id !== '' && deleteRecord('brands', $id)) {
        setFlash('success', 'Brand removed from catalog.');
    } else {
        setFlash('danger', 'Unable to remove selected brand.');
    }
    redirect('../index.php?page=' . $returnTo);
}

if ($action === 'add_model') {
    $brand = trim((string)($_POST['brand'] ?? ''));
    $modelName = trim((string)($_POST['model_name'] ?? ''));
    $defaultRam = trim((string)($_POST['default_ram'] ?? ''));
    $defaultStorage = trim((string)($_POST['default_storage'] ?? ''));

    if ($brand === '' || $modelName === '') {
        setFlash('danger', 'Both brand and model name are required.');
        redirect('../index.php?page=' . $returnTo);
    }

    $models = readData('phone_models');
    foreach ($models as $m) {
        if (strcasecmp((string)($m['brand'] ?? ''), $brand) === 0 && strcasecmp((string)($m['name'] ?? ''), $modelName) === 0) {
            setFlash('warning', $brand . ' ' . $modelName . ' is already in the model catalog.');
            redirect('../index.php?page=' . $returnTo);
        }
    }

    insertRecord('phone_models', [
        'id'              => generateId('MOD'),
        'brand'           => $brand,
        'name'            => $modelName,
        'default_ram'     => $defaultRam,
        'default_storage' => $defaultStorage,
        'created_at'      => date('c'),
    ]);

    setFlash('success', 'Model "' . $brand . ' ' . $modelName . '" added to catalog.');
    redirect('../index.php?page=' . $returnTo);
}

if ($action === 'delete_model') {
    $id = trim((string)($_POST['model_id'] ?? ''));
    if ($id !== '' && deleteRecord('phone_models', $id)) {
        setFlash('success', 'Phone model removed from catalog.');
    } else {
        setFlash('danger', 'Unable to remove selected phone model.');
    }
    redirect('../index.php?page=' . $returnTo);
}

redirect('../index.php?page=' . $returnTo);