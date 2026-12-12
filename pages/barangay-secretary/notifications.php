<?php
// Same pattern as purok-officer/notifications.php, role = barangay_secretary.
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_BARANGAY_SECRETARY);
$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$stmt->execute([currentUserId()]);
$notifications = $stmt->fetchAll();
$pageTitle = 'Notifications';
$extraCss = [asset('css/barangay-secretary/notifications.css')];
$extraJs  = [asset('js/barangay-secretary/notifications.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Notifications</h1></div>
<?php if (empty($notifications)): ?><p class="empty">No notifications.</p>
<?php else: ?><div class="notif-list">
<?php foreach ($notifications as $n): ?>
    <div class="notif-item <?= $n['is_read']?'read':'unread' ?>">
        <h3><?= e($n['title']) ?></h3><p><?= e($n['message']) ?></p>
        <small><?= e(timeAgo($n['created_at'])) ?></small>
    </div>
<?php endforeach; ?></div><?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>