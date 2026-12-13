<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);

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
        $phone = trim($_POST['phone'] ?? '');
        $addr  = trim($_POST['address'] ?? '');

        if ($fname === '' || $lname === '') {
            $error = 'First and last names are required.';
        } else {
            db()->prepare('UPDATE users SET first_name=?, last_name=?, phone=?, address=? WHERE user_id=?')
                ->execute([$fname, $lname, $phone, $addr, $uid]);
            // Update session name so it reflects immediately in header
            $_SESSION['user']['first_name'] = $fname;
            $_SESSION['user']['last_name'] = $lname;
            $success = 'Personal information updated successfully.';
        }
    } elseif ($op === 'update_password') {
        $curPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';

        if (!password_verify($curPass, $user['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 8) {
            $error = 'New password must be at least 8 characters.';
        } else {
            db()->prepare('UPDATE users SET password_hash=? WHERE user_id=?')
                ->execute([password_hash($newPass, PASSWORD_BCRYPT), $uid]);
            $success = 'Password updated successfully.';
        }
    }
}

// Re-fetch user to get updated data
$user = getUserById($uid);

$pageTitle = 'My Profile';
$extraCss = [asset('css/purok-officer/profile.css')];
$extraJs  = [asset('js/purok-officer/profile.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My Profile</h1>
    <p>Manage your personal information and security settings.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="profile-layout">
    <!-- Sidebar Info -->
    <div class="profile-sidebar">
        <div class="profile-card">
            <div class="avatar-large">
                <?php if (!empty($user['profile_photo'])): ?>
                    <img src="<?= asset('images/' . $user['profile_photo']) ?>" alt="Profile">
                <?php else: ?>
                    <?= e(strtoupper(substr($user['first_name'],0,1) . substr($user['last_name'],0,1))) ?>
                <?php endif; ?>
            </div>
            <h2><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
            <span class="badge badge-info"><?= e($user['role_name'] ?? 'Purok Officer') ?></span>
            <p class="profile-email"><?= e($user['email']) ?></p>
            
            <div class="profile-meta">
                <div class="meta-item">
                    <span class="meta-label">Username</span>
                    <span class="meta-value">@<?= e($user['username'] ?? '') ?></span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Purok</span>
                    <span class="meta-value"><?= e($user['purok_name'] ?? 'Not assigned') ?></span>
                </div>
            </div>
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
                    <div class="form-group">
                        <label>First Name</label>
                        <!-- SAFE FALLBACK using ?? '' -->
                        <input type="text" name="first_name" value="<?= e($user['first_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" value="<?= e($user['last_name'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" value="<?= e($user['email'] ?? '') ?>" disabled style="background:var(--gray-100); cursor:not-allowed;">
                    <small style="color:var(--gray-500); font-size:0.8rem; margin-top:0.25rem; display:block;">Email cannot be changed. Contact admin if needed.</small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <!-- SAFE FALLBACK -->
                        <input type="text" name="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="e.g. 09123456789">
                    </div>
                    <div class="form-group">
                        <label>Purok</label>
                        <input type="text" value="<?= e($user['purok_name'] ?? 'Not assigned') ?>" disabled style="background:var(--gray-100); cursor:not-allowed;">
                    </div>
                </div>

                <div class="form-group">
                    <label>Home Address</label>
                    <!-- SAFE FALLBACK -->
                    <input type="text" name="address" value="<?= e($user['address'] ?? '') ?>" placeholder="House No., Street Name">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Save Changes</button>
                </div>
            </form>
        </div>

        <!-- Security / Password -->
        <div class="form-card" style="margin-top: 2rem;">
            <h2>Change Password</h2>
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="op" value="update_password">
                
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required placeholder="Enter your current password">
                </div>
                
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required minlength="8" placeholder="Minimum 8 characters">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>