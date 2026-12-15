<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
header('Content-Type: application/json');

if (!isLoggedIn() || currentRole() !== ROLE_STAFF) {
    jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
}

$pdo = db();
$purokId  = (int)($_GET['purok_id'] ?? 0);
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to'] ?? '';
$search   = trim($_GET['search'] ?? '');

// Build base filter for payment_transactions joined with collection_requests
$where = "WHERE pt.status = 'paid'";
$params = [];

if ($purokId > 0) {
    $where .= " AND rq.purok_id = ?";
    $params[] = $purokId;
}
if ($dateFrom !== '') {
    $where .= " AND DATE(pt.paid_at) >= ?";
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $where .= " AND DATE(pt.paid_at) <= ?";
    $params[] = $dateTo;
}
if ($search !== '') {
    $where .= " AND (pt.transaction_ref LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ? OR rq.reference_no LIKE ?)";
    $term = "%$search%";
    $params = array_merge($params, [$term, $term, $term]);
}

// 1. Summary Cards (Total, Total Txns, Today, This Month)
$summarySql = "
    SELECT 
        COALESCE(SUM(pt.amount), 0) AS total_payments,
        COUNT(pt.transaction_id) AS total_transactions,
        COALESCE(SUM(CASE WHEN DATE(pt.paid_at) = CURDATE() THEN pt.amount ELSE 0 END), 0) AS today_payments,
        COALESCE(SUM(CASE WHEN MONTH(pt.paid_at) = MONTH(CURDATE()) AND YEAR(pt.paid_at) = YEAR(CURDATE()) THEN pt.amount ELSE 0 END), 0) AS month_payments
    FROM payment_transactions pt
    JOIN collection_requests rq ON rq.request_id = pt.request_id
    JOIN users u ON u.user_id = rq.requester_id
    $where
";
$stmt = $pdo->prepare($summarySql);
$stmt->execute($params);
$summary = $stmt->fetch();

// 2. Payments by Purok (Bar Chart & Distribution)
$purokSql = "
    SELECT p.purok_id, p.name AS purok_name, COALESCE(SUM(pt.amount), 0) AS total_amount, COUNT(pt.transaction_id) AS txn_count
    FROM puroks p
    LEFT JOIN collection_requests rq ON rq.purok_id = p.purok_id
    LEFT JOIN payment_transactions pt ON pt.request_id = rq.request_id AND pt.status = 'paid'
    LEFT JOIN users u ON u.user_id = rq.requester_id
    " . ($purokId > 0 ? "WHERE p.purok_id = ?" : "") . "
    GROUP BY p.purok_id, p.name
    ORDER BY total_amount DESC
";
$purokParams = $purokId > 0 ? [$purokId] : [];
$stmt = $pdo->prepare($purokSql);
$stmt->execute($purokParams);
$byPurok = $stmt->fetchAll();

// 3. Payment Trends (Line Chart - Daily for last 14 days)
$trendSql = "
    SELECT DATE(pt.paid_at) AS pay_date, COALESCE(SUM(pt.amount), 0) AS total_amount
    FROM payment_transactions pt
    JOIN collection_requests rq ON rq.request_id = pt.request_id
    JOIN users u ON u.user_id = rq.requester_id
    $where
    GROUP BY DATE(pt.paid_at)
    ORDER BY pay_date ASC
    LIMIT 14
";
$stmt = $pdo->prepare($trendSql);
$stmt->execute($params);
$trends = $stmt->fetchAll();

// 4. Payment Records Table
$recordsSql = "
    SELECT pt.transaction_ref, pt.amount, pt.payment_method, pt.paid_at,
           rq.reference_no AS request_ref, p.name AS purok_name,
           CONCAT(u.first_name, ' ', u.last_name) AS resident_name
    FROM payment_transactions pt
    JOIN collection_requests rq ON rq.request_id = pt.request_id
    JOIN puroks p ON p.purok_id = rq.purok_id
    JOIN users u ON u.user_id = rq.requester_id
    $where
    ORDER BY pt.paid_at DESC
    LIMIT 50
";
$stmt = $pdo->prepare($recordsSql);
$stmt->execute($params);
$records = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'summary' => [
        'total_payments' => number_format((float)$summary['total_payments'], 2),
        'total_transactions' => (int)$summary['total_transactions'],
        'today_payments' => number_format((float)$summary['today_payments'], 2),
        'month_payments' => number_format((float)$summary['month_payments'], 2),
    ],
    'by_purok' => $byPurok,
    'trends' => $trends,
    'records' => $records
]);