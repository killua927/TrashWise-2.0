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
$stats = [
    'reports_total'  => (int)$pdo->query('SELECT COUNT(*) FROM waste_reports')->fetchColumn(),
    'reports_pending'=> (int)$pdo->query("SELECT COUNT(*) FROM waste_reports WHERE status IN ('submitted','pending_review','needs_clarification')")->fetchColumn(),
    'requests_total' => (int)$pdo->query('SELECT COUNT(*) FROM collection_requests')->fetchColumn(),
    'in_progress'    => (int)$pdo->query("SELECT COUNT(*) FROM waste_reports WHERE status='in_progress'")->fetchColumn(),
];

$recent = $pdo->query('
    SELECT r.report_id, r.reference_no, r.status, r.created_at, c.name AS category_name, p.name AS purok_name
    FROM waste_reports r
    JOIN waste_categories c ON c.category_id=r.category_id
    JOIN puroks p ON p.purok_id=r.purok_id
    ORDER BY r.created_at DESC LIMIT 8
')->fetchAll();

$pageTitle = 'Staff Dashboard';
$extraCss = [asset('css/staff/dashboard.css')];
$extraJs  = [asset('js/staff/dashboard.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Staff Dashboard</h1></div>
<section class="stats-grid">
    <div class="stat-card"><span class="stat-label">Reports</span><span class="stat-value"><?= $stats['reports_total'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Pending</span><span class="stat-value"><?= $stats['reports_pending'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Requests</span><span class="stat-value"><?= $stats['requests_total'] ?></span></div>
    <div class="stat-card"><span class="stat-label">In Progress</span><span class="stat-value"><?= $stats['in_progress'] ?></span></div>
</section>
<section>
    <h2>Recent Reports</h2>
    <table class="table">
        <thead><tr><th>Ref</th><th>Category</th><th>Purok</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r): ?>
        <tr>
            <td><code><?= e($r['reference_no']) ?></code></td>
            <td><?= e($r['category_name']) ?></td>
            <td><?= e($r['purok_name']) ?></td>
            <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
            <td><?= e(timeAgo($r['created_at'])) ?></td>
            <td><a href="<?= url('pages/staff/report-details.php?id='.$r['report_id']) ?>">View</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>