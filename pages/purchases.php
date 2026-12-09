<?php

declare(strict_types=1);

$brands = readData('brands');
$phoneModels = readData('phone_models');
$templates = readData('templates');
$transactions = readData('transactions');
$dealItems = readData('deal_items');
$inventoryById = [];
foreach (readData('inventory') as $unit) {
    $inventoryById[$unit['id'] ?? ''] = $unit;
}

$purchases = array_values(array_filter($transactions, static fn(array $tx): bool => ($tx['type'] ?? '') === 'purchase'));
$purchases = array_reverse($purchases);

$itemsByTx = [];
foreach ($dealItems as $item) {
    $itemsByTx[$item['transaction_id'] ?? ''][] = $item;
}

$catalogJson = json_encode($phoneModels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <div class="apple-card p-4">
            <div class="mb-3">
                <h2 class="section-title mb-0">Log New Phone Purchase</h2>
                <p class="section-subtitle mb-0">Registers incoming unit into inventory, logs purchase transaction, and records outgoing payment.</p>
            </div>

            <form method="post" action="actions/transaction_action.php" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_purchase">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Purchase Date *</label>
                        <input type="date" name="date" class="form-control apple-input" value="<?= e(formatDateInputValue(date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Seller Name</label>
                        <input type="text" name="seller_name" class="form-control apple-input" placeholder="Walk-in / Facebook Seller">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Seller Contact / Handle</label>
                        <input type="text" name="seller_contact" class="form-control apple-input" placeholder="09XX-XXX-XXXX or @user">
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    <?php if (!empty($templates)): ?>
                        <div class="col-12">
                            <label class="form-label small fw-medium" for="purchaseTemplateSelect">Quick-Fill Phone Variant</label>
                            <select id="purchaseTemplateSelect" class="form-select apple-input">
                                <option value="">Choose a saved variant...</option>
                                <?php foreach ($templates as $tpl): ?>
                                    <option value="<?= e($tpl['id'] ?? '') ?>"
                                            data-brand="<?= e($tpl['brand'] ?? '') ?>"
                                            data-model="<?= e($tpl['model'] ?? '') ?>"
                                            data-ram="<?= e(extractCapacityNumber($tpl['ram'] ?? '')) ?>"
                                            data-rom="<?= e(extractCapacityNumber($tpl['rom'] ?? '')) ?>">
                                        <?= e(displayDeviceName($tpl['brand'] ?? '', $tpl['model'] ?? '') . ' (' . formatSpecsGb($tpl['ram'] ?? '', $tpl['rom'] ?? '') . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Brand *</label>
                        <select name="brand" id="phoneBrandSelect" class="form-select apple-input" required>
                            <option value="">Select Brand</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= e($b['name'] ?? '') ?>"><?= e($b['name'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-medium">Model *</label>
                        <input type="text" name="model" id="phoneModelInput" list="purchaseModelList" class="form-control apple-input" placeholder="iPhone 15 Pro" required>
                        <datalist id="purchaseModelList">
                            <?php foreach ($phoneModels as $m): ?>
                                <option value="<?= e($m['name'] ?? '') ?>"><?= e(($m['brand'] ?? '') . ' ' . ($m['name'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Initial Status</label>
                        <select name="status" class="form-select apple-input">
                            <option value="available" selected>Available</option>
                            <option value="repair">In Repair</option>
                            <option value="reserved">Reserved</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-medium">RAM</label>
                        <div class="input-group apple-input-group">
                            <input type="number" name="ram" id="phoneRamInput" class="form-control apple-input" min="1" max="128" step="1" placeholder="8" required>
                            <span class="input-group-text">GB</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Storage</label>
                        <div class="input-group apple-input-group">
                            <input type="number" name="storage" id="phoneStorageInput" class="form-control apple-input" min="8" max="4096" step="1" placeholder="256" required>
                            <span class="input-group-text">GB</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Color</label>
                        <input type="text" name="color" class="form-control apple-input" placeholder="Black Titanium">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Network</label>
                        <select name="network_status" class="form-select apple-input">
                            <option value="Factory Unlocked">Factory Unlocked</option>
                            <option value="Carrier Locked">Carrier Locked</option>
                            <option value="GPP / Semi-FU">GPP / Semi-FU</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Device Real Warranty (Authorized Service)</label>
                        <select name="device_warranty_type" class="form-select apple-input">
                            <option value="None">No Existing Warranty</option>
                            <option value="Apple Limited Warranty">Apple Limited Warranty</option>
                            <option value="AppleCare+">AppleCare+</option>
                            <option value="Official Brand Warranty">Official Brand Warranty</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Device Warranty Valid Until</label>
                        <input type="date" name="device_warranty_until" class="form-control apple-input">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-medium">IMEI</label>
                        <input type="text" name="imei" class="form-control apple-input" placeholder="15-digit IMEI">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Serial Number</label>
                        <input type="text" name="serial_number" class="form-control apple-input" placeholder="Serial">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Battery %</label>
                        <input type="number" name="battery_health" class="form-control apple-input" value="100" min="0" max="100">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Cycles</label>
                        <input type="number" name="battery_cycles" class="form-control apple-input" value="0" min="0">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Condition</label>
                        <select name="condition" class="form-select apple-input">
                            <option value="Brand New">Brand New / Sealed</option>
                            <option value="Mint">Mint / Like New</option>
                            <option value="Excellent" selected>Excellent</option>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                            <option value="For Repair">For Repair</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Defects</label>
                        <input type="text" name="defects" class="form-control apple-input" placeholder="None">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Accessories</label>
                        <input type="text" name="accessories" class="form-control apple-input" placeholder="Box, cable">
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Purchase Price *</label>
                        <input type="number" step="0.01" min="0.01" name="purchase_price" id="purchasePriceInput" class="form-control apple-input" placeholder="0.00" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Target Asking Price *</label>
                        <input type="number" step="0.01" min="0.01" name="asking_price" id="askingPriceInput" class="form-control apple-input" placeholder="0.00" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Minimum Floor Price</label>
                        <input type="number" step="0.01" min="0" name="min_selling_price" id="minSellingPriceInput" class="form-control apple-input" placeholder="0.00">
                    </div>

                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="has_intake_expense" id="toggleIntakeExpense" value="1">
                            <label class="form-check-label small fw-medium" for="toggleIntakeExpense">Attach Intake Expense (Optional)</label>
                        </div>
                        <div id="intakeExpenseFields" class="row g-2 mt-2 d-none p-3 border rounded-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">Description</label>
                                <input type="text" name="expense_title" class="form-control apple-input" placeholder="e.g., delivery, tempered glass">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Category</label>
                                <select name="expense_category" class="form-select apple-input">
                                    <option value="Accessories & Parts">Accessories & Parts</option>
                                    <option value="Repair & Refurb">Repair & Refurb</option>
                                    <option value="Shipping & Fees">Shipping & Fees</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Expense Amount</label>
                                <input type="number" step="0.01" min="0" name="expense_amount" class="form-control apple-input" value="0.00">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input type="hidden" name="capitalize_expense" value="0">
                                    <input class="form-check-input" type="checkbox" name="capitalize_expense" value="1" id="capExpCheck" checked>
                                    <label class="form-check-label small" for="capExpCheck">Add to Cost</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Payment Method</label>
                        <select name="payment_method" class="form-select apple-input">
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                            <option value="Maya">Maya</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Reference #</label>
                        <input type="text" name="payment_reference" class="form-control apple-input" placeholder="Optional ref">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-medium">Device Photos</label>
                        <input type="file" name="images[]" id="multiImageInput" class="form-control apple-input" accept="image/jpeg,image/png,image/webp" multiple>
                        <div id="imagePreviewGrid" class="image-preview-grid mt-2"></div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-medium">Notes</label>
                        <textarea name="notes" rows="2" class="form-control apple-input" placeholder="Meetup location, warranty notes..."></textarea>
                    </div>

                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-apple-primary">
                            <i data-lucide="check-circle" class="icon-sm"></i>
                            <span>Complete Purchase</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="apple-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">Recent Purchases</h2>
                <span class="badge-apple"><?= e((string)count($purchases)) ?> Total</span>
            </div>

            <?php if (empty($purchases)): ?>
                <div class="empty-block">
                    <p class="text-secondary small mb-0">No purchase transactions recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date / ID</th>
                                <th>Unit & Seller</th>
                                <th>Purchase Price</th>
                                <th>Payment</th>
                                <th>Unit Status</th>
                                <th>Downpayment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($purchases, 0, 12) as $tx): ?>
                                <?php $items = $itemsByTx[$tx['id']] ?? []; ?>
                                <?php
                                $unitStatuses = [];
                                $reservationDownpaymentCents = null;
                                foreach ($items as $item) {
                                    $unit = $inventoryById[$item['phone_id'] ?? ''] ?? null;
                                    if ($unit === null) {
                                        continue;
                                    }
                                    $unitStatuses[] = ucfirst((string)($unit['status'] ?? 'available'));
                                    $reservation = is_array($unit['reservation'] ?? null) ? $unit['reservation'] : null;
                                    if ($reservation !== null) {
                                        $reservationDownpaymentCents = max(
                                            (int)($reservation['downpayment_cents'] ?? 0),
                                            (int)(findRecordById('transactions', (string)($reservation['tx_id'] ?? ''))['paid_amount_cents'] ?? 0)
                                        );
                                    }
                                }
                                $unitStatusLabel = $unitStatuses !== [] ? implode(', ', array_unique($unitStatuses)) : 'N/A';
                                ?>
                                <tr>
                                    <td>
                                        <div class="small fw-medium"><?= e(formatDateDisplay($tx['date'] ?? '')) ?></div>
                                        <div class="small text-secondary font-monospace"><?= e($tx['id'] ?? '') ?></div>
                                    </td>
                                    <td>
                                        <?php foreach ($items as $it): ?>
                                            <a href="index.php?page=phone-details&id=<?= e(urlencode((string)$it['phone_id'])) ?>" class="fw-medium text-decoration-none d-block">
                                                <?php $purchaseUnit = $inventoryById[$it['phone_id'] ?? ''] ?? null; ?>
                                                <?= e($purchaseUnit !== null ? displayDeviceName($purchaseUnit['brand'] ?? '', $purchaseUnit['model'] ?? '') : ($it['device_label'] ?? '')) ?>
                                            </a>
                                        <?php endforeach; ?>
                                        <div class="small text-secondary"><?= e($tx['counterparty_name'] ?? '') ?></div>
                                    </td>
                                    <td class="fw-semibold"><?= e(formatMoney((int)($tx['total_amount_cents'] ?? 0))) ?></td>
                                    <td>
                                        <span class="status-pill-badge <?= ($tx['payment_status'] ?? '') === 'paid' ? 'status-available' : 'status-reserved' ?>">
                                            <?= e(ucfirst((string)($tx['payment_status'] ?? 'paid'))) ?>
                                        </span>
                                    </td>
                                    <td><span class="status-pill-badge <?= $unitStatusLabel === 'Reserved' ? 'status-reserved' : ($unitStatusLabel === 'Available' ? 'status-available' : '') ?>"><?= e($unitStatusLabel) ?></span></td>
                                    <td class="small"><?= $reservationDownpaymentCents !== null ? e(formatMoney($reservationDownpaymentCents)) : 'N/A' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script id="phoneModelsCatalogData" type="application/json"><?= $catalogJson ?></script>