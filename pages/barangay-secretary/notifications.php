<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_BARANGAY_SECRETARY);

$uid = currentUserId();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $op = $_POST['op'] ?? '';
    
    if ($op === 'mark_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
        flash('success', 'All notifications marked as read.');
    } elseif ($op === 'delete') {
        $id = (int)($_POST['notification_id'] ?? 0);
        $pdo->prepare('DELETE FROM notifications WHERE notification_id = ? AND user_id = ?')->execute([$id, $uid]);
    } elseif ($op === 'toggle') {
        $id = (int)($_POST['notification_id'] ?? 0);
        $pdo->prepare('UPDATE notifications SET is_read = NOT is_read WHERE notification_id = ? AND user_id = ?')->execute([$id, $uid]);
    }
    redirect('/pages/barangay-secretary/notifications.php');
}

$notifications = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100');
$notifications->execute([$uid]);
$notifs = $notifications->fetchAll();

$pageTitle = 'Notifications';
$extraCss = [asset('css/barangay-secretary/notifications.css')];
$extraJs  = [asset('js/barangay-secretary/notifications.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Notifications</h1>
    <p>Stay updated with system alerts and community activity.</p>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="op" value="mark_all">
        <button type="submit" class="btn-outline">Mark All as Read</button>
    </form>
</div>

<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>

<div class="notif-container">
    <?php if (empty($notifs)): ?>
        <div class="empty-state">
            <span>🔕</span>
            <h3>No notifications yet</h3>
            <p>When system activity occurs, it will appear here.</p>
        </div>
    <?php else: ?>
        <?php foreach ($notifs as $n): ?>
        <div class="notif-card <?= $n['is_read'] ? 'read' : 'unread' ?>">
            <div class="notif-icon">
                <?php if ($n['type'] === 'announcement'): ?>📢
                <?php elseif ($n['type'] === 'submission'): ?>📝
                <?php elseif ($n['type'] === 'status_change'): ?>🔄
                <?php else: ?>🔔<?php endif; ?>
            </div>
            <div class="notif-content">
                <div class="notif-header">
                    <h3><?= e($n['title']) ?></h3>
                    <span class="notif-time"><?= e(timeAgo($n['created_at'])) ?></span>
                </div>
                <p><?= e($n['message']) ?></p>
                <?php if ($n['link_url']): ?>
                    <a href="<?= url($n['link_url']) ?>" class="notif-link">View Details →</a>
                <?php endif; ?>
            </div>
            <div class="notif-actions">
                <form method="post" style="display:inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="op" value="toggle">
                    <input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>">
                    <button class="btn-icon" title="<?= $n['is_read'] ? 'Mark as Unread' : 'Mark as Read' ?>">
                        <?= $n['is_read'] ? '📩' : '✅' ?>
                    </button>
                </form>
                <form method="post" style="display:inline" onsubmit="return confirm('Delete this notification?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="op" value="delete">
                    <input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>">
                    <button class="btn-icon text-danger" title="Delete">🗑️</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>