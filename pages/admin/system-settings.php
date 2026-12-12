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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach (($_POST['settings'] ?? []) as $key => $val) {
        $pdo->prepare('UPDATE system_settings SET setting_value=?, updated_by=? WHERE setting_key=?')
            ->execute([$val, currentUserId(), $key]);
    }
    logAudit(currentUserId(), 'UPDATE_SETTINGS', 'system', null, 'Updated system settings');
    flash('success', 'Settings saved.');
    redirect('/pages/admin/system-settings.php');
}
$rows = $pdo->query('SELECT * FROM system_settings ORDER BY setting_key')->fetchAll();
$pageTitle = 'System Settings';
$extraCss = [asset('css/admin/system-settings.css')];
$extraJs  = [asset('js/admin/system-settings.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>System Settings</h1></div>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<form method="post" class="form-card">
    <?= csrfField() ?>
    <?php foreach ($rows as $r): ?>
        <div class="form-group">
            <label><?= e($r['setting_key']) ?> <small>(<?= e($r['description']) ?>)</small></label>
            <input type="text" name="settings[<?= e($r['setting_key']) ?>]" value="<?= e($r['setting_value']) ?>">
        </div>
    <?php endforeach; ?>
    <button class="btn-primary">Save Settings</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>