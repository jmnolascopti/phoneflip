<?php

declare(strict_types=1);

$inventory = readData('inventory');
$transactions = readData('transactions');
$expenses = readData('expenses');
$dealItems = readData('deal_items');
$settings = getSettings();
$currency = $settings['currency_symbol'] ?? '₱';

$phonesById = [];
foreach ($inventory as $p) {
    $phonesById[$p['id'] ?? ''] = $p;
}

$monthsLabels = [];
$monthlyProfitData = [];
$monthlyPurchaseData = [];
$monthlySalesData = [];

for ($i = 11; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-{$i} months"));
    $monthsLabels[] = date('M y', strtotime($ym . '-01'));

    $profitSum = 0;
    $purchaseSum = 0;
    $salesSum = 0;

    foreach ($transactions as $tx) {
        if (substr((string)($tx['date'] ?? ''), 0, 7) !== $ym) {
            continue;
        }
        $tType = $tx['type'] ?? '';
        if ($tType === 'purchase') {
            $purchaseSum += (int)($tx['total_amount_cents'] ?? 0);
        } elseif (in_array($tType, ['sale', 'trade_in', 'forfeited_deposit', 'convenience_fee'], true)) {
            $salesSum += (int)($tx['sale_value_cents'] ?? 0);
            $profitSum += (int)($tx['net_profit_cents'] ?? 0);
        }
    }

    $monthlyProfitData[] = round(fromCents($profitSum), 2);
    $monthlyPurchaseData[] = round(fromCents($purchaseSum), 2);
    $monthlySalesData[] = round(fromCents($salesSum), 2);
}

$profitByBrandCents = [];
$profitByModelCents = [];
$unitsSoldByBrand = [];

$outgoingItemsByTx = [];
foreach ($dealItems as $item) {
    if (($item['direction'] ?? '') === 'out') {
        $outgoingItemsByTx[$item['transaction_id'] ?? ''] = $item;
    }
}

$totalRevenueCents = 0;
$totalCogsCents = 0;
$totalProfitCents = 0;
$closedDealsCount = 0;
$otherIncomeCount = 0;

foreach ($transactions as $tx) {
    $tType = $tx['type'] ?? '';
    if (!in_array($tType, ['sale', 'trade_in', 'forfeited_deposit', 'convenience_fee'], true)) {
        continue;
    }

    if ($tType === 'sale' || $tType === 'trade_in') {
        $closedDealsCount++;
    } else {
        $otherIncomeCount++;
    }
    $totalRevenueCents += (int)($tx['sale_value_cents'] ?? 0);
    $totalCogsCents += (int)($tx['cost_basis_cents'] ?? 0);
    $profitCents = (int)($tx['net_profit_cents'] ?? 0);
    $totalProfitCents += $profitCents;

    $outItem = $outgoingItemsByTx[$tx['id'] ?? ''] ?? null;
    if ($outItem !== null) {
        $phone = $phonesById[$outItem['phone_id'] ?? ''] ?? null;
        $brandName = $phone['brand'] ?? 'Other';
        $modelName = displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? ($outItem['device_label'] ?? 'Unknown'));

        $profitByBrandCents[$brandName] = ($profitByBrandCents[$brandName] ?? 0) + $profitCents;
        $profitByModelCents[$modelName] = ($profitByModelCents[$modelName] ?? 0) + $profitCents;
        $unitsSoldByBrand[$brandName] = ($unitsSoldByBrand[$brandName] ?? 0) + 1;
    }
}

arsort($profitByBrandCents);
arsort($profitByModelCents);
$topModelsCents = array_slice($profitByModelCents, 0, 8, true);

$expenseByCategoryCents = [];
foreach ($expenses as $exp) {
    $cat = (string)($exp['category'] ?? 'General Overhead');
    $expenseByCategoryCents[$cat] = ($expenseByCategoryCents[$cat] ?? 0) + (int)($exp['amount_cents'] ?? 0);
}
arsort($expenseByCategoryCents);

$inventoryByBrandCount = [];
foreach ($inventory as $p) {
    if (in_array($p['status'] ?? 'available', ['available', 'reserved', 'repair'], true)) {
        $b = (string)($p['brand'] ?? 'Other');
        $inventoryByBrandCount[$b] = ($inventoryByBrandCount[$b] ?? 0) + 1;
    }
}
arsort($inventoryByBrandCount);

$overallRoi = calculateRoi($totalProfitCents, $totalCogsCents);
$overallMargin = calculateProfitMargin($totalProfitCents, $totalRevenueCents);

$analyticsPayload = [
    'currency'        => $currency,
    'months'          => $monthsLabels,
    'monthlyProfit'   => $monthlyProfitData,
    'monthlyPurchase' => $monthlyPurchaseData,
    'monthlySales'    => $monthlySalesData,
    'brandLabels'     => array_keys($profitByBrandCents),
    'brandProfits'    => array_map(static fn(int $c): float => round(fromCents($c), 2), array_values($profitByBrandCents)),
    'modelLabels'     => array_keys($topModelsCents),
    'modelProfits'    => array_map(static fn(int $c): float => round(fromCents($c), 2), array_values($topModelsCents)),
    'expenseLabels'   => array_keys($expenseByCategoryCents),
    'expenseValues'   => array_map(static fn(int $c): float => round(fromCents($c), 2), array_values($expenseByCategoryCents)),
    'invBrandLabels'  => array_keys($inventoryByBrandCount),
    'invBrandCounts'  => array_values($inventoryByBrandCount),
];
?>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Lifetime Revenue</span>
                <span class="kpi-icon bg-primary-subtle text-primary"><i data-lucide="dollar-sign"></i></span>
            </div>
            <div class="kpi-value"><?= e(formatMoney($totalRevenueCents)) ?></div>
            <div class="kpi-meta"><?= e((string)$closedDealsCount) ?> sales & trade-ins · <?= e((string)$otherIncomeCount) ?> retained deposits / fees</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Lifetime Net Profit</span>
                <span class="kpi-icon bg-success-subtle text-success"><i data-lucide="trending-up"></i></span>
            </div>
            <div class="kpi-value"><?= e(formatMoney($totalProfitCents)) ?></div>
            <div class="kpi-meta">Cost of units sold: <?= e(formatMoney($totalCogsCents)) ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Portfolio Realized ROI</span>
                <span class="kpi-icon bg-info-subtle text-info"><i data-lucide="percent"></i></span>
            </div>
            <div class="kpi-value"><?= e((string)$overallRoi) ?>%</div>
            <div class="kpi-meta">Return on invested cost basis</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Net Profit Margin</span>
                <span class="kpi-icon bg-warning-subtle text-warning"><i data-lucide="pie-chart"></i></span>
            </div>
            <div class="kpi-value"><?= e((string)$overallMargin) ?>%</div>
            <div class="kpi-meta">Net profit share of revenue</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-0">Monthly Net Profit (12 Months)</h2>
            <p class="section-subtitle mb-3">Realized net profit per calendar month</p>
            <div class="chart-container">
                <canvas id="analyticsMonthlyProfitChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-0">Purchases vs. Sales Volume</h2>
            <p class="section-subtitle mb-3">Monthly acquisition outlay compared to sales, trade-ins, deposits, and fees</p>
            <div class="chart-container">
                <canvas id="analyticsPurchaseVsSalesChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-0">Realized Profit per Brand</h2>
            <p class="section-subtitle mb-3">Total net profit grouped by manufacturer</p>
            <div class="chart-container">
                <canvas id="analyticsProfitBrandChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-0">Top Models by Profit</h2>
            <p class="section-subtitle mb-3">Highest earning device models</p>
            <div class="chart-container">
                <canvas id="analyticsProfitModelChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-0">Expense Breakdown</h2>
            <p class="section-subtitle mb-3">Spend distribution across expense categories</p>
            <div class="chart-container">
                <canvas id="analyticsExpenseChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-0">Active Inventory Distribution</h2>
            <p class="section-subtitle mb-3">Unsold stock count by manufacturer</p>
            <div class="chart-container">
                <canvas id="analyticsInventoryBrandChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script id="analyticsChartData" type="application/json"><?= json_encode($analyticsPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>