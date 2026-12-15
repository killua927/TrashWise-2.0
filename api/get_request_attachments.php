<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
header('Content-Type: application/json');

if (!isLoggedIn() || currentRole() !== ROLE_STAFF) {
    jsonResponse(['success' => false, 'error' => 'Unauthorized'], 403);
}

$requestId = (int)($_GET['request_id'] ?? 0);
$stmt = db()->prepare('SELECT file_path FROM request_attachments WHERE request_id = ?');
$stmt->execute([$requestId]);
$files = $stmt->fetchAll(PDO::FETCH_COLUMN);

jsonResponse(['success' => true, 'files' => $files]);