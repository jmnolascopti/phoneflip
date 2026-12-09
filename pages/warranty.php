<?php

declare(strict_types=1);

$transactions = readData('transactions');
$inventory = readData('inventory');
$claims = array_reverse(readData('warranty_claims'));
$settings = getSettings();
$today = strtotime(date('Y-m-d'));

$phonesBySale = [];
$availablePhones = [];
$reservedUnits = [];
$deviceWarranties = [];
foreach ($inventory as $phone) {
    if (($phone['status'] ?? '') === 'sold' && !empty($phone['sale_tx_id'])) {
        $phonesBySale[$phone['sale_tx_id']] = $phone;
    }
    if (($phone['status'] ?? '') === 'available') {
        $availablePhones[] = $phone;
    }
    if (($phone['status'] ?? '') === 'reserved') {
        $reservation = is_array($phone['reservation'] ?? null) ? $phone['reservation'] : [];
        $reservationDeadline = getReservationDeadline($reservation);
        $reservationDeadlineTs = strtotime($reservationDeadline) ?: $today;
        $reservedUnits[] = [
            'phone' => $phone,
            'reservation' => $reservation,
            'deadline' => $reservationDeadline,
            'days_left' => (int)floor(($reservationDeadlineTs - $today) / 86400),
        ];
    }

    $deviceWarrantyType = getDeviceWarrantyType($phone);
    $deviceWarrantyUntil = getDeviceWarrantyUntil($phone);
    $deviceWarrantyExpiry = $deviceWarrantyUntil !== '' ? strtotime($deviceWarrantyUntil) : false;
    if (strcasecmp($deviceWarrantyType, 'None') !== 0 && $deviceWarrantyExpiry !== false && $deviceWarrantyExpiry >= $today) {
        $deviceWarranties[] = [
            'phone' => $phone,
            'type' => $deviceWarrantyType,
            'until' => $deviceWarrantyUntil,
            'days_left' => (int)ceil(($deviceWarrantyExpiry - $today) / 86400),
        ];
    }
}

$activeWarranties = [];
foreach (array_reverse($transactions) as $tx) {
    if (($tx['type'] ?? '') !== 'sale' || ($tx['status'] ?? 'completed') !== 'completed') {
        continue;
    }

    $phone = $phonesBySale[$tx['id'] ?? ''] ?? null;
    if ($phone === null) {
        continue;
    }

    $personalWarrantyUntil = getPersonalWarrantyUntil($tx, $phone);
    $personalWarrantyExpiry = $personalWarrantyUntil !== '' ? strtotime($personalWarrantyUntil) : false;
    if ($personalWarrantyExpiry === false || $personalWarrantyExpiry < $today) {
        continue;
    }

    $activeWarranties[] = [
        'transaction' => $tx,
        'phone' => $phone,
        'warranty_until' => $personalWarrantyUntil,
        'days_left' => (int)ceil(($personalWarrantyExpiry - $today) / 86400),
    ];
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h2 class="section-title mb-1">Warranty Service</h2>
        <p class="section-subtitle mb-0">Personal warranty claims are handled here; device warranties are serviced by the authorized provider.</p>
    </div>
    <div class="d-flex gap-2">
        <span class="badge-apple"><?= e((string)count($activeWarranties)) ?> Personal Warranties</span>
        <span class="badge-apple"><?= e((string)count($deviceWarranties)) ?> Device Warranties</span>
        <span class="badge-apple"><?= e((string)count($reservedUnits)) ?> Reserved Units</span>
        <span class="badge-apple"><?= e((string)count($claims)) ?> Claims Recorded</span>
    </div>
</div>

<div class="apple-card p-4 mb-4">
    <h3 class="section-title mb-1">Personal Warranty Claims</h3>
    <p class="section-subtitle mb-3">Shop-backed return, refund, or replacement coverage set when the sale is completed.</p>
    <?php if (empty($activeWarranties)): ?>
        <div class="empty-block">
            <p class="text-secondary small mb-0">There are no active personal warranties to service.</p>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($activeWarranties as $entry): ?>
                <?php
                $tx = $entry['transaction'];
                $phone = $entry['phone'];
                $txId = (string)($tx['id'] ?? '');
                $phoneLabel = displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '');
                ?>
                <section class="spec-box">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <div class="fw-semibold"><?= e($phoneLabel) ?></div>
                            <div class="small text-secondary">
                                <?= e($tx['counterparty_name'] ?? 'Customer') ?>
                                · Sold <?= e(formatDateDisplay($tx['date'] ?? '')) ?>
                                · <?= e($txId) ?>
                            </div>
                            <div class="small text-secondary">Personal shop warranty</div>
                        </div>
                        <div class="text-end">
                            <div class="small text-secondary">Sale <?= e(formatMoney((int)($tx['sale_value_cents'] ?? 0))) ?></div>
                            <div class="small text-secondary">Coverage until <?= e(formatDateDisplay($entry['warranty_until'])) ?></div>
                            <span class="status-pill-badge status-available"><?= e((string)$entry['days_left']) ?> days left</span>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-xl-6">
                            <form method="post" action="actions/transaction_action.php" class="border rounded-3 p-3 h-100">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="warranty_return">
                                <input type="hidden" name="transaction_id" value="<?= e($txId) ?>">
                                <h4 class="h6 fw-semibold mb-3">Return / Refund</h4>
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-medium">Refund Type</label>
                                        <select name="refund_mode" class="form-select form-select-sm apple-input js-warranty-refund-mode">
                                            <option value="full">Full Refund</option>
                                            <option value="partial">Partial Refund</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-medium">Deduction / Retained Fee</label>
                                        <input type="number" step="0.01" min="0" name="deduction_fee" class="form-control form-control-sm apple-input js-warranty-deduction" value="0.00">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-medium">Return Date</label>
                                        <input type="date" name="date" class="form-control form-control-sm apple-input" value="<?= e(formatDateInputValue(date('Y-m-d'))) ?>" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-medium">Refund Method</label>
                                        <select name="payment_method" class="form-select form-select-sm apple-input">
                                            <option value="Cash">Cash</option>
                                            <option value="GCash">GCash</option>
                                            <option value="Maya">Maya</option>
                                            <option value="Bank Transfer">Bank Transfer</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <div class="small text-secondary js-warranty-refund-preview" data-original-cents="<?= e((string)($tx['sale_value_cents'] ?? 0)) ?>" data-currency="<?= e($settings['currency_symbol'] ?? '₱') ?>">
                                            Estimated refund: <?= e(formatMoney((int)($tx['sale_value_cents'] ?? 0))) ?>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-medium">Reason</label>
                                        <input type="text" name="reason" class="form-control form-control-sm apple-input" placeholder="Fault, emergency, buyer changed mind..." required>
                                    </div>
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Process this refund and return the phone to available inventory?');">Process Return</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="col-12 col-xl-6">
                            <form method="post" action="actions/transaction_action.php" class="border rounded-3 p-3 h-100">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="warranty_swap">
                                <input type="hidden" name="transaction_id" value="<?= e($txId) ?>">
                                <h4 class="h6 fw-semibold mb-3">Swap to Available Phone</h4>
                                <?php if (empty($availablePhones)): ?>
                                    <p class="small text-secondary mb-0">No available replacement phones in inventory.</p>
                                <?php else: ?>
                                    <div class="row g-2">
                                        <div class="col-12">
                                            <label class="form-label small fw-medium">Replacement Unit</label>
                                            <select name="replacement_phone_id" class="form-select form-select-sm apple-input js-warranty-replacement-select" required>
                                                <option value="">Choose replacement...</option>
                                                <?php foreach ($availablePhones as $replacement): ?>
                                                    <?php $replacementLabel = displayDeviceName($replacement['brand'] ?? '', $replacement['model'] ?? '') . ' (' . formatSpecsGb($replacement['ram'] ?? '', $replacement['storage'] ?? '') . ')'; ?>
                                                    <option value="<?= e($replacement['id'] ?? '') ?>" data-asking="<?= e((string)fromCents((int)($replacement['asking_price_cents'] ?? 0))) ?>">
                                                        <?= e($replacementLabel) ?> · <?= e(formatMoney((int)($replacement['asking_price_cents'] ?? 0))) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-sm-4">
                                            <label class="form-label small fw-medium">Agreed Replacement Value</label>
                                            <input type="number" step="0.01" min="0" name="replacement_price" class="form-control form-control-sm apple-input js-warranty-replacement-price" required>
                                        </div>
                                        <div class="col-sm-4">
                                            <label class="form-label small fw-medium">New Warranty (Days)</label>
                                            <input type="number" min="0" max="3650" name="buyer_warranty_days" class="form-control form-control-sm apple-input" value="7">
                                        </div>
                                        <div class="col-sm-4">
                                            <label class="form-label small fw-medium">Settlement Method</label>
                                            <select name="payment_method" class="form-select form-select-sm apple-input">
                                                <option value="Cash">Cash</option>
                                                <option value="GCash">GCash</option>
                                                <option value="Maya">Maya</option>
                                                <option value="Bank Transfer">Bank Transfer</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-medium">Reason</label>
                                            <input type="text" name="reason" class="form-control form-control-sm apple-input" placeholder="Fault, emergency, buyer changed mind..." required>
                                        </div>
                                        <div class="col-12 text-end">
                                            <button type="submit" class="btn btn-apple-primary btn-sm" onclick="return confirm('Complete the swap? The returned phone will become available and the replacement will be marked sold.');">Complete Swap</button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="apple-card p-4 mb-4">
    <h3 class="section-title mb-1">Device Real Warranty · Authorized Service</h3>
    <p class="section-subtitle mb-3">Manufacturer or authorized-provider coverage only. Shop refunds and swaps are handled under Personal Warranty above.</p>
    <?php if (empty($deviceWarranties)): ?>
        <div class="empty-block"><p class="text-secondary small mb-0">No active manufacturer warranties are recorded.</p></div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($deviceWarranties as $entry): ?>
                <?php
                $phone = $entry['phone'];
                $status = (string)($phone['status'] ?? 'available');
                ?>
                <div class="spec-box d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="fw-semibold"><?= e(displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '')) ?></div>
                        <div class="small text-secondary"><?= e($entry['type']) ?> · Authorized service until <?= e(formatDateDisplay($entry['until'])) ?></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="status-pill-badge <?= $status === 'sold' ? 'status-sold' : ($status === 'reserved' ? 'status-reserved' : 'status-available') ?>"><?= e(ucfirst($status)) ?> · <?= e((string)$entry['days_left']) ?> days left</span>
                        <a href="index.php?page=phone-details&amp;id=<?= e(urlencode((string)($phone['id'] ?? ''))) ?>" class="btn btn-apple-secondary btn-sm">View Unit</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="apple-card p-4 mb-4">
    <h3 class="section-title mb-3">Reserved Units</h3>
    <?php if (empty($reservedUnits)): ?>
        <div class="empty-block"><p class="text-secondary small mb-0">There are no reserved units.</p></div>
    <?php else: ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($reservedUnits as $entry): ?>
                <?php
                $phone = $entry['phone'];
                $reservation = $entry['reservation'];
                $reservationTx = findRecordById('transactions', (string)($reservation['tx_id'] ?? ''));
                $paidCents = max((int)($reservation['downpayment_cents'] ?? 0), (int)($reservationTx['paid_amount_cents'] ?? 0));
                $label = displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '');
                ?>
                <section class="spec-box d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="fw-semibold"><?= e($label) ?></div>
                        <div class="small text-secondary">
                            Reserved for <?= e($reservation['buyer_name'] ?? 'Customer') ?>
                            · Deposit <?= $paidCents > 0 ? e(formatMoney($paidCents)) : 'N/A' ?>
                            · Reservation <?= e((string)($reservationTx['id'] ?? '')) ?>
                            · Deadline <?= e(formatDateDisplay($entry['deadline'])) ?>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="status-pill-badge <?= $entry['days_left'] <= 1 ? 'status-reserved' : 'status-available' ?>">
                            <?= e($entry['days_left'] > 0 ? $entry['days_left'] . ' days left' : ($entry['days_left'] === 0 ? 'Due today' : 'Expired')) ?>
                        </span>
                        <a href="index.php?page=reservations" class="btn btn-apple-secondary btn-sm">Manage Reservation</a>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="apple-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="section-title mb-0">Claim History</h3>
        <span class="badge-apple"><?= e((string)count($claims)) ?> Records</span>
    </div>
    <?php if (empty($claims)): ?>
        <div class="empty-block"><p class="text-secondary small mb-0">No warranty claims recorded yet.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table apple-table align-middle mb-0">
                <thead>
                    <tr><th>Date</th><th>Device / Customer</th><th>Outcome</th><th>Refund / Difference</th><th>Reason</th></tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($claims, 0, 30) as $claim): ?>
                        <?php
                        $refundCents = (int)($claim['refunded_amount_cents'] ?? 0);
                        $cashDiffCents = (int)($claim['cash_difference_cents'] ?? 0);
                        ?>
                        <tr>
                            <td class="small"><?= e(formatDateTimeDisplay($claim['created_at'] ?? ($claim['date'] ?? ''))) ?></td>
                            <td>
                                <div class="small fw-medium"><?= e($claim['device_label'] ?? '') ?></div>
                                <div class="small text-secondary"><?= e($claim['counterparty_name'] ?? '') ?> · <?= e($claim['transaction_id'] ?? '') ?></div>
                            </td>
                            <td class="small fw-medium"><?= e($claim['claim_type'] ?? '') ?></td>
                            <td class="small">
                                <?php if (array_key_exists('refunded_amount_cents', $claim)): ?>
                                    Refund <?= e(formatMoney($refundCents)) ?>
                                    <?php if (!empty($claim['retained_fee_cents'])): ?> · Retained <?= e(formatMoney((int)$claim['retained_fee_cents'])) ?><?php endif; ?>
                                <?php else: ?>
                                    <?= $cashDiffCents > 0 ? 'Customer paid ' : ($cashDiffCents < 0 ? 'Refunded ' : 'Even swap') ?><?= $cashDiffCents !== 0 ? e(formatMoney(abs($cashDiffCents))) : '' ?>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?= e($claim['reason'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>