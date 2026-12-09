<?php

declare(strict_types=1);

$phoneId = trim((string)($_GET['id'] ?? ''));
$phone = $phoneId !== '' ? findRecordById('inventory', $phoneId) : null;

if ($phone === null) {
    ?>
    <div class="apple-card p-5 text-center">
        <div class="empty-state-icon mx-auto mb-3">
            <i data-lucide="search-x"></i>
        </div>
        <h2 class="h5 fw-semibold mb-2">Device Not Found</h2>
        <p class="text-secondary mb-3">The requested phone ID does not exist in your inventory records.</p>
        <a href="index.php?page=inventory" class="btn btn-apple-primary btn-sm">Back to Inventory</a>
    </div>
    <?php
    return;
}

$brands = readData('brands');
$availablePhones = array_values(array_filter(readData('inventory'), static function (array $unit) use ($phoneId): bool {
    return ($unit['status'] ?? '') === 'available' && ($unit['id'] ?? '') !== $phoneId;
}));
$reservation = is_array($phone['reservation'] ?? null) ? $phone['reservation'] : null;
$allPriceHistory = readData('price_history');
$unitPriceHistory = array_values(array_filter($allPriceHistory, static fn(array $h): bool => ($h['phone_id'] ?? '') === $phoneId));
$unitPriceHistory = array_reverse($unitPriceHistory);

$acqCents = (int)($phone['purchase_price_cents'] ?? 0);
$expCents = (int)($phone['additional_expenses_cents'] ?? 0);
$costBasisCents = calculateTotalCostBasis($acqCents, $expCents);
$askingCents = (int)($phone['asking_price_cents'] ?? 0);
$minPriceCents = (int)($phone['min_selling_price_cents'] ?? 0);
$expectedProfitCents = calculateExpectedProfit($askingCents, $costBasisCents);
$expectedRoi = calculateRoi($expectedProfitCents, $costBasisCents);
$expectedMargin = calculateProfitMargin($expectedProfitCents, $askingCents);

$images = is_array($phone['images'] ?? null) ? $phone['images'] : [];
$primaryImage = (string)($phone['primary_image'] ?? ($images[0] ?? ''));
$status = (string)($phone['status'] ?? 'available');
$isOtherProduct = ($phone['item_category'] ?? 'phone') === 'other';
$daysInStock = max(0, (int)floor((time() - strtotime((string)($phone['purchase_date'] ?? 'today'))) / 86400));
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div class="d-flex align-items-center gap-2">
        <a href="index.php?page=inventory" class="btn btn-apple-secondary btn-sm">
            <i data-lucide="arrow-left" class="icon-sm"></i>
            <span>Inventory</span>
        </a>
        <span class="text-secondary small font-monospace"><?= e($phone['id']) ?></span>
        <span class="status-pill-badge status-<?= e($status) ?>">
            <?= e(ucfirst($status === 'repair' ? 'In Repair' : $status)) ?>
        </span>
    </div>
    <div class="d-flex gap-2">
        <?php if ($status === 'available'): ?>
            <a href="index.php?page=sales&phone_id=<?= e(urlencode($phoneId)) ?>" class="btn btn-apple-primary btn-sm">
                <i data-lucide="badge-dollar-sign" class="icon-sm"></i>
                <span>Sell This Unit</span>
            </a>
        <?php elseif ($status === 'reserved'): ?>
            <a href="index.php?page=reservations" class="btn btn-apple-primary btn-sm">
                <i data-lucide="calendar-clock" class="icon-sm"></i>
                <span>Manage Reservation</span>
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-apple-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#editPhoneModal">
            <i data-lucide="pencil" class="icon-sm"></i>
            <span>Edit Unit</span>
        </button>
        <?php if ($status !== 'sold'): ?>
            <form method="post" action="actions/inventory_action.php" onsubmit="return confirm('Permanently delete this phone unit and all its uploaded photos?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_phone">
                <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">
                    <i data-lucide="trash-2" class="icon-sm"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($status === 'reserved' && $reservation !== null): ?>
    <?php
    $reservationTx = findRecordById('transactions', (string)($reservation['tx_id'] ?? ''));
    $reservationPaidCents = max(
        (int)($reservation['downpayment_cents'] ?? 0),
        (int)($reservationTx['paid_amount_cents'] ?? 0)
    );
    $reservationBalanceCents = max(0, (int)($reservationTx['balance_due_cents'] ?? ($reservation['balance_due_cents'] ?? 0)));
    $reservationDeadline = getReservationDeadline($reservation);
    $reservationDaysLeft = (int)floor((strtotime($reservationDeadline) - strtotime(date('Y-m-d'))) / 86400);
    ?>
    <div class="apple-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h2 class="section-title mb-1">Active Reservation</h2>
                <p class="section-subtitle mb-0"><?= e($reservation['buyer_name'] ?? 'Reserved Buyer') ?><?= !empty($reservation['buyer_contact']) ? ' · ' . e($reservation['buyer_contact']) : '' ?></p>
            </div>
            <span class="badge-apple"><?= e((string)($reservationTx['id'] ?? $reservation['tx_id'] ?? '')) ?></span>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="spec-box"><div class="spec-label">Agreed Price</div><div class="spec-val"><?= e(formatMoney((int)($reservation['agreed_price_cents'] ?? 0))) ?></div></div></div>
            <div class="col-6 col-md-3"><div class="spec-box"><div class="spec-label">Paid So Far</div><div class="spec-val"><?= e(formatMoney($reservationPaidCents)) ?></div></div></div>
            <div class="col-6 col-md-3"><div class="spec-box"><div class="spec-label">Balance Due</div><div class="spec-val"><?= e(formatMoney($reservationBalanceCents)) ?></div></div></div>
            <div class="col-6 col-md-3"><div class="spec-box"><div class="spec-label">Reservation Deadline</div><div class="spec-val"><?= e(formatDateDisplay($reservationDeadline)) ?></div><div class="small <?= $reservationDaysLeft <= 1 ? 'text-danger' : 'text-secondary' ?>"><?= e($reservationDaysLeft > 0 ? $reservationDaysLeft . ' days left' : ($reservationDaysLeft === 0 ? 'Due today' : 'Expired')) ?></div></div></div>
        </div>
        <div class="row g-3">
            <div class="col-12 col-xl-6">
                <form method="post" action="actions/transaction_action.php" class="border rounded-3 p-3 h-100">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="cancel_reservation">
                    <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                    <h3 class="h6 fw-semibold mb-3">Cancel Reservation</h3>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label class="form-label small fw-medium">Deposit Handling</label>
                            <select name="downpayment_action" class="form-select form-select-sm apple-input">
                                <option value="refund">Refund all money paid</option>
                                <option value="forfeit">No refund, keep deposit</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-medium">Refund Method</label>
                            <select name="payment_method" class="form-select form-select-sm apple-input">
                                <option value="<?= e($reservation['payment_method'] ?? 'Cash') ?>">Original method (<?= e($reservation['payment_method'] ?? 'Cash') ?>)</option>
                                <option value="Cash">Cash</option><option value="GCash">GCash</option><option value="Maya">Maya</option><option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-medium">Reason</label>
                            <input type="text" name="cancellation_reason" class="form-control form-control-sm apple-input" placeholder="Buyer cancelled, missed pickup...">
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Cancel this reservation and return the unit to Available?');">Cancel Reservation</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-12 col-xl-6">
                <?php if (empty($availablePhones)): ?>
                    <div class="border rounded-3 p-3 h-100"><h3 class="h6 fw-semibold mb-2">Change Reserved Unit</h3><p class="small text-secondary mb-0">No other available units can replace this reservation.</p></div>
                <?php else: ?>
                    <form method="post" action="actions/transaction_action.php" class="border rounded-3 p-3 h-100">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="replace_reservation">
                        <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                        <h3 class="h6 fw-semibold mb-3">Change Reserved Unit</h3>
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small fw-medium">Replacement Available Unit</label>
                                <select name="replacement_phone_id" class="form-select form-select-sm apple-input" required>
                                    <option value="">Choose replacement...</option>
                                    <?php foreach ($availablePhones as $unit): ?>
                                        <?php $replacementLabel = displayDeviceName($unit['brand'] ?? '', $unit['model'] ?? '') . ' (' . formatSpecsGb($unit['ram'] ?? '', $unit['storage'] ?? '') . ')'; ?>
                                        <option value="<?= e($unit['id'] ?? '') ?>"><?= e($replacementLabel) ?> · <?= e(formatMoney((int)($unit['asking_price_cents'] ?? 0))) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-medium">Convenience Fee (Optional)</label>
                                <input type="number" step="0.01" min="0" name="convenience_fee" class="form-control form-control-sm apple-input" value="0.00">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-medium">Fee Payment Method</label>
                                <select name="payment_method" class="form-select form-select-sm apple-input">
                                    <option value="Cash">Cash</option><option value="GCash">GCash</option><option value="Maya">Maya</option><option value="Bank Transfer">Bank Transfer</option>
                                </select>
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-apple-primary btn-sm" onclick="return confirm('Move the reservation to the selected unit? The current unit will become Available.');">Replace Reserved Unit</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="apple-card p-3 mb-3">
            <div class="detail-hero-frame mb-3">
                <?php if ($primaryImage !== ''): ?>
                    <img src="<?= e($primaryImage) ?>" id="activeHeroImage" alt="Device Photo" class="detail-hero-img">
                <?php else: ?>
                    <div class="detail-hero-empty">
                        <i data-lucide="image" class="mb-2"></i>
                        <span class="small text-secondary">No photos uploaded yet</span>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($images)): ?>
                <div class="detail-thumb-strip mb-3">
                    <?php foreach ($images as $img): ?>
                        <?php $isPrimary = ($img === $primaryImage); ?>
                        <div class="detail-thumb-card <?= $isPrimary ? 'is-primary' : '' ?>">
                            <img src="<?= e($img) ?>" alt="Thumbnail" class="detail-thumb-img js-gallery-switch" data-src="<?= e($img) ?>">
                            <div class="detail-thumb-actions">
                                <?php if (!$isPrimary): ?>
                                    <form method="post" action="actions/inventory_action.php" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="set_primary_image">
                                        <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                                        <input type="hidden" name="image_path" value="<?= e($img) ?>">
                                        <button type="submit" class="btn btn-light btn-xs" title="Set as Primary">
                                            <i data-lucide="star" class="icon-xs"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-primary" style="font-size: 0.65rem;">Primary</span>
                                <?php endif; ?>
                                <form method="post" action="actions/inventory_action.php" class="d-inline" onsubmit="return confirm('Delete this photo?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_image">
                                    <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                                    <input type="hidden" name="image_path" value="<?= e($img) ?>">
                                    <button type="submit" class="btn btn-danger btn-xs" title="Delete Photo">
                                        <i data-lucide="x" class="icon-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="actions/inventory_action.php" enctype="multipart/form-data" class="border-top pt-3">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="upload_images">
                <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                <label class="form-label small fw-medium mb-1">Upload Additional Photos</label>
                <div class="d-flex gap-2">
                    <input type="file" name="images[]" class="form-control form-control-sm apple-input" accept="image/jpeg,image/png,image/webp" multiple required>
                    <button type="submit" class="btn btn-apple-primary btn-sm">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="apple-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold"><?= e($phone['brand'] ?? '') ?></span>
                    <h2 class="h4 fw-bold mb-1"><?= e(displayModelName($phone['brand'] ?? '', $phone['model'] ?? '')) ?></h2>
                    <div class="text-secondary small">
                        <?= e(trim(($isOtherProduct ? '' : formatSpecsGb($phone['ram'] ?? '', $phone['storage'] ?? '')) . ' • ' . ($phone['color'] ?? ''), ' •')) ?>
                    </div>
                </div>
                <div class="text-end">
                    <div class="small text-secondary">Asking Price</div>
                    <div class="h4 fw-bold text-primary mb-0"><?= e(formatMoney($askingCents)) ?></div>
                    <div class="small text-secondary">Floor: <?= e(formatMoney($minPriceCents)) ?></div>
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6 col-sm-3">
                    <div class="spec-box">
                        <div class="spec-label">Acquisition</div>
                        <div class="spec-val"><?= e(formatMoney($acqCents)) ?></div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="spec-box">
                        <div class="spec-label">Add. Expenses</div>
                        <div class="spec-val"><?= e(formatMoney($expCents)) ?></div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="spec-box">
                        <div class="spec-label">Total Cost Basis</div>
                        <div class="spec-val fw-bold"><?= e(formatMoney($costBasisCents)) ?></div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="spec-box">
                        <div class="spec-label">Expected Profit</div>
                        <div class="spec-val fw-bold <?= $expectedProfitCents >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= e(formatMoney($expectedProfitCents)) ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-3 small text-secondary border-top pt-3">
                <span>Expected ROI: <strong class="text-dark"><?= e((string)$expectedRoi) ?>%</strong></span>
                <span>•</span>
                <span>Expected Margin: <strong class="text-dark"><?= e((string)$expectedMargin) ?>%</strong></span>
                <span>•</span>
                <span>Aging: <strong class="text-dark"><?= e((string)$daysInStock) ?> days</strong> (Purchased <?= e(formatDateDisplay($phone['purchase_date'] ?? '')) ?>)</span>
            </div>
        </div>

        <div class="apple-card p-4 mb-3">
            <h3 class="section-title mb-3"><?= $isOtherProduct ? 'Item Details' : 'Hardware & Condition Diagnostics' ?></h3>
            <div class="row g-3 small">
                <?php if (!$isOtherProduct): ?>
                <div class="col-sm-6">
                    <div class="text-secondary">IMEI</div>
                    <div class="fw-medium font-monospace"><?= e(($phone['imei'] ?? '') !== '' ? $phone['imei'] : 'Not recorded') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-secondary">Serial Number</div>
                    <div class="fw-medium font-monospace"><?= e(($phone['serial_number'] ?? '') !== '' ? $phone['serial_number'] : 'Not recorded') ?></div>
                </div>
                <div class="col-sm-4">
                    <div class="text-secondary">Battery Health</div>
                    <div class="fw-medium"><?= e((string)($phone['battery_health'] ?? 100)) ?>% (<?= e((string)($phone['battery_cycles'] ?? 0)) ?> cycles)</div>
                </div>
                <div class="col-sm-4">
                    <div class="text-secondary">Condition Grade</div>
                    <div class="fw-medium"><?= e($phone['condition'] ?? 'Excellent') ?></div>
                </div>
                <div class="col-sm-4">
                    <div class="text-secondary">Network Status</div>
                    <div class="fw-medium"><?= e($phone['network_status'] ?? 'Factory Unlocked') ?></div>
                </div>
                <?php endif; ?>
                <div class="col-sm-6">
                    <div class="text-secondary">Device Real Warranty · Authorized Service</div>
                    <div class="fw-medium">
                        <?= e(getDeviceWarrantyType($phone)) ?>
                        <?= getDeviceWarrantyUntil($phone) !== '' ? '· Valid until ' . e(formatDateDisplay(getDeviceWarrantyUntil($phone))) : '' ?>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="text-secondary">Personal Warranty · Shop Return / Swap</div>
                    <div class="fw-medium">
                        <?= getPersonalWarrantyUntil([], $phone) !== '' ? 'Valid until ' . e(formatDateDisplay(getPersonalWarrantyUntil([], $phone))) : 'Set when completing a sale' ?>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="text-secondary">Defects / Issues</div>
                    <div class="fw-medium"><?= e(($phone['defects'] ?? '') !== '' ? $phone['defects'] : 'None reported') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-secondary">Included Accessories</div>
                    <div class="fw-medium"><?= e(($phone['accessories'] ?? '') !== '' ? $phone['accessories'] : 'Unit only') ?></div>
                </div>
                <?php if (!empty($phone['notes'])): ?>
                    <div class="col-12">
                        <div class="text-secondary">Notes</div>
                        <div class="p-2 rounded bg-light mt-1"><?= e($phone['notes']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="apple-card p-4">
            <h3 class="section-title mb-3">Price History Log</h3>
            <?php if (empty($unitPriceHistory)): ?>
                <p class="text-secondary small mb-0">No price changes recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Asking Price</th>
                                <th>Min. Price</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($unitPriceHistory as $entry): ?>
                                <tr>
                                    <td class="small"><?= e(formatDateTimeDisplay($entry['recorded_at'] ?? 'now')) ?></td>
                                    <td class="fw-medium"><?= e(formatMoney((int)($entry['asking_price_cents'] ?? 0))) ?></td>
                                    <td class="small text-secondary"><?= e(formatMoney((int)($entry['min_selling_price_cents'] ?? 0))) ?></td>
                                    <td class="small"><?= e($entry['reason'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="editPhoneModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="actions/inventory_action.php" class="modal-content apple-modal">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update_phone">
            <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Edit <?= $isOtherProduct ? 'Product' : 'Device' ?> — <?= e(displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '')) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <?php if ($isOtherProduct): ?>
                        <input type="hidden" name="brand" value="Other Product">
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Item Category</label>
                            <input type="text" class="form-control apple-input" value="Other Product" readonly>
                        </div>
                    <?php else: ?>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Brand</label>
                            <select name="brand" class="form-select apple-input" required>
                                <?php foreach ($brands as $b): ?>
                                    <?php $bName = (string)($b['name'] ?? ''); ?>
                                    <option value="<?= e($bName) ?>" <?= strcasecmp((string)($phone['brand'] ?? ''), $bName) === 0 ? 'selected' : '' ?>>
                                        <?= e($bName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-5">
                        <label class="form-label small fw-medium"><?= $isOtherProduct ? 'Product Name' : 'Model' ?></label>
                        <input type="text" name="model" class="form-control apple-input" value="<?= e($phone['model'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Status</label>
                        <select name="status" class="form-select apple-input">
                            <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="reserved" <?= $status === 'reserved' ? 'selected' : '' ?>>Reserved</option>
                            <option value="repair" <?= $status === 'repair' ? 'selected' : '' ?>>In Repair</option>
                            <option value="sold" <?= $status === 'sold' ? 'selected' : '' ?>>Sold</option>
                        </select>
                    </div>

                    <?php if (!$isOtherProduct): ?>
                    <div class="col-6">
                        <label class="form-label small fw-medium">RAM</label>
                        <div class="input-group apple-input-group">
                            <input
                                type="number"
                                name="ram"
                                class="form-control apple-input"
                                min="1"
                                max="128"
                                value="<?= e(extractCapacityNumber($phone['ram'] ?? '')) ?>"
                                required
                            >
                            <span class="input-group-text">GB</span>
                        </div>
                    </div>

                    <div class="col-6">
                        <label class="form-label small fw-medium">Storage (ROM)</label>
                        <div class="input-group apple-input-group">
                            <input
                                type="number"
                                name="storage"
                                class="form-control apple-input"
                                min="8"
                                max="4096"
                                value="<?= e(extractCapacityNumber($phone['storage'] ?? '')) ?>"
                                required
                            >
                            <span class="input-group-text">GB</span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Color</label>
                        <input type="text" name="color" class="form-control apple-input" value="<?= e($phone['color'] ?? '') ?>">
                    </div>
                    <?php if (!$isOtherProduct): ?>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Network Status</label>
                        <input type="text" name="network_status" class="form-control apple-input" value="<?= e($phone['network_status'] ?? '') ?>">
                    </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Device Real Warranty (Authorized Service)</label>
                        <?php $warrantyType = getDeviceWarrantyType($phone); ?>
                        <select name="device_warranty_type" class="form-select apple-input">
                            <?php foreach (['None', 'Apple Limited Warranty', 'AppleCare+', 'Official Brand Warranty'] as $warrantyOption): ?>
                                <option value="<?= e($warrantyOption) ?>" <?= $warrantyType === $warrantyOption ? 'selected' : '' ?>><?= e($warrantyOption) ?></option>
                            <?php endforeach; ?>
                            <?php if (!in_array($warrantyType, ['None', 'Apple Limited Warranty', 'AppleCare+', 'Official Brand Warranty'], true)): ?>
                                <option value="<?= e($warrantyType) ?>" selected><?= e($warrantyType) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Device Warranty Valid Until</label>
                        <input type="date" name="device_warranty_until" class="form-control apple-input" value="<?= e(formatDateInputValue(getDeviceWarrantyUntil($phone))) ?>">
                    </div>
                    <?php if (!$isOtherProduct): ?>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">IMEI</label>
                        <input type="text" name="imei" class="form-control apple-input" value="<?= e($phone['imei'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Serial Number</label>
                        <input type="text" name="serial_number" class="form-control apple-input" value="<?= e($phone['serial_number'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Battery %</label>
                        <input type="number" name="battery_health" class="form-control apple-input" value="<?= e((string)($phone['battery_health'] ?? 100)) ?>" min="0" max="100">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Cycles</label>
                        <input type="number" name="battery_cycles" class="form-control apple-input" value="<?= e((string)($phone['battery_cycles'] ?? 0)) ?>" min="0">
                    </div>
                    <?php endif; ?>

                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Condition</label>
                        <input type="text" name="condition" class="form-control apple-input" value="<?= e($phone['condition'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Defects</label>
                        <input type="text" name="defects" class="form-control apple-input" value="<?= e($phone['defects'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Accessories</label>
                        <input type="text" name="accessories" class="form-control apple-input" value="<?= e($phone['accessories'] ?? '') ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Purchase Date</label>
                        <input type="date" name="purchase_date" class="form-control apple-input" value="<?= e(formatDateInputValue($phone['purchase_date'] ?? '')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Purchase Price</label>
                        <input type="number" step="0.01" min="0" name="purchase_price" class="form-control apple-input" value="<?= e(number_format(fromCents($acqCents), 2, '.', '')) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Add. Expenses</label>
                        <input type="number" step="0.01" min="0" name="additional_expenses" class="form-control apple-input" value="<?= e(number_format(fromCents($expCents), 2, '.', '')) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Asking Price</label>
                        <input type="number" step="0.01" min="0" name="asking_price" class="form-control apple-input" value="<?= e(number_format(fromCents($askingCents), 2, '.', '')) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Min. Price</label>
                        <input type="number" step="0.01" min="0" name="min_selling_price" class="form-control apple-input" value="<?= e(number_format(fromCents($minPriceCents), 2, '.', '')) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-medium">Price Change Reason (logged if price changes)</label>
                        <input type="text" name="price_change_reason" class="form-control apple-input" placeholder="e.g., Weekend promo, market drop, battery replacement">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-medium">Notes</label>
                        <textarea name="notes" rows="2" class="form-control apple-input"><?= e($phone['notes'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-apple-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-apple-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>