<?php

declare(strict_types=1);

$inventory = readData('inventory');
$priceHistory = readData('price_history');
$settings = getSettings();

$warningDays = (int)($settings['aging_warning_days'] ?? 21);
$criticalDays = (int)($settings['aging_critical_days'] ?? 45);
$defaultTargetRoi = (float)($settings['default_target_roi'] ?? 20);
$currency = $settings['currency_symbol'] ?? '₱';

$activeUnits = array_values(array_filter($inventory, static function (array $p): bool {
    return in_array($p['status'] ?? 'available', ['available', 'reserved', 'repair'], true);
}));

usort($activeUnits, static function (array $a, array $b): int {
    return strcmp((string)($a['purchase_date'] ?? ''), (string)($b['purchase_date'] ?? ''));
});

$recentPriceLogs = array_slice(array_reverse($priceHistory), 0, 20);
?>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-4">
        <div class="apple-card p-4 h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="kpi-icon bg-primary-subtle text-primary"><i data-lucide="calculator"></i></span>
                <div>
                    <h2 class="section-title mb-0">Buy Offer Calculator</h2>
                    <p class="section-subtitle mb-0">Max purchase price for target ROI</p>
                </div>
            </div>
            <div class="row g-2 mt-2">
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Est. Resale Value</label>
                    <input type="number" step="0.01" id="calcBuyResale" class="form-control form-control-sm apple-input" placeholder="35000">
                </div>
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Est. Repair / Parts</label>
                    <input type="number" step="0.01" id="calcBuyRepair" class="form-control form-control-sm apple-input" value="0">
                </div>
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Target ROI (%)</label>
                    <input type="number" step="1" id="calcBuyRoi" class="form-control form-control-sm apple-input" value="<?= e((string)$defaultTargetRoi) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Selling Fees</label>
                    <input type="number" step="0.01" id="calcBuyFees" class="form-control form-control-sm apple-input" value="0">
                </div>
            </div>
            <div class="spec-box mt-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="spec-label">Max Buy Offer</div>
                    <div class="h5 fw-bold text-primary mb-0" id="calcBuyResult"><?= e($currency) ?>0.00</div>
                </div>
                <div class="text-end">
                    <div class="spec-label">Target Profit</div>
                    <div class="small fw-semibold text-success" id="calcBuyProfit"><?= e($currency) ?>0.00</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="apple-card p-4 h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="kpi-icon bg-success-subtle text-success"><i data-lucide="target"></i></span>
                <div>
                    <h2 class="section-title mb-0">Target Profit Calculator</h2>
                    <p class="section-subtitle mb-0">Required asking price for desired net profit</p>
                </div>
            </div>
            <div class="row g-2 mt-2">
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Total Cost Basis</label>
                    <input type="number" step="0.01" id="calcTargetCost" class="form-control form-control-sm apple-input" placeholder="25000">
                </div>
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Desired Net Profit</label>
                    <input type="number" step="0.01" id="calcTargetProfit" class="form-control form-control-sm apple-input" placeholder="4500">
                </div>
                <div class="col-12">
                    <label class="form-label small text-secondary mb-1">Est. Selling / Delivery Expenses</label>
                    <input type="number" step="0.01" id="calcTargetFees" class="form-control form-control-sm apple-input" value="0">
                </div>
            </div>
            <div class="spec-box mt-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="spec-label">Required Listing Price</div>
                    <div class="h5 fw-bold text-success mb-0" id="calcTargetPriceResult"><?= e($currency) ?>0.00</div>
                </div>
                <div class="text-end">
                    <div class="spec-label">Resulting ROI / Margin</div>
                    <div class="small fw-semibold" id="calcTargetRoiResult">0% / 0%</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="apple-card p-4 h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="kpi-icon bg-info-subtle text-info"><i data-lucide="repeat"></i></span>
                <div>
                    <h2 class="section-title mb-0">Trade-In Deal Simulator</h2>
                    <p class="section-subtitle mb-0">Evaluate swap cash add & net deal profit</p>
                </div>
            </div>
            <div class="row g-2 mt-2">
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Your Unit Cost</label>
                    <input type="number" step="0.01" id="calcSwapOutCost" class="form-control form-control-sm apple-input" placeholder="32000">
                </div>
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Your Unit Value</label>
                    <input type="number" step="0.01" id="calcSwapOutVal" class="form-control form-control-sm apple-input" placeholder="38000">
                </div>
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Incoming Trade Val</label>
                    <input type="number" step="0.01" id="calcSwapInVal" class="form-control form-control-sm apple-input" placeholder="22000">
                </div>
                <div class="col-6">
                    <label class="form-label small text-secondary mb-1">Incoming Resale Est.</label>
                    <input type="number" step="0.01" id="calcSwapInResale" class="form-control form-control-sm apple-input" placeholder="26500">
                </div>
            </div>
            <div class="spec-box mt-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="spec-label">Cash Diff (To You)</div>
                    <div class="h5 fw-bold mb-0" id="calcSwapCashResult"><?= e($currency) ?>0.00</div>
                </div>
                <div class="text-end">
                    <div class="spec-label">Total Projected Profit</div>
                    <div class="small fw-semibold text-success" id="calcSwapTotalProfit"><?= e($currency) ?>0.00</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <div class="apple-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="section-title mb-0">Inventory Aging & Repricing Desk</h2>
                    <p class="section-subtitle mb-0">Warning at <?= e((string)$warningDays) ?> days • Critical at <?= e((string)$criticalDays) ?> days</p>
                </div>
                <span class="badge-apple"><?= e((string)count($activeUnits)) ?> Active</span>
            </div>

            <?php if (empty($activeUnits)): ?>
                <div class="empty-block">
                    <p class="text-secondary small mb-0">No active inventory units to track.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Device & Age</th>
                                <th>Cost Basis</th>
                                <th>Current Ask</th>
                                <th>Exp. Profit</th>
                                <th class="text-end">Quick Reprice</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeUnits as $phone): ?>
                                <?php
                                $costBasis = calculateTotalCostBasis(
                                    (int)($phone['purchase_price_cents'] ?? 0),
                                    (int)($phone['additional_expenses_cents'] ?? 0)
                                );
                                $asking = (int)($phone['asking_price_cents'] ?? 0);
                                $minPrice = (int)($phone['min_selling_price_cents'] ?? 0);
                                $expProfit = calculateExpectedProfit($asking, $costBasis);
                                $days = max(0, (int)floor((time() - strtotime((string)($phone['purchase_date'] ?? 'today'))) / 86400));
                                $ageBadge = $days >= $criticalDays ? 'status-repair' : ($days >= $warningDays ? 'status-reserved' : 'status-available');
                                ?>
                                <tr>
                                    <td>
                                        <a href="index.php?page=phone-details&id=<?= e(urlencode((string)$phone['id'])) ?>" class="fw-semibold text-decoration-none text-dark">
                                            <?= e(displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '')) ?>
                                        </a>
                                        <div class="mt-1">
                                            <span class="status-pill-badge <?= e($ageBadge) ?>"><?= e((string)$days) ?> days</span>
                                            <span class="small text-secondary ms-1"><?= e(formatSpecsGb('', $phone['storage'] ?? '')) ?></span>
                                        </div>
                                    </td>
                                    <td class="small fw-medium"><?= e(formatMoney($costBasis)) ?></td>
                                    <td class="fw-semibold"><?= e(formatMoney($asking)) ?></td>
                                    <td>
                                        <span class="small fw-semibold <?= $expProfit >= 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= e(formatMoney($expProfit)) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button"
                                                class="btn btn-apple-secondary btn-sm js-open-reprice"
                                                data-bs-toggle="modal"
                                                data-bs-target="#repriceModal"
                                                data-phone-id="<?= e($phone['id']) ?>"
                                                data-label="<?= e(displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '')) ?>"
                                                data-asking="<?= e((string)fromCents($asking)) ?>"
                                                data-min="<?= e((string)fromCents($minPrice)) ?>">
                                            Adjust Price
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="apple-card p-4">
            <h2 class="section-title mb-1">Global Price History</h2>
            <p class="section-subtitle mb-3">Chronological log from <code>data/price-history.txt</code>.</p>

            <?php if (empty($recentPriceLogs)): ?>
                <div class="empty-block">
                    <p class="text-secondary small mb-0">No price history entries recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($recentPriceLogs as $log): ?>
                        <div class="spec-box d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small fw-semibold"><?= e(displayDeviceName($log['brand'] ?? '', $log['model'] ?? '')) ?></div>
                                <div class="small text-secondary"><?= e($log['reason'] ?? '') ?> • <?= e(formatDateTimeDisplay($log['recorded_at'] ?? 'now')) ?></div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-primary small"><?= e(formatMoney((int)($log['asking_price_cents'] ?? 0))) ?></div>
                                <div class="small text-secondary">Floor: <?= e(formatMoney((int)($log['min_selling_price_cents'] ?? 0))) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="repriceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="actions/price_action.php" class="modal-content apple-modal">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="log_price_update">
            <input type="hidden" name="phone_id" id="repricePhoneIdInput">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Adjust Listing Price</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-medium">Device</label>
                    <input type="text" id="repriceDeviceLabel" class="form-control apple-input" readonly>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-medium">New Asking Price *</label>
                        <input type="number" step="0.01" min="0.01" name="asking_price" id="repriceAskingInput" class="form-control apple-input" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium">Minimum Floor Price</label>
                        <input type="number" step="0.01" min="0" name="min_selling_price" id="repriceMinInput" class="form-control apple-input">
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-medium">Reason for Adjustment</label>
                    <input type="text" name="reason" class="form-control apple-input" placeholder="e.g., 21-day aging markdown, weekend sale">
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-apple-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-apple-primary">Save New Price</button>
            </div>
        </form>
    </div>
</div>