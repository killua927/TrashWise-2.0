<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_ADMIN);

$pdo = db();
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    try {
        foreach (($_POST['settings'] ?? []) as $key => $val) {
            $pdo->prepare('UPDATE system_settings SET setting_value=?, updated_by=? WHERE setting_key=?')
                ->execute([$val, currentUserId(), $key]);
        }
        logAudit(currentUserId(), 'UPDATE_SETTINGS', 'system', null, 'Updated system settings');
        $success = 'System settings saved successfully.';
    } catch (Exception $e) {
        $error = 'Failed to save settings.';
    }
}

$settings = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'System Settings';
$extraCss = [asset('css/admin/system-settings.css')];
$extraJs = [asset('js/admin/system-settings.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>System Settings</h1>
    <p>Configure global behaviors and maintenance options for TrashWise.</p>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<form method="post">
    <?= csrfField() ?>
    <div class="settings-grid">

        <!-- General Settings -->
        <div class="settings-card">
            <div class="card-header">
                <h2>General Settings</h2>
                <p>Basic system configuration.</p>
            </div>
            <div class="card-body">
                <div class="setting-item">
                    <div class="setting-info">
                        <label>Allow Resident Registration</label>
                        <small>If disabled, public users cannot create new accounts.</small>
                    </div>
                    <label class="toggle-switch">
                        <input type="hidden" name="settings[allow_resident_registration]" value="0">
                        <input type="checkbox" name="settings[allow_resident_registration]" value="1"
                            <?= ($settings['allow_resident_registration'] ?? 1) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Reporting Settings -->
        <div class="settings-card">
            <div class="card-header">
                <h2>Reporting Limits</h2>
                <p>Control how residents can submit reports.</p>
            </div>
            <div class="card-body">
                <div class="setting-item">
                    <div class="setting-info">
                        <label>Max Open Reports per Resident</label>
                        <small>Limits active reports to prevent spam.</small>
                    </div>
                    <input type="number" name="settings[max_open_reports_per_resident]"
                        value="<?= e($settings['max_open_reports_per_resident'] ?? 5) ?>" min="1" max="20"
                        class="input-small">
                </div>
            </div>
        </div>

        <!-- Maintenance Mode -->
        <div class="settings-card danger-zone">
            <div class="card-header">
                <h2>Maintenance Mode</h2>
                <p>Take the system offline temporarily.</p>
            </div>
            <div class="card-body">
                <div class="setting-item">
                    <div class="setting-info">
                        <label>Enable Maintenance Mode</label>
                        <small>Only Administrators can log in while active.</small>
                    </div>
                    <label class="toggle-switch">
                        <input type="hidden" name="settings[maintenance_mode]" value="0">
                        <input type="checkbox" name="settings[maintenance_mode]" value="1"
                            <?= ($settings['maintenance_mode'] ?? 0) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>

    </div>

    <div class="form-actions">
        <button type="submit" class="btn-primary btn-lg">Save Settings</button>
    </div>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>