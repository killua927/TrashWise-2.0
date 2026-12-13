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

    if ($op === 'create' || $op === 'update') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $publish = $_POST['publish_at'] ?: date('Y-m-d H:i:s');
        $expires = $_POST['expires_at'] ?: null;
        $isPublished = isset($_POST['is_published']) ? 1 : 0;

        if ($title === '' || $content === '') {
            $error = 'Title and content are required.';
        } else {
            if ($op === 'create') {
                $pdo->prepare('INSERT INTO announcements (title, content, author_id, publish_at, expires_at, is_published) VALUES (?,?,?,?,?,?)')
                    ->execute([$title, $content, currentUserId(), $publish, $expires, $isPublished]);
                $success = 'Announcement created.';
            } else {
                $id = (int) ($_POST['announcement_id'] ?? 0);
                $pdo->prepare('UPDATE announcements SET title=?, content=?, publish_at=?, expires_at=?, is_published=? WHERE announcement_id=?')
                    ->execute([$title, $content, $publish, $expires, $isPublished, $id]);
                $success = 'Announcement updated.';
            }
        }
    } elseif ($op === 'delete') {
        $id = (int) ($_POST['announcement_id'] ?? 0);
        $pdo->prepare('DELETE FROM announcements WHERE announcement_id=?')->execute([$id]);
        $success = 'Announcement deleted.';
    } elseif ($op === 'toggle') {
        $id = (int) ($_POST['announcement_id'] ?? 0);
        $pdo->prepare('UPDATE announcements SET is_published = NOT is_published WHERE announcement_id=?')->execute([$id]);
        $success = 'Status updated.';
    }
}

$announcements = $pdo->query('
    SELECT a.*, CONCAT(u.first_name, " ", u.last_name) AS author 
    FROM announcements a JOIN users u ON u.user_id = a.author_id 
    ORDER BY a.created_at DESC
')->fetchAll();

$pageTitle = 'Manage Announcements';
$extraCss = [asset('css/admin/announcements.css')];
$extraJs = [asset('js/admin/announcements.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Barangay Announcements</h1>
    <p>Publish advisories, schedules, and news for all residents.</p>
    <!-- Scrolls user down to the form -->
    <a href="#create-announcement" class="btn-primary">+ New Announcement</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<!-- Feed -->
<div class="announcement-feed">
    <?php if (empty($announcements)): ?>
        <p class="empty">No announcements published yet.</p>
    <?php else: ?>
        <?php foreach ($announcements as $a): ?>
            <div class="feed-card <?= $a['is_published'] ? '' : 'draft' ?>">
                <div class="feed-header">
                    <div>
                        <span class="badge <?= $a['is_published'] ? 'badge-success' : 'badge-warning' ?>">
                                <?= $a['is_published'] ? 'Published' : 'Draft' ?>
                        </span>
                        <span class="feed-date"><?= e(formatDate($a['publish_at'])) ?></span>
                    </div>
                    <div class="action-buttons">
                        <button class="btn-icon" onclick='openEditModal(<?= json_encode($a) ?>)' title="Edit">✏️</button>
                        <form method="post" style="display:inline">
                                <?= csrfField() ?>
                            <input type="hidden" name="op" value="toggle">
                            <input type="hidden" name="announcement_id" value="<?= (int) $a['announcement_id'] ?>">
                            <button class="btn-icon" title="Toggle Publish">👁️</button>
                        </form>
                        <form method="post" style="display:inline" onsubmit="return confirm('Delete this announcement?');">
                                <?= csrfField() ?>
                            <input type="hidden" name="op" value="delete">
                            <input type="hidden" name="announcement_id" value="<?= (int) $a['announcement_id'] ?>">
                            <button class="btn-icon text-danger" title="Delete">🗑️</button>
                        </form>
                    </div>
                </div>
                <h2 class="feed-title"><?= e($a['title']) ?></h2>
                <div class="feed-content"><?= nl2br(e($a['content'])) ?></div>
                <div class="feed-footer">Published by <strong><?= e($a['author']) ?></strong></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Create Form -->
<div class="create-form-wrapper" id="create-announcement">
    <h2>Create New Announcement</h2>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="op" value="create">

        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required placeholder="e.g., Schedule for Bulky Waste Collection">
        </div>

        <div class="form-group">
            <label>Content</label>
            <textarea name="content" required placeholder="Write your announcement here..."></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Publish Date</label>
                <input type="datetime-local" name="publish_at" value="<?= date('Y-m-d\TH:i') ?>">
            </div>
            <div class="form-group">
                <label>Expiry Date (Optional)</label>
                <input type="datetime-local" name="expires_at">
            </div>
        </div>

        <div class="form-group">
            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                <input type="checkbox" name="is_published" checked style="width:auto; transform:scale(1.2);">
                Publish immediately
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-primary">Save Announcement</button>
        </div>
    </form>
</div>

<!-- MODAL FORM -->
<div id="announcementModal" class="modal-overlay" style="display:none;">
    <div class="modal-content" style="max-width: 700px;">
        <h2 id="modalTitle">New Announcement</h2>
        <form method="post" id="annForm">
            <?= csrfField() ?>
            <input type="hidden" name="op" id="formOp" value="create">
            <input type="hidden" name="announcement_id" id="formId">

            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" id="formTitle" required>
            </div>
            <div class="form-group">
                <label>Content</label>
                <textarea name="content" id="formContent" rows="6" required></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Publish Date</label>
                    <input type="datetime-local" name="publish_at" id="formPublish" value="<?= date('Y-m-d\TH:i') ?>">
                </div>
                <div class="form-group">
                    <label>Expiry Date</label>
                    <input type="datetime-local" name="expires_at" id="formExpires">
                </div>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="is_published" id="formIsPublished" checked> Publish
                    immediately</label>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-primary">Save Announcement</button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>