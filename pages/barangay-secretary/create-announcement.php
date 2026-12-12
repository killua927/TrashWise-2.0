<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_BARANGAY_SECRETARY);

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $publish = $_POST['publish_at'] ?: date('Y-m-d H:i:s');
    $expires = $_POST['expires_at'] ?: null;
    $isPublished = isset($_POST['is_published']) ? 1 : 0;

    if ($title === '' || $content === '') {
        $error = 'Title and content are required.';
    } else {
        $pdo = db();
        $stmt = $pdo->prepare('
            INSERT INTO announcements (title, content, author_id, publish_at, expires_at, is_published)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$title, $content, currentUserId(), $publish, $expires, $isPublished]);
        $annId = (int)$pdo->lastInsertId();
        logAudit(currentUserId(), AUDIT_CREATE_ANNOUNCEMENT, 'announcement', $annId, "Created: $title");
        flash('success', 'Announcement created.');
        redirect('/pages/barangay-secretary/announcements.php');
    }
}

$pageTitle = 'New Announcement';
$extraCss = [asset('css/barangay-secretary/create-announcement.css')];
$extraJs  = [asset('js/barangay-secretary/create-announcement.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>New Announcement</h1></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-card">
    <?= csrfField() ?>
    <div class="form-group"><label>Title *</label><input type="text" name="title" required></div>
    <div class="form-group"><label>Content *</label><textarea name="content" rows="8" required></textarea></div>
    <div class="form-row">
        <div class="form-group"><label>Publish At</label>
            <input type="datetime-local" name="publish_at" value="<?= date('Y-m-d\TH:i') ?>"></div>
        <div class="form-group"><label>Expires At (optional)</label>
            <input type="datetime-local" name="expires_at"></div>
    </div>
    <div class="form-group"><label><input type="checkbox" name="is_published" checked> Publish immediately</label></div>
    <button type="submit" class="btn-primary">Create</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>