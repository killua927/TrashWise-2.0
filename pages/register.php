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
$puroks = getAllPuroks();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $fname   = trim($_POST['first_name'] ?? '');
    $lname   = trim($_POST['last_name'] ?? '');
    $uname   = trim($_POST['username'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $purokId = (int)($_POST['purok_id'] ?? 0);
    $addr    = trim($_POST['address'] ?? '');
    $pass    = $_POST['password'] ?? '';
    $pass2   = $_POST['password_confirm'] ?? '';

    if ($fname === '' || $lname === '' || $uname === '' || $email === '' || $pass === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email.';
    } elseif (strlen($uname) < 3) {
        $error = 'Username must be at least 3 characters.';
    } elseif (strlen($pass) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match.';
    } elseif ($purokId < 1 || $purokId > TOTAL_PUROKS) {
        $error = 'Please select a valid purok.';
    } else {
        $check = db()->prepare('SELECT user_id FROM users WHERE email = ? OR username = ?');
        $check->execute([$email, $uname]);
        if ($check->fetch()) {
            $error = 'An account with that email or username already exists.';
        } else {
            $roleStmt = db()->prepare('SELECT role_id FROM roles WHERE role_key = "resident"');
            $roleStmt->execute();
            $roleId = (int)$roleStmt->fetchColumn();

            $insert = db()->prepare('
                INSERT INTO users (role_id, purok_id, first_name, last_name, username, email, phone, address, password_hash, is_active, email_verified, is_self_registered)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, 1)
            ');
            $insert->execute([
                $roleId, $purokId, $fname, $lname, $uname, $email, $phone, $addr,
                password_hash($pass, PASSWORD_BCRYPT),
            ]);
            $newId = (int)db()->lastInsertId();
            logAudit($newId, AUDIT_REGISTER, 'user', $newId, 'Resident registered');
            notifyUser($newId, 'Welcome to TrashWise',
                'Your account has been created. You can now report waste concerns and request collection.',
                NOTIF_SYSTEM, '/pages/resident/dashboard.php');
            flash('success', 'Account created! You may now sign in.');
            redirect('/pages/login.php');
        }
    }
}
$pageTitle = 'Register';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register – TrashWise</title>
<link rel="icon" href="<?= asset('images/branding/trashwise-logo.png') ?>">
<link rel="stylesheet" href="<?= asset('css/register.css') ?>">
</head>
<body class="auth-body">
    <div class="auth-bg"></div>

    <a href="<?= url('index.php') ?>" class="back-home-btn">
        <span>←</span> Back to Home
    </a>

    <div class="auth-card auth-card-wide">
        <div class="auth-brand">
            <img src="<?= asset('images/branding/trashwise-logo.png') ?>" alt="TrashWise" class="auth-logo">
            <span>TrashWise</span>
        </div>
        <h1>Create Your Account</h1>
        <p class="auth-sub">Join your community in keeping <?= e(BARANGAY_NAME) ?> clean.</p>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate id="registerForm">
            <?= csrfField() ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required value="<?= e($_POST['first_name'] ?? '') ?>" placeholder="Juan">
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required value="<?= e($_POST['last_name'] ?? '') ?>" placeholder="Dela Cruz">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="username">Username *</label>
                    <div class="input-wrapper">
                        <input type="text" id="username" name="username" required value="<?= e($_POST['username'] ?? '') ?>" placeholder="juandc123" autocomplete="username">
                        <span class="validation-icon" id="username-icon"></span>
                    </div>
                    <small class="validation-msg" id="username-msg"></small>
                    <div class="suggestions-box" id="username-suggestions" style="display:none;"></div>
                </div>
                <div class="form-group">
                    <label for="email">Email *</label>
                    <div class="input-wrapper">
                        <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="juan@example.com" autocomplete="email">
                        <span class="validation-icon" id="email-icon"></span>
                    </div>
                    <small class="validation-msg" id="email-msg"></small>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="text" id="phone" name="phone" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="09XX XXX XXXX">
                </div>
                <div class="form-group">
                    <label for="purok_id">Purok *</label>
                    <select id="purok_id" name="purok_id" required>
                        <option value="">— Select Purok —</option>
                        <?php foreach ($puroks as $p): ?>
                            <option value="<?= (int)$p['purok_id'] ?>" <?= (($_POST['purok_id'] ?? '') == $p['purok_id']) ? 'selected' : '' ?>>
                                <?= e($p['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="address">Street Address</label>
                <input type="text" id="address" name="address" value="<?= e($_POST['address'] ?? '') ?>" placeholder="House No., Street Name">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required minlength="8" placeholder="Min. 8 characters">
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirm Password *</label>
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="8" placeholder="Re-enter password">
                </div>
            </div>

            <button type="button" class="btn-primary btn-block btn-lg" id="proceedToOtpBtn">Create Account</button>
        </form>
        <p class="auth-footer">Already have an account? <a href="<?= url('pages/login.php') ?>">Sign In</a></p>
    </div>

    <!-- OTP Verification Modal -->
    <div id="otpModal" class="otp-modal-overlay" style="display:none;">
        <div class="otp-modal-content">
            <div class="otp-header">
                <h2>SMS Verification</h2>
                <p>We've sent a 6-digit code to <strong id="otpPhoneDisplay"></strong></p>
            </div>

            <!-- Simulated SMS Preview -->
            <div class="sms-preview">
                <div class="sms-header">
                    <span class="sms-sender">TrashWise (Simulation)</span>
                    <span class="sms-time">Just now</span>
                </div>
                <div class="sms-bubble">
                    <p>Your TrashWise verification code is: <strong id="smsOtpCode">000000</strong></p>
                    <small>This is a simulated SMS for demonstration purposes only.</small>
                </div>
            </div>

            <div class="otp-input-container">
                <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]*">
            </div>

            <div id="otpMessage" class="otp-message"></div>

            <div class="otp-actions">
                <button type="button" class="btn-primary btn-block" id="verifyOtpBtn">Verify OTP</button>
                <button type="button" class="btn-outline btn-block" id="resendOtpBtn" disabled>Resend OTP (<span id="otpTimer">60</span>s)</button>
                <button type="button" class="btn-text btn-block" id="cancelOtpBtn">Cancel</button>
            </div>
        </div>
    </div>

    <script src="<?= asset('js/register.js') ?>"></script>
</body>
</html>