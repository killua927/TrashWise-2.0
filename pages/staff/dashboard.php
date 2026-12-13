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

// Fetch Statistics safely
$stats = [
    'verified_reports' => (int)$pdo->query("SELECT COUNT(*) FROM waste_reports WHERE status = 'verified'")->fetchColumn(),
    'in_progress'      => (int)$pdo->query("SELECT COUNT(*) FROM waste_reports WHERE status = 'in_progress'")->fetchColumn(),
    'requests'         => (int)$pdo->query("SELECT COUNT(*) FROM collection_requests WHERE status IN ('submitted', 'under_review')")->fetchColumn(),
    'resolved'         => (int)$pdo->query("SELECT COUNT(*) FROM waste_reports WHERE status IN ('completed', 'resolved')")->fetchColumn(),
];

// Fetch Recent Verified Reports
$recent = $pdo->query('
    SELECT r.report_id, r.reference_no, r.status, r.created_at, c.name AS category_name, p.name AS purok_name
    FROM waste_reports r
    JOIN waste_categories c ON c.category_id = r.category_id
    JOIN puroks p ON p.purok_id = r.purok_id
    WHERE r.status IN ("verified", "assigned", "in_progress")
    ORDER BY r.created_at DESC LIMIT 5
')->fetchAll();

$pageTitle = 'Staff Dashboard';
$extraCss = [asset('css/staff/dashboard.css')];
$extraJs  = [asset('js/staff/dashboard.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Staff Dashboard</h1>
    <p>Welcome back! Here is what needs your attention today.</p>
</div>

<!-- Quick Actions -->
<section class="action-grid">
    <a href="<?= url('pages/staff/manage-reports.php') ?>" class="action-card">
        <span class="action-icon">📂</span>
        <span>Manage Reports</span>
    </a>
    <a href="<?= url('pages/staff/schedules.php') ?>" class="action-card">
        <span class="action-icon">📅</span>
        <span>Manage Schedules</span>
    </a>
    <a href="<?= url('pages/staff/analytics.php') ?>" class="action-card">
        <span class="action-icon">📊</span>
        <span>View Analytics</span>
    </a>
</section>

<!-- Stats Grid -->
<section class="stats-grid">
    <div class="stat-card" style="border-left-color: var(--blue-500);">
        <span class="stat-label">Verified Reports</span>
        <span class="stat-value"><?= $stats['verified_reports'] ?></span>
    </div>
    <div class="stat-card" style="border-left-color: var(--yellow-500);">
        <span class="stat-label">In Progress</span>
        <span class="stat-value"><?= $stats['in_progress'] ?></span>
    </div>
    <div class="stat-card" style="border-left-color: var(--green-600);">
        <span class="stat-label">Collection Requests</span>
        <span class="stat-value"><?= $stats['requests'] ?></span>
    </div>
    <div class="stat-card" style="border-left-color: var(--gray-400);">
        <span class="stat-label">Total Resolved</span>
        <span class="stat-value"><?= $stats['resolved'] ?></span>
    </div>
</section>

<!-- Recent Reports Table -->
<section class="table-card">
    <div class="table-header-actions">
        <h2>Recently Verified Reports</h2>
        <a href="<?= url('pages/staff/manage-reports.php') ?>" class="btn-outline btn-sm">View All</a>
    </div>
    
    <?php if (empty($recent)): ?>
        <p class="empty" style="padding: 2rem; text-align: center; color: var(--gray-500);">No verified reports at the moment.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr><th>Ref</th><th>Category</th><th>Purok</th><th>Status</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><code><?= e($r['reference_no']) ?></code></td>
                        <td><?= e($r['category_name']) ?></td>
                        <td><?= e($r['purok_name']) ?></td>
                        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
                        <td><?= e(timeAgo($r['created_at'])) ?></td>
                        <td><a href="<?= url('pages/staff/report-details.php?id=' . $r['report_id']) ?>" class="btn-outline btn-sm">Manage</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>