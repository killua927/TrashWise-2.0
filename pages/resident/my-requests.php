<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_RESIDENT);

$uid = currentUserId();
$pdo = db();
$stmt = $pdo->prepare('
    SELECT rq.*, c.name AS category_name, p.name AS purok_name
    FROM collection_requests rq
    JOIN waste_categories c ON c.category_id = rq.category_id
    JOIN puroks p ON p.purok_id = rq.purok_id
    WHERE rq.requester_id = ? ORDER BY rq.created_at DESC
');
$stmt->execute([$uid]);
$requests = $stmt->fetchAll();

$pageTitle = 'My Requests';
$extraCss = [asset('css/resident/my-requests.css')];
$extraJs  = [asset('js/resident/my-requests.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My Collection Requests</h1>
    <a href="<?= url('pages/resident/request-collection.php') ?>" class="btn-primary">+ New Request</a>
</div>
<?php if (empty($requests)): ?>
    <p class="empty">No collection requests yet.</p>
<?php else: ?>
    <div class="card-grid">
    <?php foreach ($requests as $r): ?>
        <div class="report-card">
            <div class="report-head">
                <code><?= e($r['reference_no']) ?></code>
                <span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span>
            </div>
            <h3><?= e($r['category_name']) ?></h3>
            <p><?= e($r['purok_name']) ?> · <?= e($r['preferred_date'] ? 'Preferred: ' . $r['preferred_date'] : 'No preferred date') ?></p>
            <small><?= e(formatDate($r['created_at'])) ?></small>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>