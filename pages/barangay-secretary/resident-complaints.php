<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_BARANGAY_SECRETARY);

$pdo = db();
$rows = $pdo->query('
    SELECT r.report_id, r.reference_no, r.status, r.created_at,
           c.name AS category_name, p.name AS purok_name,
           CONCAT(u.first_name," ",u.last_name) AS reporter_name
    FROM waste_reports r
    JOIN waste_categories c ON c.category_id=r.category_id
    JOIN puroks p ON p.purok_id=r.purok_id
    JOIN users u ON u.user_id=r.reporter_id
    ORDER BY r.created_at DESC LIMIT 100
')->fetchAll();

$pageTitle = 'Resident Complaints';
$extraCss = [asset('css/barangay-secretary/resident-complaints.css')];
$extraJs  = [asset('js/barangay-secretary/resident-complaints.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Resident Complaints</h1>
    <p>View-only coordination view. Purok officers verify complaints within their assigned purok.</p></div>
<?php if (empty($rows)): ?><p class="empty">No complaints yet.</p>
<?php else: ?>
<table class="table">
<thead><tr><th>Ref</th><th>Reporter</th><th>Category</th><th>Purok</th><th>Status</th><th>Date</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
    <tr>
        <td><code><?= e($r['reference_no']) ?></code></td>
        <td><?= e($r['reporter_name']) ?></td>
        <td><?= e($r['category_name']) ?></td>
        <td><?= e($r['purok_name']) ?></td>
        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
        <td><?= e(timeAgo($r['created_at'])) ?></td>
    </tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>