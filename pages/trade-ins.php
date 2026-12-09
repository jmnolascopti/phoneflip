<?php

declare(strict_types=1);

$inventory = readData('inventory');
$brands = readData('brands');
$transactions = readData('transactions');
$dealItems = readData('deal_items');
$settings = getSettings();

$tradablePhones = array_values(array_filter($inventory, static function (array $p): bool {
    return in_array($p['status'] ?? 'available', ['available', 'reserved'], true);
}));

$tradeIns = array_values(array_filter($transactions, static fn(array $tx): bool => ($tx['type'] ?? '') === 'trade_in'));
$tradeIns = array_reverse($tradeIns);

$itemsByTx = [];
foreach ($dealItems as $item) {
    $itemsByTx[$item['transaction_id'] ?? ''][] = $item;
}
?>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="apple-card p-4">
            <div class="mb-3">
                <h2 class="section-title mb-0">Record Trade-In / Swap</h2>
                <p class="section-subtitle mb-0">Incoming phones and other products are added to inventory at their agreed trade value when selected.</p>
            </div>

            <?php if (empty($tradablePhones)): ?>
                <div class="empty-block">
                            <p class="text-secondary mb-2">You need at least one available inventory item to execute a trade-in.</p>
                    <a href="index.php?page=purchases" class="btn btn-apple-primary btn-sm">Add Stock First</a>
                </div>
            <?php else: ?>
                <form method="post" action="actions/transaction_action.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="create_trade_in">

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Deal Date *</label>
                            <input type="date" name="date" class="form-control apple-input" value="<?= e(formatDateInputValue(date('Y-m-d'))) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Customer Name</label>
                            <input type="text" name="counterparty_name" class="form-control apple-input" placeholder="Swap Customer">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Contact</label>
                            <input type="text" name="counterparty_contact" class="form-control apple-input" placeholder="Phone or social handle">
                        </div>

                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-12">
                            <span class="badge-apple">1. Outgoing Inventory Item</span>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label small fw-medium">Select Outgoing Item *</label>
                            <select name="outgoing_phone_id" id="tradeOutgoingSelect" class="form-select apple-input" required>
                                <option value="">Choose outgoing item...</option>
                                <?php foreach ($tradablePhones as $p): ?>
                                    <?php
                                    $costBasis = calculateTotalCostBasis(
                                        (int)($p['purchase_price_cents'] ?? 0),
                                        (int)($p['additional_expenses_cents'] ?? 0)
                                    );
                                    $asking = (int)($p['asking_price_cents'] ?? 0);
                                    $isOtherProduct = ($p['item_category'] ?? 'phone') === 'other';
                                    $label = $isOtherProduct
                                        ? (string)($p['model'] ?? '')
                                        : displayDeviceName($p['brand'] ?? '', $p['model'] ?? '') . ' (' . formatSpecsGb('', $p['storage'] ?? '') . ')';
                                    $typeLabel = $isOtherProduct ? 'Other Product' : 'Phone';
                                    ?>
                                    <option value="<?= e($p['id']) ?>"
                                            data-category="<?= e($typeLabel) ?>"
                                            data-cost="<?= e((string)fromCents($costBasis)) ?>"
                                            data-asking="<?= e((string)fromCents($asking)) ?>">
                                        [<?= e($typeLabel) ?>] <?= e($label) ?> — Cost: <?= e(formatMoney($costBasis)) ?> | Ask: <?= e(formatMoney($asking)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Outgoing Agreed Value *</label>
                            <input type="number" step="0.01" min="0" name="outgoing_agreed_value" id="tradeOutgoingValue" class="form-control apple-input" placeholder="0.00" required>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-12 d-flex justify-content-between align-items-center">
                            <span class="badge-apple">2. Incoming Trade-In Items</span>
                            <button type="button" class="btn btn-apple-secondary btn-sm" id="addIncomingTradeRowBtn">
                                <i data-lucide="plus" class="icon-sm"></i>
                                <span>Add Item</span>
                            </button>
                        </div>

                        <div id="incomingTradeUnitsContainer" class="col-12">
                            <div class="spec-box mb-2 trade-in-unit-row">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <label class="form-label small fw-medium mb-0">Item Type</label>
                                    <button type="button" class="btn btn-apple-secondary btn-sm js-remove-trade-row" aria-label="Remove trade-in item">
                                        <i data-lucide="trash-2" class="icon-sm"></i>
                                        <span>Remove</span>
                                    </button>
                                </div>
                                <select name="in_item_type[]" class="form-select form-select-sm apple-input js-trade-item-type mb-2" aria-label="Incoming item type">
                                    <option value="phone">Phone</option>
                                    <option value="other">Other Product</option>
                                </select>
                                <div class="row g-2">
                                    <div class="col-md-4 js-trade-phone-fields">
                                        <label class="form-label small fw-medium">Brand *</label>
                                        <select name="in_brand[]" class="form-select form-select-sm apple-input" data-required="true" required>
                                            <option value="">Brand</option>
                                            <?php foreach ($brands as $b): ?>
                                                <option value="<?= e($b['name'] ?? '') ?>"><?= e($b['name'] ?? '') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 js-trade-phone-fields">
                                        <label class="form-label small fw-medium">Model *</label>
                                        <input type="text" name="in_model[]" class="form-control form-control-sm apple-input" placeholder="iPhone 13" data-required="true" required>
                                    </div>
                                    <div class="col-md-4 js-trade-other-fields d-none">
                                        <label class="form-label small fw-medium">Product Name *</label>
                                        <input type="text" name="in_custom_name[]" class="form-control form-control-sm apple-input" placeholder="Apple Watch" data-required="true">
                                    </div>
                                    <div class="col-md-4 js-trade-other-fields d-none">
                                        <label class="form-label small fw-medium">Inventory</label>
                                        <select name="in_log_to_inventory[]" class="form-select form-select-sm apple-input">
                                            <option value="1" selected>Add to Other Products inventory</option>
                                            <option value="0">Trade record only</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 js-trade-phone-fields">
                                        <label class="form-label small fw-medium">Storage</label>
                                        <div class="input-group input-group-sm apple-input-group">
                                            <input type="number" name="in_storage[]" class="form-control apple-input" min="8" max="4096" step="1" placeholder="128">
                                            <span class="input-group-text">GB</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-medium">Color</label>
                                        <input type="text" name="in_color[]" class="form-control form-control-sm apple-input" placeholder="Midnight">
                                    </div>
                                    <div class="col-md-3 js-trade-phone-fields">
                                        <label class="form-label small fw-medium">IMEI</label>
                                        <input type="text" name="in_imei[]" class="form-control form-control-sm apple-input" placeholder="IMEI">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-medium">Defects / Issues</label>
                                        <input type="text" name="in_defects[]" class="form-control form-control-sm apple-input" placeholder="Cracks, faulty buttons, none...">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-medium">Inclusions</label>
                                        <input type="text" name="in_accessories[]" class="form-control form-control-sm apple-input" placeholder="Box, charger, strap...">
                                    </div>
                                    <div class="col-md-2 js-trade-phone-fields">
                                        <label class="form-label small fw-medium">Battery %</label>
                                        <input type="number" name="in_battery_health[]" class="form-control form-control-sm apple-input" value="90" min="0" max="100">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-medium">Condition</label>
                                        <select name="in_condition[]" class="form-select form-select-sm apple-input">
                                            <option value="Mint">Mint</option>
                                            <option value="Excellent" selected>Excellent</option>
                                            <option value="Good">Good</option>
                                            <option value="Fair">Fair</option>
                                            <option value="Defective">Defective</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-medium">Trade Value *</label>
                                        <input type="number" step="0.01" min="0" name="in_agreed_value[]" class="form-control form-control-sm apple-input js-trade-in-val" placeholder="0.00" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-medium">Resale Asking</label>
                                        <input type="number" step="0.01" min="0" name="in_asking_price[]" class="form-control form-control-sm apple-input js-trade-in-asking" placeholder="0.00">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="spec-box d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="spec-label d-block">Agreed Cash Difference</span>
                                    <span class="spec-val" id="tradeCashDiffLabel" data-currency="<?= e($settings['currency_symbol']) ?>">Even Swap (<?= e($settings['currency_symbol']) ?>0.00)</span>
                                </div>
                                <div>
                                    <span class="spec-label d-block">Outgoing Realized Profit</span>
                                    <span class="spec-val" id="tradeProfitLabel" data-currency="<?= e($settings['currency_symbol']) ?>"><?= e($settings['currency_symbol']) ?>0.00</span>
                                </div>
                                <div>
                                    <span class="spec-label d-block">Incoming Expected Profit</span>
                                    <span class="spec-val" id="tradeIncomingProfitLabel" data-currency="<?= e($settings['currency_symbol']) ?>"><?= e($settings['currency_symbol']) ?>0.00</span>
                                </div>
                                <div>
                                    <span class="spec-label d-block">Projected Deal Profit</span>
                                    <span class="spec-val" id="tradeProjectedProfitLabel" data-currency="<?= e($settings['currency_symbol']) ?>"><?= e($settings['currency_symbol']) ?>0.00</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-medium">Actual Cash Settled</label>
                            <input type="number" step="0.01" min="0" name="actual_cash_amount" id="tradeActualCashInput" class="form-control apple-input" value="0.00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-medium">Selling Expenses</label>
                            <input type="number" step="0.01" min="0" name="selling_expenses" id="tradeSellingExpInput" class="form-control apple-input" value="0.00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-medium">Payment Method</label>
                            <select name="payment_method" class="form-select apple-input">
                                <option value="Cash">Cash</option>
                                <option value="GCash">GCash</option>
                                <option value="Maya">Maya</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-medium">Reference #</label>
                            <input type="text" name="payment_reference" class="form-control apple-input" placeholder="Optional ref">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-medium">Trade-In Notes</label>
                            <textarea name="notes" rows="2" class="form-control apple-input" placeholder="Condition verification, cash add details..."></textarea>
                        </div>

                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="btn btn-apple-primary">
                                <i data-lucide="repeat" class="icon-sm"></i>
                                <span>Execute Trade-In</span>
                            </button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="apple-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Trade-In History</h2>
                <span class="badge-apple"><?= e((string)count($tradeIns)) ?> Swaps</span>
            </div>

            <?php if (empty($tradeIns)): ?>
                <div class="empty-block">
                    <p class="text-secondary small mb-0">No trade-in transactions recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach (array_slice($tradeIns, 0, 10) as $tx): ?>
                        <?php
                        $items = $itemsByTx[$tx['id']] ?? [];
                        $outItems = array_filter($items, static fn(array $i): bool => ($i['direction'] ?? '') === 'out');
                        $inItems = array_filter($items, static fn(array $i): bool => ($i['direction'] ?? '') === 'in');
                        $cashDir = (string)($tx['cash_direction'] ?? 'even');
                        $cashDiff = abs((int)($tx['cash_difference_cents'] ?? 0));
                        ?>
                        <div class="spec-box">
                            <div class="d-flex justify-content-between small text-secondary mb-1">
                                <span><?= e(formatDateDisplay($tx['date'] ?? '')) ?></span>
                                <span class="font-monospace"><?= e($tx['id'] ?? '') ?></span>
                            </div>
                            <div class="small mb-1">
                                <span class="text-danger fw-semibold">OUT:</span>
                                <?php foreach ($outItems as $oi): ?>
                                    <span><?= e($oi['device_label'] ?? '') ?> (<?= e(formatMoney((int)($oi['agreed_value_cents'] ?? 0))) ?>)</span>
                                <?php endforeach; ?>
                            </div>
                            <div class="small mb-2">
                                <span class="text-success fw-semibold">IN:</span>
                                <?php foreach ($inItems as $ii): ?>
                                    <span class="d-block ms-3">• <?= e($ii['device_label'] ?? '') ?> (<?= e(formatMoney((int)($ii['agreed_value_cents'] ?? 0))) ?>)</span>
                                    <?php if (!empty($ii['defects'])): ?><span class="d-block ms-4 small text-secondary">Issues: <?= e($ii['defects']) ?></span><?php endif; ?>
                                    <?php if (!empty($ii['accessories'])): ?><span class="d-block ms-4 small text-secondary">Included: <?= e($ii['accessories']) ?></span><?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top pt-2 small">
                                <span>
                                    <?php if ($cashDir === 'in'): ?>
                                        Cash In: <strong class="text-success">+<?= e(formatMoney($cashDiff)) ?></strong>
                                    <?php elseif ($cashDir === 'out'): ?>
                                        Cash Out: <strong class="text-danger">-<?= e(formatMoney($cashDiff)) ?></strong>
                                    <?php else: ?>
                                        <strong>Even Swap</strong>
                                    <?php endif; ?>
                                </span>
                                <span>Outgoing realized: <strong><?= e(formatMoney((int)($tx['net_profit_cents'] ?? 0))) ?></strong></span>
                                <span>Incoming expected: <strong class="<?= (int)($tx['incoming_potential_profit_cents'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>"><?= e(formatMoney((int)($tx['incoming_potential_profit_cents'] ?? 0))) ?></strong></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>