<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
if (isLoggedIn()) {
    logAudit(currentUserId(), AUDIT_LOGOUT, 'user', currentUserId(), 'Logged out');
}
logoutUser();
flash('success', 'You have been signed out.');
redirect('/pages/login.php');