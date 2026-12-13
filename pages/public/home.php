<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php'; 


startSecureSession();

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TrashWise – <?= e(BARANGAY_NAME) ?></title>
    <link rel="icon" href="<?= asset('images/branding/trashwise-logo.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/public/home.css') ?>">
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

            <?php if (isLoggedIn()): ?>
                <!-- User is logged in: Show Dashboard and Profile -->
                <?php $role = currentRole(); ?>
                <a href="<?= url("pages/$role/dashboard.php") ?>" class="btn-primary">Dashboard</a>
                <a href="<?= url("pages/$role/profile.php") ?>" class="btn-outline">Profile</a>
            <?php else: ?>
                <!-- User is a guest: Show Login and Register -->
                <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
                <a href="<?= url('pages/register.php') ?>" class="btn-outline">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <!-- MAIN CONTENT -->
    <main class="tw-public-main">

        <!-- HERO SECTION -->
        <section class="hero">
            <div class="hero-content">
                <span class="hero-badge">🌱 Barangay Cadulawan, Minglanilla</span>
                <h1>Cleaner Communities Start With You</h1>
                <p>TrashWise connects residents directly with the barangay team. Report waste concerns, request
                    collection services, and track progress—all in one secure platform.</p>
                <div class="hero-actions">
                    <a href="<?= url('pages/register.php') ?>" class="btn-primary btn-lg">Join TrashWise</a>
                    <a href="<?= url('pages/public/about.php') ?>" class="btn-outline btn-lg">Learn More</a>
                </div>
            </div>
            <div class="hero-image">
                <!-- Decorative SVG or Image Placeholder -->
                <div class="hero-illustration">
                    <div class="circle circle-1"></div>
                    <div class="circle circle-2"></div>
                    <div class="circle circle-3"></div>
                </div>
            </div>
        </section>

        <!-- FEATURES / HOW IT WORKS -->
        <section class="features-section">
            <div class="section-header">
                <h2>How TrashWise Works</h2>
                <p>A streamlined workflow for a cleaner barangay.</p>
            </div>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">📝</div>
                    <h3>Report Concerns</h3>
                    <p>Spotted illegal dumping, overflowing bins, or scattered litter? Submit a report with photos and
                        exact location details for quick action.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🚛</div>
                    <h3>Request Collection</h3>
                    <p>Need a special pickup for bulky items or hazardous waste? Request barangay-approved collection
                        services right from your dashboard.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔔</div>
                    <h3>Track Progress</h3>
                    <p>Receive real-time notifications when your report is verified, assigned to a team, and resolved.
                        Full transparency from start to finish.</p>
                </div>
            </div>
        </section>

        <!-- WHAT WE DO / ABOUT PREVIEW -->
        <section class="info-section">
            <div class="info-content">
                <h2>What You Can Do with TrashWise</h2>
                <ul class="check-list">
                    <li><span>✓</span> Submit waste reports with optional photo evidence.</li>
                    <li><span>✓</span> Request collection for bulky, hazardous, or special waste.</li>
                    <li><span>✓</span> View your personal report and request history.</li>
                    <li><span>✓</span> Receive status updates and barangay announcements.</li>
                    <li><span>✓</span> Access waste management guides and schedules.</li>
                </ul>
                <a href="<?= url('pages/register.php') ?>" class="btn-text">Create your account →</a>
            </div>
            <div class="info-stats">
                <div class="stat-box">
                    <span class="stat-number">18</span>
                    <span class="stat-label">Puroks Covered</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number">24/7</span>
                    <span class="stat-label">Online Reporting</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number">100%</span>
                    <span class="stat-label">Transparent Tracking</span>
                </div>
            </div>
        </section>

        <!-- ANNOUNCEMENTS PREVIEW -->
        <?php if (!empty($announcements)): ?>
            <section class="announcements-section">
                <div class="section-header">
                    <h2>Latest Barangay Announcements</h2>
                    <a href="<?= url('pages/public/announcements.php') ?>" class="btn-outline btn-sm">View All</a>
                </div>
                <div class="announcement-grid">
                    <?php foreach ($announcements as $a): ?>
                        <article class="announcement-card">
                            <div class="announcement-meta">
                                <span class="tag">Announcement</span>
                                <small><?= e(timeAgo($a['publish_at'])) ?></small>
                            </div>
                            <h3><?= e($a['title']) ?></h3>
                            <p><?= e(mb_strimwidth(strip_tags($a['content']), 0, 140, '…')) ?></p>
                            <a href="<?= url('pages/public/announcement-details.php?id=' . $a['announcement_id']) ?>"
                                class="btn-text">Read More →</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- CALL TO ACTION -->
        <section class="cta-section">
            <h2>Ready to make a difference?</h2>
            <p>Join your neighbors in keeping <?= e(BARANGAY_NAME) ?> clean and green.</p>
            <a href="<?= url('pages/register.php') ?>" class="btn-primary btn-lg">Register Now</a>
        </section>

    </main>

    <!-- FOOTER -->
    <footer class="tw-footer">
        <div class="tw-footer-grid">
            <div class="footer-brand">
                <a href="<?= url('index.php') ?>" class="tw-brand">
                    <img src="<?= asset('images/branding/trashwise-logo.png') ?>" class="tw-logo" alt="TrashWise">
                    <span class="tw-brand-text">TrashWise</span>
                </a>
                <p>A web-based waste reporting, collection request, and monitoring system for <?= e(BARANGAY_NAME) ?>,
                    <?= e(MUNICIPALITY) ?>.</p>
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
    <script src="<?= asset('js/public/home.js') ?>"></script>
</body>

</html>