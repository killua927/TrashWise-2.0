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
$user = getUserById($uid);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $fname = trim($_POST['first_name'] ?? '');
    $lname = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $addr  = trim($_POST['address'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $currentPass = $_POST['current_password'] ?? '';

    if ($fname === '' || $lname === '') {
        $error = 'First and last names are required.';
    } elseif ($newPass !== '' && strlen($newPass) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($newPass !== '' && !password_verify($currentPass, $user['password_hash'])) {
        $error = 'Current password is incorrect.';
    } else {
        if ($newPass !== '') {
            db()->prepare('UPDATE users SET first_name=?, last_name=?, phone=?, address=?, password_hash=? WHERE user_id=?')
                ->execute([$fname,$lname,$phone,$addr,password_hash($newPass,PASSWORD_BCRYPT),$uid]);
        } else {
            db()->prepare('UPDATE users SET first_name=?, last_name=?, phone=?, address=? WHERE user_id=?')
                ->execute([$fname,$lname,$phone,$addr,$uid]);
        }
        // Refresh session name
        $_SESSION['user']['first_name'] = $fname;
        $_SESSION['user']['last_name']  = $lname;
        flash('success','Profile updated.');
        redirect('/pages/resident/profile.php');
    }
}

$pageTitle = 'My Profile';
$extraCss = [asset('css/resident/profile.css')];
$extraJs  = [asset('js/resident/profile.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>My Profile</h1></div>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-card">
    <?= csrfField() ?>
    <div class="form-row">
        <div class="form-group"><label>First Name</label>
            <input type="text" name="first_name" value="<?= e($user['first_name']) ?>" required></div>
        <div class="form-group"><label>Last Name</label>
            <input type="text" name="last_name" value="<?= e($user['last_name']) ?>" required></div>
    </div>
    <div class="form-group"><label>Email</label>
        <input type="email" value="<?= e($user['email']) ?>" disabled></div>
    <div class="form-row">
        <div class="form-group"><label>Phone</label>
            <input type="text" name="phone" value="<?= e($user['phone']) ?>"></div>
        <div class="form-group"><label>Purok</label>
            <input type="text" value="<?= e($user['purok_name'] ?? '') ?>" disabled></div>
    </div>
    <div class="form-group"><label>Address</label>
        <input type="text" name="address" value="<?= e($user['address']) ?>"></div>
    <hr>
    <h3>Change Password</h3>
    <div class="form-group"><label>Current Password</label>
        <input type="password" name="current_password"></div>
    <div class="form-group"><label>New Password</label>
        <input type="password" name="new_password" minlength="8"></div>
    <button type="submit" class="btn-primary">Save Changes</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>