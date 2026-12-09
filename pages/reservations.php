<?php

declare(strict_types=1);

$inventory = readData('inventory');
$transactions = readData('transactions');
$settings = getSettings();
$today = strtotime(date('Y-m-d'));
$availablePhones = array_values(array_filter($inventory, static fn(array $phone): bool => ($phone['status'] ?? '') === 'available'));
$reservations = [];

foreach ($inventory as $phone) {
    if (($phone['status'] ?? '') !== 'reserved' || !is_array($phone['reservation'] ?? null)) {
        continue;
    }
    $reservation = $phone['reservation'];
    $transaction = findRecordById('transactions', (string)($reservation['tx_id'] ?? ''));
    $deadline = getReservationDeadline($reservation);
    $deadlineTs = strtotime($deadline) ?: $today;
    $daysLeft = (int)floor(($deadlineTs - $today) / 86400);
    $paidCents = max((int)($reservation['downpayment_cents'] ?? 0), (int)($transaction['paid_amount_cents'] ?? 0));
    $agreedCents = (int)($reservation['agreed_price_cents'] ?? ($transaction['total_amount_cents'] ?? 0));
    $balanceCents = max(0, (int)($transaction['balance_due_cents'] ?? ($reservation['balance_due_cents'] ?? ($agreedCents - $paidCents))));
    $costCents = calculateTotalCostBasis(
        (int)($phone['purchase_price_cents'] ?? 0),
        (int)($phone['additional_expenses_cents'] ?? 0)
    );

    $reservations[] = [
        'phone' => $phone,
        'reservation' => $reservation,
        'transaction' => $transaction,
        'deadline' => $deadline,
        'days_left' => $daysLeft,
        'paid_cents' => $paidCents,
        'agreed_cents' => $agreedCents,
        'balance_cents' => $balanceCents,
        'cost_cents' => $costCents,
        'potential_profit_cents' => $agreedCents - $costCents,
    ];
}

usort($reservations, static fn(array $a, array $b): int => strcmp($a['deadline'], $b['deadline']));
$pipeline = getReservationPipelineMetrics($inventory);
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h2 class="section-title mb-1">Reservations</h2>
        <p class="section-subtitle mb-0">Manage deposits, deadlines, unit changes, completion, and cancellations. Overdue reservations release on the next app request; paid deposits are forfeited and recorded as income.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <span class="badge-apple"><?= e((string)$pipeline['count']) ?> Active</span>
        <span class="badge-apple">Deposits <?= e(formatMoney($pipeline['deposits_held_cents'])) ?></span>
        <span class="badge-apple">Due <?= e(formatMoney($pipeline['balance_due_cents'])) ?></span>
        <span class="badge-apple">Potential Profit <?= e(formatMoney($pipeline['potential_profit_cents'])) ?></span>
    </div>
</div>

<?php if (empty($reservations)): ?>
    <div class="apple-card p-5 text-center">
        <h3 class="h6 fw-semibold mb-1">No active reservations</h3>
        <p class="small text-secondary mb-3">Reserve an available unit from Sales to manage it here.</p>
        <a href="index.php?page=sales" class="btn btn-apple-primary btn-sm">Go to Sales</a>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($reservations as $entry): ?>
            <?php
            $phone = $entry['phone'];
            $reservation = $entry['reservation'];
            $transaction = $entry['transaction'] ?? [];
            $txId = (string)($reservation['tx_id'] ?? '');
            $phoneId = (string)($phone['id'] ?? '');
            $deviceLabel = displayDeviceName($phone['brand'] ?? '', $phone['model'] ?? '');
            $dayText = $entry['days_left'] > 0 ? $entry['days_left'] . ' days left' : ($entry['days_left'] === 0 ? 'Due today' : 'Expired');
            $dayClass = $entry['days_left'] <= 0 ? 'status-repair' : ($entry['days_left'] <= 1 ? 'status-reserved' : 'status-available');
            ?>
            <section class="apple-card p-4">
                <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
                    <div>
                        <div class="small text-secondary text-uppercase fw-semibold"><?= e($phone['brand'] ?? '') ?></div>
                        <h3 class="h5 fw-semibold mb-1"><?= e(displayModelName($phone['brand'] ?? '', $phone['model'] ?? '')) ?></h3>
                        <div class="small text-secondary">
                            <?= e($reservation['buyer_name'] ?? 'Reserved Buyer') ?>
                            <?= !empty($reservation['buyer_contact']) ? '· ' . e($reservation['buyer_contact']) : '' ?>
                            · <?= e($txId) ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="status-pill-badge <?= e($dayClass) ?>"><?= e($dayText) ?></span>
                        <div class="small text-secondary mt-1">Deadline <?= e(formatDateDisplay($entry['deadline'])) ?></div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-3"><div class="spec-box"><div class="spec-label">Agreed</div><div class="spec-val"><?= e(formatMoney($entry['agreed_cents'])) ?></div></div></div>
                    <div class="col-6 col-md-3"><div class="spec-box"><div class="spec-label">Paid / Deposit</div><div class="spec-val"><?= e(formatMoney($entry['paid_cents'])) ?></div></div></div>
                    <div class="col-6 col-md-3"><div class="spec-box"><div class="spec-label">Balance</div><div class="spec-val"><?= e(formatMoney($entry['balance_cents'])) ?></div></div></div>
                    <div class="col-6 col-md-3"><div class="spec-box"><div class="spec-label">Potential Profit</div><div class="spec-val <?= $entry['potential_profit_cents'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= e(formatMoney($entry['potential_profit_cents'])) ?></div></div></div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-xl-3">
                        <details class="border rounded-3 p-3 h-100">
                            <summary class="fw-semibold small">Add Downpayment</summary>
                            <?php if ($entry['balance_cents'] <= 0): ?>
                                <p class="small text-secondary mt-2 mb-0">This reservation has no balance due.</p>
                            <?php else: ?>
                                <form method="post" action="actions/transaction_action.php" class="row g-2 mt-1">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="record_payment">
                                    <input type="hidden" name="transaction_id" value="<?= e($txId) ?>">
                                    <input type="hidden" name="date" value="<?= e(date('Y-m-d')) ?>">
                                    <input type="hidden" name="notes" value="Additional reservation downpayment for <?= e($deviceLabel) ?>">
                                    <div class="col-12">
                                        <label class="form-label small">Amount</label>
                                        <input type="number" step="0.01" min="0.01" max="<?= e((string)fromCents($entry['balance_cents'])) ?>" name="amount" class="form-control form-control-sm apple-input" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small">Method</label>
                                        <select name="method" class="form-select form-select-sm apple-input">
                                            <option value="Cash">Cash</option><option value="GCash">GCash</option><option value="Maya">Maya</option><option value="Bank Transfer">Bank Transfer</option>
                                        </select>
                                    </div>
                                    <div class="col-12"><button type="submit" class="btn btn-apple-secondary btn-sm w-100">Record Payment</button></div>
                                </form>
                            <?php endif; ?>
                        </details>
                    </div>
                    <div class="col-12 col-xl-3">
                        <details class="border rounded-3 p-3 h-100">
                            <summary class="fw-semibold small">Proceed to Full Payment</summary>
                            <form method="post" action="actions/transaction_action.php" class="row g-2 mt-1 js-confirm-sale">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="create_sale">
                                <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                                <input type="hidden" name="deal_type" value="direct_sale">
                                <input type="hidden" name="date" value="<?= e(date('Y-m-d')) ?>">
                                <input type="hidden" name="buyer_name" value="<?= e($reservation['buyer_name'] ?? '') ?>">
                                <input type="hidden" name="buyer_contact" value="<?= e($reservation['buyer_contact'] ?? '') ?>">
                                <input type="hidden" name="selling_expenses" value="0">
                                <div class="col-12">
                                    <label class="form-label small">Final Agreed Price</label>
                                    <input type="number" step="0.01" min="0.01" name="sale_price" class="form-control form-control-sm apple-input" value="<?= e((string)fromCents($entry['agreed_cents'])) ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small">Personal Warranty for Buyer (Days)</label>
                                    <input type="number" min="0" max="3650" name="buyer_warranty_days" class="form-control form-control-sm apple-input" value="7">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small">Payment Method</label>
                                    <select name="payment_method" class="form-select form-select-sm apple-input">
                                        <option value="Cash">Cash</option><option value="GCash">GCash</option><option value="Maya">Maya</option><option value="Bank Transfer">Bank Transfer</option>
                                    </select>
                                </div>
                                <div class="col-12"><button type="submit" class="btn btn-apple-primary btn-sm w-100">Complete Sale</button></div>
                            </form>
                        </details>
                    </div>
                    <div class="col-12 col-xl-3">
                        <details class="border rounded-3 p-3 h-100">
                            <summary class="fw-semibold small">Change Reserved Unit</summary>
                            <?php if (empty($availablePhones)): ?>
                                <p class="small text-secondary mt-2 mb-0">No other available units to replace this reservation.</p>
                            <?php else: ?>
                                <form method="post" action="actions/transaction_action.php" class="row g-2 mt-1">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="replace_reservation">
                                    <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                                    <div class="col-12">
                                        <label class="form-label small">Available Unit</label>
                                        <select name="replacement_phone_id" class="form-select form-select-sm apple-input" required>
                                            <option value="">Choose unit...</option>
                                            <?php foreach ($availablePhones as $replacement): ?>
                                                <option value="<?= e($replacement['id'] ?? '') ?>"><?= e(displayDeviceName($replacement['brand'] ?? '', $replacement['model'] ?? '')) ?> · <?= e(formatMoney((int)($replacement['asking_price_cents'] ?? 0))) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small">Convenience Fee (Optional)</label>
                                        <input type="number" step="0.01" min="0" name="convenience_fee" class="form-control form-control-sm apple-input" value="0.00">
                                    </div>
                                    <input type="hidden" name="payment_method" value="<?= e($reservation['payment_method'] ?? 'Cash') ?>">
                                    <div class="col-12"><button type="submit" class="btn btn-apple-secondary btn-sm w-100">Change Unit</button></div>
                                </form>
                            <?php endif; ?>
                        </details>
                    </div>
                    <div class="col-12 col-xl-3">
                        <details class="border rounded-3 p-3 h-100">
                            <summary class="fw-semibold small">Cancel Reservation</summary>
                            <form method="post" action="actions/transaction_action.php" class="row g-2 mt-1">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="cancel_reservation">
                                <input type="hidden" name="phone_id" value="<?= e($phoneId) ?>">
                                <div class="col-12">
                                    <label class="form-label small">Deposit Handling</label>
                                    <select name="downpayment_action" class="form-select form-select-sm apple-input">
                                        <option value="refund">Refund all money paid</option>
                                        <option value="forfeit">No refund, keep deposit</option>
                                    </select>
                                </div>
                                <input type="hidden" name="payment_method" value="<?= e($reservation['payment_method'] ?? 'Cash') ?>">
                                <div class="col-12">
                                    <label class="form-label small">Reason</label>
                                    <input type="text" name="cancellation_reason" class="form-control form-control-sm apple-input" placeholder="Buyer changed mind, emergency...">
                                </div>
                                <div class="col-12"><button type="submit" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Cancel this reservation?');">Cancel</button></div>
                            </form>
                        </details>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>