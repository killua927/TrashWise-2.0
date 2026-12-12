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
$byCategory = $pdo->query('
    SELECT c.name, COUNT(*) c FROM waste_reports r
    JOIN waste_categories c ON c.category_id=r.category_id
    GROUP BY c.name ORDER BY c DESC
')->fetchAll();
$byPurok = $pdo->query('
    SELECT p.name, COUNT(*) c FROM waste_reports r
    JOIN puroks p ON p.purok_id=r.purok_id
    GROUP BY p.name ORDER BY p.purok_id
')->fetchAll();
$byStatus = $pdo->query('SELECT status, COUNT(*) c FROM waste_reports GROUP BY status')->fetchAll();

$pageTitle = 'Analytics';
$extraCss = [asset('css/staff/analytics.css')];
$extraJs  = [asset('js/staff/analytics.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Analytics</h1></div>
<div class="analytics-grid">
    <div class="analytics-card">
        <h2>Reports by Category</h2>
        <ul class="bar-list">
        <?php $max = max(array_column($byCategory, 'c') ?: [1]); ?>
        <?php foreach ($byCategory as $b): ?>
            <li><span><?= e($b['name']) ?></span>
                <div class="bar"><div style="width:<?= ($b['c']/$max)*100 ?>%"></div></div>
                <strong><?= (int)$b['c'] ?></strong></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <div class="analytics-card">
        <h2>Reports by Purok</h2>
        <ul class="bar-list">
        <?php $max = max(array_column($byPurok, 'c') ?: [1]); ?>
        <?php foreach ($byPurok as $b): ?>
            <li><span><?= e($b['name']) ?></span>
                <div class="bar"><div style="width:<?= ($b['c']/$max)*100 ?>%"></div></div>
                <strong><?= (int)$b['c'] ?></strong></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <div class="analytics-card">
        <h2>Reports by Status</h2>
        <ul class="bar-list">
        <?php $max = max(array_column($byStatus, 'c') ?: [1]); ?>
        <?php foreach ($byStatus as $b): ?>
            <li><span><?= e(statusLabel($b['status'])) ?></span>
                <div class="bar"><div style="width:<?= ($b['c']/$max)*100 ?>%"></div></div>
                <strong><?= (int)$b['c'] ?></strong></li>
        <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>