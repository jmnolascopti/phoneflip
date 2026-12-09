<?php

declare(strict_types=1);

function calculateTotalCostBasis(int $acquisitionCents, int $capitalizedExpensesCents): int
{
    return $acquisitionCents + $capitalizedExpensesCents;
}

function calculateNetProfit(int $saleValueCents, int $totalCostBasisCents, int $sellingExpensesCents = 0): int
{
    return $saleValueCents - $totalCostBasisCents - $sellingExpensesCents;
}

function calculateRoi(int $netProfitCents, int $totalCostBasisCents): float
{
    if ($totalCostBasisCents <= 0) {
        return 0.0;
    }
    return round(($netProfitCents / $totalCostBasisCents) * 100, 2);
}

function calculateProfitMargin(int $netProfitCents, int $saleValueCents): float
{
    if ($saleValueCents <= 0) {
        return 0.0;
    }
    return round(($netProfitCents / $saleValueCents) * 100, 2);
}

function calculateExpectedProfit(int $askingPriceCents, int $projectedTotalCostCents): int
{
    return $askingPriceCents - $projectedTotalCostCents;
}

function calculateInventoryCapital(array $inventory): int
{
    $total = 0;
    foreach ($inventory as $phone) {
        $status = $phone['status'] ?? 'available';
        if (in_array($status, ['available', 'reserved', 'repair'], true)) {
            $acq = (int)($phone['purchase_price_cents'] ?? 0);
            $exp = (int)($phone['additional_expenses_cents'] ?? 0);
            $total += calculateTotalCostBasis($acq, $exp);
        }
    }

    $reservationPipeline = getReservationPipelineMetrics($inventory);
    return $total;
}

function calculateCashFlow(array $payments): int
{
    $received = 0;
    $paid = 0;
    foreach ($payments as $payment) {
        $amount = (int)($payment['amount_cents'] ?? 0);
        $direction = $payment['direction'] ?? '';
        if ($direction === 'in') {
            $received += $amount;
        } elseif ($direction === 'out') {
            $paid += $amount;
        }
    }
    return $received - $paid;
}

function getReservationDeadline(array $reservation): string
{
    foreach (['deadline', 'reservation_deadline', 'pickup_date'] as $field) {
        $value = trim((string)($reservation[$field] ?? ''));
        if ($value !== '' && strtotime($value) !== false) {
            return date('Y-m-d', strtotime($value));
        }
    }

    $reservedAt = strtotime((string)($reservation['reserved_at'] ?? ''));
    return date('Y-m-d', strtotime('+3 days', $reservedAt !== false ? $reservedAt : time()));
}

function processExpiredReservations(?string $today = null): int
{
    $today = $today !== null ? date('Y-m-d', strtotime($today) ?: time()) : date('Y-m-d');
    $expiredCount = 0;

    foreach (readData('inventory') as $phone) {
        if (($phone['status'] ?? '') !== 'reserved' || !is_array($phone['reservation'] ?? null)) {
            continue;
        }

        $reservation = $phone['reservation'];
        $deadline = getReservationDeadline($reservation);
        if ($deadline >= $today) {
            continue;
        }

        $reservationTx = findRecordById('transactions', (string)($reservation['tx_id'] ?? ''));
        $paidCents = max(
            (int)($reservation['downpayment_cents'] ?? 0),
            (int)($reservationTx['paid_amount_cents'] ?? 0)
        );
        $reservationTxId = (string)($reservation['tx_id'] ?? '');
        $forfeitureAlreadyRecorded = false;
        foreach (readData('transactions') as $existingTx) {
            if (($existingTx['type'] ?? '') === 'forfeited_deposit'
                && ($existingTx['reservation_transaction_id'] ?? '') === $reservationTxId) {
                $forfeitureAlreadyRecorded = true;
                break;
            }
        }
        $deviceLabel = displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '');

        if ($paidCents > 0 && !$forfeitureAlreadyRecorded) {
            insertRecord('transactions', [
                'id'                     => generateId('TXN'),
                'type'                   => 'forfeited_deposit',
                'reservation_transaction_id' => $reservationTxId,
                'status'                 => 'completed',
                'date'                   => $today,
                'counterparty_name'      => $reservation['buyer_name'] ?? 'Reserved Buyer',
                'counterparty_contact'   => $reservation['buyer_contact'] ?? '',
                'total_amount_cents'     => $paidCents,
                'sale_value_cents'       => $paidCents,
                'cost_basis_cents'       => 0,
                'selling_expenses_cents' => 0,
                'net_profit_cents'       => $paidCents,
                'paid_amount_cents'      => $paidCents,
                'balance_due_cents'      => 0,
                'payment_status'         => 'paid',
                'payment_method'         => $reservation['payment_method'] ?? 'Cash',
                'notes'                  => 'Automatically forfeited expired reservation deposit for ' . $deviceLabel . ' (deadline ' . $deadline . ')',
                'created_at'             => date('c'),
            ]);
        }

        if ($reservationTx !== null) {
            updateRecord('transactions', (string)$reservationTx['id'], [
                'status'                => $paidCents > 0 ? 'expired_forfeited' : 'expired',
                'balance_due_cents'     => 0,
                'payment_status'        => $paidCents > 0 ? 'forfeited' : 'expired',
                'forfeited_amount_cents'=> $paidCents,
                'expired_date'          => $today,
            ]);
        }

        updateRecord('inventory', (string)$phone['id'], [
            'status'      => 'available',
            'reservation' => null,
            'notes'        => trim((string)($phone['notes'] ?? '') . ' | Reservation expired ' . $today . ($paidCents > 0 ? '; deposit forfeited.' : '; no deposit was paid.')),
            'updated_at'  => date('c'),
        ]);
        $expiredCount++;
    }

    return $expiredCount;
}

function getReservationPipelineMetrics(?array $inventory = null): array
{
    $inventory ??= readData('inventory');
    $count = 0;
    $agreedValueCents = 0;
    $depositsHeldCents = 0;
    $balanceDueCents = 0;
    $unitCostCents = 0;
    $potentialProfitCents = 0;

    foreach ($inventory as $phone) {
        if (($phone['status'] ?? '') !== 'reserved' || !is_array($phone['reservation'] ?? null)) {
            continue;
        }

        $reservation = $phone['reservation'];
        $reservationTx = findRecordById('transactions', (string)($reservation['tx_id'] ?? ''));
        $agreed = (int)($reservation['agreed_price_cents'] ?? ($reservationTx['total_amount_cents'] ?? 0));
        $paid = max((int)($reservation['downpayment_cents'] ?? 0), (int)($reservationTx['paid_amount_cents'] ?? 0));
        $balance = max(0, (int)($reservationTx['balance_due_cents'] ?? ($reservation['balance_due_cents'] ?? ($agreed - $paid))));
        $cost = calculateTotalCostBasis(
            (int)($phone['purchase_price_cents'] ?? 0),
            (int)($phone['additional_expenses_cents'] ?? 0)
        );

        $count++;
        $agreedValueCents += $agreed;
        $depositsHeldCents += $paid;
        $balanceDueCents += $balance;
        $unitCostCents += $cost;
        $potentialProfitCents += $agreed - $cost;
    }

    return [
        'count' => $count,
        'agreed_value_cents' => $agreedValueCents,
        'deposits_held_cents' => $depositsHeldCents,
        'balance_due_cents' => $balanceDueCents,
        'unit_cost_cents' => $unitCostCents,
        'potential_profit_cents' => $potentialProfitCents,
    ];
}

function getDashboardMetrics(): array
{
    $inventory = readData('inventory');
    $transactions = readData('transactions');
    $expenses = readData('expenses');
    $payments = readData('payments');

    $activeCount = 0;
    $investedCapitalCents = 0;
    $estimatedValueCents = 0;
    $otherProductCount = 0;
    $otherProductCostCents = 0;
    $otherProductPotentialProfitCents = 0;

    foreach ($inventory as $phone) {
        $status = $phone['status'] ?? 'available';
        if (in_array($status, ['available', 'reserved', 'repair'], true)) {
            $activeCount++;
            $costBasis = calculateTotalCostBasis(
                (int)($phone['purchase_price_cents'] ?? 0),
                (int)($phone['additional_expenses_cents'] ?? 0)
            );
            $investedCapitalCents += $costBasis;
            $estimatedValueCents += (int)($phone['asking_price_cents'] ?? $costBasis);
            if (($phone['item_category'] ?? 'phone') === 'other') {
                $otherProductCount++;
                $otherProductCostCents += $costBasis;
                $otherProductPotentialProfitCents += (int)($phone['asking_price_cents'] ?? $costBasis) - $costBasis;
            }
        }
    }

    $reservationPipeline = getReservationPipelineMetrics($inventory);
    $currentMonth = date('Y-m');
    $realizedProfitCents = 0;
    $phoneDealProfitCents = 0;
    $monthlyRevenueCents = 0;
    $soldUnitsCount = 0;
    $pendingSettlementsCents = 0;

    foreach ($transactions as $tx) {
        $type = $tx['type'] ?? '';
        $txDate = substr((string)($tx['date'] ?? ''), 0, 7);
        $balanceDue = (int)($tx['balance_due_cents'] ?? 0);

        if ($balanceDue > 0) {
            $pendingSettlementsCents += $balanceDue;
        }

        if (in_array($type, ['sale', 'trade_in', 'forfeited_deposit', 'convenience_fee'], true)) {
            $saleVal = (int)($tx['sale_value_cents'] ?? 0);
            $profit = (int)($tx['net_profit_cents'] ?? 0);
            $realizedProfitCents += $profit;
            if ($type === 'sale' || $type === 'trade_in') {
                $phoneDealProfitCents += $profit;
            }
            if ($type === 'sale') {
                $soldUnitsCount++;
            }
            if ($txDate === $currentMonth) {
                $monthlyRevenueCents += $saleVal;
            }
        }
    }

    $monthlyExpensesCents = 0;
    foreach ($expenses as $expense) {
        $expDate = substr((string)($expense['date'] ?? ''), 0, 7);
        if ($expDate === $currentMonth) {
            $monthlyExpensesCents += (int)($expense['amount_cents'] ?? 0);
        }
    }

    $avgProfitPerPhoneCents = $soldUnitsCount > 0
        ? (int)round($phoneDealProfitCents / $soldUnitsCount)
        : 0;

    return [
        'active_inventory_count'    => $activeCount,
        'invested_capital_cents'    => $investedCapitalCents,
        'estimated_value_cents'     => $estimatedValueCents,
        'other_product_count'       => $otherProductCount,
        'other_product_cost_cents'  => $otherProductCostCents,
        'other_product_potential_profit_cents' => $otherProductPotentialProfitCents,
        'realized_profit_cents'     => $realizedProfitCents,
        'monthly_revenue_cents'     => $monthlyRevenueCents,
        'monthly_expenses_cents'    => $monthlyExpensesCents,
        'avg_profit_per_phone_cents'=> $avgProfitPerPhoneCents,
        'pending_settlements_cents' => $pendingSettlementsCents,
        'active_reservations_count' => $reservationPipeline['count'],
        'reservation_deposits_held_cents' => $reservationPipeline['deposits_held_cents'],
        'reservation_balance_due_cents' => $reservationPipeline['balance_due_cents'],
        'reservation_potential_profit_cents' => $reservationPipeline['potential_profit_cents'],
        'net_cash_flow_cents'       => calculateCashFlow($payments),
    ];
}