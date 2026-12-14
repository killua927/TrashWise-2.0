<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();

$pdo = db();
$isLoggedIn = isLoggedIn();
$publisherFilter = $_GET['publisher'] ?? 'all';

// If a guest tries to manually request secretary announcements, force them back to Admin only
if (!$isLoggedIn && $publisherFilter === 'secretary') {
    $publisherFilter = 'admin';
}

// Build the SQL Query securely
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

// Apply filters based on login status and user selection
if (!$isLoggedIn) {
    // Guests can ONLY see Admin announcements
    $sql .= " AND r.role_key = 'admin'";
} else {
    // Logged-in users can filter
    if ($publisherFilter === 'admin') {
        $sql .= " AND r.role_key = 'admin'";
    } elseif ($publisherFilter === 'secretary') {
        $sql .= " AND r.role_key = 'barangay_secretary'";
    }
}

$sql .= " ORDER BY a.publish_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$announcements = $stmt->fetchAll();

$pageTitle = 'Announcements';
$extraCss = [asset('css/public/announcements.css')];
$extraJs  = [asset('js/public/announcements.js')];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> – TrashWise</title>
    <link rel="icon" href="<?= asset('images/branding/trashwise-logo.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
    <link rel="stylesheet" href="<?= e($extraCss[0]) ?>">
</head>
<body>
    <!-- HEADER -->
    <header class="tw-header">
        <div class="tw-header-left">
            <a href="<?= url('index.php') ?>" class="tw-brand">
                <img src="<?= asset('images/branding/trashwise-logo.png') ?>" class="tw-logo" alt="TrashWise">
                <span class="tw-brand-text">TrashWise</span>
            </a>
        </div>
        <nav class="tw-public-nav">
            <a href="<?= url('pages/public/home.php') ?>">Home</a>
            <a href="<?= url('pages/public/about.php') ?>">About</a>
            <a href="<?= url('pages/public/announcements.php') ?>">Announcements</a>
            <a href="<?= url('pages/public/waste-guide.php') ?>">Waste Guide</a>
            <a href="<?= url('pages/public/disposal-locations.php') ?>">Locations</a>
            <div class="nav-divider"></div>
            <?php if ($isLoggedIn): ?>
                <?php $urlRole = str_replace('_', '-', currentRole()); ?>
                <a href="<?= url("pages/$urlRole/dashboard.php") ?>" class="btn-primary">Dashboard</a>
                <a href="<?= url("pages/$urlRole/profile.php") ?>" class="btn-outline">Profile</a>
            <?php else: ?>
                <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
                <a href="<?= url('pages/register.php') ?>" class="btn-outline">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <!-- MAIN CONTENT -->
    <main class="tw-public-main">
        
        <div class="page-title-area">
            <h1>Barangay Announcements</h1>
            <p>Stay updated with news and advisories from <?= e(BARANGAY_NAME) ?>.</p>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs-container">
            <div class="filter-tabs">
                <?php if ($isLoggedIn): ?>
                    <a href="?publisher=all" class="tab <?= $publisherFilter === 'all' ? 'active' : '' ?>">All Announcements</a>
                    <a href="?publisher=admin" class="tab <?= $publisherFilter === 'admin' ? 'active' : '' ?>">Admin Only</a>
                    <a href="?publisher=secretary" class="tab <?= $publisherFilter === 'secretary' ? 'active' : '' ?>">Barangay Secretary</a>
                <?php else: ?>
                    <!-- Guests only see the Admin tab -->
                    <span class="tab active">Admin Announcements</span>
                    <span class="tab disabled" title="Log in to view Barangay Secretary announcements">Secretary Announcements (Login Required)</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Announcements Feed -->
        <div class="announcement-feed">
            <?php if (empty($announcements)): ?>
                <div class="empty-state">
                    <span>📢</span>
                    <h3>No announcements found</h3>
                    <p>There are currently no announcements in this category.</p>
                </div>
            <?php else: ?>
                <?php foreach ($announcements as $a): ?>
                <div class="feed-card">
                    <div class="feed-badge-area">
                        <span class="source-badge <?= $a['author_role'] === 'admin' ? 'badge-admin' : 'badge-secretary' ?>">
                            <?= $a['author_role'] === 'admin' ? 'Admin' : 'Barangay Secretary' ?>
                        </span>
                        <span class="feed-date"><?= e(formatDate($a['publish_at'])) ?></span>
                    </div>
                    <h2 class="feed-title"><?= e($a['title']) ?></h2>
                    <div class="feed-content">
                        <?= nl2br(e($a['content'])) ?>
                    </div>
                    <div class="feed-footer">
                        <div class="author-avatar"><?= e(substr($a['author_name'], 0, 1)) ?></div>
                        <div class="author-info">
                            <span>Posted by</span>
                            <strong><?= e($a['author_name']) ?></strong>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

    <!-- FOOTER -->
    <footer class="tw-footer">
        <div class="tw-footer-grid">
            <div class="footer-brand">
                <a href="<?= url('index.php') ?>" class="tw-brand">
                    <img src="<?= asset('images/branding/trashwise-logo.png') ?>" class="tw-logo" alt="TrashWise">
                    <span class="tw-brand-text" style="color:#fff;">TrashWise</span>
                </a>
                <p>A web-based waste reporting, collection request, and monitoring system for <?= e(BARANGAY_NAME) ?>, <?= e(MUNICIPALITY) ?>.</p>
            </div>
            <div class="footer-links">
                <h4>Quick Links</h4>
                <a href="<?= url('pages/public/home.php') ?>">Home</a>
                <a href="<?= url('pages/public/about.php') ?>">About Us</a>
                <a href="<?= url('pages/public/announcements.php') ?>">Announcements</a>
                <a href="<?= url('pages/public/waste-guide.php') ?>">Waste Guide</a>
            </div>
            <div class="footer-links">
                <h4>For Residents</h4>
                <a href="<?= url('pages/login.php') ?>">Login</a>
                <a href="<?= url('pages/register.php') ?>">Register</a>
                <a href="<?= url('pages/public/disposal-locations.php') ?>">Disposal Locations</a>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> TrashWise – <?= e(BARANGAY_NAME) ?>. All rights reserved.</span>
            <span><?= e(MUNICIPALITY) ?></span>
        </div>
    </footer>

    <script src="<?= asset('js/header.js') ?>"></script>
    <script src="<?= e($extraJs[0]) ?>"></script>
</body>
</html>