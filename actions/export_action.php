<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/storage.php';
require_once BASE_PATH . '/includes/finance.php';

initializeStorage();

require_once BASE_PATH . '/includes/auth.php';
requireAuth('../index.php');
processExpiredReservations();

$type = trim((string)($_GET['type'] ?? 'inventory'));
$month = trim((string)($_GET['month'] ?? ''));

$allowedTypes = ['inventory', 'transactions', 'expenses', 'monthly_summary', 'reservations'];
if (!in_array($type, $allowedTypes, true)) {
    redirect('../index.php?page=reports');
}

$filename = 'phoneflip_' . $type . '_' . ($month !== '' ? $month . '_' : '') . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF");

if ($type === 'inventory') {
    fputcsv($out, [
        'Inventory Item ID',
        'Item Category',
        'Brand',
        'Model',
        'RAM',
        'Storage',
        'Color',
        'IMEI',
        'Serial Number',
        'Battery Health %',
        'Condition',
        'Network Status',
        'Status',
        'Purchase Date',
        'Purchase Price',
        'Additional Expenses',
        'Total Cost Basis',
        'Asking Price',
        'Min Selling Price',
        'Sold Date',
        'Sold Price',
        'Notes',
    ]);

    foreach (readData('inventory') as $p) {
        $acq = (int)($p['purchase_price_cents'] ?? 0);
        $exp = (int)($p['additional_expenses_cents'] ?? 0);
        $cost = calculateTotalCostBasis($acq, $exp);

        fputcsv($out, [
            $p['id'] ?? '',
            ($p['item_category'] ?? 'phone') === 'other' ? 'Other Product' : 'Phone',
            $p['brand'] ?? '',
            $p['model'] ?? '',
            $p['ram'] ?? '',
            $p['storage'] ?? '',
            $p['color'] ?? '',
            $p['imei'] ?? '',
            $p['serial_number'] ?? '',
            $p['battery_health'] ?? '',
            $p['condition'] ?? '',
            $p['network_status'] ?? '',
            $p['status'] ?? '',
            $p['purchase_date'] ?? '',
            number_format(fromCents($acq), 2, '.', ''),
            number_format(fromCents($exp), 2, '.', ''),
            number_format(fromCents($cost), 2, '.', ''),
            number_format(fromCents((int)($p['asking_price_cents'] ?? 0)), 2, '.', ''),
            number_format(fromCents((int)($p['min_selling_price_cents'] ?? 0)), 2, '.', ''),
            $p['sold_date'] ?? '',
            isset($p['sold_price_cents']) ? number_format(fromCents((int)$p['sold_price_cents']), 2, '.', '') : '',
            $p['notes'] ?? '',
        ]);
    }
} elseif ($type === 'reservations') {
    fputcsv($out, [
        'Reservation ID',
        'Phone ID',
        'Device',
        'Buyer',
        'Contact',
        'Deadline',
        'Days Remaining',
        'Agreed Value',
        'Deposits Held',
        'Balance Due',
        'Reserved Cost Basis',
        'Potential Profit (Unrealized)',
    ]);

    $today = strtotime(date('Y-m-d'));
    foreach (readData('inventory') as $phone) {
        if (($phone['status'] ?? '') !== 'reserved' || !is_array($phone['reservation'] ?? null)) {
            continue;
        }
        $reservation = $phone['reservation'];
        $reservationTx = findRecordById('transactions', (string)($reservation['tx_id'] ?? ''));
        $deadline = getReservationDeadline($reservation);
        $daysRemaining = (int)floor(((strtotime($deadline) ?: $today) - $today) / 86400);
        $agreedCents = (int)($reservation['agreed_price_cents'] ?? ($reservationTx['total_amount_cents'] ?? 0));
        $paidCents = max((int)($reservation['downpayment_cents'] ?? 0), (int)($reservationTx['paid_amount_cents'] ?? 0));
        $balanceCents = max(0, (int)($reservationTx['balance_due_cents'] ?? ($reservation['balance_due_cents'] ?? ($agreedCents - $paidCents))));
        $costCents = calculateTotalCostBasis(
            (int)($phone['purchase_price_cents'] ?? 0),
            (int)($phone['additional_expenses_cents'] ?? 0)
        );

        fputcsv($out, [
            $reservation['tx_id'] ?? '',
            $phone['id'] ?? '',
            displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? ''),
            $reservation['buyer_name'] ?? '',
            $reservation['buyer_contact'] ?? '',
            $deadline,
            $daysRemaining,
            number_format(fromCents($agreedCents), 2, '.', ''),
            number_format(fromCents($paidCents), 2, '.', ''),
            number_format(fromCents($balanceCents), 2, '.', ''),
            number_format(fromCents($costCents), 2, '.', ''),
            number_format(fromCents($agreedCents - $costCents), 2, '.', ''),
        ]);
    }
} elseif ($type === 'transactions') {
    fputcsv($out, [
        'Transaction ID',
        'Date',
        'Type',
        'Counterparty',
        'Contact',
        'Deal Value',
        'Sale Value',
        'Cost Basis',
        'Selling Expenses',
        'Net Profit',
        'Paid Amount',
        'Balance Due',
        'Payment Status',
        'Payment Method',
        'Notes',
    ]);

    foreach (readData('transactions') as $tx) {
        if ($month !== '' && substr((string)($tx['date'] ?? ''), 0, 7) !== $month) {
            continue;
        }

        fputcsv($out, [
            $tx['id'] ?? '',
            $tx['date'] ?? '',
            $tx['type'] ?? '',
            $tx['counterparty_name'] ?? '',
            $tx['counterparty_contact'] ?? '',
            number_format(fromCents((int)($tx['total_amount_cents'] ?? 0)), 2, '.', ''),
            number_format(fromCents((int)($tx['sale_value_cents'] ?? 0)), 2, '.', ''),
            number_format(fromCents((int)($tx['cost_basis_cents'] ?? 0)), 2, '.', ''),
            number_format(fromCents((int)($tx['selling_expenses_cents'] ?? 0)), 2, '.', ''),
            number_format(fromCents((int)($tx['net_profit_cents'] ?? 0)), 2, '.', ''),
            number_format(fromCents((int)($tx['paid_amount_cents'] ?? 0)), 2, '.', ''),
            number_format(fromCents((int)($tx['balance_due_cents'] ?? 0)), 2, '.', ''),
            $tx['payment_status'] ?? '',
            $tx['payment_method'] ?? '',
            $tx['notes'] ?? '',
        ]);
    }
} elseif ($type === 'expenses') {
    fputcsv($out, [
        'Expense ID',
        'Date',
        'Title',
        'Category',
        'Linked Phone ID',
        'Capitalized',
        'Amount',
        'Notes',
    ]);

    foreach (readData('expenses') as $exp) {
        if ($month !== '' && substr((string)($exp['date'] ?? ''), 0, 7) !== $month) {
            continue;
        }

        fputcsv($out, [
            $exp['id'] ?? '',
            $exp['date'] ?? '',
            $exp['title'] ?? '',
            $exp['category'] ?? '',
            $exp['phone_id'] ?? '',
            !empty($exp['capitalized']) ? 'Yes' : 'No',
            number_format(fromCents((int)($exp['amount_cents'] ?? 0)), 2, '.', ''),
            $exp['notes'] ?? '',
        ]);
    }
} elseif ($type === 'monthly_summary') {
    fputcsv($out, [
        'Month',
        'Purchases Count',
        'Purchases Outlay',
        'Sales & Trade-Ins Count',
        'Other Income Entries',
        'Gross Revenue',
        'Cost of Goods Sold',
        'Overhead & Selling Expenses',
        'Realized Net Profit',
        'Incoming Trade-In Potential Profit (Unrealized)',
        'Cash In',
        'Cash Out',
        'Net Cash Flow',
    ]);

    $transactions = readData('transactions');
    $expenses = readData('expenses');
    $payments = readData('payments');

    $months = [];
    foreach ($transactions as $t) {
        $ym = substr((string)($t['date'] ?? ''), 0, 7);
        if ($ym !== '') {
            $months[$ym] = true;
        }
    }
    foreach ($expenses as $e) {
        $ym = substr((string)($e['date'] ?? ''), 0, 7);
        if ($ym !== '') {
            $months[$ym] = true;
        }
    }
    krsort($months);

    foreach (array_keys($months) as $ym) {
        $pCount = 0;
        $pOutlay = 0;
        $sCount = 0;
        $otherIncomeCount = 0;
        $rev = 0;
        $cogs = 0;
        $netProf = 0;
        $incomingTradePotential = 0;

        foreach ($transactions as $t) {
            if (substr((string)($t['date'] ?? ''), 0, 7) !== $ym) {
                continue;
            }
            $tType = $t['type'] ?? '';
            if ($tType === 'purchase') {
                $pCount++;
                $pOutlay += (int)($t['total_amount_cents'] ?? 0);
            } elseif ($tType === 'sale' || $tType === 'trade_in') {
                $sCount++;
                $rev += (int)($t['sale_value_cents'] ?? 0);
                $cogs += (int)($t['cost_basis_cents'] ?? 0);
                $netProf += (int)($t['net_profit_cents'] ?? 0);
                if ($tType === 'trade_in') {
                    $incomingTradePotential += (int)($t['incoming_potential_profit_cents'] ?? 0);
                }
            } elseif ($tType === 'forfeited_deposit' || $tType === 'convenience_fee') {
                $otherIncomeCount++;
                $rev += (int)($t['sale_value_cents'] ?? 0);
                $netProf += (int)($t['net_profit_cents'] ?? 0);
            }
        }

        $expTotal = 0;
        foreach ($expenses as $e) {
            if (substr((string)($e['date'] ?? ''), 0, 7) === $ym) {
                $expTotal += (int)($e['amount_cents'] ?? 0);
            }
        }

        $cashIn = 0;
        $cashOut = 0;
        foreach ($payments as $pay) {
            if (substr((string)($pay['date'] ?? ''), 0, 7) === $ym) {
                if (($pay['direction'] ?? '') === 'in') {
                    $cashIn += (int)($pay['amount_cents'] ?? 0);
                } elseif (($pay['direction'] ?? '') === 'out') {
                    $cashOut += (int)($pay['amount_cents'] ?? 0);
                }
            }
        }

        fputcsv($out, [
            $ym,
            $pCount,
            number_format(fromCents($pOutlay), 2, '.', ''),
            $sCount,
            $otherIncomeCount,
            number_format(fromCents($rev), 2, '.', ''),
            number_format(fromCents($cogs), 2, '.', ''),
            number_format(fromCents($expTotal), 2, '.', ''),
            number_format(fromCents($netProf), 2, '.', ''),
            number_format(fromCents($incomingTradePotential), 2, '.', ''),
            number_format(fromCents($cashIn), 2, '.', ''),
            number_format(fromCents($cashOut), 2, '.', ''),
            number_format(fromCents($cashIn - $cashOut), 2, '.', ''),
        ]);
    }
}

fclose($out);
exit;