<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/storage.php';
require_once BASE_PATH . '/includes/auth.php';

requireAuth('../index.php');
initializeStorage();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid security token.');
    redirect('../index.php?page=warranty');
}

$action     = (string)($_POST['action'] ?? '');
$saleId     = (string)($_POST['sale_id'] ?? '');
$returnType = (string)($_POST['return_type'] ?? 'refund'); // 'refund' or 'swap'
$reason     = trim((string)($_POST['reason'] ?? ''));

$sale = findRecordById('sales', $saleId);
if (!$sale || ($sale['status'] ?? '') !== 'Completed') {
    setFlash('danger', 'Completed sale record not found.');
    redirect('../index.php?page=warranty');
}

$returnedUnitId = (string)($sale['unit_id'] ?? '');
$returnedUnit   = findRecordById('inventory', $returnedUnitId);
$origSoldPrice  = (float)($sale['sale_price'] ?? 0);

if ($action === 'process_return' && $returnType === 'refund') {
    $refundMode     = (string)($_POST['refund_mode'] ?? 'full'); // 'full' or 'partial'
    $deductionFee   = $refundMode === 'partial' ? max(0, (float)($_POST['deduction_fee'] ?? 0)) : 0.0;
    $deductionFee   = min($deductionFee, $origSoldPrice);
    $refundedAmount = $origSoldPrice - $deductionFee;

    // 1. Revert / Adjust Sale Financials
    updateRecord('sales', $saleId, [
        'status'          => $deductionFee > 0 ? 'Returned (Partial Refund)' : 'Returned (Full Refund)',
        'original_price'  => $origSoldPrice,
        'refunded_amount' => $refundedAmount,
        'retained_fee'    => $deductionFee,
        'sale_price'      => $deductionFee, // Reverts revenue to 0 on full refund, or retains fee
        'profit'          => $deductionFee, // Reverts profit to 0 on full refund, or retains fee
        'returned_at'     => date('c'),
        'return_reason'   => $reason,
    ]);

    // 2. Make Returned Phone Available Again ("In Stock")
    if ($returnedUnit) {
        updateRecord('inventory', $returnedUnitId, [
            'status'         => 'In Stock',
            'sale_id'        => null,
            'sold_price'     => null,
            'sold_at'        => null,
            'warranty_until' => null,
            'notes'          => trim(($returnedUnit['notes'] ?? '') . ' | Returned (' . formatDateDisplay(date('Y-m-d')) . '): ' . $reason),
        ]);
    }

    appendRecord('warranty_claims', [
        'id'              => generateId('WRN'),
        'sale_id'         => $saleId,
        'unit_id'         => $returnedUnitId,
        'unit_label'      => $sale['unit_label'] ?? '',
        'buyer_name'      => $sale['buyer_name'] ?? '',
        'type'            => $deductionFee > 0 ? 'Partial Refund' : 'Full Refund',
        'refunded_amount' => $refundedAmount,
        'retained_fee'    => $deductionFee,
        'reason'          => $reason,
        'created_at'      => date('c'),
    ]);

    setFlash('success', 'Return processed (Refunded: ₱' . number_format($refundedAmount, 2) . '). Unit is back In Stock.');
    redirect('../index.php?page=warranty');
}

if ($action === 'process_return' && $returnType === 'swap') {
    $replacementUnitId = (string)($_POST['replacement_unit_id'] ?? '');
    $replacementPrice  = (float)($_POST['replacement_price'] ?? 0);
    $paymentMethod     = trim((string)($_POST['payment_method'] ?? 'Cash'));
    $warrantyDays      = (int)($_POST['buyer_warranty_days'] ?? 7);

    $replacementUnit = findRecordById('inventory', $replacementUnitId);
    if (!$replacementUnit || ($replacementUnit['status'] ?? '') !== 'In Stock') {
        setFlash('danger', 'Selected replacement unit is not In Stock.');
        redirect('../index.php?page=warranty');
    }

    $cashDiff      = $replacementPrice - $origSoldPrice; // >0 customer tops up, <0 refund diff to customer
    $warrantyUntil = $warrantyDays > 0 ? date('Y-m-d', strtotime("+{$warrantyDays} days")) : '';

    // 1. Mark original sale as Swapped (zero out original revenue so replacement carries the final sale)
    updateRecord('sales', $saleId, [
        'status'         => 'Swapped',
        'original_price' => $origSoldPrice,
        'sale_price'     => 0,
        'profit'         => 0,
        'returned_at'    => date('c'),
        'return_reason'  => 'Swapped for ' . ($replacementUnit['brand'] ?? '') . ' ' . ($replacementUnit['model'] ?? '') . ($reason ? ' — ' . $reason : ''),
    ]);

    // 2. Return original phone back to In Stock
    if ($returnedUnit) {
        updateRecord('inventory', $returnedUnitId, [
            'status'         => 'In Stock',
            'sale_id'        => null,
            'sold_price'     => null,
            'sold_at'        => null,
            'warranty_until' => null,
        ]);
    }

    // 3. Record new sale for the replacement unit
    $newSaleId = generateId('SAL');
    $newProfit = $replacementPrice - (float)($replacementUnit['buy_price'] ?? 0);

    appendRecord('sales', [
        'id'                  => $newSaleId,
        'unit_id'             => $replacementUnitId,
        'unit_label'          => trim(($replacementUnit['brand'] ?? '') . ' ' . ($replacementUnit['model'] ?? '')),
        'imei'                => $replacementUnit['imei'] ?? '',
        'buyer_name'          => $sale['buyer_name'] ?? '',
        'buyer_contact'       => $sale['buyer_contact'] ?? '',
        'buy_price'           => (float)($replacementUnit['buy_price'] ?? 0),
        'sale_price'          => $replacementPrice,
        'profit'              => $newProfit,
        'payment_method'      => $paymentMethod,
        'buyer_warranty_days' => $warrantyDays,
        'warranty_until'      => $warrantyUntil,
        'status'              => 'Completed',
        'sold_at'             => date('c'),
        'notes'               => 'Swap replacement (Diff: ₱' . number_format($cashDiff, 2) . ')',
    ]);

    updateRecord('inventory', $replacementUnitId, [
        'status'         => 'Sold',
        'sale_id'        => $newSaleId,
        'sold_price'     => $replacementPrice,
        'sold_at'        => date('c'),
        'warranty_until' => $warrantyUntil,
    ]);

    appendRecord('warranty_claims', [
        'id'               => generateId('WRN'),
        'sale_id'          => $saleId,
        'unit_id'          => $returnedUnitId,
        'unit_label'       => $sale['unit_label'] ?? '',
        'replacement_unit' => ($replacementUnit['brand'] ?? '') . ' ' . ($replacementUnit['model'] ?? ''),
        'buyer_name'       => $sale['buyer_name'] ?? '',
        'type'             => 'Unit Swap',
        'cash_difference'  => $cashDiff,
        'reason'           => $reason,
        'created_at'       => date('c'),
    ]);

    setFlash('success', 'Swap completed! Returned unit is back In Stock and replacement unit marked Sold.');
    redirect('../index.php?page=warranty');
}

redirect('../index.php?page=warranty');