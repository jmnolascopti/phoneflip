<?php

declare(strict_types=1);

$inventory = readData('inventory');
$transactions = readData('transactions');
$dealItems = readData('deal_items');
$settings = getSettings();

$preselectedPhoneId = trim((string)($_GET['phone_id'] ?? ''));

$sellablePhones = array_values(array_filter($inventory, static function (array $p): bool {
    return ($p['status'] ?? 'available') === 'available';
}));

$sales = array_values(array_filter($transactions, static fn(array $tx): bool => ($tx['type'] ?? '') === 'sale'));
$sales = array_reverse($sales);

$itemsByTx = [];
foreach ($dealItems as $item) {
    $itemsByTx[$item['transaction_id'] ?? ''][] = $item;
}
?>

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <div class="apple-card p-4">
            <div class="mb-3">
                <h2 class="section-title mb-0">Record Sale</h2>
                <p class="section-subtitle mb-0">Sell an available phone or other product from inventory.</p>
            </div>

            <?php if (empty($sellablePhones)): ?>
                <div class="empty-block">
                    <p class="text-secondary mb-2">No available inventory items to sell. Manage reservations from the Reservations tab.</p>
                    <a href="index.php?page=purchases" class="btn btn-apple-primary btn-sm">Log a Purchase First</a>
                </div>
            <?php else: ?>
                <form method="post" action="actions/transaction_action.php" class="js-confirm-sale">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="create_sale">

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-medium">Select Available Inventory Item *</label>
                            <select name="phone_id" id="salePhoneSelect" class="form-select apple-input" required>
                                <option value="">Choose unit to sell...</option>
                                <?php foreach ($sellablePhones as $p): ?>
                                    <?php
                                    $costBasis = calculateTotalCostBasis(
                                        (int)($p['purchase_price_cents'] ?? 0),
                                        (int)($p['additional_expenses_cents'] ?? 0)
                                    );
                                    $asking = (int)($p['asking_price_cents'] ?? 0);
                                    $floor = (int)($p['min_selling_price_cents'] ?? 0);
                                    $isOtherProduct = ($p['item_category'] ?? 'phone') === 'other';
                                    $specs = formatSpecsGb($p['ram'] ?? '', $p['storage'] ?? '');
                                    $label = displayDeviceName($p['brand'] ?? '', $p['model'] ?? '') . (!$isOtherProduct && $specs !== '—'
                                        ? ' (' . $specs . ')'
                                        : '');
                                    $itemTypeLabel = $isOtherProduct ? 'Other Product' : 'Phone';
                                    ?>
                                    <option value="<?= e($p['id']) ?>"
                                            data-category="<?= e($itemTypeLabel) ?>"
                                            data-brand="<?= e($p['brand'] ?? '') ?>"
                                            data-model="<?= e($p['model'] ?? '') ?>"
                                            data-ram="<?= e($p['ram'] ?? '') ?>"
                                            data-storage="<?= e($p['storage'] ?? '') ?>"
                                            data-color="<?= e($p['color'] ?? '') ?>"
                                            data-condition="<?= e($p['condition'] ?? '') ?>"
                                            data-imei="<?= e($p['imei'] ?? '') ?>"
                                            data-serial="<?= e($p['serial_number'] ?? '') ?>"
                                            data-cost="<?= e((string)fromCents($costBasis)) ?>"
                                            data-asking="<?= e((string)fromCents($asking)) ?>"
                                            data-floor="<?= e((string)fromCents($floor)) ?>"
                                            data-review-cost="<?= e(formatMoney($costBasis)) ?>"
                                            data-review-asking="<?= e(formatMoney($asking)) ?>"
                                            data-review-floor="<?= e(formatMoney($floor)) ?>"
                                            <?= $preselectedPhoneId === ($p['id'] ?? '') ? 'selected' : '' ?>>
                                        [<?= e($itemTypeLabel) ?>] <?= e($label) ?> — <?= e(formatMoney($asking)) ?> [<?= e($p['id']) ?>]
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 d-none" id="saleItemReview">
                            <div class="spec-box">
                                <div class="fw-semibold mb-2">Review selected item</div>
                                <div class="row g-2 small" aria-live="polite">
                                    <div class="col-6 col-md-4"><span class="text-secondary">Type</span><div id="saleReviewCategory">—</div></div>
                                    <div class="col-6 col-md-4"><span class="text-secondary">Brand</span><div id="saleReviewBrand">—</div></div>
                                    <div class="col-12 col-md-4"><span class="text-secondary">Model / Product</span><div id="saleReviewModel">—</div></div>
                                    <div class="col-6 col-md-4" id="saleReviewRamWrap"><span class="text-secondary">RAM</span><div id="saleReviewRam">—</div></div>
                                    <div class="col-6 col-md-4" id="saleReviewStorageWrap"><span class="text-secondary">Storage</span><div id="saleReviewStorage">—</div></div>
                                    <div class="col-6 col-md-4"><span class="text-secondary">Color</span><div id="saleReviewColor">—</div></div>
                                    <div class="col-6 col-md-4"><span class="text-secondary">Condition</span><div id="saleReviewCondition">—</div></div>
                                    <div class="col-6 col-md-4"><span class="text-secondary">IMEI</span><div id="saleReviewImei">—</div></div>
                                    <div class="col-6 col-md-4"><span class="text-secondary">Serial Number</span><div id="saleReviewSerial">—</div></div>
                                    <div class="col-6 col-md-4"><span class="text-secondary">Asking Price</span><div id="saleReviewAsking">—</div></div>
                                    <div class="col-6 col-md-4"><span class="text-secondary">Minimum Price</span><div id="saleReviewFloor">—</div></div>
                                    <div class="col-6 col-md-4"><span class="text-secondary">Cost Basis</span><div id="saleReviewCost">—</div></div>
                                </div>
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" id="saleItemReviewed" required disabled>
                                    <label class="form-check-label small" for="saleItemReviewed">I have checked the selected product details.</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="spec-box d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="spec-label d-block">Unit Cost Basis</span>
                                    <span class="spec-val" id="salePreviewCost"><?= e($settings['currency_symbol']) ?>0.00</span>
                                </div>
                                <div>
                                    <span class="spec-label d-block">Floor Price</span>
                                    <span class="spec-val" id="salePreviewFloor"><?= e($settings['currency_symbol']) ?>0.00</span>
                                </div>
                                <div>
                                    <span class="spec-label d-block">Projected Net Profit</span>
                                    <span class="spec-val text-success" id="salePreviewProfit"><?= e($settings['currency_symbol']) ?>0.00</span>
                                </div>
                                <div>
                                    <span class="spec-label d-block">ROI / Margin</span>
                                    <span class="spec-val" id="salePreviewRoi">0% / 0%</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Sale Date *</label>
                            <input type="date" name="date" class="form-control apple-input" value="<?= e(formatDateInputValue(date('Y-m-d'))) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Buyer Name</label>
                            <input type="text" name="buyer_name" class="form-control apple-input" placeholder="Walk-in Buyer">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Buyer Contact</label>
                            <input type="text" name="buyer_contact" class="form-control apple-input" placeholder="Phone or social handle">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Final Selling Price *</label>
                            <input type="number" step="0.01" min="0.01" name="sale_price" id="salePriceInput" class="form-control apple-input" placeholder="0.00" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Selling / Delivery Expense</label>
                            <input type="number" step="0.01" min="0" name="selling_expenses" id="saleExpenseInput" class="form-control apple-input" value="0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Sale Type *</label>
                            <select name="deal_type" id="saleDealTypeSelect" class="form-select apple-input">
                                <option value="direct_sale" selected>Direct Sale (Paid in Full)</option>
                                <option value="reserved">Reserve with Downpayment</option>
                            </select>
                        </div>
                        <div id="reservationFields" class="col-12 d-none">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Downpayment *</label>
                                    <input type="number" step="0.01" min="0.01" name="downpayment_amount" id="downpaymentInput" class="form-control apple-input" placeholder="0.00">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Pickup Date</label>
                                    <input type="date" name="pickup_date" class="form-control apple-input" value="<?= e(formatDateInputValue(date('Y-m-d'))) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Reservation Deadline *</label>
                                    <input type="date" name="reservation_deadline" id="reservationDeadlineInput" class="form-control apple-input" value="<?= e(formatDateInputValue(date('Y-m-d', strtotime('+3 days')))) ?>">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4" id="personalWarrantyField">
                            <label class="form-label small fw-medium">Personal Warranty for Buyer (Days)</label>
                            <input type="number" min="0" max="3650" name="buyer_warranty_days" id="personalWarrantyDaysInput" class="form-control apple-input" value="7">
                            <div class="form-text">Set it here before finalizing. Use 0 for no shop-backed return, refund, or swap coverage. Device warranty is separate.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Payment Method</label>
                            <select name="payment_method" class="form-select apple-input">
                                <option value="Cash">Cash</option>
                                <option value="GCash">GCash</option>
                                <option value="Maya">Maya</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Reference #</label>
                            <input type="text" name="payment_reference" class="form-control apple-input" placeholder="Optional transaction ref">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-medium">Sale Notes</label>
                            <textarea name="notes" rows="2" class="form-control apple-input" placeholder="Warranty agreement, meetup notes..."></textarea>
                        </div>

                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="btn btn-apple-primary">
                                <i data-lucide="badge-dollar-sign" class="icon-sm"></i>
                                <span>Finalize Sale</span>
                            </button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="apple-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Recent Sales</h2>
                <span class="badge-apple"><?= e((string)count($sales)) ?> Closed</span>
            </div>

            <?php if (empty($sales)): ?>
                <div class="empty-block">
                    <p class="text-secondary small mb-0">No sales recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Device & Buyer</th>
                                <th>Sold For</th>
                                <th>Net Profit</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($sales, 0, 12) as $tx): ?>
                                <?php
                                $items = $itemsByTx[$tx['id']] ?? [];
                                $profit = (int)($tx['net_profit_cents'] ?? 0);
                                $saleStatus = (string)($tx['status'] ?? 'completed');
                                [$saleStatusLabel, $saleStatusClass] = match ($saleStatus) {
                                    'returned_full' => ['Returned · Full Refund', 'status-repair'],
                                    'returned_partial' => ['Returned · Partial Refund', 'status-reserved'],
                                    'swapped' => ['Swapped', 'status-reserved'],
                                    default => ['Completed', 'status-available'],
                                };
                                ?>
                                <tr>
                                    <td class="small"><?= e(formatDateDisplay($tx['date'] ?? '')) ?></td>
                                    <td>
                                        <?php foreach ($items as $it): ?>
                                            <div class="fw-medium"><?= e($it['device_label'] ?? '') ?></div>
                                        <?php endforeach; ?>
                                        <div class="small text-secondary"><?= e($tx['counterparty_name'] ?? '') ?></div>
                                    </td>
                                    <td class="fw-semibold"><?= e(formatMoney((int)($tx['sale_value_cents'] ?? 0))) ?></td>
                                    <td>
                                        <span class="fw-semibold <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= e(formatMoney($profit)) ?>
                                        </span>
                                    </td>
                                    <td><span class="status-pill-badge <?= e($saleStatusClass) ?>"><?= e($saleStatusLabel) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>