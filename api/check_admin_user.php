<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
if (!isLoggedIn() || currentRole() !== ROLE_ADMIN) {
    jsonResponse(['ok' => false, 'error' => 'Unauthorized'], 401);
}

$type  = $_GET['type'] ?? '';
$value = trim($_GET['value'] ?? '');
$excludeId = (int)($_GET['exclude_id'] ?? 0);

if ($value === '') {
    jsonResponse(['ok' => false, 'error' => 'Empty value.']);
}

$pdo = db();
$sql = "SELECT user_id FROM users WHERE $type = ?";
$params = [$value];

if ($excludeId > 0) {
    $sql .= " AND user_id != ?";
    $params[] = $excludeId;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

if ($stmt->fetch()) {
    jsonResponse(['ok' => true, 'available' => false, 'message' => ucfirst($type) . ' is already taken.']);
}

jsonResponse(['ok' => true, 'available' => true]);