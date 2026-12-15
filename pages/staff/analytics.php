<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_STAFF);

$pdo = db();

// =========================================
// 1. EXISTING REPORT ANALYTICS QUERIES
// =========================================
$byCategory = $pdo->query('
    SELECT c.name, COUNT(*) as count 
    FROM waste_reports r 
    JOIN waste_categories c ON c.category_id = r.category_id 
    GROUP BY c.name 
    ORDER BY count DESC
')->fetchAll();

$byPurok = $pdo->query('
    SELECT p.name, COUNT(*) as count 
    FROM waste_reports r 
    JOIN puroks p ON p.purok_id = r.purok_id 
    GROUP BY p.name 
    ORDER BY p.purok_id
')->fetchAll();

$byStatus = $pdo->query('SELECT status, COUNT(*) as count FROM waste_reports GROUP BY status')->fetchAll();

$monthlyTrend = $pdo->query('
    SELECT DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count 
    FROM waste_reports 
    GROUP BY month 
    ORDER BY month DESC LIMIT 6
')->fetchAll();
$monthlyTrend = array_reverse($monthlyTrend);

$requestStatus = $pdo->query('SELECT status, COUNT(*) as count FROM collection_requests GROUP BY status')->fetchAll();

// =========================================
// 2. INITIAL PAYMENT ANALYTICS (All Puroks)
// =========================================
$puroks = getAllPuroks();

$paySummary = $pdo->query("
    SELECT 
        COALESCE(SUM(amount), 0) AS total_payments,
        COUNT(transaction_id) AS total_transactions,
        COALESCE(SUM(CASE WHEN DATE(paid_at) = CURDATE() THEN amount ELSE 0 END), 0) AS today_payments,
        COALESCE(SUM(CASE WHEN MONTH(paid_at) = MONTH(CURDATE()) AND YEAR(paid_at) = YEAR(CURDATE()) THEN amount ELSE 0 END), 0) AS month_payments
    FROM payment_transactions
    WHERE status = 'paid'
")->fetch();

$payByPurok = $pdo->query("
    SELECT p.purok_id, p.name AS purok_name, COALESCE(SUM(pt.amount), 0) AS total_amount
    FROM puroks p
    LEFT JOIN collection_requests rq ON rq.purok_id = p.purok_id
    LEFT JOIN payment_transactions pt ON pt.request_id = rq.request_id AND pt.status = 'paid'
    GROUP BY p.purok_id, p.name
    ORDER BY total_amount DESC
")->fetchAll();

$payRecords = $pdo->query("
    SELECT pt.transaction_ref, pt.amount, pt.payment_method, pt.paid_at,
           rq.reference_no AS request_ref, p.name AS purok_name,
           CONCAT(u.first_name, ' ', u.last_name) AS resident_name
    FROM payment_transactions pt
    JOIN collection_requests rq ON rq.request_id = pt.request_id
    JOIN puroks p ON p.purok_id = rq.purok_id
    JOIN users u ON u.user_id = rq.requester_id
    WHERE pt.status = 'paid'
    ORDER BY pt.paid_at DESC
    LIMIT 20
")->fetchAll();

$pageTitle = 'Analytics';
$extraCss = [asset('css/staff/analytics.css')];
$extraJs  = [
    'https://cdn.jsdelivr.net/npm/chart.js',
    asset('js/staff/analytics.js')
];
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>System Analytics</h1>
    <p>Comprehensive overview of waste reports, collection requests, and simulated payment records.</p>
</div>

<!-- =========================================
     PAYMENT ANALYTICS SECTION (NEW)
     ========================================= -->
<section class="payment-analytics-section">
    <div class="section-header-bar">
        <h2>💳 Payment Analytics (Simulated GCash)</h2>
        <div class="filter-controls">
            <select id="payFilterPurok">
                <option value="0">All Puroks</option>
                <?php foreach ($puroks as $p): ?>
                    <option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" id="payFilterFrom" title="From Date">
            <input type="date" id="payFilterTo" title="To Date">
            <input type="text" id="payFilterSearch" placeholder="Search txn ref, req ref, or resident...">
            <button type="button" class="btn-primary btn-sm" onclick="loadPaymentAnalytics()">Apply</button>
            <button type="button" class="btn-outline btn-sm" onclick="resetPaymentFilters()">Reset</button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="pay-stats-grid">
        <div class="pay-stat-card total">
            <span class="ps-label">Total Payments</span>
            <span class="ps-value" id="stat_total_payments">₱<?= number_format((float)$paySummary['total_payments'], 2) ?></span>
        </div>
        <div class="pay-stat-card txn">
            <span class="ps-label">Total Transactions</span>
            <span class="ps-value" id="stat_total_txns"><?= (int)$paySummary['total_transactions'] ?></span>
        </div>
        <div class="pay-stat-card today">
            <span class="ps-label">Payments Today</span>
            <span class="ps-value" id="stat_today_payments">₱<?= number_format((float)$paySummary['today_payments'], 2) ?></span>
        </div>
        <div class="pay-stat-card month">
            <span class="ps-label">This Month</span>
            <span class="ps-value" id="stat_month_payments">₱<?= number_format((float)$paySummary['month_payments'], 2) ?></span>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="chart-card">
            <h3>Payments by Purok</h3>
            <canvas id="purokBarChart" height="200"></canvas>
        </div>
        <div class="chart-card">
            <h3>Payment Trends (Last 14 Days)</h3>
            <canvas id="trendLineChart" height="200"></canvas>
        </div>
    </div>

    <!-- Payment History Table -->
    <div class="table-card">
        <h3>Payment History</h3>
        <div class="table-responsive">
            <table class="table" id="paymentRecordsTable">
                <thead>
                    <tr>
                        <th>Transaction Ref</th>
                        <th>Request Ref</th>
                        <th>Resident</th>
                        <th>Purok</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Date Paid</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="paymentRecordsBody">
                    <?php if (empty($payRecords)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:2rem; color:var(--gray-500);">No payment records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($payRecords as $rec): ?>
                        <tr>
                            <td><code><?= e($rec['transaction_ref']) ?></code></td>
                            <td><?= e($rec['request_ref']) ?></td>
                            <td><?= e($rec['resident_name']) ?></td>
                            <td><?= e($rec['purok_name']) ?></td>
                            <td><?= e($rec['payment_method']) ?></td>
                            <td><strong>₱<?= number_format((float)$rec['amount'], 2) ?></strong></td>
                            <td><?= e(formatDate($rec['paid_at'])) ?></td>
                            <td><span class="badge badge-success">PAID</span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- =========================================
     EXISTING REPORT ANALYTICS SECTION
     ========================================= -->
<section class="report-analytics-section">
    <h2 class="section-title">📊 Report & Request Analytics</h2>
    <div class="analytics-grid">
        <!-- Reports by Category -->
        <div class="analytics-card">
            <h2>Reports by Category</h2>
            <ul class="bar-list">
            <?php $max = max(array_column($byCategory, 'count') ?: [1]); ?>
            <?php foreach ($byCategory as $row): ?>
                <li>
                    <span class="bar-label"><?= e($row['name']) ?></span>
                    <div class="bar"><div style="width:<?= ($row['count'] / $max) * 100 ?>%"></div></div>
                    <span class="bar-value"><?= (int)$row['count'] ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>

        <!-- Reports by Purok -->
        <div class="analytics-card">
            <h2>Reports by Purok</h2>
            <ul class="bar-list">
            <?php $max = max(array_column($byPurok, 'count') ?: [1]); ?>
            <?php foreach ($byPurok as $row): ?>
                <li>
                    <span class="bar-label"><?= e($row['name']) ?></span>
                    <div class="bar"><div style="width:<?= ($row['count'] / $max) * 100 ?>%"></div></div>
                    <span class="bar-value"><?= (int)$row['count'] ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>

        <!-- Reports by Status -->
        <div class="analytics-card">
            <h2>Reports by Status</h2>
            <ul class="bar-list">
            <?php $max = max(array_column($byStatus, 'count') ?: [1]); ?>
            <?php foreach ($byStatus as $row): ?>
                <li>
                    <span class="bar-label"><?= e(statusLabel($row['status'])) ?></span>
                    <div class="bar"><div style="width:<?= ($row['count'] / $max) * 100 ?>%"></div></div>
                    <span class="bar-value"><?= (int)$row['count'] ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>

        <!-- Monthly Trend -->
        <div class="analytics-card">
            <h2>Monthly Report Trend</h2>
            <ul class="bar-list">
            <?php $max = max(array_column($monthlyTrend, 'count') ?: [1]); ?>
            <?php foreach ($monthlyTrend as $row): ?>
                <li>
                    <span class="bar-label"><?= e(date('M Y', strtotime($row['month'] . '-01'))) ?></span>
                    <div class="bar"><div style="width:<?= ($row['count'] / $max) * 100 ?>%"></div></div>
                    <span class="bar-value"><?= (int)$row['count'] ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>

        <!-- Collection Request Status -->
        <div class="analytics-card">
            <h2>Collection Requests by Status</h2>
            <ul class="bar-list">
            <?php $max = max(array_column($requestStatus, 'count') ?: [1]); ?>
            <?php foreach ($requestStatus as $row): ?>
                <li>
                    <span class="bar-label"><?= e(statusLabel($row['status'])) ?></span>
                    <div class="bar"><div style="width:<?= ($row['count'] / $max) * 100 ?>%"></div></div>
                    <span class="bar-value"><?= (int)$row['count'] ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>