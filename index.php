<?php
/**
 * TrashWise - Entry Point
 * Routes users based on authentication status and role.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/auth.php';

startSecureSession();

// Already logged in? Route to role dashboard
if (isLoggedIn()) {
    $role = $_SESSION['role'] ?? '';
    $redirects = [
        'resident'          => '/pages/resident/dashboard.php',
        'purok_officer'     => '/pages/purok-officer/dashboard.php',
        'barangay_secretary'=> '/pages/barangay-secretary/dashboard.php',
        'staff'             => '/pages/staff/dashboard.php',
        'admin'             => '/pages/admin/dashboard.php',
    ];
    $dest = $redirects[$role] ?? '/pages/public/home.php';
    header('Location: ' . BASE_URL . $dest);
    exit;
}

// Show public homepage
header('Location: ' . BASE_URL . '/pages/public/home.php');
exit;