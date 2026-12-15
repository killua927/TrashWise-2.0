<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
if (!isLoggedIn() || currentRole() !== ROLE_RESIDENT) {
    jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
}

verifyCsrf();

$requestId = (int)($_POST['request_id'] ?? 0);
$method = trim($_POST['payment_method'] ?? '');
$uid = currentUserId();

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM collection_requests WHERE request_id = ? AND requester_id = ?');
$stmt->execute([$requestId, $uid]);
$rq = $stmt->fetch();

if (!$rq) jsonResponse(['success' => false, 'error' => 'Request not found.']);
if ($rq['payment_status'] === 'paid') jsonResponse(['success' => false, 'error' => 'Already paid.']);
if ($rq['status'] !== 'confirmed') jsonResponse(['success' => false, 'error' => 'Request is not confirmed.']);

// Generate simulated transaction reference
$txnRef = 'SIM-' . strtoupper(bin2hex(random_bytes(5)));

$pdo->beginTransaction();
try {
    $pdo->prepare('
        UPDATE collection_requests 
        SET payment_status="paid", payment_method=?, transaction_ref=?, paid_at=NOW(), status="ready_for_collection"
        WHERE request_id=?
    ')->execute([$method, $txnRef, $requestId]);

    recordStatusChange('request', $requestId, $rq['status'], 'ready_for_collection', $uid, "Simulated payment completed via $method (Ref: $txnRef)");
    
    // Notify Staff
    $staffUsers = $pdo->query('SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_key="staff" AND u.is_active=1')->fetchAll();
    foreach ($staffUsers as $su) {
        notifyUser((int)$su['user_id'], 'Payment Received', 
            "Resident has paid ₱" . number_format($rq['payment_amount'], 2) . " for request {$rq['reference_no']} via $method.",
            'status_change', '/pages/staff/manage-requests.php');
    }

    $pdo->commit();
    jsonResponse(['success' => true, 'transaction_ref' => $txnRef]);
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonResponse(['success' => false, 'error' => 'Database error']);
}