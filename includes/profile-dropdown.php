<?php
$u = currentUser();
$role = $_SESSION['role'] ?? 'resident'; // Safely get the role
?>
<div class="tw-profile">
    <button class="tw-profile-trigger" id="profileTrigger">
        <span class="tw-avatar"><?= e(strtoupper(substr($u['first_name'],0,1) . substr($u['last_name'],0,1))) ?></span>
        <span class="tw-profile-name"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></span>
        <span class="tw-caret">▾</span>
    </button>
    <div class="tw-profile-menu" id="profileMenu" hidden>
        <div class="tw-profile-info">
            <strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong>
            <small><?= e($u['email']) ?></small>
        </div>
        <a href="<?= url('pages/' . $role . '/profile.php') ?>">My Profile</a>
        <a href="<?= url('pages/logout.php') ?>">Logout</a>
    </div>
</div>