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

$sql = '
    SELECT rq.request_id, rq.reference_no, rq.status, rq.created_at, rq.preferred_date, rq.map_link,
           c.name AS category_name, p.name AS purok_name,
           CONCAT(u.first_name, " ", u.last_name) AS requester_name
    FROM collection_requests rq
    JOIN waste_categories c ON c.category_id = rq.category_id
    JOIN puroks p ON p.purok_id = rq.purok_id
    JOIN users u ON u.user_id = rq.requester_id
    WHERE 1=1
';
$params = [];

if ($statusFilter && isset(REQUEST_STATUSES[$statusFilter])) {
    $sql .= ' AND rq.status = ?';
    $params[] = $statusFilter;
}

if ($search !== '') {
    $sql .= ' AND (rq.reference_no LIKE ? OR c.name LIKE ? OR p.name LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

$sql .= ' ORDER BY rq.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$pageTitle = 'Manage Requests';
$extraCss = [asset('css/staff/manage-requests.css')];
$extraJs  = [asset('js/staff/manage-requests.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Manage Collection Requests</h1>
    <p>Review and process collection requests submitted by Residents.</p>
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
                <option value="">All Statuses</option>
                <?php foreach (REQUEST_STATUSES as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn-primary">Filter</button>
        <?php if ($search || $statusFilter): ?>
            <a href="<?= url('pages/staff/manage-requests.php') ?>" class="btn-outline">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Requests Table -->
<div class="table-card">
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <span>📭</span>
            <h3>No requests found</h3>
            <p>No collection requests match your filters.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ref / Service</th>
                        <th>Requester</th>
                        <th>Purok</th>
                        <th>Preferred Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td>
                            <code><?= e($r['reference_no']) ?></code><br>
                            <strong><?= e($r['category_name']) ?></strong>
                        </td>
                        <td><?= e($r['requester_name']) ?></td>
                        <td><?= e($r['purok_name']) ?></td>
                        <td><?= $r['preferred_date'] ? e(formatDate($r['preferred_date'], 'M d, Y')) : '—' ?></td>
                        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
                        <td>
                            <a href="<?= url('pages/staff/report-details.php?type=request&id=' . $r['request_id']) ?>" class="btn-primary btn-sm">Manage</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>