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
$statusFilter = $_GET['status'] ?? '';
$pdo = db();
$sql = 'SELECT r.report_id, r.reference_no, r.status, r.created_at, c.name AS category_name, p.name AS purok_name
        FROM waste_reports r
        JOIN waste_categories c ON c.category_id = r.category_id
        JOIN puroks p ON p.purok_id = r.purok_id
        WHERE r.reporter_id = ?';
$params = [$uid];
if ($statusFilter && isset(REPORT_STATUSES[$statusFilter])) {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$pageTitle = 'My Reports';
$extraCss = [asset('css/resident/my-reports.css')];
$extraJs  = [asset('js/resident/my-reports.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My Reports</h1>
    <a href="<?= url('pages/resident/report-waste.php') ?>" class="btn-primary">+ New Report</a>
</div>

<form method="get" class="filter-bar">
    <label>Status:
        <select name="status" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach (REPORT_STATUSES as $k => $v): ?>
                <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
</form>

<?php if (empty($reports)): ?>
    <p class="empty">No reports found.</p>
<?php else: ?>
    <div class="card-grid">
    <?php foreach ($reports as $r): ?>
        <div class="report-card">
            <div class="report-head">
                <code><?= e($r['reference_no']) ?></code>
                <span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span>
            </div>
            <h3><?= e($r['category_name']) ?></h3>
            <p><?= e($r['purok_name']) ?></p>
            <small><?= e(formatDate($r['created_at'])) ?></small>
            <a href="<?= url('pages/resident/report-details.php?id=' . $r['report_id']) ?>" class="btn-outline">View Details</a>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>