<?php

declare(strict_types=1);

$settings = getSettings();
$brands = readData('brands');
$phoneModels = readData('phone_models');
$templates = readData('templates');

$serverBackups = [];
$backupFiles = glob(BACKUP_PATH . DIRECTORY_SEPARATOR . 'full_backup_*.txt');
if (is_array($backupFiles)) {
    usort($backupFiles, static fn(string $a, string $b): int => filemtime($b) <=> filemtime($a));
    foreach ($backupFiles as $file) {
        if (!isFullBackupForCurrentAccount(basename($file))) {
            continue;
        }
        $serverBackups[] = [
            'name' => basename($file),
            'size' => round((filesize($file) ?: 0) / 1024, 1),
            'date' => formatDateTimeDisplay(date('F j, Y H:i:s', filemtime($file) ?: time())),
        ];
    }
}

$storageHealth = [];
foreach (DATA_FILES as $key => $filename) {
    $path = getDataFilePath($key);
    $records = readData($key);
    $storageHealth[] = [
        'key'      => $key,
        'filename' => $filename,
        'exists'   => file_exists($path),
        'writable' => is_writable($path),
        'count'    => $key === 'settings' ? 1 : count($records),
        'size_kb'  => file_exists($path) ? round((filesize($path) ?: 0) / 1024, 1) : 0,
    ];
}
?>

<div class="row g-4 mb-4">
    <div class="col-12 col-xl-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-1">Desk & Financial Preferences</h2>
            <p class="section-subtitle mb-3">Configure business identity, target ROI defaults, and stock aging thresholds.</p>

            <form method="post" action="actions/settings_action.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_settings">

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-medium">Desk / Business Name</label>
                        <input type="text" name="business_name" class="form-control apple-input" value="<?= e($settings['business_name']) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Currency Code</label>
                        <input type="text" name="currency_code" class="form-control apple-input" value="<?= e($settings['currency_code']) ?>" maxlength="6" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Currency Symbol</label>
                        <input type="text" name="currency_symbol" class="form-control apple-input" value="<?= e($settings['currency_symbol']) ?>" maxlength="4" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Default Target ROI (%)</label>
                        <input type="number" step="1" min="0" name="default_target_roi" class="form-control apple-input" value="<?= e((string)$settings['default_target_roi']) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Aging Warning (Days)</label>
                        <input type="number" min="1" name="aging_warning_days" class="form-control apple-input" value="<?= e((string)$settings['aging_warning_days']) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Aging Critical (Days)</label>
                        <input type="number" min="2" name="aging_critical_days" class="form-control apple-input" value="<?= e((string)$settings['aging_critical_days']) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Rows Per Page</label>
                        <input type="number" min="5" max="100" name="items_per_page" class="form-control apple-input" value="<?= e((string)$settings['items_per_page']) ?>" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="auto_backup" value="1" id="autoBackupCheck" <?= !empty($settings['auto_backup']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="autoBackupCheck">
                                Automatically create point-in-time snapshots in <code>backups/</code> before every write operation
                            </label>
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-apple-primary">Save Preferences</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-1">Backup & Disaster Recovery</h2>
            <p class="section-subtitle mb-3">Create complete snapshots of all 9 TXT data stores or restore from a previous archive.</p>

            <div class="d-flex flex-wrap gap-2 mb-4">
                <form method="post" action="actions/settings_action.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="create_full_backup">
                    <button type="submit" class="btn btn-apple-primary btn-sm">
                        <i data-lucide="archive" class="icon-sm"></i>
                        <span>Save Snapshot to Server</span>
                    </button>
                </form>

                <form method="post" action="actions/settings_action.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="download_full_backup">
                    <button type="submit" class="btn btn-apple-secondary btn-sm">
                        <i data-lucide="download" class="icon-sm"></i>
                        <span>Download Backup File</span>
                    </button>
                </form>
            </div>

            <form method="post" action="actions/settings_action.php" enctype="multipart/form-data" class="spec-box mb-3" onsubmit="return confirm('Restoring will overwrite current records with the selected backup. Safety snapshots of current data will be created first. Continue?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="restore_backup">
                <div class="fw-semibold small mb-2">Restore System State</div>

                <?php if (!empty($serverBackups)): ?>
                    <div class="mb-2">
                        <label class="form-label small text-secondary mb-1">Option A: Select Server Snapshot</label>
                        <select name="server_backup_file" class="form-select form-select-sm apple-input">
                            <option value="">Choose a saved snapshot...</option>
                            <?php foreach ($serverBackups as $sb): ?>
                                <option value="<?= e($sb['name']) ?>">
                                    <?= e($sb['name']) ?> (<?= e($sb['date']) ?> — <?= e((string)$sb['size']) ?> KB)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="mb-2">
                    <label class="form-label small text-secondary mb-1">Option B: Upload External Backup File (.txt)</label>
                    <input type="file" name="backup_file" class="form-control form-control-sm apple-input" accept=".txt,.json,application/json,text/plain">
                </div>

                <button type="submit" class="btn btn-outline-danger btn-sm mt-1">Restore Selected Backup</button>
            </form>
        </div>
    </div>
</div>

<div class="apple-card p-4 mb-4">
    <h2 class="section-title mb-1">Account & Login Credentials</h2>
    <p class="section-subtitle mb-3">Update your sign-in username and password stored in <code>data/users.txt</code>.</p>

    <form method="post" action="actions/auth_action.php" class="row g-3 align-items-end" data-password-confirm>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_credentials">
        <?php $currentAuth = getAuthUser(); ?>
        <div class="col-12 col-md-3">
            <label class="form-label small fw-medium">Username *</label>
            <input type="text" name="new_username" class="form-control apple-input" value="<?= e($currentAuth['username'] ?? 'admin') ?>" required>
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label small fw-medium">Current Password *</label>
            <input type="password" name="current_password" class="form-control apple-input" placeholder="Required to save" required>
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label small fw-medium">New Password (optional)</label>
            <input type="password" name="new_password" class="form-control apple-input" placeholder="Leave blank to keep">
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label small fw-medium">Confirm New Password</label>
            <div class="d-flex gap-2">
                <input type="password" name="confirm_password" class="form-control apple-input" placeholder="Repeat new">
                <button type="submit" class="btn btn-apple-primary flex-shrink-0">Update</button>
            </div>
        </div>
    </form>

    <?php if (empty($currentAuth['isolated_data'])): ?>
        <?php $managedAccounts = array_values(array_filter(readData('users'), static fn(array $user): bool => !empty($user['isolated_data']))); ?>
        <div class="mt-4 pt-3 border-top">
            <h3 class="h6 fw-bold mb-1">Account Password Resets</h3>
            <p class="small text-secondary mb-3">Reset passwords for registered accounts. Their reset requests appear here.</p>
            <?php if (empty($managedAccounts)): ?>
                <p class="small text-secondary mb-0">No registered accounts yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table align-middle mb-0">
                        <thead>
                            <tr><th>Username</th><th>Password Reset Request</th><th>Set New Password</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($managedAccounts as $account): ?>
                                <tr>
                                    <td class="fw-medium"><?= e($account['username'] ?? '') ?></td>
                                    <td class="small text-secondary">
                                        <?= !empty($account['password_reset_requested_at']) ? e(formatDateTimeDisplay($account['password_reset_requested_at'])) : 'No request' ?>
                                    </td>
                                    <td>
                                        <form method="post" action="actions/auth_action.php" class="d-flex flex-wrap gap-2" data-password-confirm>
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="reset_account_password">
                                            <input type="hidden" name="user_id" value="<?= e($account['id'] ?? '') ?>">
                                            <input type="password" name="password" class="form-control form-control-sm apple-input" minlength="8" placeholder="New password" aria-label="New password for <?= e($account['username'] ?? '') ?>" required>
                                            <input type="password" name="confirm_password" class="form-control form-control-sm apple-input" minlength="8" placeholder="Confirm" aria-label="Confirm new password for <?= e($account['username'] ?? '') ?>" required>
                                            <button type="submit" class="btn btn-apple-secondary btn-sm">Reset</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<div id="catalogSection" class="row g-4 mb-4">
    <div class="col-12 col-lg-5">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-1">Brand Management</h2>
            <p class="section-subtitle mb-3">Supported smartphone manufacturers in <code>data/brands.txt</code>.</p>

            <form method="post" action="actions/catalog_action.php" class="d-flex gap-2 mb-4">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_brand">
                <input type="hidden" name="return_to" value="settings">
                <input type="text" name="brand_name" class="form-control form-control-sm apple-input" placeholder="e.g., Nothing, Oppo, Vivo" required>
                <button type="submit" class="btn btn-apple-primary btn-sm">Add</button>
            </form>

            <div class="table-responsive">
                <table class="table apple-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Brand Name</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($brands as $brand): ?>
                            <tr>
                                <td class="fw-medium"><?= e($brand['name'] ?? '') ?></td>
                                <td class="text-end">
                                    <form method="post" action="actions/catalog_action.php" class="d-inline" onsubmit="return confirm('Remove this brand?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_brand">
                                        <input type="hidden" name="return_to" value="settings">
                                        <input type="hidden" name="brand_id" value="<?= e($brand['id'] ?? '') ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-1">Phone Model Catalog</h2>
            <p class="section-subtitle mb-3">Pre-configured device templates in <code>data/phone-models.txt</code>.</p>

            <form method="post" action="actions/catalog_action.php" class="row g-2 mb-4">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_model">
                <input type="hidden" name="return_to" value="settings">
                <div class="col-sm-3">
                    <select name="brand" class="form-select form-select-sm apple-input" required>
                        <option value="">Brand</option>
                        <?php foreach ($brands as $b): ?>
                            <option value="<?= e($b['name'] ?? '') ?>"><?= e($b['name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4">
                    <input type="text" name="model_name" class="form-control form-control-sm apple-input" placeholder="Model (e.g. Pixel 9 Pro)" required>
                </div>
                <div class="col-sm-2">
                    <input type="text" name="default_ram" class="form-control form-control-sm apple-input" placeholder="RAM">
                </div>
                <div class="col-sm-2">
                    <input type="text" name="default_storage" class="form-control form-control-sm apple-input" placeholder="Storage">
                </div>
                <div class="col-sm-1">
                    <button type="submit" class="btn btn-apple-primary btn-sm w-100">+</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table apple-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Default Specs</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($phoneModels as $model): ?>
                            <tr>
                                <td class="small text-secondary"><?= e($model['brand'] ?? '') ?></td>
                                <td class="fw-medium"><?= e(displayModelName($model['brand'] ?? '', $model['name'] ?? '')) ?></td>
                                <td class="small">
                                    <?= e(trim(($model['default_ram'] ?? '') . ' / ' . ($model['default_storage'] ?? ''), ' /')) ?: '—' ?>
                                </td>
                                <td class="text-end">
                                    <form method="post" action="actions/catalog_action.php" class="d-inline" onsubmit="return confirm('Remove this model template?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_model">
                                        <input type="hidden" name="return_to" value="settings">
                                        <input type="hidden" name="model_id" value="<?= e($model['id'] ?? '') ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="apple-card p-4">
    <h2 class="section-title mb-1">Local TXT Storage & Security Diagnostics</h2>
    <p class="section-subtitle mb-3">Live integrity status of all JSON-formatted storage files in <code>data/</code>.</p>
    <div class="table-responsive">
        <table class="table apple-table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Storage File</th>
                    <th>Records</th>
                    <th>Size</th>
                    <th>Permissions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($storageHealth as $sh): ?>
                    <tr>
                        <td class="font-monospace small">data/<?= e($sh['filename']) ?></td>
                        <td class="small fw-medium"><?= e((string)$sh['count']) ?></td>
                        <td class="small text-secondary"><?= e((string)$sh['size_kb']) ?> KB</td>
                        <td>
                            <?php if ($sh['exists'] && $sh['writable']): ?>
                                <span class="status-pill-badge status-available">Read / Write OK</span>
                            <?php else: ?>
                                <span class="status-pill-badge status-repair">Check Permissions</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="apple-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-1">Phone Variant Templates</h2>
    <p class="small text-secondary mb-3">Save common phone specs for one-click auto-fill when logging purchases or trade-ins.</p>

    <form method="post" action="actions/settings_action.php" class="row g-2 align-items-end mb-3">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add_template">
        <div class="col-md-3">
            <label class="form-label small fw-medium">Brand</label>
            <select name="brand" class="form-select apple-input" required>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= e($b['name']) ?>"><?= e($b['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-medium">Model</label>
            <input type="text" name="model" class="form-control apple-input" placeholder="e.g., iPhone 15 Pro" required>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-medium">RAM</label>
            <div class="input-group apple-input-group">
                <input type="number" name="ram" class="form-control apple-input" min="1" max="128" placeholder="8" required>
                <span class="input-group-text">GB</span>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-medium">Storage</label>
            <div class="input-group apple-input-group">
                <input type="number" name="rom" class="form-control apple-input" min="8" max="4096" placeholder="256" required>
                <span class="input-group-text">GB</span>
            </div>
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-apple-primary justify-content-center" title="Add Template">+</button>
        </div>
    </form>

    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($templates as $tpl): ?>
            <div class="storage-pill d-inline-flex align-items-center gap-2">
                <span><strong><?= e($tpl['brand']) ?></strong> <?= e(displayModelName($tpl['brand'], $tpl['model'])) ?> (<?= e(formatSpecsGb($tpl['ram'], $tpl['rom'])) ?>)</span>
                <form method="post" action="actions/settings_action.php" class="m-0">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_template">
                    <input type="hidden" name="id" value="<?= e($tpl['id']) ?>">
                    <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none fw-bold" title="Remove">&times;</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>