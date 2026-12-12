<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_BARANGAY_SECRETARY);

$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM announcements WHERE announcement_id=?');
$stmt->execute([$id]);
$a = $stmt->fetch();
if (!$a) { http_response_code(404); exit('Not found'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if ($title === '' || $content === '') {
        flash('error', 'Title and content are required.');
    } else {
        $pdo->prepare('UPDATE announcements SET title=?, content=?, publish_at=?, expires_at=?, is_published=? WHERE announcement_id=?')
            ->execute([
                $title, $content,
                $_POST['publish_at'] ?: date('Y-m-d H:i:s'),
                $_POST['expires_at'] ?: null,
                isset($_POST['is_published']) ? 1 : 0,
                $id,
            ]);
        logAudit(currentUserId(), AUDIT_CREATE_ANNOUNCEMENT, 'announcement', $id, "Updated: $title");
        flash('success', 'Announcement updated.');
        redirect('/pages/barangay-secretary/announcements.php');
    }
}

$pageTitle = 'Edit Announcement';
$extraCss = [asset('css/barangay-secretary/edit-announcement.css')];
$extraJs  = [asset('js/barangay-secretary/edit-announcement.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Edit Announcement</h1></div>
<?php if ($err = flash('error')): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="form-card">
    <?= csrfField() ?>
    <div class="form-group"><label>Title *</label><input type="text" name="title" value="<?= e($a['title']) ?>" required></div>
    <div class="form-group"><label>Content *</label><textarea name="content" rows="8" required><?= e($a['content']) ?></textarea></div>
    <div class="form-row">
        <div class="form-group"><label>Publish At</label>
            <input type="datetime-local" name="publish_at" value="<?= e(date('Y-m-d\TH:i', strtotime($a['publish_at']))) ?>"></div>
        <div class="form-group"><label>Expires At</label>
            <input type="datetime-local" name="expires_at" value="<?= $a['expires_at'] ? e(date('Y-m-d\TH:i', strtotime($a['expires_at']))) : '' ?>"></div>
    </div>
    <div class="form-group"><label><input type="checkbox" name="is_published" <?= $a['is_published'] ? 'checked' : '' ?>> Published</label></div>
    <button type="submit" class="btn-primary">Save</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>