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