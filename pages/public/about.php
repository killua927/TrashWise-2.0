<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
startSecureSession();
$pageTitle = 'About';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>About – TrashWise</title>
<link rel="stylesheet" href="<?= asset('css/header.css') ?>">
<link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
<link rel="stylesheet" href="<?= asset('css/public/about.css') ?>">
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
<main class="tw-public-main about-page">
    <h1>About TrashWise</h1>
    <p>TrashWise is a barangay-level waste reporting, collection request, and monitoring
       system built for <?= e(BARANGAY_NAME) ?>, <?= e(MUNICIPALITY) ?>.</p>
    <h2>What We Do</h2>
    <p>TrashWise connects residents to the barangay team responsible for reviewing,
       verifying, and responding to waste concerns. The system helps ensure that every
       submission is traceable — from the moment a resident reports a concern to the
       moment a collection team records that it has been addressed.</p>
    <h2>What TrashWise Is Not</h2>
    <ul>
        <li>It does not physically collect, transport, or dispose of waste.</li>
        <li>It does not provide live vehicle tracking or route optimization.</li>
        <li>It does not automatically verify or resolve reports — human review is required.</li>
    </ul>
    <h2>Contact</h2>
    <p>For urgent concerns, contact the barangay hall directly. Use TrashWise for
       non-emergency reports and collection requests.</p>
</main>
<footer class="tw-footer"><div class="tw-footer-inner">© <?= date('Y') ?> TrashWise – <?= e(BARANGAY_NAME) ?></div></footer>
<script src="<?= asset('js/public/about.js') ?>"></script>
</body>
</html>