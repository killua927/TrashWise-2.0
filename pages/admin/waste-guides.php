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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $op = $_POST['op'] ?? 'create';
    if ($op === 'create') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $applies = $_POST['applies_to'] ?? 'report';
        if ($name === '') $error = 'Name required.';
        else {
            $pdo->prepare('INSERT INTO waste_categories (name, description, applies_to, sort_order) VALUES (?,?,?,?)')
                ->execute([$name, $desc, $applies, (int)($_POST['sort_order'] ?? 0)]);
            flash('success','Category created.');
            redirect('/pages/admin/waste-guides.php');
        }
    } elseif ($op === 'toggle') {
        $id = (int)($_POST['category_id'] ?? 0);
        $pdo->prepare('UPDATE waste_categories SET is_active = NOT is_active WHERE category_id=?')->execute([$id]);
        flash('success','Category status updated.');
        redirect('/pages/admin/waste-guides.php');
    }
}
$rows = $pdo->query('SELECT * FROM waste_categories ORDER BY sort_order, name')->fetchAll();
$pageTitle = 'Waste Guides';
$extraCss = [asset('css/admin/waste-guides.css')];
$extraJs  = [asset('js/admin/waste-guides.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Waste Categories</h1></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>

<form method="post" class="form-card">
    <?= csrfField() ?>
    <input type="hidden" name="op" value="create">
    <h2>Add Category</h2>
    <div class="form-group"><label>Name</label><input type="text" name="name" required></div>
    <div class="form-group"><label>Description</label><textarea name="description" rows="2"></textarea></div>
    <div class="form-row">
        <div class="form-group"><label>Applies To</label>
            <select name="applies_to"><option value="report">Report</option><option value="request">Request</option><option value="both">Both</option></select></div>
        <div class="form-group"><label>Sort Order</label><input type="number" name="sort_order" value="0"></div>
    </div>
    <button class="btn-primary">Add Category</button>
</form>

<h2 style="margin-top:2rem">Categories</h2>
<table class="table">
<thead><tr><th>Name</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php foreach ($rows as $c): ?>
<tr>
    <td><?= e($c['name']) ?></td>
    <td><?= e($c['applies_to']) ?></td>
    <td><?= $c['is_active'] ? 'Active' : 'Inactive' ?></td>
    <td>
        <form method="post" style="display:inline"><?= csrfField() ?>
            <input type="hidden" name="op" value="toggle">
            <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
            <button class="btn-outline btn-sm"><?= $c['is_active']?'Disable':'Enable' ?></button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php include __DIR__ . '/../../includes/footer.php'; ?>