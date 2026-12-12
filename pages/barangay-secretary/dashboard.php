<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_BARANGAY_SECRETARY);

$pdo = db();
$stats = [
    'reports_total'   => (int)$pdo->query('SELECT COUNT(*) FROM waste_reports')->fetchColumn(),
    'reports_pending' => (int)$pdo->query("SELECT COUNT(*) FROM waste_reports WHERE status IN ('submitted','pending_review','needs_clarification')")->fetchColumn(),
    'requests_total'  => (int)$pdo->query('SELECT COUNT(*) FROM collection_requests')->fetchColumn(),
    'announcements'   => (int)$pdo->query('SELECT COUNT(*) FROM announcements WHERE is_published=1')->fetchColumn(),
];
$recentAnn = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5')->fetchAll();

$pageTitle = 'Secretary Dashboard';
$extraCss = [asset('css/barangay-secretary/dashboard.css')];
$extraJs  = [asset('js/barangay-secretary/dashboard.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Barangay Secretary Dashboard</h1></div>
<section class="stats-grid">
    <div class="stat-card"><span class="stat-label">Total Reports</span><span class="stat-value"><?= $stats['reports_total'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Pending</span><span class="stat-value"><?= $stats['reports_pending'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Collection Requests</span><span class="stat-value"><?= $stats['requests_total'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Active Announcements</span><span class="stat-value"><?= $stats['announcements'] ?></span></div>
</section>
<section>
    <h2>Recent Announcements</h2>
    <a href="<?= url('pages/barangay-secretary/create-announcement.php') ?>" class="btn-primary">+ New Announcement</a>
    <?php if (empty($recentAnn)): ?><p class="empty">No announcements yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Title</th><th>Published</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recentAnn as $a): ?>
                <tr>
                    <td><?= e($a['title']) ?></td>
                    <td><?= e(formatDate($a['publish_at'])) ?></td>
                    <td><?= $a['is_published'] ? 'Published' : 'Draft' ?></td>
                    <td><a href="<?= url('pages/barangay-secretary/edit-announcement.php?id=' . $a['announcement_id']) ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>