<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_ADMIN);

$uid = currentUserId();
$user = getUserById($uid);
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $op = $_POST['op'] ?? '';

    if ($op === 'update_info') {
        $fname = trim($_POST['first_name'] ?? '');
        $lname = trim($_POST['last_name'] ?? '');
        $uname = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        $chk = db()->prepare('SELECT user_id FROM users WHERE (username=? OR email=?) AND user_id != ?');
        $chk->execute([$uname, $email, $uid]);
        if ($chk->fetch()) {
            $error = 'Username or Email is already taken.';
        } else {
            db()->prepare('UPDATE users SET first_name=?, last_name=?, username=?, email=?, phone=? WHERE user_id=?')
                ->execute([$fname, $lname, $uname, $email, $phone, $uid]);
            $_SESSION['user']['first_name'] = $fname;
            $_SESSION['user']['last_name'] = $lname;
            $success = 'Personal information updated.';
        }
    } elseif ($op === 'update_password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';

        if (!password_verify($cur, $user['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } else {
            db()->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($new, PASSWORD_BCRYPT), $uid]);
            $success = 'Password changed successfully.';
        }
    } elseif ($op === 'update_photo') {
        if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $path = saveUploadedImage($_FILES['photo'], 'profile');
            if ($path) {
                db()->prepare('UPDATE users SET profile_photo=? WHERE user_id=?')->execute([$path, $uid]);
                $success = 'Profile photo updated.';
            } else {
                $error = 'Invalid image file or size too large.';
            }
        }
    }
}

// Re-fetch user to get updated data
$user = getUserById($uid);
$photo = $user['profile_photo'] ?? null; // Fix undefined array key warning
$roleName = $user['role_name'] ?? 'Administrator'; // Fix undefined array key warning

$pageTitle = 'My Profile';
$extraCss = [asset('css/admin/profile.css')];
$extraJs = [asset('js/admin/profile.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My Profile</h1>
    <p>Manage your personal information and security settings.</p>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<!-- Sidebar Info -->
<div class="profile-sidebar">
    <div class="profile-card">
        <div class="avatar-large">
            <?php if ($photo): ?>
                <img src="<?= asset('images/' . $photo) ?>" alt="Profile">
            <?php else: ?>
                <?= e(strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1))) ?>
            <?php endif; ?>
        </div>
        <h2><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
        <span class="badge badge-info"><?= e($roleName) ?></span>
        <p class="profile-email"><?= e($user['email']) ?></p>

        <form method="post" enctype="multipart/form-data" class="photo-form">
            <?= csrfField() ?>
            <input type="hidden" name="op" value="update_photo">
            <label for="photo-upload" class="btn-outline btn-sm"
                style="cursor:pointer; display:block; margin-top:1rem;">Change Photo</label>
            <input type="file" id="photo-upload" name="photo" accept="image/*" onchange="this.form.submit()"
                style="display:none;">
        </form>
    </div>
</div>

<!-- Main Forms -->
<div class="profile-main">
    <!-- Personal Info -->
    <div class="form-card">
        <h2>Personal Information</h2>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="op" value="update_info">
            <div class="form-row">
                <div class="form-group"><label>First Name</label><input type="text" name="first_name"
                        value="<?= e($user['first_name'] ?? '') ?>" required></div>
                <div class="form-group"><label>Last Name</label><input type="text" name="last_name"
                        value="<?= e($user['last_name'] ?? '') ?>" required></div>
            </div>
            <div class="form-row">
                <!-- Added ?? '' to prevent undefined warnings -->
                <div class="form-group"><label>Username</label><input type="text" name="username"
                        value="<?= e($user['username'] ?? '') ?>" required></div>
                <div class="form-group"><label>Email</label><input type="email" name="email"
                        value="<?= e($user['email'] ?? '') ?>" required></div>
            </div>
            <div class="form-group"><label>Phone Number</label><input type="text" name="phone"
                    value="<?= e($user['phone'] ?? '') ?>"></div>
            <button type="submit" class="btn-primary">Save Changes</button>
        </form>
    </div>

    <!-- Security -->
    <div class="form-card" style="margin-top: 2rem;">
        <h2>Security & Password</h2>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="op" value="update_password">
            <div class="form-group"><label>Current Password</label><input type="password" name="current_password"
                    required></div>
            <div class="form-group"><label>New Password</label><input type="password" name="new_password" required
                    minlength="8"></div>
            <button type="submit" class="btn-primary">Update Password</button>
        </form>
    </div>
</div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>