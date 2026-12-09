<?php

declare(strict_types=1);

$inventory = readData('inventory');
$brands = readData('brands');
$templates = readData('templates');
$phoneModels = readData('phone_models');
$settings = getSettings();

$search = trim((string)($_GET['q'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? 'all'));
$filterCategory = trim((string)($_GET['category'] ?? 'all'));
if (!in_array($filterCategory, ['all', 'phone', 'other'], true)) {
    $filterCategory = 'all';
}
$filterBrand = trim((string)($_GET['brand'] ?? 'all'));
$filterCondition = trim((string)($_GET['condition'] ?? 'all'));
$sortBy = trim((string)($_GET['sort'] ?? 'newest'));
$currentPageNum = max(1, (int)($_GET['p'] ?? 1));
$perPage = max(5, (int)($settings['items_per_page'] ?? 15));
$statusTabCounts = ['all' => count($inventory), 'available' => 0, 'reserved' => 0, 'repair' => 0, 'sold' => 0];
foreach ($inventory as $item) {
    $itemStatus = (string)($item['status'] ?? 'available');
    if (isset($statusTabCounts[$itemStatus])) {
        $statusTabCounts[$itemStatus]++;
    }
}
$categoryTabCounts = ['all' => count($inventory), 'phone' => 0, 'other' => 0];
foreach ($inventory as $item) {
    $itemCategory = (string)($item['item_category'] ?? 'phone');
    $itemCategory = $itemCategory === 'other' ? 'other' : 'phone';
    $categoryTabCounts[$itemCategory]++;
}

$filtered = array_filter($inventory, static function (array $phone) use ($search, $filterStatus, $filterCategory, $filterBrand, $filterCondition): bool {
    $itemCategory = (string)($phone['item_category'] ?? 'phone');
    $itemCategory = $itemCategory === 'other' ? 'other' : 'phone';
    if ($filterCategory !== 'all' && $itemCategory !== $filterCategory) {
        return false;
    }
    if ($filterStatus !== 'all' && ($phone['status'] ?? 'available') !== $filterStatus) {
        return false;
    }
    if ($filterBrand !== 'all' && strcasecmp((string)($phone['brand'] ?? ''), $filterBrand) !== 0) {
        return false;
    }
    if ($filterCondition !== 'all' && strcasecmp((string)($phone['condition'] ?? ''), $filterCondition) !== 0) {
        return false;
    }
    if ($search !== '') {
        $haystack = strtolower(implode(' ', [
            $phone['id'] ?? '',
            $phone['brand'] ?? '',
            $phone['model'] ?? '',
            $phone['storage'] ?? '',
            $phone['color'] ?? '',
            $phone['imei'] ?? '',
            $phone['serial_number'] ?? '',
            $phone['notes'] ?? '',
        ]));
        if (!str_contains($haystack, strtolower($search))) {
            return false;
        }
    }
    return true;
});

$filtered = array_values($filtered);

usort($filtered, static function (array $a, array $b) use ($sortBy): int {
    $costA = calculateTotalCostBasis((int)($a['purchase_price_cents'] ?? 0), (int)($a['additional_expenses_cents'] ?? 0));
    $costB = calculateTotalCostBasis((int)($b['purchase_price_cents'] ?? 0), (int)($b['additional_expenses_cents'] ?? 0));
    $askA = (int)($a['asking_price_cents'] ?? 0);
    $askB = (int)($b['asking_price_cents'] ?? 0);

    return match ($sortBy) {
        'oldest'     => strcmp((string)($a['purchase_date'] ?? ''), (string)($b['purchase_date'] ?? '')),
        'cost_desc'  => $costB <=> $costA,
        'cost_asc'   => $costA <=> $costB,
        'ask_desc'   => $askB <=> $askA,
        'ask_asc'    => $askA <=> $askB,
        default      => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')),
    };
});

$totalFiltered = count($filtered);
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
$currentPageNum = min($currentPageNum, $totalPages);
$offset = ($currentPageNum - 1) * $perPage;
$pagedItems = array_slice($filtered, $offset, $perPage);

$activeUnitsCount = 0;
$activeCapitalCents = 0;
$activeAskingCents = 0;
foreach ($inventory as $item) {
    if (in_array($item['status'] ?? 'available', ['available', 'reserved', 'repair'], true)) {
        $activeUnitsCount++;
        $activeCapitalCents += calculateTotalCostBasis((int)($item['purchase_price_cents'] ?? 0), (int)($item['additional_expenses_cents'] ?? 0));
        $activeAskingCents += (int)($item['asking_price_cents'] ?? 0);
    }
}

$catalogJson = json_encode($phoneModels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge-apple"><?= e((string)$activeUnitsCount) ?> Active Units</span>
            <span class="text-secondary small">Capital: <strong><?= e(formatMoney($activeCapitalCents)) ?></strong></span>
            <span class="text-secondary small">• Est. Retail: <strong><?= e(formatMoney($activeAskingCents)) ?></strong></span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php?page=settings#catalogSection" class="btn btn-apple-secondary btn-sm">
            <i data-lucide="folder-cog" class="icon-sm"></i>
            <span>Manage Brands & Models</span>
        </a>
        <button type="button" class="btn btn-apple-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPhoneModal">
            <i data-lucide="plus" class="icon-sm"></i>
            <span>Add Phone Unit</span>
        </button>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <?php
    $categoryTabs = ['all' => 'All Items', 'phone' => 'Phones', 'other' => 'Other Products'];
    foreach ($categoryTabs as $categoryValue => $categoryLabel):
        $categoryQuery = $_GET;
        $categoryQuery['page'] = 'inventory';
        $categoryQuery['category'] = $categoryValue;
        $categoryQuery['status'] = 'all';
        unset($categoryQuery['p']);
    ?>
        <li class="nav-item">
            <a class="nav-link <?= $filterCategory === $categoryValue ? 'active' : '' ?>" href="index.php?<?= e(http_build_query($categoryQuery)) ?>">
                <?= e($categoryLabel) ?> <span class="badge text-bg-light ms-1"><?= e((string)$categoryTabCounts[$categoryValue]) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<ul class="nav nav-tabs mb-3">
    <?php
    $inventoryTabs = [
        'all' => 'All Units',
        'available' => 'Available',
        'reserved' => 'Reserved',
        'repair' => 'In Repair',
        'sold' => 'Sold',
    ];
    foreach ($inventoryTabs as $statusValue => $statusLabel):
        $tabQuery = $_GET;
        $tabQuery['page'] = 'inventory';
        $tabQuery['status'] = $statusValue;
        unset($tabQuery['p']);
    ?>
        <li class="nav-item">
            <a class="nav-link <?= $filterStatus === $statusValue ? 'active' : '' ?>" href="index.php?<?= e(http_build_query($tabQuery)) ?>">
                <?= e($statusLabel) ?> <span class="badge text-bg-light ms-1"><?= e((string)$statusTabCounts[$statusValue]) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="apple-card p-3 mb-4">
    <form method="get" action="index.php" class="row g-2 align-items-end">
        <input type="hidden" name="page" value="inventory">
        <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
        <input type="hidden" name="category" value="<?= e($filterCategory) ?>">
        <div class="col-12 col-md-5">
            <label class="form-label small text-secondary mb-1">Search Inventory / IMEI / Serial</label>
            <input type="text" name="q" class="form-control form-control-sm apple-input"
                   placeholder="iPhone 15, IMEI, color, notes..." value="<?= e($search) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-secondary mb-1">Brand</label>
            <select name="brand" class="form-select form-select-sm apple-input">
                <option value="all">All Brands</option>
                <?php foreach ($brands as $b): ?>
                    <?php $bName = (string)($b['name'] ?? ''); ?>
                    <option value="<?= e($bName) ?>" <?= strcasecmp($filterBrand, $bName) === 0 ? 'selected' : '' ?>>
                        <?= e($bName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-secondary mb-1">Sort By</label>
            <select name="sort" class="form-select form-select-sm apple-input">
                <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Newest Added</option>
                <option value="oldest" <?= $sortBy === 'oldest' ? 'selected' : '' ?>>Oldest Stock (Aging)</option>
                <option value="cost_desc" <?= $sortBy === 'cost_desc' ? 'selected' : '' ?>>Highest Cost</option>
                <option value="cost_asc" <?= $sortBy === 'cost_asc' ? 'selected' : '' ?>>Lowest Cost</option>
                <option value="ask_desc" <?= $sortBy === 'ask_desc' ? 'selected' : '' ?>>Highest Asking</option>
                <option value="ask_asc" <?= $sortBy === 'ask_asc' ? 'selected' : '' ?>>Lowest Asking</option>
            </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-apple-primary btn-sm w-100">Filter</button>
            <a href="index.php?page=inventory" class="btn btn-apple-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="apple-card p-0 overflow-hidden">
    <?php if (empty($pagedItems)): ?>
        <div class="p-5 text-center">
            <div class="empty-state-icon mx-auto mb-3">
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
            </div>
                    <h2 class="h6 fw-semibold mb-1">No Matching Inventory Items</h2>
                    <p class="text-secondary small mb-3">Adjust your filters or register a physical phone unit.</p>
            <button type="button" class="btn btn-apple-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPhoneModal">
                Add Phone Unit
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table apple-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Device</th>
                        <th>Specs & Condition</th>
                        <th>IMEI / Serial</th>
                        <th>Cost Basis</th>
                        <th>Asking Price</th>
                        <th>Est. Profit</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pagedItems as $phone): ?>
                        <?php
                        $costBasis = calculateTotalCostBasis(
                            (int)($phone['purchase_price_cents'] ?? 0),
                            (int)($phone['additional_expenses_cents'] ?? 0)
                        );
                        $asking = (int)($phone['asking_price_cents'] ?? 0);
                        $expectedProfit = calculateExpectedProfit($asking, $costBasis);
                        $thumb = (string)($phone['primary_image'] ?? '');
                        $status = (string)($phone['status'] ?? 'available');
                        $isOtherProduct = ($phone['item_category'] ?? 'phone') === 'other';
                        $daysInStock = max(0, (int)floor((time() - strtotime((string)($phone['purchase_date'] ?? 'today'))) / 86400));
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <?php if ($thumb !== ''): ?>
                                        <img src="<?= e($thumb) ?>" alt="<?= $isOtherProduct ? 'Product' : 'Phone' ?>" class="inventory-thumb">
                                    <?php else: ?>
                                        <div class="inventory-thumb-placeholder">
                                            <i data-lucide="<?= $isOtherProduct ? 'package' : 'smartphone' ?>" class="icon-sm"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="small text-secondary text-uppercase fw-semibold"><?= e($phone['brand'] ?? '') ?></div>
                                        <a href="index.php?page=phone-details&id=<?= e(urlencode((string)$phone['id'])) ?>" class="fw-semibold text-decoration-none text-dark d-block">
                                            <?= e(displayModelName($phone['brand'] ?? '', $phone['model'] ?? '')) ?>
                                        </a>
                                        <div class="small text-secondary">
                                            <?= e($phone['id'] ?? '') ?> • <?= e((string)$daysInStock) ?>d in stock
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small fw-medium">
                                    <?php if ($isOtherProduct): ?>
                                        Other Product<?= !empty($phone['color']) ? ' · ' . e($phone['color']) : '' ?>
                                    <?php else: ?>
                                        <?= e(formatSpecsGb($phone['ram'] ?? '', $phone['storage'] ?? '')) ?>
                                        <?= !empty($phone['color']) ? '• ' . e($phone['color']) : '' ?>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-secondary">
                                    <?= e($phone['condition'] ?? '') ?><?= $isOtherProduct ? '' : ' • BH: ' . e((string)($phone['battery_health'] ?? 100)) . '%' ?>
                                </div>
                            </td>
                            <td>
                                <div class="small font-monospace"><?= e($isOtherProduct ? (($phone['serial_number'] ?? '') !== '' ? $phone['serial_number'] : 'N/A') : (($phone['imei'] ?? '') !== '' ? $phone['imei'] : '—')) ?></div>
                                <div class="small text-secondary"><?= e($isOtherProduct ? 'Other product' : ($phone['network_status'] ?? '')) ?></div>
                            </td>
                            <td class="fw-medium"><?= e(formatMoney($costBasis)) ?></td>
                            <td class="fw-semibold"><?= e(formatMoney($asking)) ?></td>
                            <td>
                                <span class="small fw-semibold <?= $expectedProfit >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= e(formatMoney($expectedProfit)) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $badgeClass = match ($status) {
                                    'available' => 'status-available',
                                    'reserved'  => 'status-reserved',
                                    'repair'    => 'status-repair',
                                    'sold'      => 'status-sold',
                                    default     => '',
                                };
                                ?>
                                <span class="status-pill-badge <?= e($badgeClass) ?>">
                                    <?= e(ucfirst($status === 'repair' ? 'In Repair' : $status)) ?>
                                </span>
                            </td>
                            <td class="pe-4 text-end">
                                <a href="index.php?page=phone-details&id=<?= e(urlencode((string)$phone['id'])) ?>" class="btn btn-apple-secondary btn-sm">
                                    Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="d-flex justify-content-between align-items-center px-4 py-3 border-top">
                <div class="small text-secondary">
                    Showing <?= e((string)($offset + 1)) ?>–<?= e((string)min($offset + $perPage, $totalFiltered)) ?> of <?= e((string)$totalFiltered) ?> units
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php
                            $queryParams = array_merge($_GET, ['page' => 'inventory', 'p' => $i]);
                            ?>
                            <li class="page-item <?= $i === $currentPageNum ? 'active' : '' ?>">
                                <a class="page-link" href="index.php?<?= e(http_build_query($queryParams)) ?>"><?= e((string)$i) ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="modal fade" id="addPhoneModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="actions/inventory_action.php" enctype="multipart/form-data" class="modal-content apple-modal">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_phone">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Register Physical Phone Unit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 p-2.5 rounded-3 border" style="background: rgba(128,128,128,0.05);">
                    <label class="form-label small fw-semibold mb-1">Quick-Fill from Template (Optional)</label>
                    <select id="purchaseTemplateSelect" class="form-select form-select-sm apple-input">
                        <option value="">— Select common phone variant —</option>
                        <?php foreach ($templates as $tpl): ?>
                            <option
                                value="<?= e($tpl['id']) ?>"
                                data-brand="<?= e($tpl['brand']) ?>"
                                data-model="<?= e($tpl['model']) ?>"
                                data-ram="<?= e(extractCapacityNumber($tpl['ram'])) ?>"
                                data-rom="<?= e(extractCapacityNumber($tpl['rom'])) ?>"
                            >
                                <?= e(displayDeviceName($tpl['brand'], $tpl['model']) . ' (' . formatSpecsGb($tpl['ram'], $tpl['rom']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Device Real Warranty (Authorized Service)</label>
                        <select name="device_warranty_type" class="form-select apple-input">
                            <option value="None">No Existing Warranty</option>
                            <option value="Apple Limited Warranty">Apple Limited Warranty</option>
                            <option value="AppleCare+">AppleCare+</option>
                            <option value="Official Brand Warranty">Official Brand Warranty (NTC)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Device Warranty Valid Until (Optional)</label>
                        <input type="date" name="device_warranty_until" class="form-control apple-input">
                    </div>
                </div>

                <!-- Optional Collapsible Intake Expense (Hidden by Default) -->
                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="toggleIntakeExpense" name="has_intake_expense" value="1">
                        <label class="form-check-label small fw-medium" for="toggleIntakeExpense">
                            Attach Intake / Repair Expense (Optional)
                        </label>
                    </div>
                    <div id="intakeExpenseFields" class="row g-2 mt-2 d-none p-2.5 rounded-3 border">
                        <div class="col-md-4">
                            <label class="form-label small">Category</label>
                            <select name="intake_expense_category" class="form-select form-select-sm apple-input">
                                <option value="Parts & Repair">Parts & Repair</option>
                                <option value="Accessories">Accessories / Tempered Glass</option>
                                <option value="Logistics / Rider">Logistics / Rider</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small">Description</label>
                            <input type="text" name="intake_expense_desc" class="form-control form-control-sm apple-input" placeholder="e.g., New battery / tempered glass">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Amount (₱)</label>
                            <input type="number" step="0.01" min="0" name="intake_expense_amount" class="form-control form-control-sm apple-input" placeholder="0">
                        </div>
                    </div>
                </div>
                <div class="row g-3">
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
                        <input type="text" name="model" id="phoneModelInput" list="modelCatalogList" class="form-control apple-input" placeholder="e.g., iPhone 15 Pro Max" required>
                        <datalist id="modelCatalogList">
                            <?php foreach ($phoneModels as $m): ?>
                                <option value="<?= e($m['name'] ?? '') ?>" data-brand="<?= e($m['brand'] ?? '') ?>" data-ram="<?= e($m['default_ram'] ?? '') ?>" data-storage="<?= e($m['default_storage'] ?? '') ?>">
                                    <?= e(($m['brand'] ?? '') . ' ' . ($m['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Status</label>
                        <select name="status" class="form-select apple-input">
                            <option value="available" selected>Available</option>
                            <option value="reserved">Reserved</option>
                            <option value="repair">In Repair</option>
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
                        <input type="text" name="color" class="form-control apple-input" placeholder="Natural Titanium">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Network Status</label>
                        <select name="network_status" class="form-select apple-input">
                            <option value="Factory Unlocked">Factory Unlocked</option>
                            <option value="Carrier Locked">Carrier Locked</option>
                            <option value="GPP / Semi-FU">GPP / Semi-FU</option>
                            <option value="Wi-Fi Only">Wi-Fi Only</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-medium">IMEI</label>
                        <input type="text" name="imei" class="form-control apple-input" placeholder="15-digit IMEI">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Serial Number</label>
                        <input type="text" name="serial_number" class="form-control apple-input" placeholder="Serial Number">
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
                        <label class="form-label small fw-medium">Condition Grade</label>
                        <select name="condition" class="form-select apple-input">
                            <option value="Brand New">Brand New / Sealed</option>
                            <option value="Mint">Mint / Like New</option>
                            <option value="Excellent" selected>Excellent</option>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair / Visible Wear</option>
                            <option value="For Repair">For Repair / Defective</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Known Defects</label>
                        <input type="text" name="defects" class="form-control apple-input" placeholder="None, TrueTone off, light scratch...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Included Accessories</label>
                        <input type="text" name="accessories" class="form-control apple-input" placeholder="Box, original cable, case">
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Purchase Date</label>
                        <input type="date" name="purchase_date" class="form-control apple-input" value="<?= e(formatDateInputValue(date('Y-m-d'))) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Purchase Price</label>
                        <input type="number" step="0.01" min="0.01" name="purchase_price" id="inventoryPurchasePriceInput" class="form-control apple-input" placeholder="0.00" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Add. Expenses</label>
                        <input type="number" step="0.01" min="0" name="additional_expenses" class="form-control apple-input" value="0.00">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Asking Price</label>
                        <input type="number" step="0.01" min="0.01" name="asking_price" id="inventoryAskingPriceInput" class="form-control apple-input" placeholder="0.00" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Min. Price</label>
                        <input type="number" step="0.01" min="0" name="min_selling_price" class="form-control apple-input" placeholder="0.00">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-medium">Device Photos (JPG, PNG, WEBP — max 5MB each)</label>
                        <input type="file" name="images[]" id="multiImageInput" class="form-control apple-input" accept="image/jpeg,image/png,image/webp" multiple>
                        <div id="imagePreviewGrid" class="image-preview-grid mt-2"></div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-medium">Internal Notes</label>
                        <textarea name="notes" rows="2" class="form-control apple-input" placeholder="Seller details, warranty expiration, testing notes..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-apple-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-apple-primary">Save Phone Unit</button>
            </div>
        </form>
    </div>
</div>

<script id="phoneModelsCatalogData" type="application/json"><?= $catalogJson ?></script>