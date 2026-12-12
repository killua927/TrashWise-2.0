<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);

$purok = currentUser()['purok_id'];
$pdo = db();
$stmt = $pdo->prepare('
    SELECT r.*, c.name AS category_name, u.first_name, u.last_name
    FROM waste_reports r
    JOIN waste_categories c ON c.category_id=r.category_id
    JOIN users u ON u.user_id=r.reporter_id
    WHERE r.purok_id=? AND r.status IN ("submitted","pending_review","needs_clarification")
    ORDER BY r.created_at ASC
');
$stmt->execute([$purok]);
$reports = $stmt->fetchAll();

$pageTitle = 'Verify Reports';
$extraCss = [asset('css/purok-officer/verify-reports.css')];
$extraJs  = [asset('js/purok-officer/verify-reports.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Verify Reports – <?= e(currentUser()['purok_name']) ?></h1></div>
<?php if (empty($reports)): ?>
    <p class="empty">No reports awaiting verification.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>Ref</th><th>Reporter</th><th>Category</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($reports as $r): ?>
        <tr>
            <td><code><?= e($r['reference_no']) ?></code></td>
            <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
            <td><?= e($r['category_name']) ?></td>
            <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
            <td><?= e(timeAgo($r['created_at'])) ?></td>
            <td><a href="<?= url('pages/purok-officer/report-details.php?id=' . $r['report_id']) ?>">Verify →</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>