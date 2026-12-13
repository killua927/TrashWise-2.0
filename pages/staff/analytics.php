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

// Fetch Analytics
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
$monthlyTrend = array_reverse($monthlyTrend); // Chronological

$requestStatus = $pdo->query('SELECT status, COUNT(*) as count FROM collection_requests GROUP BY status')->fetchAll();

$pageTitle = 'Analytics';
$extraCss = [asset('css/staff/analytics.css')];
$extraJs  = [asset('js/staff/analytics.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>System Analytics</h1>
    <p>Overview of waste reports and collection requests.</p>
</div>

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

    <!-- Request Status -->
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>