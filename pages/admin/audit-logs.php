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
$limit = 20;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');

$where = "WHERE 1=1";
$params = [];

if ($search !== '') {
    $where .= " AND (l.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($actionFilter !== '') {
    $where .= " AND l.action = ?";
    $params[] = $actionFilter;
}

$countSql = "SELECT COUNT(*) FROM audit_logs l LEFT JOIN users u ON u.user_id=l.user_id $where";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $limit));

$sql = "SELECT l.*, CONCAT(u.first_name,' ',u.last_name) AS actor_name 
        FROM audit_logs l LEFT JOIN users u ON u.user_id=l.user_id 
        $where ORDER BY l.created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get unique actions for filter
$actions = $pdo->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')->fetchAll();

$pageTitle = 'Audit Logs';
$extraCss = [asset('css/admin/audit-logs.css')];
$extraJs  = [asset('js/admin/audit-logs.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>System Audit Logs</h1>
    <p>Track all critical actions performed by users across the system.</p>
</div>

<div class="table-card">
    <div class="filter-header">
        <div class="filter-title">
            <h2>Activity History</h2>
            <span class="total-count"><?= number_format($total) ?> logs found</span>
        </div>
        <form method="get" class="filter-controls">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search user or description...">
            </div>
            <div class="select-box">
                <select name="action" onchange="this.form.submit()">
                    <option value="">All Actions</option>
                    <?php foreach ($actions as $a): ?>
                        <option value="<?= e($a['action']) ?>" <?= $actionFilter === $a['action'] ? 'selected' : '' ?>>
                            <?= e($a['action']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Description</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="5" style="text-align:center; padding: 3rem; color: var(--gray-500);">No logs found matching your filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $l): ?>
                    <tr>
                        <td style="white-space: nowrap;"><?= e(formatDate($l['created_at'])) ?></td>
                        <td>
                            <div class="user-cell">
                                <strong><?= e($l['actor_name'] ?? 'System') ?></strong>
                            </div>
                        </td>
                        <td><span class="badge badge-info"><?= e($l['action']) ?></span></td>
                        <td class="desc-cell"><?= e($l['description']) ?></td>
                        <td><code><?= e($l['ip_address']) ?></code></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&action=<?= urlencode($actionFilter) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>