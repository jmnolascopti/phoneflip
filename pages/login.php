<?php

declare(strict_types=1);

$settings = getSettings();
$flashes = getFlashes();
$faviconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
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
    <title>Sign In — <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e($faviconHref) ?>">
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
    <link href="assets/css/app.css?v=<?= e((string)filemtime(BASE_PATH . '/assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body class="login-viewport">
    <div class="login-card-wrap page-enter">
        <div class="apple-card p-4 p-sm-5">
            <div class="text-center mb-4">
                <div class="brand-mark mx-auto mb-3" style="width: 48px; height: 48px; border-radius: 14px;">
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
                <h1 class="h4 fw-bold mb-1"><?= e(APP_NAME) ?></h1>
                <p class="small text-secondary mb-0"><?= e($settings['business_name']) ?></p>
            </div>

            <?php if (!empty($flashes)): ?>
                <?php foreach ($flashes as $flash): ?>
                    <?php
                    $alertClass = match ($flash['type']) {
                        'success' => 'alert-apple-success',
                        'danger', 'error' => 'alert-apple-danger',
                        'warning' => 'alert-apple-warning',
                        default => 'alert-apple-info',
                    };
                    ?>
                    <div class="alert <?= e($alertClass) ?> py-2 px-3 small mb-3" role="alert">
                        <?= e($flash['message']) ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="post" action="actions/auth_action.php" id="loginForm">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="login">

                <div class="mb-3">
                    <label class="form-label small fw-medium">Username</label>
                    <input type="text" name="username" class="form-control apple-input" placeholder="Enter username" autocomplete="username" autofocus required>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-medium" for="loginPasswordInput">Password</label>
                    <div class="position-relative">
                        <input
                            type="password"
                            id="loginPasswordInput"
                            name="password"
                            class="form-control apple-input pe-5"
                            placeholder="Enter password"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="btn password-toggle-btn"
                            id="togglePasswordBtn"
                            aria-label="Show password"
                            title="Show or hide password"
                        >
                            <i data-lucide="eye" id="passwordEyeShow" class="icon-sm"></i>
                            <i data-lucide="eye-off" id="passwordEyeHide" class="icon-sm d-none"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-apple-primary w-100 justify-content-center py-2">
                    <i data-lucide="log-in" class="icon-sm"></i>
                    <span>Sign In to Desk</span>
                </button>
            </form>

            <div class="d-flex justify-content-between mt-3">
                <button type="button" class="btn btn-link btn-sm p-0" data-auth-target="registerPanel">Create account</button>
                <button type="button" class="btn btn-link btn-sm p-0" data-auth-target="forgotPanel">Forgot password?</button>
            </div>

            <form method="post" action="actions/auth_action.php" id="registerPanel" class="auth-panel d-none mt-4" data-password-confirm>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="register">
                <h2 class="h6 fw-bold mb-3">Create account</h2>
                <div class="mb-3">
                    <label class="form-label small fw-medium" for="registerUsername">Username</label>
                    <input type="text" id="registerUsername" name="username" class="form-control apple-input" minlength="3" maxlength="50" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium" for="registerPassword">Password</label>
                    <input type="password" id="registerPassword" name="password" class="form-control apple-input" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium" for="registerPasswordConfirm">Confirm password</label>
                    <input type="password" id="registerPasswordConfirm" name="confirm_password" class="form-control apple-input" minlength="8" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-apple-primary w-100 justify-content-center">Register</button>
                <div class="small text-center mt-3">Already have an account? <button type="button" class="btn btn-link btn-sm p-0" data-auth-target="loginForm">Sign in</button></div>
            </form>

            <form method="post" action="actions/auth_action.php" id="forgotPanel" class="auth-panel d-none mt-4">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="request_password_reset">
                <h2 class="h6 fw-bold mb-3">Forgot password</h2>
                <div class="mb-3">
                    <label class="form-label small fw-medium" for="resetRequestUsername">Username</label>
                    <input type="text" id="resetRequestUsername" name="username" class="form-control apple-input" autocomplete="username" required>
                </div>
                <p class="small text-secondary">The desk owner can reset your password from Settings. No email or code is needed.</p>
                <button type="submit" class="btn btn-apple-primary w-100 justify-content-center">Request password reset</button>
                <div class="small text-center mt-3"><button type="button" class="btn btn-link btn-sm p-0" data-auth-target="loginForm">Back to sign in</button></div>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="assets/js/app.js"></script>
    <script>
        if (window.lucide) window.lucide.createIcons();
    </script>
</body>
</html>