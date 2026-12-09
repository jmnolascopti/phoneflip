<?php

declare(strict_types=1);

$expenses = readData('expenses');
$inventory = readData('inventory');

$filterCategory = trim((string)($_GET['category'] ?? 'all'));
$filterType = trim((string)($_GET['cap'] ?? 'all'));

$phonesById = [];
foreach ($inventory as $p) {
    $phonesById[$p['id'] ?? ''] = $p;
}

$filtered = array_filter($expenses, static function (array $exp) use ($filterCategory, $filterType): bool {
    if ($filterCategory !== 'all' && strcasecmp((string)($exp['category'] ?? ''), $filterCategory) !== 0) {
        return false;
    }
    if ($filterType === 'capitalized' && empty($exp['capitalized'])) {
        return false;
    }
    if ($filterType === 'overhead' && !empty($exp['capitalized'])) {
        return false;
    }
    return true;
});

$filtered = array_reverse(array_values($filtered));

$totalExpensesCents = 0;
$capitalizedTotalCents = 0;
$overheadTotalCents = 0;
foreach ($expenses as $exp) {
    $amt = (int)($exp['amount_cents'] ?? 0);
    $totalExpensesCents += $amt;
    if (!empty($exp['capitalized'])) {
        $capitalizedTotalCents += $amt;
    } else {
        $overheadTotalCents += $amt;
    }
}

$categories = [
    'Repair & Refurb',
    'Accessories & Parts',
    'Shipping & Fees',
    'Marketing & Boosts',
    'Packaging',
    'General Overhead',
];
?>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Total Logged Expenses</span>
                <span class="kpi-icon bg-danger-subtle text-danger"><i data-lucide="receipt"></i></span>
            </div>
            <div class="kpi-value"><?= e(formatMoney($totalExpensesCents)) ?></div>
            <div class="kpi-meta"><?= e((string)count($expenses)) ?> total entries</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Capitalized Unit Costs</span>
                <span class="kpi-icon bg-primary-subtle text-primary"><i data-lucide="wrench"></i></span>
            </div>
            <div class="kpi-value"><?= e(formatMoney($capitalizedTotalCents)) ?></div>
            <div class="kpi-meta">Added directly to unit cost basis</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="apple-card kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Operating & Selling Overhead</span>
                <span class="kpi-icon bg-warning-subtle text-warning"><i data-lucide="layers"></i></span>
            </div>
            <div class="kpi-value"><?= e(formatMoney($overheadTotalCents)) ?></div>
            <div class="kpi-meta">Delivery, ads, packaging & general</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-4">
        <div class="apple-card p-4">
            <h2 class="section-title mb-1">Log New Expense</h2>
            <p class="section-subtitle mb-3">Attach repairs/parts to a specific unit or log general desk overhead.</p>

            <form method="post" action="actions/expense_action.php" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_expense">

                <div class="mb-3">
                    <label class="form-label small fw-medium">Expense Title *</label>
                    <input type="text" name="title" class="form-control apple-input" placeholder="e.g., Original Battery Replacement" required>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-medium">Category</label>
                        <select name="category" class="form-select apple-input">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium">Amount *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control apple-input" placeholder="0.00" required>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-medium">Date *</label>
                        <input type="date" name="date" class="form-control apple-input" value="<?= e(formatDateInputValue(date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium">Payment Method</label>
                        <select name="payment_method" class="form-select apple-input">
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                            <option value="Maya">Maya</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-medium">Link to Phone Unit (Optional)</label>
                    <select name="phone_id" id="expensePhoneSelect" class="form-select apple-input">
                        <option value="">General Business Expense (No specific unit)</option>
                        <?php foreach ($inventory as $p): ?>
                            <option value="<?= e($p['id']) ?>">
                                <?= e(displayDeviceName($p['brand'] ?? '', $p['model'] ?? '') . ' [' . ($p['id'] ?? '') . ']') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="capitalized" value="1" id="capitalizeUnitCostCheck" checked>
                        <label class="form-check-label small" for="capitalizeUnitCostCheck">
                            Capitalize into unit's Cost Basis (when linked to a phone)
                        </label>
                    </div>
                    <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" name="record_cash_out" value="1" id="recordCashOutCheck" checked>
                        <label class="form-check-label small" for="recordCashOutCheck">
                            Deduct from Cash Payment Ledger
                        </label>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-medium">Receipt Attachment (JPG, PNG, WEBP, PDF)</label>
                    <input type="file" name="receipt" class="form-control apple-input" accept="image/jpeg,image/png,image/webp,application/pdf">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-medium">Notes</label>
                    <textarea name="notes" rows="2" class="form-control apple-input" placeholder="Supplier, technician, or tracking info..."></textarea>
                </div>

                <button type="submit" class="btn btn-apple-primary w-100">Save Expense</button>
            </form>
        </div>
    </div>

    <div class="col-12 col-xl-8">
        <div class="apple-card p-3 mb-3">
            <form method="get" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="expenses">
                <div class="col-sm-5">
                    <label class="form-label small text-secondary mb-1">Category</label>
                    <select name="category" class="form-select form-select-sm apple-input">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= strcasecmp($filterCategory, $cat) === 0 ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4">
                    <label class="form-label small text-secondary mb-1">Cost Treatment</label>
                    <select name="cap" class="form-select form-select-sm apple-input">
                        <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All Expenses</option>
                        <option value="capitalized" <?= $filterType === 'capitalized' ? 'selected' : '' ?>>Capitalized (Unit Cost)</option>
                        <option value="overhead" <?= $filterType === 'overhead' ? 'selected' : '' ?>>Overhead / Selling</option>
                    </select>
                </div>
                <div class="col-sm-3 d-flex gap-2">
                    <button type="submit" class="btn btn-apple-primary btn-sm w-100">Filter</button>
                    <a href="index.php?page=expenses" class="btn btn-apple-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <div class="apple-card p-0 overflow-hidden">
            <?php if (empty($filtered)): ?>
                <div class="p-5 text-center">
                    <p class="text-secondary mb-0">No expenses recorded matching your filter.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Date</th>
                                <th>Description & Unit</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Receipt</th>
                                <th class="pe-4 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($filtered as $exp): ?>
                                <?php
                                $linkedPhone = $phonesById[$exp['phone_id'] ?? ''] ?? null;
                                $isCap = !empty($exp['capitalized']);
                                ?>
                                <tr>
                                    <td class="ps-4 small"><?= e(formatDateDisplay($exp['date'] ?? '')) ?></td>
                                    <td>
                                        <div class="fw-medium"><?= e($exp['title'] ?? '') ?></div>
                                        <?php if ($linkedPhone !== null): ?>
                                            <a href="index.php?page=phone-details&id=<?= e(urlencode((string)$linkedPhone['id'])) ?>" class="small text-decoration-none">
                                                <?= e(displayDeviceName($linkedPhone['brand'] ?? '', $linkedPhone['model'] ?? '')) ?>
                                            </a>
                                            <?php if ($isCap): ?>
                                                <span class="badge-apple ms-1">Capitalized</span>
                                            <?php endif; ?>
                                        <?php elseif (!empty($exp['notes'])): ?>
                                            <div class="small text-secondary"><?= e($exp['notes']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="status-pill-badge"><?= e($exp['category'] ?? '') ?></span></td>
                                    <td class="fw-semibold text-danger"><?= e(formatMoney((int)($exp['amount_cents'] ?? 0))) ?></td>
                                    <td>
                                        <?php if (!empty($exp['receipt_path'])): ?>
                                            <a href="<?= e($exp['receipt_path']) ?>" target="_blank" class="link-apple">View</a>
                                        <?php else: ?>
                                            <span class="small text-secondary">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <form method="post" action="actions/expense_action.php" class="d-inline" onsubmit="return confirm('Delete this expense? If capitalized, it will also deduct from the unit cost basis.');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_expense">
                                            <input type="hidden" name="expense_id" value="<?= e($exp['id'] ?? '') ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>