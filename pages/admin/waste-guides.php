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
    $op = $_POST['op'] ?? '';

    if ($op === 'create') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $applies = $_POST['applies_to'] ?? 'report';
        
        if ($name === '') $error = 'Category name is required.';
        else {
            $pdo->prepare('INSERT INTO waste_categories (name, description, applies_to) VALUES (?,?,?)')
                ->execute([$name, $desc, $applies]);
            $success = 'Category created.';
        }
    } elseif ($op === 'update') {
        $id = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $applies = $_POST['applies_to'] ?? 'report';
        
        if ($name === '') $error = 'Category name is required.';
        else {
            $pdo->prepare('UPDATE waste_categories SET name=?, description=?, applies_to=? WHERE category_id=?')
                ->execute([$name, $desc, $applies, $id]);
            $success = 'Category updated.';
        }
    } elseif ($op === 'toggle') {
        $id = (int)($_POST['category_id'] ?? 0);
        $pdo->prepare('UPDATE waste_categories SET is_active = NOT is_active WHERE category_id=?')->execute([$id]);
        $success = 'Status updated.';
    } elseif ($op === 'delete') {
        $id = (int)($_POST['category_id'] ?? 0);
        $chk = $pdo->prepare('SELECT COUNT(*) FROM waste_reports WHERE category_id=?');
        $chk->execute([$id]);
        if ($chk->fetchColumn() > 0) {
            $error = 'Cannot delete: Category is currently used in reports.';
        } else {
            $pdo->prepare('DELETE FROM waste_categories WHERE category_id=?')->execute([$id]);
            $success = 'Category deleted.';
        }
    }
}

$categories = $pdo->query('SELECT * FROM waste_categories ORDER BY sort_order, name')->fetchAll();

$pageTitle = 'Waste Guides';
$extraCss = [asset('css/admin/waste-guides.css')];
$extraJs  = [asset('js/admin/waste-guides.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Waste Guides Management</h1>
    <p>Manage the categories used by residents for reporting and collection.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="guide-layout">
    <!-- Add Form -->
    <div class="guide-sidebar">
        <div class="form-card" style="position: sticky; top: 90px;">
            <h2>Add New Guide</h2>
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="op" value="create">
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="name" required placeholder="e.g., Bulky Waste">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Explain what this covers..."></textarea>
                </div>
                <div class="form-group">
                    <label>Applies To</label>
                    <select name="applies_to">
                        <option value="report">Reporting Only</option>
                        <option value="request">Collection Request Only</option>
                        <option value="both">Both</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-block">Add Category</button>
            </form>
        </div>
    </div>

    <!-- List -->
    <div class="guide-main">
        <div class="table-card">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Category Info</th>
                            <th>Applies To</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <!-- Read Mode -->
                        <tr class="read-row-<?= $c['category_id'] ?>">
                            <td>
                                <strong><?= e($c['name']) ?></strong><br>
                                <small class="text-muted"><?= e($c['description']) ?></small>
                            </td>
                            <td><span class="badge badge-info"><?= ucfirst($c['applies_to']) ?></span></td>
                            <td><span class="badge <?= $c['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-icon" onclick="toggleEdit(<?= $c['category_id'] ?>, true)" title="Edit">✏️</button>
                                    <form method="post" style="display:inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="op" value="toggle">
                                        <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
                                        <button class="btn-icon" title="Toggle Status">🔄</button>
                                    </form>
                                    <form method="post" style="display:inline" onsubmit="return confirm('Delete this category?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="op" value="delete">
                                        <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
                                        <button class="btn-icon text-danger" title="Delete">🗑️</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Edit Mode (Hidden) -->
                        <tr class="edit-row-<?= $c['category_id'] ?>" style="display:none; background:var(--gray-50);">
                            <td colspan="4">
                                <form method="post" class="inline-edit-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="op" value="update">
                                    <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
                                    <div class="form-row">
                                        <div class="form-group"><label>Name</label><input type="text" name="name" value="<?= e($c['name']) ?>" required></div>
                                        <div class="form-group">
                                            <label>Applies To</label>
                                            <select name="applies_to">
                                                <option value="report" <?= $c['applies_to']=='report'?'selected':'' ?>>Reporting</option>
                                                <option value="request" <?= $c['applies_to']=='request'?'selected':'' ?>>Collection</option>
                                                <option value="both" <?= $c['applies_to']=='both'?'selected':'' ?>>Both</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group"><label>Description</label><textarea name="description" rows="2"><?= e($c['description']) ?></textarea></div>
                                    <div style="display:flex; gap:0.5rem; justify-content:flex-end;">
                                        <button type="button" class="btn-outline btn-sm" onclick="toggleEdit(<?= $c['category_id'] ?>, false)">Cancel</button>
                                        <button type="submit" class="btn-primary btn-sm">Save Changes</button>
                                    </div>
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
<?php include __DIR__ . '/../../includes/footer.php'; ?>