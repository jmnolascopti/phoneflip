<?php

declare(strict_types=1);

$selectedMonth = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = date('Y-m');
}

$transactions = readData('transactions');
$expenses = readData('expenses');
$payments = readData('payments');
$inventory = readData('inventory');
$dealItems = readData('deal_items');
$settings = getSettings();
$reservationPipeline = getReservationPipelineMetrics($inventory);
$otherProductInventoryCount = 0;
$otherProductCostCents = 0;
$otherProductPotentialProfitCents = 0;
foreach ($inventory as $unit) {
    if (($unit['item_category'] ?? '') !== 'other' || !in_array($unit['status'] ?? 'available', ['available', 'reserved', 'repair'], true)) {
        continue;
    }
    $unitCost = calculateTotalCostBasis((int)($unit['purchase_price_cents'] ?? 0), (int)($unit['additional_expenses_cents'] ?? 0));
    $otherProductInventoryCount++;
    $otherProductCostCents += $unitCost;
    $otherProductPotentialProfitCents += (int)($unit['asking_price_cents'] ?? $unitCost) - $unitCost;
}

$itemsByTx = [];
foreach ($dealItems as $item) {
    $itemsByTx[$item['transaction_id'] ?? ''][] = $item;
}

$monthTransactions = array_values(array_filter($transactions, static function (array $tx) use ($selectedMonth): bool {
    return substr((string)($tx['date'] ?? ''), 0, 7) === $selectedMonth;
}));

$monthExpenses = array_values(array_filter($expenses, static function (array $exp) use ($selectedMonth): bool {
    return substr((string)($exp['date'] ?? ''), 0, 7) === $selectedMonth;
}));

$monthPayments = array_values(array_filter($payments, static function (array $pay) use ($selectedMonth): bool {
    return substr((string)($pay['date'] ?? ''), 0, 7) === $selectedMonth;
}));

$purchasesCount = 0;
$purchasesSpendCents = 0;
$salesCount = 0;
$tradeInCount = 0;
$otherIncomeCount = 0;
$otherIncomeCents = 0;
$incomingTradePotentialCents = 0;
$grossRevenueCents = 0;
$cogsCents = 0;
$sellingExpCents = 0;
$realizedNetProfitCents = 0;

foreach ($monthTransactions as $tx) {
    $type = $tx['type'] ?? '';
    if ($type === 'purchase') {
        $purchasesCount++;
        $purchasesSpendCents += (int)($tx['total_amount_cents'] ?? 0);
    } elseif ($type === 'sale') {
        $salesCount++;
        $grossRevenueCents += (int)($tx['sale_value_cents'] ?? 0);
        $cogsCents += (int)($tx['cost_basis_cents'] ?? 0);
        $sellingExpCents += (int)($tx['selling_expenses_cents'] ?? 0);
        $realizedNetProfitCents += (int)($tx['net_profit_cents'] ?? 0);
    } elseif ($type === 'trade_in') {
        $tradeInCount++;
        $incomingTradePotentialCents += (int)($tx['incoming_potential_profit_cents'] ?? 0);
        $grossRevenueCents += (int)($tx['sale_value_cents'] ?? 0);
        $cogsCents += (int)($tx['cost_basis_cents'] ?? 0);
        $sellingExpCents += (int)($tx['selling_expenses_cents'] ?? 0);
        $realizedNetProfitCents += (int)($tx['net_profit_cents'] ?? 0);
    } elseif (in_array($type, ['forfeited_deposit', 'convenience_fee'], true)) {
        $otherIncomeCount++;
        $otherIncomeCents += (int)($tx['sale_value_cents'] ?? 0);
        $grossRevenueCents += (int)($tx['sale_value_cents'] ?? 0);
        $realizedNetProfitCents += (int)($tx['net_profit_cents'] ?? 0);
    }
}

$capitalizedExpCents = 0;
$overheadExpCents = 0;
foreach ($monthExpenses as $exp) {
    $amt = (int)($exp['amount_cents'] ?? 0);
    if (!empty($exp['capitalized'])) {
        $capitalizedExpCents += $amt;
    } else {
        $overheadExpCents += $amt;
    }
}

$cashInCents = 0;
$cashOutCents = 0;
foreach ($monthPayments as $pay) {
    $amt = (int)($pay['amount_cents'] ?? 0);
    if (($pay['direction'] ?? '') === 'in') {
        $cashInCents += $amt;
    } elseif (($pay['direction'] ?? '') === 'out') {
        $cashOutCents += $amt;
    }
}

$monthLabel = date('F Y', strtotime($selectedMonth . '-01'));
?>

<div class="apple-card p-3 mb-4 no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <form method="get" action="index.php" class="d-flex align-items-center gap-2 flex-wrap w-100 w-md-auto">
            <input type="hidden" name="page" value="reports">
            <label class="small fw-medium text-secondary mb-0 me-2">Statement Month:</label>
            <input type="month" name="month" class="form-control form-control-sm apple-input flex-fill" value="<?= e($selectedMonth) ?>" style="min-width: 150px;">
            <button type="submit" class="btn btn-apple-primary btn-sm w-100 w-md-auto">
                <i data-lucide="refresh-cw" class="icon-sm"></i>
                <span>Generate</span>
            </button>
        </form>

        <div class="d-flex flex-wrap gap-2">
            <a href="actions/export_action.php?type=inventory" class="btn btn-apple-secondary btn-sm">
                <i data-lucide="download" class="icon-sm"></i>
                <span>Inventory CSV</span>
            </a>
            <a href="actions/export_action.php?type=transactions&month=<?= e(urlencode($selectedMonth)) ?>" class="btn btn-apple-secondary btn-sm">
                <i data-lucide="download" class="icon-sm"></i>
                <span>Month Deals CSV</span>
            </a>
            <a href="actions/export_action.php?type=expenses&month=<?= e(urlencode($selectedMonth)) ?>" class="btn btn-apple-secondary btn-sm">
                <i data-lucide="download" class="icon-sm"></i>
                <span>Month Expenses CSV</span>
            </a>
            <a href="actions/export_action.php?type=monthly_summary" class="btn btn-apple-secondary btn-sm">
                <i data-lucide="file-spreadsheet" class="icon-sm"></i>
                <span>All Months P&L CSV</span>
            </a>
            <a href="actions/export_action.php?type=reservations" class="btn btn-apple-secondary btn-sm">
                <i data-lucide="calendar-clock" class="icon-sm"></i>
                <span>Reservation Pipeline CSV</span>
            </a>
            <button type="button" onclick="window.print()" class="btn btn-apple-primary btn-sm">
                <i data-lucide="printer" class="icon-sm"></i>
                <span>Export / Print PDF</span>
            </button>
        </div>
    </div>
</div>

<div class="apple-card p-4 mb-4 printable-report">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
        <div>
            <span class="badge-apple mb-2">Monthly Performance Statement</span>
            <h2 class="h4 fw-bold mb-1"><?= e($settings['business_name']) ?> — <?= e($monthLabel) ?></h2>
            <p class="small text-secondary mb-0">Generated on <?= e(date('F d, Y g:i A')) ?> from local TXT ledger</p>
        </div>
        <div class="text-end">
            <div class="small text-secondary">Active Stock Valuation</div>
            <div class="fw-bold"><?= e(formatMoney(calculateInventoryCapital($inventory))) ?></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="spec-box">
                <div class="spec-label">Sales, Swaps & Other Income</div>
                <div class="spec-val fw-bold"><?= e(formatMoney($grossRevenueCents)) ?></div>
                <div class="small text-secondary"><?= e((string)$salesCount) ?> sales, <?= e((string)$tradeInCount) ?> swaps, <?= e((string)$otherIncomeCount) ?> deposits / fees</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="spec-box">
                <div class="spec-label">Cost of Units Sold</div>
                <div class="spec-val"><?= e(formatMoney($cogsCents)) ?></div>
                <div class="small text-secondary">Selling exp: <?= e(formatMoney($sellingExpCents)) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="spec-box">
                <div class="spec-label">Realized Deal Profit</div>
                <div class="spec-val fw-bold <?= $realizedNetProfitCents >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= e(formatMoney($realizedNetProfitCents)) ?>
                </div>
                <div class="small text-secondary">ROI: <?= e((string)calculateRoi($realizedNetProfitCents, $cogsCents)) ?>%</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="spec-box">
                <div class="spec-label">Net Cash Flow</div>
                <div class="spec-val fw-bold <?= ($cashInCents - $cashOutCents) >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= e(formatMoney($cashInCents - $cashOutCents)) ?>
                </div>
                <div class="small text-secondary">In: <?= e(formatMoney($cashInCents)) ?> | Out: <?= e(formatMoney($cashOutCents)) ?></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12">
            <h3 class="section-title mb-1">Inventory Pipeline · Live Snapshot</h3>
            <p class="section-subtitle mb-2">Reservation and other-product upside are potential only; they are not realized sales or profit.</p>
        </div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Active Units</div><div class="spec-val"><?= e((string)$reservationPipeline['count']) ?></div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Agreed Value</div><div class="spec-val"><?= e(formatMoney($reservationPipeline['agreed_value_cents'])) ?></div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Deposits Held</div><div class="spec-val"><?= e(formatMoney($reservationPipeline['deposits_held_cents'])) ?></div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Balance Due</div><div class="spec-val"><?= e(formatMoney($reservationPipeline['balance_due_cents'])) ?></div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Reserved Cost</div><div class="spec-val"><?= e(formatMoney($reservationPipeline['unit_cost_cents'])) ?></div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Potential Profit</div><div class="spec-val <?= $reservationPipeline['potential_profit_cents'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= e(formatMoney($reservationPipeline['potential_profit_cents'])) ?></div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Trade-In Upside</div><div class="spec-val <?= $incomingTradePotentialCents >= 0 ? 'text-success' : 'text-danger' ?>"><?= e(formatMoney($incomingTradePotentialCents)) ?></div><div class="small text-secondary">Unrealized incoming resale</div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Other Product Units</div><div class="spec-val"><?= e((string)$otherProductInventoryCount) ?></div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Other Product Cost</div><div class="spec-val"><?= e(formatMoney($otherProductCostCents)) ?></div></div></div>
        <div class="col-6 col-md-2"><div class="spec-box"><div class="spec-label">Other Product Upside</div><div class="spec-val <?= $otherProductPotentialProfitCents >= 0 ? 'text-success' : 'text-danger' ?>"><?= e(formatMoney($otherProductPotentialProfitCents)) ?></div></div></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-md-6">
            <h3 class="section-title mb-2">Profit & Loss Summary</h3>
            <table class="table apple-table table-sm mb-0">
                <tbody>
                    <tr>
                        <td>Sales & Trade-In Outgoing Revenue</td>
                        <td class="text-end fw-medium"><?= e(formatMoney($grossRevenueCents - $otherIncomeCents)) ?></td>
                    </tr>
                    <tr>
                        <td>Forfeited Deposits & Unit-Change Fees</td>
                        <td class="text-end fw-medium"><?= e(formatMoney($otherIncomeCents)) ?></td>
                    </tr>
                    <tr>
                        <td>Less: Cost Basis of Units Sold</td>
                        <td class="text-end text-danger">-<?= e(formatMoney($cogsCents)) ?></td>
                    </tr>
                    <tr>
                        <td>Less: Direct Selling Expenses</td>
                        <td class="text-end text-danger">-<?= e(formatMoney($sellingExpCents)) ?></td>
                    </tr>
                    <tr class="fw-bold">
                        <td>Gross Deal Net Profit</td>
                        <td class="text-end <?= $realizedNetProfitCents >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= e(formatMoney($realizedNetProfitCents)) ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Operating & Overhead Expenses (Non-Capitalized)</td>
                        <td class="text-end text-danger">-<?= e(formatMoney($overheadExpCents)) ?></td>
                    </tr>
                    <tr class="fw-bold table-light">
                        <td>Net Operating Income (After Overhead)</td>
                        <?php $netOperatingCents = $realizedNetProfitCents - max(0, $overheadExpCents - $sellingExpCents); ?>
                        <td class="text-end <?= $netOperatingCents >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= e(formatMoney($netOperatingCents)) ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="col-12 col-md-6">
            <h3 class="section-title mb-2">Acquisition & Expense Activity</h3>
            <table class="table apple-table table-sm mb-0">
                <tbody>
                    <tr>
                        <td>New Units Purchased (<?= e((string)$purchasesCount) ?> units)</td>
                        <td class="text-end fw-medium"><?= e(formatMoney($purchasesSpendCents)) ?></td>
                    </tr>
                    <tr>
                        <td>Capitalized Refurb & Parts Costs</td>
                        <td class="text-end fw-medium"><?= e(formatMoney($capitalizedExpCents)) ?></td>
                    </tr>
                    <tr>
                        <td>Total Cash Collected (Payments In)</td>
                        <td class="text-end text-success fw-medium">+<?= e(formatMoney($cashInCents)) ?></td>
                    </tr>
                    <tr>
                        <td>Total Cash Disbursed (Payments Out)</td>
                        <td class="text-end text-danger fw-medium">-<?= e(formatMoney($cashOutCents)) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <h3 class="section-title mb-2">Transactions in <?= e($monthLabel) ?></h3>
    <?php if (empty($monthTransactions)): ?>
        <p class="small text-secondary mb-0">No transactions recorded for this month.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table apple-table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Type</th>
                        <th>Device(s)</th>
                        <th>Counterparty</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Net Profit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monthTransactions as $tx): ?>
                        <?php
                        $items = $itemsByTx[$tx['id'] ?? ''] ?? [];
                        $labels = array_map(static fn(array $i): string => (string)($i['device_label'] ?? ''), $items);
                        if (empty($labels) && !empty($tx['device_label'])) {
                            $labels[] = (string)$tx['device_label'];
                        }
                        ?>
                        <tr>
                            <td class="small"><?= e(formatDateDisplay($tx['date'] ?? '')) ?></td>
                            <td class="small font-monospace"><?= e($tx['id'] ?? '') ?></td>
                            <td class="small"><?= e(ucfirst(str_replace('_', '-', (string)($tx['type'] ?? '')))) ?></td>
                            <td class="small fw-medium"><?= e(implode(', ', $labels)) ?></td>
                            <td class="small"><?= e($tx['counterparty_name'] ?? '') ?></td>
                            <td class="text-end small fw-medium"><?= e(formatMoney((int)($tx['total_amount_cents'] ?? 0))) ?></td>
                            <td class="text-end small fw-semibold">
                                <?= ($tx['type'] ?? '') === 'purchase' ? '—' : e(formatMoney((int)($tx['net_profit_cents'] ?? 0))) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>