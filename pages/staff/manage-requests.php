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
$status = $_GET['status'] ?? '';
$sql = 'SELECT rq.request_id, rq.reference_no, rq.status, rq.created_at,
               c.name AS category_name, p.name AS purok_name,
               CONCAT(u.first_name," ",u.last_name) AS requester_name
        FROM collection_requests rq
        JOIN waste_categories c ON c.category_id=rq.category_id
        JOIN puroks p ON p.purok_id=rq.purok_id
        JOIN users u ON u.user_id=rq.requester_id';
$params = [];
if ($status && isset(REQUEST_STATUSES[$status])) {
    $sql .= ' WHERE rq.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY rq.created_at DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Manage Requests';
$extraCss = [asset('css/staff/manage-requests.css')];
$extraJs  = [asset('js/staff/manage-requests.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Manage Collection Requests</h1></div>
<form method="get" class="filter-bar">
    <label>Status:
        <select name="status" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach (REQUEST_STATUSES as $k=>$v): ?>
                <option value="<?= $k ?>" <?= $status===$k?'selected':'' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
</form>
<table class="table">
<thead><tr><th>Ref</th><th>Requester</th><th>Service</th><th>Purok</th><th>Status</th><th>Date</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
    <tr>
        <td><code><?= e($r['reference_no']) ?></code></td>
        <td><?= e($r['requester_name']) ?></td>
        <td><?= e($r['category_name']) ?></td>
        <td><?= e($r['purok_name']) ?></td>
        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
        <td><?= e(timeAgo($r['created_at'])) ?></td>
        <td><a href="<?= url('pages/staff/report-details.php?type=request&id='.$r['request_id']) ?>">Manage</a></td>
    </tr>
<?php endforeach; ?>
</tbody></table>
<?php include __DIR__ . '/../../includes/footer.php'; ?>