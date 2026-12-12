<?php
require_once __DIR__ . '/config/database.php';

$accounts = [
    'jaylord@gmail.com' => 'jaylord123',
    'unabia@gmail.com'  => 'unabia123',
    'algaba@gmail.com'  => 'algaba123',
    'jelian@gmail.com'  => 'jelian123',
    'cabillo@gmail.com' => 'cabillo123',
];

try {
    $pdo = db();
    $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE email = ?');
    
    foreach ($accounts as $email => $plain) {
        $hash = password_hash($plain, PASSWORD_BCRYPT);
        $stmt->execute([$hash, $email]);
        echo "Updated password for: {$email}\n";
    }
    echo "All done! You can now login.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}