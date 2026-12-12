<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
startSecureSession();
$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('
    SELECT a.*, CONCAT(u.first_name," ",u.last_name) AS author_name
    FROM announcements a JOIN users u ON u.user_id = a.author_id
    WHERE a.announcement_id = ? AND a.is_published = 1
');
$stmt->execute([$id]);
$a = $stmt->fetch();
if (!$a) { http_response_code(404); exit('Announcement not found.'); }
$pageTitle = $a['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($a['title']) ?> – TrashWise</title>
<link rel="stylesheet" href="<?= asset('css/header.css') ?>">
<link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
<link rel="stylesheet" href="<?= asset('css/public/announcement-details.css') ?>">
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
        <a href="<?= url('pages/public/announcements.php') ?>">Announcements</a>
        <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
    </nav>
</header>
<main class="tw-public-main">
    <a href="<?= url('pages/public/announcements.php') ?>" class="back-link">← Back to Announcements</a>
    <article class="announcement-detail">
        <h1><?= e($a['title']) ?></h1>
        <small><?= e(formatDate($a['publish_at'])) ?> · <?= e($a['author_name']) ?></small>
        <div class="content"><?= nl2br(e($a['content'])) ?></div>
    </article>
</main>
<footer class="tw-footer"><div class="tw-footer-inner">© <?= date('Y') ?> TrashWise</div></footer>
<script src="<?= asset('js/public/announcement-details.js') ?>"></script>
</body>
</html>