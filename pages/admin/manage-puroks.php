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
    $id = (int)($_POST['purok_id'] ?? 0);
    if ($id) {
        $pdo->prepare('UPDATE puroks SET is_active = NOT is_active WHERE purok_id=?')->execute([$id]);
        flash('success','Purok status updated.');
    }
    redirect('/pages/admin/manage-puroks.php');
}
$rows = getAllPuroks(false);
$pageTitle = 'Puroks';
$extraCss = [asset('css/admin/manage-puroks.css')];
$extraJs  = [asset('js/admin/manage-puroks.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Barangay Puroks</h1>
    <p><?= e(BARANGAY_NAME) ?> · <?= e(MUNICIPALITY) ?></p></div>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<table class="table">
<thead><tr><th>Purok</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php foreach ($rows as $p): ?>
<tr>
    <td><?= e($p['name']) ?></td>
    <td><?= $p['is_active'] ? 'Active' : 'Inactive' ?></td>
    <td>
        <form method="post" style="display:inline"><?= csrfField() ?>
            <input type="hidden" name="purok_id" value="<?= (int)$p['purok_id'] ?>">
            <button class="btn-outline btn-sm"><?= $p['is_active'] ? 'Disable' : 'Enable' ?></button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php include __DIR__ . '/../../includes/footer.php'; ?>