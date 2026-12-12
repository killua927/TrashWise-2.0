<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);

$uid = currentUserId();
$purok = currentUser()['purok_id'];
$pdo = db();

$stmt = $pdo->prepare('SELECT status, COUNT(*) c FROM waste_reports WHERE purok_id=? GROUP BY status');
$stmt->execute([$purok]);
$byStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$pending = $pdo->prepare('
    SELECT r.report_id, r.reference_no, r.status, r.created_at, c.name AS category_name
    FROM waste_reports r JOIN waste_categories c ON c.category_id=r.category_id
    WHERE r.purok_id=? AND r.status IN ("submitted","pending_review")
    ORDER BY r.created_at ASC LIMIT 5
');
$pending->execute([$purok]);
$pendingList = $pending->fetchAll();

$pageTitle = 'Purok Officer Dashboard';
$extraCss = [asset('css/purok-officer/dashboard.css')];
$extraJs  = [asset('js/purok-officer/dashboard.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Purok Officer Dashboard</h1>
    <p><?= e(currentUser()['purok_name'] ?? '') ?> · <?= e(BARANGAY_NAME) ?></p>
</div>

<section class="stats-grid">
    <div class="stat-card"><span class="stat-label">Total Reports</span><span class="stat-value"><?= array_sum($byStatus) ?></span></div>
    <div class="stat-card"><span class="stat-label">Pending Review</span><span class="stat-value"><?= ($byStatus['submitted'] ?? 0) + ($byStatus['pending_review'] ?? 0) ?></span></div>
    <div class="stat-card"><span class="stat-label">In Progress</span><span class="stat-value"><?= ($byStatus['in_progress'] ?? 0) + ($byStatus['assigned'] ?? 0) ?></span></div>
    <div class="stat-card"><span class="stat-label">Resolved</span><span class="stat-value"><?= ($byStatus['completed'] ?? 0) + ($byStatus['resolved'] ?? 0) ?></span></div>
</section>

<section>
    <h2>Reports Awaiting Review</h2>
    <?php if (empty($pendingList)): ?>
        <p class="empty">No pending reports in your purok. 🎉</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Ref</th><th>Category</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pendingList as $r): ?>
                <tr>
                    <td><code><?= e($r['reference_no']) ?></code></td>
                    <td><?= e($r['category_name']) ?></td>
                    <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
                    <td><?= e(timeAgo($r['created_at'])) ?></td>
                    <td><a href="<?= url('pages/purok-officer/report-details.php?id=' . $r['report_id']) ?>">Review</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>