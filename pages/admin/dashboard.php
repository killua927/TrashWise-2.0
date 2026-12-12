<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_ADMIN);

$pdo = db();
$stats = [
    'users'    => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'reports'  => (int)$pdo->query('SELECT COUNT(*) FROM waste_reports')->fetchColumn(),
    'requests' => (int)$pdo->query('SELECT COUNT(*) FROM collection_requests')->fetchColumn(),
    'logs'     => (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn(),
];
$recentLogs = $pdo->query('
    SELECT l.*, CONCAT(u.first_name," ",u.last_name) AS actor_name
    FROM audit_logs l LEFT JOIN users u ON u.user_id=l.user_id
    ORDER BY l.created_at DESC LIMIT 10
')->fetchAll();

$pageTitle = 'Admin Dashboard';
$extraCss = [asset('css/admin/dashboard.css')];
$extraJs  = [asset('js/admin/dashboard.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Administrator Dashboard</h1></div>
<section class="stats-grid">
    <div class="stat-card"><span class="stat-label">Users</span><span class="stat-value"><?= $stats['users'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Reports</span><span class="stat-value"><?= $stats['reports'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Requests</span><span class="stat-value"><?= $stats['requests'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Audit Logs</span><span class="stat-value"><?= $stats['logs'] ?></span></div>
</section>
<section>
    <h2>Recent Activity</h2>
    <table class="table">
    <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Description</th></tr></thead>
    <tbody>
    <?php foreach ($recentLogs as $l): ?>
        <tr>
            <td><?= e(timeAgo($l['created_at'])) ?></td>
            <td><?= e($l['actor_name'] ?? 'System') ?></td>
            <td><code><?= e($l['action']) ?></code></td>
            <td><?= e($l['description']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    </table>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>