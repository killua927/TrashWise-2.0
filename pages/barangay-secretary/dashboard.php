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
<div class="page-head">
    <h1>Barangay Secretary Dashboard</h1>
    <p>Overview of community reports and announcements.</p>
</div>

<section class="action-grid">
    <a href="<?= url('pages/barangay-secretary/announcements.php') ?>" class="action-card">
        <span class="action-icon">📢</span>
        <span>Create Announcement</span>
    </a>
    <a href="<?= url('pages/barangay-secretary/manage-users.php') ?>" class="action-card">
        <span class="action-icon">👥</span>
        <span>Manage Users</span>
    </a>
    <a href="<?= url('pages/barangay-secretary/resident-complaints.php') ?>" class="action-card">
        <span class="action-icon">📋</span>
        <span>View Complaints</span>
    </a>
</section>

<section class="stats-grid">
    <div class="stat-card"><span class="stat-label">Total Reports</span><span class="stat-value"><?= $stats['reports_total'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Pending Reports</span><span class="stat-value"><?= $stats['reports_pending'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Collection Requests</span><span class="stat-value"><?= $stats['requests_total'] ?></span></div>
    <div class="stat-card"><span class="stat-label">Active Announcements</span><span class="stat-value"><?= $stats['announcements'] ?></span></div>
</section>

<section class="table-card">
    <div class="table-header-actions">
        <h2>Recent Announcements</h2>
        <a href="<?= url('pages/barangay-secretary/announcements.php') ?>" class="btn-outline btn-sm">View All</a>
    </div>
    <?php if (empty($recentAnn)): ?>
        <p style="color:var(--gray-500); padding: 1rem;">No announcements yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Title</th><th>Published</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recentAnn as $a): ?>
                    <tr>
                        <td><strong><?= e($a['title']) ?></strong></td>
                        <td><?= e(formatDate($a['publish_at'])) ?></td>
                        <td><span class="badge <?= $a['is_published'] ? 'badge-success' : 'badge-warning' ?>"><?= $a['is_published'] ? 'Published' : 'Draft' ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>