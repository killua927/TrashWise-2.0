<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
startSecureSession();
$pageTitle = 'Disposal Locations';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> – TrashWise</title>
<link rel="stylesheet" href="<?= asset('css/header.css') ?>">
<link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
<link rel="stylesheet" href="<?= asset('css/public/disposal-locations.css') ?>">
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
        <a href="<?= url('pages/public/disposal-locations.php') ?>">Locations</a>
        <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
    </nav>
</header>
<main class="tw-public-main">
    <h1>Disposal Locations</h1>
    <p>The following public disposal points are managed by the barangay. Please
       dispose of waste responsibly — illegal dumping is a reportable concern.</p>
    <div class="location-grid">
        <?php foreach (range(1,18) as $i): ?>
        <div class="location-card">
            <h3>Purok <?= $i ?> Collection Point</h3>
            <p>Scheduled pickup: check the Schedule page inside your account.</p>
        </div>
        <?php endforeach; ?>
    </div>
</main>
<footer class="tw-footer"><div class="tw-footer-inner">© <?= date('Y') ?> TrashWise</div></footer>
<script src="<?= asset('js/public/disposal-locations.js') ?>"></script>
</body>
</html>