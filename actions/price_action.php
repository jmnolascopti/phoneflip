<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/storage.php';
require_once BASE_PATH . '/includes/finance.php';

initializeStorage();

require_once BASE_PATH . '/includes/auth.php';
requireAuth('../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php?page=price-tracker');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Security verification failed. Please refresh and try again.');
    redirect('../index.php?page=price-tracker');
}

$action = (string)($_POST['action'] ?? '');

if ($action === 'log_price_update') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $phone = $phoneId !== '' ? findRecordById('inventory', $phoneId) : null;

    if ($phone === null) {
        setFlash('danger', 'Selected phone unit was not found.');
        redirect('../index.php?page=price-tracker');
    }

    $newAskingCents = max(0, toCents($_POST['asking_price'] ?? 0));
    $newMinCents = max(0, toCents($_POST['min_selling_price'] ?? 0));
    $reason = trim((string)($_POST['reason'] ?? 'Market repricing'));

    if ($newAskingCents <= 0) {
        setFlash('danger', 'Asking price must be greater than zero.');
        redirect('../index.php?page=price-tracker');
    }

    $costBasisCents = calculateTotalCostBasis(
        (int)($phone['purchase_price_cents'] ?? 0),
        (int)($phone['additional_expenses_cents'] ?? 0)
    );

    updateRecord('inventory', $phoneId, [
        'asking_price_cents'      => $newAskingCents,
        'min_selling_price_cents' => $newMinCents,
    ]);

    insertRecord('price_history', [
        'id'                      => generateId('PRC'),
        'phone_id'                => $phoneId,
        'brand'                   => $phone['brand'] ?? '',
        'model'                   => $phone['model'] ?? '',
        'asking_price_cents'      => $newAskingCents,
        'min_selling_price_cents' => $newMinCents,
        'cost_basis_cents'        => $costBasisCents,
        'reason'                  => $reason !== '' ? $reason : 'Price adjustment',
        'recorded_at'             => date('c'),
    ]);

    setFlash('success', 'Updated pricing for ' . ($phone['brand'] ?? '') . ' ' . ($phone['model'] ?? '') . '.');
    redirect('../index.php?page=price-tracker');
}

redirect('../index.php?page=price-tracker');