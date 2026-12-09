<?php

declare(strict_types=1);

$metrics = getDashboardMetrics();
$inventory = readData('inventory');
$transactions = readData('transactions');
$settings = getSettings();

$recentInventory = array_slice(array_reverse($inventory), 0, 5);
$recentTransactions = array_slice(array_reverse($transactions), 0, 5);

$monthsLabels = [];
$monthlyProfitSeries = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-{$i} months"));
    $monthsLabels[] = date('M Y', strtotime($ym . '-01'));
    $sum = 0;
    foreach ($transactions as $tx) {
        if (substr((string)($tx['date'] ?? ''), 0, 7) === $ym) {
            $sum += (int)($tx['net_profit_cents'] ?? 0);
        }
    }
    $monthlyProfitSeries[] = round($sum / 100, 2);
}

$statusCounts = [
    'Available' => 0,
    'Reserved'  => 0,
    'In Repair' => 0,
    'Sold'      => 0,
];
foreach ($inventory as $item) {
    $st = $item['status'] ?? 'available';
    if ($st === 'available') {
        $statusCounts['Available']++;
    } elseif ($st === 'reserved') {
        $statusCounts['Reserved']++;
    } elseif ($st === 'repair') {
        $statusCounts['In Repair']++;
    } elseif ($st === 'sold') {
        $statusCounts['Sold']++;
    }
}

$chartPayload = [
    'months'       => $monthsLabels,
    'profits'      => $monthlyProfitSeries,
    'statusLabels' => array_keys($statusCounts),
    'statusValues' => array_values($statusCounts),
    'currency'     => $settings['currency_symbol'],
];
?>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Active Inventory</span>
                <span class="kpi-icon bg-primary-subtle text-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="24" height="24">
                        <defs>
                            <linearGradient id="phoneFlipGradient" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#0071e3"/>
                                <stop offset="100%" stop-color="#3b99fc"/>
                            </linearGradient>
                        </defs>
                        <rect width="64" height="64" rx="16" fill="url(#phoneFlipGradient)"/>
                        <rect x="24" y="15" width="16" height="31" rx="3.5" fill="none" stroke="#fff" stroke-width="3"/>
                        <path d="M28 19h8M30 41h4" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                        <path d="M15 25a18 18 0 0 1 30-10" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                        <path d="M41 9l5 6-7 2" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M49 39a18 18 0 0 1-30 10" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                        <path d="M23 55l-5-6 7-2" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            </div>
            <div class="kpi-value"><?= e((string)$metrics['active_inventory_count']) ?> <span class="kpi-unit">units</span></div>
            <div class="kpi-meta">Available <?= e((string)$statusCounts['Available']) ?> · Reserved <?= e((string)$statusCounts['Reserved']) ?> · Repair <?= e((string)$statusCounts['In Repair']) ?> · Est. Value <?= e(formatMoney($metrics['estimated_value_cents'])) ?></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Invested Capital</span>
                <span class="kpi-icon bg-info-subtle text-info">
                    <i data-lucide="wallet"></i>
                </span>
            </div>
            <div class="kpi-value"><?= e(formatMoney($metrics['invested_capital_cents'])) ?></div>
            <div class="kpi-meta">Active cost basis tied up</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Floating Reservations</span>
                <span class="kpi-icon bg-warning-subtle text-warning"><i data-lucide="calendar-clock"></i></span>
            </div>
            <div class="kpi-value"><?= e((string)$metrics['active_reservations_count']) ?> <span class="kpi-unit">units</span></div>
            <div class="kpi-meta">Held <?= e(formatMoney($metrics['reservation_deposits_held_cents'])) ?> · Due <?= e(formatMoney($metrics['reservation_balance_due_cents'])) ?></div>
            <div class="kpi-meta">Potential profit <?= e(formatMoney($metrics['reservation_potential_profit_cents'])) ?>, not realized</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Other Products</span>
                <span class="kpi-icon bg-info-subtle text-info"><i data-lucide="package"></i></span>
            </div>
            <div class="kpi-value"><?= e((string)$metrics['other_product_count']) ?> <span class="kpi-unit">units</span></div>
            <div class="kpi-meta">Cost <?= e(formatMoney($metrics['other_product_cost_cents'])) ?></div>
            <div class="kpi-meta">Potential profit <?= e(formatMoney($metrics['other_product_potential_profit_cents'])) ?>, not realized</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Realized Profit</span>
                <span class="kpi-icon bg-success-subtle text-success">
                    <i data-lucide="trending-up"></i>
                </span>
            </div>
            <div class="kpi-value"><?= e(formatMoney($metrics['realized_profit_cents'])) ?></div>
            <div class="kpi-meta">Avg/Unit: <?= e(formatMoney($metrics['avg_profit_per_phone_cents'])) ?></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Pending Settlements</span>
                <span class="kpi-icon bg-warning-subtle text-warning">
                    <i data-lucide="clock"></i>
                </span>
            </div>
            <div class="kpi-value"><?= e(formatMoney($metrics['pending_settlements_cents'])) ?></div>
            <div class="kpi-meta">Net Cash Flow: <?= e(formatMoney($metrics['net_cash_flow_cents'])) ?></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="apple-card metric-strip">
            <div>
                <div class="kpi-label">Estimated Inventory Value</div>
                <div class="h5 fw-semibold mb-0 mt-1"><?= e(formatMoney($metrics['estimated_value_cents'])) ?></div>
            </div>
            <i data-lucide="layers" class="text-secondary"></i>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="apple-card metric-strip">
            <div>
                <div class="kpi-label">Monthly Revenue (<?= e(date('M Y')) ?>)</div>
                <div class="h5 fw-semibold mb-0 mt-1"><?= e(formatMoney($metrics['monthly_revenue_cents'])) ?></div>
            </div>
            <i data-lucide="arrow-up-right" class="text-success"></i>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="apple-card metric-strip">
            <div>
                <div class="kpi-label">Monthly Expenses (<?= e(date('M Y')) ?>)</div>
                <div class="h5 fw-semibold mb-0 mt-1"><?= e(formatMoney($metrics['monthly_expenses_cents'])) ?></div>
            </div>
            <i data-lucide="arrow-down-right" class="text-danger"></i>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="apple-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="section-title mb-0">Monthly Realized Profit</h2>
                    <p class="section-subtitle mb-0">6-month profit trajectory from closed deals</p>
                </div>
                <span class="badge-apple">TXT Live Data</span>
            </div>
            <div class="chart-container">
                <canvas id="dashboardProfitChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="apple-card p-4 h-100">
            <div class="mb-3">
                <h2 class="section-title mb-0">Inventory Distribution</h2>
                <p class="section-subtitle mb-0">Units by current lifecycle status</p>
            </div>
            <div class="chart-container chart-container-sm">
                <canvas id="dashboardStatusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="apple-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Recent Units</h2>
                <a href="index.php?page=inventory" class="link-apple">View All</a>
            </div>
            <?php if (empty($recentInventory)): ?>
                <div class="empty-block">
                    <p class="mb-2 text-secondary">No phones recorded in inventory yet.</p>
                    <a href="index.php?page=inventory" class="btn btn-apple-secondary btn-sm">Add First Unit</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Device</th>
                                <th>Cost Basis</th>
                                <th>Asking</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentInventory as $phone): ?>
                                <?php
                                $cost = calculateTotalCostBasis(
                                    (int)($phone['purchase_price_cents'] ?? 0),
                                    (int)($phone['additional_expenses_cents'] ?? 0)
                                );
                                ?>
                                <tr>
                                    <td>
                                        <div class="small text-secondary text-uppercase fw-semibold"><?= e($phone['brand'] ?? '') ?></div>
                                        <div class="fw-medium"><?= e(displayModelName($phone['brand'] ?? '', $phone['model'] ?? '')) ?></div>
                                        <?php if (($phone['item_category'] ?? 'phone') !== 'other'): ?>
                                            <?php $phoneSpecs = formatSpecsGb($phone['ram'] ?? '', $phone['storage'] ?? ''); ?>
                                            <?php if ($phoneSpecs !== '—'): ?>
                                                <div class="small text-secondary"><?= e($phoneSpecs) ?></div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(formatMoney($cost)) ?></td>
                                    <td><?= e(formatMoney((int)($phone['asking_price_cents'] ?? 0))) ?></td>
                                    <td><span class="status-pill-badge"><?= e(ucfirst((string)($phone['status'] ?? 'available'))) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="apple-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Recent Transactions</h2>
                <a href="index.php?page=transactions" class="link-apple">View All</a>
            </div>
            <?php if (empty($recentTransactions)): ?>
                <div class="empty-block">
                    <p class="mb-2 text-secondary">No purchases, sales, or trade-ins logged yet.</p>
                    <a href="index.php?page=purchases" class="btn btn-apple-secondary btn-sm">Log Purchase</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Profit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTransactions as $tx): ?>
                                <tr>
                                    <td><?= e(formatDateDisplay($tx['date'] ?? '')) ?></td>
                                    <td><span class="status-pill-badge"><?= e(ucfirst(str_replace('_', '-', (string)($tx['type'] ?? '')))) ?></span></td>
                                    <td><?= e(formatMoney((int)($tx['total_amount_cents'] ?? 0))) ?></td>
                                    <td><?= e(formatMoney((int)($tx['net_profit_cents'] ?? 0))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script id="dashboardChartData" type="application/json"><?= json_encode($chartPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>