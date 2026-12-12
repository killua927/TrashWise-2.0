<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_ADMIN);

$pdo = db();
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;
$total = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
$pages = max(1, (int)ceil($total / $limit));

$stmt = $pdo->prepare('
    SELECT l.*, CONCAT(u.first_name," ",u.last_name) AS actor_name
    FROM audit_logs l LEFT JOIN users u ON u.user_id=l.user_id
    ORDER BY l.created_at DESC LIMIT ? OFFSET ?
');
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$pageTitle = 'Audit Logs';
$extraCss = [asset('css/admin/audit-logs.css')];
$extraJs  = [asset('js/admin/audit-logs.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Audit Logs</h1><p>Total: <?= $total ?> entries</p></div>
<table class="table">
<thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Entity</th><th>Description</th><th>IP</th></tr></thead>
<tbody>
<?php foreach ($rows as $l): ?>
<tr>
    <td><?= e(formatDate($l['created_at'])) ?></td>
    <td><?= e($l['actor_name'] ?? 'System') ?></td>
    <td><code><?= e($l['action']) ?></code></td>
    <td><?= e($l['entity_type'] ?? '') ?> #<?= (int)($l['entity_id'] ?? 0) ?></td>
    <td><?= e($l['description']) ?></td>
    <td><?= e($l['ip_address']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<div class="pagination">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a href="?page=<?= $i ?>" class="<?= $i===$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>