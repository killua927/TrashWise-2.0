<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
if (!isLoggedIn() || currentRole() !== ROLE_ADMIN) {
    jsonResponse(['ok' => false, 'error' => 'Unauthorized'], 401);
}

$purokId = (int)($_GET['purok_id'] ?? 0);
$pdo = db();

// Fetch Purok Officers & Secretary
$stmt = $pdo->prepare("
    SELECT u.first_name, u.last_name, u.username, u.email, r.role_name 
    FROM users u 
    JOIN roles r ON r.role_id = u.role_id 
    WHERE u.purok_id = ? AND u.is_active = 1 AND r.role_key IN ('purok_officer', 'barangay_secretary')
");
$stmt->execute([$purokId]);
$personnel = $stmt->fetchAll();

// Fetch Residents
$stmt = $pdo->prepare("
    SELECT u.first_name, u.last_name, u.username, u.email 
    FROM users u 
    JOIN roles r ON r.role_id = u.role_id 
    WHERE u.purok_id = ? AND u.is_active = 1 AND r.role_key = 'resident'
");
$stmt->execute([$purokId]);
$residents = $stmt->fetchAll();

jsonResponse(['ok' => true, 'personnel' => $personnel, 'residents' => $residents]);