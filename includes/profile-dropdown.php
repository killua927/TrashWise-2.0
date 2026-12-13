<?php
$u = currentUser();
$role = $_SESSION['role'] ?? 'resident';
// Convert 'purok_officer' to 'purok-officer'
$urlRole = str_replace('_', '-', $role); 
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
        <!-- Use $urlRole instead of $role -->
        <a href="<?= url('pages/' . $urlRole . '/profile.php') ?>">My Profile</a>
        <a href="<?= url('pages/logout.php') ?>">Logout</a>
    </div>
</div>