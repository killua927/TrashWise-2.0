<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_BARANGAY_SECRETARY);
$pdo = db();
$rows = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC')->fetchAll();
$pageTitle = 'Announcements';
$extraCss = [asset('css/barangay-secretary/announcements.css')];
$extraJs  = [asset('js/barangay-secretary/announcements.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Announcements</h1>
    <a href="<?= url('pages/barangay-secretary/create-announcement.php') ?>" class="btn-primary">+ New</a></div>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<?php if (empty($rows)): ?><p class="empty">No announcements yet.</p>
<?php else: ?>
<table class="table">
<thead><tr><th>Title</th><th>Published</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as $a): ?>
    <tr>
        <td><?= e($a['title']) ?></td>
        <td><?= e(formatDate($a['publish_at'])) ?></td>
        <td><?= $a['is_published'] ? 'Published' : 'Draft' ?></td>
        <td>
            <a href="<?= url('pages/barangay-secretary/edit-announcement.php?id='.$a['announcement_id']) ?>">Edit</a>
        </td>
    </tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>