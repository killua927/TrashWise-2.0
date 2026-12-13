<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_RESIDENT);

$pdo = db();
$publisherFilter = $_GET['publisher'] ?? 'all'; // 'all', 'admin', 'secretary'

$sql = "
    SELECT a.*, r.role_key AS author_role, CONCAT(u.first_name, ' ', u.last_name) AS author_name
    FROM announcements a 
    JOIN users u ON u.user_id = a.author_id 
    JOIN roles r ON r.role_id = u.role_id
    WHERE a.is_published = 1 
      AND a.publish_at <= NOW() 
      AND (a.expires_at IS NULL OR a.expires_at >= NOW())
";
$params = [];

if ($publisherFilter === 'admin') {
    $sql .= " AND r.role_key = 'admin'";
} elseif ($publisherFilter === 'secretary') {
    $sql .= " AND r.role_key = 'barangay_secretary'";
}

$sql .= " ORDER BY a.publish_at DESC";
$announcements = $pdo->query($sql)->fetchAll();

$pageTitle = 'Announcements';
$extraCss = [asset('css/resident/announcements.css')];
$extraJs  = [asset('js/resident/announcements.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Barangay Announcements</h1>
    <p>Stay updated with news and advisories from the barangay.</p>
</div>

<div class="filter-tabs">
    <a href="?publisher=all" class="tab <?= $publisherFilter === 'all' ? 'active' : '' ?>">All</a>
    <a href="?publisher=admin" class="tab <?= $publisherFilter === 'admin' ? 'active' : '' ?>">Admin</a>
    <a href="?publisher=secretary" class="tab <?= $publisherFilter === 'secretary' ? 'active' : '' ?>">Barangay Secretary</a>
</div>

<div class="announcement-feed">
    <?php if (empty($announcements)): ?>
        <p class="empty">No announcements found for this category.</p>
    <?php else: ?>
        <?php foreach ($announcements as $a): ?>
        <div class="feed-card">
            <div class="feed-header">
                <span class="badge badge-info">
                    <?= $a['author_role'] === 'admin' ? 'Admin' : 'Secretary' ?>
                </span>
                <span class="feed-date"><?= e(formatDate($a['publish_at'])) ?></span>
            </div>
            <h2 class="feed-title"><?= e($a['title']) ?></h2>
            <div class="feed-content"><?= nl2br(e($a['content'])) ?></div>
            <div class="feed-footer">Posted by <strong><?= e($a['author_name']) ?></strong></div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>