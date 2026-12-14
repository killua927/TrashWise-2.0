<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();

$pdo = db();
// Fetch active categories
$categories = $pdo->query('
    SELECT * FROM waste_categories 
    WHERE is_active = 1 
    ORDER BY sort_order ASC, name ASC
')->fetchAll();

$pageTitle = 'Waste Guide';
$extraCss = [asset('css/public/waste-guide.css')];
$extraJs  = [asset('js/public/waste-guide.js')];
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
            <h1>Waste Management Guide</h1>
            <p>Reference for the waste concerns you can report and the collection services available in <?= e(BARANGAY_NAME) ?>.</p>
        </div>

        <div class="guide-grid">
            <?php if (empty($categories)): ?>
                <div class="empty-state">
                    <h3>No categories found</h3>
                    <p>The barangay has not added any waste categories yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($categories as $c): ?>
                    <div class="guide-card">
                        <div class="card-icon">
                            <?php 
                                // Add simple icons based on category names
                                $icon = '🗑️';
                                if (stripos($c['name'], 'dump') !== false) $icon = '🚯';
                                if (stripos($c['name'], 'litter') !== false) $icon = '🍂';
                                if (stripos($c['name'], 'bulky') !== false) $icon = '🛋️';
                                if (stripos($c['name'], 'hazard') !== false) $icon = '☣️';
                                if (stripos($c['name'], 'animal') !== false) $icon = '🐾';
                                if (stripos($c['name'], 'pickup') !== false) $icon = '🚛';
                                echo $icon;
                            ?>
                        </div>
                        <h3><?= e($c['name']) ?></h3>
                        <p><?= e($c['description'] ?: 'No description provided.') ?></p>
                        <div class="card-footer">
                            <span class="badge <?= $c['applies_to'] === 'both' ? 'badge-both' : ($c['applies_to'] === 'report' ? 'badge-report' : 'badge-request') ?>">
                                <?= $c['applies_to'] === 'both' ? 'Report & Request' : ($c['applies_to'] === 'report' ? 'Report Only' : 'Request Only') ?>
                            </span>
                        </div>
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