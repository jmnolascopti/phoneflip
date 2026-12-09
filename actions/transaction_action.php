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
    redirect('../index.php?page=transactions');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Security verification failed. Please refresh and try again.');
    redirect('../index.php?page=transactions');
}

$action = (string)($_POST['action'] ?? '');

// Local helper to always enforce "GB" suffix even if functions.php wasn't updated yet
$formatGb = static function (mixed $val): string {
    $digits = preg_replace('/[^0-9]/', '', trim((string)$val)) ?? '';
    return $digits !== '' ? $digits . 'GB' : trim((string)$val);
};

// =========================================================================
// 1. LOG NEW PHONE PURCHASE (Straight Payment, Warranty, Optional Expense)
// =========================================================================
if ($action === 'create_purchase') {
    $date = trim((string)($_POST['date'] ?? date('Y-m-d')));
    if ($date === '') {
        $date = date('Y-m-d');
    }

    $sellerName    = trim((string)($_POST['seller_name'] ?? ''));
    $sellerContact = trim((string)($_POST['seller_contact'] ?? ''));

    $brand         = trim((string)($_POST['brand'] ?? ''));
    $model         = trim((string)($_POST['model'] ?? ''));
    $ram           = $formatGb($_POST['ram'] ?? '');
    $storage       = $formatGb($_POST['storage'] ?? ($_POST['rom'] ?? ''));
    $color         = trim((string)($_POST['color'] ?? ''));
    $imei          = trim((string)($_POST['imei'] ?? ''));
    $serialNumber  = trim((string)($_POST['serial_number'] ?? ''));
    $batteryHealth = max(0, min(100, (int)($_POST['battery_health'] ?? 100)));
    $batteryCycles = max(0, (int)($_POST['battery_cycles'] ?? 0));
    $condition     = trim((string)($_POST['condition'] ?? 'Excellent'));
    $defects       = trim((string)($_POST['defects'] ?? ''));
    $networkStatus = trim((string)($_POST['network_status'] ?? 'Factory Unlocked'));
    $accessories   = trim((string)($_POST['accessories'] ?? ''));
    $initialStatus = trim((string)($_POST['status'] ?? 'available'));
    if (!in_array($initialStatus, ['available', 'reserved', 'repair'], true)) {
        $initialStatus = 'available';
    }

    $purchasePriceCents   = max(0, toCents($_POST['purchase_price'] ?? ($_POST['buy_price'] ?? 0)));
    $askingPriceCents     = max(0, toCents($_POST['asking_price'] ?? ($_POST['target_price'] ?? 0)));
    $minSellingPriceCents = max(0, toCents($_POST['min_selling_price'] ?? 0));

    // Warranty coverage (e.g., Apple Limited Warranty / AppleCare+)
    $warrantyType  = trim((string)($_POST['device_warranty_type'] ?? ($_POST['purchase_warranty_type'] ?? 'None')));
    $warrantyUntil = trim((string)($_POST['device_warranty_until'] ?? ($_POST['purchase_warranty_until'] ?? '')));

    // Optional collapsible intake expense
    $hasIntakeExpense   = ($_POST['has_intake_expense'] ?? '') === '1';
    $expenseTitle       = trim((string)($_POST['expense_title'] ?? ($_POST['intake_expense_desc'] ?? '')));
    $expenseCategory    = trim((string)($_POST['expense_category'] ?? ($_POST['intake_expense_category'] ?? 'Accessories & Parts')));
    $rawExpenseAmt      = $_POST['expense_amount'] ?? ($_POST['intake_expense_amount'] ?? 0);
    $expenseAmountCents = $hasIntakeExpense ? max(0, toCents($rawExpenseAmt)) : 0;
    $capitalizeExpense  = ($_POST['capitalize_expense'] ?? '0') === '1';

    // Straight full payment by buyer (no "Cash Paid Now" partial field)
    $amountPaidCents  = $purchasePriceCents;
    $paymentMethod    = trim((string)($_POST['payment_method'] ?? ($_POST['purchase_payment_method'] ?? 'Cash')));
    $paymentReference = trim((string)($_POST['payment_reference'] ?? ''));
    $notes            = trim((string)($_POST['notes'] ?? ''));

    if ($brand === '' || $model === '') {
        setFlash('danger', 'Brand and Model are required to record a purchase.');
        redirect('../index.php?page=purchases&focus=' . ($brand === '' ? 'phoneBrandSelect' : 'phoneModelInput'));
    }

    $ramCapacity = (int)extractCapacityNumber($ram);
    $storageCapacity = (int)extractCapacityNumber($storage);
    if ($ramCapacity < 1 || $ramCapacity > 128) {
        setFlash('danger', 'Enter a valid RAM capacity between 1 and 128 GB.');
        redirect('../index.php?page=purchases&focus=phoneRamInput');
    }
    if ($storageCapacity < 8 || $storageCapacity > 4096) {
        setFlash('danger', 'Enter a valid storage capacity between 8 and 4096 GB.');
        redirect('../index.php?page=purchases&focus=phoneStorageInput');
    }
    if ($purchasePriceCents <= 0) {
        setFlash('danger', 'Purchase price must be greater than zero.');
        redirect('../index.php?page=purchases&focus=purchasePriceInput');
    }
    if ($askingPriceCents <= 0) {
        setFlash('danger', 'Target asking price must be greater than zero.');
        redirect('../index.php?page=purchases&focus=askingPriceInput');
    }
    if ($minSellingPriceCents > $askingPriceCents) {
        setFlash('danger', 'Minimum floor price cannot be greater than the target asking price.');
        redirect('../index.php?page=purchases&focus=minSellingPriceInput');
    }

    if ($imei !== '') {
        foreach (readData('inventory') as $existing) {
            if (($existing['imei'] ?? '') === $imei && ($existing['status'] ?? '') !== 'sold') {
                setFlash('danger', 'An active unit with IMEI ' . $imei . ' already exists in inventory.');
                redirect('../index.php?page=purchases');
            }
        }
    }

    $phoneId      = generateId('PHN');
    $txId         = generateId('TXN');
    $images       = [];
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

    $capitalizedCents    = ($expenseAmountCents > 0 && $capitalizeExpense) ? $expenseAmountCents : 0;
    $totalCostBasisCents = calculateTotalCostBasis($purchasePriceCents, $capitalizedCents);

    $phoneRecord = [
        'id'                        => $phoneId,
        'item_category'             => 'phone',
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
        'purchase_date'             => $date,
        'purchase_price_cents'      => $purchasePriceCents,
        'additional_expenses_cents' => $capitalizedCents,
        'asking_price_cents'        => $askingPriceCents,
        'min_selling_price_cents'   => $minSellingPriceCents,
        'status'                    => $initialStatus,
        'purchase_tx_id'            => $txId,
        'notes'                     => $notes,
        'created_at'                => date('c'),
        'updated_at'                => date('c'),
    ];

    insertRecord('inventory', $phoneRecord);

    insertRecord('price_history', [
        'id'                      => generateId('PRC'),
        'phone_id'                => $phoneId,
        'brand'                   => $brand,
        'model'                   => $model,
        'asking_price_cents'      => $askingPriceCents,
        'min_selling_price_cents' => $minSellingPriceCents,
        'cost_basis_cents'        => $totalCostBasisCents,
        'reason'                  => 'Purchased via ' . $txId,
        'recorded_at'             => date('c'),
    ]);

    if ($expenseAmountCents > 0) {
        insertRecord('expenses', [
            'id'             => generateId('EXP'),
            'phone_id'       => $phoneId,
            'transaction_id' => $txId,
            'date'           => $date,
            'title'          => $expenseTitle !== '' ? $expenseTitle : 'Purchase Intake Expense',
            'category'       => $expenseCategory,
            'amount_cents'   => $expenseAmountCents,
            'capitalized'    => $capitalizeExpense,
            'receipt_path'   => '',
            'notes'          => 'Logged during purchase ' . $txId,
            'created_at'     => date('c'),
        ]);
    }

    insertRecord('transactions', [
        'id'                     => $txId,
        'type'                   => 'purchase',
        'date'                   => $date,
        'counterparty_name'      => $sellerName !== '' ? $sellerName : 'Walk-in Seller',
        'counterparty_contact'   => $sellerContact,
        'total_amount_cents'     => $purchasePriceCents,
        'sale_value_cents'       => 0,
        'cost_basis_cents'       => $totalCostBasisCents,
        'selling_expenses_cents' => 0,
        'net_profit_cents'       => 0,
        'paid_amount_cents'      => $amountPaidCents,
        'balance_due_cents'      => 0,
        'payment_status'         => 'paid',
        'payment_method'         => $paymentMethod,
        'notes'                  => $notes,
        'created_at'             => date('c'),
    ]);

    insertRecord('deal_items', [
        'id'                 => generateId('ITM'),
        'transaction_id'     => $txId,
        'phone_id'           => $phoneId,
        'device_label'       => $brand . ' ' . $model,
        'direction'          => 'in',
        'agreed_value_cents' => $purchasePriceCents,
        'cost_basis_cents'   => $totalCostBasisCents,
        'created_at'         => date('c'),
    ]);

    if ($amountPaidCents > 0) {
        insertRecord('payments', [
            'id'             => generateId('PAY'),
            'transaction_id' => $txId,
            'date'           => $date,
            'direction'      => 'out',
            'amount_cents'   => $amountPaidCents,
            'method'         => $paymentMethod,
            'reference'      => $paymentReference,
            'notes'          => 'Purchase payment for ' . $brand . ' ' . $model,
            'created_at'     => date('c'),
        ]);
    }

    setFlash('success', 'Purchase recorded (' . $txId . ') and ' . $brand . ' ' . $model . ' added to inventory.');
    redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
}

// =========================================================================
// 2. SELL PHONE OR RESERVE WITH DOWNPAYMENT
// =========================================================================
if ($action === 'create_sale') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $phone   = $phoneId !== '' ? findRecordById('inventory', $phoneId) : null;

    if ($phone === null) {
        setFlash('danger', 'Selected unit does not exist.');
        redirect('../index.php?page=sales');
    }

    $currentStatus = (string)($phone['status'] ?? 'available');
    if ($currentStatus !== 'available') {
        setFlash('danger', 'Only available units can be sold. Refresh the sales page and choose another item.');
        redirect('../index.php?page=sales');
    }

    $date = trim((string)($_POST['date'] ?? date('Y-m-d')));
    if ($date === '') {
        $date = date('Y-m-d');
    }

    $dealType             = trim((string)($_POST['deal_type'] ?? 'direct_sale')); // 'direct_sale' or 'reserved'
    $buyerName            = trim((string)($_POST['buyer_name'] ?? ''));
    $buyerContact         = trim((string)($_POST['buyer_contact'] ?? ''));
    $salePriceCents       = max(0, toCents($_POST['sale_price'] ?? 0));
    $downpaymentCents     = max(0, toCents($_POST['downpayment_amount'] ?? 0));
    $pickupDate           = trim((string)($_POST['pickup_date'] ?? ''));
    $reservationDeadline  = trim((string)($_POST['reservation_deadline'] ?? ''));
    $sellingExpensesCents = max(0, toCents($_POST['selling_expenses'] ?? 0));
    $paymentMethod        = trim((string)($_POST['payment_method'] ?? 'Cash'));
    $paymentReference     = trim((string)($_POST['payment_reference'] ?? ''));
    $buyerWarrantyDays    = max(0, (int)($_POST['buyer_warranty_days'] ?? 7));
    $notes                = trim((string)($_POST['notes'] ?? ''));

    if ($salePriceCents <= 0) {
        setFlash('danger', 'Selling / agreed price must be greater than zero.');
        redirect('../index.php?page=sales&phone_id=' . urlencode($phoneId));
    }

    $deviceLabel = displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '');

    // --- BRANCH A: RESERVE UNIT WITH DOWNPAYMENT ---
    if ($dealType === 'reserved') {
        if ($downpaymentCents <= 0 || $downpaymentCents >= $salePriceCents) {
            setFlash('danger', 'Downpayment must be greater than ₱0 and less than the agreed selling price.');
            redirect('../index.php?page=sales&phone_id=' . urlencode($phoneId));
        }
        $deadlineTs = $reservationDeadline !== '' ? strtotime($reservationDeadline) : false;
        if ($deadlineTs === false || date('Y-m-d', $deadlineTs) < date('Y-m-d')) {
            setFlash('danger', 'Choose a reservation deadline that is today or later.');
            redirect('../index.php?page=sales&phone_id=' . urlencode($phoneId));
        }
        $reservationDeadline = date('Y-m-d', $deadlineTs);

        $balanceDueCents = $salePriceCents - $downpaymentCents;
        $txId = generateId('TXN');

        updateRecord('inventory', $phoneId, [
            'status'      => 'reserved',
            'reservation' => [
                'tx_id'             => $txId,
                'buyer_name'        => $buyerName !== '' ? $buyerName : 'Reserved Buyer',
                'buyer_contact'     => $buyerContact,
                'agreed_price_cents'=> $salePriceCents,
                'downpayment_cents' => $downpaymentCents,
                'balance_due_cents' => $balanceDueCents,
                'payment_method'    => $paymentMethod,
                'pickup_date'       => $pickupDate,
                'deadline'          => $reservationDeadline,
                'reserved_at'       => date('c'),
                'notes'             => $notes,
            ],
            'updated_at' => date('c'),
        ]);

        insertRecord('transactions', [
            'id'                     => $txId,
            'type'                   => 'reservation',
            'status'                 => 'active',
            'phone_id'               => $phoneId,
            'device_label'           => $deviceLabel,
            'reservation_deadline'  => $reservationDeadline,
            'date'                   => $date,
            'counterparty_name'      => $buyerName !== '' ? $buyerName : 'Reserved Buyer',
            'counterparty_contact'   => $buyerContact,
            'total_amount_cents'     => $salePriceCents,
            'sale_value_cents'       => 0, // Recognized as revenue once pickup/full payment completes
            'cost_basis_cents'       => 0,
            'selling_expenses_cents' => 0,
            'net_profit_cents'       => 0,
            'paid_amount_cents'      => $downpaymentCents,
            'balance_due_cents'      => $balanceDueCents,
            'payment_status'         => 'partial',
            'payment_method'         => $paymentMethod,
            'notes'                  => 'Reservation downpayment for ' . $deviceLabel . ($pickupDate !== '' ? ' (Pickup: ' . $pickupDate . ')' : ''),
            'created_at'             => date('c'),
        ]);

        insertRecord('payments', [
            'id'             => generateId('PAY'),
            'transaction_id' => $txId,
            'date'           => $date,
            'direction'      => 'in',
            'amount_cents'   => $downpaymentCents,
            'method'         => $paymentMethod,
            'reference'      => $paymentReference,
            'notes'          => 'Reservation downpayment for ' . $deviceLabel,
            'created_at'     => date('c'),
        ]);

        setFlash('success', $deviceLabel . ' reserved! Downpayment: ' . formatMoney($downpaymentCents) . ' | Balance due: ' . formatMoney($balanceDueCents) . '.');
        redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
    }

    // --- BRANCH B: DIRECT SALE (Paid in Full — No "Cash Received Now" needed) ---
    $prevReservation = is_array($phone['reservation'] ?? null) ? $phone['reservation'] : null;
    $prevReservationTx = $prevReservation !== null
        ? findRecordById('transactions', (string)($prevReservation['tx_id'] ?? ''))
        : null;
    $prevPaidCents = max(
        (int)($prevReservation['downpayment_cents'] ?? 0),
        (int)($prevReservationTx['paid_amount_cents'] ?? 0)
    );
    $finalCashInCents = max(0, $salePriceCents - $prevPaidCents);
    $reservationOverpaymentCents = max(0, $prevPaidCents - $salePriceCents);
    $buyerWarrantyUntil = $buyerWarrantyDays > 0 ? date('F j, Y', strtotime("+{$buyerWarrantyDays} days")) : '';

    $costBasisCents = calculateTotalCostBasis(
        (int)($phone['purchase_price_cents'] ?? 0),
        (int)($phone['additional_expenses_cents'] ?? 0)
    );
    $netProfitCents = calculateNetProfit($salePriceCents, $costBasisCents, $sellingExpensesCents);

    $txId = generateId('TXN');

    if ($prevReservationTx !== null) {
        updateRecord('transactions', (string)$prevReservationTx['id'], [
            'status'           => 'fulfilled',
            'balance_due_cents'=> 0,
            'payment_status'   => 'paid',
        ]);
    }

    updateRecord('inventory', $phoneId, [
        'status'               => 'sold',
        'sold_date'            => $date,
        'sold_price_cents'     => $salePriceCents,
        'sale_tx_id'           => $txId,
        'buyer_warranty_days'  => $buyerWarrantyDays,
        'buyer_warranty_until' => $buyerWarrantyUntil,
        'reservation'          => null,
        'updated_at'           => date('c'),
    ]);

    if ($sellingExpensesCents > 0) {
        insertRecord('expenses', [
            'id'             => generateId('EXP'),
            'phone_id'       => $phoneId,
            'transaction_id' => $txId,
            'date'           => $date,
            'title'          => 'Selling / Delivery Fee (' . $deviceLabel . ')',
            'category'       => 'Shipping & Fees',
            'amount_cents'   => $sellingExpensesCents,
            'capitalized'    => false,
            'receipt_path'   => '',
            'notes'          => 'Selling expense on ' . $txId,
            'created_at'     => date('c'),
        ]);
    }

    insertRecord('transactions', [
        'id'                     => $txId,
        'type'                   => 'sale',
        'status'                 => 'completed',
        'date'                   => $date,
        'counterparty_name'      => $buyerName !== '' ? $buyerName : ($prevReservation['buyer_name'] ?? 'Walk-in Buyer'),
        'counterparty_contact'   => $buyerContact !== '' ? $buyerContact : ($prevReservation['buyer_contact'] ?? ''),
        'total_amount_cents'     => $salePriceCents,
        'sale_value_cents'       => $salePriceCents,
        'cost_basis_cents'       => $costBasisCents,
        'selling_expenses_cents' => $sellingExpensesCents,
        'net_profit_cents'       => $netProfitCents,
        'paid_amount_cents'      => $salePriceCents,
        'balance_due_cents'      => 0,
        'payment_status'         => 'paid',
        'payment_method'         => $paymentMethod,
        'buyer_warranty_days'    => $buyerWarrantyDays,
        'buyer_warranty_until'   => $buyerWarrantyUntil,
        'notes'                  => $notes,
        'created_at'             => date('c'),
    ]);

    insertRecord('deal_items', [
        'id'                 => generateId('ITM'),
        'transaction_id'     => $txId,
        'phone_id'           => $phoneId,
        'device_label'       => $deviceLabel,
        'direction'          => 'out',
        'agreed_value_cents' => $salePriceCents,
        'cost_basis_cents'   => $costBasisCents,
        'created_at'         => date('c'),
    ]);

    if ($finalCashInCents > 0) {
        insertRecord('payments', [
            'id'             => generateId('PAY'),
            'transaction_id' => $txId,
            'date'           => $date,
            'direction'      => 'in',
            'amount_cents'   => $finalCashInCents,
            'method'         => $paymentMethod,
            'reference'      => $paymentReference,
            'notes'          => $prevPaidCents > 0
                ? 'Remaining balance collected for ' . $deviceLabel
                : 'Full sale payment for ' . $deviceLabel,
            'created_at'     => date('c'),
        ]);
    }

    if ($reservationOverpaymentCents > 0) {
        insertRecord('payments', [
            'id'             => generateId('PAY'),
            'transaction_id' => $txId,
            'date'           => $date,
            'direction'      => 'out',
            'amount_cents'   => $reservationOverpaymentCents,
            'method'         => $paymentMethod,
            'reference'      => $paymentReference,
            'notes'          => 'Reservation overpayment refund for ' . $deviceLabel,
            'created_at'     => date('c'),
        ]);
    }

    setFlash('success', 'Sale recorded (' . $txId . ')! Net profit: ' . formatMoney($netProfitCents) . '.');
    redirect('../index.php?page=transactions');
}

// =========================================================================
// 3. CANCEL RESERVATION (Refund or Forfeit Downpayment -> Unit Available)
// =========================================================================
if ($action === 'cancel_reservation') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $phone   = $phoneId !== '' ? findRecordById('inventory', $phoneId) : null;
    $forfeit = ($_POST['downpayment_action'] ?? 'refund') === 'forfeit';

    $reservation = is_array($phone['reservation'] ?? null) ? $phone['reservation'] : null;
    if ($phone === null || ($phone['status'] ?? '') !== 'reserved' || $reservation === null) {
        setFlash('danger', 'The selected unit does not have an active reservation.');
        redirect('../index.php?page=inventory&status=reserved');
    }

    $reservationTx = findRecordById('transactions', (string)($reservation['tx_id'] ?? ''));
    if ($reservationTx === null || ($reservationTx['status'] ?? 'active') !== 'active') {
        setFlash('danger', 'The reservation record is no longer active.');
        redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
    }

    $amountPaidCents = max(
        (int)($reservation['downpayment_cents'] ?? 0),
        (int)($reservationTx['paid_amount_cents'] ?? 0)
    );
    $deviceLabel = trim(($phone['brand'] ?? '') . ' ' . ($phone['model'] ?? ''));
    $date = date('Y-m-d');
    $reason = trim((string)($_POST['cancellation_reason'] ?? 'Reservation cancelled'));
    $paymentMethod = trim((string)($_POST['payment_method'] ?? ($reservation['payment_method'] ?? 'Cash')));
    $reservationStatus = $forfeit ? 'cancelled_forfeited' : 'cancelled_refunded';

    if ($amountPaidCents > 0 && $forfeit) {
        insertRecord('transactions', [
            'id'                     => generateId('TXN'),
            'type'                   => 'forfeited_deposit',
            'status'                 => 'completed',
            'date'                   => $date,
            'counterparty_name'      => $reservation['buyer_name'] ?? 'Reserved Buyer',
            'counterparty_contact'   => $reservation['buyer_contact'] ?? '',
            'total_amount_cents'     => $amountPaidCents,
            'sale_value_cents'       => $amountPaidCents,
            'cost_basis_cents'       => 0,
            'selling_expenses_cents' => 0,
            'net_profit_cents'       => $amountPaidCents,
            'paid_amount_cents'      => $amountPaidCents,
            'balance_due_cents'      => 0,
            'payment_status'         => 'paid',
            'payment_method'         => $paymentMethod,
            'notes'                  => 'Forfeited reservation deposit on ' . $deviceLabel . ': ' . $reason,
            'created_at'             => date('c'),
        ]);
    } elseif ($amountPaidCents > 0) {
        insertRecord('payments', [
            'id'             => generateId('PAY'),
            'transaction_id' => $reservationTx['id'],
            'date'           => $date,
            'direction'      => 'out',
            'amount_cents'   => $amountPaidCents,
            'method'         => $paymentMethod,
            'reference'      => '',
            'notes'          => 'Refunded reservation deposit for ' . $deviceLabel . ': ' . $reason,
            'created_at'     => date('c'),
        ]);
    }

    updateRecord('transactions', (string)$reservationTx['id'], [
        'status'                => $reservationStatus,
        'balance_due_cents'     => 0,
        'payment_status'        => $forfeit ? 'forfeited' : 'refunded',
        'refunded_amount_cents' => $forfeit ? 0 : $amountPaidCents,
        'cancellation_reason'   => $reason,
    ]);
    updateRecord('inventory', $phoneId, [
        'status'      => 'available',
        'reservation' => null,
        'updated_at'  => date('c'),
    ]);

    setFlash('success', $forfeit
        ? 'Reservation cancelled without refund. ' . $deviceLabel . ' is Available again.'
        : 'Reservation cancelled and ' . formatMoney($amountPaidCents) . ' refunded. ' . $deviceLabel . ' is Available again.');
    redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
}

if ($action === 'replace_reservation') {
    $phoneId = trim((string)($_POST['phone_id'] ?? ''));
    $replacementId = trim((string)($_POST['replacement_phone_id'] ?? ''));
    $phone = $phoneId !== '' ? findRecordById('inventory', $phoneId) : null;
    $replacement = $replacementId !== '' ? findRecordById('inventory', $replacementId) : null;
    $reservation = is_array($phone['reservation'] ?? null) ? $phone['reservation'] : null;

    if ($phone === null || ($phone['status'] ?? '') !== 'reserved' || $reservation === null) {
        setFlash('danger', 'The selected unit does not have an active reservation.');
        redirect('../index.php?page=inventory&status=reserved');
    }
    if ($replacement === null || ($replacement['status'] ?? '') !== 'available' || $replacementId === $phoneId) {
        setFlash('danger', 'Choose a different Available unit for this reservation.');
        redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
    }

    $reservationTx = findRecordById('transactions', (string)($reservation['tx_id'] ?? ''));
    if ($reservationTx === null || ($reservationTx['status'] ?? 'active') !== 'active') {
        setFlash('danger', 'The reservation record is no longer active.');
        redirect('../index.php?page=phone-details&id=' . urlencode($phoneId));
    }

    $feeCents = max(0, toCents($_POST['convenience_fee'] ?? 0));
    $paymentMethod = trim((string)($_POST['payment_method'] ?? 'Cash'));
    $replacementLabel = trim(($replacement['brand'] ?? '') . ' ' . ($replacement['model'] ?? ''));
    $oldLabel = trim(($phone['brand'] ?? '') . ' ' . ($phone['model'] ?? ''));
    $reservation['replaced_from_phone_id'] = $phoneId;
    $reservation['replacement_count'] = (int)($reservation['replacement_count'] ?? 0) + 1;
    $reservation['replaced_at'] = date('c');

    updateRecord('inventory', $phoneId, [
        'status'      => 'available',
        'reservation' => null,
        'updated_at'  => date('c'),
    ]);
    updateRecord('inventory', $replacementId, [
        'status'      => 'reserved',
        'reservation' => $reservation,
        'updated_at'  => date('c'),
    ]);
    updateRecord('transactions', (string)$reservationTx['id'], [
        'phone_id'     => $replacementId,
        'device_label' => $replacementLabel,
        'notes'        => trim((string)($reservationTx['notes'] ?? '') . ' | Unit changed from ' . $oldLabel . ' to ' . $replacementLabel),
    ]);

    if ($feeCents > 0) {
        $feeTxId = generateId('TXN');
        insertRecord('transactions', [
            'id'                     => $feeTxId,
            'type'                   => 'convenience_fee',
            'status'                 => 'completed',
            'date'                   => date('Y-m-d'),
            'counterparty_name'      => $reservation['buyer_name'] ?? 'Reserved Buyer',
            'counterparty_contact'   => $reservation['buyer_contact'] ?? '',
            'total_amount_cents'     => $feeCents,
            'sale_value_cents'       => $feeCents,
            'cost_basis_cents'       => 0,
            'selling_expenses_cents' => 0,
            'net_profit_cents'       => $feeCents,
            'paid_amount_cents'      => $feeCents,
            'balance_due_cents'      => 0,
            'payment_status'         => 'paid',
            'payment_method'         => $paymentMethod,
            'notes'                  => 'Reservation unit-change convenience fee (' . $oldLabel . ' to ' . $replacementLabel . ')',
            'created_at'             => date('c'),
        ]);
        insertRecord('payments', [
            'id'             => generateId('PAY'),
            'transaction_id' => $feeTxId,
            'date'           => date('Y-m-d'),
            'direction'      => 'in',
            'amount_cents'   => $feeCents,
            'method'         => $paymentMethod,
            'reference'      => '',
            'notes'          => 'Reservation unit-change convenience fee',
            'created_at'     => date('c'),
        ]);
    }

    setFlash('success', $replacementLabel . ' is now reserved. ' . $oldLabel . ' is Available.' . ($feeCents > 0 ? ' Convenience fee: ' . formatMoney($feeCents) . '.' : ''));
    redirect('../index.php?page=phone-details&id=' . urlencode($replacementId));
}

// =========================================================================
// 4. WARRANTY SERVICE: RETURN (FULL / PARTIAL REFUND) OR SWAP UNIT
// =========================================================================
if ($action === 'warranty_return' || $action === 'warranty_swap') {
    $txId = trim((string)($_POST['transaction_id'] ?? ''));
    $tx   = $txId !== '' ? findRecordById('transactions', $txId) : null;

    if ($tx === null || ($tx['type'] ?? '') !== 'sale') {
        setFlash('danger', 'Original sale transaction not found.');
        redirect('../index.php?page=warranty');
    }

    // Locate the sold unit linked to this transaction
    $soldPhone = null;
    foreach (readData('inventory') as $inv) {
        if (($inv['sale_tx_id'] ?? '') === $txId) {
            $soldPhone = $inv;
            break;
        }
    }

    if ($soldPhone === null) {
        setFlash('danger', 'Linked sold unit could not be found in inventory.');
        redirect('../index.php?page=warranty');
    }

    $today = strtotime(date('Y-m-d'));
    $hasActiveWarranty = false;
    $personalWarrantyUntil = getPersonalWarrantyUntil($tx, $soldPhone);
    $personalWarrantyExpiry = $personalWarrantyUntil !== '' ? strtotime($personalWarrantyUntil) : false;
    $hasActiveWarranty = $personalWarrantyExpiry !== false && $personalWarrantyExpiry >= $today;
    if (($tx['status'] ?? 'completed') !== 'completed' || !$hasActiveWarranty) {
        setFlash('danger', 'This sale is not covered by an active buyer warranty.');
        redirect('../index.php?page=warranty');
    }

    $date          = trim((string)($_POST['date'] ?? date('Y-m-d')));
    $reason        = trim((string)($_POST['reason'] ?? 'Customer return / warranty request'));
    $paymentMethod = trim((string)($_POST['payment_method'] ?? 'Cash'));
    $origSaleCents = (int)($tx['sale_value_cents'] ?? 0);
    $deviceLabel   = trim(($soldPhone['brand'] ?? '') . ' ' . ($soldPhone['model'] ?? ''));

    // --- A. RETURN & REFUND (Full or Less Deduction Fee) ---
    if ($action === 'warranty_return') {
        $refundMode     = trim((string)($_POST['refund_mode'] ?? 'full')); // 'full' or 'partial'
        $deductionCents = $refundMode === 'partial' ? max(0, toCents($_POST['deduction_fee'] ?? 0)) : 0;
        $deductionCents = min($deductionCents, $origSaleCents);
        $refundCents    = $origSaleCents - $deductionCents;

        // 1. Revert sale revenue & profit in transactions (0 on full refund, or retained fee on partial)
        updateRecord('transactions', $txId, [
            'status'                 => $deductionCents > 0 ? 'returned_partial' : 'returned_full',
            'original_sale_cents'    => $origSaleCents,
            'refunded_amount_cents'  => $refundCents,
            'retained_fee_cents'     => $deductionCents,
            'sale_value_cents'       => $deductionCents,
            'cost_basis_cents'       => 0,
            'net_profit_cents'       => $deductionCents,
            'returned_date'          => $date,
            'return_reason'          => $reason,
        ]);

        // 2. Make returned phone Available again
        updateRecord('inventory', $soldPhone['id'], [
            'status'               => 'available',
            'sold_date'            => null,
            'sold_price_cents'     => null,
            'sale_tx_id'           => null,
            'buyer_warranty_days'  => null,
            'buyer_warranty_until' => null,
            'device_warranty_type' => getDeviceWarrantyType($soldPhone),
            'device_warranty_until'=> getDeviceWarrantyUntil($soldPhone),
            'warranty_until'       => strcasecmp(getDeviceWarrantyType($soldPhone), 'None') === 0 ? null : ($soldPhone['warranty_until'] ?? null),
            'notes'                => trim(($soldPhone['notes'] ?? '') . ' | Returned (' . $date . '): ' . $reason),
            'updated_at'           => date('c'),
        ]);

        if ($refundCents > 0) {
            insertRecord('payments', [
                'id'             => generateId('PAY'),
                'transaction_id' => $txId,
                'date'           => $date,
                'direction'      => 'out',
                'amount_cents'   => $refundCents,
                'method'         => $paymentMethod,
                'reference'      => '',
                'notes'          => 'Warranty/Return refund for ' . $deviceLabel,
                'created_at'     => date('c'),
            ]);
        }

        insertRecord('warranty_claims', [
            'id'                    => generateId('WRN'),
            'transaction_id'        => $txId,
            'phone_id'              => $soldPhone['id'],
            'device_label'          => $deviceLabel,
            'counterparty_name'     => $tx['counterparty_name'] ?? 'Customer',
            'claim_type'            => $deductionCents > 0 ? 'Partial Refund' : 'Full Refund',
            'refunded_amount_cents' => $refundCents,
            'retained_fee_cents'    => $deductionCents,
            'reason'                => $reason,
            'date'                  => $date,
            'created_at'            => date('c'),
        ]);

        setFlash('success', 'Return processed! Refunded ' . formatMoney($refundCents) . ' and ' . $deviceLabel . ' is back to Available.');
        redirect('../index.php?page=warranty');
    }

    // --- B. SWAP INTO ANOTHER AVAILABLE PHONE ---
    if ($action === 'warranty_swap') {
        $replacementId    = trim((string)($_POST['replacement_phone_id'] ?? ''));
        $replacementPhone = $replacementId !== '' ? findRecordById('inventory', $replacementId) : null;
        $replacementCents = max(0, toCents($_POST['replacement_price'] ?? 0));
        $warrantyDays     = max(0, (int)($_POST['buyer_warranty_days'] ?? 7));

        if ($replacementPhone === null || ($replacementPhone['status'] ?? '') !== 'available') {
            setFlash('danger', 'Please choose an Available replacement phone from inventory.');
            redirect('../index.php?page=warranty');
        }

        $cashDiffCents = $replacementCents - $origSaleCents; // >0 customer pays diff, <0 shop refunds diff
        $newTxId       = generateId('TXN');
        $repLabel      = trim(($replacementPhone['brand'] ?? '') . ' ' . ($replacementPhone['model'] ?? ''));
        $repCostCents  = calculateTotalCostBasis(
            (int)($replacementPhone['purchase_price_cents'] ?? 0),
            (int)($replacementPhone['additional_expenses_cents'] ?? 0)
        );
        $repProfitCents = calculateNetProfit($replacementCents, $repCostCents, 0);
        $repWarrantyUntil = $warrantyDays > 0 ? date('F j, Y', strtotime("+{$warrantyDays} days")) : '';

        // 1. Zero out original sale record as Swapped
        updateRecord('transactions', $txId, [
            'status'              => 'swapped',
            'original_sale_cents' => $origSaleCents,
            'sale_value_cents'    => 0,
            'cost_basis_cents'    => 0,
            'net_profit_cents'    => 0,
            'returned_date'       => $date,
            'return_reason'       => 'Swapped for ' . $repLabel . ($reason !== '' ? ' — ' . $reason : ''),
        ]);

        // 2. Put returned phone back to Available
        updateRecord('inventory', $soldPhone['id'], [
            'status'               => 'available',
            'sold_date'            => null,
            'sold_price_cents'     => null,
            'sale_tx_id'           => null,
            'buyer_warranty_days'  => null,
            'buyer_warranty_until' => null,
            'device_warranty_type' => getDeviceWarrantyType($soldPhone),
            'device_warranty_until'=> getDeviceWarrantyUntil($soldPhone),
            'warranty_until'       => strcasecmp(getDeviceWarrantyType($soldPhone), 'None') === 0 ? null : ($soldPhone['warranty_until'] ?? null),
            'updated_at'           => date('c'),
        ]);

        // 3. Mark replacement phone Sold & create its completed sale transaction
        updateRecord('inventory', $replacementId, [
            'status'               => 'sold',
            'sold_date'            => $date,
            'sold_price_cents'     => $replacementCents,
            'sale_tx_id'           => $newTxId,
            'buyer_warranty_days'  => $warrantyDays,
            'buyer_warranty_until' => $repWarrantyUntil,
            'updated_at'           => date('c'),
        ]);

        insertRecord('transactions', [
            'id'                     => $newTxId,
            'type'                   => 'sale',
            'status'                 => 'completed',
            'date'                   => $date,
            'counterparty_name'      => $tx['counterparty_name'] ?? 'Customer',
            'counterparty_contact'   => $tx['counterparty_contact'] ?? '',
            'total_amount_cents'     => $replacementCents,
            'sale_value_cents'       => $replacementCents,
            'cost_basis_cents'       => $repCostCents,
            'selling_expenses_cents' => 0,
            'net_profit_cents'       => $repProfitCents,
            'paid_amount_cents'      => $replacementCents,
            'balance_due_cents'      => 0,
            'payment_status'         => 'paid',
            'payment_method'         => $paymentMethod,
            'buyer_warranty_days'    => $warrantyDays,
            'buyer_warranty_until'   => $repWarrantyUntil,
            'notes'                  => 'Warranty/Unit swap from ' . $deviceLabel . ' (' . $txId . ')',
            'created_at'             => date('c'),
        ]);

        insertRecord('deal_items', [
            'id'                 => generateId('ITM'),
            'transaction_id'     => $newTxId,
            'phone_id'           => $replacementId,
            'device_label'       => $repLabel,
            'direction'          => 'out',
            'agreed_value_cents' => $replacementCents,
            'cost_basis_cents'   => $repCostCents,
            'created_at'         => date('c'),
        ]);

        if ($cashDiffCents !== 0) {
            insertRecord('payments', [
                'id'             => generateId('PAY'),
                'transaction_id' => $newTxId,
                'date'           => $date,
                'direction'      => $cashDiffCents > 0 ? 'in' : 'out',
                'amount_cents'   => abs($cashDiffCents),
                'method'         => $paymentMethod,
                'reference'      => '',
                'notes'          => 'Unit swap price difference (' . $deviceLabel . ' -> ' . $repLabel . ')',
                'created_at'     => date('c'),
            ]);
        }

        insertRecord('warranty_claims', [
            'id'                    => generateId('WRN'),
            'transaction_id'        => $txId,
            'phone_id'              => $soldPhone['id'],
            'device_label'          => $deviceLabel,
            'replacement_label'     => $repLabel,
            'counterparty_name'     => $tx['counterparty_name'] ?? 'Customer',
            'claim_type'            => 'Unit Swap',
            'cash_difference_cents' => $cashDiffCents,
            'reason'                => $reason,
            'date'                  => $date,
            'created_at'            => date('c'),
        ]);

        setFlash('success', 'Swap completed! ' . $deviceLabel . ' is back to Available and ' . $repLabel . ' marked Sold.');
        redirect('../index.php?page=warranty');
    }
}

// =========================================================================
// 5. TRADE-IN (Unlimited Items + Non-Phone / Other Products Support)
// =========================================================================
if ($action === 'create_trade_in') {
    $outgoingPhoneId = trim((string)($_POST['outgoing_phone_id'] ?? ''));
    $outgoingPhone   = $outgoingPhoneId !== '' ? findRecordById('inventory', $outgoingPhoneId) : null;

    if ($outgoingPhone === null) {
        setFlash('danger', 'Please select a valid outgoing phone from your inventory.');
        redirect('../index.php?page=trade-ins');
    }

    $outgoingStatus = (string)($outgoingPhone['status'] ?? 'available');
    if ($outgoingStatus === 'sold') {
        setFlash('danger', 'Duplicate movement blocked: outgoing unit is already sold.');
        redirect('../index.php?page=trade-ins');
    }

    if ($outgoingStatus === 'repair') {
        setFlash('danger', 'Units currently In Repair cannot be traded out.');
        redirect('../index.php?page=trade-ins');
    }

    $date = trim((string)($_POST['date'] ?? date('Y-m-d')));
    if ($date === '') {
        $date = date('Y-m-d');
    }

    $counterpartyName     = trim((string)($_POST['counterparty_name'] ?? ''));
    $counterpartyContact  = trim((string)($_POST['counterparty_contact'] ?? ''));
    $outgoingAgreedCents  = max(0, toCents($_POST['outgoing_agreed_value'] ?? 0));
    $sellingExpensesCents = max(0, toCents($_POST['selling_expenses'] ?? 0));

    $incomingTypes      = $_POST['in_item_type'] ?? [];      // 'phone' or 'other'
    $incomingBrands     = $_POST['in_brand'] ?? [];
    $incomingModels     = $_POST['in_model'] ?? [];
    $incomingCustomName = $_POST['in_custom_name'] ?? [];
    $incomingLogToInv   = $_POST['in_log_to_inventory'] ?? [];
    $incomingRams       = $_POST['in_ram'] ?? [];
    $incomingStorages   = $_POST['in_storage'] ?? [];
    $incomingColors     = $_POST['in_color'] ?? [];
    $incomingImeis      = $_POST['in_imei'] ?? [];
    $incomingDefects    = $_POST['in_defects'] ?? [];
    $incomingAccessories = $_POST['in_accessories'] ?? [];
    $incomingBattery    = $_POST['in_battery_health'] ?? [];
    $incomingConditions = $_POST['in_condition'] ?? [];
    $incomingAgreedVals = $_POST['in_agreed_value'] ?? [];
    $incomingAskingVals = $_POST['in_asking_price'] ?? [];

    $incomingUnits            = [];
    $totalIncomingAgreedCents = 0;
    $incomingPotentialProfitCents = 0;

    $rowCount = max(count((array)$incomingBrands), count((array)$incomingCustomName), count((array)$incomingAgreedVals));
    for ($i = 0; $i < $rowCount; $i++) {
        $itemType   = trim((string)($incomingTypes[$i] ?? 'phone'));
        $valCents   = max(0, toCents($incomingAgreedVals[$i] ?? 0));
        $askCents   = max(0, toCents($incomingAskingVals[$i] ?? 0));
        $cond       = trim((string)($incomingConditions[$i] ?? 'Excellent'));

        if ($itemType === 'other') {
            $customName = trim((string)($incomingCustomName[$i] ?? ($incomingModels[$i] ?? '')));
            if ($customName === '' && $valCents === 0) {
                continue;
            }
            if ($customName === '') {
                setFlash('danger', 'Please enter a product name for every "Other Product" trade-in row.');
                redirect('../index.php?page=trade-ins');
            }

            $incomingUnits[] = [
                'item_type'        => 'other',
                'log_to_inventory' => ((string)($incomingLogToInv[$i] ?? '1')) === '1',
                'brand'            => 'Other Product',
                'model'            => $customName,
                'ram'              => '',
                'storage'          => '',
                'color'            => trim((string)($incomingColors[$i] ?? '')),
                'imei'             => trim((string)($incomingImeis[$i] ?? '')),
                'defects'          => trim((string)($incomingDefects[$i] ?? '')),
                'accessories'      => trim((string)($incomingAccessories[$i] ?? '')),
                'battery_health'   => 100,
                'condition'        => $cond,
                'agreed_cents'     => $valCents,
                'asking_cents'     => $askCents > 0 ? $askCents : $valCents,
            ];
            $totalIncomingAgreedCents += $valCents;
            if ($incomingUnits[array_key_last($incomingUnits)]['log_to_inventory']) {
                $incomingPotentialProfitCents += $incomingUnits[array_key_last($incomingUnits)]['asking_cents'] - $incomingUnits[array_key_last($incomingUnits)]['agreed_cents'];
            }
            continue;
        }

        // Standard Phone Trade-In Item
        $b = trim((string)($incomingBrands[$i] ?? ''));
        $m = trim((string)($incomingModels[$i] ?? ''));
        if ($b === '' && $m === '') {
            continue;
        }
        if ($b === '' || $m === '') {
            setFlash('danger', 'Every incoming phone trade-in unit must specify both Brand and Model.');
            redirect('../index.php?page=trade-ins');
        }

        $imeiVal = trim((string)($incomingImeis[$i] ?? ''));
        if ($imeiVal !== '') {
            foreach (readData('inventory') as $inv) {
                if (($inv['imei'] ?? '') === $imeiVal && ($inv['status'] ?? '') !== 'sold') {
                    setFlash('danger', 'Incoming trade-in IMEI ' . $imeiVal . ' already exists in active inventory.');
                    redirect('../index.php?page=trade-ins');
                }
            }
        }

        $incomingUnits[] = [
            'item_type'        => 'phone',
            'log_to_inventory' => true,
            'brand'            => $b,
            'model'            => $m,
            'ram'              => $formatGb($incomingRams[$i] ?? ''),
            'storage'          => $formatGb($incomingStorages[$i] ?? ''),
            'color'            => trim((string)($incomingColors[$i] ?? '')),
            'imei'             => $imeiVal,
            'defects'          => trim((string)($incomingDefects[$i] ?? '')),
            'accessories'      => trim((string)($incomingAccessories[$i] ?? '')),
            'battery_health'   => max(0, min(100, (int)($incomingBattery[$i] ?? 100))),
            'condition'        => $cond,
            'agreed_cents'     => $valCents,
            'asking_cents'     => $askCents > 0 ? $askCents : $valCents,
        ];
        $totalIncomingAgreedCents += $valCents;
        $incomingPotentialProfitCents += $askCents - $valCents;
    }

    if (empty($incomingUnits)) {
        setFlash('danger', 'Please enter at least one incoming trade-in item.');
        redirect('../index.php?page=trade-ins');
    }

    $cashDiffCents         = $outgoingAgreedCents - $totalIncomingAgreedCents;
    $expectedCashDirection = $cashDiffCents > 0 ? 'in' : ($cashDiffCents < 0 ? 'out' : 'even');
    $expectedCashAbsCents  = abs($cashDiffCents);

    $actualCashCents  = max(0, toCents($_POST['actual_cash_amount'] ?? 0));
    $paymentMethod    = trim((string)($_POST['payment_method'] ?? 'Cash'));
    $paymentReference = trim((string)($_POST['payment_reference'] ?? ''));
    $notes            = trim((string)($_POST['notes'] ?? ''));

    $outgoingCostBasisCents = calculateTotalCostBasis(
        (int)($outgoingPhone['purchase_price_cents'] ?? 0),
        (int)($outgoingPhone['additional_expenses_cents'] ?? 0)
    );
    $realizedProfitCents = calculateNetProfit($outgoingAgreedCents, $outgoingCostBasisCents, $sellingExpensesCents);

    $txId          = generateId('TXN');
    $outgoingLabel = ($outgoingPhone['item_category'] ?? 'phone') === 'other'
        ? (string)($outgoingPhone['model'] ?? 'Other Product')
        : displayDeviceName($outgoingPhone['brand'] ?? '', $outgoingPhone['model'] ?? '');

    updateRecord('inventory', $outgoingPhoneId, [
        'status'           => 'sold',
        'sold_date'        => $date,
        'sold_price_cents' => $outgoingAgreedCents,
        'sale_tx_id'       => $txId,
        'updated_at'       => date('c'),
    ]);

    insertRecord('deal_items', [
        'id'                 => generateId('ITM'),
        'transaction_id'     => $txId,
        'phone_id'           => $outgoingPhoneId,
        'device_label'       => $outgoingLabel,
        'direction'          => 'out',
        'agreed_value_cents' => $outgoingAgreedCents,
        'cost_basis_cents'   => $outgoingCostBasisCents,
        'created_at'         => date('c'),
    ]);

    foreach ($incomingUnits as $unit) {
        $unitLabel  = $unit['item_type'] === 'other' ? $unit['model'] : ($unit['brand'] . ' ' . $unit['model']);
        $newPhoneId = '';

        if ($unit['log_to_inventory']) {
            $newPhoneId = generateId('PHN');

            insertRecord('inventory', [
                'id'                        => $newPhoneId,
                'item_category'             => $unit['item_type'],
                'brand'                     => $unit['brand'],
                'model'                     => $unit['model'],
                'ram'                       => $unit['ram'],
                'storage'                   => $unit['storage'],
                'color'                     => $unit['color'],
                'imei'                      => $unit['imei'],
                'serial_number'             => '',
                'battery_health'            => $unit['battery_health'],
                'battery_cycles'            => 0,
                'condition'                 => $unit['condition'],
                'defects'                   => $unit['defects'],
                'network_status'            => $unit['item_type'] === 'phone' ? 'Factory Unlocked' : 'N/A',
                'accessories'               => $unit['accessories'],
                'images'                    => [],
                'primary_image'             => '',
                'purchase_date'             => $date,
                'purchase_price_cents'      => $unit['agreed_cents'],
                'additional_expenses_cents' => 0,
                'asking_price_cents'        => $unit['asking_cents'],
                'min_selling_price_cents'   => $unit['agreed_cents'],
                'status'                    => 'available',
                'purchase_tx_id'            => $txId,
                'notes'                     => 'Acquired via Trade-In ' . $txId . ' from ' . ($counterpartyName !== '' ? $counterpartyName : 'Customer'),
                'created_at'                => date('c'),
                'updated_at'                => date('c'),
            ]);

            insertRecord('price_history', [
                'id'                      => generateId('PRC'),
                'phone_id'                => $newPhoneId,
                'brand'                   => $unit['brand'],
                'model'                   => $unit['model'],
                'asking_price_cents'      => $unit['asking_cents'],
                'min_selling_price_cents' => $unit['agreed_cents'],
                'cost_basis_cents'        => $unit['agreed_cents'],
                'reason'                  => 'Trade-in intake via ' . $txId,
                'recorded_at'             => date('c'),
            ]);
        }

        insertRecord('deal_items', [
            'id'                 => generateId('ITM'),
            'transaction_id'     => $txId,
            'phone_id'           => $newPhoneId,
            'device_label'       => $unitLabel . ($unit['log_to_inventory'] ? '' : ' (Non-Inventory Item)'),
            'direction'          => 'in',
            'agreed_value_cents' => $unit['agreed_cents'],
            'cost_basis_cents'   => $unit['agreed_cents'],
            'defects'            => $unit['defects'],
            'accessories'        => $unit['accessories'],
            'created_at'         => date('c'),
        ]);
    }

    if ($sellingExpensesCents > 0) {
        insertRecord('expenses', [
            'id'             => generateId('EXP'),
            'phone_id'       => $outgoingPhoneId,
            'transaction_id' => $txId,
            'date'           => $date,
            'title'          => 'Trade-in Deal Expense (' . $outgoingLabel . ')',
            'category'       => 'Shipping & Fees',
            'amount_cents'   => $sellingExpensesCents,
            'capitalized'    => false,
            'receipt_path'   => '',
            'notes'          => 'Expense on trade-in ' . $txId,
            'created_at'     => date('c'),
        ]);
    }

    $balanceDueCents = max(0, $expectedCashAbsCents - $actualCashCents);
    $paymentStatus   = $balanceDueCents === 0 ? 'paid' : ($actualCashCents > 0 ? 'partial' : 'unpaid');

    insertRecord('transactions', [
        'id'                     => $txId,
        'type'                   => 'trade_in',
        'status'                 => 'completed',
        'date'                   => $date,
        'counterparty_name'      => $counterpartyName !== '' ? $counterpartyName : 'Trade-in Customer',
        'counterparty_contact'   => $counterpartyContact,
        'total_amount_cents'     => max($outgoingAgreedCents, $totalIncomingAgreedCents),
        'sale_value_cents'       => $outgoingAgreedCents,
        'incoming_value_cents'   => $totalIncomingAgreedCents,
        'incoming_potential_profit_cents' => $incomingPotentialProfitCents,
        'cash_difference_cents'  => $cashDiffCents,
        'cash_direction'         => $expectedCashDirection,
        'cost_basis_cents'       => $outgoingCostBasisCents,
        'selling_expenses_cents' => $sellingExpensesCents,
        'net_profit_cents'       => $realizedProfitCents,
        'paid_amount_cents'      => $actualCashCents,
        'balance_due_cents'      => $balanceDueCents,
        'payment_status'         => $paymentStatus,
        'payment_method'         => $paymentMethod,
        'notes'                  => $notes,
        'created_at'             => date('c'),
    ]);

    if ($actualCashCents > 0 && $expectedCashDirection !== 'even') {
        insertRecord('payments', [
            'id'             => generateId('PAY'),
            'transaction_id' => $txId,
            'date'           => $date,
            'direction'      => $expectedCashDirection,
            'amount_cents'   => $actualCashCents,
            'method'         => $paymentMethod,
            'reference'      => $paymentReference,
            'notes'          => 'Trade-in cash settlement for ' . $txId,
            'created_at'     => date('c'),
        ]);
    }

    setFlash('success', 'Trade-in completed (' . $txId . '). Inventory and cash ledger updated.');
    redirect('../index.php?page=transactions');
}

// =========================================================================
// 6. RECORD BALANCE SETTLEMENT PAYMENT
// =========================================================================
if ($action === 'record_payment') {
    $txId = trim((string)($_POST['transaction_id'] ?? ''));
    $tx   = $txId !== '' ? findRecordById('transactions', $txId) : null;

    if ($tx === null) {
        setFlash('danger', 'Transaction not found.');
        redirect('../index.php?page=transactions');
    }

    $date = trim((string)($_POST['date'] ?? date('Y-m-d')));
    if ($date === '') {
        $date = date('Y-m-d');
    }

    $amountCents = max(0, toCents($_POST['amount'] ?? 0));
    $method      = trim((string)($_POST['method'] ?? 'Cash'));
    $reference   = trim((string)($_POST['reference'] ?? ''));
    $notes       = trim((string)($_POST['notes'] ?? ''));

    if ($amountCents <= 0) {
        setFlash('danger', 'Payment amount must be greater than zero.');
        redirect('../index.php?page=transactions');
    }

    $currentBalance = (int)($tx['balance_due_cents'] ?? 0);
    if ($currentBalance <= 0 || (($tx['type'] ?? '') === 'reservation' && ($tx['status'] ?? 'active') !== 'active')) {
        setFlash('danger', 'This transaction has no active balance due.');
        redirect('../index.php?page=transactions');
    }
    if ($amountCents > $currentBalance && $currentBalance > 0) {
        $amountCents = $currentBalance;
    }

    $txType    = (string)($tx['type'] ?? 'sale');
    $direction = 'in';
    if ($txType === 'purchase') {
        $direction = 'out';
    } elseif ($txType === 'trade_in') {
        $direction = ($tx['cash_direction'] ?? 'in') === 'out' ? 'out' : 'in';
    }

    insertRecord('payments', [
        'id'             => generateId('PAY'),
        'transaction_id' => $txId,
        'date'           => $date,
        'direction'      => $direction,
        'amount_cents'   => $amountCents,
        'method'         => $method,
        'reference'      => $reference,
        'notes'          => $notes !== '' ? $notes : 'Balance settlement for ' . $txId,
        'created_at'     => date('c'),
    ]);

    $newPaid    = (int)($tx['paid_amount_cents'] ?? 0) + $amountCents;
    $newBalance = max(0, $currentBalance - $amountCents);
    $newStatus  = $newBalance === 0 ? 'paid' : 'partial';

    updateRecord('transactions', $txId, [
        'paid_amount_cents' => $newPaid,
        'balance_due_cents' => $newBalance,
        'payment_status'    => $newStatus,
    ]);

    if ($txType === 'reservation') {
        $reservedPhone = findRecordById('inventory', (string)($tx['phone_id'] ?? ''));
        $reservation = is_array($reservedPhone['reservation'] ?? null) ? $reservedPhone['reservation'] : null;
        if ($reservedPhone !== null && $reservation !== null && ($reservation['tx_id'] ?? '') === $txId) {
            $reservation['downpayment_cents'] = $newPaid;
            $reservation['balance_due_cents'] = $newBalance;
            $reservation['payment_method'] = $method;
            updateRecord('inventory', (string)$reservedPhone['id'], ['reservation' => $reservation, 'updated_at' => date('c')]);
        }
    }

    setFlash('success', 'Settlement payment of ' . formatMoney($amountCents) . ' recorded for ' . $txId . '.');
    redirect('../index.php?page=transactions');
}

redirect('../index.php?page=transactions');