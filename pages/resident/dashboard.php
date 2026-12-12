<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

startSecureSession();
requireRole(ROLE_RESIDENT);

$uid = currentUserId();
$pdo = db();

$reportStats = $pdo->prepare('SELECT status, COUNT(*) c FROM waste_reports WHERE reporter_id=? GROUP BY status');
$reportStats->execute([$uid]);
$reportsByStatus = $reportStats->fetchAll(PDO::FETCH_KEY_PAIR);

$requestStats = $pdo->prepare('SELECT status, COUNT(*) c FROM collection_requests WHERE requester_id=? GROUP BY status');
$requestStats->execute([$uid]);
$requestsByStatus = $requestStats->fetchAll(PDO::FETCH_KEY_PAIR);

$recent = $pdo->prepare('
    SELECT r.report_id, r.reference_no, r.status, r.created_at, c.name AS category_name
    FROM waste_reports r JOIN waste_categories c ON c.category_id=r.category_id
    WHERE r.reporter_id=? ORDER BY r.created_at DESC LIMIT 5
');
$recent->execute([$uid]);
$recentReports = $recent->fetchAll();

$ann = $pdo->query('
    SELECT title, content, publish_at FROM announcements
    WHERE is_published=1 AND publish_at<=NOW() AND (expires_at IS NULL OR expires_at>=NOW())
    ORDER BY publish_at DESC LIMIT 3
')->fetchAll();

$pageTitle = 'Resident Dashboard';
$extraCss = [asset('css/resident/dashboard.css')];
$extraJs  = [asset('js/resident/dashboard.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Welcome, <?= e(currentUser()['first_name']) ?>!</h1>
    <p>Here's what's happening with your reports and requests.</p>
</div>

<section class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Total Reports</span>
        <span class="stat-value"><?= array_sum($reportsByStatus) ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">In Progress</span>
        <span class="stat-value"><?= ($reportsByStatus['in_progress'] ?? 0) + ($reportsByStatus['assigned'] ?? 0) ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Resolved</span>
        <span class="stat-value"><?= ($reportsByStatus['completed'] ?? 0) + ($reportsByStatus['resolved'] ?? 0) ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Collection Requests</span>
        <span class="stat-value"><?= array_sum($requestsByStatus) ?></span>
    </div>
</section>

<section class="quick-actions">
    <h2>Quick Actions</h2>
    <div class="action-grid">
        <a href="<?= url('pages/resident/report-waste.php') ?>" class="action-card">
            <span class="action-icon">📝</span>
            <span>Report Waste</span>
        </a>
        <a href="<?= url('pages/resident/request-collection.php') ?>" class="action-card">
            <span class="action-icon">🚛</span>
            <span>Request Collection</span>
        </a>
        <a href="<?= url('pages/resident/my-reports.php') ?>" class="action-card">
            <span class="action-icon">📂</span>
            <span>My Reports</span>
        </a>
        <a href="<?= url('pages/resident/profile.php') ?>" class="action-card">
            <span class="action-icon">👤</span>
            <span>My Profile</span>
        </a>
    </div>
</section>

<section class="recent-reports">
    <h2>Recent Reports</h2>
    <?php if (empty($recentReports)): ?>
        <p class="empty">No reports yet. <a href="<?= url('pages/resident/report-waste.php') ?>">Submit your first report.</a></p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Ref No.</th><th>Category</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recentReports as $r): ?>
                <tr>
                    <td><code><?= e($r['reference_no']) ?></code></td>
                    <td><?= e($r['category_name']) ?></td>
                    <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
                    <td><?= e(timeAgo($r['created_at'])) ?></td>
                    <td><a href="<?= url('pages/resident/report-details.php?id=' . $r['report_id']) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php if (!empty($ann)): ?>
<section class="announcements">
    <h2>Announcements</h2>
    <?php foreach ($ann as $a): ?>
        <div class="ann-item">
            <h3><?= e($a['title']) ?></h3>
            <p><?= e(mb_strimwidth(strip_tags($a['content']),0,140,'…')) ?></p>
            <small><?= e(timeAgo($a['publish_at'])) ?></small>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>