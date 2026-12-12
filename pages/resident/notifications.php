<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_RESIDENT);
$uid = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
    verifyCsrf();
    db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);
    flash('success','All notifications marked as read.');
    redirect('/pages/resident/notifications.php');
}

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$stmt->execute([$uid]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
$extraCss = [asset('css/resident/notifications.css')];
$extraJs  = [asset('js/resident/notifications.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Notifications</h1>
    <form method="post"><?= csrfField() ?>
        <button type="submit" name="mark_all" value="1" class="btn-outline">Mark All Read</button>
    </form>
</div>
<?php if (empty($notifications)): ?>
    <p class="empty">No notifications yet.</p>
<?php else: ?>
    <div class="notif-list">
        <?php foreach ($notifications as $n): ?>
            <div class="notif-item <?= $n['is_read'] ? 'read' : 'unread' ?>">
                <h3><?= e($n['title']) ?></h3>
                <p><?= e($n['message']) ?></p>
                <small><?= e(timeAgo($n['created_at'])) ?></small>
                <?php if ($n['link_url']): ?>
                    <a href="<?= e($n['link_url']) ?>">View →</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>