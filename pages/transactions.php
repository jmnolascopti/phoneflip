<?php

declare(strict_types=1);

$transactions = readData('transactions');
$dealItems = readData('deal_items');
$payments = readData('payments');

$filterType = trim((string)($_GET['type'] ?? 'all'));
$filterPayment = trim((string)($_GET['payment'] ?? 'all'));
$search = trim((string)($_GET['q'] ?? ''));

$itemsByTx = [];
foreach ($dealItems as $item) {
    $itemsByTx[$item['transaction_id'] ?? ''][] = $item;
}

$filtered = array_filter($transactions, static function (array $tx) use ($filterType, $filterPayment, $search, $itemsByTx): bool {
    if ($filterType !== 'all' && ($tx['type'] ?? '') !== $filterType) {
        return false;
    }
    if ($filterPayment !== 'all' && ($tx['payment_status'] ?? 'paid') !== $filterPayment) {
        return false;
    }
    if ($search !== '') {
        $deviceNames = array_map(static fn(array $i): string => (string)($i['device_label'] ?? ''), $itemsByTx[$tx['id'] ?? ''] ?? []);
        $haystack = strtolower(implode(' ', array_merge([
            $tx['id'] ?? '',
            $tx['counterparty_name'] ?? '',
            $tx['counterparty_contact'] ?? '',
            $tx['notes'] ?? '',
            $tx['device_label'] ?? '',
        ], $deviceNames)));
        if (!str_contains($haystack, strtolower($search))) {
            return false;
        }
    }
    return true;
});

$filtered = array_reverse(array_values($filtered));
$recentPayments = array_slice(array_reverse($payments), 0, 15);
$netCashFlowCents = calculateCashFlow($payments);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div class="d-flex align-items-center gap-3">
        <span class="badge-apple"><?= e((string)count($filtered)) ?> Transactions</span>
        <span class="small text-secondary">Net Cash Flow: <strong class="<?= $netCashFlowCents >= 0 ? 'text-success' : 'text-danger' ?>"><?= e(formatMoney($netCashFlowCents)) ?></strong></span>
    </div>
    <div class="d-flex gap-2 flex-wrap transactions-header">
        <a href="index.php?page=purchases" class="btn btn-apple-secondary btn-sm flex-fill">
            <i data-lucide="plus-circle" class="icon-sm"></i>
            <span>New Purchase</span>
        </a>
        <a href="index.php?page=sales" class="btn btn-apple-primary btn-sm flex-fill">
            <i data-lucide="badge-dollar-sign" class="icon-sm"></i>
            <span>Record Sale</span>
        </a>
        <a href="index.php?page=trade-ins" class="btn btn-apple-secondary btn-sm flex-fill">
            <i data-lucide="repeat" class="icon-sm"></i>
            <span>Trade-In</span>
        </a>
    </div>
</div>

<div class="apple-card p-3 mb-4">
    <form method="get" action="index.php" class="row g-2 align-items-end">
        <input type="hidden" name="page" value="transactions">
        <div class="col-12 col-md-4">
            <label class="form-label small text-secondary mb-1">Search ID, Device, or Counterparty</label>
            <input type="text" name="q" class="form-control form-control-sm apple-input" placeholder="TXN-..., iPhone, buyer name..." value="<?= e($search) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small text-secondary mb-1">Transaction Type</label>
            <select name="type" class="form-select form-select-sm apple-input">
                <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All Types</option>
                <option value="purchase" <?= $filterType === 'purchase' ? 'selected' : '' ?>>Purchases</option>
                <option value="sale" <?= $filterType === 'sale' ? 'selected' : '' ?>>Sales</option>
                <option value="reservation" <?= $filterType === 'reservation' ? 'selected' : '' ?>>Reservations</option>
                <option value="trade_in" <?= $filterType === 'trade_in' ? 'selected' : '' ?>>Trade-Ins</option>
                <option value="forfeited_deposit" <?= $filterType === 'forfeited_deposit' ? 'selected' : '' ?>>Forfeited Deposits</option>
                <option value="convenience_fee" <?= $filterType === 'convenience_fee' ? 'selected' : '' ?>>Convenience Fees</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small text-secondary mb-1">Settlement Status</label>
            <select name="payment" class="form-select form-select-sm apple-input">
                <option value="all" <?= $filterPayment === 'all' ? 'selected' : '' ?>>All Settlements</option>
                <option value="paid" <?= $filterPayment === 'paid' ? 'selected' : '' ?>>Fully Settled</option>
                <option value="partial" <?= $filterPayment === 'partial' ? 'selected' : '' ?>>Partial Balance</option>
                <option value="unpaid" <?= $filterPayment === 'unpaid' ? 'selected' : '' ?>>Unpaid / Pending</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-apple-primary btn-sm w-100">Filter</button>
            <a href="index.php?page=transactions" class="btn btn-apple-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="apple-card p-0 overflow-hidden">
            <?php if (empty($filtered)): ?>
                <div class="p-5 text-center">
                    <p class="text-secondary mb-0">No transactions match your current filter criteria.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Date & Ref</th>
                                <th>Type</th>
                                <th>Devices & Party</th>
                                <th>Deal Value</th>
                                <th>Profit</th>
                                <th>Settlement</th>
                                <th class="pe-4 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($filtered as $tx): ?>
                                <?php
                                $txId = (string)($tx['id'] ?? '');
                                $type = (string)($tx['type'] ?? '');
                                $items = $itemsByTx[$txId] ?? [];
                                $balanceDue = (int)($tx['balance_due_cents'] ?? 0);
                                $profit = (int)($tx['net_profit_cents'] ?? 0);
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="small fw-medium"><?= e(formatDateDisplay($tx['date'] ?? '')) ?></div>
                                        <div class="small text-secondary font-monospace"><?= e($txId) ?></div>
                                    </td>
                                    <td>
                                        <?php
                                        $typeBadge = match ($type) {
                                            'purchase' => 'status-reserved',
                                            'sale'     => 'status-available',
                                            'reservation' => 'status-reserved',
                                            'trade_in' => 'badge-apple',
                                            'forfeited_deposit' => 'status-available',
                                            'convenience_fee' => 'status-available',
                                            default    => '',
                                        };
                                        ?>
                                        <span class="status-pill-badge <?= e($typeBadge) ?>">
                                            <?= e(ucfirst(str_replace('_', '-', $type))) ?>
                                        </span>
                                        <?php if ($type === 'reservation' && !empty($tx['status']) && $tx['status'] !== 'active'): ?>
                                            <div class="small text-secondary mt-1"><?= e(ucwords(str_replace('_', ' ', (string)$tx['status']))) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php foreach ($items as $it): ?>
                                            <div class="small fw-medium">
                                                <span class="<?= ($it['direction'] ?? '') === 'in' ? 'text-success' : 'text-primary' ?>">
                                                    <?= ($it['direction'] ?? '') === 'in' ? '↓' : '↑' ?>
                                                </span>
                                                <?php if (!empty($it['phone_id'])): ?>
                                                    <a href="index.php?page=phone-details&id=<?= e(urlencode((string)$it['phone_id'])) ?>" class="text-decoration-none text-dark"><?= e($it['device_label'] ?? '') ?></a>
                                                <?php else: ?>
                                                    <span class="text-dark"><?= e($it['device_label'] ?? '') ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        <?php if (empty($items) && !empty($tx['device_label'])): ?>
                                            <a href="index.php?page=phone-details&id=<?= e(urlencode((string)($tx['phone_id'] ?? ''))) ?>" class="small fw-medium text-decoration-none text-dark">
                                                <?= e($tx['device_label']) ?>
                                            </a>
                                        <?php endif; ?>
                                        <div class="small text-secondary"><?= e($tx['counterparty_name'] ?? '') ?></div>
                                    </td>
                                    <td class="fw-semibold"><?= e(formatMoney((int)($tx['total_amount_cents'] ?? 0))) ?></td>
                                    <td>
                                        <?php if ($type === 'purchase'): ?>
                                            <span class="small text-secondary">—</span>
                                        <?php else: ?>
                                            <span class="small fw-semibold <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>">
                                                <?= e(formatMoney($profit)) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($balanceDue > 0): ?>
                                            <span class="status-pill-badge status-repair">
                                                Due: <?= e(formatMoney($balanceDue)) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="status-pill-badge status-available">Settled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <?php if ($balanceDue > 0): ?>
                                            <button type="button"
                                                    class="btn btn-apple-primary btn-sm js-open-settle"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#settlePaymentModal"
                                                    data-tx-id="<?= e($txId) ?>"
                                                    data-balance="<?= e((string)fromCents($balanceDue)) ?>">
                                                Settle
                                            </button>
                                        <?php else: ?>
                                            <span class="small text-secondary"><?= e($tx['payment_method'] ?? '') ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="apple-card p-4">
            <h2 class="section-title mb-1">Cash Payment Ledger</h2>
            <p class="section-subtitle mb-3">Actual money inflows & outflows in <code>data/payments.txt</code>.</p>

            <?php if (empty($recentPayments)): ?>
                <div class="empty-block">
                    <p class="text-secondary small mb-0">No cash movements logged yet.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($recentPayments as $pay): ?>
                        <?php $isIn = ($pay['direction'] ?? 'in') === 'in'; ?>
                        <div class="spec-box ledger-entry d-flex justify-content-between align-items-center gap-2">
                            <div class="ledger-entry-label flex-grow-1">
                                <div class="small fw-medium"><?= e($pay['notes'] ?? $pay['transaction_id'] ?? '') ?></div>
                                <div class="small text-secondary"><?= e(formatDateDisplay($pay['date'] ?? '')) ?> • <?= e($pay['method'] ?? '') ?></div>
                            </div>
                            <div class="ledger-entry-amount fw-bold <?= $isIn ? 'text-success' : 'text-danger' ?>">
                                <?= $isIn ? '+' : '-' ?><?= e(formatMoney((int)($pay['amount_cents'] ?? 0))) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="settlePaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="actions/transaction_action.php" class="modal-content apple-modal">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="record_payment">
            <input type="hidden" name="transaction_id" id="settleTxIdInput">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Record Balance Settlement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-medium">Transaction Reference</label>
                    <input type="text" id="settleTxDisplay" class="form-control apple-input" readonly>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Settlement Date *</label>
                        <input type="date" name="date" class="form-control apple-input" value="<?= e(formatDateInputValue(date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Amount *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="settleAmountInput" class="form-control apple-input" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Method</label>
                        <select name="method" class="form-select apple-input">
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                            <option value="Maya">Maya</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Reference #</label>
                        <input type="text" name="reference" class="form-control apple-input" placeholder="Optional ref">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-medium">Notes</label>
                        <input type="text" name="notes" class="form-control apple-input" placeholder="Remaining balance paid">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-apple-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-apple-primary">Save Payment</button>
            </div>
        </form>
    </div>
</div>