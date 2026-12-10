<?php

declare(strict_types=1);

$settings = getSettings();
$flashes = getFlashes();$pageTitles = [
    'dashboard'     => 'Dashboard',
    'inventory'     => 'Inventory',
    'phone-details' => 'Phone Details',
    'transactions'  => 'Transactions',
    'purchases'     => 'Purchases',
    'sales'         => 'Sales',
    'reservations'  => 'Reservations',
    'trade-ins'     => 'Trade-ins',
    'warranty'      => 'Warranty',
    'expenses'      => 'Expenses',
    'price-tracker' => 'Price Tracker',
    'analytics'     => 'Analytics',
    'reports'       => 'Reports',
    'settings'      => 'Settings',
];
$currentTitle =$pageTitles[$currentPage] ?? 'Dashboard';$faviconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
<defs>
    <linearGradient id="phoneFlipGradient" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0%" stop-color="#0071e3"/>
        <stop offset="100%" stop-color="#3b99fc"/>
    </linearGradient>
</defs>
<rect width="64" height="64" rx="16" fill="url(#phoneFlipGradient)"/>
<rect x="24" y="15" width="16" height="31" rx="3.5" fill="none" stroke="#ffffff" stroke-width="3"/>
<path d="M28 19h8M30 41h4" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/>
<path d="M15 25a18 18 0 0 1 30-10" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>
<path d="M41 9l5 6-7 2" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
<path d="M49 39a18 18 0 0 1-30 10" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>
<path d="M23 55l-5-6 7-2" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
</svg>';
$faviconHref = 'data:image/svg+xml,' . rawurlencode($faviconSvg);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($currentTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e($faviconHref) ?>">
    <link rel="apple-touch-icon" href="<?= e($faviconHref) ?>">
    <meta name="theme-color" content="#0071e3">
    <script>
        (function () {
            var saved = localStorage.getItem('phoneflip_theme');
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var theme = saved || (prefersDark ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/choices.js@11.0.3/public/assets/styles/choices.min.css" rel="stylesheet">
    <link href="assets/css/app.css?v=<?= e((string)filemtime(BASE_PATH . '/assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <?php require BASE_PATH . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button type="button" class="btn btn-icon d-lg-none flex-shrink-0" id="sidebarToggle" aria-label="Toggle Menu">
                    <i data-lucide="menu"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="topbar-title mb-0 text-truncate"><?= e($currentTitle) ?></h1>
                    <p class="topbar-subtitle mb-0 text-truncate"><?= e($settings['business_name']) ?></p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                <button type="button" class="btn btn-icon" id="themeToggleBtn" title="Switch Dark / Light Mode" aria-label="Switch Theme">
                    <i data-lucide="moon" id="themeIconMoon"></i>
                    <i data-lucide="sun" id="themeIconSun" class="d-none"></i>
                </button>
                <a href="index.php?page=purchases" class="btn btn-apple-secondary btn-sm d-none d-sm-inline-flex">
                    <i data-lucide="plus-circle" class="icon-sm"></i>
                    <span>New Purchase</span>
                </a>
                <a href="index.php?page=purchases" class="btn btn-icon btn-apple-secondary btn-sm d-sm-none" title="New Purchase">
                    <i data-lucide="plus-circle" class="icon-sm"></i>
                </a>
                <a href="index.php?page=sales" class="btn btn-apple-primary btn-sm d-none d-sm-inline-flex">
                    <i data-lucide="badge-dollar-sign" class="icon-sm"></i>
                    <span>Record Sale</span>
                </a>
                <a href="index.php?page=sales" class="btn btn-icon btn-apple-primary btn-sm d-sm-none" title="Record Sale">
                    <i data-lucide="badge-dollar-sign" class="icon-sm"></i>
                </a>
            </div>
        </header>

        <main class="app-content">
            <?php if (!empty($flashes)): ?>
                <div class="mb-4">
                    <?php foreach ($flashes as$flash): ?>
                        <?php
                        $alertClass = match ($flash['type']) {
                            'success' => 'alert-apple-success',
                            'danger', 'error' => 'alert-apple-danger',
                            'warning' => 'alert-apple-warning',
                            default => 'alert-apple-info',
                        };
                        ?>
                        <div class="alert <?= e($alertClass) ?> alert-dismissible fade show" role="alert">
                            <span><?= e($flash['message']) ?></span>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>