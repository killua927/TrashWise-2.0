<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
if (isLoggedIn()) redirect('/index.php');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $loginId = trim($_POST['login_id'] ?? ''); // Can be email or username
    $pass    = $_POST['password'] ?? '';

    if ($loginId === '' || $pass === '') {
        $error = 'Please enter your email/username and password.';
    } else {
        // Check if input is email or username
        $stmt = db()->prepare('
            SELECT u.*, r.role_key, r.role_name, p.name AS purok_name
            FROM users u
            JOIN roles r ON r.role_id = u.role_id
            LEFT JOIN puroks p ON p.purok_id = u.purok_id
            WHERE u.email = ? OR u.username = ?
        ');
        $stmt->execute([$loginId, $loginId]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($pass, $user['password_hash'])) {
            $error = 'Invalid credentials. Please check your email/username and password.';
            logAudit($user['user_id'] ?? null, 'LOGIN_FAILED', 'user', $user['user_id'] ?? null, 'Failed login attempt');
        } elseif (!$user['is_active']) {
            $error = 'Your account is inactive. Contact the barangay.';
        } else {
            loginUser($user);
            db()->prepare('UPDATE users SET last_login_at = NOW() WHERE user_id = ?')->execute([$user['user_id']]);
            logAudit($user['user_id'], AUDIT_LOGIN, 'user', $user['user_id'], 'Successful login');

            $redirects = [
                'resident'           => '/pages/resident/dashboard.php',
                'purok_officer'      => '/pages/purok-officer/dashboard.php',
                'barangay_secretary' => '/pages/barangay-secretary/dashboard.php',
                'staff'              => '/pages/staff/dashboard.php',
                'admin'              => '/pages/admin/dashboard.php',
            ];
            redirect($redirects[$user['role_key']] ?? '/index.php');
        }
    }
}
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login – TrashWise</title>
<link rel="stylesheet" href="<?= asset('css/login.css') ?>">
</head>
<body class="auth-body">
    <!-- Background Image Overlay -->
    <div class="auth-bg"></div>

    <!-- Back to Home Button -->
    <a href="<?= url('index.php') ?>" class="back-home-btn">
        <span>←</span> Back to Home
    </a>

    <div class="auth-card">
        <div class="auth-brand">
            <img src="<?= asset('images/branding/trashwise-logo.png') ?>" alt="TrashWise" class="auth-logo">
            <span>TrashWise</span>
        </div>
        <h1>Welcome Back</h1>
        <p class="auth-sub">Sign in to continue making our barangay clean.</p>
        
        <?php if (!empty($_GET['error'])): ?>
            <div class="alert alert-error"><?= e($_GET['error'] === 'login_required' ? 'Please sign in to continue.' : $_GET['error']) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate id="loginForm">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="login_id">Email or Username</label>
                <input type="text" id="login_id" name="login_id" required autocomplete="username" 
                       value="<?= e($_POST['login_id'] ?? '') ?>" placeholder="e.g. jaylord or jaylord@gmail.com">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
            </div>
            <button type="submit" class="btn-primary btn-block btn-lg">Sign In</button>
        </form>
        <p class="auth-footer">New here? <a href="<?= url('pages/register.php') ?>">Create an account</a></p>
    </div>
    <script src="<?= asset('js/login.js') ?>"></script>
</body>
</html>