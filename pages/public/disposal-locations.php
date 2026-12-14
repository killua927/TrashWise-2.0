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
$extraCss = [asset('css/public/disposal-locations.css')];
$extraJs  = [asset('js/public/disposal-locations.js')];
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
                <?php $urlRole = str_replace('_', '-', currentRole()); ?>
                <a href="<?= url("pages/$urlRole/dashboard.php") ?>" class="btn-primary">Dashboard</a>
                <a href="<?= url("pages/$urlRole/profile.php") ?>" class="btn-outline">Profile</a>
            <?php else: ?>
                <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
                <a href="<?= url('pages/register.php') ?>" class="btn-outline">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="tw-public-main">
        <div class="page-title-area">
            <h1>Disposal Locations</h1>
            <p>Find the nearest public collection points and material recovery facilities in <?= e(BARANGAY_NAME) ?>.</p>
        </div>

        <div class="location-grid">
            <?php if (empty($locations)): ?>
                <div class="empty-state">
                    <span>📍</span>
                    <h3>No disposal locations registered yet.</h3>
                    <p>Please check back later.</p>
                </div>
            <?php else: ?>
                <?php foreach ($locations as $l): ?>
                <div class="location-card">
                    <div class="loc-type-badge <?= strtolower(str_replace(' ', '-', $l['location_type'])) ?>">
                        <?= e($l['location_type']) ?>
                    </div>
                    <h3><?= e($l['name']) ?></h3>
                    
                    <div class="loc-details">
                        <p><span>📍</span> <?= e($l['purok_name']) ?> <?= $l['address_details'] ? '· ' . e($l['address_details']) : '' ?></p>
                        <?php if ($l['operating_hours']): ?>
                            <p><span>⏰</span> <?= e($l['operating_hours']) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($l['map_link'])): ?>
                        <div class="loc-actions">
                            <a href="<?= e($l['map_link']) ?>" target="_blank" class="btn-map">
                                <span>🗺️</span> View on Google Maps
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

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