<?php

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/storage.php';
require_once BASE_PATH . '/includes/finance.php';
require_once BASE_PATH . '/includes/uploads.php';
require_once BASE_PATH . '/includes/auth.php';

initializeStorage();

if (!isAuthenticated()) {
    require BASE_PATH . '/pages/login.php';
    exit;
}

processExpiredReservations();

$requestedPage = $_GET['page'] ?? 'dashboard';
$currentPage = in_array($requestedPage, ALLOWED_PAGES, true) ? $requestedPage : 'dashboard';

$pageFile = BASE_PATH . '/pages/' . $currentPage . '.php';

require BASE_PATH . '/includes/header.php';

if (file_exists($pageFile)) {
    require $pageFile;
} else {
    ?>
    <div class="apple-card p-5 text-center">
        <div class="empty-state-icon mx-auto mb-3">
            <i data-lucide="layers"></i>
        </div>
        <h2 class="h5 fw-semibold mb-2"><?= e(ucwords(str_replace('-', ' ', $currentPage))) ?> Module</h2>
        <p class="text-secondary mb-3">This module is scheduled for the upcoming implementation phase.</p>
        <a href="index.php?page=dashboard" class="btn btn-apple-primary btn-sm">Return to Dashboard</a>
    </div>
    <?php
}

require BASE_PATH . '/includes/footer.php';