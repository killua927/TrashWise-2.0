<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
header('Content-Type: application/json');

if (!isLoggedIn() || currentRole() !== ROLE_RESIDENT) {
    jsonResponse(['success' => false, 'error' => 'Unauthorized access.'], 401);
}

verifyCsrf();

$requestId = (int)($_POST['request_id'] ?? 0);
$uid = currentUserId();
$pdo = db();

$stmt = $pdo->prepare('
    SELECT rq.*, c.name AS service_name, CONCAT(u.first_name, " ", u.last_name) AS requester_name
    FROM collection_requests rq
    JOIN waste_categories c ON c.category_id = rq.category_id
    JOIN users u ON u.user_id = rq.requester_id
    WHERE rq.request_id = ? AND rq.requester_id = ?
');
$stmt->execute([$requestId, $uid]);
$rq = $stmt->fetch();

if (!$rq) jsonResponse(['success' => false, 'error' => 'Request not found.']);
if ($rq['payment_status'] === 'paid') jsonResponse(['success' => false, 'error' => 'Already paid.']);
if ($rq['status'] !== 'confirmed' || $rq['payment_status'] !== 'unpaid' || !$rq['payment_amount']) {
    jsonResponse(['success' => false, 'error' => 'Request is not ready for payment.']);
}

$txnRef = 'GCASH-SIM-' . strtoupper(bin2hex(random_bytes(4)));

$pdo->beginTransaction();
try {
    $pdo->prepare('
        INSERT INTO payment_transactions (request_id, user_id, transaction_ref, amount, payment_method, status, is_simulated)
        VALUES (?, ?, ?, ?, "GCash (Simulation)", "paid", 1)
    ')->execute([$requestId, $uid, $txnRef, $rq['payment_amount']]);

    $pdo->prepare('
        UPDATE collection_requests 
        SET payment_status = "paid", status = "ready_for_collection"
        WHERE request_id = ?
    ')->execute([$requestId]);

    recordStatusChange('request', $requestId, 'confirmed', 'ready_for_collection', $uid, "Paid via GCash Simulation (Ref: $txnRef)");

    $staffUsers = $pdo->query('SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_key="staff" AND u.is_active=1')->fetchAll();
    foreach ($staffUsers as $su) {
        notifyUser((int)$su['user_id'], 'Payment Received (GCash Simulation)', 
            "Resident {$rq['requester_name']} paid ₱" . number_format($rq['payment_amount'], 2) . " for {$rq['reference_no']}. Ref: $txnRef",
            'status_change', '/pages/staff/manage-requests.php');
    }

    $pdo->commit();

    jsonResponse([
        'success' => true,
        'transaction_ref' => $txnRef,
        'amount' => number_format($rq['payment_amount'], 2),
        'request_ref' => $rq['reference_no'],
        'service_name' => $rq['service_name'],
        'paid_at' => date('M d, Y g:i A')
    ]);

} catch (Throwable $e) {
    $pdo->rollBack();
    if ($e->getCode() == 23000) {
        jsonResponse(['success' => false, 'error' => 'Duplicate payment detected.']);
    }
    jsonResponse(['success' => false, 'error' => 'Payment processing failed.']);
}