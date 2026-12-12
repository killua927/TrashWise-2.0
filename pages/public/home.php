<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
startSecureSession();

$pageTitle = 'Home';
$pdo = require_once __DIR__ . '/../../config/database.php';
$pdo = db();
$announcements = $pdo->query('
    SELECT a.*, CONCAT(u.first_name," ",u.last_name) AS author_name
    FROM announcements a JOIN users u ON u.user_id = a.author_id
    WHERE a.is_published = 1
      AND a.publish_at <= NOW()
      AND (a.expires_at IS NULL OR a.expires_at >= NOW())
    ORDER BY a.publish_at DESC LIMIT 3
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TrashWise – <?= e(BARANGAY_NAME) ?></title>
<link rel="stylesheet" href="<?= asset('css/header.css') ?>">
<link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
<link rel="stylesheet" href="<?= asset('css/public/home.css') ?>">
</head>
<body>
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
        <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
        <a href="<?= url('pages/register.php') ?>" class="btn-outline">Register</a>
    </nav>
</header>

<main class="tw-public-main">
    <section class="hero">
        <div class="hero-inner">
            <h1>Cleaner Barangay Starts With You</h1>
            <p>Report waste concerns, request collection, and monitor progress —
               all in one place. TrashWise connects residents of <?= e(BARANGAY_NAME) ?>
               with the barangay team responsible for keeping our community clean.</p>
            <div class="hero-actions">
                <a href="<?= url('pages/register.php') ?>" class="btn-primary btn-lg">Get Started</a>
                <a href="<?= url('pages/public/waste-guide.php') ?>" class="btn-outline btn-lg">Learn More</a>
            </div>
        </div>
    </section>

    <section class="features">
        <h2>How TrashWise Works</h2>
        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon">📝</div>
                <h3>Report</h3>
                <p>Report illegal dumping, overflowing bins, and other waste concerns with optional photo evidence.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🚛</div>
                <h3>Request</h3>
                <p>Request barangay-approved collection services for bulky or special waste.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔔</div>
                <h3>Track</h3>
                <p>Follow progress in real time and stay updated with barangay announcements.</p>
            </div>
        </div>
    </section>

    <?php if (!empty($announcements)): ?>
    <section class="announcements-preview">
        <h2>Latest Announcements</h2>
        <div class="announcement-grid">
            <?php foreach ($announcements as $a): ?>
            <article class="announcement-card">
                <h3><?= e($a['title']) ?></h3>
                <p><?= e(mb_strimwidth(strip_tags($a['content']), 0, 160, '…')) ?></p>
                <small><?= e(formatDate($a['publish_at'])) ?> · <?= e($a['author_name']) ?></small>
                <a href="<?= url('pages/public/announcement-details.php?id=' . $a['announcement_id']) ?>">Read More →</a>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<footer class="tw-footer">
    <div class="tw-footer-inner">
        <span>© <?= date('Y') ?> TrashWise – <?= e(BARANGAY_NAME) ?> · <?= e(MUNICIPALITY) ?></span>
    </div>
</footer>
<script src="<?= asset('js/public/home.js') ?>"></script>
</body>
</html>