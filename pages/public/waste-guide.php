<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
startSecureSession();
$pdo = db();
$categories = $pdo->query('SELECT * FROM waste_categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
$pageTitle = 'Waste Guide';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> – TrashWise</title>
<link rel="stylesheet" href="<?= asset('css/header.css') ?>">
<link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
<link rel="stylesheet" href="<?= asset('css/public/waste-guide.css') ?>">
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
    <h1>Waste Guide</h1>
    <p>Reference for the waste concerns you can report and the collection services
       that can be requested from <?= e(BARANGAY_NAME) ?>.</p>
    <div class="category-grid">
    <?php foreach ($categories as $c): ?>
        <div class="category-card">
            <h3><?= e($c['name']) ?></h3>
            <p><?= e($c['description'] ?? '') ?></p>
            <span class="tag"><?= $c['applies_to'] === 'both' ? 'Report & Request' : ($c['applies_to'] === 'report' ? 'Report' : 'Request') ?></span>
        </div>
    <?php endforeach; ?>
    </div>
</main>
<footer class="tw-footer"><div class="tw-footer-inner">© <?= date('Y') ?> TrashWise</div></footer>
<script src="<?= asset('js/public/waste-guide.js') ?>"></script>
</body>
</html>