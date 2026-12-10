<?php

declare(strict_types=1);

$settings = getSettings();
$brands = readData("brands");
$phoneModels = readData("phone_models");
$templates = readData("templates");

$serverBackups = [];
$backupFiles = glob(BACKUP_PATH . DIRECTORY_SEPARATOR . "full_backup_*.txt");
if (is_array($backupFiles)) {
    usort($backupFiles, static fn(string $a, string $b): int => filemtime($b) <=> filemtime($a));
    foreach ($backupFiles as $file) {
        if (!isFullBackupForCurrentAccount(basename($file))) {
            continue;
        }
        $serverBackups[] = [
            "name" => basename($file),
            "size" => round((filesize($file) ?: 0) / 1024, 1),
            "date" => formatDateTimeDisplay(date("F j, Y H:i:s", filemtime($file) ?: time())),
        ];
    }
}

$storageHealth = [];
foreach (DATA_FILES as $key => $filename) {
    $path = getDataFilePath($key);
    $records = readData($key);
    $storageHealth[] = [
        "key"      => $key,
        "filename" => $filename,
        "exists"   => file_exists($path),
        "writable" => is_writable($path),
        "count"    => $key === "settings" ? 1 : count($records),
        "size_kb"  => file_exists($path) ? round((filesize($path) ?: 0) / 1024, 1) : 0,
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
                        <input type="text" name="business_name" class="form-control apple-input" value="<?= e($settings["business_name"]) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Currency Code</label>
                        <input type="text" name="currency_code" class="form-control apple-input" value="<?= e($settings["currency_code"]) ?>" maxlength="6" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Currency Symbol</label>
                        <input type="text" name="currency_symbol" class="form-control apple-input" value="<?= e($settings["currency_symbol"]) ?>" maxlength="4" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Default Target ROI (%)</label>
                        <input type="number" step="1" min="0" name="default_target_roi" class="form-control apple-input" value="<?= e((string)$settings["default_target_roi"]) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Aging Warning (Days)</label>
                        <input type="number" min="1" name="aging_warning_days" class="form-control apple-input" value="<?= e((string)$settings["aging_warning_days"]) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Aging Critical (Days)</label>
                        <input type="number" min="2" name="aging_critical_days" class="form-control apple-input" value="<?= e((string)$settings["aging_critical_days"]) ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-medium">Rows Per Page</label>
                        <input type="number" min="5" max="100" name="items_per_page" class="form-control apple-input" value="<?= e((string)$settings["items_per_page"]) ?>" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="auto_backup" value="1" id="autoBackupCheck" <?= !empty($settings["auto_backup"]) ? "checked" : "" ?>>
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
            <h2 class="section-title mb-1">Brand Management</h2>
            <p class="section-subtitle mb-3">Manage phone brands used across inventory, catalog, and templates.</p>

            <form method="post" action="actions/settings_action.php" class="row g-2 align-items-end mb-4">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_brand">
                <div class="col-md-8">
                    <label class="form-label small fw-medium">Brand Name</label>
                    <input type="text" name="brand_name" class="form-control apple-input" placeholder="e.g., Apple, Samsung, Xiaomi" required>
                </div>
                <div class="col-md-4 d-grid">
                    <button type="submit" class="btn btn-apple-primary justify-content-center" title="Add Brand">+ Add Brand</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table apple-table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Brand Name</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($brands as $brand): ?>
                            <tr>
                                <td class="fw-medium"><?= e($brand["name"]) ?></td>
                                <td class="text-end">
                                    <form method="post" action="actions/settings_action.php" class="d-inline m-0" onsubmit="return confirm("Delete this brand?");">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_brand">
                                        <input type="hidden" name="id" value="<?= e($brand["id"]) ?>">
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

<div class="row g-4 mb-4">
    <div class="col-12 col-xl-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-1">Phone Model Catalog</h2>
            <p class="section-subtitle mb-3">Define standard phone models with default specs for quick selection and consistency.</p>

            <form method="post" action="actions/settings_action.php" class="row g-2 align-items-end mb-4">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_model">
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Brand</label>
                    <select name="brand" class="form-select apple-input" required>
                        <?php foreach ($brands as $b): ?>
                            <option value="<?= e($b["name"]) ?>"><?= e($b["name"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Model Name</label>
                    <input type="text" name="model_name" class="form-control apple-input" placeholder="e.g., iPhone 15 Pro" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-medium">Default RAM</label>
                    <div class="input-group apple-input-group">
                        <input type="number" name="default_ram" class="form-control apple-input" min="1" max="128" placeholder="8" required>
                        <span class="input-group-text">GB</span>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-medium">Default Storage</label>
                    <div class="input-group apple-input-group">
                        <input type="number" name="default_storage" class="form-control apple-input" min="8" max="4096" placeholder="256" required>
                        <span class="input-group-text">GB</span>
                    </div>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-apple-primary justify-content-center" title="Add Model">+</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table apple-table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Default RAM</th>
                            <th>Default Storage</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($phoneModels as $model): ?>
                            <tr>
                                <td><?= e($model["brand"]) ?></td>
                                <td class="fw-medium"><?= e($model["name"]) ?></td>
                                <td class="font-monospace small"><?= e((string)$model["default_ram"]) ?>GB</td>
                                <td class="font-monospace small"><?= e((string)$model["default_storage"]) ?>GB</td>
                                <td class="text-end">
                                    <form method="post" action="actions/settings_action.php" class="d-inline m-0" onsubmit="return confirm("Delete this model?");">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_model">
                                        <input type="hidden" name="model_id" value="<?= e($model["id"] ?? "") ?>">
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
    <div class="col-12 col-xl-6">
        <div class="apple-card p-4 h-100">
            <h2 class="section-title mb-1">Full System Backup & Restore</h2>
            <p class="section-subtitle mb-3">Create or restore complete snapshots of all data stores.</p>

            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <form method="post" action="actions/settings_action.php" class="d-flex gap-2 flex-wrap">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="create_full_backup">
                        <button type="submit" class="btn btn-apple-primary" title="Create Full Backup">
                            <i data-lucide="database-plus" class="icon-sm"></i> Create Full Backup
                        </button>
                    </form>
                </div>
                <div class="col-12 col-md-6">
                    <form method="post" action="actions/settings_action.php" class="d-flex gap-2 flex-wrap" target="_blank">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="download_full_backup">
                        <button type="submit" class="btn btn-apple-secondary" title="Download Full Backup">
                            <i data-lucide="download" class="icon-sm"></i> Download Full Backup
                        </button>
                    </form>
                </div>
            </div>

            <hr class="my-3">

            <h3 class="h6 fw-bold mb-2">Server Backups</h3>
            <p class="small text-secondary mb-3">Full backups stored in <code>backups/</code> for the current account.</p>

            <?php if (empty($serverBackups)): ?>
                <p class="text-secondary small mb-0">No full backups found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table apple-table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Filename</th>
                                <th>Size</th>
                                <th>Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($serverBackups as $sb): ?>
                                <tr>
                                    <td class="font-monospace small"><?= e($sb["name"]) ?></td>
                                    <td class="small text-secondary"><?= e((string)$sb["size"]) ?> KB</td>
                                    <td class="small"><?= e($sb["date"]) ?></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <form method="post" action="actions/settings_action.php" class="m-0">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="download_backup">
                                                <input type="hidden" name="server_backup_file" value="<?= e($sb["name"]) ?>">
                                                <button type="submit" class="btn btn-outline-secondary" title="Download"><i data-lucide="download" class="icon-xs"></i></button>
                                            </form>
                                            <form method="post" action="actions/settings_action.php" class="m-0" onsubmit="return confirm("Restore this backup? This will overwrite all current data.");">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="restore_backup">
                                                <input type="hidden" name="server_backup_file" value="<?= e($sb["name"]) ?>">
                                                <button type="submit" class="btn btn-outline-warning" title="Restore"><i data-lucide="rotate-ccw" class="icon-xs"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <hr class="my-3">

            <h3 class="h6 fw-bold mb-2">Upload & Restore Backup</h3>
            <p class="small text-secondary mb-3">Upload a PhoneFlip backup .txt/.json file to restore your data.</p>

            <form method="post" action="actions/settings_action.php" enctype="multipart/form-data" class="row g-3 align-items-end">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="restore_backup">
                <div class="col-md-8">
                    <label class="form-label small fw-medium">Backup File</label>
                    <input type="file" name="backup_file" class="form-control apple-input" accept=".txt,.json" required>
                </div>
                <div class="col-md-4 d-grid">
                    <button type="submit" class="btn btn-apple-warning" onclick="return confirm("Restore from uploaded backup? This will overwrite all current data.");">
                        <i data-lucide="upload" class="icon-sm"></i> Restore from File
                    </button>
                </div>
            </form>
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
                        <td class="font-monospace small">data/<?= e($sh["filename"]) ?></td>
                        <td class="small fw-medium"><?= e((string)$sh["count"]) ?></td>
                        <td class="small text-secondary"><?= e((string)$sh["size_kb"]) ?> KB</td>
                        <td>
                            <?php if ($sh["exists"] && $sh["writable"]): ?>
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
                    <option value="<?= e($b["name"]) ?>"><?= e($b["name"]) ?></option>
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
        <div class="col-md-3">
            <label class="form-label small fw-medium">Color</label>
            <input type="text" name="color" class="form-control apple-input" placeholder="e.g., Natural Titanium">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-medium">Condition</label>
            <select name="condition" class="form-select apple-input">
                <option value="">Any</option>
                <option value="Brand New">Brand New / Sealed</option>
                <option value="Mint">Mint / Like New</option>
                <option value="Excellent">Excellent</option>
                <option value="Good">Good</option>
                <option value="Fair">Fair / Visible Wear</option>
                <option value="For Repair">For Repair / Defective</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-medium">Included Accessories</label>
            <input type="text" name="accessories" class="form-control apple-input" placeholder="Box, cable, charger, case">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-medium">Asking Price</label>
            <input type="number" step="0.01" min="0" name="asking_price" class="form-control apple-input" placeholder="0.00">
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-apple-primary justify-content-center" title="Add Template">+</button>
        </div>
    </form>

    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($templates as $tpl): ?>
            <div class="storage-pill d-inline-flex align-items-center gap-2">
                <span>
                    <strong><?= e($tpl["brand"]) ?></strong> <?= e(displayModelName($tpl["brand"], $tpl["model"])) ?>
                    (<?= e(formatSpecsGb($tpl["ram"], $tpl["rom"])) ?>)
                    <?php if (!empty($tpl["color"])): ?> · <?= e($tpl["color"]) ?><?php endif; ?>
                    <?php if (!empty($tpl["condition"])): ?> · <?= e($tpl["condition"]) ?><?php endif; ?>
                    <?php if (!empty($tpl["asking_price"])): ?> · <?= e(formatMoney($tpl["asking_price"])) ?><?php endif; ?>
                </span>
                <form method="post" action="actions/settings_action.php" class="m-0">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_template">
                    <input type="hidden" name="id" value="<?= e($tpl["id"]) ?>">
                    <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none fw-bold" title="Remove">&times;</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
