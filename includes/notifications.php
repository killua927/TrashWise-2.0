<?php
$notifCount = getUnreadNotificationCount((int)($_SESSION['user_id'] ?? 0));
?>
<div class="tw-notif-wrap">
    <a href="<?= url('pages/' . currentRole() . '/notifications.php') ?>" class="tw-notif-bell" aria-label="Notifications">
        🔔
        <?php if ($notifCount > 0): ?>
            <span class="tw-notif-badge"><?= $notifCount > 99 ? '99+' : $notifCount ?></span>
        <?php endif; ?>
    </a>
</div>