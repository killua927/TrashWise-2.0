<?php
/**
 * Real-time validation endpoint for Registration
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$type  = $_GET['type'] ?? '';
$value = trim($_GET['value'] ?? '');

if ($value === '') {
    jsonResponse(['ok' => false, 'error' => 'Empty value.']);
}

$pdo = db();

if ($type === 'username') {
    if (strlen($value) < 3) {
        jsonResponse(['ok' => false, 'error' => 'Username must be at least 3 characters.']);
    }

    // Check if taken
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE username = ?');
    $stmt->execute([$value]);
    
    if (!$stmt->fetch()) {
        jsonResponse(['ok' => true, 'available' => true]);
    }

    // If taken, generate suggestions
    $suggestions = [];
    $base = preg_replace('/[^a-zA-Z0-9_]/', '', $value); // sanitize base
    
    // Generate 3 suggestions
    $candidates = [
        $base . rand(10, 99),
        $base . '_' . rand(100, 999),
        $base . '2024',
        $base . '_tw'
    ];

    foreach ($candidates as $candidate) {
        $check = $pdo->prepare('SELECT user_id FROM users WHERE username = ?');
        $check->execute([$candidate]);
        if (!$check->fetch()) {
            $suggestions[] = $candidate;
        }
        if (count($suggestions) >= 3) break;
    }

    jsonResponse([
        'ok' => true, 
        'available' => false, 
        'message' => 'Username is already taken.',
        'suggestions' => $suggestions
    ]);
    
} elseif ($type === 'email') {
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['ok' => false, 'error' => 'Invalid email format.']);
    }

    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
    $stmt->execute([$value]);
    
    if (!$stmt->fetch()) {
        jsonResponse(['ok' => true, 'available' => true]);
    }

    jsonResponse([
        'ok' => true, 
        'available' => false, 
        'message' => 'This email is already registered.'
    ]);
} else {
    jsonResponse(['ok' => false, 'error' => 'Invalid check type.']);
}