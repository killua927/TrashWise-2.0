<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();

$pdo = db();
// Fetch active disposal locations
$locations = $pdo->query('
    SELECT l.*, p.name AS purok_name 
    FROM disposal_locations l 
    JOIN puroks p ON p.purok_id = l.purok_id 
    WHERE l.is_active = 1
    ORDER BY l.purok_id ASC, l.name ASC
')->fetchAll();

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
        <?php if (isLoggedIn()): ?>
            <?php $role = currentRole(); ?>
            <a href="<?= url("pages/$role/dashboard.php") ?>" class="btn-primary">Dashboard</a>
            <a href="<?= url("pages/$role/profile.php") ?>" class="btn-outline">Profile</a>
        <?php else: ?>
            <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
            <a href="<?= url('pages/register.php') ?>" class="btn-outline">Register</a>
        <?php endif; ?>
    </nav>
</header>

<main class="tw-public-main">
    <h1>Disposal Locations</h1>
    <p>Find the nearest public collection points and material recovery facilities in <?= e(BARANGAY_NAME) ?>.</p>
    
    <?php if (empty($locations)): ?>
        <div class="empty-state">
            <h3>No disposal locations registered yet.</h3>
            <p>Please check back later.</p>
        </div>
    <?php else: ?>
        <div class="location-grid">
            <?php foreach ($locations as $l): ?>
            <div class="location-card">
                <div class="loc-type"><?= e($l['location_type']) ?></div>
                <h3><?= e($l['name']) ?></h3>
                <p class="loc-address">📍 <?= e($l['purok_name']) ?> <?= $l['address_details'] ? '· ' . e($l['address_details']) : '' ?></p>
                <?php if ($l['operating_hours']): ?>
                    <p class="loc-hours">⏰ <?= e($l['operating_hours']) ?></p>
                <?php endif; ?>
                
                <?php if (!empty($l['map_link'])): ?>
                    <a href="<?= e($l['map_link']) ?>" target="_blank" class="btn-map">
                        View on Google Maps →
                    </a>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<footer class="tw-footer"><div class="tw-footer-inner">© <?= date('Y') ?> TrashWise</div></footer>
<script src="<?= asset('js/public/disposal-locations.js') ?>"></script>
</body>
</html>