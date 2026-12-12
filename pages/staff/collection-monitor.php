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
$rows = $pdo->query('
    SELECT r.report_id, r.reference_no, r.status, r.created_at, r.assigned_at,
           c.name AS category_name, p.name AS purok_name,
           CONCAT(a.first_name," ",a.last_name) AS assignee_name
    FROM waste_reports r
    JOIN waste_categories c ON c.category_id=r.category_id
    JOIN puroks p ON p.purok_id=r.purok_id
    LEFT JOIN users a ON a.user_id=r.assigned_to
    WHERE r.status IN ("assigned","in_progress","completed")
    ORDER BY r.assigned_at DESC LIMIT 100
')->fetchAll();

$pageTitle = 'Collection Monitor';
$extraCss = [asset('css/staff/collection-monitor.css')];
$extraJs  = [asset('js/staff/collection-monitor.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Collection Monitor</h1></div>
<?php if (empty($rows)): ?><p class="empty">No active collection tasks.</p>
<?php else: ?>
<table class="table">
<thead><tr><th>Ref</th><th>Category</th><th>Purok</th><th>Assignee</th><th>Status</th><th>Assigned</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
    <tr>
        <td><code><?= e($r['reference_no']) ?></code></td>
        <td><?= e($r['category_name']) ?></td>
        <td><?= e($r['purok_name']) ?></td>
        <td><?= e($r['assignee_name'] ?? '—') ?></td>
        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
        <td><?= e($r['assigned_at'] ? timeAgo($r['assigned_at']) : '—') ?></td>
    </tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>