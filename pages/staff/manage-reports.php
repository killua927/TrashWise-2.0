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
$sql = 'SELECT r.report_id, r.reference_no, r.status, r.created_at, c.name AS category_name, p.name AS purok_name,
               CONCAT(u.first_name," ",u.last_name) AS reporter_name
        FROM waste_reports r
        JOIN waste_categories c ON c.category_id=r.category_id
        JOIN puroks p ON p.purok_id=r.purok_id
        JOIN users u ON u.user_id=r.reporter_id';
$params = [];
if ($status && isset(REPORT_STATUSES[$status])) {
    $sql .= ' WHERE r.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY r.created_at DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Manage Reports';
$extraCss = [asset('css/staff/manage-reports.css')];
$extraJs  = [asset('js/staff/manage-reports.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Manage Reports</h1></div>
<form method="get" class="filter-bar">
    <label>Status:
        <select name="status" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach (REPORT_STATUSES as $k=>$v): ?>
                <option value="<?= $k ?>" <?= $status===$k?'selected':'' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
</form>
<table class="table">
<thead><tr><th>Ref</th><th>Reporter</th><th>Category</th><th>Purok</th><th>Status</th><th>Date</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
    <tr>
        <td><code><?= e($r['reference_no']) ?></code></td>
        <td><?= e($r['reporter_name']) ?></td>
        <td><?= e($r['category_name']) ?></td>
        <td><?= e($r['purok_name']) ?></td>
        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
        <td><?= e(timeAgo($r['created_at'])) ?></td>
        <td><a href="<?= url('pages/staff/report-details.php?id='.$r['report_id']) ?>">Manage</a></td>
    </tr>
<?php endforeach; ?>
</tbody></table>
<?php include __DIR__ . '/../../includes/footer.php'; ?>