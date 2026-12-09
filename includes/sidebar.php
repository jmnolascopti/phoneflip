<?php

declare(strict_types=1);

$navGroups = [
    'Overview' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-grid'],
        ['page' => 'inventory', 'label' => 'Inventory', 'icon' => 'smartphone'],
    ],
    'Operations' => [
        ['page' => 'transactions', 'label' => 'Transactions', 'icon' => 'arrow-left-right'],
        ['page' => 'purchases', 'label' => 'Purchases', 'icon' => 'shopping-bag'],
        ['page' => 'sales', 'label' => 'Sales', 'icon' => 'tag'],
        ['page' => 'reservations', 'label' => 'Reservations', 'icon' => 'calendar-clock'],
        ['page' => 'trade-ins', 'label' => 'Trade-ins', 'icon' => 'repeat'],
        ['page' => 'warranty', 'label' => 'Warranty', 'icon' => 'shield-check'],
        ['page' => 'expenses', 'label' => 'Expenses', 'icon' => 'receipt'],
    ],
    'Intelligence' => [
        ['page' => 'price-tracker', 'label' => 'Price Tracker', 'icon' => 'trending-up'],
        ['page' => 'analytics', 'label' => 'Analytics', 'icon' => 'bar-chart-3'],
        ['page' => 'reports', 'label' => 'Reports', 'icon' => 'file-spreadsheet'],
    ],
    'System' => [
        ['page' => 'settings', 'label' => 'Settings', 'icon' => 'settings'],
    ],
];
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-header">
        <a href="index.php?page=dashboard" class="brand-lockup">
            <div class="brand-mark">
                <i data-lucide="smartphone"></i>
            </div>
            <div>
                <span class="brand-name"><?= e(APP_NAME) ?></span>
                <span class="brand-tag">Flip Desk</span>
            </div>
        </a>
        <button type="button" class="btn btn-icon d-lg-none" id="sidebarClose" aria-label="Close Menu">
            <i data-lucide="x"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($navGroups as $groupName => $items): ?>
            <div class="nav-group">
                <div class="nav-group-label"><?= e($groupName) ?></div>
                <ul class="nav-list">
                    <?php foreach ($items as $item): ?>
                        <?php
                        $isActive = ($currentPage === $item['page'])
                            || ($item['page'] === 'inventory' && $currentPage === 'phone-details');
                        ?>
                        <li>
                            <a href="index.php?page=<?= e($item['page']) ?>"
                               class="nav-item-link <?= $isActive ? 'active' : '' ?>">
                                <i data-lucide="<?= e($item['icon']) ?>" class="nav-icon"></i>
                                <span><?= e($item['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <?php $authUser = getAuthUser(); ?>
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="storage-pill flex-grow-1 min-w-0">
                <span class="status-dot flex-shrink-0"></span>
                <span class="text-truncate"><?= e($authUser['username'] ?? 'Admin') ?></span>
            </div>
            <form method="post" action="actions/auth_action.php" class="m-0">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn btn-icon" title="Sign Out" aria-label="Sign Out">
                    <i data-lucide="log-out" class="icon-sm"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>