<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
startSecureSession();
$pdo = db();
$announcements = $pdo->query('
    SELECT a.*, CONCAT(u.first_name," ",u.last_name) AS author_name
    FROM announcements a JOIN users u ON u.user_id = a.author_id
    WHERE a.is_published = 1
      AND a.publish_at <= NOW()
      AND (a.expires_at IS NULL OR a.expires_at >= NOW())
    ORDER BY a.publish_at DESC
')->fetchAll();
$pageTitle = 'Announcements';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> – TrashWise</title>
<link rel="stylesheet" href="<?= asset('css/header.css') ?>">
<link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
<link rel="stylesheet" href="<?= asset('css/public/announcements.css') ?>">
</head>
<body>
<header class="tw-header">
    <div class="tw-header-left">
        <a href="<?= url('index.php') ?>" class="tw-brand">
            <img src="<?= asset('images/branding/trashwise-logo.png') ?>" class="tw-logo" alt="">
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
    </nav>
</header>
<main class="tw-public-main">
    <h1>Announcements</h1>
    <?php if (empty($announcements)): ?>
        <p class="empty">No announcements yet. Check back soon.</p>
    <?php else: ?>
        <div class="announcement-list">
        <?php foreach ($announcements as $a): ?>
            <article class="announcement-card">
                <h2><?= e($a['title']) ?></h2>
                <p><?= e(mb_strimwidth(strip_tags($a['content']),0,220,'…')) ?></p>
                <small><?= e(formatDate($a['publish_at'])) ?> · <?= e($a['author_name']) ?></small>
                <a href="<?= url('pages/public/announcement-details.php?id=' . $a['announcement_id']) ?>">Read →</a>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<footer class="tw-footer"><div class="tw-footer-inner">© <?= date('Y') ?> TrashWise</div></footer>
<script src="<?= asset('js/public/announcements.js') ?>"></script>
</body>
</html>