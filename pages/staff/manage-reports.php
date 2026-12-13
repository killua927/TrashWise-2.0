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
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

// Base Query: Only show verified or beyond.
$sql = '
    SELECT r.report_id, r.reference_no, r.status, r.created_at, r.map_link, 
           c.name AS category_name, p.name AS purok_name,
           CONCAT(u.first_name, " ", u.last_name) AS reporter_name
    FROM waste_reports r
    JOIN waste_categories c ON c.category_id = r.category_id
    JOIN puroks p ON p.purok_id = r.purok_id
    JOIN users u ON u.user_id = r.reporter_id
    WHERE r.status IN ("verified", "assigned", "in_progress", "completed", "resolved", "invalid")
';
$params = [];

if ($statusFilter && isset(REPORT_STATUSES[$statusFilter])) {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}

if ($search !== '') {
    $sql .= ' AND (r.reference_no LIKE ? OR c.name LIKE ? OR p.name LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

$sql .= ' ORDER BY r.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$pageTitle = 'Manage Reports';
$extraCss = [asset('css/staff/manage-reports.css')];
$extraJs  = [asset('js/staff/manage-reports.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Manage Reports</h1>
    <p>Review and process reports verified by Purok Officers.</p>
</div>

<!-- Filter Bar -->
<div class="filter-bar-premium">
    <form method="get" class="filter-form">
        <div class="search-box">
            <span class="search-icon">🔍</span>
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by Ref No, Category, or Purok...">
        </div>
        <div class="select-box">
            <select name="status" onchange="this.form.submit()">
                <option value="">All Active Statuses</option>
                <?php 
                $activeStatuses = ['verified', 'assigned', 'in_progress', 'completed', 'resolved', 'invalid'];
                foreach ($activeStatuses as $k): ?>
                    <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= e(statusLabel($k)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn-primary">Filter</button>
        <?php if ($search || $statusFilter): ?>
            <a href="<?= url('pages/staff/manage-reports.php') ?>" class="btn-outline">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Reports Table -->
<div class="table-card">
    <?php if (empty($reports)): ?>
        <div class="empty-state">
            <span>📭</span>
            <h3>No reports found</h3>
            <p>No verified reports match your filters.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ref / Category</th>
                        <th>Reporter</th>
                        <th>Purok</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td>
                            <code><?= e($r['reference_no']) ?></code><br>
                            <strong><?= e($r['category_name']) ?></strong>
                        </td>
                        <td><?= e($r['reporter_name']) ?></td>
                        <td><?= e($r['purok_name']) ?></td>
                        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
                        <td><?= e(timeAgo($r['created_at'])) ?></td>
                        <td>
                            <a href="<?= url('pages/staff/report-details.php?id=' . $r['report_id']) ?>" class="btn-primary btn-sm">Manage</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>